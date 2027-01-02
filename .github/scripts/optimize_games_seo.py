#!/usr/bin/env python3
"""
Post-sync Technical SEO & Structured Data Optimizer for /games/ (TeknoGame).

Runs safely after `rsync -a --delete` in `.github/workflows/sync-games.yml` (and manually
in development) on Next.js static export output (`games/`) + standalone HTML5 games (`games/games/`).
Synchronizes edits across both SSR HTML and React Server Component (`__next_f` / `__next.*.txt`)
payloads so React 19 `hydrateRoot` completes with zero hydration mismatches.
"""

from __future__ import annotations

import html as html_lib
import json
import pathlib
import re
import sys
from datetime import datetime, timezone
from xml.sax.saxutils import escape as xml_escape

ROOT = pathlib.Path(__file__).resolve().parents[2]
GAMES_DIR = ROOT / "games"
BASE_URL = "https://teknotama.com/games"
CANONICAL_HOME = f"{BASE_URL}/"
FALLBACK_OG_IMAGE = f"{BASE_URL}/TeknoGame_logo_red.png"

CAT_SLUG_ALIASES = {
    "Arkade": "arcade",
    "Arcade": "arcade",
    "Petualangan": "adventure",
    "Adventure": "adventure",
    "Teka-teki": "puzzle",
    "Puzzle": "puzzle",
    "Aksi": "action",
    "Action": "action",
    "Santai": "casual",
    "Casual": "casual",
    "Olahraga": "sports",
    "Sports": "sports",
}


def replace_exact_and_json_escaped(text: str, old: str, new: str) -> str:
    """Replace literal `old`->`new` plus HTML-entity, unicode-escaped (`\\u0026`), and JSON-escaped forms."""
    if not old or old == new:
        return text
    variants = [(old, new)]
    old_h = html_lib.escape(old, quote=False)
    new_h = html_lib.escape(new, quote=False)
    if old_h != old or new_h != new:
        variants.append((old_h, new_h))
    if "&" in old or "&" in new:
        variants.append((old.replace("&", r"\u0026"), new.replace("&", r"\u0026")))
    for o, n in variants:
        text = text.replace(o, n)
        o_j1 = json.dumps(o, ensure_ascii=False)[1:-1]
        n_j1 = json.dumps(n, ensure_ascii=False)[1:-1]
        if o_j1 != o:
            text = text.replace(o_j1, n_j1)
        o_j2 = json.dumps(o_j1, ensure_ascii=False)[1:-1]
        n_j2 = json.dumps(n_j1, ensure_ascii=False)[1:-1]
        if o_j2 != o_j1:
            text = text.replace(o_j2, n_j2)
    return text


def replace_head_title_and_meta_only(text: str, old_val: str, new_val: str) -> str:
    """Replace title/meta values only inside head/metadata attributes & RSC head nodes (never body UI text)."""
    for pat_old, pat_new in [
        (f"<title>{old_val}</title>", f"<title>{new_val}</title>"),
        (f'content="{old_val}"', f'content="{new_val}"'),
        (f'"children":"{old_val}"', f'"children":"{new_val}"'),
        (f'"content":"{old_val}"', f'"content":"{new_val}"'),
    ]:
        text = replace_exact_and_json_escaped(text, pat_old, pat_new)
    return text


def shorten_sentence(text: str, max_len: int) -> str:
    text = re.sub(r"\s+", " ", text).strip()
    if len(text) <= max_len:
        return text
    cut = text[: max_len - 1]
    if " " in cut:
        cut = cut.rsplit(" ", 1)[0]
    return cut.rstrip(" ,;:-") + "…"


def build_game_seo_title(raw_title: str) -> str:
    cand = f"{raw_title} — Main Gratis | TeknoGame"
    if len(cand) <= 65:
        return cand
    short = raw_title.split(":", 1)[0].strip() if ":" in raw_title else raw_title
    cand2 = f"{short} — Game Online Gratis | TeknoGame"
    if len(cand2) <= 65:
        return cand2
    cand3 = f"{short} — Main Gratis | TeknoGame"
    if len(cand3) <= 65:
        return cand3
    return shorten_sentence(f"{short} | TeknoGame", 65)


def build_game_seo_desc(raw_desc: str) -> str:
    base = re.sub(r"\s+", " ", raw_desc).strip()
    suffix = " Main gratis langsung di browser HP & PC di TeknoGame."
    if len(base) + len(suffix) <= 155:
        return base + suffix
    short_suffix = " Main gratis tanpa download di TeknoGame."
    if len(base) + len(short_suffix) <= 155:
        return base + short_suffix
    return shorten_sentence(base, 155)


def pick_game_image(slug: str) -> str:
    for ext in ("webp", "png"):
        cand = GAMES_DIR / "images" / "games" / f"{slug}.{ext}"
        if cand.exists():
            return f"{BASE_URL}/images/games/{slug}.{ext}"
    return FALLBACK_OG_IMAGE


