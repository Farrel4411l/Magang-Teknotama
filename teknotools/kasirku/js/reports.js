/* ==========================================================================
   KasirKu POS v2.0 — Server-Aggregated Accounting Reports & Daily Cash Drawer
   Fixes AUD-12 (Net Sales, COGS, Extra Fees, Tax separation & cross-day refunds).
   ========================================================================== */

(function (global) {
  "use strict";

  const App = (global.KasirKuApp = global.KasirKuApp || {});
  const shared = global.KasirKuShared;

  let lastReportData = null;

  function formatCompactChartVal(val) {
    const isEn = App.state.lang === "en";
    if (val >= 1000000) return `${(val / 1000000).toFixed(1)}${isEn ? "M" : "jt"}`;
    if (val >= 1000) return `${Math.round(val / 1000)}${isEn ? "K" : "rb"}`;
    return String(Math.round(val));
  }

  function renderReportsFromData(data) {
    if (!data) return;
    lastReportData = data;
    const k = data.kpis || {};
    const cd = data.cashDrawer || {};
    const period = data.period || "7days";

    App.dom.kpiRevenue.textContent = App.formatRp(k.netSales || 0);
    App.dom.kpiRevenueSub.textContent = App.t("rep.kpi.revenueSub", { n: Number(k.completedCount) || 0 });
    App.dom.kpiProfit.textContent = App.formatRp(k.grossProfit || 0);
    App.dom.kpiMargin.textContent = App.t("rep.kpi.margin", { pct: Number(k.marginPct || 0).toFixed(1) });
    App.dom.kpiGrossCollected.textContent = App.formatRp(k.grossCollected || 0);
    App.dom.kpiAvgBasket.textContent = App.t("rep.kpi.avgBasketSub", { avg: App.formatRp(k.avgBasketNet || 0) });
    App.dom.kpiItemsSold.textContent = (Number(k.itemsSold) || 0).toLocaleString(App.getLocale());
    App.dom.kpiVoidCount.textContent = App.t("rep.kpi.voidCount", { n: Number(k.voidCount) || 0 });

    App.dom.repAccGrossSales.textContent = App.formatRp(k.grossSales || 0);
    App.dom.repAccDiscount.textContent = App.formatRp(k.discountTotal || 0);
    App.dom.repAccCogs.textContent = App.formatRp(k.cogsTotal || 0);
    App.dom.repAccExtraFees.textContent = App.formatRp(k.extraFeesTotal || 0);
    App.dom.repAccTax.textContent = App.formatRp(k.taxTotal || 0);

    // Cash Drawer summary
    App.dom.repTodayCapital.textContent = App.formatRp(cd.todayCapital || 0);
    App.dom.repTodayCapitalNote.textContent = cd.todayCapitalNote
      ? cd.todayCapitalNote
      : (cd.todayCapitalSet ? App.t("rep.cash.noteAuto") : App.t("rep.cash.noteNotSet"));
    App.dom.repTodayCashSales.textContent = App.formatRp(cd.todayCashSales || 0);
    App.dom.repTodayAdjSub.textContent = (Number(cd.todayAdjustments) || 0) !== 0
      ? App.t("rep.cash.adjSub", { adj: App.formatRp(cd.todayAdjustments) })
      : App.t("rep.cash.cashInSub");
    App.dom.repTodayDrawerTotal.textContent = App.formatRp(cd.todayRemaining || 0);

    const periodLabels = {
      today: App.t("rep.cash.periodToday"),
      "7days": App.t("rep.cash.period7days"),
      "30days": App.t("rep.cash.period30days"),
      all: App.t("rep.cash.periodAll")
    };
    App.dom.repPeriodCapitalLabel.textContent = periodLabels[period] || App.t("rep.cash.periodDefault");
    App.dom.repPeriodCapitalTotal.textContent = App.formatRp(cd.periodCapitalTotal || 0);
    App.dom.repPeriodCashVsNonCash.textContent = App.t("rep.cash.cashVsNonCash", {
      cash: App.formatRp(cd.periodCashCollected || 0),
      nonCash: App.formatRp(cd.periodNonCashCollected || 0)
    });

    // Daily Recap Table
    const recap = Array.isArray(cd.dailyRecap) ? cd.dailyRecap : [];
    if (recap.length === 0) {
      App.dom.dailyCapitalTableBody.innerHTML = `<tr><td colspan="8" class="text-center muted" style="padding:24px;">${App.escapeHtml(App.t("rep.dailyEmpty"))}</td></tr>`;
    } else {
      App.dom.dailyCapitalTableBody.innerHTML = recap.map((row) => `
        <tr data-cap-date="${App.escapeHtml(row.dateKey)}" data-cap-cash="${Number(row.cashSales) || 0}">
          <td data-label="${App.escapeHtml(App.t("cap.col.date"))}">
            <div><strong>${App.escapeHtml(App.formatDateKeyLabel(row.dateKey))}</strong>${row.isToday ? ` <span class="badge-soft pill">${App.escapeHtml(App.t("period.today"))}</span>` : ""}</div>
          </td>
          <td class="text-right mono" data-label="${App.escapeHtml(App.t("cap.col.capital"))}">${App.formatRp(row.capital)}</td>
          <td class="text-right mono" data-label="${App.escapeHtml(App.t("cap.col.cashSales"))}">${App.formatRp(row.cashSales)}</td>
          <td class="text-right mono muted" data-label="${App.escapeHtml(App.t("cap.col.adj"))}">${App.formatRp(row.adjustments)}</td>
          <td class="text-right mono muted" data-label="${App.escapeHtml(App.t("cap.col.nonCash"))}">${App.formatRp(row.nonCashSales)}</td>
          <td class="text-right mono" data-label="${App.escapeHtml(App.t("cap.col.remaining"))}"><strong>${App.formatRp(row.remaining)}</strong></td>
          <td class="muted" data-label="${App.escapeHtml(App.t("cap.col.note"))}">${App.escapeHtml(row.note || "-")}</td>
          <td class="text-right td-actions"><button type="button" class="btn-table" data-cap-action="edit">${App.escapeHtml(App.t("common.edit"))}</button></td>
        </tr>`).join("");
    }

    // Chart
    const chartTitles = { today: "chart.today", "7days": "chart.7days", "30days": "chart.30days", all: "chart.all" };
    App.dom.salesChartTitle.textContent = App.t(chartTitles[period] || "chart.7days");
    const buckets = Array.isArray(data.chartBuckets) ? data.chartBuckets : [];
    App.dom.salesChartContainer.style.gridTemplateColumns = `repeat(${Math.max(1, buckets.length)}, minmax(0, 1fr))`;
    const maxVal = Math.max(1, ...buckets.map((b) => Number(b.total) || 0));
    App.dom.salesChartContainer.innerHTML = buckets.map((b) => {
      const val = Number(b.total) || 0;
      const pct = val > 0 ? Math.max(6, Math.round((val / maxVal) * 100)) : 2;
      const fullLabel = period === "today" ? App.t("chart.hourPrefix", { slot: b.label }) : b.label;
      return `
        <div class="bar-col" title="${App.escapeHtml(fullLabel)}: ${App.escapeHtml(App.formatRp(val))}">
          <span class="bar-val mono">${App.escapeHtml(val > 0 ? formatCompactChartVal(val) : "0")}</span>
          <div class="bar-track"><div class="bar-fill" style="height:${pct}%"></div></div>
          <span class="bar-label">${App.escapeHtml(b.label)}</span>
        </div>`;
    }).join("");

    // Top products (reconciled Net Sales & Gross Profit!)
    const topProducts = Array.isArray(data.topProducts) ? data.topProducts : [];
    if (topProducts.length === 0) {
      App.dom.topProductsTableBody.innerHTML = `<tr><td colspan="7" class="text-center muted" style="padding:24px;">${App.escapeHtml(App.t("rep.topEmpty"))}</td></tr>`;
    } else {
      App.dom.topProductsTableBody.innerHTML = topProducts.map((p, i) => `
        <tr>
          <td data-label="${App.escapeHtml(App.t("rep.col.no"))}"><span class="rank-num">${i + 1}</span></td>
          <td class="td-prod-main"><strong>${App.escapeHtml(p.name)}</strong></td>
          <td class="text-center mono" data-label="${App.escapeHtml(App.t("rep.col.sold"))}">${Number(p.qty) || 0}</td>
          <td class="text-right mono" data-label="${App.escapeHtml(App.t("rep.col.sellPrice"))}">${App.formatRp(p.unitPrice)}</td>
          <td class="text-right mono muted" data-label="${App.escapeHtml(App.t("rep.col.totalCost"))}">${App.formatRp(p.costTotal)}</td>
          <td class="text-right mono" data-label="${App.escapeHtml(App.t("rep.col.netRevenue"))}"><strong>${App.formatRp(p.netRevenue)}</strong></td>
          <td class="text-right mono" data-label="${App.escapeHtml(App.t("rep.col.profit"))}">${App.formatRp(p.grossProfit)}</td>
        </tr>`).join("");
    }

    // Sold today
    const soldToday = Array.isArray(data.soldToday) ? data.soldToday : [];
    const todayQty = soldToday.reduce((s, p) => s + (Number(p.qty) || 0), 0);
    const todayRev = soldToday.reduce((s, p) => s + (Number(p.netRevenue) || 0), 0);
    App.dom.soldTodaySummary.textContent = todayQty > 0
      ? `${App.t("rep.soldTodayBadge", { n: todayQty })} \u2022 ${App.formatRp(todayRev)}`
      : App.t("rep.soldTodayBadge", { n: 0 });
    if (soldToday.length === 0) {
      App.dom.soldTodayTableBody.innerHTML = `<tr><td colspan="6" class="text-center muted" style="padding:24px;">${App.escapeHtml(App.t("rep.soldTodayEmpty"))}</td></tr>`;
    } else {
      App.dom.soldTodayTableBody.innerHTML = soldToday.map((p) => `
        <tr>
          <td class="td-prod-main"><strong>${App.escapeHtml(p.name)}</strong></td>
          <td class="text-center mono" data-label="${App.escapeHtml(App.t("rep.col.qtySold"))}">${Number(p.qty) || 0}</td>
          <td class="text-right mono" data-label="${App.escapeHtml(App.t("rep.col.sellPrice"))}">${App.formatRp(p.unitPrice)}</td>
          <td class="text-right mono muted" data-label="${App.escapeHtml(App.t("rep.col.totalCost"))}">${App.formatRp(p.costTotal)}</td>
          <td class="text-right mono" data-label="${App.escapeHtml(App.t("rep.col.netRevenue"))}"><strong>${App.formatRp(p.netRevenue)}</strong></td>
          <td class="text-right mono" data-label="${App.escapeHtml(App.t("rep.col.profit"))}">${App.formatRp(p.grossProfit)}</td>
        </tr>`).join("");
    }

    // Payment Breakdown
    const breakdown = Array.isArray(data.paymentBreakdown) ? data.paymentBreakdown : [];
    const totalCollected = Number(k.grossCollected) || 0;
    if (breakdown.length === 0) {
      App.dom.paymentBreakdownList.innerHTML = `<p class="muted" style="margin:6px 0;grid-column:1 / -1;">${App.escapeHtml(App.t("rep.payEmpty"))}</p>`;
    } else {
      App.dom.paymentBreakdownList.innerHTML = breakdown.map((m) => {
        const pct = totalCollected > 0 ? Math.round(((Number(m.total) || 0) / totalCollected) * 100) : 0;
        return `
          <div class="breakdown-item">
            <div class="breakdown-head">
              <span><strong>${App.escapeHtml(App.translateMethod(m.method))}</strong> (${Number(m.count) || 0}x)</span>
              <span class="mono">${App.formatRp(m.total)} (${pct}%)</span>
            </div>
            <div class="progress-track"><div class="progress-fill" style="width:${pct}%"></div></div>
          </div>`;
      }).join("");
    }
  }

  async function loadAndRenderReports() {
    if (!App.canManageStore()) return;
    const period = App.dom.reportPeriodSelect.value;
    const res = await shared.getReportsSummary(App.state.posMode, period);
    if (!res.ok) { App.handleApiError(res); return; }
    renderReportsFromData(res.data);
  }

  function getCashPreviewForDate(dateKey) {
    if (lastReportData && lastReportData.cashDrawer && Array.isArray(lastReportData.cashDrawer.dailyRecap)) {
      const match = lastReportData.cashDrawer.dailyRecap.find((r) => r.dateKey === dateKey);
      if (match) return Number(match.cashSales) || 0;
    }
    return 0;
  }

  function updateCapitalModalPreview() {
    const dk = App.dom.capitalDateInput.value || App.state.todayKey || App.toLocalDateKey();
    const modalAmt = Math.max(0, Math.round(Number(App.dom.capitalAmountInput.value) || 0));
    const cashSales = getCashPreviewForDate(dk);
    App.dom.capPrevModal.textContent = App.formatRp(modalAmt);
    App.dom.capPrevCashSales.textContent = `+${App.formatRp(cashSales)}`;
    App.dom.capPrevDrawerTotal.textContent = App.formatRp(modalAmt + cashSales);
  }

  function loadCapitalDateIntoModal(dateKey) {
    const entry = App.state.dailyCapitals[dateKey];
    App.dom.capitalAmountInput.value = String(entry ? Math.max(0, Number(entry.amount) || 0) : 0);
    App.dom.capitalNoteInput.value = entry && entry.note ? entry.note : "";
    updateCapitalModalPreview();
  }

  function openDailyCapitalModal(dateKey) {
    const dk = dateKey || App.state.todayKey || App.toLocalDateKey();
    App.dom.capitalDateInput.value = dk;
    loadCapitalDateIntoModal(dk);
    App.openModal("dailyCapitalModal");
  }

  async function saveDailyCapitalForm(e) {
    e.preventDefault();
    const dateKey = App.dom.capitalDateInput.value || App.state.todayKey || App.toLocalDateKey();
    const amount = Math.max(0, Math.round(Number(App.dom.capitalAmountInput.value) || 0));
    const note = App.dom.capitalNoteInput.value.trim();

    const res = await shared.saveDailyCapital({ mode: App.state.posMode, dateKey, amount, note });
    if (!res.ok) { App.handleApiError(res); return; }
    App.state.dailyCapitals[res.data.dateKey] = res.data.entry;
    App.closeModal("dailyCapitalModal");
    if (App.state.currentView === "reports") await loadAndRenderReports();
    App.showToast(App.t("cap.savedToast", { date: App.formatDateKeyLabel(dateKey), amount: App.formatRp(amount) }), "success");
  }

  function bindReportEvents() {
    App.dom.reportPeriodSelect.addEventListener("change", loadAndRenderReports);
    App.dom.reportSetCapitalBtn.addEventListener("click", () => openDailyCapitalModal(App.state.todayKey || App.toLocalDateKey()));
    App.dom.dailyCapitalTableBody.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-cap-action='edit']");
      if (!btn) return;
      const row = btn.closest("tr");
      if (row) openDailyCapitalModal(row.dataset.capDate);
    });
    App.dom.capitalDateInput.addEventListener("change", () => loadCapitalDateIntoModal(App.dom.capitalDateInput.value));
    App.dom.capitalAmountInput.addEventListener("input", updateCapitalModalPreview);
    App.dom.quickCapitalButtons.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-cap]");
      if (!btn) return;
      App.dom.capitalAmountInput.value = btn.dataset.cap;
      updateCapitalModalPreview();
    });
    App.dom.dailyCapitalForm.addEventListener("submit", saveDailyCapitalForm);
  }

  App.renderReportsView = loadAndRenderReports;
  App.rerenderLastReport = () => { if (lastReportData) renderReportsFromData(lastReportData); };
  App.openDailyCapitalModal = openDailyCapitalModal;
  App.bindReportEvents = bindReportEvents;
})(window);
