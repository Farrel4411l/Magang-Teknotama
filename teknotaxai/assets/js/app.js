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

  // Init Desktop Hybrid Hover+Click Dropdown & Mobile Drawer (1:1 parity)
  function initNavigation() {
    var dropdowns = document.querySelectorAll('[data-dropdown]');
    var desktopHoverMq = window.matchMedia ? window.matchMedia('(hover: hover) and (pointer: fine)') : null;

    function openDropdown(dd) {
      var btn = dd.querySelector('[data-dropdown-toggle]');
      var menu = dd.querySelector('[data-dropdown-menu]');
      var chev = dd.querySelector('[data-dropdown-chevron]');
      if (menu) menu.classList.remove('hidden');
      if (btn) btn.setAttribute('aria-expanded', 'true');
      if (chev) chev.classList.add('rotate-180');
    }

    function closeAllDropdowns() {
      dropdowns.forEach(function (dd) {
        if (dd._ttxCloseTimer) {
          clearTimeout(dd._ttxCloseTimer);
          dd._ttxCloseTimer = null;
        }
        dd._ttxHoverOpenedAt = 0;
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

      dd.addEventListener('mouseenter', function () {
        if (!desktopHoverMq || !desktopHoverMq.matches) return;
        if (dd._ttxCloseTimer) {
          clearTimeout(dd._ttxCloseTimer);
          dd._ttxCloseTimer = null;
        }
        if (menu.classList.contains('hidden')) {
          closeAllDropdowns();
          openDropdown(dd);
          dd._ttxHoverOpenedAt = Date.now();
        }
      });

      dd.addEventListener('mouseleave', function () {
        if (!desktopHoverMq || !desktopHoverMq.matches) return;
        if (dd._ttxCloseTimer) clearTimeout(dd._ttxCloseTimer);
        dd._ttxCloseTimer = setTimeout(function () {
          dd._ttxCloseTimer = null;
          dd._ttxHoverOpenedAt = 0;
          menu.classList.add('hidden');
          btn.setAttribute('aria-expanded', 'false');
          if (chev) chev.classList.remove('rotate-180');
        }, 140);
      });

      btn.addEventListener('click', function (ev) {
        ev.stopPropagation();
        if (dd._ttxCloseTimer) {
          clearTimeout(dd._ttxCloseTimer);
          dd._ttxCloseTimer = null;
        }
        var isHidden = menu.classList.contains('hidden');
        if (!isHidden && dd._ttxHoverOpenedAt && (Date.now() - dd._ttxHoverOpenedAt < 350)) {
          dd._ttxHoverOpenedAt = 0;
          return;
        }
        closeAllDropdowns();
        if (isHidden) {
          openDropdown(dd);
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

  function entityLabel(code) {
    var k = String(code || '').toLowerCase();
    var map = {
      'op': LANG === 'en' ? 'Individual (Orang Pribadi)' : 'Orang Pribadi (OP)',
      'cv': 'CV (Persekutuan Komanditer)',
      'pt_perorangan': LANG === 'en' ? 'Single-Member PT (PT Perorangan)' : 'PT Perorangan',
      'pt': LANG === 'en' ? 'Standard PT (PT Biasa)' : 'PT Biasa',
      'firma': 'Firma',
      'koperasi': LANG === 'en' ? 'Cooperative (Koperasi)' : 'Koperasi'
    };
    return map[k] || String(code || '').toUpperCase();
  }

  function regimeLabel(code) {
    var k = String(code || '');
    var idMap = {
      'umkm_final_0_5': 'PPh Final UMKM 0,5%',
      'umkm_final_0_5_transition': 'PPh Final UMKM 0,5% (Transisi)',
      'general_bookkeeping': 'Tarif Umum Pembukuan (Ps. 17/31E)',
      'op_bookkeeping_ps17': 'Tarif Umum Pembukuan OP (Ps. 17)',
      'corporate_ps17_31e': 'PPh Badan Tarif Umum (Ps. 17 / 31E)',
      'corporate_ps17_31e_optimized': 'PPh Badan Ps. 17/31E + Optimasi Gaji/Dividen',
      'op_nppn': 'OP Norma Penghitungan (NPPN)'
    };
    var enMap = {
      'umkm_final_0_5': '0.5% MSME Final Tax',
      'umkm_final_0_5_transition': '0.5% MSME Final Tax (Transition)',
      'general_bookkeeping': 'General Bookkeeping (Art. 17/31E)',
      'op_bookkeeping_ps17': 'Individual Bookkeeping (Art. 17)',
      'corporate_ps17_31e': 'Corporate Tax General (Art. 17 / 31E)',
      'corporate_ps17_31e_optimized': 'Corporate Art. 17/31E + Optimized Split',
      'op_nppn': 'Individual Net Income Norm (NPPN)'
    };
    var dict = LANG === 'en' ? enMap : idMap;
    return dict[k] || (k ? k.replace(/_/g, ' ') : '');
  }

  function translateWarning(code) {
    var k = String(code || '');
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
    var dict = LANG === 'en' ? mapEn : mapId;
    return dict[k] || (k ? k.replace(/_/g, ' ') : '');
  }

  function pkpStatusLabel(code) {
    var k = String(code || '');
    var idMap = {
      'small_enterprise_optional_pkp': 'Pengusaha Kecil — PKP Opsional (<= Rp4,8M)',
      'registered_pkp': 'PKP Terdaftar Aktif',
      'mandatory_pkp_by_end_of_fiscal_year': 'Wajib Lapor PKP Maks. Akhir Tahun Buku'
    };
    var enMap = {
      'small_enterprise_optional_pkp': 'Small Enterprise — Optional PKP (<= Rp4.8B)',
      'registered_pkp': 'Active Registered PKP',
      'mandatory_pkp_by_end_of_fiscal_year': 'Mandatory PKP by Fiscal Year-End'
    };
    var dict = LANG === 'en' ? enMap : idMap;
    return dict[k] || (k ? k.replace(/_/g, ' ') : '-');
  }

  function zoneLabel(code) {
    var k = String(code || '');
    var idMap = {
      'full_31e_11pct': 'Fasilitas Penuh Ps. 31E (11%)',
      'proportional_31e': 'Proporsional Ps. 31E (11% + 22%)',
      'standard_22pct': 'Tarif Umum Penuh (22%)',
      'loss_or_zero': 'Nihil / Rugi Fiskal (Rp 0)',
      'final_0_5_gross': 'PPh Final 0,5% (Basis Omzet)'
    };
    var enMap = {
      'full_31e_11pct': 'Full Art. 31E Discount (11%)',
      'proportional_31e': 'Proportional Art. 31E (11% + 22%)',
      'standard_22pct': 'Standard General Rate (22%)',
      'loss_or_zero': 'Zero / Loss (Rp 0)',
      'final_0_5_gross': '0.5% MSME Final (Gross Base)'
    };
    var dict = LANG === 'en' ? enMap : idMap;
    return dict[k] || (k ? k.replace(/_/g, ' ') : '-');
  }

  function categoryLabel(code) {
    var k = String(code || '');
    var idMap = {
      'pph_final_umkm': 'UMKM 0,5%',
      'pph_badan': 'PPh Badan',
      'pph_op': 'PPh OP & PTKP',
      'nppn': 'NPPN',
      'dividen_kompensasi': 'Gaji & Dividen',
      'badan_usaha': 'Badan Usaha',
      'ppn_pkp': 'PKP & PPN',
      'deductible': 'Deductible & Natura'
    };
    var enMap = {
      'pph_final_umkm': 'MSME 0.5%',
      'pph_badan': 'Corporate Tax',
      'pph_op': 'Individual & PTKP',
      'nppn': 'NPPN',
      'dividen_kompensasi': 'Director & Dividend',
      'badan_usaha': 'Entity Rules (CV/PT)',
      'ppn_pkp': 'PKP & VAT',
      'deductible': 'Deductible & Natura'
    };
    var dict = LANG === 'en' ? enMap : idMap;
    return dict[k] || (k ? k.replace(/_/g, ' ') : '');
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
    entityLabel: entityLabel,
    regimeLabel: regimeLabel,
    translateWarning: translateWarning,
    pkpStatusLabel: pkpStatusLabel,
    zoneLabel: zoneLabel,
    categoryLabel: categoryLabel,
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
