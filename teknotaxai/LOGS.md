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

---

## 2026-12-19 — Audit QC/QA Live Production (`v1.1.0`) & Perencanaan Remediations `v1.1.1` (`ADR-007`)
- **Status:** **AUDIT LIVE & PERENCANAAN `v1.1.1` SELESAI (`0` baris kode diubah — menunggu verifikasi & persetujuan coding pengguna).**
- **Hasil Verifikasi Live `https://teknotama.com/teknotaxai/` (Browser QA Lintas Viewport + Audit Silang Kode Repo):**
  1. **Yang Terbukti Valid & Kuat di Produksi:**
     - `secrets.php` & rantai AI `v1.1.0` sudah aktif di server live (`data-ai-configured="1"`, badge `Mode AI Bersitasi Aktif` / `Grounded AI Mode Ready`), merespons via **Groq** dalam `1.450–2.461 ms` dengan kartu sitasi JDIH BPK terverifikasi dan deteksi sensor NPWP (`pii_redacted: true`).
     - Mesin deterministik 6 modul akurat (`CV` baru `>= 22 Apr 2026` terblokir dari 0,5% -> `Rp 66.000.000` Ps. 31E; `OP` `Rp 2M` -> `Rp 7.500.000` & gugur saat `Pekerjaan Bebas` aktif; optimizer PT `Rp 310jt` tunai / `Rp 180jt` reinvestasi; override gaji sekutu CV `Pasal 9(1)j`; reset otomatis checkbox `K/I` pada `TK/0`).
     - `0` horizontal overflow di `1440x900`, `768x1024`, dan `360x640`; `0` console error JS; paritas menu desktop/mobile 1:1; serta `/teknotaxai/config/secrets.example.php` & `/teknotaxai/data/` terkunci `HTTP 403`.
  2. **Daftar Cacat Nyata & Inefisiensi yang Ditemukan (Skor Jujur `~82/100`):**
     - **Guardrail & RAG:** Frasa `"faktur pajak fiktif"` lolos pre-LLM filter `AntiEvasionGuardrail.php` (karena kata sisipan `pajak`) sehingga memanggil LLM; pencarian `"PP 23/2018"` di `/regulasi/` mengembalikan `18/20` kartu akibat `str_contains("pp")` menyambar `"PPh"`/`"PPN"`/`"HPP"` dan pencampuran grup sinonim `PP 23/2018` + `PMK 197/2013`; flag `pii_redacted: true` menempel ke giliran berikutnya akibat teks mentah di `chatHistory` + tidak adanya reset `#pln-pii-banner`; serta pill sitasi `UU-36-2008` tampak kembar tanpa nomor pasal.
     - **Kebocoran `snake_case` & Slug Internal di UI:** `planner.js` belum memetakan `umkm_final_0_5`, `corporate_ps17_31e`, `corporate_ps17_31e_optimized`, `entity_excluded_under_pp20_2026`, dan `small_enterprise_optional_pkp` ke bahasa manusia; `deductible-checker.php` & `regulasi.php` masih mencetak ID slug database mentah (`UU-36-2008-PS4-PS9-CV`).
     - **i18n & Layout Komponen:** Sisa string campuran (`"Modul ..."`, `"Ps."`, `"Annual Omzet"`, `'PKP Aktif'` di halaman EN; `"18 items"`, `'(Luxury)'` di halaman ID), `<select>` tanggal pendaftaran terlipat 2 baris, nominal `Rp` patah baris di kartu 3-kolom, placeholder `/regulasi/` tertutup counter `"20 aktif"`, kontras CTA ke-3 Hero rendah, semua FAQ terbuka awal, serta dropdown desktop belum mendukung *hover* mouse.
     - **Performa Shared Hosting & `.htaccess`:** `api/simulate.php` mengeksekusi 2 transaksi tulis SQLite terpisah per panggilan (terukur 1 lonjakan `4.665 ms`), `runFullPlanner()` menghitung ulang entitas aktif dua kali, event `input`+`change` form memicu request ganda `net::ERR_ABORTED`, dan akses URL `.md` yang tidak ada di disk mengembalikan `301 -> 404` alih-alih `403` langsung di `mod_rewrite`.
