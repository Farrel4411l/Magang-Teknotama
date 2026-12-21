<?php
/**
 * TeknoTaxAI — Curated Indonesian Tax Regulations Hub (/regulasi/ & /en/regulations/)
 *
 * @var array<string, mixed> $viewData
 */

declare(strict_types=1);

$lang = (string) ($viewData['lang'] ?? 'id');
$appConfig = $viewData['app_config'] ?? ttx_app_config();
$bundleVer = (string) ($appConfig['bundle_version'] ?? 'v2026.12');
$verifiedDate = (string) ($appConfig['last_verified_date'] ?? '2026-12-13');
$activeDocs = $viewData['active_regulations'] ?? [];

$categories = [
    'all'                => ttx_t('reg_filter_all', $lang),
    'pph_final_umkm'     => $lang === 'en' ? 'MSME 0.5%' : 'UMKM 0,5%',
    'pph_badan'          => $lang === 'en' ? 'Corporate Tax' : 'PPh Badan',
    'pph_op'             => $lang === 'en' ? 'Individual & PTKP' : 'PPh OP & PTKP',
    'nppn'               => 'NPPN',
    'dividen_kompensasi' => $lang === 'en' ? 'Director & Dividend' : 'Gaji & Dividen',
    'badan_usaha'        => $lang === 'en' ? 'Entity Rules (CV/PT)' : 'Badan Usaha',
    'ppn_pkp'            => $lang === 'en' ? 'PKP & VAT' : 'PKP & PPN',
    'deductible'         => $lang === 'en' ? 'Deductible & Natura' : 'Deductible & Natura',
];

$hierarchyColors = [
    'UU'  => 'bg-slate-900 text-white border-slate-900',
    'PP'  => 'bg-emerald-700 text-white border-emerald-700',
    'PMK' => 'bg-sky-700 text-white border-sky-700',
    'PER' => 'bg-indigo-700 text-white border-indigo-700',
    'SE'  => 'bg-slate-200 text-slate-800 border-slate-300',
];
?>

<section class="bg-white border-b border-slate-200 py-10 sm:py-12">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <nav class="text-xs font-medium text-slate-500 mb-3" aria-label="Breadcrumb">
      <a href="<?= ttx_e(ttx_route_url('home', $lang)) ?>" class="hover:text-slate-900">TeknoTaxAI</a>
      <span class="mx-1.5">/</span>
      <span class="text-slate-900"><?= ttx_e(ttx_t('nav_regulations', $lang)) ?></span>
    </nav>
    <div class="flex flex-wrap items-center gap-2 mb-3">
      <span class="ttx-badge-verified"><?= ttx_e(ttx_t('badge_bundle', $lang, ['version' => $bundleVer])) ?></span>
      <span class="ttx-badge-neutral"><?= ttx_e(ttx_t('badge_verified_on', $lang, ['date' => $verifiedDate])) ?></span>
    </div>
    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900"><?= ttx_e(ttx_t('reg_h1', $lang)) ?></h1>
    <p class="mt-3 text-base text-slate-600 max-w-3xl leading-relaxed"><?= ttx_e(ttx_t('reg_sub', $lang)) ?></p>

    <!-- Search & Category Filter Controls -->
    <div class="mt-6 space-y-4">
      <div class="relative max-w-2xl">
        <label for="reg-search-input" class="sr-only"><?= ttx_e(ttx_t('reg_search_placeholder', $lang)) ?></label>
        <input id="reg-search-input"
               type="search"
               autocomplete="off"
               placeholder="<?= ttx_e(ttx_t('reg_search_placeholder', $lang)) ?>"
               class="ttx-input pr-28 sm:pr-32">
        <span id="reg-search-status" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 bg-white/95 pl-2 text-xs font-medium text-slate-400">
          <?= (int) count($activeDocs) ?> <?= $lang === 'en' ? 'active' : 'aktif' ?>
        </span>
      </div>

      <div class="flex flex-wrap gap-2" id="reg-category-pills" role="tablist">
        <?php foreach ($categories as $catKey => $catLabel): ?>
        <button type="button"
                data-reg-category="<?= ttx_e($catKey) ?>"
                class="rounded-full border px-3 py-1.5 text-xs font-semibold transition <?= $catKey === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' ?>">
          <?= ttx_e($catLabel) ?>
        </button>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="py-8 sm:py-12">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Dynamic Revoked / Superseded Alert Container (e.g. searching PP 23/2018 or PMK 197/2013) -->
    <div id="reg-revoked-container" class="hidden space-y-3" aria-live="polite"></div>

    <!-- SE Hierarchy Explanatory Note -->
    <div class="rounded-xl border border-slate-200 bg-slate-100/80 px-4 py-3 text-xs text-slate-600">
      <?= ttx_e(ttx_t('reg_se_note', $lang)) ?>
    </div>

    <!-- Regulations Cards Grid (SSR initial render for SEO + live JS updates via GET /teknotaxai/api/regulations.php) -->
    <div id="reg-results-grid" class="grid grid-cols-1 md:grid-cols-2 gap-5">
      <?php foreach ($activeDocs as $doc):
        $level = strtoupper((string) ($doc['hierarchy_level'] ?? 'PMK'));
        $badgeCls = $hierarchyColors[$level] ?? 'bg-slate-700 text-white border-slate-700';
        $title = $lang === 'en' ? (string) ($doc['title_en'] ?? $doc['title_id'] ?? '') : (string) ($doc['title_id'] ?? '');
        $summary = $lang === 'en' ? (string) ($doc['summary_en'] ?? $doc['summary_id'] ?? '') : (string) ($doc['summary_id'] ?? '');
      ?>
      <article class="ttx-card p-5 flex flex-col justify-between" data-doc-id="<?= ttx_e((string) ($doc['id'] ?? '')) ?>">
        <div>
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
              <span class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-bold <?= ttx_e($badgeCls) ?>">
                <?= ttx_e($level) ?>
              </span>
              <span class="text-xs font-mono font-bold text-slate-800">
                <?= ttx_e((string) ($doc['regulation_id'] ?? '')) ?>
              </span>
              <span class="text-xs text-slate-500">&middot; <?= ttx_e((string) ($doc['article'] ?? '')) ?></span>
            </div>
            <span class="text-[11px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full px-2 py-0.5">
              <?= $lang === 'en' ? 'Active' : 'Aktif' ?> &middot; <?= ttx_e((string) ($doc['effective_date'] ?? '')) ?>
            </span>
          </div>

          <h2 class="mt-3 text-base font-bold text-slate-900 leading-snug"><?= ttx_e($title) ?></h2>
          <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= ttx_e($summary) ?></p>
        </div>

        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-3 text-xs">
          <span class="text-slate-500 font-medium truncate"><?= ttx_e($categories[(string) ($doc['category'] ?? '')] ?? '') ?></span>
          <?php if (!empty($doc['source_url'])): ?>
          <a href="<?= ttx_e((string) $doc['source_url']) ?>"
             target="_blank"
             rel="noopener noreferrer"
             class="shrink-0 font-semibold text-emerald-700 hover:text-emerald-800">
            <?= ttx_e((string) ($doc['source_label'] ?? ttx_t('label_official_source', $lang))) ?> &nearr;
          </a>
          <?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
