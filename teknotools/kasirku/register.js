/* ==========================================================================
   KasirKu POS v2.0 — Register Page Logic (register.php)
   ========================================================================== */

(function () {
  "use strict";

  const shared = window.KasirKuShared;
  const $ = (id) => document.getElementById(id);

  const REG_I18N = {
    id: {
      "reg.docTitle": "Buat Akun — KasirKu POS",
      "theme.toggleTitle": "Ganti Tema Terang / Gelap",
      "reg.title": "Buat Akun Baru",
      "reg.sub": "Daftar akun baru untuk masuk ke sistem kasir.",
      "reg.fullNameLabel": "Nama Lengkap",
      "reg.fullNamePlaceholder": "Masukkan nama lengkap",
      "reg.usernameLabel": "Username",
      "reg.usernamePlaceholder": "Masukkan username",
      "reg.passwordLabel": "Password",
      "reg.passwordPlaceholder": "Minimal 8 karakter",
      "reg.confirmLabel": "Konfirmasi Password",
      "reg.confirmPlaceholder": "Ulangi password",
      "reg.togglePwdTitle": "Tampilkan / sembunyikan password",
      "reg.submitBtn": "Buat Akun",
      "reg.haveAccount": "Sudah punya akun?",
      "reg.loginLink": "Masuk",
      "reg.errRequired": "Lengkapi semua kolom terlebih dahulu.",
      "reg.errNameShort": "Nama lengkap minimal 2 karakter.",
      "reg.errUsernameFormat": "Username 3-30 karakter (huruf, angka, titik, _ atau - tanpa spasi).",
      "reg.errPwdShort": "Password minimal 8 karakter.",
      "reg.errPwdMismatch": "Konfirmasi password tidak cocok.",
      "reg.errTaken": "Username sudah digunakan, silakan pakai username lain.",
      "reg.errClosed": "Pendaftaran akun baru ditutup. Hubungi pemilik toko untuk dibuatkan akun kasir.",
      "auth.rateLimited": "Terlalu banyak percobaan. Silakan tunggu beberapa menit.",
      "err.serverDb": "Server database sedang mengalami gangguan atau belum dikonfigurasi. Periksa koneksi database.",
      "err.network": "Gagal terhubung ke server PHP. Pastikan koneksi atau server aktif.",
      "err.csrfInvalid": "Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.",
      "err.validation": "Data pendaftaran tidak valid. Periksa kembali isian Anda."
    },
    en: {
      "reg.docTitle": "Create Account — KasirKu POS",
      "theme.toggleTitle": "Switch Light / Dark Theme",
      "reg.title": "Create New Account",
      "reg.sub": "Register a new account to sign in to the POS system.",
      "reg.fullNameLabel": "Full Name",
      "reg.fullNamePlaceholder": "Enter full name",
      "reg.usernameLabel": "Username",
      "reg.usernamePlaceholder": "Enter username",
      "reg.passwordLabel": "Password",
      "reg.passwordPlaceholder": "Minimum 8 characters",
      "reg.confirmLabel": "Confirm Password",
      "reg.confirmPlaceholder": "Re-enter password",
      "reg.togglePwdTitle": "Show / hide password",
      "reg.submitBtn": "Create Account",
      "reg.haveAccount": "Already have an account?",
      "reg.loginLink": "Sign In",
      "reg.errRequired": "Please complete all fields first.",
      "reg.errNameShort": "Full name must be at least 2 characters.",
      "reg.errUsernameFormat": "Username must be 3-30 characters (letters, numbers, ., _, or - with no spaces).",
      "reg.errPwdShort": "Password must be at least 8 characters.",
      "reg.errPwdMismatch": "Password confirmation does not match.",
      "reg.errTaken": "Username is already taken. Please choose another.",
      "reg.errClosed": "Public registration is closed. Please ask the store owner to create a cashier account for you.",
      "auth.rateLimited": "Too many attempts. Please wait a few minutes.",
      "err.serverDb": "Database server error or misconfiguration. Please verify database connectivity.",
      "err.network": "Failed to connect to PHP server. Please check your connection and try again.",
      "err.csrfInvalid": "Page session expired. Please refresh the page and try again.",
      "err.validation": "Invalid registration data. Please review your input."
    }
  };

  let currentLang = "id";
  let lastErrorKey = "";

  const dom = {
    regLangSwitch: $("regLangSwitch"),
    regThemeBtn: $("regThemeBtn"),
    regThemeIconSun: $("regThemeIconSun"),
    regThemeIconMoon: $("regThemeIconMoon"),
    regDbError: $("regDbError"),
    regClosedMsg: $("regClosedMsg"),
    regErrorMsg: $("regErrorMsg"),
    registerForm: $("registerForm"),
    regFullName: $("regFullName"),
    regUsername: $("regUsername"),
    regPassword: $("regPassword"),
    toggleRegPwdBtn: $("toggleRegPwdBtn"),
    regPwdEyeShow: $("regPwdEyeShow"),
    regPwdEyeHide: $("regPwdEyeHide"),
    regConfirmPassword: $("regConfirmPassword"),
    toggleRegConfirmBtn: $("toggleRegConfirmBtn"),
    regConfirmEyeShow: $("regConfirmEyeShow"),
    regConfirmEyeHide: $("regConfirmEyeHide"),
    regSubmitBtn: $("regSubmitBtn")
  };

  function t(key) {
    const dict = REG_I18N[currentLang] || REG_I18N.id;
    return dict[key] ?? REG_I18N.id[key] ?? key;
  }

  function applyTheme(theme) {
    shared.setTheme(theme);
    shared.applyThemeToDocument(theme, [
      { sun: dom.regThemeIconSun, moon: dom.regThemeIconMoon }
    ]);
  }

  function applyLanguage(lang, persist = true) {
    currentLang = lang === "en" ? "en" : "id";
    if (persist) shared.setLang(currentLang);

    document.documentElement.lang = currentLang;
    document.title = t("reg.docTitle");

    if (dom.regLangSwitch) {
      dom.regLangSwitch.querySelectorAll("[data-lang]").forEach((btn) => {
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

    if (lastErrorKey && dom.regErrorMsg && !dom.regErrorMsg.classList.contains("hidden")) {
      dom.regErrorMsg.textContent = t(lastErrorKey);
    }
  }

  function showError(key) {
    lastErrorKey = key;
    if (!dom.regErrorMsg) return;
    dom.regErrorMsg.textContent = t(key);
    dom.regErrorMsg.classList.remove("hidden");
  }

  function clearError() {
    lastErrorKey = "";
    if (!dom.regErrorMsg) return;
    dom.regErrorMsg.textContent = "";
    dom.regErrorMsg.classList.add("hidden");
  }

  async function handleRegisterSubmit(e) {
    e.preventDefault();
    if (shared.hasDbError() || !shared.isRegistrationOpen()) return;

    const fullName = dom.regFullName.value.trim();
    const username = dom.regUsername.value.trim().toLowerCase();
    const password = dom.regPassword.value;
    const confirm = dom.regConfirmPassword.value;

    if (fullName.length < 2) {
      showError("reg.errNameShort");
      dom.regFullName.focus();
      return;
    }
    if (!/^[a-z0-9._-]{3,30}$/.test(username)) {
      showError("reg.errUsernameFormat");
      dom.regUsername.focus();
      return;
    }
    if (password.length < 8) {
      showError("reg.errPwdShort");
      dom.regPassword.focus();
      return;
    }
    if (password !== confirm) {
      showError("reg.errPwdMismatch");
      dom.regConfirmPassword.focus();
      dom.regConfirmPassword.select();
      return;
    }

    if (dom.regSubmitBtn) dom.regSubmitBtn.disabled = true;
    try {
      const res = await shared.registerUser({ fullName, username, password });
      if (!res || !res.ok) {
        showError((res && res.errorKey) || "err.serverDb");
        if (res && res.errorKey === "reg.errTaken") {
          dom.regUsername.focus();
          dom.regUsername.select();
        }
        return;
      }

      clearError();
      dom.registerForm.reset();
      shared.navigateTo("login.php", true);
    } finally {
      if (dom.regSubmitBtn) dom.regSubmitBtn.disabled = false;
    }
  }

  function bindEvents() {
    if (dom.regThemeBtn) {
      dom.regThemeBtn.addEventListener("click", () => {
        applyTheme(document.body.getAttribute("data-theme") === "dark" ? "light" : "dark");
      });
    }

    if (dom.regLangSwitch) {
      dom.regLangSwitch.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-lang]");
        if (!btn || !btn.dataset.lang) return;
        applyLanguage(btn.dataset.lang, true);
      });
    }

    if (dom.registerForm) dom.registerForm.addEventListener("submit", handleRegisterSubmit);
    if (dom.toggleRegPwdBtn) {
      dom.toggleRegPwdBtn.addEventListener("click", () => {
        shared.togglePasswordField(dom.regPassword, dom.regPwdEyeShow, dom.regPwdEyeHide);
      });
    }
    if (dom.toggleRegConfirmBtn) {
      dom.toggleRegConfirmBtn.addEventListener("click", () => {
        shared.togglePasswordField(dom.regConfirmPassword, dom.regConfirmEyeShow, dom.regConfirmEyeHide);
      });
    }

    [dom.regFullName, dom.regUsername, dom.regPassword, dom.regConfirmPassword].forEach((el) => {
      if (el) el.addEventListener("input", clearError);
    });

    shared.bindRipple(".btn, .btn-icon-ghost");
  }

  async function init() {
    await shared.bootstrapSession();
    if (shared.getAuthSession()) {
      shared.navigateTo(shared.getPosMode() ? "kasir.php" : "pilih-sistem.php", true);
      return;
    }

    applyTheme(shared.getTheme());
    applyLanguage(shared.getLang(), false);
    bindEvents();

    if (!shared.hasDbError() && shared.isRegistrationOpen() && dom.regFullName) {
      dom.regFullName.focus();
    }
  }

  document.addEventListener("DOMContentLoaded", init);
})();
