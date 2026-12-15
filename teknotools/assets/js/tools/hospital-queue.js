/**
 * TeknoTools — Hospital Polyclinic Queue Simulator (textContent-strict ES6)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-hosp-queue-tool');
  if (!root) return;

  var API_URL = '/teknotools/api/hospital-queue.php';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';
  var actionToken = '';

  var alertBox = document.getElementById('hosp-alert');
  var form = document.getElementById('hosp-reg-form');
  var nameInput = document.getElementById('hosp-patient-name');
  var poliSelect = document.getElementById('hosp-poli-select');
  var regBtn = document.getElementById('hosp-reg-btn');
  var waitList = document.getElementById('hosp-waiting-list');
  var callBtns = root.querySelectorAll('[data-hosp-call]');

  function showAlert(msg, isErr) {
    alertBox.textContent = msg;
    alertBox.className = isErr
      ? 'rounded-xl border border-red-500/40 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
  }

  function render(data) {
    if (!data) return;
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

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    regBtn.disabled = true;
    fetch(API_URL + '?action=register', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-TKT-Token': actionToken
      },
      body: JSON.stringify({
        action: 'register',
        patient_name: nameInput.value,
        poli: poliSelect.value
      })
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok && res.data) {
          render(res.data);
          nameInput.value = '';
          var tk = res.data.ticket || {};
          showAlert((isId ? 'Nomor antrean Anda: ' : 'Your ticket number: ') + String(tk.ticket || ''), false);
        } else {
          showAlert((res && res.message) || 'Error', true);
        }
      })
      .catch(function () { showAlert(isId ? 'Gagal terhubung ke server.' : 'Connection failed.', true); })
      .finally(function () { regBtn.disabled = false; });
  });

  callBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var poli = btn.getAttribute('data-hosp-call');
      btn.disabled = true;
      fetch(API_URL + '?action=call_next', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-TKT-Token': actionToken
        },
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
})();
