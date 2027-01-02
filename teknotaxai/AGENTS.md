# AGENTS.md — Panduan Kerja & Spesifikasi Server untuk AI Agent Developer (`/teknotaxai/`)

> **Lokasi Proyek:** `C:\Users\Farrel\Documents\magangteknotama\teknotaxai\` (branch `main`)
> **Alamat Production Target:** `https://teknotama.com/teknotaxai/` (direktori server: `/public_html/teknotaxai/`)
> **Tujuan Layanan:** Asisten & portal publik **AI Spesialis Perpajakan Indonesia** milik **PT Teknotama Prakarsa Mulia** (SEO-ready, `index, follow`).
> **Panduan Induk Repo:** Baca juga [`../AGENTS.md`](../AGENTS.md) untuk aturan lintas-zona `teknotama.com`.

Dokumen ini berisi **profil server production yang sebenarnya, kapabilitas, limitasi keras, aturan keamanan AI/Pajak, dan SOP wajib** agar setiap AI Agent Developer langsung paham apa yang bisa dan tidak bisa dibangun di `/teknotaxai/`.

---

## 1. Ini Server Apa? (Spesifikasi Hosting & Runtime Production Riil)

`teknotama.com` berjalan di **Shared Hosting cPanel (IDwebhost)** — **BUKAN VPS, Cloud Run, atau container Docker**.

| Komponen | Spesifikasi Aktual Server (`11 Des 2026`) | Dampak ke Pengembangan `/teknotaxai/` |
| :--- | :--- | :--- |
| **OS & Host** | CloudLinux EL8 (`baciro.idweb.host`, `x86_64`) | Lingkungan shared hosting multi-tenant terisolasi LVE. |
| **Web Server** | **LiteSpeed** (`lsapi V8.4`) + HTTP/3 (`h3=":443"`) | Sangat cepat untuk frontend statis & PHP; mendukung `.htaccess` (`mod_rewrite`, `mod_headers`, `mod_expires`, `mod_deflate`, `Options -Indexes`). |
| **PHP Runtime** | **Server Live: PHP `8.3.37` (`ea-php83`)**<br>*(Perhatian: CLI Windows lokal memakai **PHP `8.5.5`**)* | Folder `teknotaxai/` sudah dikunci ke `ea-php83` lewat `teknotaxai/.htaccess` (kebal bila cPanel me-revert `.htaccess` root ke `ea-php72`). **DILARANG memakai sintaks/fungsi khusus PHP `8.4`/`8.5`!** |
| **Ekstensi PHP Aktif** | `cURL`, `OpenSSL`, `PDO` (`pdo_mysql`, `mysqli`, `pdo_sqlite`, `sqlite3`), `mbstring`, `gd`, `zip`, `json`, `intl`, `fileinfo`, `sodium`, `opcache`, `bcmath`, XML, `mail()` | Lengkap untuk AI gateway PHP server-side (`cURL` TLS), basis pengetahuan/SQLite (`PRAGMA journal_mode = DELETE`), & rate limiter IP-hash. |
| **Transfer File / Deploy** | **FTPS (`Pure-FTPd TLS`, port 21, maks `8` koneksi paralel per IP)** | **Scope FTPS dikunci hanya di `/public_html/`.** `git push` ke `main` **TIDAK otomatis deploy** ke server — upload dilakukan **Ops Agent** lewat **Deployment Manifest**. |
| **Header Root Turunan** | 301 HTTPS non-`www`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin` | URL kanonik otomatis `https://teknotama.com/teknotaxai/...` dan caching `.css`/`.js` berlaku **`7 days`** (gambar `30 days`, `.html` `0 seconds`). |

---

## 2. Stack yang DIDUKUNG vs Limitasi Keras

### A. Stack yang Didukung
1. **Frontend (`HTML5 + Pre-compiled Tailwind CSS + Vanilla ES6 JS` / Static Build lokal):**
   - Build CSS/JS lokal (`npm run build:css` -> `assets/css/app.min.css`); JANGAN sertakan `node_modules/` atau `src/` ke Deployment Manifest.
