# SOP & Skema Pengecekan Link GitHub Anggota Tim (`GITHUB_INTAKE_SOP.md`)

> **Ditujukan untuk:** Lead Developer / Reviewer / AI Coding Agent Integrasi  
> **Tujuan:** Memastikan setiap link repositori, fork, atau Pull Request GitHub dari anggota tim dapat diaudit, disesuaikan, dan diintegrasikan ke `https://teknotama.com/teknotools/` secara aman, bebas konflik, kompatibel penuh dengan **cPanel / CloudLinux / LiteSpeed (`ea-php83`)**, serta memenuhi standar SEO & AdSense.  
> **Dokumen Terkait:** [TOOL_BUILDER_GUIDE.md](./TOOL_BUILDER_GUIDE.md) &bull; [AGENTS.md](./AGENTS.md) &bull; [IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md)

---

## 1. Tiga Pola Link GitHub yang Mungkin Diterima

Saat anggota tim menyerahkan hasil kerjanya berupa link GitHub, klasifikasikan dulu ke salah satu pola berikut:

| Pola | Bentuk Link GitHub | Tingkat Kesiapan | Strategi Integrasi ke `/teknotools/` |
| :---: | :--- | :---: | :--- |
| **Pola A** | **PR / Branch / Fork dari `Magang-Teknotama`** yang sudah mengikuti [TOOL_BUILDER_GUIDE.md](./TOOL_BUILDER_GUIDE.md) | Tinggi | Audit diff → pastikan tidak menyentuh zona terlarang → jalankan gate QA → merge & rebuild CSS/sitemap. |
| **Pola B** | **Repo Standalone Static (`HTML + CSS + Vanilla JS`)** | Sedang | Ekstrak UI ke `views/tools/<id>.php`, logika ke `assets/js/tools/<id>.js`, konversi kelas/dark-mode ke `.tkt-*`, hapus CDN eksternal, lengkapi bilingual + SEO. |
| **Pola C** | **Repo Standalone Framework (`React / Vite / Next.js / TS`)** atau **Ada Backend Node/Python** | Perlu Porting / Konversi | **Wajib audit arsitektur!** Jika murni client-side (Vite/React), bundle output ke 1 modul IIFE self-hosted atau port ke Vanilla JS; jika memakai server Node/Python/SSR, **tolak server-nya** (ubah ke client-side atau tulis ulang micro-API PHP 8.3). |

---

## 2. Alur Pengecekan Wajib (Phase 0 → Phase 4)

```mermaid
flowchart TD
    IN["Terima Link GitHub dari Anggota Tim"] --> P0["Phase 0: Clone Terisolasi di %TEMP%\n(JANGAN clone di dalam workspace proyek!)"]
    P0 --> P1["Phase 1: Jalankan Automated Intake Audit\nphp scripts/intake-audit.php <path-repo>"]
    P1 --> GATE1{"Ada Backend Node/Python,\nSecret Hardcoded, atau\nPelanggaran Lisensi?"}
    GATE1 -->|"Ya (Blokir)"| FIX["Kembalikan ke Pembuat Tool\natau Tulis Ulang API ke PHP 8.3"]
    GATE1 -->|"Tidak / Client-Side Bersih"| P2["Phase 2: Review Manual Security, XSS, & UX\n(innerHTML, eval, CDN, CORS, ukuran bundle, mobile 360px)"]
    P2 --> P3["Phase 3: Adaptasi ke Kontrak 4 File TeknoTools\nconfig/tools.php + content/<id>.php + views/tools/<id>.php + js/tools/<id>.js"]
    P3 --> P4["Phase 4: Build CSS + Sitemap + Full QA Gate\nphp -l, check-php83, audit-seo, run_e2e.mjs"]
    P4 --> DONE["Update LOGS.md, Push main,\n& Terbitkan Deployment Manifest ke Ops Agent"]
```

---

## 3. Langkah Eksekusi Detail per Fase

