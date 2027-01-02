# IMPLEMENTATION_PLAN.md — Master Blueprint & ADRs (`teknotaxai/`)

> **Target Produksi:** `https://teknotama.com/teknotaxai/` (`/public_html/teknotaxai/`)
> **Entitas Pengelola:** PT Teknotama Prakarsa Mulia
> **Versi Implementasi:** `v1.2.0` (Mode Riset & Validasi Pra-Komersial: Global `noindex, nofollow, noarchive`, Kuota Preview `5 chat/hari` + Anti-Bot Berlapis + Turnstile Reset, & Highlight 2 PDF Verifikasi di Web)
> **Lingkungan Server Aktual:** CloudLinux EL8 (`baciro.idweb.host`), LiteSpeed `lsapi V8.4` HTTP/3, **PHP `8.3.37` (`ea-php83`)**, SQLite3 (`PRAGMA journal_mode = DELETE`), tanpa Node/Python/Redis daemon.
> **Perbaikan Kritis Pra-Fase 3:** PTKP `K/I/0..K/I/3` di `config/tax_rates_id.php` dikoreksi menyertakan komponen kawin `+Rp4,5 juta` (`PMK 101/2016`: `Rp112,5jt`, `Rp117jt`, `Rp121,5jt`, `Rp126jt`), `gen.ptkp.code` disinkronkan di UI, checkbox `K/I` otomatis `unchecked & disabled` pada `TK/*`, dan pill kategori `regulasi.php` disinkronkan 1:1 dengan `regulations.json`.

---

## 1. Pemisahan Strategis 3 Jalur (Opsi 1, Opsi 2, Opsi 3)

Untuk menghindari *over-engineering* di produksi dan *salami slicing* di publikasi ilmiah, proyek dibagi tegas menjadi tiga jalur yang terisolasi namun terhubung oleh kontrak data JSON portabel:

1. **Opsi 1 — Produk Bisnis Ramping (Repository ini: `teknotaxai/`):**
   - Fokus 100% pada keandalan produksi di shared hosting cPanel (`ea-php83`), keamanan data wajib pajak (UU PDP No. 27/2022), akurasi matematis tanpa halusinasi LLM, dan konversi *Human-in-the-Loop (HITL)* ke Konsultan Pajak mitra.
   - **0% penyimpanan teks chat pengguna** di server (mengeliminasi risiko *quasi-identifier* dan pelanggaran etika privasi).
   - **0% data dummy:** Seluruh tarif pajak, lapisan PTKP, persentase NPPN KLU, pasal regulasi, hingga mode fallback non-AI memakai data hukum Indonesia terverifikasi.

2. **Opsi 3 — Bahan Paper Aplikasi Terapan (SINTA 2 / Scopus Q3–Q4 / Industry Track):**
   - Diperoleh secara non-invasif dari artefak produksi Opsi 1 dan tabel agregat `telemetry_daily` (murni hitungan per jenis kalkulator, bahasa `id`/`en`, dan `latency_ms` — **tanpa teks chat dan tanpa PII**), ditambah studi UAT/SUS terpisah dengan *informed consent*.

3. **Opsi 2 — Riset Q1 (Repository Python Terpisah di Luar Repo Ini):**
   - Memanfaatkan dua kontrak JSON portabel dari `teknotaxai/` sebagai modal awal:
     - `knowledge/regulations.json` (korpus regulasi *time-aware* bilingual)
     - `tests/fixtures/tax_test_vectors.json` (*ground-truth math oracle* terverifikasi).

---

## 2. Architecture Decision Records (ADR)

### ADR-001: Arsitektur *Deterministic-Engine-Backed LLM* (Bukan *Buzzword* Akademis)
- **Keputusan:** Seluruh kalkulasi pajak dieksekusi murni oleh mesin PHP 8.3 deterministik (`TeknoTaxAI\Engine\*`). LLM (bila diaktifkan) tidak pernah menghitung Rupiah atau persentase; LLM hanya menerima JSON hasil hitung PHP + cuplikan pasal terverifikasi untuk menyusun penjelasan bahasa manusia.
- **Pemangkasan Over-Engineering yang Dikunci:**
  - Tidak memakai klaim/graf rumit "Neuro-Symbolic" atau *Cross-Model Critic* (Gerbang 2) yang memicu timeout di shared hosting.
  - Tidak memakai *regex numeric-drift* pada teks prosa bebas (mencegah *false positive* saat LLM menyebut angka hukum seperti `Rp500 juta` atau tahun `2026`). Pemisahan dilakukan secara struktural: kartu angka resmi selalu dirender dari output PHP, sementara output LLM diverifikasi oleh **JSON Schema Validator + Citation ID Whitelist Check**.
  - Satu kelas klien `OpenAICompatibleClient` (Fase 3) di balik `LLMClientInterface` + `try-catch` langsung ke *Deterministic Reference Mode* (tanpa router 4 vendor maupun *SQLite circuit breaker*). Pada rencana `v1.1.0` (`ADR-006`), lapisan ini diperluas dengan `FailoverLLMClient` *stateless* (rantai terurut 3-provider dengan batas waktu kumulatif `<= 18s`), **tetap tanpa** *SQLite circuit-breaker state machine* maupun *Cross-Model Critic*.

### ADR-002: Pembaruan Regulasi Terkurasi Tanpa *Scraper/Regex Parser* Rapuh
- **Keputusan:** Tarif disimpan terpusat di `config/tax_rates_id.php` berbasis *effective date*, dan naskah pasal di `knowledge/regulations.json` (dengan `status`, `hierarchy_level`, `effective_date`, `expiry_date`, dan `superseded_by`).
- **Alasan:** Naskah hukum Indonesia (terutama *omnibus law* seperti UU HPP dan lampirannya, serta kasus tarif efektif seperti `PMK 131/2024` PPN 12% dengan DPP Nilai Lain `11/12` = efektif `11%`) tidak aman diserahkan kepada *scraper* atau *auto-update* tanpa *human sign-off*. UI dan hasil cetak PDF menampilkan **Stempel Versi Bundel (`v2026.12`)** dan *Topic Integrity Flag* per modul agar pemeliharaan tidak pernah mematikan seluruh website.

### ADR-003: Keamanan Shared Hosting cPanel, Cloudflare IP, & FinOps
- **Folder Runtime Terproteksi:** Seluruh database SQLite dan `.app_key` berada di **`teknotaxai/data/`** (sesuai `AGENTS.md`, `.htaccess`, dan `.gitignore`), dengan `PRAGMA journal_mode = DELETE`, `PRAGMA busy_timeout = 5000`, dan lapis kedua `data/.htaccess` (`Require all denied`).
- **Anti-Spoofing Cloudflare IP:** `ClientIpResolver` hanya memercayai header `CF-Connecting-IP` apabila `trust_cloudflare_proxy === true` **DAN** `$_SERVER['REMOTE_ADDR']` berada di dalam daftar CIDR resmi Cloudflare yang disimpan statis di `config/cloudflare_ips.php` (tanpa HTTP fetch saat runtime).
- **CSRF Stateless & Header Aman:** `CsrfGuard` memakai token HMAC-SHA256 stateless (tidak terpengaruh GC `/tmp` 24 menit cPanel) dengan TTL 24 jam (`minAgeSeconds = 0` untuk `simulate.php`, `1s` untuk `chat.php`), pengecekan `Sec-Fetch-Site` / `Origin` / `Referer`, dan endpoint `GET /api/csrf.php` wajib mengirim `Cache-Control: no-store, private`.
- **Rate Limiter & Plafon Biaya Ganda:**
  - `simulate.php`: maks `120 req/menit` per IP, batas payload `16 KB`.
  - `chat.php`: maks `15 pesan/jam` dan `40 pesan/hari` per IP, serta **Global Daily Kill-Switch** `200 panggilan/hari` **DAN** `500.000 token/hari` (di `daily_ai_usage` SQLite).
