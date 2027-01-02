# Rencana Pengembangan & Arsitektur Sistem — TeknoTools (`IMPLEMENTATION_PLAN.md`)

**Proyek:** TeknoTools (`https://teknotama.com/teknotools/`)  
**Perusahaan:** PT Teknotama Prakarsa Mulia  
**Direktori Lokal / Server:** `teknotools/` → `/public_html/teknotools/`  
**Repository:** `Magang-Teknotama` (branch `main`, baseline commit `bfd23ed`)  
**Status Dokumen:** Implementasi `v1.0.0` Selesai (Minggu 1 & Minggu 2 — Siap Upload via Deployment Manifest)  
**Target Timeline:** Sprint 2 Minggu (Hari 1–14)  
**Dokumen Terkait:** [README.md](./README.md) &bull; [MONETIZATION_PLAN.md](./MONETIZATION_PLAN.md) &bull; [AI_SHIELD_PLAN.md](./AI_SHIELD_PLAN.md) &bull; [AGENTS.md](./AGENTS.md) &bull; [LOGS.md](./LOGS.md) &bull; [../AGENTS.md](../AGENTS.md)

> Dokumen ini adalah **satu sumber kebenaran (*single source of truth*)** bagi seluruh tim developer, QA, SEO, dan AI Coding Assistant dalam membangun TeknoTools. Seluruh keputusan arsitektur, kontrak SEO bilingual, keamanan endpoint PHP 8.3, standar penulisan tool, hingga pembagian kerja paralel Sprint 2 Minggu dikunci di sini.

---

## 1. Ringkasan Visi Produk & Batasan Utama

| Dimensi | Keputusan Final |
| :--- | :--- |
| **Sifat Akses & SEO** | **100% Publik & Terindeks Google** (`index, follow`). `X-Robots-Tag: noindex` **nonaktif** pada halaman publik; aktif khusus pada `404.php`, `/api/*.php`, dan fallback kategori kosong. |
| **Bahasa & Struktur URL** | **Bilingual sejak Hari 1** — Indonesia (`/teknotools/id/...`) & Inggris (`/teknotools/en/...`) dengan *localized slugs*, canonical *self-referencing*, dan `hreflang` timbal balik (`id`, `en`, `x-default`). |
| **Positioning & Diferensiasi Utama** | **Hybrid Terkurasi — *"100% Tanpa Upload Server & Tanpa Batas Harian (Zero-Limit Privacy-First)"*:** 6 utilitas harian/developer berjalan 100% lokal di browser tanpa kuota harian (pembeda langsung melawan iLovePDF/Smallpdf/Convertio yang mengunggah file ke server & membatasi kuota gratis) + 1 utilitas IT/Network (*DNS & SSL Checker* berbadge jujur *"Live Server Lookup — Tanpa Menyimpan Data"*) yang bersinergi halus dengan bisnis PT Teknotama. **Dilarang kanibalisasi keyword** dengan `kalkulator-boq-it.html`. |
| **Stack Produksi** | **PHP 8.3 Modular Registry + Pre-compiled Tailwind CSS (build lokal Node/npm) + Vanilla ES6 JS Client-Side**. Wajib disiplin **PHP 8.3-strict** (server live `ea-php83` `8.3.37`, lokal `8.5.5`). |
| **Penyimpanan Data (Fase 1)** | **SQLite3 (`PDO_SQLITE`)** di `teknotools/data/teknotools.sqlite3` (HTTP `403`, diabaikan Git) di balik *Repository Abstraction Layer* agar siap dimigrasi ke database eksternal (mis. Supabase) pada Fase 2 (akun/Pro/poin). |
| **Monetisasi (AdSense-Ready)** | Komponen `AdSlot` terpusat dikendalikan flag global `ADS_ENABLED = false`. Saat `false` tidak merender kotak kosong; saat `true` sudah memiliki anti-CLS (`min-height`) & jarak aman tombol aksi. Dilengkapi **4 Trust Pages bilingual** (`about`, `privacy-policy`, `terms`, `contact`). `ads.txt` **hanya di root domain** (dilarang membuat `ads.txt` di `/teknotools/`). |
| **Analytics & Tracking** | Memakai GTM publik perusahaan **`GTM-K8MSKHH7`** dengan *custom events* `dataLayer` (`tool_open`, `tool_calculate`, `tool_export`, `cta_click`, `workflow_chain_click`, `tool_favorite_toggle`). **Dilarang** memakai `GTM-NK99NBN3` milik `/marketing/`. |
| **Identitas Visual** | Konsisten dengan brand Teknotama: font `Plus Jakarta Sans`, aksen merah brand (`#dc2626` / `#b91c1c`), palet *dark tech* (`#090d16` / `#131b2e`) + permukaan baca berkontras tinggi (WCAG AA `>= 4.5:1`), ikon SVG Lucide ter-inline, responsif bersih di `360x640`, `768x1024`, dan `1440x900`. |

---

## 2. Arsitektur Sistem, Struktur Folder, Build Lokal, & Routing `.htaccess`

### 2.1 Diagram Arsitektur Sistem

```mermaid
flowchart LR
    subgraph Dev["Lingkungan Build Lokal (Tidak Diupload ke Server)"]
        TW["src/css/input.css\nTailwind CLI v3 (Node 24)"] -->|"npm run build:css"| CSS["assets/css/app.min.css"]
        SMGEN["scripts/build-sitemap.php\n+ scripts/audit-seo.php"] -->|"CLI Generate & QA"| SXML["sitemap.xml"]
    end

    subgraph Edge["cPanel / LiteSpeed HTTP/3 — /public_html/teknotools/"]
        HTA[".htaccess\nea-php83 + Clean Bilingual Routes\n+ Block 403 Internal Dirs"]
        ROUTER["router.php\nResolusi /id/* & /en/*\nCanonical + Hreflang + JSON-LD"]
        REG["config/tools.php\nconfig/categories.php\nconfig/content/<id>.php"]
        VIEWS["views/\nhub, tool, category, request, trust, 404"]
        API_DNS["api/dns-ssl.php\nAnti-SSRF + Pinned IP + Rate Limit"]
        API_REQ["api/requests.php\nRequest & Voting + HMAC + Honeypot"]
        DB[("data/teknotools.sqlite3\nHTTP 403 (.htaccess)\nRepository Abstraction")]
        ASSETS["assets/\ncss/app.min.css + js/core.js\njs/tools/<id>.js + vendor/*.min.js"]
    end

    subgraph Client["Browser Desktop & Mobile (Zero Server Load untuk 6/7 Tool)"]
        UX["Global Search Ctrl+K\nPin/Favorit & Recent (localStorage)\n6 Tool 100% Client-Side"]
        GTM["GTM-K8MSKHH7\nCustom Events"]
    end

    HTA --> ROUTER
    HTA --> API_DNS
    HTA --> API_REQ
    ROUTER --> REG
    ROUTER --> VIEWS
    VIEWS --> ASSETS
    API_DNS <--> DB
    API_REQ <--> DB
    UX <-->|"HTML/CSS/JS Cached + ?v=hash"| Edge
    UX -.->|"Fetch JSON (Same-Origin)"| API_DNS
    UX -.->|"Fetch JSON (HMAC + Origin)"| API_REQ
    UX -.-> GTM
```

### 2.2 Struktur Folder Target (`teknotools/`)

Struktur dipisah tegas antara **kode produksi** (ringkas & ramah FTPS maks 8 koneksi) dan **perkakas pengembangan lokal** (dikecualikan di Deployment Manifest & diblokir HTTP `403` sebagai lapisan pertahanan kedua).

