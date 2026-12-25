/**
 * TeknoTools — Auth Page (/masuk/, /daftar/) & Account Logout (/akun/) Controller
 */
(function () {
  'use strict';

  var I18N = window.__TKT_I18N__ || {};
  var CTX = window.__TKT_CTX__ || {};
  var token = '';

  function getToken() {
    if (token) return Promise.resolve(token);
    return fetch('/teknotools/api/auth.php?action=me', { method: 'GET', credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d && d.token) token = d.token;
        return token;
      })
      .catch(function () { return ''; });
  }

  // Handle Google OAuth success query flags
  var sp = new URLSearchParams(window.location.search || '');
  if (window.TktAnalytics) {
    if (sp.get('oauth_signup') === '1') window.TktAnalytics.track('sign_up', { method: 'google' });
    if (sp.get('oauth_login') === '1') window.TktAnalytics.track('login', { method: 'google' });
  }

  var form = document.getElementById('tkt-auth-page-form');
  if (form) {
    var mode = form.getAttribute('data-auth-mode') || 'login';
    var nextUrl = form.getAttribute('data-next-url') || CTX.account_url || '/teknotools/id/akun/';
    var errEl = document.getElementById('auth-page-error');
    var okEl = document.getElementById('auth-page-ok');
    var btn = document.getElementById('auth-submit-btn');
    var nameEl = document.getElementById('auth-name');
    var emailEl = document.getElementById('auth-email');
    var pwdEl = document.getElementById('auth-password');

    getToken();

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (errEl) errEl.classList.add('hidden');
      if (okEl) okEl.classList.add('hidden');
      if (btn) btn.disabled = true;

      getToken()
        .then(function (tok) {
          return fetch('/teknotools/api/auth.php?action=' + encodeURIComponent(mode), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-TKT-TOKEN': tok
            },
            body: JSON.stringify({
              action: mode,
              display_name: nameEl ? nameEl.value.trim() : '',
              email: emailEl ? emailEl.value.trim() : '',
              password: pwdEl ? pwdEl.value : ''
            })
          });
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.token) token = res.token;
          if (!res || !res.ok) {
            if (errEl) {
              errEl.textContent = (res && res.error) || I18N.auth_err_generic || 'Error';
              errEl.classList.remove('hidden');
            }
            return;
          }
          if (window.TktAnalytics) {
            window.TktAnalytics.track(mode === 'register' ? 'sign_up' : 'login', { method: 'email' });
          }
          if (okEl) {
            okEl.textContent = mode === 'register'
              ? (I18N.auth_ok_register || 'Account created!')
              : (I18N.auth_ok_login || 'Signed in!');
            okEl.classList.remove('hidden');
          }
          setTimeout(function () {
            window.location.href = nextUrl;
          }, 350);
        })
        .catch(function () {
          if (errEl) {
            errEl.textContent = I18N.auth_err_generic || 'Network error';
            errEl.classList.remove('hidden');
          }
        })
        .finally(function () {
          if (btn) btn.disabled = false;
        });
    });
  }

  var logoutBtn = document.getElementById('tkt-logout-btn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', function () {
      logoutBtn.disabled = true;
      getToken()
        .then(function (tok) {
          return fetch('/teknotools/api/auth.php?action=logout', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-TKT-TOKEN': tok
            },
            body: JSON.stringify({ action: 'logout' })
          });
        })
        .finally(function () {
          window.location.href = CTX.lang === 'en' ? '/teknotools/en/' : '/teknotools/id/';
        });
    });
  }

  var upgradeBtn = document.getElementById('tkt-account-upgrade-btn');
  if (upgradeBtn) {
    upgradeBtn.addEventListener('click', function () {
      if (window.TktAuthModal && typeof window.TktAuthModal.open === 'function') {
        window.TktAuthModal.open({
          kind: 'waitlist',
          planCode: 'pro_monthly',
          sourceTool: 'account_dashboard'
        });
      }
    });
  }
})();
