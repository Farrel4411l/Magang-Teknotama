# LOGS.md — Log Pengembangan, Verifikasi Hukum, & QA (`teknotaxai/`)

## 2026-12-13 — Phase 0: Perencanaan Blueprint & Audit Forensik Regulasi Primer
- **Status:** Blueprint Final terkunci sebelum penulisan kode.
- **Verifikasi Sumber Primer JDIH BPK (`peraturan.bpk.go.id`) & DJP:**
  1. **PP Nomor 20 Tahun 2026** (`/Details/349415/pp-no-20-tahun-2026`, LN 2026 No. 43, TLN 7173, PDF salinan resmi 23 halaman termasuk Penjelasan): ditetapkan, diundangkan, dan berlaku mulai **`22 April 2026`**. Memverifikasi verbatim `Pasal 20A` (suap/gratifikasi non-deductible), perubahan `Pasal 56(1)&(4)` (termasuk kreator konten/influencer), `Pasal 57(1)&(2)` (subjek OP, PT Perorangan, Koperasi 4 th; larangan PT Perorangan jasa keahlian `57(2)b`; agregasi omzet pasangan & PT Perorangan `57(2)e`), `Pasal 58`, penghapusan `Pasal 59`, serta Ketentuan Peralihan `Pasal II` (termasuk huruf `e` untuk CV/Firma/PT lama).
  2. **PMK Nomor 164 Tahun 2023** (`/Details/286921/pmk-no-164-tahun-2023`): terverifikasi berstatus **`BERLAKU`** (tidak dicabut oleh `PMK Nomor 81 Tahun 2024`), sehingga batas pelaporan pengukuhan PKP paling lambat **akhir tahun buku** (`Pasal 17 PMK 164/2023`) tetap menjadi aturan aktif berdampingan dengan `PMK 81/2024 Pasal 60`.
  3. **UU Nomor 6 Tahun 2023** (`/Details/246523/uu-no-6-tahun-2023`) & **UU Nomor 7 Tahun 2021** (`/Details/185162/uu-no-7-tahun-2021`): memastikan kronologi perubahan `Pasal 4(3)f` UU PPh tentang pengecualian pajak dividen reinvestasi berawal dari klaster Cipta Kerja (`UU 11/2020` -> `PMK 18/PMK.03/2021` -> `UU 7/2021` -> `UU 6/2023`).
  4. **PP Nomor 7 Tahun 2021** (`/Details/161837/pp-no-7-tahun-2021`) & **PP Nomor 8 Tahun 2021** (`/Details/161838/pp-no-8-tahun-2021`): batas atas omzet Usaha Kecil `Rp15 Miliar/tahun` untuk kelayakan `Perseroan Perorangan`.
  5. **PMK Nomor 131 Tahun 2024** (`/Details/311485/pmk-no-131-tahun-2024`): berlaku `01 Januari 2025`, tarif PPN `12%` dengan DPP Nilai Lain `11/12` (efektif `11%`) non-barang mewah.
  6. **Lampiran I PER-17/PJ/2015** (sumber naskah tabel `tipspajak.com/lampiran-i-per-17-pj-2015-daftar-persentase-norma-penghitungan-penghasilan-neto/` & verifikasi lintas rujukan `pajak.go.id`/`gadjian.com`/`uad.ac.id`): ekstraksi persentase NPPN untuk 20 KLU populer across 3 zona wilayah (*10 Ibu Kota Provinsi*, *Ibu Kota Provinsi Lainnya*, *Daerah Lainnya*).
  7. **Cloudflare Official IP Ranges:** Pengambilan statis daftar CIDR IPv4 (15 blok) dan IPv6 (7 blok) dari `https://www.cloudflare.com/ips-v4` & `https://www.cloudflare.com/ips-v6` untuk disimpan lokal di `config/cloudflare_ips.php`.

---

