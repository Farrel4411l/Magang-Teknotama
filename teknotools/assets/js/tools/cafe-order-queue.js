/**
 * TeknoTools — Cafe Order Queue Simulator (textContent-strict ES6)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-cafe-queue-tool');
  if (!root) return;

  var API_URL = '/teknotools/api/cafe-queue.php';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';
  var actionToken = '';
  var queues = [];
  var serverOffset = 0;

  var alertBox = document.getElementById('cafe-alert');
  var form = document.getElementById('cafe-order-form');
  var nameInput = document.getElementById('cafe-customer-name');
  var menuInput = document.getElementById('cafe-menu-choice');
  var partyInput = document.getElementById('cafe-party-size');
  var submitBtn = document.getElementById('cafe-submit-btn');
  var tbody = document.getElementById('cafe-queue-tbody');

  function showAlert(msg, isErr) {
    alertBox.textContent = msg;
    alertBox.className = isErr
      ? 'rounded-xl border border-red-500/40 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
  }

  function renderTable() {
    while (tbody.firstChild) {
      tbody.removeChild(tbody.firstChild);
    }
    if (!queues.length) {
      var trEmpty = document.createElement('tr');
      var tdEmpty = document.createElement('td');
      tdEmpty.colSpan = 5;
      tdEmpty.className = 'py-6 text-center text-slate-400';
      tdEmpty.textContent = isId ? 'Belum ada antrean kafe.' : 'No cafe orders yet.';
      trEmpty.appendChild(tdEmpty);
      tbody.appendChild(trEmpty);
      return;
    }

    var nowSec = Math.floor(Date.now() / 1000) + serverOffset;
    var recent = queues.slice().reverse().slice(0, 20);
    recent.forEach(function (q) {
      var tr = document.createElement('tr');

      var tdNum = document.createElement('td');
      tdNum.className = 'py-2.5 pr-3 font-mono font-bold text-slate-900 dark:text-white';
      tdNum.textContent = '#' + String(q.queue_number || '');

      var tdName = document.createElement('td');
      tdName.className = 'py-2.5 pr-3 font-semibold text-slate-800 dark:text-slate-200';
      tdName.textContent = String(q.customer_name || '');

      var tdMenu = document.createElement('td');
      tdMenu.className = 'py-2.5 pr-3 text-slate-600 dark:text-slate-300';
      tdMenu.textContent = String(q.menu_choice || '');

      var tdPax = document.createElement('td');
      tdPax.className = 'py-2.5 pr-3 font-mono';
      tdPax.textContent = String(q.party_size || 1);

      var tdStatus = document.createElement('td');
      tdStatus.className = 'py-2.5';
      var badge = document.createElement('span');
      var st = String(q.status || 'WAITING');
      if (st === 'CONFIRMED') {
        var rem = Math.max(0, Number(q.expires_at || 0) - nowSec);
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
        badge.textContent = 'CONFIRMED (' + rem + 's)';
      } else if (st === 'WAITING') {
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300';
        badge.textContent = 'WAITING';
      } else {
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-xs font-bold bg-slate-500/15 text-slate-500 dark:text-slate-400';
        badge.textContent = 'EXPIRED';
      }
      tdStatus.appendChild(badge);

      tr.appendChild(tdNum);
      tr.appendChild(tdName);
      tr.appendChild(tdMenu);
      tr.appendChild(tdPax);
      tr.appendChild(tdStatus);
      tbody.appendChild(tr);
    });
  }

  function fetchList() {
    fetch(API_URL + '?action=list', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) {
          queues = Array.isArray(res.queues) ? res.queues : [];
          if (res.server_now) {
            serverOffset = Number(res.server_now) - Math.floor(Date.now() / 1000);
          }
          renderTable();
        }
      })
      .catch(function () {});
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    submitBtn.disabled = true;
    fetch(API_URL + '?action=enqueue', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-TKT-Token': actionToken
      },
      body: JSON.stringify({
        action: 'enqueue',
        customer_name: nameInput.value,
        menu_choice: menuInput.value,
        party_size: Number(partyInput.value || 1)
      })
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) {
          queues = Array.isArray(res.queues) ? res.queues : [];
          renderTable();
          nameInput.value = '';
          showAlert(
            isId
              ? ('Pesanan #' + res.entry.queue_number + ' masuk (' + res.entry.status + ').')
              : ('Order #' + res.entry.queue_number + ' added (' + res.entry.status + ').'),
            false
          );
        } else {
          showAlert((res && res.message) || 'Error', true);
        }
      })
      .catch(function () {
        showAlert(isId ? 'Gagal terhubung ke server.' : 'Failed to connect.', true);
      })
      .finally(function () {
        submitBtn.disabled = false;
      });
  });

  fetchList();
  setInterval(fetchList, 3000);
  setInterval(renderTable, 1000);
})();