```text
teknotools/
├── .htaccess                        # [PROD] ea-php83, blokir 403, clean URL bilingual, ErrorDocument 404
├── .gitignore                       # [DEV]  Ignore data/, node_modules/, .env*, *.sqlite3, *.log
├── AGENTS.md                        # [DOC]  Kontrak server & SOP AI Agent (HTTP 403, tidak diupload)
├── README.md                        # [DOC]  Panduan singkat & indeks proyek (HTTP 403, tidak diupload)
├── IMPLEMENTATION_PLAN.md           # [DOC]  Dokumen ini (HTTP 403, tidak diupload)
├── LOGS.md                          # [DOC]  Log rilis SemVer, QA, & troubleshooting (HTTP 403, tidak diupload)
├── index.php                        # [PROD] Fallback entry point -> 301 redirect ke /teknotools/id/ (preserve query)
├── router.php                       # [PROD] Front controller bilingual (/id/* & /en/*)
├── 404.php                          # [PROD] Halaman 404 bilingual (HTTP 404 + X-Robots-Tag: noindex, nofollow)
├── sitemap.xml                      # [PROD] Sitemap mandiri bilingual + xhtml:link hreflang (hasil generate CLI)
│
├── config/                          # [PROD - HTTP 403 via .htaccess]
│   ├── site.php                     # Konstanta global (ADS_ENABLED, GTM_ID, base URL, versi aset)
│   ├── i18n.php                     # Kamus string UI umum (navbar, footer, search, badge, error) ID & EN
│   ├── categories.php               # Registry kategori bilingual + slug lokal + deskripsi editorial
│   ├── tools.php                    # Master Tool Registry ringan (metadata 7+ tool, slug, vendor, chaining)
│   └── content/                     # Konten editorial & FAQ per tool (1 file = 1 tool, bebas konflik Git!)
│       ├── image-compressor.php
│       ├── pdf-merge-split.php
│       ├── qr-whatsapp-generator.php
│       ├── json-formatter.php
│       ├── password-hash-generator.php
│       ├── dns-ssl-checker.php
│       └── simple-invoice-generator.php
│
├── includes/                        # [PROD - HTTP 403 via .htaccess]
│   ├── bootstrap.php                # Init konfigurasi, security headers, autoload ringan PHP 8.3-strict
│   ├── helpers.php                  # tkt_asset() cache-buster, tkt_e() XSS escape, tkt_url(), tkt_icon() SVG
│   ├── seo.php                      # Generator meta tags, canonical, hreflang, & @graph JSON-LD
│   ├── ad_slot.php                  # Komponen AdSlot terpusat (flag ADS_ENABLED + anti-CLS wrapper)
│   ├── storage.php                  # Koneksi SQLite3 PDO + migrasi skema otomatis + StorageInterface
│   ├── rate_limit.php               # Dual-window IP-hash rate limiter berbasis SQLite3
│   ├── csrf_token.php               # Stateless signed HMAC token (tanpa membuat session file di /tmp)
│   └── request_repository.php       # Abstraksi CRUD Request & Voting Tool (siap migrasi Supabase Fase 2)
│
├── views/                           # [PROD - HTTP 403 via .htaccess]
│   ├── layouts/
│   │   ├── header.php               # <head> SEO, GTM-K8MSKHH7, navbar bilingual, tombol Ctrl+K & lang switch
│   │   └── footer.php               # Footer konsisten, 4 link Trust Pages, atribusi PT Teknotama
│   ├── partials/
│   │   ├── search_modal.php         # Modal Global Quick Search (Ctrl+K)
│   │   ├── tool_card.php            # Kartu tool katalog (badge privasi, pin/favorit, kategori)
│   │   ├── workflow_chain.php       # Rekomendasi langkah lanjutan kontekstual di bawah hasil tool
│   │   ├── editorial_block.php      # Blok Cara Kerja, Privasi, Contoh Kasus, & FAQ (sinkron JSON-LD)
│   │   └── cta_teknotama.php        # CTA halus opsional khusus tool IT relevan (DNS & SSL Checker)
│   ├── pages/
│   │   ├── hub.php                  # Beranda katalog: Hero, Filter Kategori, Favorit/Recent, Grid Tool
│   │   ├── category.php             # Halaman kategori (otomatis noindex jika 0 tool aktif)
│   │   ├── tool_shell.php           # Shell standar halaman tool + memanggil partial tool spesifik
│   │   ├── request_board.php        # Papan Request & Voting Tool tanpa login
│   │   └── trust/
│   │       ├── about.php            # Tentang TeknoTools & PT Teknotama (ID/EN)
│   │       ├── privacy-policy.php   # Kebijakan Privasi, Local Processing & Cookie Iklan AdSense (ID/EN)
│   │       ├── terms.php            # Syarat & Ketentuan Layanan (ID/EN)
│   │       └── contact.php          # Kontak Redaksi, Laporan Bug & Masukan (ID/EN)
│   └── tools/                       # Markup UI interaktif khusus masing-masing tool (1 file = 1 tool)
│       ├── image-compressor.php
│       ├── pdf-merge-split.php
│       ├── qr-whatsapp-generator.php
│       ├── json-formatter.php
│       ├── password-hash-generator.php
│       ├── dns-ssl-checker.php
│       └── simple-invoice-generator.php
│
├── api/                             # [PROD] Micro-API PHP 8.3 (selalu JSON + noindex + rate-limited)
│   ├── dns-ssl.php                  # Endpoint DNS & SSL Checker (anti-SSRF + pinned IP)
│   └── requests.php                 # Endpoint GET/POST Request & Voting Tool
│
├── assets/                          # [PROD] Aset statis publik (di-cache 7–30 hari + ?v=content-hash)
│   ├── css/
│   │   └── app.min.css              # Output Tailwind CLI ter-purge & ter-minifikasi (~15–25 KB)
│   ├── img/
│   │   └── og-teknotools.webp       # Default OG image 1200x630px WebP (<= 100 KB)
│   ├── js/
│   │   ├── core.js                  # Ctrl+K Search, localStorage Favorit/Recent, GTM event helper, toast
│   │   ├── request-board.js         # Interaksi submit & upvote Papan Request Tool
│   │   └── tools/                   # 1 modul ES6 per tool (hanya dimuat di halaman tool tersebut!)
│   │       ├── image-compressor.js
│   │       ├── pdf-merge-split.js
│   │       ├── qr-whatsapp-generator.js
│   │       ├── json-formatter.js
│   │       ├── password-hash-generator.js
│   │       ├── dns-ssl-checker.js
│   │       └── simple-invoice-generator.js
│   └── vendor/                      # Library pihak ketiga self-hosted ter-minifikasi (lazy-loaded per tool)
│       ├── pdf-lib.min.js           # Hanya dimuat di pdf-merge-split
│       ├── qrcode.min.js            # Hanya dimuat di qr-whatsapp-generator
│       └── jspdf.umd.min.js         # Hanya dimuat di simple-invoice-generator
│
├── data/                            # [RUNTIME SERVER ONLY - HTTP 403, DIABAIKAN GIT & DEPLOY!]
│   ├── .htaccess                    # Pertahanan lapis kedua: Require all denied
│   ├── .app_key                     # Kunci HMAC 32-byte auto-generated 0600 (untuk token & IP hash)
│   └── teknotools.sqlite3           # Database SQLite3 (tool_requests, tool_votes, rate_limits, dns_cache)
│
├── src/                             # [DEV ONLY - TIDAK DIUPLOAD, HTTP 403]
│   └── css/
│       └── input.css                # Entry Tailwind (@tailwind base/components/utilities + custom theme)
├── scripts/                         # [DEV ONLY - TIDAK DIUPLOAD, HTTP 403]
│   ├── build-sitemap.php            # Generate sitemap.xml bilingual dari config/tools.php & categories.php
│   ├── audit-seo.php                # Validasi otomatis title<=60, desc<=158, hreflang, JSON-LD, PHP 8.3
│   └── check-php83-compat.php       # Deteksi dini sintaks/fungsi PHP 8.4/8.5 yang dilarang di ea-php83
├── tests/                           # [DEV ONLY - TIDAK DIUPLOAD, HTTP 403]
│   ├── unit/                        # Uji API anti-SSRF, rate limit, repository SQLite, & SEO helpers
│   └── e2e/                         # Uji Chrome headless 360x640, 768x1024, 1440x900 (0 overflow, 0 error)
├── package.json                     # [DEV ONLY] Script npm build:css, watch:css, check:js
└── tailwind.config.js               # [DEV ONLY] Token warna brand Teknotama & konten scan views/js
```

> **Efisiensi Upload FTPS (Maks 8 Koneksi Paralel):** Total berkas produksi Sprint 1 hanya **~45–55 file** berukuran kecil (tanpa `node_modules/`, tanpa ribuan chunk Next.js `_next/`), sehingga upload penuh via Ops Agent selesai dalam hitungan detik.

### 2.3 Mekanisme Build Lokal Tailwind CSS & Cache-Busting Otomatis

1. **Kompilasi Lokal Tailwind CSS (`v3.4` CLI via Node `v24.12.0`):**
   - `tailwind.config.js` mendefinisikan `content: ['./views/**/*.php', './assets/js/**/*.js', './404.php']` dan menyamakan token warna dari [../tailwind-config.js](../tailwind-config.js) (`fontFamily.sans = ['Plus Jakarta Sans', 'sans-serif']`, `brand.50–950`, `tech.dark: '#090d16'`, `tech.card: '#131b2e'`, `tech.border: '#2a151b'`).
   - Script `package.json`:
     - `npm run dev:css` → `tailwindcss -i ./src/css/input.css -o ./assets/css/app.min.css --watch`
     - `npm run build:css` → `tailwindcss -i ./src/css/input.css -o ./assets/css/app.min.css --minify`
   - Hanya file kompilasi `assets/css/app.min.css` yang di-commit ke Git dan masuk Deployment Manifest (folder `node_modules/`, `package*.json`, `tailwind.config.js`, `src/` tidak pernah diupload ke server).
2. **Cache-Busting Otomatis (`tkt_asset()`):**
   - Karena `.htaccess` root menetapkan cache `7 days` untuk `.css` dan `.js`, seluruh pemanggilan aset di template wajib melalui helper:
     ```php
     // includes/helpers.php — menghasilkan "/teknotools/assets/css/app.min.css?v=9f3a1c8e2b"
     function tkt_asset(string $relativePath): string
     ```
   - Helper menghitung 10 karakter awal `md5_file()` (di-cache dalam variabel `static` per request) sehingga setiap perubahan CSS/JS otomatis mengganti query string `?v=<hash>` di semua halaman tanpa risiko lupa mengubah tanggal manual.
3. **Zero-CDN Runtime untuk Ikon & Vendor:**
   - Ikon UI menggunakan helper `tkt_icon(string $name, string $class = 'w-5 h-5')` yang merender SVG inline Lucide (0 KB request JS, nol *layout shift*).
   - Library berat (`pdf-lib`, `qrcode`, `jsPDF`) disimpan ter-minifikasi di `assets/vendor/` dan hanya disisipkan `<script defer>` pada halaman tool yang mencantumkannya di `tools.php['vendor_scripts']`.

### 2.4 Peta Routing Bilingual & Aturan `teknotools/.htaccess`

#### Peta URL Kanonik Lengkap (Sprint 1–2)

| Rute / Halaman | URL Kanonik Indonesia (`/id/`) | URL Kanonik Inggris (`/en/`) | Indeksasi |
| :--- | :--- | :--- | :--- |
| Root Folder | `/teknotools/` → **301** ke `/teknotools/id/` *(pertahankan `?ref=...`)* | — | Redirect 301 |
| Hub Katalog | `/teknotools/id/` | `/teknotools/en/` | `index, follow` |
| Kategori | `/teknotools/id/kategori/<slug>/` | `/teknotools/en/category/<slug>/` | `index, follow` *(otomatis `noindex, follow` jika 0 tool)* |
| Tool #1: Image | `/teknotools/id/kompres-gambar/` | `/teknotools/en/compress-image/` | `index, follow` |
| Tool #2: PDF | `/teknotools/id/gabung-pisah-pdf/` | `/teknotools/en/merge-split-pdf/` | `index, follow` |
| Tool #3: QR & WA | `/teknotools/id/buat-qr-code-whatsapp/` | `/teknotools/en/whatsapp-qr-code-generator/` | `index, follow` |
| Tool #4: JSON | `/teknotools/id/json-formatter/` | `/teknotools/en/json-formatter/` | `index, follow` |
| Tool #5: Password | `/teknotools/id/generator-password/` | `/teknotools/en/password-generator/` | `index, follow` |
| Tool #6: DNS & SSL | `/teknotools/id/cek-dns-ssl/` | `/teknotools/en/dns-ssl-checker/` | `index, follow` |
| Tool #7: Invoice | `/teknotools/id/buat-invoice-online/` | `/teknotools/en/invoice-generator/` | `index, follow` |
| Papan Request Tool | `/teknotools/id/request-tool/` | `/teknotools/en/request-tool/` | `index, follow` |
| Trust: Tentang | `/teknotools/id/tentang/` | `/teknotools/en/about/` | `index, follow` |
| Trust: Privasi | `/teknotools/id/kebijakan-privasi/` | `/teknotools/en/privacy-policy/` | `index, follow` |
| Trust: Ketentuan | `/teknotools/id/syarat-ketentuan/` | `/teknotools/en/terms/` | `index, follow` |
| Trust: Kontak | `/teknotools/id/kontak/` | `/teknotools/en/contact/` | `index, follow` |
| Sitemap Mandiri | `/teknotools/sitemap.xml` | *(1 file mencakup semua `/id/` + `/en/` + `xhtml:link`)* | XML Sitemap |
| Micro-API | `/teknotools/api/dns-ssl.php`, `/teknotools/api/requests.php` | *(endpoint lintas-bahasa via param `lang`)* | `noindex, nofollow` |
| Custom 404 | `/teknotools/404.php` | *(bahasa mengikuti prefiks `/en/` vs `/id/`)* | `noindex, nofollow` |

#### Spesifikasi Aturan `teknotools/.htaccess` (Pembaruan Saat Implementasi Core Shell)

1. **Proteksi Dasar & Blokir Direktori Internal (`403`):**
   - `Options -Indexes`
   - Blokir HTTP `403` untuk: `^(config|data|includes|secrets|views|src|scripts|tests|node_modules)(/|$)`
   - Blokir `<FilesMatch>` untuk: `.htaccess`, `.gitignore`, `.env*`, `*config*.php`, `*secrets*.php`, `*.md`, `*.log`, `*.sqlite*` (diperluas menjadi `.*\.sqlite3?(?:-(?:wal|shm|journal))?` agar file pendamping SQLite ikut diblokir), `package*.json`, `tailwind.config.*`, `router.php`.