## 2026-12-13 — Phase 1: Core Engine, Guardrails, SQLite RateLimiter, Corpus & CLI Verification
- **Status:** **SELESAI (Lulus 100% — menunggu audit pengguna sebelum Fase 2).**
- **File Dibuat/Diperbarui:**
  - Dokumentasi: `IMPLEMENTATION_PLAN.md`, `LOGS.md`, `README.md`
  - Konfigurasi & Template: `.env.example`, `config/app.php`, `config/cloudflare_ips.php`, `config/secrets.example.php`, `config/tax_rates_id.php`
  - Storage & Security: `data/.gitkeep`, `includes/bootstrap.php`, `includes/Storage/SqliteStore.php`, `includes/Security/{ClientIpResolver,CsrfGuard,RateLimiter,PiiMasker,AntiEvasionGuardrail}.php`
  - Mesin Pajak Deterministik (6 Modul): `includes/Engine/{TaxMath,CorporateTaxCalculator,NppnCalculator,UmkmVsGeneralCalculator,DirectorCompensationCalculator,EntityComparisonCalculator,DeductibleChecker,TaxCalculationEngine}.php`
  - Korpus & RAG Lokal: `knowledge/{regulations.json,deductible_items.json,supabase_schema.sql}`, `includes/Rag/{LegalRetrieverInterface,LocalJsonRetriever}.php`
  - Skrip & Test Suite: `scripts/{check-php83-compat,validate-knowledge}.php`, `tests/{run_tests.php,fixtures/tax_test_vectors.json}`
- **Hasil Quality Gate CLI (Windows PHP `8.5.5` dengan target `ea-php83`):**
  1. `php -l` pada seluruh **24 file `.php`**: `No syntax errors detected` (0 error).
  2. `php scripts/check-php83-compat.php`: `Checked 23 PHP files` -> `[PASS] Zero PHP 8.4/8.5 incompatibilities detected.`
  3. `php scripts/validate-knowledge.php`: `[PASS] Validated 20 active regulations, 2 revoked notices, and 18 deductible items with zero broken links.`
  4. `php -d extension=pdo_sqlite -d extension=sqlite3 tests/run_tests.php`: **`335 passed, 0 failed` (100% PASS)** — mencakup seluruh vektor PP 20/2026, 20 KLU PER-17/PJ/2015 across 3 zona wilayah, Ps. 31E & SE-02/PJ/2015, PPh 21 Direktur & Dividen EAT + Constrained Optimizer, PT Perorangan > Rp15M, PKP/PPN PMK 164/2023 & PMK 131/2024, `PiiMasker`, `AntiEvasionGuardrail`, `ClientIpResolver` (Cloudflare CIDR IPv4/IPv6 + tolak spoofing), `CsrfGuard`, `SqliteStore` (`journal_mode = DELETE`), `RateLimiter` (IP + Global Kill-Switch 200 req & 500k token/hari), serta `LocalJsonRetriever`.
  5. Pemeriksaan isolasi: seluruh perubahan hanya di dalam `teknotaxai/`; `teknotaxai/data/` tetap bersih (hanya `.gitkeep`).

---

## 2026-12-13 — Phase 2: Bilingual Routing, Micro-APIs, Fintech UI & Responsive/SEO QA
- **Status:** **SELESAI (Lulus 100% — berhenti untuk audit pengguna sebelum Fase 3 `/planner` 3-panel & AI chat).**
- **Perapihan Audit Fase 1:**
  - Menambahkan `!.env.example` di `teknotaxai/.gitignore` agar template `.env.example` terlacak Git sementara `.env` tetap diabaikan (karena `includes/bootstrap.php` mendukung `.env` lokal selain `config/secrets.php`).
