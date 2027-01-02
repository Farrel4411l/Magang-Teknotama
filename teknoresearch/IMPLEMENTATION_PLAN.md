# Rencana Pengembangan & Arsitektur Sistem — TeknoResearch (`IMPLEMENTATION_PLAN.md`)

**Proyek:** TeknoResearch (`https://teknotama.com/teknoresearch/`)  
**Entitas Induk:** PT Teknotama Prakarsa Mulia & Anak Perusahaan *(siap ekspansi via UI/UX Research Studio)*  
**Direktori Lokal / Server:** `teknoresearch/` → `/public_html/teknoresearch/`  
**Repository:** `Magang-Teknotama` (branch `main`, baseline commit `69bcea6` / `bd29d25`)  
**Status Dokumen:** **`IMPLEMENTASI v1.0.0 SELESAI & TERVERIFIKASI — SIAP UPLOAD PRODUKSI VIA DEPLOYMENT MANIFEST`**  
**Terakhir Diperbarui:** 2026-12-11  
**Dokumen Terkait:** [README.md](./README.md) &bull; [AGENTS.md](./AGENTS.md) &bull; [PUBLISHING_GUIDE.md](./PUBLISHING_GUIDE.md) &bull; [LOGS.md](./LOGS.md) &bull; [../AGENTS.md](../AGENTS.md)

> Dokumen ini adalah **satu sumber kebenaran (*single source of truth*)** bagi developer, mentor, Ops Agent, QC, dan AI Coding Assistant dalam membangun **TeknoResearch**. Seluruh keputusan hasil diskusi, kontrak SEO akademik (Google Scholar + Bilingual UI / English SEO Metadata), arsitektur *Hybrid Flat-File + Web Research Studio*, keamanan PHP 8.3-strict, *Architecture Decision Records* (`ADR-01` s.d. `ADR-09`), rencana eksekusi bertahap, serta format *Deployment Manifest* dikunci di sini sebelum penulisan kode dimulai.

---

## 1. Visi Produk, Keputusan Final Diskusi, & Adopsi Lintas-Portal

### 1.1 Visi & Standar Kualitas
**TeknoResearch** adalah portal publikasi riset resmi bergaya *corporate research lab* (referensi struktur & ketenangan editorial: Anthropic Research, Stripe Press, DeepMind Research) milik **PT Teknotama Prakarsa Mulia** beserta anak perusahaan / unit risetnya di masa depan. Portal mempublikasikan *Academic Paper*, *Technical Whitepaper*, *Preprint*, dan *Engineering Benchmark* secara **HTML-First**, terindeks optimal di Google Search & Google Scholar, sangat ringan (target Lighthouse Performance/SEO/Accessibility/Best Practices `>= 95`), serta mudah dikelola staf non-teknis (<5 menit per publikasi) tanpa merusak database atau kode inti.

### 1.2 Matriks Keputusan Final (Terkunci Pasca-Diskusi 11 Desember 2026)

| # | Dimensi | Keputusan Final |
| :-: | :--- | :--- |
| **1** | **Ruang Lingkup Proyek** | **100% terisolasi pada `/teknoresearch/` saja.** Subfolder `/teknotaxai/`, `/teknotools/`, `/marketing/`, `/games/`, serta seluruh file di root `/public_html/` **tidak disentuh sama sekali**. |
| **2** | **Mekanisme Deploy & Zero Blast Radius** | **Opsi A:** Rilis produksi mengikuti SOP resmi `AGENTS.md` melalui **Deployment Manifest ke Ops Agent** (FTPS Pure-FTPd TLS maks 8 koneksi paralel). Template workflow GitHub Actions FTP disimpan mandiri di `teknoresearch/docs/deploy-ftp.yml.example` (manual `workflow_dispatch`) agar **nol modifikasi di root `.github/`**. |
| **3** | **Bahasa UI vs Metadata SEO** | **Bilingual UI penuh (`/id/` & `/en/`)** dengan **Metadata SEO & Akademik berbahasa Inggris** (`<title>`, `<meta description>`, OpenGraph/Twitter, Google Scholar `citation_*`, Schema.org `@graph` JSON-LD, dan klasifikasi riset) agar optimal untuk indeksasi Google Scholar & pencarian riset global sekaligus ramah pembaca B2B Indonesia. |
| **4** | **Struktur Entitas & Manajemen Konten** | Saat ini baru terdapat **PT Teknotama Prakarsa Mulia** sebagai entitas induk (*parent entity*) dan belum ada anak perusahaan riil. Karena itu, selain mendukung *flat-file/Git CMS* (`content/`), disediakan **Research Publishing Studio UI/UX (`/teknoresearch/admin/`)** bagi staf internal untuk menambah/mengelola **Anak Perusahaan / Unit Riset**, **Peneliti**, serta **Upload Paper (PDF + Metadata + Markdown)** langsung dari browser secara aman. |
| **5** | **Arah Visual & Penampil PDF** | **Gaya Editorial Research Lab:** permukaan *warm alabaster / crisp off-white* (`#FAFAF8` / `#FFFFFF`), tinta gelap (`#111827`), aksen biru korporat Teknotama (`#0F2A5F` / `#1D4ED8`), tipografi serif editorial untuk judul & abstrak + sans-serif bersih untuk UI + monospace untuk DOI/BibTeX. **Penampil PDF:** *lazy-loaded native browser viewer* (`<iframe>` dimuat *on-demand* saat diklik) + tombol **Download PDF** prominen (0 KB library PDF berat). |
| **6** | **Identitas Korporat & Kontak** | Tautan korporat ringan `teknotama.com ↗` diperbolehkan di navbar/footer (tanpa memuat 1 byte pun CSS/JS milik situs induk). Email kontak kolaborasi riset terpusat di `config/site.php` (default `research@teknotama.com`, mudah diubah 1 baris). |

### 1.3 Best Practices yang Diadopsi dari `TeknoTools` & `Tekno AI Marketing`

| Sumber Referensi | Pola Teruji yang Diadopsi ke TeknoResearch | Alasan & Manfaat Nyata di Server `baciro.idweb.host` |
| :--- | :--- | :--- |
| **Dari `TeknoTools`** | Routing bilingual subpath `/id/` & `/en/` dengan 301 root preserving `?ref=`, `hreflang` (`id`, `en`, `x-default`), & `GTM-K8MSKHH7` | Teruji produksi di LiteSpeed HTTP/3; mencegah *cloaking* `Accept-Language` dan mempertahankan atribusi referral `?ref=teknotamacom`. |
| **Dari `TeknoTools`** | Build lokal Tailwind CSS v3.4 (`npm run build:css` → `assets/css/app.min.css`), inline SVG helper (`tr_icon()`), & content-hash cache-buster (`tr_asset()` berbasis `md5_file()`) | Ukuran CSS ~15–25 KB, nol beban CDN Tailwind/icon di produksi, dan kebal cache browser 7 hari dari `.htaccess` root. |
| **Dari `TeknoTools`** | Scanner `scripts/check-php83-compat.php` (berbasis `token_get_all()`), `scripts/audit-seo.php` (anti *double-escape* H1, cek `<= 60` / `<= 160` char), & Chrome Headless E2E (`360x640`, `768x1024`, `1440x900`) | Menjamin nol sintaks PHP 8.4/8.5 dari CLI lokal `8.5.5` bocor ke server live `ea-php83` (`8.3.37`) serta menjamin kualitas visual & SEO 100% terukur. |
| **Dari `TeknoTools`** | Lesson learned `.htaccess`: larangan `<FilesMatch>` pada file front-controller rewrite target (gunakan guard `THE_REQUEST`) | Mencegah jebakan HTTP `403` internal rewrite pada LiteSpeed/Apache saat mengakses URL bersih `/id/...` dan `/en/...`. |
| **Dari `Tekno AI Marketing`** | Sesi terisolasi 8 jam sliding (`data/sessions/` + auto `.htaccess` `Require all denied`), BCRYPT, CSRF `hash_equals`, `SameSite=Strict; HttpOnly`, & Safe First-Run Admin Setup | Kebal garbage collector `/tmp` cPanel (24 menit), tanpa hardcoded password default di Git, dan aman dari pembajakan first-run di produksi. |
| **Dari `Tekno AI Marketing`** | Penulisan JSON atomik (`flock(LOCK_EX)` + temp-file + `rename()`), Soft-Delete **Kotak Sampah (`data/trash.json`)**, `audit_logs.json`, serta streaming dokumen terproteksi dengan **`HTTP 206 Partial Content`** | Mencegah korupsi file saat akses bersamaan, melindungi staf dari salah hapus PDF permanen, dan memungkinkan pratinjau PDF lancar di semua browser. |
| **Dari `Tekno AI Marketing`** | UX *Dogfooding* anti-overengineering (`ADR-06` & `ADR-10`): alur langkah terpandu `1 → 2 → 3`, Bahasa Indonesia operasional yang jelas, dan 2-Tier RBAC ringkas | Staf non-teknis dapat langsung mengunggah paper atau menambah anak perusahaan dalam <5 menit tanpa istilah teknis membingungkan. |

---

## 2. Arsitektur Sistem, Struktur Direktori, Build Lokal, & Routing `.htaccess`

### 2.1 Diagram Arsitektur Sistem