2. **Kanonikalisasi URL & Clean Routing Bilingual (`RewriteBase /teknotools/`):**
   - **Blokir duplikat `index.php` / `index.html`:** `THE_REQUEST` mengandung `/teknotools/index.(php|html)` → **301** ke `https://teknotama.com/teknotools/id/` (`[R=301,L,QSA]`).
   - **Root `/teknotools/`:** `^$` → **301** ke `https://teknotama.com/teknotools/id/` (`[R=301,L,QSA]`) agar parameter referral `?ref=teknotamacom` dari Company Profile tetap terbaca oleh GTM/GA4.
   - **Enforce Trailing Slash pada Rute Bilingual:** Jika path cocok `^(id|en)(/.*[^/])$` dan bukan file fisik (`!-f`) → **301** ke `https://teknotama.com/teknotools/$1$2/` (`[R=301,L,QSA]`).
   - **Dispatch ke `router.php`:** Jika path cocok `^(id|en)/(.*)$` dan bukan file/direktori fisik (`!-f`, `!-d`) → rewrite internal ke `router.php?lang=$1&route=$2` (`[L,QSA]`).
   - **Custom 404:** `ErrorDocument 404 /teknotools/404.php` (rute tidak dikenal di luar `assets/`, `api/`, `sitemap.xml` juga dikembalikan HTTP `404` oleh `router.php` yang me-render `404.php`).
3. **Header SEO & Handler PHP:**
   - **JANGAN aktifkan** `Header set X-Robots-Tag "noindex..."` secara global di `.htaccess`.
   - Pertahankan penguncian handler di bagian paling bawah:
     ```apache
     <IfModule mime_module>
       AddHandler application/x-httpd-ea-php83 .php .php7 .phtml
     </IfModule>
     ```

---

## 3. Skema Data Tool Registry (`config/tools.php`) & Kontrak Metadata SEO

### 3.1 Struktur Registry Terpisah (Anti Merge-Conflict untuk Kerja Paralel)

Agar seluruh tim bisa mengembangkan 7 tool secara paralel tanpa saling menimpa baris kode:
- **`config/categories.php`:** Daftar kategori resmi (`image-media`, `pdf-documents`, `developer-text`, `security-network`, `business-utilities`). Kategori baru yang belum punya tool aktif otomatis disembunyikan dari sitemap & diberi `noindex, follow`.
- **`config/tools.php`:** Indeks ringan seluruh tool (hanya metadata katalog, slug ID/EN, aset JS/vendor, relasi *workflow chaining*, & opsi CTA).
- **`config/content/<tool-id>.php`:** Konten SEO mendalam & FAQ unik (ID & EN) per tool, di-`require` **hanya saat halaman tool tersebut diakses**.

#### Contoh Kontrak Skema 1 Entri di `config/tools.php`

```php
<?php
// config/tools.php (PHP 8.3-strict)
return [
    'image-compressor' => [
        'id'             => 'image-compressor',
        'category'       => 'image-media',          // Referensi key di config/categories.php
        'status'         => 'active',               // 'active' | 'draft' (draft tidak tampil & tidak di sitemap)
        'featured'       => true,
        'icon'           => 'image',                // Key pada tkt_icon() inline SVG
        'execution_mode' => 'client',               // 'client' (100% browser) | 'hybrid_api' (PHP micro-API)
        'slugs'          => [
            'id' => 'kompres-gambar',
            'en' => 'compress-image',
        ],
        'schema_category' => 'MultimediaApplication', // Nilai Schema.org WebApplication.applicationCategory
        'js_module'       => 'assets/js/tools/image-compressor.js',
        'vendor_scripts'  => [],                     // Contoh di PDF: ['assets/vendor/pdf-lib.min.js']
        'view_partial'    => 'views/tools/image-compressor.php',
        'related_tools'   => ['pdf-merge-split', 'qr-whatsapp-generator', 'simple-invoice-generator'],
        'workflow_next'   => [                       // Muncul kontekstual di bawah hasil proses!
            [
                'tool_id' => 'pdf-merge-split',
                'label'   => [
                    'id' => 'Gabungkan dokumen lampiran ke PDF?',
                    'en' => 'Need to merge or split PDF documents next?',
                ],
            ],
            [
                'tool_id' => 'qr-whatsapp-generator',
                'label'   => [
                    'id' => 'Buat QR Code untuk membagikan aset ini',
                    'en' => 'Generate a QR Code to share your link',
                ],
            ],
        ],
        'cta_teknotama'   => null,                   // Diisi khusus tool IT relevan (mis. 'dns-ssl-checker')
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Kompres & Konversi Gambar',
                'tagline'  => 'Kecilkan ukuran JPG/PNG & ubah ke WebP instan langsung di browser.',
                'keywords' => ['kompres gambar', 'ubah ke webp', 'resize foto', 'jpg png converter'],
            ],
            'en' => [
                'name'     => 'Image Compressor & Converter',
                'tagline'  => 'Compress JPG/PNG and convert to WebP instantly in your browser.',
                'keywords' => ['image compressor', 'webp converter', 'reduce image size', 'jpg to webp'],
            ],
        ],
    ],
    // ... 6 tool lainnya mengikuti skema identik
];
```

#### Kontrak Skema Konten Editorial (`config/content/<tool-id>.php`)

```php
<?php
// config/content/image-compressor.php
return [
    'id' => [
        'seo_title'       => 'Kompres & Konversi Gambar ke WebP Gratis | TeknoTools', // WAJIB <= 60 char
        'seo_description' => 'Kompres ukuran JPG, PNG, dan konversi ke WebP secara instan tanpa upload ke server. 100% gratis, cepat, dan aman di browser.', // WAJIB 120–158 char
        'h1'              => 'Kompres & Konversi Gambar Online',
        'lead'            => 'Perkecil ukuran file foto hingga 80% dan konversi ke WebP, JPG, atau PNG sepenuhnya di perangkat Anda.',
        'how_it_works'    => [
            ['title' => 'Pilih atau Tarik Gambar', 'body' => '...'],
            ['title' => 'Atur Kualitas & Format Output', 'body' => '...'],
            ['title' => 'Unduh Instan Tanpa Watermark', 'body' => '...'],
        ],
        'privacy_note'    => 'Seluruh proses kompresi memakai HTML5 Canvas di memori browser Anda. Gambar tidak pernah diunggah ke server mana pun.',
        'use_cases'       => [
            ['title' => 'Optimasi Website & Core Web Vitals', 'body' => '...'],
            ['title' => 'Lampiran Dokumen & Portal Formulir', 'body' => '...'],
        ],
        'faqs'            => [ // WAJIB 3–5 item unik; sumber tunggal bagi HTML Accordion & JSON-LD FAQPage!
            ['q' => 'Apakah gambar saya disimpan di server TeknoTools?', 'a' => '...'],
            ['q' => 'Format apa saja yang didukung?', 'a' => '...'],
            ['q' => 'Berapa batas ukuran file yang bisa dikompres?', 'a' => '...'],
        ],
    ],
    'en' => [
        // Struktur identik dalam Bahasa Inggris natural (bukan terjemahan kaku)
    ],
];
```

#### Kontrak Konfigurasi Kategori Awal (`config/categories.php`)

| Key Kategori | Slug ID | Slug EN | Tool Gelombang 1 |
| :--- | :--- | :--- | :--- |
| `image-media` | `gambar-media` | `image-media` | Tool #1 (*Image Compressor & Converter*) |
| `pdf-documents` | `pdf-dokumen` | `pdf-documents` | Tool #2 (*PDF Merge & Split*) |
| `marketing-qr` | `qr-bisnis` | `business-qr` | Tool #3 (*QR & WhatsApp Link*), Tool #7 (*Simple Invoice Generator*) |
| `developer-text` | `developer-data` | `developer-data` | Tool #4 (*JSON Formatter & Validator*) |
| `security-network` | `keamanan-jaringan` | `security-network` | Tool #5 (*Password & Hash*), Tool #6 (*DNS & SSL Checker*) |

> **Aturan Anti-Kategori Kosong:** Semua 5 kategori di atas memiliki minimal 1 tool aktif sejak Minggu 1. Jika suatu kategori punya `0` tool `status === 'active'`, router wajib menyembunyikannya dari navbar/sitemap dan mengirim `<meta name="robots" content="noindex, follow">`.

### 3.2 Kontrak Metadata SEO, `hreflang`, & `@graph` JSON-LD

Helper `includes/seo.php` membangkitkan tag berikut secara seragam dan tervalidasi otomatis oleh `scripts/audit-seo.php`:

1. **Meta Wajib per Halaman Publik:**
   - `<html lang="id">` atau `<html lang="en">` sesuai rute aktif.
   - `<title>`: Maksimal **60 karakter**, unik, menempatkan kata kunci utama di depan.
   - `<meta name="description">`: **120–158 karakter**, unik per halaman & bahasa, mengandung proposisi nilai (*gratis, lokal di browser / cepat*).
   - `<link rel="canonical" href="https://teknotama.com/teknotools/<lang>/<slug>/">` (selalu non-`www`, HTTPS, *trailing slash*).
   - **Pasangan `hreflang` Timbal Balik Wajib:**
     ```html
     <link rel="alternate" hreflang="id" href="https://teknotama.com/teknotools/id/kompres-gambar/">
     <link rel="alternate" hreflang="en" href="https://teknotama.com/teknotools/en/compress-image/">
     <link rel="alternate" hreflang="x-default" href="https://teknotama.com/teknotools/en/compress-image/">
     ```
     *Alasan `x-default` mengarah ke `/en/`:* Pengguna global di luar Indonesia diarahkan ke versi Inggris internasional, sedangkan pengunjung Indonesia tetap masuk `/id/` (dan redirect `/teknotools/` → `/teknotools/id/` melayani trafik lokal dari `teknotama.com`).
   - **Open Graph & Twitter Card:** `og:locale` (`id_ID` / `en_US`), `og:locale:alternate`, `og:url`, `og:title`, `og:description`, `og:image` (`https://teknotama.com/teknotools/assets/img/og-teknotools.webp`, `1200x630`), `twitter:card=summary_large_image`.
