# AGENTS.md — Aturan Kerja Tim & AI Agent (`teknotama.com`)

Dokumen ini adalah panduan wajib bagi seluruh **Developer, Ops Agent, QC Agent, dan AI Coding Assistant** yang bekerja di repository `Magang-Teknotama`.

---

## 1. ATURAN PRODUCTION & DEPLOYMENT (WAJIB DIPATUHI)

- **Lingkungan Server Live:** Shared Hosting **cPanel / CloudLinux EL8 (`baciro.idweb.host`)** dengan web server **LiteSpeed (`lsapi V8.4`, HTTP/3)** dan **Pure-FTPd TLS** (akses FTPS dikunci hanya di `/public_html/`, maks `8` koneksi paralel).
  - **Runtime PHP Aktual:** Target standar adalah **PHP 8.3.37 (`ea-php83`)** (aktif di `/marketing/` dan `/teknotools/`, serta dikunci di `/teknoresearch/` & `/teknotaxai/` lewat `.htaccess` masing-masing folder).
  - **Peringatan Revert Root `.htaccess` & Versi CLI Lokal:** cPanel AutoSSL / MultiPHP cron secara berkala me-revert handler `/public_html/.htaccess` root kembali ke **`ea-php72` (PHP `7.2.34`)**. Karena itu, kode PHP root harus tetap kompatibel `7.2+` s.d. `8.3.37`, dan setiap subfolder app PHP wajib mengunci handler `ea-php83` di `.htaccess` lokalnya. Di sisi lain, CLI Windows lokal memakai **PHP `8.5.5`** — DILARANG memakai fitur/sintaks khusus PHP `8.4`/`8.5`, dan selalu jalankan `php -l` sebelum commit/upload.
- **Mekanisme Deploy:**
  - Branch `main` **TIDAK** otomatis deploy ke `/public_html/` untuk Company Profile, `/marketing/`, `/teknotools/`, `/teknoresearch/`, maupun `/teknotaxai/`. Deploy dilakukan lewat **Deployment Manifest** ke Ops Agent atau FileZilla.
  - Pengecualian: folder `/games/` disinkronkan otomatis harian ke `main` oleh GitHub Actions (`.github/workflows/sync-games.yml`) dari repo `ImmanuelValentino/Teknogames`.

### PERINGATAN KERAS: FILE & DATA LIVE YANG DILARANG DITIMPA / DIHAPUS SAAT UPLOAD
Saat mengunggah pembaruan via FileZilla atau Ops Agent ke `/public_html/`, **DILARANG MENIMPA atau MENGHAPUS**:
1. **`/public_html/teknotama_secrets.php`** (berisi API key AI & `cms_admin_key` — tidak ada di Git).
2. **`/public_html/testimonials_data.json`** (data ulasan klien asli).
3. **`/public_html/ads.txt`** *(Catatan per 2 Jan 2027: ukuran live terbaca `58 B`, turun dari `117 B` dual-publisher `pub-3146007647541379` & `pub-2185327779136938` per 31 Des 2026 — tetap dilarang menimpa otomatis tanpa konfirmasi user!)*.
4. **`/public_html/assets/banners/active_banners.json`** & poster hasil unggahan Banner CMS di `/public_html/assets/banners/`.
5. **`/public_html/marketing/data/`** (seluruh file JSON/SQLite live: `users.json`, `leads.json`, `trash.json`, `password_resets.json`, `pricing.json`, `outbound.json`, `research_accounts.json`, `rss_feeds.json`, `market_signals.json`, `funnel_traffic.json`, `integrations.json`, `outbound_quota.json`, `system_logs.json`, `analytics_hub.sqlite3*`, `tas_buffer/`, `seo_compiled/`, `seo_backups/`, `fp_root_events.json`, `.app_key`, `ratelimit/`, `sessions/`, serta **`uploads/`** berisi foto/PDF BAST/video dokumentasi lapangan!) & **`/public_html/marketing/config/portal_config.php`**.
6. **`/public_html/teknotools/data/`** (`teknotools.sqlite3`, `teknotools_auth.sqlite3`, `teknotools_weddings.sqlite3`, `teknotools_shield.sqlite3`, `sessions/`, `.app_key`, `.htaccess`), **`/public_html/teknotools/uploads/{weddings,shield}/`**, **`/public_html/teknotools/config/{dss_secrets,auth_secrets}.php`**, serta **`/public_html/teknotools/kasirku/{data/,config/storage_key.php}`**.
7. **`/public_html/teknoresearch/data/`**, **`/public_html/teknotaxai/data/`**, & file **`*secrets*.php`** masing-masing sub-portal (`teknoresearch/config/admin_secrets.php`, `teknotaxai/config/secrets.php`).
8. **`/public_html/games/`** (dikelola sinkronisasi CI `ImmanuelValentino/Teknogames`) serta **`/public_html/teknoplan/`** & **`/public_html/ai/`** (sub-portal eksternal aktif di server yang tidak berada di workspace lokal ini — dilarang disentuh/dihapus).

