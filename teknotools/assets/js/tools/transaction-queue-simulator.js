/**
 * Tool #9 Logic: Live FIFO Concert Ticketing Queue & Admin Panel
 * Ported & hardened from updated queuepunyanuel (strict textContent, zero innerHTML, HMAC tokens).
 */
(function () {
  'use strict';

  var rootEl = document.getElementById('tkt-queue-tool');
  var joinForm = document.getElementById('q-join-form');
  if (!rootEl || !joinForm) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var API_URL = '/teknotools/api/queue.php';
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

  var clientId = loadSession('tkt_queue_client_id', function () {
    return 'cli_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 8);
  });

  var state = {
    token: '',
    adminToken: loadSession('tkt_queue_adm_tok'),
    panel: 'visitor',
    lastStatus: 'idle',
    remainingSec: 0,
    tickets: [],
    busy: false
  };

  var alertBox = document.getElementById('q-alert-box');
  var panelBtns = document.querySelectorAll('[data-q-panel]');
  var visitorPanel = document.getElementById('q-panel-visitor');
  var adminPanel = document.getElementById('q-panel-admin');

  var statActive = document.getElementById('q-stat-active');
  var statMax = document.getElementById('q-stat-max');
  var statWaiting = document.getElementById('q-stat-waiting');
  var statRemaining = document.getElementById('q-stat-remaining');

  var viewIdle = document.getElementById('q-view-idle');
  var viewWaiting = document.getElementById('q-view-waiting');
  var viewActive = document.getElementById('q-view-active');
  var viewReceipt = document.getElementById('q-view-receipt');

  var userNameInput = document.getElementById('q-user-name');
  var joinBtn = document.getElementById('q-join-btn');
  var txForm = document.getElementById('q-tx-form');
  var txTicketSelect = document.getElementById('q-tx-ticket');
  var txQtyInput = document.getElementById('q-tx-qty');
  var txEmailInput = document.getElementById('q-tx-email');
  var txTotalEl = document.getElementById('q-tx-total');
  var completeBtn = document.getElementById('q-complete-btn');
  var ticketsStockList = document.getElementById('q-tickets-stock-list');

  var admLoginBox = document.getElementById('q-adm-login-box');
  var admDashboard = document.getElementById('q-adm-dashboard');
  var admLoginForm = document.getElementById('q-adm-login-form');
  var admPassInput = document.getElementById('q-adm-password');

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function formatRp(num) {
    return 'Rp ' + Math.round(Number(num) || 0).toLocaleString('id-ID');
  }

  function formatSeconds(sec) {
    var s = Math.max(0, Math.floor(Number(sec) || 0));
    return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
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

  function hideAlert() {
    if (!alertBox) return;
    alertBox.classList.add('hidden');
    alertBox.textContent = '';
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
        if (!state.token) return { status: 503, ok: false, data: { ok: false, message: 'Service unavailable.' } };
        return run();
      });
    }
    return run();
  }

  function updateEstimatedTotal() {
    if (!txTicketSelect || !txQtyInput || !txTotalEl) return;
    var tId = txTicketSelect.value;
    var found = state.tickets.find(function (t) { return t.id === tId; });
    var qty = Math.max(1, Math.min(4, Number(txQtyInput.value) || 1));
    txTotalEl.textContent = formatRp(found ? (found.price * qty) : 0);
  }

  function renderVisitor(data) {
    if (!data) return;
    state.tickets = Array.isArray(data.tickets) ? data.tickets : [];

    statActive.textContent = String(data.active_count || 0);
    statMax.textContent = String(data.max_active || 3);
    statWaiting.textContent = String(data.waiting_count || 0);
    if (statRemaining) statRemaining.textContent = String(data.total_remaining || 0);

    if (state.lastStatus === 'waiting' && data.my_status === 'active') {
      showAlert(isId ? 'Giliran Anda tiba! Masuk ke halaman pembelian tiket.' : 'Your turn! Entered checkout.', 'success');
    }
    state.lastStatus = data.my_status || 'idle';

    var showingReceipt = !viewReceipt.classList.contains('hidden');
    if (!showingReceipt) {
      viewIdle.classList.toggle('hidden', data.my_status !== 'idle');
      viewWaiting.classList.toggle('hidden', data.my_status !== 'waiting');
      viewActive.classList.toggle('hidden', data.my_status !== 'active');
    }

    if (data.my_status === 'waiting' && data.my_data) {
      document.getElementById('q-wait-ticket').textContent = data.my_data.queue_no || 'Q-0001';
      document.getElementById('q-wait-position').textContent = '#' + String(data.my_data.queue_position || 1);
      document.getElementById('q-wait-name').textContent = data.my_data.name || '-';
      document.getElementById('q-wait-ahead').textContent = String(data.my_data.people_ahead || 0);
    }

    if (data.my_status === 'active' && data.my_data) {
      state.remainingSec = Number(data.my_data.remaining_seconds || 0);
      document.getElementById('q-active-slot').textContent = String(data.my_data.slot_number || 1);
      document.getElementById('q-active-timer').textContent = formatSeconds(state.remainingSec);
      document.getElementById('q-active-name').textContent = data.my_data.name || '-';
      document.getElementById('q-active-ticket').textContent = data.my_data.queue_no || 'Q-0001';
    } else {
      state.remainingSec = 0;
    }

    // Update ticket select options without wiping user selection
    if (txTicketSelect) {
      var prevVal = txTicketSelect.value;
      txTicketSelect.textContent = '';
      state.tickets.forEach(function (t) {
        var opt = document.createElement('option');
        opt.value = t.id;
        opt.disabled = !!t.sold_out;
        opt.textContent = t.name + ' — ' + formatRp(t.price) + (t.sold_out ? ' (SOLD OUT)' : ' (' + t.remaining + ')');
        txTicketSelect.appendChild(opt);
      });
      if (prevVal) txTicketSelect.value = prevVal;
      updateEstimatedTotal();
    }

    // Live stock cards
    if (ticketsStockList) {
      ticketsStockList.textContent = '';
      state.tickets.forEach(function (t) {
        var card = el('div', 'rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-card/60 p-3 flex items-center justify-between gap-2');
        var left = el('div', 'min-w-0');
        left.appendChild(el('p', 'text-xs font-extrabold text-slate-900 dark:text-white truncate', t.name));
        left.appendChild(el('p', 'text-[11px] text-slate-500 dark:text-slate-400 truncate', t.section + ' • ' + formatRp(t.price)));
        var badge = el('span', 'px-2.5 py-1 rounded-full text-[11px] font-bold flex-shrink-0 ' +
          (t.sold_out
            ? 'bg-red-100 dark:bg-red-950/60 text-red-700 dark:text-red-300'
            : 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300'),
          t.sold_out ? 'SOLD OUT' : (String(t.remaining) + '/' + String(t.quota)));
        card.appendChild(left);
        card.appendChild(badge);
        ticketsStockList.appendChild(card);
      });
    }
  }

  function renderAdmin(data) {
    if (!data) return;
    var s = data.summary || {};
    document.getElementById('q-adm-kpi-rem').textContent = String(s.total_remaining || 0) + ' / ' + String(s.total_quota || 0);
    document.getElementById('q-adm-kpi-sold').textContent = String(s.total_sold || 0) + ' (' + String(s.total_orders || 0) + ' tx)';
    document.getElementById('q-adm-kpi-rev').textContent = formatRp(s.total_revenue || 0);
    document.getElementById('q-adm-kpi-q').textContent = String(s.active_count || 0) + '/3 • ' + String(s.waiting_count || 0) + ' wait';

    var activeInputTier = document.activeElement && document.activeElement.getAttribute('data-q-quota');
    var tTbody = document.getElementById('q-adm-tickets-tbody');
    if (tTbody && !activeInputTier) {
      tTbody.textContent = '';
      (data.tickets || []).forEach(function (t) {
        var tr = document.createElement('tr');
        tr.appendChild(el('td', 'py-2 pr-2 font-bold text-slate-900 dark:text-white', t.name));
        tr.appendChild(el('td', 'py-2 pr-2 font-mono', String(t.sold)));
        tr.appendChild(el('td', 'py-2 pr-2 font-mono font-bold ' + (t.sold_out ? 'text-red-600' : 'text-emerald-600'), String(t.remaining)));

        var tdQ = document.createElement('td');
        tdQ.className = 'py-2';
        var wrap = el('div', 'flex items-center gap-1.5');
        var inp = document.createElement('input');
        inp.type = 'number';
        inp.min = String(t.sold);
        inp.value = String(t.quota);
        inp.setAttribute('data-q-quota', t.id);
        inp.className = 'tkt-input py-1 px-2 text-xs font-mono w-16';
        var saveBtn = el('button', 'px-2.5 py-1 rounded-lg bg-brand-600 text-white text-[11px] font-bold', isId ? 'Simpan' : 'Save');
        saveBtn.type = 'button';
        saveBtn.addEventListener('click', function () {
          postAction('admin_update_quota', { ticket_id: t.id, quota: Number(inp.value) }).then(function (r) {
            if (r && r.data) {
              showAlert(r.data.message, r.data.ok ? 'success' : 'error');
              if (r.data.data) renderAdmin(r.data.data);
            }
          });
        });
        wrap.appendChild(inp);
        wrap.appendChild(saveBtn);
        tdQ.appendChild(wrap);
        tr.appendChild(tdQ);
        tTbody.appendChild(tr);
      });
    }

    var actEl = document.getElementById('q-adm-active-list');
    if (actEl) {
      actEl.textContent = '';
      var actArr = data.active_list || [];
      if (actArr.length === 0) {
        actEl.appendChild(el('p', 'text-slate-500 italic', isId ? 'Slot aktif kosong.' : 'No active buyers.'));
      } else {
        actArr.forEach(function (u) {
          var row = el('div', 'flex items-center justify-between gap-2 rounded-xl border border-slate-200 dark:border-slate-800 px-3 py-2');
          row.appendChild(el('span', 'font-semibold truncate', 'Slot ' + u.slot + ': ' + u.name + ' (' + u.queue_no + ' • ' + formatSeconds(u.remaining_seconds) + ')'));
          var kBtn = el('button', 'px-2 py-1 rounded-lg border border-red-300 text-red-600 text-[11px] font-bold flex-shrink-0', isId ? 'Keluarkan' : 'Kick');
          kBtn.type = 'button';
          kBtn.addEventListener('click', function () {
            postAction('admin_kick', { target_client_id: u.client_id }).then(function (r) {
              if (r && r.data && r.data.data) renderAdmin(r.data.data);
            });
          });
          row.appendChild(kBtn);
          actEl.appendChild(row);
        });
      }
    }

    var waitEl = document.getElementById('q-adm-waiting-list');
    if (waitEl) {
      waitEl.textContent = '';
      var wArr = data.waiting_list || [];
      if (wArr.length === 0) {
        waitEl.appendChild(el('p', 'text-slate-500 italic', isId ? 'Waiting room kosong.' : 'Waiting room empty.'));
      } else {
        wArr.forEach(function (u) {
          var row = el('div', 'flex items-center justify-between gap-2 rounded-xl border border-slate-200 dark:border-slate-800 px-3 py-2');
          row.appendChild(el('span', 'font-semibold truncate', '#' + u.position + ' ' + u.name + ' (' + u.queue_no + ')'));
          var kBtn = el('button', 'px-2 py-1 rounded-lg border border-red-300 text-red-600 text-[11px] font-bold flex-shrink-0', isId ? 'Hapus' : 'Remove');
          kBtn.type = 'button';
          kBtn.addEventListener('click', function () {
            postAction('admin_kick', { target_client_id: u.client_id }).then(function (r) {
              if (r && r.data && r.data.data) renderAdmin(r.data.data);
            });
          });
          row.appendChild(kBtn);
          waitEl.appendChild(row);
        });
      }
    }

    var ordTbody = document.getElementById('q-adm-orders-tbody');
    if (ordTbody) {
      ordTbody.textContent = '';
      var ords = data.orders || [];
      if (ords.length === 0) {
        var trE = document.createElement('tr');
        var tdE = el('td', 'py-4 text-center text-slate-500', isId ? 'Belum ada E-Ticket terjual.' : 'No orders yet.');
        tdE.colSpan = 5;
        trE.appendChild(tdE);
        ordTbody.appendChild(trE);
      } else {
        ords.forEach(function (o) {
          var tr = document.createElement('tr');
          tr.appendChild(el('td', 'py-2 pr-2 font-mono font-bold text-brand-600', o.booking_code));
          tr.appendChild(el('td', 'py-2 pr-2 font-semibold', o.buyer_name));
          tr.appendChild(el('td', 'py-2 pr-2', o.ticket_name));
          tr.appendChild(el('td', 'py-2 pr-2 font-mono', String(o.qty)));
          tr.appendChild(el('td', 'py-2 font-mono font-bold', formatRp(o.total_price)));
          ordTbody.appendChild(tr);
        });
      }
    }
  }

  function syncAdminAuthUi() {
    var authed = !!state.adminToken;
    if (admLoginBox) admLoginBox.classList.toggle('hidden', authed);
    if (admDashboard) admDashboard.classList.toggle('hidden', !authed);
    if (authed) {
      postAction('admin_status', {}).then(function (r) {
        if (r && r.status === 401) {
          state.adminToken = '';
          try { window.sessionStorage.removeItem('tkt_queue_adm_tok'); } catch (e) {}
          syncAdminAuthUi();
        } else if (r && r.data && r.data.ok && r.data.data) {
          renderAdmin(r.data.data);
        }
      });
    }
  }

  panelBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var p = btn.getAttribute('data-q-panel');
      state.panel = p;
      panelBtns.forEach(function (b) {
        var act = b.getAttribute('data-q-panel') === p;
        b.setAttribute('aria-selected', act ? 'true' : 'false');
        b.className = act
          ? 'q-panel-btn min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-bold bg-brand-600 text-white transition-all'
          : 'q-panel-btn min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-brand-500 transition-all';
      });
      visitorPanel.classList.toggle('hidden', p !== 'visitor');
      adminPanel.classList.toggle('hidden', p !== 'admin');
      if (p === 'admin') syncAdminAuthUi();
    });
  });

  if (txTicketSelect) txTicketSelect.addEventListener('change', updateEstimatedTotal);
  if (txQtyInput) txQtyInput.addEventListener('input', updateEstimatedTotal);

  joinForm.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (state.busy) return;
    hideAlert();
    var name = userNameInput.value.trim();
    if (!name) return;
    state.busy = true;
    joinBtn.disabled = true;

    postAction('join', { name: name })
      .then(function (res) {
        var d = res && res.data;
        if (d && d.ok) {
          showAlert(d.message, d.data && d.data.my_status === 'active' ? 'success' : 'info');
          if (d.data) renderVisitor(d.data);
          if (window.TktAnalytics) window.TktAnalytics.track('tool_calculate', { action: 'queue_join' });
        } else {
          showAlert((d && d.message) || 'Failed to join queue.', 'error');
        }
      })
      .finally(function () {
        state.busy = false;
        joinBtn.disabled = false;
      });
  });

  txForm.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (state.busy) return;
    state.busy = true;
    completeBtn.disabled = true;

    postAction('complete', {
      ticket_id: txTicketSelect.value,
      qty: Number(txQtyInput.value) || 1,
      email: txEmailInput.value.trim()
    })
      .then(function (res) {
        var d = res && res.data;
        if (d && d.ok && d.order) {
          showAlert(d.message, 'success');
          document.getElementById('q-rec-code').textContent = d.order.booking_code;
          var dl = document.getElementById('q-rec-details');
          dl.textContent = '';
          [
            ['Pembeli / Buyer', d.order.buyer_name],
            ['Email', d.order.email],
            ['Tiket / Tier', d.order.ticket_name + ' × ' + d.order.qty],
            ['Total', formatRp(d.order.total_price)]
          ].forEach(function (pair) {
            dl.appendChild(el('dt', 'text-slate-500 dark:text-slate-400 font-semibold', pair[0]));
            dl.appendChild(el('dd', 'font-bold text-slate-950 dark:text-white text-right', pair[1]));
          });
          viewActive.classList.add('hidden');
          viewReceipt.classList.remove('hidden');
          if (window.TktAnalytics) window.TktAnalytics.track('tool_calculate', { action: 'ticket_purchase', qty: d.order.qty });
        } else {
          showAlert((d && d.message) || 'Purchase rejected.', 'error');
        }
        if (d && d.data) renderVisitor(d.data);
      })
      .finally(function () {
        state.busy = false;
        completeBtn.disabled = false;
      });
  });

  document.getElementById('q-btn-buy-again').addEventListener('click', function () {
    viewReceipt.classList.add('hidden');
    bootstrapApi();
  });

  function handleLeave() {
    postAction('leave', {}).then(function (r) {
      if (r && r.data) {
        showAlert(r.data.message, 'info');
        if (r.data.data) renderVisitor(r.data.data);
      }
    });
  }
  document.getElementById('q-btn-cancel-wait').addEventListener('click', handleLeave);
  document.getElementById('q-btn-cancel-active').addEventListener('click', handleLeave);

  if (admLoginForm) {
    admLoginForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      postAction('admin_login', { password: admPassInput.value }).then(function (r) {
        if (r && r.data && r.data.ok && r.data.admin_token) {
          state.adminToken = r.data.admin_token;
          try { window.sessionStorage.setItem('tkt_queue_adm_tok', state.adminToken); } catch (e) {}
          admPassInput.value = '';
          showAlert(r.data.message, 'success');
          syncAdminAuthUi();
        } else {
          showAlert((r && r.data && r.data.message) || 'Invalid password.', 'error');
        }
      });
    });
  }

  document.getElementById('q-adm-logout').addEventListener('click', function () {
    state.adminToken = '';
    try { window.sessionStorage.removeItem('tkt_queue_adm_tok'); } catch (e) {}
    syncAdminAuthUi();
  });
  document.getElementById('q-adm-reset-queue').addEventListener('click', function () {
    postAction('admin_reset', { mode: 'queue' }).then(function (r) {
      if (r && r.data && r.data.data) {
        showAlert(r.data.message, 'info');
        renderAdmin(r.data.data);
      }
    });
  });
  document.getElementById('q-adm-reset-all').addEventListener('click', function () {
    if (!window.confirm(isId ? 'Reset seluruh stok tiket, pesanan, & antrean?' : 'Reset all stocks, orders, and queues?')) return;
    postAction('admin_reset', { mode: 'all' }).then(function (r) {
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

  setInterval(function () {
    if (state.lastStatus === 'active' && state.remainingSec > 0) {
      state.remainingSec = Math.max(0, state.remainingSec - 1);
      var timerEl = document.getElementById('q-active-timer');
      if (timerEl) timerEl.textContent = formatSeconds(state.remainingSec);
    }
  }, 1000);
})();
