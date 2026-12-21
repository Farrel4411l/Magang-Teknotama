/**
 * TeknoTaxAI — Live Bilingual Regulation Hub Search Client
 * Calls root-relative GET /teknotaxai/api/regulations.php with debounce + AbortController.
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var TTX = window.TTX;
    var searchInput = document.getElementById('reg-search-input');
    var grid = document.getElementById('reg-results-grid');
    var revokedBox = document.getElementById('reg-revoked-container');
    var statusEl = document.getElementById('reg-search-status');
    var pillsContainer = document.getElementById('reg-category-pills');

    if (!TTX || !searchInput || !grid) return;

    var lang = TTX.LANG;
    var activeCategory = 'all';
    var controller = null;
    var timer = null;
    var reqSeq = 0;

    var hierarchyColors = {
      'UU': 'bg-slate-900 text-white border-slate-900',
      'PP': 'bg-emerald-700 text-white border-emerald-700',
      'PMK': 'bg-sky-700 text-white border-sky-700',
      'PER': 'bg-indigo-700 text-white border-indigo-700',
      'SE': 'bg-slate-200 text-slate-800 border-slate-300'
    };

    function renderRevoked(notices) {
      if (!revokedBox) return;
      if (!Array.isArray(notices) || notices.length === 0) {
        revokedBox.classList.add('hidden');
        revokedBox.innerHTML = '';
        return;
      }

      var heading = lang === 'en'
        ? 'Revoked / Superseded Regulation Notice (Lex Posterior)'
        : 'Peringatan Aturan Dicabut / Digantikan (Lex Posterior)';

      var html = '';
      notices.forEach(function (n) {
        html += '<div class="rounded-xl border border-amber-300 bg-amber-50 p-4 sm:p-5 text-sm">' +
          '<div class="flex flex-wrap items-center gap-2">' +
          '<span class="ttx-badge-warn">' + TTX.escapeHtml(heading) + '</span>' +
          '<span class="font-mono font-bold text-amber-950">' + TTX.escapeHtml(n.regulation_id) + '</span>' +
          '</div>' +
          '<p class="mt-2 font-bold text-slate-900">' + TTX.escapeHtml(n.title) + '</p>' +
          '<p class="mt-1 text-xs sm:text-sm text-slate-700 leading-relaxed">' + TTX.escapeHtml(n.notice) + '</p>';

        if (Array.isArray(n.replacements) && n.replacements.length > 0) {
          html += '<div class="mt-3 pt-3 border-t border-amber-200/80 flex flex-wrap items-center gap-2 text-xs">' +
            '<span class="font-bold text-amber-900">' + (lang === 'en' ? 'Active replacement:' : 'Aturan aktif pengganti:') + '</span>';
          n.replacements.forEach(function (rep) {
            html += '<a href="' + TTX.escapeHtml(rep.source_url || '#') + '" target="_blank" rel="noopener noreferrer" ' +
              'class="inline-flex items-center gap-1 rounded-md bg-white border border-amber-300 px-2.5 py-1 font-semibold text-emerald-800 hover:bg-emerald-50 transition">' +
              TTX.escapeHtml(rep.regulation_id + ' · ' + rep.article) + ' &nearr;</a>';
          });
          html += '</div>';
        }
        html += '</div>';
      });

      revokedBox.innerHTML = html;
      revokedBox.classList.remove('hidden');
    }

    function renderGrid(docs) {
      if (!Array.isArray(docs) || docs.length === 0) {
        grid.innerHTML = '<div class="md:col-span-2 ttx-card p-8 text-center text-sm text-slate-500">' +
          (lang === 'en'
            ? 'No active regulation matched your keyword. Try broader terms such as PP 20/2026, PKP, dividend, NPPN, or CV.'
            : 'Tidak ada regulasi aktif yang cocok dengan kata kunci tersebut. Coba kata seperti PP 20/2026, PKP, dividen, NPPN, atau CV.') +
          '</div>';
        return;
      }

      var html = '';
      docs.forEach(function (doc) {
        var lvl = String(doc.hierarchy_level || 'PMK').toUpperCase();
        var cls = hierarchyColors[lvl] || 'bg-slate-700 text-white border-slate-700';
        html += '<article class="ttx-card p-5 flex flex-col justify-between" data-doc-id="' + TTX.escapeHtml(doc.id) + '">' +
          '<div>' +
          '<div class="flex flex-wrap items-center justify-between gap-2">' +
          '<div class="flex flex-wrap items-center gap-2">' +
          '<span class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-bold ' + cls + '">' + TTX.escapeHtml(lvl) + '</span>' +
          '<span class="text-xs font-mono font-bold text-slate-800">' + TTX.escapeHtml(doc.regulation_id) + '</span>' +
          '<span class="text-xs text-slate-500">&middot; ' + TTX.escapeHtml(doc.article) + '</span>' +
          '</div>' +
          '<span class="text-[11px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full px-2 py-0.5">' +
          (lang === 'en' ? 'Active' : 'Aktif') + ' &middot; ' + TTX.escapeHtml(doc.effective_date) +
          '</span></div>' +
          '<h2 class="mt-3 text-base font-bold text-slate-900 leading-snug">' + TTX.escapeHtml(doc.title) + '</h2>' +
          '<p class="mt-2 text-sm text-slate-600 leading-relaxed">' + TTX.escapeHtml(doc.summary) + '</p>' +
          '</div>' +
          '<div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-3 text-xs">' +
          '<span class="text-slate-500 font-medium truncate">' + TTX.escapeHtml(TTX.categoryLabel(doc.category || '')) + '</span>' +
          (doc.source_url
            ? '<a href="' + TTX.escapeHtml(doc.source_url) + '" target="_blank" rel="noopener noreferrer" class="shrink-0 font-semibold text-emerald-700 hover:text-emerald-800">' +
              TTX.escapeHtml(doc.source_label || 'JDIH BPK RI') + ' &nearr;</a>'
            : '') +
          '</div></article>';
      });
      grid.innerHTML = html;
    }

    function fetchRegs() {
      if (controller) controller.abort();
      controller = new AbortController();
      var seq = ++reqSeq;
      var q = searchInput.value.trim();

      var params = new URLSearchParams();
      params.set('lang', lang);
      params.set('limit', '25');
      if (q !== '') params.set('q', q);
      if (activeCategory !== 'all') params.set('category', activeCategory);

      if (statusEl) statusEl.textContent = '...';

      fetch(TTX.BASE_PATH + '/api/regulations.php?' + params.toString(), {
        method: 'GET',
        credentials: 'same-origin',
        signal: controller.signal,
        headers: { 'Accept': 'application/json' }
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (seq !== reqSeq) return;
          if (data && data.ok) {
            renderRevoked(data.revoked_notices || []);
            renderGrid(data.regulations || []);
            if (statusEl) {
              statusEl.textContent = data.total_results + ' ' + (lang === 'en' ? 'results' : 'hasil');
            }
          }
        })
        .catch(function (err) {
          if (err && err.name === 'AbortError') return;
          if (statusEl) statusEl.textContent = 'Error';
        });
    }

    searchInput.addEventListener('input', function () {
      if (timer) clearTimeout(timer);
      timer = setTimeout(fetchRegs, 250);
    });

    if (pillsContainer) {
      pillsContainer.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-reg-category]');
        if (!btn) return;
        activeCategory = btn.getAttribute('data-reg-category') || 'all';
        pillsContainer.querySelectorAll('[data-reg-category]').forEach(function (el) {
          var isSel = el === btn;
          el.className = 'rounded-full border px-3 py-1.5 text-xs font-semibold transition ' +
            (isSel ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50');
        });
        fetchRegs();
      });
    }
  });
})();