- **Dokumen Diperbarui:**
  - `IMPLEMENTATION_PLAN.md`: mendokumentasikan **`ADR-007`** (4 Workstream perbaikan `v1.1.1` + peta `24` berkas delta produksi + rencana uji regresi) dan **`Fase 5 (v1.1.1)`** berstatus `[DIRENCANAKAN — MENUNGGU PERSETUJUAN CODING]`.
  - `LOGS.md`: mencatat seluruh temuan audit live & kode secara transparan sebelum penulisan kode dimulai.

---

## 2026-12-19 — Phase 5 Workstream A (`v1.1.1-wa`): Guardrail, RAG Word-Boundary/Replacement, & State Chat Per-Giliran
- **Status:** **SELESAI (`5` berkas produksi delta teruji; berhenti untuk audit pengguna sebelum Workstream B/C/D).**
- **Keputusan Tambahan Pengguna untuk Workstream C (tercatat di `IMPLEMENTATION_PLAN.md`):**
  1. Ketiga FAQ Beranda **tertutup sejak awal** (tanpa atribut `open`).
  2. Dropdown desktop `"Simulator Pajak"` menggunakan mode **Hybrid (*Hover* mouse desktop + *Click* layar sentuh/keyboard)**.
- **Perubahan Workstream A (`5` Berkas Produksi Delta):**
  1. `includes/Security/AntiEvasionGuardrail.php`: menutup celah `"faktur pajak fiktif"` / `"faktur PPN palsu"` / `"fake tax invoices"` (kata sisipan opsional `pajak`/`ppn`/`tax`/`vat`), memisahkan `DIRECT_FAKE_INVOICE_PATTERN` vs `DIRECT_DOUBLE_BOOKS_PATTERN`, dan menambah penjaga anti-*over-refusal* kepatuhan defensif (mengecek/menghindari faktur fiktif tanpa kata kerja terlarang).
  2. `includes/Rag/LocalJsonRetriever.php`: memisahkan grup sinonim aturan cabutan (`PP 23/2018` -> UMKM; `PMK 197/2013` -> PKP), *word-boundary regex* untuk token alfanumerik `<= 4` huruf (`pp` tidak menyambar `pph`/`ppn`/`hpp`), *Revoked Replacement Boost* (`+40` poin untuk `superseded_by`), serta *noise floor* (`max(12, floor(topScore * 0.25))` saat `topScore >= 30`).
  3. `includes/Ai/TaxChatService.php`: memisahkan `pii_redacted` & `pii_categories` **khusus giliran saat ini** (sementara `history[]` tetap disensor di server sebagai *defense-in-depth*), mengembalikan `masked_message`, serta menambahkan Aturan #7 pada *system prompt* ID & EN (melarang penggabungan `"PPh Final 0,5% (Pasal 31E)"`).
  4. `api/chat.php`: meneruskan `masked_message` ke respons JSON.
  5. `assets/js/planner.js`: menyembunyikan `#pln-pii-banner` saat `pii_redacted === false`, menyimpan `masked_message` (bukan teks mentah) ke `chatHistory` RAM browser, dan menduplikasi-saring chip sitasi berformat unik `regulation_id · article ↗` (`0` `.innerHTML`).
