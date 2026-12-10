# Rencana Pengembangan & Catatan Keputusan Arsitektur (Implementation Plan & ADR)

**Proyek:** Tekno AI Marketing (`https://teknotama.com/marketing/`)  
**Perusahaan:** PT Teknotama Prakarsa Mulia  
**Repository:** `Magang-Teknotama` (branch `main`)  
**Terakhir Diperbarui:** 2026-12-10 (Baseline rilis `v6.2` — perbaikan ekstraksi kontak scraper & UX modal balas cepat AI)  
**Dokumen Terkait:** [README.md](./README.md) &bull; [LOGS.md](./LOGS.md) &bull; [../AGENTS.md](../AGENTS.md)

> Dokumen ini berfungsi sebagai acuan resmi pengembangan, dokumentasi *thought process*, serta bahan pertanggungjawaban teknis dan bisnis selama program magang. Setiap perubahan arsitektur, hak akses, atau struktur menu wajib dicatat di sini dan dilogkan di `LOGS.md`.

---

## 1. Konteks Bisnis & Kebutuhan Riil Lapangan

Pengembangan portal ini diselaraskan langsung dengan kebutuhan operasional PT Teknotama Prakarsa Mulia berdasarkan:

1. **Wawancara CEO / CTO (Pak Bram, 2 Desember 2026):**
   - Membutuhkan pendataan *New Candidate* (prospek baru) sekaligus *Existing Partner* (klien lama / cabang proyek berulang) lengkap dengan skema *Turnkey A–Z* vs *Jasa Pasang Saja* dan jumlah cabang.
   - Membutuhkan pelacakan progres bergaya papan Kanban (Trello/Redmine) dengan catatan **Reason** kronologis di setiap kunjungan/tindak lanjut agar anggota tim tidak mengulang pertanyaan yang sama kepada klien.
   - Membutuhkan kartu site yang ramah HP (mobile-friendly) dengan akses cepat Google Maps, WhatsApp, dan Telepon PIC.
   - Membutuhkan fasilitas penyimpanan dokumentasi lapangan (**Mini-GDrive internal**: foto, PDF BAST, video pendek, dan preview link Google Drive/YouTube tanpa pindah tab) supaya direksi/admin kantor dapat memverifikasi kelengkapan BAST sebelum penagihan (*billing*).
   - Membutuhkan **Laporan Manajemen Bulanan & Tahunan** yang dapat diunduh sebagai Excel (CSV) maupun dicetak langsung sebagai PDF A4 rapi.
2. **Konfirmasi Skala Tim Aktual (WhatsApp Pak Bram, 4 Desember 2026):**
   - Jumlah tim marketing internal saat ini adalah **2–3 orang**, dan seluruhnya **melapor langsung ke CEO (Pak Bram)**.
   - Saat ini belum ada posisi Ketua Marketing aktif, tetapi posisi tersebut direncanakan segera hadir sehingga struktur sistem harus **siap menampung peran Ketua Marketing tanpa migrasi ulang**, sementara tampilan sehari-hari tetap sederhana dan bebas kompleksitas *enterprise* yang berlebihan.

---

## 2. Arsitektur Sistem & Batasan Kapasitas

```mermaid
flowchart LR
    subgraph Client["Browser Desktop & Mobile (2–5 User Aktif)"]
        UI["index.php + login.php\nTailwind CDN + Vanilla JS"]
    end

    subgraph Server["cPanel / LiteSpeed — PHP 8.3.37 (ea-php83)"]
        API["api.php\nSession 8h + CSRF + 4-Tier RBAC"]
        DATA["data/*.json (Atomic flock)\nleads, users, trash, pricing, logs"]
        UP["data/uploads/ (HTTP 403)\nStream via doc_view (HTTP 206)"]
        SESS["data/sessions/ (HTTP 403)\nIsolated 8h Sessions"]
        SEC["../teknotama_secrets.php\nAI Keys & cms_admin_key"]
    end

    subgraph External["Layanan Eksternal Opsional (Stack Rp 0)"]
        AI["LLM Free-Tier (PII Masked)\nGroq -> Gemini -> OpenRouter -> Fallback"]
        MAIL["cPanel mail() — OTP & Email Prospek"]
        GWS["Google Drive / Sheets / Telegram (Opsional)"]
    end

    UI <-->|"HTTPS + JSON + CSRF"| API
    API <--> DATA
    API <--> UP
    API <--> SESS
    API --> SEC
    API -->|"PII Disamarkan"| AI
    API --> MAIL
    API -.-> GWS
```

