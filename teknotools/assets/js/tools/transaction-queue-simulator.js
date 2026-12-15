/**
 * Tool #9 Logic: Live FIFO Transaction Queue Simulator (Hybrid PHP 8.3 flock API)
 * Ported cleanly from queuepunyanuel with strict textContent (zero innerHTML XSS).
 */
(function () {
  'use strict';

  var rootEl = document.getElementById('tkt-queue-tool');
  var joinForm = document.getElementById('q-join-form');
  if (!rootEl || !joinForm) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var API_URL = '/teknotools/api/queue.php';
  var POLL_INTERVAL_MS = 2000;

  function getClientId() {
    try {
      var id = window.sessionStorage.getItem('tkt_queue_client_id');
      if (!id) {
        id = 'cli_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 8);
        window.sessionStorage.setItem('tkt_queue_client_id', id);
      }
      return id;
    } catch (e) {
      return 'cli_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 8);
    }
  }

  var clientId = getClientId();
  var state = {
    token: '',
    lastStatus: 'idle',
    remainingSec: 0,
    isBusy: false
  };

  var alertBox = document.getElementById('q-alert-box');
  var viewIdle = document.getElementById('q-view-idle');
  var viewWaiting = document.getElementById('q-view-waiting');
  var viewActive = document.getElementById('q-view-active');

  var statActive = document.getElementById('q-stat-active');
  var statMax = document.getElementById('q-stat-max');
  var statWaiting = document.getElementById('q-stat-waiting');

  var userNameInput = document.getElementById('q-user-name');
  var joinBtn = document.getElementById('q-join-btn');
  var txForm = document.getElementById('q-tx-form');
  var txItemInput = document.getElementById('q-tx-item');
  var txQtyInput = document.getElementById('q-tx-qty');
  var completeBtn = document.getElementById('q-complete-btn');

  var waitTicket = document.getElementById('q-wait-ticket');
  var waitPosition = document.getElementById('q-wait-position');
  var waitName = document.getElementById('q-wait-name');
  var waitAhead = document.getElementById('q-wait-ahead');

  var activeSlot = document.getElementById('q-active-slot');
  var activeTimer = document.getElementById('q-active-timer');
  var activeName = document.getElementById('q-active-name');
  var activeTicket = document.getElementById('q-active-ticket');

  var activeSlotsList = document.getElementById('q-active-slots-list');
  var waitingList = document.getElementById('q-waiting-list');
  var completedList = document.getElementById('q-completed-list');

  var btnCancelWait = document.getElementById('q-btn-cancel-wait');
  var btnCancelActive = document.getElementById('q-btn-cancel-active');
  var btnReset = document.getElementById('q-btn-reset');

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function formatSeconds(sec) {
    var s = Math.max(0, Math.floor(Number(sec) || 0));
    var m = Math.floor(s / 60);
    var r = s % 60;
    return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
  }

  function showAlert(message, type) {
    if (!message || !alertBox) return;
    var base = 'rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold ';
    if (type === 'success') {
      alertBox.className = base + 'border-emerald-200 dark:border-emerald-900 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300';
    } else if (type === 'error') {
      alertBox.className = base + 'border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300';
    } else {
      alertBox.className = base + 'border-blue-200 dark:border-blue-900 bg-blue-50 dark:bg-blue-950/40 text-blue-800 dark:text-blue-300';
    }
    alertBox.textContent = String(message);
  }

  function hideAlert() {
    if (!alertBox) return;
    alertBox.classList.add('hidden');
    alertBox.textContent = '';
  }

  function bootstrapQueue() {
    return fetch(API_URL + '?action=bootstrap&client_id=' + encodeURIComponent(clientId), {
      method: 'GET',
      credentials: 'same-origin'
    })
      .then(function (resp) {
        return resp.text().then(function (txt) {
          var data = null;
          try { data = JSON.parse(txt); } catch (e) { data = null; }
          if (data && data.token) state.token = data.token;
          if (data && data.ok && data.data) renderSnapshot(data.data);
          return data;
        });
      })
      .catch(function () {
        return null;
      });
  }

  function postAction(action, payload) {
    var executePost = function () {
      var body = Object.assign({ action: action, client_id: clientId, token: state.token }, payload || {});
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
          var data = null;
          try { data = JSON.parse(txt); } catch (e) { data = null; }
          if (data && data.token) state.token = data.token;
          return { status: resp.status, ok: resp.ok, data: data };
        });
      });
    };

    if (!state.token) {
      return bootstrapQueue().then(function () {
        if (!state.token) {
          return {
            status: 503,
            ok: false,
            data: { ok: false, message: isId ? 'Gagal menghubungi gateway antrean.' : 'Queue gateway unreachable.' }
          };
        }
        return executePost();
      });
    }
    return executePost();
  }

  function renderSnapshot(data) {
    if (!data) return;

    statActive.textContent = String(data.active_count || 0);
    statMax.textContent = String(data.max_active || 3);
    statWaiting.textContent = String(data.waiting_count || 0);

    if (state.lastStatus === 'waiting' && data.my_status === 'active') {
      showAlert(isId
        ? 'Giliran Anda tiba! Anda sekarang masuk ke form transaksi aktif.'
        : 'It is your turn! You have advanced to an active checkout slot.', 'success');
    }
    state.lastStatus = data.my_status || 'idle';

    viewIdle.classList.toggle('hidden', data.my_status !== 'idle');
    viewWaiting.classList.toggle('hidden', data.my_status !== 'waiting');
    viewActive.classList.toggle('hidden', data.my_status !== 'active');

    if (data.my_status === 'waiting' && data.my_data) {
      waitTicket.textContent = data.my_data.ticket_no || 'A-000';
      waitPosition.textContent = '#' + String(data.my_data.queue_position || 1);
      waitName.textContent = data.my_data.name || '-';
      waitAhead.textContent = String(data.my_data.people_ahead || 0);
    }

    if (data.my_status === 'active' && data.my_data) {
      state.remainingSec = Number(data.my_data.remaining_seconds || 0);
      activeSlot.textContent = String(data.my_data.slot_number || 1);
      activeTimer.textContent = formatSeconds(state.remainingSec);
      activeName.textContent = data.my_data.name || '-';
      activeTicket.textContent = data.my_data.ticket_no || 'A-001';
    } else {
      state.remainingSec = 0;
    }

    // 1. Render 3 Active Slots (Strict DOM createElement, zero innerHTML)
    activeSlotsList.textContent = '';
    var maxSlots = Number(data.max_active || 3);
    var activeList = Array.isArray(data.active_list) ? data.active_list : [];

    for (var i = 0; i < maxSlots; i++) {
      var u = activeList[i];
      if (u) {
        var rowCls = 'flex items-center justify-between gap-2 rounded-xl border px-3 py-2.5 text-xs ' +
          (u.is_me
            ? 'border-brand-400 dark:border-brand-700 bg-brand-50/70 dark:bg-brand-950/30'
            : 'border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/50 dark:bg-emerald-950/20');
        var row = el('div', rowCls);

        var left = el('div', 'flex flex-wrap items-center gap-1.5 min-w-0');
        left.appendChild(el('strong', 'text-slate-900 dark:text-white', 'Slot ' + (i + 1) + ':'));
        left.appendChild(el('span', 'font-semibold text-slate-800 dark:text-slate-200 truncate', u.name || '-'));
        left.appendChild(el('span', 'px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300', u.ticket_no || ''));
        if (u.is_me) {
          left.appendChild(el('span', 'px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-brand-600 text-white', isId ? 'Anda' : 'You'));
        }

        row.appendChild(left);
        row.appendChild(el('span', 'font-mono font-bold text-slate-700 dark:text-slate-300 flex-shrink-0', formatSeconds(u.remaining_seconds)));
        activeSlotsList.appendChild(row);
      } else {
        var emptyRow = el('div', 'flex items-center justify-between gap-2 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 px-3 py-2.5 text-xs text-slate-500 dark:text-slate-400');
        emptyRow.appendChild(el('span', '', 'Slot ' + (i + 1) + ': ' + (isId ? 'Kosong (Tersedia)' : 'Open (Available)')));
        emptyRow.appendChild(el('span', 'font-mono', '--:--'));
        activeSlotsList.appendChild(emptyRow);
      }
    }

    // 2. Render FIFO Waiting List
    waitingList.textContent = '';
    var waitArr = Array.isArray(data.waiting_list) ? data.waiting_list : [];
    if (waitArr.length === 0) {
      waitingList.appendChild(el('li', 'text-slate-500 dark:text-slate-400 italic py-1', isId ? 'Belum ada yang mengantre.' : 'Waiting room is currently empty.'));
    } else {
      waitArr.forEach(function (w) {
        var liCls = 'flex items-center justify-between gap-2 rounded-xl border px-3 py-2 ' +
          (w.is_me
            ? 'border-brand-400 dark:border-brand-700 bg-brand-50/70 dark:bg-brand-950/30'
            : 'border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-card/50');
        var li = el('li', liCls);
        var info = el('div', 'flex flex-wrap items-center gap-1.5 min-w-0');
        info.appendChild(el('strong', 'font-mono text-brand-600 dark:text-brand-400', '#' + String(w.position || 1)));
        info.appendChild(el('span', 'font-semibold text-slate-800 dark:text-slate-200 truncate', w.name || '-'));
        if (w.is_me) {
          info.appendChild(el('span', 'px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-brand-600 text-white', isId ? 'Anda' : 'You'));
        }
        li.appendChild(info);
        li.appendChild(el('span', 'px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 flex-shrink-0', w.ticket_no || ''));
        waitingList.appendChild(li);
      });
    }

    // 3. Render Recent Completed Log
    completedList.textContent = '';
    var compArr = Array.isArray(data.recent_completed) ? data.recent_completed : [];
    if (compArr.length === 0) {
      completedList.appendChild(el('li', 'text-slate-500 dark:text-slate-400 italic py-1', isId ? 'Belum ada transaksi selesai.' : 'No completed transactions yet.'));
    } else {
      compArr.forEach(function (tx) {
        var li = el('li', 'flex items-center justify-between gap-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-card/50 px-3 py-2');
        var left = el('div', 'min-w-0 space-y-0.5');
        var topLine = el('div', 'flex items-center gap-1.5 min-w-0');
        topLine.appendChild(el('strong', 'text-slate-900 dark:text-white truncate', tx.name || '-'));
        topLine.appendChild(el('span', 'font-mono text-[11px] text-slate-500 dark:text-slate-400', '(' + (tx.ticket_no || '') + ')'));
        left.appendChild(topLine);
        left.appendChild(el('p', 'text-[11px] text-slate-600 dark:text-slate-300 truncate', (tx.item || '-') + ' × ' + String(tx.qty || 1)));
        li.appendChild(left);
        li.appendChild(el('span', 'px-2 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900 flex-shrink-0', tx.completed_at || ''));
        completedList.appendChild(li);
      });
    }
  }

  function refreshStatus() {
    postAction('status', {})
      .then(function (res) {
        if (res && res.data && res.data.ok && res.data.data) {
          renderSnapshot(res.data.data);
        }
      })
      .catch(function () {});
  }

  joinForm.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (state.isBusy) return;
    hideAlert();
    var name = userNameInput.value.trim();
    if (!name) return;

    state.isBusy = true;
    joinBtn.disabled = true;

    postAction('join', { name: name })
      .then(function (res) {
        var d = res && res.data;
        if (d && d.ok) {
          var isAct = d.data && d.data.my_status === 'active';
          showAlert(d.message || (isId ? 'Berhasil masuk antrean.' : 'Joined queue.'), isAct ? 'success' : 'info');
          if (d.data) renderSnapshot(d.data);
          if (window.TktAnalytics) {
            window.TktAnalytics.track('tool_calculate', { action: 'queue_join', assigned_status: isAct ? 'active' : 'waiting' });
          }
        } else {
          showAlert((d && d.message) || (isId ? 'Gagal masuk antrean.' : 'Failed to join queue.'), 'error');
        }
      })
      .catch(function () {
        showAlert(isId ? 'Koneksi ke server antrean gagal.' : 'Unable to reach queue API.', 'error');
      })
      .finally(function () {
        state.isBusy = false;
        joinBtn.disabled = false;
      });
  });

  txForm.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (state.isBusy) return;
    state.isBusy = true;
    completeBtn.disabled = true;

    postAction('complete', {
      item: txItemInput.value,
      qty: Number(txQtyInput.value) || 1
    })
      .then(function (res) {
        var d = res && res.data;
        if (d && d.ok) {
          showAlert(d.message || (isId ? 'Transaksi selesai!' : 'Transaction completed!'), 'success');
          txQtyInput.value = '1';
          if (window.TktAnalytics) {
            window.TktAnalytics.track('tool_calculate', { action: 'queue_complete', ticket_no: d.ticket_no || '' });
          }
        } else {
          showAlert((d && d.message) || (isId ? 'Transaksi ditolak.' : 'Transaction rejected.'), 'error');
        }
        if (d && d.data) renderSnapshot(d.data);
      })
      .catch(function () {
        showAlert(isId ? 'Gagal menyelesaikan transaksi.' : 'Failed to complete transaction.', 'error');
      })
      .finally(function () {
        state.isBusy = false;
        completeBtn.disabled = false;
      });
  });

  function handleLeave() {
    postAction('leave', {})
      .then(function (res) {
        var d = res && res.data;
        if (d) {
          showAlert(d.message || (isId ? 'Keluar dari antrean.' : 'Left queue.'), 'info');
          if (d.data) renderSnapshot(d.data);
        }
      })
      .catch(function () {});
  }

  if (btnCancelWait) btnCancelWait.addEventListener('click', handleLeave);
  if (btnCancelActive) btnCancelActive.addEventListener('click', handleLeave);

  if (btnReset) {
    btnReset.addEventListener('click', function () {
      var confirmMsg = isId
        ? 'Reset seluruh antrean aktif, daftar tunggu, dan riwayat demo?'
        : 'Reset all active slots, waiting room, and demo history?';
      if (!window.confirm(confirmMsg)) return;
      postAction('reset', {})
        .then(function (res) {
          var d = res && res.data;
          if (d) {
            showAlert(d.message || (isId ? 'Antrean di-reset.' : 'Queue reset.'), d.ok ? 'info' : 'error');
            if (d.data) renderSnapshot(d.data);
          }
        })
        .catch(function () {});
    });
  }

  // Init bootstrap + 2s server heartbeat poll + smooth 1s local countdown
  bootstrapQueue();
  setInterval(refreshStatus, POLL_INTERVAL_MS);
  setInterval(function () {
    if (state.lastStatus === 'active' && state.remainingSec > 0 && activeTimer) {
      state.remainingSec = Math.max(0, state.remainingSec - 1);
      activeTimer.textContent = formatSeconds(state.remainingSec);
    }
  }, 1000);
})();
