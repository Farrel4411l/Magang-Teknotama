/**
 * TeknoTools — Workshop Service Queue Simulator (textContent-strict ES6)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-ws-queue-tool');
  if (!root) return;

  var API_URL = '/teknotools/api/workshop-queue.php';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';
  var actionToken = '';

  var alertBox = document.getElementById('ws-alert');
  var form = document.getElementById('ws-reg-form');
  var nameInput = document.getElementById('ws-customer-name');
  var svcSelect = document.getElementById('ws-service-type');
  var regBtn = document.getElementById('ws-reg-btn');
  var resetBtn = document.getElementById('ws-reset-btn');
  var tbody = document.getElementById('ws-queue-tbody');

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
      headers: {
        'Content-Type': 'application/json',
        'X-TKT-Token': actionToken
      },
      body: JSON.stringify(Object.assign({ action: action }, payload || {}))
    }).then(function (r) { return r.json(); });
  }

  function render(items) {
    while (tbody.firstChild) {
      tbody.removeChild(tbody.firstChild);
    }
    if (!items || !items.length) {
      var trEmpty = document.createElement('tr');
      var tdEmpty = document.createElement('td');
      tdEmpty.colSpan = 5;
      tdEmpty.className = 'py-6 text-center text-slate-400';
      tdEmpty.textContent = isId ? 'Belum ada antrean bengkel.' : 'No workshop queue items.';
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

      var tdSvc = document.createElement('td');
      tdSvc.className = 'py-2.5 pr-3 text-slate-600 dark:text-slate-300';
      tdSvc.textContent = String(it.service_type || '');

      var tdSt = document.createElement('td');
      tdSt.className = 'py-2.5 pr-3';
      var badge = document.createElement('span');
      var st = String(it.status || 'Menunggu');
      if (st === 'Diproses') {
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
      if (st === 'Menunggu') {
        var btnCall = document.createElement('button');
        btnCall.type = 'button';
        btnCall.className = 'px-2.5 py-1 rounded-lg bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold';
        btnCall.textContent = isId ? 'Panggil' : 'Call';
        btnCall.addEventListener('click', function () {
          postAction('call', { id: it.id }).then(function (res) {
            if (res && res.token) actionToken = res.token;
            if (res && res.ok) render(res.items);
            else showAlert((res && res.message) || 'Error', true);
          });
        });
        tdAct.appendChild(btnCall);
      } else if (st === 'Diproses') {
        var btnDone = document.createElement('button');
        btnDone.type = 'button';
        btnDone.className = 'px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-bold';
        btnDone.textContent = isId ? 'Selesai' : 'Done';
        btnDone.addEventListener('click', function () {
          postAction('finish', { id: it.id }).then(function (res) {
            if (res && res.token) actionToken = res.token;
            if (res && res.ok) render(res.items);
          });
        });
        tdAct.appendChild(btnDone);
      } else {
        tdAct.textContent = '-';
      }

      tr.appendChild(tdTk);
      tr.appendChild(tdName);
      tr.appendChild(tdSvc);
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
    regBtn.disabled = true;
    postAction('register', { customer_name: nameInput.value, service_type: svcSelect.value })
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
      .finally(function () { regBtn.disabled = false; });
  });

  resetBtn.addEventListener('click', function () {
    postAction('reset', {}).then(function (res) {
      if (res && res.token) actionToken = res.token;
      if (res && res.ok) render(res.items);
    });
  });

  fetchList();
  setInterval(fetchList, 3000);
})();
