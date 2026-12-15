/**
 * TeknoTools — Hospital Polyclinic Queue Simulator (3-by-3 Wave Timer, textContent-strict ES6)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-hosp-queue-tool');
  if (!root) return;

  var API_URL = '/teknotools/api/hospital-queue.php';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';
  var actionToken = '';
  var lastData = null;
  var serverOffset = 0;

  var alertBox = document.getElementById('hosp-alert');
  var waveBadge = document.getElementById('hosp-wave-badge');
  var waveStatus = document.getElementById('hosp-wave-status');
  var waveTimer = document.getElementById('hosp-wave-timer');
  var loadingWrap = document.getElementById('hosp-loading-bar-wrap');
  var loadingBar = document.getElementById('hosp-loading-bar');
  var form = document.getElementById('hosp-reg-form');
  var nameInput = document.getElementById('hosp-patient-name');
  var poliSelect = document.getElementById('hosp-poli-select');
  var regBtn = document.getElementById('hosp-reg-btn');
  var waitlistBtn = document.getElementById('hosp-waitlist-btn');
  var waitList = document.getElementById('hosp-waiting-list');
  var callBtns = root.querySelectorAll('[data-hosp-call]');

  function fmt(sec) {
    var s = Math.max(0, Math.ceil(sec));
    var m = Math.floor(s / 60);
    var r = s % 60;
    return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
  }

  function showAlert(msg, isErr) {
    alertBox.textContent = msg;
    alertBox.className = isErr
      ? 'rounded-xl border border-red-500/40 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
  }

  function renderWaveTimer() {
    if (!lastData) return;
    var nowSec = Math.floor(Date.now() / 1000) + serverOffset;
    var cap = Number(lastData.wave_cap || 3);
    var cnt = Number(lastData.wave_count || 0);
    var wlCount = Array.isArray(lastData.wave_waitlist) ? lastData.wave_waitlist.length : 0;

    waveBadge.textContent = String(cnt) + ' / ' + String(cap) + (wlCount > 0 ? (' (+' + wlCount + ' waitlist)') : '');

    if (lastData.loading_until && Number(lastData.loading_until) > nowSec) {
      var remLoad = Number(lastData.loading_until) - nowSec;
      waveBadge.className = 'px-3 py-1 rounded-full text-xs font-mono font-extrabold bg-amber-500/15 text-amber-700 dark:text-amber-300';
      waveStatus.textContent = isId ? 'Sedang Antri... Gelombang 3/3 penuh' : 'Queue Loading... Wave 3/3 full';
      waveTimer.textContent = fmt(remLoad);
      loadingWrap.classList.remove('hidden');
      loadingBar.style.width = Math.max(0, Math.min(100, (remLoad / 90) * 100)) + '%';
      regBtn.classList.add('hidden');
      waitlistBtn.classList.remove('hidden');
    } else if (lastData.wave_expires_at && Number(lastData.wave_expires_at) > nowSec) {
      var remAct = Number(lastData.wave_expires_at) - nowSec;
      waveBadge.className = 'px-3 py-1 rounded-full text-xs font-mono font-extrabold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
      waveStatus.textContent = isId ? 'Slot Gelombang Aktif (1–2/3)' : 'Active Wave Slot (1–2/3)';
      waveTimer.textContent = fmt(remAct);
      loadingWrap.classList.add('hidden');
      regBtn.classList.remove('hidden');
      waitlistBtn.classList.add('hidden');
    } else {
      waveBadge.className = 'px-3 py-1 rounded-full text-xs font-mono font-extrabold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
      waveStatus.textContent = isId ? 'Gelombang Siap (Timer 01:00)' : 'Wave Ready (01:00 Timer)';
      waveTimer.textContent = '01:00';
      loadingWrap.classList.add('hidden');
      regBtn.classList.remove('hidden');
      waitlistBtn.classList.add('hidden');
    }
  }

  function render(data) {
    if (!data) return;
    lastData = data;
    if (data.server_now) {
      serverOffset = Number(data.server_now) - Math.floor(Date.now() / 1000);
    }
    renderWaveTimer();

    var serving = data.serving || {};
    ['umum', 'gigi', 'anak'].forEach(function (p) {
      var el = document.getElementById('hosp-serving-' + p);
      if (!el) return;
      var s = serving[p];
      el.textContent = s ? (String(s.ticket) + ' (' + String(s.patient_name) + ')') : '-';
    });

    while (waitList.firstChild) {
      waitList.removeChild(waitList.firstChild);
    }
    var waiting = Array.isArray(data.waiting) ? data.waiting : [];
    if (!waiting.length) {
      var liEmpty = document.createElement('li');
      liEmpty.className = 'text-slate-400';
      liEmpty.textContent = isId ? 'Tidak ada pasien menunggu.' : 'No waiting patients.';
      waitList.appendChild(liEmpty);
      return;
    }
    waiting.slice(0, 15).forEach(function (w) {
      var li = document.createElement('li');
      li.className = 'flex items-center justify-between rounded-lg border border-slate-200 dark:border-slate-800 px-3 py-1.5';
      var left = document.createElement('span');
      left.className = 'font-mono font-bold text-slate-900 dark:text-white';
      left.textContent = String(w.ticket || '') + ' — ' + String(w.patient_name || '');
      var right = document.createElement('span');
      right.className = 'text-slate-500 dark:text-slate-400';
      right.textContent = String(w.poli_name || '');
      li.appendChild(left);
      li.appendChild(right);
      waitList.appendChild(li);
    });
  }

  function fetchStatus() {
    fetch(API_URL + '?action=status', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) render(res.data);
      })
      .catch(function () {});
  }

  function submitRegister(joinWaitlist) {
    regBtn.disabled = true;
    waitlistBtn.disabled = true;
    fetch(API_URL + '?action=register', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-TKT-Token': actionToken },
      body: JSON.stringify({
        action: 'register',
        patient_name: nameInput.value,
        poli: poliSelect.value,
        join_waitlist: !!joinWaitlist
      })
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok && res.data) {
          render(res.data);
          nameInput.value = '';
          if (res.data.waitlisted) {
            showAlert((isId ? 'Masuk Daftar Tunggu Gelombang Berikutnya #' : 'Added to Next Wave Waitlist #') + String(res.data.waitlist_pos || 1), false);
          } else {
            var tk = res.data.ticket || {};
            showAlert((isId ? 'Nomor antrean Anda: ' : 'Your ticket number: ') + String(tk.ticket || ''), false);
          }
        } else {
          if (res && res.data) render(res.data);
          showAlert((res && res.message) || 'Error', true);
        }
      })
      .catch(function () { showAlert(isId ? 'Gagal terhubung ke server.' : 'Connection failed.', true); })
      .finally(function () {
        regBtn.disabled = false;
        waitlistBtn.disabled = false;
      });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    submitRegister(false);
  });

  waitlistBtn.addEventListener('click', function () {
    if (!nameInput.value.trim()) {
      nameInput.focus();
      return;
    }
    submitRegister(true);
  });

  callBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var poli = btn.getAttribute('data-hosp-call');
      btn.disabled = true;
      fetch(API_URL + '?action=call_next', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-TKT-Token': actionToken },
        body: JSON.stringify({ action: 'call_next', poli: poli })
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.token) actionToken = res.token;
          if (res && res.ok) render(res.data);
        })
        .finally(function () { btn.disabled = false; });
    });
  });

  fetchStatus();
  setInterval(fetchStatus, 3000);
  setInterval(renderWaveTimer, 1000);
})();
