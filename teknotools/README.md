# TeknoTools (`https://teknotama.com/teknotools/`)

Pusat utilitas web gratis, cepat, dan ramah privasi (*Lokal Browser & Live API Transparan*) milik **PT Teknotama Prakarsa Mulia**.

> **Dokumentasi Lengkap & SOP:**
> - **[TOOL_BUILDER_GUIDE.md](./TOOL_BUILDER_GUIDE.md)** — **Tool Builder Manifest** wajib untuk anggota tim & AI Agent pembuat tool baru (kontrak registry, i18n, CSS/JS, `GTM-K8MSKHH7`, SEO, & format handoff).
> - **[GITHUB_INTAKE_SOP.md](./GITHUB_INTAKE_SOP.md)** — **SOP Pengecekan & Porting Link GitHub** dari kontributor (pola repositori, *safety audit* via `scripts/intake-audit.php`, konversi ke PHP `8.3.37`/Static Export, & QA gate).
> - **[IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md)** — Blueprint arsitektur bilingual, skema *Tool Registry*, *Architecture Decision Records* (`ADR-01` s.d. `ADR-06`), keamanan micro-API PHP 8.3, dan ruang lingkup Sprint.
> - **[LOGS.md](./LOGS.md)** — Log kronologis pengembangan `v1.0.0`, hasil QA terukur, & *lessons learned*.
> - **[AGENTS.md](./AGENTS.md)** — Profil server cPanel/LiteSpeed aktual (`ea-php83`), limitasi keras, & SOP Deployment Manifest.
> - **[../AGENTS.md](../AGENTS.md)** — Aturan lintas-zona `teknotama.com` & daftar file live yang dilarang ditimpa.

---

## Katalog Tool Aktif (`v1.3.0`)

| # | Tool | URL Indonesia (`/id/`) | URL Inggris (`/en/`) | Mode Eksekusi |
| :-: | :--- | :--- | :--- | :--- |
| 1 | **Image Compressor & Converter** | `/teknotools/id/kompres-gambar/` | `/teknotools/en/compress-image/` | 100% Client-Side (Canvas API) |
| 2 | **PDF Merge & Split** | `/teknotools/id/gabung-pisah-pdf/` | `/teknotools/en/merge-split-pdf/` | 100% Client-Side (`pdf-lib.min.js`) |
| 3 | **QR Code & WhatsApp Link** | `/teknotools/id/buat-qr-code-whatsapp/` | `/teknotools/en/whatsapp-qr-code-generator/` | 100% Client-Side (`qrcode.min.js`) |
| 4 | **JSON Formatter & Validator** | `/teknotools/id/json-formatter/` | `/teknotools/en/json-formatter/` | 100% Client-Side (Vanilla JS) |
| 5 | **Password & Hash Generator** | `/teknotools/id/generator-password/` | `/teknotools/en/password-generator/` | 100% Client-Side (`Web Crypto` + MD5) |
| 6 | **DNS & SSL Checker** | `/teknotools/id/cek-dns-ssl/` | `/teknotools/en/dns-ssl-checker/` | Hybrid Micro-API PHP 8.3 (Anti-SSRF) |
| 7 | **Simple Invoice Generator** | `/teknotools/id/buat-invoice-online/` | `/teknotools/en/invoice-generator/` | 100% Client-Side (`jspdf.umd.min.js`) |
| 8 | **AI PR & KOL Strategist** | `/teknotools/id/strategi-pr-kol-ai/` | `/teknotools/en/ai-pr-kol-strategist/` | Hybrid Micro-API PHP 8.3 → Cloud Run AI |
| 9 | **Simulasi Antrean Transaksi FIFO** | `/teknotools/id/simulasi-antrean-transaksi/` | `/teknotools/en/transaction-queue-simulator/` | Hybrid Micro-API PHP 8.3 (`flock` JSON) |
| 10 | **Antrean Booking Meja Co-Working** | `/teknotools/id/antrean-booking-meja-coworking/` | `/teknotools/en/coworking-desk-booking-queue/` | Hybrid Micro-API PHP 8.3 (`flock` 10 meja) |
| 11 | **Antrean Pendaftaran Kelompok (Maks. 3)** | `/teknotools/id/antrean-tiket-kelompok/` | `/teknotools/en/group-ticket-queue/` | Hybrid Micro-API PHP 8.3 (`flock` kuota 3/tx) |

**Fitur Pendukung Tanpa Login:**
- Pencarian Cepat Global (`Ctrl+K`) & filter kategori instan
- **Pin / Favorit** & **Terakhir Dipakai** berbasis `localStorage`
- **Workflow Chaining** kontekstual di bawah hasil setiap tool
- **Papan Request & Voting Tool** (`/id/request-tool/` ↔ `/en/request-tool/`) berbasis SQLite3 + HMAC Token
- **4 Halaman Trust AdSense-Ready Bilingual:** `tentang`/`about`, `kebijakan-privasi`/`privacy-policy`, `syarat-ketentuan`/`terms`, `kontak`/`contact`
- Komponen `AdSlot` terpusat (`ADS_ENABLED = false` di `config/site.php`)

---

## Perintah Pengembangan & QA Lokal

```powershell
# 1. Kompilasi Tailwind CSS ter-minify (hanya aset hasil build yang diupload)
npm run build:css

# 2. Regenerasi sitemap.xml bilingual (44 URL + xhtml:link hreflang)
php scripts/build-sitemap.php

# 3. Verifikasi sintaks PHP & kompatibilitas ketat PHP 8.3 (ea-php83)
php scripts/check-php83-compat.php

# 4. Audit SEO otomatis (title, description, H1, canonical, hreflang, JSON-LD, sitemap)
php scripts/audit-seo.php

# 5. Unit test keamanan SQLite3, anti-SSRF, rate limit, & Request Board
php tests/unit/test_backend.php

# 6. Automated Chrome Headless E2E & lintas viewport (360x640, 768x1024, 1440x900)
node tests/e2e/run_e2e.mjs

# 7. Audit kompatibilitas & keamanan repo GitHub eksternal dari kontributor
php scripts/intake-audit.php <path-to-cloned-repo>
```

---

## Aturan Deployment ke Production (`/public_html/teknotools/`)
- **Hanya upload file produksi** sesuai **Deployment Manifest** (kecualikan `*.md`, `data/`, `src/`, `scripts/`, `tests/`, `node_modules/`, `package*.json`, `tailwind.config.js`, `.gitignore`).
- **DILARANG menimpa** folder `/public_html/teknotools/data/` (`teknotools.sqlite3`, `.app_key`, `.htaccess`) setelah rilis awal agar database Request & Voting pengguna tidak terhapus.
- **Jangan pernah** membuat `ads.txt` di dalam `/teknotools/` atau menimpa `/public_html/ads.txt` root (`117 B`).
