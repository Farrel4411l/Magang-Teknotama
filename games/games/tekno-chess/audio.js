// ====================================================================
// AUDIO.JS - Web Audio API Synthesizer untuk Tekno Chess
// ====================================================================

(function() {
  'use strict';

  const MUTE_KEY = 'teknogames_tekno_chess_muted';
  let ctx = null;
  let muted = false;

  try {
    muted = localStorage.getItem(MUTE_KEY) === '1';
  } catch (e) {
    muted = false;
  }

  function ensureCtx() {
    if (muted) return null;
    if (!ctx) {
      const AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) return null;
      ctx = new AC();
    }
    if (ctx.state === 'suspended') {
      ctx.resume().catch(() => {});
    }
    return ctx;
  }

  function tone(freq, dur, type, vol, delay, endFreq) {
    const c = ensureCtx();
    if (!c) return;
    const now = c.currentTime + (delay || 0);
    const osc = c.createOscillator();
    const gain = c.createGain();
    osc.type = type || 'triangle';
    osc.frequency.setValueAtTime(freq, now);
    if (endFreq) {
      osc.frequency.exponentialRampToValueAtTime(Math.max(40, endFreq), now + dur);
    }
    gain.gain.setValueAtTime(0.0001, now);
    gain.gain.linearRampToValueAtTime(vol || 0.14, now + 0.01);
    gain.gain.exponentialRampToValueAtTime(0.0001, now + dur);
    osc.connect(gain);
    gain.connect(c.destination);
    osc.start(now);
    osc.stop(now + dur + 0.02);
  }

  const ChessAudio = {
    isMuted() {
      return muted;
    },
    toggleMute() {
      muted = !muted;
      try {
        localStorage.setItem(MUTE_KEY, muted ? '1' : '0');
      } catch (e) {}
      return muted;
    },
    play(kind) {
      if (muted) return;
      switch (kind) {
        case 'move':
          tone(220, 0.065, 'triangle', 0.14, 0, 140);
          tone(480, 0.03, 'sine', 0.05, 0.005, 260);
          break;
        case 'capture':
          tone(180, 0.09, 'sawtooth', 0.12, 0, 85);
          tone(360, 0.055, 'triangle', 0.11, 0.015, 160);
          break;
        case 'castle':
          tone(240, 0.06, 'triangle', 0.12, 0, 170);
          tone(310, 0.07, 'triangle', 0.12, 0.08, 210);
          break;
        case 'check':
          tone(520, 0.09, 'square', 0.09, 0, 440);
          tone(740, 0.14, 'triangle', 0.12, 0.08, 620);
          break;
        case 'promote':
          tone(440, 0.08, 'triangle', 0.12, 0);
          tone(554, 0.08, 'triangle', 0.12, 0.07);
          tone(659, 0.14, 'triangle', 0.14, 0.14);
          break;
        case 'win':
          tone(440, 0.12, 'triangle', 0.13, 0);
          tone(554, 0.12, 'triangle', 0.13, 0.11);
          tone(659, 0.14, 'triangle', 0.14, 0.22);
          tone(880, 0.28, 'triangle', 0.15, 0.34);
          break;
        case 'lose':
          tone(330, 0.14, 'sawtooth', 0.08, 0, 290);
          tone(262, 0.16, 'sawtooth', 0.08, 0.13, 220);
          tone(196, 0.28, 'triangle', 0.11, 0.27, 140);
          break;
        case 'draw':
          tone(392, 0.12, 'sine', 0.11, 0);
          tone(392, 0.18, 'sine', 0.11, 0.14);
          break;
        default:
          tone(340, 0.04, 'sine', 0.07, 0);
      }
    }
  };

  window.TeknoChessAudio = ChessAudio;
})();
