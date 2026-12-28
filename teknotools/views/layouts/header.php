<?php
/**
 * TeknoTools — Shared Header Layout (SEO, GTM, Navbar, Bilingual Switcher, Ctrl+K)
 * PHP 8.3-strict
 */

declare(strict_types=1);

$lang = $seo['lang'] ?? TKT_DEFAULT_LANG;
if (function_exists('tkt_apply_seo_hub_override')) {
    $seo = tkt_apply_seo_hub_override($seo);
}
$t    = $tktI18n[$lang];
$otherLang = $lang === 'id' ? 'en' : 'id';

// Siapkan daftar kategori aktif saja (anti kategori kosong)
$activeCategories = [];
foreach ($tktCategories as $catKey => $catData) {
    $catCount = count(tkt_tools_for_category($tktTools, $catData['id']));
    if ($catCount > 0) {
        $catData['_count'] = $catCount;
        $activeCategories[$catKey] = $catData;
    }
}

// Indeks pencarian global ringan untuk modal Ctrl+K dan Hub filter
$searchIndex = [];
foreach ($tktActiveTools as $tItem) {
    $catId = $tItem['category'];
    $catLabel = $tktCategories[$catId]['labels'][$lang] ?? $catId;
    $searchIndex[] = [
        'id'        => $tItem['id'],
        'name'      => $tItem['card'][$lang]['name'],
        'tagline'   => $tItem['card'][$lang]['tagline'],
        'keywords'  => implode(' ', $tItem['card'][$lang]['keywords'] ?? []),
        'category'  => $catId,
        'cat_label' => $catLabel,
        'mode'      => $tItem['execution_mode'],
        'url'       => tkt_tool_url($lang, $tItem),
    ];
}

$pageDataLayerContext = [
    'lang'            => $lang,
    'tool_id'         => $seo['tool_id'] ?? null,
    'category'        => isset($matchedTool) ? $matchedTool['category'] : (isset($matchedCategory) ? $matchedCategory['id'] : null),
    'ga4_id'          => defined('TKT_GA4_ID') ? TKT_GA4_ID : '',
    'is_logged_in'    => is_array($tktCurrentUser),
    'user_tier'       => is_array($tktCurrentUser) ? ($tktCurrentUser['tier'] ?? 'free') : 'guest',
    'credits_balance' => is_array($tktCurrentUser) ? (int) ($tktCurrentUser['credits_balance'] ?? 0) : 0,
    'google_enabled'  => function_exists('tkt_auth_google_enabled') ? tkt_auth_google_enabled() : false,
    'login_url'       => tkt_url($lang, tkt_auth_slug($lang, 'login')),
    'register_url'    => tkt_url($lang, tkt_auth_slug($lang, 'register')),
    'account_url'     => tkt_url($lang, tkt_auth_slug($lang, 'account')),
    'pricing_url'     => tkt_url($lang, tkt_auth_slug($lang, 'pricing')),
];
$tktShowAds = tkt_should_show_ads($seo, $tktCurrentUser);
$tktPromoBanner = (empty($seo['noindex']) && ($seo['tool_id'] ?? '') !== 'kasirku-pos' && function_exists('tkt_get_active_promo_banner'))
    ? tkt_get_active_promo_banner('teknotools')
    : null;
?>
<!DOCTYPE html>
<html lang="<?php echo tkt_e($t['html_lang']); ?>" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
    try{if(localStorage.getItem('tkt_tools_theme')==='dark'){document.documentElement.classList.add('dark');}}catch(e){}
    window.dataLayer=window.dataLayer||[];
    </script>
    <!-- Google Tag Manager (Public Container GTM-K8MSKHH7) -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo tkt_e(TKT_GTM_ID); ?>');</script>
<?php if (defined('TKT_GA4_ID') && TKT_GA4_ID !== ''): ?>
    <!-- Dedicated GA4 Property: TeknoTools (571573158 / IDR / GMT+7) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo tkt_e(TKT_GA4_ID); ?>"></script>
    <script>function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?php echo tkt_e(TKT_GA4_ID); ?>',{send_page_view:true,user_properties:{tkt_tier:'<?php echo tkt_e($pageDataLayerContext['user_tier']); ?>'}});</script>
