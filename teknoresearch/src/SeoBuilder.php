<?php
/**
 * TeknoResearch — English SEO Metadata, Google Scholar Tags, & JSON-LD @graph Builder (PHP 8.3-strict)
 *
 * Keputusan Arsitektur #3:
 * - Walaupun UI tersedia dalam /id/ dan /en/, seluruh metadata SEO (<title>, <meta description>,
 *   OpenGraph/Twitter, Google Scholar citation_*, dan JSON-LD) selalu berbahasa Inggris.
 * - citation_abstract_html_url dikonsolidasi ke URL kanonik Inggris (/en/papers/{slug}/).
 */

declare(strict_types=1);

final class SeoBuilder
{
    /**
     * Thin read-only SEO Hub override hook (< 0.1 ms, zero effect when compiled file is absent).
     * Strictly preserves canonical, hreflang, and Google Scholar citation_* tags.
     *
     * @param array<string, mixed> $seo
     * @return array<string, mixed>
     */
    private static function applySeoHubOverride(array $seo): array
    {
        $robots = strtolower((string) ($seo['robots'] ?? 'index, follow'));
        if (str_contains($robots, 'noindex') || empty($seo['canonical'])) {
            return $seo;
        }
        $compiledFile = dirname(__DIR__, 2) . '/marketing/data/seo_compiled/teknoresearch.json';
        if (!is_file($compiledFile) || !is_readable($compiledFile)) {
            return $seo;
        }
        $raw = @file_get_contents($compiledFile);
        $map = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($map)) {
            return $seo;
        }
        $path = (string) (parse_url((string) $seo['canonical'], PHP_URL_PATH) ?? '');
        if ($path === '' || !isset($map[$path]) || !is_array($map[$path])) {
            return $seo;
        }
        $ov = $map[$path];
        if (!empty($ov['title']) && is_string($ov['title'])) {
            $seo['title'] = $ov['title'];
        }
        if (!empty($ov['description']) && is_string($ov['description'])) {
            $seo['description'] = $ov['description'];
        }
        if (!empty($ov['og_image']) && is_string($ov['og_image']) && str_starts_with($ov['og_image'], 'https://teknotama.com/')) {
            $seo['og_image'] = $ov['og_image'];
        }
        if (!empty($ov['faqs']) && is_array($ov['faqs']) && !empty($seo['json_ld']['@graph']) && is_array($seo['json_ld']['@graph'])) {
            $entities = [];
            foreach ($ov['faqs'] as $faq) {
                if (is_array($faq) && !empty($faq['q']) && !empty($faq['a'])) {
                    $entities[] = [
                        '@type'          => 'Question',
                        'name'           => (string) $faq['q'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => (string) $faq['a']],
                    ];
                }
            }
            if ($entities !== []) {
                $seo['json_ld']['@graph'][] = [
                    '@type'      => 'FAQPage',
                    'mainEntity' => $entities,
                ];
            }
        }
        return $seo;
    }

    /**
     * @param array<string, mixed> $seo
     */
    public static function renderHeadTags(array $seo): string
    {
        $seo = self::applySeoHubOverride($seo);
        $title = tr_truncate((string) ($seo['title'] ?? 'TeknoResearch | PT Teknotama Prakarsa Mulia'), 60);
        $desc = tr_truncate((string) ($seo['description'] ?? 'Applied systems research, whitepapers, and benchmarks by PT Teknotama Prakarsa Mulia.'), 160);
        $canonical = (string) ($seo['canonical'] ?? tr_lang_url('en', '', true));
        $robots = (string) ($seo['robots'] ?? 'index, follow');
        $ogType = (string) ($seo['og_type'] ?? 'website');
        $ogImage = (string) ($seo['og_image'] ?? tr_url('assets/img/og-teknoresearch.png', true));

        $lines = [];
        $lines[] = '<title>' . tr_e($title) . '</title>';
        $lines[] = '<meta name="description" content="' . tr_e($desc) . '">';
        $lines[] = '<meta name="robots" content="' . tr_e($robots) . '">';
        $lines[] = '<link rel="canonical" href="' . tr_e($canonical) . '">';

        if (!empty($seo['hreflang']) && is_array($seo['hreflang'])) {
            foreach ($seo['hreflang'] as $code => $href) {
                $lines[] = '<link rel="alternate" hreflang="' . tr_e($code) . '" href="' . tr_e($href) . '">';
            }
        }

        // OpenGraph & Twitter Cards (English Metadata)
        $lines[] = '<meta property="og:site_name" content="' . tr_e(TR_SITE_NAME . ' — ' . TR_ORG_NAME) . '">';
        $lines[] = '<meta property="og:type" content="' . tr_e($ogType) . '">';
        $lines[] = '<meta property="og:title" content="' . tr_e($title) . '">';
        $lines[] = '<meta property="og:description" content="' . tr_e($desc) . '">';
        $lines[] = '<meta property="og:url" content="' . tr_e($canonical) . '">';
        $lines[] = '<meta property="og:image" content="' . tr_e($ogImage) . '">';
        $lines[] = '<meta property="og:locale" content="en_US">';
        $lines[] = '<meta property="og:locale:alternate" content="id_ID">';
        $lines[] = '<meta name="twitter:card" content="summary_large_image">';
        $lines[] = '<meta name="twitter:title" content="' . tr_e($title) . '">';
        $lines[] = '<meta name="twitter:description" content="' . tr_e($desc) . '">';
        $lines[] = '<meta name="twitter:image" content="' . tr_e($ogImage) . '">';

        // Google Scholar Meta Tags (pada detail paper)
        if (!empty($seo['scholar']) && is_array($seo['scholar'])) {
            foreach ($seo['scholar'] as $tag) {
                if (!isset($tag['name'], $tag['content']) || trim((string) $tag['content']) === '') {
                    continue;
                }
                $lines[] = '<meta name="' . tr_e($tag['name']) . '" content="' . tr_e($tag['content']) . '">';
            }
        }

        // Structured Data JSON-LD @graph
        if (!empty($seo['json_ld']) && is_array($seo['json_ld'])) {
            $json = json_encode($seo['json_ld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (is_string($json)) {
                $lines[] = '<script type="application/ld+json">' . $json . '</script>';
            }
        }

        return implode("\n  ", $lines);
    }

    /**
     * @param list<array{name: string, url: string}> $items
     * @return array<string, mixed>
     */
    public static function breadcrumbsNode(string $canonical, array $items): array
    {
        $list = [];
        $pos = 1;
        foreach ($items as $item) {
            $list[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => (string) $item['name'],
                'item'     => (string) $item['url'],
            ];
            $pos++;
        }
        return [
            '@type'           => 'BreadcrumbList',
            '@id'             => $canonical . '#breadcrumb',
            'itemListElement' => $list,
        ];
    }

    /**
     * @param list<array<string, mixed>> $featuredPapers
     * @param list<array{name: string, url: string}> $breadcrumbs
     * @return array<string, mixed>
     */
    public static function buildHomeSchema(string $canonical, string $title, string $description, array $featuredPapers, array $breadcrumbs): array
    {
        $items = [];
        $pos = 1;
        foreach ($featuredPapers as $paper) {
            $items[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => (string) ($paper['title'] ?? ''),
                'url'      => tr_lang_url('en', 'papers/' . (string) ($paper['slug'] ?? ''), true),
            ];
            $pos++;
        }

        return [
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type'       => 'CollectionPage',
                    '@id'         => $canonical . '#webpage',
                    'url'         => $canonical,
                    'name'        => $title,
                    'description' => $description,
                    'inLanguage'  => 'en',
                    'publisher'   => self::parentOrgRef(),
                    'mainEntity'  => [
                        '@type'           => 'ItemList',
                        'itemListElement' => $items,
                    ],
                ],
                self::breadcrumbsNode($canonical, $breadcrumbs),
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $papers
     * @param list<array{name: string, url: string}> $breadcrumbs
     * @return array<string, mixed>
     */
    public static function buildCatalogSchema(string $canonical, string $title, string $description, array $papers, array $breadcrumbs): array
    {
        $items = [];
        $pos = 1;
        foreach (array_slice($papers, 0, 20) as $paper) {
            $items[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => (string) ($paper['title'] ?? ''),
                'url'      => tr_lang_url('en', 'papers/' . (string) ($paper['slug'] ?? ''), true),
            ];
            $pos++;
        }

        return [
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type'       => 'CollectionPage',
                    '@id'         => $canonical . '#collection',
                    'url'         => $canonical,
                    'name'        => $title,
                    'description' => $description,
                    'inLanguage'  => 'en',
                    'publisher'   => self::parentOrgRef(),
                    'mainEntity'  => [
                        '@type'           => 'ItemList',
                        'itemListElement' => $items,
                    ],
                ],
                self::breadcrumbsNode($canonical, $breadcrumbs),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $paper
     * @param list<array{name: string, url: string}> $breadcrumbs
     * @return list<array{name: string, content: string}>
     */
    public static function buildScholarTags(array $paper): array
    {
        $slug = (string) ($paper['slug'] ?? '');
        $pubDate = str_replace('-', '/', (string) ($paper['published_date'] ?? ''));
        $abstractUrlEn = tr_lang_url('en', 'papers/' . $slug, true);
        $pdfUrl = tr_url('papers/' . $slug . '/paper.pdf', true);

        $tags = [
            ['name' => 'citation_title', 'content' => (string) ($paper['title'] ?? '')],
        ];
        foreach ((array) ($paper['_authors'] ?? []) as $author) {
            $name = trim((string) ($author['name'] ?? ''));
            if ($name !== '') {
                $tags[] = ['name' => 'citation_author', 'content' => $name];
            }
        }
        $tags[] = ['name' => 'citation_publication_date', 'content' => $pubDate];
        $tags[] = ['name' => 'citation_online_date', 'content' => $pubDate];
        $tags[] = ['name' => 'citation_pdf_url', 'content' => $pdfUrl];
        $tags[] = ['name' => 'citation_abstract_html_url', 'content' => $abstractUrlEn];
        $tags[] = ['name' => 'citation_publisher', 'content' => (string) ($paper['publisher'] ?? TR_ORG_NAME)];
        $tags[] = ['name' => 'citation_language', 'content' => (string) ($paper['language'] ?? 'en')];

        $keywords = array_filter(array_map(static fn (mixed $k): string => trim((string) $k), (array) ($paper['keywords'] ?? [])));
        if (count($keywords) > 0) {
            $tags[] = ['name' => 'citation_keywords', 'content' => implode('; ', $keywords)];
        }
        if (!empty($paper['doi'])) {
            $tags[] = ['name' => 'citation_doi', 'content' => (string) $paper['doi']];
        }
        if (!empty($paper['identifier'])) {
            $tags[] = ['name' => 'citation_technical_report_number', 'content' => (string) $paper['identifier']];
        }
        return $tags;
    }

    /**
     * @param array<string, mixed> $paper
     * @param list<array{name: string, url: string}> $breadcrumbs
     * @return array<string, mixed>
     */
    public static function buildPaperSchema(string $canonical, array $paper, array $breadcrumbs): array
    {
        $slug = (string) ($paper['slug'] ?? '');
        $pdfUrl = tr_url('papers/' . $slug . '/paper.pdf', true);

        $authors = [];
        foreach ((array) ($paper['_authors'] ?? []) as $author) {
            $isOrg = !empty($author['is_organization']);
            $node = [
                '@type' => $isOrg ? 'Organization' : 'Person',
                'name'  => (string) ($author['name'] ?? ''),
                'url'   => tr_lang_url('en', 'authors/' . (string) ($author['slug'] ?? ''), true),
            ];
            $authors[] = $node;
        }

        $article = [
            '@type'               => 'ScholarlyArticle',
            '@id'                 => $canonical . '#article',
            'mainEntityOfPage'    => $canonical,
            'headline'            => (string) ($paper['title'] ?? ''),
            'name'                => (string) ($paper['title'] ?? ''),
            'abstract'            => (string) ($paper['abstract'] ?? ''),
            'description'         => (string) ($paper['seo_description'] ?? ''),
            'datePublished'       => (string) ($paper['published_date'] ?? ''),
            'dateModified'        => (string) ($paper['updated_date'] ?? $paper['published_date'] ?? ''),
            'inLanguage'          => (string) ($paper['language'] ?? 'en'),
            'version'             => (string) ($paper['version'] ?? '1.0'),
            'isAccessibleForFree' => true,
            'keywords'            => implode(', ', (array) ($paper['keywords'] ?? [])),
            'author'              => $authors,
            'publisher'           => [
                '@type' => 'Organization',
                '@id'   => TR_ORG_ID,
                'name'  => (string) ($paper['publisher'] ?? TR_ORG_NAME),
                'url'   => TR_PARENT_URL,
            ],
            'encoding' => [
                '@type'          => 'MediaObject',
                'contentUrl'     => $pdfUrl,
                'encodingFormat' => 'application/pdf',
                'contentSize'    => (string) ($paper['_pdf_size'] ?? 0) . ' B',
            ],
        ];
        if (!empty($paper['identifier'])) {
            $article['identifier'] = (string) $paper['identifier'];
        }
        if (!empty($paper['doi'])) {
            $article['sameAs'] = 'https://doi.org/' . (string) $paper['doi'];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph'   => [
                $article,
                self::breadcrumbsNode($canonical, $breadcrumbs),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $entity
     * @param list<array{name: string, url: string}> $breadcrumbs
     * @return array<string, mixed>
     */
    public static function buildEntitySchema(string $canonical, array $entity, array $breadcrumbs): array
    {
        $org = [
            '@type'       => 'Organization',
            '@id'         => $canonical . '#entity',
            'name'        => (string) ($entity['name'] ?? ''),
            'url'         => $canonical,
            'description' => (string) ($entity['description']['en'] ?? ''),
        ];
        if (($entity['type'] ?? '') !== 'parent') {
            $org['parentOrganization'] = self::parentOrgRef();
        } else {
            $org['sameAs'] = TR_PARENT_URL;
        }
        return [
            '@context' => 'https://schema.org',
            '@graph'   => [
                $org,
                self::breadcrumbsNode($canonical, $breadcrumbs),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $author
     * @param list<array{name: string, url: string}> $breadcrumbs
     * @return array<string, mixed>
     */
    public static function buildAuthorSchema(string $canonical, array $author, ?array $entity, array $breadcrumbs): array
    {
        $sameAs = [];
        foreach ((array) ($author['links'] ?? []) as $url) {
            $valid = tr_valid_http_url((string) $url);
            if ($valid !== '') {
                $sameAs[] = $valid;
            }
        }
        $person = [
            '@type'       => !empty($author['is_organization']) ? 'Organization' : 'Person',
            '@id'         => $canonical . '#author',
            'name'        => (string) ($author['name'] ?? ''),
            'description' => (string) ($author['bio']['en'] ?? ''),
            'url'         => $canonical,
        ];
        if ($entity !== null) {
            $person['affiliation'] = [
                '@type' => 'Organization',
                'name'  => (string) ($entity['name'] ?? TR_ORG_NAME),
                'url'   => tr_lang_url('en', 'entities/' . (string) ($entity['slug'] ?? ''), true),
            ];
        }
        if (count($sameAs) > 0) {
            $person['sameAs'] = $sameAs;
        }
        return [
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type'      => 'ProfilePage',
                    '@id'        => $canonical . '#profile',
                    'url'        => $canonical,
                    'inLanguage' => 'en',
                    'mainEntity' => $person,
                ],
                self::breadcrumbsNode($canonical, $breadcrumbs),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function parentOrgRef(): array
    {
        return [
            '@type' => 'Organization',
            '@id'   => TR_ORG_ID,
            'name'  => TR_ORG_NAME,
            'url'   => TR_PARENT_URL,
        ];
    }
}
