# Tekno AI Marketing (`https://teknotama.com/marketing/`)

Portal internal B2B RevOps, AI Prospect Researcher, & Marketing Automation berbiaya Rp 0 untuk **PT Teknotama Prakarsa Mulia**.

## Ringkasan Fitur & Arsitektur
- **Stack:** HTML5, Tailwind CSS CDN, Vanilla JS ES6+, **PHP 8.3 (`ea-php83`)**, JSON Atomic Storage + Protected File Storage (`.htaccess` `403`), serta Google Apps Script (`gas/Code.gs`).
- **Modul Utama:**
  - **Ringkasan & Monitoring:** KPI funnel, alert proyek Deal yang belum lengkap BAST, antrean follow-up H+3/H+7 dengan tombol cepat Detail Site, ekspor CSV, dan status integrasi.
  - **Riset & Prospek AI:** Pemindai website resmi perusahaan target (proteksi SSRF + hormati `robots.txt`), ekstraksi kontak resmi publik, analisa ICP & kebutuhan IT, impor batch CSV, serta **Radar Pencari Peluang B2B (Preset Google News & Bisnis RI + Google Alerts RSS)** dengan deteksi nama `PT` otomatis & antrean kandidat otomatis.
  - **Manajemen Anggota & Hak Akses:** Tambah anggota, atur peran (`CEO / Direksi`, `Admin IT`, `Manager`, `Staf / Teknisi`), nonaktifkan, atau hapus akun melalui UI dengan proteksi akun aktif terakhir.
  - **Marketing Funnel (`TOFU → MOFU → BOFU`):** Statistik konversi per tahap, distribusi sumber (`Web Kontak`, `Riset AI/Outbound`, `Manual`), metrik traffic GA4, dan **AI Funnel Coach**.
  - **Pipeline Proyek & Site Tracker (Kanban Trello-Style + Tabel):** Kelola *New Candidate* & *Existing Partner*, skema *Turnkey A–Z* vs *Jasa Pasang Saja*, multi-cabang, 7 tahap pipeline, checklist 4 tahap (Follow-Up, Meeting, Site Visit, BAST Lengkap), wajib catat *Reason* saat *Stuck/Lost*, serta **Riwayat Kunjungan Kronologis (Activity Timeline)** agar tim tidak mengulang pertanyaan ke klien.
  - **Dokumentasi Lapangan (Internal Mini-GDrive + In-Page Preview):** Mobile-friendly Site Card dengan tombol 1-klik Google Maps/WhatsApp/Telepon, upload foto (auto-kompresi klien), PDF BAST, & video pendek (≤ 10 MB) ke `data/uploads/` yang terproteksi login (`doc_view` dengan HTTP `Range`), serta tempel link Google Drive (File/Folder) & YouTube dengan **Preview langsung di dalam halaman `/marketing/`**.
  - **Laporan Manajemen Bulanan & Tahunan:** Filter periode (Bulan/Tahun/Semua), KPI Deal vs Stuck/Lost + Win Rate, rekap alasan kendala, alert kelengkapan BAST penagihan, unduh **Excel (CSV)** sesuai periode, dan **Cetak / Simpan PDF Manajemen** A4 bersih.
  - **Outbound Console (HITL), Master Harga Internal & Case Study AI:** Draf AI (*PII Masked*), throttling kuota harian, tarif internal editable non-IT, dan generator studi kasus SEO & proposal.
- **Keamanan & SEO:**
  - `noindex, nofollow, noarchive` (`<meta>`, header HTTP `.htaccess`, `robots.txt`), GTM khusus **`GTM-NK99NBN3`**.
  - Login BCRYPT + CSRF + session `HttpOnly; SameSite=Strict` + setup gate berbasis `cms_admin_key` dari `teknotama_secrets.php`.

## ATURAN DEPLOYMENT & OPS (PENTING!)
1. **DILARANG MENIMPA `/public_html/marketing/data/`** (termasuk `data/uploads/`) dan `/public_html/marketing/config/portal_config.php` saat mengunggah update ke server live — folder `data/` menyimpan akun login (`users.json`), leads CRM (`leads.json`), dan seluruh dokumen lapangan production.
2. Selalu pastikan seluruh file PHP lolos `php -l` dan berjalan bersih pada **PHP 8.3.37 (`ea-php83`)**.
3. Jangan pernah melakukan `git add` pada `data/*.json`, `data/uploads/`, atau `config/portal_config.php` (sudah diblokir oleh `.gitignore`).

## Setup Awal di Production
1. Pastikan `/public_html/marketing/data/` writable oleh PHP (umumnya default `0755` pada `ea-php83`; folder `data/uploads/` dan `.htaccess` proteksinya dibuat otomatis saat upload pertama).
2. Buka `https://teknotama.com/marketing/login.php` dan aktifkan akun admin pertama memakai **`cms_admin_key`** dari `teknotama_secrets.php`.
3. *(Opsional)* Tambahkan **Cloudflare Zero Trust Access (Free)** pada `teknotama.com/marketing/*` untuk proteksi tambahan sebelum halaman login.
4. *(Opsional)* Pasang `gas/Code.gs` di Google Apps Script untuk sinkronisasi Google Sheets, trigger RSS harian (`dailyRssSignalCollector`), reminder follow-up H+3/H+7, dan laporan mingguan.
