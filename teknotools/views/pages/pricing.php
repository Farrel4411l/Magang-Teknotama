<?php
/**
 * TeknoTools — Bilingual Hybrid Pricing Page (/id/harga/ & /en/pricing/, PHP 8.3-strict)
 * disable_ads = true (no ads on pricing page). Strictly zero <details> tags.
 */
declare(strict_types=1);

$isId = ($lang === 'id');
$regUrl = tkt_url($lang, tkt_auth_slug($lang, 'register'));
$dssUrl = tkt_tool_url($lang, $tktActiveTools['ai-pr-kol-dss'] ?? ['id' => 'ai-pr-kol-dss', 'slugs' => ['id' => 'strategi-pr-kol-ai', 'en' => 'ai-pr-kol-strategist']]);
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-12">
    <nav aria-label="Breadcrumb" class="text-xs text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-1.5">
        <a href="/" class="hover:text-brand-600"><?php echo tkt_e($t['breadcrumb_home']); ?></a>
        <span>/</span>
        <a href="<?php echo tkt_e(tkt_url($lang)); ?>" class="hover:text-brand-600"><?php echo tkt_e($t['breadcrumb_hub']); ?></a>
        <span>/</span>
        <span class="font-bold text-brand-600 dark:text-brand-400"><?php echo tkt_e($t['nav_pricing']); ?></span>
    </nav>

    <!-- Header & Billing Toggle -->
    <header class="text-center max-w-3xl mx-auto space-y-4">
        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold bg-brand-50 dark:bg-brand-950/60 text-brand-700 dark:text-brand-300 border border-brand-200 dark:border-brand-900">
            <?php echo tkt_icon('crown', 'w-3.5 h-3.5'); ?>
            <span><?php echo tkt_e($isId ? 'Monetisasi Transparan • Bayar Sesuai Kebutuhan' : 'Transparent Hybrid Pricing • Pay As You Need'); ?></span>
        </span>
        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-slate-950 dark:text-white leading-tight">
            <?php echo tkt_e($isId ? 'Harga Kredit AI & Paket TeknoTools Pro' : 'AI Credit Packs & TeknoTools Pro Plans'); ?>
        </h1>
        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
            <?php echo tkt_e($isId ? '9 utilitas harian browser tetap gratis selamanya. Pilih Paket Kredit sekali beli (QRIS, tanpa komitmen bulanan) atau langganan Pro/Business untuk akses bebas iklan & KasirKu POS multi-cabang.' : '9 browser-local utilities stay free forever. Choose one-time QRIS AI Credit Packs or subscribe to Pro/Business for ad-free workflows and multi-branch KasirKu POS.'); ?>
        </p>
        <div class="inline-flex items-center rounded-2xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-1 text-xs font-bold">
            <button type="button" data-billing-cycle="monthly" class="px-4 py-2 rounded-xl bg-white dark:bg-tech-card text-brand-600 dark:text-brand-400 shadow-sm transition-all">
                <?php echo tkt_e($isId ? 'Bulanan' : 'Monthly'); ?>
            </button>
            <button type="button" data-billing-cycle="yearly" class="px-4 py-2 rounded-xl text-slate-600 dark:text-slate-300 transition-all">
                <?php echo tkt_e($isId ? 'Tahunan (Hemat 17%)' : 'Annual (Save 17%)'); ?>
            </button>
        </div>
        <p class="text-xs font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 rounded-xl px-4 py-2 inline-block">
            <?php echo tkt_e($isId ? 'Checkout QRIS otomatis sedang disiapkan. Daftarkan email pada tombol paket untuk prioritas aktivasi awal!' : 'Automated QRIS & card checkout is launching soon. Register your email on any plan for early access!'); ?>
        </p>
    </header>

    <!-- 3 Subscription Cards -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Free Member -->
        <article class="tkt-card p-6 sm:p-7 flex flex-col justify-between gap-6">
            <div class="space-y-4">
                <div class="space-y-1">
                    <h2 class="text-lg font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($isId ? 'Free Member' : 'Free Member'); ?></h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Mulai gratis tanpa kartu kredit' : 'Start free, no credit card needed'); ?></p>
                </div>
                <div class="text-3xl font-extrabold text-slate-950 dark:text-white">
                    Rp 0 <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">/ <?php echo tkt_e($isId ? 'selamanya' : 'forever'); ?></span>
                </div>
                <ul class="space-y-2.5 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                    <li class="flex items-start gap-2"><?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5'); ?><span><?php echo tkt_e($isId ? '9 tool harian browser unlimited (dengan iklan non-intrusif)' : '9 browser-local utilities unlimited (light non-intrusive ads)'); ?></span></li>
                    <li class="flex items-start gap-2"><?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5'); ?><span><?php echo tkt_e($isId ? '2x coba tamu + bonus +3 Kredit AI saat daftar akun gratis' : '2 guest trials + 3 bonus AI credits on free signup'); ?></span></li>
                    <li class="flex items-start gap-2"><?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5'); ?><span><?php echo tkt_e($isId ? 'KasirKu POS Starter (1 cabang, s.d. 35 produk, 1 kasir)' : 'KasirKu POS Starter (1 branch, up to 35 products, 1 cashier)'); ?></span></li>
                </ul>
            </div>
            <a href="<?php echo tkt_e(is_array($tktCurrentUser) ? $dssUrl : $regUrl); ?>" class="tkt-btn-secondary w-full min-h-[44px] justify-center text-sm">
                <?php echo tkt_e(is_array($tktCurrentUser) ? ($isId ? 'Buka Tool AI' : 'Open AI Tool') : ($isId ? 'Daftar Gratis (+3 Kredit)' : 'Create Free Account')); ?>
            </a>
        </article>

        <!-- TeknoTools Pro (Highlighted) -->
        <article class="rounded-2xl border-2 border-brand-600 bg-white dark:bg-tech-card p-6 sm:p-7 flex flex-col justify-between gap-6 shadow-xl relative">
            <span class="absolute -top-3 right-5 rounded-full bg-brand-600 text-white text-[11px] font-bold px-3 py-0.5 uppercase tracking-wide">
                <?php echo tkt_e($isId ? 'Paling Populer' : 'Most Popular'); ?>
            </span>
            <div class="space-y-4">
                <div class="space-y-1">
                    <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">TeknoTools Pro</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Untuk marketer, freelancer, & tim riset' : 'For marketers, freelancers, & analysts'); ?></p>
                </div>
                <div class="text-3xl font-extrabold text-slate-950 dark:text-white">
                    <span data-price-monthly="Rp 49.000" data-price-yearly="Rp 490.000">Rp 49.000</span>
                    <span data-cycle-label class="text-xs font-semibold text-slate-500 dark:text-slate-400">/ <?php echo tkt_e($isId ? 'bulan' : 'month'); ?></span>
                </div>
                <ul class="space-y-2.5 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                    <li class="flex items-start gap-2"><?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5'); ?><span><strong><?php echo tkt_e($isId ? '100% Bebas Iklan' : '100% Ad-Free'); ?></strong> <?php echo tkt_e($isId ? 'di seluruh halaman TeknoTools' : 'across all TeknoTools pages'); ?></span></li>
                    <li class="flex items-start gap-2"><?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5'); ?><span><strong>40 <?php echo tkt_e($isId ? 'Kredit AI / bulan' : 'AI Credits / month'); ?></strong> <?php echo tkt_e($isId ? '(AI PR & KOL + tool AI berikutnya)' : '(AI PR & KOL + upcoming AI tools)'); ?></span></li>
                    <li class="flex items-start gap-2"><?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5'); ?><span><?php echo tkt_e($isId ? 'Ekspor Dossier PDF/Markdown bersih tanpa promo' : 'Clean PDF/Markdown dossiers with zero promo footer'); ?></span></li>
                    <li class="flex items-start gap-2"><?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5'); ?><span><?php echo tkt_e($isId ? 'Kuota Cek DNS & SSL 3x lebih besar + prioritas fitur baru' : 'Higher DNS/SSL quotas + early access to new tools'); ?></span></li>
                </ul>
            </div>
            <button type="button" data-select-plan-monthly="pro_monthly" data-select-plan-yearly="pro_yearly" data-select-plan="pro_monthly" class="tkt-btn-primary w-full min-h-[44px] justify-center text-sm">
                <?php echo tkt_e($isId ? 'Daftar Prioritas Pro' : 'Join Pro Early Access'); ?>
            </button>
        </article>

        <!-- TeknoTools Business -->
        <article class="tkt-card p-6 sm:p-7 flex flex-col justify-between gap-6">
            <div class="space-y-4">
                <div class="space-y-1">
                    <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">Business (POS + AI)</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Untuk UMKM multi-cabang & agensi' : 'For multi-branch SMBs & agencies'); ?></p>
                </div>
                <div class="text-3xl font-extrabold text-slate-950 dark:text-white">
                    <span data-price-monthly="Rp 79.000" data-price-yearly="Rp 790.000">Rp 79.000</span>
                    <span data-cycle-label class="text-xs font-semibold text-slate-500 dark:text-slate-400">/ <?php echo tkt_e($isId ? 'bulan' : 'month'); ?></span>
                </div>
                <ul class="space-y-2.5 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                    <li class="flex items-start gap-2"><?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5'); ?><span><?php echo tkt_e($isId ? 'Semua benefit TeknoTools Pro (100% Bebas Iklan)' : 'Everything in TeknoTools Pro (100% Ad-Free)'); ?></span></li>
                    <li class="flex items-start gap-2"><?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5'); ?><span><strong>80 <?php echo tkt_e($isId ? 'Kredit AI / bulan' : 'AI Credits / month'); ?></strong></span></li>
                    <li class="flex items-start gap-2"><?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5'); ?><span><strong>KasirKu POS Unlimited:</strong> <?php echo tkt_e($isId ? 'Multi-cabang, produk & SKU tak terbatas, staf admin & kasir tak terbatas' : 'Multi-branch, unlimited products, unlimited admin & cashier staff'); ?></span></li>
                    <li class="flex items-start gap-2"><?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5'); ?><span><?php echo tkt_e($isId ? 'Laporan HPP / laba kotor tahunan penuh & ekspor CSV' : 'Full annual COGS/profit history & CSV exports'); ?></span></li>
                </ul>
            </div>
            <button type="button" data-select-plan-monthly="biz_monthly" data-select-plan-yearly="biz_yearly" data-select-plan="biz_monthly" class="tkt-btn-secondary w-full min-h-[44px] justify-center text-sm">
                <?php echo tkt_e($isId ? 'Daftar Prioritas Business' : 'Join Business Early Access'); ?>
            </button>
        </article>
    </section>

    <!-- One-Time Credit Packs -->
    <section class="space-y-5">
        <div class="text-center space-y-2 max-w-2xl mx-auto">
            <h2 class="text-2xl font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($isId ? 'Paket Kredit AI Sekali Beli (Pay-As-You-Go)' : 'One-Time AI Credit Packs (Pay-As-You-Go)'); ?>
            </h2>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                <?php echo tkt_e($isId ? 'Tanpa langganan bulanan. Kredit aktif 365 hari dan otomatis kembali (refund) bila server AI sedang gangguan.' : 'No monthly commitment. Credits stay valid for 365 days with automatic refund if an AI run fails.'); ?>
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="tkt-card p-6 flex flex-col justify-between gap-4">
                <div class="space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Kredit Saku' : 'Pocket Pack'); ?></p>
                    <p class="text-2xl font-extrabold text-slate-950 dark:text-white">Rp 20.000</p>
                    <p class="text-sm font-bold text-brand-600 dark:text-brand-400">15 <?php echo tkt_e($isId ? 'Kredit AI (Rp 1.333 / kredit)' : 'AI Credits (Rp 1,333 / credit)'); ?></p>
                </div>
                <button type="button" data-select-plan="credit_15" class="tkt-btn-secondary w-full min-h-[42px] justify-center text-xs font-bold">
                    <?php echo tkt_e($isId ? 'Pesan Prioritas (QRIS)' : 'Reserve Pack (QRIS)'); ?>
                </button>
            </div>

            <div class="tkt-card p-6 flex flex-col justify-between gap-4 border-brand-300 dark:border-brand-800">
                <div class="space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-brand-600 dark:text-brand-400"><?php echo tkt_e($isId ? 'Kredit Populer • Hemat 17%' : 'Popular Pack • Save 17%'); ?></p>
                    <p class="text-2xl font-extrabold text-slate-950 dark:text-white">Rp 50.000</p>
                    <p class="text-sm font-bold text-brand-600 dark:text-brand-400">45 <?php echo tkt_e($isId ? 'Kredit AI (Rp 1.111 / kredit)' : 'AI Credits (Rp 1,111 / credit)'); ?></p>
                </div>
                <button type="button" data-select-plan="credit_45" class="tkt-btn-primary w-full min-h-[42px] justify-center text-xs font-bold">
                    <?php echo tkt_e($isId ? 'Pesan Prioritas (QRIS)' : 'Reserve Pack (QRIS)'); ?>
                </button>
            </div>

            <div class="tkt-card p-6 flex flex-col justify-between gap-4">
                <div class="space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Kredit Agensi • Hemat 28%' : 'Agency Pack • Save 28%'); ?></p>
                    <p class="text-2xl font-extrabold text-slate-950 dark:text-white">Rp 120.000</p>
                    <p class="text-sm font-bold text-brand-600 dark:text-brand-400">125 <?php echo tkt_e($isId ? 'Kredit AI (Rp 960 / kredit)' : 'AI Credits (Rp 960 / credit)'); ?></p>
                </div>
                <button type="button" data-select-plan="credit_125" class="tkt-btn-secondary w-full min-h-[42px] justify-center text-xs font-bold">
                    <?php echo tkt_e($isId ? 'Pesan Prioritas (QRIS)' : 'Reserve Pack (QRIS)'); ?>
                </button>
            </div>
        </div>
    </section>
</div>