2. **Struktur `@graph` JSON-LD pada Setiap Halaman Tool (Terhubung ke Entitas Induk Teknotama):**
   ```json
   {
     "@context": "https://schema.org",
     "@graph": [
       {
         "@type": "WebApplication",
         "@id": "https://teknotama.com/teknotools/id/kompres-gambar/#app",
         "name": "Kompres & Konversi Gambar Online — TeknoTools",
         "url": "https://teknotama.com/teknotools/id/kompres-gambar/",
         "inLanguage": "id-ID",
         "applicationCategory": "MultimediaApplication",
         "operatingSystem": "All",
         "browserRequirements": "Requires JavaScript & HTML5",
         "isAccessibleForFree": true,
         "description": "...",
         "offers": { "@type": "Offer", "price": "0", "priceCurrency": "IDR" },
         "provider": {
           "@id": "https://teknotama.com/#organization",
           "@type": "Organization",
           "name": "PT Teknotama Prakarsa Mulia",
           "url": "https://teknotama.com/"
         }
       },
       {
         "@type": "BreadcrumbList",
         "@id": "https://teknotama.com/teknotools/id/kompres-gambar/#breadcrumb",
         "itemListElement": [
           { "@type": "ListItem", "position": 1, "name": "Teknotama", "item": "https://teknotama.com/" },
           { "@type": "ListItem", "position": 2, "name": "TeknoTools", "item": "https://teknotama.com/teknotools/id/" },
           { "@type": "ListItem", "position": 3, "name": "Gambar & Media", "item": "https://teknotama.com/teknotools/id/kategori/gambar-media/" },
           { "@type": "ListItem", "position": 4, "name": "Kompres & Konversi Gambar", "item": "https://teknotama.com/teknotools/id/kompres-gambar/" }
         ]
       },
       {
         "@type": "FAQPage",
         "@id": "https://teknotama.com/teknotools/id/kompres-gambar/#faq",
         "mainEntity": [
           {
             "@type": "Question",
             "name": "Apakah gambar saya disimpan di server TeknoTools?",
             "acceptedAnswer": { "@type": "Answer", "text": "..." }
           }
         ]
       }
     ]
   }
   ```
   - **Halaman Hub (`/id/` & `/en/`):** Menggunakan `@graph` berisi `CollectionPage` + `ItemList` (daftar 7+ tool aktif dengan `position`, `name`, `url`) + `BreadcrumbList` terhubung ke `https://teknotama.com/#organization`.
   - **Halaman Kategori:** `CollectionPage` + `ItemList` + `BreadcrumbList`.
   - **Sitemap Mandiri (`teknotools/sitemap.xml`):** Dihasilkan via `php scripts/build-sitemap.php` memakai namespace `xmlns:xhtml="http://www.w3.org/1999/xhtml"` sehingga setiap `<url>` memuat tiga `<xhtml:link rel="alternate" hreflang="id|en|x-default" ... />`. **Tidak menyentuh 10 URL B2B di `../sitemap.xml`.**

---

## 4. Architecture Decision Records (`ADR-01` s.d. `ADR-06`)

### ADR-01: Stack PHP 8.3 Modular Registry + Pre-compiled Tailwind CSS + Vanilla ES6 JS
- **Masalah:** Kita membutuhkan portal utilitas multi-halaman bilingual yang sangat cepat di shared hosting cPanel/LiteSpeed (tanpa runtime Node/Python di server), ramah upload FTPS (batas 8 koneksi paralel), mudah dikerjakan paralel oleh tim dalam 2 minggu, serta langsung mampu menjalankan micro-API server-side (*DNS & SSL Checker* dan *Request/Voting*).
- **Opsi Dipertimbangkan:**
  - *(A)* Pure Static HTML + Tailwind CDN — mudah di awal, tapi duplikasi layout parah saat bilingual + 7–30 tool, dan Tailwind CDN membebani Core Web Vitals.
  - *(B)* Static Export Next.js/Astro + `api.php` terpisah — DX modern, tetapi Next.js export menghasilkan ratusan/ribuan berkas chunk kecil yang memperlambat upload FTPS, serta memisahkan alur build frontend & backend.
  - *(C)* **PHP 8.3 Modular Registry + Pre-compiled Tailwind CLI + Vanilla ES6 JS** — 1 template terpusat, jumlah file kecil, CSS hasil build lokal (~20 KB), dan micro-API menyatu rapi.
- **Keputusan:** Memilih **Opsi C**.
- **Konsekuensi & Mitigasi:** Karena mesin lokal menjalankan **PHP `8.5.5`** sementara server produksi memakai **PHP `8.3.37` (`ea-php83`)**, seluruh kode PHP wajib mematuhi standar **PHP 8.3-strict** (dilarang memakai *property hooks*, *asymmetric visibility*, `array_find()`, `array_any()`, `array_all()`, atau operator pipe `|>`). Script `scripts/check-php83-compat.php` akan memindai otomatis sebelum commit.

### ADR-02: Arsitektur Bilingual Berbasis Subpath (`/id/` & `/en/`) dengan Search-Intent Localized Slugs
- **Masalah:** TeknoTools menargetkan pencarian organik Indonesia dan global sejak Hari 1. Terjemahan sisi-klien murni (`i18n.js`) membuat Googlebot gagal mengindeks dua versi bahasa secara terpisah dengan keyword SERP optimal.
- **Opsi Dipertimbangkan:** *(A)* Client-side JS switcher di 1 URL; *(B)* Unified English slugs (`/id/compress-image/`); *(C)* **Subpath URL terpisah `/teknotools/id/<slug-id>/` dan `/teknotools/en/<slug-en>/`** dengan *search-intent localized slugs* dan `hreflang` timbal balik.
- **Keputusan:** Memilih **Opsi C** (sejalan dengan pola pemain profitabel teratas seperti Smallpdf `/id/gabung-pdf`, iLoveIMG `/id/kompres-gambar`, iLovePDF, PDF24, dan Canva), dengan catatan tidak menerjemahkan secara kaku istilah teknis yang memang dicari dalam bahasa Inggris oleh pengguna Indonesia (seperti `json-formatter`). `/teknotools/` me-redirect deterministik HTTP `301` → `/teknotools/id/` (mempertahankan `?ref=...`) dan `hreflang="x-default"` mengarah ke `/teknotools/en/`.
- **Alasan & Mitigasi:** Menghindari *cloaking* berbasis `Accept-Language`, meningkatkan CTR SERP lokal & global, dan memisahkan konten ke `config/content/<tool-id>.php` agar tim tidak mengalami konflik Git saat menulis konten secara paralel.

### ADR-03: Eksekusi Privacy-First 100% Client-Side, Zero-Limit Positioning, & Self-Hosted Lazy-Loaded Vendors
- **Masalah:** Shared hosting memiliki batas CPU/memori LVE, sementara kompetitor besar umumnya mengunggah file pengguna ke server mereka dan membatasi jumlah pemakaian gratis harian.
- **Keputusan:** 6 dari 7 tool perdana (Image, PDF, QR/WA, JSON, Password/Hash, Simple Invoice) berjalan **100% lokal di browser** (Canvas API, `pdf-lib`, Web Crypto API, `jsPDF`, `qrcode`) dengan proposisi nilai utama **"100% Tanpa Upload Server & Tanpa Batas Harian (*Zero-Limit Privacy-First*)"**. Khusus Tool #6 (*DNS & SSL Checker*), tampilkan badge jujur *"Live Server Lookup — Tanpa Menyimpan Data"*. Library vendor di-host mandiri di `assets/vendor/*.min.js` dan di-*lazy-load* hanya pada halaman tool yang membutuhkannya; ikon UI memakai SVG inline PHP (`tkt_icon()`).
- **Alasan & Konsekuensi:** Beban CPU server 0% saat pemrosesan file, diferensiasi produk yang kuat dan terverifikasi nyata di tab Network browser (0 upload file!), bebas ketergantungan CDN pihak ketiga, dan LCP/INP optimal. Tetap sediakan peringatan ramah batas ukuran file yang disarankan (mis. PDF > 50 MB / gambar > 25 MB) agar RAM browser HP kelas bawah tidak kehabisan memori.

### ADR-04: Penyimpanan Zero-Config SQLite3 CloudLinux-Safe (`data/` HTTP 403) + Repository Abstraction Layer
- **Masalah:** Papan Request/Voting Tool, rate limiter API, dan cache singkat DNS membutuhkan penyimpanan persisten di Sprint 2 Minggu tanpa setup database MySQL manual di cPanel, namun harus 100% stabil di lingkungan **CloudLinux CageFS + LiteSpeed (`lsphp`)** serta siap dimigrasi ke database eksternal (mis. Supabase) pada Fase 2.
- **Opsi Dipertimbangkan:** *(A)* MySQL cPanel manual; *(B)* File JSON + `flock()`; *(C)* **SQLite3 (`PDO_SQLITE`) dengan mode jurnal aman CloudLinux (`DELETE` default + opsi `SQLITE_JOURNAL_MODE` + `busy_timeout = 5000`)** di balik kelas abstraksi `RequestRepository`.
- **Keputusan:** Memilih **Opsi C** (ekstensi `PDO`, `pdo_sqlite`, dan `sqlite3` sudah terkonfirmasi aktif pada `baciro.idweb.host` `ea-php83`).
- **Alasan & Mitigasi:** Transaksi atomik SQLite3 jauh lebih aman daripada penulisan ulang file JSON penuh untuk *upvote* & *rate-limit* konkuren dan menyediakan `UNIQUE(request_id, voter_hash)` bawaan. Memilih mode `DELETE` sebagai default (alih-alih memaksa `WAL`) mencegah risiko error `mmap`/sidecar `-shm` pada CageFS atau storage jaringan NFS sementara beban tulis Fase 1 ringan; konstanta `SQLITE_JOURNAL_MODE` tetap disiapkan bila nanti ingin mengaktifkan `WAL` setelah terverifikasi local NVMe saat *smoke test* live. Seluruh folder `data/` + `*.sqlite3*` (`-wal`/`-shm`/`-journal`) diblokir HTTP `403` oleh `.htaccess` dan **dilarang ditimpa** saat deploy update. Abstraksi `RequestRepository` memastikan migrasi ke Supabase pada Fase 2 tidak menyentuh frontend maupun controller API.

### ADR-05: Micro-API PHP 8.3 Terisolasi untuk DNS & SSL Checker (Anti-SSRF & IP Pinning)
- **Masalah:** Browser tidak dapat melakukan *raw DNS record lookup* (`MX`, `TXT`, `NS`, `CAA`) maupun inspeksi sertifikat TLS/SSL (*issuer*, SAN, sisa hari kedaluwarsa) karena batasan sandbox browser dan CORS.
- **Keputusan:** Membangun micro-API ringan `api/dns-ssl.php` menggunakan `dns_get_record()` dan `stream_socket_client()` + `openssl_x509_parse()` dengan proteksi **validasi FQDN ketat**, **blokir seluruh rentang IP privat/reserved**, **IP pinning pada koneksi TLS** (mencegah *DNS Rebinding*), hardcode **port 443 saja**, timeout ketat (`4s`), *short cache* (`120s`), dan *dual-window rate limit*.
- **Konsekuensi:** Fitur IT/Network bernilai tinggi berjalan aman di shared hosting tanpa risiko server disalahgunakan sebagai *port scanner* atau SSRF pivot ke jaringan internal hosting.

### ADR-06: Kesiapan Monetisasi AdSense-Ready (`ADS_ENABLED`), Anti-Low-Value Content, & Isolasi SEO B2B
- **Masalah:** Akun jaringan iklan belum aktif saat rilis awal, namun struktur situs harus sudah memenuhi standar ketat Google AdSense (*anti Low Value Content*, *anti-CLS*, 4 *trust pages*) sejak hari pertama tanpa merusak otoritas SEO B2B utama PT Teknotama atau menimpa `ads.txt` live.
- **Keputusan:**
  1. Membuat helper `includes/ad_slot.php` dengan flag global `ADS_ENABLED = false` di `config/site.php`. Ketika `false`, tidak merender elemen kosong apa pun; ketika `true`, merender slot dengan `min-height` anti-CLS, label `"Advertisement"`, dan jarak aman `>= 24px` dari tombol aksi utama.
  2. Membangun 4 *Trust Pages* bilingual (`about`, `privacy-policy`, `terms`, `contact`) dan standar konten editorial unik + 3–5 FAQ per halaman tool.
  3. Mengisolasi SEO: `teknotools/sitemap.xml` terpisah dari `../sitemap.xml` (10 URL B2B tetap utuh); *Simple Invoice Generator* **100% netral tanpa hardcode harga layanan Teknotama**; CTA halus ke layanan server/keamanan Teknotama **hanya** tampil di tool IT relevan (*DNS & SSL Checker*); dan `ads.txt` kelak hanya diperbarui di root `/public_html/ads.txt` (tidak pernah di dalam `/teknotools/`).