- **Uji & Verifikasi Workstream A (`0` error, `0` file di luar cakupan):**
  1. `php -l` seluruh **55 file `.php`**: `0` error.
  2. `php teknotaxai/scripts/check-php83-compat.php`: `54 PHP files` -> `[PASS] Zero PHP 8.4/8.5 incompatibilities detected.`
  3. `php teknotaxai/scripts/validate-knowledge.php`: `[PASS]` (`20` regulasi aktif, `2` dicabut, `18` pos deductible).
  4. `node --check` (`app.js`, `planner.js`, `regulations.js`, `simulators.js`): **`4/4` JS OK**; **`0` `.innerHTML`** di `planner.js`.
  5. `php -d extension=pdo_sqlite -d extension=sqlite3 teknotaxai/scripts/audit-seo.php`: **`16/16` halaman bilingual PASS**.
  6. `php -d extension=pdo_sqlite -d extension=sqlite3 teknotaxai/tests/run_tests.php`: **`438 passed, 0 failed`** (`27` asersi regresi Workstream A baru lulus 100%).
  7. `php teknotaxai/tests/verify_http.php http://127.0.0.1:8088`: **`60 passed, 0 failed`** (termasuk blokir `evasion_refused` / `fake_invoice` untuk `"faktur pajak fiktif"`, pencarian `PP 23/2018` `#1` `PP-55-2022-JO-PP-20-2026-UMKM` `<= 4` hasil, `masked_message`, & reset `pii_redacted: false` pada giliran bersih).
  8. `teknotaxai/data/` bersih (`.gitkeep` saja).

---

## 2026-12-19 — Phase 5 Workstream B (`v1.1.1-wb`): Eliminasi 100% `snake_case` Enum & Slug DB Internal di UI
- **Status:** **SELESAI (`7` berkas produksi delta teruji; berhenti untuk audit pengguna sebelum Workstream C/D).**
- **Perubahan Workstream B (`7` Berkas Produksi Delta, `1` tumpang tindih dengan WA = `11` berkas kumulatif A+B):**
  1. `assets/js/app.js`: memusatkan 6 formatter dwibahasa di `window.TTX` (`entityLabel`, `regimeLabel`, `translateWarning`, `pkpStatusLabel`, `zoneLabel`, `categoryLabel`).
  2. `assets/js/planner.js`: menghapus seluruh enum mentah di kartu Panel 2, kotak peringatan, dan ringkasan brief HITL (`TTX.entityLabel`, `TTX.regimeLabel`, `TTX.translateWarning`, `TTX.pkpStatusLabel`; tetap **`0` `.innerHTML`**).
  3. `assets/js/simulators.js`: menghapus duplikasi ~60 baris kamus lokal (delegasi ke `TTX.*`), memformat `Zona Ps. 31E` lewat `TTX.zoneLabel`, serta menampilkan `citation_label_id`/`citation_label_en` alih-alih slug mentah `regulation_ids`.
  4. `includes/Engine/DeductibleChecker.php`: menambahkan `CITATION_LABELS`, `formatRegulationIds()`, dan menyisipkan `citation_label_id` / `citation_label_en` ke setiap item evaluasi (`regulation_ids` mentah dipertahankan untuk kompatibilitas API/RAG).
  5. `views/simulators/deductible-checker.php`: merender `citation_label_id`/`citation_label_en` di kartu biaya sembari tetap menyertakan `regulation_ids` di `data-search-text` agar pencarian kode lama tetap bekerja.
  6. `views/regulasi.php` & `assets/js/regulations.js`: menyimpan `doc.id` ke atribut `data-doc-id` dan mengganti teks footer kartu dari slug internal menjadi label kategori terlokalisasi (`TTX.categoryLabel`).
- **Uji & Verifikasi Workstream B:**
  1. `php -l` seluruh **55 file `.php`**: `0` error.
  2. `php teknotaxai/scripts/check-php83-compat.php`: `54 PHP files` -> `[PASS] Zero PHP 8.4/8.5 incompatibilities detected.`
  3. `php teknotaxai/scripts/validate-knowledge.php`: `[PASS]` (`20` aktif, `2` dicabut, `18` deductible).
  4. `node --check` (`app.js`, `planner.js`, `regulations.js`, `simulators.js`): **`4/4` OK**; **`0` `.innerHTML`** di `planner.js`.
  5. `php -d extension=pdo_sqlite -d extension=sqlite3 teknotaxai/scripts/audit-seo.php`: **`16/16` halaman bilingual PASS**.
  6. `php -d extension=pdo_sqlite -d extension=sqlite3 teknotaxai/tests/run_tests.php`: **`562 passed, 0 failed`** (`124` asersi baru Workstream B).
  7. `php teknotaxai/tests/verify_http.php http://127.0.0.1:8088`: **`62 passed, 0 failed`** (termasuk verifikasi SSR bebas slug DB mentah di `/simulators/deductible-checker/` & `/regulasi/`).
  8. `teknotaxai/data/` bersih (`.gitkeep` saja).