### Estimasi Kapasitas Nyaman (Baseline Produksi Saat Ini)
| Komponen | Kapasitas Aman Saat Ini | Catatan & Batas Scaling |
| :--- | :--- | :--- |
| **Tim Aktif Bersamaan (Concurrency)** | **2–10 user harian** (ideal untuk tim 2–5 orang) | Penyimpanan JSON memakai *atomic lock* (`LOCK_EX` + `rename`); bila user bersamaan >15 atau jumlah lead >1.500 baris, rencanakan migrasi ke SQLite/MySQL. |
| **AI Free-Tier (Groq / Gemini / OpenRouter)** | **±50–150 aksi AI/hari** + fallback heuristik lokal | Rate limit per user aktif (`20` draft/10 mnt, `15` riset/10 mnt, `15` studi kasus/10 mnt). Jika kuota cloud habis, sistem otomatis turun ke mesin lokal tanpa crash. |
| **Email Keluar (`mail()` cPanel)** | **Default 25 email prospek/hari** (dapat diatur Admin IT hingga 200) | Dibatasi sengaja agar reputasi domain `teknotama.com` tetap bersih dari blacklist spam. |
| **Penyimpanan Lampiran (`data/uploads/`)** | Foto ≤5 MB (auto-kompresi klien), PDF ≤5 MB, Video ≤10 MB | Video berdurasi panjang diarahkan ke link Google Drive yang tetap bisa di-preview langsung di dalam portal. |

---

## 3. Catatan Keputusan Arsitektur (Architecture Decision Records / ADR)

Bagian ini mendokumentasikan **thought process** di balik setiap keputusan besar yang diambil agar mudah diaudit dan dipertanggungjawabkan.

### ADR-01: Penyimpanan JSON Atomik + File Terproteksi vs Database MySQL
- **Masalah:** Perusahaan menginginkan portal operasional berbiaya **Rp 0** di shared hosting cPanel yang cepat dideploy, mudah dibackup, dan tidak memerlukan konfigurasi database kompleks.
- **Opsi Dipertimbangkan:** (A) MySQL/MariaDB + ORM/migrasi tabel; (B) JSON file store terproteksi `.htaccess 403` + `flock()` + rename atomik.
- **Keputusan:** Memilih **Opsi B** untuk fase awal tim 2–5 orang.
- **Alasan & Mitigasi:** Nol biaya tambahan, zero dependency di server cPanel, backup cukup menyalin folder `data/`, dan seluruh akses langsung HTTP diblokir `403`. Risiko *race condition* dimitigasi dengan penulisan atomik (`temp file` + `LOCK_EX` + `rename`). Jika skala tumbuh >1.000 proyek aktif atau >15 user simultan, lapisan baca/tulis sudah terpusat di `tkt_mkt_read_json()` / `tkt_mkt_write_json()` sehingga mudah dimigrasi ke SQLite/MySQL tanpa merombak frontend.

### ADR-02: AI Proxy Server-Side Multi-Provider + PII Masking
- **Masalah:** API key LLM tidak boleh bocor ke browser, dan data kontak pribadi klien (email/nomor HP) tidak layak dikirim mentah ke layanan LLM free-tier.
- **Keputusan:** Seluruh pemanggilan AI berjalan di server (`includes/ai_proxy.php`) membaca key dari `../teknotama_secrets.php`, menerapkan **PII Masking** otomatis sebelum prompt keluar, menggunakan rantai fallback **Groq → Gemini → OpenRouter → Local Heuristic Engine**, dan memberi transparansi *Audit Masking PII* di UI.
- **Konsekuensi:** Jika salah satu provider free-tier down atau terkena limit, staf lapangan tetap bisa menghasilkan draf tanpa gagal.

