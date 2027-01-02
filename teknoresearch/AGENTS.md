# AGENTS.md — Panduan Kerja & Spesifikasi Server untuk AI Agent Developer (`/teknoresearch/`)

> **Lokasi Proyek:** `C:\Users\Farrel\Documents\magangteknotama\teknoresearch\` (branch `main`)
> **Alamat Production Target:** `https://teknotama.com/teknoresearch/` (direktori server: `/public_html/teknoresearch/`)
> **Tujuan Layanan:** Portal publik repository riset, makalah, kajian teknis, dan penelitian **PT Teknotama Prakarsa Mulia** (SEO-ready, `index, follow`).
> **Panduan Induk Repo:** Baca juga [`../AGENTS.md`](../AGENTS.md) untuk aturan lintas-zona `teknotama.com`.

Dokumen ini berisi **profil server production yang sebenarnya, kapabilitas, limitasi keras, dan SOP wajib** agar setiap AI Agent Developer langsung paham apa yang bisa dan tidak bisa dibangun di `/teknoresearch/`.

---

## 1. Ini Server Apa? (Spesifikasi Hosting & Runtime Production Riil)

`teknotama.com` berjalan di **Shared Hosting cPanel (IDwebhost)** — **BUKAN VPS, Cloud Run, atau container Docker**.

| Komponen | Spesifikasi Aktual Server (`11 Des 2026`) | Dampak ke Pengembangan `/teknoresearch/` |
| :--- | :--- | :--- |
| **OS & Host** | CloudLinux EL8 (`baciro.idweb.host`, `x86_64`) | Lingkungan shared hosting multi-tenant terisolasi LVE. |
| **Web Server** | **LiteSpeed** (`lsapi V8.4`) + HTTP/3 (`h3=":443"`) | Sangat cepat untuk file statis & PHP; mendukung `.htaccess` (`mod_rewrite`, `mod_headers`, `mod_expires`, `mod_deflate`, `Options -Indexes`). |
| **PHP Runtime** | **Server Live: PHP `8.3.37` (`ea-php83`)**<br>*(Perhatian: CLI Windows lokal memakai **PHP `8.5.5`**)* | Folder `teknoresearch/` sudah dikunci ke `ea-php83` lewat `teknoresearch/.htaccess` (kebal bila cPanel me-revert `.htaccess` root ke `ea-php72`). **DILARANG memakai sintaks/fungsi khusus PHP `8.4`/`8.5`!** |
| **Ekstensi PHP Aktif** | `cURL`, `OpenSSL`, `PDO` (`pdo_mysql`, `mysqli`, `pdo_sqlite`, `sqlite3`), `mbstring`, `gd`, `zip`, `json`, `intl`, `fileinfo`, `exif`, `sodium`, `opcache`, `bcmath`, `ftp`, `sockets`, XML, `mail()` | Lengkap untuk CMS katalog riset ringan, streaming PDF aman (`HTTP 206` bila diperlukan), pencarian, & database SQLite/JSON. |
| **Transfer File / Deploy** | **FTPS (`Pure-FTPd TLS`, port 21, maks `8` koneksi paralel per IP)** | **Scope FTPS dikunci hanya di `/public_html/`.** `git push` ke `main` **TIDAK otomatis deploy** ke server — upload dilakukan **Ops Agent** lewat **Deployment Manifest**. |
| **Header Root Turunan** | 301 HTTPS non-`www`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin` | URL kanonik otomatis `https://teknotama.com/teknoresearch/...` dan caching `.css`/`.js` berlaku **`7 days`** (gambar `30 days`, `.html` `0 seconds`). |

---

## 2. Stack yang DIDUKUNG vs Limitasi Keras

### A. Stack yang Didukung
1. **Static Export (`HTML5 + CSS/Tailwind pre-compiled + Vanilla JS ES6+` / `Next.js output: 'export'` / `Vite build` lokal):**
   - `npm run build` dijalankan di komputer lokal, **hanya** hasil statis & CSS ter-minifikasi yang masuk Git/deploy (tanpa `node_modules/`).
2. **PHP `8.3.37` (`ea-php83`) Modular + SQLite3 (`PDO_SQLITE`) / JSON Atomic / PHP Registry:**
   - Untuk katalog penelitian, abstrak & halaman detail artikel SEO-friendly (`router.php` + `.htaccess`), pencarian, filter kategori riset, unggah/baca PDF laporan penelitian, atau API ringan (lihat pola [`../teknotools/`](../teknotools/)).
   - Catatan CloudLinux CageFS: bila memakai SQLite3, gunakan default **`PRAGMA journal_mode = DELETE`** agar aman di shared storage hosting.

### B. Limitasi Keras (TIDAK Akan Jalan di Server Production)
1. **TIDAK ADA runtime aplikasi persisten:** Tidak ada server Node.js (`npm start`, `next start` SSR, Express), Python server (`uvicorn`/FastAPI/Django/Flask), Go/Rust daemon, Docker, Redis, atau WebSocket server di live hosting.
2. **TIDAK ADA auto-deploy dari `git push main`:** Kode baru hanya live di `https://teknotama.com/teknoresearch/` setelah dikirim via **Deployment Manifest** ke Ops Agent.
3. **Batas Koneksi FTPS (`8` koneksi) & File PDF Besar:** Hindari menaruh ratusan file sampah/chunk kecil ke dalam repositori; simpan aset riset terkurasi dengan ukuran wajar (atau dukung lampiran terproteksi / tautan GDrive/DOI jika file PDF sangat besar).
4. **Browser Cache `7 days` untuk `.css`/`.js`:** Setiap perubahan `.css`/`.js` WAJIB memakai cache-buster (`?v=YYYYMMDD` atau `md5_file()` content-hash).
5. **Masa Hidup Session PHP `/tmp` cPanel = 24 Menit:** Jika kelak ada panel admin unggah riset berbasis session PHP, isolasi `session_save_path` ke `teknoresearch/data/sessions/` (`HTTP 403`) + sliding lifetime 8 jam.