2. **Backend AI Proxy PHP `8.3.37` (`api/...php`) + SQLite3 (`data/*.sqlite3`) / JSON Knowledge Base:**
   - **Pola Wajib untuk Chat/AI:** Frontend memanggil endpoint *same-origin* di `/teknotaxai/api/...` -> PHP server-side memvalidasi **Same-Origin**, **stateless HMAC CSRF token**, **validasi panjang payload**, & **rate limit SQLite3** (mengikuti pola [`../teknotools/api/pr-kol-dss.php`](../teknotools/api/pr-kol-dss.php) dan [`../marketing/includes/ai_proxy.php`](../marketing/includes/ai_proxy.php)) -> PHP memanggil API LLM (Groq/Gemini/OpenRouter) atau backend eksternal (misal Cloud Run/RAG bila ada) via `cURL` TLS.
   - Catatan CloudLinux CageFS: bila memakai SQLite3, gunakan default **`PRAGMA journal_mode = DELETE`**.

### B. Limitasi Keras (TIDAK Akan Jalan di Server Production)
1. **TIDAK ADA runtime aplikasi persisten (Node / Python / Vector DB Lokal):**
   - Server cPanel **TIDAK menjalankan** `node server.js` / `next start` / Express, Python (FastAPI/Uvicorn/LangChain/Flask/Django), Go/Rust binary, Chroma/Qdrant/Milvus server, Docker, Redis, atau WebSocket server persisten!
   - Bila membutuhkan *RAG / embeddings* perpajakan Indonesia: gunakan *curated JSON/SQLite full-text / keyword-topic retrieval (FTS5 / PHP matcher)* di PHP + system prompt terstruktur, ATAU backend RAG eksternal (seperti Cloud Run) di balik gateway PHP terproteksi + `config/*secrets*.php`.
2. **TIDAK ADA auto-deploy dari `git push main`:** Kode baru baru live setelah dikirim via **Deployment Manifest** ke Ops Agent.
3. **Browser Cache `7 days` untuk `.css`/`.js`:** Setiap perubahan `.css`/`.js` WAJIB memakai cache-buster (`?v=YYYYMMDD` atau `md5_file()` content-hash).
4. **Masa Hidup Session PHP `/tmp` cPanel = 24 Menit:** Untuk micro-API publik, utamakan **stateless signed HMAC token** (tanpa `session_start()` di `/tmp`).

---

## 3. Aturan Khusus TeknoTax AI (`/teknotaxai/`) & SOP Developer

1. **Keamanan API Key, Secrets, & Privasi Wajib Pajak:**
   - **DILARANG KERAS** menaruh API key LLM/RAG di kode JavaScript browser atau meng-commit file rahasia ke Git (`teknotaxai/.gitignore` sudah memblokir `.env*`, `data/`, `config/*secrets*.php`, `*.sqlite3*`).
   - Klarifikasi kepada user/mentor sebelum coding: apakah memakai rantai key LLM yang sudah ada di server (`/public_html/teknotama_secrets.php` dengan failover + PII masking) atau membuat file config rahasia baru (`/public_html/teknotaxai/config/secrets.php` dari `*.example.php`).
   - Terapkan **PII Masking / Peringatan Privasi** (hindari mengirim data NPWP 15/16 digit, NIK, atau nama lengkap pribadi ke LLM tanpa disamarkan) dan jangan menyimpan permanen riwayat pertanyaan wajib pajak sensitif di server.
2. **Kualitas Domain Pajak Indonesia & Disclaimer Wajib:**
   - Rancang prompt & basis referensi yang fokus pada perpajakan Indonesia (misal KUP, PPh 21 TER / 23 / 25 / 29 / PPh Final PP 55/2022 UMKM, PPN & faktur pajak, **Coretax**, sanksi & pelaporan SPT) lengkap dengan penyebutan dasar aturan / tahun peraturan bila relevan serta **fallback aman** bila kuota AI habis.
   - **WAJIB menampilkan disclaimer jelas** di UI bahwa jawaban AI bersifat referensi edukatif & simulasi bantu — **bukan** nasihat hukum/konsultan pajak resmi atau pengganti keputusan Direktorat Jenderal Pajak (DJP) / Konsultan Pajak berizin.
