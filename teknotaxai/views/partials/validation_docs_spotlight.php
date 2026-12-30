<?php
/**
 * TeknoTaxAI — Highlighted Pre-Launch Research & Tax Verification PDFs Spotlight
 *
 * Dikontrol oleh config/app.php ('show_validation_docs' => true).
 * Ditampilkan secara menonjol di Beranda (/ & /en/) dan Privasi & Legal (/privacy-disclaimer/ & /en/privacy-disclaimer/)
 * agar Mentor Magang & Verifikator Pajak (BKP) langsung menemukan kedua dokumen tanpa mencari.
 *
 * @var string $lang
 * @var array<string, mixed> $appConfig
 */

declare(strict_types=1);

if (empty($appConfig['show_validation_docs'])) {
    return;
}

$basePath = rtrim((string) ($appConfig['base_path'] ?? '/teknotaxai'), '/');
$valDocs = $appConfig['validation_docs'] ?? [];
$pdfArchHref = $basePath . (string) ($valDocs['pdf_arch'] ?? '/assets/docs/TeknoTaxAI-PDF1-Verifikasi-Arsitektur-MVP-vs-Penelitian.pdf');
$pdfTaxHref = $basePath . (string) ($valDocs['pdf_tax'] ?? '/assets/docs/TeknoTaxAI-PDF2-Dossier-Validasi-Pajak-BKP-Coretax.pdf');
$bundleVerSpot = (string) ($appConfig['bundle_version'] ?? 'v2026.12');
?>
<div id="dokumen-verifikasi" class="no-print rounded-2xl border-2 border-emerald-500 bg-gradient-to-br from-emerald-50 via-white to-amber-50/70 p-5 sm:p-7 shadow-md">
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-emerald-200/80">
    <div>
      <div class="flex flex-wrap items-center gap-2">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-3 py-1 text-xs font-extrabold uppercase tracking-wide text-white shadow-sm">
          <span class="h-2 w-2 rounded-full bg-amber-300"></span>
          <?= $lang === 'en' ? 'Highlighted for Verifiers & Mentor' : 'Akses Cepat Mentor & Verifikator Pajak' ?>
        </span>
        <span class="ttx-badge-warn">
          <?= $lang === 'en' ? 'Pre-Commercial Validation Mode (noindex)' : 'Mode Riset & Validasi Pra-Komersial (noindex)' ?>
        </span>
      </div>
      <h2 class="mt-2.5 text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900">
        <?= $lang === 'en'
          ? 'Official Pre-Launch Verification & Tax Audit Dossiers (PDF)'
          : 'Pusat Dokumen Verifikasi Arsitektur & Validasi Substansi Pajak (PDF)' ?>
      </h2>
      <p class="mt-1 text-xs sm:text-sm text-slate-700 leading-relaxed max-w-3xl">
        <?= $lang === 'en'
          ? 'Prepared specifically for internship mentor review and Certified Tax Consultant (BKP — SIKoP Kemenkeu) audit prior to commercial release (' . ttx_e($bundleVerSpot) . '). Click below to open or download directly.'
          : 'Disiapkan khusus untuk pemeriksaan Mentor Magang dan audit Konsultan Pajak Bersertifikat (BKP — SIKoP Kemenkeu) sebelum peluncuran komersial (' . ttx_e($bundleVerSpot) . '). Klik tombol di bawah untuk langsung membuka atau mengunduh PDF.' ?>
      </p>
    </div>
  </div>

  <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
    <!-- PDF 1: Architecture MVP vs Research -->
    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm flex flex-col justify-between gap-4">
      <div>
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="inline-flex items-center rounded-md bg-slate-900 px-2.5 py-1 text-[11px] font-extrabold text-emerald-400">
            <?= $lang === 'en' ? 'PDF 1 · FOR MENTOR & TECH REVIEW' : 'PDF 1 · VERIFIKASI MENTOR & RISET' ?>
          </span>
          <span class="text-xs font-mono font-semibold text-slate-500">A4 &middot; 3 <?= $lang === 'en' ? 'Pages' : 'Halaman' ?></span>
        </div>
        <h3 class="mt-3 text-base font-extrabold text-slate-900">
          <?= $lang === 'en'
            ? 'MVP Production Architecture vs. Scientific Research Specification'
            : 'Verifikasi Arsitektur MVP Produksi vs Desain Eksperimen Penelitian' ?>
        </h3>
        <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">
          <?= $lang === 'en'
            ? 'Explains the 4-pillar deterministic PHP MVP, 5/day chat quota & anti-bot protections, UU PDP 0% chat storage, automated QA proof, and strict architectural separation from the SINTA 1/2 research prototype.'
            : 'Memuat 4 pilar mesin deterministik MVP, pembatas kuota 5 chat/hari & anti-bot, privasi UU PDP 0% simpan chat, bukti lulus uji otomatis, tabel pemisahan tegas MVP vs penelitian SINTA 1/2, serta lembar tanda tangan Mentor.' ?>
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
        <a href="<?= ttx_e($pdfArchHref) ?>"
           target="_blank"
           rel="noopener"
           class="ttx-btn-primary flex-1 py-2 px-3 text-xs">
          <?= $lang === 'en' ? 'Open PDF 1' : 'Buka PDF 1 (Arsitektur)' ?> &nearr;
        </a>
        <a href="<?= ttx_e($pdfArchHref) ?>"
           download="TeknoTaxAI-PDF1-Verifikasi-Arsitektur-MVP-vs-Penelitian.pdf"
           class="ttx-btn-secondary py-2 px-3 text-xs">
          <?= $lang === 'en' ? 'Download' : 'Unduh' ?>
        </a>
      </div>
    </article>

    <!-- PDF 2: Tax Substance & BKP Sign-Off Dossier -->
    <article class="rounded-xl border border-emerald-300 bg-white p-5 shadow-sm flex flex-col justify-between gap-4">
      <div>
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="inline-flex items-center rounded-md bg-emerald-700 px-2.5 py-1 text-[11px] font-extrabold text-white">
            <?= $lang === 'en' ? 'PDF 2 · TAX & CORETAX ERA AUDIT' : 'PDF 2 · VALIDASI PAJAK & BKP SIGN-OFF' ?>
          </span>
          <span class="text-xs font-mono font-semibold text-slate-500">A4 &middot; 12 <?= $lang === 'en' ? 'Pages' : 'Halaman' ?></span>
        </div>
        <h3 class="mt-3 text-base font-extrabold text-slate-900">
          <?= $lang === 'en'
            ? 'Tax Substance Validation Dossier, Coretax Compliance & BKP Sign-Off'
            : 'Dossier Uji Validasi Substansi Pajak, Kepatuhan Era Coretax & Lembar BKP' ?>
        </h3>
        <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">
          <?= $lang === 'en'
            ? 'Covers Non-PJAP status (PER-5/PJ/2025), PMK 175/2022 SIKoP boundaries, UU PDP jo. PP 33/2026, 20 active + 2 revoked statutes, 12 PTKP codes, 20 PER-17/PJ/2015 KLUs, 37 live-verified Golden Test Vectors, 18 fiscal items, and BKP Sign-Off sheet.'
            : 'Memuat analisis hukum Non-PJAP (PER-5/PJ/2025), batas PMK 175/2022 SIKoP, UU PDP jo. PP 33/2026, ceklis 20 regulasi aktif + 2 dicabut, 12 PTKP, 20 KLU PER-17/PJ/2015, 37 kasus hitung emas terverifikasi, 18 pos fiskal, & Berita Acara Pengesahan BKP.' ?>
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
        <a href="<?= ttx_e($pdfTaxHref) ?>"
           target="_blank"
           rel="noopener"
           class="ttx-btn-emerald flex-1 py-2 px-3 text-xs">
          <?= $lang === 'en' ? 'Open PDF 2 (Tax Dossier)' : 'Buka PDF 2 (Validasi Pajak)' ?> &nearr;
        </a>
        <a href="<?= ttx_e($pdfTaxHref) ?>"
           download="TeknoTaxAI-PDF2-Dossier-Validasi-Pajak-BKP-Coretax.pdf"
           class="ttx-btn-secondary py-2 px-3 text-xs">
          <?= $lang === 'en' ? 'Download' : 'Unduh' ?>
        </a>
      </div>
    </article>
  </div>
</div>
