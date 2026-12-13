<?php
/**
 * TeknoTaxAI — Simulators Hub (/simulators/ & /en/simulators/)
 *
 * @var array<string, mixed> $viewData
 */

declare(strict_types=1);

$lang = (string) ($viewData['lang'] ?? 'id');
$appConfig = $viewData['app_config'] ?? ttx_app_config();
$bundleVer = (string) ($appConfig['bundle_version'] ?? 'v2026.12');
?>

<section class="bg-white border-b border-slate-200 py-10 sm:py-14">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <nav class="text-xs font-medium text-slate-500 mb-3" aria-label="Breadcrumb">
      <a href="<?= ttx_e(ttx_route_url('home', $lang)) ?>" class="hover:text-slate-900">TeknoTaxAI</a>
      <span class="mx-1.5">/</span>
      <span class="text-slate-900"><?= ttx_e(ttx_t('nav_simulators', $lang)) ?></span>
    </nav>
    <div class="flex flex-wrap items-center gap-2 mb-3">
      <span class="ttx-badge-verified"><?= ttx_e(ttx_t('badge_bundle', $lang, ['version' => $bundleVer])) ?></span>
      <span class="ttx-badge-neutral"><?= ttx_e(ttx_t('badge_deterministic', $lang)) ?></span>
    </div>
    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900"><?= ttx_e(ttx_t('sim_hub_h1', $lang)) ?></h1>
    <p class="mt-3 text-base text-slate-600 max-w-3xl leading-relaxed"><?= ttx_e(ttx_t('sim_hub_sub', $lang, ['version' => $bundleVer])) ?></p>
  </div>
</section>

<section class="py-10 sm:py-14">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Card 1 -->
      <article class="ttx-card p-6 flex flex-col justify-between">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Simulator 01</span>
          <h2 class="mt-2 text-xl font-bold text-slate-900"><?= ttx_e(ttx_t('sim_card_umkm_title', $lang)) ?></h2>
          <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= ttx_e(ttx_t('sim_card_umkm_desc', $lang)) ?></p>
          <ul class="mt-4 space-y-1.5 text-xs text-slate-600">
            <li>&check; <?= $lang === 'en' ? 'PP 20/2026 eligibility & Art. 58 aggregation' : 'Uji kelayakan PP 20/2026 & agregasi Ps. 58' ?></li>
            <li>&check; <?= $lang === 'en' ? 'Rp500M OP exemption & Art. 31E 11%–22%' : 'Bebas omzet Rp500jt OP & Pasal 31E 11%–22%' ?></li>
            <li>&check; <?= $lang === 'en' ? '20 verified KLU NPPN + 3 zones + manual %' : '20 KLU NPPN terverifikasi + 3 zona + % manual' ?></li>
          </ul>
        </div>
        <div class="mt-6 pt-4 border-t border-slate-100">
          <a href="<?= ttx_e(ttx_route_url('sim_umkm', $lang)) ?>" class="ttx-btn-primary w-full">
            <?= ttx_e(ttx_t('sim_open_tool', $lang)) ?> &rarr;
          </a>
        </div>
      </article>

      <!-- Card 2 -->
      <article class="ttx-card p-6 flex flex-col justify-between">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Simulator 02</span>
          <h2 class="mt-2 text-xl font-bold text-slate-900"><?= ttx_e(ttx_t('sim_card_entity_title', $lang)) ?></h2>
          <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= ttx_e(ttx_t('sim_card_entity_desc', $lang)) ?></p>
          <ul class="mt-4 space-y-1.5 text-xs text-slate-600">
            <li>&check; <?= $lang === 'en' ? 'End-to-end tax: Entity + PPh 21 + Dividend EAT' : 'Pajak total: Badan + PPh 21 + Dividen EAT' ?></li>
            <li>&check; <?= $lang === 'en' ? 'PT Perorangan Rp15B UMK scale guard (PP 7/2021)' : 'Cek batas skala PT Perorangan Rp15M (PP 7/2021)' ?></li>
            <li>&check; <?= $lang === 'en' ? 'Constrained living-cashflow Salary Optimizer' : 'Optimizer Gaji vs Dividen berbatas kas hidup' ?></li>
          </ul>
        </div>
        <div class="mt-6 pt-4 border-t border-slate-100">
          <a href="<?= ttx_e(ttx_route_url('sim_entity', $lang)) ?>" class="ttx-btn-primary w-full">
            <?= ttx_e(ttx_t('sim_open_tool', $lang)) ?> &rarr;
          </a>
        </div>
      </article>

      <!-- Card 3 -->
      <article class="ttx-card p-6 flex flex-col justify-between">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Simulator 03</span>
          <h2 class="mt-2 text-xl font-bold text-slate-900"><?= ttx_e(ttx_t('sim_card_deductible_title', $lang)) ?></h2>
          <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= ttx_e(ttx_t('sim_card_deductible_desc', $lang)) ?></p>
          <ul class="mt-4 space-y-1.5 text-xs text-slate-600">
            <li>&check; <?= $lang === 'en' ? 'PMK 164/2023 end-of-fiscal-year PKP rule' : 'Aturan PKP akhir tahun buku (PMK 164/2023)' ?></li>
            <li>&check; <?= $lang === 'en' ? 'PMK 131/2024 11% non-luxury vs 12% luxury VAT' : 'PPN 11% non-mewah vs 12% mewah (PMK 131/2024)' ?></li>
            <li>&check; <?= $lang === 'en' ? '18 expense rules with CV partner salary override' : '18 pos biaya + override gaji sekutu CV Ps. 9(1)j' ?></li>
          </ul>
        </div>
        <div class="mt-6 pt-4 border-t border-slate-100">
          <a href="<?= ttx_e(ttx_route_url('sim_deductible', $lang)) ?>" class="ttx-btn-primary w-full">
            <?= ttx_e(ttx_t('sim_open_tool', $lang)) ?> &rarr;
          </a>
        </div>
      </article>
    </div>
  </div>
</section>
