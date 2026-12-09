<?php
/**
 * Trust Page: About TeknoTools (Bilingual, PHP 8.3-strict)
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
        <span class="font-bold text-brand-600 dark:text-brand-400"><?php echo tkt_e($t['footer_about']); ?></span>
    </nav>

    <article class="tkt-card p-6 sm:p-10 space-y-6 text-sm sm:text-base text-slate-700 dark:text-slate-300 leading-relaxed">
        <header class="space-y-3 border-b border-slate-200 dark:border-slate-800 pb-6">
            <span class="tkt-badge-privacy">
                <?php echo tkt_icon('shield-check', 'w-4 h-4'); ?>
                <span><?php echo tkt_e(TKT_ORG_NAME); ?></span>
            </span>
            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($isId ? 'Tentang TeknoTools' : 'About TeknoTools'); ?>
            </h1>
        </header>

        <?php if ($isId): ?>
        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">Misi Kami: Utilitas Web Cepat Tanpa Mengorbankan Privasi</h2>
            <p>
                <strong>TeknoTools</strong> (<code class="font-mono text-xs">https://teknotama.com/teknotools/</code>) adalah layanan utilitas web publik yang dikembangkan dan dikelola oleh <strong>PT Teknotama Prakarsa Mulia</strong>, perusahaan teknologi dan infrastruktur IT di Jakarta Selatan, Indonesia.
            </p>
            <p>
                Kami membangun TeknoTools karena banyak layanan konverter maupun utilitas online mewajibkan pengguna mengunggah file sensitif (PDF kontrak, pas foto, invoice, payload API) ke server pihak ketiga serta membatasi pemakaian gratis harian. Di TeknoTools, hampir seluruh alat—mulai dari kompresi gambar, gabung/pisah PDF, generator QR Code, formatter JSON, pembuat password, hingga pembuat invoice PDF—berjalan <strong>100% langsung di memori browser Anda</strong>.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">Prinsip Kualitas &amp; Transparansi</h2>
            <ul class="list-disc pl-5 space-y-2">
                <li><strong>Tanpa Upload Server (Client-Side First):</strong> Berkas gambar, PDF, dan data bisnis Anda tidak pernah dikirim ke server penyimpanan kami.</li>
                <li><strong>Tanpa Kuota Harian &amp; Tanpa Watermark:</strong> Seluruh utilitas dapat dipakai berulang kali secara gratis tanpa perlu registrasi akun.</li>
                <li><strong>Transparansi Alat Live API:</strong> Untuk utilitas yang secara teknis memang membutuhkan kueri jarak jauh (seperti <em>Cek DNS &amp; SSL</em> dan <em>AI PR &amp; KOL Strategist</em>), kami memberi tanda jelas <em>Live API</em> beserta penjelasan terbuka mengenai data yang diproses tanpa penyimpanan riwayat pengguna.</li>
                <li><strong>Dikembangkan Berkelanjutan:</strong> Pengguna dapat mengusulkan dan memberi suara pada tool baru melalui halaman <a href="<?php echo tkt_e(tkt_url($lang, 'request-tool')); ?>" class="text-brand-600 dark:text-brand-400 font-bold hover:underline"><?php echo tkt_e($t['nav_requests']); ?></a>.</li>
            </ul>
        </section>
        <?php else: ?>
        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">Our Mission: Fast Everyday Tools Without Sacrificing Privacy</h2>
            <p>
                <strong>TeknoTools</strong> (<code class="font-mono text-xs">https://teknotama.com/teknotools/</code>) is a public web utilities platform built and maintained by <strong>PT Teknotama Prakarsa Mulia</strong>, an IT infrastructure and engineering firm based in South Jakarta, Indonesia.
            </p>
            <p>
                Many free online converters require uploading private PDFs, photos, invoices, or API snippets to remote servers while imposing strict daily file limits. TeknoTools takes a privacy-first approach: almost every utility runs <strong>100% locally inside your browser memory</strong> using modern Web APIs so your files never leave your device.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">Engineering Standards &amp; Transparency</h2>
            <ul class="list-disc pl-5 space-y-2">
                <li><strong>Zero-Upload Client Processing:</strong> Images, PDFs, passwords, JSON payloads, and invoices stay exclusively on your own machine.</li>
                <li><strong>No Daily Quotas or Watermarks:</strong> Tools remain free to run repeatedly without signup walls.</li>
                <li><strong>Clear Live API Disclosure:</strong> Utilities that inherently require remote lookups or AI synthesis (such as <em>DNS &amp; SSL Checker</em> and <em>AI PR &amp; KOL Strategist</em>) are clearly badged as <em>Live API</em> with explicit data-flow disclosures and zero user search logging.</li>
                <li><strong>Community Driven Roadmap:</strong> Anyone can suggest or upvote upcoming utilities via <a href="<?php echo tkt_e(tkt_url($lang, 'request-tool')); ?>" class="text-brand-600 dark:text-brand-400 font-bold hover:underline"><?php echo tkt_e($t['nav_requests']); ?></a>.</li>
            </ul>
        </section>
        <?php endif; ?>

        <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-wrap gap-3">
            <a href="<?php echo tkt_e(tkt_url($lang)); ?>" class="tkt-btn-primary">
                <span><?php echo tkt_e($t['nav_home']); ?></span>
            </a>
            <a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'contact'))); ?>" class="tkt-btn-secondary">
                <span><?php echo tkt_e($t['footer_contact']); ?></span>
            </a>
        </div>
    </article>
</div>
