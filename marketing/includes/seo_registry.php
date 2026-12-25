<?php
/**
 * Tekno AI Marketing v9.0 - Guardrailed Multi-Portal SEO CMS Registry, Rollback & Zone Adapters
 * Covers:
 *  - PHP 8.3 modular apps (/teknotools/, /teknoresearch/, /teknotaxai/) via compiled JSON read-only hook
 *  - Static B2B root HTML (/) with mandatory tag integrity lock & pre-write snapshot backup
 *  - Next.js 19 Static Export (/games/) with dual HTML + RSC (__next_f) sync to avoid hydration errors
 * Strictly compatible with PHP 7.2+ (ea-php72) and PHP 8.3.37 (ea-php83).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

function tkt_seo_default_root_dir()
{
    return dirname(dirname(__DIR__));
}

function tkt_seo_compiled_dir()
{
    $dir = dirname(__DIR__) . '/data/seo_compiled';
    if (function_exists('tkt_mkt_ensure_deny_htaccess')) {
        tkt_mkt_ensure_deny_htaccess($dir);
    } elseif (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function tkt_seo_backup_dir()
{
    $dir = dirname(__DIR__) . '/data/seo_backups';
    if (function_exists('tkt_mkt_ensure_deny_htaccess')) {
        tkt_mkt_ensure_deny_htaccess($dir);
    } elseif (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function tkt_seo_strip_control_chars($val)
{
    return trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', ' ', (string) $val));
}

function tkt_seo_utf8_len($str)
{
    $s = (string) $str;
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function tkt_seo_estimate_serp_px($text, $isTitle = true)
{
    $s = (string) $text;
    $px = 0.0;
    $scale = $isTitle ? 1.0 : 0.72;
    $len = tkt_seo_utf8_len($s);
    for ($i = 0; $i < $len; $i++) {
        $ch = function_exists('mb_substr') ? mb_substr($s, $i, 1, 'UTF-8') : substr($s, $i, 1);
        if (strpos('ilIjtf.,:;\'|! ', $ch) !== false) {
            $px += 4.2 * $scale;
        } elseif (strpos('MWQGO@%', $ch) !== false) {
            $px += 13.0 * $scale;
        } elseif (preg_match('/[A-Z]/', $ch)) {
            $px += 10.6 * $scale;
        } elseif (strpos('mw', $ch) !== false) {
            $px += 11.4 * $scale;
        } elseif (preg_match('/[0-9]/', $ch)) {
            $px += 8.6 * $scale;
        } else {
            $px += 8.0 * $scale;
        }
    }
    return (int) round($px);
}

function tkt_seo_has_dangerous_markup($text)
{
    $s = (string) $text;
    if ($s === '') {
        return false;
    }
    if (preg_match('/<\s*\/?\s*(?:script|style|iframe|object|embed|svg|meta|link|base|form|img)\b/i', $s)) {
        return true;
    }
    if (preg_match('/(?:javascript|vbscript|data)\s*:/i', $s)) {
        return true;
    }
    if (preg_match('/\bon[a-z]{2,}\s*=/i', $s)) {
        return true;
    }
    if (preg_match('/[<>]/', $s)) {
        return true;
    }
    return false;
}

function tkt_seo_compute_h1_alignment($title, $h1)
{
    $tClean = strtolower((string) preg_replace('/[^a-z0-9\s]+/i', ' ', (string) $title));
    $hClean = strtolower((string) preg_replace('/[^a-z0-9\s]+/i', ' ', (string) $h1));
    if (trim($hClean) === '' || trim($tClean) === '') {
        return 70; // No H1 baseline detected; neutral score
    }
    $stop = array('dan', 'yang', 'di', 'ke', 'dari', 'untuk', 'dengan', 'atau', 'the', 'and', 'for', 'with', 'of', 'in', 'to', 'on', 'a', 'an', 'pt', 'teknotama', 'teknotools', 'teknogame', 'teknoresearch', 'teknotaxai', 'gratis', 'free', 'indonesia');
    $hTokens = array();
    foreach (preg_split('/\s+/', trim($hClean)) as $tok) {
        if (strlen($tok) >= 3 && !in_array($tok, $stop, true)) {
            $hTokens[$tok] = true;
        }
    }
    if (empty($hTokens)) {
        return 75;
    }
    $tTokens = array();
    foreach (preg_split('/\s+/', trim($tClean)) as $tok) {
        if (strlen($tok) >= 3 && !in_array($tok, $stop, true)) {
            $tTokens[$tok] = true;
        }
    }
    $matched = 0;
    foreach ($hTokens as $tok => $v) {
        if (isset($tTokens[$tok])) {
            $matched++;
        }
    }
    $ratio = $matched / max(1, count($hTokens));
    return (int) min(100, max(0, round($ratio * 100)));
}

function tkt_seo_expand_safe_tokens($text, $propertyId = '', $rootBaseDir = '')
{
    $out = (string) $text;
    if (strpos($out, '{{') === false) {
        return $out;
    }
    $base = $rootBaseDir !== '' ? rtrim($rootBaseDir, '/\\') : tkt_seo_default_root_dir();
    $year = date('Y');
    $out = str_replace(array('{{year}}', '{{current_year}}'), $year, $out);

    if (strpos($out, '{{tools_count}}') !== false) {
        $toolsSm = $base . '/teknotools/sitemap.xml';
        $tCount = 11;
        if (is_file($toolsSm)) {
            $xml = (string) @file_get_contents($toolsSm);
            if (preg_match_all('#<loc>https://teknotama\.com/teknotools/id/[^<]+/</loc>#', $xml, $m)) {
                $tCount = max(1, count($m[0]) - 5);
            }
        }
        $out = str_replace('{{tools_count}}', (string) $tCount, $out);
    }

    if (strpos($out, '{{games_count}}') !== false) {
        $gamesSm = $base . '/games/sitemap.xml';
        $gCount = 26;
        if (is_file($gamesSm)) {
            $xml = (string) @file_get_contents($gamesSm);
            if (preg_match_all('#<loc>https://teknotama\.com/games/play/[^<]+</loc>#', $xml, $m)) {
                $gCount = max(1, count($m[0]));
            }
        }
        $out = str_replace('{{games_count}}', (string) $gCount, $out);
    }

    return $out;
}

function tkt_seo_extract_html_meta($html)
{
    $title = '';
    $titleEn = '';
    $desc = '';
    $h1 = '';
    if (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m)) {
        $title = html_entity_decode(trim(strip_tags($m[1])), ENT_QUOTES, 'UTF-8');
    }
    if (preg_match('#<meta[^>]+name=["\']i18n-title-en["\'][^>]+content=["\']([^"\']*)["\']#i', $html, $m)) {
        $titleEn = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
    }
    if (preg_match('#<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']#i', $html, $m)) {
        $desc = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
    }
    if (preg_match('#<h1[^>]*>(.*?)</h1>#is', $html, $m)) {
        $h1 = html_entity_decode(trim(preg_replace('/\s+/', ' ', strip_tags($m[1]))), ENT_QUOTES, 'UTF-8');
    }
    return array('title' => $title, 'title_en' => $titleEn, 'description' => $desc, 'h1' => $h1);
}

function tkt_seo_is_money_page_path($propertyId, $urlPath)
{
    $p = rtrim((string) $urlPath, '/');
    if ($p === '') $p = '/';
    $exactMoney = array(
        '/', '/index.html', '/kalkulator-boq-it.html', '/kontak.html',
        '/games', '/teknotools', '/teknotools/id', '/teknotools/en',
        '/teknoresearch', '/teknoresearch/id', '/teknoresearch/en',
        '/teknotaxai', '/teknotaxai/id', '/teknotaxai/en', '/teknotaxai/simulators',
    );
    if (in_array(strtolower($p), $exactMoney, true)) {
        return 1;
    }
    if ($propertyId === 'company_profile' && preg_match('#^/jasa-[a-z0-9\-]+\.html$#i', $p)) {
        return 1;
    }
    return 0;
}

function tkt_seo_parse_sitemap_urls($sitemapPath)
{
    if (!is_file($sitemapPath) || !is_readable($sitemapPath)) {
        return array();
    }
    $xmlStr = (string) @file_get_contents($sitemapPath);
    if (trim($xmlStr) === '') {
        return array();
    }
    $prev = function_exists('libxml_use_internal_errors') ? libxml_use_internal_errors(true) : null;
    $xml = @simplexml_load_string($xmlStr, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
    $urls = array();
    if ($xml !== false && isset($xml->url)) {
        foreach ($xml->url as $u) {
            $loc = trim((string) $u->loc);
            if ($loc !== '' && stripos($loc, 'https://teknotama.com/') === 0) {
                $urls[] = $loc;
            }
        }
    }
    if ($prev !== null && function_exists('libxml_clear_errors')) {
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
    }
    return array_values(array_unique($urls));
}

function tkt_seo_resolve_static_source_file($propertyId, $urlPath, $rootBaseDir)
{
    $base = rtrim($rootBaseDir, '/\\');
    if ($propertyId === 'company_profile') {
        $rel = ($urlPath === '/' || $urlPath === '') ? 'index.html' : ltrim($urlPath, '/');
        if (preg_match('#^[a-z0-9\-]+\.html$#i', $rel) && strtolower($rel) !== 'admin-testimoni.html') {
            return $rel;
        }
        return '';
    }
    if ($propertyId === 'teknogame') {
        $p = rtrim($urlPath, '/');
        if ($p === '/games' || $p === '/games/index.html') {
            return 'games/index.html';
        }
        if (preg_match('#^/games/play/([a-z0-9\-]+)$#i', $p, $m)) {
            return 'games/play/' . $m[1] . '.html';
        }
        if (preg_match('#^/games/category/([a-z0-9\-]+)$#i', $p, $m)) {
            return 'games/category/' . $m[1] . '.html';
        }
        return '';
    }
    return '';
}

function tkt_seo_read_json_file_safe($path, $fallback)
{
    if (!is_file($path) || !is_readable($path)) {
        return $fallback;
    }
    $raw = @file_get_contents($path);
    if (!is_string($raw) || trim($raw) === '') {
        return $fallback;
    }
    $dec = json_decode($raw, true);
    return is_array($dec) ? $dec : $fallback;
}

function tkt_seo_discover_teknoresearch_entries($base)
{
    $trRoot = rtrim($base, '/\\') . '/teknoresearch';
    if (!is_dir($trRoot)) {
        return array();
    }

    // Respect TeknoResearch trash.json (skip deleted entities/authors/papers)
    $trashMap = array('entity' => array(), 'author' => array(), 'paper' => array());
    $trashRaw = tkt_seo_read_json_file_safe($trRoot . '/data/trash.json', array());
    foreach ($trashRaw as $ti) {
        if (!is_array($ti)) {
            continue;
        }
        $tt = isset($ti['item_type']) ? (string) $ti['item_type'] : '';
        $tk = isset($ti['item_key']) ? (string) $ti['item_key'] : '';
        if (isset($trashMap[$tt]) && $tk !== '') {
            $trashMap[$tt][$tk] = true;
        }
    }

    $entries = array();
    $baseRoutes = array(
        ''         => array(
            'id' => array('title' => 'TeknoResearch — Riset & Publikasi Sistem Terapan', 'desc' => 'Pusat publikasi riset teknis, whitepaper, preprint, dan benchmark rekayasa sistem PT Teknotama Prakarsa Mulia.', 'h1' => 'TeknoResearch Hub'),
            'en' => array('title' => 'TeknoResearch — Applied Systems Research & Preprints', 'desc' => 'Applied systems research, technical whitepapers, preprints, and engineering benchmarks by PT Teknotama Prakarsa Mulia.', 'h1' => 'TeknoResearch Hub'),
        ),
        'papers'   => array(
            'id' => array('title' => 'Arsip Paper & Whitepaper Teknis | TeknoResearch', 'desc' => 'Jelajahi koleksi paper, whitepaper arsitektur jaringan, edge AI, dan keandalan hybrid cloud.', 'h1' => 'Publications & Preprints'),
            'en' => array('title' => 'Technical Papers & Whitepapers Archive | TeknoResearch', 'desc' => 'Browse peer-reviewed style preprints, zero-trust architecture papers, edge AI benchmarks, and cloud resilience studies.', 'h1' => 'Publications & Preprints'),
        ),
        'entities' => array(
            'id' => array('title' => 'Entitas & Grup Riset | TeknoResearch', 'desc' => 'Daftar entitas induk dan unit riset terapan yang berkolaborasi di TeknoResearch.', 'h1' => 'Research Entities'),
            'en' => array('title' => 'Research Entities & Groups | TeknoResearch', 'desc' => 'Parent technology organization and applied research units publishing under TeknoResearch.', 'h1' => 'Research Entities'),
        ),
        'about'    => array(
            'id' => array('title' => 'Tentang TeknoResearch | Metodologi & Sitasi', 'desc' => 'Informasi profil editorial, kebijakan sitasi, dan standar publikasi terbuka TeknoResearch.', 'h1' => 'About TeknoResearch'),
            'en' => array('title' => 'About TeknoResearch | Editorial & Citation Policy', 'desc' => 'Editorial standards, citation metadata practices, and open PDF publishing policy of TeknoResearch.', 'h1' => 'About TeknoResearch'),
        ),
    );
    foreach ($baseRoutes as $sub => $langs) {
        foreach (array('id', 'en') as $lg) {
            $path = '/teknoresearch/' . $lg . '/' . ($sub !== '' ? $sub . '/' : '');
            $entries[$path] = array(
                'url'         => 'https://teknotama.com' . $path,
                'lang'        => $lg,
                'title'       => $langs[$lg]['title'],
                'title_en'    => '',
                'description' => $langs[$lg]['desc'],
                'h1'          => $langs[$lg]['h1'],
            );
        }
    }

    // Papers (content/papers overlaid by data/store/papers)
    $paperDirs = array();
    foreach (array($trRoot . '/content/papers', $trRoot . '/data/store/papers') as $pRoot) {
        if (!is_dir($pRoot)) {
            continue;
        }
        foreach ((array) @scandir($pRoot) as $entryName) {
            if ($entryName === '.' || $entryName === '..') {
                continue;
            }
            $fullDir = $pRoot . '/' . $entryName;
            if (is_dir($fullDir) && is_file($fullDir . '/meta.json')) {
                $paperDirs[$entryName] = $fullDir;
            }
        }
    }
    foreach ($paperDirs as $slugKey => $dirPath) {
        if (isset($trashMap['paper'][$slugKey])) {
            continue;
        }
        $meta = tkt_seo_read_json_file_safe($dirPath . '/meta.json', array());
        if (empty($meta['title'])) {
            continue;
        }
        $status = isset($meta['status']) ? (string) $meta['status'] : 'published';
        if ($status !== 'published') {
            continue;
        }
        $slug = !empty($meta['slug']) ? (string) $meta['slug'] : (string) $slugKey;
        $titleEn = !empty($meta['seo_title']) ? (string) $meta['seo_title'] : (string) $meta['title'];
        $titleId = !empty($meta['title_id']) ? (string) $meta['title_id'] : $titleEn;
        $desc = !empty($meta['seo_description']) ? (string) $meta['seo_description'] : (isset($meta['abstract']) ? (string) $meta['abstract'] : '');
        foreach (array('id', 'en') as $lg) {
            $path = '/teknoresearch/' . $lg . '/papers/' . $slug . '/';
            $entries[$path] = array(
                'url'         => 'https://teknotama.com' . $path,
                'lang'        => $lg,
                'title'       => $lg === 'id' ? $titleId : $titleEn,
                'title_en'    => '',
                'description' => substr($desc, 0, 320),
                'h1'          => $lg === 'id' ? $titleId : (string) $meta['title'],
            );
        }
    }

    // Entities (content/entities.json overlaid by data/store/entities.json)
    $entities = array();
    foreach (array($trRoot . '/content/entities.json', $trRoot . '/data/store/entities.json') as $ef) {
        foreach (tkt_seo_read_json_file_safe($ef, array()) as $item) {
            if (!is_array($item) || empty($item['id'])) {
                continue;
            }
            $eid = (string) $item['id'];
            if (isset($trashMap['entity'][$eid])) {
                continue;
            }
            $entities[$eid] = $item;
        }
    }
    foreach ($entities as $ent) {
        if ((isset($ent['status']) ? (string) $ent['status'] : 'active') !== 'active' || empty($ent['slug'])) {
            continue;
        }
        $slug = (string) $ent['slug'];
        $name = isset($ent['name']) ? (string) $ent['name'] : $slug;
        foreach (array('id', 'en') as $lg) {
            $tag = (isset($ent['tagline']) && is_array($ent['tagline']) && !empty($ent['tagline'][$lg])) ? (string) $ent['tagline'][$lg] : '';
            $path = '/teknoresearch/' . $lg . '/entities/' . $slug . '/';
            $entries[$path] = array(
                'url'         => 'https://teknotama.com' . $path,
                'lang'        => $lg,
                'title'       => $name . ' | TeknoResearch',
                'title_en'    => '',
                'description' => substr($tag, 0, 320),
                'h1'          => $name,
            );
        }
    }

    // Authors (content/authors.json overlaid by data/store/authors.json)
    $authors = array();
    foreach (array($trRoot . '/content/authors.json', $trRoot . '/data/store/authors.json') as $af) {
        foreach (tkt_seo_read_json_file_safe($af, array()) as $item) {
            if (!is_array($item) || empty($item['id'])) {
                continue;
            }
            $aid = (string) $item['id'];
            if (isset($trashMap['author'][$aid])) {
                continue;
            }
            $authors[$aid] = $item;
        }
    }
    foreach ($authors as $au) {
        if ((isset($au['status']) ? (string) $au['status'] : 'active') !== 'active' || empty($au['slug'])) {
            continue;
        }
        $slug = (string) $au['slug'];
        $name = isset($au['name']) ? (string) $au['name'] : $slug;
        foreach (array('id', 'en') as $lg) {
            $bio = (isset($au['bio']) && is_array($au['bio']) && !empty($au['bio'][$lg])) ? (string) $au['bio'][$lg] : '';
            $path = '/teknoresearch/' . $lg . '/authors/' . $slug . '/';
            $entries[$path] = array(
                'url'         => 'https://teknotama.com' . $path,
                'lang'        => $lg,
                'title'       => $name . ' | TeknoResearch',
                'title_en'    => '',
                'description' => substr($bio, 0, 320),
                'h1'          => $name,
            );
        }
    }

    return array_values($entries);
}

function tkt_seo_discover_teknotaxai_entries($base)
{
    $taxRoot = rtrim($base, '/\\') . '/teknotaxai';
    if (!is_dir($taxRoot)) {
        return array();
    }

    $canonical = array(
        '/teknotaxai/'                                  => array('id', 'TeknoTaxAI — Simulasi & Perencanaan Pajak Legal Indonesia', 'Asisten simulasi pajak legal Indonesia: hitung PPh Final UMKM 0,5% (PP 20/2026), NPPN, Pasal 31E, komparasi OP/CV/PT, dan PKP gratis.', 'TeknoTaxAI'),
        '/teknotaxai/en/'                               => array('en', 'TeknoTaxAI — Legal Indonesian Tax Simulation & Planning', 'Deterministic Indonesian tax simulators: 0.5% MSME Final Tax (PP 20/2026), NPPN, Art. 31E corporate tax, OP/CV/PT comparison & PKP/VAT.', 'TeknoTaxAI'),
        '/teknotaxai/planner/'                          => array('id', 'Planner Pajak AI 3-Panel & Simulasi Legal | TeknoTaxAI', 'Workspace 3-panel TeknoTaxAI: input keuangan terstruktur, dashboard skenario pajak deterministik, & asisten AI bersitasi regulasi resmi + sensor PII.', 'Planner Pajak AI'),
        '/teknotaxai/en/planner/'                       => array('en', '3-Panel Indonesian AI Tax Planner Workspace | TeknoTaxAI', 'All-in-one Indonesian tax workspace: guided intake, deterministic scenario dashboard, PII-masked citation-grounded chat, & BKP consultant escalation.', 'AI Tax Planner'),
        '/teknotaxai/simulators/'                       => array('id', 'Simulator Pajak Bisnis Indonesia Gratis | TeknoTaxAI', 'Kumpulan kalkulator pajak deterministik gratis: PPh Final UMKM vs Umum, Komparasi Badan Usaha OP/CV/PT, dan Cek PKP/PPN serta Biaya Deductible.', 'Simulator Pajak'),
        '/teknotaxai/en/simulators/'                    => array('en', 'Free Indonesian Business Tax Simulators | TeknoTaxAI', 'Free deterministic tax calculators for Indonesia: 0.5% MSME vs General & NPPN, OP/CV/PT entity comparison, and PKP/VAT deductible checker.', 'Tax Simulators'),
        '/teknotaxai/simulators/umkm-vs-umum/'          => array('id', 'Kalkulator PPh Final UMKM 0,5% vs Umum & NPPN | TeknoTaxAI', 'Hitung kelayakan PPh Final 0,5% PP 55/2022 jo. PP 20/2026, batas Rp500jt OP, agregasi Ps. 58, tarif umum Ps. 17/31E, dan NPPN PER-17/PJ/2015.', 'UMKM 0,5% vs Umum'),
        '/teknotaxai/en/simulators/msme-vs-general/'    => array('en', '0.5% MSME Final Tax vs General & NPPN | TeknoTaxAI', 'Simulate PP 55/2022 jo. PP 20/2026 0.5% MSME Final Tax eligibility, Rp500M exemption, Art. 17/31E general tax, and 20-KLU NPPN norms.', 'MSME vs General'),
        '/teknotaxai/simulators/badan-usaha/'           => array('id', 'Komparasi Pajak OP vs CV vs PT Perorangan vs PT | TeknoTaxAI', 'Bandingkan beban pajak OP, CV (prive 0%), PT Perorangan (maks Rp15M), dan PT Biasa plus optimizer Gaji Direktur PPh 21 vs Dividen EAT.', 'Komparasi Badan Usaha'),
        '/teknotaxai/en/simulators/business-entity/'    => array('en', 'Indonesia Entity Tax: OP vs CV vs PT | TeknoTaxAI', 'Compare total tax across OP, CV (tax-free prive), Single-Member PT, and Standard PT plus constrained Director Salary vs EAT Dividend optimizer.', 'Entity Comparison'),
        '/teknotaxai/simulators/deductible-checker/'    => array('id', 'Cek PKP/PPN & Biaya Deductible Pajak | TeknoTaxAI', 'Cek kewajiban PKP Rp4,8M (PMK 164/2023), PPN 11%/12% (PMK 131/2024), dan 18 pos biaya deductible vs non-deductible Pasal 6 & 9 UU PPh.', 'Deductible & PKP'),
        '/teknotaxai/en/simulators/deductible-checker/' => array('en', 'Indonesia PKP/VAT & Deductible Checker | TeknoTaxAI', 'Check Indonesia Rp4.8B PKP threshold (PMK 164/2023), 11%/12% VAT (PMK 131/2024), and 18 deductible vs non-deductible corporate expense rules.', 'Deductible & PKP'),
        '/teknotaxai/regulasi/'                         => array('id', 'Korpus Regulasi Pajak Indonesia Aktif | TeknoTaxAI', 'Referensi terkurasi peraturan pajak positif Indonesia: UU HPP, UU Cipta Kerja, PP 20/2026, PMK 164/2023, PMK 131/2024, dan PER-17/PJ/2015.', 'Regulasi Pajak'),
        '/teknotaxai/en/regulations/'                   => array('en', 'Curated Indonesian Tax Regulations Hub | TeknoTaxAI', 'Verified Indonesian positive tax statutes powering TeknoTaxAI: UU HPP, PP 20/2026, PMK 164/2023, PMK 131/2024, and PER-17/PJ/2015.', 'Regulations'),
        '/teknotaxai/privacy-disclaimer/'               => array('id', 'Privasi UU PDP & Disclaimer Hukum | TeknoTaxAI', 'Kebijakan privasi UU PDP No. 27/2022, jaminan nol simpan data keuangan mentah, batasan tanggung jawab edukatif, dan hapus sesi browser.', 'Privasi & Legal'),
        '/teknotaxai/en/privacy-disclaimer/'            => array('en', 'UU PDP Privacy Policy & Legal Disclaimer | TeknoTaxAI', 'Personal Data Protection (UU PDP No. 27/2022) policy, zero financial storage commitment, educational tax simulation limits, and session wipe.', 'Privacy & Legal'),
    );

    $entries = array();
    foreach ($canonical as $path => $row) {
        $entries[$path] = array(
            'url'         => 'https://teknotama.com' . $path,
            'lang'        => $row[0],
            'title'       => $row[1],
            'title_en'    => '',
            'description' => $row[2],
            'h1'          => $row[3],
        );
    }

    // Also include any extra URLs if teknotaxai/sitemap.xml exists on disk
    foreach (tkt_seo_parse_sitemap_urls($taxRoot . '/sitemap.xml') as $extraUrl) {
        $extraPath = tkt_mkt_normalize_url_path_key($extraUrl);
        if (!isset($entries[$extraPath])) {
            $entries[$extraPath] = array(
                'url'         => $extraUrl,
                'lang'        => (strpos($extraPath, '/en/') !== false) ? 'en' : 'id',
                'title'       => '',
                'title_en'    => '',
                'description' => '',
                'h1'          => '',
            );
        }
    }

    return array_values($entries);
}

function tkt_seo_scan_property_inventory($pdo, $propertyId, $rootBaseDir = '')
{
    if (!($pdo instanceof PDO)) {
        return array('ok' => false, 'error' => 'Database SEO belum tersedia.');
    }
    $catalog = tkt_mkt_scope_catalog();
    if (!isset($catalog[$propertyId]) || empty($catalog[$propertyId]['sitemap_rel'])) {
        return array('ok' => false, 'error' => 'Properti SEO tidak valid.');
    }
    $base = $rootBaseDir !== '' ? rtrim($rootBaseDir, '/\\') : tkt_seo_default_root_dir();
    $sitemapPath = $base . '/' . $catalog[$propertyId]['sitemap_rel'];
    $deliveryMode = $catalog[$propertyId]['delivery_mode'];

    $entries = array();
    if ($propertyId === 'teknoresearch') {
        $entries = tkt_seo_discover_teknoresearch_entries($base);
        $seen = array();
        foreach ($entries as $e) {
            $seen[tkt_mkt_normalize_url_path_key($e['url'])] = true;
        }
        foreach (tkt_seo_parse_sitemap_urls($sitemapPath) as $u) {
            $pk = tkt_mkt_normalize_url_path_key($u);
            if (!isset($seen[$pk])) {
                $entries[] = array('url' => $u, 'lang' => (strpos($pk, '/en/') !== false ? 'en' : 'id'), 'title' => '', 'title_en' => '', 'description' => '', 'h1' => '');
            }
        }
    } elseif ($propertyId === 'teknotaxai') {
        $entries = tkt_seo_discover_teknotaxai_entries($base);
    } else {
        foreach (tkt_seo_parse_sitemap_urls($sitemapPath) as $u) {
            $entries[] = array('url' => $u, 'lang' => '', 'title' => '', 'title_en' => '', 'description' => '', 'h1' => '');
        }
    }

    if (empty($entries)) {
        return array('ok' => true, 'scanned' => 0, 'message' => 'Sitemap atau sumber rute tidak ditemukan: ' . $catalog[$propertyId]['sitemap_rel']);
    }

    $isMysql = tkt_mkt_analytics_is_mysql($pdo);
    $sql = $isMysql
        ? 'INSERT INTO seo_pages_registry (property_id, page_key, url_path, lang, delivery_mode, source_file, detected_h1, baseline_title, baseline_title_en, baseline_description, is_money_page, status, updated_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE url_path = VALUES(url_path), delivery_mode = VALUES(delivery_mode), source_file = VALUES(source_file), detected_h1 = VALUES(detected_h1), baseline_title = VALUES(baseline_title), baseline_title_en = VALUES(baseline_title_en), baseline_description = VALUES(baseline_description), is_money_page = VALUES(is_money_page)'
        : 'INSERT INTO seo_pages_registry (property_id, page_key, url_path, lang, delivery_mode, source_file, detected_h1, baseline_title, baseline_title_en, baseline_description, is_money_page, status, updated_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
           ON CONFLICT(property_id, page_key) DO UPDATE SET
           url_path = excluded.url_path, delivery_mode = excluded.delivery_mode, source_file = excluded.source_file,
           detected_h1 = excluded.detected_h1, baseline_title = excluded.baseline_title,
           baseline_title_en = excluded.baseline_title_en, baseline_description = excluded.baseline_description,
           is_money_page = excluded.is_money_page';

    $now = date('Y-m-d H:i:s');
    $scanned = 0;
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare($sql);
        foreach ($entries as $entry) {
            $fullUrl = isset($entry['url']) ? (string) $entry['url'] : '';
            if ($fullUrl === '') {
                continue;
            }
            $urlPath = tkt_mkt_normalize_url_path_key($fullUrl);
            if ($propertyId === 'company_profile' && stripos($urlPath, 'admin-testimoni') !== false) {
                continue;
            }
            $pageKey = sha1($propertyId . '|' . $urlPath);
            $lang = !empty($entry['lang'])
                ? (string) $entry['lang']
                : ((strpos($urlPath, '/en/') === 0 || strpos($urlPath, '/en/') !== false || $propertyId === 'teknoresearch') ? 'en' : 'id');
            $srcFile = tkt_seo_resolve_static_source_file($propertyId, $urlPath, $base);
            $meta = array('title' => '', 'title_en' => '', 'description' => '', 'h1' => '');

            if ($srcFile !== '' && is_file($base . '/' . $srcFile)) {
                $html = (string) @file_get_contents($base . '/' . $srcFile);
                $meta = tkt_seo_extract_html_meta($html);
            } elseif (!empty($entry['title']) || !empty($entry['description']) || !empty($entry['h1'])) {
                $meta['title'] = isset($entry['title']) ? (string) $entry['title'] : '';
                $meta['title_en'] = isset($entry['title_en']) ? (string) $entry['title_en'] : '';
                $meta['description'] = isset($entry['description']) ? (string) $entry['description'] : '';
                $meta['h1'] = isset($entry['h1']) ? (string) $entry['h1'] : '';
            } else {
                // Friendly fallback label for PHP-rendered pages
                $slug = trim($urlPath, '/');
                $label = ucwords(str_replace(array('-', '/'), ' ', $slug !== '' ? $slug : $propertyId));
                $meta['title'] = substr($label, 0, 60);
                $meta['h1'] = $label;
            }

            $isMoney = tkt_seo_is_money_page_path($propertyId, $urlPath);
            $stmt->execute(array(
                $propertyId,
                $pageKey,
                substr($urlPath, 0, 190),
                $lang,
                $deliveryMode,
                substr($srcFile, 0, 190),
                substr($meta['h1'], 0, 260),
                substr($meta['title'], 0, 200),
                substr($meta['title_en'], 0, 200),
                substr($meta['description'], 0, 320),
                $isMoney,
                'baseline',
                $now,
            ));
            $scanned++;
        }
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return array('ok' => false, 'error' => 'Gagal memindai inventaris sitemap.');
    }

    return array('ok' => true, 'scanned' => $scanned);
}

function tkt_seo_validate_payload($propertyId, $pageRow, $payload, $user)
{
    $errors = array();
    $warnings = array();

    $title = tkt_seo_strip_control_chars(isset($payload['override_title']) ? $payload['override_title'] : '');
    $titleEn = tkt_seo_strip_control_chars(isset($payload['override_title_en']) ? $payload['override_title_en'] : '');
    $desc = tkt_seo_strip_control_chars(isset($payload['override_description']) ? $payload['override_description'] : '');
    $ogImg = trim((string) (isset($payload['override_og_image']) ? $payload['override_og_image'] : ''));
    $robots = strtolower(trim((string) (isset($payload['override_robots']) ? $payload['override_robots'] : '')));
    $focusQ = tkt_seo_strip_control_chars(isset($payload['focus_query']) ? $payload['focus_query'] : '');
    $note = tkt_seo_strip_control_chars(isset($payload['note']) ? $payload['note'] : '');

    foreach (array('Judul SEO' => $title, 'Judul SEO (EN)' => $titleEn, 'Deskripsi Meta' => $desc, 'Focus Query' => $focusQ, 'Catatan' => $note) as $fLabel => $fVal) {
        if (tkt_seo_has_dangerous_markup($fVal)) {
            $errors[] = $fLabel . ' tidak boleh mengandung tag HTML, <script>, atau event handler.';
        }
    }

    $titleLen = tkt_seo_utf8_len($title);
    if ($title !== '' && ($titleLen < 10 || $titleLen > 90)) {
        $errors[] = 'Judul SEO harus 10 hingga 90 karakter (ideal 50–60 karakter).';
    }
    $titlePx = tkt_seo_estimate_serp_px($title !== '' ? $title : (isset($pageRow['baseline_title']) ? $pageRow['baseline_title'] : ''), true);
    if ($titleLen > 60 || $titlePx > 580) {
        $warnings[] = 'Judul SEO melebihi lebar ideal SERP Google (~580px / 60 karakter) dan berpotensi terpotong.';
    }

    $descLen = tkt_seo_utf8_len($desc);
    if ($desc !== '' && ($descLen < 40 || $descLen > 200)) {
        $errors[] = 'Deskripsi Meta harus 40 hingga 200 karakter (ideal 120–158 karakter).';
    }
    $descPx = tkt_seo_estimate_serp_px($desc !== '' ? $desc : (isset($pageRow['baseline_description']) ? $pageRow['baseline_description'] : ''), false);
    if ($descLen > 160 || $descPx > 920) {
        $warnings[] = 'Deskripsi Meta melebihi lebar ideal Google (~920px / 158 karakter).';
    }

    // Strict self-domain OG image lock (anti-tracking / anti-external hijack)
    if ($ogImg !== '') {
        if (!filter_var($ogImg, FILTER_VALIDATE_URL)
            || !preg_match('#^https://teknotama\.com/[a-zA-Z0-9._\-/]+\.(?:png|jpg|jpeg|webp)$#i', $ogImg)) {
            $errors[] = 'URL Gambar OG wajib berada di https://teknotama.com/... berformat .png, .jpg, .jpeg, atau .webp.';
        }
    }

    // Robots directive lock on money pages
    $isMoney = !empty($pageRow['is_money_page']);
    if ($robots !== '' && $robots !== 'index, follow' && $robots !== 'noindex, follow') {
        $errors[] = 'Atribut robots hanya mengizinkan "index, follow" atau "noindex, follow".';
    }
    if ($robots === 'noindex, follow' && $isMoney) {
        $role = is_array($user) && isset($user['role']) ? (string) $user['role'] : 'staff';
        $confirmed = !empty($payload['confirm_money_noindex']);
        if (!tkt_mkt_is_admin_only($role) || !$confirmed) {
            $errors[] = 'Halaman utama (Money Page) dikunci "index, follow". Mengubah ke "noindex" wajib Admin IT dengan konfirmasi ganda.';
        }
    }

    // FAQ Schema builder validation (plain text Q&A only, max 8 items)
    $faqClean = array();
    if (isset($payload['faq_items']) && is_array($payload['faq_items'])) {
        foreach (array_slice($payload['faq_items'], 0, 8) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $q = tkt_seo_strip_control_chars(isset($item['q']) ? $item['q'] : '');
            $a = tkt_seo_strip_control_chars(isset($item['a']) ? $item['a'] : '');
            if ($q === '' && $a === '') {
                continue;
            }
            if (tkt_seo_has_dangerous_markup($q) || tkt_seo_has_dangerous_markup($a)) {
                $errors[] = 'Item FAQ Schema tidak boleh mengandung tag HTML atau script.';
                break;
            }
            if (tkt_seo_utf8_len($q) > 220 || tkt_seo_utf8_len($a) > 800) {
                $errors[] = 'Pertanyaan FAQ maks 220 karakter & jawaban maks 800 karakter.';
                break;
            }
            $faqClean[] = array('q' => $q, 'a' => $a);
        }
    }

    // H1 Alignment check
    $effectiveTitle = $title !== '' ? $title : (isset($pageRow['baseline_title']) ? (string) $pageRow['baseline_title'] : '');
    $h1 = isset($pageRow['detected_h1']) ? (string) $pageRow['detected_h1'] : '';
    $h1Score = tkt_seo_compute_h1_alignment($effectiveTitle, $h1);
    if ($title !== '' && $h1 !== '' && $h1Score < 30) {
        $warnings[] = 'Keselarasan Judul SEO dengan H1 rendah (' . $h1Score . '/100). Google berisiko menulis ulang judul secara otomatis jika melenceng dari isi halaman.';
    }

    // Zone-specific guard for TeknoResearch (Google Scholar English metadata rule)
    if ($propertyId === 'teknoresearch' && $title !== '') {
        if (preg_match('/\b(penelitian|analisis|panduan|gratis|cara|terbaru)\b/i', $title)) {
            $warnings[] = 'TeknoResearch wajib mempertahankan metadata berbahasa Inggris demi standar indeksasi Google Scholar (citation_* tetap dikunci).';
        }
    }

    $faqJson = !empty($faqClean) ? json_encode($faqClean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) : '';

    return array(
        'ok'       => empty($errors),
        'errors'   => $errors,
        'warnings' => $warnings,
        'metrics'  => array(
            'title_len' => $titleLen,
            'title_px'  => $titlePx,
            'desc_len'  => $descLen,
            'desc_px'   => $descPx,
            'h1_score'  => $h1Score,
        ),
        'clean'    => array(
            'override_title'       => substr($title, 0, 200),
            'override_title_en'    => substr($titleEn, 0, 200),
            'override_description' => substr($desc, 0, 320),
            'override_og_image'    => $ogImg,
            'override_robots'      => $robots,
            'focus_query'          => substr($focusQ, 0, 140),
            'faq_schema_json'      => is_string($faqJson) ? $faqJson : '',
            'note'                 => substr($note, 0, 300),
        ),
    );
}

function tkt_seo_compile_property_cache($pdo, $propertyId)
{
    $stmt = $pdo->prepare("SELECT url_path, lang, override_title, override_title_en, override_description, override_og_image, override_robots, faq_schema_json, updated_at FROM seo_pages_registry WHERE property_id = ? AND status = 'published'");
    $stmt->execute(array($propertyId));
    $rows = $stmt->fetchAll();

    $compiled = array();
    foreach ($rows as $r) {
        $pathKey = tkt_mkt_normalize_url_path_key($r['url_path']);
        $faqs = array();
        if (!empty($r['faq_schema_json'])) {
            $dec = json_decode((string) $r['faq_schema_json'], true);
            if (is_array($dec)) {
                $faqs = $dec;
            }
        }
        $compiled[$pathKey] = array(
            'title'       => tkt_seo_expand_safe_tokens((string) $r['override_title'], $propertyId),
            'title_en'    => tkt_seo_expand_safe_tokens((string) $r['override_title_en'], $propertyId),
            'description' => tkt_seo_expand_safe_tokens((string) $r['override_description'], $propertyId),
            'og_image'    => (string) $r['override_og_image'],
            'robots'      => (string) $r['override_robots'],
            'faqs'        => $faqs,
            'updated_at'  => (string) $r['updated_at'],
        );
    }

    $outFile = tkt_seo_compiled_dir() . '/' . preg_replace('/[^a-z0-9_]/', '', $propertyId) . '.json';
    tkt_mkt_atomic_write_file($outFile, json_encode($compiled, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    return array('file' => $outFile, 'count' => count($compiled));
}

function tkt_seo_backup_file($absPath, $tag)
{
    if (!is_file($absPath)) {
        return '';
    }
    $safeName = preg_replace('/[^a-zA-Z0-9._\-]/', '_', $tag . '_' . basename($absPath));
    $dest = tkt_seo_backup_dir() . '/' . date('Ymd_His') . '_' . substr(md5(uniqid('', true)), 0, 5) . '_' . $safeName . '.bak';
    @copy($absPath, $dest);
    return $dest;
}

/**
 * Bounded Static HTML Publisher for root Company Profile (/).
 * Enforces mandatory tag integrity check (GTM, dual GSC, AdSense, canonical, cross-portal links).
 */
