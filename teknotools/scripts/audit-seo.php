<?php
/**
 * TeknoTools — Automated SEO, JSON-LD & Sitemap Audit Script (CLI, PHP 8.3-strict)
 */

declare(strict_types=1);

define('TKT_ROUTER_ALLOW_DIRECT', true);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$failures = [];
$routesToAudit = [];

foreach (['id', 'en'] as $langKey) {
    $routesToAudit[] = ['lang' => $langKey, 'route' => '', 'kind' => 'hub'];
    foreach ($tktCategories as $cat) {
        if (count(tkt_tools_for_category($tktTools, $cat['id'])) > 0) {
            $routesToAudit[] = [
                'lang'  => $langKey,
                'route' => tkt_category_prefix($langKey) . '/' . $cat['slugs'][$langKey],
                'kind'  => 'category',
            ];
        }
    }
    foreach ($tktActiveTools as $tool) {
        $routesToAudit[] = [
            'lang'  => $langKey,
            'route' => $tool['slugs'][$langKey],
            'kind'  => 'tool',
            'tool'  => $tool,
        ];
    }
    $routesToAudit[] = ['lang' => $langKey, 'route' => 'request-tool', 'kind' => 'request'];
    $routesToAudit[] = ['lang' => $langKey, 'route' => tkt_auth_slug($langKey, 'pricing'), 'kind' => 'pricing'];
    foreach (['about', 'privacy-policy', 'terms', 'contact'] as $trustKey) {
        $routesToAudit[] = [
            'lang'  => $langKey,
            'route' => tkt_trust_slug($langKey, $trustKey),
            'kind'  => 'trust',
        ];
    }
}

$expectedUrls = [];

foreach ($routesToAudit as $item) {
    $_GET = ['lang' => $item['lang'], 'route' => $item['route']];
    $_SERVER['REQUEST_URI'] = '/teknotools/' . $item['lang'] . '/' . ($item['route'] !== '' ? $item['route'] . '/' : '');
    $_SERVER['HTTP_HOST'] = '127.0.0.1';

    ob_start();
    include TKT_TOOLS_ROOT . '/router.php';
    $html = (string) ob_get_clean();

    $label = $item['lang'] . '/' . $item['route'];
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);

    // 1. Title <= 60
    $titleNodes = $xpath->query('//title');
    $title = $titleNodes && $titleNodes->length > 0 ? trim($titleNodes->item(0)->textContent) : '';
    $titleLen = mb_strlen($title, 'UTF-8');
    if ($title === '' || $titleLen > 60) {
        $failures[] = "{$label}: Title length {$titleLen} (must be 1..60): {$title}";
    }

    // 2. Meta description 120..158
    $descNodes = $xpath->query('//meta[@name="description"]/@content');
    $desc = $descNodes && $descNodes->length > 0 ? trim($descNodes->item(0)->nodeValue) : '';
    $descLen = mb_strlen($desc, 'UTF-8');
    if ($descLen < 115 || $descLen > 160) {
        $failures[] = "{$label}: Meta description length {$descLen} (target 120..158): {$desc}";
    }

    // 3. Single H1 + No Double-Escaped HTML Entities
    $h1Nodes = $xpath->query('//h1');
    if (!$h1Nodes || $h1Nodes->length !== 1) {
        $countH1 = $h1Nodes ? $h1Nodes->length : 0;
        $failures[] = "{$label}: Expected exactly 1 <h1>, found {$countH1}";
    } else {
        $h1Text = trim($h1Nodes->item(0)->textContent);
        if (preg_match('/&(?:amp|lt|gt|quot);/i', $h1Text) === 1) {
            $failures[] = "{$label}: Double-escaped HTML entity in rendered <h1>: {$h1Text}";
        }
    }

    // 4. Canonical + Hreflang
    $canonNodes = $xpath->query('//link[@rel="canonical"]/@href');
    $canon = $canonNodes && $canonNodes->length > 0 ? $canonNodes->item(0)->nodeValue : '';
    if (!str_starts_with($canon, 'https://teknotama.com/teknotools/') || !str_ends_with($canon, '/')) {
        $failures[] = "{$label}: Invalid canonical URL '{$canon}'";
    }
    $expectedUrls[] = $canon;

    foreach (['id', 'en', 'x-default'] as $hl) {
        $hlNodes = $xpath->query('//link[@rel="alternate" and @hreflang="' . $hl . '"]/@href');
        if (!$hlNodes || $hlNodes->length !== 1) {
            $failures[] = "{$label}: Missing hreflang={$hl}";
        }
    }

    // 5. Dedicated GA4 (G-BLDXETL0LY) + AdSlot checks
    if (!str_contains($html, TKT_GA4_ID)) {
        $failures[] = "{$label}: Missing GA4 Measurement ID " . TKT_GA4_ID;
    }
    if ($item['kind'] === 'pricing' && str_contains($html, 'adsbygoogle.js')) {
        $failures[] = "{$label}: Pricing page must NOT load adsbygoogle.js";
    }
    if (!ADS_ENABLED) {
        $adNodes = $xpath->query('//*[@data-ad-placement]');
        if ($adNodes && $adNodes->length > 0) {
            $failures[] = "{$label}: AdSlot rendered even though ADS_ENABLED is false";
        }
    } else {
        $slotsCfg = defined('TKT_AD_SLOTS') && is_array(TKT_AD_SLOTS) ? TKT_AD_SLOTS : [];
        $hasAnySlot = false;
        foreach ($slotsCfg as $sVal) {
            if (trim((string) $sVal) !== '') {
                $hasAnySlot = true;
                break;
            }
        }
        if (!$hasAnySlot) {
            $adNodes = $xpath->query('//*[@data-ad-placement]');
            if ($adNodes && $adNodes->length > 0) {
                $failures[] = "{$label}: Empty AdSlot placeholder rendered while TKT_AD_SLOTS are empty";
            }
        }
    }

    // 6. JSON-LD validation + FAQ 1:1 check
    $ldNodes = $xpath->query('//script[@type="application/ld+json"]');
    if (!$ldNodes || $ldNodes->length === 0) {
        $failures[] = "{$label}: Missing JSON-LD";
    } else {
        $jsonLd = json_decode($ldNodes->item(0)->textContent, true);
        if (!is_array($jsonLd) || empty($jsonLd['@graph'])) {
            $failures[] = "{$label}: Invalid JSON-LD @graph";
        } elseif ($item['kind'] === 'tool') {
            $types = array_map(static fn($n) => $n['@type'] ?? '', $jsonLd['@graph']);
            foreach (['WebApplication', 'BreadcrumbList', 'FAQPage'] as $reqType) {
                if (!in_array($reqType, $types, true)) {
                    $failures[] = "{$label}: Missing {$reqType} in JSON-LD";
                }
            }
            $faqDetails = $xpath->query('//details');
            $faqSchemaNode = null;
            foreach ($jsonLd['@graph'] as $node) {
                if (($node['@type'] ?? '') === 'FAQPage') {
                    $faqSchemaNode = $node;
                    break;
                }
            }
            $schemaFaqCount = is_array($faqSchemaNode['mainEntity'] ?? null) ? count($faqSchemaNode['mainEntity']) : 0;
            $domFaqCount = $faqDetails ? $faqDetails->length : 0;
            if ($schemaFaqCount < 3 || $schemaFaqCount !== $domFaqCount) {
                $failures[] = "{$label}: FAQ mismatch DOM={$domFaqCount} vs JSON-LD={$schemaFaqCount}";
            }
        }
    }
}