- **File Dibuat/Diperbarui pada Fase 2:**
  - Routing, Proteksi & SEO: `.htaccess` (blokir HTTP 403 `config|data|includes|knowledge|secrets|views|src|scripts|tests|node_modules`, `router.php`, file sensitif; 301 canonical `index.php`/`/id/...`, 3 alias slug EN `/en/regulasi`, `/en/simulators/umkm-vs-umum`, `/en/simulators/badan-usaha`, & normalisasi trailing slash; `Permissions-Policy` tanpa `script-src` statis demi `GTM-K8MSKHH7`; `ea-php83`), `router.php`, `index.php`, `404.php`, `sitemap.xml` (14 URL kanonik aktif berpasangan `hreflang`), `includes/i18n.php`, `includes/Seo/MetaBuilder.php`, `lang/{id,en}.php`.
  - Micro-APIs (`X-Robots-Tag: noindex, nofollow`, blokir `Sec-Fetch-Site: cross-site` khusus `/api/*`): `api/csrf.php` (`Cache-Control: no-store, private`), `api/simulate.php` (payload <= 16 KB, HMAC CSRF, SQLite `RateLimiter` 120/mnt/IP, auto-surfaced regulations, telemetri 0% PII), `api/regulations.php` (`GET`, `Cache-Control: public, max-age=300`, deteksi `revoked_notices`).
  - Design System & Views: `package.json`, `tailwind.config.cjs`, `src/css/input.css` (termasuk `@media print` & `break-inside: avoid`), `assets/css/app.min.css` (pre-compiled Tailwind v3.4.17, 0% CDN), `views/layout.php`, `views/landing.php`, `views/planner_preview.php` (`noindex, follow` hingga Fase 3), `views/regulasi.php`, `views/privacy-disclaimer.php`, `views/partials/print_header.php`, `views/simulators/{index,umkm-vs-umum,badan-usaha,deductible-checker}.php`.
  - Vanilla JS (root-relative `/teknotaxai/...`): `assets/js/{app,simulators,regulations}.js` (`AbortController`, debounce 300ms, `requestSeq` guard, auto-refresh CSRF 1x, Print PDF & Copy Summary non-PII).
  - Skrip QA Lokal: `scripts/dev-router.php` (mirror `.htaccess`), `scripts/audit-seo.php`.
- **Hasil Quality Gate Fase 2:**
  1. `php -l` seluruh **46 file `.php`**: `0` error.
  2. `php scripts/check-php83-compat.php`: `45 PHP files` -> `[PASS] Zero PHP 8.4/8.5 incompatibilities detected.`
  3. `node --check` pada `assets/js/{app,regulations,simulators}.js`: `100% OK`.
  4. `php -d extension=pdo_sqlite -d extension=sqlite3 tests/run_tests.php`: **`335 passed, 0 failed`**.
  5. `php scripts/validate-knowledge.php`: `[PASS]` (20 aktif, 2 dicabut, 18 deductible).
  6. `php -d extension=pdo_sqlite -d extension=sqlite3 scripts/audit-seo.php`: **`16/16` halaman bilingual PASS** (`<title> <= 60`, `<meta description> <= 160`, single `<h1>`, self-referencing canonical, `hreflang` `id`/`en`/`x-default`, JSON-LD valid, aset root-relative `/teknotaxai/...`, `GTM-K8MSKHH7`, paritas `sitemap.xml`).
  7. Live HTTP & Security Header QA (`127.0.0.1:8088`): **`48/48` PASS** (HTML publik menerima `Sec-Fetch-Site: cross-site` 200 OK; `/api/*` memblokir `cross-site` 403; `api/csrf.php` mengirim `Cache-Control: no-store, private`; 3 redirect 301 EN + trailing slash; 403 seluruh direktori internal; 404 bilingual + `noindex`).
  8. Browser Responsive & Interactive QA (`360x640`, `768x1024`, `1440x900`): **6/6 grup PASS**, `0` console error, `0` horizontal overflow, `0` failed local requests, `GTM-K8MSKHH7` memuat HTTP 200, paritas 1:1 desktop dropdown & `#mobile-menu`, catatan KLU `PER-17/PJ/2015` tampil, optimizer `Rp 310.000.000` & override CV `Non-Deductible` serta banner `PP 23/2018` dicabut terverifikasi langsung.

---

