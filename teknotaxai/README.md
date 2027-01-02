# TeknoTax AI (`https://teknotama.com/teknotaxai/`)

Platform web asisten simulasi & perencanaan pajak legal berbasis aturan deterministik untuk pengusaha Indonesia (UMKM naik kelas hingga perusahaan menengah) milik **PT Teknotama Prakarsa Mulia**.

> **Status Pengembangan:** **Fase 1–6 Selesai (`v1.2.0` — Mode Riset & Validasi Pra-Komersial: `noindex, nofollow`, Kuota `5 Chat/Hari` + Anti-Bot, & Highlight 2 PDF Verifikasi di Web)**
> **Panduan Server, Rencana Remediasi Audit & Keamanan:** Baca **[AGENTS.md](./AGENTS.md)**, **[IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md)** *(termasuk **Bagian 5: Backlog Remediasi Audit IEEE 1028**)*, **[../AGENTS.md](../AGENTS.md)**, **[TAX_RULES_UPDATE_GUIDE.md](./TAX_RULES_UPDATE_GUIDE.md)**, dan **[LEGAL_AND_SECURITY_CHECKLIST.md](./LEGAL_AND_SECURITY_CHECKLIST.md)**.

---

## Arsitektur Inti (Lean & Production-Ready untuk cPanel PHP `8.3.37`)

1. **Deterministic Tax Engine (`includes/Engine/`):**
   Seluruh angka pajak dihitung murni di PHP 8.3 dari satu sumber konfigurasi (`config/tax_rates_id.php`) mencakup 6 modul: PPh Final UMKM 0,5% (`PP 55/2022 jo. PP 20/2026`), NPPN OP (`PER-17/PJ/2015`), PPh Badan `Pasal 17 & 31E`, PPh 21 Tahunan Direktur (`PMK 168/2023`) + Dividen `EAT` + Optimizer berbobot kebutuhan kas minimum, Komparasi Badan Usaha (`OP`/`CV`/`PT Perorangan`/`PT`), serta Ambang PKP/PPN (`PMK 164/2023`, `PMK 81/2024`, `PMK 131/2024`) & *Deductible Checker*.
2. **Keamanan, Anti-Abuse, & UU PDP (`includes/Security/`, `includes/Storage/`):**
   - `SqliteStore` di `teknotaxai/data/` (`PRAGMA journal_mode = DELETE`, `PRAGMA busy_timeout = 5000`) untuk rate limit per-IP (`120/menit` simulate, `3/menit` burst chat, `5/hari` preview AI gratis) serta plafon global ganda (`80 req/hari` pra-rilis & `500.000 token/hari`), *honeypot* anti-bot, `Turnstile` multi-turn reset, plus telemetri agregat non-PII (`0%` simpan teks chat).
   - `ClientIpResolver` memverifikasi `REMOTE_ADDR` terhadap CIDR Cloudflare statis (`config/cloudflare_ips.php`) sebelum membaca `CF-Connecting-IP`.
   - `CsrfGuard` token HMAC-SHA256 *stateless* + cek *Same-Origin* / `Sec-Fetch-Site`.
   - `PiiMasker` (*allowlist* istilah generik + konteks digit + pelindung nominal uang) & `AntiEvasionGuardrail` (*intent + action*, bebas *over-refusal*).
