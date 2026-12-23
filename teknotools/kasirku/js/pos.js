/* ==========================================================================
   KasirKu POS v2.0 — POS Catalog, Cart, Held Orders & Awaited Checkout
   Fixes AUD-01 (granular API), AUD-03 (numeric escaping), AUD-04 (wait-for-commit
   before printing receipt), and AUD-11 (boolean addToCart for barcode scan).
   ========================================================================== */

(function (global) {
  "use strict";

  const App = (global.KasirKuApp = global.KasirKuApp || {});
  const shared = global.KasirKuShared;

  let qrisOpenedInFullscreen = false;

  function makeRequestId() {
    if (global.crypto && typeof global.crypto.randomUUID === "function") {
      return "req_" + global.crypto.randomUUID().replace(/-/g, "");
    }
    return "req_" + Date.now().toString(36) + "_" + Math.random().toString(36).slice(2, 12);
  }

  function beforeUnloadGuard(e) {
    if (App.state.isSubmittingPayment) {
      e.preventDefault();
      e.returnValue = "";
    }
  }

  function getPaymentMethods() {
    const list = App.state.settings && Array.isArray(App.state.settings.paymentMethods)
      ? App.state.settings.paymentMethods
      : [];
    return list.length > 0 ? list : [
      { id: "pm-cash", name: "Tunai", type: "cash", enabled: true, isSystem: true }
    ];
  }

  function getActivePaymentMethods() {
    return getPaymentMethods().filter((m) => m.enabled !== false);
  }

  function getPaymentMethodById(id) {
    return getPaymentMethods().find((m) => m.id === id) || null;
  }

  function getPaymentMethodByName(name) {
    const target = String(name || "").trim().toLowerCase();
    return getPaymentMethods().find((m) => m.name.toLowerCase() === target) || null;
  }

  function computeExtraFeesBreakdown(fees, baseAmount) {
    const list = Array.isArray(fees) ? fees : [];
    const computed = list.map((f) => {
      const val = Math.max(0, Number(f.value) || 0);
      const amount = f.type === "percent"
        ? Math.round((baseAmount * Math.min(100, val)) / 100)
        : Math.round(val);
      return {
        id: f.id,
        name: f.name,
        type: f.type === "percent" ? "percent" : "amount",
        value: val,
        amount
      };
    });
    return {
      computed,
      extraFeesTotal: computed.reduce((sum, f) => sum + f.amount, 0)
    };
  }

  function getCartTotals() {
    let subtotal = 0;
    let totalQty = 0;
    for (const item of App.state.cart) {
      const prod = App.getProductById(item.productId);
      if (!prod) continue;
      subtotal += (Number(prod.price) || 0) * (Number(item.qty) || 0);
      totalQty += Number(item.qty) || 0;
    }

    const rawDisc = Math.max(0, Number(App.state.discountValue) || 0);
    const discountAmount = App.state.discountType === "percent"
      ? Math.round((subtotal * Math.min(100, rawDisc)) / 100)
      : Math.min(subtotal, Math.round(rawDisc));

    const afterDiscount = Math.max(0, subtotal - discountAmount);
    const hasItems = App.state.cart.length > 0;
    const { computed: extraFees, extraFeesTotal } = hasItems
      ? computeExtraFeesBreakdown(App.state.extraFees, afterDiscount)
      : { computed: computeExtraFeesBreakdown(App.state.extraFees, 0).computed, extraFeesTotal: 0 };

    const taxRate = Number(App.state.settings.taxRate) || 0;
    const taxBase = afterDiscount + extraFeesTotal;
    const taxAmount = hasItems && App.state.taxEnabled ? Math.round((taxBase * taxRate) / 100) : 0;
    const total = hasItems ? taxBase + taxAmount : 0;

    return { subtotal, discountAmount, extraFees, extraFeesTotal, taxRate, taxAmount, total, totalQty };
  }

  // Returns true ONLY when item was actually added to cart (fixes AUD-11!)
  function addToCart(productId, qtyToAdd = 1) {
    const prod = App.getProductById(productId);
    if (!prod) return false;

    const existing = App.state.cart.find((c) => c.productId === productId);
    const nextQty = (existing ? existing.qty : 0) + qtyToAdd;

    if (prod.stock <= 0) {
      App.showToast(App.t("cart.stockOutWarn", { name: prod.name }), "warning");
      return false;
    }
    if (nextQty > prod.stock) {
      App.showToast(App.t("cart.stockLeftWarn", { name: prod.name, stock: prod.stock, unit: prod.unit || "pcs" }), "warning");
      return false;
    }

    if (existing) {
      existing.qty = nextQty;
    } else {
      App.state.cart.push({ productId, qty: qtyToAdd });
    }
    renderPOSCatalog();
    renderCart();
    return true;
  }

  function updateCartQty(productId, newQty) {
    const prod = App.getProductById(productId);
    if (!prod) return;
    const idx = App.state.cart.findIndex((c) => c.productId === productId);
    if (idx === -1) return;

    const parsed = parseInt(newQty, 10);
    if (isNaN(parsed) || parsed <= 0) {
      App.state.cart.splice(idx, 1);
    } else if (parsed > prod.stock) {
      App.state.cart[idx].qty = prod.stock;
      App.showToast(App.t("cart.stockMaxWarn", { name: prod.name, stock: prod.stock }), "warning");
    } else {
      App.state.cart[idx].qty = parsed;
    }
    renderPOSCatalog();
    renderCart();
  }

  function removeFromCart(productId) {
    App.state.cart = App.state.cart.filter((c) => c.productId !== productId);
    renderPOSCatalog();
    renderCart();
  }

  function resetCart() {
    App.state.cart = [];
    App.state.customerName = "";
    App.state.discountValue = 0;
    App.state.discountType = "amount";
    App.state.extraFees = [];
    App.state.taxEnabled = Boolean(App.state.settings.taxDefaultEnabled);

    App.dom.customerNameInput.value = "";
    App.dom.discountTypeSelect.value = "amount";
    App.dom.discountValueInput.value = "";
    App.dom.taxToggle.checked = App.state.taxEnabled;

    renderPOSCatalog();
    renderCart();
  }

  function getUniqueCategories() {
    const set = new Set(App.state.products.map((p) => p.category).filter(Boolean));
    return Array.from(set).sort((a, b) => a.localeCompare(b, "id"));
  }

  function renderCategoryTabs() {
    const cats = ["Semua", ...getUniqueCategories()];
    if (!cats.includes(App.state.activeCategory)) App.state.activeCategory = "Semua";

    App.dom.categoryTabs.innerHTML = cats.map((cat) => `
      <button type="button" class="cat-tab ${cat === App.state.activeCategory ? "active" : ""}" data-category="${App.escapeHtml(cat)}" role="tab" aria-selected="${cat === App.state.activeCategory}">
        ${App.escapeHtml(cat === "Semua" ? App.t("common.allCatTab") : cat)}
      </button>
    `).join("");
  }

  function renderPOSCatalog() {
    renderCategoryTabs();
    const q = App.state.posSearch.trim().toLowerCase();
    const filtered = App.state.products.filter((p) => {
      if (App.state.activeCategory !== "Semua" && p.category !== App.state.activeCategory) return false;
      if (!q) return true;
      return p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q) || p.category.toLowerCase().includes(q);
    });

    App.dom.catalogEmpty.classList.toggle("hidden", filtered.length > 0);
    const cartMap = new Map(App.state.cart.map((c) => [c.productId, c.qty]));

    App.dom.productGrid.innerHTML = filtered.map((p) => {
      const inCartQty = Number(cartMap.get(p.id)) || 0;
      const st = App.getStockStatusMeta(p.stock);
      return `
        <div class="product-card ${inCartQty > 0 ? "in-cart" : ""} ${p.stock <= 0 ? "out-of-stock" : ""}" data-product-id="${App.escapeHtml(p.id)}" role="button" tabindex="0">
          ${inCartQty > 0 ? `<span class="pc-qty-badge">${inCartQty}</span>` : ""}
          <div class="pc-media">
            ${App.renderProductThumbHtml(p, "pc-thumb")}
            <span class="stock-pill ${st.state}">${p.stock <= 0 ? App.escapeHtml(st.label) : `${App.escapeHtml(st.label)} &bull; ${Number(p.stock) || 0}`}</span>
          </div>
          <div class="pc-sku mono">${App.escapeHtml(p.sku)}</div>
          <div class="pc-name">${App.escapeHtml(p.name)}</div>
          <div class="pc-footer">
            <span class="pc-price mono">${App.formatRp(p.price)}</span>
            <span class="pc-unit">/${App.escapeHtml(p.unit || "pcs")}</span>
          </div>
        </div>`;
    }).join("");
  }

  function renderCart() {
    App.state.cart = App.state.cart.filter((item) => Boolean(App.getProductById(item.productId)));
    const totals = getCartTotals();
    App.dom.cartItemCount.textContent = App.t("cart.itemCount", { n: totals.totalQty });
    App.dom.mobileCartBadge.textContent = String(totals.totalQty);

    if (App.state.cart.length === 0) {
      App.dom.cartItemsList.innerHTML = `
        <div class="cart-empty">
          <div class="empty-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle>
              <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
            </svg>
          </div>
          <strong>${App.escapeHtml(App.t("cart.emptyTitle"))}</strong>
          <p>${App.escapeHtml(App.t("cart.emptySub"))}</p>
        </div>`;
    } else {
      App.dom.cartItemsList.innerHTML = App.state.cart.map((item) => {
        const prod = App.getProductById(item.productId);
        const qty = Number(item.qty) || 0;
        return `
          <div class="cart-item" data-cart-id="${App.escapeHtml(prod.id)}">
            <div class="ci-top">
              <div class="ci-title-row">
                ${App.renderProductThumbHtml(prod, "prod-thumb xs")}
                <div class="ci-info">
                  <div class="ci-name">${App.escapeHtml(prod.name)}</div>
                  <div class="ci-unit-price mono">${App.formatRp(prod.price)} &times; ${qty}</div>
                </div>
              </div>
              <button class="ci-remove" type="button" data-action="remove" title="${App.escapeHtml(App.t("cart.removeItemTitle"))}">&times;</button>
            </div>
            <div class="ci-bottom">
              <div class="qty-stepper">
                <button class="qty-btn" type="button" data-action="dec" aria-label="${App.escapeHtml(App.t("cart.decAria"))}">−</button>
                <input class="qty-input mono" type="number" min="1" max="${Number(prod.stock) || 1}" value="${qty}" data-action="input" aria-label="${App.escapeHtml(App.t("cart.qtyAria"))}" />
                <button class="qty-btn" type="button" data-action="inc" aria-label="${App.escapeHtml(App.t("cart.incAria"))}">+</button>
              </div>
              <span class="ci-subtotal mono">${App.formatRp((Number(prod.price) || 0) * qty)}</span>
            </div>
          </div>`;
      }).join("");
    }

    App.dom.cartExtraFeesList.classList.toggle("hidden", App.state.extraFees.length === 0);
    App.dom.cartExtraFeesList.innerHTML = totals.extraFees.map((f) => {
      const fval = Number(f.value) || 0;
      const pctLabel = f.type === "percent" ? ` (${fval}%)` : "";
      return `
        <div class="cart-fee-item" data-fee-id="${App.escapeHtml(f.id)}">
          <button type="button" class="cart-fee-name" data-fee-action="edit" title="${App.escapeHtml(App.t("cart.editFeeTitle"))}">
            ${App.escapeHtml(f.name)}${pctLabel}
          </button>
          <div class="cart-fee-right">
            <span class="mono">${App.formatRp(f.amount)}</span>
            <button type="button" class="cart-fee-remove" data-fee-action="remove" aria-label="${App.escapeHtml(App.t("cart.removeFeeAria"))}">&times;</button>
          </div>
        </div>`;
    }).join("");

    App.dom.summarySubtotal.textContent = App.formatRp(totals.subtotal);
    App.dom.summaryDiscount.textContent = `-${App.formatRp(totals.discountAmount)}`;
    App.dom.summaryDiscountRow.classList.toggle("hidden", totals.discountAmount <= 0);

    App.dom.summaryExtraFeesContainer.innerHTML = App.state.cart.length > 0
      ? totals.extraFees.map((f) => {
          const fval = Number(f.value) || 0;
          const pctLabel = f.type === "percent" ? ` (${fval}%)` : "";
          return `<div class="summary-row extra-fee"><span>${App.escapeHtml(f.name)}${pctLabel}</span><span class="mono">+${App.formatRp(f.amount)}</span></div>`;
        }).join("")
      : "";

    App.dom.summaryTaxInline.textContent = App.formatRp(totals.taxAmount);
    App.dom.summaryTax.textContent = App.formatRp(totals.taxAmount);
    App.dom.summaryTaxRow.classList.toggle("hidden", !App.state.taxEnabled);
    App.dom.summaryTotal.textContent = App.formatRp(totals.total);

    const hasItems = App.state.cart.length > 0;
    App.dom.checkoutBtn.disabled = !hasItems;
    App.dom.holdOrderBtn.disabled = !hasItems;
    App.dom.clearCartBtn.disabled = !hasItems && App.state.extraFees.length === 0;
  }

  function openExtraFeeModal(feeId = null) {
    const existing = feeId ? App.state.extraFees.find((f) => f.id === feeId) : null;
    if (existing) {
      App.dom.extraFeeModalTitle.textContent = App.t("fee.modalEdit");
      App.dom.saveExtraFeeBtn.textContent = App.t("fee.saveBtn");
      App.dom.feeIdInput.value = existing.id;
      App.dom.feeNameInput.value = existing.name;
      App.dom.feeTypeSelect.value = existing.type;
      App.dom.feeValueInput.value = String(existing.value);
    } else {
      App.dom.extraFeeModalTitle.textContent = App.t("fee.modalAdd");
      App.dom.saveExtraFeeBtn.textContent = App.t("fee.addBtn");
      App.dom.extraFeeForm.reset();
      App.dom.feeIdInput.value = "";
      App.dom.feeTypeSelect.value = "amount";
    }
    App.openModal("extraFeeModal");
  }

  function saveExtraFeeForm(e) {
    e.preventDefault();
    const id = App.dom.feeIdInput.value.trim();
    const name = App.dom.feeNameInput.value.trim();
    const type = App.dom.feeTypeSelect.value === "percent" ? "percent" : "amount";
    const rawVal = Math.max(0, Number(App.dom.feeValueInput.value) || 0);
    const value = type === "percent" ? Math.min(100, rawVal) : Math.round(rawVal);

    if (!name) { App.showToast(App.t("fee.nameReqErr"), "error"); return; }
    if (value <= 0) { App.showToast(App.t("fee.valReqErr"), "warning"); return; }

    if (id) {
      const target = App.state.extraFees.find((f) => f.id === id);
      if (target) Object.assign(target, { name, type, value });
      App.showToast(App.t("fee.updatedToast", { name }), "success");
    } else {
      App.state.extraFees.push({ id: "fee-" + Date.now().toString(36) + "-" + Math.random().toString(36).slice(2, 5), name, type, value });
      App.showToast(App.t("fee.addedToast", { name }), "success");
    }
    App.closeModal("extraFeeModal");
    renderCart();
  }

  async function holdCurrentOrder() {
    if (App.state.cart.length === 0) {
      App.showToast(App.t("cart.emptyWarn"), "warning");
      return;
    }
    const totals = getCartTotals();
    const held = {
      id: "HLD-" + Date.now().toString(36).toUpperCase(),
      createdAt: new Date().toISOString(),
      customerName: App.isRetailMode() ? "" : (App.state.customerName.trim() || "Pelanggan Umum"),
      cart: App.state.cart.map((c) => ({ productId: c.productId, qty: c.qty })),
      discountType: App.state.discountType,
      discountValue: App.state.discountValue,
      extraFees: App.state.extraFees.map((f) => ({ ...f })),
      taxEnabled: App.state.taxEnabled,
      itemCount: totals.totalQty,
      totalPreview: totals.total
    };

    App.dom.holdOrderBtn.disabled = true;
    try {
      const res = await shared.saveHeldOrder(App.state.posMode, held);
      if (!res.ok) {
        App.handleApiError(res);
        return;
      }
      App.state.heldOrders.unshift(res.data.heldOrder || held);
      resetCart();
      App.syncBrandingUI();
      const label = App.isRetailMode() ? App.t("held.retailLabel") : App.formatCustomerDisplay(held.customerName);
      App.showToast(App.t("held.savedToast", { name: label }), "success");
    } finally {
      App.dom.holdOrderBtn.disabled = App.state.cart.length === 0;
    }
  }

  function renderHeldModal() {
    if (App.state.heldOrders.length === 0) {
      App.dom.heldList.innerHTML = `
        <div class="empty-state" style="margin: 20px auto;">
          <div class="empty-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <rect x="6" y="4" width="4" height="16" rx="1"></rect><rect x="14" y="4" width="4" height="16" rx="1"></rect>
            </svg>
          </div>
          <h3>${App.escapeHtml(App.t("held.emptyTitle"))}</h3>
          <p>${App.escapeHtml(App.t("held.emptySub"))}</p>
        </div>`;
      return;
    }

    const retail = App.isRetailMode();
    App.dom.heldList.innerHTML = App.state.heldOrders.map((h, i) => `
      <div class="held-card" data-held-id="${App.escapeHtml(h.id)}">
        <div>
          <strong>${App.escapeHtml(retail ? `${App.t("held.retailLabel")} #${i + 1}` : App.formatCustomerDisplay(h.customerName))}</strong>
          <small>${App.escapeHtml(App.formatDateTime(h.createdAt))} &bull; ${App.escapeHtml(App.t("cart.itemCount", { n: Number(h.itemCount) || 0 }))} &bull; <span class="mono">${App.formatRp(h.totalPreview)}</span></small>
        </div>
        <div class="held-actions">
          <button type="button" class="btn btn-primary btn-sm" data-held-action="resume">${App.escapeHtml(App.t("held.resume"))}</button>
          <button type="button" class="btn btn-danger-outline btn-sm" data-held-action="delete">${App.escapeHtml(App.t("common.delete"))}</button>
        </div>
      </div>
    `).join("");
  }

  async function resumeHeldOrder(heldId) {
    const idx = App.state.heldOrders.findIndex((h) => h.id === heldId);
    if (idx === -1) return;
    const held = App.state.heldOrders[idx];

    const res = await shared.deleteHeldOrder(App.state.posMode, heldId);
    if (!res.ok) {
      App.handleApiError(res);
      return;
    }

    const restoredCart = [];
    let adjusted = false;
    for (const item of (Array.isArray(held.cart) ? held.cart : [])) {
      const prod = App.getProductById(item.productId);
      if (!prod || prod.stock <= 0) { adjusted = true; continue; }
      const clamped = Math.min(Number(item.qty) || 1, prod.stock);
      if (clamped < item.qty) adjusted = true;
      restoredCart.push({ productId: prod.id, qty: clamped });
    }

    App.state.cart = restoredCart;
    App.state.customerName = App.isRetailMode() || held.customerName === "Pelanggan Umum" ? "" : (held.customerName || "");
    App.state.discountType = held.discountType || "amount";
    App.state.discountValue = Number(held.discountValue) || 0;
    App.state.extraFees = Array.isArray(held.extraFees) ? held.extraFees.map((f) => ({ ...f })) : [];
    App.state.taxEnabled = Boolean(held.taxEnabled);

    App.dom.customerNameInput.value = App.state.customerName;
    App.dom.discountTypeSelect.value = App.state.discountType;
    App.dom.discountValueInput.value = App.state.discountValue ? String(App.state.discountValue) : "";
    App.dom.taxToggle.checked = App.state.taxEnabled;

    App.state.heldOrders.splice(idx, 1);
    App.syncBrandingUI();
    App.closeModal("heldModal");
    App.switchView("pos");
    App.showToast(adjusted ? App.t("held.resumedAdjustedToast") : App.t("held.resumedToast"), adjusted ? "warning" : "success");
  }

  function renderPayMethodGrid() {
    if (!App.dom.payMethodGrid) return;
    const active = getActivePaymentMethods();
    if (!active.some((m) => m.id === App.state.selectedPaymentMethodId)) {
      const first = active[0] || { id: "pm-cash", name: "Tunai" };
      App.state.selectedPaymentMethodId = first.id;
      App.state.selectedPaymentMethod = first.name;
    }
    App.dom.payMethodGrid.innerHTML = active.map((m) => `
      <button type="button" class="pay-method-btn${m.id === App.state.selectedPaymentMethodId ? " active" : ""}" data-method-id="${App.escapeHtml(m.id)}" data-method="${App.escapeHtml(m.name)}">
        <span class="pm-icon" aria-hidden="true">${App.PAYMENT_TYPE_ICONS[m.type] || App.PAYMENT_TYPE_ICONS.card}</span>
        <span>${App.escapeHtml(App.translateMethod(m.name))}</span>
      </button>
    `).join("");
  }

  function buildQuickCashButtons(total) {
    const candidates = new Set([total]);
    [10000, 20000, 50000, 100000, 150000, 200000, 500000].forEach((bill) => {
      if (bill >= total && candidates.size < 6) candidates.add(bill);
    });
    const next50k = Math.ceil(total / 50000) * 50000;
    if (next50k > total) candidates.add(next50k);
    const sorted = Array.from(candidates).sort((a, b) => a - b).slice(0, 6);
    App.dom.quickCashButtons.innerHTML = sorted.map((amt, i) => `
      <button type="button" class="quick-cash-btn mono" data-cash="${amt}">
        ${i === 0 ? App.escapeHtml(App.t("pay.exactCash")) : App.formatRp(amt)}
      </button>
    `).join("");
  }

  function updateVerifyLockUI() {
    const verified = Boolean(App.dom.payVerifyCheck && App.dom.payVerifyCheck.checked);
    App.dom.confirmPaymentBtn.disabled = !verified || App.state.isSubmittingPayment;
    if (App.dom.payVerifyStatus) {
      App.dom.payVerifyStatus.textContent = verified ? App.t("pay.verifyDone") : App.t("pay.verifyPending");
      App.dom.payVerifyStatus.classList.toggle("verified", verified);
      App.dom.payVerifyStatus.classList.toggle("pending", !verified);
    }
  }

  function updateCashChangeUI() {
    const { total } = getCartTotals();
    const received = Math.max(0, Number(App.dom.cashReceivedInput.value) || 0);
    const diff = received - total;
    if (diff < 0) {
      App.dom.cashChangeBox.classList.add("insufficient");
      App.dom.cashChangeBox.querySelector("span").textContent = App.t("pay.shortage");
      App.dom.cashChangeDisplay.textContent = App.formatRp(Math.abs(diff));
      App.dom.confirmPaymentBtn.disabled = true;
    } else {
      App.dom.cashChangeBox.classList.remove("insufficient");
      App.dom.cashChangeBox.querySelector("span").textContent = App.t("pay.change");
      App.dom.cashChangeDisplay.textContent = App.formatRp(diff);
      App.dom.confirmPaymentBtn.disabled = App.state.isSubmittingPayment;
    }
  }

  function updatePaymentMethodUI() {
    App.dom.payMethodGrid.querySelectorAll(".pay-method-btn").forEach((btn) => {
      btn.classList.toggle("active", btn.dataset.methodId === App.state.selectedPaymentMethodId);
    });
    const selectedObj = getPaymentMethodById(App.state.selectedPaymentMethodId) || getPaymentMethodByName(App.state.selectedPaymentMethod);
    const type = selectedObj ? selectedObj.type : "cash";
    const isCash = type === "cash";
    const isQris = type === "qris";
    const isTransfer = type === "transfer";

    App.dom.cashPaymentSection.classList.toggle("hidden", !isCash);
    App.dom.nonCashSection.classList.toggle("hidden", isCash);
    App.dom.qrisPreviewBox.classList.toggle("hidden", !isQris);
    App.dom.transferInfoBox.classList.toggle("hidden", !isTransfer);

    if (isQris && selectedObj) {
      App.dom.qrisMethodBadge.textContent = selectedObj.name === "QRIS" ? App.t("pay.qrisScan") : selectedObj.name;
      const hasPhoto = App.isValidImageUrl(selectedObj.qrisImage);
      App.dom.qrisPreviewImg.src = hasPhoto ? selectedObj.qrisImage : "";
      App.dom.qrisPreviewImg.classList.toggle("hidden", !hasPhoto);
      App.dom.qrisPlaceholderSvg.classList.toggle("hidden", hasPhoto);
      App.dom.qrisZoomBtn.classList.toggle("hidden", !hasPhoto);
      const hint = !hasPhoto ? App.t("pay.qrisUploadTip") : (selectedObj.note || "");
      App.dom.qrisMethodHint.textContent = hint;
      App.dom.qrisMethodHint.classList.toggle("hidden", !hint);
    }

    if (isTransfer && selectedObj) {
      const acctNum = String(selectedObj.accountNumber || "").trim();
      App.dom.transferMethodBadge.textContent = selectedObj.name || App.t("pay.transferBadge");
      App.dom.transferBankName.textContent = selectedObj.bankName || "";
      App.dom.transferAccountNumber.textContent = acctNum || App.t("pay.accountNotSet");
      const holderText = selectedObj.accountHolder
        ? `${App.t("pay.transferAcctHolderPrefix")} ${selectedObj.accountHolder}`
        : (selectedObj.note || "");
      App.dom.transferAccountHolder.textContent = holderText;
      App.dom.transferAccountHolder.classList.toggle("hidden", !holderText);
      App.dom.copyAccountBtn.classList.toggle("hidden", !acctNum);
      const emptyHint = !acctNum ? App.t("pay.transferUploadTip") : (selectedObj.accountHolder && selectedObj.note ? selectedObj.note : "");
      App.dom.transferEmptyHint.textContent = emptyHint;
      App.dom.transferEmptyHint.classList.toggle("hidden", !emptyHint);
    }

    if (isCash) updateCashChangeUI();
    else updateVerifyLockUI();
  }

  function openPaymentModal() {
    if (App.state.cart.length === 0) return;
    const totals = getCartTotals();
    App.state.pendingCheckoutReqId = makeRequestId();
    App.state.selectedPaymentMethodId = "pm-cash";
    App.state.selectedPaymentMethod = "Tunai";

    App.dom.payModalTotal.textContent = App.formatRp(totals.total);
    App.dom.qrisAmountText.textContent = App.formatRp(totals.total);
    App.dom.transferAmountText.textContent = App.formatRp(totals.total);
    App.dom.payVerifyAmount.textContent = App.formatRp(totals.total);
    App.dom.payVerifyCheck.checked = false;
    App.dom.payReferenceInput.value = "";
    App.dom.cashReceivedInput.value = String(totals.total);

    renderPayMethodGrid();
    buildQuickCashButtons(totals.total);
    updatePaymentMethodUI();
    App.openModal("paymentModal");
    setTimeout(() => { App.dom.cashReceivedInput.focus(); App.dom.cashReceivedInput.select(); }, 50);
  }

  // Wait-for-commit authoritative checkout (AUD-01, AUD-02, AUD-04, AUD-05)
  async function confirmPayment() {
    if (App.state.cart.length === 0 || App.state.isSubmittingPayment) return;

    const totals = getCartTotals();
    const selectedObj = getPaymentMethodById(App.state.selectedPaymentMethodId) || getPaymentMethods()[0];
    const isCash = selectedObj && selectedObj.type === "cash";
    const amountPaid = isCash ? Math.round(Number(App.dom.cashReceivedInput.value) || 0) : totals.total;

    if (isCash && amountPaid < totals.total) {
      App.showToast(App.t("pay.cashInsufficient"), "error");
      return;
    }
    if (!isCash && !App.dom.payVerifyCheck.checked) {
      App.showToast(App.t("pay.verifyRequiredErr"), "error");
      return;
    }

    const payload = {
      mode: App.state.posMode,
      clientRequestId: App.state.pendingCheckoutReqId || makeRequestId(),
      customer: App.isRetailMode() ? "" : App.state.customerName.trim(),
      items: App.state.cart.map((c) => ({ productId: c.productId, qty: Number(c.qty) || 1 })),
      discountType: App.state.discountType,
      discountInput: Number(App.state.discountValue) || 0,
      extraFees: App.state.extraFees.map((f) => ({ id: f.id, name: f.name, type: f.type, value: Number(f.value) || 0 })),
      taxEnabled: Boolean(App.state.taxEnabled),
      paymentMethodId: selectedObj.id,
      amountPaid,
      reference: isCash ? "" : App.dom.payReferenceInput.value.trim(),
      paymentVerified: !isCash && App.dom.payVerifyCheck.checked
    };

    const origBtnLabel = App.dom.confirmPaymentBtn.textContent;
    App.state.isSubmittingPayment = true;
    App.dom.confirmPaymentBtn.disabled = true;
    App.dom.confirmPaymentBtn.textContent = App.t("common.saving");
    if (App.dom.cancelPaymentBtn) App.dom.cancelPaymentBtn.disabled = true;
    window.addEventListener("beforeunload", beforeUnloadGuard);

    try {
      const res = await shared.checkout(payload);
      if (!res.ok) {
        if (res.status === 409 && res.data && res.data.productId) {
          const p = App.getProductById(res.data.productId);
          if (p && typeof res.data.availableStock === "number") {
            p.stock = res.data.availableStock;
            renderPOSCatalog();
            renderCart();
          }
          App.showToast(App.t("pay.stockNotEnough", { name: res.data.productName || App.t("cart.thisProduct") }), "error");
        } else {
          App.handleApiError(res);
        }
        return;
      }

      // Sync stock strictly from server-returned updatedStocks
      if (Array.isArray(res.data.updatedStocks)) {
        res.data.updatedStocks.forEach((u) => {
          const p = App.getProductById(u.productId);
          if (p) p.stock = Number(u.stock) || 0;
        });
      }

      const savedTx = res.data.transaction;
      if (savedTx) {
        App.state.recentTransactions.unshift(savedTx);
      }

      App.state.pendingCheckoutReqId = "";
      App.syncBrandingUI();
      App.closeModal("paymentModal");
      App.closeMobileOverlays();
      resetCart();

      if (savedTx) {
        App.showReceiptModal(savedTx);
        App.showToast(App.t("pay.txSavedToast", { id: savedTx.id }), "success");
      }
    } finally {
      App.state.isSubmittingPayment = false;
      App.dom.confirmPaymentBtn.textContent = origBtnLabel;
      if (App.dom.cancelPaymentBtn) App.dom.cancelPaymentBtn.disabled = false;
      window.removeEventListener("beforeunload", beforeUnloadGuard);
      if (App.dom.paymentModal && !App.dom.paymentModal.classList.contains("hidden")) {
        updatePaymentMethodUI();
      }
    }
  }

  function exitQrisFullscreen() {
    qrisOpenedInFullscreen = false;
    if (document.fullscreenElement === App.dom.qrisZoomModal && typeof document.exitFullscreen === "function") {
      try {
        const res = document.exitFullscreen();
        if (res && typeof res.catch === "function") res.catch(() => {});
      } catch {
        // Ignore fullscreen exit errors
      }
    }
  }

  function openQrisZoomModal() {
    const selectedObj = getPaymentMethodById(App.state.selectedPaymentMethodId);
    if (!selectedObj || !App.isValidImageUrl(selectedObj.qrisImage)) return;
    App.dom.qrisZoomTitle.textContent = selectedObj.name || App.t("pay.qrisZoomTitle");
    App.dom.qrisZoomAmount.textContent = App.dom.payModalTotal.textContent;
    App.dom.qrisZoomImg.src = selectedObj.qrisImage;
    App.openModal("qrisZoomModal");
    if (typeof App.dom.qrisZoomModal.requestFullscreen === "function") {
      try {
        const pr = App.dom.qrisZoomModal.requestFullscreen();
        if (pr && typeof pr.then === "function") {
          pr.then(() => { qrisOpenedInFullscreen = true; }).catch(() => { qrisOpenedInFullscreen = false; });
        }
      } catch {
        qrisOpenedInFullscreen = false;
      }
    }
  }

  function copyTransferAccountNumber() {
    const selectedObj = getPaymentMethodById(App.state.selectedPaymentMethodId);
    const acct = selectedObj ? String(selectedObj.accountNumber || "").trim() : "";
    if (!acct) return;
    if (navigator.clipboard && typeof navigator.clipboard.writeText === "function") {
      navigator.clipboard.writeText(acct)
        .then(() => App.showToast(App.t("pay.copiedToast"), "success"))
        .catch(() => App.showToast(App.t("pay.copyFallbackToast", { acct }), "info"));
      return;
    }
    App.showToast(App.t("pay.copyFallbackToast", { acct }), "info");
  }

  function bindPosEvents() {
    App.dom.posSearchInput.addEventListener("input", () => {
      App.state.posSearch = App.dom.posSearchInput.value;
      App.dom.posSearchClear.classList.toggle("hidden", !App.state.posSearch);
      renderPOSCatalog();
    });

    App.dom.posSearchInput.addEventListener("keydown", (e) => {
      if (e.key === "Enter") {
        const q = App.state.posSearch.trim().toLowerCase();
        if (!q) return;
        const exactSku = App.state.products.find((p) => p.sku.toLowerCase() === q);
        if (exactSku) {
          e.preventDefault();
          const added = addToCart(exactSku.id, 1);
          if (added) {
            App.dom.posSearchInput.value = "";
            App.state.posSearch = "";
            App.dom.posSearchClear.classList.add("hidden");
            renderPOSCatalog();
            App.showToast(`+1 ${exactSku.name}`, "success");
          } else {
            App.dom.posSearchInput.select();
          }
        }
      }
    });

    App.dom.posSearchClear.addEventListener("click", () => {
      App.dom.posSearchInput.value = "";
      App.state.posSearch = "";
      App.dom.posSearchClear.classList.add("hidden");
      renderPOSCatalog();
      App.dom.posSearchInput.focus();
    });

    App.dom.categoryTabs.addEventListener("click", (e) => {
      const tab = e.target.closest(".cat-tab");
      if (!tab) return;
      App.state.activeCategory = tab.dataset.category;
      renderPOSCatalog();
    });

    App.dom.productGrid.addEventListener("click", (e) => {
      const card = e.target.closest(".product-card");
      if (card) addToCart(card.dataset.productId, 1);
    });

    App.dom.productGrid.addEventListener("keydown", (e) => {
      if (e.key === "Enter" || e.key === " ") {
        const card = e.target.closest(".product-card");
        if (!card) return;
        e.preventDefault();
        addToCart(card.dataset.productId, 1);
      }
    });

    App.dom.cartItemsList.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-action]");
      if (!btn) return;
      const row = btn.closest(".cart-item");
      if (!row) return;
      const prodId = row.dataset.cartId;
      const item = App.state.cart.find((c) => c.productId === prodId);
      if (!item) return;
      const prod = App.getProductById(prodId);

      if (btn.dataset.action === "inc") {
        updateCartQty(prodId, item.qty + 1);
      } else if (btn.dataset.action === "dec") {
        if (item.qty <= 1) {
          App.askConfirm(
            App.t("cart.removeItemConfirmTitle"),
            App.t("cart.removeItemConfirmMsg", { name: prod ? prod.name : App.t("cart.thisProduct") }),
            () => removeFromCart(prodId),
            App.t("common.yesDelete")
          );
        } else {
          updateCartQty(prodId, item.qty - 1);
        }
      } else if (btn.dataset.action === "remove") {
        App.askConfirm(
          App.t("cart.removeItemConfirmTitle"),
          App.t("cart.removeItemConfirmMsg", { name: prod ? prod.name : App.t("cart.thisProduct") }),
          () => removeFromCart(prodId),
          App.t("common.yesDelete")
        );
      }
    });

    App.dom.cartItemsList.addEventListener("change", (e) => {
      if (e.target.dataset.action !== "input") return;
      const row = e.target.closest(".cart-item");
      if (!row) return;
      const prodId = row.dataset.cartId;
      const parsed = parseInt(e.target.value, 10);
      if (isNaN(parsed) || parsed <= 0) {
        const prod = App.getProductById(prodId);
        renderCart();
        App.askConfirm(
          App.t("cart.removeItemConfirmTitle"),
          App.t("cart.removeItemConfirmMsg", { name: prod ? prod.name : App.t("cart.thisProduct") }),
          () => removeFromCart(prodId),
          App.t("common.yesDelete")
        );
      } else {
        updateCartQty(prodId, parsed);
      }
    });

    App.dom.customerNameInput.addEventListener("input", () => { App.state.customerName = App.dom.customerNameInput.value; });
    App.dom.discountTypeSelect.addEventListener("change", () => { App.state.discountType = App.dom.discountTypeSelect.value; renderCart(); });
    App.dom.discountValueInput.addEventListener("input", () => { App.state.discountValue = Math.max(0, Number(App.dom.discountValueInput.value) || 0); renderCart(); });
    App.dom.taxToggle.addEventListener("change", () => { App.state.taxEnabled = App.dom.taxToggle.checked; renderCart(); });
    App.dom.addExtraFeeBtn.addEventListener("click", () => openExtraFeeModal(null));

    App.dom.cartExtraFeesList.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-fee-action]");
      if (!btn) return;
      const itemEl = btn.closest(".cart-fee-item");
      if (!itemEl) return;
      const feeId = itemEl.dataset.feeId;
      if (btn.dataset.feeAction === "remove") {
        const fee = App.state.extraFees.find((f) => f.id === feeId);
        App.askConfirm(
          App.t("cart.removeFeeConfirmTitle"),
          App.t("cart.removeFeeConfirmMsg", { name: fee ? fee.name : App.t("cart.thisFee") }),
          () => {
            App.state.extraFees = App.state.extraFees.filter((f) => f.id !== feeId);
            renderCart();
            App.showToast(App.t("cart.feeRemovedToast"), "info");
          },
          App.t("common.yesDelete")
        );
      } else if (btn.dataset.feeAction === "edit") {
        openExtraFeeModal(feeId);
      }
    });

    App.dom.feePresetGrid.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-fee-name]");
      if (!btn) return;
      App.dom.feeNameInput.value = btn.dataset.feeNameI18n ? App.t(btn.dataset.feeNameI18n) : (btn.dataset.feeName || "");
      App.dom.feeTypeSelect.value = btn.dataset.feeType || "amount";
      App.dom.feeValueInput.value = btn.dataset.feeVal || "";
      if (!btn.dataset.feeVal) App.dom.feeValueInput.focus();
    });

    App.dom.extraFeeForm.addEventListener("submit", saveExtraFeeForm);
    App.dom.clearCartBtn.addEventListener("click", () => {
      if (App.state.cart.length === 0 && App.state.extraFees.length === 0) return;
      App.askConfirm(App.t("cart.clearConfirmTitle"), App.t("cart.clearConfirmMsg"), () => {
        resetCart();
        App.showToast(App.t("cart.clearedToast"), "info");
      }, App.t("cart.clear"));
    });
    App.dom.holdOrderBtn.addEventListener("click", holdCurrentOrder);
    App.dom.checkoutBtn.addEventListener("click", openPaymentModal);

    App.dom.heldOrdersBtn.addEventListener("click", () => { renderHeldModal(); App.openModal("heldModal"); });
    App.dom.heldList.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-held-action]");
      if (!btn) return;
      const card = btn.closest(".held-card");
      if (!card) return;
      const heldId = card.dataset.heldId;
      if (btn.dataset.heldAction === "resume") {
        resumeHeldOrder(heldId);
      } else if (btn.dataset.heldAction === "delete") {
        const held = App.state.heldOrders.find((h) => h.id === heldId);
        App.askConfirm(
          App.t("held.deleteTitle"),
          App.t("held.deleteConfirm", { name: held ? App.formatCustomerDisplay(held.customerName) : App.t("held.defaultCustomer") }),
          async () => {
            const res = await shared.deleteHeldOrder(App.state.posMode, heldId);
            if (!res.ok) { App.handleApiError(res); return; }
            App.state.heldOrders = App.state.heldOrders.filter((h) => h.id !== heldId);
            App.syncBrandingUI();
            renderHeldModal();
            App.showToast(App.t("held.deletedToast"), "info");
          },
          App.t("common.yesDelete")
        );
      }
    });

    App.dom.payMethodGrid.addEventListener("click", (e) => {
      const btn = e.target.closest(".pay-method-btn");
      if (!btn) return;
      App.state.selectedPaymentMethodId = btn.dataset.methodId;
      App.state.selectedPaymentMethod = btn.dataset.method;
      App.dom.payVerifyCheck.checked = false;
      updatePaymentMethodUI();
    });

    App.dom.payVerifyCheck.addEventListener("change", updateVerifyLockUI);
    App.dom.cashReceivedInput.addEventListener("input", updateCashChangeUI);
    App.dom.cashReceivedInput.addEventListener("keydown", (e) => {
      if (e.key === "Enter" && !App.dom.confirmPaymentBtn.disabled) { e.preventDefault(); confirmPayment(); }
    });
    App.dom.payReferenceInput.addEventListener("keydown", (e) => {
      if (e.key === "Enter" && !App.dom.confirmPaymentBtn.disabled) { e.preventDefault(); confirmPayment(); }
    });
    App.dom.quickCashButtons.addEventListener("click", (e) => {
      const btn = e.target.closest(".quick-cash-btn");
      if (!btn) return;
      App.dom.cashReceivedInput.value = btn.dataset.cash;
      updateCashChangeUI();
    });
    App.dom.confirmPaymentBtn.addEventListener("click", confirmPayment);
    App.dom.receiptDoneBtn.addEventListener("click", () => App.closeModal("receiptModal"));
    App.dom.printReceiptBtn.addEventListener("click", () => window.print());
    App.dom.copyAccountBtn.addEventListener("click", copyTransferAccountNumber);
    App.dom.qrisZoomBtn.addEventListener("click", openQrisZoomModal);
    App.dom.qrisPreviewImg.addEventListener("click", openQrisZoomModal);
    App.dom.qrisZoomImg.addEventListener("click", () => App.closeModal("qrisZoomModal"));
    document.addEventListener("fullscreenchange", () => {
      if (!document.fullscreenElement && qrisOpenedInFullscreen) {
        qrisOpenedInFullscreen = false;
        App.dom.qrisZoomModal.classList.add("hidden");
      }
    });
  }

  App.getPaymentMethods = getPaymentMethods;
  App.renderPOSCatalog = renderPOSCatalog;
  App.renderCart = renderCart;
  App.renderPayMethodGrid = renderPayMethodGrid;
  App.renderHeldModal = renderHeldModal;
  App.updatePaymentMethodUI = updatePaymentMethodUI;
  App.exitQrisFullscreen = exitQrisFullscreen;
  App.resetCart = resetCart;
  App.bindPosEvents = bindPosEvents;
})(window);
