/**
 * TeknoTools — Reservation Queue Simulator (textContent-strict ES6)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-resv-queue-tool');
  if (!root) return;

  var API_URL = '/teknotools/api/reservation-queue.php';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';
  var actionToken = '';

  var alertBox = document.getElementById('resv-alert');
  var form = document.getElementById('resv-form');
  var nameInput = document.getElementById('resv-guest-name');
  var partyInput = document.getElementById('resv-party-size');
  var timeInput = document.getElementById('resv-slot-time');
  var submitBtn = document.getElementById('resv-submit-btn');
  var tbody = document.getElementById('resv-tbody');

  function showAlert(msg, isErr) {
    alertBox.textContent = msg;
    alertBox.className = isErr
      ? 'rounded-xl border border-red-500/40 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
  }

  function render(items) {
    while (tbody.firstChild) {
      tbody.removeChild(tbody.firstChild);
    }
    if (!items || !items.length) {
      var trEmpty = document.createElement('tr');
      var tdEmpty = document.createElement('td');
      tdEmpty.colSpan = 6;
      tdEmpty.className = 'py-6 text-center text-slate-400';
      tdEmpty.textContent = isId ? 'Belum ada reservasi.' : 'No reservations yet.';
      trEmpty.appendChild(tdEmpty);
      tbody.appendChild(trEmpty);
      return;
    }

    items.slice().reverse().slice(0, 20).forEach(function (it) {
      var tr = document.createElement('tr');

      var tdCode = document.createElement('td');
      tdCode.className = 'py-2.5 pr-3 font-mono font-bold text-slate-900 dark:text-white';
      tdCode.textContent = String(it.code || '');

      var tdName = document.createElement('td');
      tdName.className = 'py-2.5 pr-3 font-semibold text-slate-800 dark:text-slate-200';
      tdName.textContent = String(it.guest_name || '');

      var tdPax = document.createElement('td');
      tdPax.className = 'py-2.5 pr-3 font-mono';
      tdPax.textContent = String(it.party_size || 1);

      var tdTime = document.createElement('td');
      tdTime.className = 'py-2.5 pr-3 font-mono';
      tdTime.textContent = String(it.slot_time || '');

      var tdSt = document.createElement('td');
      tdSt.className = 'py-2.5 pr-3';
      var badge = document.createElement('span');
      var st = String(it.status || 'CONFIRMED');
      badge.className = st === 'CONFIRMED'
        ? 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
        : 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-slate-500/15 text-slate-500 dark:text-slate-400';
      badge.textContent = st;
      tdSt.appendChild(badge);

      var tdAct = document.createElement('td');
      tdAct.className = 'py-2.5';
      if (st === 'CONFIRMED') {
        var btnCancel = document.createElement('button');
        btnCancel.type = 'button';
        btnCancel.className = 'px-2.5 py-1 rounded-lg bg-red-600 text-white text-xs font-bold';
        btnCancel.textContent = isId ? 'Batal' : 'Cancel';
        btnCancel.addEventListener('click', function () {
          fetch(API_URL + '?action=cancel', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-TKT-Token': actionToken },
            body: JSON.stringify({ action: 'cancel', id: it.id })
          })
            .then(function (r) { return r.json(); })
            .then(function (res) {
              if (res && res.token) actionToken = res.token;
              if (res && res.ok) render(res.items);
            });
        });
        tdAct.appendChild(btnCancel);
      } else {
        tdAct.textContent = '-';
      }

      tr.appendChild(tdCode);
      tr.appendChild(tdName);
      tr.appendChild(tdPax);
      tr.appendChild(tdTime);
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
    fetch(API_URL + '?action=reserve', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-TKT-Token': actionToken },
      body: JSON.stringify({
        action: 'reserve',
        guest_name: nameInput.value,
        party_size: Number(partyInput.value || 2),
        slot_time: timeInput.value
      })
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) {
          render(res.items);
          nameInput.value = '';
          showAlert((isId ? 'Reservasi berhasil: ' : 'Reservation confirmed: ') + String(res.entry.code || ''), false);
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
