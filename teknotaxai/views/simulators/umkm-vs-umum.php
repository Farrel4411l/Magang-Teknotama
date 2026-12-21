<?php
/**
 * TeknoTaxAI — Simulator 1: PPh Final UMKM 0,5% (PP 55/2022 jo. PP 20/2026) vs Tarif Umum & NPPN
 *
 * @var array<string, mixed> $viewData
 */

declare(strict_types=1);

$lang = (string) ($viewData['lang'] ?? 'id');
$appConfig = $viewData['app_config'] ?? ttx_app_config();
$taxRates = $viewData['tax_rates'] ?? ttx_tax_rates();
$bundleVer = (string) ($appConfig['bundle_version'] ?? 'v2026.12');
$kluTable = $taxRates['nppn_klu_table'] ?? [];
$ptkpOpts = ['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'];
$printTitle = ttx_t('umkm_h1', $lang);
?>

<section class="no-print bg-white border-b border-slate-200 py-8 sm:py-10">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <nav class="text-xs font-medium text-slate-500 mb-3" aria-label="Breadcrumb">
      <a href="<?= ttx_e(ttx_route_url('home', $lang)) ?>" class="hover:text-slate-900">TeknoTaxAI</a>
      <span class="mx-1.5">/</span>
      <a href="<?= ttx_e(ttx_route_url('simulators', $lang)) ?>" class="hover:text-slate-900"><?= ttx_e(ttx_t('nav_simulators', $lang)) ?></a>
      <span class="mx-1.5">/</span>
      <span class="text-slate-900"><?= $lang === 'en' ? 'MSME vs General & NPPN' : 'UMKM 0,5% vs Umum & NPPN' ?></span>
    </nav>
    <div class="flex flex-wrap items-center gap-2 mb-2.5">
      <span class="ttx-badge-verified"><?= ttx_e(ttx_t('badge_bundle', $lang, ['version' => $bundleVer])) ?></span>
      <span class="ttx-badge-neutral">PP 55/2022 jo. PP 20/2026 &amp; PER-17/PJ/2015</span>
    </div>
    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900"><?= ttx_e(ttx_t('umkm_h1', $lang)) ?></h1>
    <p class="mt-2 text-sm sm:text-base text-slate-600 max-w-3xl leading-relaxed"><?= ttx_e(ttx_t('umkm_sub', $lang)) ?></p>
  </div>
</section>

