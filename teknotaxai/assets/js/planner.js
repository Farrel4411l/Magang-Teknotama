/**
 * TeknoTaxAI — 3-Panel Planner Workspace Client (/planner/ & /en/planner/)
 *
 * SECURITY INVARIANT:
 * - Zero `innerHTML` anywhere in this file. All DOM elements (especially LLM/user text,
 *   citations, and alerts) are constructed safely via `document.createElement` + `.textContent`.
 * - Root-relative `/teknotaxai/...` API endpoints only.
 * - Debounce 300ms + AbortController + monotonic requestSeq for Panel 2 live updates.
 */
(function () {
  'use strict';

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function clearNode(node) {
    while (node && node.firstChild) {
      node.removeChild(node.firstChild);
    }
  }

  function safeHref(url) {
    var s = String(url || '').trim();
    if (/^https:\/\//i.test(s) || /^http:\/\//i.test(s)) {
      return s;
    }
    return '';
  }

  document.addEventListener('DOMContentLoaded', function () {
    var TTX = window.TTX;
    var root = document.getElementById('ttx-planner-root');
    if (!TTX || !root) return;

    var lang = TTX.LANG;
    var form = document.getElementById('pln-intake-form');
    var dashMount = document.getElementById('pln-dashboard-mount');
    var autoRegsMount = document.getElementById('pln-auto-regs');
    var simDot = document.getElementById('pln-sim-dot');
    var simStatus = document.getElementById('pln-sim-status');
    var printRecap = document.getElementById('ttx-print-input-recap');

    var ptkpSel = document.getElementById('pln-ptkp');
    var wifeChk = document.getElementById('pln-wife-combined');
    var hasAggChk = document.getElementById('pln-has-agg');
    var aggWrap = document.getElementById('pln-agg-wrap');

    var chatLog = document.getElementById('pln-chat-log');
    var chatForm = document.getElementById('pln-chat-form');
    var chatInput = document.getElementById('pln-chat-input');
    var chatSendBtn = document.getElementById('pln-chat-send');
    var charCounter = document.getElementById('pln-char-counter');
    var consentChk = document.getElementById('pln-consent-chk');
    var piiBanner = document.getElementById('pln-pii-banner');
    var modeBadge = document.getElementById('pln-chat-mode-badge');
    var quotaBadge = document.getElementById('pln-quota-badge');
    var quotaGate = document.getElementById('pln-quota-gate');
    var quotaHitlBtn = document.getElementById('pln-quota-hitl-btn');
    var honeypotInp = document.getElementById('pln-website-hp');

    var dailyCap = Math.max(1, parseInt(root.getAttribute('data-daily-cap') || '5', 10) || 5);
    var quotaLocked = root.getAttribute('data-quota-exhausted') === '1';

    var hitlModal = document.getElementById('hitl-modal');
    var hitlOpenBtn = document.getElementById('pln-open-hitl-btn');
    var hitlCloseBtn = document.getElementById('hitl-close-btn');
    var hitlBriefPreview = document.getElementById('hitl-brief-preview');
    var hitlWaLink = document.getElementById('hitl-wa-link');
    var hitlEmailLink = document.getElementById('hitl-email-link');
    var hitlCopyBtn = document.getElementById('hitl-copy-btn');
    var hitlWebhookForm = document.getElementById('hitl-webhook-form');

    var activeSimController = null;
    var simDebounce = null;
    var simSeq = 0;
    var lastSimSig = null;
    var chatInFlight = false;
    var lastScenario = null;
    var lastBriefText = '';
    var chatHistory = [];

    function syncWifeCheckbox() {
      if (!ptkpSel || !wifeChk) return;
      var isSingle = String(ptkpSel.value || '').indexOf('TK/') === 0;
      if (isSingle) {
        wifeChk.checked = false;
        wifeChk.disabled = true;
      } else {
        wifeChk.disabled = false;
      }
      var lbl = wifeChk.closest('label');
      if (lbl) {
        lbl.classList.toggle('opacity-60', isSingle);
        lbl.classList.toggle('cursor-not-allowed', isSingle);
      }
    }

    function syncVisibility() {
      syncWifeCheckbox();
      if (aggWrap && hasAggChk) {
        aggWrap.classList.toggle('hidden', !hasAggChk.checked);
      }
    }

    function entityLabel(code) {
      return TTX.entityLabel(code);
    }

    function setSimStatus(state, text) {
      if (!simDot || !simStatus) return;
      simDot.className = 'h-2 w-2 rounded-full';
      if (state === 'loading') {
        simDot.classList.add('bg-amber-400', 'animate-pulse');
      } else if (state === 'error') {
        simDot.classList.add('bg-rose-500');
      } else {
        simDot.classList.add('bg-emerald-500');
      }
      simStatus.textContent = text;
    }

    function readIntake() {
      return {
        entity_type: document.getElementById('pln-entity').value,
        omzet: TTX.parseIdr(document.getElementById('pln-omzet').value),
        profit: TTX.parseIdr(document.getElementById('pln-profit').value),
        operating_profit: TTX.parseIdr(document.getElementById('pln-profit').value),
        registered_date: document.getElementById('pln-reg-date').value,
        years_used: parseInt(document.getElementById('pln-years-used').value || '0', 10) || 0,
        ptkp_status: ptkpSel.value,
        wife_business_combined: wifeChk.checked,
        is_free_profession: document.getElementById('pln-free-prof').checked,
        combined_other_omzet: hasAggChk.checked ? TTX.parseIdr(document.getElementById('pln-combined-omzet').value) : 0,
        dividend_reinvested: document.getElementById('pln-dividend-mode').value === '1',
        min_monthly_living_cash: TTX.parseIdr(document.getElementById('pln-min-living').value),
        is_already_pkp: document.getElementById('pln-is-pkp').checked,
        sells_luxury_goods: document.getElementById('pln-luxury').checked
      };
    }

    function buildNonPiiBrief(res, inp) {
      var cur = res.current_scenario || {};
      var cmp = res.entity_comparison || {};
      var pkp = res.pkp_status || {};
      var lines = [
        'TeknoTaxAI (' + TTX.BUNDLE + ') — ' + (lang === 'en' ? 'Tax Simulation Brief' : 'Ringkasan Simulasi Pajak'),
        (lang === 'en' ? 'Current Entity: ' : 'Entitas Saat Ini: ') + entityLabel(res.current_entity_type),
        'Omzet: ' + TTX.formatIdr(inp.omzet) + ' | ' + (lang === 'en' ? 'Profit: ' : 'Laba: ') + TTX.formatIdr(inp.profit),
        'PTKP: ' + inp.ptkp_status + (inp.wife_business_combined ? ' (K/I)' : ''),
        (lang === 'en' ? 'Current Best Tax: ' : 'Pajak Terbaik Entitas Saat Ini: ') +
          (cur.best_legal_regime ? (TTX.regimeLabel(cur.best_legal_regime) + ' — ') : '') +
          TTX.formatIdr(cur.best_legal_tax || 0),
        (lang === 'en' ? 'Lowest Combined Entity: ' : 'Entitas Paling Hemat: ') +
          entityLabel(cmp.recommended_lowest_tax_entity) + ' (' + TTX.formatIdr(cmp.recommended_lowest_tax_amount || 0) + ')',
        'PKP: ' + TTX.pkpStatusLabel(pkp.status_code || '') + ' | ' + (lang === 'en' ? 'Eff. VAT: ' : 'PPN Efektif: ') + TTX.formatPct(pkp.effective_ppn_rate_pct || 11),
        (lang === 'en' ? 'Note: Non-PII educational estimate; requires licensed BKP review.' : 'Catatan: Simulasi edukatif non-PII; validasi akhir bersama Konsultan Pajak (BKP).')
      ];
      return lines.join('\n').slice(0, 1200);
    }

    function renderAutoRegulations(regs) {
      if (!autoRegsMount) return;
      clearNode(autoRegsMount);
      if (!Array.isArray(regs) || regs.length === 0) {
        autoRegsMount.appendChild(el('p', 'text-slate-400 italic', lang === 'en' ? 'No active regulations loaded yet.' : 'Belum ada regulasi termuat.'));
        return;
      }
      regs.forEach(function (r) {
        var card = el('div', 'rounded-lg border border-slate-200 bg-slate-50 p-2.5 space-y-1');
        var top = el('div', 'flex items-center justify-between gap-2');
        top.appendChild(el('span', 'font-mono font-bold text-slate-900', (r.regulation_id || '') + ' · ' + (r.article || '')));
        top.appendChild(el('span', 'rounded bg-white border border-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-600', r.hierarchy_level || ''));
        card.appendChild(top);
        card.appendChild(el('p', 'font-semibold text-slate-800', r.title || ''));
        card.appendChild(el('p', 'text-slate-600 leading-relaxed', r.summary || ''));
        var url = safeHref(r.source_url);
        if (url) {
          var a = el('a', 'inline-block font-semibold text-emerald-700 hover:text-emerald-800', (r.source_label || 'JDIH BPK RI') + ' ↗');
          a.href = url;
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
          card.appendChild(a);
        }
        autoRegsMount.appendChild(card);
      });
    }

    function renderDashboard(res, inp) {
      clearNode(dashMount);
      var cur = res.current_scenario || {};
      var cmp = res.entity_comparison || {};
      var pkp = res.pkp_status || {};
      var entities = cmp.entities || {};

      if (printRecap) {
        printRecap.textContent = entityLabel(res.current_entity_type) +
          ' | Omzet: ' + TTX.formatIdr(inp.omzet) +
          ' | ' + (lang === 'en' ? 'Profit: ' : 'Laba: ') + TTX.formatIdr(inp.profit) +
          ' | PTKP: ' + inp.ptkp_status + (inp.wife_business_combined ? ' (K/I)' : '');
      }

      // 1. Optimal Entity Hero Box
      var winBox = el('div', 'rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 ttx-print-avoid');
      winBox.appendChild(el('span', 'ttx-badge-verified', lang === 'en' ? 'Optimal Legal Entity' : 'Entitas Paling Efisien'));
      var winRow = el('div', 'mt-2 flex items-baseline justify-between gap-2');
      winRow.appendChild(el('span', 'text-base font-extrabold text-slate-900', entityLabel(cmp.recommended_lowest_tax_entity)));
      winRow.appendChild(el('span', 'text-lg font-extrabold text-emerald-700 ttx-num', TTX.formatIdr(cmp.recommended_lowest_tax_amount || 0)));
      winBox.appendChild(winRow);
      winBox.appendChild(el(
        'p',
        'mt-1 text-[11px] text-slate-600 ttx-num',
        (lang === 'en' ? 'Current entity best regime: ' : 'Skenario terbaik entitas saat ini: ') +
        TTX.formatIdr(cur.best_legal_tax || 0)
      ));
      dashMount.appendChild(winBox);

      // 2. Compact 4-Entity Matrix
      var matrix = el('div', 'rounded-xl border border-slate-200 overflow-hidden ttx-print-avoid');
      var listWrap = el('div', 'divide-y divide-slate-100 text-xs');
      ['op', 'cv', 'pt_perorangan', 'pt'].forEach(function (k) {
        var card = entities[k];
        if (!card) return;
        var isBest = k === cmp.recommended_lowest_tax_entity;
        var row = el('div', 'px-3.5 py-2.5 flex items-center justify-between gap-2 ' + (isBest ? 'bg-emerald-50/40 font-bold' : 'bg-white'));
        var left = el('div', '');
        left.appendChild(el('span', 'block text-slate-900', entityLabel(k) + (card.eligible_entity_scale === false ? (lang === 'en' ? ' (>Rp15B)' : ' (>Rp15M)') : '')));
        left.appendChild(el('span', 'block text-[10px] font-normal text-slate-500', TTX.regimeLabel(card.best_regime || '')));
        row.appendChild(left);

        var right = el('div', 'text-right ttx-num');
        right.appendChild(el('span', 'block ' + (isBest ? 'text-emerald-700' : 'text-slate-900'), TTX.formatIdr(card.total_combined_tax || 0)));
        right.appendChild(el('span', 'block text-[10px] font-normal text-slate-500', TTX.formatPct(card.effective_on_profit_pct || 0)));
        row.appendChild(right);
        listWrap.appendChild(row);
      });
      matrix.appendChild(listWrap);
      dashMount.appendChild(matrix);

      // 3. PKP / VAT Status Mini Card
      var pkpBox = el('div', 'rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs ttx-print-avoid');
      var pkpHead = el('div', 'flex items-center justify-between gap-2');
      pkpHead.appendChild(el('span', 'font-bold text-slate-900', lang === 'en' ? 'PKP & VAT (PMK 164/2023 · 131/2024)' : 'PKP & PPN (PMK 164/2023 · 131/2024)'));
      pkpHead.appendChild(el(
        'span',
        pkp.must_register_pkp ? 'ttx-badge-danger' : 'ttx-badge-neutral',
        pkp.must_register_pkp
          ? (lang === 'en' ? 'Mandatory PKP' : 'Wajib PKP')
          : (pkp.is_already_pkp ? (lang === 'en' ? 'Active PKP' : 'PKP Aktif') : (lang === 'en' ? 'Optional' : 'Opsional'))
      ));
      pkpBox.appendChild(pkpHead);
      pkpBox.appendChild(el(
        'p',
        'mt-1.5 text-[11px] text-slate-600 leading-relaxed',
        pkp.must_register_pkp
          ? (lang === 'en'
            ? 'Revenue > Rp4.8B: Register PKP by fiscal year-end (Effective VAT: ' + TTX.formatPct(pkp.effective_ppn_rate_pct) + ').'
            : 'Omzet > Rp4,8M: Wajib lapor PKP maks akhir tahun buku (PPN efektif: ' + TTX.formatPct(pkp.effective_ppn_rate_pct) + ').')
          : (lang === 'en'
            ? 'Effective VAT rate applicable if PKP: ' + TTX.formatPct(pkp.effective_ppn_rate_pct) + '.'
            : 'Tarif PPN efektif bila berstatus PKP: ' + TTX.formatPct(pkp.effective_ppn_rate_pct) + '.')
      ));
      dashMount.appendChild(pkpBox);

      // 4. Scenario Warnings
      var warnings = Array.isArray(cur.warnings) ? cur.warnings : [];
      if (warnings.length > 0) {
        var warnBox = el('div', 'rounded-xl border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-950 space-y-1 ttx-print-avoid');
        warnBox.appendChild(el('p', 'font-bold text-amber-900 uppercase tracking-wide', lang === 'en' ? 'Statutory Alerts' : 'Catatan Kelayakan'));
        warnings.forEach(function (w) {
          warnBox.appendChild(el('p', '', '• ' + TTX.translateWarning(w)));
        });
        dashMount.appendChild(warnBox);
      }

      lastBriefText = buildNonPiiBrief(res, inp);
      if (hitlBriefPreview) {
        hitlBriefPreview.value = lastBriefText;
      }
      updateHandoffLinks();
    }

    function updateHandoffLinks() {
      var waDigits = root.getAttribute('data-hitl-wa') || '';
      var emailAddr = root.getAttribute('data-hitl-email') || '';
      if (hitlWaLink && waDigits) {
        hitlWaLink.href = 'https://wa.me/' + encodeURIComponent(waDigits) + '?text=' + encodeURIComponent(lastBriefText);
      }
      if (hitlEmailLink && emailAddr) {
        var subj = lang === 'en' ? 'TeknoTaxAI Tax Simulation Brief' : 'Ringkasan Simulasi Pajak TeknoTaxAI';
        hitlEmailLink.href = 'mailto:' + emailAddr + '?subject=' + encodeURIComponent(subj) + '&body=' + encodeURIComponent(lastBriefText);
      }
    }

    function runSimulation(force) {
      syncVisibility();
      var inp = readIntake();
      var sig = JSON.stringify(inp);
      if (!force && sig === lastSimSig) {
        return;
      }
      lastSimSig = sig;
      if (activeSimController) activeSimController.abort();
      activeSimController = new AbortController();
      var seq = ++simSeq;
      setSimStatus('loading', lang === 'en' ? 'Calculating...' : 'Menghitung...');

      TTX.apiPost('/api/simulate.php', {
        module: 'full_planner',
        lang: lang,
        input: inp
      }, activeSimController.signal)
        .then(function (resp) {
          if (seq !== simSeq) return;
          if (resp.status === 200 && resp.data && resp.data.ok) {
            lastScenario = resp.data.result;
            setSimStatus('ready', resp.data.latency_ms + ' ms');
            renderDashboard(resp.data.result, inp);
            renderAutoRegulations(resp.data.auto_surfaced_regulations || []);
          } else {
            lastSimSig = null;
            setSimStatus('error', (resp.data && resp.data.message) || 'Error');
          }
        })
        .catch(function (err) {
          if (err && err.name === 'AbortError') return;
          if (seq !== simSeq) return;
          lastSimSig = null;
          setSimStatus('error', 'Error');
        });
    }

    function scheduleSim(immediate, force) {
      if (simDebounce) clearTimeout(simDebounce);
      if (immediate) runSimulation(!!force);
      else simDebounce = setTimeout(function () { runSimulation(false); }, 300);
    }

    // Pure DOM / textContent chat bubble builder (STRICT Anti-XSS)
    function appendUserMessage(text) {
      var wrap = el('div', 'flex justify-end');
      var bubble = el('div', 'max-w-[85%] rounded-2xl rounded-tr-sm bg-slate-900 px-3.5 py-2.5 text-white shadow-sm');
      bubble.appendChild(el('p', 'whitespace-pre-wrap leading-relaxed', text));
      wrap.appendChild(bubble);
      chatLog.appendChild(wrap);
      chatLog.scrollTop = chatLog.scrollHeight;
    }

    function appendAssistantResponse(data, retryPrompt) {
      var wrap = el('div', 'flex justify-start');
      var bubble = el('div', 'w-full rounded-2xl rounded-tl-sm border border-slate-200 bg-white p-3.5 shadow-sm space-y-2.5');

      // Header Pill
      var header = el('div', 'flex flex-wrap items-center justify-between gap-2');
      var badgeCls = 'ttx-badge-verified';
      var badgeText = lang === 'en' ? 'Grounded AI Answer' : 'Jawaban AI Bersitasi';
      if (data.mode === 'evasion_refused') {
        badgeCls = 'ttx-badge-danger';
        badgeText = lang === 'en' ? 'Anti-Evasion Guardrail' : 'Penolakan Penggelapan Pajak';
      } else if (data.mode === 'deterministic_fallback') {
        badgeCls = 'ttx-badge-warn';
        badgeText = lang === 'en' ? 'Deterministic Reference Mode' : 'Mode Referensi Deterministik';
      } else if (data.abstained) {
        badgeCls = 'ttx-badge-warn';
        badgeText = lang === 'en' ? 'Out-of-Scope Abstention' : 'Batas Cakupan (Konsultasi BKP)';
      }
      header.appendChild(el('span', badgeCls, badgeText));
      if (typeof data.latency_ms === 'number') {
        header.appendChild(el('span', 'text-[10px] font-mono text-slate-400', data.latency_ms + ' ms'));
      }
      bubble.appendChild(header);

      // Main Answer Text (Strictly textContent!)
      bubble.appendChild(el('p', 'text-slate-800 whitespace-pre-wrap leading-relaxed', data.answer || ''));

      // Legal Options
      if (Array.isArray(data.legal_options) && data.legal_options.length > 0) {
        var optBox = el('div', 'rounded-lg bg-slate-50 border border-slate-200/80 p-2.5 space-y-1');
        optBox.appendChild(el('p', 'text-[11px] font-bold text-slate-800', lang === 'en' ? 'Legal Options & References:' : 'Opsi Legal & Dasar Terkait:'));
        var ul = el('ul', 'list-disc pl-4 space-y-1 text-[11px] text-slate-700');
        data.legal_options.forEach(function (item) {
          ul.appendChild(el('li', '', item));
        });
        optBox.appendChild(ul);
        bubble.appendChild(optBox);
      }

      // Next Steps
      if (Array.isArray(data.next_steps) && data.next_steps.length > 0) {
        var stepBox = el('div', 'space-y-1');
        stepBox.appendChild(el('p', 'text-[11px] font-bold text-slate-700', lang === 'en' ? 'Recommended Next Steps:' : 'Langkah Lanjutan:'));
        var ol = el('ol', 'list-decimal pl-4 space-y-0.5 text-[11px] text-slate-600');
        data.next_steps.forEach(function (s) {
          ol.appendChild(el('li', '', s));
        });
        stepBox.appendChild(ol);
        bubble.appendChild(stepBox);
      }

      // Revoked Notices (e.g. PP 23/2018 or PMK 197/2013)
      if (Array.isArray(data.revoked_notices) && data.revoked_notices.length > 0) {
        data.revoked_notices.forEach(function (rn) {
          var rBox = el('div', 'rounded-lg border border-amber-300 bg-amber-50 p-2.5 text-[11px] text-amber-950 space-y-1');
          rBox.appendChild(el('p', 'font-bold', (rn.regulation_id || '') + ' — ' + (rn.title || '')));
          rBox.appendChild(el('p', '', rn.notice || ''));
          bubble.appendChild(rBox);
        });
      }

      // Cited Regulations Pills (deduplicated with explicit regulation_id · article)
      if (Array.isArray(data.cited_regulations) && data.cited_regulations.length > 0) {
        var citWrap = el('div', 'pt-2 border-t border-slate-100 flex flex-wrap gap-1.5');
        var seenCitations = {};
        data.cited_regulations.forEach(function (reg) {
          var regId = String(reg.regulation_id || '').trim();
          var artRaw = String(reg.article || '').trim();
          var dedupKey = String(reg.id || (regId + '|' + artRaw));
          if (!dedupKey || seenCitations[dedupKey]) return;
          seenCitations[dedupKey] = true;

          var artShort = artRaw.length > 42 ? (artRaw.slice(0, 41).trim() + '…') : artRaw;
          var label = artShort ? (regId + ' · ' + artShort) : regId;
          var fullTitle = artRaw ? (regId + ' — ' + artRaw) : regId;

          var href = safeHref(reg.source_url);
          if (href) {
            var badge = el('a', 'inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-800 hover:bg-emerald-100 transition', label + ' ↗');
            badge.href = href;
            badge.title = fullTitle;
            badge.target = '_blank';
            badge.rel = 'noopener noreferrer';
            citWrap.appendChild(badge);
          } else {
            var spanBadge = el('span', 'inline-flex items-center rounded border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700', label);
            spanBadge.title = fullTitle;
            citWrap.appendChild(spanBadge);
          }
        });
        bubble.appendChild(citWrap);
      }

      // Retry with AI button on transient fallback responses (never shown when unconfigured or rate-limited)
      if (
        data.mode === 'deterministic_fallback' &&
        data.fallback_reason &&
        data.fallback_reason !== 'ai_not_configured' &&
        typeof retryPrompt === 'string' &&
        retryPrompt.trim() !== ''
      ) {
        var retryRow = el('div', 'pt-2 border-t border-slate-100 flex items-center gap-2');
        var retryBtn = el('button', 'ttx-btn-secondary py-1.5 px-3 text-xs', lang === 'en' ? 'Retry with AI' : 'Coba Lagi dengan AI');
        retryBtn.type = 'button';
        retryBtn.setAttribute('data-retry-ai', '1');
        retryBtn.addEventListener('click', function () {
          if (chatInFlight || !consentChk.checked) return;
          retryBtn.disabled = true;
          retryBtn.textContent = lang === 'en' ? 'Retrying...' : 'Mencoba ulang...';
          sendChat(retryPrompt, true);
        });
        retryRow.appendChild(retryBtn);
        bubble.appendChild(retryRow);
      }

      wrap.appendChild(bubble);
      chatLog.appendChild(wrap);
      chatLog.scrollTop = chatLog.scrollHeight;
    }

    function resetTurnstileWidget() {
      if (window.turnstile && typeof window.turnstile.reset === 'function') {
        try {
          window.turnstile.reset();
        } catch (e) {}
      }
    }

    function syncQuotaUi(quotaObj) {
      if (!quotaObj || typeof quotaObj !== 'object') return;
      var cap = Math.max(1, parseInt(quotaObj.ip_daily_cap || dailyCap, 10) || dailyCap);
      dailyCap = cap;
      var rem = typeof quotaObj.ip_daily_remaining === 'number'
        ? Math.max(0, quotaObj.ip_daily_remaining)
        : cap;
      var globalRem = typeof quotaObj.global_requests_remaining === 'number'
        ? quotaObj.global_requests_remaining
        : 999;
      quotaLocked = Boolean(quotaObj.exhausted) || rem <= 0 || globalRem <= 0;

      if (quotaBadge) {
        quotaBadge.className = (quotaLocked ? 'ttx-badge-danger' : 'ttx-badge-neutral') + ' ttx-num';
        quotaBadge.textContent = lang === 'en'
          ? ('Free Quota: ' + rem + ' / ' + cap + ' today')
          : ('Kuota Gratis: ' + rem + ' / ' + cap + ' hari ini');
      }
      if (quotaGate) {
        quotaGate.classList.toggle('hidden', !quotaLocked);
      }
      if (chatInput) {
        chatInput.disabled = quotaLocked;
      }
      updateSendState();
    }

    function updateSendState() {
      var msg = (chatInput.value || '').trim();
      var len = chatInput.value ? chatInput.value.length : 0;
      if (charCounter) charCounter.textContent = len + ' / 1200';
      if (chatInput) {
        chatInput.disabled = quotaLocked;
      }
      if (chatSendBtn) {
        chatSendBtn.disabled = quotaLocked || chatInFlight || !consentChk.checked || msg.length === 0 || len > 1200;
      }
    }

    function sendChat(messageText, isRetry) {
      if (quotaLocked || chatInFlight || !consentChk.checked) return;
      var trimmed = String(messageText || '').trim();
      if (!trimmed || trimmed.length > 1200) return;

      chatInFlight = true;
      updateSendState();
      if (!isRetry) {
        appendUserMessage(trimmed);
      }

      var turnstileInp = document.querySelector('input[name="cf-turnstile-response"]');
      var tsToken = turnstileInp ? turnstileInp.value : '';
      var hpVal = honeypotInp ? honeypotInp.value : '';

      var scenarioSummary = lastScenario ? {
        current_entity_type: lastScenario.current_entity_type,
        omzet: lastScenario.current_scenario ? lastScenario.current_scenario.omzet : 0,
        best_legal_regime: lastScenario.current_scenario ? lastScenario.current_scenario.best_legal_regime : '',
        best_legal_tax: lastScenario.current_scenario ? lastScenario.current_scenario.best_legal_tax : 0,
        recommended_lowest_tax_entity: lastScenario.entity_comparison ? lastScenario.entity_comparison.recommended_lowest_tax_entity : '',
        recommended_lowest_tax_amount: lastScenario.entity_comparison ? lastScenario.entity_comparison.recommended_lowest_tax_amount : 0,
        must_register_pkp: lastScenario.pkp_status ? lastScenario.pkp_status.must_register_pkp : false,
        effective_ppn_rate_pct: lastScenario.pkp_status ? lastScenario.pkp_status.effective_ppn_rate_pct : 11,
        cited_regulations: lastScenario.cited_regulations || []
      } : {};

      TTX.apiPost('/api/chat.php', {
        lang: lang,
        message: trimmed,
        consent_accepted: true,
        website_hp: hpVal,
        turnstile_token: tsToken,
        history: chatHistory.slice(-6),
        scenario_context: scenarioSummary
      })
        .then(function (resp) {
          chatInFlight = false;
          resetTurnstileWidget();
          if (resp.data && resp.data.quota) {
            syncQuotaUi(resp.data.quota);
          }
          if (resp.status === 200 && resp.data && resp.data.ok) {
            if (piiBanner) {
              if (resp.data.pii_redacted) {
                var cats = Array.isArray(resp.data.pii_categories) ? resp.data.pii_categories.join(', ') : 'PII';
                piiBanner.textContent = (lang === 'en'
                  ? 'UU PDP PII Protection active: sensitive data automatically masked server-side (' + cats + ').'
                  : 'Proteksi Privasi UU PDP aktif: data sensitif disensor otomatis di server (' + cats + ').');
                piiBanner.classList.remove('hidden');
              } else {
                piiBanner.textContent = '';
                piiBanner.classList.add('hidden');
              }
            }
            if (modeBadge) {
              if (resp.data.mode === 'deterministic_fallback') {
                modeBadge.className = 'ttx-badge-warn';
                modeBadge.textContent = lang === 'en' ? 'Deterministic Reference Mode' : 'Mode Referensi Deterministik';
              } else if (resp.data.mode === 'grounded_ai') {
                modeBadge.className = 'ttx-badge-verified';
                modeBadge.textContent = lang === 'en' ? 'Grounded AI Ready' : 'AI Bersitasi Aktif';
              }
            }
            var safeUserTurn = (typeof resp.data.masked_message === 'string' && resp.data.masked_message.trim() !== '')
              ? resp.data.masked_message
              : trimmed;
            var retryablePrompt = (
              resp.data.mode === 'deterministic_fallback' &&
              resp.data.fallback_reason &&
              resp.data.fallback_reason !== 'ai_not_configured'
            ) ? safeUserTurn : '';

            appendAssistantResponse(resp.data, retryablePrompt);

            // Store only bounded short masked grounded AI turns in browser memory (zero fallback pollution / zero raw PII)
            if (resp.data.mode === 'grounded_ai') {
              chatHistory.push({ role: 'user', content: safeUserTurn.slice(0, 600) });
              chatHistory.push({ role: 'assistant', content: String(resp.data.answer || '').slice(0, 600) });
              if (chatHistory.length > 6) {
                chatHistory = chatHistory.slice(-6);
              }
            }
            if (!isRetry || chatInput.value.trim() === trimmed) {
              chatInput.value = '';
            }
          } else {
            var errMsg = (resp.data && resp.data.message) ? resp.data.message : (lang === 'en' ? 'Request blocked or failed.' : 'Permintaan gagal diproses.');
            appendAssistantResponse({
              mode: 'deterministic_fallback',
              answer: errMsg,
              cited_regulations: (resp.data && resp.data.cited_regulations) || []
            });
          }
          updateSendState();
        })
        .catch(function () {
          chatInFlight = false;
          resetTurnstileWidget();
          appendAssistantResponse({
            mode: 'deterministic_fallback',
            fallback_reason: 'network_error',
            answer: lang === 'en' ? 'Network error while reaching chat endpoint.' : 'Gagal menghubungi server chat.',
            cited_regulations: []
          }, trimmed);
          updateSendState();
        });
    }

    // Initial welcome bubble in chat log
    var aiReady = root.getAttribute('data-ai-configured') === '1';
    appendAssistantResponse({
      mode: aiReady ? 'grounded_ai' : 'deterministic_fallback',
      answer: aiReady
        ? (lang === 'en'
          ? 'Ready. Adjust your financial profile in Panel 1, check the UU PDP consent box below, and ask any Indonesian legal tax planning question.'
          : 'Siap membantu. Atur profil usaha Anda di Panel 1, centang persetujuan privasi UU PDP di bawah, lalu ajukan pertanyaan perencanaan pajak legal.')
        : (lang === 'en'
          ? 'Deterministic Reference Mode is active (no external LLM API key configured yet). Check the consent box and ask any topic to retrieve verified statutes & revoked regulation warnings—never fake AI output.'
          : 'Mode Referensi Deterministik aktif (kunci API LLM eksternal belum dipasang). Centang persetujuan UU PDP dan ajukan topik pajak untuk menampilkan dasar hukum aktif & peringatan aturan dicabut secara jujur tanpa data dummy.')
    });

    // Event Bindings
    form.addEventListener('input', function (ev) {
      var tag = ev.target && ev.target.tagName;
      var type = ev.target && ev.target.type;
      if (tag === 'SELECT' || type === 'checkbox' || type === 'radio') return;
      scheduleSim(false, false);
    });
    form.addEventListener('change', function (ev) {
      var tag = ev.target && ev.target.tagName;
      var type = ev.target && ev.target.type;
      if (tag === 'SELECT' || type === 'checkbox' || type === 'radio') {
        scheduleSim(true, false);
      }
    });
    form.addEventListener('submit', function (ev) { ev.preventDefault(); scheduleSim(true, true); });

    consentChk.addEventListener('change', updateSendState);
    chatInput.addEventListener('input', updateSendState);
    chatForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      sendChat(chatInput.value);
    });

    document.querySelectorAll('[data-quick-prompt]').forEach(function (chipBtn) {
      chipBtn.addEventListener('click', function () {
        var q = chipBtn.getAttribute('data-quick-prompt') || '';
        chatInput.value = q;
        updateSendState();
        chatInput.focus();
      });
    });

    var copyBtn = document.getElementById('pln-copy-btn');
    var printBtn = document.getElementById('pln-print-btn');
    if (copyBtn) {
      copyBtn.addEventListener('click', function () {
        if (lastBriefText) TTX.copyText(lastBriefText, copyBtn);
      });
    }
    if (printBtn) {
      printBtn.addEventListener('click', function () { TTX.triggerPrint(); });
    }

    // HITL Modal Controls
    function openModal() {
      if (!hitlModal) return;
      hitlModal.classList.remove('hidden');
      if (hitlBriefPreview) hitlBriefPreview.value = lastBriefText;
    }
    function closeModal() {
      if (hitlModal) hitlModal.classList.add('hidden');
    }
    if (hitlOpenBtn) hitlOpenBtn.addEventListener('click', openModal);
    if (quotaHitlBtn) quotaHitlBtn.addEventListener('click', openModal);
    if (hitlCloseBtn) hitlCloseBtn.addEventListener('click', closeModal);
    if (hitlModal) {
      hitlModal.addEventListener('click', function (ev) {
        if (ev.target === hitlModal) closeModal();
      });
    }
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && hitlModal && !hitlModal.classList.contains('hidden')) {
        closeModal();
      }
    });
    if (hitlCopyBtn) {
      hitlCopyBtn.addEventListener('click', function () {
        if (lastBriefText) TTX.copyText(lastBriefText, hitlCopyBtn);
      });
    }

    if (hitlWebhookForm) {
      hitlWebhookForm.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var handleInp = document.getElementById('hitl-contact-handle');
        var wConsent = document.getElementById('hitl-webhook-consent');
        var wStatus = document.getElementById('hitl-webhook-status');
        if (!handleInp || !wConsent || !wConsent.checked || !handleInp.value.trim()) {
          if (wStatus) {
            wStatus.textContent = lang === 'en' ? 'Enter contact handle and accept privacy consent.' : 'Isi kontak aktif dan centang persetujuan privasi.';
            wStatus.className = 'text-xs font-medium text-rose-700';
            wStatus.classList.remove('hidden');
          }
          return;
        }
        TTX.apiPost('/api/consultation.php', {
          lang: lang,
          consent_accepted: true,
          contact_handle: handleInp.value.trim(),
          brief_summary: lastBriefText
        }).then(function (resp) {
          if (wStatus) {
            wStatus.textContent = (resp.data && resp.data.message) ? resp.data.message : 'Status updated.';
            wStatus.className = 'text-xs font-medium ' + (resp.status === 200 ? 'text-emerald-700' : 'text-rose-700');
            wStatus.classList.remove('hidden');
          }
        });
      });
    }

    syncVisibility();
    updateSendState();
    runSimulation();
  });
})();
