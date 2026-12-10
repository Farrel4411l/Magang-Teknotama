# Development, Decision & QA Logs (`Tekno AI Marketing`)

**Proyek:** Portal Internal `https://teknotama.com/marketing/` — PT Teknotama Prakarsa Mulia  
**Repository:** `Magang-Teknotama` (`main`)  
**Tujuan Dokumen:** Catatan kronologis pengembangan, penalaran keputusan (*thought process*), hasil pengujian lokal & live, serta temuan/perbaikan bug sebagai bukti kerja dan pertanggungjawaban magang.

---

## 1. Ringkasan Linimasa Rilis (Chronological Release Log)

| Tanggal | Commit | Versi / Fase | Ringkasan Perubahan | Status Produksi (`teknotama.com`) |
| :--- | :--- | :--- | :--- | :--- |
| 2026-11-26 | `f9a7470` | **v1.0** — Fondasi Portal | Inisialisasi portal Tekno AI Marketing (CRM Leads, AI Researcher, RSS Radar, Funnel, Outbound HITL, Master Harga, Case Study, GAS/Telegram, BCRYPT + CSRF). | Live |
| 2026-11-26 | `fbc2941` | **v1.1** — Tata Kelola Ops | Pembuatan `AGENTS.md`, `marketing/README.md`, dan aturan `.htaccess` blokir HTTP `403` untuk file `.md`. | Live |
| 2026-11-26 | `589792d` | **v1.2** — Hardening Keamanan | Proteksi SSRF untuk crawler & RSS, hardening XSS/rate-limit/quota, blokir `.git`/`.github`/`.md`. | Live |
| 2026-11-27 | `eff28fd` | **v1.3** — Upgrade PHP 8.3 | Pembaruan handler `.htaccess` root & `marketing/.htaccess` ke `ea-php83` (PHP 8.3.37). | Live |
| 2026-12-03 | `2c11e29` | **v1.4** — Polish UI & Markdown | Perbaikan *fixed sidebar* saat scroll & renderer Safe Markdown agar output AI rapi tanpa karakter `**` mentah. | Live |
| 2026-12-03 | `aad7426` | **v2.0** — Operasional Lapangan | Implementasi hasil wawancara Pak Bram: Kanban 7 tahap, checklist 4 item, wajib *Reason* pada `Stuck/Lost`, Timeline Kronologis, Mini-GDrive (`doc_view` HTTP 206 + kompresi foto), In-Page Preview Drive/YouTube, & Laporan Manajemen PDF/Excel. | Live |
| 2026-12-03 | `876ca6e` | **v3.0** — Anti-Autofill & RSS Preset | Proteksi input sensitif dari Chrome autofill (`readonly` unlock-on-focus), awal dukungan peran anggota & hapus anggota, preset 4 sumber berita B2B RI + deteksi PT otomatis. | Live |
| 2026-12-03 | `8beec6b` | **v3.1** — Workspace Drive & Sheet | Integrasi link Folder Google Drive Kantor & Sheet CRM Kantor lengkap dengan modal preview langsung di dalam halaman. | Live |
| 2026-12-04 | `c21b995`, `cc542b1` | **v4.0** — Lupa Password & Keamanan Akun | Dual Forgot Password (OTP Email 6 digit + Server Key `cms_admin_key`), lookup via email pemulihan unik, kartu Keamanan Akun mandiri, modal `+ Email` & `Reset Pass` (acak + salin), + QA Live penuh BE-1..BE-5. | Live |
| 2026-12-04 | `af8c616` | **v5.0** — Sesi Sliding 8 Jam | Perpanjangan masa sesi dari default cPanel 24 menit menjadi 8 jam (`28800`s) di folder terisolasi `marketing/data/sessions/` + auto `.htaccess`. | Live (terunggah bersama `af6e6d1`) |
| 2026-12-05 | `af6e6d1` | **v6.0** — De-Overengineering, Trash Bin & 4-Tier RBAC | Sidebar ringkas 5 menu + grup lipat `Alat Bantu (Opsional)`, Soft-Delete **Kotak Sampah (`trash.json`)**, 4-tier RBAC penuh (`Marketing`, `Ketua Marketing`, `CEO / Direksi`, `Admin IT`) + guardrail CEO vs Admin IT, PIC Marketing (`assigned_to`), & panel Pantauan BAST/Update Tim. | Live |
| 2026-12-10 | `7d121a8` | **v6.1** — Polish UX Dogfooding & Bugfix Riset | Perbaikan UX hasil simulasi menjadi Marketing: panduan Alur `1 → 2 → 3` (`Ringkasan` & `Cari Target Klien`), Bahasa Indonesia polos tanpa jargon `ICP`, hentikan auto-pollute RSS saat login, bar inline *Cari di Google + Tempel Website*, perbaikan `sig-analyze` URL berita, pembersihan duplikat PT berita (`Sah`/`Danareksa Resmi`), & perbaikan terpotongnya teks Strategi Pendekatan (`tkt_mkt_clean_sentence`). | Live |
| 2026-12-10 | `05dfc30` | **v6.1.1** — Fix Mobile `360x640` Clipping | Memperbaiki *horizontal overflow* / card clipping (`419.26px` -> `344px`) pada layar `360x640` di tab `Cari Target Klien` (`min-w-0` pada kolom grid, header `#research-search` `flex-wrap` + `w-full sm:w-48`, `#res-detail-url-input` `w-full min-w-0`, & `break-words`) + cache-buster `app.js?v=20261210b`. | Live (terverifikasi FTPS & `360x640`) |
| 2026-12-10 | *(rilis ini)* | **v6.2** — Fix Scraper Kontak & Modal AI Balas Cepat | Perbaikan ekstraktor kontak website (`750 KB` / prioritas halaman `/hubungi`/`/contact` / regex telepon RI `+62 (21) ...` & kode area / `wa.me` / `mailto:` / `cfemail`), perbaikan bug klik `Buka WhatsApp` kosong yang membuka `index.php#`, tambah input edit/simpan kontak inline (`lead_quick_contact_save`), deteksi nomor telepon kantor `(021)`, & tombol `Salin Email` / `Salin Draf WA` (`app.js?v=20261210c`). | Siap Deploy |

