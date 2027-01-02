# Rencana Pengembangan & Catatan Keputusan Arsitektur (Implementation Plan & ADR)

**Proyek:** Tekno AI Marketing (`https://teknotama.com/marketing/`)  
**Perusahaan:** PT Teknotama Prakarsa Mulia  
**Repository:** `Magang-Teknotama` (branch `main`)  
**Terakhir Diperbarui:** 2027-01-02 (Implementasi & Verifikasi Penuh `v10.0` **`TeknoAnalyticSystem` (`TAS`)** — Mesin Analitik Mandiri First-Party Lintas 5 Zona Publik + Mode Pembanding Side-by-Side vs GA4; Pengingat #1 OAuth2 `Publish app` selesai)
**Dokumen Terkait:** [README.md](./README.md) &bull; [DESIGN.md (Spesifikasi UI/UX & Frontend)](./DESIGN.md) &bull; [SECURITY.md (Audit Keamanan & SOP Red Team)](./SECURITY.md) &bull; [SEO_CMS_ANALYTICS_RFC.md (RFC v9.0 SEO CMS & Multi-Portal Analytics)](./SEO_CMS_ANALYTICS_RFC.md) &bull; [LOGS.md](./LOGS.md) &bull; [../AGENTS.md](../AGENTS.md)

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
        UI["index.php + login.php\nTailwind Lokal + Lucide UMD + Vanilla JS\nStrict CSP (No Inline Scripts)"]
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
- [x] **v7.0 (11 Des 2026):** Implementasi penuh **Fase 7A + 7B + 7C**: Zero-Waste AI Caching (`leads.json` `ai_draft`, `funnel_traffic.json` `last_coach`, `research_accounts.json` cache + tombol `Buat Ulang`), Profil Pengirim + klien SMTP murni PHP terenkripsi `AES-256-GCM` (**Opsi E3 Hibrida**), Multi-Tier Website Resolver (`Tavily` + `Serper` + Zero-Key Domain Probe + **`Auto-Cari Web`**), penyatuan **`Outbox & Antrean Email`** + `cron.php`, serta **Lonceng Pengingat Follow-Up Tanpa Scroll** + auto-log WA (**Opsi W3**).
- [x] **v7.0.1 (11 Des 2026):** Auto-Scheduler Bawaan LiteSpeed Non-Blocking (`litespeed_finish_request` + `auto_cron.lock` + heartbeat 5 menit `POST ?action=auto_tick` + timezone `Asia/Jakarta`) untuk lingkungan FTP-only tanpa akses cPanel dan kebal WebShield.
- [x] **v7.1 & v7.1.1 (11–12 Des 2026):** Guardrail Ketepatan Entitas B2B (Induk/Holding vs Anak Perusahaan/Site), *Verify-Before-Lock*, pemisahan kontak domain utama vs afiliasi + tombol `+ Riset Entitas Ini`, deteksi `Duplikat Domain`, serta pintasan 1-klik **Cari Email (`"@domain"`)** & **Cari PIC IT/GA (LinkedIn)**.

### Tahap Berikutnya (RFC `v8.0` — Menunggu Persetujuan Eksekusi, Lihat Bagian 7)
- [ ] **v8.0 — Fase 8A (`Suppression Memory & Smart Signal Extractor`):** Daftar abaikan (`ignored_companies.json`) anti-muncul-ulang saat dihapus, deduplikasi 4-lapis lintas CRM/Outbox/Riset/Ignored, serta ekstraktor entitas berita 2-tahap (menangkap brand korporat tanpa awalan `PT` & memisahkan artikel tren makro).
- [ ] **v8.0 — Fase 8B (`Parallel RSS Signal Engine v2 & Controlled Daily Refresh`):** Ekspansi `4` → `10` sumber sinyal B2B spesifik kontraktor IT, fetcher paralel `curl_multi` ber-pinning SSRF (`< 5` detik total), indikator timestamp kesegaran sumber, dan auto-refresh sinyal harian 1x di latar belakang.
- [ ] **v8.0 — Fase 8C (`Active Sector & Region B2B Prospector`):** Pencari perusahaan baru berbasis matriks **6 Vertikal Industri × Wilayah Industri × 3 Mode Sinyal** via Tavily/Serper Search API, cache query 24 jam (`0` kredit duplikat), meter kuota bulanan, laci *Selective Import* hemat token AI, & fallback pencarian tanpa API key.

### Backlog Terencana (Hanya Dikerjakan Bila Dibutuhkan Bisnis)
- [ ] **Filter Pipeline per PIC Marketing:** Menambahkan dropdown filter PIC di toolbar `Pipeline & Site` apabila jumlah proyek aktif sudah >30 kartu agar tiap staf cepat memfilter site miliknya.
- [ ] **Pengingat Otomatis H+3/H+7 via Telegram / Email:** Aktivasi trigger harian di `gas/Code.gs` setelah tim marketing rutin mengisi data live di produksi.
- [ ] **Auto-Purge Kotak Sampah (Retensi 30/90 Hari):** Opsi pembersihan berkala agar kapasitas disk hosting tetap lega bila lampiran terhapus menumpuk.
- [ ] **Migrasi Penyimpanan ke SQLite / MySQL:** Hanya dievaluasi jika jumlah tim melampaui >10–15 user aktif bersamaan atau jumlah lead/site melampaui >1.500 entri.

---

## 6. Arsitektur Rilis `v7.0` — Otomasi Riset, Persistensi AI, Pengiriman Hibrida & Pengingat Follow-Up (`IMPLEMENTED` — 11 Des 2026)

> **Status:** `SELESAI DIIMPLEMENTASIKAN & TERVERIFIKASI LOKAL (FASE 7A + 7B + 7C) — SIAP DEPLOY`  
> **Pemicu:** Evaluasi menyeluruh dari pengalaman penggunaan nyata (*dogfooding*) yang menyoroti 3 friksi utama: (1) masih perlunya pencarian & salin-tempel manual URL website resmi perusahaan target, (2) pemborosan token AI akibat hasil analisa/draf di-generate ulang setiap kali tombol AI ditekan lintas sesi login/logout, dan (3) kebutuhan pengiriman memakai identitas/email/WA staf lengkap dengan pengingat aktif agar prospek tidak terlewat tanpa harus scroll panjang.

### 6.1 Audit Kondisi Kode Aktual (`v6.2`) — Temuan Nyata
1. **Pencarian Website Resmi & Kontak (`researcher.php`, `api.php`):**
   - `tkt_mkt_run_rss_scan()` (`api.php:479–502`) menyimpan kandidat dari berita dengan `website_url: ''` dan menyuruh pengguna mengklik link `Cari Website di Google →` lalu menyalin URL secara manual.
   - `research_analyze` (`api.php:1467`) melewatkan crawling sepenuhnya apabila pengguna hanya memasukkan *Nama Perusahaan* tanpa URL website.
2. **Kebocoran / Pemborosan Token AI (`api.php`, `projects.php`, `ai_proxy.php`):**
   - **`lead_score_draft` (`api.php:1027–1046`) — Sumber Pemborosan Terbesar:** Setiap kali tombol `AI Score & Balas` diklik (termasuk setelah logout/login ulang), backend **selalu memanggil Cloud LLM baru** karena `leads.json` (`projects.php:107–109`) hanya menyimpan `ai_score`, `score_numeric`, dan `last_wa_draft` — sementara `email_subject`, `email_body`, `score_reasons`, `next_step_tip`, `masked_prompt_preview`, `engine`, dan `model` **dibuang** saat modal ditutup.
   - **`funnel_ai_coach` (`api.php:1754–1768`):** Hasil diagnosa tidak disimpan sama sekali ke disk (`funnel_traffic.json`), sehingga hilang setiap kali halaman dimuat ulang.
   - **`research_analyze` & `outbound_generate_draft`:** Hasil sebenarnya sudah tersimpan di JSON, tetapi belum ada pencegahan generate ulang berbasis kesamaan domain/nama kanonik (untuk riset) maupun pemisahan tombol tegas *"Buka Draf Tersimpan (0 Token)"* vs *"Buat Ulang AI (Regenerate)"*.
3. **Identitas Pengirim Email & WhatsApp (`mailer_notifier.php`, `users.json`):**
   - `tkt_mkt_send_email()` (`mailer_notifier.php:76–108`) mengirim seluruh email menggunakan `From: noreply@teknotama.com` dan `Reply-To: admin@teknotama.com` lewat PHP `mail()`. Balasan klien tidak langsung masuk ke staf PIC, dan tampilan `noreply@` terasa kaku untuk pendekatan B2B.
   - Profil anggota di `users.json` baru menyimpan `username`, `full_name`, `email`, dan `role` — belum menyimpan `phone_wa`, `job_title`, maupun tanda tangan email (*signature*) / konfigurasi SMTP pribadi.
   - WhatsApp saat ini murni mengandalkan link `https://wa.me/...` (Click-to-Chat) tanpa auto-logging status kontak ketika tombol diklik.
4. **Temuan Tambahan Hasil Audit Menyeluruh:**
   - **Tumpang Tindih Kanal Email:** Fitur kirim email prospek tersebar di dua tempat berbeda (`#modal-lead-ai` di `Pipeline & Site` vs menu `Kirim Email Prospek` di `Alat Bantu`), yang berpotensi membingungkan alur kerja staf.
   - **Belum Memanfaatkan Penjadwalan Server:** Server cPanel mendukung **Cron Jobs** (Rp 0) untuk tugas latar belakang ringan (mis. scan radar pagi atau memproses antrean email terjadwal secara bertahap), namun saat ini semua aksi masih sinkron menunggu HTTP request browser (terbatas timeout PHP/LiteSpeed).

### 6.2 Analisis Opsi Teknis & Batasan Realistis (Shared Hosting cPanel + Anti-Spam/Anti-Ban)

#### Pilar 1 — Otomasi Pencarian Website Resmi Perusahaan (Hasil Riset API 2026)
- **Batasan Keras:** Server shared hosting cPanel (`baciro.idweb.host`) hanya menjalankan PHP (tanpa daemon browser Chrome), dan **tidak boleh & tidak dapat** men-scrape halaman HTML `google.com/search` langsung karena diblokir CAPTCHA/HTTP 429 (sistem dilarang melewati CAPTCHA).
- **Hasil Verifikasi Status Provider Search API (Desember 2026):**
  - ❌ **Google Custom Search JSON API:** **Resmi dihentikan (*deprecated*)** — ditutup bagi pendaftar baru dan berhenti total 1 Januari 2027 (`410 Gone`). **Dicoret dari rencana.**
  - ❌ **Groq `groq/compound` Web Search:** Sudah **retired / deprecated** dari free tier Groq.
  - ⚠️ **Brave Search API:** Kini **mewajibkan kartu kredit** untuk aktivasi kredit gratis `$5/bulan`.
  - ⚠️ **Gemini Grounding with Google Search:** Pada free tier tanpa billing card, model Gemini 3+ membatasi/menutup Search Grounding (hanya model lama tertentu seperti `gemini-2.5-flash-lite` yang sempat memiliki batas ketat ~20 RPD).
  - ✅ **Pilihan Utama #1 — Tavily AI Search API (`tavily.com`):** **1.000 kredit pencarian GRATIS setiap bulan (reset bulanan otomatis), TANPA kartu kredit**, dirancang khusus untuk AI Agent dengan output JSON bersih. Untuk tim 2–3 marketing (`10–30` pencarian/hari), jatah `1.000`/bulan = **Rp 0 permanen**.
  - ✅ **Cadangan Opsional — Serper.dev (`serper.dev`):** **2.500 query Google SERP gratis** sekali pakai saat daftar (**tanpa kartu kredit**).
- **Arsitektur Solusi (`Multi-Tier Official Website Resolver`):**
  1. **Tier 1 (Utama):** Tavily Search API (`POST https://api.tavily.com/search`, key disimpan aman di Pengaturan Integrasi Admin IT / `teknotama_secrets.php`, tidak pernah di-commit ke Git).
  2. **Tier 2 (Cadangan Opsional):** Serper.dev (bila key diisi) + fallback **Zero-Key Domain Probing** (`.co.id`, `.com`, `.id`) berverifikasi `<title>`.
  3. **Penyaringan & Guardrail Akurasi:** Memfilter domain portal berita/sosmed/direktori (`kompas`, `detik`, `kontan`, `news.google`, `linkedin`, `facebook`, `instagram`, `wikipedia`, dll.), mencocokkan nama PT dengan domain/`<title>`, menyimpan `website_candidates[]` (maks 3 kandidat), lalu otomatis meng-crawl kandidat terbaik (`auto_resolved`) dan menandai badge *"Ditemukan Otomatis — Cek Kecocokan"* agar staf tetap bisa mengganti dalam 1 klik bila ada nama PT kembar.

#### Pilar 2 — Persistensi & Caching Hasil AI di Database (`Zero-Waste Token`)
- **Desain Penyimpanan:**
  - Di `leads.json`: menambahkan objek persisten `ai_draft` (`email_subject`, `email_body`, `wa_draft`, `score_reasons`, `next_step_tip`, `masked_prompt_preview`, `engine`, `model`, `generated_at`, `edited_at`, `context_hash`).
  - Di `funnel_traffic.json`: menambahkan `last_coach` (`advice`, `engine`, `model`, `generated_at`, `stats_hash`).
  - Di `research_accounts.json`: menambah cek kesamaan domain/nama kanonik sebelum memanggil LLM baru.
- **Perilaku Baru:**
  - Membuka `AI Score & Balas` pada lead yang sudah memiliki `ai_draft` **langsung memuat dari database dalam <50ms dengan 0 token AI** (termasuk lintas logout/login dan lintas perangkat).
  - Suntingan manual staf pada subject/body/WA ikut tersimpan otomatis agar tidak hilang.
  - Apabila data prospek diubah (`context_hash` berubah), muncul peringatan halus *"Data prospek diperbarui — klik Buat Ulang bila perlu"*. Pemanggilan ulang LLM hanya terjadi jika tombol eksplisit **`Buat Ulang Draf AI`** (`force_regenerate: true`) diklik.
- **Evaluasi Storage (`JSON` vs `SQLite`):** Penambahan `ai_draft` (~2 KB/lead) untuk 500 lead hanya ~1 MB, sehingga JSON atomik tetap ringan di cPanel; migrasi ke `SQLite3 PDO` (yang sudah terbukti tersedia di server via `/teknotools/`) tetap disiapkan sebagai jalur upgrade opsional bila nanti menyentuh >1.000–1.500 lead atau antrean cron yang padat.

#### Pilar 3 — Otomasi Pengiriman Email & WhatsApp Memakai Akun Staf

**A. Email — Aturan SPF/DKIM/DMARC & 3 Pilihan Arsitektur:**
- **Batasan Keras Internet:** Server `teknotama.com` **tidak boleh** memalsukan header `From: nama@gmail.com` lewat PHP `mail()` karena akan gagal **SPF/DMARC**, ditolak server korporat, masuk folder Spam, dan merusak reputasi IP/domain `teknotama.com`.

| Opsi Email | Mekanisme Pengiriman | Tampilan di Inbox Klien | Biaya | Catatan Risiko & Profesionalisme |
| :--- | :--- | :--- | :---: | :--- |
| **Opsi E1 (Resmi Domain + Identitas Staf)** | Kirim lewat domain `teknotama.com` (atau akun SMTP cPanel `nama@teknotama.com`), `From Name` = *"Nama Staf — PT Teknotama"*, **`Reply-To`** = email staf, + *signature* Nama/Jabatan/WA staf. | `Farrel — Teknotama <marketing@teknotama.com>` (balasan langsung masuk ke email staf). | **Rp 0** | Paling profesional untuk klien korporat/BUMN, 100% lolos SPF/DKIM/DMARC, zero setup untuk staf. Jika memakai akun SMTP cPanel `nama@teknotama.com`, juga tercatat di Sent webmail kantor. |
| **Opsi E2 (SMTP Gmail / Workspace Pribadi Staf)** | Staf menghubungkan email + **16-digit Google App Password** (disimpan terenkripsi `AES-256-GCM` memakai kunci dari `teknotama_secrets.php`), lalu PHP mengirim langsung lewat `smtp.gmail.com:587` (STARTTLS). | Benar-benar terkirim dari email Gmail/Workspace staf sendiri dan **muncul otomatis di folder `Sent` Gmail HP/laptop staf**. | **Rp 0** | 100% lolos DMARC Gmail & sangat personal. Catatan: butuh aktivasi 2FA + App Password 1x (~2 menit), dan alamat `@gmail.com` kurang formal dibanding `@teknotama.com` saat mengirim ke perusahaan besar/BUMN. |
| **Opsi E3 (Hibrida — Direkomendasikan)** | Default memakai **Opsi E1** (`@teknotama.com` + `Reply-To` & signature staf), sekaligus menyediakan opsi konfigurasi **SMTP Per-Akun** (bisa diisi SMTP cPanel `nama@teknotama.com` maupun SMTP Gmail App Password bagi staf yang menginginkan). | Fleksibel sesuai preferensi perusahaan & segmen klien. | **Rp 0** | Menggabungkan keamanan reputasi domain resmi + kemampuan kirim dari inbox pribadi bila diinginkan. |

**B. WhatsApp — Perbandingan Jujur Risiko Banned & Infrastruktur cPanel:**

| Opsi WhatsApp | Mekanisme | Kompatibel cPanel? | Biaya | Risiko Banned & Reputasi |
| :--- | :--- | :---: | :---: | :--- |
| **Opsi W1: Official WhatsApp Cloud API (Meta)** | REST API resmi `graph.facebook.com` lewat akun Meta Business Manager; pesan pembuka prospek baru wajib memakai *Template* yang disetujui Meta. | **Ya** (PHP `curl`) | **Berbayar per pesan marketing** (~Rp 600–1.000/pesan; balasan klien dalam 24 jam gratis) | **0 risiko pelanggaran ToS**, profil bisnis resmi, namun memerlukan nomor bisnis khusus (tidak bebas memakai nomor WA pribadi harian untuk pesan bebas tanpa template). |
| **Opsi W2: Unofficial WA Gateway (Fonnte / Wablas / WAHA / Baileys)** | Scan QR WA Web ke layanan pihak ketiga atau VPS Node.js terpisah; PHP cPanel mengirim HTTP POST ke gateway agar terkirim otomatis dari nomor WA tersebut. | **Tidak bisa host daemon di cPanel** (wajib pihak ketiga / VPS terpisah) | **Berbayar** (~Rp 50.000–150.000/bln per nomor) | **Risiko Banned Tinggi:** melanggar ToS Meta; sangat berbahaya memakai nomor WA pribadi utama atau nomor resmi perusahaan untuk *cold outreach* otomatis. Hanya layak bila memakai nomor sales khusus terpisah dengan volume rendah & jeda acak. |
| **Opsi W3: `wa.me` 1-Klik Resmi + Profil WA Staf + Auto-Log (Direkomendasikan Rp 0)** | Portal menyiapkan draf siap kirim + membuka WA Web/Desktop/HP staf (`wa.me/62...`), staf tekan **Send (1 klik)** langsung dari nomor WA sendiri, sementara portal otomatis mencatat status `Contacted` + timeline + jadwal follow-up H+3. | **Ya** (100% native) | **Rp 0** | **0 risiko banned**, percakapan langsung hidup di WA HP staf saat klien membalas, dan realistis untuk B2B (karena website perusahaan besar umumnya hanya mencantumkan email & telepon kantor `(021)`). |

**C. Tingkat Otomasi Pengiriman (*Full-Auto Blast* vs *Automated Prep + Approve*):**
- **Rekomendasi Utama:** **`Automated Prep + 1-Click Send / Approved Queue`** (sistem mengotomatisasi 95% pekerjaan berat: cari website → ekstrak kontak → analisa AI → simpan draf di database; staf tinggal verifikasi singkat lalu klik **Kirim** atau **Masukkan Antrean Terjadwal** via Cron dengan jeda aman 3–5 menit antar email).
- **Alasan:** *Full-auto blast* tanpa review manusia berisiko fatal bagi reputasi **PT Teknotama Prakarsa Mulia** apabila hasil pencarian otomatis salah memilih perusahaan bernama mirip atau AI salah membaca konteks berita BUMN/korporat.

### 6.3 Keputusan Arsitektur `v7.0` yang Sudah Disepakati (11 Des 2026)
1. **Identitas Email Pengirim — `Opsi E3 (Hibrida)` [DISETUJUI]:**
   - Default memakai domain resmi `@teknotama.com` dengan `From Name` = *"Nama Staf — PT Teknotama"*, **`Reply-To`** = email staf yang login, dan *signature* Nama/Jabatan/WA staf (100% lolos SPF/DKIM/DMARC).
   - Ditambah fitur opsional di **Pengaturan Akun** bagi staf untuk menghubungkan **SMTP Pribadi/Kantor** (bisa SMTP cPanel `nama@teknotama.com` maupun **Gmail 16-digit App Password** yang disimpan terenkripsi `AES-256-GCM` memakai kunci dari `teknotama_secrets.php`), sehingga email keluar dapat dikirim langsung dari inbox staf dan tercatat otomatis di folder `Sent`.
2. **Kanal WhatsApp & Sistem Pengingat Follow-Up Aktif — `Opsi W3 + Active Reminder` [DISETUJUI]:**
   - Tetap memakai **`wa.me` 1-Klik Resmi + Profil WA Staf + Auto-Log** (Rp 0, 0 risiko banned ToS Meta).
   - **Peningkatan Anti-Lupa & Tanpa Scroll (Permintaan Khusus User):**
     1. **Lonceng Notifikasi & Panel Fokus *"Tugas Follow-Up Hari Ini"* di Header Atas:** Selalu terlihat di setiap halaman portal dengan badge merah jumlah prospek yang jatuh tempo hari ini / lewat tempo (`overdue`). 1 klik langsung membuka daftar terfokus khusus prospek yang butuh ditindaklanjuti (tanpa scroll Kanban/Tabel), lengkap dengan tombol aksi langsung **`Kirim WA`**, **`Kirim Email`**, **`Tunda +2 Hari`**, dan **`Sudah Dihubungi`**.
     2. **Pengingat Browser Opsional (`Web Notification API` / Banner Atas saat Login):** Muncul otomatis saat staf membuka portal bila ada follow-up jatuh tempo hari ini/lewat tempo.
     3. **Pengingat Proaktif Harian Pukul `08:30 WIB` ke Email Staf & Telegram (Rp 0 via cPanel Cron Job / GAS):** Tiap pagi hari kerja, server mengirim ringkasan khusus per PIC (`assigned_to`) berisi daftar prospek jatuh tempo lengkap dengan tautan portal & link `wa.me` siap klik — sehingga staf tidak perlu ingat membuka portal lebih dulu.
3. **Tingkat Otomasi Pengiriman — `Automated Prep + 1-Klik Approve / Antrean Terjadwal` [DISETUJUI]:**
   - Sistem mengotomatisasi persiapan (cari website, ekstrak kontak, analisa AI, simpan draf di DB), sementara pengiriman tetap disetujui 1 klik oleh manusia (atau masuk antrean terjadwal bertahap) demi menjaga reputasi **PT Teknotama Prakarsa Mulia**.
4. **Pencarian Website Otomatis — `Tavily API (1.000/bln gratis tanpa kartu kredit)` + Fallback Domain Probing [MENUNGGU AKTIVASI KEY DI FASE 7B]:**
   - Akun Tavily dibuat saat mulai Fase 7B (pengguna melakukan login/CAPTCHA langsung di browser untuk keamanan akun, lalu memasukkan key di Pengaturan Integrasi Admin IT).

### 6.4 Implementasi Terselesaikan (`v7.0` — Fase 7A + 7B + 7C)
1. **Zero-Waste AI Caching (`includes/ai_proxy.php`, `includes/projects.php`, `api.php`):**
   - `lead_score_draft` menyimpan seluruh objek `ai_draft` (`email_subject`, `email_body`, `wa_draft`, `score_reasons`, `next_step_tip`, `masked_prompt_preview`, `engine`, `model`, `generated_at`, `edited_at`, `context_hash`) di `leads.json`. Kunjungan ulang lintas login/logout langsung memuat hasil tersimpan (**0 token**) dengan badge **`Tersimpan DB (0 Token)`**; regenerate hanya berjalan jika **`Buat Ulang Draf AI`** (`force_regenerate: true`) ditekan. Suntingan draf tersimpan otomatis via `lead_draft_save`.
   - `funnel_ai_coach` menyimpan `last_coach` di `funnel_traffic.json` dan ikut dikirim pada `bootstrap`; `outbound_generate_draft` & `research_analyze` turut menggunakan cache DB ketika tidak `force_regenerate`.
2. **Identitas Staf & SMTP Hibrida E3 (`includes/bootstrap.php`, `includes/auth.php`, `includes/smtp_mailer.php`, `includes/mailer_notifier.php`):**
   - Profil akun (`users.json`) mendukung `phone_wa`, `job_title`, `email_signature`, serta opsi pengiriman `smtp_mode` (`system` vs `custom`).
   - Password SMTP dienkripsi **AES-256-GCM** (`tkt_mkt_encrypt_secret`) dan **tidak pernah dikirim kembali ke browser** (hanya flag `smtp_pass_set`). Klien SMTP murni PHP mendukung STARTTLS (`587`) & SSL (`465`) serta `AUTH LOGIN`, plus tombol **`Tes Kirim Email Sekarang`** (`account_smtp_test`).
3. **Auto-Discovery Website Resmi (`includes/researcher.php`, `api.php`):**
   - Multi-Tier Resolver (`tkt_mkt_find_official_website`) menggabungkan URL catatan referensi, **Tavily Search API**, **Serper.dev**, dan **Zero-Key Domain Probe** (`.co.id`/`.com`), menyaring domain berita/sosmed (`tkt_mkt_is_blocked_discovery_domain`), menyimpan top 3 `website_candidates[]`, dan menyediakan endpoint `research_auto_resolve_site` + tombol **`Auto-Cari Web`** & pilihan kandidat 1-klik di UI.
4. **Outbox Terpadu, Cron Worker & Lonceng Pengingat Anti-Lupa (`cron.php`, `index.php`, `assets/app.js`):**
   - `#modal-lead-ai` terhubung langsung ke **`Outbox & Antrean Email`** via tombol **`Jadwalkan Outbox`** (`lead_queue_outbound`), ditambah `outbound_process_queue` & skrip `cron.php` (dibatasi CLI atau `cron_secret` HTTP `403` bila tidak sah) untuk pengiriman terjadwal bertahap dan pengingat harian pagi (`tkt_mkt_dispatch_daily_reminders`).
   - Header portal dilengkapi **Lonceng Notifikasi (`#header-reminder-btn`) + Modal Tugas Follow-Up & BAST (`#modal-reminders`)** dengan filter `Tugas Saya` / `Semua Tim`, notif browser opsional, serta aksi 1-klik **`Buka WA`** (auto-log timeline & status via `lead_log_wa_outreach`), **`AI & Email`**, **`Tunda +2 Hr`** (`lead_snooze_followup`), dan **`Detail`** tanpa perlu scroll Kanban.

### 6.5 Pembaruan `v7.0.1` — Auto-Scheduler Bawaan Portal (Zero-cPanel & Kebal WebShield, 11 Des 2026)
- **Temuan Infrastruktur & Kendala User:**
  1. Developer/PIC tidak memiliki akses panel cPanel (hanya akses **FTP** ke `/public_html/`), sehingga tidak dapat memasang cron job CLI (`cron.php --task=all`).
  2. Uji HTTP langsung ke `https://teknotama.com/marketing/cron.php` dari bot eksternal (`User-Agent: Google-Apps-Script` dan `curl/8.5.0`) terbukti ditahan firewall hosting **WebShield (`wsidchk`, `HTTP 200 text/html` challenge)** — sehingga layanan cron gratis eksternal (`cron-job.org`, GitHub Actions, maupun `UrlFetchApp` GAS ke `cron.php`) tidak dapat menembus WebShield tanpa menyalahi kebijakan anti-spoofing.
- **Solusi Arsitektur (100% Via FTP & Kebal WebShield):**
  1. **Built-In Non-Blocking LiteSpeed Auto-Scheduler (`includes/bootstrap.php`, `includes/mailer_notifier.php`, `api.php`, `login.php`, `assets/app.js?v=20261211b`):**
     - Mengunci zona waktu `Asia/Jakarta` di `bootstrap.php` agar jendela pengingat pagi (`>= 08:30 WIB`) akurat di semua server hosting.
     - Memakai `tkt_mkt_finish_http_request()` (`session_write_close()` + `litespeed_finish_request()` / `fastcgi_finish_request()`) pada `api.php?action=bootstrap` dan `login.php` GET untuk mengakhiri koneksi browser lebih dulu (`0 ms` lag UI) lalu menjalankan `tkt_mkt_maybe_run_auto_tasks()` di latar belakang.
     - Dijaga lock non-blocking (`data/auto_cron.lock` via `flock LOCK_EX|LOCK_NB`) + state cooldown (`data/auto_cron_state.json`, jeda Outbox 180s & cek reminder 900s), ditambah heartbeat diam-diam `POST ?action=auto_tick` tiap 5 menit ketika tab dashboard terbuka.
  2. **Cadangan Pagi `08:30 WIB` 24/7 via Google Apps Script (`gas/Code.gs`):**
     - Fungsi `dailyFollowUpReminder0830()` berjalan langsung di server Google membaca tab `Leads_Pipeline` hasil **Sync Sheets** (tanpa memanggil URL `teknotama.com` yang ber-WebShield) untuk mengirim ringkasan Email + Telegram. Status tertutup diperluas agar `Won / Instalasi` ikut terkecuali dari pengingat prospek aktif.

### 6.6 Pembaruan `v7.1` — Entity-Accuracy Guardrail, Verify-Before-Lock, Pemisahan Kontak Induk vs Anak Usaha & Deteksi Duplikat Domain (11 Des 2026)
- **Pemicu & Pembelajaran Lapangan (*Dogfooding*):**
  - Saat meninjau `Daftar Calon Klien Diriset`, ditemukan tiga isu ketepatan data yang kritis bagi divisi marketing B2B ketika menyasar **Anak Perusahaan / Site Operasional** (bukan Induk/Holding):
    1. Bug skor di `tkt_mkt_score_website_candidate()` (base `20` + `.co.id` `+18` + root `+12` = `50` vs ambang `35`) serta tebakan `$firstToken . '.co.id'` di `tkt_mkt_probe_official_domains()` berisiko meloloskan situs Induk (*misal `telkom.co.id` untuk target `PT Telkom Akses`*) secara diam-diam.
    2. Email lintas domain pada situs Holding (`@kiindonesia.com` bercampur `@sier.id`, `@kbn.co.id`, `@kiw.co.id`) ditampilkan datar dan `research_promote_lead` / `research_promote_outbound` mengambil indeks `[0]` secara otomatis tanpa pilihan staf.
    3. Belum ada peringatan duplikat berbasis domain (`kiindonesia.com` muncul pada beberapa kartu lama sekaligus) dan belum ada pembeda level entitas (`Anak Perusahaan / Site` vs `Induk / Holding`).
- **Solusi Arsitektur yang Dikunci & Diimplementasikan (`v7.1`):**
  1. **Strict Entity-Match Guardrail (`includes/researcher.php`):**
     - Menghapus fallback `$firstToken . '.co.id'` pada nama multi-kata, mewajibkan kecocokan token entitas nyata (`entityScore > 0` agar TLD `.co.id` saja tidak pernah lolos), memberi penalti berat (`-32`) untuk kandidat *parent trap*, serta menambahkan `tkt_mkt_verify_website_entity_match()` untuk mendeteksi `holding_warning` (situs induk / kehilangan kata pembeda anak usaha / `>= 2` domain korporat afiliasi) dan `needs_review` (redirect lintas-domain atau kecocokan rendah).
  2. **Verify-Before-Lock (`includes/researcher.php`, `api.php`):**
     - `tkt_mkt_find_official_website()` mengembalikan `auto_lock` (`true` hanya jika `verify_status === 'verified'` & skor tinggi `>= 62`). Bila ragu/indikasi induk, sistem menyimpan daftar kandidat beserta judul & peringatan di `website_candidates[]` untuk dipilih staf (tidak otomatis mengunci URL).
  3. **Pemisahan Kontak Utama vs Afiliasi + `+ Riset Entitas Ini` (`includes/researcher.php`, `api.php`, `assets/app.js`):**
     - `tkt_mkt_partition_emails_by_host()` memisahkan `emails_primary` (cocok domain situs) dari `emails_affiliated` (domain lain, dengan flag `is_corporate` untuk memisahkan domain perusahaan anak usaha dari webmail bebas seperti `gmail.com`).
     - UI menampilkan pemilih klik email & telepon yang eksplisit sebelum promosi ke Pipeline/Outbox, dialog konfirmasi apabila mempromosikan situs berperingatan Holding / email domain afiliasi, serta tombol 1-klik **`+ Riset Entitas Ini`** untuk langsung membuat profil riset terpisah bagi situs anak perusahaan (`auto_name_from_title`).
  4. **Level Entitas & Deteksi Duplikat Domain (`includes/researcher.php`, `api.php`, `index.php`, `assets/app.js`):**
     - `tkt_mkt_enrich_research_account()` memperkaya seluruh data riset (termasuk data produksi lama) dengan `entity_level` (`subsidiary` vs `holding`, dapat diubah 1 klik lewat `research_set_entity_level`), `emails_primary`, `emails_affiliated`, `website_verification`, dan `duplicate_domain_matches` (banner peringatan & penanda `Duplikat Domain` di daftar). Konteks level entitas & status verifikasi juga diteruskan ke prompt LLM di `tkt_mkt_analyze_company_account()`.
  5. **Pintasan 1-Klik Cari Email (`"@domain"`) & Cari PIC IT/GA di LinkedIn (`v7.1.1`, 12 Des 2026):**
     - Menambahkan helper `buildContactSearchLinks()` di `assets/app.js` (`?v=20261211d`) untuk menyediakan tautan bantu 1-klik **Cari Email (`"@domain"`)** (Google query email/procurement berbasis domain situs atau nama perusahaan) dan **Cari PIC IT/GA (LinkedIn)** (`site:linkedin.com/in` bebas paywall) pada kartu `Cari Target Klien` (`#res-contact-helpers`) maupun modal `AI Balas Cepat` (`#ai-lead-contact-helpers`), terutama berguna untuk situs korporat/SPA yang tidak menampilkan alamat email publik di HTML beranda.

---

## 7. RFC & Rencana Arsitektur `v8.0` — Mesin Akuisisi Prospek B2B Multi-Sumber (*Multi-Source B2B Prospecting Engine, Parallel Signal Radar v2 & Suppression Memory*)

> **Status:** `RFC / RENCANA ARSITEKTUR TERKUNCI DI DOKUMENTASI — MENUNGGU PERSETUJUAN EKSEKUSI (BELUM DIKODE)`  
> **Tanggal Penyusunan:** 12 Desember 2026  
> **Pemicu Evaluasi:** Setelah pengguna membersihkan 3 entri lama/kurang relevan dari `Daftar Calon Klien Diriset`, daftar kandidat menjadi tipis (tersisa 2 entri) dan tidak bertambah otomatis. Evaluasi mendalam menunjukkan bahwa meskipun modul *downstream* (crawler kontak, verifikasi entitas `v7.1`, AI scoring 0-token cache, CRM Kanban, BAST, Outbox, & Auto-Scheduler `v7.0.1`) sudah matang, **pipa akuisisi kandidat di bagian hulu (*top-of-funnel lead sourcing*) masih sempit dan pasif**.

### 7.1 Audit Teknis & Bisnis Pipa Akuisisi Saat Ini (`v7.1.1`)

Berdasarkan pemeriksaan langsung pada `marketing/api.php` (`tkt_mkt_run_rss_scan`, baris `414–535`), `marketing/includes/researcher.php` (`tkt_mkt_preset_b2b_feeds` & `tkt_mkt_extract_company_from_signal`, baris `996–1167`), serta data live produksi (`market_signals.json` & `research_accounts.json`), teridentifikasi **5 bottleneck struktural**:

1. **Keterbatasan Volume & Bias Ukuran pada 4 Sumber RSS Bawaan (*Market Selection Bias*):**
   - Sistem saat ini hanya memindai **4 feed RSS** (`2` query Google News RSS dengan syarat kaku `PT OR Tbk`, `1` ANTARA Ekonomi & Bisnis, `1` KONTAN Industri), membaca maksimal `25` item/feed (`researcher.php:1115`), menyimpan maksimal `80` sinyal (`api.php:456`), dan mengantrekan maksimal `5` kandidat per klik manual (`api.php:490`).
   - **Dampak Bisnis:** Media berita nasional memiliki bias struktural terhadap **BUMN Holding & emiten raksasa** (seperti *PT Telkom Indonesia* yang memiliki anak usaha IT internal sendiri sehingga skor ICP hanya `45/100`), sementara **segmen *Sweet-Spot* PT Teknotama Prakarsa Mulia** — pabrik manufaktur menengah-besar di kawasan industri, gudang logistik/3PL, rumah sakit/klinik cabang baru, hotel/kampus swasta, dan perusahaan relokasi kantor / *fit-out* (`50–500` titik LAN/Fiber/CCTV/Wi-Fi/Server) — **90%+ tidak diliput media nasional**.
2. **Kehilangan Kandidat Akibat Regex Nama Perusahaan yang Terlalu Kaku (*Low Entity Recall*):**
   - Fungsi `tkt_mkt_extract_company_from_signal()` (`researcher.php:1035–1054`) hanya mengenali entitas yang ditulis eksplisit dengan awalan `PT / CV / UD` atau akhiran `Tbk`.
   - **Bukti Nyata di Produksi:** Artikel *"Kabelmetal Indonesia Dukung Pembangunan Infrastruktur Listrik Data Center di Cikarang"* memiliki skor relevansi tinggi (`76`), merupakan perusahaan riil (**PT KMI Wire and Cable Tbk** di Cikarang), tetapi menghasilkan `detected_company = ""` karena redaksi berita menulis nama brand tanpa `"PT"`. Akibatnya kandidat tersebut gagal naik otomatis ke `Daftar Calon Klien Diriset` (`api.php:495`).
   - Sebaliknya, artikel tren/regulasi murni tanpa perusahaan spesifik (misal *"Data Center akan Diarahkan Dibangun di Kawasan Industri"*) tercampur rata di daftar sinyal tanpa pemisahan label antara **`Peluang Perusahaan Spesifik`** vs **`Info Tren / Regulasi Pasar`**.
3. **Bug Muncul-Ulang Setelah Dihapus (*Stateless Deletion / Zombie Re-Ingestion*):**
   - Endpoint `research_delete` (`api.php:1926–1930`) menghapus record dari `research_accounts.json` tanpa mencatat identitas entitas/domain ke daftar blokir (*suppression memory*).
   - Selama berita asalnya masih berada di `market_signals.json`, menekan **`Scan Berita Peluang B2B`** kembali akan membaca ulang sinyal tersebut, menilai perusahaan belum ada di `research_accounts.json`, lalu **memasukkannya kembali** ke daftar calon klien. Selain itu, belum ada pemeriksaan silang (*cross-dedupe*) terhadap perusahaan yang sebenarnya **sudah masuk ke `leads.json` (Pipeline CRM) atau `outbound.json` (Outbox)**.
4. **Ketiadaan Indikator Kesegaran Data & Pembaruan Harian Terkendali:**
   - Sejak `v6.1` mematikan auto-seed liar saat login, pembaruan sinyal `100%` menunggu klik manual pada `#btn-rss-auto-discover` tanpa menampilkan timestamp *"Terakhir dipindai"* di UI, sehingga sinyal live tertahan di tanggal `1–3 Desember 2026`.
5. **Risiko Timeout HTTP Sinkron Jika Feed RSS Diperbanyak Tanpa Paralelisasi (*LiteSpeed Execution Budget*):**
   - Saat ini `tkt_mkt_run_rss_scan()` (`api.php:433–450`) mengambil RSS secara **sekuensial** (`curl_exec` satu per satu dengan `timeout = 6` detik).
   - Menaikkan sumber dari `4` ke `10–12` feed secara sekuensial berisiko menghasilkan waktu tunggu terburuk `10 × 5s = 50 detik`, melampaui batas nyaman respons UI (`<= 8` detik) dan berpotensi terputus oleh timeout LiteSpeed/gateway.

---

### 7.2 Arsitektur Target `v8.0`: 4-Channel B2B Prospecting & Deduplication Pipeline

Arsitektur `v8.0` mengubah modul **`Cari Target Klien`** dari sekadar pembaca 4 RSS pasif menjadi **Mesin Akuisisi Prospek B2B Multi-Sumber** yang menggabungkan **pencarian aktif berbasis sektor/wilayah** dan **radar sinyal ekspansi pasif**, dengan kontrol kuota ketat dan biaya infrastruktur tetap **Rp 0**.

```mermaid
flowchart TD
    subgraph Sources["Hulu: 4 Jalur Sumber Prospek B2B (Rp 0)"]
        S1["1. Active Sector & Region Prospector\nTavily / Serper Search API (6 Sektor x Lokasi x 3 Intent)"]
        S2["2. Radar RSS B2B v2 (10 Feed Spesifik)\nParallel curl_multi SSRF-Safe (< 5 dtk)"]
        S3["3. Spawner Anak Usaha & Afiliasi (v7.1)\n1-Klik dari Situs Holding / Email Afiliasi"]
        S4["4. Input Manual & Batch CSV Kawasan Industri\nDaftar Tenant / Direktori Lokal"]
    end

    subgraph Gate["Gerbang Kualitas, Ekstraksi & Memori Anti-Duplikat"]
        EXT["2-Stage Entity Extractor\nStage 1: Regex PT/Tbk + Pola Brand Korporat\nStage 2: Micro-Batch LLM JSON (Opsional <= 8 Judul)"]
        HYG["Domain Hygiene Filter v2\nBlokir Portal Berita, Sosmed, Job Board,\nMarketplace & Direktori Umum"]
        DED["4-Layer Cross-Module Dedupe Gate\nCek leads.json + outbound.json +\nresearch_accounts.json + ignored_companies.json"]
    end

    subgraph StageUI["Tahap Kurasi Staf (Zero Token Waste)"]
        PRV["Laci Kandidat Ditemukan (Preview Skor Awal 0 Token)\nTandai: Baru / Sudah di Pipeline / Pernah Diabaikan"]
        VER["Verify-Before-Lock & Crawl Kontak (v7.1)\n Ambil Email/Telepon + Analisa AI Tersimpan DB"]
    end

    S1 --> HYG
    S2 --> EXT --> DED
    S3 --> VER
    S4 --> DED
    HYG --> DED --> PRV
    PRV -->|"Staf Pilih Kandidat Potensial"| VER
```

---

### 7.3 Spesifikasi Mendalam per Komponen (`v8.0`)

#### Komponen 1 — Active Sector & Region B2B Prospector (*Pencari Prospek Aktif per Sektor & Wilayah*)
Memanfaatkan integrasi **Tavily Search API (`1.000` kredit gratis/bulan tanpa kartu kredit)** dan cadangan **Serper.dev** yang sudah ada di sistem bukan lagi hanya untuk mencari URL 1 PT, melainkan **menemukan daftar perusahaan baru yang memiliki website resmi** sesuai segmen pasar paling menguntungkan bagi PT Teknotama Prakarsa Mulia:

| Kode Sektor | Segmen Calon Klien Target | Contoh Wilayah Prioritas | Sinyal Kebutuhan Layanan Teknotama |
| :--- | :--- | :--- | :--- |
| `manufacturing` | **Pabrik & Manufaktur Kawasan Industri** | Cikarang, Karawang, Bekasi, Tangerang, Pulogadung, Semarang, Surabaya | Backbone Fiber Optic antar-gedung, IP CCTV kawasan/gudang, perapihan Server Rack, Wi-Fi area produksi. |
| `logistics` | **Gudang, Logistik, Cold Storage & 3PL** | Marunda, Cakung, Cibitung, Balaraja, Bandara/Pelabuhan | Access Point Wi-Fi *high-ceiling* untuk scanner WMS/barcode, CCTV perimeter, firewall VPN multi-depo. |
| `healthcare` | **Rumah Sakit, Klinik Utama & Laboratorium** | Jabodetabek, Bandung, Surabaya, Kota Tier-1/2 | LAN Cat6A untuk SIMRS/radiologi, Wi-Fi terpisah staf vs pasien, redundansi server/UPS, door access control. |
| `office_fitout` | **Kantor Korporat, Gedung Komersial & Relokasi** | Jakarta Selatan (SCBD/TB Simatupang/Kuningan), Jakarta Pusat, BSD | Structured Cabling Cat6 + sertifikasi Fluke Test, ruang server ANSI/TIA-942, akses pintu sidik jari/kartu. |
| `hospitality_edu` | **Hotel, Kampus, Sekolah Internasional & Training** | Jabodetabek, Bali, Bandung, Yogyakarta | Desain Wi-Fi Heatmap kepadatan tinggi, manajemen bandwidth Next-Gen Firewall, IP CCTV gedung. |
| `interior_partner` | **Kontraktor Interior Fit-Out, Arsitek & MEP (*Mitra B2B2B*)** | Jakarta, Tangerang, Bekasi, Surabaya | **Channel Multiplier:** kemitraan subkon paket instalasi LAN/Wi-Fi/CCTV berulang setiap mereka memenangkan proyek renovasi kantor klien. |

- **3 Mode Intensi Pencarian (*Discovery Intent Modes*):**
  1. **`Daftar Perusahaan & Fasilitas Aktif`** — menyusun query pencarian korporat terfokus domain bisnis Indonesia (`.co.id` / `.id` / `.com` perusahaan berlokasi di area target, mengecualikan situs berita/lowongan/direktori).
  2. **`Sinyal Rekrutmen / Tim IT Aktif`** — mencari perusahaan di sektor & lokasi tersebut yang mempublikasikan halaman karir/kebutuhan *IT Infrastructure, Network, Server, atau Facility* pada situs mereka atau pengumuman resmi.
  3. **`Sinyal Ekspansi, Cabang/Pabrik Baru & Vendor Pengadaan`** — mencari pengumuman fasilitas baru, proyek konstruksi/relokasi, atau halaman *e-Procurement / Registrasi Vendor* perusahaan.
- **Mekanisme *Selective Import* Hemat Token & Cache 24 Jam:**
  - `1` klik pencarian hanya memakan **`1` kredit Tavily** (`search_depth: "basic"`, `max_results: 10`), dan hasil query disimpan pada `data/prospector_cache.json` ber-TTL **24 jam** (mengulang kombinasi sektor + lokasi + mode yang sama pada hari yang sama memakai **`0` kredit API**).
  - Sistem **tidak** langsung menjalankan LLM pada ke-10 hasil; sistem mengekstrak nama bersih perusahaan, root domain resmi, snippet konteks, status duplikasi lintas-modul, serta skor heuristik awal (`0` token). Staf memilih kandidat mana yang ingin dimasukkan ke riset mendalam (*1-klik per baris* atau *Riset 3 Teratas*).
  - **Fallback Tanpa API Key (`Rp 0 / Zero-Key Mode`):** Bila Admin IT belum mengisi Tavily/Serper API key, panel yang sama otomatis menyediakan tombol **Buka Query Prospektor Terkurasi di Google** + kotak tempel cepat URL hasil temuan agar staf tetap mendapat manfaat matriks query B2B tanpa error.

#### Komponen 2 — Radar Berita RSS Generasi ke-2 (`10` Feed Spesifik + Parallel Multi-cURL SSRF-Safe)
1. **Perluasan & Pemurnian Preset RSS (`4` → `10` Sumber Sinyal Pembelian Tinggi):**
   - Mengganti ketergantungan pada berita ekonomi makro umum dengan **10 sumber RSS sinyal proyek fisik & IT**:
     1. *Koridor Industri Bekasi–Cikarang–Karawang* (`Jababeka, MM2100, Deltamas, GIIC, Suryacipta, KIIC`)
     2. *Koridor Industri Jakarta–Tangerang–Banten* (`JIEP Pulogadung, KBN Marunda, Jatake, ModernCikande`)
     3. *Ekspansi Pabrik & Fasilitas Manufaktur Baru Indonesia* (tanpa syarat kaku wajib tertulis kata `PT` di judul)
     4. *Gudang Baru, Distribution Center, Cold Storage & Hub Logistik*
     5. *Data Center, Gedung Server & Infrastruktur Cloud Indonesia*
     6. *Pembangunan & Cabang Baru Rumah Sakit / Klinik Utama*
     7. *Proyek Hotel, Kampus, Sekolah & Gedung Komersial Baru*
     8. *Relokasi Kantor Pusat, Renovasi Gedung & Interior Fit-Out*
     9. *Pengumuman Tender, Pengadaan & Vendor Jaringan / CCTV / Server*
     10. *KONTAN — Berita Industri & Sektor Riil*
   - Setiap feed memiliki tombol **Aktif/Nonaktif (`active` toggle)** agar tim dapat mematikan sumber yang sedang tidak relevan tanpa kehilangan URL-nya.
2. **Engine Pengambil Paralel `tkt_mkt_fetch_rss_batch_parallel()` (`curl_multi_init`):**
   - Sebelum sebuah URL feed dimasukkan ke pool `curl_multi`, wajib lolos **`tkt_mkt_validate_public_url()`** (validasi skema HTTP/HTTPS, port 80/443, resolusi DNS, penolakan IP privat/loopback/reserved/cloud-metadata) dan dipasangi **`CURLOPT_RESOLVE`** (DNS rebinding protection), **`CURLOPT_FOLLOWLOCATION => false`** (dengan maksimal 1 hop redirect tervalidasi ulang bila HTTP `301/302`), batas unduh `250 KB` via `CURLOPT_WRITEFUNCTION`, dan `CURLOPT_TIMEOUT => 5`.
   - Dieksekusi dalam gelombang paralel maksimal **`5` koneksi simultan**, menurunkan total waktu scan `10` feed menjadi **`~3–5` detik** (aman jauh di bawah batas timeout LiteSpeed).

#### Komponen 3 — Ekstraktor Entitas 2-Tahap (*2-Stage Company Extractor* & Klasifikasi Sinyal)
Mengatasi kasus nyata seperti *"Kabelmetal Indonesia Dukung Pembangunan Infrastruktur Listrik Data Center di Cikarang"*:
1. **Tahap 1 — Deterministic Legal & Brand Pattern Extractor (`0` Token):**
   - Lapis A: Pola badan hukum eksplisit (`PT / CV / UD / Perum ...` & `... Tbk`) yang sudah dibersihkan dari kata kerja berita.
   - Lapis B: Pola subjek korporat awal judul berita Indonesia: menangkap frasa `Capitalized Brand (1–4 kata)` tepat di depan kata kerja aksi korporat (*Bangun, Resmikan, Buka, Operasikan, Perluas, Relokasi, Investasi, Gandeng, Dukung, Siapkan, Teken, Kembangkan, Luncurkan*), disaring melewati **Kamus Non-Perusahaan (*Negative Subject Lexicon*)** (*Pemerintah, Kementerian, Kemenperin, Kemenkes, Pemprov, Pemkab, Presiden, Menteri, DPR, Bank Indonesia, OJK, BPS, IHSG, Rupiah, Tarif, Daftar, Proyek, Kawasan Industri, Data Center, Indonesia, Jakarta, Cikarang, dll.*) agar kata benda umum atau instansi regulator tidak pernah salah dianggap calon klien.
2. **Tahap 2 — Optional Micro-Batch AI Entity Extractor (Hemat Token, PII-Safe):**
   - Hanya dijalankan pada maksimal **`8` judul berita skor tinggi (`>= 70`)** yang pada Tahap 1 masih kosong `detected_company`-nya, digabung menjadi **1 request JSON super ringkas (~250–350 token)** ke rantai LLM (`Groq → Gemini → OpenRouter`).
   - Output mengklasifikasikan `signal_kind`: **`company_opportunity`** (ada perusahaan spesifik yang bisa diprospek) vs **`market_trend`** (artikel regulasi/tren industri umum tanpa satu perusahaan target). Hanya `company_opportunity` yang dapat diantrekan ke `Daftar Calon Klien Diriset`, sedangkan `market_trend` tetap tampil rapi di bawah dengan badge **`Info Tren Pasar`**.

#### Komponen 4 — Memori Penolakan (`ignored_companies.json`) & Deduplikasi 4-Lapis
1. **Penyimpanan `marketing/data/ignored_companies.json` (HTTP `403` Protected):**
   - Saat pengguna menekan **`Hapus`** pada kartu di `Daftar Calon Klien Diriset`, sistem otomatis mencatat entri ringkas ke `ignored_companies.json` (`ignore_id`, `company_name`, `canonical_key`, `root_host`, `reason: "deleted_by_user"`, `actor`, `created_at`, dibatasi FIFO maks `500` item).
   - Disediakan laci/modal ringan **`Daftar Diabaikan (X)`** dengan tombol **`Buka Blokir`** per item apabila staf ingin meriset kembali perusahaan tersebut di masa depan (dan apabila staf mengetik manual nama/URL perusahaan di form `#research-form`, input manual eksplisit otomatis melewati blokir!).
2. **Gerbang Deduplikasi Lintas-Modul (`tkt_mkt_check_prospect_collision()`):**
   - Setiap kandidat baru diperiksa terhadap 4 koleksi sekaligus menggunakan `tkt_mkt_canonical_company_key()` **dan** `tkt_mkt_normalize_root_host()`:
     - `leads.json` → ditandai **`Sudah di Pipeline (PIC: ...)`**
     - `outbound.json` → ditandai **`Sudah di Outbox`**
     - `research_accounts.json` → ditandai **`Sudah di Daftar Riset`**
     - `ignored_companies.json` → **disembunyikan otomatis** dari auto-queue RSS & ditandai di Prospector.

#### Komponen 5 — Penyegaran Harian Terkendali via Auto-Scheduler `v7.0.1`
- Memanfaatkan infrastruktur non-blocking `tkt_mkt_maybe_run_auto_tasks()` (`litespeed_finish_request()` — **`0 ms` dampak ke loading UI**):
  - Maksimal **1x per hari** setelah pukul `07:00 WIB` (`data/last_rss_refresh_date.txt`), server menyegarkan daftar `market_signals.json` di latar belakang tanpa langsung membanjiri `Daftar Calon Klien Diriset` (atau hanya mengantrekan maks `3` kandidat *High-Fit* ber-perusahaan jelas yang lolos *Suppression Memory*, sesuai toggle pengaturan).
  - Kartu Radar di UI menampilkan metadata transparan: **`Terakhir diperbarui: [Tanggal & Jam WIB] • [X] Sumber Aktif • [Y] Sinyal Perusahaan Baru`**.

---

### 7.4 Perhitungan Anggaran Sumber Daya, Kuota API & Skalabilitas

| Parameter Sumber Daya | Estimasi Pemakaian `v8.0` (Tim 2–3 Orang) | Batas Aman / Kuota Gratis | Mitigasi & Fallback |
| :--- | :--- | :--- | :--- |
| **Tavily Search API (`1.000`/bln)** | `~176` kredit (*Auto-Cari Web* tunggal) + `~110` kredit (*Active Prospector* ~5x/hari kerja) = **`~286` kredit/bln (`28,6%`)** | **`1.000` kredit/bulan** (reset bulanan, Rp 0 tanpa CC) | Cache query 24 jam (`prospector_cache.json`) + meter kuota lokal `data/search_quota.json` + fallback Serper / pintasan Google tanpa key. |
| **Token Cloud LLM (Batch Extractor)** | Maks `1` panggilan micro-batch (`~300` token) hanya saat ada sinyal RSS baru tanpa PT eksplisit | Groq / Gemini / OpenRouter Free-Tier | Jika LLM limit/mati, Tahap 1 (Regex + Brand Pattern Extractor) tetap berjalan `100%` deterministik (`0` token). |
| **Waktu Eksekusi Scan RSS (`10` Feed)** | **`~3,0 – 5,0` detik** via `curl_multi` paralel (2 gelombang × 5 feed, timeout `5s`/feed) | Batas nyaman UI `< 10s` (LiteSpeed timeout `30s+`) | Jika 1–2 situs media lambat, feed tersebut di-cut pada detik ke-5 tanpa menggagalkan 8–9 feed lainnya. |
| **Memori PHP (`ea-php83`) & Disk JSON** | Puncak RAM `< 8 MB` (5 stream × `250 KB`); penambahan disk total `< 200 KB` (`ignored_companies`, `prospector_cache`, `search_quota`, `market_signals` 120 item) | PHP Memory Limit shared hosting (`128M–256M`) | Auto-prune FIFO pada seluruh file JSON baru (`ignored <= 500`, `signals <= 120`, `cache <= 30` query terakhir). |

---

### 7.5 Rencana Tahapan Implementasi Modular (`Fase 8A → 8B → 8C`)

1. **Fase 8A — Memori Penolakan (`Suppression List`), Deduplikasi 4-Lapis & Smart Entity Extractor v2:**
   - File terdampak: `marketing/includes/bootstrap.php` (map store JSON baru), `marketing/includes/researcher.php` (Brand Pattern + Negative Lexicon + Micro-Batch AI Extractor + `tkt_mkt_check_prospect_collision()`), `marketing/api.php` (`research_delete` simpan ke `ignored_companies`, endpoint lihat/pulihkan daftar abaikan), `marketing/assets/app.js` & `marketing/index.php`.
2. **Fase 8B — Radar RSS v2 (`10` Sumber Spesifik), Parallel `curl_multi` SSRF-Safe & Auto-Refresh Harian:**
   - File terdampak: `marketing/includes/researcher.php` (`10` preset terkurasi + `tkt_mkt_fetch_rss_batch_parallel()`), `marketing/includes/mailer_notifier.php` (hook harian 1x pasca-`litespeed_finish_request`), `marketing/api.php` (`rss_feed_toggle` & metadata `last_rss_scan_at`), `marketing/assets/app.js`.
3. **Fase 8C — Active Sector & Region B2B Prospector (Tavily/Serper + Cache 24 Jam + Kuota Meter):**
   - File terdampak: `marketing/includes/researcher.php` (generator matriks query 6 sektor × wilayah × 3 intent + domain hygiene v2 + cache 24h + `search_quota`), `marketing/api.php` (`research_prospector_search` & `research_prospector_import`), `marketing/index.php` & `marketing/assets/app.js` (panel *Cari Prospek Baru per Sektor & Wilayah* + laci *Selective Import* responsif `360x640`).

### 7.6 Keputusan Arsitektur `v8.0` yang Sudah Dikunci User (12 Des 2026)
1. **Perilaku Auto-Refresh Harian Pagi — `Opsi A (Terkendali / Non-Intrusif)` [DISETUJUI]:**
   - Penyegaran harian di latar belakang **hanya memperbarui kolam `Berita & Sinyal Peluang Pasar` serta menampilkan badge jumlah sinyal baru**; sistem **tidak** pernah diam-diam menyisipkan perusahaan baru ke dalam `Meja Kerja / Daftar Calon Klien` tanpa aksi eksplisit staf.
2. **Strategi Eksekusi — `Terintegrasi Sekaligus (Backend Fase 8A+8B+8C + Redesign UI/UX Bagian 8)` [DISETUJUI]:**
   - Dieksekusi dalam satu rilis utuh setelah rancangan UI/UX di Bagian 8 ini disetujui, dengan protokol wajib melapor dan berhenti meminta keputusan apabila ditemukan kendala teknis/batasan eksternal di tengah pengerjaan.

---

## 8. Spesifikasi Arsitektur UI/UX & Standar Ergonomi Frontend (`v8.0`)

> **Dokumen Terpisah (Single Source of Truth Frontend):** Seluruh hasil audit heuristik usability, prinsip desain HCI/Gestalt, aturan *Design System* (hirarki 3-tingkat tombol *1 Primary CTA*, 4 warna semantik, tipografi, micro-states), wireframe spasial desktop & mobile `360×640` untuk **Redesign 2-Mode `Cari Target Klien` (`Meja Kerja Calon Klien` Sticky Master-Detail vs `+ Temukan Prospek Baru`)**, penyempurnaan navigasi Kanban `Pipeline & Site`, serta matriks checklist QA visual kini dipisahkan secara khusus ke dalam **[DESIGN.md](./DESIGN.md)**.

### Checklist Penerimaan Terpadu (`Backend Bagian 7` + `Frontend DESIGN.md`) untuk Rilis `v8.0` — **IMPLEMENTED & TERVERIFIKASI (13 Des 2026)**
- [x] **Frontend & Ergonomi UI/UX ([DESIGN.md](./DESIGN.md)):** Pola 2-Mode `Cari Target Klien` (*Sticky Master-Detail* tanpa kolom kiri kosong + Zona Kontak di atas), aturan ketat *1 Primary CTA*, *Freshness Timestamp* & *Inline Button Progress*, chip `Prospek Saya` + *Stage Jump Bar* Kanban (`flex-wrap`), serta `0px` overflow/clipping pada `360×640`, `400×738`, `768×1024`, `1024×768`, dan `1440×900` (`test_v8_ui_e2e.mjs` & `test_v6_ui_e2e.mjs` lulus penuh).
- [x] **Backend Multi-Source & Anti-Duplikat (Bagian 7):** Active Prospector (6 sektor × 8 wilayah × 3 intent via Tavily/Serper + cache 24h `prospector_cache.json` + meter kuota `search_quota.json` + fallback Google tanpa key), Parallel RSS 10 sumber (`tkt_mkt_fetch_rss_batch_parallel` `curl_multi` SSRF-safe), 2-Stage Entity Extractor (Stage 1B Brand Pattern + Negative Lexicon + Stage 2 Micro-Batch AI), `ignored_companies.json` anti-muncul-ulang, deduplikasi 4-lapis (`tkt_mkt_check_prospect_collision`), serta Auto-Refresh Harian **Opsi A** di `mailer_notifier.php` lulus penuh pada PHP `8.3.37` (`ea-php83`) dan `7.2+` (`test_v8_prospecting.php`: 48/48 PASS).

---

## 9. Arsitektur Keamanan & Pertahanan Red-Team (`v8.1` — 14 Des 2026)

Seluruh inventaris celah, pemetaan standar (`OWASP ASVS v5.0 Level 2`, `OWASP Top 10:2025`, `NIST SP 800-63B`), serta SOP pentest terdokumentasi di **[SECURITY.md](./SECURITY.md)**. Keputusan arsitektural kunci (*ADR*) yang diambil pada `v8.1`:

1. **ADR-SEC-01 — Self-Hosted Tailwind (`tailwind.min.css`) & Lucide (`vendor/lucide.min.js`) + Script Eksternal (`gtm-init.js`, `login.js`):**
   - *Masalah:* Mengandalkan `cdn.tailwindcss.com` dan `unpkg.com/lucide@latest` memaksa `'unsafe-inline'`/`'unsafe-eval'` di `Content-Security-Policy` dan membuka risiko *supply-chain* `@latest`.
   - *Keputusan:* Build `marketing/assets/tailwind.min.css` secara deterministik via Tailwind CLI (`v3.4.17`) dan host `lucide.min.js` (`v0.468.0`) secara lokal. Memungkinkan header `Content-Security-Policy` ketat (`script-src 'self' https://www.googletagmanager.com`, tanpa `'unsafe-inline'`/`'unsafe-eval'`) tanpa mengorbankan tema crimson `#d9141d` maupun ikon UI.
2. **ADR-SEC-02 — Pemisahan Kunci Enkripsi Aplikasi (`data/.app_key`) & Recovery Key (`marketing_recovery_key`):**
   - *Masalah:* Sebelumnya `cms_admin_key` dipakai ganda untuk CMS testimoni root, fallback reset password, dan derivasi kunci enkripsi `AES-256-GCM` portal marketing — pelanggaran prinsip pemisahan kunci, apalagi `cms_admin_key` belum di-throttle pada endpoint delete root.
   - *Keputusan:* Pisahkan enkripsi `v2:` memakai seed 256-bit lokal `data/.app_key` (`0600`) dengan kompatibilitas baca mundur `v1:`, prioritaskan `marketing_recovery_key` untuk pemulihan akun, dan kunci `teknotama_api.php` agar `REMOTE_ADDR` & rate-limit `cms_admin_fail` (`429`) melindungi seluruh aksi CMS root.
3. **ADR-SEC-03 — Transaksi JSON Atomik Ber-`flock` (`tkt_mkt_mutate_json()`) & Non-Lockout NAT Kantor:**
   - *Masalah:* Pola *read-modify-write* terpisah di mutasi JSON dan jendela sinkronisasi `teknotama_api.php` berisiko *lost update* / *file wipe* saat dipindai paralel, sedangkan rate-limit login sebelumnya menghitung juga login yang berhasil (berisiko mengunci 1 IP Wi-Fi kantor).
   - *Keputusan:* Seluruh mutasi data memakai `LOCK_EX` pada `data/.locks/*.lock` + penulisan atomik `tempnam`/`rename`, dan limiter login memisahkan pengecekan (`allowed`) vs pencatatan (`record` saat gagal saja) ditambah dummy `password_verify` *constant-time*.
4. **ADR-SEC-04 — Pencabutan Sesi Instan (`session_nonce`) & Lockdown Jaringan Outbound (`SMTP TLS` + `inet_pton` SSRF + GAS *Fail-Closed*):**
   - *Masalah:* Sesi aktif lama bertahan pasca reset password, `auto_tick` me-refresh idle window, SMTP kustom dapat diarahkan ke port internal atau plaintext, serta webhook `Code.gs` *fail-open* bila `SHARED_SECRET` kosong.
   - *Keputusan:* Pasang `session_nonce` per user + cek `password_updated_at > _auth_issued_at`, kecualikan `auto_tick` dari refresh `_last_activity`, tambah batas sesi absolut 16 jam (`57600`s), kunci SSRF biner `inet_pton` IPv4/IPv6/NAT64 (`CURL_IPRESOLVE_V4`), wajibkan SMTP TLS/SSL port `465`/`587` dengan wajib input ulang password bila host/port/user berubah, kunci `gas/Code.gs` fail-closed (`timingSafeEqual_`), dan bungkus input eksternal dengan sanitasi formula sel serta `<untrusted_data>` untuk LLM.

---

## 10. Ekspansi Arsitektur `v9.0` — Multi-Portal SEO Governance CMS, Smart Trend/CTR Copilot, & Unified Analytics Hub (`STATUS: IMPLEMENTED & TERVERIFIKASI LOKAL — 25 Des 2026`)

> **Dokumen Riset & Blueprint Implementasi Lengkap:**
> - **[SEO_CMS_ANALYTICS_RFC.md](./SEO_CMS_ANALYTICS_RFC.md)** — Evaluasi kritis 4 visi Mentor, benchmark kompetitor industri, hasil audit live GA4/GSC/GTM (Bagian 3.3), kontrak anti-regresi (Bagian 8.2), Blueprint Teknis Fase 9A–9D (Bagian 10), serta **Inventaris Implementasi & Hasil Verifikasi 15 Suite (Bagian 11)**.
> - **[DESIGN.md (Bagian 8)](./DESIGN.md)** — Spesifikasi UI/UX *Adaptive Dual-Workspace Switcher*, 4 menu fokus `Workspace 2: SEO & Analytics Hub`, grafik SVG lokal bebas CDN, *Sticky Master-Detail SEO Editor* + *Live SERP Pixel Preview*, & verifikasi `20/20` responsif `360×640`–`1440×900`.
> - **[SECURITY.md (Bagian 8)](./SECURITY.md)** — Addendum pemodelan ancaman `TB-7`..`TB-9` dan 7 kontrol keamanan wajib `SEC-V9-01`..`SEC-V9-07` (**terverifikasi**).
> - *Status Saat Ini:* **Seluruh Fase `9A + 9B + 9C + 9D` telah diimplementasikan dan lulus `15/15` suite pengujian lokal (10 PHP + 5 Chrome E2E) + audit sibling portal — siap commit & pembuatan Deployment Manifest.**

### Ringkasan Keputusan Arsitektur yang Diusulkan (`ADR-v9-Draft`)
1. **ADR-09A — Pola *Dual-Workspace Switcher* & RBAC 2-Dimensi (`Role × Property Scope Labels`):**
   - Memisahkan **`Workspace 1: CRM & Prospek B2B`** (5 menu sales lapangan eksisting `v8.0`) dari **`Workspace 2: SEO & Analytics Hub`** agar UI sales tidak kembali *overengineered*, sekaligus menerapkan filter otorisasi server-side ketat pada `user.scopes` (`["*"]` untuk CEO Pak Bram & Admin IT vs `["b2b_crm"]`, `["company_profile"]`, `["teknogame"]`, `["teknotools"]`, `["teknoresearch"]`, `["teknotaxai"]`) guna mencegah kebocoran data klien B2B/Master Harga/BAST lintas tim produk.
2. **ADR-09B — *Structured SEO Override Registry + Immutable System Locks* vs Raw HTML `<head>` Editing:**
   - Menolak pengeditan `<head>` mentah bebas demi mencegah *Stored XSS*, terhapusnya tag vital (`GTM-K8MSKHH7`, verifikasi GSC, AdSense, `hreflang`, Google Scholar `citation_*`), kesalahan `noindex`, atau tertimpanya `/games/` oleh CI `sync-games.yml` (`rsync --delete` + React 19 RSC `__next_f`). Menggunakan *Structured Registry* ber-riwayat versi (`1-Click Rollback`) dengan adapter spesifik per zona.
3. **ADR-09C — *GSC Striking-Distance CTR Copilot (HITL + Uji 14 Hari) & Trend-to-FAQ Pipeline* vs *Full-Auto Blind Meta Rewriting*:**
   - Mengganti mutasi `<title>`/`<meta>` otomatis buta (yang berisiko >60–70% di-rewrite paksa oleh Google, merusak keselarasan `<h1>`, memicu *pogo-sticking*, dan melanggar *Google Spam Policies*) dengan deteksi peluang nyata **GSC Posisi 4–20 ber-CTR rendah (`1-Click Approve` + evaluasi `14 hari pre vs post`)** serta pembuatan **FAQ Schema / Content Brief** dari tren Google yang relevan per taksonomi sub-portal.
4. **ADR-09D — *Hybrid Medallion Analytics Warehouse (`GSC API + GA4 Data API + First-Party Conversion Rollup`)* di Atas `PDO` (`SQLite3` Zero-cPanel / `MySQL`):**
   - Menghindari raw pageview hit tracker murni di PHP shared hosting (yang akan membebani *CloudLinux Entry Processes*/IOPS dan buta terhadap data pra-klik Google SERP). Sebagai gantinya, menyatukan data pra-klik **GSC API**, perilaku pasca-klik **GA4 Data API** lintas property (`GTM-K8MSKHH7`, `571573158` TeknoTools, `G-BB3GKDLTSQ` TeknoGame), dan counter konversi bisnis internal kebal AdBlocker ke tabel rollup harian berindeks `(property_id, metric_date)` menggunakan worker non-blocking `litespeed_finish_request()` dan grafik lokal bebas CDN (patuh Strict CSP `v8.1`).
5. **ADR-09E — *Kontrak Anti-Regresi `v1.0–v8.1` & Isolasi Payload `bootstrap` Anti-BOLA* (`IMPLEMENTED & TERVERIFIKASI` 25 Des 2026):**
   - Seluruh keputusan telah dieksekusi modular di `includes/{rbac_scopes,analytics_store,google_api_client,seo_registry,seo_copilot}.php`, `assets/analytics-hub.js`, hook `< 0.1 ms` pada `teknotools`/`teknoresearch`/`teknotaxai`, `teknotama_api.php` (kompatibel `7.2.34`), serta `apply_seo_overrides()` pada `.github/scripts/optimize_games_seo.py` (0 edit manual di `games/`). Label tampilan `Marketing` & `Ketua Marketing` dipertahankan utuh sambil menambahkan peran `viewer` (`Pengamat / Analis`). Seluruh **15/15 test suite** lulus (`test_v9_full.php` `77/77`, `test_v9_ui_e2e.mjs` `41/41`, `test_v81_security.php` `87/87`, `test_v81_security_e2e.mjs` `36/36`, `test_v8_prospecting.php` `48/48`, `test_v8_ui_e2e.mjs` `49/49`, `test_v7_automation.php` `50/50`, `test_v6_rbac_trash.php` `104/104`, `test_v6_ui_e2e.mjs` `33/33`, `test_v4_forgot_pw.mjs` `20/20`, & `test_research_unit`/`v2`/`v3`/`v4`/`v5` PASS).

### Checklist Pengingat Operasional Terbuka `v9.x` (Wajib Diingatkan Hingga Tuntas)
- [x] **Pengingat #1 — `Publish app` Google OAuth2 (Batas 7 Hari Mode Testing):** Selesai dikonfigurasi & di-publish ke mode *Production* oleh Admin (`2 Januari 2027`).
- [ ] **Pengingat #3 — `GA4 TeknoGame (/games/)` Masih `0` di `Tekno Main`:** Tambahkan dual-config `gtag('config', 'G-C7DB0J5TH0')` melalui repo `ImmanuelValentino/Teknogames` **atau** isi **`GA4 Override TeknoGame`** (bila memiliki akses ke properti `G-BB3GKDLTSQ`). Banner di dashboard otomatis hilang begitu data GA4 `teknogame` masuk atau override diisi.

---

## 11. Rencana & Status Implementasi `v9.1` — Augmented Analytics & Decision Intelligence Engine (`STATUS: IMPLEMENTED & TERVERIFIKASI LOKAL`, 27 Des 2026)

> **Rujukan Spesifikasi Lengkap `v9.1`:**
> - **[SEO_CMS_ANALYTICS_RFC.md (Bagian 12)](./SEO_CMS_ANALYTICS_RFC.md)** — Pemetaan *Automated Data Analyst vs Data Scientist*, arsitektur fusi data 3-lapis, rumus matematika eksak 5 mesin statistik deterministik, peta file, & matriks pengujian.
> - **[DESIGN.md (Bagian 9)](./DESIGN.md)** — Arsitektur penyajian **2-Lapis** (*Bahasa Bisnis Eksekutif* di permukaan + laci *Meja Kerja Analis "Show Your Work"* lengkap dengan rumus/tabel bukti) serta **Disclaimer Wajib Cross-Check**.
> - **[SECURITY.md (Bagian 9)](./SECURITY.md)** — Pemodelan ancaman jembatan lintas-database internal (`TB-10`) dan 5 kontrol anti-kebocoran & anti-kerusakan (`SEC-V91-01` s.d. `SEC-V91-05`).

### 11.1 Latar Belakang Bisnis & Umpan Balik Mentor Magang (27 Des 2026)
- Mentor magang mengevaluasi bahwa dashboard analitik `v9.0` masih bersifat *descriptive reporting* ("sekadar memindahkan angka GA4/GSC"), sehingga belum menghasilkan *insight* baru yang meringankan pekerjaan **Data Analyst** perusahaan.
- Berdasarkan diskusi dan 3 keputusan yang dikunci user pada 27 Desember 2026:
  1. **Cakupan Fitur `v9.1`:** Mengimplementasikan **5 Mesin Analitik Otomatis** (*Root-Cause & Kitagawa Contribution Analysis*, *Weekday/Weekend MAD Anomaly & Content Decay Radar*, *Cross-DB 4-Quadrant Traffic vs Business Value Matrix*, *14-Day Damped Holt Forecasting + Confidence Band*, dan *Subfolder Health Score & Impact-Ranked Action Queue*).
  2. **Integrasi Lintas-DB Aman & Bebas Kebocoran Data:** Menyatukan GSC + GA4 dengan agregat konversi bisnis nyata dari `marketing/data/leads.json`, `teknotools/data/{teknotools,teknotools_auth}.sqlite3`, `teknotaxai/data/teknotaxai.sqlite3`, dan `teknoresearch/` secara **100% Read-Only (`mode=ro`)**, **Aggregate-Only (`0` PII)**, **terisolasi penuh oleh `user.scopes`**, dan *fail-safe* tanpa pernah mengganggu transaksi portal sibling yang sedang berjalan.
  3. **Penyajian 2-Lapis & Tata Kelola Verifikasi Manusia:** Menampilkan **kesimpulan Bahasa Bisnis** yang mudah dipahami direksi/mentor terlebih dahulu, dilengkapi pembuktian matematis lengkap bergaya **Meja Kerja Analis** (*rumus, parameter $N$/Median/MAD/RMSE, tabel angka mentah, & ekspor CSV*) serta **Disclaimer Wajib Cross-Check / Double-Check** agar setiap rekomendasi otomatis tetap diverifikasi silang oleh analis manusia sebelum keputusan strategis diambil.

### 11.2 Catatan Keputusan Arsitektur (`ADR-09F` & `ADR-09G`)
1. **ADR-09F — *Deterministic Statistical Engine in Pure PHP (`< 15 ms`) + Read-Only Sibling Aggregate Bridge* vs *Black-Box LLM Guessing / Heavy Python Daemon*:**
   - *Alasan:* Shared hosting cPanel (`baciro.idweb.host`) tidak mengizinkan daemon Python (`pandas`/`Prophet`), sedangkan meminta LLM menghitung statistik dari tabel mentah berisiko halusinasi angka dan boros kuota token. Dengan mengimplementasikan rumus statistik tertutup (*Kitagawa-Oaxaca decomposition*, *Modified Z-Score MAD*, *Damped Holt smoothing*) langsung dalam PHP `8.3` di atas tabel rollup SQLite + koneksi `SQLITE3_OPEN_READONLY` ke DB produk, seluruh perhitungan selesai dalam `< 15 ms`, deterministik `100%`, dapat diaudit ulang di Excel/Python, dan tidak menyentuh/mengunci proses penulisan aplikasi sibling.
2. **ADR-09G — *Two-Layer Progressive Disclosure (Business Summary $\rightarrow$ Analyst Workbench) & Mandatory Cross-Check Governance*:**
   - *Alasan:* Eksekutif/CEO membutuhkan jawaban *"Kenapa berubah & harus berbuat apa?"* dalam 5 detik tanpa istilah statistik, sedangkan Data Analyst membutuhkan transparansi rumus, ukuran sampel ($N$), pemisahan jujur antara *Konversi DB Riil* vs *Proksi Engagement GA4*, tabel bukti mentah, serta pengingat eksplisit (*disclaimer*) bahwa model otomatis tetap memiliki keterbatasan (jeda GSC H-2, AdBlocker GA4, faktor eksternal di luar web) sehingga wajib di-*cross-check*.

---

## 12. Blueprint & Status Implementasi `v10.0` — `TeknoAnalyticSystem` (`TAS`) (*Sovereign First-Party Analytics Engine + Side-by-Side GA4 Benchmark*) (`STATUS: IMPLEMENTED & TERVERIFIKASI LOKAL`, 2 Jan 2027)

> **Rujukan Spesifikasi Lengkap `v10.0`:**
> - **[SEO_CMS_ANALYTICS_RFC.md (Bagian 13)](./SEO_CMS_ANALYTICS_RFC.md)** — Arsitektur *3-Stage Micro-Telemetry Pipeline*, spesifikasi matematika eksak 6 kelompok algoritma `TAS` + 5 KPI adaptif zona, DDL 5 tabel baru `tas_*`, & peta pemasangan sensor 5 zona publik.
> - **[DESIGN.md (Bagian 10)](./DESIGN.md)** — *3-Mode Engine Switcher* (`TeknoAnalyticSystem`, `Bandingkan TAS vs GA4`, `GA4 + GSC Klasik`), pill *Live Active Pulse 5m*, panel Rekonsiliasi Varians & Sinergi Lintas-Subfolder, serta perluasan *Meja Kerja Analis*.
> - **[SECURITY.md (Bagian 10)](./SECURITY.md)** — Pemodelan ancaman kolektor publik (`TB-11`) & 6 kontrol wajib (`SEC-V10-01` s.d. `SEC-V10-06`).

### 12.1 Konteks Bisnis & Keputusan Desain User (2 Januari 2027)
- Mentor magang menginginkan pengembangan mesin analitik mandiri yang **betulan menyaingi Google Analytics**, di mana angka analitiknya diolah dengan **algoritma racikan PT Teknotama sendiri** (bukan sekadar menyalin data API GA4).
- Keputusan yang telah dikunci user pada 2 Januari 2027:
  1. **Nama Modul & Mesin:** **`TeknoAnalyticSystem` (`TAS`)**.
  2. **Strategi Prototipe Awal:** Tetap menyimpan integrasi GA4 sebagai **pembanding berdampingan (*Side-by-Side Variance Benchmark*)** untuk membuktikan keunggulan & menjelaskan selisih angka `TeknoAnalyticSystem` terhadap GA4 secara objektif.
  3. **Cakupan Instrumentasi:** Dipasang pada seluruh **5 zona publik** (`/` Company Profile, `/teknotools/`, `/games/`, `/teknoresearch/`, dan `/teknotaxai/`).
  4. **Komposisi Metrik & Algoritma:** Mengimplementasikan 6 kelompok algoritma inti (`True Reach & AdBlock Recovery`, `Human Authenticity Score HAS 0–100`, `Active Attention Time AAT & Quality Engagement Index QEI 0–100`, `UX Friction Rage/Dead Click`, `Cross-Subfolder Ecosystem Halo & Attention Attribution`, `Live Pulse 5m + GA4 Reconciliation`) ditambah 5 KPI nilai utama adaptif per subfolder.

### 12.2 Catatan Keputusan Arsitektur Baru (`ADR-10A` s.d. `ADR-10C`)
1. **ADR-10A — *3-Stage Decoupled Append-Only Telemetry Pipeline* vs *Direct Per-Hit SQLite/MySQL Writes*:**
   - *Masalah:* Menulis langsung ke database SQLite pada setiap pageview di 5 zona publik akan menimbulkan *lock contention* (`SQLITE_BUSY`) dan membebani *CloudLinux Entry Processes* di shared hosting cPanel.
   - *Keputusan:* Pisahkan menjadi (1) sensor ringan `/assets/tas/tas-client.js` (`~4 KB defer`, `sendBeacon`), (2) mikro-kolektor `/assets/tas/pulse.php` tanpa session/DB (`FILE_APPEND | LOCK_EX` ke `marketing/data/tas_buffer/events_YYYYMMDD_HH.jsonl` $\rightarrow$ `HTTP 204` dalam `< 3–5 ms`), dan (3) pemroses batch `marketing/includes/tas_engine.php` yang menguras buffer dalam 1 transaksi SQLite via `litespeed_finish_request()` + *lazy micro-drain* saat dashboard dibuka, lalu menghapus shard lama otomatis.
2. **ADR-10B — *Neutral First-Party Endpoint Naming & Passive GA4-Blocked Probe*:**
   - *Masalah:* Daftar blokir `EasyList`/`EasyPrivacy` memblokir URL yang memuat kata `/analytics`, `/collect`, `/beacon`, `/tracker`, atau `/telemetry`.
   - *Keputusan:* Gunakan jalur *first-party* bernomor aset netral (`/assets/tas/tas-client.js` & `/assets/tas/pulse.php` dengan `.htaccess` `ea-php83`), serta ukur secara pasif kegagalan muat `window.google_tag_manager` sehingga `TeknoAnalyticSystem` dapat menghitung eksak `% pengunjung pemakai AdBlocker yang terselamatkan`.
3. **ADR-10C — *Cookieless Daily-Rotating Salt Hash (`v_d`)* Patuh UU PDP RI:**
   - *Keputusan:* Gunakan `HMAC-SHA256` dari *daily salt* (`data/.app_key` + tanggal WIB) atas subnet IP terpotong (`/24` IPv4, `/48` IPv6) + keluarga UA + bahasa + bucket layar tanpa menyimpan IP mentah maupun cookie pelacak. Menjamin kepatuhan UU PDP No. 27/2022 sekaligus memungkinkan perajutan perjalanan lintas-subfolder pada hari yang sama.

### 12.3 Rencana Tahapan Eksekusi Kode (Menunggu Aba-Aba User)
1. **Tahap 10A — Mikro-Kolektor & Sensor 5 Zona (`assets/tas/{.htaccess, pulse.php, tas-client.js}` + Hook 5 Zona):**
   - Pasang skrip `defer` di 10 halaman HTML root (kecuali `admin-testimoni.html`), `teknotools/views/layouts/footer.php`, `.github/scripts/optimize_games_seo.py` (CI-safe), `teknoresearch/templates/layout.php`, dan `teknotaxai/views/layout.php`.
2. **Tahap 10B — Batch Rollup & 6 Mesin Algoritma `TeknoAnalyticSystem` (`marketing/includes/tas_engine.php`, `analytics_store.php`, `api.php`):**
   - Tambah 5 tabel `tas_*` di `analytics_hub.sqlite3`, drain worker ber-lock `tas_rollup.lock`, endpoint `GET ?action=tas_live_pulse` & perluasan `analytics_overview` + `analytics_export_workbench` ber-filter ketat `user.scopes` (`SEC-V10-01`..`06`).
3. **Tahap 10C — UI 3-Mode `TeknoAnalyticSystem vs GA4` & Suite Verifikasi E2E (`marketing/index.php`, `assets/analytics-hub.js`, `tailwind.min.css`):**
   - Tambah *Segmented Engine Bar*, pill `Live Pulse 5m`, 6 kartu KPI `TAS`, grafik perbandingan SVG `TAS vs GA4`, panel Rekonsiliasi & Efek Halo Ekosistem, perluasan Meja Kerja Analis, serta uji otomatis penuh (`test_v10_tas_engine.php` + `test_v10_tas_e2e.mjs` + regresi 18 suite eksisting).

---

## 13. Blueprint & Status Implementasi `v10.1` — `Product Trend & Catalog-Gap Roadmap Radar` (`TeknoGame` & `TeknoTools`) (`STATUS: IMPLEMENTED & TERVERIFIKASI LOKAL`, 2 Jan 2027)

> **Rujukan Spesifikasi Lengkap `v10.1`:**
> - **[SEO_CMS_ANALYTICS_RFC.md (Bagian 14)](./SEO_CMS_ANALYTICS_RFC.md)** — Arsitektur Triangulasi 3 Sinyal (*External Market/Autocomplete + Live Dynamic Catalog-Gap & User Request Board + `TeknoAnalyticSystem` `AAT`/`QEI` & GSC*), rumus `BOS (0–100)`, & struktur `Mini-GDD / Mini-PRD`.
> - **[DESIGN.md (Bagian 11)](./DESIGN.md)** — Sub-tab ke-3 `Radar Ide Game & Tool` (`#btn-cop-tab-radar` / `#cop-panel-radar`) di dalam `#view-hub_copilot`, aturan `<= 1` Primary CTA `#d9141d`, & tata letak anti-overflow `360×640`.
> - **[SECURITY.md (Bagian 11)](./SECURITY.md)** — Kontrol `SEC-V101-01` s.d. `SEC-V101-04` (isolasi RBAC 2D `teknogame`/`teknotools`, allowlist SSRF hardcoded, `SQLITE3_OPEN_READONLY` zero-PII pada `tool_requests`, & `<untrusted_data>` anti-prompt-injection).

### 13.1 Konteks Kebutuhan Tim Developer & Keputusan User (2 Januari 2027)
- User menanyakan kemungkinan menambahkan fitur analisis tren khusus produk agar tim developer mengetahui **game atau web tool apa yang sedang hangat/dibutuhkan** sebagai acuan pembuatan produk berikutnya, sekaligus meminta agar deployment produksi `v10.0` digabung menjadi satu manifest bersama `v10.1`.
- Dua keputusan desain yang telah dikunci user:
  1. **Penempatan UI:** Sebagai sub-tab baru **`Radar Ide Game & Tool`** di dalam menu **`Peluang & Tren AI`** (`#view-hub_copilot`), menjaga sidebar `Workspace 2` tetap bersih 4 menu.
  2. **Cakupan Target:** Mendukung **`TeknoGame` dan `TeknoTools` sekaligus**, terpartisi ketat mengikuti label `user.scopes` masing-masing anggota tim.

### 13.2 Catatan Keputusan Arsitektur (`ADR-10D` & `ADR-10E`)
1. **ADR-10D — *3-Signal Product Opportunity Triangulation* vs *Generic Keyword Trend Scraping*:**
   - *Alasan:* Daftar trending umum (seperti berita selebriti/politik di Google Trends harian) tidak berguna bagi developer game HTML5 maupun pembuat web tool. Dengan mengawinkan (1) sinyal pasar spesifik domain (itch.io HTML5 RSS, Google Autocomplete seed game/utilitas Indonesia, & vote nyata pengguna di tabel `tool_requests` `teknotools.sqlite3`), (2) pemindaian katalog aktif otomatis dari disk (`26` game di `games/play/*.html` & `11+` tool di `teknotools/config/tools.php`) untuk memisahkan **`Celah Baru (new_gap)`** vs **`Ekspansi Katalog (expansion)`** serta mencegah kanibalisasi SEO terhadap `kalkulator-boq-it.html` dan `teknotaxai`, serta (3) metrik `AAT`/`QEI` `TeknoAnalyticSystem` + `GSC`, setiap rekomendasi memiliki dasar pasar, bukti kekosongan katalog, dan jaminan kelayakan teknis di shared hosting cPanel / HTML5 browser.
2. **ADR-10E — *Zero-Waste 24h Cached Mini-GDD & Mini-PRD Spec Builder*:**
   - *Alasan:* Agar rekomendasi tren langsung siap dibawa ke sprint diskusi developer tanpa membuang kuota token LLM berulang, tombol 1-klik `Buat Mini-GDD` / `Buat Mini-PRD` menyimpan spesifikasi terstruktur di `data/seo_copilot_cache.json` selama `24 jam` dan dilengkapi generator spesifikasi deterministik lokal apabila API LLM eksternal sedang mencapai batas kuota.

---

## 14. Backlog Remediasi Audit IEEE 1028 (`IEEE-1028-SAR-TKT-2026-001` — Zona B `/marketing/`)

> **Diverifikasi terhadap `HEAD @ f251556` (2 Januari 2027):** Bagian ini adalah panduan eksekusi terisolasi untuk AI Agent spesialis `/marketing/`. Jangan menyentuh `/games/` (sudah diserahkan ke tim dev game) atau sub-portal lain saat mengerjakan backlog Zona B ini.

### 14.1 Status Temuan Audit Zona B

| ID & Level | Status di `f251556` | Lokasi Kode & Deskripsi Teknis | Rencana Tindakan Korektif Eksak |
| :--- | :--- | :--- | :--- |
| **MAJ-01 [P0 Blocker]** | **BELUM TERFIX** | `marketing/api.php` baris `2372–2452` (`$action === 'integrations_save'`): membentuk array `$updated` yang hanya berisi 12 kunci CRM/Telegram/GAS/Search lalu memanggil `tkt_mkt_write_json('integrations', $updated)` secara penuh, sehingga **menghapus seluruh kredensial Google OAuth2 Read-Only, Service Account JSON terenkripsi, GSC Site URL, GA4 Property ID, & daftar `properties`** yang disimpan oleh `analytics_config_save` pada `integrations.json` yang sama. | Ganti pembacaan + `tkt_mkt_write_json('integrations', $updated)` menjadi mutasi atomik ber-`flock(LOCK_EX)` melalui **`tkt_mkt_mutate_json('integrations', function ($current) use (...) { ... })`**. Di dalam callback, lakukan *merge-in-place* (`if (!is_array($current)) $current = array();` lalu timpa hanya ke-12 kunci CRM/Telegram/GAS/Search/Cron pada `$current` dan `return $current;`) agar seluruh kunci milik Unified Analytics Hub tetap utuh 100%. Tambahkan *regression test* otomatis yang menyimpan konfigurasi OAuth2/GA4 dummy lalu memanggil logika `integrations_save` dan memastikan seluruh kunci analitik tidak hilang. |
| **MAJ-06 [P1 High]** | **SUDAH TERFIX (`v10.0` `39c3fa5`)** | `marketing/api.php` baris `394` & `2470` (`bootstrap` & `auto_tick`): pada baseline audit `7ee4483` masih memeriksa `!empty($config['google_sa_json'])`. | **Tidak perlu diubah lagi** — pada `HEAD @ f251556` sudah menggunakan `tkt_mkt_google_has_credentials($config)` sehingga Mode 1 (Google OAuth2 Read-Only) maupun Mode 2 (Service Account) sudah otomatis menjalankan sinkronisasi latar 4 jam. Pertahankan agar tidak regresi. |
| **MAJ-07 [P1 High — Sisi Zona B]** | **PARSIAL (SOP & UI Guard)** | `marketing/includes/seo_registry.php` & `marketing/api.php` baris `402` (`seo_export_git_patch`): fitur Multi-Portal SEO CMS dapat memodifikasi langsung file HTML statis root di `/public_html/`, sehingga berisiko tertimpa (*configuration drift*) apabila patch belum di-commit ke Git sebelum deploy berikutnya. | Endpoint `GET ?action=seo_export_git_patch` sudah tersedia; tambahkan banner pengingat/indikator *"Uncommitted Live SEO Overrides"* di UI sub-tab `Kelola Tag SEO` beserta tombol unduh patch cepat dan dokumentasikan kewajiban ekspor patch sebelum deploy FTP di bagian operasional `README.md`. *(Catatan: pencabutan AdSense & redaksi ISO pada 10 HTML root dikerjakan terpisah oleh AI Agent Zona A).* |
| **MIN-06 [P2 Minor]** | **BELUM TERFIX** | `marketing/api.php` baris `2956–3056` (`$action === 'research_prospector_import'`): membaca `$existingAccounts = tkt_mkt_read_json('research_accounts', array())` sebelum loop crawl eksternal (~25 detik), lalu memanggil `tkt_mkt_write_json('research_accounts', array_values($existingAccounts))` di akhir tanpa lock (*TOCTOU race condition* yang dapat menimpa perubahan rekan setim selama crawl berlangsung). | Lakukan validasi URL SSRF dan *external crawl* untuk maksimal 5 kandidat **di luar lock** ke dalam array sementara `$crawledCandidates`. Setelah seluruh crawl selesai, panggil **`tkt_mkt_mutate_json('research_accounts', function ($latestAccounts) use ($crawledCandidates, ...) { ... })`** untuk mengecek ulang deduplikasi domain/nama terhadap state terbaru dan menggabungkan item baru secara atomik. |
| **MIN-07 [P2 Minor]** | **BELUM TERFIX** | (1) `tkt_mkt_is_https()` di `marketing/includes/bootstrap.php` baris `17–29` langsung memercayai `$_SERVER['HTTP_X_FORWARDED_PROTO']` tanpa memvalidasi IP proxy; (2) `marketing/login.php` baris `247` masih menampilkan label `Kode OTP (Email / TG)` padahal OTP eksklusif dikirim via Email; (3) `marketing/cron.php` baris `56–78` baru mengeksekusi `queue`, `reminders`, dan `tas` (belum mencakup sinkronisasi `rss` & `analytics`). | (1) Hanya percayai `HTTP_X_FORWARDED_PROTO` bila `REMOTE_ADDR` termasuk `trusted_proxies` yang dikonfigurasi eksplisit (di LiteSpeed cPanel `$_SERVER['HTTPS']` dan `SERVER_PORT == 443` sudah aktif native); (2) Ubah label di `login.php:247` menjadi `Kode OTP Email`; (3) Tambahkan dukungan `--task=rss` dan `--task=analytics` (serta sertakan keduanya dengan throttle aman pada `--task=all` apabila `tkt_mkt_google_has_credentials($config)` aktif) di `marketing/cron.php`. |

### 14.2 Gate Verifikasi Wajib Setelah Remediasi Zona B
1. Jalankan `php -l` pada seluruh file `.php` di `marketing/` (bebas sintaks PHP `8.4`/`8.5`, kompatibel `ea-php83`) dan `node --check` pada `marketing/assets/*.js`.
2. Jalankan suite pengujian otomatis di `marketing/` (termasuk uji regresi `integrations_save` vs kredensial OAuth2/GA4/GSC dan uji konkurensi/merge `research_prospector_import`).
3. Pastikan `git status` bersih dari perubahan apa pun di `marketing/data/*` maupun `marketing/config/portal_config.php`, lalu catat log pengerjaan di `marketing/LOGS.md`.
