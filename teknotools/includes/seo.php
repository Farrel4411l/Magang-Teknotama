<?php
/**
 * TeknoTools — SEO Metadata & JSON-LD @graph Builder (PHP 8.3-strict)
 */

declare(strict_types=1);

function tkt_seo_breadcrumbs_node(string $canonical, array $items): array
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

function tkt_build_hub_schema(string $lang, string $title, string $description, string $canonical, array $activeTools, array $i18n): array
{
    $listItems = [];
    $pos = 1;
    foreach ($activeTools as $tool) {
        $listItems[] = [
            '@type'    => 'ListItem',
            'position' => $pos,
            'name'     => $tool['card'][$lang]['name'] ?? $tool['id'],
            'url'      => tkt_tool_url($lang, $tool, true),
        ];
        $pos++;
    }

    $breadcrumbs = tkt_seo_breadcrumbs_node($canonical, [
        ['name' => $i18n[$lang]['breadcrumb_home'], 'url' => TKT_CANONICAL_ORIGIN . '/'],
        ['name' => $i18n[$lang]['breadcrumb_hub'],  'url' => $canonical],
    ]);

    $collection = [
        '@type'       => 'CollectionPage',
        '@id'         => $canonical . '#webpage',
        'url'         => $canonical,
        'name'        => $title,
        'description' => $description,
        'inLanguage'  => $lang === 'en' ? 'en-US' : 'id-ID',
        'isPartOf'    => ['@id' => 'https://teknotama.com/#website'],
        'publisher'   => [
            '@id'   => TKT_ORG_ID,
            '@type' => 'Organization',
            'name'  => TKT_ORG_NAME,
            'url'   => TKT_CANONICAL_ORIGIN . '/',
        ],
        'mainEntity'  => [
            '@type'           => 'ItemList',
            'itemListElement' => $listItems,
        ],
    ];

    return [
        '@context' => 'https://schema.org',
        '@graph'   => [$collection, $breadcrumbs],
    ];
}

function tkt_build_category_schema(string $lang, array $category, array $catTools, string $canonical, array $i18n): array
{
    $catSeo = $category['seo'][$lang];
    $catLabel = $category['labels'][$lang];
    $listItems = [];
    $pos = 1;
    foreach ($catTools as $tool) {
        $listItems[] = [
            '@type'    => 'ListItem',
            'position' => $pos,
            'name'     => $tool['card'][$lang]['name'] ?? $tool['id'],
            'url'      => tkt_tool_url($lang, $tool, true),
        ];
        $pos++;
    }

    $breadcrumbs = tkt_seo_breadcrumbs_node($canonical, [
        ['name' => $i18n[$lang]['breadcrumb_home'], 'url' => TKT_CANONICAL_ORIGIN . '/'],
        ['name' => $i18n[$lang]['breadcrumb_hub'],  'url' => tkt_url($lang, '', true)],
        ['name' => $catLabel,                       'url' => $canonical],
    ]);

    $collection = [
        '@type'       => 'CollectionPage',
        '@id'         => $canonical . '#webpage',
        'url'         => $canonical,
        'name'        => $catSeo['title'],
        'description' => $catSeo['description'],
        'inLanguage'  => $lang === 'en' ? 'en-US' : 'id-ID',
        'publisher'   => [
            '@id'   => TKT_ORG_ID,
            '@type' => 'Organization',
            'name'  => TKT_ORG_NAME,
            'url'   => TKT_CANONICAL_ORIGIN . '/',
        ],
        'mainEntity'  => [
            '@type'           => 'ItemList',
            'itemListElement' => $listItems,
        ],
    ];

    return [
        '@context' => 'https://schema.org',
        '@graph'   => [$collection, $breadcrumbs],
    ];
}

