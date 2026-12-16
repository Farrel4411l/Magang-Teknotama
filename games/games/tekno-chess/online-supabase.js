// ====================================================================
// ONLINE-SUPABASE.JS - Room 6 Digit Temporary, Sinkronisasi FEN,
// CAS updated_at, Realtime Broadcast Chat, Session Recovery & Cleanup
// ====================================================================

(function() {
  'use strict';

  const TABLE = 'chess_rooms';
  const SESSION_KEY = 'teknogames_tekno_chess_online_session';
  const STALE_MS = 2 * 60 * 60 * 1000; // 2 jam
  const CLEANUP_DELAY_MS = 30 * 1000;  // 30 detik pasca Game Over

  let client = null;
  let channel = null;
  let currentRoom = null;
  let myPlayerId = null;
  let myName = '';
  let lastRoomRow = null;
  let cleanupTimer = null;
  let listeners = {
    onRoomUpdate: null,
    onChat: null,
    onRoomClosed: null
  };

  function getClient() {
    if (client) return client;
    if (!window.supabase || !window.TeknoChessConfig || !window.TeknoChessConfig.isSupabaseConfigured()) {
      return null;
    }
    const cfg = window.TeknoChessConfig.getSupabaseConfig();
    client = window.supabase.createClient(cfg.url, cfg.anonKey, {
      realtime: { params: { eventsPerSecond: 10 } }
    });
    return client;
  }

  function makePlayerId() {
    return 'p_' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36).slice(-4);
  }

  function randomRoomCode() {
    return String(Math.floor(100000 + Math.random() * 900000));
  }

  function saveTabSession(roomCode, pid, name) {
    try {
      sessionStorage.setItem(SESSION_KEY, JSON.stringify({ roomCode, pid, name }));
    } catch (e) {}
    syncUrl(roomCode, pid);
  }

  function clearTabSession() {
    try {
      sessionStorage.removeItem(SESSION_KEY);
    } catch (e) {}
    syncUrl('', '');
  }

  function readTabSession() {
    try {
      const params = new URLSearchParams(window.location.search);
      const urlRoom = params.get('room');
      const urlPid = params.get('pid');
      const raw = sessionStorage.getItem(SESSION_KEY);
      const stored = raw ? JSON.parse(raw) : null;
      if (urlRoom && urlPid) {
        return { roomCode: urlRoom, pid: urlPid, name: (stored && stored.name) || 'Pemain' };
      }
      if (stored && stored.roomCode && stored.pid) return stored;
    } catch (e) {}
    return null;
  }

  function syncUrl(roomCode, pid) {
    try {
      const url = new URL(window.location.href);
      if (roomCode && pid) {
        url.searchParams.set('room', roomCode);
        url.searchParams.set('pid', pid);
      } else {
        url.searchParams.delete('room');
        url.searchParams.delete('pid');
      }
      window.history.replaceState({}, '', url.toString());
    } catch (e) {}
  }

  async function cleanupStaleRooms() {
    const sb = getClient();
    if (!sb) return;
    try {
      const cutoff = new Date(Date.now() - STALE_MS).toISOString();
      await sb.from(TABLE).delete().lt('updated_at', cutoff);
    } catch (e) {}
  }

  function scheduleFinishedCleanup(roomCode) {
    if (cleanupTimer) clearTimeout(cleanupTimer);
    cleanupTimer = setTimeout(async () => {
      const sb = getClient();
      if (!sb || !roomCode) return;
      try {
        await sb.from(TABLE).delete().eq('room_code', roomCode).eq('status', 'finished');
      } catch (e) {}
    }, CLEANUP_DELAY_MS);
  }

  async function updateRoomCAS(roomCode, mutator, maxRetries) {
    const sb = getClient();
    if (!sb) return { ok: false, error: 'Supabase belum terkonfigurasi.' };
    const tries = maxRetries || 10;

    for (let attempt = 0; attempt < tries; attempt++) {
      const { data: row, error: fetchErr } = await sb
        .from(TABLE)
        .select('*')
        .eq('room_code', roomCode)
        .maybeSingle();

      if (fetchErr || !row) {
        return { ok: false, error: 'Room tidak ditemukan atau sudah berakhir.' };
      }

      const clonedState = JSON.parse(JSON.stringify(row.game_state || {}));
      const outcome = mutator(clonedState, row.status);
      if (!outcome || outcome.abort) {
        return { ok: false, error: (outcome && outcome.reason) || 'Aksi dibatalkan.', row };
      }

      const nextStatus = outcome.status || row.status;
      const nextUpdatedAt = new Date().toISOString();

      const { data: updated, error: updErr } = await sb
        .from(TABLE)
        .update({
          status: nextStatus,
          game_state: clonedState,
          updated_at: nextUpdatedAt
        })
        .eq('room_code', roomCode)
        .eq('updated_at', row.updated_at)
        .select()
        .maybeSingle();

      if (!updErr && updated) {
        lastRoomRow = updated;
        if (nextStatus === 'finished') scheduleFinishedCleanup(roomCode);
        return { ok: true, row: updated };
      }

      const jitter = 60 + Math.floor(Math.random() * 140) + attempt * 35;
      await new Promise((r) => setTimeout(r, jitter));
    }

    return { ok: false, error: 'Gagal sinkronisasi langkah, silakan coba lagi.' };
  }

  async function subscribeRoom(roomCode) {
    const sb = getClient();
    if (!sb) return;
    if (channel) {
      try { await sb.removeChannel(channel); } catch (e) {}
      channel = null;
    }

    channel = sb
      .channel('chess_room_' + roomCode, {
        config: { broadcast: { self: false } }
      })
      .on(
        'postgres_changes',
        { event: '*', schema: 'public', table: TABLE, filter: 'room_code=eq.' + roomCode },
        (payload) => {
          if (payload.eventType === 'DELETE') {
            if (listeners.onRoomClosed) listeners.onRoomClosed();
            return;
          }
          if (payload.new) {
            lastRoomRow = payload.new;
            if (payload.new.status === 'finished') scheduleFinishedCleanup(roomCode);
            if (listeners.onRoomUpdate) listeners.onRoomUpdate(payload.new);
          }
        }
      )
      .on('broadcast', { event: 'chat' }, (payload) => {
        if (payload && payload.payload && listeners.onChat) {
          listeners.onChat(payload.payload);
        }
      })
      .subscribe(async (status) => {
        if (status === 'SUBSCRIBED') {
          // 1x catch-up SELECT agar tidak ketinggalan state saat reload
          const { data } = await sb.from(TABLE).select('*').eq('room_code', roomCode).maybeSingle();
          if (data) {
            lastRoomRow = data;
            if (listeners.onRoomUpdate) listeners.onRoomUpdate(data);
          }
        }
      });
  }

  function getMyColor(state) {
    if (!state || !myPlayerId) return null;
    if (state.whitePlayer && state.whitePlayer.id === myPlayerId) return 'w';
    if (state.blackPlayer && state.blackPlayer.id === myPlayerId) return 'b';
    return null;
  }

  async function createRoom(playerName, colorPref, timeControlSec) {
    const sb = getClient();
    if (!sb) return { ok: false, error: 'Koneksi Supabase tidak tersedia.' };
    await cleanupStaleRooms();

    myPlayerId = makePlayerId();
    myName = (playerName || 'Host').trim().slice(0, 18) || 'Host';

    let hostColor = colorPref;
    if (hostColor === 'random') hostColor = Math.random() < 0.5 ? 'w' : 'b';

    const initMs = timeControlSec > 0 ? timeControlSec * 1000 : 0;
    const gameState = {
      fen: window.ChessEngine.START_FEN,
      lastMove: null,
      history: [],
      positionCounts: { [new window.ChessEngine().getPositionKey()]: 1 },
      timeControlSec: timeControlSec || 0,
      whiteTimeMs: initMs,
      blackTimeMs: initMs,
      turnStartedAt: null,
      whitePlayer: hostColor === 'w' ? { id: myPlayerId, name: myName } : null,
      blackPlayer: hostColor === 'b' ? { id: myPlayerId, name: myName } : null,
      hostId: myPlayerId,
      hostColorPref: colorPref,
      drawOfferBy: null,
      winner: null,
      endReason: null
    };

    for (let attempt = 0; attempt < 5; attempt++) {
      const code = randomRoomCode();
      const { data, error } = await sb
        .from(TABLE)
        .insert({
          room_code: code,
          status: 'lobby',
          game_state: gameState,
          updated_at: new Date().toISOString()
        })
        .select()
        .single();

      if (!error && data) {
        currentRoom = code;
        lastRoomRow = data;
        saveTabSession(code, myPlayerId, myName);
        await subscribeRoom(code);
        return { ok: true, row: data, playerId: myPlayerId };
      }
    }
    return { ok: false, error: 'Gagal membuat kode room. Pastikan skema chess_rooms aktif di Supabase.' };
  }

  async function joinRoom(roomCode, playerName) {
    const sb = getClient();
    if (!sb) return { ok: false, error: 'Koneksi Supabase tidak tersedia.' };

    const code = String(roomCode || '').replace(/\D/g, '').slice(0, 6);
    if (code.length !== 6) return { ok: false, error: 'Kode room harus 6 digit angka.' };

    myPlayerId = makePlayerId();
    myName = (playerName || 'Tamu').trim().slice(0, 18) || 'Tamu';

    const res = await updateRoomCAS(code, (state, status) => {
      if (status !== 'lobby') {
        return { abort: true, reason: 'Room sudah mulai bermain atau selesai.' };
      }
      if (state.whitePlayer && state.blackPlayer) {
        return { abort: true, reason: 'Room sudah penuh (2 pemain).' };
      }
      if (!state.whitePlayer) {
        state.whitePlayer = { id: myPlayerId, name: myName };
      } else {
        state.blackPlayer = { id: myPlayerId, name: myName };
      }
      state.turnStartedAt = Date.now();
      return { status: 'playing' };
    });

    if (!res.ok) return res;

    currentRoom = code;
    saveTabSession(code, myPlayerId, myName);
    await subscribeRoom(code);
    return { ok: true, row: res.row, playerId: myPlayerId };
  }

  async function tryRestoreSession() {
    const saved = readTabSession();
    if (!saved || !saved.roomCode || !saved.pid) return null;
    const sb = getClient();
    if (!sb) return null;

    const { data } = await sb.from(TABLE).select('*').eq('room_code', saved.roomCode).maybeSingle();
    if (!data || !data.game_state) {
      clearTabSession();
      return null;
    }
    const st = data.game_state;
    const isWhite = st.whitePlayer && st.whitePlayer.id === saved.pid;
    const isBlack = st.blackPlayer && st.blackPlayer.id === saved.pid;
    if (!isWhite && !isBlack) {
      clearTabSession();
      return null;
    }

    currentRoom = saved.roomCode;
    myPlayerId = saved.pid;
    myName = isWhite ? st.whitePlayer.name : st.blackPlayer.name;
    lastRoomRow = data;
    await subscribeRoom(currentRoom);
    return { row: data, playerId: myPlayerId };
  }

  async function submitMove(from, to, promotion, whiteTimeMs, blackTimeMs) {
    if (!currentRoom || !myPlayerId) return { ok: false, error: 'Tidak terhubung ke room.' };

    return updateRoomCAS(currentRoom, (state, status) => {
      if (status !== 'playing') return { abort: true, reason: 'Permainan sudah selesai.' };
      const myColor = getMyColor(state);
      const eng = new window.ChessEngine(state.fen);
      eng.positionCounts = Object.assign({}, state.positionCounts || {});

      if (!myColor || eng.turn !== myColor) {
        return { abort: true, reason: 'Bukan giliran Anda.' };
      }

      const rec = eng.makeMove(from, to, promotion);
      if (!rec) return { abort: true, reason: 'Langkah tidak legal.' };

      state.fen = eng.toFEN();
      state.lastMove = { from: rec.from, to: rec.to, san: rec.san };
      state.history = Array.isArray(state.history) ? state.history.concat([rec.san]) : [rec.san];
      state.positionCounts = eng.positionCounts;
      state.drawOfferBy = null;

      if (state.timeControlSec > 0) {
        state.whiteTimeMs = Math.max(0, Math.round(whiteTimeMs));
        state.blackTimeMs = Math.max(0, Math.round(blackTimeMs));
        state.turnStartedAt = Date.now();
      }

      const gameStatus = eng.getGameStatus();
      if (gameStatus.over) {
        state.winner = gameStatus.winner;
        state.endReason = gameStatus.reason;
        return { status: 'finished' };
      }
      return { status: 'playing' };
    });
  }

  async function reportTimeout(loserColor) {
    if (!currentRoom) return { ok: false };
    return updateRoomCAS(currentRoom, (state, status) => {
      if (status !== 'playing') return { abort: true };
      state.winner = loserColor === 'w' ? 'b' : 'w';
      state.endReason = 'timeout';
      if (loserColor === 'w') state.whiteTimeMs = 0;
      else state.blackTimeMs = 0;
      return { status: 'finished' };
    });
  }

  async function offerDraw() {
    if (!currentRoom || !myPlayerId) return { ok: false };
    return updateRoomCAS(currentRoom, (state, status) => {
      if (status !== 'playing') return { abort: true };
      const myColor = getMyColor(state);
      if (!myColor) return { abort: true };
      state.drawOfferBy = myColor;
      return { status: 'playing' };
    });
  }

  async function respondDraw(accept) {
    if (!currentRoom || !myPlayerId) return { ok: false };
    return updateRoomCAS(currentRoom, (state, status) => {
      if (status !== 'playing' || !state.drawOfferBy) return { abort: true };
      const myColor = getMyColor(state);
      if (!myColor || state.drawOfferBy === myColor) return { abort: true };
      state.drawOfferBy = null;
      if (accept) {
        state.winner = 'draw';
        state.endReason = 'agreement';
        return { status: 'finished' };
      }
      return { status: 'playing' };
    });
  }

  async function resign() {
    if (!currentRoom || !myPlayerId) return { ok: false };
    return updateRoomCAS(currentRoom, (state, status) => {
      if (status !== 'playing') return { abort: true };
      const myColor = getMyColor(state);
      if (!myColor) return { abort: true };
      state.winner = myColor === 'w' ? 'b' : 'w';
      state.endReason = 'resign';
      state.drawOfferBy = null;
      return { status: 'finished' };
    });
  }

  async function sendChat(text) {
    const clean = String(text || '').trim().slice(0, 160);
    if (!clean || !channel || !currentRoom) return false;
    const msg = {
      id: Date.now() + '_' + Math.random().toString(36).slice(2, 6),
      senderId: myPlayerId,
      senderName: myName || 'Pemain',
      text: clean,
      at: Date.now()
    };
    await channel.send({ type: 'broadcast', event: 'chat', payload: msg });
    if (listeners.onChat) listeners.onChat(msg);
    return true;
  }

  async function leaveRoom(useKeepalive) {
    const roomToLeave = currentRoom;
    const pid = myPlayerId;
    const prevRow = lastRoomRow;

    if (cleanupTimer) { clearTimeout(cleanupTimer); cleanupTimer = null; }
    currentRoom = null;
    myPlayerId = null;
    lastRoomRow = null;
    clearTabSession();

    const sb = getClient();
    if (channel && sb) {
      try { sb.removeChannel(channel); } catch (e) {}
      channel = null;
    }

    if (!roomToLeave || !pid) return;

    // Jika pagehide / tab ditutup, gunakan fetch keepalive: true
    if (useKeepalive && window.TeknoChessConfig && window.TeknoChessConfig.isSupabaseConfigured()) {
      const cfg = window.TeknoChessConfig.getSupabaseConfig();
      const headers = {
        'apikey': cfg.anonKey,
        'Authorization': 'Bearer ' + cfg.anonKey,
        'Content-Type': 'application/json'
      };
      try {
        if (prevRow && prevRow.status === 'lobby') {
          fetch(`${cfg.url}/rest/v1/${TABLE}?room_code=eq.${encodeURIComponent(roomToLeave)}`, {
            method: 'DELETE',
            headers,
            keepalive: true
          }).catch(() => {});
        } else if (prevRow && prevRow.status === 'playing' && prevRow.game_state) {
          const st = Object.assign({}, prevRow.game_state);
          const myCol = (st.whitePlayer && st.whitePlayer.id === pid) ? 'w' :
                        (st.blackPlayer && st.blackPlayer.id === pid) ? 'b' : null;
          if (myCol) {
            st.winner = myCol === 'w' ? 'b' : 'w';
            st.endReason = 'disconnect';
            fetch(`${cfg.url}/rest/v1/${TABLE}?room_code=eq.${encodeURIComponent(roomToLeave)}`, {
              method: 'PATCH',
              headers,
              body: JSON.stringify({ status: 'finished', game_state: st, updated_at: new Date().toISOString() }),
              keepalive: true
            }).catch(() => {});
          }
        }
      } catch (e) {}
      return;
    }

    if (!sb) return;
    if (prevRow && prevRow.status === 'lobby') {
      try { await sb.from(TABLE).delete().eq('room_code', roomToLeave).eq('status', 'lobby'); } catch (e) {}
    } else if (prevRow && prevRow.status === 'playing') {
      await updateRoomCAS(roomToLeave, (state, status) => {
        if (status !== 'playing') return { abort: true };
        const myCol = (state.whitePlayer && state.whitePlayer.id === pid) ? 'w' :
                      (state.blackPlayer && state.blackPlayer.id === pid) ? 'b' : null;
        if (!myCol) return { abort: true };
        state.winner = myCol === 'w' ? 'b' : 'w';
        state.endReason = 'disconnect';
        return { status: 'finished' };
      }, 4);
    }
  }

  window.addEventListener('pagehide', () => {
    if (currentRoom && myPlayerId) {
      leaveRoom(true);
    }
  });

  window.addEventListener('popstate', () => {
    const params = new URLSearchParams(window.location.search);
    if (currentRoom && !params.get('room')) {
      leaveRoom(false);
      if (listeners.onRoomClosed) listeners.onRoomClosed();
    }
  });

  window.ChessOnline = {
    setListeners(obj) {
      listeners = Object.assign(listeners, obj || {});
    },
    createRoom,
    joinRoom,
    tryRestoreSession,
    submitMove,
    reportTimeout,
    offerDraw,
    respondDraw,
    resign,
    sendChat,
    leaveRoom,
    getMyColor,
    getCurrentRoom() { return currentRoom; },
    getMyPlayerId() { return myPlayerId; }
  };
})();
