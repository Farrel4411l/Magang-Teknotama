# Checklist Legal, Privasi UU PDP, & Keamanan (`LEGAL_AND_SECURITY_CHECKLIST.md`)

Daftar audit wajib sebelum rilis publik penuh **TeknoTaxAI (`https://teknotama.com/teknotaxai/`)** bersama manajemen **PT Teknotama Prakarsa Mulia** dan praktisi/konsultan pajak mitra.

---

## 1. Item Audit Hukum & Praktisi Pajak (BKP)

- [ ] **Verifikasi Regulasi `[NEEDS_TAX_EXPERT_VERIFICATION]`:**
  - Periksa pembaruan PMK turunan/petunjuk pelaksanaan terbaru untuk **PP Nomor 20 Tahun 2026** (berlaku 22 April 2026) terutama terkait tata cara pelaporan kriteria agregasi omzet pasangan/PT Perorangan (`Pasal 58`) dan administrasi peralihan (`Pasal II`).
- [ ] **Audit Angka Konfigurasi (`config/tax_rates_id.php`):**
  - Konfirmasi ulang seluruh besaran PTKP (`PMK 101/2016`), fasilitas Pasal 31E, 20 tarif KLU `Lampiran I PER-17/PJ/2015`, PPN `PMK 131/2024`, serta PKP `PMK 164/2023 jo. PMK 81/2024`.
- [ ] **Peninjauan Redaksi Disclaimer & Ketentuan Penggunaan:**
  - Pastikan wording disclaimer di footer (`views/layout.php`), halaman `/privacy-disclaimer/`, dan Panel 3 `/planner/` disetujui tim legal perusahaan (*simulasi edukatif, bukan opini hukum/nasihat mengikat Konsultan Pajak BKP*).
- [ ] **Pengaktifan Kanal HITL Konsultan Pajak Mitra (`config/secrets.php`):**
  - Isi `CONSULTANT_WHATSAPP`, `CONSULTANT_EMAIL`, dan/atau `HITL_WEBHOOK_URL` resmi setelah kerja sama mitra BKP ditetapkan (biarkan kosong bila belum siap — 0% nomor dummy).

---

## 2. Item Audit Privasi (UU PDP No. 27/2022) & AI FinOps

- [ ] **Nol Penyimpanan Data Keuangan & Chat Mentah:**
  - Verifikasi `teknotaxai/data/teknotaxai.sqlite3` hanya berisi tabel `rate_limits` (hash HMAC IP), `daily_ai_usage`, dan `telemetry_daily` (agregat).
- [ ] **Rotasi Kunci, Batas Biaya Vendor, & Tier Zero Data Retention (ZDR):**
  - Rotasi seluruh kunci API yang pernah dibagikan selama fase pengembangan/perencanaan sebelum menulis `GROQ_API_KEY`, `GEMINI_API_KEY`, `OPENROUTER_API_KEY` (atau legacy `LLM_API_KEY`) ke `/public_html/teknotaxai/config/secrets.php`.
  - Pertahankan batas belanja vendor di konsol (mis. limit OpenRouter `$0.000` untuk `openrouter/free`, kuota ketat di Groq & AI Studio).
  - Meskipun `PiiMasker` menyensor NPWP/NIK/rekening/telepon/email/nama entitas sebelum panggilan API dan server menyimpan `0%` teks chat, akun *free-tier* penyedia eksternal dapat mencatat/memproses prompt sesuai ketentuan masing-masing penyedia — rencanakan peningkatan ke paket berbayar *Zero Data Retention* (ZDR) saat komersialisasi penuh.
- [ ] **PII Masking & Anti-Evasion:**
  - Pastikan uji otomatis `PiiMasker` (NPWP, NIK, rekening, email, telepon, nama entitas spesifik; dengan *allowlist* `PT Perorangan`/`PT PMA` dan pelindung angka Rupiah) serta `AntiEvasionGuardrail` tetap lulus 100%.
- [ ] **Plafon Anggaran Harian & Rate Limit (`config/app.php`):**
  - Konfirmasi ambang default (`15/jam`, `40/hari` per IP, kill-switch global `200 req/hari` & `500.000 token/hari`) dengan manajemen sebelum mengaktifkan API berbayar.

---

## 3. Item Audit Infrastruktur & Keamanan cPanel (`ea-php83`)

- [ ] **Konfigurasi Rahasia Produksi Terisolasi (`/public_html/teknotaxai/config/secrets.php`):**
  - Dibuat langsung di server dari `config/secrets.example.php` (JANGAN masuk Git/manifest).
- [ ] **Proxy Cloudflare & Turnstile (Jika Domain di Balik Cloudflare):**
  - Setel `'TRUST_CLOUDFLARE_PROXY' => 'true'` di `config/secrets.php` agar `ClientIpResolver` membaca `CF-Connecting-IP` hanya ketika `REMOTE_ADDR` terbukti berasal dari CIDR Cloudflare (`config/cloudflare_ips.php`).
  - Isi `TURNSTILE_SITE_KEY` & `TURNSTILE_SECRET_KEY` di `config/secrets.php` bila proteksi bot Turnstile diaktifkan.
- [ ] **Proteksi HTTP `403` & SEO Publik:**
  - Uji live di `teknotama.com` setelah deploy:
    - HTTP `403` pada `/teknotaxai/config/`, `/teknotaxai/data/`, `/teknotaxai/docs/`, `/teknotaxai/includes/`, `/teknotaxai/knowledge/`, `/teknotaxai/router.php`, `/teknotaxai/.env*`, `/teknotaxai/README.md`.
    - HTTP `200` pada seluruh 16 rute ID/EN (baik dari browser langsung maupun dengan `Sec-Fetch-Site: cross-site`).
    - Container `GTM-K8MSKHH7` aktif tanpa console error dan `sitemap.xml` terdaftar terpisah hanya atas izin manajemen.
