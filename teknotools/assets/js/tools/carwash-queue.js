/**
 * TeknoTools — AutoClean Car Wash Queue Simulator (3 Slots, textContent-strict ES6)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-cw2-queue-tool');
  if (!root) return;

  var API_URL = '/teknotools/api/carwash-queue.php';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';
  var actionToken = '';

  var alertBox = document.getElementById('cw2-alert');
  var form = document.getElementById('cw2-form');
  var nameInput = document.getElementById('cw2-customer-name');
  var plateInput = document.getElementById('cw2-plate-number');
  var pkgInput = document.getElementById('cw2-package');
  var submitBtn = document.getElementById('cw2-submit-btn');
  var resetBtn = document.getElementById('cw2-reset-btn');
  var tbody = document.getElementById('cw2-tbody');

  function showAlert(msg, isErr) {
    alertBox.textContent = msg;
    alertBox.className = isErr
      ? 'rounded-xl border border-red-500/40 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
  }

  function postAction(action, payload) {
    return fetch(API_URL + '?action=' + encodeURIComponent(action), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-TKT-Token': actionToken },
      body: JSON.stringify(Object.assign({ action: action }, payload || {}))
    }).then(function (r) { return r.json(); });
  }

  function render(items) {
    while (tbody.firstChild) tbody.removeChild(tbody.firstChild);
    if (!items || !items.length) {
      var trEmpty = document.createElement('tr');
      var tdEmpty = document.createElement('td');
      tdEmpty.colSpan = 5;
      tdEmpty.className = 'py-6 text-center text-slate-400';
      tdEmpty.textContent = isId ? 'Belum ada antrean AutoClean.' : 'No carwash queue items.';
      trEmpty.appendChild(tdEmpty);
      tbody.appendChild(trEmpty);
      return;
    }

    items.slice().reverse().slice(0, 20).forEach(function (it) {
      var tr = document.createElement('tr');

      var tdTk = document.createElement('td');
      tdTk.className = 'py-2.5 pr-3 font-mono font-bold text-slate-900 dark:text-white';
      tdTk.textContent = String(it.ticket || '');

      var tdName = document.createElement('td');
      tdName.className = 'py-2.5 pr-3 font-semibold text-slate-800 dark:text-slate-200';
      tdName.textContent = String(it.customer_name || '') + ' (' + String(it.plate_number || '-') + ')';

      var tdPkg = document.createElement('td');
      tdPkg.className = 'py-2.5 pr-3 text-slate-600 dark:text-slate-300';
      tdPkg.textContent = String(it.package || '');

      var tdSt = document.createElement('td');
      tdSt.className = 'py-2.5 pr-3';
      var badge = document.createElement('span');
      var st = String(it.status || 'menunggu');
      if (st === 'dicuci') {
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300';
        badge.textContent = 'DICUCI (Slot ' + String(it.slot || 1) + ')';
      } else if (st === 'selesai') {
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
        badge.textContent = 'SELESAI';
      } else if (st === 'batal') {
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-red-500/15 text-red-700 dark:text-red-300';
        badge.textContent = 'BATAL';
      } else {
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-slate-500/15 text-slate-600 dark:text-slate-300';
        badge.textContent = 'MENUNGGU';
      }
      tdSt.appendChild(badge);

      var tdAct = document.createElement('td');
      tdAct.className = 'py-2.5 flex flex-wrap gap-1.5';
      if (st === 'dicuci') {
        var btnDone = document.createElement('button');
        btnDone.type = 'button';
        btnDone.className = 'px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-bold';
        btnDone.textContent = isId ? 'Selesai' : 'Done';
        btnDone.addEventListener('click', function () {
          postAction('selesai', { id: it.id }).then(function (res) {
            if (res && res.token) actionToken = res.token;
            if (res && res.ok) render(res.items);
          });
        });
        tdAct.appendChild(btnDone);
      } else if (st === 'menunggu') {
        var btnBatal = document.createElement('button');
        btnBatal.type = 'button';
        btnBatal.className = 'px-2.5 py-1 rounded-lg bg-red-600 text-white text-xs font-bold';
        btnBatal.textContent = isId ? 'Batal' : 'Cancel';
        btnBatal.addEventListener('click', function () {
          postAction('batal', { id: it.id }).then(function (res) {
            if (res && res.token) actionToken = res.token;
            if (res && res.ok) render(res.items);
          });
        });
        tdAct.appendChild(btnBatal);
      } else {
        tdAct.textContent = '-';
      }

      tr.appendChild(tdTk);
      tr.appendChild(tdName);
      tr.appendChild(tdPkg);
      tr.appendChild(tdSt);
      tr.appendChild(tdAct);
      tbody.appendChild(tr);
    });
  }

  function fetchList() {
    fetch(API_URL + '?action=list', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) render(res.items);
      })
      .catch(function () {});
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    submitBtn.disabled = true;
    postAction('daftar', {
      customer_name: nameInput.value,
      plate_number: plateInput.value,
      package_id: Number(pkgInput.value || 1)
    })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) {
          render(res.items);
          nameInput.value = '';
          plateInput.value = '';
          showAlert((isId ? 'Tiket diterbitkan: ' : 'Ticket issued: ') + String(res.entry.ticket || ''), false);
        } else {
          showAlert((res && res.message) || 'Error', true);
        }
      })
      .catch(function () { showAlert(isId ? 'Gagal terhubung ke server.' : 'Connection failed.', true); })
      .finally(function () { submitBtn.disabled = false; });
  });

  if (resetBtn) {
    resetBtn.addEventListener('click', function () {
      postAction('reset', {}).then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) render(res.items);
      });
    });
  }

  fetchList();
  setInterval(fetchList, 3000);
})();