---

## 2026-12-20 — Phase 5 Workstream C & D (`v1.1.1` Final): Paritas i18n, UI Polish, Single-Tx SQLite, Dedup Engine/JS, & Blokir Dini `.htaccess`
- **Status:** **SELESAI & TERVERIFIKASI (`v1.1.1` siap delta deploy ke Ops Agent menggantikan `v1.1.0`).**
- **Perubahan Workstream C & D (`18` berkas produksi baru/ubah pada WC+WD; total kumulatif delta `v1.1.1` Workstream A–D diverifikasi via `git status --short`):**
  1. `views/landing.php`: kontras CTA ke-3 hero (`border-slate-600 bg-slate-900/60`), lokalisasi `Modules 1 & 2` / `Modules 3–5` / `Module 6` / `Art. 57 & 59` / `Art. 58` / `Art. 17`, dan seluruh 3 FAQ dimulai tertutup (hapus `open`).
  2. `views/layout.php`: lokalisasi dropdown item 3 EN menjadi `Art. 6/9 Income Tax Law`.
  3. `views/planner.php`: `'Annual Revenue'`, grid `12`-kolom (`col-span-7` `#pln-reg-date` `whitespace-nowrap` 1 baris + `col-span-5` `#pln-years-used`), dan `'Spouse / other Single-Member PT revenue? (Art. 58)'`.
  4. `views/simulators/umkm-vs-umum.php`: lokalisasi `'PTKP Status'` dan tambah `#umkm-klu-selected-preview` teks penuh KLU.
  5. `views/simulators/badan-usaha.php`: grid `sm:grid-cols-12` (`sm:col-span-7` `#ent-reg-date` `Baru/New (≥ 22 Apr 2026)` 1 baris + `sm:col-span-5` `'PTKP Status'`).
  6. `views/simulators/deductible-checker.php`: lokalisasi `Art. 20A` pada EN dan `pos biaya` pada ID (`18 pos biaya`).
  7. `views/regulasi.php`, `lang/id.php`, `lang/en.php`: `'PKP & VAT'` (EN), ruang `pr-28 sm:pr-32` + latar `bg-white/95 pl-2` pada `#reg-search-status`, serta penyingkatan placeholder pencarian.
  8. `assets/js/app.js`: `'ppn_pkp'` EN -> `'PKP & VAT'` (ID tetap `'PKP & PPN'`) dan dropdown desktop *Hybrid Hover + Click* (`matchMedia('(hover: hover) and (pointer: fine)')`, delay tutup `140ms`, proteksi *click-after-hover* `350ms`, tetap mendukung sentuh & `Escape`).
  9. `assets/js/planner.js`: perbaiki kebocoran EN/ID (`>Rp15B`, `PKP & VAT`, `Active PKP`, `Revenue > Rp4.8B`), dedup payload `lastSimSig`, dan pemisahan event `input` vs `change` (tetap **`0` `.innerHTML`**).
  10. `assets/js/simulators.js`: cegah bungkus `Rp` (`text-xl xl:text-2xl whitespace-nowrap` + `gap-2` & `whitespace-nowrap shrink-0` pada `<dd>` numerik), `syncKluPreview()`, lokalisasi penuh (`Art. 17 OP`, `Rp4.8B`, `/mo`, `Rp15B`, `Art. 31E/17`, `Yes/No` vs `Ya/Tidak`, `Luxury/Barang Mewah`), dedup payload `lastSimSig`, dan pemisahan event `input` vs `change`.
  11. `assets/css/app.min.css`: di-*rebuild* via `npm run build:css` (`tailwindcss 3.4.17`, `744ms`).
  12. `includes/Security/RateLimiter.php` & `api/simulate.php`: validasi *allowlist* modul sebelum kalkulasi/SQLite, kalkulasi murni PHP + RAG di memori terlebih dahulu, lalu 1 transaksi tulis tunggal `consumeSimulateAndRecordTelemetry()` (tanpa *contention* 2x journal `DELETE`).
  13. `includes/Engine/EntityComparisonCalculator.php` & `includes/Engine/TaxCalculationEngine.php`: *reuse* `$precomputedOp` (dengan guard `opted_out_to_general`, `entity_type === 'op'`, kecocokan `omzet` & `profit`) dan *reuse* `$ptGeneralOpt = $ptpGeneralOpt;`.
  14. `.htaccess`: blokir dini `403` untuk file sensitif, `*.md`, `*.log`, `*.sql`, `*.sqlite*`, & `*.json` sebelum aturan redirect *trailing slash* / `404`.