3. **Time-Aware Curated Legal Corpus & Grounded AI Gateway (`knowledge/`, `includes/Rag/`, `includes/Ai/`):**
   - `knowledge/regulations.json` (20 regulasi aktif + 2 regulasi dicabut berfield `superseded_by`) dan `knowledge/deductible_items.json` (18 pos biaya).
   - `LocalJsonRetriever` melakukan filter tanggal berlaku & status, pencarian token + sinonim bilingual ID/EN, dan peringatan penggantian aturan usang.
   - `FailoverLLMClient` (`v1.1.0`–`v1.1.3` *stateless ordered failover*: `Groq qwen/qwen3.8-27b` (`11s` default) -> `Gemini gemini-3.5-flash` -> `OpenRouter openrouter/free`, plus legacy Tier 0 `LLM_*` opsional, total wall-clock budget `<= 18s`, `max_llm_output_tokens = 1400`, log diagnostik non-PII per-tier, & *verifier-triggered failover*) membungkus `OpenAICompatibleClient` (hard cURL timeout, ekstraktor `<think>` + ```` ```json ```` + objek `{...}` seimbang, penanganan `content=null`, `supports_json_mode` per-provider, fallback hitung token konservatif) + `ResponseVerifier` (JSON Schema, Citation ID Whitelist, & `v1.1.2` Targeted PTKP Consistency Guard) + `TaxChatService` (injeksi kondisional `OFFICIAL_PTKP_TABLE_JSON` dari `config/tax_rates_id.php`, jujur masuk *Deterministic Reference Mode* saat API key kosong atau vendor gagal, tanpa data dummy) + `TurnstileVerifier`.

---

## Struktur Direktori (`v1.2.0` Fase 1–6)

```text
teknotaxai/
├── .env.example                       # Template environment lokal (terlacak Git; .env asli diabaikan)
├── .htaccess                          # Routing 16 URL bilingual, 3 redirect 301 EN, 403 proteksi, ea-php83
├── .gitignore                         # Mengabaikan .env, data/*.sqlite3*, config/*secrets*.php, node_modules/
├── index.php / router.php / 404.php   # Front controller bilingual & custom 404 (noindex, nofollow)
├── sitemap.xml                        # Sitemap terisolasi 16 URL kanonik aktif (termasuk /planner/) + hreflang
├── api/
│   ├── csrf.php                       # GET stateless HMAC token (Cache-Control: no-store, private + Same-Origin)
│   ├── simulate.php                   # POST deterministic tax calculation API (CSRF + SQLite 120/mnt/IP)
│   ├── regulations.php                # GET read-only legal corpus search (max-age=300 + revoked_notices)
│   ├── chat.php                       # POST grounded AI chat (clamp history 6 giliran, Turnstile, FinOps cap)
│   └── consultation.php               # POST HITL webhook opsional (503 bersih jika kosong, anti-SSRF https)
├── assets/
│   ├── css/app.min.css                # Tailwind CSS v3 pre-compiled + @media print (0% CDN)
│   └── js/{app,simulators,regulations,planner}.js # Vanilla JS root-relative /teknotaxai/... (planner.js 0% innerHTML)
├── config/
│   ├── app.php                        # Konfigurasi aplikasi, 8 pasang rute bilingual, batas kuota, HITL kosong default
│   ├── cloudflare_ips.php             # Daftar CIDR IPv4/IPv6 resmi Cloudflare statis
│   ├── secrets.example.php            # Template secret produksi
│   └── tax_rates_id.php               # Sumber tunggal tarif, PTKP, bracket, & 20 KLU PER-17/PJ/2015
├── data/
│   └── .gitkeep                       # Direktori runtime SQLite & .app_key (HTTP 403 & excluded saat deploy)
├── docs/
│   └── deploy-ftp.example.yml         # Template opsional FTPS GitHub Actions (HTTP 403 & excluded saat deploy)
├── includes/
│   ├── bootstrap.php / i18n.php       # Autoloader PSR-4, loader secrets, i18n, ttx_route_url, ttx_asset
│   ├── Ai/                            # LLMClientInterface, FailoverLLMClient, OpenAICompatibleClient, ResponseVerifier, TaxChatService
│   ├── Engine/                        # 8 kelas mesin kalkulasi pajak deterministik
│   ├── Rag/                           # LegalRetrieverInterface & LocalJsonRetriever
│   ├── Security/                      # ClientIpResolver, CsrfGuard, RateLimiter, PiiMasker, AntiEvasionGuardrail, TurnstileVerifier
│   ├── Seo/MetaBuilder.php            # Canonical, hreflang id/en/x-default, JSON-LD
│   └── Storage/                       # SqliteStore (DELETE journal mode + busy_timeout=5000)
├── knowledge/                         # regulations.json, deductible_items.json, supabase_schema.sql
├── lang/{id,en}.php                   # Kamus dwibahasa ID & EN (mempertahankan istilah hukum positif RI)
├── views/                             # layout.php, landing, planner (3-panel), regulasi, privacy, 3 simulators
├── src/css/input.css                  # Sumber Tailwind + @media print (excluded saat deploy)
├── scripts/                           # check-php83-compat, validate-knowledge, audit-seo, dev-router (excluded)
└── tests/                             # run_tests.php, verify_http.php, & fixtures/tax_test_vectors.json (excluded)
```

---

## Perintah Build & Verifikasi CLI Lokal

Jalankan dari direktori `teknotaxai/`:

```powershell
# 0. Compile Tailwind CSS pre-minified (hanya assets/css/app.min.css yang diunggah ke produksi)
npm run build:css

# 1. Cek sintaks seluruh file PHP
Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '\\node_modules\\' } | ForEach-Object { php -l $_.FullName; if ($LASTEXITCODE -ne 0) { exit 1 } }

# 2. Cek kompatibilitas ketat PHP 8.3.37 (bebas fitur PHP 8.4/8.5)
php scripts/check-php83-compat.php

