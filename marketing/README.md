# Tekno AI Marketing (`https://teknotama.com/marketing/`)

Portal internal manajemen prospek B2B, pelacakan site lapangan, dokumentasi BAST, dan laporan manajemen berbiaya Rp 0 untuk **PT Teknotama Prakarsa Mulia**.

> **Dokumentasi Lengkap & Pertanggungjawaban Pengembangan:**
> - **[IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md)** — Rencana pengembangan backend & sistem, kapasitas server/AI, matriks RBAC 4 peran, dan *Architecture Decision Records (ADR)* yang menjelaskan *thought process* setiap keputusan desain.
> - **[DESIGN.md](./DESIGN.md)** — Spesifikasi khusus Frontend UI/UX, audit heuristik usability, *Design System* (hirarki tombol, warna semantik, tipografi), wireframe tata letak desktop & mobile `360×640`, serta checklist QA visual.
> - **[LOGS.md](./LOGS.md)** — Log kronologis seluruh rilis (`v1.0`–`v8.0`), catatan QA lokal & live, serta *troubleshooting & lessons learned*.
> - **[../AGENTS.md](../AGENTS.md)** — Aturan kerja tim, pembagian zona arsitektur, dan daftar file live yang dilarang ditimpa saat deploy.

---

## Ringkasan Fitur & Arsitektur (Rilis `v8.0` — 13 Des 2026)

- **Stack:** HTML5, Tailwind CSS CDN, Vanilla JS ES6+, **PHP 8.3 (`ea-php83`)**, JSON Atomic Storage + Enkripsi `AES-256-GCM` + Protected File Storage (`.htaccess` `403`), pure-PHP SMTP client (`includes/smtp_mailer.php`), **Parallel RSS Engine (`curl_multi` SSRF-safe)**, **Auto-Scheduler Bawaan LiteSpeed Non-Blocking (Zero-cPanel)** (Outbox + Pengingat `08:30 WIB` + Auto-Refresh Radar Berita Opsi A `07:00 WIB`) + heartbeat `auto_tick`, opsional CLI Cron Worker (`cron.php`), serta Google Apps Script (`gas/Code.gs`).
- **Lonceng Pengingat & Tugas Hari Ini (Header Atas di Semua Halaman):**
  - Badge aktif jumlah prospek jatuh tempo follow-up / BAST belum lengkap + **Panel Fokus Tugas Hari Ini** (`Tugas Saya` / `Semua Tim`), notifikasi browser opsional, serta **1-klik `Buka WA`** (auto-log timeline & status), **`AI & Email`**, dan **`Tunda +2 Hr`** tanpa perlu scroll papan Kanban.
- **5 Menu Utama (Fokus Harian Tim Marketing & CEO):**
  1. **Ringkasan:** Strip **Alur Harian Tim** 4 langkah interaktif (`Temukan Prospek Baru → Cek Pengingat → Pipeline & Site → Laporan Manajemen`), KPI prospek & closing, antrean follow-up H+3/H+7, kartu **Pantauan BAST & Update Terbaru Tim**, ekspor cepat CSV, dan status layanan.
  2. **Pipeline & Site (Kanban + Tabel):** Kelola *New Candidate* & *Existing Partner*, skema *Turnkey A–Z* vs *Jasa Pasang Saja*, multi-cabang, **PIC Marketing (`assigned_to`)**, toggle cepat **`Semua Tim` / `Prospek Saya`**, **7-Stage Kanban Jump Bar**, checklist 4 tahap, wajib *Reason* saat *Stuck/Lost*, **Riwayat Kunjungan Kronologis**, **Internal Mini-GDrive** (foto/PDF BAST/video via `doc_view` HTTP 206 + *in-page preview* Drive/YouTube), modal **AI Score & Balas** dengan **Zero-Waste AI Cache DB (`0` token lintas sesi)** + auto-save suntingan + tombol **`Buat Ulang Draf AI`** + **`Jadwalkan Outbox`** + input/simpan **Email & No. WA inline** + guard `wa.me` + auto-log WA, serta tombol **Kotak Sampah**.
  3. **Cari Target Klien (2-Mode Workspace `v8.0` — [DESIGN.md](./DESIGN.md)):**
     - **Mode 1 — `Meja Kerja Calon Klien` (*Sticky Master-Detail* `4:8`):** Antrean sticky di kiri (pencarian, tombol `+ Cari Baru`, *Low-Stock Card* saat `<= 2` klien, & **Daftar Diabaikan** `ignored_companies.json` agar perusahaan yang dihapus tidak muncul ulang) + Inspector Detail di kanan dengan **Zona Kontak Siap Pakai di atas**, aturan ketat **1 Primary Brand CTA**, **Auto-Cari Website Resmi** (*Verify-Before-Lock*), **Guardrail Induk vs Anak Usaha**, pemisahan **Email Domain Utama** vs **Kontak Afiliasi** (`+ Riset Entitas Ini`), **Duplikat Domain**, serta pintasan 1-klik **Cari Email (`"@domain"`) & Cari PIC IT/GA (LinkedIn)**.
     - **Mode 2 — `+ Temukan Prospek Baru` (3 Jalur Akuisisi Hulu):** (a) **Active Sector & Region B2B Prospector** (6 sektor termasuk *Mitra Kontraktor Interior/MEP* × 8 wilayah × 3 intent, cache 24 jam `prospector_cache.json`, meter kuota bulanan, deduplikasi 4-lapis, & fallback Google terkurasi bila tanpa API key), (b) **Radar Berita 10 Sumber B2B RI** (paralel `curl_multi` SSRF-safe, *Freshness Timestamp*, 2-Stage Entity Extractor, filter `Ada Nama Perusahaan`/`Semua`/`Tren`, toggle aktif/nonaktif sumber, & Auto-Refresh Opsi A 1x/hari), serta (c) **Input Manual 1 PT & Impor CSV**.
  4. **Laporan Manajemen:** Filter periode Bulanan/Tahunan/Semua, KPI Deal vs Stuck/Lost + Win Rate, alert kelengkapan BAST penagihan, unduh **Excel (CSV UTF-8 BOM)**, dan **Cetak / Simpan PDF Manajemen**.
  5. **Pengaturan (Menyesuaikan Peran):**
     - **Semua Peran:** **Profil Pengirim & SMTP Pribadi/Kantor (Opsi E3 Hibrida)** (`phone_wa`, `job_title`, `email_signature`, default `@teknotama.com` + `Reply-To`, atau SMTP akun sendiri dengan password terenkripsi `AES-256-GCM` + `Tes Kirim Email`), Keamanan Akun & Email Pemulihan OTP, ganti password mandiri, Kotak Sampah, & Panduan.
     - **CEO / Direksi & Admin IT:** Manajemen Anggota Tim (`Marketing`, `Ketua Marketing`, `CEO / Direksi`, reset password acak, atur email pemulihan, aktif/nonaktif, hapus). CEO tidak dapat mengubah/menghapus akun `Admin IT`.
     - **Admin IT Saja:** Profil Bisnis & Konteks AI, Integrasi Telegram/Google Drive/Google Sheets/Tavily/Serper/Cron Secret, Tes Pengingat Harian, & System Logs (+ Ekspor Logs CSV).
