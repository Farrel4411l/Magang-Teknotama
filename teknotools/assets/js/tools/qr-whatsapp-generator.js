/**
 * Tool #3 Logic: QR Code & WhatsApp Link Generator (100% Client-Side via self-hosted QRCode)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-qr-tool');
  if (!root) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var tabs = document.querySelectorAll('[data-qr-tab]');
  var panels = {
    wa: document.getElementById('qr-panel-wa'),
    url: document.getElementById('qr-panel-url'),
    wifi: document.getElementById('qr-panel-wifi')
  };
  var activeMode = 'wa';

  var waCc = document.getElementById('qr-wa-cc');
  var waPhone = document.getElementById('qr-wa-phone');
  var waMsg = document.getElementById('qr-wa-msg');
  var waPreview = document.getElementById('qr-wa-link-preview');
  var waCopyBtn = document.getElementById('qr-wa-copy-btn');
  var waTestLink = document.getElementById('qr-wa-test-link');

  var urlText = document.getElementById('qr-url-text');
  var wifiSsid = document.getElementById('qr-wifi-ssid');
  var wifiEnc = document.getElementById('qr-wifi-enc');
  var wifiPass = document.getElementById('qr-wifi-pass');

  var fgColor = document.getElementById('qr-fg-color');
  var bgColor = document.getElementById('qr-bg-color');
  var eccSelect = document.getElementById('qr-ecc');
  var sizeSelect = document.getElementById('qr-size');
  var canvas = document.getElementById('qr-canvas');
  var dlPngBtn = document.getElementById('qr-dl-png');
  var dlSvgBtn = document.getElementById('qr-dl-svg');

  function buildWhatsAppLink() {
    var cc = String(waCc.value || '62').replace(/\D/g, '') || '62';
    var num = String(waPhone.value || '').replace(/\D/g, '');
    if (num.indexOf('0') === 0) {
      num = cc + num.slice(1);
    } else if (num && num.indexOf(cc) !== 0 && num.length <= 12) {
      num = cc + num;
    }
    var base = 'https://wa.me/' + (num || cc);
    var msg = String(waMsg.value || '').trim();
    return msg ? base + '?text=' + encodeURIComponent(msg) : base;
  }

  function escapeWifi(val) {
    return String(val || '').replace(/([\\;,:""])/g, '\\$1');
  }

  function getPayload() {
    if (activeMode === 'wa') {
      var waLink = buildWhatsAppLink();
      waPreview.textContent = waLink;
      waTestLink.href = waLink;
      return waLink;
    }
    if (activeMode === 'wifi') {
      var enc = wifiEnc.value;
      var ssid = escapeWifi(wifiSsid.value.trim() || 'WiFi');
      var pass = enc === 'nopass' ? '' : escapeWifi(wifiPass.value);
      return 'WIFI:T:' + enc + ';S:' + ssid + ';P:' + pass + ';;';
    }
    return String(urlText.value || '').trim() || 'https://teknotama.com/teknotools/';
  }

  function renderQR() {
    if (!window.QRCode || !canvas) return;
    var payload = getPayload();
    window.QRCode.toCanvas(
      canvas,
      payload,
      {
        width: 240,
        margin: 2,
        errorCorrectionLevel: eccSelect.value || 'M',
        color: {
          dark: fgColor.value || '#090d16',
          light: bgColor.value || '#ffffff'
        }
      },
      function (err) {
        if (err) {
          window.TktUI.toast(isId ? 'Teks terlalu panjang untuk QR.' : 'Text too long for QR.', true);
        }
      }
    );
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      activeMode = tab.getAttribute('data-qr-tab') || 'wa';
      tabs.forEach(function (t) {
        var sel = t === tab;
        t.setAttribute('aria-selected', sel ? 'true' : 'false');
        t.classList.toggle('bg-white', sel);
        t.classList.toggle('dark:bg-tech-card', sel);
        t.classList.toggle('text-brand-600', sel);
        t.classList.toggle('dark:text-brand-400', sel);
        t.classList.toggle('shadow-sm', sel);
        t.classList.toggle('text-slate-600', !sel);
        t.classList.toggle('dark:text-slate-300', !sel);
      });
      Object.keys(panels).forEach(function (k) {
        if (panels[k]) panels[k].classList.toggle('hidden', k !== activeMode);
      });
      renderQR();
    });
  });

  [waCc, waPhone, waMsg, urlText, wifiSsid, wifiEnc, wifiPass, fgColor, bgColor, eccSelect].forEach(function (el) {
    if (!el) return;
    el.addEventListener('input', renderQR);
    el.addEventListener('change', renderQR);
  });

  if (waCopyBtn) {
    waCopyBtn.addEventListener('click', function () {
      var link = buildWhatsAppLink();
      window.TktUI.copyText(link);
      if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { kind: 'whatsapp_link' });
    });
  }

  dlPngBtn.addEventListener('click', function () {
    if (!window.QRCode) return;
    var payload = getPayload();
    var px = parseInt(sizeSelect.value, 10) || 512;
    window.QRCode.toDataURL(
      payload,
      {
        width: px,
        margin: 2,
        errorCorrectionLevel: eccSelect.value || 'M',
        color: { dark: fgColor.value, light: bgColor.value }
      },
      function (err, url) {
        if (err || !url) return;
        var a = document.createElement('a');
        a.href = url;
        a.download = 'teknotools-qr-' + activeMode + '.png';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        if (window.TktAnalytics) {
          window.TktAnalytics.track('tool_calculate', { mode: activeMode });
          window.TktAnalytics.track('tool_export', { format: 'png', size: px });
        }
      }
    );
  });

  dlSvgBtn.addEventListener('click', function () {
    if (!window.QRCode) return;
    var payload = getPayload();
    window.QRCode.toString(
      payload,
      {
        type: 'svg',
        margin: 2,
        errorCorrectionLevel: eccSelect.value || 'M',
        color: { dark: fgColor.value, light: bgColor.value }
      },
      function (err, svgText) {
        if (err || !svgText) return;
        var blob = new Blob([svgText], { type: 'image/svg+xml;charset=utf-8' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'teknotools-qr-' + activeMode + '.svg';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
        if (window.TktAnalytics) {
          window.TktAnalytics.track('tool_export', { format: 'svg' });
        }
      }
    );
  });

  document.addEventListener('DOMContentLoaded', renderQR);
  if (document.readyState !== 'loading') renderQR();
})();