---

## 2. Log Detail Pengembangan & Thought Process per Iterasi

### 2026-12-10 — v6.2: Perbaikan Ekstraksi Kontak Website & UX Modal `AI Score & Balas` (`ADR-11`)
- **Pemicu & Akar Masalah (Laporan Langsung Saat Uji Coba Live):**
  - Meskipun website resmi target sudah dimasukkan (kasus nyata: `https://kiindonesia.com/`), portal mengembalikan email & nomor telepon kosong.
  - Saat prospek tanpa email/WA dibuka lewat **`AI Score & Balas`** (`#modal-lead-ai`), klik tombol hijau **`Buka WhatsApp (wa.me) dengan Draf`** justru membuka tab baru menuju `https://teknotama.com/marketing/index.php#`, dan staf tidak bisa langsung melengkapi kontak atau menyalin draf di dalam modal tersebut.
- **Hasil Diagnosa Teknis:**
  1. Beranda `https://kiindonesia.com/` berukuran `303.846` byte dan halaman `/hubungi-kami/` `229.111` byte, sedangkan batas fetch di `tkt_mkt_fetch_company_public_pages()` hanya `240.000` / `160.000` byte sehingga memotong HTML sebelum bagian footer kontak; selain itu `candidate_links` mengambil 2 tautan pertama (`/mengenal-danareksa/`, `/visi-misi/`) sebelum `/hubungi-kami/`.
  2. Pola telepon lama `/(?:tel:|href=["']tel:|\b)(?:\+?62|0)(?:21|8[1-9])[0-9\-\s\(\)]{6,15}/i` gagal karena `\b` sebelum `+` tidak cocok dengan `+62` dan `(?:21|8[1-9])` menolak format `+62 (21) 29555 888` serta kode wilayah kota lain.
  3. Di `#modal-lead-ai`, `<a id="btn-lead-open-wa" href="#" target="_blank">` tetap memiliki atribut `target="_blank"` saat `wa_url` kosong.
