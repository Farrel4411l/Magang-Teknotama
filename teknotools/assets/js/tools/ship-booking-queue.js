/**
 * Tool #12 Logic: Ship Booking Queue & Admin Approval Simulator
 * Ported & hardened from punyaguafarrel (0 innerHTML XSS, stateless HMAC admin token).
 */
(function () {
  'use strict';

  var rootEl = document.getElementById('tkt-ship-tool');
  var bookForm = document.getElementById('ship-book-form');
  if (!rootEl || !bookForm) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var API_URL = '/teknotools/api/ship-queue.php';
  var POLL_MS = 2000;

  function loadSession(key, maker) {
    try {
      var val = window.sessionStorage.getItem(key);
      if (!val && maker) {
        val = maker();
        window.sessionStorage.setItem(key, val);
      }
      return val || '';
    } catch (e) {
      return maker ? maker() : '';
    }
  }

  var clientId = loadSession('tkt_ship_client_id', function () {
    return 'ship_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 8);
  });

  var state = {
    token: '',
    adminToken: loadSession('tkt_ship_adm_tok'),
    panel: 'visitor',
    busy: false
  };

  var alertBox = document.getElementById('ship-alert');
  var panelBtns = document.querySelectorAll('[data-ship-panel]');
  var visitorPanel = document.getElementById('ship-panel-visitor');
  var adminPanel = document.getElementById('ship-panel-admin');
  var statusCard = document.getElementById('ship-status-card');
  var statusBadge = document.getElementById('ship-status-badge');
  var statusDesc = document.getElementById('ship-status-desc');
  var statusMeta = document.getElementById('ship-status-meta');
  var cancelBtn = document.getElementById('ship-cancel-btn');

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function formatRp(num) {
    return 'Rp ' + Math.round(Number(num) || 0).toLocaleString('id-ID');
  }

  function showAlert(msg, type) {
    if (!alertBox || !msg) return;
    var base = 'rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold ';
    if (type === 'success') {
      alertBox.className = base + 'border-emerald-200 dark:border-emerald-900 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300';
    } else if (type === 'error') {
      alertBox.className = base + 'border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300';
    } else {
      alertBox.className = base + 'border-blue-200 dark:border-blue-900 bg-blue-50 dark:bg-blue-950/40 text-blue-800 dark:text-blue-300';
    }
    alertBox.textContent = String(msg);
  }

  function bootstrapApi() {
    return fetch(API_URL + '?action=bootstrap&client_id=' + encodeURIComponent(clientId), {
      method: 'GET',
      credentials: 'same-origin'
    })
      .then(function (resp) {
        return resp.text().then(function (txt) {
          var data = null;
          try { data = JSON.parse(txt); } catch (e) { data = null; }
          if (data && data.token) state.token = data.token;
          if (data && data.ok && data.data) renderVisitor(data.data);
          return data;
        });
      })
      .catch(function () { return null; });
  }

  function postAction(action, payload) {
    var run = function () {
      var body = Object.assign({
        action: action,
        client_id: clientId,
        token: state.token,
        admin_token: state.adminToken
      }, payload || {});
      return fetch(API_URL + '?action=' + encodeURIComponent(action), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-TKT-TOKEN': state.token,
          'X-TKT-ADMIN-TOKEN': state.adminToken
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
      return bootstrapApi().then(function () {
        if (!state.token) return { status: 503, ok: false, data: null };
        return run();
      });
    }
    return run();
  }

  function renderVisitor(data) {
    if (!data) return;
    var st = data.my_status || 'idle';
    if (st === 'idle') {
      statusCard.classList.add('hidden');
      bookForm.classList.remove('hidden');
      return;
    }

    var b = data.my_booking || {};
    statusCard.classList.remove('hidden');
    bookForm.classList.toggle('hidden', st === 'active' || st === 'waiting');

    if (st === 'active') {
      statusBadge.className = 'px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
      statusBadge.textContent = (isId ? 'Loket ' : 'Counter ') + (b.slot || 1) + ' — ' + (isId ? 'Menunggu Approval Admin' : 'Awaiting Admin Approval');
      statusDesc.textContent = isId
        ? 'Pesanan Anda sedang berada di loket aktif. Tetap di halaman ini hingga Admin menekan Approve.'
        : 'Your booking is at an active counter waiting for Admin approval.';
      cancelBtn.classList.remove('hidden');
    } else if (st === 'waiting') {
      statusBadge.className = 'px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
      statusBadge.textContent = isId ? 'Dalam Ruang Tunggu FIFO' : 'In FIFO Waiting Room';
      statusDesc.textContent = isId
        ? 'Kedua loket sedang penuh (2/2). Nomor urut disembunyikan demi privasi; Anda otomatis naik saat loket kosong.'
        : 'Both counters are busy (2/2). Queue numbers are redacted for privacy; you will advance automatically.';
      cancelBtn.classList.remove('hidden');
    } else if (st === 'approved') {
      statusBadge.className = 'px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-600 text-white';
      statusBadge.textContent = (isId ? 'Disetujui Admin: ' : 'Admin Approved: ') + (b.ticket_code || '');
      statusDesc.textContent = isId ? 'Tiket kapal Anda telah disetujui dan diterbitkan oleh Admin.' : 'Your ship ticket has been approved by Admin.';
      cancelBtn.classList.add('hidden');
    } else {
      statusBadge.className = 'px-3 py-1 rounded-full text-xs font-extrabold bg-red-600 text-white';
      statusBadge.textContent = isId ? 'Pesanan Dibatalkan / Ditolak' : 'Booking Rejected';
      statusDesc.textContent = isId ? 'Pesanan ini ditolak atau dibatalkan.' : 'This booking was rejected.';
      cancelBtn.classList.add('hidden');
    }

    statusMeta.textContent = (b.ship_name || '-') + ' (' + (b.route || '-') + ') • ' +
      String(b.passengers || 1) + (isId ? ' penumpang • ' : ' pax • ') + formatRp(b.total_idr || 0);
  }

  function renderAdmin(data) {
    if (!data) return;
    var actEl = document.getElementById('ship-adm-active-list');
    var waitEl = document.getElementById('ship-adm-waiting-list');
    if (actEl) {
      actEl.textContent = '';
      var arr = data.active_list || [];
      if (arr.length === 0) {
        actEl.appendChild(el('p', 'text-slate-500 italic', isId ? 'Kedua loket kosong.' : 'Both counters open.'));
      } else {
        arr.forEach(function (u) {
          var box = el('div', 'rounded-xl border border-slate-200 dark:border-slate-800 p-3 space-y-2');
          box.appendChild(el('p', 'font-extrabold text-slate-900 dark:text-white',
            'Loket ' + u.slot + ': ' + u.buyer_name + ' (' + u.ticket_code + ')'));
          box.appendChild(el('p', 'text-slate-600 dark:text-slate-300',
            u.ship_name + ' • ' + u.passengers + ' pax • ' + formatRp(u.total_idr) + ' • ' + u.payment));
          var btns = el('div', 'flex gap-2');
          var appBtn = el('button', 'px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs', isId ? 'Approve Pembelian' : 'Approve');
          appBtn.type = 'button';
          appBtn.addEventListener('click', function () {
            postAction('admin_approve', { target_client_id: u.client_id }).then(function (r) {
              if (r && r.data && r.data.data) {
                showAlert(r.data.message, 'success');
                renderAdmin(r.data.data);
              }
            });
          });
          var rejBtn = el('button', 'px-3 py-1.5 rounded-lg border border-red-300 text-red-600 font-bold text-xs', isId ? 'Tolak' : 'Reject');
          rejBtn.type = 'button';
          rejBtn.addEventListener('click', function () {
            postAction('admin_reject', { target_client_id: u.client_id }).then(function (r) {
              if (r && r.data && r.data.data) {
                showAlert(r.data.message, 'info');
                renderAdmin(r.data.data);
              }
            });
          });
          btns.appendChild(appBtn);
          btns.appendChild(rejBtn);
          box.appendChild(btns);
          actEl.appendChild(box);
        });
      }
    }

    if (waitEl) {
      waitEl.textContent = '';
      var wArr = data.waiting_list || [];
      if (wArr.length === 0) {
        waitEl.appendChild(el('p', 'text-slate-500 italic', isId ? 'Tidak ada antrean tunggu.' : 'Waiting room empty.'));
      } else {
        wArr.forEach(function (w) {
          var row = el('div', 'rounded-xl border border-slate-200 dark:border-slate-800 px-3 py-2 flex items-center justify-between gap-2');
          row.appendChild(el('span', 'font-semibold truncate', '#' + w.position + ' ' + w.buyer_name + ' (' + w.ticket_code + ')'));
          row.appendChild(el('span', 'font-mono text-slate-500 flex-shrink-0', w.passengers + ' pax'));
          waitEl.appendChild(row);
        });
      }
    }
  }

  function syncAdminUi() {
    var authed = !!state.adminToken;
    document.getElementById('ship-adm-login-box').classList.toggle('hidden', authed);
    document.getElementById('ship-adm-dashboard').classList.toggle('hidden', !authed);
    if (authed) {
      postAction('admin_status', {}).then(function (r) {
        if (r && r.status === 401) {
          state.adminToken = '';
          try { window.sessionStorage.removeItem('tkt_ship_adm_tok'); } catch (e) {}
          syncAdminUi();
        } else if (r && r.data && r.data.ok && r.data.data) {
          renderAdmin(r.data.data);
        }
      });
    }
  }

  panelBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var p = btn.getAttribute('data-ship-panel');
      state.panel = p;
      panelBtns.forEach(function (b) {
        var act = b.getAttribute('data-ship-panel') === p;
        b.setAttribute('aria-selected', act ? 'true' : 'false');
        b.className = act
          ? 'ship-panel-btn min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-bold bg-brand-600 text-white'
          : 'ship-panel-btn min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200';
      });
      visitorPanel.classList.toggle('hidden', p !== 'visitor');
      adminPanel.classList.toggle('hidden', p !== 'admin');
      if (p === 'admin') syncAdminUi();
    });
  });

  bookForm.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (state.busy) return;
    state.busy = true;
    postAction('enqueue', {
      buyer_name: document.getElementById('ship-buyer-name').value.trim(),
      ship_id: document.getElementById('ship-select').value,
      passengers: Number(document.getElementById('ship-passengers').value) || 1,
      payment: document.getElementById('ship-payment').value
    }).then(function (r) {
      if (r && r.data) {
        showAlert(r.data.message, r.data.ok ? 'success' : 'error');
        if (r.data.data) renderVisitor(r.data.data);
        if (r.data.ok && window.TktAnalytics) window.TktAnalytics.track('tool_calculate', { action: 'ship_enqueue' });
      }
    }).finally(function () {
      state.busy = false;
    });
  });

  if (cancelBtn) {
    cancelBtn.addEventListener('click', function () {
      postAction('cancel', {}).then(function (r) {
        if (r && r.data) {
          showAlert(r.data.message, 'info');
          if (r.data.data) renderVisitor(r.data.data);
        }
      });
    });
  }

  document.getElementById('ship-adm-login-form').addEventListener('submit', function (ev) {
    ev.preventDefault();
    postAction('admin_login', { pin: document.getElementById('ship-adm-pin').value }).then(function (r) {
      if (r && r.data && r.data.ok && r.data.admin_token) {
        state.adminToken = r.data.admin_token;
        try { window.sessionStorage.setItem('tkt_ship_adm_tok', state.adminToken); } catch (e) {}
        document.getElementById('ship-adm-pin').value = '';
        showAlert(r.data.message, 'success');
        syncAdminUi();
      } else {
        showAlert((r && r.data && r.data.message) || 'Invalid PIN.', 'error');
      }
    });
  });

  document.getElementById('ship-adm-reset-btn').addEventListener('click', function () {
    postAction('admin_reset', {}).then(function (r) {
      if (r && r.data && r.data.data) {
        showAlert(r.data.message, 'info');
        renderAdmin(r.data.data);
      }
    });
  });

  bootstrapApi();
  setInterval(function () {
    if (state.panel === 'admin' && state.adminToken) {
      postAction('admin_status', {}).then(function (r) {
        if (r && r.data && r.data.ok && r.data.data) renderAdmin(r.data.data);
      });
    } else {
      postAction('status', {}).then(function (r) {
        if (r && r.data && r.data.ok && r.data.data) renderVisitor(r.data.data);
      });
    }
  }, POLL_MS);
})();
