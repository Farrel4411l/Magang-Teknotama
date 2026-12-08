/**
 * Tool #2 Logic: PDF Merge & Split (100% Client-Side via self-hosted pdf-lib)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-pdf-tool');
  if (!root) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var tabs = document.querySelectorAll('[data-pdf-tab]');
  var mergePanel = document.getElementById('pdf-panel-merge');
  var splitPanel = document.getElementById('pdf-panel-split');

  // Tabs
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var target = tab.getAttribute('data-pdf-tab');
      tabs.forEach(function (t) {
        var active = t === tab;
        t.setAttribute('aria-selected', active ? 'true' : 'false');
        t.classList.toggle('bg-white', active);
        t.classList.toggle('dark:bg-tech-card', active);
        t.classList.toggle('text-brand-600', active);
        t.classList.toggle('dark:text-brand-400', active);
        t.classList.toggle('shadow-sm', active);
        t.classList.toggle('text-slate-600', !active);
        t.classList.toggle('dark:text-slate-300', !active);
      });
      mergePanel.classList.toggle('hidden', target !== 'merge');
      splitPanel.classList.toggle('hidden', target !== 'split');
    });
  });

  function triggerPdfDownload(bytes, filename) {
    var blob = new Blob([bytes], { type: 'application/pdf' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
  }

  // MERGE STATE
  var mergeInput = document.getElementById('pdf-merge-input');
  var mergeDrop = document.getElementById('pdf-merge-dropzone');
  var mergeListEl = document.getElementById('pdf-merge-list');
  var mergeActions = document.getElementById('pdf-merge-actions');
  var mergeStats = document.getElementById('pdf-merge-stats');
  var mergeRunBtn = document.getElementById('pdf-merge-run');
  var mergeClearBtn = document.getElementById('pdf-merge-clear');
  var mergeQueue = [];

  function renderMergeQueue() {
    mergeListEl.textContent = '';
    if (mergeQueue.length === 0) {
      mergeActions.classList.add('hidden');
      return;
    }
    mergeActions.classList.remove('hidden');

    var totalPages = 0;
    var totalBytes = 0;

    mergeQueue.forEach(function (item, idx) {
      totalPages += item.pageCount;
      totalBytes += item.bytes.byteLength;

      var li = document.createElement('li');
      li.className = 'rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-dark px-3.5 py-2.5 flex items-center justify-between gap-3';

      var left = document.createElement('div');
      left.className = 'min-w-0';
      var title = document.createElement('p');
      title.className = 'text-xs sm:text-sm font-bold text-slate-900 dark:text-white truncate';
      title.textContent = (idx + 1) + '. ' + item.name;
      var meta = document.createElement('p');
      meta.className = 'text-[11px] text-slate-500 dark:text-slate-400';
      meta.textContent = item.pageCount + (isId ? ' halaman' : ' pages') + ' • ' + window.TktUI.formatBytes(item.bytes.byteLength);
      left.appendChild(title);
      left.appendChild(meta);

      var btns = document.createElement('div');
      btns.className = 'flex items-center gap-1 flex-shrink-0';

      var upBtn = document.createElement('button');
      upBtn.type = 'button';
      upBtn.className = 'px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-bold disabled:opacity-40';
      upBtn.textContent = '↑';
      upBtn.disabled = idx === 0;
      upBtn.addEventListener('click', function () {
        var tmp = mergeQueue[idx - 1];
        mergeQueue[idx - 1] = mergeQueue[idx];
        mergeQueue[idx] = tmp;
        renderMergeQueue();
      });

      var downBtn = document.createElement('button');
      downBtn.type = 'button';
      downBtn.className = 'px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-bold disabled:opacity-40';
      downBtn.textContent = '↓';
      downBtn.disabled = idx === mergeQueue.length - 1;
      downBtn.addEventListener('click', function () {
        var tmp = mergeQueue[idx + 1];
        mergeQueue[idx + 1] = mergeQueue[idx];
        mergeQueue[idx] = tmp;
        renderMergeQueue();
      });

      var rmBtn = document.createElement('button');
      rmBtn.type = 'button';
      rmBtn.className = 'px-2.5 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-bold';
      rmBtn.textContent = '×';
      rmBtn.addEventListener('click', function () {
        mergeQueue.splice(idx, 1);
        renderMergeQueue();
      });

      btns.appendChild(upBtn);
      btns.appendChild(downBtn);
      btns.appendChild(rmBtn);
      li.appendChild(left);
      li.appendChild(btns);
      mergeListEl.appendChild(li);
    });

    mergeStats.textContent = mergeQueue.length + ' PDF • ' + totalPages + (isId ? ' total halaman' : ' total pages') + ' • ' + window.TktUI.formatBytes(totalBytes);
    if (totalBytes > 50 * 1024 * 1024) {
      window.TktUI.toast(isId ? 'Total ukuran > 50 MB, proses mungkin memakan lebih banyak RAM.' : 'Total size > 50 MB; processing may use more device memory.', false);
    }
  }

  function addMergeFiles(files) {
    if (!window.PDFLib) {
      window.TktUI.toast('PDF engine still loading, please retry.', true);
      return;
    }
    var arr = Array.prototype.slice.call(files || []);
    Promise.all(
      arr.map(function (file) {
        return file.arrayBuffer().then(function (buf) {
          return window.PDFLib.PDFDocument.load(buf).then(function (doc) {
            return { name: file.name, bytes: buf, pageCount: doc.getPageCount() };
          });
        }).catch(function () {
          window.TktUI.toast((isId ? 'Gagal membaca (mungkin terkunci password): ' : 'Unable to read (possibly password-protected): ') + file.name, true);
          return null;
        });
      })
    ).then(function (loaded) {
      loaded.filter(Boolean).forEach(function (item) { mergeQueue.push(item); });
      renderMergeQueue();
    });
  }

  mergeInput.addEventListener('change', function () {
    addMergeFiles(mergeInput.files);
    mergeInput.value = '';
  });
  if (mergeDrop) {
    mergeDrop.addEventListener('dragover', function (e) { e.preventDefault(); mergeDrop.classList.add('is-dragover'); });
    mergeDrop.addEventListener('dragleave', function () { mergeDrop.classList.remove('is-dragover'); });
    mergeDrop.addEventListener('drop', function (e) {
      e.preventDefault();
      mergeDrop.classList.remove('is-dragover');
      if (e.dataTransfer && e.dataTransfer.files) addMergeFiles(e.dataTransfer.files);
    });
  }

  mergeClearBtn.addEventListener('click', function () {
    mergeQueue = [];
    renderMergeQueue();
  });

  mergeRunBtn.addEventListener('click', function () {
    if (mergeQueue.length < 2) {
      window.TktUI.toast(isId ? 'Tambahkan minimal 2 file PDF untuk digabungkan.' : 'Add at least 2 PDF files to merge.', true);
      return;
    }
    mergeRunBtn.disabled = true;
    window.PDFLib.PDFDocument.create().then(function (outDoc) {
      return mergeQueue.reduce(function (chain, item) {
        return chain.then(function () {
          return window.PDFLib.PDFDocument.load(item.bytes).then(function (srcDoc) {
            return outDoc.copyPages(srcDoc, srcDoc.getPageIndices()).then(function (copied) {
              copied.forEach(function (p) { outDoc.addPage(p); });
            });
          });
        });
      }, Promise.resolve()).then(function () {
        return outDoc.save();
      });
    }).then(function (pdfBytes) {
      triggerPdfDownload(pdfBytes, 'teknotools-merged.pdf');
      window.TktUI.toast(isId ? 'PDF berhasil digabungkan!' : 'PDF merged successfully!', false);
      if (window.TktAnalytics) {
        window.TktAnalytics.track('tool_calculate', { mode: 'merge', files: mergeQueue.length });
        window.TktAnalytics.track('tool_export', { mode: 'merge' });
      }
    }).catch(function () {
      window.TktUI.toast(isId ? 'Terjadi kesalahan saat menggabung PDF.' : 'Failed to merge PDFs.', true);
    }).finally(function () {
      mergeRunBtn.disabled = false;
    });
  });

  // SPLIT STATE
  var splitInput = document.getElementById('pdf-split-input');
  var splitDrop = document.getElementById('pdf-split-dropzone');
  var splitInfo = document.getElementById('pdf-split-fileinfo');
  var splitControls = document.getElementById('pdf-split-controls');
  var splitRanges = document.getElementById('pdf-split-ranges');
  var splitExtractBtn = document.getElementById('pdf-split-extract-btn');
  var splitEachBtn = document.getElementById('pdf-split-each-btn');
  var splitState = null;

  function loadSplitFile(file) {
    if (!file || !window.PDFLib) return;
    file.arrayBuffer().then(function (buf) {
      return window.PDFLib.PDFDocument.load(buf).then(function (doc) {
        var count = doc.getPageCount();
        splitState = { name: file.name.replace(/\.pdf$/i, ''), bytes: buf, pageCount: count };
        splitInfo.textContent = file.name + ' — ' + count + (isId ? ' halaman (' : ' pages (') + window.TktUI.formatBytes(buf.byteLength) + ')';
        splitRanges.value = count > 1 ? '1-' + Math.min(2, count) : '1';
        splitControls.classList.remove('hidden');
      });
    }).catch(function () {
      window.TktUI.toast(isId ? 'File PDF tidak valid atau terproteksi password.' : 'Invalid or password-protected PDF file.', true);
    });
  }

  function parseRanges(input, maxPages) {
    var indices = [];
    var seen = {};
    var parts = String(input || '').split(',');
    for (var i = 0; i < parts.length; i++) {
      var token = parts[i].trim();
      if (!token) continue;
      var m = token.match(/^(\d+)\s*-\s*(\d+)$/);
      if (m) {
        var start = parseInt(m[1], 10);
        var end = parseInt(m[2], 10);
        if (start < 1 || end > maxPages || start > end) return null;
        for (var p = start; p <= end; p++) {
          if (!seen[p - 1]) { seen[p - 1] = true; indices.push(p - 1); }
        }
      } else if (/^\d+$/.test(token)) {
        var single = parseInt(token, 10);
        if (single < 1 || single > maxPages) return null;
        if (!seen[single - 1]) { seen[single - 1] = true; indices.push(single - 1); }
      } else {
        return null;
      }
    }
    return indices.length > 0 ? indices : null;
  }

  splitInput.addEventListener('change', function () {
    if (splitInput.files && splitInput.files[0]) loadSplitFile(splitInput.files[0]);
  });
  if (splitDrop) {
    splitDrop.addEventListener('dragover', function (e) { e.preventDefault(); splitDrop.classList.add('is-dragover'); });
    splitDrop.addEventListener('dragleave', function () { splitDrop.classList.remove('is-dragover'); });
    splitDrop.addEventListener('drop', function (e) {
      e.preventDefault();
      splitDrop.classList.remove('is-dragover');
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) loadSplitFile(e.dataTransfer.files[0]);
    });
  }

  splitExtractBtn.addEventListener('click', function () {
    if (!splitState) return;
    var indices = parseRanges(splitRanges.value, splitState.pageCount);
    if (!indices) {
      window.TktUI.toast(isId ? 'Rentang halaman tidak valid (1–' + splitState.pageCount + ').' : 'Invalid page range (1–' + splitState.pageCount + ').', true);
      return;
    }
    Promise.all([
      window.PDFLib.PDFDocument.load(splitState.bytes),
      window.PDFLib.PDFDocument.create()
    ]).then(function (docs) {
      var src = docs[0];
      var out = docs[1];
      return out.copyPages(src, indices).then(function (pages) {
        pages.forEach(function (pg) { out.addPage(pg); });
        return out.save();
      });
    }).then(function (bytes) {
      triggerPdfDownload(bytes, splitState.name + '-extracted.pdf');
      if (window.TktAnalytics) {
        window.TktAnalytics.track('tool_calculate', { mode: 'split_extract', pages: indices.length });
        window.TktAnalytics.track('tool_export', { mode: 'split_extract' });
      }
    });
  });

  splitEachBtn.addEventListener('click', function () {
    if (!splitState) return;
    var indices = parseRanges(splitRanges.value, splitState.pageCount);
    if (!indices) {
      indices = [];
      for (var k = 0; k < Math.min(splitState.pageCount, 12); k++) indices.push(k);
    }
    if (indices.length > 12) {
      window.TktUI.toast(isId ? 'Unduh terpisah dibatasi 12 halaman per klik agar browser tidak memblokir popup.' : 'Separate downloads capped at 12 pages per click.', true);
      indices = indices.slice(0, 12);
    }
    window.PDFLib.PDFDocument.load(splitState.bytes).then(function (src) {
      indices.forEach(function (pageIdx, order) {
        window.PDFLib.PDFDocument.create().then(function (out) {
          return out.copyPages(src, [pageIdx]).then(function (p) {
            out.addPage(p[0]);
            return out.save();
          });
        }).then(function (bytes) {
          setTimeout(function () {
            triggerPdfDownload(bytes, splitState.name + '-page-' + (pageIdx + 1) + '.pdf');
          }, order * 160);
        });
      });
      if (window.TktAnalytics) {
        window.TktAnalytics.track('tool_export', { mode: 'split_each', pages: indices.length });
      }
    });
  });
})();
