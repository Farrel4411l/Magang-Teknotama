# Development, Decision & QA Logs (`TeknoTools`)

**Proyek:** TeknoTools (`https://teknotama.com/teknotools/`) — PT Teknotama Prakarsa Mulia  
**Repository:** `Magang-Teknotama` (`main`, baseline `bfd23ed`)  
**Tujuan Dokumen:** Catatan kronologis pengembangan, penalaran keputusan (*thought process*), hasil verifikasi terukur lintas viewport & keamanan, serta *lessons learned* selama pelaksanaan Sprint Minggu 1 & Minggu 2.

---

## 1. Ringkasan Linimasa Rilis (Chronological Release Log)

| Tanggal | Versi / Fase | Ringkasan Perubahan | Status Produksi (`teknotama.com`) |
| :--- | :--- | :--- | :--- |
| 2026-12-08 | `bfd23ed` (**v0.1** — Scaffold) | Inisialisasi subfolder `/teknotools/`, `.htaccess` baseline (`ea-php83`), `.gitignore`, `README.md`, dan `AGENTS.md`. | Live (Scaffold) |
| 2026-12-08 | `7f21fca` (**v1.0.0**) | Implementasi penuh *Core Shell* bilingual (`/id/` & `/en/`), build lokal Tailwind CSS v3.4 (`app.min.css`), **7 tool perdana** (6 *100% client-side* + 1 *hybrid PHP 8.3 DNS/SSL Checker*), fitur Hub tanpa login (`Ctrl+K`, Pin/Favorit, Recent, *Workflow Chaining*), **Papan Request & Voting Tool** (SQLite3 + HMAC Token), **4 Trust Pages bilingual**, `AdSlot` terpusat (`ADS_ENABLED = false`), `GTM-K8MSKHH7` custom events, `sitemap.xml` (36 URL), pendaftaran di `robots.txt`, dan suite audit SEO/Unit/E2E. | Live (`7f21fca`, 62 file + SQLite DB) |
| 2026-12-08 | **v1.0.1** (Cross-Portal + UI Polish) | Penambahan tautan `TeknoTools` (`/teknotools/?ref=teknotamacom`, `rel="nofollow"`) pada menu `Lainnya` Desktop, `#mobile-menu`, dan Footer `Lainnya` di **10 halaman Company Profile** + `i18n.js?v=20261208` (`0219757`); perbaikan *double-escape* `&amp;` pada H1 4 tool (`dns-ssl-checker`, `json-formatter`, `password-hash-generator`, `qr-whatsapp-generator`) + 3 *Trust Pages* (`privacy-policy`, `terms`, `contact`); serta pembersihan idempoten judul seed Request Board (`Konverter YAML ke JSON & JWT Decoder`) di `includes/storage.php` dan penegakan deteksi *double-escape* di `scripts/audit-seo.php`. | Siap Upload via Manifest |
| 2026-12-09 | `eccf570` (**v1.1.0** — Tool #8: AI PR & KOL DSS) | Penambahan Tool #8 (`ai-pr-kol-dss`, kategori `marketing-qr`, slug `/id/strategi-pr-kol-ai/` & `/en/ai-pr-kol-strategist/`): SPA 5-Tab Vanilla ES6 JS (`textContent`-strict, 0 emoji, SVG Crisis Gauge, ABSA 5-dimensi, Brief Coombs SCCT, Roster KOL, Slider XGBoost, & Export Dossier MD/JSON/PDF) + gateway micro-API PHP 8.3 `api/pr-kol-dss.php` (`hybrid_api`, Same-Origin, HMAC CSRF, Dual Rate Limit SQLite3, payload cap 1 MB, & template secret `config/dss_secrets.example.php`) terhubung ke Cloud Run Jakarta. Review & hardening Lead Dev + perluasan unit/E2E test, rebuild CSS, & `sitemap.xml` (38 URL). | Merged ke `main` (digabung dengan `v1.1.1` untuk manifest) |
| 2026-12-09 | `a00eec0` (**v1.1.1** — Trust, CTA, & Hub UX Polish) | Menjawab temuan valid audit eksternal: koreksi badge Hero Hub (`Utilitas Browser Lokal & Live API`), penegasan *Live API Data Flow Notice* pada UI `dns-ssl-checker.php` & `ai-pr-kol-dss.php`, pembaruan Bagian 3 `privacy-policy.php` + `about.php` (mencakup Tool #8 & `Live API`), standarisasi seluruh CTA (`Usulkan Tool` / `Request Tool`), CTA primer `Jelajahi Semua Tool` di Hero Hub, serta sinkronisasi HTML attribute `hidden`/`aria-hidden` pada `#tkt-favorites-section` & `#tkt-recent-section` di `hub.php`/`core.js`. | Siap Upload via Manifest (`v1.1.0 + v1.1.1`) |
| 2026-12-09 | `2c5e45a` (**Docs & Intake SOP**) | Penambahan permanen **[TOOL_BUILDER_GUIDE.md](./TOOL_BUILDER_GUIDE.md)** (*Tool Builder Manifest*), **[GITHUB_INTAKE_SOP.md](./GITHUB_INTAKE_SOP.md)** (SOP pengecekan & porting link GitHub kontributor), scanner otomatis **[scripts/intake-audit.php](./scripts/intake-audit.php)**, serta pembaruan indeks di `README.md` & `AGENTS.md`. | Internal Docs & Dev Tooling (Tidak perlu upload prod — `.md` & `scripts/` dikecualikan) |
| 2026-12-15 | `5639297` (**v1.2.0** — Tool #9: Queue Simulator) | Audit, porting, & hardening karya kontributor `queuepunyanuel` menjadi Tool #9 (`transaction-queue-simulator`, kategori `developer-text`, `/id/simulasi-antrean-transaksi/` ↔ `/en/transaction-queue-simulator/`): sistem antrean transaksi online FIFO maks 3 slot aktif (`api/queue.php` dengan PHP 8.3 `flock()` runtime state di `data/queue_state.json` otomatis, timer 120s, heartbeat 25s, Same-Origin, HMAC token, payload cap `64 KB`, anti-XSS `textContent`-strict di `transaction-queue-simulator.js`, SQLite3 rate limit ramah demo 4-tab, & boks transparansi Live API + update `privacy-policy.php`). Rebuild CSS & `sitemap.xml` (40 URL). | Live / Siap di Manifest |
| 2026-12-15 | **v1.3.0** (Tool #10 & #11: Co-Working Desk Queue + Group Ticket Queue) | Audit, porting, & hardening 2 proyek tim (`coworking-queuepunyaclau` → Tool #10 `coworking-seat-queue`, & `Web_Tech1_SistemAntrianpunyaivandi` → Tool #11 `group-ticket-queue`): bebas `.innerHTML` XSS, penghapusan `session_start()` `/tmp`, validasi nama/HTML, pembatasan backend maks 3 orang & atomic `flock()` runtime JSON di `teknotools/data/` (`coworking_queue.json` & `group_queue.json`), Same-Origin, HMAC CSRF, SQLite3 rate limiting, update `privacy-policy.php`, rebuild CSS, & `sitemap.xml` (44 URL). | Siap Upload via Deployment Manifest |

---

## 2. Log Detail Implementasi & Thought Process (`v1.0.0`)

### 2026-12-15 — v1.3.0: Tool #10 (`coworking-seat-queue`) & Tool #11 (`group-ticket-queue`)
- **Konteks Audit & Porting:** Memporting `coworking-queuepunyaclau` dan `Web_Tech1_SistemAntrianpunyaivandi` sesuai SOP `GITHUB_INTAKE_SOP.md` (1 folder = 1 tool mandiri di TeknoTools):
  1. **Tool #10 (`coworking-seat-queue`, `developer-text`, `/id/antrean-booking-meja-coworking/` ↔ `/en/coworking-desk-booking-queue/`):** Menghilangkan celah Stored XSS `.innerHTML =` pada nama meja/peserta, menghapus `session_start()` (`/tmp` cPanel hazard) ke per-tab `sessionStorage`, memindahkan `state.json` ke runtime `teknotools/data/coworking_queue.json` (`403` protected), menambahkan `tkt_is_same_origin_request()`, HMAC token, validasi desk ID `1..10`, penolakan HTTP `409` untuk waiting user, serta rate limit `240/menit` untuk heartbeat multi-tab.
  2. **Tool #11 (`group-ticket-queue`, `marketing-qr`, `/id/antrean-tiket-kelompok/` ↔ `/en/group-ticket-queue/`):** Mengganti sisa `.innerHTML =` di tabel ke DOM strict `textContent`, menegakkan validasi otoritatif `1..3` peserta/transaksi di server PHP (`422`), sanitasi nama & cap antrean maks `100` entri runtime (`teknotools/data/group_queue.json`), Same-Origin, HMAC CSRF, serta membungkus tabel agar mulus di layar `360x640`.
- **Verifikasi QA (`2026-12-15` pasca-edit terakhir):** `php -l` (**66/66 PASS**), `check-php83-compat.php` (**65/65 PASS**), `node --check` (**15/15 PASS**), `audit-seo.php` (**44/44 URL + `404.php` + `sitemap.xml` PASS**), `tests/unit/test_backend.php` (**55/55 PASS** termasuk uji Co-Working & Group Queue), dan `tests/e2e/run_e2e.mjs` (**259/259 PASS, 0 FAIL** across `360x640`, `768x1024`, `1440x900`).

### 2026-12-15 — v1.2.0: Tool #9 Simulasi Antrean Transaksi FIFO (`transaction-queue-simulator`, Porting `queuepunyanuel`)
- **Konteks Audit & Porting:** Karya tim `queuepunyanuel` diaudit memakai `scripts/intake-audit.php` (`0 CRITICAL`, `1 HIGH`: penggunaan `.innerHTML =` di `app.js`). Sebelum masuk TeknoTools, sistem di-port ke kontrak bilingual TeknoTools serta di-hardening dari sisi keamanan & operasional shared hosting:
  1. **Zero `innerHTML` & Zero Static `data/` Upload:** `assets/js/tools/transaction-queue-simulator.js` membangun seluruh DOM slot aktif, daftar antrean FIFO, dan riwayat selesai murni dengan `document.createElement` + `textContent`. Backend `api/queue.php` menginisialisasi `teknotools/data/queue_state.json` secara otomatis di runtime menggunakan `flock(LOCK_EX)` sehingga `teknotools/data/` di server produksi tetap aman dikecualikan.
  2. **Hardening Endpoint `api/queue.php`:** Menambahkan `tkt_is_same_origin_request()`, HMAC signed action token `tkt_verify_action_token()`, batas payload `64 KB` (`413`), batas antrean tunggu maks `100` peserta, sanitasi `strip_tags()` & kontrol panjang UTF-8 (`name <= 40`, `item <= 80`), blokir `complete` dari peserta waiting (`409`), penghapusan leak `$e->getMessage()`, dan rate limiting SQLite3 yang tetap memberi headroom `240 status/menit` agar demo 4–8 tab bersamaan tidak terblokir `429`.
  3. **Transparansi & Trust (`v1.1.1` Parity):** Dilengkapi *Live API Notice* pada `views/tools/transaction-queue-simulator.php` serta pencatatan pada `views/pages/trust/privacy-policy.php` Bagian 3.
- **Verifikasi QA (`2026-12-15` pasca-edit akhir):** `php -l` (**60/60 PASS**), `check-php83-compat.php` (**59/59 PASS**), `node --check` (**13/13 PASS**), `audit-seo.php` (**40/40 URL + `404.php` + `sitemap.xml` PASS**), `tests/unit/test_backend.php` (**45/45 PASS** termasuk 6 skenario konkurensi/FIFO/keamanan `api/queue.php`), dan `tests/e2e/run_e2e.mjs` (**209/209 PASS, 0 FAIL** across `360x640`, `768x1024`, `1440x900`).

### 2026-12-09 — v1.1.1: Audit Trust/Privacy Transparency, Standarisasi CTA, & Polish UX Hub
- **Konteks Audit Eksternal:** Hasil audit menyoroti kontradiksi klaim global *"100% Tanpa Upload Server"* dengan hadirnya 2 tool `hybrid_api` (`dns-ssl-checker` & `ai-pr-kol-dss`), perbedaan 3 label CTA Request Tool, kelengkapan pengungkapan Tool #8 di `privacy-policy.php`, belum adanya CTA katalog di Hero Hub, serta `section` Favorit/Recent yang mengandalkan CSS `class="hidden"` semata.
- **Perubahan Terukur:**
  1. Memperbarui copy Hub di `config/i18n.php` & `config/tools.php` (badge `Utilitas Browser Lokal & Live API`, label seragam `Live API` serta CTA `Usulkan Tool` / `Request Tool` di navbar, hero, footer, `about.php`, `contact.php`, & `404.php`).
  2. Menambahkan boks *Transparansi Live API* langsung di UI `views/tools/dns-ssl-checker.php` & `views/tools/ai-pr-kol-dss.php` (dengan link langsung ke Kebijakan Privasi), serta memperbarui `views/pages/trust/privacy-policy.php` & `about.php` (ID/EN) agar merinci alur data Cloud Run + Gemini AI pada Tool #8.
  3. Menambahkan tombol primer `Jelajahi Semua Tool` / `Explore All Tools` pada `views/pages/hub.php` serta menyinkronkan atribut HTML `hidden` + `aria-hidden` di `hub.php` dan `assets/js/core.js`.
  4. Rebuild `assets/css/app.min.css` dan perluas asersi `tests/e2e/run_e2e.mjs` untuk atribut `hidden`/`aria-hidden`.
- **Verifikasi QA (`2026-12-09` pasca-edit kode):** `php -l` (**57/57 PASS**), `check-php83-compat.php` (**56/56 PASS**), `node --check` (**12/12 PASS**), `audit-seo.php` (**38/38 PASS**), `tests/unit/test_backend.php` (**39/39 PASS**), dan `tests/e2e/run_e2e.mjs` (**184/184 PASS, 0 FAIL**).

### 2026-12-09 — v1.1.0: Tool #8 AI PR & KOL Strategist (`ai-pr-kol-dss`, Mode `hybrid_api`)
- **Konteks Integrasi:** Mengikuti *Tool Builder Manifest* ke kategori `marketing-qr` (`Bisnis & QR Code`) tanpa mengubah `.htaccess`, `router.php`, `includes/*`, `views/layouts/*`, `views/pages/*`, maupun zona lain. Karena mesin scraping multi-sumber ID, XGBoost rate-card, RAG SCCT, dan Google Gemini AI berjalan di backend Python Google Cloud Run (`asia-southeast2`) yang diproteksi header `X-DSS-Backend-Key`, frontend browser dilarang menyimpan secret sehingga wajib memakai pola **`hybrid_api`** via micro-API PHP 8.3 (`api/pr-kol-dss.php`), serupa dengan Tool #6 (`api/dns-ssl.php`).
- **Arsitektur Keamanan & Kompatibilitas:**
  1. `config/dss_secrets.example.php` (committed template) + `config/dss_secrets.php` (gitignored lewat `config/*secrets*.php` dan diblokir HTTP `403` oleh `.htaccess` serta terverifikasi langsung `403`).
  2. `api/pr-kol-dss.php` menegakkan `tkt_is_same_origin_request()`, verifikasi signed HMAC action token `tkt_verify_action_token()`, dual rate limit SQLite3 (`8/15m` & `20/hr` untuk `audit`; `40/m` untuk `simulate`; `20/10m` untuk `export`), validasi allowlist rute Cloud Run, `CURLOPT_FOLLOWLOCATION => false`, dan `CURLOPT_SSL_VERIFYPEER => true` (dengan helper `CURLOPT_CAINFO` khusus lokal dev Windows bila `curl.cainfo` kosong).
  3. Seluruh DOM di `assets/js/tools/ai-pr-kol-dss.js` dibangun murni dengan `document.createElement` + `textContent` (0 `innerHTML`, 0 `eval`, 0 CDN, 0 emoji). Menggunakan toggle button terakses (`aria-expanded`) agar elemen `<details>` tetap sinkron 1:1 dengan 4 item FAQPage (`DOM=4 == JSON-LD=4`).
- **Verifikasi QA Penuh (`2026-12-09` pasca review & hardening Lead Dev):**
  - Review & hardening Lead Dev (`api/pr-kol-dss.php`, `views/tools/ai-pr-kol-dss.php`, `assets/js/tools/ai-pr-kol-dss.js`): penambahan validasi host URL upstream, guard array `detail` FastAPI 422 (bebas *Array to string conversion*), batas payload HTTP `1 MB` (`413`), guard empty preset & safe JSON parsing di UI, serta penyesuaian copy ekspor B2B.
  - `php -l` seluruh file PHP & `scripts/check-php83-compat.php`: **56/56 PASS** (0 pelanggaran PHP 8.4/8.5).
  - `node --check` seluruh `.js`/`.mjs`: **PASS**.
  - `scripts/audit-seo.php`: **38/38 URL publik bilingual + `404.php` + `sitemap.xml` PASS** (`title <= 60`, `description 120..158`, `1` `<h1>`, FAQ 1:1 `4 == 4`).
  - `tests/unit/test_backend.php`: **39/39 PASS** (termasuk 8 kasus uji gateway `api/pr-kol-dss.php`: validasi input/XSS/Gemini key, mock preset & upstream 422 array `detail`, HMAC 403, dan rate limit 429).
  - `tests/e2e/run_e2e.mjs` (Chrome CDP `360x640`, `768x1024`, `1440x900`, 14 rute termasuk `/id/strategi-pr-kol-ai/` & `/en/ai-pr-kol-strategist/`, `config/dss_secrets*.php` `403`, serta uji mode/validasi/GTM Tool #8): **184/184 PASS, 0 FAIL**.
  - Catatan handoff developer sebelumnya: uji live end-to-end dengan Cloud Run Jakarta (`'tolak angin'`, preset `'ecommerce_logistics'`, Custom VoC, budget slider `Rp 150,000,000`, & anti-dummy `404`) telah dijalankan saat penyerahan (**54/54 PASS**).

### 2026-12-08 — v1.0.1: Cross-Portal Company Profile Link & Perbaikan Kosmetik Double-Escape Live
- **Pemicu:** Catatan QA Live `v1.0.0` mendeteksi 2 kosmetik *double-escape* (`&amp;` pada H1 `Cek Record DNS &amp; Sertifikat SSL Domain` dan `&lt;->` pada item seeded Request Board `Konverter YAML &lt;-> JSON & JWT Decoder`), serta persetujuan final untuk menambahkan tautan `TeknoTools` ke menu `Lainnya` Company Profile (`0219757`).
- **Solusi:**
  1. Menghapus entity `&amp;` mentah pada seluruh string H1 yang dilewatkan melalui `tkt_e()` di `config/content/{dns-ssl-checker,json-formatter,password-hash-generator,qr-whatsapp-generator}.php` dan `views/pages/trust/{privacy-policy,terms,contact}.php`.
  2. Mengganti judul seed awal menjadi `Konverter YAML ke JSON & JWT Decoder` di `includes/storage.php` plus migrasi SQLite idempoten (`seed_cleanup_v101`) agar database live terbarukan aman tanpa menimpa `/public_html/teknotools/data/`.
  3. Menambahkan aturan pengecekan anti-*double-escape* pada `<h1>` di `scripts/audit-seo.php`.
- **Verifikasi Lintas-Zona (Setelah Edit Terakhir):**
  - `php -l` seluruh PHP (Root `teknotama_api.php` + `marketing/` + `teknotools/`): **63/63 PASS** (kompatibel root `PHP 7.2.34` & subfolder `PHP 8.3.37`).
  - `node --check` seluruh JS/MJS (Root + `marketing/assets/app.js` + `teknotools/`): **PASS**.
  - `scripts/check-php83-compat.php` (**50/50 PASS**) & pengecekan PHP 8.3 `marketing/` (**10/10 PASS**).
  - `scripts/audit-seo.php`: **36/36 URL + 404 + sitemap.xml PASS** (0 *double-escape* `<h1>`).
  - `tests/unit/test_backend.php`: **31/31 PASS**.
  - `tests/e2e/run_e2e.mjs` (Chrome CDP `360x640`, `768x1024`, `1440x900`): **157/157 PASS**.
  - Company Profile Cross-Viewport QA (10 halaman × 5 viewport `360x640` s.d. `1440x900`): **222/222 PASS** (dari commit `0219757`).

### 2026-12-08 — v1.0.0: Core Shell Bilingual, 7 Tool Perdana, Fitur Hub, & Audit Lengkap
- **Keputusan & Pendekatan Utama:**
  1. **Search-Intent Localized Slugs & Subpath Bilingual (`/id/` ↔ `/en/`):** Mengadopsi pola kompetitor profitabel (Smallpdf, iLoveIMG, iLovePDF, PDF24) dengan slug pendek berbasis pencarian nyata (`/id/kompres-gambar/`, `/id/gabung-pisah-pdf/`, `/id/json-formatter/`, `/id/cek-dns-ssl/`), redirect `301` `/teknotools/` → `/teknotools/id/` (mempertahankan `?ref=teknotamacom`), dan `hreflang="x-default"` mengarah ke `/en/`.
  2. **Self-Hosted Lazy-Loaded Vendors (`assets/vendor/`):** Library berat (`pdf-lib.min.js`, `jspdf.umd.min.js`, dan `qrcode.min.js` hasil bundle ESBuild lokal) di-host mandiri agar bebas gangguan CDN eksternal, dihapus tag `sourceMappingURL`-nya agar tidak memicu 404 pada DevTools, dan hanya disisipkan pada halaman tool terkait.
  3. **SQLite3 CloudLinux-Safe (`DELETE` Journal Mode Default):** Karena server produksi berjalan di CloudLinux CageFS + LiteSpeed (`ea-php83`), `includes/storage.php` memakai `PRAGMA journal_mode = DELETE;` + `PRAGMA busy_timeout = 5000;` sebagai default stabil (menghindari risiko *shared memory* `-shm` di CageFS/NFS) dengan opsi fallback otomatis bila `WAL` diaktifkan kelak. Proteksi `.htaccess` diperluas hingga mencakup file pendamping `-wal`, `-shm`, dan `-journal`.
  4. **Disiplin PHP 8.3-Strict (Lokal `8.5.5` vs Live `8.3.37`):** Menulis seluruh backend tanpa fitur khusus PHP 8.4/8.5 serta membangun scanner `scripts/check-php83-compat.php` berbasis `token_get_all()`.
  5. **Anti-Low-Value Content & AdSense-Ready:** Setiap tool memiliki 3 langkah penggunaan, jaminan privasi teknis spesifik, 2 studi kasus nyata, dan 3–4 FAQ unik yang dibangkitkan dari sumber array tunggal (`config/content/<id>.php`) agar 100% sinkron antara HTML accordion dan JSON-LD `FAQPage`. Komponen `AdSlot` diuji dalam mode `false` (0 markup kosong) maupun simulasi `true` (`min-height` anti-CLS + `my-7`).
- **Verifikasi Terukur (`2026-12-08` setelah seluruh edit kode selesai):**
  - `php -l` seluruh berkas `.php` di `teknotools/`: **51/51 PASS**.
  - `scripts/check-php83-compat.php`: **50/50 file aplikasi PASS** (0 pelanggaran PHP 8.4/8.5).
  - `node --check` seluruh `.js` & `.mjs`: **10/10 PASS**.
  - `scripts/audit-seo.php`: **36/36 URL publik bilingual + `404.php` + `sitemap.xml` PASS** (`title <= 60`, `description 120–158`, `1` `<h1>`, canonical & `hreflang` timbal balik, JSON-LD `@graph` + FAQ 1:1 sync).
  - Simulasi `ADS_ENABLED = true`: **`AD_SLOT_SIM_PASS`** (`min-h-[260px]` & `my-7` terverifikasi).
  - `tests/unit/test_backend.php`: **31/31 PASS** (normalisasi domain, blokir IP privat/CGNAT/metadata/`::ffff:*`, dual-window rate limit 429, HMAC token time-trap & anti-tamper, honeypot, anti-URL/XSS, create + vote toggle + kuota 3 req/hari).
  - `tests/e2e/run_e2e.mjs` (Chrome Headless CDP terisolasi pada `360x640`, `768x1024`, `1440x900`): **157/157 PASS** (0 horizontal overflow di seluruh 12 rute × 3 viewport, 0 console/JS error, 0 broken local HTTP >= 400, 301 preserve `?ref=`, 403 `config/` & `data/`, 404 `noindex`, serta uji fungsional interaktif seluruh 7 tool + `Ctrl+K` + Pin Favorite + Request/Voting Board).

---

## 3. Catatan Troubleshooting & Lessons Learned

| # | Temuan Saat Pengembangan / QA | Akar Masalah | Solusi Permanen |
| :-: | :--- | :--- | :--- |
| 1 | **`<FilesMatch "router\.php$">` di `.htaccess` dapat memblokir rewrite internal** | Apache/LiteSpeed mengevaluasi `<FilesMatch>` pada target hasil rewrite internal sehingga `/id/*` bisa terkena HTTP `403`. | Memindahkan proteksi akses langsung `router.php` ke kondisi `THE_REQUEST` pada `mod_rewrite` + guard `REQUEST_URI` di dalam `router.php`. |
| 2 | **Ekstensi `pdo_sqlite` / `intl` / `gd` tidak aktif default di `php.ini` CLI Windows lokal** | Konfigurasi PHP 8.5.5 Windows lokal belum memuat DLL ekstensi yang di server cPanel `ea-php83` sudah aktif. | Menjalankan CLI QA dengan `-d extension_dir=...` dan melengkapi fallback defensif `function_exists('idn_to_ascii')` di `api/dns-ssl.php`. |
| 3 | **Paket npm `qrcode` tidak menyediakan bundle browser UMD siap pakai** | `qrcode@1.5.4` hanya menyediakan skrip CommonJS/Node di folder `lib/`. | Mem-bundle `node_modules/qrcode/lib/browser.js` via `esbuild` lokal menjadi `assets/vendor/qrcode.min.js` (`24.3 KB`) sekaligus menghapus komentar `sourceMappingURL` pada `pdf-lib` & `jspdf` agar bebas error 404 `.map`. |
| 4 | **Deskripsi `en/request-tool` awalnya terlalu pendek (93 karakter)** | Terdeteksi otomatis oleh `scripts/audit-seo.php` saat memeriksa ambang batas 120–158 karakter. | Memperluas copy `req_seo_desc` di `config/i18n.php` agar optimal untuk snippet SERP tanpa pemotongan. |
| 5 | **Pencarian `'pdf'` di Hub Quick Search mengembalikan 2 item, bukan 1** | *Simple Invoice Generator* juga mengandung kata `PDF` pada taglinenya, sehingga validasi awal E2E gagal mengasumsikan tepat 1 hasil untuk kueri `'pdf'`. | Memperjelas asersi E2E memakai kueri `'json'` (unik 1 hasil) dan memverifikasi state modal + `localStorage` favorit secara menyeluruh. |