- **Uji & Verifikasi Final `v1.1.1`:**
  1. `npm run build:css`: `Done in 744ms` (`exit 0`).
  2. `php -l`: **`55/55` PASS** (`0` error).
  3. `check-php83-compat.php`: **`54` PHP files -> `[PASS]`**.
  4. `validate-knowledge.php`: **`[PASS]`** (`20` aktif, `2` dicabut, `18` deductible).
  5. `node --check`: **`4/4` JS OK**; **`0` `.innerHTML`** di `planner.js`.
  6. `audit-seo.php`: **`16/16` halaman bilingual PASS**.
  7. `tests/run_tests.php`: **`584 passed, 0 failed`** (`+22` asersi baru Section 14).
  8. `tests/verify_http.php http://127.0.0.1:8088`: **`66 passed, 0 failed`** (termasuk `GET /teknotaxai/TAX_RULES_UPDATE_GUIDE.md` & `README.md` langsung `403`, `/en/` `Modules 1 & 2` + `Art. 57` + FAQ tertutup, & `/simulators/deductible-checker/` `18 pos biaya`).
  9. Browser QA lokal lintas viewport (`1440x900`, `768x1024`, `360x640`): **PASS seluruh 8 skenario** (hero CTA kontras, 3 FAQ tertutup, dropdown hover+leave+click+Escape, `#pln-reg-date` & `#ent-reg-date` 1 baris, Anti-Evasion `"faktur pajak fiktif"` `30 ms`, `Rp` 1 baris di `1440px` & `768px`, `#umkm-klu-selected-preview`, `18 pos biaya`/`Art. 20A`, placeholder `/regulasi/` bersih + pencarian `PP 23/2018` `1` hasil, `0` horizontal overflow, mobile drawer OK, `0` error JS/CSS lokal; catatan: `POST google-analytics.com/g/collect` diblokir oleh sandbox browser).
  10. `teknotaxai/data/` dibersihkan (`.gitkeep` saja).

---

