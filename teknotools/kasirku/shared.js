/* ==========================================================================
   KasirKu POS v2.0 — Shared Utilities & Granular PHP REST API Client
   Removes all plaintext localStorage auth fallbacks (AUD-16).
   localStorage is used strictly for non-sensitive UI preferences (theme, lang).
   ========================================================================== */

(function (global) {
  "use strict";

  const API_ENDPOINT = "api.php";

  const STORAGE_KEYS = {
    theme: "kasirku_theme_v1",
    lang: "kasirku_lang_v1"
  };

  const VALID_POS_MODES = ["cafe", "retail"];

  const serverCache = {
    initialized: false,
    csrfToken: "",
    hasUsers: false,
    registrationOpen: false,
    dbError: false,
    user: null,
    stores: [],
    activeStoreId: null,
    activeStore: null,
    storeRole: "cashier",
    posMode: null,
    flash: null
  };

  function hydrateFromPhpDom() {
    if (typeof document === "undefined") return false;
    const metaCsrf = document.querySelector && document.querySelector('meta[name="kasirku-csrf"]');
    if (metaCsrf && metaCsrf.getAttribute) {
      const token = metaCsrf.getAttribute("content");
      if (token) serverCache.csrfToken = token;
    }

    const bootEl = document.getElementById && document.getElementById("phpBootData");
    if (!bootEl || !bootEl.textContent) return false;

    try {
      const parsed = JSON.parse(bootEl.textContent);
      if (!parsed || typeof parsed !== "object") return false;
      serverCache.initialized = true;
      if (typeof parsed.csrfToken === "string" && parsed.csrfToken) {
        serverCache.csrfToken = parsed.csrfToken;
      }
      serverCache.hasUsers = Boolean(parsed.hasUsers);
      serverCache.registrationOpen = Boolean(parsed.registrationOpen);
      serverCache.dbError = Boolean(parsed.dbError);
      serverCache.user = parsed.user && parsed.user.username ? parsed.user : null;
      serverCache.stores = Array.isArray(parsed.stores) ? parsed.stores : [];
      serverCache.activeStoreId = parsed.activeStoreId || null;
      serverCache.activeStore = parsed.activeStore || null;
      serverCache.storeRole = parsed.storeRole || (parsed.activeStore && parsed.activeStore.role) || "cashier";
      serverCache.posMode = VALID_POS_MODES.includes(parsed.posMode) ? parsed.posMode : null;
      serverCache.flash = parsed.flash && typeof parsed.flash === "object" ? parsed.flash : null;
      return true;
    } catch {
      return false;
    }
  }

  function mapErrorKey(res, fallbackKey) {
    if (!res) return fallbackKey || "err.serverDb";
    if (res.networkError) return "err.network";
    if (res.data && typeof res.data.errorKey === "string" && res.data.errorKey) {
      return res.data.errorKey;
    }
    if (res.status === 500 || res.status >= 502) return "err.serverDb";
    if (res.status === 429) return "auth.rateLimited";
    if (res.status === 413) return "err.payloadTooLarge";
    if (res.status === 403) return "err.forbiddenRole";
    if (res.status === 401) return "err.authRequired";
    return fallbackKey || "err.validation";
  }

  async function rawApiRequest(action, options = {}) {
    const method = (options.method || "GET").toUpperCase();
    const body = options.body !== undefined ? options.body : null;
    const query = options.query ? `&${options.query}` : "";
    const url = `${API_ENDPOINT}?action=${encodeURIComponent(action)}${query}`;

    const headers = { Accept: "application/json" };
    if (body !== null) {
      headers["Content-Type"] = "application/json";
    }
    if (method !== "GET" && serverCache.csrfToken) {
      headers["X-CSRF-Token"] = serverCache.csrfToken;
    }

    let response;
    try {
      response = await fetch(url, {
        method,
        credentials: "same-origin",
        headers,
        body: body !== null ? JSON.stringify(body) : undefined
      });
    } catch {
      return { ok: false, status: 0, networkError: true, data: {} };
    }

    let json = {};
    try {
      json = await response.json();
    } catch {
      json = {};
    }

    if (json && typeof json.csrfToken === "string" && json.csrfToken) {
      serverCache.csrfToken = json.csrfToken;
    }

    return {
      ok: response.ok && Boolean(json && json.ok),
      status: response.status,
      networkError: false,
      data: json || {}
    };
  }

  async function apiRequest(action, options = {}) {
    const method = (options.method || "GET").toUpperCase();
    if (method !== "GET" && !serverCache.csrfToken) {
      hydrateFromPhpDom();
      if (!serverCache.csrfToken) {
        await bootstrapSession({ force: true });
      }
    }
    return rawApiRequest(action, options);
  }

  async function bootstrapSession(options = {}) {
    const force = Boolean(options.force);
    const consumeFlash = Boolean(options.consumeFlash);

    if (!force && hydrateFromPhpDom()) {
      return { ...serverCache };
    }

    const res = await rawApiRequest("session", {
      method: "GET",
      query: consumeFlash ? "consumeFlash=1" : ""
    });
    if (res.ok && res.data && typeof res.data.csrfToken === "string") {
      const d = res.data;
      serverCache.initialized = true;
      serverCache.csrfToken = String(d.csrfToken || "");
      serverCache.hasUsers = Boolean(d.hasUsers);
      serverCache.registrationOpen = Boolean(d.registrationOpen);
      serverCache.dbError = false;
      serverCache.user = d.user && d.user.username ? d.user : null;
      serverCache.stores = Array.isArray(d.stores) ? d.stores : [];
      serverCache.activeStoreId = d.activeStoreId || null;
      serverCache.activeStore = d.activeStore || null;
      serverCache.storeRole = (d.activeStore && d.activeStore.role) || "cashier";
      serverCache.posMode = VALID_POS_MODES.includes(d.posMode) ? d.posMode : null;
      serverCache.flash = d.flash && typeof d.flash === "object" ? d.flash : null;
      return { ...serverCache };
    }

    serverCache.initialized = true;
    serverCache.dbError = !res.networkError && res.status >= 500;
    return { ...serverCache };
  }

  function hasAnyUsers() {
    return serverCache.hasUsers;
  }

  function isRegistrationOpen() {
    return serverCache.registrationOpen;
  }

  function hasDbError() {
    return serverCache.dbError;
  }

  function getAuthSession() {
    return serverCache.user;
  }

  function getStores() {
    return serverCache.stores;
  }

  function getActiveStore() {
    return serverCache.activeStore;
  }

  function getActiveStoreId() {
    return serverCache.activeStoreId;
  }

  function getStoreRole() {
    return serverCache.storeRole || "cashier";
  }

  function getPosMode() {
    return serverCache.posMode;
  }

  function clearAuthSession() {
    serverCache.user = null;
    serverCache.posMode = null;
  }

  function consumeAuthFlash() {
    const flash = serverCache.flash;
    serverCache.flash = null;
    return flash && typeof flash === "object" ? flash : null;
  }

  async function registerUser({ fullName, username, password }) {
    const res = await apiRequest("register", {
      method: "POST",
      body: {
        fullName: String(fullName || "").trim(),
        username: String(username || "").trim().toLowerCase(),
        password: String(password || "")
      }
    });
    if (!res.ok) {
      return {
        ok: false,
        status: res.status,
        errorKey: mapErrorKey(res, "err.validation"),
        error: (res.data && res.data.error) || ""
      };
    }
    serverCache.hasUsers = true;
    serverCache.registrationOpen = Boolean(res.data.registrationOpen);
    return { ok: true, user: res.data.user, store: res.data.store };
  }

  async function loginUser({ username, password }) {
    const res = await apiRequest("login", {
      method: "POST",
      body: {
        username: String(username || "").trim().toLowerCase(),
        password: String(password || "")
      }
    });
    if (!res.ok) {
      return {
        ok: false,
        status: res.status,
        errorKey: mapErrorKey(res, "auth.invalidErr"),
        error: (res.data && res.data.error) || "",
        retryAfterSeconds: (res.data && res.data.retryAfterSeconds) || 0
      };
    }
    serverCache.user = res.data.user;
    serverCache.stores = Array.isArray(res.data.stores) ? res.data.stores : [];
    serverCache.activeStoreId = res.data.activeStoreId || null;
    serverCache.activeStore = res.data.activeStore || null;
    serverCache.storeRole = (res.data.activeStore && res.data.activeStore.role) || "cashier";
    serverCache.posMode = null;
    return { ok: true, user: res.data.user, stores: serverCache.stores };
  }

  async function logoutUser() {
    await apiRequest("logout", { method: "POST", body: {} });
    serverCache.user = null;
    serverCache.posMode = null;
    serverCache.stores = [];
    serverCache.activeStore = null;
    serverCache.activeStoreId = null;
    return true;
  }

  async function selectPosMode(mode) {
    if (!VALID_POS_MODES.includes(mode)) return { ok: false, status: 400 };
    const res = await apiRequest("set_mode", {
      method: "POST",
      body: { mode, storeId: serverCache.activeStoreId || undefined }
    });
    if (res.ok) {
      serverCache.posMode = mode;
    }
    return res;
  }

  async function selectStore(storeId) {
    const res = await apiRequest("select_store", { method: "POST", body: { storeId } });
    if (res.ok) {
      serverCache.activeStore = res.data.store;
      serverCache.activeStoreId = res.data.activeStoreId;
      serverCache.stores = res.data.stores || serverCache.stores;
      serverCache.storeRole = (res.data.store && res.data.store.role) || "cashier";
    }
    return res;
  }

  async function createStore({ name, timezone }) {
    const res = await apiRequest("create_store", { method: "POST", body: { name, timezone } });
    if (res.ok) {
      serverCache.activeStore = res.data.store;
      serverCache.activeStoreId = res.data.activeStoreId;
      serverCache.stores = res.data.stores || serverCache.stores;
      serverCache.storeRole = (res.data.store && res.data.store.role) || "owner";
    }
    return res;
  }

  async function bootstrapPos(mode) {
    const res = await apiRequest("bootstrap_pos", {
      method: "GET",
      query: `mode=${encodeURIComponent(mode)}`
    });
    if (res.ok && res.data.store) {
      serverCache.activeStore = res.data.store;
      serverCache.activeStoreId = res.data.store.id;
      serverCache.storeRole = res.data.store.role || "cashier";
    }
    return res;
  }

  function checkout(payload) {
    return apiRequest("checkout", { method: "POST", body: payload });
  }

  function voidTransaction(payload) {
    return apiRequest("void_transaction", { method: "POST", body: payload });
  }

  function saveProduct(payload) {
    return apiRequest("product_save", { method: "POST", body: payload });
  }

  function deleteProduct(mode, id) {
    return apiRequest("product_delete", { method: "POST", body: { mode, id } });
  }

  function restockProduct(payload) {
    return apiRequest("restock_product", { method: "POST", body: payload });
  }

  function listStockMovements(mode) {
    return apiRequest("stock_movements", { method: "GET", query: `mode=${encodeURIComponent(mode)}` });
  }

  function addCategory(mode, name) {
    return apiRequest("category_add", { method: "POST", body: { mode, name } });
  }

  function deleteCategory(mode, name) {
    return apiRequest("category_delete", { method: "POST", body: { mode, name } });
  }

  function saveHeldOrder(mode, heldOrder) {
    return apiRequest("held_save", { method: "POST", body: { mode, heldOrder } });
  }

  function deleteHeldOrder(mode, id) {
    return apiRequest("held_delete", { method: "POST", body: { mode, id } });
  }

  function saveDailyCapital(payload) {
    return apiRequest("capital_save", { method: "POST", body: payload });
  }

  function saveSettings(mode, section, data) {
    return apiRequest("settings_save", { method: "POST", body: { mode, section, data } });
  }

  function listTransactions(params) {
    const qs = new URLSearchParams();
    Object.entries(params || {}).forEach(([k, v]) => {
      if (v !== undefined && v !== null && v !== "") qs.set(k, String(v));
    });
    return apiRequest("transactions_list", { method: "GET", query: qs.toString() });
  }

  function getReportsSummary(mode, period) {
    return apiRequest("reports_summary", {
      method: "GET",
      query: `mode=${encodeURIComponent(mode)}&period=${encodeURIComponent(period)}`
    });
  }

  function listStaff() {
    return apiRequest("staff_list", { method: "GET" });
  }

  function createStaff(payload) {
    return apiRequest("staff_create", { method: "POST", body: payload });
  }

  function updateStaff(payload) {
    return apiRequest("staff_update", { method: "POST", body: payload });
  }

  function removeStaff(userId) {
    return apiRequest("staff_remove", { method: "POST", body: { userId } });
  }

  function togglePasswordField(inputEl, eyeShowEl, eyeHideEl) {
    if (!inputEl) return;
    const willReveal = inputEl.type === "password";
    inputEl.type = willReveal ? "text" : "password";
    if (eyeShowEl && eyeHideEl) {
      eyeShowEl.classList.toggle("hidden", !willReveal);
      eyeHideEl.classList.toggle("hidden", willReveal);
    }
  }

  function getTheme() {
    try {
      return localStorage.getItem(STORAGE_KEYS.theme) === "dark" ? "dark" : "light";
    } catch {
      return "light";
    }
  }

  function setTheme(theme) {
    const normalized = theme === "dark" ? "dark" : "light";
    try {
      localStorage.setItem(STORAGE_KEYS.theme, normalized);
    } catch {
      // Ignore storage quota error
    }
    return normalized;
  }

  function applyThemeToDocument(theme, iconPairs = []) {
    const normalized = theme === "dark" ? "dark" : "light";
    if (document.body) {
      document.body.setAttribute("data-theme", normalized);
    }
    const isDark = normalized === "dark";
    iconPairs.forEach((pair) => {
      if (!pair) return;
      if (pair.sun && pair.sun.classList) pair.sun.classList.toggle("hidden", !isDark);
      if (pair.moon && pair.moon.classList) pair.moon.classList.toggle("hidden", isDark);
    });
    return normalized;
  }

  function getLang() {
    try {
      return localStorage.getItem(STORAGE_KEYS.lang) === "en" ? "en" : "id";
    } catch {
      return "id";
    }
  }

  function setLang(lang) {
    const normalized = lang === "en" ? "en" : "id";
    try {
      localStorage.setItem(STORAGE_KEYS.lang, normalized);
    } catch {
      // Ignore storage quota error
    }
    return normalized;
  }

  function navigateTo(url, replace = false) {
    if (typeof window === "undefined" || !window.location) return;
    if (replace && typeof window.location.replace === "function") {
      window.location.replace(url);
    } else {
      window.location.href = url;
    }
  }

  function bindRipple(selector = ".btn, .btn-icon-ghost") {
    document.addEventListener("pointerdown", (e) => {
      if (!e.target || typeof e.target.closest !== "function") return;
      const target = e.target.closest(selector);
      if (!target || target.disabled || typeof target.getBoundingClientRect !== "function") return;

      const rect = target.getBoundingClientRect();
      const size = Math.max(rect.width, rect.height);
      const ripple = document.createElement("span");
      ripple.className = "md-ripple";
      ripple.style.width = `${size}px`;
      ripple.style.height = `${size}px`;
      ripple.style.left = `${(e.clientX || rect.left + rect.width / 2) - rect.left - size / 2}px`;
      ripple.style.top = `${(e.clientY || rect.top + rect.height / 2) - rect.top - size / 2}px`;
      target.appendChild(ripple);
      setTimeout(() => ripple.remove(), 550);
    });
  }

  global.KasirKuShared = {
    STORAGE_KEYS,
    VALID_POS_MODES,
    mapErrorKey,
    bootstrapSession,
    hasAnyUsers,
    isRegistrationOpen,
    hasDbError,
    getAuthSession,
    clearAuthSession,
    getStores,
    getActiveStore,
    getActiveStoreId,
    getStoreRole,
    getPosMode,
    consumeAuthFlash,
    registerUser,
    loginUser,
    logoutUser,
    selectPosMode,
    selectStore,
    createStore,
    bootstrapPos,
    checkout,
    voidTransaction,
    saveProduct,
    deleteProduct,
    restockProduct,
    listStockMovements,
    addCategory,
    deleteCategory,
    saveHeldOrder,
    deleteHeldOrder,
    saveDailyCapital,
    saveSettings,
    listTransactions,
    getReportsSummary,
    listStaff,
    createStaff,
    updateStaff,
    removeStaff,
    togglePasswordField,
    getTheme,
    setTheme,
    applyThemeToDocument,
    getLang,
    setLang,
    navigateTo,
    bindRipple
  };
})(window);