// 7. Sitemap check
$sitemapPath = TKT_TOOLS_ROOT . '/sitemap.xml';
if (!is_file($sitemapPath)) {
    $failures[] = 'sitemap.xml does not exist';
} else {
    $sx = simplexml_load_file($sitemapPath);
    if ($sx === false) {
        $failures[] = 'sitemap.xml is not valid XML';
    } else {
        $sitemapLocs = [];
        foreach ($sx->url as $u) {
            $sitemapLocs[] = (string) $u->loc;
        }
        sort($expectedUrls);
        sort($sitemapLocs);
        if ($expectedUrls !== $sitemapLocs) {
            $failures[] = 'sitemap.xml URLs do not match audited routes (' . count($sitemapLocs) . ' vs ' . count($expectedUrls) . ')';
        }
    }
}

// 8. Check 404.php & Auth routes (noindex & zero AdSense)
$_SERVER['REQUEST_URI'] = '/teknotools/en/does-not-exist/';
ob_start();
include TKT_TOOLS_ROOT . '/404.php';
$html404 = (string) ob_get_clean();
if (!str_contains($html404, 'noindex, follow')) {
    $failures[] = '404.php missing noindex meta tag';
}
if (str_contains($html404, 'adsbygoogle.js')) {
    $failures[] = '404.php must NOT load adsbygoogle.js';
}

foreach ([['id', 'masuk'], ['en', 'login'], ['id', 'daftar'], ['en', 'register']] as $ar) {
    $_GET = ['lang' => $ar[0], 'route' => $ar[1]];
    $_SERVER['REQUEST_URI'] = "/teknotools/{$ar[0]}/{$ar[1]}/";
    ob_start();
    include TKT_TOOLS_ROOT . '/router.php';
    $aHtml = (string) ob_get_clean();
    if (!str_contains($aHtml, 'noindex, follow')) {
        $failures[] = "{$ar[0]}/{$ar[1]}: missing noindex meta tag";
    }
    if (str_contains($aHtml, 'adsbygoogle.js')) {
        $failures[] = "{$ar[0]}/{$ar[1]}: auth route must NOT load adsbygoogle.js";
    }
}

echo 'Audited ' . count($routesToAudit) . ' public bilingual URLs + 4 auth routes + 404.php + sitemap.xml.' . PHP_EOL;
if (count($failures) > 0) {
    foreach ($failures as $f) {
        fwrite(STDERR, "[FAIL] {$f}" . PHP_EOL);
    }
    exit(1);
}

echo '[PASS] All SEO metadata, hreflang, JSON-LD @graph, FAQ 1:1 sync, AdSlot, and sitemap checks passed.' . PHP_EOL;
