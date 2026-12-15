/**
 * TeknoTools — Clothing Store Gatekeeper Queue (textContent-strict ES6)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-store-queue-tool');
  if (!root) return;

  var API_URL = '/teknotools/api/store-queue.php';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';
  var actionToken = '';
  var clientId = sessionStorage.getItem('tkt_store_cid');
  if (!clientId) {
    clientId = 'st_' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
    sessionStorage.setItem('tkt_store_cid', clientId);
  }

  var alertBox = document.getElementById('store-alert');
  var activeEl = document.getElementById('store-active-count');
  var waitEl = document.getElementById('store-wait-count');
  var joinBox = document.getElementById('store-join-box');
  var nameInput = document.getElementById('store-visitor-name');
  var joinBtn = document.getElementById('store-join-btn');
  var statusPanel = document.getElementById('store-status-panel');
  var myBadge = document.getElementById('store-my-badge');
  var myDesc = document.getElementById('store-my-desc');
  var leaveBtn = document.getElementById('store-leave-btn');

  function showAlert(msg, isErr) {
    alertBox.textContent = msg;
    alertBox.className = isErr
      ? 'rounded-xl border border-red-500/40 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
  }

  function render(data) {
    if (!data) return;
    activeEl.textContent = String(data.active_count || 0) + ' / ' + String(data.max_active || 2);
    waitEl.textContent = String(data.waiting_count || 0);

    if (data.my_status === 'active') {
      joinBox.classList.add('hidden');
      statusPanel.classList.remove('hidden');
      myBadge.className = 'inline-block px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
      myBadge.textContent = isId ? 'AKSES DIIZINKAN (AKTIF)' : 'ACCESS GRANTED (ACTIVE)';
      myDesc.textContent = isId
        ? ('Halo ' + (data.my_name || '') + ', Anda sedang berada di dalam katalog toko.')
        : ('Hello ' + (data.my_name || '') + ', you are currently inside the store.');
    } else if (data.my_status === 'waiting') {
      joinBox.classList.add('hidden');
      statusPanel.classList.remove('hidden');
      myBadge.className = 'inline-block px-3 py-1 rounded-full text-xs font-extrabold bg-amber-500/15 text-amber-700 dark:text-amber-300';
      myBadge.textContent = (isId ? 'RUANG TUNGGU #' : 'WAITING ROOM #') + String(data.my_position || 1);
      myDesc.textContent = isId
        ? 'Toko sedang penuh (maks 2 pengunjung). Anda akan otomatis masuk saat slot tersedia.'
        : 'Store is at capacity (max 2 shoppers). You will enter automatically when a slot opens.';
    } else {
      joinBox.classList.remove('hidden');
      statusPanel.classList.add('hidden');
    }
  }

  function pollStatus() {
    fetch(API_URL + '?action=status&client_id=' + encodeURIComponent(clientId), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) render(res.data);
      })
      .catch(function () {});
  }

  function postAction(action, payload) {
    return fetch(API_URL + '?action=' + encodeURIComponent(action), {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-TKT-Token': actionToken
      },
      body: JSON.stringify(Object.assign({ action: action, client_id: clientId }, payload || {}))
    }).then(function (r) { return r.json(); });
  }

  joinBtn.addEventListener('click', function () {
    joinBtn.disabled = true;
    postAction('join', { name: nameInput.value })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) {
          render(res.data);
        } else {
          showAlert((res && res.message) || 'Error', true);
        }
      })
      .catch(function () { showAlert(isId ? 'Gagal terhubung ke server.' : 'Connection failed.', true); })
      .finally(function () { joinBtn.disabled = false; });
  });

  leaveBtn.addEventListener('click', function () {
    leaveBtn.disabled = true;
    postAction('leave', {})
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) render(res.data);
      })
      .finally(function () { leaveBtn.disabled = false; });
  });

  pollStatus();
  setInterval(pollStatus, 3000);
})();