- **Perbaikan yang Diimplementasikan:**
  - `marketing/includes/researcher.php`: Menambahkan `CURLOPT_ENCODING => ''`, menaikkan batas baca (`750.000` B beranda, `450.000` B hingga 3 subpage), memprioritaskan link kontak (`/hubungi`, `/contact`, `/kontak`, `/lokasi`), mengekstrak `mailto:`, Cloudflare `data-cfemail`, `wa.me/`, `tel:`, serta normalisasi nomor Indonesia (`+62 (21) ...`, `(021)...`, `+6231...`, `08...`) dengan prioritas nomor HP/WA di urutan pertama & email berdomain host utama di urutan atas.
  - `marketing/api.php`: Memperkaya respons `lead_score_draft` (`lead_email`, `lead_whatsapp`), menambahkan endpoint `lead_quick_contact_save` untuk menyimpan kontak dari dalam modal AI, serta mengizinkan `lead_send_email` menerima update `email` & `whatsapp` inline dengan validasi `FILTER_VALIDATE_EMAIL`.
  - `marketing/index.php` & `marketing/assets/app.js` (`?v=20261210c`): Menambah form edit cepat `Email Tujuan Klien` + `No. WhatsApp / Telepon Tujuan`, tombol `Simpan Kontak ke Lead`, tombol `Salin Email` & `Salin Draf WA`, indikator otomatis apabila nomor yang terdeteksi adalah telepon kantor `(021)` bukan WA `08xx`, serta menghapus `target="_blank"` & mencegah navigasi `#` ketika nomor WA masih kosong (menampilkan toast dan memfokuskan input WA).
- **Verifikasi Terukur (Setelah Edit Terakhir):**
  - `php -l` seluruh 11 file `.php` di `marketing/`, `node --check marketing/assets/app.js`, dan `check_mkt_php83.php` (bebas sintaks 8.4/8.5 & kompatibel `7.2+`–`8.3.37`) **lulus tanpa error**.
  - `test_ki_extract.php` & `test_v6_rbac_trash.php`: berhasil mengekstrak `corporatesecretary@kiindonesia.com`, `ppid@kiindonesia.com`, `+62 (21) 29555 888`, & `+62 (21) 29555 777` dari salinan HTML penuh `kiindonesia.com`, memvalidasi `wa.me` + `cfemail` + prioritas link kontak, dan memvalidasi `lead_quick_contact_save` + `lead_send_email` (**`ALL_V6_RBAC_TRASH_UNIT_PASSED`**).
  - Chrome CDP E2E (`test_v6_ui_e2e.mjs`): memverifikasi `#btn-lead-open-wa` saat kosong tidak membuka `index.php#`, peringatan telepon kantor `(021)`, simpan kontak inline bertahan saat modal dibuka kembali, `0` error JS, dan **`0` horizontal overflow / clipping pada `360x640`** di semua 9 view + `#modal-lead-ai` + `#modal-trash` (**`ALL_V6_UI_E2E_PASSED`**).
  - Suite regresi PHP & E2E: `test_research_unit.php`, `test_v2_backend.php`, `test_v3_backend.php`, `test_v4_unit.php`, `test_v5_session.php`, `test_v4_forgot_pw.mjs`, `test_v3_e2e.mjs`, & `test_v2_e2e.mjs` seluruhnya lulus tanpa regresi.

### 2026-12-10 — v6.1 & v6.1.1 (`7d121a8`, `05dfc30`): Dogfooding UX Peran Marketing & Perbaikan Responsif Mobile `360x640`
- **Temuan Verifikasi Live `v6.1` (`7d121a8`) di Viewport Mobile `360x640`:**
  - Verifikator live mendapati seluruh fitur `v6.1` berjalan bersih dengan `0` JS error, namun saat dicek di viewport sempit **`360x640`**, kartu & `#res-detail-url-form` di tab `Cari Target Klien` melebar ke `419.26px` karena CSS Grid `lg:col-span-*` belum memakai `min-w-0`, baris judul `Daftar Calon Klien Diriset` + input `w-48` tidak `flex-wrap`, dan `#res-detail-url-input` memakai `flex-1` tanpa `min-w-0 w-full`.
- **Perbaikan `v6.1.1` (`05dfc30`):** Menambahkan `min-w-0` di seluruh kolom grid `lg:col-span-*` pada `marketing/index.php`, `flex-wrap` + `w-full sm:w-48` pada pencarian riset, `grid-cols-1 sm:grid-cols-2` pada form RSS, serta `w-full min-w-0` + `break-words` di renderer `app.js` (cache-buster `app.js?v=20261210b`). Terverifikasi di Chrome headless lokal (`maxRight <= 349.17px`, `offenders: []`) maupun verifikasi live server pasca-deploy FTPS (`360x640` & `1280x800`: `0` horizontal overflow, `0` clipping, `0` console error, PHP `8.3.37`, dan seluruh file data/secrets live utuh).

