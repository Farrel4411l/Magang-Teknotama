// ====================================================================
// APP.JS - Controller UI, Tap-to-Move, Timer, 3 Mode & Portal Bridge
// ====================================================================

(function() {
  'use strict';

  const STATS_KEY = 'teknogames_tekno_chess_stats';
  const FILES = 'abcdefgh';

  const TEXTS = {
    id: {
      hudSub: 'Papan Taktis',
      menuDesc: 'Catur taktis klasik: lawan AI 3 level, duel 2 pemain lokal, atau tanding online dengan kode room 6 digit.',
      statWin: 'Menang AI', statDraw: 'Seri', statLose: 'Kalah',
      modeAi: 'Vs AI', modeLocal: '2P Lokal', modeOnline: 'Online 6 Digit',
      lblDiff: 'Tingkat Kesulitan', diffEasy: 'Mudah', diffMed: 'Taktis', diffHard: 'Master',
      lblColor: 'Pilih Warna', lblHostColor: 'Warna Host', colorWhite: 'Putih', colorBlack: 'Hitam', colorRandom: 'Acak',
      lblTime: 'Kontrol Waktu', timeNone: 'Tanpa Timer', timeBlitz: 'Kilat 3m', timeRapid: 'Cepat 10m',
      btnStartAi: 'Mulai Lawan AI', btnStartLocal: 'Mulai 2 Pemain Lokal',
      lblAutoFlip: 'Auto-Flip Papan (Putar 180 derajat tiap giliran)',
      lblName: 'Nama Pemain', placeholderName: 'Contoh: Grandmaster', createRoomTitle: 'Buat Room Baru', joinRoomTitle: 'Gabung Room',
      lblRoomCode: 'Kode Room (6 Angka)', btnCreateRoom: 'Buat Kode 6 Digit', btnJoinRoom: 'Gabung Pertandingan',
      waitingOpponent: 'MENUNGGU LAWAN', shareRoomCode: 'Bagikan Kode Room 6 Digit',
      btnCopy: 'Salin', btnCancelRoom: 'Batalkan Room',
      btnAccept: 'Terima', btnDecline: 'Tolak', aiThinking: 'AI berpikir...',
      lblTurn: 'Giliran', btnUndo: 'Urungkan', btnFlip: 'Putar', btnOfferDraw: 'Tawar Seri',
      btnResign: 'Menyerah', lblMoveHistory: 'Riwayat Langkah', lblRoomChat: 'Obrolan Room',
      titleSound: 'Suara', titleBackMenu: 'Keluar ke Menu',
      promoTitle: 'Pilih Promosi Pion', btnCancel: 'Batal', btnConfirm: 'Ya, Lanjutkan',
      btnPlayAgain: 'Main Lagi', btnMainMenu: 'Menu Utama',
      whiteTurn: 'Putih Melangkah', blackTurn: 'Hitam Melangkah',
      checkLabel: 'SKAK!', whiteWins: 'Putih Menang', blackWins: 'Hitam Menang', drawResult: 'Hasil Seri',
      reason_checkmate: 'Skakmat', reason_stalemate: 'Seri Pat (Stalemate)',
      reason_insufficient: 'Materi Tidak Cukup', reason_fifty_move: 'Aturan 50 Langkah',
      reason_threefold: 'Pengulangan 3 Kali', reason_timeout: 'Kehabisan Waktu',
      reason_resign: 'Lawan Menyerah', reason_agreement: 'Seri Disepakati',
      reason_disconnect: 'Lawan Keluar Room'
    },
    en: {
      hudSub: 'Tactical Board',
      menuDesc: 'Classic tactical chess: challenge 3 AI levels, play 2-player pass-and-play, or duel online with a 6-digit room code.',
      statWin: 'AI Wins', statDraw: 'Draws', statLose: 'Losses',
      modeAi: 'Vs AI', modeLocal: '2P Local', modeOnline: 'Online 6-Digit',
      lblDiff: 'Difficulty', diffEasy: 'Easy', diffMed: 'Tactical', diffHard: 'Master',
      lblColor: 'Choose Side', lblHostColor: 'Host Side', colorWhite: 'White', colorBlack: 'Black', colorRandom: 'Random',
      lblTime: 'Time Control', timeNone: 'No Timer', timeBlitz: 'Blitz 3m', timeRapid: 'Rapid 10m',
      btnStartAi: 'Start Vs AI', btnStartLocal: 'Start 2P Local',
      lblAutoFlip: 'Auto-Flip Board (Rotate 180 deg each turn)',
      lblName: 'Player Name', placeholderName: 'Example: Grandmaster', createRoomTitle: 'Create New Room', joinRoomTitle: 'Join Room',
      lblRoomCode: 'Room Code (6 Digits)', btnCreateRoom: 'Create 6-Digit Code', btnJoinRoom: 'Join Match',
      waitingOpponent: 'WAITING FOR OPPONENT', shareRoomCode: 'Share 6-Digit Room Code',
      btnCopy: 'Copy', btnCancelRoom: 'Cancel Room',
      btnAccept: 'Accept', btnDecline: 'Decline', aiThinking: 'AI thinking...',
      lblTurn: 'Turn', btnUndo: 'Undo', btnFlip: 'Flip', btnOfferDraw: 'Offer Draw',
      btnResign: 'Resign', lblMoveHistory: 'Move History', lblRoomChat: 'Room Chat',
      titleSound: 'Sound', titleBackMenu: 'Exit to Menu',
      promoTitle: 'Promote Pawn', btnCancel: 'Cancel', btnConfirm: 'Confirm',
      btnPlayAgain: 'Play Again', btnMainMenu: 'Main Menu',
      whiteTurn: 'White to Move', blackTurn: 'Black to Move',
      checkLabel: 'CHECK!', whiteWins: 'White Wins', blackWins: 'Black Wins', drawResult: 'Draw',
      reason_checkmate: 'Checkmate', reason_stalemate: 'Stalemate',
      reason_insufficient: 'Insufficient Material', reason_fifty_move: '50-Move Rule',
      reason_threefold: 'Threefold Repetition', reason_timeout: 'Time Out',
      reason_resign: 'Resignation', reason_agreement: 'Draw by Agreement',
      reason_disconnect: 'Opponent Left Room'
    }
  };

  let lang = 'id';
  try {
    const savedLang = localStorage.getItem('teknogame-lang');
    if (savedLang === 'en' || savedLang === 'id') lang = savedLang;
  } catch (e) {}

  function t(key) {
    return (TEXTS[lang] && TEXTS[lang][key]) || TEXTS.id[key] || key;
  }

  // State permainan aktif
  const engine = new window.ChessEngine();
  let mode = 'ai'; // 'ai' | 'local' | 'online'
  let aiDiff = 'medium';
  let aiColorPref = 'w';
  let aiTimeSec = 0;
  let localTimeSec = 0;
  let onlineColorPref = 'w';
  let onlineTimeSec = 0;

  let playerColor = 'w'; // sisi pemain di mode AI / Online
  let flipped = false;
  let selectedSq = -1;
  let legalTargets = [];
  let pendingPromo = null;
  let gameOver = false;
  let aiBusy = false;
  let aiTimerId = null;

  // Chess clock state
  let timeControlSec = 0;
  let whiteTimeMs = 0;
  let blackTimeMs = 0;
  let lastTickAt = 0;
  let clockInterval = null;

  // Online state
  let onlineRoomState = null;
  let unreadChat = 0;
  let lastSyncedMoveCount = -1;
  let confirmCallback = null;
  let toastTimer = null;

  const $ = (id) => document.getElementById(id);

  function loadStats() {
    try {
      const raw = localStorage.getItem(STATS_KEY);
      const parsed = raw ? JSON.parse(raw) : {};
      return {
        wins: Number(parsed.wins) || 0,
        losses: Number(parsed.losses) || 0,
        draws: Number(parsed.draws) || 0
      };
    } catch (e) {
      return { wins: 0, losses: 0, draws: 0 };
    }
  }

  function saveAiStat(outcome) {
    const st = loadStats();
    if (outcome === 'win') st.wins++;
    else if (outcome === 'lose') st.losses++;
    else st.draws++;
    try {
      localStorage.setItem(STATS_KEY, JSON.stringify(st));
    } catch (e) {}
    renderStats();
    return st;
  }

  function renderStats() {
    const st = loadStats();
    $('statWins').textContent = String(st.wins);
    $('statDraws').textContent = String(st.draws);
    $('statLosses').textContent = String(st.losses);
  }

  function notifyPortalGameOver(score) {
    try {
      window.parent.postMessage({ type: 'GAME_OVER', slug: 'tekno-chess', score: Number(score) || 0 }, '*');
    } catch (e) {}
  }

  function showToast(msg) {
    const el = $('toastBox');
    el.textContent = msg;
    el.classList.remove('hidden');
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.add('hidden'), 2600);
  }

  function openConfirm(title, message, onYes) {
    $('confirmTitle').textContent = title;
    $('confirmMessage').textContent = message;
    confirmCallback = onYes;
    $('confirmModal').classList.remove('hidden');
  }

  function closeConfirm() {
    confirmCallback = null;
    $('confirmModal').classList.add('hidden');
  }

  function hydrateIcons() {
    $('brandIcon').innerHTML = window.TeknoChessSVG.piece('wN');
    $('resultIcon').innerHTML = window.TeknoChessSVG.icon('trophy');
    document.querySelectorAll('[data-icon]').forEach((el) => {
      el.innerHTML = window.TeknoChessSVG.icon(el.getAttribute('data-icon'));
    });
    updateSoundIcon();
  }

  function updateSoundIcon() {
    $('soundIconWrap').innerHTML = window.TeknoChessSVG.icon(
      window.TeknoChessAudio.isMuted() ? 'soundOff' : 'soundOn'
    );
  }

  function getDiffLabel(diffVal) {
    if (diffVal === 'easy') return t('diffEasy');
    if (diffVal === 'hard') return t('diffHard');
    return t('diffMed');
  }

  function applyI18n() {
    document.documentElement.lang = lang;
    $('menuDesc').textContent = t('menuDesc');
    document.querySelectorAll('[data-i18n]').forEach((el) => {
      el.textContent = t(el.getAttribute('data-i18n'));
    });
    const nameInput = $('inputPlayerName');
    if (nameInput) nameInput.placeholder = t('placeholderName');
    const btnSound = $('btnSoundToggle');
    if (btnSound) btnSound.title = t('titleSound');
    const btnBack = $('btnBackMenu');
    if (btnBack) btnBack.title = t('titleBackMenu');
    if (!$('gameView').classList.contains('hidden')) {
      if (mode === 'ai') $('hudModeLabel').textContent = `${t('modeAi')} - ${getDiffLabel(aiDiff)}`;
      else if (mode === 'local') $('hudModeLabel').textContent = t('modeLocal');
      renderStatus();
    } else if ($('lobbyView').classList.contains('hidden')) {
      $('hudModeLabel').textContent = t('hudSub');
    }
  }

  function showView(viewName) {
    $('menuView').classList.toggle('hidden', viewName !== 'menu');
    $('lobbyView').classList.toggle('hidden', viewName !== 'lobby');
    $('gameView').classList.toggle('hidden', viewName !== 'game');
    $('btnBackMenu').classList.toggle('hidden', viewName === 'menu');
    $('btnChatToggle').classList.toggle('hidden', !(viewName === 'game' && mode === 'online'));
    if (viewName !== 'game') {
      $('chatPanel').classList.add('hidden');
    }
  }

  function formatClock(ms) {
    if (timeControlSec <= 0) return '--:--';
    const totalSec = Math.max(0, Math.ceil(ms / 1000));
    const m = Math.floor(totalSec / 60);
    const s = totalSec % 60;
    return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
  }

  function stopClock() {
    if (clockInterval) {
      clearInterval(clockInterval);
      clockInterval = null;
    }
  }

  function startClock() {
    stopClock();
    if (timeControlSec <= 0) {
      renderClocks();
      return;
    }
    lastTickAt = Date.now();
    clockInterval = setInterval(() => {
      if (gameOver) { stopClock(); return; }
      const now = Date.now();
      const dt = now - lastTickAt;
      lastTickAt = now;

      if (engine.turn === 'w') {
        whiteTimeMs = Math.max(0, whiteTimeMs - dt);
        if (whiteTimeMs <= 0) {
          handleTimeout('w');
          return;
        }
      } else {
        blackTimeMs = Math.max(0, blackTimeMs - dt);
        if (blackTimeMs <= 0) {
          handleTimeout('b');
          return;
        }
      }
      renderClocks();
    }, 100);
  }

  function handleTimeout(loserColor) {
    if (gameOver) return;
    stopClock();
    if (mode === 'online') {
      window.ChessOnline.reportTimeout(loserColor);
      return;
    }
    finishMatch(loserColor === 'w' ? 'b' : 'w', 'timeout');
  }

  function renderClocks() {
    const topColor = flipped ? 'w' : 'b';
    const botColor = flipped ? 'b' : 'w';
    const topMs = topColor === 'w' ? whiteTimeMs : blackTimeMs;
    const botMs = botColor === 'w' ? whiteTimeMs : blackTimeMs;

    $('topClockText').textContent = formatClock(topMs);
    $('bottomClockText').textContent = formatClock(botMs);
    $('topClock').classList.toggle('low-time', timeControlSec > 0 && topMs > 0 && topMs <= 20000);
    $('bottomClock').classList.toggle('low-time', timeControlSec > 0 && botMs > 0 && botMs <= 20000);
  }

  function renderPlayerBars() {
    const topColor = flipped ? 'w' : 'b';
    const botColor = flipped ? 'b' : 'w';

    let whiteLabel = t('colorWhite');
    let blackLabel = t('colorBlack');

    if (mode === 'ai') {
      const diffLabel = aiDiff === 'easy' ? t('diffEasy') : (aiDiff === 'hard' ? t('diffHard') : t('diffMed'));
      whiteLabel = playerColor === 'w' ? (lang === 'en' ? 'You (White)' : 'Anda (Putih)') : `AI (${diffLabel})`;
      blackLabel = playerColor === 'b' ? (lang === 'en' ? 'You (Black)' : 'Anda (Hitam)') : `AI (${diffLabel})`;
    } else if (mode === 'online' && onlineRoomState) {
      whiteLabel = (onlineRoomState.whitePlayer && onlineRoomState.whitePlayer.name) || t('colorWhite');
      blackLabel = (onlineRoomState.blackPlayer && onlineRoomState.blackPlayer.name) || t('colorBlack');
    }

    $('topPlayerName').textContent = topColor === 'w' ? whiteLabel : blackLabel;
    $('bottomPlayerName').textContent = botColor === 'w' ? whiteLabel : blackLabel;

    $('topColorDot').className = 'color-dot ' + (topColor === 'w' ? 'white' : 'black');
    $('bottomColorDot').className = 'color-dot ' + (botColor === 'w' ? 'white' : 'black');

    $('topPlayerBar').classList.toggle('active-turn', !gameOver && engine.turn === topColor);
    $('bottomPlayerBar').classList.toggle('active-turn', !gameOver && engine.turn === botColor);

    const cap = engine.getCapturedPieces();
    const topCap = topColor === 'w' ? cap.byWhite : cap.byBlack;
    const botCap = botColor === 'w' ? cap.byWhite : cap.byBlack;
    $('topCaptured').innerHTML = topCap.map((p) => window.TeknoChessSVG.piece(p)).join('');
    $('bottomCaptured').innerHTML = botCap.map((p) => window.TeknoChessSVG.piece(p)).join('');

    const topAdv = topColor === 'w' ? cap.advantage : -cap.advantage;
    const botAdv = botColor === 'w' ? cap.advantage : -cap.advantage;
    $('topMaterialAdv').textContent = topAdv > 0 ? `+${topAdv}` : '';
    $('bottomMaterialAdv').textContent = botAdv > 0 ? `+${botAdv}` : '';

    renderClocks();
  }

  function renderStatus() {
    const turnText = engine.turn === 'w' ? t('whiteTurn') : t('blackTurn');
    const checkSuffix = !gameOver && engine.inCheck(engine.turn) ? ` - ${t('checkLabel')}` : '';
    $('turnStatusText').textContent = turnText + checkSuffix;
  }

  function renderHistory(sanList) {
    const list = sanList || engine.history.map((h) => h.san);
    const wrap = $('moveHistoryList');
    if (!list.length) {
      wrap.innerHTML = `<div class="move-num" style="padding:4px 6px;">${lang === 'en' ? 'No moves yet' : 'Belum ada langkah'}</div>`;
      return;
    }
    let html = '';
    for (let i = 0; i < list.length; i += 2) {
      const moveNum = Math.floor(i / 2) + 1;
      const wSan = list[i] || '';
      const bSan = list[i + 1] || '';
      html += `<div class="move-row"><span class="move-num">${moveNum}.</span><span>${wSan}</span><span>${bSan}</span></div>`;
    }
    wrap.innerHTML = html;
    wrap.scrollTop = wrap.scrollHeight;
  }

  function renderBoard() {
    const boardEl = $('chessBoard');
    const last = engine.lastMove;
    const checkedKingSq = engine.inCheck(engine.turn) ? engine.findKing(engine.turn) : -1;
    const targetMap = {};
    legalTargets.forEach((m) => { targetMap[m.to] = m; });

    let html = '';
    for (let visual = 0; visual < 64; visual++) {
      const sq = flipped ? 63 - visual : visual;
      const r = Math.floor(sq / 8);
      const c = sq % 8;
      const vr = Math.floor(visual / 8);
      const vc = visual % 8;

      const isLight = (r + c) % 2 === 0;
      const classes = ['sq', isLight ? 'light' : 'dark'];
      if (last && (sq === last.from || sq === last.to)) classes.push('last-move');
      if (sq === selectedSq) classes.push('selected');
      if (sq === checkedKingSq) classes.push('in-check');

      const leg = targetMap[sq];
      if (leg) {
        classes.push(leg.captured || leg.enPassant ? 'legal-capture' : 'legal-dot');
      }

      const piece = engine.board[sq];
      const rankLbl = vc === 0 ? `<span class="coord-rank">${8 - r}</span>` : '';
      const fileLbl = vr === 7 ? `<span class="coord-file">${FILES[c]}</span>` : '';
      const pieceSvg = piece ? window.TeknoChessSVG.piece(piece) : '';

      html += `<button type="button" class="${classes.join(' ')}" data-sq="${sq}" aria-label="${FILES[c]}${8 - r}">${rankLbl}${fileLbl}${pieceSvg}</button>`;
    }
    boardEl.innerHTML = html;
    renderPlayerBars();
    renderStatus();
    $('btnUndo').disabled = gameOver || aiBusy || mode === 'online' || engine.history.length === 0;
  }

  function canHumanInteract() {
    if (gameOver || aiBusy || pendingPromo) return false;
    if (mode === 'ai') return engine.turn === playerColor;
    if (mode === 'online') return engine.turn === playerColor;
    return true;
  }

  function onSquareTap(sq) {
    if (!canHumanInteract()) return;

    const matchingMoves = legalTargets.filter((m) => m.to === sq);
    if (matchingMoves.length > 0) {
      if (matchingMoves.some((m) => m.promotion)) {
        openPromotionModal(selectedSq, sq, engine.turn);
        return;
      }
      executeHumanMove(selectedSq, sq, null);
      return;
    }

    const piece = engine.board[sq];
    if (piece && piece[0] === engine.turn) {
      if (selectedSq === sq) {
        selectedSq = -1;
        legalTargets = [];
      } else {
        selectedSq = sq;
        legalTargets = engine.getLegalMoves(sq);
      }
      renderBoard();
    } else if (selectedSq !== -1) {
      selectedSq = -1;
      legalTargets = [];
      renderBoard();
    }
  }

  function openPromotionModal(from, to, color) {
    pendingPromo = { from, to, color };
    const choices = ['Q', 'R', 'B', 'N'];
    $('promoChoices').innerHTML = choices.map((pr) =>
      `<button type="button" class="promo-btn" data-promo="${pr}" aria-label="Promote to ${pr}">${window.TeknoChessSVG.piece(color + pr)}</button>`
    ).join('');
    $('promoModal').classList.remove('hidden');
  }

  function closePromotionModal() {
    pendingPromo = null;
    $('promoModal').classList.add('hidden');
  }

  function playSoundForRecord(rec) {
    if (!rec) return;
    if (rec.check) window.TeknoChessAudio.play('check');
    else if (rec.promotion) window.TeknoChessAudio.play('promote');
    else if (rec.castle) window.TeknoChessAudio.play('castle');
    else if (rec.captured) window.TeknoChessAudio.play('capture');
    else window.TeknoChessAudio.play('move');
  }

  async function executeHumanMove(from, to, promo) {
    selectedSq = -1;
    legalTargets = [];

    if (mode === 'online') {
      const res = await window.ChessOnline.submitMove(from, to, promo, whiteTimeMs, blackTimeMs);
      if (!res.ok) {
        showToast(res.error || 'Gagal mengirim langkah.');
        renderBoard();
      } else if (res.row) {
        applyOnlineRoomRow(res.row);
      }
      return;
    }

    const rec = engine.makeMove(from, to, promo);
    if (!rec) {
      renderBoard();
      return;
    }
    playSoundForRecord(rec);
    renderHistory();

    const st = engine.getGameStatus();
    if (st.over) {
      renderBoard();
      finishMatch(st.winner, st.reason);
      return;
    }

    if (mode === 'local' && $('chkAutoFlip').checked) {
      flipped = engine.turn === 'b';
    }
    renderBoard();

    if (mode === 'ai' && engine.turn !== playerColor) {
      scheduleAiTurn();
    }
  }

  function scheduleAiTurn() {
    if (gameOver || aiBusy) return;
    aiBusy = true;
    $('aiThinkingPill').classList.remove('hidden');
    $('btnUndo').disabled = true;

    aiTimerId = setTimeout(() => {
      aiTimerId = null;
      if (gameOver || mode !== 'ai') {
        aiBusy = false;
        $('aiThinkingPill').classList.add('hidden');
        return;
      }
      const best = window.ChessAI.chooseBestMove(engine, aiDiff);
      aiBusy = false;
      $('aiThinkingPill').classList.add('hidden');

      if (!best) {
        const st = engine.getGameStatus();
        if (st.over) finishMatch(st.winner, st.reason);
        return;
      }

      const rec = engine.makeMove(best.from, best.to, best.promotion || null);
      playSoundForRecord(rec);
      renderHistory();
      renderBoard();

      const st = engine.getGameStatus();
      if (st.over) {
        finishMatch(st.winner, st.reason);
      }
    }, 280);
  }

  function finishMatch(winner, reason) {
    if (gameOver) return;
    gameOver = true;
    stopClock();
    if (aiTimerId) { clearTimeout(aiTimerId); aiTimerId = null; }
    aiBusy = false;
    $('aiThinkingPill').classList.add('hidden');
    $('drawOfferBanner').classList.add('hidden');

    let title = t('drawResult');
    if (winner === 'w') title = t('whiteWins');
    else if (winner === 'b') title = t('blackWins');

    const reasonText = t('reason_' + reason) || reason || '';
    $('resultTitle').textContent = title;
    $('resultSub').textContent = reasonText;
    $('btnResultRematch').classList.toggle('hidden', mode === 'online');
    $('resultModal').classList.remove('hidden');

    let score = 0;
    if (mode === 'ai') {
      const diffMult = aiDiff === 'hard' ? 300 : (aiDiff === 'medium' ? 200 : 100);
      if (winner === playerColor) {
        saveAiStat('win');
        score = diffMult;
        window.TeknoChessAudio.play('win');
      } else if (winner === 'draw') {
        saveAiStat('draw');
        score = Math.round(diffMult / 2);
        window.TeknoChessAudio.play('draw');
      } else {
        saveAiStat('lose');
        score = 0;
        window.TeknoChessAudio.play('lose');
      }
      notifyPortalGameOver(score);
    } else if (mode === 'online') {
      if (winner === playerColor) {
        score = 250;
        window.TeknoChessAudio.play('win');
      } else if (winner === 'draw') {
        score = 100;
        window.TeknoChessAudio.play('draw');
      } else {
        score = 0;
        window.TeknoChessAudio.play('lose');
      }
      notifyPortalGameOver(score);
    } else {
      window.TeknoChessAudio.play(winner === 'draw' ? 'draw' : 'win');
      notifyPortalGameOver(winner === 'draw' ? 50 : 150);
    }

    renderBoard();
  }

  function startLocalOrAiMatch() {
    engine.reset();
    selectedSq = -1;
    legalTargets = [];
    gameOver = false;
    aiBusy = false;
    if (aiTimerId) { clearTimeout(aiTimerId); aiTimerId = null; }
    $('resultModal').classList.add('hidden');
    $('drawOfferBanner').classList.add('hidden');
    $('onlineRoomMeta').classList.add('hidden');
    $('btnOfferDraw').classList.add('hidden');
    $('btnUndo').classList.remove('hidden');
    $('btnFlipBoard').classList.remove('hidden');

    if (mode === 'ai') {
      playerColor = aiColorPref === 'random' ? (Math.random() < 0.5 ? 'w' : 'b') : aiColorPref;
      flipped = playerColor === 'b';
      timeControlSec = aiTimeSec;
      $('hudModeLabel').textContent = `${t('modeAi')} - ${getDiffLabel(aiDiff)}`;
    } else {
      playerColor = 'w';
      flipped = false;
      timeControlSec = localTimeSec;
      $('hudModeLabel').textContent = t('modeLocal');
    }

    whiteTimeMs = timeControlSec * 1000;
    blackTimeMs = timeControlSec * 1000;

    showView('game');
    renderHistory([]);
    renderBoard();
    startClock();

    if (mode === 'ai' && playerColor === 'b') {
      scheduleAiTurn();
    }
  }

  function applyOnlineRoomRow(row) {
    if (!row || !row.game_state) return;
    const st = row.game_state;
    onlineRoomState = st;
    mode = 'online';
    playerColor = window.ChessOnline.getMyColor(st) || 'w';
    flipped = playerColor === 'b';
    timeControlSec = Number(st.timeControlSec) || 0;

    if (row.status === 'lobby') {
      showView('lobby');
      $('lobbyRoomCode').textContent = row.room_code;
      const sideTxt = playerColor === 'w' ? t('colorWhite') : t('colorBlack');
      const timeTxt = timeControlSec === 180 ? t('timeBlitz') : (timeControlSec === 600 ? t('timeRapid') : t('timeNone'));
      $('lobbyInfoText').textContent = `${sideTxt} | ${timeTxt}`;
      $('hudModeLabel').textContent = `Online #${row.room_code}`;
      return;
    }

    // Playing or finished
    engine.loadFEN(st.fen, false);
    engine.positionCounts = Object.assign({}, st.positionCounts || {});
    engine.lastMove = st.lastMove || null;

    const hist = Array.isArray(st.history) ? st.history : [];
    if (lastSyncedMoveCount >= 0 && hist.length > lastSyncedMoveCount) {
      const lastSan = hist[hist.length - 1] || '';
      if (lastSan.includes('+') || lastSan.includes('#')) window.TeknoChessAudio.play('check');
      else if (lastSan.startsWith('O-O')) window.TeknoChessAudio.play('castle');
      else if (lastSan.includes('=')) window.TeknoChessAudio.play('promote');
      else if (lastSan.includes('x')) window.TeknoChessAudio.play('capture');
      else window.TeknoChessAudio.play('move');
    }
    lastSyncedMoveCount = hist.length;

    // Hitung sisa waktu real-time sejak turnStartedAt
    whiteTimeMs = Number(st.whiteTimeMs) || 0;
    blackTimeMs = Number(st.blackTimeMs) || 0;
    if (row.status === 'playing' && timeControlSec > 0 && st.turnStartedAt) {
      const elapsed = Math.max(0, Date.now() - Number(st.turnStartedAt));
      if (engine.turn === 'w') whiteTimeMs = Math.max(0, whiteTimeMs - elapsed);
      else blackTimeMs = Math.max(0, blackTimeMs - elapsed);
    }

    $('onlineRoomMeta').classList.remove('hidden');
    $('activeRoomCode').textContent = row.room_code;
    $('btnOfferDraw').classList.remove('hidden');
    $('btnUndo').classList.add('hidden');
    $('hudModeLabel').textContent = `Online #${row.room_code}`;

    // Draw offer banner
    if (row.status === 'playing' && st.drawOfferBy && st.drawOfferBy !== playerColor) {
      $('drawOfferBanner').classList.remove('hidden');
    } else {
      $('drawOfferBanner').classList.add('hidden');
    }

    selectedSq = -1;
    legalTargets = [];
    showView('game');
    renderHistory(hist);

    if (row.status === 'finished') {
      renderBoard();
      if (!gameOver) finishMatch(st.winner || 'draw', st.endReason || 'agreement');
    } else {
      gameOver = false;
      $('resultModal').classList.add('hidden');
      renderBoard();
      startClock();
    }
  }

  function appendChatMessage(msg) {
    const list = $('chatMessages');
    const div = document.createElement('div');
    const isMine = msg.senderId === window.ChessOnline.getMyPlayerId();
    div.className = 'chat-msg' + (isMine ? ' mine' : '');
    const senderSpan = document.createElement('span');
    senderSpan.className = 'chat-sender';
    senderSpan.textContent = (msg.senderName || 'Pemain') + ':';
    div.appendChild(senderSpan);
    div.appendChild(document.createTextNode(msg.text || ''));
    list.appendChild(div);
    list.scrollTop = list.scrollHeight;

    if (!isMine && $('chatPanel').classList.contains('hidden')) {
      unreadChat++;
      $('chatBadge').textContent = String(unreadChat);
      $('chatBadge').classList.remove('hidden');
    }
  }

  function copyCodeToClipboard(code) {
    if (!code) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(code).then(() => showToast('Kode room disalin: ' + code)).catch(() => {});
    }
  }

  async function exitToMainMenu() {
    stopClock();
    if (aiTimerId) { clearTimeout(aiTimerId); aiTimerId = null; }
    aiBusy = false;
    gameOver = false;
    onlineRoomState = null;
    lastSyncedMoveCount = -1;
    unreadChat = 0;
    $('chatBadge').classList.add('hidden');
    $('chatMessages').innerHTML = '';
    $('resultModal').classList.add('hidden');
    if (window.ChessOnline.getCurrentRoom()) {
      await window.ChessOnline.leaveRoom(false);
    }
    $('hudModeLabel').textContent = t('hudSub');
    showView('menu');
  }

  function wireSegmented(groupId, onChange) {
    const group = $(groupId);
    group.addEventListener('click', (e) => {
      const btn = e.target.closest('.seg-btn');
      if (!btn) return;
      group.querySelectorAll('.seg-btn').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      onChange(btn.getAttribute('data-val'));
    });
  }

  function bindEvents() {
    // Mode tabs
    document.querySelectorAll('.mode-tab').forEach((tab) => {
      tab.addEventListener('click', () => {
        const m = tab.getAttribute('data-mode');
        document.querySelectorAll('.mode-tab').forEach((el) => el.classList.remove('active'));
        tab.classList.add('active');
        $('panelAi').classList.toggle('hidden', m !== 'ai');
        $('panelLocal').classList.toggle('hidden', m !== 'local');
        $('panelOnline').classList.toggle('hidden', m !== 'online');
      });
    });

    wireSegmented('aiDiffGroup', (v) => { aiDiff = v; });
    wireSegmented('aiColorGroup', (v) => { aiColorPref = v; });
    wireSegmented('aiTimeGroup', (v) => { aiTimeSec = Number(v) || 0; });
    wireSegmented('localTimeGroup', (v) => { localTimeSec = Number(v) || 0; });
    wireSegmented('onlineColorGroup', (v) => { onlineColorPref = v; });
    wireSegmented('onlineTimeGroup', (v) => { onlineTimeSec = Number(v) || 0; });

    $('btnStartAi').addEventListener('click', () => { mode = 'ai'; startLocalOrAiMatch(); });
    $('btnStartLocal').addEventListener('click', () => { mode = 'local'; startLocalOrAiMatch(); });

    $('btnCreateRoom').addEventListener('click', async () => {
      const btn = $('btnCreateRoom');
      btn.disabled = true;
      const res = await window.ChessOnline.createRoom($('inputPlayerName').value, onlineColorPref, onlineTimeSec);
      btn.disabled = false;
      if (!res.ok) {
        showToast(res.error || 'Gagal membuat room.');
        return;
      }
      lastSyncedMoveCount = 0;
      applyOnlineRoomRow(res.row);
    });

    $('btnJoinRoom').addEventListener('click', async () => {
      const btn = $('btnJoinRoom');
      btn.disabled = true;
      const res = await window.ChessOnline.joinRoom($('inputRoomCode').value, $('inputPlayerName').value);
      btn.disabled = false;
      if (!res.ok) {
        showToast(res.error || 'Gagal bergabung ke room.');
        return;
      }
      lastSyncedMoveCount = 0;
      applyOnlineRoomRow(res.row);
    });

    $('btnCopyCode').addEventListener('click', () => copyCodeToClipboard($('lobbyRoomCode').textContent));
    $('btnCopyActiveCode').addEventListener('click', () => copyCodeToClipboard($('activeRoomCode').textContent));
    $('btnCancelLobby').addEventListener('click', () => exitToMainMenu());

    $('chessBoard').addEventListener('click', (e) => {
      const sqBtn = e.target.closest('.sq');
      if (!sqBtn) return;
      onSquareTap(parseInt(sqBtn.getAttribute('data-sq'), 10));
    });

    $('promoChoices').addEventListener('click', (e) => {
      const btn = e.target.closest('.promo-btn');
      if (!btn || !pendingPromo) return;
      const { from, to } = pendingPromo;
      const promo = btn.getAttribute('data-promo');
      closePromotionModal();
      executeHumanMove(from, to, promo);
    });

    $('btnUndo').addEventListener('click', () => {
      if (gameOver || aiBusy || mode === 'online' || !engine.history.length) return;
      if (mode === 'ai') {
        engine.undoMove();
        if (engine.turn !== playerColor && engine.history.length) {
          engine.undoMove();
        }
      } else {
        engine.undoMove();
        if ($('chkAutoFlip').checked) flipped = engine.turn === 'b';
      }
      selectedSq = -1;
      legalTargets = [];
      renderHistory();
      renderBoard();
    });

    $('btnFlipBoard').addEventListener('click', () => {
      flipped = !flipped;
      renderBoard();
    });

    $('btnOfferDraw').addEventListener('click', async () => {
      if (mode !== 'online' || gameOver) return;
      const res = await window.ChessOnline.offerDraw();
      if (res.ok) showToast(lang === 'en' ? 'Draw offer sent.' : 'Tawaran seri terkirim.');
    });

    $('btnAcceptDraw').addEventListener('click', () => window.ChessOnline.respondDraw(true));
    $('btnDeclineDraw').addEventListener('click', () => window.ChessOnline.respondDraw(false));

    $('btnResign').addEventListener('click', () => {
      if (gameOver) return;
      openConfirm(
        t('btnResign'),
        lang === 'en' ? 'Are you sure you want to resign this match?' : 'Yakin ingin menyerah pada pertandingan ini?',
        async () => {
          if (mode === 'online') {
            await window.ChessOnline.resign();
          } else {
            const loser = mode === 'ai' ? playerColor : engine.turn;
            finishMatch(loser === 'w' ? 'b' : 'w', 'resign');
          }
        }
      );
    });

    $('btnBackMenu').addEventListener('click', () => {
      if (!$('gameView').classList.contains('hidden') && !gameOver) {
        openConfirm(
          t('btnMainMenu'),
          lang === 'en' ? 'Leave current match and return to main menu?' : 'Keluar dari pertandingan saat ini dan kembali ke menu utama?',
          () => exitToMainMenu()
        );
      } else {
        exitToMainMenu();
      }
    });

    $('btnConfirmCancel').addEventListener('click', closeConfirm);
    $('btnConfirmOk').addEventListener('click', () => {
      const fn = confirmCallback;
      closeConfirm();
      if (fn) fn();
    });

    $('btnResultRematch').addEventListener('click', () => startLocalOrAiMatch());
    $('btnResultMenu').addEventListener('click', () => exitToMainMenu());

    $('btnSoundToggle').addEventListener('click', () => {
      window.TeknoChessAudio.toggleMute();
      updateSoundIcon();
    });

    $('btnChatToggle').addEventListener('click', () => {
      const panel = $('chatPanel');
      panel.classList.toggle('hidden');
      if (!panel.classList.contains('hidden')) {
        unreadChat = 0;
        $('chatBadge').classList.add('hidden');
      }
    });

    $('btnCloseChat').addEventListener('click', () => $('chatPanel').classList.add('hidden'));

    $('chatForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const input = $('chatInput');
      if (!input.value.trim()) return;
      await window.ChessOnline.sendChat(input.value);
      input.value = '';
    });

    // Listen portal LANG_CHANGE
    window.addEventListener('message', (event) => {
      if (event.data && event.data.type === 'LANG_CHANGE' && (event.data.lang === 'id' || event.data.lang === 'en')) {
        lang = event.data.lang;
        applyI18n();
      }
    });
  }

  async function init() {
    hydrateIcons();
    renderStats();
    applyI18n();
    bindEvents();

    window.ChessOnline.setListeners({
      onRoomUpdate: (row) => applyOnlineRoomRow(row),
      onChat: (msg) => appendChatMessage(msg),
      onRoomClosed: () => {
        showToast(lang === 'en' ? 'Room closed.' : 'Room telah ditutup.');
        exitToMainMenu();
      }
    });

    const restored = await window.ChessOnline.tryRestoreSession();
    if (restored && restored.row) {
      lastSyncedMoveCount = Array.isArray(restored.row.game_state && restored.row.game_state.history)
        ? restored.row.game_state.history.length
        : 0;
      applyOnlineRoomRow(restored.row);
    } else {
      showView('menu');
    }
  }

  init();
})();