---

## 2. PEMBAGIAN ZONA & BATASAN ARSITEKTUR

### A. Root Company Profile (`/` — B2B Public Site)
- Halaman aktif: `index.html`, `tentang.html`, `kontak.html`, `kalkulator-boq-it.html`, dan 6 halaman layanan `jasa-*.html`.
- **Wajib Dibaca AI Developer Agent Zona A:** Lihat [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) untuk rincian status & spesifikasi teknis perbaikan **Audit IEEE 1028 (`MAJ-04`, `MAJ-07`, `MAJ-10`, `MIN-01`..`05`, `MIN-10`)** di Company Profile.
- **Integrasi Wajib Dipertahankan:** GTM **`GTM-K8MSKHH7`**, dual Google Search Console verification, AdSense `ca-pub-3146007647541379` *(atau sesuai keputusan manajemen `CFM-02`)*, sensor `/assets/tas/tas-client.js`, dan kanonik non-`www` HTTPS (`.htaccess`).
- **Kebijakan Konten B2B:** Kalkulator & AI publik (`kalkulator-boq-it.html`, `script.js`, `teknotama_api.php?action=chat`) **dilarang menampilkan nominal harga Rupiah** (hanya BOQ teknis).
- **Sinkronisasi CRM:** Form survei di `kontak.html` mengirim ke `teknotama_api.php?action=booking` yang otomatis meneruskan lead baru ke `/marketing/data/leads.json` (non-blocking, skip honeypot).
- **CMS Admin Testimoni:** `admin-testimoni.html` berstatus `noindex, nofollow, noarchive` — **dilarang** menautkannya dari navbar atau footer publik.

### B. Sub-Portal Internal (`/marketing/` — Tekno AI Marketing)
- Portal internal B2B RevOps, AI Account Researcher, RSS Market Radar, Outbound Console (HITL), Master Harga Internal, Case Study AI, Unified Analytics Hub (`TeknoAnalyticSystem` + GA4/GSC), & Multi-Portal SEO CMS.
- **Wajib Dibaca AI Developer Agent Zona B:** Lihat [marketing/AGENTS.md](marketing/AGENTS.md), [marketing/README.md](marketing/README.md), dan [marketing/IMPLEMENTATION_PLAN.md](marketing/IMPLEMENTATION_PLAN.md) (khususnya **Bagian 14: Backlog Remediasi Audit IEEE 1028**).
- **Keamanan & SEO:**
  - Wajib tetap `noindex, nofollow, noarchive` (`<meta>`, `X-Robots-Tag`, `marketing/robots.txt`) dan diwajibkan login (BCRYPT + CSRF + `HttpOnly; SameSite=Strict`).
  - Memakai property GTM terpisah **`GTM-NK99NBN3`** (jangan campurkan dengan `GTM-K8MSKHH7`).
  - Backend membaca AI key dari `teknotama_secrets.php` secara server-side, menerapkan **PII Masking** sebelum ke LLM free-tier, serta **proteksi SSRF** untuk crawl website & RSS.
  - Subfolder `config/`, `data/`, `includes/`, `gas/` wajib tetap HTTP `403` via `.htaccess`.