### 2026-12-10 — v6.1: Dogfooding UX Peran Marketing & Perbaikan Modul Cari Target Klien (`7d121a8`)
- **Pemicu & Observasi Lapangan (*Dogfooding*):**
  - Developer melakukan inisiatif mencoba menjadi staf Marketing langsung pada web produksi (`teknotama.com/marketing/`) agar memahami alur kerja pengguna non-IT.
  - Saat membuka menu **Cari Target Klien**, pengguna mengalami kebingungan yang membuktikan masalah UX (bukan sekadar latar belakang teknis):
    1. Daftar hasil riset otomatis terisi 5 kandidat dari berita RSS (`Auto Discovered`) saat baru login tanpa email/telepon/URL website, termasuk 3 entri duplikat PT yang sama (`PT Kawasan Industri Indonesia Sah`, `... Danareksa Resmi`, `... (Persero)`).
    2. Kotak **Strategi Pendekatan** terpotong tepat di tengah kata (`"... perubahan nama dan fokus bisnis sebag"`).
    3. Istilah teknis tersisa (`AI ACCOUNT INTELLIGENCE`, `ICP 75/100 (High Fit)`, `Promosikan ke Outbound (Auto-Draf)`, `Target Decision Maker`) serta ketiadaan panduan urutan langkah membuat tidak jelas kapan harus memakai *Email Perkenalan* vs *Pipeline & Site*.
    4. Klik **Riset Perusahaan** dari daftar berita memasukkan link `news.google.com` ke kolom website perusahaan, dan item berita tanpa URL tidak punya kolom edit cepat untuk menambahkan domain resminya.
- **Keputusan Desain (`ADR-10`):**
  1. **Alur Kerja Terpandu:** Menambahkan banner 3 langkah (`Cari & Analisa Website` → `Lengkapi Website Bila Dari Berita` → `Pilih Langkah Lanjut`) di `Cari Target Klien` serta strip **Alur Harian Tim** di `Ringkasan`. Form Batch & pengaturan RSS feed dilipat rapi (`<details>`) agar fokus panel kiri langsung ke form riset utama & tombol scan.
  2. **Bahasa Kerja Sehari-hari:** Mengganti istilah `ICP High Fit` → `Skor Kecocokan (Sangat Cocok)`, `Target Decision Maker` → `Jabatan Pengambil Keputusan`, `Promosikan ke Outbound` → `Buat Draf Email Perkenalan`, `Masukkan ke Lead Pipeline` → `Pindahkan ke Pipeline & Site`.
  3. **Hentikan Auto-Scan Senyap saat Login:** `loadBootstrap()` tidak lagi menembak `rss_auto_discover` otomatis saat portal kosong, sehingga akun baru tetap bersih sampai staf memang menekan **Scan Berita Peluang B2B**.
  4. **Perbaikan Kualitas Ekstraksi & Teks AI:** Menambahkan `tkt_mkt_clean_sentence()` (limit dinaikkan ke `1200` karakter + potong bersih di batas kalimat/kata), memperluas stop-words judul berita pada `tkt_mkt_extract_company_from_signal()`, dan melakukan deduplikasi kanonik lewat `tkt_mkt_canonical_company_key()`.
  5. **Alur Lengkapi Website & `sig-analyze`:** Menambahkan form inline `#res-detail-url-form` lengkap dengan tautan 1-klik **Cari Website di Google** langsung di detail perusahaan, serta mengarahkan link portal berita RSS ke kolom catatan (`#res-notes`) agar kolom website tetap bersih siap diisi domain perusahaan target.
- **File Diubah:** `marketing/includes/researcher.php`, `marketing/api.php`, `marketing/index.php`, `marketing/assets/app.js`, ditambah pembaruan dokumentasi.

