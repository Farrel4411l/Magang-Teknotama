<?php
/**
 * TeknoTaxAI — Fintech-Grade Landing Page (/ & /en/)
 *
 * @var array<string, mixed> $viewData
 */

declare(strict_types=1);

$lang = (string) ($viewData['lang'] ?? 'id');
$appConfig = $viewData['app_config'] ?? ttx_app_config();
$bundleVer = (string) ($appConfig['bundle_version'] ?? 'v2026.12');
$activeRegsCount = count($viewData['active_regulations'] ?? []);
?>

<!-- Hero Section -->
<section class="relative overflow-hidden bg-navy-950 text-white border-b border-slate-800">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-14 sm:py-20 lg:py-24">
    <div class="max-w-3xl">
      <div class="inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-950/60 px-3.5 py-1 text-xs font-semibold text-emerald-300">
        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
        <?= ttx_e(ttx_t('home_eyebrow', $lang)) ?>
      </div>

      <h1 class="mt-5 text-3xl sm:text-5xl font-extrabold tracking-tight text-white leading-[1.12]">
        <?= ttx_e(ttx_t('home_h1', $lang)) ?>
      </h1>

      <p class="mt-5 text-base sm:text-lg text-slate-300 leading-relaxed max-w-2xl">
        <?= ttx_e(ttx_t('home_subtitle', $lang)) ?>
      </p>

      <div class="mt-8 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3">
        <a href="<?= ttx_e(ttx_route_url('planner', $lang)) ?>"
           class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-500 px-5 py-3 text-sm font-bold text-slate-950 shadow-sm hover:bg-emerald-400 transition">
          <?= $lang === 'en' ? 'Open 3-Panel AI Tax Planner' : 'Buka Planner Pajak AI (3-Panel)' ?> &rarr;
        </a>
        <a href="<?= ttx_e(ttx_route_url('simulators', $lang)) ?>"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-700 bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800 transition">
          <?= ttx_e(ttx_t('nav_sim_hub', $lang)) ?>
        </a>
        <a href="<?= ttx_e(ttx_route_url('regulations', $lang)) ?>"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-600 bg-slate-900/60 px-4 py-3 text-sm font-semibold text-slate-100 hover:bg-slate-800 hover:border-slate-500 hover:text-white transition">
          <?= ttx_e(ttx_t('home_cta_regulations', $lang)) ?> (<?= (int) $activeRegsCount ?>)
        </a>
      </div>

      <!-- Trust Metrics Strip -->
      <div class="mt-10 pt-8 border-t border-slate-800/90 grid grid-cols-2 sm:grid-cols-4 gap-5 text-xs">
        <div>
          <span class="block text-xl font-extrabold text-white ttx-num">100%</span>
          <span class="text-slate-400"><?= $lang === 'en' ? 'Deterministic PHP math' : 'Kalkulasi PHP deterministik' ?></span>
        </div>
        <div>
          <span class="block text-xl font-extrabold text-emerald-400 ttx-num"><?= (int) $activeRegsCount ?></span>
          <span class="text-slate-400"><?= $lang === 'en' ? 'Active JDIH BPK statutes' : 'Regulasi aktif JDIH BPK' ?></span>
        </div>
        <div>
          <span class="block text-xl font-extrabold text-white ttx-num">20 KLU</span>
          <span class="text-slate-400"><?= $lang === 'en' ? 'Verified PER-17/PJ/2015' : 'Terverifikasi PER-17/PJ/2015' ?></span>
        </div>
        <div>
          <span class="block text-xl font-extrabold text-emerald-400 ttx-num">0%</span>
          <span class="text-slate-400"><?= $lang === 'en' ? 'Raw user data stored' : 'Data keuangan disimpan' ?></span>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if (!empty($appConfig['show_validation_docs'])): ?>
<section class="py-8 sm:py-10 bg-slate-100/80 border-b border-slate-200">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <?php require TTX_ROOT . '/views/partials/validation_docs_spotlight.php'; ?>
  </div>
</section>
<?php endif; ?>

