# AGENTS.md — Panduan Kerja & Spesifikasi Server untuk AI Agent Developer (`/teknotools/`)

> **Lokasi Proyek:** `C:\Users\Farrel\Documents\magangteknotama\teknotools\` (branch `main`)
> **Alamat Production Target:** `https://teknotama.com/teknotools/` (direktori server: `/public_html/teknotools/`)
> **Panduan Induk Repo:** Baca juga [`../AGENTS.md`](../AGENTS.md) untuk aturan lintas-zona `teknotama.com`.

Dokumen ini berisi **profil server production yang sebenarnya, kapabilitas, limitasi keras, dan SOP wajib** agar setiap AI Agent Developer langsung paham apa yang bisa dan tidak bisa dibangun di `/teknotools/`.

---

## 1. Ini Server Apa? (Spesifikasi Hosting & Runtime Production Riil)

`teknotama.com` berjalan di **Shared Hosting cPanel (IDwebhost)** — **BUKAN VPS, Cloud Run, atau container Docker**.

| Komponen | Spesifikasi Aktual Server (`8 Des 2026`) | Dampak ke Pengembangan `/teknotools/` |
| :--- | :--- | :--- |
| **OS & Host** | CloudLinux EL8 (`baciro.idweb.host`, `x86_64`) | Lingkungan shared hosting multi-tenant terisolasi LVE. |
| **Web Server** | **LiteSpeed** (`lsapi V8.4`) + HTTP/3 (`h3=":443"`) | Sangat cepat untuk file statis & PHP; mendukung `.htaccess` (`mod_rewrite`, `mod_headers`, `mod_expires`, `mod_deflate`, `Options -Indexes`). |
| **PHP Runtime** | **PHP `8.3.37` (`ea-php83`)** | Folder `teknotools/` sudah dikunci ke `ea-php83` lewat `teknotools/.htaccess` (kebal bila cPanel/AutoSSL me-revert `.htaccess` root ke `ea-php72` / `7.2.34`). |
| **Ekstensi PHP Aktif** | `cURL`, `OpenSSL`, `PDO`, `pdo_mysql`, `mysqli`, `pdo_sqlite`, `sqlite3`, `mbstring`, `gd`, `zip`, `json`, `intl`, `fileinfo`, `exif`, `sodium`, `opcache`, `bcmath`, `ftp`, `sockets`, XML, `mail()` | Lengkap untuk REST proxy, manipulasi gambar/ZIP, validasi MIME, crypto/password hash, & SQLite/JSON/MySQL. |
| **Transfer File / Deploy** | **FTPS (`Pure-FTPd TLS`, port 21, maks 8 koneksi paralel)** | **Scope FTPS dikunci hanya di `/public_html/`.** `git push origin main` **TIDAK otomatis deploy** ke server — upload dilakukan oleh **Ops Agent** berdasarkan **Deployment Manifest**. |
| **Header Root Turunan** | HTTPS non-`www` 301 redirect, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin` | Subfolder `/teknotools/` otomatis memakai HTTPS `https://teknotama.com/teknotools/` tanpa perlu aturan redirect `www`/HTTPS ulang. |

---

## 2. Stack yang BISA vs TIDAK BISA Dipakai (Limitasi Keras!)

### A. Stack yang DIDUKUNG & Direkomendasikan
1. **Static Frontend Murni (`HTML5 + CSS/Tailwind CDN + Vanilla JS ES6+`):**
   - Paling ringan (0% beban backend, 0% risiko kompatibilitas PHP) untuk tool kalkulator, konverter, generator klien-side, atau utilitas UI interaktif.
2. **Framework Frontend Modern yang Di-Export Menjadi File Statis (`Next.js output: 'export'`, `Vite build`, `Astro static`):**
   - Proses `npm install` & `npm run build` dijalankan **di komputer lokal saja**.
   - Hanya hasil static output (`index.html`, aset JS/CSS) yang masuk ke `teknotools/` (jangan sertakan `node_modules/`).
   - Contoh referensi arsitektur di repo ini: [`../games/.htaccess`](../games/.htaccess).
3. **Backend PHP `8.3` (`index.php` / `api.php`) + Storage Tanpa Setup DB (`JSON Atomic` / `SQLite3`) atau MySQL cPanel:**
   - Untuk aplikasi yang butuh proxy API AI, penyimpanan ringan, form, autentikasi, atau ekspor file.
   - Jika pakai JSON, gunakan `flock(..., LOCK_EX)` + penulisan temp-rename atomik di subfolder `data/` (sudah diblokir HTTP `403` oleh `teknotools/.htaccess`).
   - Jika pakai **MySQL/MariaDB**, database & user **harus dibuat manual dulu di cPanel** oleh admin/user (tidak bisa membuat database lewat FTP atau kode repo saja).
   - Contoh referensi arsitektur di repo ini: [`../marketing/`](../marketing/).

