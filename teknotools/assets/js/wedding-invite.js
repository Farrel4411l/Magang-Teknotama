/**
 * TeknoTools — Shareable Wedding Invitation Viewer Logic (Vanilla ES6, Zero innerHTML)
 */
(function () {
  'use strict';

  var dataEl = document.getElementById('wed-init-data');
  var CFG = {};
  try { CFG = dataEl ? JSON.parse(dataEl.textContent || '{}') : {}; } catch (e) { CFG = {}; }

  var API = CFG.api_url || '/teknotools/api/wedding.php';
  var token = CFG.token || '';
  var toastTimer = null;

  function toast(msg) {
    var el = document.getElementById('wed-toast');
    if (!el) return;
    el.textContent = String(msg || '');
    el.classList.remove('is-hidden');
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.add('is-hidden'); }, 2400);
  }

  function setAlert(el, msg, isErr) {
    if (!el) return;
    el.textContent = String(msg || '');
    el.className = 'wed-alert ' + (isErr ? 'wed-alert-err' : 'wed-alert-ok');
  }

  // 1. Romantic Web Audio Synthesizer (3 presets) + Optional HTTPS Audio
  var audioState = { playing: false, ctx: null, timer: null, audioEl: null };

  function stopMusic() {
    audioState.playing = false;
    if (audioState.timer) { clearInterval(audioState.timer); audioState.timer = null; }
    if (audioState.audioEl) { try { audioState.audioEl.pause(); } catch (e) {} }
    var btn = document.getElementById('wed-music-toggle');
    if (btn) btn.classList.remove('is-playing');
  }

  function playNote(ctx, freq, startTime, duration, type, gainVal) {
    var osc = ctx.createOscillator();
    var gain = ctx.createGain();
    osc.type = type;
    osc.frequency.setValueAtTime(freq, startTime);
    gain.gain.setValueAtTime(0.0001, startTime);
    gain.gain.exponentialRampToValueAtTime(gainVal, startTime + 0.04);
    gain.gain.exponentialRampToValueAtTime(0.0001, startTime + duration);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(startTime);
    osc.stop(startTime + duration + 0.05);
  }

  function startMusic() {
    if (CFG.music_url && /^https:\/\//i.test(CFG.music_url)) {
      try {
        if (!audioState.audioEl) {
          audioState.audioEl = new Audio(CFG.music_url);
          audioState.audioEl.loop = true;
        }
        audioState.audioEl.play().then(function () {
          audioState.playing = true;
          var btn = document.getElementById('wed-music-toggle');
          if (btn) btn.classList.add('is-playing');
        }).catch(function () {});
        return;
      } catch (e) {}
    }

    var preset = CFG.music_preset || 'soft-piano';
    if (preset === 'none') return;
    var AC = window.AudioContext || window.webkitAudioContext;
    if (!AC) return;
    try {
      if (!audioState.ctx) audioState.ctx = new AC();
      if (audioState.ctx.state === 'suspended') audioState.ctx.resume();

      var seq = preset === 'music-box'
        ? [523.25, 659.25, 783.99, 659.25, 587.33, 698.46, 880.0, 698.46]
        : (preset === 'warm-strings'
            ? [261.63, 329.63, 392.0, 493.88, 220.0, 261.63, 329.63, 392.0]
            : [261.63, 329.63, 392.0, 523.25, 293.66, 349.23, 440.0, 523.25]);
      var wave = preset === 'music-box' ? 'sine' : (preset === 'warm-strings' ? 'triangle' : 'sine');
      var gain = preset === 'music-box' ? 0.04 : 0.05;
      var step = 0;

      var tick = function () {
        if (!audioState.playing || !audioState.ctx) return;
        var f = seq[step % seq.length];
        playNote(audioState.ctx, f, audioState.ctx.currentTime, preset === 'warm-strings' ? 1.8 : 1.15, wave, gain);
        step++;
      };
      audioState.playing = true;
      var btn = document.getElementById('wed-music-toggle');
      if (btn) btn.classList.add('is-playing');
      tick();
      audioState.timer = setInterval(tick, preset === 'warm-strings' ? 1100 : 750);
    } catch (e) {}
  }

  var musicBtn = document.getElementById('wed-music-toggle');
  if (musicBtn) {
    musicBtn.addEventListener('click', function () {
      if (audioState.playing) stopMusic();
      else startMusic();
    });
  }

  // 2. Envelope Cover Reveal
  var openBtn = document.getElementById('wed-open-btn');
  var cover = document.getElementById('wed-cover');
  if (openBtn && cover) {
    openBtn.addEventListener('click', function () {
      cover.classList.add('is-open');
      document.body.classList.remove('wed-locked');
      if ((CFG.music_preset && CFG.music_preset !== 'none') || CFG.music_url) {
        startMusic();
      }
    });
  }

  // 3. Countdown Timer
  var cdIso = CFG.countdown_iso || '';
  if (cdIso) {
    var targetTs = new Date(cdIso).getTime();
    var dEl = document.getElementById('wed-cd-d');
    var hEl = document.getElementById('wed-cd-h');
    var mEl = document.getElementById('wed-cd-m');
    var sEl = document.getElementById('wed-cd-s');
    var updateCd = function () {
      if (isNaN(targetTs) || !dEl) return;
      var diff = Math.max(0, targetTs - Date.now());
      var d = Math.floor(diff / 86400000);
      var h = Math.floor((diff % 86400000) / 3600000);
      var m = Math.floor((diff % 3600000) / 60000);
      var s = Math.floor((diff % 60000) / 1000);
      dEl.textContent = String(d).padStart(2, '0');
      hEl.textContent = String(h).padStart(2, '0');
      mEl.textContent = String(m).padStart(2, '0');
      sEl.textContent = String(s).padStart(2, '0');
    };
    updateCd();
    setInterval(updateCd, 1000);
  }

  // 4. Copy Digital Gift Number
  document.addEventListener('click', function (ev) {
    var copyBtn = ev.target.closest ? ev.target.closest('[data-copy-text]') : null;
    if (copyBtn) {
      var val = copyBtn.getAttribute('data-copy-text') || '';
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(val).then(function () {
          toast('Nomor rekening disalin!');
        }).catch(function () { toast(val); });
      } else {
        toast(val);
      }
      return;
    }

    var lbTrigger = ev.target.closest ? ev.target.closest('[data-lightbox-src]') : null;
    if (lbTrigger) {
      var lb = document.getElementById('wed-lightbox');
      var img = document.getElementById('wed-lightbox-img');
      var cap = document.getElementById('wed-lightbox-cap');
      if (lb && img) {
        img.src = lbTrigger.getAttribute('data-lightbox-src') || '';
        if (cap) cap.textContent = lbTrigger.getAttribute('data-lightbox-cap') || '';
        lb.classList.remove('is-hidden');
      }
    }
  });

  var lbClose = document.getElementById('wed-lightbox-close');
  var lbEl = document.getElementById('wed-lightbox');
  if (lbClose && lbEl) {
    lbClose.addEventListener('click', function () { lbEl.classList.add('is-hidden'); });
    lbEl.addEventListener('click', function (ev) { if (ev.target === lbEl) lbEl.classList.add('is-hidden'); });
  }
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && lbEl && !lbEl.classList.contains('is-hidden')) {
      lbEl.classList.add('is-hidden');
    }
  });

  // 5. RSVP & Wishes Form (DOM-safe rendering)
  function renderRsvpList(rsvps, summary) {
    var attEl = document.getElementById('wed-rsvp-att');
    var mEl = document.getElementById('wed-rsvp-maybe');
    var decEl = document.getElementById('wed-rsvp-dec');
    if (summary) {
      if (attEl) attEl.textContent = String(summary.attending || 0);
      if (mEl) mEl.textContent = String(summary.maybe || 0);
      if (decEl) decEl.textContent = String(summary.declining || 0);
    }
    var listEl = document.getElementById('wed-rsvp-list');
    if (!listEl || !Array.isArray(rsvps)) return;
    listEl.textContent = '';
    rsvps.forEach(function (rv) {
      var art = document.createElement('article');
      art.className = 'wed-wish';
      var head = document.createElement('div');
      head.className = 'wed-wish-head';
      var nameEl = document.createElement('strong');
      nameEl.style.fontSize = '13px';
      nameEl.textContent = rv.guest_name || 'Tamu';
      var badge = document.createElement('span');
      badge.className = 'wed-wish-badge';
      badge.textContent = rv.attendance === 'attending' ? 'Hadir' : (rv.attendance === 'maybe' ? 'Ragu' : 'Berhalangan');
      head.appendChild(nameEl);
      head.appendChild(badge);
      art.appendChild(head);
      if (rv.message) {
        var p = document.createElement('p');
        p.style.margin = '0';
        p.style.fontSize = '13px';
        p.style.color = 'var(--wed-muted)';
        p.textContent = rv.message;
        art.appendChild(p);
      }
      listEl.appendChild(art);
    });
  }

  var rsvpForm = document.getElementById('wed-rsvp-form');
  if (rsvpForm) {
    rsvpForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var submitBtn = document.getElementById('wed-rsvp-submit');
      var msgEl = document.getElementById('wed-rsvp-msg');
      if (submitBtn) submitBtn.disabled = true;

      fetch(API + '?action=rsvp', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-TKT-TOKEN': token },
        body: JSON.stringify({
          action: 'rsvp',
          slug: CFG.slug,
          website: (document.getElementById('wed-rsvp-hp') || {}).value || '',
          guest_name: (document.getElementById('wed-rsvp-name') || {}).value || '',
          attendance: (document.getElementById('wed-rsvp-status') || {}).value || 'attending',
          guest_count: parseInt((document.getElementById('wed-rsvp-pax') || {}).value || '1', 10) || 1,
          message: (document.getElementById('wed-rsvp-message') || {}).value || ''
        })
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.token) token = res.token;
          if (!res || !res.ok) {
            setAlert(msgEl, (res && res.error) || 'Gagal mengirim konfirmasi.', true);
            return;
          }
          renderRsvpList(res.rsvps, res.rsvp_summary);
          var msgInput = document.getElementById('wed-rsvp-message');
          if (msgInput) msgInput.value = '';
          setAlert(msgEl, 'Terima kasih! Konfirmasi dan ucapan Anda telah tersimpan.', false);
          toast('RSVP tersimpan!');
        })
        .catch(function () { setAlert(msgEl, 'Koneksi gagal. Silakan coba lagi.', true); })
        .finally(function () { if (submitBtn) submitBtn.disabled = false; });
    });
  }

  // 6. Disposable Guest Camera (Canvas Retro Film Filters + Date Stamp + Polaroid Wall)
  var camFile = document.getElementById('wed-cam-file');
  var camCanvas = document.getElementById('wed-cam-canvas');
  var camStamp = document.getElementById('wed-cam-stamp');
  var camForm = document.getElementById('wed-camera-form');
  var camFilter = 'retro-warm';
  var sourceImg = null;

  function renderCameraCanvas() {
    if (!sourceImg || !camCanvas) return;
    var maxSide = 960;
    var scale = Math.min(1, maxSide / Math.max(sourceImg.width, sourceImg.height));
    var w = Math.max(1, Math.round(sourceImg.width * scale));
    var h = Math.max(1, Math.round(sourceImg.height * scale));
    camCanvas.width = w;
    camCanvas.height = h;
    var ctx = camCanvas.getContext('2d');
    if (!ctx) return;

    var cssFilter = 'none';
    if (camFilter === 'retro-warm') cssFilter = 'sepia(0.28) contrast(1.08) saturate(1.18) brightness(1.02)';
    else if (camFilter === 'kodak-film') cssFilter = 'contrast(1.14) saturate(1.25) sepia(0.14)';
    else if (camFilter === 'classic-bw') cssFilter = 'grayscale(1) contrast(1.22) brightness(1.02)';

    ctx.filter = cssFilter;
    ctx.drawImage(sourceImg, 0, 0, w, h);
    ctx.filter = 'none';

    if (camFilter === 'retro-warm' || camFilter === 'kodak-film') {
      var grad = ctx.createRadialGradient(w / 2, h / 2, w * 0.25, w / 2, h / 2, w * 0.72);
      grad.addColorStop(0, 'rgba(255,210,130,0)');
      grad.addColorStop(1, 'rgba(42,24,10,0.30)');
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, w, h);
    }

    if (camStamp && camStamp.checked) {
      var now = new Date();
      var stamp = "'" + String(now.getFullYear()).slice(-2) + ' '
        + String(now.getMonth() + 1).padStart(2, '0') + ' '
        + String(now.getDate()).padStart(2, '0');
      var fSize = Math.max(16, Math.round(w * 0.04));
      ctx.font = '700 ' + fSize + 'px ui-monospace, Menlo, monospace';
      ctx.textAlign = 'right';
      ctx.fillStyle = 'rgba(255,146,51,0.92)';
      ctx.shadowColor = 'rgba(0,0,0,0.65)';
      ctx.shadowBlur = 4;
      ctx.fillText(stamp, w - Math.round(w * 0.04), h - Math.round(h * 0.045));
      ctx.shadowBlur = 0;
    }

    camCanvas.classList.remove('is-hidden');
  }

  document.querySelectorAll('[data-cam-filter]').forEach(function (pill) {
    pill.addEventListener('click', function () {
      camFilter = pill.getAttribute('data-cam-filter') || 'retro-warm';
      document.querySelectorAll('[data-cam-filter]').forEach(function (p) {
        p.classList.toggle('is-active', p === pill);
      });
      renderCameraCanvas();
    });
  });
  if (camStamp) camStamp.addEventListener('change', renderCameraCanvas);

  if (camFile) {
    camFile.addEventListener('change', function () {
      var f = camFile.files && camFile.files[0];
      if (!f) return;
      var reader = new FileReader();
      reader.onload = function () {
        var img = new Image();
        img.onload = function () {
          sourceImg = img;
          renderCameraCanvas();
        };
        img.src = String(reader.result || '');
      };
      reader.readAsDataURL(f);
    });
  }

  function renderPolaroidWall(photos) {
    var wall = document.getElementById('wed-polaroid-wall');
    var cnt = document.getElementById('wed-cam-count');
    if (cnt && Array.isArray(photos)) cnt.textContent = String(photos.length);
    if (!wall || !Array.isArray(photos)) return;
    wall.textContent = '';
    photos.forEach(function (cp) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'wed-polaroid';
      btn.setAttribute('data-lightbox-src', cp.photo_path || '');
      btn.setAttribute('data-lightbox-cap', (cp.caption || 'Momen Bahagia') + ' — ' + (cp.uploader_name || 'Tamu'));
      var img = document.createElement('img');
      img.src = cp.photo_path || '';
      img.alt = cp.caption || 'Foto Tamu';
      img.loading = 'lazy';
      var cap = document.createElement('p');
      cap.className = 'wed-polaroid-cap';
      cap.textContent = cp.caption || 'Momen Bahagia';
      var by = document.createElement('p');
      by.className = 'wed-polaroid-by';
      by.textContent = 'Oleh ' + (cp.uploader_name || 'Tamu');
      btn.appendChild(img);
      btn.appendChild(cap);
      btn.appendChild(by);
      wall.appendChild(btn);
    });
  }

  if (camForm) {
    camForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var msgEl = document.getElementById('wed-cam-msg');
      var submitBtn = document.getElementById('wed-cam-submit');
      if (!sourceImg || !camCanvas) {
        setAlert(msgEl, 'Pilih atau ambil foto terlebih dahulu.', true);
        return;
      }
      if (submitBtn) submitBtn.disabled = true;
      var dataUrl = camCanvas.toDataURL('image/webp', 0.82);
      if (!dataUrl || dataUrl.indexOf('data:image/webp') !== 0) {
        dataUrl = camCanvas.toDataURL('image/jpeg', 0.84);
      }

      fetch(API + '?action=guest_photo', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-TKT-TOKEN': token },
        body: JSON.stringify({
          action: 'guest_photo',
          slug: CFG.slug,
          uploader_name: (document.getElementById('wed-cam-name') || {}).value || 'Tamu',
          caption: (document.getElementById('wed-cam-caption') || {}).value || '',
          filter_preset: camFilter,
          image_data: dataUrl
        })
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.token) token = res.token;
          if (!res || !res.ok) {
            setAlert(msgEl, (res && res.error) || 'Gagal mengunggah foto.', true);
            return;
          }
          renderPolaroidWall(res.camera_photos);
          sourceImg = null;
          if (camFile) camFile.value = '';
          camCanvas.classList.add('is-hidden');
          var capInput = document.getElementById('wed-cam-caption');
          if (capInput) capInput.value = '';
          setAlert(msgEl, 'Foto berhasil ditempel ke dinding kenangan!', false);
          toast('Foto Polaroid terunggah!');
        })
        .catch(function () { setAlert(msgEl, 'Gagal terhubung ke server.', true); })
        .finally(function () { if (submitBtn) submitBtn.disabled = false; });
    });
  }
})();
