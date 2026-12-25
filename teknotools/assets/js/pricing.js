/**
 * TeknoTools — Pricing Page Billing Toggle & Waitlist Modal Triggers
 */
(function () {
  'use strict';

  var cycle = 'monthly';
  var toggleBtns = document.querySelectorAll('[data-billing-cycle]');
  var priceEls = document.querySelectorAll('[data-price-monthly]');
  var labelEls = document.querySelectorAll('[data-cycle-label]');
  var planBtns = document.querySelectorAll('[data-select-plan]');
  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';

  function updateCycle(nextCycle) {
    cycle = nextCycle === 'yearly' ? 'yearly' : 'monthly';
    toggleBtns.forEach(function (btn) {
      var active = btn.getAttribute('data-billing-cycle') === cycle;
      btn.className = active
        ? 'px-4 py-2 rounded-xl bg-white dark:bg-tech-card text-brand-600 dark:text-brand-400 shadow-sm transition-all'
        : 'px-4 py-2 rounded-xl text-slate-600 dark:text-slate-300 transition-all';
    });
    priceEls.forEach(function (el) {
      el.textContent = el.getAttribute(cycle === 'yearly' ? 'data-price-yearly' : 'data-price-monthly');
    });
    labelEls.forEach(function (el) {
      el.textContent = '/ ' + (cycle === 'yearly' ? (isId ? 'tahun' : 'year') : (isId ? 'bulan' : 'month'));
    });
    document.querySelectorAll('[data-select-plan-monthly]').forEach(function (btn) {
      btn.setAttribute('data-select-plan', btn.getAttribute(cycle === 'yearly' ? 'data-select-plan-yearly' : 'data-select-plan-monthly'));
    });
  }

  toggleBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      updateCycle(btn.getAttribute('data-billing-cycle'));
    });
  });

  planBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var planCode = btn.getAttribute('data-select-plan') || 'pro_monthly';
      if (window.TktAuthModal && typeof window.TktAuthModal.open === 'function') {
        window.TktAuthModal.open({
          kind: 'waitlist',
          planCode: planCode,
          sourceTool: 'pricing_page'
        });
      }
    });
  });

  if (window.TktAnalytics && typeof window.TktAnalytics.track === 'function') {
    window.TktAnalytics.track('view_item_list', {
      item_list_name: 'TeknoTools Hybrid Pricing'
    });
  }
})();