def discover_games() -> list[dict]:
    games: list[dict] = []
    play_dir = GAMES_DIR / "play"
    for html_path in sorted(play_dir.glob("*.html")):
        slug = html_path.stem
        txt = html_path.read_text(encoding="utf-8", errors="replace")

        raw_title = slug.replace("-", " ").title()
        raw_desc = f"Mainkan {raw_title} gratis langsung di browser."
        genre = "Arkade"
        cat_slug = "arcade"

        for m in re.finditer(r'<script type="application/ld\+json">(.*?)</script>', txt, re.S):
            try:
                obj = json.loads(m.group(1))
            except Exception:
                continue
            if isinstance(obj, dict) and obj.get("@type") == "VideoGame":
                raw_title = str(obj.get("name") or raw_title).strip()
                raw_desc = str(obj.get("description") or raw_desc).strip()
                genre = str(obj.get("genre") or genre).strip()
                cat_slug = CAT_SLUG_ALIASES.get(genre, "arcade")
                break

        games.append(
            {
                "slug": slug,
                "title": raw_title,
                "description": raw_desc,
                "genre": genre,
                "category": cat_slug,
                "image": pick_game_image(slug),
                "url": f"{BASE_URL}/play/{slug}",
            }
        )
    return games


def _remove_rsc_slice(txt: str, start_tok: str, end_anchor: str, max_span: int = 5000) -> str:
    idx = txt.find(start_tok)
    while idx != -1:
        end_idx = txt.find(end_anchor, idx)
        if end_idx != -1 and (end_idx - idx) < max_span:
            txt = txt[:idx] + txt[end_idx:]
            idx = txt.find(start_tok, idx)
        else:
            idx = txt.find(start_tok, idx + len(start_tok))
    return txt


def strip_hardcoded_root_layout_duplicates(txt: str, is_html: bool) -> str:
    """
    Removes duplicate SEO tags hardcoded directly inside JSX `<head>` of `src/app/layout.tsx`
    in both SSR `<head>` and serialized Next.js RSC payloads.
    """
    if is_html:
        # 1) HTML <head> duplicate meta tags emitted right after Next.js icon links
        txt = re.sub(
            r'(?<=apple-touch-icon" href="/games/TeknoGame_logo_red\.png"/>)'
            r'<title>Game Online Gratis Tanpa Download – TeknoGame</title>.*?'
            r'<meta name="twitter:image" content="https://www\.teknotama\.com/path-gambar-og-games\.jpg"/>',
            "",
            txt,
            flags=re.S,
        )
        # 2) HTML <head> duplicate WebSite JSON-LD pointing to www.teknotama.com/games/
        txt = re.sub(
            r'<script type="application/ld\+json">\{"@context":"https://schema\.org","@type":"WebSite","name":"TeknoGame","alternateName":"Teknotama Games","url":"https://www\.teknotama\.com/games/".*?</script>',
            "",
            txt,
            flags=re.S,
        )
        # 3) RSC inline flight chunks (`self.__next_f.push`) inside HTML (double-escaped)
        raw_start = '["$","title",null,{"children":"Game Online Gratis Tanpa Download – TeknoGame"}]'
        raw_end = '["$","link",null,{"rel":"preconnect","href":"https://pagead2.googlesyndication.com"}]'
        esc_start = json.dumps(raw_start, ensure_ascii=False)[1:-1]
        esc_end = json.dumps(raw_end, ensure_ascii=False)[1:-1]
        txt = _remove_rsc_slice(txt, esc_start, esc_end)
    else:
        # Unescaped RSC flight files (`__next._full.txt`, `index.txt`, etc.)
        raw_start = '["$","title",null,{"children":"Game Online Gratis Tanpa Download – TeknoGame"}]'
        raw_end = '["$","link",null,{"rel":"preconnect","href":"https://pagead2.googlesyndication.com"}]'
        txt = _remove_rsc_slice(txt, raw_start, raw_end)

    # Prevent client-side history.replaceState from stripping the canonical trailing slash on /games/
    txt = txt.replace('"/games" + window.location.search', '"/games/" + window.location.search')
    txt = txt.replace('"/games"+window.location.search', '"/games/"+window.location.search')
    txt = txt.replace('(\\"/games\\"+window.location.search)', '(\\"/games/\\"+window.location.search)')
    txt = txt.replace('\\"/games\\"+window.location.search', '\\"/games/\\"+window.location.search')
    return txt


def apply_head_meta_replacements(txt: str, replacements: list[tuple[str, str]]) -> str:
    for old, new in replacements:
        txt = replace_exact_and_json_escaped(txt, old, new)
    return txt


