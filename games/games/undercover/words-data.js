// ====================================================================
// WORDS-DATA.JS - Bank 64 Pasang Kata Universal (4 Kategori)
// TeknoGame Portal - travelista-game
// ====================================================================

(function() {
  'use strict';

  const WORD_BANK = {
    food: [
      { id: 'f1', civilian: 'Kopi', undercover: 'Teh' },
      { id: 'f2', civilian: 'Pizza', undercover: 'Burger' },
      { id: 'f3', civilian: 'Cokelat', undercover: 'Karamel' },
      { id: 'f4', civilian: 'Es Krim', undercover: 'Yogurt' },
      { id: 'f5', civilian: 'Roti Tawar', undercover: 'Croissant' },
      { id: 'f6', civilian: 'Jus Jeruk', undercover: 'Limun' },
      { id: 'f7', civilian: 'Pasta', undercover: 'Mie' },
      { id: 'f8', civilian: 'Susu', undercover: 'Santan' },
      { id: 'f9', civilian: 'Keju', undercover: 'Mentega' },
      { id: 'f10', civilian: 'Apel', undercover: 'Pir' },
      { id: 'f11', civilian: 'Kentang Goreng', undercover: 'Keripik' },
      { id: 'f12', civilian: 'Steak', undercover: 'Sosis' },
      { id: 'f13', civilian: 'Donat', undercover: 'Muffin' },
      { id: 'f14', civilian: 'Sup', undercover: 'Kaldu' },
      { id: 'f15', civilian: 'Madu', undercover: 'Sirup' },
      { id: 'f16', civilian: 'Lemon', undercover: 'Jeruk Nipis' }
    ],
    tech: [
      { id: 't1', civilian: 'Laptop', undercover: 'Tablet' },
      { id: 't2', civilian: 'WiFi', undercover: 'Bluetooth' },
      { id: 't3', civilian: 'Keyboard', undercover: 'Touchscreen' },
      { id: 't4', civilian: 'Kamera', undercover: 'Webcam' },
      { id: 't5', civilian: 'Email', undercover: 'Chat' },
      { id: 't6', civilian: 'Password', undercover: 'PIN' },
      { id: 't7', civilian: 'Headphone', undercover: 'Speaker' },
      { id: 't8', civilian: 'Browser', undercover: 'Aplikasi' },
      { id: 't9', civilian: 'Baterai', undercover: 'Powerbank' },
      { id: 't10', civilian: 'Printer', undercover: 'Scanner' },
      { id: 't11', civilian: 'Cloud', undercover: 'Flashdisk' },
      { id: 't12', civilian: 'Podcast', undercover: 'Radio' },
      { id: 't13', civilian: 'Satelit', undercover: 'Radar' },
      { id: 't14', civilian: 'Drone', undercover: 'Helikopter' },
      { id: 't15', civilian: 'Smartwatch', undercover: 'Jam Dinding' },
      { id: 't16', civilian: 'Robot', undercover: 'AI' }
    ],
    places: [
      { id: 'p1', civilian: 'Bandara', undercover: 'Stasiun' },
      { id: 'p2', civilian: 'Bioskop', undercover: 'Teater' },
      { id: 'p3', civilian: 'Perpustakaan', undercover: 'Toko Buku' },
      { id: 'p4', civilian: 'Hotel', undercover: 'Apartemen' },
      { id: 'p5', civilian: 'Pantai', undercover: 'Kolam Renang' },
      { id: 'p6', civilian: 'Museum', undercover: 'Galeri Seni' },
      { id: 'p7', civilian: 'Gym', undercover: 'Stadion' },
      { id: 'p8', civilian: 'Kafe', undercover: 'Restoran' },
      { id: 'p9', civilian: 'Rumah Sakit', undercover: 'Klinik' },
      { id: 'p10', civilian: 'Taman', undercover: 'Hutan' },
      { id: 'p11', civilian: 'Pasar', undercover: 'Supermarket' },
      { id: 'p12', civilian: 'Kantor', undercover: 'Sekolah' },
      { id: 'p13', civilian: 'Camping', undercover: 'Piknik' },
      { id: 'p14', civilian: 'Konser', undercover: 'Festival' },
      { id: 'p15', civilian: 'Pelabuhan', undercover: 'Dermaga' },
      { id: 'p16', civilian: 'Lift', undercover: 'Eskalator' }
    ],
    objects: [
      { id: 'o1', civilian: 'Kacamata', undercover: 'Lensa Kontak' },
      { id: 'o2', civilian: 'Payung', undercover: 'Jas Hujan' },
      { id: 'o3', civilian: 'Dompet', undercover: 'Tas' },
      { id: 'o4', civilian: 'Pulpen', undercover: 'Pensil' },
      { id: 'o5', civilian: 'Bantal', undercover: 'Guling' },
      { id: 'o6', civilian: 'Cermin', undercover: 'Jendela' },
      { id: 'o7', civilian: 'Sepatu', undercover: 'Sandal' },
      { id: 'o8', civilian: 'Kunci', undercover: 'Gembok' },
      { id: 'o9', civilian: 'Senter', undercover: 'Lilin' },
      { id: 'o10', civilian: 'Kompas', undercover: 'Peta' },
      { id: 'o11', civilian: 'Topi', undercover: 'Helm' },
      { id: 'o12', civilian: 'Gunting', undercover: 'Pisau' },
      { id: 'o13', civilian: 'Kursi', undercover: 'Sofa' },
      { id: 'o14', civilian: 'Kalender', undercover: 'Stopwatch' },
      { id: 'o15', civilian: 'Koper', undercover: 'Ransel' },
      { id: 'o16', civilian: 'Sabun', undercover: 'Sampo' }
    ]
  };

  const USED_WORDS_STORAGE_KEY = 'teknogames_undercover_used_words';

  function getAllWordIds() {
    const ids = new Set();
    Object.keys(WORD_BANK).forEach((cat) => {
      WORD_BANK[cat].forEach((entry) => ids.add(entry.id));
    });
    return ids;
  }

  function getPoolForCategory(category) {
    if (category && WORD_BANK[category]) {
      return WORD_BANK[category].slice();
    }
    let pool = [];
    Object.keys(WORD_BANK).forEach((cat) => {
      pool = pool.concat(WORD_BANK[cat]);
    });
    return pool;
  }

  function loadUsedWordIds() {
    try {
      const raw = localStorage.getItem(USED_WORDS_STORAGE_KEY);
      if (!raw) return [];
      const parsed = JSON.parse(raw);
      if (!Array.isArray(parsed)) return [];
      const validIds = getAllWordIds();
      return Array.from(new Set(parsed.filter((id) => typeof id === 'string' && validIds.has(id))));
    } catch {
      return [];
    }
  }

  function saveUsedWordIds(ids) {
    const validIds = getAllWordIds();
    const clean = Array.from(
      new Set((Array.isArray(ids) ? ids : []).filter((id) => typeof id === 'string' && validIds.has(id)))
    );
    try {
      localStorage.setItem(USED_WORDS_STORAGE_KEY, JSON.stringify(clean));
    } catch {
      // Ignore storage quota errors
    }
    return clean;
  }

  function mergeUsedSet(externalUsedIds) {
    const set = new Set(loadUsedWordIds());
    if (Array.isArray(externalUsedIds)) {
      const validIds = getAllWordIds();
      externalUsedIds.forEach((id) => {
        if (typeof id === 'string' && validIds.has(id)) set.add(id);
      });
    }
    return set;
  }

  function getPoolStats(category, externalUsedIds) {
    const pool = getPoolForCategory(category);
    const usedSet = mergeUsedSet(externalUsedIds);
    const usedInCategory = pool.filter((w) => usedSet.has(w.id)).length;
    return {
      total: pool.length,
      usedInCategory,
      remaining: Math.max(0, pool.length - usedInCategory)
    };
  }

  function resetUsedWordIds(category, externalUsedIds) {
    if (!category || category === 'mixed' || !WORD_BANK[category]) {
      return saveUsedWordIds([]);
    }
    const catIds = new Set(WORD_BANK[category].map((w) => w.id));
    const merged = mergeUsedSet(externalUsedIds);
    catIds.forEach((id) => merged.delete(id));
    return saveUsedWordIds(Array.from(merged));
  }

  function pickRandomWordPair(category, externalUsedIds) {
    const pool = getPoolForCategory(category);
    const usedSet = mergeUsedSet(externalUsedIds);
    let available = pool.filter((w) => !usedSet.has(w.id));
    let poolReset = false;

    if (available.length === 0) {
      pool.forEach((w) => usedSet.delete(w.id));
      available = pool;
      poolReset = true;
    }

    const idx = Math.floor(Math.random() * available.length);
    const chosen = available[idx];
    usedSet.add(chosen.id);
    const nextUsedWordIds = saveUsedWordIds(Array.from(usedSet));

    // Acak apakah kata pertama jadi civilian atau undercover agar tidak mudah ditebak
    const flip = Math.random() < 0.5;
    return {
      id: chosen.id,
      civilianWord: flip ? chosen.civilian : chosen.undercover,
      undercoverWord: flip ? chosen.undercover : chosen.civilian,
      usedWordIds: nextUsedWordIds,
      poolReset
    };
  }

  window.UndercoverWords = {
    USED_WORDS_STORAGE_KEY,
    WORD_BANK,
    getPoolForCategory,
    loadUsedWordIds,
    saveUsedWordIds,
    getPoolStats,
    resetUsedWordIds,
    pickRandomWordPair
  };
})();