### ADR-03: Kanban 7 Tahap, Wajib *Reason*, Timeline, & Internal Mini-GDrive
- **Masalah:** Hasil wawancara Pak Bram menunjukkan tim lapangan sering kehilangan konteks alasan proyek berhenti (*stuck*) dan direksi kesulitan mengecek foto/BAST sebelum penagihan.
- **Keputusan:** Menyediakan 7 tahap pipeline, checklist 4 titik (`Follow-Up`, `Meeting`, `Site Visit`, `BAST Lengkap`), validasi wajib isi *Reason* saat status diubah ke `Stuck / Lost` (HTTP `422` bila kosong), timeline kronologis per site, serta upload lokal terproteksi (`doc_view` dengan HTTP `206 Range` untuk streaming video) + *in-page embed preview* untuk Google Drive/YouTube.

### ADR-04: Pemulihan Password Dual-Mode (OTP Email + Server Key)
- **Masalah:** Pengguna (termasuk admin/staf lapangan) dapat lupa password, sementara server tidak memakai layanan SMTP berbayar.
- **Keputusan:** Membangun `login.php?mode=forgot` dengan 2 jalur:
  1. **Tab Default — Kode OTP Email:** Mengirim OTP 6 karakter via cPanel `mail()`, berlaku 15 menit, hash BCRYPT, lockout otomatis setelah 5 percobaan salah, dan mendukung pencarian berdasarkan username atau email pemulihan unik.
  2. **Tab Cadangan — Kode Verifikasi Server (`cms_admin_key`):** Jalur darurat resmi untuk Admin IT apabila email pemulihan belum diisi atau email kantor bermasalah.
- **Pelengkap UX:** Kartu `#account-security-card` di Pengaturan untuk semua user (atur email pemulihan & ganti password sendiri) serta modal `+ Email` dan `Reset Pass` (dengan generator password acak) untuk pengelola tim.

### ADR-05: Perpanjangan Sesi Sliding 8 Jam di Direktori Terisolasi
- **Masalah:** Konfigurasi default PHP di shared hosting cPanel membersihkan file sesi di `/tmp` setiap **24 menit** (`session.gc_maxlifetime = 1440`), sehingga tim marketing berisiko ter-logout di tengah kerja lapangan.
- **Opsi Dipertimbangkan:** (A) Hanya mengubah `ini_set('session.gc_maxlifetime')` di `/tmp` bersama; (B) Memindahkan `session_save_path` ke direktori terisolasi `marketing/data/sessions/` dengan `.htaccess` `Require all denied` + durasi sliding 8 jam (`28800` detik).
- **Keputusan:** Memilih **Opsi B** (`includes/auth.php`).
- **Alasan:** Pada shared hosting, garbage collector situs lain di `/tmp` tetap akan menghapus sesi setelah 24 menit walau `ini_set` dinaikkan. Direktori sesi terisolasi menjamin sesi benar-benar bertahan 8 jam tanpa gangguan, tetap aman (`HttpOnly`, `SameSite=Strict`, `Secure` di HTTPS), dan otomatis kedaluwarsa jika idle >8 jam.

### ADR-06: De-Overengineering Antarmuka (9 Menu Datar → 5 Menu Utama + Lipatan Alat Bantu)
- **Masalah:** Setelah evaluasi ulang bersama user terhadap skala riil tim (2–3 marketing melapor ke CEO), tampilan awal dengan 9 menu datar dan istilah teknis (`RevOps`, `HITL`, `TOFU/MOFU/BOFU`, `Stack Rp 0`) terasa terlalu ramai dan *overengineered* bagi staf non-IT dan CEO.
- **Opsi Dipertimbangkan:** (A) Menghapus permanen modul Funnel, Master Harga, Studi Kasus, dan Outbound; (B) Meringkas navigasi menjadi **5 menu utama harian** dan memindahkan 4 modul opsional ke grup lipat **`Alat Bantu (Opsional)`** (tertutup secara default) sambil mengganti jargon ke bahasa Indonesia operasional.
- **Keputusan:** Memilih **Opsi B** (disetujui user 4 Desember 2026).
- **Alasan:** Menurunkan beban kognitif pengguna baru secara drastis saat login pertama, tanpa membuang kode modul bernilai tinggi yang sudah teruji apabila suatu saat dibutuhkan tim.