def set_robots_tag(txt: str, robots_val: str, googlebot_val: str | None = None) -> str:
    for old_r in [
        "index, follow",
        "noindex",
    ]:
        if f'content="{old_r}"' in txt:
            txt = replace_exact_and_json_escaped(
                txt,
                f'<meta name="robots" content="{old_r}"/>',
                f'<meta name="robots" content="{robots_val}"/>',
            )
            txt = txt.replace(f'"name":"robots","content":"{old_r}"', f'"name":"robots","content":"{robots_val}"')
            txt = txt.replace(f'\\"name\\":\\"robots\\",\\"content\\":\\"{old_r}\\"', f'\\"name\\":\\"robots\\",\\"content\\":\\"{robots_val}\\"')
    if googlebot_val:
        for old_g in ["index, follow, max-video-preview:-1, max-image-preview:large, max-snippet:-1", "index, follow, max-image-preview:large"]:
            txt = replace_exact_and_json_escaped(
                txt,
                f'<meta name="googlebot" content="{old_g}"/>',
                f'<meta name="googlebot" content="{googlebot_val}"/>',
            )
            txt = txt.replace(f'"name":"googlebot","content":"{old_g}"', f'"name":"googlebot","content":"{googlebot_val}"')
            txt = txt.replace(f'\\"name\\":\\"googlebot\\",\\"content\\":\\"{old_g}\\"', f'\\"name\\":\\"googlebot\\",\\"content\\":\\"{googlebot_val}\\"')
    return txt


def fix_all_game_thumbnail_urls(txt: str) -> str:
    """Populate broken `/games/images/games/.webp` next to `gamePath` slug in all RSC/HTML objects."""
    txt = re.sub(
        r'("thumbnailUrl":")/games/images/games/\.webp(","gamePath":"/games/)([a-z0-9-]+)(/index\.html")',
        r"\1/games/images/games/\3.webp\2\3\4",
        txt,
    )
    txt = re.sub(
        r'(\\"thumbnailUrl\\":\\")/games/images/games/\.webp(\\",\\"gamePath\\":\\"/games/)([a-z0-9-]+)(/index\.html\\")',
        r"\1/games/images/games/\3.webp\2\3\4",
        txt,
    )
    return txt


def remove_canonical(txt: str, canon_href: str) -> str:
    # Remove HTML canonical tag and any escaped/unescaped Next Metadata canonical node cleanly
    txt = txt.replace(f'<link rel="canonical" href="{canon_href}"/>', "")
    raw_node = f'["$","link",null,{{"rel":"canonical","href":"{canon_href}"}}]'
    esc_node = json.dumps(raw_node, ensure_ascii=False)[1:-1]
    for node in (raw_node, esc_node):
        txt = txt.replace(node + ",", "").replace("," + node, "")
    return txt


def dedupe_noindex_robots(txt: str, is_html: bool) -> str:
    if is_html:
        seen = [0]
        def _sub(m):
            seen[0] += 1
            return m.group(0) if seen[0] == 1 else ""
        txt = re.sub(r'<meta name="robots" content="noindex, follow"/>', _sub, txt)
        pat_r2 = r',\[\\"\$\\",\\"meta\\",null,\{\\"name\\":\\"robots\\",\\"content\\":\\"noindex, follow\\"\}\]'
        cnt = [0]
        def _sub_r2(m):
            cnt[0] += 1
            return m.group(0) if cnt[0] == 1 else ""
        txt = re.sub(pat_r2, _sub_r2, txt)
    else:
        pat_r1 = r',\["\$","meta",null,\{"name":"robots","content":"noindex, follow"\}\]'
        cnt = [0]
        def _sub_r1(m):
            cnt[0] += 1
            return m.group(0) if cnt[0] == 1 else ""
        txt = re.sub(pat_r1, _sub_r1, txt)
    return txt


