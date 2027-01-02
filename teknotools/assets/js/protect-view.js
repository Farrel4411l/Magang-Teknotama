/**
 * TeknoTools — TeknoShield Protected Showcase Tile Reassembler (Vanilla ES6)
 * Reconstructs 6x6 physically scrambled server WebP tiles onto a protected <canvas>.
 */
(function () {
  'use strict';

  var initEl = document.getElementById('shd-view-init');
  var CFG = {};
  try { CFG = initEl ? JSON.parse(initEl.textContent || '{}') : {}; } catch (e) { CFG = {}; }

  var stage = document.getElementById('shd-stage');
  var loadingEl = document.getElementById('shd-loading');
  var canvas = document.getElementById('shd-canvas');
  if (!canvas || !CFG.slug || !CFG.ticket) return;

  function blockEvent(ev) {
    ev.preventDefault();
    return false;
  }
  if (stage) {
    stage.addEventListener('contextmenu', blockEvent);
    stage.addEventListener('dragstart', blockEvent);
  }

  var url = (CFG.api_url || '/teknotools/api/ai-shield.php')
    + '?action=showcase_key&slug=' + encodeURIComponent(CFG.slug)
    + '&ticket=' + encodeURIComponent(CFG.ticket);

  fetch(url, { credentials: 'same-origin' })
    .then(function (r) { return r.json(); })
    .then(function (res) {
      if (!res || !res.ok || !res.scrambled_webp_url || !Array.isArray(res.perm)) {
        if (loadingEl) loadingEl.textContent = (res && res.error) || 'Gagal memuat kunci pameran.';
        return;
      }

      var img = new Image();
      img.onload = function () {
        var cols = Number(res.grid_cols) || 6;
        var rows = Number(res.grid_rows) || 6;
        var w = img.naturalWidth || Number(res.img_width) || canvas.width;
        var h = img.naturalHeight || Number(res.img_height) || canvas.height;
        canvas.width = w;
        canvas.height = h;

        var tileW = Math.floor(w / cols);
        var tileH = Math.floor(h / rows);
        var ctx = canvas.getContext('2d');
        if (!ctx) return;

        // perm[scrambledIdx] = originalTileIdx
        for (var sIdx = 0; sIdx < res.perm.length; sIdx++) {
          var origIdx = Number(res.perm[sIdx]);
          var sx = (sIdx % cols) * tileW;
          var sy = Math.floor(sIdx / cols) * tileH;
          var dx = (origIdx % cols) * tileW;
          var dy = Math.floor(origIdx / cols) * tileH;
          ctx.drawImage(img, sx, sy, tileW, tileH, dx, dy, tileW, tileH);
        }

        // Subtle corner provenance badge on rendered canvas
        if (res.creator_name) {
          var label = '© ' + String(res.creator_name).slice(0, 40) + ' • AI Training Prohibited';
          ctx.font = '600 ' + Math.max(11, Math.round(w * 0.015)) + 'px system-ui, sans-serif';
          var tw = ctx.measureText(label).width;
          var pad = 8;
          var bh = Math.max(22, Math.round(w * 0.028));
          ctx.fillStyle = 'rgba(9, 13, 22, 0.62)';
          ctx.fillRect(w - tw - pad * 3, h - bh - 10, tw + pad * 2, bh);
          ctx.fillStyle = 'rgba(248, 250, 252, 0.90)';
          ctx.textBaseline = 'middle';
          ctx.fillText(label, w - tw - pad * 2, h - bh / 2 - 10);
        }

        if (loadingEl) loadingEl.style.display = 'none';
        canvas.style.display = 'block';
      };
      img.onerror = function () {
        if (loadingEl) loadingEl.textContent = 'Gagal memuat keping gambar terproteksi.';
      };
      img.src = res.scrambled_webp_url;
    })
    .catch(function () {
      if (loadingEl) loadingEl.textContent = 'Koneksi terputus saat memuat pameran.';
    });
})();
