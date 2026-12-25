<?php
/**
 * TeknoTools — Bilingual Front Controller (PHP 8.3-strict)
 *
 * Menangani seluruh URL kanonik /teknotools/id/* dan /teknotools/en/*.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Tolak akses langsung ke /teknotools/router.php tanpa parameter internal rewrite
$requestUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
if (preg_match('#/router\.php(?:[/?]|$)#i', $requestUri) === 1 && !defined('TKT_ROUTER_ALLOW_DIRECT')) {
    $tktLang = TKT_DEFAULT_LANG;
    require __DIR__ . '/404.php';
    exit;
}

$lang = isset($_GET['lang']) ? strtolower(trim((string) $_GET['lang'])) : TKT_DEFAULT_LANG;
if (!in_array($lang, TKT_SUPPORTED_LANGS, true)) {
    $tktLang = TKT_DEFAULT_LANG;
    require __DIR__ . '/404.php';
    exit;
}

$rawRoute = isset($_GET['route']) ? (string) $_GET['route'] : '';
$route = trim($rawRoute, '/');
$tktLang = $lang;
$t = $tktI18n[$lang];
$otherLang = $lang === 'id' ? 'en' : 'id';

// Opsional peta redirect SEO-safe untuk perubahan slug di masa depan
$legacyRedirects = [];
if (isset($legacyRedirects[$lang][$route])) {
    $dest = $legacyRedirects[$lang][$route];
    $targetUrl = tkt_is_local_dev() ? $dest : TKT_CANONICAL_ORIGIN . $dest;
    header('Location: ' . $targetUrl, true, 301);
    exit;
}

$renderView = null;
$seo = [
    'lang'           => $lang,
    'title'          => $t['hub_seo_title_seo'],
    'description'    => $t['hub_seo_desc'],
    'canonical'      => tkt_url($lang, '', true),
    'alternates'     => [
        'id'        => tkt_url('id'),
        'en'        => tkt_url('en'),
        'id_abs'    => tkt_url('id', '', true),
        'en_abs'    => tkt_url('en', '', true),
        'x_default' => tkt_url(TKT_X_DEFAULT_LANG, '', true),
    ],
    'noindex'        => false,
    'disable_ads'    => false,
    'og_type'        => 'website',
    'og_image'       => TKT_CANONICAL_ORIGIN . TKT_BASE_PATH . '/assets/img/og-teknotools.webp',
    'schema'         => null,
    'active_nav'     => 'hub',
    'page_scripts'   => [],
    'vendor_scripts' => [],
    'tool_id'        => null,
];

// 1. Beranda Katalog (/id/ atau /en/)
if ($route === '') {
    $canon = tkt_url($lang, '', true);
    $seo['canonical'] = $canon;
    $seo['schema']    = tkt_build_hub_schema($lang, $seo['title'], $seo['description'], $canon, $tktActiveTools, $tktI18n);
    $renderView       = TKT_TOOLS_ROOT . '/views/pages/hub.php';
}

// 2. Halaman Kategori (/id/kategori/<slug>/ atau /en/category/<slug>/)
if ($renderView === null && preg_match('#^(kategori|category)/([a-z0-9-]+)$#', $route, $m) === 1) {
    $expectedPrefix = tkt_category_prefix($lang);
    if ($m[1] === $expectedPrefix) {
        $catSlug = $m[2];
        $matchedCategory = null;
        foreach ($tktCategories as $cat) {
            if (($cat['slugs'][$lang] ?? '') === $catSlug) {
                $matchedCategory = $cat;
                break;
            }
        }
        if ($matchedCategory !== null) {
            $categoryTools = tkt_tools_for_category($tktTools, $matchedCategory['id']);
            $canon = tkt_category_url($lang, $matchedCategory, true);
            $isEmptyCat = count($categoryTools) === 0;
            $seo['title']       = $matchedCategory['seo'][$lang]['title'];
            $seo['description'] = $matchedCategory['seo'][$lang]['description'];
            $seo['canonical']   = $canon;
            $seo['noindex']     = $isEmptyCat;
            $seo['active_nav']  = 'categories';
            $seo['alternates']  = [
                'id'        => tkt_category_url('id', $matchedCategory),
                'en'        => tkt_category_url('en', $matchedCategory),
                'id_abs'    => tkt_category_url('id', $matchedCategory, true),
                'en_abs'    => tkt_category_url('en', $matchedCategory, true),
                'x_default' => tkt_category_url(TKT_X_DEFAULT_LANG, $matchedCategory, true),
            ];
            $seo['schema'] = tkt_build_category_schema($lang, $matchedCategory, $categoryTools, $canon, $tktI18n);
            $renderView    = TKT_TOOLS_ROOT . '/views/pages/category.php';
        }
    }
}

// 3. Papan Request & Voting Tool (/id/request-tool/ atau /en/request-tool/)
if ($renderView === null && $route === 'request-tool') {
    $canon = tkt_url($lang, 'request-tool', true);
    $seo['title']        = $t['req_seo_title'];
    $seo['description']  = $t['req_seo_desc'];
    $seo['canonical']    = $canon;
    $seo['active_nav']   = 'requests';
    $seo['page_scripts'] = ['assets/js/request-board.js'];
    $seo['alternates']   = [
        'id'        => tkt_url('id', 'request-tool'),
        'en'        => tkt_url('en', 'request-tool'),
        'id_abs'    => tkt_url('id', 'request-tool', true),
        'en_abs'    => tkt_url('en', 'request-tool', true),
        'x_default' => tkt_url(TKT_X_DEFAULT_LANG, 'request-tool', true),
    ];
    $seo['schema'] = tkt_build_webpage_schema($lang, $seo['title'], $seo['description'], $canon, $t['nav_requests'], $tktI18n);
    $renderView    = TKT_TOOLS_ROOT . '/views/pages/request_board.php';
}

// 3b. Halaman Harga Hybrid (/id/harga/ atau /en/pricing/) — Publik, disable_ads = true
if ($renderView === null && $route === tkt_auth_slug($lang, 'pricing')) {
    $canon = tkt_url($lang, tkt_auth_slug($lang, 'pricing'), true);
    $seo['title']        = $t['pricing_seo_title'];
    $seo['description']  = $t['pricing_seo_desc'];
    $seo['canonical']    = $canon;
    $seo['active_nav']   = 'pricing';
    $seo['disable_ads']  = true;
    $seo['page_scripts'] = ['assets/js/pricing.js'];
    $seo['alternates']   = [
        'id'        => tkt_url('id', tkt_auth_slug('id', 'pricing')),
        'en'        => tkt_url('en', tkt_auth_slug('en', 'pricing')),
        'id_abs'    => tkt_url('id', tkt_auth_slug('id', 'pricing'), true),
        'en_abs'    => tkt_url('en', tkt_auth_slug('en', 'pricing'), true),
        'x_default' => tkt_url(TKT_X_DEFAULT_LANG, tkt_auth_slug(TKT_X_DEFAULT_LANG, 'pricing'), true),
    ];
    $seo['schema'] = tkt_build_webpage_schema($lang, $seo['title'], $seo['description'], $canon, $t['nav_pricing'], $tktI18n);
    $renderView    = TKT_TOOLS_ROOT . '/views/pages/pricing.php';
}

// 3c. Halaman Auth & Akun (/id/masuk/, /id/daftar/, /id/akun/ & EN) — Privat noindex & bebas iklan
if ($renderView === null) {
    $authPageMap = [
        'login'    => [tkt_auth_slug('id', 'login'), tkt_auth_slug('en', 'login')],
        'register' => [tkt_auth_slug('id', 'register'), tkt_auth_slug('en', 'register')],
        'account'  => [tkt_auth_slug('id', 'account'), tkt_auth_slug('en', 'account')],
    ];
    foreach ($authPageMap as $aKey => $slugs) {
        if ($route === tkt_auth_slug($lang, $aKey)) {
            if (($aKey === 'login' || $aKey === 'register') && is_array($tktCurrentUser)) {
                header('Location: ' . tkt_url($lang, tkt_auth_slug($lang, 'account')), true, 302);
                exit;
            }
            if ($aKey === 'account' && !is_array($tktCurrentUser)) {
                header('Location: ' . tkt_url($lang, tkt_auth_slug($lang, 'login')), true, 302);
                exit;
            }
            $seo['title']        = $aKey === 'login'
                ? $t['auth_login_title']
                : ($aKey === 'register' ? $t['auth_reg_title'] : $t['auth_acc_title']);
            $seo['description']  = $t['pricing_seo_desc'];
            $seo['canonical']    = tkt_url($lang, $slugs[$lang === 'id' ? 0 : 1], true);
            $seo['noindex']      = true;
            $seo['disable_ads']  = true;
            $seo['active_nav']   = 'account';
            $seo['page_scripts'] = ['assets/js/auth.js'];
            $seo['alternates']   = [
                'id'        => tkt_url('id', $slugs[0]),
                'en'        => tkt_url('en', $slugs[1]),
                'id_abs'    => tkt_url('id', $slugs[0], true),
                'en_abs'    => tkt_url('en', $slugs[1], true),
                'x_default' => tkt_url(TKT_X_DEFAULT_LANG, $slugs[1], true),
            ];
            $authViewMode = $aKey;
            $renderView   = TKT_TOOLS_ROOT . '/views/pages/' . ($aKey === 'account' ? 'account.php' : 'auth.php');
            break;
        }
    }
}

// 4. 4 Halaman Trust Pages Bilingual (about, privacy-policy, terms, contact)
if ($renderView === null) {
    $trustRoutes = [
        'id' => [
            'tentang'           => 'about',
            'kebijakan-privasi' => 'privacy-policy',
            'syarat-ketentuan'  => 'terms',
            'kontak'            => 'contact',
        ],
        'en' => [
            'about'          => 'about',
            'privacy-policy' => 'privacy-policy',
            'terms'          => 'terms',
            'contact'        => 'contact',
        ],
    ];
    if (isset($trustRoutes[$lang][$route])) {
        $trustKey = $trustRoutes[$lang][$route];
        $trustMeta = [
            'about' => [
                'id' => [
                    'title' => 'Tentang TeknoTools — Utilitas Web PT Teknotama',
                    'desc'  => 'Mengenal TeknoTools dari PT Teknotama Prakarsa Mulia: utilitas web gratis, cepat, dan privacy-first tanpa upload file ke server.',
                    'label' => $t['footer_about'],
                ],
                'en' => [
                    'title' => 'About TeknoTools — Web Utilities by PT Teknotama',
                    'desc'  => 'Learn about TeknoTools by PT Teknotama Prakarsa Mulia: fast, free, privacy-first browser utilities with zero file uploads.',
                    'label' => $t['footer_about'],
                ],
            ],
            'privacy-policy' => [
                'id' => [
                    'title' => 'Kebijakan Privasi & Cookie Iklan | TeknoTools',
                    'desc'  => 'Kebijakan privasi TeknoTools: pemrosesan file lokal di browser, localStorage, analitik GTM, dan informasi cookie pihak ketiga.',
                    'label' => $t['footer_privacy'],
                ],
                'en' => [
                    'title' => 'Privacy Policy & Ad Cookies | TeknoTools',
                    'desc'  => 'TeknoTools privacy policy covering local browser file processing, localStorage, analytics, and Google third-party advertising cookies.',
                    'label' => $t['footer_privacy'],
                ],
            ],
            'terms' => [
                'id' => [
                    'title' => 'Syarat & Ketentuan Layanan | TeknoTools',
                    'desc'  => 'Ketentuan penggunaan wajar, hak kekayaan intelektual, dan batasan tanggung jawab layanan gratis TeknoTools oleh PT Teknotama.',
                    'label' => $t['footer_terms'],
                ],
                'en' => [
                    'title' => 'Terms of Service | TeknoTools',
                    'desc'  => 'Fair usage terms, intellectual property rights, and service disclaimers for TeknoTools free web utilities by PT Teknotama.',
                    'label' => $t['footer_terms'],
                ],
            ],
            'contact' => [
                'id' => [
                    'title' => 'Kontak Redaksi & Laporan Bug | TeknoTools',
                    'desc'  => 'Hubungi tim TeknoTools PT Teknotama Prakarsa Mulia melalui admin@teknotama.com untuk laporan bug, saran tool baru, dan kerja sama.',
                    'label' => $t['footer_contact'],
                ],
                'en' => [
                    'title' => 'Contact & Bug Report | TeknoTools',
                    'desc'  => 'Reach the PT Teknotama Prakarsa Mulia TeknoTools team via admin@teknotama.com for bug reports, tool feedback, or inquiries.',
                    'label' => $t['footer_contact'],
                ],
            ],
        ];

        $meta = $trustMeta[$trustKey][$lang];
        $slugId = tkt_trust_slug('id', $trustKey);
        $slugEn = tkt_trust_slug('en', $trustKey);
        $canon  = tkt_url($lang, $lang === 'id' ? $slugId : $slugEn, true);

        $seo['title']       = $meta['title'];
        $seo['description'] = $meta['desc'];
        $seo['canonical']   = $canon;
        $seo['active_nav']  = $trustKey === 'about' ? 'about' : '';
        $seo['alternates']  = [
            'id'        => tkt_url('id', $slugId),
            'en'        => tkt_url('en', $slugEn),
            'id_abs'    => tkt_url('id', $slugId, true),
            'en_abs'    => tkt_url('en', $slugEn, true),
            'x_default' => tkt_url(TKT_X_DEFAULT_LANG, $slugEn, true),
        ];
        $seo['schema'] = tkt_build_webpage_schema($lang, $seo['title'], $seo['description'], $canon, $meta['label'], $tktI18n);
        $renderView    = TKT_TOOLS_ROOT . '/views/pages/trust/' . $trustKey . '.php';
    }
}

// 5. Halaman Tool Individual
if ($renderView === null) {
    $matchedTool = null;
    foreach ($tktActiveTools as $toolItem) {
        if (($toolItem['slugs'][$lang] ?? '') === $route) {
            $matchedTool = $toolItem;
            break;
        }
    }

    if ($matchedTool !== null) {
        $contentFile = TKT_TOOLS_ROOT . '/config/content/' . $matchedTool['id'] . '.php';
        if (is_file($contentFile)) {
            $allContent  = require $contentFile;
            $toolContent = $allContent[$lang] ?? [];
            $toolCategory = $tktCategories[$matchedTool['category']] ?? reset($tktCategories);
            $canon       = tkt_tool_url($lang, $matchedTool, true);

            $seo['title']          = $toolContent['seo_title'] ?? ($matchedTool['card'][$lang]['name'] . ' | ' . TKT_SITE_NAME);
            $seo['description']    = $toolContent['seo_description'] ?? ($matchedTool['card'][$lang]['tagline'] ?? '');
            $seo['canonical']      = $canon;
            $seo['active_nav']     = 'hub';
            $seo['tool_id']        = $matchedTool['id'];
            $seo['vendor_scripts'] = $matchedTool['vendor_scripts'] ?? [];
            $seo['page_scripts']   = !empty($matchedTool['js_module']) ? [$matchedTool['js_module']] : [];
            $seo['alternates']     = [
                'id'        => tkt_tool_url('id', $matchedTool),
                'en'        => tkt_tool_url('en', $matchedTool),
                'id_abs'    => tkt_tool_url('id', $matchedTool, true),
                'en_abs'    => tkt_tool_url('en', $matchedTool, true),
                'x_default' => tkt_tool_url(TKT_X_DEFAULT_LANG, $matchedTool, true),
            ];
            $seo['schema'] = tkt_build_tool_schema($lang, $matchedTool, $toolContent, $toolCategory, $canon, $tktI18n);
            $renderView    = TKT_TOOLS_ROOT . '/views/pages/tool_shell.php';
        }
    }
}

if ($renderView === null || !is_file($renderView)) {
    require __DIR__ . '/404.php';
    exit;
}

if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
    if (!empty($seo['noindex'])) {
        header('X-Robots-Tag: noindex, follow');
    }
    if (!empty($seo['noindex']) || !empty($seo['disable_ads']) || is_array($tktCurrentUser)) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}

require TKT_TOOLS_ROOT . '/views/layouts/header.php';
require $renderView;
require TKT_TOOLS_ROOT . '/views/layouts/footer.php';