---

## 3. Aturan Khusus Zona Publik `/teknoresearch/` & SOP Developer

1. **Klarifikasi Kebutuhan Sebelum Membangun Core App:**
   - Pastikan dengan user/mentor mengenai format konten (makalah/PDF kajian, abstrak HTML artikel lengkap agar SEO kuat & tidak *thin content*, penulis/tim, kategori topik IT/bisnis, bahasa ID atau bilingual ID/EN) dan apakah ada panel upload admin internal (`noindex` khusus route `/admin/` saja!).
2. **Standar SEO Publik (`index, follow`):**
   - Halaman riset publik **wajib bisa diindeks Google** (`index, follow`), memakai URL bersih & canonical self-referencing `https://teknotama.com/teknoresearch/...`, `<title> <= 60` karakter, `<meta name="description"> <= 160` karakter, tepat `1` tag `<h1>` per halaman, serta Schema.org terstruktur (`CollectionPage` / `Article` / `ScholarlyArticle` / `BreadcrumbList`).
   - Route error `404` & endpoint API wajib memakai `X-Robots-Tag: noindex, nofollow`.
   - Buat **`teknoresearch/sitemap.xml`** terpisah (JANGAN mencampur URL `/teknoresearch/` ke `sitemap.xml` B2B utama!). Pendaftaran `Sitemap:` di `../robots.txt` dan cross-portal link (`rel="nofollow"`) dari Company Profile dilakukan terpisah saat rilis v1.0.0 atas persetujuan user.
3. **Analytics & AdSense:**
   - Gunakan container GTM publik **`GTM-K8MSKHH7`** (**DILARANG** memakai `GTM-NK99NBN3` milik `/marketing/`).
   - Jangan membuat `ads.txt` di dalam `teknoresearch/`; `ads.txt` hanya ada di root domain.
4. **Isolasi Zona & Data Live Terproteksi:**
   - Kerjakan kode **hanya di `teknoresearch/`**.
   - **DILARANG menyentuh/menimpa:** `teknotama_secrets.php`, `testimonials_data.json`, `ads.txt` (`117 B` live dual-publisher), `marketing/data/*`, `marketing/config/portal_config.php`, `teknotools/data/*`, `teknotools/config/dss_secrets.php`, `/games/`, `/ai/`, serta folder legacy.
   - Jangan pernah mem-commit file rahasia (`*secrets*.php`, `.env*`, `data/`, `*.sqlite3*`) ke Git; pastikan `config/` non-secret tetap bisa di-track Git sementara rahasia dikecualikan `.gitignore`.
5. **Gate Kualitas Wajib Sebelum Deployment Manifest:**
   - Jalankan `php -l` pada seluruh file `.php` dan pastikan bebas sintaks/fungsi PHP `8.4`/`8.5` (kompatibel `8.3.37`).
   - Jalankan `node --check` pada seluruh file `.js` dan uji responsif bersih di **`360x640`**, **`768x1024`**, dan **`1440x900`** (nol horizontal overflow, nol console error).
   - Catat rencana & rilis di `teknoresearch/IMPLEMENTATION_PLAN.md`, `teknoresearch/LOGS.md`, & `teknoresearch/README.md` (semua `*.md` masuk `[EXCLUDED_FILES]` pada Deployment Manifest dan diblokir `403` oleh `.htaccess`).

---

## 4. Backlog Remediasi Audit IEEE 1028 Khusus AI Agent `/teknoresearch/` (`IEEE-1028-SAR-TKT-2026-001`)

- **PERINGATAN BLOCKER PUBLIKASI (`MAJ-03 [P0]`):** Ketiga publikasi seed di `content/papers/*/` saat ini masih berstatus `"published"` dengan klaim 11–18 halaman pada meta tag Google Scholar (`citation_pdf_url`), padahal berkas fisik `paper.pdf` masing-masing hanya PDF stub 1 halaman (~2,2 KB) dengan penulis contoh di `content/authors.json`. **DILARANG** mendaftarkan `/teknoresearch/sitemap.xml` ke `../robots.txt` atau indeks publik Google Scholar sebelum `MAJ-03` diselesaikan!
- Sebelum mengubah kode atau menyiapkan rilis produksi `/teknoresearch/`, **WAJIB membaca Bagian 9 di [`IMPLEMENTATION_PLAN.md`](./IMPLEMENTATION_PLAN.md)** (*Backlog Remediasi Audit IEEE 1028 — Zona D*) yang merinci perbaikan **`MAJ-03 [P0]`** dan **`MIN-09 [P2]`** (`src/AdminAuth.php` dummy BCRYPT & `src/AdminController.php` `php://input` length cap).
- **JANGAN** menyentuh `/games/` (sudah diserahkan ke tim developer game eksternal) atau sub-portal lainnya.
