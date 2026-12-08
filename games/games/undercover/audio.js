// ====================================================================
// AUDIO.JS - Web Audio API Synthesizer untuk Undercover Game
// TeknoGame Portal - travelista-game
// ====================================================================

(function() {
  'use strict';

  let audioCtx = null;
  let isMuted = false;
  try {
    isMuted = localStorage.getItem('teknogames_undercover_muted') === 'true';
  } catch {}

  function initAudio() {
    if (!audioCtx) {
      const AudioContextClass = window.AudioContext || window.webkitAudioContext;
      if (AudioContextClass) {
        audioCtx = new AudioContextClass();
      }
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume();
    }
  }

  function playSound(type) {
    if (isMuted) return;
    initAudio();
    if (!audioCtx) return;

    try {
      const t = audioCtx.currentTime;

      if (type === 'click') {
        const osc = audioCtx.createOscillator();
        const g = audioCtx.createGain();
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(520, t);
        osc.frequency.exponentialRampToValueAtTime(920, t + 0.045);
        g.gain.setValueAtTime(0.12, t);
        g.gain.exponentialRampToValueAtTime(0.001, t + 0.05);
        osc.connect(g);
        g.connect(audioCtx.destination);
        osc.start(t);
        osc.stop(t + 0.055);
      } else if (type === 'flip') {
        const osc = audioCtx.createOscillator();
        const g = audioCtx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(340, t);
        osc.frequency.exponentialRampToValueAtTime(680, t + 0.08);
        g.gain.setValueAtTime(0.16, t);
        g.gain.exponentialRampToValueAtTime(0.001, t + 0.09);
        osc.connect(g);
        g.connect(audioCtx.destination);
        osc.start(t);
        osc.stop(t + 0.095);
      } else if (type === 'bell') {
        [523.25, 659.25, 783.99].forEach((freq, idx) => {
          const osc = audioCtx.createOscillator();
          const g = audioCtx.createGain();
          osc.type = 'sine';
          osc.frequency.setValueAtTime(freq, t + idx * 0.08);
          g.gain.setValueAtTime(0.16, t + idx * 0.08);
          g.gain.exponentialRampToValueAtTime(0.001, t + idx * 0.08 + 0.7);
          osc.connect(g);
          g.connect(audioCtx.destination);
          osc.start(t + idx * 0.08);
          osc.stop(t + idx * 0.08 + 0.75);
        });
      } else if (type === 'gavel') {
        const osc = audioCtx.createOscillator();
        const g = audioCtx.createGain();
        osc.type = 'square';
        osc.frequency.setValueAtTime(160, t);
        osc.frequency.exponentialRampToValueAtTime(60, t + 0.14);
        g.gain.setValueAtTime(0.18, t);
        g.gain.exponentialRampToValueAtTime(0.001, t + 0.16);
        osc.connect(g);
        g.connect(audioCtx.destination);
        osc.start(t);
        osc.stop(t + 0.17);
      } else if (type === 'alert') {
        [440, 587.33].forEach((freq, idx) => {
          const osc = audioCtx.createOscillator();
          const g = audioCtx.createGain();
          osc.type = 'sawtooth';
          osc.frequency.setValueAtTime(freq, t + idx * 0.11);
          g.gain.setValueAtTime(0.1, t + idx * 0.11);
          g.gain.exponentialRampToValueAtTime(0.001, t + idx * 0.11 + 0.18);
          osc.connect(g);
          g.connect(audioCtx.destination);
          osc.start(t + idx * 0.11);
          osc.stop(t + idx * 0.11 + 0.19);
        });
      } else if (type === 'victory') {
        [523.25, 659.25, 783.99, 1046.5].forEach((freq, idx) => {
          const osc = audioCtx.createOscillator();
          const g = audioCtx.createGain();
          osc.type = 'triangle';
          osc.frequency.setValueAtTime(freq, t + idx * 0.1);
          g.gain.setValueAtTime(0.18, t + idx * 0.1);
          g.gain.exponentialRampToValueAtTime(0.001, t + idx * 0.1 + 0.45);
          osc.connect(g);
          g.connect(audioCtx.destination);
          osc.start(t + idx * 0.1);
          osc.stop(t + idx * 0.1 + 0.48);
        });
      }
    } catch {}
  }

  function updateUI() {
    const btn = document.getElementById('btnAudioToggle');
    if (btn && window.UndercoverIcons) {
      btn.innerHTML = isMuted ? window.UndercoverIcons.get('audioOff') : window.UndercoverIcons.get('audioOn');
    }
  }

  function toggleMute() {
    isMuted = !isMuted;
    try {
      localStorage.setItem('teknogames_undercover_muted', String(isMuted));
    } catch {}
    updateUI();
    if (!isMuted) playSound('click');
  }

  window.UndercoverAudio = {
    play: playSound,
    toggleMute,
    updateUI,
    isMuted: () => isMuted
  };
})();