def patch_index_jsonld(txt: str, games: list[dict], is_html: bool) -> str:
    item_list_nodes = [
        {
            "@type": "ListItem",
            "position": i + 1,
            "name": g["title"],
            "url": g["url"],
            "image": g["image"],
        }
        for i, g in enumerate(games)
    ]
    graph_payload = {
        "@context": "https://schema.org",
        "@graph": [
            {
                "@type": "WebSite",
                "name": "TeknoGame",
                "alternateName": "Teknotama Games",
                "url": CANONICAL_HOME,
                "description": f"Portal game online gratis tanpa download persembahan PT Teknotama Prakarsa Mulia. Mainkan {len(games)}+ game HTML5 langsung di browser.",
                "inLanguage": "id-ID",
                "publisher": {
                    "@type": "Organization",
                    "name": "PT Teknotama Prakarsa Mulia",
                    "url": "https://teknotama.com",
                    "logo": FALLBACK_OG_IMAGE,
                },
                "potentialAction": {
                    "@type": "SearchAction",
                    "target": f"{CANONICAL_HOME}?q={{search_term_string}}",
                    "query-input": "required name=search_term_string",
                },
            },
            {
                "@type": "CollectionPage",
                "name": "Koleksi Game Online Gratis TeknoGame",
                "url": CANONICAL_HOME,
                "isPartOf": {"@id": CANONICAL_HOME},
                "inLanguage": "id-ID",
                "mainEntity": {
                    "@type": "ItemList",
                    "numberOfItems": len(games),
                    "itemListElement": item_list_nodes,
                },
            },
        ],
    }
    graph_str = json.dumps(graph_payload, ensure_ascii=False, separators=(",", ":"))
    pat_old = r'\{"@context":"https://schema\.org","@type":"WebSite","name":"Tekno Game"[^\n<]*?"potentialAction":\{[^\n<]*?\}\}'
    if is_html:
        txt = re.sub(
            rf'<script type="application/ld\+json">{pat_old}</script>',
            lambda _m: f'<script type="application/ld+json">{graph_str}</script>',
            txt,
            count=1,
        )
        # Update matching RSC dangerouslySetInnerHTML.__html inside index.html
        g_j1 = json.dumps(graph_str, ensure_ascii=False)[1:-1]
        g_j2 = json.dumps(g_j1, ensure_ascii=False)[1:-1]
        pat_j2 = r'\{\\"\\\\"\\"@context\\\\"\\":\\\\"\\"https://schema\.org\\\\"\\",\\\\"\\"@type\\\\"\\":\\\\"\\"WebSite\\\\"\\",\\\\"\\"name\\\\"\\":\\\\"\\"Tekno Game\\\\"\\".*?search_term_string\\\\"\\"\}\}'
        # Exact target inside self.__next_f
        m_rsc = re.search(
            r'("type\\":\\"application/ld\+json\\",\\"dangerouslySetInnerHTML\\":\{\\"__html\\":\\")(\{.*?Tekno Game.*?\})(\\"\})',
            txt,
        )
        if m_rsc and "CollectionPage" not in m_rsc.group(2):
            txt = txt[: m_rsc.start(2)] + g_j2 + txt[m_rsc.end(2) :]
    else:
        g_j1 = json.dumps(graph_str, ensure_ascii=False)[1:-1]
        m_rsc = re.search(
            r'("type":"application/ld\+json","dangerouslySetInnerHTML":\{"__html":")(\{.*?Tekno Game.*?\})("\})',
            txt,
        )
        if m_rsc and "CollectionPage" not in m_rsc.group(2):
            txt = txt[: m_rsc.start(2)] + g_j1 + txt[m_rsc.end(2) :]
    return txt


def patch_play_jsonld(txt: str, game: dict, is_html: bool) -> str:
    slug = game["slug"]
    img_url = game["image"]
    play_mode = "MultiPlayer" if slug == "werewolf" else "SinglePlayer"

    # Fix broken .webp image URLs in HTML + RSC
    txt = replace_exact_and_json_escaped(
        txt,
        f"{BASE_URL}/games/images/games/.webp",
        img_url,
    )
    txt = replace_exact_and_json_escaped(
        txt,
        "/games/images/games/.webp",
        f"/games/images/games/{slug}.webp" if img_url.endswith(f"{slug}.webp") else "/games/TeknoGame_logo_red.png",
    )
    # Fix BreadcrumbList Tekno Game URL -> canonical trailing slash
    txt = replace_exact_and_json_escaped(
        txt,
        '"name":"Tekno Game","item":"https://teknotama.com/games"',
        f'"name":"Tekno Game","item":"{CANONICAL_HOME}"',
    )
    # Enrich VideoGame schema with playMode & isAccessibleForFree (idempotent across raw & escaped RSC)
    if "isAccessibleForFree" not in txt:
        txt = replace_exact_and_json_escaped(
            txt,
            '"applicationCategory":"Game"',
            f'"applicationCategory":"Game","isAccessibleForFree":true,"playMode":"{play_mode}"',
        )
    return txt


def optimize_companion_files(paths: list[pathlib.Path], fn) -> None:
    for p in paths:
        if not p.exists():
            continue
        is_html = p.suffix == ".html"
        orig = p.read_text(encoding="utf-8", errors="replace")
        updated = fn(orig, is_html)
        if updated != orig:
            p.write_text(updated, encoding="utf-8", newline="")


def optimize_raw_game_iframes(games: list[dict]) -> int:
    count = 0
    for g in games:
        slug = g["slug"]
        raw_idx = GAMES_DIR / "games" / slug / "index.html"
        if not raw_idx.exists():
            continue
        txt = raw_idx.read_text(encoding="utf-8", errors="replace")
        canon = f"{BASE_URL}/play/{slug}"
        inject = f'<meta name="robots" content="noindex, follow"/><link rel="canonical" href="{canon}"/>'
        if 'content="noindex, follow"' not in txt:
            if "<head>" in txt:
                txt = txt.replace("<head>", f"<head>{inject}", 1)
            elif re.search(r"<head\b[^>]*>", txt):
                txt = re.sub(r"(<head\b[^>]*>)", rf"\1{inject}", txt, count=1)
        elif f'href="{canon}"' not in txt and "<head>" in txt:
            txt = txt.replace("<head>", f'<head><link rel="canonical" href="{canon}"/>', 1)
        raw_idx.write_text(txt, encoding="utf-8", newline="")
        count += 1
    return count


