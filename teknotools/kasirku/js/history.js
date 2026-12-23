/* ==========================================================================
   KasirKu POS v2.0 — Server-Paginated Transaction History, Void & Safe CSV
   Fixes AUD-03 (Number(it.qty) safe accumulation), AUD-09 (CSV Formula Injection),
   AUD-14 (server pagination), and AUD-20 (local date CSV filename).
   ========================================================================== */

(function (global) {
  "use strict";

  const App = (global.KasirKuApp = global.KasirKuApp || {});
  const shared = global.KasirKuShared;

  function csvSafeCell(value) {
    let str = String(value ?? "");
    // Neutralize Excel/Calc/Sheets formula injection (CWE-1236)
    if (/^[\s]*[=+\-@|\t\r]/.test(str)) {
      str = "'" + str;
    }
    return `"${str.replace(/"/g, '""')}"`;
  }

  function renderHistoryPaymentFilter() {
    if (!App.dom.histPaymentFilter) return;
    const prevVal = App.dom.histPaymentFilter.value || "all";
    const seen = new Set();
    const names = [];
    const push = (n) => {
      const c = String(n || "").trim();
      if (!c || seen.has(c)) return;
      seen.add(c);
      names.push(c);
    };
    App.getPaymentMethods().forEach((m) => push(m.name));
    App.state.usedPaymentMethods.forEach((n) => push(n));

    App.dom.histPaymentFilter.innerHTML = [
      `<option value="all">${App.escapeHtml(App.t("method.all"))}</option>`,
      ...names.map((n) => `<option value="${App.escapeHtml(n)}">${App.escapeHtml(App.translateMethod(n))}</option>`)
    ].join("");
    App.dom.histPaymentFilter.value = prevVal === "all" || seen.has(prevVal) ? prevVal : "all";
  }

  function renderHistoryTable() {
    const retail = App.isRetailMode();
    const canManage = App.canManageStore();
    const list = App.state.historyItems || [];
    const sum = App.state.historySummary || {};

    App.dom.histSummaryBar.innerHTML = `
      <div class="mini-stat"><span>${App.escapeHtml(App.t("hist.summaryCompleted"))}</span><strong class="mono">${Number(sum.completedCount) || 0}</strong></div>
      <div class="mini-stat"><span>${App.escapeHtml(App.t("hist.summaryRevenue"))}</span><strong class="mono" style="color:var(--primary-text)">${App.formatRp(sum.netSalesTotal || 0)}</strong></div>
      <div class="mini-stat"><span>${App.escapeHtml(App.t("hist.summaryVoid"))}</span><strong class="mono">${Number(sum.voidCount) || 0}</strong></div>
    `;

    if (list.length === 0) {
      App.dom.historyTableBody.innerHTML = `
        <tr><td colspan="${retail ? 7 : 8}" class="text-center muted" style="padding: 36px;">
          ${App.escapeHtml(App.t("hist.emptyFilter"))}
        </td></tr>`;
      App.renderPaginationBar(App.dom.historyPagination, { total: 0 }, App.t("hist.entity"));
      return;
    }

    App.dom.historyTableBody.innerHTML = list.map((tx) => {
      // Strictly cast qty to Number to prevent string concatenation XSS (AUD-03)
      const itemQty = (Array.isArray(tx.items) ? tx.items : []).reduce((s, it) => s + (Number(it.qty) || 0), 0);
      const isVoid = tx.status === "void";
      return `
        <tr data-tx-id="${App.escapeHtml(tx.id)}">
          <td class="mono" data-label="${App.escapeHtml(App.t("hist.col.invoice"))}"><strong>${App.escapeHtml(tx.id)}</strong></td>
          <td data-label="${App.escapeHtml(App.t("hist.col.time"))}">
            <div>${App.escapeHtml(App.formatDateTime(tx.createdAt))}</div>
            ${retail ? `<small class="muted">${App.escapeHtml(App.t("hist.cashierPrefix"))} ${App.escapeHtml(tx.cashier || "-")}</small>` : ""}
          </td>
          ${retail ? "" : `
            <td data-label="${App.escapeHtml(App.t("hist.col.customer"))}">
              <div>
                <div>${App.escapeHtml(App.formatCustomerDisplay(tx.customer))}</div>
                <small class="muted">${App.escapeHtml(App.t("hist.cashierPrefix"))} ${App.escapeHtml(tx.cashier || "-")}</small>
              </div>
            </td>`}
          <td class="text-center mono" data-label="${App.escapeHtml(App.t("hist.col.items"))}">${itemQty}</td>
          <td data-label="${App.escapeHtml(App.t("hist.col.payment"))}">
            <span class="method-chip">${App.escapeHtml(App.translateMethod(tx.paymentMethod))}</span>
            ${tx.paymentVerified ? `<span class="verified-chip">${App.escapeHtml(App.t("hist.verifiedChip"))}</span>` : ""}
          </td>
          <td class="text-right mono" data-label="${App.escapeHtml(App.t("hist.col.total"))}"><strong>${App.formatRp(tx.total)}</strong></td>
          <td class="text-center" data-label="${App.escapeHtml(App.t("hist.col.status"))}">
            <span class="status-badge ${isVoid ? "void" : "completed"}">${App.escapeHtml(isVoid ? App.t("hist.statusVoid") : App.t("hist.statusDone"))}</span>
          </td>
          <td class="text-right td-actions">
            <div class="table-actions">
              <button type="button" class="btn-table" data-tx-action="receipt">${App.escapeHtml(App.t("hist.receiptBtn"))}</button>
              ${(!isVoid && canManage) ? `<button type="button" class="btn-table danger" data-tx-action="void">${App.escapeHtml(App.t("hist.voidBtn"))}</button>` : ""}
            </div>
          </td>
        </tr>`;
    }).join("");

    App.renderPaginationBar(App.dom.historyPagination, App.state.historyPagination, App.t("hist.entity"));
  }

  let fetchSeq = 0;
  async function loadAndRenderHistory() {
    const mySeq = ++fetchSeq;
    const res = await shared.listTransactions({
      mode: App.state.posMode,
      period: App.dom.histPeriodFilter.value,
      paymentMethod: App.dom.histPaymentFilter.value,
      search: App.dom.histSearchInput.value.trim(),
      page: App.state.histPage,
      pageSize: App.TABLE_PAGE_SIZE
    });
    if (mySeq !== fetchSeq) return;
    if (!res.ok) { App.handleApiError(res); return; }
    App.state.historyItems = Array.isArray(res.data.items) ? res.data.items : [];
    App.state.historyPagination = res.data.pagination || { page: 1, total: 0, totalPages: 1, startNum: 0, endNum: 0 };
    App.state.historySummary = res.data.summary || { completedCount: 0, voidCount: 0, netSalesTotal: 0, grossCollectedTotal: 0 };
    App.state.usedPaymentMethods = Array.isArray(res.data.usedPaymentMethods) ? res.data.usedPaymentMethods : [];
    renderHistoryPaymentFilter();
    renderHistoryTable();
  }

  function openVoidModal(tx) {
    if (!tx || tx.status === "void") return;
    App.dom.voidTxIdInput.value = tx.id;
    App.dom.voidTxSummaryText.textContent = App.t("hist.voidConfirm", { id: tx.id, total: App.formatRp(tx.total) });
    App.dom.voidTxReasonInput.value = "";

    const txDateKey = App.toLocalDateKey(tx.createdAt);
    const todayKey = App.state.todayKey || App.toLocalDateKey();
    const isCash = String(tx.paymentMethod || "").toLowerCase() === "tunai";
    App.dom.voidCrossDayBox.classList.toggle("hidden", !(isCash && txDateKey !== todayKey));
    App.dom.voidRefundTodayCheck.checked = true;
    App.openModal("voidTxModal");
  }

  async function submitVoidForm(e) {
    e.preventDefault();
    const txId = App.dom.voidTxIdInput.value.trim();
    if (!txId) return;
    App.dom.voidTxSubmitBtn.disabled = true;
    try {
      const res = await shared.voidTransaction({
        mode: App.state.posMode,
        transactionId: txId,
        reason: App.dom.voidTxReasonInput.value.trim(),
        refundFromTodayDrawer: App.dom.voidRefundTodayCheck.checked
      });
      if (!res.ok) { App.handleApiError(res); return; }

      if (Array.isArray(res.data.updatedStocks)) {
        res.data.updatedStocks.forEach((u) => {
          const p = App.getProductById(u.productId);
          if (p) p.stock = Number(u.stock) || 0;
        });
      }
      App.closeModal("voidTxModal");
      App.syncBrandingUI();
      App.renderPOSCatalog();
      await loadAndRenderHistory();
      App.showToast(App.t("hist.voidToast", { id: txId }), "warning");
    } finally {
      App.dom.voidTxSubmitBtn.disabled = false;
    }
  }

  async function exportHistoryCsv() {
    const res = await shared.listTransactions({
      mode: App.state.posMode,
      period: App.dom.histPeriodFilter.value,
      paymentMethod: App.dom.histPaymentFilter.value,
      search: App.dom.histSearchInput.value.trim(),
      export: "1"
    });
    if (!res.ok) { App.handleApiError(res); return; }
    const list = Array.isArray(res.data.items) ? res.data.items : [];
    if (list.length === 0) { App.showToast(App.t("hist.csvEmptyWarn"), "warning"); return; }

    const retail = App.isRetailMode();
    const headers = [
      App.t("csv.invoice"), App.t("csv.date"), App.t("csv.cashier"),
      ...(retail ? [] : [App.t("csv.customer")]),
      App.t("csv.itemCount"), App.t("csv.subtotal"), App.t("csv.discount"),
      App.t("csv.netSales"), App.t("csv.extraFees"), App.t("csv.feeDetail"),
      App.t("csv.tax"), App.t("csv.total"), App.t("csv.method"),
      App.t("csv.paid"), App.t("csv.change"), App.t("csv.ref"), App.t("csv.status")
    ];

    const rows = list.map((tx) => [
      tx.id,
      App.formatDateTime(tx.createdAt),
      tx.cashier,
      ...(retail ? [] : [App.formatCustomerDisplay(tx.customer)]),
      (Array.isArray(tx.items) ? tx.items : []).reduce((s, it) => s + (Number(it.qty) || 0), 0),
      Number(tx.subtotal) || 0,
      Number(tx.discountAmount) || 0,
      Number(tx.netSales) || 0,
      Number(tx.extraFeesTotal) || 0,
      (Array.isArray(tx.extraFees) ? tx.extraFees : []).map((f) => `${f.name}: ${Number(f.amount) || 0}`).join("; "),
      Number(tx.taxAmount) || 0,
      Number(tx.total) || 0,
      App.translateMethod(tx.paymentMethod),
      Number(tx.amountPaid) || 0,
      Number(tx.change) || 0,
      tx.reference || "",
      tx.status === "void" ? App.t("hist.statusVoid") : App.t("hist.statusDone")
    ]);

    const csvContent = "\uFEFF" + [
      headers.map(csvSafeCell).join(","),
      ...rows.map((r) => r.map(csvSafeCell).join(","))
    ].join("\n");

    const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    // Use local timezone date instead of UTC toISOString (AUD-20)
    a.download = `riwayat-kasirku-${App.toLocalDateKey()}.csv`;
    a.click();
    URL.revokeObjectURL(url);
    App.showToast(App.t("hist.csvDownloadedToast"), "success");
  }

  function bindHistoryEvents() {
    let searchTimer = null;
    App.dom.histSearchInput.addEventListener("input", () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => { App.state.histPage = 1; loadAndRenderHistory(); }, 180);
    });
    App.dom.histPeriodFilter.addEventListener("change", () => { App.state.histPage = 1; loadAndRenderHistory(); });
    App.dom.histPaymentFilter.addEventListener("change", () => { App.state.histPage = 1; loadAndRenderHistory(); });
    App.dom.historyPagination.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-page]");
      if (!btn || btn.disabled) return;
      App.state.histPage = Number(btn.dataset.page) || 1;
      loadAndRenderHistory();
    });
    App.dom.exportCsvBtn.addEventListener("click", exportHistoryCsv);

    App.dom.historyTableBody.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-tx-action]");
      if (!btn) return;
      const row = btn.closest("tr");
      if (!row) return;
      const tx = App.state.historyItems.find((x) => x.id === row.dataset.txId);
      if (!tx) return;
      if (btn.dataset.txAction === "receipt") App.showReceiptModal(tx);
      else if (btn.dataset.txAction === "void") openVoidModal(tx);
    });

    App.dom.voidTxForm.addEventListener("submit", submitVoidForm);
  }

  App.renderHistoryPaymentFilter = renderHistoryPaymentFilter;
  App.renderHistoryView = loadAndRenderHistory;
  App.renderHistoryTable = renderHistoryTable;
  App.bindHistoryEvents = bindHistoryEvents;
})(window);
