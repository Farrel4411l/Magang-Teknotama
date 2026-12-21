// ====================================================================
// OFFLINE-ENGINE.JS - Mode Pass-and-Play 1 Perangkat (4-20 Pemain)
// TeknoGame Portal - travelista-game
// ====================================================================

(function() {
  'use strict';

  const STORAGE_KEY = 'teknogames_undercover_players';

  let players = [];
  let mrWhiteEnabled = false;
  let selectedCategory = 'mixed';
  let currentWordPair = { civilianWord: '', undercoverWord: '' };
  let currentRevealIdx = 0;
  let roundNumber = 1;
  let speakingOrder = [];
  let currentSpeakerIdx = 0;
  let discussionTimer = null;
  let votingTimer = null;
  let voteResultTimer = null;
  let mrWhiteTimer = null;
  let selectedVoteTargetId = null;

  function computeComposition(total, allowMrWhite) {
    let uc = 1;
    let mw = 0;
    if (total <= 5) {
      uc = 1;
      mw = (allowMrWhite && total >= 5) ? 1 : 0;
    } else if (total <= 8) {
      uc = total >= 7 ? 2 : 1;
      mw = allowMrWhite ? 1 : 0;
    } else if (total <= 12) {
      uc = total >= 11 ? 3 : 2;
      mw = allowMrWhite ? 1 : 0;
    } else {
      uc = total >= 16 ? 4 : 3;
      mw = allowMrWhite ? (total >= 15 ? 2 : 1) : 0;
    }
    const civ = Math.max(1, total - uc - mw);
    return { civilian: civ, undercover: uc, mrWhite: mw };
  }

  function clearAllTimers() {
    if (discussionTimer) { clearInterval(discussionTimer); discussionTimer = null; }
    if (votingTimer) { clearInterval(votingTimer); votingTimer = null; }
    if (voteResultTimer) { clearInterval(voteResultTimer); voteResultTimer = null; }
    if (mrWhiteTimer) { clearInterval(mrWhiteTimer); mrWhiteTimer = null; }
  }

  function loadPlayers() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (Array.isArray(parsed) && parsed.length >= 4 && parsed.length <= 20) {
          return parsed.map((name, idx) => ({
            id: idx + 1,
            name: String(name || `Agen ${idx + 1}`).slice(0, 15),
            alive: true,
            status: 'alive',
            role: 'civilian',
            word: ''
          }));
        }
      }
    } catch {}
    return [1, 2, 3, 4].map((n) => ({
      id: n,
      name: `Agen ${n}`,
      alive: true,
      status: 'alive',
      role: 'civilian',
      word: ''
    }));
  }

  function savePlayers() {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(players.map((p) => p.name)));
    } catch {}
  }

  function updateOfflineWordPoolUi() {
    const label = document.getElementById('offlineWordRemainingLabel');
    if (!label || !window.UndercoverWords) return;
    const stats = window.UndercoverWords.getPoolStats(selectedCategory);
    const isEn = window.UndercoverApp && window.UndercoverApp.isEnglishUi && window.UndercoverApp.isEnglishUi();
    label.textContent = isEn
      ? `Words Left: ${stats.remaining}/${stats.total}`
      : `Sisa Kata: ${stats.remaining}/${stats.total}`;
  }

  function initOffline() {
    clearAllTimers();
    players = loadPlayers();
    mrWhiteEnabled = players.length >= 5;
    selectedCategory = 'mixed';

    const catSelect = document.getElementById('selectOfflineCategory');
    if (catSelect) {
      catSelect.value = selectedCategory;
      catSelect.onchange = () => {
        selectedCategory = catSelect.value;
        updateOfflineWordPoolUi();
      };
    }

    const btnResetWords = document.getElementById('btnResetOfflineWords');
    if (btnResetWords) {
      btnResetWords.onclick = () => {
        window.UndercoverWords.resetUsedWordIds(selectedCategory);
        updateOfflineWordPoolUi();
        const isEn = window.UndercoverApp && window.UndercoverApp.isEnglishUi && window.UndercoverApp.isEnglishUi();
        window.UndercoverApp.showToast(
          isEn ? 'Word history reset for this category' : 'Riwayat kata untuk kategori ini telah direset'
        );
      };
    }
    updateOfflineWordPoolUi();

    const btnMw = document.getElementById('btnToggleOfflineMrWhite');
    if (btnMw) {
      btnMw.onclick = () => {
        window.UndercoverAudio.play('click');
        mrWhiteEnabled = !mrWhiteEnabled;
        renderSetupUI();
      };
    }

    renderSetupUI();
  }

  function renderSetupUI() {
    const list = document.getElementById('offlinePlayerList');
    const countLabel = document.getElementById('offlinePlayerCountLabel');
    const btnMw = document.getElementById('btnToggleOfflineMrWhite');
    const compEl = document.getElementById('offlineCompSummary');
    if (!list) return;

    list.innerHTML = '';
    players.forEach((p, idx) => {
      const row = document.createElement('div');
      row.className = 'roster-item';
      row.innerHTML = `
        <input type="text" class="input-text-dark" style="margin:0; flex:1; padding:7px 10px;" value="${p.name.replace(/"/g, '&quot;')}" maxlength="15" placeholder="Nama Agen ${idx + 1}">
        ${players.length > 4 ? `<button type="button" class="btn-kick-player" title="Hapus">${window.UndercoverIcons.get('cross')}</button>` : ''}
      `;
      const input = row.querySelector('input');
      input.oninput = () => {
        p.name = input.value.trim() || `Agen ${idx + 1}`;
        savePlayers();
      };
      const delBtn = row.querySelector('.btn-kick-player');
      if (delBtn) {
        delBtn.onclick = () => {
          window.UndercoverAudio.play('click');
          players.splice(idx, 1);
          savePlayers();
          renderSetupUI();
        };
      }
      list.appendChild(row);
    });

    if (countLabel) countLabel.textContent = `${players.length} Pemain`;
    if (btnMw) {
      btnMw.textContent = mrWhiteEnabled ? 'Aktif' : 'Nonaktif';
      btnMw.style.color = mrWhiteEnabled ? 'var(--spy-emerald)' : 'var(--text-muted)';
    }
    const comp = computeComposition(players.length, mrWhiteEnabled);
    if (compEl) {
      compEl.textContent = `Komposisi: ${comp.civilian} Civilian, ${comp.undercover} Undercover, ${comp.mrWhite} Mr. White`;
    }
  }

  function addPlayer() {
    if (players.length >= 20) {
      window.UndercoverApp.showNotice('Maksimal 20 pemain dalam mode offline.', 'Batas Pemain');
      return;
    }
    const nextNum = players.length + 1;
    players.push({ id: Date.now() + nextNum, name: `Agen ${nextNum}`, alive: true, status: 'alive', role: 'civilian', word: '' });
    savePlayers();
    renderSetupUI();
  }

  function shuffleArray(arr) {
    const a = arr.slice();
    for (let i = a.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
  }

  function startGame() {
    if (players.length < 4) {
      window.UndercoverApp.showNotice('Minimal 4 pemain untuk memulai Undercover.', 'Pemain Kurang');
      return;
    }
    savePlayers();
    currentWordPair = window.UndercoverWords.pickRandomWordPair(selectedCategory);
    if (currentWordPair.poolReset && window.UndercoverApp && window.UndercoverApp.showToast) {
      window.UndercoverApp.showToast(window.UndercoverApp.getReshuffleMessage());
    }
    updateOfflineWordPoolUi();
    const comp = computeComposition(players.length, mrWhiteEnabled);

    const rolePool = [];
    for (let i = 0; i < comp.civilian; i++) rolePool.push('civilian');
    for (let i = 0; i < comp.undercover; i++) rolePool.push('undercover');
    for (let i = 0; i < comp.mrWhite; i++) rolePool.push('mr_white');
    const shuffledRoles = shuffleArray(rolePool);

    players.forEach((p, idx) => {
      p.alive = true;
      p.status = 'alive';
      p.role = shuffledRoles[idx];
      p.word = p.role === 'civilian'
        ? currentWordPair.civilianWord
        : (p.role === 'undercover' ? currentWordPair.undercoverWord : '');
    });

    roundNumber = 1;
    currentRevealIdx = 0;
    showNextWordPrivacy();
  }

  function showNextWordPrivacy() {
    if (currentRevealIdx >= players.length) {
      startClueRound();
      return;
    }
    const p = players[currentRevealIdx];
    window.UndercoverApp.setHudSecretWord(null, false);
    window.UndercoverApp.showPrivacyScreen(
      `Giliran: ${p.name}`,
      'Pegang perangkat dan pastikan pemain lain tidak melihat layar!',
      'Buka Dossier Saya',
      () => renderOfflineWordReveal(p)
    );
  }

  function renderOfflineWordReveal(player) {
    window.UndercoverApp.switchScreen('screenWordReveal');
    window.UndercoverApp.setHudStatus('BAGI KATA');
    window.UndercoverApp.setHudSecretWord(player.word, player.role === 'mr_white');

    document.getElementById('wordRevealPlayerLabel').textContent = player.name;
    const timerBadge = document.getElementById('wordRevealTimerBadge');
    if (timerBadge) timerBadge.classList.add('hidden');

    const valEl = document.getElementById('wordRevealValue');
    const hintEl = document.getElementById('wordRevealRoleHint');
    if (player.role === 'mr_white') {
      valEl.textContent = 'KAMU MR. WHITE';
      valEl.style.color = 'var(--spy-danger)';
      hintEl.textContent = 'Kamu tidak mendapat kata. Dengarkan petunjuk lain dan tebak kata Civilian!';
    } else {
      valEl.textContent = player.word;
      valEl.style.color = 'var(--spy-amber-soft)';
      hintEl.textContent = 'Hafalkan kata ini. Berikan petunjuk tanpa menyebutnya langsung.';
    }

    const btn = document.getElementById('btnConfirmWordReveal');
    btn.textContent = 'Paham & Tutup Dossier';
    btn.disabled = false;
    btn.onclick = () => {
      window.UndercoverAudio.play('flip');
      window.UndercoverApp.setHudSecretWord(null, false);
      currentRevealIdx++;
      showNextWordPrivacy();
    };
  }

  function buildSpeakingOrder() {
    const aliveIds = shuffleArray(players.filter((p) => p.alive === true && p.status !== 'dead').map((p) => p.id));
    if (roundNumber === 1 && aliveIds.length > 1) {
      const firstPlayer = players.find((p) => p.id === aliveIds[0]);
      if (firstPlayer && firstPlayer.role === 'mr_white') {
        const swapIdx = aliveIds.findIndex((id) => {
          const pl = players.find((x) => x.id === id);
          return pl && pl.role !== 'mr_white';
        });
        if (swapIdx > 0) {
          [aliveIds[0], aliveIds[swapIdx]] = [aliveIds[swapIdx], aliveIds[0]];
        }
      }
    }
    return aliveIds;
  }

  function startClueRound() {
    clearAllTimers();
    speakingOrder = buildSpeakingOrder();
    currentSpeakerIdx = 0;
    renderOfflineClueTurn();
  }

  function renderOfflineClueTurn() {
    if (currentSpeakerIdx >= speakingOrder.length) {
      startDiscussionPhase();
      return;
    }
    window.UndercoverApp.switchScreen('screenCluePhase');
    window.UndercoverApp.setHudStatus(`RONDE ${roundNumber}`);
    document.getElementById('clueRoundLabel').textContent = `Ronde ${roundNumber} — Fase Petunjuk`;
    document.getElementById('clueTimerBadge').classList.add('hidden');
    document.getElementById('clueInputBox').classList.add('hidden');
    document.getElementById('clueOfflineBox').classList.remove('hidden');

    const speaker = players.find((p) => p.id === speakingOrder[currentSpeakerIdx]);
    document.getElementById('clueTurnBanner').textContent = `Giliran Berbicara: ${speaker ? speaker.name : '-'}`;

    const board = document.getElementById('clueBoardList');
    board.innerHTML = '';
    speakingOrder.forEach((pid, idx) => {
      const pl = players.find((x) => x.id === pid);
      if (!pl) return;
      const row = document.createElement('div');
      row.className = 'clue-item';
      row.innerHTML = `
        <span class="clue-author">${idx + 1}. ${pl.name}</span>
        <span class="clue-text" style="color:${idx < currentSpeakerIdx ? 'var(--spy-emerald)' : (idx === currentSpeakerIdx ? 'var(--spy-amber-soft)' : 'var(--text-muted)')};">
          ${idx < currentSpeakerIdx ? 'Selesai' : (idx === currentSpeakerIdx ? 'Sedang Bicara' : 'Menunggu')}
        </span>
      `;
      board.appendChild(row);
    });

    document.getElementById('btnOfflineNextClue').onclick = () => {
      window.UndercoverAudio.play('click');
      currentSpeakerIdx++;
      renderOfflineClueTurn();
    };
  }

  function startDiscussionPhase() {
    clearAllTimers();
    window.UndercoverApp.switchScreen('screenDiscussion');
    window.UndercoverApp.setHudStatus(`DISKUSI R${roundNumber}`);

    const board = document.getElementById('discussionClueBoard');
    board.innerHTML = '<div class="clue-item"><span class="clue-text">Diskusikan petunjuk lisan dari seluruh agen yang masih hidup.</span></div>';

    let remain = 90;
    const digits = document.getElementById('discussionTimerDigits');
    const updateDigits = () => {
      const m = String(Math.floor(remain / 60)).padStart(2, '0');
      const s = String(remain % 60).padStart(2, '0');
      if (digits) digits.textContent = `${m}:${s}`;
    };
    updateDigits();
    discussionTimer = setInterval(() => {
      remain--;
      updateDigits();
      if (remain <= 0) {
        clearInterval(discussionTimer);
        discussionTimer = null;
        startVotingPhase();
      }
    }, 1000);

    document.getElementById('btnSkipToVoting').onclick = () => {
      window.UndercoverAudio.play('gavel');
      startVotingPhase();
    };
  }

  function startVotingPhase() {
    clearAllTimers();
    window.UndercoverApp.switchScreen('screenVoting');
    window.UndercoverApp.setHudStatus('VOTING');
    selectedVoteTargetId = null;

    const alivePlayers = players.filter((p) => p.alive === true && p.status !== 'dead');
    const list = document.getElementById('votingTargetList');
    list.innerHTML = '';

    alivePlayers.forEach((p) => {
      const card = document.createElement('div');
      card.className = 'target-card';
      card.innerHTML = `
        <span class="target-name">${p.name}</span>
        <div class="target-radio-indicator"></div>
      `;
      card.onclick = () => {
        list.querySelectorAll('.target-card').forEach((c) => c.classList.remove('selected'));
        card.classList.add('selected');
        selectedVoteTargetId = p.id;
        window.UndercoverAudio.play('click');
      };
      list.appendChild(card);
    });

    const urgentBanner = document.getElementById('votingUrgentWarning');
    const pendingNames = document.getElementById('votingPendingNames');
    const digits = document.getElementById('votingTimerDigits');
    let remain = 45;
    if (digits) digits.textContent = `${remain}s`;
    if (urgentBanner) {
      urgentBanner.classList.add('hidden');
      urgentBanner.style.display = 'none';
    }

    votingTimer = setInterval(() => {
      remain--;
      if (digits) digits.textContent = `${Math.max(0, remain)}s`;
      if (urgentBanner && pendingNames) {
        if (remain <= 10 && remain > 0 && selectedVoteTargetId === null) {
          pendingNames.textContent = 'Hasil voting belum dikonfirmasi';
          urgentBanner.classList.remove('hidden');
          urgentBanner.style.display = 'flex';
        } else {
          urgentBanner.classList.add('hidden');
          urgentBanner.style.display = 'none';
        }
      }
      if (remain <= 0) {
        clearInterval(votingTimer);
        votingTimer = null;
        showVoteResult(null);
      }
    }, 1000);

    document.getElementById('btnConfirmVote').onclick = () => {
      if (selectedVoteTargetId === null) {
        window.UndercoverApp.showNotice('Pilih 1 agen yang disepakati untuk dieliminasi.', 'Pilih Target');
        return;
      }
      const target = players.find((p) => p.id === selectedVoteTargetId && p.alive === true && p.status !== 'dead');
      if (!target) return;
      window.UndercoverAudio.play('gavel');
      showVoteResult(target);
    };
  }

  function showVoteResult(eliminated) {
    clearAllTimers();
    if (eliminated) {
      eliminated.alive = false;
      eliminated.status = 'dead';
    }

    window.UndercoverApp.switchScreen('screenVoteResult');
    window.UndercoverApp.setHudStatus('HASIL VOTING');

    const elimText = document.getElementById('voteResultEliminatedText');
    const roleName = (r) => r === 'civilian' ? 'Civilian' : (r === 'undercover' ? 'Undercover' : 'Mr. White');
    if (eliminated) {
      elimText.textContent = `${eliminated.name} tereliminasi! Perannya adalah [${roleName(eliminated.role)}].`;
    } else {
      elimText.textContent = 'Tidak ada agen yang tereliminasi pada ronde ini.';
    }

    const list = document.getElementById('voteResultList');
    list.innerHTML = '';
    if (eliminated) {
      const row = document.createElement('div');
      row.className = 'roster-item is-me';
      row.innerHTML = `
        <span class="roster-name">${eliminated.name}</span>
        <span class="roster-status-badge">${roleName(eliminated.role)}</span>
      `;
      list.appendChild(row);
    }

    let advanced = false;
    const proceedNext = () => {
      if (advanced) return;
      advanced = true;
      clearAllTimers();
      if (eliminated && eliminated.role === 'mr_white') {
        startMrWhiteGuess(eliminated);
        return;
      }
      if (checkWinAndFinish()) return;
      roundNumber++;
      startClueRound();
    };

    const btn = document.getElementById('btnContinueAfterVote');
    btn.disabled = false;
    btn.onclick = proceedNext;

    const startMs = Date.now();
    const durationMs = 6000;
    const digits = document.getElementById('voteResultTimerDigits');
    const bar = document.getElementById('voteResultProgressBar');
    voteResultTimer = setInterval(() => {
      const remainMs = Math.max(0, durationMs - (Date.now() - startMs));
      if (digits) digits.textContent = `${Math.ceil(remainMs / 1000)}s`;
      if (bar) bar.style.width = `${(remainMs / durationMs) * 100}%`;
      if (remainMs <= 0) proceedNext();
    }, 200);
  }

  function startMrWhiteGuess(mrWhitePlayer) {
    clearAllTimers();
    window.UndercoverApp.switchScreen('screenMrWhiteGuess');
    window.UndercoverApp.setHudStatus('MR. WHITE');
    document.getElementById('mrWhiteGuessNameLabel').textContent = `Tebakan: ${mrWhitePlayer.name}`;
    document.getElementById('mrWhiteGuessInputBox').classList.remove('hidden');
    document.getElementById('mrWhiteGuessWaitingText').classList.add('hidden');
    const input = document.getElementById('inputMrWhiteGuess');
    input.value = '';
    input.disabled = false;
    input.readOnly = false;
    input.onkeydown = (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        submitGuess();
      }
    };
    setTimeout(() => { try { input.focus(); } catch {} }, 50);

    let remain = 20;
    const badge = document.getElementById('mrWhiteGuessTimerBadge');
    if (badge) badge.textContent = `${remain}s`;

    const submitGuess = () => {
      clearAllTimers();
      const guess = (input.value || '').trim().toLowerCase();
      const target = (currentWordPair.civilianWord || '').trim().toLowerCase();
      if (guess && guess === target) {
        finishGame('mr_white');
        return;
      }
      if (checkWinAndFinish()) return;
      roundNumber++;
      startClueRound();
    };

    mrWhiteTimer = setInterval(() => {
      remain--;
      if (badge) badge.textContent = `${Math.max(0, remain)}s`;
      if (remain <= 0) submitGuess();
    }, 1000);

    document.getElementById('btnSubmitMrWhiteGuess').onclick = submitGuess;
  }

  function checkWinAndFinish() {
    const alive = players.filter((p) => p.alive === true && p.status !== 'dead');
    const civCount = alive.filter((p) => p.role === 'civilian').length;
    const ucCount = alive.filter((p) => p.role === 'undercover').length;
    const mwCount = alive.filter((p) => p.role === 'mr_white').length;

    if (ucCount === 0 && mwCount === 0) {
      finishGame('civilian');
      return true;
    }
    if (ucCount + mwCount >= civCount || civCount <= 1) {
      finishGame('undercover');
      return true;
    }
    return false;
  }

  function finishGame(winner) {
    clearAllTimers();
    window.UndercoverAudio.play('victory');
    window.UndercoverApp.setHudSecretWord(null, false);
    window.UndercoverApp.switchScreen('screenGameOver');
    window.UndercoverApp.setHudStatus('SELESAI');

    const titleEl = document.getElementById('gameOverTitle');
    const descEl = document.getElementById('gameOverDesc');
    if (winner === 'civilian') {
      titleEl.textContent = 'CIVILIAN MENANG!';
      descEl.textContent = 'Seluruh agen penyusup berhasil dieliminasi.';
    } else if (winner === 'mr_white') {
      titleEl.textContent = 'MR. WHITE MENANG!';
      descEl.textContent = 'Mr. White berhasil menebak kata rahasia Civilian!';
    } else {
      titleEl.textContent = 'UNDERCOVER MENANG!';
      descEl.textContent = 'Para penyusup berhasil menguasai operasi.';
    }

    document.getElementById('gameOverCivilianWord').textContent = currentWordPair.civilianWord;
    document.getElementById('gameOverUndercoverWord').textContent = currentWordPair.undercoverWord;

    const rosterEl = document.getElementById('gameOverRoster');
    rosterEl.innerHTML = '';
    const roleLabel = (r) => r === 'civilian' ? 'Civilian' : (r === 'undercover' ? 'Undercover' : 'Mr. White');
    players.forEach((p) => {
      const row = document.createElement('div');
      row.className = 'roster-item';
      row.innerHTML = `
        <span class="roster-name">${p.name} (${p.alive ? 'Selamat' : 'Gugur'})</span>
        <span class="roster-status-badge">${roleLabel(p.role)}</span>
      `;
      rosterEl.appendChild(row);
    });

    const score = players.filter((p) => p.alive).length * 100 + roundNumber * 50;
    window.UndercoverApp.reportScoreToPortal(score);
  }

  window.UndercoverOfflineEngine = {
    init: initOffline,
    addPlayer,
    startGame
  };
})();