- **Grup Lipat `Alat Bantu (Opsional)`** *(tertutup secara default agar antarmuka tetap ringkas)*:
  - **Outbox & Antrean Email:** Antrean email terpadu dari *Pipeline & Site* maupun *Cari Target Klien* lengkap dengan **Zero-Waste AI Cache**, pemrosesan otomatis via Auto-Scheduler bawaan (atau `cron.php` opsional), serta tombol **`Proses Antrean`** dalam batas kuota harian.
  - **Master Harga & Estimasi:** Tabel harga internal (edit khusus `Ketua Marketing`, `CEO / Direksi`, & `Admin IT`; `Marketing` mode baca) + Kalkulator Rentang Estimasi Cepat untuk semua peran.
  - **Draf Studi Kasus AI:** Generator artikel studi kasus SEO & outline proposal dari catatan proyek selesai.
  - **Analisa Funnel:** Rasio konversi prospek antar tahap & **AI Funnel Coach**.
- **Kotak Sampah (Soft-Delete & Audit Log):**
  - Menghapus Lead/Site atau dokumen memindahkannya ke `data/trash.json` tanpa menghapus file fisik di `data/uploads/` dan mencatat log siapa yang menghapus.
  - Seluruh peran dapat memulihkan item yang salah terhapus; **Hapus Permanen** (menghapus file fisik) khusus `Ketua Marketing`, `CEO / Direksi`, dan `Admin IT`.
- **Keamanan, Sesi & SEO:**
  - `noindex, nofollow, noarchive` (`<meta>`, header HTTP `.htaccess`, `robots.txt`), GTM terpisah **`GTM-NK99NBN3`**.
  - Login BCRYPT + CSRF + **sliding session 8 jam (`28800`s)** di folder terisolasi `data/sessions/` (`HttpOnly; SameSite=Strict`) + **Lupa Password Dual-Mode** (Kode OTP Email + Kode Verifikasi Server `cms_admin_key`).

---

## ATURAN DEPLOYMENT & OPS (PENTING!)

1. **DILARANG MENIMPA `/public_html/marketing/data/`** (termasuk `users.json`, `leads.json`, `trash.json`, `sessions/`, dan `uploads/`) serta `/public_html/marketing/config/portal_config.php` saat mengunggah update ke server live.
2. Selalu jalankan `php -l` pada setiap file `.php` dan `node --check` pada `assets/app.js` sebelum rilis, pastikan kompatibel penuh dengan **PHP 8.3.37 (`ea-php83`)**.
3. Jangan pernah melakukan `git add` pada `data/*.json`, `data/uploads/`, `data/sessions/`, atau `config/portal_config.php` (sudah diblokir oleh `.gitignore`).
4. File `.md` (`README.md`, `IMPLEMENTATION_PLAN.md`, `DESIGN.md`, `LOGS.md`) diblokir HTTP `403` oleh `.htaccess` dan tetap dikecualikan dari daftar upload produksi.

---

## Setup Awal di Production

1. Pastikan `/public_html/marketing/data/` writable oleh PHP (`0755` pada `ea-php83`; subfolder `data/uploads/`, `data/sessions/`, serta file `data/trash.json` dibuat otomatis saat digunakan).
2. Buka `https://teknotama.com/marketing/login.php` dan aktifkan akun admin pertama memakai **`cms_admin_key`** dari `teknotama_secrets.php`.
3. Simpan **Email Pemulihan OTP** masing-masing akun di menu `Pengaturan` → `Keamanan Akun` agar fitur Lupa Password OTP langsung siap dipakai.
4. *(Opsional)* Tambahkan **Cloudflare Zero Trust Access (Free)** pada `teknotama.com/marketing/*` untuk proteksi tambahan sebelum halaman login, dan pasang `gas/Code.gs` bila ingin sinkronisasi otomatis Google Sheets.