## 2026-12-21 — Phase 5.1 (`v1.1.2`): PTKP Grounding Table & Targeted Consistency Guard
- **Status:** **SELESAI & TERVERIFIKASI (`3` berkas produksi delta di atas `v1.1.1` live).**
- **Latar Belakang:** Pada verifikasi live `v1.1.1`, Groq (`qwen/qwen3.8-27b`) sempat keliru menjelaskan `PTKP TK/0` sebagai `(Kawin, 0 tanggungan)` / `Rp58.500.000` (seharusnya `Tidak Kawin, 0 tanggungan` / `Rp54.000.000`).
- **Perubahan (`3` berkas produksi delta):**
  1. `knowledge/regulations.json` (`PMK-101-2016`): menambahkan definisi eksplisit `TK = Tidak Kawin`, `K = Kawin`, `K/I = Kawin + penghasilan usaha/pekerjaan bebas istri digabung`, tabel lengkap 12 kode (`TK/0 Rp54jt` s.d. `K/I/3 Rp126jt`), dan kata kunci bilingual terkait.
  2. `includes/Ai/TaxChatService.php`: menerima parameter opsional ke-6 `$taxRates` (`ttx_tax_rates()` default) dan menyisipkan `OFFICIAL_PTKP_TABLE_JSON` (12 kode murni tanpa `wife_combined_addition`) + Aturan #8 (ID & EN) secara kondisional hanya bila `PMK-101-2016` ter-retrieve atau pertanyaan menyebut topik PTKP (hemat token pada topik non-PTKP).
  3. `includes/Ai/ResponseVerifier.php`: menambahkan *Targeted PTKP Consistency Check* (Rule A *direct code-to-amount binding*, Rule B *semantic acronym inversion* simetris `TK/*` vs `K/*`/`K/I/*`, Rule C *single-code total PTKP check*) berbasis `config/tax_rates_id.php` yang otomatis memicu *verifier-triggered failover* (`Groq -> Gemini -> OpenRouter -> Deterministic Reference Mode`).
- **Uji & Verifikasi `v1.1.2`:**
  1. `php -l`: **`55/55` PASS** (`0` error; `tests/run_tests.php` lolos ulang pasca-perbaikan signature closure mock).
  2. `check-php83-compat.php`: **`54` PHP files -> `[PASS]`**.
  3. `validate-knowledge.php`: **`[PASS]`** (`20` aktif, `2` dicabut, `18` deductible).
  4. `node --check`: **`4/4` JS OK**.
  5. `audit-seo.php`: **`16/16` halaman bilingual PASS**.
  6. `tests/run_tests.php`: **`621 passed, 0 failed`** (`+37` asersi baru Section 15 mencakup retrieval `PMK-101-2016`, injeksi kondisional ID/EN, 7 kasus penolakan termasuk halusinasi live Groq, 5 kasus penerimaan bebas *false positive*, & *end-to-end failover* Groq → Gemini dengan token kumulatif `250`).
  7. `tests/verify_http.php http://127.0.0.1:8088`: **`66 passed, 0 failed`**.
  8. `teknotaxai/data/` dibersihkan (`.gitkeep` saja).

---

## 2026-12-29 — Phase 5.2 (`v1.1.3`): Stabilitas Failover 11s / 1400 Token, Log Diagnostik Non-PII, & Tombol Retry AI
- **Status:** **SELESAI & TERVERIFIKASI (`4` berkas produksi delta di atas `v1.1.2` live).**
- **Latar Belakang:** Pada pemakaian live `v1.1.2`, prompt multi-topik dengan riwayat chat panjang sempat turun ke *Mode Referensi Deterministik* (`19.935 ms`, `provider_unavailable`) meski uji ulang langsung normal di Groq (`1.910–5.072 ms`). Diperlukan kelonggaran timeout/output token Tier 1, log diagnostik per-tier bebas PII, tombol retry 1 klik, serta pencegahan polusi *fallback* di `chatHistory`.
- **Perubahan (`4` berkas produksi delta + `.env.example` lokal):**
  1. `config/app.php`: menaikkan `max_llm_output_tokens` dari `1000` → `1400`.
  2. `config/secrets.example.php` & `.env.example`: mendokumentasikan `GROQ_TIMEOUT_SECONDS = '11'`.
  3. `includes/Ai/FailoverLLMClient.php`: menaikkan default `GROQ_TIMEOUT_SECONDS` dari `8s` → `11s`, menambahkan parameter opsional `$logger` dan metode `logFailure()` tersanitasi (`tier`, `provider`, `error`, `http`, `ms`, `detail` tanpa newline/PII/prompt/API key) ke `error_log` pada non-CLI.
  4. `assets/js/planner.js`: menambahkan tombol *"Coba Lagi dengan AI"* / *"Retry with AI"* (`data-retry-ai="1"`, murni DOM builder tanpa `.innerHTML`) pada bubble *fallback* transien (tidak tampil saat `ai_not_configured` atau `429` rate limit), tidak menduplikasi bubble pesan pengguna saat retry, serta membatasi penyimpanan `chatHistory` khusus respons `grounded_ai`.
