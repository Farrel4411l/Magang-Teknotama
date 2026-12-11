<?php
/**
 * TeknoResearch — Dynamic Sitemap XML (Bilingual hreflang) & Atom 1.0 Feed Generator (PHP 8.3-strict)
 */

declare(strict_types=1);

final class FeedGenerator
{
    public static function buildSitemapXml(ContentRepository $repo): string
    {
        $papers = $repo->getAllPapers(false);
        $entities = $repo->getAllEntities(false);
        $authors = $repo->getAllAuthors(false);

        $latestDate = count($papers) > 0 ? (string) ($papers[0]['updated_date'] ?? $papers[0]['published_date'] ?? date('Y-m-d')) : date('Y-m-d');

        $routes = [
            ['subpath' => '', 'lastmod' => $latestDate, 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['subpath' => 'papers', 'lastmod' => $latestDate, 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['subpath' => 'entities', 'lastmod' => date('Y-m-d'), 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['subpath' => 'about', 'lastmod' => date('Y-m-d'), 'changefreq' => 'monthly', 'priority' => '0.6'],
        ];

        foreach ($papers as $paper) {
            $slug = (string) ($paper['slug'] ?? '');
            $mod = (string) ($paper['updated_date'] ?? $paper['published_date'] ?? $latestDate);
            $routes[] = [
                'subpath'    => 'papers/' . $slug,
                'lastmod'    => $mod,
                'changefreq' => 'monthly',
                'priority'   => '0.9',
            ];
        }

        foreach ($entities as $entity) {
            $slug = (string) ($entity['slug'] ?? '');
            $routes[] = [
                'subpath'    => 'entities/' . $slug,
                'lastmod'    => substr((string) ($entity['updated_at'] ?? $latestDate), 0, 10),
                'changefreq' => 'monthly',
                'priority'   => '0.7',
            ];
        }

        foreach ($authors as $author) {
            $slug = (string) ($author['slug'] ?? '');
            $routes[] = [
                'subpath'    => 'authors/' . $slug,
                'lastmod'    => substr((string) ($author['updated_at'] ?? $latestDate), 0, 10),
                'changefreq' => 'monthly',
                'priority'   => '0.6',
            ];
        }

        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';

        foreach ($routes as $route) {
            $idUrl = tr_lang_url('id', $route['subpath'], true);
            $enUrl = tr_lang_url('en', $route['subpath'], true);
            foreach (['id' => $idUrl, 'en' => $enUrl] as $loc) {
                $xml[] = '  <url>';
                $xml[] = '    <loc>' . tr_e($loc) . '</loc>';
                $xml[] = '    <lastmod>' . tr_e($route['lastmod']) . '</lastmod>';
                $xml[] = '    <changefreq>' . tr_e($route['changefreq']) . '</changefreq>';
                $xml[] = '    <priority>' . tr_e($route['priority']) . '</priority>';
                $xml[] = '    <xhtml:link rel="alternate" hreflang="id" href="' . tr_e($idUrl) . '"/>';
                $xml[] = '    <xhtml:link rel="alternate" hreflang="en" href="' . tr_e($enUrl) . '"/>';
                $xml[] = '    <xhtml:link rel="alternate" hreflang="x-default" href="' . tr_e($enUrl) . '"/>';
                $xml[] = '  </url>';
            }
        }

        $xml[] = '</urlset>';
        return implode("\n", $xml) . "\n";
    }

    public static function buildAtomFeedXml(ContentRepository $repo): string
    {
        $papers = array_slice($repo->getAllPapers(false), 0, 25);
        $updatedIso = date(DATE_ATOM);
        if (count($papers) > 0) {
            $d = (string) ($papers[0]['updated_date'] ?? $papers[0]['published_date'] ?? date('Y-m-d'));
            $ts = strtotime($d);
            if ($ts !== false) {
                $updatedIso = date(DATE_ATOM, $ts);
            }
        }

        $feedUrl = tr_url('feed.xml', true);
        $hubUrl = tr_lang_url('en', '', true);

        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<feed xmlns="http://www.w3.org/2005/Atom">';
        $xml[] = '  <title>' . tr_e(TR_SITE_NAME . ' — ' . TR_ORG_NAME) . '</title>';
        $xml[] = '  <subtitle>Applied systems research, technical whitepapers, preprints, and engineering benchmarks.</subtitle>';
        $xml[] = '  <link href="' . tr_e($feedUrl) . '" rel="self" type="application/atom+xml"/>';
        $xml[] = '  <link href="' . tr_e($hubUrl) . '" rel="alternate" type="text/html"/>';
        $xml[] = '  <id>' . tr_e($hubUrl) . '</id>';
        $xml[] = '  <updated>' . tr_e($updatedIso) . '</updated>';

        foreach ($papers as $paper) {
            $slug = (string) ($paper['slug'] ?? '');
            $paperUrl = tr_lang_url('en', 'papers/' . $slug, true);
            $pdfUrl = tr_url('papers/' . $slug . '/paper.pdf', true);
            $pubTs = strtotime((string) ($paper['published_date'] ?? 'now')) ?: time();
            $updTs = strtotime((string) ($paper['updated_date'] ?? $paper['published_date'] ?? 'now')) ?: $pubTs;

            $xml[] = '  <entry>';
            $xml[] = '    <title>' . tr_e((string) ($paper['title'] ?? '')) . '</title>';
            $xml[] = '    <link href="' . tr_e($paperUrl) . '" rel="alternate" type="text/html"/>';
            $xml[] = '    <link href="' . tr_e($pdfUrl) . '" rel="enclosure" type="application/pdf" length="' . (int) ($paper['_pdf_size'] ?? 0) . '"/>';
            $xml[] = '    <id>' . tr_e($paperUrl) . '</id>';
            $xml[] = '    <published>' . tr_e(date(DATE_ATOM, $pubTs)) . '</published>';
            $xml[] = '    <updated>' . tr_e(date(DATE_ATOM, $updTs)) . '</updated>';
            foreach ((array) ($paper['_authors'] ?? []) as $au) {
                $xml[] = '    <author><name>' . tr_e((string) ($au['name'] ?? TR_ORG_NAME)) . '</name></author>';
            }
            foreach ((array) ($paper['topics'] ?? []) as $topic) {
                $xml[] = '    <category term="' . tr_e((string) $topic) . '"/>';
            }
            $xml[] = '    <summary type="text">' . tr_e((string) ($paper['abstract'] ?? '')) . '</summary>';
            $xml[] = '  </entry>';
        }

        $xml[] = '</feed>';
        return implode("\n", $xml) . "\n";
    }
}
