/**
 * TeknoTools — Flash Sale Virtual Waiting Room (textContent-strict ES6)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-wr-queue-tool');
  if (!root) return;

  var API_URL = '/teknotools/api/waiting-room-queue.php';
  var actionToken = '';
  var leftManually = false;

  function getClientId() {
    var cid = sessionStorage.getItem('tkt_wr_cid');
    if (!cid) {
      cid = 'wr_' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
      sessionStorage.setItem('tkt_wr_cid', cid);
    }
    return cid;
  }

  var activeView = document.getElementById('wr-active-view');
  var waitingView = document.getElementById('wr-waiting-view');
  var doneView = document.getElementById('wr-done-view');
  var sidEl = document.getElementById('wr-session-id');
  var qNumEl = document.getElementById('wr-queue-number');
  var leaveBtn = document.getElementById('wr-leave-btn');
  var rejoinBtn = document.getElementById('wr-rejoin-btn');

  function render(data) {
    if (!data) return;
    if (leftManually) {
      activeView.classList.add('hidden');
      waitingView.classList.add('hidden');
      doneView.classList.remove('hidden');
      return;
    }

    doneView.classList.add('hidden');
    if (data.my_status === 'active') {
      activeView.classList.remove('hidden');
      waitingView.classList.add('hidden');
      sidEl.textContent = String(data.session_id || '');
    } else {
      activeView.classList.add('hidden');
      waitingView.classList.remove('hidden');
      qNumEl.textContent = '#' + String(data.posisi || 1);
    }
  }

  function heartbeat() {
    if (leftManually) return;
    fetch(API_URL + '?action=heartbeat&client_id=' + encodeURIComponent(getClientId()), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        if (res && res.ok) render(res.data);
      })
      .catch(function () {});
  }

  leaveBtn.addEventListener('click', function () {
    leaveBtn.disabled = true;
    fetch(API_URL + '?action=leave', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-TKT-Token': actionToken },
      body: JSON.stringify({ action: 'leave', client_id: getClientId() })
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.token) actionToken = res.token;
        leftManually = true;
        render(res && res.data ? res.data : {});
      })
      .finally(function () { leaveBtn.disabled = false; });
  });

  rejoinBtn.addEventListener('click', function () {
    sessionStorage.removeItem('tkt_wr_cid');
    leftManually = false;
    heartbeat();
  });

  heartbeat();
  setInterval(heartbeat, 5000);
})();