### 2026-12-05 — v6.0: De-Overengineering UI, Soft-Delete Kotak Sampah, 4-Tier RBAC & PIC Marketing (`af6e6d1`)
- **Pemicu & Evaluasi Kritis:**
  - Setelah mengonfirmasi langsung ke Pak Bram bahwa tim marketing internal saat ini berjumlah **2–3 orang yang melapor langsung ke CEO**, tim menyadari arsitektur sebelumnya terlalu *overengineered*: 9 menu datar penuh istilah *enterprise* (`RevOps`, `HITL`, `TOFU/MOFU/BOFU`), CEO masih melihat form konfigurasi teknis server/Telegram/Logs, dan hak akses antarperan belum benar-benar dipisah di backend.
  - Muncul kebutuhan penting dari diskusi lapangan: staf marketing dalam tekanan kerja lapangan tidak boleh diblokir total saat ingin menghapus data/foto yang salah, tetapi perusahaan wajib terlindungi dari risiko kehilangan data permanen.
- **Keputusan Desain:**
  1. **Ringkasan Navigasi:** 5 menu utama (`Ringkasan`, `Pipeline & Site`, `Cari Target Klien`, `Laporan Manajemen`, `Pengaturan`) + grup lipat `<details id="sidebar-tools-group">` bernama **`Alat Bantu (Opsional)`** berisi 4 modul sekunder (`Kirim Email Prospek`, `Master Harga & Estimasi`, `Draf Studi Kasus AI`, `Analisa Funnel`).
  2. **Kotak Sampah (`data/trash.json`):** `lead_delete` & `doc_delete` memindahkan item ke `trash.json` **tanpa menghapus file di `data/uploads/`**. Semua peran bisa `Pulihkan (`trash_restore`)`; hanya `Ketua Marketing`, `CEO / Direksi`, dan `Admin IT` yang boleh `Hapus Permanen (`trash_purge`)`.
  3. **4-Tier RBAC Kompatibel Mundur:** Kode peran `staff`/`manager`/`ceo`/`admin` dipertahankan (zero breaking change untuk `users.json` live) dengan label UI `Marketing` / `Ketua Marketing` / `CEO / Direksi` / `Admin IT`. Peran `Ketua Marketing` sengaja tetap dipertahankan agar siap saat tim merekrut pimpinan marketing. Ditambahkan guardrail agar `CEO` tidak bisa membuat, mengubah, mereset, menonaktifkan, atau menghapus akun `Admin IT`, dan pengaturan teknis + System Logs khusus `Admin IT`.
  4. **PIC Marketing & Pantauan Eksekutif:** Field `assigned_to` otomatis terisi nama pembuat, tampil di Kanban/Tabel/Detail Site/Laporan/CSV, disertai kartu **Pantauan BAST & Update Terbaru Tim** di halaman `Ringkasan`.
- **File Diubah:** `marketing/includes/bootstrap.php`, `marketing/includes/auth.php`, `marketing/includes/projects.php`, `marketing/api.php`, `marketing/index.php`, `marketing/assets/app.js`, `marketing/assets/style.css`.
- **Verifikasi Terukur (Setelah Edit Terakhir):**
  - `php -l`: 11/11 file `.php` di `marketing/` lulus tanpa error/warning.
  - `node --check marketing/assets/app.js`: lulus (exit 0).
  - Unit & HTTP API Test (`test_v6_rbac_trash.php`): **81/81 PASS** (4 peran, guardrail CEO vs Admin IT, retensi file saat soft-delete, blokir 422 restore dokumen yatim, blokir 403 `staff` pada `trash_purge` & pricing, unlink fisik saat `manager` purge).
  - Chrome CDP E2E (`test_v6_ui_e2e.mjs`): **25/25 PASS** (desktop `1440x900` & mobile `390x844`, 0 horizontal overflow, 0 error JS).
  - Regresi penuh: `test_v4_unit.php` (22/22), `test_v5_session.php` (11/11), `test_v4_forgot_pw.mjs` (20/20), `test_v3_e2e.mjs` (14/14), `test_v2_e2e.mjs` (44/44) — **total 217/217 asersi lulus**.

### 2026-12-04 — v5.0: Perpanjangan Sesi Login 8 Jam (`af8c616`)
- **Pemicu:** Saat QA live di server produksi, sesi login terputus otomatis setelah ~24 menit akibat batas default `session.gc_maxlifetime = 1440` di shared hosting cPanel.
- **Keputusan Desain:** Menambahkan `tkt_mkt_session_lifetime()` (`28800` detik / 8 jam sliding window via `$_SESSION['_last_activity']`) dan memindahkan `session_save_path` ke folder terisolasi `marketing/data/sessions/` yang otomatis dibuatkan `.htaccess` (`Require all denied`).
- **Verifikasi:** `php -l` (11/11), `test_v5_session.php` (11/11 PASS: validasi 28800s, pembuatan `.htaccess`, refresh sliding activity, dan auto-expire >8 jam), plus regresi v4/v3/v2 lulus.

