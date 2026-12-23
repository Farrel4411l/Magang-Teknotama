/* ==========================================================================
   KasirKu POS v2.0 — Workspace Entrypoint & Shell Coordinator
   ========================================================================== */

(function (global) {
  "use strict";

  const App = (global.KasirKuApp = global.KasirKuApp || {});
  const shared = global.KasirKuShared;

  function applyTheme(theme) {
    const iconPairs = [
      { sun: App.dom.themeIconSun, moon: App.dom.themeIconMoon },
      { sun: App.dom.setupThemeIconSun, moon: App.dom.setupThemeIconMoon }
    ];
    shared.setTheme(theme);
    shared.applyThemeToDocument(theme, iconPairs);
  }

  function updateClock() {
    App.dom.liveClock.textContent = new Date().toLocaleString(App.getLocale(), {
      weekday: "long", day: "2-digit", month: "long", year: "numeric",
      hour: "2-digit", minute: "2-digit", second: "2-digit"
    });
  }

  function applyRoleVisibility() {
    const canManage = App.canManageStore();
    document.querySelectorAll(".manager-only").forEach((el) => {
      el.classList.toggle("role-hidden", !canManage);
    });
  }

  function applyModeUI() {
    const retail = App.isRetailMode();
    App.dom.cartCustomerBox.classList.toggle("hidden", retail);
    App.dom.setShowCustomerBox.classList.toggle("hidden", retail);
    App.dom.setupShowCustomerBox.classList.toggle("hidden", retail);
    App.dom.histCustomerTh.classList.toggle("hidden", retail);
    App.dom.histSearchInput.placeholder = retail ? App.t("hist.searchRetailPlaceholder") : App.t("hist.searchPlaceholder");
    App.dom.pageTitle.textContent = App.t(`view.${App.state.currentView}`);
  }

  function syncBrandingUI() {
    const modeKey = App.state.posMode || "cafe";
    const configuredName = String(App.state.settings.storeName || "").trim();
    const storeName = configuredName || App.t("common.unsetStore");
    App.dom.sidebarStoreName.textContent = storeName;
    App.dom.sidebarModeLabel.textContent = App.t(`mode.${modeKey}.name`);
    App.dom.activeModeBadge.textContent = App.t(`mode.${modeKey}.short`);
    App.dom.activeModeBadge.dataset.posMode = modeKey;
    App.dom.setupModeBadge.textContent = App.t(`mode.${modeKey}.short`);
    App.dom.setupModeBadge.dataset.posMode = modeKey;
    document.title = App.t("app.docTitle", { store: storeName });

    const displayUser = (App.state.authUser && (App.state.authUser.displayName || App.state.authUser.username))
      || App.state.settings.cashierName || "-";
    App.dom.activeCashierLabel.textContent = displayUser;
    App.dom.cashierAvatar.textContent = displayUser !== "-" ? (Array.from(displayUser.trim())[0]?.toUpperCase() || "K") : "K";
    App.dom.activeRoleLabel.textContent = App.t(`role.${App.state.storeRole || "cashier"}`);

    const rate = Number(App.state.settings.taxRate) || 0;
    App.dom.taxRateLabel.textContent = App.t("cart.taxLabel", { rate });
    App.dom.summaryTaxName.textContent = App.t("cart.taxSummaryName", { rate });
    App.dom.taxToggle.checked = App.state.taxEnabled;

    const lowCount = App.state.products.filter((p) => (Number(p.stock) || 0) <= App.STOCK_LOW_THRESHOLD).length;
    App.dom.lowStockBadge.textContent = String(lowCount);
    App.dom.lowStockBadge.classList.toggle("hidden", lowCount === 0);
    App.dom.heldCountBadge.textContent = String(App.state.heldOrders.length);
  }

  function closeMobileOverlays() {
    App.dom.sidebar.classList.remove("open");
    App.dom.cartPanel.classList.remove("open");
    App.dom.sidebarOverlay.classList.remove("open");
  }

  function switchView(viewName) {
    if ((viewName === "reports" || viewName === "settings") && !App.canManageStore()) {
      viewName = "pos";
    }
    App.state.currentView = viewName;
    App.dom.pageTitle.textContent = App.t(`view.${viewName}`);
    document.querySelectorAll(".nav-btn").forEach((btn) => btn.classList.toggle("active", btn.dataset.view === viewName));
    document.querySelectorAll(".view").forEach((sec) => sec.classList.toggle("active", sec.id === `view-${viewName}`));
    closeMobileOverlays();
    App.closeStockSortMenu();

    if (viewName === "pos") { App.renderPOSCatalog(); App.renderCart(); }
    else if (viewName === "products") { App.renderProductsView(); }
    else if (viewName === "history") { App.renderHistoryView(); }
    else if (viewName === "reports") { App.renderReportsView(); }
    else if (viewName === "settings") { App.renderSettingsForm(); }
  }

  function enterPosWorkspace() {
    App.dom.profileSetupScreen.classList.add("hidden");
    App.dom.appShell.classList.remove("hidden");
    applyRoleVisibility();
    switchView("pos");
    setTimeout(() => App.dom.posSearchInput.focus(), 50);
  }

  function applyLanguage(lang, persist = true) {
    App.state.lang = lang === "en" ? "en" : "id";
    if (persist) shared.setLang(App.state.lang);
    document.documentElement.lang = App.state.lang;

    [App.dom.langSwitch, App.dom.setupLangSwitch].forEach((container) => {
      if (!container) return;
      container.querySelectorAll("[data-lang]").forEach((btn) => {
        const active = btn.dataset.lang === App.state.lang;
        btn.classList.toggle("active", active);
        btn.setAttribute("aria-pressed", active ? "true" : "false");
      });
    });

    if (App.dom.prodStockSortHeaderCell) {
      App.dom.prodStockSortHeaderCell.setAttribute("data-mobile-sort-label", App.t("stock.sort.label"));
    }

    document.querySelectorAll("[data-i18n]").forEach((el) => { el.textContent = App.t(el.dataset.i18n); });
    document.querySelectorAll("[data-i18n-placeholder]").forEach((el) => { el.placeholder = App.t(el.dataset.i18nPlaceholder); });
    document.querySelectorAll("[data-i18n-title]").forEach((el) => { el.title = App.t(el.dataset.i18nTitle); });

    updateClock();
    applyModeUI();
    syncBrandingUI();
    App.renderPOSCatalog();
    App.renderCart();
    App.renderProductsView();
    App.renderHistoryPaymentFilter();
    App.renderHistoryTable();
    App.rerenderLastReport();
    App.renderPaymentMethodsSettings();
    if (App.renderStaffList && App.canManageStore()) App.renderStaffList();
    App.renderPayMethodGrid();

    if (!App.dom.paymentModal.classList.contains("hidden")) App.updatePaymentMethodUI();
    if (!App.dom.receiptModal.classList.contains("hidden") && App.state.lastReceiptTx) App.showReceiptModal(App.state.lastReceiptTx);
    if (!App.dom.categoryModal.classList.contains("hidden")) App.renderCategoryManageList();
    if (!App.dom.heldModal.classList.contains("hidden")) App.renderHeldModal();
  }

  function handleSwitchSystem() {
    closeMobileOverlays();
    App.closeAllModals();
    shared.navigateTo("pilih-sistem.php", false);
  }

  function handleLogout() {
    App.askConfirm(
      App.t("auth.logoutConfirmTitle"),
      App.t("auth.logoutConfirmMsg"),
      async () => {
        await shared.logoutUser();
        closeMobileOverlays();
        App.closeAllModals();
        App.showToast(App.t("auth.loggedOutToast"), "info");
        shared.navigateTo("login.php", true);
      },
      App.t("auth.logoutBtnOk")
    );
  }

  function bindGlobalEvents() {
    document.querySelectorAll(".nav-btn").forEach((btn) => btn.addEventListener("click", () => switchView(btn.dataset.view)));
    App.dom.mobileMenuBtn.addEventListener("click", () => { App.dom.sidebar.classList.add("open"); App.dom.sidebarOverlay.classList.add("open"); });
    App.dom.mobileCartBtn.addEventListener("click", () => { App.dom.cartPanel.classList.add("open"); App.dom.sidebarOverlay.classList.add("open"); });
    App.dom.closeCartBtn.addEventListener("click", closeMobileOverlays);
    App.dom.sidebarOverlay.addEventListener("click", closeMobileOverlays);

    const toggleTheme = () => applyTheme(document.body.getAttribute("data-theme") === "dark" ? "light" : "dark");
    App.dom.themeToggleBtn.addEventListener("click", toggleTheme);
    App.dom.setupThemeToggleBtn.addEventListener("click", toggleTheme);

    [App.dom.langSwitch, App.dom.setupLangSwitch].forEach((container) => {
      container.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-lang]");
        if (btn && btn.dataset.lang) applyLanguage(btn.dataset.lang, true);
      });
    });

    App.dom.switchSystemBtn.addEventListener("click", handleSwitchSystem);
    App.dom.logoutBtn.addEventListener("click", handleLogout);
    App.dom.setupLogoutBtn.addEventListener("click", handleLogout);

    document.querySelectorAll("[data-close-modal]").forEach((btn) => {
      btn.addEventListener("click", () => App.closeModal(btn.dataset.closeModal));
    });
    document.querySelectorAll(".modal-backdrop").forEach((backdrop) => {
      backdrop.addEventListener("click", (e) => {
        if (e.target === backdrop) App.closeModal(backdrop.id);
      });
    });

    App.dom.confirmCancelBtn.addEventListener("click", () => { App.closeModal("confirmModal"); App.state.confirmCallback = null; });
    App.dom.confirmOkBtn.addEventListener("click", () => {
      const fn = App.state.confirmCallback;
      App.closeModal("confirmModal");
      App.state.confirmCallback = null;
      if (typeof fn === "function") fn();
    });

    // Stack-based Escape (closes only topmost modal!) & Tab focus trap (AUD-18)
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        if (App.closeTopModal()) {
          e.preventDefault();
          return;
        }
        App.closeStockSortMenu();
        closeMobileOverlays();
      } else if (e.key === "Tab") {
        App.handleFocusTrap(e);
      }
    });

    shared.bindRipple(".btn, .nav-btn, .cat-tab, .btn-icon-ghost, .pay-method-btn, .quick-cash-btn, .btn-text");
  }

  async function init() {
    applyTheme(shared.getTheme());
    await shared.bootstrapSession();

    App.state.authUser = shared.getAuthSession();
    if (!App.state.authUser) { shared.navigateTo("login.php", true); return; }

    App.state.posMode = shared.getPosMode();
    if (!App.state.posMode) { shared.navigateTo("pilih-sistem.php", true); return; }

    const res = await shared.bootstrapPos(App.state.posMode);
    if (!res.ok) {
      App.handleApiError(res);
      return;
    }

    const d = res.data;
    App.state.activeStore = d.store || shared.getActiveStore();
    App.state.storeRole = (d.store && d.store.role) || shared.getStoreRole();
    App.state.todayKey = d.todayKey || App.toLocalDateKey();
    App.state.profileConfigured = Boolean(d.profileConfigured);
    App.state.settings = d.settings || App.state.settings;
    App.state.categories = Array.isArray(d.categories) ? d.categories : [];
    App.state.products = Array.isArray(d.products) ? d.products : [];
    App.state.heldOrders = Array.isArray(d.heldOrders) ? d.heldOrders : [];
    App.state.dailyCapitals = (d.dailyCapitals && typeof d.dailyCapitals === "object") ? d.dailyCapitals : {};
    App.state.recentTransactions = Array.isArray(d.recentTransactions) ? d.recentTransactions : [];
    App.state.taxEnabled = Boolean(App.state.settings.taxDefaultEnabled);

    App.handleSwitchSystem = handleSwitchSystem;
    App.syncBrandingUI = syncBrandingUI;
    App.closeMobileOverlays = closeMobileOverlays;
    App.switchView = switchView;
    App.enterPosWorkspace = enterPosWorkspace;

    bindGlobalEvents();
    App.bindPosEvents();
    App.bindProductEvents();
    App.bindHistoryEvents();
    App.bindReportEvents();
    App.bindSettingsEvents();

    applyRoleVisibility();
    applyLanguage(shared.getLang(), false);

    if (!App.isProfileConfigured()) {
      App.showProfileSetupView();
    } else {
      enterPosWorkspace();
    }

    setInterval(updateClock, 1000);
  }

  document.addEventListener("DOMContentLoaded", init);
})(window);
