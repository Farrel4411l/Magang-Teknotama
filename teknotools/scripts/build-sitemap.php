<?php
/**
 * TeknoTools — Bilingual XML Sitemap Generator (CLI, PHP 8.3-strict)
 *
 * Menghasilkan teknotools/sitemap.xml lengkap dengan xhtml:link hreflang
 * tanpa menyentuh ../sitemap.xml B2B utama (harus tetap 10 URL).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$entries = [];
$today = date('Y-m-d');

// 1. Hub (/id/ & /en/)
$entries[] = [
    'id'         => tkt_url('id', '', true),
    'en'         => tkt_url('en', '', true),
    'lastmod'    => $today,
    'changefreq' => 'weekly',
    'priority'   => '1.0',
];

// 2. Active Tools
foreach ($tktActiveTools as $tool) {
    $entries[] = [
        'id'         => tkt_tool_url('id', $tool, true),
        'en'         => tkt_tool_url('en', $tool, true),
        'lastmod'    => $tool['date_modified'] ?? $today,
        'changefreq' => 'weekly',
        'priority'   => '0.9',
    ];
}

// 3. Active Categories Only (anti kategori kosong)
foreach ($tktCategories as $cat) {
    $catTools = tkt_tools_for_category($tktTools, $cat['id']);
    if (count($catTools) === 0) {
        continue;
    }
    $entries[] = [
        'id'         => tkt_category_url('id', $cat, true),
        'en'         => tkt_category_url('en', $cat, true),
        'lastmod'    => $today,
        'changefreq' => 'weekly',
        'priority'   => '0.8',
    ];
}

// 4. Request Board & Pricing Page
$entries[] = [
    'id'         => tkt_url('id', 'request-tool', true),
    'en'         => tkt_url('en', 'request-tool', true),
    'lastmod'    => $today,
    'changefreq' => 'daily',
    'priority'   => '0.7',
];
$entries[] = [
    'id'         => tkt_url('id', tkt_auth_slug('id', 'pricing'), true),
    'en'         => tkt_url('en', tkt_auth_slug('en', 'pricing'), true),
    'lastmod'    => $today,
    'changefreq' => 'weekly',
    'priority'   => '0.8',
];

// 5. 4 Trust Pages
foreach (['about', 'privacy-policy', 'terms', 'contact'] as $trustKey) {
    $entries[] = [
        'id'         => tkt_url('id', tkt_trust_slug('id', $trustKey), true),
        'en'         => tkt_url('en', tkt_trust_slug('en', $trustKey), true),
        'lastmod'    => $today,
        'changefreq' => 'monthly',
        'priority'   => '0.6',
    ];
}

$xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
$xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:xhtml=\"http://www.w3.org/1999/xhtml\">\n";

foreach ($entries as $pair) {
    foreach (['id', 'en'] as $langKey) {
        $loc = $pair[$langKey];
        $xml .= "  <url>\n";
        $xml .= "    <loc>" . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n";
        $xml .= "    <xhtml:link rel=\"alternate\" hreflang=\"id\" href=\"" . htmlspecialchars($pair['id'], ENT_XML1, 'UTF-8') . "\"/>\n";
        $xml .= "    <xhtml:link rel=\"alternate\" hreflang=\"en\" href=\"" . htmlspecialchars($pair['en'], ENT_XML1, 'UTF-8') . "\"/>\n";
        $xml .= "    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"" . htmlspecialchars($pair['en'], ENT_XML1, 'UTF-8') . "\"/>\n";
        $xml .= "    <lastmod>" . htmlspecialchars($pair['lastmod'], ENT_XML1, 'UTF-8') . "</lastmod>\n";
        $xml .= "    <changefreq>" . htmlspecialchars($pair['changefreq'], ENT_XML1, 'UTF-8') . "</changefreq>\n";
        $xml .= "    <priority>" . htmlspecialchars($pair['priority'], ENT_XML1, 'UTF-8') . "</priority>\n";
        $xml .= "  </url>\n";
    }
}

$xml .= "</urlset>\n";

$outPath = TKT_TOOLS_ROOT . '/sitemap.xml';
file_put_contents($outPath, $xml, LOCK_EX);
echo 'Generated sitemap.xml with ' . (count($entries) * 2) . ' bilingual URLs.' . PHP_EOL;