function tkt_build_tool_schema(string $lang, array $tool, array $content, array $category, string $canonical, array $i18n): array
{
    $faqEntities = [];
    foreach ($content['faqs'] ?? [] as $faq) {
        $faqEntities[] = [
            '@type'          => 'Question',
            'name'           => (string) $faq['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => (string) $faq['a'],
            ],
        ];
    }

    $webApp = [
        '@type'               => 'WebApplication',
        '@id'                 => $canonical . '#app',
        'name'                => ($content['h1'] ?? $tool['card'][$lang]['name']) . ' — ' . TKT_SITE_NAME,
        'url'                 => $canonical,
        'inLanguage'          => $lang === 'en' ? 'en-US' : 'id-ID',
        'applicationCategory' => $tool['schema_category'] ?? 'UtilitiesApplication',
        'operatingSystem'     => 'All',
        'browserRequirements' => 'Requires JavaScript & HTML5',
        'isAccessibleForFree' => true,
        'description'         => (string) $content['seo_description'],
        'datePublished'       => $tool['date_published'] ?? '2026-12-08',
        'dateModified'        => $tool['date_modified'] ?? '2026-12-08',
        'offers'              => [
            '@type'         => 'Offer',
            'price'         => '0',
            'priceCurrency' => $lang === 'en' ? 'USD' : 'IDR',
        ],
        'provider'            => [
            '@id'   => TKT_ORG_ID,
            '@type' => 'Organization',
            'name'  => TKT_ORG_NAME,
            'url'   => TKT_CANONICAL_ORIGIN . '/',
        ],
    ];

    $breadcrumbs = tkt_seo_breadcrumbs_node($canonical, [
        ['name' => $i18n[$lang]['breadcrumb_home'],           'url' => TKT_CANONICAL_ORIGIN . '/'],
        ['name' => $i18n[$lang]['breadcrumb_hub'],            'url' => tkt_url($lang, '', true)],
        ['name' => $category['labels'][$lang],                'url' => tkt_category_url($lang, $category, true)],
        ['name' => $tool['card'][$lang]['name'],              'url' => $canonical],
    ]);

    $graph = [$webApp, $breadcrumbs];

    if (count($faqEntities) > 0) {
        $graph[] = [
            '@type'      => 'FAQPage',
            '@id'        => $canonical . '#faq',
            'mainEntity' => $faqEntities,
        ];
    }

    return [
        '@context' => 'https://schema.org',
        '@graph'   => $graph,
    ];
}

function tkt_build_webpage_schema(string $lang, string $title, string $description, string $canonical, string $pageLabel, array $i18n): array
{
    $breadcrumbs = tkt_seo_breadcrumbs_node($canonical, [
        ['name' => $i18n[$lang]['breadcrumb_home'], 'url' => TKT_CANONICAL_ORIGIN . '/'],
        ['name' => $i18n[$lang]['breadcrumb_hub'],  'url' => tkt_url($lang, '', true)],
        ['name' => $pageLabel,                      'url' => $canonical],
    ]);

    $page = [
        '@type'       => 'WebPage',
        '@id'         => $canonical . '#webpage',
        'url'         => $canonical,
        'name'        => $title,
        'description' => $description,
        'inLanguage'  => $lang === 'en' ? 'en-US' : 'id-ID',
        'publisher'   => [
            '@id'   => TKT_ORG_ID,
            '@type' => 'Organization',
            'name'  => TKT_ORG_NAME,
            'url'   => TKT_CANONICAL_ORIGIN . '/',
        ],
    ];

    return [
        '@context' => 'https://schema.org',
        '@graph'   => [$page, $breadcrumbs],
    ];
}

/**
 * Thin read-only SEO Hub override hook (< 0.1 ms, zero effect when compiled file is absent).
 * Never mutates canonical, hreflang, GTM, GA4, AdSense, or noindex auth/404 pages.
 */
function tkt_apply_seo_hub_override(array $seo): array
{
    if (!empty($seo['noindex']) || empty($seo['canonical'])) {
        return $seo;
    }
    $compiledFile = dirname(__DIR__, 2) . '/marketing/data/seo_compiled/teknotools.json';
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
    if (!empty($ov['faqs']) && is_array($ov['faqs']) && !empty($seo['schema']['@graph']) && is_array($seo['schema']['@graph'])) {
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
            $seo['schema']['@graph'][] = [
                '@type'      => 'FAQPage',
                'mainEntity' => $entities,
            ];
        }
    }
    return $seo;
}
