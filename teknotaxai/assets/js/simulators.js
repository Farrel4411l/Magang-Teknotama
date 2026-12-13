/**
 * TeknoTaxAI — Deterministic Simulators Client (UMKM vs Umum, Badan Usaha, Deductible & PKP)
 *
 * - Debounce 300ms + AbortController + monotonic requestSeq (nol race-condition)
 * - 100% angka pajak dirender dari JSON otoritatif POST /teknotaxai/api/simulate.php
 * - Non-PII Print Summary Recap & Clipboard Summary untuk perangkat mobile/in-app browser
 */
(function () {
  'use strict';

  function boot() {
    var TTX = window.TTX;
    if (!TTX) return;

    var root = document.querySelector('[data-simulator]');
    if (!root) return;

    var mode = root.getAttribute('data-simulator');
    var lang = TTX.LANG;
    var activeController = null;
    var debounceTimer = null;
    var requestSeq = 0;
    var lastCopySummary = '';
    var lastOptimalSalary = null;

    var statusDot = document.getElementById('sim-status-dot');
    var statusText = document.getElementById('sim-status-text');
    var citedMount = document.getElementById('sim-cited-regs');
    var printRecapEl = document.getElementById('ttx-print-input-recap');

    function setStatus(state, customMsg) {
      if (!statusDot || !statusText) return;
      statusDot.className = 'h-2 w-2 rounded-full';
      if (state === 'loading') {
        statusDot.classList.add('bg-amber-400', 'animate-pulse');
        statusText.textContent = customMsg || (lang === 'en' ? 'Calculating via deterministic PHP engine...' : 'Menghitung via mesin PHP...');
      } else if (state === 'error') {
        statusDot.classList.add('bg-rose-500');
        statusText.textContent = customMsg || (lang === 'en' ? 'Simulation failed. Please retry.' : 'Gagal menghitung. Silakan coba lagi.');
      } else {
        statusDot.classList.add('bg-emerald-500');
        statusText.textContent = customMsg || (lang === 'en' ? 'Up-to-date deterministic result' : 'Hasil deterministik terbaru');
      }
    }

    function renderCitedRegulations(regs) {
      if (!citedMount) return;
      if (!Array.isArray(regs) || regs.length === 0) {
        citedMount.classList.add('hidden');
        citedMount.innerHTML = '';
        return;
      }

      var title = lang === 'en' ? 'Statutory Basis for This Scenario' : 'Dasar Hukum Terkait Skenario Ini';
      var html = '<div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">' +
        '<h3 class="text-sm font-bold text-slate-900">' + TTX.escapeHtml(title) + '</h3>' +
        '<span class="text-[11px] font-mono text-slate-400">' + TTX.escapeHtml(TTX.BUNDLE) + '</span>' +
        '</div><div class="grid grid-cols-1 md:grid-cols-2 gap-3">';

      regs.forEach(function (r) {
        html += '<div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 text-xs ttx-print-avoid">' +
          '<div class="flex flex-wrap items-center justify-between gap-1">' +
          '<span class="font-mono font-bold text-slate-900">' + TTX.escapeHtml(r.regulation_id) + ' · ' + TTX.escapeHtml(r.article) + '</span>' +
          '<span class="rounded bg-white border border-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-600">' + TTX.escapeHtml(r.hierarchy_level) + '</span>' +
          '</div>' +
          '<p class="mt-1 font-semibold text-slate-800">' + TTX.escapeHtml(r.title) + '</p>' +
          '<p class="mt-1 text-slate-600 leading-relaxed">' + TTX.escapeHtml(r.summary) + '</p>' +
          (r.source_url
            ? '<a href="' + TTX.escapeHtml(r.source_url) + '" target="_blank" rel="noopener noreferrer" class="no-print inline-block mt-1.5 font-semibold text-emerald-700 hover:text-emerald-800">' +
              TTX.escapeHtml(r.source_label || 'JDIH BPK RI') + ' &nearr;</a>'
            : '') +
          '</div>';
      });
      html += '</div>';
      citedMount.innerHTML = html;
      citedMount.classList.remove('hidden');
    }

    function translateWarning(code) {
      var mapId = {
        'opted_out_irreversible_ps57_4': 'Wajib Pajak sudah pernah memilih Tarif Umum (tidak dapat kembali ke PPh Final 0,5% sesuai Ps. 57(4)).',
        'op_free_profession_excluded': 'Pekerjaan bebas / jasa keahlian / kreator konten dikecualikan dari PPh Final 0,5% (PP 20/2026 Ps. 56(3)-(4)). Gunakan NPPN atau Pembukuan.',
        'pt_perorangan_free_profession_excluded': 'PT Perorangan yang menyerahkan jasa sehubungan pekerjaan bebas tidak berhak memakai PPh Final 0,5% (PP 20/2026 Ps. 57(2)b).',
        'omzet_exceeds_4_8b': 'Omzet tahunan melampaui batas Rp4,8 Miliar — wajib beralih ke Pembukuan / Tarif Umum.',
        'aggregated_omzet_exceeds_4_8b': 'Gabungan omzet dengan pasangan / PT Perorangan lain melampaui Rp4,8 Miliar (PP 20/2026 Ps. 58) — tidak memenuhi syarat 0,5%.',
        'mid_year_exceeds_4_8b_next_year_general': 'Omzet berjalan melewati Rp4,8 Miliar; tahun pajak berikutnya wajib beralih ke Tarif Umum.',
        'entity_excluded_under_pp20_2026': 'Berdasarkan PP Nomor 20 Tahun 2026 (berlaku 22 Apr 2026), CV, Firma, PT Biasa, dan BUMDes baru tidak lagi berhak atas PPh Final 0,5% dan langsung menggunakan Tarif Umum Ps. 17/31E.',
        'legacy_transition_active_pp20_2026': 'Status Peralihan (Pasal II PP 20/2026): Entitas terdaftar sebelum 22 Apr 2026 masih dapat menghabiskan sisa jangka waktu 0,5% PP 55/2022.',
        'legacy_transition_expired': 'Masa transisi PPh Final 0,5% (PP 55/2022 jo. PP 20/2026) telah habis — wajib memakai Tarif Umum Ps. 17/31E.',
        'koperasi_4yr_expired': 'Batas 4 tahun PPh Final 0,5% untuk Koperasi (PP 20/2026 Ps. 57(2)f) telah habis.',
        'cv_partner_salary_non_deductible_ps9_1j': 'Gaji sekutu CV tidak dapat dibiayakan secara fiskal (Pasal 9(1)j), namun pengambilan prive sekutu bukan objek PPh (0%, Pasal 4(3)i).',
        'pt_perorangan_exceeds_15b_must_convert_to_pt': 'Omzet melampaui batas Usaha Kecil Rp15 Miliar (PP 7/2021 & PP 8/2021) — PT Perorangan wajib dikonversi menjadi PT Biasa.',
        'salary_creates_double_tax_under_final_regime': 'Saat PT berada di rezim PPh Final 0,5%, gaji direktur tidak mengurangi pajak badan (basis omzet bruto), sehingga gaji di atas PTKP menimbulkan PPh 21 tambahan.'
      };
      var mapEn = {
        'opted_out_irreversible_ps57_4': 'Taxpayer previously opted into the General Regime (irreversible under Art. 57(4)).',
        'op_free_profession_excluded': 'Free professions / independent experts / content creators are excluded from 0.5% Final Tax (PP 20/2026 Art. 56(3)-(4)). Use NPPN or Bookkeeping.',
        'pt_perorangan_free_profession_excluded': 'Single-Member PTs (PT Perorangan) providing free-profession services are excluded from 0.5% Final Tax (PP 20/2026 Art. 57(2)b).',
        'omzet_exceeds_4_8b': 'Annual gross revenue exceeds Rp4.8 billion — mandatory transition to General Regime / Bookkeeping.',
        'aggregated_omzet_exceeds_4_8b': 'Aggregated revenue with spouse / other PT Perorangan exceeds Rp4.8 billion (PP 20/2026 Art. 58) — ineligible for 0.5%.',
        'mid_year_exceeds_4_8b_next_year_general': 'Current revenue exceeds Rp4.8B; general regime becomes mandatory next fiscal year.',
        'entity_excluded_under_pp20_2026': 'Under PP No. 20/2026 (effective 22 Apr 2026), newly registered CVs, Firmas, Standard PTs, and BUMDes are excluded from 0.5% Final Tax and apply Art. 17/31E General Regime.',
        'legacy_transition_active_pp20_2026': 'Transition Period (Art. II PP 20/2026): Entities registered before 22 Apr 2026 may finish their remaining PP 55/2022 0.5% period.',
        'legacy_transition_expired': 'Legacy PP 55/2022 transition quota has expired — General Regime Art. 17/31E applies.',
        'koperasi_4yr_expired': 'The 4-year 0.5% Final Tax limit for Cooperatives (PP 20/2026 Art. 57(2)f) has expired.',
        'cv_partner_salary_non_deductible_ps9_1j': 'CV partner salaries are non-deductible (Art. 9(1)j), while profit withdrawals (Prive) are 0% tax-exempt (Art. 4(3)i).',
        'pt_perorangan_exceeds_15b_must_convert_to_pt': 'Revenue exceeds the Rp15B Small Enterprise cap (PP 7/2021 & PP 8/2021) — PT Perorangan must convert to a Standard PT.',
        'salary_creates_double_tax_under_final_regime': 'Under the 0.5% Final regime, director salary does not reduce gross-based corporate tax, creating additional PPh 21 above PTKP.'
      };
      var dict = lang === 'en' ? mapEn : mapId;
      return dict[code] || code;
    }

    function regimeLabel(code) {
      var idMap = {
        'umkm_final_0_5': 'PPh Final UMKM 0,5%',
        'umkm_final_0_5_transition': 'PPh Final UMKM 0,5% (Transisi)',
        'general_bookkeeping': 'Tarif Umum Pembukuan (Ps. 17/31E)',
        'corporate_ps17_31e': 'PPh Badan Tarif Umum (Ps. 17 / 31E)',
        'corporate_ps17_31e_optimized': 'PPh Badan Ps. 17/31E + Optimasi Gaji/Dividen',
        'op_nppn': 'OP Norma Penghitungan (NPPN)'
      };
      var enMap = {
        'umkm_final_0_5': '0.5% MSME Final Tax',
        'umkm_final_0_5_transition': '0.5% MSME Final Tax (Transition)',
        'general_bookkeeping': 'General Bookkeeping (Art. 17/31E)',
        'corporate_ps17_31e': 'Corporate Tax General (Art. 17 / 31E)',
        'corporate_ps17_31e_optimized': 'Corporate Art. 17/31E + Optimized Split',
        'op_nppn': 'Individual Net Income Norm (NPPN)'
      };
      return (lang === 'en' ? enMap[code] : idMap[code]) || code;
    }

    function entityLabel(code) {
      var map = {
        'op': lang === 'en' ? 'Individual (Orang Pribadi)' : 'Orang Pribadi (OP)',
        'cv': 'CV (Persekutuan Komanditer)',
        'pt_perorangan': lang === 'en' ? 'Single-Member PT (PT Perorangan)' : 'PT Perorangan',
        'pt': lang === 'en' ? 'Standard PT (PT Biasa)' : 'PT Biasa',
        'firma': 'Firma',
        'koperasi': lang === 'en' ? 'Cooperative (Koperasi)' : 'Koperasi'
      };
      return map[code] || code.toUpperCase();
    }

    // Bind Print & Copy buttons globally for this simulator
    root.querySelectorAll('[data-print-pdf]').forEach(function (btn) {
      btn.addEventListener('click', function () { TTX.triggerPrint(); });
    });
    root.querySelectorAll('[data-copy-summary]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (lastCopySummary) {
          TTX.copyText(lastCopySummary, btn);
        }
      });
    });

    function scheduleRun(runFn, immediate) {
      if (debounceTimer) clearTimeout(debounceTimer);
      if (immediate) {
        runFn();
      } else {
        debounceTimer = setTimeout(runFn, 300);
      }
    }

    function syncWifeCheckbox(ptkpSel, wifeChk) {
      if (!ptkpSel || !wifeChk) return;
      var isSingle = String(ptkpSel.value || '').indexOf('TK/') === 0;
      if (isSingle) {
        wifeChk.checked = false;
        wifeChk.disabled = true;
      } else {
        wifeChk.disabled = false;
      }
      var wrapLabel = wifeChk.closest('label');
      if (wrapLabel) {
        wrapLabel.classList.toggle('opacity-60', isSingle);
        wrapLabel.classList.toggle('cursor-not-allowed', isSingle);
        wrapLabel.classList.toggle('cursor-pointer', !isSingle);
      }
    }

    function executeSimulation(moduleName, inputObj, onSuccess) {
      if (activeController) {
        activeController.abort();
      }
      activeController = new AbortController();
      var seq = ++requestSeq;
      setStatus('loading');

      TTX.apiPost('/api/simulate.php', {
        module: moduleName,
        lang: lang,
        input: inputObj
      }, activeController.signal)
        .then(function (resp) {
          if (seq !== requestSeq) return;
          if (resp.status === 200 && resp.data && resp.data.ok) {
            setStatus('ready', (lang === 'en' ? 'Calculated in ' : 'Dihitung dalam ') + resp.data.latency_ms + ' ms');
            onSuccess(resp.data.result, resp.data.auto_surfaced_regulations || []);
            renderCitedRegulations(resp.data.auto_surfaced_regulations || []);
          } else {
            var errMsg = (resp.data && resp.data.message) ? resp.data.message : null;
            setStatus('error', errMsg);
          }
        })
        .catch(function (err) {
          if (err && err.name === 'AbortError') return;
          if (seq !== requestSeq) return;
          setStatus('error');
        });
    }

    // =========================================================================
    // SIMULATOR 1: UMKM 0,5% vs UMUM & NPPN
    // =========================================================================
    if (mode === 'umkm') {
      var umkmForm = document.getElementById('sim-umkm-form');
      var umkmResults = document.getElementById('sim-umkm-results');
      var entitySel = document.getElementById('umkm-entity');
      var omzetInp = document.getElementById('umkm-omzet');
      var profitInp = document.getElementById('umkm-profit');
      var regGroup = document.getElementById('umkm-registration-group');
      var opSection = document.getElementById('umkm-op-section');
      var freeProfWrap = document.getElementById('umkm-free-prof-wrap');
      var aggWrap = document.getElementById('umkm-agg-wrap');
      var hasAggChk = document.getElementById('umkm-has-agg');
      var aggInputWrap = document.getElementById('umkm-agg-input-wrap');
      var combinedOmzetInp = document.getElementById('umkm-combined-omzet');
      var umkmPtkpSel = document.getElementById('umkm-ptkp');
      var umkmWifeChk = document.getElementById('umkm-wife-combined');

      function syncUmkmVisibility() {
        var et = entitySel.value;
        var isOp = et === 'op';
        var isOpOrPtp = (et === 'op' || et === 'pt_perorangan');
        var needsRegTiming = (et === 'cv' || et === 'firma' || et === 'pt' || et === 'koperasi');

        opSection.classList.toggle('hidden', !isOp);
        freeProfWrap.classList.toggle('hidden', !isOpOrPtp);
        aggWrap.classList.toggle('hidden', !isOpOrPtp);
        regGroup.classList.toggle('hidden', !needsRegTiming);
        aggInputWrap.classList.toggle('hidden', !hasAggChk.checked);
        syncWifeCheckbox(umkmPtkpSel, umkmWifeChk);
      }

      function readUmkmInput() {
        var customNppnRaw = document.getElementById('umkm-custom-nppn').value.trim();
        return {
          entity_type: entitySel.value,
          omzet: TTX.parseIdr(omzetInp.value),
          profit: TTX.parseIdr(profitInp.value),
          registered_date: document.getElementById('umkm-reg-date').value,
          years_used: parseInt(document.getElementById('umkm-years-used').value || '0', 10) || 0,
          is_free_profession: document.getElementById('umkm-free-prof').checked,
          opted_out_to_general: document.getElementById('umkm-opted-out').checked,
          combined_other_omzet: hasAggChk.checked ? TTX.parseIdr(combinedOmzetInp.value) : 0,
          ptkp_status: document.getElementById('umkm-ptkp').value,
          wife_business_combined: document.getElementById('umkm-wife-combined').checked,
          klu_code: document.getElementById('umkm-klu').value,
          region_zone: document.getElementById('umkm-zone').value,
          custom_nppn_pct: customNppnRaw !== '' ? parseFloat(customNppnRaw) : null
        };
      }

      function renderUmkm(res, inp) {
        var elig = res.eligibility || {};
        var umkm = res.umkm_final || {};
        var gen = res.general_regime || {};
        var nppn = gen.nppn || null;
        var warnings = Array.isArray(res.warnings) ? res.warnings : [];

        if (printRecapEl) {
          printRecapEl.textContent = (lang === 'en' ? 'Inputs: ' : 'Parameter: ') +
            entityLabel(res.entity_type) + ' | Omzet: ' + TTX.formatIdr(res.omzet) +
            ' | ' + (lang === 'en' ? 'Profit: ' : 'Laba: ') + TTX.formatIdr(res.profit) +
            (inp.combined_other_omzet > 0 ? ' | Aggregated Other: ' + TTX.formatIdr(inp.combined_other_omzet) : '');
        }

        // Top Winner Banner
        var html = '<div class="ttx-card p-5 sm:p-6 border-emerald-200 bg-gradient-to-br from-emerald-50/80 to-white ttx-print-avoid">' +
          '<div class="flex flex-wrap items-start justify-between gap-4">' +
          '<div>' +
          '<span class="ttx-badge-verified">' + (lang === 'en' ? 'Most Tax-Efficient Legal Option' : 'Opsi Legal Paling Efisien') + '</span>' +
          '<h2 class="mt-2 text-xl sm:text-2xl font-extrabold text-slate-900">' + TTX.escapeHtml(regimeLabel(res.best_legal_regime)) + '</h2>' +
          '<p class="mt-1 text-xs text-slate-600">' + TTX.escapeHtml(entityLabel(res.entity_type)) + ' &middot; ' +
          (elig.eligible
            ? (elig.has_time_limit
              ? (lang === 'en' ? 'Remaining 0.5% period: ' + elig.remaining_years + ' yr(s)' : 'Sisa masa fasilitas 0,5%: ' + elig.remaining_years + ' tahun')
              : (lang === 'en' ? '0.5% Eligible — No Time Limit (PP 20/2026)' : 'Berhak 0,5% — Tanpa Batas Waktu (PP 20/2026)'))
            : (lang === 'en' ? '0.5% Not Eligible — General Regime Applies' : 'Tidak Memenuhi Syarat 0,5% — Tarif Umum Berlaku')) +
          '</p></div>' +
          '<div class="text-left sm:text-right">' +
          '<span class="block text-xs font-semibold uppercase tracking-wide text-slate-500">' + (lang === 'en' ? 'Lowest Legal Annual Tax' : 'Estimasi Pajak Legal Terendah') + '</span>' +
          '<span class="block mt-0.5 text-2xl sm:text-3xl font-extrabold text-emerald-700 ttx-num">' + TTX.formatIdr(res.best_legal_tax) + '</span>' +
          (res.estimated_savings_vs_general > 0
            ? '<span class="inline-block mt-1 text-xs font-bold text-emerald-800 bg-emerald-100 rounded-full px-2.5 py-0.5 ttx-num">' +
              (lang === 'en' ? 'Saves ' : 'Hemat ') + TTX.formatIdr(res.estimated_savings_vs_general) + (lang === 'en' ? ' vs General' : ' vs Tarif Umum') + '</span>'
            : '') +
          '</div></div></div>';

        // Warnings / PP 20/2026 Alerts
        if (warnings.length > 0) {
          html += '<div class="rounded-xl border border-amber-300 bg-amber-50 p-4 space-y-1.5 text-xs text-amber-950 ttx-print-avoid">' +
            '<p class="font-bold uppercase tracking-wide text-[11px] text-amber-800">' + (lang === 'en' ? 'Statutory Eligibility & Threshold Alerts' : 'Peringatan Kelayakan & Ambang Regulasi') + '</p>';
          warnings.forEach(function (w) {
            html += '<p class="leading-relaxed">&bull; ' + TTX.escapeHtml(translateWarning(w)) + '</p>';
          });
          html += '</div>';
        }

        // Comparison Cards Grid
        var colsClass = (res.entity_type === 'op' && nppn) ? 'grid-cols-1 md:grid-cols-3' : 'grid-cols-1 md:grid-cols-2';
        html += '<div class="grid ' + colsClass + ' gap-4">';

        // Card A: UMKM 0.5%
        var umkmIsBest = res.best_legal_regime === 'umkm_final_0_5';
        html += '<div class="ttx-card p-5 ttx-print-avoid ' + (umkmIsBest ? 'ring-2 ring-emerald-500' : '') + '">' +
          '<div class="flex items-center justify-between gap-2">' +
          '<h3 class="text-sm font-bold text-slate-900">PPh Final UMKM 0,5%</h3>' +
          (umkm.eligible
            ? '<span class="ttx-badge-verified">' + (lang === 'en' ? 'Eligible' : 'Berhak') + '</span>'
            : '<span class="ttx-badge-danger">' + (lang === 'en' ? 'Ineligible' : 'Tidak Berhak') + '</span>') +
          '</div>' +
          '<p class="mt-3 text-2xl font-extrabold ttx-num ' + (umkm.eligible ? 'text-slate-900' : 'text-slate-400') + '">' +
          (umkm.eligible ? TTX.formatIdr(umkm.total_tax) : '—') + '</p>' +
          '<dl class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs">' +
          '<div class="flex justify-between"><dt class="text-slate-500">' + (lang === 'en' ? 'OP Exempt Base' : 'Omzet Bebas OP') + '</dt><dd class="font-semibold ttx-num">' + TTX.formatIdr(umkm.exempt_amount || 0) + '</dd></div>' +
          '<div class="flex justify-between"><dt class="text-slate-500">' + (lang === 'en' ? 'Taxable Gross Base' : 'DPP Omzet Kena 0,5%') + '</dt><dd class="font-semibold ttx-num">' + TTX.formatIdr(umkm.taxable_omzet || 0) + '</dd></div>' +
          '<div class="flex justify-between"><dt class="text-slate-500">' + (lang === 'en' ? 'Eff. Rate on Omzet' : 'Tarif Efektif / Omzet') + '</dt><dd class="font-semibold ttx-num">' + (umkm.eligible ? TTX.formatPct(umkm.effective_rate_pct) : '—') + '</dd></div>' +
          '</dl></div>';

        // Card B: General Regime (Bookkeeping)
        var genIsBest = res.best_legal_regime === 'general_bookkeeping';
        html += '<div class="ttx-card p-5 ttx-print-avoid ' + (genIsBest ? 'ring-2 ring-emerald-500' : '') + '">' +
          '<div class="flex items-center justify-between gap-2">' +
          '<h3 class="text-sm font-bold text-slate-900">' + (lang === 'en' ? 'General Bookkeeping' : 'Tarif Umum Pembukuan') + '</h3>' +
          '<span class="ttx-badge-neutral">' + (res.entity_type === 'op' ? 'Ps. 17 OP' : 'Ps. 17 / 31E') + '</span>' +
          '</div>' +
          '<p class="mt-3 text-2xl font-extrabold text-slate-900 ttx-num">' + TTX.formatIdr(gen.total_tax || 0) + '</p>' +
          '<dl class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs">' +
          '<div class="flex justify-between"><dt class="text-slate-500">PhKP</dt><dd class="font-semibold ttx-num">' + TTX.formatIdr(gen.phkp || 0) + '</dd></div>' +
          (res.entity_type === 'op' && gen.ptkp
            ? '<div class="flex justify-between"><dt class="text-slate-500">PTKP (' + TTX.escapeHtml(gen.ptkp.code || '') + ')</dt><dd class="font-semibold ttx-num">' + TTX.formatIdr(gen.ptkp.amount) + '</dd></div>'
            : '<div class="flex justify-between"><dt class="text-slate-500">' + (lang === 'en' ? 'Art. 31E Zone' : 'Zona Ps. 31E') + '</dt><dd class="font-semibold">' + TTX.escapeHtml(gen.zone || '-') + '</dd></div>') +
          '<div class="flex justify-between"><dt class="text-slate-500">' + (lang === 'en' ? 'Eff. Rate on Omzet' : 'Tarif Efektif / Omzet') + '</dt><dd class="font-semibold ttx-num">' + TTX.formatPct(gen.effective_rate_pct) + '</dd></div>' +
          '</dl></div>';

        // Card C: OP NPPN (only when OP)
        if (res.entity_type === 'op' && nppn) {
          var nppnIsBest = res.best_legal_regime === 'op_nppn';
          html += '<div class="ttx-card p-5 ttx-print-avoid ' + (nppnIsBest ? 'ring-2 ring-emerald-500' : '') + '">' +
            '<div class="flex items-center justify-between gap-2">' +
            '<h3 class="text-sm font-bold text-slate-900">OP Norma (NPPN)</h3>' +
            (nppn.eligible
              ? '<span class="ttx-badge-verified">' + TTX.formatPct(nppn.nppn_pct) + '</span>'
              : '<span class="ttx-badge-danger">&ge; Rp4,8M</span>') +
            '</div>' +
            '<p class="mt-3 text-2xl font-extrabold ttx-num ' + (nppn.eligible ? 'text-slate-900' : 'text-slate-400') + '">' +
            (nppn.eligible ? TTX.formatIdr(nppn.total_tax) : '—') + '</p>' +
            '<dl class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs">' +
            '<div class="flex justify-between"><dt class="text-slate-500">KLU</dt><dd class="font-semibold ttx-num">' + TTX.escapeHtml(nppn.klu_code || '-') + '</dd></div>' +
            '<div class="flex justify-between"><dt class="text-slate-500">' + (lang === 'en' ? 'Norm Net Income' : 'Neto Norma') + '</dt><dd class="font-semibold ttx-num">' + TTX.formatIdr(nppn.net_income || 0) + '</dd></div>' +
            '<div class="flex justify-between"><dt class="text-slate-500">' + (lang === 'en' ? 'Eff. Rate on Omzet' : 'Tarif Efektif / Omzet') + '</dt><dd class="font-semibold ttx-num">' + (nppn.eligible ? TTX.formatPct(nppn.effective_rate_pct) : '—') + '</dd></div>' +
            '</dl></div>';
        }
        html += '</div>';

        umkmResults.innerHTML = html;

        // Build clean non-PII clipboard summary
        lastCopySummary = [
          '=== TeknoTaxAI (' + TTX.BUNDLE + ') — ' + (lang === 'en' ? 'MSME 0.5% vs General Tax Summary' : 'Ringkasan Simulasi UMKM 0,5% vs Umum') + ' ===',
          (lang === 'en' ? 'Entity: ' : 'Entitas: ') + entityLabel(res.entity_type),
          'Omzet: ' + TTX.formatIdr(res.omzet) + ' | ' + (lang === 'en' ? 'Profit: ' : 'Laba: ') + TTX.formatIdr(res.profit),
          (lang === 'en' ? '0.5% Final Tax: ' : 'PPh Final 0,5%: ') + (umkm.eligible ? TTX.formatIdr(umkm.total_tax) : (lang === 'en' ? 'Ineligible' : 'Tidak Berhak')),
          (lang === 'en' ? 'General Bookkeeping: ' : 'Tarif Umum Pembukuan: ') + TTX.formatIdr(gen.total_tax || 0),
          (nppn && res.entity_type === 'op' ? ('OP NPPN (' + nppn.nppn_pct + '%): ' + (nppn.eligible ? TTX.formatIdr(nppn.total_tax) : 'Ineligible (>=4.8B)')) : null),
          (lang === 'en' ? 'Best Legal Option: ' : 'Opsi Legal Terendah: ') + regimeLabel(res.best_legal_regime) + ' (' + TTX.formatIdr(res.best_legal_tax) + ')',
          'Disclaimer: ' + (lang === 'en' ? 'Educational simulation only, not binding tax consultant advice.' : 'Simulasi edukatif, bukan nasihat pajak mengikat (BKP).')
        ].filter(Boolean).join('\n');
      }

      function runUmkm() {
        syncUmkmVisibility();
        var inp = readUmkmInput();
        executeSimulation('umkm_vs_general', inp, function (res) {
          renderUmkm(res, inp);
        });
      }

      umkmForm.querySelectorAll('[data-margin-preset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var pct = parseFloat(btn.getAttribute('data-margin-preset') || '20');
          var omzetVal = TTX.parseIdr(omzetInp.value);
          profitInp.value = TTX.formatNumberId(Math.round(omzetVal * (pct / 100)));
          scheduleRun(runUmkm, true);
        });
      });

      umkmForm.addEventListener('input', function () { scheduleRun(runUmkm, false); });
      umkmForm.addEventListener('change', function () { scheduleRun(runUmkm, true); });
      umkmForm.addEventListener('submit', function (ev) { ev.preventDefault(); scheduleRun(runUmkm, true); });

      runUmkm();
    }

    // =========================================================================
    // SIMULATOR 2: KOMPARASI BADAN USAHA & CONSTRAINED SALARY OPTIMIZER
    // =========================================================================
    if (mode === 'entity') {
      var entForm = document.getElementById('sim-entity-form');
      var entResults = document.getElementById('sim-entity-results');
      var entOmzet = document.getElementById('ent-omzet');
      var entProfit = document.getElementById('ent-profit');
      var entRegDate = document.getElementById('ent-reg-date');
      var entYearsWrap = document.getElementById('ent-years-wrap');
      var salarySlider = document.getElementById('ent-salary-slider');
      var salaryDisplay = document.getElementById('ent-salary-display');
      var salaryMaxLabel = document.getElementById('ent-salary-max-label');
      var applyOptBtn = document.getElementById('ent-apply-optimal-btn');
      var entPtkpSel = document.getElementById('ent-ptkp');
      var entWifeChk = document.getElementById('ent-wife-combined');

      function syncEntitySliderBounds() {
        var profit = TTX.parseIdr(entProfit.value);
        var maxVal = Math.max(0, profit);
        salarySlider.max = String(maxVal);
        if (parseInt(salarySlider.value || '0', 10) > maxVal) {
          salarySlider.value = String(maxVal);
        }
        salaryMaxLabel.textContent = TTX.formatIdr(maxVal);
        salaryDisplay.textContent = TTX.formatIdr(parseInt(salarySlider.value || '0', 10));
        entYearsWrap.classList.toggle('hidden', entRegDate.value >= '2026-04-22');
        syncWifeCheckbox(entPtkpSel, entWifeChk);
      }

      function readEntityInput() {
        return {
          omzet: TTX.parseIdr(entOmzet.value),
          operating_profit: TTX.parseIdr(entProfit.value),
          registered_date: entRegDate.value,
          years_used: parseInt(document.getElementById('ent-years-used').value || '0', 10) || 0,
          ptkp_status: document.getElementById('ent-ptkp').value,
          wife_business_combined: document.getElementById('ent-wife-combined').checked,
          is_free_profession: document.getElementById('ent-free-prof').checked,
          dividend_reinvested: document.getElementById('ent-dividend-mode').value === '1',
          min_monthly_living_cash: TTX.parseIdr(document.getElementById('ent-min-living').value),
          annual_director_salary: parseInt(salarySlider.value || '0', 10) || 0
        };
      }

      function renderEntity(res, inp) {
        var entities = res.entities || {};
        var order = ['op', 'cv', 'pt_perorangan', 'pt'];
        var ptOpt = entities.pt && entities.pt.detail ? entities.pt.detail.selected_optimizer : null;
        if (ptOpt && typeof ptOpt.optimal_annual_salary === 'number') {
          lastOptimalSalary = ptOpt.optimal_annual_salary;
        }

        if (printRecapEl) {
          printRecapEl.textContent = 'Omzet: ' + TTX.formatIdr(res.omzet) +
            ' | ' + (lang === 'en' ? 'Operating Profit: ' : 'Laba Usaha: ') + TTX.formatIdr(res.operating_profit) +
            ' | PTKP: ' + inp.ptkp_status + (inp.wife_business_combined ? ' (K/I)' : '') +
            ' | ' + (lang === 'en' ? 'Min Living Cash: ' : 'Kas Hidup Min: ') + TTX.formatIdr(inp.min_monthly_living_cash) + '/bln';
        }

        var html = '<div class="ttx-card p-5 border-emerald-200 bg-gradient-to-br from-emerald-50/80 to-white ttx-print-avoid">' +
          '<div class="flex flex-wrap items-center justify-between gap-4">' +
          '<div>' +
          '<span class="ttx-badge-verified">' + (lang === 'en' ? 'Lowest Combined Legal Tax Entity' : 'Entitas dengan Total Pajak Legal Terendah') + '</span>' +
          '<h2 class="mt-1.5 text-xl sm:text-2xl font-extrabold text-slate-900">' + TTX.escapeHtml(entityLabel(res.recommended_lowest_tax_entity)) + '</h2>' +
          '</div>' +
          '<div class="text-left sm:text-right">' +
          '<span class="block text-xs font-semibold uppercase text-slate-500">' + (lang === 'en' ? 'Total Combined Tax' : 'Total Pajak Gabungan') + '</span>' +
          '<span class="block text-2xl sm:text-3xl font-extrabold text-emerald-700 ttx-num">' + TTX.formatIdr(res.recommended_lowest_tax_amount) + '</span>' +
          '</div></div></div>';

        // 4-Entity Grid
        html += '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
        order.forEach(function (key) {
          var card = entities[key];
          if (!card) return;
          var isWinner = (key === res.recommended_lowest_tax_entity);
          var scaleOk = card.eligible_entity_scale !== false;

          html += '<article class="ttx-card p-5 ttx-print-avoid ' + (isWinner ? 'ring-2 ring-emerald-500' : '') + (!scaleOk ? ' opacity-80 bg-rose-50/40 border-rose-200' : '') + '">' +
            '<div class="flex items-start justify-between gap-2">' +
            '<div>' +
            '<h3 class="text-base font-extrabold text-slate-900">' + TTX.escapeHtml(entityLabel(key)) + '</h3>' +
            '<p class="text-[11px] font-medium text-slate-500 mt-0.5">' + TTX.escapeHtml(regimeLabel(card.best_regime)) + '</p>' +
            '</div>' +
            (isWinner
              ? '<span class="ttx-badge-verified">' + (lang === 'en' ? 'Lowest Tax' : 'Terhemat') + '</span>'
              : (!scaleOk ? '<span class="ttx-badge-danger">&gt; Rp15M</span>' : '')) +
            '</div>' +
            '<div class="mt-3 flex items-baseline justify-between gap-2">' +
            '<span class="text-2xl font-extrabold text-slate-900 ttx-num">' + TTX.formatIdr(card.total_combined_tax) + '</span>' +
            '<span class="text-xs font-semibold text-slate-500 ttx-num">' + TTX.formatPct(card.effective_on_profit_pct) + (lang === 'en' ? ' of profit' : ' dr laba') + '</span>' +
            '</div>' +
            '<dl class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs">' +
            '<div class="flex justify-between"><dt class="text-slate-500">' + (lang === 'en' ? 'Entity Tax' : 'Pajak Entitas / Badan') + '</dt><dd class="font-semibold ttx-num">' + TTX.formatIdr(card.entity_tax) + '</dd></div>' +
            '<div class="flex justify-between"><dt class="text-slate-500">' + (lang === 'en' ? 'Owner Extraction Tax (PPh 21 + Div)' : 'Pajak Tarik Hasil (PPh 21 + Div)') + '</dt><dd class="font-semibold ttx-num">' + TTX.formatIdr(card.owner_extraction_tax) + '</dd></div>' +
            '<div class="flex justify-between"><dt class="text-slate-500">' + (lang === 'en' ? 'Net Cash / Wealth to Owner' : 'Kas / Kekayaan Bersih Pemilik') + '</dt><dd class="font-bold text-emerald-700 ttx-num">' + TTX.formatIdr(card.net_cash_to_owner) + '</dd></div>' +
            '</dl>';

          if (Array.isArray(card.warnings) && card.warnings.length > 0) {
            html += '<div class="mt-3 pt-2.5 border-t border-slate-100 space-y-1 text-[11px] text-amber-900">';
            card.warnings.forEach(function (w) {
              html += '<p>&bull; ' + TTX.escapeHtml(translateWarning(w)) + '</p>';
            });
            html += '</div>';
          }
          html += '</article>';
        });
        html += '</div>';

        // Director Salary vs EAT Dividend Constrained Optimizer Breakdown Panel (Standard PT)
        if (ptOpt && ptOpt.optimal_simulation && ptOpt.baseline_simulation) {
          var opt = ptOpt.optimal_simulation;
          var base = ptOpt.baseline_simulation;
          html += '<div class="ttx-card p-5 sm:p-6 space-y-4 ttx-print-avoid">' +
            '<div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">' +
            '<div>' +
            '<h3 class="text-base font-bold text-slate-900">' + (lang === 'en' ? 'PT Director Salary vs EAT Dividend Breakdown' : 'Rincian Gaji Direktur vs Dividen EAT (PT Biasa)') + '</h3>' +
            '<p class="text-xs text-slate-500">' + (lang === 'en' ? 'Constraint floor: min ' : 'Batas bawah wajib: min ') + TTX.formatIdr(ptOpt.constraint_min_monthly_living_cash) +
            (lang === 'en' ? '/mo living cashflow (' : '/bln kas hidup (') + TTX.formatIdr(ptOpt.constraint_min_annual_salary) + (lang === 'en' ? '/yr)' : '/thn)') + '</p>' +
            '</div>' +
            (ptOpt.savings_vs_baseline > 0
              ? '<span class="ttx-badge-verified ttx-num">' + (lang === 'en' ? 'Optimizer saves ' : 'Optimizer hemat ') + TTX.formatIdr(ptOpt.savings_vs_baseline) + '</span>'
              : '<span class="ttx-badge-verified">' + (lang === 'en' ? 'Slider is at optimal point' : 'Slider sudah di titik optimal') + '</span>') +
            '</div>' +
            '<div class="overflow-x-auto">' +
            '<table class="w-full text-xs text-left">' +
            '<thead><tr class="border-b border-slate-200 text-slate-500">' +
            '<th class="py-2 pr-3 font-semibold">' + (lang === 'en' ? 'Component' : 'Komponen') + '</th>' +
            '<th class="py-2 px-3 font-semibold text-right">' + (lang === 'en' ? 'Current Slider' : 'Slider Saat Ini') + '</th>' +
            '<th class="py-2 pl-3 font-semibold text-right text-emerald-700">' + (lang === 'en' ? 'Constrained Optimal' : 'Titik Optimal Terbatas') + '</th>' +
            '</tr></thead><tbody class="divide-y divide-slate-100 ttx-num">' +
            '<tr><td class="py-2 pr-3 font-medium text-slate-700">' + (lang === 'en' ? 'Annual Director Salary' : 'Gaji Direktur Tahunan') + '</td><td class="py-2 px-3 text-right font-semibold">' + TTX.formatIdr(base.annual_director_salary) + '</td><td class="py-2 pl-3 text-right font-bold text-emerald-700">' + TTX.formatIdr(opt.annual_director_salary) + '</td></tr>' +
            '<tr><td class="py-2 pr-3 text-slate-600">' + (lang === 'en' ? 'Corporate Income Tax (EBT → Ps. 31E/17)' : 'PPh Badan (setelah biaya gaji)') + '</td><td class="py-2 px-3 text-right">' + TTX.formatIdr(base.corporate_tax) + '</td><td class="py-2 pl-3 text-right">' + TTX.formatIdr(opt.corporate_tax) + '</td></tr>' +
            '<tr><td class="py-2 pr-3 text-slate-600">' + (lang === 'en' ? 'Dividend Base (EAT after Corp Tax)' : 'Basis Dividen (Laba Setelah Pajak / EAT)') + '</td><td class="py-2 px-3 text-right">' + TTX.formatIdr(base.eat_after_corporate_tax) + '</td><td class="py-2 pl-3 text-right">' + TTX.formatIdr(opt.eat_after_corporate_tax) + '</td></tr>' +
            '<tr><td class="py-2 pr-3 text-slate-600">' + (lang === 'en' ? 'Director Annual PPh 21 (PMK 168/2023)' : 'PPh 21 Tahunan Direktur (PMK 168/2023)') + '</td><td class="py-2 px-3 text-right">' + TTX.formatIdr(base.pph21_director.total_tax) + '</td><td class="py-2 pl-3 text-right">' + TTX.formatIdr(opt.pph21_director.total_tax) + '</td></tr>' +
            '<tr><td class="py-2 pr-3 text-slate-600">' + (lang === 'en' ? 'Dividend Tax (' + opt.dividend_rate_pct + '%)' : 'Pajak Dividen (' + opt.dividend_rate_pct + '%)') + '</td><td class="py-2 px-3 text-right">' + TTX.formatIdr(base.dividend_tax) + '</td><td class="py-2 pl-3 text-right">' + TTX.formatIdr(opt.dividend_tax) + '</td></tr>' +
            '<tr class="bg-slate-50 font-bold"><td class="py-2.5 pr-3 text-slate-900">' + (lang === 'en' ? 'Total Combined Tax' : 'Total Pajak Gabungan') + '</td><td class="py-2.5 px-3 text-right text-slate-900">' + TTX.formatIdr(base.total_combined_tax) + '</td><td class="py-2.5 pl-3 text-right text-emerald-700">' + TTX.formatIdr(opt.total_combined_tax) + '</td></tr>' +
            '<tr><td class="py-2 pr-3 text-slate-600">' + (lang === 'en' ? 'Liquid Personal Cash' : 'Kas Likuid Pribadi (Siap Pakai)') + '</td><td class="py-2 px-3 text-right">' + TTX.formatIdr(base.liquid_personal_cash_owner) + '</td><td class="py-2 pl-3 text-right font-semibold">' + TTX.formatIdr(opt.liquid_personal_cash_owner) + '</td></tr>' +
            '</tbody></table></div></div>';
        }

        entResults.innerHTML = html;

        lastCopySummary = [
          '=== TeknoTaxAI (' + TTX.BUNDLE + ') — ' + (lang === 'en' ? 'Entity Comparison Summary' : 'Ringkasan Komparasi Badan Usaha') + ' ===',
          'Omzet: ' + TTX.formatIdr(res.omzet) + ' | ' + (lang === 'en' ? 'Operating Profit: ' : 'Laba Usaha: ') + TTX.formatIdr(res.operating_profit),
          'OP: ' + TTX.formatIdr(entities.op.total_combined_tax) + ' | CV: ' + TTX.formatIdr(entities.cv.total_combined_tax),
          'PT Perorangan: ' + TTX.formatIdr(entities.pt_perorangan.total_combined_tax) + (entities.pt_perorangan.eligible_entity_scale ? '' : ' (>Rp15M cap)') + ' | PT Biasa: ' + TTX.formatIdr(entities.pt.total_combined_tax),
          (ptOpt ? ((lang === 'en' ? 'PT Optimal Salary: ' : 'Gaji Optimal PT: ') + TTX.formatIdr(ptOpt.optimal_annual_salary) + '/yr') : null),
          (lang === 'en' ? 'Lowest Combined Tax: ' : 'Terhemat: ') + entityLabel(res.recommended_lowest_tax_entity) + ' (' + TTX.formatIdr(res.recommended_lowest_tax_amount) + ')',
          'Disclaimer: ' + (lang === 'en' ? 'Educational simulation only, not binding tax consultant advice.' : 'Simulasi edukatif, bukan nasihat pajak mengikat (BKP).')
        ].filter(Boolean).join('\n');
      }

      function runEntity() {
        syncEntitySliderBounds();
        var inp = readEntityInput();
        executeSimulation('entity_comparison', inp, function (res) {
          renderEntity(res, inp);
        });
      }

      salarySlider.addEventListener('input', function () {
        salaryDisplay.textContent = TTX.formatIdr(parseInt(salarySlider.value || '0', 10));
        scheduleRun(runEntity, false);
      });

      if (applyOptBtn) {
        applyOptBtn.addEventListener('click', function () {
          if (typeof lastOptimalSalary === 'number') {
            salarySlider.value = String(lastOptimalSalary);
            salaryDisplay.textContent = TTX.formatIdr(lastOptimalSalary);
            scheduleRun(runEntity, true);
          }
        });
      }

      entForm.addEventListener('input', function (ev) {
        if (ev.target === salarySlider) return;
        syncEntitySliderBounds();
        scheduleRun(runEntity, false);
      });
      entForm.addEventListener('change', function () { scheduleRun(runEntity, true); });
      entForm.addEventListener('submit', function (ev) { ev.preventDefault(); scheduleRun(runEntity, true); });

      runEntity();
    }

    // =========================================================================
    // SIMULATOR 3: DEDUCTIBLE & PKP/PPN CHECKER
    // =========================================================================
    if (mode === 'deductible') {
      var dedForm = document.getElementById('sim-deductible-form');
      var dedSummary = document.getElementById('sim-deductible-summary');
      var dedSearch = document.getElementById('ded-search');
      var dedEntity = document.getElementById('ded-entity');
      var dedOmzet = document.getElementById('ded-omzet');
      var dedIsPkp = document.getElementById('ded-is-pkp');
      var dedLuxury = document.getElementById('ded-luxury');

      function readDeductibleInput() {
        var expenses = [];
        document.querySelectorAll('[data-expense-amount]').forEach(function (inp) {
          var id = inp.getAttribute('data-expense-amount');
          var amt = TTX.parseIdr(inp.value);
          if (id && amt > 0) {
            expenses.push({ id: id, amount: amt });
          }
        });
        return {
          entity_type: dedEntity.value,
          omzet: TTX.parseIdr(dedOmzet.value),
          is_already_pkp: dedIsPkp.checked,
          sells_luxury_goods: dedLuxury.checked,
          expenses: expenses
        };
      }

      function filterRowsLocally() {
        var q = (dedSearch ? dedSearch.value : '').trim().toLowerCase();
        document.querySelectorAll('[data-expense-row]').forEach(function (row) {
          var hay = row.getAttribute('data-search-text') || '';
          row.classList.toggle('hidden', q !== '' && hay.indexOf(q) === -1);
        });
      }

      function updateCatalogOverrides(catalog) {
        if (!Array.isArray(catalog)) return;
        var byId = {};
        catalog.forEach(function (item) { byId[item.id] = item; });

        document.querySelectorAll('[data-expense-row]').forEach(function (row) {
          var id = row.getAttribute('data-expense-row');
          var item = byId[id];
          if (!item) return;

          var badge = row.querySelector('[data-row-badge]');
          var art = row.querySelector('[data-row-article]');
          var exp = row.querySelector('[data-row-explanation]');
          if (badge) {
            badge.className = item.status === 'deductible'
              ? 'ttx-badge-verified'
              : (item.status === 'conditional' ? 'ttx-badge-warn' : 'ttx-badge-danger');
            badge.textContent = item.status === 'deductible'
              ? 'Deductible'
              : (item.status === 'conditional' ? (lang === 'en' ? 'Conditional' : 'Bersyarat') : 'Non-Deductible');
          }
          if (art) art.textContent = Array.isArray(item.regulation_ids) ? item.regulation_ids.join(' · ') : (item.article || '');
          if (exp) exp.textContent = lang === 'en' ? (item.explanation_en || item.explanation_id || '') : (item.explanation_id || '');
        });
      }

      function renderDeductible(res, inp) {
        var pkp = res.pkp_status || {};
        var rev = res.expenses_review || {};
        updateCatalogOverrides(res.catalog);

        if (printRecapEl) {
          printRecapEl.textContent = (lang === 'en' ? 'Entity: ' : 'Entitas: ') + entityLabel(inp.entity_type) +
            ' | Omzet: ' + TTX.formatIdr(pkp.omzet || 0) +
            ' | PKP: ' + (pkp.is_already_pkp ? 'Yes' : 'No') +
            ' | ' + (lang === 'en' ? 'Luxury BKP: ' : 'Barang Mewah: ') + (pkp.sells_luxury_goods ? 'Yes' : 'No');
        }

        var pkpBadge = pkp.must_register_pkp
          ? '<span class="ttx-badge-danger">' + (lang === 'en' ? 'Mandatory PKP Registration' : 'Wajib Daftar PKP') + '</span>'
          : (pkp.is_already_pkp
            ? '<span class="ttx-badge-verified">' + (lang === 'en' ? 'Active PKP' : 'PKP Aktif') + '</span>'
            : '<span class="ttx-badge-neutral">' + (lang === 'en' ? 'Small Enterprise (Optional PKP)' : 'Pengusaha Kecil (PKP Opsional)') + '</span>');

        var pkpHeadline = pkp.must_register_pkp
          ? (lang === 'en'
            ? 'Must apply for PKP no later than END OF FISCAL YEAR (PMK 164/2023 Art. 17) and collect VAT starting the next fiscal year.'
            : 'Wajib lapor pengukuhan PKP paling lambat AKHIR TAHUN BUKU (PMK 164/2023 Ps. 17) dan mulai pungut PPN awal tahun buku berikutnya.')
          : (pkp.is_already_pkp
            ? (lang === 'en' ? 'Collect VAT on taxable deliveries and issue e-Faktur via Coretax (PMK 81/2024).' : 'Wajib memungut PPN atas penyerahan BKP/JKP dan menerbitkan Faktur Pajak melalui Coretax (PMK 81/2024).')
            : (lang === 'en' ? 'Gross revenue is <= Rp4.8B threshold; PKP registration is optional unless required by B2B clients.' : 'Omzet <= Rp4,8 Miliar; pengukuhan PKP bersifat opsional kecuali dibutuhkan klien B2B.'));

        var html = '<div class="ttx-card p-5 lg:col-span-6 ttx-print-avoid">' +
          '<div class="flex flex-wrap items-center justify-between gap-2">' +
          '<h2 class="text-sm font-bold text-slate-900">' + (lang === 'en' ? 'PKP & Effective VAT Status (PMK 164/2023 & 131/2024)' : 'Status Kewajiban PKP & Tarif PPN Efektif') + '</h2>' +
          pkpBadge +
          '</div>' +
          '<p class="mt-2.5 text-xs sm:text-sm text-slate-700 leading-relaxed">' + TTX.escapeHtml(pkpHeadline) + '</p>' +
          '<div class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-2 gap-3 text-xs">' +
          '<div><span class="block text-slate-500">' + (lang === 'en' ? 'Statutory VAT Rate' : 'Tarif PPN UU') + '</span><span class="font-bold text-slate-900 ttx-num">' + TTX.formatPct(pkp.statutory_ppn_rate_pct) + '</span></div>' +
          '<div><span class="block text-slate-500">' + (lang === 'en' ? 'Effective VAT Rate' : 'Tarif PPN Efektif') + '</span><span class="font-extrabold text-emerald-700 ttx-num">' + TTX.formatPct(pkp.effective_ppn_rate_pct) + (pkp.sells_luxury_goods ? ' (Luxury)' : ' (DPP ' + TTX.escapeHtml(pkp.dpp_ratio_non_luxury) + ')') + '</span></div>' +
          '</div></div>';

        html += '<div class="ttx-card p-5 lg:col-span-6 ttx-print-avoid">' +
          '<div class="flex items-center justify-between gap-2">' +
          '<h2 class="text-sm font-bold text-slate-900">' + (lang === 'en' ? 'Expense Fiscal Correction Summary' : 'Ringkasan Koreksi Fiskal Biaya') + '</h2>' +
          '<span class="ttx-badge-neutral">' + TTX.escapeHtml(entityLabel(rev.entity_type || inp.entity_type)) + '</span>' +
          '</div>' +
          '<div class="mt-4 grid grid-cols-3 gap-3 text-xs">' +
          '<div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3"><span class="block text-emerald-800 font-semibold">Deductible</span><span class="block mt-1 text-sm sm:text-base font-extrabold text-emerald-900 ttx-num">' + TTX.formatIdr(rev.deductible_amount || 0) + '</span></div>' +
          '<div class="rounded-lg bg-amber-50 border border-amber-200 p-3"><span class="block text-amber-800 font-semibold">' + (lang === 'en' ? 'Conditional' : 'Bersyarat') + '</span><span class="block mt-1 text-sm sm:text-base font-extrabold text-amber-900 ttx-num">' + TTX.formatIdr(rev.conditional_amount || 0) + '</span></div>' +
          '<div class="rounded-lg bg-rose-50 border border-rose-200 p-3"><span class="block text-rose-800 font-semibold">' + (lang === 'en' ? 'Positive Corr.' : 'Koreksi Positif') + '</span><span class="block mt-1 text-sm sm:text-base font-extrabold text-rose-900 ttx-num">' + TTX.formatIdr(rev.non_deductible_correction || 0) + '</span></div>' +
          '</div></div>';

        dedSummary.innerHTML = html;

        lastCopySummary = [
          '=== TeknoTaxAI (' + TTX.BUNDLE + ') — ' + (lang === 'en' ? 'PKP/VAT & Deductible Summary' : 'Ringkasan PKP/PPN & Biaya Deductible') + ' ===',
          (lang === 'en' ? 'Entity: ' : 'Entitas: ') + entityLabel(inp.entity_type) + ' | Omzet: ' + TTX.formatIdr(pkp.omzet || 0),
          'PKP: ' + pkpHeadline,
          (lang === 'en' ? 'Effective VAT: ' : 'Tarif PPN Efektif: ') + TTX.formatPct(pkp.effective_ppn_rate_pct),
          'Deductible: ' + TTX.formatIdr(rev.deductible_amount || 0) + ' | Conditional: ' + TTX.formatIdr(rev.conditional_amount || 0) + ' | Non-Deductible Correction: ' + TTX.formatIdr(rev.non_deductible_correction || 0),
          'Disclaimer: ' + (lang === 'en' ? 'Educational simulation only, not binding tax consultant advice.' : 'Simulasi edukatif, bukan nasihat pajak mengikat (BKP).')
        ].join('\n');
      }

      function runDeductible() {
        var inp = readDeductibleInput();
        executeSimulation('deductible_pkp', inp, function (res) {
          renderDeductible(res, inp);
        });
      }

      if (dedSearch) {
        dedSearch.addEventListener('input', filterRowsLocally);
      }

      dedForm.addEventListener('input', function (ev) {
        if (ev.target === dedSearch) return;
        scheduleRun(runDeductible, false);
      });
      dedForm.addEventListener('change', function () { scheduleRun(runDeductible, true); });
      document.querySelectorAll('[data-expense-amount]').forEach(function (inp) {
        inp.addEventListener('input', function () { scheduleRun(runDeductible, false); });
      });

      runDeductible();
    }
  }

  document.addEventListener('DOMContentLoaded', boot);
})();