<!-- 3 Core Architecture Pillars -->
<section class="py-12 sm:py-16 bg-white border-b border-slate-200">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div class="ttx-card p-6">
        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-slate-900 text-emerald-400 font-bold text-sm">01</span>
        <h2 class="mt-4 text-lg font-bold text-slate-900"><?= ttx_e(ttx_t('home_pillar_1_title', $lang)) ?></h2>
        <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= ttx_e(ttx_t('home_pillar_1_desc', $lang)) ?></p>
      </div>
      <div class="ttx-card p-6">
        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-slate-900 text-emerald-400 font-bold text-sm">02</span>
        <h2 class="mt-4 text-lg font-bold text-slate-900"><?= ttx_e(ttx_t('home_pillar_2_title', $lang)) ?></h2>
        <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= ttx_e(ttx_t('home_pillar_2_desc', $lang)) ?></p>
      </div>
      <div class="ttx-card p-6">
        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-slate-900 text-emerald-400 font-bold text-sm">03</span>
        <h2 class="mt-4 text-lg font-bold text-slate-900"><?= ttx_e(ttx_t('home_pillar_3_title', $lang)) ?></h2>
        <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= ttx_e(ttx_t('home_pillar_3_desc', $lang)) ?></p>
      </div>
    </div>
  </div>
</section>

<!-- 3 Free Deterministic Simulators Showcase -->
<section class="py-14 sm:py-18">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
      <div class="max-w-2xl">
        <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900"><?= ttx_e(ttx_t('home_sim_section_title', $lang)) ?></h2>
        <p class="mt-2 text-sm sm:text-base text-slate-600"><?= ttx_e(ttx_t('home_sim_section_sub', $lang, ['version' => $bundleVer])) ?></p>
      </div>
      <a href="<?= ttx_e(ttx_route_url('simulators', $lang)) ?>" class="text-sm font-bold text-emerald-700 hover:text-emerald-800 shrink-0">
        <?= ttx_e(ttx_t('nav_sim_hub', $lang)) ?> &rarr;
      </a>
    </div>

    <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
      <article class="ttx-card p-6 flex flex-col justify-between hover:border-slate-300 transition">
        <div>
          <div class="flex items-center justify-between gap-2">
            <span class="ttx-badge-verified"><?= $lang === 'en' ? 'PP 20/2026 Ready' : 'Siap PP 20/2026' ?></span>
            <span class="text-xs font-mono text-slate-400"><?= $lang === 'en' ? 'Modules 1 &amp; 2' : 'Modul 1 &amp; 2' ?></span>
          </div>
          <h3 class="mt-4 text-lg font-bold text-slate-900"><?= ttx_e(ttx_t('sim_card_umkm_title', $lang)) ?></h3>
          <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= ttx_e(ttx_t('sim_card_umkm_desc', $lang)) ?></p>
        </div>
        <div class="mt-6 pt-4 border-t border-slate-100">
          <a href="<?= ttx_e(ttx_route_url('sim_umkm', $lang)) ?>" class="ttx-btn-primary w-full">
            <?= ttx_e(ttx_t('sim_open_tool', $lang)) ?> &rarr;
          </a>
        </div>
      </article>

      <article class="ttx-card p-6 flex flex-col justify-between hover:border-slate-300 transition">
        <div>
          <div class="flex items-center justify-between gap-2">
            <span class="ttx-badge-verified"><?= $lang === 'en' ? 'Constrained Optimizer' : 'Optimizer Gaji vs Dividen' ?></span>
            <span class="text-xs font-mono text-slate-400"><?= $lang === 'en' ? 'Modules 3–5' : 'Modul 3–5' ?></span>
          </div>
          <h3 class="mt-4 text-lg font-bold text-slate-900"><?= ttx_e(ttx_t('sim_card_entity_title', $lang)) ?></h3>
          <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= ttx_e(ttx_t('sim_card_entity_desc', $lang)) ?></p>
        </div>
        <div class="mt-6 pt-4 border-t border-slate-100">
          <a href="<?= ttx_e(ttx_route_url('sim_entity', $lang)) ?>" class="ttx-btn-primary w-full">
            <?= ttx_e(ttx_t('sim_open_tool', $lang)) ?> &rarr;
          </a>
        </div>
      </article>

      <article class="ttx-card p-6 flex flex-col justify-between hover:border-slate-300 transition">
        <div>
          <div class="flex items-center justify-between gap-2">
            <span class="ttx-badge-verified">PMK 164/2023 &amp; 131/2024</span>
            <span class="text-xs font-mono text-slate-400"><?= $lang === 'en' ? 'Module 6' : 'Modul 6' ?></span>
          </div>
          <h3 class="mt-4 text-lg font-bold text-slate-900"><?= ttx_e(ttx_t('sim_card_deductible_title', $lang)) ?></h3>
          <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= ttx_e(ttx_t('sim_card_deductible_desc', $lang)) ?></p>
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