### ADR-07: 4-Tier RBAC Asli & Kompatibilitas Kode Peran Lama
- **Masalah:** Sebelumnya, 4 peran sudah ada di pilihan UI (`admin`, `ceo`, `manager`, `staff`), tetapi di backend hanya terbagi 2 lapis (`privileged = admin|ceo` vs `lainnya`), sehingga CEO masih melihat form teknis server/Telegram/Logs, dan `manager` belum memiliki pembedaan hak dari `staff`. Di sisi lain, struktur tim saat ini baru memiliki **Marketing** dan **CEO**, namun peran **Ketua Marketing** tetap dibutuhkan segera saat tim berkembang.
- **Keputusan:** Mempertahankan kode peran internal (`staff`, `manager`, `ceo`, `admin`) agar **100% kompatibel mundur** dengan `users.json` live, mengganti label UI menjadi istilah bisnis yang tepat, dan menegakkan 4 tingkat izin secara ketat di **backend (`api.php`) maupun UI (`index.php` + `app.js`)**:
  - `staff` → **Marketing**
  - `manager` → **Ketua Marketing** *(siap pakai saat posisi terisi)*
  - `ceo` → **CEO / Direksi** *(tampilan eksekutif bersih + manajemen tim, tanpa form teknis & tanpa izin menyentuh akun `Admin IT`)*
  - `admin` → **Admin IT** *(khusus pengelolaan teknis: Profil Bisnis, Integrasi Telegram/Drive/GAS, System Logs, & manajemen akun Admin IT)*

### ADR-08: Soft-Delete Kotak Sampah (`trash.json`) vs Hard-Block Delete untuk Marketing
- **Masalah:** Ada kekhawatiran staf Marketing tidak sengaja menghapus Lead/Site atau dokumen BAST di lapangan. Namun, memblokir tombol hapus secara keras untuk Marketing justru berisiko menghambat operasional saat kondisi lapangan penuh tekanan (misal salah unggah foto atau duplikat data).
- **Opsi Dipertimbangkan:** (A) Memblokir `lead_delete` & `doc_delete` dengan HTTP `403` untuk Marketing; (B) Mengubah hapus menjadi **Soft-Delete ke Kotak Sampah (`data/trash.json`)** + catatan audit di `system_logs.json`, di mana semua peran boleh menghapus & memulihkan, sedangkan **Hapus Permanen (`trash_purge`)** khusus `Ketua Marketing`, `CEO / Direksi`, dan `Admin IT`.
- **Keputusan:** Memilih **Opsi B** (usulan & persetujuan langsung dari user pada 4 Desember 2026).
- **Alasan & Detail Teknis:**
  - Saat `lead_delete` atau `doc_delete` dijalankan, salinan penuh dipindahkan ke `trash.json` beserta timestamp & pelakunya, sedangkan **file fisik di `data/uploads/` TIDAK dihapus**.
  - Memulihkan dokumen (`trash_restore`) saat Lead induknya masih di Kotak Sampah dicegah dengan pesan jelas (HTTP `422`) agar data tidak yatim (*orphaned*).
  - File fisik baru dihapus permanen (`@unlink`) saat `trash_purge` dipanggil oleh Supervisor+, setelah pemeriksaan referensi silang (`tkt_mkt_is_upload_referenced()`).