### 2026-12-04 — v4.0: Fitur Lupa Password Dual-Mode & QA Live Penuh (`c21b995`, `cc542b1`)
- **Pemicu:** Kebutuhan nyata pemulihan password mandiri bagi staf & CEO apabila lupa kredensial tanpa harus membongkar server cPanel.
- **Keputusan Desain:**
  - Halaman `login.php?mode=forgot` dengan 2 tab: **Kode OTP Email** (default, 6 karakter, 15 menit, lockout 5x salah, pencarian via username atau email pemulihan unik) dan **Kode Verifikasi Server** (`cms_admin_key` dari `teknotama_secrets.php`).
  - Kartu **Keamanan Akun & Email Pemulihan** (`#account-security-card`) untuk seluruh user, serta modal `+ Email` dan `Reset Pass` (generator acak + salin) untuk pengelola tim.
- **Hasil QA Live di `https://teknotama.com/marketing/` & `https://teknotama.com/kontak.html`:**
  - **BE-1 (Keamanan & Sesi):** Incognito redirect ke `login.php`, akses langsung `/marketing/data/leads.json` & `/marketing/includes/bootstrap.php` mengembalikan HTTP `403`, tambah/login/hapus akun uji bersih.
  - **BE-2 (Lead Pipeline & Auto-Scoring):** Input manual + sinkronisasi form survei publik `kontak.html` masuk otomatis ke CRM, modal AI Score & PII Masking terverifikasi.
  - **BE-3 (AI Researcher & RSS Radar):** Riset website publik berfungsi, proteksi SSRF menolak `http://127.0.0.1` dan `http://localhost`, impor batch & scan RSS berfungsi.
  - **BE-4 (Outbound & CSV):** Pengiriman email live & OTP live terkirim lewat cPanel `mail()`, kuota harian naik akurat, seluruh 7 ekspor CSV terunduh UTF-8 BOM.
  - **BE-5 (Master Harga, Case Study, Funnel, Logs):** Template harga, estimator, generator studi kasus, metrik funnel, & system logs terverifikasi; 0 error JS, 0 overflow mobile `390x844`; seluruh data uji dibersihkan kembali.

### 2026-12-03 — v2.0 & v3.0: Implementasi Hasil Wawancara Pak Bram (`aad7426`, `876ca6e`, `8beec6b`)
- **Pemicu:** Wawancara langsung dengan Pak Bram (2 Des 2026) yang mengarahkan portal agar benar-benar mendukung kerja lapangan marketing & teknisi serta kebutuhan pelaporan manajemen.
- **Keputusan Desain:** Kanban 7 tahap (*New Candidate* & *Existing Partner*, *Turnkey A–Z* vs *Jasa Pasang Saja*), checklist 4 tahap, wajib *Reason* saat `Stuck/Lost`, Timeline kunjungan kronologis, upload lokal terproteksi (`doc_view` HTTP 206) + kompresi foto browser, In-Page Preview Google Drive/YouTube & folder/sheet kantor, Laporan Manajemen Bulanan/Tahunan (CSV & PDF A4), anti-autofill Chrome pada form sensitif, dan preset 4 sumber RSS berita B2B RI.
- **Verifikasi:** `test_v2_e2e.mjs` (44/44 PASS) & `test_v3_e2e.mjs` (14/14 PASS).

### 2026-11-26 s.d. 2026-11-27 — v1.0 s.d. v1.3: Inisialisasi, Security Hardening & PHP 8.3 (`f9a7470`, `fbc2941`, `589792d`, `eff28fd`)
- **Keputusan Desain:** Membangun fondasi portal Rp 0 terpisah penuh dari SEO publik (`noindex, nofollow, noarchive`, GTM terpisah `GTM-NK99NBN3`), menetapkan SOP proteksi data live di `AGENTS.md`, menutup celah SSRF/XSS/rate-limit, serta menyelaraskan `.htaccess` dengan upgrade server cPanel ke PHP 8.3.37 (`ea-php83`).

---

## 3. Catatan Troubleshooting & Lessons Learned (Kendala Nyata & Solusi)

