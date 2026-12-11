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
| 2026-12-10 | `3d97257` | **v6.2** — Fix Scraper Kontak & Modal AI Balas Cepat | Perbaikan ekstraktor kontak website (`750 KB` / prioritas halaman `/hubungi`/`/contact` / regex telepon RI `+62 (21) ...` & kode area / `wa.me` / `mailto:` / `cfemail`), perbaikan bug klik `Buka WhatsApp` kosong yang membuka `index.php#`, tambah input edit/simpan kontak inline (`lead_quick_contact_save`), deteksi nomor telepon kantor `(021)`, & tombol `Salin Email` / `Salin Draf WA` (`app.js?v=20261210c`). | Live / Selesai |
| 2026-12-11 | *(rilis ini)* | **v7.0** — Otomasi Riset, Zero-Waste AI, SMTP Hibrida E3, Outbox Terpadu & Reminder Bell | Persistensi penuh `ai_draft` (`leads.json`), `last_coach` (`funnel_traffic.json`), & cache riset/outbound (0 token lintas login), profil pengirim + klien SMTP murni PHP terenkripsi `AES-256-GCM` (`smtp_mailer.php`), Multi-Tier Website Resolver (`Tavily`/`Serper`/Domain Probe + tombol `Auto-Cari Web`), Outbox Terpadu (`lead_queue_outbound` + `cron.php`), serta Lonceng Pengingat + Drawer Tugas Tanpa Scroll + WA Auto-Log (`app.js?v=20261211`). | Siap Deploy |

---

## 2. Log Detail Pengembangan & Thought Process per Iterasi

### 2026-12-11 — Rilis `v7.0`: Otomasi Website Resolver, Persistensi AI 0-Token, SMTP Hibrida E3, Outbox Terpadu & Lonceng Pengingat
- **Pemicu & Keputusan Arsitektur (Persetujuan Eksplisit User — Bagian 6 `IMPLEMENTATION_PLAN.md`):**
  - Setelah diskusi dan riset status Search API 2026 (Google Custom Search & Groq Compound deprecated; Tavily `1.000`/bln gratis tanpa CC terpilih), user menyetujui eksekusi **Fase 7A + 7B + 7C** termasuk penyatuan **`Kirim Email Prospek`** menjadi **`Outbox & Antrean Email`** terpadu.
- **Perubahan yang Diimplementasikan:**
  1. `marketing/includes/bootstrap.php` & `marketing/includes/auth.php`: Tambah enkripsi `AES-256-GCM` (`tkt_mkt_encrypt_secret` / `tkt_mkt_decrypt_secret` dengan key `cms_admin_key` atau `data/.app_key`), loader `tavily_api_key`/`serper_api_key`/`cron_secret`, serta hidrasi profil pengirim aman (`phone_wa`, `job_title`, `email_signature`, `smtp_mode`, `smtp_host`, `smtp_port`, `smtp_encryption`, `smtp_user`, `smtp_pass_set`) tanpa pernah membocorkan password terenkripsi ke session/browser JSON.
  2. `marketing/includes/smtp_mailer.php` *(baru)* & `marketing/includes/mailer_notifier.php`: Tambah klien SMTP murni PHP (STARTTLS `587` & SSL `465`, `AUTH LOGIN`, MIME UTF-8, PHP `7.2+` & `8.3` compatible), pengiriman hibrida `tkt_mkt_send_email_as_user()` (**Opsi E3**), pemroses antrean Outbox `tkt_mkt_process_outbound_queue()`, dan pengirim ringkasan pengingat harian per PIC `tkt_mkt_dispatch_daily_reminders()`.
  3. `marketing/includes/ai_proxy.php` & `marketing/includes/projects.php`: Tambah `tkt_mkt_lead_context_hash()`, signature staf di draf AI, dan persistensi objek penuh `ai_draft` di `leads.json`.
  4. `marketing/includes/researcher.php`: Tambah `tkt_mkt_find_official_website()` (`Tavily` → `Serper` → `Zero-Key Domain Probe`), filter domain berita/sosmed `tkt_mkt_is_blocked_discovery_domain()`, skor kandidat `tkt_mkt_rank_search_candidates()`, & top 3 `website_candidates[]`.
  5. `marketing/api.php` & `marketing/cron.php` *(baru)*: Zero-Waste AI Caching di `lead_score_draft`, `funnel_ai_coach`, `outbound_generate_draft`, & `research_analyze`; endpoint baru `lead_draft_save`, `lead_log_wa_outreach`, `lead_snooze_followup`, `lead_queue_outbound`, `outbound_process_queue`, `research_auto_resolve_site`, `account_smtp_test`, `reminders_test_dispatch`; serta `cron.php` (CLI atau HTTP ber-`cron_secret`, `403` bila tanpa secret).
  6. `marketing/index.php` & `marketing/assets/app.js` (`?v=20261211`): Tambah **Lonceng Pengingat Header (`#header-reminder-btn`) + Modal Tugas Hari Ini (`#modal-reminders`)** (filter `Tugas Saya`/`Semua Tim`, notif browser opsional, 1-klik `WA`/`AI & Email`/`Tunda +2 Hr`), badge cache DB vs **`Buat Ulang Draf AI`**, **`Jadwalkan Outbox`** di `#modal-lead-ai`, panel **Outbox & Antrean Email**, tombol **`Auto-Cari Web`** & pilihan kandidat website di `Cari Target Klien`, form profil WA/jabatan/SMTP Hibrida (preset Gmail/cPanel), serta input key Tavily/Serper/Cron untuk Admin IT.
