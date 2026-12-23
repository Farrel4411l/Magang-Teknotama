/**
 * TeknoTools — ListWeDo Personal Bucket List & Life Quest RPG (100% Client-Side localStorage, textContent-strict ES6)
 *
 * Adapted faithfully from Ivandi-Astin-Kaya/ListWeDo-Personal-and-Shared-Bucket-List (Personal + RPG mode):
 * - Main Quests (50/100/200/400 XP) & Side Quests (10/25/50 XP, max 10 XP-earning per Main Quest)
 * - Level curve: round(50 * level^1.5) & 8 bilingual ranks
 * - Quest streak & daily login streak with 1 weekly safety day (Monday reset)
 * - 5-minute fast-complete 50 XP/day cap & streak multiplier (+5% per 7d, max +20%)
 * - Today's Focus (max 5 Side Quests, +10 XP daily completion bonus, yesterday's suggestions)
 * - 7 Personal Achievements, What You Learn reflection modal, JSON export/import backup
 * - Zero Supabase, zero login, zero cloud upload, zero innerHTML XSS
 */
(function () {
  'use strict';

  var root = document.getElementById('tkt-listwedo-tool');
  if (!root) return;

  var STORAGE_KEY = 'tkt_listwedo_personal_v1';
  var isId = (root.getAttribute('data-lang') || 'id') === 'id';

  var MAIN_XP = { small: 50, medium: 100, large: 200, epic: 400 };
  var SIDE_XP = { small: 10, medium: 25, large: 50 };
  var CATEGORIES = ['travel', 'career', 'health', 'learning', 'life', 'other'];

  var CAT_LABELS = isId
    ? { travel: 'Perjalanan', career: 'Karier', health: 'Kesehatan', learning: 'Belajar', life: 'Hidup', other: 'Lainnya' }
    : { travel: 'Travel', career: 'Career', health: 'Health', learning: 'Learning', life: 'Life', other: 'Other' };

  var SIZE_LABELS = isId
    ? { small: 'Kecil', medium: 'Sedang', large: 'Besar', epic: 'Epic' }
    : { small: 'Small', medium: 'Medium', large: 'Large', epic: 'Epic' };

  var ACHIEVEMENT_DEFS = [
    { code: 'first_side', xp: 20, id: 'Langkah Pertama', en: 'First Step', descId: 'Selesaikan 1 Side Quest', descEn: 'Complete 1 Side Quest' },
    { code: 'first_main', xp: 50, id: 'Satu Tujuan Tuntas', en: 'First Main Quest', descId: 'Selesaikan 1 Main Quest', descEn: 'Complete 1 Main Quest' },
    { code: 'side_10', xp: 30, id: 'Sepuluh Langkah', en: 'Ten Side Quests', descId: 'Selesaikan 10 Side Quest', descEn: 'Complete 10 Side Quests' },
    { code: 'main_5', xp: 100, id: 'Lima Tujuan', en: 'Five Main Quests', descId: 'Selesaikan 5 Main Quest', descEn: 'Complete 5 Main Quests' },
    { code: 'quest_streak_7', xp: 50, id: 'Konsisten Sepekan', en: 'A Steady Week', descId: 'Capai quest streak 7 hari', descEn: 'Reach a 7-day quest streak' },
    { code: 'quest_streak_30', xp: 200, id: 'Sebulan Berjalan', en: 'A Month in Motion', descId: 'Capai quest streak 30 hari', descEn: 'Reach a 30-day quest streak' },
    { code: 'first_learning', xp: 20, id: 'Mendapat Pelajaran', en: 'First Reflection', descId: 'Tulis catatan What You Learn', descEn: 'Save a What You Learn note' }
  ];

  function pad2(n) { return n < 10 ? '0' + n : String(n); }

  function localDateStr(dateObj) {
    var d = dateObj || new Date();
    return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
  }

  function parseDateStr(str) {
    if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
    var p = str.split('-').map(Number);
    return new Date(p[0], p[1] - 1, p[2]);
  }

  function dayDiff(fromStr, toStr) {
    var a = parseDateStr(fromStr);
    var b = parseDateStr(toStr);
    if (!a || !b) return 999;
    return Math.round((b.getTime() - a.getTime()) / 86400000);
  }

  function mondayOfWeek(dateStr) {
    var d = parseDateStr(dateStr) || new Date();
    var day = d.getDay();
    var diff = day === 0 ? -6 : 1 - day;
    d.setDate(d.getDate() + diff);
    return localDateStr(d);
  }

  function yesterdayStr(todayStr) {
    var d = parseDateStr(todayStr) || new Date();
    d.setDate(d.getDate() - 1);
    return localDateStr(d);
  }

  function uid(prefix) {
    return prefix + '_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 7);
  }

  function defaultState() {
    return {
      version: 1,
      profile: {
        name: isId ? 'Petualang' : 'Adventurer',
        xp_total: 0,
        streak_quest_current: 0,
        streak_quest_best: 0,
        last_quest_date: null,
        quest_safety_week: null,
        streak_login_current: 0,
        streak_login_best: 0,
        last_login_date: null,
        login_safety_week: null
      },
      items: [],
      focus_by_date: {},
      focus_bonus_dates: {},
      fast_xp_by_date: {},
      achievements: []
    };
  }

  function sanitizeState(raw) {
    var def = defaultState();
    if (!raw || typeof raw !== 'object' || !raw.profile || !Array.isArray(raw.items)) {
      return def;
    }
    return {
      version: 1,
      profile: {
        name: String(raw.profile.name || def.profile.name).slice(0, 24),
        xp_total: Math.max(0, Number(raw.profile.xp_total) || 0),
        streak_quest_current: Math.max(0, parseInt(raw.profile.streak_quest_current, 10) || 0),
        streak_quest_best: Math.max(0, parseInt(raw.profile.streak_quest_best, 10) || 0),
        last_quest_date: typeof raw.profile.last_quest_date === 'string' ? raw.profile.last_quest_date : null,
        quest_safety_week: typeof raw.profile.quest_safety_week === 'string' ? raw.profile.quest_safety_week : null,
        streak_login_current: Math.max(0, parseInt(raw.profile.streak_login_current, 10) || 0),
        streak_login_best: Math.max(0, parseInt(raw.profile.streak_login_best, 10) || 0),
        last_login_date: typeof raw.profile.last_login_date === 'string' ? raw.profile.last_login_date : null,
        login_safety_week: typeof raw.profile.login_safety_week === 'string' ? raw.profile.login_safety_week : null
      },
      items: raw.items.filter(function (it) { return it && typeof it === 'object' && it.id && it.title; }).map(function (it) {
        return {
          id: String(it.id),
          title: String(it.title).slice(0, 200),
          category: CATEGORIES.indexOf(it.category) !== -1 ? it.category : 'life',
          target_year: Math.min(2100, Math.max(2000, parseInt(it.target_year, 10) || new Date().getFullYear())),
          main_xp_size: MAIN_XP[it.main_xp_size] ? it.main_xp_size : 'medium',
          done: !!it.done,
          xp_awarded: !!it.xp_awarded,
          what_you_learn: String(it.what_you_learn || '').slice(0, 5000),
          created_at: Number(it.created_at) || Date.now(),
          steps: Array.isArray(it.steps) ? it.steps.filter(function (s) { return s && s.id && s.title; }).map(function (s) {
            return {
              id: String(s.id),
              title: String(s.title).slice(0, 200),
              xp_size: SIDE_XP[s.xp_size] ? s.xp_size : 'medium',
              done: !!s.done,
              closed_without_xp: !!s.closed_without_xp,
              xp_claimed: !!s.xp_claimed,
              created_at: Number(s.created_at) || Date.now()
            };
          }) : []
        };
      }),
      focus_by_date: (raw.focus_by_date && typeof raw.focus_by_date === 'object') ? raw.focus_by_date : {},
      focus_bonus_dates: (raw.focus_bonus_dates && typeof raw.focus_bonus_dates === 'object') ? raw.focus_bonus_dates : {},
      fast_xp_by_date: (raw.fast_xp_by_date && typeof raw.fast_xp_by_date === 'object') ? raw.fast_xp_by_date : {},
      achievements: Array.isArray(raw.achievements) ? raw.achievements.filter(function (a) { return a && a.code; }) : []
    };
  }

  function loadState() {
    try {
      var raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) return defaultState();
      return sanitizeState(JSON.parse(raw));
    } catch (e) {
      return defaultState();
    }
  }

  var state = loadState();
  var activeTab = 'list';
  var filterYear = 'all';
  var filterStatus = 'all';
  var filterCat = 'all';
  var modalItemId = null;

  function saveState() {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch (e) {}
  }

  function questLevel(total) {
    var level = 1;
    var left = Math.max(0, Math.floor(Number(total) || 0));
    while (level < 999) {
      var cost = Math.round(50 * Math.pow(level, 1.5));
      if (left < cost) {
        return { level: level, xp_in_level: left, xp_to_next: cost };
      }
      left -= cost;
      level++;
    }
    return { level: level, xp_in_level: left, xp_to_next: 100 };
  }

  function questTitle(level) {
    var rows = isId
      ? [[25, 'Legenda'], [20, 'Pahlawan'], [16, 'Veteran'], [12, 'Pengejar Mimpi'], [8, 'Penjelajah'], [5, 'Petualang'], [3, 'Pejalan'], [1, 'Pemula']]
      : [[25, 'Legend'], [20, 'Hero'], [16, 'Veteran'], [12, 'Dream Chaser'], [8, 'Explorer'], [5, 'Adventurer'], [3, 'Wanderer'], [1, 'Beginner']];
    for (var i = 0; i < rows.length; i++) {
      if (level >= rows[i][0]) return rows[i][1];
    }
    return isId ? 'Pemula' : 'Beginner';
  }

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  // Banner helper
  var bannerEl = document.getElementById('lwd-banner');
  var bannerTimer = null;
  function showBanner(msg) {
    bannerEl.textContent = msg;
    bannerEl.classList.remove('hidden');
    if (bannerTimer) clearTimeout(bannerTimer);
    bannerTimer = setTimeout(function () { bannerEl.classList.add('hidden'); }, 4500);
  }

  function getEffectiveQuestStreak() {
    var p = state.profile;
    if (!p.last_quest_date) return 0;
    var today = localDateStr();
    var gap = dayDiff(p.last_quest_date, today);
    var wk = mondayOfWeek(today);
    if (gap > 2 || (gap === 2 && p.quest_safety_week && p.quest_safety_week >= wk)) {
      return 0;
    }
    return p.streak_quest_current;
  }

  function touchDailyLogin() {
    var today = localDateStr();
    var p = state.profile;
    if (p.last_login_date === today) return 0;

    var wk = mondayOfWeek(today);
    var gap = p.last_login_date ? dayDiff(p.last_login_date, today) : 999;
    var cur = 1;
    var safeWk = p.login_safety_week;
    if (gap === 1) {
      cur = p.streak_login_current + 1;
    } else if (gap === 2 && p.login_safety_week !== wk) {
      cur = p.streak_login_current + 1;
      safeWk = wk;
    }
    p.streak_login_current = cur;
    p.streak_login_best = Math.max(p.streak_login_best, cur);
    p.last_login_date = today;
    p.login_safety_week = safeWk;

    var reward = 5;
    var milestones = { 3: 10, 7: 30, 14: 60, 30: 150, 60: 300, 100: 500 };
    if (milestones[cur]) reward += milestones[cur];
    else if (cur > 100 && (cur - 100) % 30 === 0) reward += 150;

    p.xp_total += reward;
    saveState();
    return reward;
  }

  function updateQuestStreak() {
    var today = localDateStr();
    var p = state.profile;
    if (p.last_quest_date === today) return p.streak_quest_current;

    var wk = mondayOfWeek(today);
    var gap = p.last_quest_date ? dayDiff(p.last_quest_date, today) : 999;
    var cur = 1;
    var safeWk = p.quest_safety_week;
    if (gap === 1) {
      cur = p.streak_quest_current + 1;
    } else if (gap === 2 && p.quest_safety_week !== wk) {
      cur = p.streak_quest_current + 1;
      safeWk = wk;
    }
    p.streak_quest_current = cur;
    p.streak_quest_best = Math.max(p.streak_quest_best, cur);
    p.last_quest_date = today;
    p.quest_safety_week = safeWk;
    return cur;
  }

  function countStats() {
    var mainDone = 0;
    var sideDone = 0;
    state.items.forEach(function (it) {
      if (it.done) mainDone++;
      it.steps.forEach(function (s) {
        if (s.done) sideDone++;
      });
    });
    return { mainDone: mainDone, sideDone: sideDone };
  }

  function unlockAchievements(learningNow) {
    var stats = countStats();
    var streak = state.profile.streak_quest_current;
    var existing = {};
    state.achievements.forEach(function (a) { existing[a.code] = true; });

    var unlockedNames = [];
    var extraXp = 0;
    var today = localDateStr();

    ACHIEVEMENT_DEFS.forEach(function (def) {
      if (existing[def.code]) return;
      var ok = false;
      if (def.code === 'first_side' && stats.sideDone >= 1) ok = true;
      if (def.code === 'side_10' && stats.sideDone >= 10) ok = true;
      if (def.code === 'first_main' && stats.mainDone >= 1) ok = true;
      if (def.code === 'main_5' && stats.mainDone >= 5) ok = true;
      if (def.code === 'quest_streak_7' && streak >= 7) ok = true;
      if (def.code === 'quest_streak_30' && streak >= 30) ok = true;
      if (def.code === 'first_learning' && learningNow) ok = true;
      if (ok) {
        state.achievements.push({ code: def.code, xp: def.xp, unlocked_at: today });
        state.profile.xp_total += def.xp;
        extraXp += def.xp;
        unlockedNames.push(isId ? def.id : def.en);
      }
    });

    return { names: unlockedNames, extraXp: extraXp };
  }

  function getTodayFocusIds() {
    var today = localDateStr();
    var arr = state.focus_by_date[today];
    return Array.isArray(arr) ? arr : [];
  }

  function findStep(stepId) {
    for (var i = 0; i < state.items.length; i++) {
      var item = state.items[i];
      for (var j = 0; j < item.steps.length; j++) {
        if (item.steps[j].id === stepId) {
          return { item: item, step: item.steps[j] };
        }
      }
    }
    return null;
  }

  function checkFocusBonus() {
    var today = localDateStr();
    if (state.focus_bonus_dates[today]) return 0;
    var ids = getTodayFocusIds().filter(function (sid) { return !!findStep(sid); });
    if (!ids.length) return 0;
    var allDone = ids.every(function (sid) {
      var found = findStep(sid);
      return found && (found.step.done || found.item.done);
    });
    if (allDone) {
      state.focus_bonus_dates[today] = true;
      state.profile.xp_total += 10;
      return 10;
    }
    return 0;
  }

  function awardToast(messages, beforeLevel) {
    var afterLevel = questLevel(state.profile.xp_total).level;
    if (afterLevel > beforeLevel) {
      messages.push((isId ? 'Naik level ke Level ' : 'Level up to Level ') + afterLevel + ' (' + questTitle(afterLevel) + ')');
    }
    if (messages.length) {
      showBanner(messages.join(' • '));
    }
  }

  function toggleFocus(stepId) {
    var today = localDateStr();
    var list = getTodayFocusIds().slice();
    var idx = list.indexOf(stepId);
    if (idx !== -1) {
      list.splice(idx, 1);
      state.focus_by_date[today] = list;
      saveState();
      renderAll();
      return;
    }
    if (list.length >= 5) {
      showBanner(isId ? 'Fokus Hari Ini maksimal 5 Side Quest.' : "Today's Focus can include up to 5 Side Quests.");
      return;
    }
    list.push(stepId);
    state.focus_by_date[today] = list;
    saveState();
    renderAll();
  }

  function completeSideQuest(item, step) {
    if (item.done) return;
    if (step.done) {
      step.done = false;
      step.closed_without_xp = false;
      saveState();
      renderAll();
      return;
    }

    var beforeLevel = questLevel(state.profile.xp_total).level;
    step.done = true;
    step.closed_without_xp = false;

    var gained = 0;
    var streak = updateQuestStreak();

    if (!step.xp_claimed) {
      var claimedCount = item.steps.filter(function (s) { return s.xp_claimed; }).length;
      if (claimedCount < 10) {
        var base = SIDE_XP[step.xp_size] || 25;
        var mult = 1 + Math.min(4, Math.floor(streak / 7)) * 0.05;
        var amt = Math.round(base * mult);

        var isFast = (Date.now() - (step.created_at || 0)) < 300000;
        if (isFast) {
          var today = localDateStr();
          var used = Number(state.fast_xp_by_date[today]) || 0;
          amt = Math.min(amt, Math.max(0, 50 - used));
          if (amt > 0) state.fast_xp_by_date[today] = used + amt;
        }
        if (amt > 0) {
          step.xp_claimed = true;
          state.profile.xp_total += amt;
          gained = amt;
        }
      }
    }

    var msgs = [];
    if (gained > 0) msgs.push('+' + gained + ' XP');
    var focusBonus = checkFocusBonus();
    if (focusBonus > 0) msgs.push((isId ? 'Bonus Fokus Hari Ini +' : "Today's Focus Bonus +") + focusBonus + ' XP');

    var ach = unlockAchievements(false);
    if (ach.names.length) msgs.push((isId ? 'Terbuka: ' : 'Unlocked: ') + ach.names.join(', ') + ' (+' + ach.extraXp + ' XP)');

    saveState();
    awardToast(msgs, beforeLevel);
    renderAll();
    if (window.dataLayer) window.dataLayer.push({ event: 'teknotools_tool_calculate', tool_id: 'listwedo-bucket-list', action: 'complete_side_quest' });
  }

  // DOM refs
  var profileNameInput = document.getElementById('lwd-profile-name');
  var levelRankEl = document.getElementById('lwd-level-rank');
  var qStreakEl = document.getElementById('lwd-quest-streak');
  var lStreakEl = document.getElementById('lwd-login-streak');
  var xpTextEl = document.getElementById('lwd-xp-text');
  var xpBarEl = document.getElementById('lwd-xp-bar');
  var xpTrackEl = document.getElementById('lwd-xp-track');
  var focusBadgeEl = document.getElementById('lwd-focus-tab-badge');

  var tabBtns = {
    list: document.getElementById('lwd-tab-btn-list'),
    today: document.getElementById('lwd-tab-btn-today'),
    profile: document.getElementById('lwd-tab-btn-profile')
  };
  var panels = {
    list: document.getElementById('lwd-panel-list'),
    today: document.getElementById('lwd-panel-today'),
    profile: document.getElementById('lwd-panel-profile')
  };

  var addForm = document.getElementById('lwd-add-form');
  var titleInput = document.getElementById('lwd-title');
  var catInput = document.getElementById('lwd-category');
  var yearInput = document.getElementById('lwd-year');
  var mainSizeInput = document.getElementById('lwd-main-size');
  var sideSizeInput = document.getElementById('lwd-side-size');
  var stepsInput = document.getElementById('lwd-steps');

  var yearTabs = document.getElementById('lwd-year-tabs');
  var statusTabs = document.getElementById('lwd-status-tabs');
  var catTabs = document.getElementById('lwd-cat-tabs');
  var questGrid = document.getElementById('lwd-quest-grid');

  var focusCountEl = document.getElementById('lwd-focus-count');
  var focusListEl = document.getElementById('lwd-focus-list');
  var focusSuggestWrap = document.getElementById('lwd-focus-suggest-wrap');
  var focusSuggestList = document.getElementById('lwd-focus-suggest-list');

  var statXpEl = document.getElementById('lwd-stat-xp');
  var statLevelEl = document.getElementById('lwd-stat-level');
  var statQStreakEl = document.getElementById('lwd-stat-qstreak');
  var statLStreakEl = document.getElementById('lwd-stat-lstreak');
  var statMainEl = document.getElementById('lwd-stat-main');
  var statSideEl = document.getElementById('lwd-stat-side');
  var achGridEl = document.getElementById('lwd-achievements-grid');

  var exportBtn = document.getElementById('lwd-export-btn');
  var importInput = document.getElementById('lwd-import-input');
  var resetBtn = document.getElementById('lwd-reset-btn');

  var modal = document.getElementById('lwd-modal');
  var modalQuestTitle = document.getElementById('lwd-modal-quest-title');
  var modalWarn = document.getElementById('lwd-modal-warn');
  var modalLearnInput = document.getElementById('lwd-learn-input');
  var modalCancel = document.getElementById('lwd-modal-cancel');
  var modalSave = document.getElementById('lwd-modal-save');

  function openModal(item) {
    modalItemId = item.id;
    modalQuestTitle.textContent = item.title;
    modalLearnInput.value = item.what_you_learn || '';
    var hasUnfinished = !item.done && item.steps.some(function (s) { return !s.done; });
    modalWarn.classList.toggle('hidden', !hasUnfinished);
    modal.classList.remove('hidden');
    modalLearnInput.focus();
  }

  function closeModal() {
    modalItemId = null;
    modal.classList.add('hidden');
  }

  modalCancel.addEventListener('click', closeModal);
  modal.addEventListener('click', function (e) {
    if (e.target === modal) closeModal();
  });

  modalSave.addEventListener('click', function () {
    if (!modalItemId) return;
    var item = state.items.find(function (x) { return x.id === modalItemId; });
    if (!item) { closeModal(); return; }

    var beforeLevel = questLevel(state.profile.xp_total).level;
    var note = modalLearnInput.value.trim().slice(0, 5000);
    item.what_you_learn = note;

    var msgs = [];
    if (!item.done) {
      item.done = true;
      item.steps.forEach(function (s) {
        if (!s.done) s.closed_without_xp = true;
      });
      updateQuestStreak();
      if (!item.xp_awarded) {
        var amt = MAIN_XP[item.main_xp_size] || 100;
        item.xp_awarded = true;
        state.profile.xp_total += amt;
        msgs.push((isId ? 'Main Quest selesai! +' : 'Main Quest completed! +') + amt + ' XP');
      }
      var fBonus = checkFocusBonus();
      if (fBonus > 0) msgs.push((isId ? 'Bonus Fokus +' : 'Focus Bonus +') + fBonus + ' XP');
    } else {
      msgs.push(isId ? 'Catatan refleksi tersimpan.' : 'Reflection saved.');
    }

    var ach = unlockAchievements(note.length > 0);
    if (ach.names.length) msgs.push((isId ? 'Terbuka: ' : 'Unlocked: ') + ach.names.join(', ') + ' (+' + ach.extraXp + ' XP)');

    saveState();
    closeModal();
    awardToast(msgs, beforeLevel);
    renderAll();
    if (window.dataLayer) window.dataLayer.push({ event: 'teknotools_tool_calculate', tool_id: 'listwedo-bucket-list', action: 'complete_main_quest' });
  });

  var TAB_ACTIVE = 'min-h-[42px] rounded-xl px-2 py-2 text-xs sm:text-sm font-bold transition-all bg-white dark:bg-tech-card text-slate-950 dark:text-white shadow-sm';
  var TAB_IDLE = 'min-h-[42px] rounded-xl px-2 py-2 text-xs sm:text-sm font-bold transition-all text-slate-600 dark:text-slate-300 hover:text-slate-950 dark:hover:text-white';

  function setTab(key) {
    activeTab = key;
    ['list', 'today', 'profile'].forEach(function (k) {
      var isAct = k === key;
      tabBtns[k].className = (k === 'today' ? (isAct ? TAB_ACTIVE : TAB_IDLE) + ' inline-flex items-center justify-center gap-1.5' : (isAct ? TAB_ACTIVE : TAB_IDLE) + (k === 'profile' ? ' truncate' : ''));
      tabBtns[k].setAttribute('aria-selected', isAct ? 'true' : 'false');
      panels[k].classList.toggle('hidden', !isAct);
    });
  }

  Object.keys(tabBtns).forEach(function (k) {
    tabBtns[k].addEventListener('click', function () { setTab(k); });
  });

  function makeChip(label, active, onClick) {
    var b = el('button', active
      ? 'px-3 py-1 rounded-full text-xs font-bold bg-brand-600 text-white transition-colors'
      : 'px-3 py-1 rounded-full text-xs font-bold border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-dark text-slate-600 dark:text-slate-300 hover:border-brand-400 transition-colors', label);
    b.type = 'button';
    b.addEventListener('click', onClick);
    return b;
  }

  function renderProfileHeader() {
    var lv = questLevel(state.profile.xp_total);
    var rank = questTitle(lv.level);
    var pct = lv.xp_to_next > 0 ? Math.min(100, Math.round((lv.xp_in_level / lv.xp_to_next) * 100)) : 0;

    if (document.activeElement !== profileNameInput) {
      profileNameInput.value = state.profile.name;
    }
    levelRankEl.textContent = 'Level ' + lv.level + ' · ' + rank;
    var effQ = getEffectiveQuestStreak();
    qStreakEl.textContent = isId
      ? ('Streak quest ' + effQ + ' hari · rekor ' + state.profile.streak_quest_best)
      : ('Quest streak ' + effQ + 'd · best ' + state.profile.streak_quest_best);
    lStreakEl.textContent = isId
      ? ('Streak kunjungan ' + state.profile.streak_login_current + ' hari · rekor ' + state.profile.streak_login_best)
      : ('Login streak ' + state.profile.streak_login_current + 'd · best ' + state.profile.streak_login_best);
    xpTextEl.textContent = lv.xp_in_level + ' / ' + lv.xp_to_next + ' XP';
    xpBarEl.style.width = pct + '%';
    xpTrackEl.setAttribute('aria-valuenow', String(pct));

    var validFocus = getTodayFocusIds().filter(function (sid) { return !!findStep(sid); });
    focusBadgeEl.textContent = String(validFocus.length);
  }

  function renderFilters() {
    // Years
    while (yearTabs.firstChild) yearTabs.removeChild(yearTabs.firstChild);
    var yearsMap = {};
    state.items.forEach(function (it) { yearsMap[it.target_year] = true; });
    var years = Object.keys(yearsMap).sort();
    yearTabs.appendChild(makeChip(isId ? 'Semua Tahun' : 'All Years', filterYear === 'all', function () {
      filterYear = 'all';
      renderAll();
    }));
    years.forEach(function (yr) {
      yearTabs.appendChild(makeChip(yr, filterYear === yr, function () {
        filterYear = yr;
        renderAll();
      }));
    });

    // Status
    while (statusTabs.firstChild) statusTabs.removeChild(statusTabs.firstChild);
    var stRows = isId
      ? [['all', 'Semua'], ['active', 'Berjalan'], ['done', 'Selesai']]
      : [['all', 'All'], ['active', 'Active'], ['done', 'Completed']];
    stRows.forEach(function (row) {
      statusTabs.appendChild(makeChip(row[1], filterStatus === row[0], function () {
        filterStatus = row[0];
        renderAll();
      }));
    });

    // Categories
    while (catTabs.firstChild) catTabs.removeChild(catTabs.firstChild);
    catTabs.appendChild(makeChip(isId ? 'Semua Kategori' : 'All Categories', filterCat === 'all', function () {
      filterCat = 'all';
      renderAll();
    }));
    CATEGORIES.forEach(function (c) {
      catTabs.appendChild(makeChip(CAT_LABELS[c], filterCat === c, function () {
        filterCat = c;
        renderAll();
      }));
    });
  }

  function renderQuests() {
    while (questGrid.firstChild) questGrid.removeChild(questGrid.firstChild);
    var focusIds = getTodayFocusIds();

    var filtered = state.items.filter(function (it) {
      if (filterYear !== 'all' && String(it.target_year) !== filterYear) return false;
      if (filterStatus === 'active' && it.done) return false;
      if (filterStatus === 'done' && !it.done) return false;
      if (filterCat !== 'all' && it.category !== filterCat) return false;
      return true;
    });

    if (!filtered.length) {
      var empty = el('div', 'md:col-span-2 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-sm text-slate-500 dark:text-slate-400', isId ? 'Belum ada Main Quest di sini. Tambahkan target pertamamu di atas!' : 'No Main Quests here yet. Add your first goal above!');
      questGrid.appendChild(empty);
      return;
    }

    filtered.forEach(function (item) {
      var card = el('article', 'rounded-2xl border p-4 sm:p-5 flex flex-col justify-between gap-4 ' + (item.done
        ? 'border-emerald-200 dark:border-emerald-900/70 bg-emerald-50/40 dark:bg-emerald-950/15'
        : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70'));

      var top = el('div', 'space-y-3');

      // Badges row
      var meta = el('div', 'flex flex-wrap items-center justify-between gap-2');
      var badges = el('div', 'flex flex-wrap items-center gap-1.5');
      badges.appendChild(el('span', 'px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-700 dark:text-slate-300', CAT_LABELS[item.category]));
      badges.appendChild(el('span', 'px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-[11px] font-mono font-bold text-slate-600 dark:text-slate-300', String(item.target_year)));
      badges.appendChild(el('span', 'px-2 py-0.5 rounded-full bg-brand-50 dark:bg-brand-950/60 border border-brand-200/70 dark:border-brand-900 text-[11px] font-mono font-bold text-brand-700 dark:text-brand-300', SIZE_LABELS[item.main_xp_size] + ' · +' + (MAIN_XP[item.main_xp_size] || 100) + ' XP'));
      if (item.done) {
        badges.appendChild(el('span', 'px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[11px] font-extrabold', isId ? 'Selesai' : 'Completed'));
      }
      meta.appendChild(badges);

      var delBtn = el('button', 'text-xs font-bold text-slate-400 hover:text-red-600 dark:hover:text-red-400 px-1', isId ? 'Hapus' : 'Delete');
      delBtn.type = 'button';
      delBtn.addEventListener('click', function () {
        if (!window.confirm(isId ? 'Yakin ingin menghapus Main Quest ini?' : 'Delete this Main Quest?')) return;
        state.items = state.items.filter(function (x) { return x.id !== item.id; });
        saveState();
        renderAll();
      });
      meta.appendChild(delBtn);
      top.appendChild(meta);

      // Title
      top.appendChild(el('h3', 'text-base font-extrabold text-slate-950 dark:text-white leading-snug ' + (item.done ? 'line-through opacity-80' : ''), item.title));

      // Side Quests
      if (item.steps.length) {
        var ul = el('ul', 'space-y-2');
        item.steps.forEach(function (step) {
          var li = el('li', 'flex items-start justify-between gap-2 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-card/60 px-3 py-2');
          var leftLabel = el('label', 'flex items-start gap-2.5 cursor-pointer flex-1 min-w-0');
          var cb = document.createElement('input');
          cb.type = 'checkbox';
          cb.checked = step.done;
          cb.disabled = item.done;
          cb.className = 'mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500';
          cb.addEventListener('change', function () { completeSideQuest(item, step); });

          var textWrap = el('div', 'min-w-0');
          textWrap.appendChild(el('span', 'block text-xs sm:text-sm font-medium break-words ' + (step.done ? 'line-through text-slate-400' : (step.closed_without_xp ? 'text-slate-400 italic' : 'text-slate-800 dark:text-slate-200')), step.title));
          var subTxt = SIZE_LABELS[step.xp_size] + ' · ' + (SIDE_XP[step.xp_size] || 25) + ' XP';
          if (step.closed_without_xp) subTxt += isId ? ' (ditutup tanpa XP)' : ' (closed without XP)';
          textWrap.appendChild(el('span', 'block text-[10px] font-mono text-slate-500 dark:text-slate-400', subTxt));

          leftLabel.appendChild(cb);
          leftLabel.appendChild(textWrap);
          li.appendChild(leftLabel);

          if (!item.done && !step.done) {
            var inFocus = focusIds.indexOf(step.id) !== -1;
            var fBtn = el('button', inFocus
              ? 'px-2 py-1 rounded-lg bg-amber-500 text-white text-[10px] font-extrabold whitespace-nowrap flex-shrink-0'
              : 'px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-amber-400 text-[10px] font-bold whitespace-nowrap flex-shrink-0', inFocus ? (isId ? 'Fokus' : 'Focused') : (isId ? '+ Fokus' : '+ Focus'));
            fBtn.type = 'button';
            fBtn.addEventListener('click', function () { toggleFocus(step.id); });
            li.appendChild(fBtn);
          }

          ul.appendChild(li);
        });
        top.appendChild(ul);
      }

      // Inline add step for active quests
      if (!item.done) {
        var stepAddForm = el('form', 'flex gap-1.5');
        var stepInp = document.createElement('input');
        stepInp.type = 'text';
        stepInp.maxLength = 200;
        stepInp.placeholder = isId ? 'Tambah Side Quest baru...' : 'Add a Side Quest...';
        stepInp.className = 'tkt-input min-h-[36px] py-1 text-xs flex-1';
        var stepBtn = el('button', 'tkt-btn-secondary min-h-[36px] py-1 px-3 text-xs whitespace-nowrap', '+');
        stepBtn.type = 'submit';
        stepAddForm.appendChild(stepInp);
        stepAddForm.appendChild(stepBtn);
        stepAddForm.addEventListener('submit', function (e) {
          e.preventDefault();
          var v = stepInp.value.trim().slice(0, 200);
          if (!v) return;
          item.steps.push({
            id: uid('st'),
            title: v,
            xp_size: sideSizeInput.value || 'medium',
            done: false,
            closed_without_xp: false,
            xp_claimed: false,
            created_at: Date.now()
          });
          saveState();
          renderAll();
        });
        top.appendChild(stepAddForm);
      }

      // Reflection snippet if done
      if (item.done && item.what_you_learn) {
        var noteBox = el('div', 'rounded-xl bg-white/80 dark:bg-tech-card border border-emerald-200/70 dark:border-emerald-900/60 p-3 text-xs text-slate-700 dark:text-slate-300');
        noteBox.appendChild(el('strong', 'block text-emerald-700 dark:text-emerald-300 mb-1', isId ? 'Hal yang dipelajari:' : 'What You Learn:'));
        noteBox.appendChild(document.createTextNode(item.what_you_learn));
        top.appendChild(noteBox);
      }

      card.appendChild(top);

      // Footer action
      var actionBtn = el('button', item.done
        ? 'tkt-btn-secondary w-full text-xs'
        : 'tkt-btn-primary w-full text-xs', item.done ? (isId ? 'Edit Catatan Refleksi' : 'Edit Reflection Note') : (isId ? 'Selesaikan Main Quest' : 'Complete Main Quest'));
      actionBtn.type = 'button';
      actionBtn.addEventListener('click', function () { openModal(item); });
      card.appendChild(actionBtn);

      questGrid.appendChild(card);
    });
  }

  function renderToday() {
    var today = localDateStr();
    var validIds = getTodayFocusIds().filter(function (sid) { return !!findStep(sid); });
    var doneCount = 0;

    while (focusListEl.firstChild) focusListEl.removeChild(focusListEl.firstChild);
    if (!validIds.length) {
      focusListEl.appendChild(el('div', 'rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-6 text-center text-xs sm:text-sm text-slate-500 dark:text-slate-400', isId ? 'Belum ada Fokus Hari Ini. Pilih hingga 5 Side Quest dari tab Bucket List.' : "No focus quests yet. Pick up to 5 Side Quests from the Bucket List tab."));
    } else {
      validIds.forEach(function (sid) {
        var found = findStep(sid);
        if (!found) return;
        var isDone = found.step.done || found.item.done;
        if (isDone) doneCount++;

        var row = el('div', 'flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-card p-3.5');
        var info = el('div', 'min-w-0 flex-1');
        info.appendChild(el('p', 'text-sm font-bold ' + (isDone ? 'line-through text-slate-400' : 'text-slate-900 dark:text-white'), found.step.title));
        info.appendChild(el('p', 'text-[11px] text-slate-500 dark:text-slate-400 mt-0.5', found.item.title + ' · ' + (SIDE_XP[found.step.xp_size] || 25) + ' XP'));
        row.appendChild(info);

        var btns = el('div', 'flex items-center gap-2 flex-shrink-0');
        var compBtn = el('button', isDone ? 'px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold' : 'tkt-btn-primary min-h-[34px] py-1.5 px-3 text-xs', isDone ? (isId ? 'Selesai' : 'Done') : (isId ? 'Selesaikan' : 'Complete'));
        compBtn.type = 'button';
        compBtn.disabled = found.item.done;
        compBtn.addEventListener('click', function () { completeSideQuest(found.item, found.step); });
        var rmBtn = el('button', 'px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300', isId ? 'Hapus' : 'Remove');
        rmBtn.type = 'button';
        rmBtn.addEventListener('click', function () { toggleFocus(sid); });
        btns.appendChild(compBtn);
        btns.appendChild(rmBtn);
        row.appendChild(btns);
        focusListEl.appendChild(row);
      });
    }

    focusCountEl.textContent = isId
      ? (doneCount + ' dari ' + validIds.length + ' fokus selesai. Pilih hingga 5 Side Quest di daftar.')
      : (doneCount + ' of ' + validIds.length + ' focus quests complete. Pick up to 5 Side Quests.');

    // Yesterday suggestions
    var yestIds = state.focus_by_date[yesterdayStr(today)];
    var suggestions = Array.isArray(yestIds) ? yestIds.filter(function (sid) {
      if (validIds.indexOf(sid) !== -1) return false;
      var f = findStep(sid);
      return f && !f.step.done && !f.item.done;
    }) : [];

    focusSuggestWrap.classList.toggle('hidden', suggestions.length === 0);
    while (focusSuggestList.firstChild) focusSuggestList.removeChild(focusSuggestList.firstChild);
    suggestions.forEach(function (sid) {
      var f = findStep(sid);
      if (!f) return;
      var row = el('div', 'flex items-center justify-between gap-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark px-3 py-2');
      row.appendChild(el('span', 'text-xs font-semibold text-slate-800 dark:text-slate-200 truncate', f.step.title + ' (' + f.item.title + ')'));
      var pick = el('button', 'px-2.5 py-1 rounded-lg bg-amber-500 text-white text-[11px] font-bold whitespace-nowrap', isId ? 'Pilih lagi' : 'Choose again');
      pick.type = 'button';
      pick.addEventListener('click', function () { toggleFocus(sid); });
      row.appendChild(pick);
      focusSuggestList.appendChild(row);
    });
  }

  function renderProfile() {
    var lv = questLevel(state.profile.xp_total);
    var stats = countStats();
    statXpEl.textContent = state.profile.xp_total + ' XP';
    statLevelEl.textContent = 'Lv ' + lv.level + ' · ' + questTitle(lv.level);
    statQStreakEl.textContent = getEffectiveQuestStreak() + 'd (best ' + state.profile.streak_quest_best + 'd)';
    statLStreakEl.textContent = state.profile.streak_login_current + 'd (best ' + state.profile.streak_login_best + 'd)';
    statMainEl.textContent = String(stats.mainDone);
    statSideEl.textContent = String(stats.sideDone);

    var unlockedMap = {};
    state.achievements.forEach(function (a) { unlockedMap[a.code] = a; });

    while (achGridEl.firstChild) achGridEl.removeChild(achGridEl.firstChild);
    ACHIEVEMENT_DEFS.forEach(function (def) {
      var u = unlockedMap[def.code];
      var card = el('div', 'rounded-2xl border p-4 space-y-1.5 ' + (u
        ? 'border-amber-300 dark:border-amber-700 bg-amber-50/70 dark:bg-amber-950/30'
        : 'border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-tech-dark/50 opacity-75'));
      var top = el('div', 'flex items-center justify-between gap-2');
      top.appendChild(el('span', 'text-sm font-extrabold text-slate-950 dark:text-white', isId ? def.id : def.en));
      top.appendChild(el('span', 'text-[11px] font-mono font-extrabold ' + (u ? 'text-amber-700 dark:text-amber-300' : 'text-slate-500'), '+' + def.xp + ' XP'));
      card.appendChild(top);
      card.appendChild(el('p', 'text-xs text-slate-600 dark:text-slate-300', isId ? def.descId : def.descEn));
      card.appendChild(el('p', 'text-[10px] font-bold uppercase tracking-wider ' + (u ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-400'), u ? ((isId ? 'Terbuka · ' : 'Unlocked · ') + (u.unlocked_at || '')) : (isId ? 'Terkunci' : 'Locked')));
      achGridEl.appendChild(card);
    });
  }

  function renderAll() {
    renderProfileHeader();
    renderFilters();
    renderQuests();
    renderToday();
    renderProfile();
  }

  // Event listeners
  profileNameInput.addEventListener('change', function () {
    var val = profileNameInput.value.trim().slice(0, 24);
    state.profile.name = val || (isId ? 'Petualang' : 'Adventurer');
    saveState();
  });

  addForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var title = titleInput.value.trim().slice(0, 200);
    if (!title) return;
    var cat = CATEGORIES.indexOf(catInput.value) !== -1 ? catInput.value : 'life';
    var year = Math.min(2100, Math.max(2000, parseInt(yearInput.value, 10) || new Date().getFullYear()));
    var mainSize = MAIN_XP[mainSizeInput.value] ? mainSizeInput.value : 'medium';
    var sideSize = SIDE_XP[sideSizeInput.value] ? sideSizeInput.value : 'medium';
    var now = Date.now();
    var rawSteps = stepsInput.value.split(/\r?\n/).map(function (s) { return s.trim().slice(0, 200); }).filter(Boolean);
    var steps = rawSteps.map(function (st) {
      return { id: uid('st'), title: st, xp_size: sideSize, done: false, closed_without_xp: false, xp_claimed: false, created_at: now };
    });

    state.items.unshift({
      id: uid('mq'),
      title: title,
      category: cat,
      target_year: year,
      main_xp_size: mainSize,
      done: false,
      xp_awarded: false,
      what_you_learn: '',
      created_at: now,
      steps: steps
    });

    titleInput.value = '';
    stepsInput.value = '';
    saveState();
    showBanner(isId ? 'Main Quest baru ditambahkan!' : 'New Main Quest added!');
    renderAll();
    if (window.dataLayer) window.dataLayer.push({ event: 'teknotools_tool_calculate', tool_id: 'listwedo-bucket-list', action: 'add_main_quest' });
  });

  exportBtn.addEventListener('click', function () {
    var blob = new Blob([JSON.stringify(state, null, 2)], { type: 'application/json' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = 'listwedo-backup-' + localDateStr() + '.json';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    if (window.dataLayer) window.dataLayer.push({ event: 'teknotools_tool_export', tool_id: 'listwedo-bucket-list', format: 'json' });
  });

  importInput.addEventListener('change', function () {
    var file = importInput.files && importInput.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function () {
      try {
        var parsed = JSON.parse(String(reader.result || ''));
        if (!parsed || !parsed.profile || !Array.isArray(parsed.items)) {
          throw new Error('invalid');
        }
        state = sanitizeState(parsed);
        saveState();
        renderAll();
        showBanner(isId ? 'Cadangan JSON berhasil diimpor!' : 'JSON backup imported!');
      } catch (e) {
        showBanner(isId ? 'Format file JSON tidak valid.' : 'Invalid JSON backup file.');
      }
      importInput.value = '';
    };
    reader.readAsText(file);
  });

  resetBtn.addEventListener('click', function () {
    var msg = isId ? 'Reset seluruh progres ListWeDo lokal di browser ini? Pastikan sudah ekspor JSON bila perlu.' : 'Reset all local ListWeDo progress in this browser? Export JSON first if needed.';
    if (!window.confirm(msg)) return;
    state = defaultState();
    saveState();
    renderAll();
  });

  // Init daily login streak bonus
  var loginXp = touchDailyLogin();
  if (loginXp > 0) {
    showBanner(isId
      ? ('Kunjungan hari ke-' + state.profile.streak_login_current + ', +' + loginXp + ' XP')
      : ('Daily visit day ' + state.profile.streak_login_current + ', +' + loginXp + ' XP'));
  }

  renderAll();
})();