# 3. Validasi skema & referensi korpus hukum JSON
php scripts/validate-knowledge.php

# 4. Cek sintaks seluruh JS klien
Get-ChildItem assets/js/*.js | ForEach-Object { node --check $_.FullName; if ($LASTEXITCODE -ne 0) { exit 1 } }

# 5. Audit SEO bilingual otomatis (16 halaman aktif + sitemap.xml + canonical + hreflang + JSON-LD)
php -d extension=pdo_sqlite -d extension=sqlite3 scripts/audit-seo.php

# 6. Jalankan seluruh unit test deterministik, PTKP K/I/*, anti-drift, & AI mock/fallback
php -d extension=pdo_sqlite -d extension=sqlite3 tests/run_tests.php

# 7. Jalankan dev server lokal & suite verifikasi HTTP live (dari root repository)
php -d extension=pdo_sqlite -d extension=sqlite3 -S 127.0.0.1:8088 teknotaxai/scripts/dev-router.php
php teknotaxai/tests/verify_http.php
```

> **Catatan Deployment:** Seluruh file `*.md`, `.env*`, folder `data/`, `docs/`, `tests/`, `scripts/`, `src/`, `node_modules/`, `package*.json`, `tailwind.config.cjs`, dan `config/*secrets*.php` wajib masuk daftar pengecualian (`[EXCLUDED_FILES]`) pada Deployment Manifest ke Ops Agent.

---

## Panduan Aktivasi Produksi (`config/secrets.php`)

Secara default, produksi berjalan aman pada **Mode Referensi Deterministik** tanpa kunci rahasia apa pun. Untuk mengaktifkan **AI Chat LLM (Zero Data Retention)**, **Cloudflare Turnstile & Proxy**, atau **Kanal Konsultan Pajak (HITL)** di server live:

1. Di cPanel File Manager / Ops Agent, salin `/public_html/teknotaxai/config/secrets.example.php` menjadi **`/public_html/teknotaxai/config/secrets.php`** (izin file `0640`/`0600`, **JANGAN pernah commit ke Git**).
2. Isi variabel sesuai kebutuhan produksi:
   - **LLM Failover 3-Provider (`ADR-006`, *disarankan memakai kunci yang sudah dirotasi*):**
     - `GROQ_API_KEY` (default model `qwen/qwen3.8-27b`, `GROQ_JSON_MODE => 'true'`),
     - `GEMINI_API_KEY` (default model `gemini-3.5-flash` via endpoint OpenAI-compatible AI Studio, `GEMINI_JSON_MODE => 'true'`),
     - `OPENROUTER_API_KEY` (default model `openrouter/free`, `OPENROUTER_JSON_MODE => 'false'`, sertakan batas limit `$0.000` di dashboard vendor),
     - `LLM_TOTAL_BUDGET_SECONDS => '18'` (batas aman kumulatif LSAPI `< 20s`).
     - *(Kompatibel mundur `v1.0.0`: apabila `LLM_BASE_URL`, `LLM_API_KEY`, dan `LLM_MODEL` diisi, dieksekusi terlebih dahulu sebagai Tier 0 `custom`).*
     - **Catatan ZDR (UU PDP):** Meski `PiiMasker` menyensor PII sebelum keluar ke API dan server menyimpan `0%` teks chat, akun *free-tier* publik eksternal dapat memproses prompt sesuai kebijakan penyedia; paket API berbayar **Zero Data Retention (ZDR)** disarankan untuk skala komersial penuh.
   - **Cloudflare Proxy & Turnstile:** setel `TRUST_CLOUDFLARE_PROXY => 'true'` bila domain diproksikan Cloudflare (IP terverifikasi statis lewat `config/cloudflare_ips.php`), lalu isi `TURNSTILE_SITE_KEY` & `TURNSTILE_SECRET_KEY`.
   - **Kanal HITL Konsultan Pajak (BKP):** isi `CONSULTANT_WHATSAPP` (format `628...`), `CONSULTANT_EMAIL`, dan/atau `HITL_WEBHOOK_URL` (`https://` publik saja; dilindungi anti-SSRF).
3. **Verifikasi Pasca-Aktivasi:** buka `https://teknotama.com/teknotaxai/planner/`, pastikan badge berubah ke `AI Bersitasi Aktif`, centang persetujuan UU PDP, kirim uji pesan berisi NPWP contoh untuk memastikan sensor `[NPWP_REDACTED]` + jawaban ber-JSON lolos `ResponseVerifier`, dan pastikan `/teknotaxai/config/secrets.php` mengembalikan **HTTP `403`**.
