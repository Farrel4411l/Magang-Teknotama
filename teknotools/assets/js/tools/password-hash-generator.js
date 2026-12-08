/**
 * Tool #5 Logic: CSPRNG Password & Hash Generator (Web Crypto API + Pure JS MD5)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-pw-tool');
  if (!root) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var tabs = document.querySelectorAll('[data-pw-tab]');
  var pwPanel = document.getElementById('pw-panel-password');
  var hashPanel = document.getElementById('pw-panel-hash');

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var target = tab.getAttribute('data-pw-tab');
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
      pwPanel.classList.toggle('hidden', target !== 'password');
      hashPanel.classList.toggle('hidden', target !== 'hash');
    });
  });

  // PASSWORD GENERATOR (crypto.getRandomValues + rejection sampling)
  var lenInput = document.getElementById('pw-length');
  var lenVal = document.getElementById('pw-length-val');
  var countSelect = document.getElementById('pw-count');
  var cbUpper = document.getElementById('pw-upper');
  var cbLower = document.getElementById('pw-lower');
  var cbDigits = document.getElementById('pw-digits');
  var cbSymbols = document.getElementById('pw-symbols');
  var cbNoAmbig = document.getElementById('pw-no-ambiguous');
  var entropyEl = document.getElementById('pw-entropy-badge');
  var genBtn = document.getElementById('pw-generate-btn');
  var copyAllBtn = document.getElementById('pw-copy-all-btn');
  var listEl = document.getElementById('pw-results-list');
  var generatedList = [];

  function secureRandomInt(maxExclusive) {
    var arr = new Uint32Array(1);
    var limit = Math.floor(0xffffffff / maxExclusive) * maxExclusive;
    while (true) {
      window.crypto.getRandomValues(arr);
      if (arr[0] < limit) {
        return arr[0] % maxExclusive;
      }
    }
  }

  function buildCharset() {
    var upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    var lower = 'abcdefghijklmnopqrstuvwxyz';
    var digits = '0123456789';
    var symbols = '!@#$%^&*()-_=+[]{}:;,.?';
    var ambig = /[0Ol1I]/g;

    var groups = [];
    if (cbUpper.checked) groups.push(cbNoAmbig.checked ? upper.replace(ambig, '') : upper);
    if (cbLower.checked) groups.push(cbNoAmbig.checked ? lower.replace(ambig, '') : lower);
    if (cbDigits.checked) groups.push(cbNoAmbig.checked ? digits.replace(ambig, '') : digits);
    if (cbSymbols.checked) groups.push(symbols);
    return groups.filter(function (g) { return g.length > 0; });
  }

  function generateOne(length, groups) {
    var pool = groups.join('');
    var chars = [];
    // Pastikan minimal 1 karakter dari setiap grup aktif
    groups.forEach(function (g) {
      chars.push(g.charAt(secureRandomInt(g.length)));
    });
    while (chars.length < length) {
      chars.push(pool.charAt(secureRandomInt(pool.length)));
    }
    // Fisher-Yates shuffle dengan crypto.getRandomValues
    for (var i = chars.length - 1; i > 0; i--) {
      var j = secureRandomInt(i + 1);
      var tmp = chars[i];
      chars[i] = chars[j];
      chars[j] = tmp;
    }
    return chars.join('').slice(0, length);
  }

  function generatePasswords(trackEvent) {
    var groups = buildCharset();
    if (groups.length === 0) {
      cbLower.checked = true;
      groups = buildCharset();
    }
    var length = Math.max(8, Math.min(64, parseInt(lenInput.value, 10) || 16));
    var count = Math.max(1, Math.min(10, parseInt(countSelect.value, 10) || 3));
    var poolSize = groups.join('').length;
    var entropyBits = Math.round(length * (Math.log(poolSize) / Math.LN2));
    var strengthLabel = entropyBits >= 80 ? (isId ? 'Sangat Kuat' : 'Very Strong') : (entropyBits >= 60 ? (isId ? 'Kuat' : 'Strong') : (isId ? 'Sedang' : 'Moderate'));
    entropyEl.textContent = (isId ? 'Entropi: ~' : 'Entropy: ~') + entropyBits + ' bits (' + strengthLabel + ')';

    generatedList = [];
    listEl.textContent = '';
    for (var i = 0; i < count; i++) {
      var pw = generateOne(length, groups);
      generatedList.push(pw);

      var li = document.createElement('li');
      li.className = 'rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-dark px-3.5 py-2.5 flex items-center justify-between gap-3';

      var code = document.createElement('code');
      code.className = 'text-xs sm:text-sm font-mono font-bold text-slate-900 dark:text-emerald-300 break-all';
      code.textContent = pw;

      var copyBtn = document.createElement('button');
      copyBtn.type = 'button';
      copyBtn.className = 'tkt-btn-secondary text-xs min-h-[36px] py-1 px-3 flex-shrink-0';
      copyBtn.textContent = isId ? 'Salin' : 'Copy';
      (function (passwordCopy) {
        copyBtn.addEventListener('click', function () {
          window.TktUI.copyText(passwordCopy);
          if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { kind: 'password_single' });
        });
      })(pw);

      li.appendChild(code);
      li.appendChild(copyBtn);
      listEl.appendChild(li);
    }

    if (trackEvent && window.TktAnalytics) {
      window.TktAnalytics.track('tool_calculate', { mode: 'password', length: length, entropy: entropyBits });
    }
  }

  lenInput.addEventListener('input', function () {
    lenVal.textContent = lenInput.value;
    generatePasswords(false);
  });
  [countSelect, cbUpper, cbLower, cbDigits, cbSymbols, cbNoAmbig].forEach(function (el) {
    el.addEventListener('change', function () { generatePasswords(false); });
  });
  genBtn.addEventListener('click', function () { generatePasswords(true); });
  copyAllBtn.addEventListener('click', function () {
    if (generatedList.length > 0) {
      window.TktUI.copyText(generatedList.join('\n'));
      if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { kind: 'password_all' });
    }
  });

  // HASH GENERATOR (Web Crypto SHA-256/384/512 + Pure JS MD5 on Uint8Array)
  var hashTextInput = document.getElementById('hash-text-input');
  var hashFileInput = document.getElementById('hash-file-input');
  var hashSourceMeta = document.getElementById('hash-source-meta');
  var hashCompareInput = document.getElementById('hash-compare-input');
  var hashCompareRes = document.getElementById('hash-compare-result');
  var outMd5 = document.getElementById('hash-out-md5');
  var out256 = document.getElementById('hash-out-sha256');
  var out384 = document.getElementById('hash-out-sha384');
  var out512 = document.getElementById('hash-out-sha512');

  function toHex(buffer) {
    var bytes = new Uint8Array(buffer);
    var hex = '';
    for (var i = 0; i < bytes.length; i++) {
      hex += ('0' + bytes[i].toString(16)).slice(-2);
    }
    return hex;
  }

  // Standard RFC 1321 MD5 untuk Uint8Array (tanpa library eksternal)
  function md5Bytes(inputBytes) {
    function rl(x, c) { return (x << c) | (x >>> (32 - c)); }
    function cmn(q, a, b, x, s, t) {
      a = (((a + q) | 0) + ((x + t) | 0)) | 0;
      return (rl(a, s) + b) | 0;
    }
    function ff(a, b, c, d, x, s, t) { return cmn((b & c) | ((~b) & d), a, b, x, s, t); }
    function gg(a, b, c, d, x, s, t) { return cmn((b & d) | (c & (~d)), a, b, x, s, t); }
    function hh(a, b, c, d, x, s, t) { return cmn(b ^ c ^ d, a, b, x, s, t); }
    function ii(a, b, c, d, x, s, t) { return cmn(c ^ (b | (~d)), a, b, x, s, t); }

    var len = inputBytes.length;
    var paddedLen = (((len + 8) >> 6) + 1) * 64;
    var msg = new Uint8Array(paddedLen);
    msg.set(inputBytes);
    msg[len] = 0x80;
    var bitLen = len * 8;
    var dv = new DataView(msg.buffer);
    dv.setUint32(paddedLen - 8, bitLen >>> 0, true);
    dv.setUint32(paddedLen - 4, Math.floor(bitLen / 0x100000000) >>> 0, true);

    var a = 0x67452301, b = 0xefcdab89, c = 0x98badcfe, d = 0x10325476;
    var S = [
      [7,12,17,22],[5,9,14,20],[4,11,16,23],[6,10,15,21]
    ];
    var K = [
      0xd76aa478,0xe8c7b756,0x242070db,0xc1bdceee,0xf57c0faf,0x4787c62a,0xa8304613,0xfd469501,
      0x698098d8,0x8b44f7af,0xffff5bb1,0x895cd7be,0x6b901122,0xfd987193,0xa679438e,0x49b40821,
      0xf61e2562,0xc040b340,0x265e5a51,0xe9b6c7aa,0xd62f105d,0x02441453,0xd8a1e681,0xe7d3fbc8,
      0x21e1cde6,0xc33707d6,0xf4d50d87,0x455a14ed,0xa9e3e905,0xfcefa3f8,0x676f02d9,0x8d2a4c8a,
      0xfffa3942,0x8771f681,0x6d9d6122,0xfde5380c,0xa4beea44,0x4bdecfa9,0xf6bb4b60,0xbebfbc70,
      0x289b7ec6,0xeaa127fa,0xd4ef3085,0x04881d05,0xd9d4d039,0xe6db99e5,0x1fa27cf8,0xc4ac5665,
      0xf4292244,0x432aff97,0xab9423a7,0xfc93a039,0x655b59c3,0x8f0ccc92,0xffeff47d,0x85845dd1,
      0x6fa87e4f,0xfe2ce6e0,0xa3014314,0x4e0811a1,0xf7537e82,0xbd3af235,0x2ad7d2bb,0xeb86d391
    ];

    for (var offset = 0; offset < paddedLen; offset += 64) {
      var x = [];
      for (var m = 0; m < 16; m++) x[m] = dv.getUint32(offset + m * 4, true);
      var aa = a, bb = b, cc = c, dd = d;
      for (var i = 0; i < 64; i++) {
        var g, r, temp;
        if (i < 16) {
          g = i;
          r = S[0][i % 4];
          temp = ff(a, b, c, d, x[g], r, K[i]);
        } else if (i < 32) {
          g = (5 * i + 1) % 16;
          r = S[1][i % 4];
          temp = gg(a, b, c, d, x[g], r, K[i]);
        } else if (i < 48) {
          g = (3 * i + 5) % 16;
          r = S[2][i % 4];
          temp = hh(a, b, c, d, x[g], r, K[i]);
        } else {
          g = (7 * i) % 16;
          r = S[3][i % 4];
          temp = ii(a, b, c, d, x[g], r, K[i]);
        }
        a = d;
        d = c;
        c = b;
        b = temp;
      }
      a = (a + aa) | 0;
      b = (b + bb) | 0;
      c = (c + cc) | 0;
      d = (d + dd) | 0;
    }

    var out = new Uint8Array(16);
    var odv = new DataView(out.buffer);
    odv.setUint32(0, a >>> 0, true);
    odv.setUint32(4, b >>> 0, true);
    odv.setUint32(8, c >>> 0, true);
    odv.setUint32(12, d >>> 0, true);
    return toHex(out);
  }

  function updateComparison() {
    var expected = String(hashCompareInput.value || '').trim().toLowerCase();
    if (!expected) {
      hashCompareRes.classList.add('hidden');
      return;
    }
    var candidates = [
      { name: 'MD5', val: outMd5.textContent },
      { name: 'SHA-256', val: out256.textContent },
      { name: 'SHA-384', val: out384.textContent },
      { name: 'SHA-512', val: out512.textContent }
    ];
    var matched = candidates.find(function (c) { return c.val && c.val.toLowerCase() === expected; });
    hashCompareRes.classList.remove(
      'hidden',
      'bg-emerald-50', 'border-emerald-200', 'text-emerald-800',
      'bg-red-50', 'border-red-200', 'text-red-800'
    );
    if (matched) {
      hashCompareRes.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
      hashCompareRes.textContent = (isId ? 'Cocok! Hash sesuai dengan ' : 'Match! Checksum equals ') + matched.name;
    } else {
      hashCompareRes.classList.add('bg-red-50', 'border-red-200', 'text-red-800');
      hashCompareRes.textContent = isId ? 'Tidak cocok dengan MD5/SHA-256/384/512 saat ini.' : 'Does not match MD5/SHA-256/384/512 output.';
    }
  }

  function computeHashesFromBuffer(buf, label) {
    hashSourceMeta.textContent = label;
    outMd5.textContent = md5Bytes(new Uint8Array(buf));
    if (window.crypto && window.crypto.subtle) {
      Promise.all([
        window.crypto.subtle.digest('SHA-256', buf),
        window.crypto.subtle.digest('SHA-384', buf),
        window.crypto.subtle.digest('SHA-512', buf)
      ]).then(function (digests) {
        out256.textContent = toHex(digests[0]);
        out384.textContent = toHex(digests[1]);
        out512.textContent = toHex(digests[2]);
        updateComparison();
      });
    }
  }

  function computeTextHashes() {
    var enc = new TextEncoder();
    var bytes = enc.encode(hashTextInput.value || '');
    computeHashesFromBuffer(bytes.buffer, (isId ? 'Sumber: Teks (' : 'Source: Text (') + bytes.length + ' bytes)');
  }

  hashTextInput.addEventListener('input', computeTextHashes);
  hashCompareInput.addEventListener('input', updateComparison);

  hashFileInput.addEventListener('change', function () {
    var file = hashFileInput.files && hashFileInput.files[0];
    if (!file) return;
    file.arrayBuffer().then(function (buf) {
      computeHashesFromBuffer(buf, (isId ? 'File lokal: ' : 'Local file: ') + file.name + ' (' + window.TktUI.formatBytes(buf.byteLength) + ')');
      if (window.TktAnalytics) window.TktAnalytics.track('tool_calculate', { mode: 'hash_file' });
    });
  });

  document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetEl = document.getElementById(btn.getAttribute('data-copy-target'));
      if (targetEl && targetEl.textContent) {
        window.TktUI.copyText(targetEl.textContent);
        if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { kind: 'hash' });
      }
    });
  });

  generatePasswords(false);
  computeTextHashes();
})();