<?php endif; ?>
<?php if ($tktShowAds): ?>
    <!-- Google AdSense (Active on public non-POS pages for non-Pro visitors) -->
    <meta name="google-adsense-account" content="<?php echo tkt_e(TKT_ADSENSE_CLIENT); ?>">
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?php echo tkt_e(TKT_ADSENSE_CLIENT); ?>" crossorigin="anonymous"></script>
<?php endif; ?>

    <title><?php echo tkt_e($seo['title']); ?></title>
    <meta name="description" content="<?php echo tkt_e($seo['description']); ?>">
    <meta name="author" content="<?php echo tkt_e(TKT_ORG_NAME); ?>">
<?php if (!empty($seo['noindex'])): ?>
    <meta name="robots" content="noindex, follow">
<?php else: ?>
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
<?php endif; ?>
<?php if (!empty($seo['canonical'])): ?>
    <link rel="canonical" href="<?php echo tkt_e($seo['canonical']); ?>">
<?php endif; ?>
<?php if (empty($seo['noindex']) && !empty($seo['alternates']['id_abs']) && !empty($seo['alternates']['en_abs'])): ?>
    <link rel="alternate" hreflang="id" href="<?php echo tkt_e($seo['alternates']['id_abs']); ?>">
    <link rel="alternate" hreflang="en" href="<?php echo tkt_e($seo['alternates']['en_abs']); ?>">
    <link rel="alternate" hreflang="x-default" href="<?php echo tkt_e($seo['alternates']['x_default'] ?? $seo['alternates']['en_abs']); ?>">
<?php endif; ?>

    <!-- Site Icons & Theme -->
    <meta name="theme-color" content="#dc2626">
    <link rel="icon" type="image/png" sizes="48x48" href="/icons/favicon-48x48.png?v=20261122">
    <link rel="icon" type="image/png" sizes="96x96" href="/icons/favicon-96x96.png?v=20261122">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/favicon-192x192.png?v=20261122">
    <link rel="apple-touch-icon" sizes="180x180" href="/icons/apple-touch-icon.png?v=20261122">
    <link rel="shortcut icon" href="/favicon.ico?v=20261122">

    <!-- Open Graph & Twitter -->
    <meta property="og:type" content="<?php echo tkt_e($seo['og_type'] ?? 'website'); ?>">
    <meta property="og:site_name" content="<?php echo tkt_e(TKT_SITE_NAME . ' — ' . TKT_ORG_NAME); ?>">
    <meta property="og:locale" content="<?php echo tkt_e($t['og_locale']); ?>">
    <meta property="og:locale:alternate" content="<?php echo tkt_e($t['og_locale_alt']); ?>">
<?php if (!empty($seo['canonical'])): ?>
    <meta property="og:url" content="<?php echo tkt_e($seo['canonical']); ?>">
<?php endif; ?>
    <meta property="og:title" content="<?php echo tkt_e($seo['title']); ?>">
    <meta property="og:description" content="<?php echo tkt_e($seo['description']); ?>">
    <meta property="og:image" content="<?php echo tkt_e($seo['og_image']); ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo tkt_e($seo['title']); ?>">
    <meta name="twitter:description" content="<?php echo tkt_e($seo['description']); ?>">
    <meta name="twitter:image" content="<?php echo tkt_e($seo['og_image']); ?>">

<?php if (!empty($seo['schema'])): ?>
    <!-- Structured Data JSON-LD (@graph) -->
    <script type="application/ld+json"><?php echo tkt_json_encode_safe($seo['schema']); ?></script>
<?php endif; ?>

    <!-- Fonts & Pre-compiled Tailwind Stylesheet -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo tkt_e(tkt_asset('assets/css/app.min.css')); ?>">
