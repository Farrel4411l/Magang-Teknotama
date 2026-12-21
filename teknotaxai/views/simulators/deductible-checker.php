<?php
/**
 * TeknoTaxAI — Simulator 3: Cek Kewajiban PKP/PPN & Biaya Deductible vs Non-Deductible (18 Pos)
 *
 * @var array<string, mixed> $viewData
 */

declare(strict_types=1);

$lang = (string) ($viewData['lang'] ?? 'id');
$appConfig = $viewData['app_config'] ?? ttx_app_config();
$bundleVer = (string) ($appConfig['bundle_version'] ?? 'v2026.12');
$catalog = $viewData['deductible_catalog'] ?? [];
$printTitle = ttx_t('deductible_h1', $lang);
?>

<section class="no-print bg-white border-b border-slate-200 py-8 sm:py-10">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <nav class="text-xs font-medium text-slate-500 mb-3" aria-label="Breadcrumb">
      <a href="<?= ttx_e(ttx_route_url('home', $lang)) ?>" class="hover:text-slate-900">TeknoTaxAI</a>
      <span class="mx-1.5">/</span>
      <a href="<?= ttx_e(ttx_route_url('simulators', $lang)) ?>" class="hover:text-slate-900"><?= ttx_e(ttx_t('nav_simulators', $lang)) ?></a>
      <span class="mx-1.5">/</span>
      <span class="text-slate-900"><?= $lang === 'en' ? 'PKP/VAT & Deductible Checker' : 'Cek PKP/PPN & Deductible' ?></span>
    </nav>
    <div class="flex flex-wrap items-center gap-2 mb-2.5">
      <span class="ttx-badge-verified"><?= ttx_e(ttx_t('badge_bundle', $lang, ['version' => $bundleVer])) ?></span>
      <span class="ttx-badge-neutral">PMK 164/2023 · PMK 131/2024 · PMK 66/2023 · PP 20/2026 <?= $lang === 'en' ? 'Art. 20A' : 'Ps. 20A' ?></span>
    </div>
    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900"><?= ttx_e(ttx_t('deductible_h1', $lang)) ?></h1>
    <p class="mt-2 text-sm sm:text-base text-slate-600 max-w-3xl leading-relaxed"><?= ttx_e(ttx_t('deductible_sub', $lang)) ?></p>
  </div>
</section>

