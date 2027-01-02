<?php
/**
 * TeknoTaxAI — Master Bilingual Layout (Fintech-Grade, GTM-K8MSKHH7, 1:1 Desktop/Touch/Mobile Parity)
 *
 * @var array<string, mixed> $viewData
 * @var string $contentHtml
 */

declare(strict_types=1);

$lang = (string) ($viewData['lang'] ?? 'id');
$routeKey = (string) ($viewData['route_key'] ?? 'home');
$appConfig = $viewData['app_config'] ?? ttx_app_config();
$meta = $viewData['meta'] ?? [];
$csrfToken = (string) ($viewData['csrf_token'] ?? '');
$gtmId = (string) ($appConfig['gtm_id'] ?? 'GTM-K8MSKHH7');
$bundleVer = (string) ($appConfig['bundle_version'] ?? 'v2026.12');
$verifiedDate = (string) ($appConfig['last_verified_date'] ?? '2026-12-13');

$switchKey = ($routeKey === 'error_404') ? 'home' : $routeKey;
$idUrl = ttx_route_url($switchKey, 'id');
$enUrl = ttx_route_url($switchKey, 'en');

$isSimRoute = in_array($routeKey, ['simulators', 'sim_umkm', 'sim_entity', 'sim_deductible'], true);

$appJsUrl = ttx_asset('js/app.js');
$simJsUrl = ttx_asset('js/simulators.js');
$regJsUrl = ttx_asset('js/regulations.js');
$plannerJsUrl = ttx_asset('js/planner.js');
$cssUrl = ttx_asset('css/app.min.css');

