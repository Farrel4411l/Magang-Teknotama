/* ==========================================================================
   KasirKu POS v2.0 — Safe Thermal / A4 Receipt Renderer (AUD-03)
   All numeric interpolations cast via Number(), all text via escapeHtml().
   ========================================================================== */

(function (global) {
  "use strict";

  const App = (global.KasirKuApp = global.KasirKuApp || {});

  function buildReceiptHtml(tx) {
    const s = App.state.settings || {};
    const retail = App.isRetailMode();
    const esc = App.escapeHtml;
    const fmt = App.formatRp;
    const t = App.t;

    const itemsHtml = (Array.isArray(tx.items) ? tx.items : [])
      .map((it) => {
        const qty = Number(it.qty) || 0;
        const price = Number(it.price) || 0;
        return `
          <div class="rcpt-item">
            <div class="rcpt-item-name">${esc(it.name)}</div>
            <div class="rcpt-row">
              <span>${qty} &times; ${fmt(price)}</span>
              <span>${fmt(price * qty)}</span>
            </div>
          </div>`;
      })
      .join("");

    const extraFeesHtml = (Array.isArray(tx.extraFees) ? tx.extraFees : [])
      .filter((f) => (Number(f.amount) || 0) > 0)
      .map((f) => {
        const val = Number(f.value) || 0;
        const label = f.type === "percent" ? `${esc(f.name)} (${val}%)` : esc(f.name);
        return `
          <div class="rcpt-row">
            <span>${label}</span>
            <span>${fmt(Number(f.amount) || 0)}</span>
          </div>`;
      })
      .join("");

    const taxRate = Number(tx.taxRate) || 0;
    const taxAmount = Number(tx.taxAmount) || 0;
    const discountAmount = Number(tx.discountAmount) || 0;
    const isCash = String(tx.paymentMethod || "").toLowerCase() === "tunai";

    return `
      <div class="rcpt-center">
        <div class="rcpt-store">${esc(s.storeName || "")}</div>
        ${s.storeAddress ? `<div>${esc(s.storeAddress)}</div>` : ""}
        ${s.storePhone ? `<div>${esc(t("rcpt.tel"))} ${esc(s.storePhone)}</div>` : ""}
      </div>
      <hr class="rcpt-divider" />
      <div class="rcpt-row"><span>${esc(t("rcpt.no"))}</span><span>${esc(tx.id)}</span></div>
      <div class="rcpt-row"><span>${esc(t("rcpt.date"))}</span><span>${esc(App.formatDateTime(tx.createdAt))}</span></div>
      <div class="rcpt-row"><span>${esc(t("rcpt.cashier"))}</span><span>${esc(tx.cashier)}</span></div>
      ${
        !retail && s.showCustomerOnReceipt !== false
          ? `<div class="rcpt-row"><span>${esc(t("rcpt.customer"))}</span><span>${esc(App.formatCustomerDisplay(tx.customer))}</span></div>`
          : ""
      }
      ${tx.status === "void" ? `<div class="rcpt-void-stamp">${esc(t("rcpt.voidStamp"))}</div>` : ""}
      <hr class="rcpt-divider" />
      ${itemsHtml}
      <hr class="rcpt-divider" />
      <div class="rcpt-row"><span>${esc(t("rcpt.subtotal"))}</span><span>${fmt(Number(tx.subtotal) || 0)}</span></div>
      ${
        discountAmount > 0
          ? `<div class="rcpt-row"><span>${esc(t("rcpt.discount"))}</span><span>-${fmt(discountAmount)}</span></div>`
          : ""
      }
      ${extraFeesHtml}
      ${
        taxAmount > 0
          ? `<div class="rcpt-row"><span>${esc(t("cart.taxSummaryName", { rate: taxRate }))}</span><span>${fmt(taxAmount)}</span></div>`
          : ""
      }
      <div class="rcpt-row rcpt-total-row" style="margin-top: 4px;">
        <span>${esc(t("rcpt.total"))}</span>
        <span>${fmt(Number(tx.total) || 0)}</span>
      </div>
      <hr class="rcpt-divider" />
      <div class="rcpt-row"><span>${esc(t("rcpt.paid"))} (${esc(App.translateMethod(tx.paymentMethod))})</span><span>${fmt(Number(tx.amountPaid) || 0)}</span></div>
      ${
        isCash
          ? `<div class="rcpt-row"><span>${esc(t("rcpt.change"))}</span><span>${fmt(Number(tx.change) || 0)}</span></div>`
          : ""
      }
      ${
        tx.reference
          ? `<div class="rcpt-row"><span>${esc(t("rcpt.ref"))}</span><span>${esc(tx.reference)}</span></div>`
          : ""
      }
      ${
        tx.paymentVerified
          ? `<div class="rcpt-row"><span>${esc(t("rcpt.verified"))}</span><span>OK</span></div>`
          : ""
      }
      <hr class="rcpt-divider" />
      <div class="rcpt-center" style="margin-top: 6px;">
        ${esc(s.receiptFooter || t("rcpt.defaultFooter"))}
      </div>
    `;
  }

  App.showReceiptModal = function showReceiptModal(tx) {
    App.state.lastReceiptTx = tx;
    const html = buildReceiptHtml(tx);
    App.dom.receiptPaper.innerHTML = html;
    App.dom.printArea.innerHTML = `<div class="receipt-paper">${html}</div>`;
    App.openModal("receiptModal");
  };
})(window);