```mermaid
flowchart LR
    subgraph Dev["Lingkungan Build & QA Lokal (Tidak Diupload ke Server)"]
        TW["src-css/input.css\nTailwind CLI v3 (Node 24)"] -->|"npm run build:css"| CSS["assets/css/app.min.css"]
        QA["scripts/check-php83-compat.php\nscripts/validate-content.php\nscripts/audit-seo.php\ntests/run_tests.php + e2e"] -.->|"Verifikasi Lokal"| Edge
    end

    subgraph Edge["cPanel / LiteSpeed HTTP/3 — /public_html/teknoresearch/ (PHP 8.3.37 ea-php83)"]
        HTA[".htaccess\nea-php83 + RewriteBase /teknoresearch/\n+ Block 403 Internal/JSON/MD/data"]
        FC["index.php → src/App.php + src/Router.php\nClean Bilingual Routes + Technical XML + Admin Studio"]

        subgraph Storage["Layered Storage (Zero Data Loss saat Deploy)"]
            SEED["content/ (Git Seed — Immutable Default)\nentities.json (PT Teknotama), authors.json,\npapers/{slug}/meta.json + body.md + paper.pdf"]
            LIVE["data/ (Runtime Server Only — HTTP 403 & Excluded Deploy!)\nstore/entities.json, store/authors.json,\nstore/papers/{slug}/ (UI uploads PDF/MD/JSON),\nstore/media/, users.json, trash.json,\naudit_logs.json, sessions/, ratelimit/"]
        end

        ENG["src/ContentRepository.php (Merge Seed + Live Overlay)\nSchemaValidator, MarkdownParser (XSS-Safe),\nCitationBuilder (APA/IEEE/BibTeX), SeoBuilder, FeedGenerator"]
        ADMIN["src/AdminAuth.php + src/AdminController.php\n8h Isolated Session + BCRYPT + CSRF + 2-Tier RBAC\n+ Safe PDF/Image Upload + Soft-Delete Trash"]
        TPL["templates/ (SSR HTML5 Modular)\nPublic Pages (ID/EN) + Admin Research Studio (noindex)"]
        PUB["assets/ (css/app.min.css, js/app.js, js/admin.js, img/)"]
    end

    subgraph Clients["Pengunjung, Google Scholar, & Staf Riset"]
        READER["Pembaca B2B / Akademisi\nID/EN UI + Copy Sitasi + Lazy PDF"]
        BOT["Googlebot & Google Scholar\nEnglish SEO Meta + citation_* + @graph JSON-LD\n+ /sitemap.xml + /feed.xml + /paper.pdf"]
        STAFF["Tim Riset / Admin Internal\n/teknoresearch/admin/ (noindex)\nUpload Paper, Tambah Anak Usaha & Penulis"]
    end

    HTA --> FC
    FC --> ENG
    FC --> ADMIN
    ENG --> SEED
    ENG --> LIVE
    ADMIN <-->|"Atomic flock + rename"| LIVE
    FC --> TPL
    TPL --> PUB
    READER <-->|"HTML SSR + ?v=hash + HTTP 206 PDF"| Edge
    BOT <-->|"Crawl HTML-First + XML + PDF"| Edge
    STAFF <-->|"HTTPS + Session Cookie + CSRF"| Edge
```

### 2.2 Struktur Direktori Target (`teknoresearch/`)

Struktur dipisahkan tegas antara **kode produksi `[PROD]`**, **penyimpanan runtime produksi `[RUNTIME — DILARANG DITIMPA]`**, **dokumentasi internal `[DOC]`**, dan **perkakas pengembangan lokal `[DEV ONLY]`**:

```text
teknoresearch/
├── .htaccess                        # [PROD] ea-php83, Options -Indexes, 403 internal/json/md/data, RewriteBase /teknoresearch/
├── .gitignore                       # [DEV]  Ignore data/, node_modules/, .env*, config/*secrets*.php, *.log
├── index.php                        # [PROD] Front-controller tunggal (PHP 8.3 strict_types)
├── AGENTS.md                        # [DOC]  Kontrak server & SOP AI Agent (HTTP 403, tidak diupload)
├── README.md                        # [DOC]  Panduan singkat, arsitektur, perintah lokal, & deploy (HTTP 403, tidak diupload)
├── IMPLEMENTATION_PLAN.md           # [DOC]  Dokumen ini — Blueprint & ADR (HTTP 403, tidak diupload)
├── PUBLISHING_GUIDE.md              # [DOC]  SOP 5 menit upload via UI Studio & jalur Git (HTTP 403, tidak diupload)
├── LOGS.md                          # [DOC]  Log kronologis rilis SemVer, QA, & lessons learned (HTTP 403, tidak diupload)
│
├── config/                          # [PROD - HTTP 403 via .htaccess]
│   ├── site.php                     # Konstanta global (URL kanonik, GTM-K8MSKHH7, kontak, limit upload, tipe dokumen)
│   ├── i18n.php                     # Kamus UI bilingual lengkap (id & en) untuk seluruh halaman publik & 404
│   └── admin_secrets.example.php    # Template kunci aktivasi first-run produksi (di server disalin ke admin_secrets.php, gitignored)
│
├── content/                         # [PROD - JSON/MD diblokir 403, hanya via PHP ContentRepository]
│   ├── entities.json                # Seed entitas induk: PT Teknotama Prakarsa Mulia (hanya induk, siap tambah anak usaha via UI)
│   ├── authors.json                 # Seed profil tim peneliti PT Teknotama (contoh realistis, dapat diedit/hapus di Studio)
│   └── papers/                      # Seed 3 contoh publikasi realistis PT Teknotama (verifikasi filter, sitasi, SEO, & PDF)
│       ├── enterprise-zero-trust-campus-network-architecture/
│       │   ├── meta.json            # Metadata akademik EN + ringkasan opsional ID
│       │   ├── body.md              # Konten terstruktur EN (Executive Summary, Methodology, Results, References)
│       │   ├── body_id.md           # (Opsional) Ringkasan teknis bahasa Indonesia
│       │   └── paper.pdf            # File PDF valid standar (%PDF-1.4) siap diunduh & dipratinjau
│       ├── edge-ai-predictive-maintenance-telemetry-benchmark/
│       │   ├── meta.json
│       │   ├── body.md
│       │   └── paper.pdf
│       └── hybrid-cloud-resilience-indonesian-enterprise-erp/
│           ├── meta.json
│           ├── body.md
│           └── paper.pdf
│
├── src/                             # [PROD - HTTP 403 via .htaccess] Pure Modular PHP 8.3 (declare(strict_types=1))
│   ├── App.php                      # Bootstrap, autoload ringan, security headers, error boundary aman
│   ├── Helpers.php                  # tr_e() XSS escape, tr_asset() md5_file cache-buster, tr_icon() SVG inline, slugify, format tanggal
│   ├── Router.php                   # Dispatcher bilingual (/id/*, /en/*), redirect 301, endpoint XML/PDF/BibTeX, & /admin/*
│   ├── AtomicStore.php              # Operasi baca/tulis JSON atomik (flock LOCK_EX + temp + rename) & manajemen folder data/
│   ├── SchemaValidator.php          # Validator skema ketat entities, authors, & papers (dipakai runtime Studio & CLI)
│   ├── ContentRepository.php        # Layered Loader: gabung content/ (Git Seed) + data/store/ (Live UI Overlay) - data/trash.json
│   ├── MarkdownParser.php           # Parser Markdown→HTML Pure PHP 8.3 (zero vendor, strict allowlist, anti-XSS/javascript:)
│   ├── CitationBuilder.php          # Generator sitasi APA (7th ed.), IEEE, & BibTeX (.bib) akurat dari meta.json
│   ├── SeoBuilder.php               # Generator English SEO metadata, canonical, hreflang, Google Scholar citation_*, & @graph JSON-LD
│   ├── FeedGenerator.php            # Generator dinamis /sitemap.xml (dengan xhtml:link hreflang) & /feed.xml (Atom/RSS 2.0)
│   ├── MediaResponder.php           # Streaming PDF aman (HTTP 206 Range, %PDF- verified) & media logo/avatar dari data/store/media/
│   ├── AdminAuth.php                # Isolated 8h session (data/sessions/), BCRYPT, CSRF, Login Rate-Limit, First-Run Setup, 2-Tier RBAC
│   └── AdminController.php          # Handler API/form Studio: CRUD Papers + Upload PDF, Entities (Anak Usaha), Authors, Trash, Audit, Users
│
├── templates/                       # [PROD - HTTP 403 via .htaccess] Semantic HTML5 SSR
│   ├── layout.php                   # Shell publik: <head> English SEO/Scholar/JSON-LD, GTM-K8MSKHH7, header, footer
│   ├── admin-layout.php             # Shell internal /admin/: strictly noindex, nofollow, noarchive, 0 GTM, CSRF meta
│   ├── partials/
│   │   ├── header.php               # Navbar editorial responsif + switcher ID/EN + tombol search + mobile menu paritas 1:1
│   │   ├── footer.php               # Footer korporat, link entitas, RSS/Sitemap, link balik teknotama.com ↗, utilitas Studio
│   │   ├── breadcrumbs.php          # Breadcrumb visual sinkron 1:1 dengan BreadcrumbList JSON-LD
│   │   └── paper-card.php           # Kartu publikasi editorial seragam lintas Home, Catalog, Entity, & Author
│   └── pages/
│       ├── home.php                 # Research Hub: Hero, statistik ringkas, Featured Papers, Entitas Grup, Quick Search
│       ├── papers.php               # Katalog + multi-filter (Entitas, Topik, Tahun, Tipe), search, sort, paginasi SEO-friendly
│       ├── paper-detail.php         # HTML-First Detail: Metadata, Abstract, Takeaways, Body, Citation Copy/.bib, Lazy PDF, Related
│       ├── entities.php             # Direktori Induk & Anak Usaha (dengan empty-state rapi bila anak usaha belum ditambahkan)
│       ├── entity-detail.php        # Profil entitas, fokus riset, & seluruh publikasinya
│       ├── author-detail.php        # Profil peneliti, afiliasi, ORCID/Scholar/LinkedIn/GitHub, & daftar kontribusi
│       ├── about.php                # Visi R&D grup Teknotama, standar editorial & peer-review internal, kontak kolaborasi
│       ├── 404.php                  # Halaman 404 bilingual (HTTP 404 + X-Robots-Tag: noindex, nofollow)
│       ├── admin-login.php          # Halaman login & wizard First-Run Admin Setup terproteksi
│       └── admin-studio.php         # Dashboard Research Publishing Studio (Tab Papers, Entities, Authors, Trash/Logs, Team)
│
├── assets/                          # [PROD] Aset statis publik (cached 7–30 hari + ?v=content-hash)
│   ├── css/
│   │   └── app.min.css              # Output Tailwind CLI v3 ter-purge & ter-minifikasi (~18–28 KB)
│   ├── js/
│   │   ├── app.js                   # Vanilla ES6 minimal: mobile nav, instant filter, copy sitasi APA/IEEE/BibTeX, lazy PDF toggle, GTM events
│   │   └── admin.js                 # Vanilla ES6 khusus /admin/: guided upload 3 langkah, live SEO meter, live citation preview, CRUD AJAX
│   └── img/
│       ├── brand-mark.svg           # Monogram/emblem ringan TeknoResearch (fallback logo PT Teknotama)
│       └── og-teknoresearch.png     # Default OG image 1200x630px teroptimasi (<= 80 KB)
│
├── data/                            # [RUNTIME SERVER ONLY - HTTP 403, DIABAIKAN GIT & EXCLUDED DEPLOY!]
│   ├── .htaccess                    # Pertahanan lapis kedua: Require all denied
│   ├── users.json                   # Akun admin/editor (BCRYPT hash — dibuat via First-Run Setup)
│   ├── trash.json                   # Kotak Sampah soft-delete (papers, entities, authors + referensi file fisik)
│   ├── audit_logs.json              # Log aktivitas CRUD & auth Studio
│   ├── sessions/                    # Direktori sesi PHP 8 jam terisolasi (chmod 0700 + .htaccess)
│   ├── ratelimit/                   # Bucket rate-limit login brute-force (IP hash)
│   └── store/                       # Overlay data live hasil upload/edit via Research Studio UI
│       ├── entities.json            # Entitas (Induk + Anak Perusahaan yang ditambahkan lewat UI)
│       ├── authors.json             # Penulis yang ditambahkan/diedit lewat UI
│       ├── media/                   # Logo anak perusahaan & avatar peneliti (PNG/JPG/WebP tervalidasi)
│       └── papers/                  # Folder per slug paper yang diupload lewat UI (meta.json, body.md, paper.pdf)
│
├── docs/                            # [DEV/HANDOFF ONLY - HTTP 403, TIDAK DIUPLOAD]
│   └── deploy-ftp.yml.example       # Template referensi GitHub Actions FTP Deploy (manual workflow_dispatch)
├── src-css/                         # [DEV ONLY - HTTP 403, TIDAK DIUPLOAD]
│   └── input.css                    # Sumber Tailwind (@tailwind + token warna editorial & tipografi riset)
├── scripts/                         # [DEV ONLY - HTTP 403, TIDAK DIUPLOAD]
│   ├── check-php83-compat.php       # Scanner token_get_all() anti sintaks/fungsi PHP 8.4/8.5
│   ├── validate-content.php         # Validator skema JSON, integritas relasi entity/author, & keberadaan file PDF valid
│   └── audit-seo.php                # Audit otomatis: title<=60, desc<=160, 1 H1, anti double-escape, Scholar meta, JSON-LD, sitemap
├── tests/                           # [DEV ONLY - HTTP 403, TIDAK DIUPLOAD]
│   ├── run_tests.php                # Suite unit & integrasi PHP (routing, XSS Markdown, sitasi, upload PDF, RBAC, Trash, 404)
│   └── e2e_responsive.mjs           # Chrome Headless CDP lintas viewport 360x640, 768x1024, 1440x900 (0 overflow, 0 error)
├── package.json                     # [DEV ONLY - HTTP 403, TIDAK DIUPLOAD] Script build:css, watch:css, check:js
└── tailwind.config.js               # [DEV ONLY - HTTP 403, TIDAK DIUPLOAD] Token editorial & scan path templates/js
```