- **Dokumentasi Wajib Diperbarui:** Baca & perbarui [marketing/README.md](marketing/README.md), [marketing/IMPLEMENTATION_PLAN.md](marketing/IMPLEMENTATION_PLAN.md) (rencana & ADR *thought process*), dan [marketing/LOGS.md](marketing/LOGS.md) (log rilis, QA & troubleshooting) setiap kali ada perubahan fitur atau keputusan arsitektur.

### C. Portal TeknoGame (`/games/`)
- Dikelola oleh tim developer game (`ImmanuelValentino/Teknogames`) via `.github/workflows/sync-games.yml`.
- **Jangan edit isi `games/` secara manual** di repo ini agar tidak konflik dengan sinkronisasi CI.
- **Cross-Portal Link & Isolasi SEO B2B:**
  - Navigasi desktop (`Lainnya`), `#mobile-menu`, dan footer `Lainnya` di halaman Company Profile menautkan ke `/games/?ref=teknotamacom` menggunakan anchor text bermerek **`Tekno Game`** (*dofollow*, **tanpa** `rel="nofollow"`, **tetap mempertahankan** parameter `?ref=teknotamacom`) agar sinyal referral GA4 (`?ref=teknotamacom` vs Google Search) tetap akurat sesuai arahan mentor sekaligus mengalirkan otoritas internal domain ke `/games/` (sementara `games/index.html` memiliki canonical bersih `/games/` dan `sitemap.xml` B2B tetap terpisah).
  - `sitemap.xml` root tetap hanya berisi URL Company Profile B2B murni (tanpa mencampur URL `/games/`), sementara `/games/` dibiarkan terindeks terpisah untuk pencarian TeknoGame (tanpa dipaksa `noindex` di `.htaccess` root).

### D. Sub-Portal Layanan (`/teknotools/` — TeknoTools)
- Alamat live: `https://teknotama.com/teknotools/` (direktori server `/public_html/teknotools/`, 8 tool aktif + Request Board SQLite).
- **Wajib Dibaca AI Developer Agent:** Lihat [teknotools/AGENTS.md](teknotools/AGENTS.md) dan [teknotools/README.md](teknotools/README.md) untuk spesifikasi server riil, stack yang didukung (Static HTML/JS, Static Export SPA, atau PHP `8.3.37` `ea-php83` + JSON/SQLite/MySQL), serta limitasi keras shared hosting (tanpa Node/Python/Docker daemon persisten).
- `teknotools/.htaccess` mengunci handler `ea-php83`, mematikan directory listing (`Options -Indexes`), serta memblokir akses HTTP ke `config/`, `data/`, `includes/`, `secrets/`, file `*.md`, `*.log`, `*.sqlite*`, & secret PHP (`config/dss_secrets.php` tidak ada di Git).
- **Aturan Wajib:**
  - Kerjakan kode baru hanya di dalam `teknotools/`; jangan ubah Company Profile, `/marketing/`, `/games/`, maupun `sitemap.xml` B2B root tanpa persetujuan mentor/user.
  - **Cross-Portal Link & Isolasi SEO B2B:** Navigasi desktop (`Lainnya`), `#mobile-menu`, dan footer `Lainnya` di Company Profile menautkan ke `/teknotools/?ref=teknotamacom` menggunakan `rel="nofollow"`, sementara `sitemap.xml` root tetap hanya berisi 10 URL Company Profile B2B murni (`teknotools/sitemap.xml` didaftarkan terpisah di `robots.txt`).

