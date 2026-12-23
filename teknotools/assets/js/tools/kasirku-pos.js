/**
 * TeknoTools — Tool #11 Launcher Analytics (KasirKu POS v2.0)
 * Fires GTM custom cta_click event when visitors open KasirKu login/register.
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-kasirku-launcher');
  if (!root) return;

  root.querySelectorAll('[data-kasirku-launch]').forEach(function (link) {
    link.addEventListener('click', function () {
      var target = link.getAttribute('data-kasirku-launch') || 'login';
      if (window.TktAnalytics && typeof window.TktAnalytics.track === 'function') {
        window.TktAnalytics.track('cta_click', {
          cta_target: 'kasirku_' + target,
          destination: link.getAttribute('href') || ''
        });
      }
    });
  });
})();
