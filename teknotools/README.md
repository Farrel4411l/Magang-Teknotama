# TeknoTools (`https://teknotama.com/teknotools/`)

Pusat utilitas web gratis, cepat, dan ramah privasi (*Lokal Browser & Live API Transparan*) milik **PT Teknotama Prakarsa Mulia**.

> **Dokumentasi Lengkap & SOP:**
> - **[AI_SHIELD_PLAN.md](./AI_SHIELD_PLAN.md)** — **Blueprint Arsitektur Tool #13: TeknoShield (Pelindung Karya Seni & Foto Pribadi dari AI)** — spesifikasi teknis **Tier 1** (*Invisible Frequency Watermark `2D-DCT QIM + ECC`*, metadata biner *`Do-Not-Train`*, Sertifikat Hash `SHA-256/dHash`, & Pameran Puzzle Anti-Scraper `/p/<slug>/`) + **Tier 2** (*Client-Side WebGPU / ONNX Neural Adversarial Cloak* + `ADR-08` kompatibilitas AdSense/GA4) + evaluasi unit economics & ROI **Tier 3** (*Cloud Run NVIDIA L4 GPU*).
> - **[MONETIZATION_PLAN.md](./MONETIZATION_PLAN.md)** — **Rencana Implementasi & Riset Monetisasi Hybrid v2.0** (audit GA4 terpisah, strategi AdSense non-intrusif, *Unified Auth & Quota Gate*, perbandingan mendalam 6 Payment Gateway Indonesia, skema MySQL ledger, & roadmap Fase A–C).
> - **[TOOL_BUILDER_GUIDE.md](./TOOL_BUILDER_GUIDE.md)** — **Tool Builder Manifest** wajib untuk anggota tim & AI Agent pembuat tool baru (kontrak registry, i18n, CSS/JS, `GTM-K8MSKHH7`, SEO, & format handoff).
> - **[GITHUB_INTAKE_SOP.md](./GITHUB_INTAKE_SOP.md)** — **SOP Pengecekan & Porting Link GitHub** dari kontributor (pola repositori, *safety audit* via `scripts/intake-audit.php`, konversi ke PHP `8.3.37`/Static Export, & QA gate).
> - **[IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md)** — Blueprint arsitektur bilingual, skema *Tool Registry*, *Architecture Decision Records* (`ADR-01` s.d. `ADR-06`), keamanan micro-API PHP 8.3, ruang lingkup Sprint, serta **Bagian 11: Backlog Remediasi Audit IEEE 1028 (`MAJ-05`, `MAJ-08`, `MAJ-09`, `MIN-08`, `MIN-09`)**.
> - **[LOGS.md](./LOGS.md)** — Log kronologis pengembangan `v1.0.0`, hasil QA terukur, & *lessons learned*.
> - **[AGENTS.md](./AGENTS.md)** — Profil server cPanel/LiteSpeed aktual (`ea-php83`), limitasi keras, & SOP Deployment Manifest.
> - **[../AGENTS.md](../AGENTS.md)** — Aturan lintas-zona `teknotama.com` & daftar file live yang dilarang ditimpa.

---

## Katalog Tool Aktif (`v1.16.0`)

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
| 9 | **Splitify — Bill Splitter** | `/teknotools/id/kalkulator-split-bill/` | `/teknotools/en/split-bill-calculator/` | 100% Client-Side (`localStorage`) |
| 10 | **ListWeDo — Bucket List & Life Quest RPG** | `/teknotools/id/listwedo-bucket-list/` | `/teknotools/en/listwedo-bucket-list/` | 100% Client-Side (`localStorage`) |
| 11 | **KasirKu POS — Multi-Branch Web POS** | `/teknotools/id/aplikasi-kasir-pos/` | `/teknotools/en/pos-cashier-app/` | Aplikasi Web Server (`/teknotools/kasirku/`, PHP 8.3 + SQLite3) |
| 12 | **Undangan Pernikahan Digital & Kamera Tamu** | `/teknotools/id/undangan-pernikahan-digital/` | `/teknotools/en/digital-wedding-invitation/` | Aplikasi Web Server (`/teknotools/u/<slug>/`, `noindex`, 0 iklan, PHP 8.3 + SQLite3 + GD WebP) |
| 13 | **TeknoShield — Pelindung Karya & Foto dari AI** | `/teknotools/id/pelindung-karya-foto-ai/` | `/teknotools/en/ai-art-photo-protector/` | 100% Client-Side (`WebGPU/ONNX` + `2D-DCT QIM` + `XMP Do-Not-Train`) + Sertifikat Hash & Pameran Puzzle `/teknotools/p/<slug>/` |

**Fitur Pendukung Tanpa Login:**
- Pencarian Cepat Global (`Ctrl+K`) & filter kategori instan
- **Pin / Favorit** & **Terakhir Dipakai** berbasis `localStorage`
- **Workflow Chaining** kontekstual di bawah hasil setiap tool
- **Papan Request & Voting Tool** (`/id/request-tool/` ↔ `/en/request-tool/`) berbasis SQLite3 + HMAC Token
- **Halaman Harga Hybrid** (`/id/harga/` ↔ `/en/pricing/`), **Akun & Dompet Kredit AI** (`/id/masuk/`, `/id/daftar/`, `/id/akun/` ↔ EN; Email+Password BCRYPT + siap Google Sign-In 1-Klik PKCE), & **Quota Gate Tool #8** (*2x tamu gratis → +3 kredit sambutan*)
- **4 Halaman Trust AdSense-Ready Bilingual:** `tentang`/`about`, `kebijakan-privasi`/`privacy-policy`, `syarat-ketentuan`/`terms`, `kontak`/`contact`
- **GA4 Terpisah (`G-BLDXETL0LY`)** berdampingan dengan `GTM-K8MSKHH7` + **Smart `AdSlot`** (`ADS_ENABLED = true`, `ca-pub-3146007647541379`, bypass otomatis untuk halaman auth/pricing/POS/404 & member Pro, nol kotak kosong saat `TKT_AD_SLOTS` kosong)

---

## Perintah Pengembangan & QA Lokal

```powershell
# 1. Kompilasi Tailwind CSS ter-minify (hanya aset hasil build yang diupload)
npm run build:css

# 2. Regenerasi sitemap.xml bilingual (50 URL + xhtml:link hreflang)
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
