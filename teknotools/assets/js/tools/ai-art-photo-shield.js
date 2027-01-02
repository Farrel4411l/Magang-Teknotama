/**
 * Tool #13 Controller: TeknoShield — AI Art & Personal Photo Protector
 * 100% Vanilla ES6, zero innerHTML, Dedicated Web Worker + PDF Certificate + 6x6 Anti-Scraper Showcase.
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-shield-tool');
  if (!root) return;

  var LANG = root.getAttribute('data-lang') || 'id';
  var IS_ID = LANG === 'id';
  var WORKER_URL = root.getAttribute('data-worker-url') || '/teknotools/assets/js/tools/ai-shield.worker.js';
  var MODEL_PHOTO = root.getAttribute('data-model-photo') || '/teknotools/assets/models/shield-photo-v1.onnx';
  var MODEL_ART = root.getAttribute('data-model-art') || '/teknotools/assets/models/shield-art-v1.onnx';
  var API_URL = root.getAttribute('data-api-url') || '/teknotools/api/ai-shield.php';

  function el(id) { return document.getElementById(id); }

  var state = {
    worker: null,
    jobSeq: 1,
    pendingJobs: {},
    token: '',
    user: null,
    limits: { max_showcases: 3, hide_branding: false, is_pro: false },
    showcases: [],
    origName: 'artwork',
    origSha256: '',
    origCanvas: null,
    protCanvas: null,
    heatCanvas: null,
    downloadUrl: '',
    protSha256: '',
    dhash: '',
    wmToken: '',
    psnr: 0,
    ssim: 0,
    certData: null,
    scrambledDataUrl: '',
    scrambledPerm: null
  };

  function setAlert(msg, isError) {
    var box = el('shd-alert');
    if (!box) return;
    if (!msg) {
      box.className = 'hidden';
      box.textContent = '';
      return;
    }
    box.textContent = String(msg);
    box.className = isError
      ? 'rounded-xl border border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/40 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50 dark:bg-emerald-950/40 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
  }

  async function sha256Hex(arrayBuffer) {
    if (window.crypto && window.crypto.subtle) {
      var hashBuf = await window.crypto.subtle.digest('SHA-256', arrayBuffer);
      var arr = new Uint8Array(hashBuf);
      var hex = '';
      for (var i = 0; i < arr.length; i++) hex += arr[i].toString(16).padStart(2, '0');
      return hex;
    }
    // Pure fallback if subtle unavailable on non-HTTPS dev host
    var u8 = new Uint8Array(arrayBuffer);
    var h1 = 0x811c9dc5, h2 = 0x01000193;
    for (var k = 0; k < u8.length; k++) {
      h1 = Math.imul(h1 ^ u8[k], 0x01000193) >>> 0;
      h2 = Math.imul(h2 ^ (u8[k] + (k & 255)), 0x85ebca6b) >>> 0;
    }
    return (h1.toString(16).padStart(8, '0') + h2.toString(16).padStart(8, '0')).repeat(4);
  }

  async function deriveWatermarkTokenHex(creator, title) {
    var seed = (creator || 'TeknoShield') + '|' + (title || 'Protected') + '|' + (state.origSha256 || Date.now());
    var enc = new TextEncoder().encode(seed);
    var full = await sha256Hex(enc.buffer);
    return full.slice(0, 8).toUpperCase();
  }

  function ensureWorker() {
    if (state.worker) return state.worker;
    var w = new Worker(WORKER_URL);
    w.onmessage = function (ev) {
      var d = ev.data || {};
      if (d.type === 'progress') {
        updateProgressUI(d);
        return;
      }
      var cb = state.pendingJobs[d.jobId];
      if (!cb) return;
      delete state.pendingJobs[d.jobId];
      if (d.type === 'error') cb.reject(new Error(d.error || 'Worker error'));
      else cb.resolve(d);
    };
    w.onerror = function (err) {
      Object.keys(state.pendingJobs).forEach(function (k) {
        state.pendingJobs[k].reject(new Error(err.message || 'Worker crashed'));
      });
      state.pendingJobs = {};
    };
    state.worker = w;
    return w;
  }

  function callWorker(payload, transferList) {
    var w = ensureWorker();
    var jobId = state.jobSeq++;
    payload.jobId = jobId;
    return new Promise(function (resolve, reject) {
      state.pendingJobs[jobId] = { resolve: resolve, reject: reject };
      w.postMessage(payload, transferList || []);
    });
  }

  function updateProgressUI(d) {
    var wrap = el('shd-progress-wrap');
    var lbl = el('shd-progress-label');
    var pctEl = el('shd-progress-pct');
    var bar = el('shd-progress-bar');
    if (!wrap) return;
    wrap.classList.remove('hidden');
    var pct = Math.max(0, Math.min(100, Number(d.pct) || 0));
    if (pctEl) pctEl.textContent = pct + '%';
    if (bar) bar.style.width = pct + '%';
    if (lbl) {
      if (d.label === 'loading_model') {
        lbl.textContent = IS_ID ? 'Memuat model neural ONNX lokal (di-cache browser)...' : 'Loading local ONNX neural model (browser-cached)...';
      } else if (d.label === 'cloaking') {
        lbl.textContent = (IS_ID ? 'Menjalankan Cloak Neural (' : 'Running Neural Cloak (')
          + (d.tileDone || 1) + '/' + (d.tileTotal || 1) + ' tiles • ' + (d.backend || 'local') + ')...';
      } else if (d.label === 'watermarking') {
        lbl.textContent = IS_ID ? 'Menyisipkan Invisible Watermark 2D-DCT QIM + ECC...' : 'Embedding 2D-DCT QIM + Hamming ECC watermark...';
      } else {
        lbl.textContent = IS_ID ? 'Menguji ketahanan kompresi JPEG 75%...' : 'Verifying JPEG 75% survival...';
      }
    }
  }

  // Tabs controller
  function switchTab(target) {
    root.querySelectorAll('[data-shd-tab]').forEach(function (btn) {
      var active = btn.getAttribute('data-shd-tab') === target;
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
      btn.className = active
        ? 'inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-brand-600 text-white transition-colors'
        : 'inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-brand-400 transition-colors';
    });
    root.querySelectorAll('[data-shd-panel]').forEach(function (pn) {
      pn.classList.toggle('hidden', pn.getAttribute('data-shd-panel') !== target);
    });
    if (target === 'showcase') {
      prepareScrambledPreview();
    }
  }

  root.querySelectorAll('[data-shd-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchTab(btn.getAttribute('data-shd-tab'));
    });
  });

  // Load image file into state.origCanvas (clamped <= 4096px)
  function loadImageSource(img, fileName, rawArrayBuffer) {
    var w = img.naturalWidth || img.width;
    var h = img.naturalHeight || img.height;
    var MAX_DIM = 4096;
    if (Math.max(w, h) > MAX_DIM) {
      var sc = MAX_DIM / Math.max(w, h);
      w = Math.round(w * sc);
      h = Math.round(h * sc);
    }
    w = Math.max(64, w);
    h = Math.max(64, h);

    var c = document.createElement('canvas');
    c.width = w;
    c.height = h;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, w, h);
    ctx.drawImage(img, 0, 0, w, h);

    state.origCanvas = c;
    state.protCanvas = null;
    state.heatCanvas = null;
    state.certData = null;
    state.origName = (fileName || 'karya').replace(/\.[^.]+$/, '');

    var titleInp = el('shd-work-title');
    if (titleInp && !titleInp.value.trim()) {
      titleInp.value = state.origName;
    }
    var meta = el('shd-file-meta');
    if (meta) {
      meta.textContent = (IS_ID ? 'Siap dilindungi: ' : 'Ready to shield: ') + fileName + ' (' + w + 'x' + h + ' px)';
    }
    var btn = el('shd-protect-btn');
    if (btn) btn.disabled = false;

    if (rawArrayBuffer) {
      sha256Hex(rawArrayBuffer).then(function (hex) { state.origSha256 = hex; });
    } else {
      c.toBlob(function (b) {
        if (b) b.arrayBuffer().then(sha256Hex).then(function (hex) { state.origSha256 = hex; });
      }, 'image/png');
    }
  }

  function handleProtectFile(file) {
    if (!file || !/^image\/(jpeg|png|webp)$/i.test(file.type)) {
      setAlert(IS_ID ? 'Pilih file gambar JPG, PNG, atau WebP.' : 'Please choose a JPG, PNG, or WebP image.', true);
      return;
    }
    setAlert('', false);
    file.arrayBuffer().then(function (ab) {
      var blobUrl = URL.createObjectURL(file);
      var img = new Image();
      img.onload = function () {
        URL.revokeObjectURL(blobUrl);
        loadImageSource(img, file.name, ab);
      };
      img.onerror = function () {
        URL.revokeObjectURL(blobUrl);
        setAlert(IS_ID ? 'Gagal membaca file gambar.' : 'Failed to decode image file.', true);
      };
      img.src = blobUrl;
    });
  }

  // Generate crisp procedural Artwork/Portrait demo image (384x384)
  function loadSampleArtwork() {
    var c = document.createElement('canvas');
    c.width = 384;
    c.height = 384;
    var ctx = c.getContext('2d');
    var grad = ctx.createLinearGradient(0, 0, 384, 384);
    grad.addColorStop(0, '#1e1b4b');
    grad.addColorStop(0.55, '#be123c');
    grad.addColorStop(1, '#f59e0b');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 384, 384);

    // Sun & mountains & painterly strokes
    ctx.fillStyle = 'rgba(254, 240, 138, 0.92)';
    ctx.beginPath(); ctx.arc(276, 118, 52, 0, Math.PI * 2); ctx.fill();

    for (var i = 0; i < 42; i++) {
      ctx.strokeStyle = 'rgba(255,255,255,' + (0.08 + (i % 5) * 0.04) + ')';
      ctx.lineWidth = 2 + (i % 4);
      ctx.beginPath();
      ctx.moveTo((i * 19) % 384, 40 + ((i * 23) % 280));
      ctx.quadraticCurveTo(192, (i * 31) % 360, ((i * 47) + 90) % 384, 60 + ((i * 17) % 300));
      ctx.stroke();
    }

    ctx.fillStyle = '#0f172a';
    ctx.beginPath();
    ctx.moveTo(0, 384); ctx.lineTo(0, 250); ctx.lineTo(118, 178); ctx.lineTo(226, 254); ctx.lineTo(318, 192); ctx.lineTo(384, 242); ctx.lineTo(384, 384);
    ctx.closePath();
    ctx.fill();

    // Stylized portrait silhouette
    ctx.fillStyle = '#fde68a';
    ctx.beginPath(); ctx.arc(148, 196, 36, 0, Math.PI * 2); ctx.fill();
    ctx.fillStyle = '#1e293b';
    ctx.beginPath(); ctx.arc(136, 190, 4, 0, Math.PI * 2); ctx.arc(160, 190, 4, 0, Math.PI * 2); ctx.fill();

    if (el('shd-creator') && !el('shd-creator').value.trim()) el('shd-creator').value = 'Studio Teknotama';
    if (el('shd-work-title')) el('shd-work-title').value = IS_ID ? 'Senja Nusantara #01' : 'Archipelago Dusk #01';

    c.toBlob(function (b) {
      if (!b) return;
      var u = URL.createObjectURL(b);
      var img = new Image();
      img.onload = function () {
        URL.revokeObjectURL(u);
        b.arrayBuffer().then(function (ab) {
          loadImageSource(img, 'senja-nusantara.png', ab);
          switchTab('protect');
          setAlert(IS_ID ? 'Karya contoh dimuat. Klik "Terapkan Perisai Anti-AI" untuk mencoba!' : 'Sample artwork loaded. Click "Apply Anti-AI Shield" to test!', false);
        });
      };
      img.src = u;
    }, 'image/png');
  }

  // Split Comparison & 400% Loupe Renderer
  function renderCompareStage(loupeX, loupeY) {
    var comp = el('shd-compare-canvas');
    if (!comp || !state.origCanvas || !state.protCanvas) return;
    var w = state.origCanvas.width;
    var h = state.origCanvas.height;
    if (comp.width !== w || comp.height !== h) {
      comp.width = w;
      comp.height = h;
    }
    var ctx = comp.getContext('2d');
    var showHeat = !!(el('shd-heatmap-toggle') && el('shd-heatmap-toggle').checked);
    var rightSource = (showHeat && state.heatCanvas) ? state.heatCanvas : state.protCanvas;
    var splitPct = Number((el('shd-split-range') || {}).value || 50) / 100;
    var splitX = Math.round(w * splitPct);

    ctx.clearRect(0, 0, w, h);
    ctx.drawImage(rightSource, 0, 0, w, h);
    if (splitX > 0) {
      ctx.save();
      ctx.beginPath();
      ctx.rect(0, 0, splitX, h);
      ctx.clip();
      ctx.drawImage(state.origCanvas, 0, 0, w, h);
      ctx.restore();
    }

    ctx.fillStyle = '#dc2626';
    ctx.fillRect(Math.max(0, splitX - 1), 0, 3, h);

    // 400% Pixel Loupe
    var loupe = el('shd-loupe-canvas');
    if (loupe) {
      var lctx = loupe.getContext('2d');
      lctx.imageSmoothingEnabled = false;
      var cx = typeof loupeX === 'number' ? loupeX : Math.round(w * 0.5);
      var cy = typeof loupeY === 'number' ? loupeY : Math.round(h * 0.5);
      var patch = 48;
      var sx = Math.max(0, Math.min(w - patch, cx - Math.floor(patch / 2)));
      var sy = Math.max(0, Math.min(h - patch, cy - Math.floor(patch / 2)));
      lctx.clearRect(0, 0, 200, 200);
      lctx.drawImage(rightSource, sx, sy, patch, patch, 0, 0, 200, 200);
    }
  }

  async function runProtection() {
    if (!state.origCanvas) return;
    var btn = el('shd-protect-btn');
    if (btn) btn.disabled = true;
    setAlert('', false);

    try {
      var mode = (el('shd-mode') || {}).value || 'tier2_art';
      var strength = (el('shd-strength') || {}).value || 'balanced';
      var outMime = (el('shd-format') || {}).value || 'image/png';
      var creator = ((el('shd-creator') || {}).value || '').trim() || 'Protected Creator';
      var title = ((el('shd-work-title') || {}).value || '').trim() || state.origName;
      var wmToken = await deriveWatermarkTokenHex(creator, title);

      var w = state.origCanvas.width;
      var h = state.origCanvas.height;
      var imgData = state.origCanvas.getContext('2d').getImageData(0, 0, w, h);
      var rgbaCopy = new Uint8ClampedArray(imgData.data);
      var modelUrl = mode === 'tier2_photo' ? MODEL_PHOTO : MODEL_ART;

      var res = await callWorker({
        type: 'protect',
        mode: mode,
        strength: strength,
        width: w,
        height: h,
        wmToken: wmToken,
        modelUrl: modelUrl,
        rgbaBuffer: rgbaCopy.buffer
      }, [rgbaCopy.buffer]);

      var protCanvas = document.createElement('canvas');
      protCanvas.width = w;
      protCanvas.height = h;
      protCanvas.getContext('2d').putImageData(new ImageData(new Uint8ClampedArray(res.rgbaBuffer), w, h), 0, 0);

      var heatCanvas = document.createElement('canvas');
      heatCanvas.width = w;
      heatCanvas.height = h;
      heatCanvas.getContext('2d').putImageData(new ImageData(new Uint8ClampedArray(res.heatmapBuffer), w, h), 0, 0);

      state.protCanvas = protCanvas;
      state.heatCanvas = heatCanvas;
      state.wmToken = res.wmToken;
      state.dhash = res.dhash;
      state.psnr = res.psnr;
      state.ssim = res.ssim;
      state.certData = null;

      // Encode image Blob, then losslessly inject binary XMP Do-Not-Train metadata!
      var rawBlob = await new Promise(function (resolve) {
        protCanvas.toBlob(resolve, outMime, outMime === 'image/png' ? undefined : 0.95);
      });
      var rawAb = await rawBlob.arrayBuffer();
      var muxRes = await callWorker({
        type: 'inject_xmp',
        mime: outMime,
        fileBuffer: rawAb,
        meta: { creator: creator, title: title, wmToken: res.wmToken, certCode: '', width: w, height: h }
      }, [rawAb]);

      state.protSha256 = await sha256Hex(muxRes.fileBuffer);
      if (state.downloadUrl) URL.revokeObjectURL(state.downloadUrl);
      var finalBlob = new Blob([muxRes.fileBuffer], { type: outMime });
      state.downloadUrl = URL.createObjectURL(finalBlob);

      var ext = outMime === 'image/webp' ? 'webp' : (outMime === 'image/jpeg' ? 'jpg' : 'png');
      var dlBtn = el('shd-download-btn');
      if (dlBtn) {
        dlBtn.href = state.downloadUrl;
        dlBtn.download = state.origName + '-teknoshield.' + ext;
      }

      // Populate metrics
      if (el('shd-metric-psnr')) el('shd-metric-psnr').textContent = res.psnr + ' dB • SSIM ' + res.ssim;
      if (el('shd-metric-survival')) {
        var sOk = res.jpeg75Survival && res.jpeg75Survival.valid;
        el('shd-metric-survival').textContent = sOk
          ? (IS_ID ? 'LULUS (64/64 Bit)' : 'PASS (64/64 Bits)')
          : (IS_ID ? 'Sebagian' : 'Partial');
      }
      if (el('shd-metric-token')) el('shd-metric-token').textContent = res.wmToken;
      if (el('shd-metric-backend')) {
        var bName = res.backend === 'webgpu'
          ? 'WebGPU Compute'
          : (res.backend === 'dct-dsp-only' ? '2D-DCT DSP' : 'ONNX SIMD Worker');
        el('shd-metric-backend').textContent = bName + ' (' + res.elapsedMs + ' ms)';
      }
      if (el('shd-hash-preview')) {
        el('shd-hash-preview').textContent = 'SHA-256: ' + state.protSha256 + ' • dHash: ' + state.dhash;
      }

      el('shd-progress-wrap').classList.add('hidden');
      el('shd-result-panel').classList.remove('hidden');
      renderCompareStage();

      // Sync Showcase tab defaults
      if (el('shd-show-creator') && !el('shd-show-creator').value.trim()) el('shd-show-creator').value = creator;
      if (el('shd-show-title') && !el('shd-show-title').value.trim()) el('shd-show-title').value = title;
      if (el('shd-show-slug') && !el('shd-show-slug').value.trim()) {
        var autoSlug = (title + '-' + res.wmToken.slice(0, 4)).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 44);
        el('shd-show-slug').value = autoSlug.length >= 3 ? autoSlug : ('karya-' + res.wmToken.toLowerCase());
      }

      if (window.TktAnalytics) {
        window.TktAnalytics.track('tool_calculate', { tool_id: 'ai-art-photo-shield', mode: mode, backend: res.backend });
      }
    } catch (err) {
      el('shd-progress-wrap').classList.add('hidden');
      setAlert((IS_ID ? 'Gagal memproses gambar: ' : 'Failed to shield image: ') + err.message, true);
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  // Register Zero-Upload Certificate & Export Printable A4 PDF via jsPDF + QRCode
  async function issueAndDownloadPdfCertificate() {
    if (!state.protCanvas || !state.protSha256) return;
    var btn = el('shd-cert-btn');
    if (btn) btn.disabled = true;

    try {
      var creator = ((el('shd-creator') || {}).value || '').trim() || 'Protected Creator';
      var title = ((el('shd-work-title') || {}).value || '').trim() || state.origName;
      var mode = (el('shd-mode') || {}).value || 'tier2_art';

      if (!state.token) await loadBootstrap();
      var r = await fetch(API_URL + '?action=register_cert', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-TKT-TOKEN': state.token },
        body: JSON.stringify({
          action: 'register_cert',
          creator_name: creator,
          work_title: title,
          orig_sha256: state.origSha256 || state.protSha256,
          protected_sha256: state.protSha256,
          perceptual_dhash: state.dhash,
          wm_token: state.wmToken,
          protection_mode: mode,
          image_dims: state.protCanvas.width + 'x' + state.protCanvas.height
        })
      });
      var d = await r.json();
      if (d && d.token) state.token = d.token;
      if (!d || !d.ok || !d.certificate) {
        setAlert((d && d.error) || (IS_ID ? 'Gagal menerbitkan sertifikat.' : 'Certificate registration failed.'), true);
        return;
      }

      var cert = d.certificate;
      state.certData = cert;

      if (window.jspdf && window.jspdf.jsPDF) {
        var doc = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4' });
        doc.setDrawColor(220, 38, 38);
        doc.setLineWidth(1.2);
        doc.rect(12, 12, 186, 273);
        doc.setLineWidth(0.3);
        doc.rect(15, 15, 180, 267);

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(11);
        doc.setTextColor(220, 38, 38);
        doc.text('TEKNOTOOLS • PT TEKNOTAMA PRAKARSA MULIA', 105, 28, { align: 'center' });

        doc.setFontSize(20);
        doc.setTextColor(15, 23, 42);
        doc.text(IS_ID ? 'SERTIFIKAT BUKTI PRIORITAS KARYA' : 'PROOF-OF-PRIOR-ART CERTIFICATE', 105, 40, { align: 'center' });

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(10);
        doc.setTextColor(71, 85, 105);
        doc.text('Certificate ID: ' + cert.cert_code + '   |   Timestamp (UTC): ' + cert.created_iso, 105, 48, { align: 'center' });

        var y = 64;
        var rows = [
          [IS_ID ? 'Pemilik / Kreator' : 'Creator / Holder', cert.creator_name],
          [IS_ID ? 'Judul Karya / Foto' : 'Work Title', cert.work_title],
          [IS_ID ? 'Dimensi & Mode' : 'Dimensions & Mode', (cert.image_dims || '-') + ' • ' + cert.protection_mode],
          ['Pixel Watermark ID (2D-DCT)', cert.wm_token],
          ['Perceptual 64-Bit dHash', cert.perceptual_dhash],
          ['Original SHA-256', cert.orig_sha256],
          ['Protected SHA-256', cert.protected_sha256],
          ['Server HMAC Signature', cert.signature_hmac]
        ];
        rows.forEach(function (pair) {
          doc.setFont('helvetica', 'bold');
          doc.setFontSize(9);
          doc.setTextColor(100, 116, 139);
          doc.text(pair[0].toUpperCase(), 24, y);
          doc.setFont('courier', 'bold');
          doc.setFontSize(9.5);
          doc.setTextColor(15, 23, 42);
          var lines = doc.splitTextToSize(String(pair[1] || ''), 162);
          doc.text(lines, 24, y + 5);
          y += 12 + (lines.length - 1) * 4.5;
        });

        var verifyLink = window.location.origin + '/teknotools/' + LANG + '/' + (IS_ID ? 'pelindung-karya-foto-ai' : 'ai-art-photo-protector') + '/?cert=' + encodeURIComponent(cert.cert_code);
        if (window.QRCode && typeof window.QRCode.toDataURL === 'function') {
          var qrDataUrl = await new Promise(function (resQr) {
            window.QRCode.toDataURL(verifyLink, { width: 160, margin: 1 }, function (e, url) { resQr(url || ''); });
          });
          if (qrDataUrl) {
            doc.addImage(qrDataUrl, 'PNG', 84, 212, 42, 42);
          }
        }
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(8.5);
        doc.setTextColor(71, 85, 105);
        doc.text(verifyLink, 105, 261, { align: 'center' });
        doc.text('Zero-Upload Cryptographic Attestation • cawg.ai_generative_training = notAllowed', 105, 268, { align: 'center' });
        doc.save(cert.cert_code + '.pdf');
      }

      setAlert((IS_ID ? 'Sertifikat tercatat & PDF diunduh: ' : 'Certificate registered & PDF downloaded: ') + cert.cert_code, false);
      if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { tool_id: 'ai-art-photo-shield', format: 'pdf_certificate' });
    } catch (e) {
      setAlert((IS_ID ? 'Gagal mencetak sertifikat: ' : 'Failed to create certificate: ') + e.message, true);
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  // ===========================================================================
  // TAB 2: BLIND FORENSIC VERIFICATION & CERTIFICATE LOOKUP
  // ===========================================================================
  function renderVerificationResult(localInfo, serverMatches) {
    var box = el('shd-verify-output');
    if (!box) return;
    box.textContent = '';
    box.classList.remove('hidden');

    if (localInfo) {
      var wm = localInfo.watermark || {};
      var xmp = localInfo.xmp || {};
      var h = document.createElement('div');
      h.className = 'rounded-xl border p-4 space-y-2 ' + (wm.valid
        ? 'border-emerald-300 dark:border-emerald-800 bg-emerald-50/80 dark:bg-emerald-950/40'
        : 'border-amber-300 dark:border-amber-800 bg-amber-50/80 dark:bg-amber-950/30');

      var title = document.createElement('p');
      title.className = 'text-sm font-extrabold text-slate-950 dark:text-white';
      title.textContent = wm.valid
        ? (IS_ID ? 'TERDETEKSI: Sidik Jari Piksel TeknoShield 2D-DCT Valid (64/64 Bit Utuh)' : 'DETECTED: Valid TeknoShield 2D-DCT Pixel Signature (64/64 Bits)')
        : (IS_ID ? 'Watermark Piksel 2D-DCT Tidak Ditemukan pada Gambar Ini' : 'No Valid 2D-DCT Pixel Watermark Detected in This Image');
      h.appendChild(title);

      var list = document.createElement('div');
      list.className = 'grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs font-mono text-slate-700 dark:text-slate-200';
      [
        ['Token Piksel 32-Bit', wm.valid ? wm.tokenHex : '-'],
        ['Tag XMP Do-Not-Train', xmp.doNotTrain ? ('AKTIF (' + (xmp.creator || 'CAWG/PLUS') + ')') : (IS_ID ? 'Tidak ada / dihapus sosmed' : 'Absent / stripped')],
        ['File SHA-256', (localInfo.sha256 || '').slice(0, 24) + '...'],
        ['Perceptual 64-Bit dHash', localInfo.dhash || '-']
      ].forEach(function (kv) {
        var item = document.createElement('p');
        item.className = 'break-all';
        item.textContent = kv[0] + ': ' + kv[1];
        list.appendChild(item);
      });
      h.appendChild(list);
      box.appendChild(h);
    }

    var certHeader = document.createElement('p');
    certHeader.className = 'text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400 pt-1';
    certHeader.textContent = IS_ID ? 'Kecocokan Registri Sertifikat Server TeknoTools' : 'TeknoTools Server Certificate Registry Matches';
    box.appendChild(certHeader);

    if (!Array.isArray(serverMatches) || serverMatches.length === 0) {
      var empty = document.createElement('p');
      empty.className = 'text-xs text-slate-600 dark:text-slate-300';
      empty.textContent = IS_ID
        ? 'Belum ditemukan sertifikat terdaftar yang cocok dengan gambar atau kode tersebut.'
        : 'No registered server certificate matched this image or code.';
      box.appendChild(empty);
      return;
    }

    serverMatches.forEach(function (m) {
      var card = document.createElement('div');
      card.className = 'rounded-xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-tech-dark p-4 space-y-1.5 text-xs';
      var top = document.createElement('p');
      top.className = 'font-extrabold text-emerald-700 dark:text-emerald-400';
      top.textContent = m.cert_code + ' • ' + (m.signature_valid ? 'HMAC VALID' : 'INVALID') + ' (' + m.match_reason + ')';
      var info = document.createElement('p');
      info.className = 'font-bold text-slate-900 dark:text-white';
      info.textContent = m.work_title + ' — © ' + m.creator_name + ' (' + m.created_iso + ')';
      var hashes = document.createElement('p');
      hashes.className = 'font-mono text-[11px] text-slate-500 break-all';
      hashes.textContent = 'WM: ' + m.wm_token + ' | dHash: ' + m.perceptual_dhash + ' | SHA-256: ' + m.protected_sha256;
      card.appendChild(top);
      card.appendChild(info);
      card.appendChild(hashes);
      box.appendChild(card);
    });
  }

  function handleVerifyFile(file) {
    if (!file) return;
    setAlert('', false);
    file.arrayBuffer().then(async function (ab) {
      var sha = await sha256Hex(ab);
      var url = URL.createObjectURL(file);
      var img = new Image();
      img.onload = async function () {
        URL.revokeObjectURL(url);
        var c = document.createElement('canvas');
        c.width = img.naturalWidth || img.width;
        c.height = img.naturalHeight || img.height;
        var ctx = c.getContext('2d');
        ctx.drawImage(img, 0, 0);
        var rgba = new Uint8ClampedArray(ctx.getImageData(0, 0, c.width, c.height).data);
        var fileCopy = ab.slice(0);
        var vRes = await callWorker({
          type: 'verify_image',
          width: c.width,
          height: c.height,
          rgbaBuffer: rgba.buffer,
          fileBuffer: fileCopy
        }, [rgba.buffer, fileCopy]);

        var qUrl = API_URL + '?action=verify&sha256=' + encodeURIComponent(sha)
          + '&wm_token=' + encodeURIComponent((vRes.watermark && vRes.watermark.valid) ? vRes.watermark.tokenHex : '')
          + '&perceptual_dhash=' + encodeURIComponent(vRes.dhash || '');
        var sResp = await fetch(qUrl, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).catch(function () { return {}; });
        renderVerificationResult({ sha256: sha, dhash: vRes.dhash, watermark: vRes.watermark, xmp: vRes.xmp }, sResp.matches || []);
      };
      img.src = url;
    });
  }

  // ===========================================================================
  // TAB 3: 6x6 SCRAMBLED ANTI-SCRAPER SHOWCASE (/teknotools/p/<slug>/)
  // ===========================================================================
  function prepareScrambledPreview() {
    var srcCanvas = state.protCanvas || state.origCanvas;
    var prev = el('shd-puzzle-preview');
    if (!srcCanvas || !prev) return null;

    var maxSide = 1440;
    var scale = Math.min(1, maxSide / Math.max(srcCanvas.width, srcCanvas.height));
    // Round dimensions to multiple of 48 (6 tiles x 8px WebP macroblock alignment!)
    var w = Math.max(96, Math.round((srcCanvas.width * scale) / 48) * 48);
    var h = Math.max(96, Math.round((srcCanvas.height * scale) / 48) * 48);

    var clean = document.createElement('canvas');
    clean.width = w;
    clean.height = h;
    clean.getContext('2d').drawImage(srcCanvas, 0, 0, w, h);

    // Non-identity Fisher-Yates shuffle of 36 tiles: perm[scrambledIdx] = origIdx
    var perm = [];
    for (var i = 0; i < 36; i++) perm.push(i);
    for (var k = 35; k > 0; k--) {
      var j = Math.floor(Math.random() * (k + 1));
      var tmp = perm[k]; perm[k] = perm[j]; perm[j] = tmp;
    }
    if (perm.every(function (v, idx) { return v === idx; })) {
      var t0 = perm[0]; perm[0] = perm[1]; perm[1] = t0;
    }

    var scram = document.createElement('canvas');
    scram.width = w;
    scram.height = h;
    var sctx = scram.getContext('2d');
    var tw = w / 6;
    var th = h / 6;
    for (var sIdx = 0; sIdx < 36; sIdx++) {
      var origIdx = perm[sIdx];
      var sx = (origIdx % 6) * tw;
      var sy = Math.floor(origIdx / 6) * th;
      var dx = (sIdx % 6) * tw;
      var dy = Math.floor(sIdx / 6) * th;
      sctx.drawImage(clean, sx, sy, tw, th, dx, dy, tw, th);
    }

    var pctx = prev.getContext('2d');
    pctx.clearRect(0, 0, prev.width, prev.height);
    pctx.drawImage(scram, 0, 0, prev.width, prev.height);

    var dataUrl = scram.toDataURL('image/webp', 0.92);
    if (!dataUrl || dataUrl.indexOf('data:image/webp') !== 0) dataUrl = scram.toDataURL('image/png');
    state.scrambledDataUrl = dataUrl;
    state.scrambledPerm = perm;
    return { dataUrl: dataUrl, perm: perm };
  }

  function renderOwnedShowcases() {
    var list = el('shd-showcases-list');
    if (!list) return;
    list.textContent = '';
    if (!state.showcases.length) {
      var p = document.createElement('p');
      p.className = 'text-xs text-slate-500 dark:text-slate-400';
      p.textContent = IS_ID ? 'Belum ada pameran anti-scraper yang diterbitkan.' : 'No active anti-scraper showcases published yet.';
      list.appendChild(p);
      return;
    }

    state.showcases.forEach(function (item) {
      var row = document.createElement('div');
      row.className = 'rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark p-3 flex flex-wrap items-center justify-between gap-2 text-xs';
      var left = document.createElement('div');
      left.className = 'min-w-0';
      var t = document.createElement('p');
      t.className = 'font-extrabold text-slate-900 dark:text-white truncate';
      t.textContent = item.work_title + ' (' + item.img_width + 'x' + item.img_height + ')';
      var sub = document.createElement('p');
      sub.className = 'font-mono text-[11px] text-slate-500 truncate';
      sub.textContent = item.url + ' • ' + (item.views_count || 0) + ' views';
      left.appendChild(t);
      left.appendChild(sub);

      var acts = document.createElement('div');
      acts.className = 'flex items-center gap-1.5';
      var cp = document.createElement('button');
      cp.type = 'button';
      cp.className = 'tkt-btn-secondary min-h-[34px] px-3 py-1 text-xs';
      cp.textContent = IS_ID ? 'Salin Link' : 'Copy';
      cp.addEventListener('click', function () {
        if (window.TktUI) window.TktUI.copyText(window.location.origin + item.url);
      });
      var op = document.createElement('a');
      op.href = item.url;
      op.target = '_blank';
      op.rel = 'noopener noreferrer';
      op.className = 'tkt-btn-primary min-h-[34px] px-3 py-1 text-xs';
      op.textContent = IS_ID ? 'Buka' : 'Open';
      var del = document.createElement('button');
      del.type = 'button';
      del.className = 'tkt-btn-secondary min-h-[34px] px-2.5 py-1 text-xs text-red-600';
      del.textContent = '×';
      del.addEventListener('click', function () {
        fetch(API_URL + '?action=delete_showcase', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-TKT-TOKEN': state.token },
          body: JSON.stringify({ action: 'delete_showcase', slug: item.slug })
        }).then(function (r) { return r.json(); }).then(function (d) {
          if (d && d.token) state.token = d.token;
          if (d && d.ok) {
            state.showcases = d.showcases || [];
            renderOwnedShowcases();
          }
        });
      });

      acts.appendChild(cp);
      acts.appendChild(op);
      acts.appendChild(del);
      row.appendChild(left);
      row.appendChild(acts);
      list.appendChild(row);
    });
  }

  async function publishShowcase() {
    if (!state.protCanvas && !state.origCanvas) {
      setAlert(IS_ID ? 'Muat dan lindungi gambar di Tab 1 terlebih dahulu.' : 'Load and protect an image in Tab 1 first.', true);
      return;
    }
    var prep = prepareScrambledPreview();
    if (!prep) return;

    var btn = el('shd-publish-showcase-btn');
    if (btn) btn.disabled = true;

    try {
      if (!state.token) await loadBootstrap();
      var slug = ((el('shd-show-slug') || {}).value || '').trim().toLowerCase();
      var creator = ((el('shd-show-creator') || {}).value || '').trim();
      var title = ((el('shd-show-title') || {}).value || '').trim();
      var desc = ((el('shd-show-desc') || {}).value || '').trim();

      var r = await fetch(API_URL + '?action=publish_showcase', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-TKT-TOKEN': state.token },
        body: JSON.stringify({
          action: 'publish_showcase',
          slug: slug,
          creator_name: creator,
          work_title: title,
          description: desc,
          cert_code: state.certData ? state.certData.cert_code : '',
          wm_token: state.wmToken || '',
          perm: prep.perm,
          scrambled_image: prep.dataUrl
        })
      });
      var d = await r.json();
      if (d && d.token) state.token = d.token;

      if (!d || !d.ok) {
        if (r.status === 401 && window.TktAuthModal) {
          window.TktAuthModal.open({
            kind: 'auth',
            authMode: 'register',
            sourceTool: 'ai-art-photo-shield',
            reason: 'shield_showcase',
            title: IS_ID ? 'Daftar Gratis untuk Menerbitkan Pameran Anti-Scraper' : 'Sign Up Free to Publish Anti-Scraper Showcases',
            desc: IS_ID ? 'Akun gratis mencakup 3 tautan pameran puzzle 6x6 aktif (/teknotools/p/slug/).' : 'Free accounts include 3 active 6x6 scrambled showcase links.',
            onSuccess: function () { loadBootstrap().then(publishShowcase); }
          });
          return;
        }
        if (r.status === 402 && window.TktAuthModal) {
          window.TktAuthModal.open({
            kind: 'waitlist',
            planCode: 'pro_monthly',
            sourceTool: 'ai-art-photo-shield',
            desc: d.error || ''
          });
          return;
        }
        setAlert((d && d.error) || (IS_ID ? 'Gagal menerbitkan pameran.' : 'Failed to publish showcase.'), true);
        return;
      }

      state.showcases = d.showcases || [];
      renderOwnedShowcases();
      setAlert((IS_ID ? 'Pameran Anti-Scraper aktif di: ' : 'Anti-Scraper Showcase live at: ') + window.location.origin + d.url, false);
      if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { tool_id: 'ai-art-photo-shield', format: 'anti_scrape_showcase' });
    } catch (e) {
      setAlert((IS_ID ? 'Koneksi gagal saat menerbitkan pameran.' : 'Network error while publishing showcase.'), true);
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  function loadBootstrap() {
    return fetch(API_URL + '?action=bootstrap', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d || !d.ok) return;
        state.token = d.token || '';
        state.user = d.user || null;
        if (d.limits) state.limits = d.limits;
        state.showcases = Array.isArray(d.showcases) ? d.showcases : [];
        var qBadge = el('shd-showcase-quota');
        if (qBadge) {
          qBadge.textContent = state.limits.is_pro
            ? (IS_ID ? 'Kuota Pro: 50 Pameran Aktif' : 'Pro Quota: 50 Showcases')
            : (IS_ID ? 'Gratis Login: 3 Pameran Aktif' : 'Free Account: 3 Showcases');
        }
        renderOwnedShowcases();
      })
      .catch(function () {});
  }

  // Event bindings
  var fInp = el('shd-file-input');
  if (fInp) fInp.addEventListener('change', function () { if (fInp.files && fInp.files[0]) handleProtectFile(fInp.files[0]); });

  var dz = el('shd-dropzone');
  if (dz) {
    dz.addEventListener('dragover', function (e) { e.preventDefault(); dz.classList.add('is-dragover'); });
    dz.addEventListener('dragleave', function () { dz.classList.remove('is-dragover'); });
    dz.addEventListener('drop', function (e) {
      e.preventDefault();
      dz.classList.remove('is-dragover');
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) handleProtectFile(e.dataTransfer.files[0]);
    });
  }

  if (el('shd-sample-btn')) el('shd-sample-btn').addEventListener('click', loadSampleArtwork);
  if (el('shd-protect-btn')) el('shd-protect-btn').addEventListener('click', runProtection);
  if (el('shd-split-range')) el('shd-split-range').addEventListener('input', function () { renderCompareStage(); });
  if (el('shd-heatmap-toggle')) el('shd-heatmap-toggle').addEventListener('change', function () { renderCompareStage(); });

  var compC = el('shd-compare-canvas');
  if (compC) {
    compC.addEventListener('mousemove', function (ev) {
      var rect = compC.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      var x = Math.round(((ev.clientX - rect.left) / rect.width) * compC.width);
      var y = Math.round(((ev.clientY - rect.top) / rect.height) * compC.height);
      renderCompareStage(x, y);
    });
  }

  if (el('shd-download-btn')) {
    el('shd-download-btn').addEventListener('click', function () {
      if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { tool_id: 'ai-art-photo-shield', format: 'protected_image' });
    });
  }
  if (el('shd-cert-btn')) el('shd-cert-btn').addEventListener('click', issueAndDownloadPdfCertificate);
  if (el('shd-goto-showcase-btn')) el('shd-goto-showcase-btn').addEventListener('click', function () { switchTab('showcase'); });

  if (el('shd-tier3-waitlist-btn')) {
    el('shd-tier3-waitlist-btn').addEventListener('click', function () {
      if (window.TktAuthModal) {
        window.TktAuthModal.open({
          kind: 'waitlist',
          planCode: 'credit_15',
          sourceTool: 'ai-art-photo-shield',
          title: IS_ID ? 'Akses Awal: TeknoShield Cloud GPU (NVIDIA L4 PGD)' : 'Early Access: TeknoShield Cloud GPU (NVIDIA L4 PGD)',
          desc: IS_ID ? 'Daftarkan email Anda untuk mencoba mode PGD 80-iterasi kelas Glaze/PhotoGuard segera setelah pembayaran Kredit QRIS dibuka.' : 'Leave your email for early access to 80-step PGD GPU cloaking when QRIS Credit packs open.'
        });
      }
    });
  }

  var vfInp = el('shd-verify-file');
  if (vfInp) vfInp.addEventListener('change', function () { if (vfInp.files && vfInp.files[0]) handleVerifyFile(vfInp.files[0]); });

  var lookupBtn = el('shd-cert-lookup-btn');
  if (lookupBtn) {
    lookupBtn.addEventListener('click', function () {
      var code = ((el('shd-cert-query') || {}).value || '').trim();
      if (!code) return;
      fetch(API_URL + '?action=verify&cert_code=' + encodeURIComponent(code), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) { renderVerificationResult(null, (d && d.matches) || []); });
    });
  }

  if (el('shd-publish-showcase-btn')) el('shd-publish-showcase-btn').addEventListener('click', publishShowcase);

  // Init & check ?cert= URL deep link
  loadBootstrap().then(function () {
    try {
      var params = new URLSearchParams(window.location.search || '');
      var certParam = (params.get('cert') || '').trim();
      if (certParam) {
        switchTab('verify');
        if (el('shd-cert-query')) el('shd-cert-query').value = certParam;
        if (lookupBtn) lookupBtn.click();
      }
    } catch (e) {}
  });
})();