<!-- 2026 Positive Law Highlights -->
<section class="py-12 sm:py-16 bg-slate-900 text-white">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl">
      <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight"><?= ttx_e(ttx_t('home_pp20_title', $lang)) ?></h2>
      <p class="mt-2 text-sm sm:text-base text-slate-300"><?= ttx_e(ttx_t('home_pp20_sub', $lang)) ?></p>
    </div>

    <div class="mt-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 text-sm">
      <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-5">
        <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">PP 20/2026 &middot; <?= $lang === 'en' ? 'Art. 57 &amp; 59' : 'Ps. 57 &amp; 59' ?></span>
        <h3 class="mt-2 font-bold text-white"><?= $lang === 'en' ? 'Unlimited 0.5% for OP & PT Perorangan' : '0,5% Tanpa Batas Waktu (OP & PT Perorangan)' ?></h3>
        <p class="mt-2 text-xs text-slate-400 leading-relaxed">
          <?= $lang === 'en'
            ? 'Effective 22 Apr 2026, Art. 59 time limits are repealed for Individuals & Single-Member PTs (<= Rp4.8B), while new CVs & Standard PTs are excluded.'
            : 'Mulai 22 April 2026, batas waktu Pasal 59 dicabut bagi OP & PT Perorangan (<= Rp4,8M), sedangkan CV & PT Biasa baru langsung masuk tarif umum.' ?>
        </p>
      </div>
      <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-5">
        <span class="text-xs font-bold uppercase tracking-wider text-amber-400">PP 20/2026 &middot; <?= $lang === 'en' ? 'Art. 58' : 'Ps. 58' ?></span>
        <h3 class="mt-2 font-bold text-white"><?= $lang === 'en' ? 'Anti-Splitting Revenue Aggregation' : 'Agregasi Omzet Pasangan & PT Perorangan' ?></h3>
        <p class="mt-2 text-xs text-slate-400 leading-relaxed">
          <?= $lang === 'en'
            ? 'Revenue of an individual, their spouse (unseparated), and any PT Perorangan they establish is aggregated toward the Rp4.8B threshold.'
            : 'Omzet Orang Pribadi, pasangan (tidak pisah harta/MT), serta PT Perorangan yang didirikan digabung dalam uji batas Rp4,8 Miliar.' ?>
        </p>
      </div>
      <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-5">
        <span class="text-xs font-bold uppercase tracking-wider text-sky-400">PMK 164/2023 &middot; <?= $lang === 'en' ? 'Art. 17' : 'Ps. 17' ?></span>
        <h3 class="mt-2 font-bold text-white"><?= $lang === 'en' ? 'PKP Deadline: End of Fiscal Year' : 'Batas PKP: Akhir Tahun Buku' ?></h3>
        <p class="mt-2 text-xs text-slate-400 leading-relaxed">
          <?= $lang === 'en'
            ? 'Replaces revoked PMK 197/2013 ("end of next month"). Register as PKP by fiscal year-end and collect VAT starting next fiscal year.'
            : 'Menggantikan aturan lama PMK 197/2013 ("akhir bulan berikutnya"). Lapor PKP paling lambat akhir tahun buku dan pungut PPN awal tahun buku berikutnya.' ?>
        </p>
      </div>
      <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-5">
        <span class="text-xs font-bold uppercase tracking-wider text-rose-400">PMK 131/2024 &amp; PP 20/2026</span>
        <h3 class="mt-2 font-bold text-white"><?= $lang === 'en' ? '11% Effective VAT & Art. 20A' : 'PPN Efektif 11% & Larangan Biaya Suap' ?></h3>
        <p class="mt-2 text-xs text-slate-400 leading-relaxed">
          <?= $lang === 'en'
            ? 'Non-luxury goods use 12% × (11/12) alternate tax base = 11% effective VAT; luxury goods stay 12%. Bribes/kickbacks are explicitly non-deductible (Art. 20A).'
            : 'Barang/jasa non-mewah memakai 12% × DPP Nilai Lain 11/12 = 11% efektif; barang mewah 12%. Biaya suap/gratifikasi tegas non-deductible (Ps. 20A).' ?>
        </p>
      </div>
    </div>
  </div>
