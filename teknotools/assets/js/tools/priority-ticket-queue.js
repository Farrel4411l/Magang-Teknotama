/**
 * TeknoTools — Priority & General Ticket Queue (textContent-strict ES6)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-pq-tool');
  if (!root) return;

  var API_URL = '/teknotools/api/priority-queue.php';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';
  var actionToken = '';

  var alertBox = document.getElementById('pq-alert');
  var catSelect = document.getElementById('pq-category');
  var takeBtn = document.getElementById('pq-take-btn');
  var myBox = document.getElementById('pq-my-ticket');
  var myCode = document.getElementById('pq-my-code');
  var myCat = document.getElementById('pq-my-cat');
  var callBtn = document.getElementById('pq-call-btn');
  var resetBtn = document.getElementById('pq-reset-btn');
  var servingEl = document.getElementById('pq-serving');
  var waitingEl = document.getElementById('pq-waiting');
  var totalEl = document.getElementById('pq-total');

  function showAlert(msg, isErr) {
    alertBox.textContent = msg;
    alertBox.className = isErr
      ? 'rounded-xl border border-red-500/40 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
  }

  function render(data) {
    if (!data) return;
    var srv = Array.isArray(data.sedang_dilayani) ? data.sedang_dilayani : [];
    var wait = Array.isArray(data.menunggu) ? data.menunggu : [];
    servingEl.textContent = srv.length ? srv.map(function (x) { return x.nomor_antrian; }).join(', ') : '-';
    waitingEl.textContent = wait.length ? wait.map(function (x) { return x.nomor_antrian; }).join(', ') : '-';
    totalEl.textContent = String(data.total_terbit || 0);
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

  function postAction(action, payload) {
    return fetch(API_URL + '?action=' + encodeURIComponent(action), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-TKT-Token': actionToken },
      body: JSON.stringify(Object.assign({ action: action }, payload || {}))
    }).then(function (r) { return r.json(); });
  }

  takeBtn.addEventListener('click', function () {
    takeBtn.disabled = true;
    postAction('ambil', { kategori: catSelect.value })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.data) render(res.data);
        if (res && res.ok && res.entry) {
          myBox.classList.remove('hidden');
          myCode.textContent = String(res.entry.nomor_antrian || '');
          myCat.textContent = String(res.entry.kategori || '') + ' (' + String(res.entry.waktu || '') + ')';
          showAlert((isId ? 'Tiket terbit: ' : 'Ticket issued: ') + String(res.entry.nomor_antrian || ''), false);
        } else {
          showAlert((res && res.message) || 'Error', true);
        }
      })
      .catch(function () { showAlert(isId ? 'Gagal terhubung ke server.' : 'Connection failed.', true); })
      .finally(function () { takeBtn.disabled = false; });
  });

  callBtn.addEventListener('click', function () {
    callBtn.disabled = true;
    postAction('panggil', {})
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.data) render(res.data);
        if (res && res.status === 'empty') {
          showAlert(res.message || 'Empty', true);
        } else if (res && res.dipanggil) {
          showAlert((isId ? 'Memanggil: ' : 'Calling: ') + res.dipanggil.map(function (x) { return x.nomor_antrian; }).join(', '), false);
        }
      })
      .finally(function () { callBtn.disabled = false; });
  });

  resetBtn.addEventListener('click', function () {
    var msg = isId
      ? 'Yakin ingin me-reset semua antrian ke 0? Kuota pengambilan tiket akan dikosongkan dan urutan kembali ke 001.'
      : 'Reset all queue tickets to 0?';
    if (!window.confirm(msg)) return;
    postAction('reset', {}).then(function (res) {
      if (res && res.token) actionToken = res.token;
      if (res && res.data) render(res.data);
      myBox.classList.add('hidden');
    });
  });

  fetchStatus();
  setInterval(fetchStatus, 3000);
})();
