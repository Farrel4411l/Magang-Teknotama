/* ==========================================================================
   KasirKu POS v2.0 — Store Branch & System Selector Controller (pilih-sistem.php)
   Fixes t() $-replacement (AUD-17), adds Escape + focus handling (AUD-18),
   and wires multi-branch switching/creation (AUD-06).
   ========================================================================== */

(function () {
  "use strict";

  const shared = window.KasirKuShared;
  const $ = (id) => document.getElementById(id);

  const SYS_I18N = {
    id: {
      "sys.docTitle": "Pilih Sistem Kasir — KasirKu POS",
      "theme.toggleTitle": "Ganti Tema Terang / Gelap",
      "auth.logoutTitle": "Keluar / Logout",
      "auth.logoutConfirmTitle": "Keluar dari Akun",
      "auth.logoutConfirmMsg": "Yakin ingin keluar ke halaman login?",
      "auth.logoutBtnOk": "Ya, Keluar",
      "common.cancel": "Batal",
      "sys.greeting": "Halo, {name}",
      "sys.title": "Pilih Sistem Kasir",
      "sys.sub": "Pilih toko aktif dan jenis usaha yang ingin dibuka untuk masuk ke dashboard kasir.",
      "sys.storeLabel": "Toko / Cabang Aktif",
      "sys.createStoreBtn": "+ Cabang Baru",
      "sys.createStoreTitle": "Buat Cabang Toko Baru",
      "sys.newStoreName": "Nama Toko / Cabang",
      "sys.newStorePlaceholder": "Contoh: Cabang Sudirman",
      "sys.createStoreSubmit": "Buat Toko",
      "sys.createStoreErr": "Gagal membuat cabang toko baru. Pastikan nama minimal 2 karakter.",
      "sys.role.owner": "Pemilik Toko",
      "sys.role.admin": "Admin Toko",
      "sys.role.cashier": "Kasir Aktif",
      "sys.cafe.badge": "Makanan & Minuman",
      "sys.cafe.title": "Kasir Makanan",
      "sys.cafe.desc": "Untuk kafe, resto & warung dengan katalog makanan, minuman, kategori, stok, dan nama pelanggan.",
      "sys.cafe.f1": "Menu Makanan & Minuman",
      "sys.cafe.f2": "Nama Pelanggan",
      "sys.cafe.f3": "Kontrol Stok",
      "sys.openCafe": "Buka Kasir Makanan",
      "sys.retail.badge": "Minimarket & Ritel",
      "sys.retail.title": "Kasir Barang",
      "sys.retail.desc": "Untuk minimarket & toko barang harian dengan stok ritel cepat tanpa input nama pelanggan.",
      "sys.retail.f1": "Barang Ritel & SKU",
      "sys.retail.f2": "Tanpa Nama Pelanggan",
      "sys.retail.f3": "Stok Barang Ritel",
      "sys.openRetail": "Buka Kasir Barang"
    },
    en: {
      "sys.docTitle": "Select Cashier System — KasirKu POS",
      "theme.toggleTitle": "Switch Light / Dark Theme",
      "auth.logoutTitle": "Sign Out / Logout",
      "auth.logoutConfirmTitle": "Sign Out",
      "auth.logoutConfirmMsg": "Are you sure you want to sign out to the login screen?",
      "auth.logoutBtnOk": "Yes, Sign Out",
      "common.cancel": "Cancel",
      "sys.greeting": "Hello, {name}",
      "sys.title": "Select Cashier System",
      "sys.sub": "Choose your active store branch and business mode before entering the POS dashboard.",
      "sys.storeLabel": "Active Store / Branch",
      "sys.createStoreBtn": "+ New Branch",
      "sys.createStoreTitle": "Create New Store Branch",
      "sys.newStoreName": "Store / Branch Name",
      "sys.newStorePlaceholder": "Example: Downtown Branch",
      "sys.createStoreSubmit": "Create Store",
      "sys.createStoreErr": "Failed to create store branch. Name must be at least 2 characters.",
      "sys.role.owner": "Store Owner",
      "sys.role.admin": "Store Admin",
      "sys.role.cashier": "Active Cashier",
      "sys.cafe.badge": "Food & Beverage",
      "sys.cafe.title": "Food POS",
      "sys.cafe.desc": "Built for cafes, restaurants & eateries with menu items, categories, stock control, and customer names.",
      "sys.cafe.f1": "Food & Drink Menu",
      "sys.cafe.f2": "Customer Name",
      "sys.cafe.f3": "Stock Control",
      "sys.openCafe": "Open Food POS",
      "sys.retail.badge": "Minimarket & Retail",
      "sys.retail.title": "Retail Store POS (Minimarket)",
      "sys.retail.desc": "Tailored for minimarkets & retail goods with fast checkout and no customer name input.",
      "sys.retail.f1": "Retail Goods & SKU",
      "sys.retail.f2": "No Customer Name",
      "sys.retail.f3": "Retail Stock Control",
      "sys.openRetail": "Open Retail POS"
    }
  };

  let currentLang = "id";
  let authUser = null;
  let lastFocusedEl = null;

  const dom = {
    sysUserAvatar: $("sysUserAvatar"),
    sysUserName: $("sysUserName"),
    sysUserRole: $("sysUserRole"),
    sysGreetingBadge: $("sysGreetingBadge"),
    sysLangSwitch: $("sysLangSwitch"),
    sysThemeBtn: $("sysThemeBtn"),
    sysThemeIconSun: $("sysThemeIconSun"),
    sysThemeIconMoon: $("sysThemeIconMoon"),
    sysLogoutBtn: $("sysLogoutBtn"),
    storeSwitchBar: $("storeSwitchBar"),
    storeSelectDropdown: $("storeSelectDropdown"),
    createStoreBtn: $("createStoreBtn"),
    createStoreModal: $("createStoreModal"),
    createStoreCloseBtn: $("createStoreCloseBtn"),
    createStoreCancelBtn: $("createStoreCancelBtn"),
    createStoreForm: $("createStoreForm"),
    createStoreError: $("createStoreError"),
    newStoreNameInput: $("newStoreNameInput"),
    createStoreSubmitBtn: $("createStoreSubmitBtn"),
    selectModeCafe: $("selectModeCafe"),
    selectModeRetail: $("selectModeRetail"),
    sysConfirmModal: $("sysConfirmModal"),
    sysConfirmCloseBtn: $("sysConfirmCloseBtn"),
    sysConfirmCancelBtn: $("sysConfirmCancelBtn"),
    sysConfirmOkBtn: $("sysConfirmOkBtn")
  };

  function t(key, vars = null) {
    const dict = SYS_I18N[currentLang] || SYS_I18N.id;
    let text = dict[key] ?? SYS_I18N.id[key] ?? key;
    if (vars && typeof text === "string") {
      Object.entries(vars).forEach(([k, v]) => {
        text = text.replace(new RegExp(`\\{${k}\\}`, "g"), () => String(v ?? ""));
      });
    }
    return text;
  }

  function applyTheme(theme) {
    shared.setTheme(theme);
    shared.applyThemeToDocument(theme, [
      { sun: dom.sysThemeIconSun, moon: dom.sysThemeIconMoon }
    ]);
  }

  function syncUserUI() {
    if (!authUser) return;
    const displayName = authUser.displayName || authUser.username || "Kasir";
    const storeRole = shared.getStoreRole();
    const roleKey = storeRole === "owner" ? "sys.role.owner" : (storeRole === "admin" ? "sys.role.admin" : "sys.role.cashier");
    if (dom.sysUserAvatar) dom.sysUserAvatar.textContent = Array.from(displayName.trim())[0]?.toUpperCase() || "K";
    if (dom.sysUserName) dom.sysUserName.textContent = displayName;
    if (dom.sysUserRole) dom.sysUserRole.textContent = t(roleKey);
    if (dom.sysGreetingBadge) dom.sysGreetingBadge.textContent = t("sys.greeting", { name: displayName });
    if (dom.createStoreBtn) dom.createStoreBtn.classList.toggle("hidden", storeRole !== "owner");
  }

  function renderStoresDropdown() {
    if (!dom.storeSelectDropdown) return;
    const stores = shared.getStores();
    const activeId = shared.getActiveStoreId();
    dom.storeSelectDropdown.textContent = "";
    stores.forEach((st) => {
      const opt = document.createElement("option");
      opt.value = st.id;
      opt.textContent = st.name;
      if (st.id === activeId) opt.selected = true;
      dom.storeSelectDropdown.appendChild(opt);
    });
    if (dom.storeSwitchBar) dom.storeSwitchBar.classList.toggle("hidden", stores.length === 0);
  }

  function syncActiveModeHighlight() {
    const activeMode = shared.getPosMode();
    [dom.selectModeCafe, dom.selectModeRetail].forEach((card) => {
      if (!card) return;
      const isSelected = Boolean(activeMode && card.dataset.posMode === activeMode);
      card.classList.toggle("active", isSelected);
      card.setAttribute("aria-pressed", isSelected ? "true" : "false");
    });
  }

  function applyLanguage(lang, persist = true) {
    currentLang = lang === "en" ? "en" : "id";
    if (persist) shared.setLang(currentLang);

    document.documentElement.lang = currentLang;
    document.title = t("sys.docTitle");

    if (dom.sysLangSwitch) {
      dom.sysLangSwitch.querySelectorAll("[data-lang]").forEach((btn) => {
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

    syncUserUI();
  }

  function openSimpleModal(el, focusEl) {
    if (!el) return;
    lastFocusedEl = document.activeElement;
    el.classList.remove("hidden");
    if (focusEl && typeof focusEl.focus === "function") {
      setTimeout(() => focusEl.focus(), 30);
    }
  }

  function closeSimpleModal(el) {
    if (!el || el.classList.contains("hidden")) return;
    el.classList.add("hidden");
    if (lastFocusedEl && typeof lastFocusedEl.focus === "function") {
      lastFocusedEl.focus();
      lastFocusedEl = null;
    }
  }

  async function chooseSystemMode(mode) {
    if (!shared.VALID_POS_MODES.includes(mode)) return;
    const res = await shared.selectPosMode(mode);
    if (!res || !res.ok) {
      shared.navigateTo("login.php", true);
      return;
    }
    shared.navigateTo("kasir.php", false);
  }

  async function handleStoreChange() {
    const nextId = dom.storeSelectDropdown.value;
    if (!nextId) return;
    const res = await shared.selectStore(nextId);
    if (res && res.ok) {
      renderStoresDropdown();
      syncUserUI();
    } else if (res && res.status === 401) {
      shared.navigateTo("login.php", true);
    }
  }

  async function handleCreateStore(e) {
    e.preventDefault();
    const name = dom.newStoreNameInput.value.trim();
    if (name.length < 2) {
      dom.createStoreError.textContent = t("sys.createStoreErr");
      dom.createStoreError.classList.remove("hidden");
      return;
    }
    dom.createStoreSubmitBtn.disabled = true;
    dom.createStoreError.classList.add("hidden");
    try {
      const res = await shared.createStore({ name });
      if (!res || !res.ok) {
        dom.createStoreError.textContent = (res && res.data && res.data.error) || t("sys.createStoreErr");
        dom.createStoreError.classList.remove("hidden");
        return;
      }
      dom.createStoreForm.reset();
      renderStoresDropdown();
      syncUserUI();
      closeSimpleModal(dom.createStoreModal);
    } finally {
      dom.createStoreSubmitBtn.disabled = false;
    }
  }

  async function performLogout() {
    await shared.logoutUser();
    closeSimpleModal(dom.sysConfirmModal);
    shared.navigateTo("login.php", true);
  }

  function bindEvents() {
    if (dom.sysThemeBtn) {
      dom.sysThemeBtn.addEventListener("click", () => {
        applyTheme(document.body.getAttribute("data-theme") === "dark" ? "light" : "dark");
      });
    }

    if (dom.sysLangSwitch) {
      dom.sysLangSwitch.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-lang]");
        if (!btn || !btn.dataset.lang) return;
        applyLanguage(btn.dataset.lang, true);
      });
    }

    [dom.selectModeCafe, dom.selectModeRetail].forEach((card) => {
      if (!card) return;
      card.addEventListener("click", () => chooseSystemMode(card.dataset.posMode));
    });

    if (dom.storeSelectDropdown) dom.storeSelectDropdown.addEventListener("change", handleStoreChange);
    if (dom.createStoreBtn) {
      dom.createStoreBtn.addEventListener("click", () => {
        dom.createStoreError.classList.add("hidden");
        dom.createStoreForm.reset();
        openSimpleModal(dom.createStoreModal, dom.newStoreNameInput);
      });
    }
    if (dom.createStoreCloseBtn) dom.createStoreCloseBtn.addEventListener("click", () => closeSimpleModal(dom.createStoreModal));
    if (dom.createStoreCancelBtn) dom.createStoreCancelBtn.addEventListener("click", () => closeSimpleModal(dom.createStoreModal));
    if (dom.createStoreForm) dom.createStoreForm.addEventListener("submit", handleCreateStore);
    if (dom.createStoreModal) {
      dom.createStoreModal.addEventListener("click", (e) => {
        if (e.target === dom.createStoreModal) closeSimpleModal(dom.createStoreModal);
      });
    }

    if (dom.sysLogoutBtn) dom.sysLogoutBtn.addEventListener("click", () => openSimpleModal(dom.sysConfirmModal, dom.sysConfirmCancelBtn));
    if (dom.sysConfirmCloseBtn) dom.sysConfirmCloseBtn.addEventListener("click", () => closeSimpleModal(dom.sysConfirmModal));
    if (dom.sysConfirmCancelBtn) dom.sysConfirmCancelBtn.addEventListener("click", () => closeSimpleModal(dom.sysConfirmModal));
    if (dom.sysConfirmOkBtn) dom.sysConfirmOkBtn.addEventListener("click", performLogout);

    if (dom.sysConfirmModal) {
      dom.sysConfirmModal.addEventListener("click", (e) => {
        if (e.target === dom.sysConfirmModal) closeSimpleModal(dom.sysConfirmModal);
      });
    }

    // Keyboard Escape handler closes topmost open modal (AUD-18)
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        if (dom.createStoreModal && !dom.createStoreModal.classList.contains("hidden")) {
          closeSimpleModal(dom.createStoreModal);
        } else if (dom.sysConfirmModal && !dom.sysConfirmModal.classList.contains("hidden")) {
          closeSimpleModal(dom.sysConfirmModal);
        }
      }
    });

    shared.bindRipple(".btn, .btn-icon-ghost, .system-card");
  }

  async function init() {
    await shared.bootstrapSession();
    authUser = shared.getAuthSession();
    if (!authUser) {
      shared.navigateTo("login.php", true);
      return;
    }

    applyTheme(shared.getTheme());
    applyLanguage(shared.getLang(), false);
    renderStoresDropdown();
    syncActiveModeHighlight();
    bindEvents();
  }

  document.addEventListener("DOMContentLoaded", init);
})();
