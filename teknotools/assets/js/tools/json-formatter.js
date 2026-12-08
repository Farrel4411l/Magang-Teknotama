/**
 * Tool #4 Logic: JSON Formatter & Validator (100% Client-Side Vanilla JS)
 */
(function () {
  'use strict';

  var inputEl = document.getElementById('json-input');
  var outputEl = document.getElementById('json-output');
  var statusEl = document.getElementById('json-status');
  var metaEl = document.getElementById('json-input-meta');
  var indentEl = document.getElementById('json-indent');
  var formatBtn = document.getElementById('json-format-btn');
  var minifyBtn = document.getElementById('json-minify-btn');
  var sortBtn = document.getElementById('json-sort-btn');
  var fileInput = document.getElementById('json-file-input');
  var sampleBtn = document.getElementById('json-sample-btn');
  var clearBtn = document.getElementById('json-clear-btn');
  var copyBtn = document.getElementById('json-copy-btn');
  var dlBtn = document.getElementById('json-dl-btn');
  if (!inputEl || !outputEl) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';

  function getIndent() {
    if (indentEl.value === 'tab') return '\t';
    return parseInt(indentEl.value, 10) || 2;
  }

  function sortDeep(val) {
    if (Array.isArray(val)) return val.map(sortDeep);
    if (val && typeof val === 'object') {
      var sorted = {};
      Object.keys(val).sort().forEach(function (k) {
        sorted[k] = sortDeep(val[k]);
      });
      return sorted;
    }
    return val;
  }

  function showStatus(ok, message) {
    statusEl.classList.remove(
      'hidden',
      'bg-emerald-50', 'border-emerald-200', 'text-emerald-800',
      'dark:bg-emerald-950/50', 'dark:border-emerald-800', 'dark:text-emerald-300',
      'bg-red-50', 'border-red-200', 'text-red-800',
      'dark:bg-red-950/50', 'dark:border-red-800', 'dark:text-red-300'
    );
    if (ok) {
      statusEl.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'dark:bg-emerald-950/50', 'dark:border-emerald-800', 'dark:text-emerald-300');
    } else {
      statusEl.classList.add('bg-red-50', 'border-red-200', 'text-red-800', 'dark:bg-red-950/50', 'dark:border-red-800', 'dark:text-red-300');
    }
    statusEl.textContent = message;
  }

  function computeLineCol(raw, errMsg) {
    var posMatch = String(errMsg).match(/position\s+(\d+)/i);
    if (!posMatch) return '';
    var pos = parseInt(posMatch[1], 10);
    var slice = raw.slice(0, pos);
    var lines = slice.split('\n');
    return ' (Line ' + lines.length + ', Col ' + (lines[lines.length - 1].length + 1) + ')';
  }

  function runTransform(mode) {
    var raw = inputEl.value.trim();
    if (!raw) {
      outputEl.value = '';
      statusEl.classList.add('hidden');
      return;
    }
    try {
      var parsed = JSON.parse(raw);
      if (mode === 'sort') parsed = sortDeep(parsed);
      var out = mode === 'minify' ? JSON.stringify(parsed) : JSON.stringify(parsed, null, getIndent());
      outputEl.value = out;
      showStatus(true, (isId ? 'JSON Valid — ' : 'Valid JSON — ') + window.TktUI.formatBytes(out.length));
      if (window.TktAnalytics) window.TktAnalytics.track('tool_calculate', { mode: mode });
    } catch (e) {
      var detail = computeLineCol(raw, e.message);
      showStatus(false, (isId ? 'Error Sintaks JSON: ' : 'JSON Syntax Error: ') + e.message + detail);
    }
  }

  function updateMeta() {
    var len = inputEl.value.length;
    var lines = inputEl.value ? inputEl.value.split('\n').length : 0;
    metaEl.textContent = lines + 'L • ' + len + ' chars';
  }

  formatBtn.addEventListener('click', function () { runTransform('format'); });
  minifyBtn.addEventListener('click', function () { runTransform('minify'); });
  sortBtn.addEventListener('click', function () { runTransform('sort'); });
  indentEl.addEventListener('change', function () {
    if (outputEl.value) runTransform('format');
  });
  inputEl.addEventListener('input', updateMeta);

  fileInput.addEventListener('change', function () {
    var file = fileInput.files && fileInput.files[0];
    if (!file) return;
    file.text().then(function (txt) {
      inputEl.value = txt;
      updateMeta();
      runTransform('format');
    });
  });

  sampleBtn.addEventListener('click', function () {
    inputEl.value = JSON.stringify({
      service: 'TeknoTools',
      privacy: '100% browser local',
      features: ['compress-image', 'merge-split-pdf', 'json-formatter'],
      meta: { version: '1.0.0', free: true }
    });
    updateMeta();
    runTransform('format');
  });

  clearBtn.addEventListener('click', function () {
    inputEl.value = '';
    outputEl.value = '';
    statusEl.classList.add('hidden');
    updateMeta();
  });

  copyBtn.addEventListener('click', function () {
    if (!outputEl.value) return;
    window.TktUI.copyText(outputEl.value);
    if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { format: 'clipboard' });
  });

  dlBtn.addEventListener('click', function () {
    if (!outputEl.value) return;
    var blob = new Blob([outputEl.value], { type: 'application/json;charset=utf-8' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = 'formatted.json';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { format: 'json' });
  });

  updateMeta();
})();
