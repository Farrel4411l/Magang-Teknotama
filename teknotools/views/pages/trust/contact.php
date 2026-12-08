<?php
/**
 * Trust Page: Contact & Bug Report (Bilingual, PHP 8.3-strict)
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
        <span class="font-bold text-brand-600 dark:text-brand-400"><?php echo tkt_e($t['footer_contact']); ?></span>
    </nav>

    <article class="tkt-card p-6 sm:p-10 space-y-6 text-sm sm:text-base text-slate-700 dark:text-slate-300 leading-relaxed">
        <header class="space-y-2 border-b border-slate-200 dark:border-slate-800 pb-6">
            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($isId ? 'Kontak Redaksi &amp; Laporan Bug' : 'Contact Team &amp; Bug Reports'); ?>
            </h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">
                <?php echo tkt_e($isId ? 'Punya laporan kendala teknis, masukan fitur, atau pertanyaan kerja sama? Hubungi tim pengelola kami.' : 'Found a bug, want to suggest a feature, or need partnership support? Reach out to our team directly.'); ?>
            </p>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-5 space-y-3">
                <div class="w-10 h-10 rounded-xl bg-brand-50 dark:bg-brand-950/60 text-brand-600 dark:text-brand-400 flex items-center justify-center">
                    <?php echo tkt_icon('mail', 'w-5 h-5'); ?>
                </div>
                <h2 class="text-base font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Email Resmi Pengelola' : 'Official Support Email'); ?>
                </h2>
                <p class="font-mono text-sm font-bold text-brand-600 dark:text-brand-400 break-all"><?php echo tkt_e(TKT_CONTACT_EMAIL); ?></p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <a href="mailto:<?php echo tkt_e(TKT_CONTACT_EMAIL); ?>?subject=TeknoTools%20Feedback" class="tkt-btn-primary text-xs min-h-[38px]">
                        <span><?php echo tkt_e($isId ? 'Kirim Email' : 'Send Email'); ?></span>
                    </a>
                    <button type="button" onclick="window.TktUI && window.TktUI.copyText('<?php echo tkt_e(TKT_CONTACT_EMAIL); ?>')" class="tkt-btn-secondary text-xs min-h-[38px]">
                        <?php echo tkt_icon('copy', 'w-3.5 h-3.5'); ?>
                        <span><?php echo tkt_e($isId ? 'Salin Alamat' : 'Copy Address'); ?></span>
                    </button>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-5 space-y-3">
                <h2 class="text-base font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e(TKT_ORG_NAME); ?>
                </h2>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                    Infiniti Office, Belleza BSA Lt. 1 Unit 106, Jl. Letjen Soepeno, Kebayoran Lama, Jakarta Selatan 12210, Indonesia.
                </p>
                <div class="flex flex-wrap gap-3 pt-1 text-xs font-bold">
                    <a href="/kontak.html" class="text-brand-600 dark:text-brand-400 hover:underline">
                        <?php echo tkt_e($isId ? 'Kontak Layanan IT Korporat' : 'Corporate IT Contact'); ?> &rarr;
                    </a>
                    <a href="<?php echo tkt_e(tkt_url($lang, 'request-tool')); ?>" class="text-brand-600 dark:text-brand-400 hover:underline">
                        <?php echo tkt_e($t['nav_requests']); ?> &rarr;
                    </a>
                </div>
            </div>
        </div>
    </article>
</div>