### E. Sub-Folder Layanan Publik (`/teknoresearch/` — TeknoResearch)
- Alamat production target: `https://teknotama.com/teknoresearch/` (direktori server `/public_html/teknoresearch/`), untuk menaruh riset & penelitian perusahaan (`index, follow` publik).
- **Wajib Dibaca AI Developer Agent:** Lihat [teknoresearch/AGENTS.md](teknoresearch/AGENTS.md) dan [teknoresearch/README.md](teknoresearch/README.md) mengenai profil server, SEO artikel/studi penelitian, `GTM-K8MSKHH7`, dan `.htaccess` `ea-php83` (`Options -Indexes`, blokir HTTP `403` `config|data|includes|secrets|views|src|scripts|tests|node_modules` & `*.md`).
- **Aturan Wajib:** Jangan campur URL `/teknoresearch/` ke `sitemap.xml` B2B utama (pakai `teknoresearch/sitemap.xml` & daftarkan terpisah saat rilis v1.0.0); jangan membuat `ads.txt` di subfolder.

### F. Sub-Folder Layanan Publik (`/teknotaxai/` — TeknoTax AI)
- Alamat production target: `https://teknotama.com/teknotaxai/` (direktori server `/public_html/teknotaxai/`), untuk AI spesialis perpajakan Indonesia (`index, follow` publik).
- **Wajib Dibaca AI Developer Agent:** Lihat [teknotaxai/AGENTS.md](teknotaxai/AGENTS.md) dan [teknotaxai/README.md](teknotaxai/README.md) mengenai profil server, kewajiban API proxy PHP server-side (`Same-Origin`, HMAC CSRF, SQLite3 rate limit — **tanpa Python/Node daemon di server**), larangan membocorkan API key ke frontend/Git, PII masking NPWP/NIK, disclaimer perpajakan Indonesia wajib, `GTM-K8MSKHH7`, dan `.htaccess` `ea-php83`.
- **Aturan Wajib:** Jangan bentrok keyword B2B `kalkulator-boq-it.html`, jangan mencampur URL `/teknotaxai/` ke `sitemap.xml` B2B utama, dan pastikan seluruh file `*secrets*.php` & `data/*` dikecualikan dari Git serta Deployment Manifest.

### G. Folder Legacy Terproteksi
- Jangan menghapus atau mengubah nama file di `img/`, `icons/`, `css/`, `js/`, `fonts/`, `redesign/`, `teknotama.com/` tanpa persetujuan eksplisit.

---

## 3. CHECKLIST WAJIB SEBELUM `git push` / RILIS
1. Jalankan `php -l` pada setiap file `.php` yang diubah, pastikan bebas error/warning pada PHP 8.3 (`ea-php83`) tanpa sintaks khusus PHP `8.4`/`8.5`, serta kompatibel `7.2+` khusus file `.php` root (`teknotama_api.php`).
2. Pastikan **tidak ada** file rahasia (`teknotama_secrets.php`, `marketing/config/portal_config.php`, `marketing/data/*.json`, `marketing/data/uploads/*`, `{teknotools,teknoresearch,teknotaxai}/data/*`, `.env`, atau `{teknotools,teknoresearch,teknotaxai}/config/*secrets*.php` / `config/local.php`) yang masuk ke `git status` atau `git diff --cached`.
3. Untuk perubahan UI publik, wajib verifikasi **lintas ukuran layar & perangkat** (`360x640`, `400x738`, `768x1024`, `1024x768`, dan `1440x900`) tanpa *horizontal overflow*, tanpa elemen bertumpuk/terpotong (termasuk widget melayang vs CTA hero/footer & tinggi `100dvh`), tanpa *console error* lokal, serta **paritas 1:1 seluruh menu & fitur** antara navigasi Desktop, dropdown sentuh (`hover: none`), dan `#mobile-menu` (termasuk `Layanan IT`, `Lainnya`, dan `Tekno AI & WhatsApp CS`).
4. Untuk deploy ke `/public_html/marketing/`, selalu kecualikan `marketing/data/` dan `marketing/config/portal_config.php`; untuk deploy ke `/public_html/{teknotools,teknoresearch,teknotaxai}/`, kecualikan `*.md`, `data/`, `node_modules/`, `src/`, `scripts/`, `tests/`, serta file config rahasia (`config/*secrets*.php`, `config/local.php`), dan serahkan **Deployment Manifest** ke Ops Agent.