3. **Standar SEO Publik (`index, follow`) & Analytics:**
   - Halaman utama & panduan/kalkulator/topik pajak publik bersifat **`index, follow`** dengan canonical self-referencing `https://teknotama.com/teknotaxai/...`, `<title> <= 60` karakter, `<meta name="description"> <= 160` karakter, tepat `1` tag `<h1>` per halaman, halaman `Privacy Policy`, `Terms`, & `About` (transparansi pemrosesan AI/API), serta `404` & endpoint `/api/*.php` berstatus `X-Robots-Tag: noindex, nofollow`.
   - Gunakan container GTM publik **`GTM-K8MSKHH7`** (**DILARANG** memakai `GTM-NK99NBN3` milik `/marketing/`).
   - Jangan membuat `ads.txt` di `teknotaxai/`; jangan kanibalisasi keyword B2B `kalkulator-boq-it.html`; gunakan **`teknotaxai/sitemap.xml`** terpisah (pendaftaran di `../robots.txt` & cross-portal link dilakukan terpisah saat v1.0.0 siap atas persetujuan user).
4. **Isolasi Zona & Gate Kualitas Wajib:**
   - **DILARANG menyentuh/menimpa:** `teknotama_secrets.php`, `testimonials_data.json`, `ads.txt` (`117 B` live dual-publisher), `marketing/data/*`, `marketing/config/portal_config.php`, `teknotools/data/*`, `teknotools/config/dss_secrets.php`, `/games/`, `/ai/`, serta folder legacy.
   - Sebelum menyerahkan **Deployment Manifest**, wajib lulus `php -l`, audit PHP `8.3.37` (bebas sintaks `8.4`/`8.5` dari CLI lokal `8.5.5`), `node --check`, uji API/rate-limit/XSS/HMAC, uji responsif **`360x640`**, **`768x1024`**, **`1440x900`**, serta update `teknotaxai/IMPLEMENTATION_PLAN.md`, `teknotaxai/LOGS.md`, & `teknotaxai/README.md` (semua `*.md` masuk `[EXCLUDED_FILES]`).

---

## 4. Status Pra-Rilis `v1.2.0` & Backlog Remediasi Audit IEEE 1028 (`/teknotaxai/`)

- **Benchmark Arsitektur & Mode Pra-Rilis Aktif:** Pada Audit `IEEE-1028-SAR-TKT-2026-001`, `/teknotaxai/` ditetapkan sebagai *Gold-Standard Reference Architecture* (`92,90/100`, `0` temuan P0). Sejak rilis `v1.2.0` (`ab03a6d`), portal dikunci sementara ke **`noindex, nofollow, noarchive`** (`'seo_public_indexing' => false` di `config/app.php` + header `.htaccess`) dengan kuota `5 chat/hari` dan **2 PDF Dossier Verifikasi** selama proses penandatanganan Mitra Konsultan Pajak Bersertifikat (**BKP**).
- Sebelum mengubah kode atau membuka saklar indexing publik, **WAJIB membaca Bagian 5 di [`IMPLEMENTATION_PLAN.md`](./IMPLEMENTATION_PLAN.md)** (*Backlog Remediasi Audit IEEE 1028 — Zona E*) yang merinci:
  1. **`MIN-09 [P2]`** — Pembatasan parameter `length` langsung pada `file_get_contents('php://input', false, null, 0, $maxBytes + 1)` di `api/chat.php`, `api/consultation.php`, dan `api/simulate.php`.
  2. **`MAJ-10 [P1]` (`CFM-05`) & `MIN-05 [P2]`** — Prosedur penutupan label `[NEEDS_TAX_EXPERT_VERIFICATION]` pada `knowledge/regulations.json:219` dan pembukaan `seo_public_indexing => true` setelah lembar pengesahan BKP ditandatangani.
- **JANGAN** menyentuh `/games/` (sudah diserahkan ke tim developer game eksternal) atau sub-portal lainnya.
