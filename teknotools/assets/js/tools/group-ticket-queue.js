/**
 * Tool #11 Logic: Group Registration Queue Validator (Max 3 People per Transaction)
 * Ported & hardened from Web_Tech1_SistemAntrianpunyaivandi (0 innerHTML XSS, HMAC CSRF).
 */
(function () {
  'use strict';

  var rootEl = document.getElementById('tkt-group-queue-tool');
  var form = document.getElementById('gq-form');
  if (!rootEl || !form) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var API_URL = '/teknotools/api/group-queue.php';
  var MAX_PEOPLE = 3;

  var state = {
    token: '',
    busy: false
  };

  var nameInput = document.getElementById('gq-leader-name');
  var sizeInput = document.getElementById('gq-group-size');
  var submitBtn = document.getElementById('gq-submit-btn');
  var resetBtn = document.getElementById('gq-reset-btn');
  var alertEl = document.getElementById('gq-alert');
  var summaryEl = document.getElementById('gq-summary');
  var tbodyEl = document.getElementById('gq-tbody');

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function showAlert(msg, isOk) {
    if (!alertEl || !msg) return;
    alertEl.className = 'rounded-xl border px-3.5 py-2.5 text-xs sm:text-sm font-semibold ' +
      (isOk
        ? 'border-emerald-200 dark:border-emerald-900 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300'
        : 'border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300');
    alertEl.textContent = String(msg);
  }

  function hideAlert() {
    if (!alertEl) return;
    alertEl.classList.add('hidden');
    alertEl.textContent = '';
  }

  function renderTable(data) {
    var list = (data && Array.isArray(data.antrean)) ? data.antrean : [];
    var totalTx = list.length;
    var totalPeople = list.reduce(function (acc, item) {
      return acc + Number(item.jumlah_orang || 0);
    }, 0);

    if (summaryEl) {
      summaryEl.textContent = isId
        ? 'Total transaksi: ' + totalTx + ' | Total peserta: ' + totalPeople + ' orang'
        : 'Total transactions: ' + totalTx + ' | Total participants: ' + totalPeople;
    }

    tbodyEl.textContent = '';
    if (list.length === 0) {
      var emptyTr = document.createElement('tr');
      var emptyTd = el('td', 'px-3 py-5 text-center text-slate-500 dark:text-slate-400',
        isId ? 'Belum ada antrean terdaftar.' : 'No group tickets issued yet.');
      emptyTd.colSpan = 5;
      emptyTr.appendChild(emptyTd);
      tbodyEl.appendChild(emptyTr);
      return;
    }

    list.forEach(function (item) {
      var tr = el('tr', 'hover:bg-slate-50/70 dark:hover:bg-tech-card/40');
      tr.appendChild(el('td', 'px-3 py-2.5 font-mono font-bold text-brand-600 dark:text-brand-400 whitespace-nowrap', item.kode_antrean || '-'));
      tr.appendChild(el('td', 'px-3 py-2.5 font-semibold text-slate-900 dark:text-white', item.nama || '-'));
      tr.appendChild(el('td', 'px-3 py-2.5 font-mono text-slate-700 dark:text-slate-300 whitespace-nowrap', String(item.jumlah_orang || 0) + (isId ? ' orang' : ' pax')));
      tr.appendChild(el('td', 'px-3 py-2.5 text-emerald-700 dark:text-emerald-400 font-semibold whitespace-nowrap', item.status_biaya || '-'));
      tr.appendChild(el('td', 'px-3 py-2.5 font-mono text-[11px] text-slate-500 dark:text-slate-400 whitespace-nowrap', item.waktu || '-'));
      tbodyEl.appendChild(tr);
    });
  }

  function loadQueue() {
    return fetch(API_URL + '?action=list', {
      method: 'GET',
      credentials: 'same-origin'
    })
      .then(function (resp) {
        return resp.text().then(function (txt) {
          var res = null;
          try { res = JSON.parse(txt); } catch (e) { res = null; }
          if (res && res.token) state.token = res.token;
          if (res && res.ok && res.data) renderTable(res.data);
          return res;
        });
      })
      .catch(function () {
        tbodyEl.textContent = '';
        var errTr = document.createElement('tr');
        var errTd = el('td', 'px-3 py-5 text-center text-red-600 dark:text-red-400',
          isId ? 'Gagal memuat data antrean.' : 'Failed to load queue list.');
        errTd.colSpan = 5;
        errTr.appendChild(errTd);
        tbodyEl.appendChild(errTr);
        return null;
      });
  }

  function postAction(action, payload) {
    var send = function () {
      var body = Object.assign({ action: action, token: state.token }, payload || {});
      return fetch(API_URL + '?action=' + encodeURIComponent(action), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-TKT-TOKEN': state.token
        },
        body: JSON.stringify(body)
      }).then(function (resp) {
        return resp.text().then(function (txt) {
          var res = null;
          try { res = JSON.parse(txt); } catch (e) { res = null; }
          if (res && res.token) state.token = res.token;
          return { status: resp.status, ok: resp.ok, data: res };
        });
      });
    };

    if (!state.token) {
      return loadQueue().then(function () {
        if (!state.token) {
          return { status: 503, ok: false, data: { ok: false, message: isId ? 'Server antrean belum siap.' : 'Queue server unavailable.' } };
        }
        return send();
      });
    }
    return send();
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (state.busy) return;
    hideAlert();

    var nama = nameInput.value.trim();
    var size = Number(sizeInput.value);

    if (!nama) {
      showAlert(isId ? 'Nama pendaftar utama wajib diisi.' : 'Primary registrant name is required.', false);
      return;
    }
    if (!Number.isInteger(size) || size < 1) {
      showAlert(isId ? 'Jumlah orang minimal 1 orang.' : 'Group size must be at least 1 person.', false);
      return;
    }
    if (size > MAX_PEOPLE) {
      showAlert(isId
        ? 'Transaksi ditolak! 1x transaksi maksimal hanya untuk 3 orang.'
        : 'Rejected! Maximum 3 people allowed per transaction.', false);
      return;
    }

    state.busy = true;
    submitBtn.disabled = true;

    postAction('register', { leader_name: nama, group_size: size })
      .then(function (resp) {
        var res = resp && resp.data;
        if (!resp.ok || !res || !res.ok) {
          showAlert((res && res.message) || (isId ? 'Gagal mendaftar antrean.' : 'Registration rejected.'), false);
          return;
        }
        showAlert(res.message || (isId ? 'Tiket terbit!' : 'Ticket issued!'), true);
        if (res.data) renderTable(res.data);
        form.reset();
        sizeInput.value = '1';
        if (window.TktAnalytics) {
          window.TktAnalytics.track('tool_calculate', { action: 'group_queue_register', group_size: size });
        }
      })
      .catch(function () {
        showAlert(isId ? 'Gagal terhubung ke server antrean.' : 'Network error reaching queue API.', false);
      })
      .finally(function () {
        state.busy = false;
        submitBtn.disabled = false;
      });
  });

  if (resetBtn) {
    resetBtn.addEventListener('click', function () {
      var confirmMsg = isId ? 'Reset semua data antrean kelompok?' : 'Reset all issued group tickets?';
      if (!window.confirm(confirmMsg)) return;
      hideAlert();
      resetBtn.disabled = true;

      postAction('reset', {})
        .then(function (resp) {
          var res = resp && resp.data;
          if (res && res.ok) {
            showAlert(res.message || (isId ? 'Antrean direset.' : 'Queue reset.'), true);
            if (res.data) renderTable(res.data);
          } else {
            showAlert((res && res.message) || (isId ? 'Gagal mereset antrean.' : 'Reset failed.'), false);
          }
        })
        .catch(function () {
          showAlert(isId ? 'Gagal terhubung ke server.' : 'Network error.', false);
        })
        .finally(function () {
          resetBtn.disabled = false;
        });
    });
  }

  loadQueue();
})();