### Phase 0 — Isolasi Lingkungan Uji (Wajib!)
**DILARANG** melakukan `git clone` atau `npm install` repo luar langsung ke dalam `C:\Users\Farrel\Documents\magangteknotama\`. Selalu gunakan folder sementara terisolasi:
```powershell
$tmpRepo = Join-Path $env:TEMP ("tkt-intake-" + (Get-Date -Format "yyyyMMddHHmmss"))
git clone --depth 1 <URL_GITHUB_ANGGOTA> $tmpRepo
```
*(Jika link berupa Pull Request / branch fork tertentu, tambahkan `-b <nama-branch>` atau fetch PR ref secara terpisah.)*

### Phase 1 — Jalankan Pemindaian Otomatis (`intake-audit.php`)
Jalankan skrip pemindai bawaan TeknoTools terhadap folder hasil clone:
```powershell
Set-Location "c:\Users\Farrel\Documents\magangteknotama\teknotools"
php scripts/intake-audit.php $tmpRepo
```
Periksa seluruh kategori temuan yang dilaporkan:
1. **Inkompatibilitas Server cPanel (`CRITICAL`):**
   - Ada `server.js`, `express`, `fastify`, `next start`, `app/api/`, `pages/api/`, `'use server'`, `uvicorn`, `flask`, `django`, `Dockerfile`, `docker-compose.yml`, atau `socket.io`? → **TIDAK BISA JALAN** di shared hosting cPanel.
   - Ada pemanggilan API AI/eksternal yang menaruh API key di frontend JS? → **TOLAK**. Jika memang wajib pakai AI/server lookup, API key hanya boleh di server (`teknotama_secrets.php` atau `config/*secrets*.php` luar Git) melalui endpoint PHP 8.3 yang di-rate-limit.
2. **Ketergantungan CDN & Aset Eksternal (`HIGH`):**
   - Apakah memuat `cdn.tailwindcss.com`, `unpkg.com`, `cdn.jsdelivr.net`, `cdnjs.cloudflare.com`, `fonts.googleapis.com`, atau script analytics/iklan liar?
   - **Tindakan:** Hapus seluruh `<script>` / `<link>` CDN eksternal. Unduh/bundle library JS yang dibutuhkan ke `teknotools/assets/vendor/<lib>.min.js` (periksa lisensi MIT/Apache/BSD, hapus `//# sourceMappingURL=`).
3. **Kerentanan Keamanan & XSS (`HIGH`):**
   - Apakah ada `innerHTML =`, `outerHTML =`, `document.write(`, `eval(`, `new Function(`, `dangerouslySetInnerHTML`, atau `v-html` dengan input pengguna? → **WAJIB refactor ke `textContent` / `createElement`**.
   - Jika memakai `<input type="file">`: apakah ada proteksi tipe MIME/ekstensi serta peringatan batas ukuran RAM browser HP (mis. >25 MB untuk gambar / >50 MB untuk PDF)?
   - Jika ada file `.php`: pastikan nol sintaks PHP 8.4/8.5, wajib escape HTML (`tkt_e()`), wajib proteksi SSRF bila ada `curl`/`stream_socket_client`, dan wajib rate-limit/HMAC bila menulis ke SQLite.
4. **Kebijakan Konten & Bisnis Teknotama (`MEDIUM`):**
   - Cek apakah tool baru mengkanibalisasi kata kunci `kalkulator-boq-it.html`, mencantumkan harga Rupiah/layanan Teknotama secara hardcode, atau menggunakan emoji di UI/hasil.

### Phase 2 — Keputusan Porting untuk Repo Framework (Pola C)
Jika anggota tim mengirim repo **React / Vite / TypeScript** yang **100% client-side** (tanpa SSR/Node backend):
- **Opsi 1 (Paling Ringan & Disarankan untuk tool sederhana/menengah):** Konversi logika inti & DOM binding ke **Vanilla ES6 JS** murni (`assets/js/tools/<id>.js`) agar ukuran JS hanya ~5–15 KB dan 100% selaras dengan dark mode + komponen `.tkt-*`.
- **Opsi 2 (Jika UI sangat kompleks, mis. editor diagram/canvas berat):** Build di folder lokal sementara sebagai **1 file IIFE self-contained** (`esbuild` / `vite` `lib` mode mem-bundle React ke `assets/vendor/<id>-bundle.min.js`), lalu mount pada `<div id="tkt-tool-root"></div>` di dalam `views/tools/<id>.php`. Pastikan total ukuran bundle wajar (< 300 KB ter-minify) dan **JANGAN** pernah membawa `node_modules/` atau `src/` milik repo anggota ke dalam Git.

### Phase 3 — Integrasi ke Struktur TeknoTools
1. **Cek Kesamaan & Penamaan Slug:** Pastikan `<tool-id>` dan slug `id`/`en` belum dipakai di `config/tools.php` dan sesuai kaidah *Search-Intent* (pendek, deskriptif, lowercase).
2. **Pasang 4 File Inti:**
   - `config/tools.php` (entri metadata + `workflow_next` + `related_tools` + `vendor_scripts` bila ada).
   - `config/content/<tool-id>.php` (lengkapi terjemahan natural **ID & EN**, `seo_title <= 60`, `seo_description 120–158`, `h1` polos tanpa `&amp;`, 3 langkah cara pakai, jaminan privasi teknis, 2+ studi kasus, dan 3–5 FAQ unik).
   - `views/tools/<tool-id>.php` (bersihkan `<html>`, `<head>`, `<header>`, `<footer>` bawaan repo anggota; sisakan hanya area kerja interaktif di dalam workbench).
   - `assets/js/tools/<tool-id>.js` (hubungkan ke `window.TktUI` dan `window.TktAnalytics.track('tool_calculate' | 'tool_export')`).
3. **Jika Repo Memakai Pola A (PR/Fork `Magang-Teknotama`):** Periksa `git diff main...<branch-anggota> --name-only` untuk memastikan **0 perubahan liar** di `.htaccess`, `router.php`, `includes/*`, `marketing/`, `games/`, atau file root Company Profile.

### Phase 4 — Verifikasi Penuh, Pembersihan, & Rilis
1. Hapus folder sementara `$tmpRepo` setelah selesai diekstrak (`Remove-Item -Recurse -Force $tmpRepo`).
2. Jalankan urutan build & QA wajib dari `teknotools/`:
   ```powershell
   npm run build:css
   php scripts/build-sitemap.php
   Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '\\node_modules\\' } | ForEach-Object { php -l $_.FullName; if ($LASTEXITCODE -ne 0) { exit 1 } }
   php scripts/check-php83-compat.php
   node --check assets/js/tools/<tool-id>.js
   php -d extension_dir="C:\php-8.5.5-Win32-vs17-x64\ext" -d extension=pdo_sqlite -d extension=sqlite3 -d extension=intl -d extension=gd scripts/audit-seo.php
   node tests/e2e/run_e2e.mjs
   ```
3. Tambahkan skenario uji fungsional tool baru ke `tests/e2e/run_e2e.mjs` (uji di `360x640`, `768x1024`, dan `1440x900` — pastikan 0 overflow, 0 error konsol, 0 broken asset, dan kedua bahasa `/id/` & `/en/` berfungsi).
4. Perbarui `teknotools/README.md` (tabel katalog) & `teknotools/LOGS.md`, commit + push ke `main`, lalu susun **Deployment Manifest** (hanya file baru/berubah + `app.min.css` + `sitemap.xml`; **wajib kecualikan `teknotools/data/`**).
