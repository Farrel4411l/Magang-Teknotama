<?php
/**
 * TeknoResearch — Automated Academic SEO, Google Scholar, JSON-LD & Sitemap Audit (CLI)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/App.php';

$app = new App();
$router = new Router($app);
$repo = $app->repo();

$papers = $repo->getAllPapers(false);
$entities = $repo->getAllEntities(false);
$authors = $repo->getAllAuthors(false);

$routes = [
    ['uri' => '/teknoresearch/id/', 'lang' => 'id', 'kind' => 'hub', 'subpath' => ''],
    ['uri' => '/teknoresearch/en/', 'lang' => 'en', 'kind' => 'hub', 'subpath' => ''],
    ['uri' => '/teknoresearch/id/papers/', 'lang' => 'id', 'kind' => 'catalog', 'subpath' => 'papers'],
    ['uri' => '/teknoresearch/en/papers/', 'lang' => 'en', 'kind' => 'catalog', 'subpath' => 'papers'],
    ['uri' => '/teknoresearch/id/entities/', 'lang' => 'id', 'kind' => 'entities', 'subpath' => 'entities'],
    ['uri' => '/teknoresearch/en/entities/', 'lang' => 'en', 'kind' => 'entities', 'subpath' => 'entities'],
    ['uri' => '/teknoresearch/id/about/', 'lang' => 'id', 'kind' => 'about', 'subpath' => 'about'],
    ['uri' => '/teknoresearch/en/about/', 'lang' => 'en', 'kind' => 'about', 'subpath' => 'about'],
];

foreach ($papers as $p) {
    $slug = (string) $p['slug'];
    $routes[] = ['uri' => "/teknoresearch/id/papers/{$slug}/", 'lang' => 'id', 'kind' => 'paper', 'subpath' => "papers/{$slug}", 'paper' => $p];
    $routes[] = ['uri' => "/teknoresearch/en/papers/{$slug}/", 'lang' => 'en', 'kind' => 'paper', 'subpath' => "papers/{$slug}", 'paper' => $p];
}
foreach ($entities as $e) {
    $slug = (string) $e['slug'];
    $routes[] = ['uri' => "/teknoresearch/id/entities/{$slug}/", 'lang' => 'id', 'kind' => 'entity', 'subpath' => "entities/{$slug}"];
    $routes[] = ['uri' => "/teknoresearch/en/entities/{$slug}/", 'lang' => 'en', 'kind' => 'entity', 'subpath' => "entities/{$slug}"];
}
foreach ($authors as $a) {
    $slug = (string) $a['slug'];
    $routes[] = ['uri' => "/teknoresearch/id/authors/{$slug}/", 'lang' => 'id', 'kind' => 'author', 'subpath' => "authors/{$slug}"];
    $routes[] = ['uri' => "/teknoresearch/en/authors/{$slug}/", 'lang' => 'en', 'kind' => 'author', 'subpath' => "authors/{$slug}"];
}

$errors = [];
$passed = 0;

$renderUri = static function (string $uri) use ($router): string {
    $_SERVER['REQUEST_URI'] = $uri;
    $_GET = [];
    ob_start();
    $router->dispatch($uri);
    return (string) ob_get_clean();
};

foreach ($routes as $rt) {
    $uri = $rt['uri'];
    $html = $renderUri($uri);
    $passed++;

    // 1. Check GTM Isolation
    if (!str_contains($html, TR_GTM_ID)) {
        $errors[] = "{$uri}: Missing GTM container " . TR_GTM_ID;
    }
    if (str_contains($html, 'GTM-NK99NBN3')) {
        $errors[] = "{$uri}: Forbidden internal marketing GTM container leaked";
    }

    // 2. Check <html lang>
    if (preg_match('/<html\s+lang="' . preg_quote($rt['lang'], '/') . '"/', $html) !== 1) {
        $errors[] = "{$uri}: Missing or mismatched <html lang=\"{$rt['lang']}\">";
    }

    // 3. Title <= 60 chars and no double-escape
    if (preg_match('/<title>([^<]+)<\/title>/', $html, $tm) !== 1) {
        $errors[] = "{$uri}: Missing <title>";
    } else {
        $rawTitle = html_entity_decode($tm[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if (mb_strlen($rawTitle, 'UTF-8') > 60) {
            $errors[] = "{$uri}: <title> exceeds 60 chars (" . mb_strlen($rawTitle, 'UTF-8') . "): {$rawTitle}";
        }
        if (str_contains($tm[1], '&amp;amp;')) {
            $errors[] = "{$uri}: Double-escaped entity in <title>";
        }
    }

    // 4. Meta description 50..160 chars
    if (preg_match('/<meta\s+name="description"\s+content="([^"]*)"/', $html, $dm) !== 1) {
        $errors[] = "{$uri}: Missing meta description";
    } else {
        $desc = html_entity_decode($dm[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $dLen = mb_strlen($desc, 'UTF-8');
        if ($dLen < 50 || $dLen > 160) {
            $errors[] = "{$uri}: Meta description length {$dLen} out of 50..160 bounds";
        }
    }

    // 5. Exactly 1 H1 and no double-escape
    preg_match_all('/<h1\b[^>]*>(.*?)<\/h1>/s', $html, $h1Matches);
    if (count($h1Matches[0]) !== 1) {
        $errors[] = "{$uri}: Expected 1 <h1>, found " . count($h1Matches[0]);
    } elseif (str_contains($h1Matches[1][0], '&amp;amp;') || str_contains($h1Matches[1][0], '&amp;lt;')) {
        $errors[] = "{$uri}: Double-escaped entity in <h1>";
    }

    // 6. Canonical self-referencing & hreflang
    $expectedCanonical = 'https://teknotama.com' . $uri;
    if (!str_contains($html, '<link rel="canonical" href="' . tr_e($expectedCanonical) . '">')) {
        $errors[] = "{$uri}: Canonical mismatch (expected {$expectedCanonical})";
    }
    $idAlt = tr_lang_url('id', $rt['subpath'], true);
    $enAlt = tr_lang_url('en', $rt['subpath'], true);
    if (!str_contains($html, '<link rel="alternate" hreflang="id" href="' . tr_e($idAlt) . '">')
        || !str_contains($html, '<link rel="alternate" hreflang="en" href="' . tr_e($enAlt) . '">')
        || !str_contains($html, '<link rel="alternate" hreflang="x-default" href="' . tr_e($enAlt) . '">')) {
        $errors[] = "{$uri}: Incomplete or mismatched hreflang alternates";
    }

    // 7. JSON-LD valid
    if (preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $jm) !== 1) {
        $errors[] = "{$uri}: Missing JSON-LD block";
    } else {
        $decoded = json_decode($jm[1], true);
        if (!is_array($decoded) || empty($decoded['@graph'])) {
            $errors[] = "{$uri}: Invalid JSON-LD @graph payload";
        }
    }

    // 8. Paper Google Scholar Meta Consolidation
    if ($rt['kind'] === 'paper') {
        $p = $rt['paper'];
        $slug = (string) $p['slug'];
        $requiredScholar = [
            'citation_title',
            'citation_author',
            'citation_publication_date',
            'citation_pdf_url',
            'citation_abstract_html_url',
            'citation_publisher',
            'citation_keywords',
        ];
        foreach ($requiredScholar as $metaName) {
            if (!str_contains($html, '<meta name="' . $metaName . '"')) {
                $errors[] = "{$uri}: Missing Google Scholar tag {$metaName}";
            }
        }
        if (!str_contains($html, tr_lang_url('en', 'papers/' . $slug, true))) {
            $errors[] = "{$uri}: citation_abstract_html_url must consolidate to English URL";
        }
        if (!str_contains($html, '"ScholarlyArticle"')) {
            $errors[] = "{$uri}: Missing ScholarlyArticle in JSON-LD";
        }
    }
}

// 9. Verify Sitemap XML & Atom Feed
$sitemapXml = $renderUri('/teknoresearch/sitemap.xml');
$passed++;
$sxe = @simplexml_load_string($sitemapXml);
if ($sxe === false) {
    $errors[] = '/teknoresearch/sitemap.xml: Invalid XML';
} else {
    foreach ($routes as $rt) {
        $abs = 'https://teknotama.com' . $rt['uri'];
        if (!str_contains($sitemapXml, $abs)) {
            $errors[] = "/teknoresearch/sitemap.xml: Missing URL {$abs}";
        }
    }
    if (str_contains($sitemapXml, '/admin/')) {
        $errors[] = '/teknoresearch/sitemap.xml: Must never include /admin/';
    }
}

$feedXml = $renderUri('/teknoresearch/feed.xml');
$passed++;
$fxe = @simplexml_load_string($feedXml);
if ($fxe === false) {
    $errors[] = '/teknoresearch/feed.xml: Invalid Atom XML';
}

echo "Audited {$passed} public routes & XML endpoints.\n";
if (count($errors) > 0) {
    foreach ($errors as $e) {
        fwrite(STDERR, "[FAIL] {$e}\n");
    }
    exit(1);
}

echo "[PASS] 100% SEO, Google Scholar, JSON-LD, hreflang, Sitemap & Feed checks passed.\n";
