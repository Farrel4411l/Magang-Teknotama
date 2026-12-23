<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Login Page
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
    error_log('[KasirKu][login.php] ' . $e->getMessage());
    $dbError = true;
}

$flash = $_SESSION['auth_flash'] ?? null;
if (is_array($flash)) {
    unset($_SESSION['auth_flash']);
} else {
    $flash = null;
}

$bootPayload = [
    'csrfToken' => kasirkuCsrfToken(),
    'hasUsers' => $hasUsers,
    'registrationOpen' => $registrationOpen,
    'dbError' => $dbError,
    'user' => null,
    'posMode' => null,
    'flash' => $flash,
];

kasirkuRenderHeadMeta('Login — KasirKu POS', 'auth.css');
?>
<body>
  <section id="authScreen" class="gate-screen" aria-label="Halaman Login">
    <div class="gate-topbar">
      <div class="gate-brand">
        <?= kasirkuRenderBrandIcon() ?>
        <div class="brand-text">
          <h1>KasirKu POS</h1>
          <span>Point of Sale</span>
        </div>
      </div>

      <div class="gate-topbar-actions">
        <?= kasirkuRenderLangSwitch('authLangSwitch') ?>
        <?= kasirkuRenderThemeButton('authThemeBtn', 'authThemeIconSun', 'authThemeIconMoon') ?>
      </div>
    </div>

    <div class="gate-center">
      <div class="gate-card auth-card">
        <div class="auth-header">
          <div class="auth-hero-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
              <polyline points="10 17 15 12 10 7"></polyline>
              <line x1="15" y1="12" x2="3" y2="12"></line>
            </svg>
          </div>
          <h2 data-i18n="auth.title">Masuk ke KasirKu POS</h2>
          <p class="section-sub" data-i18n="auth.sub">Login untuk memilih sistem kasir dan membuka dashboard kasir.</p>
        </div>

        <div id="loginDbError" class="auth-error<?= $dbError ? '' : ' hidden' ?>" role="alert" data-i18n="err.serverDb">Server database sedang mengalami gangguan atau belum dikonfigurasi. Periksa koneksi database.</div>
        <div id="loginSetupInfo" class="auth-info<?= (!$dbError && !$hasUsers) ? '' : ' hidden' ?>" role="status"></div>
        <div id="loginSuccessMsg" class="auth-success<?= (!$dbError && $flash && ($flash['type'] ?? '') === 'registered') ? '' : ' hidden' ?>" role="status"></div>
        <div id="loginErrorMsg" class="auth-error hidden" role="alert"></div>

        <form id="loginForm" class="gate-form" method="post" action="api.php?action=login">
          <div class="form-group">
            <label for="loginUsername" data-i18n="auth.usernameLabel">Username</label>
            <input id="loginUsername" name="username" type="text" required autocomplete="username" maxlength="40"<?= $dbError ? ' disabled' : '' ?> value="<?= ($flash && !empty($flash['username'])) ? e((string) $flash['username']) : '' ?>" placeholder="Masukkan username" data-i18n-placeholder="auth.usernamePlaceholder" />
          </div>

          <div class="form-group">
            <label for="loginPassword" data-i18n="auth.passwordLabel">Password</label>
            <div class="password-field">
              <input id="loginPassword" name="password" type="password" required autocomplete="current-password" maxlength="72"<?= $dbError ? ' disabled' : '' ?> placeholder="Masukkan password" data-i18n-placeholder="auth.passwordPlaceholder" />
              <button id="toggleLoginPwdBtn" class="password-toggle-btn" type="button" title="Tampilkan / sembunyikan password" data-i18n-title="auth.togglePwdTitle" aria-label="Toggle Password">
                <svg id="loginPwdEyeShow" class="hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
                <svg id="loginPwdEyeHide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                  <line x1="1" y1="1" x2="23" y2="23"></line>
                </svg>
              </button>
            </div>
          </div>

          <button id="loginSubmitBtn" class="btn btn-primary btn-block" type="submit"<?= $dbError ? ' disabled' : '' ?> data-i18n="auth.submitBtn">Masuk ke Sistem</button>
        </form>

        <div id="authSwitchRow" class="auth-switch-row<?= (!$dbError && $registrationOpen) ? '' : ' hidden' ?>">
          <span data-i18n="auth.noAccount">Belum punya akun?</span>
          <a id="goRegisterLink" href="register.php" class="auth-switch-link" data-i18n="auth.registerLink">Buat Akun</a>
        </div>
      </div>
    </div>
  </section>

  <?php kasirkuRenderBootScript($bootPayload); ?>
  <script src="shared.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="login.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
</body>
</html>
