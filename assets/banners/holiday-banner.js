/**
 * PT Teknotama Prakarsa Mulia — Multi-Portal Holiday & Promo Banner Loader
 * Zero dependencies, strict DOM textContent (XSS-safe), React 19 hydration-safe.
 */
(function () {
  'use strict';

  var MANIFEST_URL = '/assets/banners/active_banners.json?v=20261228';
  var THEME_MAP = {
    holiday_purple_gold: {
      ribbonBg: 'linear-gradient(90deg, #1b0b36 0%, #3b1469 50%, #7c183c 100%)',
      ribbonBorder: 'rgba(251, 191, 36, 0.4)',
      cardBg: 'linear-gradient(115deg, #180930 0%, #2a0f4d 58%, #4d1344 100%)',
      overlay: 'linear-gradient(90deg, rgba(20,7,42,0.94) 0%, rgba(28,10,56,0.82) 48%, rgba(28,10,56,0.22) 100%)',
      badgeBg: 'rgba(251, 191, 36, 0.16)',
      badgeBorder: 'rgba(251, 191, 36, 0.5)',
      badgeText: '#fde68a',
      accent: '#fbbf24',
      ctaBg: '#d9141d',
      ctaText: '#ffffff'
    },
    crimson: {
      ribbonBg: 'linear-gradient(90deg, #090d16 0%, #7f1d1d 55%, #b50e16 100%)',
      ribbonBorder: 'rgba(248, 113, 113, 0.45)',
      cardBg: 'linear-gradient(115deg, #090d16 0%, #3b0d14 60%, #7f1d1d 100%)',
      overlay: 'linear-gradient(90deg, rgba(9,13,22,0.94) 0%, rgba(20,10,16,0.82) 50%, rgba(20,10,16,0.25) 100%)',
      badgeBg: 'rgba(217, 20, 29, 0.2)',
      badgeBorder: 'rgba(248, 113, 113, 0.5)',
      badgeText: '#fecaca',
      accent: '#f87171',
      ctaBg: '#d9141d',
      ctaText: '#ffffff'
    },
    ramadan_emerald: {
      ribbonBg: 'linear-gradient(90deg, #06281e 0%, #065f46 55%, #047857 100%)',
      ribbonBorder: 'rgba(251, 191, 36, 0.4)',
      cardBg: 'linear-gradient(115deg, #04211a 0%, #064e3b 58%, #0f5132 100%)',
      overlay: 'linear-gradient(90deg, rgba(4,33,26,0.94) 0%, rgba(6,78,59,0.82) 50%, rgba(6,78,59,0.25) 100%)',
      badgeBg: 'rgba(251, 191, 36, 0.16)',
      badgeBorder: 'rgba(251, 191, 36, 0.45)',
      badgeText: '#fde68a',
      accent: '#fbbf24',
      ctaBg: '#059669',
      ctaText: '#ffffff'
    },
    imlek_gold: {
      ribbonBg: 'linear-gradient(90deg, #450a0a 0%, #991b1b 52%, #b45309 100%)',
      ribbonBorder: 'rgba(251, 191, 36, 0.55)',
      cardBg: 'linear-gradient(115deg, #3b0a0a 0%, #7f1d1d 58%, #92400e 100%)',
      overlay: 'linear-gradient(90deg, rgba(59,10,10,0.94) 0%, rgba(127,29,29,0.82) 50%, rgba(127,29,29,0.25) 100%)',
      badgeBg: 'rgba(251, 191, 36, 0.2)',
      badgeBorder: 'rgba(251, 191, 36, 0.6)',
      badgeText: '#fef08a',
      accent: '#facc15',
      ctaBg: '#d97706',
      ctaText: '#ffffff'
    }
  };

  function getPropertyId() {
    var p = (window.location.pathname || '/').toLowerCase();
    if (p === '/games' || p.indexOf('/games/') === 0) return 'teknogame';
    if (p === '/teknotools' || p.indexOf('/teknotools/') === 0) return 'teknotools';
    if (p === '/teknoresearch' || p.indexOf('/teknoresearch/') === 0) return 'teknoresearch';
    if (p === '/teknotaxai' || p.indexOf('/teknotaxai/') === 0) return 'teknotaxai';
    return 'company_profile';
  }

  function isPortalHome(propId) {
    var p = (window.location.pathname || '/').toLowerCase();
    if (propId === 'teknogame') {
      return p === '/games' || p === '/games/' || p === '/games/index.html';
    }
    if (propId === 'teknotools') {
      return p === '/teknotools' || p === '/teknotools/' || p === '/teknotools/id/' || p === '/teknotools/en/' || p === '/teknotools/id' || p === '/teknotools/en';
    }
    return p === '/' || p === '/index.html';
  }

  function getLang() {
    var d = document.documentElement;
    var raw = (d && (d.dataset && d.dataset.lang || d.lang)) || 'id';
    return String(raw).toLowerCase().indexOf('en') === 0 ? 'en' : 'id';
  }

  function getWibDate() {
    try {
      return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date());
    } catch (e) {
      var now = new Date();
      var wib = new Date(now.getTime() + 7 * 3600 * 1000);
      return wib.toISOString().slice(0, 10);
    }
  }

  function safeUrl(raw) {
    var s = String(raw || '').trim();
    if (!s) return '';
    if (s.charAt(0) === '/' && s.charAt(1) !== '/') return s;
    if (/^https:\/\/(?:www\.)?teknotama\.com(?:\/|$)/i.test(s)) return s;
    return '';
  }

  function storageKey(banner, part) {
    var stamp = String(banner.updated_at || banner.start_date || '1').replace(/[^a-zA-Z0-9]/g, '');
    return 'tkt_banner_hide_' + String(banner.id || 'promo').replace(/[^a-zA-Z0-9_-]/g, '') + '_' + stamp + '_' + part;
  }

  function isHidden(key) {
    try { return window.localStorage.getItem(key) === '1'; } catch (e) { return false; }
  }

  function setHidden(key) {
    try { window.localStorage.setItem(key, '1'); } catch (e) {}
  }

  function injectStyles() {
    if (document.getElementById('tkt-holiday-banner-css')) return;
    var css = [
      '#tkt-holiday-ribbon,#tkt-holiday-hero-card{box-sizing:border-box;font-family:Plus Jakarta Sans,system-ui,-apple-system,sans-serif;}',
      '#tkt-holiday-ribbon *,#tkt-holiday-hero-card *{box-sizing:border-box;}',
      '#tkt-holiday-ribbon{position:relative;z-index:60;width:100%;max-width:100%;color:#ffffff;padding:8px 12px;border-bottom-width:1px;border-bottom-style:solid;}',
      '.tkt-hb-rib-in{max-width:1280px;margin:0 auto;display:flex;align-items:center;justify-content:center;gap:10px;min-width:0;}',
      '.tkt-hb-rib-txt{margin:0;font-size:12px;line-height:1.35;font-weight:600;text-align:center;flex:1 1 auto;min-width:0;word-break:break-word;}',
      '.tkt-hb-close{appearance:none;-webkit-appearance:none;padding:0;border:1px solid rgba(255,255,255,0.28);background:rgba(15,23,42,0.45);color:#fff;border-radius:9999px;min-width:32px;min-height:32px;width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;line-height:0;cursor:pointer;flex:0 0 auto;transition:background .15s ease;}',
      '.tkt-hb-close:hover{background:rgba(217,20,29,0.85);border-color:rgba(255,255,255,0.55);}',
      '#tkt-holiday-hero-card{position:relative;overflow:hidden;border-radius:20px;margin:16px 0 12px 0;border:1px solid rgba(251,191,36,0.35);box-shadow:0 16px 40px -16px rgba(15,23,42,0.55);color:#fff;min-height:168px;max-width:100%;}',
      '.tkt-hb-card-bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:right center;pointer-events:none;z-index:0;}',
      '.tkt-hb-card-ov{position:absolute;inset:0;pointer-events:none;z-index:1;}',
      '.tkt-hb-card-body{position:relative;z-index:2;padding:20px 52px 20px 22px;display:flex;flex-direction:column;gap:8px;max-width:680px;}',
      '.tkt-hb-brand-row{display:flex;align-items:center;flex-wrap:wrap;gap:8px;}',
      '.tkt-hb-logo{height:26px;width:auto;border-radius:6px;object-fit:cover;display:block;flex:0 0 auto;border:1px solid rgba(255,255,255,0.18);box-shadow:0 2px 8px rgba(0,0,0,0.35);}',
      '.tkt-hb-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:9999px;font-size:11px;font-weight:700;letter-spacing:0.03em;border-width:1px;border-style:solid;line-height:1.2;}',
      '.tkt-hb-title{margin:0;font-size:clamp(18px,2.5vw,26px);line-height:1.2;font-weight:800;letter-spacing:-0.015em;color:#fff;word-break:break-word;}',
      '.tkt-hb-msg{margin:0;font-size:13px;line-height:1.5;color:rgba(241,245,249,0.92);max-width:580px;word-break:break-word;}',
      '.tkt-hb-cta{display:inline-flex;align-items:center;gap:6px;align-self:flex-start;margin-top:4px;padding:8px 16px;border-radius:9999px;font-size:12px;font-weight:700;text-decoration:none;box-shadow:0 6px 18px rgba(0,0,0,0.3);transition:transform .15s ease,opacity .15s ease;}',
      '.tkt-hb-cta:hover{transform:translateY(-1px);opacity:0.94;}',
      '.tkt-hb-card-close{position:absolute;top:12px;right:12px;z-index:3;}',
      '@media (max-width:640px){.tkt-hb-card-body{padding:16px 46px 16px 16px;}.tkt-hb-msg{font-size:12px;}.tkt-hb-rib-txt{font-size:11px;text-align:left;}}'
    ].join('\n');
    var style = document.createElement('style');
    style.id = 'tkt-holiday-banner-css';
    style.textContent = css;
    (document.head || document.documentElement).appendChild(style);
  }

  function createCloseSvg() {
    var ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('width', '14');
    svg.setAttribute('height', '14');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2.5');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    svg.style.display = 'block';
    ['M18 6 6 18', 'm6 6 12 12'].forEach(function (d) {
      var path = document.createElementNS(ns, 'path');
      path.setAttribute('d', d);
      svg.appendChild(path);
    });
    return svg;
  }

  function removeExisting(id) {
    var el = document.getElementById(id);
    if (el && el.parentNode) el.parentNode.removeChild(el);
  }

  function renderRibbon(banner, lang, theme) {
    removeExisting('tkt-holiday-ribbon');
    if (!banner.show_ribbon) return;
    var key = storageKey(banner, 'ribbon');
    if (banner.dismissible && isHidden(key)) return;
    var txt = lang === 'en' ? (banner.ribbon_en || banner.ribbon_id || banner.title_en || banner.title_id) : (banner.ribbon_id || banner.title_id);
    if (!txt) return;

    var bar = document.createElement('div');
    bar.id = 'tkt-holiday-ribbon';
    bar.setAttribute('role', 'region');
    bar.setAttribute('aria-label', lang === 'en' ? 'Holiday Announcement' : 'Pengumuman Hari Raya');
    bar.style.background = theme.ribbonBg;
    bar.style.borderBottomColor = theme.ribbonBorder;

    var inner = document.createElement('div');
    inner.className = 'tkt-hb-rib-in';

    var p = document.createElement('p');
    p.className = 'tkt-hb-rib-txt';
    var star = document.createElement('span');
    star.setAttribute('aria-hidden', 'true');
    star.style.color = theme.accent;
    star.textContent = '\u2728 ';
    p.appendChild(star);
    p.appendChild(document.createTextNode(txt));
    inner.appendChild(p);

    if (banner.dismissible) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'tkt-hb-close';
      btn.setAttribute('aria-label', lang === 'en' ? 'Close announcement' : 'Tutup pengumuman');
      btn.appendChild(createCloseSvg());
      btn.addEventListener('click', function () {
        setHidden(key);
        removeExisting('tkt-holiday-ribbon');
      });
      inner.appendChild(btn);
    }

    bar.appendChild(inner);
    if (document.body.firstChild) {
      document.body.insertBefore(bar, document.body.firstChild);
    } else {
      document.body.appendChild(bar);
    }
  }

  function renderHeroCard(banner, lang, propId, theme) {
    removeExisting('tkt-holiday-hero-card');
    if (!banner.show_hero_card || !isPortalHome(propId)) return;
    var key = storageKey(banner, 'card');
    if (banner.dismissible && isHidden(key)) return;

    var mainEl = document.querySelector('main');
    if (!mainEl) return;

    var card = document.createElement('section');
    card.id = 'tkt-holiday-hero-card';
    card.setAttribute('aria-label', lang === 'en' ? 'Holiday Greeting Card' : 'Kartu Ucapan Hari Raya');
    card.style.background = theme.cardBg;

    var imgUrl = safeUrl(banner.image_url);
    if (imgUrl) {
      var img = document.createElement('img');
      img.className = 'tkt-hb-card-bg';
      img.src = imgUrl;
      img.alt = '';
      img.setAttribute('aria-hidden', 'true');
      img.decoding = 'async';
      card.appendChild(img);
    }

    var ov = document.createElement('div');
    ov.className = 'tkt-hb-card-ov';
    ov.style.background = theme.overlay;
    card.appendChild(ov);

    var body = document.createElement('div');
    body.className = 'tkt-hb-card-body';

    var brandRow = document.createElement('div');
    brandRow.className = 'tkt-hb-brand-row';
    var logo = document.createElement('img');
    logo.className = 'tkt-hb-logo';
    logo.src = '/img/teknotama_logo.jpeg';
    logo.alt = 'PT Teknotama Prakarsa Mulia';
    brandRow.appendChild(logo);

    var badgeText = lang === 'en' ? (banner.badge_en || banner.badge_id) : (banner.badge_id || 'PT Teknotama Prakarsa Mulia');
    if (badgeText) {
      var badge = document.createElement('span');
      badge.className = 'tkt-hb-badge';
      badge.style.background = theme.badgeBg;
      badge.style.borderColor = theme.badgeBorder;
      badge.style.color = theme.badgeText;
      badge.textContent = badgeText;
      brandRow.appendChild(badge);
    }
    body.appendChild(brandRow);

    var title = document.createElement('h2');
    title.className = 'tkt-hb-title';
    title.textContent = lang === 'en' ? (banner.title_en || banner.title_id) : banner.title_id;
    body.appendChild(title);

    var msgText = lang === 'en' ? (banner.message_en || banner.message_id) : banner.message_id;
    if (msgText) {
      var msg = document.createElement('p');
      msg.className = 'tkt-hb-msg';
      msg.textContent = msgText;
      body.appendChild(msg);
    }

    var ctaUrl = safeUrl(banner.cta_url);
    var ctaLabel = lang === 'en' ? (banner.cta_label_en || banner.cta_label_id) : banner.cta_label_id;
    if (!ctaUrl && propId === 'teknogame' && String(banner.id || '').indexOf('natal') !== -1) {
      ctaUrl = '/games/play/fruit-christmas';
      ctaLabel = lang === 'en' ? 'Play Christmas Edition \u2192' : 'Main Edisi Natal \u2192';
    }
    if (ctaUrl && ctaLabel) {
      var a = document.createElement('a');
      a.className = 'tkt-hb-cta';
      a.href = ctaUrl;
      a.style.background = theme.ctaBg;
      a.style.color = theme.ctaText;
      a.textContent = ctaLabel;
      body.appendChild(a);
    }

    card.appendChild(body);

    if (banner.dismissible) {
      var closeBtn = document.createElement('button');
      closeBtn.type = 'button';
      closeBtn.className = 'tkt-hb-close tkt-hb-card-close';
      closeBtn.setAttribute('aria-label', lang === 'en' ? 'Close greeting card' : 'Tutup kartu ucapan');
      closeBtn.appendChild(createCloseSvg());
      closeBtn.addEventListener('click', function () {
        setHidden(key);
        removeExisting('tkt-holiday-hero-card');
      });
      card.appendChild(closeBtn);
    }

    var insertTarget = mainEl.firstElementChild || mainEl.firstChild;
    if (insertTarget && insertTarget.tagName === 'SCRIPT') {
      insertTarget = insertTarget.nextElementSibling || null;
    }
    if (insertTarget) {
      mainEl.insertBefore(card, insertTarget);
    } else {
      mainEl.appendChild(card);
    }
  }

  function applyBanner(banner) {
    var propId = getPropertyId();
    var lang = getLang();
    var theme = THEME_MAP[banner.theme] || THEME_MAP.holiday_purple_gold;
    injectStyles();
    renderRibbon(banner, lang, theme);
    renderHeroCard(banner, lang, propId, theme);

    var lastPath = window.location.pathname;
    var checkRoute = function () {
      if (window.location.pathname !== lastPath) {
        lastPath = window.location.pathname;
        renderHeroCard(banner, getLang(), propId, theme);
      }
    };
    window.addEventListener('popstate', checkRoute);
    document.addEventListener('click', function () {
      window.setTimeout(checkRoute, 220);
    }, true);
  }

  function boot() {
    var propId = getPropertyId();
    if (typeof window.fetch !== 'function') return;
    window.fetch(MANIFEST_URL, { cache: 'no-cache', credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (!data || !Array.isArray(data.banners)) return;
        var today = getWibDate();
        var match = null;
        for (var i = 0; i < data.banners.length; i++) {
          var b = data.banners[i];
          if (!b || !b.enabled) continue;
          if (!Array.isArray(b.targets) || b.targets.indexOf(propId) === -1) continue;
          if (b.start_date && today < b.start_date) continue;
          if (b.end_date && today > b.end_date) continue;
          match = b;
          break;
        }
        if (match) applyBanner(match);
      })
      .catch(function () {});
  }

  if (document.readyState === 'complete') {
    window.setTimeout(boot, 150);
  } else {
    window.addEventListener('load', function () {
      window.setTimeout(boot, 150);
    });
  }
})();
