/**
 * TeknoTools — AutoClean Car Wash Queue Simulator (textContent-strict ES6)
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
  var pkgInput = document.getElementById('cw2-package');
  var submitBtn = document.getElementById('cw2-submit-btn');
  var tbody = document.getElementById('cw2-tbody');

  function showAlert(msg, isErr) {
    alertBox.textContent = msg;
    alertBox.className = isErr
      ? 'rounded-xl border border-red-500/40 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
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
      tdName.textContent = String(it.customer_name || '');

      var tdPkg = document.createElement('td');
      tdPkg.className = 'py-2.5 pr-3 text-slate-600 dark:text-slate-300';
      tdPkg.textContent = String(it.package || '');

      var tdSt = document.createElement('td');
      tdSt.className = 'py-2.5 pr-3';
      var badge = document.createElement('span');
      var st = String(it.status || 'Menunggu');
      if (st === 'Dicuci') {
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300';
      } else if (st === 'Selesai') {
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
      } else {
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-slate-500/15 text-slate-600 dark:text-slate-300';
      }
      badge.textContent = st;
      tdSt.appendChild(badge);

      var tdAct = document.createElement('td');
      tdAct.className = 'py-2.5';
      if (st !== 'Selesai') {
        var btnAdv = document.createElement('button');
        btnAdv.type = 'button';
        btnAdv.className = 'px-2.5 py-1 rounded-lg bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold';
        btnAdv.textContent = st === 'Menunggu' ? (isId ? 'Cuci' : 'Wash') : (isId ? 'Selesai' : 'Done');
        btnAdv.addEventListener('click', function () {
          fetch(API_URL + '?action=advance', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-TKT-Token': actionToken },
            body: JSON.stringify({ action: 'advance', id: it.id })
          })
            .then(function (r) { return r.json(); })
            .then(function (res) {
              if (res && res.token) actionToken = res.token;
              if (res && res.ok) render(res.items);
            });
        });
        tdAct.appendChild(btnAdv);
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
    fetch(API_URL + '?action=enqueue', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-TKT-Token': actionToken },
      body: JSON.stringify({ action: 'enqueue', customer_name: nameInput.value, package: pkgInput.value })
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) {
          render(res.items);
          nameInput.value = '';
          showAlert((isId ? 'Tiket diterbitkan: ' : 'Ticket issued: ') + String(res.entry.ticket || ''), false);
        } else {
          showAlert((res && res.message) || 'Error', true);
        }
      })
      .catch(function () { showAlert(isId ? 'Gagal terhubung ke server.' : 'Connection failed.', true); })
      .finally(function () { submitBtn.disabled = false; });
  });

  fetchList();
  setInterval(fetchList, 3000);
})();
