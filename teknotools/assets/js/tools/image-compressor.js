/**
 * Tool #1 Logic: Image Compressor & Converter (100% Client-Side Canvas API)
 */
(function () {
  'use strict';

  var fileInput = document.getElementById('img-file-input');
  var dropzone = document.getElementById('img-dropzone');
  var formatSelect = document.getElementById('img-format');
  var qualityInput = document.getElementById('img-quality');
  var qualityVal = document.getElementById('img-quality-val');
  var maxWidthSelect = document.getElementById('img-max-width');
  var actionsBar = document.getElementById('img-actions');
  var summaryEl = document.getElementById('img-summary');
  var resultsEl = document.getElementById('img-results');
  var recompressBtn = document.getElementById('img-recompress-btn');
  var downloadAllBtn = document.getElementById('img-download-all-btn');
  var clearBtn = document.getElementById('img-clear-btn');
  if (!fileInput || !resultsEl) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var sourceFiles = [];
  var processedItems = [];

  function revokeUrls() {
    processedItems.forEach(function (it) {
      if (it.url) URL.revokeObjectURL(it.url);
    });
    processedItems = [];
  }

  function extForMime(mime) {
    if (mime === 'image/webp') return 'webp';
    if (mime === 'image/png') return 'png';
    return 'jpg';
  }

  function compressSingle(file, mime, quality, maxWidth) {
    return new Promise(function (resolve, reject) {
      var img = new Image();
      var srcUrl = URL.createObjectURL(file);
      img.onload = function () {
        URL.revokeObjectURL(srcUrl);
        var w = img.naturalWidth || img.width;
        var h = img.naturalHeight || img.height;
        if (maxWidth > 0 && w > maxWidth) {
          h = Math.round((h * maxWidth) / w);
          w = maxWidth;
        }
        var canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        var ctx = canvas.getContext('2d');
        if (mime === 'image/jpeg') {
          ctx.fillStyle = '#ffffff';
          ctx.fillRect(0, 0, w, h);
        }
        ctx.drawImage(img, 0, 0, w, h);
        canvas.toBlob(
          function (blob) {
            if (!blob) {
              reject(new Error('Canvas encode failed'));
              return;
            }
            var baseName = file.name.replace(/\.[^.]+$/, '');
            var outName = baseName + '-compressed.' + extForMime(mime);
            resolve({
              origName: file.name,
              outName: outName,
              origSize: file.size,
              newSize: blob.size,
              width: w,
              height: h,
              blob: blob,
              url: URL.createObjectURL(blob)
            });
          },
          mime,
          quality
        );
      };
      img.onerror = function () {
        URL.revokeObjectURL(srcUrl);
        reject(new Error('Failed to decode image'));
      };
      img.src = srcUrl;
    });
  }

  function renderResults() {
    resultsEl.textContent = '';
    if (processedItems.length === 0) {
      actionsBar.classList.add('hidden');
      return;
    }
    actionsBar.classList.remove('hidden');

    var totalOrig = 0;
    var totalNew = 0;

    processedItems.forEach(function (item) {
      totalOrig += item.origSize;
      totalNew += item.newSize;

      var diff = item.origSize > 0 ? Math.round(((item.origSize - item.newSize) / item.origSize) * 100) : 0;
      var card = document.createElement('div');
      card.className = 'rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark p-4 flex items-center gap-4';

      var thumb = document.createElement('img');
      thumb.src = item.url;
      thumb.alt = item.outName;
      thumb.className = 'w-16 h-16 rounded-xl object-cover border border-slate-200 dark:border-slate-700 flex-shrink-0 bg-slate-100';

      var info = document.createElement('div');
      info.className = 'flex-1 min-w-0 space-y-1';

      var title = document.createElement('p');
      title.className = 'text-xs sm:text-sm font-bold text-slate-900 dark:text-white truncate';
      title.textContent = item.outName;

      var meta = document.createElement('p');
      meta.className = 'text-xs text-slate-500 dark:text-slate-400';
      meta.textContent = window.TktUI.formatBytes(item.origSize) + ' -> ' + window.TktUI.formatBytes(item.newSize) + ' (' + item.width + 'x' + item.height + ')';

      var badge = document.createElement('span');
      badge.className = 'inline-block text-[11px] font-extrabold px-2 py-0.5 rounded-full ' +
        (diff >= 0 ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' : 'bg-amber-50 text-amber-700');
      badge.textContent = diff >= 0
        ? (isId ? 'Hemat ' + diff + '%' : 'Saved ' + diff + '%')
        : (isId ? '+' + Math.abs(diff) + '% lebih besar' : '+' + Math.abs(diff) + '% larger');

      info.appendChild(title);
      info.appendChild(meta);
      info.appendChild(badge);

      var dl = document.createElement('a');
      dl.href = item.url;
      dl.download = item.outName;
      dl.className = 'tkt-btn-secondary text-xs px-3 flex-shrink-0';
      dl.textContent = isId ? 'Unduh' : 'Save';
      dl.addEventListener('click', function () {
        if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { format: formatSelect.value });
      });

      card.appendChild(thumb);
      card.appendChild(info);
      card.appendChild(dl);
      resultsEl.appendChild(card);
    });

    var totalSaved = totalOrig > 0 ? Math.round(((totalOrig - totalNew) / totalOrig) * 100) : 0;
    summaryEl.textContent = (isId ? 'Total: ' : 'Total: ') +
      window.TktUI.formatBytes(totalOrig) + ' -> ' + window.TktUI.formatBytes(totalNew) +
      ' (' + (totalSaved >= 0 ? '-' + totalSaved + '%' : '+' + Math.abs(totalSaved) + '%') + ')';
  }

  function processBatch() {
    if (sourceFiles.length === 0) return;
    revokeUrls();
    var mime = formatSelect.value;
    var quality = Math.max(0.1, Math.min(1, Number(qualityInput.value) / 100));
    var maxWidth = Number(maxWidthSelect.value) || 0;

    Promise.all(
      sourceFiles.map(function (f) {
        return compressSingle(f, mime, quality, maxWidth).catch(function () { return null; });
      })
    ).then(function (items) {
      processedItems = items.filter(Boolean);
      renderResults();
      if (window.TktAnalytics) {
        window.TktAnalytics.track('tool_calculate', { count: processedItems.length, output_mime: mime });
      }
    });
  }

  function handleFiles(fileList) {
    var arr = Array.prototype.slice.call(fileList || []).filter(function (f) {
      return /^image\/(jpeg|png|webp)$/i.test(f.type);
    });
    if (arr.length === 0) {
      window.TktUI.toast(isId ? 'Pilih file gambar JPG, PNG, atau WebP.' : 'Please select JPG, PNG, or WebP images.', true);
      return;
    }
    if (arr.length > 10) {
      arr = arr.slice(0, 10);
      window.TktUI.toast(isId ? 'Maksimal 10 gambar diproses per batch.' : 'Maximum 10 images per batch.', true);
    }
    var tooBig = arr.some(function (f) { return f.size > 25 * 1024 * 1024; });
    if (tooBig) {
      window.TktUI.toast(isId ? 'Peringatan: File > 25 MB mungkin terasa berat di HP.' : 'Heads up: Files > 25 MB may use extra mobile memory.', false);
    }
    sourceFiles = arr;
    processBatch();
  }

  qualityInput.addEventListener('input', function () {
    qualityVal.textContent = qualityInput.value + '%';
  });
  qualityInput.addEventListener('change', processBatch);
  formatSelect.addEventListener('change', processBatch);
  maxWidthSelect.addEventListener('change', processBatch);
  recompressBtn.addEventListener('click', processBatch);

  fileInput.addEventListener('change', function () {
    handleFiles(fileInput.files);
  });

  if (dropzone) {
    dropzone.addEventListener('dragover', function (ev) {
      ev.preventDefault();
      dropzone.classList.add('is-dragover');
    });
    dropzone.addEventListener('dragleave', function () {
      dropzone.classList.remove('is-dragover');
    });
    dropzone.addEventListener('drop', function (ev) {
      ev.preventDefault();
      dropzone.classList.remove('is-dragover');
      if (ev.dataTransfer && ev.dataTransfer.files) {
        handleFiles(ev.dataTransfer.files);
      }
    });
  }

  downloadAllBtn.addEventListener('click', function () {
    processedItems.forEach(function (item, idx) {
      setTimeout(function () {
        var a = document.createElement('a');
        a.href = item.url;
        a.download = item.outName;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
      }, idx * 140);
    });
    if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { batch: processedItems.length });
  });

  clearBtn.addEventListener('click', function () {
    sourceFiles = [];
    fileInput.value = '';
    revokeUrls();
    renderResults();
  });
})();
