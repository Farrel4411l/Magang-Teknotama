<?php
/**
 * TeknoTaxAI — UU PDP Privacy Policy, Legal Disclaimer & Session Wipe (/privacy-disclaimer/ & /en/privacy-disclaimer/)
 *
 * @var array<string, mixed> $viewData
 */

declare(strict_types=1);

$lang = (string) ($viewData['lang'] ?? 'id');
$appConfig = $viewData['app_config'] ?? ttx_app_config();
$bundleVer = (string) ($appConfig['bundle_version'] ?? 'v2026.12');
$verifiedDate = (string) ($appConfig['last_verified_date'] ?? '2026-12-13');
?>

<section class="bg-white border-b border-slate-200 py-10 sm:py-12">
  <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
    <nav class="text-xs font-medium text-slate-500 mb-3" aria-label="Breadcrumb">
      <a href="<?= ttx_e(ttx_route_url('home', $lang)) ?>" class="hover:text-slate-900">TeknoTaxAI</a>
      <span class="mx-1.5">/</span>
      <span class="text-slate-900"><?= ttx_e(ttx_t('nav_privacy', $lang)) ?></span>
    </nav>
    <span class="ttx-badge-verified">UU No. 27/2022 (UU PDP) &middot; <?= ttx_e($bundleVer) ?></span>
    <h1 class="mt-3 text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900"><?= ttx_e(ttx_t('privacy_h1', $lang)) ?></h1>
    <p class="mt-3 text-base text-slate-600 leading-relaxed"><?= ttx_e(ttx_t('privacy_sub', $lang)) ?></p>
  </div>
</section>

