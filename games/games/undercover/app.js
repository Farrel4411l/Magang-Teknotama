// ====================================================================
// APP.JS - Koordinator UI & State Lokal untuk Undercover Game
// TeknoGame Portal - travelista-game
// ====================================================================

(function() {
  'use strict';

  let currentHudWord = null;
  let currentHudIsMrWhite = false;
  let isWordHidden = false;
  let openLeaveModalFn = null;

  let toastTimer = null;

  function showToast(message) {
    if (!message) return;
    let el = document.getElementById('undercoverToast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'undercoverToast';
      el.setAttribute('role', 'status');
      el.style.cssText = 'position:fixed;bottom:16px;left:50%;transform:translateX(-50%);z-index:9999;max-width:calc(100% - 24px);padding:10px 14px;border-radius:10px;background:rgba(15,23,42,0.95);border:1px solid rgba(245,158,11,0.55);color:#f8fafc;font-size:12px;font-weight:600;text-align:center;box-shadow:0 8px 24px rgba(0,0,0,0.45);transition:opacity 0.2s ease;';
      document.body.appendChild(el);
    }
    el.textContent = message;
    el.style.opacity = '1';
    el.style.display = 'block';
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      el.style.opacity = '0';
      setTimeout(() => { el.style.display = 'none'; }, 220);
    }, 3200);
  }

  function isEnglishUi() {
    return document.documentElement.lang === 'en';
  }

  function getReshuffleMessage() {
    return isEnglishUi()
      ? 'All words in this category played, reshuffling word pool'
      : 'Semua kata di kategori ini sudah dimainkan, daftar kata diacak ulang';
  }

  function showNotice(message, title = 'Pemberitahuan') {
    const modal = document.getElementById('onlineNoticeModal');
    const titleEl = document.getElementById('onlineNoticeTitle');
    const msgEl = document.getElementById('onlineNoticeText');
    const btnClose = document.getElementById('btnCloseOnlineNotice');
    if (!modal || !msgEl) return;
    if (titleEl) titleEl.textContent = title;
    msgEl.textContent = message;
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
    const closeFn = () => {
      modal.classList.add('hidden');
      modal.style.display = 'none';
    };
    if (btnClose) btnClose.onclick = closeFn;
    modal.onclick = (e) => {
      if (e.target === modal) closeFn();
    };
  }

  function closeWordModal() {
    const modal = document.getElementById('wordInfoModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.style.display = 'none';
  }

  function openWordModal() {
    if (!currentHudWord && !currentHudIsMrWhite) return;
    const modal = document.getElementById('wordInfoModal');
    const iconEl = document.getElementById('wordModalIcon');
    const valEl = document.getElementById('wordModalValue');
    const descEl = document.getElementById('wordModalDesc');
    const toggleBtn = document.getElementById('btnModalToggleWordPrivacy');
    if (!modal) return;

    if (isWordHidden) {
      if (iconEl && window.UndercoverIcons) iconEl.innerHTML = window.UndercoverIcons.get('eyeOff');
      if (valEl) {
        valEl.textContent = 'KATA TERSEMBUNYI';
        valEl.style.color = 'var(--text-muted)';
      }
      if (descEl) descEl.textContent = 'Mode anti-intip aktif. Tekan Tampilkan untuk melihat kata rahasiamu.';
      if (toggleBtn) toggleBtn.textContent = 'Tampilkan';
    } else {
      if (iconEl && window.UndercoverIcons) {
        iconEl.innerHTML = window.UndercoverIcons.get(currentHudIsMrWhite ? 'mrwhite' : 'fileText');
      }
      if (valEl) {
        valEl.textContent = currentHudIsMrWhite ? 'MR. WHITE' : currentHudWord;
        valEl.style.color = 'var(--spy-amber-soft)';
      }
      if (descEl) {
        descEl.textContent = currentHudIsMrWhite
          ? 'Kamu tidak memiliki kata. Dengarkan petunjuk agen lain dan tebak kata Civilian!'
          : 'Berikan petunjuk tanpa menyebut kata ini secara langsung.';
      }
      if (toggleBtn) toggleBtn.textContent = 'Sembunyikan';
    }
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
  }

  function renderHudWordUI() {
    const badge = document.getElementById('hudMyWordBadge');
    const iconEl = document.getElementById('hudMyWordIcon');
    const valEl = document.getElementById('hudMyWordValue');
    const toggleBtn = document.getElementById('btnToggleWordPrivacy');
    if (!badge || !valEl) return;

    if (!currentHudWord && !currentHudIsMrWhite) {
      badge.classList.add('hidden');
      badge.style.display = 'none';
      if (toggleBtn) {
        toggleBtn.classList.add('hidden');
        toggleBtn.style.display = 'none';
      }
      closeWordModal();
      return;
    }

    if (isWordHidden) {
      if (iconEl && window.UndercoverIcons) iconEl.innerHTML = window.UndercoverIcons.get('eyeOff');
      valEl.textContent = 'TERSEMBUNYI';
      valEl.style.color = 'var(--text-muted)';
      if (toggleBtn && window.UndercoverIcons) {
        toggleBtn.innerHTML = window.UndercoverIcons.get('eye');
        toggleBtn.setAttribute('title', 'Tampilkan Kata');
      }
    } else {
      if (iconEl && window.UndercoverIcons) {
        iconEl.innerHTML = window.UndercoverIcons.get(currentHudIsMrWhite ? 'mrwhite' : 'fileText');
      }
      valEl.textContent = currentHudIsMrWhite ? 'MR. WHITE' : currentHudWord;
      valEl.style.color = 'var(--spy-amber-soft)';
      if (toggleBtn && window.UndercoverIcons) {
        toggleBtn.innerHTML = window.UndercoverIcons.get('eyeOff');
        toggleBtn.setAttribute('title', 'Sembunyikan Kata');
      }
    }

    badge.classList.remove('hidden');
    badge.style.display = 'inline-flex';
    if (toggleBtn) {
      toggleBtn.classList.remove('hidden');
      toggleBtn.style.display = 'inline-flex';
    }
  }

  function setHudSecretWord(word, isMrWhite = false) {
    if (!word && !isMrWhite) {
      isWordHidden = false;
      currentHudWord = null;
      currentHudIsMrWhite = false;
    } else {
      currentHudWord = word || null;
      currentHudIsMrWhite = Boolean(isMrWhite);
    }
    renderHudWordUI();
  }

  function toggleWordPrivacy() {
    if (!currentHudWord && !currentHudIsMrWhite) return;
    isWordHidden = !isWordHidden;
    renderHudWordUI();
    const modal = document.getElementById('wordInfoModal');
    if (modal && !modal.classList.contains('hidden')) {
      openWordModal();
    }
  }

  function switchScreen(targetScreenId) {
    document.querySelectorAll('.screen').forEach((el) => el.classList.add('hidden'));
    const target = document.getElementById(targetScreenId);
    if (target) target.classList.remove('hidden');
    if (targetScreenId === 'screenMainMenu') {
      setHudStatus('MENU UTAMA');
      setHudSecretWord(null, false);
    }
  }

  function setHudStatus(text) {
    const el = document.getElementById('hudStatusText');
    if (el) el.textContent = text;
  }

  function showPrivacyScreen(title, desc, btnText, onConfirmCallback) {
    switchScreen('screenPrivacy');
    document.getElementById('privacyScreenTitle').textContent = title;
    document.getElementById('privacyScreenDesc').textContent = desc;
    const btn = document.getElementById('btnPrivacyConfirm');
    btn.textContent = btnText || 'Buka Dossier';
    btn.onclick = () => {
      window.UndercoverAudio.play('click');
      if (typeof onConfirmCallback === 'function') onConfirmCallback();
    };
  }

  function reportScoreToPortal(score) {
    try {
      const val = Math.max(0, Math.floor(Number(score) || 0));
      const key = 'teknogames_undercover_highscore';
      const prev = Number(localStorage.getItem(key) || '0');
      if (val > prev) {
        localStorage.setItem(key, String(val));
      }
      if (window.parent && window.parent !== window) {
        window.parent.postMessage({ type: 'GAME_SCORE', gameId: 'undercover', score: val }, '*');
      }
    } catch {}
  }

  function initApp() {
    window.UndercoverAudio.updateUI();

    const btnAudio = document.getElementById('btnAudioToggle');
    if (btnAudio) btnAudio.onclick = () => window.UndercoverAudio.toggleMute();

    const wordBadge = document.getElementById('hudMyWordBadge');
    if (wordBadge) {
      wordBadge.onclick = () => {
        window.UndercoverAudio.play('click');
        openWordModal();
      };
    }

    const btnToggleWordPrivacy = document.getElementById('btnToggleWordPrivacy');
    if (btnToggleWordPrivacy) {
      btnToggleWordPrivacy.onclick = () => {
        window.UndercoverAudio.play('click');
        toggleWordPrivacy();
      };
    }

    const btnModalToggle = document.getElementById('btnModalToggleWordPrivacy');
    if (btnModalToggle) {
      btnModalToggle.onclick = () => {
        window.UndercoverAudio.play('click');
        toggleWordPrivacy();
      };
    }

    const btnCloseWordModal = document.getElementById('btnCloseWordModal');
    if (btnCloseWordModal) {
      btnCloseWordModal.onclick = () => {
        window.UndercoverAudio.play('click');
        closeWordModal();
      };
    }

    const wordModal = document.getElementById('wordInfoModal');
    if (wordModal) {
      wordModal.onclick = (e) => {
        if (e.target === wordModal) closeWordModal();
      };
    }

    // Main Menu
    document.getElementById('btnChooseOnlineMode').onclick = () => {
      window.UndercoverAudio.play('click');
      switchScreen('screenOnlineAuth');
    };
    document.getElementById('btnChooseOfflineMode').onclick = () => {
      window.UndercoverAudio.play('click');
      window.UndercoverOfflineEngine.init();
      switchScreen('screenOfflineSetup');
      setHudStatus('SETUP OFFLINE');
    };

    // Online Auth
    document.getElementById('btnBackFromOnlineAuth').onclick = () => {
      window.UndercoverAudio.play('click');
      switchScreen('screenMainMenu');
    };
    document.getElementById('btnCreateRoomSubmit').onclick = () => {
      window.UndercoverAudio.play('click');
      const hostName = document.getElementById('inputHostName').value;
      window.UndercoverOnlineEngine.createRoom(hostName);
    };
    document.getElementById('btnJoinRoomSubmit').onclick = () => {
      window.UndercoverAudio.play('click');
      const pName = document.getElementById('inputJoinPlayerName').value;
      const code = document.getElementById('inputJoinRoomCode').value;
      window.UndercoverOnlineEngine.joinRoom(pName, code);
    };

    // Copy Room Code
    document.getElementById('btnCopyRoomCode').onclick = () => {
      const code = document.getElementById('onlineRoomCodeDisplay').textContent;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(code).then(() => {
          window.UndercoverAudio.play('click');
          const btn = document.getElementById('btnCopyRoomCode');
          btn.innerHTML = `${window.UndercoverIcons.get('check')} <span>Tersalin!</span>`;
          setTimeout(() => {
            btn.innerHTML = `${window.UndercoverIcons.get('copy')} <span>Salin Kode</span>`;
          }, 1800);
        }).catch(() => showNotice('Kode Room: ' + code, 'Kode Room'));
      } else {
        showNotice('Kode Room: ' + code, 'Kode Room');
      }
    };

    // Leave Room Modal (Zero window.confirm)
    const leaveModal = document.getElementById('leaveRoomConfirmModal');
    const closeLeaveModal = () => {
      if (!leaveModal) return;
      leaveModal.classList.add('hidden');
      leaveModal.style.display = 'none';
    };
    const openLeaveModal = () => {
      if (!leaveModal) {
        window.UndercoverOnlineEngine.leaveRoom(true);
        return;
      }
      leaveModal.classList.remove('hidden');
      leaveModal.style.display = 'flex';
    };
    openLeaveModalFn = openLeaveModal;

    document.getElementById('btnCancelLeaveRoom').onclick = () => {
      window.UndercoverAudio.play('click');
      closeLeaveModal();
    };
    document.getElementById('btnConfirmLeaveRoom').onclick = () => {
      window.UndercoverAudio.play('click');
      closeLeaveModal();
      window.UndercoverOnlineEngine.leaveRoom(true);
    };
    if (leaveModal) {
      leaveModal.onclick = (e) => {
        if (e.target === leaveModal) closeLeaveModal();
      };
    }

    const handleLeaveClick = () => {
      window.UndercoverAudio.play('click');
      openLeaveModal();
    };
    document.getElementById('btnLeaveOnlineRoom').onclick = handleLeaveClick;
    document.getElementById('btnHudLeaveRoom').onclick = handleLeaveClick;

    // Online Host Lobby Controls
    document.getElementById('btnOnlineMaxMinus').onclick = () => window.UndercoverOnlineEngine.adjustMaxPlayers(-1);
    document.getElementById('btnOnlineMaxPlus').onclick = () => window.UndercoverOnlineEngine.adjustMaxPlayers(1);
    document.getElementById('btnStartOnlineGame').onclick = () => {
      window.UndercoverAudio.play('bell');
      window.UndercoverOnlineEngine.startOnlineGame();
    };

    // Offline Controls
    document.getElementById('btnAddOfflinePlayer').onclick = () => {
      window.UndercoverAudio.play('click');
      window.UndercoverOfflineEngine.addPlayer();
    };
    document.getElementById('btnStartOfflineGame').onclick = () => {
      window.UndercoverAudio.play('bell');
      window.UndercoverOfflineEngine.startGame();
    };
    document.getElementById('btnBackFromOfflineSetup').onclick = () => {
      window.UndercoverAudio.play('click');
      switchScreen('screenMainMenu');
    };

    // Restart / Back to Menu
    document.getElementById('btnRestartGame').onclick = () => {
      window.UndercoverAudio.play('click');
      if (window.UndercoverOnlineEngine && window.UndercoverOnlineEngine.isInRoom()) {
        window.UndercoverOnlineEngine.leaveRoom(false);
      } else {
        switchScreen('screenMainMenu');
      }
    };

    // Inject SVG Icons
    document.querySelectorAll('[data-icon]').forEach((el) => {
      const iconName = el.getAttribute('data-icon');
      el.innerHTML = window.UndercoverIcons.get(iconName);
    });

    if (window.UndercoverOnlineEngine && window.UndercoverOnlineEngine.restoreSessionOnLoad) {
      window.UndercoverOnlineEngine.restoreSessionOnLoad();
    }
  }

  window.UndercoverApp = {
    init: initApp,
    switchScreen,
    setHudStatus,
    setHudSecretWord,
    toggleWordPrivacy,
    isWordHidden: () => isWordHidden,
    showPrivacyScreen,
    showNotice,
    showToast,
    isEnglishUi,
    getReshuffleMessage,
    openLeaveRoomModal: () => { if (openLeaveModalFn) openLeaveModalFn(); },
    reportScoreToPortal
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initApp);
  } else {
    initApp();
  }
})();
