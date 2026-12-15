/**
 * TeknoTools — Splitify Split Bill & Receipt Text Parser (100% Client-Side, textContent-strict ES6)
 * Ported from Splitify-revision (manual entry + Paste Receipt Text with Rupiah > 9.999 fix)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-splitify-tool');
  if (!root) return;

  var isId = (root.getAttribute('data-lang') || 'id') === 'id';
  var people = isId ? ['Andi', 'Budi'] : ['Alice', 'Bob'];
  var items = [];

  var alertBox = document.getElementById('sp-alert');
  var personForm = document.getElementById('sp-person-form');
  var personInput = document.getElementById('sp-person-input');
  var peopleList = document.getElementById('sp-people-list');
  var receiptText = document.getElementById('sp-receipt-text');
  var parseBtn = document.getElementById('sp-parse-btn');
  var itemForm = document.getElementById('sp-item-form');
  var itemNameInput = document.getElementById('sp-item-name');
  var itemPriceInput = document.getElementById('sp-item-price');
  var itemQtyInput = document.getElementById('sp-item-qty');
  var itemsList = document.getElementById('sp-items-list');
  var taxInput = document.getElementById('sp-tax-pct');
  var svcInput = document.getElementById('sp-svc-pct');
  var discInput = document.getElementById('sp-disc-amt');
  var summaryList = document.getElementById('sp-summary-list');
  var grandTotalEl = document.getElementById('sp-grand-total');
  var copyBtn = document.getElementById('sp-copy-btn');

  function fmtMoney(n) {
    return 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
  }

  function showAlert(msg, isErr) {
    alertBox.textContent = msg;
    alertBox.className = isErr
      ? 'rounded-xl border border-red-500/40 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
  }

  function parseAmount(value) {
    var normalized = String(value || '').replace(/^Rp\.?\s*/i, '').trim();
    var sepMatch = normalized.match(/[.,](\d{1,2})$/);
    if (sepMatch) {
      var intPart = normalized.slice(0, -sepMatch[0].length).replace(/[.,]/g, '');
      return Number(intPart + '.' + sepMatch[1]);
    }
    return Number(normalized.replace(/[.,]/g, ''));
  }

  function parseReceiptText(text) {
    var lines = String(text || '').split(/\r?\n/);
    var parsed = [];
    var exclude = [
      'tax', 'taxable', 'subtotal', 'sub total', 'total', 'grand total',
      'discount', 'promo', 'voucher', 'gst', 'vat', 'service charge',
      'cash', 'change', 'visa', 'mastercard', 'amex', 'card', 'payment',
      'rounding', 'balance', 'due', 'tendered', 'auth', 'merchant', 'receipt',
      'table', 'guest', 'check', 'order', 'date', 'time', 'terminal', 'pajak', 'tunai', 'kembalian'
    ];
    var amountRe = /(?:Rp\.?\s*)?(?:\d{1,3}(?:[.,]\d{3})+|\d+)(?:[.,]\d{1,2})?/gi;

    lines.forEach(function (line) {
      var cleaned = line.trim();
      if (!cleaned) return;
      var lower = cleaned.toLowerCase();
      if (exclude.some(function (kw) { return lower.indexOf(kw) !== -1; })) return;

      var matches = cleaned.match(amountRe);
      if (!matches || !matches.length) return;
      var priceToken = matches[matches.length - 1];
      var price = parseAmount(priceToken);
      if (!Number.isFinite(price) || price <= 0 || price > 1000000000) return;

      var idx = cleaned.lastIndexOf(priceToken);
      var name = (cleaned.slice(0, idx) + cleaned.slice(idx + priceToken.length)).trim();
      name = name.replace(/^[\s$*#@+\-|]+/, '').replace(/[\s$*#@+\-|]+$/, '').trim();

      var qty = 1;
      var qtyPre = name.match(/^(\d+)\s*[xX*]\s*/);
      if (qtyPre) {
        qty = parseInt(qtyPre[1], 10) || 1;
        name = name.replace(/^(\d+)\s*[xX*]\s*/, '').trim();
      } else {
        var qtySuf = name.match(/\s+(\d+)$/);
        if (qtySuf) {
          var qv = parseInt(qtySuf[1], 10);
          if (qv > 0 && qv <= 15) {
            qty = qv;
            name = name.replace(/\s+(\d+)$/, '').trim();
          }
        }
      }

      name = name.replace(/\s+/g, ' ');
      if (name.length >= 2 && !/^\d+$/.test(name)) {
        parsed.push({
          id: Date.now() + Math.random(),
          name: name,
          price: price,
          qty: qty,
          sharedBy: people.slice()
        });
      }
    });
    return parsed;
  }

  function renderPeople() {
    while (peopleList.firstChild) peopleList.removeChild(peopleList.firstChild);
    people.forEach(function (p, idx) {
      var chip = document.createElement('span');
      chip.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-200';
      var lbl = document.createElement('span');
      lbl.textContent = p;
      chip.appendChild(lbl);

      if (people.length > 1) {
        var rm = document.createElement('button');
        rm.type = 'button';
        rm.className = 'text-red-500 hover:text-red-700 font-extrabold ml-1';
        rm.textContent = 'x';
        rm.addEventListener('click', function () {
          var removed = people.splice(idx, 1)[0];
          items.forEach(function (it) {
            it.sharedBy = it.sharedBy.filter(function (x) { return x !== removed; });
            if (!it.sharedBy.length && people.length) it.sharedBy = people.slice();
          });
          renderAll();
        });
        chip.appendChild(rm);
      }
      peopleList.appendChild(chip);
    });
  }

  function renderItems() {
    while (itemsList.firstChild) itemsList.removeChild(itemsList.firstChild);
    if (!items.length) {
      var empty = document.createElement('p');
      empty.className = 'text-xs text-slate-400';
      empty.textContent = isId ? 'Belum ada item. Tempel teks struk atau tambah manual.' : 'No items yet. Paste receipt text or add manually.';
      itemsList.appendChild(empty);
      return;
    }

    items.forEach(function (it, idx) {
      var card = document.createElement('div');
      card.className = 'rounded-xl border border-slate-200 dark:border-slate-800 p-3 space-y-2';

      var top = document.createElement('div');
      top.className = 'flex items-center justify-between gap-2';
      var title = document.createElement('div');
      title.className = 'text-xs sm:text-sm font-bold text-slate-900 dark:text-white';
      title.textContent = it.qty + 'x ' + it.name + ' — ' + fmtMoney(it.price * it.qty);

      var del = document.createElement('button');
      del.type = 'button';
      del.className = 'text-xs font-bold text-red-600 hover:underline';
      del.textContent = isId ? 'Hapus' : 'Remove';
      del.addEventListener('click', function () {
        items.splice(idx, 1);
        renderAll();
      });
      top.appendChild(title);
      top.appendChild(del);

      var assignRow = document.createElement('div');
      assignRow.className = 'flex flex-wrap gap-1.5';
      people.forEach(function (p) {
        var active = it.sharedBy.indexOf(p) !== -1;
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = active
          ? 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-brand-600 text-white'
          : 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-500';
        btn.textContent = p;
        btn.addEventListener('click', function () {
          var pos = it.sharedBy.indexOf(p);
          if (pos !== -1) {
            if (it.sharedBy.length > 1) it.sharedBy.splice(pos, 1);
          } else {
            it.sharedBy.push(p);
          }
          renderAll();
        });
        assignRow.appendChild(btn);
      });

      card.appendChild(top);
      card.appendChild(assignRow);
      itemsList.appendChild(card);
    });
  }

  function computeTotals() {
    var subtotals = {};
    people.forEach(function (p) { subtotals[p] = 0; });
    var totalSub = 0;

    items.forEach(function (it) {
      var lineTotal = Number(it.price) * Number(it.qty);
      totalSub += lineTotal;
      var sharers = it.sharedBy.length ? it.sharedBy : people;
      var share = lineTotal / sharers.length;
      sharers.forEach(function (p) {
        if (typeof subtotals[p] === 'number') subtotals[p] += share;
      });
    });

    var taxPct = Math.max(0, Number(taxInput.value) || 0);
    var svcPct = Math.max(0, Number(svcInput.value) || 0);
    var discAmt = Math.max(0, Number(discInput.value) || 0);

    var totals = {};
    var grand = 0;
    people.forEach(function (p) {
      var sub = subtotals[p];
      var ratio = totalSub > 0 ? (sub / totalSub) : (1 / people.length);
      var personTotal = Math.max(0, sub + sub * (taxPct / 100) + sub * (svcPct / 100) - discAmt * ratio);
      totals[p] = personTotal;
      grand += personTotal;
    });

    return { totals: totals, grand: grand };
  }

  function renderSummary() {
    while (summaryList.firstChild) summaryList.removeChild(summaryList.firstChild);
    var res = computeTotals();
    people.forEach(function (p) {
      var row = document.createElement('div');
      row.className = 'flex items-center justify-between rounded-xl bg-slate-50 dark:bg-tech-card px-3 py-2';
      var nameEl = document.createElement('span');
      nameEl.className = 'font-bold text-slate-800 dark:text-slate-200';
      nameEl.textContent = p;
      var amtEl = document.createElement('span');
      amtEl.className = 'font-mono font-extrabold text-slate-900 dark:text-white';
      amtEl.textContent = fmtMoney(res.totals[p]);
      row.appendChild(nameEl);
      row.appendChild(amtEl);
      summaryList.appendChild(row);
    });
    grandTotalEl.textContent = fmtMoney(res.grand);
  }

  function renderAll() {
    renderPeople();
    renderItems();
    renderSummary();
  }

  personForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var nm = personInput.value.trim();
    if (!nm || people.indexOf(nm) !== -1) return;
    people.push(nm);
    personInput.value = '';
    renderAll();
  });

  parseBtn.addEventListener('click', function () {
    var parsed = parseReceiptText(receiptText.value);
    if (!parsed.length) {
      showAlert(isId ? 'Tidak ada item harga yang terbaca dari teks struk.' : 'No priced items detected in receipt text.', true);
      return;
    }
    items = items.concat(parsed);
    receiptText.value = '';
    showAlert(isId ? ('Berhasil menambahkan ' + parsed.length + ' item dari struk.') : ('Parsed ' + parsed.length + ' items from receipt.'), false);
    renderAll();
  });

  itemForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var nm = itemNameInput.value.trim();
    var pr = Number(itemPriceInput.value);
    var q = Math.max(1, parseInt(itemQtyInput.value, 10) || 1);
    if (!nm || !Number.isFinite(pr) || pr <= 0) return;
    items.push({ id: Date.now() + Math.random(), name: nm, price: pr, qty: q, sharedBy: people.slice() });
    itemNameInput.value = '';
    itemPriceInput.value = '';
    itemQtyInput.value = '1';
    renderAll();
  });

  [taxInput, svcInput, discInput].forEach(function (inp) {
    inp.addEventListener('input', renderSummary);
  });

  copyBtn.addEventListener('click', function () {
    var res = computeTotals();
    var lines = people.map(function (p) { return p + ': ' + fmtMoney(res.totals[p]); });
    lines.push('Total: ' + fmtMoney(res.grand));
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(lines.join('\n')).then(function () {
        showAlert(isId ? 'Ringkasan disalin ke clipboard.' : 'Summary copied to clipboard.', false);
      });
    }
  });

  renderAll();
})();