- **CSP Kompatibel GTM:** Menyelaraskan kebijakan header HTML dengan `teknotools/.htaccess` (tanpa `script-src` statis yang memblokir injeksi `GTM-K8MSKHH7`), sedangkan endpoint `/api/*.php` menerapkan `X-Robots-Tag: noindex, nofollow` dan `Cache-Control: no-store`.

### ADR-004: Privasi UU PDP & Guardrail Anti-Evasion Presisi
- **PII Masking (`PiiMasker`):** Dijalankan hanya pada teks bebas *chat* sebelum dikirim ke API eksternal. Menjamin istilah hukum generik (`PT Perorangan`, `PT Umum`, `PT Biasa`, `PT PMA`, `PT PMDN`, `PT Terbuka`, `PT Tbk`, `CV`, `Firma`) masuk *allowlist*, mensyaratkan konteks eksplisit (`NPWP`, `NIK`, `NITKU`, `rek`, nama bank) atau format baku `XX.XXX.XXX.X-XXX.XXX` untuk digit panjang, dan melindungi nominal angka bulat berakhiran `000000` (seperti `15000000000` atau `Rp 4.800.000.000`).
- **Anti-Evasion Guardrail:** *Hard-block* pre-LLM di PHP hanya aktif bila ditemukan kombinasi **intent meminta cara/trik + aksi penggelapan ilegal eksplisit** (faktur/biaya fiktif, sembunyikan omzet, pembukuan ganda, suap petugas, pecah usaha semu). Pertanyaan edukatif netral (misal *"Apakah boleh memakai rekening pribadi untuk CV?"* atau *"Kenapa pecah usaha PT Perorangan dilarang PP 20/2026?"*) tetap lolos untuk dijawab secara legal.
- **Two-Mode HITL Escalation (0% Data Dummy):** `consultant_whatsapp` & `consultant_email` di `config/app.php` default kosong (`""`). Jika kosong, tombol UI beralih ke *"Salin Ringkasan Simulasi untuk Konsultan Anda"* tanpa nomor fiktif. Teks ringkasan WA dibatasi `<= 1.200` karakter (`rawurlencode`) dan bebas PII; opsi webhook ke CRM tersedia lewat `HITL_WEBHOOK_URL` di `config/secrets.php`.

### ADR-005: Peta 8 Pasang Rute Bilingual (`16` URL Kanonik)
Satu *Front Controller* PHP melayani URL Bahasa Indonesia (`lang="id"`) dan Bahasa Inggris (`lang="en"`) tanpa duplikasi template, dengan normalisasi trailing slash konsisten serta *301 friendly redirect* untuk alias campuran (`/en/regulasi` → `/en/regulations`, `/en/simulators/umkm-vs-umum` → `/en/simulators/msme-vs-general`, `/en/simulators/badan-usaha` → `/en/simulators/business-entity`):

| Route Key | URL Indonesia (`id`) | URL Inggris (`en`) |
| :--- | :--- | :--- |
| `home` | `/teknotaxai/` | `/teknotaxai/en/` |
| `planner` | `/teknotaxai/planner` | `/teknotaxai/en/planner` |
| `simulators` | `/teknotaxai/simulators` | `/teknotaxai/en/simulators` |
| `sim_umkm` | `/teknotaxai/simulators/umkm-vs-umum` | `/teknotaxai/en/simulators/msme-vs-general` |
| `sim_entity` | `/teknotaxai/simulators/badan-usaha` | `/teknotaxai/en/simulators/business-entity` |
| `sim_deductible` | `/teknotaxai/simulators/deductible-checker` | `/teknotaxai/en/simulators/deductible-checker` |
| `regulations` | `/teknotaxai/regulasi` | `/teknotaxai/en/regulations` |
| `privacy` | `/teknotaxai/privacy-disclaimer` | `/teknotaxai/en/privacy-disclaimer` |