---

## 5. Spesifikasi Keamanan Endpoint PHP 8.3

### 5.1 Skema Tabel SQLite3 (`data/teknotools.sqlite3`)

Diinisialisasi otomatis oleh `includes/storage.php` saat pertama kali dipanggil dengan konfigurasi aman CloudLinux/CageFS (`PRAGMA busy_timeout = 5000; PRAGMA foreign_keys = ON; PRAGMA journal_mode = DELETE;` secara default — dapat diubah via konstanta `SQLITE_JOURNAL_MODE` di `config/site.php` dengan *auto-fallback* aman ke `DELETE` bila `WAL` gagal pada storage hosting):

```sql
CREATE TABLE IF NOT EXISTS tool_requests (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    title       TEXT NOT NULL,
    description TEXT NOT NULL,
    category    TEXT NOT NULL,
    lang        TEXT NOT NULL DEFAULT 'id',
    status      TEXT NOT NULL DEFAULT 'open', -- 'open' | 'planned' | 'shipped' | 'hidden'
    votes_count INTEGER NOT NULL DEFAULT 1,
    author_hash TEXT NOT NULL,                -- HMAC-SHA256(IP, .app_key), bukan IP mentah
    created_at  INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS tool_votes (
    request_id  INTEGER NOT NULL,
    voter_hash  TEXT NOT NULL,                -- HMAC-SHA256(IP + normalized_ua, .app_key)
    created_at  INTEGER NOT NULL,
    PRIMARY KEY (request_id, voter_hash),
    FOREIGN KEY (request_id) REFERENCES tool_requests(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS rate_limits (
    bucket_key  TEXT NOT NULL,                -- mis. "dns_min:<ip_hash>" atau "req_day:<ip_hash>"
    window_start INTEGER NOT NULL,
    hits        INTEGER NOT NULL DEFAULT 1,
    PRIMARY KEY (bucket_key, window_start)
);

CREATE TABLE IF NOT EXISTS dns_cache (
    domain      TEXT PRIMARY KEY,
    payload     TEXT NOT NULL,                -- JSON hasil lookup ter-sanitasi
    expires_at  INTEGER NOT NULL
);
```

### 5.2 Endpoint 1: `GET /teknotools/api/dns-ssl.php`

| Lapisan Keamanan | Spesifikasi Implementasi Wajib |
| :--- | :--- |
| **Method & Header** | Hanya `GET` (atau `POST` JSON). Header output wajib: `Content-Type: application/json; charset=utf-8`, `X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-store`. Validasi `Origin` / `Referer` harus same-origin `https://teknotama.com` (atau `localhost` saat dev) — **tanpa `Access-Control-Allow-Origin: *`** agar bandwidth shared hosting tidak dibajak situs lain. |
| **Validasi Input Ketat** | Terima parameter `domain`. Bersihkan spasi, lowercase, potong skema opsional `http(s)://` & path hanya jika tidak mengandung `@` (tolak `user:pass@host`) dan tidak mengandung custom port (`:8080` → **HTTP 400**). Konversi IDN via `idn_to_ascii()`. Validasi regex FQDN ketat (`/^(?=.{4,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/`). **Tolak mentah-mentah:** IP literal IPv4/IPv6, `localhost`, `.local`, `.internal`, `.lan`, `.home`, `.arpa`, `.test`, `.invalid`, `.example`. |
| **Anti-SSRF & DNS Rebinding** | 1. Query `dns_get_record()` untuk `A`, `AAAA`, `CNAME`, `MX`, `TXT`, `NS`, `CAA` (batasi maks 30 record per tipe).<br>2. Periksa **setiap IP hasil resolusi** dengan `filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE \| FILTER_FLAG_NO_RES_RANGE)` ditambah pemblokiran eksplisit CGNAT (`100.64.0.0/10`), cloud metadata (`169.254.169.254`), dan IPv4-mapped IPv6 (`::ffff:*`).<br>3. Jika ada IP publik valid, lakukan koneksi TLS **langsung ke IP yang sudah tervalidasi (*IP Pinning*)** pada **port `443` hardcoded** (`ssl://{$pinnedIp}:443` dengan `ssl.peer_name => $domain` dan `ssl.SNI_enabled => true`). Jika hanya me-resolve ke IP privat → blokir probe SSL (`ssl_status: 'blocked_private_ip'`, HTTP `422` bila semua record privat). |
| **Timeout & Proteksi Socket** | `set_time_limit(12)`, `connect_timeout = 4.0` detik, `stream_set_timeout($fp, 4)`. Parsing sertifikat memakai `openssl_x509_parse()` untuk menampilkan *Subject CN*, *Issuer*, *Valid From/To*, *Days Remaining*, *SAN list* (maks 25), *Signature Algorithm*, dan status *valid/expired/self-signed*. Jangan pernah mengembalikan pesan error mentah PHP/OpenSSL atau IP server hosting. |
| **Rate Limiting & Cache** | Dual-window berbasis `ip_hash` di SQLite: **maks 15 req/menit** dan **maks 60 req/jam** (HTTP `429` + header `Retry-After`). Hasil valid di-cache **120 detik** di tabel `dns_cache` untuk meringankan soket keluar cPanel (disertai field `cached: true/false` & `checked_at`). |

### 5.3 Endpoint 2: `/teknotools/api/requests.php` (Papan Request & Voting Tool)

| Lapisan Keamanan | Spesifikasi Implementasi Wajib |
| :--- | :--- |
| **Tanpa Login, Tanpa Session `/tmp`** | Menggunakan **Stateless Signed HMAC Token** (`includes/csrf_token.php`): server membangkitkan token `base64(ts . '.' . nonce . '.' . HMAC_SHA256(ts . '|' . nonce . '|' . ua_prefix, .app_key))` saat render halaman `request_board.php` (TTL 2 jam). Nol ketergantungan pada `$_SESSION` `/tmp` cPanel (kebal cron 24 menit). |
| **Anti-Bot & Anti-Spam** | 1. Validasi `Origin`/`Referer` same-origin + token `X-TKT-Token` valid.<br>2. **Honeypot field** tersembunyi (`company_website`) — bila terisi, tolak diam-diam.<br>3. **Time-trap minimum 2,5 detik** sejak token diterbitkan hingga submit.<br>4. Filter anti-link & anti-spam pada judul/deskripsi (tolak URL `http://`/`https://`/`www.`, tag HTML, karakter kontrol, & kata kunci spam/judi umum). |
| **Validasi & Anti-XSS** | `title`: wajib 5–80 karakter; `description`: wajib 10–400 karakter; `category`: wajib ada di whitelist `config/categories.php`; `lang`: `'id'` atau `'en'`. Seluruh query SQLite memakai **PDO Prepared Statements** (`?` / `:param`). Seluruh output di HTML di-escape `tkt_e()` dan di JS memakai **`textContent`** (dilarang `innerHTML` untuk data kiriman user). |
| **Integritas Voting & Rate Limit** | Unik per `(request_id, voter_hash)` di SQLite (klik ulang = toggle *unvote* yang atomik dalam transaksi `BEGIN IMMEDIATE`). Rate limit per `ip_hash`: **maks 3 request baru / 24 jam** dan **maks 20 aksi vote / 10 menit** (HTTP `429`). |
| **Moderasi Ringan** | Admin/Tim dapat menyembunyikan spam atau mengubah status (`open` → `planned` → `shipped`) melalui script CLI lokal/maintenance atau header autentikasi terpisah di Fase 2 tanpa membuka endpoint admin publik. |

---

## 6. Ruang Lingkup Fitur MVP 7 Tool Perdana & Kebijakan Siklus Hidup (Anti-Scope Creep)

Ruang lingkup di bawah dikunci khusus untuk **Sprint 2 Minggu** agar eksekusi tim tetap cepat dan tepat waktu. Karena setiap tool bersifat **modular dan terisolasi** (`config/tools.php` + `config/content/<id>.php` + `views/tools/<id>.php` + `assets/js/tools/<id>.js`), fitur tiap tool **dapat ditambah, diubah, maupun dihapus kapan saja** di masa depan.

### 6.1 Matriks Scope MVP (Sprint 2 Minggu) vs Ekstensi Opsional (Fase 2)

| # | Tool & URL Kanonik (ID / EN) | *In-Scope* Wajib (Sprint 2 Minggu) | *Out-of-Scope* (Bisa Ditambah / Diubah di Fase 2) |
| :--- | :--- | :--- | :--- |
| **1** | **Image Compressor & Converter**<br>`/id/kompres-gambar/`<br>`/en/compress-image/` | • Pilih / *drag-and-drop* 1–10 gambar (JPG, PNG, WebP).<br>• Slider kualitas (10–100%), pilihan output **WebP / JPEG / PNG**, & opsional *Max Width*.<br>• Pratinjau ukuran *Sebelum vs Sesudah* (% hemat) + unduh satuan / semua.<br>• 100% HTML5 Canvas (0 vendor JS). | Bundling ZIP (`JSZip`), crop/watermark visual, dekoder HEIC/AVIF WASM, halaman *single-intent* terpisah (`/id/jpg-ke-webp/`). |
| **2** | **PDF Merge & Split**<br>`/id/gabung-pisah-pdf/`<br>`/en/merge-split-pdf/` | • 2 tab: **Gabung PDF** (multi-file, tampil jumlah halaman, tombol naik/turun urutan & drag desktop, hapus item) dan **Pisah PDF** (rentang halaman fleksibel `1-3, 5, 7-9`).<br>• Berbasis `pdf-lib.min.js` (self-hosted, lazy-loaded).<br>• Peringatan ramah bila total file > 50 MB (menjaga RAM HP). | Pratinjau thumbnail halaman (`pdf.js`), kompresi ulang PDF, proteksi/hapus password PDF, pemecahan halaman *single-intent* `/id/gabung-pdf/` & `/id/pisah-pdf/`. |
| **3** | **QR Code & WhatsApp Link Generator**<br>`/id/buat-qr-code-whatsapp/`<br>`/en/whatsapp-qr-code-generator/` | • 3 mode: **Link WhatsApp (`wa.me`)** (default `+62`, normalisasi otomatis `08...` → `628...`, pesan pra-isi, tombol salin & uji buka), **URL / Teks**, dan **Wi-Fi QR** (SSID/password/WPA).<br>• Kustomisasi warna foreground/background & *error correction*.<br>• Export **PNG** & **SVG** tajam (`qrcode.min.js` self-hosted). | Logo di tengah QR, dynamic QR berbayar dengan analytics scan, vCard kompleks, batch CSV QR. |
| **4** | **JSON Formatter & Validator**<br>`/id/json-formatter/`<br>`/en/json-formatter/` | • *Beautify/Format* (2 spasi, 4 spasi, tab), *Minify*, *Validate* (pesan error + baris/kolom), & *Sort Keys A–Z*.<br>• Muat file `.json` lokal, tombol *Contoh JSON*, *Salin*, & *Unduh `.json`*.<br>• 100% Vanilla JS (0 vendor JS). | Konversi JSON ↔ YAML/CSV/TypeScript, JSONPath query, diff 2 file JSON. |
| **5** | **Password & Hash Generator**<br>`/id/generator-password/`<br>`/en/password-generator/` | • Tab **Password**: panjang 8–64, toggle huruf besar/kecil/angka/simbol, opsi hindari karakter ambigu (`0/O/l/1`), generate 1–10 sekaligus, indikator entropi (bits), wajib **`crypto.getRandomValues()`** (CSPRNG).<br>• Tab **Hash**: hitung **SHA-256, SHA-384, SHA-512** (`crypto.subtle`) + **MD5** (pure JS) dari teks/file lokal + tombol *Bandingkan Hash*. | Passphrase kamus multi-bahasa, Argon2/bcrypt WASM, integrasi HIBP API. |
| **6** | **DNS & SSL Checker**<br>`/id/cek-dns-ssl/`<br>`/en/dns-ssl-checker/` | • Lookup **DNS** (`A`, `AAAA`, `CNAME`, `MX`, `TXT`, `NS`, `CAA`) + deteksi otomatis status **SPF** & **DMARC**.<br>• Inspeksi **SSL/TLS** port 443 (*Status*, *Issuer*, *Subject CN*, *Valid From/To*, *Sisa Hari* berindikator warna, daftar *SAN*).<br>• Tombol *Salin Laporan Ringkas* + CTA halus opsional ke layanan Teknotama.<br>• Didukung `api/dns-ssl.php` (anti-SSRF + IP Pinning + cache 120s + rate limit). | Peta propagasi DNS multi-negara, raw WHOIS, port scanner (dilarang keras), monitoring SSL otomatis + alert email (kandidat Pro Fase 2). |
| **7** | **Simple Invoice Generator**<br>`/id/buat-invoice-online/`<br>`/en/invoice-generator/` | • 1 template A4 profesional & bersih, upload logo lokal browser, info Pengirim/Penerima, No/Tanggal/Jatuh Tempo.<br>• Pilihan mata uang (**IDR, USD, SGD, EUR, GBP**), baris item dinamis, Subtotal + Diskon (% / nominal) + Pajak/PPN (%), catatan rekening.<br>• Auto-simpan draf di `localStorage` + tombol *Reset* + export **PDF A4** (`jsPDF` self-hosted).<br>• **100% netral tanpa hardcode harga/nama layanan Teknotama.** | Multi-tema/template warna, tanda tangan digital canvas, riwayat invoice cloud lintas-perangkat (kandidat akun Fase 2), kirim invoice via email. |