<section class="py-8 sm:py-10" data-simulator="deductible">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
    <?php require TTX_ROOT . '/views/partials/print_header.php'; ?>

    <!-- Top Controls: PKP/PPN Profile + Action Bar -->
    <form id="sim-deductible-form" class="ttx-form-panel ttx-card p-5 sm:p-6 space-y-5" novalidate>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
        <div>
          <label for="ded-entity" class="ttx-label"><?= $lang === 'en' ? 'Entity Type (Affects CV Partner Salary)' : 'Bentuk Usaha (Memengaruhi Gaji Sekutu CV)' ?></label>
          <select id="ded-entity" name="entity_type" class="ttx-select">
            <option value="pt"><?= $lang === 'en' ? 'PT / PT Perorangan' : 'PT Biasa / PT Perorangan' ?></option>
            <option value="cv"><?= $lang === 'en' ? 'CV / Firma (Art. 9(1)j Partner Override)' : 'CV / Firma (Override Gaji Sekutu Ps. 9(1)j)' ?></option>
            <option value="op"><?= $lang === 'en' ? 'Individual (Bookkeeping)' : 'Orang Pribadi (Pembukuan)' ?></option>
          </select>
        </div>

        <div>
          <label for="ded-omzet" class="ttx-label"><?= $lang === 'en' ? 'Annual Taxable Revenue (PKP Test Rp4.8B)' : 'Omzet Tahunan Penyerahan BKP/JKP (Uji PKP Rp4,8M)' ?></label>
          <input id="ded-omzet" name="omzet" type="text" inputmode="numeric" data-idr-input value="5.200.000.000" class="ttx-input ttx-num font-semibold">
        </div>

        <div class="flex flex-col gap-2 pb-1">
          <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
            <input id="ded-is-pkp" name="is_already_pkp" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-slate-900">
            <span><?= $lang === 'en' ? 'Already registered as PKP' : 'Sudah dikukuhkan sebagai PKP' ?></span>
          </label>
          <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
            <input id="ded-luxury" name="sells_luxury_goods" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-slate-900">
            <span><?= $lang === 'en' ? 'Sells PPnBM Luxury Goods (12% VAT)' : 'Menjual Barang Mewah PPnBM (PPN 12%)' ?></span>
          </label>
        </div>
      </div>

      <!-- Search & Filter Expense Catalog -->
      <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex-1 max-w-md">
          <label for="ded-search" class="sr-only"><?= $lang === 'en' ? 'Filter expenses' : 'Cari pos biaya' ?></label>
          <input id="ded-search" type="search" placeholder="<?= $lang === 'en' ? 'Filter 18 expense items (e.g., meal, entertainment, bribe, salary)...' : 'Saring 18 pos biaya (mis. makan, entertainment, suap, gaji sekutu)...' ?>" class="ttx-input py-2 text-xs">
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 mr-1">
            <span id="sim-status-dot" class="h-2 w-2 rounded-full bg-emerald-500"></span>
            <span id="sim-status-text"><?= ttx_e(ttx_t('status_ready', $lang)) ?></span>
          </span>
          <button type="button" data-copy-summary class="ttx-btn-secondary py-1.5 px-3 text-xs">
            <?= ttx_e(ttx_t('btn_copy_summary', $lang)) ?>
          </button>
          <button type="button" data-print-pdf class="ttx-btn-primary py-1.5 px-3 text-xs">
            <?= ttx_e(ttx_t('btn_print_pdf', $lang)) ?>
          </button>
        </div>
      </div>
    </form>

    <!-- PKP/PPN Summary + Fiscal Correction Totals (Dynamic Mount) -->
    <div id="sim-deductible-summary" class="grid grid-cols-1 lg:grid-cols-12 gap-5" aria-live="polite">
      <div class="ttx-card p-6 lg:col-span-12 text-center text-sm text-slate-500">
        <?= ttx_e(ttx_t('status_calculating', $lang)) ?>
      </div>
    </div>

    <!-- 18-Item Interactive Expense Review Table/Cards -->
    <div class="ttx-card overflow-hidden">
      <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="text-base font-bold text-slate-900">
            <?= $lang === 'en' ? 'Interactive 18-Item Deductible vs Non-Deductible Review' : 'Pengecek Interaktif 18 Pos Biaya Usaha (Pasal 6 & 9 UU PPh)' ?>
          </h2>
          <p class="text-xs text-slate-500 mt-0.5">
            <?= $lang === 'en' ? 'Enter optional annual amounts (IDR) on any row to compute estimated positive fiscal corrections.' : 'Isi nominal opsional (Rp/tahun) pada pos biaya yang Anda miliki untuk menghitung estimasi koreksi fiskal positif.' ?>
          </p>
        </div>
        <span class="text-xs font-mono text-slate-500"><?= (int) count($catalog) ?> <?= $lang === 'en' ? 'items' : 'pos biaya' ?></span>
      </div>

      <div id="sim-deductible-items" class="divide-y divide-slate-100">
        <?php foreach ($catalog as $item):
          $itemId = (string) ($item['id'] ?? '');
          $itemName = $lang === 'en' ? (string) ($item['name_en'] ?? $item['name_id'] ?? '') : (string) ($item['name_id'] ?? '');
          $itemDesc = $lang === 'en' ? (string) ($item['explanation_en'] ?? $item['explanation_id'] ?? '') : (string) ($item['explanation_id'] ?? '');
          $status = (string) ($item['status'] ?? 'conditional');
          $rawRegIds = array_map('strval', $item['regulation_ids'] ?? []);
          $article = $lang === 'en'
              ? (string) ($item['citation_label_en'] ?? \TeknoTaxAI\Engine\DeductibleChecker::formatRegulationIds($rawRegIds, 'en'))
              : (string) ($item['citation_label_id'] ?? \TeknoTaxAI\Engine\DeductibleChecker::formatRegulationIds($rawRegIds, 'id'));
          $badgeClass = $status === 'deductible' ? 'ttx-badge-verified' : ($status === 'conditional' ? 'ttx-badge-warn' : 'ttx-badge-danger');
          $statusLabel = $status === 'deductible' ? 'Deductible' : ($status === 'conditional' ? ($lang === 'en' ? 'Conditional' : 'Bersyarat') : 'Non-Deductible');
        ?>
        <div class="p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-slate-50/70 transition ttx-print-avoid"
             data-expense-row="<?= ttx_e($itemId) ?>"
             data-search-text="<?= ttx_e(strtolower($itemName . ' ' . $itemDesc . ' ' . $article . ' ' . implode(' ', $rawRegIds) . ' ' . implode(' ', $item['keywords'] ?? []))) ?>">
          <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span class="<?= ttx_e($badgeClass) ?>" data-row-badge><?= ttx_e($statusLabel) ?></span>
              <span class="text-[11px] font-mono text-slate-500" data-row-article><?= ttx_e($article) ?></span>
            </div>
            <h3 class="mt-1.5 text-sm font-bold text-slate-900"><?= ttx_e($itemName) ?></h3>
            <p class="mt-1 text-xs text-slate-600 leading-relaxed" data-row-explanation><?= ttx_e($itemDesc) ?></p>
          </div>
          <div class="no-print w-full md:w-48 shrink-0">
            <label class="sr-only" for="exp-amt-<?= ttx_e($itemId) ?>"><?= ttx_e($itemName) ?></label>
            <input id="exp-amt-<?= ttx_e($itemId) ?>"
                   type="text"
                   inputmode="numeric"
                   data-idr-input
                   data-expense-amount="<?= ttx_e($itemId) ?>"
                   placeholder="Rp 0"
                   class="ttx-input py-2 text-xs ttx-num text-right">
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Auto-Surfaced Citations -->
    <div id="sim-cited-regs" class="ttx-card p-5 space-y-3 hidden"></div>
  </div>
</section>