### ADR-006: Lean Multi-Provider Ordered Failover & Real-LLM Response Hardening (`v1.1.0`)
- **Konteks & Temuan Empiris (`2026-12-15`):**
  Pengujian *in-memory* (`0` kunci API ditulis ke disk/Git) terhadap tiga penyedia LLM yang disiapkan pengguna membuktikan lima realitas produksi berikut:
  1. *Model deprecation drift:* `llama-3.3-70b-versatile` (Groq) dan `gemini-2.5-flash` (Google AI Studio) mengembalikan `HTTP 404` (usang/pensiun). Model aktif terverifikasi adalah **`qwen/qwen3.8-27b`** (Groq, latensi `~1,4 dtk`, akurat pada `PP 20/2026`) dan **`gemini-3.5-flash`** (AI Studio OpenAI-compatible `Bearer`, latensi `~6,9 dtk`, akurat pada `PP 20/2026`).
  2. *Inkompatibilitas `response_format: json_object`:* sebagian model mengembalikan `HTTP 400` (terukur pada `openai/gpt-oss-120b` di Groq) atau merutekan ke model *reasoning* yang menghabiskan `max_tokens` di kanal penalaran hingga `message.content = null` (terukur pada `openrouter/free` -> `nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free`).
  3. *Tag penalaran & teks pembungkus:* model keluarga Qwen3/*reasoning* dapat menyisipkan blok `<think>...</think>` atau pengantar singkat di luar objek JSON utama.
  4. *Bukti nilai RAG deterministik:* tanpa injeksi `VERIFIED_REGULATIONS`, kedua model aktif berhalusinasi menyetujui CV baru Juni 2026 memakai tarif 0,5%; dengan konteks `knowledge/regulations.json`, keduanya menjawab tepat sesuai `PP 20/2026`.
  5. *Kendala TLS CLI Windows lokal:* CLI PHP `8.5.5` Windows memiliki `curl.cainfo` kosong (`unable to get local issuer certificate`), sedangkan server produksi CloudLinux cPanel sudah menyertakan CA bundle sistem.
- **Keputusan Arsitektur (Ramping — Tanpa Circuit Breaker SQLite):**
  1. **Komposisi `FailoverLLMClient implements LLMClientInterface`:** Membungkus daftar terurut `OpenAICompatibleClient` secara *stateless* (tanpa tabel state/circuit-breaker di SQLite agar tidak menambah risiko *database lock* di shared hosting). Kontrak `LLMClientInterface` dan konfigurasi `v1.0.0` tetap dipertahankan penuh (*zero breaking change*).
  2. **Urutan Failover & Kontrak Konfigurasi (`config/secrets.php` / `.env`):**
     - *Tier 0 — Legacy Single-Provider Override (Opsional):* Bila `LLM_BASE_URL`, `LLM_API_KEY`, dan `LLM_MODEL` terisi, dieksekusi pertama (`provider: custom`) agar deployment `v1.0.0` tetap bekerja tanpa migrasi paksa.
     - *Tier 1 — Primary (Groq):* `GROQ_API_KEY`, `GROQ_MODEL` (default `qwen/qwen3.8-27b`), `GROQ_BASE_URL` (default `https://api.groq.com/openai/v1`), `GROQ_JSON_MODE` (default `true`), `connectTimeout = 4s`, `timeout = 8s`. Dipilih sebagai Primary karena latensi sub-1,5 detik dan akurasi pada konteks `PP 20/2026`.
     - *Tier 2 — Secondary (Google AI Studio Gemini OpenAI-Compatible):* `GEMINI_API_KEY`, `GEMINI_MODEL` (default `gemini-3.5-flash`), `GEMINI_BASE_URL` (default `https://generativelanguage.googleapis.com/v1beta/openai`), `GEMINI_JSON_MODE` (default `true`), `connectTimeout = 4s`, `timeout = 10s`. Kuat pada penalaran regulasi Indonesia & konsistensi bilingual ID/EN.
     - *Tier 3 — Tertiary (OpenRouter):* `OPENROUTER_API_KEY`, `OPENROUTER_MODEL` (default `openrouter/free`), `OPENROUTER_BASE_URL` (default `https://openrouter.ai/api/v1`), **`OPENROUTER_JSON_MODE` default `false`** (mencegah jebakan `message.content = null` pada model reasoning `:free`), wajib mengirim header identifikasi `HTTP-Referer: https://teknotama.com/teknotaxai/` dan `X-Title: TeknoTaxAI`, `connectTimeout = 4s`, `timeout = 10s`.
  3. **Hard Cumulative Wall-Clock Budget (`LLM_TOTAL_BUDGET_SECONDS`, default `18s`, clamp `8`–`20s`):**
     - Sebelum memanggil provider berikutnya, hitung sisa anggaran waktu `$remaining = floor($totalBudget - $elapsed)`.
     - Bila `$remaining < 4` detik, hentikan rantai segera (`budget_exhausted`) dan jatuh aman ke **`Deterministic Reference Mode`**.
     - Setiap percobaan meng-clamp timeout HTTP-nya ke `min($providerTimeout, $remaining)` sehingga total blokir proses PHP LSAPI selalu `< 20s` dan tidak menumpuk *Entry Processes* CloudLinux/LiteSpeed.
  4. **Real-LLM Response Hardening (`OpenAICompatibleClient`):**
     - Menambahkan `extractJsonString(string $raw)` (mempertahankan `stripMarkdownJsonFence()` untuk kompatibilitas balik): (a) hapus blok `<think>...</think>` beserta variasinya, (b) kupas pagar ```` ```json ... ``` ```` meski didahului/diikuti catatan teks, dan (c) bila `json_decode()` langsung gagal, ekstrak objek JSON `{...}` terluar secara *string-aware* (menghormati kutip ganda & karakter escape).
     - Menangani `message.content === null` atau string kosong sebagai `error_code: 'empty_llm_content'` yang memicu failover teratur.
     - Memetakan `HTTP 400` (`provider_bad_request`), `HTTP 429` (`provider_rate_limited`), `5xx`, dan *transport timeout* menjadi pemicu failover terukur.
     - Verifikasi sertifikat TLS (`CURLOPT_SSL_VERIFYPEER => true`, `CURLOPT_SSL_VERIFYHOST => 2`) **tidak pernah dimatikan**. Ditambahkan dukungan opsional `CURL_CA_BUNDLE` **khusus lingkungan lokal (`ttx_is_local_dev()`)** jika path file terverifikasi valid.
  5. **Verifier-Aware Failover & Akuntansi Token Kumulatif:**
     - Rancangan dikonfirmasi (`2026-12-15`) dan diimplementasikan lewat `FailoverLLMClient::chatJsonWithVerifier()`: bila Provider #1 mengembalikan HTTP 200 + JSON sintaktis valid namun **gagal Gate-1 `ResponseVerifier`** (misalnya mengarang ID pasal atau mengosongkan `cited_regulation_ids`) sementara sisa anggaran waktu `>= 4s`, rantai failover langsung mencoba Provider #2 sebelum beralih ke `Deterministic Reference Mode` — tetap menjaga `0%` sitasi palsu ke browser.
     - **Akuntansi FinOps Ketat:** `FailoverLLMClient` menjumlahkan `tokens_used` lintas **seluruh percobaan yang terjadi** (baik dari `usage.total_tokens` vendor maupun estimasi konservatif `ceil((prompt+reply)/3)`), lalu `api/chat.php` memotong selisihnya dari `daily_ai_usage` sehingga plafon `500.000 token/hari` tidak bisa bocor akibat percobaan ulang.
     - **Metadata & Telemetri Non-PII Aman:** Respons JSON `api/chat.php` hanya mengekspos label ringkas `provider_used` (`groq`/`gemini`/`openrouter`/`custom`/`null`) dan `attempts_count` (`int`), **tanpa pernah membocorkan** URL endpoint, API key, atau pesan error mentah vendor. `SqliteStore::recordTelemetry()` mencatat metrik agregat `chat_ai_<provider>` tanpa mengubah skema tabel SQLite `v1.0.0`.
  6. **Higiene Kunci API & Catatan Privasi UU PDP (`free-tier` vs `ZDR`):**
     - **Rotasi Wajib 3 Kunci API** sebelum ditulis ke `/public_html/teknotaxai/config/secrets.php` (karena tiga kunci uji sempat dibagikan via chat dan tangkapan layar pada fase perencanaan).
     - **Pengaman Biaya Vendor:** Pertahankan batas limit OpenRouter di `$0.000` (`openrouter/free`) dan tetapkan kuota penggunaan ketat pada konsol Groq & Google AI Studio.
     - **Kejujuran Tier Gratis vs Zero Data Retention (ZDR):** Walaupun `PiiMasker` menyensor NPWP/NIK/rekening/telepon/email/nama entitas sebelum panggilan API keluar dan server menyimpan `0%` teks chat, akun *free-tier* publik penyedia eksternal dapat memproses/mencatat prompt sesuai kebijakan penyedia. Upgrade ke tier berbayar **Zero Data Retention (ZDR)** direkomendasikan dan dicatat di `LEGAL_AND_SECURITY_CHECKLIST.md` saat memasuki skala komersial penuh.
- **Peta File Delta & Verifikasi `v1.1.0` (`[DIIMPLEMENTASIKAN]`):**
  - **File Baru (1):** `includes/Ai/FailoverLLMClient.php`.
  - **File Diubah (7):** `includes/Ai/OpenAICompatibleClient.php`, `includes/Ai/TaxChatService.php`, `api/chat.php`, `router.php` (memakai factory `FailoverLLMClient::fromSecrets()->isConfigured()` agar badge status `/planner/` sinkron dengan multi-provider), `config/secrets.example.php`, `.env.example`, serta pembaruan `modeBadge` pada `assets/js/planner.js` (memulihkan badge ke hijau saat giliran chat berikutnya kembali ke `grounded_ai`, tetap `0%` `innerHTML`).
  - **Uji & Dokumentasi (Excluded saat deploy):** `tests/run_tests.php` (matriks uji mock offline: Primary 429 -> Secondary 200; Primary `<think>` + teks + JSON -> 200; Primary `content=null` -> Secondary 200; Primary `HTTP 400` -> Secondary 200; Primary sitasi palsu -> Secondary sitasi valid -> 200; semua gagal atau budget `18s` habis -> Deterministic Reference Mode; penjumlahan token lintas percobaan; backward compatibility `LLM_API_KEY`), `tests/verify_http.php`, `README.md`, `LEGAL_AND_SECURITY_CHECKLIST.md`, dan `LOGS.md`.
  - **Delta Deployment Manifest `v1.1.0`:** Cukup `6–7` file PHP (+ `planner.js` bila disetujui), `0` migrasi SQLite, `0` perubahan `.htaccess`, dengan `config/secrets.php`, `teknotaxai/data/`, dan seluruh `*.md`/`tests/`/`scripts/` tetap dieksklusi.

### ADR-007: Post-Live QC Remediation — Guardrail/RAG Precision, Zero Enum Leakage, Bilingual Parity, & Shared-Hosting I/O Optimization (`v1.1.1`)
- **Konteks & Temuan Audit QC/QA Live (`2026-12-19` pada `https://teknotama.com/teknotaxai/` + Audit Kode Repo):**
  Pengujian langsung di produksi memastikan fondasi kalkulasi deterministik 6 modul, proteksi `0` `.innerHTML`, blokir `403` pada `config/` & `data/`, responsivitas `360x640`/`768x1024`/`1440x900` (`0` horizontal overflow), serta integrasi live AI Groq (`~1,45–2,46 dtk`) sudah berjalan baik. Namun audit jujur menemukan **4 kelompok celah nyata** yang wajib dibereskan agar kualitas setara produksi fintech kelas atas:
  1. **3 Celah Logika Backend & Retrieval:**
     - `AntiEvasionGuardrail.php` lolos (*bypass*) pada frasa umum Indonesia **`"faktur pajak fiktif"`** karena regex `fake_invoice` dan `DIRECT_COMMAND_PATTERN` hanya mencocokkan `faktur\s+fiktif` tanpa kata sisipan `pajak`, sehingga permintaan tetap memanggil LLM (`1.450 ms` & memakan token).
     - `LocalJsonRetriever.php` terlalu bocor pada pencarian aturan cabutan seperti **`"PP 23/2018"`** (`18/20` kartu cocok dan `UU-7-2021` mengungguli `PP 20/2026`) karena pencocokan substring `str_contains($bodies, "pp")` menyambar kata `"PPh"`/`"PPN"`/`"HPP"`, serta `SYNONYM_GROUPS` baris `41` mencampur `PP 23/2018` (UMKM) dengan `PMK 197/2013` (PKP) dan kata generik `'dicabut'`.
     - Status `pii_redacted: true` menempel (*sticky*) ke giliran chat berikutnya yang tidak punya PII karena `planner.js` menyimpan teks *mentah* user ke `chatHistory`, `TaxChatService` menggabungkan flag PII dari `history[]`, dan `#pln-pii-banner` tidak di-reset saat `pii_redacted === false`. Selain itu, pill sitasi chat hanya mencetak `regulation_id` tanpa `article` sehingga dua pasal `UU-36-2008` tampak kembar, serta model `27B` sempat selip menulis *"PPh Final 0,5% (Pasal 31E)"* di kalimat pembuka.
  2. **Kebocoran Kode Internal (`snake_case` Enum & Database Slug) ke UI Publik:**
     - `planner.js` belum memakai kamus label manusia (yang sebenarnya sudah ada di `simulators.js`), sehingga merender string mentah `umkm_final_0_5`, `corporate_ps17_31e`, `corporate_ps17_31e_optimized` di kartu badan usaha, `• entity_excluded_under_pp20_2026` di *Catatan Kelayakan*, serta `PKP: small_enterprise_optional_pkp` di ringkasan modal Konsultan Pajak (HITL).
     - Kartu `views/simulators/deductible-checker.php` dan footer kartu `views/regulasi.php` masih menampilkan ID slug internal database (`UU-36-2008-PS4-PS9-CV`, `PP-58-2023-PMK-168-2023`).
  3. **Kebocoran Lokalisasi (`ID` ↔ `EN`) & Friksi Tata Letak Komponen:**
     - Teks campuran lintas bahasa: `"Modul 1 & 2"` / `"Modul 3–5"` / `"Modul 6"` & `"Ps."` di `/en/` (`views/landing.php`, `views/layout.php`), `"Annual Omzet"` / `"Ps. 58"` / `'PKP Aktif'` di `/en/planner/`, serta `"18 items"` di halaman ID `/simulators/deductible-checker/` dan `'&ge; Rp4,8M'` / `'/bln'` / `'(Luxury)'` di `simulators.js`.
     - Friksi visual: `<select>` `Terdaftar` (`≥ 22 Apr 2026`) di Panel 1 `/planner/` dan `Pendirian Usaha` di `/simulators/badan-usaha/` terlipat 2 baris (`49px` vs `33px`); nominal `Rp 227.800.000` pada kartu 3-kolom `/simulators/umkm-vs-umum/` patah baris antara `Rp` dan angka; opsi panjang KLU terpotong lebar `<select>`; placeholder pencarian `/regulasi/` bertabrakan dengan badge `"20 aktif"`; tombol ke-3 Hero `"Telusuri Korpus Regulasi (20)"` kurang kontras; seluruh FAQ terbuka penuh sejak awal; dan dropdown desktop `"Simulator Pajak"` belum mendukung *hover* mouse.
  4. **Ketidakefisienan I/O Shared Hosting, Event Form Ganda, & Respons `.md` `404` vs `403`:**
     - `api/simulate.php` menjalankan **2 transaksi tulis SQLite terpisah** (`RateLimiter::consumeSimulateLimit()` + `SqliteStore::recordTelemetry()`) di mode `PRAGMA journal_mode = DELETE`, memicu 2 siklus buat/`fsync`/hapus file `.sqlite3-journal` per geseran input (berkontribusi pada lonjakan latensi `4.665 ms` saat I/O disk shared hosting padat).
     - `TaxCalculationEngine::runFullPlanner()` menghitung `umkm->calculate()` lalu `entityCompare->compare()` menghitung ulang skenario entitas yang sama.
     - Listener `input` + `change` pada `form` di `planner.js` dan `simulators.js` menembakkan request kembar yang saling membatalkan (`net::ERR_ABORTED`).
     - Akses ke `/teknotaxai/TAX_RULES_UPDATE_GUIDE.md` (file `.md` yang tidak diunggah ke produksi) terkena aturan trailing-slash `301` lalu merender `404.php` (`HTTP 404`), padahal seharusnya ditolak **`HTTP 403`** langsung oleh `mod_rewrite` tanpa memanggil PHP.

- **Keputusan Arsitektur & Rencana Perbaikan `v1.1.1` (4 Workstream Ramping — Tanpa Mengubah Struktur Utama):**
  1. **Workstream A — Presisi Guardrail, Retrieval `LocalJsonRetriever`, & State Chat Per-Turn:**
     - **`AntiEvasionGuardrail.php`:** Perluas `ACTION_PATTERNS['fake_invoice']` dan `DIRECT_COMMAND_PATTERN` untuk menangkap kata sisipan opsional `(?:\s+(?:pajak|ppn|masukan|keluaran|pembelian|penjualan|usaha|keuangan|tax|vat))?` (mis. `"faktur pajak fiktif"`, `"fake tax invoice"`), serta pisahkan pemetaan `pembukuan ganda` di `DIRECT_COMMAND_PATTERN` ke kategori `'double_books'`. Pertahankan syarat wajib `INTENT_PATTERN` agar pertanyaan edukatif seperti *"Apa sanksi faktur pajak fiktif?"* tetap lolos (`0` *over-refusal*).
     - **`LocalJsonRetriever.php`:**
       - Pisahkan grup sinonim aturan cabutan per topik (`PP 23/2018` hanya ke grup UMKM 0,5%; `PMK 197/2013` ke grup PKP terpisah tanpa kata generik `'dicabut'`/`'revoked'`).
       - Gunakan pencocokan batas kata (*word-boundary regex* `/(?<![a-z0-9])...(?![a-z0-9])/i`) untuk seluruh token pendek (`<= 4` karakter seperti `pp`, `uu`, `se`, `op`, `cv`, `pt`, `pkp`, `ppn`, `pph`, `umk`, `klu`, `ter`, `31e`, `20a`), dan larang token awalan jenis aturan (`uu`, `pp`, `pmk`, `per`, `se`, `ps`, `pasal`) menambah skor dari `$bodies` prosa bebas.
       - Tambahkan *Revoked Replacement Boost* (`+40` poin untuk ID aktif di `superseded_by` saat `findRevokedNotices($query)` cocok) serta ambang pemangkas *noise floor* (`score >= max(8, floor(topScore * 0.25))` saat `topScore >= 25`) sehingga pencarian `"PP 23/2018"` hanya mengembalikan regulasi aktif pengganti & terkait langsung dengan `PP 20/2026` di peringkat `#1`.
     - **`TaxChatService.php`, `api/chat.php`, & `assets/js/planner.js`:**
       - Laporkan `pii_redacted` dan `pii_categories` **khusus dari pesan giliran saat ini** (sementara `history[]` tetap disensor penuh di sisi server sebelum dikirim ke LLM), kembalikan `masked_message` agar `planner.js` menyimpan teks yang sudah tersensor ke `chatHistory` memori browser, dan sembunyikan `#pln-pii-banner` saat giliran baru tidak mengandung PII.
       - Tampilkan pill sitasi chat dalam format unik `regulation_id · article ↗` dengan deduplikasi berbasis `id` peraturan.
       - Tambahkan aturan eksplisit ke-7 pada `buildSystemPrompt()` (ID & EN) yang melarang pencampuran istilah `PPh Final UMKM 0,5% (PP 55/2022 jo. PP 20/2026, basis omzet bruto)` dengan `Fasilitas Pasal 31E UU PPh (diskon 50% tarif umum PPh Badan 22% berbasis PhKP)`.
  2. **Workstream B — Eliminasi 100% `snake_case` & Slug Internal di UI:**
     - Pusatkan helper kamus dwibahasa `TTX.regimeLabel(code)`, `TTX.translateWarning(code)`, `TTX.pkpStatusLabel(code)`, dan `TTX.entityLabel(code)` di `assets/js/app.js` agar dipakai bersama oleh `planner.js` dan `simulators.js` (melenyapkan `umkm_final_0_5`, `corporate_ps17_31e_optimized`, `entity_excluded_under_pp20_2026`, dan `small_enterprise_optional_pkp` dari seluruh tampilan & brief HITL).
     - Perkaya setiap item katalog di `DeductibleChecker.php` dengan field `citation_label` ramah manusia yang disusun dari `regulation_id + article` aktif di `regulations.json` (tetap mempertahankan `regulation_ids` untuk mesin/API), lalu tampilkan `citation_label` pada `views/simulators/deductible-checker.php` & `simulators.js`.
     - Ganti tampilan raw `doc['id']` di pojok kiri bawah kartu `views/regulasi.php` dan `assets/js/regulations.js` dengan label kategori peraturan yang terlokalisasi (simpan `id` di atribut `data-doc-id`).
  3. **Workstream C — Paritas Penuh Bilingual (`ID` ↔ `EN`) & Pemolesan Visual/Interaksi:**
     - Bersihkan seluruh string lintas bahasa di `views/landing.php`, `views/layout.php`, `views/planner.php`, `views/simulators/deductible-checker.php`, `assets/js/planner.js`, `assets/js/simulators.js`, serta `lang/{id,en}.php`.
     - Seragamkan tinggi `<select>` pendaftaran (`Terdaftar` di `views/planner.php` dan `Pendirian Usaha` di `views/simulators/badan-usaha.php`) agar tidak terlipat 2 baris; tampilkan info KLU terpilih secara utuh di bawah `<select id="umkm-klu">`; tambahkan `whitespace-nowrap` + ukuran responsif `text-xl xl:text-2xl` pada angka Rupiah utama kartu 3-kolom agar `Rp` tidak pernah patah baris; perbaiki ruang kanan input pencarian `views/regulasi.php` (`pr-28` + badge solid); tingkatkan kontras tombol ke-3 Hero `views/landing.php` dan setel **ketiga FAQ tertutup sejak awal** *(keputusan pengguna `2026-12-19`)*; serta aktifkan mode **Hybrid (*Hover* di mouse desktop + tetap *Click* di layar sentuh/keyboard)** (`120ms` delay khusus `matchMedia('(hover: hover) and (pointer: fine)')`) pada dropdown desktop di `assets/js/app.js`.
     - Kompilasi ulang `assets/css/app.min.css` (`npm run build:css`) agar seluruh kelas utilitas baru tersedia statis (`0%` CDN), dengan cache-buster hash otomatis dari `ttx_asset()`.
  4. **Workstream D — Optimasi I/O SQLite Shared Hosting, Dedup Hitung/Event, & Hardening `.htaccess` `403`:**
     - **Single-Transaction SQLite Write di `api/simulate.php`:** Setelah validasi `Same-Origin`, HMAC CSRF *stateless*, dan batas `16 KB` lulus, jalankan kalkulasi memori PHP (`~1–2 ms`) lalu eksekusi pengecekan `RateLimiter` (`120/menit/IP`) **dan** `telemetry_daily` dalam **1 transaksi `BEGIN IMMEDIATE ... COMMIT` tunggal** (`RateLimiter::consumeSimulateAndRecordTelemetry()`), memangkas siklus *lock* & `fsync` file journal SQLite hingga **50%** sambil menjaga `429` dan akurasi `latency_ms`.
     - **Dedup Kalkulasi `TaxCalculationEngine::runFullPlanner()`:** Teruskan skenario entitas aktif yang sudah dihitung ke `EntityComparisonCalculator::compare()` agar tidak menghitung ulang `UmkmVsGeneralCalculator` + `NppnCalculator` dua kali untuk input yang identik.
     - **Dedup Event Form JS (`planner.js` & `simulators.js`):** Batasi `input` (debounce `300ms`) hanya untuk input teks/angka/slider, batasi `change` (immediate) hanya untuk `<select>` & `checkbox`/`radio`, dan tambahkan penjaga `lastPayloadSig` agar perpindahan fokus tanpa perubahan angka tidak menembakkan request duplikat (`net::ERR_ABORTED`).
     - **Early `403` `mod_rewrite` di `.htaccess` & `scripts/dev-router.php`:** Pasang aturan blokir ekstensi/berkas sensitif (`*.md`, `*.log`, `*.sql`, `*.sqlite*`, `*.json`, `.env*`, `.htaccess`, `.gitignore`, `package*.json`, `tailwind.config.*`, dengan/tanpa trailing slash) **sebelum** aturan normalisasi trailing-slash sehingga URL seperti `/teknotaxai/TAX_RULES_UPDATE_GUIDE.md` langsung ditolak **HTTP `403 Forbidden`** oleh LiteSpeed tanpa masuk PHP (`sitemap.xml`, `/api/*.php`, dan `/assets/*` tetap `200 OK`).

- **Peta File Delta & Rencana Verifikasi `v1.1.1` (Dieksekusi HANYA setelah persetujuan coding):**
  - **File Produksi yang Akan Diperbarui (`19` berkas, `0` file baru, `0` migrasi skema SQLite):**
    1. `.htaccess`
    2. `api/chat.php`
    3. `api/simulate.php`
    4. `includes/Ai/TaxChatService.php`
    5. `includes/Engine/DeductibleChecker.php`
    6. `includes/Engine/EntityComparisonCalculator.php`
    7. `includes/Engine/TaxCalculationEngine.php`
    8. `includes/Rag/LocalJsonRetriever.php`
    9. `includes/Security/AntiEvasionGuardrail.php`
    10. `includes/Security/RateLimiter.php`
    11. `lang/id.php`
    12. `lang/en.php`
    13. `views/layout.php`
    14. `views/landing.php`
    15. `views/planner.php`
    16. `views/regulasi.php`
    17. `views/simulators/badan-usaha.php`
    18. `views/simulators/deductible-checker.php`
    19. `views/simulators/umkm-vs-umum.php`
    20. `assets/js/{app,planner,regulations,simulators}.js` (`4` file JS) & `assets/css/app.min.css` (`1` file CSS hasil build).
    *(Total maks `24` berkas produksi terisolasi di `/public_html/teknotaxai/`; `config/secrets.php` & `data/*` tidak disentuh).*
  - **File Dev, Skrip, & Uji Regresi (`[EXCLUDED_FILES]`):**
    - `src/css/input.css` (bila perlu penyesuaian kecil komponen), `scripts/dev-router.php`, `tests/run_tests.php` (asersi baru: `"faktur pajak fiktif"` terblokir `fake_invoice` + pertanyaan edukatif `"sanksi faktur pajak fiktif"` tetap lolos; pencarian `"PP 23/2018"` menempatkan `PP-55-2022-JO-PP-20-2026-UMKM` di `#1` dan `<= 5` hasil relevan; `pii_redacted` per-turn tidak bocor dari `history[]`; `citation_label` non-slug di `DeductibleChecker`; `consumeSimulateAndRecordTelemetry` 1-transaksi; bit-for-bit parity `runFullPlanner`), serta `tests/verify_http.php` (asersi `GET /teknotaxai/TAX_RULES_UPDATE_GUIDE.md -> 403` dan `0` string `snake_case` mentah di HTML SSR).

---

## 3. Spesifikasi 6 Modul Pajak Deterministik (Hukum Positif per Des 2026)

1. **Modul 1 — PPh Final UMKM 0,5% (`PP 55/2022` jo. `PP Nomor 20 Tahun 2026`, berlaku `22 April 2026`):**
   - Subjek berhak pasca `PP 20/2026` (`Pasal 57(1)`): **WP Orang Pribadi**, **Perseroan Perorangan (1 pendiri)**, dan **Koperasi**.
   - **Pasal 59 dihapus:** WP OP dan PT Perorangan berhak tanpa batas waktu tahunan sepanjang syarat omzet terpenuhi (`OP` tetap mendapat pembebasan bagian omzet sampai `Rp500.000.000/tahun` sesuai `Pasal 7(2a) UU HPP jo. PP 55/2022`). Koperasi dibatasi maks **4 Tahun Pajak** (`Pasal 57(2)f`).
   - **CV, Firma, PT Biasa, BUMDes:** Tidak berhak menggunakan 0,5% untuk pendirian baru sejak `22 April 2026`; entitas yang terdaftar sebelum `22 April 2026` mendapat masa transisi (`Pasal II angka 1 huruf e`: maks `4` tahun CV/Firma, `3` tahun PT sesuai kuota `PP 55/2022` yang tersisa).
   - **Pengecualian Pekerjaan Bebas & Kreator Konten (`Pasal 56(3)–(4)` & `Pasal 57(2)b`):** WP OP maupun **PT Perorangan** yang menyerahkan jasa sejenis pekerjaan bebas/keahlian khusus (termasuk influencer/selebgram/blogger/vlogger) dikecualikan dari 0,5%.
   - **Agregasi Omzet Keluarga & PT Perorangan (`Pasal 57(2)e` & `Pasal 58`):** Batas `Rp4,8 Miliar` menguji total akumulasi omzet usaha + pekerjaan bebas (termasuk yang final & luar negeri) milik wajib pajak, pasangan, anak belum dewasa, dan seluruh PT Perorangan yang didirikan.

2. **Modul 2 — NPPN Orang Pribadi (`Pasal 14 UU PPh` & `PER-17/PJ/2015` Lampiran I):**
   - Khusus WP OP dengan omzet `< Rp4,8 Miliar/tahun`.
   - Memuat **20 KLU populer terverifikasi** dari Lampiran I `PER-17/PJ/2015` across **3 zona wilayah** (*10 Ibu Kota Provinsi*, *Ibu Kota Provinsi Lainnya*, *Daerah Lainnya*) ditambah opsi input persentase NPPN manual.
   - `Neto = Omzet × %NPPN`; `PhKP = floor_1000(max(0, Neto - PTKP))`; dihitung dengan lapisan tarif progresif `Pasal 17 UU HPP` (`5%`, `15%`, `25%`, `30%`, `35%`).

3. **Modul 3 — PPh Badan Tarif Umum & Fasilitas `Pasal 31E` (`UU PPh`, `UU HPP`, `SE-02/PJ/2015`):**
   - *Guard* `Omzet <= 0` (anti pembagian nol) dan laba `<= 0` → pajak `Rp0`. `PhKP` dibulatkan ke bawah ribuan penuh.
   - `Omzet <= Rp4,8M`: `11% × PhKP`.
   - `Rp4,8M < Omzet <= Rp50M`: `(4,8M / Omzet) × PhKP` kena `11%`, sisanya kena `22%`.
   - `Omzet > Rp50M`: `22% × PhKP`.

4. **Modul 4 — PPh 21 Tahunan Direktur (`PMK 168/2023`) & Dividen `EAT` (`UU 6/2023 Ps. 4(3)f` jo. `PMK 18/2021`) + Constrained Optimizer:**
   - PPh 21 tahunan Masa Pajak Terakhir: `Gaji Bruto - Biaya Jabatan (5%, maks Rp6 juta/tahun) - Iuran Pensiun - PTKP`, dibulatkan ribuan penuh, dihitung dengan tarif progresif Pasal 17.
   - Mendukung 8 status dasar PTKP (`TK/0..K/3`) + flag gabungan usaha istri (`K/I/0 = Rp112,5jt` s.d. `K/I/3 = Rp126jt` sesuai `PMK 101/2016`: wajib pajak + kawin + istri digabung + tanggungan).
   - Dividen PT selalu dihitung dari **Laba Setelah Gaji & Setelah PPh Badan (`EAT`)**: `0%` jika diinvestasikan min. 3 tahun pajak di NKRI, atau `10% Final` (`Pasal 17(2c)`).
   - Jika PT masih memakai rezim Final 0,5% (PT Perorangan / PT transisi), gaji direktur **tidak** mengurangi pajak final 0,5% PT.
   - Optimizer melakukan pencarian berbasis input wajib **"Kebutuhan Kas Hidup Bulanan Minimum Direktur"** sehingga tidak pernah menyarankan gaji `Rp0` yang tidak realistis.

5. **Modul 5 — Komparasi Badan Usaha End-to-End (`OP` vs `CV` vs `PT Perorangan` vs `PT Biasa`):**
   - Menilai kewajiban `PT Perorangan` konversi ke PT biasa bila omzet `> Rp15 Miliar` (batas Usaha Kecil `PP 7/2021` jo. `PP 8/2021`).
   - Pada `CV`: gaji sekutu **non-deductible** (`Pasal 9(1)j`), namun *prive* / bagian laba anggota CV **bukan objek PPh (`0%`) tanpa syarat kunci investasi 3 tahun** (`Pasal 4(3)i`).

6. **Modul 6 — Ambang PKP/PPN & Katalog Biaya *Deductible vs Non-Deductible*:**
   - Kewajiban pelaporan PKP (`PMK 164/2023 Pasal 17` aktif berdampingan dengan `PMK 81/2024 Pasal 60`): apabila omzet melebihi `Rp4,8 Miliar`, wajib melapor paling lambat **akhir tahun buku** dan mulai memungut PPN awal tahun buku berikutnya.
   - Tarif PPN per `PMK 131/2024`: `12% × DPP Nilai Lain 11/12` (efektif `11%`) untuk barang/jasa non-mewah, `12%` untuk barang mewah.
   - Katalog biaya mencakup aturan natura (`PMK 66/2023`), Daftar Nominatif *entertainment* (`SE-27/PJ.22/1986`), gaji sekutu CV vs direktur PT, serta larangan biaya suap/gratifikasi (`Pasal 20A PP 20/2026`).

---

## 4. Rencana Eksekusi Bertahap (3 Fase dengan Checkpoint)

- **Fase 1 — Core Engine, Korpus Hukum Terverifikasi, Storage/RateLimiter, Guardrails, & CLI Tests (`[DIIMPLEMENTASIKAN]`):**
  Dokumentasi (`IMPLEMENTATION_PLAN.md`, `LOGS.md`, `README.md`), config (`app.php`, `tax_rates_id.php`, `cloudflare_ips.php`, `.env.example`, `secrets.example.php`), `SqliteStore`, `ClientIpResolver`, `CsrfGuard`, `RateLimiter`, `PiiMasker`, `AntiEvasionGuardrail`, 8 kelas `TaxCalculationEngine`, `knowledge/regulations.json` + `deductible_items.json` + `supabase_schema.sql`, `LocalJsonRetriever`, skrip `check-php83-compat.php` + `validate-knowledge.php`, dan `tests/run_tests.php` + `tax_test_vectors.json`.
- **Fase 2 — Front Controller Bilingual, Tailwind UI Fintech, Simulators, & Cetak PDF (`[DIIMPLEMENTASIKAN]`):**
  `.htaccess` selaras `teknotools`, router 16 URL bilingual + 301 alias EN + trailing-slash normalization, Tailwind build (`assets/css/app.min.css`), halaman `/`, `/simulators/*`, `/regulasi`, `/privacy-disclaimer`, `404`, `sitemap.xml`, `api/csrf.php`, `api/simulate.php` (`AbortController` + `300ms` debounce + `RateLimiter`), `api/regulations.php`, serta layout cetak `@media print` + tombol Salin Ringkasan.
- **Fase 3 — Workspace `/planner` 3-Panel, LLM Integration, Audit Akhir, & Deployment Manifest (`[DIIMPLEMENTASIKAN]`):**
  `OpenAICompatibleClient` (cURL `5s`/`20s`, strip ```` ```json ````, fallback estimasi token konservatif), `ResponseVerifier` (JSON Schema + Citation Whitelist), `TaxChatService` (PII Masking + Anti-Evasion + `Deterministic Reference Mode`), `TurnstileVerifier`, `api/chat.php` (clamp `history[]` maks 6 giliran), `api/consultation.php` (`503 webhook_not_configured` + anti-SSRF), `views/planner.php` & `assets/js/planner.js` (0% `innerHTML` anti-XSS, Two-Mode HITL modal tanpa dummy), promosi `/planner/` & `/en/planner/` ke `index, follow` + `sitemap.xml` 16 URL, `tests/verify_http.php`, `TAX_RULES_UPDATE_GUIDE.md`, `LEGAL_AND_SECURITY_CHECKLIST.md`, dan `docs/deploy-ftp.example.yml`.
- **Fase 4 (`v1.1.0`) — Failover LLM 3-Provider & Hardening Respons Nyata (`[DIIMPLEMENTASIKAN]`):**
  Sesuai `ADR-006`: `FailoverLLMClient` *stateless* (`Groq -> Gemini -> OpenRouter`, legacy Tier 0 opsional, total wall-clock budget `<= 18s`), hardening parser `<think>` + balanced JSON + `content=null` + `supports_json_mode` + header OpenRouter + `CURL_CA_BUNDLE` lokal dev, *verifier-aware failover*, akumulasi token kumulatif lintas percobaan, telemetri `provider_used` non-PII, sinkronisasi `router.php`, `secrets.example.php`/`.env.example`, & `planner.js`, matriks uji mock offline di `tests/run_tests.php`, serta Delta Deployment Manifest (`7` berkas produksi).
- **Fase 5 (`v1.1.1`) — Post-Live QC Remediation: Guardrail/RAG Precision, Zero Enum Leakage, Bilingual Parity, & SQLite I/O Optimization (`[DIIMPLEMENTASIKAN]`):**
  Sesuai `ADR-007`: penutupan celah `"faktur pajak fiktif"` di `AntiEvasionGuardrail`, *word-boundary scoring* + pemisahan sinonim + *replacement boost* di `LocalJsonRetriever`, isolasi `pii_redacted` per-giliran + `masked_message` history + deduplikasi pill sitasi `regulation_id · article` + aturan terminologi `0,5% vs Ps. 31E`, eliminasi `100%` raw `snake_case`/slug ID di `/planner/` & `/simulators/` & `/regulasi/`, paritas penuh i18n `ID`/`EN` + perbaikan layout `<select>`/nominal Rupiah/hover dropdown/FAQ/CTA, penggabungan transaksi tulis SQLite tunggal di `api/simulate.php` + dedup hitung `runFullPlanner()` + dedup event form JS, serta blokir langsung `HTTP 403` untuk `*.md`/berkas sensitif di `.htaccess`.
- **Fase 5.1 (`v1.1.2`) — PTKP Grounding & Targeted Consistency Guard (`[DIIMPLEMENTASIKAN]`):**
  Pengayaan definisi `TK`/`K`/`K/I` + tabel 12 kode resmi pada `PMK-101-2016` (`knowledge/regulations.json`), injeksi kondisional `OFFICIAL_PTKP_TABLE_JSON` & Aturan #8 dari `config/tax_rates_id.php` (`includes/Ai/TaxChatService.php`), serta penjaga konsistensi PTKP terarah (Rule A *code-to-amount*, Rule B *acronym inversion*, Rule C *single-code total PTKP*) di `includes/Ai/ResponseVerifier.php` yang otomatis memicu *verifier-triggered failover* (`Groq -> Gemini -> OpenRouter -> Deterministic Reference Mode`).
- **Fase 5.2 (`v1.1.3`) — Stabilitas Failover, Log Diagnostik Non-PII, & Retry UX (`[DIIMPLEMENTASIKAN]`):**
  Kenaikan default `GROQ_TIMEOUT_SECONDS` (`8s` → `11s`) dan `max_llm_output_tokens` (`1000` → `1400`), pencatatan `error_log` non-PII per-tier di `FailoverLLMClient.php` (`tier`, `provider`, `error`, `http`, `ms`, `detail` tersanitasi tanpa teks chat/API key), tombol *"Coba Lagi dengan AI"* / *"Retry with AI"* pada bubble *fallback* transien di `planner.js` (`0` `.innerHTML`), serta penyimpanan `chatHistory` khusus respons `grounded_ai`.
- **Fase 6 (`v1.2.0`) — Mode Riset & Validasi Pra-Komersial: Saklar `noindex`, Kuota Preview `5/hari` + Anti-Bot, & Highlight 2 Dossier PDF Verifikasi (`[DIIMPLEMENTASIKAN]`):**
  Saklar `'seo_public_indexing' => false` (`MetaBuilder`, `router.php`, & header global `X-Robots-Tag: noindex, nofollow, noarchive` di `.htaccess` mencakup HTML/XML/PDF), pembatasan kuota preview gratis **`5 chat/hari` per IP** (`ai_per_day_per_ip = 5`, `ai_per_hour_per_ip = 5`, `chat_per_minute = 3` terpisah dari kalkulator, `ai_global_daily_requests = 80`, `chat_min_age_seconds = 3`), *server-side honeypot* (`website_hp`), `window.turnstile.reset()` multi-turn, indikator sisa kuota `5 / 5` + kartu *Freemium Gate* di `/planner/`, generator `scripts/build-validation-pdfs.php` untuk 2 PDF verifikasi A4 di `assets/docs/`, serta *Highlighted Verifier Top Bar* + *PDF Spotlight Cards* di `/` dan `/privacy-disclaimer/`.

---

## 5. Backlog Remediasi Audit IEEE 1028 (`IEEE-1028-SAR-TKT-2026-001` — Zona E `/teknotaxai/`)

> **Diverifikasi terhadap `HEAD @ f251556` (`v1.2.0`, 2 Januari 2027):** `/teknotaxai/` meraih skor tertinggi pada audit (`92,90/100`, *Gold-Standard Reference Architecture*, `0` temuan P0). Bagian ini memandu AI Agent spesialis `/teknotaxai/` untuk menuntaskan sisa item hardening teknis & gate komersialisasi tanpa menyentuh zona lain atau `/games/`.

### 5.1 Daftar Issue Audit Zona E & Spesifikasi Tindak Lanjut

| ID & Level | Status di `f251556` | Lokasi Kode & Konteks | Spesifikasi Tindak Lanjut untuk AI Agent Zona E |
| :--- | :--- | :--- | :--- |
| **MIN-09 [P2 Minor — Sisi Zona E]** | **BELUM TERFIX** | `teknotaxai/api/chat.php` baris `49`, `teknotaxai/api/consultation.php` baris `32`, dan `teknotaxai/api/simulate.php` baris `42`: ketiganya memanggil `(string) file_get_contents('php://input')` penuh ke memori PHP terlebih dahulu sebelum mengecek `strlen($rawBody) > $maxBytes`. | Perkuat ketiganya agar membatasi pembacaan langsung di level stream C: gunakan `(string) file_get_contents('php://input', false, null, 0, $maxBytes + 1)` menggunakan batas `$maxBytes` konfigurasi masing-masing endpoint (`max_chat_payload_bytes` / `max_simulate_payload_bytes` / `16384`), sehingga payload raksasa dipotong seketika tanpa menguras memori worker PHP `ea-php83`, lalu tetap kembalikan HTTP `413` bila `strlen($rawBody) > $maxBytes`. |
| **MAJ-10 [P1 High — Gate Pajak BKP]** | **TERMITIGASI DI `v1.2.0`** *(Menunggu `CFM-05`)* | `teknotaxai/knowledge/regulations.json` baris `219`: aturan baru `PP Nomor 20 Tahun 2026` masih memuat catatan `[NEEDS_TAX_EXPERT_VERIFICATION]` terkait aturan pelaksana PMK turunan dan sign-off yuridis Konsultan Pajak Bersertifikat (BKP). *(Catatan: isu CDN Tailwind/Lucide pada `MAJ-10` berada di Zona A Root, sedangkan `/teknotaxai/` sudah 0% CDN).* | Pada `v1.2.0` (`ab03a6d`), risiko eksposur publik telah dimitigasi penuh melalui penguncian global `noindex, nofollow, noarchive` (`'seo_public_indexing' => false`) serta penerbitan `assets/docs/TeknoTaxAI-PDF2-Dossier-Validasi-Pajak-BKP-Coretax.pdf` (12 halaman + lembar pengesahan BKP SIKoP). **Jangan menghapus tag `[NEEDS_TAX_EXPERT_VERIFICATION]` atau mengubah `'seo_public_indexing' => true` secara sepihak** sebelum user mengonfirmasi lembar pengesahan BKP telah ditandatangani (`CFM-05`). |
| **MIN-05 [P2 Minor — Gate Go-Live]** | **DITAHAN SENGAJA** | Pendaftaran `Sitemap: https://teknotama.com/teknotaxai/sitemap.xml` di `../robots.txt` dan tautan navigasi di menu `Lainnya` Company Profile. | Setelah `CFM-05` selesai dan user memerintahkan *Go-Live Publik*: (1) ubah `'seo_public_indexing' => true` dan sesuaikan `'show_validation_docs'` di `config/app.php`, (2) cabut header global `X-Robots-Tag: noindex` halaman publik di `teknotaxai/.htaccess` (tetap pertahankan `noindex` pada `/api/*` & `404.php`), (3) jalankan `php scripts/audit-seo.php` untuk memastikan 16 URL kembali `index, follow`, lalu koordinasikan pendaftaran `robots.txt` & menu `Lainnya` dengan AI Agent Zona A (`/`). |

### 5.2 Gate Verifikasi Wajib Setelah Remediasi Zona E
1. Jalankan `php scripts/check-php83-compat.php` (100% lulus `php -l` & `0` fitur PHP `8.4`/`8.5`), `php scripts/validate-knowledge.php`, dan `node --check` pada keempat file `assets/js/*.js`.
2. Jalankan `php -d extension=pdo_sqlite -d extension=sqlite3 scripts/audit-seo.php`, `php -d extension=pdo_sqlite -d extension=sqlite3 tests/run_tests.php` (`671+` asersi `100% PASS`), serta `tests/verify_http.php`.
3. Pastikan `teknotaxai/data/` hanya menyisakan `.gitkeep` (tanpa file `.sqlite3` atau `.app_key` lokal di `git status`) dan catat pembaruan di `teknotaxai/LOGS.md`.
