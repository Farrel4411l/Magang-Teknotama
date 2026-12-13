/**
 * TeknoTaxAI — Core UI Navigation, CSRF Auto-Refresh, IDR Formatting & Privacy Controls
 * Root-relative API paths (/teknotaxai/...) — zero external dependencies.
 */
(function () {
  'use strict';

  var body = document.body;
  var BASE_PATH = (body && body.dataset && body.dataset.basePath) ? body.dataset.basePath : '/teknotaxai';
  var LANG = (body && body.dataset && body.dataset.lang === 'en') ? 'en' : 'id';
  var BUNDLE = (body && body.dataset && body.dataset.bundle) ? body.dataset.bundle : 'v2026.12';
  var VERIFIED = (body && body.dataset && body.dataset.verified) ? body.dataset.verified : '2026-12-13';

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function parseIdr(raw) {
    if (typeof raw === 'number' && isFinite(raw)) {
      return Math.max(0, Math.round(raw));
    }
    var cleaned = String(raw == null ? '' : raw).replace(/[^0-9]/g, '');
    if (!cleaned) {
      return 0;
    }
    var num = parseInt(cleaned, 10);
    return isFinite(num) ? Math.max(0, num) : 0;
  }

  function formatNumberId(num) {
    var val = Math.round(Number(num) || 0);
    var sign = val < 0 ? '-' : '';
    var absStr = String(Math.abs(val)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return sign + absStr;
  }

  function formatIdr(num) {
    var val = Math.round(Number(num) || 0);
    var sign = val < 0 ? '-' : '';
    return sign + 'Rp ' + formatNumberId(Math.abs(val));
  }

  function formatPct(num) {
    var n = Number(num);
    if (!isFinite(n)) {
      return '0%';
    }
    var fixed = n.toFixed(2).replace(/\.?0+$/, '');
    return (LANG === 'id' ? fixed.replace('.', ',') : fixed) + '%';
  }

  function getCsrfToken() {
    var meta = document.querySelector('meta[name="ttx-csrf"]');
    return meta ? (meta.getAttribute('content') || '') : '';
  }

  function setCsrfToken(token) {
    var meta = document.querySelector('meta[name="ttx-csrf"]');
    if (meta && token) {
      meta.setAttribute('content', token);
    }
  }

  function refreshCsrfToken() {
    return fetch(BASE_PATH + '/api/csrf.php', {
      method: 'GET',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'Accept': 'application/json' }
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.ok && data.csrf_token) {
          setCsrfToken(data.csrf_token);
          return data.csrf_token;
        }
        throw new Error('CSRF refresh failed');
      });
  }

  function apiPost(endpointPath, payload, signal, retried) {
    var url = BASE_PATH + endpointPath;
    var token = getCsrfToken();

    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      signal: signal,
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-Token': token
      },
      body: JSON.stringify(payload)
    }).then(function (res) {
      return res.json().catch(function () {
        return { ok: false, error_code: 'invalid_response', message: 'Invalid JSON response' };
      }).then(function (data) {
        if (
          res.status === 403 &&
          !retried &&
          data &&
          (data.error_code === 'csrf_expired' || data.error_code === 'csrf_invalid')
        ) {
          return refreshCsrfToken().then(function () {
            return apiPost(endpointPath, payload, signal, true);
          });
        }
        return { status: res.status, data: data };
      });
    });
  }

  function copyText(text, buttonEl) {
    var doneLabel = LANG === 'en' ? 'Summary Copied!' : 'Ringkasan Tersalin!';
    var originalLabel = buttonEl ? buttonEl.textContent : '';

    function showDone() {
      if (!buttonEl) return;
      buttonEl.textContent = doneLabel;
      setTimeout(function () {
        buttonEl.textContent = originalLabel;
      }, 2200);
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(showDone).catch(function () {
        fallbackCopy(text, showDone);
      });
    } else {
      fallbackCopy(text, showDone);
    }
  }

  function fallbackCopy(text, cb) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.top = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand('copy');
      if (cb) cb();
    } catch (e) {
      // ignore
    }
    document.body.removeChild(ta);
  }

  function triggerPrint() {
    var stamps = document.querySelectorAll('[data-print-timestamp]');
    var nowStr = new Date().toLocaleString(LANG === 'en' ? 'en-US' : 'id-ID', {
      year: 'numeric', month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit'
    });
    stamps.forEach(function (el) { el.textContent = nowStr; });
    window.print();
  }

  // Init interactive IDR inputs
  function initIdrInputs() {
    var inputs = document.querySelectorAll('[data-idr-input]');
    inputs.forEach(function (inp) {
      inp.addEventListener('blur', function () {
        var val = parseIdr(inp.value);
        inp.value = (val === 0 && inp.placeholder === 'Rp 0') ? '' : formatNumberId(val);
      });
      inp.addEventListener('focus', function () {
        var val = parseIdr(inp.value);
        if (val > 0) {
          inp.value = String(val);
          inp.select();
        }
      });
    });
  }

  // Init Desktop Touch-Friendly Dropdown & Mobile Drawer (1:1 parity)
  function initNavigation() {
    var dropdowns = document.querySelectorAll('[data-dropdown]');
    function closeAllDropdowns() {
      dropdowns.forEach(function (dd) {
        var btn = dd.querySelector('[data-dropdown-toggle]');
        var menu = dd.querySelector('[data-dropdown-menu]');
        var chev = dd.querySelector('[data-dropdown-chevron]');
        if (menu) menu.classList.add('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        if (chev) chev.classList.remove('rotate-180');
      });
    }

    dropdowns.forEach(function (dd) {
      var btn = dd.querySelector('[data-dropdown-toggle]');
      var menu = dd.querySelector('[data-dropdown-menu]');
      var chev = dd.querySelector('[data-dropdown-chevron]');
      if (!btn || !menu) return;

      btn.addEventListener('click', function (ev) {
        ev.stopPropagation();
        var isHidden = menu.classList.contains('hidden');
        closeAllDropdowns();
        if (isHidden) {
          menu.classList.remove('hidden');
          btn.setAttribute('aria-expanded', 'true');
          if (chev) chev.classList.add('rotate-180');
        }
      });
    });

    document.addEventListener('click', function (ev) {
      if (!ev.target.closest('[data-dropdown]')) {
        closeAllDropdowns();
      }
    });

    var mobileToggle = document.getElementById('mobile-menu-toggle');
    var mobileMenu = document.getElementById('mobile-menu');
    if (mobileToggle && mobileMenu) {
      mobileToggle.addEventListener('click', function () {
        var willOpen = mobileMenu.classList.contains('hidden');
        mobileMenu.classList.toggle('hidden', !willOpen);
        mobileToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      });
    }

    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') {
        closeAllDropdowns();
        if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
          mobileMenu.classList.add('hidden');
          if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'false');
        }
      }
    });
  }

  // Init Privacy Page Clear Browser Session Data Button
  function initPrivacyControls() {
    var clearBtn = document.getElementById('ttx-clear-session-btn');
    var statusEl = document.getElementById('ttx-clear-session-status');
    if (!clearBtn) return;

    clearBtn.addEventListener('click', function () {
      try {
        window.sessionStorage.clear();
      } catch (e) {}

      try {
        var keys = [];
        for (var i = 0; i < window.localStorage.length; i++) {
          var k = window.localStorage.key(i);
          if (k && k.indexOf('ttx_') === 0) {
            keys.push(k);
          }
        }
        keys.forEach(function (k) { window.localStorage.removeItem(k); });
      } catch (e) {}

      // Expire any cookies scoped to /teknotaxai/ or /teknotaxai
      try {
        var cookies = document.cookie ? document.cookie.split(';') : [];
        cookies.forEach(function (c) {
          var eq = c.indexOf('=');
          var name = (eq > -1 ? c.slice(0, eq) : c).trim();
          if (name && (name.indexOf('ttx') === 0 || name.indexOf('PHPSESSID') === 0)) {
            document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/teknotaxai/; SameSite=Strict';
            document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/teknotaxai; SameSite=Strict';
          }
        });
      } catch (e) {}

      if (statusEl) {
        statusEl.textContent = clearBtn.getAttribute('data-done-msg') || 'Session cleared.';
        statusEl.classList.remove('hidden');
      }
    });
  }

  window.TTX = {
    BASE_PATH: BASE_PATH,
    LANG: LANG,
    BUNDLE: BUNDLE,
    VERIFIED: VERIFIED,
    escapeHtml: escapeHtml,
    parseIdr: parseIdr,
    formatNumberId: formatNumberId,
    formatIdr: formatIdr,
    formatPct: formatPct,
    getCsrfToken: getCsrfToken,
    refreshCsrfToken: refreshCsrfToken,
    apiPost: apiPost,
    copyText: copyText,
    triggerPrint: triggerPrint
  };

  document.addEventListener('DOMContentLoaded', function () {
    initNavigation();
    initIdrInputs();
    initPrivacyControls();
  });
})();