$loadSimJs = in_array($routeKey, ['sim_umkm', 'sim_entity', 'sim_deductible'], true);
$loadRegJs = ($routeKey === 'regulations');
$loadPlannerJs = ($routeKey === 'planner');
?>
<!DOCTYPE html>
<html lang="<?= ttx_e((string) ($meta['html_lang'] ?? $lang)) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= ttx_e((string) ($meta['title'] ?? 'TeknoTaxAI')) ?></title>
  <meta name="description" content="<?= ttx_e((string) ($meta['description'] ?? '')) ?>">
  <meta name="robots" content="<?= ttx_e((string) ($meta['robots'] ?? 'index, follow')) ?>">
  <meta name="ttx-csrf" content="<?= ttx_e($csrfToken) ?>">

  <?php if (!empty($meta['canonical']) && $routeKey !== 'error_404'): ?>
  <link rel="canonical" href="<?= ttx_e((string) $meta['canonical']) ?>">
  <link rel="alternate" hreflang="id" href="<?= ttx_e((string) $meta['hreflang_id']) ?>">
  <link rel="alternate" hreflang="en" href="<?= ttx_e((string) $meta['hreflang_en']) ?>">
  <link rel="alternate" hreflang="x-default" href="<?= ttx_e((string) $meta['hreflang_x']) ?>">
  <?php endif; ?>

  <meta property="og:type" content="website">
  <meta property="og:site_name" content="TeknoTaxAI">
  <meta property="og:locale" content="<?= ttx_e((string) ($meta['og_locale'] ?? 'id_ID')) ?>">
  <meta property="og:title" content="<?= ttx_e((string) ($meta['title'] ?? 'TeknoTaxAI')) ?>">
  <meta property="og:description" content="<?= ttx_e((string) ($meta['description'] ?? '')) ?>">
  <?php if (!empty($meta['canonical'])): ?>
  <meta property="og:url" content="<?= ttx_e((string) $meta['canonical']) ?>">
  <?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= ttx_e((string) ($meta['title'] ?? 'TeknoTaxAI')) ?>">
  <meta name="twitter:description" content="<?= ttx_e((string) ($meta['description'] ?? '')) ?>">
  <meta name="theme-color" content="#0F172A">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= ttx_e($cssUrl) ?>">

  <!-- Google Tag Manager (GTM-K8MSKHH7) -->
  <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
  new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
  j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
  'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
  })(window,document,'script','dataLayer','<?= ttx_e($gtmId) ?>');</script>
  <!-- End Google Tag Manager -->

  <?php if (!empty($meta['json_ld']) && is_array($meta['json_ld'])): ?>
  <script type="application/ld+json"><?= json_encode($meta['json_ld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  <?php endif; ?>
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900"
      data-base-path="/teknotaxai"
      data-lang="<?= ttx_e($lang) ?>"
      data-bundle="<?= ttx_e($bundleVer) ?>"
      data-verified="<?= ttx_e($verifiedDate) ?>">

  <!-- Google Tag Manager (noscript) -->
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= ttx_e($gtmId) ?>"
  height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
  <!-- End Google Tag Manager (noscript) -->

  <!-- Top Integrity Bar (Desktop & Tablet) -->
  <div class="no-print bg-navy-950 text-slate-300 text-xs border-b border-slate-800">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-1.5 flex flex-wrap items-center justify-between gap-2">
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <span class="inline-flex items-center gap-1.5 font-medium text-emerald-400">
          <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
          <?= ttx_e(ttx_t('badge_bundle', $lang, ['version' => $bundleVer])) ?>
        </span>
        <span class="hidden sm:inline text-slate-600">|</span>
        <span class="hidden sm:inline text-slate-400"><?= ttx_e(ttx_t('badge_zero_pii', $lang)) ?></span>
      </div>
      <div class="flex items-center gap-3">
        <a href="/" class="text-slate-400 hover:text-white transition">&larr; <?= ttx_e(ttx_t('nav_back_teknotama', $lang)) ?></a>
      </div>
    </div>
  </div>

  <!-- Main Sticky Navigation -->
  <header class="no-print sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="flex h-16 items-center justify-between gap-3">
        <!-- Brand Mark -->
        <a href="<?= ttx_e(ttx_route_url('home', $lang)) ?>" class="flex items-center gap-2.5 shrink-0 group">
          <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-900 text-white font-extrabold text-sm tracking-tight shadow-sm group-hover:bg-slate-800 transition">
            TX<span class="text-emerald-400">.</span>
          </span>
          <div class="leading-tight">
            <span class="block text-base font-extrabold tracking-tight text-slate-900">TeknoTax<span class="text-emerald-600">AI</span></span>
            <span class="hidden sm:block text-[11px] font-medium text-slate-500"><?= ttx_e(ttx_t('brand_by', $lang)) ?></span>
          </div>
        </a>

        <!-- Desktop Navigation (1:1 Parity with #mobile-menu) -->
        <nav class="hidden lg:flex items-center gap-1" aria-label="Main navigation">
          <a href="<?= ttx_e(ttx_route_url('home', $lang)) ?>"
             class="px-3 py-2 rounded-lg text-sm font-semibold transition <?= $routeKey === 'home' ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
            <?= ttx_e(ttx_t('nav_home', $lang)) ?>
          </a>

          <!-- Touch & Click Friendly Dropdown -->
          <div class="relative" data-dropdown>
            <button type="button"
                    data-dropdown-toggle
                    aria-expanded="false"
                    aria-haspopup="true"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold transition <?= $isSimRoute ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
              <span><?= ttx_e(ttx_t('nav_simulators', $lang)) ?></span>
              <svg class="h-4 w-4 text-slate-400 transition-transform" data-dropdown-chevron viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
              </svg>
            </button>
            <div data-dropdown-menu
                 class="hidden absolute left-0 mt-2 w-80 rounded-xl border border-slate-200 bg-white p-2 shadow-xl z-50">
              <a href="<?= ttx_e(ttx_route_url('simulators', $lang)) ?>"
                 class="block rounded-lg px-3 py-2.5 text-sm transition <?= $routeKey === 'simulators' ? 'bg-slate-100 text-slate-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' ?>">
                <span class="block font-semibold text-slate-900"><?= ttx_e(ttx_t('nav_sim_hub', $lang)) ?></span>
                <span class="block text-xs text-slate-500 mt-0.5"><?= $lang === 'en' ? 'Overview of all 3 deterministic calculators' : 'Ringkasan seluruh 3 kalkulator deterministik' ?></span>
              </a>
              <div class="my-1 border-t border-slate-100"></div>
              <a href="<?= ttx_e(ttx_route_url('sim_umkm', $lang)) ?>"
                 class="block rounded-lg px-3 py-2.5 text-sm transition <?= $routeKey === 'sim_umkm' ? 'bg-emerald-50 text-emerald-900' : 'text-slate-700 hover:bg-slate-50' ?>">
                <span class="block font-semibold text-slate-900"><?= ttx_e(ttx_t('nav_sim_umkm', $lang)) ?></span>
                <span class="block text-xs text-slate-500 mt-0.5">PP 55/2022 jo. PP 20/2026 &amp; PER-17/PJ/2015</span>
              </a>
              <a href="<?= ttx_e(ttx_route_url('sim_entity', $lang)) ?>"
                 class="block rounded-lg px-3 py-2.5 text-sm transition <?= $routeKey === 'sim_entity' ? 'bg-emerald-50 text-emerald-900' : 'text-slate-700 hover:bg-slate-50' ?>">
                <span class="block font-semibold text-slate-900"><?= ttx_e(ttx_t('nav_sim_entity', $lang)) ?></span>
                <span class="block text-xs text-slate-500 mt-0.5"><?= $lang === 'en' ? 'OP vs CV vs PT Perorangan vs PT + Salary Optimizer' : 'OP vs CV vs PT Perorangan vs PT + Gaji vs Dividen' ?></span>
              </a>
              <a href="<?= ttx_e(ttx_route_url('sim_deductible', $lang)) ?>"
                 class="block rounded-lg px-3 py-2.5 text-sm transition <?= $routeKey === 'sim_deductible' ? 'bg-emerald-50 text-emerald-900' : 'text-slate-700 hover:bg-slate-50' ?>">
                <span class="block font-semibold text-slate-900"><?= ttx_e(ttx_t('nav_sim_deductible', $lang)) ?></span>
                <span class="block text-xs text-slate-500 mt-0.5">PMK 164/2023, PMK 131/2024 &amp; <?= $lang === 'en' ? 'Art. 6/9 Income Tax Law' : 'Ps. 6/9 UU PPh' ?></span>
              </a>
            </div>
          </div>

          <a href="<?= ttx_e(ttx_route_url('planner', $lang)) ?>"
             class="px-3 py-2 rounded-lg text-sm font-semibold transition <?= $routeKey === 'planner' ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
            <?= ttx_e(ttx_t('nav_planner', $lang)) ?>
          </a>

          <a href="<?= ttx_e(ttx_route_url('regulations', $lang)) ?>"
             class="px-3 py-2 rounded-lg text-sm font-semibold transition <?= $routeKey === 'regulations' ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
            <?= ttx_e(ttx_t('nav_regulations', $lang)) ?>
          </a>

          <a href="<?= ttx_e(ttx_route_url('privacy', $lang)) ?>"
             class="px-3 py-2 rounded-lg text-sm font-semibold transition <?= $routeKey === 'privacy' ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
            <?= ttx_e(ttx_t('nav_privacy', $lang)) ?>
          </a>
        </nav>

        <!-- Right Controls: Bilingual Switcher + Mobile Hamburger -->
        <div class="flex items-center gap-2">
          <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs font-bold" role="group" aria-label="Language switcher">
            <a href="<?= ttx_e($idUrl) ?>"
               hreflang="id"
               class="rounded-md px-2.5 py-1 transition <?= $lang === 'id' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-900' ?>">
              ID
            </a>
            <a href="<?= ttx_e($enUrl) ?>"
               hreflang="en"
               class="rounded-md px-2.5 py-1 transition <?= $lang === 'en' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-900' ?>">
              EN
            </a>
          </div>

          <button type="button"
                  id="mobile-menu-toggle"
                  aria-controls="mobile-menu"
                  aria-expanded="false"
                  aria-label="<?= ttx_e(ttx_t('nav_open_menu', $lang)) ?>"
                  class="lg:hidden inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-2 text-slate-700 hover:bg-slate-50 transition">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Mobile Menu Drawer (Strict 1:1 Parity with Desktop Nav) -->
    <div id="mobile-menu" class="hidden lg:hidden border-t border-slate-200 bg-white">
      <div class="mx-auto max-w-7xl px-4 py-4 space-y-1">
        <a href="<?= ttx_e(ttx_route_url('home', $lang)) ?>"
           class="block rounded-lg px-3 py-2.5 text-sm font-semibold <?= $routeKey === 'home' ? 'bg-slate-100 text-slate-900' : 'text-slate-700 hover:bg-slate-50' ?>">
          <?= ttx_e(ttx_t('nav_home', $lang)) ?>
        </a>

        <div class="pt-1 pb-1">
          <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
            <?= ttx_e(ttx_t('nav_simulators', $lang)) ?>
          </p>
          <div class="mt-1 space-y-1 pl-2">
            <a href="<?= ttx_e(ttx_route_url('simulators', $lang)) ?>"
               class="block rounded-lg px-3 py-2 text-sm font-medium <?= $routeKey === 'simulators' ? 'bg-slate-100 text-slate-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' ?>">
              <?= ttx_e(ttx_t('nav_sim_hub', $lang)) ?>
            </a>
            <a href="<?= ttx_e(ttx_route_url('sim_umkm', $lang)) ?>"
               class="block rounded-lg px-3 py-2 text-sm font-medium <?= $routeKey === 'sim_umkm' ? 'bg-emerald-50 text-emerald-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' ?>">
              <?= ttx_e(ttx_t('nav_sim_umkm', $lang)) ?>
            </a>
            <a href="<?= ttx_e(ttx_route_url('sim_entity', $lang)) ?>"
               class="block rounded-lg px-3 py-2 text-sm font-medium <?= $routeKey === 'sim_entity' ? 'bg-emerald-50 text-emerald-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' ?>">
              <?= ttx_e(ttx_t('nav_sim_entity', $lang)) ?>
            </a>
            <a href="<?= ttx_e(ttx_route_url('sim_deductible', $lang)) ?>"
               class="block rounded-lg px-3 py-2 text-sm font-medium <?= $routeKey === 'sim_deductible' ? 'bg-emerald-50 text-emerald-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' ?>">
              <?= ttx_e(ttx_t('nav_sim_deductible', $lang)) ?>
            </a>
          </div>
        </div>

        <a href="<?= ttx_e(ttx_route_url('planner', $lang)) ?>"
           class="block rounded-lg px-3 py-2.5 text-sm font-semibold <?= $routeKey === 'planner' ? 'bg-slate-100 text-slate-900' : 'text-slate-700 hover:bg-slate-50' ?>">
          <?= ttx_e(ttx_t('nav_planner', $lang)) ?>
        </a>

        <a href="<?= ttx_e(ttx_route_url('regulations', $lang)) ?>"
           class="block rounded-lg px-3 py-2.5 text-sm font-semibold <?= $routeKey === 'regulations' ? 'bg-slate-100 text-slate-900' : 'text-slate-700 hover:bg-slate-50' ?>">
          <?= ttx_e(ttx_t('nav_regulations', $lang)) ?>
        </a>

        <a href="<?= ttx_e(ttx_route_url('privacy', $lang)) ?>"
           class="block rounded-lg px-3 py-2.5 text-sm font-semibold <?= $routeKey === 'privacy' ? 'bg-slate-100 text-slate-900' : 'text-slate-700 hover:bg-slate-50' ?>">
          <?= ttx_e(ttx_t('nav_privacy', $lang)) ?>
        </a>

        <div class="pt-2 mt-2 border-t border-slate-100 flex items-center justify-between px-3 text-xs text-slate-500">
          <span><?= ttx_e(ttx_t('badge_bundle', $lang, ['version' => $bundleVer])) ?></span>
          <a href="/" class="font-semibold text-slate-700 hover:text-slate-900">&larr; <?= ttx_e(ttx_t('nav_back_teknotama', $lang)) ?></a>
        </div>
      </div>
    </div>
  </header>

  <?php if (!empty($appConfig['show_validation_docs'])):
    $navBasePath = rtrim((string) ($appConfig['base_path'] ?? '/teknotaxai'), '/');
    $navValDocs = $appConfig['validation_docs'] ?? [];
    $navPdfArch = $navBasePath . (string) ($navValDocs['pdf_arch'] ?? '/assets/docs/TeknoTaxAI-PDF1-Verifikasi-Arsitektur-MVP-vs-Penelitian.pdf');
    $navPdfTax = $navBasePath . (string) ($navValDocs['pdf_tax'] ?? '/assets/docs/TeknoTaxAI-PDF2-Dossier-Validasi-Pajak-BKP-Coretax.pdf');
  ?>
  <!-- Highlighted Global Pre-Launch Verification Strip (Visible immediately on all pages for Mentor & BKP Verifiers) -->
  <div id="ttx-verifier-top-bar" class="no-print bg-amber-50 border-b-2 border-amber-300 text-slate-900">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-2.5 flex flex-col md:flex-row md:items-center justify-between gap-2.5">
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500 px-2.5 py-0.5 text-[11px] font-extrabold uppercase tracking-wide text-slate-950">
          <?= $lang === 'en' ? 'Verifier Access' : 'Dokumen Verifikasi' ?>
        </span>
        <span class="font-semibold text-slate-800">
          <?= $lang === 'en'
            ? 'Pre-launch Research & Tax Validation Mode — Direct PDF Dossiers:'
            : 'Mode Riset & Validasi Pra-Rilis — Unduh Langsung Berkas Verifikasi:' ?>
        </span>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <a href="<?= ttx_e($navPdfArch) ?>"
           target="_blank"
           rel="noopener"
           class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-slate-800 transition shadow-sm">
          <span>PDF 1: <?= $lang === 'en' ? 'MVP vs Research Arch' : 'Arsitektur MVP vs Riset' ?></span>
          <span aria-hidden="true">&nearr;</span>
        </a>
        <a href="<?= ttx_e($navPdfTax) ?>"
           target="_blank"
           rel="noopener"
           class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-800 transition shadow-sm">
          <span>PDF 2: <?= $lang === 'en' ? 'Tax & BKP Audit Dossier' : 'Validasi Pajak & BKP' ?></span>
          <span aria-hidden="true">&nearr;</span>
        </a>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Main Content -->
  <main class="flex-1 w-full">
    <?= $contentHtml ?>
  </main>

  <!-- Permanent Legal Disclaimer & Footer -->
  <footer class="no-print mt-16 border-t border-slate-200 bg-navy-950 text-slate-300">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 space-y-8">
      <!-- Permanent Educational Disclaimer Box -->
      <div class="rounded-xl border border-amber-500/30 bg-amber-950/30 p-4 sm:p-5">
        <div class="flex flex-col sm:flex-row sm:items-start gap-3">
          <div class="shrink-0 inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500/20 text-amber-400 font-bold text-sm">!</div>
          <div>
            <h2 class="text-sm font-bold text-amber-300"><?= ttx_e(ttx_t('footer_disclaimer_title', $lang)) ?></h2>
            <p class="mt-1 text-xs sm:text-sm text-slate-300 leading-relaxed">
              <?= ttx_e(ttx_t('footer_disclaimer_body', $lang)) ?>
            </p>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 text-sm">
        <div class="md:col-span-2 space-y-3">
          <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-slate-900 font-extrabold text-xs">TX<span class="text-emerald-600">.</span></span>
            <span class="text-base font-extrabold text-white">TeknoTax<span class="text-emerald-400">AI</span></span>
          </div>
          <p class="text-xs sm:text-sm text-slate-400 max-w-md leading-relaxed">
            <?= ttx_e(ttx_t('site_tagline', $lang)) ?>.
          </p>
          <div class="flex flex-wrap gap-2 pt-1">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-950/40 px-2.5 py-1 text-xs font-medium text-emerald-300">
              <?= ttx_e(ttx_t('badge_bundle', $lang, ['version' => $bundleVer])) ?> &middot; <?= ttx_e(ttx_t('badge_verified_on', $lang, ['date' => $verifiedDate])) ?>
            </span>
          </div>
        </div>

        <div>
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3"><?= ttx_e(ttx_t('nav_simulators', $lang)) ?></h3>
          <ul class="space-y-2 text-xs sm:text-sm">
            <li><a href="<?= ttx_e(ttx_route_url('simulators', $lang)) ?>" class="text-slate-300 hover:text-white transition"><?= ttx_e(ttx_t('nav_sim_hub', $lang)) ?></a></li>
            <li><a href="<?= ttx_e(ttx_route_url('sim_umkm', $lang)) ?>" class="text-slate-300 hover:text-white transition"><?= ttx_e(ttx_t('nav_sim_umkm', $lang)) ?></a></li>
            <li><a href="<?= ttx_e(ttx_route_url('sim_entity', $lang)) ?>" class="text-slate-300 hover:text-white transition"><?= ttx_e(ttx_t('nav_sim_entity', $lang)) ?></a></li>
            <li><a href="<?= ttx_e(ttx_route_url('sim_deductible', $lang)) ?>" class="text-slate-300 hover:text-white transition"><?= ttx_e(ttx_t('nav_sim_deductible', $lang)) ?></a></li>
          </ul>
        </div>

        <div>
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3"><?= $lang === 'en' ? 'Governance & Portal' : 'Tata Kelola & Portal' ?></h3>
          <ul class="space-y-2 text-xs sm:text-sm">
            <li><a href="<?= ttx_e(ttx_route_url('planner', $lang)) ?>" class="text-slate-300 hover:text-white transition"><?= ttx_e(ttx_t('nav_planner', $lang)) ?></a></li>
            <li><a href="<?= ttx_e(ttx_route_url('regulations', $lang)) ?>" class="text-slate-300 hover:text-white transition"><?= ttx_e(ttx_t('nav_regulations', $lang)) ?></a></li>
            <li><a href="<?= ttx_e(ttx_route_url('privacy', $lang)) ?>" class="text-slate-300 hover:text-white transition"><?= ttx_e(ttx_t('nav_privacy', $lang)) ?></a></li>
            <li><a href="/" class="text-slate-300 hover:text-white transition"><?= ttx_e(ttx_t('nav_back_teknotama', $lang)) ?></a></li>
          </ul>
        </div>
      </div>

      <div class="pt-6 border-t border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 text-xs text-slate-400">
        <p><?= ttx_e(ttx_t('footer_copyright', $lang, ['year' => date('Y')])) ?></p>
        <p><?= ttx_e(ttx_t('badge_deterministic', $lang)) ?></p>
      </div>
    </div>
  </footer>

  <script src="<?= ttx_e($appJsUrl) ?>" defer></script>
  <?php if ($loadSimJs): ?>
  <script src="<?= ttx_e($simJsUrl) ?>" defer></script>
  <?php endif; ?>
  <?php if ($loadRegJs): ?>
  <script src="<?= ttx_e($regJsUrl) ?>" defer></script>
  <?php endif; ?>
  <?php if ($loadPlannerJs): ?>
  <script src="<?= ttx_e($plannerJsUrl) ?>" defer></script>
  <?php endif; ?>
  <script src="/assets/tas/tas-client.js?v=20270102" defer></script>
</body>
</html>
