<?php
/**
 * TeknoTaxAI — Simulator 2: Komparasi Badan Usaha (OP vs CV vs PT Perorangan vs PT) & Constrained Salary Optimizer
 *
 * @var array<string, mixed> $viewData
 */

declare(strict_types=1);

$lang = (string) ($viewData['lang'] ?? 'id');
$appConfig = $viewData['app_config'] ?? ttx_app_config();
$bundleVer = (string) ($appConfig['bundle_version'] ?? 'v2026.12');
$ptkpOpts = ['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'];
$printTitle = ttx_t('entity_h1', $lang);
?>

<section class="no-print bg-white border-b border-slate-200 py-8 sm:py-10">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <nav class="text-xs font-medium text-slate-500 mb-3" aria-label="Breadcrumb">
      <a href="<?= ttx_e(ttx_route_url('home', $lang)) ?>" class="hover:text-slate-900">TeknoTaxAI</a>
      <span class="mx-1.5">/</span>
      <a href="<?= ttx_e(ttx_route_url('simulators', $lang)) ?>" class="hover:text-slate-900"><?= ttx_e(ttx_t('nav_simulators', $lang)) ?></a>
      <span class="mx-1.5">/</span>
      <span class="text-slate-900"><?= $lang === 'en' ? 'Business Entity Comparison' : 'Komparasi Badan Usaha' ?></span>
    </nav>
    <div class="flex flex-wrap items-center gap-2 mb-2.5">
      <span class="ttx-badge-verified"><?= ttx_e(ttx_t('badge_bundle', $lang, ['version' => $bundleVer])) ?></span>
      <span class="ttx-badge-neutral">PP 20/2026 · PP 7/2021 · PMK 168/2023 · PMK 18/2021</span>
    </div>
    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900"><?= ttx_e(ttx_t('entity_h1', $lang)) ?></h1>
    <p class="mt-2 text-sm sm:text-base text-slate-600 max-w-3xl leading-relaxed"><?= ttx_e(ttx_t('entity_sub', $lang)) ?></p>
  </div>
</section>

