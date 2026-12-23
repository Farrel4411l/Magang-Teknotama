/* ==========================================================================
   KasirKu POS v2.0 — Products, Categories, Atomic Restock & Stock Movements
   Wires server-atomic restock_product and stock_movements ledger (AUD-06, AUD-14).
   ========================================================================== */

(function (global) {
  "use strict";

  const App = (global.KasirKuApp = global.KasirKuApp || {});
  const shared = global.KasirKuShared;

  function getAllManagedCategories() {
    const set = new Set([...App.state.categories, ...App.state.products.map((p) => p.category)].map((c) => String(c || "").trim()).filter(Boolean));
    return Array.from(set).sort((a, b) => a.localeCompare(b, "id"));
  }

  function generateSequentialSku() {
    const existing = new Set(App.state.products.map((p) => String(p.sku || "").toUpperCase()));
    let maxNum = 0;
    App.state.products.forEach((p) => {
      const m = String(p.sku || "").trim().match(/^PRD-(\d+)$/i);
      if (m) {
        const n = parseInt(m[1], 10);
        if (n > maxNum) maxNum = n;
      }
    });
    let nextNum = maxNum + 1;
    let candidate = `PRD-${String(nextNum).padStart(3, "0")}`;
    while (existing.has(candidate)) {
      nextNum += 1;
      candidate = `PRD-${String(nextNum).padStart(3, "0")}`;
    }
    return candidate;
  }

  function closeStockSortMenu() {
    if (!App.dom.prodStockSortMenu || !App.dom.prodStockSortBtn) return;
    App.dom.prodStockSortMenu.classList.add("hidden");
    App.dom.prodStockSortBtn.setAttribute("aria-expanded", "false");
  }

  function toggleStockSortMenu() {
    const menu = App.dom.prodStockSortMenu;
    const btn = App.dom.prodStockSortBtn;
    if (!menu || !btn) return;
    if (!menu.classList.contains("hidden")) { closeStockSortMenu(); return; }
    menu.classList.remove("hidden");
    btn.setAttribute("aria-expanded", "true");
    const rect = btn.getBoundingClientRect();
    const mw = menu.offsetWidth || 180;
    const mh = menu.offsetHeight || 120;
    let left = Math.max(12, Math.min(rect.left + rect.width / 2 - mw / 2, window.innerWidth - mw - 12));
    let top = rect.bottom + 6;
    if (top + mh > window.innerHeight - 12 && rect.top - mh - 6 > 12) top = rect.top - mh - 6;
    menu.style.left = `${Math.round(left)}px`;
    menu.style.top = `${Math.round(top)}px`;
  }

  function updateStockSortUI() {
    const mode = App.state.prodStockSort || "none";
    App.dom.prodStockSortBtn.classList.toggle("active", mode !== "none");
    if (mode === "asc") {
      App.dom.prodStockSortLabel.textContent = App.t("stock.sort.ascHeader");
      App.dom.prodStockSortBtn.title = App.t("stock.sort.titleAsc");
      App.dom.prodStockSortIcon.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="19" x2="12" y2="5"></line><polyline points="5 12 12 5 19 12"></polyline></svg>`;
    } else if (mode === "desc") {
      App.dom.prodStockSortLabel.textContent = App.t("stock.sort.descHeader");
      App.dom.prodStockSortBtn.title = App.t("stock.sort.titleDesc");
      App.dom.prodStockSortIcon.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><polyline points="19 12 12 19 5 12"></polyline></svg>`;
    } else {
      App.dom.prodStockSortLabel.textContent = App.t("stock.sort.default");
      App.dom.prodStockSortBtn.title = App.t("stock.sort.titleDefault");
      App.dom.prodStockSortIcon.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>`;
    }
    App.dom.prodStockSortMenu.querySelectorAll("[data-stock-sort]").forEach((btn) => {
      const isActive = btn.dataset.stockSort === mode;
      btn.classList.toggle("active", isActive);
      btn.setAttribute("aria-checked", isActive ? "true" : "false");
    });
  }

  function renderProductsView() {
    const canManage = App.canManageStore();
    const currentCat = App.dom.prodCategoryFilter.value;
    const cats = Array.from(new Set(App.state.products.map((p) => p.category).filter(Boolean))).sort((a, b) => a.localeCompare(b, "id"));
    App.dom.prodCategoryFilter.innerHTML = `<option value="all">${App.escapeHtml(App.t("prod.allCategories"))}</option>` +
      cats.map((c) => `<option value="${App.escapeHtml(c)}">${App.escapeHtml(c)}</option>`).join("");
    if (cats.includes(currentCat)) App.dom.prodCategoryFilter.value = currentCat;

    const q = App.dom.prodSearchInput.value.trim().toLowerCase();
    const catFilter = App.dom.prodCategoryFilter.value;
    const filtered = App.state.products.filter((p) => {
      if (catFilter !== "all" && p.category !== catFilter) return false;
      if (q) return p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q);
      return true;
    });

    const colSpan = canManage ? 7 : 5;
    if (filtered.length === 0) {
      App.dom.productsTableBody.innerHTML = `<tr><td colspan="${colSpan}" class="text-center muted" style="padding: 36px;">${App.escapeHtml(App.t("prod.emptyFilter"))}</td></tr>`;
      App.renderPaginationBar(App.dom.productsPagination, { total: 0 }, App.t("prod.entity"));
      updateStockSortUI();
      return;
    }

    const sorted = [...filtered];
    if (App.state.prodStockSort === "asc") sorted.sort((a, b) => a.stock - b.stock || a.name.localeCompare(b.name, "id"));
    else if (App.state.prodStockSort === "desc") sorted.sort((a, b) => b.stock - a.stock || a.name.localeCompare(b.name, "id"));

    const pageSize = App.TABLE_PAGE_SIZE;
    const total = sorted.length;
    const totalPages = Math.max(1, Math.ceil(total / pageSize));
    const page = Math.min(Math.max(1, Number(App.state.prodPage) || 1), totalPages);
    App.state.prodPage = page;
    const startIdx = (page - 1) * pageSize;
    const slice = sorted.slice(startIdx, startIdx + pageSize);
    updateStockSortUI();

    App.dom.productsTableBody.innerHTML = slice.map((p) => {
      const st = App.getStockStatusMeta(p.stock);
      return `
        <tr data-prod-id="${App.escapeHtml(p.id)}">
          <td class="mono muted" data-label="${App.escapeHtml(App.t("prod.col.sku"))}">${App.escapeHtml(p.sku)}</td>
          <td class="td-prod-main">
            <div class="table-prod-cell">
              ${App.renderProductThumbHtml(p, "prod-thumb sm")}
              <div>
                <strong>${App.escapeHtml(p.name)}</strong>
                <div class="muted" style="font-size:11.5px;">${App.escapeHtml(App.t("prod.unitPrefix"))}: ${App.escapeHtml(p.unit || "pcs")}</div>
              </div>
            </div>
          </td>
          <td data-label="${App.escapeHtml(App.t("prod.col.category"))}"><span class="badge-soft">${App.escapeHtml(p.category)}</span></td>
          ${canManage ? `<td class="text-right mono muted" data-label="${App.escapeHtml(App.t("prod.col.cost"))}">${App.formatRp(p.cost)}</td>` : ""}
          <td class="text-right mono" data-label="${App.escapeHtml(App.t("prod.col.price"))}"><strong>${App.formatRp(p.price)}</strong></td>
          <td class="text-center" data-label="${App.escapeHtml(App.t("prod.col.stock"))}">
            <span class="stock-pill ${st.state}">${Number(p.stock) || 0} ${App.escapeHtml(p.unit || "pcs")} &bull; ${App.escapeHtml(st.label)}</span>
          </td>
          ${canManage ? `
            <td class="text-right td-actions">
              <div class="table-actions">
                <button type="button" class="btn-table success" data-prod-action="restock">${App.escapeHtml(App.t("prod.restockBtn"))}</button>
                <button type="button" class="btn-table" data-prod-action="edit">${App.escapeHtml(App.t("common.edit"))}</button>
                <button type="button" class="btn-table danger" data-prod-action="delete">${App.escapeHtml(App.t("common.delete"))}</button>
              </div>
            </td>` : ""}
        </tr>`;
    }).join("");

    App.renderPaginationBar(App.dom.productsPagination, {
      page,
      total,
      totalPages,
      startNum: startIdx + 1,
      endNum: Math.min(startIdx + pageSize, total)
    }, App.t("prod.entity"));
  }

  function updateDraftPhoto(stateKey, previewImg, placeholderEl, removeBtn, photoInput, cameraInput, url) {
    const valid = App.isValidImageUrl(url) ? url : "";
    App.state[stateKey] = valid;
    if (valid) {
      previewImg.src = valid;
      previewImg.classList.remove("hidden");
      placeholderEl.classList.add("hidden");
      removeBtn.classList.remove("hidden");
    } else {
      previewImg.src = "";
      previewImg.classList.add("hidden");
      placeholderEl.classList.remove("hidden");
      removeBtn.classList.add("hidden");
      if (photoInput) photoInput.value = "";
      if (cameraInput) cameraInput.value = "";
    }
  }

  function setDraftProductPhoto(url) {
    updateDraftPhoto("draftProductPhoto", App.dom.prodPhotoPreviewImg, App.dom.prodPhotoPlaceholder, App.dom.prodPhotoRemoveBtn, App.dom.prodPhotoInput, App.dom.prodCameraInput, url);
  }

  function setDraftQrisPhoto(url) {
    updateDraftPhoto("draftQrisPhoto", App.dom.pmQrisPreviewImg, App.dom.pmQrisPlaceholder, App.dom.pmQrisRemoveBtn, App.dom.pmQrisPhotoInput, App.dom.pmQrisCameraInput, url);
  }

  function populateProductCategorySelect(selectedCategory = "") {
    const set = new Set(getAllManagedCategories());
    if (selectedCategory) set.add(selectedCategory);
    const sortedCats = Array.from(set).sort((a, b) => a.localeCompare(b, "id"));
    App.dom.prodCategorySelect.innerHTML =
      `<option value="">${App.escapeHtml(App.t("prod.chooseCat"))}</option>` +
      sortedCats.map((c) => `<option value="${App.escapeHtml(c)}">${App.escapeHtml(c)}</option>`).join("") +
      `<option value="__manual__">${App.escapeHtml(App.t("prod.manualCatOption"))}</option>`;
    App.dom.prodCategorySelect.value = selectedCategory || "";
    App.dom.prodCategoryManualWrap.classList.add("hidden");
    App.dom.prodCategoryInput.required = false;
    App.dom.prodCategoryInput.value = "";
  }

  function handleCategorySelectChange() {
    const isManual = App.dom.prodCategorySelect.value === "__manual__";
    App.dom.prodCategoryManualWrap.classList.toggle("hidden", !isManual);
    App.dom.prodCategoryInput.required = isManual;
    if (isManual) App.dom.prodCategoryInput.focus();
    else App.dom.prodCategoryInput.value = "";
  }

  function renderCategoryManageList() {
    const cats = getAllManagedCategories();
    if (cats.length === 0) {
      App.dom.categoryManageList.innerHTML = `<p class="muted text-center" style="margin: 12px 0;">${App.escapeHtml(App.t("cat.empty"))}</p>`;
      return;
    }
    App.dom.categoryManageList.innerHTML = cats.map((cat) => {
      const count = App.state.products.filter((p) => p.category === cat).length;
      return `
        <div class="cat-manage-row">
          <div><strong>${App.escapeHtml(cat)}</strong><small>${App.escapeHtml(App.t("cat.prodCount", { n: count }))}</small></div>
          <button type="button" class="btn btn-danger-outline btn-sm" data-cat-delete="${App.escapeHtml(cat)}">${App.escapeHtml(App.t("common.delete"))}</button>
        </div>`;
    }).join("");
  }

  function openCategoryModal() {
    App.dom.newCategoryInput.value = "";
    renderCategoryManageList();
    App.openModal("categoryModal");
  }

  async function addCategoryName(rawName) {
    const clean = String(rawName || "").trim();
    if (!clean) return;
    App.dom.addCategorySubmitBtn.disabled = true;
    try {
      const res = await shared.addCategory(App.state.posMode, clean);
      if (!res.ok) {
        if (res.status === 409) App.showToast(App.t("cat.existsWarn", { name: clean }), "warning");
        else App.handleApiError(res);
        return;
      }
      App.state.categories = res.data.categories || App.state.categories;
      App.dom.newCategoryInput.value = "";
      renderCategoryManageList();
      if (!App.dom.productModal.classList.contains("hidden")) populateProductCategorySelect(clean);
      App.showToast(App.t("cat.addedToast", { name: clean }), "success");
    } finally {
      App.dom.addCategorySubmitBtn.disabled = false;
    }
  }

  function deleteCategoryName(catName) {
    const usedCount = App.state.products.filter((p) => p.category === catName).length;
    const fallback = catName.toLowerCase() === "lainnya" ? "Umum" : "Lainnya";
    const msg = usedCount > 0
      ? App.t("cat.deleteUsedMsg", { name: catName, n: usedCount, fallback })
      : App.t("cat.deleteMsg", { name: catName });

    App.askConfirm(App.t("cat.deleteTitle"), msg, async () => {
      const res = await shared.deleteCategory(App.state.posMode, catName);
      if (!res.ok) { App.handleApiError(res); return; }
      App.state.categories = res.data.categories || [];
      if (usedCount > 0 && res.data.reassignedTo) {
        App.state.products.forEach((p) => { if (p.category === catName) p.category = res.data.reassignedTo; });
      }
      if (App.state.activeCategory === catName) App.state.activeCategory = "Semua";
      renderCategoryManageList();
      App.renderPOSCatalog();
      renderProductsView();
      if (!App.dom.productModal.classList.contains("hidden")) {
        const cur = App.dom.prodCategorySelect.value === "__manual__" ? App.dom.prodCategoryInput.value.trim() : App.dom.prodCategorySelect.value.trim();
        populateProductCategorySelect(cur === catName ? "" : cur);
      }
      App.showToast(App.t("cat.deletedToast", { name: catName }), "info");
    }, App.t("common.yesDelete"));
  }

  function openProductModal(product = null) {
    if (product) {
      App.dom.productModalTitle.textContent = App.t("prod.modalEdit");
      App.dom.prodIdInput.value = product.id;
      App.dom.prodSkuInput.value = product.sku;
      App.dom.prodNameInput.value = product.name;
      populateProductCategorySelect(product.category || "");
      App.dom.prodCostInput.value = product.cost;
      App.dom.prodPriceInput.value = product.price;
      App.dom.prodStockInput.value = product.stock;
      App.dom.prodUnitInput.value = product.unit || "pcs";
      setDraftProductPhoto(product.photo || "");
    } else {
      App.dom.productModalTitle.textContent = App.t("prod.modalAdd");
      App.dom.productForm.reset();
      App.dom.prodIdInput.value = "";
      populateProductCategorySelect("");
      if (getAllManagedCategories().length === 0) {
        App.dom.prodCategorySelect.value = "__manual__";
        handleCategorySelectChange();
      }
      App.dom.prodSkuInput.value = generateSequentialSku();
      App.dom.prodUnitInput.value = "pcs";
      setDraftProductPhoto("");
    }
    App.openModal("productModal");
  }

  async function saveProductForm(e) {
    e.preventDefault();
    const id = App.dom.prodIdInput.value.trim();
    const sku = App.dom.prodSkuInput.value.trim().toUpperCase();
    const name = App.dom.prodNameInput.value.trim();
    const category = App.dom.prodCategorySelect.value === "__manual__"
      ? App.dom.prodCategoryInput.value.trim()
      : App.dom.prodCategorySelect.value.trim();

    if (!sku || !name) { App.showToast(App.t("prod.reqFieldsErr"), "error"); return; }
    if (!category) { App.showToast(App.t("prod.reqCategoryErr"), "error"); return; }

    App.dom.saveProductBtn.disabled = true;
    try {
      const res = await shared.saveProduct({
        mode: App.state.posMode,
        id,
        sku,
        name,
        category,
        cost: Math.max(0, Math.round(Number(App.dom.prodCostInput.value) || 0)),
        price: Math.max(0, Math.round(Number(App.dom.prodPriceInput.value) || 0)),
        stock: Math.max(0, parseInt(App.dom.prodStockInput.value, 10) || 0),
        unit: App.dom.prodUnitInput.value.trim() || "pcs",
        photo: App.state.draftProductPhoto || ""
      });
      if (!res.ok) {
        if (res.data && res.data.errorKey === "prod.dupSkuErr") App.showToast(App.t("prod.dupSkuErr", { sku }), "error");
        else App.handleApiError(res);
        return;
      }

      const saved = res.data.product;
      App.state.categories = res.data.categories || App.state.categories;
      if (id) {
        const idx = App.state.products.findIndex((p) => p.id === id);
        if (idx !== -1) App.state.products[idx] = saved;
        App.showToast(App.t("prod.updatedToast", { name: saved.name }), "success");
      } else {
        App.state.products.unshift(saved);
        App.showToast(App.t("prod.addedToast", { name: saved.name }), "success");
      }

      App.syncBrandingUI();
      App.closeModal("productModal");
      renderProductsView();
      App.renderPOSCatalog();
      App.renderCart();
    } finally {
      App.dom.saveProductBtn.disabled = false;
    }
  }

  function openRestockModal(productId) {
    const prod = App.getProductById(productId);
    if (!prod) return;
    App.dom.restockProdId.value = prod.id;
    App.dom.restockProdInfo.innerHTML = `
      <div class="table-prod-cell">
        ${App.renderProductThumbHtml(prod, "prod-thumb sm")}
        <div>
          <strong>${App.escapeHtml(prod.name)}</strong>
          <div class="muted" style="margin-top:2px;">${App.escapeHtml(App.t("restock.currentInfo", { sku: prod.sku }))} <strong>${Number(prod.stock) || 0} ${App.escapeHtml(prod.unit || "pcs")}</strong></div>
        </div>
      </div>`;
    App.dom.restockQtyInput.value = "1";
    App.dom.restockNoteInput.value = "";
    App.openModal("restockModal");
  }

  async function submitRestockForm(e) {
    e.preventDefault();
    const prod = App.getProductById(App.dom.restockProdId.value);
    const addQty = parseInt(App.dom.restockQtyInput.value, 10);
    if (!prod || isNaN(addQty) || addQty < 1 || addQty > 1000000) {
      App.showToast(App.t("restock.invalidErr"), "error");
      return;
    }

    App.dom.restockSubmitBtn.disabled = true;
    try {
      const res = await shared.restockProduct({
        mode: App.state.posMode,
        productId: prod.id,
        qty: addQty,
        note: App.dom.restockNoteInput.value.trim()
      });
      if (!res.ok) { App.handleApiError(res, "restock.invalidErr"); return; }
      prod.stock = Number(res.data.product.stock) || prod.stock;
      App.syncBrandingUI();
      App.closeModal("restockModal");
      renderProductsView();
      App.renderPOSCatalog();
      App.showToast(App.t("restock.successToast", { name: prod.name, qty: addQty, total: prod.stock }), "success");
    } finally {
      App.dom.restockSubmitBtn.disabled = false;
    }
  }

  function deleteProduct(productId) {
    const prod = App.getProductById(productId);
    if (!prod) return;
    App.askConfirm(
      App.t("prod.deleteTitle"),
      App.t("prod.deleteConfirm", { name: prod.name }),
      async () => {
        const res = await shared.deleteProduct(App.state.posMode, productId);
        if (!res.ok) { App.handleApiError(res); return; }
        App.state.products = App.state.products.filter((p) => p.id !== productId);
        App.state.cart = App.state.cart.filter((c) => c.productId !== productId);
        App.syncBrandingUI();
        renderProductsView();
        App.renderPOSCatalog();
        App.renderCart();
        App.showToast(App.t("prod.deletedToast", { name: prod.name }), "success");
      },
      App.t("prod.deleteBtn")
    );
  }

  async function openStockMovementsModal() {
    App.dom.stockMovementsList.innerHTML = `<p class="muted text-center" style="padding:18px;">...</p>`;
    App.openModal("stockMovementsModal");
    const res = await shared.listStockMovements(App.state.posMode);
    if (!res.ok) {
      App.closeModal("stockMovementsModal");
      App.handleApiError(res);
      return;
    }
    const items = Array.isArray(res.data.movements) ? res.data.movements : [];
    if (items.length === 0) {
      App.dom.stockMovementsList.innerHTML = `<p class="muted text-center" style="padding:24px;">${App.escapeHtml(App.t("prod.movementsEmpty"))}</p>`;
      return;
    }
    App.dom.stockMovementsList.innerHTML = items.map((m) => {
      const delta = Number(m.delta) || 0;
      const reasonLabel = App.t(`prod.reason.${m.reason}`);
      return `
        <div class="movement-row">
          <div class="movement-meta">
            <strong>${App.escapeHtml(m.productName)} &bull; <span class="badge-soft muted-pill">${App.escapeHtml(reasonLabel)}</span></strong>
            <small>${App.escapeHtml(App.formatDateTime(m.createdAt))} &bull; ${App.escapeHtml(m.actor || "-")} &bull; ${Number(m.stockBefore) || 0} &rarr; ${Number(m.stockAfter) || 0}${m.note ? ` &bull; ${App.escapeHtml(m.note)}` : ""}</small>
          </div>
          <span class="movement-delta mono ${delta >= 0 ? "plus" : "minus"}">${delta >= 0 ? "+" : ""}${delta}</span>
        </div>`;
    }).join("");
  }

  function bindImagePicker(cfg) {
    if (!cfg.fileInput || !cfg.chooseBtn) return;
    const triggerFile = () => cfg.fileInput.click();
    const triggerCam = () => cfg.cameraInput && cfg.cameraInput.click();
    const onFileChange = async (inputEl) => {
      const file = inputEl.files && inputEl.files[0];
      if (!file) return;
      if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
        App.showToast(App.t("prod.photoInvalidErr"), "error");
        inputEl.value = "";
        return;
      }
      try {
        const dataUrl = await App.resizeImageFile(file, cfg.maxDim, cfg.quality);
        cfg.setDraft(dataUrl);
        App.showToast(App.t(cfg.loadedToastKey), "success");
      } catch {
        App.showToast(App.t("prod.photoReadErr"), "error");
      }
    };
    cfg.chooseBtn.addEventListener("click", triggerFile);
    if (cfg.cameraBtn) cfg.cameraBtn.addEventListener("click", triggerCam);
    if (cfg.previewBox) {
      cfg.previewBox.addEventListener("click", triggerFile);
      cfg.previewBox.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") { e.preventDefault(); triggerFile(); }
      });
    }
    cfg.fileInput.addEventListener("change", () => onFileChange(cfg.fileInput));
    if (cfg.cameraInput) cfg.cameraInput.addEventListener("change", () => onFileChange(cfg.cameraInput));
    if (cfg.removeBtn) {
      cfg.removeBtn.addEventListener("click", () => {
        if (!cfg.getDraft()) return;
        App.askConfirm(App.t(cfg.removeTitleKey), App.t(cfg.removeMsgKey), () => {
          cfg.setDraft("");
          App.showToast(App.t(cfg.removedToastKey), "info");
        }, App.t("common.yesDelete"));
      });
    }
  }

  function bindProductEvents() {
    App.dom.prodSearchInput.addEventListener("input", () => { App.state.prodPage = 1; renderProductsView(); });
    App.dom.prodCategoryFilter.addEventListener("change", () => { App.state.prodPage = 1; renderProductsView(); });
    App.dom.productsPagination.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-page]");
      if (!btn || btn.disabled) return;
      App.state.prodPage = Number(btn.dataset.page) || 1;
      renderProductsView();
    });
    App.dom.prodStockSortBtn.addEventListener("click", (e) => { e.stopPropagation(); toggleStockSortMenu(); });
    App.dom.prodStockSortMenu.addEventListener("click", (e) => {
      const opt = e.target.closest("[data-stock-sort]");
      if (!opt) return;
      App.state.prodStockSort = opt.dataset.stockSort || "none";
      App.state.prodPage = 1;
      closeStockSortMenu();
      renderProductsView();
    });
    document.addEventListener("click", (e) => {
      if (App.dom.prodStockSortMenu.classList.contains("hidden")) return;
      if (!e.target.closest || (!e.target.closest("#prodStockSortMenu") && !e.target.closest("#prodStockSortBtn"))) closeStockSortMenu();
    });
    window.addEventListener("resize", closeStockSortMenu);
    const scroller = App.dom.productsTableBody.closest(".table-responsive");
    if (scroller) scroller.addEventListener("scroll", closeStockSortMenu);

    App.dom.viewStockMovementsBtn.addEventListener("click", openStockMovementsModal);
    App.dom.manageCategoriesBtn.addEventListener("click", openCategoryModal);
    App.dom.productModalManageCatBtn.addEventListener("click", openCategoryModal);
    App.dom.addProductBtn.addEventListener("click", () => openProductModal(null));
    App.dom.categoryAddForm.addEventListener("submit", (e) => { e.preventDefault(); addCategoryName(App.dom.newCategoryInput.value); });
    App.dom.categoryManageList.addEventListener("click", (e) => {
      const delBtn = e.target.closest("[data-cat-delete]");
      if (delBtn) deleteCategoryName(delBtn.dataset.catDelete);
    });

    App.dom.productsTableBody.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-prod-action]");
      if (!btn) return;
      const row = btn.closest("tr");
      if (!row) return;
      const pid = row.dataset.prodId;
      if (btn.dataset.prodAction === "restock") openRestockModal(pid);
      else if (btn.dataset.prodAction === "edit") openProductModal(App.getProductById(pid));
      else if (btn.dataset.prodAction === "delete") deleteProduct(pid);
    });

    App.dom.prodCategorySelect.addEventListener("change", handleCategorySelectChange);
    App.dom.productForm.addEventListener("submit", saveProductForm);
    App.dom.restockForm.addEventListener("submit", submitRestockForm);

    bindImagePicker({
      chooseBtn: App.dom.prodPhotoChooseBtn,
      cameraBtn: App.dom.prodCameraBtn,
      previewBox: App.dom.prodPhotoPreviewBox,
      fileInput: App.dom.prodPhotoInput,
      cameraInput: App.dom.prodCameraInput,
      removeBtn: App.dom.prodPhotoRemoveBtn,
      getDraft: () => App.state.draftProductPhoto,
      setDraft: setDraftProductPhoto,
      maxDim: 560,
      quality: 0.82,
      loadedToastKey: "prod.photoLoadedToast",
      removeTitleKey: "prod.photoRemoveTitle",
      removeMsgKey: "prod.photoRemoveConfirm",
      removedToastKey: "prod.photoRemovedToast"
    });
  }

  App.renderProductsView = renderProductsView;
  App.renderCategoryManageList = renderCategoryManageList;
  App.closeStockSortMenu = closeStockSortMenu;
  App.setDraftQrisPhoto = setDraftQrisPhoto;
  App.bindImagePicker = bindImagePicker;
  App.bindProductEvents = bindProductEvents;
})(window);