<section class="py-10 sm:py-14">
  <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-6">
    <?php require TTX_ROOT . '/views/partials/validation_docs_spotlight.php'; ?>

    <!-- 1. Data Minimization -->
    <article class="ttx-card p-6 sm:p-8 space-y-3">
      <h2 class="text-xl font-bold text-slate-900">
        <?= $lang === 'en' ? '1. Zero Storage of Raw Financial & Personal Data (UU PDP Data Minimization)' : '1. Nol Penyimpanan Data Keuangan & Pribadi Mentah (Minimalisasi Data UU PDP)' ?>
      </h2>
      <p class="text-sm text-slate-600 leading-relaxed">
        <?= $lang === 'en'
          ? 'All TeknoTaxAI deterministic tax simulators process your revenue, profit, salary, and expense inputs ephemerally in server memory (PHP 8.3) solely to compute the JSON response returned to your browser. TeknoTaxAI NEVER writes your financial figures, NPWP, NIK, company name, or personal identity to any server database or log file.'
          : 'Seluruh simulator pajak deterministik TeknoTaxAI memproses input omzet, laba, gaji, dan biaya usaha secara efemeral di memori server (PHP 8.3) semata-mata untuk menghasilkan kalkulasi JSON ke browser Anda. TeknoTaxAI TIDAK PERNAH menyimpan angka keuangan, NPWP, NIK, nama perusahaan, maupun identitas pribadi Anda ke database atau file log server.' ?>
      </p>
      <p class="text-sm text-slate-600 leading-relaxed">
        <?= $lang === 'en'
          ? 'The only server-side records kept in teknotaxai/data/teknotaxai.sqlite3 are (a) HMAC-hashed IP rate-limit counters that auto-expire within 48 hours to protect hosting stability, and (b) anonymous daily aggregate counters (total simulations per module/language and average latency) containing zero user text or personal identifiers.'
          : 'Satu-satunya catatan server di teknotaxai/data/teknotaxai.sqlite3 hanyalah (a) penghitung rate-limit berbasis hash HMAC IP yang kedaluwarsa otomatis dalam 48 jam untuk menjaga kestabilan server, dan (b) penghitung telemetri agregat harian tanpa PII (jumlah simulasi per modul/bahasa dan rata-rata latensi) tanpa teks maupun identitas pengguna.' ?>
      </p>
    </article>

    <!-- 2. Server-Side PII Masking for AI Chat -->
    <article class="ttx-card p-6 sm:p-8 space-y-3">
      <h2 class="text-xl font-bold text-slate-900">
        <?= $lang === 'en' ? '2. Server-Side PII Masking & Anti-Tax-Evasion Policy' : '2. Sensor PII Server-Side & Kebijakan Anti-Penggelapan Pajak' ?>
      </h2>
      <p class="text-sm text-slate-600 leading-relaxed">
        <?= $lang === 'en'
          ? 'When the optional AI Tax Chat activates in Phase 3, every free-text user prompt passes through a deterministic server-side PII Masker (redacting NPWP, NIK, bank account numbers, email addresses, phone numbers, and specific company names) before leaving the server. Requests seeking illegal tax evasion (fictitious invoices, hidden cash revenue, artificial revenue splitting, or bribery) are strictly rejected.'
          : 'Saat fitur Chat AI opsional aktif pada Fase 3, seluruh teks bebas pengguna melewati middleware PII Masker di sisi server (menyensor otomatis NPWP, NIK, nomor rekening, email, nomor telepon, dan nama badan usaha spesifik) sebelum dikirim ke penyedia LLM. Permintaan terkait penggelapan pajak ilegal (faktur fiktif, menyembunyikan omzet tunai, pemecahan omzet semu, atau suap) ditolak secara tegas.' ?>
      </p>
    </article>

    <!-- 3. Educational Disclaimer & Scope Limitations -->
    <article class="ttx-card p-6 sm:p-8 space-y-3 border-amber-200 bg-amber-50/40">
      <h2 class="text-xl font-bold text-slate-900">
        <?= $lang === 'en' ? '3. Legal Disclaimer & Limitation of Liability' : '3. Disclaimer Hukum & Batasan Tanggung Jawab' ?>
      </h2>
      <ul class="list-disc pl-5 space-y-2 text-sm text-slate-700 leading-relaxed">
        <li><?= $lang === 'en' ? 'TeknoTaxAI is an educational legal tax planning simulator built by PT Teknotama Prakarsa Mulia and is NOT a licensed Tax Consultant (Konsultan Pajak Bersertifikat / BKP) or law firm.' : 'TeknoTaxAI adalah alat bantu simulasi dan edukasi perencanaan pajak legal yang dikembangkan PT Teknotama Prakarsa Mulia dan BUKAN merupakan Konsultan Pajak Bersertifikat (BKP) maupun kantor konsultan hukum.' ?></li>
        <li><?= $lang === 'en' ? 'All figures are indicative estimates based on Indonesian positive law verified as of ' . $verifiedDate . ' (Statutory Bundle ' . $bundleVer . '). Actual tax liabilities depend on supporting invoices, bookkeeping records, DJP rulings, and case-specific facts.' : 'Seluruh angka bersifat estimasi indikatif berbasis hukum positif Indonesia yang terverifikasi per ' . $verifiedDate . ' (Basis Hukum ' . $bundleVer . '). Kewajiban pajak aktual bergantung pada bukti transaksi, pembukuan, penegasan DJP, dan fakta spesifik masing-masing wajib pajak.' ?></li>
        <li><?= $lang === 'en' ? 'For cross-border tax treaties (P3B/Transfer Pricing), tax audits, objections, or formal tax filings (SPT), always obtain written validation from a licensed Indonesian Tax Consultant (IKPI / BKP).' : 'Untuk transaksi lintas negara (P3B/Transfer Pricing), pemeriksaan pajak, keberatan/banding, atau pelaporan SPT resmi, selalu lakukan validasi akhir bersama Konsultan Pajak Bersertifikat (BKP) berizin praktik.' ?></li>
      </ul>
    </article>

    <!-- 4. Interactive Browser Session Wipe Control -->
    <article class="ttx-card p-6 sm:p-8">
      <h2 class="text-xl font-bold text-slate-900">
        <?= $lang === 'en' ? '4. Instant Browser Session Data Control' : '4. Kontrol Penghapusan Data Sesi Browser' ?>
      </h2>
      <p class="mt-2 text-sm text-slate-600 leading-relaxed">
        <?= $lang === 'en'
          ? 'If you are using a shared computer, click the button below to immediately clear all temporary TeknoTaxAI session storage, local storage entries, and /teknotaxai/ cookies in your browser.'
          : 'Jika Anda mengakses TeknoTaxAI dari perangkat bersama, klik tombol di bawah untuk langsung membersihkan seluruh data sementara TeknoTaxAI di sessionStorage, localStorage terkait, dan cookie path /teknotaxai/ pada browser Anda.' ?>
      </p>
      <div class="mt-5 flex flex-wrap items-center gap-3">
        <button type="button"
                id="ttx-clear-session-btn"
                data-done-msg="<?= ttx_e(ttx_t('privacy_clear_done', $lang)) ?>"
                class="ttx-btn-primary">
          <?= ttx_e(ttx_t('privacy_clear_btn', $lang)) ?>
        </button>
        <p id="ttx-clear-session-status" class="text-xs font-semibold text-emerald-700 hidden" role="status" aria-live="polite"></p>
      </div>
    </article>
  </div>
</section>