### ADR-09: PIC Marketing (`assigned_to`) & Pantauan Eksekutif di Ringkasan
- **Masalah:** Dengan 2–3 staf marketing yang melapor langsung ke CEO, Pak Bram perlu segera mengetahui siapa penanggung jawab setiap site, proyek Deal mana yang BAST-nya belum lengkap, serta update kunjungan terbaru tanpa harus membuka kartu satu per satu.
- **Keputusan:** Menambahkan field `assigned_to` (**PIC Marketing**, otomatis terisi nama pembuat, editable lewat dropdown tim, tampil di Kanban, Tabel, Detail Site, Laporan Manajemen, dan CSV) serta kartu **Pantauan BAST & Update Terbaru Tim** langsung di halaman `Ringkasan`.

### ADR-10: UX Dogfooding & Pembersihan Bahasa `Cari Target Klien` (`v6.1` — 10 Des 2026)
- **Masalah (Ditemukan Saat Pengembang Simulasi Menjadi Marketing):** Saat mencoba peran staf marketing di halaman `Cari Target Klien`, pengguna non-IT mengalami kebingungan oleh 4 masalah nyata:
  1. Login bersih langsung menampilkan 5 kandidat PT otomatis dari Google News RSS (`Auto Discovered`) tanpa website/email/telepon, plus 3 entri duplikat perusahaan yang sama karena judul berita terpotong di kata kerja (`... Sah`, `... Danareksa Resmi`, `... (Persero)`).
  2. Teks `Strategi Pendekatan` terpotong di tengah kata (`... fokus bisnis sebag`) akibat pemotongan karakter `450` byte di `researcher.php`.
  3. Tidak ada panduan alur langkah `1 → 2 → 3` dan istilah `AI ACCOUNT INTELLIGENCE`, `ICP High Fit`, `Promosikan ke Outbound`, dan `Target Decision Maker` membingungkan staf lapangan.
  4. Kandidat dari berita tidak memiliki input inline untuk menempelkan website resminya, dan klik `Riset Perusahaan` pada berita justru mengisi URL berita `news.google.com` ke kolom website perusahaan.
- **Keputusan & Alasan:**
  1. Menambah banner panduan **Alur Kerja `1 → 2 → 3`** di `Cari Target Klien` dan strip **Alur Harian Tim** di `Ringkasan`, melokalkan label ke bahasa kerja sehari-hari (`Skor Kecocokan: Sangat Cocok`, `Buat Draf Email Perkenalan`, `Pindahkan ke Pipeline & Site`), serta melipat form sekunder Batch & RSS feeds.
  2. Menghentikan pemanggilan otomatis `rss_auto_discover` saat login awal agar halaman target tetap bersih sampai staf menekan **Scan Berita Peluang B2B**.
  3. Menambahkan pemotong kata-utuh `tkt_mkt_clean_sentence()` (limit dinaikkan ke `1200`), stop-words judul berita di `tkt_mkt_extract_company_from_signal()`, serta deduplikasi kanonik `tkt_mkt_canonical_company_key()`.
  4. Menyediakan bar inline **Cari Website di Google + Tempel URL & Cek Website** di panel detail calon klien, dan mengarahkan URL berita RSS ke kolom catatan referensi agar tidak meng-crawl portal berita.

### ADR-11: Perbaikan Ekstraksi Kontak Website & Guardrail Modal Balas Cepat AI (`v6.2` — 10 Des 2026)
- **Masalah (Temuan Lapangan di `https://kiindonesia.com/` & `#modal-lead-ai`):**
  1. Saat meriset website korporat WordPress/modern berukuran >240 KB (misalnya `https://kiindonesia.com/` homepage `~303 KB` dan `/hubungi-kami/` `~229 KB`), email dan telepon di footer tidak ikut terbaca karena batas fetch `tkt_mkt_fetch_company_public_pages()` terhenti di `240 KB` / `160 KB` subpage dan pilihan `candidate_links` mengambil 2 link navigasi terawal (`/mengenal-danareksa/`, `/visi-misi/`) alih-alih memprioritaskan halaman `/hubungi-kami/` / `/kontak/`.
  2. Regex telepon di `tkt_mkt_extract_company_intel_from_html()` gagal membaca format telepon Indonesia berkurung atau berkode wilayah non-Jakarta seperti `+62 (21) 29555 888` dan `+6231 8439981` (diakibatkan batas `\b` sebelum karakter `+` dan pola ketat `(?:21|8[1-9])`), serta belum mendahulukan tautan `wa.me/` maupun mendekode `mailto:` / `data-cfemail`.
  3. Ketika lead hasil riset dipromosikan ke `Pipeline & Site` tanpa email/WA lalu pengguna membuka modal **`AI Score & Balas`** (`#modal-lead-ai`): klik **`Buka WhatsApp (wa.me) dengan Draf`** justru membuka tab baru menuju `https://teknotama.com/marketing/index.php#` (karena `<a id="btn-lead-open-wa" href="#" target="_blank">` tidak dicegah saat nomor kosong), dan staf tidak memiliki input di dalam modal untuk melengkapi Email/WA atau menyalin draf untuk formulir kontak website target.
