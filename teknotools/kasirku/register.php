<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Account Registration Page
 */

require_once __DIR__ . '/bootstrap.php';

kasirkuSendSecurityHeaders(false);
kasirkuInitSession();
kasirkuRedirectIfAuthenticated();

$hasUsers = false;
$registrationOpen = false;
$dbError = false;
try {
    $pdo = kasirkuGetDb();
    $hasUsers = kasirkuCountUsers($pdo) > 0;
    $registrationOpen = kasirkuIsRegistrationOpen($pdo);
} catch (Throwable $e) {
    error_log('[KasirKu][register.php] ' . $e->getMessage());
    $dbError = true;
}

$bootPayload = [
    'csrfToken' => kasirkuCsrfToken(),
    'hasUsers' => $hasUsers,
    'registrationOpen' => $registrationOpen,
    'dbError' => $dbError,
    'user' => null,
    'posMode' => null,
    'flash' => null,
];

kasirkuRenderHeadMeta('Buat Akun — KasirKu POS', 'auth.css');
?>
<body>
  <section id="registerScreen" class="gate-screen" aria-label="Halaman Buat Akun">
    <div class="gate-topbar">
      <div class="gate-brand">
        <?= kasirkuRenderBrandIcon() ?>
        <div class="brand-text">
          <h1>KasirKu POS</h1>
          <span>Point of Sale</span>
        </div>
      </div>

      <div class="gate-topbar-actions">
        <?= kasirkuRenderLangSwitch('regLangSwitch') ?>
        <?= kasirkuRenderThemeButton('regThemeBtn', 'regThemeIconSun', 'regThemeIconMoon') ?>
      </div>
    </div>

    <div class="gate-center">
      <div class="gate-card auth-card">
        <div class="auth-header">
          <div class="auth-hero-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="8.5" cy="7" r="4"></circle>
              <line x1="20" y1="8" x2="20" y2="14"></line>
              <line x1="23" y1="11" x2="17" y2="11"></line>
            </svg>
          </div>
          <h2 data-i18n="reg.title">Buat Akun Baru</h2>
          <p class="section-sub" data-i18n="reg.sub">Daftar akun baru untuk masuk ke sistem kasir.</p>
        </div>

        <div id="regDbError" class="auth-error<?= $dbError ? '' : ' hidden' ?>" role="alert" data-i18n="err.serverDb">Server database sedang mengalami gangguan atau belum dikonfigurasi. Periksa koneksi database.</div>
        <div id="regClosedMsg" class="auth-info<?= (!$dbError && !$registrationOpen) ? '' : ' hidden' ?>" role="status" data-i18n="reg.errClosed">Pendaftaran akun baru ditutup. Hubungi pemilik toko untuk dibuatkan akun kasir.</div>
        <div id="regErrorMsg" class="auth-error hidden" role="alert"></div>

        <form id="registerForm" class="gate-form<?= ($dbError || !$registrationOpen) ? ' hidden' : '' ?>" method="post" action="api.php?action=register">
          <div class="form-group">
            <label for="regFullName" data-i18n="reg.fullNameLabel">Nama Lengkap</label>
            <input id="regFullName" name="fullName" type="text" required autocomplete="name" maxlength="50" placeholder="Masukkan nama lengkap" data-i18n-placeholder="reg.fullNamePlaceholder" />
          </div>

          <div class="form-group">
            <label for="regUsername" data-i18n="reg.usernameLabel">Username</label>
            <input id="regUsername" name="username" type="text" required autocomplete="username" maxlength="30" placeholder="Masukkan username" data-i18n-placeholder="reg.usernamePlaceholder" />
          </div>

          <div class="form-group">
            <label for="regPassword" data-i18n="reg.passwordLabel">Password</label>
            <div class="password-field">
              <input id="regPassword" name="password" type="password" required minlength="8" autocomplete="new-password" maxlength="72" placeholder="Minimal 8 karakter" data-i18n-placeholder="reg.passwordPlaceholder" />
              <button id="toggleRegPwdBtn" class="password-toggle-btn" type="button" title="Tampilkan / sembunyikan password" data-i18n-title="reg.togglePwdTitle" aria-label="Toggle Password">
                <svg id="regPwdEyeShow" class="hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
                <svg id="regPwdEyeHide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                  <line x1="1" y1="1" x2="23" y2="23"></line>
                </svg>
              </button>
            </div>
          </div>

          <div class="form-group">
            <label for="regConfirmPassword" data-i18n="reg.confirmLabel">Konfirmasi Password</label>
            <div class="password-field">
              <input id="regConfirmPassword" name="confirmPassword" type="password" required minlength="8" autocomplete="new-password" maxlength="72" placeholder="Ulangi password" data-i18n-placeholder="reg.confirmPlaceholder" />
              <button id="toggleRegConfirmBtn" class="password-toggle-btn" type="button" title="Tampilkan / sembunyikan password" data-i18n-title="reg.togglePwdTitle" aria-label="Toggle Confirm Password">
                <svg id="regConfirmEyeShow" class="hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
                <svg id="regConfirmEyeHide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                  <line x1="1" y1="1" x2="23" y2="23"></line>
                </svg>
              </button>
            </div>
          </div>

          <button id="regSubmitBtn" class="btn btn-primary btn-block" type="submit" data-i18n="reg.submitBtn">Buat Akun</button>
        </form>

        <div class="auth-switch-row">
          <span data-i18n="reg.haveAccount">Sudah punya akun?</span>
          <a id="goLoginLink" href="login.php" class="auth-switch-link" data-i18n="reg.loginLink">Masuk</a>
        </div>
      </div>
    </div>
  </section>

  <?php kasirkuRenderBootScript($bootPayload); ?>
  <script src="shared.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="register.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
</body>
</html>
