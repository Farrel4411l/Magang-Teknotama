/**
 * TeknoTools — War KRS Queue Simulator (textContent-strict ES6)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-krs-queue-tool');
  if (!root) return;

  var API_URL = '/teknotools/api/krs-queue.php';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';
  var actionToken = '';
  var lastData = null;
  var serverOffset = 0;

  var alertBox = document.getElementById('krs-alert');
  var nameInput = document.getElementById('krs-student-name');
  var joinBtn = document.getElementById('krs-join-btn');
  var resetBtn = document.getElementById('krs-reset-btn');
  var activeList = document.getElementById('krs-active-list');
  var waitList = document.getElementById('krs-waiting-list');

  function showAlert(msg, isErr) {
    alertBox.textContent = msg;
    alertBox.className = isErr
      ? 'rounded-xl border border-red-500/40 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
  }

  function render() {
    if (!lastData) return;
    var nowSec = Math.floor(Date.now() / 1000) + serverOffset;

    while (activeList.firstChild) activeList.removeChild(activeList.firstChild);
    var active = Array.isArray(lastData.active) ? lastData.active : [];
    if (!active.length) {
      var liA = document.createElement('li');
      liA.className = 'text-slate-400';
      liA.textContent = isId ? 'Belum ada mahasiswa di kursi aktif.' : 'No active students.';
      activeList.appendChild(liA);
    } else {
      active.forEach(function (u) {
        var rem = Math.max(0, 30 - (nowSec - Number(u.entered_at || nowSec)));
        var li = document.createElement('li');
        li.className = 'flex items-center justify-between rounded-lg border border-emerald-500/30 bg-emerald-50/50 dark:bg-emerald-950/20 px-3 py-2';
        var left = document.createElement('span');
        left.className = 'font-bold text-slate-900 dark:text-white';
        left.textContent = '#' + String(u.queue_number || '') + ' — ' + String(u.student_name || '');
        var right = document.createElement('span');
        right.className = 'font-mono font-bold text-emerald-700 dark:text-emerald-300';
        right.textContent = 'BERHASIL (' + rem + 's)';
        li.appendChild(left);
        li.appendChild(right);
        activeList.appendChild(li);
      });
    }

    while (waitList.firstChild) waitList.removeChild(waitList.firstChild);
    var waiting = Array.isArray(lastData.waiting) ? lastData.waiting : [];
    if (!waiting.length) {
      var liW = document.createElement('li');
      liW.className = 'text-slate-400';
      liW.textContent = isId ? 'Daftar tunggu kosong.' : 'Waiting list is empty.';
      waitList.appendChild(liW);
    } else {
      waiting.forEach(function (u) {
        var li = document.createElement('li');
        li.className = 'flex items-center justify-between rounded-lg border border-slate-200 dark:border-slate-800 px-3 py-2';
        var left = document.createElement('span');
        left.className = 'font-bold text-slate-800 dark:text-slate-200';
        left.textContent = '#' + String(u.queue_number || '') + ' — ' + String(u.student_name || '');
        var right = document.createElement('span');
        right.className = 'font-mono text-amber-600 dark:text-amber-300 font-bold';
        right.textContent = 'WAITING_LIST';
        li.appendChild(left);
        li.appendChild(right);
        waitList.appendChild(li);
      });
    }
  }

  function fetchList() {
    fetch(API_URL + '?action=list', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok && res.data) {
          lastData = res.data;
          if (res.data.server_now) {
            serverOffset = Number(res.data.server_now) - Math.floor(Date.now() / 1000);
          }
          render();
        }
      })
      .catch(function () {});
  }

  joinBtn.addEventListener('click', function () {
    joinBtn.disabled = true;
    fetch(API_URL + '?action=enqueue', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-TKT-Token': actionToken },
      body: JSON.stringify({ action: 'enqueue', student_name: nameInput.value })
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok && res.data) {
          lastData = res.data;
          nameInput.value = '';
          render();
          showAlert(
            (isId ? 'Antrean #' : 'Queue #') + String(res.data.entry.queue_number || '') + ' (' + String(res.data.entry.status || '') + ')',
            false
          );
        } else {
          showAlert((res && res.message) || 'Error', true);
        }
      })
      .catch(function () { showAlert(isId ? 'Gagal terhubung ke server.' : 'Connection failed.', true); })
      .finally(function () { joinBtn.disabled = false; });
  });

  resetBtn.addEventListener('click', function () {
    fetch(API_URL + '?action=reset', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-TKT-Token': actionToken },
      body: JSON.stringify({ action: 'reset' })
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok && res.data) {
          lastData = res.data;
          render();
        }
      });
  });

  fetchList();
  setInterval(fetchList, 2500);
  setInterval(render, 1000);
})();
