/**
 * TeknoAnalyticSystem (TAS) v10.0 — First-Party Micro-Telemetry Sensor
 * Zero cookies, zero PII, zero DOM mutations (100% React 19 hydration-safe),
 * passive GA4/AdBlock detection, Active Attention Time (AAT), scroll velocity,
 * rage/dead-click UX friction, and zone-adaptive utility tracking.
 */
(function () {
  'use strict';
  try {
    var loc = window.location;
    if (!loc || !document) return;
    var path = String(loc.pathname || '/');
    var lowPath = path.toLowerCase();

    // Never run inside internal admin portals
    if (
      lowPath === '/marketing' ||
      lowPath.indexOf('/marketing/') === 0 ||
      lowPath.indexOf('/teknoresearch/admin') === 0 ||
      lowPath.indexOf('/games/manage-games') === 0 ||
      lowPath === '/admin-testimoni.html'
    ) {
      return;
    }

    var ENDPOINT = '/assets/tas/pulse.php';
    var openTs = Date.now();
    var lastInputTs = openTs;
    var aatTotal = 0;
    var aatPending = 0;
    var scrollMax = 0;
    var scrollFast = 0;
    var kinMoves = 0;
    var lastPtrX = -1;
    var lastPtrY = -1;
    var lastPtrSampleTs = 0;
    var visSeen = document.visibilityState === 'visible' ? 1 : 0;
    var rafVerified = 0;
    var ragePending = 0;
    var deadPending = 0;
    var lastFrictionTarget = '';
    var gaBlocked = -1;
    var initSent = false;
    var leaveSent = false;
    var firedUtilities = {};

    if (typeof window.requestAnimationFrame === 'function') {
      window.requestAnimationFrame(function () {
        rafVerified = 1;
        if (document.visibilityState === 'visible') visSeen = 1;
      });
    }

    // Ephemeral cookieless tab session id (sessionStorage only; zero cookies!)
    function getSessionId() {
      var sid = '';
      try {
        var ss = window.sessionStorage;
        if (ss) {
          var prevSid = ss.getItem('tas_sid_v10') || '';
          var prevTs = parseInt(ss.getItem('tas_sts_v10') || '0', 10);
          var now = Date.now();
          if (prevSid && prevTs > 0 && now - prevTs < 1800000) {
            sid = prevSid;
          } else {
            var arr = new Uint8Array(10);
            if (window.crypto && window.crypto.getRandomValues) {
              window.crypto.getRandomValues(arr);
              for (var i = 0; i < arr.length; i++) {
                sid += ('0' + (arr[i] & 0xff).toString(16)).slice(-2);
              }
            } else {
              sid = Math.random().toString(36).slice(2, 12) + now.toString(36);
            }
          }
          ss.setItem('tas_sid_v10', sid);
          ss.setItem('tas_sts_v10', String(now));
        }
      } catch (e) {}
      return sid;
    }

    var sessionId = getSessionId();

    function touchSession() {
      try {
        if (window.sessionStorage && sessionId) {
          window.sessionStorage.setItem('tas_sts_v10', String(Date.now()));
        }
      } catch (e) {}
    }

    function getWhitelistedParams() {
      var res = { rf: '', us: '', um: '' };
      try {
        var sp = new URLSearchParams(loc.search || '');
        res.rf = (sp.get('ref') || '').slice(0, 48);
        res.us = (sp.get('utm_source') || '').slice(0, 48);
        res.um = (sp.get('utm_medium') || '').slice(0, 48);
      } catch (e) {}
      return res;
    }

    var qp = getWhitelistedParams();

    function safeSelector(el) {
      if (!el || !el.tagName) return '';
      var tag = String(el.tagName).toLowerCase().replace(/[^a-z0-9]/g, '');
      var id = el.id ? '#' + String(el.id).replace(/[^a-zA-Z0-9_\-]/g, '').slice(0, 28) : '';
      if (id.length > 1) return (tag + id).slice(0, 60);
      var cls = '';
      if (typeof el.className === 'string' && el.className.trim() !== '') {
        var firstCls = el.className.trim().split(/\s+/)[0].replace(/[^a-zA-Z0-9_\-]/g, '').slice(0, 24);
        if (firstCls) cls = '.' + firstCls;
      }
      return (tag + cls).slice(0, 60);
    }

    function computeScrollPct() {
      try {
        var docEl = document.documentElement;
        var body = document.body;
        var scrollTop = window.pageYOffset || (docEl && docEl.scrollTop) || (body && body.scrollTop) || 0;
        var winH = window.innerHeight || (docEl && docEl.clientHeight) || 0;
        var docH = Math.max(
          (body && body.scrollHeight) || 0,
          (docEl && docEl.scrollHeight) || 0,
          winH
        );
        if (docH <= winH + 40) return 100;
        var pct = Math.round(((scrollTop + winH) / docH) * 100);
        return pct < 0 ? 0 : (pct > 100 ? 100 : pct);
      } catch (e) {
        return 0;
      }
    }

    scrollMax = computeScrollPct();

    function probeGa4Blocked() {
      try {
        var hasGtmTag = Boolean(
          document.querySelector('script[src*="googletagmanager.com"], script[src*="google-analytics.com"]')
        );
        if (!hasGtmTag) {
          gaBlocked = -1;
          return;
        }
        var gtmObj = window.google_tag_manager;
        var loaded = Boolean(gtmObj && typeof gtmObj === 'object' && Object.keys(gtmObj).length > 0);
        if (loaded) {
          gaBlocked = 0;
        } else if (navigator.onLine !== false) {
          gaBlocked = 1;
        }
      } catch (e) {}
    }

    function sendPayload(evType, extraUtilityKey) {
      try {
        var curPath = String(loc.pathname || '/');
        var bodyObj = {
          ev: evType,
          p: curPath,
          sid: sessionId,
          ad: aatPending,
          at: aatTotal,
          sm: scrollMax,
          sf: scrollFast,
          km: kinMoves > 60 ? 60 : kinMoves,
          vs: (visSeen && rafVerified) ? 1 : visSeen,
          wd: navigator.webdriver ? 1 : 0,
          sw: (window.screen && window.screen.width) || 0,
          vw: window.innerWidth || 0,
          dp: window.devicePixelRatio || 1,
          lg: (document.documentElement && document.documentElement.lang) || navigator.language || 'id',
          gb: gaBlocked,
          rc: ragePending,
          dc: deadPending,
          ft: lastFrictionTarget,
          uk: extraUtilityKey || '',
          ru: evType === 'init' ? String(document.referrer || '').slice(0, 260) : '',
          rf: qp.rf,
          us: qp.us,
          um: qp.um
        };

        aatPending = 0;
        ragePending = 0;
        deadPending = 0;

        var json = JSON.stringify(bodyObj);
        if (navigator.sendBeacon) {
          var blob = new Blob([json], { type: 'text/plain;charset=UTF-8' });
          if (navigator.sendBeacon(ENDPOINT, blob)) return;
        }
        if (typeof window.fetch === 'function') {
          window.fetch(ENDPOINT, {
            method: 'POST',
            body: json,
            headers: { 'Content-Type': 'text/plain;charset=UTF-8' },
            credentials: 'same-origin',
            keepalive: true
          }).catch(function () {});
        }
      } catch (e) {}
    }

    function trackUtility(key, oncePerPage) {
      var clean = String(key || '').toLowerCase().replace(/[^a-z0-9_\-]/g, '').slice(0, 40);
      if (!clean) return;
      var dedupeKey = String(loc.pathname || '/') + '|' + clean;
      if (oncePerPage !== false && firedUtilities[dedupeKey]) return;
      firedUtilities[dedupeKey] = 1;
      sendPayload('utility', clean);
    }

    window.TAS = {
      track: function (key) {
        trackUtility(key, false);
      }
    };

    // Kinematic human entropy & input freshness listeners (passive, zero keylogging)
    window.addEventListener('pointermove', function (e) {
      var now = Date.now();
      lastInputTs = now;
      visSeen = 1;
      if (now - lastPtrSampleTs < 240) return;
      lastPtrSampleTs = now;
      var x = e.clientX || 0;
      var y = e.clientY || 0;
      if (lastPtrX >= 0 && (Math.abs(x - lastPtrX) > 6 || Math.abs(y - lastPtrY) > 6)) {
        kinMoves++;
      }
      lastPtrX = x;
      lastPtrY = y;
    }, { passive: true });

    window.addEventListener('touchstart', function () {
      lastInputTs = Date.now();
      visSeen = 1;
      kinMoves++;
    }, { passive: true });

    window.addEventListener('keydown', function () {
      lastInputTs = Date.now();
      visSeen = 1;
      kinMoves++;
    }, { passive: true });

    var lastScrollSampleTs = 0;
    window.addEventListener('scroll', function () {
      var now = Date.now();
      lastInputTs = now;
      visSeen = 1;
      if (now - lastScrollSampleTs < 220) return;
      lastScrollSampleTs = now;
      kinMoves++;
      var pct = computeScrollPct();
      if (pct > scrollMax) {
        scrollMax = pct;
        if (scrollMax >= 75 && now - openTs < 3800 && kinMoves <= 6) {
          scrollFast = 1;
        }
      }
    }, { passive: true });

    // Rage-click & Dead-click detector + Zone-Adaptive Utility listeners
    var clickRing = [];
    document.addEventListener('click', function (e) {
      var now = Date.now();
      lastInputTs = now;
      kinMoves++;
      var target = e.target;
      if (!target || !target.tagName) return;

      var curP = String(loc.pathname || '/').toLowerCase();
      var inGamePlay = curP.indexOf('/games/play/') === 0;

      // 1. Rage-click check (skip inside active game play pages where rapid clicking is gameplay)
      if (!inGamePlay) {
        var cx = e.clientX || 0;
        var cy = e.clientY || 0;
        clickRing.push({ t: now, x: cx, y: cy });
        if (clickRing.length > 4) clickRing.shift();
        if (clickRing.length >= 3) {
          var c0 = clickRing[clickRing.length - 3];
          var c2 = clickRing[clickRing.length - 1];
          var dist = Math.sqrt(Math.pow(c2.x - c0.x, 2) + Math.pow(c2.y - c0.y, 2));
          if (c2.t - c0.t <= 800 && dist <= 40) {
            ragePending++;
            lastFrictionTarget = safeSelector(target);
            clickRing = [];
          }
        }
      }

      // 2. Interactive element lookup for Zone Utility & Dead-Click check
      var interactive = target.closest
        ? target.closest('a, button, input, select, textarea, label, summary, iframe, canvas, [role="button"], [role="tab"], [data-action]')
        : null;

      if (interactive) {
        var href = String(interactive.getAttribute('href') || '').toLowerCase();
        var idCls = (String(interactive.id || '') + ' ' + String(interactive.className || '')).toLowerCase();

        // Zone 1: Company Profile B2B utility signals
        if (
          curP.indexOf('/teknotools') !== 0 &&
          curP.indexOf('/games') !== 0 &&
          curP.indexOf('/teknoresearch') !== 0 &&
          curP.indexOf('/teknotaxai') !== 0
        ) {
          if (href.indexOf('wa.me') !== -1 || href.indexOf('whatsapp.com') !== -1 || href.indexOf('tel:') === 0 || href.indexOf('mailto:') === 0) {
            trackUtility('b2b_contact_cta', true);
          } else if (curP.indexOf('kalkulator-boq') !== -1 && interactive.tagName === 'BUTTON') {
            trackUtility('boq_calculated', true);
          }
        }

        // Zone 2: TeknoTools execution signals
        if (curP.indexOf('/teknotools/') === 0) {
          var isToolRoute =
            /^\/teknotools\/(id|en)\/[a-z0-9\-]+\/?$/.test(curP) &&
            !/\/(tentang|about|kebijakan-privasi|privacy-policy|syarat-ketentuan|terms|kontak|contact|harga|pricing|masuk|login|daftar|register|request-tool)\/?$/.test(curP);
          if (isToolRoute && (interactive.tagName === 'BUTTON' || interactive.hasAttribute('download')) && interactive.closest('main')) {
            trackUtility('tool_executed', true);
          }
        }

        // Zone 4: TeknoResearch PDF & Citation signals
        if (curP.indexOf('/teknoresearch') === 0) {
          if (href.indexOf('.pdf') !== -1 || interactive.hasAttribute('download')) {
            trackUtility('paper_pdf_download', true);
          } else if (idCls.indexOf('cit') !== -1 || interactive.hasAttribute('data-copy')) {
            trackUtility('citation_copied', true);
          }
        }

        // Zone 5: TeknoTaxAI simulator & planner signals
        if (curP.indexOf('/teknotaxai') === 0 && interactive.tagName === 'BUTTON' && interactive.closest('main')) {
          if (curP.indexOf('/simulators/') !== -1) {
            trackUtility('tax_sim_completed', true);
          } else if (curP.indexOf('/planner') !== -1) {
            trackUtility('tax_planner_query', true);
          }
        }
      } else if (!inGamePlay) {
        // Non-interactive target clicked: check after 450ms if URL or hash changed
        var preHref = loc.href;
        var selSnap = safeSelector(target);
        window.setTimeout(function () {
          if (loc.href === preHref && selSnap && selSnap !== 'body' && selSnap !== 'html' && selSnap !== 'main') {
            deadPending++;
            lastFrictionTarget = selSnap;
          }
        }, 450);
      }
    }, true);

    document.addEventListener('submit', function () {
      var curP = String(loc.pathname || '/').toLowerCase();
      if (curP.indexOf('kontak') !== -1) {
        trackUtility('survey_booking', true);
      } else if (curP.indexOf('/teknotaxai/planner') === 0) {
        trackUtility('tax_planner_query', true);
      } else if (curP.indexOf('/teknotaxai/') === 0 && curP.indexOf('/simulators/') !== -1) {
        trackUtility('tax_sim_completed', true);
      }
    }, true);

    // 1-second Active Attention Clock (AAT) + SPA route tracker
    var tickCount = 0;
    var lastTrackedPath = path;
    window.setInterval(function () {
      if (document.visibilityState === 'visible') {
        visSeen = 1;
        var curP = String(loc.pathname || '/').toLowerCase();
        var activeEl = document.activeElement;
        var inIframeGame = curP.indexOf('/games/play/') === 0 || Boolean(activeEl && activeEl.tagName === 'IFRAME');
        if (inIframeGame && activeEl && activeEl.tagName === 'IFRAME') {
          lastInputTs = Date.now();
        }
        var idleLimit = inIframeGame ? 90000 : 30000;
        if (Date.now() - lastInputTs <= idleLimit) {
          aatTotal++;
          aatPending++;
          touchSession();

          // Zone 3: TeknoGame active gameplay milestone (>= 20s active on /games/play/*)
          if (curP.indexOf('/games/play/') === 0 && aatTotal >= 20) {
            trackUtility('game_active_play', true);
          }
          // Zone 4: TeknoResearch scholarly deep-read milestone (>= 45s active & >= 70% scroll on paper)
          if (curP.indexOf('/teknoresearch/') === 0 && curP.indexOf('/papers/') !== -1 && aatTotal >= 45 && scrollMax >= 70) {
            trackUtility('paper_deep_read', true);
          }
        }
      }

      // SPA / Next.js client navigation check
      if (loc.pathname !== lastTrackedPath) {
        if (aatPending > 0 || ragePending > 0 || deadPending > 0) {
          sendPayload('leave', '');
        }
        lastTrackedPath = loc.pathname;
        openTs = Date.now();
        aatTotal = 0;
        aatPending = 0;
        scrollMax = computeScrollPct();
        scrollFast = 0;
        sendPayload('init', '');
      }

      tickCount++;
      if (initSent && tickCount % 45 === 0 && (aatPending > 0 || ragePending > 0 || deadPending > 0)) {
        sendPayload('pulse', '');
      }
    }, 1000);

    // Initial probe + first beacon at 2.65s (allows GTM/GA4 to settle so ga_blocked is accurate on first packet)
    window.setTimeout(function () {
      probeGa4Blocked();
      if (!initSent) {
        initSent = true;
        leaveSent = false;
        sendPayload('init', '');
      }
    }, 2650);

    function flushOnHide() {
      if (!initSent) {
        probeGa4Blocked();
        initSent = true;
        leaveSent = true;
        sendPayload('init', '');
        return;
      }
      if (!leaveSent && (aatPending > 0 || ragePending > 0 || deadPending > 0)) {
        leaveSent = true;
        sendPayload('leave', '');
      }
    }

    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'hidden') {
        flushOnHide();
      } else {
        visSeen = 1;
        leaveSent = false;
        lastInputTs = Date.now();
      }
    });

    window.addEventListener('pagehide', flushOnHide);
  } catch (err) {
    // Silent fail-safe: never disrupt public portals
  }
})();