</section>

<!-- FAQ Section (Aligned 1:1 with JSON-LD FAQPage) -->
<section class="py-12 sm:py-16">
  <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
    <h2 class="text-2xl font-extrabold text-slate-900"><?= $lang === 'en' ? 'Frequently Asked Questions' : 'Pertanyaan yang Sering Diajukan' ?></h2>
    <div class="mt-6 space-y-4">
      <?php
      $faqs = $lang === 'en' ? [
          [
              'q' => 'Are newly incorporated CVs and Standard PTs still eligible for the 0.5% MSME Final Tax in 2026?',
              'a' => 'Under PP No. 20/2026 (effective 22 April 2026), newly registered CVs, Firmas, Standard PTs, and BUMDes are excluded from the 0.5% MSME Final Tax and use the general Article 17 / Article 31E corporate income tax regime. Only Individuals (OP), Single-Member PTs (PT Perorangan), and Cooperatives (max 4 years) qualify, while pre-22 April 2026 entities keep their remaining PP 55/2022 transition period.',
          ],
          [
              'q' => 'Does TeknoTaxAI store my company revenue or tax simulation figures?',
              'a' => 'No. TeknoTaxAI runs ephemeral server-side deterministic calculations and stores zero user financial figures, company names, or chat prompts on the server, in compliance with Indonesia\'s UU PDP No. 27/2022.',
          ],
          [
              'q' => 'When must a business register as a Taxable Entrepreneur (PKP) once annual revenue exceeds Rp4.8 billion?',
              'a' => 'Under PMK 164/2023 Article 17 jo. PMK 81/2024 Article 60, a taxpayer whose gross revenue exceeds Rp4.8 billion must apply for PKP registration no later than the end of that fiscal year, and starts collecting VAT from the first tax period of the following fiscal year unless opting in earlier.',
          ],
      ] : [
          [
              'q' => 'Apakah CV dan PT Biasa baru masih boleh memakai PPh Final UMKM 0,5% pada tahun 2026?',
              'a' => 'Berdasarkan PP Nomor 20 Tahun 2026 (berlaku 22 April 2026), CV, Firma, PT Biasa, dan BUMDes yang baru terdaftar mulai 22 April 2026 tidak lagi termasuk subjek PPh Final 0,5% dan langsung menggunakan tarif umum Pasal 17 / fasilitas Pasal 31E. Hanya Orang Pribadi (OP), PT Perorangan (tanpa batas waktu), dan Koperasi (maks 4 tahun) yang berhak, sementara CV/PT terdaftar sebelum 22 April 2026 melanjutkan sisa jangka waktu peralihan PP 55/2022.',
          ],
          [
              'q' => 'Apakah TeknoTaxAI menyimpan data omzet atau keuangan perusahaan saya di server?',
              'a' => 'Tidak. Seluruh simulasi TeknoTaxAI bersifat efemeral tanpa menyimpan angka keuangan mentah, NPWP, nama perusahaan, maupun teks chat di server sesuai prinsip minimalisasi data UU PDP No. 27/2022.',
          ],
          [
              'q' => 'Kapan batas waktu wajib daftar PKP jika omzet melewati Rp4,8 Miliar?',
              'a' => 'Sesuai PMK 164 Tahun 2023 Pasal 17 jo. PMK 81 Tahun 2024 Pasal 60, wajib pajak yang omzetnya melampaui Rp4,8 Miliar wajib melaporkan usaha untuk dikukuhkan sebagai PKP paling lambat akhir tahun buku yang bersangkutan, dan mulai memungut PPN sejak masa pajak pertama tahun buku berikutnya.',
          ],
      ];
      foreach ($faqs as $faq): ?>
      <details class="ttx-card p-5 group">
        <summary class="cursor-pointer list-none flex items-center justify-between gap-4 font-bold text-slate-900 text-sm sm:text-base">
          <span><?= ttx_e($faq['q']) ?></span>
          <span class="text-slate-400 group-open:rotate-180 transition-transform">&darr;</span>
        </summary>
        <p class="mt-3 text-sm text-slate-600 leading-relaxed"><?= ttx_e($faq['a']) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
