/* ================= ROGUELITE MODE =================
   Procedural tile-grid dungeon. You and the enemies move one tile at a time (grid-based), aiming and shooting stay free.
   Clear rooms, loot relics, charge the teleporter to reach the next layer. Essence from every run buys permanent upgrades. */
(() => {
  "use strict";
  const TS = 48;
  let MW = 64,
    MH = 44;
  const ri = (a, b) => Math.floor(a + Math.random() * (b - a + 1));
  const choice = (a) => a[Math.floor(Math.random() * a.length)];
  const META_KEY = "ballz_rogue_v1";
  const ICO = {
    essence: new Image(),
    coin: new Image(),
    runs: new Image(),
    layer: new Image(),
    kills: new Image(),
  };
  ICO.kills.src =
    "data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjQ4IiBoZWlnaHQ9IjIxOCIgdmlld0JveD0iMCAwIDI0OCAyMTgiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxwYXRoIGQ9Ik0xNTEgMTE2SDE0MFYxMDBIMTMxVjExNkgxMTlWMTAwSDExMFYxMTZIOThWODFIMTUxVjExNloiIGZpbGw9IiNEOUQ5RDkiLz4KPHBhdGggZD0iTTEyNCAwQzE1MS42MTQgMCAxNzQgMjIuMzg1OCAxNzQgNTBDMTc0IDc3LjYxNDIgMTUxLjYxNCAxMDAgMTI0IDEwMEM5Ni4zODU4IDEwMCA3NCA3Ny42MTQyIDc0IDUwQzc0IDIyLjM4NTggOTYuMzg1OCAwIDEyNCAwWk0xMjQgNjBDMTIxLjIzOSA2MCAxMTkgNjIuMjM4NiAxMTkgNjVDMTE5IDY3Ljc2MTQgMTIxLjIzOSA3MCAxMjQgNzBDMTI2Ljc2MSA3MCAxMjkgNjcuNzYxNCAxMjkgNjVDMTI5IDYyLjIzODYgMTI2Ljc2MSA2MCAxMjQgNjBaTTEwMS41IDMxQzk1LjE0ODcgMzEgOTAgMzYuMTQ4NyA5MCA0Mi41QzkwIDQ4Ljg1MTMgOTUuMTQ4NyA1NCAxMDEuNSA1NEMxMDcuODUxIDU0IDExMyA0OC44NTEzIDExMyA0Mi41QzExMyAzNi4xNDg3IDEwNy44NTEgMzEgMTAxLjUgMzFaTTE0Ni41IDMxQzE0MC4xNDkgMzEgMTM1IDM2LjE0ODcgMTM1IDQyLjVDMTM1IDQ4Ljg1MTMgMTQwLjE0OSA1NCAxNDYuNSA1NEMxNTIuODUxIDU0IDE1OCA0OC44NTEzIDE1OCA0Mi41QzE1OCAzNi4xNDg3IDE1Mi44NTEgMzEgMTQ2LjUgMzFaIiBmaWxsPSIjRDlEOUQ5Ii8+CjxyZWN0IHg9IjUxLjQ1OSIgeT0iMTY4LjM4NyIgd2lkdGg9IjE3MiIgaGVpZ2h0PSIxMyIgdHJhbnNmb3JtPSJyb3RhdGUoLTIyLjUgNTEuNDU5IDE2OC4zODcpIiBmaWxsPSIjRDlEOUQ5Ii8+CjxwYXRoIGQ9Ik0xNDkuMTA2IDEzNC45NzZMMjA1LjgxOSA4NS43MDcxTDIyNC4wNDYgMTI5LjcxM0wxNDkuMTA2IDEzNC45NzZaIiBmaWxsPSIjRDlEOUQ5Ii8+CjxwYXRoIGQ9Ik05OC4yOTIzIDE1Ni4wMjRMNDEuNTc5OCAyMDUuMjkzTDIzLjM1MjEgMTYxLjI4N0w5OC4yOTIzIDE1Ni4wMjRaIiBmaWxsPSIjRDlEOUQ5Ii8+CjxyZWN0IHg9IjU2LjYzMzgiIHk9IjExMC4zODciIHdpZHRoPSIxNzIiIGhlaWdodD0iMTMiIHRyYW5zZm9ybT0icm90YXRlKDIyLjUgNTYuNjMzOCAxMTAuMzg3KSIgZmlsbD0iI0Q5RDlEOSIvPgo8cGF0aCBkPSJNMTQ5LjMwNSAxNTUuODA4TDIyNC4yNDUgMTYxLjA3MkwyMDYuMDE4IDIwNS4wNzdMMTQ5LjMwNSAxNTUuODA4WiIgZmlsbD0iI0Q5RDlEOSIvPgo8cGF0aCBkPSJNOTguNDkyOCAxMzQuNzYyTDIzLjU1MjUgMTI5LjQ5OUw0MS43ODAzIDg1LjQ5MzFMOTguNDkyOCAxMzQuNzYyWiIgZmlsbD0iI0Q5RDlEOSIvPgo8L3N2Zz4K";
  const icoDraw = (im, x, y, h) => {
    if (!im.naturalHeight) return;
    const w = (h * im.naturalWidth) / im.naturalHeight;
    ctx.drawImage(im, x - w / 2, y - h / 2, w, h);
  };
  ICO.essence.src =
    "data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjQ0NiIgaGVpZ2h0PSI2MDc2IiB2aWV3Qm94PSIwIDAgNjQ0NiA2MDc2IiBmaWxsPSJub25lIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPgo8cGF0aCBkPSJNNDE3OS42NiAwQzU0MzEuMzIgMCA2NDQ2IDEwMTQuNjggNjQ0NiAyMjY2LjM0QzY0NDYgMzQxNC4xMyA1NTkyLjc2IDQzNjIuNjMgNDQ4NS45NiA0NTEyLjE2QzQ1ODguNTYgNDI1My42MiA0NjQ0Ljk1IDM5NzEuNzEgNDY0NC45NSAzNjc2LjY0QzQ2NDQuOTUgMjQyNC45NyAzNjMwLjI3IDE0MTAuMjkgMjM3OC42MSAxNDEwLjI5QzIyNzQuNzIgMTQxMC4yOSAyMTcyLjQ4IDE0MTcuMjggMjA3Mi4zIDE0MzAuODJDMjQwNC45IDU5Mi42NTYgMzIyMy4wNyAwLjAwMDE2NDA0NCA0MTc5LjY2IDBaIiBmaWxsPSIjMkFBQUUyIi8+CjxwYXRoIGQ9Ik00MDEuNDMzIDM0NzkuMDFDMjAzLjcyNCAyMjI3LjA3IDkyNC44MTMgMTA0Mi4xNSAyMDY1LjM3IDYxMC44NzNDMTU3MC4yMiAxMTc3LjIgMTMyMC40OCAxOTUwLjkyIDE0NDcgMjc1Mi4wOEMxNjczLjQ0IDQxODUuOTcgMzAxOS40MiA1MTY0LjgxIDQ0NTMuMzEgNDkzOC4zNkM0NjM1LjI3IDQ5MDkuNjMgNDgwOS45IDQ4NjIuODcgNDk3NS42NyA0ODAwLjE4QzQ1ODQuNjEgNTI0Ny40NiA0MDQwLjQ5IDU1NjUuMzcgMzQwNy43NSA1NjY1LjNDMTk3My44NSA1ODkxLjc0IDYyNy44NzggNDkxMi45MSA0MDEuNDMzIDM0NzkuMDFaIiBmaWxsPSIjMkFBQUUyIi8+Cjwvc3ZnPgo=";
  ICO.coin.src =
    "data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDYyNSIgaGVpZ2h0PSI1MTQxIiB2aWV3Qm94PSIwIDAgNDYyNSA1MTQxIiBmaWxsPSJub25lIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPgo8ZWxsaXBzZSBjeD0iMTgwMS41IiBjeT0iMjU3MC41IiByeD0iMTgwMS41IiByeT0iMjU3MC41IiBmaWxsPSIjRkZEQjcwIi8+CjxyZWN0IHg9IjE4MDEiIHdpZHRoPSIxMDIyIiBoZWlnaHQ9IjUxNDEiIGZpbGw9IiNGRkRCNzAiLz4KPGVsbGlwc2UgY3g9IjI4MjMuNSIgY3k9IjI1NzAuNSIgcng9IjE4MDEuNSIgcnk9IjI1NzAuNSIgZmlsbD0iI0IwOTc0QiIvPgo8L3N2Zz4K";
  ICO.runs.src =
    "data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNTc0OCIgaGVpZ2h0PSI0Nzk3IiB2aWV3Qm94PSIwIDAgNTc0OCA0Nzk3IiBmaWxsPSJub25lIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPgo8cGF0aCBkPSJNMjM5OC4xOSAwQzE5MjMuODggLTUuNjU2MThlLTA2IDE0NjAuMjEgMTQwLjY1MiAxMDY1LjgzIDQwNC4xNjhDNjcxLjQ0OSA2NjcuNjg1IDM2NC4wNjYgMTA0Mi4yMyAxODIuNTUzIDE0ODAuNDRDMS4wMzkgMTkxOC42NiAtNDYuNDUzMiAyNDAwLjg1IDQ2LjA4MTYgMjg2Ni4wNkMxMzguNjE2IDMzMzEuMjYgMzY3LjAyMiAzNzU4LjU4IDcwMi40MTYgNDA5My45N0MxMDM3LjgxIDQ0MjkuMzcgMTQ2NS4xMyA0NjU3Ljc3IDE5MzAuMzMgNDc1MC4zMUMyMzk1LjUzIDQ4NDIuODQgMjg3Ny43MyA0Nzk1LjM1IDMzMTUuOTQgNDYxMy44M0MzNzU0LjE2IDQ0MzIuMzIgNDEyOC43IDQxMjQuOTQgNDM5Mi4yMiAzNzMwLjU2QzQ2NTUuNzQgMzMzNi4xOCA0Nzk2LjM5IDI4NzIuNTEgNDc5Ni4zOSAyMzk4LjE5SDM4NzIuNTdDMzg3Mi41NyAyNjg5LjggMzc4Ni4xIDI5NzQuODUgMzYyNC4wOSAzMjE3LjMxQzM0NjIuMDkgMzQ1OS43NyAzMjMxLjgyIDM2NDguNzUgMjk2Mi40MSAzNzYwLjM0QzI2OTMuMDEgMzg3MS45MyAyMzk2LjU2IDM5MDEuMTMgMjExMC41NiAzODQ0LjI0QzE4MjQuNTYgMzc4Ny4zNSAxNTYxLjg1IDM2NDYuOTMgMTM1NS42NSAzNDQwLjc0QzExNDkuNDYgMzIzNC41NCAxMDA5LjA0IDI5NzEuODMgOTUyLjE0NiAyNjg1LjgzQzg5NS4yNTcgMjM5OS44MyA5MjQuNDU0IDIxMDMuMzggMTAzNi4wNSAxODMzLjk3QzExNDcuNjQgMTU2NC41NyAxMzM2LjYxIDEzMzQuMyAxNTc5LjA3IDExNzIuMjlDMTgyMS41MyAxMDEwLjI5IDIxMDYuNTkgOTIzLjgxNSAyMzk4LjE5IDkyMy44MTVWMFoiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik00MzA5LjA4IDE1MDUuOThMNTU1NS4yMiAyNTAwLjM4SDMwNjIuOTVMNDMwOS4wOCAxNTA1Ljk4WiIgZmlsbD0id2hpdGUiLz4KPC9zdmc+Cg==";
  ICO.layer.src =
    "data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjg0MSIgaGVpZ2h0PSI0MTAzIiB2aWV3Qm94PSIwIDAgNjg0MSA0MTAzIiBmaWxsPSJub25lIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPgo8cGF0aCBkPSJNNjg0MSAyMDUwLjJMMzQyMC41IDMzMjMuOTJMMCAyMDUwLjJMNzUzLjE4OSAxNzY5LjcyTDM0MjAuNSAyNzYyLjk4TDYwODcuODEgMTc2OS43Mkw2ODQxIDIwNTAuMloiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik02ODQxIDI4MjguMzVMMzQyMC41IDQxMDIuMDdMMCAyODI4LjM1TDc1My4xODkgMjU0Ny44OEwzNDIwLjUgMzU0MS4xM0w2MDg3LjgxIDI1NDcuODhMNjg0MSAyODI4LjM1WiIgZmlsbD0id2hpdGUiLz4KPHBhdGggZD0iTTM0MjAuNSAwTDY4NDEgMTI3NEwzNDIwLjUgMjU0OEwwIDEyNzRMMzQyMC41IDBaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K";
  const IC = (k) =>
    '<img class="ico" src="' +
    ICO[k].src +
    '" alt="" style="width:18px;height:18px;vertical-align:-4px;margin-right:4px">';

  /* ---------------- permanent meta-progression ---------------- */
  const UPG = {
    vit: {
      name: "Vitality",
      desc: "+20 max health per level",
      max: 10,
      base: 40,
      col: "#6bff95",
    },
    pow: {
      name: "Power",
      desc: "+6% damage per level",
      max: 10,
      base: 45,
      col: "#ff6b6b",
    },
    rapid: {
      name: "Rapid Fire",
      desc: "+5% fire rate per level",
      max: 8,
      base: 50,
      col: "#ffd166",
    },
    swift: {
      name: "Swift Steps",
      desc: "+5% step speed per level",
      max: 8,
      base: 40,
      col: "#9be7ff",
    },
    armor: {
      name: "Plating",
      desc: "+5% chance to block a hit",
      max: 8,
      base: 55,
      col: "#c77dff",
    },
    greed: {
      name: "Greed",
      desc: "+12% essence per level",
      max: 8,
      base: 35,
      col: "#ffb347",
    },
    dash: {
      name: "Extra Slide",
      desc: "+1 slide charge",
      max: 2,
      base: 150,
      col: "#4cc9f0",
    },
    luck: {
      name: "Fortune",
      desc: "Better odds of rare items",
      max: 2,
      base: 200,
      col: "#ff8fab",
    },
    rev: {
      name: "Second Wind",
      desc: "Revive once per run, half health",
      max: 1,
      base: 300,
      col: "#fff27a",
    },
  };
  const WUNLOCK = {
    shotgun: 120,
    smg: 100,
    sniper: 220,
    ar: 180,
    rail: 300,
    dmr: 120,
    lmg: 160,
    sawn: 110,
    lever: 180,
  };
  const SWORDS = {
    shortsword: {
      name: "Short Sword",
      tag: "SS",
      col: "#e8eaf0",
      dmg: 14,
      cd: 0.28,
      reach: 64,
      arc: 1.5,
      kb: 5,
      desc: "Balanced, quick blade. A forgiving first weapon.",
    },
    katana: {
      name: "Katana",
      tag: "KT",
      col: "#9be7ff",
      dmg: 20,
      cd: 0.22,
      reach: 72,
      arc: 1.2,
      kb: 4,
      desc: "Very fast, precise slashes with a long edge.",
    },
    rapier: {
      name: "Rapier",
      tag: "RP",
      col: "#c77dff",
      dmg: 24,
      cd: 0.34,
      reach: 104,
      arc: 0.5,
      kb: 5,
      desc: "A narrow thrust with the longest reach.",
    },
    greatsword: {
      name: "Greatsword",
      tag: "GS",
      col: "#ffb347",
      dmg: 48,
      cd: 0.7,
      reach: 88,
      arc: 2.4,
      kb: 11,
      desc: "Slow and brutal. Huge arc, heavy knockback.",
    },
    cutlass: {
      cls: "mercenary",
      name: "Cutlass",
      tag: "CT",
      col: "#ffb3e6",
      dmg: 13,
      cd: 0.33,
      reach: 68,
      arc: 1.7,
      kb: 5,
      cg: 1,
      desc: "A wide, quick slash. Built for chaining.",
    },
    daggers: {
      cls: "mercenary",
      name: "Twin Daggers",
      tag: "TD",
      col: "#e0b0ff",
      dmg: 7,
      cd: 0.22,
      reach: 54,
      arc: 1.3,
      kb: 2,
      cg: 0.6,
      desc: "Blindingly fast but short. Lots of hits, little reach.",
    },
    halberd: {
      cls: "mercenary",
      name: "Halberd",
      tag: "HB",
      col: "#ff9de2",
      dmg: 28,
      cd: 0.55,
      reach: 104,
      arc: 1.1,
      kb: 9,
      cg: 2,
      desc: "Long, heavy cuts. Every hit is worth two Chain.",
    },
  };
  const SWUNLOCK = {
    katana: 140,
    rapier: 180,
    greatsword: 240,
    daggers: 110,
    halberd: 200,
  };
  const WDESC = {
    pistol: "Reliable sidearm. Accurate, steady, never lets you down.",
    smg: "Hail of weak bullets. Great for sustained pressure.",
    shotgun: "Close-range spread with heavy punch.",
    sniper: "Slow, piercing, long-range shots with huge damage.",
    ar: "Steady full-auto rifle. Reliable at any range.",
    rail: "Piercing beam of damage that cuts through whole lines.",
    carbine: "Fast, accurate service rifle. Every hit builds Tempo.",
    dmr: "Slow, heavy shots that pierce one enemy. Each hit is worth 2 Tempo.",
    lmg: "A wall of lead. Huge magazine, but each hit is worth half a Tempo stack.",
    revolver: "Six heavy rounds. Precise, slow, deadly on a mark.",
    sawn: "Two barrels of close-range spread. Brutal on marks.",
    lever: "Accurate rifle whose rounds pierce one enemy, marking two at once.",
  };
  const HPH = 20; // one old heart = 20 health
  const CLASSES = {
    commando: {
      name: "Commando",
      role: "Tempo rifleman",
      hp: 100,
      hpNote: "Steady. Tempo and Fortify keep you in the fight.",
      col: "#7bd95b",
      shape: "shield",
      fam: "gun",
      cost: 0,
      start: "carbine",
      skillStart: "grenade",
      stroke: "#d9ffc2",
      pts: [0, 1, 2, 3, 4].map((i) => [(i * Math.PI * 2) / 5, 1.2]),
      lines: [
        "Hits build Tempo: faster fire and move",
        "Active reload: time the second R press",
        "Exclusive: Grenade, Fortify, Final Salvo",
      ],
      desc: "A disciplined rifleman. The longer you stay accurate, the faster and harder you shoot.",
      passive: [
        "Tempo",
        "Every hit adds a stack (+2% attack speed, +1.5% move speed, up to 10). A missed bullet costs 2 stacks, being hit wipes them. At 0 stacks you deal 8% less.",
      ],
      mech: [
        "Tactical Reload",
        "Press R again inside the green window of the reload ring to finish instantly and Prime the magazine (+25% damage). Miss the window and the reload takes 30% longer.",
      ],
      pros: [
        "Scales with accuracy",
        "Strong in long fights",
        "Rewards positioning",
      ],
      cons: ["No dodge or sprint", "Misses collapse Tempo", "Weak at 0 stacks"],
    },
    bandit: {
      name: "Bandit",
      role: "Precision gambler",
      hp: 75,
      hpNote: "Fragile. Decoy and Switcheroo are your armour.",
      col: "#ffd166",
      shape: "dia",
      fam: "gun",
      cost: 0,
      start: "revolver",
      skillStart: "decoy",
      stroke: "#fff3c4",
      pts: [
        [0, 1.6],
        [1.45, 1.0],
        [Math.PI, 0.85],
        [-1.45, 1.0],
      ],
      lines: [
        "Mark up to 3 targets for bonus damage",
        "Marked kills fill your Pouch with coins",
        "Exclusive: Decoy, Switcheroo, Last Call",
      ],
      desc: "A risk-taker. Mark targets, cash out the bounty, and never get hit while your Pouch is full.",
      passive: [
        "Marked for Death",
        "Your first hit marks an enemy (3 at once, 8s): +20% damage from you (+10% on elites and bosses). Killing a marked enemy refunds a round and shaves 1s off your skill.",
      ],
      mech: [
        "The Pouch",
        "Marked kills add bonus coins to a Pouch that is banked when the room clears. Getting hit spills half of it onto the floor.",
      ],
      pros: ["Big coin income", "Crowd control tricks", "Great vs elites"],
      cons: ["Only 3 marks", "Mistakes cost coins", "Small magazines"],
    },
    mercenary: {
      name: "Mercenary",
      role: "Chain brawler",
      hp: 120,
      hpNote: "Sturdy. Built to wade into the crowd and stay there.",
      col: "#d36bff",
      shape: "star",
      fam: "sword",
      cost: 0,
      start: "cutlass",
      skillStart: "charge",
      stroke: "#f3d6ff",
      pts: [
        [0, 1.65],
        [Math.PI / 4, 0.62],
        [Math.PI / 2, 1.25],
        [(3 * Math.PI) / 4, 0.62],
        [Math.PI, 1.65],
        [(5 * Math.PI) / 4, 0.62],
        [(3 * Math.PI) / 2, 1.25],
        [(7 * Math.PI) / 4, 0.62],
      ],
      lines: [
        "Chain hits for speed and damage",
        "Slide cuts through enemies",
        "Exclusive: Breakthrough, Cyclone, Cascade",
      ],
      desc: "An aggressive brawler. Never stop moving, never stop cutting.",
      passive: [
        "Chain",
        "Each hit adds a Chain stack (+1.5% attack speed, +1% move speed, up to 20). It fades after 1.4s idle; being hit wipes it. Rank 5: lunging finisher, 10: finisher shockwave, 20: 360° cleave.",
      ],
      mech: [
        "Lunge Slide",
        "Your slide cuts through enemies (40% damage). The first enemy hit refunds the slide charge, so slide, cut, slide, cut. i-frames are short and you cannot deflect bullets.",
      ],
      pros: ["Highest melee pressure", "Slide is an attack", "Skill ceiling"],
      cons: [
        "No bullet deflect, no sprint",
        "Short slide i-frames",
        "A hit wipes Chain",
      ],
    },
  };
  const CLS_IDS = ["commando", "bandit", "mercenary"];
  const famOf = (c) => (CLASSES[c] || CLASSES.commando).fam;
  const isMelee = (p) => !!p && famOf(p.cls) === "sword";
  let meta = {
    ess: 0,
    up: {},
    weap: ["pistol", "shortsword"],
    sel: "pistol",
    cls: "commando",
    ssel: "shortsword",
    bestLayer: 0,
    bestKills: 0,
    runs: 0,
  };
  try {
    const m = JSON.parse(localStorage.getItem(META_KEY));
    if (m && typeof m === "object") Object.assign(meta, m);
  } catch (e) {}
  if (!meta.up || typeof meta.up !== "object") meta.up = {};
  try {
    const _ms = JSON.stringify(meta);
    if (_ms.indexOf('"rocket"') >= 0)
      meta = JSON.parse(_ms.replace(/"rocket"/g, '"ar"'));
  } catch (e) {} // rocket launcher became the assault rifle
  if (!Array.isArray(meta.weap) || !meta.weap.length) meta.weap = ["pistol"];
  if (!meta.weap.includes(meta.sel)) meta.sel = "pistol";
  if (!meta.weap.includes("shortsword")) meta.weap.push("shortsword");
  if (!SWORDS[meta.ssel] || !meta.weap.includes(meta.ssel))
    meta.ssel = "shortsword";
  if (!CLASSES[meta.cls]) meta.cls = "commando";
  if (!meta.csel || typeof meta.csel !== "object") meta.csel = {};
  if (!meta.csk || typeof meta.csk !== "object") meta.csk = {};
  for (const k in CLASSES)
    if (!meta.weap.includes(CLASSES[k].start)) meta.weap.push(CLASSES[k].start);
  const saveMeta = () => {
    try {
      localStorage.setItem(META_KEY, JSON.stringify(meta));
    } catch (e) {}
  };
  const lvl = (k) => 0;
  const wcls = (id) => {
    const W = GUNS[id] || SWORDS[id];
    return W.cls || (GUNS[id] ? "gun" : "sword");
  };
  function selWid(cls) {
    const id = meta.csel[cls];
    return id &&
      meta.weap.includes(id) &&
      (GUNS[id] || SWORDS[id]) &&
      wcls(id) === cls
      ? id
      : CLASSES[cls].start;
  }
  const upCost = (k) =>
    Math.round(UPG[k].base * (1 + lvl(k) * 0.9 + lvl(k) * lvl(k) * 0.12));

  /* ---------------- in-run items: every one stacks forever ---------------- */
  const RAR = {
    common: { n: "Common", col: "#e8eaf0", w: 72, o: 2 },
    uncommon: { n: "Uncommon", col: "#6bff95", w: 23, o: 1 },
    legendary: { n: "Legendary", col: "#ff5b5b", w: 5, o: 0 },
  };
  const pc = (v) => Math.round(v * 100) + "%";
  const hyp = (k, n) => 1 - 1 / (1 + k * n); // approaches 100% but never reaches it
  const RELICS = {
    /* white */
    dmg: {
      rar: "common",
      ic: "🎯",
      name: "Hollow Point",
      desc: "+10% damage.",
      fmt: (n) => "+" + 10 * n + "% damage",
    },
    rate: {
      rar: "common",
      ic: "⏱️",
      name: "Quickdraw",
      desc: "+12% attack speed. Past your weapon's limit it turns into damage.",
      fmt: (n) => "+" + 12 * n + "% attack speed",
    },
    fleet: {
      rar: "common",
      ic: "👟",
      name: "Fleet Feet",
      desc: "Move faster.",
      fmt: (n) => "+" + pc(3 * hyp(0.045, n)) + " movement speed",
    },
    crit: {
      rar: "common",
      ic: "🔍",
      name: "Crit Lens",
      desc: "+10% crit chance. Over 100% starts double crits.",
      fmt: (n) => 5 + 10 * n + "% crit chance",
    },
    bleed: {
      rar: "common",
      ic: "🔪",
      name: "Razor Edge",
      desc: "+10% chance on hit to bleed for 120% damage.",
      fmt: (n) => 10 * n + "% bleed chance",
    },
    cask: {
      rar: "common",
      ic: "🛢️",
      name: "Fire Cask",
      desc: "Enemies you kill explode.",
      fmt: (n) =>
        Math.round(20 + 14 * n) +
        " blast damage, radius " +
        Math.round(80 + 130 * hyp(0.15, n - 1)),
    },
    opener: {
      rar: "common",
      ic: "🔨",
      name: "Opening Strike",
      desc: "+50% damage to enemies above 90% health.",
      fmt: (n) => "+" + 50 * n + "% opening damage",
    },
    focus: {
      rar: "common",
      ic: "💠",
      name: "Close Quarters",
      desc: "+15% damage to nearby enemies.",
      fmt: (n) => "+" + 15 * n + "% damage up close",
    },
    vamp: {
      rar: "common",
      ic: "🍖",
      name: "Meat Nugget",
      desc: "Kills may heal 20 health.",
      fmt: (n) => pc(hyp(0.06, n)) + " heal chance per kill",
    },
    aegis: {
      rar: "common",
      ic: "🧸",
      name: "Tougher Times",
      desc: "Chance to block a hit.",
      fmt: (n) => pc(hyp(0.13, n)) + " block chance",
    },
    /* green */
    spark: {
      rar: "uncommon",
      ic: "⚡",
      name: "Chain Spark",
      desc: "25% on hit: lightning jumps to more enemies.",
      fmt: (n) =>
        "Hits " + (1 + n) + " enemies for " + (50 + 10 * n) + "% damage",
    },
    missile: {
      rar: "uncommon",
      ic: "🚀",
      name: "Seeker Missile",
      desc: "10% on hit: fire a homing missile.",
      fmt: (n) => 250 * n + "% missile damage",
    },
    sticky: {
      rar: "uncommon",
      ic: "🧨",
      name: "Sticky Charge",
      desc: "+7% chance on hit to attach a bomb (180% damage).",
      fmt: (n) => 7 * n + "% bomb chance",
    },
    frost: {
      rar: "uncommon",
      ic: "❄️",
      name: "Frostbite",
      desc: "Hits slow enemies, longer and harder.",
      fmt: (n) =>
        pc(1 - slowK(n)) + " slow for " + (1.5 + 0.5 * n).toFixed(1) + "s",
    },
    giant: {
      rar: "uncommon",
      ic: "👑",
      name: "Giant Slayer",
      desc: "+20% damage to elites and bosses.",
      fmt: (n) => "+" + 20 * n + "% vs elites and bosses",
    },
    hp: {
      rar: "uncommon",
      ic: "❤️",
      name: "Iron Heart",
      desc: "+20 max health.",
      fmt: (n) => "+" + 20 * n + " max health",
    },
    regen: {
      rar: "uncommon",
      ic: "🌿",
      name: "Regeneration",
      desc: "Slowly regrow health.",
      fmt: (n) => (0.8 * n).toFixed(1) + " health per second",
    },
    pierce: {
      rar: "uncommon",
      cls: "gun",
      ic: "🏹",
      name: "Piercing Rounds",
      desc: "Bullets pierce +1 enemy.",
      fmt: (n) => "Pierce " + n + " extra enemies",
    },
    bounce: {
      rar: "uncommon",
      cls: "gun",
      ic: "↪️",
      name: "Ricochet",
      desc: "Bullets bounce +1 time.",
      fmt: (n) => "Bounce " + n + " times",
    },
    mag: {
      rar: "uncommon",
      cls: "gun",
      ic: "📦",
      name: "Deep Magazine",
      desc: "+25% magazine and faster reload.",
      fmt: (n) => "+" + 25 * n + "% mag, " + pc(hyp(0.2, n)) + " faster reload",
    },
    feather: {
      rar: "uncommon",
      cls: "sword",
      ic: "🪶",
      name: "Spare Feather",
      desc: "+1 slide charge.",
      fmt: (n) => "+" + n + " slide charges",
    },
    dashr: {
      rar: "uncommon",
      cls: "sword",
      ic: "👻",
      name: "Phase Cloak",
      desc: "Slide recharges faster.",
      fmt: (n) => pc(1 - 1 / (1 + 0.3 * n)) + " faster slide recharge",
    },
    /* red */
    orbit: {
      rar: "legendary",
      ic: "💫",
      name: "Orbit Blades",
      desc: "Blades circle you and cut anything they touch.",
      fmt: (n) =>
        Math.min(8, 1 + n) + " blades, " + Math.round(8 + 8 * n) + " damage",
    },
    echo: {
      rar: "legendary",
      ic: "🔔",
      name: "Echo Bell",
      desc: "Every hit strikes again for 35% damage.",
      fmt: (n) => "Echo for " + 35 * n + "% damage",
    },
    clover: {
      rar: "legendary",
      ic: "🍀",
      name: "Lucky Clover",
      desc: "Every chance effect gets +1 extra roll.",
      fmt: (n) =>
        n + " extra " + (n > 1 ? "rolls" : "roll") + " on every chance",
    },
    inf: {
      rar: "legendary",
      ic: "🩸",
      name: "Infusion",
      desc: "+1.5% damage per 10 kills.",
      fmt: (n) => "+" + 1.5 * n + "% damage per 10 kills",
    },
    dio: {
      rar: "legendary",
      ic: "🪬",
      name: "Spare Life",
      desc: "Revive at half health. Used up when it saves you.",
      fmt: (n) => n + " extra " + (n > 1 ? "lives" : "life"),
    },
    /* class-exclusive */
    fieldman: {
      rar: "uncommon",
      only: "commando",
      ic: "📘",
      name: "Field Manual",
      desc: "+2 max Tempo stacks and Tempo fades slower.",
      fmt: (n) =>
        "+" +
        2 * n +
        " max stacks, +" +
        (0.5 * n).toFixed(1) +
        "s before fading",
    },
    brass: {
      rar: "uncommon",
      only: "commando",
      ic: "🔥",
      name: "Hot Brass",
      desc: "Primed rounds set enemies bleeding.",
      fmt: (n) => "Primed rounds bleed for " + 60 * n + "% damage",
    },
    ace: {
      rar: "uncommon",
      only: "bandit",
      ic: "🃏",
      name: "Ace in the Sleeve",
      desc: "+1 max mark.",
      fmt: (n) => "+" + n + " max marks",
    },
    fence: {
      rar: "uncommon",
      only: "bandit",
      ic: "👛",
      name: "Fence",
      desc: "Lose less of your Pouch when hit.",
      fmt: (n) => pc(0.5 / (1 + n)) + " of the Pouch lost when hit",
    },
    chain: {
      rar: "uncommon",
      only: "mercenary",
      ic: "⛓️",
      name: "Chain Link",
      desc: "+5 max Chain and Chain fades slower.",
      fmt: (n) =>
        "+" +
        5 * n +
        " max Chain, +" +
        (0.4 * n).toFixed(1) +
        "s before fading",
    },
    spurs: {
      rar: "uncommon",
      only: "mercenary",
      ic: "👢",
      name: "Spurs",
      desc: "Every enemy your slide cuts adds +2 Chain.",
      fmt: (n) => "+" + 2 * n + " Chain per enemy cut by a slide",
    },
  };
  function slowK(n) {
    return n ? 0.6 - 0.35 * hyp(0.2, n - 1) : 0.6;
  }
  for (const k in RELICS) RELICS[k].col = RAR[RELICS[k].rar].col;
  // roll the rarity first, then an item of that rarity that your class can use. minRar 'uncommon' = no white items
  function rollRelic(bonus, minRar) {
    const cls = (R.p && R.p.cls) || meta.cls,
      luck = lvl("luck"),
      w = {
        common: RAR.common.w,
        uncommon: RAR.uncommon.w + 4 * luck,
        legendary: RAR.legendary.w + 1.5 * luck,
      };
    if (bonus) {
      w.uncommon *= 2;
      w.legendary *= 2;
    }
    if (minRar === "uncommon") {
      w.common = 0;
      w.uncommon = 80;
      w.legendary = 20 + 2 * luck;
    }
    let r = Math.random() * (w.common + w.uncommon + w.legendary),
      rar = "common";
    for (const k in w) {
      r -= w[k];
      if (r <= 0) {
        rar = k;
        break;
      }
    }
    return choice(
      Object.keys(RELICS).filter(
        (k) =>
          RELICS[k].rar === rar &&
          (!RELICS[k].cls || RELICS[k].cls === famOf(cls)) &&
          (!RELICS[k].only || RELICS[k].only === cls),
      ),
    );
  }
  const rcost = (id, layer) =>
    Math.round(
      (16 + 6 * layer) *
        { common: 1, uncommon: 1.7, legendary: 3 }[RELICS[id].rar],
    );
  const THEMES = [
    {
      name: "Sunken Vault",
      f1: "#1b1f2c",
      f2: "#1e2332",
      top: "#2c344d",
      front: "#171b29",
      acc: "#4cc9f0",
    },
    {
      name: "Ember Halls",
      f1: "#2a1c1c",
      f2: "#2e2020",
      top: "#4a2c2c",
      front: "#241616",
      acc: "#ff9f43",
    },
    {
      name: "Verdant Ruins",
      f1: "#18261f",
      f2: "#1b2b23",
      top: "#2b4a3a",
      front: "#14211a",
      acc: "#6bff95",
    },
    {
      name: "Violet Depths",
      f1: "#231b30",
      f2: "#271e36",
      top: "#3e2c58",
      front: "#1d1628",
      acc: "#c77dff",
    },
    {
      name: "Frozen Archive",
      f1: "#1a2630",
      f2: "#1d2b36",
      top: "#2f4a5e",
      front: "#15202a",
      acc: "#8be1ff",
    },
  ];
  const EN = {
    grunt: { hp: 40, spd: 0.42, r: 15, col: "#ff6b6b", dmg: 16, ess: 2 },
    gunner: { hp: 30, spd: 0.55, r: 14, col: "#ffb347", dmg: 10, ess: 3 },
    spreader: { hp: 46, spd: 0.62, r: 15, col: "#ff8fab", dmg: 8, ess: 4 },
    bomber: { hp: 28, spd: 0.34, r: 14, col: "#ffe066", dmg: 38, ess: 3 },
    marksman: { hp: 26, spd: 0.7, r: 13, col: "#7dff7d", dmg: 24, ess: 4 },
    dasher: { hp: 24, spd: 0.5, r: 13, col: "#4cc9f0", dmg: 14, ess: 3 },
    warden: {
      hp: 34,
      spd: 0.55,
      r: 17,
      col: "#8be1ff",
      dmg: 15,
      ess: 5,
      shield: 45,
    },
    splitter: { hp: 44, spd: 0.5, r: 17, col: "#b8e86b", dmg: 12, ess: 4 },
    mite: { hp: 10, spd: 0.3, r: 9, col: "#d4f59a", dmg: 8, ess: 1 },
    mender: { hp: 30, spd: 0.6, r: 14, col: "#6bff95", dmg: 7, ess: 5 },
    turret: { hp: 64, spd: 1.0, r: 16, col: "#ff9f6b", dmg: 9, ess: 4 },
    blinker: { hp: 26, spd: 0.5, r: 13, col: "#a78bfa", dmg: 9, ess: 4 },
    boss: { hp: 900, spd: 1.0, r: 27, col: "#c77dff", dmg: 12, ess: 50 },
    boss2: { hp: 800, spd: 1.0, r: 29, col: "#ff7b54", dmg: 14, ess: 50 },
  };
  // roguelite damage per hit = gun dmg * 10
  const WDMG = {
    pistol: 10,
    smg: 6,
    shotgun: 7,
    ar: 9,
    sniper: 50,
    rail: 32,
    carbine: 6,
    dmr: 18,
    lmg: 4.5,
    revolver: 14,
    sawn: 6,
    lever: 22,
  };

  /* ---------------- state ---------------- */
  const R = (window.RG = {
    on: false,
    active: false,
    dead: false,
    banked: false,
    p: null,
    lv: null,
    en: [],
    bul: [],
    orbs: [],
    exps: [],
    fx: [],
    rel: {},
    st: null,
    layer: 0,
    kills: 0,
    ess: 0,
    coins: 0,
    t: 0,
    cam: { x: 0, y: 0 },
    shake: 0,
    flash: 0,
    banner: null,
    pick: null,
    fade: null,
    click: null,
    tp: null,
    theme: THEMES[0],
    dist: new Int16Array(MW * MH),
    occ: new Uint8Array(MW * MH),
    meta: () => meta,
  });
  const Z = () => baseZoom * 1.12;
  const solid = (x, y) => {
    const gx = Math.floor(x / TS),
      gy = Math.floor(y / TS);
    return (
      gx < 0 || gy < 0 || gx >= MW || gy >= MH || R.lv.t[gy * MW + gx] !== 1
    );
  };
  const floorAt = (gx, gy) =>
    gx >= 0 && gy >= 0 && gx < MW && gy < MH && R.lv.t[gy * MW + gx] === 1;
  const cx = (g) => g * TS + TS / 2;
  function los(x1, y1, x2, y2) {
    const dx = x2 - x1,
      dy = y2 - y1,
      n = Math.ceil(Math.sqrt(dx * dx + dy * dy) / 12);
    if (n <= 1) return true;
    const sx = dx / n,
      sy = dy / n,
      t = R.lv.t;
    let x = x1,
      y = y1;
    for (let i = 1; i < n; i++) {
      x += sx;
      y += sy;
      const gx = Math.floor(x / TS),
        gy = Math.floor(y / TS);
      if (gx < 0 || gy < 0 || gx >= MW || gy >= MH || t[gy * MW + gx] !== 1)
        return false;
    }
    return true;
  }

  /* ---------------- procedural floor: a grid of rooms joined by doors ---------------- */
  const RW = 15,
    RH = 9,
    GAPC = 5,
    PW = RW + 2 + GAPC,
    PH = RH + 2 + GAPC,
    GW = 7,
    GH = 7;
  const DIRS = [
    [1, 0],
    [0, 1],
    [-1, 0],
    [0, -1],
  ]; // E S W N
  const ROOM_INFO = {
    start: {
      name: "Entrance",
      sub: "Doors stay open here",
      col: "#8b90a0",
      ic: "S",
    },
    combat: { name: "Battle Room", sub: "", col: "#ff6b6b", ic: "" },
    elite: {
      name: "Elite Chamber",
      sub: "Doors lock. Guaranteed chest",
      col: "#ff9f43",
      ic: "!",
    },
    treasure: {
      name: "Treasure Room",
      sub: "Press E to open the chests",
      col: "#ffd166",
      ic: "*",
    },
    shop: {
      name: "Shop",
      sub: "Spend coins. Press E to buy",
      col: "#6bff95",
      ic: "$",
    },
    shrine: {
      name: "Shrine",
      sub: "Heal at the fountain, or pay HP at the altar",
      col: "#4cc9f0",
      ic: "+",
    },
    boss: { name: "Boss Room", sub: "", col: "#c77dff", ic: "B" },
  };
  const TPL = {
    empty: [
      "...............",
      "...............",
      "...............",
      "...............",
      "...............",
      "...............",
      "...............",
      "...............",
      "...............",
    ],
    pillars: [
      "...............",
      "...............",
      "...#.......#...",
      "...............",
      "...............",
      "...............",
      "...#.......#...",
      "...............",
      "...............",
    ],
    block: [
      "...............",
      "...............",
      "...............",
      "......###......",
      "......###......",
      "......###......",
      "...............",
      "...............",
      "...............",
    ],
    bars: [
      "...............",
      "...............",
      "...###...###...",
      "...............",
      "...............",
      "...............",
      "...###...###...",
      "...............",
      "...............",
    ],
    octagon: [
      "####.......####",
      "##...........##",
      "#.............#",
      "...............",
      "...............",
      "...............",
      "#.............#",
      "##...........##",
      "####.......####",
    ],
    plus: [
      "####.......####",
      "####.......####",
      "####.......####",
      "...............",
      "...............",
      "...............",
      "####.......####",
      "####.......####",
      "####.......####",
    ],
    split: [
      "...............",
      "....#.....#....",
      "....#.....#....",
      "...............",
      "...............",
      "...............",
      "....#.....#....",
      "....#.....#....",
      "...............",
    ],
    ring: [
      "...............",
      "...............",
      "....###.###....",
      "....#.....#....",
      "...............",
      "....#.....#....",
      "....###.###....",
      "...............",
      "...............",
    ],
    rocks: null, // random scatter
    // hand-drawn explore rooms: non-square, tidy, doors and the centre row stay open
    sideRooms: [
      "..........#####",
      "..........#####",
      "..........#####",
      "...............",
      "...............",
      "...............",
      "#####..........",
      "#####..........",
      "#####..........",
    ],
    crossHall: [
      "....##...##....",
      "....#.....#....",
      "...............",
      "...............",
      "...............",
      "...............",
      "...............",
      "....#.....#....",
      "....##...##....",
    ],
    courtyard: [
      "...............",
      "....#.....#....",
      ".....#...#.....",
      "...............",
      "...............",
      "...............",
      ".....#...#.....",
      "....#.....#....",
      "...............",
    ],
    bastion: [
      "...............",
      "..##.......##..",
      "..##.......##..",
      "...............",
      "...............",
      "...............",
      "..##.......##..",
      "..##.......##..",
      "...............",
    ],
    corners: [
      "..........#####",
      "...............",
      "...............",
      "...............",
      "...............",
      "...............",
      "...............",
      "...............",
      "#####..........",
    ],
  };
  const EXPLORE_TPL = [
    "sideRooms",
    "crossHall",
    "courtyard",
    "bastion",
    "corners",
  ];
  const COMBAT_TPL = [
    "empty",
    "pillars",
    "block",
    "bars",
    "octagon",
    "plus",
    "split",
    "ring",
    "rocks",
    "pillars",
    "block",
  ];
  const zoneFree = (i, j) =>
    (j >= 3 && j <= 5 && (i <= 1 || i >= RW - 2)) ||
    (i >= 6 && i <= 8 && (j <= 1 || j >= RH - 2)); // keep the door approaches open
  function buildShape(name) {
    const g = [];
    for (let j = 0; j < RH; j++) {
      g.push([]);
      for (let i = 0; i < RW; i++)
        g[j].push(
          name === "rocks" ? true : TPL[name][j][i] === "." || zoneFree(i, j),
        );
    }
    if (name === "rocks")
      for (let k = ri(5, 9), tr = 0; k > 0 && tr < 80; tr++) {
        const i = ri(1, RW - 2),
          j = ri(1, RH - 2);
        if (zoneFree(i, j) || !g[j][i] || (i === 7 && j === 4)) continue;
        g[j][i] = false;
        k--;
      }
    for (let j = 0; j < RH; j++)
      for (let i = 0; i < RW; i++) if (zoneFree(i, j)) g[j][i] = true;
    // every floor tile must be reachable from the centre, otherwise fall back to an empty room
    let total = 0;
    for (const row of g) for (const v of row) if (v) total++;
    if (!g[4][7]) return buildShape("empty");
    const seen = new Set(["7,4"]),
      st = [[7, 4]];
    while (st.length) {
      const [x, y] = st.pop();
      for (const [dx, dy] of DIRS) {
        const nx = x + dx,
          ny = y + dy;
        if (
          nx < 0 ||
          ny < 0 ||
          nx >= RW ||
          ny >= RH ||
          !g[ny][nx] ||
          seen.has(nx + "," + ny)
        )
          continue;
        seen.add(nx + "," + ny);
        st.push([nx, ny]);
      }
    }
    return seen.size === total ? g : buildShape("empty");
  }
  function genGrid(n) {
    for (let att = 0; att < 80; att++) {
      const grid = new Map(),
        key = (x, y) => y * GW + x,
        root = { gx: 3, gy: 3, nb: [] },
        rooms = [root];
      grid.set(key(3, 3), root);
      for (let tries = 0; rooms.length < n && tries < 700; tries++) {
        const from = choice(rooms),
          d = choice(DIRS),
          x = from.gx + d[0],
          y = from.gy + d[1];
        if (x < 0 || y < 0 || x >= GW || y >= GH || grid.has(key(x, y)))
          continue;
        let c = 0;
        for (const e of DIRS) if (grid.has(key(x + e[0], y + e[1]))) c++;
        if (c > 1 || Math.random() < 0.25) continue;
        const r = { gx: x, gy: y, nb: [from] };
        from.nb.push(r);
        rooms.push(r);
        grid.set(key(x, y), r);
      }
      if (rooms.length < n) continue;
      root.depth = 0;
      const qq = [root];
      for (let i = 0; i < qq.length; i++)
        for (const o of qq[i].nb)
          if (o.depth === undefined) {
            o.depth = qq[i].depth + 1;
            qq.push(o);
          }
      if (rooms.filter((r) => r !== root && r.nb.length === 1).length < 3)
        continue;
      rooms.grid = grid;
      rooms.key = key;
      return rooms;
    }
    return null;
  }
  function shopItems(layer) {
    const ids = Object.keys(RELICS),
      a = rollRelic(false),
      b = (() => {
        let x,
          n = 0;
        do {
          x = rollRelic(false);
        } while (x === a && ++n < 8);
        return x;
      })(),
      gs = Object.keys(GUNS).filter(
        (g) =>
          g !== (R.p && R.p.wid) &&
          (GUNS[g].cls || "gun") === (R.p ? R.p.cls : "gun"),
      );
    return [
      { kind: "relic", id: a, cost: rcost(a, layer) },
      { kind: "heal", cost: 10 + 3 * layer },
      Math.random() < 0.5 && !(R.p && isMelee(R.p)) && gs.length
        ? { kind: "weapon", id: choice(gs), cost: 30 + 8 * layer }
        : { kind: "relic", id: b, cost: rcost(b, layer) },
    ];
  }
  function genLevel(layer) {
    const target = Math.min(14, 8 + Math.floor(layer * 0.8) + ri(0, 2));
    let rooms = null;
    for (let n = target; n >= 6 && !rooms; n--) rooms = genGrid(n);
    if (!rooms) throw new Error("floor generation failed");
    // room roles: dead ends become boss / treasure / shop / shrine, the rest are fights
    const root = rooms[0],
      leaves = rooms
        .filter((r) => r !== root && r.nb.length === 1)
        .sort((a, b) => b.depth - a.depth);
    root.type = "start";
    const boss = leaves.shift();
    boss.type = "boss";
    leaves.splice(ri(0, leaves.length - 1), 1)[0].type = "treasure";
    leaves.splice(ri(0, leaves.length - 1), 1)[0].type = "shop";
    if (leaves.length && Math.random() < 0.75) leaves.pop().type = "shrine";
    for (const r of rooms) if (!r.type) r.type = "combat";
    const mids = rooms.filter(
      (r) => r.type === "combat" && r.nb.length > 1 && r.depth >= 2,
    );
    if (layer >= 2 && mids.length && Math.random() < 0.7)
      choice(mids).type = "elite";
    if (!rooms.some((r) => r.type === "shrine") && Math.random() < 0.4) {
      const m = rooms.filter((r) => r.type === "combat" && r.depth >= 2);
      if (m.length) choice(m).type = "shrine";
    }
    // ids, then a few loop doors between ordinary rooms
    rooms.forEach((r, i) => {
      r.id = i;
    });
    const plain = (r) =>
      r.type === "start" || r.type === "combat" || r.type === "elite";
    for (const a of rooms)
      for (const [dx, dy] of DIRS) {
        const b = rooms.grid.get(rooms.key(a.gx + dx, a.gy + dy));
        if (
          b &&
          a.id < b.id &&
          !a.nb.includes(b) &&
          plain(a) &&
          plain(b) &&
          Math.random() < 0.4
        ) {
          a.nb.push(b);
          b.nb.push(a);
        }
      }
    MW = GW * PW + 3;
    MH = GH * PH + 3;
    const t = new Uint8Array(MW * MH),
      rid = new Int16Array(MW * MH).fill(-1),
      shown = new Uint8Array(MW * MH);
    const markRect = (x0, y0, x1, y1) => {
      for (let y = Math.max(0, y0); y <= Math.min(MH - 1, y1); y++)
        for (let x = Math.max(0, x0); x <= Math.min(MW - 1, x1); x++)
          shown[y * MW + x] = 1;
    };
    for (const r of rooms) {
      r.x = 2 + r.gx * PW;
      r.y = 2 + r.gy * PH;
      r.w = RW;
      r.h = RH;
      r.cx = r.x + (RW >> 1);
      r.cy = r.y + (RH >> 1);
      r.state = "idle";
      r.visited = false;
      r.known = false;
      r.shownDone = false;
      r.wave = 0;
      r.waves = 1;
      r.nextT = 0;
      r.doors = [];
      r.nbIds = r.nb.map((o) => o.id);
      const shape = buildShape(
        r.type === "combat" || r.type === "elite"
          ? choice(COMBAT_TPL)
          : r.type === "boss"
            ? choice(["empty", "octagon", "plus"])
            : r.type === "treasure" || r.type === "shop" || r.type === "shrine"
              ? choice(EXPLORE_TPL)
              : "empty",
      );
      for (let j = 0; j < RH; j++)
        for (let i = 0; i < RW; i++)
          if (shape[j][i]) {
            const k = (r.y + j) * MW + r.x + i;
            t[k] = 1;
            rid[k] = r.id;
          }
    }
    for (const a of rooms)
      for (const b of a.nb) {
        const dx = b.gx - a.gx,
          dy = b.gy - a.gy,
          dir = dx === 1 ? 0 : dy === 1 ? 1 : dx === -1 ? 2 : 3,
          tiles = [];
        for (let k = -1; k <= 1; k++) {
          const x = dir === 0 ? a.x + RW : dir === 2 ? a.x - 1 : a.cx + k,
            y = dir === 1 ? a.y + RH : dir === 3 ? a.y - 1 : a.cy + k,
            i = y * MW + x;
          t[i] = 1;
          tiles.push(i);
          shown[i] = 1;
        }
        a.doors.push({ dir, tiles });
        if (a.id < b.id) {
          let x0, x1, y0, y1;
          if (dir === 0) {
            x0 = a.x + RW + 1;
            x1 = b.x - 2;
            y0 = a.cy - 1;
            y1 = a.cy + 1;
          } else if (dir === 2) {
            x0 = b.x + RW + 1;
            x1 = a.x - 2;
            y0 = a.cy - 1;
            y1 = a.cy + 1;
          } else if (dir === 1) {
            y0 = a.y + RH + 1;
            y1 = b.y - 2;
            x0 = a.cx - 1;
            x1 = a.cx + 1;
          } else {
            y0 = b.y + RH + 1;
            y1 = a.y - 2;
            x0 = a.cx - 1;
            x1 = a.cx + 1;
          }
          for (let y = y0; y <= y1; y++)
            for (let x = x0; x <= x1; x++) t[y * MW + x] = 1;
          markRect(x0 - 1, y0 - 1, x1 + 1, y1 + 1);
        }
      }
    // Precompute wall-adjacency mask once per floor (eliminates 3x3 neighbor scans per wall tile every frame)
    const wNear = new Uint8Array(MW * MH);
    for (let y = 0; y < MH; y++)
      for (let x = 0; x < MW; x++) {
        const idx = y * MW + x;
        if (t[idx] !== 0) continue;
        let near = 0;
        for (let dy = -1; dy <= 1 && !near; dy++) {
          const yy = y + dy;
          if (yy < 0 || yy >= MH) continue;
          for (let dx = -1; dx <= 1; dx++) {
            const xx = x + dx;
            if (xx >= 0 && xx < MW && t[yy * MW + xx] === 1) {
              near = 1;
              break;
            }
          }
        }
        if (near) wNear[idx] = 1;
      }
    const L = {
      t,
      rid,
      rooms,
      shown,
      wNear,
      chests: [],
      fountains: [],
      altars: [],
      peds: [],
      portal: null,
      startId: root.id,
    };
    for (const r of rooms) {
      if (r.type === "treasure")
        for (const o of [-3, 0, 3])
          L.chests.push({
            gx: r.cx + o,
            gy: r.cy,
            open: false,
            tier: o === 0 ? "large" : "small",
          });
      if (r.type === "shop")
        shopItems(layer).forEach((it, i) =>
          L.peds.push(
            Object.assign(it, {
              gx: r.cx - 3 + i * 3,
              gy: r.cy,
              sold: false,
              room: r.id,
            }),
          ),
        );
      if (r.type === "shrine") {
        L.fountains.push({ gx: r.cx - 2, gy: r.cy, used: false });
        L.altars.push({ gx: r.cx + 2, gy: r.cy, used: false });
      }
    }
    return L;
  }

  /* ---------------- stats ---------------- */
  function refreshStats() {
    const g = (k) => R.rel[k] || 0,
      p = R.p;
    // attack speed is capped by the weapon (min 0.06s between attacks); anything above the cap becomes damage
    const W = p && (isMelee(p) ? SWORDS[p.wid] : GUNS[p.wid]),
      baseCd = W ? W.cd : 0.3;
    const raw =
        (1 + 0.05 * lvl("rapid")) *
        (1 + 0.12 * g("rate")) *
        ((p && p.cmRate) || 1),
      rate = Math.min(raw, Math.max(1, baseCd / 0.06));
    R.st = {
      dmg:
        ((p && p.cmDmg) || 1) *
        (1 + 0.06 * lvl("pow")) *
        (1 + 0.1 * g("dmg")) *
        (1 + 0.015 * g("inf") * Math.floor(R.kills / 10)) *
        (raw / rate),
      rate,
      rawRate: raw,
      step:
        ((p && p.cmStep) || 1) *
        (1 + 0.05 * lvl("swift")) *
        (1 + 3 * hyp(0.045, g("fleet"))),
      armor:
        1 -
        (1 - Math.min(0.5, 0.05 * lvl("armor"))) * (1 - hyp(0.13, g("aegis"))),
      crit: 0.05 + 0.1 * g("crit"),
      maxhp:
        ((p && CLASSES[p.cls]) || CLASSES[meta.cls] || CLASSES.commando).hp +
        HPH * (lvl("vit") + g("hp")),
      magMul: 1 + 0.25 * g("mag"),
      reloadMul: 1 / (1 + 0.2 * g("mag")),
      dashRec: 1.6 / (1 + 0.3 * g("dashr")),
      charges: 1 + lvl("dash") + g("feather"),
      pierce: g("pierce"),
      bounce: g("bounce"),
      frost: g("frost"),
      slowT: 1.5 + 0.5 * g("frost"),
      slowK: slowK(g("frost")),
      regen: g("regen"),
      vamp: g("vamp"),
      bleed: 0.1 * g("bleed"),
      cask: g("cask"),
      opener: g("opener"),
      focus: g("focus"),
      giant: g("giant"),
      spark: g("spark"),
      missile: g("missile"),
      sticky: 0.07 * g("sticky"),
      orbit: g("orbit"),
      echo: g("echo"),
      clover: g("clover"),
      greed: 1 + 0.12 * lvl("greed"),
    };
    if (!p) return;
    const G = GUNS[p.wid] || { mag: 1 };
    p.magMax = Math.max(1, Math.round(G.mag * R.st.magMul));
    if (R.st.maxhp > p.maxhp) p.hp += R.st.maxhp - p.maxhp;
    p.maxhp = R.st.maxhp;
    p.hp = Math.min(p.hp, p.maxhp);
    p.mag = Math.min(p.mag, p.magMax);
  }

  /* ---------------- run lifecycle ---------------- */
  function bankRun() {
    if (R.banked || !R.active) return 0;
    R.banked = true;
    const gain = Math.round(
      R.ess + 15 * (R.layer - 1) + Math.floor(R.kills / 5),
    ); // essence only: coins were for the shops
    meta.ess += gain;
    meta.runs++;
    meta.bestLayer = Math.max(meta.bestLayer, R.layer);
    meta.bestKills = Math.max(meta.bestKills, R.kills);
    saveMeta();
    R.gain = gain;
    try {
      if (window.parent && window.parent !== window) {
        const score = Math.max(0, Math.floor((R.kills || 0) * 25 + Math.max(0, (R.layer || 1) - 1) * 100 + (R.ess || 0)));
        window.parent.postMessage({ type: "GAME_COMPLETE", gameId: "dervish", score }, "*");
      }
    } catch (e) {}
    return gain;
  }
  function rgStart() {
    if (R.active && !R.banked) bankRun();
    const cls = meta.cls,
      wid = selWid(cls);
    Object.assign(R, {
      on: true,
      active: true,
      dead: false,
      banked: false,
      revived: false,
      notes: [],
      tab: false,
      layer: 0,
      kills: 0,
      ess: 0,
      coins: 0,
      t: 0,
      rel: {},
      order: [],
      _itemsDirty: true,
      fx: [],
      fade: null,
      banner: null,
      shake: 0,
      flash: 0,
      deadT: 0,
      gain: 0,
      click: null,
    });
    R.p = {
      gx: 0,
      gy: 0,
      x: 0,
      y: 0,
      vx: 0,
      vy: 0,
      dx: 1,
      dy: 0,
      dashT: 0,
      sprint: false,
      dashing: false,
      hp: 100,
      maxhp: 100,
      cls,
      wid,
      mag: 1,
      magMax: 1,
      reload: 0,
      shootCd: 0,
      inv: 0,
      flash: 0,
      charges: 1,
      dashRec: 0,
      aim: 0,
      last: [1, 0],
      r: 13,
    };
    refreshStats();
    R.p.hp = R.p.maxhp;
    R.p.charges = famOf(cls) === "sword" ? R.st.charges : 0;
    R.p.mag = R.p.magMax;
    if (
      SKILLS[meta.skill] &&
      SKILLS[meta.skill].cls &&
      SKILLS[meta.skill].cls !== cls
    )
      meta.skill = CLASSES[cls].skillStart;
    loadLayer(1);
    try {
      AudioMgr.musicOn(true);
    } catch (e) {}
  }
  /* ---------------- floor lifecycle: rooms lock, waves spawn, doors open ---------------- */
  function isBossT(e) {
    return e.type === "boss" || e.type === "boss2";
  }
  function loadLayer(n) {
    R.layer = n;
    R.lv = genLevel(n);
    R.theme = THEMES[(n - 1) % THEMES.length];
    R.shown = R.lv.shown;
    R.dist = new Int16Array(MW * MH);
    R.bq = new Int32Array(MW * MH);
    const p = R.p,
      sr = R.lv.rooms[R.lv.startId];
    p.gx = sr.cx;
    p.gy = sr.cy;
    p.x = cx(sr.cx);
    p.y = cx(sr.cy);
    p.vx = p.vy = 0;
    p.dashT = 0;
    p.dashing = false;
    R.trail = [];
    R.en = [];
    R.bul = [];
    R.orbs = [];
    R.exps = [];
    R.fx = [];
    R.drops = [];
    R.msl = [];
    R.pending = [];
    R.spawns = [];
    R.dirtyDist = true;
    R.ePrev = false;
    R.fl = {
      bossType: n % 2 === 1 ? "boss" : "boss2",
      bossDead: false,
      boss: null,
    };
    R.cur = sr.id;
    sr.visited = true;
    revealAround(sr);
    markShown(sr);
    R.cam.x = sr.x * TS + (RW * TS) / 2 - innerWidth / Z() / 2;
    R.cam.y = sr.y * TS + (RH * TS) / 2 - innerHeight / Z() / 2;
    if (n > 1) {
      p.hp = Math.min(p.maxhp, p.hp + HPH);
    } else {
      const c = freeNear(sr.cx + 3, sr.cy);
      if (c) R.lv.chests.push({ gx: c.gx, gy: c.gy, open: false });
    }
    p.pend = false;
    p.swT = 0;
    banner("FLOOR " + n, R.theme.name, R.theme.acc);
  }
  function revealAround(rm) {
    rm.known = true;
    for (const o of rm.nb) o.known = true;
  }
  function markShown(rm) {
    rm.shownDone = true;
    for (let y = rm.y - 1; y <= rm.y + RH; y++)
      for (let x = rm.x - 1; x <= rm.x + RW; x++)
        if (x >= 0 && y >= 0 && x < MW && y < MH) R.shown[y * MW + x] = 1;
    dirtyChunks(R.lv, rm.x - 1, rm.y - 1, rm.x + RW, rm.y + RH);
  }
  function roomAtPx(x, y, inset) {
    for (const r of R.lv.rooms)
      if (
        x >= (r.x + inset) * TS &&
        x < (r.x + RW - inset) * TS &&
        y >= (r.y + inset) * TS &&
        y < (r.y + RH - inset) * TS
      )
        return r;
    return null;
  }
  function lockDoors(rm, lock) {
    for (const d of rm.doors) for (const i of d.tiles) R.lv.t[i] = lock ? 2 : 1;
    dirtyChunks(R.lv, rm.x - 1, rm.y - 1, rm.x + RW, rm.y + RH);
    R.dirtyDist = true;
    sfx(lock ? "horn" : "pick");
    if (lock)
      for (const o of R.orbs) {
        if (solid(o.x, o.y)) {
          o.x = cx(rm.cx);
          o.y = cx(rm.cy);
        }
      }
  }
  function pickType(layer) {
    const w = [
      ["grunt", 5],
      ["gunner", 3],
      ["dasher", 1],
      ["splitter", 1],
    ];
    if (layer >= 2)
      w.push(["spreader", 2], ["bomber", 2], ["dasher", 1], ["splitter", 1]);
    if (layer >= 3) w.push(["marksman", 2], ["warden", 2], ["turret", 1]);
    if (layer >= 4) w.push(["mender", 1], ["blinker", 2]);
    let s = w.reduce((a, b) => a + b[1], 0) * Math.random();
    for (const [k, v] of w) {
      s -= v;
      if (s <= 0) return k;
    }
    return "grunt";
  }
  function randFloor(room, m, minD) {
    const p = R.p;
    for (let i = 0; i < 80; i++) {
      const gx = ri(room.x + m, room.x + room.w - 1 - m),
        gy = ri(room.y + m, room.y + room.h - 1 - m);
      if (R.lv.t[gy * MW + gx] !== 1 || zoneFree(gx - room.x, gy - room.y))
        continue;
      if (
        R.en.some((e) => e.alive && e.gx === gx && e.gy === gy) ||
        R.spawns.some((s) => s.gx === gx && s.gy === gy) ||
        R.lv.chests.some((c) => c.gx === gx && c.gy === gy)
      )
        continue;
      if (minD && Math.hypot(cx(gx) - p.x, cx(gy) - p.y) < minD) continue;
      return { gx, gy };
    }
    return null;
  }
  function spawnEnemy(type, gx, gy, room, awake, forceElite) {
    const d = EN[type],
      isB = type === "boss" || type === "boss2",
      hpM = 1 + 0.25 * (R.layer - 1),
      elite =
        !isB &&
        type !== "mite" &&
        (forceElite || (R.layer >= 2 && Math.random() < 0.1));
    const hp = isB
      ? d.hp * (0.8 + 0.28 * (R.layer - 1))
      : d.hp * hpM * (elite ? 2.2 : 1);
    const e = {
      type,
      def: d,
      x: cx(gx),
      y: cx(gy),
      gx,
      gy,
      tgx: gx,
      tgy: gy,
      sx: 0,
      sy: 0,
      tx: 0,
      ty: 0,
      moving: false,
      stepT: 0,
      stepDur: d.spd,
      hp,
      maxhp: hp,
      r: d.r * (elite ? 1.2 : 1),
      awake: !!awake,
      room,
      act: null,
      vx: 0,
      vy: 0,
      sdir: Math.random() < 0.5 ? 1 : -1,
      sdT: 0,
      cd: 0.5 + Math.random(),
      flash: 0,
      slow: 0,
      elite,
      alive: true,
      dm: (1 + 0.1 * (R.layer - 1)) * (elite ? 1.3 : 1),
      pat: 1.5,
      pk: 0,
      sum: false,
    };
    if (d.shield) {
      e.shield = e.maxShield = d.shield * hpM * (elite ? 1.5 : 1);
    }
    R.en.push(e);
    return e;
  }
  // --- rooms with fights: doors lock, enemies appear in waves (with a warning marker), doors open when it is over
  function startRoom(rm) {
    rm.state = "active";
    rm.wave = 0;
    lockDoors(rm, true);
    R.shake = Math.max(R.shake, 6);
    if (rm.type === "boss") {
      bossEntrance(rm); // silence, camera to the spawn point, entrance, then cut-in + boss music
      return;
    }
    rm.waves =
      rm.type === "elite"
        ? 2
        : Math.min(
            3,
            1 + (R.layer >= 2 ? 1 : 0) + (Math.random() < 0.4 ? 1 : 0),
          );
    spawnWave(rm);
  }
  function spawnWave(rm) {
    rm.wave++;
    const elite = rm.type === "elite" && rm.wave === 1;
    const cnt = elite
      ? 2 + (R.layer >= 4 ? 1 : 0)
      : Math.min(
          Math.floor((RW * RH) / 14),
          2 + Math.floor(R.layer * 0.6) + ri(0, 2),
        );
    for (let i = 0; i < cnt; i++) {
      const pos = randFloor(rm, 1, TS * 4);
      if (!pos) continue;
      R.spawns.push({
        gx: pos.gx,
        gy: pos.gy,
        type: elite
          ? choice(
              R.layer >= 2
                ? [
                    "grunt",
                    "gunner",
                    "spreader",
                    "warden",
                    "dasher",
                    "splitter",
                  ]
                : ["grunt", "gunner", "spreader"],
            )
          : pickType(R.layer),
        room: rm.id,
        t: 0.9 + i * 0.07,
        elite,
      });
    }
    if (rm.waves > 1)
      banner("WAVE " + rm.wave + " / " + rm.waves, "", R.theme.acc);
    if (!R.spawns.some((s) => s.room === rm.id)) clearRoom(rm); // nothing could spawn: do not trap the player
  }
  function updateSpawns(dt) {
    for (const s of R.spawns) {
      s.t -= dt;
      if (s.t > 0) continue;
      const e = spawnEnemy(s.type, s.gx, s.gy, s.room, true, s.elite);
      burst(e.x, e.y, e.def.col, 14, 200);
      ring(e.x, e.y, 50, e.def.col, 0.3);
      if (s.boss) {
        R.fl.boss = e;
        R.shake = 14;
        sfx("horn");
      }
    }
    prune(R.spawns, (s) => s.t > 0);
  }
  function checkRoomClear(rm) {
    if (!rm || rm.state !== "active") return;
    if (
      R.en.some((o) => o.alive && o.room === rm.id) ||
      R.spawns.some((s) => s.room === rm.id)
    )
      return;
    if (rm.type !== "boss" && rm.wave < rm.waves) {
      rm.nextT = 1.1;
      return;
    }
    clearRoom(rm);
  }
  function clearRoom(rm) {
    rm.state = "cleared";
    rm.nextT = 0;
    lockDoors(rm, false);
    fxText(
      cx(rm.cx),
      cx(rm.cy) - 34,
      rm.type === "boss" ? "BOSS DOWN" : "ROOM CLEARED",
      "#6bff95",
      18,
    );
    ring(cx(rm.cx), cx(rm.cy), 220, "#6bff95", 0.6);
    if (rm.type === "boss") {
      const c = freeNear(rm.cx - 2, rm.cy);
      if (c)
        R.lv.chests.push({ gx: c.gx, gy: c.gy, open: false, tier: "boss" });
      {
        const pp =
          floorAt(rm.cx + 2, rm.cy) && !propAt(rm.cx + 2, rm.cy)
            ? { gx: rm.cx + 2, gy: rm.cy }
            : freeNear(rm.cx + 2, rm.cy) || { gx: rm.cx + 2, gy: rm.cy };
        R.lv.portal = pp;
        ring(cx(pp.gx), cx(pp.gy), 160, "#c77dff", 0.8);
      }
      banner("PORTAL OPEN", "Take your reward, then step in", "#c77dff");
      return;
    }
    if (rm.type === "elite" || Math.random() < 0.3) {
      const c = freeNear(rm.cx, rm.cy);
      if (c)
        R.lv.chests.push({
          gx: c.gx,
          gy: c.gy,
          open: false,
          tier: rm.type === "elite" || Math.random() < 0.12 ? "large" : "small",
        });
    }
    if (Math.random() < 0.45) dropOrb(cx(rm.cx), cx(rm.cy), "h", 14);
    for (let i = 0; i < 3 + R.layer; i++) dropOrb(cx(rm.cx), cx(rm.cy), "e", 1);
  }
  function roomLogic(dt) {
    const p = R.p,
      rooms = R.lv.rooms,
      here = roomAtPx(p.x, p.y, 0);
    R.cur = here ? here.id : -1;
    if (here && !here.visited) {
      here.visited = true;
      revealAround(here);
      markShown(here);
      const I = ROOM_INFO[here.type];
      if (
        here.type !== "combat" &&
        here.type !== "start" &&
        here.type !== "boss"
      )
        banner(I.name.toUpperCase(), I.sub, I.col);
    }
    for (const r of rooms)
      if (
        !r.shownDone &&
        p.x > (r.x - 3) * TS &&
        p.x < (r.x + RW + 3) * TS &&
        p.y > (r.y - 3) * TS &&
        p.y < (r.y + RH + 3) * TS
      )
        markShown(r);
    const deep = roomAtPx(p.x, p.y, 1);
    if (
      deep &&
      deep.state === "idle" &&
      (deep.type === "combat" || deep.type === "elite" || deep.type === "boss")
    )
      startRoom(deep);
    for (const r of rooms)
      if (r.state === "active" && r.nextT > 0) {
        r.nextT -= dt;
        if (r.nextT <= 0) spawnWave(r);
      }
    updateSpawns(dt);
    // portal to the next floor
    const po = R.lv.portal;
    if (
      po &&
      !R.fade &&
      Math.hypot(p.x - cx(po.gx), p.y - cx(po.gy)) < TS * 0.9
    ) {
      R.fade = { t: 0, done: false };
      sfx("hole");
      banner("DESCENDING", "", R.theme.acc);
      footsteps(null);
    }
  }
  // --- things you press E on: shop pedestals and the blood altar
  function nearInteract() {
    const p = R.p;
    let best = null,
      bd = TS * 1.3;
    for (const d of R.lv.peds)
      if (!d.sold) {
        const k = Math.hypot(p.x - cx(d.gx), p.y - cx(d.gy));
        if (k < bd) {
          bd = k;
          best = { t: "ped", o: d };
        }
      }
    for (const a of R.lv.altars)
      if (!a.used) {
        const k = Math.hypot(p.x - cx(a.gx), p.y - cx(a.gy));
        if (k < bd) {
          bd = k;
          best = { t: "altar", o: a };
        }
      }
    for (const c of R.lv.chests)
      if (!c.open) {
        const k = Math.hypot(p.x - cx(c.gx), p.y - cx(c.gy));
        if (k < bd) {
          bd = k;
          best = { t: "chest", o: c };
        }
      }
    return best;
  }
  function itemInfo(d) {
    if (d.kind === "relic")
      return {
        name: RELICS[d.id].name,
        col: RELICS[d.id].col,
        ic: RELICS[d.id].ic,
      };
    if (d.kind === "heal")
      return { name: "Medkit +40% HP", col: "#6bff95", ic: "HP" };
    return { name: GUNS[d.id].name, col: GUNS[d.id].col, ic: GUNS[d.id].tag };
  }
  function interact() {
    const n = nearInteract(),
      p = R.p;
    if (!n) return;
    if (n.t === "chest") {
      openChest(n.o);
    } else if (n.t === "ped") {
      const d = n.o;
      if (R.coins < d.cost) {
        fxText(p.x, p.y - 30, "Need " + d.cost + " coins", "#ff6b6b", 14);
        return;
      }
      R.coins -= d.cost;
      d.sold = true;
      sfx("pick");
      ring(cx(d.gx), cx(d.gy), 70, "#6bff95", 0.4);
      if (d.kind === "relic") {
        giveItem(d.id);
      } else if (d.kind === "heal") {
        p.hp = Math.min(p.maxhp, p.hp + 2 * HPH);
        fxText(p.x, p.y - 30, "+" + 2 * HPH, "#6bff95", 16);
      } else {
        p.wid = d.id;
        refreshStats();
        p.mag = p.magMax;
        p.reload = 0;
        fxText(p.x, p.y - 30, GUNS[d.id].name, GUNS[d.id].col, 16);
      }
    } else {
      const a = n.o,
        cost = HPH;
      if (p.hp <= cost) {
        fxText(p.x, p.y - 30, "Too weak for the altar", "#ff6b6b", 14);
        return;
      }
      p.hp -= cost;
      a.used = true;
      R.flash = 0.25;
      sfx("hit");
      ring(cx(a.gx), cx(a.gy), 100, "#ff4d6d", 0.5);
      spawnDrop(rollRelic(true), a.gx, a.gy);
    }
  }

  /* ---------------- helpers: fx, banner, damage ---------------- */
  const _vf = { p: 0, r: 0, b: 0, e: 0, boom: 0, hit: 0 },
    _fxC = { p: 0, r: 0, b: 0, t: 0 };
  function resetVf() {
    _vf.p = _vf.r = _vf.b = _vf.e = _vf.boom = _vf.hit = 0;
  }
  function banner(text, sub, col) {
    R.banner = { text, sub, col, t: 2.4, max: 2.4 };
  }
  function fxText(x, y, txt, col, size) {
    if (_fxC.t >= 90) return;
    _fxC.t++;
    R.fx.push({
      k: "txt",
      x,
      y,
      txt,
      col,
      size: (size || 14) * 1.4,
      life: 1.1,
      max: 0.9,
    });
  }
  function burst(x, y, col, n, spd) {
    const k = Math.min(n, 28 - _vf.p, 160 - _fxC.p);
    if (k <= 0) return;
    _vf.p += k;
    _fxC.p += k;
    for (let i = 0; i < k; i++) {
      const a = Math.random() * 6.283,
        s = 60 + Math.random() * (spd || 240);
      R.fx.push({
        k: "p",
        x,
        y,
        vx: Math.cos(a) * s,
        vy: Math.sin(a) * s,
        life: 0.25 + Math.random() * 0.25,
        max: 0.5,
        col,
      });
    }
  }
  function ring(x, y, rad, col, life) {
    const big = rad >= 140;
    if (_fxC.r >= (big ? 40 : 28) || (!big && _vf.r >= 6)) return;
    _vf.r++;
    _fxC.r++;
    R.fx.push({
      k: "r",
      x,
      y,
      rad,
      col,
      life: life || 0.3,
      max: life || 0.3,
    });
  }
  function boltFx(x, y, x2, y2) {
    if (_fxC.b >= 24 || _vf.b >= 8) return;
    _vf.b++;
    _fxC.b++;
    R.fx.push({ k: "bolt", x, y, x2, y2, life: 0.18, max: 0.18 });
  }
  function hurtP(dmg, srcA) {
    const p = R.p;
    if (p.inv > 0 || p.dashing || R.dead || R.fade) return false;
    if (R.st.armor && roll(R.st.armor)) {
      p.inv = 0.5;
      fxText(p.x, p.y - 26, "BLOCK", "#c77dff", 16);
      ring(p.x, p.y, 60, "#c77dff", 0.3);
      sfx("parry");
      return true;
    }
    dmg = Math.max(8, Math.round(dmg * 1.2));
    if (R.zone && Math.hypot(p.x - R.zone.x, p.y - R.zone.y) < R.zone.r)
      dmg = Math.max(1, Math.round(dmg * 0.6)); // Fortify
    p.hp -= dmg;
    p.inv = 0.9;
    p.flash = 0.15;
    R.shake = Math.max(R.shake, 10);
    R.flash = 0.35;
    fxText(p.x, p.y - 26, "-" + dmg, "#ff6b6b", 18);
    burst(p.x, p.y, "#ff6b6b", 10);
    sfx("hit");
    if (p.hp <= 0) {
      if (
        R.rel.dio > 0
          ? useSpareLife()
          : lvl("rev") && !R.revived && (R.revived = true)
      ) {
        p.hp = Math.max(1, Math.ceil(p.maxhp / 2));
        p.inv = 2;
        banner("SECOND WIND", "You refuse to fall", "#fff27a");
        ring(p.x, p.y, 160, "#fff27a", 0.6);
        sfx("parry");
      } else {
        p.hp = 0;
        R.dead = true;
        R.deadT = 0;
        bankRun();
        try {
          AudioMgr.musicOn(false);
        } catch (e) {}
        footsteps(null);
        sfx("over");
      }
    }
    return true;
  }
  function explode(x, y, rad, dmg, own) {
    if (R.exps.length < 10 && _vf.e < 4) {
      _vf.e++;
      R.exps.push({ x, y, rad, life: 0.35, max: 0.35, own });
    }
    burst(x, y, own === "p" ? "#ff9f43" : "#ffe066", 16, 320);
    if (_vf.boom < 2) {
      _vf.boom++;
      sfx("boom");
    }
    if (Math.hypot(x - R.p.x, y - R.p.y) < 500) R.shake = Math.max(R.shake, 9);
    if (own === "p") {
      for (const e of R.en)
        if (e.alive) {
          const d = Math.hypot(e.x - x, e.y - y);
          if (d < rad + e.r)
            hitEnemy(e, dmg * (1 - (0.4 * d) / (rad + e.r)), false, true);
        }
    } else {
      const d = Math.hypot(R.p.x - x, R.p.y - y);
      if (d < rad + R.p.r) {
        R.hitAng = Math.atan2(y - R.p.y, x - R.p.x);
        hurtP(dmg);
      }
    }
  }
  function hitEnemy(e, dmg, crit, quiet) {
    if (!e.alive) return;
    e.hp -= dmg;
    e.flash = 0.1;
    R.hitMark = 0.15;
    damageNumber(e, dmg, crit);
    if (R.st.frost) e.slow = Math.max(e.slow, R.st.slowT);
    if (!e.awake) wake(e);
    if (!quiet && _vf.hit < 2) {
      _vf.hit++;
      sfx("hit");
    }
    if (e.hp <= 0) killEnemy(e, true);
  }
  function damageNumber(e, dmg, crit) {
    let f = e.num;
    if (!f || f.life < 0.85) {
      fxText(e.x + (Math.random() * 16 - 8), e.y - e.r - 8, "", "#ffffff", 14);
      f = R.fx[R.fx.length - 1];
      if (!f || f.k !== "txt") return;
      e.num = f;
      f.sum = 0;
      f.crit = 0;
    }
    f.sum += dmg;
    f.crit = Math.max(f.crit, +crit || 0);
    f.txt =
      (f.crit ? (f.crit > 1 ? "CRIT x" + f.crit + " " : "CRIT ") : "") +
      Math.round(f.sum);
    f.col = f.crit ? "#ffd166" : "#ffffff";
    f.size = f.crit ? 27 : 20;
  }
  function wake(e) {
    e.awake = true;
    for (const o of R.en)
      if (o.alive && o.room === e.room && e.room >= 0) o.awake = true;
  }
  const ESS_PER_COIN = 0.5; // coins are spent in the run; every coin you collect also earns essence for the hub
  function gainCoins(v) {
    R.coins += v;
    R.ess += v * ESS_PER_COIN;
  }
  function dropOrb(x, y, kind, v) {
    if (!floorAt(Math.floor(x / TS), Math.floor(y / TS))) {
      const f = freeNear(Math.floor(x / TS), Math.floor(y / TS));
      if (f) {
        x = cx(f.gx);
        y = cx(f.gy);
      }
    }
    const a = Math.random() * 6.283,
      s = 80 + Math.random() * 140;
    R.orbs.push({
      x,
      y,
      vx: Math.cos(a) * s,
      vy: Math.sin(a) * s,
      kind,
      v,
      life: 40,
    });
  }
  function killEnemy(e, reward) {
    if (!e.alive) return;
    e.alive = false;
    burst(e.x, e.y, e.def.col, 22, 320);
    ring(e.x, e.y, 60, e.def.col, 0.3);
    if (!reward) return;
    R.kills++;
    if (R.rel.inf) refreshStats();
    onKillItems(e);
    sfx("kill");
    R.shake = Math.max(R.shake, isBossT(e) ? 22 : 5);
    const n = e.def.ess * (e.elite ? 2 : 1) + Math.floor(R.layer / 2);
    for (let i = 0; i < n; i++) dropOrb(e.x, e.y, "e", 1);
    if (Math.random() < (e.elite ? 0.5 : 0.12)) dropOrb(e.x, e.y, "h", 12);
    if (R.st.vamp && roll(hyp(0.06, R.st.vamp))) {
      R.p.hp = Math.min(R.p.maxhp, R.p.hp + HPH);
      fxText(R.p.x, R.p.y - 28, "+" + HPH, "#6bff95", 14);
    }
    if (isBossT(e)) {
      R.fl.bossDead = true;
      R.fl.music = "";
      R.spawns = R.spawns.filter((s) => s.room !== e.room);
      banner("BOSS DEFEATED", "", "#c77dff");
      for (let i = 0; i < 40; i++) dropOrb(e.x, e.y, "e", 1);
      for (let i = 0; i < 3; i++) dropOrb(e.x, e.y, "h", 15);
      for (const o of R.en) if (o.alive && !isBossT(o)) killEnemy(o, false);
    }
    onKillVariant(e);
    checkRoomClear(R.lv.rooms[e.room]);
  }
  function onKillVariant(e) {
    if (e.type !== "splitter") return;
    const n = e.elite ? 3 : 2;
    for (let i = 0; i < n; i++) {
      const s = freeNear(e.gx, e.gy);
      if (!s) continue;
      const m = spawnEnemy("mite", s.gx, s.gy, e.room, true),
        a = Math.random() * 6.283;
      m.x = e.x;
      m.y = e.y;
      if (hitsWall(m.x, m.y, m.r)) {
        m.x = cx(s.gx);
        m.y = cx(s.gy);
      }
      m.vx = Math.cos(a) * 260;
      m.vy = Math.sin(a) * 260;
      m.cd = 0.6;
    }
    burst(e.x, e.y, "#d4f59a", 16, 360);
    ring(e.x, e.y, 70, "#d4f59a", 0.35);
    fxText(e.x, e.y - e.r - 18, "SPLIT", "#d4f59a", 13);
  }
  function freeNear(gx, gy) {
    const L = R.lv,
      d = R.dist,
      pt = playerTile(),
      haveD = !!d && d[pt.y * MW + pt.x] >= 0;
    const open = (x, y) =>
      (floorAt(x + 1, y) ? 1 : 0) +
      (floorAt(x - 1, y) ? 1 : 0) +
      (floorAt(x, y + 1) ? 1 : 0) +
      (floorAt(x, y - 1) ? 1 : 0);
    const cand = [];
    for (let dy = -6; dy <= 6; dy++)
      for (let dx = -6; dx <= 6; dx++) {
        const x = gx + dx,
          y = gy + dy;
        if (
          !floorAt(x, y) ||
          propAt(x, y) ||
          L.chests.some((c) => c.gx === x && c.gy === y) ||
          (L.traps && L.traps.some((t) => t.gx === x && t.gy === y))
        )
          continue;
        if (haveD && d[y * MW + x] < 0) continue; // must be reachable from where the player stands
        cand.push({ gx: x, gy: y, k: dx * dx + dy * dy, o: open(x, y) });
      }
    cand.sort((a, b) => a.k - b.k);
    return (
      cand.find((c) => c.o >= 3) ||
      cand.find((c) => c.o >= 2) ||
      cand[0] ||
      null
    ); // prefer open ground over nooks
  }

  /* ---------------- bullets ---------------- */
  function fireE(e, ang, sp, dmg, r, col) {
    R.bul.push({
      x: e.x + Math.cos(ang) * (e.r + 4),
      y: e.y + Math.sin(ang) * (e.r + 4),
      vx: Math.cos(ang) * sp,
      vy: Math.sin(ang) * sp,
      r: r || 5,
      dmg,
      life: 3,
      own: "e",
      col: col || "#ff9f43",
      hits: null,
    });
  }
  function startReload() {
    const p = R.p;
    if (p.reload > 0 || p.mag >= p.magMax) return;
    p.reload = GUNS[p.wid].reload * R.st.reloadMul;
    p.reloadMax = p.reload;
    sfx("reload");
  }
  function playerFire() {
    const p = R.p,
      W = GUNS[p.wid],
      st = R.st;
    if (p.reload > 0 && p.mag <= 0 && !R.dead) sfx("gunempty");
    if (p.reload > 0 || p.shootCd > 0 || R.dead) return;
    if (p.mag <= 0) {
      startReload();
      return;
    }
    const crit = rollCrit(),
      base = WDMG[p.wid] * st.dmg * (1 + crit),
      coef =
        W.coef !== undefined
          ? W.coef
          : W.pel > 1
            ? 0.35
            : p.wid === "smg"
              ? 0.6
              : 1;
    for (let i = 0; i < W.pel; i++) {
      const a = p.aim + (Math.random() * 2 - 1) * W.spread;
      R.bul.push({
        x: p.x + Math.cos(a) * 18,
        y: p.y + Math.sin(a) * 18,
        vx: Math.cos(a) * W.sp,
        vy: Math.sin(a) * W.sp,
        r: W.r,
        dmg: base,
        crit,
        life: W.life,
        own: "p",
        col: W.col,
        pierce: (W.pierce ? 99 : 0) + (W.pn || 0) + st.pierce,
        bounce: st.bounce,
        expl: W.expl ? 105 : 0,
        coef,
        hits: new Set(),
      });
    }
    p.mag--;
    p.shootCd = W.cd / st.rate;
    burst(
      p.x + Math.cos(p.aim) * 20,
      p.y + Math.sin(p.aim) * 20,
      W.col,
      3,
      160,
    );
    sfx(
      p.wid === "rocket"
        ? "rocket"
        : p.wid === "sniper" || p.wid === "rail"
          ? "sniper"
          : "shot",
      undefined,
      undefined,
      p.wid,
    );
    if (p.mag <= 0) startReload();
  }
  function updateBullets(dt) {
    const en = R.en,
      pr = R.p.r,
      plx = R.p.x,
      ply = R.p.y;
    for (let bi = 0; bi < R.bul.length; bi++) {
      const b = R.bul[bi];
      b.life -= dt;
      const sp = Math.sqrt(b.vx * b.vx + b.vy * b.vy),
        steps = Math.max(1, Math.ceil((sp * dt) / 10)),
        sdt = dt / steps;
      const isP = b.own === "p",
        pLim2 = (pr + b.r) * (pr + b.r);
      for (let s = 0; s < steps && b.life > 0; s++) {
        const px = b.x,
          py = b.y;
        b.x += b.vx * sdt;
        b.y += b.vy * sdt;
        if (solid(b.x, b.y)) {
          propHit(b);
          if (isP && b.bounce > 0) {
            b.bounce--;
            if (!solid(b.x, py)) b.vy = -b.vy;
            else if (!solid(px, b.y)) b.vx = -b.vx;
            else {
              b.vx = -b.vx;
              b.vy = -b.vy;
            }
            b.x = px;
            b.y = py;
            burst(b.x, b.y, "#f4f1de", 2, 90);
            continue;
          }
          b.life = 0;
          burst(b.x, b.y, b.col, 3, 120);
          if (b.expl)
            explode(b.x, b.y, b.expl, b.dmg * (b.expl > 60 ? 1 : 0.5), "p");
          break;
        }
        if (isP) {
          for (let ei = 0; ei < en.length; ei++) {
            const e = en[ei];
            if (!e.alive || b.hits.has(e)) continue;
            const dx = e.x - b.x,
              dy = e.y - b.y,
              rr = e.r + b.r;
            if (dx * dx + dy * dy >= rr * rr) continue;
            {
              const _sk = R.shake;
              directHit(e, b.dmg, b.crit, b.coef === undefined ? 0.5 : b.coef);
              b.landed = (b.landed || 0) + 1;
              classBulletHit(b, e);
              if (!isBossT(e)) R.shake = _sk;
            }
            if (b.expl) {
              explode(b.x, b.y, b.expl, b.dmg * (b.expl > 60 ? 1 : 0.5), "p");
              b.life = 0;
              break;
            }
            if (b.pierce > 0) {
              b.pierce--;
              b.hits.add(e);
            } else {
              b.life = 0;
              break;
            }
          }
        } else {
          const dx = plx - b.x,
            dy = ply - b.y;
          if (dx * dx + dy * dy < pLim2) {
            R.hitAng = Math.atan2(b.y - ply, b.x - plx);
            {
              const _sk = R.shake;
              if (hurtP(b.dmg)) b.life = 0;
              R.shake = _sk;
            }
          }
        }
        if (b.life <= 0) break;
      }
    }
    prune(R.bul, (b) => b.life > 0);
  }

  /* ---------------- enemies (grid steps) ---------------- */
  function playerTile() {
    const p = R.p;
    return { x: p.gx, y: p.gy };
  }
  const BDX = [1, -1, 0, 0],
    BDY = [0, 0, 1, -1];
  function bfs() {
    const d = R.dist,
      t = R.lv.t,
      pt = playerTile();
    d.fill(-1);
    const q1 = R.bq;
    let h = 0,
      tl = 0,
      start = pt.y * MW + pt.x;
    d[start] = 0;
    q1[tl++] = start;
    while (h < tl) {
      const i = q1[h++],
        x = i % MW,
        y = (i / MW) | 0,
        nd = d[i] + 1;
      for (let k = 0; k < 4; k++) {
        const nx = x + BDX[k],
          ny = y + BDY[k];
        if (nx >= 0 && nx < MW && ny >= 0 && ny < MH) {
          const j = ny * MW + nx;
          if (t[j] === 1 && d[j] < 0) {
            d[j] = nd;
            q1[tl++] = j;
          }
        }
      }
    }
  }
  function hitsWall(x, y, r) {
    const x0 = Math.floor((x - r) / TS),
      x1 = Math.floor((x + r) / TS),
      y0 = Math.floor((y - r) / TS),
      y1 = Math.floor((y + r) / TS);
    for (let gy = y0; gy <= y1; gy++)
      for (let gx = x0; gx <= x1; gx++) {
        if (
          gx >= 0 &&
          gy >= 0 &&
          gx < MW &&
          gy < MH &&
          R.lv.t[gy * MW + gx] === 1
        )
          continue;
        const nx = Math.max(gx * TS, Math.min(x, gx * TS + TS)),
          ny = Math.max(gy * TS, Math.min(y, gy * TS + TS));
        if ((x - nx) * (x - nx) + (y - ny) * (y - ny) < r * r) return true;
      }
    return false;
  }
  function moveC(o, dx, dy) {
    // circle vs tile walls, axis-separated so you slide along them
    const n = Math.max(1, Math.ceil(Math.hypot(dx, dy) / 10));
    dx /= n;
    dy /= n;
    for (let i = 0; i < n; i++) {
      o.x += dx;
      if (hitsWall(o.x, o.y, o.r)) o.x -= dx;
      o.y += dy;
      if (hitsWall(o.x, o.y, o.r)) o.y -= dy;
    }
  }
  function flowDir(e) {
    // follow the BFS distance field toward the player around walls
    const d = R.dist,
      cur = d[e.gy * MW + e.gx];
    let best = null,
      bs = cur < 0 ? 1e9 : cur;
    for (let oy = -1; oy <= 1; oy++)
      for (let ox = -1; ox <= 1; ox++) {
        if (!ox && !oy) continue;
        const nx = e.gx + ox,
          ny = e.gy + oy;
        if (!floorAt(nx, ny)) continue;
        if (
          ox &&
          oy &&
          (!floorAt(e.gx + ox, e.gy) || !floorAt(e.gx, e.gy + oy))
        )
          continue;
        const s = d[ny * MW + nx];
        if (s < 0) continue;
        const sc = s + (ox && oy ? 0.4 : 0);
        if (sc < bs) {
          bs = sc;
          best = [nx, ny];
        }
      }
    if (!best) return null;
    const tx = cx(best[0]) - e.x,
      ty = cx(best[1]) - e.y,
      l = Math.hypot(tx, ty) || 1;
    return [tx / l, ty / l];
  }
  function startAct(e, k, t, extra) {
    e.act = Object.assign({ k, t, dur: t }, extra || {});
  }
  function finishAct(e) {
    const a = e.act,
      p = R.p,
      dm = e.dm;
    e.act = null;
    switch (a.k) {
      case "swing":
        ring(
          e.x + Math.cos(a.ang) * 30,
          e.y + Math.sin(a.ang) * 30,
          34,
          "#ff6b6b",
          0.2,
        );
        if (Math.hypot(p.x - e.x, p.y - e.y) < TS * 1.5) {
          R.hitAng = Math.atan2(e.y - p.y, e.x - p.x);
          hurtP(e.def.dmg * dm);
        }
        break;
      case "aim":
        if (e.type === "gunner") fireE(e, a.ang, 340, e.def.dmg * dm, 5);
        else if (e.type === "spreader")
          for (let i = -2; i <= 2; i++)
            fireE(e, a.ang + i * 0.22, 280, e.def.dmg * dm, 5, "#ff8fab");
        else if (e.type === "marksman")
          fireE(e, a.ang, 950, e.def.dmg * dm, 4, "#7dff7d");
        else if (e.type === "blinker")
          for (let i = -1; i <= 1; i++)
            fireE(e, a.ang + i * 0.2, 310, e.def.dmg * dm, 5, "#a78bfa");
        else if (e.type === "mender")
          fireE(e, a.ang, 250, e.def.dmg * dm, 5, "#6bff95");
        break;
      case "fuse":
        explode(e.x, e.y, TS * 2.2, e.def.dmg * dm, "e");
        killEnemy(e, true);
        break;
      case "volley": {
        const n = R.layer >= 4 ? 8 : 6;
        for (let i = 0; i < n; i++)
          fireE(e, a.off + (i / n) * 6.283, 230, e.def.dmg * dm, 5, "#ff9f6b");
        sfx("bshot");
        ring(e.x, e.y, 50, "#ff9f6b", 0.25);
        break;
      }
      case "blink": {
        const col = e.def.col;
        burst(e.x, e.y, col, 12, 260);
        ring(e.x, e.y, 60, col, 0.3);
        for (let i = 0; i < 28; i++) {
          const an = Math.random() * 6.283,
            rd = TS * (3.2 + Math.random() * 2.6),
            nx = p.x + Math.cos(an) * rd,
            ny = p.y + Math.sin(an) * rd,
            gx = Math.floor(nx / TS),
            gy = Math.floor(ny / TS);
          if (
            !floorAt(gx, gy) ||
            hitsWall(nx, ny, e.r + 2) ||
            R.lv.rid[gy * MW + gx] !== e.room
          )
            continue;
          e.x = nx;
          e.y = ny;
          e.vx = e.vy = 0;
          burst(e.x, e.y, col, 14, 300);
          ring(e.x, e.y, 70, col, 0.3);
          break;
        }
        startAct(e, "aim", 0.5, { ang: Math.atan2(p.y - e.y, p.x - e.x) });
        break;
      }
      case "charge":
        explode(e.x, e.y, TS * 1.6, e.def.dmg * 0.8 * dm, "e");
        for (let i = 0; i < 12; i++)
          fireE(e, (i / 12) * 6.283, 260, e.def.dmg * 0.7 * dm, 5, "#ff7b54");
        R.shake = Math.max(R.shake, 12);
        break;
      case "stomp":
        explode(e.x, e.y, TS * 2.8, e.def.dmg * 1.5 * dm, "e");
        for (let i = 0; i < 10; i++)
          fireE(
            e,
            (i / 10) * 6.283 + 0.3,
            200,
            e.def.dmg * 0.6 * dm,
            5,
            "#ff7b54",
          );
        R.shake = Math.max(R.shake, 14);
        break;
      case "ring":
        for (let i = 0; i < 16; i++)
          fireE(e, (i / 16) * 6.283 + a.off, 230, e.def.dmg * dm, 6, "#c77dff");
        sfx("bhorn");
        break;
    }
  }
  function enemyUpdate(e, dt) {
    const p = R.p;
    e.flash = Math.max(0, e.flash - dt);
    e.slow = Math.max(0, e.slow - dt);
    e.cd -= dt;
    e.sdT -= dt;
    e.gx = Math.floor(e.x / TS);
    e.gy = Math.floor(e.y / TS);
    const dx = p.x - e.x,
      dy = p.y - e.y,
      dist = Math.hypot(dx, dy) || 1,
      ux = dx / dist,
      uy = dy / dist;
    if (!e.awake) {
      const pr = R.lv.rid[p.gy * MW + p.gx];
      if (
        (pr === e.room && pr >= 0) ||
        (dist < TS * 7 && los(e.x, e.y, p.x, p.y))
      )
        wake(e);
      else return;
    }
    const seen = los(e.x, e.y, p.x, p.y);
    let mx = 0,
      my = 0,
      busy = false;
    if (e.act) {
      busy = true;
      const a = e.act;
      a.t -= dt;
      if (a.k === "aim" && a.t > 0.12) a.ang = Math.atan2(dy, dx);
      if (a.k === "spiral") {
        a.f -= dt;
        if (a.f <= 0) {
          a.f = 0.09;
          a.a += 0.55;
          fireE(e, a.a, 250, e.def.dmg * e.dm, 5, "#c77dff");
        }
      }
      if (a.k === "burst") {
        a.f -= dt;
        if (a.f <= 0 && a.n > 0) {
          a.f = 0.2;
          a.n--;
          const ang = Math.atan2(dy, dx);
          for (let i = -1; i <= 1; i++)
            fireE(e, ang + i * 0.16, 330, e.def.dmg * e.dm, 5, "#c77dff");
          sfx("bshot");
        }
      }
      if (a.k === "charge") {
        if (a.ph === 0) {
          if (a.t > 0.25) a.ang = Math.atan2(dy, dx);
        } else {
          const sp = 620,
            px = e.x,
            py = e.y;
          moveC(e, Math.cos(a.ang) * sp * dt, Math.sin(a.ang) * sp * dt);
          e.vx = e.vy = 0;
          burst(e.x, e.y, "#ff7b54", 1, 60);
          if (Math.hypot(e.x - px, e.y - py) < sp * dt * 0.5) a.t = 0; // slammed into a wall
          if (!a.hit && dist < e.r + p.r + 4) {
            a.hit = true;
            R.hitAng = Math.atan2(e.y - p.y, e.x - p.x);
            hurtP(e.def.dmg * 1.6 * e.dm);
          }
        }
      }
      if (a.k === "lunge") {
        if (a.ph === 0) {
          if (a.t > 0.2) a.ang = Math.atan2(dy, dx);
        } else {
          const sp = 720,
            px = e.x,
            py = e.y;
          moveC(e, Math.cos(a.ang) * sp * dt, Math.sin(a.ang) * sp * dt);
          e.vx = e.vy = 0;
          burst(e.x, e.y, "#4cc9f0", 1, 60);
          if (Math.hypot(e.x - px, e.y - py) < sp * dt * 0.5) a.t = 0;
          if (!a.hit && dist < e.r + p.r + 4) {
            a.hit = true;
            R.hitAng = Math.atan2(e.y - p.y, e.x - p.x);
            hurtP(e.def.dmg * 1.5 * e.dm);
          }
        }
      }
      if (a.t <= 0) {
        if (a.k === "charge" && a.ph === 0) {
          a.ph = 1;
          a.t = 1.0;
          sfx("horn");
        } else if (a.k === "lunge" && a.ph === 0) {
          a.ph = 1;
          a.t = 0.32;
          sfx("dash");
        } else finishAct(e);
      }
    } else {
      const toward = () => {
        if (seen && dist < TS * 9) {
          mx = ux;
          my = uy;
        } else {
          const f = flowDir(e);
          if (f) {
            mx = f[0];
            my = f[1];
          } else {
            mx = ux;
            my = uy;
          }
        }
      };
      const flee = () => {
        mx = -ux;
        my = -uy;
      };
      const strafe = () => {
        if (e.sdT <= 0) {
          e.sdT = 0.8 + Math.random() * 1.2;
          e.sdir = -e.sdir;
        }
        mx = -uy * e.sdir * 0.8;
        my = ux * e.sdir * 0.8;
      };
      const ranged = (min, max, wind, cd, ang0) => {
        if (dist < min) flee();
        else if (seen && dist < max) {
          strafe();
          if (e.cd <= 0) {
            startAct(e, "aim", wind, { ang: Math.atan2(dy, dx) });
            e.cd = cd + Math.random() * 0.6;
          }
        } else toward();
      };
      switch (e.type) {
        case "grunt":
          if (dist < TS * 1.3) {
            if (e.cd <= 0) {
              startAct(e, "swing", 0.35, { ang: Math.atan2(dy, dx) });
              e.cd = 1.1;
            }
          } else toward();
          break;
        case "bomber":
          if (dist < TS * 1.3) startAct(e, "fuse", 0.7);
          else toward();
          break;
        case "gunner":
          ranged(TS * 3, TS * 9, 0.45, 1.5);
          break;
        case "spreader":
          ranged(TS * 2.5, TS * 7, 0.5, 2);
          break;
        case "marksman":
          ranged(TS * 5, TS * 14, 0.95, 2.4);
          break;
        case "dasher":
          if (seen && dist < TS * 5.5 && dist > TS * 1.2 && e.cd <= 0) {
            startAct(e, "lunge", 0.55, { ph: 0, ang: Math.atan2(dy, dx) });
            e.cd = 2.2 + Math.random() * 0.8;
          } else if (seen && dist < TS * 3.2) strafe();
          else toward();
          break;
        case "warden":
          if (
            e.shield > 0 &&
            e.shield < e.maxShield &&
            R.t - (e.lastHit || 0) > 3
          )
            e.shield = Math.min(
              e.maxShield,
              e.shield + e.maxShield * 0.25 * dt,
            );
          if (dist < TS * 1.3) {
            if (e.cd <= 0) {
              startAct(e, "swing", 0.45, { ang: Math.atan2(dy, dx) });
              e.cd = 1.4;
            }
          } else toward();
          break;
        case "splitter":
        case "mite":
          if (dist < TS * 1.2) {
            if (e.cd <= 0) {
              startAct(e, "swing", 0.4, { ang: Math.atan2(dy, dx) });
              e.cd = 1.0;
            }
          } else toward();
          break;
        case "turret":
          if (seen && dist < TS * 11 && e.cd <= 0) {
            e.tOff = (e.tOff || 0) + 0.35;
            startAct(e, "volley", 0.7, { off: e.tOff });
            e.cd = 2.0;
          }
          break;
        case "blinker":
          if (seen && e.cd <= 0) {
            startAct(e, "blink", 0.45, {});
            e.cd = 3 + Math.random() * 1.5;
          } else if (dist < TS * 3) flee();
          else if (seen && dist < TS * 9) strafe();
          else toward();
          break;
        case "mender": {
          let t0 = null,
            bd = 1e9;
          for (let i = 0; i < R.en.length; i++) {
            const o = R.en[i];
            if (
              !o.alive ||
              o === e ||
              o.type === "mender" ||
              isBossT(o) ||
              o.room !== e.room ||
              o.hp >= o.maxhp
            )
              continue;
            const d = Math.hypot(o.x - e.x, o.y - e.y);
            if (d < TS * 7 && d < bd) {
              bd = d;
              t0 = o;
            }
          }
          e.beam = t0;
          if (t0) {
            t0.hp = Math.min(t0.maxhp, t0.hp + t0.maxhp * 0.14 * dt);
            e.mhT = (e.mhT || 0) - dt;
            if (e.mhT <= 0) {
              e.mhT = 0.45;
              fxText(
                t0.x,
                t0.y - t0.r - 14,
                "+" + Math.max(1, Math.round(t0.maxhp * 0.063)),
                "#6bff95",
                11,
              );
              burst(t0.x, t0.y, "#6bff95", 3, 90);
            }
          }
          ranged(TS * 4, TS * 9, 0.7, 2.8);
          break;
        }
        case "boss2": {
          e.pat -= dt;
          if (e.hp < e.maxhp * 0.5 && !e.sum) {
            e.sum = true;
            for (let i = 0; i < 2; i++) {
              const s = freeNear(e.gx, e.gy);
              if (s) spawnEnemy("gunner", s.gx, s.gy, e.room, true);
            }
            fxText(e.x, e.y - 50, "REINFORCEMENTS", "#ff7b54", 16);
          }
          if (e.pat <= 0) {
            const k = e.pk++ % 4,
              fast = e.hp < e.maxhp * 0.5;
            e.pat = fast ? 1.2 : 1.9;
            if (k === 0 || k === 2)
              startAct(e, "charge", fast ? 0.65 : 0.9, {
                ph: 0,
                ang: Math.atan2(dy, dx),
              });
            else if (k === 1) startAct(e, "stomp", 0.7);
            else startAct(e, "burst", 0.8, { f: 0, n: fast ? 4 : 3 });
          } else if (dist > TS * 3.5) toward();
          else strafe();
          break;
        }
        case "boss": {
          e.pat -= dt;
          if (e.hp < e.maxhp * 0.5 && !e.sum) {
            e.sum = true;
            for (let i = 0; i < 3; i++) {
              const s = freeNear(e.gx, e.gy);
              if (s) spawnEnemy("grunt", s.gx, s.gy, e.room, true);
            }
            fxText(e.x, e.y - 50, "REINFORCEMENTS", "#c77dff", 16);
          }
          if (e.pat <= 0) {
            const k = e.pk++ % 3;
            e.pat = e.hp < e.maxhp * 0.5 ? 1.6 : 2.4;
            if (k === 0) startAct(e, "ring", 0.6, { off: Math.random() });
            else if (k === 1) startAct(e, "burst", 0.9, { f: 0, n: 3 });
            else startAct(e, "spiral", 2.4, { f: 0, a: Math.random() * 6 });
          } else if (dist > TS * 4) toward();
          else strafe();
          break;
        }
      }
    }
    // velocity + separation + collision
    const spd =
      (isBossT(e) ? 80 : (TS / e.def.spd) * 0.9) *
      (e.slow > 0 ? R.st.slowK : 1);
    const tvx = busy ? 0 : mx * spd,
      tvy = busy ? 0 : my * spd,
      k = Math.min(1, dt * 8);
    e.vx += (tvx - e.vx) * k;
    e.vy += (tvy - e.vy) * k;
    for (let i = 0; i < R.en.length; i++) {
      const o = R.en[i];
      if (o === e || !o.alive) continue;
      const ox = e.x - o.x,
        oy = e.y - o.y,
        min = e.r + o.r + 2,
        d2 = ox * ox + oy * oy;
      if (d2 < min * min && d2 > 1e-4) {
        const d = Math.sqrt(d2),
          f = ((min - d) * 6) / d;
        e.vx += ox * f;
        e.vy += oy * f;
      }
    }
    moveC(e, e.vx * dt, e.vy * dt);
  }

  /* ---------------- player ---------------- */
  let held = [];
  function onTile() {
    const p = R.p;
    for (const f of R.lv.fountains)
      if (!f.used && Math.hypot(p.x - cx(f.gx), p.y - cx(f.gy)) < 28) {
        f.used = true;
        const h = Math.ceil(p.maxhp / 2);
        p.hp = Math.min(p.maxhp, p.hp + h);
        fxText(p.x, p.y - 30, "+" + h, "#6bff95", 18);
        ring(p.x, p.y, 120, "#6bff95", 0.5);
        sfx("pick");
      }
  }
  function giveItem(id) {
    const I = RELICS[id],
      p = R.p,
      rc = I.col;
    if (!R.rel[id]) {
      R.order.push(id);
      R._itemsDirty = true;
    }
    R.rel[id] = (R.rel[id] || 0) + 1;
    refreshStats();
    const now = performance.now() / 1000;
    R.notes = (R.notes || []).filter((n) => n.id !== id);
    R.notes.push({ id, at: now, n: R.rel[id] });
    if (R.notes.length > 1) R.notes.shift();
    const big = RAR[I.rar].o === 0 ? 2 : I.rar === "uncommon" ? 1 : 0;
    ring(p.x, p.y, 110 + big * 70, rc, 0.55);
    if (big) ring(p.x, p.y, 70 + big * 40, "#ffffff", 0.4);
    burst(p.x, p.y, rc, 12 + big * 14, 340);
    if (big > 1) {
      R.flash = Math.max(R.flash, 0.25);
      R.shake = Math.max(R.shake, 8);
    }
    sfx("pick");
  }
  // a chest always throws out exactly one item; walk over it to take it
  function spawnDrop(id, gx, gy) {
    let tgt = null;
    for (const [dx, dy] of [
      [0, 1],
      [-1, 1],
      [1, 1],
      [-1, 0],
      [1, 0],
      [0, -1],
      [-1, -1],
      [1, -1],
    ]) {
      const x = gx + dx,
        y = gy + dy;
      if (
        floorAt(x, y) &&
        !propAt(x, y) &&
        !(R.lv.traps || []).some((t) => t.gx === x && t.gy === y) &&
        !R.lv.chests.some((c) => c.gx === x && c.gy === y) &&
        !R.drops.some((d) => d.gx === x && d.gy === y)
      ) {
        tgt = [x, y];
        break;
      }
    }
    if (!tgt) tgt = [gx, gy];
    R.drops.push({
      id,
      gx: tgt[0],
      gy: tgt[1],
      sx: cx(gx),
      sy: cx(gy),
      x: cx(tgt[0]),
      y: cx(tgt[1]),
      t: 0,
    });
  }
  function openChest(c) {
    c.open = true;
    const id = rollRelic(
      false,
      c.tier === "large" || c.tier === "boss" ? "uncommon" : null,
    );
    ring(cx(c.gx), cx(c.gy), 90, RELICS[id].col, 0.45);
    burst(cx(c.gx), cx(c.gy), "#ffd166", 18, 260);
    R.shake = Math.max(R.shake, 4);
    sfx("pick");
    spawnDrop(id, c.gx, c.gy);
  }

  /* ---------------- item effects ---------------- */
  // a chance roll; every Lucky Clover grants one more try
  function roll(chance) {
    const tries = 1 + ((R.rel && R.rel.clover) || 0);
    for (let i = 0; i < Math.min(tries, 60); i++)
      if (Math.random() < chance) return true;
    return false;
  }
  // chances above 100% trigger more than once
  const procs = (chance) => Math.floor(chance) + (roll(chance % 1) ? 1 : 0);
  const rollCrit = () => procs(R.st.crit);
  const later = (t, fn) => R.pending.push({ t, fn });
  function useSpareLife() {
    if (--R.rel.dio <= 0) {
      delete R.rel.dio;
      R.order = R.order.filter((k) => k !== "dio");
      R._itemsDirty = true;
    }
    fxText(R.p.x, R.p.y - 50, "Spare Life used", "#ff5b5b", 18);
    return true;
  }
  function procBlast(x, y, rad, dmg, col) {
    if (R.exps.length < 8 && _vf.e < 3) {
      _vf.e++;
      R.exps.push({ x, y, rad, life: 0.28, max: 0.28, own: "p" });
    }
    burst(x, y, col || "#ff9f43", 4, 260);
    if (_vf.boom < 1) {
      _vf.boom++;
      sfx("boom");
    }
    for (let i = 0; i < R.en.length; i++) {
      const e = R.en[i];
      if (!e.alive) continue;
      const dx = e.x - x,
        dy = e.y - y,
        rr = rad + e.r;
      if (dx * dx + dy * dy < rr * rr) hitEnemy(e, dmg, 0, true);
    }
  }
  // direct hits (bullets and blades) are the only thing that triggers on-hit items, so effects never loop
  function directHit(e, dmg, crit, coef) {
    const st = R.st,
      p = R.p;
    let m = 1;
    if (st.opener && e.hp > e.maxhp * 0.9) m += 0.5 * st.opener;
    if (st.focus && Math.hypot(e.x - p.x, e.y - p.y) < 150 + e.r)
      m += 0.15 * st.focus;
    if (st.giant && (e.elite || isBossT(e))) m += 0.2 * st.giant;
    if (e.mark > R.t) m += e.elite || isBossT(e) ? 0.1 : 0.2;
    const d = dmg * m,
      x = e.x,
      y = e.y;
    hitEnemy(e, d, crit, false);
    if (st.bleed) {
      const n = procs(st.bleed * coef);
      if (n && e.alive) {
        e.bl = e.bl || { rem: 0, tick: 0.35 };
        e.bl.rem += d * 1.2 * n;
      }
    }
    if (st.sticky) {
      const n = procs(st.sticky * coef);
      if (n) later(0.45, () => procBlast(e.x, e.y, 70, d * 1.8 * n, "#ffd166"));
    }
    if (st.spark && roll(0.25 * coef)) {
      const near = sparkTargets(e, x, y, 1 + st.spark);
      let px = x,
        py = y;
      for (const o of near) {
        boltFx(px, py, o.x, o.y);
        px = o.x;
        py = o.y;
        hitEnemy(o, d * (0.5 + 0.1 * st.spark), 0, true);
      }
    }
    if (st.missile && R.msl.length < 40 && roll(0.1 * coef)) {
      const a = p.aim + Math.PI + (Math.random() - 0.5) * 2.2;
      R.msl.push({
        x: p.x,
        y: p.y,
        vx: Math.cos(a) * 320,
        vy: Math.sin(a) * 320,
        tgt: e,
        dmg: d * 2.5 * st.missile,
        t: 0,
      });
    }
    if (st.echo)
      later(0.16, () => {
        if (e.alive) {
          ring(e.x, e.y, 36, "#ff9d9d", 0.2);
          hitEnemy(e, d * 0.35 * st.echo, 0, true);
        }
      });
  }
  function onKillItems(e) {
    const n = R.st.cask,
      x = e.x,
      y = e.y;
    if (n)
      later(0.1, () =>
        procBlast(x, y, 80 + 130 * hyp(0.15, n - 1), (20 + 14 * n) * R.st.dmg),
      );
    if (e.elite && roll(0.2))
      spawnDrop(rollRelic(false), Math.floor(x / TS), Math.floor(y / TS));
  }
  const _spCand = [],
    _orbP = [0, 0, 0];
  let _pendBuf = [];
  function sparkTargets(src, x, y, maxN) {
    _spCand.length = 0;
    for (let i = 0; i < R.en.length; i++) {
      const o = R.en[i];
      if (!o.alive || o === src) continue;
      const dx = o.x - x,
        dy = o.y - y,
        d2 = dx * dx + dy * dy;
      if (d2 < 67600) {
        o._sd2 = d2;
        _spCand.push(o);
      }
    }
    for (let i = 1; i < _spCand.length; i++) {
      const v = _spCand[i],
        vd = v._sd2;
      let j = i - 1;
      while (j >= 0 && _spCand[j]._sd2 > vd) {
        _spCand[j + 1] = _spCand[j];
        j--;
      }
      _spCand[j + 1] = v;
    }
    if (_spCand.length > maxN) _spCand.length = maxN;
    return _spCand;
  }
  const orbitPos = (i, n) => {
    const a = R.t * 3.2 + (i * 6.2832) / n;
    _orbP[0] = R.p.x + Math.cos(a) * 64;
    _orbP[1] = R.p.y + Math.sin(a) * 64;
    _orbP[2] = a;
    return _orbP;
  };
  function itemsUpdate(dt) {
    const p = R.p,
      st = R.st;
    if (R.pending.length) {
      const due = R.pending;
      _pendBuf.length = 0;
      R.pending = _pendBuf;
      _pendBuf = due;
      for (let i = 0; i < due.length; i++) {
        const q1 = due[i];
        q1.t -= dt;
        if (q1.t <= 0) q1.fn();
        else R.pending.push(q1);
      }
      due.length = 0;
    }
    for (const e of R.en) {
      if (!e.alive) continue;
      if (e.bl) {
        e.bl.tick -= dt;
        if (e.bl.tick <= 0) {
          e.bl.tick = 0.35;
          const d = Math.min(e.bl.rem, Math.max(2, e.bl.rem * 0.3));
          e.bl.rem -= d;
          burst(e.x, e.y, "#ff3b4d", 3, 120);
          hitEnemy(e, d, 0, true);
          if (e.bl && e.bl.rem <= 0.01) e.bl = null;
        }
      }
      e.orbCd = (e.orbCd || 0) - dt;
    }
    if (st.orbit) {
      const n = Math.min(8, 1 + st.orbit);
      for (let i = 0; i < n; i++) {
        const [x, y] = orbitPos(i, n);
        for (const e of R.en)
          if (
            e.alive &&
            e.orbCd <= 0 &&
            Math.hypot(e.x - x, e.y - y) < e.r + 12
          ) {
            e.orbCd = 0.35;
            hitEnemy(e, (8 + 8 * st.orbit) * st.dmg, 0, true);
          }
      }
    }
    for (const m of R.msl) {
      m.t += dt;
      if (!m.tgt || !m.tgt.alive) {
        let bd = 1e9;
        m.tgt = null;
        for (const e of R.en)
          if (e.alive) {
            const d = Math.hypot(e.x - m.x, e.y - m.y);
            if (d < bd) {
              bd = d;
              m.tgt = e;
            }
          }
      }
      if (m.tgt) {
        const dx = m.tgt.x - m.x,
          dy = m.tgt.y - m.y,
          d = Math.hypot(dx, dy) || 1,
          k = Math.min(1, dt * (2 + m.t * 14));
        m.vx += ((dx / d) * 620 - m.vx) * k;
        m.vy += ((dy / d) * 620 - m.vy) * k;
        if (d < m.tgt.r + 12) {
          m.done = true;
          procBlast(m.x, m.y, 55, m.dmg, "#ff7b54");
        }
      }
      m.x += m.vx * dt;
      m.y += m.vy * dt;
      if (R.fx.length < 500)
        R.fx.push({
          k: "p",
          x: m.x,
          y: m.y,
          vx: -m.vx * 0.12,
          vy: -m.vy * 0.12,
          life: 0.14,
          max: 0.2,
          col: "#ffb347",
        });
      if (m.t > 4) m.done = true;
    }
    prune(R.msl, (m) => !m.done);
    for (const d of R.drops) {
      d.t += dt;
      if (d.t > 0.6 && Math.hypot(p.x - d.x, p.y - d.y) < p.r + 20) {
        d.done = true;
        giveItem(d.id);
      }
    }
    prune(R.drops, (d) => !d.done);
  }

  /* ---------------- sword: wind-up, strike, follow-through ---------------- */
  const SWANIM = {
    // dur = longest animation time, wind / cut = share of it spent winding up / cutting
    shortsword: { dur: 0.27, wind: 0.2, cut: 0.34, back: 0.55, over: 0.4 },
    katana: { dur: 0.21, wind: 0.24, cut: 0.22, back: 0.7, over: 0.55 },
    rapier: { dur: 0.3, wind: 0.26, cut: 0.2, back: 0.28, over: 0 },
    greatsword: { dur: 0.58, wind: 0.36, cut: 0.24, back: 0.95, over: 0.5 },
    cutlass: { dur: 0.25, wind: 0.2, cut: 0.34, back: 0.6, over: 0.4 },
    daggers: { dur: 0.18, wind: 0.22, cut: 0.22, back: 0.6, over: 0.5 },
    halberd: { dur: 0.5, wind: 0.34, cut: 0.26, back: 0.8, over: 0.4 },
  };
  const clamp01 = (v) => (v < 0 ? 0 : v > 1 ? 1 : v);
  const eOut = (k) => 1 - Math.pow(1 - k, 3),
    eInOut = (k) => (k < 0.5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2);
  // where the blade is at progress u (0..1): off = angle from aim, ext = how far the hand reaches out
  function swordPose(p, u) {
    const S = SWORDS[p.wid],
      A = SWANIM[p.wid],
      dir = p.sd || 1,
      w = A.wind,
      c = w + A.cut,
      from = p.swFrom === undefined ? dir * 0.9 : p.swFrom,
      rest = -dir * 0.9;
    if (p.wid === "rapier") {
      const side = dir * A.back;
      if (u < w) {
        const k = eOut(u / w);
        return { off: from + (side - from) * k, ext: -13 * k };
      }
      if (u < c) {
        const k = 1 - Math.pow(1 - (u - w) / A.cut, 4);
        return { off: side * (1 - k), ext: -13 + (13 + p.thrust) * k };
      }
      const k = eInOut((u - c) / (1 - c));
      return { off: rest * k, ext: p.thrust * (1 - k) };
    }
    const wide = p.fin ? 1.3 : 1,
      start = dir * (S.arc / 2 + A.back) * wide,
      end = -dir * (S.arc / 2 + A.over) * wide;
    if (u < w) {
      const k = eOut(u / w);
      return { off: from + (start - from) * k, ext: -5 * k };
    }
    if (u < c) {
      const k = 1 - Math.pow(1 - (u - w) / A.cut, 3.2);
      return {
        off: start + (end - start) * k,
        ext: -5 + 5 * k + 7 * Math.sin(k * Math.PI),
      };
    }
    const k = (u - c) / (1 - c),
      settle = eInOut(clamp01((k - 0.3) / 0.7));
    return {
      off:
        end -
        dir * 0.14 * Math.sin(Math.min(1, k * 2.2) * Math.PI) +
        (rest - end) * settle,
      ext: 0,
    };
  }
  function swordSwing() {
    const p = R.p,
      S = SWORDS[p.wid],
      st = R.st;
    if (!S || p.shootCd > 0 || R.dead) return;
    const A = SWANIM[p.wid];
    p.shootCd = S.cd / st.rate;
    p.swFrom = p.bo;
    p.sd = -(p.sd || 1);
    p.combo =
      R.t - (p.lastSw || -9) < S.cd / st.rate + 0.35 ? (p.combo || 0) + 1 : 0;
    p.lastSw = R.t;
    p.fin = p.combo % 3 === 2;
    p.swMax = Math.max(0.055, Math.min(A.dur, p.shootCd * 0.95));
    p.swT = p.swMax;
    p.pend = true;
    p.hold = 0;
    p.thrust = p.cls === "mercenary" ? 0 : Math.max(10, S.reach * 0.22);
    sfx("swing");
  }
  // runs every frame of a swing: deflects bullets while the blade is moving, and lands the hit mid-cut
  function swordUpdate() {
    const p = R.p,
      S = SWORDS[p.wid],
      st = R.st;
    if (!S || !(p.swT > 0 || p.pend)) return;
    const A = SWANIM[p.wid],
      u = 1 - p.swT / p.swMax,
      ca = Math.cos(p.aim),
      sa = Math.sin(p.aim);
    if (p.cls !== "mercenary" && u < A.wind + A.cut + 0.08)
      for (const b of R.bul) {
        if (b.own !== "e") continue;
        const dx = b.x - p.x,
          dy = b.y - p.y;
        if (
          Math.hypot(dx, dy) < S.reach + b.r + 12 &&
          angDiff(Math.atan2(dy, dx), p.aim) < S.arc / 2 + 0.3
        ) {
          const sp = Math.hypot(b.vx, b.vy) * 1.15;
          b.vx = ca * sp;
          b.vy = sa * sp;
          b.own = "p";
          b.hits = new Set();
          b.dmg = Math.max(10, b.dmg) * 2 * st.dmg;
          b.col = "#ffffff";
          b.coef = 1;
          ring(b.x, b.y, 40, "#ffffff", 0.2);
          sfx("parry");
        }
      }
    if (!p.pend || u < A.wind + A.cut * 0.35) return;
    p.pend = false;
    let hits = 0;
    {
      const L = R.lv;
      if (L && L.props && L.props.length)
        for (const pr of L.props.slice()) {
          const dx = cx(pr.gx) - p.x,
            dy = cx(pr.gy) - p.y,
            d = Math.hypot(dx, dy) || 1;
          if (
            d < S.reach + TS * 0.55 &&
            angDiff(Math.atan2(dy, dx), p.aim) <
              S.arc / 2 + 0.15 + Math.atan2(TS * 0.5, d)
          ) {
            propMelee(pr, S.dmg * st.dmg * 2.2);
            hits++;
          }
        }
    }
    for (const e of R.en) {
      if (!e.alive) continue;
      const dx = e.x - p.x,
        dy = e.y - p.y,
        d = Math.hypot(dx, dy) || 1;
      if (
        d < S.reach + e.r &&
        (p.cmbFull || angDiff(Math.atan2(dy, dx), p.aim) < S.arc / 2 + 0.15)
      ) {
        const crit = rollCrit();
        directHit(e, S.dmg * st.dmg * (1 + crit), crit, 1);
        if (p.cls === "mercenary") mercHit(S);
        moveC(e, (dx / d) * S.kb * 8, (dy / d) * S.kb * 8);
        hits++;
        burst(e.x, e.y, crit ? "#ffd166" : S.col, 9, 420);
        if (R.fx.length < 700)
          R.fx.push({
            k: "cut",
            x: e.x,
            y: e.y,
            a: p.aim + (p.sd || 1) * 1.1,
            len: 34 + S.kb * 3,
            life: 0.16,
            max: 0.16,
          });
        R.punch = Math.max(R.punch || 0, 0.35 + S.kb * 0.04);
      }
    }
    if (hits) R.hitstop = Math.max(R.hitstop || 0, 0.1); // melee hit: 0.1s freeze
    if (hits) p.hold = Math.min(0.07, 0.022 + S.kb * 0.004); // hit-stop: the blade bites for a moment
    if (p.wid === "greatsword") {
      const x = p.x + ca * S.reach * 0.8,
        y = p.y + sa * S.reach * 0.8;
      ring(x, y, 60, S.col, 0.3);
      burst(x, y, "#ffd9a0", 12, 320);
    } else if (p.fin)
      ring(
        p.x + ca * S.reach * 0.7,
        p.y + sa * S.reach * 0.7,
        40,
        "#ffffff",
        0.22,
      );
    if (p.cls === "mercenary" && p.fin && p.cmb >= 10) mercShock(S);
    R.shake = Math.max(
      R.shake,
      hits ? 4 + S.kb * 0.4 : p.wid === "greatsword" ? 4 : 1,
    );
  }
  function playerUpdate(dt) {
    const p = R.p,
      st = R.st;
    p.inv -= dt;
    p.shootCd -= dt;
    if (p.hold > 0) p.hold -= dt;
    else p.swT = Math.max(0, (p.swT || 0) - dt);
    p.spin = Math.max(0, (p.spin || 0) - dt);
    p.flash = Math.max(0, p.flash - dt);
    if (p.reload > 0) {
      p.reload -= dt;
      if (p.reload <= 0) p.mag = p.magMax;
    }
    if (p.charges < st.charges) {
      p.dashRec += dt;
      if (p.dashRec >= st.dashRec) {
        p.dashRec = 0;
        p.charges++;
      }
    } else p.dashRec = 0;
    if (isMelee(p)) swordUpdate();
    if (st.regen && p.hp < p.maxhp)
      p.hp = Math.min(p.maxhp, p.hp + st.regen * 0.04 * HPH * dt);
    const z = Z();
    p.aim = Math.atan2(
      R.cam.y + mouse.cy / z - p.y,
      R.cam.x + mouse.cx / z - p.x,
    );
    let ix =
        (keys["d"] || keys["arrowright"] ? 1 : 0) -
        (keys["a"] || keys["arrowleft"] ? 1 : 0),
      iy =
        (keys["s"] || keys["arrowdown"] ? 1 : 0) -
        (keys["w"] || keys["arrowup"] ? 1 : 0);
    const il = Math.hypot(ix, iy);
    if (il) {
      ix /= il;
      iy /= il;
    }
    const shooting = !!(mouse.ldown || mouse.rdown || keys["j"] || keys["l"]);
    p.sprint =
      p.cls === "sword" && sprintHeld() && il > 0 && !shooting && p.dashT <= 0;
    if (q.dash && isMelee(p) && p.charges > 0 && p.dashT <= 0) {
      // dodge: Space
      p.dx = il ? ix : Math.cos(p.aim);
      p.dy = il ? iy : Math.sin(p.aim);
      p.brk = p.cls === "mercenary";
      p.dashT = p.brk ? 0.18 : 0.75;
      p.sv0 = Math.min(780, Math.max(Math.hypot(p.vx, p.vy) * 1.3, 540));
      R.shake = Math.max(R.shake, 3);
      p.charges--;
      p.inv = Math.max(p.inv, p.cls === "mercenary" ? 0.18 : 0.3);
      p.dashing = true;
      sfx("slide");
      R.shake = Math.max(R.shake, 5);
    }
    if (p.dashT > 0) {
      p.dashT -= dt;
      if (p.brk) {
        const k = Math.max(0, p.dashT) / 0.18,
          sp = 180 + 820 * Math.sqrt(k);
        p.vx = p.dx * sp;
        p.vy = p.dy * sp;
      } // mercenary lunge keeps its old burst
      else {
        // slide: burst that bleeds off, steerable, dusty; only the first part is invulnerable
        const k = Math.max(0, p.dashT) / 0.75,
          sp = (p.sv0 || 560) * Math.pow(k, 0.85);
        if (il) {
          const kk = Math.min(1, 0.9 * dt),
            nx = p.dx + (ix - p.dx) * kk,
            ny = p.dy + (iy - p.dy) * kk,
            nl = Math.hypot(nx, ny) || 1;
          p.dx = nx / nl;
          p.dy = ny / nl;
        }
        p.vx = p.dx * sp;
        p.vy = p.dy * sp;
        p.dashing = k > 0.75;
        if (Math.random() < dt * 70)
          burst(
            p.x - p.dx * p.r * 0.9,
            p.y - p.dy * p.r * 0.9,
            "#cdbf9f",
            2,
            120,
          );
      }
      if (p.brk || Math.random() < 0.4)
        R.fx.push({ k: "g", x: p.x, y: p.y, life: 0.22, max: 0.22 });
      if (p.dashT <= 0) {
        p.dashing = false;
        p.vx = p.dx * 110;
        p.vy = p.dy * 110;
      }
    } else {
      const mm = st.step * (p.sprint ? 1.55 : 1);
      p.vx += ix * 2400 * mm * dt;
      p.vy += iy * 2400 * mm * dt;
      const fr = Math.exp(-8 * dt);
      p.vx *= fr;
      p.vy *= fr;
    }
    moveC(p, p.vx * dt, p.vy * dt);
    p.gx = Math.max(0, Math.min(MW - 1, Math.floor(p.x / TS)));
    p.gy = Math.max(0, Math.min(MH - 1, Math.floor(p.y / TS)));
    onTile();
    if (R.eTap) {
      R.eTap = false;
      interact();
    }
    if (shooting) {
      if (isMelee(p)) swordSwing();
      else playerFire();
    }
    if (q.reload && !isMelee(p)) startReload();
    const sp = Math.hypot(p.vx, p.vy);
    footsteps(
      p.dashT <= 0 && sp > 70 ? (p.sprint && sp > 170 ? "run" : "walk") : null,
    );
  }
  function stepFx(dt) {
    _fxC.p = _fxC.r = _fxC.b = _fxC.t = 0;
    for (let i = 0; i < R.fx.length; i++) {
      const f = R.fx[i];
      f.life -= dt;
      if (f.k === "p") {
        f.x += f.vx * dt;
        f.y += f.vy * dt;
        f.vx *= 0.92;
        f.vy *= 0.92;
      } else if (f.k === "txt") f.y -= 40 * dt;
    }
    prune(R.fx, (f) => f.life > 0);
    for (let i = 0; i < R.fx.length; i++) {
      const k = R.fx[i].k;
      if (k === "p") _fxC.p++;
      else if (k === "r") _fxC.r++;
      else if (k === "bolt") _fxC.b++;
      else if (k === "txt") _fxC.t++;
    }
    for (let i = 0; i < R.exps.length; i++) R.exps[i].life -= dt;
    prune(R.exps, (x) => x.life > 0);
    if (R.banner) {
      R.banner.t -= dt;
      if (R.banner.t <= 0) R.banner = null;
    }
    R.shake = Math.max(0, R.shake - 40 * dt);
    R.flash = Math.max(0, R.flash - dt);
    R.hitMark = Math.max(0, (R.hitMark || 0) - dt);
  }
  function updateOrbs(dt) {
    const p = R.p,
      mr = 140,
      mr2 = mr * mr;
    for (let i = 0; i < R.orbs.length; i++) {
      const o = R.orbs[i];
      o.life -= dt;
      const dx = p.x - o.x,
        dy = p.y - o.y,
        d2 = dx * dx + dy * dy;
      if (d2 < mr2 && !R.dead) {
        const d = Math.sqrt(d2) || 1,
          s = (260 + 500 * (1 - d / mr)) / d;
        o.vx = dx * s;
        o.vy = dy * s;
      } else {
        o.vx *= 0.93;
        o.vy *= 0.93;
      }
      const nx = o.x + o.vx * dt,
        ny = o.y + o.vy * dt;
      if (!solid(nx, o.y)) o.x = nx;
      if (!solid(o.x, ny)) o.y = ny;
      if (d2 < 400 && !R.dead) {
        o.life = 0;
        if (o.kind === "e") {
          const v = Math.max(1, Math.round(o.v * R.st.greed));
          gainCoins(v);
          sfx("pick");
        } else {
          p.hp = Math.min(p.maxhp, p.hp + HPH * 0.75);
          fxText(p.x, p.y - 28, "+" + HPH * 0.75, "#6bff95", 13);
          sfx("pick");
        }
      }
    }
    prune(R.orbs, (o) => o.life > 0);
  }
  /* ---------------- main update ---------------- */
  function rgUpdate(dt) {
    resetVf();
    if (R.fade) {
      R.fade.t += dt;
      const k = R.fade.t / 0.55;
      if (!R.fade.done && k >= 1) {
        R.fade.done = true;
        loadLayer(R.layer + 1);
      }
      if (R.fade.t >= 1.1) R.fade = null;
      stepFx(dt);
      clearQ();
      return;
    }
    R.click = null;
    R.t += dt;
    if (R.dead) {
      R.deadT += dt;
      stepFx(dt);
      footsteps(null);
      if (
        R.deadT > 1.1 &&
        (q.swing || keys["enter"] || keys[" "] || R.clickGo)
      ) {
        R.clickGo = false;
        R.on = false;
        R.active = false;
        gameOn = false;
        clearQ();
        openMenu();
        hub();
        showScreen("rogue");
      }
      clearQ();
      return;
    }
    // occupancy
    const pt = playerTile();
    if (R.lastPT !== pt.y * MW + pt.x || R.dirtyDist) {
      R.lastPT = pt.y * MW + pt.x;
      R.dirtyDist = false;
      bfs();
    }
    playerUpdate(dt);
    roomLogic(dt);
    for (let i = 0; i < R.en.length; i++)
      if (R.en[i].alive) enemyUpdate(R.en[i], dt);
    prune(R.en, (e) => e.alive);
    updateBullets(dt);
    itemsUpdate(dt);
    prune(R.en, (e) => e.alive);
    updateOrbs(dt);
    stepFx(dt);
    // camera: Isaac style, it locks to the room you are in (and follows you through corridors)
    const z = Z(),
      W = winW / z,
      H = winH / z,
      p = R.p,
      rm = R.cur >= 0 ? R.lv.rooms[R.cur] : null;
    const lead = (rm ? 0.05 : 0.1) * OPT.lead,
      mx = R.cam.x + mouse.cx / z,
      my = R.cam.y + mouse.cy / z,
      k = 1 - Math.exp(-8 * dt);
    let tx = p.x + (mx - p.x) * lead - W / 2,
      ty = p.y + (my - p.y) * lead - H / 2;
    if (rm) {
      const rx = (rm.x - 1) * TS,
        rw = (RW + 2) * TS,
        ry = (rm.y - 1) * TS,
        rh = (RH + 2) * TS;
      tx =
        rw <= W ? rx + rw / 2 - W / 2 : Math.max(rx, Math.min(rx + rw - W, tx));
      ty =
        rh <= H ? ry + rh / 2 - H / 2 : Math.max(ry, Math.min(ry + rh - H, ty));
    }
    R.cam.x += (Math.max(0, Math.min(MW * TS - W, tx)) - R.cam.x) * k;
    R.cam.y += (Math.max(0, Math.min(MH * TS - H, ty)) - R.cam.y) * k;
    clearQ();
  }

  /* ---------------- drawing ---------------- */
  const FGc = "#e8eaf0",
    MUTc = "#8b90a0";
  let _sphShade = null,
    _auraSpr = null;
  function sphere(x, y, r, col, flash) {
    if (!_sphShade) {
      const c = document.createElement("canvas");
      c.width = c.height = 64;
      const k = c.getContext("2d");
      const g = k.createRadialGradient(
        32 - 32 * 0.35,
        32 - 32 * 0.4,
        3.2,
        32,
        32,
        33.6,
      );
      g.addColorStop(0, "rgba(255,255,255,0.45)");
      g.addColorStop(0.5, "rgba(255,255,255,0)");
      g.addColorStop(1, "rgba(0,0,0,0.35)");
      k.fillStyle = g;
      k.beginPath();
      k.arc(32, 32, 31.5, 0, 6.2832);
      k.fill();
      _sphShade = c;
    }
    ctx.beginPath();
    ctx.arc(x, y, r, 0, 6.2832);
    ctx.fillStyle = flash ? "#ffffff" : col;
    ctx.fill();
    ctx.drawImage(_sphShade, x - r, y - r, r * 2, r * 2);
  }
  function playerAura() {
    if (_auraSpr) return _auraSpr;
    const c = document.createElement("canvas");
    c.width = c.height = 128;
    const k = c.getContext("2d");
    const g = k.createRadialGradient(64, 64, 9, 64, 64, 64);
    g.addColorStop(0, "rgba(76,201,240,0.32)");
    g.addColorStop(1, "rgba(76,201,240,0)");
    k.fillStyle = g;
    k.fillRect(0, 0, 128, 128);
    return (_auraSpr = c);
  }
  let _expSprC = null;
  const _ringSprMap = new Map(),
    _pBuckets = new Map(),
    _pPool = [],
    _pDots = [[], [], []],
    _bBands = [[], []];
  function expSpr() {
    if (_expSprC) return _expSprC;
    const c = document.createElement("canvas");
    c.width = c.height = 192;
    const g = c.getContext("2d");
    g.fillStyle = "rgba(255,170,60,0.35)";
    g.beginPath();
    g.arc(96, 96, 90, 0, 6.2832);
    g.fill();
    g.strokeStyle = "rgba(255,230,160,1)";
    g.lineWidth = 4;
    g.stroke();
    return (_expSprC = c);
  }
  function ringSpr(col) {
    let c = _ringSprMap.get(col);
    if (c) return c;
    c = document.createElement("canvas");
    c.width = c.height = 192;
    const g = c.getContext("2d");
    g.strokeStyle = col;
    g.lineWidth = 5;
    g.beginPath();
    g.arc(96, 96, 88, 0, 6.2832);
    g.stroke();
    g.strokeStyle = "rgba(255,255,255,0.6)";
    g.lineWidth = 1.5;
    g.beginPath();
    g.arc(96, 96, 81, 0, 6.2832);
    g.stroke();
    _ringSprMap.set(col, c);
    return c;
  }
  /* ---- enemies are flat neon shapes (Just Shapes & Beats): each type has its own silhouette and pulses to a 120 bpm beat ---- */
  function poly(x, y, r, n, rot) {
    ctx.beginPath();
    for (let i = 0; i < n; i++) {
      const a = rot + (i * 6.2832) / n,
        px = x + Math.cos(a) * r,
        py = y + Math.sin(a) * r;
      if (i) ctx.lineTo(px, py);
      else ctx.moveTo(px, py);
    }
    ctx.closePath();
  }
  function starP(x, y, ro, ri, n, rot) {
    ctx.beginPath();
    for (let i = 0; i < n * 2; i++) {
      const a = rot + (i * Math.PI) / n,
        r = i & 1 ? ri : ro,
        px = x + Math.cos(a) * r,
        py = y + Math.sin(a) * r;
      if (i) ctx.lineTo(px, py);
      else ctx.moveTo(px, py);
    }
    ctx.closePath();
  }
  function drawShape(e, t, a) {
    const p = R.p,
      col = e.def.col,
      fl = e.flash > 0,
      x = e.x,
      y = e.y,
      ty = e.type;
    const ang = a && a.ang !== undefined ? a.ang : Math.atan2(p.y - y, p.x - x),
      bt = (t * 2) % 1,
      r = e.r * (1 + 0.09 * Math.pow(1 - bt, 3));
    let path,
      dark = null;
    if (ty === "grunt") {
      const rot = t * 1.4 + (a && a.k === "swing" ? t * 9 : 0) + 0.785;
      path = (k) => poly(x, y, r * k * 1.2, 4, rot);
      dark = () => {
        poly(x, y, r * 0.5, 4, -rot);
        ctx.stroke();
      };
    } else if (ty === "gunner") {
      path = (k) => poly(x, y, r * k * 1.25, 3, ang);
      dark = () => {
        ctx.beginPath();
        ctx.arc(x, y, r * 0.28, 0, 6.283);
        ctx.fill();
      };
    } else if (ty === "spreader") {
      path = (k) => starP(x, y, r * k * 1.3, r * k * 0.58, 5, ang);
      dark = () => {
        poly(x, y, r * 0.32, 5, ang);
        ctx.fill();
      };
    } else if (ty === "bomber") {
      const f = a && a.k === "fuse",
        sc = 1 + (f ? 0.18 * Math.sin(t * 22) : 0.06 * Math.sin(t * 6));
      path = (k) => poly(x, y, r * k * 1.3 * sc, 4, 0);
      dark = () => {
        ctx.beginPath();
        ctx.arc(x, y, r * 0.34, 0, 6.283);
        ctx.fillStyle = f && Math.floor(t * 14) % 2 ? "#ff4d4d" : "#14161c";
        ctx.fill();
      };
    } else if (ty === "marksman") {
      path = (k) => {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(ang);
        ctx.beginPath();
        ctx.moveTo(r * k * 1.8, 0);
        ctx.lineTo(-r * k * 0.95, -r * k * 0.9);
        ctx.lineTo(-r * k * 0.4, 0);
        ctx.lineTo(-r * k * 0.95, r * k * 0.9);
        ctx.closePath();
        ctx.restore();
      };
      dark = () => {
        ctx.beginPath();
        ctx.arc(
          x + Math.cos(ang) * r * 0.3,
          y + Math.sin(ang) * r * 0.3,
          r * 0.2,
          0,
          6.283,
        );
        ctx.fill();
      };
    } else if (ty === "dasher") {
      path = (k) => starP(x, y, r * k * 1.55, r * k * 0.55, 4, ang);
      dark = () => {
        ctx.beginPath();
        ctx.arc(x, y, r * 0.24, 0, 6.283);
        ctx.fill();
      };
    } else if (ty === "warden") {
      path = (k) => poly(x, y, r * k * 1.15, 6, 0.52);
      dark = () => {
        poly(x, y, r * 0.55, 6, 0.52);
        ctx.stroke();
      };
    } else if (ty === "splitter" || ty === "mite") {
      const sq = 0.12 * Math.sin(t * 5 + x * 0.05);
      path = (k) => {
        ctx.beginPath();
        ctx.ellipse(
          x,
          y,
          r * k * (1.15 + sq),
          r * k * (1.15 - sq),
          0,
          0,
          6.283,
        );
      };
      dark = () => {
        ctx.beginPath();
        ctx.arc(x - r * 0.3, y - r * 0.1, r * 0.17, 0, 6.283);
        ctx.arc(x + r * 0.3, y - r * 0.1, r * 0.17, 0, 6.283);
        ctx.fill();
      };
    } else if (ty === "mender") {
      path = (k) => {
        const s = r * k * 1.3,
          w = s * 0.42;
        ctx.beginPath();
        ctx.moveTo(x - w, y - s);
        ctx.lineTo(x + w, y - s);
        ctx.lineTo(x + w, y - w);
        ctx.lineTo(x + s, y - w);
        ctx.lineTo(x + s, y + w);
        ctx.lineTo(x + w, y + w);
        ctx.lineTo(x + w, y + s);
        ctx.lineTo(x - w, y + s);
        ctx.lineTo(x - w, y + w);
        ctx.lineTo(x - s, y + w);
        ctx.lineTo(x - s, y - w);
        ctx.lineTo(x - w, y - w);
        ctx.closePath();
      };
      dark = () => {
        ctx.beginPath();
        ctx.arc(x, y, r * 0.22, 0, 6.283);
        ctx.fill();
      };
    } else if (ty === "turret") {
      path = (k) => poly(x, y, r * k * 1.2, 8, 0.39);
      dark = () => {
        ctx.lineWidth = 5;
        ctx.beginPath();
        const o = (e.tOff || 0) + t * 0.4;
        for (let i = 0; i < 4; i++) {
          ctx.moveTo(x, y);
          ctx.lineTo(
            x + Math.cos(o + i * 1.5708) * r * 0.95,
            y + Math.sin(o + i * 1.5708) * r * 0.95,
          );
        }
        ctx.stroke();
        ctx.beginPath();
        ctx.arc(x, y, r * 0.3, 0, 6.283);
        ctx.fill();
      };
    } else if (ty === "blinker") {
      path = (k) => {
        const s = r * k * 1.2;
        ctx.beginPath();
        ctx.moveTo(x - s, y - s);
        ctx.lineTo(x + s, y - s);
        ctx.lineTo(x - s, y + s);
        ctx.lineTo(x + s, y + s);
        ctx.closePath();
      };
      dark = () => {
        ctx.beginPath();
        ctx.arc(x, y, r * 0.2, 0, 6.283);
        ctx.fill();
      };
    } else if (ty === "boss") {
      path = (k) => poly(x, y, r * k * 1.12, 6, t * 0.6);
      dark = () => {
        poly(x, y, r * 0.62, 3, -t * 1.3);
        ctx.fill();
        for (let i = 0; i < 3; i++) {
          const o = t * 1.1 + i * 2.094;
          ctx.beginPath();
          ctx.arc(
            x + Math.cos(o) * r * 1.5,
            y + Math.sin(o) * r * 1.5,
            4,
            0,
            6.283,
          );
          ctx.fillStyle = col;
          ctx.fill();
        }
      };
    } else {
      path = (k) => starP(x, y, r * k * 1.2, r * k * 0.84, 8, t * 0.35);
      dark = () => {
        poly(x, y, r * 0.55, 4, t * 0.8);
        ctx.fill();
      };
    }
    ctx.lineJoin = "round";
    path(1.35);
    ctx.globalAlpha = 0.14 + 0.14 * (1 - bt);
    ctx.fillStyle = col;
    ctx.fill();
    ctx.globalAlpha = 1; // beat glow
    path(1);
    ctx.fillStyle = fl ? "#ffffff" : col;
    ctx.fill();
    ctx.strokeStyle = "rgba(255,255,255,0.85)";
    ctx.lineWidth = 2.5;
    ctx.stroke();
    ctx.fillStyle = "#14161c";
    ctx.strokeStyle = "#14161c";
    ctx.lineWidth = 2.5;
    if (dark) dark();
    if (e.elite) {
      ctx.strokeStyle = "#ffd166";
      ctx.lineWidth = 3;
      ctx.setLineDash([7, 6]);
      ctx.lineDashOffset = -t * 20;
      ctx.beginPath();
      ctx.arc(x, y, e.r + 9, 0, 6.283);
      ctx.stroke();
      ctx.setLineDash([]);
      ctx.lineDashOffset = 0;
    }
  }

  // ---- stylish roguelite VFX ----
  {
    const _hit = hitEnemy,
      _kill = killEnemy,
      _exp = explode,
      _hurt = hurtP,
      _fx = stepFx,
      _fire = playerFire,
      _clr = clearRoom;
    hitEnemy = function (e, dmg, crit, quiet) {
      const had = e.alive;
      _hit(e, dmg, crit, quiet);
      if (had && !quiet) {
        burst(e.x, e.y, crit ? "#ffd166" : "#ffffff", crit ? 9 : 4, 300);
        if (crit) {
          ring(e.x, e.y, 46, "#ffd166", 0.25);
          R.punch = Math.max(R.punch || 0, 0.45);
        }
      }
    };
    killEnemy = function (e, rw) {
      const was = e.alive;
      _kill(e, rw);
      if (was && !e.alive) {
        const big = isBossT(e);
        ring(e.x, e.y, big ? 260 : 120, "#ffffff", 0.25);
        ring(e.x, e.y, big ? 200 : 80, e.def.col, 0.5);
        burst(e.x, e.y, "#ffffff", big ? 50 : 10, 460);
        R.punch = Math.max(R.punch || 0, big ? 1.8 : 0.7);
      }
    };
    explode = function (x, y, rad, dmg, own) {
      _exp(x, y, rad, dmg, own);
      ring(x, y, rad * 1.1, "#ffb347", 0.45);
      ring(x, y, rad * 0.6, "#ffffff", 0.3);
      R.punch = Math.max(R.punch || 0, 0.9);
    };
    hurtP = function (d, a) {
      const ok = _hurt(d, a);
      if (ok) {
        R.punch = Math.max(R.punch || 0, 1.2);
        ring(R.p.x, R.p.y, 100, "#ff6b6b", 0.35);
      }
      return ok;
    };
    clearRoom = function (rm) {
      _clr(rm);
      ring(R.p.x, R.p.y, 560, "#6bff95", 0.75);
      ring(R.p.x, R.p.y, 340, "#ffffff", 0.5);
      R.punch = Math.max(R.punch || 0, 0.9);
    };
    playerFire = function () {
      const p = R.p,
        m = p.mag;
      _fire();
      if (p.mag < m) {
        const ca = Math.cos(p.aim),
          sa = Math.sin(p.aim);
        burst(
          p.x + ca * (p.r + 16),
          p.y + sa * (p.r + 16),
          GUNS[p.wid].col,
          5,
          220,
        );
        {
          const fe = GUNFEEL[p.wid] || 0.3;
          R.punch = Math.max(R.punch || 0, 0.1 + 0.9 * fe);
          R.shake = Math.max(R.shake, 1 + 11 * fe);
        }
      }
    };
    stepFx = function (dt) {
      _fx(dt);
      R.punch = Math.max(0, (R.punch || 0) - dt * 5);
      const p = R.p;
      R.trail = R.trail || [];
      if (p && p.dashing && !R.dead && OPT.trails) {
        const l = R.trail[R.trail.length - 1];
        if (!l || Math.hypot(l.x - p.x, l.y - p.y) > 10)
          R.trail.push({ x: p.x, y: p.y, a: 0.6 });
      }
      for (let i = 0; i < R.trail.length; i++) R.trail[i].a -= dt * 2.4;
      prune(R.trail, (q) => q.a > 0);
    };
  }
  let VIG = null,
    VIGk = "";
  function rgAmbient(t) {
    const W = winW,
      H = winH,
      th = R.theme;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    const key = W + "x" + H;
    if (VIGk !== key) {
      VIGk = key;
      VIG = ctx.createRadialGradient(
        W / 2,
        H / 2,
        Math.min(W, H) * 0.34,
        W / 2,
        H / 2,
        Math.hypot(W, H) * 0.6,
      );
      VIG.addColorStop(0, "rgba(0,0,0,0)");
      VIG.addColorStop(1, "rgba(0,0,0,0.6)");
    }
    ctx.fillStyle = VIG;
    ctx.fillRect(0, 0, W, H);
    ctx.globalCompositeOperation = "lighter";
    ctx.fillStyle = th.acc;
    for (let i = 0; i < 30; i++) {
      const sp = 8 + (i % 5) * 5,
        x =
          ((i * 173.3 + t * sp * 0.7 + Math.sin(t * 0.4 + i) * 30) % (W + 40)) -
          20,
        y = ((((i * 97.1 - t * sp) % (H + 40)) + H + 40) % (H + 40)) - 20;
      ctx.globalAlpha = 0.1 + 0.09 * Math.sin(t * 1.5 + i);
      ctx.beginPath();
      ctx.arc(x, y, 1.2 + (i % 3) * 0.7, 0, 6.283);
      ctx.fill();
    }
    ctx.globalAlpha = 1;
    ctx.globalCompositeOperation = "source-over";
  }

  // ---- gameplay feedback pass: hit-stop, knockback, shields, kill streaks, directional damage ----
  {
    const _hit4 = hitEnemy,
      _kill4 = killEnemy,
      _hurt4 = hurtP,
      _fx4 = stepFx,
      _ru4 = rgUpdate,
      _en4 = enemyUpdate,
      _start4 = rgStart;
    const STREAK = {
      2: "DOUBLE KILL",
      3: "TRIPLE KILL",
      5: "RAMPAGE",
      8: "UNSTOPPABLE",
      12: "GODLIKE",
      20: "LEGENDARY",
    };
    hitEnemy = function (e, dmg, crit, quiet) {
      if (!e.alive) return;
      e.lastHit = R.t;
      if (e.shield > 0) {
        const ab = Math.min(e.shield, dmg);
        e.shield -= ab;
        dmg -= ab;
        e.flash = 0.1;
        R.hitMark = 0.15;
        burst(e.x, e.y, "#8be1ff", 4, 260);
        if (e.shield <= 0.01) {
          e.shield = 0;
          e.daze = 0.8;
          e.act = null;
          ring(e.x, e.y, 80, "#8be1ff", 0.4);
          ring(e.x, e.y, 46, "#ffffff", 0.25);
          burst(e.x, e.y, "#8be1ff", 18, 420);
          fxText(e.x, e.y - e.r - 24, "SHIELD BREAK", "#8be1ff", 14);
          R.hitstop = Math.max(R.hitstop || 0, 0.07);
          R.shake = Math.max(R.shake, 6);
          sfx("parry");
        }
        if (dmg < 0.5) return;
      }
      _hit4(e, dmg, crit, quiet);
      if (quiet) return;
      if (crit) R.hitstop = Math.max(R.hitstop || 0, 0.04);
      if (
        e.alive &&
        !isBossT(e) &&
        e.type !== "turret" &&
        R.p &&
        !isMelee(R.p)
      ) {
        const dx = e.x - R.p.x,
          dy = e.y - R.p.y,
          d = Math.hypot(dx, dy) || 1,
          k = crit ? 9 : 4;
        moveC(e, (dx / d) * k, (dy / d) * k);
      }
    };
    killEnemy = function (e, rw) {
      const was = e.alive;
      _kill4(e, rw);
      if (!(was && !e.alive && rw)) return;
      const big = isBossT(e) || e.elite;
      R.hitstop = Math.max(
        R.hitstop || 0,
        isBossT(e) ? 0.16 : big ? 0.09 : 0.04,
      );
      R.streak = (R.streak || 0) + 1;
      R.streakT = 3.2;
      R.streakPop = 0.35;
      if (R.streak > (R.bestStreak || 0)) R.bestStreak = R.streak;
      const nm = STREAK[R.streak];
      if (nm) {
        fxText(R.p.x, R.p.y - 52, nm, "#ffd166", 17);
        ring(R.p.x, R.p.y, 90 + Math.min(R.streak, 20) * 8, "#ffd166", 0.4);
        R.punch = Math.max(R.punch || 0, 1.1);
        sfx("pick");
      }
    };
    hurtP = function (d, a) {
      const hp0 = R.p.hp,
        ok = _hurt4(d, a);
      if (ok && R.p.hp < hp0) {
        R.hitT = 0.9;
        R.hitA0 = R.hitAng;
        R.streak = 0;
        R.hitstop = Math.max(R.hitstop || 0, 0.06);
      }
      R.hitAng = undefined;
      return ok;
    };
    stepFx = function (dt) {
      _fx4(dt);
      R.streakT = Math.max(0, (R.streakT || 0) - dt);
      if (R.streakT <= 0) R.streak = 0;
      R.streakPop = Math.max(0, (R.streakPop || 0) - dt);
      R.hitT = Math.max(0, (R.hitT || 0) - dt);
    };
    rgUpdate = function (dt) {
      if (R.hitstop > 0 && !R.dead && !R.fade) {
        R.hitstop = Math.min(0.18, R.hitstop) - dt;
        return;
      }
      R.hitstop = 0;
      return _ru4(dt);
    };
    enemyUpdate = function (e, dt) {
      if (e.daze > 0) {
        e.daze -= dt;
        e.flash = Math.max(0, e.flash - dt);
        e.vx *= 0.8;
        e.vy *= 0.8;
        return;
      }
      return _en4(e, dt);
    };
    rgStart = function () {
      _start4();
      R.streak = 0;
      R.streakT = 0;
      R.streakPop = 0;
      R.bestStreak = 0;
      R.hitstop = 0;
      R.hitT = 0;
      R.hitAng = undefined;
      R.hitA0 = undefined;
      R._hpLast = undefined;
      R._hpTr = undefined;
      R._bossTr = undefined;
      R._chip = null;
    };
  }

  // ---- skills (Q) ----
  const SKILLS = {
    /* class-exclusive: Commando */
    grenade: {
      cls: "commando",
      n: "Grenade",
      ic: "💣",
      col: "#7bd95b",
      cd: 8,
      tier: 0,
      d: "Lob a grenade at your aim. After a short fuse it bursts, hurting everything nearby.",
    },
    fortify: {
      cls: "commando",
      n: "Fortify",
      ic: "🛡️",
      col: "#a8f08a",
      cd: 16,
      tier: 1,
      d: "Plant a fortified zone at your feet for 7s. Inside it you deal +40% damage, take 40% less damage and Tempo never fades.",
    },
    salvo: {
      cls: "commando",
      n: "Final Salvo",
      ic: "💥",
      col: "#d7ff9b",
      cd: 22,
      tier: 2,
      d: "Empty the magazine in a 0.8s storm of piercing rounds. Every Tempo stack adds 10% damage, then you reload Primed.",
    },
    /* class-exclusive: Bandit */
    decoy: {
      cls: "bandit",
      n: "Decoy",
      ic: "🎭",
      col: "#ffd166",
      cd: 14,
      tier: 0,
      d: "Drop a decoy at your cursor for 5s. Nearby enemies chase and shoot it. It bursts at the end, marking and hurting everything close.",
    },
    swap: {
      cls: "bandit",
      n: "Switcheroo",
      ic: "🔀",
      col: "#ffe08a",
      cd: 10,
      tier: 1,
      d: "Swap places with the marked enemy nearest your cursor. It is stunned for 1.5s and you are briefly untouchable.",
    },
    lastcall: {
      cls: "bandit",
      n: "Last Call",
      ic: "🎯",
      col: "#ffb347",
      cd: 24,
      tier: 2,
      d: "Every marked enemy takes a guaranteed-crit shot for 4x weapon damage (bosses: capped at 8% of max health). Kills pay the Pouch double and bank it instantly.",
    },
    /* class-exclusive: Mercenary */
    charge: {
      cls: "mercenary",
      n: "Breakthrough",
      ic: "🏃",
      col: "#d36bff",
      cd: 12,
      tier: 0,
      d: "Charge 330px along your aim, untouchable, cutting every enemy three times, then finish with a slash. Each enemy adds Chain.",
    },
    cyclone: {
      cls: "mercenary",
      n: "Cyclone",
      ic: "🌪️",
      col: "#e9a6ff",
      cd: 12,
      tier: 1,
      d: "Spin for 1.2s while moving 20% faster, cutting everything around you every 0.2s. You can steer freely.",
    },
    cascade: {
      cls: "mercenary",
      n: "Cascade",
      ic: "⛓️",
      col: "#f3d6ff",
      cd: 20,
      tier: 2,
      d: "Blink through up to 5 nearby enemies in sequence for 70% damage each (more with Chain), then slam the ground.",
    },
  };
  const SK_NEED = [null, "boss", "boss2"],
    SK_BOSS = { boss: "THE GUARDIAN", boss2: "THE BRUTE" },
    SK_TIER = ["Basic", "Advanced", "Master"];
  if (!meta.boss || typeof meta.boss !== "object") meta.boss = {};
  const skOpen = (id) => {
    if (!SKILLS[id]) return false;
    const n = SK_NEED[SKILLS[id].tier];
    return !n || !!meta.boss[n];
  };
  if (!SKILLS[meta.skill] || !skOpen(meta.skill)) meta.skill = null;
  function useSkill() {
    const p = R.p,
      st = R.st,
      id = meta.skill,
      S = SKILLS[id];
    if (!S || (S.cls && S.cls !== p.cls) || R.dead || R.skCd > 0 || R.fade)
      return;
    R.skCd = S.cd;
    R.skMax = S.cd;
    R.punch = Math.max(R.punch || 0, 1.2);
    sfx(id === "heal" || id === "dome" ? "parry" : "boom");
    const foes = R.en.filter((e) => e.alive),
      dmgK = st.dmg;
    if (classSkill(id, p, st, foes, dmgK)) return;
    if (id === "nova") {
      ring(p.x, p.y, 280, "#ffffff", 0.45);
      ring(p.x, p.y, 190, "#4cc9f0", 0.35);
      burst(p.x, p.y, "#fff", 24, 480);
      for (const e of foes) {
        const dx = e.x - p.x,
          dy = e.y - p.y,
          d = Math.hypot(dx, dy) || 1;
        if (d < 270) {
          hitEnemy(e, 40 * dmgK, false, true);
          moveC(e, (dx / d) * 90, (dy / d) * 90);
        }
      }
      R.bul = R.bul.filter(
        (b) => b.own !== "e" || Math.hypot(b.x - p.x, b.y - p.y) > 270,
      );
    } else if (id === "heal") {
      p.hp = Math.min(p.maxhp, p.hp + 2 * HPH);
      ring(p.x, p.y, 120, "#6bff95", 0.6);
      burst(p.x, p.y, "#6bff95", 16, 200);
      fxText(p.x, p.y - 28, "+" + 2 * HPH, "#6bff95", 18);
    } else if (id === "rush") {
      R.rush = 4;
      ring(p.x, p.y, 110, "#ffd166", 0.4);
    } else if (id === "blink") {
      const ca = Math.cos(p.aim),
        sa = Math.sin(p.aim);
      R.trail = R.trail || [];
      let nx = p.x,
        ny = p.y;
      ring(p.x, p.y, 90, "#4cc9f0", 0.35);
      for (let d = 14; d <= 300; d += 14) {
        const tx = p.x + ca * d,
          ty = p.y + sa * d;
        if (hitsWall(tx, ty, p.r)) break;
        nx = tx;
        ny = ty;
        R.trail.push({ x: nx, y: ny, a: 0.6 - d / 700 });
      }
      p.x = nx;
      p.y = ny;
      p.vx = p.vy = 0;
      p.inv = Math.max(p.inv, 0.5);
      ring(nx, ny, 150, "#ffffff", 0.4);
      burst(nx, ny, "#4cc9f0", 18, 420);
      for (const e of foes)
        if (Math.hypot(e.x - nx, e.y - ny) < 130)
          hitEnemy(e, 30 * dmgK, false, true);
    } else if (id === "dome") {
      p.inv = Math.max(p.inv, 2.5);
      R.dome = 2.5;
      ring(p.x, p.y, 150, "#9be7ff", 0.5);
    } else if (id === "frost") {
      ring(p.x, p.y, 460, "#8be1ff", 0.6);
      ring(p.x, p.y, 300, "#ffffff", 0.4);
      for (const e of foes)
        if (Math.hypot(e.x - p.x, e.y - p.y) < 460) {
          e.slow = 4;
          hitEnemy(e, 20 * dmgK, false, true);
        }
    } else if (id === "storm") {
      for (let i = 0; i < 28; i++) {
        const a = (i / 28) * 6.2832;
        R.bul.push({
          x: p.x + Math.cos(a) * 18,
          y: p.y + Math.sin(a) * 18,
          vx: Math.cos(a) * 720,
          vy: Math.sin(a) * 720,
          r: 5,
          dmg: 14 * dmgK,
          crit: false,
          life: 1.2,
          own: "p",
          col: "#ff8fab",
          pierce: 2,
          bounce: 1,
          expl: 0,
          hits: new Set(),
        });
      }
      ring(p.x, p.y, 200, "#ff8fab", 0.5);
    } else if (id === "stop") {
      R.freeze = 3;
      ring(p.x, p.y, 600, "#c77dff", 0.7);
      ring(p.x, p.y, 300, "#ffffff", 0.4);
    } else if (id === "meteor") {
      R.meteors = R.meteors || [];
      foes.sort(
        (a, b) =>
          Math.hypot(a.x - p.x, a.y - p.y) - Math.hypot(b.x - p.x, b.y - p.y),
      );
      foes
        .slice(0, 6)
        .forEach((e, i) =>
          R.meteors.push({ x: e.x, y: e.y, t: 0.7 + i * 0.18 }),
        );
      if (!foes.length) {
        fxText(p.x, p.y - 30, "no targets", "#ff7b54", 14);
        R.skCd = 0.5;
      }
    }
  }
  {
    const _pu = playerUpdate,
      _kill2 = killEnemy,
      _fx2 = stepFx,
      _en = enemyUpdate,
      _ub = updateBullets,
      _fire2 = playerFire,
      _start = rgStart;
    playerUpdate = function (dt) {
      _pu(dt);
      R.skCd = Math.max(0, (R.skCd || 0) - dt);
      if (keys["q"] && !R.qd) {
        R.qd = 1;
        useSkill();
      }
      if (!keys["q"]) R.qd = 0;
    };
    playerFire = function () {
      const m = R.p.mag;
      _fire2();
      if (R.rush > 0 && R.p.mag < m) R.p.shootCd *= 0.5;
    };
    stepFx = function (dt) {
      _fx2(dt);
      R.rush = Math.max(0, (R.rush || 0) - dt);
      R.dome = Math.max(0, (R.dome || 0) - dt);
      if (R.freeze > 0) R.freeze = Math.max(0, R.freeze - dt);
      if (R.meteors) {
        for (let i = 0; i < R.meteors.length; i++) {
          const m = R.meteors[i];
          m.t -= dt;
          if (!m.w) {
            m.w = 1;
            ring(m.x, m.y, 110, "#ff7b54", 0.7);
          }
          if (m.t <= 0) {
            explode(m.x, m.y, 110, 60 * R.st.dmg, "p");
            m.done = 1;
          }
        }
        prune(R.meteors, (m) => !m.done);
      }
    };
    enemyUpdate = function (e, dt) {
      if (R.freeze > 0) {
        e.flash = Math.max(0, e.flash - dt);
        return;
      }
      return _en(e, dt);
    };
    updateBullets = function (dt) {
      if (R.freeze > 0) {
        const keep = R.bul.filter((b) => b.own === "e");
        R.bul = R.bul.filter((b) => b.own !== "e");
        _ub(dt);
        R.bul = R.bul.concat(keep);
      } else _ub(dt);
    };
    killEnemy = function (e, rw) {
      const was = e.alive;
      _kill2(e, rw);
      if (was && !e.alive && rw && isBossT(e) && !meta.boss[e.type]) {
        meta.boss[e.type] = true;
        saveMeta();
        banner(
          "SKILLS UNLOCKED",
          SK_BOSS[e.type] + " defeated · new skills in the hub",
          "#ffd166",
        );
      }
    };
    rgStart = function () {
      _start();
      R.skCd = 0;
      R.rush = 0;
      R.freeze = 0;
      R.meteors = [];
      R.dome = 0;
    };
  }

  /* ---------------- teleport intro: the descent into the first floor ---------------- */
  function drawIntro() {
    const I = R.intro,
      k = Math.min(1, I.t / I.dur),
      p = R.p;
    if (!p) return;
    const W = winW,
      H = winH,
      z = Z() * (1 + (R.punch || 0) * 0.03),
      sx = (p.x - R.cam.x) * z,
      sy = (p.y - R.cam.y) * z,
      ease = (t) => 1 - Math.pow(1 - t, 3);
    ctx.save();
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    // black curtain lifts as the arrival lands
    const dark = Math.max(0, 1 - k / 0.55);
    if (dark > 0) {
      ctx.globalAlpha = dark;
      ctx.fillStyle = "#05060a";
      ctx.fillRect(0, 0, W, H);
    }
    ctx.globalCompositeOperation = "lighter";
    // motes spiral in onto the player
    for (let i = 0; i < 28; i++) {
      const q = Math.max(0, Math.min(1, k / 0.5)),
        r = (1 - q) * (160 + (i % 5) * 26) * z,
        a = i * 0.7 + k * 9;
      ctx.globalAlpha = 0.85 * (1 - q * 0.6);
      ctx.fillStyle = i % 3 ? "#4cc9f0" : "#ffffff";
      ctx.beginPath();
      ctx.arc(
        sx + Math.cos(a) * r,
        sy + Math.sin(a) * r * 0.6,
        2.5 * z,
        0,
        6.2832,
      );
      ctx.fill();
    }
    // the beam: a column of light over the player that rises, then thins out
    const bk = Math.max(0, Math.min(1, (k - 0.1) / 0.35)),
      bf = Math.max(0, 1 - Math.max(0, k - 0.45) / 0.4);
    if (bk > 0 && bf > 0) {
      const h = 260 * z * ease(bk),
        g = ctx.createLinearGradient(0, sy - h, 0, sy + 20 * z);
      g.addColorStop(0, "rgba(76,201,240,0)");
      g.addColorStop(1, "rgba(255,255,255," + 0.9 * bf + ")");
      ctx.globalAlpha = 1;
      ctx.fillStyle = g;
      ctx.fillRect(
        sx - (14 * bf + 4) * z,
        sy - h,
        (28 * bf + 8) * z,
        h + 20 * z,
      );
    }
    // rings expanding from the player's feet
    for (let j = 0; j < 3; j++) {
      const rk = Math.max(0, Math.min(1, (k - 0.15 - j * 0.1) / 0.5));
      if (rk <= 0 || rk >= 1) continue;
      const rr = (20 + 220 * ease(rk)) * z;
      ctx.globalAlpha = (1 - rk) * 0.9;
      ctx.strokeStyle = j === 1 ? "#ffffff" : "#4cc9f0";
      ctx.lineWidth = (4 * (1 - rk) + 1) * z;
      ctx.beginPath();
      ctx.ellipse(sx, sy + 10 * z, rr, rr * 0.5, 0, 0, 6.2832);
      ctx.stroke();
    }
    // flash centred on the player at the moment of arrival
    const fk = Math.max(0, 1 - Math.abs(k - 0.5) / 0.14);
    if (fk > 0) {
      const g = ctx.createRadialGradient(
        sx,
        sy,
        0,
        sx,
        sy,
        Math.max(W, H) * 0.6,
      );
      g.addColorStop(0, "rgba(255,255,255," + fk + ")");
      g.addColorStop(1, "rgba(255,255,255,0)");
      ctx.globalAlpha = 1;
      ctx.fillStyle = g;
      ctx.fillRect(0, 0, W, H);
    }
    ctx.restore();
  }
  {
    const _rd = rgDraw,
      _ru = rgUpdate;
    rgUpdate = function (dt) {
      if (R.intro) {
        R.intro.t += dt;
        if (R.intro.t >= R.intro.dur) R.intro = null;
        return;
      }
      return _ru(dt);
    };
    rgDraw = function () {
      _rd();
      if (R.intro) drawIntro();
    };
  }

  /* ================= CLASS KITS: Commando / Bandit / Mercenary =================
   Layered on top of the existing gun and sword engines through wrappers and a few hooks:
   classInit, classUpdate (every frame), classBulletHit (gun hits), mercHit (sword hits), classSkill (Q), classHurt, classDraw, classHUD. */
  const momMax = () => 10 + 2 * (R.rel.fieldman || 0);
  const cmbMax = () => 20 + 5 * (R.rel.chain || 0);
  const markMax = () => 3 + (R.rel.ace || 0);
  const worldMouse = () => {
    const z = Z();
    return { x: R.cam.x + mouse.cx / z, y: R.cam.y + mouse.cy / z };
  };
  function classInit(p) {
    Object.assign(p, {
      mom: 0,
      momIdle: 0,
      momStep: 0,
      prime: 0,
      rlAct: false,
      rlFrame: -1,
      pouch: 0,
      pouchRoom: 0,
      cmb: 0,
      cmbIdle: 0,
      cmbFull: false,
      cmRate: 1,
      cmStep: 1,
      cmDmg: 1,
      brk: false,
      _dw: false,
      dHit: null,
      dRef: false,
      dRefT: -9,
    });
    R.marks = [];
    R.zone = null;
    R.decoy = null;
    R.pin = 0;
    R.salvo = null;
    R.gren = [];
    R.cyc = 0;
    R.cycT = 0;
    R.lcT = 0;
    R.cmTrack = [];
    R.lureOn = false;
  }
  function classUpdate(dt) {
    const p = R.p,
      id = p.cls;
    if (R.dead || !p) return;
    let rate = 1,
      step = 1,
      dmg = 1;
    R.pin = Math.max(0, (R.pin || 0) - dt);
    R.lcT = Math.max(0, (R.lcT || 0) - dt);
    if (R.gren)
      for (let i = R.gren.length - 1; i >= 0; i--) {
        // grenades: lob, then burst
        const g = R.gren[i];
        g.t += dt;
        const k = Math.min(1, g.t / g.fly);
        g.x = g.x0 + (g.x1 - g.x0) * k;
        g.y = g.y0 + (g.y1 - g.y0) * k;
        if (g.t >= g.fly + g.fuse) {
          explode(g.x, g.y, 140, 80 * R.st.dmg, "p");
          R.gren.splice(i, 1);
        }
      }
    if (id === "commando") {
      const z = R.zone,
        inZ = !!(z && Math.hypot(p.x - z.x, p.y - z.y) < z.r);
      if (z) {
        z.t -= dt;
        if (z.t <= 0) R.zone = null;
      }
      if (p.mom > 0 && !inZ && p.reload <= 0) {
        p.momIdle += dt;
        if (p.momIdle > 2 + 0.5 * (R.rel.fieldman || 0)) {
          p.momStep -= dt;
          if (p.momStep <= 0) {
            p.mom = Math.max(0, p.mom - 1);
            p.momStep = 0.4;
          }
        }
      }
      const s = Math.floor(p.mom);
      rate = 1 + 0.02 * s;
      step = 1 + 0.015 * s;
      dmg = 0.92 + 0.012 * s;
      if (R.pin > 0) step *= 0.75;
      if (inZ) dmg *= 1.4;
      // tactical reload: second R press inside the window
      if (p.reload > 0 && p.rlAct && q.reload && R.t !== p.rlFrame) {
        const f = 1 - p.reload / p.reloadMax;
        p.rlAct = false;
        if (f >= 0.5 && f <= 0.72) {
          p.reload = 0.001;
          p.prime = Math.ceil(p.magMax * 0.6);
          fxText(p.x, p.y - 34, "PERFECT", "#7bd95b", 18);
          ring(p.x, p.y, 90, "#7bd95b", 0.35);
          sfx("parry");
        } else {
          const x = p.reloadMax * 0.3;
          p.reload += x;
          p.reloadMax += x;
          fxText(p.x, p.y - 34, "JAM", "#ff6b6b", 15);
          sfx("gunjam");
        }
      }
      if (p.reload <= 0) p.rlAct = false;
      if (R.salvo) {
        const S = R.salvo,
          W = GUNS[p.wid];
        S.f -= dt;
        while (S.f <= 0 && S.left > 0) {
          S.f += S.dt;
          S.left--;
          const a = p.aim + (Math.random() * 2 - 1) * 0.18;
          R.bul.push({
            x: p.x + Math.cos(a) * 18,
            y: p.y + Math.sin(a) * 18,
            vx: Math.cos(a) * W.sp,
            vy: Math.sin(a) * W.sp,
            r: W.r,
            dmg: WDMG[p.wid] * R.st.dmg * (1 + 0.1 * S.mom),
            crit: 0,
            life: W.life,
            own: "p",
            col: "#d7ff9b",
            pierce: 3 + R.st.pierce,
            bounce: R.st.bounce,
            expl: 0,
            coef: 0.5,
            mg: 0,
            hits: new Set(),
          });
        }
        if (S.left <= 0) {
          R.salvo = null;
          p.mag = 0;
          startReload();
          p.rlAct = false;
          p.prime = Math.ceil(p.magMax / 2);
        }
        sfx("shot", undefined, undefined, p.wid);
      }
    } else if (id === "mercenary") {
      p.cmbIdle += dt;
      if (p.cmb > 0 && p.cmbIdle > 1.4 + 0.4 * (R.rel.chain || 0))
        p.cmb = Math.max(0, p.cmb - dt * 6);
      const s = Math.floor(p.cmb);
      rate = 1 + 0.015 * s;
      step = 1 + 0.01 * s;
      p.cmbFull = s >= 20;
      if (R.cyc > 0) {
        step *= 1.2;
        R.cyc -= dt;
        R.cycT -= dt;
        p.spin = 0.45 * (1 - ((R.t * 2.4) % 1));
        if (R.cycT <= 0) {
          R.cycT = 0.2;
          const S = SWORDS[p.wid];
          for (const e of R.en)
            if (
              e.alive &&
              Math.hypot(e.x - p.x, e.y - p.y) < S.reach + e.r + 12
            ) {
              directHit(e, S.dmg * R.st.dmg * 0.7, 0, 1);
              mercHit(S);
              const dx = e.x - p.x,
                dy = e.y - p.y,
                d = Math.hypot(dx, dy) || 1;
              moveC(e, (dx / d) * 10, (dy / d) * 10);
            }
          ring(p.x, p.y, S.reach, "#e9a6ff", 0.2);
        }
      }
      // lunge dash: cuts everything it passes
      if (p.dashT > 0) {
        if (!p._dw) {
          p._dw = true;
          p.dHit = new Set();
          p.dRef = false;
        }
        const S = SWORDS[p.wid],
          bk = p.brk;
        for (const e of R.en)
          if (
            e.alive &&
            !p.dHit.has(e) &&
            Math.hypot(e.x - p.x, e.y - p.y) < e.r + p.r + 12
          ) {
            p.dHit.add(e);
            for (let i = 0; i < (bk ? 3 : 1); i++)
              later(0.05 * i, () => {
                if (e.alive)
                  directHit(e, S.dmg * R.st.dmg * (bk ? 0.4 : 0.4), 0, 1);
              });
            mercHit(S);
            p.cmb = Math.min(
              cmbMax(),
              p.cmb + (bk ? 1 : 0) + 2 * (R.rel.spurs || 0),
            );
            burst(e.x, e.y, "#d36bff", 8, 300);
            R.shake = Math.max(R.shake, 4);
            if (!bk && !p.dRef && R.t - p.dRefT > 0.25) {
              p.dRef = true;
              p.dRefT = R.t;
              p.charges = Math.min(R.st.charges, p.charges + 1);
              fxText(p.x, p.y - 30, "CHAIN", "#d36bff", 15);
            }
          }
      } else if (p._dw) {
        p._dw = false;
        if (p.brk) {
          p.brk = false;
          p.shootCd = 0;
          swordSwing();
          p.fin = true;
          ring(p.x, p.y, 120, "#d36bff", 0.3);
        }
      }
    } else if (id === "bandit") {
      R.marks = R.marks.filter((e) => e.alive && e.mark > R.t);
      const d = R.decoy;
      if (d) {
        d.t -= dt;
        if (d.t <= 0) {
          R.decoy = null;
          ring(d.x, d.y, 220, "#ffd166", 0.5);
          ring(d.x, d.y, 120, "#ffffff", 0.3);
          burst(d.x, d.y, "#ffd166", 20, 420);
          sfx("boom");
          const near = R.en
            .filter((e) => e.alive && Math.hypot(e.x - d.x, e.y - d.y) < 220)
            .sort(
              (a, b) =>
                Math.hypot(a.x - d.x, a.y - d.y) -
                Math.hypot(b.x - d.x, b.y - d.y),
            );
          for (const e of near) {
            hitEnemy(e, 18 * R.st.dmg, false, true);
          }
          for (const e of near.slice(0, markMax())) banditMark(e);
        }
      }
    }
    if (rate !== p.cmRate || step !== p.cmStep || dmg !== p.cmDmg) {
      p.cmRate = rate;
      p.cmStep = step;
      p.cmDmg = dmg;
      refreshStats();
    }
  }
  function banditMark(e) {
    if (!e.alive || e.mark > R.t) return;
    e.mark = R.t + 8;
    R.marks.push(e);
    while (R.marks.length > markMax()) {
      const o = R.marks.shift();
      o.mark = 0;
    }
    ring(e.x, e.y, 34, "#ffd166", 0.25);
  }
  function classBulletHit(b, e) {
    const p = R.p;
    if (p.cls === "commando") {
      let g =
        (b.mg === undefined ? 1 : b.mg) *
        (b.landed > 1 ? 0.5 : 1) *
        (R.pin > 0 ? 2 : 1);
      if (b.crit) g += 1;
      if (g > 0) {
        p.mom = Math.min(momMax(), p.mom + g);
        p.momIdle = 0;
      }
      if (R.pin > 0 && e.alive) {
        e.slow = Math.max(e.slow || 0, 2.5);
        e.supp = 2.5;
      }
      if (b.primed && R.rel.brass && e.alive) {
        e.bl = e.bl || { rem: 0, tick: 0.35 };
        e.bl.rem += b.dmg * 0.6 * R.rel.brass;
      }
    } else if (p.cls === "bandit") banditMark(e);
  }
  function mercHit(S) {
    const p = R.p;
    p.cmbIdle = 0;
    p.cmb = Math.min(cmbMax(), p.cmb + (S.cg || 1));
  }
  function mercShock(S) {
    const p = R.p;
    ring(p.x, p.y, S.reach + 70, "#d36bff", 0.35);
    for (const e of R.en)
      if (e.alive && Math.hypot(e.x - p.x, e.y - p.y) < S.reach + 70 + e.r)
        directHit(e, S.dmg * R.st.dmg * 0.8, 0, 0.5);
  }
  function bankPouch() {
    const p = R.p;
    if (!p || !(p.pouch > 0)) return;
    gainCoins(p.pouch);
    fxText(p.x, p.y - 40, "+" + p.pouch + " pouch", "#ffd166", 16);
    sfx("pick");
    p.pouch = 0;
    p.pouchRoom = 0;
  }
  function classHurt() {
    const p = R.p;
    if (p.cls === "commando") {
      p.mom = 0;
      p.momIdle = 0;
    } else if (p.cls === "mercenary") {
      if (p.cmb > 0) fxText(p.x, p.y - 44, "CHAIN LOST", "#d36bff", 13);
      p.cmb = 0;
    } else if (p.cls === "bandit" && p.pouch > 0) {
      const lose = Math.floor((p.pouch * 0.5) / (1 + (R.rel.fence || 0)));
      if (lose > 0) {
        p.pouch -= lose;
        const n = Math.min(lose, 14);
        for (let i = 0; i < n; i++) {
          dropOrb(p.x, p.y, "e", Math.max(1, Math.round(lose / n)));
          R.orbs[R.orbs.length - 1].life = 6;
        }
        fxText(p.x, p.y - 44, "POUCH -" + lose, "#ff6b6b", 15);
      }
    }
  }
  function classSkill(id, p, st, foes, dmgK) {
    const S = SKILLS[id],
      col = S.col;
    if (id === "whirl") {
      // Swordsman: Whirlwind (was missing in the Roguelite)
      const W = SWORDS[p.wid];
      p.spin = 0.45;
      ring(p.x, p.y, 150, col, 0.4);
      ring(p.x, p.y, 100, "#ffffff", 0.3);
      burst(p.x, p.y, col, 26, 520);
      R.bul = R.bul.filter(
        (b) => b.own !== "e" || Math.hypot(b.x - p.x, b.y - p.y) > 160,
      );
      for (let i = 0; i < 3; i++)
        later(0.15 * i, () => {
          for (const e of R.en)
            if (e.alive && Math.hypot(e.x - R.p.x, e.y - R.p.y) < 150 + e.r) {
              directHit(e, W.dmg * R.st.dmg * 0.9, 0, 0.6);
              const dx = e.x - R.p.x,
                dy = e.y - R.p.y,
                d = Math.hypot(dx, dy) || 1;
              moveC(e, (dx / d) * 14, (dy / d) * 14);
            }
        });
      return true;
    }
    if (id === "grenade") {
      const w = worldMouse(),
        dx = w.x - p.x,
        dy = w.y - p.y,
        d = Math.hypot(dx, dy) || 1,
        dist = Math.min(d, 420),
        ux = dx / d,
        uy = dy / d;
      let tx = p.x,
        ty = p.y;
      for (let s = 20; s <= dist; s += 10) {
        if (solid(p.x + ux * s, p.y + uy * s)) break;
        tx = p.x + ux * s;
        ty = p.y + uy * s;
      } // stops at the first wall or crate
      R.gren.push({
        x0: p.x,
        y0: p.y,
        x1: tx,
        y1: ty,
        x: p.x,
        y: p.y,
        t: 0,
        fly: 0.5,
        fuse: 0.4,
      });
      sfx("dash");
      return true;
    }
    if (id === "fortify") {
      R.zone = { x: p.x, y: p.y, r: 170, t: 7 };
      ring(p.x, p.y, 170, col, 0.5);
      ring(p.x, p.y, 90, "#ffffff", 0.3);
      burst(p.x, p.y, col, 18, 320);
      return true;
    }
    if (id === "salvo") {
      if (R.salvo) {
        R.skCd = 0.5;
        return true;
      }
      p.reload = 0;
      p.rlAct = false;
      R.salvo = { f: 0, dt: 0.05, left: 16, mom: Math.floor(p.mom) };
      p.mom = 0;
      p.momIdle = 0;
      ring(p.x, p.y, 110, col, 0.4);
      burst(p.x, p.y, col, 14, 360);
      return true;
    }
    if (id === "decoy") {
      const m = worldMouse();
      let dx = m.x - p.x,
        dy = m.y - p.y;
      const d0 = Math.hypot(dx, dy) || 1,
        d = Math.min(d0, 380);
      dx /= d0;
      dy /= d0;
      let k = d;
      while (k > 10 && hitsWall(p.x + dx * k, p.y + dy * k, 12)) k -= 12;
      R.decoy = { x: p.x + dx * k, y: p.y + dy * k, t: 5 };
      ring(R.decoy.x, R.decoy.y, 70, col, 0.4);
      burst(R.decoy.x, R.decoy.y, col, 12, 240);
      return true;
    }
    if (id === "swap") {
      const m = worldMouse(),
        cand = R.marks
          .filter((e) => e.alive)
          .sort(
            (a, b) =>
              Math.hypot(a.x - m.x, a.y - m.y) -
              Math.hypot(b.x - m.x, b.y - m.y),
          )[0];
      if (!cand) {
        fxText(p.x, p.y - 30, "no marks", col, 14);
        R.skCd = 0.5;
        return true;
      }
      const ox = p.x,
        oy = p.y;
      ring(ox, oy, 80, col, 0.3);
      p.x = cand.x;
      p.y = cand.y;
      p.vx = p.vy = 0;
      cand.x = ox;
      cand.y = oy;
      cand.vx = cand.vy = 0;
      cand.stun = 1.5;
      p.inv = Math.max(p.inv, 0.5);
      ring(p.x, p.y, 100, "#ffffff", 0.35);
      burst(p.x, p.y, col, 16, 360);
      hitEnemy(cand, 20 * dmgK, false, true);
      return true;
    }
    if (id === "lastcall") {
      const list = R.marks.filter((e) => e.alive);
      if (!list.length) {
        fxText(p.x, p.y - 30, "no marks", col, 14);
        R.skCd = 0.5;
        return true;
      }
      R.lcT = 0.2 * list.length + 1.2;
      list.forEach((e, i) =>
        later(0.2 * (i + 1), () => {
          if (!e.alive) return;
          const P = R.p;
          boltFx(P.x, P.y, e.x, e.y);
          let d = Math.max(60, WDMG[P.wid] * 4) * R.st.dmg;
          if (isBossT(e)) d = Math.min(d, e.maxhp * 0.08);
          directHit(e, d, 1, 1);
        }),
      );
      return true;
    }
    if (id === "charge") {
      p.dx = Math.cos(p.aim);
      p.dy = Math.sin(p.aim);
      p.dashT = 0.35;
      p.dashing = true;
      p.brk = true;
      p.inv = Math.max(p.inv, 0.3);
      ring(p.x, p.y, 90, col, 0.3);
      sfx("dash");
      return true;
    }
    if (id === "cyclone") {
      R.cyc = 1.2;
      R.cycT = 0;
      p.spin = 0.45;
      ring(p.x, p.y, 130, col, 0.4);
      return true;
    }
    if (id === "cascade") {
      const W = SWORDS[p.wid],
        list = foes
          .filter((e) => Math.hypot(e.x - p.x, e.y - p.y) < 520)
          .sort(
            (a, b) =>
              Math.hypot(a.x - p.x, a.y - p.y) -
              Math.hypot(b.x - p.x, b.y - p.y),
          )
          .slice(0, 5);
      if (!list.length) {
        fxText(p.x, p.y - 30, "no targets", col, 14);
        R.skCd = 0.5;
        return true;
      }
      p.inv = Math.max(p.inv, 0.14 * list.length + 0.7);
      list.forEach((e, i) =>
        later(0.14 * (i + 1), () => {
          const P = R.p;
          if (!e.alive) return;
          const a = Math.atan2(e.y - P.y, e.x - P.x),
            tx = e.x - Math.cos(a) * (e.r + P.r + 4),
            ty = e.y - Math.sin(a) * (e.r + P.r + 4);
          ring(P.x, P.y, 50, col, 0.2);
          if (!hitsWall(tx, ty, P.r)) {
            P.x = tx;
            P.y = ty;
            P.vx = P.vy = 0;
          }
          directHit(
            e,
            W.dmg * R.st.dmg * 0.7 * (1 + 0.03 * Math.floor(P.cmb)),
            0,
            1,
          );
          mercHit(W);
          burst(e.x, e.y, col, 10, 360);
          R.shake = Math.max(R.shake, 6);
        }),
      );
      later(0.14 * (list.length + 1) + 0.05, () => {
        const P = R.p;
        ring(P.x, P.y, 170, col, 0.5);
        burst(P.x, P.y, col, 24, 480);
        R.shake = Math.max(R.shake, 12);
        for (const e of R.en)
          if (e.alive && Math.hypot(e.x - P.x, e.y - P.y) < 150 + e.r)
            directHit(e, W.dmg * R.st.dmg * 1.5, 0, 1);
      });
      return true;
    }
    return false;
  }
  {
    const _fire = playerFire,
      _sr = startReload,
      _sw = swordSwing,
      _hp = hurtP,
      _ub = updateBullets,
      _pu = playerUpdate,
      _kill = killEnemy,
      _en = enemyUpdate,
      _cr = clearRoom,
      _ll = loadLayer,
      _start = rgStart;
    playerFire = function () {
      const p = R.p,
        n0 = R.bul.length,
        m0 = p.mag;
      _fire();
      if (R.bul.length > n0) {
        const W = GUNS[p.wid],
          primed = p.cls === "commando" && p.prime > 0;
        for (let i = n0; i < R.bul.length; i++) {
          const b = R.bul[i];
          if (b.own !== "p") continue;
          b.mg = W.mg === undefined ? 1 : W.mg;
          if (primed) {
            b.dmg *= 1.25;
            b.primed = 1;
          }
          if (p.cls === "commando") R.cmTrack.push(b);
        }
        if (primed) p.prime--;
        if (p.cls === "commando" && R.pin > 0 && p.mag < m0) {
          p.mag = m0;
          p.reload = 0;
        }
      }
    };
    startReload = function () {
      const p = R.p,
        had = p.reload > 0;
      _sr();
      if (!had && p.reload > 0 && p.cls === "commando") {
        p.rlAct = true;
        p.rlFrame = R.t;
      }
    };
    swordSwing = function () {
      const p = R.p;
      if (R.cyc > 0 || p.brk) return;
      _sw();
      if (p.cls === "mercenary" && p.lastSw === R.t)
        p.shootCd = p.fin ? 0.8 : 0.3;
    };
    hurtP = function (d, a) {
      if (R.lureOn) return false;
      const p = R.p,
        hp0 = p.hp,
        r = _hp(d, a);
      if (r && p.hp < hp0) classHurt();
      return r;
    };
    updateBullets = function (dt) {
      _ub(dt);
      const T = R.cmTrack;
      if (T && T.length) {
        for (let i = T.length - 1; i >= 0; i--) {
          const b = T[i];
          if (b.life <= 0) {
            if (!b.landed && R.pin <= 0 && R.p.cls === "commando")
              R.p.mom = Math.max(0, R.p.mom - 2 * Math.min(1, b.mg));
            T.splice(i, 1);
          }
        }
        if (T.length > 160) T.splice(0, T.length - 160);
      }
    };
    playerUpdate = function (dt) {
      _pu(dt);
      if (R.p && R.p.cls) classUpdate(dt);
    };
    killEnemy = function (e, rw) {
      const marked = e.alive && e.mark > R.t;
      _kill(e, rw);
      const p = R.p;
      if (marked && rw && !e.alive && p.cls === "bandit") {
        p.mag = Math.min(p.magMax, p.mag + 1);
        R.skCd = Math.max(0, R.skCd - 1);
        const cap = 8 + 3 * R.layer;
        let b =
          Math.max(
            1,
            Math.round(e.def.ess * (e.elite ? 2 : 1) * 0.4 * R.st.greed),
          ) * (R.lcT > 0 ? 2 : 1);
        b = Math.min(b, cap - p.pouchRoom);
        if (b > 0) {
          p.pouch += b;
          p.pouchRoom += b;
          fxText(e.x, e.y - 20, "+" + b + " ◆", "#ffd166", 14);
        }
        if (R.lcT > 0) bankPouch();
      }
    };
    clearRoom = function (rm) {
      _cr(rm);
      if (R.p && R.p.cls === "bandit") bankPouch();
    };
    loadLayer = function (n) {
      if (R.p && R.p.cls === "bandit") bankPouch();
      _ll(n);
      if (R.p) {
        R.marks = [];
        R.zone = null;
        R.decoy = null;
        R.salvo = null;
        R.gren = [];
        R.cmTrack = [];
      }
    };
    enemyUpdate = function (e, dt) {
      if (e.stun > 0) {
        e.stun -= dt;
        e.flash = Math.max(0, e.flash - dt);
        e.vx = e.vy = 0;
        return;
      }
      if (e.supp > 0) {
        e.supp -= dt;
        e.cd += dt * 0.4;
      }
      const d = R.decoy;
      if (
        d &&
        d.t > 0 &&
        e.awake &&
        !isBossT(e) &&
        Math.hypot(e.x - d.x, e.y - d.y) < 520
      ) {
        const p = R.p,
          sx = p.x,
          sy = p.y,
          sgx = p.gx,
          sgy = p.gy;
        p.x = d.x;
        p.y = d.y;
        p.gx = Math.floor(d.x / TS);
        p.gy = Math.floor(d.y / TS);
        R.lureOn = true;
        try {
          _en(e, dt);
        } finally {
          p.x = sx;
          p.y = sy;
          p.gx = sgx;
          p.gy = sgy;
          R.lureOn = false;
        }
        return;
      }
      return _en(e, dt);
    };
    rgStart = function () {
      _start();
      classInit(R.p);
      refreshStats();
      R.intro = { t: 0, dur: 1.5 };
      {
        const zz = Z(),
          vw = winW / zz,
          vh = winH / zz;
        R.cam.x = Math.max(0, Math.min(MW * TS - vw, R.p.x - vw / 2));
        R.cam.y = Math.max(0, Math.min(MH * TS - vh, R.p.y - vh / 2));
      }
      sfx("dash");
    };
  }
  function classDraw(t) {
    const p = R.p;
    if (!p) return;
    if (R.gren)
      for (const g of R.gren) {
        const k = Math.min(1, g.t / g.fly),
          h = Math.sin(k * Math.PI) * 38,
          landed = g.t > g.fly,
          blink = landed && Math.floor(g.t * 18) % 2;
        if (landed) {
          ctx.strokeStyle = "rgba(255,107,107,0.45)";
          ctx.lineWidth = 2;
          ctx.beginPath();
          ctx.arc(g.x, g.y, 140, 0, 6.283);
          ctx.stroke();
        }
        ctx.fillStyle = "rgba(0,0,0,0.35)";
        ctx.beginPath();
        ctx.ellipse(g.x, g.y + 6, 7, 3, 0, 0, 6.283);
        ctx.fill();
        ctx.fillStyle = blink ? "#ff6b6b" : "#3f6b2a";
        ctx.beginPath();
        ctx.arc(g.x, g.y - h, 7, 0, 6.283);
        ctx.fill();
        ctx.strokeStyle = "#a8f08a";
        ctx.lineWidth = 2;
        ctx.stroke();
      }
    if (R.zone) {
      const z = R.zone;
      ctx.save();
      ctx.globalAlpha = 0.12 + 0.05 * Math.sin(t * 4);
      ctx.fillStyle = "#7bd95b";
      ctx.beginPath();
      ctx.arc(z.x, z.y, z.r, 0, 6.283);
      ctx.fill();
      ctx.globalAlpha = 0.8;
      ctx.strokeStyle = "#a8f08a";
      ctx.lineWidth = 2;
      ctx.setLineDash([10, 8]);
      ctx.lineDashOffset = -t * 20;
      ctx.stroke();
      ctx.restore();
    }
    if (R.decoy) {
      const d = R.decoy;
      ctx.save();
      ctx.translate(d.x, d.y);
      ctx.globalAlpha = 0.55 + 0.25 * Math.sin(t * 12);
      ctx.fillStyle = "#ffd166";
      ctx.beginPath();
      ctx.moveTo(0, -18);
      ctx.lineTo(13, 0);
      ctx.lineTo(0, 18);
      ctx.lineTo(-13, 0);
      ctx.closePath();
      ctx.fill();
      ctx.globalAlpha = 0.4;
      ctx.strokeStyle = "#ffd166";
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.arc(0, 0, 220 * (1 - d.t / 5), 0, 6.283);
      ctx.stroke();
      ctx.restore();
    }
    if (R.marks)
      for (const e of R.marks) {
        if (!e.alive) continue;
        const y = e.y - e.r - 16 + Math.sin(t * 5 + e.x) * 2;
        ctx.save();
        ctx.translate(e.x, y);
        ctx.fillStyle = "#ffd166";
        ctx.strokeStyle = "#3a2a00";
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(0, -8);
        ctx.lineTo(7, 0);
        ctx.lineTo(0, 8);
        ctx.lineTo(-7, 0);
        ctx.closePath();
        ctx.stroke();
        ctx.fill();
        ctx.restore();
        ctx.strokeStyle = "rgba(255,209,102,0.55)";
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.arc(e.x, e.y, e.r + 5 + Math.sin(t * 6) * 1.5, 0, 6.283);
        ctx.stroke();
      }
    if (R.dead) return;
    if (p.cls === "commando") {
      const f = Math.min(1, p.mom / momMax());
      if (f > 0) {
        ctx.strokeStyle = R.pin > 0 ? "#ffffff" : "#7bd95b";
        ctx.globalAlpha = 0.85;
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.r + 12, -Math.PI / 2, -Math.PI / 2 + 6.283 * f);
        ctx.stroke();
        ctx.globalAlpha = 1;
      }
      if (p.reload > 0 && p.rlAct) {
        ctx.strokeStyle = "#7bd95b";
        ctx.lineWidth = 6;
        ctx.globalAlpha = 0.9;
        ctx.beginPath();
        ctx.arc(
          p.x,
          p.y,
          p.r + 6,
          -Math.PI / 2 + 6.283 * 0.5,
          -Math.PI / 2 + 6.283 * 0.72,
        );
        ctx.stroke();
        ctx.globalAlpha = 1;
      }
      if (p.prime > 0) {
        ctx.strokeStyle = "#d7ff9b";
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.r + 17, 0, 6.283);
        ctx.stroke();
      }
    } else if (p.cls === "mercenary" && p.cmb >= 1) {
      const rk = p.cmb >= 20 ? 3 : p.cmb >= 10 ? 2 : p.cmb >= 5 ? 1 : 0,
        f = Math.min(1, p.cmb / cmbMax());
      ctx.strokeStyle = ["#b98bd0", "#d36bff", "#ff8cf0", "#ffffff"][rk];
      ctx.globalAlpha = 0.85;
      ctx.lineWidth = 2 + rk;
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r + 11, -Math.PI / 2, -Math.PI / 2 + 6.283 * f);
      ctx.stroke();
      ctx.globalAlpha = 1;
    }
  }
  function classHUD(hx, hy, hw) {
    // class passive: small, flat, no panel, sits just above the health number
    const p = R.p,
      id = p.cls;
    if (
      !CLASSES[id] ||
      (id !== "commando" && id !== "bandit" && id !== "mercenary")
    )
      return;
    const C = CLASSES[id],
      y = hy - 12,
      F = "800 10px system-ui, sans-serif",
      lx = hx + 62;
    if (id === "commando") {
      T("TEMPO", hx, y, F, C.col);
      const n = momMax(),
        w = Math.min(9, (hw - 140) / n);
      for (let i = 0; i < n; i++) {
        ctx.fillStyle =
          i < Math.floor(p.mom)
            ? R.pin > 0
              ? "#fff"
              : C.col
            : "rgba(255,255,255,0.12)";
        ctx.fillRect(lx + i * (w + 2), y + 2, w, 6);
      }
      if (p.prime > 0)
        T("PRIMED " + p.prime, hx + hw, y, F, "#d7ff9b", "right");
      else if (R.pin > 0) T("PINNING", hx + hw, y, F, "#fff", "right");
    } else if (id === "bandit") {
      T("MARKS", hx, y, F, C.col);
      const n = markMax(),
        act = R.marks ? R.marks.length : 0;
      for (let i = 0; i < n; i++) {
        ctx.fillStyle = i < act ? C.col : "rgba(255,255,255,0.12)";
        ctx.fillRect(lx + i * 10, y + 2, 7, 6);
      }
      T("POUCH " + p.pouch, hx + hw, y, F, p.pouch ? "#ffd166" : MUTc, "right");
    } else {
      const rk = p.cmb >= 20 ? 3 : p.cmb >= 10 ? 2 : p.cmb >= 5 ? 1 : 0;
      T("CHAIN ×" + Math.floor(p.cmb), hx, y, F, C.col);
      ctx.fillStyle = "rgba(255,255,255,0.12)";
      ctx.fillRect(hx + 84, y + 2, hw - 120, 6);
      ctx.fillStyle = C.col;
      ctx.fillRect(
        hx + 84,
        y + 2,
        (hw - 120) * Math.min(1, p.cmb / cmbMax()),
        6,
      );
      T(["", "I", "II", "III"][rk], hx + hw, y, F, "#fff", "right");
    }
  }
  const sortedItems = () => {
    if (R._itemsDirty || !R._items) {
      const out = R._items || (R._items = []);
      out.length = 0;
      for (let i = 0; i < R.order.length; i++) {
        const k = R.order[i];
        if (R.rel[k]) out.push(k);
      }
      R._itemsDirty = false;
    }
    return R._items;
  };
  // item icons are drawn once and reused: emoji text is slow to redraw every frame
  const _tiles = new Map();
  function itemTile(id, x, y, s, hot, bare) {
    const n = bare ? 1 : R.rel[id] || 0,
      sc = Math.ceil(dpr * baseZoom * 1.25 * 4) / 4,
      key = id + "|" + n + "|" + s + "|" + !!hot + "|" + sc;
    let c = _tiles.get(key);
    if (!c) {
      if (_tiles.size >= 400) _tiles.delete(_tiles.keys().next().value);
      c = document.createElement("canvas");
      c.width = c.height = Math.ceil((s + 4) * sc);
      const g = c.getContext("2d");
      g.scale(sc, sc);
      paintTile(g, id, n, 2, 2, s, hot);
      _tiles.set(key, c);
    }
    ctx.drawImage(c, x - 2, y - 2, c.width / sc, c.height / sc);
  }
  function paintTile(ctx, id, n, x, y, s, hot) {
    const I = RELICS[id];
    if (hot) {
      ctx.globalAlpha = 0.18;
      ctx.fillStyle = "#fff";
      ctx.beginPath();
      ctx.arc(x + s / 2, y + s / 2, s * 0.55, 0, 6.283);
      ctx.fill();
      ctx.globalAlpha = 1;
    }
    ctx.font = Math.round(s * 0.54) + "px system-ui, sans-serif";
    ctx.textAlign = "center";
    ctx.textBaseline = "middle";
    ctx.fillStyle = "#fff";
    ctx.fillText(I.ic, x + s / 2, y + s * 0.44);
    if (n > 1) {
      const fs = Math.max(
        11,
        Math.min(
          Math.max(15, Math.round(s * 0.34)),
          Math.floor((s - 1) / (0.66 * (String(n).length + 1))),
        ),
      );
      ctx.font = "900 " + fs + "px system-ui, sans-serif";
      ctx.textAlign = "right";
      ctx.textBaseline = "alphabetic";
      ctx.lineWidth = 4;
      ctx.lineJoin = "round";
      ctx.strokeStyle = "#000";
      ctx.strokeText(String(n), x + s - 2, y + s - 3);
      ctx.fillStyle = "#fff";
      ctx.fillText(String(n), x + s - 2, y + s - 3);
      ctx.lineJoin = "miter";
    }
  }
  function itemBar(VW, VH) {
    const ids = sortedItems();
    R._itemH = 0;
    if (!ids.length) return 0;
    const left = 310,
      right = VW - 270,
      avail = Math.max(120, right - left),
      g = 8;
    let s = 24,
      per = Math.max(1, Math.floor((avail + g) / (s + g))),
      rows = Math.ceil(ids.length / per);
    while (s > 18 && rows > 3) {
      s -= 2;
      per = Math.max(1, Math.floor((avail + g) / (s + g)));
      rows = Math.ceil(ids.length / per);
    }
    const totalH = rows * (s + g) - g,
      y0 = VH - 26 - totalH;
    ctx.fillStyle = "rgba(255,255,255,0.35)";
    ctx.fillRect(left, y0 - 10, avail, 1);
    for (let i = 0; i < ids.length; i++)
      itemTile(
        ids[i],
        left + (i % per) * (s + g),
        y0 + Math.floor(i / per) * (s + g),
        s,
      );
    R._itemH = totalH + 16;
    return R._itemH;
  }
  const _wrapCache = new Map();
  function wrapText(str, maxW, font) {
    const key = font + "|" + Math.round(maxW) + "|" + str;
    let out = _wrapCache.get(key);
    if (out) return out;
    if (_wrapCache.size >= 200)
      _wrapCache.delete(_wrapCache.keys().next().value);
    ctx.font = font;
    out = [];
    let ln = "";
    for (const w of str.split(" ")) {
      const test = ln ? ln + " " + w : w;
      if (ln && ctx.measureText(test).width > maxW) {
        out.push(ln);
        ln = w;
      } else ln = test;
    }
    if (ln) out.push(ln);
    _wrapCache.set(key, out);
    return out;
  }
  function rgItemsHUD(t) {
    const W = winW,
      H = winH,
      hz = baseZoom * RG_HUD_SCALE,
      VW = W / hz,
      VH = H / hz;
    ctx.setTransform(dpr * hz, 0, 0, dpr * hz, 0, 0);
    // pickup card, bottom centre
    const notes = R.notes || [];
    for (let i = notes.length - 1; i >= 0; i--)
      if (t - notes[i].at > 5) notes.splice(i, 1);
    if (!R.tab && !R.dead) {
      let bottom = VH - 16 - (R._itemH || 0);
      for (let i = notes.length - 1; i >= 0; i--) {
        const nt = notes[i],
          age = t - nt.at,
          I = RELICS[nt.id],
          w = Math.max(340, Math.min(500, VW - 560)),
          F = "600 18px system-ui, sans-serif",
          lines = wrapText(I.desc, w - 100, F),
          h = 74 + lines.length * 22;
        const inK = 1 - Math.pow(1 - Math.min(1, age / 0.25), 3),
          x = VW / 2 - w / 2,
          y = bottom - h + (1 - inK) * 60;
        ctx.globalAlpha = Math.max(0, Math.min(1, inK, (5 - age) / 0.5));
        pnl(x, y, w, h, 0.95);
        ctx.strokeStyle = I.col;
        ctx.lineWidth = 2;
        ctx.strokeRect(x + 1, y + 1, w - 2, h - 2);
        itemTile(nt.id, x + 14, y + 16, 62, false, true);
        T(
          I.name + (nt.n > 1 ? "  x" + nt.n : ""),
          x + 90,
          y + 12,
          "800 24px system-ui, sans-serif",
          I.col,
        );
        lines.forEach((ln, j) => T(ln, x + 90, y + 44 + j * 22, F, "#eef1f8"));
        T(
          I.fmt(nt.n),
          x + 90,
          y + 48 + lines.length * 22,
          "700 15px system-ui, sans-serif",
          "#aab2c8",
        );
        ctx.globalAlpha = 1;
        bottom -= h + 8;
      }
    }
    const dtI = Math.min(
      0.1,
      Math.max(0, t - (R._itT === undefined ? t : R._itT)),
    );
    R._itT = t;
    if (!R.tab || R.dead) {
      R._tabA = 0;
      return;
    }
    R._tabA = Math.min(1, (R._tabA || 0) + dtI * 7);
    const A = 1 - Math.pow(1 - R._tabA, 3);
    const st = R.st,
      p = R.p,
      HC = CLASSES[p.cls] || CLASSES.commando;
    const rr = (x, y, w, h, r) => {
      ctx.beginPath();
      ctx.rect(x, y, w, h);
    };
    ctx.save();
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.globalAlpha = A;
    ctx.filter = "blur(10px)";
    ctx.drawImage(ctx.canvas, 0, 0);
    ctx.filter = "none";
    ctx.restore();
    ctx.fillStyle = "rgba(4,5,9," + 0.3 * A + ")";
    ctx.fillRect(0, 0, VW, VH);
    ctx.save();
    ctx.translate(0, (1 - A) * 16);
    ctx.globalAlpha = A;
    const ids = sortedItems()
      .slice()
      .sort((a, b) => RAR[RELICS[a].rar].o - RAR[RELICS[b].rar].o);
    const pw = Math.min(VW - 24, 800),
      ph = Math.min(VH - 24, 500),
      px = VW / 2 - pw / 2,
      py = VH / 2 - ph / 2,
      sw = 230,
      dh = 0;
    pnl(px, py, pw, ph, 0.4);
    // header
    T("INVENTORY", px + 22, py + 18, "800 20px system-ui, sans-serif", FGc);
    {
      let hx2 = px + 160;
      ctx.font = "800 15px system-ui, sans-serif";
      for (const r of ["legendary", "uncommon", "common"]) {
        const n = ids
          .filter((k) => RELICS[k].rar === r)
          .reduce((a, k) => a + R.rel[k], 0);
        if (!n) continue;
        ctx.fillStyle = RAR[r].col;
        ctx.beginPath();
        ctx.arc(hx2, py + 32, 5, 0, 6.283);
        ctx.fill();
        T(String(n), hx2 + 11, py + 24, "800 15px system-ui, sans-serif", FGc);
        hx2 += 24 + ctx.measureText(String(n)).width;
      }
      T(
        ids.reduce((a, k) => a + R.rel[k], 0) + " items",
        hx2 + 6,
        py + 25,
        "600 14px system-ui, sans-serif",
        MUTc,
      );
    }
    const tm = Math.floor(R.t || 0),
      tmS = ((tm / 60) | 0) + ":" + String(tm % 60).padStart(2, "0");
    T(
      HC.name +
        "  ·  Floor " +
        R.layer +
        "  ·  " +
        R.theme.name +
        "  ·  " +
        tmS,
      px + pw - 22,
      py + 25,
      "700 15px system-ui, sans-serif",
      MUTc,
      "right",
    );
    ctx.fillStyle = "rgba(255,255,255,0.1)";
    ctx.fillRect(px + 22, py + 58, pw - 44, 1);
    // grouped grid
    const groups = ["legendary", "uncommon", "common"]
      .map((r) => ({ r, ids: ids.filter((k) => RELICS[k].rar === r) }))
      .filter((g) => g.ids.length);
    const gx = px + 22,
      gy = py + 70,
      gw = pw - sw - 52,
      gh = ph - 70 - dh - 34;
    const need = (s) => {
      const c = Math.max(1, Math.floor((gw + 8) / (s + 8)));
      return groups.reduce(
        (a, g) => a + 24 + Math.ceil(g.ids.length / c) * (s + 8),
        0,
      );
    };
    let s = 48;
    while (s > 26 && need(s) > gh) s -= 2;
    const cols = Math.max(1, Math.floor((gw + 8) / (s + 8))),
      mx = mouse.cx / hz,
      my = mouse.cy / hz,
      newest = R.order.length > 1 ? R.order[R.order.length - 1] : null;
    let hov = null,
      cyy = gy;
    for (const g of groups) {
      const RC = RAR[g.r];
      T(RC.n.toUpperCase(), gx, cyy, "800 12px system-ui, sans-serif", RC.col);
      ctx.fillStyle = RC.col;
      ctx.globalAlpha = 0.25 * A;
      ctx.fillRect(gx + 78, cyy + 7, gw - 78, 1);
      ctx.globalAlpha = A;
      cyy += 24;
      g.ids.forEach((k, i) => {
        const x = gx + (i % cols) * (s + 8),
          y = cyy + Math.floor(i / cols) * (s + 8),
          over = mx >= x - 4 && mx < x + s + 4 && my >= y - 4 && my < y + s + 4;
        if (over) hov = k;
        rr(x - 2, y - 2, s + 4, s + 4, 8);
        ctx.fillStyle = over
          ? "rgba(255,255,255,0.1)"
          : "rgba(255,255,255,0.04)";
        ctx.fill();
        ctx.lineWidth = over ? 2.5 : 1.5;
        ctx.strokeStyle = over ? "#ffffff" : RC.col;
        ctx.globalAlpha = (over ? 1 : 0.55) * A;
        ctx.stroke();
        ctx.globalAlpha = A;
        itemTile(k, x, y, s, over);
        if (k === newest)
          T("NEW", x + 4, y + 2, "800 10px system-ui, sans-serif", "#ffd166");
      });
      cyy += Math.ceil(g.ids.length / cols) * (s + 8);
    }
    if (!ids.length)
      T(
        "No items yet. Open a chest with [E].",
        gx + gw / 2,
        gy + 40,
        "600 20px system-ui, sans-serif",
        MUTc,
        "center",
      );
    T(
      "Release TAB to close",
      gx,
      py + ph - 24,
      "600 12px system-ui, sans-serif",
      MUTc,
    );
    // right column: stats, loadout, run
    const sx = px + pw - sw - 4;
    ctx.fillStyle = "rgba(255,255,255,0.12)";
    ctx.fillRect(sx - 10, py + 70, 1, ph - 92);
    const W0 = isMelee(p) ? SWORDS[p.wid] : GUNS[p.wid],
      SK = SKILLS[meta.skill];
    const secs = [
      [
        "OFFENSE",
        "#ff6b6b",
        [
          ["Damage", "x" + st.dmg.toFixed(2), st.dmg / 5],
          ["Attack speed", "x" + st.rate.toFixed(2), st.rate / 4],
          ["Crit chance", Math.round(st.crit * 100) + "%", st.crit],
          isMelee(p)
            ? ["Slide charges", String(st.charges), st.charges / 6]
            : ["Magazine", String(p.magMax), p.magMax / 60],
        ],
      ],
      [
        "DEFENSE",
        "#6bff95",
        [
          ["Max health", String(p.maxhp), p.maxhp / 300],
          ["Block chance", Math.round(st.armor * 100) + "%", st.armor / 0.75],
          ["Regen", (0.04 * HPH * st.regen).toFixed(1) + "/s", st.regen / 6],
        ],
      ],
      [
        "MOBILITY & LUCK",
        "#4cc9f0",
        [
          ["Move speed", "x" + st.step.toFixed(2), st.step / 3],
          ["Lucky rolls", "+" + st.clover, st.clover / 5],
        ],
      ],
    ];
    const tot =
        secs.reduce((a, s2) => a + 22 + s2[2].length * 30, 0) +
        22 +
        2 * 22 +
        22 +
        3 * 20,
      k = Math.max(0.74, Math.min(1, (ph - 100) / tot));
    let yy = py + 72;
    for (const [nm, col, rows] of secs) {
      yy += 6 * k;
      T(nm, sx + 6, yy, "800 11px system-ui, sans-serif", col);
      yy += 20 * k + 2;
      for (const [lb, vl, fr] of rows) {
        T(lb, sx + 6, yy, "600 15px system-ui, sans-serif", "#aab2c8");
        T(vl, sx + sw - 14, yy, "800 15px system-ui, sans-serif", FGc, "right");
        ctx.fillStyle = "rgba(255,255,255,0.08)";
        ctx.fillRect(sx + 6, yy + 21, sw - 20, 3);
        ctx.fillStyle = col;
        ctx.fillRect(
          sx + 6,
          yy + 21,
          (sw - 20) * Math.max(0, Math.min(1, fr)),
          3,
        );
        yy += 30 * k;
      }
    }
    T("LOADOUT", sx + 6, yy + 2, "800 11px system-ui, sans-serif", "#ffd166");
    yy += 22 * k + 2;
    T(
      W0 ? W0.name : "-",
      sx + 6,
      yy,
      "700 15px system-ui, sans-serif",
      W0 ? W0.col : FGc,
    );
    T(
      "Weapon",
      sx + sw - 14,
      yy,
      "600 13px system-ui, sans-serif",
      MUTc,
      "right",
    );
    yy += 22 * k;
    T(
      SK ? SK.n : "No skill",
      sx + 6,
      yy,
      "700 15px system-ui, sans-serif",
      SK ? SK.col : MUTc,
    );
    T(
      SK ? (R.skCd > 0 ? Math.ceil(R.skCd) + "s" : "Ready") : "",
      sx + sw - 14,
      yy,
      "700 13px system-ui, sans-serif",
      R.skCd > 0 ? MUTc : "#6bff95",
      "right",
    );
    yy += 26 * k;
    T("THIS RUN", sx + 6, yy, "800 11px system-ui, sans-serif", "#c77dff");
    yy += 22 * k;
    for (const [lb, vl] of [
      ["Kills", String(R.kills)],
      ["Coins", fmt(R.coins)],
      ["Best streak", "x" + (R.bestStreak || 0)],
    ]) {
      T(lb, sx + 6, yy, "600 14px system-ui, sans-serif", "#aab2c8");
      T(vl, sx + sw - 14, yy, "800 14px system-ui, sans-serif", FGc, "right");
      yy += 20 * k;
    }
    if (hov && RELICS[hov] && R.rel[hov]) {
      // info follows the cursor
      const I = RELICS[hov],
        RC = RAR[I.rar],
        F = "600 14px system-ui, sans-serif",
        tw = 270,
        lines = wrapText(I.desc, tw - 24, F),
        th2 = 64 + lines.length * 18;
      let tx = mx + 18,
        ty2 = my + 18;
      if (tx + tw > VW - 8) tx = mx - tw - 12;
      if (ty2 + th2 > VH - 8) ty2 = VH - 8 - th2;
      tx = Math.max(8, tx);
      ty2 = Math.max(8, ty2);
      pnl(tx, ty2, tw, th2, 0.92);
      T(I.name, tx + 12, ty2 + 10, "800 18px system-ui, sans-serif", I.col);
      T(
        RC.n.toUpperCase(),
        tx + tw - 12,
        ty2 + 14,
        "800 10px system-ui, sans-serif",
        RC.col,
        "right",
      );
      lines.forEach((ln, j) => T(ln, tx + 12, ty2 + 36 + j * 18, F, "#eef1f8"));
      T(
        "x" + R.rel[hov] + "  ·  " + I.fmt(R.rel[hov]),
        tx + 12,
        ty2 + 40 + lines.length * 18,
        "800 13px system-ui, sans-serif",
        I.col,
      );
    }
    ctx.restore();
  }
  const _skIcCache = new Map();
  function skIcTile(ic, col, sc) {
    const key = ic + "|" + col + "|" + sc;
    let c = _skIcCache.get(key);
    if (c) return c;
    if (_skIcCache.size > 40) _skIcCache.clear();
    c = document.createElement("canvas");
    c.width = c.height = Math.ceil(40 * sc);
    const g = c.getContext("2d");
    g.scale(sc, sc);
    g.font = "800 26px system-ui, sans-serif";
    g.textAlign = "left";
    g.textBaseline = "top";
    g.fillStyle = "rgba(0,0,0,0.55)";
    g.fillText(ic, 3, 3);
    g.fillStyle = col;
    g.fillText(ic, 2, 2);
    _skIcCache.set(key, c);
    return c;
  }
  const _GUN_IC = {
    pistol: "🔫",
    smg: "🔫",
    shotgun: "💥",
    sniper: "🎯",
    ar: "🔫",
    laser: "⚡",
    grenade: "💣",
  };
  const HUD_IMG = {
    sword: new Image(),
    run: new Image(),
    chest: new Image(),
  };
  HUD_IMG.sword.src =
    "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAF8AAABgCAYAAAB7YK6NAAANuUlEQVR42u1da2wU1xW+M2uDsUsBRYXSSuWRF6EQVYqS0DREoUoJqfmRVEnbf6hqBC1KiFQkEqk0mz4UgpKIkActwTRgoJYMOHUwVMFIhkQI2/UavHgxtmN72V3b692d3Zmdfc3z9gf3bC/j9e6svWnlnbnSSn7Mvr5z7ne+e865dxhkjxkPjDGDEIIHZhhGN17T2tp6X01NzYbFixdvqqysXDQyMvIHxoZu2mCz5FedYRhM/7+2tnbRjh071i5fvnzlkiVL1sydO/dhhNAPqqqqvgnXpFKpLytsKIsbTqeTJZ6twd/27du3cOPGjSsWLFjw2Ny5czdUVVU9VFNTs5xhJvk21nVdZ1mWcTgclTb4xXk8yzCMvnXr1upt27Ztqqmp2bR48eI1VVVVSysrK79bUVFRSV2LiIEwoSMWIcSwLMsghFhVVYdsRM0D70AIoU8++WRVPB5vx7mHqmmaqmmapus6Nj7I0DDG+NatW3+0US0C+EOHDt0TiURuYYyxpmkqxljBGKsEUJ0C2Ag4PXRFUfTBwcGnbWRNAn/8+PG1PM/3Y4yxoiiqpmmTUS0AvqZpOsYYS5I0evTo0btsdPOMxsZGB0IIHTt2bCnP873g8Xm8Ou8gswUnEonzNromgD916tTKWCw2iDHGqqqqeAYDwI9Go04b4QLAnzhxYmUqlWoH4Kfj7Ub8McZ4cHDwWRvlPMA3NTXdJQjC1VJ4vIHvpebm5gdtpKcIrvX19SsEQXDnC67FDlVVdUI5kfXr1y+10c4BfENDw93JZPIyeLymabgEdJPle7/f34EQqmBZ1gadBv7cuXPf4nl+gIClGGXjdI2g63qWuoaGhvbT72kDjxA6cODAGp7ne0oYXO8AHzi/t7f3eYQQamtrq7CBJ6qG53kPDXyx4Be4HoJtvL29fQXkiWyOb2i4OxqNjhipphiw4ec8RlMxxpqiKJ3kvRnLA19fX78mkUhcnw7VFDkzZIwxjkQir1ua7yng74nH419Nl2rMXEu4XsUY41gs9o+6urr5VNXLmsA3NTXdJwjCCC0BSz2IwlEwxjgQCPwTIVRhWcoBdXH69Ok1oijeoHX81zE08sKCIHyIEJqDMWYsGWQNK9fBmagak3SkYIxxKBQ6gRCawzAMcjqd1gX+/PnzDwiCMFSqXE0u0A3AHweasSTVAPBHjhy5O51Ou0qZq5mC4zWMMeY47sjmzZurMcaMpT2+paXl24IgfEV7fK6K01QPk/yeXSNEIpEGhBDLMAyytMdfuXLlwVQq1WtUNbkWSKVImgUCgUMIIRZjzFra45ubm1ckEon+XNnJEoOvYoxxOBz+BCE0z/JU09DQcB/P88P5dPxMaMaoajiOa0S3e3KsTTWtra1rU6mU5+tSNcaV68TExMcIoQrLU83nn3++IpVKfQVJslIVQozlQFhAcRxXhxCaY3mPP3Xq1L2CIAzPJGUwlaGov+swmyYmJg4jhJDlgW9vb1+dTCZ7Zrpyzfcc8j9o/diLEHJgjFlLA9/c3Lwik8kMG4GfLvhTPF8H4Hme/7sdXBFCdXV198fj8YFSBNd8vZUAvCAIH5D3t7bHd3V1rUomk9dKUXOdaraQuqtG8vF7QNVYGviWlpaVyWTSR+dqzBY3iqAkHQJ3OBx+HyGELJ8yOHv27NqZUk0ubjcahWpqfQ/e3/JUI4riyNdcCNEpVfOOTTW3dfyqZDI5RHO8GfCn6jIoJCcjkcghm2oQQp9++unaeDw+NNOaayHw4bXj8fjbs5pqyAd3TLduCcC7XK5liURi6H9FNcFg8COSFmZmK/CM4Xd2OsCfP3/+XkmS+mivNHptKfooKVVzGD7/bAQ++6Hb2tp+6fF4dh08ePBhGlCzwB8+fHhlMpnsLqTjZwi+TnUZvDVrUwbEWyoQQmh0dPQ1+HaiKMY9Hs96ck3e5lBo7/B6vUsTiUSvmTbtYsA3XJulmrGxsVnv8Q6EEOrr69tLvquiaZpMGkRjHR0dm/PNANgRcvny5VX5qGam9dYcC6h3Z3PKINsMNDw8vItalut0RV+SJO6LL77YlMsA8KWPHTt2fyKRcBOPV4qpQBUBfjZlIAjCn2d7cHUQqnmZata6Y0MwGEAUxfTVq1c30BSEMWYYhkGXLl1ayvP8KAA/FaDTAd9ANQpRNQdmM9VkVYzH4/mTpmmw3Nfztc9JkhRzu90/BY6HL9/W1raQ5/lL9F7XUstJcAKSJJvdOp4A/3PYeQGbvvJsCtMwxliW5Uhvb++PjQA4nc6FgiD8C8qAJTRANrhyHPcmoZrZmzIA8AOBwFFynoApsGAGpNPpdHd391NAQVB8/uyzz6p5nm+GoF2C9o4s1Xi93o9mNdUY1cmNGzc2Q5AFzy/EwWAARVEi165dgyBcATS2devW6lgsdna6hXA6jUDt+n63rLKTAFYwGNwNoEKwLQQWRUFhl8v1BAUMyzAM2r59+zdEUTxT7HYdCnydytW8TxZQ5dW0CgYYHR19xWiAQuoDDJBIJJK5ZsDOnTtrotHoOaAgs5KSSF0FY4x9Pt/BsqCaQivbUCj0Cuy2hq2PJuqlKlFBfG9v7yZ6BoAB4vH4OToIF9r5B7QWi8XeJPn48i6EQAAeHx9/jTQW5ZSdRvAIL2sYY5zJZFJXrlz5CT0DGIZBBw8erOY47rQJFaRTLXz7ELJOX012BoyNje2kvFA32RsDKkjs7OwEFeQgB8qhdevWzeN5vimXAYwcHwqF3rFi6S+b4xkYGHAqiqKrqqrdTkqa4muVzIDx7u7ux4xB2Ol0ZmUonXCjK1DhcHg/QqjSqjXXbK5nZGTkd5RXF5wBdBDOZDJ8f3//o8Z1wLJly6o4jjtJJe+yVGP5Fj5jEI5Goy/TB7sVs5Mvk8kE3W73JApavXr1HJ7nT5HLJeLx75GVqwNbeYe3cQZ4vd5dcORhPhWUi4IkSQp5PJ5HIRcEBnjhhRfmcBzXRI5ROYQQmsuyrDV3/RUKwqOjozvorGcx223S6XTM7Xb/0EhBr7766gK/37/NmJq2R44g7PP5XiLZzzuScPmqVBADFEUJGhZijAF0G3gD6PSDJSpoF+RciqUgWZZ5r9f7I9oA9qFBOQIufYgzNB4BBUUikZeMFFSoKELlguJXr16tpQsy9qCAh/PDAoHAe16v9wDIP6fTyYKnDg8P7yDrAJ1eB+RbC1AyVOjp6XnGNsBkickihBzj4+MHALRIJAI7ORy0AUZGRnYS7lfpGWCyHpAcGBjYaBvgTuCRz+c7QKWCZbJB+G+QBSUGqCCz47dTpSIKGUCSpJTb7X7W0gaggff7/R/SVSg65+Lz+eBkPYaeAYODgzuJssmpgnLNBjCALMvizZs3N1nSADTw4+Pjb4M+p3sqqeI6DgaDe0B+0gaIRqPbyXOyrR2FGlvhOkmSknQ62nLAj42NvUUDP8UWGzh56WPDa0D7yYuKomhQEzABPh2ERZfL9TOgNit5/LuARYEyYraLIBQKfbB///5vUusAqAf8WlVVyVgTLtDoCjNA7OnpeaKsDUADHwgE3gIPNFNAB/pJJpPayZMnv08DRdUDtkAPUKGSJDWzILPZUrbg0146MTHxF2oFqhc6a5LqWoh6vd7HcuVjqIXYFnL9pH4g42vTh8mFw+G6sgSfBt7n8zkpT9bztW9QORpdkiShp6fn+XwAUSroJfL6OWcV/CzLMvB+4OLFiw+QFTVblsAHg8HXgWqmytEbdvZBl4Lc0dFhShZSRv6VqqpgwEkUBAE6k8mEOjs7Hy47r6c5nuO4N4zBNV+HAgCvqmr0+vXrTxcjByljv6iqqgxB2Nh6kk6nx7q6utaVk9RknE4n29jY6KC8cA8l73STB77pmUxG7Ozs/MU0FkJ0Tfg3sixrZCGW7f1PpVLcpUuXHikL4KdK0waDwT2Uji9cCf+v/tZmmASjs6FbaJpLpVLhrq6u9QiVwZHoBq6c53Q619TX1z86PDz8V1rVmO1EUxQl4vF4ni2FV1Kdcc/Jsnw8nU4fcblcD5WLx8MOwO+EQqHfcxx3TRCEdCKRmLTiNOPx6XQ6BSvOUnllrkA664MrfIG+vr6tmUxmIheg+fa/GnW8LMsRSsdXlNpJSG89WzbA37hxYwucI0FWixBUCwZWkjgDqgm7XC5rJblmEmBbW1sfT6fTCpFyprd4g8dTJb7UrVu3nrJ0fr3YkUgkTsPZNcXuaaVuvhUZHBzcYANfxOjr61urqmrSDMVM0QePFUWJUAUNm2rMDr/f/wYdLE2cOUanh3VZltX+/v5ahBDq6uqqtBE1P9iFCxcuQ7dvFZ0vLsBtpbND13WEEGIURRF3797twhizZ86c0WxIiwCfZVkN5ej2YhgGQe8N/bNxOBwO9OSTT1aSm7Lbo5jh8/nepLaNm95KDyneeDzur62tXQTKyUa0iHHz5s3HyXZLvUh5CTdabEbUUS/2KDJxlclkLpJFlVqExFQ1TVO7u7ufsVXODEZHR8dzZnL01IpWJvXSE2WRX/k/pxccoVBoD5WHn1STpXI8CqlK/buxsfF7lr1TQqnSC8DX4+Pj78iyrOc4m+YOK4ii+KXb7V5ie32JeB9A7O/vXy+KYoskSRkacFmWdVEU+/1+/yvr1q2bZwNfAtCNFAR6/cKFC4/Mnz//oerq6kXpdFoWBOHm3r17v7xw4YIAM4ZhGGxDOP3xH0NxyaP4KatrAAAAAElFTkSuQmCC";
  HUD_IMG.run.src =
    "data:image/png;base64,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";
  HUD_IMG.chest.src =
    "data:image/png;base64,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";
  window.HUD_ART = {
    kills: ICO.kills,
    sword: HUD_IMG.sword,
    run: HUD_IMG.run,
  };
  const GUN_PNG = {
    shotgun:
      "data:image/png;base64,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",
    smg: "data:image/png;base64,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",
    sawn: "data:image/png;base64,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",
    pistol:
      "data:image/png;base64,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",
    ar: "data:image/png;base64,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",
    sniper:
      "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAASwAAABRCAYAAABotpveAAApsklEQVR42u19e3Rd1Xnn9+197kNXsiVZljA2xk/Z4FchdoDECTg4pNSdhNCJzaysJjxmAmmmnTRtWM3MasbypC0wSTrNky7aYVa7pllUToITSFLqMLIJxtiQQLANsV3JlvWyJEtXj/s8Z+/9zR/aW946vvfq3qsr2cD51jpLj3vuOfvsc/bvfM/fhxDIu0aIiCGimsH3HfOr2RCR5mLsL7300m3Nzc3rpJQCABAAUCmFiMgZY6kzZ8784JZbbhkjIpyrMQUy9+IEU/DuEURUO3furFq3bh329fWV9N0nnnjCQ0QvB4hxC8CgGLAgIlZojNZ+iIi0f//+NZs2bfqn6urqJfm+J4SIA8A+AGAAIO1jaIAreK5AAsAK5MrQqhARobW1NXTrrbd+KRwOfxIRgYiAiJBIWAuYAZFCRKaB5+Jaf/TRR8ej0egRz/M6AOBUKpXq+N73vteBiGkLAAyAGS0McmlhJQAF6uM0hcPhBqUUEREgIprzIaIEAC6EqMsDSmSNpeS527t3L9u5cyfs3bsXAAB27tyZc1/zeaF99FwEIBlIINNpM729veuogiKEoHQ6/fqFCxe+c/r06Y8//vjjS/IABhCRMwGOE2M5f/78Xdlsdh8RPU1E+4hon+u6P3rrrbc+YYBCbyEi4n19feullHF9XqWUIrMRkSQiGh8f/w9ExIkoTETMnGt0dPT9RPRjKeWPhBD7iOgH2Wz2R4ODgw8b7Uufi9tbW1ubM0tabvBQzmT+gil4d/itXnvttfUbNmz4NWPMd88JGENQiop5RJRe4IwxhvbiE0J0CSGO9ff3t2UymXPV1dWdmUymt7m5udeYaGYsRLQXAD7hP1N7e/uzq1ev/mguP1QymXwpFou9T004rpjREvUYKJFI3DBv3rw3bFMVEWUmk/mTSCTydf+5pJS/4ZxvRESRb+4efPDB0H333XdbNputQ0SllELOOSil0DfHU8Zq78c5B5qYME5Ep7Zt2/Za8FQGJmEg08i5c+dgw4YNjDGGU9fXhNlXpJ+a2VqCUkoBADHGmOM4Sx3HWbps2bIdRARKqRQRJUdHR49zzt/IZrN/DwAnNLgJxpgEAKlNSImIXCnlAgAwxmhgYKBZSnknAJDrutJxHHFRSZkAKwsgRCqV+p1z587dFA6HuVKqCwD+BQDA8zwRiUSkUkoSEeecK6UUA4AkAHAAEIODg2ullLfShH2MSilGRFfV1NTcEYvFPsAY45YJmu/FMDkm/35EBIwxcF13pLe398OLFy/+5UwDIAFgBfKOlnA4bPw5aGkmkwuqTPOGWaChlFLAGAPGGHLOYwAQmz9//ocA4EM9PT1vNjQ0HNfaDTmOw6WUgIhcL2huVDYiggULFtzMOf+mHxQQcQrg6v+FmpqaHjX/GxgYOIqIP9XjYgDA9X5cKYWMMWb+DwCwcOHC7QDwnVzXOIHJ04NVoc/1NctwOFy3cOHCzQDwy8C6CQArkCKcyLN0XEBEps0fkFJOOt2JSDqOg6lUyrUWL+VZ1PafQq9zskxQzAewUkoFAMpxHETE1OQD7ji2g94GFdsZ72qzVSmluAZeUkqh4ziolEKjQeUCpekAX2ucyDknsqMcgQSAFUhxADNbDmADCiY6qTUZxjlHW9vLNR7Oud9W5Yg46bPyOfKn2qqMMe1L4oxdzJqIRCKoPzfAAYwxUEoRY4ws8DJmHzPf1/tNO08lfB5oVTMUFkxBILl8MeWaicUsYiklaoACxli+fSeBphhg9e2j/CZdZaN1apotkACwAqmE9kOXEQjJb/oppaYAoz0+YzYWApxcm9+0zGazOY9TCLByHbOSUxE8iYFJGMgVmidkAMkGDNtkK6CFsUImYK7zmOMWeQ3Y1dUVmGiBhhXI2wGUplvUlTALfd+fPCHnXF00rWjalIpix2FrbpZJSPmOsXTp0inrIJ82V6HrDyTQsAK5kjUtDYzkd+woK0sVEcCsazuKyTkHK3JH9niMMzzH+aT9swgwIWN+cs5NXpgNrogVmIgAuALACqSCYFSMyVWir4oYYySlZFwjj0m+1JBD0zn4wxOhRD71ezCdWWnOVe3fL9c1W+Do5DuXUkr6o3v+U19aJUC5wErp6+LBExgAViAzBK9yEkkNOFkr1OQETEYBpZTDADDoOE5PjiAe5NO8MplMr+M4LyqlJOecTeSLEuUam9a4UCmlGGMOY+wVU95j0hoKaVjZbLYbEQ8xxqRJwwCAOgBYHg6HY9P6VVjx7pdsNjsYPHUBYAVShCilwCR35srULsacoQkkUEQEWnua8sV0Oh0HgFOZTOaFkZGRVxDxF57nxdevX5815Sh+rcc6B1kME88BwHPlXqsuXhae50EoFMoXMZUAANFo9CcA8KwNLq+++ir3PO/6VatW7WloaFim92V2uoWpGzTTayeXmlw0XVMIjDFnbGzs2aeeeuqn2vQN8h8CwAqkAFgxXUojbZCwEyoL+a40QKFetFxrQRkiOh8KhTqJ6FwikThy6NChg88888zJJ554wiu16L6Svp5t27aRX2uDqfxZZBJYcwC22rJliwKANwDgbsPccOrUKdy8eTMAAHR0dODKlXHq6KhHAIB4PE5r1qyZPJfZt6OjA2tqahAAYMeOHVkAgIceeih4IAPACqQABxPEYrFBpVQPACzx+38YKz5YLIQYQcRfKKVeeOGFF9qGhoa6T548Gd+zZ4+bg9hv0v4rlAOWyyydSSmR71xTMt1toC7iXKjnT1SQmyzwwAeAFUihxasXyvkzZ858qqGh4UHGGFRVVaFVtwyJRAKSyaRt6sC8efMoFouZlIGxdDr9c6XU0YaGhq5pWERpmkgdTYCGYYpAAyJY6UTXfGCcg1SQ8o2zUjWYAVhVALD0zWCznYEbUGlc/gz3FStWtAFAW4WKqJmPGllZdMSYZ5EzIsJMJgOhUAiUMr4e9AMf0sztQ0ZEkEgkIFeOlZQSOees0PnMMxsAzRUEWLbzMZB3B/voDAkfVb5npgg6YgUAkEqlZC7fEWPMq+CLTQEAJJNJ1wCWT9siRHRLAWibBhlgkgo5oD2ey5fvc889V/2BD3zgv0cikc1KKaEr2JXmKjJRJfPmZD51eUpI24qaoKbnAE0Yd37//v1f3LFjx+Du3buD7PrLKC0tLRX7bgu0ALQAtbS04J49e9SpU6dWLV269OuhUKiKc648z7PMPwYTWQdMAsANjLHFOiEUNdECSinPI+LrMMHSQDooOfmMmYiczXaaQ5MjACBdYJ0FgGbO+fUaWIxPCpVSY4h4RAhBiAiMMRJCkOM4inMeGRgY2H/VVVc9FvidrjDAam9v/4OVK1d+dzZPIqUcOXjw4A3bt2/vDKb8nSetra18165d8vnnn99x++23/6TYFAt/4mopzv9S0zlsx34ObesS8TzvV6FQ6H2I6A4ODi5ub2+/aXx8XDiOM5newRjjFy5cGPrEJz5xOEhTmCOTcPHixUsNURoijgPAeZ38p8xDRUSota+liFij32Jo8yrlyeVRmnltLBwOEwDAqVOn5h8/frwxnU5X5K0ViUQAACCRSEyePBQKUYmOWVT5Sc2n7Gf/nc1mc57PMA1wzvFSDvVLJZvNljxmz/MwFAqR53lo5iHfeAodwz+XnuehGY/neRiJRCAUCpE5tjm+53lYE6phG7dsTK1Zs+Y8AIArpUxnM7IqEiWQChRemr5gyP78JS8aSCjXwve7l/yZ+VpDylcLiDYzqnlOzblyfE+xCUnqoJQbj8fff/PNN+/VJIHMDmYIITKnT59+uLm5+dsB7fEcAFY0GjXkZTQ0NPRwY2PjU6Ojo+GhoSFlFl4oFGLLly/Puq67LxwOf0RKKTWlba7kvylPinZ+MiEEAwC49tprty9atOj/KKUE4kUSyYkfl9CNTEkUJrp0AVSyrKQSbiL9Njc+XDIJhMU6xqe7FtsUMoum3GMZkr08rbUu+dtKjCQAUA7n0VA4/DKcOPExAJDEL7quFRAwxifBwEeGp3JpVDlI+SAfr1WufLE8+xMRyUIRxFzalpQSjh49SgAAZ8+eVc3NzWSnR+jHW0YikSgi3ngFM8zm7cs4Ry4I2rNnT8VA3HFdF8PhMBCRK6U8hohJTdB/ibiuK32skgWzpG12x2g0at7ikUgkUhu8K+CdkpC6+IlMZgLQOOexaHSinm+ihHAKGExnhhX6vFRzcQbm5WQ94rFjx2y/LCCi1F17pkRJpZSZKxComE4toSsFOCuhfTrGZGGMYXV1dcgKWSv/W9YwRfrfhsVoBZlMZpJ729SF+ZG/sG+z8ItiOtpfA6zF0gPn1/QujW5Zx1SmgFYp5Y6Ojr6aSqV6cjhtcQLITVIjgFEIGJvQ0sA/MdquUaAA6eLxiAhNLZ0uOs7nL8I8CztngZ59jdpJjfaxiUhyzsMLFy48sWbzZgIAWLhwUd/w2NjTYc5lYnQUkHOSUk7W+uk66IJkdn6N0b5ntraWI9fMf0+wmMJvozEalwBjTCFiJBaLnXzwwQfpoYcegvr6+qy+ZyG77pGIlBUggCssjUW2tbU52Wx2/caNG69qamri2WyWkskkRCIRqK6uxrGxsaLIBnUKCAkhwHEcEEIYvvxJamsfHz8IIVAIoQ4fPnwOEX8DALR7925WhrZlu57IcRyHLJ8GGTCxb4K5qa7rgv3Q2b4rPxDYa8AfTtY+o8no0FzQoZgxFGs+TsdImWOhKcYYz2QynYj4jZGRkcOLFi16HQAyJXQ4xrcjI2VraytvbW3lN+1d/wbuwd97hyiPaBqydnR0/KK7u/v2hQsXrnBd9z2xWOz9juPcCADhK7HJyOHDh+s3btx4bygUulsIsTmms39jsRhUV08SWcCCBQtgloNtcOedd8bj8fgvurq6vrxp06Y3bD+fyYErBJaa038yLcexWjNVnNfHPqZxur9dGivYIFzI7DVvW8dx2Pj4ePeRI0fuvuOOO14rkzb3bRk+37Vrl3yHljSZ6xqFiYTbNgB4sq2tLXr99df/DmPsrpqamt+NajP4CmiKjIioBgcHv1tTU3OPCaSUYg1VujdAdXV1PQB8LBKJvLetre12RPyNAa0iTcTwzp07F3R0dKQRcdSxq851j7hcmcpIRJdElYoJJ1tOSr+WRcaMKaOlVMmgWuqNyhWZymNqESKClHI0kUj8/h133PEaEYUR0SWiFceOHVvU29uLvb29MD4+PqlGW6qz0W6hubkZP/axj0E6nZ6icodCIejs7IT9+/dDU1MTtLe3QyQSIfN9x3EgmUziunXraHx8HHp6eoAxhuvXr4f+/n4aGBiAZcuWwYYNG6CzsxMGBgYgHo9PHt+MwQqUTKr6QghARBRCwI4dO2Dt2rWg86sgHo/Dvn37yCWXQk4IstkJl0Guei/OOZnvwcVoI+SIXBZ1f3J9185i90d9zf75jq9beuUccywWS334wx8efPLJJwf27NkjPvShD2UA4GkAePrMmTPXNTY2xogIW1paZq2VWnHvWFRnzpz5bH19/U4AENqFwwq9yAu4EGAm5VDmha+fLVFVVXX1+vXrH7v33nvvgYn8OBweHr7V87xrlVIe55y0aYmO40SHhoYaqqqq1jY2Nq5xXXcl53wsk8k8ip7nPeo4zp8ppbxsNrs9Fov9Il/kLZvN/iwcDt+plJKIyKczCbWZxKSUXUeOHPng1q1bO4UQ93DOn3onvYkBANPp9N/EYrEvEJEzsb7Flzjnf+i6bgOR4lKqKRqbXys0bAgmTcNm4tQ+FnBdFxhjoEEEfJG7SeoY88BNlL8oMH6kUCgEQojJ5g95/HC2eUH2CysSiUxxCYAiyrhZICDtRwIkIGCAQIoA8BJfWE7/kfbDFe0eyBcdLfZFZUVRcbpGqNo9ko5EIheEED3Dw8N7lVLPLV269PSVZAoiIqVSqfdHIpGfM8aiJmnbRGbzXWM+X22hF/x0kXm/W0jnrJEQAt566607N23atB8AoKen58eLFy/+aLHXOTAw0OGYh1spBalUKgoA/DOf+Uzk5MmTkzDb1NSEe/fu9fylHbkGbT+glt8IXddF06ZcCJFERGmFXeeEqM4PEBVybiIAuJ2dnT/evXs3Q0SRSCT+nHP+lVw9+Gby1vJrAOVIIc0EyoinVYfeFfXzYQCodRxn1eLFi2/1PG80mUw+E4vF9h0+fPjXzzzzzOjo6Gj6xIkToqenh5YsWVL2M3327FnYtm0bLF++HAAADhw4MPlZVVUV3XzzzXjfffdNfg4A8J3vfMcBgITjOA8wxqqEEEKzqOZ9WZTix80D+kVbM4iIUkpwHAeXWkT6qVTKAwASQkjGGLcL700E1gRs9PPPUEr5KGPsi0IIIqJ/Y4wNEpFp6T0ZJUBEyTlfBxNMjJQnhyeXHwCJqOfgwYMf3L59e+ebb77ZMDAwcK1pv1QoMbMQn1ExCZlQmbB93vM7jkNSSuZ5XraxsfHUli1bPCK6RUr5Auec67IP5p8mM/QiclVnDc/zJVoWio5eSqFJU0LJjOHkNTECUAXe5uUuogIJorPqjzGRMJ2kyiwTdkwpNcA5HweAtGVWY7mOavsaLY3WjtjlysnzlFIbGGO1ftO+EgA1nSumiDlUjDE2PDz8YENDw98BALS3t/9w5cqVd3ueJznnPF8UXylFnHPs6+s742Sz2URVVRXXb+/r9DZFZvpmV0rVGIBZt27dEAAMvQMLizkAwIkTJ65fv359SAhBFx9s5dv3YgOG4swZrFhziFzmaLkgopDADuhPPNQTa0shABbRlKnU6ylVMy5nvnIlsNppHTqhWgIAD4VC8wFgfsWUVs7L/jyPv7hov3AxrdQq8BxSoQh+rvxO81MphU5HR8ffL1u2zGGMbfe15bbTc1B79idzcixq2Ml8Ht9bBTXlCGOM9YIO71eAMeCKlkQiETNBBSvZv2hzNfdiw1lpQDFT8MO8biQsS6MqxYcyW1HmfMf3zRua2IJpeZ9PW50pYJqyo0IOceMLtPn0ZwvUZzD3mKcSphgix8n9nQ0bNpwHgBa9zYUvSb1DqVu4D7ipQI3lnJh9lc5tuxREsPAVIVTcJLwC5wXzuUeKv//5+0b6uwoVAtPZMOXmIhUpX31oTj9unsz2d1Sb9LkUf8ZvMWr626Vv3fQAVjjQMZf9+0qpZJgpeBZKnC4HrGYy59Np1OXO8Uyc9r4A1YzOERD4XSHNSCud+HoldC6eLmFxpovxSn0JzOTcsznumYBVIW2omPtpSshmHHQJYGX2s30r1T7+7bB4S7lmu5HqXAPMbIFjucetxHjKTaouNVBTKJ0h1/30scrSDJK5KQCst0HL90CC+1KuJgQzzMWq9Jz5XCZU6nkDwJqF+gi7POHdtjhtTbGSEcl3OmjO1vxU+rjFWgL+fYxmlZOAbZqoLARtvmZPIpGIqLTZUUob+Vz5K4X8Y4Wcz5Uefyk+q0rlm5WjmcAsk0PmOq4pvyo16bNYf9JMKz2KAZVyI5IFWrFdMs4AsCpbUwh1dXXnhPDAcbjhS2J2771yIliFfAb5jjUdWOUDqkIPf76EvnKTVCutCRSbAFnsIs5lXuU7dqGXQa651zWfCibYV5njOMxOoFRKSV0POIVOOt9z5B9/PtPQ9i+V+hwWc7/8z2Qx9zUXx36+awkAq6J+XMJt27b9orX1nw80NV21DUDABD3vpTfDnwzoI8ebkRZhHko7pcJ/TtOMoZhz+oDHsFmW/Ea93OkbfuAlLblSbnRuFfPlU5n92UzynUy5F+ecGbeM53kuIqaUUuFQKBTjEwIAAEIIhRafeLlzOtPoZbHX5wcb/axhJZqMBIBV4Q7LBw8eTPz61288+N73bv5aLBb77XA4GilVJa5k95hK0g7DRUoc04uPlVLTORfmZ7HAa+rTCo3fasJixop2w5JCpls+bU1KSY7jIADA+Pj4sUgkckBK+dKxY8d+lUgksuFwmG/cuHFBTU3NdiHEe4jolmg0eq2UcnLMlZqTmVIuXY7IcgBYlU+OxY985COnAeCuI0eOvG/FihW31NXVRYUQmCMycsn/LLrjnKcwzktbO8qzv3H+U47PMVfQRUpp3oJo9QA0b0caHR1dUV9ff1MsFltjuM+VUtLfmaaUxNNKOYVLTFAlx3HQ8zwRj8cPcc5fjkajSQNIQghPKXV9LBb7pO4OTRrYhpVS5xhjNxhNCafWshUcmyZ6xFQqNXj69On/+vTTT//Tnj17cjHSdgDAqwAAb7755tXLli37Qjgc/qLjOKg55Vmp6RSzkeeX7/7loZoKAOJKld27d7PLSOQ2q/K1r31t4blz5/4wmUw+J4S4YMwqIYSQUkohhFJKkZSSzE/zezGbkWL3z3WOfOeTUpIQwpyk++zZs79rgDeXxOPx7xEReZ7n6Wt8nYhqBwcHH3Rdd1xKqaSUqsjxKT0/2RMnTnzcMjUdIuJExPRzYzbHlHsBAKRSqS8KIcb1OFSp8zpXmz0u+z4SkSQiGhoa+k/mmtrb239IRCSlFIXunblnPT09ZwJ0meXW8G1tbeaBfCdsU0D41VdfXZVKpf7E87yzZInrulOAay4Aq9Dx9EM/udCFEEN9fX03GV+VBgj7OsOICC+//PKn9ILy9M9jRBTV5tyj+n9yunHrc0siomQyuUefN1TMS02DmGEC2Z7NZoeJSJprudzg5J/nfPfRAFY8Hv+PfsASmtsq37EMYPX29gaAFUjp7JaGucPI0NDQ0tHR0ZZMJvNKOp1O2VpXqQurVLCyF06ORULWWMjzPElE1NXV9VV9LU6u+rbW1lYOAHjgwIG7pZREREIf4zUiihARO3Xq1DrXdcfMKacBLKmUItd1uw8dOtRk5rDEeXcAAJLJ5GPW3M7anJZ6XP898M+HlFIREV24cGFGgBUkjgZSsp9O0wahefs3NDR01dbWtnzqU5+69dixY7d1dXU95rruCOecM8ZQL3jp25T9gM92cqluEcU8z3Pj8fizRIR79+6lfNnWRARSypD+SQBArut2IGKWMaaam5s7GWMDNhVTAWJBQkRIJpMvbN26daDMHn2SiJjneY95nveW9q2pK4ltoRgnOueccnTGmRIQCfxdgcyF1jXFF3Tu3LkNnuf9LyGES9OIEML28QghhNBmpfQ8TwkhlK2pleO/MW94IcQoEd1QiJvNXMuLL774B9rE9YiITp069YC53ra2tqgQ4qRtFhY4t9C+sMfL0a7843Jd97/o48lKmYWFtLBKnMNoSfF4/AFLw/qB34dV6N719PScCaKEgVSscafN0Y+IxwHgC729vd+LxWLbM5nMNUKIOillbV1dXU0sFluQzWYXElF9dXV1lZ9W2GbWtPKmpInM5Uj0nMJ2mC/lgIhCAwMDsWl6+6lvf/vbNVu2bNkFABQKhZyRkZEXDh069EPT8KGvr4+XSmQ2Pj6+YMGCBTQDDUIREf785z/f98EPfvDPIpHIYpN4Wk42fDlJosUk0Fai9ycEaQ2BzBFwka29IOIrAPCKf9/9+/fXnjlzZsE111xTd9NNNzWOjo42JRKJa4moac2aNYullFe5rnt1dXX1gkgkEkPEqkIRvVwmlJVHhboRAnHOq44fP74cAF7KAzgMEWV/f/+nIpHINq3ReK+88sqf3n///SP33XefQ0RyaGioTkpZrzsVYaHMb+Ncr6qqWvuNb3wjwhjLGuArwxwHIupKp9O/AoDFNlHkNGydc2ZqzbT0JzAJA7mskVITti/xq9GVK1c27d+/f2V3d/f7jh49+nuHDx/+g0Qi8Wee5/2V53nflVL+32w2+0wymfx/6XT6l0R0kogGjBPXFimlMpG6kZGRHwIAIyK+e/dulsvsEkJ80ny3v7//K8bsNc7voaGhvzCmTjFBAW0SuYODg9vt85Qzn4gIJ06c+AdjTuULNORzgOdLByk2gpvPfCz0eR6T8IfGKzDNOIO0hkDmXo4cOdLQ1dW148UXX3xff3//KiKa79fyNcCV431nPT09MSK6NpvNvmdkZOTObDZ7/4ULFx4bGxt7Wft8lIkUjoyMPOgD1CmbNuHuSKfT2wEAdHoKAgCcPHny7mw26xKRsgFrmkUntD/sX61cKyy3HX08Hn/KBqxypRigK/Y4hQDSgE4xgJXrZaOjhB3BKgpkTrQsAIADBw58UC9a5Xlev5TyrZGRkZeGh4f3plKp7w4PD3/SmGkHDx5ceujQod9+/fXXbz537tyGvr6+Fffee++itWvXziuVFum2225zOjs7/1E73T29gHpOnjx5a4lmJn/rreN/JIQYM7lVUkpRhNPdLDolpfSSyeRN2mziZQQ3MB6P1+mcsMn8pmJAo9Dnsw1YVh7WA7kSRwuBqQ1YgQ8rkDkTx3GE67pSF/Y2AUBTbW0tWE1ef4uI/hkR5datWz+EiE8CQJoxJoQQ4utf//o4EQ3U1NT0J5PJvrNnzw5UVVV11tfX9w0NDfV0d3ePrlq1anjNmjVjltnFENFLJBKPKaXu4ZyHpZSKc754xYoVz/X19b1w4cKFn1133XXdFx1RHIhA6u52EgDkyZNvXlVXV//xq666+t+ZgmTHcZi/+D1X6YqpQ1RKKcaYI6X8YyL6ZLEEdn7/Wl9f3521tbUbTCu5UumH/NxW0zGJlspImssvVaj4ebpUhoCtIRC4TA06UHOokJTS7iokGGMcEcd37dpl101yAKgxvTEbGhoWAsAKAIBoNAoNDQ2Tx66trXVXrFgxUlUVHfA8b2xoaOgfEPEJIqLW1la+bt26N9Pp9O5IJPI/EJEJIYTjONFFixZ9ZNGiRR+ZbkGuXbtOX4OniFA5juN4nhdXSh3lnF/rOM710/GSISJTSlFVVdU9IyMjLyDi32qfmJzOAa+1VBoZGVkQjUa/pI9JeAUwI87mEC7pERkso0DmSiYUDIaa4okhItMAxgGAI6LjezZJ80IZ88DU7kmlhJTSU0oJIhIQi8XC1dXVTYzxDY7jvH9sbGyLOdCuXbskAGAsFnu0v7//84wx7ujuwBOHnDio0aZgIsI4KVJK5XmenGgBH2KO4ziu654cGBjYHo1G73z++ec/kMlkTmgaFVVoERsm2tra2sfT6fQfIaLQAYC8q761tZVzzhUiqmw2+5eRSOS3hBCKc85m0ojW1mxmOzJnc7mXAnj+zwINK5BZl71792KpRIWe53FNpWLzQNm/WjlBQESTRK+CMYchYipXDwNEfDwej0dqamruBYDVjuPUTEe9Y/8uhBgeHx//1enTp//45ptvPqHrDofHxsaei0aj6w3tTgEzDTUQAyK2vPrqq8cRsc0yYamlpQVaWlrA6m8pV69eHWltfeqz8+bNu1+bllgm0JA/ESwX60KeLHaspEZn53QVe9gAsAK57KaE/XPnzp2wd+9eSKVSTjQaLephRgS8CGDEAOCSQm2TI4aIUF9f/zdf/epX/2758uXLm5qaards2dLoOE5EAwT6S0lc14VwOAzDw8Njzz777L898MADHaBLZQ4cOKC0I/xX2uxloVBoOl8Pk1JSOBxesHHjxn9JJBKt3d3dX0DEC2bfPXv2gMUacWMsFvlqKBTZjsjyMqFOx5pKRIZPC2dKVDlTZt5ytboAsAKZddm5cycVSaEr7rnnHqnNJl6GyQlEBJzzvHV92gxiiJgEgBPlAq1SipmaSkQk13U7iQgcx2HTUUPr60OlFIUn5Pebm5u3ep73j8lk8idf/vKXh++///6a1atXN4fDoZ2hkPNxxpywUoI0YGEuDa4QABguLtd1BSJ2Dg8Pe4bzzMzZwoULAQBgaGhosrsNItL8+fOBiCAajdZyzq+ei5ZrvoBFAFiBXF6T0H4QpZSoQWbekiVLqrq7u9Ou69bOxKFboBAZDND4y3mKkZaWFmppaSGreFnBBPXLmQ0bNiS0iTlFC8m1+KzIITHGiDG2gjG2e968ef/tkUceyYZCISccDkeNUqKUkFpzLJpP3fJRScdxeDKZPHf06NHPSSlfvP/++93u7m685pprqLu7G6655hro6uoCAIC77roLuru7wfz/r//6r6G2tpalUqnGG2+88UvLli17SAhRFPupBaZYqNlEoGEFAldgPhbXZgvZi1hHzwAA3nv06NHnM5nMaHV19cZSwaTcMqJSxTbXjJw+fXpw06ZNpwDgPZpCGYspU8EJbm3D3kCMsVB1dXVI+/EoFGLaJ8Z4ruHmY0ywNEFyHId7nkc9PT1fvv32239i79Pd3T35MxdwdHd3gxW5Tb722mtfWbJkyb/nnC+kQjVJxd+DopqoBIAVyJybhNFodJyIlKZGmTRVtBOYAIBfffXV77MVJQDAYhaG3/xyHIZzyOXPENGNx+NH6+rq3qPHCyUuRmbmwzQl4ZxbLBhUTpqBYoyB67qDXV1d961du/Zn+ngl09K0tLQgAMCNN97Ye+HCha6GhoaFforoQmMppPGWQsMcAFYgc7GoFRHhN7/5zRPNzc3fj8Vid0WjUWCMhaeE/SBXsI6ZB14RkTKmlGVyIdGE433q2pnTjB0EAAiHwyesYuuSTB4LcNFmqiile439mf4dGWOYyWT+avXq1T/TGq6cqcN9eHjYK7ZFXI7x5uTDKjYxNQCsQOaSySH7rW996zOf//zn/+LTn/50dSKRmJ/JZOZ7nlcrpazxPK+usbGxZtGiRUtd112ilFoSiUTqAWCe7nnF8gHSRAmHAkSgib4ZSs2hjw4AADo7O0+uWrUKTAa8P5O8PMYDv5kHxSToGpJFd2Rk5M+PHDnyt+VqVrnGdeHChUi5/kXGmMpBCVRR5odAArkcwtetW1dDRNe4rnuL53l3u6772WQy+ejw8PBT4+Pjh4UQJ1Op1IXx8XFXUxlPytmzZx+eCStCObWSjzzyyI3JZDJlGkXkI8abLcpipRR5njfJHz8wMLDbLpieKUkjAMBPf/rTSCqVOlUMcWEutobR0dFPm2OeOXPm+8UQ+FlNKIJawkDmXtnavXs36sTIfG9axRiTb775ZgIREwDQnetAzz33XDURXe153oJ169bVLlq0qHpkZKSBMabq6+t/bEfxZlPMtcybN2+cMTYKAFXThewryTtldXRWpj9mT0/P35w7d+5/Vkqz0j4sWrt27VXhcHi+jm5ONoUt08FO1hZIIG9vYDO+KosCZrIl1pXURs2M5bHHHlvsum57qdpHuV2BjKam6aUnGQ86Ozu/ZpuklbzG48ePL8hmswP+5hvFSjqdvh8uRiC/b+hlDF+Z1bhEBRpWIG8nsR2y+RpFYEtLC65fvx537tzp/1iVyug5U9m1a1cKEdPlNJTN95ku4QENDoCIU+rylFKg/XtcCDGslHqyo6NjjwGYSs2B0dwQcTiZTD5JRJ+RUlbnCBqQP2vDfM4Y86SUveY66+rqKJ1OKyKCWCw2JQNfKQVyInsVEdE0A35nNvsMJJC51rD0go4AwAsAcJPdoXkmITndGYcVStJMp9PZbDb7Qn9//xevu+66N+bimg8dOrQsGo3WSimnmJuhUIiselC0/1ZKZTdv3nwGJgrMoa+vb3l/f399JBJhjY2NDSMjIzc0Njbe4DjOB6qqqpb6wbuvr+/fAg0rkEAq4EvSmzs0NJResGABzMQvo/PSlKbXMZ1yzsbj8X7OeZxzPo6IbigUGlNKnT948GDbRz/60Zd0fSOfbe1y9+7dbOvWrZ0zPc7VV199FgDOWv/6VwCAffv2Lb799ttvdhzntmQyuTYWi12bzWbJ87z/HTxtgQRSAcwyuVPt7e0/mvBheUJKQVJ6pJSwNpmTV91uZ2+1P4t7nvedN954Y0dra+simMibxAIO+DlLPtM9KUvech2jtbXVpqf2XwN+7nOfqwErkBFIIIFUyCk9MND/+ATYuFKp6QFLUy2T67qTQOW67vD58+cf6e3tXQa+ommz+YIRbLZKmC6HmAa9RMTs+sMrKdASSCBv+zpJAIBf//q1z0gplJSelNLLCVhGo9INYoUBq2Qy2ffyyy//5xdffHGtfVy9oUV/825auCZSHIBVIIFUSlpbWzkAwKlTp25x3ayaSGyQckKjumjyCSEMe+mUTNdEIvGjX/7yl5t83YMCRuBAAglkdkxCIsLW1tbw4ODQ3+tcrCm+Kr8kEon+4eHhrw8PD/+uT6MKgCqQQAKZGz/W5s2bQ729vd/yPM+1/VXpdFpkMpm+eDz+0/b29j/9/ve/33y5nOZv52ziQAIJpMI5WQAA6XT69mw2uwgAIBQKZV966aXR119/vffhhx/+DehyGd01xxACBiUq08j/B5A7pEq7pPBrAAAAAElFTkSuQmCC",
    revolver:
      "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAASwAAACZCAYAAACVDQcHAABJr0lEQVR42u29d5gd1Xk//r7nzG3b1aWVhCSEAAtsJ4huxxQ3nGAgeSyRAImDg3H5mQTbKY7jWJKdYIO/FOM4iQM2wcTmycrEBSwBNr2DRDNCHWnVVtrebps5531/f8yce+fenVu2r1bz8hx0906fO+czb/28CGWEmQUiUktLy/yzzjrrinQ6faoQItnQ0PDq4cOHnz/zzDPbmBkBQCCihlBCCSWUyRAPiGDjxo1/ODAwsIULRaXT6S3vvPPO5f71zTahhBJKKBMJVgIA4ODBg6uz2WyKmVlrTUoprZQirbWLWkqp7u7uje3t7R/zbStD4AollFAmTLNCRNizZ3NjNpPa5YKV42jtMJFmIs1aa9KuMDMzEXEymfzpj370o8XFoBdKKKGEMp6AJQEAurra/4yZmbWjiBSbwayZiJiIWClFyhViZk4mk6/u3bv32ltvvXVmqG0du7J27Vrh/XbhGMZoaWkJn/fJAqxMJnkfM5PWdgFgucMFLK21+Zccx1HGwZVMJp8/dOjQ+/3aVvhDHlu+y1BG71IJZezFKrVAIMYAAJkBsMQjjPkFKISQSikSQmBNTc15sVhsUzqd/u6WLVtuRsQBf9QxvO1TUnDt2rWIiPTUU08teM/K95wioqIWAFiCZA1ayBLzE8BbIgFAawApR/tAMgCA0oAg/Q+pBQAKACxQoNBbD0FD7hTMtfi/01oPeYIlSC78RgMM+a54OQC498Ldv9IIFgBIyZJZHzxyZKCtrW0rIvZ6rhUOH6sJ0rBsO3O/61gvrWGZ4Rfvb23+dhznrfb29i+Zxyc0Eydfgypl0gAA7N279wrlqP0cyojEse2t+/btuzjUVicYsBwPsIp9WK4fqyohrXVu5a6urh/98pe/PKn4OKFMHXny0SdXZNKZN9yfXSutNHFusGal88P/n2LKD982mvPD0cRak/cyMxEb7T0nxMxuOEfr/P40a28/7rrms2Z3P/l/i85HF34OGiP5T2nNjnavxbtG7aj8Z+U+79l0dufmzZsXGH9g+GSNoRkQBFiIqB07879WJLYGSGlGlIWmoKwG+AAAgFyVCy3Lwkwmczibzd7X1tZ257ve9a7Dxtb3VOdQfR7/6C+/+cwzMxaceuqn4tH4bCJiYQkSICCZTC6KJ+Ifqm+oX6iUIimkyJn8nvFlftMid0Dg7+5/uhDQ/R6D3QrMnPs36ClARGDwLcOhRumYTAbvmgquofKddU8IAZiYGZiklHKwv//G+sbG74ZuEBi3qJDwmQtoZ9M/K6VhFZuEQeah/zutNdu27TcTdx05cuSaAFMlHGM0ggBr1apVkXQq/YuyJo3jkFIqF1BhNoPLugFy/1F1w+c+KPh3rIfWOnctFUeFa9CkWQfs3/9ZKaWYmTKZzPcnwgFfHNGd9hpdKTs7lRr8JTOzVo4y+Vf5Uf0D6UuBMJMhZyb29vbesWPHjnOWLFkSD18b42/mpwYG/tTgklae0Wf+01oppcg/yStN9KqBoOBF5j5DzFTwTBlgrHY/QwBzDM6x0j789yQP5PmhtWKt3ee7r6/nP4Pml1EKPI1yRNUhPpDCCn7KaedDsxCRH3rooRNPOumkz9fX1p48Z+5cnXVsljJyron/+XXwnOoeHC3MLSteRwhhlHlJRCSEwMbGxr+Jx+Ofeu21115Jp9PdqVRKuJFJLqmyK6WgubmZE4kE+kyBoRoFsXtWwluLAIQoXC1IT2diRJGP7pjXFVH+xxfCVfEJ2DsEsvmc3879rniZgMLIEQEj++5hKpXiVCqFAwMDMHv2bGhsbASttWuVEYCUkpOpJAz09fGcufPyd14iDAwMcGdnZySbzf78Pe95zz0+cwQBACJW9EwAYCICFGgxQsHZmHOoytwzt4uowJQq3tZsk19HVzDHcKg56bf7CEoew7XMsNI5V3VtzGyeWUDvgIXPPg8xDREBiMiNQUprzurVq6UQQhddJ4MXchxBFBE9057Wr18PAADvbN26ZMEJJyxLDQzUoJT9u1tbWxHxgC+sOb3k/vvvP7mnp2db0JtLa81UxRtqJOq8pz7rMK409mLb9g/95ojRsLLJ9Le939Uhcn3hw/kdfZoXHS+/nXfdeqimpnmoq0SxUq7rI51O7rjppptm+d0diAh33XXXzN7e3s9nMpmX+3r67v+3tf9WV42m5V/+2mvPL+zu7rwhk0k+bmfTh5WT1czETjZtZzOpg+l08sHe7u6r3nrribrpVuOLvb29X2hsbPyeF7XJvVU8Bgb0v3FKvXlHIubNzO4rixGRzTGIyH8eQ9/UQgAQgSj1fkJ3WxIAokCPCjDvdbGeJfK6FzOQKH3Nopy3gPK7IlH4ve8WAwABUeH1MXPuHph7LoQAIipwUOfe+HnNQgshZH9//w8bGxs/YzQsZrYQUWXT6W9F4/GvEJFCLK1hVaOVICJorVPMbPu2ZQACBDDpe+7Pi369BwOd1gzsqVLC6G5YrFwAuGecO8/8w1Gs5aMveZC9o7L3B5aIPpmrZmAGEIhEhEKIeimlRUSEiKLwvDkIWNjV5NHZv//gpSeccMJv3Z9PaGaW/f39v6ivr7/UrH/08NF/mr9w/k0m2FUmEZURUXR0dKxrbGz4dCQSnVf4sLkn7b+8dHLg6zV1Dd8st+9jziRMDgzU1dfXMwIIFAILH66havNYgZaZjB76o3/CyDKJh4gITGQ2GApqCDkjAhmAC66GyyW/5ueF93gzQlkTp+S8Rh82iiIzRUCRWeHOLT8I+e9BMVCZY5v1DbAzs9mvtCwLS4Kor1607D3m4MmIiKi1Tra3t//Htm3bNs6aNavHO1+KRCLMnOVIJOKCA0cYwM5t7zjuQc3y/PcOooPooJPPRFYKIRIpeY4Rg5QAEDX/j+b3pxSiZblaUiQS4Yj7gdE7B/+x3HNitm2AGssi20OYvr4+MWvWrOULFiz4SiwWO0drzUKUfoN5LxkkYi2EjM6aNesyRPyNp6khInIsFhMAQFprR0oZaZrV9NlNmzb9FBH3tbS0yDVr1ugirUoiogIAPHz48Ddmz579VQAArWyNQgADCBAArpPCVXqB2ZFWVFqWtXRs46hTQH73xu/+3rP/SAeYCWM1/OZGkMN0PKJE5nrKjYr74PEfNIJrL2G6KK806r8CTcJ09ls5pzsRqxIBlFLObMdxNDPrwcHBfzieghYPPfTQfNu2N3nBI21MQreuNm8OugQBipkVMRM7jnNg586dc/y/wYEDB/7IcZw0M+fM6mQy+dDrr78+11vP8moSc2/t1tbW5X19vS3evrVSjs4dkxRrclhrh5SytdaO0trxnoOB70y3nEdr/vy5lDdPeFhv3HG1VUeUE1N4vmIU+yhQuMb5PqBnrxTvv9zxyp0HEYlq8u7QHLiK3wARybIs4TjOgYMHD/7QA0NRInYxnUQi4pHdu3ffuXz58o/mg0IcaH3ko3+aLMtatGDBgmsA4HafZrupt7f34cbGxisAiJTSuqam5o9OWn7iXYsWwZ8iYtrs84tf/GLim9/8+p9Fo4lvRCKxhVo7LIQQQkhfcIuYmcCyopj/fQlSqYHf7t+/5/tl4kvHJmDV19Rpb2ZiOVNpMkBrNEA3lv62cvtD8LkN8k6QsbsO178DldymfmAVopR3j3C4ZmCRuQMAkBFC2J5vjKdqvVxQCWz+8kq+mDnoxcDM+OCDD6ZOOOEER0oZ9fxJBWjvfz5c4HKdXFrrywDgTiGEJiKJiDqZTP6strb2ciFQMBNo7VBtbc1l29/ufbC7q+enHR0dnQvmzVvQNHvGlYma+osAAEg7GhFl/iUCwMBaSksCAKhs5pDWensmndnTl0xuvOOOnz16++1fTo8wGjl1AUsTQUE6cxWay0QD0IiPyT5QKaWpVAMEvmdzyE8fcNsC1ymXmY1lrheH74EgIqzm5hjfWiVs958TImJ/f/+UjTrlfIEBd81Xq182Elc8wb3UH+EpUEDEQwAqQOsVAICJRGLlgw8+eOKll1662xzj3nvvffjzn//81sbGxtOZmRBREBHX1jd+sLa+8YOLlywG8KpJiLIMjIwopYkHgOu7JACQWjlHB3p6v3344MFfn3bGGa3gcxpOxwJsCwV5HmZizCe9QHmMEKMy7YodyKVMnHL5WNVsU6AVBQJfoWofBI6MonBCB8zuIblGle6JwGFpc+7LfPTPHRnLgLTr6C+Yu1xyIhedC07xJNliqMcAlEIAgAsuuABPGRxEWLUKenp6qFwkzTXFULiBDsBKvzIzIjNRNBqd+653vetPEPFmzzUoELHryiuvvLmhof4+E0pFRCRSJFxYNGlUjCIiCpLT2OS9sVB29vmevu4b5s5d+GoR6AoAoOnIFmHlzAQxsbGEY8G8HM8o6XhKKZNQ+EzCANj1chEqarQ4MDCAU5GDChEpOzBwmoxFb9Eqa7H7cHvQjAKA0HVtCmRmwd7bBwHAsiz67x/9aNevN21av2bNmkNGO9mwYQP6gBrLAXvxi5TItRwXL17815s3b/6NEOJVIhLeuf5PV1fHKTNnzv6a1g6RJrQilijC1OIseWNmcm93+1//2783/+f69UAtLS1y69atvH79evYnpsLxxIc1Gqd48bJy64wngFXeJ5pkoRHv059iMJp9jMV98OWuBe5EEWPU93Iqdx5BfhljbpZMm5hka5CZMdXff2I0Ev1DGYkOewc10diF559//vMA8N/eXdJ+M7tUOkhxDp35TkqJRETRaLR5xYoVX2Pm1ea3YWb88Y9/fMdVV/3ZX1hW5ARC5RWAiEKNPfcZmAhASkv09LTfNmde878jIrS0/G9BKsR0FyFAjIszutIykzfkyx+a0prVRJzjeB9DiOpNhHK/j5QSp6b7CtlhvcgDGhsANGlNRJoKRGsiUqS14x8KAHRdXWJeEOgjaswnx+ZfVOXcEZ5Gjlprqquru/Tw4cMfQUR68sknBQDgJz/5ya6+vp6vE2kbwMucLvk8IEspuK+v55bZs+f9PTOLr3/96+J4AisAAItI5X6bak2eUv6ooO9GOgnLbed/i1WqYyu33DWDeESAUZBpPkrAGYv75Y/kEREHLzcfGBiH50fzRQkrlpCsW7duQgHtwgsvFEIIdWvLrYl4LHYdAEitNSKiwKByBBx6jV6gAqPRWMG9W706N1UsISRqrbQpXi7/bOX2j272u4jMnj375paWlucvuuiiPq9kRiDivQcOtM5sbl50G6LQSikhpczV0yIAEDNJGRGZTPL5D37ww1/zfG24fv16Pg4pkgWPh4Y1Ef4evzl2LPiWxlPDqmrbMaA6KefI9RVbT+hEWr9+PQEA/uVF19wQiyfOINIMBWU0QxGLEXPRXGadu3/d3d0F575hAxia5ZTWGqSMSK0dGk7kSbhIT5FI5N2XXHLJ7Zs3b/4CAGTWrVtn7tnte/fuaV669MS/9bTBXGja1Ks5Trb76NHOm7Zs2eIczxxbFgjPKUk85ukGQZrQlEt9GAdTeDLMwarugZcgRhVKc0Z6nohI99xzT5PWutELu0M6nR5SigPgls8AACQSiYrHTKfTBX8nEoncd8uWLeP3nHbaqY1NjdfH4rHLiIgRsOL1lYLdhob6gg3XrFlDiAh1dXUvvvPOnj9vbl7417W1dWcRqYqgVXQOgoh0fX39tYsWLdqKiLd6mpoJEv5jMjk4v6am9hrHsQnzHB4sZUR0d7bdtnTp0l8f74SAFhDhcF+IU0mbOabywsY5EimEqDIzbXTX39/fH8Rmitu3b79q0aJFX0un03O9Qmw0wa0izQyL8578Du2AYAAXrZsrnLcsC+pqEw3SisaYFZDWgFU1wUB/wxVgDyGiQoqAEkq46KKLMgDwP7ffvvahz3727+6Nx2svqwRaQ6l1WBAR19fXf+G55557BBHf8rHuql27nvvsiSeerevrmz6plEMATNKKSMdO73vy6Wf/w7sHxzUzr0UgEEAACO0lu+OYA8Vo3+aVfAWllgVFuSowRA/JijabTSQwBvm0Kt9Dw/AgyzndzUW5k174EmLLFXMXnV1zczMXm4G/+92WU5ctW/of0Wisrra2dsLz2rVW5DqWzEVy1czg7NbfVKxh8TSi3osu+uOrlp+47Gd19Q2XaG2zEP4gBJaMmLuF0cQ1NTVLzz777Ifb2tr+HBGfYGaLiDQiJgHg2l27drSddNLJXyHSDIBaK/7fNWvWdE8n1oVRaFgwrIkM05TWfmg7Mx52SsKUKEipUIKT04gEVpkqOoSyL3CTxbOb66WUEY/Gf9w6xhS/mNzPAoSQgj1tyaNbqX6fPlYOKnNLENE43JPPPPP418495/xVViQ6h0izy/AjKt5RIQQqpciyrIVNTU3/du+9934AEbs8inJznH9sbW3tWLhw4TcAoLajq+t3YQceA1hIIqQQ5opAPRZRvIkBKwAhSsxWMTYvpb6+viHfpWyb6piNiVSWhmXsTWYeS6uXK1gL5GmVWzo7O+6bNWv2l8rp/iWYTIXWmuLx+MorrrjiZwcOHPgKIr7ksSqQZx7ftnv37m3N8+d/fGBg4FnPFD7um1lYAwMpUds4M4TuYyiTvZQJWxlMR/9uQoFcV1c39ECR0uR4UznYYW6eJkaPg4yqADTBzNh28OALhcVWXMHNUJCnJZRS3NDQcGFNTc2mrq6uaxBxo9GkDLMDAGyqJkJ7vIiIRCISXL6jKZHEOdHnEPQGrBAJKxhTUYhKaAlEY2RC9w7Fq0iEp8eEqvzwrVu3jhGRu/v6nnWczFZECVSqj1kZ8TLhlWVZM+rq6u7atWvX5WeeeaYlhOANGzaYTlbiOPPRlNewJMg0CIGgtdakQUoLiqiSAxMUfWyYGFS7Vvx90HqGVUAIwWafPludfdEk8MwMc+whNoFJavQSHLk6xoJgx/54mYDm+n3nxv7oHvkAJQhIy0UFPe3Qa24gKpk1Q8JNpo6wos8OgLSu5+FYU8NoajFmWtew9o15RmWTjgEV8r48s/BIT1fXA00z46e5qQYsq3ErFL38LADgaDTafNJJJ/380Ucf/dGsWbOuX7NmjTYmYtiz0wdYvenBxxOp+N5YTd0yIYcfPi8FbMXfB61XzX6GG7o3y6vd3yQVJ480LaHMPi0AAOl+lvHgF02BuVE2678cz1TgAmdox5pK1RBTNNWFh1O72N/f/YhW9ldQyAi7BQQ4AhcEesEKnDlz5l8NDg7GBwYG/hkR9wIAFFMnH9eAtWzZstf2vf32+7A2/nEiOh1RkucXZFPb5GtzZDSh4l5H6NNyuJymVYmvya+FSCnJaFx+bSyo5iog450rt+vNtapiKSX7+GawwgOMfqYqH+8QFtF8YMB3ULxukWaJxcDlu4dsPvt/G5cvXEt3nyKRydibKk3G0UxpKQPYGiKQI9P3F/COdfnReGlqJkbAXB3TgS+j/0XlZLYJId+rtSI/w9owXQbCMDHU1tZeHYvFLunv7//ejTfeeNuaNWsGpjttTNWA5U22NgD4rxC/p5cMzYjGILwdARg0DfkmmUzyjBlzLABQhpGTSBfgcnlg4ZFFLwUAaxboSTEcDzeQIqvHcsNtRbajnk5YsfeOhrTMrxsQkbYsa1Z9ff26797x3T+85ZZb/gkRfwuGJMszFY9H4BKIyFzU7jocx/wQwXNbeBqeyOUvFY7SQQYfMV1gbeE99/zPO5lM9gWPsigCAJYQ0hJCVDnkMNf3BghLSimEcHnUNanhRxWZwdSLD010r5zEx0zb8loyASJ7A4cVZDL3WgghTT/Euvq6s2sTNQ/0dPXc13n46Cc9jnntpTlIrws0Hi+OeQvcsm8Cr5NsKHB8pG8wjvQRxyJ6GVNW03vVFVdc3XzSiVcC6blCSMWIjhDCFkIoE6V0O7SR33kJRIAui6ff9AcGEgQCCIRgN9mA2PSDJAIQwKwcQinl+TIiPxKJxmtJOzyayUsj8Hd1dva8NX9+JB2JRBPMxKMFD0NLg4hS24riiURDvCZxDTBck0lnPuNknTs3PbppgwmyrF+/3vTzlMatMV21LyucvsGZ4Bs2bBAAAKtXry6q3t+Axd8Vi1nHsFWOt6zOc6AAgBt29xgMilUsHm0+TwkaFQYAPOX3f/8QANw2Gb/Z7n2737dw3oLvxOM15xGpEVd38/A6iDAAQF/f0UPNzfMHEEWCSI9Zugszg5BCEBEzEUshIBaPnReLx867/LLLP9PZ3nnf4w9vfPqr3/jGgd27d2f9ZTs+AMMiLnAu+i05BKxj3/czLWlmTdaEyKXC84jAvIxPB2EsslNHMLcR8bkdO3b81bKly56yInIOsWaBw8m2HznIvPTSG8kVK1Y6lhUNDKiMKl7pdr1AIQQSMwiXklBEY9ELZ82ZdeEVV64+eNknrtjNDO1tR9se2/zC5tf70+lt11133UA1dYfHmjM/BKyhrAO8/fXty6IN0RPYtrXtlUMgIlqWe8vyUUoFlhXP/chKKSzVqKH4O8uyQCk13PNj/7ZKKZw5cyY2NTUJRJSDg4PY0dEhs9nsnne/+917KqsSPLTjzyi0g8kEema2EHFbZmDwAYzWfhZIM1SdYoB+p/uwtc1Pf/rT9pVXfiIdj1dOSi6OZpcrdDd4i55fzesRI4WQQFoTIGAkGl8EEF8EALBsWd2a5gXNvQJF69VX/+nedDL1miI63NPT1w0Ah8C2+wdtO2VZlnYcJ7Nq1aoeD9R0EZ9ZCFjHiAgA0LObZ19c31D3XwCgAdm8MRFRALtdSxi8hppCSH9qEha3VwqgUMlRqZiE2IA0CizBHZ9L+fDvR0oJzCzq6+upsbFRZjKZ/wCAzx9n3EnMzDjQ2/vbGMBnpRQMUCUVEOYT3AlHpB0RAKZH3eNyGC8Lk/tCWjEAswmnxOJ1TQDQFAF4bzxeewUAwJw5c0EpxwZmhwGUQNSASFrZPXY29dbAYPqF9vb2DYi4b6o/MyFgBfgkWg9s3/SuU8/oTtQkZjMbnwSOuSkxVrlHnr8i97Z2HEdW6luIAgFh+LNzqvPv2/boFDwxwi64VeHiCBqWVAYuiXk+QgYm7eXrcY7DXwgQlhWJArg9SHwyWwKsmDkz8ccN9Q3/39u/e/sLiPjQVAatELCCK/Hbkv0DmwDgGiIiN9Jsyme4RA5pYcY6jbBur1r+q+JOLd5gL4GXKuiRfOyyUpR8ayAi8mB37/tHsyM98o490ckniMRcOzLLMs8Fec8is1uBRwVeASEEa0UciUaWLF9x4l379+79PCL+fKo2YRUhTAUbCIPp1E+8SeD1sQPMR5v94pbm+YfbzJdHPIQo3ufQ4wohUAhR8He+d17w75rDMSJwXXOFgzk/ipeZgH85IPVygiZjACKqbdu2nRKvr/kLZgYiFHl/cvHAsmWFw3253HXXXbF4IlKTf3zMcQrvrf9f93OlkiUu8TsEj8J9u/+6D49w0ZwFCpQohEQhLJTSEohSSktYStkUjcXmL1i08P7u7o6Pey4HEQLW1BcCAOjoyL6itd4rhAWIrIf31uMJp0/xn1/JmkSv7KlUpC8f5S7L1slBfFheFxdCxMkYctOmny9d2Dz/n6UVmcnsOvlGpmINXzM+/fSTElLIaOV7C0WdxseWMieYgLIQAD2PqvGpMpFiYGKBiADatqxIrKG+/itPPPGE5Yv8hibhVE5p8MzC7qNH2/5z7tz5N2vNAgC0930u4udzmsMIwue5VuqmXbmpaXOTK42zH7nKQ/g50blcXgN67AQjbEpWMrr62GOPLX/3u0+7SghsBECFCGQJSZ6Z6gYMwE0CdcsN0ZcTxAUt5U3brRwDqKk/JTdQ64X6WSktIrHIexOJ2ndLgYuBFLuppSM2CXG42vjcGbPnIGItAI3Yozl+vQLcFxAyMLjpwkwMwAhCCAuLdJYoAIC0oueffvop70XELZ6WxSFgTX3QwgsvvPDO++//yYJ58+bfKIT0ysyIifJPVjliTc/xWeT3GlJ/bGw+IMqViLAHXOwPIgYURQ99MgHIsiwql8UtBAZOjeomDRYXnqMQgm+66aZZq1ad8d+NjU3vn6zfTSubXdN45MXPMHzAgnkLFp0mZbROk02I0kd1PP6EhBX6HLgRRGAAYQnwSrPMU6S1k2ViBwBtRHQ8G1IxcaQm1rgMALZMtZKfELBKPAce40CmuXnRF9vaDvx25sw5X9VavTcWi9V6VC5DCjmKJ3ue6gariirmSS0MQJWPRgaYfhYA+PO7sGxUC8esRTxfc801y+vq6s91cVSV3vtI3CIF7GE8pEeXmbRCSsFEMGwMYACXomRk6qYVi6wyGS1YwOvOw472VtNEuFxzFe9tyq5f08pFhJST6QXgVkfZTzFHtkkpD/f0tB8Z6Oof7M9kBrPZbIaInIGBiG5oUNzf328bHvsQsI4dnnf0HpBfA8DDDz/84Krly09tbm5uRq1tkDIKAJqUMgmdRh2yWEoArUFICay1xqFTUHoxqdy/vqdUo5QStPY/K9JPgQMAgN5+EQCE1lp4ZpR8++23twYhqvC29Vr3lSRmHMnbv6amBjymhrirwZVowzMajSJPHVW6O5IYISDmqSZxOFHltWvXCkvKDwAAyADVdbyjrma/AoCJmYW0hLnJWjsDWjmb06nkY6lM+pHvfOeOrbfffnsawlrC6YtbnpkkEVFfcsnHXz4GS4yq4iGrFqBKRdHS6bRobGxEYwp7frkJoZEeGmkb+TGxSjdUS0uLXLN6DX2m7TNnAIiTARTT6OB4ZEEZZiIiEJYlhLBQK6dPOc7P+gf7HxUaWq+59trXH3744ay/LZvh3irhmZ/S/PEhYFX3kGjDMHks0HiUKn4WFebT0LkQvF5jY+PQB8myyN2Ccsn7E8d5z6NK5mXm3Ba6Sgfz6tWrARC4caD249KKxomyGss0hUQcDVtWsH+KmVnKiBASQCmnN5nsv7u3t/+epUuXvl20rvC9gMmoqEEkkwFkkxQC1rGrbfExnq9RoV8hjrjNlxsi98KmBRYnDjPlo5pzKPQRFefoDrf+GP02YRUalhcV1ffee+8saUX+xPNTYnHaUjkeseFmzwuBpncmEzEJYUkAwGwm/Uomm3mwo+PIr1esWPlqERD5QSqXJ1f0fcjWEMoUTjBzG98BohvkzpltXJ1/iZkhsM2XZz4ba8NM0KFaFsHomROwqDs3jrh1m2m+YSpyFClRVQUPM+3du/viaCx6utYOI0p0He7BL4BS51FcsTA0apvfl9bEiIBSSpnJZLra29v/fcOGDXf+7d/+badfk/IBEba0tJioJSEirffx3t199931H/nIR+alu7tnJWobZ8yYM2PWwba2+u7ubllTU9MRi8VeX7ly5a4wrSGUSWqRJCwAYNIaIiICBDzW9i1PtY7YlQuNXW1suE5xROTOzvZzECUwaxaifBL2aBKCvYi1tiwpiYht235869atXzvzzDNf9FEm5zQpQxkjhND+5hWbN29ecOLixcsV67OYYVVjU9NJUoqlOGdePSNYIDBy6qmn5k40k06/unn75o+eeeqZnVOlVCcErONInKzzXDxON1rRCJKmQpI7rC6qxczQ29tbblKSX1vwNAv2+YgRURQwVgydCFwlvxflmn/4r6WaesziEhizplWhDtMEYHbv3n1xQ0PjX2ldnixwtAmhXuMXllJKpdS+np6eG77//e9vNK3GPKDSPg0LfZQxeODAgQvmzp19KROdCwiLBYrFkWgchzTBJZduSJNmJibLsqREbJ6pE7UA0Fl1E4BQQhkrTWP16tUynRr8P2Zmx8mS1g5r7TCzZiLFRGR8uUxuc93c0FprZmbbtndt3ry50bzJ165dKwAA7rjjjtNTqVSKJ0m01kprTVprNqP4GoKGu55mrR1iZm5t3fulIkd1AecWAMCrTz89x7YzbzAzK2VrrR0mGnq8Uvey+PjF52r+1lqT2U8ymXzqjTfeOMPcd//5eX/nHP4/+MEPGvfv3//HfX19v/B+tvy5aIeVk9XMSmn33ElrTUorMsfzfmuyU5lDzz///Eml7keoYYUyjmyjhIiov/Slz39p1RnnroxEoyeT1qZnmJevgBX9KgDAPT09UNRUFBFx50c+8pG/XbJkyQ3RaHQWAGgcWpyY+1ykyWEp55VfA8vlHLkamvBlZjUJSyaAGIjIJb6r0gRzz4NzDrFypIqIqFpaftB48u+95+5IJPYeIoeklF7xNQwxLavRrIKKn737TkIIobXmtra2b9x55523fuc73xnwNDx/pE8ajer111///SVLlvxxIpH4UDQaPc+tntCgtaPBz2ohhGB2c9Zc/50o7jmHAIBCikg0GrVCp3sok1kjua+/v/fXkWj8FGYFyC6zJVfJfRVUp+gBir1y5cp/v+qqq+7/1re+lUgmkwwAkEgkOJlM5tatra2FovZggeebSCS4TO/KHEtFMpnkOU1NC2ubmv4iIq3rrEgkQUwjb7GhAxDa4/g/77yzPjBz5ux/qampO5+0Q+Datr4AAI8JtQwRkZRSKKW6u7u7v7x48eL/9jGC6qK0A3399ddHbrnllutqamq+HolE5pskYCImt2ijdLqF+7Iqerkxuw45hGgikUiEsyeUSRHTEurJJx9dkc2m9zEzae1ozYo160pmizEJd/zmN79pDGImmGyz4fCBA9dns1nFzOSNkiaZ/3tNmrWyiZl59+6dN/qvhblFAgD8ZuPG9yvlOMzMyslq0g4TKdbev0Em4XCGEaWUZmbOZrP79+3bd7E5F/+99t/ntra2j2ez2Rd82yuttVZK5cxd9/zKDe9+uM4BVlqRVoq10urIoUNXALiJsuEMCgUmoeRIAAB0HG37V2ZmpW1NrJkqApYygLW7FGD5/CkTPdxejKtWRVKDqRfN3K0asHQ5wHJ9Q5s2PXiZ57NSRCrn98v7AKv3mxWDlM8Ppz3QeWfPnj1n+Y/vd/oDAHzve99r7urq+rHBZaWUdhyHzL4dx/GOUxmwzL3QTEzMrEizbdva9em1fjHoPEKTMJQJbbbx8ssv/7SuofGvY7FYHZMbMTTlNMFZ2p5fq4LZM0mhb83MErZscbJOtiUBibNcYis3wSzInUXkgS0DMDAwEQsJXBOLlTAlLe2GE4UwJIDoc5UZd125KGuQv8q3nvFZHTly5MjVy5cvf8XnnwK/Sfj0079duXLle+6aOXPm+W6UUpAQQvr3b7kdU8C4CCtFf9FXc4WM4NWtwpw5c04OLOAMASuUiaSBPuecc7YODPRviMcT1yrlkGVZcnypCSfm8oQQO93s1fItnIfUSEt3voqI1R4UAND+MmkeGzp/v4MdAITjON1Hjx69avHixS/4wcpkriMi9fZ2fyUeT/xdLBaf6ThZEsJCRJRj2R/AS6M1PrKL33zzzSZE7JkKuVghYB2nuMXMeOTIkU11dXXXei14hpEb2jOVy6d6tVaHSWvFAJCvaMkz6nA+b0sAMzIDCCmlk83saGtrfxLArccMZHvnvDY13PSqoEx2rTULIZCI7NbW1mtXrFjxRABYASLSzp3bP9fQ0PAtRAmOk9XuS0aMaYMQ9jrJMjMSEUej0RMWLZp3GgA8OxVysULAOo7rIvfs2fOGUk6HZUXnuOUliJUZFhAAZkzVAnXYuXPnS7FY7FxIp4FiMY7HiTMZgfE4cSoFUFMDkMlkMZsV6DiOEEKgbds4Y0YCu7qS3RdddFEvgJuuUcjigPl2bTg2BQLevSYhhEylUresWLHiV15/ReXXrNatWwf9/b1fr6+v+0ciYKWyLKWU7vY8pvX4uZ6IiEhEWkoZr69v+kMfYIUmYSiT086sp6fn6AknLOoFgDm+jPHKHUutwSnLWHHmmWc6AHBgtM10hzjJbJ3zeRGQ29hhmOU3xRUAzKyllHJgYOC+LVu2rPcc/bqoExAlkwPra2rqvs6sQQhgREvkNSoc0/Zs/vWklB4VOPxJS0vLNxExPdlmYQhYx2nWuxACHnzwweS73nXKDsuKriAikFJWdF4xaN65s52PhUgowDoopN1xR9CycowczIy7tu8qLGJmHpKc6u/sXNLcMg1bidiyLNnf3//Yt771rS9++9vfVj4wQFO6NDDQ96V4vOZrWisCYHRBhAu5+Xl8nhHPyc9SWss/9uEPnw8Aj5lmw+EsCmVSJnVvb/dX3JC6o8qFvt3SFc3ZTLpz27Ztp3ipBJYpz5mkdIaJGBEAgM6jR7/AzKxsR1dT+lNquclp01pTKpVqa2lpGVL6YlII+vp6vuRVHZFSNvnTKcznasp/RpMXZg7S3d3+1alUohPKcQpYmze/dLXSDmlvlAMtpbKKmTnZ3/u54+lePfSTn8zIpNKvERFr2zEpaWXzqoLyrHzfK2bm/v7+7waAlQAA2LFjxzm2ne1RymGlslopOyB/Sg/Z93gBVjLZ/6hHqzOpJJahSXicy+Bg+k3W1C0j0Vle84hyRHcCQHO8pvYfBwf7Z6X7ezYppK5MBiAajVKMiCCR4FJtxooYFTiAEx5SKQCAFNRADaQxHTgx2CvbwXQaIQ0IXvFIJpPBOMcZEoWRrAQnmBPM6XTh/gocdmlAgDSAV4li27a0bVvU1NScWV9T9+VYIv57pDQISwquwGZRLufJK7uRtm0/R0Tr/G20TIv4w4cPnzlnzpwWy7KaiDQBSOFzhvv2iyOOTgbZ+6aukhn99aRIRByLJd63a9euSxHxV8ZUDAErlAmXWbNm9QJwCgBmgb+nGATX8AEDCGktrq2t/2YiHl8LiLbrRGECEARur8Fcnyvhy1/yGE9ZoGBiynXyJV/rqZoYMEEcBQqIczxfjOujx8u1K4vFAZoAAAUQk7scBRNpFIicWw8FARMk4ok8xZ63du7imggIZhjGPGQEJCKMRCK1AACkiVGKsrPU71CH4AJ09gBgYPfu3V8+7bTTekwxs6e5MADI2tra71iWdQIRaUTTXi6I3HCsGlxwATdYAFWyltKqWbhw4d9ccskljwghspOV4hACFhy/xdAAAC+99FLvicuW7rMiscXVPNYuA4BiAUBCWhYAWqUe9nJtxv18d6LEeqU48UTgd779ebW+ouQaUGEPYKJk4JpHwEKgGE2agGm6K4QQfX19Pz/ttNNeMhqVT+Gj/fv3/2VDQ8O5Hq+MqKTIjIQRojz7arD7wHEcjkajf3D33XdfvnDhwg3e+XLYqj6UCe29eN111w1k0undVXfD0hoEIjKiBNIMpLyhGaC6Wjown7VmH+WMq6YFrV9mWfFy/3q5/eY71A7Lj6O1NiVLYlSJmN4wuU179uy5HzHXs8ywaND27dvPmj9//v8DgLgXJcRyADUercNKWfMAQFLKyNy5cz8VpjWEMimitRaISJYlk9Xxn7td4D2HiyFxz9sG5FLVFKZBBITL3bg9cFAKAGJA9x4u3LY4ncCnHuRSC/wmmqn3M6WAxeUo/maPmG9MMVpAKAIXklKK3t7e+6+//vrHvJZrZA6/c+fO2NKlS78ViUSavIRNOVxQGq+2al7DXuG95C46dOjQRxDx0SINMdSwQpkYkZGIU1Xhsn8y+DvCGE0CfaoSekBRNNj8Z/4uGoBFKhcULi/kBMy7ywq2NcfJ7dPdkCF/fAg4t4JjF9fX4fDblvnMQRZCCMdx2rq7u/9py5YtjjGpjAN71qxZF0cikQ96RdByJMA4njz6XhIpSymjc+fO/cHLL7+82Ls0DAErlEkpaxECR5VoiIAuIeAoBhADFg//8oCB4NsHDPM4Zh9FxyyX9DkCTYsQkZVSv1i+fPl+H2tozvmXSCT+CgrZWSelOUeF9QQAkGVZS0855ZSv4FjXBYWAFUo1/bIsISa8203ZbjbFYwRh+4plMoBDNUbfKKdVYdHySscTLg012rb9f8VEfIhIbW1tn4jFYpfleCOG+6Lw9xIJOJ9S51lNKVFgc2wirqmp+fO9e/eea9g/QsAKZcJEaS1H1sgUC3oDVqvd5LSaoFH2vxLLS+w7fwweehysdKQxExJCgOM4u1566aU3Pa2EmBmFELR27Q9qGhoaviCEiHiBgnHVmKpdt1wjIABgy7Lq582b981bb701IYSgiTINQ6d7KHC47ei2Zctq2HXaGjK/ys1M3fWFZy55CovpksWV/DpuVtZQUjuq4FBGMBlZRFTQBDW/ss4TyiAGMHlhFROUSjbkcHcrCmr4grQsyrekxr6+vp989KMfbTdalUd7zJ/+9B99PB6Pnqu1w0JIUeyPqrZNWFFbtapatpXTWwoc+AjAJvvNzbkTRESJROJD11/3qVsXL158IwCo4JZtoYYVyhg3g25tbd1k23a7ZVnSdAkmIkJG8ibXkNIPZiZgJi9fyKzj9rejysW/1Ybpfdt4p6CJXCQgIQShi3CFXi0GZl8aQzXRM3/6gX+UOregvwMGCyGEUqp/165dvyoiGiQAgJkzm64Uwoqa8wza32hSKcY09aEQvFFrh+oamj53/vnnX+L55GSoYYUy3p10EBEPtbe3/41A/JpAcYqwrEhAWLt8P3kG0Moht8VW/kXo1xACGqxWE44nIgLLiopA1Siw5bIoyNwmUgBc2OWaR8kSCtWlEjAAYE9Pz+Pve9/7fmfYGMy/jzzyyNxIJLrSo4kZUaMfX44XjFtOFkIBJYTXjRpNk4uZMxrWP/PMM28h4jvjTT8TAlYIWmYC/e/NN9+88dKPXfoHJ5544nzHyWAkEgFNBMCCQQKD9t6hGpCIJCllDWSSC2c2zfiDaDR2mhWNzHIRRhGi5zqqMtExQGNhF48sIQSAbWcPa63e7uvre8Gyom0xy3I0AIucZpUr8mFgzYSEggU5pBY3NTX9AwhRz54JCRPInQ9uvttDAKBydw9AICKcd95Z51lW5BTHsVlKC4uBcKIDIZU0K//5EJEXTCBK1NT/3plnnPHAQw89dAUK0bp27VpRTIAYSijjxCE1fPnkJz8Z37p16zndXV2323Zqu9ddhpWyiVmz6TCdb4lVlsaGHSertXa7ddl2+vXOzvZbNm7cuHLVqlWR4Z7btm3blmpl9zETs3aISTGX6NLsz3B318sP0g5rZbusFspmrVWl7s1ERJzNZvteeeWVswHyrbIMfUwmk/mh6VpdeD7mnqmy3aKH0926VIfp6vZTvvOOVo5iZk6n079qaWmRxW3JQgll3DQC74EbzigAuueee2RuKjX4n45jEzOx42SpsH9fnholmMLGbbeltaYjRw7/8913311fDKxVnleEmWVnZ+e5yskSew2sXLaU4QOWNnxUuc8V+bC0N4m33XPPPU3+FmgAAO3t7Quy2Wybae8VDA7lz3M4JUbDbUFWcMwKgKW0w0opxcw82D/4j+PZFiw0CUMpLojWIzR9DOd5OwB89uDB/S/Pmzf/NsuyGrXWLKVEE9ULMnGMk1pKC9PpVEcymfri/PnNPynS/rjaUhDPzqU33nijp2nGyn4AaBxO55hiL5eQFjp21gYAjETjkVLRzICo3cDSpUsHixxsmpnfHY1G53sMDsJXMzCpiaKB23j+v8Du4OimmmhNAgE5noiv625vfxMRfz0ZpTuhhAIj6C4tAAAOHjy42nGyA0Q6Zx7mied0gZblLifO2pn23/72txeZt/RITQujzaxatSqSzaY2FrKq6iq0Ck+70o5mZpVOJ/uff/6Z1Xt37/5D5WTbmVkrz+wLItHzbFru6en5blBj1mQy+R238zarIO2qlCZYidF0pI1cyy4nXWQeK9ak2O0YrnJNeB1HERNzNpPZ//TTT680bLThrAhlypuWZmL29nbf4Pm0tDELiwFLK5u0ckgrh1pb937W9LoYrR/EgMQ77+xao5TteKyqnq/MAJdmyn32vteez0o72gMs7u/t/qHZbzLZ96/MzFo5irSZyLoACJldwEomB24w1+N3xKdTqZ+b5vK58xhiblUDSrrscM3BkZuU+fWL9x10Doq1Y3v3q+fekFI5lGMNtAQzS9tO/4yZ2XGyeogGYYCBmbs62u/1aHjFWJ7HqlWrIu3tbQ8wMysnq4cEALy/lbJJuY51rZysdier4nRqYMPBg2/PMtfz2mt7mzKpwcdd0MoW0Uq7DndmTcqxdVf74Y8ZzcpoG3fccce8vp6OrczEhqs92K9XDWBVCmKoMQKs6pzyro/P0Vo5dkfH0T8PQSuUYy7yuH37W+93nExSazWEN14rW3vO+Z7Nb20+waOIGUvAku45bL3CtrOOAabiIIDWDpN2fDmwzNlsev+Rw4ev94OfAZ1XX311pWNnDzJp1srWRE4OYFzAYlZ2uvP115+b6wdwAIDOzs53OdlUN3umcrHWmQeu4QNWYZMKN9I6GkAqtdzkYAVph6xt0m6UuP/Agb0X4hj+piHyhTLuOV7f//4PXslkss8IIYN8ty7HAvEbZ55+5n4mwjF21BIAwJbHn3pKKWeHEJZx3hcnQgIzg1JO2nEyu7q7O7/5xBNPXTy/ufm/jD8MEXn9+vXEzHjGGWe83dvX8wj4/OVDirCFzPb02KniE8oMDMQAUfrzRMeDjG84RdMj4chCNKOoFAgFuj0XI/V1tfVfMWZwmOoQyjGjZR082HqZUk6aSDOz8rQK5ZpfytHZbOpqHGPtqljLGhjo+7bnfHf87cuINCsnm2lt3fvZAwcOvGfTpk0LyuWnmWDA/v17P+W6oRwiX96UUm5Kg8pmnvc5nXMa1ttvvnmeY6eTJtWitEkX3MarME1BVRh6zBzzpTsCUc4c9Gt4WjtaK8c5erTt701AZip0jw4llIrZ3hs3boylk4NveIChzQPNzJxODRz65S9/OW+83sL5Pn99f+T26FI5M8ztt8hsZ9OHb7757+r9QFUqwmUSQFv37PmwY2cyZj85k9DLSdJ26of+azKAtWXLS5coJ2O75t/UBaxSEhyl1KxJM+dKSzVrrYiZSSknuXv77otDf1Yox5SW1d/T9V0vYqg8X5JmZh7o630AAKSPcXlcQHPba68tTaeSPR5oekmkbpNBx87sf/HFjQ2eY11Us7/v3XTTrGw6+XYehN1JrLyUhmw6dVtRSoMAAHjr1Tc+oeyMdn1M5QGrciLo+ANWNYmo2k1uGLq98u5F1nlm48aNMX/ybOjDCmWqigAAiMfj24qSGNnrw/U2AGgiEjCOjJv9tp2RlnT8fiNDQcXEveec87EBRJehopqEyhu++tVuR1N3fiJxno2FGYi0E7T9vObZMUTwmnEM1WCqZbqYgBdN4DHLEQFSkV+OBUoiomjUev8555zzJ4jITz75pAwBK5QprWQBAGRTmW6Pihk9xzd6D2H3sDqDjgY5h040r38GP2s41qtNpAcA7u/rPwhu6nr+9D3yBUMhU3xdhCiFjEgQEXSLuy30D0+r8YnmwFgF8GRqzYEUNlgC5JgJGhsb1j7xxBOLLrroIjVSLSsErFAmTPqTyT4mBgYUJAhAgGB2wLGzR0bJ+lJJkJmxubl5HjPXuQoQu7yfDKi15t7e/oeHCZpeaEx2mKnkm6eCiUApOhy0YeehI50qq7qdbKbPzmZ6HTszoBx7wHGyA0rZgwCAUkaElJaQUgopBRJpDawZgACRXX5C01BjlNG/kWhuxZTLBYyxRcdHROF2vLZOOeP333tnS0tLYqQvqLCWMJRxlw0bNhjtJktELIXweIIJBAMQkhh/xQpVb2/XeVYklgBSWgghiZmktEQyObDvvvvue7GosXSV4X0obpQKACQOtu6/7XB7+73epNbexCUAgD2vvPKkytCHHbAhyzYzWzIaRXQcB1IpJ7ZgwbwVS5YsOZE1nRGvSZwqpZhlWdFGQ91jFA3DwDpS8JmIbjuFhH+KGhrrP7ZixbIzEPG5yWx5H0ooFZ3uu95++zzlODYzs80O2TqjmZmTA303jleFv0nYfOKJJ5oG+nte9Ge7K2UrZuaBgd4fDTdCadY9dODA/zIz27atlVIupUwqnX368cffNwZRsdjGjRvn7Ny58/ez6eTNtp097HmyhyTgBg03qECBUb7hRAdHW7PoOuoddqsHiPt6en56wQUXWCENTShTGrDe2bHjvY6dSRnAcrTLo5Qc6Fs/joBlAQDs27fnOmZi5WSJtMO2nSHWiphV6uDB1g+NFFx6enqfNYBlMtwzqXTyrddeO9uf3R5goopKo1jzefnll0/s7e16wACJvzayNGDpYRU9l0pjGD1gudUEboiRVXd392Uj+c1DH1YoE+Z0F8z9DGCDR7xu7BmB8lQv54nGyvFuCrARUb366stnzZu34K8BXOcPu6YbaSbct6/1G4sWLXnMy2Sn4WhXt6+9vSkeizWZzG9jYmWz2cEXX3ihr4y5wyYaWW6YFABTw3j22We/09Q060/b29s/pZR92HXSo/bTTg91jJd3mI+FP6sqf5eQ4FYZCAABsqG+4V87OjqaTQehcIqEMuWSR/e8+eY8pTKdOQ3Ly4FSjr1/++bNs8cjcfTAgX2fsO3M4XzulSKtHYeZubOz/T99pIA4XI1x9/btF9tZO+1Sqzhk2x5TQU/vi1dffUnDWEc+vZ4WAACw+cUXP2Jn7Q5Xu8tQQU3kGGa6j8VgV89jMuapZsXM3Nvb+7nhalmhhhXKhMn+rq4+ZjroduJyY/9aa0bA+YtPPvl9HmiIsSCq27Xrd4vTyb718+fN+XEkEltApLXHFI9CWJZtpx/t6xv4BwNUw3T+IjNjPJFYHIlG4l53HBBuQ1oGFNt+8pOH+03qwxhqKm4zI2brzHPPfXTHzh2rbTu7T0oLXGCYAvzvFdRsnwbHUsLHr7/++shktLwPJZSqtJLBwb7vMTM72lGaiLWXCa3s9MbRalhm25aWlrpMqv8xl/4lo5STUcYf4zh25tChQ99YvXp1dKTHM9fSceTod919OtotQVHEzNzWdvBPx5Mm2O+b6+g4chlp7dbtaZvGupZwzDQsl76RNRGzo0hrRUo5ev/+veN+r0IJZVRF0Fq5PC6OskmxW09oZ9Ptzz33yNzRlG6Y7R555JHaZLL3Ob/j2M6memw7vXnv7p3X+kPtIz3GAw88sCiVTO5yS42UNk0nbNs+umfPnhMmom7OcOonB3p/6HFrabdBhmbSlAeIgDKbEiypVTOZVstWWly6o0gbB7xmZh4c6HvaV8MZalmhTB0/FiLCrV+8NZFOJp9mZrYdWyt2WGlbMzN1dXV8c7RvWwMoL7300u8lk4P3KTv78+7ezht+u+lXZ3z5y1+uLW4GMcJCauzt7brHNMvwUSLrZDJ530QV+ZpreP7552em04PPmppGfypDubrAaqOBlaSqdczwEf5pZWutFPW0t38xLIwOZcpqWfveeefPtdJaKYeUsslxsuS297L733z11Q+Np4kwSpPTNcOOHLpaa02eZuXxmbspGt3d3X/haW9ywjVX7WQ844uqKWQuxQQxFhqWfz/G6Z4vjvbamHl5cJnk4KOu0ouhlhXKlIsW4re//e3GZDL1muv3sbVSNjtO1s1hSidbt259/Rx3/c2RUWhCwpcWMKpeed4+LACA37368lnZTLrVNcGUdvmv3Ghnf3//qxs3bpwzWkaCkTTb+O4NN8RSHm0zs9KFbKDDy6karlSVh+WNnIbl0lKT24jD6evo6FhVJm8tlFAmV8vq7Oz8oj/rnEix4/Gop1KDb+3fv/v0YjNsMptpAABs3rz54lQqucfzW5HWmpVSpJQi27aze/bs+aPJMG18BIXrTcOPwhQHGhdOrFLAVSohNf/ZR/jnJQ+nUoP/HjrfQ5mqzSnwxz/+cW1qcOD/DD+WiWoZ0MpmUgc6Oo5c/YMf/CACeSe5MMR6Pu1pTMfatWuF6V5szrm7u7uxs7PzrzKZTIe/8anj5BuItre33wRj3EBjuC+B/fv3n27bmd7C5hZ6ygKWYZ1lZrLt7JHt2/ctC31ZoUzZRNJf/OIX9Zl08jk/qZ/Xqp7yaQiZZ7q72y+djPM899xzE11d7au1VrvM+Zh6QS8i6PpgMpnNGzdubBhp5HEsQSubTv3M01wVsdtYY7SANSapDcQc3N06HzHs6Oi4vRJghQ6uUCbNNEREajtw4JyZc2f/KhqNz7VVlqSUwku1JGAGKSOClKPTmfQvB3r6NhI7O379yMZ2SFPKzmaVijoMABB1ormMRCcaZYBBsG0bAeqgthbAtiNo2zbWeMe2LQcBACzH/VepCDOzWLJ8ecOSpYtmL19xyrl19Q1/LC15lpQRoZRDQkhEACSX8I8sS4pUKrXtyJEjn1y+fPkrk9np2CtDoq6uritnzmi6X5NiAEKBFnBALm61CaYeCFfF/JBrQuH7nAcaBFMnxFjI5UVELISFg4OD7/zkJw988HOfu3ZfqXsZAlYokw5aL7747B+cccZZ90Ui0SWKHI0uHQySJkAAQkQhZAQAALSdTTqkupEgi4iaALzXMeb6qSMig2BgzQiIgAIBCNCbtwjEqJlRIAATI6OXhE2MQmItopwVjcVj7mTSwMwkhBQAAFprRiG0FMLq7+9/8p577vnkjTfeuN901YFJ7Li9fv16amlpmXnF5Zc+F4kmTtUqy4gSc519xhGwSoFXYTUpAwJ6gBXAiIgCDx8+cO3ChSfc61EC6XCWhDI1Ux327VuplNrvGV7sOFntOFlSymalHRNN9HjYx1+01lpprbXW5CVU5moFmZnT6fQrb7/99slTxVHsJ9NLZ1MPubFCW7lJmrpgTEa2e6Vjm0jrkSOHbymXfhI6t0KZ7IlGzCyXLl369jvvvHN5e/uRu9PpTJdlRYWXmKMROMfi4D30JcW1MKoTjx0iaJFb28YeezKwFkJgJBIR2Wz2aGdn5zefffbZS1auXLnT0xL1FAB+8DjxIZNKv+lpNehnBh1tL8Lx7YPoal2WFfno2rVrZwohwvrCUKa+pgUA8MILz7y/v7/314ZVIS9uDZqnAGmttfaSN7XWOtc22S/+5cUStH4+CFgYBctms/1Hjhy588EHHzy9XM/CqXAPOzqOXOMFMqiaKOF48F+V67pThi+LmJmOHj38Ca/AXIYUyaFMZU1LeFxRzwLA5a2trRc3NzdfCQArmfnkSCQy02NXQUOzUqorMQyzi3Hx38wMtm3vF0LsV0pt6ejo+OkJJ5zwsg8YeLIc7JV45mMxK+X3UxVrNhPdfaegK3TJYyMwEwGArKuruxwAfhbEdBECVihTCrTyvE+olixZ8igAPAoA0Nrauryurm4+ANSlUqkT4vH4wqampnoisizLEmT6dbk2HnR0dCAzIxENASQigkgkwnPmzCEA0EII6unpcTKZzKAQ4mBNTc0RROzt7u5uXbZs2ZHiTP0pCFRFgCRs01XHdYCXB6uRAlgxCPkd9JVAstiZ760uADRHo/HLjx7dfxIi7i6OFoaAFcpU1bZyHRaEELRkyZI9ALBnknLG/BrVVG6awAAATz31bNfHPvbRQcuy6jzLDCfCd1UK+IIijYVgZZYjak1kWZF6y4pfBAC7izMZQsAKZaqCVi5ZxwdeE+qEXbduHXvnoY8lKuq2trZ9zHQYQJwMoHMNE8fTFKwEiNWYpYgInqbMNTU1FwHAXcUviBCwQjmmwCuUyiKlHCTi5ET6rcppV6VMwqDu0p4qiFrrRWvXro0KIWx/jluY1hBKKNNMtNYZAB4ci860QekIQa3qS6VNlGt24fd3IQoAEIAoEQAgHqs5/TN/+ZfLvXUwzMMKJZRpKp/5zGccAGjzkGFM86hKmX7BHXtKd+cpcxwkIhZSzugcGDi3uCInBKxQQplGprNJtnSydtd41t6VAiTz2WvKkRvDFEJEaJ4//yLvEigErFBCmaa4BQDQ3z/Y7c8XGC+AKqVljVTD8l9DY9OMC3a+sXMhIrLXtzIErFBCmY7CyHYp8KgEJmOdaFrNMQLaqAECzBUxOhkAYN26daGGFUoo01UiMuJU448KAo6xjigGOe2r8GORjFjx2XPnvw/C4udQQpnm4rGKCTHy4ufxSjZ1684r2YTusSPRyB946Q0EEESUE0oooUwfodFpWGOhbY2EMUJ40BSLRE++8sor6435GiaOhhLKtFSwDF5xTluBKtMRKhcqV5fJXm4/waDI+TgBsqsmIkVqazEWmoShhBLKmGhDw4kKlt4f5wYDAxGh1gpQ4EyA6Ik5Io3wJwollGlpCeJIwWWEqQij8okVgCMjICIyaSVlJD6jsWmlWS00CUMJZRqKrGA8FZfWDJd2ppLmVWnb8oDoAqZJOI3E4isMDoeAFUoox6HZVw54JoPwj7kwx9X0oQQAiEQiF69du1YgYghYoYQCxx8dddXLh+PDqrSf4Ry36PvZzc3NcQBIhT6sUEKB4ySfYUKaSYx0v0OPI6RAL3I45+yzzz4dIIwShhLK9NSi3ETLMZ3gfqAabq1gsbZVlSlKjECaLCuaOOWUk04KASuUUKavgoVjqWeNN8VyHs8MN5b7WXsL+nv65wKEjKOhhALTuTRnRF2ai0BqrMHKHHOoc99/LARindOpEnV1Z4caViihTGOrcDSaUznzbyw775Tajz+tAQAgHo8vuuCCC6wQsEIJJRSYiOjjSEDLVzBtzZ07NxKahKGEAtOPwG+8ooQTBW4mDcKn6TV84AMfmBECViihTEMhEhOqLY2Xn8tQPjPzPMuyFoUmYSihTEOxLMHTzNxsSCQSTSFghRLKtJTpBViIiJFIJCx+DiWU6SmaDOMo89SqXxyOyWkihdFoFD70oQ+FjKOhhDI9TcKYDqK8mwq+KZ9/CqqhU/ZtE/JhhRLKdJQjR44c0FprEzUcryTQsUxdKANu7DjOwOOPP94dAlYoocD0q3resWPH01rrVg+kaCzAaqSNLKom7gv4nl1EQ0R8a9OmTa+HP28oocC0S+AUAABdXV2fZmbWWjtKKSIiJiIuFvN90PAvLyflti+1nta6YJ3iZVprxczKtu2+zZs3XzyenaxDCSWUyQMsBAB48skn5fnnn/9YNBr9AACAVkqjq85gfupzzilfqOigW92DhuFlJJVB6G+KwQAAmhmlQCZ21xGI7lIBQHkLlgEAhXRdVh0dHTfOnTv3uy0tLTL8dUMJZRqD1ssvv7y4s7Pz3+ys3cHHmGTT2R0HDhz4lwsuuCDOzMjMGGpYoYQC05cK2Ti1X3vttd9buXLlFXYmey4gzna70wAjIAOw0aKwoLwH0VAosNfb1F2LWOTVMXbVIQZ212NARCrgvzIqEyIDIBUcwzsyMzEwagR20JJHlK1eue1fbvvp+lvXt/uv6f8H3/pwUmpR6eMAAAAASUVORK5CYII=",
    knife:
      "data:image/png;base64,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",
  };
  for (const k in GUN_PNG) {
    const im = new Image();
    im.src = GUN_PNG[k];
    HUD_IMG["g_" + k] = im;
    window.HUD_ART["g_" + k] = im;
  }

  function rgSkillHUD(t) {
    const W = winW,
      H = winH,
      hz = baseZoom * RG_HUD_SCALE,
      VW = W / hz,
      VH = H / hz,
      S = SKILLS[meta.skill],
      p = R.p;
    if (!p || R.dead) return;
    ctx.setTransform(dpr * hz, 0, 0, dpr * hz, 0, 0);
    const sz = 46,
      gap = 8,
      y = VH - sz - 26,
      sword = isMelee(p);
    const rr = (x, y, s) => {
      ctx.beginPath();
      ctx.rect(x, y, s, s);
    };
    // one icon slot: k = ready fraction (1 = ready), on = highlighted, num = small corner number
    const slot = (x, y, s, ic, col, k, lbl, on, num, numCol, bare) => {
      const im = HUD_IMG[ic];
      if (bare) {
        // no box: just icon + label
        if (im && im.complete && im.naturalWidth) {
          const m = s * 0.8,
            r = Math.min(m / im.naturalWidth, m / im.naturalHeight);
          ctx.globalAlpha = on ? 1 : 0.75;
          ctx.drawImage(
            im,
            x + s / 2 - (im.naturalWidth * r) / 2,
            y + s / 2 - (im.naturalHeight * r) / 2,
            im.naturalWidth * r,
            im.naturalHeight * r,
          );
          ctx.globalAlpha = 1;
        }
        if (lbl)
          T(
            lbl,
            x + s / 2,
            y + s + 4,
            "700 10px system-ui, sans-serif",
            on ? "#fff" : MUTc,
            "center",
          );
        return;
      }
      ctx.save();
      rr(x, y, s);
      ctx.fillStyle = "rgba(12,14,20,0.8)";
      ctx.fill();
      ctx.clip();
      if (im && im.complete && im.naturalWidth) {
        const m = s * 0.62,
          r = Math.min(m / im.naturalWidth, m / im.naturalHeight);
        ctx.globalAlpha = k >= 1 ? 1 : 0.55;
        ctx.drawImage(
          im,
          x + s / 2 - (im.naturalWidth * r) / 2,
          y + s / 2 - (im.naturalHeight * r) / 2,
          im.naturalWidth * r,
          im.naturalHeight * r,
        );
        ctx.globalAlpha = 1;
      } else {
        ctx.font = Math.round(s * 0.5) + "px system-ui, sans-serif";
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.globalAlpha = k >= 1 ? 1 : 0.55;
        ctx.fillStyle = "#fff";
        ctx.fillText(ic, x + s / 2, y + s / 2 + 1);
        ctx.globalAlpha = 1;
      }
      if (k < 1) {
        ctx.fillStyle = "rgba(0,0,0,0.5)";
        ctx.fillRect(x, y, s, s * (1 - Math.max(0, k)));
      }
      ctx.restore();
      rr(x, y, s);
      ctx.lineWidth = on ? 2.5 : 1.5;
      ctx.strokeStyle = on ? "#ffffff" : col;
      ctx.globalAlpha = on ? 1 : 0.75;
      ctx.stroke();
      ctx.globalAlpha = 1;
      if (num !== undefined && num !== "")
        T(
          String(num),
          x + s - 5,
          y + s - 18,
          "800 14px system-ui, sans-serif",
          numCol || "#fff",
          "right",
        );
      if (lbl)
        T(
          lbl,
          x + s / 2,
          y + s + 4,
          "700 10px system-ui, sans-serif",
          MUTc,
          "center",
        );
    };
    let x = VW - 16 - sz;
    // weapon (M1)
    if (sword) {
      const SW = SWORDS[p.wid],
        k = 1 - Math.max(0, Math.min(1, p.shootCd / (SW.cd / R.st.rate)));
      slot(x, y, sz, "sword", SW.col, k, "LMB", false);
    } else {
      const W0 = GUNS[p.wid],
        low = p.mag <= p.magMax * 0.25,
        rl = p.reload > 0,
        k = rl ? 1 - p.reload / p.reloadMax : 1;
      slot(
        x,
        y,
        sz,
        gunKey(p.wid),
        W0.col,
        k,
        "LMB",
        low && !rl && Math.floor(t * 4) % 2 === 0,
        p.mag,
        p.mag === 0 ? "#ff6b6b" : low ? "#ffd166" : "#fff",
      );
    }
    // Q skill sits in the same row as LMB and Tab: same size, same baseline, label underneath
    if (S) {
      const rdy = !(R.skCd > 0),
        k = rdy ? 1 : 1 - R.skCd / R.skMax;
      x -= sz + gap;
      slot(x, y, sz, S.ic, S.col, k, "Q", false);
      if (!rdy)
        T(
          String(Math.ceil(R.skCd)),
          x + sz / 2,
          y + sz / 2,
          "800 18px system-ui, sans-serif",
          "#fff",
          "center",
          "middle",
        );
    }
    // sprint (swordsman only) and Tab (items)
    if (p.cls === "sword") {
      x -= sz + gap;
      slot(
        x,
        y,
        sz,
        "run",
        "#8b90a0",
        1,
        "Shift",
        !!keys["shift"],
        undefined,
        undefined,
        true,
      );
    }
    x -= sz + gap;
    slot(
      x,
      y,
      sz,
      "chest",
      "#8b90a0",
      1,
      "Tab",
      !!R.tab,
      undefined,
      undefined,
      true,
    );
    if (R.rush > 0)
      T(
        "OVERDRIVE " + R.rush.toFixed(1),
        VW / 2,
        VH * 0.72,
        "800 18px system-ui, sans-serif",
        "#ffd166",
        "center",
      );
    if (R.freeze > 0)
      T(
        "TIME STOPPED " + R.freeze.toFixed(1),
        VW / 2,
        VH * 0.72,
        "800 18px system-ui, sans-serif",
        "#c77dff",
        "center",
      );
  }
  // ---- Top Down Dungeon Pack tiles (Screaming Brain Studios, CC0) ----
  const DTEX = [
    {
      f: "data:image/webp;base64,UklGRnAFAABXRUJQVlA4TGQFAAAv/8FfEL+goI0kJcf3TP6Nog6FbRspx3fP//tvilLcNpKyeMz3vP6bRM1/rLmaR0gfc2CuAMD/IiZLpCLeAElIHoAAAPdZtSsEgcT2Vn0qYa+NhtAYazJIkCQ5Cpz1fex94v9/1UZglUagCE3QHdF/SWwbSZKk+Pbh8FyFytz0ZlW/biR9lfTD9m9Jt7trrUmb9d32Wkc93T9sf5X02fZ320+23yR92F5211qTbb9JerK93TfvW72+y7rLX7d4vrfh2/zPJ0m/JN3bfkLqp+36Wu9tS9I3SRtUqW3+6RutDarU/33dYvpe37d8wBfbj5Kebb8h9SDp3XZdrc+272z/sP2XV0kchb6x+sut7Ta+bjF9X/uWN9joG6kXSevzGYxvPIW+seJ1l79v+ux77mCRxHJruwyjm0WSeN1l3/rs+/Uf43/eMQfwZJvFtjn4eZflvlnf2vi6xfY957BIYrm1zXJrm2WRxOsu+9Zn3+dxxn/ccf5n/J923cj4zzvKGezPbWCIv+7yg6Q3tL7YvrPNrTvJ6+Z9zw0su2s/9XTvp75uru81/59b8bq7XKxy7kQ93eXcCV4343s+4KftB0kv1er77lK1epD00/Z32+W+6+vm+nZTdSPpk6Qvtutp/WJbkm4k8bp53+d/ysd99XKL9z8kZm50bN/ayJ1mcr/byg2f82l33ClmbnRs39rIneZzv3ndOYBXSQzbuccxc6Nj+9ZG7jSf+83rnv9pK3finOVm8L7xuud/2lp38pytm8n7xuu+/mP8zzvO5cRfd/L4183kdbO+5xwWSWXOWW4G7xuvex5n/Mcd53/G/2nXjYz/vKP5n3XuMbvvpLVWZt1FPve5/7nZ/Nc9f8DkHu/fdyKTm8znPvc/N5v/ujN95wI2co/xgnKTkTqW3Ozy170B35GazMGq3rHKvn+fEV83kxu9P7c6jm/lh/zBi/ctF1Bn3kZ/dPP/77Z481bao75vOYH18Uifdfdj3+WxeZWU9+BzK3InkhRfd//XreThfbv+Y/zPO+YAbNu2j1n3ccw7zjkskuLr7n9uBQ/v2zzO+I87zv+M/9OuGxn/eUe5AD63Oea60ccPn1udC4iT27wfpm/Gt/0wupm+24LPrU4AFIvPbeZ7gLTitZHbjBeTO83D51bnANbHWnH2bV4+bovfN7/vdcC3zeLHncq+Mften/+JP+4Uv29+3+v1x73ag7/u9zmARRLLrW2O+H3z+15f+xYX/rrfz//wvh2/7vis++bmveYOJOn86Y7Nre3rP8b/vOP8D7/u5HnQHRvbzjksks6f7tjc2p7HGf9xx/mf8X/adSPjP+8o/9DWutcx4ffNnotgcpd53W3lXsf0jd83Ow+Te50MCF9t5V4H9QAvHj73ev6nnNvM5D63te/zOH2Xj7vY3Om4971+/3Ez43suIMa4zzb9v+71/H2vjzdulhO4tc3Qhu7+X/d6/r7Xt5PbnTfoy74P++x7W7pzDv3f99GxrLsZ0/frP8b/vOM8Ttx1p/qx75O4vvdDd96g//s+PJbcjZi+z+OM/7jj/M/4P+26kfGfdzT/09a6x/y608fsO6+bv+73uYA4udH7idN3mfi+87r5634//1PObY6Z1Rx/3+fxfWeyrtu67vfzPzFzj/c/JE7f5YfE9z2g7s2a/zn/407xdOcD4u8bPf660/F9b0d33mD8cifyB+dv3cn+677+Y/zPO87/jOO6k3mD85c70X/d8zjjP+44/zP+T7tuZPznHc3/lNddZtaN5HWX4ftm4PeNzt83+/K61/kHZt/n/f/c6/H7Rufvm33M3OtcAP+5zev8514vbPVl3+zTPwI=",
      w: "data:image/webp;base64,UklGRtAEAABXRUJQVlA4TMQEAAAv/8FfEEegqG0jNnn7CJzutxBUSQAgaBKnEvUCEUWNJKmx/aIC3sP5DwJQeTupDjfZ0tGvwX34AxIi2QorKxaw8C3EAhaeBSxcC7H9QsJlLpD9lbNbFdF/SGzbSJKU7x5K9qqpaU/1frctDa1qnZuVkusxQdG5bGdx68+nfy6fT0qvP5c6UJkRp6u1NepOy6RasZ6qIzVjc0lnMa+2lT+Xq5kGOJ1QlUKc7t4+bS/mXaFelePgfY+bi8LhfxcUyLnqQnU173cq5Qv1EihnFVhfqBXzUgl5aHF4VzEQs9pnhJe3C+yZvPWguaFqWUfua0R0EfGVNet3qr83sRcuRXDtt8fgbhGP793jQdd4KRGvuq6iXiqltU4y61l3Ea8K81IAz7juKo3a91J6aNnsu8e+f6FemmG/VTXwHUbQ14Fjgavuq/Y71X1X6qVR+vZL28+7EK/aJ/V6/3m+ddeV7Fbb5QvxqjAvnXAcLf6ddX2/q0HL4erU4jgi8Kz7HCjXTvq4T5V66QNv3zLuTe6eZr637/UEuUt1wHPXc1h7z7lEe8bAJ/N2M8dcSe75usJiuWbmdRzX6yYGPK5rFJ1LzNyo13G8/4zPXfDc5Bz7Oiz3wefGvf4CUgp/3SWWa+a56fnhc5MIsHKOSEUysxWgfSuEnCnMaQ147jviO4OZK4BzHsPKLCI3vcJ1XWZj+1YAdI8lZ5pr5rnpFYjt+/590jJQADT3nDPNNfPc9ArQvvVBb265Nwu9775TT256Pfy5xfetAErZh1UpEbnp2YmYG8+VKgC617rvLNcckZteAdq3QqC5R5qLjMhNr8DovhVASuNIaRWOo49W8oJBc+UCIKSeLtc9uu8XngWLnns+Ppcd/52hNmLOPR+dy6adx+Sy1UXEvsnox2URfdPchcYw68fs9wsRuWyFQ3OhCqO1S9pjMp4oT3GweM1PRC5b3UTkstVL/HVXPblMdePnsvVORC5b3UTkshUOzYUqnJS0x/S57AlKDfi5aD83PYH3hLXh4qlsTVDXNP6p7P3rovHeZiwVXXugZhwzmrl494l4XEMfF83gHXFfxvRc5wjoudHq4P66Z4Qo798d8HPd9Q0/11k98J1Tz6InaT2Dd4Y1A/S+8QXAA1bGxZ93oddtKJCcvdn2eNDcNH8Tvw/FQnPT6uIJvi78DNj4dacameG+7DnefaNrFpqblg8PV+xc51H7znok4r7sx8PuG19xrJi7pLn19x9+LvoC56YPr/G57m17//Fy0T25aeo1/rrsiNw194rIdRPzaqYBWnPz9yV8r/ly2aNzlxXeN81daACzfsz4uanPgNnvBuh94+uZ6FOXVYC3a+mZcK8ZyMPLm0s0OQuA4TWe1XPbZgokZ2828R68S5bbLkXhsNy2BFmg6H3j6w+eu+ZeIaAqRd/Q3HbO7z8/4bqL3Te+AonIXXOvsaT09vM/cG78tr3/RJ+rvn7uOn4u/HUZFED0uepz5q5pspp70bkohNH7JvPmLpyzVmCxvjTC6N+bT4eZQuHnqvP/616/8HOVuZeCiN8FbZs+AXQuEmFwPcLrLsDSKHSPhXvpF36uOvfSL/x/vPa99Mw+vPQL/13LvfQLP1eZe/315CfIXcuHDQ==",
      fl: [
        5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0,
        11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6, 5, 6, 14, 8, 14, 23, 5,
        6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15,
        34, 15, 20, 5, 9, 5, 9, 10, 4, 10, 44, 5, 9, 5, 9, 10, 4, 10, 44, 1, 12,
        1, 12, 3, 7, 3, 40, 1, 12, 1, 12, 36, 32, 36, 27, 5, 9, 5, 9, 10, 4, 10,
        44, 5, 9, 5, 9, 10, 4, 10, 44, 31, 35, 31, 35, 37, 33, 37, 38, 31, 35,
        31, 35, 28, 19, 28, 25, 5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8,
        14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6,
        5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0,
        42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39,
        5, 39, 10, 45, 10, 29, 1, 43, 1, 43, 3, 41, 3, 18, 1, 43, 1, 43, 36, 46,
        36, 17, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39, 5, 39, 10, 45, 10, 29, 31,
        21, 31, 21, 37, 26, 37, 16, 31, 21, 31, 21, 28, 24, 28, 47,
      ],
      wl: [
        5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0,
        11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6, 5, 6, 14, 8, 14, 23, 5,
        6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15,
        34, 15, 20, 5, 9, 5, 9, 10, 4, 10, 44, 5, 9, 5, 9, 10, 4, 10, 44, 1, 12,
        1, 12, 3, 7, 3, 40, 1, 12, 1, 12, 36, 32, 36, 27, 5, 9, 5, 9, 10, 4, 10,
        44, 5, 9, 5, 9, 10, 4, 10, 44, 31, 35, 31, 35, 37, 33, 37, 38, 31, 35,
        31, 35, 28, 19, 28, 25, 5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8,
        14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6,
        5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0,
        42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39,
        5, 39, 10, 45, 10, 29, 1, 43, 1, 43, 3, 41, 3, 18, 1, 43, 1, 43, 36, 46,
        36, 17, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39, 5, 39, 10, 45, 10, 29, 31,
        21, 31, 21, 37, 26, 37, 16, 31, 21, 31, 21, 28, 24, 28, 22,
      ],
      ft: "#b4bccf",
      wt: "#c4c8d6",
    },
    {
      f: "data:image/webp;base64,UklGRnAFAABXRUJQVlA4TGMFAAAv/8FfEL+goI0kJcf3TP6Nog6FbRspx3fP//tvilLcNpKyeMz3vP6bRM1/rLmaR0gfc2CuAMD/IiZLpCLeAElIHoAAAPdZtSsEgcT2Vn0qYa+NhtAYazJIkCQ5Cpz1fex94v9/1UZglUagCE3QHdF/SWwbSZKk+HYDDs9VqMxNbxT6dSPpq6Qftn9Lut1da03arO+21zrq6f5h+6ukz7a/236y/Sbpw/ayu9aabPtN0pPt7b553+r1XdZd/rrF870N3+Z/Pkn6Jene9hNSP23X13pvW5K+SdqgSm3zT99obVCl/u/rFtP3+r7lA77YfpT0bPsNqQdJ77bran22fWf7h+2/vEriKPSN1V9ubbfxdYvp+9q3vMFG30i9SFrfz2B84yn0jRWvu/x902ffcweLJJZb22UY3SySxOsu+9Zn36//GP/7jjmAJ9ssts3B77ss98361sbXLbbvOYdFEsutbZZb2yyLJF532bc++z6PM/7rjvM/4/+260bGf99RzmB/bgND/HOXHyS9ofXF9p1t7txJXjfve25g2V37qad7P/V1c32v+f/citfd5WKVcyfq6S7nTvC6Gd/zAT9tP0h6qVbfd5eq1YOkn7a/2y73XV8317ebqhtJnyR9sV1P6xfbknQjidfN+z7/U77uq5dbvP8lMXOjY/vWRu40k/vdVm74nE+7604xc6Nj+9ZG7jSf+83rzgG8SmLYzj2OmRsd27c2cqf53G9e9/xPW7kT5yw3g/eN1z3/09a5k+fs3EzeN1739R/jf99xLif+uZPHf24mr5v1PeewSCpzznIzeN943fM447/uOP8z/m+7bmT89x3N/6xzj9m5k9ZamXMX+dzn/udm81/3/AGTe7x/7kQmN5nPfe5/bjb/dWf6zgVs5B7jBeUmI3Usudnlr3sDviM1mYNVvWuVff8+I75uJjd6f251HN/KL/mDF+9bLqDOvo3+6Ob/323x9q20R33fcgLr65E+6+7H3OWxeZWU9+BzK3InkhRfd//PreThfbv+Y/zvO+YAbNu2j1n3cew7zjkskuLr7n9uBQ/v2zzO+K87zv+M/9uuGxn/fUe5AD63Oea50ccPn1udC4iT27wfpm/Gt/0wupm+24LPrU4AFIvPbeZ7gLTitZHbjBeTO83D51bnANbXWnHmNi9ft8Xvm597HfBts/h1p7JvzNzr8z/x153i983PvV5/3as9+Od+nwNYJLHc2uaI3zc/9/rat7jwz/1+/of37fh1x2fdN7fvNXcgSedPd2xubV//Mf73Hed/+HMnz4Pu2Nh2zmGRdP50x+bW9jzO+K87zv+M/9uuGxn/fUf5h7bOvY4JPzd7LoLJXeZ1t5V7HdM3fm52Hib3OhkQvtrKvQ7qAV48fO71/E85t5nJfW5r7vM4fZevu/jc6Zi51ft1M77nAmKs+2zT/+deHy+3ugyzbpgTuLXN0Ibu/j/3+nZyqznWuvMG/Z/7ML7v8XXnD/o/99GxnLsZ0/frP8b/vuM8Ttxzp/ox90lc3/uhO2/Q/7kPjyV3I6bv8zjjv+44/zP+b7tuZPz3Hc399GFutDLH63sbffPP/X7+J2Zu837i9L2fPudm88/9fv6nnNscM6s5/tznZd/7nJvNP/f7+R8mt3n/dRefOx2n7/JLYvsetO/Nmv859+tOMfvOB8SfGz3+udOxfW+r77zBWORO5BzO37mT/dd9/cf433ec/xnHcyfzBucvd6L/uudxxn/dcf5n/N923cj47zua/ymfe8yfm8yfO833zcDPjc7rZvhdrFwCk5vc/8+9Hj83Oq+7TJznbp8L4D+3eZ3/3Os1VzGf+z2fgT39IwA=",
      w: "data:image/webp;base64,UklGRtAEAABXRUJQVlA4TMQEAAAv/8FfEEegqG0jNnn7CJzutxBUSQAgaBKnEvUCEUWNJKmx/aIC3sP5DwJQeTupDjfZ0tGvwX34AxIi2QorKxaw8C3EAhaeBSxcC7H9QsJlLpD9lbNbFdF/SGzbSJKU7x5K9qqpaU/1frctDa1qnZuVkusxQdG5bGdx68+nfy6fT0qvP5c6UJkRp6u1NepOy6RasZ6qIzVjc0lnMa+2lT+Xq5kGOJ1QlUKc7t4+bS/mXaFelePgfY+bi8LhfxcUyLnqQnU173cq5Qv1EihnFVhfqBXzUgl5aHF4VzEQs9pnhJe3C+yZvPWguaFqWUfua0R0EfGVNet3qr83sRcuRXDtt8fgbhGP793jQdd4KRGvuq6iXiqltU4y61l3Ea8K81IAz7juKo3a91J6aNnsu8e+f6FemmG/VTXwHUbQ14Fjgavuq/Y71X1X6qVR+vZL28+7EK/aJ/V6/3m+ddeV7Fbb5QvxqjAvnXAcLf6ddX2/q0HL4erU4jgi8Kz7HCjXTvq4T5V66QNv3zLuTe6eZr637/UEuUt1wHPXc1h7z7lEe8bAJ/N2M8dcSe75usJiuWbmdRzX6yYGPK5rFJ1LzNyo13G8/4zPXfDc5Bz7Oiz3wefGvf4CUgp/3SWWa+a56fnhc5MIsHKOSEUysxWgfSuEnCnMaQ147jviO4OZK4BzHsPKLCI3vcJ1XWZj+1YAdI8lZ5pr5rnpFYjt+/590jJQADT3nDPNNfPc9ArQvvVBb265Nwu9775TT256Pfy5xfetAErZh1UpEbnp2YmYG8+VKgC617rvLNcckZteAdq3QqC5R5qLjMhNr8DovhVASuNIaRWOo49W8oJBc+UCIKSeLtc9uu8XngWLnns+Ppcd/52hNmLOPR+dy6adx+Sy1UXEvsnox2URfdPchcYw68fs9wsRuWyFQ3OhCqO1S9pjMp4oT3GweM1PRC5b3UTkstVL/HVXPblMdePnsvVORC5b3UTkshUOzYUqnJS0x/S57AlKDfi5aD83PYH3hLXh4qlsTVDXNP6p7P3rovHeZiwVXXugZhwzmrl494l4XEMfF83gHXFfxvRc5wjoudHq4P66Z4Qo798d8HPd9Q0/11k98J1Tz6InaT2Dd4Y1A/S+8QXAA1bGxZ93oddtKJCcvdn2eNDcNH8Tvw/FQnPT6uIJvi78DNj4dacameG+7DnefaNrFpqblg8PV+xc51H7znok4r7sx8PuG19xrJi7pLn19x9+LvoC56YPr/G57m17//Fy0T25aeo1/rrsiNw194rIdRPzaqYBWnPz9yV8r/ly2aNzlxXeN81daACzfsz4uanPgNnvBuh94+uZ6FOXVYC3a+mZcK8ZyMPLm0s0OQuA4TWe1XPbZgokZ2828R68S5bbLkXhsNy2BFmg6H3j6w+eu+ZeIaAqRd/Q3HbO7z8/4bqL3Te+AonIXXOvsaT09vM/cG78tr3/RJ+rvn7uOn4u/HUZFED0uepz5q5pspp70bkohNH7JvPmLpyzVmCxvjTC6N+bT4eZQuHnqvP/616/8HOVuZeCiN8FbZs+AXQuEmFwPcLrLsDSKHSPhXvpF36uOvfSL/x/vPa99Mw+vPQL/13LvfQLP1eZe/315CfIXcuHDQ==",
      fl: [
        5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0,
        11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6, 5, 6, 14, 8, 14, 23, 5,
        6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15,
        34, 15, 20, 5, 9, 5, 9, 10, 4, 10, 44, 5, 9, 5, 9, 10, 4, 10, 44, 1, 12,
        1, 12, 3, 7, 3, 40, 1, 12, 1, 12, 36, 32, 36, 27, 5, 9, 5, 9, 10, 4, 10,
        44, 5, 9, 5, 9, 10, 4, 10, 44, 31, 35, 31, 35, 37, 33, 37, 46, 31, 35,
        31, 35, 28, 19, 28, 25, 5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8,
        14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6,
        5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0,
        42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39,
        5, 39, 10, 45, 10, 29, 1, 43, 1, 43, 3, 41, 3, 18, 1, 43, 1, 43, 36, 38,
        36, 17, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39, 5, 39, 10, 45, 10, 29, 31,
        21, 31, 21, 37, 26, 37, 16, 31, 21, 31, 21, 28, 24, 28, 47,
      ],
      wl: [
        5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0,
        11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6, 5, 6, 14, 8, 14, 23, 5,
        6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15,
        34, 15, 20, 5, 9, 5, 9, 10, 4, 10, 44, 5, 9, 5, 9, 10, 4, 10, 44, 1, 12,
        1, 12, 3, 7, 3, 40, 1, 12, 1, 12, 36, 32, 36, 27, 5, 9, 5, 9, 10, 4, 10,
        44, 5, 9, 5, 9, 10, 4, 10, 44, 31, 35, 31, 35, 37, 33, 37, 38, 31, 35,
        31, 35, 28, 19, 28, 25, 5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8,
        14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6,
        5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0,
        42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39,
        5, 39, 10, 45, 10, 29, 1, 43, 1, 43, 3, 41, 3, 18, 1, 43, 1, 43, 36, 46,
        36, 17, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39, 5, 39, 10, 45, 10, 29, 31,
        21, 31, 21, 37, 26, 37, 16, 31, 21, 31, 21, 28, 24, 28, 22,
      ],
      ft: "#d9b49a",
      wt: "#e0b8a4",
    },
    {
      f: "data:image/webp;base64,UklGRnAFAABXRUJQVlA4TGQFAAAv/8FfEL+goI0kJcf3TP6Nog6FbRspx3fP//tvilLcNpKyeMz3vP6bRM1/rLmaR0gfc2CuAMD/IiZLpCLeAElIHoAAAPdZtSsEgcT2Vn0qYa+NhtAYazJIkCQ5Cpz1fex94v9/1UZglUagCE3QHdF/SWwbSZKk+Pbh8FyFytz0ZlW/biR9lfTD9m9Jt7trrUmb9d32Wkc93T9sf5X02fZ320+23yR92F5211qTbb9JerK93TfvW72+y7rLX7d4vrfh2/zPJ0m/JN3bfkLqp+36Wu9tS9I3SRtUqW3+6RutDarU/33dYvpe37d8wBfbj5Kebb8h9SDp3XZdrc+272z/sP2XV0kchb6x+sut7Ta+bjF9X/uWN9joG6kXSevzGYxvPIW+seJ1l79v+ux77mCRxHJruwyjm0WSeN1l3/rs+/Uf43/eMQfwZJvFtjn4eZflvlnf2vi6xfY957BIYrm1zXJrm2WRxOsu+9Zn3+dxxn/ccf5n/J923cj4zzvKGezPbWCIv+7yg6Q3tL7YvrPNrTvJ6+Z9zw0su2s/9XTvp75uru81/59b8bq7XKxy7kQ93eXcCV4343s+4KftB0kv1er77lK1epD00/Z32+W+6+vm+nZTdSPpk6Qvtutp/WJbkm4k8bp53+d/ysd99XKL9z8kZm50bN/ayJ1mcr/byg2f82l33ClmbnRs39rIneZzv3ndOYBXSQzbuccxc6Nj+9ZG7jSf+83rnv9pK3finOVm8L7xuud/2lp38pytm8n7xuu+/mP8zzvO5cRfd/L4183kdbO+5xwWSWXOWW4G7xuvex5n/Mcd53/G/2nXjYz/vKP5n3XuMbvvpLVWZt1FPve5/7nZ/Nc9f8DkHu/fdyKTm8znPvc/N5v/ujN95wI2co/xgnKTkTqW3Ozy170B35GazMGq3rHKvn+fEV83kxu9P7c6jm/lh/zBi/ctF1Bn3kZ/dPP/77Z481bao75vOYH18Uifdfdj3+WxeZWU9+BzK3InkhRfd//XreThfbv+Y/zPO+YAbNu2j1n3ccw7zjkskuLr7n9uBQ/v2zzO+I87zv+M/9OuGxn/eUe5AD63Oea60ccPn1udC4iT27wfpm/Gt/0wupm+24LPrU4AFIvPbeZ7gLTitZHbjBeTO83D51bnANbHWnH2bV4+bovfN7/vdcC3zeLHncq+Mften/+JP+4Uv29+3+v1x73ag7/u9zmARRLLrW2O+H3z+15f+xYX/rrfz//wvh2/7vis++bmveYOJOn86Y7Nre3rP8b/vOP8D7/u5HnQHRvbzjksks6f7tjc2p7HGf9xx/mf8X/adSPjP+8o/9DWutcx4ffNnotgcpd53W3lXsf0jd83Ow+Te50MCF9t5V4H9QAvHj73ev6nnNvM5D63te/zOH2Xj7vY3Om4971+/3Ez43suIMa4zzb9v+71/H2vjzdulhO4tc3Qhu7+X/d6/r7Xt5PbnTfoy74P++x7W7pzDv3f99GxrLsZ0/frP8b/vOM8Ttx1p/qx75O4vvdDd96g//s+PJbcjZi+z+OM/7jj/M/4P+26kfGfdzT/09a6x/y608fsO6+bv+73uYA4udH7idN3mfi+87r5634//1PObY6Z1Rx/3+fxfWeyrtu67vfzPzFzj/c/JE7f5YfE9z2g7s2a/zn/407xdOcD4u8bPf660/F9b0d33mD8cifyB+dv3cn+677+Y/zPO87/jOO6k3mD85c70X/d8zjjP+44/zP+T7tuZPznHc3/lNddZtaN5HWX4ftm4PeNzt83+/K61/kHZt/n/f/c6/H7Rufvm33M3OtcAP+5zev8514vbPVl3+zTPwI=",
      w: "data:image/webp;base64,UklGRtAEAABXRUJQVlA4TMQEAAAv/8FfEEegqG0jNnn7CJzutxBUSQAgaBKnEvUCEUWNJKmx/aIC3sP5DwJQeTupDjfZ0tGvwX34AxIi2QorKxaw8C3EAhaeBSxcC7H9QsJlLpD9lbNbFdF/SGzbSJKU7x5K9qqpaU/1frctDa1qnZuVkusxQdG5bGdx68+nfy6fT0qvP5c6UJkRp6u1NepOy6RasZ6qIzVjc0lnMa+2lT+Xq5kGOJ1QlUKc7t4+bS/mXaFelePgfY+bi8LhfxcUyLnqQnU173cq5Qv1EihnFVhfqBXzUgl5aHF4VzEQs9pnhJe3C+yZvPWguaFqWUfua0R0EfGVNet3qr83sRcuRXDtt8fgbhGP793jQdd4KRGvuq6iXiqltU4y61l3Ea8K81IAz7juKo3a91J6aNnsu8e+f6FemmG/VTXwHUbQ14Fjgavuq/Y71X1X6qVR+vZL28+7EK/aJ/V6/3m+ddeV7Fbb5QvxqjAvnXAcLf6ddX2/q0HL4erU4jgi8Kz7HCjXTvq4T5V66QNv3zLuTe6eZr637/UEuUt1wHPXc1h7z7lEe8bAJ/N2M8dcSe75usJiuWbmdRzX6yYGPK5rFJ1LzNyo13G8/4zPXfDc5Bz7Oiz3wefGvf4CUgp/3SWWa+a56fnhc5MIsHKOSEUysxWgfSuEnCnMaQ147jviO4OZK4BzHsPKLCI3vcJ1XWZj+1YAdI8lZ5pr5rnpFYjt+/590jJQADT3nDPNNfPc9ArQvvVBb265Nwu9775TT256Pfy5xfetAErZh1UpEbnp2YmYG8+VKgC617rvLNcckZteAdq3QqC5R5qLjMhNr8DovhVASuNIaRWOo49W8oJBc+UCIKSeLtc9uu8XngWLnns+Ppcd/52hNmLOPR+dy6adx+Sy1UXEvsnox2URfdPchcYw68fs9wsRuWyFQ3OhCqO1S9pjMp4oT3GweM1PRC5b3UTkstVL/HVXPblMdePnsvVORC5b3UTkshUOzYUqnJS0x/S57AlKDfi5aD83PYH3hLXh4qlsTVDXNP6p7P3rovHeZiwVXXugZhwzmrl494l4XEMfF83gHXFfxvRc5wjoudHq4P66Z4Qo798d8HPd9Q0/11k98J1Tz6InaT2Dd4Y1A/S+8QXAA1bGxZ93oddtKJCcvdn2eNDcNH8Tvw/FQnPT6uIJvi78DNj4dacameG+7DnefaNrFpqblg8PV+xc51H7znok4r7sx8PuG19xrJi7pLn19x9+LvoC56YPr/G57m17//Fy0T25aeo1/rrsiNw194rIdRPzaqYBWnPz9yV8r/ly2aNzlxXeN81daACzfsz4uanPgNnvBuh94+uZ6FOXVYC3a+mZcK8ZyMPLm0s0OQuA4TWe1XPbZgokZ2828R68S5bbLkXhsNy2BFmg6H3j6w+eu+ZeIaAqRd/Q3HbO7z8/4bqL3Te+AonIXXOvsaT09vM/cG78tr3/RJ+rvn7uOn4u/HUZFED0uepz5q5pspp70bkohNH7JvPmLpyzVmCxvjTC6N+bT4eZQuHnqvP/616/8HOVuZeCiN8FbZs+AXQuEmFwPcLrLsDSKHSPhXvpF36uOvfSL/x/vPa99Mw+vPQL/13LvfQLP1eZe/315CfIXcuHDQ==",
      fl: [
        5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0,
        11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6, 5, 6, 14, 8, 14, 23, 5,
        6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15,
        34, 15, 20, 5, 9, 5, 9, 10, 4, 10, 44, 5, 9, 5, 9, 10, 4, 10, 44, 1, 12,
        1, 12, 3, 7, 3, 40, 1, 12, 1, 12, 36, 32, 36, 27, 5, 9, 5, 9, 10, 4, 10,
        44, 5, 9, 5, 9, 10, 4, 10, 44, 31, 35, 31, 35, 37, 33, 37, 38, 31, 35,
        31, 35, 28, 19, 28, 25, 5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8,
        14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6,
        5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0,
        42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39,
        5, 39, 10, 45, 10, 29, 1, 43, 1, 43, 3, 41, 3, 18, 1, 43, 1, 43, 36, 46,
        36, 17, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39, 5, 39, 10, 45, 10, 29, 31,
        21, 31, 21, 37, 26, 37, 16, 31, 21, 31, 21, 28, 24, 28, 47,
      ],
      wl: [
        5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0,
        11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6, 5, 6, 14, 8, 14, 23, 5,
        6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15,
        34, 15, 20, 5, 9, 5, 9, 10, 4, 10, 44, 5, 9, 5, 9, 10, 4, 10, 44, 1, 12,
        1, 12, 3, 7, 3, 40, 1, 12, 1, 12, 36, 32, 36, 27, 5, 9, 5, 9, 10, 4, 10,
        44, 5, 9, 5, 9, 10, 4, 10, 44, 31, 35, 31, 35, 37, 33, 37, 38, 31, 35,
        31, 35, 28, 19, 28, 25, 5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8,
        14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6,
        5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0,
        42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39,
        5, 39, 10, 45, 10, 29, 1, 43, 1, 43, 3, 41, 3, 18, 1, 43, 1, 43, 36, 46,
        36, 17, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39, 5, 39, 10, 45, 10, 29, 31,
        21, 31, 21, 37, 26, 37, 16, 31, 21, 31, 21, 28, 24, 28, 22,
      ],
      ft: "#b8d0b8",
      wt: "#c8d4b8",
    },
    {
      f: "data:image/webp;base64,UklGRnYFAABXRUJQVlA4TGoFAAAv/8FfEL+goI0kJcf3TP6Nog6FbRspx3fP//tvilLcNpKyeMz3vP6bRM1/rLmaR0gfc2CuAMD/IiZLpCLeAElIHoAAAPdZtSsEgcT2Vn0qYa+NhtAYazJIkCQ5jpCTcw9uzP+/CpaFSyOvIjTh7oj+S2LbRpAk5bsNON69u0ZXXXnTmNeTpDdJH2x/lnSprrUmbdZ722sd++n+YPtN0ovtP3iV++Z9+217qa61Jtsu6y5/3xjf39v+avunpP36/inpq+02fJv/eZb0SdLN9lekPtreX+vNtiS9k8TzT99obbBL/d/3jfF9g11qm/19ywe82v4i6Zvtn0jdJf2yva/Wb7avtj/Y5in0jdVfLrbb+L4xvv/lhySWi+28wUbfSH2XtH6ewfjGU+gbK143/3PDw/uWO1gksVxsx0aSeN0sF9u8bt638z/G/7ljDuCrbRbbjs1vtHjd/L5RXvfat5zDIonlYjs2iyReN8vFNq+b920eZ/zXHed/xv+y80bGf99RzqA+tyEm/LnLd0k/0Xq1fbXNnTvJ6+Z9zw0s1VXPfrrbhfHt/3IrflSXi1XOndhPdzl3gtfN+J4P+Gj7Lun7bvW+urRb3SV9tP3eNg/Tt5uqJ0nPkl5t76f11bYkPUnidfO+z/+Uv2T/3GIm93h73YXPjY7tWxu500zud1u54XM+fVl34nOjY/vWRu40n/vN684B/JDEcrHNwedGx/atjdxpPveb1z3/01buxDHnZrSVOxHT9/mfts6dPOZzM8vwumP6fv7H+D93nMuJf+7kMZ+b2da5k6zvOYdFUpljzs0ow+uO6fs8zvivO87/jP9l542M/76j+Z917jE7d9JaK3PuIp/73Na50zHhv+/5Ayb3uH7uRCY3mc99jp+bzfRdn1sRx/dcwEbuMV5QbjJS/cjN3u6b0V3+vjfgO1KTOVjtd69S9/8z4utmcqPrc6vj+NbW793C+5YL2GffRn908793W7x9K+2xv285gfX9SJ91H//c5Wvf8h58bkXuRJLi6+7/uZU8vG/nf4z/c8ccgG3b9jHrPo59xzmHRVJ83f3PreDhfZvHGf91x/mf8b/svJHx33eUC+Bzm2OeG3388LnVuYA4uc31MH0zvtXD6Gb6bgs+tzoBUCw+t5nvAdKK10ZuM14x527nc6tzAOt7rThzm5fv2+L3zc+9Dvi2Wfy6U9k3Zu71+Z/4607x++bnXt9/3as9+Pd+nwNYJLFcbHPE75ufe33tW1z4934//8P7dvy648PP/Zg7kKTHT3dsLrbP/xj/547zP/y5k4+D7tjYds5hkfT46Y7NxfY8zvivO87/jP9l542M/76j/ENb517HhJ+bPRfB5C7zutvKvY7pGz83Ow+Te50MCF9t5V4H9QAvHj73ev6nnNvM5D63Nfd5nL7L91187nTM3Op63YzvuYAY6z7b9P+918fLrS7DrBvmBC62GdrQ3f/3Xt9ObjXHWnfeoP9zH8b3Pb7u/EH/5z46lnM3Y/p+/sf4P3ecx4l77lQ/5j6J63s/dOcN+j/34bHkbsT0fR5n/Ncd53/G/7LzRsZ/39HcTx/mRitzvL630Tf/3u/nf2LmNtcTp+96+pybzb/3+/mfcm5zzKzm+HOf877Hn9udf+/38z9MbnP9fRefOx2n7/KXxPY9aN+bNf/z2K87xew7HxB/bvT4507H9r2tvvMGY5E7kXN4/M6d7L/u8z/G/7nj/M84njuZN3j8cif6r3seZ/zXHed/xv+y80bGf9/R/E/53GP+3GT+3Gm+bwZ+bnReN8PnYuUSmNzk/n/u9fi50XndZeK8d/tcAP+5zev8516vuYr53u/5DOzpHwE=",
      w: "data:image/webp;base64,UklGRswEAABXRUJQVlA4TMAEAAAv/8FfEEegqG0jNnn7CJzutxBUSQAgaBKnEvUCEUWNJKmx/aIC3sP5DwJQeTupDjfZ0tGvwX34AxBqawvb1AIWZiEWsBALWMBCbDck/Lz/h27Lt50T0X9ZkG23bXOe09t5cIMgXgHK5+uVQqtZ526lZHpMUHRcXmdx630fH5d9T+nx51IHqlqJ09W6dupOz6RZsZ6aIzVj45LOYl59K3tcrmYa4HRCVQpxunvb9L2Yd4N6NY6D9x03LgqHf15QIOesC9XVfNyplDfUS6GcvxnWG2rFvFRCDi0O78oHYtb69PCyVoEtk6ceNG6oetae6xoeXXi8Zmsdd2ofN7EXLkVw7XfE4G7hj+094kHneCkRrzavol4qpTdPqnVk3kW8GsxLAXzGeVfp1LaVMkLPZtsstu0N9dIM262age0QwVgHhgWutq467tTWXamXRhlbL+3f70K8Wp/U6/nn8827rmSz+i5viFeDeemE4+jxddb1z10Neg5Xpx7H4YFlPeZAuXYyxn1UqZc+sNYt/X7L3bNW29v2+gS5S3XAc9dzWFv3uXh7+sBH5ulmjnEluefrDIvlmpnXcVyvmwi4XdcpOi4+40a9juP5Jz53wXOTc6zrsNwHHzfu9R+QUvjjLrFcM89Nzw8fN4kAK2ePVCQzWwHat0LImcKc1oDnvj3eMpi5AjjHI6xq9chNr3BdV62xfSsAusaSM80189z0Cvj2fX876RkoAJp7zpnmmnluegVo3/pgNLc8moXeNttpJDe9Hva4+fetAErZwqoUj9z07HiMG8+VKgC61rptLNfskZteAdq3QqC5R5qL9MhNr0B03wogpThSWoXjGKOXvGDQXLkAcKlPl+uO7lsD7HtcLnrfbU/el+0dn8v2f8tQA/19yf3nRb3ks29fI97xuWzWuU8u+/kn9naRBx7rJmv0TXKhCmD+j3tWX7b33xc8ctkKh+ZCFUB31dOt4tZJR0zi8fIUB4vXGtTKHrlB3XjkstWL/3VXI7lMdWPnsvWORy5b3XjkshUOzYUqnJS0x/S57AlKDdi5aDuXPYH3hPXCxVPZamAkF81z2fHetbJUdOuBmnH4ufGffTxu19DbRTN4e5zLmO7r7AHdN1od3B/3jODl/bcDvq+7vuH7OqsHvnKaEs1lz+CdYc0APTe+APiAlXHx+13odRsKJGdrbEc8aG6a/xa7D8VCc9Pq4hO8XvgesP7zTjUyw7nsOda50TULzU3Lhw9XbF/nqHVnPeJxLvt42LnxFceKuUuaW1cAr/Cy7tXwv5LiE+Su9UP0ddkeuWvu5ZG7JubtO/ohOpcdnbtsROcu/sNDz42vcNiuyxokB1c0OeuPFe53oefG1x8juUt/Dw7LbZeicFhuWwF8h/Muem58/cFz19zLBVSlKByW2875+ec7nHexc+MrEI/cNfeKJSUFEb1v+ifIXT7/xO+rvn7umv6/8vHXiwKI31d9htw1TVZzL2vc7HFRAPOvm0yRu4Dl/bzOrb40QvTHzc9ArePUqlD4vur8ed3rF76vMvdSEP6roH3TT8DIuPVNJEJwTUFw8U41Cl1j4V76he+rzr30C3+O17aXntnCS7/wj7XcS7/wfZW51/9f1s9dy4cX",
      fl: [
        5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 6, 13, 6, 0,
        11, 0, 42, 13, 6, 13, 6, 15, 34, 15, 20, 5, 6, 5, 6, 14, 8, 14, 23, 5,
        6, 5, 6, 14, 8, 14, 23, 13, 6, 13, 6, 0, 11, 0, 42, 13, 6, 13, 6, 15,
        34, 15, 20, 5, 9, 5, 9, 10, 4, 10, 44, 5, 9, 5, 9, 10, 4, 10, 44, 1, 12,
        1, 12, 3, 7, 3, 40, 1, 12, 1, 12, 36, 32, 36, 27, 5, 9, 5, 9, 10, 4, 10,
        44, 5, 9, 5, 9, 10, 4, 10, 44, 31, 35, 31, 35, 37, 33, 37, 46, 31, 35,
        31, 35, 28, 19, 28, 25, 5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8,
        14, 23, 13, 6, 13, 6, 0, 11, 0, 42, 13, 6, 13, 6, 15, 34, 15, 20, 5, 6,
        5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 6, 13, 6, 0, 11, 0,
        42, 13, 6, 13, 6, 15, 34, 15, 20, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39,
        5, 39, 10, 45, 10, 29, 1, 43, 1, 43, 3, 41, 3, 18, 1, 43, 1, 43, 36, 38,
        36, 17, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39, 5, 39, 10, 45, 10, 29, 31,
        21, 31, 21, 37, 26, 37, 16, 31, 21, 31, 21, 28, 24, 28, 47,
      ],
      wl: [
        5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0,
        11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6, 5, 6, 14, 8, 14, 23, 5,
        6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15,
        34, 15, 20, 5, 9, 5, 9, 10, 4, 10, 44, 5, 9, 5, 9, 10, 4, 10, 44, 1, 12,
        1, 12, 3, 7, 3, 40, 1, 12, 1, 12, 36, 46, 36, 27, 5, 9, 5, 9, 10, 4, 10,
        44, 5, 9, 5, 9, 10, 4, 10, 44, 31, 35, 31, 35, 37, 7, 37, 16, 31, 35,
        31, 35, 28, 19, 28, 25, 5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8,
        14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6,
        5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0,
        42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39,
        5, 39, 10, 45, 10, 29, 1, 43, 1, 43, 3, 41, 3, 18, 1, 43, 1, 43, 36, 17,
        36, 17, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39, 5, 39, 10, 45, 10, 29, 31,
        21, 31, 21, 37, 26, 37, 16, 31, 21, 31, 21, 28, 24, 28, 22,
      ],
      ft: "#c2a8dc",
      wt: "#c8b4e4",
    },
    {
      f: "data:image/webp;base64,UklGRnAFAABXRUJQVlA4TGQFAAAv/8FfEL+goI0kJcf3TP6Nog6FbRspx3fP//tvilLcNpKyeMz3vP6bRM1/rLmaR0gfc2CuAMD/IiZLpCLeAElIHoAAAPdZtSsEgcT2Vn0qYa+NhtAYazJIkCQ5Cpz1fex94v9/1UZglUagCE3QHdF/SWwbSZKk+Pbh8FyFytz0ZlW/biR9lfTD9m9Jt7trrUmb9d32Wkc93T9sf5X02fZ320+23yR92F5211qTbb9JerK93TfvW72+y7rLX7d4vrfh2/zPJ0m/JN3bfkLqp+36Wu9tS9I3SRtUqW3+6RutDarU/33dYvpe37d8wBfbj5Kebb8h9SDp3XZdrc+272z/sP2XV0kchb6x+sut7Ta+bjF9X/uWN9joG6kXSevzGYxvPIW+seJ1l79v+ux77mCRxHJruwyjm0WSeN1l3/rs+/Uf43/eMQfwZJvFtjn4eZflvlnf2vi6xfY957BIYrm1zXJrm2WRxOsu+9Zn3+dxxn/ccf5n/J923cj4zzvKGezPbWCIv+7yg6Q3tL7YvrPNrTvJ6+Z9zw0su2s/9XTvp75uru81/59b8bq7XKxy7kQ93eXcCV4343s+4KftB0kv1er77lK1epD00/Z32+W+6+vm+nZTdSPpk6Qvtutp/WJbkm4k8bp53+d/ysd99XKL9z8kZm50bN/ayJ1mcr/byg2f82l33ClmbnRs39rIneZzv3ndOYBXSQzbuccxc6Nj+9ZG7jSf+83rnv9pK3finOVm8L7xuud/2lp38pytm8n7xuu+/mP8zzvO5cRfd/L4183kdbO+5xwWSWXOWW4G7xuvex5n/Mcd53/G/2nXjYz/vKP5n3XuMbvvpLVWZt1FPve5/7nZ/Nc9f8DkHu/fdyKTm8znPvc/N5v/ujN95wI2co/xgnKTkTqW3Ozy170B35GazMGq3rHKvn+fEV83kxu9P7c6jm/lh/zBi/ctF1Bn3kZ/dPP/77Z481bao75vOYH18Uifdfdj3+WxeZWU9+BzK3InkhRfd//XreThfbv+Y/zPO+YAbNu2j1n3ccw7zjkskuLr7n9uBQ/v2zzO+I87zv+M/9OuGxn/eUe5AD63Oea60ccPn1udC4iT27wfpm/Gt/0wupm+24LPrU4AFIvPbeZ7gLTitZHbjBeTO83D51bnANbHWnH2bV4+bovfN7/vdcC3zeLHncq+Mften/+JP+4Uv29+3+v1x73ag7/u9zmARRLLrW2O+H3z+15f+xYX/rrfz//wvh2/7vis++bmveYOJOn86Y7Nre3rP8b/vOP8D7/u5HnQHRvbzjksks6f7tjc2p7HGf9xx/mf8X/adSPjP+8o/9DWutcx4ffNnotgcpd53W3lXsf0jd83Ow+Te50MCF9t5V4H9QAvHj73ev6nnNvM5D63te/zOH2Xj7vY3Om4971+/3Ez43suIMa4zzb9v+71/H2vjzdulhO4tc3Qhu7+X/d6/r7Xt5PbnTfoy74P++x7W7pzDv3f99GxrLsZ0/frP8b/vOM8Ttx1p/qx75O4vvdDd96g//s+PJbcjZi+z+OM/7jj/M/4P+26kfGfdzT/09a6x/y608fsO6+bv+73uYA4udH7idN3mfi+87r5634//1PObY6Z1Rx/3+fxfWeyrtu67vfzPzFzj/c/JE7f5YfE9z2g7s2a/zn/407xdOcD4u8bPf660/F9b0d33mD8cifyB+dv3cn+677+Y/zPO87/jOO6k3mD85c70X/d8zjjP+44/zP+T7tuZPznHc3/lNddZtaN5HWX4ftm4PeNzt83+/K61/kHZt/n/f/c6/H7Rufvm33M3OtcAP+5zev8514vbPVl3+zTPwI=",
      w: "data:image/webp;base64,UklGRtAEAABXRUJQVlA4TMQEAAAv/8FfEEegqG0jNnn7CJzutxBUSQAgaBKnEvUCEUWNJKmx/aIC3sP5DwJQeTupDjfZ0tGvwX34AxIi2QorKxaw8C3EAhaeBSxcC7H9QsJlLpD9lbNbFdF/SGzbSJKU7x5K9qqpaU/1frctDa1qnZuVkusxQdG5bGdx68+nfy6fT0qvP5c6UJkRp6u1NepOy6RasZ6qIzVjc0lnMa+2lT+Xq5kGOJ1QlUKc7t4+bS/mXaFelePgfY+bi8LhfxcUyLnqQnU173cq5Qv1EihnFVhfqBXzUgl5aHF4VzEQs9pnhJe3C+yZvPWguaFqWUfua0R0EfGVNet3qr83sRcuRXDtt8fgbhGP793jQdd4KRGvuq6iXiqltU4y61l3Ea8K81IAz7juKo3a91J6aNnsu8e+f6FemmG/VTXwHUbQ14Fjgavuq/Y71X1X6qVR+vZL28+7EK/aJ/V6/3m+ddeV7Fbb5QvxqjAvnXAcLf6ddX2/q0HL4erU4jgi8Kz7HCjXTvq4T5V66QNv3zLuTe6eZr637/UEuUt1wHPXc1h7z7lEe8bAJ/N2M8dcSe75usJiuWbmdRzX6yYGPK5rFJ1LzNyo13G8/4zPXfDc5Bz7Oiz3wefGvf4CUgp/3SWWa+a56fnhc5MIsHKOSEUysxWgfSuEnCnMaQ147jviO4OZK4BzHsPKLCI3vcJ1XWZj+1YAdI8lZ5pr5rnpFYjt+/590jJQADT3nDPNNfPc9ArQvvVBb265Nwu9775TT256Pfy5xfetAErZh1UpEbnp2YmYG8+VKgC617rvLNcckZteAdq3QqC5R5qLjMhNr8DovhVASuNIaRWOo49W8oJBc+UCIKSeLtc9uu8XngWLnns+Ppcd/52hNmLOPR+dy6adx+Sy1UXEvsnox2URfdPchcYw68fs9wsRuWyFQ3OhCqO1S9pjMp4oT3GweM1PRC5b3UTkstVL/HVXPblMdePnsvVORC5b3UTkshUOzYUqnJS0x/S57AlKDfi5aD83PYH3hLXh4qlsTVDXNP6p7P3rovHeZiwVXXugZhwzmrl494l4XEMfF83gHXFfxvRc5wjoudHq4P66Z4Qo798d8HPd9Q0/11k98J1Tz6InaT2Dd4Y1A/S+8QXAA1bGxZ93oddtKJCcvdn2eNDcNH8Tvw/FQnPT6uIJvi78DNj4dacameG+7DnefaNrFpqblg8PV+xc51H7znok4r7sx8PuG19xrJi7pLn19x9+LvoC56YPr/G57m17//Fy0T25aeo1/rrsiNw194rIdRPzaqYBWnPz9yV8r/ly2aNzlxXeN81daACzfsz4uanPgNnvBuh94+uZ6FOXVYC3a+mZcK8ZyMPLm0s0OQuA4TWe1XPbZgokZ2828R68S5bbLkXhsNy2BFmg6H3j6w+eu+ZeIaAqRd/Q3HbO7z8/4bqL3Te+AonIXXOvsaT09vM/cG78tr3/RJ+rvn7uOn4u/HUZFED0uepz5q5pspp70bkohNH7JvPmLpyzVmCxvjTC6N+bT4eZQuHnqvP/616/8HOVuZeCiN8FbZs+AXQuEmFwPcLrLsDSKHSPhXvpF36uOvfSL/x/vPa99Mw+vPQL/13LvfQLP1eZe/315CfIXcuHDQ==",
      fl: [
        5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0,
        11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6, 5, 6, 14, 8, 14, 23, 5,
        6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15,
        34, 15, 20, 5, 9, 5, 9, 10, 4, 10, 44, 5, 9, 5, 9, 10, 4, 10, 44, 1, 12,
        1, 12, 3, 7, 3, 40, 1, 12, 1, 12, 36, 32, 36, 27, 5, 9, 5, 9, 10, 4, 10,
        44, 5, 9, 5, 9, 10, 4, 10, 44, 31, 35, 31, 35, 37, 33, 37, 38, 31, 35,
        31, 35, 28, 19, 28, 25, 5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8,
        14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6,
        5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0,
        42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39,
        5, 39, 10, 45, 10, 29, 1, 43, 1, 43, 3, 41, 3, 18, 1, 43, 1, 43, 36, 46,
        36, 17, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39, 5, 39, 10, 45, 10, 29, 31,
        21, 31, 21, 37, 26, 37, 16, 31, 21, 31, 21, 28, 24, 28, 47,
      ],
      wl: [
        5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0,
        11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6, 5, 6, 14, 8, 14, 23, 5,
        6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15,
        34, 15, 20, 5, 9, 5, 9, 10, 4, 10, 44, 5, 9, 5, 9, 10, 4, 10, 44, 1, 12,
        1, 12, 3, 7, 3, 40, 1, 12, 1, 12, 36, 32, 36, 27, 5, 9, 5, 9, 10, 4, 10,
        44, 5, 9, 5, 9, 10, 4, 10, 44, 31, 35, 31, 35, 37, 33, 37, 38, 31, 35,
        31, 35, 28, 19, 28, 25, 5, 6, 5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8,
        14, 23, 13, 2, 13, 2, 0, 11, 0, 42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 6,
        5, 6, 14, 8, 14, 23, 5, 6, 5, 6, 14, 8, 14, 23, 13, 2, 13, 2, 0, 11, 0,
        42, 13, 2, 13, 2, 15, 34, 15, 20, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39,
        5, 39, 10, 45, 10, 29, 1, 43, 1, 43, 3, 41, 3, 18, 1, 43, 1, 43, 36, 46,
        36, 17, 5, 39, 5, 39, 10, 45, 10, 29, 5, 39, 5, 39, 10, 45, 10, 29, 31,
        21, 31, 21, 37, 26, 37, 16, 31, 21, 31, 21, 28, 24, 28, 22,
      ],
      ft: "#b4d4e8",
      wt: "#c0dcee",
    },
  ];
  const DTEX_IMG = DTEX.map((d) => {
    const f = new Image(),
      w = new Image();
    f.src = d.f;
    w.src = d.w;
    return { f, w };
  });
  const _dtCache = {};
  function dtTiles(img, tint) {
    const out = [];
    for (let i = 0; i < 48; i++) {
      const c = document.createElement("canvas");
      c.width = c.height = 64;
      const g = c.getContext("2d");
      g.drawImage(img, (i % 8) * 64, ((i / 8) | 0) * 64, 64, 64, 0, 0, 64, 64);
      g.globalCompositeOperation = "multiply";
      g.fillStyle = tint;
      g.fillRect(0, 0, 64, 64);
      out.push(c);
    }
    return out;
  }
  function rgTex(th) {
    const k = THEMES.indexOf(th);
    if (k < 0) return null;
    if (_dtCache[k]) return _dtCache[k];
    const im = DTEX_IMG[k];
    if (
      !im.f.complete ||
      !im.w.complete ||
      !im.f.naturalWidth ||
      !im.w.naturalWidth
    )
      return null;
    return (_dtCache[k] = {
      k,
      f: dtTiles(im.f, DTEX[k].ft),
      w: dtTiles(im.w, DTEX[k].wt),
      fl: DTEX[k].fl,
      wl: DTEX[k].wl,
    });
  }
  // per-level autotile indices (blob 47-tile): floor connects to floor/door, wall connects to wall
  function rgAuto(L, tx) {
    if (L._dtK === tx.k) return;
    const t = L.t,
      fi = new Uint8Array(MW * MH),
      wi = new Uint8Array(MW * MH);
    const isF = (x, y) =>
      x >= 0 && y >= 0 && x < MW && y < MH && t[y * MW + x] !== 0;
    const DX = [0, 1, 1, 1, 0, -1, -1, -1],
      DY = [-1, -1, 0, 1, 1, 1, 0, -1];
    for (let y = 0; y < MH; y++)
      for (let x = 0; x < MW; x++) {
        let fm = 0,
          wm = 0;
        for (let k = 0; k < 8; k++) {
          const f = isF(x + DX[k], y + DY[k]);
          if (f) fm |= 1 << k;
          else wm |= 1 << k;
        }
        // out-of-bounds counts as wall for walls (already: isF false)
        fi[y * MW + x] = tx.fl[fm];
        wi[y * MW + x] = tx.wl[wm];
      }
    L._fi = fi;
    L._wi = wi;
    L._dtK = tx.k;
  }

  function dtHash(x, y, s) {
    let h = ((x * 73856093) ^ (y * 19349663) ^ (s * 83492791)) >>> 0;
    h = Math.imul(h ^ (h >>> 13), 1274126177) >>> 0;
    return (h ^ (h >>> 16)) >>> 0;
  }
  const _dtGlow = {};
  function dtGlow(col) {
    if (_dtGlow[col]) return _dtGlow[col];
    const c = document.createElement("canvas");
    c.width = c.height = 128;
    const g = c.getContext("2d"),
      r = g.createRadialGradient(64, 64, 0, 64, 64, 64);
    r.addColorStop(0, col);
    r.addColorStop(0.35, col + "55");
    r.addColorStop(1, col + "00");
    g.fillStyle = r;
    g.fillRect(0, 0, 128, 128);
    return (_dtGlow[col] = c);
  }
  const DT_TORCH = ["#ffb347", "#ff7b3a", "#ffc15a", "#c77dff", "#8be1ff"];
  const CT = 16;
  let _scorchSprC = null;
  function scorchSpr() {
    if (_scorchSprC) return _scorchSprC;
    const c = document.createElement("canvas");
    c.width = c.height = 128;
    const g = c.getContext("2d");
    const gr = g.createRadialGradient(64, 64, 2, 64, 64, 64);
    gr.addColorStop(0, "rgba(0,0,0,0.55)");
    gr.addColorStop(1, "rgba(0,0,0,0)");
    g.fillStyle = gr;
    g.beginPath();
    g.arc(64, 64, 64, 0, 6.2832);
    g.fill();
    return (_scorchSprC = c);
  }
  function dirtyChunks(L, x0, y0, x1, y1) {
    if (!L || !L._chunks) return;
    const cx0 = Math.max(0, x0 >> 4),
      cx1 = Math.min((MW - 1) >> 4, x1 >> 4),
      cy0 = Math.max(0, y0 >> 4),
      cy1 = Math.min((MH - 1) >> 4, y1 >> 4);
    for (let cy = cy0; cy <= cy1; cy++)
      for (let cx = cx0; cx <= cx1; cx++) L._chunks.delete(cy * 64 + cx);
  }
  function buildChunk(L, th, tx, cxg, cyg) {
    const tx0 = cxg * CT,
      ty0 = cyg * CT,
      tx1 = Math.min(MW - 1, tx0 + CT - 1),
      ty1 = Math.min(MH - 1, ty0 + CT - 1);
    const lt = L.t,
      sh = L.shown,
      wn = L.wNear;
    let hasFl = false,
      hasWl = false;
    for (let y = ty0; y <= ty1 && (!hasFl || !hasWl); y++) {
      const row = y * MW;
      for (let x = tx0; x <= tx1; x++) {
        const q = row + x;
        if (!sh[q]) continue;
        if (tx ? lt[q] !== 0 : lt[q] === 1) hasFl = true;
        if (wn[q]) hasWl = true;
      }
    }
    const ch = { fl: null, wl: null, hasFl, hasWl, embers: [], torches: [] };
    const cw = (tx1 - tx0 + 1) * TS + 1,
      chh = (ty1 - ty0 + 1) * TS + 1;
    if (hasFl) {
      const c = document.createElement("canvas");
      c.width = cw;
      c.height = chh;
      const g = c.getContext("2d");
      if (tx) {
        const fT = tx.f,
          fi = L._fi,
          k = tx.k;
        g.imageSmoothingEnabled = true;
        for (let y = ty0; y <= ty1; y++) {
          const row = y * MW,
            py = (y - ty0) * TS;
          for (let x = tx0; x <= tx1; x++) {
            const q = row + x;
            if (lt[q] !== 0 && sh[q])
              g.drawImage(fT[fi[q]], (x - tx0) * TS, py, TS + 1, TS + 1);
          }
        }
        for (let y = ty0; y <= ty1; y++)
          for (let x = tx0; x <= tx1; x++) {
            const q = y * MW + x;
            if (lt[q] !== 1 || !sh[q]) continue;
            if (
              lt[q - 1] !== 1 ||
              lt[q + 1] !== 1 ||
              lt[q - MW] !== 1 ||
              lt[q + MW] !== 1
            )
              continue;
            const h = dtHash(x, y, 1),
              r = h % 100,
              a = ((h >> 8) & 255) / 255,
              b = ((h >> 16) & 255) / 255,
              px = (x - tx0) * TS,
              py = (y - ty0) * TS;
            if (r < 14) {
              // crack: tile sprite from the Dungeon Gathering pack
              const sp = pkTinted("crack", k);
              if (!sp) ch.pkMiss = true;
              else {
                const ti = h % 6;
                g.save();
                g.imageSmoothingEnabled = false;
                if ((h >> 12) & 1) {
                  g.translate(px + TS, py);
                  g.scale(-1, 1);
                } else g.translate(px, py);
                g.drawImage(
                  sp,
                  (ti % 3) * 16,
                  ((ti / 3) | 0) * 16,
                  16,
                  16,
                  0,
                  0,
                  TS,
                  TS,
                );
                g.restore();
              }
            } else if (r < 22) {
              // rubble: pack sprites
              const sp = pkTinted("rubble", k);
              if (!sp) ch.pkMiss = true;
              else {
                const rc = RUBBLE_RECTS[1 + ((h >>> 4) % 4)],
                  sc = 1.5;
                g.imageSmoothingEnabled = false;
                g.drawImage(
                  sp,
                  rc[0],
                  rc[1],
                  rc[2],
                  rc[3],
                  px + 6 + a * (TS - 12 - rc[2] * sc),
                  py + 6 + b * (TS - 12 - rc[3] * sc),
                  rc[2] * sc,
                  rc[3] * sc,
                );
                g.imageSmoothingEnabled = true;
              }
            } else if (r < 30) {
              const cxp = px + 10 + a * 28,
                cyp = py + 10 + b * 28;
              if (k === 0) {
                g.fillStyle = "rgba(70,130,170,0.32)";
                g.beginPath();
                g.ellipse(cxp, cyp, 9 + a * 5, 5 + b * 3, 0, 0, 6.283);
                g.fill();
                g.fillStyle = "rgba(190,230,255,0.25)";
                g.beginPath();
                g.ellipse(cxp - 2, cyp - 1, 4, 1.8, 0, 0, 6.283);
                g.fill();
              } else if (k === 1) {
                g.fillStyle = "rgba(20,10,8,0.5)";
                g.beginPath();
                g.ellipse(cxp, cyp, 8, 5, 0, 0, 6.283);
                g.fill();
                ch.embers.push(x * TS + 10 + a * 28, y * TS + 10 + b * 28, x);
              } else if (k === 2) {
                for (let i = 0; i < 5; i++) {
                  const gx = cxp + ((h >> (i * 3)) & 15) - 8,
                    gy = cyp + ((h >> (i * 2 + 1)) & 15) - 8;
                  g.strokeStyle = "#4d9a4d";
                  g.lineWidth = 1.6;
                  g.beginPath();
                  g.moveTo(gx, gy + 4);
                  g.lineTo(gx - 1.5, gy - 3);
                  g.moveTo(gx, gy + 4);
                  g.lineTo(gx + 2, gy - 2);
                  g.stroke();
                }
                if (r % 5 === 0) {
                  g.fillStyle = "#ffe066";
                  g.beginPath();
                  g.arc(cxp, cyp, 2.2, 0, 6.283);
                  g.fill();
                }
              } else if (k === 3) {
                g.fillStyle = "rgba(0,0,0,0.35)";
                g.beginPath();
                g.ellipse(cxp, cyp + 5, 7, 3, 0, 0, 6.283);
                g.fill();
                for (let i = 0; i < 3; i++) {
                  const ox = (i - 1) * 6,
                    hh = 8 + ((h >> (i * 4)) & 7);
                  g.fillStyle = i === 1 ? "#c77dff" : "#9a5bd6";
                  g.beginPath();
                  g.moveTo(cxp + ox - 3, cyp + 4);
                  g.lineTo(cxp + ox, cyp + 4 - hh);
                  g.lineTo(cxp + ox + 3, cyp + 4);
                  g.fill();
                }
              } else {
                for (let i = 0; i < 3; i++) {
                  const ox = (i - 1) * 7,
                    hh = 7 + ((h >> (i * 4)) & 7);
                  g.fillStyle = "rgba(210,240,255,0.7)";
                  g.beginPath();
                  g.moveTo(cxp + ox - 3, cyp + 4);
                  g.lineTo(cxp + ox + 1, cyp + 4 - hh);
                  g.lineTo(cxp + ox + 3, cyp + 4);
                  g.fill();
                }
              }
            } else if (r < 33 && k < 2) {
              g.strokeStyle = "rgba(225,220,200,0.75)";
              g.lineWidth = 2.2;
              g.lineCap = "round";
              const bx = px + 12 + a * 22,
                by = py + 12 + b * 22;
              g.beginPath();
              g.moveTo(bx, by);
              g.lineTo(bx + 11, by + 4);
              g.moveTo(bx + 2, by + 7);
              g.lineTo(bx + 10, by - 2);
              g.stroke();
              g.lineCap = "butt";
            }
          }
      } else {
        g.fillStyle = th.f1;
        for (let y = ty0; y <= ty1; y++) {
          const row = y * MW,
            py = (y - ty0) * TS;
          for (let x = tx0; x <= tx1; x++)
            if ((x + y) & 1 && lt[row + x] === 1 && sh[row + x])
              g.fillRect((x - tx0) * TS, py, TS, TS);
        }
        g.fillStyle = th.f2;
        for (let y = ty0; y <= ty1; y++) {
          const row = y * MW,
            py = (y - ty0) * TS;
          for (let x = tx0; x <= tx1; x++)
            if (!((x + y) & 1) && lt[row + x] === 1 && sh[row + x])
              g.fillRect((x - tx0) * TS, py, TS, TS);
        }
        g.fillStyle = "rgba(255,255,255,0.035)";
        for (let y = ty0; y <= ty1; y++) {
          const row = y * MW,
            py = (y - ty0) * TS;
          for (let x = tx0; x <= tx1; x++)
            if (lt[row + x] === 1 && sh[row + x]) {
              const h = ((x * 73856093) ^ (y * 19349663)) >>> 0;
              if (h % 23 === 0)
                g.fillRect((x - tx0) * TS + (h % 31), py + (h % 17), 10, 3);
            }
        }
        g.strokeStyle = "rgba(255,255,255,0.045)";
        g.lineWidth = 1;
        g.beginPath();
        for (let y = ty0; y <= ty1; y++) {
          const row = y * MW,
            py = (y - ty0) * TS;
          for (let x = tx0; x <= tx1; x++)
            if (lt[row + x] === 1 && sh[row + x]) {
              const px = (x - tx0) * TS;
              g.moveTo(px, py);
              g.lineTo(px + TS, py);
              g.moveTo(px, py);
              g.lineTo(px, py + TS);
            }
        }
        g.stroke();
      }
      ch.fl = c;
    }
    if (hasWl) {
      const c = document.createElement("canvas");
      c.width = cw;
      c.height = chh;
      const g = c.getContext("2d");
      if (tx) {
        const wT = tx.w,
          wi = L._wi,
          col = DT_TORCH[tx.k];
        g.imageSmoothingEnabled = true;
        for (let y = ty0; y <= ty1; y++) {
          const row = y * MW,
            py = (y - ty0) * TS;
          for (let x = tx0; x <= tx1; x++) {
            const q = row + x;
            if (wn[q] && sh[q])
              g.drawImage(wT[wi[q]], (x - tx0) * TS, py, TS + 1, TS + 1);
          }
        }
        for (let y = ty0; y <= ty1; y++)
          for (let x = tx0; x <= tx1; x++) {
            const q = y * MW + x;
            if (
              !wn[q] ||
              !sh[q] ||
              lt[q] !== 0 ||
              y + 1 >= MH ||
              lt[q + MW] !== 1
            )
              continue;
            if (x <= 0 || x >= MW - 1 || lt[q - 1] !== 0 || lt[q + 1] !== 0)
              continue;
            if (dtHash(x, y, 9) % 4 === 0 && dtHash(x, y, 7) % 5 !== 0) {
              const bx = (x - tx0) * TS + TS / 2,
                by = (y - ty0) * TS + 6;
              g.fillStyle = "rgba(0,0,0,0.35)";
              g.fillRect(bx - 9, by + 2, 20, 30);
              g.fillStyle =
                col === "#c77dff"
                  ? "#5a2a8a"
                  : col === "#8be1ff"
                    ? "#2a5a7a"
                    : "#8a2a2a";
              g.beginPath();
              g.moveTo(bx - 10, by);
              g.lineTo(bx + 10, by);
              g.lineTo(bx + 10, by + 30);
              g.lineTo(bx, by + 24);
              g.lineTo(bx - 10, by + 30);
              g.fill();
              g.fillStyle = col;
              g.globalAlpha = 0.8;
              g.fillRect(bx - 10, by, 20, 3);
              g.beginPath();
              g.arc(bx, by + 12, 3.5, 0, 6.283);
              g.fill();
              g.globalAlpha = 1;
              continue;
            }
            if (dtHash(x, y, 7) % 5 === 0) ch.torches.push(x, y);
          }
      } else {
        g.fillStyle = th.top;
        for (let y = ty0; y <= ty1; y++) {
          const row = y * MW,
            py = (y - ty0) * TS;
          for (let x = tx0; x <= tx1; x++)
            if (wn[row + x] && sh[row + x])
              g.fillRect((x - tx0) * TS, py, TS, TS);
        }
        g.fillStyle = "rgba(255,255,255,0.05)";
        for (let y = ty0; y <= ty1; y++) {
          const row = y * MW,
            py = (y - ty0) * TS;
          for (let x = tx0; x <= tx1; x++)
            if (wn[row + x] && sh[row + x])
              g.fillRect((x - tx0) * TS, py, TS, 4);
        }
        g.fillStyle = th.front;
        for (let y = ty0; y <= ty1; y++) {
          if (y + 1 >= MH) continue;
          const row = y * MW,
            nxt = row + MW,
            py = (y - ty0) * TS;
          for (let x = tx0; x <= tx1; x++)
            if (wn[row + x] && sh[row + x] && lt[nxt + x] === 1)
              g.fillRect((x - tx0) * TS, py + TS * 0.62, TS, TS * 0.38);
        }
        g.fillStyle = "rgba(0,0,0,0.35)";
        for (let y = ty0; y <= ty1; y++) {
          if (y + 1 >= MH) continue;
          const row = y * MW,
            nxt = row + MW,
            py = (y - ty0) * TS;
          for (let x = tx0; x <= tx1; x++)
            if (wn[row + x] && sh[row + x] && lt[nxt + x] === 1)
              g.fillRect((x - tx0) * TS, py + TS * 0.62, TS, 3);
        }
        g.strokeStyle = "rgba(0,0,0,0.25)";
        g.lineWidth = 1;
        g.beginPath();
        for (let y = ty0; y <= ty1; y++) {
          const row = y * MW,
            py = (y - ty0) * TS;
          for (let x = tx0; x <= tx1; x++)
            if (wn[row + x] && sh[row + x])
              g.rect((x - tx0) * TS + 0.5, py + 0.5, TS - 1, TS - 1);
        }
        g.stroke();
      }
      ch.wl = c;
    }
    return ch;
  }
  function getChunk(L, th, tx, cxg, cyg) {
    const tk = tx ? tx.k : -1;
    if (!L._chunks || L._chunkTxK !== tk) {
      L._chunks = new Map();
      L._chunkTxK = tk;
    }
    const key = cyg * 64 + cxg;
    let ch = L._chunks.get(key);
    if (ch && ch.pkMiss && PK.crack && PK.crack.complete && PK.rubble.complete)
      ch = null;
    if (!ch) {
      ch = buildChunk(L, th, tx, cxg, cyg);
      L._chunks.set(key, ch);
    }
    return ch;
  }
  /* ===== Dungeon Gathering animated sprites (torches, water, coins, vase, potion) ===== */
  const PKSRC = {
    torch:
      "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAIAAAAAQCAYAAADeWHeIAAAAAXNSR0IArs4c6QAAAP5JREFUaIHtlj0OgkAQRj+NB7DdbW0oSEwIJ7HnDh7FO9hzDSiMxAPQakdsSQxjhVEjP9nduCw7ryEUb2bDDB8ADMMwxmnSmGz6c8LKs2jSmHQaz2mAvMyO4+MAdV/gj0K2fdUaravjq3gmfd0UHvKXQwXeryoHMOHrstydFqqurSX4V9/OBZjC9pvyVWrZPr9J+s7SmwB1XqHOK+XGOu5U/DqvtIY5Bb+Pn9EoRUQAUCZ3AMDmuAYAXG/nUVHKvsO+FBFlRUlZUZIUEX3fsz9v/1UkCQNqScJgvMy+U35nJEgR0X67AgAcLo/R8cO+W37vTyDjOe03hH0/fcYDnt9yL1Pt1x8zAAAAAElFTkSuQmCC",
    torchL:
      "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAIAAAAAQCAYAAADeWHeIAAAAAXNSR0IArs4c6QAAAPZJREFUaIHt1rsNgzAQBuDDW4AYIAUVQpkhdXomYJNUmYQ1cBEFZQDapHNvKbJTHSIld5aM4f4GXHznk20eABKJREKO6xsf0+8pUdbC9Y3nTLynDZTDnHiOuIHcB/ivUGxPrYGW4ykupOe+haleYYHlldJACM+Nuj4yqo11CGIfPhW7gZCeUit2/yFD6UUBAFhtwGpDnphjt+KtNqzN3IKnRJWdmwdl56DI61VNoLfaJO3xnuJx8VP0MIyTL/LaF3nth3HyOBZ/DA9tdfKYtjqtw+KT99ntcp7B/fWF9+e56k9afNpecfAy4hP1+P2gTiw+bS85eH5wmyDW2o5VfwAAAABJRU5ErkJggg==",
    torchR:
      "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAIAAAAAQCAYAAADeWHeIAAAAAXNSR0IArs4c6QAAAQRJREFUaIHtlzEOwjAMRd2KSyTiAB0qIUU9CXtPwMLEOThJZ25QhBAVB+gKGzsSqplcuiaOiKv6T83wvp1fN0oBVCqV6m8amgpT9yBF3CwWmaWG9hNnL0NTISsLtkEi6QBFEPflxxieVDz1zuVD2KlHLD6X0sgc6gIA5NtrxqnN7YG4WLz3AEg6AlMMwpSR9CWH8kEnwPv8YhWVwHM8AHgZpOan+/caAGscrnfDaELPc+QBIJin8ObKk7x4axy2XY9t16M1Dmmt/DL40aQuCyTVZeFloLw83vtGa43D/WY1rg+ni5eH8rJ470vg43nLjvePL6a8UD74n9Yah2So/Hx51cL1BXqCDgKW9GmbAAAAAElFTkSuQmCC",
    coin: "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAIAAAAAgCAYAAADaInAlAAAAAXNSR0IArs4c6QAAAzFJREFUeJztmr9LG2EYx5+TQmqXhpCCSLL1yJ+QUASXDq6BQopLcUhcYqEddHDvUkggTiZQkC4tlOro0A4HUuPi4lRCphYVjFedNAh5OujF933vLnl/JDGXez+Td3m/3/e593neJ3deADShxvD7oJKOInn89uDCd+ww9KSHjDbo+gdd/0o6ip2TJcSbOuJNHTsnS8ga8uhJDxE96yGqDbq+ko5Say+7/jz5m/ISF3eyroEre7uuqvKb3Etf3Mly6b08eOdmMeLLYMSXRWXK+ko6iit7u91jlWsX9RDNH1UApLhdtmBjbgE25hagXbaEL8Then0RrtcXRSSeHjJgaxOwtSk9r4p+ENcs6iGTP1cHcMQ1y4bi2nPIz8egZtncwXxoPqN8AABqlg3tskV9JurBqyU92mVLaN5B6Z3xTuzkOd55a5Yt7SGSv0fs5MX9I3/n/aO7IC56R9DLg5dBeIwDI1wLmfx5dgCHdt3mmrgXTiXLEsnElGN4KFRjV107nvxRHeC01TBmCyYeV2OQJwLIz8cgkonBbOESTlsN7seJSObWx/kbPl3yR8/4yGi7CVCZV1KvknzXunEikz/PZM7ETTyuPqXOiSRfVc96iGqDrh/l+vsazsRN6m5RZgFU9KSHjDbo+nFYf00IcFXFi5eFns/5v35U+1aSnweP1s9DRMt6yGhV9Srxq6yfaP6og35inkAmpYCCkkARrZeH7gBD0gexgDQaTdjwbQclM0m1kveNP7p1hIWSmUQ8y2GXsxyyBTEMEHHoc2j60E0+UwCI2LcI2AQ6cp55kUAmblW94yGrnQjI5J+vxrFkJrFkJvF8NS7cCZCBV6N2BRpRPN8G2h9/wtb2NLz7/BjeZK9ga3sa7DX+d+JeieRJrmEY1H2G6o7W9IcqgIOrJwDNQ//RzcPbMSOATLzq18Lgopo8ev4ewP7+b1RxuCC7AdsZRDxktaEll0gh1k33PUDdxFwixb2bZO4BNKPHc3fkEin88q1DnXv9agq+/v0ttJucxOtdOL74Jobd7aLJH2cQEXVRBhjVZ339/4Z7hvI2cNzRHeCegf8eQBMsQtkBNBrNHf8BJ41JkisRl2YAAAAASUVORK5CYII=",
    vase: "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAQAAAAAQCAYAAAD506FJAAAAAXNSR0IArs4c6QAAA65JREFUeJzt2z9IW0EcB/BvSgZpsUtdlIJFAhZSK5gWE7JV6FRwqIKgbxECpUIRpELAThYKSiEUEgoBl5dBMB0KHaRgt5AWfUK0AQURC6lSMB2KBYdCOsS73Mv7d3kXozH3WzSX+/zu7r3c8929CMiQIaNlw2P1hnLvbol9rX7fsawrvfTSN6f3WuHJoZ7q4hJvJ6QX9/GkQl9ryxkhDwCIqDX3PzAWFvIAKjlceprjAv1ZXElvuAAQvLS2rys/S+jYCenFfTypYCqi1tXHkwrXJGD7z47BjQdAf7r1JIeob6bz30h/zSrRWvG66e+8Ib309fRnd0EX1v5V9boLAFk39PZ1U0gwKateW0hv9OG5GSHf5gsaPMnJ40/yBYMnOd2OX9STPjXD+Wsl72UxuXVIpTVszA/qkqfSGgDrW4nL4Mmtr6j3/DwV6n8xkcLB1iKOP6YN3upWlvUxJYqDrUVd+8VEituT8XcMjwh5NmJKVMhXxv8UiHy4lJ+fVvQeFpNYWttH3+2bugTbhT+orkOSXAbPbnpNRVRhvzAagprN63w8qdBbUaf+L4yGAIDmIJ5tw2n8SshPy2ZXsjV7ADTH7EoW7MYerzc7foGxsJDnOX7SN8abPgWw2UTgiov2VptgvOtIy000lD/8Tnkmh3owu5I19TxBxs/mcHv8SA7iteWMfnffwZu1zzP+Zv78tJL3AEBX50BpY34Qu9s/uBro7evGg1ffcHi0WTd/sLWIzOu3Qv5076uj1ZYzQh4or4fv3H/JPf7qCVerr84l4oHzOX/SN6enm4CptEY3CtiKZmVkPcGGqC8mUnSjy60nG1Uk2nxBQ1l4bsbUx5Qol2/zBel6mg278bN/Md14Nk7yBSF/XudP+ub0uiVAKq1hYiRgSM4mMWscKK81VQEPVC4C7OZZrf7W8wlDOTuJi4kUlJAfsVzOUC+mRDGtvnH0VmF3/E7yBXQMj7j2bB3ppa+XrzwFCPmhZvO0wsPeDl3F9d1jy4Z1OQQ8UJ5gHgA7v3/V5NVsHkrITyfYjcc+3ft/P+9xtR9TolBCftfe9vilNd3GXs1etH3ppa8K+iihq3OgpD3r1+18W0Us94+uP6o9AMccTp6EVR4rP93vdZxgABB4n7P0JOzy8Hi7sOu/9NI30tM9gMOjTc/4ervjBFr1Bg2Nsx6wnzw8noRZHju/6g06XnzG19ttPQmrPLzeKpz6L730jfSm3yt+9OSF6beNvnx6x/XPCNJLL31z+P94ahPU+nTnKgAAAABJRU5ErkJggg==",
    crack:
      "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAgCAYAAABU1PscAAABEklEQVR42u1YQQ7EIAjExjf23Jd46Es8+8nuycQ1oKDY1l1JeqHiwAAVCzC5GACA/TivVBm8M7kOexe8MxpOYPiYnsSnnJWAagYgsbE1JikWWgApuxLjOfPoHhIG4toWmxF7Wglg8M5I2U+dk9imPrDtSkzkOs2+4WQgX/O1tvjyBuHgUb5tPU2pFUAP/qbdkBoZ4GDEoC2mxD5rHJakjdpCVOpb8M5YzdT2ntLRKYmtpTappZFzKGn0Vg3nN0aJGvOco14jCO4QuWTJkgfmnP04r/jUvkSvbVbOvaAU5OsDmD4DLWvtE2XS80dDc2AcXgbUzfCWEhsFgt7IYPY/c6MZ17zk3FL/I8pmykl0Wsf/Sj7LGCNgH9ZohwAAAABJRU5ErkJggg==",
    rubble:
      "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAGIAAAAgCAYAAADpNa1pAAACQUlEQVR42u1avU7DMBB2Ij8ByhCJDSlDywv0FfoAMPMSSBVDByakigkeoKztyMArMINCxBIhsfAWYTIyke3c2eeftLHUIWoS3d1333fnizM2rairLKqOMcY41QtXm303dM/d9UU2hV69slAg+AZjrIkgGJH3nRG/MWUT1N6U/cp1Ro4NjLEvfgiZfgjrjxFt3fz7o389gRCIEbvtOru8uu3ka1NApg7IozSJ4EOycrXZd8cKhiourrHIKQyDylhsufMpma5SSlKs+7Jmui9mEFNOBLKuCRpkkTkhZK0feNtECNE48CFHzs5nZNklOxSixlAwEAqCC9tu7h/NQJgkx8ZJGdhYMiEH1iURqNgGliZKXZeBDV0vVJkNYaVKFdq6IbX//e0z/M46RsF20XiVKlD78Pz0kPaII2QxN0mWLvCUm12ecpB0jQJVbdJND3SShZnyYsHgLlT32fWoJMEWGIra5LuF5Viq2bagNuBhRi6pbyatv0foAiBTO+WdKsY21b0hp7/zxRI/a9pt11lbN+gWTjwDYY4uCKbnxfttbEuBLZya5rruA+LskOxRbzBNzUFItv98f8GAwNKcqtsJmb3Y7zHeGGHKCCzNIZPYFEcglM0BczlOo8oInVHYbgn6TKwRCGXLiqlRZVF1J6czlrkYNBRYH1+yxgAExseyqLr5YnncI46Upr65bbGGaHhqJ0NCfNGD7En61x+vL/Ajl7YTSFPdGcPCNh4qH/uBl2uIOHI5HYmJAKYM1gQES+sQ8i+oE8yMvaeM2wAAAABJRU5ErkJggg==",
    potion:
      "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAgCAYAAABU1PscAAAAAXNSR0IArs4c6QAAAm1JREFUWIXtl89rE0EUx78rxYPHGjT4I0VocAtt8BJB6rEGL9ZDT71UvBb7D6wIoqcKPaitiEjaHjzm5Kn1KkbMIbIpSHCjBHpIxR6KbW7ledB5jjM72dmUdlH2Cw9mXvYz++bHvrwBUiUrx/TDlaELJPer7a/GZ5PkB0xw5d517jcbbUy/GqDO989WQRwlf0x1eDmXph88R7PRZgMAb2ER2Uye1OdVDU7OH4jPZvKx+NAdmJspATMlvP/4hX3FqDcnxIduqZdzKfvwMQCg4TcBAK9Xn8L2CAxOztP9qUt989lMnryFxf54L+dStd6isltkEz7bI1SttwhLW2zCZ3uEqvWW9pwVLwdPRBy8sKhB5OCJiIMXFsXLwROR1SS0jxgAbn/6AAAIuj/YN3v+XM/Jy6LZU78mtLbCvjMv7tjzIcFHSqzw5vgEERFtjk9oVnaL9GR1LXQVxQqPdvaIiGi0s6cZlraMfNTqC6m8loXWt3dQunpN89lqo7KLsSndF0eO41j/6fERKnf3UfMDAH8CXt/e0YIXWUHV8XcvmRcBb1R2teBNPADme0nl/5qpSF/FwjAPWCwMo+YHVuksCV4bKCpVReXipPlUqWIqvQ8kzaf3gaT5//c+oBZ1ce8DalHXz31ALupMfGg5DQBn377hdpxiTqhx+gS34xZzgH1JHfoNCC2PXOa2TaGlynn27WC8VJWa+NAdqPkB7g6NcF++2ERJVKUnbz5in3yxsVHND6xLam0Hyt19eL/bcuC9ymCT5MD74WWZ+NAdOKyXHQZvrMtv3JrDWOEiDxg3DR4VbxxQTVlx6/Ck+X9GPwF3MMuEPdBFcwAAAABJRU5ErkJggg==",
  };
  const PK = {};
  for (const k in PKSRC) {
    PK[k] = new Image();
    PK[k].src = PKSRC[k];
  }
  function pkDraw(im, sx, sy, fw, fh, dx, dy, dw, dh) {
    if (!im.complete || !im.naturalWidth) return false;
    const o = ctx.imageSmoothingEnabled;
    ctx.imageSmoothingEnabled = false;
    ctx.drawImage(im, sx, sy, fw, fh, dx, dy, dw, dh);
    ctx.imageSmoothingEnabled = o;
    return true;
  }
  const _pkTint = {};
  function pkTinted(name, k) {
    // pack sprite multiplied by the theme's floor tint, alpha kept
    const key = name + k;
    if (_pkTint[key]) return _pkTint[key];
    const im = PK[name];
    if (!im.complete || !im.naturalWidth) return null;
    const c = document.createElement("canvas");
    c.width = im.naturalWidth;
    c.height = im.naturalHeight;
    const g = c.getContext("2d");
    g.drawImage(im, 0, 0);
    g.globalCompositeOperation = "multiply";
    g.fillStyle = (DTEX[k] && DTEX[k].ft) || "#ffffff";
    g.fillRect(0, 0, c.width, c.height);
    g.globalCompositeOperation = "destination-in";
    g.drawImage(im, 0, 0);
    return (_pkTint[key] = c);
  }
  const RUBBLE_RECTS = [
    [1, 0, 31, 16],
    [1, 17, 16, 14],
    [19, 21, 10, 10],
    [34, 20, 6, 7],
    [25, 18, 4, 5],
    [37, 1, 50, 30],
  ];
  function rgTorches(L, k, x0, x1, y0, y1, sh, t) {
    const lt = L.t,
      wn = L.wNear,
      col = DT_TORCH[k],
      gl = dtGlow(col);
    for (let y = y0; y <= y1; y++)
      for (let x = x0; x <= x1; x++) {
        const q = y * MW + x;
        if (!wn[q] || !sh[q] || lt[q] !== 0 || lt[q + MW] !== 1) continue; // wall with floor directly south
        if (lt[q - 1] !== 0 || lt[q + 1] !== 0) continue;
        if (dtHash(x, y, 9) % 4 === 0 && dtHash(x, y, 7) % 5 !== 0) {
          // hanging banner
          const bx = x * TS + TS / 2,
            by = y * TS + 6;
          ctx.fillStyle = "rgba(0,0,0,0.35)";
          ctx.fillRect(bx - 9, by + 2, 20, 30);
          ctx.fillStyle =
            col === "#c77dff"
              ? "#5a2a8a"
              : col === "#8be1ff"
                ? "#2a5a7a"
                : "#8a2a2a";
          ctx.beginPath();
          ctx.moveTo(bx - 10, by);
          ctx.lineTo(bx + 10, by);
          ctx.lineTo(bx + 10, by + 30);
          ctx.lineTo(bx, by + 24);
          ctx.lineTo(bx - 10, by + 30);
          ctx.fill();
          ctx.fillStyle = col;
          ctx.globalAlpha = 0.8;
          ctx.fillRect(bx - 10, by, 20, 3);
          ctx.beginPath();
          ctx.arc(bx, by + 12, 3.5, 0, 6.283);
          ctx.fill();
          ctx.globalAlpha = 1;
          continue;
        }
        if (dtHash(x, y, 7) % 5 !== 0) continue;
        const px = x * TS + TS / 2,
          py = y * TS + TS * 0.55,
          fl =
            0.8 + 0.2 * Math.sin(t * 9 + x * 1.7) + 0.08 * Math.sin(t * 23 + y);
        ctx.fillStyle = "#2a2420";
        ctx.fillRect(px - 2.5, py - 2, 5, 10);
        ctx.fillStyle = "#4a3a30";
        ctx.fillRect(px - 5, py + 6, 10, 3);
        ctx.fillStyle = col;
        ctx.beginPath();
        ctx.moveTo(px - 4, py - 2);
        ctx.quadraticCurveTo(px - 5, py - 10 * fl, px, py - 15 * fl);
        ctx.quadraticCurveTo(px + 5, py - 10 * fl, px + 4, py - 2);
        ctx.fill();
        ctx.fillStyle = "#fff3c4";
        ctx.beginPath();
        ctx.ellipse(px, py - 5, 1.8, 3.5 * fl, 0, 0, 6.283);
        ctx.fill();
        ctx.globalCompositeOperation = "lighter";
        ctx.globalAlpha = 0.5 * fl;
        const R2 = TS * 3.2;
        ctx.drawImage(gl, px - R2, py + 8 - R2, R2 * 2, R2 * 2);
        ctx.globalAlpha = 1;
        ctx.globalCompositeOperation = "source-over";
      }
  }

  /* ===== environment props: vases (cover; internal kind still 'crate'), TNT barrels, TNT barrels (explode when shot), spike traps ===== */
  let _inBoom = false;
  const PCRATE = 4,
    PTNT = 5;
  function propAt(gx, gy) {
    const L = R.lv;
    return L && L.pmap ? L.pmap.get(gy * MW + gx) : undefined;
  }
  function roomConnected(r) {
    const t = R.lv.t;
    let total = 0,
      st = null;
    for (let j = 0; j < RH; j++)
      for (let i = 0; i < RW; i++)
        if (t[(r.y + j) * MW + r.x + i] === 1) {
          total++;
          if (!st) st = [i, j];
        }
    if (!st) return true;
    const seen = new Uint8Array(RW * RH),
      stk = [st];
    seen[st[1] * RW + st[0]] = 1;
    let n = 1;
    while (stk.length) {
      const [x, y] = stk.pop();
      for (const [dx, dy] of DIRS) {
        const nx = x + dx,
          ny = y + dy;
        if (
          nx < 0 ||
          ny < 0 ||
          nx >= RW ||
          ny >= RH ||
          seen[ny * RW + nx] ||
          t[(r.y + ny) * MW + r.x + nx] !== 1
        )
          continue;
        seen[ny * RW + nx] = 1;
        n++;
        stk.push([nx, ny]);
      }
    }
    return n === total;
  }
  /* ===== hand-built room layouts: C crate, T TNT barrel, ^ spike trap (each room picks one, flipped at random) ===== */
  const ROOM_TPL = {
    combat: [
      {
        n: "corners",
        r: [
          "...............",
          ".CC.........CC.",
          ".C...........C.",
          "...............",
          ".......T.......",
          "...............",
          ".C...........C.",
          ".CC.........CC.",
          "...............",
        ],
      },
      {
        n: "crossfire",
        r: [
          "...............",
          "...............",
          "..^.........^..",
          "......CCC......",
          "....T.....T....",
          "......CCC......",
          "..^.........^..",
          "...............",
          "...............",
        ],
      },
      {
        n: "lanes",
        r: [
          "...............",
          "...............",
          ".CCC.......CCC.",
          "...............",
          "......T.T......",
          "...............",
          ".CCC.......CCC.",
          "...............",
          "...............",
        ],
      },
      {
        n: "columns",
        r: [
          "...............",
          "....C.....C....",
          "....C..^..C....",
          "...............",
          ".......T.......",
          "...............",
          "....C..^..C....",
          "....C.....C....",
          "...............",
        ],
      },
      {
        n: "diamond",
        r: [
          "...............",
          "...............",
          "..CC.......CC..",
          "......^.^......",
          ".......^.......",
          "......^.^......",
          "..CC.......CC..",
          "...............",
          "...............",
        ],
      },
      {
        n: "bunker",
        r: [
          "...............",
          "...............",
          "....CCC.CCC....",
          "....C.....C....",
          "......T.T......",
          "....C.....C....",
          "....CCC.CCC....",
          "...............",
          "...............",
        ],
      },
      {
        n: "barricades",
        r: [
          "...............",
          ".CC............",
          "...CC..........",
          "......^........",
          ".......T.......",
          "........^......",
          "..........CC...",
          "............CC.",
          "...............",
        ],
      },
      {
        n: "posts",
        r: [
          "...............",
          "...C.......C...",
          "...............",
          "..^...C.C...^..",
          ".......T.......",
          "..^...C.C...^..",
          "...............",
          "...C.......C...",
          "...............",
        ],
      },
    ],
    elite: [
      {
        n: "gauntlet",
        r: [
          "...............",
          "...............",
          ".C.C.C...C.C.C.",
          "..^.........^..",
          "......T.T......",
          "..^.........^..",
          ".C.C.C...C.C.C.",
          "...............",
          "...............",
        ],
      },
      {
        n: "fortress",
        r: [
          "...............",
          "...............",
          "..CCC.....CCC..",
          "..C....^....C..",
          ".......T.......",
          "..C....^....C..",
          "..CCC.....CCC..",
          "...............",
          "...............",
        ],
      },
      {
        n: "bunker",
        r: [
          "...............",
          "...............",
          "....CCC.CCC....",
          "....C.....C....",
          "......T.T......",
          "....C.....C....",
          "....CCC.CCC....",
          "...............",
          "...............",
        ],
      },
    ],
    start: [
      {
        n: "cozy",
        r: [
          "...............",
          "...............",
          ".CC.........CC.",
          "...............",
          "...............",
          "...............",
          ".CC.........CC.",
          "...............",
          "...............",
        ],
      },
      {
        n: "posts",
        r: [
          "...............",
          "...C.......C...",
          "...............",
          "...............",
          "...............",
          "...............",
          "...............",
          "...C.......C...",
          "...............",
        ],
      },
      {
        n: "lowwall",
        r: [
          "...............",
          "...............",
          "...CCC...CCC...",
          "...............",
          "...............",
          "...............",
          "...CCC...CCC...",
          "...............",
          "...............",
        ],
      },
    ],
    boss: [
      {
        n: "arena",
        r: [
          "...............",
          "..T.........T..",
          "...............",
          "..C.........C..",
          "...............",
          "..C.........C..",
          "...............",
          "..T.........T..",
          "...............",
        ],
      },
      {
        n: "pillars",
        r: [
          "...............",
          "...............",
          "..CC.......CC..",
          "..CC.......CC..",
          "...............",
          "..CC.......CC..",
          "..CC.......CC..",
          "..T.........T..",
          "...............",
        ],
      },
    ],
  };
  const tplUsed = {};
  function pickTemplate(kind) {
    const pool = ROOM_TPL[kind] || ROOM_TPL.combat,
      used = tplUsed[kind] || (tplUsed[kind] = []);
    let c = pool.filter((t) => !used.includes(t.n));
    if (!c.length) {
      used.length = 0;
      c = pool.slice();
    }
    const t = choice(c);
    used.push(t.n);
    return t;
  }
  function addProps(L) {
    L.props = [];
    L.traps = [];
    L.scorch = [];
    L.pmap = new Map();
    const t = L.t;
    for (const k in tplUsed) tplUsed[k].length = 0;
    const old = R.lv;
    R.lv = L; // helpers read R.lv
    try {
      for (const r of L.rooms) {
        if (
          r.type !== "combat" &&
          r.type !== "elite" &&
          r.type !== "boss" &&
          r.type !== "start"
        )
          continue;
        const safeCentre = r.type === "start" || r.type === "boss";
        const ok = (i, j) =>
          i >= 1 &&
          j >= 1 &&
          i <= RW - 2 &&
          j <= RH - 2 &&
          !zoneFree(i, j) &&
          t[(r.y + j) * MW + r.x + i] === 1 &&
          !(safeCentre && Math.abs(i - 7) <= 2 && Math.abs(j - 4) <= 1);
        const put = (i, j, kind) => {
          if (!ok(i, j)) return false;
          t[(r.y + j) * MW + r.x + i] = kind;
          if (!roomConnected(r)) {
            t[(r.y + j) * MW + r.x + i] = 1;
            return false;
          }
          const p = {
            gx: r.x + i,
            gy: r.y + j,
            k: kind === PTNT ? "tnt" : "crate",
            hp: kind === PTNT ? 6 : 50,
            max: kind === PTNT ? 6 : 50,
            flash: 0,
            fuse: 0,
            rm: r,
          };
          L.props.push(p);
          L.pmap.set(p.gy * MW + p.gx, p);
          return true;
        };
        let rows = pickTemplate(r.type).r.slice();
        if (Math.random() < 0.5)
          rows = rows.map((s) => s.split("").reverse().join("")); // mirror left/right
        if (Math.random() < 0.5) rows.reverse(); // mirror top/bottom
        for (let j = 0; j < RH; j++)
          for (let i = 0; i < RW; i++) {
            const ch = rows[j][i];
            if (ch === "C") put(i, j, PCRATE);
            else if (ch === "T") put(i, j, PTNT);
            else if (
              ch === "^" &&
              ok(i, j) &&
              !L.pmap.has((r.y + j) * MW + r.x + i)
            )
              L.traps.push({
                gx: r.x + i,
                gy: r.y + j,
                o: ((i * 5 + j * 3) % 8) * 0.42,
                cyc: -1,
                rm: r,
              });
          }
      }
    } finally {
      R.lv = old;
    }
  }
  {
    const _gl = genLevel;
    genLevel = function (layer) {
      const L = _gl(layer);
      try {
        addProps(L);
      } catch (e) {
        console.error("props", e);
        L.props = L.props || [];
        L.traps = L.traps || [];
        L.scorch = L.scorch || [];
        L.pmap = L.pmap || new Map();
      }
      return L;
    };
  }
  function removeProp(p) {
    const L = R.lv;
    L.t[p.gy * MW + p.gx] = 1;
    L.pmap.delete(p.gy * MW + p.gx);
    const i = L.props.indexOf(p);
    if (i >= 0) L.props.splice(i, 1);
    dirtyChunks(L, p.gx, p.gy, p.gx, p.gy);
    R.dirtyDist = true;
  }
  function propLocked(p) {
    const r = p.rm;
    return (
      !!r &&
      r.state === "idle" &&
      (r.type === "combat" || r.type === "elite" || r.type === "boss")
    );
  } // crates / TNT can't be shot or blasted before the fight starts
  function propDamage(p, dmg) {
    if (p.dead || propLocked(p)) return;
    p.hp -= dmg;
    p.flash = 0.12;
    if (p.hp > 0) return;
    const x = cx(p.gx),
      y = cx(p.gy);
    if (p.k === "crate") {
      removeProp(p);
      burst(x, y, "#c8683a", 12, 220);
      burst(x, y, "#8a3f1f", 8, 160);
      burst(x, y, "#e8a46a", 4, 260);
      sfx("hit");
      if (Math.random() < 0.4) dropOrb(x, y, "e", 2);
    } else if (!p.fuse || p.fuse > 0.09) {
      p.fuse = 0.09;
    }
  }
  // melee: crates break, TNT gets a lit fuse (runs a delay, so you can get away) instead of going off instantly
  const TNT_MELEE_FUSE = 1.6;
  function propMelee(pr, dmg) {
    if (pr.dead || propLocked(pr)) return;
    if (pr.k === "crate") {
      propDamage(pr, dmg);
      return;
    }
    pr.flash = 0.12;
    sfx("hit");
    if (!pr.fuse) {
      pr.fuse = TNT_MELEE_FUSE;
      ring(cx(pr.gx), cx(pr.gy), 30, "#ffd166", 0.3);
    }
  }
  function tntBoom(p) {
    const x = cx(p.gx),
      y = cx(p.gy),
      rad = TS * 2.7;
    p.dead = true;
    removeProp(p);
    R.lv.scorch.push({ x, y, r: TS * 1.1 });
    _inBoom = true;
    try {
      explode(x, y, rad, 95, "p");
    } finally {
      _inBoom = false;
    }
    ring(x, y, rad, "#ff9f43", 0.45);
    burst(x, y, "#ff6b2b", 26, 420);
    R.shake = Math.max(R.shake, 16);
    R.punch = Math.max(R.punch || 0, 0.8);
    const d = Math.hypot(R.p.x - x, R.p.y - y);
    if (d < rad + R.p.r) hurtP(30);
    propsBlast(x, y, rad, 90, true);
  }
  function propsBlast(x, y, rad, dmg, skipSelf) {
    const L = R.lv;
    if (!L || !L.props || !L.props.length) return;
    for (const p of L.props.slice()) {
      const d = Math.hypot(cx(p.gx) - x, cx(p.gy) - y);
      if (d < rad + TS * 0.4)
        propDamage(p, dmg * (1 - 0.3 * Math.min(1, d / rad)));
    }
  }
  function propHit(b) {
    const L = R.lv;
    if (!L || !L.pmap) return;
    const p = L.pmap.get(Math.floor(b.y / TS) * MW + Math.floor(b.x / TS));
    if (p) propDamage(p, b.own === "p" ? Math.max(10, b.dmg) : b.dmg * 0.5);
  }
  {
    const _e3 = explode;
    explode = function (x, y, rad, dmg, own) {
      _e3(x, y, rad, dmg, own);
      if (!_inBoom) propsBlast(x, y, rad, dmg);
    };
  }
  function trapState(tr) {
    if (!tr.rm || tr.rm.state !== "active") return 0;
    const ph = (R.t + tr.o) % 3.4;
    return ph < 2.0 ? 0 : ph < 2.5 ? 1 : 2;
  } // 0 down, 1 warning, 2 spikes up
  function propsUpdate(dt) {
    const L = R.lv;
    if (!L || !L.props || R.dead) return;
    for (const p of L.props.slice()) {
      if (p.flash > 0) p.flash -= dt;
      if (p.fuse > 0) {
        p.fuse -= dt;
        if (p.fuse <= 0) tntBoom(p);
      }
    }
    const P = R.p;
    for (const tr of L.traps) {
      if (!L.shown[tr.gy * MW + tr.gx] || trapState(tr) !== 2) continue;
      const x = cx(tr.gx),
        y = cx(tr.gy),
        cyc = Math.floor((R.t + tr.o) / 3.4);
      if (Math.hypot(P.x - x, P.y - y) < TS * 0.42) hurtP(14);
      if (tr.cyc !== cyc) {
        tr.cyc = cyc;
        for (const e of R.en)
          if (e.alive && Math.hypot(e.x - x, e.y - y) < TS * 0.55)
            hitEnemy(e, 22, false, true);
      }
    }
  }
  {
    const _ub3 = updateBullets;
    updateBullets = function (dt) {
      _ub3(dt);
      propsUpdate(dt);
    };
  }
  function rgProps(L, x0, x1, y0, y1, sh) {
    if (!L.props) return;
    const T = R.t;
    if (L.scorch.length) {
      const ss = scorchSpr();
      for (let i = 0; i < L.scorch.length; i++) {
        const c = L.scorch[i];
        if (
          c.x < x0 * TS - 80 ||
          c.x > x1 * TS + 80 ||
          c.y < y0 * TS - 80 ||
          c.y > y1 * TS + 80
        )
          continue;
        ctx.drawImage(ss, c.x - c.r, c.y - c.r, c.r * 2, c.r * 2);
      }
    }
    for (const tr of L.traps) {
      if (
        tr.gx < x0 ||
        tr.gx > x1 ||
        tr.gy < y0 ||
        tr.gy > y1 ||
        !sh[tr.gy * MW + tr.gx]
      )
        continue;
      const x = cx(tr.gx),
        y = cx(tr.gy),
        st = trapState(tr);
      ctx.fillStyle = "#15171d";
      ctx.fillRect(x - 17, y - 17, 34, 34);
      ctx.strokeStyle =
        st === 1
          ? "rgba(255,70,70," + (0.5 + 0.5 * Math.sin(T * 30)) + ")"
          : "#3a3f4f";
      ctx.lineWidth = 2;
      ctx.strokeRect(x - 16, y - 16, 32, 32);
      for (let i = 0; i < 4; i++) {
        const sx = x + (i % 2 ? 8 : -8),
          sy = y + (i > 1 ? 8 : -8);
        if (st === 2) {
          ctx.fillStyle = "#d6dbe6";
          ctx.beginPath();
          ctx.moveTo(sx - 4, sy + 5);
          ctx.lineTo(sx, sy - 11);
          ctx.lineTo(sx + 4, sy + 5);
          ctx.fill();
          ctx.fillStyle = "#8b90a0";
          ctx.beginPath();
          ctx.moveTo(sx, sy - 11);
          ctx.lineTo(sx + 4, sy + 5);
          ctx.lineTo(sx, sy + 5);
          ctx.fill();
        } else if (st === 1) {
          ctx.fillStyle = "#ff6b6b";
          ctx.beginPath();
          ctx.moveTo(sx - 3, sy + 3);
          ctx.lineTo(sx, sy - 3);
          ctx.lineTo(sx + 3, sy + 3);
          ctx.fill();
        } else {
          ctx.fillStyle = "#05060a";
          ctx.beginPath();
          ctx.arc(sx, sy, 2.6, 0, 6.283);
          ctx.fill();
        }
      }
    }
    for (const p of L.props) {
      if (
        p.gx < x0 ||
        p.gx > x1 ||
        p.gy < y0 ||
        p.gy > y1 ||
        !sh[p.gy * MW + p.gx]
      )
        continue;
      const x = cx(p.gx),
        y = cx(p.gy),
        dmg = 1 - p.hp / p.max;
      ctx.fillStyle = "rgba(0,0,0,0.4)";
      ctx.beginPath();
      ctx.ellipse(x + 2, y + 17, 19, 7, 0, 0, 6.283);
      ctx.fill();
      if (p.k === "crate") {
        // breakable vase (Dungeon Gathering pack); cracks show as it takes damage
        const fr = (((T * 8) | 0) + p.gx * 5 + p.gy * 3) % 16;
        pkDraw(PK.vase, fr * 16, 0, 16, 16, x - 24, y - 28, 48, 48);
        if (dmg > 0.3) {
          ctx.strokeStyle = "rgba(40,16,8,0.85)";
          ctx.lineWidth = 1.6;
          ctx.beginPath();
          ctx.moveTo(x - 4, y - 12);
          ctx.lineTo(x + 1, y - 3);
          ctx.lineTo(x - 5, y + 3);
          ctx.lineTo(x - 1, y + 10);
          ctx.stroke();
        }
        if (dmg > 0.6) {
          ctx.beginPath();
          ctx.moveTo(x + 7, y - 10);
          ctx.lineTo(x + 3, y);
          ctx.lineTo(x + 9, y + 9);
          ctx.stroke();
        }
      } else {
        const warn = p.fuse > 0 || p.hp < p.max,
          blink = warn && Math.floor(T * 14) % 2;
        ctx.fillStyle = "#6e1218";
        ctx.beginPath();
        ctx.arc(x, y, 19, 0, 6.283);
        ctx.fill();
        ctx.fillStyle = blink ? "#ffd166" : "#c4262e";
        ctx.beginPath();
        ctx.arc(x, y, 16, 0, 6.283);
        ctx.fill();
        ctx.strokeStyle = "#3a0a0e";
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.arc(x, y, 10.5, 0, 6.283);
        ctx.stroke();
        ctx.fillStyle = "#fff";
        ctx.font = "800 10px system-ui, sans-serif";
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.fillText("TNT", x, y + 0.5);
        ctx.strokeStyle = "#ffd166";
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(x + 8, y - 15);
        ctx.lineTo(x + 12, y - 21);
        ctx.stroke();
        ctx.fillStyle =
          "rgba(255,200,80," + (0.5 + 0.4 * Math.sin(T * 12 + p.gx)) + ")";
        ctx.beginPath();
        ctx.arc(x + 12.5, y - 22, 2.6, 0, 6.283);
        ctx.fill();
      }
      if (p.flash > 0) {
        ctx.fillStyle = "rgba(255,255,255,0.55)";
        ctx.beginPath();
        ctx.ellipse(x, y + 1, 15, 18, 0, 0, 6.283);
        ctx.fill();
      }
    }
  }
  // background = the pack's void colour (#181425), tinted exactly like the wall tiles so the two always match
  const _dtVoid = {};
  function dtVoid(th) {
    const k = THEMES.indexOf(th);
    if (k < 0 || !DTEX[k]) return "#181425";
    if (_dtVoid[k]) return _dtVoid[k];
    const h = DTEX[k].wt,
      m = [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16)),
      v = [24, 20, 37];
    return (_dtVoid[k] =
      "rgb(" + v.map((c, i) => Math.round((c * m[i]) / 255)).join(",") + ")");
  }
  /* ===== decor: vases and side torches (water spouts disabled for now) ===== */
  function addDecor(L) {
    L.vases = [];
    L.spouts = [];
    L._sideT = null;
    const t = L.t;
    for (const r of L.rooms) {
      if (r.type !== "treasure" && r.type !== "shop" && r.type !== "shrine")
        continue;
      let n = 0;
      for (const [i, j] of [
        [1, 1],
        [RW - 2, 1],
        [1, RH - 2],
        [RW - 2, RH - 2],
        [2, 1],
        [RW - 3, RH - 2],
      ]) {
        if (n >= 3 || zoneFree(i, j)) continue;
        const gx = r.x + i,
          gy = r.y + j;
        if (t[gy * MW + gx] !== 1 || Math.random() >= 0.75) continue;
        // same solid, breakable vase as the combat rooms (drawn and damaged as a 'crate' prop)
        t[gy * MW + gx] = PCRATE;
        const old = R.lv;
        R.lv = L;
        const open = roomConnected(r);
        R.lv = old;
        if (!open) {
          t[gy * MW + gx] = 1;
          continue;
        }
        const p = {
          gx,
          gy,
          k: "crate",
          hp: 50,
          max: 50,
          flash: 0,
          fuse: 0,
          rm: r,
        };
        L.props.push(p);
        L.pmap.set(gy * MW + gx, p);
        n++;
      }
    }
  }
  {
    const _g2 = genLevel;
    genLevel = function (layer) {
      const L = _g2(layer);
      try {
        addDecor(L);
      } catch (e) {
        console.error("decor", e);
        L.vases = L.vases || [];
        L.spouts = L.spouts || [];
      }
      return L;
    };
  }
  function rgFloorDecor(L, x0, x1, y0, y1, sh, t) {
    for (const v of L.vases || []) {
      if (
        v.gx < x0 ||
        v.gx > x1 ||
        v.gy < y0 ||
        v.gy > y1 ||
        !sh[v.gy * MW + v.gx]
      )
        continue;
      pkDraw(
        PK.vase,
        ((((t * 8) | 0) + v.ph) % 16) * 16,
        0,
        16,
        16,
        v.gx * TS + TS / 2 - 20,
        v.gy * TS + TS / 2 - 24,
        40,
        40,
      );
    }
  }
  function rgWallDecor(L, x0, x1, y0, y1, sh, t, tx) {
    const t0 = L.t,
      wn = L.wNear;
    if (!L._sideT) {
      // torches on side walls, picked once per level
      const a = [];
      for (let y = 1; y < MH - 1; y++)
        for (let x = 1; x < MW - 1; x++) {
          const q = y * MW + x;
          if (t0[q] !== 0 || !wn[q] || t0[q - MW] !== 0 || t0[q + MW] !== 0)
            continue;
          if (t0[q + 1] === 1 && t0[q - 1] === 0 && dtHash(x, y, 31) % 9 === 0)
            a.push(x, y, 0);
          else if (
            t0[q - 1] === 1 &&
            t0[q + 1] === 0 &&
            dtHash(x, y, 33) % 9 === 0
          )
            a.push(x, y, 1);
        }
      L._sideT = a;
    }
    const gl = tx ? dtGlow(DT_TORCH[tx.k]) : null,
      R2 = TS * 2.4,
      on = [];
    for (let i = 0; i < L._sideT.length; i += 3) {
      const x = L._sideT[i],
        y = L._sideT[i + 1],
        d = L._sideT[i + 2];
      if (x < x0 || x > x1 || y < y0 || y > y1 || !sh[y * MW + x]) continue;
      pkDraw(
        d ? PK.torchL : PK.torchR,
        (((((t * 10 + x * 3 + y) | 0) % 8) + 8) % 8) * 16,
        0,
        16,
        16,
        x * TS + (d ? -4 : 4),
        y * TS + 2,
        TS,
        TS,
      );
      on.push(x, y, d);
    }
    if (gl && on.length) {
      ctx.globalCompositeOperation = "lighter";
      for (let i = 0; i < on.length; i += 3) {
        const px = on[i] * TS + TS / 2 + (on[i + 2] ? 10 : -10),
          py = on[i + 1] * TS + TS * 0.45,
          fl = 0.8 + 0.2 * Math.sin(t * 9 + on[i] * 1.7);
        ctx.globalAlpha = 0.35 * fl;
        ctx.drawImage(gl, px - R2, py - R2, R2 * 2, R2 * 2);
      }
      ctx.globalAlpha = 1;
      ctx.globalCompositeOperation = "source-over";
    }
  }
  function rgDraw() {
    const t = performance.now() / 1000,
      z = Z() * (1 + (R.punch || 0) * 0.03),
      W = winW,
      H = winH,
      p = R.p,
      th = R.theme,
      L = R.lv;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.fillStyle = dtVoid(th);
    ctx.fillRect(0, 0, W, H);
    ctx.setTransform(dpr * z, 0, 0, dpr * z, 0, 0);
    const vw = W / z,
      vh = H / z,
      ox = R.shake > 0 ? (Math.random() - 0.5) * R.shake * OPT.shake : 0,
      oy = R.shake > 0 ? (Math.random() - 0.5) * R.shake * OPT.shake : 0;
    ctx.save();
    ctx.translate(-R.cam.x + ox, -R.cam.y + oy);
    const x0 = Math.max(0, Math.floor(R.cam.x / TS) - 1),
      x1 = Math.min(MW - 1, Math.floor((R.cam.x + vw) / TS) + 1),
      y0 = Math.max(0, Math.floor(R.cam.y / TS) - 1),
      y1 = Math.min(MH - 1, Math.floor((R.cam.y + vh) / TS) + 1);
    // floor (chunked offscreen layer)
    const sh = R.shown,
      tx = rgTex(th);
    if (tx) rgAuto(L, tx);
    const cx0 = x0 >> 4,
      cx1 = x1 >> 4,
      cy0 = y0 >> 4,
      cy1 = y1 >> 4;
    ctx.imageSmoothingEnabled = true;
    for (let cy = cy0; cy <= cy1; cy++)
      for (let cx = cx0; cx <= cx1; cx++) {
        const ch = getChunk(L, th, tx, cx, cy);
        if (ch.hasFl) ctx.drawImage(ch.fl, cx * CT * TS, cy * CT * TS);
        if (tx && tx.k === 1 && ch.embers.length) {
          const em = ch.embers;
          for (let i = 0; i < em.length; i += 3) {
            ctx.fillStyle =
              "rgba(255,120,40," +
              (0.25 + 0.12 * Math.sin(t * 3 + em[i + 2])) +
              ")";
            ctx.beginPath();
            ctx.ellipse(em[i], em[i + 1], 4, 2.4, 0, 0, 6.283);
            ctx.fill();
          }
        }
      }
    rgProps(L, x0, x1, y0, y1, sh);
    rgFloorDecor(L, x0, x1, y0, y1, sh, t);
    // special tiles
    for (const c of L.fountains) {
      const x = cx(c.gx),
        y = cx(c.gy);
      ctx.fillStyle = c.used ? "#2a3040" : "#1c4a63";
      ctx.beginPath();
      ctx.arc(x, y, 17, 0, 6.283);
      ctx.fill();
      ctx.strokeStyle = c.used ? "#3b4560" : "#6bff95";
      ctx.lineWidth = 3;
      ctx.stroke();
      if (!c.used) {
        ctx.fillStyle =
          "rgba(107,255,149," + (0.3 + 0.2 * Math.sin(t * 3)) + ")";
        ctx.beginPath();
        ctx.arc(x, y, 9, 0, 6.283);
        ctx.fill();
      }
    }
    // doors (barred while a room is locked), shop pedestals, altar, portal, spawn warnings
    for (const rm of L.rooms)
      for (const d of rm.doors)
        for (const i of d.tiles) {
          const x = i % MW,
            y = (i / MW) | 0;
          if (x < x0 || x > x1 || y < y0 || y > y1) continue;
          if (L.t[i] === 2) {
            ctx.fillStyle = "#26101a";
            ctx.fillRect(x * TS, y * TS, TS, TS);
            ctx.strokeStyle =
              "rgba(255,80,100," + (0.55 + 0.25 * Math.sin(t * 6)) + ")";
            ctx.lineWidth = 3;
            ctx.beginPath();
            for (let k = 1; k < 4; k++) {
              if (d.dir === 0 || d.dir === 2) {
                ctx.moveTo(x * TS + (k * TS) / 4, y * TS);
                ctx.lineTo(x * TS + (k * TS) / 4, y * TS + TS);
              } else {
                ctx.moveTo(x * TS, y * TS + (k * TS) / 4);
                ctx.lineTo(x * TS + TS, y * TS + (k * TS) / 4);
              }
            }
            ctx.stroke();
            ctx.strokeRect(x * TS + 1.5, y * TS + 1.5, TS - 3, TS - 3);
          } else if (R.shown[i]) {
            ctx.globalAlpha = 0.1;
            ctx.fillStyle = th.acc;
            ctx.fillRect(x * TS, y * TS, TS, TS);
            ctx.globalAlpha = 1;
          }
        }
    for (const d of L.peds) {
      if (d.sold) continue;
      const x = cx(d.gx),
        y = cx(d.gy),
        I = itemInfo(d),
        bob = Math.sin(t * 3 + d.gx) * 2,
        ok = R.coins >= d.cost;
      ctx.fillStyle = "#14161c";
      ctx.fillRect(x - 19, y - 4, 38, 24);
      ctx.strokeStyle = I.col;
      ctx.lineWidth = 2;
      ctx.strokeRect(x - 19, y - 4, 38, 24);
      ctx.fillStyle = "rgba(0,0,0,0.5)";
      ctx.fillRect(x - 13, y - 30 + bob, 26, 22);
      ctx.strokeRect(x - 13, y - 30 + bob, 26, 22);
      ctx.textAlign = "center";
      ctx.textBaseline = "middle";
      ctx.font = "800 14px system-ui, sans-serif";
      ctx.fillStyle = I.col;
      ctx.fillText(I.ic, x, y - 19 + bob);
      ctx.font = "800 15px system-ui, sans-serif";
      ctx.fillStyle = ok ? "#ffd166" : "#ff6b6b";
      ctx.fillText("$" + d.cost, x, y + 9);
    }
    for (const a of L.altars) {
      const x = cx(a.gx),
        y = cx(a.gy);
      ctx.fillStyle = a.used ? "#2a3040" : "#3a1020";
      ctx.beginPath();
      ctx.arc(x, y, 18, 0, 6.283);
      ctx.fill();
      ctx.strokeStyle = a.used ? "#3b4560" : "#ff4d6d";
      ctx.lineWidth = 3;
      ctx.stroke();
      if (!a.used) {
        ctx.fillStyle =
          "rgba(255,77,109," + (0.35 + 0.25 * Math.sin(t * 4)) + ")";
        ctx.beginPath();
        ctx.arc(x, y, 8, 0, 6.283);
        ctx.fill();
      }
    }
    if (L.portal) {
      const px = cx(L.portal.gx),
        py = cx(L.portal.gy);
      ctx.save();
      ctx.translate(px, py);
      ctx.fillStyle = "rgba(0,0,0,0.45)";
      ctx.beginPath();
      ctx.arc(0, 0, TS * 0.8, 0, 6.283);
      ctx.fill();
      ctx.strokeStyle = "#c77dff";
      ctx.lineWidth = 3;
      for (let i = 0; i < 3; i++) {
        ctx.beginPath();
        ctx.arc(
          0,
          0,
          TS * (0.3 + i * 0.18) + Math.sin(t * 2 + i) * 2,
          t * (i % 2 ? -1 : 1) + i,
          t * (i % 2 ? -1 : 1) + i + 4.2,
        );
        ctx.stroke();
      }
      ctx.restore();
    }
    for (const s of R.spawns) {
      const x = cx(s.gx),
        y = cx(s.gy),
        k = Math.max(0, 1 - s.t / 0.9),
        big = s.boss;
      ctx.strokeStyle = "rgba(255,80,80," + (0.35 + 0.5 * k) + ")";
      ctx.lineWidth = 3;
      ctx.beginPath();
      ctx.arc(
        x,
        y,
        (big ? 34 : 17) * (1.3 - 0.3 * k) + Math.sin(t * 14) * 2,
        0,
        6.283,
      );
      ctx.stroke();
      ctx.fillStyle = "rgba(255,80,80," + 0.25 * k + ")";
      ctx.beginPath();
      ctx.arc(x, y, big ? 30 : 14, 0, 6.283);
      ctx.fill();
    }
    for (const c of L.chests) {
      const x = cx(c.gx),
        y = cx(c.gy),
        big = c.tier === "large" || c.tier === "boss",
        k = big ? 1.3 : 1,
        trim = c.tier === "boss" ? "#ff5b5b" : big ? "#6bff95" : "#ffd166";
      ctx.save();
      ctx.translate(x, y);
      ctx.scale(k, k);
      ctx.lineWidth = 2;
      if (!c.open) {
        ctx.fillStyle = trim;
        ctx.globalAlpha = 0.15 + 0.1 * Math.sin(t * 4);
        ctx.beginPath();
        ctx.arc(0, 0, 28, 0, 6.283);
        ctx.fill();
        ctx.globalAlpha = 1;
        ctx.fillStyle = "#6b4a22";
        ctx.fillRect(-15, -10, 30, 22);
        ctx.fillStyle = "#9b6b2e";
        ctx.fillRect(-15, -10, 30, 8);
        ctx.fillStyle = trim;
        ctx.fillRect(-3, -4, 6, 8);
        ctx.strokeStyle = trim;
        ctx.strokeRect(-15, -10, 30, 22);
      } else {
        ctx.globalAlpha = 0.65;
        ctx.fillStyle = "#4a3318";
        ctx.fillRect(-15, -4, 30, 16);
        ctx.fillStyle = "#120c06";
        ctx.fillRect(-12, -2, 24, 6);
        ctx.fillStyle = "#9b6b2e";
        ctx.fillRect(-15, -17, 30, 7);
        ctx.strokeStyle = "#77603a";
        ctx.strokeRect(-15, -4, 30, 16);
        ctx.strokeRect(-15, -17, 30, 7);
      }
      ctx.restore();
    }
    // dropped items: rarity beam, floating icon, name when you come close
    for (const d of R.drops) {
      const I = RELICS[d.id],
        k = Math.min(1, d.t / 0.55),
        x = d.sx + (d.x - d.sx) * k,
        y =
          d.sy +
          (d.y - d.sy) * k -
          Math.sin(k * Math.PI) * 70 -
          (k >= 1 ? 6 + Math.sin(t * 3.5 + d.x) * 4 : 0);
      if (k >= 1) {
        ctx.globalCompositeOperation = "lighter";
        ctx.fillStyle = I.col;
        for (const [w, al] of [
          [26, 0.1],
          [12, 0.18],
          [4, 0.45],
        ]) {
          ctx.globalAlpha = al;
          ctx.fillRect(d.x - w / 2, d.y - 150, w, 150);
        }
        ctx.globalAlpha = 0.35;
        ctx.beginPath();
        ctx.ellipse(d.x, d.y + 8, 22, 8, 0, 0, 6.283);
        ctx.fill();
        ctx.globalAlpha = 1;
        ctx.globalCompositeOperation = "source-over";
      }
      ctx.fillStyle = "rgba(10,12,18,0.85)";
      ctx.beginPath();
      ctx.arc(x, y, 18, 0, 6.283);
      ctx.fill();
      ctx.strokeStyle = I.col;
      ctx.lineWidth = 3;
      ctx.stroke();
      ctx.textAlign = "center";
      ctx.textBaseline = "middle";
      ctx.font = "21px system-ui, sans-serif";
      ctx.fillStyle = "#fff";
      ctx.fillText(I.ic, x, y + 1);
      if (k >= 1 && Math.hypot(R.p.x - d.x, R.p.y - d.y) < TS * 3.5) {
        ctx.font = "800 17px system-ui, sans-serif";
        ctx.lineWidth = 4;
        ctx.strokeStyle = "rgba(0,0,0,0.85)";
        ctx.strokeText(I.name, x, y - 32);
        ctx.fillStyle = I.col;
        ctx.fillText(I.name, x, y - 32);
      }
    }
    {
      const ni = nearInteract();
      if (ni) {
        const d = ni.o,
          x = cx(d.gx),
          y = cx(d.gy) - 48;
        const txt =
          ni.t === "ped"
            ? "[E] " + itemInfo(d).name + "  -  $" + d.cost
            : ni.t === "chest"
              ? "[E] Open chest"
              : "[E] Sacrifice " + HPH + " health for an item";
        ctx.font = "700 17px system-ui, sans-serif";
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        const w = ctx.measureText(txt).width + 22;
        ctx.fillStyle = "rgba(10,11,15,0.9)";
        ctx.fillRect(x - w / 2, y - 15, w, 30);
        ctx.fillStyle = "#ffffff";
        ctx.fillText(txt, x, y + 1);
        if (ni.t === "ped" && d.kind === "relic") {
          const sub = RELICS[d.id].desc;
          ctx.font = "600 14px system-ui, sans-serif";
          const w2 = ctx.measureText(sub).width + 18;
          ctx.fillStyle = "rgba(10,11,15,0.9)";
          ctx.fillRect(x - w2 / 2, y - 40, w2, 24);
          ctx.fillStyle = RELICS[d.id].col;
          ctx.fillText(sub, x, y - 27);
        }
      }
    }
    // current tile marker
    // orbs (culled + batched)
    const oL = R.cam.x - 20,
      oR = R.cam.x + vw + 20,
      oT = R.cam.y - 20,
      oB = R.cam.y + vh + 20;
    if (R.orbs.length) {
      for (let i = 0; i < R.orbs.length; i++) {
        const o = R.orbs[i];
        if (
          o.kind === "e" &&
          o.x >= oL &&
          o.x <= oR &&
          o.y >= oT &&
          o.y <= oB
        ) {
          if (
            !pkDraw(
              PK.coin,
              (((((t * 10 + i * 0.37) | 0) % 8) + 8) % 8) * 16,
              0,
              16,
              16,
              o.x - 10,
              o.y - 12,
              20,
              20,
            )
          )
            ctx.drawImage(ICO.coin, o.x - 8, o.y - 8, 16, 16);
        }
      }
      ctx.fillStyle = "#6bff95";
      for (let i = 0; i < R.orbs.length; i++) {
        const o = R.orbs[i];
        if (
          o.kind !== "e" &&
          o.x >= oL &&
          o.x <= oR &&
          o.y >= oT &&
          o.y <= oB
        ) {
          if (
            !pkDraw(
              PK.potion,
              0,
              0,
              16,
              16,
              o.x - 12,
              o.y - 15 + Math.sin(t * 4 + i) * 2,
              24,
              24,
            )
          ) {
            ctx.fillRect(o.x - 5, o.y - 1.5, 10, 3);
            ctx.fillRect(o.x - 1.5, o.y - 5, 3, 10);
          }
        }
      }
    }
    // enemies
    for (const e of R.en) {
      if (
        e.x < R.cam.x - 60 ||
        e.x > R.cam.x + vw + 60 ||
        e.y < R.cam.y - 60 ||
        e.y > R.cam.y + vh + 60
      )
        continue;
      const a = e.act;
      ctx.fillStyle = "rgba(0,0,0,0.35)";
      ctx.beginPath();
      ctx.arc(e.x, e.y + e.r * 0.4, e.r * 0.9, 0, 6.283);
      ctx.fill();
      if (a && a.k === "aim") {
        const len = e.type === "marksman" ? 900 : 360,
          k = 1 - a.t / a.dur;
        ctx.strokeStyle = "rgba(255,90,90," + (0.25 + 0.5 * k) + ")";
        ctx.lineWidth = e.type === "marksman" ? 2 : 3;
        ctx.setLineDash([8, 8]);
        ctx.beginPath();
        ctx.moveTo(e.x, e.y);
        ctx.lineTo(e.x + Math.cos(a.ang) * len, e.y + Math.sin(a.ang) * len);
        ctx.stroke();
        ctx.setLineDash([]);
      }
      if (a && a.k === "swing") {
        const k = 1 - a.t / a.dur;
        ctx.fillStyle = "rgba(255,80,80," + 0.12 * k + ")";
        ctx.beginPath();
        ctx.arc(e.x, e.y, TS * 1.4, 0, 6.283);
        ctx.fill();
        ctx.strokeStyle = "rgba(255,80,80," + (0.3 + 0.5 * k) + ")";
        ctx.lineWidth = 2;
        ctx.stroke();
      }
      if (a && a.k === "fuse") {
        const k = 1 - a.t / a.dur;
        ctx.strokeStyle =
          "rgba(255,224,102," + (0.4 + 0.5 * Math.abs(Math.sin(t * 18))) + ")";
        ctx.lineWidth = 3;
        ctx.setLineDash([6, 6]);
        ctx.beginPath();
        ctx.arc(e.x, e.y, TS * 2.2 * k + 10, 0, 6.283);
        ctx.stroke();
        ctx.setLineDash([]);
      }
      if (a && a.k === "charge" && a.ph === 0) {
        const k = 1 - a.t / a.dur;
        ctx.strokeStyle = "rgba(255,123,84," + (0.25 + 0.5 * k) + ")";
        ctx.lineWidth = e.r * 1.4;
        ctx.beginPath();
        ctx.moveTo(e.x, e.y);
        ctx.lineTo(e.x + Math.cos(a.ang) * 700, e.y + Math.sin(a.ang) * 700);
        ctx.stroke();
      }
      if (a && a.k === "stomp") {
        const k = 1 - a.t / a.dur;
        ctx.fillStyle = "rgba(255,123,84," + 0.15 * k + ")";
        ctx.beginPath();
        ctx.arc(e.x, e.y, TS * 2.8, 0, 6.283);
        ctx.fill();
        ctx.strokeStyle = "rgba(255,123,84," + (0.3 + 0.5 * k) + ")";
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.arc(e.x, e.y, TS * 2.8 * k, 0, 6.283);
        ctx.stroke();
      }
      if (a && (a.k === "ring" || a.k === "burst" || a.k === "spiral")) {
        ctx.strokeStyle =
          "rgba(199,125,255," + (0.4 + 0.4 * Math.sin(t * 14)) + ")";
        ctx.lineWidth = 4;
        ctx.beginPath();
        ctx.arc(e.x, e.y, e.r + 8, 0, 6.283);
        ctx.stroke();
      }
      if (a && a.k === "lunge" && a.ph === 0) {
        const k = 1 - a.t / a.dur;
        ctx.strokeStyle = "rgba(76,201,240," + (0.2 + 0.55 * k) + ")";
        ctx.lineWidth = e.r * 1.2;
        ctx.lineCap = "round";
        ctx.beginPath();
        ctx.moveTo(e.x, e.y);
        ctx.lineTo(e.x + Math.cos(a.ang) * 230, e.y + Math.sin(a.ang) * 230);
        ctx.stroke();
        ctx.lineCap = "butt";
      }
      if (a && a.k === "volley") {
        const k = 1 - a.t / a.dur,
          n = R.layer >= 4 ? 8 : 6;
        ctx.strokeStyle = "rgba(255,159,107," + (0.25 + 0.5 * k) + ")";
        ctx.lineWidth = 3;
        ctx.setLineDash([6, 6]);
        ctx.beginPath();
        for (let i = 0; i < n; i++) {
          const an = a.off + (i / n) * 6.283;
          ctx.moveTo(e.x, e.y);
          ctx.lineTo(e.x + Math.cos(an) * 200, e.y + Math.sin(an) * 200);
        }
        ctx.stroke();
        ctx.setLineDash([]);
      }
      if (e.type === "mender" && e.beam && e.beam.alive) {
        ctx.strokeStyle =
          "rgba(107,255,149," + (0.35 + 0.3 * Math.sin(t * 12)) + ")";
        ctx.lineWidth = 3;
        ctx.setLineDash([5, 5]);
        ctx.lineDashOffset = -t * 40;
        ctx.beginPath();
        ctx.moveTo(e.x, e.y);
        ctx.lineTo(e.beam.x, e.beam.y);
        ctx.stroke();
        ctx.setLineDash([]);
        ctx.lineDashOffset = 0;
      }
      if (e.slow > 0) {
        ctx.strokeStyle = "rgba(139,225,255,0.7)";
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.arc(e.x, e.y, e.r + 4, 0, 6.283);
        ctx.stroke();
      }
      if (a && a.k === "blink")
        ctx.globalAlpha = 0.25 + 0.45 * Math.abs(Math.sin(t * 28));
      drawShape(e, t, a);
      ctx.globalAlpha = 1;
      if (e.shield > 0) {
        const sk = e.shield / e.maxShield;
        ctx.strokeStyle = "rgba(139,225,255," + (0.35 + 0.4 * sk) + ")";
        ctx.lineWidth = 2 + 3 * sk;
        ctx.beginPath();
        ctx.arc(e.x, e.y, e.r + 7, 0, 6.283);
        ctx.stroke();
      }
      if (e.daze > 0) {
        for (let i = 0; i < 3; i++) {
          const an = t * 6 + i * 2.094;
          ctx.fillStyle = "#ffd166";
          ctx.beginPath();
          ctx.arc(
            e.x + Math.cos(an) * (e.r + 2),
            e.y - e.r - 6 + Math.sin(an) * 4,
            3,
            0,
            6.283,
          );
          ctx.fill();
        }
      }
      if (
        a &&
        a.ph !== 1 &&
        a.dur >= 0.35 &&
        a.dur - a.t < 0.3 &&
        a.k !== "spiral" &&
        a.k !== "burst"
      ) {
        const ak = Math.max(0, (a.dur - a.t) / 0.3),
          ay = e.y - e.r - 30 - 8 * Math.sin(Math.min(1, ak * 1.5) * 3.1416);
        ctx.save();
        ctx.globalAlpha = 1 - 0.4 * ak;
        ctx.font = "900 22px system-ui, sans-serif";
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.lineWidth = 4;
        ctx.strokeStyle = "rgba(0,0,0,0.85)";
        ctx.strokeText("!", e.x, ay);
        ctx.fillStyle = e.type === "bomber" ? "#ffe066" : "#ff4d4d";
        ctx.fillText("!", e.x, ay);
        ctx.restore();
      }
      if (!e.awake) {
        ctx.fillStyle = "rgba(0,0,0,0.4)";
        ctx.beginPath();
        ctx.arc(e.x, e.y, e.r, 0, 6.283);
        ctx.fill();
      }
      if (
        !isBossT(e) &&
        (e.hp < e.maxhp || (e.maxShield && e.shield < e.maxShield))
      ) {
        const bw = e.type === "mite" ? 24 : 36,
          bx = e.x - bw / 2,
          by = e.y - e.r - 12,
          fr = Math.max(0, e.hp / e.maxhp);
        e.hpTr =
          e.hpTr === undefined || e.hp > e.hpTr
            ? e.hp
            : Math.max(e.hp, e.hpTr - e.maxhp * 0.9 * 0.016);
        ctx.fillStyle = "#2b2f3c";
        ctx.fillRect(bx, by, bw, 5);
        if (e.hpTr > e.hp) {
          ctx.fillStyle = "rgba(255,255,255,0.85)";
          ctx.fillRect(bx, by, (bw * e.hpTr) / e.maxhp, 5);
        }
        ctx.fillStyle = e.def.col;
        ctx.fillRect(bx, by, bw * fr, 5);
        if (e.shield > 0) {
          ctx.fillStyle = "#2b2f3c";
          ctx.fillRect(bx, by - 6, bw, 4);
          ctx.fillStyle = "#8be1ff";
          ctx.fillRect(bx, by - 6, (bw * e.shield) / e.maxShield, 4);
        }
      }
    }
    if (R.bul.length) {
      const bL = R.cam.x - 90,
        bR = R.cam.x + vw + 90,
        bT = R.cam.y - 90,
        bB = R.cam.y + vh + 90;
      _bVis.length = 0;
      let trU = 0,
        cU = 0,
        lU = 0;
      for (let i = 0; i < R.bul.length; i++) {
        const b = R.bul[i];
        if (b.x < bL || b.x > bR || b.y < bT || b.y > bB) continue;
        _bVis.push(b);
        const tk = b.col + "|" + b.r;
        let ta = _bTr.get(tk);
        if (!ta) {
          ta = _bTrP[trU++] || (_bTrP[trU - 1] = []);
          ta.length = 0;
          ta._c = b.col;
          ta._r = b.r;
          _bTr.set(tk, ta);
        }
        ta.push(b);
        let ca = _bCol.get(b.col);
        if (!ca) {
          ca = _bColP[cU++] || (_bColP[cU - 1] = []);
          ca.length = 0;
          ca._c = b.col;
          _bCol.set(b.col, ca);
        }
        ca.push(b);
      }
      if (_bVis.length) {
        ctx.globalCompositeOperation = "lighter";
        ctx.lineCap = "round";
        ctx.globalAlpha = 0.5;
        _bTr.forEach((arr) => {
          ctx.strokeStyle = arr._c;
          ctx.lineWidth = arr._r * 1.7;
          ctx.beginPath();
          for (let i = 0; i < arr.length; i++) {
            const b = arr[i],
              sp = Math.sqrt(b.vx * b.vx + b.vy * b.vy) || 1,
              tl = Math.min(80, sp * 0.05) / sp;
            ctx.moveTo(b.x, b.y);
            ctx.lineTo(b.x - b.vx * tl, b.y - b.vy * tl);
          }
          ctx.stroke();
        });
        _bTr.clear();
        ctx.globalAlpha = 0.22;
        _bCol.forEach((arr) => {
          ctx.fillStyle = arr._c;
          ctx.beginPath();
          for (let i = 0; i < arr.length; i++) {
            const b = arr[i],
              rr = b.r * 2.8;
            ctx.moveTo(b.x + rr, b.y);
            ctx.arc(b.x, b.y, rr, 0, 6.2832);
          }
          ctx.fill();
        });
        ctx.globalAlpha = 1;
        ctx.lineCap = "butt";
        ctx.globalCompositeOperation = "source-over";
        _bCol.forEach((arr) => {
          ctx.fillStyle = arr._c;
          ctx.beginPath();
          let hasC = false;
          for (let i = 0; i < arr.length; i++) {
            const b = arr[i];
            if (
              b.own === "p" &&
              b.r >= 5 &&
              b.vx * b.vx + b.vy * b.vy > 2.2e6
            ) {
              let la = _bLine.get(b.col);
              if (!la) {
                la = _bLineP[lU++] || (_bLineP[lU - 1] = []);
                la.length = 0;
                la._c = b.col;
                _bLine.set(b.col, la);
              }
              la.push(b);
            } else if (b.own !== "e") {
              hasC = true;
              ctx.moveTo(b.x + b.r, b.y);
              ctx.arc(b.x, b.y, b.r, 0, 6.2832);
            }
          }
          if (hasC) ctx.fill();
        });
        _bCol.clear();
        if (_bLine.size) {
          ctx.lineWidth = 3;
          _bLine.forEach((arr) => {
            ctx.strokeStyle = arr._c;
            ctx.beginPath();
            for (let i = 0; i < arr.length; i++) {
              const b = arr[i];
              ctx.moveTo(b.x, b.y);
              ctx.lineTo(b.x - b.vx * 0.03, b.y - b.vy * 0.03);
            }
            ctx.stroke();
          });
          _bLine.clear();
        }
        for (let i = 0; i < _bVis.length; i++) {
          const b = _bVis[i];
          if (b.own !== "e") continue;
          const sp = eBulSpr(b.col, b.r * 1.4);
          ctx.save();
          ctx.translate(b.x, b.y);
          ctx.rotate(Math.atan2(b.vy, b.vx));
          ctx.drawImage(sp.c, -sp.hx, -sp.hy, sp.w, sp.h);
          ctx.restore();
        }
      }
    }
    // explosions
    if (R.exps.length) {
      const es = expSpr(),
        eL = R.cam.x - 10,
        eR = R.cam.x + vw + 10,
        eT = R.cam.y - 10,
        eB = R.cam.y + vh + 10;
      for (let i = 0; i < R.exps.length; i++) {
        const x = R.exps[i],
          k = 1 - x.life / x.max,
          rr = x.rad * (0.4 + 0.6 * k);
        if (x.x + rr < eL || x.x - rr > eR || x.y + rr < eT || x.y - rr > eB)
          continue;
        const d = rr * (192 / 90);
        ctx.globalAlpha = Math.max(0, 1 - k);
        ctx.drawImage(es, x.x - d * 0.5, x.y - d * 0.5, d, d);
      }
      ctx.globalAlpha = 1;
    }
    if (R.trail)
      for (const q of R.trail) {
        ctx.globalAlpha = q.a * 0.55;
        ctx.fillStyle = "#4cc9f0";
        ctx.beginPath();
        ctx.arc(q.x, q.y, p.r * (0.55 + q.a), 0, 6.283);
        ctx.fill();
      }
    ctx.globalAlpha = 1;
    if (!R.dead) {
      ctx.globalCompositeOperation = "lighter";
      const ar = p.r * 3.4;
      ctx.drawImage(playerAura(), p.x - ar, p.y - ar, ar * 2, ar * 2);
      ctx.globalCompositeOperation = "source-over";
    }
    if (R.dome > 0 && !R.dead) {
      ctx.strokeStyle =
        "rgba(155,231,255," + (0.5 + 0.3 * Math.sin(t * 12)) + ")";
      ctx.lineWidth = 3;
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r + 12, 0, 6.283);
      ctx.stroke();
    }
    if (R.freeze > 0) {
      ctx.fillStyle = "rgba(199,125,255,0.07)";
      ctx.fillRect(R.cam.x - 50, R.cam.y - 50, vw + 100, vh + 100);
    }
    classDraw(t);
    // player
    if (!R.dead) {
      ctx.fillStyle = "rgba(0,0,0,0.35)";
      ctx.beginPath();
      ctx.arc(p.x, p.y + p.r * 0.4, p.r * 0.9, 0, 6.283);
      ctx.fill();
      const flick = p.inv > 0 && Math.floor(t * 20) % 2,
        W2 = GUNS[p.wid] || { col: "#fff" };
      ctx.globalAlpha = flick ? 0.4 : 1;
      drawPlayerShape(p);
      if (isMelee(p)) drawBlade(p);
      if (!isMelee(p)) {
        ctx.strokeStyle = W2.col;
        ctx.lineWidth = p.wid === "sniper" ? 5 : 5;
        ctx.lineCap = "round";
        const bl =
          W2.bl || (p.wid === "sniper" ? 24 : p.wid === "pistol" ? 12 : 17);
        ctx.beginPath();
        ctx.moveTo(p.x + Math.cos(p.aim) * 8, p.y + Math.sin(p.aim) * 8);
        ctx.lineTo(
          p.x + Math.cos(p.aim) * (p.r + bl - 8),
          p.y + Math.sin(p.aim) * (p.r + bl - 8),
        );
        ctx.stroke();
        ctx.lineCap = "butt";
      }
      if (p.reload > 0) {
        ctx.strokeStyle = "#9be7ff";
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.arc(
          p.x,
          p.y,
          p.r + 6,
          -Math.PI / 2,
          -Math.PI / 2 + 6.283 * (1 - p.reload / p.reloadMax),
        );
        ctx.stroke();
      }
      ctx.globalAlpha = 1;
      if (p.wid === "sniper") {
        ctx.strokeStyle = "rgba(125,255,125,0.3)";
        ctx.lineWidth = 1.5;
        ctx.setLineDash([10, 8]);
        let d = 0;
        const ca = Math.cos(p.aim),
          sa = Math.sin(p.aim);
        while (d < 1400 && !solid(p.x + ca * d, p.y + sa * d)) d += 10;
        ctx.beginPath();
        ctx.moveTo(p.x + ca * 30, p.y + sa * 30);
        ctx.lineTo(p.x + ca * d, p.y + sa * d);
        ctx.stroke();
        ctx.setLineDash([]);
      }
    }
    if (R.st.orbit && !R.dead) {
      const n = Math.min(8, 1 + R.st.orbit);
      for (let i = 0; i < n; i++) {
        const [x, y, a] = orbitPos(i, n);
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(a + 1.5708);
        ctx.fillStyle = "#ffd6d6";
        ctx.strokeStyle = "#ff5b5b";
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(14, 0);
        ctx.lineTo(0, -5);
        ctx.lineTo(-10, 0);
        ctx.lineTo(0, 5);
        ctx.closePath();
        ctx.fill();
        ctx.stroke();
        ctx.restore();
      }
    }
    for (const m of R.msl) {
      ctx.save();
      ctx.translate(m.x, m.y);
      ctx.rotate(Math.atan2(m.vy, m.vx));
      ctx.fillStyle = "#ffffff";
      ctx.strokeStyle = "#ff7b54";
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.moveTo(10, 0);
      ctx.lineTo(-7, -5);
      ctx.lineTo(-4, 0);
      ctx.lineTo(-7, 5);
      ctx.closePath();
      ctx.fill();
      ctx.stroke();
      ctx.restore();
    }
    // fx (two-pass batching: single 'lighter' pass for sparks/rings, then 'source-over' for ghosts/text)
    const fxL = R.cam.x - 80,
      fxR = R.cam.x + vw + 80,
      fxT = R.cam.y - 80,
      fxB = R.cam.y + vh + 80;
    if (R.fx.length) {
      ctx.globalCompositeOperation = "lighter";
      ctx.lineCap = "round";
      let pUsed = 0;
      _pDots[0].length = _pDots[1].length = _pDots[2].length = 0;
      _bBands[0].length = _bBands[1].length = 0;
      for (let i = 0; i < R.fx.length; i++) {
        const f = R.fx[i];
        if (f.k === "p") {
          if (f.x < fxL || f.x > fxR || f.y < fxT || f.y > fxB) continue;
          const a = Math.max(0, f.life / f.max),
            b = a < 0.34 ? 0 : a < 0.67 ? 1 : 2,
            key = f.col + b;
          let arr = _pBuckets.get(key);
          if (!arr) {
            arr = _pPool[pUsed++] || (_pPool[pUsed - 1] = []);
            arr.length = 0;
            arr._c = f.col;
            arr._b = b;
            _pBuckets.set(key, arr);
          }
          arr.push(f);
          _pDots[b].push(f);
        } else if (f.k === "r") {
          const a = Math.max(0, f.life / f.max),
            k = 1 - a * a,
            rr = 10 + f.rad * k;
          if (
            f.x + rr < R.cam.x - 10 ||
            f.x - rr > R.cam.x + vw + 10 ||
            f.y + rr < R.cam.y - 10 ||
            f.y - rr > R.cam.y + vh + 10
          )
            continue;
          if (rr <= 150) {
            const d = rr * (192 / 88);
            ctx.globalAlpha = a;
            ctx.drawImage(ringSpr(f.col), f.x - d * 0.5, f.y - d * 0.5, d, d);
          } else {
            ctx.strokeStyle = f.col;
            ctx.globalAlpha = a;
            ctx.lineWidth = 6 * a + 1;
            ctx.beginPath();
            ctx.arc(f.x, f.y, rr, 0, 6.283);
            ctx.stroke();
            ctx.strokeStyle = "#fff";
            ctx.globalAlpha = a * 0.6;
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.arc(f.x, f.y, rr * 0.92, 0, 6.283);
            ctx.stroke();
          }
        } else if (f.k === "bolt") {
          if (
            Math.max(f.x, f.x2) < fxL ||
            Math.min(f.x, f.x2) > fxR ||
            Math.max(f.y, f.y2) < fxT ||
            Math.min(f.y, f.y2) > fxB
          )
            continue;
          _bBands[f.life / f.max < 0.5 ? 0 : 1].push(f);
        }
      }
      const pA = [0.22, 0.52, 0.85],
        pW = [1.4, 2.1, 3.0],
        dA = [0.18, 0.42, 0.68],
        dR = [1.5, 1.8, 2.2];
      if (_pBuckets.size) {
        _pBuckets.forEach((arr) => {
          ctx.strokeStyle = arr._c;
          ctx.globalAlpha = pA[arr._b];
          ctx.lineWidth = pW[arr._b];
          ctx.beginPath();
          for (let i = 0; i < arr.length; i++) {
            const f = arr[i];
            ctx.moveTo(f.x, f.y);
            ctx.lineTo(f.x - f.vx * 0.045, f.y - f.vy * 0.045);
          }
          ctx.stroke();
        });
        _pBuckets.clear();
        ctx.fillStyle = "#fff";
        for (let b = 0; b < 3; b++) {
          const arr = _pDots[b];
          if (!arr.length) continue;
          const r = dR[b];
          ctx.globalAlpha = dA[b];
          ctx.beginPath();
          for (let i = 0; i < arr.length; i++) {
            const f = arr[i];
            ctx.moveTo(f.x + r, f.y);
            ctx.arc(f.x, f.y, r, 0, 6.2832);
          }
          ctx.fill();
        }
      }
      ctx.lineCap = "butt";
      ctx.globalCompositeOperation = "source-over";
      for (let b = 0; b < 2; b++) {
        const arr = _bBands[b];
        if (!arr.length) continue;
        ctx.globalAlpha = b ? 0.85 : 0.35;
        ctx.beginPath();
        for (let i = 0; i < arr.length; i++) {
          const f = arr[i];
          ctx.moveTo(f.x, f.y);
          for (let j = 1; j < 5; j++)
            ctx.lineTo(
              f.x + ((f.x2 - f.x) * j) / 5 + (Math.random() - 0.5) * 22,
              f.y + ((f.y2 - f.y) * j) / 5 + (Math.random() - 0.5) * 22,
            );
          ctx.lineTo(f.x2, f.y2);
        }
        ctx.strokeStyle = "#4cc9f0";
        ctx.lineWidth = 5;
        ctx.stroke();
        ctx.strokeStyle = "#ffffff";
        ctx.lineWidth = 2;
        ctx.stroke();
      }
      ctx.globalAlpha = 1;
      for (let i = 0; i < R.fx.length; i++) {
        const f = R.fx[i];
        if (f.k === "slash") {
          const k = 1 - f.life / f.max,
            e = 1 - Math.pow(1 - Math.min(1, k * 2), 3),
            fx0 = f.follow ? R.p.x : f.x,
            fy0 = f.follow ? R.p.y : f.y,
            cdir = f.dir > 0 ? 1 : -1,
            sa = f.a + (cdir > 0 ? -f.arc / 2 : f.arc / 2),
            sweep = f.arc * e,
            R1 = f.reach * (0.82 + 0.22 * e),
            R2 = f.reach * 0.4,
            fade = Math.pow(Math.max(0, 1 - k), 1.3);
          ctx.globalCompositeOperation = "lighter";
          for (let i = 0; i < 4; i++) {
            const a0 = sa + cdir * sweep * (i / 4),
              a1 = sa + cdir * sweep * ((i + 1) / 4);
            ctx.globalAlpha = fade * (0.12 + 0.2 * i);
            ctx.fillStyle = f.col;
            ctx.beginPath();
            ctx.arc(fx0, fy0, R1, a0, a1, cdir < 0);
            ctx.arc(
              fx0,
              fy0,
              R2 + (R1 - R2) * (0.35 - 0.08 * i),
              a1,
              a0,
              cdir > 0,
            );
            ctx.closePath();
            ctx.fill();
          }
          ctx.globalAlpha = fade;
          ctx.strokeStyle = "#ffffff";
          ctx.lineWidth = 3.5 * (1 - k) + 1;
          ctx.lineCap = "round";
          ctx.beginPath();
          ctx.arc(
            fx0,
            fy0,
            R1,
            sa + cdir * sweep * 0.45,
            sa + cdir * sweep,
            cdir < 0,
          );
          ctx.stroke();
          ctx.lineCap = "butt";
          ctx.globalCompositeOperation = "source-over";
          ctx.globalAlpha = 1;
        } else if (f.k === "bolt") {
        } else if (f.k === "cut") {
          const a = f.life / f.max,
            L = f.len * (1.3 - 0.5 * a),
            c = Math.cos(f.a),
            sn = Math.sin(f.a);
          ctx.globalAlpha = a;
          ctx.fillStyle = "#ffffff";
          ctx.beginPath();
          ctx.moveTo(f.x - c * L, f.y - sn * L);
          ctx.lineTo(f.x - sn * 5 * a, f.y + c * 5 * a);
          ctx.lineTo(f.x + c * L, f.y + sn * L);
          ctx.lineTo(f.x + sn * 5 * a, f.y - c * 5 * a);
          ctx.closePath();
          ctx.fill();
          ctx.globalAlpha = 1;
        } else if (f.k === "g") {
          const a = Math.max(0, f.life / f.max);
          ctx.globalAlpha = a * 0.5;
          ctx.fillStyle = "#4cc9f0";
          ctx.beginPath();
          ctx.arc(f.x, f.y, 13, 0, 6.283);
          ctx.fill();
        } else if (f.k === "txt") {
          if (
            !f.txt ||
            f.x < fxL - 120 ||
            f.x > fxR + 120 ||
            f.y < fxT ||
            f.y > fxB
          )
            continue;
          const a = Math.max(0, f.life / f.max),
            pop = 1 + 0.4 * Math.max(0, (f.life - 0.7) / 0.2),
            sc = Math.max(1, Math.ceil(dpr * z * 1.25 * 4) / 4);
          const tk = f.txt + "|" + f.col + "|" + f.size + "|" + sc;
          if (f._tk !== tk) {
            f._tk = tk;
            f._ts = txtSprite(f.txt, f.col, f.size, sc);
          }
          const sp = f._ts;
          ctx.globalAlpha = Math.min(1, a * 1.6);
          ctx.drawImage(
            sp.c,
            f.x - sp.ax * pop,
            f.y - sp.ay * pop,
            sp.w * pop,
            sp.h * pop,
          );
        }
      }
      ctx.globalAlpha = 1;
    }
    // walls (separate chunked offscreen layer above entities)
    for (let cy = cy0; cy <= cy1; cy++)
      for (let cx = cx0; cx <= cx1; cx++) {
        const ch = getChunk(L, th, tx, cx, cy);
        if (ch.hasWl) ctx.drawImage(ch.wl, cx * CT * TS, cy * CT * TS);
      }
    rgWallDecor(L, x0, x1, y0, y1, sh, t, tx);
    if (tx) {
      const col = DT_TORCH[tx.k],
        gl = dtGlow(col),
        R2 = TS * 3.2;
      let anyT = false;
      for (let cy = cy0; cy <= cy1; cy++)
        for (let cx = cx0; cx <= cx1; cx++) {
          const ts = getChunk(L, th, tx, cx, cy).torches;
          if (!ts.length) continue;
          anyT = true;
          for (let i = 0; i < ts.length; i += 2) {
            const x = ts[i],
              y = ts[i + 1];
            if (x < x0 || x > x1 || y < y0 || y > y1) continue;
            const px = x * TS + TS / 2,
              py = y * TS + TS * 0.55,
              fl =
                0.8 +
                0.2 * Math.sin(t * 9 + x * 1.7) +
                0.08 * Math.sin(t * 23 + y);
            pkDraw(
              PK.torch,
              (((((t * 10 + x * 3 + y) | 0) % 8) + 8) % 8) * 16,
              0,
              16,
              16,
              x * TS,
              y * TS + 2,
              TS,
              TS,
            );
          }
        }
      if (anyT) {
        ctx.globalCompositeOperation = "lighter";
        for (let cy = cy0; cy <= cy1; cy++)
          for (let cx = cx0; cx <= cx1; cx++) {
            const ts = getChunk(L, th, tx, cx, cy).torches;
            for (let i = 0; i < ts.length; i += 2) {
              const x = ts[i],
                y = ts[i + 1];
              if (x < x0 || x > x1 || y < y0 || y > y1) continue;
              const px = x * TS + TS / 2,
                py = y * TS + TS * 0.55,
                fl =
                  0.8 +
                  0.2 * Math.sin(t * 9 + x * 1.7) +
                  0.08 * Math.sin(t * 23 + y);
              ctx.globalAlpha = 0.5 * fl;
              ctx.drawImage(gl, px - R2, py + 8 - R2, R2 * 2, R2 * 2);
            }
          }
        ctx.globalAlpha = 1;
        ctx.globalCompositeOperation = "source-over";
      }
    }
    ctx.restore();
    rgAmbient(t);
    rgHUD(t, z);
    rgSkillHUD(t);
    rgItemsHUD(t);
    ctx.imageSmoothingEnabled = true;
  }
  const _txtCache = new Map();
  let _txtMC = null;
  function txtSprite(txt, col, size, sc) {
    const key = txt + "|" + col + "|" + size + "|" + sc;
    let sp = _txtCache.get(key);
    if (sp) return sp;
    if (_txtCache.size >= 250) _txtCache.delete(_txtCache.keys().next().value);
    if (!_txtMC) _txtMC = document.createElement("canvas").getContext("2d");
    const fs = Math.round(size),
      font = "800 " + fs + "px system-ui, sans-serif";
    _txtMC.font = font;
    const w = Math.ceil(_txtMC.measureText(txt).width) + 8,
      ay = Math.ceil(fs * 1.05),
      h = ay + Math.ceil(fs * 0.35);
    const c = document.createElement("canvas");
    c.width = Math.max(1, Math.ceil(w * sc));
    c.height = Math.max(1, Math.ceil(h * sc));
    const g = c.getContext("2d");
    g.scale(sc, sc);
    g.font = font;
    g.textAlign = "center";
    g.textBaseline = "alphabetic";
    g.fillStyle = "rgba(0,0,0,0.6)";
    g.fillText(txt, w * 0.5 + 1, ay + 1);
    g.fillStyle = col;
    g.fillText(txt, w * 0.5, ay);
    sp = { c, w, h, ax: w * 0.5, ay };
    _txtCache.set(key, sp);
    return sp;
  }
  function drawPlayerShape(p) {
    const C = CLASSES[p.cls] || CLASSES.gun,
      r = p.r,
      a = p.aim,
      col = p.dashing || p.flash > 0 ? "#ffffff" : C.col;
    ctx.beginPath();
    C.pts.forEach(([da, rm], i) => {
      const an = a + da,
        rr = r * rm,
        x = p.x + Math.cos(an) * rr,
        y = p.y + Math.sin(an) * rr;
      if (i) ctx.lineTo(x, y);
      else ctx.moveTo(x, y);
    });
    ctx.closePath();
    ctx.fillStyle = col;
    ctx.fill();
    ctx.lineJoin = "round";
    ctx.strokeStyle = C.stroke;
    ctx.lineWidth = 3;
    ctx.stroke();
    ctx.fillStyle = "rgba(255,255,255,0.3)";
    ctx.beginPath();
    ctx.arc(p.x - r * 0.25, p.y - r * 0.3, r * 0.35, 0, 6.283);
    ctx.fill();
    ctx.lineJoin = "miter";
  }
  const _bVis = [],
    _bTr = new Map(),
    _bTrP = [],
    _bCol = new Map(),
    _bColP = [],
    _bLine = new Map(),
    _bLineP = [],
    _ebSpr = new Map();
  function eBulSpr(col, br) {
    const rb = Math.round(br * 2) / 2,
      key = col + "|" + rb;
    let sp = _ebSpr.get(key);
    if (sp) return sp;
    const sc = 2,
      hw = Math.ceil(rb * 1.7 + 3),
      hh = Math.ceil(rb * 0.9 + 3),
      w = hw * 2,
      h = hh * 2;
    const c = document.createElement("canvas");
    c.width = w * sc;
    c.height = h * sc;
    const g = c.getContext("2d");
    g.scale(sc, sc);
    g.translate(hw, hh);
    g.beginPath();
    g.moveTo(rb * 1.6, 0);
    g.lineTo(0, -rb * 0.8);
    g.lineTo(-rb * 1.1, 0);
    g.lineTo(0, rb * 0.8);
    g.closePath();
    g.fillStyle = col;
    g.fill();
    g.strokeStyle = "rgba(255,255,255,0.85)";
    g.lineWidth = 1.5;
    g.lineJoin = "round";
    g.stroke();
    sp = { c, w, h, hx: hw, hy: hh };
    _ebSpr.set(key, sp);
    return sp;
  }
  function drawBlade(p) {
    const S = SWORDS[p.wid];
    if (!S) return;
    const A = SWANIM[p.wid],
      dir = p.sd || 1,
      rest = -dir * 0.9,
      R0 = p.r;
    const busy = p.swT > 0,
      u = busy ? 1 - p.swT / p.swMax : 1;
    let pose;
    if (p.spin > 0) pose = { off: (1 - p.spin / 0.45) * 6.2832 * 3, ext: 6 };
    else if (busy) {
      pose = swordPose(p, u);
      p.bo = pose.off;
    } else {
      if (p.bo === undefined) p.bo = rest;
      p.bo += (rest - p.bo) * 0.18;
      pose = { off: p.bo + Math.sin(R.t * 2.6) * 0.045, ext: 0 };
    }
    const tipR = S.reach,
      guard = R0 + 4;
    // ribbon that follows the path the blade really took
    ctx.globalCompositeOperation = "lighter";
    const ribbon = (a0, a1, fade, thick) => {
      const N = 16;
      for (let i = 0; i < N; i++) {
        const k0 = i / N,
          k1 = (i + 1.15) / N,
          an0 = a0 + (a1 - a0) * k0,
          an1 = a0 + (a1 - a0) * Math.min(1, k1);
        const in0 = tipR - thick * Math.pow(k0, 1.5),
          in1 = tipR - thick * Math.pow(Math.min(1, k1), 1.5);
        ctx.globalAlpha = fade * Math.pow(k1 > 1 ? 1 : k1, 1.7) * 0.75;
        ctx.fillStyle = S.col;
        ctx.beginPath();
        ctx.moveTo(
          p.x + Math.cos(an0) * (tipR + 3),
          p.y + Math.sin(an0) * (tipR + 3),
        );
        ctx.lineTo(
          p.x + Math.cos(an1) * (tipR + 3),
          p.y + Math.sin(an1) * (tipR + 3),
        );
        ctx.lineTo(p.x + Math.cos(an1) * in1, p.y + Math.sin(an1) * in1);
        ctx.lineTo(p.x + Math.cos(an0) * in0, p.y + Math.sin(an0) * in0);
        ctx.closePath();
        ctx.fill();
      }
      ctx.globalAlpha = fade * 0.95;
      ctx.strokeStyle = "#ffffff";
      ctx.lineWidth = 3;
      ctx.lineCap = "round";
      ctx.beginPath();
      ctx.arc(p.x, p.y, tipR + 2, a0 + (a1 - a0) * 0.45, a1, a1 < a0);
      ctx.stroke();
      ctx.lineCap = "butt";
    };
    if (p.spin > 0)
      ribbon(p.aim + pose.off - 4.2, p.aim + pose.off, 1, tipR * 0.55);
    else if (busy && u > A.wind) {
      const c = A.wind + A.cut,
        k = clamp01((u - c) / Math.max(0.01, Math.min(0.3, 1 - c))),
        fade = 1 - k;
      if (fade > 0.01) {
        if (p.wid === "rapier") {
          // thrust: speed lines and a point flash
          const head = tipR + 4,
            cosA = Math.cos(p.aim),
            sinA = Math.sin(p.aim),
            grow = eOut(clamp01((u - A.wind) / A.cut));
          for (const [side, len, wd] of [
            [0, 1, 7],
            [-9, 0.65, 3],
            [9, 0.65, 3],
            [-17, 0.35, 2],
            [17, 0.35, 2],
          ]) {
            const r1 = head * grow - Math.abs(side) * 0.8,
              r0 = r1 - tipR * 0.85 * len * (0.4 + 0.6 * fade),
              ox = -sinA * side * (p.fin ? 1.5 : 1),
              oy = cosA * side * (p.fin ? 1.5 : 1);
            ctx.globalAlpha = fade * (side ? 0.55 : 0.8);
            ctx.fillStyle = side ? S.col : "#ffffff";
            ctx.beginPath();
            ctx.moveTo(p.x + cosA * r0 + ox, p.y + sinA * r0 + oy);
            ctx.lineTo(
              p.x + cosA * (r1 - 12) + ox - (sinA * wd) / 2,
              p.y + sinA * (r1 - 12) + oy + (cosA * wd) / 2,
            );
            ctx.lineTo(p.x + cosA * r1 + ox, p.y + sinA * r1 + oy);
            ctx.lineTo(
              p.x + cosA * (r1 - 12) + ox + (sinA * wd) / 2,
              p.y + sinA * (r1 - 12) + oy - (cosA * wd) / 2,
            );
            ctx.closePath();
            ctx.fill();
          }
        } else {
          const start = swordPose(p, A.wind).off,
            now = swordPose(p, Math.min(u, c)).off,
            tail = start + (now - start) * k * 0.85;
          const thick =
            tipR *
            (p.wid === "katana" ? 0.34 : p.wid === "greatsword" ? 0.66 : 0.5) *
            (p.fin ? 1.2 : 1);
          ribbon(p.aim + tail, p.aim + now, fade, thick);
          if (p.fin) {
            ctx.globalAlpha = fade * 0.5;
            ctx.strokeStyle = S.col;
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.arc(p.x, p.y, tipR + 12, p.aim + tail, p.aim + now, now < tail);
            ctx.stroke();
          }
        }
      }
    }
    // motion blur copies of the blade during the cut
    const drawSword = (off, ext, alpha, ghost) => {
      const len = tipR - guard;
      ctx.save();
      ctx.translate(p.x, p.y);
      ctx.rotate(p.aim + off);
      ctx.translate(guard + ext, 0);
      ctx.globalAlpha = alpha;
      ctx.lineJoin = "round";
      const wid = p.wid,
        hw =
          wid === "greatsword"
            ? 9
            : wid === "rapier"
              ? 2.6
              : wid === "katana"
                ? 3.6
                : 5;
      ctx.beginPath();
      if (wid === "katana") {
        ctx.moveTo(1, -hw);
        ctx.quadraticCurveTo(len * 0.6, -hw - 5, len, -6);
        ctx.quadraticCurveTo(len * 0.6, hw - 3, 1, hw);
      } else if (wid === "rapier") {
        ctx.moveTo(1, -hw);
        ctx.lineTo(len, 0);
        ctx.lineTo(1, hw);
      } else {
        ctx.moveTo(1, -hw);
        ctx.lineTo(len - hw * 1.8, -hw * 0.85);
        ctx.lineTo(len, 0);
        ctx.lineTo(len - hw * 1.8, hw * 0.85);
        ctx.lineTo(1, hw);
      }
      ctx.closePath();
      if (ghost) {
        ctx.fillStyle = S.col;
        ctx.fill();
        ctx.restore();
        return;
      }
      ctx.strokeStyle = "#10131c";
      ctx.lineWidth = 4;
      ctx.stroke();
      ctx.fillStyle = S.col;
      ctx.fill();
      ctx.strokeStyle = "#ffffff";
      ctx.lineWidth = 1.4;
      ctx.beginPath();
      ctx.moveTo(4, wid === "katana" ? -1.5 : 0);
      if (wid === "katana") ctx.quadraticCurveTo(len * 0.6, -4, len - 5, -5);
      else ctx.lineTo(len * 0.84, 0);
      ctx.stroke();
      ctx.strokeStyle = "#10131c";
      ctx.lineWidth = 7;
      ctx.lineCap = "round";
      ctx.beginPath();
      ctx.moveTo(-9, 0);
      ctx.lineTo(0, 0);
      ctx.stroke();
      ctx.strokeStyle = "#8a5a2b";
      ctx.lineWidth = 4;
      ctx.beginPath();
      ctx.moveTo(-9, 0);
      ctx.lineTo(0, 0);
      ctx.stroke();
      ctx.lineCap = "butt";
      ctx.fillStyle = "#ffd166";
      ctx.strokeStyle = "#10131c";
      ctx.lineWidth = 1.5;
      ctx.beginPath();
      if (wid === "rapier") ctx.arc(0, 0, 6, -1.7, 1.7);
      else if (wid === "katana") ctx.ellipse(0, 0, 2.6, 6.5, 0, 0, 6.2832);
      else {
        const g = wid === "greatsword" ? 14 : 9;
        ctx.rect(-2.5, -g, 5, g * 2);
      }
      ctx.fill();
      ctx.stroke();
      ctx.fillStyle = "#ffe0c2";
      ctx.beginPath();
      ctx.arc(-5, 0, 4.5, 0, 6.2832);
      ctx.fill();
      ctx.stroke();
      ctx.restore();
    };
    if (busy && u > A.wind && u < A.wind + A.cut + 0.06)
      for (let i = 3; i >= 1; i--) {
        const g = swordPose(p, Math.max(A.wind, u - i * 0.035));
        drawSword(g.off, g.ext, 0.1 * (4 - i), true);
      }
    ctx.globalCompositeOperation = "source-over";
    drawSword(pose.off, pose.ext, 1, false);
    // glint on the tip at the top of the wind-up
    if (busy && u < A.wind + 0.05) {
      const k = clamp01(u / A.wind),
        a = p.aim + pose.off,
        r = tipR + pose.ext,
        x = p.x + Math.cos(a) * r,
        y = p.y + Math.sin(a) * r,
        s = 9 * k * (p.wid === "greatsword" ? 1.5 : 1);
      ctx.globalAlpha = k;
      ctx.strokeStyle = "#ffffff";
      ctx.lineWidth = 1.6;
      ctx.beginPath();
      ctx.moveTo(x - s, y);
      ctx.lineTo(x + s, y);
      ctx.moveTo(x, y - s);
      ctx.lineTo(x, y + s);
      ctx.stroke();
    }
    ctx.globalAlpha = 1;
    ctx.lineJoin = "miter";
  }
  const _heartCache = new Map();
  let _rgDmgG = null,
    _rgDmgK = "",
    _magStr = "",
    _magW = 0,
    _objStr = "",
    _objW = 0,
    _mapC = null,
    _mapKey = "",
    _mapLv = null;
  function heartPath(g, x, y, s) {
    g.beginPath();
    g.moveTo(x, y + s * 0.32);
    g.bezierCurveTo(
      x,
      y - s * 0.12,
      x - s * 0.52,
      y - s * 0.12,
      x - s * 0.52,
      y + s * 0.22,
    );
    g.bezierCurveTo(
      x - s * 0.52,
      y + s * 0.56,
      x - s * 0.12,
      y + s * 0.74,
      x,
      y + s * 0.95,
    );
    g.bezierCurveTo(
      x + s * 0.12,
      y + s * 0.74,
      x + s * 0.52,
      y + s * 0.56,
      x + s * 0.52,
      y + s * 0.22,
    );
    g.bezierCurveTo(
      x + s * 0.52,
      y - s * 0.12,
      x,
      y - s * 0.12,
      x,
      y + s * 0.32,
    );
    g.closePath();
  }
  function drawHeart(x, y, s, fill, pulse) {
    const sc = Math.max(1, Math.ceil(dpr * baseZoom * 1.25 * 4) / 4),
      sq = Math.round(s * 2) / 2,
      fq = Math.round(Math.max(0, Math.min(1, fill)) * 10);
    const key = sq + "|" + fq + "|" + (pulse ? 1 : 0) + "|" + sc;
    let sp = _heartCache.get(key);
    if (!sp) {
      if (_heartCache.size > 64) _heartCache.clear();
      const ax = sq * 0.6 + 4,
        ay = sq * 0.2 + 4,
        w = Math.ceil(ax * 2),
        h = Math.ceil(sq * 1.25 + 8);
      const c = document.createElement("canvas");
      c.width = Math.ceil(w * sc);
      c.height = Math.ceil(h * sc);
      const g = c.getContext("2d");
      g.scale(sc, sc);
      heartPath(g, ax, ay, sq);
      g.fillStyle = "#1a1d27";
      g.fill();
      if (fq > 0) {
        g.save();
        heartPath(g, ax, ay, sq);
        g.clip();
        const gr = g.createLinearGradient(0, ay, 0, ay + sq);
        gr.addColorStop(0, "#ff7b8f");
        gr.addColorStop(1, "#e0324f");
        g.fillStyle = gr;
        g.fillRect(
          ax - sq * 0.52,
          ay - sq * 0.15,
          sq * 1.04 * (fq / 10),
          sq * 1.2,
        );
        g.restore();
      }
      heartPath(g, ax, ay, sq);
      g.strokeStyle = pulse ? "#ffffff" : fq > 0 ? "#ffb3bf" : "#4a5068";
      g.lineWidth = 1.6;
      g.stroke();
      if (fq > 0) {
        g.fillStyle = "rgba(255,255,255,0.45)";
        g.beginPath();
        g.ellipse(
          ax - sq * 0.24,
          ay + sq * 0.14,
          sq * 0.1,
          sq * 0.06,
          -0.6,
          0,
          6.283,
        );
        g.fill();
      }
      sp = { c, w, h, ax, ay };
      _heartCache.set(key, sp);
    }
    ctx.drawImage(sp.c, x - sp.ax, y - sp.ay, sp.w, sp.h);
  }
  function hpBar(x, y, w, h, p, t, dt) {
    const f = Math.max(0, Math.min(1, p.hp / p.maxhp));
    ctx.fillStyle = "rgba(255,255,255,0.12)";
    ctx.fillRect(x, y, w, h);
    ctx.fillStyle = "#ff5b6b";
    ctx.fillRect(x, y, w * f, h);
  }
  function rgHUD(t, z) {
    const W = winW,
      H = winH,
      p = R.p,
      th = R.theme,
      hz = baseZoom * RG_HUD_SCALE,
      VW = W / hz,
      VH = H / hz;
    ctx.setTransform(dpr * hz, 0, 0, dpr * hz, 0, 0);
    const pct = Math.max(0, Math.ceil((p.hp / p.maxhp) * 100 - 1e-6));
    const dtH = Math.min(
      0.1,
      Math.max(0, t - (R._hudT === undefined ? t : R._hudT)),
    );
    R._hudT = t;
    if (R.flash > 0 || (pct < 30 && !R.dead)) {
      const a = Math.max(
        R.flash * 0.9,
        pct < 30 ? 0.3 * (1 - pct / 30) * (0.65 + 0.35 * Math.sin(t * 6)) : 0,
      );
      const dk = Math.round(VW) + "x" + Math.round(VH);
      if (_rgDmgK !== dk) {
        _rgDmgK = dk;
        _rgDmgG = ctx.createRadialGradient(
          VW / 2,
          VH / 2,
          Math.min(VW, VH) * 0.35,
          VW / 2,
          VH / 2,
          Math.max(VW, VH) * 0.75,
        );
        _rgDmgG.addColorStop(0, "rgba(255,40,60,0)");
        _rgDmgG.addColorStop(1, "rgba(255,40,60,1)");
      }
      ctx.globalAlpha = Math.min(0.7, a);
      ctx.fillStyle = _rgDmgG;
      ctx.fillRect(0, 0, VW, VH);
      ctx.globalAlpha = 1;
    }
    // directional damage indicator: a red arc around the player pointing at whatever hit them
    if (R.hitT > 0 && R.hitA0 !== undefined) {
      const px = ((p.x - R.cam.x) * z) / hz,
        py = ((p.y - R.cam.y) * z) / hz,
        ha = Math.min(1, R.hitT / 0.5);
      ctx.save();
      ctx.lineCap = "round";
      ctx.strokeStyle = "rgba(255,70,90," + 0.9 * ha + ")";
      ctx.lineWidth = 7;
      ctx.beginPath();
      ctx.arc(px, py, 62, R.hitA0 - 0.5, R.hitA0 + 0.5);
      ctx.stroke();
      ctx.strokeStyle = "rgba(255,255,255," + 0.7 * ha + ")";
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.arc(px, py, 62, R.hitA0 - 0.4, R.hitA0 + 0.4);
      ctx.stroke();
      ctx.restore();
    }
    // top-left: bare icons, each centred on the same line as its number
    {
      let x0 = 18;
      const cy = 26,
        chip = (im, val, col) => {
          const ck =
            (R._chip = R._chip || {})[col] || (R._chip[col] = { v: val, t: 0 });
          if (ck.v !== val) {
            ck.v = val;
            ck.t = 0.35;
          }
          ck.t = Math.max(0, ck.t - dtH);
          const pk = ck.t / 0.35;
          icoDraw(im, x0 + 13, cy, 22 + 7 * pk);
          ctx.font = "800 22px system-ui, sans-serif";
          const w = ctx.measureText(val).width;
          T(
            val,
            x0 + 34,
            cy + 1,
            "800 22px system-ui, sans-serif",
            pk > 0.2 ? "#ffffff" : col,
            "left",
            "middle",
          );
          x0 += 34 + w + 26;
        };
      chip(ICO.kills, String(R.kills), FGc);
      chip(ICO.coin, fmt(R.coins), "#ffd166");
      chip(ICO.essence, fmt(Math.floor(R.ess)), "#6bd5ff");
    }
    if (R.streak >= 2) {
      const sx = 18,
        sy = 52,
        sp = Math.max(0, R.streakPop || 0) / 0.35,
        sk = Math.max(0, Math.min(1, R.streakT / 3.2)),
        sc = R.streak >= 8 ? "#ff6bd5" : R.streak >= 5 ? "#ff9f43" : "#ffd166";
      ctx.save();
      ctx.translate(sx, sy + 14);
      ctx.scale(1 + 0.35 * sp, 1 + 0.35 * sp);
      T("x" + R.streak, 0, -14, "800 28px system-ui, sans-serif", sc, "left");
      ctx.restore();
      ctx.font = "800 28px system-ui, sans-serif";
      const sw = ctx.measureText("x" + R.streak).width;
      T(
        "KILL STREAK",
        sx + sw + 10,
        sy + 8,
        "700 11px system-ui, sans-serif",
        MUTc,
      );
      ctx.fillStyle = "rgba(255,255,255,0.12)";
      ctx.fillRect(sx, sy + 36, 110, 3);
      ctx.fillStyle = sc;
      ctx.fillRect(sx, sy + 36, 110 * sk, 3);
    }
    // item bar: bottom centre, between health and skills
    itemBar(VW, VH);
    // health: class emblem, number and bar, bottom-left (per-class maximum, like an enemy's)
    const sw0 = isMelee(p),
      hx = 22,
      hw = 270,
      hy = VH - 92;
    {
      const hpS = String(Math.ceil(p.hp)),
        hc = "#ff5b6b";
      T(hpS, hx, hy, "800 46px system-ui, sans-serif", hc, "left");
      ctx.font = "800 46px system-ui, sans-serif";
      const nw = ctx.measureText(hpS).width;
      T(
        "/ " + p.maxhp,
        hx + nw + 8,
        hy + 22,
        "700 20px system-ui, sans-serif",
        "#b3b8c8",
        "left",
      );
    }
    if (sw0) {
      const n = Math.min(R.st.charges, 8);
      for (let i = 0; i < n; i++) {
        ctx.fillStyle = i < p.charges ? "#4cc9f0" : "#3a4150";
        ctx.beginPath();
        ctx.arc(hx + hw - 5 - i * 12, hy + 6, 4, 0, 6.283);
        ctx.fill();
      }
    }
    hpBar(hx, hy + 58, hw, 8, p, t, dtH);
    classHUD(hx, hy - 6, hw);
    // weapon + skill slots are drawn by rgSkillHUD (icons only)
    // top-right: stage + run timer, objectives, then the room map
    const rx = VW - 24;
    let ty = 14;
    {
      const tm = Math.floor(R.t / 60),
        ts = Math.floor(R.t % 60);
      const str = (tm < 10 ? "0" : "") + tm + ":" + (ts < 10 ? "0" : "") + ts,
        F = "800 28px system-ui, sans-serif",
        dw = 17,
        cw = 9,
        tw = 4 * dw + cw,
        tl = rx - tw;
      T(
        "STAGE " + R.layer,
        tl,
        ty,
        "800 11px system-ui, sans-serif",
        MUTc,
        "left",
      );
      for (let i = 0, x = tl; i < str.length; i++) {
        const w = str[i] === ":" ? cw : dw;
        T(str[i], x + w / 2, ty + 13, F, th.acc, "center");
        x += w;
      }
      icoDraw(ICO.layer, tl - 32, ty + 26, 24);
      ty += 52;
    }
    const cr = R.cur >= 0 ? R.lv.rooms[R.cur] : null,
      fighting = cr && cr.state === "active";
    let alive = 0,
      boss = null;
    for (let i = 0; i < R.en.length; i++) {
      const e = R.en[i];
      if (e.alive) {
        alive++;
        if (!boss && isBossT(e)) boss = e;
      }
    }
    let obj = "Explore the floor";
    if (R.lv.portal) obj = "Step into the portal to descend";
    else if (fighting)
      obj =
        cr.type === "boss"
          ? "Defeat the boss"
          : "Clear the room" +
            (cr.waves > 1 ? "  ·  wave " + cr.wave + " / " + cr.waves : "");
    else if (R.lv.rooms.some((r) => r.type === "boss" && r.known))
      obj = "The boss room is nearby";
    {
      const oc = fighting ? "#ff6b7d" : R.lv.portal ? "#c77dff" : FGc;
      ctx.fillStyle = "rgba(255,255,255,0.3)";
      ctx.fillRect(rx - 236, ty, 236, 1);
      T(
        "OBJECTIVES",
        rx,
        ty + 8,
        "700 11px system-ui, sans-serif",
        MUTc,
        "right",
      );
      ty += 28;
      ctx.strokeStyle = oc;
      ctx.lineWidth = 1.5;
      ctx.strokeRect(rx - 9.5, ty + 4.5, 9, 9);
      T(obj, rx - 18, ty, "700 16px system-ui, sans-serif", oc, "right");
      ty += 26;
      if (fighting) {
        const left = alive + R.spawns.filter((s) => s.room === cr.id).length;
        if (cr._pkW !== cr.wave) {
          cr._pkW = cr.wave;
          cr._pk = 0;
        }
        if (left > cr._pk) cr._pk = left;
        T(
          "🔒 " + left + " left",
          rx,
          ty,
          "700 12px system-ui, sans-serif",
          "#ff6b7d",
          "right",
        );
        const pw = 120,
          pr = cr._pk ? 1 - left / cr._pk : 0;
        ctx.fillStyle = "rgba(255,255,255,0.12)";
        ctx.fillRect(rx - pw, ty + 18, pw, 3);
        ctx.fillStyle = "#ff6b7d";
        ctx.fillRect(rx - pw, ty + 18, pw * pr, 3);
        ty += 30;
      }
    }
    // room map (Isaac style, cached offscreen until room visibility/state changes)
    {
      const rs = R.lv.rooms,
        sc = Math.max(1, Math.ceil(dpr * hz * 4) / 4);
      let gx0 = 99,
        gx1 = -1,
        gy0 = 99,
        gy1 = -1,
        mk = R.cur + "|" + sc + "|";
      for (let i = 0; i < rs.length; i++) {
        const r = rs[i],
          f =
            (r.visited ? 1 : 0) |
            (r.known ? 2 : 0) |
            (r.state === "active" ? 4 : 0) |
            (r.state === "cleared" ? 8 : 0);
        mk += f.toString(16);
        if (f & 3) {
          if (r.gx < gx0) gx0 = r.gx;
          if (r.gx > gx1) gx1 = r.gx;
          if (r.gy < gy0) gy0 = r.gy;
          if (r.gy > gy1) gy1 = r.gy;
        }
      }
      const cw = 22,
        ch = 16,
        gp = 4,
        w = (gx1 - gx0 + 1) * (cw + gp) - gp,
        h = (gy1 - gy0 + 1) * (ch + gp) - gp,
        mx = rx - w,
        my = ty + 16;
      R.mapW = w + 40;
      pnl(mx - 8, my - 8, w + 16, h + 16, 0.65);
      if (_mapLv !== R.lv || _mapKey !== mk || !_mapC) {
        _mapLv = R.lv;
        _mapKey = mk;
        if (!_mapC) _mapC = document.createElement("canvas");
        _mapC.width = Math.max(1, Math.ceil(w * sc));
        _mapC.height = Math.max(1, Math.ceil(h * sc));
        const g = _mapC.getContext("2d");
        g.setTransform(sc, 0, 0, sc, 0, 0);
        g.strokeStyle = "#4a5068";
        g.lineWidth = 2;
        g.beginPath();
        for (let i = 0; i < rs.length; i++) {
          const r = rs[i];
          if (!r.visited) continue;
          const ax = (r.gx - gx0) * (cw + gp) + cw / 2,
            ay = (r.gy - gy0) * (ch + gp) + ch / 2;
          for (let j = 0; j < r.nb.length; j++) {
            const o = r.nb[j];
            if (o.known || o.visited) {
              g.moveTo(ax, ay);
              g.lineTo(
                (o.gx - gx0) * (cw + gp) + cw / 2,
                (o.gy - gy0) * (ch + gp) + ch / 2,
              );
            }
          }
        }
        g.stroke();
        g.font = "800 12px system-ui, sans-serif";
        g.textAlign = "center";
        g.textBaseline = "top";
        for (let i = 0; i < rs.length; i++) {
          const r = rs[i];
          if (!r.known && !r.visited) continue;
          const rx = (r.gx - gx0) * (cw + gp),
            ry = (r.gy - gy0) * (ch + gp),
            I = ROOM_INFO[r.type],
            cur = r.id === R.cur;
          g.fillStyle = r.visited
            ? r.state === "active"
              ? "#5a2a34"
              : cur
                ? "#4b5878"
                : "#323a50"
            : "#1a1e2a";
          g.fillRect(rx, ry, cw, ch);
          g.strokeStyle = cur
            ? "#ffffff"
            : r.state === "active"
              ? "#ff4d6d"
              : r.visited
                ? "#4a5068"
                : "#2f3547";
          g.lineWidth = cur ? 2 : 1;
          g.strokeRect(rx + 0.5, ry + 0.5, cw - 1, ch - 1);
          if (I.ic) {
            g.fillStyle = r.visited || r.type !== "combat" ? I.col : MUTc;
            g.fillText(I.ic, rx + cw / 2, ry + 2);
          } else if (r.visited && r.state === "cleared") {
            g.fillStyle = "#6bff95";
            g.fillText("✓", rx + cw / 2, ry + 2);
          }
        }
      }
      ctx.drawImage(_mapC, mx, my, w, h);
    }
    // banner
    if (R.banner) {
      const b = R.banner,
        el = b.max - b.t,
        inK = Math.min(1, el / 0.35),
        a = Math.min(inK, Math.min(1, b.t / 0.45)),
        ease = 1 - Math.pow(1 - inK, 3),
        yy = VH * 0.36,
        bh = 96 * ease;
      ctx.save();
      ctx.globalAlpha = a;
      ctx.fillStyle = "rgba(6,7,11,0.8)";
      ctx.fillRect(0, yy - bh / 2, VW, bh);
      ctx.fillStyle = b.col;
      ctx.fillRect(0, yy - bh / 2, VW * ease, 2);
      ctx.fillRect(VW * (1 - ease), yy + bh / 2 - 2, VW * ease, 2);
      ctx.shadowColor = b.col;
      ctx.shadowBlur = 22;
      try {
        ctx.letterSpacing = 4 + 14 * (1 - ease) + "px";
      } catch (e) {}
      T(
        b.text,
        VW / 2 - 120 * (1 - ease),
        yy - 28,
        "800 34px system-ui, sans-serif",
        b.col,
        "center",
      );
      ctx.shadowBlur = 0;
      try {
        ctx.letterSpacing = "2px";
      } catch (e) {}
      if (b.sub)
        T(
          b.sub,
          VW / 2 + 120 * (1 - ease),
          yy + 12,
          "600 18px system-ui, sans-serif",
          FGc,
          "center",
        );
      try {
        ctx.letterSpacing = "0px";
      } catch (e) {}
      ctx.restore();
    }
    // boss bar
    if (boss) {
      const bw = 340,
        bx = VW / 2 - bw / 2,
        by = 18,
        bf = Math.max(0, boss.hp / boss.maxhp),
        bc = boss.type === "boss" ? "#c77dff" : "#ff7b54";
      if (R._bossTr === undefined || bf > R._bossTr) R._bossTr = bf;
      else R._bossTr = Math.max(bf, R._bossTr - 0.3 * dtH);
      pnl(bx - 10, by, bw + 20, 40, 0.72);
      T(
        "☠ " + (boss.type === "boss" ? "THE GUARDIAN" : "THE BRUTE"),
        bx,
        by + 5,
        "800 12px system-ui, sans-serif",
        bc,
      );
      T(
        Math.ceil(bf * 100) + "%",
        bx + bw,
        by + 5,
        "800 12px system-ui, sans-serif",
        bf < 0.5 ? "#ff6b6b" : FGc,
        "right",
      );
      ctx.fillStyle = "#161922";
      ctx.fillRect(bx, by + 24, bw, 8);
      if (R._bossTr > bf) {
        ctx.fillStyle = "rgba(255,255,255,0.85)";
        ctx.fillRect(bx, by + 24, bw * R._bossTr, 8);
      }
      ctx.fillStyle = bc;
      ctx.fillRect(bx, by + 24, bw * bf, 8);
      ctx.fillStyle = "rgba(255,255,255,0.28)";
      ctx.fillRect(bx, by + 24, bw * bf, 3);
      ctx.fillStyle = "rgba(255,255,255,0.7)";
      ctx.fillRect(bx + bw / 2 - 1, by + 22, 2, 12);
    }
    // crosshair (screen space)
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    if (!R.dead) {
      const cxm = mouse.cx,
        cym = mouse.cy,
        col = R.hitMark > 0 ? "#ffffff" : "rgba(255,255,255,0.85)",
        g = 10 + (p.shootCd > 0 ? 2 : 0);
      ctx.globalAlpha = 0.45;
      ctx.fillStyle = col;
      ctx.beginPath();
      ctx.arc(cxm, cym, g, 0, 6.283);
      ctx.fill();
      ctx.globalAlpha = 0.8;
      ctx.strokeStyle = col;
      ctx.lineWidth = 1.5;
      ctx.stroke();
      ctx.globalAlpha = 1;
    } else {
      ctx.fillStyle = "#fff";
      ctx.globalAlpha = 0.5;
      ctx.beginPath();
      ctx.arc(mouse.cx, mouse.cy, 10, 0, 6.283);
      ctx.fill();
      ctx.globalAlpha = 1;
    }
    // fade
    if (R.fade) {
      const k =
        R.fade.t < 0.55 ? R.fade.t / 0.55 : 1 - (R.fade.t - 0.55) / 0.55;
      ctx.fillStyle =
        "rgba(255,255,255," + Math.max(0, Math.min(1, k)) * 0.9 + ")";
      ctx.fillRect(0, 0, W, H);
    }
    // death summary
    if (R.dead && R.deadT > 0.6) {
      ctx.setTransform(dpr * hz, 0, 0, dpr * hz, 0, 0);
      ctx.fillStyle = "rgba(10,12,16,0.82)";
      ctx.fillRect(0, 0, VW, VH);
      const pw = 520,
        ph = 400,
        px = VW / 2 - pw / 2,
        py = VH / 2 - ph / 2;
      pnl(px, py, pw, ph, 0.94);
      T(
        "RUN OVER",
        VW / 2,
        py + 18,
        "800 34px system-ui, sans-serif",
        "#ff6b6b",
        "center",
      );
      T(
        th.name,
        VW / 2,
        py + 62,
        "600 17px system-ui, sans-serif",
        MUTc,
        "center",
      );
      icoDraw(ICO.kills, VW / 2 - 130, py + 98, 24);
      T(
        String(R.kills),
        VW / 2 - 130,
        py + 116,
        "800 30px system-ui, sans-serif",
        FGc,
        "center",
      );
      icoDraw(ICO.layer, VW / 2, py + 98, 24);
      T(
        String(R.layer),
        VW / 2,
        py + 116,
        "800 30px system-ui, sans-serif",
        th.acc,
        "center",
      );
      icoDraw(ICO.essence, VW / 2 + 130, py + 98, 24);
      T(
        "+" + fmt(R.gain),
        VW / 2 + 130,
        py + 116,
        "800 30px system-ui, sans-serif",
        "#ffd166",
        "center",
      );
      const ids = sortedItems(),
        per = 10,
        shownN = Math.min(ids.length, per * 2);
      T(
        ids.length
          ? "ITEMS COLLECTED" +
              (ids.length > shownN
                ? "  (+" + (ids.length - shownN) + " more)"
                : "")
          : "NO ITEMS COLLECTED",
        VW / 2,
        py + 164,
        "700 15px system-ui, sans-serif",
        MUTc,
        "center",
      );
      for (let i = 0; i < shownN; i++) {
        const r0 = Math.floor(i / per),
          inRow = Math.min(per, shownN - r0 * per);
        itemTile(
          ids[i],
          VW / 2 - (inRow * 46) / 2 + (i % per) * 46,
          py + 190 + r0 * 46,
          42,
        );
      }
      {
        ctx.font = "700 22px system-ui, sans-serif";
        const tw = ctx.measureText(fmt(meta.ess)).width,
          x0 = VW / 2 - (26 + 12 + tw) / 2;
        icoDraw(ICO.essence, x0 + 13, py + 306, 26);
        T(
          fmt(meta.ess),
          x0 + 38,
          py + 294,
          "700 22px system-ui, sans-serif",
          FGc,
          "left",
        );
      }
      {
        ctx.font = "700 18px system-ui, sans-serif";
        const bt = (meta.bestLayer <= R.layer ? "★ " : "") + meta.bestLayer,
          tw = ctx.measureText(bt).width,
          x0 = VW / 2 - (22 + 10 + tw) / 2;
        icoDraw(ICO.layer, x0 + 11, py + 337, 18);
        T(
          bt,
          x0 + 32,
          py + 326,
          "700 18px system-ui, sans-serif",
          "#6bff95",
          "left",
        );
      }
      T(
        "Click or press Enter to open the upgrade hub",
        VW / 2,
        py + ph - 34,
        "600 15px system-ui, sans-serif",
        MUTc,
        "center",
      );
    }
  }

  /* ---------------- hub (permanent upgrades) ---------------- */
  let clsCur = -1,
    infoSet = null;
  const wpIds = () =>
    Object.keys(famOf(meta.cls) === "sword" ? SWORDS : GUNS).filter(
      (id) => wcls(id) === meta.cls,
    );
  const wpCost = (id) =>
    (famOf(meta.cls) === "sword" ? SWUNLOCK : WUNLOCK)[id] || 0;
  const wpSel = () => selWid(meta.cls);
  const setSel = (id) => {
    meta.csel[meta.cls] = id;
  };
  function setClass(c) {
    if (!CLASSES[c]) return;
    if (meta.cls !== c) meta.csk[meta.cls] = meta.skill;
    meta.cls = c;
    const sk = meta.csk[c],
      d = CLASSES[c].skillStart;
    if (
      sk &&
      SKILLS[sk] &&
      skOpen(sk) &&
      (!SKILLS[sk].cls || SKILLS[sk].cls === c)
    )
      meta.skill = sk;
    else meta.skill = d && SKILLS[d] && skOpen(d) ? d : null;
    saveMeta();
    sfx("click");
    hub();
  }
  function drawCls() {
    const st = document.getElementById("rgCls");
    if (clsCur < 0) clsCur = CLS_IDS.indexOf(meta.cls);
    if (st.children.length !== CLS_IDS.length) {
      st.innerHTML = "";
      CLS_IDS.forEach((id, i) => {
        const c = document.createElement("div");
        c.className = "wcard";
        c.onclick = () => {
          clsCur = i;
          setClass(id);
        };
        st.appendChild(c);
      });
    }
    CLS_IDS.forEach((id, i) => {
      const c = st.children[i],
        C = CLASSES[id],
        d = i - clsCur,
        ad = Math.abs(d),
        on = meta.cls === id;
      c.style.setProperty("--c", C.col);
      c.classList.toggle("cur", d === 0);
      c.classList.toggle("on", on);
      c.style.transform =
        "translateX(" +
        d * 262 +
        "px) translateZ(" +
        -ad * 100 +
        "px) rotateY(" +
        -d * 18 +
        "deg) scale(" +
        (1 - ad * 0.08) +
        ")";
      c.style.opacity = ad === 0 ? 1 : ad === 1 ? 0.4 : 0;
      c.style.pointerEvents = ad > 1 ? "none" : "auto";
      c.style.zIndex = 20 - ad;
      c.innerHTML =
        '<div style="display:flex;gap:10px;align-items:center"><div class="cshape ' +
        C.shape +
        '"></div><div><b>' +
        C.name +
        '</b><div class="crole">' +
        C.role +
        '</div><div class="chp">♥ ' +
        C.hp +
        " HP</div></div></div>" +
        '<div class="cl">' +
        C.desc +
        "</div>" +
        '<div class="tg" style="margin-top:auto">' +
        (on ? "● Selected" : "Unlocked") +
        "</div>";
    });
  }
  const PASSIVE = {
    commando: [
      "Tempo",
      "Every hit adds a stack of faster fire and movement. A missed shot costs 2 stacks, and being hit wipes them.",
    ],
    bandit: [
      "Marked for Death",
      "Your first hit marks an enemy for bonus damage. Killing a marked enemy refunds a round.",
    ],
    mercenary: [
      "Chain",
      "Every hit builds Chain for move speed, with a shockwave finisher at 10 stacks. Being hit wipes it.",
    ],
  };
  function drawClsInfo() {
    const el = document.getElementById("clsInfo");
    if (!el) return;
    const C = CLASSES[meta.cls];
    const sk = Object.entries(SKILLS)
      .filter(([k, S]) => S.cls === meta.cls)
      .map(
        ([k, S]) =>
          '<span class="ck" style="--c:' +
          S.col +
          '">' +
          S.ic +
          " " +
          S.n +
          " <i>" +
          ["I", "II", "III"][S.tier] +
          (skOpen(k) ? "" : " 🔒") +
          "</i></span>",
      )
      .join("");
    const wp = wpIds()
      .map((id) => {
        const W = GUNS[id] || SWORDS[id];
        return (
          '<span class="ck" style="--c:' +
          W.col +
          '">' +
          W.name +
          (id === C.start ? " <i>starter</i>" : "") +
          "</span>"
        );
      })
      .join("");
    el.style.setProperty("--c", C.col);
    el.innerHTML =
      '<div class="ci-desc"><b>' +
      C.name +
      "</b> · " +
      C.desc +
      "</div>" +
      '<div class="ci-hp"><h5>Health · ' +
      C.hp +
      " HP</h5>" +
      C.hpNote +
      "</div>" +
      '<div class="ci-pas"><h5>Passive · ' +
      (PASSIVE[meta.cls] || ["", ""])[0] +
      "</h5>" +
      (PASSIVE[meta.cls] || ["", ""])[1] +
      "</div>";
  }
  function wpInfo(id) {
    const own = meta.weap.includes(id),
      sw = famOf(meta.cls) === "sword",
      W = sw ? SWORDS[id] : GUNS[id],
      col = W.col;
    const stat = sw
      ? "DMG " +
        W.dmg +
        " · " +
        (1 / W.cd).toFixed(1) +
        " swings/s · reach " +
        W.reach
      : "DMG " +
        WDMG[id] +
        (W.pel > 1 ? " ×" + W.pel : "") +
        " · " +
        (1 / W.cd).toFixed(1) +
        " shots/s · mag " +
        W.mag;
    return {
      col,
      html:
        '<div class="tier">' +
        CLASSES[meta.cls].name +
        " weapon</div><h4>" +
        W.name +
        "</h4>" +
        (sw ? W.desc : WDESC[id] || "") +
        '<br><span style="color:#9aa3b8">' +
        stat +
        "</span><br>" +
        (own
          ? wpSel() === id
            ? '<b style="color:' + col + '">● Equipped</b>'
            : "Click to equip"
          : '<span class="need">Locked · costs ' +
            wpCost(id) +
            " essence (click to unlock)</span>"),
    };
  }
  function skInfo(id) {
    if (!SKILLS[id]) return { col: "#ffffff", html: "" };
    const S = SKILLS[id],
      open = skOpen(id),
      wrong = S.cls && S.cls !== meta.cls;
    return {
      col: S.col,
      html:
        '<div class="tier">' +
        SK_TIER[S.tier] +
        " skill" +
        "" +
        " · " +
        S.cd +
        "s cooldown</div><h4>" +
        S.ic +
        " " +
        S.n +
        "</h4>" +
        S.d +
        (wrong
          ? '<br><span class="need">Only the ' +
            CLASSES[S.cls].name +
            " can use this.</span>"
          : !open
            ? '<br><span class="need">Locked: defeat ' +
              SK_BOSS[SK_NEED[S.tier]] +
              " in a run to unlock.</span>"
            : meta.skill === id
              ? '<br><b style="color:' + S.col + '">● Equipped</b>'
              : ""),
    };
  }
  function showInfo(o) {
    const inf = document.getElementById("skInfo");
    o = o || (infoSet === "w" ? wpInfo(wpSel()) : skInfo(meta.skill));
    inf.style.setProperty("--c", o.col);
    inf.innerHTML = o.html;
  }
  function drawWeapons() {
    const g = document.getElementById("wpGrid");
    g.innerHTML = "";
    for (const id of wpIds()) {
      const sw = famOf(meta.cls) === "sword",
        W = sw ? SWORDS[id] : GUNS[id],
        own = meta.weap.includes(id),
        b = document.createElement("button");
      b.className =
        "sk wp" + (own ? "" : " lock") + (wpSel() === id ? " sel" : "");
      b.style.setProperty("--c", W.col);
      {
        const im = !sw && window.HUD_ART && window.HUD_ART[gunKey(id)];
        b.innerHTML =
          im && im.src ? '<img alt="" src="' + im.src + '">' : W.tag;
      }
      b.innerHTML += own ? "" : '<span class="cost">' + wpCost(id) + "</span>";
      b.onmouseenter = () => showInfo(wpInfo(id));
      b.onmouseleave = () => showInfo();
      b.onclick = () => {
        if (own) {
          setSel(id);
          saveMeta();
          sfx("pick");
          infoSet = "w";
        } else if (meta.ess >= wpCost(id)) {
          meta.ess -= wpCost(id);
          meta.weap.push(id);
          setSel(id);
          saveMeta();
          sfx("pick");
          infoSet = "w";
        } else sfx("hit");
        hub();
      };
      g.appendChild(b);
    }
  }
  function drawSkills() {
    const g = document.getElementById("skGrid");
    g.innerHTML = "";
    for (const [id, S] of Object.entries(SKILLS)) {
      if (S.cls && S.cls !== meta.cls) continue;
      const open = skOpen(id),
        b = document.createElement("button");
      b.className =
        "sk" + (open ? "" : " lock") + (meta.skill === id ? " sel" : "");
      b.style.setProperty("--c", S.col);
      b.innerHTML =
        S.ic + '<span class="t">' + ["I", "II", "III"][S.tier] + "</span>";
      b.onmouseenter = () => showInfo(skInfo(id));
      b.onmouseleave = () => showInfo();
      b.onclick = () => {
        if (open) {
          meta.skill = id;
          meta.csk[meta.cls] = id;
          saveMeta();
          sfx("pick");
          infoSet = "s";
        } else sfx("hit");
        hub();
      };
      g.appendChild(b);
    }
  }
  function hub() {
    const el = (id) => document.getElementById(id);
    el("rgEss").textContent = Math.round(meta.ess).toLocaleString("en-US");
    {
      const grp = (k, v) =>
        '<span style="display:inline-flex;align-items:center;gap:4px;margin-right:30px">' +
        IC(k) +
        "<b>" +
        v +
        "</b></span>";
      el("rgStats").innerHTML =
        grp("layer", meta.bestLayer) +
        grp("kills", meta.bestKills) +
        grp("runs", meta.runs);
    }
    const g = document.createElement("div");
    for (const [k, u] of []) {
      const L = lvl(k),
        maxed = L >= u.max,
        cost = maxed ? 0 : upCost(k),
        card = document.createElement("div");
      card.className = "rg-card";
      card.style.setProperty("--c", u.col);
      card.innerHTML =
        "<b>" +
        u.name +
        "</b><span>" +
        u.desc +
        '</span><div class="pips">' +
        Array.from(
          { length: u.max },
          (_, i) => '<i class="' + (i < L ? "on" : "") + '"></i>',
        ).join("") +
        "</div>";
      const b = document.createElement("button");
      b.className = "rg-buy";
      b.textContent = maxed ? "MAX" : cost;
      b.title = maxed ? "Maxed out" : "Upgrade for " + cost + " essence";
      b.disabled = maxed || meta.ess < cost;
      b.onclick = () => {
        if (meta.ess >= cost && !maxed) {
          meta.ess -= cost;
          meta.up[k] = L + 1;
          saveMeta();
          sfx("pick");
          hub();
        }
      };
      card.appendChild(b);
      g.appendChild(card);
    }
    drawCls();
    drawClsInfo();
    drawSkills();
    showInfo();
    {
      const C = CLASSES[meta.cls],
        hn = el("rgHeroName");
      hn.style.setProperty("--c", C.col);
      hn.innerHTML = "<b>" + C.name + "</b><span>" + C.role + "</span>";
    }
  }
  document.getElementById("wPrev").onclick = () => {
    clsCur = (CLS_IDS.indexOf(meta.cls) + CLS_IDS.length - 1) % CLS_IDS.length;
    setClass(CLS_IDS[clsCur]);
  };
  document.getElementById("wNext").onclick = () => {
    clsCur = (CLS_IDS.indexOf(meta.cls) + 1) % CLS_IDS.length;
    setClass(CLS_IDS[clsCur]);
  };
  addEventListener("keydown", (e) => {
    const r = document.getElementById("rogue");
    if (
      r &&
      !r.hidden &&
      inMenu &&
      !R.on &&
      (e.key === "ArrowLeft" || e.key === "ArrowRight")
    )
      document
        .getElementById(e.key === "ArrowLeft" ? "wPrev" : "wNext")
        .click();
  });
  /* ---------------- roguelite hub: the chosen class looks at the cursor ---------------- */
  {
    const cv = document.getElementById("rgHero"),
      g = cv.getContext("2d");
    let mx = innerWidth * 0.75,
      my = innerHeight * 0.45,
      ang = -0.4,
      run = false;
    addEventListener("pointermove", (e) => {
      mx = e.clientX;
      my = e.clientY;
    });
    const fit = () => {
      const r = cv.getBoundingClientRect(),
        d = Math.min(2, window.devicePixelRatio || 1);
      cv.width = Math.max(1, Math.round(r.width * d));
      cv.height = Math.max(1, Math.round(r.height * d));
    };
    addEventListener("resize", () => {
      if (run) fit();
    });
    function loop(now) {
      const rg = document.getElementById("rogue");
      if (!rg || rg.hidden) {
        run = false;
        return;
      }
      requestAnimationFrame(loop);
      const r = cv.getBoundingClientRect();
      if (r.width < 4) return;
      if (
        Math.abs(
          cv.width - r.width * Math.min(2, window.devicePixelRatio || 1),
        ) > 2
      )
        fit();
      const W = cv.width,
        k = W / r.width,
        t = now / 1000,
        C = CLASSES[meta.cls],
        mel = famOf(meta.cls) === "sword";
      const cx0 = r.left + r.width / 2,
        cy0 = r.top + r.height * 0.42 + Math.sin(t * 1.6) * 6;
      const want = Math.atan2(my - cy0, mx - cx0);
      let df = want - ang;
      df = Math.atan2(Math.sin(df), Math.cos(df));
      ang += df * 0.18;
      const R0 = Math.min(r.width, r.height) * 0.15,
        ca = Math.cos(ang),
        sa = Math.sin(ang),
        w = r.width,
        h = r.height,
        bx = w / 2 + ca * R0 * 0.08,
        by = h * 0.42 + Math.sin(t * 1.6) * 6 + sa * R0 * 0.08;
      g.setTransform(k, 0, 0, k, 0, 0);
      g.clearRect(0, 0, w, h);
      // landing pad: dashed ring and dark pit under the body
      const py = h * 0.42 + R0 * 1.75;
      g.save();
      g.translate(w / 2, py);
      g.strokeStyle = C.col;
      g.globalAlpha = 0.5;
      g.lineWidth = 1.5;
      g.setLineDash([7, 6]);
      g.lineDashOffset = -t * 14;
      g.beginPath();
      g.ellipse(0, 0, R0 * 1.75, R0 * 0.52, 0, 0, 6.283);
      g.stroke();
      g.setLineDash([]);
      g.globalAlpha = 0.35;
      g.beginPath();
      g.ellipse(0, 0, R0 * 1.3, R0 * 0.38, 0, 0, 6.283);
      g.stroke();
      g.globalAlpha = 0.7;
      g.fillStyle = "#05060a";
      g.beginPath();
      g.ellipse(0, 0, R0 * 1.05, R0 * 0.28, 0, 0, 6.283);
      g.fill();
      g.restore();
      // drifting motes
      g.fillStyle = C.col;
      for (let i = 0; i < 16; i++) {
        const a = i * 2.399 + t * 0.15 * (1 + (i % 3)),
          rr = R0 * (1.8 + (i % 5) * 0.35),
          x = w / 2 + Math.cos(a) * rr * 1.2,
          y = h * 0.42 + Math.sin(a * 1.3) * rr * 0.8;
        g.globalAlpha = 0.25 + 0.25 * Math.sin(t * 2 + i);
        g.beginPath();
        g.arc(x, y, 1.5 + (i % 3), 0, 6.283);
        g.fill();
      }
      g.globalAlpha = 1;
      // the body, exactly as in the run, aimed at the cursor
      g.save();
      g.translate(bx, by);
      g.scale(R0 / 13, R0 / 13);
      const wid = selWid(meta.cls),
        W0 = mel ? SWORDS[wid] : GUNS[wid],
        wc = (W0 && W0.col) || "#ffffff";
      if (!mel) {
        const bl =
          wid === "sawn" ? 11 : wid === "lever" || wid === "dmr" ? 20 : 14;
        g.strokeStyle = wc;
        g.lineWidth = 5;
        g.lineCap = "round";
        g.beginPath();
        g.moveTo(ca * 12, sa * 12);
        g.lineTo(ca * (13 + bl), sa * (13 + bl));
        g.stroke();
        g.lineCap = "butt";
      } else {
        g.strokeStyle = wc;
        g.lineWidth = 4;
        g.lineCap = "round";
        const a2 = ang - 0.9;
        g.beginPath();
        g.moveTo(Math.cos(a2) * 14, Math.sin(a2) * 14);
        g.lineTo(Math.cos(a2) * 40, Math.sin(a2) * 40);
        g.stroke();
        g.lineCap = "butt";
      }
      g.shadowColor = C.col;
      g.shadowBlur = 26;
      g.beginPath();
      C.pts.forEach(([da, rm], i) => {
        const an = ang + da,
          rr = 13 * rm,
          x = Math.cos(an) * rr,
          y = Math.sin(an) * rr;
        if (i) g.lineTo(x, y);
        else g.moveTo(x, y);
      });
      g.closePath();
      g.fillStyle = C.col;
      g.fill();
      g.shadowBlur = 0;
      g.lineJoin = "round";
      g.strokeStyle = C.stroke;
      g.lineWidth = 3;
      g.stroke();
      g.fillStyle = "rgba(255,255,255,0.3)";
      g.beginPath();
      g.arc(-3.2, -3.9, 4.5, 0, 6.283);
      g.fill();
      g.fillStyle = "#fff";
      g.beginPath();
      g.arc(ca * 5.5, sa * 5.5, 5, 0, 6.283);
      g.fill();
      g.fillStyle = "#14161c";
      g.beginPath();
      g.arc(ca * 6.8, sa * 6.8, 3.4, 0, 6.283);
      g.fill();
      g.restore();
    }
    window.heroStart = () => {
      if (run) return;
      run = true;
      requestAnimationFrame(() => {
        fit();
        requestAnimationFrame(loop);
      });
    };
  }
  const $e = (id) => document.getElementById(id);
  document.querySelectorAll("[data-ico]").forEach((im) => {
    im.src = ICO[im.dataset.ico].src;
  });
  $e("bRogue").onclick = () => {
    hub();
    showScreen("rogue");
  };
  $e("rgBack").onclick = () => {
    openPlayRow("rowSingle");
    showScreen("play");
  };
  $e("rgGo").onclick = () => {
    rgStart();
    gameOn = true;
    closeMenu();
  };

  /* ---------------- boss cut-in ---------------- */
  function bossCutEnd() {
    R.cut = null;
    const el = document.getElementById("bossCut");
    if (el) el.remove();
  }
  function bossCutIn(type) {
    bossCutEnd();
    const col = EN[type].col,
      name = type === "boss" ? "THE GUARDIAN" : "THE BRUTE",
      title =
        type === "boss"
          ? "Keeper of the sealed door"
          : "It breaks what it cannot catch";
    const el = document.createElement("div");
    el.id = "bossCut";
    el.style.setProperty("--c", col);
    el.innerHTML =
      '<div class="bc-dim"></div><div class="bc-band"><div class="bc-lines"></div><canvas width="520" height="520"></canvas>' +
      '<div class="bc-text"><small>Boss</small><b></b><i></i></div></div><div class="bc-you"><span>VS</span><b></b></div>';
    el.querySelector(".bc-text b").textContent = name;
    el.querySelector(".bc-text i").textContent = title;
    el.querySelector(".bc-you b").textContent = CLASSES[R.p.cls].name;
    const g = el.querySelector("canvas").getContext("2d");
    const shape = (n, r, inner, rot) => {
      g.beginPath();
      for (let i = 0; i < n * 2; i++) {
        const a = rot + (i * Math.PI) / n,
          d = i % 2 ? r * inner : r;
        g.lineTo(260 + Math.cos(a) * d, 260 + Math.sin(a) * d);
      }
      g.closePath();
    };
    if (type === "boss") shape(6, 210, 0.866, 0);
    else shape(8, 230, 0.7, 0.2); // same silhouettes as in the room
    g.fillStyle = col;
    g.fill();
    g.lineWidth = 12;
    g.lineJoin = "round";
    g.strokeStyle = "#fff";
    g.stroke();
    g.fillStyle = "#0a0b0f";
    g.beginPath();
    g.moveTo(130, 205);
    g.lineTo(245, 250);
    g.lineTo(145, 275);
    g.fill();
    g.beginPath();
    g.moveTo(390, 205);
    g.lineTo(275, 250);
    g.lineTo(375, 275);
    g.fill();
    g.fillStyle = "#fff";
    g.beginPath();
    g.arc(185, 248, 11, 0, 6.29);
    g.arc(335, 248, 11, 0, 6.29);
    g.fill();
    document.body.appendChild(el);
  }
  const BI_PAN = 0.8,
    BI_ANIM = 3,
    BI_CUT = 2.6;
  function bossEntrance(rm) {
    bossCutEnd();
    R.shake = 0;
    R.fl.music = "none";
    AudioMgr.musicSync();
    R.cut = {
      t: 0,
      rm,
      type: R.fl.bossType,
      gx: rm.cx,
      gy: rm.cy - 1,
      x: cx(rm.cx),
      y: cx(rm.cy - 1),
      from: { x: R.cam.x, y: R.cam.y },
      landed: false,
      shown: false,
    };
  }
  function bossCutStep(dt) {
    const c = R.cut;
    c.t += dt;
    const z = Z(),
      k = Math.min(1, c.t / BI_PAN),
      e = k * k * (3 - 2 * k);
    R.cam.x = c.from.x + (c.x - winW / z / 2 - c.from.x) * e;
    R.cam.y = c.from.y + (c.y - winH / z / 2 - c.from.y) * e;
    if (!c.landed && c.t >= BI_PAN + BI_ANIM * 0.55) {
      c.landed = true;
      sfx("boom");
    }
    if (!c.shown && c.t >= BI_PAN + BI_ANIM) {
      // entrance over: the real boss appears, music and cut-in start together
      c.shown = true;
      R.spawns.push({
        gx: c.gx,
        gy: c.gy,
        type: c.type,
        room: c.rm.id,
        t: 0,
        boss: true,
      });
      updateSpawns(0);
      R.shake = 0;
      R.fl.music = "boss";
      AudioMgr.musicSync();
      bossCutIn(c.type);
    }
    if (c.t >= BI_PAN + BI_ANIM + BI_CUT) {
      bossCutEnd();
      R.p.inv = Math.max(R.p.inv, 0.5);
    }
  }
  // the entrance itself, drawn in world space: portal opens, boss drops in, slams, roars
  function bossEntranceDraw() {
    const c = R.cut;
    if (!c || c.shown) return;
    const a = Math.max(0, c.t - BI_PAN) / BI_ANIM;
    if (c.t < BI_PAN * 0.6) return;
    const z = Z(),
      col = EN[c.type].col,
      r = EN[c.type].r,
      land = 0.55,
      fall = Math.max(0, Math.min(1, (a - 0.2) / (land - 0.2))),
      after = Math.max(0, a - land);
    const quake = after > 0 && after < 0.2 ? (0.2 - after) * 60 * OPT.shake : 0;
    ctx.save();
    ctx.setTransform(dpr * z, 0, 0, dpr * z, 0, 0);
    ctx.translate(
      c.x - R.cam.x + (Math.random() - 0.5) * quake,
      c.y - R.cam.y + (Math.random() - 0.5) * quake,
    );
    // summoning circle
    const open = Math.min(1, a / 0.2 + 0.15);
    ctx.strokeStyle = col;
    ctx.fillStyle = col;
    ctx.globalAlpha = 0.18 * open;
    ctx.beginPath();
    ctx.ellipse(0, 0, 90 * open, 90 * open, 0, 0, 6.283);
    ctx.fill();
    ctx.globalAlpha = 0.9 * open;
    ctx.lineWidth = 3;
    for (let i = 0; i < 3; i++) {
      const rr = (90 - i * 20) * open,
        s0 = c.t * (i % 2 ? -2.2 : 1.6) + i;
      ctx.beginPath();
      ctx.arc(0, 0, rr, s0, s0 + 4.6);
      ctx.stroke();
    }
    // shockwaves on impact and during the roar
    for (const [at, size] of [
      [0, 260],
      [0.17, 200],
      [0.28, 200],
    ]) {
      const q = (after - at) / 0.2;
      if (after > 0 && q > 0 && q < 1) {
        ctx.globalAlpha = 1 - q;
        ctx.lineWidth = 8 * (1 - q) + 1;
        ctx.beginPath();
        ctx.arc(0, 0, r + size * q, 0, 6.283);
        ctx.stroke();
      }
    }
    if (a > 0.2) {
      const h = (1 - fall * fall) * 420,
        pop =
          after > 0
            ? 1 + Math.sin(after * 38) * 0.18 * Math.max(0, 1 - after * 2.4)
            : 1,
        s = r * 1.25 * (1 + (1 - fall) * 1.2) * pop;
      ctx.globalAlpha = 0.45 * fall;
      ctx.fillStyle = "#000";
      ctx.beginPath();
      ctx.ellipse(
        0,
        r * 0.7,
        r * (0.5 + fall),
        r * 0.35 * (0.5 + fall),
        0,
        0,
        6.283,
      );
      ctx.fill();
      ctx.translate(0, -h);
      ctx.rotate((1 - fall) * 5);
      ctx.globalAlpha = Math.min(1, fall * 3);
      const n = c.type === "boss" ? 6 : 8,
        inner = c.type === "boss" ? 0.866 : 0.7;
      ctx.beginPath();
      for (let i = 0; i < n * 2; i++) {
        const an = (i * Math.PI) / n,
          d = i % 2 ? s * inner : s;
        ctx.lineTo(Math.cos(an) * d, Math.sin(an) * d);
      }
      ctx.closePath();
      ctx.fillStyle = col;
      ctx.shadowColor = col;
      ctx.shadowBlur = 24;
      ctx.fill();
      ctx.shadowBlur = 0;
      ctx.strokeStyle = "#fff";
      ctx.lineWidth = 3;
      ctx.stroke();
      ctx.fillStyle = "#0a0b0f";
      ctx.beginPath();
      ctx.arc(0, 0, s * 0.42, 0, 6.283);
      ctx.fill();
      ctx.fillStyle = "#fff";
      ctx.beginPath();
      ctx.arc(0, 0, s * 0.16 * (after > 0 ? 1.4 : 0.6), 0, 6.283);
      ctx.fill();
    }
    ctx.restore();
  }
  {
    const ru = rgUpdate,
      rs = rgStart,
      rd = rgDraw;
    rgUpdate = function (dt) {
      // the fight is frozen during the entrance and cut-in
      if (R.cut) {
        footsteps(null);
        clearQ();
        bossCutStep(dt);
        return;
      }
      return ru(dt);
    };
    rgDraw = function () {
      rd();
      bossEntranceDraw();
    };
    rgStart = function () {
      bossCutEnd();
      return rs();
    };
  }

  /* ---------------- plug into the existing game loop / menus ---------------- */
  {
    const u0 = update,
      d0 = draw,
      ng0 = newGame,
      om0 = openMenu,
      ss0 = showScreen;
    update = function (dt) {
      if (R.on) return rgUpdate(dt);
      return u0(dt);
    };
    draw = function () {
      if (R.on) return rgDraw();
      if (!P) return;
      return d0();
    };
    newGame = function (...a) {
      R.on = false;
      footsteps(null);
      return ng0(...a);
    };
    openMenu = function () {
      footsteps(null);
      held = [];
      return om0();
    };
    showScreen = function (id) {
      for (const n of [...SCREENS, "rogue"]) $e(n).hidden = n !== id;
      $e("tball").hidden = id !== "title";
      if (id === "title" && window.titleBallStart) window.titleBallStart();
      if (id === "rogue" && window.heroStart) window.heroStart();
      if (id === "rogue") {
        if (document.activeElement && document.activeElement.blur)
          document.activeElement.blur();
      } else $e(screenFocus(id)).focus({ preventScroll: true });
    };
    addEventListener("keydown", (e) => {
      if (R.on && !e.repeat && e.key.toLowerCase() === "e") R.eTap = true;
    });
    addEventListener(
      "keydown",
      (e) => {
        if (R.on && e.key === "Tab") {
          e.preventDefault();
          R.tab = true;
        }
      },
      true,
    );
    addEventListener(
      "keyup",
      (e) => {
        if (e.key === "Tab") {
          e.preventDefault();
          R.tab = false;
        }
      },
      true,
    );
    addEventListener("blur", () => {
      R.tab = false;
    });
    cv.addEventListener("mousedown", (e) => {
      if (R.on) {
        R.click = { x: mouse.cx, y: mouse.cy };
        if (R.dead) R.clickGo = true;
      }
    });
  }
})();

{
  const intro = document.getElementById("intro");
  let done = false;
  const end = () => {
    if (done) return;
    done = true;
    const title = document.getElementById("title"),
      il = intro.querySelector(".il"),
      tl = title.querySelector("h1.logo");
    title.classList.add("morph", "morphing");
    const a = il.getBoundingClientRect(),
      b = tl.getBoundingClientRect();
    const dot = il.querySelector(".spinner rect"),
      tdot = tl.querySelector(".spinner rect");
    try {
      const an = dot.getAnimations().find((x) => x.animationName === "spin");
      if (an && an.currentTime != null)
        tdot.style.animationDelay =
          "-" + ((an.currentTime - 2050 + 3200 * 10) % 3200) + "ms";
    } catch (e) {}
    intro.classList.add("morphout");
    title.classList.add("go");
    void il.offsetWidth;
    il.classList.add("fly");
    il.style.transform =
      "translate(" +
      (b.left - a.left) +
      "px," +
      (b.top - a.top) +
      "px) scale(" +
      b.width / a.width +
      ")";
    setTimeout(() => {
      title.classList.remove("morphing");
      intro.remove();
    }, 1000);
  };
  intro.addEventListener("pointerdown", end);
  addEventListener("keydown", end, { once: true });
  const boot = document.getElementById("boot");
  const go = () => {
    requestAnimationFrame(() =>
      requestAnimationFrame(() => {
        setTimeout(() => {
          document.body.classList.add("ready");
          boot.classList.add("off");
          setTimeout(() => boot.remove(), 600);
          setTimeout(end, 3300);
        }, 4000);
      }),
    );
  };
  if (document.readyState === "complete") go();
  else addEventListener("load", go, { once: true });
}

/* ---------------- menu navigation (keyboard WASD / arrows) ---------------- */
{
  const menuEl = document.getElementById("menu");
  const introUp = () => !!document.getElementById("intro");
  const curScreen = () =>
    [...menuEl.querySelectorAll(".screen")].find((x) => !x.hidden);
  const focusables = () => {
    const sc = curScreen();
    return sc
      ? [...sc.querySelectorAll("button, input")].filter(
          (el) =>
            !el.hidden &&
            !el.disabled &&
            !el.closest("[hidden]") &&
            el.getClientRects().length &&
            getComputedStyle(el).visibility !== "hidden",
        )
      : [];
  };
  const center = (el) => {
    const r = el.getBoundingClientRect();
    return [r.left + r.width / 2, r.top + r.height / 2];
  };
  function spatial(dx, dy) {
    const list = focusables();
    if (!list.length) return;
    let cur = list.includes(document.activeElement)
      ? document.activeElement
      : null;
    if (!cur) {
      (list.find((x) => x.id === "rgGo") || list[0]).focus({
        preventScroll: true,
      });
      return;
    }
    const [cx, cy] = center(cur);
    let best = null,
      bs = 1e9,
      far = null,
      fs = -1e9;
    for (const el of list) {
      if (el === cur) continue;
      const [x, y] = center(el),
        vx = x - cx,
        vy = y - cy;
      const along = vx * dx + vy * dy,
        perp = Math.abs(dx ? vy : vx);
      if (along > 4) {
        const sc = dy
          ? Math.floor(along / 16) * 10000 + perp
          : along + perp * 2.2;
        if (sc < bs) {
          bs = sc;
          best = el;
        }
      }
      const back = -along - perp * 0.35;
      if (back > fs) {
        fs = back;
        far = el;
      }
    }
    const t = best || (dy ? far : null);
    if (t) t.focus({ preventScroll: true });
  }
  function nudge(el, dir) {
    const st = (+el.max - +el.min) / 20 || 1;
    el.value = Math.max(+el.min, Math.min(+el.max, +el.value + dir * st));
    el.dispatchEvent(new Event("input", { bubbles: true }));
  }
  window.menuNav = function (k) {
    // k: 'up' | 'down' | 'left' | 'right'
    document.body.classList.add("kb");
    const el = document.activeElement,
      rogue = !document.getElementById("rogue").hidden;
    if (!focusables().includes(el)) {
      spatial(0, 0);
      return;
    }
    if ((k === "left" || k === "right") && el && el.type === "range") {
      nudge(el, k === "left" ? -1 : 1);
      return;
    }
    if (
      rogue &&
      (k === "left" || k === "right") &&
      el &&
      (el.id === "wPrev" || el.id === "wNext")
    ) {
      document.getElementById(k === "left" ? "wPrev" : "wNext").click();
      return;
    }
    spatial(
      k === "left" ? -1 : k === "right" ? 1 : 0,
      k === "up" ? -1 : k === "down" ? 1 : 0,
    );
  };
  const KMAP = {
    w: "up",
    arrowup: "up",
    s: "down",
    arrowdown: "down",
    a: "left",
    d: "right",
  };
  addEventListener(
    "keydown",
    (e) => {
      if (!inMenu || introUp() || e.ctrlKey || e.metaKey || e.altKey) return;
      const k = e.key.toLowerCase(),
        dir =
          KMAP[k] ||
          (k === "arrowleft" ? "left" : k === "arrowright" ? "right" : null);
      if (!dir) return;
      const rogue = !document.getElementById("rogue").hidden;
      if (rogue && (k === "arrowleft" || k === "arrowright")) return; // existing handler cycles class
      e.preventDefault();
      e.stopImmediatePropagation();
      menuNav(dir);
    },
    true,
  );
  addEventListener("pointerdown", () => document.body.classList.remove("kb"));
  menuEl.addEventListener("pointerover", (e) => {
    const b = e.target.closest && e.target.closest("button");
    if (b && !b.closest("[hidden]") && e.pointerType !== "touch")
      b.focus({ preventScroll: true });
  });
  menuEl.addEventListener("keydown", (e) => {
    if (
      e.key === "Enter" &&
      document.activeElement &&
      document.activeElement.type === "checkbox"
    ) {
      e.preventDefault();
      document.activeElement.click();
    }
  });
  document.getElementById("bControls").onclick = () => showScreen("controls");
  document.getElementById("bCtlBack").onclick = () => showScreen("options");
}

/* ---------------- swipe transition between menu screens ---------------- */
{
  const ORDER = {
    title: 0,
    options: 1,
    play: 1,
    controls: 2,
    audio: 2,
    gameplay: 2,
    multi: 2,
    single: 2,
    setup: 3,
  };
  const base = showScreen;
  let tok = 0,
    skip = false;
  const cur = () => [...SCREENS, "rogue"].find((n) => !$(n).hidden);
  const om = openMenu;
  openMenu = function () {
    skip = true;
    try {
      return om.apply(this, arguments);
    } finally {
      skip = false;
    }
  };
  showScreen = function (id) {
    const from = cur();
    if (
      skip ||
      !from ||
      from === id ||
      !(from in ORDER) ||
      !(id in ORDER) ||
      menuEl.style.display === "none"
    ) {
      tok++;
      return base(id);
    }
    const dir = ORDER[id] >= ORDER[from] ? 1 : -1,
      my = ++tok,
      el = $(from);
    document.activeElement &&
      document.activeElement.blur &&
      document.activeElement.blur();
    menuEl.style.pointerEvents = "none";
    const out = el.animate(
      [
        { transform: "none", opacity: 1 },
        { transform: "translateX(" + -dir * 14 + "vw)", opacity: 0 },
      ],
      { duration: 260, easing: "cubic-bezier(.5,0,.9,.5)", fill: "forwards" },
    );
    out.onfinish = () => {
      out.cancel();
      menuEl.style.pointerEvents = "";
      if (my !== tok) return;
      base(id);
      $(id).animate(
        [
          { transform: "translateX(" + dir * 16 + "vw)", opacity: 0 },
          { transform: "none", opacity: 1 },
        ],
        { duration: 520, easing: "cubic-bezier(.15,.85,.25,1)" },
      );
    };
  };
}
// rogue card stagger
{
  const g = document.getElementById("rgUp");
  if (g)
    new MutationObserver(() => {
      [...g.children].forEach((c, i) => c.style.setProperty("--n", i));
    }).observe(g, { childList: true });
}
