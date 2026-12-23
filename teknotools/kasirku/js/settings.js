/* ==========================================================================
   KasirKu POS v2.0 — Independent Settings Forms, Payment Methods & Staff UI
   Fixes AUD-06 (staff management in store_members), AUD-09 (validated QRIS),
   and AUD-15 (separate forms so saving capital/tax never resets active cart).
   ========================================================================== */

(function (global) {
  "use strict";

  const App = (global.KasirKuApp = global.KasirKuApp || {});
  const shared = global.KasirKuShared;

  function isProfileConfigured() {
    const s = App.state.settings || {};
    return Boolean(String(s.storeName || "").trim() && String(s.cashierName || "").trim());
  }

  function getPaymentTypeMeta(type) {
    if (type === "cash") return App.t("pm.badgeCash");
    if (type === "qris") return App.t("pm.badgeQris");
    if (type === "transfer") return App.t("pm.badgeTransfer");
    return App.t("pm.badgeCard");
  }

  function renderPaymentMethodsSettings() {
    if (!App.dom.settingsPaymentMethodList) return;
    const methods = App.getPaymentMethods();
    App.dom.settingsPaymentMethodList.innerHTML = methods.map((m) => {
      const hasQris = m.type === "qris" && App.isValidImageUrl(m.qrisImage);
      let summary = "";
      if (m.type === "cash") summary = App.t("pm.summaryCash");
      else if (m.type === "qris") summary = hasQris ? App.t("pm.summaryQrisReady") : App.t("pm.summaryQrisEmpty");
      else if (m.type === "transfer") {
        if (m.accountNumber) {
          const label = [m.bankName, m.accountNumber, m.accountHolder ? `${App.t("pay.transferAcctHolderPrefix")} ${m.accountHolder}` : ""].filter(Boolean).join(" • ");
          summary = App.t("pm.summaryAcctReady", { acct: label });
        } else {
          summary = App.t("pm.summaryAcctEmpty");
        }
      } else {
        summary = m.note || App.t("pm.summaryCardNote");
      }

      const iconHtml = hasQris
        ? `<div class="pm-item-thumb"><img src="${App.escapeHtml(m.qrisImage)}" alt="${App.escapeHtml(m.name)}" /></div>`
        : `<div class="pm-item-icon" aria-hidden="true">${App.PAYMENT_TYPE_ICONS[m.type] || App.PAYMENT_TYPE_ICONS.card}</div>`;

      const actionsHtml = m.isSystem
        ? `<span class="badge-soft muted-pill">${App.escapeHtml(App.t("pm.systemPill"))}</span>`
        : `<button type="button" class="btn btn-outline btn-sm" data-pm-action="edit">${App.escapeHtml(App.t("common.edit"))}</button>
           <button type="button" class="btn btn-danger-outline btn-sm" data-pm-action="delete">${App.escapeHtml(App.t("common.delete"))}</button>`;

      return `
        <div class="pm-item${m.enabled === false ? " disabled" : ""}" data-pm-id="${App.escapeHtml(m.id)}">
          <div class="pm-item-main">
            ${iconHtml}
            <div class="pm-item-info">
              <div class="pm-item-badges">
                <strong>${App.escapeHtml(App.translateMethod(m.name))}</strong>
                <span class="badge-soft pill">${App.escapeHtml(getPaymentTypeMeta(m.type))}</span>
                <span class="badge-soft muted-pill">${App.escapeHtml(m.enabled === false ? App.t("pm.statusInactive") : App.t("pm.statusActive"))}</span>
              </div>
              <div class="pm-item-sub">${App.escapeHtml(summary)}</div>
            </div>
          </div>
          <div class="pm-item-actions">${actionsHtml}</div>
        </div>`;
    }).join("");
  }

  function renderStaffList() {
    if (!App.dom.settingsStaffList) return;
    const list = Array.isArray(App.state.staffList) ? App.state.staffList : [];
    if (list.length === 0) {
      App.dom.settingsStaffList.innerHTML = `<p class="muted" style="margin:6px 0;">${App.escapeHtml(App.t("staff.empty"))}</p>`;
      return;
    }
    const actorIsOwner = App.isOwner();
    App.dom.settingsStaffList.innerHTML = list.map((st) => {
      const roleLabel = App.t(`role.${st.role || "cashier"}`);
      const canEditRow = actorIsOwner || st.role === "cashier";
      const isSelf = App.state.authUser && Number(App.state.authUser.id) === Number(st.id);
      const canRemoveRow = actorIsOwner && !isSelf && st.role !== "owner";
      return `
        <div class="pm-item${st.isActive ? "" : " disabled"}" data-staff-id="${Number(st.id) || 0}">
          <div class="pm-item-main">
            <div class="pm-item-icon" aria-hidden="true">${App.escapeHtml(Array.from(String(st.displayName || "K").trim())[0]?.toUpperCase() || "K")}</div>
            <div class="pm-item-info">
              <div class="pm-item-badges">
                <strong>${App.escapeHtml(st.displayName)}</strong>
                <span class="badge-soft pill">${App.escapeHtml(roleLabel)}</span>
                <span class="badge-soft muted-pill">${App.escapeHtml(st.isActive ? App.t("pm.statusActive") : App.t("pm.statusInactive"))}</span>
              </div>
              <div class="pm-item-sub mono">@${App.escapeHtml(st.username)}</div>
            </div>
          </div>
          <div class="pm-item-actions">
            ${canEditRow ? `<button type="button" class="btn btn-outline btn-sm" data-staff-action="edit">${App.escapeHtml(App.t("common.edit"))}</button>` : ""}
            ${canRemoveRow ? `<button type="button" class="btn btn-danger-outline btn-sm" data-staff-action="delete">${App.escapeHtml(App.t("common.delete"))}</button>` : ""}
          </div>
        </div>`;
    }).join("");
  }

  async function loadStaffList() {
    if (!App.canManageStore()) return;
    const res = await shared.listStaff();
    if (res.ok && Array.isArray(res.data.staff)) {
      App.state.staffList = res.data.staff;
      renderStaffList();
    }
  }

  function renderSettingsForm() {
    const s = App.state.settings || {};
    App.dom.setStoreName.value = s.storeName || "";
    App.dom.setStoreAddress.value = s.storeAddress || "";
    App.dom.setStorePhone.value = s.storePhone || "";
    App.dom.setCashierName.value = s.cashierName || "";
    App.dom.setTaxRate.value = s.taxRate ?? 11;
    App.dom.setTaxDefaultEnabled.checked = Boolean(s.taxDefaultEnabled);
    App.dom.setDefaultDailyCapital.value = s.defaultDailyCapital ?? 0;
    App.dom.setShowCustomerOnReceipt.checked = s.showCustomerOnReceipt !== false;
    App.dom.setSyncGlobalStoreName.checked = false;
    App.dom.setReceiptFooter.value = s.receiptFooter || "";
    renderPaymentMethodsSettings();
    loadStaffList();
  }

  function updatePmModalFields() {
    const type = App.dom.pmTypeSelect.value || "qris";
    App.dom.pmQrisFields.classList.toggle("hidden", type !== "qris");
    App.dom.pmTransferFields.classList.toggle("hidden", type !== "transfer");
  }

  function openPaymentMethodModal(method = null) {
    if (method && method.isSystem) return;
    if (method) {
      App.dom.paymentMethodModalTitle.textContent = App.t("pm.modalEdit");
      App.dom.pmIdInput.value = method.id;
      App.dom.pmNameInput.value = method.name || "";
      App.dom.pmTypeSelect.value = ["qris", "transfer"].includes(method.type) ? method.type : "card";
      App.dom.pmBankNameInput.value = method.bankName || "";
      App.dom.pmAccountNumberInput.value = method.accountNumber || "";
      App.dom.pmAccountHolderInput.value = method.accountHolder || "";
      App.dom.pmNoteInput.value = method.note || "";
      App.dom.pmEnabledInput.checked = method.enabled !== false;
      App.setDraftQrisPhoto(method.qrisImage || "");
    } else {
      App.dom.paymentMethodModalTitle.textContent = App.t("pm.modalAdd");
      App.dom.paymentMethodForm.reset();
      App.dom.pmIdInput.value = "";
      App.dom.pmTypeSelect.value = "qris";
      App.dom.pmEnabledInput.checked = true;
      App.setDraftQrisPhoto("");
    }
    updatePmModalFields();
    App.openModal("paymentMethodModal");
  }

  async function savePaymentMethodForm(e) {
    e.preventDefault();
    const id = App.dom.pmIdInput.value.trim();
    const name = App.dom.pmNameInput.value.trim();
    const type = ["qris", "transfer", "card"].includes(App.dom.pmTypeSelect.value) ? App.dom.pmTypeSelect.value : "card";
    if (!name) { App.showToast(App.t("pm.nameReqErr"), "error"); return; }
    const accountNumber = type === "transfer" ? App.dom.pmAccountNumberInput.value.trim() : "";
    if (type === "transfer" && !accountNumber) { App.showToast(App.t("pm.acctReqErr"), "error"); return; }

    App.dom.savePaymentMethodBtn.disabled = true;
    try {
      const res = await shared.saveSettings(App.state.posMode, "payment_method_upsert", {
        id,
        name,
        type,
        bankName: type === "transfer" ? App.dom.pmBankNameInput.value.trim() : "",
        accountNumber,
        accountHolder: type === "transfer" ? App.dom.pmAccountHolderInput.value.trim() : "",
        qrisImage: type === "qris" ? (App.state.draftQrisPhoto || "") : "",
        note: App.dom.pmNoteInput.value.trim(),
        enabled: Boolean(App.dom.pmEnabledInput.checked)
      });
      if (!res.ok) {
        if (res.data && res.data.errorKey === "pm.dupNameErr") App.showToast(App.t("pm.dupNameErr", { name }), "error");
        else App.handleApiError(res);
        return;
      }
      App.state.settings = res.data.settings;
      renderPaymentMethodsSettings();
      App.renderPayMethodGrid();
      App.renderHistoryPaymentFilter();
      App.closeModal("paymentMethodModal");
      App.showToast(App.t(id ? "pm.updatedToast" : "pm.addedToast", { name }), "success");
    } finally {
      App.dom.savePaymentMethodBtn.disabled = false;
    }
  }

  function openStaffModal(staff = null) {
    App.dom.staffForm.reset();
    if (staff) {
      App.dom.staffModalTitle.textContent = App.t("staff.modalEdit");
      App.dom.staffUserIdInput.value = String(staff.id);
      App.dom.staffDisplayNameInput.value = staff.displayName || "";
      App.dom.staffUsernameInput.value = staff.username || "";
      App.dom.staffUsernameInput.disabled = true;
      App.dom.staffRoleSelect.value = staff.role === "admin" ? "admin" : "cashier";
      App.dom.staffRoleSelect.disabled = !App.isOwner() || staff.role === "owner";
      App.dom.staffPasswordLabel.textContent = App.t("staff.passwordOptional");
      App.dom.staffPasswordInput.required = false;
      App.dom.staffActiveBox.classList.remove("hidden");
      App.dom.staffActiveInput.checked = Boolean(staff.isActive);
    } else {
      App.dom.staffModalTitle.textContent = App.t("staff.modalAdd");
      App.dom.staffUserIdInput.value = "";
      App.dom.staffUsernameInput.disabled = false;
      App.dom.staffRoleSelect.value = "cashier";
      App.dom.staffRoleSelect.disabled = !App.isOwner();
      App.dom.staffPasswordLabel.textContent = App.t("reg.passwordLabel");
      App.dom.staffPasswordInput.required = true;
      App.dom.staffActiveBox.classList.add("hidden");
    }
    App.openModal("staffModal");
  }

  async function saveStaffForm(e) {
    e.preventDefault();
    const userId = parseInt(App.dom.staffUserIdInput.value, 10) || 0;
    const displayName = App.dom.staffDisplayNameInput.value.trim();
    const username = App.dom.staffUsernameInput.value.trim().toLowerCase();
    const role = App.dom.staffRoleSelect.value || "cashier";
    const password = App.dom.staffPasswordInput.value;

    if (displayName.length < 2) { App.showToast(App.t("reg.errNameShort"), "error"); return; }
    if (!userId && !/^[a-z0-9._-]{3,30}$/.test(username)) { App.showToast(App.t("reg.errUsernameFormat"), "error"); return; }
    if ((!userId || password.length > 0) && password.length < 8) { App.showToast(App.t("reg.errPwdShort"), "error"); return; }

    App.dom.saveStaffBtn.disabled = true;
    try {
      const res = userId
        ? await shared.updateStaff({
            userId,
            displayName,
            role: App.dom.staffRoleSelect.disabled ? undefined : role,
            isActive: App.dom.staffActiveInput.checked,
            password: password || undefined
          })
        : await shared.createStaff({ displayName, username, role, password });
      if (!res.ok) { App.handleApiError(res); return; }
      App.state.staffList = res.data.staff || [];
      renderStaffList();
      App.closeModal("staffModal");
      App.showToast(App.t("staff.savedToast"), "success");
    } finally {
      App.dom.saveStaffBtn.disabled = false;
    }
  }

  function showProfileSetupView() {
    App.dom.appShell.classList.add("hidden");
    const s = App.state.settings || {};
    const canEdit = App.canManageStore();

    App.dom.setupStoreName.value = s.storeName || "";
    App.dom.setupCashierName.value = s.cashierName || "";
    App.dom.setupStoreAddress.value = s.storeAddress || "";
    App.dom.setupStorePhone.value = s.storePhone || "";
    App.dom.setupReceiptFooter.value = s.receiptFooter || "";
    App.dom.setupShowCustomerOnReceipt.checked = s.showCustomerOnReceipt !== false;
    App.dom.setupShowCustomerBox.classList.toggle("hidden", App.isRetailMode());

    App.dom.cashierSetupNotice.classList.toggle("hidden", canEdit);
    App.dom.profileSetupForm.classList.toggle("hidden", !canEdit);
    App.syncBrandingUI();
    App.dom.profileSetupScreen.classList.remove("hidden");
    if (canEdit) setTimeout(() => App.dom.setupStoreName.focus(), 50);
  }

  async function saveProfileSetupForm(e) {
    e.preventDefault();
    const storeName = App.dom.setupStoreName.value.trim();
    const cashierName = App.dom.setupCashierName.value.trim();
    if (!storeName || !cashierName) { App.showToast(App.t("set.profileReqErr"), "error"); return; }

    App.dom.saveProfileSetupBtn.disabled = true;
    try {
      const res = await shared.saveSettings(App.state.posMode, "profile", {
        storeName,
        cashierName,
        storeAddress: App.dom.setupStoreAddress.value.trim(),
        storePhone: App.dom.setupStorePhone.value.trim(),
        receiptFooter: App.dom.setupReceiptFooter.value.trim(),
        showCustomerOnReceipt: App.isRetailMode() ? false : App.dom.setupShowCustomerOnReceipt.checked,
        syncGlobalStoreName: false
      });
      if (!res.ok) { App.handleApiError(res); return; }
      App.state.settings = res.data.settings;
      App.state.profileConfigured = true;
      renderSettingsForm();
      App.syncBrandingUI();
      App.renderCart();
      App.enterPosWorkspace();
      App.showToast(App.t("set.savedToast"), "success");
    } finally {
      App.dom.saveProfileSetupBtn.disabled = false;
    }
  }

  function bindSettingsEvents() {
    App.dom.profileSetupForm.addEventListener("submit", saveProfileSetupForm);
    App.dom.setupSwitchSystemBtn.addEventListener("click", App.handleSwitchSystem);

    // 3 Independent settings forms (AUD-15)
    App.dom.settingsProfileForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      const storeName = App.dom.setStoreName.value.trim();
      const cashierName = App.dom.setCashierName.value.trim();
      if (!storeName || !cashierName) { App.showToast(App.t("set.profileReqErr"), "error"); return; }
      App.dom.saveProfileSettingsBtn.disabled = true;
      try {
        const res = await shared.saveSettings(App.state.posMode, "profile", {
          storeName,
          cashierName,
          storeAddress: App.dom.setStoreAddress.value.trim(),
          storePhone: App.dom.setStorePhone.value.trim(),
          receiptFooter: App.dom.setReceiptFooter.value.trim(),
          showCustomerOnReceipt: App.isRetailMode() ? false : App.dom.setShowCustomerOnReceipt.checked,
          syncGlobalStoreName: App.dom.setSyncGlobalStoreName.checked
        });
        if (!res.ok) { App.handleApiError(res); return; }
        App.state.settings = res.data.settings;
        App.dom.setSyncGlobalStoreName.checked = false;
        App.syncBrandingUI();
        App.showToast(App.t("set.savedToast"), "success");
      } finally {
        App.dom.saveProfileSettingsBtn.disabled = false;
      }
    });

    App.dom.settingsTaxForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      App.dom.saveTaxSettingsBtn.disabled = true;
      try {
        const res = await shared.saveSettings(App.state.posMode, "tax", {
          taxRate: Math.max(0, Math.min(50, Number(App.dom.setTaxRate.value) || 0)),
          taxDefaultEnabled: App.dom.setTaxDefaultEnabled.checked
        });
        if (!res.ok) { App.handleApiError(res); return; }
        App.state.settings = res.data.settings;
        // Do NOT reset active customer's tax toggle mid-transaction (AUD-15)!
        if (App.state.cart.length === 0) {
          App.state.taxEnabled = Boolean(App.state.settings.taxDefaultEnabled);
        }
        App.syncBrandingUI();
        App.renderCart();
        App.showToast(App.t("set.savedToast"), "success");
      } finally {
        App.dom.saveTaxSettingsBtn.disabled = false;
      }
    });

    App.dom.settingsCapitalForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      App.dom.saveCapitalSettingsBtn.disabled = true;
      try {
        const res = await shared.saveSettings(App.state.posMode, "capital_default", {
          defaultDailyCapital: Math.max(0, Math.round(Number(App.dom.setDefaultDailyCapital.value) || 0))
        });
        if (!res.ok) { App.handleApiError(res); return; }
        App.state.settings = res.data.settings;
        if (res.data.seededTodayCapital) {
          const sc = res.data.seededTodayCapital;
          App.state.dailyCapitals[sc.dateKey] = sc;
        }
        App.showToast(App.t("set.savedToast"), "success");
      } finally {
        App.dom.saveCapitalSettingsBtn.disabled = false;
      }
    });

    App.dom.settingsOpenCapitalBtn.addEventListener("click", () => App.openDailyCapitalModal(App.state.todayKey || App.toLocalDateKey()));

    App.dom.addPaymentMethodBtn.addEventListener("click", () => openPaymentMethodModal(null));
    App.dom.pmTypeSelect.addEventListener("change", updatePmModalFields);
    App.dom.paymentMethodForm.addEventListener("submit", savePaymentMethodForm);
    App.dom.settingsPaymentMethodList.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-pm-action]");
      if (!btn) return;
      const row = btn.closest("[data-pm-id]");
      if (!row) return;
      const pmId = row.dataset.pmId;
      const target = App.getPaymentMethods().find((m) => m.id === pmId);
      if (!target) return;
      if (btn.dataset.pmAction === "edit") {
        openPaymentMethodModal(target);
      } else if (btn.dataset.pmAction === "delete") {
        App.askConfirm(App.t("pm.deleteTitle"), App.t("pm.deleteConfirm", { name: target.name }), async () => {
          const res = await shared.saveSettings(App.state.posMode, "payment_method_delete", { id: pmId });
          if (!res.ok) { App.handleApiError(res); return; }
          App.state.settings = res.data.settings;
          renderPaymentMethodsSettings();
          App.renderPayMethodGrid();
          App.renderHistoryPaymentFilter();
          App.showToast(App.t("pm.deletedToast", { name: target.name }), "info");
        }, App.t("common.yesDelete"));
      }
    });

    App.bindImagePicker({
      chooseBtn: App.dom.pmQrisChooseBtn,
      cameraBtn: App.dom.pmQrisCameraBtn,
      previewBox: App.dom.pmQrisPreviewBox,
      fileInput: App.dom.pmQrisPhotoInput,
      cameraInput: App.dom.pmQrisCameraInput,
      removeBtn: App.dom.pmQrisRemoveBtn,
      getDraft: () => App.state.draftQrisPhoto,
      setDraft: App.setDraftQrisPhoto,
      maxDim: 1000,
      quality: 0.90,
      loadedToastKey: "pm.qrisLoadedToast",
      removeTitleKey: "pm.qrisRemoveTitle",
      removeMsgKey: "pm.qrisRemoveConfirm",
      removedToastKey: "pm.qrisRemovedToast"
    });

    // Staff Management UI Events (AUD-06)
    App.dom.addStaffBtn.addEventListener("click", () => openStaffModal(null));
    App.dom.staffForm.addEventListener("submit", saveStaffForm);
    App.dom.settingsStaffList.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-staff-action]");
      if (!btn) return;
      const row = btn.closest("[data-staff-id]");
      if (!row) return;
      const uid = parseInt(row.dataset.staffId, 10);
      const target = App.state.staffList.find((s) => Number(s.id) === uid);
      if (!target) return;
      if (btn.dataset.staffAction === "edit") {
        openStaffModal(target);
      } else if (btn.dataset.staffAction === "delete") {
        App.askConfirm(App.t("staff.removeTitle"), App.t("staff.removeConfirm", { name: target.displayName }), async () => {
          const res = await shared.removeStaff(uid);
          if (!res.ok) { App.handleApiError(res); return; }
          App.state.staffList = res.data.staff || [];
          renderStaffList();
          App.showToast(App.t("staff.removedToast"), "info");
        }, App.t("common.yesDelete"));
      }
    });
  }

  App.isProfileConfigured = isProfileConfigured;
  App.showProfileSetupView = showProfileSetupView;
  App.renderPaymentMethodsSettings = renderPaymentMethodsSettings;
  App.renderStaffList = renderStaffList;
  App.renderSettingsForm = renderSettingsForm;
  App.bindSettingsEvents = bindSettingsEvents;
})(window);