### B. Limitasi Keras (DILARANG / TIDAK AKAN JALAN DI SERVER)
1. **TIDAK ADA runtime aplikasi berkelanjutan (daemon/long-running process):**
   - Server production **TIDAK menjalankan** Node.js server (`node server.js`, `npm start`, `next start` SSR, Express/NestJS), Python web process (`uvicorn`, FastAPI, Flask, Django), Go/Rust daemon, Docker, Redis, ataupun WebSocket server persisten.
   - **JANGAN** membuat arsitektur `/teknotools/` yang mengasumsikan `localhost:3000` atau server Node/Python menyala di hosting!
2. **TIDAK ADA auto-deploy dari Git `main`:**
   - Mem-push kode ke GitHub (`origin/main`) **hanya memperbarui repository**, belum membuat `https://teknotama.com/teknotools/` live (kecuali `/games/` yang punya GitHub Actions sinkronisasi khusus).
   - Rilis ke server live WAJIB lewat **Deployment Manifest** ke Ops Agent.
3. **Masa Hidup Session PHP Default `/tmp` cPanel = 24 Menit:**
   - Bila nanti membuat fitur login berbasis `$_SESSION`, **WAJIB mengisolasi `session_save_path` ke `teknotools/data/sessions/`** (dengan `.htaccess` `Require all denied`) + perpanjangan sliding lifetime seperti di `../marketing/includes/auth.php`, agar user tidak ter-logout otomatis tiap 24 menit oleh garbage collector shared `/tmp`.
4. **Browser Caching Asset Statis dari `.htaccess` Root = 7 Hari:**
   - Root `.htaccess` menetapkan `ExpiresByType text/css` & `application/javascript` selama **`7 days`**, gambar **`30 days`**, dan HTML **`0 seconds`**.
   - **Setiap kali mengubah file `.css` atau `.js`, WAJIB naikkan query cache-buster** (`?v=YYYYMMDD...`, misal `app.js?v=20261209`) pada file HTML/PHP yang memanggilnya!
5. **Batas Upload, Rate Limit Email, & Koneksi FTPS:**
   - Fungsi `mail()` cPanel rawan spam/limit bila tanpa throttling; Pure-FTPd hanya mengizinkan **8 koneksi FTPS paralel** per IP (hindari puluhan ribu file build kecil yang tidak perlu).

---

## 3. Apa yang HARUS Dilakukan AI Agent Developer Saat Mulai Mengerjakan `/teknotools/`

### Langkah 1 — Tanya & Klarifikasi Kebutuhan ke Mentor / User Sebelum Menulis Kode Besar
Sebelum mendesain UI, auth, atau skema SEO, pastikan kejelasan 4 poin ini:
1. **Daftar Layanan/Fitur & Target Pengguna:** Utilitas apa saja yang dibangun di TeknoTools?
2. **Sifat Akses (Publik vs Internal):**
   - Jika **Publik (SEO / Pengunjung Umum):** butuh halaman terindeks Google (`index, follow`), meta `<title>` + `<meta name="description">` (`<= 160` karakter), `1` tag `<h1>` per halaman, canonical URL `https://teknotama.com/teknotools/...`, serta keputusan apakah perlu tautan di Company Profile + sitemap terpisah `teknotools/sitemap.xml`.
   - Jika **Internal / Terbatas (Tim / Klien Khusus):** wajib `noindex, nofollow, noarchive` (HTML `<meta>` + `X-Robots-Tag` di `teknotools/.htaccess` + `teknotools/robots.txt`), login aman (BCRYPT/Argon2id + CSRF + `HttpOnly; SameSite=Strict`), dan proteksi folder `data/`.
3. **Kebutuhan Backend / AI / Database:** Cukup statis klien-side, atau butuh backend PHP (JSON/SQLite/MySQL) + proxy API?
4. **Integrasi Analytics / Iklan:** Perlu tag GTM perusahaan (`GTM-K8MSKHH7`), property GTM baru, atau bebas tanpa iklan? *(Jangan mencampur tag internal `GTM-NK99NBN3` milik `marketing/` ke halaman publik!)*.

### Langkah 2 — Kerjakan Terisolasi di `teknotools/` & Jaga Zona Lain
- Tempatkan seluruh kode sumber & aset baru di dalam **`teknotools/`**.
- **DILARANG menyentuh / mengubah / menimpa** tanpa persetujuan eksplisit:
  * `/public_html/teknotama_secrets.php` (kredensial LLM & `cms_admin_key` — jangan dibaca/dicetak/di-commit!)
  * `/public_html/testimonials_data.json`
  * `/public_html/ads.txt` (file live **`117 B`** dengan **2 publisher**: `pub-3146007647541379` & `pub-2185327779136938`, sedangkan di Git hanya `58 B`!)
  * `/public_html/marketing/data/*` & `/public_html/marketing/config/portal_config.php`
  * `/public_html/games/` (dikelola tim TeknoGame + CI) dan `/public_html/ai/`
  * Folder legacy (`img/`, `css/`, `js/`, `fonts/`, `redesign/`, `teknotama.com/`, `cgi-bin/`)
  * `sitemap.xml` B2B root (wajib tetap tepat 10 URL kanonik Company Profile B2B).