function tkt_seo_apply_static_root_html($rootBaseDir, $pageRow, $cleanData)
{
    $rel = isset($pageRow['source_file']) ? ltrim((string) $pageRow['source_file'], '/') : '';
    if ($rel === '' || !preg_match('#^[a-z0-9\-]+\.html$#i', $rel) || strtolower($rel) === 'admin-testimoni.html') {
        return array('ok' => false, 'error' => 'File HTML target tidak valid atau dilindungi.');
    }
    $baseReal = realpath($rootBaseDir);
    $targetPath = $baseReal ? realpath($baseReal . '/' . $rel) : false;
    if ($baseReal === false || $targetPath === false || strpos($targetPath, $baseReal) !== 0 || !is_file($targetPath)) {
        return array('ok' => false, 'error' => 'File HTML statis tidak ditemukan di root.');
    }

    $origHtml = (string) @file_get_contents($targetPath);
    if ($origHtml === '') {
        return array('ok' => false, 'error' => 'File HTML statis kosong.');
    }

    $newHtml = $origHtml;
    $title = tkt_seo_expand_safe_tokens($cleanData['override_title'], 'company_profile', $rootBaseDir);
    $titleEn = tkt_seo_expand_safe_tokens($cleanData['override_title_en'], 'company_profile', $rootBaseDir);
    $desc = tkt_seo_expand_safe_tokens($cleanData['override_description'], 'company_profile', $rootBaseDir);
    $ogImg = (string) $cleanData['override_og_image'];
    $robots = (string) $cleanData['override_robots'];

    $escTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $escTitleEn = htmlspecialchars($titleEn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $escDesc = htmlspecialchars($desc, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $escOgImg = htmlspecialchars($ogImg, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    if ($title !== '') {
        $newHtml = preg_replace('#(<title[^>]*>).*?(</title>)#is', '$1' . str_replace(array('\\', '$'), array('\\\\', '\\$'), $escTitle) . '$2', $newHtml, 1);
        $newHtml = preg_replace('#(<meta\s+property=["\']og:title["\']\s+content=["\'])[^"\']*(["\'])#i', '$1' . str_replace(array('\\', '$'), array('\\\\', '\\$'), $escTitle) . '$2', $newHtml, 1);
        $newHtml = preg_replace('#(<meta\s+name=["\']twitter:title["\']\s+content=["\'])[^"\']*(["\'])#i', '$1' . str_replace(array('\\', '$'), array('\\\\', '\\$'), $escTitle) . '$2', $newHtml, 1);
    }
    if ($titleEn !== '') {
        $newHtml = preg_replace('#(<meta\s+name=["\']i18n-title-en["\']\s+content=["\'])[^"\']*(["\'])#i', '$1' . str_replace(array('\\', '$'), array('\\\\', '\\$'), $escTitleEn) . '$2', $newHtml, 1);
    }
    if ($desc !== '') {
        $newHtml = preg_replace('#(<meta\s+name=["\']description["\']\s+content=["\'])[^"\']*(["\'])#i', '$1' . str_replace(array('\\', '$'), array('\\\\', '\\$'), $escDesc) . '$2', $newHtml, 1);
        $newHtml = preg_replace('#(<meta\s+property=["\']og:description["\']\s+content=["\'])[^"\']*(["\'])#i', '$1' . str_replace(array('\\', '$'), array('\\\\', '\\$'), $escDesc) . '$2', $newHtml, 1);
        $newHtml = preg_replace('#(<meta\s+name=["\']twitter:description["\']\s+content=["\'])[^"\']*(["\'])#i', '$1' . str_replace(array('\\', '$'), array('\\\\', '\\$'), $escDesc) . '$2', $newHtml, 1);
    }
    if ($ogImg !== '') {
        $newHtml = preg_replace('#(<meta\s+property=["\']og:image["\']\s+content=["\'])[^"\']*(["\'])#i', '$1' . $escOgImg . '$2', $newHtml, 1);
        $newHtml = preg_replace('#(<meta\s+name=["\']twitter:image["\']\s+content=["\'])[^"\']*(["\'])#i', '$1' . $escOgImg . '$2', $newHtml, 1);
    }
    if ($robots !== '') {
        $newHtml = preg_replace('#(<meta\s+name=["\']robots["\']\s+content=["\'])[^"\']*(["\'])#i', '$1' . htmlspecialchars($robots, ENT_QUOTES, 'UTF-8') . '$2', $newHtml, 1);
    }

    // Managed FAQPage JSON-LD slot (isolated via data-tkt-seo-faq="1")
    $newHtml = preg_replace('#\s*<script[^>]+data-tkt-seo-faq=["\']1["\'][^>]*>.*?</script>#is', '', $newHtml);
    if (!empty($cleanData['faq_schema_json'])) {
        $faqs = json_decode((string) $cleanData['faq_schema_json'], true);
        if (is_array($faqs) && !empty($faqs)) {
            $entities = array();
            foreach ($faqs as $faq) {
                $entities[] = array(
                    '@type'          => 'Question',
                    'name'           => (string) $faq['q'],
                    'acceptedAnswer' => array('@type' => 'Answer', 'text' => (string) $faq['a']),
                );
            }
            $ld = array(
                '@context'   => 'https://schema.org',
                '@type'      => 'FAQPage',
                'mainEntity' => $entities,
            );
            $ldJson = json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
            $scriptTag = "\n    <script type=\"application/ld+json\" data-tkt-seo-faq=\"1\">" . $ldJson . "</script>\n</head>";
            $newHtml = preg_replace('#</head>#i', str_replace(array('\\', '$'), array('\\\\', '\\$'), $scriptTag), $newHtml, 1);
        }
    }

    // Mandatory integrity lock: reject if any required tag disappeared!
    $mustKeep = array(
        'GTM-K8MSKHH7',
        'ehKbz_Mh0isB6s1lvkLJ3ZCRqS-ucsjEG4BLcrimUrg',
        'g8SQX9vg2VbTDHKdi-WT2Mye0YgYLR8kbQbCRaxCw-M',
        'ca-pub-3146007647541379',
        'https://teknotama.com/',
        '/games/?ref=teknotamacom',
        '/teknotools/?ref=teknotamacom',
    );
    foreach ($mustKeep as $needle) {
        if (strpos($origHtml, $needle) !== false && strpos($newHtml, $needle) === false) {
            return array('ok' => false, 'error' => 'Guardrail Integritas: tag wajib "' . $needle . '" hilang. Perubahan dibatalkan.');
        }
    }

    tkt_seo_backup_file($targetPath, 'root');
    if (!tkt_mkt_atomic_write_file($targetPath, $newHtml)) {
        return array('ok' => false, 'error' => 'Gagal menulis file HTML statis (cek izin tulis).');
    }
    return array('ok' => true, 'file' => $rel);
}

/**
 * Dual-Sync Next.js 19 HTML + RSC (__next_f / __next.*.txt) Adapter for /games/ (Phase 9C).
 * Matches .github/scripts/optimize_games_seo.py replacement semantics to guarantee 0 hydration mismatch.
 */
function tkt_seo_replace_exact_and_json($text, $old, $new)
{
    if ($old === '' || $old === $new) {
        return $text;
    }
    $variants = array(array($old, $new));
    $oldH = htmlspecialchars($old, ENT_NOQUOTES, 'UTF-8');
    $newH = htmlspecialchars($new, ENT_NOQUOTES, 'UTF-8');
    if ($oldH !== $old || $newH !== $new) {
        $variants[] = array($oldH, $newH);
    }
    if (strpos($old, '&') !== false || strpos($new, '&') !== false) {
        $variants[] = array(str_replace('&', '\\u0026', $old), str_replace('&', '\\u0026', $new));
    }
    foreach ($variants as $pair) {
        $o = $pair[0];
        $n = $pair[1];
        $text = str_replace($o, $n, $text);
        $oj1 = substr(json_encode($o, JSON_UNESCAPED_UNICODE), 1, -1);
        $nj1 = substr(json_encode($n, JSON_UNESCAPED_UNICODE), 1, -1);
        if ($oj1 !== $o) {
            $text = str_replace($oj1, $nj1, $text);
        }
        $oj2 = substr(json_encode($oj1, JSON_UNESCAPED_UNICODE), 1, -1);
        $nj2 = substr(json_encode($nj1, JSON_UNESCAPED_UNICODE), 1, -1);
        if ($oj2 !== $oj1) {
            $text = str_replace($oj2, $nj2, $text);
        }
    }
    return $text;
}

function tkt_seo_replace_nextjs_head_only($text, $oldVal, $newVal)
{
    if ($oldVal === '' || $oldVal === $newVal) {
        return $text;
    }
    $patterns = array(
        array('<title>' . $oldVal . '</title>', '<title>' . $newVal . '</title>'),
        array('content="' . $oldVal . '"', 'content="' . $newVal . '"'),
        array('"children":"' . $oldVal . '"', '"children":"' . $newVal . '"'),
        array('"content":"' . $oldVal . '"', '"content":"' . $newVal . '"'),
    );
    foreach ($patterns as $p) {
        $text = tkt_seo_replace_exact_and_json($text, $p[0], $p[1]);
    }
    return $text;
}

function tkt_seo_apply_nextjs_rsc_files($gamesBaseDir, $pageRow, $cleanData, $prevEffective = array())
{
    $baseReal = realpath($gamesBaseDir);
    if ($baseReal === false || !is_dir($baseReal)) {
        return array('ok' => false, 'error' => 'Direktori /games/ tidak ditemukan.');
    }

    $urlPath = rtrim((string) $pageRow['url_path'], '/');
    $companions = array();
    if ($urlPath === '/games' || $urlPath === '/games/index.html') {
        $companions = array('index.html', 'index.txt', '__next._full.txt', '__next.__PAGE__.txt');
    } elseif (preg_match('#^/games/play/([a-z0-9\-]+)$#i', $urlPath, $m)) {
        $slug = $m[1];
        $companions = array(
            'play/' . $slug . '.html',
            'play/' . $slug . '.txt',
            'play/' . $slug . '/__next._full.txt',
            'play/' . $slug . '/__next.play/$d$slug/__PAGE__.txt',
        );
    } elseif (preg_match('#^/games/category/([a-z0-9\-]+)$#i', $urlPath, $m)) {
        $cat = $m[1];
        $companions = array(
            'category/' . $cat . '.html',
            'category/' . $cat . '.txt',
            'category/' . $cat . '/__next._full.txt',
            'category/' . $cat . '/__next.category/$d$category/__PAGE__.txt',
        );
    } else {
        return array('ok' => false, 'error' => 'Rute /games/ tidak dikenali untuk patch Next.js RSC.');
    }

    $oldTitle = !empty($prevEffective['title']) ? (string) $prevEffective['title'] : (string) $pageRow['baseline_title'];
    $oldDesc = !empty($prevEffective['description']) ? (string) $prevEffective['description'] : (string) $pageRow['baseline_description'];
    $newTitle = tkt_seo_expand_safe_tokens($cleanData['override_title'], 'teknogame', dirname($baseReal));
    $newDesc = tkt_seo_expand_safe_tokens($cleanData['override_description'], 'teknogame', dirname($baseReal));

    $patchedFiles = array();
    foreach ($companions as $rel) {
        $full = realpath($baseReal . '/' . $rel);
        if ($full === false || strpos($full, $baseReal) !== 0 || !is_file($full)) {
            continue;
        }
        $txt = (string) @file_get_contents($full);
        $updated = $txt;
        if ($newTitle !== '' && $oldTitle !== '' && $newTitle !== $oldTitle) {
            $updated = tkt_seo_replace_nextjs_head_only($updated, $oldTitle, $newTitle);
        }
        if ($newDesc !== '' && $oldDesc !== '' && $newDesc !== $oldDesc) {
            $updated = tkt_seo_replace_nextjs_head_only($updated, $oldDesc, $newDesc);
        }
        if ($updated !== $txt) {
            tkt_seo_backup_file($full, 'games');
            if (!tkt_mkt_atomic_write_file($full, $updated)) {
                return array('ok' => false, 'error' => 'Gagal menulis file Next.js RSC: ' . $rel);
            }
            $patchedFiles[] = $rel;
        }
    }

    return array('ok' => true, 'patched' => $patchedFiles);
}

function tkt_seo_get_page_row($pdo, $propertyId, $pageKey)
{
    $stmt = $pdo->prepare('SELECT * FROM seo_pages_registry WHERE property_id = ? AND page_key = ? LIMIT 1');
    $stmt->execute(array($propertyId, $pageKey));
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

function tkt_seo_save_draft($pdo, $propertyId, $pageKey, $payload, $user, $config)
{
    $pageRow = tkt_seo_get_page_row($pdo, $propertyId, $pageKey);
    if ($pageRow === null) {
        return array('ok' => false, 'status' => 404, 'error' => 'Halaman tidak ditemukan di inventaris SEO.');
    }
    $val = tkt_seo_validate_payload($propertyId, $pageRow, $payload, $user);
    if (empty($val['ok'])) {
        return array('ok' => false, 'status' => 422, 'error' => implode(' ', $val['errors']), 'errors' => $val['errors'], 'warnings' => $val['warnings']);
    }
    $c = $val['clean'];
    $now = date('Y-m-d H:i:s');
    $actor = isset($user['username']) ? (string) $user['username'] : 'system';
    $stmt = $pdo->prepare(
        "UPDATE seo_pages_registry SET
            override_title = ?, override_title_en = ?, override_description = ?,
            override_og_image = ?, override_robots = ?, faq_schema_json = ?, focus_query = ?,
            status = CASE WHEN status = 'published' THEN 'published' ELSE 'draft' END,
            updated_by = ?, updated_at = ?
         WHERE property_id = ? AND page_key = ?"
    );
    $stmt->execute(array(
        $c['override_title'], $c['override_title_en'], $c['override_description'],
        $c['override_og_image'], $c['override_robots'], $c['faq_schema_json'], $c['focus_query'],
        $actor, $now, $propertyId, $pageKey,
    ));

    $revNo = tkt_seo_next_revision_no($pdo, $propertyId, $pageKey);
    $stmtRev = $pdo->prepare(
        'INSERT INTO seo_revisions (property_id, page_key, revision_no, action_type, before_json, after_json, note, actor_username, actor_ip, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtRev->execute(array(
        $propertyId, $pageKey, $revNo, 'draft',
        json_encode(tkt_seo_snapshot_fields($pageRow), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $c['note'] !== '' ? $c['note'] : 'Simpan draf SEO',
        $actor, tkt_mkt_get_client_ip(), $now,
    ));

    return array('ok' => true, 'page' => tkt_seo_get_page_row($pdo, $propertyId, $pageKey), 'warnings' => $val['warnings'], 'metrics' => $val['metrics']);
}

function tkt_seo_snapshot_fields($row)
{
    return array(
        'override_title'       => isset($row['override_title']) ? (string) $row['override_title'] : '',
        'override_title_en'    => isset($row['override_title_en']) ? (string) $row['override_title_en'] : '',
        'override_description' => isset($row['override_description']) ? (string) $row['override_description'] : '',
        'override_og_image'    => isset($row['override_og_image']) ? (string) $row['override_og_image'] : '',
        'override_robots'      => isset($row['override_robots']) ? (string) $row['override_robots'] : '',
        'faq_schema_json'      => isset($row['faq_schema_json']) ? (string) $row['faq_schema_json'] : '',
        'focus_query'          => isset($row['focus_query']) ? (string) $row['focus_query'] : '',
        'status'               => isset($row['status']) ? (string) $row['status'] : 'baseline',
    );
}

function tkt_seo_next_revision_no($pdo, $propertyId, $pageKey)
{
    $stmt = $pdo->prepare('SELECT COALESCE(MAX(revision_no), 0) AS mx FROM seo_revisions WHERE property_id = ? AND page_key = ?');
    $stmt->execute(array($propertyId, $pageKey));
    $r = $stmt->fetch();
    return (is_array($r) ? (int) $r['mx'] : 0) + 1;
}

function tkt_seo_publish($pdo, $propertyId, $pageKey, $payload, $user, $config, $rootBaseDir = '', $actionType = 'publish')
{
    $pageRow = tkt_seo_get_page_row($pdo, $propertyId, $pageKey);
    if ($pageRow === null) {
        return array('ok' => false, 'status' => 404, 'error' => 'Halaman tidak ditemukan di inventaris SEO.');
    }
    $val = tkt_seo_validate_payload($propertyId, $pageRow, $payload, $user);
    if (empty($val['ok'])) {
        return array('ok' => false, 'status' => 422, 'error' => implode(' ', $val['errors']), 'errors' => $val['errors'], 'warnings' => $val['warnings']);
    }

    $c = $val['clean'];
    $base = $rootBaseDir !== '' ? rtrim($rootBaseDir, '/\\') : tkt_seo_default_root_dir();
    $prevEffective = array(
        'title'       => $pageRow['override_title'] !== '' ? (string) $pageRow['override_title'] : (string) $pageRow['baseline_title'],
        'description' => $pageRow['override_description'] !== '' ? (string) $pageRow['override_description'] : (string) $pageRow['baseline_description'],
    );

    // Execute zone-specific delivery adapter before finalizing DB publish state
    $adapterResult = array('ok' => true, 'mode' => $pageRow['delivery_mode']);
    if ($pageRow['delivery_mode'] === 'static_html') {
        $adapterResult = tkt_seo_apply_static_root_html($base, $pageRow, $c);
        if (empty($adapterResult['ok'])) {
            return array('ok' => false, 'status' => 422, 'error' => $adapterResult['error']);
        }
    } elseif ($pageRow['delivery_mode'] === 'nextjs_rsc') {
        $adapterResult = tkt_seo_apply_nextjs_rsc_files($base . '/games', $pageRow, $c, $prevEffective);
        if (empty($adapterResult['ok'])) {
            return array('ok' => false, 'status' => 422, 'error' => $adapterResult['error']);
        }
    }

    $now = date('Y-m-d H:i:s');
    $actor = isset($user['username']) ? (string) $user['username'] : 'system';
    $beforeSnap = tkt_seo_snapshot_fields($pageRow);

    $stmt = $pdo->prepare(
        "UPDATE seo_pages_registry SET
            override_title = ?, override_title_en = ?, override_description = ?,
            override_og_image = ?, override_robots = ?, faq_schema_json = ?, focus_query = ?,
            status = 'published', updated_by = ?, updated_at = ?
         WHERE property_id = ? AND page_key = ?"
    );
    $stmt->execute(array(
        $c['override_title'], $c['override_title_en'], $c['override_description'],
        $c['override_og_image'], $c['override_robots'], $c['faq_schema_json'], $c['focus_query'],
        $actor, $now, $propertyId, $pageKey,
    ));

    $revNo = tkt_seo_next_revision_no($pdo, $propertyId, $pageKey);
    $stmtRev = $pdo->prepare(
        'INSERT INTO seo_revisions (property_id, page_key, revision_no, action_type, before_json, after_json, note, actor_username, actor_ip, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtRev->execute(array(
        $propertyId, $pageKey, $revNo, $actionType,
        json_encode($beforeSnap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $c['note'] !== '' ? $c['note'] : ($actionType === 'rollback' ? 'Rollback versi sebelumnya' : 'Terbitkan perubahan SEO'),
        $actor, tkt_mkt_get_client_ip(), $now,
    ));
    $revId = (int) $pdo->lastInsertId();

    $compiled = tkt_seo_compile_property_cache($pdo, $propertyId);

    // Keep games/seo_overrides.json synced when publishing TeknoGame (if directory writable)
    if ($propertyId === 'teknogame' && is_dir($base . '/games') && is_writable($base . '/games')) {
        $bundle = tkt_seo_export_patch_bundle($pdo, 'teknogame');
        tkt_mkt_atomic_write_file($base . '/games/seo_overrides.json', json_encode($bundle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }

    tkt_mkt_log('seo_cms', 'INFO', '[' . $propertyId . '] ' . strtoupper($actionType) . ' ' . $pageRow['url_path'] . ' (rev #' . $revNo . ')', $actor, $config);

    return array(
        'ok'          => true,
        'revision_id' => $revId,
        'revision_no' => $revNo,
        'page'        => tkt_seo_get_page_row($pdo, $propertyId, $pageKey),
        'compiled'    => $compiled,
        'adapter'     => $adapterResult,
        'warnings'    => $val['warnings'],
        'metrics'     => $val['metrics'],
    );
}

function tkt_seo_rollback($pdo, $propertyId, $pageKey, $revisionId, $user, $config, $rootBaseDir = '')
{
    $stmt = $pdo->prepare('SELECT * FROM seo_revisions WHERE id = ? AND property_id = ? AND page_key = ? LIMIT 1');
    $stmt->execute(array((int) $revisionId, $propertyId, $pageKey));
    $rev = $stmt->fetch();
    if (!is_array($rev)) {
        return array('ok' => false, 'status' => 404, 'error' => 'Riwayat revisi tidak ditemukan.');
    }
    $before = json_decode((string) $rev['before_json'], true);
    if (!is_array($before)) {
        return array('ok' => false, 'status' => 422, 'error' => 'Snapshot sebelum revisi tidak valid.');
    }
    $pageRow = tkt_seo_get_page_row($pdo, $propertyId, $pageKey);
    if ($pageRow === null) {
        return array('ok' => false, 'status' => 404, 'error' => 'Halaman tidak ditemukan.');
    }

    // If rolling back to original baseline values, restore baseline title/description on static adapters
    $restorePayload = array(
        'override_title'       => !empty($before['override_title']) ? (string) $before['override_title'] : (string) $pageRow['baseline_title'],
        'override_title_en'    => !empty($before['override_title_en']) ? (string) $before['override_title_en'] : (string) $pageRow['baseline_title_en'],
        'override_description' => !empty($before['override_description']) ? (string) $before['override_description'] : (string) $pageRow['baseline_description'],
        'override_og_image'    => isset($before['override_og_image']) ? (string) $before['override_og_image'] : '',
        'override_robots'      => isset($before['override_robots']) ? (string) $before['override_robots'] : '',
        'focus_query'          => isset($before['focus_query']) ? (string) $before['focus_query'] : '',
        'faq_items'            => (!empty($before['faq_schema_json']) ? (json_decode((string) $before['faq_schema_json'], true) ?: array()) : array()),
        'note'                 => 'Rollback ke kondisi sebelum revisi #' . (int) $rev['revision_no'],
        'confirm_money_noindex' => false,
    );

    return tkt_seo_publish($pdo, $propertyId, $pageKey, $restorePayload, $user, $config, $rootBaseDir, 'rollback');
}

function tkt_seo_export_patch_bundle($pdo, $propertyId)
{
    $stmt = $pdo->prepare("SELECT url_path, override_title, override_title_en, override_description, override_og_image, override_robots, faq_schema_json, focus_query, updated_by, updated_at FROM seo_pages_registry WHERE property_id = ? AND status = 'published' ORDER BY url_path ASC");
    $stmt->execute(array($propertyId));
    $rows = $stmt->fetchAll();
    $pages = array();
    foreach ($rows as $r) {
        $faqs = array();
        if (!empty($r['faq_schema_json'])) {
            $dec = json_decode((string) $r['faq_schema_json'], true);
            if (is_array($dec)) {
                $faqs = $dec;
            }
        }
        $pages[(string) $r['url_path']] = array(
            'title'       => (string) $r['override_title'],
            'title_en'    => (string) $r['override_title_en'],
            'description' => (string) $r['override_description'],
            'og_image'    => (string) $r['override_og_image'],
            'robots'      => (string) $r['override_robots'],
            'faqs'        => $faqs,
            'focus_query' => (string) $r['focus_query'],
            'updated_by'  => (string) $r['updated_by'],
            'updated_at'  => (string) $r['updated_at'],
        );
    }
    return array(
        'property_id' => $propertyId,
        'exported_at' => date('c'),
        'pages'       => $pages,
    );
}
