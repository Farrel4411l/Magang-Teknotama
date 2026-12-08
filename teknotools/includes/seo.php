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
