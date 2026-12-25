/**
 * Tool #8 Logic: AI PR & KOL Strategist DSS (Hybrid Cloud Run Micro-API Proxy)
 */
(function () {
  'use strict';

  var rootEl = document.getElementById('tkt-dss-tool');
  var form = document.getElementById('dss-audit-form');
  if (!rootEl || !form) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var API_ENDPOINT = '/teknotools/api/pr-kol-dss.php';

  var state = {
    mode: 'live',
    token: '',
    presets: [],
    lastResult: null,
    lastDossierMd: '',
    loadingTimerId: null,
    loadingTickId: null,
    simTimerId: null
  };

  // Elements
  var modeBtns = document.querySelectorAll('[data-dss-mode]');
  var liveField = document.getElementById('dss-live-field');
  var presetField = document.getElementById('dss-preset-field');
  var customField = document.getElementById('dss-custom-field');
  var sampleChipsWrap = document.getElementById('dss-sample-chips');

  var kwInput = document.getElementById('dss-keyword-input');
  var presetSelect = document.getElementById('dss-preset-select');
  var nicheSelect = document.getElementById('dss-niche-select');
  var budgetInput = document.getElementById('dss-budget-input');
  var customTextInput = document.getElementById('dss-custom-text');
  var customGeminiInput = document.getElementById('dss-custom-gemini');
  var forceRefreshCheck = document.getElementById('dss-force-refresh');
  var submitBtn = document.getElementById('dss-submit-btn');
  var submitLabel = document.getElementById('dss-submit-label');

  var engineDot = document.getElementById('dss-engine-dot');
  var engineStatusText = document.getElementById('dss-engine-status-text');
  var loadingBox = document.getElementById('dss-loading-box');
  var loadingBar = document.getElementById('dss-loading-bar');
  var loadingTimerEl = document.getElementById('dss-loading-timer');
  var errorBox = document.getElementById('dss-error-box');
  var resultsRoot = document.getElementById('dss-results-root');

  var tabBtns = document.querySelectorAll('[data-dss-tab]');
  var tabPanels = {
    health: document.getElementById('dss-panel-health'),
    brief: document.getElementById('dss-panel-brief'),
    kol: document.getElementById('dss-panel-kol'),
    budget: document.getElementById('dss-panel-budget'),
    export: document.getElementById('dss-panel-export')
  };

  // Helper formatters
  function formatIdr(num) {
    var val = Math.round(Number(num) || 0);
    return 'Rp ' + val.toLocaleString('en-US');
  }

  function safeExternalUrl(raw) {
    var s = String(raw || '').trim();
    if (/^https?:\/\//i.test(s)) return s;
    return '';
  }

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function setError(msg) {
    if (!msg) {
      errorBox.classList.add('hidden');
      errorBox.textContent = '';
      return;
    }
    errorBox.textContent = String(msg);
    errorBox.classList.remove('hidden');
  }

  function formatTimestamp() {
    var d = new Date();
    return d.toISOString().slice(0, 10);
  }

  function switchMode(newMode) {
    state.mode = newMode;
    modeBtns.forEach(function (btn) {
      var active = btn.getAttribute('data-dss-mode') === newMode;
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
      btn.className = active
        ? 'dss-mode-btn min-h-[44px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold border border-brand-600 bg-brand-600 text-white transition-all'
        : 'dss-mode-btn min-h-[44px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-brand-500 transition-all';
    });

    liveField.classList.toggle('hidden', newMode === 'preset');
    presetField.classList.toggle('hidden', newMode !== 'preset');
    customField.classList.toggle('hidden', newMode !== 'custom');
    if (sampleChipsWrap) {
      sampleChipsWrap.classList.toggle('hidden', newMode !== 'live');
    }

    if (newMode === 'custom' && (!kwInput.value || kwInput.value === 'tolak angin')) {
      kwInput.value = isId ? 'Brand Saya (Custom VoC)' : 'My Brand (Custom VoC)';
    }
  }

  function switchTab(tabKey) {
    tabBtns.forEach(function (btn) {
      var active = btn.getAttribute('data-dss-tab') === tabKey;
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
      btn.className = active
        ? 'dss-tab-btn min-h-[44px] whitespace-nowrap px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-brand-600 text-white shadow-sm'
        : 'dss-tab-btn min-h-[44px] whitespace-nowrap px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700';
    });
    Object.keys(tabPanels).forEach(function (k) {
      if (tabPanels[k]) {
        tabPanels[k].classList.toggle('hidden', k !== tabKey);
      }
    });
  }

  function startLoading() {
    setError('');
    loadingBox.classList.remove('hidden');
    submitBtn.disabled = true;
    submitLabel.textContent = isId ? 'Menganalisis...' : 'Analyzing...';

    var startMs = Date.now();
    var pct = 15;
    loadingBar.style.width = pct + '%';
    loadingTimerEl.textContent = '0s';

    if (state.loadingTickId) clearInterval(state.loadingTickId);
    state.loadingTickId = setInterval(function () {
      var sec = Math.floor((Date.now() - startMs) / 1000);
      loadingTimerEl.textContent = sec + 's';
      pct = Math.min(92, pct + (pct < 60 ? 6 : 2));
      loadingBar.style.width = pct + '%';
    }, 600);
  }

  function stopLoading() {
    if (state.loadingTickId) {
      clearInterval(state.loadingTickId);
      state.loadingTickId = null;
    }
    loadingBox.classList.add('hidden');
    submitBtn.disabled = false;
    submitLabel.textContent = isId ? 'Analisis Brand & Rancang Strategi' : 'Audit Brand & Build Strategy';
  }

  function populatePresets(presets) {
    if (!presetSelect) return;
    presetSelect.textContent = '';
    var list = [];
    if (Array.isArray(presets)) {
      list = presets;
    } else if (presets && typeof presets === 'object') {
      list = Object.keys(presets).map(function (k) {
        var v = presets[k] || {};
        return {
          key: v.key || k,
          title: v.title || k,
          brand: v.brand || ''
        };
      });
    }
    if (list.length === 0) {
      var emptyOpt = el('option', '', isId ? 'Preset belum tersedia' : 'No presets loaded');
      emptyOpt.value = '';
      presetSelect.appendChild(emptyOpt);
      return;
    }
    list.forEach(function (p) {
      var opt = document.createElement('option');
      opt.value = p.key || '';
      var label = (p.title || p.key || 'Preset') + (p.brand ? ' (' + p.brand + ')' : '');
      opt.textContent = label;
      presetSelect.appendChild(opt);
    });
  }

  function renderQuotaStatus(q) {
    var txtEl = document.getElementById('dss-quota-text');
    if (!q || !txtEl) return;
    if (q.is_logged_in) {
      var bal = Number(q.credits_balance || 0);
      txtEl.textContent = isId
        ? ('Saldo Anda: ' + bal + ' Kredit AI (1 kredit / audit)')
        : ('Your Balance: ' + bal + ' AI Credits (1 credit / audit)');
      if (bal === 1 && window.TktAnalytics) {
        window.TktAnalytics.track('tkt_quota_warning', { used_count: 2, limit_count: 3 });
      }
    } else {
      var rem = Number(q.guest_remaining || 0);
      var lim = Number(q.guest_limit || 2);
      txtEl.textContent = isId
        ? ('Sisa coba tamu gratis: ' + rem + '/' + lim + ' • Daftar gratis dapat +3 Kredit AI')
        : ('Free guest trials left: ' + rem + '/' + lim + ' • Sign up free for +3 AI credits');
      if (rem === 1 && window.TktAnalytics) {
        window.TktAnalytics.track('tkt_quota_warning', { used_count: lim - rem, limit_count: lim });
      }
    }
  }

  function bootstrapApi() {
    return fetch(API_ENDPOINT + '?action=bootstrap', {
      method: 'GET',
      credentials: 'same-origin'
    })
      .then(function (resp) {
        return resp.text().then(function (txt) {
          var data = null;
          try { data = JSON.parse(txt); } catch (e) { data = null; }
          return { status: resp.status, data: data };
        });
      })
      .then(function (res) {
        if (!res.data || !res.data.ok) {
          engineDot.className = 'w-2 h-2 rounded-full bg-red-500';
          engineStatusText.textContent = (res.data && res.data.error) || (isId ? 'Konfigurasi Gateway Belum Aktif' : 'Gateway Config Pending');
          return false;
        }
        state.token = res.data.token || '';
        state.presets = res.data.presets || [];
        populatePresets(state.presets);
        if (res.data.quota) renderQuotaStatus(res.data.quota);

        var hStatus = (res.data.health && res.data.health.status) || 'waking_up';
        if (hStatus === 'healthy') {
          engineDot.className = 'w-2 h-2 rounded-full bg-emerald-500';
          engineStatusText.textContent = isId ? 'Cloud AI & Scraper Siap' : 'Cloud AI & Scraper Ready';
        } else {
          engineDot.className = 'w-2 h-2 rounded-full bg-amber-500';
          engineStatusText.textContent = isId ? 'Cloud Container Siaga (Cold-Start Ready)' : 'Cloud Container Standby (Cold-Start)';
        }
        return true;
      })
      .catch(function () {
        engineDot.className = 'w-2 h-2 rounded-full bg-red-500';
        engineStatusText.textContent = isId ? 'Gagal menghubungi gateway lokal' : 'Gateway unreachable';
        return false;
      });
  }

  function postAction(actionName, payload) {
    var executePost = function () {
      var reqBody = Object.assign({ action: actionName, token: state.token }, payload || {});
      return fetch(API_ENDPOINT + '?action=' + encodeURIComponent(actionName), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-TKT-TOKEN': state.token
        },
        body: JSON.stringify(reqBody)
      }).then(function (resp) {
        return resp.text().then(function (txt) {
          var data = null;
          try { data = JSON.parse(txt); } catch (e) { data = null; }
          if (data && data.token) state.token = data.token;
          return { status: resp.status, data: data };
        });
      });
    };

    if (!state.token) {
      return bootstrapApi().then(function (ok) {
        if (!ok || !state.token) {
          return { status: 503, data: { ok: false, error: isId ? 'Gateway layanan belum siap.' : 'Service gateway unavailable.' } };
        }
        return executePost();
      });
    }
    return executePost();
  }

  function renderCrisisGauge(crisisIndex, crisisLevel) {
    var score = Math.max(0, Math.min(100, Number(crisisIndex) || 0));
    var arcLen = 226.2;
    var offset = arcLen * (1 - score / 100);
    var arcEl = document.getElementById('dss-gauge-arc');
    var scoreEl = document.getElementById('dss-crisis-score');
    var badgeEl = document.getElementById('dss-crisis-level-badge');

    var strokeColor = '#10b981';
    var badgeCls = 'text-xs font-extrabold px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
    if (score >= 55) {
      strokeColor = '#dc2626';
      badgeCls = 'text-xs font-extrabold px-3 py-1 rounded-full bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300';
    } else if (score >= 26) {
      strokeColor = '#d97706';
      badgeCls = 'text-xs font-extrabold px-3 py-1 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
    }

    arcEl.setAttribute('stroke', strokeColor);
    arcEl.style.strokeDashoffset = String(offset.toFixed(1));
    scoreEl.textContent = String(score);
    badgeEl.className = badgeCls;
    badgeEl.textContent = crisisLevel || (score >= 55 ? 'HIGH RISK' : (score >= 26 ? 'GUARDED' : 'LOW RISK'));
  }

  function renderHealthTab(payload) {
    var d = payload.data || {};
    var sent = d.input_sentiment || {};
    var dist = sent.sentiment_distribution || {};
    var absa = sent.aspect_scores || {};
    var items = payload.raw_voice_of_customer || [];

    renderCrisisGauge(sent.crisis_index, sent.crisis_level);

    document.getElementById('dss-kpi-sentiment').textContent = String(sent.sentiment || 'neutral').toUpperCase();
    var pol = Number(sent.polarity_score || 0);
    document.getElementById('dss-kpi-polarity').textContent = (pol >= 0 ? '+' : '') + pol.toFixed(2);
    document.getElementById('dss-kpi-emotion').textContent = sent.dominant_emotion || 'Neutral';
    document.getElementById('dss-kpi-count').textContent = String(payload.data_points_analyzed || items.length || 0);

    var posPct = Number(dist.positive_pct || 0);
    var neuPct = Number(dist.neutral_pct || 0);
    var negPct = Number(dist.negative_pct || 0);
    document.getElementById('dss-bar-pos').style.width = posPct + '%';
    document.getElementById('dss-bar-neu').style.width = neuPct + '%';
    document.getElementById('dss-bar-neg').style.width = negPct + '%';
    document.getElementById('dss-dist-summary').textContent =
      (isId ? 'Positif ' : 'Pos ') + posPct + '% (' + (dist.positive || 0) + ') | ' +
      (isId ? 'Netral ' : 'Neu ') + neuPct + '% (' + (dist.neutral || 0) + ') | ' +
      (isId ? 'Negatif ' : 'Neg ') + negPct + '% (' + (dist.negative || 0) + ')';

    // Risk tags
    var riskWrap = document.getElementById('dss-risk-tags');
    riskWrap.textContent = '';
    var risks = Array.isArray(sent.triggered_risks) ? sent.triggered_risks : [];
    if (risks.length === 0) {
      riskWrap.appendChild(el('span', 'px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800', isId ? 'Nihil pemicu krisis berat' : 'No high-severity risk triggers'));
    } else {
      risks.forEach(function (r) {
        riskWrap.appendChild(el('span', 'px-2.5 py-0.5 rounded-full bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-800 font-semibold', r));
      });
    }

    // ABSA 5 Dimensions
    var absaGrid = document.getElementById('dss-absa-grid');
    absaGrid.textContent = '';
    Object.keys(absa).forEach(function (aspName) {
      var info = absa[aspName] || {};
      var aspScore = Number(info.score || 0);
      var card = el('div', 'rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-3.5 space-y-2');
      card.appendChild(el('p', 'text-xs font-extrabold text-slate-900 dark:text-white leading-snug', aspName));

      var row = el('div', 'flex items-center justify-between text-xs font-mono');
      row.appendChild(el('span', aspScore > 0.1 ? 'text-emerald-600 dark:text-emerald-400 font-bold' : (aspScore < -0.1 ? 'text-red-600 dark:text-red-400 font-bold' : 'text-slate-500'), (aspScore >= 0 ? '+' : '') + aspScore.toFixed(2)));
      row.appendChild(el('span', 'text-[11px] text-slate-500 dark:text-slate-400', info.status || 'Neutral'));
      card.appendChild(row);

      var barBg = el('div', 'w-full h-1.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden');
      var normPct = Math.round(((aspScore + 1) / 2) * 100);
      var barFill = el('div', aspScore >= 0 ? 'h-full bg-emerald-500' : 'h-full bg-red-500');
      barFill.style.width = Math.max(8, Math.min(100, normPct)) + '%';
      barBg.appendChild(barFill);
      card.appendChild(barBg);

      absaGrid.appendChild(card);
    });

    // Evidence Feed
    var evWrap = document.getElementById('dss-evidence-list');
    evWrap.textContent = '';
    if (items.length === 0) {
      evWrap.appendChild(el('p', 'text-xs text-slate-500', isId ? 'Tidak ada item bukti.' : 'No evidence items returned.'));
    } else {
      items.forEach(function (it) {
        var box = el('article', 'rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-3.5 space-y-2');
        var top = el('div', 'flex items-center justify-between gap-2 text-[11px]');
        top.appendChild(el('span', 'font-bold text-brand-700 dark:text-brand-300 truncate', (it.source || 'Source') + ' • ' + (it.author || '-')));

        var sLabel = String(it.sentiment || 'neutral').toLowerCase();
        var sCls = sLabel === 'positive'
          ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
          : (sLabel === 'negative' ? 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300');
        top.appendChild(el('span', 'px-2 py-0.5 rounded-full font-bold uppercase flex-shrink-0 ' + sCls, sLabel));
        box.appendChild(top);

        box.appendChild(el('p', 'text-xs text-slate-700 dark:text-slate-300 leading-relaxed break-words', it.text || ''));

        var foot = el('div', 'flex items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400');
        foot.appendChild(el('span', '', (it.date || '') + (it.dominant_emotion ? ' • ' + it.dominant_emotion : '')));
        var href = safeExternalUrl(it.url);
        if (href) {
          var link = el('a', 'font-bold text-brand-600 dark:text-brand-400 hover:underline', isId ? 'Buka Sumber' : 'Open Source');
          link.href = href;
          link.target = '_blank';
          link.rel = 'noopener noreferrer';
          foot.appendChild(link);
        }
        box.appendChild(foot);
        evWrap.appendChild(box);
      });
    }
  }

  function renderBriefTab(payload) {
    var d = payload.data || {};
    var brief = d.kol_brief || {};
    var roster = d.kol_roster || {};
    var aiMeta = payload.ai_generation_meta || {};

    var engBadge = document.getElementById('dss-ai-engine-badge');
    var isFallback = !!aiMeta.is_fallback;
    engBadge.className = isFallback
      ? 'font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'
      : 'font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
    engBadge.textContent = aiMeta.engine || 'Strategist AI';

    document.getElementById('dss-brief-niche-badge').textContent =
      (roster.effective_niche || brief['Inferred Niche'] || '-') +
      (roster.niche_detection_source ? ' (' + roster.niche_detection_source + ')' : '');

    document.getElementById('dss-brief-scct').textContent = brief['SCCT Strategy'] || '-';
    document.getElementById('dss-brief-objective').textContent = brief['Campaign Objective'] || '-';
    document.getElementById('dss-brief-angle').textContent = brief['Psychological Angle'] || '-';
    document.getElementById('dss-brief-persona').textContent = brief.Persona || '-';
    document.getElementById('dss-brief-storyline').textContent = brief.Storyline || '-';

    var guidelines = brief["KOL Do's and Don'ts"] || {};
    var dosEl = document.getElementById('dss-brief-dos');
    var dontsEl = document.getElementById('dss-brief-donts');
    dosEl.textContent = '';
    dontsEl.textContent = '';
    (guidelines.dos || []).forEach(function (item) {
      dosEl.appendChild(el('li', '', item));
    });
    (guidelines.donts || []).forEach(function (item) {
      dontsEl.appendChild(el('li', '', item));
    });

    var platEl = document.getElementById('dss-brief-platforms');
    platEl.textContent = '';
    var pMap = brief['Platform Distribution Angle'] || {};
    Object.keys(pMap).forEach(function (platName) {
      platEl.appendChild(el('dt', 'font-bold text-slate-900 dark:text-white', platName));
      platEl.appendChild(el('dd', 'text-slate-600 dark:text-slate-300 pb-1.5', pMap[platName]));
    });

    var ragEl = document.getElementById('dss-rag-list');
    ragEl.textContent = '';
    var frameworks = Array.isArray(d.retrieved_frameworks) ? d.retrieved_frameworks : [];
    frameworks.forEach(function (fw) {
      ragEl.appendChild(el('div', 'rounded-xl bg-white dark:bg-tech-card border border-slate-200 dark:border-slate-800 p-3 leading-relaxed', fw));
    });
  }

  function renderKolTab(payload) {
    var roster = (payload.data && payload.data.kol_roster) || {};
    var metrics = roster.aggregate_metrics || {};

    document.getElementById('dss-roster-strategy').textContent = roster.roster_strategy || '-';
    document.getElementById('dss-roster-rationale').textContent = roster.roster_rationale || '';
    document.getElementById('dss-roster-safety-pill').textContent =
      (isId ? 'Avg Safety: ' : 'Avg Brand Safety: ') + (metrics.average_brand_safety || '-');

    // Live Discovered Creators
    var liveWrap = document.getElementById('dss-live-creators');
    liveWrap.textContent = '';
    var liveList = Array.isArray(roster.discovered_real_creators) ? roster.discovered_real_creators : [];
    if (liveList.length === 0) {
      liveWrap.appendChild(el('p', 'text-xs text-slate-500 dark:text-slate-400', isId ? 'Tidak ada kreator live tambahan (mode preset/custom).' : 'No live scraped creators for preset/custom mode.'));
    } else {
      liveList.forEach(function (c) {
        var box = el('div', 'rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 space-y-2');
        var top = el('div', 'flex items-center justify-between gap-2');
        top.appendChild(el('p', 'text-sm font-extrabold text-slate-950 dark:text-white truncate', c.name || 'Creator'));
        top.appendChild(el('span', 'text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300', c.platform || 'Social'));
        box.appendChild(top);
        if (c.views) box.appendChild(el('p', 'text-xs font-mono text-brand-600 dark:text-brand-400', c.views));
        if (c.sample_content) box.appendChild(el('p', 'text-xs text-slate-600 dark:text-slate-300 line-clamp-2', c.sample_content));
        var href = safeExternalUrl(c.url);
        if (href) {
          var a = el('a', 'inline-flex text-xs font-bold text-brand-600 dark:text-brand-400 hover:underline', isId ? 'Lihat Kanal / Postingan' : 'Inspect Channel / Post');
          a.href = href;
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
          box.appendChild(a);
        }
        liveWrap.appendChild(box);
      });
    }

    // Benchmark Roster KOLs
    var kolWrap = document.getElementById('dss-benchmark-kols');
    kolWrap.textContent = '';
    var kolList = Array.isArray(roster.recommended_kols) ? roster.recommended_kols : [];
    kolList.forEach(function (k) {
      var card = el('div', 'rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 space-y-3 flex flex-col justify-between');
      var body = el('div', 'space-y-2');

      var head = el('div', 'flex items-start justify-between gap-2');
      var idBox = el('div', 'min-w-0');
      idBox.appendChild(el('p', 'text-sm font-extrabold text-slate-950 dark:text-white truncate', k.name));
      idBox.appendChild(el('p', 'text-xs font-mono text-slate-500 dark:text-slate-400 truncate', k.handle + ' • ' + k.primary_platform));
      head.appendChild(idBox);
      head.appendChild(el('span', 'text-[11px] font-extrabold px-2.5 py-0.5 rounded-full bg-brand-100 text-brand-800 dark:bg-brand-950/60 dark:text-brand-300 flex-shrink-0', k.tier));
      body.appendChild(head);

      var stats = el('div', 'grid grid-cols-3 gap-2 text-center bg-slate-50 dark:bg-tech-card rounded-xl p-2 text-[11px]');
      var st1 = el('div');
      st1.appendChild(el('p', 'text-slate-500 dark:text-slate-400', 'Followers'));
      st1.appendChild(el('p', 'font-bold font-mono text-slate-900 dark:text-white', Number(k.followers || 0).toLocaleString('en-US')));
      var st2 = el('div');
      st2.appendChild(el('p', 'text-slate-500 dark:text-slate-400', 'ER'));
      st2.appendChild(el('p', 'font-bold font-mono text-emerald-600 dark:text-emerald-400', (k.engagement_rate || 0) + '%'));
      var st3 = el('div');
      st3.appendChild(el('p', 'text-slate-500 dark:text-slate-400', 'Safety'));
      st3.appendChild(el('p', 'font-bold font-mono text-slate-900 dark:text-white', (k.brand_safety_score || 0) + '/100'));
      stats.appendChild(st1);
      stats.appendChild(st2);
      stats.appendChild(st3);
      body.appendChild(stats);

      body.appendChild(el('p', 'text-xs text-slate-600 dark:text-slate-300 leading-relaxed', k.bio || ''));
      if (Array.isArray(k.deliverables)) {
        body.appendChild(el('p', 'text-[11px] font-semibold text-slate-500 dark:text-slate-400', (isId ? 'Deliverables: ' : 'Deliverables: ') + k.deliverables.join(', ')));
      }
      card.appendChild(body);

      var foot = el('div', 'pt-2 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between text-xs');
      foot.appendChild(el('span', 'text-slate-500 dark:text-slate-400', isId ? 'Estimasi Rate Card' : 'Est. Rate'));
      foot.appendChild(el('span', 'font-mono font-extrabold text-brand-600 dark:text-brand-400', formatIdr(k.base_rate_idr)));
      card.appendChild(foot);

      kolWrap.appendChild(card);
    });
  }

  function renderMediaPlanSection(plan, mlProj) {
    var proj = (plan && plan.projected_results) || {};
    var kpiWrap = document.getElementById('dss-media-plan-cards');
    kpiWrap.textContent = '';

    var cards = [
      { label: isId ? 'Proyeksi Impresi' : 'Projected Impressions', val: Number(proj.estimated_impressions || 0).toLocaleString('en-US') },
      { label: isId ? 'Proyeksi Engagement' : 'Projected Engagements', val: Number(proj.estimated_engagements || 0).toLocaleString('en-US') },
      { label: 'Est. CPM (IDR)', val: proj.projected_cpm_idr || '-' },
      { label: 'Est. CPE (IDR)', val: proj.projected_cpe_idr || '-' }
    ];
    cards.forEach(function (c) {
      var box = el('div', 'rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4');
      box.appendChild(el('p', 'text-[11px] font-bold text-slate-500 dark:text-slate-400', c.label));
      box.appendChild(el('p', 'text-base sm:text-xl font-extrabold font-mono text-slate-950 dark:text-white mt-1', c.val));
      kpiWrap.appendChild(box);
    });

    var tierWrap = document.getElementById('dss-tier-allocation');
    tierWrap.textContent = '';
    var tiers = (plan && plan.tier_breakdown) || {};
    Object.keys(tiers).forEach(function (tName) {
      var td = tiers[tName] || {};
      var card = el('div', 'rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 space-y-2');
      card.appendChild(el('p', 'text-xs font-extrabold uppercase tracking-wider text-brand-600 dark:text-brand-400', tName));
      card.appendChild(el('p', 'text-sm sm:text-base font-extrabold font-mono text-slate-950 dark:text-white', td.allocated_budget || '-'));
      card.appendChild(el('p', 'text-xs text-slate-600 dark:text-slate-300', (isId ? 'Jumlah KOL: ' : 'Target Creators: ') + (td.estimated_kol_count || 0) + ' • ' + (td.target_deliverable || '')));
      tierWrap.appendChild(card);
    });

    document.getElementById('dss-sim-budget-display').textContent = plan.formatted_total_budget || formatIdr(plan.total_budget || 50000000);
    document.getElementById('dss-ml-engine-note').textContent =
      (plan.strategy_name || '') + ' — ' + (plan.rationale || '');
    if (mlProj && mlProj.budget_range_str) {
      document.getElementById('dss-ml-predicted-rate').textContent =
        'XGBoost Rate Range: ' + mlProj.budget_range_str;
    }
  }

  function buildFallbackMarkdown(payload) {
    var d = payload.data || {};
    var sent = d.input_sentiment || {};
    var brief = d.kol_brief || {};
    var roster = d.kol_roster || {};
    var plan = d.simulated_media_plan || {};
    var lines = [
      '# EXECUTIVE PR & KOL STRATEGY DOSSIER',
      'Brand Tracked: ' + (payload.keyword_tracked || '-'),
      'Industry Niche: ' + (roster.effective_niche || '-'),
      'Data Points Analyzed: ' + (payload.data_points_analyzed || 0),
      '',
      '## 1. Brand Health',
      '- Sentiment: ' + String(sent.sentiment || '').toUpperCase() + ' (' + (sent.polarity_score || 0) + ')',
      '- PR Crisis Severity Index: ' + (sent.crisis_index || 0) + '/100 (' + (sent.crisis_level || '') + ')',
      '- Dominant Emotion: ' + (sent.dominant_emotion || '-'),
      '',
      '## 2. Coombs SCCT & Brief',
      '- SCCT Strategy: ' + (brief['SCCT Strategy'] || '-'),
      '- Campaign Objective: ' + (brief['Campaign Objective'] || '-'),
      '- Psychological Angle: ' + (brief['Psychological Angle'] || '-'),
      '- Persona: ' + (brief.Persona || '-'),
      '',
      '### Storyline',
      brief.Storyline || '-',
      '',
      '## 3. Media Plan',
      '- Budget: ' + (plan.formatted_total_budget || '-'),
      '- Strategy: ' + (plan.strategy_name || '-'),
      '- Projected Impressions: ' + ((plan.projected_results && plan.projected_results.estimated_impressions) || 0),
      '- Projected CPM: ' + ((plan.projected_results && plan.projected_results.projected_cpm_idr) || '-')
    ];
    return lines.join('\n');
  }

  function refreshExportPreview(payload) {
    var previewEl = document.getElementById('dss-export-preview');
    state.lastDossierMd = buildFallbackMarkdown(payload);
    previewEl.textContent = state.lastDossierMd;

    postAction('export', { campaign_data: payload }).then(function (res) {
      if (res.data && res.data.ok && res.data.result && res.data.result.markdown_report) {
        state.lastDossierMd = res.data.result.markdown_report;
        previewEl.textContent = state.lastDossierMd;
      }
    }).catch(function () {});
  }

  function renderFullResults(payload) {
    state.lastResult = payload;
    resultsRoot.classList.remove('hidden');

    document.getElementById('dss-res-brand').textContent = payload.keyword_tracked || 'Brand Audit';
    var cacheBadge = document.getElementById('dss-res-cache-badge');
    if (payload.cache_hit) {
      cacheBadge.className = 'text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
      cacheBadge.textContent = (isId ? 'Cache Hit (' : 'Cache Hit (') + (payload.cache_age_seconds || 0) + 's)';
    } else {
      cacheBadge.className = 'text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-brand-100 text-brand-800 dark:bg-brand-950/60 dark:text-brand-300';
      cacheBadge.textContent = isId ? 'Fresh Live Audit' : 'Fresh Live Audit';
    }
    document.getElementById('dss-res-source-line').textContent = payload.data_source || '';

    var pillsWrap = document.getElementById('dss-res-source-pills');
    pillsWrap.textContent = '';
    var breakdown = payload.source_breakdown || {};
    Object.keys(breakdown).forEach(function (src) {
      pillsWrap.appendChild(el('span', 'text-[11px] font-bold px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300', src + ': ' + breakdown[src]));
    });

    renderHealthTab(payload);
    renderBriefTab(payload);
    renderKolTab(payload);

    var plan = (payload.data && payload.data.simulated_media_plan) || {};
    var mlProj = (payload.data && payload.data.ml_budget_projection) || {};
    var bNum = Number(plan.total_budget || budgetInput.value || 50000000);
    var sliderEl = document.getElementById('dss-budget-slider');
    if (sliderEl) sliderEl.value = String(Math.max(5000000, Math.min(500000000, bNum)));
    renderMediaPlanSection(plan, mlProj);

    refreshExportPreview(payload);
    switchTab('health');
  }

  function runAuditSubmit() {
    var payload = {
      mode: state.mode,
      keyword: kwInput.value.trim(),
      preset_key: presetSelect ? presetSelect.value : '',
      niche: nicheSelect.value || 'All',
      total_budget: Number(budgetInput.value) || 50000000,
      custom_text: customTextInput ? customTextInput.value : '',
      force_refresh: !!(forceRefreshCheck && forceRefreshCheck.checked),
      gemini_api_key: customGeminiInput ? customGeminiInput.value.trim() : ''
    };

    if (state.mode === 'live' && payload.keyword.length < 2) {
      setError(isId ? 'Masukkan nama brand minimal 2 karakter.' : 'Enter a brand name with at least 2 characters.');
      return;
    }
    if (state.mode === 'preset' && !payload.preset_key) {
      setError(isId ? 'Pilih skenario krisis preset terlebih dahulu.' : 'Please select a crisis preset first.');
      return;
    }
    if (state.mode === 'custom' && payload.custom_text.trim().length < 15) {
      setError(isId ? 'Masukkan teks Voice of Customer minimal 15 karakter.' : 'Please paste at least 15 characters of VoC feedback.');
      return;
    }

    startLoading();
    postAction('audit', payload)
      .then(function (res) {
        if (res.data && res.data.quota) renderQuotaStatus(res.data.quota);
        if (!res.data || !res.data.ok || !res.data.result) {
          var code = (res.data && res.data.code) || '';
          if (code === 'LOGIN_REQUIRED' && window.TktAuthModal) {
            window.TktAuthModal.open({ kind: 'auth', authMode: 'register', sourceTool: 'ai-pr-kol-dss', reason: 'guest_limit' });
            return;
          }
          if (code === 'CREDITS_EXHAUSTED' && window.TktAuthModal) {
            window.TktAuthModal.open({ kind: 'waitlist', planCode: 'credit_15', sourceTool: 'ai-pr-kol-dss' });
            return;
          }
          var errMsg = (res.data && res.data.error) || (isId ? 'Gagal menjalankan audit brand.' : 'Brand audit failed.');
          setError(errMsg);
          return;
        }
        renderFullResults(res.data.result);
        if (window.TktAnalytics) {
          var d = res.data.result.data || {};
          window.TktAnalytics.track('tool_calculate', {
            mode: state.mode,
            niche: (d.kol_roster && d.kol_roster.effective_niche) || 'unknown',
            crisis_index: (d.input_sentiment && d.input_sentiment.crisis_index) || 0
          });
        }
      })
      .catch(function () {
        setError(isId ? 'Koneksi ke gateway analitik terputus.' : 'Network error contacting analytics gateway.');
      })
      .finally(function () {
        stopLoading();
      });
  }

  function runBudgetSimulation(newBudget) {
    if (!state.lastResult || !state.lastResult.data) return;
    var sent = state.lastResult.data.input_sentiment || {};
    var roster = state.lastResult.data.kol_roster || {};
    var mlProj = state.lastResult.data.ml_budget_projection || {};

    document.getElementById('dss-sim-budget-display').textContent = formatIdr(newBudget);

    postAction('simulate', {
      total_budget: Number(newBudget) || 50000000,
      sentiment_score: Number(sent.polarity_score || 0),
      crisis_level: sent.crisis_level || 'LOW RISK',
      niche: roster.effective_niche || 'Lifestyle & Entertainment',
      dominant_emotion: sent.dominant_emotion || 'Neutral',
      roster_data: roster
    })
      .then(function (res) {
        if (res.data && res.data.ok && res.data.result && res.data.result.data) {
          var newPlan = res.data.result.data;
          state.lastResult.data.simulated_media_plan = newPlan;
          renderMediaPlanSection(newPlan, mlProj);
          refreshExportPreview(state.lastResult);
          if (window.TktAnalytics) {
            window.TktAnalytics.track('tool_calculate', { action: 'budget_simulate', total_budget: newPlan.total_budget });
          }
        }
      })
      .catch(function () {});
  }

  // Event Listeners
  function wireCollapseToggle(btnId, boxId) {
    var btn = document.getElementById(btnId);
    var box = document.getElementById(boxId);
    if (!btn || !box) return;
    btn.addEventListener('click', function () {
      var opening = box.classList.contains('hidden');
      box.classList.toggle('hidden', !opening);
      btn.setAttribute('aria-expanded', opening ? 'true' : 'false');
    });
  }
  wireCollapseToggle('dss-adv-toggle', 'dss-adv-box');
  wireCollapseToggle('dss-rag-toggle', 'dss-rag-list');

  modeBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchMode(btn.getAttribute('data-dss-mode'));
    });
  });

  tabBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchTab(btn.getAttribute('data-dss-tab'));
    });
  });

  document.querySelectorAll('[data-dss-sample]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      switchMode('live');
      kwInput.value = chip.textContent.trim();
      runAuditSubmit();
    });
  });

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    runAuditSubmit();
  });

  var budgetSlider = document.getElementById('dss-budget-slider');
  if (budgetSlider) {
    budgetSlider.addEventListener('input', function () {
      var val = Number(budgetSlider.value) || 50000000;
      document.getElementById('dss-sim-budget-display').textContent = formatIdr(val);
      if (state.simTimerId) clearTimeout(state.simTimerId);
      state.simTimerId = setTimeout(function () {
        runBudgetSimulation(val);
      }, 200);
    });
  }

  document.querySelectorAll('[data-dss-budget-preset]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var val = Number(btn.getAttribute('data-dss-budget-preset')) || 50000000;
      if (budgetSlider) budgetSlider.value = String(val);
      runBudgetSimulation(val);
    });
  });

  function downloadFile(filename, content, mimeType) {
    var blob = new Blob([content], { type: mimeType });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () {
      URL.revokeObjectURL(url);
    }, 1000);
  }

  var copyMdBtn = document.getElementById('dss-copy-md-btn');
  if (copyMdBtn) {
    copyMdBtn.addEventListener('click', function () {
      if (!state.lastDossierMd) return;
      window.TktUI.copyText(state.lastDossierMd);
      if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { format: 'clipboard_markdown' });
    });
  }

  var dlMdBtn = document.getElementById('dss-dl-md-btn');
  if (dlMdBtn) {
    dlMdBtn.addEventListener('click', function () {
      if (!state.lastDossierMd) return;
      var slug = ((state.lastResult && state.lastResult.keyword_tracked) || 'brand').toLowerCase().replace(/[^a-z0-9]+/g, '-');
      downloadFile('pr-kol-dossier-' + slug + '-' + formatTimestamp() + '.md', state.lastDossierMd, 'text/markdown;charset=utf-8');
      if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { format: 'markdown' });
    });
  }

  var dlJsonBtn = document.getElementById('dss-dl-json-btn');
  if (dlJsonBtn) {
    dlJsonBtn.addEventListener('click', function () {
      if (!state.lastResult) return;
      var slug = ((state.lastResult && state.lastResult.keyword_tracked) || 'brand').toLowerCase().replace(/[^a-z0-9]+/g, '-');
      downloadFile('pr-kol-audit-' + slug + '-' + formatTimestamp() + '.json', JSON.stringify(state.lastResult, null, 2), 'application/json;charset=utf-8');
      if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { format: 'json' });
    });
  }

  var printBtn = document.getElementById('dss-print-btn');
  if (printBtn) {
    printBtn.addEventListener('click', function () {
      if (!state.lastDossierMd) return;
      var iframe = document.createElement('iframe');
      iframe.style.position = 'fixed';
      iframe.style.width = '0';
      iframe.style.height = '0';
      iframe.style.border = '0';
      document.body.appendChild(iframe);
      var doc = iframe.contentDocument || (iframe.contentWindow && iframe.contentWindow.document);
      if (doc) {
        var pre = doc.createElement('pre');
        pre.style.fontFamily = 'Segoe UI, Arial, sans-serif';
        pre.style.whiteSpace = 'pre-wrap';
        pre.style.fontSize = '12px';
        pre.style.lineHeight = '1.5';
        pre.style.padding = '24px';
        pre.textContent = state.lastDossierMd;
        doc.body.appendChild(pre);
        if (iframe.contentWindow) {
          iframe.contentWindow.focus();
          iframe.contentWindow.print();
        }
      }
      setTimeout(function () {
        document.body.removeChild(iframe);
      }, 1500);
      if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { format: 'print_pdf' });
    });
  }

  // Init bootstrap
  bootstrapApi();
})();
