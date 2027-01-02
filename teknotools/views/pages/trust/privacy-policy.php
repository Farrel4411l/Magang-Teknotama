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
                <?php echo tkt_e($isId ? 'Kebijakan Privasi & Cookie' : 'Privacy Policy & Cookie Notice'); ?>
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                <?php echo tkt_e($isId ? 'Pembaruan terakhir: 25 Desember 2026 • Pengelola: PT Teknotama Prakarsa Mulia' : 'Last updated: December 25, 2026 • Controller: PT Teknotama Prakarsa Mulia'); ?>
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
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">3. Fitur Live API (Server Lookup), Aplikasi Web, Papan Usulan, &amp; Keamanan</h2>
            <p>
                Beberapa utilitas di TeknoTools berstatus <strong>Live API</strong> atau <strong>Aplikasi Web (Server)</strong> karena secara teknis memerlukan kueri server, model AI eksternal, atau basis data lintas perangkat:
            </p>
            <ul class="list-disc pl-5 space-y-1.5">
                <li><strong>Cek DNS &amp; SSL:</strong> Mengirimkan nama domain publik ke micro-API PHP 8.3 TeknoTools (<code class="font-mono text-xs">/teknotools/api/dns-ssl.php</code>) untuk membaca record DNS &amp; sertifikat TLS port 443. Hasil valid di-cache sementara maksimal 120 detik tanpa mencatat riwayat pencarian user.</li>
                <li><strong>AI PR &amp; KOL Strategist:</strong> Mengirimkan kata kunci brand, niche, estimasi budget, atau teks Voice of Customer (VoC) + opsional Gemini API key pribadi (jika diisi user) melalui gateway PHP 8.3 terproteksi ke layanan analitik Google Cloud Run (<code class="font-mono text-xs">asia-southeast2</code>) dan Gemini AI guna merangkum opini media publik serta menyusun strategi kampanye. Server TeknoTools tidak menyimpan riwayat riset brand, catatan VoC, maupun API key pribadi Anda; hasil kueri kata kunci publik hanya di-cache sementara selama 20 menit untuk menjaga performa.</li>
                <li><strong>KasirKu POS (<code class="font-mono text-xs">/teknotools/kasirku/</code>):</strong> Aplikasi web kasir multi-tenant berbasis PHP 8.3 + SQLite3 yang menyimpan akun pemilik/staf (password di-hash aman), produk, stok, transaksi, foto produk/QRIS (divalidasi MIME dan di-re-encode ulang via GD), serta sesi terisolasi (<code class="font-mono text-xs">KASIRKU_SESS</code>) di server. Setiap toko terisolasi per akun pemilik melalui <code class="font-mono text-xs">store_members</code>, dan seluruh halaman aplikasi dilindungi header <code class="font-mono text-xs">X-Robots-Tag: noindex, nofollow, noarchive</code>.</li>
                <li><strong>Undangan Pernikahan Digital (<code class="font-mono text-xs">/teknotools/u/&lt;slug&gt;/</code>):</strong> Draf penyuntingan tersimpan lokal di browser. Saat diterbitkan oleh pengguna yang login, konten acara, ucapan RSVP, dan foto galeri atau Kamera Momen Tamu (divalidasi MIME dan di-re-encode ulang via GD ke WebP aman) disimpan di database SQLite3 terpisah dan dapat dihapus permanen oleh pemiliknya kapan saja. Setiap halaman undangan live dilindungi <code class="font-mono text-xs">X-Robots-Tag: noindex, nofollow</code> serta <strong>bebas skrip iklan AdSense</strong>.</li>
                <li><strong>TeknoShield — Pelindung Karya &amp; Foto dari AI (<code class="font-mono text-xs">/teknotools/p/&lt;slug&gt;/</code>):</strong> Pemrosesan <em>Neural Adversarial Cloak</em> (ONNX/WebGPU), penyisipan <em>Invisible Watermark</em> 2D-DCT, dan injeksi metadata <code class="font-mono text-xs">Do-Not-Train</code> berjalan 100% lokal di browser tanpa mengunggah foto asli. Pencatatan Sertifikat Bukti Hak Cipta opsional hanya menyimpan hash kriptografis (<code class="font-mono text-xs">SHA-256</code> &amp; <code class="font-mono text-xs">64-bit dHash</code>, tanpa file gambar), sedangkan fitur opsional Pameran Anti-Scraper hanya menyimpan keping puzzle 6x6 WebP teracak (divalidasi GD) dengan header <code class="font-mono text-xs">X-Robots-Tag: noindex, nofollow, noarchive, noai, noimageai</code>, bebas iklan AdSense, dan dapat dihapus permanen oleh pemiliknya.</li>
                <li><strong>Papan Usulan Tool &amp; Keamanan:</strong> Untuk mencegah penyalahgunaan pada fitur Live API dan voting (rate limiting serta anti-duplikat vote), alamat IP diolah menjadi hash HMAC satu arah yang tidak dapat dikembalikan ke alamat IP asli tanpa menyimpan akun maupun identitas pribadi.</li>
            </ul>
        </section>

        <section class="space-y-2.5">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">4. Akun TeknoTools, Cookie Iklan (Google AdSense), &amp; Analitik GA4</h2>
            <p>
                Jika Anda memilih membuat akun gratis (Email &amp; Password BCRYPT atau Google Sign-In 1-Klik), kami menyimpan nama tampilan, alamat email, saldo kredit AI, serta riwayat mutasi kuota secara aman untuk mengelola akses lintas perangkat. Sesi login (<code class="font-mono text-xs">TKT_AUTH_SESS</code>) disimpan terisolasi di server.
            </p>
            <p>
                Untuk mendukung keberlanjutan layanan gratis, TeknoTools menggunakan Google Tag Manager (<code class="font-mono text-xs">GTM-K8MSKHH7</code>), properti Google Analytics 4 terpisah (<code class="font-mono text-xs">G-BLDXETL0LY</code>), dan jaringan iklan <strong>Google AdSense</strong> (<code class="font-mono text-xs">ca-pub-3146007647541379</code>) khusus pada halaman utilitas publik bagi pengunjung non-Pro (pelanggan Pro aktif otomatis bebas iklan). Iklan tidak ditampilkan pada halaman login, akun, harga, maupun dashboard aplikasi kasir POS.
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
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">3. Live API Features, Server Web Apps, Tool Request Board, &amp; Rate Limiting</h2>
            <p>
                Several utilities on TeknoTools carry a <strong>Live API</strong> or <strong>Web App (Server)</strong> badge because they require server processing, remote AI queries, or multi-device storage:
            </p>
            <ul class="list-disc pl-5 space-y-1.5">
                <li><strong>DNS &amp; SSL Checker:</strong> Sends the public domain name to our SSRF-hardened PHP 8.3 micro-API (<code class="font-mono text-xs">/teknotools/api/dns-ssl.php</code>) to inspect DNS records and port 443 SSL certificates. Valid responses are cached briefly for up to 120 seconds without archiving search histories.</li>
                <li><strong>AI PR &amp; KOL Strategist:</strong> Routes your brand keyword, niche, budget, optional pasted Voice of Customer (VoC) notes, and optional custom Gemini API key (if provided) through an HMAC-signed PHP gateway to our Google Cloud Run (<code class="font-mono text-xs">asia-southeast2</code>) &amp; Gemini AI analytics engine to aggregate open public mentions and build campaign briefs. Neither our PHP gateway nor analytics service stores user search histories, pasted VoC text, or personal API keys; public keyword responses use volatile 20-minute performance caching.</li>
                <li><strong>KasirKu POS (<code class="font-mono text-xs">/teknotools/kasirku/</code>):</strong> A multi-tenant PHP 8.3 + SQLite3 web POS application that stores owner/staff accounts (safely hashed passwords), products, inventory, transactions, MIME-checked and GD-re-encoded product/QRIS images, and isolated server sessions (<code class="font-mono text-xs">KASIRKU_SESS</code>). Each store is isolated via <code class="font-mono text-xs">store_members</code>, and all application pages send <code class="font-mono text-xs">X-Robots-Tag: noindex, nofollow, noarchive</code> headers.</li>
                <li><strong>Digital Wedding Invitations (<code class="font-mono text-xs">/teknotools/u/&lt;slug&gt;/</code>):</strong> Editing drafts stay locally in your browser. Once published by a signed-in owner, event details, RSVP wishes, and MIME-checked/GD-re-encoded WebP gallery or Disposable Guest Camera photos are stored in a dedicated SQLite3 database and can be permanently deleted by the owner anytime. Every live invitation page enforces <code class="font-mono text-xs">X-Robots-Tag: noindex, nofollow</code> and loads <strong>zero AdSense ads</strong>.</li>
                <li><strong>TeknoShield — AI Art &amp; Photo Protector (<code class="font-mono text-xs">/teknotools/p/&lt;slug&gt;/</code>):</strong> Neural adversarial cloaking (ONNX/WebGPU), 2D-DCT invisible watermarking, and <code class="font-mono text-xs">Do-Not-Train</code> XMP injection execute 100% locally in your browser without uploading raw photos. Optional Prior-Art Certificates store only cryptographic digests (<code class="font-mono text-xs">SHA-256</code> &amp; <code class="font-mono text-xs">64-bit dHash</code>, never the image), while optional Anti-Scraper Showcases store only pre-scrambled 6x6 puzzle WebP tiles (GD-validated) with <code class="font-mono text-xs">X-Robots-Tag: noindex, nofollow, noarchive, noai, noimageai</code>, zero AdSense ads, and instant owner deletion.</li>
                <li><strong>Tool Request Board &amp; Security:</strong> For anti-abuse rate limiting across Live APIs and duplicate vote prevention, client IPs are transformed into irreversible keyed HMAC-SHA256 digests without storing raw IP addresses.</li>
            </ul>
        </section>

        <section class="space-y-2.5">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">4. TeknoTools Accounts, Advertising Cookies (Google AdSense), &amp; GA4 Analytics</h2>
            <p>
                If you create a free account (BCRYPT Email &amp; Password or 1-Click Google Sign-In), we store your display name, email address, AI credit balance, and quota ledger solely to manage access across devices. Login sessions (<code class="font-mono text-xs">TKT_AUTH_SESS</code>) are stored in isolated server storage.
            </p>
            <p>
                To keep these tools free, TeknoTools uses Google Tag Manager (<code class="font-mono text-xs">GTM-K8MSKHH7</code>), a dedicated Google Analytics 4 property (<code class="font-mono text-xs">G-BLDXETL0LY</code>), and <strong>Google AdSense</strong> (<code class="font-mono text-xs">ca-pub-3146007647541379</code>) strictly on public utility pages for non-Pro visitors (active Pro subscribers are automatically ad-free). Ads never load on login, account, pricing, or POS dashboard pages.
            </p>
            <p>
                Third-party vendors, including Google, use cookies to serve ads based on a user's prior visits to this website or other websites. Google's use of advertising cookies enables it and its partners to serve relevant ads to users. You may opt out of personalized advertising anytime at <a href="https://adssettings.google.com/" target="_blank" rel="noopener noreferrer" class="text-brand-600 dark:text-brand-400 font-bold hover:underline">Google Ads Settings</a> or review <a href="https://policies.google.com/technologies/ads" target="_blank" rel="noopener noreferrer" class="text-brand-600 dark:text-brand-400 font-bold hover:underline">Google Advertising Policies</a>.
            </p>
        </section>
        <?php endif; ?>
    </article>
</div>