### 6.2 Kebijakan Pembaruan, Perubahan, & Penghapusan Tool di Masa Depan (SEO-Safe Lifecycle)

- **Upgrade / Update Fitur Tool:** Cukup edit `views/tools/<id>.php` dan/atau `assets/js/tools/<id>.js` (+ perbarui `date_modified` di `config/tools.php`). Cache-buster `tkt_asset()` otomatis memperbarui `?v=<hash>` di semua halaman.
- **Menonaktifkan Sementara (*Draft*):** Ubah `'status' => 'draft'` di `config/tools.php` dan jalankan ulang `php scripts/build-sitemap.php` — tool otomatis hilang dari katalog & sitemap.
- **Menghapus atau Mengganti Slug Tool yang Sudah Terindeks Google:** **Jangan langsung meninggalkan HTTP `404` mentah** bila halaman sudah punya trafik/backlink. Tambahkan 1 baris aturan `301 Redirect` di `teknotools/.htaccess` (atau tabel `redirects` di `router.php`) mengarah ke tool pengganti atau halaman kategori induknya, lalu hapus file partial/JS/content terkait & regenerasi `sitemap.xml`.

---

## 7. Tool Authoring Standard (Checklist Wajib per Tool Baru)

Setiap tool (baik 7 tool perdana maupun tool ke-8, ke-9, dst. di masa depan) **WAJIB** lulus seluruh poin berikut sebelum di-merge/dirilis:

1. **Integrasi Registry & File Terpisah:**
   - Terdaftar lengkap di `config/tools.php` (dengan `slugs.id` dan `slugs.en` yang bersih, deskriptif, dan tidak bentrok dengan `kalkulator-boq-it.html`).
   - Memiliki file editorial terpisah `config/content/<tool-id>.php` (ID & EN lengkap).
   - Memiliki UI markup `views/tools/<tool-id>.php` dan modul terisolasi `assets/js/tools/<tool-id>.js` (dipanggil dengan `defer`).
   - Library berat hanya masuk `vendor_scripts` pada tool yang membutuhkannya.
2. **Struktur Halaman Anti-*Thin Content* & Anti-*Low Value Content*:**
   - **Zona 1 (Above-the-Fold):** Breadcrumb + `<h1>` tunggal + badge status privasi (*"100% Diproses di Browser"* atau *"Live Server Lookup"*) + tombol **Pin/Favorit** + **Area Tool Interaktif** langsung siap pakai tanpa scroll panjang.
   - **Zona 2 (Pasca-Hasil):** Slot **Workflow Chaining** (rekomendasi 1–2 tool lanjutan yang relevan setelah user menyelesaikan aksi) + `AdSlot('after_result')` *(tersembunyi saat `ADS_ENABLED = false`, berjarak `>= 24px` dari tombol unduh/salin saat `true`)*.
   - **Zona 3 (Editorial Unik — target ±350–600 kata per bahasa):** Penjelasan singkat cara kerja (3 langkah), jaminan privasi teknis spesifik tool tsb, 2–3 contoh kasus nyata, dan **3–5 FAQ unik** (tidak copy-paste antar tool).
   - **Zona 4 (Internal Linking & CTA Opsional):** Grid 3–4 *Tool Terkait* + CTA halus ke layanan Teknotama **hanya** bila `cta_teknotama` aktif (untuk gelombang 1: hanya *DNS & SSL Checker*).
3. **Aturan Konten Khusus Bisnis Teknotama:**
   - **Simple Invoice Generator:** 100% generik (mata uang dapat dipilih user: IDR/USD/EUR, pajak/diskon fleksibel, logo opsional lokal browser, export PDF via `jsPDF`). **Dilarang keras** mengisi default/hardcode nominal harga layanan PT Teknotama.
   - **Zero-Emoji / Ikon Bersih:** Gunakan ikon SVG dari `tkt_icon()` agar tampilan profesional dan konsisten lintas OS.
4. **Kontrak Analytics (`GTM-K8MSKHH7`):**
   - Setiap tool memanggil helper `window.TktAnalytics.track(...)` dari `core.js`:
     - `tool_open` (otomatis saat halaman tool dibuka: `{ tool_id, lang, category }`)
     - `tool_calculate` (saat user menekan tombol utama proses/cek/generate)
     - `tool_export` (saat user mengunduh PNG/SVG/PDF/ZIP atau menyalin hasil)
     - `workflow_chain_click` (saat user klik rekomendasi tool lanjutan)
     - `cta_click` (saat user klik CTA Teknotama di DNS & SSL Checker)
5. **Gate Kualitas Teknis Wajib:**
   - `php -l` lulus 100% + `php scripts/check-php83-compat.php` nol pelanggaran PHP 8.4/8.5.
   - `node --check` lulus 100% untuk semua file JS.
   - `php scripts/audit-seo.php` lulus 100% (`title <= 60`, `description 120–158`, `1` tag `<h1>`, canonical & `hreflang` valid timbal balik, JSON-LD valid & sinkron 1:1 dengan FAQ).
   - Uji responsif browser headless di **`360x640`**, **`768x1024`**, dan **`1440x900`**: `0` *horizontal overflow*, `0` *console error*, tombol aksi mudah disentuh (`min-height: 44px`), kontras teks >= WCAG AA.

---

## 8. Pembagian Task Paralel — Sprint 2 Minggu (Hari 1–14)

Untuk memaksimalkan kecepatan tim, pekerjaan dibagi ke dalam **4 Track Paralel** dengan kontrak file yang terisolasi sejak Hari 1:
- **Track A (Lead / Core & Backend):** `.htaccess`, `router.php`, Tailwind build, `includes/*`, `views/layouts/*`, `api/dns-ssl.php`, `api/requests.php`, `scripts/*`.
- **Track B (Frontend Media & Dokumen):** Tool #1 (*Image Compressor*), Tool #2 (*PDF Merge & Split*), Tool #7 (*Simple Invoice Generator*), vendor bundling lokal.
- **Track C (Frontend Dev, Security & Utility):** Tool #3 (*QR & WA Link*), Tool #4 (*JSON Formatter*), Tool #5 (*Password & Hash*), UI Tool #6 (*DNS & SSL Checker*).
- **Track D (SEO, Bilingual Content & QA):** 7 file `config/content/*.php` (ID/EN), 4 *Trust Pages* bilingual, `hub.php` UX (*Ctrl+K*, Favorit/Recent), audit SEO/responsif, & `LOGS.md`.

### Minggu 1 — Core Shell & 7 Tool Perdana (Hari 1–7)