> **Efisiensi FTPS (`Pure-FTPd`, maks 8 koneksi):** Total berkas produksi `v1.0.0` hanya **~40–48 file** berukuran ringkas (nol `node_modules/`, nol `vendor/` Composer), sehingga upload awal maupun update inkremental via Ops Agent selesai dalam beberapa detik.

### 2.3 Peta Routing Lengkap & Aturan `teknoresearch/.htaccess`

#### Peta URL Kanonik Lengkap

| Rute / Halaman | URL Kanonik Indonesia (`/id/`) | URL Kanonik Inggris (`/en/`) | Indeksasi & Status |
| :--- | :--- | :--- | :--- |
| Root Folder | `/teknoresearch/` → **301** ke `/teknoresearch/id/` *(preserve `?ref=...`)* | — | Redirect `301` |
| Alias Tanpa Prefix | `/teknoresearch/papers...`, `/entities...`, `/authors...`, `/about` → **301** ke `/teknoresearch/id/...` | — | Redirect `301` |
| Research Hub (Beranda) | `/teknoresearch/id/` | `/teknoresearch/en/` | `index, follow` |
| Katalog Riset | `/teknoresearch/id/papers/` | `/teknoresearch/en/papers/` | `index, follow` *(halaman filter query param kompleks pakai `noindex, follow` atau canonical bersih ke base katalog)* |
| Detail Paper (HTML-First) | `/teknoresearch/id/papers/{slug}/` | `/teknoresearch/en/papers/{slug}/` | `index, follow` *(Google Scholar `citation_abstract_html_url` → `/en/papers/{slug}/`)* |
| Direktori Entitas Grup | `/teknoresearch/id/entities/` | `/teknoresearch/en/entities/` | `index, follow` |
| Detail Entitas / Anak Usaha | `/teknoresearch/id/entities/{entity-slug}/` | `/teknoresearch/en/entities/{entity-slug}/` | `index, follow` |
| Profil Peneliti | `/teknoresearch/id/authors/{author-slug}/` | `/teknoresearch/en/authors/{author-slug}/` | `index, follow` |
| Tentang & Standar Editorial | `/teknoresearch/id/about/` | `/teknoresearch/en/about/` | `index, follow` |
| PDF Publikasi (Canonical PDF) | `/teknoresearch/papers/{slug}/paper.pdf` *(lintas bahasa)* | *(sama)* | `application/pdf`, `HTTP 206 Range` |
| Unduh BibTeX | `/teknoresearch/papers/{slug}/citation.bib` *(lintas bahasa)* | *(sama)* | `X-Robots-Tag: noindex, follow` |
| Media Entitas/Author | `/teknoresearch/media/{filename}` *(whitelist ketat)* | *(sama)* | `image/*`, `Cache-Control: public, max-age=2592000` |
| XML Sitemap Mandiri | `/teknoresearch/sitemap.xml` | *(1 file mencakup semua `/id/` + `/en/` + `xhtml:link`)* | `application/xml` (`Cache-Control: no-cache`) |
| RSS / Atom Feed | `/teknoresearch/feed.xml` | *(publikasi terbaru, metadata EN)* | `application/atom+xml` |
| **Research Publishing Studio** | `/teknoresearch/admin/` & `/teknoresearch/admin/*` | *(UI admin internal)* | **`X-Robots-Tag: noindex, nofollow, noarchive`** |
| Custom 404 | Rute tak dikenal → status HTTP `404` *(bahasa mengikuti prefix `/en/` vs `/id/`)* | *(sama)* | **`X-Robots-Tag: noindex, nofollow`** |

#### Spesifikasi Pembaruan `teknoresearch/.htaccess`
1. Mempertahankan penuh penguncian handler **`ea-php83`** (`AddHandler application/x-httpd-ea-php83 .php .php7 .phtml`) dan `Options -Indexes`.
2. Memblokir HTTP `403` untuk seluruh folder internal:
   `RewriteRule ^(config|data|includes|secrets|views|src|templates|scripts|tests|docs|src-css|node_modules)(/|$) - [F,L]`
