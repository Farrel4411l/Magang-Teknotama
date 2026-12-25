<?php
/**
 * TeknoTools — Global Login Gate & Pro Waitlist Modal (PHP 8.3-strict)
 * Note: Strictly zero <details> tags inside so audit-seo.php FAQ count stays exact.
 */
declare(strict_types=1);

$isId = ($lang === 'id');
$mGoogleOn = function_exists('tkt_auth_google_enabled') && tkt_auth_google_enabled();
?>
<div id="tkt-auth-modal" role="dialog" aria-modal="true" aria-labelledby="tkt-auth-modal-title" class="hidden fixed inset-0 z-[65] bg-slate-950/70 backdrop-blur-sm p-4 flex items-center justify-center overflow-y-auto">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-card shadow-2xl overflow-hidden my-auto">
        <div class="flex items-start justify-between gap-3 px-5 pt-5 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div class="space-y-1">
                <h2 id="tkt-auth-modal-title" class="text-lg font-extrabold text-slate-950 dark:text-white leading-snug">
                    <?php echo tkt_e($t['gate_title']); ?>
                </h2>
                <p id="tkt-auth-modal-desc" class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    <?php echo tkt_e($t['gate_desc']); ?>
                </p>
            </div>
            <button type="button" data-auth-modal-close aria-label="Close" class="inline-flex items-center justify-center w-9 h-9 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 flex-shrink-0">
                <?php echo tkt_icon('x', 'w-4 h-4'); ?>
            </button>
        </div>

        <div class="p-5 space-y-4">
            <div id="tkt-modal-auth-error" role="alert" class="hidden rounded-xl border border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/40 px-3.5 py-2.5 text-xs font-semibold text-red-700 dark:text-red-300"></div>
            <div id="tkt-modal-auth-ok" role="status" class="hidden rounded-xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50 dark:bg-emerald-950/40 px-3.5 py-2.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300"></div>

            <!-- Auth Pane (Login / Register) -->
            <div id="tkt-modal-pane-auth" class="space-y-4">
                <div class="flex gap-2">
                    <button type="button" id="tkt-modal-tab-register" class="flex-1 min-h-[40px] rounded-xl text-xs font-bold bg-brand-600 text-white">
                        <?php echo tkt_e($t['nav_register']); ?> (+<?php echo (int) TKT_WELCOME_CREDITS; ?>)
                    </button>
                    <button type="button" id="tkt-modal-tab-login" class="flex-1 min-h-[40px] rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                        <?php echo tkt_e($t['nav_login']); ?>
                    </button>
                </div>

                <?php if ($mGoogleOn): ?>
                <a id="tkt-modal-google-link" href="/teknotools/api/auth-google.php?lang=<?php echo tkt_e($lang); ?>" class="tkt-btn-secondary w-full min-h-[44px] justify-center text-xs">
                    <?php echo tkt_icon('globe', 'w-4 h-4 text-brand-600 dark:text-brand-400'); ?>
                    <span><?php echo tkt_e($isId ? 'Lanjutkan dengan Google (1-Klik)' : 'Continue with Google (1-Click)'); ?></span>
                </a>
                <div class="flex items-center gap-3 text-[11px] text-slate-400">
                    <span class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></span>
                    <span><?php echo tkt_e($isId ? 'atau email' : 'or email'); ?></span>
                    <span class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></span>
                </div>
                <?php endif; ?>

                <form id="tkt-modal-auth-form" class="space-y-3">
                    <div id="tkt-modal-name-wrap" class="space-y-1">
                        <label for="tkt-modal-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Nama Lengkap' : 'Full Name'); ?></label>
                        <input id="tkt-modal-name" type="text" maxlength="60" autocomplete="name" class="tkt-input min-h-[42px] text-sm" placeholder="<?php echo tkt_e($isId ? 'Nama panggilan / tim' : 'Your name'); ?>">
                    </div>
                    <div class="space-y-1">
                        <label for="tkt-modal-email" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Email</label>
                        <input id="tkt-modal-email" type="email" required maxlength="190" autocomplete="email" class="tkt-input min-h-[42px] text-sm" placeholder="nama@email.com">
                    </div>
                    <div class="space-y-1">
                        <label for="tkt-modal-password" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Password</label>
                        <input id="tkt-modal-password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" class="tkt-input min-h-[42px] text-sm" placeholder="<?php echo tkt_e($isId ? 'Minimal 8 karakter' : 'Minimum 8 characters'); ?>">
                    </div>
                    <button type="submit" id="tkt-modal-auth-submit" class="tkt-btn-primary w-full min-h-[44px] justify-center text-sm">
                        <?php echo tkt_e($t['auth_btn_register']); ?>
                    </button>
                </form>
            </div>

            <!-- Waitlist / Pro Early Access Pane -->
            <div id="tkt-modal-pane-waitlist" class="hidden space-y-4">
                <form id="tkt-modal-waitlist-form" class="space-y-3">
                    <div class="space-y-1">
                        <label for="tkt-modal-wl-email" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Email</label>
                        <input id="tkt-modal-wl-email" type="email" required maxlength="190" class="tkt-input min-h-[42px] text-sm" placeholder="nama@perusahaan.com">
                    </div>
                    <div class="space-y-1">
                        <label for="tkt-modal-wl-plan" class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Paket yang Diminati' : 'Preferred Plan'); ?></label>
                        <select id="tkt-modal-wl-plan" class="tkt-input min-h-[42px] text-sm">
                            <option value="credit_15"><?php echo tkt_e($isId ? 'Kredit Saku — Rp 20.000 (15 Kredit)' : 'Pocket Pack — Rp 20,000 (15 Credits)'); ?></option>
                            <option value="credit_45"><?php echo tkt_e($isId ? 'Kredit Populer — Rp 50.000 (45 Kredit)' : 'Popular Pack — Rp 50,000 (45 Credits)'); ?></option>
                            <option value="credit_125"><?php echo tkt_e($isId ? 'Kredit Agensi — Rp 120.000 (125 Kredit)' : 'Agency Pack — Rp 120,000 (125 Credits)'); ?></option>
                            <option value="pro_monthly"><?php echo tkt_e($isId ? 'TeknoTools Pro — Rp 49.000 / bln (Bebas Iklan)' : 'TeknoTools Pro — Rp 49,000 / mo (Ad-Free)'); ?></option>
                            <option value="pro_yearly"><?php echo tkt_e($isId ? 'TeknoTools Pro Tahunan — Rp 490.000 / thn' : 'TeknoTools Pro Annual — Rp 490,000 / yr'); ?></option>
                            <option value="biz_monthly"><?php echo tkt_e($isId ? 'Business (Pro + KasirKu) — Rp 79.000 / bln' : 'Business (Pro + KasirKu) — Rp 79,000 / mo'); ?></option>
                            <option value="biz_yearly"><?php echo tkt_e($isId ? 'Business Tahunan — Rp 790.000 / thn' : 'Business Annual — Rp 790,000 / yr'); ?></option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="tkt-modal-wl-note" class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Catatan (Opsional)' : 'Note (Optional)'); ?></label>
                        <input id="tkt-modal-wl-note" type="text" maxlength="200" class="tkt-input min-h-[42px] text-sm" placeholder="<?php echo tkt_e($isId ? 'Kebutuhan tim / jumlah cabang POS' : 'Team size or use case'); ?>">
                    </div>
                    <button type="submit" id="tkt-modal-wl-submit" class="tkt-btn-primary w-full min-h-[44px] justify-center text-sm">
                        <?php echo tkt_e($isId ? 'Daftar Prioritas Akses' : 'Request Early Access'); ?>
                    </button>
                </form>
                <a href="<?php echo tkt_e(tkt_url($lang, tkt_auth_slug($lang, 'pricing'))); ?>" class="block text-center text-xs font-bold text-brand-600 dark:text-brand-400 hover:underline">
                    <?php echo tkt_e($isId ? 'Lihat perbandingan lengkap semua paket ->' : 'Compare all plans ->'); ?>
                </a>
            </div>
        </div>
    </div>
</div>
