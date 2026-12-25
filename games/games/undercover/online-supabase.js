// ====================================================================
// ONLINE-SUPABASE.JS - Mode Online Multiplayer Undercover (Supabase CAS)
// TeknoGame Portal - travelista-game
// ====================================================================

(function() {
  'use strict';

  let supabaseClient = null;
  let activeChannel = null;
  let currentRoomCode = null;
  let currentRoomData = null;
  let myPlayerId = null;
  let myPlayerName = '';
  let isHost = false;

  let isCreatingRoom = false;
  let isJoiningRoom = false;
  let isStartingGame = false;
  let isSubmittingVote = false;
  let isSubmittingClue = false;
  let isSubmittingMrWhiteGuess = false;
  let isReadySubmitting = false;
  let isLeavingRoom = false;
  let isMigratingHost = false;
  let hasHistoryGuard = false;
  let unloadSignalSent = false;

  let maxPlayersDebounceTimer = null;
  let clueCountdownTimer = null;
  let discussionCountdownTimer = null;
  let votingCountdownTimer = null;
  let voteResultCountdownTimer = null;
  let wordRevealCountdownTimer = null;
  let mrWhiteCountdownTimer = null;

  let lastWordRevealKey = null;
  let lastClueKey = null;
  let lastDiscussionKey = null;
  let lastVotingKey = null;
  let lastVoteResultKey = null;
  let lastMrWhiteKey = null;
  let selectedVoteTargetId = null;
  let voteResultTransitionedAt = null;
  let gameOverCleanupRoom = null;
  let lastReportedOverRoom = null;

  // Hitung deadline lokal agar perbedaan jam antar perangkat tidak menyebabkan fase ter-skip
  function resolveLocalEndsAt(state, defaultDurationMs) {
    const dur = Number(state && state.phase_duration_ms) || defaultDurationMs;
    const endsAt = Number(state && state.phase_ends_at);
    if (!Number.isFinite(endsAt)) return Date.now() + dur;
    const rawRemain = endsAt - Date.now();
    // Jika perbedaan jam membuat sisa waktu negatif/terlalu besar, anchor ke durasi fase
    if (rawRemain <= 0 || rawRemain > dur + 5000) {
      return Date.now() + dur;
    }
    return endsAt;
  }

  function isHostOrDesignatedFallback(state) {
    if (isHost) return true;
    if (!state || !Array.isArray(state.players)) return false;
    const hostObj = state.players.find((p) => p.id === state.host_id || p.is_host);
    const hostStale = !hostObj || (hostObj.disconnected && Date.now() - (hostObj.disconnected_at || 0) > 15000);
    if (!hostStale) return false;
    const fallback = state.players.find((p) => !p.disconnected);
    return Boolean(fallback && fallback.id === myPlayerId);
  }

  const SESSION_CACHE_KEY = 'teknogame_undercover_session';

  // Chat State
  let chatMessages = [];
  let chatUnreadCount = 0;
  let isChatOpen = false;
  let chatUIInitialized = false;

  function isPlayerAlive(p) {
    return Boolean(p && p.alive === true && p.status !== 'dead');
  }

  function getMaxPlayers(state) {
    const val = Number(state && state.max_players);
    if (!Number.isFinite(val)) return 12;
    return Math.min(20, Math.max(4, Math.floor(val)));
  }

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

  function generate6DigitCode() {
    return Math.floor(100000 + Math.random() * 900000).toString();
  }

  function generateUUID() {
    return 'u_' + Math.random().toString(36).substring(2, 9) + Date.now().toString(36);
  }

  function clearAllTimers() {
    if (clueCountdownTimer) { clearInterval(clueCountdownTimer); clueCountdownTimer = null; }
    if (discussionCountdownTimer) { clearInterval(discussionCountdownTimer); discussionCountdownTimer = null; }
    if (votingCountdownTimer) { clearInterval(votingCountdownTimer); votingCountdownTimer = null; }
    if (voteResultCountdownTimer) { clearInterval(voteResultCountdownTimer); voteResultCountdownTimer = null; }
    if (wordRevealCountdownTimer) { clearInterval(wordRevealCountdownTimer); wordRevealCountdownTimer = null; }
    if (mrWhiteCountdownTimer) { clearInterval(mrWhiteCountdownTimer); mrWhiteCountdownTimer = null; }
  }

  function initClient() {
    if (supabaseClient) return supabaseClient;
    if (!window.supabase || typeof window.supabase.createClient !== 'function') return null;
    const cfg = window.UndercoverConfig.getSupabaseConfig();
    if (!cfg.url || !cfg.anonKey) return null;
    try {
      supabaseClient = window.supabase.createClient(cfg.url, cfg.anonKey, {
        realtime: { params: { eventsPerSecond: 10 } }
      });
      return supabaseClient;
    } catch {
      return null;
    }
  }

  // ==========================================
  // SESSION & URL PARAMETER SYNC (MULTI-TAB)
  // ==========================================
  function updateSessionUrlParams(roomCode, playerId) {
    const applyParams = (win) => {
      try {
        const url = new URL(win.location.href);
        if (roomCode && playerId) {
          url.searchParams.set('room', roomCode);
          url.searchParams.set('pid', playerId);
        } else {
          url.searchParams.delete('room');
          url.searchParams.delete('pid');
        }
        win.history.replaceState(null, '', url.pathname + url.search + url.hash);
      } catch {}
    };
    applyParams(window);
    if (window.parent && window.parent !== window) {
      applyParams(window.parent);
    }
  }

  function saveSessionCache(roomCode, playerId, playerName) {
    try {
      sessionStorage.setItem(SESSION_CACHE_KEY, JSON.stringify({
        room_code: roomCode,
        player_id: playerId,
        player_name: playerName,
        saved_at: Date.now()
      }));
    } catch {}
    updateSessionUrlParams(roomCode, playerId);
  }

  function clearSessionCache() {
    try {
      sessionStorage.removeItem(SESSION_CACHE_KEY);
    } catch {}
    updateSessionUrlParams(null, null);
  }

  function pushRoomHistoryGuard(roomCode) {
    if (hasHistoryGuard) return;
    try {
      window.history.pushState({ undercoverRoom: roomCode }, '', window.location.href);
      hasHistoryGuard = true;
    } catch {}
  }

  function setButtonLoadingState(btnId, loading, loadingText) {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    if (loading) {
      if (!btn.dataset.origHtml) btn.dataset.origHtml = btn.innerHTML;
      btn.disabled = true;
      btn.textContent = loadingText;
    } else {
      btn.disabled = false;
      if (btn.dataset.origHtml) btn.innerHTML = btn.dataset.origHtml;
    }
  }

  function sendEmergencyDisconnectKeepalive() {
    if (unloadSignalSent || !currentRoomCode || !myPlayerId || !currentRoomData || !currentRoomData.game_state) return;
    unloadSignalSent = true;
    try {
      const cfg = window.UndercoverConfig.getSupabaseConfig();
      if (!cfg || !cfg.url || !cfg.anonKey) return;
      const clonedState = JSON.parse(JSON.stringify(currentRoomData.game_state));
      const me = clonedState.players && clonedState.players.find((p) => p.id === myPlayerId);
      if (!me) return;
      me.disconnected = true;
      me.disconnected_at = Date.now();
      fetch(`${cfg.url}/rest/v1/undercover_rooms?room_code=eq.${encodeURIComponent(currentRoomCode)}`, {
        method: 'PATCH',
        keepalive: true,
        headers: {
          apikey: cfg.anonKey,
          Authorization: `Bearer ${cfg.anonKey}`,
          'Content-Type': 'application/json',
          Prefer: 'return=minimal'
        },
        body: JSON.stringify({ game_state: clonedState, updated_at: new Date().toISOString() })
      }).catch(() => {});
    } catch {}
  }

  window.addEventListener('popstate', () => {
    if (!currentRoomCode) return;
    hasHistoryGuard = false;
    pushRoomHistoryGuard(currentRoomCode);
    if (window.UndercoverApp && window.UndercoverApp.openLeaveRoomModal) {
      window.UndercoverApp.openLeaveRoomModal();
    } else {
      leaveRoom(true);
    }
  });
  window.addEventListener('pagehide', sendEmergencyDisconnectKeepalive);
  window.addEventListener('beforeunload', sendEmergencyDisconnectKeepalive);
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible' && currentRoomCode && myPlayerId) {
      unloadSignalSent = false;
      const me = currentRoomData && currentRoomData.game_state && currentRoomData.game_state.players
        ? currentRoomData.game_state.players.find((p) => p.id === myPlayerId)
        : null;
      if (me && me.disconnected && supabaseClient) {
        updateRoomStateAtomically((freshState, st) => {
          const p = freshState.players.find((x) => x.id === myPlayerId);
          if (!p || !p.disconnected) return { abort: 'no_change' };
          p.disconnected = false;
          p.disconnected_at = null;
          return { status: st, state: freshState };
        });
      }
    }
  });

  async function restoreSessionOnLoad() {
    const readFromWin = (win) => {
      try {
        const params = new URLSearchParams(win.location.search);
        const r = params.get('room');
        const pid = params.get('pid');
        if (r && pid) return { room_code: r.trim(), player_id: pid.trim() };
      } catch {}
      return null;
    };
    let session = readFromWin(window);
    if (!session && window.parent && window.parent !== window) {
      session = readFromWin(window.parent);
    }
    if (!session) {
      try {
        const raw = sessionStorage.getItem(SESSION_CACHE_KEY);
        if (raw) session = JSON.parse(raw);
      } catch {}
    }
    if (!session || !session.room_code || !session.player_id) return false;

    const client = initClient();
    if (!client) return false;

    try {
      const { data: room, error } = await client
        .from('undercover_rooms')
        .select('*')
        .eq('room_code', session.room_code)
        .maybeSingle();

      if (error || !room || !room.game_state || room.status === 'finished') {
        clearSessionCache();
        return false;
      }
      const matched = (room.game_state.players || []).find((p) => p.id === session.player_id);
      if (!matched) {
        clearSessionCache();
        return false;
      }
      myPlayerId = matched.id;
      myPlayerName = matched.name;
      currentRoomCode = room.room_code;
      isHost = Boolean(matched.is_host);
      currentRoomData = room;
      saveSessionCache(currentRoomCode, myPlayerId, myPlayerName);
      pushRoomHistoryGuard(currentRoomCode);

      if (matched.disconnected) {
        await updateRoomStateAtomically((freshState, st) => {
          const meInState = freshState.players.find((p) => p.id === myPlayerId);
          if (meInState) {
            meInState.disconnected = false;
            meInState.disconnected_at = null;
          }
          return { status: st, state: freshState };
        });
      }
      subscribeToRoom(currentRoomCode);
      handleRoomStateSync(currentRoomData);
      return true;
    } catch {
      return false;
    }
  }

  // ==========================================
  // ATOMIC CAS HELPER
  // ==========================================
  async function updateRoomStateAtomically(mutatorFn, maxRetries = 8) {
    if (!supabaseClient || !currentRoomCode) return { ok: false, reason: 'no_room' };
    let baseRow = currentRoomData && currentRoomData.updated_at ? currentRoomData : null;

    for (let attempt = 0; attempt < maxRetries; attempt++) {
      if (!baseRow) {
        const { data: freshRow, error: fetchErr } = await supabaseClient
          .from('undercover_rooms')
          .select('room_code, status, game_state, updated_at')
          .eq('room_code', currentRoomCode)
          .maybeSingle();
        if (fetchErr || !freshRow) return { ok: false, reason: 'not_found' };
        baseRow = freshRow;
      }

      const clonedState = JSON.parse(JSON.stringify(baseRow.game_state));
      const result = mutatorFn(clonedState, baseRow.status);
      if (!result || result.abort) {
        return { ok: false, reason: result ? result.abort : 'aborted' };
      }

      const nextStatus = result.status || baseRow.status;
      const nextUpdatedAt = new Date().toISOString();
      const { data: updatedRows, error: updateErr } = await supabaseClient
        .from('undercover_rooms')
        .update({ status: nextStatus, game_state: result.state, updated_at: nextUpdatedAt })
        .eq('room_code', currentRoomCode)
        .eq('updated_at', baseRow.updated_at)
        .select('room_code, status, game_state, updated_at');

      if (!updateErr && updatedRows && updatedRows.length > 0) {
        currentRoomData = updatedRows[0];
        handleRoomStateSync(currentRoomData);
        return { ok: true, row: updatedRows[0] };
      }
      baseRow = null;
      await new Promise((r) => setTimeout(r, 70 + Math.random() * 140));
    }
    return { ok: false, reason: 'conflict' };
  }

  // ==========================================
  // CREATE & JOIN ROOM (ANTI-SPAM + CAS)
  // ==========================================
  async function createRoom(hostName) {
    if (isCreatingRoom || isJoiningRoom || currentRoomCode) return;
    isCreatingRoom = true;
    setButtonLoadingState('btnCreateRoomSubmit', true, 'Membuat Room...');

    try {
      const client = initClient();
      if (!client) {
        window.UndercoverApp.showNotice('Tidak dapat terhubung ke server Supabase.', 'Koneksi Gagal');
        return;
      }
      hostName = (hostName || '').trim() || 'Host';
      const newHostId = generateUUID();

      // Garbage collection room > 2 jam
      try {
        const twoHoursAgo = new Date(Date.now() - 2 * 60 * 60 * 1000).toISOString();
        await client.from('undercover_rooms').delete().lt('updated_at', twoHoursAgo);
      } catch {}

      let code = generate6DigitCode();
      for (let i = 0; i < 5; i++) {
        const { data } = await client.from('undercover_rooms').select('room_code').eq('room_code', code).maybeSingle();
        if (!data) break;
        code = generate6DigitCode();
      }

      const initialGameState = {
        room_code: code,
        host_id: newHostId,
        phase: 'lobby',
        max_players: 12,
        mr_white_enabled: true,
        chat_enabled: true,
        word_category: 'mixed',
        usedWordIds: window.UndercoverWords ? window.UndercoverWords.loadUsedWordIds() : [],
        round: 1,
        words: { civilianWord: '', undercoverWord: '' },
        players: [
          {
            id: newHostId,
            name: hostName,
            is_host: true,
            alive: true,
            status: 'alive',
            disconnected: false,
            role: 'civilian',
            word: '',
            ready: false,
            vote: null
          }
        ],
        speaking_order: [],
        speaker_idx: 0,
        clues: [],
        kicked_ids: [],
        phase_ends_at: null,
        last_vote_result: null,
        mr_white_pending: null,
        winner: null
      };

      const { data: insertedRoom, error } = await client
        .from('undercover_rooms')
        .insert([{ room_code: code, status: 'lobby', game_state: initialGameState, updated_at: new Date().toISOString() }])
        .select('*')
        .maybeSingle();

      if (error) {
        window.UndercoverApp.showNotice('Gagal membuat room: ' + error.message, 'Gagal');
        return;
      }

      myPlayerId = newHostId;
      myPlayerName = hostName;
      isHost = true;
      currentRoomCode = code;
      unloadSignalSent = false;
      currentRoomData = insertedRoom || { room_code: code, status: 'lobby', game_state: initialGameState };
      saveSessionCache(code, myPlayerId, hostName);
      pushRoomHistoryGuard(code);
      subscribeToRoom(code);
      handleRoomStateSync(currentRoomData);
    } finally {
      isCreatingRoom = false;
      setButtonLoadingState('btnCreateRoomSubmit', false);
    }
  }

  async function joinRoom(playerName, roomCode) {
    if (isJoiningRoom || isCreatingRoom || currentRoomCode) return;
    isJoiningRoom = true;
    setButtonLoadingState('btnJoinRoomSubmit', true, 'Bergabung...');

    try {
      const client = initClient();
      if (!client) {
        window.UndercoverApp.showNotice('Tidak dapat terhubung ke server Supabase.', 'Koneksi Gagal');
        return;
      }
      playerName = (playerName || '').trim() || 'Agen';
      roomCode = (roomCode || '').trim();
      if (!/^\d{6}$/.test(roomCode)) {
        window.UndercoverApp.showNotice('Masukkan 6 digit kode room yang valid.', 'Kode Tidak Valid');
        return;
      }

      const candidateId = myPlayerId || generateUUID();
      let joinedRoom = null;
      let errReason = null;

      for (let attempt = 0; attempt < 6; attempt++) {
        const { data: room, error } = await client
          .from('undercover_rooms')
          .select('*')
          .eq('room_code', roomCode)
          .maybeSingle();

        if (error || !room) { errReason = `Room ${roomCode} tidak ditemukan.`; break; }
        if (room.status !== 'lobby') { errReason = `Permainan di room ${roomCode} sudah dimulai.`; break; }

        const state = JSON.parse(JSON.stringify(room.game_state));
        const existing = state.players.find((p) => p.id === candidateId);
        if (existing) {
          existing.disconnected = false;
          existing.disconnected_at = null;
          joinedRoom = room;
          break;
        }
        const maxPlayers = getMaxPlayers(state);
        if (state.players.length >= maxPlayers) {
          errReason = `Room sudah penuh (maksimal ${maxPlayers} pemain).`;
          break;
        }

        state.players.push({
          id: candidateId,
          name: playerName,
          is_host: false,
          alive: true,
          status: 'alive',
          disconnected: false,
          role: 'civilian',
          word: '',
          ready: false,
          vote: null
        });

        const { data: updatedRows, error: updErr } = await client
          .from('undercover_rooms')
          .update({ game_state: state, updated_at: new Date().toISOString() })
          .eq('room_code', roomCode)
          .eq('updated_at', room.updated_at)
          .select('*');

        if (!updErr && updatedRows && updatedRows.length > 0) {
          joinedRoom = updatedRows[0];
          break;
        }
      }

      if (errReason) { window.UndercoverApp.showNotice(errReason, 'Tidak Dapat Gabung'); return; }
      if (!joinedRoom) { window.UndercoverApp.showNotice('Gagal bergabung ke room. Coba lagi.', 'Gagal'); return; }

      myPlayerId = candidateId;
      myPlayerName = playerName;
      isHost = false;
      currentRoomCode = roomCode;
      unloadSignalSent = false;
      currentRoomData = joinedRoom;
      saveSessionCache(roomCode, myPlayerId, myPlayerName);
      pushRoomHistoryGuard(roomCode);
      subscribeToRoom(roomCode);
      handleRoomStateSync(currentRoomData);
    } finally {
      isJoiningRoom = false;
      setButtonLoadingState('btnJoinRoomSubmit', false);
    }
  }

  // ==========================================
  // ROOM CHAT (REALTIME BROADCAST)
  // ==========================================
  function initChatUI() {
    if (chatUIInitialized) return;
    chatUIInitialized = true;
    const btnOpen = document.getElementById('btnOpenRoomChat');
    const btnClose = document.getElementById('btnCloseRoomChat');
    const drawer = document.getElementById('roomChatDrawer');
    const form = document.getElementById('roomChatForm');
    const input = document.getElementById('inputRoomChat');

    if (btnOpen && drawer) {
      btnOpen.onclick = () => {
        window.UndercoverAudio.play('click');
        isChatOpen = true;
        chatUnreadCount = 0;
        updateChatBadge();
        drawer.classList.remove('hidden');
        drawer.style.display = 'flex';
        renderChatMessages();
      };
    }
    if (btnClose && drawer) {
      btnClose.onclick = () => {
        isChatOpen = false;
        drawer.classList.add('hidden');
        drawer.style.display = 'none';
      };
    }
    if (drawer) {
      drawer.onclick = (e) => {
        if (e.target === drawer) {
          isChatOpen = false;
          drawer.classList.add('hidden');
          drawer.style.display = 'none';
        }
      };
    }
    if (form && input) {
      form.onsubmit = (e) => {
        e.preventDefault();
        const text = (input.value || '').trim();
        if (!text || !activeChannel) return;
        const me = currentRoomData && currentRoomData.game_state && currentRoomData.game_state.players.find((p) => p.id === myPlayerId);
        const channelType = (me && !isPlayerAlive(me)) ? 'dead' : 'alive';
        activeChannel.send({
          type: 'broadcast',
          event: 'room_chat',
          payload: { id: generateUUID(), sender_id: myPlayerId, sender_name: myPlayerName, text, channel: channelType, ts: Date.now() }
        });
        input.value = '';
      };
    }
  }

  function updateChatBadge() {
    const badge = document.getElementById('chatUnreadBadge');
    if (!badge) return;
    if (chatUnreadCount > 0) {
      badge.textContent = chatUnreadCount > 99 ? '99+' : String(chatUnreadCount);
      badge.classList.remove('hidden');
      badge.style.display = 'inline-flex';
    } else {
      badge.classList.add('hidden');
      badge.style.display = 'none';
    }
  }

  function renderChatMessages() {
    const list = document.getElementById('roomChatMessages');
    const notice = document.getElementById('roomChatReadOnlyNotice');
    const badge = document.getElementById('roomChatChannelBadge');
    if (!list) return;

    const me = currentRoomData && currentRoomData.game_state && currentRoomData.game_state.players.find((p) => p.id === myPlayerId);
    const alive = !me || isPlayerAlive(me);
    if (badge) badge.textContent = alive ? 'Umum' : 'Penonton';
    if (notice) {
      notice.classList.toggle('hidden', alive);
      notice.style.display = alive ? 'none' : 'block';
    }

    const visible = chatMessages.filter((m) => (alive ? m.channel === 'alive' : true));
    list.innerHTML = '';
    visible.forEach((m) => {
      const div = document.createElement('div');
      div.className = 'chat-msg' + (m.sender_id === myPlayerId ? ' is-me' : '');
      const meta = document.createElement('div');
      meta.className = 'chat-msg-meta';
      meta.textContent = m.channel === 'dead' ? `[Penonton] ${m.sender_name}` : m.sender_name;
      const body = document.createElement('div');
      body.textContent = m.text;
      div.appendChild(meta);
      div.appendChild(body);
      list.appendChild(div);
    });
    list.scrollTop = list.scrollHeight;
  }

  function handleIncomingChat(payload) {
    if (!payload) return;
    const me = currentRoomData && currentRoomData.game_state && currentRoomData.game_state.players.find((p) => p.id === myPlayerId);
    const alive = !me || isPlayerAlive(me);
    if (payload.channel === 'dead' && alive) return;
    chatMessages.push(payload);
    if (chatMessages.length > 80) chatMessages.shift();
    if (isChatOpen) {
      renderChatMessages();
    } else if (payload.sender_id !== myPlayerId) {
      chatUnreadCount++;
      updateChatBadge();
    }
  }

  // ==========================================
  // REALTIME SUBSCRIPTION & GHOST CLEANUP
  // ==========================================
  function subscribeToRoom(roomCode) {
    const client = initClient();
    if (!client) return;
    if (activeChannel) supabaseClient.removeChannel(activeChannel);

    activeChannel = client
      .channel('undercover_room_' + roomCode, { config: { broadcast: { self: true } } })
      .on('postgres_changes', { event: '*', schema: 'public', table: 'undercover_rooms', filter: `room_code=eq.${roomCode}` }, (payload) => {
        if (payload.eventType === 'DELETE') {
          leaveRoom(false);
          window.UndercoverApp.showNotice('Room telah ditutup oleh Host.', 'Room Ditutup');
          return;
        }
        if (payload.new && payload.new.game_state) {
          handleRoomStateSync(payload.new);
        }
      })
      .on('broadcast', { event: 'room_chat' }, ({ payload }) => handleIncomingChat(payload))
      .subscribe(async (status) => {
        if (status === 'SUBSCRIBED' && currentRoomCode === roomCode && supabaseClient) {
          try {
            const { data: latestRow } = await supabaseClient
              .from('undercover_rooms')
              .select('room_code, status, game_state, updated_at')
              .eq('room_code', roomCode)
              .maybeSingle();
            if (latestRow && latestRow.game_state && currentRoomCode === roomCode) {
              const prevTs = currentRoomData && currentRoomData.updated_at;
              if (!prevTs || latestRow.updated_at !== prevTs) {
                handleRoomStateSync(latestRow);
              }
            }
          } catch {}
        }
      });
  }

  function migrateHostIfNeeded(state) {
    if (!state || !Array.isArray(state.players) || state.players.length === 0) return false;
    const currentHost = state.players.find((p) => p.id === state.host_id || p.is_host);
    const stale = !currentHost || (currentHost.disconnected && Date.now() - (currentHost.disconnected_at || 0) > 15000);
    if (!stale) return false;
    const nextHost = state.players.find((p) => !p.disconnected && isPlayerAlive(p))
      || state.players.find((p) => !p.disconnected)
      || state.players[0];
    if (!nextHost) return false;
    state.players.forEach((p) => { p.is_host = (p.id === nextHost.id); });
    state.host_id = nextHost.id;
    return true;
  }

  function cleanupGhostPlayers(state, isRoundEnd) {
    if (!state || !Array.isArray(state.players)) return false;
    let changed = false;
    if (state.phase === 'lobby') {
      const before = state.players.length;
      state.players = state.players.filter((p) => !(p.disconnected && !p.is_host && Date.now() - (p.disconnected_at || 0) > 20000));
      if (state.players.length !== before) changed = true;
    } else if (isRoundEnd) {
      state.players.forEach((p) => {
        if (p.disconnected && isPlayerAlive(p)) {
          p.alive = false;
          p.status = 'dead';
          changed = true;
        }
      });
    }
    if (migrateHostIfNeeded(state)) changed = true;
    return changed;
  }

  function updateHudControls(status, state) {
    initChatUI();
    const btnLeave = document.getElementById('btnHudLeaveRoom');
    const btnChat = document.getElementById('btnOpenRoomChat');
    if (btnLeave) {
      const show = Boolean(currentRoomCode && status && status !== 'finished');
      btnLeave.classList.toggle('hidden', !show);
      btnLeave.style.display = show ? 'inline-flex' : 'none';
    }
    const chatAllowed = Boolean(currentRoomCode && state && state.chat_enabled !== false && status === 'playing');
    if (btnChat) {
      btnChat.classList.toggle('hidden', !chatAllowed);
      btnChat.style.display = chatAllowed ? 'inline-flex' : 'none';
    }
  }

  function handleRoomStateSync(roomRecord) {
    currentRoomData = roomRecord;
    const state = roomRecord.game_state;
    const status = roomRecord.status;

    const me = state.players.find((p) => p.id === myPlayerId);
    if (!me && myPlayerId && currentRoomCode === roomRecord.room_code) {
      const wasKicked = Array.isArray(state.kicked_ids) && state.kicked_ids.includes(myPlayerId);
      leaveRoom(false);
      if (wasKicked) window.UndercoverApp.showNotice('Kamu telah dikeluarkan oleh Host dari room.', 'Dikeluarkan');
      return;
    }
    if (me) {
      isHost = Boolean(me.is_host);
      const hostObj = state.players.find((p) => p.id === state.host_id || p.is_host);
      const hostStale = !hostObj || (hostObj.disconnected && Date.now() - (hostObj.disconnected_at || 0) > 15000);
      if (hostStale && !isMigratingHost && status !== 'finished') {
        const firstConn = state.players.find((p) => !p.disconnected);
        if (firstConn && firstConn.id === myPlayerId) {
          isMigratingHost = true;
          updateRoomStateAtomically((freshState, st) => {
            if (!cleanupGhostPlayers(freshState, false)) return { abort: 'no_change' };
            return { status: st, state: freshState };
          }).finally(() => { isMigratingHost = false; });
        }
      }
    }

    updateHudControls(status, state);

    if (status === 'lobby') {
      renderLobby(state);
    } else if (status === 'playing') {
      const phase = state.phase;
      if (phase === 'word_reveal') renderWordReveal(state);
      else if (phase === 'clue') renderCluePhase(state);
      else if (phase === 'discussion') renderDiscussionPhase(state);
      else if (phase === 'voting') renderVotingPhase(state);
      else if (phase === 'vote_result') renderVoteResultPhase(state);
      else if (phase === 'mr_white_guess') renderMrWhiteGuessPhase(state);
    } else if (status === 'finished') {
      renderGameOver(state);
    }
  }

  // ==========================================
  // LOBBY SCREEN
  // ==========================================
  function clearPhaseRenderKeys() {
    lastWordRevealKey = null;
    lastClueKey = null;
    lastDiscussionKey = null;
    lastVotingKey = null;
    lastVoteResultKey = null;
    lastMrWhiteKey = null;
  }

  function renderLobby(state) {
    clearAllTimers();
    clearPhaseRenderKeys();
    window.UndercoverApp.setHudSecretWord(null, false);
    window.UndercoverApp.switchScreen('screenOnlineLobby');
    window.UndercoverApp.setHudStatus(`LOBI: ${state.room_code}`);

    document.getElementById('onlineRoomCodeDisplay').textContent = state.room_code;
    const maxPlayers = getMaxPlayers(state);
    document.getElementById('onlinePlayerCountBadge').textContent = `${state.players.length} / ${maxPlayers} Pemain`;

    const rosterList = document.getElementById('onlineLobbyRosterList');
    rosterList.innerHTML = '';
    state.players.forEach((p) => {
      const isMe = p.id === myPlayerId;
      const canKick = isHost && !p.is_host && !isMe;
      const row = document.createElement('div');
      row.className = 'roster-item' + (isMe ? ' is-me' : '');
      row.innerHTML = `
        <div class="roster-name-wrap">
          ${p.is_host ? `<span class="roster-host-icon">${window.UndercoverIcons.get('crown')}</span>` : ''}
          <span class="roster-name">${p.name} ${isMe ? '(Kamu)' : ''}</span>
        </div>
        <div style="display:flex; align-items:center; gap:6px;">
          <span class="roster-status-badge" style="${p.disconnected ? 'border-color:rgba(239,68,68,0.45); color:#fca5a5;' : ''}">
            ${p.disconnected ? 'Terputus' : (p.is_host ? 'Host' : 'Siap')}
          </span>
          ${canKick ? `<button type="button" class="btn-kick-player" title="Keluarkan">${window.UndercoverIcons.get('cross')}</button>` : ''}
        </div>
      `;
      if (canKick) {
        row.querySelector('.btn-kick-player').onclick = () => {
          window.UndercoverAudio.play('click');
          kickPlayer(p.id);
        };
      }
      rosterList.appendChild(row);
    });

    const hostCtrl = document.getElementById('onlineHostControls');
    const guestSum = document.getElementById('onlineGuestSummary');
    const btnStart = document.getElementById('btnStartOnlineGame');
    const comp = computeComposition(Math.max(4, state.players.length), Boolean(state.mr_white_enabled));

    if (isHost) {
      hostCtrl.classList.remove('hidden');
      hostCtrl.style.display = 'flex';
      guestSum.classList.add('hidden');
      btnStart.classList.remove('hidden');

      document.getElementById('onlineMaxPlayersValue').textContent = maxPlayers;
      document.getElementById('btnOnlineMaxMinus').disabled = maxPlayers <= Math.max(4, state.players.length);
      document.getElementById('btnOnlineMaxPlus').disabled = maxPlayers >= 20;

      const catSelect = document.getElementById('selectOnlineCategory');
      catSelect.value = state.word_category || 'mixed';
      const updateOnlineWordCounter = (cat, usedArr) => {
        const lbl = document.getElementById('onlineWordRemainingLabel');
        if (!lbl || !window.UndercoverWords) return;
        const stats = window.UndercoverWords.getPoolStats(cat || 'mixed', usedArr || []);
        const isEn = window.UndercoverApp && window.UndercoverApp.isEnglishUi && window.UndercoverApp.isEnglishUi();
        lbl.textContent = isEn
          ? `Words Left: ${stats.remaining}/${stats.total}`
          : `Sisa Kata: ${stats.remaining}/${stats.total}`;
      };
      updateOnlineWordCounter(state.word_category || 'mixed', state.usedWordIds || []);
      catSelect.onchange = () => {
        updateOnlineWordCounter(catSelect.value, state.usedWordIds || []);
        updateRoomStateAtomically((s, st) => {
          if (st !== 'lobby') return { abort: 'not_lobby' };
          s.word_category = catSelect.value;
          return { status: st, state: s };
        });
      };

      const btnResetOnlineWords = document.getElementById('btnResetOnlineWords');
      if (btnResetOnlineWords) {
        btnResetOnlineWords.onclick = () => {
          const activeCat = catSelect.value || 'mixed';
          const nextUsed = window.UndercoverWords.resetUsedWordIds(activeCat, state.usedWordIds || []);
          updateOnlineWordCounter(activeCat, nextUsed);
          const isEn = window.UndercoverApp && window.UndercoverApp.isEnglishUi && window.UndercoverApp.isEnglishUi();
          window.UndercoverApp.showToast(
            isEn ? 'Word history reset for this category' : 'Riwayat kata untuk kategori ini telah direset'
          );
          updateRoomStateAtomically((s, st) => {
            if (st !== 'lobby') return { abort: 'not_lobby' };
            s.usedWordIds = nextUsed;
            return { status: st, state: s };
          });
        };
      }

      const btnMw = document.getElementById('btnToggleOnlineMrWhite');
      btnMw.textContent = state.mr_white_enabled ? 'Aktif' : 'Nonaktif';
      btnMw.style.color = state.mr_white_enabled ? 'var(--spy-emerald)' : 'var(--text-muted)';
      btnMw.onclick = () => {
        window.UndercoverAudio.play('click');
        updateRoomStateAtomically((s, st) => {
          if (st !== 'lobby') return { abort: 'not_lobby' };
          s.mr_white_enabled = !s.mr_white_enabled;
          return { status: st, state: s };
        });
      };

      const btnChat = document.getElementById('btnToggleOnlineChat');
      const chatOn = state.chat_enabled !== false;
      btnChat.textContent = chatOn ? 'Aktif' : 'Nonaktif';
      btnChat.style.color = chatOn ? 'var(--spy-emerald)' : 'var(--text-muted)';
      btnChat.onclick = () => {
        window.UndercoverAudio.play('click');
        updateRoomStateAtomically((s, st) => {
          if (st !== 'lobby') return { abort: 'not_lobby' };
          s.chat_enabled = (s.chat_enabled === false);
          return { status: st, state: s };
        });
      };

      document.getElementById('onlineHostCompSummary').textContent =
        `Komposisi (${state.players.length} pemain): ${comp.civilian} Civilian, ${comp.undercover} Undercover, ${comp.mrWhite} Mr. White`;

      btnStart.disabled = (state.players.length < 4 || state.players.length > maxPlayers);
    } else {
      hostCtrl.classList.add('hidden');
      hostCtrl.style.display = 'none';
      guestSum.classList.remove('hidden');
      guestSum.style.display = 'flex';
      btnStart.classList.add('hidden');

      document.getElementById('onlineGuestCompText').textContent =
        `Komposisi: ${comp.civilian} Civilian, ${comp.undercover} Undercover, ${comp.mrWhite} Mr. White`;
      document.getElementById('onlineGuestSettingsText').textContent =
        `Kategori: ${state.word_category || 'mixed'} | Room Chat: ${state.chat_enabled !== false ? 'Aktif' : 'Nonaktif'}`;
    }
  }

  function adjustMaxPlayers(delta) {
    if (!isHost || !currentRoomData) return;
    const state = currentRoomData.game_state;
    const currentMax = getMaxPlayers(state);
    const minAllowed = Math.max(4, state.players.length);
    const nextMax = Math.min(20, Math.max(minAllowed, currentMax + delta));
    if (nextMax === currentMax) return;
    state.max_players = nextMax;
    renderLobby(state);

    if (maxPlayersDebounceTimer) clearTimeout(maxPlayersDebounceTimer);
    maxPlayersDebounceTimer = setTimeout(async () => {
      maxPlayersDebounceTimer = null;
      await updateRoomStateAtomically((s, st) => {
        if (st !== 'lobby') return { abort: 'not_lobby' };
        s.max_players = Math.min(20, Math.max(Math.max(4, s.players.length), nextMax));
        return { status: st, state: s };
      });
    }, 250);
  }

  async function kickPlayer(targetId) {
    if (!isHost || !currentRoomData || !targetId || targetId === myPlayerId) return;
    await updateRoomStateAtomically((s, st) => {
      if (st !== 'lobby' || s.host_id !== myPlayerId) return { abort: 'not_allowed' };
      const idx = s.players.findIndex((p) => p.id === targetId && !p.is_host);
      if (idx === -1) return { abort: 'not_found' };
      s.players.splice(idx, 1);
      if (!Array.isArray(s.kicked_ids)) s.kicked_ids = [];
      if (!s.kicked_ids.includes(targetId)) s.kicked_ids.push(targetId);
      return { status: st, state: s };
    });
  }

  function shuffleArray(arr) {
    const a = arr.slice();
    for (let i = a.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
  }

  function buildSpeakingOrder(players, round) {
    const aliveIds = shuffleArray(players.filter(isPlayerAlive).map((p) => p.id));
    if (round === 1 && aliveIds.length > 1) {
      const first = players.find((p) => p.id === aliveIds[0]);
      if (first && first.role === 'mr_white') {
        const swapIdx = aliveIds.findIndex((id) => {
          const pl = players.find((x) => x.id === id);
          return pl && pl.role !== 'mr_white';
        });
        if (swapIdx > 0) [aliveIds[0], aliveIds[swapIdx]] = [aliveIds[swapIdx], aliveIds[0]];
      }
    }
    return aliveIds;
  }

  async function startOnlineGame() {
    if (!isHost || !currentRoomData || isStartingGame) return;
    isStartingGame = true;
    try {
      await updateRoomStateAtomically((s, st) => {
        if (st !== 'lobby') return { abort: 'already_started' };
        const maxPlayers = getMaxPlayers(s);
        if (s.players.length < 4 || s.players.length > maxPlayers) return { abort: 'invalid_count' };

        const pair = window.UndercoverWords.pickRandomWordPair(s.word_category || 'mixed', s.usedWordIds || []);
        if (pair.poolReset && window.UndercoverApp && window.UndercoverApp.showToast) {
          window.UndercoverApp.showToast(window.UndercoverApp.getReshuffleMessage());
        }
        const comp = computeComposition(s.players.length, Boolean(s.mr_white_enabled));
        const pool = [];
        for (let i = 0; i < comp.civilian; i++) pool.push('civilian');
        for (let i = 0; i < comp.undercover; i++) pool.push('undercover');
        for (let i = 0; i < comp.mrWhite; i++) pool.push('mr_white');
        const roles = shuffleArray(pool);

        s.usedWordIds = pair.usedWordIds;
        s.words = { id: pair.id, civilianWord: pair.civilianWord, undercoverWord: pair.undercoverWord };
        s.round = 1;
        s.players.forEach((p, idx) => {
          p.alive = true;
          p.status = 'alive';
          p.ready = false;
          p.vote = null;
          p.role = roles[idx];
          p.word = p.role === 'civilian' ? pair.civilianWord : (p.role === 'undercover' ? pair.undercoverWord : '');
        });
        s.speaking_order = buildSpeakingOrder(s.players, 1);
        s.speaker_idx = 0;
        s.clues = [];
        s.phase = 'word_reveal';
        s.phase_started_at = Date.now();
        s.phase_duration_ms = 15000;
        s.phase_ends_at = s.phase_started_at + s.phase_duration_ms;
        return { status: 'playing', state: s };
      });
    } finally {
      isStartingGame = false;
    }
  }

  // ==========================================
  // WORD REVEAL & CLUE PHASE
  // ==========================================
  function renderWordReveal(state) {
    const me = state.players.find((p) => p.id === myPlayerId);
    if (me) window.UndercoverApp.setHudSecretWord(me.word, me.role === 'mr_white');

    const btn = document.getElementById('btnConfirmWordReveal');
    const notReady = state.players.filter((p) => !p.ready && !p.disconnected).length;
    btn.disabled = Boolean(me && me.ready);
    btn.textContent = (me && me.ready) ? `Menunggu Agen Lain (${notReady})...` : 'Saya Siap';
    btn.onclick = async () => {
      window.UndercoverAudio.play('click');
      btn.disabled = true;
      await syncReadyState(false);
    };

    const revealKey = `${state.round}:word_reveal:${state.phase_started_at || state.phase_ends_at || 1}`;
    if (lastWordRevealKey === revealKey) return;
    lastWordRevealKey = revealKey;

    clearAllTimers();
    clearPhaseRenderKeys();
    lastWordRevealKey = revealKey;
    window.UndercoverApp.switchScreen('screenWordReveal');
    window.UndercoverApp.setHudStatus('DOSSIER RAHASIA');

    document.getElementById('wordRevealPlayerLabel').textContent = me ? me.name : 'Agen';
    const valEl = document.getElementById('wordRevealValue');
    const hintEl = document.getElementById('wordRevealRoleHint');
    if (me && me.role === 'mr_white') {
      valEl.textContent = 'KAMU MR. WHITE';
      valEl.style.color = 'var(--spy-danger)';
      hintEl.textContent = 'Tebak kata rahasia Civilian jika kamu tereliminasi!';
    } else {
      valEl.textContent = me ? me.word : '-';
      valEl.style.color = 'var(--spy-amber-soft)';
      hintEl.textContent = 'Jangan menyebut kata ini saat memberikan petunjuk.';
    }

    const timerBadge = document.getElementById('wordRevealTimerBadge');
    timerBadge.classList.remove('hidden');
    const endsAt = resolveLocalEndsAt(state, 15000);
    const updateT = async () => {
      const remain = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
      timerBadge.textContent = `${remain}s`;
      if (remain <= 0) {
        clearInterval(wordRevealCountdownTimer);
        wordRevealCountdownTimer = null;
        if ((me && !me.ready) || isHostOrDesignatedFallback(state)) await syncReadyState(true);
      }
    };
    timerBadge.textContent = `${Math.max(0, Math.ceil((endsAt - Date.now()) / 1000))}s`;
    wordRevealCountdownTimer = setInterval(updateT, 1000);
  }

  async function syncReadyState(forceTimeout) {
    if (isReadySubmitting || !currentRoomData) return;
    isReadySubmitting = true;
    try {
      await updateRoomStateAtomically((s, st) => {
        if (st !== 'playing' || s.phase !== 'word_reveal') return { abort: 'stale' };
        const me = s.players.find((p) => p.id === myPlayerId);
        if (me) {
          me.ready = true;
          me.disconnected = false;
          me.disconnected_at = null;
        }
        const connected = s.players.filter((p) => !(p.disconnected && Date.now() - (p.disconnected_at || 0) > 15000));
        const allReady = connected.length > 0 && connected.every((p) => p.ready);
        if (allReady || forceTimeout) {
          if (forceTimeout) cleanupGhostPlayers(s, true);
          s.phase = 'clue';
          s.speaker_idx = 0;
          s.clues = [];
          s.speaking_order = buildSpeakingOrder(s.players, s.round || 1);
          s.phase_started_at = Date.now();
          s.phase_duration_ms = 25000;
          s.phase_ends_at = s.phase_started_at + s.phase_duration_ms;
          return { status: st, state: s };
        }
        return { status: st, state: s };
      });
    } finally {
      isReadySubmitting = false;
    }
  }

  function renderCluePhase(state) {
    const me = state.players.find((p) => p.id === myPlayerId);
    if (me) window.UndercoverApp.setHudSecretWord(me.word, me.role === 'mr_white');

    const speakerId = (state.speaking_order || [])[state.speaker_idx || 0];
    const speaker = state.players.find((p) => p.id === speakerId);
    const clueKey = `${state.round}:${state.speaker_idx}:${speakerId}:${(state.clues || []).length}`;
    if (lastClueKey === clueKey) return;

    clearAllTimers();
    clearPhaseRenderKeys();
    lastClueKey = clueKey;
    window.UndercoverApp.switchScreen('screenCluePhase');
    window.UndercoverApp.setHudStatus(`RONDE ${state.round || 1}`);
    document.getElementById('clueRoundLabel').textContent = `Ronde ${state.round || 1} — Fase Petunjuk`;
    document.getElementById('clueOfflineBox').classList.add('hidden');

    const isMyTurn = Boolean(me && isPlayerAlive(me) && speakerId === myPlayerId);
    document.getElementById('clueTurnBanner').textContent = isMyTurn
      ? 'Giliranmu! Ketik 1 petunjuk sekarang.'
      : `Menunggu Petunjuk dari: ${speaker ? speaker.name : '-'}`;

    const inputBox = document.getElementById('clueInputBox');
    const inputEl = document.getElementById('inputClueText');
    const errEl = document.getElementById('clueValidationError');
    const submitBtn = document.getElementById('btnSubmitClue');
    if (isMyTurn) {
      inputBox.classList.remove('hidden');
      inputEl.disabled = false;
      inputEl.readOnly = false;
      inputEl.value = '';
      submitBtn.disabled = false;
      errEl.classList.add('hidden');
      const handleClueSubmit = async () => {
        const clue = (inputEl.value || '').trim();
        if (!clue) {
          errEl.textContent = 'Petunjuk tidak boleh kosong.';
          errEl.classList.remove('hidden');
          return;
        }
        if (me.word && clue.toLowerCase().includes(me.word.toLowerCase())) {
          errEl.textContent = 'Dilarang menyebut kata rahasiamu sendiri!';
          errEl.classList.remove('hidden');
          return;
        }
        errEl.classList.add('hidden');
        submitBtn.disabled = true;
        await submitClueOnline(clue, speakerId);
        submitBtn.disabled = false;
      };
      submitBtn.onclick = handleClueSubmit;
      inputEl.onkeydown = (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          handleClueSubmit();
        }
      };
      setTimeout(() => { try { inputEl.focus(); } catch {} }, 50);
    } else {
      inputBox.classList.add('hidden');
      inputEl.onkeydown = null;
    }

    const board = document.getElementById('clueBoardList');
    board.innerHTML = '';
    (state.clues || []).forEach((c) => {
      const row = document.createElement('div');
      row.className = 'clue-item';
      row.innerHTML = `<span class="clue-author">${c.name}</span><span class="clue-text">${c.text}</span>`;
      board.appendChild(row);
    });

    const timerBadge = document.getElementById('clueTimerBadge');
    timerBadge.classList.remove('hidden');
    const endsAt = resolveLocalEndsAt(state, 25000);
    const tick = async () => {
      const remain = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
      timerBadge.textContent = `${remain}s`;
      if (remain <= 0) {
        clearInterval(clueCountdownTimer);
        clueCountdownTimer = null;
        if (isMyTurn) {
          await submitClueOnline('[Waktu Habis]', speakerId);
        } else if (isHostOrDesignatedFallback(state)) {
          setTimeout(() => submitClueOnline('[Waktu Habis]', speakerId), 2000);
        }
      }
    };
    timerBadge.textContent = `${Math.max(0, Math.ceil((endsAt - Date.now()) / 1000))}s`;
    clueCountdownTimer = setInterval(tick, 1000);

    if (isHost && (!speaker || !isPlayerAlive(speaker) || (speaker.disconnected && Date.now() - (speaker.disconnected_at || 0) > 15000))) {
      setTimeout(() => submitClueOnline('[Terputus]', speakerId), 1500);
    }
  }

  async function submitClueOnline(clueText, expectedSpeakerId) {
    if (isSubmittingClue || !currentRoomData) return;
    isSubmittingClue = true;
    try {
      await updateRoomStateAtomically((s, st) => {
        if (st !== 'playing' || s.phase !== 'clue') return { abort: 'stale' };
        const me = s.players.find((p) => p.id === myPlayerId);
        if (me) { me.disconnected = false; me.disconnected_at = null; }
        const currentSid = (s.speaking_order || [])[s.speaker_idx || 0];
        if (expectedSpeakerId && currentSid !== expectedSpeakerId) return { abort: 'speaker_changed' };
        const speaker = s.players.find((p) => p.id === currentSid);
        if (!Array.isArray(s.clues)) s.clues = [];
        s.clues.push({ id: currentSid, name: speaker ? speaker.name : 'Agen', text: clueText.slice(0, 30) });
        s.speaker_idx = (s.speaker_idx || 0) + 1;
        if (s.speaker_idx >= (s.speaking_order || []).length) {
          s.phase = 'discussion';
          s.phase_started_at = Date.now();
          s.phase_duration_ms = 90000;
          s.phase_ends_at = s.phase_started_at + s.phase_duration_ms;
        } else {
          s.phase_started_at = Date.now();
          s.phase_duration_ms = 25000;
          s.phase_ends_at = s.phase_started_at + s.phase_duration_ms;
        }
        return { status: st, state: s };
      });
    } finally {
      isSubmittingClue = false;
    }
  }

  // ==========================================
  // DISCUSSION, VOTING (45s + 10s WARNING) & RESULT (6s)
  // ==========================================
  function renderDiscussionPhase(state) {
    const me = state.players.find((p) => p.id === myPlayerId);
    if (me) window.UndercoverApp.setHudSecretWord(me.word, me.role === 'mr_white');

    const btnSkip = document.getElementById('btnSkipToVoting');
    btnSkip.disabled = !isHost;
    btnSkip.textContent = isHost ? 'Lanjut ke Voting' : 'Menunggu Host ke Voting...';
    btnSkip.onclick = async () => {
      if (!isHost) return;
      btnSkip.disabled = true;
      window.UndercoverAudio.play('gavel');
      await moveToVotingPhase();
    };

    const discKey = `${state.round}:discussion:${state.phase_started_at || state.phase_ends_at || 1}`;
    if (lastDiscussionKey === discKey) return;

    clearAllTimers();
    clearPhaseRenderKeys();
    lastDiscussionKey = discKey;
    window.UndercoverApp.switchScreen('screenDiscussion');
    window.UndercoverApp.setHudStatus('DISKUSI');

    const board = document.getElementById('discussionClueBoard');
    board.innerHTML = '';
    (state.clues || []).forEach((c) => {
      const row = document.createElement('div');
      row.className = 'clue-item';
      row.innerHTML = `<span class="clue-author">${c.name}</span><span class="clue-text">${c.text}</span>`;
      board.appendChild(row);
    });

    const endsAt = resolveLocalEndsAt(state, 90000);
    const digits = document.getElementById('discussionTimerDigits');
    const tick = async () => {
      const remain = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
      const m = String(Math.floor(remain / 60)).padStart(2, '0');
      const s = String(remain % 60).padStart(2, '0');
      if (digits) digits.textContent = `${m}:${s}`;
      if (remain <= 0) {
        clearInterval(discussionCountdownTimer);
        discussionCountdownTimer = null;
        if (isHostOrDesignatedFallback(state)) await moveToVotingPhase();
      }
    };
    tick();
    discussionCountdownTimer = setInterval(tick, 1000);
  }

  async function moveToVotingPhase() {
    await updateRoomStateAtomically((s, st) => {
      if (st !== 'playing' || s.phase !== 'discussion') return { abort: 'stale' };
      s.phase = 'voting';
      s.phase_started_at = Date.now();
      s.phase_duration_ms = 45000;
      s.phase_ends_at = s.phase_started_at + s.phase_duration_ms;
      s.players.forEach((p) => { p.vote = null; });
      return { status: st, state: s };
    });
  }

  function updateVotingDynamicUI(state, remainSec) {
    const me = state.players.find((p) => p.id === myPlayerId);
    const hasVoted = Boolean(me && me.vote !== null && me.vote !== undefined);
    const alivePlayers = state.players.filter(isPlayerAlive);
    const pendingVoters = alivePlayers.filter((p) => p.vote === null || p.vote === undefined);

    const list = document.getElementById('votingTargetList');
    if (list && (!isPlayerAlive(me) || hasVoted)) {
      list.querySelectorAll('.target-card').forEach((c) => {
        c.classList.add('disabled');
        c.classList.remove('selected');
        c.onclick = null;
      });
    }

    const btn = document.getElementById('btnConfirmVote');
    if (btn) {
      if (!isPlayerAlive(me)) {
        btn.textContent = 'Kamu Sudah Tereliminasi (Menonton)';
        btn.disabled = true;
      } else if (hasVoted) {
        btn.textContent = `Suara Terkirim (Menunggu ${pendingVoters.length} agen...)`;
        btn.disabled = true;
      } else {
        btn.textContent = 'Kirim Suara Voting';
        btn.disabled = false;
      }
    }

    const urgentBanner = document.getElementById('votingUrgentWarning');
    const pendingNamesEl = document.getElementById('votingPendingNames');
    if (urgentBanner && pendingNamesEl && typeof remainSec === 'number') {
      if (remainSec <= 10 && remainSec > 0 && pendingVoters.length > 0) {
        pendingNamesEl.textContent = pendingVoters.map((p) => p.name).join(', ');
        urgentBanner.classList.remove('hidden');
        urgentBanner.style.display = 'flex';
      } else {
        urgentBanner.classList.add('hidden');
        urgentBanner.style.display = 'none';
      }
    }
  }

  function renderVotingPhase(state) {
    const me = state.players.find((p) => p.id === myPlayerId);
    if (me) window.UndercoverApp.setHudSecretWord(me.word, me.role === 'mr_white');

    const votingKey = `${state.round}:voting:${state.phase_started_at || state.phase_ends_at || 1}`;
    const isSameVotingRound = (lastVotingKey === votingKey);

    if (isSameVotingRound) {
      const digits = document.getElementById('votingTimerDigits');
      const curRem = digits ? parseInt(digits.textContent, 10) : 45;
      updateVotingDynamicUI(state, Number.isFinite(curRem) ? curRem : 45);
      return;
    }

    clearAllTimers();
    clearPhaseRenderKeys();
    lastVotingKey = votingKey;
    selectedVoteTargetId = null;

    window.UndercoverApp.switchScreen('screenVoting');
    window.UndercoverApp.setHudStatus('VOTING');

    const hasVoted = Boolean(me && me.vote !== null && me.vote !== undefined);
    const alivePlayers = state.players.filter(isPlayerAlive);

    const list = document.getElementById('votingTargetList');
    list.innerHTML = '';

    alivePlayers.forEach((p) => {
      const card = document.createElement('div');
      card.className = 'target-card' + ((!isPlayerAlive(me) || hasVoted) ? ' disabled' : '');
      card.dataset.playerId = p.id;
      card.innerHTML = `<span class="target-name">${p.name}</span><div class="target-radio-indicator"></div>`;
      if (isPlayerAlive(me) && !hasVoted) {
        card.onclick = () => {
          list.querySelectorAll('.target-card').forEach((c) => c.classList.remove('selected'));
          card.classList.add('selected');
          selectedVoteTargetId = p.id;
          window.UndercoverAudio.play('click');
        };
      }
      list.appendChild(card);
    });

    const btn = document.getElementById('btnConfirmVote');
    btn.onclick = async () => {
      if (!selectedVoteTargetId) {
        window.UndercoverApp.showNotice('Pilih 1 agen terlebih dahulu.', 'Pilih Target');
        return;
      }
      window.UndercoverAudio.play('click');
      btn.disabled = true;
      await submitVoteOnline(selectedVoteTargetId);
    };

    const endsAt = resolveLocalEndsAt(state, 45000);
    const digits = document.getElementById('votingTimerDigits');

    const tick = async () => {
      const remain = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
      if (digits) digits.textContent = `${remain}s`;
      const latestState = (currentRoomData && currentRoomData.game_state) || state;
      updateVotingDynamicUI(latestState, remain);
      if (remain <= 0) {
        clearInterval(votingCountdownTimer);
        votingCountdownTimer = null;
        if (isHostOrDesignatedFallback(latestState)) {
          await finalizeVotingOnTimeout(latestState.phase_started_at || latestState.phase_ends_at);
        }
      }
    };
    const initRem = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
    if (digits) digits.textContent = `${initRem}s`;
    updateVotingDynamicUI(state, initRem);
    votingCountdownTimer = setInterval(tick, 1000);
  }

  function resolveVotingState(state, alivePlayers) {
    const counts = {};
    alivePlayers.forEach((p) => {
      if (p.vote) counts[p.vote] = (counts[p.vote] || 0) + 1;
    });
    let maxVotes = 0;
    let targetId = null;
    Object.keys(counts).forEach((tid) => {
      if (counts[tid] > maxVotes) { maxVotes = counts[tid]; targetId = tid; }
    });
    const eliminated = targetId ? state.players.find((p) => p.id === targetId && isPlayerAlive(p)) : null;
    if (eliminated) {
      eliminated.alive = false;
      eliminated.status = 'dead';
    }
    state.last_vote_result = {
      counts,
      eliminated: eliminated ? { id: eliminated.id, name: eliminated.name, role: eliminated.role } : null,
      result_start_time: Date.now()
    };
    state.phase = 'vote_result';
    state.phase_started_at = Date.now();
    state.phase_duration_ms = 6000;
    state.phase_ends_at = null;
    return { status: 'playing', state };
  }

  async function finalizeVotingOnTimeout(expectedMarker) {
    if (isSubmittingVote) return;
    isSubmittingVote = true;
    try {
      await updateRoomStateAtomically((s, st) => {
        if (st !== 'playing' || s.phase !== 'voting') return { abort: 'not_voting' };
        const marker = s.phase_started_at || s.phase_ends_at;
        if (expectedMarker && marker && marker !== expectedMarker) return { abort: 'mismatch' };
        if (isHost && s.phase_ends_at && Date.now() < s.phase_ends_at - 1000) return { abort: 'not_expired' };
        return resolveVotingState(s, s.players.filter(isPlayerAlive));
      });
    } finally {
      isSubmittingVote = false;
    }
  }

  async function submitVoteOnline(targetId) {
    if (isSubmittingVote) return;
    isSubmittingVote = true;
    try {
      await updateRoomStateAtomically((s, st) => {
        if (st !== 'playing' || s.phase !== 'voting') return { abort: 'not_voting' };
        const me = s.players.find((p) => p.id === myPlayerId);
        const target = s.players.find((p) => p.id === targetId);
        if (!isPlayerAlive(me) || !isPlayerAlive(target)) return { abort: 'invalid' };
        me.disconnected = false;
        me.disconnected_at = null;
        if (me.vote === null || me.vote === undefined) me.vote = targetId;
        const alive = s.players.filter(isPlayerAlive);
        const connected = alive.filter((p) => !(p.disconnected && Date.now() - (p.disconnected_at || 0) > 15000));
        if (connected.length > 0 && connected.every((p) => p.vote !== null && p.vote !== undefined)) {
          return resolveVotingState(s, alive);
        }
        return { status: st, state: s };
      });
    } finally {
      isSubmittingVote = false;
    }
  }

  function renderVoteResultPhase(state) {
    const res = state.last_vote_result || { counts: {}, eliminated: null, result_start_time: Date.now() };
    const voteResKey = `${state.round}:vote_result:${res.result_start_time || 1}`;
    if (lastVoteResultKey === voteResKey) return;

    clearAllTimers();
    clearPhaseRenderKeys();
    lastVoteResultKey = voteResKey;
    window.UndercoverApp.switchScreen('screenVoteResult');
    window.UndercoverApp.setHudStatus('HASIL VOTING');
    const roleLabel = (r) => r === 'civilian' ? 'Civilian' : (r === 'undercover' ? 'Undercover' : 'Mr. White');

    document.getElementById('voteResultEliminatedText').textContent = res.eliminated
      ? `${res.eliminated.name} tereliminasi! Perannya: [${roleLabel(res.eliminated.role)}]`
      : 'Tidak ada agen yang tereliminasi pada ronde ini.';

    const list = document.getElementById('voteResultList');
    list.innerHTML = '';
    Object.keys(res.counts || {}).sort((a, b) => res.counts[b] - res.counts[a]).forEach((pid) => {
      const pl = state.players.find((p) => p.id === pid);
      const row = document.createElement('div');
      row.className = 'roster-item';
      row.innerHTML = `<span class="roster-name">${pl ? pl.name : pid}</span><span class="roster-status-badge">${res.counts[pid]} suara</span>`;
      list.appendChild(row);
    });

    const btn = document.getElementById('btnContinueAfterVote');
    btn.disabled = !isHost;
    btn.textContent = isHost ? 'Lanjut' : 'Menunggu Host...';
    btn.onclick = async () => { if (isHost) await proceedAfterVoteResult(); };

    const localStartTime = Date.now();
    const transitionMarker = res.result_start_time || localStartTime;
    const digits = document.getElementById('voteResultTimerDigits');
    const bar = document.getElementById('voteResultProgressBar');
    voteResultCountdownTimer = setInterval(async () => {
      const remainMs = Math.max(0, 6000 - (Date.now() - localStartTime));
      if (digits) digits.textContent = `${Math.ceil(remainMs / 1000)}s`;
      if (bar) bar.style.width = `${(remainMs / 6000) * 100}%`;
      if (remainMs <= 0) {
        clearInterval(voteResultCountdownTimer);
        voteResultCountdownTimer = null;
        if (isHostOrDesignatedFallback(state) && voteResultTransitionedAt !== transitionMarker) {
          voteResultTransitionedAt = transitionMarker;
          await proceedAfterVoteResult();
        }
      }
    }, 200);
  }

  async function proceedAfterVoteResult() {
    await updateRoomStateAtomically((s, st) => {
      if (st !== 'playing' || s.phase !== 'vote_result') return { abort: 'stale' };
      cleanupGhostPlayers(s, true);
      s.players.forEach((p) => { p.vote = null; });

      const elim = s.last_vote_result && s.last_vote_result.eliminated;
      if (elim && elim.role === 'mr_white') {
        s.phase = 'mr_white_guess';
        s.mr_white_pending = elim;
        s.phase_started_at = Date.now();
        s.phase_duration_ms = 20000;
        s.phase_ends_at = s.phase_started_at + s.phase_duration_ms;
        return { status: st, state: s };
      }
      if (checkOnlineWin(s)) {
        s.phase = 'finished';
        return { status: 'finished', state: s };
      }
      s.round = (s.round || 1) + 1;
      s.phase = 'clue';
      s.clues = [];
      s.speaker_idx = 0;
      s.speaking_order = buildSpeakingOrder(s.players, s.round);
      s.phase_started_at = Date.now();
      s.phase_duration_ms = 25000;
      s.phase_ends_at = s.phase_started_at + s.phase_duration_ms;
      return { status: 'playing', state: s };
    });
  }

  function renderMrWhiteGuessPhase(state) {
    const pending = state.mr_white_pending || {};
    const mwKey = `${state.round}:mr_white_guess:${pending.id || ''}:${state.phase_started_at || state.phase_ends_at || 1}`;
    if (lastMrWhiteKey === mwKey) return;

    clearAllTimers();
    clearPhaseRenderKeys();
    lastMrWhiteKey = mwKey;
    window.UndercoverApp.switchScreen('screenMrWhiteGuess');
    window.UndercoverApp.setHudStatus('MR. WHITE');
    const isMeMw = pending.id === myPlayerId;
    document.getElementById('mrWhiteGuessNameLabel').textContent = `Tebakan: ${pending.name || 'Mr. White'}`;

    const inputBox = document.getElementById('mrWhiteGuessInputBox');
    const waitText = document.getElementById('mrWhiteGuessWaitingText');
    const input = document.getElementById('inputMrWhiteGuess');
    const btn = document.getElementById('btnSubmitMrWhiteGuess');
    input.value = '';
    input.disabled = false;
    input.readOnly = false;
    btn.disabled = false;

    if (isMeMw) {
      inputBox.classList.remove('hidden');
      inputBox.style.display = 'block';
      waitText.classList.add('hidden');
      const doSubmit = () => submitMrWhiteGuess(input.value);
      btn.onclick = doSubmit;
      input.onkeydown = (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          doSubmit();
        }
      };
      setTimeout(() => { try { input.focus(); } catch {} }, 60);
    } else {
      inputBox.classList.add('hidden');
      inputBox.style.display = 'none';
      waitText.classList.remove('hidden');
      input.onkeydown = null;
    }

    const endsAt = resolveLocalEndsAt(state, 20000);
    const badge = document.getElementById('mrWhiteGuessTimerBadge');
    if (badge) badge.textContent = `${Math.max(0, Math.ceil((endsAt - Date.now()) / 1000))}s`;
    mrWhiteCountdownTimer = setInterval(async () => {
      const remain = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
      if (badge) badge.textContent = `${remain}s`;
      if (remain <= 0) {
        clearInterval(mrWhiteCountdownTimer);
        mrWhiteCountdownTimer = null;
        if (isMeMw) {
          await submitMrWhiteGuess(input.value);
        } else if (isHostOrDesignatedFallback(state)) {
          setTimeout(() => submitMrWhiteGuess(''), 4000);
        }
      }
    }, 1000);
  }

  async function submitMrWhiteGuess(guessRaw) {
    if (isSubmittingMrWhiteGuess || !currentRoomData) return;
    isSubmittingMrWhiteGuess = true;
    const btn = document.getElementById('btnSubmitMrWhiteGuess');
    if (btn) btn.disabled = true;
    try {
      await updateRoomStateAtomically((s, st) => {
        if (st !== 'playing' || s.phase !== 'mr_white_guess') return { abort: 'stale' };
        const me = s.players.find((p) => p.id === myPlayerId);
        if (me) { me.disconnected = false; me.disconnected_at = null; }
        const guess = (guessRaw || '').trim().toLowerCase();
        const target = (s.words && s.words.civilianWord || '').trim().toLowerCase();
        if (guess && guess === target) {
          s.winner = 'mr_white';
          s.phase = 'finished';
          return { status: 'finished', state: s };
        }
        if (checkOnlineWin(s)) {
          s.phase = 'finished';
          return { status: 'finished', state: s };
        }
        s.round = (s.round || 1) + 1;
        s.phase = 'clue';
        s.clues = [];
        s.speaker_idx = 0;
        s.speaking_order = buildSpeakingOrder(s.players, s.round);
        s.phase_started_at = Date.now();
        s.phase_duration_ms = 25000;
        s.phase_ends_at = s.phase_started_at + s.phase_duration_ms;
        return { status: 'playing', state: s };
      });
    } finally {
      isSubmittingMrWhiteGuess = false;
      if (btn) btn.disabled = false;
    }
  }

  function checkOnlineWin(state) {
    const alive = state.players.filter(isPlayerAlive);
    const civ = alive.filter((p) => p.role === 'civilian').length;
    const uc = alive.filter((p) => p.role === 'undercover').length;
    const mw = alive.filter((p) => p.role === 'mr_white').length;
    if (uc === 0 && mw === 0) { state.winner = 'civilian'; return true; }
    if (uc + mw >= civ || civ <= 1) { state.winner = 'undercover'; return true; }
    return false;
  }

  function renderGameOver(state) {
    clearAllTimers();
    clearSessionCache();
    window.UndercoverApp.setHudSecretWord(null, false);
    window.UndercoverApp.switchScreen('screenGameOver');
    window.UndercoverApp.setHudStatus('SELESAI');
    window.UndercoverAudio.play('victory');

    const titleEl = document.getElementById('gameOverTitle');
    const descEl = document.getElementById('gameOverDesc');
    if (state.winner === 'civilian') {
      titleEl.textContent = 'CIVILIAN MENANG!';
      descEl.textContent = 'Seluruh agen penyusup berhasil dieliminasi.';
    } else if (state.winner === 'mr_white') {
      titleEl.textContent = 'MR. WHITE MENANG!';
      descEl.textContent = 'Mr. White berhasil menebak kata rahasia Civilian!';
    } else {
      titleEl.textContent = 'UNDERCOVER MENANG!';
      descEl.textContent = 'Para penyusup berhasil menguasai operasi.';
    }

    document.getElementById('gameOverCivilianWord').textContent = (state.words && state.words.civilianWord) || '-';
    document.getElementById('gameOverUndercoverWord').textContent = (state.words && state.words.undercoverWord) || '-';

    const roleLabel = (r) => r === 'civilian' ? 'Civilian' : (r === 'undercover' ? 'Undercover' : 'Mr. White');
    const rosterEl = document.getElementById('gameOverRoster');
    rosterEl.innerHTML = '';
    state.players.forEach((p) => {
      const row = document.createElement('div');
      row.className = 'roster-item';
      row.innerHTML = `
        <span class="roster-name">${p.name} ${p.id === myPlayerId ? '(Kamu)' : ''} (${isPlayerAlive(p) ? 'Selamat' : 'Gugur'})</span>
        <span class="roster-status-badge">${roleLabel(p.role)}</span>
      `;
      rosterEl.appendChild(row);
    });

    const score = state.players.filter(isPlayerAlive).length * 100 + (state.round || 1) * 50;
    const reportKey = currentRoomCode || 'online';
    if (lastReportedOverRoom !== reportKey) {
      lastReportedOverRoom = reportKey;
      window.UndercoverApp.reportScoreToPortal(score);
    }

    if (isHost && currentRoomCode && gameOverCleanupRoom !== currentRoomCode) {
      gameOverCleanupRoom = currentRoomCode;
      const roomToDelete = currentRoomCode;
      setTimeout(async () => {
        try {
          const client = initClient();
          if (client) await client.from('undercover_rooms').delete().eq('room_code', roomToDelete);
        } catch {}
      }, 30000);
    }
  }

  async function leaveRoom(shouldSync = true) {
    if (isLeavingRoom) return;
    isLeavingRoom = true;
    try {
      clearAllTimers();
      lastReportedOverRoom = null;
      if (maxPlayersDebounceTimer) { clearTimeout(maxPlayersDebounceTimer); maxPlayersDebounceTimer = null; }
      const leavingCode = currentRoomCode;
      const leavingId = myPlayerId;
      const client = initClient();

      if (shouldSync && leavingCode && leavingId && client) {
        try {
          const { data: freshRow } = await client
            .from('undercover_rooms')
            .select('room_code, status, game_state, updated_at')
            .eq('room_code', leavingCode)
            .maybeSingle();
          if (freshRow && freshRow.game_state) {
            const s = freshRow.game_state;
            const idx = s.players.findIndex((p) => p.id === leavingId);
            if (idx !== -1) {
              const wasHost = Boolean(s.players[idx].is_host);
              s.players.splice(idx, 1);
              if (s.players.length === 0) {
                await client.from('undercover_rooms').delete().eq('room_code', leavingCode);
              } else {
                if (wasHost) {
                  s.players[0].is_host = true;
                  s.host_id = s.players[0].id;
                }
                let nextStatus = freshRow.status;
                if (freshRow.status === 'playing' && checkOnlineWin(s)) {
                  s.phase = 'finished';
                  nextStatus = 'finished';
                }
                await client
                  .from('undercover_rooms')
                  .update({ status: nextStatus, game_state: s, updated_at: new Date().toISOString() })
                  .eq('room_code', leavingCode);
              }
            }
          }
        } catch {}
      }

      clearSessionCache();
      if (activeChannel && supabaseClient) {
        try { await supabaseClient.removeChannel(activeChannel); } catch {}
        activeChannel = null;
      }
      currentRoomCode = null;
      currentRoomData = null;
      myPlayerId = null;
      myPlayerName = '';
      isHost = false;
      hasHistoryGuard = false;
      unloadSignalSent = false;
      clearPhaseRenderKeys();
      chatMessages = [];
      chatUnreadCount = 0;
      isChatOpen = false;
      updateChatBadge();
      updateHudControls(null, null);
      window.UndercoverApp.setHudSecretWord(null, false);
      window.UndercoverApp.switchScreen('screenMainMenu');
    } finally {
      isLeavingRoom = false;
    }
  }

  window.UndercoverOnlineEngine = {
    createRoom,
    joinRoom,
    adjustMaxPlayers,
    startOnlineGame,
    leaveRoom,
    restoreSessionOnLoad,
    isInRoom: () => Boolean(currentRoomCode)
  };
})();
