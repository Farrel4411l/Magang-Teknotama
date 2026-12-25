<?php
/**
 * TeknoTools — Bilingual Auth Page (/id/masuk/, /id/daftar/, /en/login/, /en/register/)
 * noindex, follow | disable_ads = true
 */
declare(strict_types=1);

$isId = ($lang === 'id');
$isReg = ($authViewMode === 'register');
$googleOn = tkt_auth_google_enabled();
$altAuthUrl = tkt_url($lang, tkt_auth_slug($lang, $isReg ? 'login' : 'register'));
$nextParam = tkt_auth_sanitize_next_url((string) ($_GET['next'] ?? ''), $lang);
$oauthErr = isset($_GET['oauth_err']) ? (string) $_GET['oauth_err'] : '';
?>
<div class="max-w-md mx-auto px-4 sm:px-6 py-10 sm:py-16">
    <div class="tkt-card p-6 sm:p-8 space-y-5">
        <header class="text-center space-y-2">
            <div class="w-12 h-12 rounded-2xl bg-brand-50 dark:bg-brand-950/60 border border-brand-200 dark:border-brand-900 text-brand-600 dark:text-brand-400 flex items-center justify-center mx-auto">
                <?php echo tkt_icon($isReg ? 'user' : 'log-in', 'w-5 h-5'); ?>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($isReg ? ($isId ? 'Buat Akun TeknoTools' : 'Create TeknoTools Account') : ($isId ? 'Masuk ke TeknoTools' : 'Sign In to TeknoTools')); ?>
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                <?php echo tkt_e($isReg
                    ? ($isId ? 'Daftar gratis dan langsung terima bonus +3 Kredit AI.' : 'Register free and receive +3 bonus AI credits immediately.')
                    : ($isId ? 'Akses saldo Kredit AI, riwayat akun, dan fitur Pro Anda.' : 'Access your AI credit balance, history, and Pro features.')); ?>
            </p>
        </header>

        <?php if ($oauthErr !== ''): ?>
        <div role="alert" class="rounded-xl border border-amber-200 dark:border-amber-900 bg-amber-50 dark:bg-amber-950/40 px-4 py-3 text-xs font-semibold text-amber-800 dark:text-amber-300">
            <?php echo tkt_e($oauthErr === 'unavailable'
                ? ($isId ? 'Login Google sedang dalam konfigurasi. Silakan gunakan Email & Password di bawah.' : 'Google Sign-In is being configured. Please use Email & Password below.')
                : ($isId ? 'Login Google dibatalkan atau gagal. Silakan coba lagi.' : 'Google Sign-In was cancelled or failed. Please try again.')); ?>
        </div>
        <?php endif; ?>

        <div id="auth-page-error" role="alert" class="hidden rounded-xl border border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/40 px-4 py-3 text-xs font-semibold text-red-700 dark:text-red-300"></div>
        <div id="auth-page-ok" role="status" class="hidden rounded-xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50 dark:bg-emerald-950/40 px-4 py-3 text-xs font-semibold text-emerald-700 dark:text-emerald-300"></div>

        <?php if ($googleOn): ?>
        <a href="/teknotools/api/auth-google.php?lang=<?php echo tkt_e($lang); ?>&next=<?php echo tkt_e(rawurlencode($nextParam)); ?>" class="tkt-btn-secondary w-full min-h-[44px] justify-center text-sm">
            <?php echo tkt_icon('globe', 'w-4 h-4 text-brand-600 dark:text-brand-400'); ?>
            <span><?php echo tkt_e($isId ? 'Masuk dengan Google (1-Klik)' : 'Continue with Google (1-Click)'); ?></span>
        </a>
        <div class="flex items-center gap-3 text-[11px] text-slate-400">
            <span class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></span>
            <span><?php echo tkt_e($isId ? 'atau dengan email' : 'or with email'); ?></span>
            <span class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></span>
        </div>
        <?php endif; ?>

        <form id="tkt-auth-page-form" data-auth-mode="<?php echo tkt_e($isReg ? 'register' : 'login'); ?>" data-next-url="<?php echo tkt_e($nextParam); ?>" class="space-y-4">
            <?php if ($isReg): ?>
            <div class="space-y-1.5">
                <label for="auth-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Nama Lengkap' : 'Full Name'); ?></label>
                <input id="auth-name" type="text" required minlength="2" maxlength="60" autocomplete="name" class="tkt-input min-h-[44px]" placeholder="<?php echo tkt_e($isId ? 'Contoh: Budi Santoso' : 'e.g. Alex Morgan'); ?>">
            </div>
            <?php endif; ?>

            <div class="space-y-1.5">
                <label for="auth-email" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Email</label>
                <input id="auth-email" type="email" required maxlength="190" autocomplete="email" class="tkt-input min-h-[44px]" placeholder="nama@email.com">
            </div>

            <div class="space-y-1.5">
                <label for="auth-password" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Password</label>
                <input id="auth-password" type="password" required minlength="8" maxlength="72" autocomplete="<?php echo $isReg ? 'new-password' : 'current-password'; ?>" class="tkt-input min-h-[44px]" placeholder="<?php echo tkt_e($isId ? 'Minimal 8 karakter' : 'Minimum 8 characters'); ?>">
            </div>

            <button type="submit" id="auth-submit-btn" class="tkt-btn-primary w-full min-h-[44px] justify-center text-sm">
                <?php echo tkt_e($isReg ? $t['auth_btn_register'] : $t['auth_btn_login']); ?>
            </button>
        </form>

        <p class="text-center text-xs text-slate-600 dark:text-slate-400 pt-1">
            <?php echo tkt_e($isReg ? ($isId ? 'Sudah punya akun?' : 'Already have an account?') : ($isId ? 'Belum punya akun?' : 'New to TeknoTools?')); ?>
            <a href="<?php echo tkt_e($altAuthUrl); ?>" class="font-bold text-brand-600 dark:text-brand-400 hover:underline">
                <?php echo tkt_e($isReg ? $t['nav_login'] : $t['nav_register']); ?>
            </a>
        </p>
    </div>
</div>
