/**
 * TeknoTools — Splitify v2 Bill Splitter (100% Client-Side localStorage, textContent-strict ES6)
 *
 * Adapted faithfully from splitify/index.html:
 * - Itemized Split (Detailed) & Quick Split (Equal)
 * - 4 currencies (IDR, USD, SGD, MYR) with matching locale formatting
 * - Tax (%), Tip/Service (flat or %), Discount (flat or %), proportional distribution
 * - Colored avatar chips, unassigned items auto-split equally, Reset, Copy Text Summary
 * - Zero MySQL/shared bill_id collisions, zero external CDN, zero innerHTML XSS
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-splitify-tool');
  if (!root) return;

  var STORAGE_KEY = 'tkt_splitify_v2_state';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';

  var COLORS = ['#f97316', '#8b5cf6', '#0ea5e9', '#10b981', '#ec4899', '#eab308'];
  var CURRENCY_MAP = {
    IDR: { symbol: 'Rp', locale: 'id-ID' },
    USD: { symbol: '$',  locale: 'en-US' },
    SGD: { symbol: 'S$', locale: 'en-SG' },
    MYR: { symbol: 'RM', locale: 'ms-MY' }
  };

  function defaultState() {
    return {
      mode: 'itemized',
      nextPersonId: 1,
      nextItemId: 1,
      bill: {
        tax_percent: 0,
        service_amount: 0,
        service_type: 'flat',
        discount_amount: 0,
        discount_type: 'flat',
        currency: 'IDR',
        quick_total: 0
      },
      people: [],
      items: []
    };
  }

  function loadState() {
    try {
      var raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) return defaultState();
      var parsed = JSON.parse(raw);
      if (!parsed || typeof parsed !== 'object' || !parsed.bill || !Array.isArray(parsed.people) || !Array.isArray(parsed.items)) {
        return defaultState();
      }
      var def = defaultState();
      return {
        mode: parsed.mode === 'quick' ? 'quick' : 'itemized',
        nextPersonId: Number(parsed.nextPersonId) > 0 ? Number(parsed.nextPersonId) : (parsed.people.length + 1),
        nextItemId: Number(parsed.nextItemId) > 0 ? Number(parsed.nextItemId) : (parsed.items.length + 1),
        bill: {
          tax_percent: Number(parsed.bill.tax_percent) || 0,
          service_amount: Number(parsed.bill.service_amount) || 0,
          service_type: parsed.bill.service_type === 'percent' ? 'percent' : 'flat',
          discount_amount: Number(parsed.bill.discount_amount) || 0,
          discount_type: parsed.bill.discount_type === 'percent' ? 'percent' : 'flat',
          currency: CURRENCY_MAP[parsed.bill.currency] ? parsed.bill.currency : 'IDR',
          quick_total: Number(parsed.bill.quick_total) || 0
        },
        people: parsed.people.map(function (p) {
          return {
            id: Number(p.id),
            name: String(p.name || '').slice(0, 32),
            color: /^#[0-9a-fA-F]{6}$/.test(String(p.color || '')) ? String(p.color) : COLORS[0]
          };
        }).filter(function (p) { return p.name !== ''; }),
        items: parsed.items.map(function (it) {
          return {
            id: Number(it.id),
            name: String(it.name || '').slice(0, 60),
            price: Math.max(0, Number(it.price) || 0),
            qty: Math.max(1, parseInt(it.qty, 10) || 1),
            assigned_ids: Array.isArray(it.assigned_ids) ? it.assigned_ids.map(Number) : []
          };
        }).filter(function (it) { return it.name !== ''; })
      };
    } catch (e) {
      return defaultState();
    }
  }

  var state = loadState();

  function saveState() {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch (e) {}
  }

  function formatMoney(n) {
    var code = state.bill.currency || 'IDR';
    var cur = CURRENCY_MAP[code] || CURRENCY_MAP.IDR;
    var val = Math.round(Number(n) || 0);
    return cur.symbol + ' ' + val.toLocaleString(cur.locale);
  }

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function notify(msg) {
    if (window.TktToast && typeof window.TktToast === 'function') {
      window.TktToast(msg);
    } else if (window.TktApp && typeof window.TktApp.toast === 'function') {
      window.TktApp.toast(msg);
    }
  }

  // DOM refs
  var resetBtn = document.getElementById('sp-reset-btn');
  var tabItemized = document.getElementById('sp-tab-itemized');
  var tabQuick = document.getElementById('sp-tab-quick');
  var itemizedSection = document.getElementById('sp-itemized-section');
  var quickSection = document.getElementById('sp-quick-section');
  var quickPrefix = document.getElementById('sp-quick-prefix');
  var quickTotalInput = document.getElementById('sp-quick-total');

  var personForm = document.getElementById('sp-person-form');
  var personInput = document.getElementById('sp-person-input');
  var peopleList = document.getElementById('sp-people-list');

  var itemForm = document.getElementById('sp-item-form');
  var itemNameInput = document.getElementById('sp-item-name');
  var itemPriceInput = document.getElementById('sp-item-price');
  var itemQtyInput = document.getElementById('sp-item-qty');
  var itemsList = document.getElementById('sp-items-list');

  var taxInput = document.getElementById('sp-tax-pct');
  var svcInput = document.getElementById('sp-svc-amt');
  var svcType = document.getElementById('sp-svc-type');
  var svcPrefix = document.getElementById('sp-svc-prefix');
  var discInput = document.getElementById('sp-disc-amt');
  var discType = document.getElementById('sp-disc-type');
  var discPrefix = document.getElementById('sp-disc-prefix');
  var currencySelect = document.getElementById('sp-currency');

  var grandTotalEl = document.getElementById('sp-grand-total');
  var subtotalEl = document.getElementById('sp-subtotal');
  var feesEl = document.getElementById('sp-fees');
  var breakdownList = document.getElementById('sp-breakdown-list');
  var copyBtn = document.getElementById('sp-copy-btn');
  var copyLabel = document.getElementById('sp-copy-label');

  var ACTIVE_TAB_CLS = 'min-h-[42px] rounded-xl px-2.5 py-2 text-xs sm:text-sm font-bold transition-all bg-white dark:bg-tech-card text-slate-950 dark:text-white shadow-sm';
  var IDLE_TAB_CLS = 'min-h-[42px] rounded-xl px-2.5 py-2 text-xs sm:text-sm font-bold transition-all text-slate-600 dark:text-slate-300 hover:text-slate-950 dark:hover:text-white';

  function updateUnitPrefixes() {
    var code = currencySelect.value || 'IDR';
    var sym = (CURRENCY_MAP[code] || CURRENCY_MAP.IDR).symbol;

    quickPrefix.textContent = sym;
    svcType.options[0].textContent = sym;
    svcPrefix.textContent = svcType.value === 'percent' ? '%' : sym;

    discType.options[0].textContent = sym;
    discPrefix.textContent = discType.value === 'percent' ? '%' : sym;
  }

  function applyModeUI() {
    var isItemized = state.mode === 'itemized';
    tabItemized.className = isItemized ? ACTIVE_TAB_CLS : IDLE_TAB_CLS;
    tabQuick.className = isItemized ? IDLE_TAB_CLS : ACTIVE_TAB_CLS;
    tabItemized.setAttribute('aria-selected', isItemized ? 'true' : 'false');
    tabQuick.setAttribute('aria-selected', isItemized ? 'false' : 'true');
    itemizedSection.classList.toggle('hidden', !isItemized);
    quickSection.classList.toggle('hidden', isItemized);
  }

  function hydrateInputs() {
    taxInput.value = String(state.bill.tax_percent || 0);
    svcInput.value = String(state.bill.service_amount || 0);
    svcType.value = state.bill.service_type || 'flat';
    discInput.value = String(state.bill.discount_amount || 0);
    discType.value = state.bill.discount_type || 'flat';
    currencySelect.value = state.bill.currency || 'IDR';
    quickTotalInput.value = state.bill.quick_total > 0 ? String(state.bill.quick_total) : '';
    updateUnitPrefixes();
    applyModeUI();
  }

  function calculateSplit() {
    var people = state.people;
    var subtotals = {};
    people.forEach(function (p) { subtotals[p.id] = 0; });

    var totalSubtotal = 0;

    if (state.mode === 'quick') {
      totalSubtotal = Math.max(0, Number(state.bill.quick_total) || 0);
      if (people.length > 0) {
        var eqShare = totalSubtotal / people.length;
        people.forEach(function (p) { subtotals[p.id] = eqShare; });
      }
    } else {
      state.items.forEach(function (item) {
        var itemTotal = (Number(item.price) || 0) * (Number(item.qty) || 1);
        totalSubtotal += itemTotal;
        var validAssigned = item.assigned_ids.filter(function (id) {
          return people.some(function (p) { return p.id === id; });
        });
        var targetIds = validAssigned.length > 0 ? validAssigned : people.map(function (p) { return p.id; });
        if (targetIds.length > 0) {
          var share = itemTotal / targetIds.length;
          targetIds.forEach(function (id) { subtotals[id] += share; });
        }
      });
    }

    var taxVal = totalSubtotal * ((Math.max(0, Number(state.bill.tax_percent) || 0)) / 100);
    var svcRaw = Math.max(0, Number(state.bill.service_amount) || 0);
    var svcVal = state.bill.service_type === 'percent' ? totalSubtotal * (svcRaw / 100) : svcRaw;
    var discRaw = Math.max(0, Number(state.bill.discount_amount) || 0);
    var discVal = state.bill.discount_type === 'percent' ? totalSubtotal * (discRaw / 100) : discRaw;

    var fees = taxVal + svcVal - discVal;

    var finals = {};
    people.forEach(function (p) {
      var feeShare = totalSubtotal > 0
        ? (subtotals[p.id] / totalSubtotal) * fees
        : (people.length > 0 ? fees / people.length : 0);
      finals[p.id] = Math.max(0, subtotals[p.id] + feeShare);
    });

    return {
      totalSubtotal: totalSubtotal,
      fees: fees,
      grandTotal: Math.max(0, totalSubtotal + fees),
      subtotals: subtotals,
      finals: finals
    };
  }

  function render() {
    var people = state.people;
    var items = state.items;
    var calc = calculateSplit();

    // 1. People chips
    while (peopleList.firstChild) peopleList.removeChild(peopleList.firstChild);
    if (!people.length) {
      peopleList.appendChild(el('span', 'text-xs text-slate-500 dark:text-slate-400', isId ? 'Belum ada peserta. Tambahkan nama di atas.' : 'No participants yet. Add names above.'));
    } else {
      people.forEach(function (p) {
        var chip = el('span', 'inline-flex items-center gap-2 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-tech-card px-2.5 py-1 text-xs font-bold text-slate-800 dark:text-slate-100');
        var av = el('span', 'w-6 h-6 rounded-full text-white text-[11px] font-extrabold inline-flex items-center justify-center flex-shrink-0', p.name.charAt(0).toUpperCase());
        av.style.backgroundColor = p.color;
        chip.appendChild(av);
        chip.appendChild(el('span', '', p.name));

        var rmBtn = el('button', 'ml-0.5 text-slate-400 hover:text-red-600 dark:hover:text-red-400 font-extrabold text-sm leading-none px-1', '×');
        rmBtn.type = 'button';
        rmBtn.setAttribute('aria-label', (isId ? 'Hapus ' : 'Remove ') + p.name);
        rmBtn.addEventListener('click', function () {
          state.people = state.people.filter(function (x) { return x.id !== p.id; });
          state.items.forEach(function (it) {
            it.assigned_ids = it.assigned_ids.filter(function (aid) { return aid !== p.id; });
          });
          saveState();
          render();
        });
        chip.appendChild(rmBtn);
        peopleList.appendChild(chip);
      });
    }

    // 2. Items list
    while (itemsList.firstChild) itemsList.removeChild(itemsList.firstChild);
    if (!items.length) {
      itemsList.appendChild(el('div', 'rounded-xl border border-dashed border-slate-300 dark:border-slate-700 px-4 py-5 text-center text-xs text-slate-500 dark:text-slate-400', isId ? 'Belum ada item ditambahkan.' : 'No items added yet.'));
    } else {
      items.forEach(function (item) {
        var card = el('div', 'rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-card/70 p-3.5 space-y-2.5');
        var topRow = el('div', 'flex items-start justify-between gap-2');
        var info = el('div', 'min-w-0');
        info.appendChild(el('div', 'text-sm font-bold text-slate-900 dark:text-white break-words', item.name));

        var metaLine = el('div', 'text-xs text-slate-500 dark:text-slate-400 font-mono mt-0.5');
        metaLine.appendChild(document.createTextNode(item.qty + ' x ' + formatMoney(item.price) + ' = '));
        metaLine.appendChild(el('strong', 'text-slate-800 dark:text-slate-200', formatMoney(item.qty * item.price)));
        info.appendChild(metaLine);

        var delBtn = el('button', 'min-w-[32px] min-h-[32px] rounded-lg border border-red-200 dark:border-red-900/70 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 font-extrabold text-sm flex items-center justify-center flex-shrink-0', '×');
        delBtn.type = 'button';
        delBtn.setAttribute('aria-label', (isId ? 'Hapus item ' : 'Delete item ') + item.name);
        delBtn.addEventListener('click', function () {
          state.items = state.items.filter(function (x) { return x.id !== item.id; });
          saveState();
          render();
        });

        topRow.appendChild(info);
        topRow.appendChild(delBtn);
        card.appendChild(topRow);

        var assignRow = el('div', 'flex flex-wrap items-center gap-1.5');
        assignRow.appendChild(el('span', 'text-[11px] font-semibold text-slate-500 dark:text-slate-400 mr-0.5', isId ? 'Bagi ke:' : 'Assign:'));

        var validCount = 0;
        people.forEach(function (p) {
          var active = item.assigned_ids.indexOf(p.id) !== -1;
          if (active) validCount++;
          var badge = el('button', active
            ? 'px-2.5 py-0.5 rounded-full text-[11px] font-bold text-white transition-transform active:scale-95'
            : 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white dark:bg-tech-dark text-slate-700 dark:text-slate-300 border border-slate-300 dark:border-slate-700 hover:border-slate-400 transition-transform active:scale-95', p.name);
          badge.type = 'button';
          badge.setAttribute('aria-pressed', active ? 'true' : 'false');
          if (active) badge.style.backgroundColor = p.color;
          badge.addEventListener('click', function () {
            var idx = item.assigned_ids.indexOf(p.id);
            if (idx !== -1) item.assigned_ids.splice(idx, 1);
            else item.assigned_ids.push(p.id);
            saveState();
            render();
          });
          assignRow.appendChild(badge);
        });

        if (validCount === 0) {
          assignRow.appendChild(el('span', 'text-[11px] italic text-slate-500 dark:text-slate-400 ml-1', isId ? '(Dibagi Rata)' : '(Split Equally)'));
        }
        card.appendChild(assignRow);
        itemsList.appendChild(card);
      });
    }

    // 3. Totals
    grandTotalEl.textContent = formatMoney(calc.grandTotal);
    subtotalEl.textContent = formatMoney(calc.totalSubtotal);
    feesEl.textContent = (calc.fees >= 0 ? '+' : '-') + formatMoney(Math.abs(calc.fees));

    // 4. Individual Split Breakdown
    while (breakdownList.firstChild) breakdownList.removeChild(breakdownList.firstChild);
    if (!people.length) {
      breakdownList.appendChild(el('div', 'rounded-xl border border-dashed border-slate-300 dark:border-slate-700 px-4 py-5 text-center text-xs text-slate-500 dark:text-slate-400', isId ? 'Tambahkan peserta untuk melihat rincian pembagian.' : 'Add people to see the split breakdown.'));
    } else {
      people.forEach(function (p) {
        var row = el('div', 'flex items-center justify-between gap-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-card/70 p-3.5');
        var left = el('div', 'flex items-center gap-3 min-w-0');
        var av = el('span', 'w-9 h-9 rounded-full text-white text-sm font-extrabold inline-flex items-center justify-center flex-shrink-0', p.name.charAt(0).toUpperCase());
        av.style.backgroundColor = p.color;
        var textWrap = el('div', 'min-w-0');
        textWrap.appendChild(el('div', 'text-sm font-bold text-slate-900 dark:text-white truncate', p.name));
        textWrap.appendChild(el('div', 'text-[11px] text-slate-500 dark:text-slate-400 font-mono', (isId ? 'Porsi: ' : 'Share: ') + formatMoney(calc.subtotals[p.id])));
        left.appendChild(av);
        left.appendChild(textWrap);

        var right = el('div', 'text-right flex-shrink-0');
        right.appendChild(el('div', 'text-base sm:text-lg font-extrabold font-mono text-emerald-600 dark:text-emerald-400', formatMoney(calc.finals[p.id])));
        right.appendChild(el('div', 'text-[11px] text-slate-500 dark:text-slate-400 font-mono', 'Subtotal: ' + formatMoney(calc.subtotals[p.id])));

        row.appendChild(left);
        row.appendChild(right);
        breakdownList.appendChild(row);
      });
    }
  }

  function syncFeesFromInputs() {
    state.bill.tax_percent = Math.max(0, Number(taxInput.value) || 0);
    state.bill.service_amount = Math.max(0, Number(svcInput.value) || 0);
    state.bill.service_type = svcType.value === 'percent' ? 'percent' : 'flat';
    state.bill.discount_amount = Math.max(0, Number(discInput.value) || 0);
    state.bill.discount_type = discType.value === 'percent' ? 'percent' : 'flat';
    state.bill.currency = CURRENCY_MAP[currencySelect.value] ? currencySelect.value : 'IDR';
    state.bill.quick_total = Math.max(0, Number(quickTotalInput.value) || 0);
    updateUnitPrefixes();
    saveState();
    render();
  }

  // Event Listeners
  tabItemized.addEventListener('click', function () {
    state.mode = 'itemized';
    applyModeUI();
    saveState();
    render();
  });

  tabQuick.addEventListener('click', function () {
    state.mode = 'quick';
    applyModeUI();
    saveState();
    render();
  });

  personForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var name = personInput.value.trim().slice(0, 32);
    if (!name) return;
    var id = state.nextPersonId++;
    var color = COLORS[(id - 1) % COLORS.length];
    state.people.push({ id: id, name: name, color: color });
    personInput.value = '';
    saveState();
    render();
    if (window.dataLayer) window.dataLayer.push({ event: 'teknotools_tool_calculate', tool_id: 'split-bill-calculator', action: 'add_person' });
  });

  itemForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var name = itemNameInput.value.trim().slice(0, 60);
    var price = Number(itemPriceInput.value);
    var qty = Math.max(1, parseInt(itemQtyInput.value, 10) || 1);
    if (!name || !Number.isFinite(price) || price < 0) return;
    var id = state.nextItemId++;
    state.items.push({ id: id, name: name, price: price, qty: qty, assigned_ids: [] });
    itemNameInput.value = '';
    itemPriceInput.value = '';
    itemQtyInput.value = '1';
    saveState();
    render();
    if (window.dataLayer) window.dataLayer.push({ event: 'teknotools_tool_calculate', tool_id: 'split-bill-calculator', action: 'add_item' });
  });

  [taxInput, svcInput, discInput, quickTotalInput].forEach(function (inp) {
    inp.addEventListener('input', syncFeesFromInputs);
    inp.addEventListener('change', syncFeesFromInputs);
  });

  [svcType, discType, currencySelect].forEach(function (sel) {
    sel.addEventListener('change', syncFeesFromInputs);
  });

  resetBtn.addEventListener('click', function () {
    var msg = isId ? 'Reset semua data tagihan Splitify?' : 'Reset all Splitify bill data?';
    if (!window.confirm(msg)) return;
    state = defaultState();
    saveState();
    hydrateInputs();
    render();
  });

  function fallbackCopy(text, onDone) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', 'readonly');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); } catch (e) {}
    document.body.removeChild(ta);
    onDone();
  }

  copyBtn.addEventListener('click', function () {
    var calc = calculateSplit();
    var lines = [
      'Splitify Bill Summary',
      'Grand Total: ' + formatMoney(calc.grandTotal) + ' (Subtotal: ' + formatMoney(calc.totalSubtotal) + ', Tax/Service/Discount: ' + (calc.fees >= 0 ? '+' : '-') + formatMoney(Math.abs(calc.fees)) + ')',
      ''
    ];
    state.people.forEach(function (p) {
      lines.push('- ' + p.name + ': ' + formatMoney(calc.finals[p.id]));
    });
    var summaryText = lines.join('\n');

    var origText = copyLabel.textContent;
    function done() {
      copyLabel.textContent = isId ? 'Ringkasan Disalin!' : 'Copied!';
      notify(isId ? 'Ringkasan disalin ke clipboard!' : 'Summary copied to clipboard!');
      setTimeout(function () { copyLabel.textContent = origText; }, 1600);
      if (window.dataLayer) window.dataLayer.push({ event: 'teknotools_tool_export', tool_id: 'split-bill-calculator', format: 'text' });
    }

    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
      navigator.clipboard.writeText(summaryText).then(done).catch(function () { fallbackCopy(summaryText, done); });
    } else {
      fallbackCopy(summaryText, done);
    }
  });

  hydrateInputs();
  render();
})();
