/**
 * Tool #10 Logic: Co-Working Desk Booking Queue Simulator
 * Ported & hardened from coworking-queuepunyaclau (0 innerHTML, 0 eval, HMAC + Same-Origin).
 */
(function () {
  'use strict';

  var rootEl = document.getElementById('tkt-cw-tool');
  var tablesGrid = document.getElementById('cw-tables-grid');
  if (!rootEl || !tablesGrid) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var API_URL = '/teknotools/api/coworking-queue.php';
  var POLL_MS = 1500;

  function loadSession(key, maker) {
    try {
      var val = window.sessionStorage.getItem(key);
      if (!val) {
        val = maker();
        window.sessionStorage.setItem(key, val);
      }
      return val;
    } catch (e) {
      return maker();
    }
  }

  var randomNum = Math.floor(100 + Math.random() * 900);
  var userId = loadSession('tkt_cw_uid', function () {
    return 'cw_' + Date.now().toString(36) + '_' + randomNum;
  });
  var userName = loadSession('tkt_cw_uname', function () {
    return (isId ? 'Peserta #' : 'Guest #') + randomNum;
  });

  var state = {
    token: '',
    status: 'waiting'
  };

  var userLabelEl = document.getElementById('cw-user-label');
  var nameForm = document.getElementById('cw-name-form');
  var nameInput = document.getElementById('cw-name-input');
  var leaveBtn = document.getElementById('cw-leave-btn');
  var admLoginForm = document.getElementById('cw-adm-login-form');
  var admPinInput = document.getElementById('cw-adm-pin');
  var admPanel = document.getElementById('cw-adm-panel');
  var resetBtn = document.getElementById('cw-reset-btn');
  var adminToken = sessionStorage.getItem('tkt_cw_adm_tok') || '';
  var statusBanner = document.getElementById('cw-status-banner');
  var feedbackBox = document.getElementById('cw-feedback-box');
  var freeCountEl = document.getElementById('cw-free-count');
  var activeCountEl = document.getElementById('cw-active-count');
  var queueCountEl = document.getElementById('cw-queue-count');
  var activeListEl = document.getElementById('cw-active-list');
  var queueListEl = document.getElementById('cw-queue-list');

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function syncUserBadge() {
    if (userLabelEl) {
      userLabelEl.textContent = (isId ? 'Sesi Anda: ' : 'Session: ') + userName;
    }
    if (nameInput && document.activeElement !== nameInput) {
      nameInput.value = userName;
    }
  }
  syncUserBadge();

  function showFeedback(msg, isErr) {
    if (!feedbackBox || !msg) return;
    feedbackBox.className = 'rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold ' +
      (isErr
        ? 'border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300'
        : 'border-emerald-200 dark:border-emerald-900 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300');
    feedbackBox.textContent = String(msg);
  }

  function bootstrapApi() {
    return fetch(API_URL + '?action=bootstrap&user_id=' + encodeURIComponent(userId), {
      method: 'GET',
      credentials: 'same-origin'
    })
      .then(function (resp) {
        return resp.text().then(function (txt) {
          var data = null;
          try { data = JSON.parse(txt); } catch (e) { data = null; }
          if (data && data.token) state.token = data.token;
          return data;
        });
      })
      .catch(function () { return null; });
  }

  function syncQueue(action, extra) {
    var runPost = function () {
      var payload = Object.assign({
        action: action || 'heartbeat',
        user_id: userId,
        name: userName,
        token: state.token
      }, extra || {});

      return fetch(API_URL + '?action=' + encodeURIComponent(payload.action), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-TKT-TOKEN': state.token,
          'X-TKT-ADMIN-TOKEN': adminToken
        },
        body: JSON.stringify(payload)
      }).then(function (resp) {
        return resp.text().then(function (txt) {
          var res = null;
          try { res = JSON.parse(txt); } catch (e) { res = null; }
          if (res && res.token) state.token = res.token;
          if (res && res.data) renderUI(res.data);
          if (res && res.message) {
            showFeedback(res.message, !res.ok);
          }
          return res;
        });
      }).catch(function () { return null; });
    };

    if (!state.token) {
      return bootstrapApi().then(function () {
        if (!state.token) return null;
        return runPost();
      });
    }
    return runPost();
  }

  function renderUI(data) {
    if (!data) return;
    state.status = data.status || 'waiting';

    // Banner giliran vs waiting room (Strict textContent, 0 innerHTML)
    statusBanner.textContent = '';
    if (data.status === 'active') {
      statusBanner.className = 'rounded-2xl border border-emerald-300 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/35 px-4 py-3.5 text-xs sm:text-sm text-emerald-900 dark:text-emerald-200 space-y-1';
      statusBanner.appendChild(el('p', 'font-extrabold', isId
        ? 'GILIRAN ANDA MEMILIH! Anda masuk 3 besar pengguna aktif.'
        : 'YOUR TURN! You hold one of the 3 active booking slots.'));
      var pSub = el('p', 'font-medium');
      pSub.appendChild(document.createTextNode(isId ? 'Sisa waktu memilih: ' : 'Time left to claim a desk: '));
      pSub.appendChild(el('strong', 'font-mono', String(data.remaining_seconds || 0) + (isId ? ' detik' : 's')));
      statusBanner.appendChild(pSub);
    } else {
      statusBanner.className = 'rounded-2xl border border-amber-200 dark:border-amber-900/60 bg-amber-50 dark:bg-amber-950/30 px-4 py-3.5 text-xs sm:text-sm text-amber-900 dark:text-amber-200 space-y-1';
      var qPos = data.queue_position ? ('#' + data.queue_position) : '-';
      statusBanner.appendChild(el('p', 'font-extrabold', isId
        ? 'RUANG PILIH PENUH (3/3 sedang memilih). Posisi Antrean Anda: ' + qPos
        : 'ALL 3 SELECTOR SLOTS BUSY. Your Waiting Position: ' + qPos));
      statusBanner.appendChild(el('p', 'font-medium', isId
        ? 'Harap tunggu hingga pengguna aktif selesai booking meja atau timeout 30 detik.'
        : 'Wait briefly while active users book or hit the 30-second timeout.'));
    }

    // 10 Focus Desks
    tablesGrid.textContent = '';
    var tables = Array.isArray(data.tables) ? data.tables : [];
    var availableCount = 0;

    tables.forEach(function (table) {
      var isBooked = table.booked_by !== null && table.booked_by !== undefined;
      if (!isBooked) availableCount++;
      var canClick = (data.status === 'active') && !isBooked;

      var card = el('div', 'rounded-xl border p-3 text-center flex flex-col justify-between gap-2 ' +
        (isBooked
          ? 'border-slate-200 dark:border-slate-800 bg-slate-100/80 dark:bg-tech-card/40 text-slate-500 dark:text-slate-400'
          : 'border-slate-300 dark:border-slate-700 bg-white dark:bg-tech-card'));

      var top = el('div', 'space-y-1');
      top.appendChild(el('p', 'text-xs font-extrabold text-slate-900 dark:text-white', table.name || ('Desk #' + table.id)));
      var holderP = el('p', 'text-[11px] leading-snug break-words');
      if (isBooked) {
        holderP.appendChild(document.createTextNode(isId ? 'Dibooking: ' : 'Booked by: '));
        holderP.appendChild(el('strong', 'text-slate-700 dark:text-slate-200', table.booked_by));
      } else {
        holderP.appendChild(el('span', 'text-emerald-700 dark:text-emerald-400 font-bold', isId ? 'Tersedia' : 'Available'));
      }
      top.appendChild(holderP);
      card.appendChild(top);

      var btn = el('button', 'min-h-[44px] w-full rounded-lg px-2.5 py-2 text-xs font-bold transition-colors ' +
        (canClick
          ? 'bg-brand-600 hover:bg-brand-700 text-white shadow-sm'
          : 'bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400 cursor-not-allowed'),
        isBooked ? (isId ? 'Penuh' : 'Taken') : (data.status === 'active' ? (isId ? 'Booking Meja' : 'Book Desk') : (isId ? 'Menunggu' : 'Queued')));
      btn.type = 'button';
      btn.disabled = !canClick;
      btn.setAttribute('data-cw-book', String(table.id));
      btn.addEventListener('click', function () {
        syncQueue('book', { table_id: table.id }).then(function (r) {
          if (r && r.ok && window.TktAnalytics) {
            window.TktAnalytics.track('tool_calculate', { action: 'coworking_book', table_id: table.id });
          }
        });
      });
      card.appendChild(btn);

      tablesGrid.appendChild(card);
    });

    if (freeCountEl) {
      freeCountEl.textContent = (isId ? 'Tersedia: ' : 'Available: ') + availableCount + ' / ' + tables.length;
    }

    // Active selectors list
    if (activeCountEl) activeCountEl.textContent = String(data.active_count || 0);
    activeListEl.textContent = '';
    var actArr = Array.isArray(data.active_users) ? data.active_users : [];
    if (actArr.length === 0) {
      activeListEl.appendChild(el('span', 'text-slate-500 dark:text-slate-400 italic', isId ? 'Belum ada pengguna aktif' : 'No active selectors'));
    } else {
      actArr.forEach(function (u) {
        var cls = 'px-2.5 py-1 rounded-full font-bold ' +
          (u.is_me
            ? 'bg-brand-600 text-white'
            : 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300');
        activeListEl.appendChild(el('span', cls, (u.name || '-') + ' (' + String(u.remaining_seconds || 0) + 's)'));
      });
    }

    // Waiting queue list
    if (queueCountEl) queueCountEl.textContent = String(data.queue_total || 0);
    queueListEl.textContent = '';
    var qArr = Array.isArray(data.queue_list) ? data.queue_list : [];
    if (qArr.length === 0) {
      queueListEl.appendChild(el('span', 'text-slate-500 dark:text-slate-400 italic', isId ? 'Antrean kosong' : 'Queue empty'));
    } else {
      qArr.forEach(function (q) {
        var cls = 'px-2.5 py-1 rounded-full font-semibold ' +
          (q.is_me
            ? 'bg-amber-600 text-white'
            : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300');
        queueListEl.appendChild(el('span', cls, '#' + String(q.position || 1) + ' ' + (q.name || '-')));
      });
    }
  }

  if (nameForm) {
    nameForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var val = nameInput ? nameInput.value.trim() : '';
      if (!val) return;
      userName = val.slice(0, 32);
      try { window.sessionStorage.setItem('tkt_cw_uname', userName); } catch (e) {}
      syncUserBadge();
      syncQueue('heartbeat');
    });
  }

  if (leaveBtn) {
    leaveBtn.addEventListener('click', function () {
      syncQueue('leave');
    });
  }

  if (adminToken && admLoginForm && admPanel) {
    admLoginForm.classList.add('hidden');
    admPanel.classList.remove('hidden');
  }

  if (admLoginForm) {
    admLoginForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var pinVal = admPinInput ? admPinInput.value : '';
      fetch(API_URL + '?action=admin_login', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-TKT-TOKEN': state.token
        },
        body: JSON.stringify({ action: 'admin_login', pin: pinVal })
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.token) state.token = res.token;
          if (res && res.ok && res.admin_token) {
            adminToken = res.admin_token;
            sessionStorage.setItem('tkt_cw_adm_tok', adminToken);
            admLoginForm.classList.add('hidden');
            if (admPanel) admPanel.classList.remove('hidden');
            showFeedback(isId ? 'Akses admin aktif.' : 'Admin access unlocked.', false);
          } else {
            showFeedback((res && res.message) || 'Invalid PIN', true);
          }
        })
        .catch(function () {
          showFeedback(isId ? 'Gagal memverifikasi PIN admin.' : 'Admin PIN check failed.', true);
        });
    });
  }

  if (resetBtn) {
    resetBtn.addEventListener('click', function () {
      var msg = isId
        ? 'Hapus seluruh data booking & antrean ke 0?'
        : 'Reset all desk bookings & queue data to 0?';
      if (!window.confirm(msg)) return;
      syncQueue('reset');
    });
  }

  syncQueue('heartbeat');
  setInterval(function () {
    syncQueue('heartbeat');
  }, POLL_MS);
})();