def write_sitemap(games: list[dict], active_categories: list[str]) -> None:
    sitemap_path = GAMES_DIR / "sitemap.xml"
    now_iso = datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")
    def build(ts: str) -> str:
        lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">',
            "  <url>",
            f"    <loc>{CANONICAL_HOME}</loc>",
            f"    <lastmod>{ts}</lastmod>",
            "    <changefreq>daily</changefreq>",
            "    <priority>1.0</priority>",
            "  </url>",
        ]
        for cat in active_categories:
            lines.extend(
                [
                    "  <url>",
                    f"    <loc>{BASE_URL}/category/{cat}</loc>",
                    f"    <lastmod>{ts}</lastmod>",
                    "    <changefreq>weekly</changefreq>",
                    "    <priority>0.8</priority>",
                    "  </url>",
                ]
            )
        for g in games:
            lines.extend(
                [
                    "  <url>",
                    f"    <loc>{g['url']}</loc>",
                    f"    <lastmod>{ts}</lastmod>",
                    "    <changefreq>weekly</changefreq>",
                    "    <priority>0.9</priority>",
                    "    <image:image>",
                    f"      <image:loc>{xml_escape(g['image'])}</image:loc>",
                    f"      <image:title>{xml_escape(g['title'])}</image:title>",
                    "    </image:image>",
                    "  </url>",
                ]
            )
        for trust_slug in ("about", "privacy-policy", "terms", "contact"):
            if (GAMES_DIR / f"{trust_slug}.html").exists():
                lines.extend(
                    [
                        "  <url>",
                        f"    <loc>{BASE_URL}/{trust_slug}</loc>",
                        f"    <lastmod>{ts}</lastmod>",
                        "    <changefreq>monthly</changefreq>",
                        "    <priority>0.5</priority>",
                        "  </url>",
                    ]
                )
        lines.append("</urlset>\n")
        return "\n".join(lines)

    if sitemap_path.exists():
        old_xml = sitemap_path.read_text(encoding="utf-8", errors="replace")
        m_ts = re.search(r"<lastmod>([^<]+)</lastmod>", old_xml)
        if m_ts and build(m_ts.group(1)) == old_xml:
            return
    sitemap_path.write_text(build(now_iso), encoding="utf-8", newline="\n")


def inject_holiday_banner_script(games: list[dict], active_categories: list[str]) -> int:
    """Idempotently inject Teknotama holiday banner loader script on public TeknoGame HTML pages."""
    banner_src = "/assets/banners/holiday-banner.js?v=20261228b"
    script_tag = f'<script defer src="{banner_src}"></script>'
    old_re = re.compile(r'<script[^>]+src=["\']/assets/banners/holiday-banner\.js(?:\?[^"\']*)?["\'][^>]*></script>', flags=re.IGNORECASE)

    targets = [GAMES_DIR / "index.html"]
    for cat in active_categories:
        cat_html = GAMES_DIR / "category" / f"{cat}.html"
        if cat_html.is_file():
            targets.append(cat_html)
    for g in games:
        play_html = GAMES_DIR / "play" / f"{g['slug']}.html"
        if play_html.is_file():
            targets.append(play_html)

    updated = 0
    for fpath in targets:
        if not fpath.is_file():
            continue
        txt = fpath.read_text(encoding="utf-8")
        if script_tag in txt:
            continue
        if old_re.search(txt):
            new_txt = old_re.sub(script_tag, txt)
        elif "</body>" in txt:
            new_txt = txt.replace("</body>", f"{script_tag}</body>", 1)
        else:
            continue
        if new_txt != txt:
            fpath.write_text(new_txt, encoding="utf-8")
            updated += 1
    return updated


def inject_tas_client_script(games: list[dict], active_categories: list[str]) -> int:
    """Idempotently inject TeknoAnalyticSystem (TAS) first-party telemetry client on public TeknoGame HTML pages."""
    tas_src = "/assets/tas/tas-client.js?v=20270102"
    script_tag = f'<script defer src="{tas_src}"></script>'
    old_re = re.compile(r'<script[^>]+src=["\']/assets/tas/tas-client\.js(?:\?[^"\']*)?["\'][^>]*></script>', flags=re.IGNORECASE)

    targets = [GAMES_DIR / "index.html"]
    for cat in active_categories:
        cat_html = GAMES_DIR / "category" / f"{cat}.html"
        if cat_html.is_file():
            targets.append(cat_html)
    for g in games:
        play_html = GAMES_DIR / "play" / f"{g['slug']}.html"
        if play_html.is_file():
            targets.append(play_html)
    for trust_slug in ("about", "privacy-policy", "terms", "contact"):
        t_html = GAMES_DIR / f"{trust_slug}.html"
        if t_html.is_file():
            targets.append(t_html)

    updated = 0
    for fpath in targets:
        if not fpath.is_file():
            continue
        txt = fpath.read_text(encoding="utf-8")
        if script_tag in txt:
            continue
        if old_re.search(txt):
            new_txt = old_re.sub(script_tag, txt)
        elif "</body>" in txt:
            new_txt = txt.replace("</body>", f"{script_tag}</body>", 1)
        else:
            continue
        if new_txt != txt:
            fpath.write_text(new_txt, encoding="utf-8")
            updated += 1
    return updated


