/* ==========================================================================
   KasirKu POS v2.0 — Shared State, DOM Cache, Formatters & Image Helpers
   ========================================================================== */

(function (global) {
  "use strict";

  const App = (global.KasirKuApp = global.KasirKuApp || {});
  const $ = (id) => document.getElementById(id);

  App.TABLE_PAGE_SIZE = 10;
  App.STOCK_LOW_THRESHOLD = 5;

  App.PAYMENT_TYPE_ICONS = {
    cash: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"></rect><circle cx="12" cy="12" r="2.5"></circle><path d="M6 12h.01M18 12h.01"></path></svg>`,
    qris: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><path d="M14 14h3v3h-3zM17 17h4v4M14 20h3"></path></svg>`,
    transfer: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h18"></path><path d="M5 10v8M9 10v8M15 10v8M19 10v8"></path><path d="M2 20h20"></path><path d="M12 3L2 8h20L12 3z"></path></svg>`,
    card: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line><line x1="6" y1="15" x2="10" y2="15"></line></svg>`
  };

  App.PHOTO_PLACEHOLDER_SVG = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>`;

  App.state = {
    currentView: "pos",
    lang: "id",
    authUser: null,
    activeStore: null,
    storeRole: "cashier",
    posMode: null,
    todayKey: "",
    profileConfigured: false,
    products: [],
    categories: [],
    heldOrders: [],
    dailyCapitals: {},
    recentTransactions: [],
    historyItems: [],
    historyPagination: { page: 1, total: 0, totalPages: 1, startNum: 0, endNum: 0 },
    historySummary: { completedCount: 0, voidCount: 0, netSalesTotal: 0, grossCollectedTotal: 0 },
    usedPaymentMethods: [],
    staffList: [],
    settings: {
      storeName: "",
      storeAddress: "",
      storePhone: "",
      cashierName: "",
      taxRate: 11,
      taxDefaultEnabled: false,
      defaultDailyCapital: 0,
      showCustomerOnReceipt: true,
      receiptFooter: "",
      paymentMethods: []
    },
    prodPage: 1,
    prodStockSort: "none",
    histPage: 1,
    activeCategory: "Semua",
    posSearch: "",
    cart: [],
    customerName: "",
    discountType: "amount",
    discountValue: 0,
    extraFees: [],
    taxEnabled: false,
    selectedPaymentMethodId: "pm-cash",
    selectedPaymentMethod: "Tunai",
    pendingCheckoutReqId: "",
    isSubmittingPayment: false,
    lastReceiptTx: null,
    draftProductPhoto: "",
    draftQrisPhoto: "",
    confirmCallback: null
  };

  App.dom = {
    appShell: $("appShell"),
    logoutBtn: $("logoutBtn"),
    sidebar: $("sidebar"),
    sidebarOverlay: $("sidebarOverlay"),
    sidebarStoreName: $("sidebarStoreName"),
    sidebarModeLabel: $("sidebarModeLabel"),
    navProductsBtn: $("navProductsBtn"),
    navReportsBtn: $("navReportsBtn"),
    navSettingsBtn: $("navSettingsBtn"),
    lowStockBadge: $("lowStockBadge"),
    activeRoleLabel: $("activeRoleLabel"),
    activeCashierLabel: $("activeCashierLabel"),
    cashierAvatar: $("cashierAvatar"),
    themeToggleBtn: $("themeToggleBtn"),
    themeIconSun: $("themeIconSun"),
    themeIconMoon: $("themeIconMoon"),
    mobileMenuBtn: $("mobileMenuBtn"),
    pageTitle: $("pageTitle"),
    activeModeBadge: $("activeModeBadge"),
    liveClock: $("liveClock"),
    langSwitch: $("langSwitch"),
    switchSystemBtn: $("switchSystemBtn"),
    heldOrdersBtn: $("heldOrdersBtn"),
    heldCountBadge: $("heldCountBadge"),
    mobileCartBtn: $("mobileCartBtn"),
    mobileCartBadge: $("mobileCartBadge"),
    posSearchInput: $("posSearchInput"),
    posSearchClear: $("posSearchClear"),
    categoryTabs: $("categoryTabs"),
    productGrid: $("productGrid"),
    catalogEmpty: $("catalogEmpty"),
    cartPanel: $("cartPanel"),
    cartItemCount: $("cartItemCount"),
    clearCartBtn: $("clearCartBtn"),
    closeCartBtn: $("closeCartBtn"),
    cartCustomerBox: $("cartCustomerBox"),
    customerNameInput: $("customerNameInput"),
    cartItemsList: $("cartItemsList"),
    discountTypeSelect: $("discountTypeSelect"),
    discountValueInput: $("discountValueInput"),
    addExtraFeeBtn: $("addExtraFeeBtn"),
    cartExtraFeesList: $("cartExtraFeesList"),
    taxToggle: $("taxToggle"),
    taxRateLabel: $("taxRateLabel"),
    summaryTaxInline: $("summaryTaxInline"),
    summarySubtotal: $("summarySubtotal"),
    summaryDiscountRow: $("summaryDiscountRow"),
    summaryDiscount: $("summaryDiscount"),
    summaryExtraFeesContainer: $("summaryExtraFeesContainer"),
    summaryTaxRow: $("summaryTaxRow"),
    summaryTaxName: $("summaryTaxName"),
    summaryTax: $("summaryTax"),
    summaryTotal: $("summaryTotal"),
    holdOrderBtn: $("holdOrderBtn"),
    checkoutBtn: $("checkoutBtn"),
    prodSearchInput: $("prodSearchInput"),
    prodCategoryFilter: $("prodCategoryFilter"),
    viewStockMovementsBtn: $("viewStockMovementsBtn"),
    manageCategoriesBtn: $("manageCategoriesBtn"),
    addProductBtn: $("addProductBtn"),
    prodStockSortBtn: $("prodStockSortBtn"),
    prodStockSortHeaderCell: $("prodStockSortHeaderCell"),
    prodStockSortLabel: $("prodStockSortLabel"),
    prodStockSortIcon: $("prodStockSortIcon"),
    prodStockSortMenu: $("prodStockSortMenu"),
    productsTableBody: $("productsTableBody"),
    productsPagination: $("productsPagination"),
    stockMovementsModal: $("stockMovementsModal"),
    stockMovementsList: $("stockMovementsList"),
    histSearchInput: $("histSearchInput"),
    histPeriodFilter: $("histPeriodFilter"),
    histPaymentFilter: $("histPaymentFilter"),
    exportCsvBtn: $("exportCsvBtn"),
    histCustomerTh: $("histCustomerTh"),
    histSummaryBar: $("histSummaryBar"),
    historyTableBody: $("historyTableBody"),
    historyPagination: $("historyPagination"),
    voidTxModal: $("voidTxModal"),
    voidTxForm: $("voidTxForm"),
    voidTxIdInput: $("voidTxIdInput"),
    voidTxSummaryText: $("voidTxSummaryText"),
    voidTxReasonInput: $("voidTxReasonInput"),
    voidCrossDayBox: $("voidCrossDayBox"),
    voidRefundTodayCheck: $("voidRefundTodayCheck"),
    voidTxSubmitBtn: $("voidTxSubmitBtn"),
    reportPeriodSelect: $("reportPeriodSelect"),
    kpiRevenue: $("kpiRevenue"),
    kpiRevenueSub: $("kpiRevenueSub"),
    kpiProfit: $("kpiProfit"),
    kpiMargin: $("kpiMargin"),
    kpiGrossCollected: $("kpiGrossCollected"),
    kpiAvgBasket: $("kpiAvgBasket"),
    kpiItemsSold: $("kpiItemsSold"),
    kpiVoidCount: $("kpiVoidCount"),
    repAccGrossSales: $("repAccGrossSales"),
    repAccDiscount: $("repAccDiscount"),
    repAccCogs: $("repAccCogs"),
    repAccExtraFees: $("repAccExtraFees"),
    repAccTax: $("repAccTax"),
    reportSetCapitalBtn: $("reportSetCapitalBtn"),
    repTodayCapital: $("repTodayCapital"),
    repTodayCapitalNote: $("repTodayCapitalNote"),
    repTodayCashSales: $("repTodayCashSales"),
    repTodayAdjSub: $("repTodayAdjSub"),
    repTodayDrawerTotal: $("repTodayDrawerTotal"),
    repPeriodCapitalLabel: $("repPeriodCapitalLabel"),
    repPeriodCapitalTotal: $("repPeriodCapitalTotal"),
    repPeriodCashVsNonCash: $("repPeriodCashVsNonCash"),
    dailyCapitalTableBody: $("dailyCapitalTableBody"),
    salesChartTitle: $("salesChartTitle"),
    salesChartContainer: $("salesChartContainer"),
    topProductsTableBody: $("topProductsTableBody"),
    soldTodaySummary: $("soldTodaySummary"),
    soldTodayTableBody: $("soldTodayTableBody"),
    paymentBreakdownList: $("paymentBreakdownList"),
    settingsProfileForm: $("settingsProfileForm"),
    settingsTaxForm: $("settingsTaxForm"),
    settingsCapitalForm: $("settingsCapitalForm"),
    saveProfileSettingsBtn: $("saveProfileSettingsBtn"),
    saveTaxSettingsBtn: $("saveTaxSettingsBtn"),
    saveCapitalSettingsBtn: $("saveCapitalSettingsBtn"),
    setStoreName: $("setStoreName"),
    setStoreAddress: $("setStoreAddress"),
    setStorePhone: $("setStorePhone"),
    setCashierName: $("setCashierName"),
    setTaxRate: $("setTaxRate"),
    setTaxDefaultEnabled: $("setTaxDefaultEnabled"),
    setDefaultDailyCapital: $("setDefaultDailyCapital"),
    setShowCustomerBox: $("setShowCustomerBox"),
    setShowCustomerOnReceipt: $("setShowCustomerOnReceipt"),
    setSyncGlobalStoreName: $("setSyncGlobalStoreName"),
    setReceiptFooter: $("setReceiptFooter"),
    settingsOpenCapitalBtn: $("settingsOpenCapitalBtn"),
    paymentMethodsSettingsCard: $("paymentMethodsSettingsCard"),
    addPaymentMethodBtn: $("addPaymentMethodBtn"),
    settingsPaymentMethodList: $("settingsPaymentMethodList"),
    staffSettingsCard: $("staffSettingsCard"),
    addStaffBtn: $("addStaffBtn"),
    settingsStaffList: $("settingsStaffList"),
    staffModal: $("staffModal"),
    staffModalTitle: $("staffModalTitle"),
    staffForm: $("staffForm"),
    staffUserIdInput: $("staffUserIdInput"),
    staffDisplayNameInput: $("staffDisplayNameInput"),
    staffUsernameInput: $("staffUsernameInput"),
    staffRoleSelect: $("staffRoleSelect"),
    staffPasswordLabel: $("staffPasswordLabel"),
    staffPasswordInput: $("staffPasswordInput"),
    staffActiveBox: $("staffActiveBox"),
    staffActiveInput: $("staffActiveInput"),
    saveStaffBtn: $("saveStaffBtn"),
    paymentModal: $("paymentModal"),
    payModalTotal: $("payModalTotal"),
    payMethodGrid: $("payMethodGrid"),
    cashPaymentSection: $("cashPaymentSection"),
    cashReceivedInput: $("cashReceivedInput"),
    quickCashButtons: $("quickCashButtons"),
    cashChangeBox: $("cashChangeBox"),
    cashChangeDisplay: $("cashChangeDisplay"),
    nonCashSection: $("nonCashSection"),
    qrisPreviewBox: $("qrisPreviewBox"),
    qrisMethodBadge: $("qrisMethodBadge"),
    qrisPreviewImg: $("qrisPreviewImg"),
    qrisZoomBtn: $("qrisZoomBtn"),
    qrisZoomModal: $("qrisZoomModal"),
    qrisZoomTitle: $("qrisZoomTitle"),
    qrisZoomAmount: $("qrisZoomAmount"),
    qrisZoomImg: $("qrisZoomImg"),
    qrisPlaceholderSvg: $("qrisPlaceholderSvg"),
    qrisAmountText: $("qrisAmountText"),
    qrisMethodHint: $("qrisMethodHint"),
    transferInfoBox: $("transferInfoBox"),
    transferMethodBadge: $("transferMethodBadge"),
    transferBankName: $("transferBankName"),
    transferAcctRow: $("transferAcctRow"),
    transferAccountNumber: $("transferAccountNumber"),
    transferAccountHolder: $("transferAccountHolder"),
    copyAccountBtn: $("copyAccountBtn"),
    transferEmptyHint: $("transferEmptyHint"),
    transferAmountText: $("transferAmountText"),
    payVerifyBox: $("payVerifyBox"),
    payVerifyCheck: $("payVerifyCheck"),
    payVerifyAmount: $("payVerifyAmount"),
    payVerifyStatus: $("payVerifyStatus"),
    payReferenceInput: $("payReferenceInput"),
    cancelPaymentBtn: $("cancelPaymentBtn"),
    confirmPaymentBtn: $("confirmPaymentBtn"),
    paymentMethodModal: $("paymentMethodModal"),
    paymentMethodModalTitle: $("paymentMethodModalTitle"),
    paymentMethodForm: $("paymentMethodForm"),
    pmIdInput: $("pmIdInput"),
    pmNameInput: $("pmNameInput"),
    pmTypeSelect: $("pmTypeSelect"),
    pmQrisFields: $("pmQrisFields"),
    pmQrisPreviewBox: $("pmQrisPreviewBox"),
    pmQrisPreviewImg: $("pmQrisPreviewImg"),
    pmQrisPlaceholder: $("pmQrisPlaceholder"),
    pmQrisPhotoInput: $("pmQrisPhotoInput"),
    pmQrisCameraInput: $("pmQrisCameraInput"),
    pmQrisChooseBtn: $("pmQrisChooseBtn"),
    pmQrisCameraBtn: $("pmQrisCameraBtn"),
    pmQrisRemoveBtn: $("pmQrisRemoveBtn"),
    pmTransferFields: $("pmTransferFields"),
    pmBankNameInput: $("pmBankNameInput"),
    pmAccountNumberInput: $("pmAccountNumberInput"),
    pmAccountHolderInput: $("pmAccountHolderInput"),
    pmNoteInput: $("pmNoteInput"),
    pmEnabledInput: $("pmEnabledInput"),
    savePaymentMethodBtn: $("savePaymentMethodBtn"),
    receiptModal: $("receiptModal"),
    receiptPaper: $("receiptPaper"),
    receiptDoneBtn: $("receiptDoneBtn"),
    printReceiptBtn: $("printReceiptBtn"),
    printArea: $("printArea"),
    productModal: $("productModal"),
    productModalTitle: $("productModalTitle"),
    productForm: $("productForm"),
    prodIdInput: $("prodIdInput"),
    prodNameInput: $("prodNameInput"),
    prodSkuInput: $("prodSkuInput"),
    prodCategorySelect: $("prodCategorySelect"),
    productModalManageCatBtn: $("productModalManageCatBtn"),
    prodCategoryManualWrap: $("prodCategoryManualWrap"),
    prodCategoryInput: $("prodCategoryInput"),
    prodCostInput: $("prodCostInput"),
    prodPriceInput: $("prodPriceInput"),
    prodStockInput: $("prodStockInput"),
    prodUnitInput: $("prodUnitInput"),
    prodPhotoPreviewBox: $("prodPhotoPreviewBox"),
    prodPhotoPreviewImg: $("prodPhotoPreviewImg"),
    prodPhotoPlaceholder: $("prodPhotoPlaceholder"),
    prodPhotoInput: $("prodPhotoInput"),
    prodCameraInput: $("prodCameraInput"),
    prodPhotoChooseBtn: $("prodPhotoChooseBtn"),
    prodCameraBtn: $("prodCameraBtn"),
    prodPhotoRemoveBtn: $("prodPhotoRemoveBtn"),
    saveProductBtn: $("saveProductBtn"),
    extraFeeModal: $("extraFeeModal"),
    extraFeeModalTitle: $("extraFeeModalTitle"),
    extraFeeForm: $("extraFeeForm"),
    feeIdInput: $("feeIdInput"),
    feePresetGrid: $("feePresetGrid"),
    feeNameInput: $("feeNameInput"),
    feeTypeSelect: $("feeTypeSelect"),
    feeValueInput: $("feeValueInput"),
    saveExtraFeeBtn: $("saveExtraFeeBtn"),
    dailyCapitalModal: $("dailyCapitalModal"),
    dailyCapitalForm: $("dailyCapitalForm"),
    capitalDateInput: $("capitalDateInput"),
    capitalAmountInput: $("capitalAmountInput"),
    quickCapitalButtons: $("quickCapitalButtons"),
    capitalNoteInput: $("capitalNoteInput"),
    capPrevModal: $("capPrevModal"),
    capPrevCashSales: $("capPrevCashSales"),
    capPrevDrawerTotal: $("capPrevDrawerTotal"),
    restockModal: $("restockModal"),
    restockForm: $("restockForm"),
    restockProdId: $("restockProdId"),
    restockProdInfo: $("restockProdInfo"),
    restockQtyInput: $("restockQtyInput"),
    restockNoteInput: $("restockNoteInput"),
    restockSubmitBtn: $("restockSubmitBtn"),
    heldModal: $("heldModal"),
    heldList: $("heldList"),
    categoryModal: $("categoryModal"),
    categoryAddForm: $("categoryAddForm"),
    newCategoryInput: $("newCategoryInput"),
    addCategorySubmitBtn: $("addCategorySubmitBtn"),
    categoryManageList: $("categoryManageList"),
    profileSetupScreen: $("profileSetupScreen"),
    setupLangSwitch: $("setupLangSwitch"),
    setupThemeToggleBtn: $("setupThemeToggleBtn"),
    setupThemeIconSun: $("setupThemeIconSun"),
    setupThemeIconMoon: $("setupThemeIconMoon"),
    setupLogoutBtn: $("setupLogoutBtn"),
    cashierSetupNotice: $("cashierSetupNotice"),
    profileSetupForm: $("profileSetupForm"),
    setupModeBadge: $("setupModeBadge"),
    setupStoreName: $("setupStoreName"),
    setupCashierName: $("setupCashierName"),
    setupStoreAddress: $("setupStoreAddress"),
    setupStorePhone: $("setupStorePhone"),
    setupReceiptFooter: $("setupReceiptFooter"),
    setupShowCustomerBox: $("setupShowCustomerBox"),
    setupShowCustomerOnReceipt: $("setupShowCustomerOnReceipt"),
    setupSwitchSystemBtn: $("setupSwitchSystemBtn"),
    saveProfileSetupBtn: $("saveProfileSetupBtn"),
    confirmModal: $("confirmModal"),
    confirmTitle: $("confirmTitle"),
    confirmMessage: $("confirmMessage"),
    confirmCancelBtn: $("confirmCancelBtn"),
    confirmOkBtn: $("confirmOkBtn"),
    toastContainer: $("toastContainer")
  };

  const idrFormatter = new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0
  });

  App.isRetailMode = () => App.state.posMode === "retail";
  App.canManageStore = () => ["owner", "admin"].includes(App.state.storeRole);
  App.isOwner = () => App.state.storeRole === "owner";
  App.getLocale = () => (App.state.lang === "en" ? "en-US" : "id-ID");

  App.formatRp = (amount) => idrFormatter.format(Math.round(Number(amount) || 0));

  App.formatDateTime = (isoString) => {
    const d = new Date(isoString);
    return d.toLocaleString(App.getLocale(), {
      day: "2-digit",
      month: "short",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit"
    });
  };

  App.toLocalDateKey = (dateInput = new Date()) => {
    const d = dateInput instanceof Date ? dateInput : new Date(dateInput);
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, "0");
    const day = String(d.getDate()).padStart(2, "0");
    return `${y}-${m}-${day}`;
  };

  App.formatDateKeyLabel = (dateKey) => {
    const [y, m, d] = String(dateKey || "").split("-").map(Number);
    const dt = new Date(y || 2026, (m || 1) - 1, d || 1);
    return dt.toLocaleDateString(App.getLocale(), {
      weekday: "short",
      day: "2-digit",
      month: "short",
      year: "numeric"
    });
  };

  App.escapeHtml = (str) => String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");

  App.translateMethod = (method) => {
    if (method === "Tunai") return App.t("method.cash");
    if (method === "Kartu") return App.t("method.card");
    return method || "-";
  };

  App.formatCustomerDisplay = (name) => {
    const clean = String(name || "").trim();
    if (!clean || clean === "Pelanggan Umum" || clean === "Walk-in Customer") {
      return App.t("common.walkIn");
    }
    return clean;
  };

  App.getStockStatusMeta = (stock) => {
    const qty = Number(stock) || 0;
    if (qty <= 0) return { state: "out", label: App.t("stock.out") };
    if (qty <= App.STOCK_LOW_THRESHOLD) return { state: "low", label: App.t("stock.low") };
    return { state: "ok", label: App.t("stock.ok") };
  };

  App.getProductById = (id) => App.state.products.find((p) => p.id === id);

  // Strict image URL allowlist: ONLY local sanitized uploads/ paths or raster JPEG/PNG/WebP base64 (AUD-03, AUD-09)
  App.isValidImageUrl = (photo) => {
    if (typeof photo !== "string") return false;
    const clean = photo.trim();
    if (!clean || clean.includes("..")) return false;
    if (/^uploads\/[a-zA-Z0-9_-]+\/[a-zA-Z0-9_-]+\.(webp|jpg|jpeg|png)$/.test(clean)) return true;
    return /^data:image\/(jpeg|png|webp);base64,/i.test(clean);
  };

  App.renderProductThumbHtml = (prod, className = "prod-thumb") => {
    if (prod && App.isValidImageUrl(prod.photo)) {
      return `<div class="${className} has-photo"><img src="${App.escapeHtml(prod.photo)}" alt="${App.escapeHtml(prod.name)}" loading="lazy" /></div>`;
    }
    return `<div class="${className} no-photo" aria-hidden="true">${App.PHOTO_PLACEHOLDER_SVG}</div>`;
  };

  App.showToast = (message, type = "info") => {
    if (!App.dom.toastContainer) return;
    const toast = document.createElement("div");
    toast.className = `toast ${type}`;
    toast.textContent = String(message ?? "");
    App.dom.toastContainer.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = "0";
      toast.style.transform = "translateY(8px)";
      toast.style.transition = "all 0.2s ease";
      setTimeout(() => toast.remove(), 220);
    }, 3000);
  };

  App.handleApiError = (res, fallbackKey = "err.serverDb") => {
    const shared = global.KasirKuShared;
    if (res && res.status === 401) {
      App.showToast(App.t("err.authRequired"), "error");
      if (shared) {
        shared.clearAuthSession();
        setTimeout(() => shared.navigateTo("login.php", true), 800);
      }
      return;
    }
    const key = shared ? shared.mapErrorKey(res, fallbackKey) : fallbackKey;
    const msg = (res && res.data && res.data.error && key === "err.validation")
      ? res.data.error
      : App.t(key);
    App.showToast(msg, "error");
  };

  App.renderPaginationBar = (containerEl, meta, itemLabel) => {
    if (!containerEl) return;
    if (!meta || meta.total === 0) {
      containerEl.innerHTML = "";
      containerEl.classList.add("hidden");
      return;
    }

    containerEl.classList.remove("hidden");
    const totalPages = Number(meta.totalPages) || 1;
    const current = Number(meta.page) || 1;
    let pages;
    if (totalPages <= 7) {
      pages = Array.from({ length: totalPages }, (_, i) => i + 1);
    } else {
      pages = [1];
      const start = Math.max(2, current - 1);
      const end = Math.min(totalPages - 1, current + 1);
      if (start > 2) pages.push("...");
      for (let i = start; i <= end; i += 1) pages.push(i);
      if (end < totalPages - 1) pages.push("...");
      pages.push(totalPages);
    }

    const buttonsHtml = pages.map((p) => {
      if (p === "...") return `<span class="page-ellipsis" aria-hidden="true">...</span>`;
      const activeClass = p === current ? "active" : "";
      return `<button type="button" class="page-btn ${activeClass}" data-page="${p}"${p === current ? ' aria-current="page"' : ""}>${p}</button>`;
    }).join("");

    containerEl.innerHTML = `
      <div class="pagination-info">
        ${App.escapeHtml(App.t("pag.showing"))} <strong>${Number(meta.startNum) || 0}-${Number(meta.endNum) || 0}</strong> ${App.escapeHtml(App.t("pag.of"))} <strong>${Number(meta.total) || 0}</strong> ${App.escapeHtml(itemLabel)}
      </div>
      <div class="pagination-controls" role="navigation" aria-label="Pagination ${App.escapeHtml(itemLabel)}">
        <button type="button" class="page-btn" data-page="${current - 1}"${current <= 1 ? " disabled" : ""} aria-label="Halaman sebelumnya">&lsaquo;</button>
        ${buttonsHtml}
        <button type="button" class="page-btn" data-page="${current + 1}"${current >= totalPages ? " disabled" : ""} aria-label="Halaman berikutnya">&rsaquo;</button>
      </div>`;
  };

  App.resizeImageFile = (file, maxDim = 560, quality = 0.82) => {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onerror = () => reject(new Error("Read error"));
      reader.onload = () => {
        const rawUrl = String(reader.result || "");
        const img = new Image();
        img.onerror = () => reject(new Error("Invalid image"));
        img.onload = () => {
          let { width, height } = img;
          if (width > maxDim || height > maxDim) {
            if (width >= height) {
              height = Math.round((height * maxDim) / width);
              width = maxDim;
            } else {
              width = Math.round((width * maxDim) / height);
              height = maxDim;
            }
          }
          const canvas = document.createElement("canvas");
          canvas.width = width;
          canvas.height = height;
          const ctx = canvas.getContext("2d");
          if (!ctx) {
            resolve(rawUrl);
            return;
          }
          ctx.fillStyle = "#ffffff";
          ctx.fillRect(0, 0, width, height);
          ctx.drawImage(img, 0, 0, width, height);
          resolve(canvas.toDataURL("image/jpeg", quality) || rawUrl);
        };
        img.src = rawUrl;
      };
      reader.readAsDataURL(file);
    });
  };
})(window);