- **Keputusan & Alasan:**
  1. Menaikkan batas baca aman crawler publik di `researcher.php` (`750 KB` beranda, `450 KB` per subpage hingga 3 subpage), menambahkan `CURLOPT_ENCODING => ''`, memprioritaskan tautan `/hubungi`/`/contact`/`/kontak` di urutan atas, memprioritaskan email berdomain host utama, mendekode `mailto:` & Cloudflare `data-cfemail`, menyapu `<script|style|noscript|svg>` sebelum pencocokan telepon teks, mengekstrak `wa.me/` & `tel:`, dan menormalisasi seluruh nomor Indonesia (mengurutkan nomor WA `08xx` sebelum telepon kantor `021/031/024`).
  2. Menambahkan input **`Email Tujuan Klien`** (`#ai-lead-to-email`), **`No. WhatsApp / Telepon Tujuan`** (`#ai-lead-to-wa`), tombol **`Simpan Kontak ke Lead`** (`api.php?action=lead_quick_contact_save`), tombol cepat **`Salin Email`** & **`Salin Draf WA`** (berguna saat website klien hanya menyediakan web contact form), deteksi otomatis nomor telepon kantor `(021)` vs nomor HP/WA `08xx`, serta mengizinkan override email/WA langsung saat klik `Kirim Email` (`lead_send_email`).
  3. Menghapus `target="_blank"` statis pada `#btn-lead-open-wa` saat nomor WA kosong dan menambahkan pencegahan klik (`preventDefault()` + fokus otomatis ke `#ai-lead-to-wa` + toast jelas) sehingga portal **tidak pernah lagi membuka tab baru ke `index.php#`**.

---

## 4. Matriks Hak Akses (RBAC) Saat Ini

| Fitur / Aksi | Marketing (`staff`) | Ketua Marketing (`manager`) | CEO / Direksi (`ceo`) | Admin IT (`admin`) |
| :--- | :---: | :---: | :---: | :---: |
| Ringkasan, Pantauan BAST & Update Tim | Ya | Ya | Ya | Ya |
| Pipeline & Site (Tambah, Edit, Kanban, Checklist, Timeline, Upload BAST) | Ya | Ya | Ya | Ya |
| Cari Target Klien, Radar RSS, AI Draf & Kirim Email/WA Langsung | Ya | Ya | Ya | Ya |
| Laporan Manajemen (Filter Bulanan/Tahunan, Unduh Excel CSV, Cetak PDF) | Ya | Ya | Ya | Ya |
| Soft-Delete Lead/Site & Dokumen ke Kotak Sampah | Ya | Ya | Ya | Ya |
| Buka Kotak Sampah & **Pulihkan** Data Terhapus | Ya | Ya | Ya | Ya |
| **Hapus Permanen** dari Kotak Sampah (Hapus File Fisik) | Tidak (`403`) | **Ya** | **Ya** | **Ya** |
| Master Harga — Lihat Tabel & Pakai Kalkulator Estimasi | Ya (Baca) | Ya | Ya | Ya |
| Master Harga — Tambah / Edit / Hapus / Muat Template Harga | Tidak (`403`) | **Ya** | **Ya** | **Ya** |
| Keamanan Akun Sendiri (Email Pemulihan OTP & Ganti Password) | Ya | Ya | Ya | Ya |
| Manajemen Anggota Tim (`Marketing`, `Ketua Marketing`, `CEO`) | Tidak (`403`) | Tidak (`403`) | **Ya** | **Ya** |
| Kelola / Buat / Reset / Hapus Akun `Admin IT` | Tidak (`403`) | Tidak (`403`) | Tidak (`403`) | **Ya** |
| Profil Bisnis, Integrasi Telegram/Drive/Google Sheets, System Logs & Logs CSV | Tidak (`403`) | Tidak (`403`) | Tidak (`403`) | **Ya** |