## 2026-12-13 — Phase 3: PTKP K/I Fix, 3-Panel `/planner`, Grounded AI Gateway, Handover Docs & Deployment Manifest
- **Status:** **SELESAI (`v1.0.0` siap audit final sebelum diserahkan ke Ops Agent).**
- **Perbaikan Kritis Pra-Fase 3 (Audit Fase 1–2):**
  1. Memperbaiki nilai PTKP `K/I/0..K/I/3` di `config/tax_rates_id.php` agar menyertakan unsur kawin `+Rp4,5 juta` (`PMK 101/PMK.010/2016`: `Rp112.500.000`, `Rp117.000.000`, `Rp121.500.000`, `Rp126.000.000`).
  2. Mengembalikan ekspektasi fixture `director_extract_wife_combined_ki1` di `tests/fixtures/tax_test_vectors.json` ke **`Rp5.550.000`** (`PhKP Rp77 juta`) dan menambahkan assert `K/I/0..K/I/3` + `TK/0` guard di `tests/run_tests.php`.
  3. Memperbaiki tampilan `PTKP (code)` di `assets/js/simulators.js` (`gen.ptkp.code`), menyetel checkbox `wife_business_combined` menjadi **`checked = false` & `disabled = true`** saat `TK/*` dipilih, menyinkronkan kunci kategori `views/regulasi.php` 1:1 dengan `knowledge/regulations.json`, dan menambahkan uji anti-drift otomatis di `tests/run_tests.php`.
