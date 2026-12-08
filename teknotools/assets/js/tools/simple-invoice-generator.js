/**
 * Tool #7 Logic: Simple Invoice Generator (100% Generic Client-Side A4 PDF via jsPDF)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-invoice-tool');
  if (!root) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var DRAFT_KEY = 'tkt_invoice_draft_v1';

  var invNumber = document.getElementById('inv-number');
  var invDate = document.getElementById('inv-date');
  var invDue = document.getElementById('inv-due');
  var invCurrency = document.getElementById('inv-currency');
  var fromName = document.getElementById('inv-from-name');
  var fromAddr = document.getElementById('inv-from-addr');
  var toName = document.getElementById('inv-to-name');
  var toAddr = document.getElementById('inv-to-addr');
  var discountInput = document.getElementById('inv-discount');
  var taxInput = document.getElementById('inv-tax');
  var notesInput = document.getElementById('inv-notes');
  var logoInput = document.getElementById('inv-logo-input');
  var logoClearBtn = document.getElementById('inv-logo-clear');
  var itemsContainer = document.getElementById('inv-items-container');
  var addRowBtn = document.getElementById('inv-add-row');
  var dlPdfBtn = document.getElementById('inv-download-pdf');
  var resetBtn = document.getElementById('inv-reset-btn');

  var prevLogo = document.getElementById('inv-prev-logo');
  var prevFromName = document.getElementById('inv-prev-from-name');
  var prevFromAddr = document.getElementById('inv-prev-from-addr');
  var prevNumber = document.getElementById('inv-prev-number');
  var prevDates = document.getElementById('inv-prev-dates');
  var prevToName = document.getElementById('inv-prev-to-name');
  var prevToAddr = document.getElementById('inv-prev-to-addr');
  var prevItems = document.getElementById('inv-prev-items');
  var prevSub = document.getElementById('inv-prev-subtotal');
  var prevDiscRow = document.getElementById('inv-prev-disc-row');
  var prevDiscLabel = document.getElementById('inv-prev-disc-label');
  var prevDiscVal = document.getElementById('inv-prev-disc-val');
  var prevTaxRow = document.getElementById('inv-prev-tax-row');
  var prevTaxLabel = document.getElementById('inv-prev-tax-label');
  var prevTaxVal = document.getElementById('inv-prev-tax-val');
  var prevTotal = document.getElementById('inv-prev-total');
  var prevNotes = document.getElementById('inv-prev-notes');

  var defaultItems = isId
    ? [
        { desc: 'Jasa Desain & Pengembangan Website', qty: 1, price: 2500000 },
        { desc: 'Pemeliharaan Bulanan (1 Bulan)', qty: 2, price: 350000 }
      ]
    : [
        { desc: 'Web Design & Consulting Package', qty: 1, price: 650 },
        { desc: 'Monthly Support Retainer', qty: 2, price: 150 }
      ];

  var items = JSON.parse(JSON.stringify(defaultItems));
  var logoDataUrl = '';

  function formatMoney(amount) {
    var cur = invCurrency.value || 'IDR';
    var locale = cur === 'IDR' ? 'id-ID' : 'en-US';
    try {
      return new Intl.NumberFormat(locale, {
        style: 'currency',
        currency: cur,
        maximumFractionDigits: cur === 'IDR' ? 0 : 2
      }).format(Number(amount) || 0);
    } catch (e) {
      return cur + ' ' + (Number(amount) || 0).toFixed(2);
    }
  }

  function computeTotals() {
    var subtotal = 0;
    items.forEach(function (it) {
      subtotal += (Number(it.qty) || 0) * (Number(it.price) || 0);
    });
    var discPct = Math.max(0, Math.min(100, Number(discountInput.value) || 0));
    var taxPct = Math.max(0, Math.min(100, Number(taxInput.value) || 0));
    var discAmt = subtotal * (discPct / 100);
    var afterDisc = Math.max(0, subtotal - discAmt);
    var taxAmt = afterDisc * (taxPct / 100);
    var grandTotal = afterDisc + taxAmt;
    return { subtotal: subtotal, discPct: discPct, discAmt: discAmt, taxPct: taxPct, taxAmt: taxAmt, grandTotal: grandTotal };
  }

  function saveDraft() {
    try {
      window.localStorage.setItem(DRAFT_KEY, JSON.stringify({
        number: invNumber.value,
        date: invDate.value,
        due: invDue.value,
        currency: invCurrency.value,
        fromName: fromName.value,
        fromAddr: fromAddr.value,
        toName: toName.value,
        toAddr: toAddr.value,
        discount: discountInput.value,
        tax: taxInput.value,
        notes: notesInput.value,
        items: items
      }));
    } catch (e) {}
  }

  function loadDraft() {
    try {
      var raw = window.localStorage.getItem(DRAFT_KEY);
      if (!raw) return;
      var d = JSON.parse(raw);
      if (d && Array.isArray(d.items) && d.items.length > 0) {
        if (d.number !== undefined) invNumber.value = d.number;
        if (d.date !== undefined) invDate.value = d.date;
        if (d.due !== undefined) invDue.value = d.due;
        if (d.currency !== undefined) invCurrency.value = d.currency;
        if (d.fromName !== undefined) fromName.value = d.fromName;
        if (d.fromAddr !== undefined) fromAddr.value = d.fromAddr;
        if (d.toName !== undefined) toName.value = d.toName;
        if (d.toAddr !== undefined) toAddr.value = d.toAddr;
        if (d.discount !== undefined) discountInput.value = d.discount;
        if (d.tax !== undefined) taxInput.value = d.tax;
        if (d.notes !== undefined) notesInput.value = d.notes;
        items = d.items;
      }
    } catch (e) {}
  }

  function renderPreview() {
    prevFromName.textContent = fromName.value || '-';
    prevFromAddr.textContent = fromAddr.value || '';
    prevNumber.textContent = invNumber.value || '-';
    prevDates.textContent = (invDate.value || '') + (invDue.value ? ' -> ' + invDue.value : '');
    prevToName.textContent = toName.value || '-';
    prevToAddr.textContent = toAddr.value || '';
    prevNotes.textContent = notesInput.value || '';

    if (logoDataUrl) {
      prevLogo.src = logoDataUrl;
      prevLogo.classList.remove('hidden');
      logoClearBtn.classList.remove('hidden');
    } else {
      prevLogo.classList.add('hidden');
      logoClearBtn.classList.add('hidden');
    }

    prevItems.textContent = '';
    items.forEach(function (it) {
      var tr = document.createElement('tr');
      var td1 = document.createElement('td');
      td1.className = 'py-2 pr-2 text-slate-800';
      td1.textContent = it.desc || '-';
      var td2 = document.createElement('td');
      td2.className = 'py-2 text-right font-mono text-slate-600';
      td2.textContent = String(it.qty || 0);
      var td3 = document.createElement('td');
      td3.className = 'py-2 text-right font-mono font-bold text-slate-900';
      td3.textContent = formatMoney((Number(it.qty) || 0) * (Number(it.price) || 0));
      tr.appendChild(td1);
      tr.appendChild(td2);
      tr.appendChild(td3);
      prevItems.appendChild(tr);
    });

    var totals = computeTotals();
    prevSub.textContent = formatMoney(totals.subtotal);

    if (totals.discPct > 0) {
      prevDiscRow.classList.remove('hidden');
      prevDiscLabel.textContent = (isId ? 'Diskon' : 'Discount') + ' (' + totals.discPct + '%)';
      prevDiscVal.textContent = '-' + formatMoney(totals.discAmt);
    } else {
      prevDiscRow.classList.add('hidden');
    }

    if (totals.taxPct > 0) {
      prevTaxRow.classList.remove('hidden');
      prevTaxLabel.textContent = (isId ? 'Pajak' : 'Tax') + ' (' + totals.taxPct + '%)';
      prevTaxVal.textContent = formatMoney(totals.taxAmt);
    } else {
      prevTaxRow.classList.add('hidden');
    }

    prevTotal.textContent = formatMoney(totals.grandTotal);
  }

  function renderItemInputs() {
    itemsContainer.textContent = '';
    items.forEach(function (item, idx) {
      var row = document.createElement('div');
      row.className = 'grid grid-cols-12 gap-2 items-center';

      var inpDesc = document.createElement('input');
      inpDesc.type = 'text';
      inpDesc.className = 'tkt-input col-span-12 sm:col-span-5 text-xs';
      inpDesc.placeholder = isId ? 'Deskripsi' : 'Description';
      inpDesc.value = item.desc;
      inpDesc.addEventListener('input', function () {
        items[idx].desc = inpDesc.value;
        saveDraft();
        renderPreview();
      });

      var inpQty = document.createElement('input');
      inpQty.type = 'number';
      inpQty.min = '0';
      inpQty.step = '1';
      inpQty.className = 'tkt-input col-span-4 sm:col-span-2 text-xs font-mono';
      inpQty.value = String(item.qty);
      inpQty.addEventListener('input', function () {
        items[idx].qty = parseFloat(inpQty.value) || 0;
        saveDraft();
        renderPreview();
      });

      var inpPrice = document.createElement('input');
      inpPrice.type = 'number';
      inpPrice.min = '0';
      inpPrice.step = 'any';
      inpPrice.className = 'tkt-input col-span-6 sm:col-span-4 text-xs font-mono';
      inpPrice.value = String(item.price);
      inpPrice.addEventListener('input', function () {
        items[idx].price = parseFloat(inpPrice.value) || 0;
        saveDraft();
        renderPreview();
      });

      var rmBtn = document.createElement('button');
      rmBtn.type = 'button';
      rmBtn.className = 'col-span-2 sm:col-span-1 h-10 rounded-xl border border-red-200 text-red-600 font-bold text-sm disabled:opacity-40';
      rmBtn.textContent = '×';
      rmBtn.disabled = items.length <= 1;
      rmBtn.addEventListener('click', function () {
        items.splice(idx, 1);
        saveDraft();
        renderItemInputs();
        renderPreview();
      });

      row.appendChild(inpDesc);
      row.appendChild(inpQty);
      row.appendChild(inpPrice);
      row.appendChild(rmBtn);
      itemsContainer.appendChild(row);
    });
  }

  addRowBtn.addEventListener('click', function () {
    items.push({ desc: isId ? 'Item Baru' : 'New Line Item', qty: 1, price: 0 });
    saveDraft();
    renderItemInputs();
    renderPreview();
  });

  [invNumber, invDate, invDue, invCurrency, fromName, fromAddr, toName, toAddr, discountInput, taxInput, notesInput].forEach(function (el) {
    el.addEventListener('input', function () { saveDraft(); renderPreview(); });
    el.addEventListener('change', function () { saveDraft(); renderPreview(); });
  });

  logoInput.addEventListener('change', function () {
    var f = logoInput.files && logoInput.files[0];
    if (!f) return;
    var reader = new FileReader();
    reader.onload = function () {
      logoDataUrl = String(reader.result || '');
      renderPreview();
    };
    reader.readAsDataURL(f);
  });

  logoClearBtn.addEventListener('click', function () {
    logoDataUrl = '';
    logoInput.value = '';
    renderPreview();
  });

  resetBtn.addEventListener('click', function () {
    try { window.localStorage.removeItem(DRAFT_KEY); } catch (e) {}
    items = JSON.parse(JSON.stringify(defaultItems));
    discountInput.value = '0';
    taxInput.value = '11';
    renderItemInputs();
    renderPreview();
  });

  dlPdfBtn.addEventListener('click', function () {
    if (!window.jspdf || !window.jspdf.jsPDF) {
      window.TktUI.toast('PDF generator is still loading, please retry.', true);
      return;
    }

    var doc = new window.jspdf.jsPDF({ unit: 'pt', format: 'a4' });
    var totals = computeTotals();
    var left = 44;
    var right = 551;
    var y = 52;

    if (logoDataUrl) {
      try {
        var fmt = logoDataUrl.indexOf('image/png') >= 0 ? 'PNG' : 'JPEG';
        doc.addImage(logoDataUrl, fmt, left, y - 10, 68, 34);
        y += 38;
      } catch (e) {}
    }

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(16);
    doc.setTextColor(15, 23, 42);
    doc.text(fromName.value || 'Business Name', left, y);

    doc.setFontSize(22);
    doc.setTextColor(220, 38, 38);
    doc.text('INVOICE', right, 56, { align: 'right' });

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(10);
    doc.setTextColor(71, 85, 105);
    var fromLines = doc.splitTextToSize(fromAddr.value || '', 260);
    doc.text(fromLines, left, y + 16);

    doc.setFont('helvetica', 'bold');
    doc.setTextColor(15, 23, 42);
    doc.text(invNumber.value || 'INV-001', right, 76, { align: 'right' });
    doc.setFont('helvetica', 'normal');
    doc.setTextColor(71, 85, 105);
    doc.text((isId ? 'Tanggal: ' : 'Date: ') + (invDate.value || ''), right, 92, { align: 'right' });
    if (invDue.value) {
      doc.text((isId ? 'Jatuh Tempo: ' : 'Due: ') + invDue.value, right, 106, { align: 'right' });
    }

    y = Math.max(y + 16 + fromLines.length * 13, 130) + 14;
    doc.setDrawColor(226, 232, 240);
    doc.line(left, y, right, y);
    y += 22;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9);
    doc.setTextColor(100, 116, 139);
    doc.text(isId ? 'DITAGIHKAN KEPADA' : 'BILL TO', left, y);
    y += 14;
    doc.setFontSize(12);
    doc.setTextColor(15, 23, 42);
    doc.text(toName.value || 'Client Name', left, y);
    y += 14;
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(10);
    doc.setTextColor(71, 85, 105);
    var toLines = doc.splitTextToSize(toAddr.value || '', 320);
    doc.text(toLines, left, y);
    y += toLines.length * 13 + 20;

    // Table Header
    doc.setFillColor(248, 250, 252);
    doc.rect(left, y, right - left, 24, 'F');
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9.5);
    doc.setTextColor(51, 65, 85);
    doc.text(isId ? 'Deskripsi' : 'Description', left + 8, y + 16);
    doc.text('Qty', 370, y + 16, { align: 'right' });
    doc.text(isId ? 'Harga' : 'Rate', 455, y + 16, { align: 'right' });
    doc.text('Total', right - 8, y + 16, { align: 'right' });
    y += 34;

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(10);
    items.forEach(function (it) {
      if (y > 720) {
        doc.addPage();
        y = 54;
      }
      var descLines = doc.splitTextToSize(it.desc || '-', 245);
      var rowTotal = (Number(it.qty) || 0) * (Number(it.price) || 0);
      doc.setTextColor(15, 23, 42);
      doc.text(descLines, left + 8, y);
      doc.text(String(it.qty || 0), 370, y, { align: 'right' });
      doc.text(formatMoney(it.price || 0), 455, y, { align: 'right' });
      doc.text(formatMoney(rowTotal), right - 8, y, { align: 'right' });
      y += Math.max(20, descLines.length * 13 + 8);
      doc.setDrawColor(241, 245, 249);
      doc.line(left, y - 6, right, y - 6);
    });

    y += 14;
    doc.setFontSize(10);
    doc.setTextColor(71, 85, 105);
    doc.text('Subtotal', 430, y, { align: 'right' });
    doc.text(formatMoney(totals.subtotal), right - 8, y, { align: 'right' });
    y += 16;

    if (totals.discPct > 0) {
      doc.text((isId ? 'Diskon (' : 'Discount (') + totals.discPct + '%)', 430, y, { align: 'right' });
      doc.text('-' + formatMoney(totals.discAmt), right - 8, y, { align: 'right' });
      y += 16;
    }
    if (totals.taxPct > 0) {
      doc.text((isId ? 'Pajak (' : 'Tax (') + totals.taxPct + '%)', 430, y, { align: 'right' });
      doc.text(formatMoney(totals.taxAmt), right - 8, y, { align: 'right' });
      y += 16;
    }

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(13);
    doc.setTextColor(220, 38, 38);
    doc.text('TOTAL', 430, y + 6, { align: 'right' });
    doc.text(formatMoney(totals.grandTotal), right - 8, y + 6, { align: 'right' });

    if (notesInput.value.trim()) {
      y += 42;
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(9);
      doc.setTextColor(100, 116, 139);
      doc.text(isId ? 'CATATAN PEMBAYARAN' : 'PAYMENT NOTES', left, y);
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(9.5);
      doc.setTextColor(71, 85, 105);
      doc.text(doc.splitTextToSize(notesInput.value.trim(), right - left), left, y + 14);
    }

    var safeInv = (invNumber.value || 'invoice').replace(/[^a-zA-Z0-9_-]/g, '-');
    doc.save(safeInv + '.pdf');
    if (window.TktAnalytics) {
      window.TktAnalytics.track('tool_calculate', { currency: invCurrency.value, items: items.length });
      window.TktAnalytics.track('tool_export', { format: 'pdf', currency: invCurrency.value });
    }
  });

  loadDraft();
  renderItemInputs();
  renderPreview();
})();