---

## 5. Status Milestone & Roadmap Lanjutan

### Sudah Selesai & Terverifikasi
- [x] **v1 (26–27 Nov 2026):** Core Portal CRM, AI Researcher, RSS Radar, Funnel, Outbound, Master Harga, Case Study, Security Hardening, & Upgrade `ea-php83`.
- [x] **v2 (3 Des 2026):** Kanban 7 Tahap, Wajib *Reason*, Activity Timeline, Internal Mini-GDrive + In-Page Preview, Laporan Manajemen PDF/CSV.
- [x] **v3 (3 Des 2026):** Anti-Autofill Chrome, Preset RSS B2B Auto-Discovery, Integrasi Workspace Google Drive & Sheet CRM.
- [x] **v4 (4 Des 2026):** Dual Forgot Password (OTP Email + Server Key), Keamanan Akun Mandiri, Modal Email & Reset Password Anggota, QA Live penuh BE-1..BE-5.
- [x] **v5 (4 Des 2026):** Perpanjangan Sliding Session 8 Jam di direktori sesi terisolasi `data/sessions/`.
- [x] **v6 (5 Des 2026):** Penyederhanaan Sidebar 5 Menu + Lipatan Alat Bantu, Soft-Delete Kotak Sampah, 4-Tier RBAC Penuh + Guardrail CEO vs Admin IT, PIC Marketing (`assigned_to`), & Panel Pantauan BAST/Update Tim di Ringkasan.
- [x] **v6.1 (10 Des 2026):** Perbaikan UX hasil *dogfooding* peran Marketing: alur panduan `1 → 2 → 3`, Bahasa Indonesia polos di `Cari Target Klien`, penghentian auto-seed berita saat login bersih, inline bar *Cari di Google & Cek Website*, perbaikan bug `sig-analyze` URL berita, pemotong kalimat utuh `tkt_mkt_clean_sentence()`, serta deduplikasi PT berita `tkt_mkt_canonical_company_key()`.
- [x] **v6.2 (10 Des 2026):** Perbaikan ekstraksi kontak website korporat (`researcher.php` 750 KB / prioritas `/hubungi-kami` / normalisasi telepon Indonesia + `wa.me` + `mailto:` + `cfemail`), edit & simpan kontak inline langsung di `#modal-lead-ai`, deteksi telepon kantor `(021)` vs HP/WA `08xx`, tombol salin draf, serta perbaikan bug `#btn-lead-open-wa` agar tidak membuka tab baru `index.php#`.

### Backlog Terencana (Hanya Dikerjakan Bila Dibutuhkan Bisnis)
- [ ] **Filter Pipeline per PIC Marketing:** Menambahkan dropdown filter PIC di toolbar `Pipeline & Site` apabila jumlah proyek aktif sudah >30 kartu agar tiap staf cepat memfilter site miliknya.
- [ ] **Pengingat Otomatis H+3/H+7 via Telegram / Email:** Aktivasi trigger harian di `gas/Code.gs` setelah tim marketing rutin mengisi data live di produksi.
- [ ] **Auto-Purge Kotak Sampah (Retensi 30/90 Hari):** Opsi pembersihan berkala agar kapasitas disk hosting tetap lega bila lampiran terhapus menumpuk.
- [ ] **Migrasi Penyimpanan ke SQLite / MySQL:** Hanya dievaluasi jika jumlah tim melampaui >10–15 user aktif bersamaan atau jumlah lead/site melampaui >1.500 entri.
