<?php
/**
 * Tool #6 UI: DNS & SSL Checker (PHP 8.3-strict)
 */
declare(strict_types=1);

$isId = ($lang === 'id');
?>
<div id="tkt-dns-tool" class="space-y-6">
    <!-- Domain Lookup Form -->
    <form id="dns-lookup-form" class="flex flex-col sm:flex-row gap-3">
        <div class="flex-1">
            <label for="dns-domain-input" class="sr-only"><?php echo tkt_e($isId ? 'Nama Domain' : 'Domain Name'); ?></label>
            <input
                id="dns-domain-input"
                type="text"
                required
                placeholder="<?php echo tkt_e($isId ? 'Masukkan domain (contoh: teknotama.com)' : 'Enter domain name (e.g. teknotama.com)'); ?>"
                value="teknotama.com"
                class="tkt-input h-12 font-mono"
            >
        </div>
        <button type="submit" id="dns-submit-btn" class="tkt-btn-primary h-12 whitespace-nowrap px-6">
            <?php echo tkt_icon('search', 'w-4 h-4'); ?>
            <span><?php echo tkt_e($isId ? 'Cek DNS & SSL' : 'Inspect DNS & SSL'); ?></span>
        </button>
    </form>

    <!-- Quick Sample Chips -->
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Contoh cepat:' : 'Quick test:'); ?></span>
        <button type="button" data-dns-preset="teknotama.com" class="px-3 py-1 rounded-full border border-slate-200 dark:border-slate-700 hover:border-brand-400 font-mono font-semibold">teknotama.com</button>
        <button type="button" data-dns-preset="google.com" class="px-3 py-1 rounded-full border border-slate-200 dark:border-slate-700 hover:border-brand-400 font-mono font-semibold">google.com</button>
        <button type="button" data-dns-preset="cloudflare.com" class="px-3 py-1 rounded-full border border-slate-200 dark:border-slate-700 hover:border-brand-400 font-mono font-semibold">cloudflare.com</button>
    </div>

    <!-- Explicit Live API Data Flow Disclosure -->
    <div class="rounded-xl border border-amber-200/80 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/25 px-3.5 py-2.5 text-[11px] sm:text-xs text-amber-900 dark:text-amber-200 flex items-start gap-2.5">
        <?php echo tkt_icon('info', 'w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5'); ?>
        <p class="leading-relaxed">
            <strong><?php echo tkt_e($isId ? 'Transparansi Live API:' : 'Live API Notice:'); ?></strong>
            <?php echo tkt_e($isId
                ? 'Nama domain dikirim ke server PHP TeknoTools (teknotama.com) untuk membaca DNS publik & sertifikat SSL port 443. Hasil di-cache singkat <= 120 detik dan histori domain tidak disimpan.'
                : 'Your queried domain is sent to our PHP gateway (teknotama.com) to inspect public DNS records and port 443 SSL headers. Valid lookups are cached <= 120s with zero history logging.'); ?>
            <a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['footer_privacy']); ?></a>
        </p>
    </div>

    <!-- Error Banner -->
    <div id="dns-error-box" class="hidden rounded-xl border border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/40 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300"></div>

    <!-- Results Container -->
    <div id="dns-results" class="hidden space-y-6">
        <!-- Summary Header -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
            <div>
                <h2 id="dns-res-domain" class="text-lg font-extrabold font-mono text-slate-950 dark:text-white"></h2>
                <p id="dns-res-meta" class="text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
            <button type="button" id="dns-copy-report-btn" class="tkt-btn-secondary text-xs">
                <?php echo tkt_icon('copy', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? 'Salin Laporan Ringkas' : 'Copy Summary Report'); ?></span>
            </button>
        </div>

        <!-- Top Cards: SSL Status & Email Security -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                        <?php echo tkt_icon('lock', 'w-4 h-4 text-brand-600 dark:text-brand-400'); ?>
                        <span><?php echo tkt_e($isId ? 'Sertifikat SSL / TLS (Port 443)' : 'SSL / TLS Certificate (Port 443)'); ?></span>
                    </h3>
                    <span id="ssl-status-badge" class="text-[11px] font-extrabold px-2.5 py-1 rounded-full"></span>
                </div>
                <dl id="ssl-details-list" class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-2 text-xs"></dl>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <?php echo tkt_icon('shield-check', 'w-4 h-4 text-brand-600 dark:text-brand-400'); ?>
                    <span><?php echo tkt_e($isId ? 'Keamanan Email (SPF & DMARC)' : 'Email Security (SPF & DMARC)'); ?></span>
                </h3>
                <div id="email-sec-details" class="space-y-2.5 text-xs"></div>
            </div>
        </div>

        <!-- DNS Records Tables -->
        <div id="dns-records-container" class="space-y-4"></div>
    </div>
</div>