- **Verifikasi Terukur (Setelah Edit Terakhir):**
  - `php -l` seluruh 13 file `.php` di `marketing/`, `node --check marketing/assets/app.js`, dan `check_mkt_php83.php` (**13/13 file PHP lulus kompatibilitas `7.2+` & `8.3.37` tanpa sintaks `8.4`/`8.5`**).
  - `test_v7_automation.php` (**`ALL_V7_AUTOMATION_UNIT_PASSED`**): memverifikasi enkripsi AES-256-GCM, peranking website resolver + filter berita/sosmed, pengiriman SMTP socket TCP penuh terhadap mock SMTP server lokal, perlindungan HTTP `403` `cron.php`, CLI `cron.php`, AI DB caching lintas logout/re-login, `funnel_ai_coach` DB cache, WA auto-log, snooze, & unified Outbox queue.
  - Chrome CDP E2E `test_v7_ui_e2e.mjs` (**`ALL_V7_UI_E2E_PASSED`**): Lonceng Pengingat tanpa scroll Kanban, pembedaan badge `Baru Dibuat AI` vs `Tersimpan DB (0 Token)`, Outbox terpadu, Snooze `+2 Hr`, preset SMTP Gmail + simpan terenkripsi, `0` JS error, serta **`0` horizontal overflow / card clipping di `360x640`** (`#view-outbound`, `#view-settings`, `#modal-reminders`).
  - Regresi penuh lulus 100% pasca-edit akhir: `test_research_unit.php`, `test_v2_backend.php`, `test_v3_backend.php`, `test_v4_unit.php`, `test_v5_session.php`, `test_v6_rbac_trash.php` (**`ALL_V6_RBAC_TRASH_UNIT_PASSED`**), `test_v6_ui_e2e.mjs` (**`ALL_V6_UI_E2E_PASSED`**), `test_v4_forgot_pw.mjs` (**`ALL_V4_E2E_PASSED`**), `test_v3_e2e.mjs` (**`ALL_V3_E2E_VERIFIED_PASSED`**), dan `test_v2_e2e.mjs` (**`ALL_V2_E2E_VERIFIED_PASSED`**).

