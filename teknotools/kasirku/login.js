/* ==========================================================================
   KasirKu POS v2.0 — Login Page Logic (login.php)
   ========================================================================== */

(function () {
  "use strict";

  const shared = window.KasirKuShared;
  const $ = (id) => document.getElementById(id);

  const AUTH_I18N = {
    id: {
      "auth.docTitle": "Login — KasirKu POS",
      "theme.toggleTitle": "Ganti Tema Terang / Gelap",
      "auth.title": "Masuk ke KasirKu POS",
      "auth.sub": "Login untuk memilih sistem kasir dan membuka dashboard kasir.",
      "auth.usernameLabel": "Username",
      "auth.usernamePlaceholder": "Masukkan username",
      "auth.passwordLabel": "Password",
      "auth.passwordPlaceholder": "Masukkan password",
      "auth.togglePwdTitle": "Tampilkan / sembunyikan password",
      "auth.submitBtn": "Masuk ke Sistem",
      "auth.noAccount": "Belum punya akun?",
      "auth.registerLink": "Buat Akun",
      "auth.registeredSuccess": "Akun berhasil dibuat. Silakan masuk dengan akun Anda.",
      "auth.firstSetupInfo": "Belum ada akun terdaftar. Klik \"Buat Akun\" di bawah untuk membuat akun pemilik pertama.",
      "auth.invalidErr": "Username atau password salah. Silakan periksa kembali.",
      "auth.accountDisabled": "Akun Anda telah dinonaktifkan oleh pemilik toko.",
      "auth.rateLimited": "Terlalu banyak percobaan gagal. Silakan tunggu beberapa menit lalu coba lagi.",
      "err.serverDb": "Server database sedang mengalami gangguan atau belum dikonfigurasi. Periksa koneksi database.",
      "err.network": "Gagal terhubung ke server PHP. Pastikan koneksi atau server aktif.",
      "err.csrfInvalid": "Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.",
      "err.forbiddenRole": "Akses ditolak oleh server."
    },
    en: {
      "auth.docTitle": "Sign In — KasirKu POS",
      "theme.toggleTitle": "Switch Light / Dark Theme",
      "auth.title": "Sign in to KasirKu POS",
      "auth.sub": "Log in to choose a cashier system and open your POS workspace.",
      "auth.usernameLabel": "Username",
      "auth.usernamePlaceholder": "Enter username",
      "auth.passwordLabel": "Password",
      "auth.passwordPlaceholder": "Enter password",
      "auth.togglePwdTitle": "Show / hide password",
      "auth.submitBtn": "Sign In",
      "auth.noAccount": "Don't have an account?",
      "auth.registerLink": "Create Account",
      "auth.registeredSuccess": "Account created successfully. Please sign in.",
      "auth.firstSetupInfo": "No accounts registered yet. Click \"Create Account\" below to register the first owner account.",
      "auth.invalidErr": "Incorrect username or password. Please try again.",
      "auth.accountDisabled": "Your account has been deactivated by the store owner.",
      "auth.rateLimited": "Too many failed attempts. Please wait a few minutes and try again.",
      "err.serverDb": "Database server error or misconfiguration. Please verify database connectivity.",
      "err.network": "Failed to connect to PHP server. Please check your connection and try again.",
      "err.csrfInvalid": "Page session expired. Please refresh the page and try again.",
      "err.forbiddenRole": "Access denied by server."
    }
  };

  let currentLang = "id";
  let lastErrorKey = "";

  const dom = {
    authLangSwitch: $("authLangSwitch"),
    authThemeBtn: $("authThemeBtn"),
    authThemeIconSun: $("authThemeIconSun"),
    authThemeIconMoon: $("authThemeIconMoon"),
    loginDbError: $("loginDbError"),
    loginSetupInfo: $("loginSetupInfo"),
    loginSuccessMsg: $("loginSuccessMsg"),
    loginErrorMsg: $("loginErrorMsg"),
    loginForm: $("loginForm"),
    loginUsername: $("loginUsername"),
    loginPassword: $("loginPassword"),
    toggleLoginPwdBtn: $("toggleLoginPwdBtn"),
    loginPwdEyeShow: $("loginPwdEyeShow"),
    loginPwdEyeHide: $("loginPwdEyeHide"),
    loginSubmitBtn: $("loginSubmitBtn"),
    authSwitchRow: $("authSwitchRow")
  };

  function t(key) {
    const dict = AUTH_I18N[currentLang] || AUTH_I18N.id;
    return dict[key] ?? AUTH_I18N.id[key] ?? key;
  }

  function applyTheme(theme) {
    shared.setTheme(theme);
    shared.applyThemeToDocument(theme, [
      { sun: dom.authThemeIconSun, moon: dom.authThemeIconMoon }
    ]);
  }

  function applyLanguage(lang, persist = true) {
    currentLang = lang === "en" ? "en" : "id";
    if (persist) shared.setLang(currentLang);

    document.documentElement.lang = currentLang;
    document.title = t("auth.docTitle");

    if (dom.authLangSwitch) {
      dom.authLangSwitch.querySelectorAll("[data-lang]").forEach((btn) => {
        const active = btn.dataset.lang === currentLang;
        btn.classList.toggle("active", active);
        btn.setAttribute("aria-pressed", active ? "true" : "false");
      });
    }

    document.querySelectorAll("[data-i18n]").forEach((el) => {
      el.textContent = t(el.dataset.i18n);
    });
    document.querySelectorAll("[data-i18n-placeholder]").forEach((el) => {
      el.placeholder = t(el.dataset.i18nPlaceholder);
    });
    document.querySelectorAll("[data-i18n-title]").forEach((el) => {
      el.title = t(el.dataset.i18nTitle);
    });

    if (dom.loginErrorMsg && !dom.loginErrorMsg.classList.contains("hidden")) {
      dom.loginErrorMsg.textContent = t(lastErrorKey || "auth.invalidErr");
    }
    if (dom.loginSuccessMsg && !dom.loginSuccessMsg.classList.contains("hidden")) {
      dom.loginSuccessMsg.textContent = t("auth.registeredSuccess");
    }
    if (dom.loginSetupInfo && !dom.loginSetupInfo.classList.contains("hidden")) {
      dom.loginSetupInfo.textContent = t("auth.firstSetupInfo");
    }
  }

  function clearLoginError() {
    lastErrorKey = "";
    if (!dom.loginErrorMsg) return;
    dom.loginErrorMsg.textContent = "";
    dom.loginErrorMsg.classList.add("hidden");
  }

  function hideSuccessMsg() {
    if (!dom.loginSuccessMsg) return;
    dom.loginSuccessMsg.textContent = "";
    dom.loginSuccessMsg.classList.add("hidden");
  }

  async function handleLoginSubmit(e) {
    e.preventDefault();
    if (shared.hasDbError()) return;
    hideSuccessMsg();
    const username = dom.loginUsername.value.trim().toLowerCase();
    const password = dom.loginPassword.value;

    if (dom.loginSubmitBtn) dom.loginSubmitBtn.disabled = true;
    try {
      const res = await shared.loginUser({ username, password });
      if (!res || !res.ok) {
        lastErrorKey = (res && res.errorKey) || "auth.invalidErr";
        if (dom.loginErrorMsg) {
          dom.loginErrorMsg.textContent = t(lastErrorKey);
          dom.loginErrorMsg.classList.remove("hidden");
        }
        dom.loginPassword.focus();
        dom.loginPassword.select();
        return;
      }

      clearLoginError();
      dom.loginPassword.value = "";
      shared.navigateTo("pilih-sistem.php", true);
    } finally {
      if (dom.loginSubmitBtn && !shared.hasDbError()) dom.loginSubmitBtn.disabled = false;
    }
  }

  function bindEvents() {
    if (dom.authThemeBtn) {
      dom.authThemeBtn.addEventListener("click", () => {
        applyTheme(document.body.getAttribute("data-theme") === "dark" ? "light" : "dark");
      });
    }

    if (dom.authLangSwitch) {
      dom.authLangSwitch.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-lang]");
        if (!btn || !btn.dataset.lang) return;
        applyLanguage(btn.dataset.lang, true);
      });
    }

    if (dom.loginForm) dom.loginForm.addEventListener("submit", handleLoginSubmit);
    if (dom.toggleLoginPwdBtn) {
      dom.toggleLoginPwdBtn.addEventListener("click", () => {
        shared.togglePasswordField(dom.loginPassword, dom.loginPwdEyeShow, dom.loginPwdEyeHide);
      });
    }
    if (dom.loginUsername) dom.loginUsername.addEventListener("input", clearLoginError);
    if (dom.loginPassword) dom.loginPassword.addEventListener("input", clearLoginError);

    shared.bindRipple(".btn, .btn-icon-ghost");
  }

  async function init() {
    await shared.bootstrapSession({ consumeFlash: true });
    if (shared.getAuthSession()) {
      shared.navigateTo(shared.getPosMode() ? "kasir.php" : "pilih-sistem.php", true);
      return;
    }

    applyTheme(shared.getTheme());
    applyLanguage(shared.getLang(), false);
    bindEvents();

    if (shared.hasDbError()) {
      if (dom.loginSetupInfo) dom.loginSetupInfo.classList.add("hidden");
      if (dom.authSwitchRow) dom.authSwitchRow.classList.add("hidden");
      return;
    }

    if (dom.authSwitchRow) {
      dom.authSwitchRow.classList.toggle("hidden", !shared.isRegistrationOpen());
    }

    const flash = shared.consumeAuthFlash();
    if (flash && flash.type === "registered") {
      if (dom.loginSuccessMsg) {
        dom.loginSuccessMsg.textContent = t("auth.registeredSuccess");
        dom.loginSuccessMsg.classList.remove("hidden");
      }
      if (dom.loginUsername && flash.username) dom.loginUsername.value = flash.username;
      if (dom.loginPassword) dom.loginPassword.focus();
    } else {
      if (!shared.hasAnyUsers() && dom.loginSetupInfo) {
        dom.loginSetupInfo.textContent = t("auth.firstSetupInfo");
        dom.loginSetupInfo.classList.remove("hidden");
      }
      if (dom.loginUsername) dom.loginUsername.focus();
    }
  }

  document.addEventListener("DOMContentLoaded", init);
})();