| Hari | Fokus & Deliverable Utama | Track Paralel | Gate / Definisi Selesai |
| :--- | :--- | :--- | :--- |
| **Hari 1** | **Fondasi Core Shell & Build Pipeline** | **A:** Setup `package.json`, `tailwind.config.js`, `src/css/input.css` → `app.min.css`, `includes/bootstrap.php`, `helpers.php` (`tkt_asset`, `tkt_icon`), `config/site.php`, `i18n.php`, `categories.php`, `tools.php` (skeleton 7 tool).<br>**B & C:** Siapkan aset `assets/vendor/` (`pdf-lib`, `qrcode`, `jspdf`) & verifikasi lisensi MIT/Apache.<br>**D:** Finalisasi daftar keyword ID/EN & peta judul/deskripsi SEO 7 tool + 4 trust pages (cek nol kanibalisasi `kalkulator-boq-it.html`). | `npm run build:css` sukses; `php -l` bersih; skeleton registry disepakati semua track. |
| **Hari 2** | **Routing Bilingual, Layout, & SEO Engine** | **A:** Implementasi `teknotools/.htaccess` (clean URL bilingual), `index.php`, `router.php`, `404.php`, `includes/seo.php` (`hreflang` + `@graph`), `ad_slot.php` (`ADS_ENABLED=false`), `views/layouts/header.php` & `footer.php`, `views/pages/hub.php`, `category.php`, `tool_shell.php`.<br>**B:** Mulai kerjakan Tool #1 (*Image Compressor & Converter* — Canvas API WebP/JPG/PNG, quality slider, batch/preview sebelum-sesudah).<br>**C:** Mulai kerjakan Tool #4 (*JSON Formatter & Validator* — format, minify, tree/error line highlight, copy/download).<br>**D:** Mulai tulis `config/content/` untuk Tool #1, #2, #3 (ID & EN). | **Milestone Shell Freeze:** `/id/` & `/en/` terbuka di server PHP lokal, switcher bahasa akurat, GTM & JSON-LD terpasang. |
| **Hari 3** | **Backend Security + 2 Tool Client-Side** | **A:** Implementasi `includes/storage.php` (SQLite3), `rate_limit.php`, `csrf_token.php`, & **`api/dns-ssl.php`** (anti-SSRF + IP pinning + cache 120s) beserta unit test.<br>**B:** Selesaikan Tool #1 & mulai Tool #2 (*PDF Merge & Split* memakai `pdf-lib` — drag-reorder halaman, rentang split, download PDF).<br>**C:** Selesaikan Tool #4 & kerjakan Tool #5 (*Password & Hash Generator* — `crypto.getRandomValues()` + `crypto.subtle.digest` SHA-256/SHA-512/MD5-pureJS, indikator entropi).<br>**D:** Tulis `config/content/` untuk Tool #4, #5, #6, #7 (ID & EN). | Unit test anti-SSRF & rate limit `api/dns-ssl.php` lulus; Tool #1, #4, #5 fungsional. |
| **Hari 4** | **Tool #2, #3, #6 UI, & Integrasi** | **A:** Implementasi `includes/request_repository.php` & **`api/requests.php`** (GET/POST create & vote + honeypot + HMAC + rate limit) beserta unit test.<br>**B:** Selesaikan Tool #2 (*PDF Merge & Split*) & mulai Tool #7 (*Simple Invoice Generator* — item dinamis, pajak/diskon, mata uang fleksibel, logo lokal, export PDF via `jsPDF`).<br>**C:** Kerjakan Tool #3 (*QR Code & WhatsApp Link Generator* — tab URL/Text & WhatsApp `wa.me` builder, warna/margin, export PNG & SVG) + mulai UI Tool #6 (*DNS & SSL Checker*).<br>**D:** Review editorial seluruh 7 file `config/content/*.php` (cek panjang kalimat, FAQ unik, anti-template). | Tool #2 & #3 fungsional; `api/requests.php` lulus unit test keamanan. |
| **Hari 5** | **Penyelesaian Tool #6 & Tool #7** | **A:** Integrasi `assets/js/core.js` (event helper GTM `dataLayer`, toast notification, copy-to-clipboard universal) & `views/partials/editorial_block.php`.<br>**B:** Selesaikan Tool #7 (*Simple Invoice Generator* — pastikan 0 hardcode harga Teknotama, preview A4 bersih, PDF rapi di mobile & desktop).<br>**C:** Selesaikan UI Tool #6 (*DNS & SSL Checker* — tabel A/AAAA/MX/TXT/NS/CAA, highlight SPF/DMARC, kartu status SSL & sisa hari + CTA halus Teknotama).<br>**D:** Verifikasi fungsional seluruh 7 tool dengan kasus uji nyata & edge case (file besar, JSON rusak, domain tidak valid). | **7 dari 7 Tool Perdana selesai fungsional** di kedua bahasa (`/id/` & `/en/`). |
| **Hari 6** | **Polish Minggu 1 & Uji Lintas Viewport Awal** | **Semua Track:** Integrasi penuh seluruh 7 tool ke `hub.php` & `category.php`; perbaikan bug UI/UX di layar `360x640`, `768x1024`, `1440x900`; verifikasi `node --check`, `php -l`, dan `check-php83-compat.php`. | Nol error konsol & nol horizontal overflow di 7 tool. |
| **Hari 7** | **Review Milestone Minggu 1 (Internal Demo)** | **Semua Track:** Demo internal seluruh core shell + 7 tool perdana bersama mentor/user; catat feedback perbaikan ke backlog Minggu 2; update `LOGS.md` entri Milestone Minggu 1. | **Gate Minggu 1 Lulus:** Core shell + 7 tool stabil & disetujui untuk lanjut ke fitur pendukung Minggu 2. |

### Minggu 2 — Fitur Hub Tanpa Login, Trust Pages, SEO Audit, & Siap Rilis (Hari 8–14)

| Hari | Fokus & Deliverable Utama | Track Paralel | Gate / Definisi Selesai |
| :--- | :--- | :--- | :--- |
| **Hari 8** | **Fitur Hub/Store Tanpa Login** | **A & D:** Implementasi **Global Quick Search (`Ctrl+K`)** dengan keyboard navigation + filter kategori instan dari JSON registry; implementasi **Pin/Favorit** & **Terakhir Dipakai** via `localStorage` (`tkt_tools_favorites`, `tkt_tools_recent`) lengkap dengan fallback `try/catch`.<br>**B & C:** Implementasi partial **`workflow_chain.php`** (rekomendasi langkah lanjutan kontekstual) di bawah area hasil seluruh 7 tool. | `Ctrl+K`, Favorit, Recent, dan Workflow Chaining aktif mulus di desktop & mobile. |
| **Hari 9** | **Papan Request & Voting Tool + 4 Trust Pages** | **A & C:** Bangun `views/pages/request_board.php` + `assets/js/request-board.js` (filter status/sort, form usulan tool dengan honeypot & HMAC, tombol upvote instan anti-duplikat).<br>**D:** Bangun **4 Trust Pages bilingual** (`about`, `privacy-policy` dengan klausul Google AdSense & local processing, `terms`, `contact` dengan `admin@teknotama.com` + tombol salin) & tautkan di footer. | Papan Request/Voting berfungsi end-to-end; 4 Trust Pages lengkap di `/id/` & `/en/`. |
| **Hari 10** | **Generator Sitemap, OG Image, & Otomasi Audit SEO** | **A:** Bangun `scripts/build-sitemap.php` → hasilkan `teknotools/sitemap.xml` (mencakup semua URL `/id/` + `/en/` + `xhtml:link hreflang`, tanpa kategori kosong & tanpa 404).<br>**B:** Buat aset `assets/img/og-teknotools.webp` (`1200x630`, `<= 100 KB`).<br>**D:** Bangun `scripts/audit-seo.php` & jalankan audit penuh: `<title> <= 60`, `description 120–158`, `1` tag `<h1>`, `hreflang` timbal balik 100%, validasi `@graph` JSON-LD (`WebApplication`, `FAQPage` sinkron 1:1, `BreadcrumbList`, `@id` `#organization`). | `audit-seo.php` **100% PASS** pada seluruh rute ID & EN. |
| **Hari 11** | **Audit Performa, Keamanan, & AdSense Readiness** | **A:** Verifikasi `ADS_ENABLED = false` tidak merender kotak kosong, lalu uji simulasi `ADS_ENABLED = true` memastikan `min-height` anti-CLS & jarak aman tombol aksi, lalu kembalikan ke `false`. Audit keamanan ulang `api/dns-ssl.php` (tes IP privat `127.0.0.1`, `169.254.169.254`, port custom, DNS burst 429) & `api/requests.php` (tes XSS payload, spam URL, honeypot, double vote).<br>**B & C:** Audit ukuran bundle CSS/JS, pastikan `pdf-lib`/`qrcode`/`jspdf` **tidak termuat** di Hub maupun di tool lain. | **Feature Freeze Minggu 2.** Seluruh uji keamanan & performa lulus. |
| **Hari 12** | **Automated E2E & Uji Responsif Penuh** | **A & D:** Jalankan suite E2E headless Chrome terisolasi pada seluruh rute utama (`/id/`, `/en/`, 7 tool ID/EN, 1 kategori, request board, 4 trust pages, 404) di **`360x640`**, **`768x1024`**, dan **`1440x900`**: verifikasi `0` horizontal overflow, `0` console error, `0` broken asset, dan `dataLayer` events tercatat benar. | Seluruh asersi E2E & lintas viewport **100% PASS**. |
| **Hari 13** | **Bugfix Akhir & Dokumentasi 4 Lapis** | **Semua Track:** Bereskan temuan minor dari Hari 12; jalankan final `npm run build:css`, `php scripts/build-sitemap.php`, `php -l`, `check-php83-compat.php`, `node --check`. Perbarui `teknotools/README.md` & lengkapi `teknotools/LOGS.md` (kronologi, hasil QA terukur, lessons learned). | Repository bersih (`git status` nol file `data/`, `.env`, `node_modules/`, atau secret). |
| **Hari 14** | **Rilis Produksi (Deployment Manifest) & Smoke Test Live** | **Lead Developer:** Susun **Deployment Manifest** resmi untuk Ops Agent (memisahkan `UPLOAD` vs `UPDATE`, ukuran byte akurat, mengecualikan `*.md`, `data/`, `src/`, `scripts/`, `tests/`, `package*.json`, `node_modules/`). Setelah diupload Ops Agent, lakukan *smoke test* live pada `https://teknotama.com/teknotools/` (301 → `/id/`, 7 tool, API DNS/SSL, Request Board, 404 `noindex`, HTTP `403` pada `data/` & `config/`). | **Rilis v1.0.0 Live** di `https://teknotama.com/teknotools/`. |

---

## 9. Roadmap Fase 2 (Pasca-Sprint 2 Minggu — Disiapkan Sejak Hari 1)

> **Blueprint Lengkap Fase 2 & Ekspansi Flagship Berikutnya:**
> - **[MONETIZATION_PLAN.md](./MONETIZATION_PLAN.md)** — Audit akun Google Analytics `Teknotama (417137224)` (`G-BLDXETL0LY`), strategi penempatan AdSense non-intrusif (`ca-pub-3146007647541379`), matriks tiering tool, perbandingan mendalam 6 Payment Gateway Indonesia (Midtrans, Duitku, DOKU, Xendit, TriPay, Mayar), skema 9 tabel MySQL cPanel, serta tahapan eksekusi **Fase A → Fase B → Fase C** (Fase A & B telah live di `v1.14.0`).
> - **[AI_SHIELD_PLAN.md](./AI_SHIELD_PLAN.md)** — Rancangan arsitektur matang **Tool #13: TeknoShield (`ai-art-photo-shield`, target `v1.16.0`)** untuk perlindungan karya seni & foto pribadi dari AI melalui **Tier 1** (*Invisible Frequency Watermark `2D-DCT QIM + ECC`*, injeksi biner metadata *`Do-Not-Train`*, Sertifikat Bukti Prioritas Waktu `SHA-256/dHash`, & Pameran Puzzle `6×6` Anti-Scraper `/teknotools/p/<slug>/`) dan **Tier 2** (*100% Client-Side Neural Adversarial Cloak* berbasis `ONNX Runtime Web` + `WebGPU` / `WASM SIMD` dengan `ADR-08` tanpa konflik `COEP` terhadap AdSense/GA4), disertai evaluasi ROI & syarat *Go-Gate* **Tier 3** (*Cloud Run NVIDIA L4 GPU*).