</head>
<body class="min-h-screen flex flex-col">
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo tkt_e(TKT_GTM_ID); ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>

    <?php if (is_array($tktPromoBanner)) { tkt_render_promo_ribbon($tktPromoBanner, $lang); } ?>

    <!-- ================= NAVBAR ================= -->
    <header class="sticky top-0 z-40 w-full border-b border-slate-200/90 dark:border-slate-800 bg-white/95 dark:bg-tech-dark/95 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2">
            <!-- Brand (Dual-Brand Lockup: Main Site + TeknoTools Hub) -->
            <div class="flex items-center gap-1.5 sm:gap-2.5 min-w-0">
                <a href="/"
                   data-brand-main
                   class="inline-flex items-center rounded-md sm:rounded-lg overflow-hidden ring-1 ring-black/10 dark:ring-white/15 shadow-sm hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition-all flex-shrink-0"
                   title="<?php echo tkt_e($t['nav_brand_teknotama_title']); ?>"
                   aria-label="<?php echo tkt_e($t['nav_brand_teknotama_aria']); ?>">
                    <img src="/img/teknotama_logo.jpeg"
                         alt="PT Teknotama Prakarsa Mulia"
                         width="112"
                         height="32"
                         class="w-[76px] sm:w-[104px] xl:w-[116px] h-auto block object-cover dark:brightness-[0.94] dark:contrast-[1.04]"
                         decoding="async">
                </a>
                <span aria-hidden="true" class="h-5 w-px bg-slate-200 dark:bg-slate-700/80 flex-shrink-0"></span>
                <a href="<?php echo tkt_e(tkt_url($lang)); ?>"
                   data-brand-tools
                   class="inline-flex items-center gap-1.5 rounded-lg px-1 sm:px-2 py-1 text-slate-900 dark:text-white hover:bg-slate-100 dark:hover:bg-slate-800/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition-colors min-w-0 group flex-shrink-0"
                   title="<?php echo tkt_e($t['nav_brand_tools_title']); ?>"
                   aria-label="<?php echo tkt_e($t['nav_brand_tools_aria']); ?>">
                    <?php echo tkt_brand_mark('w-7 h-7 flex-shrink-0 shadow-sm group-hover:scale-105 transition-transform'); ?>
                    <span class="hidden min-[400px]:inline sm:hidden text-xs font-extrabold tracking-tight leading-none whitespace-nowrap">
                        <span class="text-brand-600 dark:text-brand-400">Tools</span>
                    </span>
                    <span class="hidden sm:inline text-sm font-extrabold tracking-tight leading-none whitespace-nowrap">
                        Tekno<span class="text-brand-600 dark:text-brand-400">Tools</span>
                    </span>
                </a>
            </div>

            <!-- Desktop Navigation (1:1 Parity dengan Mobile Drawer) -->
            <nav aria-label="Primary Navigation" class="hidden lg:flex items-center gap-3 xl:gap-5 text-[13px] xl:text-sm font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap">
                <a href="<?php echo tkt_e(tkt_url($lang)); ?>" class="<?php echo ($seo['active_nav'] === 'hub') ? 'text-brand-600 dark:text-brand-400 font-bold' : 'hover:text-brand-600 dark:hover:text-brand-400'; ?> transition-colors">
                    <?php echo tkt_e($t['nav_home']); ?>
                </a>

                <div class="relative group py-2">
                    <button type="button" aria-expanded="false" aria-haspopup="true" data-tkt-dropdown-btn class="inline-flex items-center gap-1 <?php echo ($seo['active_nav'] === 'categories') ? 'text-brand-600 dark:text-brand-400 font-bold' : 'hover:text-brand-600 dark:hover:text-brand-400'; ?> transition-colors">
                        <span><?php echo tkt_e($t['nav_categories']); ?></span>
                        <?php echo tkt_icon('chevron-down', 'w-4 h-4 text-slate-400'); ?>
                    </button>
                    <div data-tkt-dropdown-menu class="hidden group-hover:block group-focus-within:block absolute left-0 top-full w-64 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-card shadow-xl p-2 z-50">
                        <?php foreach ($activeCategories as $cat): ?>
                        <a href="<?php echo tkt_e(tkt_category_url($lang, $cat)); ?>" class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-brand-50 dark:hover:bg-brand-950/50 hover:text-brand-600 dark:hover:text-brand-400 transition-colors">
                            <span class="flex items-center gap-2 min-w-0">
                                <?php echo tkt_icon($cat['icon'], 'w-4 h-4 text-brand-600 dark:text-brand-400 flex-shrink-0'); ?>
                                <span class="truncate"><?php echo tkt_e($cat['labels'][$lang]); ?></span>
                            </span>
                            <span class="text-[11px] text-slate-400 font-bold"><?php echo (int) $cat['_count']; ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <a href="<?php echo tkt_e(tkt_url($lang, tkt_auth_slug($lang, 'pricing'))); ?>" class="<?php echo ($seo['active_nav'] === 'pricing') ? 'text-brand-600 dark:text-brand-400 font-bold' : 'hover:text-brand-600 dark:hover:text-brand-400'; ?> transition-colors">
                    <?php echo tkt_e($t['nav_pricing']); ?>
                </a>

                <a href="<?php echo tkt_e(tkt_url($lang, 'request-tool')); ?>" class="<?php echo ($seo['active_nav'] === 'requests') ? 'text-brand-600 dark:text-brand-400 font-bold' : 'hover:text-brand-600 dark:hover:text-brand-400'; ?> transition-colors">
                    <?php echo tkt_e($t['nav_requests']); ?>
                </a>

                <a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'about'))); ?>" class="<?php echo ($seo['active_nav'] === 'about') ? 'text-brand-600 dark:text-brand-400 font-bold' : 'hover:text-brand-600 dark:hover:text-brand-400'; ?> transition-colors">
                    <?php echo tkt_e($t['nav_about']); ?>
                </a>
            </nav>

            <!-- Action Controls (Desktop + Mobile Compact) -->
            <div class="flex items-center gap-1 sm:gap-2 flex-shrink-0">
                <!-- Quick Search Button (Ctrl+K) -->
                <button type="button" data-open-search class="inline-flex items-center justify-center gap-1.5 h-9 sm:h-10 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-tech-card hover:border-brand-400 text-slate-600 dark:text-slate-300 text-xs font-semibold transition-colors" aria-label="<?php echo tkt_e($t['nav_search_btn']); ?>">
                    <?php echo tkt_icon('search', 'w-4 h-4'); ?>
                    <span class="hidden xl:inline"><?php echo tkt_e($t['nav_search_btn']); ?></span>
                    <kbd class="hidden 2xl:inline-flex items-center px-1.5 py-0.5 text-[10px] font-mono rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['nav_search_kbd']); ?></kbd>
                </button>

                <!-- Theme Toggle -->
                <button type="button" id="tkt-theme-toggle" class="inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-tech-card hover:border-brand-400 text-slate-600 dark:text-slate-300 transition-colors" aria-label="<?php echo tkt_e($t['nav_theme_toggle']); ?>">
                    <span class="dark:hidden"><?php echo tkt_icon('moon', 'w-4 h-4'); ?></span>
                    <span class="hidden dark:inline"><?php echo tkt_icon('sun', 'w-4 h-4 text-amber-400'); ?></span>
                </button>

                <!-- Language Switcher (Direct Bilingual SEO Links) -->
                <div class="inline-flex items-center rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-0.5 text-[11px] font-extrabold" role="group" aria-label="Language switcher">
                    <a href="<?php echo tkt_e($seo['alternates']['id']); ?>" hreflang="id" class="px-2 sm:px-2.5 py-1 rounded-lg transition-all <?php echo $lang === 'id' ? 'bg-white dark:bg-tech-card text-brand-600 dark:text-brand-400 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'; ?>">ID</a>
                    <a href="<?php echo tkt_e($seo['alternates']['en']); ?>" hreflang="en" class="px-2 sm:px-2.5 py-1 rounded-lg transition-all <?php echo $lang === 'en' ? 'bg-white dark:bg-tech-card text-brand-600 dark:text-brand-400 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'; ?>">EN</a>
                </div>

                <!-- Compact Auth Button (Tablet/Desktop; full block inside mobile drawer) -->
                <?php if (is_array($tktCurrentUser)): ?>
                <a href="<?php echo tkt_e(tkt_url($lang, tkt_auth_slug($lang, 'account'))); ?>" class="hidden sm:inline-flex items-center gap-1.5 h-10 px-3 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300 text-xs font-bold hover:border-emerald-400 transition-colors whitespace-nowrap">
                    <?php echo tkt_icon('coins', 'w-3.5 h-3.5'); ?>
                    <span><?php echo (int) ($tktCurrentUser['credits_balance'] ?? 0); ?></span>
                    <span class="hidden xl:inline max-w-[90px] truncate"><?php echo tkt_e($tktCurrentUser['display_name']); ?></span>
                </a>
                <?php else: ?>
                <a href="<?php echo tkt_e(tkt_url($lang, tkt_auth_slug($lang, 'login'))); ?>" class="hidden sm:inline-flex items-center gap-1.5 h-10 px-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition-colors whitespace-nowrap">
                    <?php echo tkt_icon('log-in', 'w-3.5 h-3.5'); ?>
                    <span><?php echo tkt_e($t['nav_login']); ?></span>
                </a>
                <?php endif; ?>

                <!-- Mobile Hamburger -->
                <button type="button" id="tkt-mobile-menu-btn" aria-expanded="false" aria-controls="tkt-mobile-menu" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:text-brand-600" aria-label="Toggle Menu">
                    <span id="tkt-menu-icon-open"><?php echo tkt_icon('menu', 'w-5 h-5'); ?></span>
                    <span id="tkt-menu-icon-close" class="hidden"><?php echo tkt_icon('x', 'w-5 h-5'); ?></span>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer Menu (1:1 Parity dengan Desktop Navigation) -->
        <div id="tkt-mobile-menu" class="hidden lg:hidden border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark px-4 py-4 space-y-1.5 max-h-[calc(100dvh-4rem)] overflow-y-auto">
            <a href="<?php echo tkt_e(tkt_url($lang)); ?>" class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-bold <?php echo ($seo['active_nav'] === 'hub') ? 'bg-brand-50 dark:bg-brand-950/50 text-brand-600 dark:text-brand-400' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60'; ?>">
                <?php echo tkt_e($t['nav_home']); ?>
            </a>

            <div>
                <button type="button" id="tkt-mobile-cat-toggle" aria-expanded="false" aria-controls="tkt-mobile-cat-list" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60">
                    <span><?php echo tkt_e($t['nav_categories']); ?></span>
                    <?php echo tkt_icon('chevron-down', 'w-4 h-4 text-slate-400 transition-transform'); ?>
                </button>
                <div id="tkt-mobile-cat-list" class="hidden pl-3 ml-2 border-l-2 border-brand-200 dark:border-brand-900 space-y-1 py-1">
                    <?php foreach ($activeCategories as $cat): ?>
                    <a href="<?php echo tkt_e(tkt_category_url($lang, $cat)); ?>" class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-slate-700 dark:text-slate-300 hover:text-brand-600 dark:hover:text-brand-400">
                        <span><?php echo tkt_e($cat['labels'][$lang]); ?></span>
                        <span class="text-slate-400"><?php echo (int) $cat['_count']; ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <a href="<?php echo tkt_e(tkt_url($lang, tkt_auth_slug($lang, 'pricing'))); ?>" class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold <?php echo ($seo['active_nav'] === 'pricing') ? 'bg-brand-50 dark:bg-brand-950/50 text-brand-600 dark:text-brand-400' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60'; ?>">
                <?php echo tkt_e($t['nav_pricing']); ?>
            </a>

            <a href="<?php echo tkt_e(tkt_url($lang, 'request-tool')); ?>" class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold <?php echo ($seo['active_nav'] === 'requests') ? 'bg-brand-50 dark:bg-brand-950/50 text-brand-600 dark:text-brand-400' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60'; ?>">
                <?php echo tkt_e($t['nav_requests']); ?>
            </a>

            <a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'about'))); ?>" class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold <?php echo ($seo['active_nav'] === 'about') ? 'bg-brand-50 dark:bg-brand-950/50 text-brand-600 dark:text-brand-400' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60'; ?>">
                <?php echo tkt_e($t['nav_about']); ?>
            </a>

            <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex flex-col gap-1.5">
                <?php if (is_array($tktCurrentUser)): ?>
                <a href="<?php echo tkt_e(tkt_url($lang, tkt_auth_slug($lang, 'account'))); ?>" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300">
                    <span class="flex items-center gap-2"><?php echo tkt_icon('user', 'w-4 h-4'); ?><span><?php echo tkt_e($tktCurrentUser['display_name']); ?></span></span>
                    <span class="inline-flex items-center gap-1 text-xs"><?php echo tkt_icon('coins', 'w-3.5 h-3.5'); ?><?php echo (int) ($tktCurrentUser['credits_balance'] ?? 0); ?></span>
                </a>
                <?php else: ?>
                <div class="grid grid-cols-2 gap-2">
                    <a href="<?php echo tkt_e(tkt_url($lang, tkt_auth_slug($lang, 'login'))); ?>" class="tkt-btn-primary min-h-[42px] text-xs justify-center"><?php echo tkt_e($t['nav_login']); ?></a>
                    <a href="<?php echo tkt_e(tkt_url($lang, tkt_auth_slug($lang, 'register'))); ?>" class="tkt-btn-secondary min-h-[42px] text-xs justify-center"><?php echo tkt_e($t['nav_register']); ?></a>
                </div>
                <?php endif; ?>
            </div>

            <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                <a href="/" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-400 hover:text-brand-600">
                    <span><?php echo tkt_e($t['nav_teknotama']); ?></span>
                    <?php echo tkt_icon('external-link', 'w-3.5 h-3.5'); ?>
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1">
