/**
 * TeknoTools — VIP Rooms Queue Simulator (textContent-strict ES6)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-vip-queue-tool');
  if (!root) return;

  var API_URL = '/teknotools/api/vip-room-queue.php';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';
  var actionToken = '';
  var clientId = sessionStorage.getItem('tkt_vip_cid');
  if (!clientId) {
    clientId = 'vip_' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
    sessionStorage.setItem('tkt_vip_cid', clientId);
  }

  var alertBox = document.getElementById('vip-alert');
  var nameInput = document.getElementById('vip-guest-name');
  var myStatusBox = document.getElementById('vip-my-status');
  var myBadge = document.getElementById('vip-my-badge');
  var leaveBtn = document.getElementById('vip-leave-btn');
  var grid = document.getElementById('vip-rooms-grid');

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
      body: JSON.stringify(Object.assign({ action: action, client_id: clientId }, payload || {}))
    }).then(function (r) { return r.json(); });
  }

  function render(data) {
    if (!data) return;
    if (data.my_status === 'masuk') {
      myStatusBox.classList.remove('hidden');
      myBadge.className = 'px-3 py-1.5 rounded-full text-xs font-extrabold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
      myBadge.textContent = (isId ? 'MASUK ROOM #' : 'INSIDE ROOM #') + String(data.my_room_id || '');
    } else if (data.my_status === 'menunggu') {
      myStatusBox.classList.remove('hidden');
      myBadge.className = 'px-3 py-1.5 rounded-full text-xs font-extrabold bg-amber-500/15 text-amber-700 dark:text-amber-300';
      myBadge.textContent = (isId ? 'MENUNGGU ROOM #' : 'WAITING ROOM #') + String(data.my_room_id || '') + ' (#' + String(data.my_pos || 1) + ')';
    } else {
      myStatusBox.classList.add('hidden');
    }

    while (grid.firstChild) grid.removeChild(grid.firstChild);
    var rooms = Array.isArray(data.rooms) ? data.rooms : [];
    rooms.forEach(function (r) {
      var card = document.createElement('div');
      card.className = 'rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 flex flex-col justify-between gap-3';

      var top = document.createElement('div');
      var title = document.createElement('h3');
      title.className = 'text-sm font-extrabold text-slate-900 dark:text-white';
      title.textContent = String(r.name || '');

      var meta = document.createElement('p');
      meta.className = 'text-xs font-mono text-slate-500 dark:text-slate-400 mt-1';
      meta.textContent = (isId ? 'Kapasitas: ' : 'Capacity: ') + String(r.inside_count || 0) + '/' + String(r.capacity || 5) + ' | ' + (isId ? 'Tunggu: ' : 'Wait: ') + String(r.waiting_count || 0);

      top.appendChild(title);
      top.appendChild(meta);

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'tkt-btn-primary w-full text-xs py-2';
      btn.textContent = Number(r.inside_count || 0) < Number(r.capacity || 5)
        ? (isId ? 'Masuk Room' : 'Enter Room')
        : (isId ? 'Antre Room' : 'Join Waitlist');
      btn.addEventListener('click', function () {
        btn.disabled = true;
        postAction('join', { room_id: r.id, name: nameInput.value })
          .then(function (res) {
            if (res && res.token) actionToken = res.token;
            if (res && res.ok) render(res.data);
            else showAlert((res && res.message) || 'Error', true);
          })
          .finally(function () { btn.disabled = false; });
      });

      card.appendChild(top);
      card.appendChild(btn);
      grid.appendChild(card);
    });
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