def apply_seo_overrides(games: list[dict], active_categories: list[str]) -> int:
    """Apply persistent SEO CMS overrides (games/seo_overrides.json or marketing compiled cache) across HTML & RSC."""
    override_candidates = [
        GAMES_DIR / "seo_overrides.json",
        ROOT / "marketing" / "data" / "seo_compiled" / "teknogame.json",
    ]
    override_data = None
    for cand in override_candidates:
        if cand.is_file():
            try:
                loaded = json.loads(cand.read_text(encoding="utf-8"))
                if isinstance(loaded, dict):
                    override_data = loaded.get("pages", loaded) if "pages" in loaded else loaded
                    break
            except Exception:
                continue

    if not override_data or not isinstance(override_data, dict):
        return 0

    applied = 0
    for url_path, entry in override_data.items():
        if not isinstance(entry, dict):
            continue
        new_title = str(entry.get("title", "")).strip()
        new_desc = str(entry.get("description", "")).strip()
        if ("<" in new_title or ">" in new_title) or ("<" in new_desc or ">" in new_desc):
            continue
        if not new_title and not new_desc:
            continue

        norm_path = url_path.rstrip("/")
        if norm_path in ("/games", "/games/index.html"):
            targets = [
                GAMES_DIR / "index.html",
                GAMES_DIR / "index.txt",
                GAMES_DIR / "__next._full.txt",
                GAMES_DIR / "__next.__PAGE__.txt",
            ]
        elif norm_path.startswith("/games/play/"):
            slug = norm_path.split("/games/play/", 1)[1].strip("/")
            if not re.fullmatch(r"[a-z0-9\-]+", slug, flags=re.IGNORECASE):
                continue
            targets = [
                GAMES_DIR / "play" / f"{slug}.html",
                GAMES_DIR / "play" / f"{slug}.txt",
                GAMES_DIR / "play" / slug / "__next._full.txt",
                GAMES_DIR / "play" / slug / "__next.play" / "$d$slug" / "__PAGE__.txt",
            ]
        elif norm_path.startswith("/games/category/"):
            cat = norm_path.split("/games/category/", 1)[1].strip("/")
            if not re.fullmatch(r"[a-z0-9\-]+", cat, flags=re.IGNORECASE):
                continue
            targets = [
                GAMES_DIR / "category" / f"{cat}.html",
                GAMES_DIR / "category" / f"{cat}.txt",
                GAMES_DIR / "category" / cat / "__next._full.txt",
                GAMES_DIR / "category" / cat / "__next.category" / "$d$category" / "__PAGE__.txt",
            ]
        else:
            continue

        html_file = targets[0]
        if not html_file.is_file():
            continue
        html_txt = html_file.read_text(encoding="utf-8")
        old_title = ""
        old_desc = ""
        mt = re.search(r"<title[^>]*>(.*?)</title>", html_txt, flags=re.IGNORECASE | re.DOTALL)
        if mt:
            old_title = html_lib.unescape(mt.group(1).strip())
        md = re.search(r'<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']', html_txt, flags=re.IGNORECASE)
        if md:
            old_desc = html_lib.unescape(md.group(1).strip())

        def patch_override(txt: str, _is_html: bool, ot=old_title, od=old_desc, nt=new_title, nd=new_desc) -> str:
            if nt and ot and nt != ot:
                txt = replace_head_title_and_meta_only(txt, ot, nt)
            if nd and od and nd != od:
                txt = replace_head_title_and_meta_only(txt, od, nd)
            return txt

        optimize_companion_files(targets, patch_override)
        applied += 1

    return applied


