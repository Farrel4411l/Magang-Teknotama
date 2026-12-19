# IMPLEMENTATION_PLAN.md — Master Blueprint & ADRs (`teknotaxai/`)

> **Target Produksi:** `https://teknotama.com/teknotaxai/` (`/public_html/teknotaxai/`)
> **Entitas Pengelola:** PT Teknotama Prakarsa Mulia
> **Versi Implementasi:** `v1.1.0` (Fase 1–4 selesai `2026-12-15`, siap audit & Delta Deployment Manifest ke Ops Agent; `v1.0.0` live di `b76bc0e`)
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