- **Uji & Verifikasi `v1.1.3`:**
  1. `php -l`: **`55/55` PASS** (`0` error).
  2. `check-php83-compat.php`: **`54` PHP files -> `[PASS]`**.
  3. `validate-knowledge.php`: **`[PASS]`** (`20` aktif, `2` dicabut, `18` deductible).
  4. `node --check`: **`4/4` JS OK**; **`0` `.innerHTML`** di `planner.js`.
  5. `audit-seo.php`: **`16/16` halaman bilingual PASS**.
  6. `tests/run_tests.php`: **`636 passed, 0 failed`** (`+15` asersi baru Section 16).
  7. `tests/verify_http.php http://127.0.0.1:8088`: **`66 passed, 0 failed`**.
  8. `teknotaxai/data/` dibersihkan (`.gitkeep` saja).

---

## 2026-12-31 — Phase 6 (`v1.2.0`): Mode Riset & Validasi Pra-Rilis (`noindex`), Kuota Gratis 5 Chat/Hari, Anti-Bot Multi-Lapis, & 2 PDF Verifikasi Highlighted
- **Status:** **SELESAI & TERVERIFIKASI (`17` berkas produksi delta kumulatif di atas `v1.1.2` live `b726ec0`).**
- **Latar Belakang & Kebutuhan Mentor:**
  1. Selama fase verifikasi riset akademik & validasi konsultan pajak (sebelum dibuka komersial ke pembeli), seluruh halaman dan berkas di `/teknotaxai/` wajib dikunci `noindex, nofollow, noarchive` dengan satu saklar konfigurasi yang mudah dikembalikan saat *go-live*.
  2. Kuota chat AI publik perlu dibatasi ketat agar API tidak habis akibat spam/bot (kuota preview gratis `5 chat / hari` per IP + proteksi anti-bot berlapis + gerbang eskalasi setelah kuota habis).
  3. Menyediakan dan menonjolkan (*highlight*) **2 dokumen PDF verifikasi resmi** langsung di halaman web agar mentor magang dan Konsultan Pajak Bersertifikat (BKP) dapat langsung mengunduhnya tanpa mencari-cari.