---

## 4. PETA TUGAS REMEDIASI AUDIT IEEE 1028 PER AI AGENT SPESIALIS (`IEEE-1028-SAR-TKT-2026-001`)

Agar setiap AI Agent yang ditugaskan pada masing-masing subfolder bekerja secara terisolasi dan tidak saling tumpang-tindih, ikuti pembagian dokumen rencana kerja berikut:

| Zona / Subfolder | Dokumen Panduan & Backlog Wajib Agent | Cakupan Issue Audit IEEE 1028 yang Dikerjakan |
| :--- | :--- | :--- |
| **Zona A — Root (`/`)** | [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) | `MAJ-04 [P0]`, `MAJ-07 [P1]` *(sisi B2B)*, `MAJ-10 [P1]` *(CDN root)*, `MIN-01..04 [P2]`, `MIN-10 [P2]` *(`ads.txt` root)*, & `MIN-05 [P2]` *(setelah Zona D & E siap go-live)*. |
| **Zona B — `/marketing/`** | [marketing/AGENTS.md](marketing/AGENTS.md) & [marketing/IMPLEMENTATION_PLAN.md](marketing/IMPLEMENTATION_PLAN.md) **(§14)** | `MAJ-01 [P0]`, `MAJ-07 [P1]` *(SOP Git patch SEO CMS)*, `MIN-06 [P2]`, `MIN-07 [P2]`. *(Catatan: `MAJ-06 [P1]` sudah terfix di `v10.0` `39c3fa5`).* |
| **Zona C — `/teknotools/` (+ `kasirku/`)** | [teknotools/AGENTS.md](teknotools/AGENTS.md) & [teknotools/IMPLEMENTATION_PLAN.md](teknotools/IMPLEMENTATION_PLAN.md) **(§11)** | `MAJ-05 [P1]`, `MAJ-08 [P1]`, `MAJ-09 [P1]`, `MIN-08 [P2]`, & `MIN-09 [P2]` *(3 endpoint `api/dns-ssl.php`, `api/requests.php`, `kasirku/api.php`)*. |
| **Zona D — `/teknoresearch/`** | [teknoresearch/AGENTS.md](teknoresearch/AGENTS.md) & [teknoresearch/IMPLEMENTATION_PLAN.md](teknoresearch/IMPLEMENTATION_PLAN.md) **(§9)** | `MAJ-03 [P0]` *(3 paper PDF stub)* & `MIN-09 [P2]` *(`src/AdminAuth.php` dummy BCRYPT & `src/AdminController.php` `php://input` cap)*. |
| **Zona E — `/teknotaxai/`** | [teknotaxai/AGENTS.md](teknotaxai/AGENTS.md) & [teknotaxai/IMPLEMENTATION_PLAN.md](teknotaxai/IMPLEMENTATION_PLAN.md) **(§5)** | `MIN-09 [P2]` *(stream length cap `api/{chat,consultation,simulate}.php`)* & gate sign-off BKP `MAJ-10 [P1]` *(sudah dimitigasi `noindex` & PDF Dossier di `v1.2.0` `ab03a6d`)*. |
| **Zona F — `/games/`** | **DIKELOLA TIM DEVELOPER GAME EKSTERNAL** | **JANGAN DIKERJAKAN OLEH AI AGENT REPO INI.** Laporan audit (`MAJ-02` & `games/ads.txt`) telah diserahkan langsung ke tim pengembang `ImmanuelValentino/Teknogames`. |