<section class="py-8 sm:py-10" data-simulator="entity">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <?php require TTX_ROOT . '/views/partials/print_header.php'; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start ttx-print-grid-single">
      <!-- Left: Intake Form + Director Salary Slider & Constrained Optimizer -->
      <form id="sim-entity-form" class="ttx-form-panel ttx-card p-5 sm:p-6 lg:col-span-4 space-y-5" novalidate>
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
          <h2 class="text-base font-bold text-slate-900"><?= $lang === 'en' ? 'Company & Founder Inputs' : 'Input Usaha & Pemilik' ?></h2>
          <span class="text-[11px] font-medium text-slate-400"><?= $lang === 'en' ? 'Annual (IDR)' : 'Tahunan (Rp)' ?></span>
        </div>

        <div>
          <label for="ent-omzet" class="ttx-label"><?= $lang === 'en' ? 'Annual Gross Revenue (Omzet)' : 'Omzet Bruto Tahunan (Rp)' ?></label>
          <input id="ent-omzet" name="omzet" type="text" inputmode="numeric" data-idr-input value="4.000.000.000" class="ttx-input ttx-num font-semibold">
        </div>

        <div>
          <label for="ent-profit" class="ttx-label"><?= $lang === 'en' ? 'Operating Profit Before Owner/Director Salary' : 'Laba Usaha Sebelum Gaji Direktur (Rp)' ?></label>
          <input id="ent-profit" name="operating_profit" type="text" inputmode="numeric" data-idr-input value="800.000.000" class="ttx-input ttx-num font-semibold">
        </div>

        <!-- Registration Date & PTKP -->
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
          <div class="sm:col-span-7">
            <label for="ent-reg-date" class="ttx-label"><?= $lang === 'en' ? 'Entity Incorporation' : 'Pendirian Usaha' ?></label>
            <select id="ent-reg-date" name="registered_date" class="ttx-select px-2.5 whitespace-nowrap">
              <option value="2026-06-01"><?= $lang === 'en' ? 'New (≥ 22 Apr 2026)' : 'Baru (≥ 22 Apr 2026)' ?></option>
              <option value="2024-01-15"><?= $lang === 'en' ? 'Legacy (< 22 Apr 2026)' : 'Lama (< 22 Apr 2026)' ?></option>
            </select>
          </div>
          <div class="sm:col-span-5">
            <label for="ent-ptkp" class="ttx-label"><?= $lang === 'en' ? 'PTKP Status' : 'Status PTKP' ?></label>
            <select id="ent-ptkp" name="ptkp_status" class="ttx-select">
              <?php foreach ($ptkpOpts as $opt): ?>
              <option value="<?= ttx_e($opt) ?>"><?= ttx_e($opt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div id="ent-years-wrap" class="hidden">
          <label for="ent-years-used" class="ttx-label"><?= $lang === 'en' ? 'Years Already Used on 0.5% Scheme' : 'Tahun PPh Final 0,5% Terpakai' ?></label>
          <input id="ent-years-used" name="years_used" type="number" min="0" max="10" value="1" class="ttx-input ttx-num">
        </div>

        <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
          <input id="ent-wife-combined" name="wife_business_combined" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
          <span>
            <span class="font-semibold text-slate-900"><?= $lang === 'en' ? 'Combine spouse business/freelance income (K/I)' : 'Penghasilan usaha/pekerjaan bebas istri digabung (K/I)' ?></span>
            <span class="block text-slate-500 mt-0.5"><?= ttx_e(ttx_t('entity_wife_note', $lang)) ?></span>
          </span>
        </label>

        <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
          <input id="ent-free-prof" name="is_free_profession" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
          <span>
            <span class="font-semibold text-slate-900"><?= $lang === 'en' ? 'Free Profession / Independent Expert' : 'Pekerjaan Bebas / Jasa Keahlian' ?></span>
            <span class="block text-slate-500 mt-0.5"><?= $lang === 'en' ? 'Excludes OP & PT Perorangan from 0.5% under PP 20/2026.' : 'Mengecualikan OP & PT Perorangan dari 0,5% (PP 20/2026).' ?></span>
          </span>
        </label>

        <!-- Director Salary vs Dividend Controls -->
        <div class="pt-4 border-t border-slate-200 space-y-4">
          <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
            <?= $lang === 'en' ? 'PT Director Salary vs EAT Dividend' : 'Skema Gaji Direktur vs Dividen PT' ?>
          </h3>

          <div>
            <label for="ent-dividend-mode" class="ttx-label"><?= $lang === 'en' ? 'Dividend Tax Treatment' : 'Perlakuan Dividen Pemilik' ?></label>
            <select id="ent-dividend-mode" name="dividend_reinvested" class="ttx-select">
              <option value="0"><?= $lang === 'en' ? 'Cash Dividend (10% Final Tax · Art. 17(2c))' : 'Dividen Tunai Konsumsi (PPh Final 10% · Ps. 17(2c))' ?></option>
              <option value="1"><?= $lang === 'en' ? 'Reinvested Dividend (0% Exempt · 3-yr lock PMK 18/2021)' : 'Dividen Diinvestasikan Kembali (0% Bebas · kunci 3 thn PMK 18/2021)' ?></option>
            </select>
          </div>

          <div>
            <label for="ent-min-living" class="ttx-label"><?= $lang === 'en' ? 'Minimum Monthly Director Living Cashflow (IDR/mo)' : 'Kebutuhan Kas Hidup Bulanan Minimum Direktur (Rp/bln)' ?></label>
            <input id="ent-min-living" name="min_monthly_living_cash" type="text" inputmode="numeric" data-idr-input value="15.000.000" class="ttx-input ttx-num font-semibold">
            <p class="mt-1 text-[11px] text-slate-500 leading-relaxed"><?= ttx_e(ttx_t('entity_living_cash_help', $lang)) ?></p>
          </div>

          <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 space-y-2">
            <div class="flex items-center justify-between gap-2 text-xs">
              <label for="ent-salary-slider" class="font-bold text-slate-800"><?= $lang === 'en' ? 'Simulated Annual Director Salary' : 'Simulasi Gaji Direktur Tahunan' ?></label>
              <span id="ent-salary-display" class="font-extrabold text-slate-900 ttx-num">Rp 240.000.000</span>
            </div>
            <input id="ent-salary-slider" name="annual_director_salary" type="range" min="0" max="800000000" step="10000000" value="240000000" class="w-full accent-emerald-600 cursor-pointer">
            <div class="flex justify-between text-[11px] text-slate-400 ttx-num">
              <span>Rp 0</span>
              <span id="ent-salary-max-label">Rp 800.000.000</span>
            </div>
            <button type="button" id="ent-apply-optimal-btn" class="ttx-btn-emerald w-full py-2 text-xs mt-1">
              <?= ttx_e(ttx_t('btn_find_optimal', $lang)) ?>
            </button>
          </div>
        </div>

        <button type="submit" class="ttx-btn-primary w-full">
          <?= ttx_e(ttx_t('btn_calculate', $lang)) ?>
        </button>
      </form>

      <!-- Right: 4-Entity Cards + Director Optimization Breakdown -->
      <div class="lg:col-span-8 space-y-5">
        <div class="no-print flex flex-wrap items-center justify-between gap-3 ttx-card px-4 py-3">
          <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
            <span id="sim-status-dot" class="h-2 w-2 rounded-full bg-emerald-500"></span>
            <span id="sim-status-text"><?= ttx_e(ttx_t('status_ready', $lang)) ?></span>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-copy-summary class="ttx-btn-secondary py-1.5 px-3 text-xs">
              <?= ttx_e(ttx_t('btn_copy_summary', $lang)) ?>
            </button>
            <button type="button" data-print-pdf class="ttx-btn-primary py-1.5 px-3 text-xs">
              <?= ttx_e(ttx_t('btn_print_pdf', $lang)) ?>
            </button>
          </div>
        </div>

        <div id="sim-entity-results" class="space-y-5" aria-live="polite">
          <div class="ttx-card p-8 text-center text-sm text-slate-500">
            <?= ttx_e(ttx_t('status_calculating', $lang)) ?>
          </div>
        </div>

        <div id="sim-cited-regs" class="ttx-card p-5 space-y-3 hidden"></div>
      </div>
    </div>
  </div>
</section>