def main() -> int:
    if not (GAMES_DIR / "index.html").exists():
        print("games/index.html not found", file=sys.stderr)
        return 1

    games = discover_games()
    if not games:
        print("No games found under games/play/", file=sys.stderr)
        return 1

    hero_game = next((g for g in games if g["slug"] == "nusantara-runner"), games[0])
    hero_og = hero_game["image"]
    old_layout_title = "Game Online Gratis Tanpa Download – TeknoGame"
    old_layout_desc = "Mainkan game online gratis tanpa download di TeknoGame! Nikmati game HTML5 arcade, petualangan, puzzle, balap, aksi, dan santai langsung di browser."
    old_og_desc = "Jelajahi game HTML5 gratis: arcade, petualangan, puzzle, balap, dan aksi. Main langsung dari browser tanpa instalasi."
    old_tw_desc = "Mainkan game HTML5 gratis langsung di browser. Pilih arcade, puzzle, petualangan, balap, dan lainnya."
    old_og_img = "https://www.teknotama.com/path-gambar-og-games.jpg"
    old_www_home = "https://www.teknotama.com/games/"

    # 1. Homepage (/games/)
    new_home_title = "TeknoGame — Main Game Online Gratis Tanpa Download"
    new_home_desc = f"Main game online gratis tanpa download di TeknoGame. Nikmati {len(games)}+ game HTML5 arcade, puzzle, petualangan & aksi langsung di browser HP atau PC."

    def patch_home(txt: str, is_html: bool) -> str:
        txt = strip_hardcoded_root_layout_duplicates(txt, is_html)
        txt = fix_all_game_thumbnail_urls(txt)
        txt = replace_head_title_and_meta_only(txt, old_layout_title, new_home_title)
        txt = apply_head_meta_replacements(
            txt,
            [
                (old_www_home, CANONICAL_HOME),
                (old_og_img, hero_og),
                (old_layout_desc, new_home_desc),
                (old_og_desc, new_home_desc),
                (old_tw_desc, new_home_desc),
            ],
        )
        txt = patch_index_jsonld(txt, games, is_html)
        return txt

    optimize_companion_files(
        [
            GAMES_DIR / "index.html",
            GAMES_DIR / "index.txt",
            GAMES_DIR / "__next._full.txt",
            GAMES_DIR / "__next.__PAGE__.txt",
        ],
        patch_home,
    )

    # 2. Category pages (/games/category/<cat>)
    active_categories: list[str] = []
    empty_categories: list[str] = []
    COLLECTION_FALLBACK_OG = {
        "game-mabar-online": "werewolf",
        "game-nusantara": "nusantara-runner",
    }
    cat_dir = GAMES_DIR / "category"
    for cat_html in sorted(cat_dir.glob("*.html")):
        cat_id = cat_html.stem
        cat_txt_raw = cat_html.read_text(encoding="utf-8", errors="replace")
        is_empty = "Belum Ada Permainan di Kategori" in cat_txt_raw
        cat_games = [g for g in games if g["category"] == cat_id]
        fallback_slug = COLLECTION_FALLBACK_OG.get(cat_id)
        fallback_game = next((g for g in games if g["slug"] == fallback_slug), None) if fallback_slug else None
        cat_og = cat_games[0]["image"] if cat_games else (fallback_game["image"] if fallback_game else hero_og)
        cat_url = f"{BASE_URL}/category/{cat_id}"

        # Extract generated label from title ("Permainan Kategori Arkade | TeknoGame")
        m_lbl = re.search(r"<title>Permainan Kategori ([^|<]+)\s*\|", cat_txt_raw)
        if not m_lbl:
            m_lbl = re.search(r"<title>Game ([^|<]+?) Online Gratis", cat_txt_raw)
        cat_label = m_lbl.group(1).strip() if m_lbl else cat_id.title()

        if is_empty:
            empty_categories.append(cat_id)
        else:
            active_categories.append(cat_id)

        old_cat_title_full = f"Permainan Kategori {cat_label} | TeknoGame"
        old_cat_title_inner = f"Permainan Kategori {cat_label}"
        old_cat_desc = f"Mainkan aneka permainan kategori {cat_label} secara gratis di portal resmi Tekno Game oleh PT Teknotama Prakarsa Mulia."

        new_cat_title = f"Game {cat_label} Online Gratis | TeknoGame"
        if len(f"Game {cat_label} Online Gratis Tanpa Download | TeknoGame") <= 64:
            new_cat_title = f"Game {cat_label} Online Gratis Tanpa Download | TeknoGame"

        if cat_games:
            names = ", ".join(g["title"].split(":")[0].strip() for g in cat_games[:4])
            new_cat_desc = shorten_sentence(
                f"Main game {cat_label.lower()} online gratis tanpa download di TeknoGame: {names}. Langsung main di browser HP & PC!",
                155,
            )
        else:
            new_cat_desc = f"Kategori game {cat_label} di TeknoGame sedang disiapkan. Jelajahi pilihan game HTML5 gratis kategori lain tanpa download."

        def patch_cat(txt: str, is_html: bool) -> str:
            txt = strip_hardcoded_root_layout_duplicates(txt, is_html)
            txt = fix_all_game_thumbnail_urls(txt)
            txt = apply_head_meta_replacements(
                txt,
                [
                    (old_www_home, cat_url),
                    (old_og_img, cat_og),
                    (old_cat_title_full, new_cat_title),
                    (old_cat_title_inner, new_cat_title.replace(" | TeknoGame", "")),
                    (old_layout_title, new_cat_title),
                    (old_cat_desc, new_cat_desc),
                    (old_og_desc, new_cat_desc),
                    (old_tw_desc, new_cat_desc),
                    (old_layout_desc, new_cat_desc),
                ],
            )
            if is_empty:
                txt = set_robots_tag(txt, "noindex, follow", "noindex, follow")
            return txt

        optimize_companion_files(
            [
                cat_html,
                cat_dir / f"{cat_id}.txt",
                cat_dir / cat_id / "__next._full.txt",
                cat_dir / cat_id / "__next.category" / "$d$category" / "__PAGE__.txt",
            ],
            patch_cat,
        )

    # 3. Play pages (/games/play/<slug>)
    play_dir = GAMES_DIR / "play"
    for g in games:
        slug = g["slug"]
        raw_title = g["title"]
        old_play_title_full = f"{raw_title} - Mainkan Gratis Tanpa Instalasi | TeknoGame"
        old_play_title_inner = f"{raw_title} - Mainkan Gratis Tanpa Instalasi"
        old_play_og_title = f"{raw_title} - Tekno Game"
        old_play_desc_full = f"{g['description']} Mainkan langsung di peramban secara gratis di portal resmi Tekno Game oleh PT Teknotama Prakarsa Mulia."

        new_play_title = build_game_seo_title(raw_title)
        new_play_og_title = new_play_title.replace(" | TeknoGame", "")
        new_play_desc = build_game_seo_desc(g["description"])

        def patch_play(txt: str, is_html: bool, game_obj=g) -> str:
            txt = strip_hardcoded_root_layout_duplicates(txt, is_html)
            txt = fix_all_game_thumbnail_urls(txt)
            txt = patch_play_jsonld(txt, game_obj, is_html)
            txt = apply_head_meta_replacements(
                txt,
                [
                    (old_www_home, game_obj["url"]),
                    (old_og_img, game_obj["image"]),
                    (old_play_title_full, new_play_title),
                    (old_play_title_inner, new_play_og_title),
                    (old_play_og_title, new_play_og_title),
                    (old_play_desc_full, new_play_desc),
                ],
            )
            return txt

        optimize_companion_files(
            [
                play_dir / f"{slug}.html",
                play_dir / f"{slug}.txt",
                play_dir / slug / "__next._full.txt",
                play_dir / slug / "__next.play" / "$d$slug" / "__PAGE__.txt",
            ],
            patch_play,
        )

    # 4. 404 / _not-found / manage-games
    def patch_404(txt: str, is_html: bool) -> str:
        txt = strip_hardcoded_root_layout_duplicates(txt, is_html)
        txt = remove_canonical(txt, old_www_home)
        txt = remove_canonical(txt, CANONICAL_HOME)
        txt = set_robots_tag(txt, "noindex, follow", "noindex, follow")
        txt = dedupe_noindex_robots(txt, is_html)
        txt = apply_head_meta_replacements(
            txt,
            [
                (old_www_home, CANONICAL_HOME),
                (old_og_img, hero_og),
                (old_layout_title, "404 Halaman Tidak Ditemukan | TeknoGame"),
            ],
        )
        return txt

    optimize_companion_files(
        [
            GAMES_DIR / "404.html",
            GAMES_DIR / "_not-found.html",
            GAMES_DIR / "_not-found.txt",
            GAMES_DIR / "_not-found" / "__next._full.txt",
            GAMES_DIR / "_not-found" / "__next._not-found" / "__PAGE__.txt",
        ],
        patch_404,
    )

    def patch_manage(txt: str, is_html: bool) -> str:
        txt = strip_hardcoded_root_layout_duplicates(txt, is_html)
        txt = fix_all_game_thumbnail_urls(txt)
        txt = remove_canonical(txt, old_www_home)
        txt = remove_canonical(txt, CANONICAL_HOME)
        txt = set_robots_tag(txt, "noindex, nofollow, noarchive", "noindex, nofollow")
        txt = apply_head_meta_replacements(
            txt,
            [
                (old_www_home, f"{BASE_URL}/manage-games"),
                (old_og_img, hero_og),
                (old_layout_title, "CMS Manajemen Permainan | TeknoGame"),
            ],
        )
        return txt

    optimize_companion_files(
        [
            GAMES_DIR / "manage-games.html",
            GAMES_DIR / "manage-games.txt",
            GAMES_DIR / "manage-games" / "__next._full.txt",
            GAMES_DIR / "manage-games" / "__next.__PAGE__.txt",
        ],
        patch_manage,
    )

    # 5. Apply persistent SEO CMS overrides (if any), holiday banner loader, TAS client, raw iframes & clean sitemap
    ov_count = apply_seo_overrides(games, active_categories)
    banner_count = inject_holiday_banner_script(games, active_categories)
    tas_count = inject_tas_client_script(games, active_categories)
    raw_count = optimize_raw_game_iframes(games)
    write_sitemap(games, active_categories)

    print(
        f"TeknoGame SEO optimized: {len(games)} games, {len(active_categories)} active categories "
        f"(noindexed empty: {empty_categories}), {raw_count} raw game iframes tagged noindex+canonical, "
        f"{banner_count} pages updated with holiday banner, {tas_count} pages updated with TAS client"
        + (f", {ov_count} SEO overrides applied." if ov_count else ".")
    )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