- **File Baru & Diperbarui pada Fase 3:**
  - AI Gateway, Verifier & Turnstile: `includes/Ai/{LLMClientInterface,OpenAICompatibleClient,ResponseVerifier,TaxChatService}.php`, `includes/Security/TurnstileVerifier.php` (hard cURL timeout `5s`/`20s`, strip ```` ```json ````, fallback token konservatif `ceil((prompt+reply)/3)`, JSON Schema + Citation ID Whitelist, PII Masking & Anti-Evasion).
  - Endpoints: `api/chat.php` (clamp `history[]` maks 6 giliran, `consent_accepted`, Turnstile opsional, FinOps 200 req & 500k token/hari), `api/consultation.php` (`503 webhook_not_configured` bila kosong; anti-SSRF `https://` publik + cURL `5s`/`10s` bila diisi).
  - Workspace 3-Panel & Promosi SEO: `views/planner.php`, `assets/js/planner.js` (`0` `.innerHTML` — murni `createElement` + `.textContent`, Two-Mode HITL modal tanpa dummy), menghapus `views/planner_preview.php`, memperbarui `router.php`, `views/layout.php`, `views/landing.php`, `lang/{id,en}.php`, `includes/Seo/MetaBuilder.php` (`index, follow` untuk `/planner/` & `/en/planner/`), `sitemap.xml` (**16 URL**), serta blokir HTTP `403` ke `docs/` di `.htaccess` & `scripts/dev-router.php`.
  - Pengujian & Dokumentasi Serah Terima: `tests/verify_http.php`, `TAX_RULES_UPDATE_GUIDE.md`, `LEGAL_AND_SECURITY_CHECKLIST.md`, `docs/deploy-ftp.example.yml`, plus pembaruan `IMPLEMENTATION_PLAN.md`, `README.md`, & `LOGS.md`.
- **Hasil Final Quality Gate Fase 3:**
  1. `php -l` seluruh **54 file `.php`**: `0` error.
  2. `php scripts/check-php83-compat.php`: `53 PHP files` -> `[PASS] Zero PHP 8.4/8.5 incompatibilities detected.`
  3. `php scripts/validate-knowledge.php`: `[PASS]` (`20` regulasi aktif, `2` dicabut, `18` pos deductible).
  4. `node --check` (`app.js`, `planner.js`, `regulations.js`, `simulators.js`): `4/4 OK`.
  5. `php -d extension=pdo_sqlite -d extension=sqlite3 tests/run_tests.php`: **`373 passed, 0 failed`**, `0` PHP warning (termasuk `K/I/0..3`, anti-drift kategori, strip ```` ```json ````, estimasi token fallback, mock sitasi palsu `PMK-999-2026`, mock JSON rusak, & evasion 0 token).
  6. `php -d extension=pdo_sqlite -d extension=sqlite3 scripts/audit-seo.php`: **`16/16` halaman bilingual PASS** (seluruh 16 URL terindeks di `sitemap.xml`, 0 halaman `noindex`).
  7. `php tests/verify_http.php` (`127.0.0.1:8088`): **`59 passed, 0 failed`** (`200` `cross-site` HTML, `403` `cross-site` `/api/*`, `403` `docs/`/`tests/`/`scripts/`, `404 noindex`, `api/chat.php` clamp `history[]` + fallback + PII mask + evasion refusal, `api/consultation.php` `503`).
  8. Browser Responsive & Interaktif QA (`360x640`, `768x1024`, `1440x900`): **PASS** pada `/planner/`, `/en/planner/`, `/simulators/umkm-vs-umum/`, dan `/regulasi/`; `0` console error, `0` horizontal overflow, `<script>alert(1)</script>` aman sebagai teks polos, `PTKP (K/I/1)` = `Rp 117.000.000`, `TK/0` otomatis mereset & menonaktifkan checkbox `K/I`, serta pill `/regulasi/` menampilkan kartu aktif (`1`, `4`, `2`).

---

## 2026-12-13 — Live Production Release v1.0.0 (Ops Agent FTPS Verified)
- **Status:** **LIVE di `https://teknotama.com/teknotaxai/` (`/public_html/teknotaxai/`).**
- **Unggah FTPS (`prot_p`):**
  - `57/57` berkas `[INCLUDED_FILES]` cocok 100% ukuran byte (`56` file baru di `17` subdirektori + update `.htaccess` `3.611 B` paling akhir).
  - Seluruh `[EXCLUDED_FILES]` (`*.md`, `.env*`, `.gitignore`, `data/`, `config/*secrets*.php`, `docs/`, `tests/`, `scripts/`, `src/`, `node_modules/`, `package*.json`, `tailwind.config.cjs`) dikecualikan; seluruh `16` jalur terproteksi zona lain (`ads.txt`, `teknotama_secrets.php`, `testimonials_data.json`, root `robots.txt`/`sitemap.xml`/`.htaccess`, `marketing/*`, `teknotools/*`, `teknoresearch/*`) terkonfirmasi utuh.
- **Hasil `[POST_DEPLOY_CHECKS]` Live Production:**
  - **Rute Publik & `GTM-K8MSKHH7` (`HTTP 200 OK`):** `/teknotaxai/` (termasuk `Sec-Fetch-Site: cross-site`), `/teknotaxai/en/`, `/teknotaxai/planner/`, `/teknotaxai/en/planner/`, `/teknotaxai/simulators/`, & `/teknotaxai/regulasi/` kembali `200`, aset CSS/JS lokal `200`, `GTM-K8MSKHH7` `200`, `0` console error, serta mobile `360x640` bounding-box `344.67px <= 360px`.
  - **Redirect 301:** `/teknotaxai/en/regulasi` -> `/teknotaxai/en/regulations/` (`301` -> `200`) dan `/teknotaxai/id/` -> `/teknotaxai/` (`301` -> `200`).
  - **Blokir HTTP `403 Forbidden`:** `/teknotaxai/config/`, `/teknotaxai/data/`, `/teknotaxai/includes/`, `/teknotaxai/knowledge/`, `/teknotaxai/router.php`, dan `/teknotaxai/.htaccess`.
  - **API & Runtime SQLite3:** `GET /teknotaxai/api/csrf.php` (same-origin) `200 JSON` (`ttl_seconds: 86400`, `Cache-Control: no-store, private`); Planner `POST /api/simulate.php` & `POST /api/chat.php` `200` (`mode: "deterministic_fallback"`, `0` console error); dan `SqliteStore` otomatis menginisialisasi `/public_html/teknotaxai/data/` berisi `.htaccess` (`137 B`), `.app_key` (`64 B`), serta `teknotaxai.sqlite3` (`28.672 B`).

---

## 2026-12-15 — Perencanaan v1.1.0 (Fase 4): Audit Empiris 3 Provider LLM & Blueprint ADR-006
- **Status:** **PERENCANAAN & DOKUMENTASI SELESAI (`0` baris kode diubah — menunggu persetujuan coding pengguna).**
- **Ringkasan Temuan Uji Kompatibilitas *In-Memory* (0 Kunci Disimpan ke Disk/Git):**
  1. **Groq (`api.groq.com/openai/v1`):** `qwen/qwen3.8-27b` lulus prompt penuh `TaxChatService` dengan `response_format: json_object` pada `HTTP 200` (`~1.397 ms`, `1.318` token) dan menjawab tepat aturan pengecualian CV baru `PP 20/2026`. Sebaliknya, `llama-3.3-70b-versatile` mengembalikan `HTTP 404` (sudah tidak tersedia/usang) dan `openai/gpt-oss-120b` mengembalikan `HTTP 400` bila dikirim `response_format: json_object`.
  2. **Google AI Studio Gemini (`generativelanguage.googleapis.com/v1beta/openai`):** Kunci AI Studio baru autentikasi bersih memakai `Authorization: Bearer`; `gemini-3.5-flash` lulus prompt penuh `TaxChatService` dengan `response_format: json_object` pada `HTTP 200` (`~6.918 ms`, `1.980` token) dan menjawab akurat `PP 20/2026`, sedangkan `gemini-2.5-flash` mengembalikan `HTTP 404` (pensiun untuk kunci baru).
  3. **OpenRouter (`openrouter.ai/api/v1`):** `openrouter/free` merespons `HTTP 200` tanpa `response_format`, namun ketika dipaksa `response_format: json_object` (`max_tokens: 600`) rute terpilih jatuh ke model reasoning (`nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free`) yang menghabiskan kuota pada reasoning hingga `message.content = null` (`778` token). Membutuhkan `OPENROUTER_JSON_MODE = false` serta header `HTTP-Referer` & `X-Title`.
  4. **Uji Kontrol RAG:** Tanpa konteks `VERIFIED_REGULATIONS`, kedua model aktif (`qwen/qwen3.8-27b` dan `gemini-3.5-flash`) berhalusinasi menyetujui CV baru Juni 2026 memakai tarif 0,5%; dengan konteks `regulations.json`, keduanya menjawab tepat.
  5. **Catatan Lingkungan Windows Lokal:** PHP `8.5.5` CLI lokal memiliki `curl.cainfo` kosong sehingga `curl_exec()` gagal verifikasi CA lokal (berbeda dengan CloudLinux produksi yang membawa CA sistem). Direncanakan dukungan opsional `CURL_CA_BUNDLE` khusus `ttx_is_local_dev()` dengan tetap menjaga `CURLOPT_SSL_VERIFYPEER = true`.
- **Dokumen Diperbarui:**
  - `IMPLEMENTATION_PLAN.md`: menambahkan **`ADR-006`** (*FailoverLLMClient* terurut `Groq -> Gemini -> OpenRouter`, total budget `<= 18s`, JSON/`<think>`/`content=null` hardening, *verifier-aware failover*, akumulasi token FinOps, telemetri aman, catatan higienitas kunci & `free-tier` vs `ZDR`) serta `Fase 4 (v1.1.0)` di peta jalan.
  - `LOGS.md`: mencatat hasil audit empiris pra-implementasi `v1.1.0`.
- **Kebijakan Keamanan:** `0` API key mentah disimpan di file mana pun dalam repo; rotasi 3 kunci API wajib dilakukan sebelum pengisian `/public_html/teknotaxai/config/secrets.php` di server produksi.

---

## 2026-12-15 — Phase 4 (v1.1.0): Implementasi Failover LLM 3-Provider & Hardening Respons Nyata
- **Status:** **SELESAI (`v1.1.0` siap audit & Delta Deployment Manifest ke Ops Agent; `0` API key ditulis ke disk/Git).**
- **File Baru & Diperbarui:**
  - **File Produksi Delta (`7` berkas):**
    1. `includes/Ai/FailoverLLMClient.php` *(baru)*: rantai terurut *stateless* (`Tier 0 custom` opsional -> `Tier 1 Groq qwen/qwen3.8-27b` -> `Tier 2 Gemini gemini-3.5-flash` -> `Tier 3 OpenRouter openrouter/free`), hard wall-clock budget kumulatif (`LLM_TOTAL_BUDGET_SECONDS = 18s`, clamp `8–20s`, stop bila sisa `< 4s`), *Verifier-Triggered Failover* via `chatJsonWithVerifier()`, dan penjumlahan `tokens_used` lintas percobaan.
    2. `includes/Ai/OpenAICompatibleClient.php`: `extractJsonString()` (strip `<think>...</think>`, pagar ```` ```json ```` dengan preamble/postscript, & *string-aware balanced `{...}` scanner*), penanganan eksplisit `message.content = null` (`empty_llm_content` sambil mempertahankan `usage.total_tokens`), pemetaan HTTP `400`/`429`/`401`/`403`/`404`, `supportsJsonMode` per-provider (`OPENROUTER_JSON_MODE = false`), header attribution (`HTTP-Referer` & `X-Title`), serta opsi `CURL_CA_BUNDLE` khusus `ttx_is_local_dev()`.
    3. `includes/Ai/TaxChatService.php`: integrasi `FailoverLLMClient::chatJsonWithVerifier()`, pemetaan `budget_exhausted`, dan metadata non-PII `provider_used` & `attempts_count`.
    4. `api/chat.php`: beralih ke `FailoverLLMClient::fromSecrets()`, telemetri non-PII `chat_ai_<provider>`, serta ekspos `provider_used` & `attempts_count` (tanpa URL/key/error mentah vendor).
    5. `router.php`: menggunakan `FailoverLLMClient::fromSecrets()->isConfigured()` untuk sinkronisasi badge `/planner/`.
    6. `config/secrets.example.php`: menambahkan template `LLM_TOTAL_BUDGET_SECONDS`, `GROQ_*`, `GEMINI_*`, & `OPENROUTER_*` (seluruh `*_API_KEY` kosong).
    7. `assets/js/planner.js`: memperbarui `modeBadge` agar dapat pulih ke `ttx-badge-verified` (`AI Bersitasi Aktif` / `Grounded AI Ready`) saat giliran berikutnya kembali `grounded_ai` (`0%` `innerHTML`).
  - **Lingkungan Dev, Uji Offline, & Dokumentasi (`[EXCLUDED_FILES]`):**
    - `.env.example`, `tests/run_tests.php`, `tests/verify_http.php`, `IMPLEMENTATION_PLAN.md`, `README.md`, `LEGAL_AND_SECURITY_CHECKLIST.md`, & `LOGS.md`.
- **Hasil Quality Gate `v1.1.0` (Seluruh uji AI 100% Mock Offline — menunggu rotasi 3 API key oleh pengguna):**
  1. `php -l` seluruh **55 file `.php`** di `teknotaxai/`: **`0` error**.
  2. `php teknotaxai/scripts/check-php83-compat.php`: `54 PHP files` -> **`[PASS] Zero PHP 8.4/8.5 incompatibilities detected.`**
  3. `php teknotaxai/scripts/validate-knowledge.php`: **`[PASS]`** (`20` regulasi aktif, `2` dicabut, `18` pos deductible).
  4. `node --check` (`app.js`, `planner.js`, `regulations.js`, `simulators.js`): **`4/4` JS OK**.
  5. `php -d extension=pdo_sqlite -d extension=sqlite3 teknotaxai/scripts/audit-seo.php`: **`16/16` halaman bilingual PASS**.
  6. `php -d extension=pdo_sqlite -d extension=sqlite3 teknotaxai/tests/run_tests.php`: **`411 passed, 0 failed`** (`38` asersi baru mencakup `<think>` + JSON, braced prose extraction, `supportsJsonMode=false` + header OpenRouter, `content=null` + `778` token, HTTP `400`/`429` failover, failover 3-tier, *Verifier-Triggered Failover*, all-fail fallback, fake-clock `18s` `budget_exhausted`, & `fromConfig()` ordering).
  7. `php teknotaxai/tests/verify_http.php` (`127.0.0.1:8088`): **`59 passed, 0 failed`** (termasuk metadata `provider_used: null` & `attempts_count: 0`, nol kebocoran key, & `0` DOM sink `.innerHTML`).
  8. Isolasi & kebersihan: `teknotaxai/data/` bersih (`.gitkeep` saja), `0` file di luar `teknotaxai/` berubah, `0` kecocokan pola rahasia API key.