- **Perubahan Utama (`v1.2.0`):**
  1. **Global Pre-Launch `noindex` Switch:** `config/app.php` (`'seo_public_indexing' => false`), `includes/Seo/MetaBuilder.php` (memaksa `<meta name="robots" content="noindex, nofollow, noarchive">` pada ke-16 rute bilingual), `router.php` (header `X-Robots-Tag`), dan `.htaccess` (`Header always set X-Robots-Tag "noindex, nofollow, noarchive"` untuk seluruh HTML, `sitemap.xml`, & PDF).
  2. **Kuota Chat 5/Hari + Anti-Bot Berlapis:**
     - `includes/Security/RateLimiter.php` & `config/app.php`: memisahkan *burst limit* chat `chat_per_minute => 3` (terisolasi dari kalkulator `simulate_per_minute => 120`), mengunci `ai_per_day_per_ip => 5` & `ai_per_hour_per_ip => 5`, menurunkan plafon FinOps pra-rilis `ai_global_daily_requests => 80` (`500.000` token/hari), menaikkan `chat_min_age_seconds => 3`, serta menambahkan `peekAiQuota()` bebas-tulis untuk SSR `/planner/`.
     - `api/chat.php`, `views/planner.php`, & `assets/js/planner.js`: menambahkan field honeypot tersembunyi (`website_hp` → HTTP `403 bot_detected`), memperbaiki *multi-turn reset* Cloudflare Turnstile (`resetTurnstileWidget()`), menampilkan badge **`Kuota Gratis: X / 5 hari ini` (`Free Quota: X / 5 today`)**, dan menampilkan kartu gerbang konversi **`#pln-quota-gate`** saat kuota `0 / 5` (`0` `.innerHTML`).
  3. **Pembangkitan & Highlight 2 PDF Verifikasi Resmi (`assets/docs/`):**
     - `scripts/build-validation-pdfs.php` mengeksekusi langsung `37/37` *Golden Calculation Vectors* pada engine PHP dan merender HTML sumber terverifikasi menjadi A4 PDF via headless Chrome:
       - `assets/docs/TeknoTaxAI-PDF1-Verifikasi-Arsitektur-MVP-vs-Penelitian.pdf` (`184.878 B`, 3 halaman — verifikasi 4 pilar MVP PHP vs prototipe riset SINTA 1/2 Python, bebas nama host internal/rahasia, + lembar tanda tangan mentor).
       - `assets/docs/TeknoTaxAI-PDF2-Dossier-Validasi-Pajak-BKP-Coretax.pdf` (`460.086 B`, 12 halaman — disclaimer jujur pra-rilis non-sertifikat DJP/Coretax, analisis hukum Non-PJAP `PER-5/PJ/2025`, batas SIKoP `PMK 175/PMK.01/2022`, `UU PDP 27/2022 jo. PP 33/2026`, `Permenkominfo 5/2020`, checklist 20 regulasi aktif + 2 dicabut, 12 PTKP, 20 KLU `PER-17/PJ/2015`, 37 *golden test vectors* `100% PASS`, 18 item koreksi fiskal, + lembar pengesahan BKP SIKoP).
     - **Highlight Ganda untuk Verifikator:** `#ttx-verifier-top-bar` di bawah navbar seluruh halaman (`views/layout.php`) + `#dokumen-verifikasi` spotlight section (`views/partials/validation_docs_spotlight.php`) tepat di bawah Hero `/` (`/en/`) dan di bagian paling atas `/privacy-disclaimer/` (`/en/privacy-disclaimer/`), dikendalikan saklar `'show_validation_docs' => true` + rebuild `assets/css/app.min.css`.
- **Uji & Verifikasi `v1.2.0`:**
  1. `php -l`: **`57/57` PASS** (`0` error).
  2. `check-php83-compat.php`: **`56` PHP files -> `[PASS]`** (`0` fitur PHP `8.4`/`8.5`).
  3. `validate-knowledge.php`: **`[PASS]`** (`20` aktif, `2` dicabut, `18` deductible).
  4. `node --check`: **`4/4` JS OK**; **`0` `.innerHTML`** di `planner.js`.
  5. `audit-seo.php`: **`16/16` halaman bilingual PASS** (memverifikasi `noindex, nofollow, noarchive` saat `seo_public_indexing === false`).
  6. `tests/run_tests.php`: **`671 passed, 0 failed`** (`+35` asersi baru Section 17).
  7. `tests/verify_http.php http://127.0.0.1:8088`: **`72 passed, 0 failed`** (mencakup `X-Robots-Tag: noindex, nofollow, noarchive` pada HTML & kedua PDF, `HTTP 200 application/pdf` pada PDF 1 & PDF 2, blokir honeypot `403 bot_detected`, dan blokir burst `429` pada chat ke-4 dalam 1 menit).
  8. **Browser QA Multi-Viewport (`1440x900`, `1024x768`, `768x1024`, `400x738`, `360x640`):** **`PASS`** (`#ttx-verifier-top-bar` & `#dokumen-verifikasi` tampil menonjol di ID & EN, `#pln-quota-badge` `5 / 5`, `#pln-website-hp` tersembunyi, `0` horizontal overflow, paritas penuh `#mobile-menu`, `0` console error lokal).
  9. `teknotaxai/data/` dibersihkan (`.gitkeep` saja).
