/**
 * TeknoTools — Core Shell JS (Ctrl+K Search, Favorites/Recent, Theme, GTM Events, Toast)
 */
(function () {
  'use strict';

  var CTX = window.__TKT_CTX__ || {};
  var I18N = window.__TKT_I18N__ || {};
  var TOOLS = Array.isArray(window.__TKT_TOOLS__) ? window.__TKT_TOOLS__ : [];

  var FAVORITES_KEY = 'tkt_tools_favorites';
  var RECENT_KEY = 'tkt_tools_recent';
  var THEME_KEY = 'tkt_tools_theme';

  function safeStorageGet(key, fallback) {
    try {
      var raw = window.localStorage.getItem(key);
      return raw ? JSON.parse(raw) : fallback;
    } catch (e) {
      return fallback;
    }
  }

  function safeStorageSet(key, value) {
    try {
      window.localStorage.setItem(key, JSON.stringify(value));
    } catch (e) {
      // Ignore storage quota or private mode failures
    }
  }

  // 1. GTM + Dedicated GA4 (G-BLDXETL0LY) Event Helper
  var GA4_EVENT_MAP = {
    tool_open: 'tkt_tool_open',
    tool_calculate: 'tkt_tool_execute',
    tool_export: 'tkt_tool_export',
    workflow_chain_click: 'tkt_workflow_chain',
    cta_click: 'tkt_b2b_cta_click'
  };
  var GA4_STD_EVENTS = {
    sign_up: true,
    login: true,
    view_item_list: true,
    begin_checkout: true,
    purchase: true
  };

  window.TktAnalytics = {
    track: function (action, params) {
      try {
        var name = String(action || 'interaction');
        var base = {
          tkt_lang: CTX.lang || I18N.lang || 'id',
          tkt_tool_id: CTX.tool_id || '',
          user_tier: CTX.user_tier || 'guest'
        };
        var merged = Object.assign({}, base, params || {});

        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push(Object.assign({ event: 'teknotools_' + name }, merged));

        if (typeof window.gtag === 'function' && CTX.ga4_id) {
          var gaName = GA4_STD_EVENTS[name]
            ? name
            : (name.indexOf('tkt_') === 0 ? name : (GA4_EVENT_MAP[name] || ('tkt_' + name)));
          window.gtag('event', gaName, Object.assign({ send_to: CTX.ga4_id }, merged));
        }
      } catch (e) {
        // Never block UI on analytics failure
      }
    }
  };

  // 2. Toast & Clipboard Helpers
  var toastTimer = null;
  window.TktUI = {
    toast: function (message, isError) {
      var el = document.getElementById('tkt-toast');
      if (!el) return;
      el.textContent = String(message || '');
      el.classList.remove('hidden', 'opacity-0', 'border-brand-500/60', 'border-red-500', 'border-emerald-500');
      el.classList.add(isError ? 'border-red-500' : 'border-emerald-500');
      requestAnimationFrame(function () {
        el.classList.remove('opacity-0');
      });
      if (toastTimer) clearTimeout(toastTimer);
      toastTimer = setTimeout(function () {
        el.classList.add('opacity-0');
        setTimeout(function () {
          el.classList.add('hidden');
        }, 200);
      }, 2400);
    },

    copyText: function (text, successMessage) {
      var value = String(text || '');
      if (!value) return Promise.resolve(false);
      var msg = successMessage || I18N.copied || 'Copied!';
      if (navigator.clipboard && navigator.clipboard.writeText) {
        return navigator.clipboard.writeText(value).then(
          function () {
            window.TktUI.toast(msg, false);
            return true;
          },
          function () {
            return fallbackCopy(value, msg);
          }
        );
      }
      return Promise.resolve(fallbackCopy(value, msg));
    },

    formatBytes: function (bytes) {
      var b = Number(bytes) || 0;
      if (b < 1024) return b + ' B';
      if (b < 1024 * 1024) return (b / 1024).toFixed(1) + ' KB';
      return (b / (1024 * 1024)).toFixed(2) + ' MB';
    }
  };

  function fallbackCopy(text, msg) {
    try {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      var ok = document.execCommand('copy');
      document.body.removeChild(ta);
      if (ok) window.TktUI.toast(msg, false);
      return ok;
    } catch (e) {
      return false;
    }
  }

  // 3. Theme Toggle
  function initThemeToggle() {
    var btn = document.getElementById('tkt-theme-toggle');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var isDark = document.documentElement.classList.toggle('dark');
      try {
        window.localStorage.setItem(THEME_KEY, isDark ? 'dark' : 'light');
      } catch (e) {}
    });
  }

  // 4. Mobile Drawer & Touch Dropdowns
  function initNavigation() {
    var menuBtn = document.getElementById('tkt-mobile-menu-btn');
    var mobileMenu = document.getElementById('tkt-mobile-menu');
    var iconOpen = document.getElementById('tkt-menu-icon-open');
    var iconClose = document.getElementById('tkt-menu-icon-close');

    if (menuBtn && mobileMenu) {
      menuBtn.addEventListener('click', function () {
        var opening = mobileMenu.classList.contains('hidden');
        mobileMenu.classList.toggle('hidden', !opening);
        menuBtn.setAttribute('aria-expanded', opening ? 'true' : 'false');
        if (iconOpen && iconClose) {
          iconOpen.classList.toggle('hidden', opening);
          iconClose.classList.toggle('hidden', !opening);
        }
      });
    }

    var catBtn = document.getElementById('tkt-mobile-cat-toggle');
    var catList = document.getElementById('tkt-mobile-cat-list');
    if (catBtn && catList) {
      catBtn.addEventListener('click', function () {
        var opening = catList.classList.contains('hidden');
        catList.classList.toggle('hidden', !opening);
        catBtn.setAttribute('aria-expanded', opening ? 'true' : 'false');
      });
    }

    document.querySelectorAll('[data-tkt-dropdown-btn]').forEach(function (btn) {
      btn.addEventListener('click', function (ev) {
        ev.stopPropagation();
        var menu = btn.parentElement ? btn.parentElement.querySelector('[data-tkt-dropdown-menu]') : null;
        if (!menu) return;
        var isHidden = menu.classList.contains('hidden');
        menu.classList.toggle('hidden', !isHidden);
        btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
      });
    });

    document.addEventListener('click', function (ev) {
      document.querySelectorAll('[data-tkt-dropdown-menu]').forEach(function (menu) {
        if (menu.parentElement && !menu.parentElement.contains(ev.target)) {
          menu.classList.add('hidden');
          var btn = menu.parentElement.querySelector('[data-tkt-dropdown-btn]');
          if (btn) btn.setAttribute('aria-expanded', 'false');
        }
      });
    });
  }

  // 5. Pin / Favorites & Recently Used (localStorage)
  function getFavorites() {
    var list = safeStorageGet(FAVORITES_KEY, []);
    return Array.isArray(list) ? list : [];
  }

  function toggleFavorite(toolId) {
    var favs = getFavorites();
    var idx = favs.indexOf(toolId);
    var added = false;
    if (idx >= 0) {
      favs.splice(idx, 1);
    } else {
      favs.unshift(toolId);
      if (favs.length > 12) favs.length = 12;
      added = true;
    }
    safeStorageSet(FAVORITES_KEY, favs);
    syncPinButtons();
    renderHubDynamicSections();
    window.TktAnalytics.track('tool_favorite_toggle', { tool_id: toolId, action: added ? 'pin' : 'unpin' });
  }

  function syncPinButtons() {
    var favs = getFavorites();
    document.querySelectorAll('[data-pin-tool]').forEach(function (btn) {
      var id = btn.getAttribute('data-pin-tool');
      var pinned = favs.indexOf(id) >= 0;
      btn.setAttribute('aria-pressed', pinned ? 'true' : 'false');
      btn.classList.toggle('text-brand-600', pinned);
      btn.classList.toggle('dark:text-brand-400', pinned);
      btn.classList.toggle('border-brand-300', pinned);
      btn.classList.toggle('bg-brand-50', pinned);
      btn.classList.toggle('dark:bg-brand-950/40', pinned);
      var lbl = btn.querySelector('[data-pin-label]');
      if (lbl) {
        lbl.textContent = pinned ? (I18N.pin_remove || 'Unpin') : (I18N.pin_add || 'Pin');
      } else {
        btn.title = pinned ? (I18N.pin_remove || 'Unpin') : (I18N.pin_add || 'Pin');
      }
    });
  }

  function recordRecentTool(toolId) {
    if (!toolId) return;
    var recent = safeStorageGet(RECENT_KEY, []);
    if (!Array.isArray(recent)) recent = [];
    recent = recent.filter(function (id) { return id !== toolId; });
    recent.unshift(toolId);
    if (recent.length > 6) recent.length = 6;
    safeStorageSet(RECENT_KEY, recent);
  }

  function renderHubDynamicSections() {
    var favSection = document.getElementById('tkt-favorites-section');
    var favGrid = document.getElementById('tkt-favorites-grid');
    if (favSection && favGrid) {
      var favIds = getFavorites();
      var favTools = favIds
        .map(function (id) { return TOOLS.find(function (t) { return t.id === id; }); })
        .filter(Boolean);
      favGrid.textContent = '';
      if (favTools.length > 0) {
        favSection.classList.remove('hidden');
        favSection.hidden = false;
        favSection.removeAttribute('aria-hidden');
        favTools.forEach(function (item) {
          var card = document.createElement('a');
          card.href = item.url;
          card.className = 'tkt-card p-4 flex items-center justify-between gap-3 hover:border-brand-400 transition-colors';
          var left = document.createElement('div');
          left.className = 'min-w-0';
          var cat = document.createElement('p');
          cat.className = 'text-[11px] font-bold uppercase text-brand-600 dark:text-brand-400 truncate';
          cat.textContent = item.cat_label;
          var name = document.createElement('p');
          name.className = 'text-sm font-extrabold text-slate-900 dark:text-white truncate';
          name.textContent = item.name;
          left.appendChild(cat);
          left.appendChild(name);

          var unpinBtn = document.createElement('button');
          unpinBtn.type = 'button';
          unpinBtn.className = 'text-xs font-bold text-slate-400 hover:text-brand-600 px-2 py-1 rounded-lg flex-shrink-0';
          unpinBtn.textContent = '×';
          unpinBtn.setAttribute('aria-label', I18N.pin_remove || 'Unpin');
          unpinBtn.addEventListener('click', function (ev) {
            ev.preventDefault();
            ev.stopPropagation();
            toggleFavorite(item.id);
          });

          card.appendChild(left);
          card.appendChild(unpinBtn);
          favGrid.appendChild(card);
        });
      } else {
        favSection.classList.add('hidden');
        favSection.hidden = true;
        favSection.setAttribute('aria-hidden', 'true');
      }
    }

    var recSection = document.getElementById('tkt-recent-section');
    var recList = document.getElementById('tkt-recent-list');
    if (recSection && recList) {
      var recIds = safeStorageGet(RECENT_KEY, []);
      var recTools = (Array.isArray(recIds) ? recIds : [])
        .map(function (id) { return TOOLS.find(function (t) { return t.id === id; }); })
        .filter(Boolean);
      recList.textContent = '';
      if (recTools.length > 0) {
        recSection.classList.remove('hidden');
        recSection.hidden = false;
        recSection.removeAttribute('aria-hidden');
        recTools.forEach(function (item) {
          var link = document.createElement('a');
          link.href = item.url;
          link.className = 'inline-flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-card px-3.5 py-2 text-xs font-bold text-slate-800 dark:text-slate-200 hover:border-brand-400 transition-colors';
          link.textContent = item.name;
          recList.appendChild(link);
        });
      } else {
        recSection.classList.add('hidden');
        recSection.hidden = true;
        recSection.setAttribute('aria-hidden', 'true');
      }
    }
  }

  // 6. Hub Instant Search & Category Chips
  function initHubFilter() {
    var grid = document.getElementById('hub-tools-grid');
    if (!grid) return;
    var searchInput = document.getElementById('hub-search-input');
    var countEl = document.getElementById('hub-tools-count');
    var emptyEl = document.getElementById('hub-empty-state');
    var chips = Array.prototype.slice.call(document.querySelectorAll('[data-cat-filter]'));
    var cards = Array.prototype.slice.call(grid.querySelectorAll('[data-tool-card]'));
    var activeCat = 'all';

    function applyFilter() {
      var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
      var visible = 0;
      cards.forEach(function (card) {
        var catMatch = activeCat === 'all' || card.getAttribute('data-category') === activeCat;
        var kw = card.getAttribute('data-keywords') || '';
        var textMatch = q === '' || kw.indexOf(q) >= 0;
        var show = catMatch && textMatch;
        card.classList.toggle('hidden', !show);
        if (show) visible++;
      });
      if (countEl) countEl.textContent = visible + ' / ' + cards.length;
      if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
    }

    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        activeCat = chip.getAttribute('data-cat-filter') || 'all';
        chips.forEach(function (c) {
          var isSel = c === chip;
          c.setAttribute('aria-pressed', isSel ? 'true' : 'false');
          c.classList.toggle('bg-brand-600', isSel);
          c.classList.toggle('text-white', isSel);
          c.classList.toggle('border-brand-600', isSel);
          c.classList.toggle('bg-slate-100', !isSel);
          c.classList.toggle('dark:bg-tech-card', !isSel);
          c.classList.toggle('text-slate-700', !isSel);
          c.classList.toggle('dark:text-slate-200', !isSel);
        });
        applyFilter();
      });
    });

    if (searchInput) {
      searchInput.addEventListener('input', applyFilter);
    }
  }

  // 7. Global Quick Search Modal (Ctrl+K)
  function initSearchModal() {
    var modal = document.getElementById('tkt-search-modal');
    var input = document.getElementById('tkt-modal-search-input');
    var resultsEl = document.getElementById('tkt-modal-search-results');
    var closeBtn = document.getElementById('tkt-search-close');
    if (!modal || !input || !resultsEl) return;

    var selectedIndex = 0;
    var currentMatches = [];

    function renderMatches(query) {
      var q = String(query || '').trim().toLowerCase();
      currentMatches = TOOLS.filter(function (tool) {
        if (!q) return true;
        var hay = (tool.name + ' ' + tool.tagline + ' ' + tool.keywords + ' ' + tool.cat_label).toLowerCase();
        return hay.indexOf(q) >= 0;
      });
      selectedIndex = 0;
      resultsEl.textContent = '';

      if (currentMatches.length === 0) {
        var emptyLi = document.createElement('li');
        emptyLi.className = 'px-4 py-6 text-center text-sm text-slate-500 dark:text-slate-400';
        emptyLi.textContent = I18N.search_empty || 'No tools found.';
        resultsEl.appendChild(emptyLi);
        return;
      }

      currentMatches.forEach(function (tool, idx) {
        var li = document.createElement('li');
        var a = document.createElement('a');
        a.href = tool.url;
        a.className = 'flex items-center justify-between gap-3 px-3.5 py-3 rounded-xl transition-colors ' +
          (idx === selectedIndex ? 'bg-brand-50 dark:bg-brand-950/50' : 'hover:bg-slate-50 dark:hover:bg-slate-800/60');
        a.setAttribute('data-search-idx', String(idx));

        var left = document.createElement('div');
        left.className = 'min-w-0';
        var title = document.createElement('p');
        title.className = 'text-sm font-bold text-slate-900 dark:text-white truncate';
        title.textContent = tool.name;
        var desc = document.createElement('p');
        desc.className = 'text-xs text-slate-500 dark:text-slate-400 truncate';
        desc.textContent = tool.tagline;
        left.appendChild(title);
        left.appendChild(desc);

        var badge = document.createElement('span');
        badge.className = 'text-[11px] font-bold px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex-shrink-0';
        badge.textContent = tool.cat_label;

        a.appendChild(left);
        a.appendChild(badge);
        li.appendChild(a);
        resultsEl.appendChild(li);
      });
    }

    function openModal() {
      modal.classList.remove('hidden');
      renderMatches('');
      input.value = '';
      setTimeout(function () { input.focus(); }, 20);
    }

    function closeModal() {
      modal.classList.add('hidden');
    }

    function highlightItem() {
      var links = resultsEl.querySelectorAll('a[data-search-idx]');
      links.forEach(function (a, i) {
        var active = i === selectedIndex;
        a.classList.toggle('bg-brand-50', active);
        a.classList.toggle('dark:bg-brand-950/50', active);
      });
    }

    document.querySelectorAll('[data-open-search]').forEach(function (btn) {
      btn.addEventListener('click', openModal);
    });
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (ev) {
      if (ev.target === modal) closeModal();
    });

    input.addEventListener('input', function () {
      renderMatches(input.value);
    });

    input.addEventListener('keydown', function (ev) {
      if (ev.key === 'ArrowDown' && currentMatches.length > 0) {
        ev.preventDefault();
        selectedIndex = (selectedIndex + 1) % currentMatches.length;
        highlightItem();
      } else if (ev.key === 'ArrowUp' && currentMatches.length > 0) {
        ev.preventDefault();
        selectedIndex = (selectedIndex - 1 + currentMatches.length) % currentMatches.length;
        highlightItem();
      } else if (ev.key === 'Enter' && currentMatches[selectedIndex]) {
        ev.preventDefault();
        window.location.href = currentMatches[selectedIndex].url;
      }
    });

    document.addEventListener('keydown', function (ev) {
      if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'k') {
        ev.preventDefault();
        if (modal.classList.contains('hidden')) openModal();
        else closeModal();
      } else if (ev.key === 'Escape' && !modal.classList.contains('hidden')) {
        closeModal();
      }
    });
  }

  // 8. Ad Viewability Observer (fires once per rendered ad placement)
  function initAdViewability() {
    if (!('IntersectionObserver' in window)) return;
    var slots = document.querySelectorAll('[data-ad-placement]');
    if (!slots.length) return;
    var seen = {};
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var placement = entry.target.getAttribute('data-ad-placement') || 'unknown';
        if (seen[placement]) return;
        seen[placement] = true;
        window.TktAnalytics.track('tkt_ad_slot_rendered', { placement: placement });
        io.unobserve(entry.target);
      });
    }, { threshold: 0.25 });
    slots.forEach(function (el) { io.observe(el); });
  }

  // 9. Global Auth Gate & Pro Waitlist Modal Controller
  function initAuthGateModal() {
    var modal = document.getElementById('tkt-auth-modal');
    if (!modal) return;

    var tabLogin = document.getElementById('tkt-modal-tab-login');
    var tabRegister = document.getElementById('tkt-modal-tab-register');
    var paneAuth = document.getElementById('tkt-modal-pane-auth');
    var paneWaitlist = document.getElementById('tkt-modal-pane-waitlist');
    var titleEl = document.getElementById('tkt-auth-modal-title');
    var descEl = document.getElementById('tkt-auth-modal-desc');
    var errorEl = document.getElementById('tkt-modal-auth-error');
    var okEl = document.getElementById('tkt-modal-auth-ok');
    var authForm = document.getElementById('tkt-modal-auth-form');
    var nameWrap = document.getElementById('tkt-modal-name-wrap');
    var nameInput = document.getElementById('tkt-modal-name');
    var emailInput = document.getElementById('tkt-modal-email');
    var pwdInput = document.getElementById('tkt-modal-password');
    var submitBtn = document.getElementById('tkt-modal-auth-submit');
    var googleLink = document.getElementById('tkt-modal-google-link');

    var wlForm = document.getElementById('tkt-modal-waitlist-form');
    var wlEmail = document.getElementById('tkt-modal-wl-email');
    var wlPlan = document.getElementById('tkt-modal-wl-plan');
    var wlNote = document.getElementById('tkt-modal-wl-note');
    var wlSubmit = document.getElementById('tkt-modal-wl-submit');

    var modalState = { mode: 'login', token: '', sourceTool: CTX.tool_id || '', onSuccess: null };

    function setMsg(errMsg, okMsg) {
      if (errorEl) {
        errorEl.textContent = errMsg || '';
        errorEl.classList.toggle('hidden', !errMsg);
      }
      if (okEl) {
        okEl.textContent = okMsg || '';
        okEl.classList.toggle('hidden', !okMsg);
      }
    }

    function fetchToken() {
      return fetch('/teknotools/api/auth.php?action=me', { method: 'GET', credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d && d.token) modalState.token = d.token;
          if (d && d.user && wlEmail && !wlEmail.value) wlEmail.value = d.user.email || '';
          return d;
        })
        .catch(function () { return null; });
    }

    function setAuthMode(mode) {
      modalState.mode = mode === 'register' ? 'register' : 'login';
      var isReg = modalState.mode === 'register';
      if (nameWrap) nameWrap.classList.toggle('hidden', !isReg);
      if (nameInput) nameInput.required = isReg;
      if (pwdInput) pwdInput.setAttribute('autocomplete', isReg ? 'new-password' : 'current-password');
      if (submitBtn) submitBtn.textContent = isReg ? (I18N.auth_btn_register || 'Daftar Gratis') : (I18N.auth_btn_login || 'Masuk');
      if (tabLogin) {
        tabLogin.className = !isReg
          ? 'flex-1 min-h-[40px] rounded-xl text-xs font-bold bg-brand-600 text-white'
          : 'flex-1 min-h-[40px] rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300';
      }
      if (tabRegister) {
        tabRegister.className = isReg
          ? 'flex-1 min-h-[40px] rounded-xl text-xs font-bold bg-brand-600 text-white'
          : 'flex-1 min-h-[40px] rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300';
      }
      setMsg('', '');
    }

    function close() {
      modal.classList.add('hidden');
      document.body.style.overflow = '';
    }

    function open(opts) {
      opts = opts || {};
      var kind = opts.kind === 'waitlist' ? 'waitlist' : 'auth';
      modalState.sourceTool = opts.sourceTool || CTX.tool_id || '';
      modalState.onSuccess = typeof opts.onSuccess === 'function' ? opts.onSuccess : null;
      setMsg('', '');

      if (paneAuth) paneAuth.classList.toggle('hidden', kind !== 'auth');
      if (paneWaitlist) paneWaitlist.classList.toggle('hidden', kind !== 'waitlist');
      if (titleEl) titleEl.textContent = opts.title || (kind === 'waitlist' ? (I18N.wl_title || 'Kuota Gratis Habis') : (I18N.gate_title || 'Masuk Gratis untuk Melanjutkan'));
      if (descEl) descEl.textContent = opts.desc || (kind === 'waitlist' ? (I18N.wl_desc || '') : (I18N.gate_desc || ''));

      if (kind === 'auth') {
        setAuthMode(opts.authMode || 'register');
        if (googleLink) {
          var nextPath = window.location.pathname || '/teknotools/id/';
          googleLink.href = '/teknotools/api/auth-google.php?lang=' + encodeURIComponent(CTX.lang || 'id') + '&next=' + encodeURIComponent(nextPath);
        }
        window.TktAnalytics.track('tkt_login_gate_shown', { tool_id: modalState.sourceTool, trigger_reason: opts.reason || 'guest_limit' });
      } else {
        if (wlPlan && opts.planCode) wlPlan.value = opts.planCode;
        window.TktAnalytics.track('tkt_paywall_shown', { tool_id: modalState.sourceTool, offers_shown: opts.planCode || 'all' });
      }

      modal.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
      fetchToken();
    }

    window.TktAuthModal = { open: open, close: close };

    modal.querySelectorAll('[data-auth-modal-close]').forEach(function (btn) {
      btn.addEventListener('click', close);
    });
    modal.addEventListener('click', function (ev) {
      if (ev.target === modal) close();
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && !modal.classList.contains('hidden')) close();
    });
    if (tabLogin) tabLogin.addEventListener('click', function () { setAuthMode('login'); });
    if (tabRegister) tabRegister.addEventListener('click', function () { setAuthMode('register'); });

    if (authForm) {
      authForm.addEventListener('submit', function (ev) {
        ev.preventDefault();
        setMsg('', '');
        if (submitBtn) submitBtn.disabled = true;
        var act = modalState.mode === 'register' ? 'register' : 'login';
        var doSubmit = function () {
          return fetch('/teknotools/api/auth.php?action=' + act, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-TKT-TOKEN': modalState.token
            },
            body: JSON.stringify({
              action: act,
              display_name: nameInput ? nameInput.value.trim() : '',
              email: emailInput ? emailInput.value.trim() : '',
              password: pwdInput ? pwdInput.value : ''
            })
          }).then(function (r) { return r.json(); });
        };

        (modalState.token ? doSubmit() : fetchToken().then(doSubmit))
          .then(function (res) {
            if (res && res.token) modalState.token = res.token;
            if (!res || !res.ok || !res.user) {
              setMsg((res && res.error) || (I18N.auth_err_generic || 'Terjadi kesalahan. Coba lagi.'), '');
              return;
            }
            CTX.is_logged_in = true;
            CTX.user_tier = res.user.tier || 'free';
            CTX.credits_balance = res.user.credits_balance || 0;
            window.TktAnalytics.track(act === 'register' ? 'sign_up' : 'login', {
              method: 'email',
              source_tool: modalState.sourceTool
            });
            setMsg('', act === 'register' ? (I18N.auth_ok_register || 'Akun berhasil dibuat!') : (I18N.auth_ok_login || 'Berhasil masuk!'));
            setTimeout(function () {
              close();
              if (modalState.onSuccess) modalState.onSuccess(res.user);
              else window.location.reload();
            }, 450);
          })
          .catch(function () {
            setMsg(I18N.auth_err_generic || 'Koneksi gagal. Coba lagi.', '');
          })
          .finally(function () {
            if (submitBtn) submitBtn.disabled = false;
          });
      });
    }

    if (wlForm) {
      wlForm.addEventListener('submit', function (ev) {
        ev.preventDefault();
        setMsg('', '');
        if (wlSubmit) wlSubmit.disabled = true;
        var doWl = function () {
          return fetch('/teknotools/api/auth.php?action=waitlist', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-TKT-TOKEN': modalState.token
            },
            body: JSON.stringify({
              action: 'waitlist',
              email: wlEmail ? wlEmail.value.trim() : '',
              plan_code: wlPlan ? wlPlan.value : 'pro_monthly',
              source_tool: modalState.sourceTool,
              lang: CTX.lang || 'id',
              note: wlNote ? wlNote.value.trim() : ''
            })
          }).then(function (r) { return r.json(); });
        };

        (modalState.token ? doWl() : fetchToken().then(doWl))
          .then(function (res) {
            if (res && res.token) modalState.token = res.token;
            if (!res || !res.ok) {
              setMsg((res && res.error) || (I18N.auth_err_generic || 'Gagal menyimpan permintaan.'), '');
              return;
            }
            window.TktAnalytics.track('begin_checkout', {
              currency: 'IDR',
              plan_code: wlPlan ? wlPlan.value : 'pro_monthly',
              value: 0
            });
            setMsg('', I18N.wl_ok || 'Terima kasih! Anda terdaftar di prioritas akses Pro.');
            if (wlNote) wlNote.value = '';
          })
          .catch(function () {
            setMsg(I18N.auth_err_generic || 'Koneksi gagal. Coba lagi.', '');
          })
          .finally(function () {
            if (wlSubmit) wlSubmit.disabled = false;
          });
      });
    }
  }

  // 10. Wire Pin Buttons, Recent Tool Tracking, & Workflow/CTA Events
  document.addEventListener('DOMContentLoaded', function () {
    initThemeToggle();
    initNavigation();
    initHubFilter();
    initSearchModal();
    initAdViewability();
    initAuthGateModal();

    document.addEventListener('click', function (ev) {
      var bannerClose = ev.target.closest ? ev.target.closest('[data-tkt-banner-close]') : null;
      if (bannerClose) {
        ev.preventDefault();
        var targetId = bannerClose.getAttribute('data-tkt-banner-close');
        var hideKey = bannerClose.getAttribute('data-tkt-banner-key');
        if (hideKey) {
          try { window.localStorage.setItem(hideKey, '1'); } catch (e) {}
        }
        var targetEl = targetId ? document.getElementById(targetId) : null;
        if (targetEl) targetEl.style.display = 'none';
        return;
      }

      var pinBtn = ev.target.closest ? ev.target.closest('[data-pin-tool]') : null;
      if (pinBtn) {
        ev.preventDefault();
        ev.stopPropagation();
        toggleFavorite(pinBtn.getAttribute('data-pin-tool'));
        return;
      }

      var wfLink = ev.target.closest ? ev.target.closest('[data-workflow-to]') : null;
      if (wfLink) {
        window.TktAnalytics.track('workflow_chain_click', {
          from_tool: wfLink.getAttribute('data-workflow-from'),
          to_tool: wfLink.getAttribute('data-workflow-to')
        });
        return;
      }

      var ctaLink = ev.target.closest ? ev.target.closest('[data-tkt-cta]') : null;
      if (ctaLink) {
        window.TktAnalytics.track('cta_click', {
          source_tool: ctaLink.getAttribute('data-tkt-cta')
        });
      }
    });

    syncPinButtons();
    renderHubDynamicSections();

    if (CTX.tool_id) {
      recordRecentTool(CTX.tool_id);
      window.TktAnalytics.track('tool_open', {
        tool_id: CTX.tool_id,
        category: CTX.category || ''
      });
    }
  });
})();