- Jika kelak layanan membutuhkan **API key atau rahasia backend**: simpan hanya di server (atau di luar Git lewat `.gitignore`), **DILARANG keras** menaruh API key di JavaScript frontend atau meng-commit file `.env` / secret ke Git.

### Langkah 3 — Standar Kualitas & Checklist Sebelum Commit / Request Deploy
0. **Kepatuhan Tool Builder & Intake Kontributor:**
   - Sebelum membuat atau menerima tool baru, patuhi kontrak pada **[TOOL_BUILDER_GUIDE.md](./TOOL_BUILDER_GUIDE.md)** (`Tool Registry`, bilingual `id`/`en`, `GTM-K8MSKHH7`, SEO JSON-LD, anti-upload server, & format `tool-handoff`).
   - Jika menerima kontribusi via tautan GitHub anggota tim/AI lain, jalankan **SOP Intake** di **[GITHUB_INTAKE_SOP.md](./GITHUB_INTAKE_SOP.md)** serta audit otomatis `php scripts/intake-audit.php <path-to-cloned-repo>` di direktori terisolasi (`%TEMP%`) sebelum mengintegrasikan kode ke `teknotools/`.
1. **PHP Quality & Safety:**
   - Jalankan `php -l` pada seluruh file `.php` di `teknotools/` dan `php scripts/check-php83-compat.php` (nol error/warning pada PHP `8.3.37`, bebas sintaks `8.4`/`8.5`; rapikan validasi input, CSRF, escaping XSS, serta anti-SSRF bila melakukan `curl`).
   - Pastikan seluruh direktori sensitif (`data/`, `config/`, `includes/`, `secrets/`, `views/`) tetap berada di balik proteksi HTTP `403` `teknotools/.htaccess`.
2. **JS & Responsive UI Verification:**
   - Jalankan `node --check` untuk seluruh file `.js`.
   - Verifikasi tampilan di ukuran layar **`360x640`**, **`768x1024`**, dan **`1440x900`**: nol *horizontal overflow*, nol *console error*, dan menu mobile/desktop sinkron 1:1.
3. **Dokumentasi Internal:**
   - Selalu perbarui `teknotools/README.md`, `teknotools/IMPLEMENTATION_PLAN.md`, dan `teknotools/LOGS.md` untuk setiap perubahan fitur/rilis — file `*.md` diblokir HTTP `403` oleh `.htaccess` dan tetap dikecualikan dari upload produksi.
4. **Siapkan Deployment Manifest untuk Ops Agent:**
   - Setelah siap naik ke `https://teknotama.com/teknotools/`, serahkan **Deployment Manifest** sesuai protokol di `../AGENTS.md` agar Ops Agent mengunggah file dengan aman ke `/public_html/teknotools/`.

---

## 4. Backlog Remediasi Audit IEEE 1028 Khusus AI Agent `/teknotools/` (`IEEE-1028-SAR-TKT-2026-001`)

- Sebelum mengerjakan perbaikan keamanan/audit atau ekspansi fitur akun, Wedding Maker, maupun KasirKu POS, **WAJIB membaca Bagian 11 di [`IMPLEMENTATION_PLAN.md`](./IMPLEMENTATION_PLAN.md)** (*Backlog Remediasi Audit IEEE 1028 — Zona C*).
- Cakupan tanggung jawab AI Agent `/teknotools/` mencakup **`MAJ-05 [P1]`** (*Pre-Account Takeover OAuth*), **`MAJ-08 [P1]`** (*Monetisasi & SSO KasirKu — tanya konfirmasi `CFM-06` ke user*), **`MAJ-09 [P1]`** (*Kuota Kamera Tamu Pro & pembersihan `.webp` yatim Wedding Maker*), **`MIN-08 [P2]`** (*filter IPv6 NAT64 `dns-ssl.php`, path cookie `KASIRKU_SESS`, & migrasi `storage_key.php` ke `data/.app_key`*), serta **`MIN-09 [P2]`** (*batas `maxlen` `php://input` pada `api/dns-ssl.php`, `api/requests.php`, dan `kasirku/api.php`*).
- **JANGAN** mengerjakan atau mengubah folder `/games/` (sudah diserahkan ke tim developer game eksternal) maupun zona sub-portal lainnya.