| # | Kendala yang Ditemui | Akar Masalah | Solusi Permanen |
| :--- | :--- | :--- | :--- |
| 1 | **Sesi login terputus tiap ~24 menit di cPanel live** | Shared hosting membersihkan folder `/tmp` bersama sesuai `gc_maxlifetime` default (1440s) situs lain. | Memindahkan `session_save_path` ke folder terisolasi `marketing/data/sessions/` (`.htaccess` deny) dengan sliding TTL 8 jam (`af8c616`). |
| 2 | **Chrome Autofill menimpa kolom Token Telegram / Username Anggota baru** | Browser mengabaikan `autocomplete="off"` pada input yang berdekatan dengan tipe `password`. | Memasang atribut `readonly data-no-autofill="1"` saat render awal dan membuka `readonly` hanya saat event `pointerdown`/`focus`/`keydown` (`876ca6e`). |
| 3 | **Output AI menampilkan tanda `**` mentah di UI** | Teks Markdown LLM dirender sebagai plain text sehingga tidak rapi dibaca manajemen. | Menulis parser `renderSafeMarkdown()` XSS-safe (escape HTML dulu baru format heading/bold/list) di `app.js` (`2c11e29`). |
| 4 | **Tampilan awal 9 menu terasa terlalu kompleks bagi tim 2–3 orang** | Terlalu banyak fitur *enterprise* tampil sejajar dengan jargon teknis (`RevOps`, `HITL`, `TOFU`). | Meringkas sidebar ke 5 menu utama + lipatan `Alat Bantu (Opsional)` dan memisahkan Pengaturan Admin IT vs CEO/Marketing (`af6e6d1`). |
| 5 | **Konflik antara keamanan data vs kecepatan kerja lapangan saat hapus item** | Memblokir total tombol hapus untuk Marketing menghambat di lapangan; hapus permanen langsung berisiko hilangnya foto/BAST. | Mengganti `lead_delete` & `doc_delete` menjadi **Soft-Delete Kotak Sampah (`trash.json`)** yang bisa dipulihkan semua peran, dengan `trash_purge` khusus Supervisor+ (`af6e6d1`). |
| 6 | **Kompatibilitas lintas versi PHP & keamanan produksi** | Transisi hosting dari `ea-php72` ke `ea-php83`, plus risiko menimpa data live saat upload FTP. | Menulis kode PHP bersih tanpa sintaks deprecation, menjalankan `php -l` sebelum setiap rilis, dan menegakkan daftar file terlarang ditimpa di `AGENTS.md` & setiap manifest deploy Ops Agent. |
| 7 | **Teks Strategi AI terpotong & duplikat PT dari judul berita RSS (`v6.1`)** | `tkt_mkt_clean_text(..., 450)` memotong karakter tepat di tengah kata (`sebag`), sedangkan regex judul berita tidak menghentikan tangkapan pada kata kerja berita (`Sah`, `Resmi`) dan tidak mendeteksi varian `(Persero)`. | Menambahkan `tkt_mkt_clean_sentence()` dengan batas `1200` karakter di batas kata/kalimat, stop-words judul berita Indonesia, dan deduplikasi kanonik `tkt_mkt_canonical_company_key()`. |
| 8 | **Kebingungan pengguna saat login pertama melihat `Auto Discovered` tanpa kontak & dua tombol tujuan (`v6.1`)** | `loadBootstrap()` memicu RSS auto-discover diam-diam, istilah `ICP`/`Outbound` belum membumi, dan tombol berita menempel link berita ke kolom website perusahaan. | Menghapus auto-scan saat login, melokalkan seluruh label UI ke bahasa kerja, menambah panduan Alur `1 → 2 → 3` + bar inline *Cari di Google & Cek Website*, dan memisahkan URL berita ke catatan (`7d121a8`). |
| 9 | **Card & `#res-detail-url-form` melebar ke `419.26px` di layar `360x640` (`v6.1.1`)** | CSS Grid item (`lg:col-span-5`/`7`) memakai default `min-width: auto`, header `w-48` tidak `flex-wrap`, dan `#res-detail-url-input` tanpa `min-w-0 w-full`. | Menambahkan `min-w-0` pada kolom grid, `flex-wrap` + `w-full sm:w-48`, `w-full min-w-0` + `break-words`, dan menguji *bounding-box right edge* di Chrome `360x640` (`maxRight <= 349.17px`). |