<section class="py-8 sm:py-10" data-simulator="umkm">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <?php require TTX_ROOT . '/views/partials/print_header.php'; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start ttx-print-grid-single">
      <!-- Left: Structured Financial Intake Form -->
      <form id="sim-umkm-form" class="ttx-form-panel ttx-card p-5 sm:p-6 lg:col-span-5 space-y-5" novalidate>
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
          <h2 class="text-base font-bold text-slate-900"><?= $lang === 'en' ? 'Business Financial Profile' : 'Profil Keuangan Usaha' ?></h2>
          <span class="text-[11px] font-medium text-slate-400"><?= $lang === 'en' ? 'Annual (IDR)' : 'Tahunan (Rp)' ?></span>
        </div>

        <!-- Entity Type -->
        <div>
          <label for="umkm-entity" class="ttx-label"><?= $lang === 'en' ? 'Legal Entity Type' : 'Bentuk Badan Usaha / Wajib Pajak' ?></label>
          <select id="umkm-entity" name="entity_type" class="ttx-select">
            <option value="op"><?= $lang === 'en' ? 'Individual / Sole Proprietor (Orang Pribadi)' : 'Orang Pribadi (Usaha Perseorangan / Freelancer)' ?></option>
            <option value="pt_perorangan"><?= $lang === 'en' ? 'Single-Member PT (PT Perorangan)' : 'PT Perorangan (UMK maks Rp15 Miliar)' ?></option>
            <option value="cv">CV (Persekutuan Komanditer)</option>
            <option value="firma">Firma</option>
            <option value="pt"><?= $lang === 'en' ? 'Standard PT (Perseroan Terbatas Biasa)' : 'PT Biasa (Perseroan Terbatas)' ?></option>
            <option value="koperasi"><?= $lang === 'en' ? 'Cooperative (Koperasi)' : 'Koperasi' ?></option>
          </select>
        </div>

        <!-- Annual Omzet & Profit -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="umkm-omzet" class="ttx-label"><?= $lang === 'en' ? 'Annual Gross Revenue (Omzet)' : 'Omzet Bruto Tahunan (Rp)' ?></label>
            <input id="umkm-omzet" name="omzet" type="text" inputmode="numeric" data-idr-input value="2.000.000.000" class="ttx-input ttx-num font-semibold">
          </div>
          <div>
            <label for="umkm-profit" class="ttx-label"><?= $lang === 'en' ? 'Estimated Annual Net Profit' : 'Estimasi Laba Bersih Fiskal (Rp)' ?></label>
            <input id="umkm-profit" name="profit" type="text" inputmode="numeric" data-idr-input value="400.000.000" class="ttx-input ttx-num font-semibold">
          </div>
        </div>

        <!-- Quick Margin Presets -->
        <div class="flex flex-wrap items-center gap-2 text-xs">
          <span class="text-slate-500 font-medium"><?= $lang === 'en' ? 'Quick margin:' : 'Preset margin:' ?></span>
          <button type="button" data-margin-preset="10" class="rounded-md border border-slate-200 bg-slate-50 px-2 py-1 font-semibold text-slate-700 hover:bg-slate-100">10%</button>
          <button type="button" data-margin-preset="20" class="rounded-md border border-slate-200 bg-slate-50 px-2 py-1 font-semibold text-slate-700 hover:bg-slate-100">20%</button>
          <button type="button" data-margin-preset="35" class="rounded-md border border-slate-200 bg-slate-50 px-2 py-1 font-semibold text-slate-700 hover:bg-slate-100">35%</button>
          <button type="button" data-margin-preset="50" class="rounded-md border border-slate-200 bg-slate-50 px-2 py-1 font-semibold text-slate-700 hover:bg-slate-100">50%</button>
        </div>

        <!-- Registration Timing (PP 20/2026 transition check for CV/Firma/PT/Koperasi) -->
        <div id="umkm-registration-group" class="hidden rounded-lg border border-amber-200 bg-amber-50/60 p-4 space-y-3">
          <p class="text-xs font-bold text-amber-900">
            <?= $lang === 'en' ? 'PP 20/2026 Registration Timing (Effective 22 Apr 2026)' : 'Status Pendaftaran NPWP (Transisi PP 20/2026)' ?>
          </p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="umkm-reg-date" class="ttx-label"><?= $lang === 'en' ? 'Registration Period' : 'Waktu Terdaftar' ?></label>
              <select id="umkm-reg-date" name="registered_date" class="ttx-select">
                <option value="2026-06-01"><?= $lang === 'en' ? 'On/after 22 Apr 2026 (New)' : 'Mulai 22 Apr 2026 (Baru)' ?></option>
                <option value="2024-01-15"><?= $lang === 'en' ? 'Before 22 Apr 2026 (Legacy)' : 'Sebelum 22 Apr 2026 (Lama)' ?></option>
              </select>
            </div>
            <div>
              <label for="umkm-years-used" class="ttx-label"><?= $lang === 'en' ? 'Years Already Used (0.5%)' : 'Tahun 0,5% Terpakai' ?></label>
              <input id="umkm-years-used" name="years_used" type="number" min="0" max="10" value="0" class="ttx-input ttx-num">
            </div>
          </div>
        </div>

        <!-- Eligibility Flags (Free Profession, Opt-out, Art. 58 Aggregation) -->
        <div class="space-y-3 pt-1">
          <label id="umkm-free-prof-wrap" class="flex items-start gap-2.5 text-sm text-slate-700 cursor-pointer">
            <input id="umkm-free-prof" name="is_free_profession" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
            <span>
              <span class="font-semibold text-slate-900"><?= $lang === 'en' ? 'Free Profession / Independent Expert Services' : 'Pekerjaan Bebas / Jasa Keahlian / Kreator Konten' ?></span>
              <span class="block text-xs text-slate-500"><?= $lang === 'en' ? 'Doctor, lawyer, notary, consultant, architect, influencer (excluded from 0.5% under PP 20/2026 Art. 56(3)-(4) & 57(2)b).' : 'Dokter, advokat, notaris, akuntan, konsultan, arsitek, kreator konten (dikecualikan dari 0,5% sesuai PP 20/2026 Ps. 56(3)-(4) & 57(2)b).' ?></span>
            </span>
          </label>

          <!-- 1-Checkbox Optional Spouse / PT Perorangan Aggregation (Ps. 58 PP 20/2026) -->
          <div id="umkm-agg-wrap" class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 space-y-2.5">
            <label class="flex items-start gap-2.5 text-sm text-slate-700 cursor-pointer">
              <input id="umkm-has-agg" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
              <span>
                <span class="font-semibold text-slate-900"><?= $lang === 'en' ? 'Have spouse business or another PT Perorangan revenue?' : 'Ada omzet usaha pasangan atau PT Perorangan lain?' ?></span>
                <span class="block text-xs text-slate-500"><?= $lang === 'en' ? 'PP 20/2026 Art. 58 aggregates combined revenue toward the Rp4.8B threshold.' : 'Pasal 58 PP 20/2026 menggabungkan omzet tersebut dalam uji batas Rp4,8 Miliar.' ?></span>
              </span>
            </label>
            <div id="umkm-agg-input-wrap" class="hidden pl-6">
              <label for="umkm-combined-omzet" class="ttx-label"><?= $lang === 'en' ? 'Combined Other Revenue (IDR/yr)' : 'Total Omzet Tambahan Pasangan / PT Perorangan (Rp/thn)' ?></label>
              <input id="umkm-combined-omzet" name="combined_other_omzet" type="text" inputmode="numeric" data-idr-input value="0" class="ttx-input ttx-num">
            </div>
          </div>

          <label class="flex items-start gap-2.5 text-sm text-slate-700 cursor-pointer">
            <input id="umkm-opted-out" name="opted_out_to_general" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
            <span>
              <span class="font-semibold text-slate-900"><?= $lang === 'en' ? 'Previously notified DJP to opt into General Regime' : 'Sudah pernah memilih/lapor beralih ke Tarif Umum' ?></span>
              <span class="block text-xs text-slate-500"><?= $lang === 'en' ? 'Irreversible per PP 55/2022 jo. PP 20/2026 Art. 57(4).' : 'Tidak dapat kembali ke 0,5% (Ps. 57 ayat (4)).' ?></span>
            </span>
          </label>
        </div>

        <!-- OP-Specific Section: PTKP + NPPN 20 KLU -->
        <div id="umkm-op-section" class="pt-4 border-t border-slate-200 space-y-4">
          <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
            <?= $lang === 'en' ? 'Individual Taxpayer (OP) · PTKP & NPPN Settings' : 'Khusus Orang Pribadi (OP) · PTKP & Norma NPPN' ?>
          </h3>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="umkm-ptkp" class="ttx-label"><?= $lang === 'en' ? 'PTKP Status' : 'Status PTKP' ?></label>
              <select id="umkm-ptkp" name="ptkp_status" class="ttx-select">
                <?php foreach ($ptkpOpts as $opt): ?>
                <option value="<?= ttx_e($opt) ?>"><?= ttx_e($opt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="umkm-zone" class="ttx-label"><?= $lang === 'en' ? 'NPPN Regional Zone' : 'Zona Wilayah NPPN' ?></label>
              <select id="umkm-zone" name="region_zone" class="ttx-select">
                <option value="top10_capitals"><?= $lang === 'en' ? '10 Major Provincial Capitals (Jakarta, Surabaya, etc.)' : '10 Ibu Kota Provinsi (Jakarta, Bandung, Surabaya, dll.)' ?></option>
                <option value="other_capitals"><?= $lang === 'en' ? 'Other Provincial Capitals' : 'Ibu Kota Provinsi Lainnya' ?></option>
                <option value="other_regions"><?= $lang === 'en' ? 'Other Regions / Regencies' : 'Daerah Lainnya' ?></option>
              </select>
            </div>
          </div>

          <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
            <input id="umkm-wife-combined" name="wife_business_combined" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
            <span>
              <span class="font-semibold text-slate-900"><?= $lang === 'en' ? 'Spouse business/freelance income combined (K/I)' : 'Penghasilan usaha/pekerjaan bebas istri digabung (K/I)' ?></span>
              <span class="block text-slate-500 mt-0.5"><?= ttx_e(ttx_t('entity_wife_note', $lang)) ?></span>
            </span>
          </label>

          <div>
            <label for="umkm-klu" class="ttx-label"><?= $lang === 'en' ? 'NPPN Business Classification (20 Verified KLUs)' : 'Jenis Usaha / Kode KLU NPPN (20 KLU Populer)' ?></label>
            <select id="umkm-klu" name="klu_code" class="ttx-select">
              <?php foreach ($kluTable as $code => $info):
                $kName = $lang === 'en' ? (string) ($info['name_en'] ?? $info['name_id']) : (string) ($info['name_id'] ?? '');
                $rTop = (float) ($info['rates']['top10_capitals'] ?? 50);
              ?>
              <option value="<?= ttx_e((string) $code) ?>">
                <?= ttx_e((string) $code) ?> — <?= ttx_e($kName) ?> (<?= ttx_e(rtrim(rtrim(number_format($rTop, 1, '.', ''), '0'), '.')) ?>%)
              </option>
              <?php endforeach; ?>
            </select>
            <p id="umkm-klu-selected-preview" class="mt-1.5 text-xs font-medium text-slate-700 leading-snug"></p>
            <p class="mt-1.5 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-[11px] text-sky-900 leading-relaxed">
              <?= ttx_e(ttx_t('umkm_klu_note', $lang)) ?>
            </p>
          </div>

          <div>
            <label for="umkm-custom-nppn" class="ttx-label"><?= $lang === 'en' ? 'Custom Manual NPPN % (Optional Override)' : 'Persentase NPPN Manual (Opsional, 1–100%)' ?></label>
            <input id="umkm-custom-nppn" name="custom_nppn_pct" type="number" min="1" max="100" step="0.5" placeholder="<?= $lang === 'en' ? 'Leave blank to use selected KLU' : 'Kosongkan untuk memakai KLU terpilih' ?>" class="ttx-input ttx-num">
          </div>
        </div>

        <button type="submit" class="ttx-btn-primary w-full">
          <?= ttx_e(ttx_t('btn_calculate', $lang)) ?>
        </button>
      </form>

      <!-- Right: Deterministic Output Dashboard -->
      <div class="lg:col-span-7 space-y-5">
        <!-- Toolbar: Status + Print PDF + Copy Summary -->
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

        <!-- Results Mount Point (Rendered 100% from PHP Deterministic JSON) -->
        <div id="sim-umkm-results" class="space-y-5" aria-live="polite">
          <div class="ttx-card p-8 text-center text-sm text-slate-500">
            <?= ttx_e(ttx_t('status_calculating', $lang)) ?>
          </div>
        </div>

        <!-- Auto-Surfaced Citations Mount Point -->
        <div id="sim-cited-regs" class="ttx-card p-5 space-y-3 hidden"></div>
      </div>
    </div>
  </div>
</section>
