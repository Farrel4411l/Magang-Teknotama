<?php
/**
 * TeknoTaxAI — Reusable @media print Summary Header Partial (Non-PII, Bundle Stamp)
 *
 * @var string $lang
 * @var string $printTitle
 * @var array<string, mixed> $appConfig
 */

declare(strict_types=1);

$bundleVer = (string) ($appConfig['bundle_version'] ?? 'v2026.12');
$verifiedDate = (string) ($appConfig['last_verified_date'] ?? '2026-12-13');
?>
<div class="print-only mb-5 pb-4 border-b-2 border-slate-900">
  <div class="flex items-start justify-between gap-4">
    <div>
      <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">TeknoTaxAI &middot; PT Teknotama Prakarsa Mulia</p>
      <h2 class="text-lg font-extrabold text-slate-900 mt-0.5"><?= ttx_e($printTitle) ?></h2>
      <p class="text-[11px] text-slate-600 mt-0.5"><?= ttx_e(ttx_t('label_print_header_title', $lang)) ?></p>
    </div>
    <div class="text-right text-[11px] text-slate-700">
      <p class="font-bold"><?= ttx_e(ttx_t('badge_bundle', $lang, ['version' => $bundleVer])) ?></p>
      <p><?= ttx_e(ttx_t('badge_verified_on', $lang, ['date' => $verifiedDate])) ?></p>
      <p><?= ttx_e(ttx_t('label_print_generated', $lang)) ?>: <span data-print-timestamp>-</span></p>
    </div>
  </div>
  <div id="ttx-print-input-recap" class="mt-3 rounded border border-slate-300 bg-slate-50 px-3 py-2 text-[11px] text-slate-800"></div>
  <p class="mt-2 text-[10px] text-slate-600 italic"><?= ttx_e(ttx_t('label_print_disclaimer', $lang)) ?></p>
</div>
