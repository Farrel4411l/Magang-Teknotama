<?php
/**
 * TeknoTaxAI — Automated Bilingual SEO & Structural Integrity Audit (CLI PHP 8.3-strict)
 *
 * Memeriksa seluruh 14 halaman publik aktif (7 pasang ID/EN) + /planner/ preview:
 * - <title> <= 60 karakter & unik per halaman
 * - <meta name="description"> <= 160 karakter & unik per halaman
 * - Tepat satu <h1> per halaman
 * - Self-referencing rel="canonical" sesuai sitemap.xml
 * - Pasangan hreflang="id", "en", & "x-default"
 * - JSON-LD valid
 * - Semua path aset CSS/JS wajib root-relative /teknotaxai/...
 * - Zero cdn.tailwindcss.com & zero double-escaped HTML entities (&amp;amp;)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/i18n.php';

use TeknoTaxAI\Seo\MetaBuilder;

$appConfig = ttx_app_config();
$seoPublicIndexing = (bool) ($appConfig['seo_public_indexing'] ?? false);
$routes = $appConfig['routes'] ?? [];
$sitemapPath = TTX_ROOT . '/sitemap.xml';
$sitemapXml = is_file($sitemapPath) ? (string) file_get_contents($sitemapPath) : '';

$errors = [];
$checked = 0;
$seenTitles = [];
$seenDescs = [];

foreach ($routes as $routeKey => $pair) {
    foreach (['id', 'en'] as $lang) {
        $meta = MetaBuilder::forRoute((string) $routeKey, $lang);
        $title = (string) $meta['title'];
        $desc = (string) $meta['description'];
        $canonical = (string) $meta['canonical'];
        $robots = (string) $meta['robots'];
        $label = $routeKey . ':' . $lang;

        if (mb_strlen($title, 'UTF-8') > 60) {
            $errors[] = "[{$label}] <title> terlalu panjang (" . mb_strlen($title, 'UTF-8') . " > 60): {$title}";
        }
        if (mb_strlen($desc, 'UTF-8') > 160) {
            $errors[] = "[{$label}] <meta description> terlalu panjang (" . mb_strlen($desc, 'UTF-8') . " > 160)";
        }
        if (isset($seenTitles[$title])) {
            $errors[] = "[{$label}] Duplikasi <title> dengan {$seenTitles[$title]}";
        }
        $seenTitles[$title] = $label;

        if (isset($seenDescs[$desc])) {
            $errors[] = "[{$label}] Duplikasi <meta description> dengan {$seenDescs[$desc]}";
        }
        $seenDescs[$desc] = $label;

        // Render halaman lewat router.php via isolated subprocess CLI-style
        $relPath = ltrim((string) ($pair[$lang] ?? '/'), '/');
        if ($lang === 'en' && str_starts_with($relPath, 'en/')) {
            $relPath = substr($relPath, 3);
        } elseif ($lang === 'en' && $relPath === 'en') {
            $relPath = '';
        }

        $phpCode = "define('TTX_ROUTER_INTERNAL', true); "
            . '$_GET["lang"]=' . var_export($lang, true) . '; '
            . '$_GET["route"]=' . var_export($relPath, true) . '; '
            . '$_SERVER["REQUEST_URI"]=' . var_export('/teknotaxai' . $pair[$lang], true) . '; '
            . '$_SERVER["HTTP_USER_AGENT"]="TeknoTaxAI-SEO-Audit"; '
            . 'require ' . var_export(TTX_ROOT . '/router.php', true) . ';';

        $proc = proc_open(
            [PHP_BINARY, '-d', 'extension=pdo_sqlite', '-d', 'extension=sqlite3', '-r', $phpCode],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        $html = '';
        if (is_resource($proc)) {
            $html = (string) stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
        }
        if (trim($html) === '') {
            $errors[] = "[{$label}] Output HTML kosong saat dirender.";
            continue;
        }

        // 1. Single H1 check
        $h1Count = preg_match_all('/<h1\b/i', $html);
        if ($h1Count !== 1) {
            $errors[] = "[{$label}] Jumlah <h1> harus 1, ditemukan {$h1Count}.";
        }

        // 2. Canonical & hreflang check
        if (!str_contains($html, '<link rel="canonical" href="' . $canonical . '">')) {
            $errors[] = "[{$label}] Self-referencing canonical tidak ditemukan: {$canonical}";
        }
        if (!str_contains($html, 'hreflang="id"') || !str_contains($html, 'hreflang="en"') || !str_contains($html, 'hreflang="x-default"')) {
            $errors[] = "[{$label}] Pasangan hreflang id/en/x-default tidak lengkap.";
        }

        // 3. Root-relative assets & GTM check
        if (!str_contains($html, '/teknotaxai/assets/css/app.min.css?v=')) {
            $errors[] = "[{$label}] CSS tidak memakai root-relative /teknotaxai/assets/css/app.min.css?v=";
        }
        if (!str_contains($html, '/teknotaxai/assets/js/app.js?v=')) {
            $errors[] = "[{$label}] JS tidak memakai root-relative /teknotaxai/assets/js/app.js?v=";
        }
        if (str_contains($html, 'cdn.tailwindcss.com')) {
            $errors[] = "[{$label}] Dilarang memuat cdn.tailwindcss.com di produksi.";
        }
        if (!str_contains($html, 'GTM-K8MSKHH7')) {
            $errors[] = "[{$label}] Tag GTM-K8MSKHH7 tidak ditemukan.";
        }

        // 4. Double-escaped entity check
        if (preg_match('/&amp;(?:amp|lt|gt|quot|nbsp|middot|rarr|larr);/i', $html) === 1) {
            $errors[] = "[{$label}] Ditemukan double-escaped HTML entity.";
        }

        // 5. JSON-LD syntax validation
        if (preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $ldm) === 1) {
            $decoded = json_decode($ldm[1], true);
            if (!is_array($decoded) || !isset($decoded['@context'])) {
                $errors[] = "[{$label}] JSON-LD tidak valid.";
            }
        } else {
            $errors[] = "[{$label}] JSON-LD tidak ditemukan.";
        }

        // 6. Sitemap & robots mode parity (supports both pre-launch noindex mode and public SEO mode)
        $inSitemap = str_contains($sitemapXml, '<loc>' . $canonical . '</loc>');
        if ($seoPublicIndexing) {
            $isIndexable = !str_contains($robots, 'noindex');
            if ($isIndexable && !$inSitemap) {
                $errors[] = "[{$label}] Rute indexable tidak ada di sitemap.xml: {$canonical}";
            }
            if (!$isIndexable && $inSitemap) {
                $errors[] = "[{$label}] Rute noindex seharusnya tidak masuk sitemap.xml: {$canonical}";
            }
        } else {
            if ($robots !== 'noindex, nofollow, noarchive') {
                $errors[] = "[{$label}] Mode pra-rilis wajib robots='noindex, nofollow, noarchive', ditemukan '{$robots}'";
            }
            if (!str_contains($html, '<meta name="robots" content="noindex, nofollow, noarchive">')) {
                $errors[] = "[{$label}] Meta robots HTML tidak sesuai noindex, nofollow, noarchive pada mode pra-rilis.";
            }
            if (!$inSitemap) {
                $errors[] = "[{$label}] URL kanonik wajib tetap siap di sitemap.xml untuk rilis komersial: {$canonical}";
            }
        }

        $checked++;
    }
}

echo "Checked {$checked} bilingual pages against SEO, hreflang, canonical, JSON-LD, root-relative assets, & sitemap.xml.\n";

if ($errors !== []) {
    fwrite(STDERR, "[FAIL] Ditemukan " . count($errors) . " masalah SEO:\n");
    foreach ($errors as $err) {
        fwrite(STDERR, "  - {$err}\n");
    }
    exit(1);
}

echo "[PASS] 100% SEO & bilingual HTML checks passed ({$checked}/{$checked} pages).\n";
exit(0);
