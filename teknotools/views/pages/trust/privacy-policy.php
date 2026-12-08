<?php
/**
 * Trust Page: Privacy Policy & AdSense Cookie Disclosure (Bilingual, PHP 8.3-strict)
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
        <span class="font-bold text-brand-600 dark:text-brand-400"><?php echo tkt_e($t['footer_privacy']); ?></span>
    </nav>

    <article class="tkt-card p-6 sm:p-10 space-y-6 text-sm sm:text-base text-slate-700 dark:text-slate-300 leading-relaxed">
        <header class="space-y-2 border-b border-slate-200 dark:border-slate-800 pb-6">
            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($isId ? 'Kebijakan Privasi &amp; Cookie' : 'Privacy Policy &amp; Cookie Notice'); ?>
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                <?php echo tkt_e($isId ? 'Pembaruan terakhir: 8 Desember 2026 • Pengelola: PT Teknotama Prakarsa Mulia' : 'Last updated: December 8, 2026 • Controller: PT Teknotama Prakarsa Mulia'); ?>
            </p>
        </header>

        <?php if ($isId): ?>
        <section class="space-y-2.5">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">1. Identitas Pengelola Data</h2>
            <p>
                TeknoTools (<code class="font-mono text-xs">https://teknotama.com/teknotools/</code>) dikelola oleh <strong>PT Teknotama Prakarsa Mulia</strong>, Infiniti Office Belleza BSA Lantai 1 Unit 106, Jakarta Selatan 12210. Pertanyaan terkait privasi dapat dikirim ke <a href="mailto:<?php echo tkt_e(TKT_CONTACT_EMAIL); ?>" class="text-brand-600 dark:text-brand-400 font-bold hover:underline"><?php echo tkt_e(TKT_CONTACT_EMAIL); ?></a>.
            </p>
        </section>

        <section class="space-y-2.5">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">2. Pemrosesan File Lokal &amp; Penyimpanan Browser (localStorage)</h2>
            <p>
                TeknoTools dapat digunakan tanpa akun atau login. Seluruh file gambar, PDF, kode JSON, kata sandi, hash, dan draf invoice diproses <strong>secara lokal di browser Anda</strong> dan tidak pernah dikirim ke server kami.
            </p>
            <p>
                Kami memanfaatkan penyimpanan lokal browser (<code class="font-mono text-xs">localStorage</code>) hanya untuk menyimpan preferensi Anda secara lokal: pilihan tema terang/gelap, daftar tool favorit yang disematkan, riwayat tool terakhir dipakai, serta draf invoice sementara Anda. Anda dapat menghapusnya kapan saja melalui pengaturan browser.
            </p>
        </section>

        <section class="space-y-2.5">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">3. Fitur Live Lookup, Papan Request, &amp; Keamanan</h2>
            <p>
                Pada alat <strong>Cek DNS &amp; SSL</strong> dan <strong>Papan Request Tool</strong>, server kami memproses kueri domain publik serta usulan fitur yang Anda kirim. Untuk mencegah penyalahgunaan (rate limiting dan anti-duplikat voting), alamat IP diolah menjadi hash HMAC satu arah yang tidak dapat dikembalikan ke alamat IP asli, tanpa mencatat nama maupun akun pribadi.
            </p>
        </section>

        <section class="space-y-2.5">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">4. Cookie Iklan Pihak Ketiga (Google AdSense) &amp; Analitik</h2>
            <p>
                Untuk mendukung keberlanjutan layanan gratis ini, TeknoTools menggunakan Google Tag Manager (analitik trafik agregat) dan dipersiapkan untuk menayangkan iklan dari jaringan pihak ketiga termasuk <strong>Google AdSense</strong>.
            </p>
            <p>
                Vendor pihak ketiga, termasuk Google, dapat menggunakan cookie untuk menayangkan iklan berdasarkan kunjungan pengguna sebelumnya ke situs ini maupun situs lain di internet. Penggunaan cookie iklan memungkinkan Google dan mitranya menayangkan iklan yang relevan kepada pengguna. Anda dapat menonaktifkan iklan yang dipersonalisasi kapan saja melalui <a href="https://adssettings.google.com/" target="_blank" rel="noopener noreferrer" class="text-brand-600 dark:text-brand-400 font-bold hover:underline">Pengaturan Iklan Google</a> atau membaca <a href="https://policies.google.com/technologies/ads" target="_blank" rel="noopener noreferrer" class="text-brand-600 dark:text-brand-400 font-bold hover:underline">Kebijakan Teknologi Iklan Google</a>.
            </p>
        </section>
        <?php else: ?>
        <section class="space-y-2.5">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">1. Data Controller</h2>
            <p>
                TeknoTools (<code class="font-mono text-xs">https://teknotama.com/teknotools/</code>) is operated by <strong>PT Teknotama Prakarsa Mulia</strong>, Infiniti Office Belleza BSA 1st Floor Unit 106, South Jakarta 12210, Indonesia. Privacy inquiries may be sent to <a href="mailto:<?php echo tkt_e(TKT_CONTACT_EMAIL); ?>" class="text-brand-600 dark:text-brand-400 font-bold hover:underline"><?php echo tkt_e(TKT_CONTACT_EMAIL); ?></a>.
            </p>
        </section>

        <section class="space-y-2.5">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">2. Local File Processing &amp; Browser localStorage</h2>
            <p>
                No account registration is required to use TeknoTools. Images, PDF documents, JSON payloads, generated passwords, checksum files, and invoice drafts are processed <strong>strictly inside your browser</strong> and are never uploaded to our servers.
            </p>
            <p>
                We use browser <code class="font-mono text-xs">localStorage</code> solely on your device to remember your light/dark theme preference, pinned favorite tools, recently used utilities, and local invoice draft. You may clear this data anytime via your browser settings.
            </p>
        </section>

        <section class="space-y-2.5">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">3. Server Lookups, Request Board, &amp; Rate Limiting</h2>
            <p>
                When using the <strong>DNS &amp; SSL Checker</strong> or submitting/voting on the <strong>Tool Request Board</strong>, our PHP backend processes your public domain query or submitted text. For anti-abuse rate limiting and duplicate vote prevention, client IPs are transformed into irreversible keyed HMAC-SHA256 digests without storing raw IP addresses.
            </p>
        </section>

        <section class="space-y-2.5">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">4. Third-Party Advertising Cookies (Google AdSense) &amp; Analytics</h2>
            <p>
                To keep these tools free, TeknoTools uses Google Tag Manager for aggregated usage measurement and may serve ads via third-party advertising networks including <strong>Google AdSense</strong>.
            </p>
            <p>
                Third-party vendors, including Google, use cookies to serve ads based on a user's prior visits to this website or other websites. Google's use of advertising cookies enables it and its partners to serve relevant ads to users. You may opt out of personalized advertising anytime at <a href="https://adssettings.google.com/" target="_blank" rel="noopener noreferrer" class="text-brand-600 dark:text-brand-400 font-bold hover:underline">Google Ads Settings</a> or review <a href="https://policies.google.com/technologies/ads" target="_blank" rel="noopener noreferrer" class="text-brand-600 dark:text-brand-400 font-bold hover:underline">Google Advertising Policies</a>.
            </p>
        </section>
        <?php endif; ?>
    </article>
</div>