Untuk menjaga fokus Sprint 2 Minggu tanpa *overengineering*, fitur berikut sengaja ditunda ke Fase 2 tetapi jalur ekstensinya sudah dipersiapkan:
1. **Single-Intent Landing Page Expansion (Playbook Trafik Organik Kompetitor):** Memecah aksi bernilai pencarian tinggi menjadi halaman *single-intent* khusus (mis. `/id/gabung-pdf/` terpisah dari `/id/pisah-pdf/`, `/id/jpg-ke-webp/`, `/id/png-ke-webp/`, `/id/buat-link-whatsapp/`) yang berbagi mesin JS inti yang sama tetapi memiliki preset default, editorial, dan FAQ unik masing-masing (pola yang digunakan Smallpdf, Convertio, & 11zon).
2. **Akun Pengguna, Langganan Pro, & Poin Keaktifan:** Memanfaatkan `includes/request_repository.php` sebagai pola abstraksi menuju **Supabase (Auth + PostgreSQL)** atau backend terisolasi (bila memakai PHP session lokal, wajib mengisolasi `session_save_path` ke `teknotools/data/sessions/` dengan HTTP `403`). Sinkronisasi *Pin/Favorit*, *Recent*, dan *Riwayat Invoice/Monitoring SSL* dapat dimigrasi mulus ke akun user saat login.
3. **Aktivasi Monetisasi Iklan:** Cukup ubah `ADS_ENABLED = true` di `config/site.php`, masukkan slot ID jaringan iklan, dan perbarui `/public_html/ads.txt` di **root domain** (jangan buat di `/teknotools/`).
4. **Ekspansi Katalog Tool (Gelombang 2+):** Penambahan tool baru (mis. *Subnet/CIDR & VLAN Calculator*, *Fiber Optic Link Budget*, *Base64/URL/JWT Decoder*, *Regex Tester*, *PDF to Image / Watermark*) cukup mengikuti **Tool Authoring Standard §7** (tambah entri registry + 1 file konten + 1 file view + 1 file JS + regenerate sitemap). Untuk tool berarsitektur `hybrid_api` yang memerlukan *upstream engine* eksternal ber-kredensial (seperti **Tool #8 `ai-pr-kol-dss` (`v1.1.0` / `v1.1.1`)** dengan `api/pr-kol-dss.php`), wajib memakai template `config/*secrets*.example.php` di Git sementara file kredensial riil (`config/dss_secrets.php`) dibuat terpisah langsung di server di balik proteksi `.htaccess` HTTP `403`, rate limit SQLite3, same-origin check, & HMAC action token, disertai kotak transparansi *Live API Notice* di UI tool dan pengungkapan di `privacy-policy.php` (`v1.1.1`). Untuk utilitas berbasis state runtime PHP atomik (seperti **Tool #9 `transaction-queue-simulator` (`v1.2.0`)**, **Tool #10 `coworking-seat-queue` (`v1.3.0`)**, **Tool #11 `group-ticket-queue` (`v1.3.0`)**, dan **Tool #12 `ship-booking-queue` (`v1.4.0`)** lewat `api/{queue,coworking-queue,group-queue,ship-queue}.php`), berkas state JSON (`data/*.json`) **dilarang** disertakan di deploy/Git dan wajib dibuat otomatis di runtime di dalam folder `data/` (`403`) memakai `flock(LOCK_EX)`.

---

## 10. Checklist Rilis Lintas-Zona Terpisah (Eksekusi Akhir Atas Persetujuan Mentor/User)

Sesuai aturan isolasi zona di [../AGENTS.md](../AGENTS.md), seluruh pengembangan Sprint 2 Minggu dilakukan di dalam `teknotools/`, dan perubahan lintas-zona berikut dieksekusi setelah disetujui oleh user:

- [x] **Pendaftaran Sitemap di Root `robots.txt`:** Menambahkan `Disallow` direktori internal `/teknotools/` dan `Sitemap: https://teknotama.com/teknotools/sitemap.xml` di [../robots.txt](../robots.txt). `../sitemap.xml` root tetap tepat 10 URL B2B.
- [x] **Cross-Portal Link dari Company Profile:** Menambahkan tautan `TeknoTools` → `/teknotools/?ref=teknotamacom` dengan atribut **`rel="nofollow"`** pada menu `Lainnya` (Desktop, `#mobile-menu`, & Footer) di seluruh 10 halaman Company Profile + [../i18n.js](../i18n.js) mengikuti pola `/games/`.
- [ ] **Pembaruan `ads.txt` Root (Hanya Saat Jaringan Iklan Aktif):** Menambahkan baris publisher baru secara *append* di `/public_html/ads.txt` live **tanpa pernah menimpa/menghapus 2 publisher eksisting** (`117 B` live: `pub-3146007647541379` & `pub-2185327779136938`).

---

## 11. Backlog Remediasi Audit IEEE 1028 (`IEEE-1028-SAR-TKT-2026-001` — Zona C `/teknotools/` & `kasirku/`)

> **Diverifikasi terhadap `HEAD @ f251556` (`v1.16.0`, 2 Januari 2027):** Bagian ini merupakan instruksi terisolasi bagi AI Agent spesialis `/teknotools/` (termasuk sub-aplikasi `/teknotools/kasirku/` dan modul Wedding Maker). Kerjakan hanya di dalam `teknotools/`; **dilarang** mengubah zona lain atau `/games/`.

### 11.1 Daftar Issue Audit Zona C & Spesifikasi Perbaikan

| ID & Level | Status di `f251556` | Lokasi Kode & Akar Masalah | Spesifikasi Perbaikan Teknis untuk AI Agent Zona C |
| :--- | :--- | :--- | :--- |
| **MAJ-05 [P1 High]** | **BELUM TERFIX** | `teknotools/includes/auth.php` baris `299–400` (`tkt_auth_register_email` & `tkt_auth_login_or_create_google`): pendaftaran email+password tidak memverifikasi kepemilikan email, namun saat pemilik asli email login via Google OAuth (`baris 383–396`), sistem langsung menautkan akun Google ke baris `tkt_users` tersebut (`UPDATE last_login_at`) tanpa menghapus `password_hash` lama yang dibuat pendaftar awal (*Pre-Account Takeover*). | 1) Tambahkan kolom migrasi ringan `email_verified_at INTEGER DEFAULT NULL` pada tabel `tkt_users` (`ALTER TABLE` kondisional aman saat inisialisasi DB).<br>2) Pada `tkt_auth_login_or_create_google()`: ketika ditemukan baris `tkt_users` berdasarkan `email` yang belum tertaut di `tkt_oauth_accounts` dan `email_verified_at IS NULL` (atau memiliki `password_hash` tanpa verifikasi email), jalankan `UPDATE tkt_users SET password_hash = NULL, email_verified_at = ?, last_login_at = ? WHERE id = ?` sehingga password milik pihak pra-pendaftar otomatis hangus saat pemilik asli Google masuk. |
| **MAJ-08 [P1 High]** | **BELUM TERFIX** *(Tanya `CFM-06` dulu)* | `teknotools/views/pages/pricing.php` baris `58–115` vs `teknotools/kasirku/`: halaman harga menjual pembedaan paket *Starter* (`1 cabang, 35 produk, 1 kasir`) vs *Business* (`Rp 79.000/bulan Unlimited`), padahal `kasirku/` memakai sesi (`KASIRKU_SESS`) & database akun terpisah (`open_multitenant`) tanpa SSO maupun penegakan limit kuota di backend. | **Wajib konfirmasi pilihan `CFM-06` ke user sebelum eksekusi:**<br>- **Opsi A (Early Access Jujur — Cepat):** Selaraskan `views/pages/pricing.php` (ID & EN) untuk menampilkan KasirKu POS sebagai **Akses Penuh Gratis (Early Access UMKM)** dengan akun toko terisolasi, sembari memberi label *Waitlist / Segera Hadir* pada sinkronisasi cloud multi-cabang berbayar.<br>- **Opsi B (Integrasi SSO & Penegakan Tier):** Bangun jembatan token SSO satu-klik dari sesi `teknotools` ke tenant `kasirku/` dan tambahkan pengecekan kuota (`1 cabang`, `35 produk`, `1 staf` untuk tier `free`) di `kasirku/includes/services/`. |
| **MAJ-09 [P1 High]** | **BELUM TERFIX** | (1) `teknotools/invite.php` baris `41` & `teknotools/api/wedding.php` baris `390` menghitung kuota kamera tamu (`40` vs `10` foto) dari `!empty($inv['payload']['hide_branding'])` alih-alih status langganan (`tier` / `pro_expires_at`) pemilik undangan (`owner_user_id`);<br>(2) `teknotools/includes/wedding_db.php` baris `556` (`tkt_wed_save_invitation`) tidak menghapus berkas `.webp` lama di disk saat foto sampul/mempelai/galeri diganti atau dihapus. | 1) Buat helper `tkt_wed_is_owner_pro(PDO $authPdo, int $ownerUserId): bool` yang mengecek `tier === 'pro'` (dan `pro_expires_at === null || pro_expires_at > time()`) langsung dari `tkt_users`, lalu gunakan di `invite.php` dan `api/wedding.php` untuk menetapkan `$cameraCap = $isOwnerPro ? 40 : 10`.<br>2) Pada `tkt_wed_save_invitation()` & penghapusan undangan di `includes/wedding_db.php`, kumpulkan daftar path `.webp` lokal pada payload lama vs payload baru, lalu `unlink()` berkas yang tidak lagi direferensikan setelah memverifikasi `realpath()` berada ketat di dalam direktori `uploads/wedding/{slug}/`. |
| **MIN-08 [P2 Minor]** | **BELUM TERFIX** | (1) `tkt_is_public_ip()` di `teknotools/api/dns-ssl.php` baris `100–125` belum memblokir prefix IPv6 NAT64 (`64:ff9b::/96` & `64:ff9b:1::/48`);<br>(2) Cookie `KASIRKU_SESS` di `teknotools/kasirku/includes/security.php` baris `114` masih memakai `path => '/'`;<br>(3) `teknotools/kasirku/includes/config.php` baris `186` menulis file PHP dinamis `config/storage_key.php`. | 1) Tambahkan deteksi biner prefix NAT64 (`substr($packed, 0, 12) === "\x00\x64\xff\x9b" . str_repeat("\x00", 8)` dan `64:ff9b:1::/48`) lalu validasi rekursif 4 byte IPv4 terakhir di `tkt_is_public_ip()`.<br>2) Ubah `path` parameter cookie `KASIRKU_SESS` menjadi `'/teknotools/kasirku/'`.<br>3) Simpan kunci storage baru untuk instalasi segar di `data/.app_key` non-eksekusi (tetap pertahankan fallback baca `config/storage_key.php` bila file lama sudah ada di server live agar tidak memutus database produksi!). |
| **MIN-09 [P2 Minor — Sisi Zona C]** | **PARSIAL** *(4 endpoint sudah patuh, 3 belum)* | Endpoint `api/{ai-shield,auth,pr-kol-dss,wedding}.php` sudah membatasi parameter `length` pada `file_get_contents('php://input', ...)`, tetapi **3 endpoint lama** masih membaca tanpa batas stream: `teknotools/api/dns-ssl.php:465`, `teknotools/api/requests.php:191`, dan `teknotools/kasirku/api.php:23`. | Ubah ketiga baris tersebut menjadi `file_get_contents('php://input', false, null, 0, $maxBytes + 1)` dan segera tolak dengan HTTP `413 Payload Too Large` apabila `strlen($raw) > $maxBytes` (rekomendasi `$maxBytes`: `16384` untuk `dns-ssl.php`, `32768` untuk `requests.php`, dan `262144` untuk `kasirku/api.php`). |

### 11.2 Gate Verifikasi Wajib Setelah Remediasi Zona C
1. Jalankan `php scripts/check-php83-compat.php` (seluruh file PHP di `teknotools/` & `teknotools/kasirku/` lulus `php -l` dan bebas sintaks PHP `8.4`/`8.5`).
2. Jalankan `php scripts/audit-seo.php`, `php tests/unit/test_backend.php` (tambahkan unit test untuk `MAJ-05` OAuth password-reset, `MAJ-09` owner tier camera cap + orphan `.webp` cleanup, `MIN-08` NAT64 SSRF, & `MIN-09` HTTP `413`), serta `node tests/e2e/run_e2e.mjs`.
3. Pastikan `teknotools/data/` bersih dari DB uji sementara sebelum commit, dan catat perubahan di `teknotools/LOGS.md`.
