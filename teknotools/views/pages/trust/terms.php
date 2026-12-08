<?php
/**
 * Trust Page: Terms of Service (Bilingual, PHP 8.3-strict)
 */
declare(strict_types=1);

$t = $tktI18n[$lang];
$isId = ($lang === 'id');
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-8">
    <nav aria-label="Breadcrumb" class="text-xs text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-1.5">
        <a href="/" class="hover:text-brand-600"><?php echo tkt_e($t['breadcrumb_home']); ?></a>
        <span>/</span>
        <a href="<?php echo tkt_e(tkt_url($lang)); ?>" class="hover:text-brand-600"><?php echo tkt_e($t['breadcrumb_hub']); ?></a>
        <span>/</span>
        <span class="font-bold text-brand-600 dark:text-brand-400"><?php echo tkt_e($t['footer_terms']); ?></span>
    </nav>

    <article class="tkt-card p-6 sm:p-10 space-y-6 text-sm sm:text-base text-slate-700 dark:text-slate-300 leading-relaxed">
        <header class="space-y-2 border-b border-slate-200 dark:border-slate-800 pb-6">
            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($isId ? 'Syarat &amp; Ketentuan Layanan' : 'Terms of Service'); ?>
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                <?php echo tkt_e($isId ? 'Berlaku sejak 8 Desember 2026 • PT Teknotama Prakarsa Mulia' : 'Effective December 8, 2026 • PT Teknotama Prakarsa Mulia'); ?>
            </p>
        </header>

        <?php if ($isId): ?>
        <section class="space-y-2">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">1. Penggunaan Wajar</h2>
            <p>Seluruh utilitas di TeknoTools disediakan gratis untuk keperluan pribadi, pendidikan, dan bisnis yang sah. Anda setuju untuk tidak melakukan scraping otomatis agresif, penyalahgunaan endpoint API DNS/SSL, spam pada papan usulan tool, maupun upaya melewati batas rate limit server.</p>
        </section>
        <section class="space-y-2">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">2. Hak Kekayaan Intelektual</h2>
            <p>Antarmuka, kode sumber, teks editorial, desain merek TeknoTools, dan identitas perusahaan merupakan hak cipta PT Teknotama Prakarsa Mulia. Dokumen atau file yang Anda olah di browser tetap sepenuhnya menjadi milik Anda.</p>
        </section>
        <section class="space-y-2">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">3. Batasan Tanggung Jawab (Disclaimer)</h2>
            <p>Layanan gratis ini disediakan "sebagaimana adanya" (<em>as is</em>). Pengguna disarankan selalu menyimpan salinan cadangan berkas asli sebelum memproses dokumen penting serta memverifikasi ulang perhitungan faktur atau diagnosa DNS sebelum pengambilan keputusan produksi.</p>
        </section>
        <?php else: ?>
        <section class="space-y-2">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">1. Acceptable Fair Use</h2>
            <p>TeknoTools utilities are offered free of charge for lawful personal, academic, and commercial use. Automated scraping, abusing the DNS/SSL lookup endpoint, spamming the request board, or attempting to bypass rate limits is strictly prohibited.</p>
        </section>
        <section class="space-y-2">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">2. Intellectual Property</h2>
            <p>The TeknoTools interface, source code, editorial guides, and branding belong to PT Teknotama Prakarsa Mulia. You retain full ownership of all files, documents, and invoices you create or transform locally in your browser.</p>
        </section>
        <section class="space-y-2">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">3. Service Disclaimer</h2>
            <p>These free tools are provided on an "as-is" and "as-available" basis without warranties of uninterrupted availability. Always keep backups of critical original files and double-check generated invoice calculations or DNS records prior to production changes.</p>
        </section>
        <?php endif; ?>
    </article>
</div>
