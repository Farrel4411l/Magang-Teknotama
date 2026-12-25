/**
 * Tool #12 Studio Builder: Digital Wedding Invitation Maker (Vanilla ES6, Zero innerHTML)
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-wedding-studio');
  if (!root) return;

  var LANG = root.getAttribute('data-lang') || 'id';
  var IS_ID = LANG === 'id';
  var API = '/teknotools/api/wedding.php';
  var DRAFT_KEY = 'tkt_wedding_draft_v1';

  var THEMES = [
    { id: 'javanese-royal', label: IS_ID ? 'Kraton Jawa' : 'Javanese Royal', bg: '#f8f1e5', surface: '#fffaf1', text: '#331e12', accent: '#8c5823', accent_2: '#c89a4b', font_pair: 'classic-serif' },
    { id: 'botanical-sage', label: 'Botanical Sage', bg: '#f3f7f1', surface: '#ffffff', text: '#1f3327', accent: '#3e6248', accent_2: '#7d9e82', font_pair: 'romantic-serif' },
    { id: 'editorial-minimal', label: 'Editorial Minimal', bg: '#fafaf9', surface: '#ffffff', text: '#18181b', accent: '#27272a', accent_2: '#b45309', font_pair: 'modern-sans' },
    { id: 'midnight-gold', label: 'Midnight Gold', bg: '#0c111b', surface: '#141c2b', text: '#f8fafc', accent: '#d4af37', accent_2: '#f3d982', font_pair: 'classic-serif' },
    { id: 'blossom-pastel', label: 'Blossom Pastel', bg: '#fff5f7', surface: '#ffffff', text: '#3b1e28', accent: '#b44f6e', accent_2: '#df92a8', font_pair: 'romantic-serif' }
  ];

  function defaultSample() {
    var d = new Date();
    d.setDate(d.getDate() + 45);
    var isoDate = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    return {
      slug: 'raka-nadia',
      payload: {
        theme_id: 'javanese-royal',
        bg_color: '#f8f1e5',
        surface_color: '#fffaf1',
        text_color: '#331e12',
        accent_color: '#8c5823',
        accent_2_color: '#c89a4b',
        font_pair: 'classic-serif',
        music_preset: 'soft-piano',
        music_url: '',
        title: 'The Wedding Of',
        cover_subtitle: IS_ID ? 'Dengan penuh rasa syukur kami mengundang Anda' : 'With joyful hearts we invite you to celebrate',
        greeting_quote: IS_ID ? 'Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan pasangan hidup untukmu agar kamu cenderung dan merasa tenteram kepadanya.' : 'Two souls, one journey, surrounded by the people we love most.',
        closing_note: IS_ID ? 'Merupakan kehormatan dan kebahagiaan bagi kami apabila Anda berkenan hadir memberikan doa restu.' : 'Your presence and blessings mean the world to us.',
        dress_code: 'Earth Tone / Batik',
        live_stream_url: '',
        cover_photo: '',
        hide_branding: false,
        groom: { nickname: 'Raka', full_name: 'Raka Pratama Putra, S.T.', parents: 'Putra dari Bpk. Hendra & Ibu Sari', instagram: 'rakapratama', photo: '' },
        bride: { nickname: 'Nadia', full_name: 'Nadia Kusuma Wardhani, S.E.', parents: 'Putri dari Bpk. Bambang & Ibu Dewi', instagram: 'nadiakusuma', photo: '' },
        akad: { label: 'Akad Nikah', date: isoDate, time: '08:30', timezone: 'WIB', venue: 'Masjid Raya Al-Ikhlas', address: 'Jl. Melati No. 18, Jakarta Selatan', maps_url: 'https://maps.google.com/?q=Jakarta+Selatan' },
        resepsi: { enabled: true, label: 'Resepsi Pernikahan', date: isoDate, time: '11:30', timezone: 'WIB', venue: 'Pendopo Taman Sari', address: 'Jl. Kemang Timur No. 45, Jakarta Selatan', maps_url: 'https://maps.google.com/?q=Kemang+Jakarta+Selatan' },
        love_story: [
          { year: '2021', title: IS_ID ? 'Pertemuan Pertama' : 'First Meeting', desc: IS_ID ? 'Berawal dari diskusi proyek kampus dan secangkir kopi sore.' : 'Met over a campus project and an afternoon coffee.' },
          { year: '2025', title: IS_ID ? 'Lamaran' : 'The Proposal', desc: IS_ID ? 'Mengikat janji suci bersama kedua keluarga besar.' : 'Celebrated our engagement surrounded by both families.' }
        ],
        digital_gift: [
          { bank: 'BCA', account_number: '1234567890', account_name: 'Raka Pratama Putra' },
          { bank: 'Mandiri', account_number: '9876543210', account_name: 'Nadia Kusuma Wardhani' }
        ],
        gallery: [],
        sections: { story: true, gallery: true, gift: true, rsvp: true, camera: true }
      }
    };
  }

  var state = {
    token: '',
    user: null,
    limits: { max_invitations: 1, max_gallery: 6, max_camera: 10, hide_branding: false, is_pro: false },
    invitations: [],
    draft: defaultSample(),
    publishedSlug: ''
  };

  function el(id) { return document.getElementById(id); }

  function showAlert(msg, kind) {
    var box = el('wed-studio-alert');
    if (!box) return;
    box.textContent = String(msg || '');
    var cls = kind === 'error'
      ? 'rounded-xl border border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/40 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300'
      : 'rounded-xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50 dark:bg-emerald-950/40 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-300';
    box.className = msg ? cls : 'hidden';
  }

  function loadDraftFromStorage() {
    try {
      var raw = localStorage.getItem(DRAFT_KEY);
      if (raw) {
        var parsed = JSON.parse(raw);
        if (parsed && parsed.payload && typeof parsed.payload === 'object') {
          state.draft = Object.assign(defaultSample(), parsed);
          state.draft.payload = Object.assign(defaultSample().payload, parsed.payload);
        }
      }
    } catch (e) {}
  }

  function saveDraftToStorage() {
    try {
      localStorage.setItem(DRAFT_KEY, JSON.stringify(state.draft));
      var st = el('wed-draft-status');
      if (st) st.textContent = IS_ID ? 'Draf tersimpan lokal' : 'Draft saved locally';
    } catch (e) {}
  }

  function setVal(id, v) { var n = el(id); if (n) n.value = v || ''; }
  function getVal(id) { var n = el(id); return n ? String(n.value || '').trim() : ''; }
  function setChk(id, v) { var n = el(id); if (n) n.checked = !!v; }
  function getChk(id) { var n = el(id); return !!(n && n.checked); }

  function renderThemeGrid() {
    var grid = el('wed-theme-grid');
    if (!grid) return;
    grid.textContent = '';
    THEMES.forEach(function (th) {
      var active = state.draft.payload.theme_id === th.id;
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'rounded-xl border p-2.5 text-left transition-all ' + (active ? 'border-brand-600 ring-2 ring-brand-600/20' : 'border-slate-200 dark:border-slate-700 hover:border-brand-400');
      var swatches = document.createElement('div');
      swatches.className = 'flex items-center gap-1 mb-1.5';
      [th.bg, th.accent, th.accent_2].forEach(function (hex) {
        var dot = document.createElement('span');
        dot.className = 'w-4 h-4 rounded-full border border-black/10';
        dot.style.backgroundColor = hex;
        swatches.appendChild(dot);
      });
      var lbl = document.createElement('p');
      lbl.className = 'text-xs font-bold text-slate-800 dark:text-slate-100 truncate';
      lbl.textContent = th.label;
      btn.appendChild(swatches);
      btn.appendChild(lbl);
      btn.addEventListener('click', function () {
        var p = state.draft.payload;
        p.theme_id = th.id;
        p.bg_color = th.bg;
        p.surface_color = th.surface;
        p.text_color = th.text;
        p.accent_color = th.accent;
        p.accent_2_color = th.accent_2;
        p.font_pair = th.font_pair;
        syncFormFromDraft();
        renderThemeGrid();
        renderLivePreview();
        saveDraftToStorage();
      });
      grid.appendChild(btn);
    });
  }

  function renderStoryEditor() {
    var box = el('wed-story-editor');
    if (!box) return;
    box.textContent = '';
    var list = state.draft.payload.love_story || [];
    list.forEach(function (st, idx) {
      var row = document.createElement('div');
      row.className = 'rounded-xl border border-slate-200 dark:border-slate-700 p-3 grid grid-cols-1 sm:grid-cols-[90px_1fr_auto] gap-2 items-start';
      var yr = document.createElement('input');
      yr.type = 'text'; yr.maxLength = 24; yr.className = 'tkt-input text-xs'; yr.placeholder = '2024'; yr.value = st.year || '';
      yr.addEventListener('input', function () { st.year = yr.value; saveDraftToStorage(); });

      var mid = document.createElement('div');
      mid.className = 'space-y-1.5';
      var ti = document.createElement('input');
      ti.type = 'text'; ti.maxLength = 80; ti.className = 'tkt-input text-xs'; ti.placeholder = IS_ID ? 'Judul momen' : 'Milestone title'; ti.value = st.title || '';
      ti.addEventListener('input', function () { st.title = ti.value; saveDraftToStorage(); });
      var ds = document.createElement('input');
      ds.type = 'text'; ds.maxLength = 240; ds.className = 'tkt-input text-xs'; ds.placeholder = IS_ID ? 'Cerita singkat' : 'Short story'; ds.value = st.desc || '';
      ds.addEventListener('input', function () { st.desc = ds.value; saveDraftToStorage(); });
      mid.appendChild(ti);
      mid.appendChild(ds);

      var del = document.createElement('button');
      del.type = 'button'; del.className = 'tkt-btn-secondary min-h-[34px] px-2.5 py-1 text-xs text-red-600'; del.textContent = '×';
      del.setAttribute('aria-label', IS_ID ? 'Hapus momen' : 'Remove');
      del.addEventListener('click', function () {
        list.splice(idx, 1);
        renderStoryEditor();
        saveDraftToStorage();
      });

      row.appendChild(yr);
      row.appendChild(mid);
      row.appendChild(del);
      box.appendChild(row);
    });
  }

  function renderGiftEditor() {
    var box = el('wed-gift-editor');
    if (!box) return;
    box.textContent = '';
    var list = state.draft.payload.digital_gift || [];
    list.forEach(function (g, idx) {
      var row = document.createElement('div');
      row.className = 'rounded-xl border border-slate-200 dark:border-slate-700 p-3 grid grid-cols-1 sm:grid-cols-[110px_1fr_1fr_auto] gap-2 items-center';
      var b = document.createElement('input');
      b.type = 'text'; b.maxLength = 40; b.className = 'tkt-input text-xs'; b.placeholder = 'BCA / OVO'; b.value = g.bank || '';
      b.addEventListener('input', function () { g.bank = b.value; renderLivePreview(); saveDraftToStorage(); });
      var no = document.createElement('input');
      no.type = 'text'; no.maxLength = 50; no.className = 'tkt-input text-xs font-mono'; no.placeholder = IS_ID ? 'Nomor rekening' : 'Account number'; no.value = g.account_number || '';
      no.addEventListener('input', function () { g.account_number = no.value; renderLivePreview(); saveDraftToStorage(); });
      var nm = document.createElement('input');
      nm.type = 'text'; nm.maxLength = 80; nm.className = 'tkt-input text-xs'; nm.placeholder = IS_ID ? 'Atas nama' : 'Account holder'; nm.value = g.account_name || '';
      nm.addEventListener('input', function () { g.account_name = nm.value; saveDraftToStorage(); });
      var del = document.createElement('button');
      del.type = 'button'; del.className = 'tkt-btn-secondary min-h-[34px] px-2.5 py-1 text-xs text-red-600'; del.textContent = '×';
      del.addEventListener('click', function () {
        list.splice(idx, 1);
        renderGiftEditor();
        renderLivePreview();
        saveDraftToStorage();
      });
      row.appendChild(b);
      row.appendChild(no);
      row.appendChild(nm);
      row.appendChild(del);
      box.appendChild(row);
    });
  }

  function renderGalleryThumbs() {
    var box = el('wed-gallery-thumbs');
    var cnt = el('wed-gallery-count');
    var cap = el('wed-gallery-cap');
    var gallery = state.draft.payload.gallery || [];
    if (cnt) cnt.textContent = String(gallery.length);
    if (cap) cap.textContent = String(state.limits.max_gallery || 6);
    if (!box) return;
    box.textContent = '';
    gallery.forEach(function (url, idx) {
      var wrap = document.createElement('div');
      wrap.className = 'relative rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 aspect-square';
      var img = document.createElement('img');
      img.src = url;
      img.alt = 'Gallery ' + (idx + 1);
      img.className = 'w-full h-full object-cover';
      var del = document.createElement('button');
      del.type = 'button';
      del.className = 'absolute top-1 right-1 w-6 h-6 rounded-full bg-slate-900/80 text-white text-xs font-bold flex items-center justify-center';
      del.textContent = '×';
      del.addEventListener('click', function () {
        gallery.splice(idx, 1);
        renderGalleryThumbs();
        saveDraftToStorage();
      });
      wrap.appendChild(img);
      wrap.appendChild(del);
      box.appendChild(wrap);
    });
  }

  function syncFormFromDraft() {
    var d = state.draft;
    var p = d.payload;
    setVal('wed-slug-input', d.slug || 'raka-nadia');
    setVal('wed-bg-color', p.bg_color);
    setVal('wed-surface-color', p.surface_color);
    setVal('wed-accent-color', p.accent_color);
    setVal('wed-accent2-color', p.accent_2_color);
    setVal('wed-font-pair', p.font_pair);
    setVal('wed-title', p.title);
    setVal('wed-cover-subtitle', p.cover_subtitle);
    setChk('wed-sec-story', p.sections.story !== false);
    setChk('wed-sec-gallery', p.sections.gallery !== false);
    setChk('wed-sec-gift', p.sections.gift !== false);
    setChk('wed-sec-rsvp', p.sections.rsvp !== false);
    setChk('wed-sec-camera', p.sections.camera !== false);
    setChk('wed-hide-branding', !!p.hide_branding);

    setVal('wed-groom-nick', p.groom.nickname);
    setVal('wed-groom-full', p.groom.full_name);
    setVal('wed-groom-parents', p.groom.parents);
    setVal('wed-groom-ig', p.groom.instagram);
    setVal('wed-bride-nick', p.bride.nickname);
    setVal('wed-bride-full', p.bride.full_name);
    setVal('wed-bride-parents', p.bride.parents);
    setVal('wed-bride-ig', p.bride.instagram);
    setVal('wed-quote', p.greeting_quote);
    setVal('wed-closing', p.closing_note);

    setVal('wed-akad-label', p.akad.label);
    setVal('wed-akad-date', p.akad.date);
    setVal('wed-akad-time', p.akad.time);
    setVal('wed-akad-tz', p.akad.timezone || 'WIB');
    setVal('wed-akad-venue', p.akad.venue);
    setVal('wed-akad-addr', p.akad.address);
    setVal('wed-akad-maps', p.akad.maps_url);

    setChk('wed-res-enabled', p.resepsi.enabled !== false);
    setVal('wed-res-label', p.resepsi.label);
    setVal('wed-res-date', p.resepsi.date);
    setVal('wed-res-time', p.resepsi.time);
    setVal('wed-res-tz', p.resepsi.timezone || 'WIB');
    setVal('wed-res-venue', p.resepsi.venue);
    setVal('wed-res-addr', p.resepsi.address);
    setVal('wed-res-maps', p.resepsi.maps_url);

    setVal('wed-dress-code', p.dress_code);
    setVal('wed-live-url', p.live_stream_url);
    setVal('wed-music-preset', p.music_preset);
    setVal('wed-music-url', p.music_url);

    renderStoryEditor();
    renderGiftEditor();
    renderGalleryThumbs();
    updateShareUrl();
  }

  function readFormIntoDraft() {
    var d = state.draft;
    var p = d.payload;
    d.slug = getVal('wed-slug-input').toLowerCase().replace(/[^a-z0-9\-]/g, '');
    p.bg_color = getVal('wed-bg-color') || p.bg_color;
    p.surface_color = getVal('wed-surface-color') || p.surface_color;
    p.accent_color = getVal('wed-accent-color') || p.accent_color;
    p.accent_2_color = getVal('wed-accent2-color') || p.accent_2_color;
    p.font_pair = getVal('wed-font-pair') || 'classic-serif';
    p.title = getVal('wed-title');
    p.cover_subtitle = getVal('wed-cover-subtitle');
    p.sections = {
      story: getChk('wed-sec-story'),
      gallery: getChk('wed-sec-gallery'),
      gift: getChk('wed-sec-gift'),
      rsvp: getChk('wed-sec-rsvp'),
      camera: getChk('wed-sec-camera')
    };
    p.hide_branding = getChk('wed-hide-branding') && !!state.limits.hide_branding;

    p.groom.nickname = getVal('wed-groom-nick');
    p.groom.full_name = getVal('wed-groom-full');
    p.groom.parents = getVal('wed-groom-parents');
    p.groom.instagram = getVal('wed-groom-ig');
    p.bride.nickname = getVal('wed-bride-nick');
    p.bride.full_name = getVal('wed-bride-full');
    p.bride.parents = getVal('wed-bride-parents');
    p.bride.instagram = getVal('wed-bride-ig');
    p.greeting_quote = getVal('wed-quote');
    p.closing_note = getVal('wed-closing');

    p.akad.label = getVal('wed-akad-label');
    p.akad.date = getVal('wed-akad-date');
    p.akad.time = getVal('wed-akad-time');
    p.akad.timezone = getVal('wed-akad-tz') || 'WIB';
    p.akad.venue = getVal('wed-akad-venue');
    p.akad.address = getVal('wed-akad-addr');
    p.akad.maps_url = getVal('wed-akad-maps');

    p.resepsi.enabled = getChk('wed-res-enabled');
    p.resepsi.label = getVal('wed-res-label');
    p.resepsi.date = getVal('wed-res-date');
    p.resepsi.time = getVal('wed-res-time');
    p.resepsi.timezone = getVal('wed-res-tz') || 'WIB';
    p.resepsi.venue = getVal('wed-res-venue');
    p.resepsi.address = getVal('wed-res-addr');
    p.resepsi.maps_url = getVal('wed-res-maps');

    p.dress_code = getVal('wed-dress-code');
    p.live_stream_url = getVal('wed-live-url');
    p.music_preset = getVal('wed-music-preset') || 'soft-piano';
    p.music_url = getVal('wed-music-url');
  }

  function renderLivePreview() {
    var p = state.draft.payload;
    var box = el('wed-live-preview');
    if (!box) return;
    box.style.backgroundColor = p.bg_color;
    box.style.color = p.text_color || '#331e12';
    box.style.fontFamily = p.font_pair === 'modern-sans'
      ? "'Plus Jakarta Sans', system-ui, sans-serif"
      : "Georgia, 'Times New Roman', serif";

    var gN = p.groom.nickname || 'Raka';
    var bN = p.bride.nickname || 'Nadia';
    var mono = el('prev-monogram');
    if (mono) {
      mono.textContent = (gN[0] || 'R').toUpperCase() + ' & ' + (bN[0] || 'N').toUpperCase();
      mono.style.borderColor = p.accent_2_color;
      mono.style.color = p.accent_color;
    }
    var pt = el('prev-title');
    if (pt) { pt.textContent = p.title || 'The Wedding Of'; pt.style.color = p.accent_color; }
    var pc = el('prev-couple');
    if (pc) pc.textContent = gN + ' & ' + bN;
    var ps = el('prev-sub');
    if (ps) ps.textContent = p.cover_subtitle || '';

    var cw = el('prev-cover-wrap');
    var ci = el('prev-cover-img');
    if (cw && ci) {
      if (p.cover_photo) {
        ci.src = p.cover_photo;
        cw.classList.remove('hidden');
        cw.style.borderColor = p.accent_2_color;
      } else {
        cw.classList.add('hidden');
      }
    }

    var ec = el('prev-event-card');
    if (ec) {
      ec.style.backgroundColor = p.surface_color;
      ec.style.borderColor = p.accent_2_color;
    }
    var elLbl = el('prev-ev-label');
    if (elLbl) { elLbl.textContent = p.akad.label || 'Akad Nikah'; elLbl.style.color = p.accent_color; }
    var elDate = el('prev-ev-date');
    if (elDate) elDate.textContent = p.akad.date || '';
    var elTime = el('prev-ev-time');
    if (elTime) { elTime.textContent = p.akad.time ? (p.akad.time + ' ' + (p.akad.timezone || 'WIB')) : ''; elTime.style.color = p.accent_color; }
    var elVenue = el('prev-ev-venue');
    if (elVenue) elVenue.textContent = p.akad.venue || '';
    var elAddr = el('prev-ev-addr');
    if (elAddr) elAddr.textContent = p.akad.address || '';

    var pq = el('prev-quote');
    if (pq) pq.textContent = p.greeting_quote ? ('"' + p.greeting_quote.slice(0, 140) + (p.greeting_quote.length > 140 ? '...' : '') + '"') : '';

    var badges = el('prev-badges');
    if (badges) {
      badges.textContent = '';
      var activeLabels = [];
      if (p.sections.story) activeLabels.push('Story');
      if (p.sections.gallery) activeLabels.push('Galeri');
      if (p.sections.rsvp) activeLabels.push('RSVP');
      if (p.sections.camera) activeLabels.push(IS_ID ? 'Kamera Tamu' : 'Guest Cam');
      activeLabels.forEach(function (lbl) {
        var sp = document.createElement('span');
        sp.className = 'px-2.5 py-0.5 rounded-full border';
        sp.style.borderColor = p.accent_2_color;
        sp.style.color = p.accent_color;
        sp.textContent = lbl;
        badges.appendChild(sp);
      });
    }

    var gc = el('prev-gift-card');
    var gt = el('prev-gift-text');
    if (gc && gt) {
      var firstGift = (p.digital_gift || [])[0];
      if (p.sections.gift && firstGift && firstGift.account_number) {
        gc.classList.remove('hidden');
        gc.style.backgroundColor = p.surface_color;
        gc.style.borderColor = p.accent_2_color;
        gt.textContent = (firstGift.bank || 'Bank') + ' • ' + firstGift.account_number;
      } else {
        gc.classList.add('hidden');
      }
    }

    var pb = el('prev-brand');
    if (pb) pb.classList.toggle('hidden', !!p.hide_branding);
  }

  function updateShareUrl() {
    var slug = state.draft.slug || 'raka-nadia';
    var url = window.location.origin + '/teknotools/u/' + slug + '/';
    setVal('wed-live-link-out', url);
    var openBtn = el('wed-open-live-btn');
    if (openBtn) openBtn.href = url;
    var qrCanvas = el('wed-qr-canvas');
    if (qrCanvas && window.QRCode && typeof window.QRCode.toCanvas === 'function') {
      window.QRCode.toCanvas(qrCanvas, url, { width: 132, margin: 1 }, function () {});
    }
  }

  function renderOwnedDropdown() {
    var sel = el('wed-owned-select');
    if (!sel) return;
    if (!state.invitations.length) {
      sel.classList.add('hidden');
      return;
    }
    sel.classList.remove('hidden');
    sel.textContent = '';
    state.invitations.forEach(function (inv) {
      var opt = document.createElement('option');
      opt.value = inv.slug;
      opt.textContent = inv.slug + ' (' + inv.groom_name + ' & ' + inv.bride_name + ')';
      if (inv.slug === state.draft.slug) opt.selected = true;
      sel.appendChild(opt);
    });
  }

  function loadBootstrap() {
    return fetch(API + '?action=bootstrap', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d || !d.ok) return;
        state.token = d.token || '';
        state.user = d.user || null;
        if (d.limits) state.limits = d.limits;
        state.invitations = Array.isArray(d.invitations) ? d.invitations : [];
        var badge = el('wed-plan-badge');
        if (badge) {
          badge.textContent = state.limits.is_pro
            ? (IS_ID ? 'Pro Aktif: 10 Undangan • 24 Galeri • 40 Kamera' : 'Pro Active: 10 Invites • 24 Gallery • 40 Camera')
            : (IS_ID ? 'Gratis: 1 Undangan Aktif • 6 Galeri • 10 Kamera Tamu' : 'Free: 1 Active Invite • 6 Gallery • 10 Guest Camera');
        }
        var hideBrandChk = el('wed-hide-branding');
        if (hideBrandChk) hideBrandChk.disabled = !state.limits.hide_branding;
        renderOwnedDropdown();
        renderGalleryThumbs();
      })
      .catch(function () {});
  }

  function loadManageData(slug) {
    if (!state.user || !slug) return;
    fetch(API + '?action=manage&slug=' + encodeURIComponent(slug), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d || !d.ok) return;
        if (d.token) state.token = d.token;
        renderModeration(d.rsvps || [], d.rsvp_summary || {}, d.camera_photos || []);
      })
      .catch(function () {});
  }

  function renderModeration(rsvps, summary, photos) {
    var stats = el('wed-manage-stats');
    if (stats) {
      stats.textContent = '';
      [
        [IS_ID ? 'Hadir' : 'Attending', summary.attending || 0],
        [IS_ID ? 'Ragu' : 'Maybe', summary.maybe || 0],
        [IS_ID ? 'Foto Tamu' : 'Photos', photos.length || 0]
      ].forEach(function (pair) {
        var card = document.createElement('div');
        card.className = 'rounded-xl border border-slate-200 dark:border-slate-700 p-2';
        var num = document.createElement('p');
        num.className = 'text-lg font-extrabold text-brand-600 dark:text-brand-400';
        num.textContent = String(pair[1]);
        var lbl = document.createElement('p');
        lbl.className = 'text-[11px] text-slate-500';
        lbl.textContent = pair[0];
        card.appendChild(num);
        card.appendChild(lbl);
        stats.appendChild(card);
      });
    }

    var rBox = el('wed-manage-rsvps');
    if (rBox) {
      rBox.textContent = '';
      rsvps.forEach(function (rv) {
        var row = document.createElement('div');
        row.className = 'flex items-start justify-between gap-2 rounded-xl border border-slate-200 dark:border-slate-700 p-2.5 text-xs';
        var left = document.createElement('div');
        var nm = document.createElement('p');
        nm.className = 'font-bold text-slate-900 dark:text-white';
        nm.textContent = rv.guest_name + ' (' + rv.attendance + ')';
        var msg = document.createElement('p');
        msg.className = 'text-slate-600 dark:text-slate-300';
        msg.textContent = rv.message || '';
        left.appendChild(nm);
        left.appendChild(msg);
        var del = document.createElement('button');
        del.type = 'button'; del.className = 'text-red-600 font-bold px-2'; del.textContent = '×';
        del.addEventListener('click', function () {
          postApi('delete_rsvp', { rsvp_id: rv.id }).then(function (res) {
            if (res && res.ok) renderModeration(res.rsvps || [], res.rsvp_summary || {}, photos);
          });
        });
        row.appendChild(left);
        row.appendChild(del);
        rBox.appendChild(row);
      });
    }

    var pBox = el('wed-manage-photos');
    if (pBox) {
      pBox.textContent = '';
      photos.forEach(function (ph) {
        var wrap = document.createElement('div');
        wrap.className = 'relative rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 aspect-square';
        var img = document.createElement('img');
        img.src = ph.photo_path; img.alt = ph.caption || 'Guest photo'; img.className = 'w-full h-full object-cover';
        var del = document.createElement('button');
        del.type = 'button';
        del.className = 'absolute top-1 right-1 w-6 h-6 rounded-full bg-red-600 text-white text-xs font-bold';
        del.textContent = '×';
        del.addEventListener('click', function () {
          postApi('delete_photo', { photo_id: ph.id }).then(function (res) {
            if (res && res.ok) renderModeration(rsvps, summary, res.camera_photos || []);
          });
        });
        wrap.appendChild(img);
        wrap.appendChild(del);
        pBox.appendChild(wrap);
      });
    }
  }

  function postApi(action, body) {
    return fetch(API + '?action=' + encodeURIComponent(action), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-TKT-TOKEN': state.token },
      body: JSON.stringify(Object.assign({ action: action }, body || {}))
    }).then(function (r) {
      return r.json().then(function (d) {
        if (d && d.token) state.token = d.token;
        d._status = r.status;
        return d;
      });
    });
  }

  function publishInvitation() {
    readFormIntoDraft();
    saveDraftToStorage();
    var btn = el('wed-publish-btn');
    if (btn) btn.disabled = true;

    postApi('save', { slug: state.draft.slug, payload: state.draft.payload })
      .then(function (res) {
        if (!res || !res.ok) {
          if (res && res._status === 401 && window.TktAuthModal) {
            window.TktAuthModal.open({
              kind: 'auth',
              authMode: 'register',
              sourceTool: 'wedding-invitation-maker',
              reason: 'wedding_publish',
              title: IS_ID ? 'Daftar Gratis untuk Menerbitkan Undangan' : 'Sign Up Free to Publish Your Invite',
              desc: IS_ID ? 'Dapatkan 1 tautan undangan digital aktif gratis selamanya (bebas iklan & noindex).' : 'Claim 1 free live digital wedding invitation URL (ad-free & noindex).',
              onSuccess: function () {
                loadBootstrap().then(publishInvitation);
              }
            });
            return;
          }
          if (res && res._status === 402 && window.TktAuthModal) {
            window.TktAuthModal.open({
              kind: 'waitlist',
              planCode: 'pro_monthly',
              sourceTool: 'wedding-invitation-maker',
              title: IS_ID ? 'Upgrade ke Pro untuk Lebih Banyak Undangan' : 'Upgrade to Pro for More Invitations',
              desc: res.error || ''
            });
            return;
          }
          showAlert((res && res.error) || (IS_ID ? 'Gagal menerbitkan undangan.' : 'Failed to publish invitation.'), 'error');
          return;
        }
        state.publishedSlug = res.invitation.slug;
        state.draft.slug = res.invitation.slug;
        state.draft.payload = res.invitation.payload;
        if (Array.isArray(res.invitations)) state.invitations = res.invitations;
        renderOwnedDropdown();
        updateShareUrl();
        renderLivePreview();
        saveDraftToStorage();
        showAlert((IS_ID ? 'Undangan berhasil diterbitkan! Tautan live: ' : 'Invitation published! Live link: ') + res.invitation.abs_url, 'ok');
        if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { tool_id: 'wedding-invitation-maker', slug: res.invitation.slug });
        loadManageData(res.invitation.slug);
      })
      .catch(function () { showAlert(IS_ID ? 'Koneksi gagal.' : 'Network error.', 'error'); })
      .finally(function () { if (btn) btn.disabled = false; });
  }

  function resizeAndUpload(file, slot) {
    if (!file) return;
    if (!state.user) {
      showAlert(IS_ID ? 'Silakan klik Terbitkan Undangan (login gratis) terlebih dahulu sebelum mengunggah foto.' : 'Please click Publish Invitation (free sign-in) before uploading photos.', 'error');
      return;
    }
    var reader = new FileReader();
    reader.onload = function () {
      var img = new Image();
      img.onload = function () {
        var maxSide = (slot === 'groom' || slot === 'bride') ? 800 : 1280;
        var scale = Math.min(1, maxSide / Math.max(img.width, img.height));
        var c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(img.width * scale));
        c.height = Math.max(1, Math.round(img.height * scale));
        var ctx = c.getContext('2d');
        ctx.drawImage(img, 0, 0, c.width, c.height);
        var dataUrl = c.toDataURL('image/webp', 0.84);
        if (!dataUrl || dataUrl.indexOf('data:image/webp') !== 0) dataUrl = c.toDataURL('image/jpeg', 0.85);

        postApi('upload_image', { slug: state.draft.slug, slot: slot, image_data: dataUrl })
          .then(function (res) {
            if (!res || !res.ok) {
              if (res && res._status === 402 && window.TktAuthModal) {
                window.TktAuthModal.open({ kind: 'waitlist', planCode: 'pro_monthly', sourceTool: 'wedding-invitation-maker', desc: res.error || '' });
                return;
              }
              showAlert((res && res.error) || (IS_ID ? 'Gagal mengunggah foto.' : 'Upload failed.'), 'error');
              return;
            }
            if (res.invitation && res.invitation.payload) {
              state.draft.payload = res.invitation.payload;
              renderGalleryThumbs();
              renderLivePreview();
              saveDraftToStorage();
            }
            showAlert(IS_ID ? 'Foto berhasil dioptimasi WebP & disimpan.' : 'Photo optimized to WebP and saved.', 'ok');
          })
          .catch(function () { showAlert(IS_ID ? 'Koneksi gagal saat upload.' : 'Upload network error.', 'error'); });
      };
      img.src = String(reader.result || '');
    };
    reader.readAsDataURL(file);
  }

  // Bind Tabs
  root.querySelectorAll('[data-wed-tab]').forEach(function (tabBtn) {
    tabBtn.addEventListener('click', function () {
      var target = tabBtn.getAttribute('data-wed-tab');
      root.querySelectorAll('[data-wed-tab]').forEach(function (b) {
        var on = b === tabBtn;
        b.setAttribute('aria-selected', on ? 'true' : 'false');
        b.className = on
          ? 'px-3 py-2 rounded-xl text-xs font-bold bg-brand-600 text-white whitespace-nowrap'
          : 'px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 whitespace-nowrap';
      });
      root.querySelectorAll('[data-wed-panel]').forEach(function (pn) {
        pn.classList.toggle('hidden', pn.getAttribute('data-wed-panel') !== target);
      });
      if (target === 'share') {
        updateShareUrl();
        loadManageData(state.draft.slug);
      }
    });
  });

  // Live Input Sync
  root.querySelectorAll('input, textarea, select').forEach(function (inp) {
    if (inp.type === 'file' || inp.id === 'wed-owned-select' || inp.id === 'wed-guest-names') return;
    inp.addEventListener('input', function () {
      readFormIntoDraft();
      renderLivePreview();
      updateShareUrl();
      saveDraftToStorage();
    });
    inp.addEventListener('change', function () {
      readFormIntoDraft();
      renderLivePreview();
      updateShareUrl();
      saveDraftToStorage();
    });
  });

  var addStoryBtn = el('wed-add-story');
  if (addStoryBtn) {
    addStoryBtn.addEventListener('click', function () {
      if ((state.draft.payload.love_story || []).length >= 6) return;
      state.draft.payload.love_story.push({ year: '', title: '', desc: '' });
      renderStoryEditor();
      saveDraftToStorage();
    });
  }
  var addGiftBtn = el('wed-add-gift');
  if (addGiftBtn) {
    addGiftBtn.addEventListener('click', function () {
      if ((state.draft.payload.digital_gift || []).length >= 4) return;
      state.draft.payload.digital_gift.push({ bank: '', account_number: '', account_name: '' });
      renderGiftEditor();
      saveDraftToStorage();
    });
  }

  root.querySelectorAll('[data-wed-upload]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var f = inp.files && inp.files[0];
      resizeAndUpload(f, inp.getAttribute('data-wed-upload') || 'gallery');
      inp.value = '';
    });
  });

  var pubBtn = el('wed-publish-btn');
  if (pubBtn) pubBtn.addEventListener('click', publishInvitation);

  var sampleBtn = el('wed-load-sample-btn');
  if (sampleBtn) {
    sampleBtn.addEventListener('click', function () {
      state.draft = defaultSample();
      syncFormFromDraft();
      renderThemeGrid();
      renderLivePreview();
      saveDraftToStorage();
      showAlert(IS_ID ? 'Contoh undangan Raka & Nadia dimuat.' : 'Sample invitation loaded.', 'ok');
    });
  }

  var ownedSel = el('wed-owned-select');
  if (ownedSel) {
    ownedSel.addEventListener('change', function () {
      var found = state.invitations.find(function (i) { return i.slug === ownedSel.value; });
      if (found) {
        state.draft = { slug: found.slug, payload: found.payload };
        syncFormFromDraft();
        renderThemeGrid();
        renderLivePreview();
        loadManageData(found.slug);
      }
    });
  }

  var copyLiveBtn = el('wed-copy-live-btn');
  if (copyLiveBtn) {
    copyLiveBtn.addEventListener('click', function () {
      if (window.TktUI) window.TktUI.copyText(getVal('wed-live-link-out'));
    });
  }

  var dlQrBtn = el('wed-dl-qr-btn');
  if (dlQrBtn) {
    dlQrBtn.addEventListener('click', function () {
      var c = el('wed-qr-canvas');
      if (!c) return;
      var a = document.createElement('a');
      a.href = c.toDataURL('image/png');
      a.download = 'qr-undangan-' + (state.draft.slug || 'wedding') + '.png';
      a.click();
    });
  }

  var genGuestsBtn = el('wed-gen-guests-btn');
  if (genGuestsBtn) {
    genGuestsBtn.addEventListener('click', function () {
      var out = el('wed-guest-links-out');
      if (!out) return;
      out.textContent = '';
      var lines = getVal('wed-guest-names').split(/\r?\n/).map(function (l) { return l.trim(); }).filter(Boolean).slice(0, 50);
      var base = window.location.origin + '/teknotools/u/' + (state.draft.slug || 'raka-nadia') + '/';
      var couple = (state.draft.payload.groom.nickname || 'Raka') + ' & ' + (state.draft.payload.bride.nickname || 'Nadia');
      lines.forEach(function (name) {
        var personalUrl = base + '?to=' + encodeURIComponent(name);
        var waMsg = (IS_ID ? 'Kepada Yth. ' : 'Dear ') + name + ',\n'
          + (IS_ID ? 'Dengan penuh kebahagiaan kami mengundang Anda ke pernikahan ' : 'We warmly invite you to the wedding of ')
          + couple + ':\n' + personalUrl;
        var row = document.createElement('div');
        row.className = 'flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 dark:border-slate-700 p-2.5 text-xs';
        var nm = document.createElement('span');
        nm.className = 'font-bold text-slate-800 dark:text-slate-100 truncate';
        nm.textContent = name;
        var actions = document.createElement('div');
        actions.className = 'flex items-center gap-1.5';
        var cpBtn = document.createElement('button');
        cpBtn.type = 'button'; cpBtn.className = 'tkt-btn-secondary min-h-[30px] px-2.5 py-1 text-[11px]'; cpBtn.textContent = IS_ID ? 'Salin Link' : 'Copy';
        cpBtn.addEventListener('click', function () { if (window.TktUI) window.TktUI.copyText(personalUrl); });
        var waA = document.createElement('a');
        waA.href = 'https://wa.me/?text=' + encodeURIComponent(waMsg);
        waA.target = '_blank'; waA.rel = 'noopener noreferrer';
        waA.className = 'inline-flex items-center min-h-[30px] px-2.5 py-1 rounded-xl bg-emerald-600 text-white text-[11px] font-bold';
        waA.textContent = 'WhatsApp';
        actions.appendChild(cpBtn);
        actions.appendChild(waA);
        row.appendChild(nm);
        row.appendChild(actions);
        out.appendChild(row);
      });
    });
  }

  var refManageBtn = el('wed-refresh-manage-btn');
  if (refManageBtn) refManageBtn.addEventListener('click', function () { loadManageData(state.draft.slug); });

  var delArm = false;
  var delBtn = el('wed-delete-inv-btn');
  if (delBtn) {
    delBtn.addEventListener('click', function () {
      if (!delArm) {
        delArm = true;
        delBtn.textContent = IS_ID ? 'Klik Lagi untuk Hapus Permanen' : 'Click Again to Confirm Delete';
        setTimeout(function () {
          delArm = false;
          delBtn.textContent = IS_ID ? 'Hapus Undangan' : 'Delete Invitation';
        }, 4000);
        return;
      }
      delArm = false;
      postApi('delete_invitation', { slug: state.draft.slug }).then(function (res) {
        if (!res || !res.ok) {
          showAlert((res && res.error) || (IS_ID ? 'Gagal menghapus undangan.' : 'Delete failed.'), 'error');
          return;
        }
        state.invitations = res.invitations || [];
        renderOwnedDropdown();
        showAlert(IS_ID ? 'Undangan beserta fotonya telah dihapus permanen.' : 'Invitation and photos permanently deleted.', 'ok');
      });
    });
  }

  // Init
  loadDraftFromStorage();
  syncFormFromDraft();
  renderThemeGrid();
  renderLivePreview();
  loadBootstrap();
})();
