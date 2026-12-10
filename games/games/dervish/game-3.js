/* ---------------- gameplay settings wiring + language ---------------- */
(function () {
  const $g = (id) => document.getElementById(id);
  const L = {
    id: {
      sens: "Sensitivitas mouse",
      lead: "Jarak kamera (bidik)",
      shake: "Guncangan layar",
      trails: "Jejak slide & bekas gesekan",
      tog: "Sprint toggle (ketuk Shift)",
      hints: "Petunjuk & tutorial",
      info: "Kalahkan lawan untuk mengisi amunisi. Penghalang menahan peluru. Pukulan beruntun menambah combo hingga +50% damage. Tahan klik kanan atau Z untuk membidik.",
      lang: "Bahasa",
      tut: "Ulangi tutorial",
      reset: "Atur ulang",
      back: "Kembali",
      gameplay: "Gameplay",
      settings: "Pengaturan",
      audio: "Audio & Musik",
      controls: "Kontrol",
      master: "Utama",
      music: "Musik",
      sfx: "Efek",
      mute: "Bisu",
    },
    en: {
      sens: "Mouse sensitivity",
      lead: "Camera lead (aim)",
      shake: "Screen shake",
      trails: "Slide trails & skid marks",
      tog: "Toggle sprint (tap Shift to switch)",
      hints: "Hints & tutorial",
      info: "Kill fighters to refill your ammo. Cover blocks bullets. Hits in a row build a combo of up to +50% damage. Hold right-click or Z to aim down sights.",
      lang: "Language",
      tut: "Replay tutorial",
      reset: "Reset",
      back: "Back",
      gameplay: "Gameplay",
      settings: "Settings",
      audio: "Audio & Music",
      controls: "Controls",
      master: "Master",
      music: "Music",
      sfx: "SFX",
      mute: "Mute",
    },
  };
  const setFirstText = (el, t) => {
    if (!el) return;
    for (const n of el.childNodes)
      if (n.nodeType === 3 && n.nodeValue.trim()) {
        n.nodeValue = " " + t + " ";
        return;
      }
    el.textContent = t;
  };
  function applyLang() {
    const d = L[OPT.lang] || L.en;
    document.documentElement.lang = OPT.lang;
    document.querySelectorAll("[data-g]").forEach((e) => {
      e.textContent = d[e.dataset.g];
    });
    $g("bLang").textContent =
      OPT.lang.toUpperCase() + " · " + LANGS[OPT.lang].split(" ")[0];
    $g("bTutReplay").textContent = d.tut;
    $g("bOptReset").textContent = d.reset;
    for (const id of ["bGameBack", "bAudBack", "bCtlBack", "bOptBack"])
      $g(id).textContent = d.back;
    $g("gLabel").textContent = d.gameplay;
    $g("bSetGame").textContent = d.gameplay;
    $g("bControls").textContent = d.controls;
    $g("bSetAudio").textContent = d.audio;
    const lab = (scr) => document.querySelector("#" + scr + " > .label");
    lab("options").textContent = d.settings;
    lab("audio").textContent = d.audio;
    lab("controls").textContent = d.controls;
    for (const [id, k] of [
      ["oMaster", "master"],
      ["oMusic", "music"],
      ["oSfx", "sfx"],
    ])
      setFirstText($g(id).parentNode, d[k]);
    setFirstText($g("oMute").parentNode, d.mute);
  }
  function sync() {
    $g("oSens").value = Math.round(OPT.sens * 100);
    $g("vSens").textContent = OPT.sens.toFixed(2) + "×";
    $g("oLead").value = Math.round(OPT.lead * 100);
    $g("vLead").textContent = Math.round(OPT.lead * 100) + "%";
    $g("oShake").value = Math.round(OPT.shake * 100);
    $g("vShake").textContent = Math.round(OPT.shake * 100) + "%";
    $g("oTrails").checked = OPT.trails;
    $g("oTogSprint").checked = OPT.togSprint;
    $g("oHints").checked = OPT.hints;
    SENS = OPT.sens;
    applyLang();
  }
  const bind = (id, fn) =>
    $g(id).addEventListener("input", (e) => {
      fn(e.target);
      saveOpt();
      sync();
    });
  bind("oSens", (e) => (OPT.sens = e.value / 100));
  bind("oLead", (e) => (OPT.lead = e.value / 100));
  bind("oShake", (e) => (OPT.shake = e.value / 100));
  bind("oTrails", (e) => {
    OPT.trails = e.checked;
    if (!e.checked) {
      SKID.length = 0;
      if (window.R) R.trail = [];
    }
  });
  bind("oTogSprint", (e) => {
    OPT.togSprint = e.checked;
    sprintT = false;
  });
  bind("oHints", (e) => {
    OPT.hints = e.checked;
    if (e.checked) {
      tut = 0;
      try {
        localStorage.removeItem("ballz_tut");
      } catch (_) {}
    } else tut = 9;
  });
  $g("bLang").onclick = () => {
    const ks = Object.keys(LANGS);
    OPT.lang = ks[(ks.indexOf(OPT.lang) + 1) % ks.length];
    saveOpt();
    sync();
  };
  $g("bTutReplay").onclick = () => {
    OPT.hints = true;
    tut = 0;
    try {
      localStorage.removeItem("ballz_tut");
    } catch (_) {}
    saveOpt();
    sync();
  };
  $g("bOptReset").onclick = () => {
    const lang = OPT.lang;
    Object.assign(OPT, {
      sens: 1,
      lead: 1,
      shake: 1,
      trails: true,
      togSprint: false,
      hints: true,
      lang,
    });
    sprintT = false;
    saveOpt();
    sync();
  };
  sync();
})();