3. Memblokir HTTP `403` untuk akses langsung file `.json` & `.md` di mana pun (termasuk di dalam `content/`), plus `.env*`, `*secrets*.php`, `*.log`, `*.sqlite*`, `*.lock`, `*.yml`, `*.yaml`, `package*.json`, `tailwind.config.*`.
4. Memblokir akses langsung `THE_REQUEST` ke `/teknoresearch/index.php` (redirect `301` ke `/teknoresearch/id/`) — **tanpa** memakai `<FilesMatch "index\.php$">` agar tidak memblokir rewrite internal LiteSpeed (mengadopsi *Lesson Learned #1* `TeknoTools`).
5. Menegakkan security headers tambahan lokal (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, serta `Permissions-Policy: camera=(), microphone=(), geolocation=()`) sambil tetap kompatibel dengan header turunan root.
6. Front-controller `RewriteBase /teknoresearch/`:
   - Redirect `^$` → `https://teknotama.com/teknoresearch/id/` (`R=301,L,QSA` di produksi; pada dev lokal `php -S` ditangani bersih oleh `Router.php`).
   - Seluruh request bukan file fisik di `assets/` diteruskan ke `index.php` (`RewriteCond %{REQUEST_FILENAME} !-f`, `RewriteRule ^ index.php [QSA,L]`).

---

## 3. Skema Data Flat-File & Arsitektur Layered Storage

### 3.1 Strategi Layered Storage (`content/` Seed + `data/store/` Live Overlay)
Agar **Git-based CMS** (Master Prompt §3), **UI/UX Upload Studio** (Keputusan Diskusi #4), dan **Zero Data Loss saat Deployment** (`AGENTS.md`) bersatu tanpa konflik:

1. **`content/` (Di dalam Git — Seed & Publikasi Developer):**
   - Berisi entitas induk default (`PT Teknotama Prakarsa Mulia`), seed peneliti awal, dan 3 publikasi contoh realistis PT Teknotama.
   - Developer tetap dapat menambah paper via Git PR di `content/papers/{slug}/`.
2. **`data/store/` (Hanya di Server Live — Diabaikan Git & Dikecualikan dari Deployment Manifest):**
   - Setiap perubahan lewat **Research Publishing Studio (`/teknoresearch/admin/`)** — menambah anak perusahaan baru, mengedit profil peneliti, mengunggah paper PDF baru, atau menyunting abstrak — ditulis secara **atomik** (`flock(LOCK_EX)` + `.tmp` + `rename()`) ke `data/store/`.
3. **Aturan Penggabungan di `src/ContentRepository.php`:**
   - **Entities & Authors:** Dimuat dari `content/*.json`, lalu ditimpa/ditambah oleh entri dengan `id`/`slug` yang sama atau baru dari `data/store/*.json`, lalu disaring terhadap item yang sedang berada di `data/trash.json`.
   - **Papers:** Memindai seluruh subfolder `content/papers/{slug}/` dan `data/store/papers/{slug}/`. Jika `slug` sama ada di keduanya, versi `data/store/` menang (mendukung edit paper seed lewat UI tanpa mengubah folder Git). Paper berstatus `draft` atau berada di `data/trash.json` otomatis tersembunyi dari situs publik, `sitemap.xml`, dan `feed.xml` (hanya terlihat di Studio Admin).
   - **Jaminan Integritas Deploy:** Ketika nanti ada pembaruan kode PHP/CSS via Ops Agent, folder `data/` **tidak pernah ditimpa**, sehingga seluruh anak perusahaan & paper yang sudah diunggah staf lewat UI tetap 100% aman.

### 3.2 Kontrak Skema `entities.json`
Seed awal hanya berisi **PT Teknotama Prakarsa Mulia** sebagai entitas induk (`type: "parent"`, `locked: true` sehingga tidak bisa dihapus). Anak perusahaan yang kelak ditambahkan melalui Research Studio UI otomatis masuk ke `data/store/entities.json` dengan skema identik:

```json
[
  {
    "id": "teknotama",
    "slug": "pt-teknotama-prakarsa-mulia",
    "name": "PT Teknotama Prakarsa Mulia",
    "short_name": "Teknotama",
    "type": "parent",
    "locked": true,
    "status": "active",
    "website": "https://teknotama.com/",
    "logo": "",
    "founded_year": 2018,
    "headquarters": "Jakarta, Indonesia",
    "tagline": {
      "en": "Enterprise IT Infrastructure, Network Engineering, and Applied Systems R&D",
      "id": "Infrastruktur IT Enterprise, Rekayasa Jaringan, dan Riset Sistem Terapan"
    },
    "description": {
      "en": "Parent technology entity conducting applied research in enterprise network architecture, resilient cloud infrastructure, and industrial digital transformation.",
      "id": "Entitas teknologi induk yang menjalankan riset terapan di bidang arsitektur jaringan enterprise, infrastruktur cloud tangguh, dan transformasi digital industri."
    },
    "research_focus": [
      "Enterprise Networking",
      "Zero-Trust Security",
      "Edge AI & Telemetry",
      "Cloud & ERP Resilience"
    ],
    "created_at": "2026-12-11T00:00:00+07:00",
    "updated_at": "2026-12-11T00:00:00+07:00"
  }
]
```

### 3.3 Kontrak Skema `authors.json`

```json
[
  {
    "id": "teknotama-systems-group",
    "slug": "teknotama-systems-engineering-group",
    "name": "Teknotama Systems Engineering Group",
    "role": {
      "en": "Principal Infrastructure & Applied Research Team",
      "id": "Tim Utama Riset Infrastruktur & Rekayasa Sistem"
    },
    "entity_id": "teknotama",
    "bio": {
      "en": "Core engineering research collective at PT Teknotama Prakarsa Mulia focusing on enterprise network reliability, security architecture, and systems benchmarking.",
      "id": "Kelompok riset rekayasa inti di PT Teknotama Prakarsa Mulia yang berfokus pada keandalan jaringan enterprise, arsitektur keamanan, dan benchmark sistem."
    },
    "avatar": "",
    "links": {
      "google_scholar": "",
      "orcid": "",
      "linkedin": "",
      "github": ""
    },
    "status": "active",
    "created_at": "2026-12-11T00:00:00+07:00",
    "updated_at": "2026-12-11T00:00:00+07:00"
  }
]
```

### 3.4 Kontrak Skema `papers/{slug}/meta.json`
Seluruh field SEO & sitasi inti ditulis dalam **Bahasa Inggris** (`title`, `seo_title`, `seo_description`, `abstract`, `keywords`, `topics`, `takeaways`) sesuai Keputusan #3, dengan dukungan field opsional bahasa Indonesia (`title_id`, `abstract_id`, `takeaways_id`, plus file opsional `body_id.md`) agar halaman `/id/papers/{slug}/` dapat menampilkan ringkasan bahasa Indonesia tanpa mengorbankan metadata SEO bahasa Inggris:

```json
{
  "slug": "enterprise-zero-trust-campus-network-architecture",
  "status": "published",
  "featured": true,
  "type": "technical-whitepaper",
  "language": "en",
  "title": "Zero-Trust Segmentation Architecture for Multi-Site Enterprise Campus Networks",
  "title_id": "Arsitektur Segmentasi Zero-Trust untuk Jaringan Kampus Enterprise Multi-Lokasi",
  "seo_title": "Zero-Trust Campus Network Architecture | TeknoResearch",
  "seo_description": "Technical whitepaper by PT Teknotama Prakarsa Mulia detailing phased zero-trust micro-segmentation, VLAN isolation, and failover telemetry for enterprise sites.",
  "entity_id": "teknotama",
  "authors": ["teknotama-systems-engineering-group"],
  "published_date": "2026-11-18",
  "updated_date": "2026-12-10",
  "version": "1.0",
  "doi": "",
  "identifier": "TR-WP-2026-001",
  "publisher": "PT Teknotama Prakarsa Mulia",
  "topics": ["Zero-Trust Security", "Enterprise Networking"],
  "keywords": [
    "zero-trust network architecture",
    "enterprise campus segmentation",
    "VLAN micro-segmentation",
    "network telemetry",
    "B2B IT infrastructure"
  ],
  "abstract": "Enterprise campus networks across distributed commercial and industrial facilities face increasing lateral-movement risk...",
  "abstract_id": "Jaringan kampus enterprise pada fasilitas komersial dan industri tersebar menghadapi risiko pergerakan lateral yang semakin tinggi...",
  "takeaways": [
    "Phased identity-aware segmentation cuts east-west blast radius by isolating OT, IoT, and corporate zones.",
    "Dual-homed core switches with deterministic failover maintain sub-second voice and ERP continuity."
  ],
  "takeaways_id": [
    "Segmentasi bertahap berbasis identitas menekan risiko pergerakan lateral dengan memisahkan zona OT, IoT, dan korporat.",
    "Core switch redundan menjaga kelangsungan layanan ERP dan komunikasi operasional tetap stabil."
  ],
  "pdf_file": "paper.pdf",
  "pdf_size_bytes": 184320,
  "page_count": 14,
  "body_file": "body.md",
  "body_id_file": "body_id.md"
}
```

**Enum Tipe Dokumen Resmi (`config/site.php`):**
- `academic-paper` → Label EN: `Academic Paper` | Label ID: `Makalah Akademik`
- `technical-whitepaper` → Label EN: `Technical Whitepaper` | Label ID: `Whitepaper Teknis`
- `preprint` → Label EN: `Preprint` | Label ID: `Pracetak (Preprint)`
- `engineering-benchmark` → Label EN: `Engineering Benchmark` | Label ID: `Benchmark Rekayasa`

---

## 4. Kontrak SEO Akademik, Bilingual UI + English Metadata, Google Scholar, & Analytics

### 4.1 Aturan Sinkronisasi Bilingual UI (`/id/` & `/en/`) + English SEO Metadata
Menggabungkan **Opsi C** (UI bilingual lengkap) dengan syarat **Metadata tetap Bahasa Inggris untuk SEO**:

1. **Tag `<html lang>` & UI Terlihat:**
   - Rute `/id/...` memakai `<html lang="id">` dengan seluruh navigasi, heading sistem, filter, label tombol, breadcrumbs, deskripsi katalog/about, dan status kosong dalam **Bahasa Indonesia profesional**.
   - Rute `/en/...` memakai `<html lang="en">` dengan seluruh UI dalam **Bahasa Inggris akademik**.
   - Tombol switcher **`ID | EN`** di header & mobile menu berpindah ke rute ekuivalen di bahasa lain tanpa kehilangan konteks halaman.
2. **Metadata `<head>` (English-Primary SEO di kedua bahasa):**
   - `<title>`: selalu **Bahasa Inggris**, **maksimal `60` karakter** (divalidasi otomatis oleh `scripts/audit-seo.php`).
   - `<meta name="description">`: selalu **Bahasa Inggris**, **`120–160` karakter**.
   - OpenGraph (`og:title`, `og:description`, `og:type`, `og:url`, `og:image`, `og:site_name`) & Twitter Card (`twitter:card=summary_large_image`): selalu **Bahasa Inggris** agar saat URL dibagikan ke LinkedIn, X, atau proposal B2B internasional tetap tampil berwibawa.
   - `<link rel="canonical">`: selalu **self-referencing absolut** (`https://teknotama.com/teknoresearch/id/...` pada rute `/id/`, dan `https://teknotama.com/teknoresearch/en/...` pada rute `/en/`).
   - **Pasangan `hreflang` Timbal Balik Wajib** pada seluruh halaman publik:
     ```html
     <link rel="alternate" hreflang="id" href="https://teknotama.com/teknoresearch/id/papers/{slug}/">
     <link rel="alternate" hreflang="en" href="https://teknotama.com/teknoresearch/en/papers/{slug}/">
     <link rel="alternate" hreflang="x-default" href="https://teknotama.com/teknoresearch/en/papers/{slug}/">
     ```
     *(Pemilihan `x-default` ke `/en/` mengikuti ADR `TeknoTools` agar pembaca & crawler riset global diarahkan ke edisi Inggris internasional, sementara trafik dari situs induk `/teknoresearch/` di-redirect 301 ke `/id/`).*

### 4.2 Google Scholar Meta Tags Wajib di Setiap Halaman Detail Paper (`/papers/{slug}/`)
Dihasilkan otomatis oleh `src/SeoBuilder.php` dari `meta.json`:
```html
<meta name="citation_title" content="Zero-Trust Segmentation Architecture for Multi-Site Enterprise Campus Networks">
<!-- Satu tag citation_author untuk setiap penulis -->
<meta name="citation_author" content="Teknotama Systems Engineering Group">
<meta name="citation_publication_date" content="2026/11/18">
<meta name="citation_online_date" content="2026/11/18">
<meta name="citation_pdf_url" content="https://teknotama.com/teknoresearch/papers/enterprise-zero-trust-campus-network-architecture/paper.pdf">
<meta name="citation_abstract_html_url" content="https://teknotama.com/teknoresearch/en/papers/enterprise-zero-trust-campus-network-architecture/">
<meta name="citation_publisher" content="PT Teknotama Prakarsa Mulia">
<meta name="citation_language" content="en">
<meta name="citation_keywords" content="zero-trust network architecture; enterprise campus segmentation; VLAN micro-segmentation">
<!-- Opsional bila terisi di meta.json -->
<meta name="citation_doi" content="10.xxxx/xxxxx">
<meta name="citation_technical_report_number" content="TR-WP-2026-001">
```
> **Perlindungan Konsolidasi Google Scholar:** `citation_abstract_html_url` pada rute `/id/` maupun `/en/` keduanya menunjuk secara konsisten ke URL kanonik Inggris `https://teknotama.com/teknoresearch/en/papers/{slug}/` dan `citation_pdf_url` menunjuk ke `https://teknotama.com/teknoresearch/papers/{slug}/paper.pdf`, sehingga Google Scholar tidak memecah rekam sitasi satu paper menjadi dua entri terpisah.

### 4.3 Structured Data (`@graph` JSON-LD — English Metadata)
Terhubung ke entitas organisasi induk `https://teknotama.com/#organization` (selaras dengan Company Profile & TeknoTools):
- **Beranda (`/id/`, `/en/`):** `WebSite` + `CollectionPage` + `Organization` (`PT Teknotama Prakarsa Mulia`) + `BreadcrumbList`.
- **Katalog (`/papers/`):** `CollectionPage` + `ItemList` (daftar paper terpublikasi) + `BreadcrumbList`.
- **Detail Paper (`/papers/{slug}/`):** `ScholarlyArticle` (`headline`, `abstract`, `author[]` bertipe `Person`/`Organization`, `publisher`, `datePublished`, `dateModified`, `inLanguage`, `keywords`, `identifier`, `encoding` `MediaObject` PDF, `isAccessibleForFree: true`, `mainEntityOfPage`) + `BreadcrumbList`.
- **Entitas (`/entities/`, `/entities/{slug}/`):** `CollectionPage` / `Organization` (`parentOrganization` merujuk ke `https://teknotama.com/#organization` untuk anak perusahaan) + `BreadcrumbList`.
- **Peneliti (`/authors/{slug}/`):** `ProfilePage` + `Person` (`affiliation`, `sameAs[]` ORCID/Scholar/LinkedIn/GitHub) + `BreadcrumbList`.

### 4.4 Sitemap, Atom/RSS Feed, & Analytics (`GTM-K8MSKHH7`)
- **`/teknoresearch/sitemap.xml`:** Dinamis langsung dari `ContentRepository` (otomatis terbarukan begitu staf mempublikasikan paper/entitas baru lewat Research Studio — tanpa perlu menjalankan build CLI!). Mencakup seluruh URL publik `/id/` & `/en/` dengan namespace `xmlns:xhtml="http://www.w3.org/1999/xhtml"` dan **tidak pernah** mencantumkan `/admin/`, paper `draft`, atau `404`. **Tidak menyentuh `../sitemap.xml` B2B utama.**
- **`/teknoresearch/feed.xml`:** Atom 1.0 feed dinamis berisi maks 25 publikasi terbaru (judul EN, ringkasan abstrak, penulis, link `/en/papers/{slug}/`, dan link enclosure PDF).
- **Analytics (`GTM-K8MSKHH7`):** Hanya dimuat di halaman publik (`templates/layout.php`), **dilarang** memakai `GTM-NK99NBN3` milik `/marketing/`, dan **tidak dimuat** di `/admin/`. Event `dataLayer` terstruktur:
  - `research_paper_view` (`slug`, `type`, `entity_id`, `lang`)
  - `research_pdf_download` (`slug`, `entity_id`, `lang`)
  - `research_pdf_preview_open` (`slug`, `lang`)
  - `research_citation_copy` (`slug`, `format`: `apa|ieee|bibtex`)
  - `research_bibtex_download` (`slug`)
  - `research_catalog_filter` (`entity`, `topic`, `year`, `type`, `has_query`)

---

## 5. Arsitektur Keamanan & Research Publishing Studio (`/teknoresearch/admin/`)

Bagian ini menjawab Keputusan Diskusi #4 (*tempat upload paper, anak perusahaan, dan peneliti langsung di UI/UX*) dengan menerapkan standar keamanan teruji dari `Tekno AI Marketing` yang telah disesuaikan ke **PHP 8.3-strict** dan **Zero Blast Radius**.

### 5.1 Autentikasi, Sesi 8 Jam, & Safe First-Run Setup
1. **Isolated 8-Hour Sliding Session (`src/AdminAuth.php`):**
   - Nama cookie: `TKT_RES_SESS`, path: `/teknoresearch/`, `HttpOnly`, `SameSite=Strict`, `Secure` (saat HTTPS).
   - Direktori sesi terisolasi: `teknoresearch/data/sessions/` (`chmod 0700` + auto-generate `.htaccess` `Require all denied`), masa hidup sliding **8 jam (`28800` detik)** sehingga kebal terhadap cron `/tmp` 24 menit cPanel.
2. **Safe First-Run Admin Setup (Nol Default Password di Git & Zero Blast Radius):**
   - Tidak ada kredensial `admin/admin123` di kode sumber, dan **tidak membaca `../teknotama_secrets.php`** di root agar Zero Blast Radius terjaga 100%.
   - Status inisialisasi di `AdminAuth::setupStatus()`:
     - `ready`: `data/users.json` sudah memiliki minimal 1 akun aktif → tampilkan form Login normal.
     - `needs_setup_with_key` (Produksi): `config/admin_secrets.php` (dibuat dari `config/admin_secrets.example.php`, berisi `setup_secret_key` 32+ karakter acak) tersedia di server → tampilkan form aktivasi Admin Pertama yang memvalidasi `setup_secret_key` via `hash_equals()`.
     - `needs_setup_local` (Dev Lokal `localhost`/`127.0.0.1`): izinkan aktivasi Admin Pertama langsung tanpa file secret untuk kemudahan pengujian lokal.
     - `blocked_missing_secret` (Produksi tanpa `admin_secrets.php`): blokir registrasi dengan instruksi jelas bagi Admin IT untuk menaruh `config/admin_secrets.php` di server, sehingga pengunjung publik tidak pernah bisa membajak akun admin pertama.
3. **Proteksi Brute-Force & CSRF:**
   - Login rate-limiter berbasis IP-hash di `data/ratelimit/` (maks **8 percobaan gagal / 10 menit** → HTTP `429`).
   - Password hash `PASSWORD_BCRYPT` (`cost => 12`), rotasi `session_regenerate_id(true)` saat login, verifikasi **CSRF token** (`hash_equals`) + **Same-Origin** pada seluruh `POST` / mutasi Studio.
   - Header wajib seluruh rute `/admin/*`: `X-Robots-Tag: noindex, nofollow, noarchive`, `Cache-Control: no-store, private`, `<meta name="robots" content="noindex, nofollow, noarchive">`.

### 5.2 Matriks Hak Akses (2-Tier RBAC Ringkas — Anti-Overengineering)

| Fitur / Aksi di Research Studio (`/teknoresearch/admin/`) | Contributor / Editor (`editor`) | Managing Editor / Admin (`admin`) |
| :--- | :---: | :---: |
| Unggah Paper Baru (PDF + Metadata + Markdown) & Edit Paper | Ya | Ya |
| Ubah Status Paper (`Draft` ↔ `Published`) | Ya | Ya |
| Tambah / Edit **Anak Perusahaan / Unit Riset** (`entities`) | Ya | Ya |
| Tambah / Edit **Profil Peneliti** (`authors`) | Ya | Ya |
| Soft-Delete Paper / Entitas Anak / Penulis ke **Kotak Sampah** | Ya | Ya |
| Pulihkan Item dari **Kotak Sampah** (*Restore*) | Ya | Ya |
| Hapus Entitas Induk (`PT Teknotama Prakarsa Mulia`) | **Diblokir (`422`)** | **Diblokir (`422`)** |
| **Hapus Permanen** dari Kotak Sampah (*Purge* + Hapus File Fisik) | Tidak (`403`) | **Ya** |
| Manajemen Akun Tim (`Tambah / Nonaktifkan / Reset Password`) | Tidak (`403`) | **Ya** |
| Lihat Audit Log & Unduh Snapshot JSON Backup | Tidak (`403`) | **Ya** |
| Ganti Password Akun Sendiri | Ya | Ya |

### 5.3 Hardening Upload File & Integritas Referensi
- **Upload PDF Publikasi:**
  - Batas ukuran default **`25 MB`** (dibatasi juga oleh `min(25MB, upload_max_filesize, post_max_size)` dan ditampilkan transparan di UI).
  - Validasi berlapis: ekstensi `.pdf`, `finfo_file()` MIME === `application/pdf`, **dan** pemeriksaan 5 byte awal file wajib `%PDF-`.
  - Disimpan hanya di `data/store/papers/{sanitized-slug}/paper.pdf` (akses langsung HTTP `403`), disajikan ke publik lewat `MediaResponder.php` pada rute `/teknoresearch/papers/{slug}/paper.pdf` dengan dukungan `HTTP 206 Partial Content` (streaming/preview cepat) dan header `X-Content-Type-Options: nosniff`.
- **Upload Logo Entitas / Avatar Peneliti (Opsional):**
  - Maks **`2 MB`**, whitelist ketat: `image/webp`, `image/png`, `image/jpeg` (diverifikasi dengan `finfo_file()` + `getimagesize()`). **Dilarang keras menerima upload `.svg`** dari user untuk mencegah celah Stored XSS.
  - Disimpan di `data/store/media/{type}-{slug}-{hash}.{ext}` dan disajikan via `/teknoresearch/media/{filename}` dengan regex filename ketat (`/^[a-z0-9\-]+\.(webp|png|jpg|jpeg)$/`).
- **Integritas Referensi & Soft-Delete (`data/trash.json`):**
  - Entitas induk `teknotama` (`locked: true`) dapat diedit deskripsi/fokus risetnya tetapi **tidak pernah dapat dihapus**.
  - Anak perusahaan atau penulis yang masih direferensikan oleh paper aktif ditolak saat akan dihapus (HTTP `422` dengan daftar slug paper terkait) agar halaman publik tidak pernah menghasilkan link rusak (*broken reference*).
  - Penghapusan memindahkan objek ke `data/trash.json` tanpa menghapus file PDF/gambar; `unlink()` fisik hanya dieksekusi saat `admin` melakukan *Purge Permanen* setelah cek referensi silang.

### 5.4 Desain UX Research Studio (Ramah Staf Non-Teknis)
Mengadopsi hasil *dogfooding* `Tekno AI Marketing` (`ADR-10`):
- **Banner Alur Kerja Terpandu `1 → 2 → 3`:** `1. Pastikan Entitas & Penulis Siap` → `2. Unggah PDF & Isi Metadata Inggris` → `3. Cek Pratinjau Sitasi & Publikasikan`.
- **5 Tab Bersih & Responsif (`360x640` s.d. `1440x900`):**
  1. **Publikasi (*Papers*):** Tabel ringkas (Judul, Entitas, Tipe, Status `Published`/`Draft`, Tanggal, Ukuran PDF) + form unggah 3 bagian terstruktur dengan **Live SEO Character Counter** (`seo_title <= 60`, `seo_description <= 160`) dan **Live Citation Preview (APA / IEEE / BibTeX)** sebelum menekan simpan.
  2. **Entitas & Anak Perusahaan (*Entities*):** Kartu entitas induk **PT Teknotama Prakarsa Mulia** + tombol utama **`+ Tambah Anak Perusahaan / Unit Riset`** (Nama, Slug otomatis, Tipe `subsidiary|research_lab`, Website, Fokus Riset, Deskripsi ID/EN, Upload Logo).
  3. **Peneliti (*Authors*):** Daftar penulis & form tambah/edit afiliasi + tautan akademik (Google Scholar, ORCID, LinkedIn, GitHub).
  4. **Kotak Sampah & Audit (*Trash & Logs*):** Pemulihan 1 klik + hapus permanen khusus `admin` + log kronologis aksi.
  5. **Tim & Keamanan Akun (*Team & Security*):** Ganti password sendiri + kelola akun kontributor (`admin` only).

---

## 6. Architecture Decision Records (`ADR-01` s.d. `ADR-09`)

### ADR-01: Pure Modular PHP 8.3 (`strict_types=1`) + Pre-compiled Tailwind CSS + Zero Runtime Dependencies
- **Masalah:** Shared hosting cPanel (`baciro.idweb.host`) menjalankan PHP `8.3.37` tanpa Node/Python daemon, sementara CLI Windows lokal memakai PHP `8.5.5`. Framework berat (Laravel/WordPress) dan CDN Tailwind mengganggu TTFB, skor Lighthouse, serta keandalan handover jangka panjang.
- **Keputusan:** Memakai PHP 8.3 modular murni tanpa Composer `vendor/`, parser Markdown & generator sitasi/SEO native PHP 8.3, Tailwind CSS v3.4 dikompilasi lokal menjadi 1 file `assets/css/app.min.css`, ikon SVG inline (`tr_icon()`), dan Vanilla ES6 JS minimal.
- **Mitigasi:** Setiap commit wajib melewati `php -l` dan `scripts/check-php83-compat.php` (scanner `token_get_all()` dari `TeknoTools`) agar nol fitur PHP 8.4/8.5 lolos ke produksi.

### ADR-02: Hybrid Layered Storage (`content/` Git Seed + `data/store/` Live UI Overlay)
- **Masalah:** Master Prompt menghendaki flat-file/Git CMS tanpa MySQL, sedangkan kebutuhan bisnis (#4) memerlukan upload paper serta penambahan anak perusahaan langsung dari UI/UX — sementara `AGENTS.md` melarang penimpaan folder live saat deploy.
- **Keputusan:** Memisahkan **seed Git (`content/`)** dan **data runtime UI (`data/store/`)** yang digabungkan transparan oleh `ContentRepository` dengan penulisan JSON atomik (`flock` + `rename`) di `data/store/`.
- **Alasan:** Nol beban database MySQL, 100% bebas SQL Injection, mendukung kedua alur kerja (staf non-IT via Studio UI maupun developer via Git), serta **zero data loss** setiap kali Deployment Manifest diunggah Ops Agent karena `data/` selalu masuk `[EXCLUDED_FILES]`.

### ADR-03: Bilingual UI Subpath (`/id/` & `/en/`) dengan English-Primary SEO & Google Scholar Consolidation
- **Masalah:** Pengguna menginginkan pengalaman antarmuka bilingual lengkap Indonesia & Inggris (Opsi C), namun metadata SEO harus tetap berbahasa Inggris agar kuat di pencarian riset internasional & Google Scholar.
- **Keputusan:** Menerapkan rute `/id/...` dan `/en/...` dengan *unified English path segments* (`/papers/{slug}/`, `/entities/{slug}/`, `/authors/{slug}/`, `/about/`), redirect `301` `/teknoresearch/` → `/teknoresearch/id/` (preserving `?ref=`), `hreflang` timbal balik (`id`, `en`, `x-default` → `/en/`), metadata `<head>` & `@graph` JSON-LD berbahasa Inggris di kedua rute, dan `citation_abstract_html_url` selalu konsisten ke `/en/papers/{slug}/`.
- **Konsekuensi:** Pembaca Indonesia mendapatkan pengalaman membaca dan navigasi natural, sementara Google Scholar mengindeks satu rekam akademik bersih tanpa duplikasi sitasi.

### ADR-04: Safe First-Run Setup Mandiri (`config/admin_secrets.php`) untuk Menjaga Zero Blast Radius
- **Masalah:** Panel Studio membutuhkan autentikasi aman tanpa default password di Git. Di `marketing/`, setup memakai `../teknotama_secrets.php` di root, namun TeknoResearch terikat aturan ketat **Zero Blast Radius** (dilarang bergantung pada file di root `public_html`).
- **Keputusan:** Memakai file secret lokal terisolasi `teknoresearch/config/admin_secrets.php` (dibuat manual di server dari template `config/admin_secrets.example.php`, gitignored & HTTP `403`) untuk aktivasi Admin Pertama di produksi, sementara dev lokal `localhost` diizinkan setup langsung.
- **Alasan:** Mengadopsi keamanan terbukti milik `Tekno AI Marketing` tanpa melanggar isolasi 100% folder `/teknoresearch/`.

### ADR-05: Isolated 8-Hour Sliding Sessions + 2-Tier RBAC + Soft-Delete Kotak Sampah
- **Masalah:** Default `/tmp` cPanel memutus sesi PHP setelah 24 menit (sangat mengganggu saat staf menyusun abstrak/Markdown paper), dan penghapusan permanen berisiko menghilangkan PDF riset penting.
- **Keputusan:** Memindahkan `session_save_path` ke `teknoresearch/data/sessions/` (`0700` + `.htaccess` `403`) dengan sliding lifetime 8 jam, menerapkan 2 peran ringkas (`admin` & `editor`), serta mengubah hapus menjadi soft-delete ke `data/trash.json` dengan cek integritas referensi dan proteksi permanen pada entitas induk `PT Teknotama Prakarsa Mulia`.

### ADR-06: Clean PDF Streaming (`HTTP 206`) + Lazy-Loaded Native PDF Viewer
- **Masalah:** File PDF yang diunggah via Studio tinggal di `data/store/papers/{slug}/paper.pdf` (yang diblokir HTTP `403`), sementara Google Scholar membutuhkan URL `.pdf` publik yang stabil dan halaman detail harus tetap mencetak Lighthouse Performance `> 95`.
- **Keputusan:** Menyajikan seluruh PDF (baik dari `content/` maupun `data/store/`) lewat endpoint kanonik tunggal `/teknoresearch/papers/{slug}/paper.pdf` (`MediaResponder.php` dengan dukungan `Range` / `HTTP 206`, ETag, dan validasi `%PDF-`). Pada halaman detail, viewer menggunakan `<iframe loading="lazy">` yang baru dimuat ketika pengguna menekan tombol *"Pratinjau PDF di Halaman"* (0 KB library `pdf.js`).

### ADR-07: Strict XSS-Safe Native Markdown Parser (Zero External Dependencies)
- **Masalah:** Konten `body.md` dapat ditulis melalui Studio UI oleh editor, sehingga tidak boleh merender HTML mentah yang rawan XSS atau tautan `javascript:`.
- **Keputusan:** Membangun `src/MarkdownParser.php` pure PHP 8.3 yang melakukan `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` terlebih dahulu pada seluruh teks sumber sebelum memproses subset Markdown terkurasi (`h2`–`h4`, paragraf, `strong`/`em`/`code`, blockquote, daftar `ul`/`ol`, tabel GFM, fenced code block, dan tautan `http://`/`https://` tervalidasi dengan `rel="noopener noreferrer"`).

### ADR-08: Dynamic Sitemap & Atom Feed Tanpa Step Build Tambahan
- **Masalah:** Jika `sitemap.xml` bersifat file statis hasil CLI seperti di `TeknoTools`, maka ketika staf non-teknis mengunggah paper baru melalui Research Studio UI di server live, `sitemap.xml` akan tertinggal (*stale*).
- **Keputusan:** Melayani `/teknoresearch/sitemap.xml` dan `/teknoresearch/feed.xml` secara dinamis lewat `FeedGenerator.php` langsung dari `ContentRepository` (memanfaatkan `ExpiresByType application/xml "access plus 0 seconds"` dari `.htaccess` root), sambil menambahkan pengujian integrasi otomatis di `scripts/audit-seo.php`.

### ADR-09: Isolasi Deployment Manifest Ops Agent + Template GitHub Actions di `docs/`
- **Masalah:** Master Prompt meminta workflow GitHub Actions FTP (`.github/workflows/deploy-ftp.yml`), sementara `AGENTS.md` melarang auto-deploy dari `git push main` dan melarang modifikasi file di luar `/teknoresearch/`.
- **Keputusan:** Menyerahkan **Deployment Manifest** resmi kepada Ops Agent untuk rilis produksi, dan menyimpan template workflow FTP (`SamKirkland/FTP-Deploy-Action`, `workflow_dispatch` manual, build CSS lokal sebelum upload, mengecualikan `data/` & berkas dev) di `teknoresearch/docs/deploy-ftp.yml.example` (diblokir `403` dan dikecualikan dari upload produksi).

---

## 7. Rencana Eksekusi Bertahap, Gate Kualitas, & Handoff Produksi

Coding baru dimulai setelah blueprint ini disetujui, dieksekusi berurutan dalam **4 Fase**:

### Fase 1 — Fondasi PHP 8.3, Keamanan `.htaccess`, Layered Storage, & Seed Data
- **Deliverables:**
  - Perbarui `teknoresearch/.htaccess` (`ea-php83`, blokir `403` internal/JSON/MD/data, front-controller `RewriteBase /teknoresearch/`).
  - Buat `index.php`, `config/site.php`, `config/i18n.php`, `config/admin_secrets.example.php`.
  - Bangun `src/App.php`, `src/Helpers.php`, `src/Router.php`, `src/AtomicStore.php`, `src/SchemaValidator.php`, `src/ContentRepository.php`, `src/MarkdownParser.php`, `src/CitationBuilder.php`, `src/MediaResponder.php`.
  - Buat seed `content/entities.json` (hanya `PT Teknotama Prakarsa Mulia`), `content/authors.json`, dan 3 *dummy paper* realistis PT Teknotama lengkap dengan `meta.json`, `body.md`, `body_id.md`, dan file `paper.pdf` valid.
- **Gate Fase 1:** `php -l` 100% lulus, `scripts/check-php83-compat.php` 0 pelanggaran, `scripts/validate-content.php` 100% PASS.

### Fase 2 — Sistem Desain Editorial, Halaman Publik Bilingual, & Research Publishing Studio UI
- **Deliverables:**
  - Setup `package.json`, `tailwind.config.js`, `src-css/input.css` → build lokal `assets/css/app.min.css`.
  - Bangun `templates/layout.php`, `templates/partials/*`, serta seluruh halaman publik SSR (`home`, `papers`, `paper-detail` dengan Citation Generator APA/IEEE/BibTeX + Lazy PDF Viewer + Related Papers, `entities`, `entity-detail`, `author-detail`, `about`, `404`).
  - Bangun `src/AdminAuth.php`, `src/AdminController.php`, `templates/admin-layout.php`, `templates/pages/admin-login.php`, `templates/pages/admin-studio.php`, `assets/js/app.js`, dan `assets/js/admin.js` (upload paper PDF, tambah/edit anak perusahaan & logo, tambah/edit peneliti, Kotak Sampah, Audit Log, manajemen akun).
  - Buat aset visual ringan `assets/img/brand-mark.svg` & `assets/img/og-teknoresearch.png`.
- **Gate Fase 2:** Seluruh halaman publik `/id/` & `/en/` serta alur lengkap Research Studio (First-Run Setup → Login → Tambah Anak Perusahaan → Upload Paper PDF → Muncul di Katalog/Detail/Sitemap → Soft-Delete → Restore) berjalan mulus di PHP server lokal.

### Fase 3 — SEO Akademik, Google Scholar Tags, JSON-LD, Dynamic Sitemap & Atom Feed
- **Deliverables:**
  - Implementasi penuh `src/SeoBuilder.php` (English SEO metadata, canonical, reciprocal `hreflang`, seluruh tag `citation_*` Google Scholar, `@graph` JSON-LD `ScholarlyArticle`/`CollectionPage`/`BreadcrumbList`/`Organization`/`Person`) dan `src/FeedGenerator.php` (`/sitemap.xml` & `/feed.xml`).
  - Integrasi `GTM-K8MSKHH7` + event `dataLayer` khusus halaman publik (`0` GTM di `/admin/`).
  - Pembuatan `scripts/audit-seo.php` untuk memvalidasi otomatis setiap URL publik (`title <= 60`, `description 120–160`, tepat 1 `<h1>`, nol *double-escape*, validasi JSON-LD, validasi tag `citation_*`, dan konsistensi `sitemap.xml`).
- **Gate Fase 3:** `php scripts/audit-seo.php` **100% PASS** pada seluruh rute `/id/`, `/en/`, `/sitemap.xml`, `/feed.xml`, `/404`, & `/admin/` (`noindex`).

### Fase 4 — Automated QA, Dokumentasi Serah Terima Final, & Deployment Manifest
- **Deliverables:**
  - Bangun & jalankan `tests/run_tests.php` (unit & integration test: routing, 301 `?ref=`, XSS Markdown, sitasi APA/IEEE/BibTeX, upload PDF & tolak file non-PDF, RBAC `editor` vs `admin`, proteksi hapus induk, Soft-Delete & Restore, brute-force rate limit, `403` akses JSON/MD/data).
  - Bangun & jalankan `tests/e2e_responsive.mjs` (Chrome Headless CDP di **`360x640`**, **`768x1024`**, dan **`1440x900`**: `0` horizontal overflow, `0` console error, `0` broken local HTTP `>= 400`, paritas 1:1 menu desktop & mobile, uji interaktif filter/sitasi/lazy PDF & admin Studio).
  - Jalankan `node --check assets/js/app.js` & `assets/js/admin.js`, `php -l` seluruh file PHP, `php scripts/check-php83-compat.php`, dan rebuild final `npm run build:css`.
  - Buat `docs/deploy-ftp.yml.example`, lengkapi hasil QA terukur di `LOGS.md`, finalisasi `README.md` & `PUBLISHING_GUIDE.md`, dan susun **Deployment Manifest** resmi siap serah ke Ops Agent.

### Format Standar Deployment Manifest (Untuk Ops Agent Saat Siap Rilis `v1.0.0`)
- **`[TARGET_DIR]`:** `/public_html/teknoresearch/`
- **`[UPLOAD_FILES]`:** Daftar eksak seluruh file `[PROD]` (`.htaccess`, `index.php`, `config/site.php`, `config/i18n.php`, `config/admin_secrets.example.php`, `content/**`, `src/**`, `templates/**`, `assets/**`) lengkap dengan ukuran byte terverifikasi.
- **`[EXCLUDED_FILES — DILARANG DIUPLOAD / DITIMPA]`:** `*.md`, `data/`, `config/*secrets*.php` *(kecuali `.example.php`)*, `docs/`, `src-css/`, `scripts/`, `tests/`, `node_modules/`, `package*.json`, `tailwind.config.js`, `.gitignore`.
- **`[POST_DEPLOY_SERVER_STEPS]`:**
  1. Salin `config/admin_secrets.example.php` → `config/admin_secrets.php` di server dan isi `setup_secret_key` acak minimal 32 karakter (hanya sekali saat rilis pertama).
  2. Verifikasi `https://teknotama.com/teknoresearch/` (301 → `/id/`), `HTTP 403` pada `/teknoresearch/config/site.php`, `/teknoresearch/content/entities.json`, dan `/teknoresearch/data/`, serta status `X-Robots-Tag: noindex, nofollow, noarchive` pada `/teknoresearch/admin/`.
  3. Buka `/teknoresearch/admin/` untuk aktivasi akun Managing Editor (`admin`) pertama.
  4. *(Terpisah atas persetujuan user saat v1.0.0 live)*: Daftarkan `Sitemap: https://teknotama.com/teknoresearch/sitemap.xml` di `robots.txt` root dan tambahkan cross-portal link (`rel="nofollow"`) di menu `Lainnya` Company Profile.

---

## 8. Roadmap Pasca-`v1.0.0` (Disiapkan Tanpa Overengineering)
1. **Integrasi DOI Minting / Crossref / Zenodo Metadata Sync:** Field `doi` dan `citation_doi` sudah tersedia di skema sejak `v1.0.0`.
2. **Dukungan Multi-Bahasa Penuh pada Abstrak & Body:** Skema `meta.json` sudah mendukung `title_id`, `abstract_id`, `takeaways_id`, dan `body_id.md` secara opsional sehingga penerjemahan naskah bisa dilakukan bertahap.
3. **Ekspor Backup ZIP Penuh dari Studio:** Tombol 1-klik mengunduh arsip `data/store/` bagi Admin IT sebelum migrasi server.
4. **Halaman Statistik Unduhan Anonim (Privacy-Safe):** Pelacakan jumlah unduhan PDF tanpa PII dengan counter ringan di `data/` atau laporan teragregasi via `GTM-K8MSKHH7` / GA4.

---

## 9. Backlog Remediasi Audit IEEE 1028 (`IEEE-1028-SAR-TKT-2026-001` — Zona D `/teknoresearch/`)

> **Diverifikasi terhadap `HEAD @ f251556` (2 Januari 2027):** Bagian ini merupakan panduan kerja terisolasi untuk AI Agent spesialis `/teknoresearch/`. Kerjakan seluruh perbaikan kode hanya di dalam `teknoresearch/`; **dilarang** mengubah zona lain atau `/games/`.

### 9.1 Daftar Issue Audit Zona D & Spesifikasi Perbaikan

| ID & Level | Status di `f251556` | Lokasi Kode & Akar Masalah | Spesifikasi Perbaikan Teknis untuk AI Agent Zona D |
| :--- | :--- | :--- | :--- |
| **MAJ-03 [P0 Blocker]** | **BELUM TERFIX** *(Konfirmasi `CFM-04`)* | `teknoresearch/content/papers/{edge-ai-predictive-maintenance-telemetry-benchmark,enterprise-zero-trust-campus-network-architecture,hybrid-cloud-resilience-indonesian-enterprise-erp}/meta.json` & `paper.pdf` + `content/authors.json`: ketiga paper berstatus `"published"` dan mengklaim `page_count` 11, 14, dan 18 halaman dengan meta tag Google Scholar (`citation_pdf_url`, `ScholarlyArticle`), tetapi berkas fisik `paper.pdf` hanya PDF stub 1 halaman (`2.177–2.231 B`) dengan penulis contoh tanpa ORCID/LinkedIn valid. Berisiko memicu penalti/blokir domain di Google Scholar. | 1) **Tindakan Pengamanan Segera (Default Aman):** Turunkan field `"status"` ketiga `meta.json` seed tersebut dari `"published"` menjadi `"draft"` sampai tim menyerahkan naskah whitepaper PDF lengkap multi-halaman & data penulis asli di `content/authors.json` (`CFM-04`). Pastikan halaman katalog publik menampilkan *empty-state* profesional (*"Publikasi Riset Sedang Dalam Proses Kurasi Editorial"*) tanpa error ketika terdapat `0` paper `published`, serta pastikan `/sitemap.xml` dan `/feed.xml` tidak memuat paper `draft`.<br>2) **Guardrail Teknis Permanen di `SeoBuilder` & `validate-content.php`:** Tambahkan validasi otomatis agar meta tag `citation_pdf_url` **tidak dipancarkan** (dan `scripts/validate-content.php` memberi peringatan/gagal) apabila sebuah paper berstatus `"published"` memiliki ukuran `paper.pdf` `< 15360` byte (`15 KB`) atau jumlah halaman PDF fisik tidak selaras. |
| **MIN-09 [P2 Minor — Sisi Zona D]** | **BELUM TERFIX** | (1) `teknoresearch/src/AdminAuth.php` baris `201–204` (`attemptLogin()`): langsung `return` dengan HTTP `401` saat `$matchedIdx === null` tanpa mengeksekusi `password_verify()` terhadap hash BCRYPT dummy (*timing side-channel* enumerasi username admin);<br>(2) `teknoresearch/src/AdminController.php` baris `156`: memanggil `file_get_contents('php://input')` tanpa batas parameter `length`. | 1) Tambahkan konstanta `private const DUMMY_BCRYPT_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';` (atau hash BCRYPT valid setara cost `loadUsers`) di `src/AdminAuth.php`, lalu panggil `password_verify($password, self::DUMMY_BCRYPT_HASH);` tepat sebelum `self::logAudit(...)` pada cabang `$matchedIdx === null`.<br>2) Di `src/AdminController.php` baris `156`, ubah pembacaan JSON body menjadi `file_get_contents('php://input', false, null, 0, $maxJsonBytes + 1)` (misal `$maxJsonBytes = 262144` / `256 KB` untuk metadata & Markdown body, karena upload PDF menggunakan `multipart/form-data` `$_FILES`) dan tolak dengan HTTP `413` jika `strlen($raw) > $maxJsonBytes`. |
| **MIN-05 [P2 Minor — Gate Go-Live]** | **DITAHAN SENGAJA** | Pendaftaran `Sitemap: https://teknotama.com/teknoresearch/sitemap.xml` di `../robots.txt` dan link `rel="nofollow"` di menu `Lainnya` 10 halaman utama Company Profile. | **DILARANG** dieksekusi sebelum `MAJ-03 [P0]` ditutup dan minimal 1 publikasi whitepaper asli berstatus `"published"` telah diverifikasi oleh user/mentor. Setelah disetujui go-live, koordinasikan pendaftaran lintas-portal dengan AI Agent Zona A (`/`). |

### 9.2 Gate Verifikasi Wajib Setelah Remediasi Zona D
1. Jalankan `php scripts/check-php83-compat.php` (100% lulus `php -l` & bebas sintaks PHP `8.4`/`8.5`), `php scripts/validate-content.php`, dan `php scripts/audit-seo.php`.
2. Jalankan `php tests/run_tests.php` (tambahkan unit test untuk penolakan HTTP `413` payload JSON berlebih, eksekusi dummy BCRYPT saat username salah, dan guard anti-stub PDF di `SeoBuilder`) serta `node tests/e2e_responsive.mjs`.
3. Pastikan `teknoresearch/data/` bersih dari artefak pengujian sebelum commit, dan catat hasil verifikasi di `teknoresearch/LOGS.md`.