### 2026-12-11 — RFC Draft `v7.0`: Analisis Ulang Menyeluruh (Otomasi Pencarian Website, Persistensi Hasil AI & Pengiriman Personal)
- **Pemicu:** Evaluasi strategis dari pengguna pasca-uji coba langsung (`dogfooding`) untuk meningkatkan efisiensi kerja marketing dari semi-manual menjadi sangat otomatis, namun tetap menghentikan implementasi kode terlebih dahulu agar seluruh keputusan arsitektur, biaya, dan risiko didiskusikan serta terdokumentasi secara matang.
- **Temuan Audit Kode Aktual (`v6.2`):**
  1. **Pencarian Website Resmi masih manual:** `tkt_mkt_run_rss_scan()` (`api.php:479–502`) dan `research_analyze` (`api.php:1467`) belum memiliki resolver otomatis untuk menemukan domain resmi dari nama perusahaan.
  2. **Pemborosan token AI terkonfirmasi di kode:** `lead_score_draft` (`api.php:1027–1046`) hanya menyimpan `ai_score`, `score_numeric`, dan `last_wa_draft` di `leads.json`, sedangkan `email_subject`, `email_body`, `score_reasons`, dan `next_step_tip` dibuang sehingga klik ulang lintas sesi selalu memanggil LLM baru; `funnel_ai_coach` (`api.php:1754–1768`) tidak disimpan ke disk sama sekali.
  3. **Pengirim Email masih generik & WA belum auto-log:** `tkt_mkt_send_email()` (`mailer_notifier.php:76–108`) mematok `From: noreply@teknotama.com` dan `Reply-To: admin@teknotama.com`, sementara `users.json` belum menyimpan nomor WA/jabatan/signature/SMTP opsional staf.
  4. **Batasan Server & Keamanan yang Didokumentasikan:** Larangan scraping Google HTML langsung (CAPTCHA/429), larangan spoofing `From: @gmail.com` via PHP `mail()` (gagal SPF/DMARC), ketiadaan daemon Node/Docker 24/7 di cPanel untuk Baileys/WAHA, serta risiko banned ToS WhatsApp untuk gateway tidak resmi.
- **Hasil Verifikasi Search API 2026 & Keputusan Terkunci Bersama User:**
  1. **Search API (`Auto-Discovery Website`):** Verifikasi status terkini menunjukkan **Google Custom Search JSON API sudah deprecated** (tutup pendaftar baru, mati total 1 Jan 2027), **Groq `groq/compound` sudah retired**, **Brave Search API mewajibkan kartu kredit**, dan **Gemini 3+ Search Grounding** dibatasi pada free tier tanpa billing. Pilihan terbaik **Rp 0 tanpa kartu kredit** adalah **Tavily AI Search API (`1.000` query/bulan reset bulanan)** sebagai jalur utama + **Serper.dev (`2.500` gratis)** / fallback domain probing.
  2. **Email (`Opsi E3 — Hibrida`):** Default `@teknotama.com` + `From Name`/`Reply-To`/signature staf, ditambah koneksi opsional **SMTP per-akun** (`@teknotama.com` cPanel SMTP atau Gmail App Password terenkripsi `AES-256-GCM`).
  3. **WhatsApp & Pengingat (`Opsi W3 + Active Follow-Up Reminder`):** Tetap `wa.me` 1-klik resmi + auto-log, ditambah **Lonceng Notifikasi Header + Panel Fokus *"Tugas Follow-Up Hari Ini"*** (aksi 1-klik WA/Email/Tunda tanpa perlu scroll Kanban) serta **Pengingat Harian `08:30 WIB` ke Email/Telegram per PIC** via cPanel Cron Job.
  4. **Guardrail & Urutan Eksekusi:** Tetap memakai *Automated Prep + 1-Klik Approve / Antrean Terjadwal* untuk menjaga reputasi perusahaan; dikerjakan bertahap **Fase 7A → 7B → 7C**.
- **Tindak Lanjut:** Blueprint terkunci telah ditulis lengkap pada **Bagian 6** [IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md). Nol baris kode diubah; menunggu lampu hijau eksplisit dari user sebelum memulai coding **Fase 7A**.

### 2026-12-10 — v6.2 (`3d97257`): Perbaikan Ekstraksi Kontak Website & UX Modal `AI Score & Balas` (`ADR-11`)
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
