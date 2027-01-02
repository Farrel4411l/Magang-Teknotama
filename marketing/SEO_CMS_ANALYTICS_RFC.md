# RFC Arsitektur & Riset Industri (`v9.0–v9.2` Live + Blueprint `v10.0` `TeknoAnalyticSystem`): Multi-Portal SEO Governance CMS, Smart Trend/CTR Copilot, Unified Analytics Hub, Decision Intelligence & Sovereign First-Party Analytics Engine

**Proyek:** Ekosistem `teknotama.com` (`/`, `/marketing/`, `/games/`, `/teknotools/`, `/teknoresearch/`, `/teknotaxai/`)  
**Perusahaan:** PT Teknotama Prakarsa Mulia  
**Status Dokumen:** `v9.0–v9.2.1 LIVE` &bull; **`v10.0 TeknoAnalyticSystem (TAS) — IMPLEMENTED & TERVERIFIKASI LOKAL (Siap Commit & Deploy FTPS)`**  
**Tanggal Penyusunan:** 25 Desember 2026 (Diperbarui: 2 Januari 2027 — Implementasi & Verifikasi Penuh `v10.0` `TeknoAnalyticSystem`)  
**Dokumen Terkait:** [README.md](./README.md) &bull; [IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md) &bull; [DESIGN.md](./DESIGN.md) &bull; [SECURITY.md](./SECURITY.md) &bull; [LOGS.md](./LOGS.md) &bull; [../AGENTS.md](../AGENTS.md)

> [!IMPORTANT]
> Dokumen ini disusun sebagai bahan kajian teknis, evaluasi strategis, dan pertanggungjawaban akademik/profesional program magang sebelum satu baris kode pun ditulis. Tujuannya adalah memastikan visi ekspansi yang diajukan Mentor Magang menghasilkan **kenaikan trafik organik nyata**, **isolasi data antar-divisi yang aman**, dan **stabilitas penuh di infrastruktur shared hosting cPanel (`baciro.idweb.host`)** — tanpa merusak reputasi domain B2B `teknotama.com` di mata algoritma Google.

---

## Daftar Isi
1. [Ringkasan Eksekutif & Evaluasi Jujur atas 4 Visi Mentor](#1-ringkasan-eksekutif--evaluasi-jujur-atas-4-visi-mentor)
2. [Riset Industri & Benchmark Kompetitor Unggulan](#2-riset-industri--benchmark-kompetitor-unggulan)
3. [Audit Realitas Infrastruktur `teknotama.com` (6 Zona Heterogen & Batasan Server)](#3-audit-realitas-infrastruktur-teknotamacom-6-zona-heterogen--batasan-server)
4. [Rancangan Pilar 1 — Guardrailed Multi-Portal SEO CMS (Bukan Raw HTML Editor)](#4-rancangan-pilar-1--guardrailed-multi-portal-seo-cms-bukan-raw-html-editor)
5. [Rancangan Pilar 2 — Smart SEO & Trend Automation (Mengapa Full-Auto Meta Mutation Berbahaya & Solusi Industri)](#5-rancangan-pilar-2--smart-seo--trend-automation-mengapa-full-auto-meta-mutation-berbahaya--solusi-industri)
6. [Rancangan Pilar 3 — Unified Multi-Portal Analytics Engine (Setara/Melampaui GA4 untuk Bisnis di Shared Hosting)](#6-rancangan-pilar-3--unified-multi-portal-analytics-engine-setaramelampaui-ga4-untuk-bisnis-di-shared-hosting)
7. [Rancangan Pilar 4 — Transformasi `/marketing/`, Pemisahan Workspace UI/UX, & Matriks RBAC 2-Dimensi (`Role × Label`)](#7-rancangan-pilar-4--transformasi-marketing-pemisahan-workspace-uiux--matriks-rbac-2-dimensi-role--label)
8. [Analisis Keamanan AppSec Baru & Kontrak Anti-Regresi (`v1.0–v8.1` Utuh)](#8-analisis-keamanan-appsec-baru--kontrak-anti-regresi-v10v81-utuh)
9. [Peta Jalan Implementasi Bertahap & Status Keputusan Arsitektur](#9-peta-jalan-implementasi-bertahap--status-keputusan-arsitektur)
10. [Blueprint Implementasi Teknis Menyeluruh (`Fase 9A → 9B → 9C → 9D`)](#10-blueprint-implementasi-teknis-menyeluruh-fase-9a--9b--9c--9d)
11. [Ringkasan Implementasi, Inventaris File & Hasil Verifikasi (`v9.0`–`v9.0.2`)](#11-ringkasan-implementasi-inventaris-file--hasil-verifikasi-v90--25-des-2026)
12. [Blueprint Arsitektur `v9.1` — Augmented Analytics & Decision Intelligence Engine (*Automated Data Analyst & Data Scientist*)](#12-blueprint-arsitektur-v91--augmented-analytics--decision-intelligence-engine-automated-data-analyst--data-scientist)
13. [Blueprint Arsitektur & Spesifikasi Matematika `v10.0` — `TeknoAnalyticSystem` (`TAS`) (*Sovereign First-Party Analytics Engine + Side-by-Side GA4 Benchmark*)](#13-blueprint-arsitektur--spesifikasi-matematika-v100--teknoanalyticsystem-tas-sovereign-first-party-analytics-engine--side-by-side-ga4-benchmark)

---

## 1. Ringkasan Eksekutif & Evaluasi Jujur atas 4 Visi Mentor

Mentor magang mengusulkan perluasan portal `/marketing/` menjadi:
1. **Dashboard Lintas Subfolder Berbasis Label User** (mis. user berlabel `teknogame` hanya melihat `/games/`, sedangkan CEO Pak Bram melihat seluruh ekosistem).
2. **SEO Tag & Attribute CMS** untuk memantau, mengubah, menambah, atau menghapus atribut SEO kapan saja.
3. **SEO Trend Automation** yang mendeteksi topik/tren populer di Google lalu menyesuaikan atribut SEO website tanpa menghilangkan esensi utamanya.
4. **Mesin Pengambilan, Pemrosesan, & Visualisasi Data Analitik** yang minimal setara dengan Google Analytics (GA4).

Secara strategis, **arah besar visi mentor untuk membangun *Centralized Growth & SEO Command Center* bagi seluruh produk digital PT Teknotama adalah langkah korporat yang sangat bernilai**. Namun, jika ke-4 fitur tersebut dieksekusi secara harfiah/naif tanpa penyesuaian arsitektur terhadap cara kerja algoritma Google modern (2024–2026) dan batasan keras shared hosting cPanel, terdapat **4 jebakan fatal** yang justru dapat menjatuhkan ranking SEO atau menumbangkan server live.

Berikut evaluasi objektif per pilar:

| Pilar Usulan Mentor | Vonis Evaluasi Teknis & Bisnis | Risiko Fatal Bila Dibangun Naif | Rekomendasi Best-Practice Industri |
| :--- | :--- | :--- | :--- |
| **1. Multi-Subfolder Dashboard + Label User (`teknogame`, dll. vs CEO)** | **SANGAT TEPAT (95% Siap Adopsi)** | Jika menu SEO & Analytics 5 produk langsung dicampur ke sidebar 5-menu CRM Sales B2B, staf sales lapangan kembali bingung (*overengineering*) dan tim produk luar bisa tak sengaja melihat data harga/klien B2B rahasia. | Terapkan **Workspace Switcher** (`Workspace CRM B2B` vs `Workspace SEO & Analytics Hub`) dengan **RBAC 2-Dimensi (`Role × Property Scope Labels`)** yang difilter ketat di sisi server PHP (`HTTP 403` lintas label). |
| **2. SEO CMS ("ubah/tambah/hapus tag SEO sesuka hati")** | **TEPAT DENGAN GUARDRAIL KETAT (Berbahaya Bila Bebas Tanpa Kunci)** | (a) User non-teknis menghapus `canonical`, GTM, verifikasi GSC, tag Google Scholar `citation_*`, atau menyetel `noindex` pada halaman utama; (b) Editan langsung ke HTML `/games/` **terhapus habis setiap jam `00:00 WIB`** oleh CI `sync-games.yml` (`rsync --delete`) atau memicu *React 19 Hydration Error*; (c) Fokus salah pada `<meta name="keywords">` (diabaikan Google sejak 2009). | Bangun **Structured SEO Override Registry + Immutable System Locks + Audit Rollback**. Kunci tag infrastruktur (`GTM`, GSC, AdSense, `hreflang`), validasi panjang piksel/karakter & JSON-LD `@graph`, serta gunakan **Zona Adapter** khusus per arsitektur subfolder. |
| **3. Automation SEO Mengikuti Tren Google Secara Otomatis** | **PERLU DILURUSKAN SECARA KRITIS (Jangan Full-Auto Meta Rewriting!)** | Google me-rewrite **>60–70% `<title>`** yang tidak cocok dengan `<h1>` & isi paragraf halaman. Mengubah `<title>`/`<meta>` halaman jasa B2B atau pajak mengikuti tren viral yang tak dibahas di isi halaman memicu *pogo-sticking* (bounce cepat), *keyword cannibalization*, hilangnya *topical authority*, hingga penalti *Manipulative Metadata / Spam Policy*. | Ganti *blind auto-mutation* dengan **2 Mesin Industri Terbukti**: **(A) GSC "Striking Distance" CTR Copilot (*Human-in-the-Loop* + Uji Dampak 14 Hari)** & **(B) Trend-to-Content / FAQ Pipeline** (tren Google dipakai membuat FAQ/artikel/studi baru yang relevan, bukan merusak meta halaman inti). |
| **4. Mesin Analitik "Minimal Setara Google Analytics" dari Nol** | **AMBISI DASHBOARD TEPAT, TAPI JANGAN BUAT RAW HIT TRACKER MURNI DI CPANEL** | (a) Menembak PHP + JSON/SQLite di setiap pageview `/games/` & `/teknotools/` akan menghabiskan *CloudLinux Entry Processes* & I/O cPanel (`HTTP 503`); (b) Tracker buatan sendiri **mustahil** mengetahui data *pra-klik* di Google (Impressions, Ranking Posisi 1–100, Kata Kunci Pencarian Google, CTR SERP). | Gunakan **Hybrid Medallion Analytics Warehouse** (`PDO SQLite3 Rollup` zero-cPanel atau `MySQL cPanel`): satukan **GSC API (Pra-Klik SEO)** + **GA4 Data API (Pasca-Klik Perilaku)** + **First-Party Business Conversion Counter** (kebal AdBlocker). Hasilnya lebih tajam bagi bisnis daripada UI GA4 standar dengan beban CPU server ~0%. |

---

## 2. Riset Industri & Benchmark Kompetitor Unggulan

Untuk memastikan sistem yang dibangun PT Teknotama setara standar industri, berikut hasil bedah arsitektur dari platform unggulan global di tiga ranah terkait:

### 2.1 Ranah SEO CMS & Metadata Governance
| Platform Unggulan | Apa yang Mereka Lakukan (Best Practice) | Apa yang Sengaja MEREKA LARANG / CEGAH | Pelajaran Langsung untuk `teknotama.com` |
| :--- | :--- | :--- | :--- |
| **Rank Math Pro & Yoast SEO Enterprise** | Menyediakan form terstruktur (`Title`, `Meta Description`, `Canonical`, `Robots`, `Social OG`, `Schema @graph Builder`), *SERP Pixel Preview* (`580px` judul, `920px` deskripsi), skor keselarasan Keyword antara `<title>` ↔ `<h1>` ↔ paragraf pembuka, dan pembaruan `sitemap.xml` otomatis. | Tidak membiarkan editor konten mengedit blok `<head>` mentah tempat kode GTM, verifikasi domain, atau script core berada; memberi peringatan keras bila user mencentang `noindex` pada halaman utama. | Gunakan **Form Atribut Terstruktur + SERP Preview + Guardrail Skor Keselarasan `<h1>`**, bukan editor HTML `<head>` bebas yang rawan merusak tag sistem atau membuka celah *Stored XSS*. |
| **HubSpot Content Hub & Webflow Enterprise SEO** | Menyimpan metadata dalam *versioned database* lengkap dengan *Approval Workflow* (Draft → Approved → Published), *Audit Log* siapa mengubah tag apa dan kapan, serta *1-Click Restore*. | Mencegah publikasi JSON-LD Schema yang rusak sintaksnya (validasi struktur sebelum tayang ke publik). | Wajib ada **Riwayat Versi SEO (`seo_revisions`) & Tombol `Kembalikan Versi Sebelumnya`** agar kesalahan staf/anak magang bisa dipulihkan dalam 3 detik. |

### 2.2 Ranah SEO Automation, Trend & CTR Optimization
| Platform Unggulan | Mekanisme Otomasi yang Terbukti Menaikkan Trafik | Mengapa Mereka TIDAK Mengubah Meta Tag Secara Buta Mengikuti Tren |
| :--- | :--- | :--- |
| **SEOTesting.com & SearchPilot** *(Standar Emas Enterprise SEO Testing)* | Menarik data **Google Search Console API** otomatis setiap hari untuk mencari halaman **"Striking Distance"** (ranking posisi `4–20`, *Impressions* tinggi, *CTR* di bawah rata-rata kurva posisi). Saat tim mengubah `<title>`/`<meta description>`, sistem mengunci **Annotation Timestamp** dan membandingkan otomatis metrik `14 hari sebelum vs 14 hari sesudah` (`Clicks`, `Impressions`, `CTR`, `Position`). Jika hasil negatif, sistem memberi sinyal *Revert*. | Pengujian ribuan eksperimen SearchPilot membuktikan bahwa bahkan perubahan `<title>` yang tampak bagus bagi manusia bisa **menurunkan trafik organik 10–25%** jika melenceng dari *search intent* Google. Karena itu setiap perubahan wajib terukur dan dapat di-*rollback*, bukan ditimpa robot setiap hari. |
| **SurferSEO, Clearscope & Semrush** | Memantau *Rising Queries* & perubahan SERP kompetitor (*Content Decay* & *Trend Detection*). Saat tren baru muncul di topik sejenis, sistem membuat **Content / FAQ Brief** (sub-topik baru apa yang perlu ditambahkan ke body halaman atau dijadikan artikel pendukung baru) agar `<title>`, `<h1>`, dan *body content* tetap koheren 100%. | Dokumentasi *Google Search Central (Title Links)* menegaskan bahwa `<h1>` dan isi halaman adalah sinyal utama Google dalam menentukan judul SERP. Mengubah `<title>` mengikuti tren tanpa memperbarui isi halaman hanya membuat Google **me-rewrite/mengabaikan `<title>` tersebut**. |

### 2.3 Ranah Web Analytics & Multi-Property RBAC
| Platform Analytics | Arsitektur Mesin Data | Kecocokan di Shared Hosting cPanel (`idwebhost`) | Kemampuan Data SEO Pra-Klik (Ranking & Keyword Google) |
| :--- | :--- | :--- | :--- |
| **Google Analytics 4 (GA4) + GSC** | Jaringan edge global Google + BigTable; gratis, bot-filtering IAB bawaan, *session/engagement* presisi, serta memiliki **GA4 Data API (`runReport`)** & **GSC API (`searchanalytics.query`)** gratis. | **100% Cocok** (beban pengumpulan hit ditanggung server Google; server cPanel cukup menarik ringkasan API secara berkala). | **Lengkap 100%** (via integrasi GSC API: *Impressions*, *Clicks*, *CTR*, *Avg Position*, *Top Queries*). |
| **Plausible / Umami / PostHog** | Modern, cepat, UI sangat bersih, bebas cookie banner; namun berbasis **ClickHouse / PostgreSQL + Node.js/Go/Rust daemon**. | **0% (Tidak Bisa Dijalankan)** di shared hosting cPanel karena tidak mendukung daemon Node/Go/ClickHouse persisten. | Tidak ada kecuali tetap disambungkan ke **GSC API**. |
| **Matomo On-Premise** | Satu-satunya kompetitor setara GA berbasis **PHP + MySQL/MariaDB** dengan cron archiving. | **Bisa jalan terbatas di MySQL cPanel**, tetapi pada lonjakan trafik `/games/` berisiko membebani CPU/IOPS shared hosting & tetap terblokir AdBlocker jika memakai nama standar `matomo.js`. | Terbatas (keyword organik tersembunyi oleh HTTPS kecuali diintegrasikan lagi ke **GSC API**). |
| **Rekomendasi Hibrida Teknotama (`GSC API + GA4 Data API + 1st-Party Rollup`)** | Menggabungkan *Pre-Click GSC* + *Post-Click GA4* + *Server-Side Business Conversion Rollup* ke tabel ringkasan harian lokal (`SQLite3`/`MySQL`). | **100% Optimal untuk cPanel** (hampir `0` beban CPU pada pengunjung publik, kebal AdBlocker untuk metrik konversi bisnis, dan tidak butuh VPS). | **Lengkap End-to-End** (`Tayang SERP → Klik → Sesi Aktif → Konversi BOQ/Lead/Tool/Game/Paper`). |

---

## 3. Audit Realitas Infrastruktur `teknotama.com` (6 Zona Heterogen & Batasan Server)

Sebelum merancang CMS dan Analytics lintas subfolder, kita wajib memetakan fakta teknis aktual di repository `Magang-Teknotama` (`HEAD 07572ec`) dan server produksi `baciro.idweb.host`:

### 3.1 Peta Arsitektur SEO & Tracking Saat Ini di 6 Zona `teknotama.com`
| Label Scope (`property_id`) | Path Produksi | Mesin Render & Cara Kerja SEO Saat Ini | Tag Analitik Aktif Saat Ini | Tantangan Khusus Integrasi SEO CMS |
| :--- | :--- | :--- | :--- | :--- |
| `company_profile` | `/` (10 halaman B2B) | **Static HTML5** (`index.html`, `tentang.html`, `kontak.html`, `kalkulator-boq-it.html`, 6 `jasa-*.html`) + `i18n.js` (`i18n-title-en`) + `teknotama_api.php` (kompatibel PHP `7.2.34`!). | `GTM-K8MSKHH7` + Dual GSC Verification + AdSense | File `.html` murni dilayani langsung oleh LiteSpeed tanpa melewati PHP; root `.htaccess` kadang di-revert cPanel ke `ea-php72`. |
| `teknogame` | `/games/` (`599` file) | **Next.js 19 Static Export** yang disinkronkan harian setiap `00:00 WIB` oleh `.github/workflows/sync-games.yml` (`rsync -a --delete`) + post-processor `.github/scripts/optimize_games_seo.py`. | `G-BB3GKDLTSQ` (`GTM-T4QFFMQG`) | **Paling Kritis:** Edit langsung di server akan terhapus oleh `rsync --delete`, dan mengubah `<title>` HTML tanpa mengubah payload React Server Component (`__next_f`) merusak hidrasi React 19! |
| `teknotools` | `/teknotools/` (11 tools bilingual) | **PHP 8.3 Modular (`ea-php83`) + SQLite3**; seluruh `<head>` dirender terpusat oleh `teknotools/includes/seo.php` (`tkt_render_seo_head()`) dari `config/tools.php` & `config/content/*.php`. | `GTM-K8MSKHH7` + Dedicated GA4 **`G-BLDXETL0LY`** (Property `571573158`) | Sangat rapi untuk di-hook via PHP (`O(1)` lookup), wajib menjaga pasangan bilingual `/id/` & `/en/` (`hreflang`). |
| `teknoresearch` | `/teknoresearch/` | **PHP 8.3 Modular SSR (`ea-php83`)** + studio internal `/teknoresearch/admin/`; `<head>` dirender terpusat oleh `teknoresearch/src/SeoBuilder.php` (`SeoBuilder::renderHeadTags()`). | `GTM-K8MSKHH7` | Punya aturan arsitektur ketat: metadata SEO & tag **Google Scholar (`citation_title`, `citation_pdf_url`, dll.) WAJIB berbahasa Inggris** walau UI dibuka di `/id/`. |
| `teknotaxai` | `/teknotaxai/` (16 rute bilingual) | **PHP 8.3 PSR-4 (`ea-php83`) + SQLite3**; metadata dibangun terpusat oleh `teknotaxai/includes/Seo/MetaBuilder.php` (`MetaBuilder::forRoute()`). | `GTM-K8MSKHH7` | Wajib menjaga akurasi regulasi perpajakan RI (dilarang keras menempelkan kata kunci tren menyesatkan) & tidak boleh kanibalisasi keyword `kalkulator-boq-it.html`. |
| `b2b_crm` | `/marketing/` (`v8.1`) | **PHP 8.3 Internal Portal (`ea-php83`)** + JSON Atomic Storage; terkunci `noindex, nofollow, noarchive` & Strict CSP. | `GTM-NK99NBN3` (terpisah dari publik) | Harus tetap `noindex` total; data klien B2B, Master Harga, & dokumen BAST **wajib terisolasi** dari user berlabel sub-portal publik (`teknogame`, dll.). |

### 3.2 Batasan Operasional Keras Server Produksi yang Wajib Dihormati
1. **Akses FTPS-Only Tanpa Panel cPanel Harian & Proteksi WebShield:**
   - Tim pengembang saat ini beroperasi dengan akses **FTPS ke `/public_html/`** (tanpa akses langsung ke panel cPanel untuk membuat cron CLI atau database MySQL sendiri kecuali dibantu pemilik cPanel), serta server dilindungi **LiteSpeed WebShield** yang menantang bot HTTP eksternal (`curl` / Apps Script masuk).
   - **Implikasi Desain:** Sistem penarik data analitik dan penyimpan rollup harus bisa berjalan **100% mandiri via `PDO_SQLITE` (seperti `teknotools.sqlite3` yang sudah terbukti live di `ea-php83`) + Auto-Scheduler non-blocking `litespeed_finish_request()`** yang memanggil API Google ke luar (*outbound HTTPS* tidak terhalang WebShield!), sambil menyediakan dukungan *drop-in* `PDO_MYSQL` bila pemilik cPanel membuatkan database MySQL.
2. **Isolasi `sitemap.xml` per Zona (`AGENTS.md`):**
   - `sitemap.xml` root **wajib tetap hanya berisi 10 URL Company Profile B2B murni**. Sub-portal memiliki `games/sitemap.xml`, `teknotools/sitemap.xml`, `teknoresearch/sitemap.xml`, dan `teknotaxai/sitemap.xml` masing-masing. CMS SEO tidak boleh mencampur URL lintas sitemap.

### 3.3 Hasil Audit Live Akun Google Analytics 4, Search Console & Tag Manager (25 Des 2026)

Inspeksi *read-only* langsung pada sesi Admin (`muhammadfarrel831@gmail.com`) memverifikasi peta properti nyata berikut (menghilangkan seluruh asumsi/tebakan):

1. **Google Search Console (`search.google.com`) — Status: `SIAP 100%`:**
   - Properti terverifikasi: **`https://teknotama.com/`** (*URL-prefix*, terverifikasi `19 Nov 2026`), dengan akun Admin sebagai **`Verified owner` tunggal**.
   - Karena seluruh halaman publik `teknotama.com` memaksa kanonik HTTPS non-`www`, **1 properti GSC `https://teknotama.com/` ini otomatis mencakup data kata kunci, tayangan, klik, CTR, dan ranking untuk kelima zona publik sekaligus** (`/`, `/games/`, `/teknotools/`, `/teknoresearch/`, `/teknotaxai/`). *(Catatan API: parameter `siteUrl` pada GSC API wajib dikirim persis `https://teknotama.com/`, bukan `sc-domain:teknotama.com`.)*
2. **Google Analytics 4 (`analytics.google.com`) & Google Tag Manager (`tagmanager.google.com`):**
   - Akun **`Teknotama` (`417137224`)** → Properti **`Tekno Main` (`Property ID: 565390864`)** (akses **Admin/Editor** terkonfirmasi):
     - **Stream 1 — `Teknotama` (`16390583039`, `G-2ZLVTN857V` via `GTM-K8MSKHH7`):** **AKTIF**, dan berdasarkan laporan *Pages and screens* 28 hari terakhir sudah otomatis merekam trafik **4 zona publik sekaligus**:
       - `company_profile`: `/`, `/tentang.html`, `/kontak.html`, `/kalkulator-boq-it.html`, `/jasa-*.html`
       - `teknotools`: `/teknotools/id/...`, `/teknotools/en/...` *(selain juga menembak GA4 khusus `G-BLDXETL0LY` / Property `571573158` via `GTM-59RNZ8HG` per 25 Des 2026)*
       - `teknotaxai`: `/teknotaxai/`, `/teknotaxai/planner/`, `/teknotaxai/regulasi/`, `/teknotaxai/simulators/...`
       - `teknoresearch`: `/teknoresearch/id/`, `/teknoresearch/id/papers/`, `/teknoresearch/id/about/`, `/teknoresearch/id/entities/`
     - **Stream 2 — `Tekno Game` (`16391017385`, `G-C7DB0J5TH0` via `GTM-K874CBM3`):** **INACTIVE (`0` trafik di `Tekno Main`)**.
   - **3 Temuan Penting dari Audit Live untuk Desain Konektor Fase 9A:**
     1. **Wajib Filter `hostName == "teknotama.com"` di GA4 Data API:** Di dalam `Tekno Main` (`565390864`) ditemukan `14` views dari path lokal/staging (`/Work/pakBram/pull-main/Magang-Teknotama/...` & `/Work/pakBram/pull-calista/...`). Konektor `GA4 Data API` wajib memfilter `hostName == "teknotama.com"` agar metrik dashboard eksekutif tidak tercampur pengujian localhost/staging.
     2. **Penyebab `/games/` (`teknogame`) Belum Muncul di `Tekno Main` (`565390864`):** Pemeriksaan `games/index.html` membuktikan bahwa build dari repo `ImmanuelValentino/Teknogames` memasang hardcoded `gtag('config', 'G-BB3GKDLTSQ')` (properti GA4 terpisah yang terkait container `GTM-T4QFFMQG`), sehingga stream `G-C7DB0J5TH0` di `Tekno Main` tidak menerima hit. **Solusi:** Konektor Fase 9A mendukung pemetaan Property ID GA4 tersendiri untuk `teknogame` (bila diberi akses `Viewer` ke properti pemilik `G-BB3GKDLTSQ`), **dan/atau** kita dapat menambahkan baris `gtag('config', 'G-C7DB0J5TH0')` secara non-destruktif di `.github/scripts/optimize_games_seo.py` agar trafik `/games/` ikut masuk ke stream `Tekno Game` (`16391017385`) di `Tekno Main` (`565390864`) tanpa mengganggu analitik tim game!
     3. **GSC Belum Ditautkan ke GA4 `Tekno Main`:** Menu *Admin → Penautan Search Console* di `Tekno Main` (`565390864`) masih berstatus `Belum ada penautan` (dapat ditautkan 1-klik karena akun yang sama sudah menjadi *Verified owner* GSC `https://teknotama.com/`).

---

## 4. Rancangan Pilar 1 — Guardrailed Multi-Portal SEO CMS (Bukan Raw HTML Editor)

Agar tim dan mentor dapat mengoptimalkan SEO setiap halaman dengan leluasa **tanpa risiko merusak website live**, CMS dirancang memakai pola **Centralized Structured SEO Registry + Per-Zone Safe Adapters**.

```mermaid
flowchart TD
    subgraph Console["Workspace: SEO & Analytics Hub (RBAC Scope Filtered)"]
        Editor["Form SEO Terstruktur + Live SERP Pixel Preview\n+ Skor Keselarasan H1 + Validasi JSON-LD"]
        Guard["Guardrail Engine\n(Kunci GTM/GSC/AdSense/Hreflang,\nCegah Noindex Tanpa Izin Lead/CEO)"]
        RevDB[("SEO Registry & Revisions DB\n(SQLite3 / MySQL + JSON Compiled Cache)\n1-Click Rollback & Audit Log")]
    end

    Editor --> Guard --> RevDB

    subgraph Adapters["Per-Zone Safe Delivery Adapters"]
        PHPZones["Zona PHP 8.3:\n/teknotools/, /teknoresearch/, /teknotaxai/\nThin Read-Only Hook (0.1 ms) di SeoBuilder/MetaBuilder"]
        RootZone["Zona Root HTML Statis (/):\nBounded DOM/Marker Publisher + Auto-Backup\n+ Paket Ekspor Sinkronisasi Git"]
        GameZone["Zona CI Next.js (/games/):\ngames_seo_overrides.json + Sinkron RSC __next_f\n(Kompatibel optimize_games_seo.py)"]
    end

    RevDB --> PHPZones
    RevDB --> RootZone
    RevDB --> GameZone
```

### 4.1 Apa yang Boleh Diubah vs Apa yang Dikunci Mati (*Immutable Guardrails*)
1. **Atribut yang Dapat Dikelola Lewat SEO CMS (Sesuai Label User):**
   - **SEO Title (`<title>` & `og:title` / `twitter:title`):** Dilengkapi penghitung lebar piksel (`maks ~580px` / `50–60` karakter) + dukungan bilingual (`id` / `en`, termasuk sinkronisasi `<meta name="i18n-title-en">` di Company Profile).
   - **Meta Description (`<meta name="description">`, `og:description`, `twitter:description`):** Penghitung `120–158` karakter (`maks ~920px`) agar tidak terpotong di SERP.
   - **OpenGraph / Social Share Image (`og:image`):** Pilihan gambar preview tervalidasi di bawah domain `teknotama.com` (`1200×630` WebP/PNG).
   - **Structured Data Tambahan Tervalidasi (`FAQPage` / `SoftwareApplication` / `Service` JSON-LD):** Diisi melalui form Tanya-Jawab / atribut terstruktur, lalu di-serialize aman oleh PHP `json_encode` ke dalam `@graph` (user **tidak** mengetik JSON/script mentah agar bebas syntax error & bebas XSS).
   - **Target Focus Query & Catatan Hipotesis SEO:** Kata kunci target utama halaman untuk dipantau otomatis posisinya dari Google Search Console.
   - **Robots Indexing Directive (`index, follow` vs `noindex, follow`):** Hanya boleh diubah oleh level **`Lead Divisi` / `CEO` / `Admin IT`**, dan **dikunci permanen `index, follow`** pada halaman *money-pages* utama (`/`, `/games/`, `/teknotools/`, `/teknoresearch/`, `/teknotaxai/`) kecuali melalui *konfirmasi ganda (double-confirmation)* Admin IT.
2. **Atribut yang DIKUNCI MATI (*System-Locked — Tidak Bisa Dihapus User CMS*):**
   - Snippet `GTM-K8MSKHH7` / `G-BLDXETL0LY` / `G-BB3GKDLTSQ`, meta `google-site-verification` ganda, script AdSense `ca-pub-3146007647541379`, pasangan `hreflang` struktural, atribut `citation_*` Google Scholar pada paper ilmiah `/teknoresearch/`, serta domain asal pada `<link rel="canonical">` (mencegah serangan pembajakan canonical ke domain luar!).
   - *Edukasi Built-in di UI:* CMS tidak menonjolkan `<meta name="keywords">` sebagai faktor ranking (diberi label edukasi bahwa Google sudah mengabaikannya sejak 2009 agar tim fokus pada `<title>`, keselarasan `<h1>`, `<meta description>`, `FAQ Schema`, dan kualitas konten).

### 4.2 Cara Kerja Adapter di Masing-Masing Subfolder (Anti-Konflik Git & CI)
- **Untuk `/teknotools/`, `/teknoresearch/`, dan `/teknotaxai/` (Aplikasi PHP 8.3):**
  - Saat perubahan SEO di-*Publish*, CMS menulis file cache ringkas terkompilasi per zona (mis. `data/seo_compiled/teknotools.php` atau JSON read-only).
  - Fungsi `tkt_render_seo_head()` (`teknotools/includes/seo.php`), `SeoBuilder::renderHeadTags()` (`teknoresearch/src/SeoBuilder.php`), dan `MetaBuilder::forRoute()` (`teknotaxai/includes/Seo/MetaBuilder.php`) cukup membaca override tersebut dalam `< 0.1 ms` dengan fallback 100% ke kode asli jika tidak ada override. Khusus `teknoresearch`, validator menolak override non-Inggris pada field Scholar agar indeksasi Google Scholar tetap aman.
- **Untuk `/games/` (Next.js 19 Static Export + GitHub Actions Harian):**
  - Karena `.github/workflows/sync-games.yml` menimpa folder `games/` setiap malam via `rsync -a --delete` lalu menjalankan `.github/scripts/optimize_games_seo.py`, kita **tidak boleh hanya mengedit HTML di cPanel**.
  - **Solusi Sinkron Ganda:** Override SEO `teknogame` disimpan di `games_seo_overrides.json`. Di server live, PHP menerapkan perubahan menggunakan algoritma penggantian ganda yang persis sama dengan `replace_head_title_and_meta_only()` di `optimize_games_seo.py` (memperbarui `<head>` HTML **sekaligus** string JSON di payload React 19 `__next_f` agar bebas *hydration mismatch*), dan file `games_seo_overrides.json` dapat di-*push*/diunduh oleh `optimize_games_seo.py` di GitHub sehingga setiap kali CI harian berjalan, kustomisasi SEO tim TeknoGame otomatis diterapkan ulang!
- **Untuk `/` (10 Halaman Statis Company Profile B2B):**
  - Tetap mempertahankan file `.html` statis murni demi kecepatan LiteSpeed tertinggi dan ketahanan terhadap revert `ea-php72`. CMS memodifikasi hanya node `<title>`, `<meta name="i18n-title-en">`, `<meta name="description">`, `og:*`, `twitter:*`, dan slot JSON-LD FAQ melalui parser DOM/marker terbatas, menyimpan **backup snapshot otomatis sebelum tulis**, memverifikasi integritas byte tag wajib (`GTM-K8MSKHH7`, dual GSC, AdSense, link `/games/?ref=teknotamacom` & `/teknotools/?ref=teknotamacom`), serta menyediakan tombol **`Unduh Patch HTML untuk Git`** agar repository lokal developer tetap sinkron.

---

## 5. Rancangan Pilar 2 — Smart SEO & Trend Automation (Mengapa Full-Auto Meta Mutation Berbahaya & Solusi Industri)

### 5.1 Mengapa Mengubah Tag SEO Otomatis Mengikuti Tren Tanpa Mengubah Konten Akan Merugikan Teknotama
Dalam diskusi dengan mentor, poin ini sangat penting disampaikan menggunakan referensi resmi **Google Search Central**:
1. **Algoritma Penulisan Ulang Judul Google (*Title Link Rewriting*):** Studi industri (Ahrefs, Zyppy, Semrush) menunjukkan Google menulis ulang **61%–70%+** tag `<title>` di hasil pencarian apabila `<title>` tidak selaras dengan **`<h1>`** dan isi aktual halaman, terlalu panjang, atau terdeteksi menjejalkan kata kunci populer (*keyword stuffing*).
2. **Sinyal Kepuasan Pengguna (*Pogo-Sticking* & *Search Intent*):** Bila tren minggu ini adalah *"Pusat Data AI Nasional"* atau *"Pajak Hiburan Baru"*, lalu robot otomatis menyisipkan frasa tersebut ke `<title>` halaman yang isinya belum membahas topik itu secara spesifik, pengunjung dari Google akan langsung menekan tombol *Back* dalam hitungan detik. Sinyal ketidakcocokan ini justru menurunkan peringkat halaman pada kata kunci utamanya sendiri.
3. **Fluktuasi Tanpa Baseline Eksperimen (*Churn*):** Jika robot mengubah `<title>` setiap beberapa hari mengikuti tren sesaat, Googlebot bahkan belum selesai mengevaluasi perubahan sebelumnya (siklus evaluasi CTR & re-crawl umumnya butuh **7–14 hari**), sehingga halaman kehilangan stabilitas ranking.

### 5.2 Arsitektur "Smart SEO & Trend Copilot" 3-Lapis yang Direkomendasikan (Aman & Terbukti)

Alih-alih *Full-Auto Blind Meta Rewriting*, kita membangun **3 mekanisme otomasi cerdas** yang benar-benar menangkap momentum tren tanpa merusak esensi halaman:

```mermaid
flowchart LR
    subgraph Sources["Sumber Sinyal Otomatis Harian"]
        GSC["Google Search Console API\n(Rising Queries, Impressions,\nCTR & Posisi 4-20)"]
        GT["Google Trends ID RSS\n& Berita Industri Spesifik Zona"]
    end

    subgraph Brain["Mesin Analisa & Guardrail Relevansi (AI + Heuristik)"]
        SD["1. Striking-Distance CTR Finder\nDeteksi halaman posisi 4-20\ndengan Impressions tinggi & CTR rendah"]
        TG["2. Semantic Relevance Filter\nCocokkan tren vs Topik Zona\n(Skor Esensi >= 75/100, Tolak Clickbait)"]
    end

    subgraph Action["Eksekusi Aman (Human-in-the-Loop & Terukur)"]
        CTRTest["A. Usulan Optimasi Title/Meta + Skor H1\n-> 1-Click Approve oleh Lead/CEO\n-> Pantau Otomatis 14 Hari Pre vs Post"]
        Brief["B. Trend-to-FAQ / Content Brief Generator\nHasilkan draf FAQ Schema / Artikel / Studi Baru\nyang benar-benar menjawab topik tren"]
        Tokens["C. Safe Freshness Tokens Otomatis\n({{year}}, {{tool_count}}, {{game_count}})"]
    end

    GSC --> SD --> CTRTest
    GSC --> TG
    GT --> TG --> Brief
    SD --> Tokens
```

1. **Mekanisme A — Otomasi Deteksi Peluang *"Striking Distance"* & Eksperimen CTR 14-Hari (Pola *SEOTesting*):**
   - Setiap hari, scheduler memeriksa data **Google Search Console API** masing-masing subfolder.
   - Sistem otomatis mengangkat daftar peluang emas: *"Halaman `/teknotools/id/kasir-pos/` tayang 4.200 kali minggu ini di posisi rata-rata 7.4 untuk query `'aplikasi kasir gratis tanpa login'`, tetapi CTR baru 1.8% karena frasa `'Tanpa Login'` belum ada di `<title>`."*
   - AI menyusun **2 opsi `<title>` & `<meta description>` baru** yang tetap memuat kata kunci inti halaman + sesuai dengan `<h1>`.
   - User pemegang label (`teknogame` / `teknotools` / `Pak Bram`) cukup menekan **`Setujui & Mulai Uji 14 Hari`**.
   - Sistem otomatis memantau selama 14 hari: jika `CTR` & `Clicks` naik → ditandai **`WINNER`**; jika turun → muncul notifikasi **`Kembalikan ke Judul Awal (1-Klik)`**!
2. **Mekanisme B — *Trend-to-FAQ & Content Brief Automation* (Menangkap Tren Google Secara Sah):**
   - Sistem memantau **Google Trends Indonesia** + **GSC Breakout/Rising Queries (+50%+ minggu-ke-minggu)** yang difilter ketat sesuai taksonomi masing-masing produk:
     - `company_profile` (`/`): Tren infrastruktur IT B2B (mis. *Wi-Fi 7 kantor*, *audit kabel data center AI*, *ransomware firewall*).
     - `teknogame` (`/games/`): Tren genre browser game kasual/arcade/puzzle tanpa install.
     - `teknotools` (`/teknotools/`): Tren kebutuhan utilitas bisnis/kreator/produktivitas.
     - `teknoresearch` (`/teknoresearch/`): Topik benchmark sistem/AI terapan.
     - `teknotaxai` (`/teknotaxai/`): Tren regulasi nyata DJP (mis. *Coretax 2026*, *TER PPh 21*, *PPN*).
   - Ketika tren relevan terdeteksi, AI **tidak merusak judul halaman lama secara diam-diam**, melainkan menyiapkan **Paket Tangkap Tren Siap Pakai**:
     1. **Blok Tanya-Jawab (`FAQPage` Schema + Konten Pendukung)** yang bisa disetujui untuk ditambahkan sehingga halaman benar-benar membahas tren tersebut sebelum meta diperbarui, **atau**
     2. **Content Brief / Draf Halaman Baru** (mis. ide tool baru di TeknoTools, topik riset baru di TeknoResearch, atau artikel studi kasus B2B).
3. **Mekanisme C — *Safe Programmatic Freshness Variables* (100% Otomatis & Aman):**
   - Variabel faktual terstruktur seperti `{{current_year}}` (`2026` → otomatis `2027` saat pergantian tahun), `{{active_games_count}}`, atau `{{active_tools_count}}` dapat diperbarui otomatis karena 100% akurat sesuai kondisi produk.

---

## 6. Rancangan Pilar 3 — Unified Multi-Portal Analytics Engine (Setara/Melampaui GA4 untuk Bisnis di Shared Hosting)

### 6.1 Mengapa Arsitektur Hibrida Jauh Mengungguli "Membuat Kloningan GA4 Mentah di PHP"
Untuk menyamai kedalaman analisa Google Analytics **sekaligus** menjaga server shared hosting cPanel tetap kencang, kita harus memisahkan **Mesin Pengumpul Hit Skala Besar (*Edge Collection*)** dari **Gudang Analisa & Visualisasi Bisnis (*Unified Warehouse & Dashboard*)**:

```mermaid
flowchart TB
    subgraph Visitors["Pengunjung Publik teknotama.com"]
        V1["Google Search SERP\n(Impressions, Ranking, Keyword)"]
        V2["Interaksi Halaman & Sesi\n(/, /games/, /teknotools/, /teknoresearch/, /teknotaxai/)"]
        V3["Aksi Konversi Bisnis Nyata\n(Submit BOQ, Lead Survei, Pakai Tool,\nMain Game, Unduh PDF Riset, Tanya Pajak)"]
    end

    V1 -->|"Dicatat Eksklusif oleh Google"| GSC_Cloud["Google Search Console\n(Data Pra-Klik Organik)"]
    V2 -->|"Edge Google (0% Beban CPU cPanel)"| GA4_Cloud["Google Analytics 4 Properties\n(GTM-K8MSKHH7, G-BLDXETL0LY, G-BB3GKDLTSQ)"]
    V3 -->|"Server-Side / Beacon Ringan\n(Kebal AdBlocker, UPSERT Counter)"| FP_Ingest["First-Party Conversion Counter\n(Agregat Harian Hemat I/O)"]

    subgraph Warehouse["Unified Analytics Warehouse di Server Teknotama (PDO SQLite3 Rollup / MySQL)"]
        SyncWorker["Non-Blocking Sync Worker\n(litespeed_finish_request tiap 4-6 jam)\nService Account Read-Only"]
        Tables[("Tabel Rollup Terpartisi per Subfolder (property_id):\n- daily_overview_metrics\n- gsc_page_query_daily\n- ga4_channel_device_geo_daily\n- first_party_conversions_daily\n- seo_experiment_annotations")]
    end

    GSC_Cloud -->|"GSC REST API"| SyncWorker
    GA4_Cloud -->|"GA4 Data API (runReport)"| SyncWorker
    SyncWorker --> Tables
    FP_Ingest --> Tables

    Tables -->|"Filter Ketat Server-Side\nWHERE property_id IN (user.scopes)"| UI["Dashboard Eksekutif & Divisi\n(Chart Interaktif, Funnel Pra-Klik s.d. Konversi,\nPerbandingan Periode, Ekspor CSV/PDF)"]
```

### 6.2 Keunggulan Nyata Dashboard Ini Dibanding Membuka GA4 Biasa
Bagi Pak Bram (CEO), Mentor, maupun PIC `teknogame` / `teknotools`, membuka Google Analytics 4 standar memiliki tiga kelemahan besar: (1) UI GA4 rumit bagi non-analis, (2) data terpecah di beberapa property GA4 & GSC berbeda (`G-BLDXETL0LY`, `G-BB3GKDLTSQ`, `GTM-K8MSKHH7`), dan (3) GA4 kehilangan `15–30%` data akibat AdBlocker serta tidak menyatu dengan data lead CRM B2B nyata.

Dengan **Unified Analytics Warehouse** ini, satu layar dashboard menyajikan **4 Lapisan Metrik Setara Enterprise BI**:
1. **Akuisisi Organik & Kesehatan SEO (Sumber: GSC API):**
   - Total *Impressions*, *Organic Clicks*, *Organic CTR (%)*, dan *Average Position* per subfolder & per halaman.
   - *Top Winning & Declining Keywords* (`7 hari` vs `7 hari sebelumnya`, `28 hari` vs `28 hari sebelumnya`).
   - Deteksi *Keyword Cannibalization* (2 halaman Teknotama berebut query yang sama) & halaman *Zero-Click / Low-CTR*.
2. **Perilaku Trafik & Retensi Pengunjung (Sumber: GA4 Data API lintas Property):**
   - *Active Users*, *New vs Returning Users*, *Sessions*, *Engaged Sessions*, *Engagement Rate (%)*, *Average Engagement Time*, *Views per Session*.
   - Breakdown sumber akuisisi (*Organic Search*, *Direct*, *Referral* termasuk dampak nyata link internal `?ref=teknotamacom` dari Company Profile ke TeknoGame & TeknoTools!, *Social*).
   - Breakdown perangkat (*Mobile / Desktop / Tablet*), lokasi kota/negara, dan jam ramai pengunjung.
3. **Konversi Produk & Pendapatan/Nilai Bisnis Nyata — Kebal AdBlocker (Sumber: First-Party Server Rollup):**
   - `company_profile`: Klik WhatsApp CS, kalkulasi BOQ IT selesai, form Survei Lokasi terkirim → otomatis tersambung ke jumlah `Deal / Won` di CRM `/marketing/`!
   - `teknogame`: Jumlah sesi *Game Played*, game terpopuler, durasi sesi bermain rata-rata.
   - `teknotools`: Jumlah eksekusi per tool, tool terpopuler, suara *Request Board*, penggunaan fitur AI.
   - `teknoresearch`: Pembaca paper & jumlah unduhan PDF/sitasi.
   - `teknotaxai`: Jumlah simulasi pajak & sesi tanya-jawab AI pajak.
4. **Garis Waktu Anotasi SEO (*SEO Change Impact Overlay*):**
   - Setiap kali seseorang mengubah `<title>` atau `<meta description>` lewat SEO CMS, grafik trafik otomatis menampilkan **garis vertikal penanda perubahan**, sehingga tim bisa melihat secara ilmiah apakah perubahan SEO tanggal X benar-benar menaikkan klik atau tidak!

### 6.3 Strategi Database: `PDO SQLite3 Rollup` (Zero-cPanel) dengan Kesiapan `PDO MySQL`
- Karena akses saat ini adalah **FTPS-only** (tanpa akses panel cPanel untuk membuat database MySQL baru sendiri) sedangkan ekstensi **`PDO_SQLITE` di PHP `8.3.37` sudah terbukti aktif di produksi** (`/public_html/teknotools/data/teknotools.sqlite3`), lapisan gudang analitik dibangun di atas **abstraksi `PDO` standar** yang:
  1. Langsung jalan **hari pertama tanpa cPanel** menggunakan database terproteksi `data/analytics_hub.sqlite3` (dengan indeks komposit `(property_id, metric_date)` — query dashboard 90 hari selesai dalam `< 5 ms`!).
  2. Dapat dipindah ke **MySQL/MariaDB cPanel** kapan saja hanya dengan menambahkan DSN MySQL di `teknotama_secrets.php` tanpa mengubah satu baris pun kode query dashboard.
- Retensi cerdas: Data agregat harian per halaman disimpan hingga **16–24 bulan** (ukuran disk sangat hemat, `~15–40 MB`/tahun untuk seluruh subfolder), jauh lebih ringan dan cepat daripada menyimpan jutaan baris file JSON mentah.

### 6.4 Cara Kerja Koneksi Resmi Google (`Service Account Read-Only`) & Mode Bertahap (*Graceful Partial Mode*)
Agar server `teknotama.com/marketing/` dapat membaca angka dari **Google Analytics 4 (GA4)** dan **Google Search Console (GSC)** secara otomatis tanpa pernah meminta password Gmail pribadi siapa pun:
1. **Konsep "Email Robot Pengamat" (*Google Cloud Service Account* — Rp 0 / Resmi Google):**
   - Dibuat 1 proyek gratis di Google Cloud Console dengan mengaktifkan `Google Analytics Data API` dan `Google Search Console API`, lalu dibuat 1 akun layanan (*Service Account*) yang menghasilkan alamat email khusus (contoh: `teknotama-reader@projek-seo.iam.gserviceaccount.com`) beserta file kunci `JSON`.
   - File kunci `JSON` diunggah sekali saja oleh `Admin IT` di menu `Pengaturan → Integrasi Analitik` (langsung dienkripsi `AES-256-GCM` `v2:` memakai `data/.app_key`).
   - Pemegang akses Admin di **Google Analytics** (`Admin → Property Access Management → + Add users`) dan **Google Search Console** (`Settings → Users and permissions → Add user`) cukup mengundang alamat email robot tersebut dengan peran paling terbatas: **`Viewer` / `Restricted` (Hanya Baca)**.
2. **Mode Bertahap Tanpa Error (*Graceful Partial Mode*):**
   - **Sebelum API Google dihubungkan** (atau jika salah satu sub-portal seperti `G-BB3GKDLTSQ` milik tim TeknoGame belum sempat mengundang email robot tersebut), dashboard **tetap berjalan normal tanpa error**:
     - Begitu **1 domain `teknotama.com` di Google Search Console** dihubungkan, data SEO organik (*Impressions*, *Clicks*, *CTR*, *Ranking*, *Top Keywords*) otomatis langsung terisi untuk **kelima subfolder sekaligus** (`/`, `/games/`, `/teknotools/`, `/teknoresearch/`, `/teknotaxai/`) karena GSC memantau seluruh path di bawah domain!
     - Setiap property GA4 (`GTM-K8MSKHH7` / Property utama, `571573158` TeknoTools, dan GA4 TeknoGame) dapat dihubungkan satu per satu secara independen kapan saja.
     - Counter konversi internal (*First-Party Rollup*) tetap berjalan mandiri sejak hari pertama.

---

## 7. Rancangan Pilar 4 — Transformasi `/marketing/`, Pemisahan Workspace UI/UX, & Matriks RBAC 2-Dimensi (`Role × Label`)

### 7.1 Dampak Arsitektur & UI/UX pada `/marketing/` (Mencegah Kembalinya *Overengineering*)
Pada rilis `v6.0` hingga `v8.0` ([DESIGN.md](./DESIGN.md)), kita baru saja merampingkan `/marketing/` menjadi **5 menu fokus harian** agar staf marketing lapangan (2–3 orang) tidak kebingungan.

> [!WARNING]
> Jika kita menjejalkan menu *SEO Tag Editor*, *GSC Keyword Table*, *Traffic Charts 5 Subfolder*, dan *Trend Copilot* langsung ke dalam sidebar 5-menu CRM Sales B2B saat ini, antarmuka akan kembali penuh sesak (*bloated*) dan membingungkan staf sales lapangan yang tugasnya mengejar survei lokasi & BAST proyek!

**Solusi Arsitektur Terbaik — Pola *Dual-Workspace Switcher* dalam Satu Sistem SSO Terpadu:**

```mermaid
flowchart TD
    Login["Satu Pintu Login Terpadu (BCRYPT + 8h Session + OTP + Strict CSP)"]
    Login --> Router{"Cek Label Scope User (user.scopes)"}

    Router -->|"Hanya ['b2b_crm']\n(Staf Sales Lapangan)"| WS1["Workspace 1: CRM & Prospek B2B\n(5 Menu Bersih v8.0: Ringkasan, Pipeline & Site,\nCari Target Klien, Laporan, Pengaturan)"]
    Router -->|"Hanya ['teknogame'] / ['teknotools'] / dll.\n(Tim Produk / SEO Sub-Portal)"| WS2["Workspace 2: SEO & Analytics Hub\n( Terkunci Hanya pada Subfolder Labelnya!\n0 Akses ke CRM Leads, Harga, & BAST B2B )"]
    Router -->|"Memiliki Keduanya / ['*']\n(Pak Bram CEO, Mentor, Admin IT, Ketua Marketing)"| Switcher["Top-Left Workspace Switcher:\n[ CRM & Prospek B2B ]  <-->  [ SEO & Analytics Hub ]\n+ Dropdown Filter Subfolder: Semua | Web Utama | TeknoGame | TeknoTools | TeknoResearch | TeknoTaxAI"]
```

Dengan pola ini:
1. **Staf Sales B2B** yang hanya mengurus proyek kabel FO/CCTV melihat antarmuka CRM `v8.0` yang tetap simpel dan bersih 100%.
2. **Anggota Tim `teknogame`** (mis. developer/PIC SEO TeknoGame) saat login langsung masuk ke **SEO & Analytics Hub — TeknoGame**; ia **sama sekali tidak melihat** menu `Pipeline & Site`, `Master Harga`, `Outbox Email Klien`, maupun foto/PDF `BAST` milik PT Teknotama!
3. **Pak Bram (CEO) & Admin IT** memiliki *Workspace Switcher* di pojok kiri atas untuk berpindah mulus antara pantauan proyek sales lapangan (`CRM B2B`) dan pantauan trafik/SEO seluruh unit produk (`Semua Subfolder` maupun per unit).

### 7.2 Transformasi RBAC: Dari 1-Dimensi (`4 Role`) Menjadi 2-Dimensi (`Role × Property Labels`)

Saat ini `users.json` hanya memiliki field tunggal `"role"`. Sistem baru memperluas objek user secara *backward-compatible* dengan menambahkan array `"scopes"` (Label Akses Properti):

#### Dimensi 1 — `role` (Tingkat Wewenang Tindakan)
| Role Sistem | Label UI | Wewenang di `CRM B2B` (Bila Punya Label `b2b_crm`) | Wewenang di `SEO & Analytics Hub` (Di Dalam Label Subfoldernya) |
| :--- | :--- | :--- | :--- |
| `admin` | **Admin IT** | Penuh + Integrasi Teknis & System Logs | Penuh di semua properti (`*`), kelola koneksi API GSC/GA4, kunci sistem & rollback global. |
| `ceo` | **CEO / Direksi** | Penuh eksekutif + Kelola Tim (`non-admin`) | Lihat analitik gabungan lintas seluruh properti (`*`), setujui eksperimen SEO, kelola label anggota tim. |
| `manager` | **Ketua Divisi / Lead** *(Ketua Marketing / Lead TeknoGame / Lead TeknoTools)* | Penuh operasional CRM, Master Harga, Hapus Permanen Sampah | Lihat seluruh analitik di labelnya, **Publish / Approve / Rollback** perubahan atribut SEO & eksperimen CTR di labelnya. |
| `staff` | **Anggota Tim / Editor** | Operasional harian sales + Soft-delete | Lihat analitik di labelnya, gunakan Trend/CTR Copilot untuk membuat **Draf Usulan SEO** (atau publish field aman sesuai kebijakan divisi). |
| `viewer` *(Baru)* | **Pengamat / Analis** | Read-only (bila diberi `b2b_crm`) | **Read-only** dashboard analitik & audit SEO di labelnya (tanpa tombol ubah tag live). |

#### Dimensi 2 — `scopes` (Label Isolasi Properti / Subfolder)
| Kode Label (`scope`) | Nama Tampilan Badge | Cakupan Data & Halaman yang Diizinkan |
| :--- | :--- | :--- |
| `*` | `Semua Ekosistem (All Access)` | Seluruh workspace & seluruh subfolder (otomatis untuk `ceo` Pak Bram & `admin` Admin IT). |
| `b2b_crm` | `CRM Sales B2B` | Pipeline Proyek, Cari Target Klien, Outbox, Master Harga, BAST, Laporan Sales. |
| `company_profile` | `Web Utama B2B (/)` | Analitik & SEO 10 halaman utama `teknotama.com/` (`index.html`, `jasa-*.html`, `kalkulator-boq-it.html`, dll.). |
| `teknogame` | `TeknoGame (/games/)` | Analitik & SEO seluruh halaman di bawah `teknotama.com/games/`. |
| `teknotools` | `TeknoTools (/teknotools/)` | Analitik & SEO seluruh halaman & 11+ tools di bawah `teknotama.com/teknotools/`. |
| `teknoresearch` | `TeknoResearch (/teknoresearch/)` | Analitik & SEO halaman direktori & publikasi di bawah `teknotama.com/teknoresearch/`. |
| `teknotaxai` | `TeknoTax AI (/teknotaxai/)` | Analitik & SEO seluruh halaman & simulator di bawah `teknotama.com/teknotaxai/`. |

> **Contoh Nyata Penugasan Akun:**
> - **Pak Bram:** `role: "ceo"`, `scopes: ["*"]` → Melihat CRM B2B + Gabungan Analitik & SEO seluruh 5 subfolder.
> - **Staf Sales Lapangan:** `role: "staff"`, `scopes: ["b2b_crm"]` → Hanya melihat CRM B2B seperti hari ini.
> - **PIC / Tim TeknoGame:** `role: "manager"` (atau `"staff"`), `scopes: ["teknogame"]` → Hanya melihat trafik, kata kunci Google, dan SEO `/games/`; tertutup 100% dari `/teknotools/`, `/`, maupun `CRM B2B`.
> - **Mentor / Growth Lead Multi-Produk:** `role: "manager"`, `scopes: ["company_profile", "teknogame", "teknotools", "teknoresearch", "teknotaxai"]` → Mengelola SEO & Analytics seluruh web publik tanpa perlu mencampuri dokumen BAST penagihan proyek fisik bila tidak diperlukan (atau `["*"]` sesuai arahan Pak Bram).

---

## 8. Analisis Keamanan AppSec Baru & Kontrak Anti-Regresi (`v1.0–v8.1` Utuh)

### 8.1 Kontrol Keamanan AppSec Tambahan `v9.0` (Melanjutkan Standar Red-Team `v8.1`)

Menambahkan kemampuan **mengubah atribut halaman web publik**, **membaca database SQLite/MySQL**, dan **membuka akses ke anggota lintas tim (`teknogame`, dll.)** memperluas permukaan serangan (*attack surface*). Berdasarkan standar `OWASP ASVS v5.0 Level 2` di [SECURITY.md](./SECURITY.md), 7 kontrol wajib berikut harus dipasang sejak hari pertama implementasi:

1. **Partisi Payload `bootstrap` & Isolasi Penuh Endpoint CRM Anti-BOLA (`CRITICAL` — Temuan Kunci Perencanaan):**
   - Pada `v8.1`, endpoint `GET ?action=bootstrap` mengembalikan seluruh koleksi CRM (`leads`, `pricing`, `outbound`, `research_accounts`, `market_signals`, `funnel_traffic`, `trash`) kepada setiap user yang berhasil login karena semua user diasumsikan tim marketing B2B.
   - **Aturan Wajib `v9.0`:** Begitu ada user non-CRM (misal berlabel `["teknogame"]`), `action=bootstrap` **wajib mempartisi payload di server**: jika user tidak memiliki scope `b2b_crm` (atau `*`), koleksi CRM **tidak boleh dikirim sama sekali** di JSON `bootstrap` (bukan sekadar disembunyikan lewat CSS/JS!), dan seluruh 30+ action CRM eksisting (`lead_*`, `doc_*`, `pricing_*`, `outbound_*`, `research_*`, `rss_*`, `trash_*`, `funnel_*`, `case_study_*`, `sync_gas`) wajib menolak akses dengan `HTTP 403 Forbidden` + log `SECURITY`.
2. **Pencegahan Mutlak *Stored XSS & Head Injection* via SEO CMS (`CRITICAL`):**
   - CMS **dilarang keras** menerima input HTML bebas (`<script>`, `<meta http-equiv="refresh">`, `<base href="...">`, atau event handler).
   - Seluruh field teks (`title`, `description`, `og:*`) wajib disanitasi karakter kontrolnya dan di-escape ketat (`htmlspecialchars($val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) saat dirender.
   - URL (`og:image`, `canonical`) wajib divalidasi skema `https://` dan **dikunci hanya ke host `teknotama.com`**.
   - JSON-LD Schema dibangun dari objek PHP tervalidasi skema dan di-encode dengan flag aman `JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG` (mencegah penutupan tag `</script>` di dalam JSON-LD!).
3. **Anti-SQL Injection & Blokir HTTP `403` File SQLite (`CRITICAL`):**
   - Seluruh query `PDO` pada `analytics_hub.sqlite3` (maupun `MySQL`) wajib memakai *native prepared statements* (`PDO::ATTR_EMULATE_PREPARES => false`) dan *strict whitelist* untuk parameter `ORDER BY` / filter dimensi.
   - Ekstensi `.sqlite`, `.sqlite3`, `.db`, `-wal`, `-shm`, `-journal` ditambahkan ke daftar blokir eksplisit di `marketing/.htaccess` di samping proteksi folder `marketing/data/.htaccess` (`Require all denied`).
4. **Penyimpanan Kredensial Google Cloud Service Account & Anti-SSRF Outbound (`HIGH`):**
   - Gunakan **1 Google Cloud Service Account** khusus dengan hak akses **Read-Only** (`Search Console: Restricted/Full` & `GA4: Viewer` — tidak pernah diberi akses `Admin/Edit`).
   - Private key JSON disimpan terenkripsi **`AES-256-GCM` (`v2:` via `data/.app_key`)**, tidak pernah dikirim balik ke browser setelah disimpan, dan endpoint tujuan dikunci *hardcoded* di PHP hanya ke domain resmi Google (`oauth2.googleapis.com`, `searchconsole.googleapis.com`, `www.googleapis.com`, `analyticsdata.googleapis.com` — nol input URL bebas yang bisa memicu SSRF). Penukaran JWT → Access Token menggunakan `openssl_sign()` bawaan PHP `8.3` tanpa dependensi pihak ketiga.
5. **Perlindungan Kuota Google API & Anti-DoS Lock Database (`MEDIUM`):**
   - Klik filter tanggal/subfolder oleh user di UI **100% hanya membaca tabel rollup lokal** (`< 5 ms`), tidak pernah memanggil API Google secara sinkron dari klik user biasa.
   - Tombol manual `Sinkronkan Sekarang` dibatasi khusus `manager`/`ceo`/`admin` dengan *rate-limit* & *cooldown* ketat, serta koneksi SQLite mengaktifkan `PRAGMA busy_timeout = 5000`.
6. **Perlindungan Integritas File & Audit Forensik SEO (`MEDIUM`):**
   - Rate-limit aksi publikasi SEO dan pembatasan ukuran field, disertai *automatic pre-write backup* dan log audit forensik (`user`, `ip`, `property_id`, `page_path`, `before_diff`, `after_diff`).
7. **Tetap Mempertahankan Strict CSP `v8.1` (`MEDIUM`):**
   - Grafik analitik di dashboard wajib dibangun menggunakan **SVG / Canvas Vanilla JS eksternal lokal** (mis. `assets/analytics-hub.js`) — **dilarang** memuat script CDN eksternal atau inline script agar header `Content-Security-Policy: script-src 'self' https://www.googletagmanager.com` hasil hardening Red-Team `v8.1` tetap utuh 100%!

### 8.2 Kontrak Anti-Regresi (`Zero-Regression Contract` atas Seluruh Fitur `v1.0`–`v8.1`)

Sesuai prinsip *"jangan sampai apa yang sudah bagus menjadi rusak"*, pengembangan `v9.x` terikat pada 5 aturan pelestarian wajib:

1. **Kompatibilitas Mundur `100%` pada `users.json` Live (`1.127 B`):**
   - Akun eksisting di server produksi tidak wajib diedit manual saat deploy. Jika field `"scopes"` belum ada pada akun lama:
     - `admin` & `ceo` otomatis dipetakan ke `["*"]` (melihat CRM B2B + seluruh subfolder Analitik/SEO).
     - `manager` & `staff` lama otomatis dipetakan ke `["b2b_crm"]` (langsung masuk ke meja kerja CRM Sales B2B persis seperti `v8.1` tanpa perubahan alur kerja sedikit pun).
2. **Modularisasi Kode Baru (Tidak Mengobrak-abrik Mesin CRM Eksisting):**
   - Logika baru ditempatkan di modul PHP & JS terpisah (`marketing/includes/analytics_store.php`, `marketing/includes/google_api_client.php`, `marketing/includes/seo_registry.php`, dan `marketing/assets/analytics-hub.js`).
   - Modul inti yang sudah matang (`projects.php`, `researcher.php`, `smtp_mailer.php`, `ai_proxy.php`) tidak diubah perilakunya.
3. **Isolasi Antrean Background Worker (`litespeed_finish_request`):**
   - Sinkronisasi Google API menggunakan lock file tersendiri (`data/analytics_sync.lock`) dengan interval `4–6 jam`, terpisah dari `data/auto_cron.lock`, sehingga pengiriman **Outbox Email (`180s`)**, **Pengingat Harian `08:30 WIB`**, dan **Auto-Refresh RSS `07:00 WIB`** tidak pernah terblokir atau melambat.
4. **Pelestarian Jembatan Lintas-Zona:**
   - Form booking `kontak.html` → `teknotama_api.php?action=booking` (kompatibel PHP `7.2.34`) → `marketing/data/leads.json` dan sinkronisasi `gas/Code.gs` *fail-closed* tidak berubah skema datanya.
5. **Gerbang Rilis Wajib Lulus `13/13` Suite Uji Regresi Eksisting + Suite Baru `v9`:**
   - Sebelum satu pun commit `v9.x` di-push atau dibuatkan Deployment Manifest, wajib lulus penuh:
     - **9 Suite Unit PHP Eksisting:** `test_v81_security.php` (`87/87`), `test_v8_prospecting.php` (`48/48`), `test_v7_automation.php` (`50/50`), `test_v6_rbac_trash.php`, `test_v5_session.php`, `test_v4_unit.php`, `test_v3_backend.php`, `test_v2_backend.php`, `test_research_unit.php`.
     - **4 Suite Headless Chrome E2E Eksisting:** `test_v81_security_e2e.mjs` (`36/36` termasuk `0` pelanggaran CSP & `0px` overflow `360×640`), `test_v8_ui_e2e.mjs` (`49/49`), `test_v6_ui_e2e.mjs`, `test_v4_forgot_pw.mjs`.
     - **Suite Baru `v9`:** Uji isolasi lintas-label (`teknogame` ditolak `403` ke CRM & `teknotools`), uji anti-SQLi, dan uji regresi tampilan mobile `360×640`.

---

## 9. Peta Jalan Implementasi Bertahap & Status Keputusan Arsitektur

Mengingat skala fitur ini besar (setara menggabungkan 3 produk SaaS: *Looker/GA4 Hub* + *SEOTesting* + *RankMath Multi-Site*), pengembangan dibagi menjadi **4 Fase Modular Terukur**:

| Fase | Fokus Deliverables | Nilai Bisnis Langsung | Status |
| :--- | :--- | :--- | :--- |
| **Fase 9A — Fondasi Single-Door Dual-Workspace, RBAC 2D (`Role × Label`) & Gudang Analitik (`PDO SQLite3` + `GSC + GA4 + 1st-Party`)** | Workspace Switcher di `/marketing/`, manajemen user berlabel (`teknogame`, `teknotools`, dll. vs `Pak Bram`), isolasi ketat `bootstrap`/CRM anti-BOLA, konektor PHP `openssl_sign` ke **GSC API + GA4 Data API**, counter konversi first-party, & Dashboard Visual Analitik lintas subfolder (SVG lokal patuh CSP `v8.1`). | Tim & Pak Bram langsung bisa memantau trafik, ranking keyword Google, sumber klik, & konversi semua subfolder sesuai label masing-masing! | **SELESAI & TERVERIFIKASI** |
| **Fase 9B — Guardrailed SEO CMS & Revision Rollback (Zona PHP 8.3 + Root HTML)** | Tabel inventaris halaman otomatis dari tiap `sitemap.xml`, SERP Pixel Preview, Skor Keselarasan `<h1>`, pengunci tag vital, riwayat versi + `1-Click Rollback`, adapter PHP untuk `teknotools`/`teknoresearch`/`teknotaxai`, & safe publisher + backup untuk Company Profile `/`. | Tim dapat mengedit & memulihkan `<title>`, `<meta description>`, OG, & FAQ Schema dengan aman dari dashboard. | **SELESAI & TERVERIFIKASI** |
| **Fase 9C — Integrasi Sinkronisasi SEO `/games/` (Kompatibel CI Next.js 19)** | Sinkronisasi `games/seo_overrides.json` yang memperbarui HTML + payload RSC `__next_f` / `__next.*.txt` React 19 secara aman dan terhubung dengan `.github/scripts/optimize_games_seo.py` agar tidak terhapus `rsync --delete` harian. | PIC `teknogame` bisa mengoptimalkan SEO puluhan halaman game tanpa bentrok dengan deploy tim game (`ImmanuelValentino/Teknogames`). | **SELESAI & TERVERIFIKASI** |
| **Fase 9D — Smart SEO Copilot (GSC Striking-Distance CTR Test 14-Hari & Trend-to-FAQ Brief)** | Detektor otomatis halaman posisi `4–20` ber-CTR rendah dari GSC, pemantau Google Trends ID / Rising Queries relevan per zona, generator rekomendasi AI (*Human-in-the-Loop 1-Click Approve*), & grafik anotasi dampak `14 hari sebelum vs sesudah`. | Otomasi SEO berbasis data nyata Google yang menaikkan klik organik secara terukur tanpa risiko penalti spam. | **SELESAI & TERVERIFIKASI** |

### Status Keputusan Arsitektur (Update Diskusi 25 Des 2026)

| No | Poin Keputusan Arsitektur | Status | Keputusan yang Dikunci / Catatan |
| :--- | :--- | :--- | :--- |
| **1** | **Pola Otomasi Tren SEO** | **`[DIKUNCI — DISETUJUI]`** | Menggunakan **GSC Striking-Distance CTR Copilot + Trend-to-FAQ/Content Brief (*Human-in-the-Loop* `1-Click Approve` + evaluasi dampak 14 hari)**; menolak *full-auto blind meta rewriting*. |
| **2** | **Koneksi Sumber Data Analitik (`GSC API + GA4 Data API + 1st-Party`)** | **`[TERVERIFIKASI ADMIN — SIAP]`** | User (`muhammadfarrel831@gmail.com`) terverifikasi sebagai **Verified Owner** GSC `https://teknotama.com/` (mencakup semua 5 subfolder) dan **Admin/Editor** GA4 `Tekno Main` (`565390864` / `G-2ZLVTN857V` yang sudah merekam `/`, `/teknotools/`, `/teknoresearch/`, `/teknotaxai/`). Khusus GA4 `/games/` (`G-BB3GKDLTSQ` vs stream `G-C7DB0J5TH0`), telah disiapkan opsi multi-property atau dual-config non-destruktif di Bagian 3.3. |
| **3** | **Lokasi Portal & Pemisahan UI** | **`[DIKUNCI — DISETUJUI]`** | **Tetap Satu Pintu di `/marketing/`** dengan *Dual-Workspace Switcher* otomatis berdasarkan `user.scopes` (`CRM & Prospek B2B` vs `SEO & Analytics Hub`). |
| **4** | **Mesin Database Analitik** | **`[DIKUNCI — DISETUJUI]`** | Menggunakan **`PDO SQLite3` terproteksi (`data/analytics_hub.sqlite3`)** sebagai default langsung jalan via FTPS (tanpa panel cPanel), dengan abstraksi `PDO` siap pindah ke `MySQL` kapan saja. |
| **5** | **Pentahapan Eksekusi** | **`[SELESAI & TERVERIFIKASI]`** | Seluruh **Fase 9A + 9B + 9C + 9D** telah diimplementasikan dan lulus **15/15 test suite lokal** (10 suite PHP + 5 suite Chrome E2E) serta audit sibling portal (`teknotools`, `teknoresearch`, `optimize_games_seo.py`). Siap masuk tahap commit & Deployment Manifest. |

---

## 10. Blueprint Implementasi Teknis Menyeluruh (`Fase 9A → 9B → 9C → 9D`)

Bagian ini merinci cetak biru (*engineering blueprint*) siap-eksekusi dari tingkat file, skema tabel SQL, kontrak endpoint API, alur OAuth2 murni PHP, hingga matriks pengujian dan Deployment Manifest FTPS. Spesifikasi UI/UX pendamping didokumentasikan di **[DESIGN.md Bagian 8](./DESIGN.md)** dan pemodelan ancaman AppSec di **[SECURITY.md Bagian 8](./SECURITY.md)**.

### 10.1 Peta Modul Baru vs File Eksisting yang Disentuh per Fase

Prinsip utama: **pisahkan mesin baru ke dalam modul tersendiri** agar logika CRM B2B `v8.1` tetap bersih, mudah diaudit, dan bebas risiko regresi.

| Path File | Status File | Fase | Tanggung Jawab Teknis & Catatan Deployment FTPS |
| :--- | :---: | :---: | :--- |
| `marketing/includes/rbac_scopes.php` | **BARU (`UPLOAD`)** | **9A** | Normalisasi backward-compatible `user.scopes` (`admin/ceo` → `["*"]`, `manager/staff` lama → `["b2b_crm"]`), helper `tkt_mkt_user_has_scope()`, `tkt_mkt_require_scope()`, & daftar konstanta 6 properti resmi. |
| `marketing/includes/analytics_store.php` | **BARU (`UPLOAD`)** | **9A** | Abstraksi `PDO` (`SQLite3` default di `data/analytics_hub.sqlite3` dengan `ATTR_EMULATE_PREPARES => false`, `busy_timeout = 5000`, & migrasi skema otomatis; siap `PDO MySQL`), query agregasi dashboard `< 5 ms`, serta `UPSERT` counter konversi first-party. |
| `marketing/includes/google_api_client.php` | **BARU (`UPLOAD`)** | **9A** | Klien murni PHP 8.3 tanpa Composer: pembuatan JWT `RS256` via `openssl_sign()`, cache OAuth2 Access Token, penarik **GSC REST API (`searchanalytics/query`)** (`siteUrl: https://teknotama.com/`), dan penarik **GA4 Data API (`v1beta/properties/{id}:runReport`)** dengan filter wajib `hostName == "teknotama.com"` + pemecah prefix path ke masing-masing `property_id`. |
| `marketing/assets/analytics-hub.js` | **BARU (`UPLOAD`)** | **9A–9D** | Seluruh logika frontend `Workspace 2: SEO & Analytics Hub`, *Dual-Workspace Switcher*, komponen grafik **SVG/Canvas lokal bebas CDN** (patuh Strict CSP `v8.1`), tabel keyword, *SERP Pixel Preview*, & panel *Smart SEO Copilot*. |
| `marketing/includes/bootstrap.php` | `UPDATE` | **9A** | Memuat `rbac_scopes.php`, mendaftarkan jadwal non-blocking `tkt_mkt_maybe_run_analytics_sync()` di balik lock terpisah `data/analytics_sync.lock` (interval `4 jam`), tanpa mengganggu `auto_cron.lock` Outbox/Reminder CRM. |
| `marketing/includes/auth.php` | `UPDATE` | **9A** | Menyertakan `scopes` & `default_workspace` tervalidasi pada sesi user serta validasi mutasi `scopes` di manajemen anggota tim (khusus `CEO` & `Admin IT`). |
| `marketing/api.php` | `UPDATE` | **9A–9D** | **(1)** Mempartisi payload `GET ?action=bootstrap` & mengunci 30+ action CRM lama dengan `tkt_mkt_require_scope($user, 'b2b_crm')`; **(2)** Menambahkan endpoint `analytics_*`, `seo_*`, & `copilot_*`. |
| `marketing/index.php` & `marketing/assets/{app.js,style.css}` | `UPDATE` | **9A–9D** | Menambahkan *Top-Left Workspace Switcher*, container `#workspace-seo-analytics`, form checklist Label Scope di Manajemen Tim, kartu konfigurasi Service Account di `Pengaturan → Integrasi` (khusus `Admin IT`), & bump cache-buster `?v=YYYYMMDD`. |
| `marketing/.htaccess` | `UPDATE` | **9A** | Memperluas blokir `HTTP 403` eksplisit untuk `*.sqlite`, `*.sqlite3`, `*.db`, `*-wal`, `*-shm`, `*-journal`, `*.bak` dengan tetap mengunci `ea-php83` & header keamanan `v8.1`. |
| `teknotama_api.php`, `teknotools/...`, `teknoresearch/...`, `teknotaxai/...` | `UPDATE` tipis | **9A/9B** | **(9A - Opsional Non-Blocking)** Hook `1` baris pencatat counter konversi first-party (`boq`, `booking`, `tool_run`, `paper_download`, `tax_sim`); **(9B)** Hook baca `< 0.1 ms` override SEO terkompilasi pada `tkt_render_seo_head()`, `SeoBuilder::renderHeadTags()`, & `MetaBuilder::forRoute()`. |
| `marketing/includes/seo_registry.php` | **BARU (`UPLOAD`)** | **9B** | Mesin pemindai inventaris `sitemap.xml` per zona, validator guardrail panjang karakter/piksel, skor keselarasan `<title>` ↔ `<h1>`, pengunci tag sistem (`GTM`, GSC, AdSense, `hreflang`, Scholar `citation_*`, self-canonical), *pre-write HTML backup*, revision log, & `1-Click Rollback`. |
| `.github/scripts/optimize_games_seo.py` & `games/seo_overrides.json` | `UPDATE` / **BARU** | **9C** | **(Opsional 9A/9C)** Injeksi dual-config `G-C7DB0J5TH0` non-destruktif agar `/games/` masuk ke `Tekno Main` + **(9C)** pembacaan `seo_overrides.json` agar perubahan SEO `teknogame` tersinkron pada `<head>` HTML & payload React 19 `__next_f` dan bertahan melewati `rsync --delete` harian. |
| `marketing/includes/seo_copilot.php` | **BARU (`UPLOAD`)** | **9D** | Detektor peluang *GSC Striking-Distance* (posisi `4–20`, impresi tinggi, CTR rendah), penarik sinyal Google Trends ID / Rising Queries berfilter taksonomi zona, generator draf AI + FAQ Schema (*HITL*), dan evaluator eksperimen `14 hari pre vs post`. |

> **Aturan Mutlak Eksklusi Data Runtime Baru (`EXCLUDED_FILES` pada Deployment Manifest):**
> File runtime `marketing/data/analytics_hub.sqlite3*`, `marketing/data/seo_compiled/*`, `marketing/data/seo_backups/*`, dan `marketing/data/analytics_sync.lock` otomatis terbuat di server produksi dan **DILARANG KERAS** masuk ke Git maupun ditimpa saat deploy FTPS berikutnya (ditambahkan ke `marketing/.gitignore`).

---

### 10.2 Skema Database Lengkap `data/analytics_hub.sqlite3` (`PDO` SQLite3 / MySQL Compatible)

Database menggunakan tipe data standar ANSI (`TEXT`/`VARCHAR`, `INTEGER`, `REAL`) sehingga `100%` kompatibel antara `PDO_SQLITE` dan `PDO_MYSQL`:

1. **`analytics_daily_overview`** — *Ringkasan Harian Gabungan per Subfolder (`PRIMARY KEY (property_id, metric_date)`)*:
   - Kolom: `property_id` (`company_profile` | `teknogame` | `teknotools` | `teknoresearch` | `teknotaxai`), `metric_date` (`YYYY-MM-DD`), `gsc_impressions`, `gsc_clicks`, `gsc_ctr`, `gsc_avg_position`, `ga4_active_users`, `ga4_new_users`, `ga4_sessions`, `ga4_engaged_sessions`, `ga4_engagement_rate`, `ga4_avg_duration_sec`, `ga4_pageviews`, `fp_conversions`, `synced_at`.
2. **`analytics_gsc_page_queries`** — *Performa Kata Kunci & Halaman Organik Google (`INDEX (property_id, metric_date)`, `INDEX (property_id, page_path)`)*:
   - Kolom: `property_id`, `metric_date`, `page_path`, `query_text`, `impressions`, `clicks`, `ctr`, `avg_position` (`UNIQUE (property_id, metric_date, page_path, query_text)`).
3. **`analytics_ga4_dimensions`** — *Breakdown Sumber Trafik, Perangkat, Kota & Halaman Populer (`PRIMARY KEY (property_id, metric_date, dim_type, dim_key)`)*:
   - Kolom: `property_id`, `metric_date`, `dim_type` (`channel` | `source_medium` | `device` | `city` | `page_path`), `dim_key`, `active_users`, `sessions`, `engaged_sessions`, `pageviews`, `event_count`.
4. **`analytics_fp_events_daily`** — *Counter Konversi Bisnis Internal Kebal AdBlocker (`PRIMARY KEY (property_id, metric_date, event_key, target_slug)`)*:
   - Kolom: `property_id`, `metric_date`, `event_key` (`boq_calculated` | `survey_booking` | `wa_click` | `crm_deal_won` | `tool_used` | `game_played` | `paper_pdf_download` | `tax_simulated`), `target_slug`, `hit_count`.
   - *Efisiensi I/O:* Tidak pernah menambah baris baru per pengunjung; hanya menjalankan `INSERT ... ON CONFLICT DO UPDATE SET hit_count = hit_count + 1` (maksimal puluhan baris per hari!).
5. **`analytics_sync_runs`** — *Log Kesehatan & Observabilitas Sinkronisasi API*:
   - Kolom: `id`, `source_type` (`gsc` | `ga4`), `property_id`, `window_start`, `window_end`, `rows_upserted`, `status` (`ok` | `partial` | `error`), `message`, `duration_ms`, `executed_at`.
6. **`seo_pages_registry`** *(Fase 9B)* — *Katalog Halaman & Override Metadata Terstruktur (`PRIMARY KEY (property_id, page_key)`)*:
   - Kolom: `property_id`, `page_key`, `url_path`, `lang`, `delivery_mode` (`php_hook` | `static_html` | `nextjs_rsc`), `source_file`, `detected_h1`, `baseline_title`, `baseline_description`, `override_title`, `override_title_en`, `override_description`, `override_og_image`, `override_robots`, `faq_schema_json`, `focus_query`, `is_money_page`, `status` (`baseline` | `draft` | `published`), `updated_by`, `updated_at`.
7. **`seo_revisions`** *(Fase 9B)* — *Audit Trail & Snapshot Rollback 1-Klik*:
   - Kolom: `id`, `property_id`, `page_key`, `revision_no`, `action_type` (`publish` | `draft` | `rollback` | `experiment_start`), `before_json`, `after_json`, `note`, `actor_username`, `actor_ip`, `created_at`.
8. **`seo_experiments`** *(Fase 9D)* — *Pelacak Uji Dampak CTR 14-Hari Sebelum vs Sesudah*:
   - Kolom: `id`, `property_id`, `page_key`, `revision_id`, `target_query`, `change_date`, `eval_end_date`, `pre_14d_impressions`, `pre_14d_clicks`, `pre_14d_ctr`, `pre_14d_pos`, `post_14d_impressions`, `post_14d_clicks`, `post_14d_ctr`, `post_14d_pos`, `verdict` (`running` | `winner` | `neutral` | `negative` | `reverted`), `created_by`, `created_at`.

---

### 10.3 Kontrak Endpoint API Baru (`marketing/api.php`) & Matriks Otorisasi Server-Side

Seluruh endpoint mutasi (`POST`) wajib melewati pemeriksaan autentikasi sesi `v8.1`, validasi token CSRF `256-bit` (`hash_equals`), batas body JSON `512 KB`, dan pengecekan ganda `Role × Scope`:

| Endpoint (`?action=...`) | Metode | Fase | Minimum Role | Validasi Scope (`user.scopes`) | Fungsi & Rate-Limit |
| :--- | :---: | :---: | :--- | :--- | :--- |
| `bootstrap` *(Diperkeras)* | `GET` | **9A** | Semua login | Partisi dinamis: kirim data CRM **hanya jika** punya `b2b_crm`/`*`; kirim metadata daftar `allowed_properties` untuk Workspace 2. | Memuat state awal sesuai hak akses tanpa membocorkan JSON lintas divisi. |
| `user_save` *(Diperluas)* | `POST` | **9A** | `ceo` / `admin` | `["*"]` (CEO tetap dilarang mengedit akun `admin`) | Menyimpan `role` sekaligus array `scopes` (`b2b_crm`, `teknogame`, `teknotools`, dll.). |
| `analytics_config_save` / `analytics_test_connection` | `POST` | **9A** | `admin` | `["*"]` | Simpan Service Account JSON (enkripsi `AES-256-GCM` `v2:`), daftar pemetaan GA4 Property ID (`565390864`, `571573158`, GA4 Game) & GSC URL (`https://teknotama.com/`), serta tes koneksi read-only (`5 req/10m`). |
| `analytics_dashboard` | `GET` | **9A** | `viewer`+ | Wajib `property_id` $\in$ `user.scopes` (atau `all` khusus pemilik `*` / multi-scope, di-filter `WHERE property_id IN (...)`) | Mengembalikan KPI periode + delta periode sebelumnya, deret waktu harian, top keywords GSC, sumber trafik/perangkat GA4, konversi first-party, & garis anotasi SEO dari SQLite lokal (`< 10 ms`). |
| `analytics_sync_now` | `POST` | **9A** | `manager`+ | Hanya sinkronisasi properti di dalam `user.scopes` | Memicu penarikan inkremental GSC & GA4 (dilindungi cooldown & rate-limit `6 req/jam` agar kuota Google API aman). |
| `seo_pages_list` & `seo_page_detail` | `GET` | **9B** | `viewer`+ | Wajib `property_id` $\in$ `user.scopes` | Daftar seluruh halaman pada subfolder beserta status SEO, skor keselarasan `<h1>`, metrik GSC 28 hari halaman tersebut, & riwayat revisi. |
| `seo_page_save_draft` | `POST` | **9B** | `staff`+ | Wajib `property_id` $\in$ `user.scopes` | Menyimpan draf usulan `<title>`, `<meta description>`, OG, atau FAQ Schema tervalidasi untuk ditinjau Lead/CEO. |
| `seo_page_publish` & `seo_page_rollback` | `POST` | **9B/9C** | `manager`+ | Wajib `property_id` $\in$ `user.scopes` (`noindex` pada *money page* wajib `admin` double-confirm) | Validasi ketat guardrail → backup snapshot → tulis ke compiled adapter / HTML / RSC `__next_f` → catat `seo_revisions` + anotasi grafik (`20 req/10m`). |
| `seo_export_git_patch` | `GET` | **9B/9C** | `admin` / `manager` | Wajib `property_id` $\in$ `user.scopes` | Mengunduh bundel JSON/HTML perubahan SEO statis (`/` & `/games/`) agar repo Git lokal developer selalu sinkron 100%. |
| `copilot_striking_distance` & `copilot_trend_brief` | `GET`/`POST` | **9D** | `staff`+ (generate), `manager`+ (approve) | Wajib `property_id` $\in$ `user.scopes` | Menampilkan daftar peluang GSC posisi `4–20` & tren relevan per subfolder, membuat saran AI (0 PII, Zero-Waste Cache), dan memulai eksperimen CTR 14 hari saat di-*Approve*. |

---

### 10.4 Rincian Eksekusi Tahap-demi-Tahap & Penanganan Fakta Lapangan

#### Tahap 1 — Eksekusi **Fase 9A** (*Fondasi Single-Door Dual-Workspace, RBAC Label User, & Unified Analytics Hub*)
1. **Lapisan RBAC 2D & Partisi Keamanan `bootstrap`:**
   - Implementasikan `includes/rbac_scopes.php`. Pastikan akun tanpa field `scopes` di `users.json` otomatis terpetakan aman (`admin`/`ceo` → `["*"]`, `manager`/`staff` → `["b2b_crm"]`).
   - Pasang guard `tkt_mkt_require_scope($user, 'b2b_crm')` di seluruh endpoint CRM lama serta partisi respons `bootstrap` sehingga akun khusus sub-portal (mis. `scopes: ["teknogame"]`) menerima `0` data CRM B2B.
2. **Konektor Murni PHP ke GSC & GA4 (`includes/google_api_client.php`):**
   - **Tanpa library Composer:** Gunakan `openssl_sign($jwtHeaderPayload, $signature, $privateKeyPem, OPENSSL_ALGO_SHA256)` untuk menukar *Assertion JWT* ke `https://oauth2.googleapis.com/token` (scope read-only `webmasters.readonly` & `analytics.readonly`), simpan access token di memori/cache terenkripsi selama `3.300` detik.
   - **Router Path Otomatis dari `Tekno Main` (`565390864`) & GSC (`https://teknotama.com/`):**
     - Setiap baris data GSC (`page` URL) dan GA4 (`pagePath` dengan filter wajib `hostName == "teknotama.com"` untuk membuang polusi `/Work/pakBram/...`) dipetakan secara deterministik berdasarkan prefix URL:
       - `/games/*` → `teknogame`
       - `/teknotools/*` → `teknotools` *(mendukung pembacaan dari `Tekno Main 565390864` atau override Property khusus `571573158` agar tidak dihitung ganda!)*
       - `/teknoresearch/*` → `teknoresearch`
       - `/teknotaxai/*` → `teknotaxai`
       - `/` & halaman `.html` root B2B (mengecualikan `/marketing/*`, `/admin-testimoni.html`, `/Work/*`) → `company_profile`.
   - **Penanganan Khusus GA4 `TeknoGame`:** Menyediakan kolom `GA4 Property ID Override per Subfolder` di `Pengaturan → Integrasi` (jika tim memiliki akses ke properti pemilik `G-BB3GKDLTSQ`) **sekaligus** opsi 1 baris tambahan `gtag('config', 'G-C7DB0J5TH0')` di `.github/scripts/optimize_games_seo.py` agar trafik `/games/` otomatis hidup di stream `Tekno Game` (`16391017385`) pada `Tekno Main` (`565390864`).
3. **First-Party Business Conversion Counter:**
   - Tambahkan fungsi ringan `tkt_track_fp_conversion($propertyId, $eventKey, $slug)` yang melakukan `UPSERT` angka harian ke SQLite (contoh: otomatis mencatat `survey_booking` & `boq_calculated` di root, `crm_deal_won` dari `/marketing/`, serta endpoint internal same-origin ber-throttle untuk `tool_used`, `paper_pdf_download`, `tax_simulated`, dan `game_played`).
4. **UI/UX Dual-Workspace & Dashboard Analitik (`DESIGN.md` Bagian 8):**
   - Tambahkan *Workspace Switcher* di header sidebar, filter pill subfolder sesuai label user, pilih rentang waktu (`7 Hari`, `28 Hari`, `90 Hari`, `Custom` + perbandingan periode sebelumnya), 6 kartu KPI utama, grafik garis ganda interaktif (SVG murni lokal tanpa CDN), tabel *Top Keywords & Halaman*, *Acquisition & Device Breakdown*, serta tombol **`Ekspor CSV / Cetak Laporan PDF`**.

#### Tahap 2 — Eksekusi **Fase 9B** (*Guardrailed SEO CMS & Rollback untuk Zona PHP 8.3 + Root B2B*)
1. Pemindai otomatis membaca `sitemap.xml` (10 URL B2B), `teknotools/sitemap.xml`, `teknoresearch/sitemap.xml`, dan `teknotaxai/sitemap.xml` beserta tag `<title>`, `<meta description>`, dan `<h1>` aktual tiap halaman ke tabel `seo_pages_registry`.
2. Membangun UI *Sticky Master-Detail SEO Editor* (`4:8`) dengan *Live Google SERP Pixel Preview* (Desktop & Mobile), indikator keselarasan `<title>` ↔ `<h1>`, form terstruktur `FAQPage` JSON-LD, kunci tag vital, riwayat versi, dan tombol **`Kembalikan Versi Sebelumnya (1-Klik)`**.
3. Memasang hook pembacaan compiled override `< 0.1 ms` di `teknotools/includes/seo.php`, `teknoresearch/src/SeoBuilder.php` (dengan penjaga bahasa Inggris & Scholar `citation_*`), dan `teknotaxai/includes/Seo/MetaBuilder.php`, serta *Safe Static HTML Publisher* ber-backup otomatis untuk ke-10 halaman `.html` Company Profile root.

#### Tahap 3 — Eksekusi **Fase 9C** (*Adapter SEO `/games/` Kompatibel CI Next.js 19*)
1. Menyimpan override SEO `teknogame` ke manifest terstruktur `games/seo_overrides.json` (dan salinan master di `marketing/data/seo_compiled/teknogame.json`).
2. Menerapkan perubahan ke file HTML statis `/games/` menggunakan fungsi sinkronisasi ganda (memperbarui tag `<head>` HTML **dan** payload React Server Component `__next_f` / `__next.*.txt` agar bebas *React 19 Hydration Error*) serta memperbarui `.github/scripts/optimize_games_seo.py` agar membaca override tersebut setiap kali GitHub Actions `sync-games.yml` berjalan pukul `00:00 WIB`.

#### Tahap 4 — Eksekusi **Fase 9D** (*Smart SEO Copilot: Striking-Distance CTR 14-Hari & Trend-to-FAQ*)
1. Mesin analitik memindai `analytics_gsc_page_queries` untuk mencari halaman berposisi `4.0–20.0` dengan impresi tinggi namun CTR di bawah benchmark posisi, serta memantau *Rising Queries* (+50% WoW) & RSS Google Trends Indonesia yang cocok dengan kamus topik masing-masing subfolder.
2. Menyajikan rekomendasi revisi `<title>`/`<meta description>` dan paket **FAQ Schema / Content Brief** lewat `includes/ai_proxy.php` (dengan *Zero-Waste Cache* agar hemat token), dieksekusi hanya melalui tombol **`Setujui & Mulai Uji 14 Hari`**, lalu dievaluasi otomatis `14 hari sebelum vs 14 hari sesudah` dengan tombol *1-Click Revert* bila CTR turun.

---

### 10.5 SOP 5 Menit Setup Koneksi Google Cloud Service Account (`Rp 0`, `Read-Only`)

Karena akun **`muhammadfarrel831@gmail.com`** sudah terverifikasi sebagai **Verified Owner** GSC `https://teknotama.com/` dan **Admin** GA4 `Tekno Main` (`565390864`), saat Fase 9A selesai di-deploy nanti hanya diperlukan pengaturan sekali seumur hidup (5 menit):

1. Buka **Google Cloud Console (`console.cloud.google.com`)** → buat project gratis (mis. `teknotama-analytics-hub`) → aktifkan 2 API gratis: **`Google Search Console API`** dan **`Google Analytics Data API`**.
2. Buka **IAM & Admin → Service Accounts → `+ Create Service Account`** (beri nama `teknotama-readonly`, tanpa perlu role Cloud tambahan) → tab **Keys → Add Key → Create new key (`JSON`)** → file `.json` terunduh ke laptop.
3. Salin alamat email Service Account tersebut (`teknotama-readonly@...iam.gserviceaccount.com`), lalu undang sebagai pembaca:
   - **Di Google Search Console (`https://teknotama.com/`):** `Settings → Users and permissions → Add user` → tempel email tadi → pilih **`Restricted`** (atau `Full` read-only).
   - **Di Google Analytics 4 (`Tekno Main` `565390864` & properti sub-portal lain bila dipakai terpisah):** `Admin → Property access management → + Add users` → tempel email tadi → pilih **`Viewer`**.
   - *(Sekalian 1-klik opsional di GA4 `Tekno Main`):* `Admin → Search Console links → Link` → hubungkan ke `https://teknotama.com/`.
4. Masuk ke `https://teknotama.com/marketing/` sebagai `Admin IT` → buka `Pengaturan → Integrasi Analitik Google` → tempel isi file JSON Service Account & Property ID `565390864` → klik **`Tes Koneksi & Tarik Data 28 Hari Pertama`**.

---

### 10.6 Matriks Pengujian Otomatis & Kriteria Lulus (`Definition of Done` Tiap Fase)

Tidak ada satu pun fase yang boleh di-commit/deploy ke produksi sebelum lulus ** seluruh 6 gerbang verifikasi** berikut:
1. **Lint & Kompatibilitas Runtime Server:** `php -l` pada seluruh file `.php`, verifikasi bebas sintaks PHP `8.4`/`8.5` (kompatibel `ea-php83` `8.3.37` di subfolder dan `ea-php72` `7.2.34` di `teknotama_api.php`), serta `node --check` pada seluruh file `.js`.
2. **Regresi Penuh `13/13` Suite Eksisting (`v2.0`–`v8.1`):** Seluruh 9 suite PHP unit (`test_v81_security.php` `87/87`, `test_v8_prospecting.php` `48/48`, `test_v7_automation.php` `50/50`, `test_v6_rbac_trash.php`, dst.) + 4 suite Chrome E2E (`test_v81_security_e2e.mjs` `36/36`, `test_v8_ui_e2e.mjs` `49/49`, dst.) wajib **`100% PASS`**.
3. **Suite Keamanan Multi-Tenant & Anti-SQLi Baru (`test_v9_rbac_analytics.php`):**
   - Verifikasi user `scopes: ["teknogame"]` menerima `0` data CRM di `bootstrap`, ditolak `HTTP 403` pada seluruh 30+ endpoint CRM, dan ditolak `HTTP 403` saat meminta `property_id=teknotools` atau `company_profile`.
   - Verifikasi *fuzzing* parameter tanggal/dimensi/order SQLite bebas SQL Injection (`ATTR_EMULATE_PREPARES => false`) dan akses langsung HTTP ke `data/analytics_hub.sqlite3` ditolak `HTTP 403`.
4. **Suite Integritas SEO & Anti-XSS (`test_v9_seo_cms.php` — Fase 9B/9C):**
   - Verifikasi injeksi `<script>`, penutup `</script>` di JSON-LD, domain canonical eksternal, penghapusan tag `GTM-K8MSKHH7` / GSC / AdSense / Scholar `citation_*`, serta uji keselarasan payload RSC `__next_f` React 19 dan `1-Click Rollback` berfungsi 100%.
5. **Suite Headless Chrome E2E & 5-Viewport (`test_v9_ui_e2e.mjs`):**
   - Verifikasi `0` pelanggaran `Content-Security-Policy`, `0` request CDN eksternal, `0` console error JS, aturan *1 Primary Brand CTA*, dan `0px` horizontal overflow pada `360×640`, `400×738`, `768×1024`, `1024×768`, dan `1440×900`.
6. **Audit Kebersihan Git (`git status`):** Memastikan tidak ada file rahasia, `.sqlite3`, `.app_key`, atau data `.json` yang ikut masuk ke Git sebelum membuat Deployment Manifest untuk Ops Agent.

---

## 11. Ringkasan Implementasi, Inventaris File & Hasil Verifikasi (`v9.0` — 25 Des 2026)

Seluruh **Fase 9A, 9B, 9C, dan 9D** telah selesai diimplementasikan dan diverifikasi secara lokal dengan **0 regresi** terhadap `v1.0–v8.1` serta **0 perubahan manual** di dalam folder `games/`.

### 11.1 Inventaris Berkas Baru & Diubah (`v9.0`)
| Path Relatif | Aksi | Ukuran Lokal | Peran / Perubahan Utama |
| :--- | :---: | ---: | :--- |
| `marketing/includes/rbac_scopes.php` | **UPLOAD** | `11.722 B` | Katalog RBAC 2D (`Role × Property Scope Labels`), normalisasi backward-compatible `users.json`, `tkt_mkt_require_scope()`, & pemetaan path ke properti. |
| `marketing/includes/analytics_store.php` | **UPLOAD** | `44.074 B` | Gudang `PDO` SQLite3/MySQL 8 tabel (`ATTR_EMULATE_PREPARES => false`, `busy_timeout=5000`, `journal_mode=DELETE`), dashboard query engine, keyword flags, & drain `fp_root_events.json`. |
| `marketing/includes/google_api_client.php` | **UPLOAD** | `29.555 B` | Klien JWT `RS256` murni PHP (`openssl_sign()`), allowlist `*.googleapis.com` anti-SSRF, fetcher GSC + GA4 (`hostName == "teknotama.com"` + override subfolder), & `analytics_sync.lock`. |
| `marketing/includes/seo_registry.php` | **UPLOAD** | `44.419 B` | Pemindai inventaris `sitemap.xml`, guardrail XSS/OG/canonical/money-page-`noindex`, skor SERP/H1, backup + publisher HTML statis root, adapter Next.js 19 HTML + RSC (`__next_f` / `__next.*.txt`), revision log, `1-Click Rollback`, & export patch Git. |
| `marketing/includes/seo_copilot.php` | **UPLOAD** | `26.568 B` | Detektor *GSC Striking-Distance* (`pos 4–20`), filter Google Trends ID + Rising Queries, *Zero-Waste AI Cache* (`seo_copilot_cache.json`), generator CTR/FAQ HITL, & eksperimen 14 hari + `1-Click Revert`. |
| `marketing/assets/analytics-hub.js` | **UPLOAD** | `64.695 B` | UI *Workspace 2*: grafik garis ganda SVG murni + pin anotasi SEO, `apiGetQuery()` (`URLSearchParams`), Keywords filters, Sticky Master-Detail SEO Editor + Live SERP Pixel Preview, Copilot, & Admin GA4/GSC form. |
| `marketing/includes/auth.php` | UPDATE | `37.031 B` | Menambahkan peran `viewer` (`Pengamat / Analis`), mempertahankan label `Marketing` & `Ketua Marketing`, serta menyertakan `scopes`, `allowed_properties`, & `default_workspace` di profil sesi. |
| `marketing/includes/bootstrap.php` | UPDATE | `29.703 B` | Memuat konfigurasi GSC/GA4/MySQL & dekripsi/enkripsi `v2:` untuk `google_sa_json` & `analytics_mysql_pass`. |
| `marketing/api.php` | UPDATE | `208.741 B` | Partisi penuh `bootstrap` CRM (`0` byte data CRM untuk user non-CRM), gate `b2b_crm` pada `doc_view`/`doc_upload`/CSV/30+ action CRM, endpoint `user_update_scopes`, `analytics_*`, `seo_*`, `copilot_*`, hook `crm_deal_won`, & `auto_tick` sync. |
| `marketing/index.php` | UPDATE | `209.060 B` | *Adaptive Dual-Workspace Switcher*, `#nav-workspace-crm` & `#nav-workspace-hub`, 4 view Workspace 2, `#analytics-integrations-form`, `#modal-user-scopes`, & cache-buster `?v=20261225`. |
| `marketing/assets/app.js` | UPDATE | `282.545 B` | Bridge `window.__TKT_MKT_BRIDGE__`, `applyWorkspaceChrome()`, badge scope & tombol `Label Akses`. |
| `marketing/assets/tailwind.min.css` | UPDATE | `39.079 B` | Rebuild lokal Tailwind v3.4.17 mencakup kelas Workspace 2. |
| `marketing/.htaccess` & `marketing/.gitignore` | UPDATE | `1.935 B` / `363 B` | Blokir `HTTP 403` & abaikan Git untuk `*.db`, `*.sqlite*`, `*-wal`, `*-shm`, `*-journal`, `seo_compiled/`, `seo_backups/`, `fp_root_events.json`. |
| `teknotama_api.php` | UPDATE | `81.855 B` | `teknotama_record_fp_root_event()` kompatibel **PHP `7.2.34`** (antrean atomik `marketing/data/fp_root_events.json` untuk `booking` & `track_boq`). |
| `teknotools/includes/seo.php` & `views/layouts/header.php` | UPDATE | `9.336 B` / `23.594 B` | Hook baca-saja `< 0.1 ms` `tkt_apply_seo_hub_override()` (*no-op* bila file JSON tidak ada). |
| `teknoresearch/src/SeoBuilder.php` | UPDATE | `17.735 B` | Hook baca-saja `applySeoHubOverride()` (menjaga metadata Inggris & tag Google Scholar `citation_*`). |
| `teknotaxai/includes/Seo/MetaBuilder.php` | UPDATE | `17.891 B` | Hook baca-saja `applySeoHubOverride()`. |
| `.github/scripts/optimize_games_seo.py` | UPDATE | `35.160 B` | Fungsi `apply_seo_overrides(games, active_categories)` membaca `games/seo_overrides.json` / `marketing/data/seo_compiled/teknogame.json` sebelum `write_sitemap()`. |

### 11.2 Matriks Verifikasi Lengkap (`15/15` Suite + Audit Sibling)
| Kategori / Suite Pengujian | Hasil Terverifikasi | Catatan Cakupan |
| :--- | :---: | :--- |
| Lint & Kompatibilitas PHP (`php -l`, `check_mkt_php83.php`, `verify_php72_all.php`) | **14/14 & 18/18 PASS** | Bebas sintaks PHP `8.4`/`8.5`; root `teknotama_api.php` aman `7.2.34`–`8.3.37`. |
| Sintaks JS & Python (`node --check`, `py_compile`) | **PASS** | `app.js`, `analytics-hub.js`, & `optimize_games_seo.py` bersih. |
| `test_v9_full.php` *(Suite Baru v9.0 Backend)* | **77/77 PASS** | RBAC 2D, isolasi `bootstrap`, cross-scope `403`, viewer `403`, JWT RS256, `v2:` encryption, SQLi fuzz, static root HTML publish/rollback, Next.js RSC sync, PHP hooks, & Copilot 14d experiment. |
| `test_v9_ui_e2e.mjs` *(Suite Baru v9.0 Chrome E2E)* | **41/41 PASS** | Switcher, SVG 2-series chart, Keywords, SERP preview, 1 Primary CTA `#d9141d`, Copilot, **20/20** viewport overflow (`360×640`–`1440×900`), `0` CSP/CDN/JS errors. |
| `test_v81_security.php` & `test_v81_security_e2e.mjs` | **87/87 & 36/36 PASS** | Seluruh kontrol `SEC-01`–`SEC-20` & CSP ketat utuh. |
| `test_v8_prospecting.php` & `test_v8_ui_e2e.mjs` | **48/48 & 49/49 PASS** | Multi-source prospecting & 5-viewport `v8.0` utuh. |
| `test_v7_automation.php` | **50/50 PASS** | AES-256-GCM `v2:`, SMTP SSRF/TLS, Zero-Waste AI, & auto-tick utuh. |
| `test_v6_rbac_trash.php` & `test_v6_ui_e2e.mjs` | **104/104 & 33/33 PASS** | 4-tier RBAC (+ `viewer`), Kotak Sampah, & `360×640` 9-view `offenders: []` utuh. |
| `test_v4_forgot_pw.mjs` | **20/20 PASS** | Dual Forgot Password & Keamanan Akun utuh. |
| `test_research_unit.php`, `test_v2_backend.php`, `test_v3_backend.php`, `test_v4_unit.php`, `test_v5_session.php` | **5/5 PASS** | Regresi `v2.0–v5.0` utuh. |
| Audit Sub-Portal Sibling (`teknotools`, `teknoresearch`, `optimize_games_seo.py`) | **PASS** | `teknotools` (99 compat, 46 SEO, 52/52 unit); `teknoresearch` (36 compat, 24 SEO); fixture Python Next.js HTML+RSC sync PASS. |

### 11.3 Checklist Pasca-Deploy Produksi (`v9.0`)
1. Pastikan file runtime baru dikecualikan dari Git & Deployment Manifest (`marketing/data/analytics_hub.sqlite3*`, `marketing/data/seo_compiled/*`, `marketing/data/seo_backups/*`, `marketing/data/fp_root_events.json`, `marketing/data/analytics_sync.lock`).
2. Ikuti **SOP 5 Menit Service Account** (Bagian 10.5) lalu isi `Google Service Account JSON` & `GA4 Property ID 565390864` di **`Pengaturan → Integrasi Analitik Google`** (khusus `Admin IT`), kemudian jalankan **`Tes Koneksi & Sinkronisasi`** (atau aktifkan `PDO MySQL` bila kelak volume meningkat).
3. Untuk akun PIC sub-portal baru (mis. `teknogame`), buat user dengan centang **Label Akses** `teknogame` saja agar antarmuka terkunci bersih pada Workspace 2 tanpa akses CRM B2B.

### 11.4 Patch `v9.0.1` — Mode Utama Google OAuth2 Read-Only (`25 Des 2026`)
Karena GSC/GA4 menolak penambahan Service Account baru (`*.iam.gserviceaccount.com` → `"email tidak ditemukan"`), `v9.0.1` menambahkan autentikasi **OAuth2 Read-Only (`webmasters.readonly` + `analytics.readonly` + `userinfo.email`)** sebagai mode utama (tanpa perlu mengundang email ke GSC/GA4), sambil mempertahankan Service Account sebagai fallback. Menggunakan alur *two-hop* kompatibel `SameSite=Strict` & Strict CSP (0 inline `<script>`), enkripsi `AES-256-GCM v2:` untuk `client_secret`/`refresh_token`/`code`, user-binding anti Login CSRF, & single-use state (`test_v901_oauth.php` **`28/28 PASS`**, `test_v9_full.php` **`77/77 PASS`**, `test_v9_ui_e2e.mjs` **`41/41 PASS`**, `test_v81_security.php` **`87/87 PASS`**, `test_v81_security_e2e.mjs` **`36/36 PASS`**).

---

## 12. Blueprint Arsitektur `v9.1` — Augmented Analytics & Decision Intelligence Engine (*Automated Data Analyst & Data Scientist*)

**Tanggal Perencanaan:** 27 Desember 2026  
**Status:** `IMPLEMENTED & TERVERIFIKASI LOKAL (27 Des 2026 — SIAP COMMIT & DEPLOY FTPS)`  
**Dokumen Pendamping:** [DESIGN.md (Bagian 9 — UI/UX 2-Lapis & Meja Kerja Analis)](./DESIGN.md) &bull; [SECURITY.md (Bagian 9 — `TB-10` & `SEC-V91-01`..`05`)](./SECURITY.md) &bull; [IMPLEMENTATION_PLAN.md (Bagian 11)](./IMPLEMENTATION_PLAN.md)

### 12.1 Evaluasi Umpan Balik Mentor & Pemetaan Kematangan Analitik (*Gartner Maturity Model*)

Evaluasi Mentor Magang pada rilis awal `v9.0` menyoroti bahwa tampilan `Trafik & Konversi` **masih terasa seperti memindahkan (*copy-paste*) tabel dari GA4**, belum menghasilkan pengetahuan/keputusan baru yang secara nyata meringankan beban kerja **Data Analyst** perusahaan.

Evaluasi tersebut selaras penuh dengan literatur industri (*Gartner Augmented Analytics*, *Amplitude Automated Insights*, *Mixpanel Root-Cause*, *Adobe Contribution Analysis*): dashboard analitik konvensional berhenti di **Tingkat 1 (*Descriptive* — "Apa yang terjadi?")**, sehingga manusia masih dipaksa melakukan perhitungan silang manual untuk menemukan penyebab, anomali, proyeksi, dan prioritas tindakan.

Pada `v9.1`, portal ditingkatkan ke **Tingkat 2, 3, dan 4** melalui pemisahan peran komputasi yang tegas:

| Tingkat Kematangan | Pertanyaan Bisnis yang Dijawab Otomatis | Disiplin Ilmu | Implementasi pada `Tekno AI Marketing v9.1` |
| :--- | :--- | :--- | :--- |
| **1. Descriptive** *(v9.0 Eksisting)* | *"Berapa tayangan, klik, dan pengunjung 28 hari terakhir?"* | Reporting / BI Dasar | 6 Kartu KPI, grafik deret waktu GSC + GA4, tabel keyword & dimensi. |
| **2. Diagnostic** *(Baru — v9.1)* | *"Mengapa trafik/klik minggu ini naik atau turun? Subfolder, perangkat, channel, atau halaman mana penyebab utamanya?"* | **Automated Data Analyst** | **Variance Contribution Decomposition** & **Dekomposisi Dua-Faktor Kitagawa-Oaxaca** ($\Delta \text{Volume Impresi}$ vs $\Delta \text{Daya Tarik CTR/Posisi}$). |
| **3. Predictive** *(Baru — v9.1)* | *"Apakah lonjakan/penurunan hari ini normal atau anomali statistik? Halaman mana yang diam-diam mulai layu? Berapa proyeksi 14 hari ke depan?"* | **Automated Data Scientist** | **Day-of-Week Stratified Modified Z-Score (MAD)**, **3-Window Monotonic SEO Content Decay**, & **Damped Holt Seasonal Forecasting (14 Hari + 80% Confidence Band)**. |
| **4. Prescriptive** *(Baru — v9.1)* | *"Halaman mana yang konversi produknya tinggi tapi kurang trafik? Aksi mana yang memberi dampak bisnis terbesar minggu ini?"* | **Decision Intelligence** | **Cross-Database 4-Quadrant Product & Funnel Friction Matrix** (mengawinkan GSC + GA4 + DB Produk Riil) & **Impact-Scored Action Queue**. |

> [!IMPORTANT]
> **Prinsip Emas Industri (*Deterministic Math First, AI Narrative Second*):**
> Mesin LLM **dilarang keras** diminta menebak tren atau menghitung statistik dari tabel mentah. Seluruh angka varians, skor anomali, kuadran konversi, dan interval prediksi **dihitung 100% secara deterministik oleh modul matematika murni PHP (`< 15 ms`)** lengkap dengan tabel bukti hitungannya (*"Show Your Work"*). LLM (opsional, dengan *Zero-Waste Cache*) hanya berperan menerjemahkan objek hasil matematika valid ke ringkasan eksekutif, disertai **Disclaimer Verifikasi Silang (*Mandatory Human Cross-Check*)** yang permanen.

---

### 12.2 Arsitektur Fusi Data 3-Lapis & Jembatan Baca-Saja Lintas-Database (*Zero-Mutation, Zero-Leakage*)

Keunggulan struktural portal internal `/marketing/` dibanding Google Analytics 4 adalah posisinya di server yang sama (`/public_html/`) dengan database operasional seluruh sub-portal PT Teknotama. `v9.1` menyatukan **3 lapis kebenaran data** tanpa mengubah satu pun skema atau file database produk sibling:

```mermaid
flowchart TB
    subgraph L1["Lapis 1 & 2: Gudang Rollup Lokal (marketing/data/analytics_hub.sqlite3)"]
        GSC["GSC Pre-Click\nImpressions, Clicks, CTR, Position\nper Subfolder x Halaman x Keyword"]
        GA4["GA4 Post-Click (hostName == teknotama.com)\nActive Users, Engaged Sessions,\nChannel, Device, City, PagePath"]
        FP["First-Party Events Queue\nboq_calculated, survey_booking,\ncrm_deal_won"]
    end

    subgraph L3["Lapis 3: Read-Only Aggregate Product Truth Bridge (Zero PII, Zero Write/Lock)"]
        CRM["marketing/data/leads.json\nHanya agregat anonim per tanggal:\ninbound_leads, quoted_leads, won_deals"]
        TT["teknotools/data/{teknotools,teknotools_auth}.sqlite3\nPDO SQLite Read-Only (mode=ro):\ntkt_usage_counters per tool_id,\ntkt_users delta, tkt_pro_waitlist, tool_votes"]
        TX["teknotaxai/data/teknotaxai.sqlite3\nPDO SQLite Read-Only (mode=ro):\ntelemetry_daily hits & avg_latency_ms,\ndaily_ai_usage requests"]
        TR["teknoresearch/content + data/store\nRead-only JSON:\npublished_papers_count & PDF hits"]
    end

    subgraph Engine["Mesin Decision Intelligence PHP 8.3 (includes/decision_intelligence.php)"]
        SCOPE["Filter Ketat RBAC 2D\nWHERE property_id IN (user.allowed_properties)"]
        MATH["5 Mesin Statistik Deterministik (< 15 ms)\n1. Contribution & Kitagawa Decomposition\n2. Weekday/Weekend MAD Anomaly & Decay\n3. 4-Quadrant Traffic vs Business Value\n4. Damped Holt 14-Day Forecast + RMSE Band\n5. Subfolder Health Score & ICE Action Queue"]
    end

    subgraph UI["Penyajian 2-Lapis + Tata Kelola Verifikasi (assets/analytics-hub.js)"]
        BIZ["Lapis 1: Bahasa Bisnis Eksekutif\nKesimpulan Utama, 3 Kartu Prioritas,\nGrafik Proyeksi SVG, & Tombol Aksi 1-Klik"]
        WB["Lapis 2: Meja Kerja Analis ('Show Your Work')\nRumus, Parameter (N, Median, MAD, RMSE),\nTabel Bukti Mentah & Ekspor CSV"]
        DISC["Banner & Footer Permanen:\nDisclaimer Wajib Cross-Check Data Analyst"]
    end

    GSC --> SCOPE
    GA4 --> SCOPE
    FP --> SCOPE
    CRM --> SCOPE
    TT --> SCOPE
    TX --> SCOPE
    TR --> SCOPE
    SCOPE --> MATH
    MATH --> BIZ
    MATH --> WB
    BIZ --> DISC
    WB --> DISC
```

#### Kontrak Teknis Jembatan Baca-Saja Lintas-Subfolder (*Non-Destructive Sibling Contract*)
1. **Koneksi SQLite Sibling Murni Read-Only (`mode=ro` / `SQLITE_OPEN_READONLY`):**
   - Saat membaca `teknotools/data/teknotools.sqlite3`, `teknotools/data/teknotools_auth.sqlite3`, dan `teknotaxai/data/teknotaxai.sqlite3`, adapter wajib memeriksa `is_file($dbPath) && is_readable($dbPath)` terlebih dahulu (agar tidak pernah membuat file SQLite kosong baru!), membuka koneksi dengan flag **`SQLITE3_OPEN_READONLY`** (ekstensi `SQLite3` native atau `PDO` `sqlite:file:...?mode=ro` dengan fallback aman), menyetel `busyTimeout(2000)`, dan **dilarang keras** menjalankan `PRAGMA journal_mode`, `CREATE`, `INSERT`, `UPDATE`, atau `DELETE`.
   - Seluruh pembacaan dibungkus `try { ... } catch (Throwable $e) { ... }` sehingga jika suatu sub-portal sedang dalam perawatan atau tabelnya belum diinisialisasi di lingkungan uji, dashboard tetap berjalan `100%` normal dengan nilai fallback `0` dan status sumber transparan (`source_status: "unavailable"`).
2. **Agregasi Murni Tanpa PII (*Strict Zero-PII Projection*):**
   - Query `SELECT` ke database sibling hanya boleh mengambil `COUNT(*)`, `SUM(...)`, tanggal (`YYYY-MM-DD`), dan `tool_id` / `event_type` — **tidak pernah** memilih kolom `email`, `display_name`, `password_hash`, `ip_hash`, `note`, `company_name`, `pic_name`, atau `whatsapp`.
3. **Isolasi Penuh `user.scopes` (Anti-Data-Leakage Antar-Label):**
   - Jembatan `leads.json` hanya dipanggil bila `company_profile` ada di dalam `$targetProps` yang sudah lolos `tkt_mkt_require_property_scope($user, ...)`, dan hanya mengembalikan **angka agregat tahap corong** (0 nama perusahaan/nilai proyek).
   - Jembatan `teknotools` hanya dipanggil bila `teknotools` $\in$ `$targetProps`; jembatan `teknotaxai` hanya dipanggil bila `teknotaxai` $\in$ `$targetProps`. Akun PIC `teknogame` mustahil memicu pembacaan maupun menerima satu angka pun dari `teknotools`, `teknotaxai`, atau `company_profile`!

---

### 12.3 Spesifikasi Matematika Eksak 5 Mesin Analitik (*"Show Your Work" Specification*)

Seluruh kelima mesin diimplementasikan di `marketing/includes/decision_intelligence.php` memakai fungsi PHP murni yang kompatibel `PHP 7.2+` s.d. `PHP 8.3.37` (tanpa ekstensi C eksternal maupun daemon Python):

#### Mesin 1 — Automated Root-Cause & Variance Contribution Decomposition (*Ranah Data Analyst*)
- **Tujuan:** Menjelaskan secara otomatis *mengapa* metrik utama (Pengunjung Aktif GA4, Klik Organik GSC, dan Konversi Produk) berubah antara periode berjalan ($[t_1, t_2]$) dan periode pembanding sebelumnya ($[p_1, p_2]$).
- **Rumus Dekomposisi Aditif Lintas-Dimensi ($d \in \{\text{Subfolder}, \text{Channel}, \text{Device}, \text{Halaman}, \text{Keyword}\}$):**
  $$\Delta Y = Y_{\text{cur}} - Y_{\text{prev}} = \sum_{i=1}^{K} (y_{i,\text{cur}} - y_{i,\text{prev}}) = \sum_{i=1}^{K} \Delta y_i$$
  $$\text{Share Kontribusi Arah } (s_i) = \frac{\Delta y_i}{\Delta Y} \times 100\%, \qquad \text{Bobot Dampak Absolut } (w_i) = \frac{|\Delta y_i|}{\sum_{j=1}^{K} |\Delta y_j|} \times 100\%$$
  *(Menggunakan $w_i$ selain $s_i$ mencegah pembagian nol ketika $\Delta Y \approx 0$ akibat dua subfolder yang saling meniadakan, misalnya `TeknoTools +50` sementara `Web Utama -48`!)*
- **Rumus Dekomposisi Dua-Faktor Kitagawa-Oaxaca pada Klik Pencarian Organik ($C = I \times r$, di mana $r = \text{CTR}$):**
  $$\Delta C = C_{\text{cur}} - C_{\text{prev}} = \underbrace{(I_{\text{cur}} - I_{\text{prev}}) \cdot \frac{r_{\text{cur}} + r_{\text{prev}}}{2}}_{\Delta C_{\text{demand}} \text{ (Efek Volume Pencarian Pasar)}} + \underbrace{\frac{I_{\text{cur}} + I_{\text{prev}}}{2} \cdot (r_{\text{cur}} - r_{\text{prev}})}_{\Delta C_{\text{rank/ctr}} \text{ (Efek Posisi Ranking / Daya Tarik Judul)}}$$
  - **Nilai Tambah Analis:** Membedakan secara matematis apakah klik turun karena *permintaan pasar di Google sedang sepi* ($\Delta C_{\text{demand}} < 0$, bukan salah website) atau karena *judul/ranking halaman kita kalah bersaing* ($\Delta C_{\text{rank/ctr}} < 0$, harus segera dioptimasi di SEO CMS).

#### Mesin 2 — Day-of-Week Stratified Anomaly & SEO Content Decay Radar (*Ranah Data Scientist*)
- **Tujuan:** Mendeteksi lonjakan/penurunan tak wajar tanpa tertipu pola rutin akhir pekan B2B (Sabtu–Minggu trafik kantor turun alami) serta menangkap penurunan halaman perlahan sebelum terlambat.
- **Rumus Modified Z-Score Berbasis MAD (*Median Absolute Deviation*) Ber-Stratifikasi (`Hari Kerja Sen–Jum` vs `Akhir Pekan Sab–Min`):**
  - Untuk setiap titik harian $x_t$ dalam kelompok stratanya $G(t) \in \{\text{weekday}, \text{weekend}\}$ (minimal sampel strata $N_G \ge 5$):
    $$\tilde{x}_G = \text{median}(X_G), \qquad \text{MAD}_G = \text{median}\big(|X_G - \tilde{x}_G|\big)$$
    $$M_t = \frac{0.6745 \cdot (x_t - \tilde{x}_G)}{\max(\text{MAD}_G, \sigma_{\min})}, \qquad \sigma_{\min} = \max(1.0, 0.10 \cdot \tilde{x}_G)$$
  - **Ambang Deteksi:** Anomali positif (**Lonjakan / Spike**) jika $M_t \ge +2.80$ dan $|x_t - \tilde{x}_G| \ge 5$; anomali negatif (**Penurunan Tajam / Drop**) jika $M_t \le -2.80$ dan $|x_t - \tilde{x}_G| \ge 5$. *(Catatan GSC Latency Guard: 2 hari terakhir `H-0` dan `H-1` pada seri GSC otomatis dikecualikan dari alarm Drop negatif karena data GSC memiliki jeda finalisasi alami 48 jam dari Google!)*
- **Detektor *Instrumentation / Tracking Gap*:** Menandai peringatan integritas data apabila pada subfolder yang sama dalam rentang $\ge 3$ hari tercatat $\sum \text{GSC Clicks} \ge 10$ namun $\sum \text{GA4 Active Users} = 0$ (seperti kasus `/games/` saat ini, atau jika suatu saat tag GTM terlepas).
- **Detektor *3-Window Monotonic SEO Content Decay*:** Membagi jendela 21–28 hari menjadi 3 blok berurutan ($W_1, W_2, W_3$). Halaman dengan total impresi $\ge 40$ ditandai **Mulai Layu (*Content Decay*)** bila $I(W_1) > I(W_2) > I(W_3)$ dengan penurunan kumulatif $\ge 30\%$ atau perburukan posisi rata-rata $\ge +2.0$ peringkat.

#### Mesin 3 — Cross-Database 4-Quadrant Product & Funnel Friction Matrix (*Mustahil Dilakukan GA4 Standar*)
- **Tujuan:** Memetakan setiap halaman/sub-fitur berdasarkan **Volume Kunjungan ($T_i$)** vs **Tingkat Aksi / Nilai Bisnis Nyata ($A_i$)**.
- **Definisi Skor Nilai/Aksi ($A_i$) Berjenjang Transparan:**
  1. **Tier A (*Hard First-Party DB Action Rate* — Bukti Konversi Nyata):** Rasio aksi database riil terhadap pengunjung/sesi halaman terkait, misalnya:
     - `teknotools`: eksekusi tool (`tkt_usage_counters.used_count`) + pendaftaran waitlist Pro (`tkt_pro_waitlist`) per halaman tool.
     - `teknotaxai`: eksekusi kalkulasi pajak & AI planner (`telemetry_daily.hits` + `daily_ai_usage.requests_count`).
     - `company_profile`: perhitungan BOQ (`boq_calculated`) + pengajuan survei (`survey_booking`) + lead masuk CRM (`leads.json`).
  2. **Tier B (*Behavioral Engagement Depth Proxy* — Bila Halaman Bersifat Edukasi/Game Tanpa DB Counter Langsung):** Menggunakan $\text{Engaged Session Rate} = \frac{\text{Engaged Sessions}}{\max(1, \text{Sessions})} \times 100\%$, dengan badge transparan **`[Proksi Engagement GA4]`** agar analis tidak pernah mencampuradukkan *baca artikel* dengan *lead penjualan*!
- **Klasifikasi 4 Kuadran (Median-Split pada Log-Traffic $L_i = \ln(1 + \text{Visitors}_i)$ terhadap $\tilde{L}$ dan Yield $A_i$ terhadap $\tilde{A}$ untuk halaman aktif):**
  - **Kuadran I — Bintang Utama (*Stars*, $L_i \ge \tilde{L}, A_i \ge \tilde{A}$):** Trafik tinggi & konversi/aksi tinggi $\rightarrow$ *Jaga stabilitas posisi & kecepatan halaman*.
  - **Kuadran II — Permata Tersembunyi (*Hidden Gems*, $L_i < \tilde{L}, A_i \ge \tilde{A}$):** Jarang dikunjungi dari Google, namun konversi/pemakaiannya sangat tinggi saat dikunjungi $\rightarrow$ **Prioritas #1 optimasi judul SEO, FAQ Schema, & internal link!**
  - **Kuadran III — Bocor / Friksi UX (*Leaky Bucket*, $L_i \ge \tilde{L}, A_i < \tilde{A}$):** Pengunjung ramai, namun langsung keluar / minim aksi $\rightarrow$ **Audit kesesuaian ekspektasi judul vs isi halaman, kecepatan muat, atau tata letak CTA di layar HP**.
  - **Kuadran IV — Halaman Pasif (*Dormant*, $\text{Impressions}_{28d} < 10 \land \text{Visitors}_{28d} = 0$):** Halaman terindeks di inventaris SEO tetapi belum menghasilkan visibilitas organik.

#### Mesin 4 — Damped Holt Seasonal Time-Series Forecasting (14 Hari) & Confidence Band (*Ranah Data Scientist*)
- **Tujuan:** Memberikan estimasi laju 14 hari ke depan yang realistis, memperhitungkan pola mingguan, dan tidak "meledak" secara naif pada sampel pendek.
- **Syarat Kelayakan Sampel (*Sample-Size Guardrail*):** Wajib memiliki minimal **$N \ge 14$ hari observasi** dalam deret waktu. Bila $N < 14$, mesin menolak melakukan ekstrapolasi dan mengembalikan status `insufficient_sample` (*"Butuh minimal 14 hari data historis untuk proyeksi statistik yang bertanggung jawab"*).
- **Rumus Damped Holt Linear Trend + Indeks Musiman Hari-dalam-Minggu ($d = \text{day\_of\_week} \in \{0\dots 6\}$):**
  1. Hitung indeks faktor hari-dalam-minggu aditif terpusat $s_d = \bar{y}_d - \bar{y}$ ($\sum_{d=0}^{6} s_d = 0$) pada data deseasonalized $z_t = y_t - s_{d(t)}$.
  2. Jalankan *Damped Trend Exponential Smoothing* ($\alpha = 0.35$, $\beta = 0.15$, faktor redaman $\phi = 0.90$):
     $$\ell_t = \alpha z_t + (1 - \alpha)(\ell_{t-1} + \phi b_{t-1})$$
     $$b_t = \beta (\ell_t - \ell_{t-1}) + (1 - \beta)\phi b_{t-1}$$
  3. Proyeksi $h$ hari ke depan ($h = 1 \dots 14$) beserta pita kepercayaan **80% ($\pm 1.28 \hat{\sigma}_e$)**:
     $$\hat{y}_{T+h} = \max\left(0,\; \ell_T + b_T \sum_{k=1}^{h} \phi^k + s_{d(T+h)}\right)$$
     $$\text{Band}_{80\%}(T+h) = \hat{y}_{T+h} \pm 1.28 \cdot \hat{\sigma}_e \sqrt{1 + \alpha^2 \sum_{k=1}^{h-1} \left(1 + \beta \sum_{j=1}^{k} \phi^j\right)^2}$$
     di mana $\hat{\sigma}_e = \max\big(1.4826 \cdot \text{MAD}(e), \text{RMSE}(e)\big)$ dari residual 1-langkah $e_t = y_t - \hat{y}_{t|t-1}$.

#### Mesin 5 — Skor Kesehatan Subfolder (`0–100`) & Antrean Rekomendasi Berbobot Dampak (*ICE / Impact Queue*)
- **Skor Kesehatan Transparan per Subfolder:**
  $$\text{Health Score} = 0.30 S_{\text{momentum}} + 0.25 S_{\text{serp\_ctr}} + 0.25 S_{\text{engagement\_action}} + 0.20 S_{\text{stability}}$$
  Setiap komponen bernilai `0–100` dengan rincian bobot terbuka di Meja Kerja Analis.
- **Prioritas Rekomendasi Preskriptif:** Menggabungkan temuan Mesin 1–4 menjadi daftar aksi terurut berdasarkan **Estimasi Tambahan Klik / Konversi Bulanan** lengkap dengan tombol loncatan 1-klik (`Buka Halaman di SEO CMS`, `Buka di Peluang CTR`, `Filter Keyword Cannibalized`).

---

### 12.4 Peta File `v9.1`, Kontrak Endpoint API & Anggaran Performa Shared Hosting

| Path File | Aksi | Ukuran Lokal | Tanggung Jawab & Isolasi Anti-Regresi |
| :--- | :---: | ---: | :--- |
| `marketing/includes/decision_intelligence.php` | **UPLOAD** | `85.821 B` | Seluruh fungsi murni 5 mesin statistik deterministik + jembatan agregat baca-saja `SQLITE3_OPEN_READONLY` ke `leads.json`, `teknotools*.sqlite3`, `teknotaxai.sqlite3`, & `teknoresearch` + CSV Meja Kerja Analis + AI Brief cache 12 jam. **0 mutasi ke file sibling.** |
| `marketing/includes/analytics_store.php` | `UPDATE` | `44.789 B` | Menambah `ga4_sessions`/`ga4_engaged_sessions` pada `$topPages` & menyertakan blok `decision_intelligence` di `tkt_mkt_analytics_query_dashboard()` secara backward-compatible. |
| `marketing/api.php` | `UPDATE` | `221.884 B` | Endpoint `GET ?action=analytics_export_workbench` (dan `module=analytics_workbench` di `export_csv`, `nosniff` + `default-src 'none'` + `tkt_mkt_csv_safe_cell()`) serta `POST ?action=analytics_ai_brief` (`viewer` `403`, rate limit `12/10m`, cache 12 jam). |
| `marketing/index.php` & `marketing/assets/analytics-hub.js` | `UPDATE` | `222.552 B` / `100.893 B` | **UI 2-Lapis** di `#view-hub_overview` (`#hub-di-panel`, banner `#hub-di-disclaimer` permanen, `<details id="hub-analyst-workbench">`, grafik SVG tetap 2 `<polyline>` + `<polygon>` pita 80% + `<path>` proyeksi 14 hari, `#hub-quadrant-panel`, cache-buster `?v=20261227`). |
| `marketing/assets/style.css` & `marketing/assets/tailwind.min.css` | `UPDATE` | `4.148 B` / `39.676 B` | Aturan `@media print` `#hub-di-disclaimer` & `#hub-analyst-workbench` + rebuild lokal Tailwind CSS v3.4.17. |

- **Anggaran Beban Server Shared Hosting (`baciro.idweb.host`):**
  - Ukuran dataset input per request dashboard: `28–90` titik harian + `<= 250` baris keyword + `<= 100` baris halaman + `3` query agregat `SELECT COUNT/SUM` SQLite lokal $\rightarrow$ waktu komputasi total di PHP 8.3 **`~4 – 12 ms`**, puncak RAM **`< 4 MB`**, **`0` proses background baru**, dan **`0` beban tambahan pada pengunjung web publik**!

---

### 12.5 Hasil Pengujian `v9.1` (`27 Des 2026 — SEMUA GERBANG LULUS 100%`)
1. **Lint & Kompatibilitas Runtime Server:** `18/18` file PHP `marketing/` lulus `php -l`; `check_mkt_php83.php` (`19` file) & `verify_php72_all.php` (`14` file) **PASS** bebas sintaks PHP `8.4`/`8.5`; `node --check` pada `analytics-hub.js` & `app.js` **PASS**.
2. **Suite Unit Matematika & Keamanan Baru (`test_v91_decision_intelligence.php`):** **`35/35 PASS`** — identitas Kitagawa-Oaxaca & driver `demand`/`ctr_rank`, `abs_weight_pct`, MAD weekday vs weekend (Sabtu/Minggu normal aman, Selasa drop & Kamis spike terdeteksi), GSC H-2 latency guard, Tracking Gap TeknoGame, Content Decay 3-window, Damped Holt (`N < 14` ditolak, `N = 28` 14 langkah pita 80% non-negatif), bukti **`SHA-256` 100% identik** sebelum/sesudah baca (`SEC-V91-02`), graceful degradation saat DB sibling dihapus, **`0` byte kebocoran lintas-scope/PII** (`SEC-V91-01`/`03`), `viewer` `403` pada `analytics_ai_brief`, cache 12 jam, serta netralisasi CSV `=cmd|` & header `nosniff`/`default-src 'none'` (`SEC-V91-05`).
3. **Chrome Headless E2E & 5-Viewport (`test_v9_ui_e2e.mjs` Diperluas):** **`47/47 PASS`** — Lapis 1 Bahasa Bisnis, Banner `#hub-di-disclaimer` non-dismissible, `<details id="hub-analyst-workbench">` terbuka penuh, tautan CSV workbench, 4 tab kuadran, grafik SVG tepat **2 `<polyline>`** + `<polygon>` pita 80% + `<path>` proyeksi 14 hari, **`0px` horizontal overflow** di seluruh `360×640`–`1440×900`, `0` pelanggaran CSP / CDN / console error JS.
4. **Regresi Penuh Suite Eksisting:** `test_v9_full.php` (**77/77**), `test_v901_oauth.php` (**28/28**), `test_v902_fixes.php` (**10/10**), `test_v81_security.php` (**87/87**), `test_v81_security_e2e.mjs` (**36/36**), `test_v8_prospecting.php` (**48/48**), `test_v8_ui_e2e.mjs` (**49/49**), `test_v7_automation.php` (**50/50**), `test_v6_rbac_trash.php` (**104/104**), `test_v6_ui_e2e.mjs` (**33/33**), plus `test_research_unit`, `test_v2_backend`, `test_v3_backend`, `test_v4_unit`, & `test_v5_session` seluruhnya **PASS**. *(Perbaikan kecil harness `scratch/test_v4_forgot_pw.mjs`: tambahkan `-t SIM_ROOT` & tunggu `readyState === 'complete'` agar aset lokal `login.js` termuat di PHP built-in server.)*

---

## 13. Blueprint Arsitektur & Spesifikasi Matematika `v10.0` — `TeknoAnalyticSystem` (`TAS`) (*Sovereign First-Party Analytics Engine + Side-by-Side GA4 Benchmark*)

**Tanggal Perancangan & Implementasi:** 2 Januari 2027  
**Status:** `IMPLEMENTED & TERVERIFIKASI LOKAL (test_v10_tas_engine.php 31/31 PASS + test_v10_tas_e2e.mjs 29/29 PASS + Seluruh Regresi Lulus 100%)`  
**Keputusan Kunci yang Telah Disepakati bersama User (2 Jan 2027):**
1. **Nama Resmi Mesin Analitik Mandiri:** **`TeknoAnalyticSystem` (`TAS`)**.
2. **Posisi terhadap Google Analytics 4 (Prototipe Awal):** **GA4 tetap dipertahankan aktif sebagai pembanding (*Side-by-Side Variance Benchmark*)** di samping angka mandiri `TeknoAnalyticSystem`, lengkap dengan tabel rekonsiliasi otomatis yang membuktikan secara matematis mengapa angka `TAS` berbeda dari GA4 (`% pemakai AdBlocker terselamatkan`, `% bot/scraper tersaring`, dan `selisih definisi Waktu Perhatian Aktif vs tab menganggur`).
3. **Cakupan Pelacakan First-Party:** Dipasang menyeluruh di **5 zona publik** (`/` Company Profile, `/teknotools/`, `/games/`, `/teknoresearch/`, dan `/teknotaxai/`), patuh isolasi RBAC 2-Dimensi (`Role × Property Scope`), bebas cookie pihak ketiga (*cookieless*), dan `0` PII (patuh UU PDP No. 27/2022).
4. **Ruang Lingkup Metrik & Algoritma:** Mengadopsi penuh **6 Kelompok Algoritma Inti `TAS` + 5 KPI Nilai Utama Spesifik Zona (*Zone-Adaptive North-Star Utility*)**.

---

### 13.1 Mengapa `TeknoAnalyticSystem` Menghasilkan Angka Berbeda dari GA4 (*White-Box Methodology*)

Pada rilis `v9.0–v9.1`, dashboard analitik membaca perilaku pengunjung pasca-klik melalui `GA4 Data API`. Walaupun efektif untuk tahap awal, GA4 memiliki **5 keterbatasan struktural** yang tidak dapat diperbaiki jika kita hanya menjadi konsumen API Google:

| Dimensi Pengukuran | Kelemahan Struktural Google Analytics 4 (`Black-Box`) | Keunggulan Algoritma Mandiri `TeknoAnalyticSystem` (`White-Box`) |
| :--- | :--- | :--- |
| **1. Visibilitas terhadap Pemblokir Iklan (*AdBlocker*)** | Browser Brave, Firefox ETP, Safari ITP, uBlock Origin, & AdGuard memblokir `googletagmanager.com` / `google-analytics.com` (menghilangkan `20%–45%` audiens developer `/teknotools/` & gamer `/games/`). | Sensor & kolektor berjalan *first-party same-origin* pada path netral (`/assets/tas/tas-client.js` $\rightarrow$ `/assets/tas/pulse.php`), **100% lolos filter EasyList/EasyPrivacy** + mendeteksi secara pasif berapa sesi manusia nyata yang memblokir GA4 (`ga_blocked`). |
| **2. Kemurnian Trafik (*Bot vs Human vs AI Crawler*)** | Penyaringan bot GA4 tertutup; kita tidak tahu berapa scraper headless yang tembus atau berapa kali bot AI (`GPTBot`, `ClaudeBot`, `PerplexityBot`) merayapi konten kita. | Menghitung **Human Authenticity Score (`HAS 0–100`)** dari kinematika interaksi + visibilitas + tanda tangan server, memisahkan trafik secara transparan ke **3 Ember**: *Manusia Terverifikasi*, *Bot Search/AI Indexer*, dan *Tersangka Scraper*. |
| **3. Kualitas Waktu & Konsumsi Konten** | Sesi dianggap *Engaged* hanya karena tab terbuka `> 10 detik`, dan durasi sering terdistorsi oleh *single-page bounce* atau tab latar belakang yang ditinggal menganggur. | Arloji **Active Attention Time (`AAT`)** hanya berdetak ketika tab benar-benar `visible` di layar dan ada input manusia dalam jendela aktif (`<= 30s`, atau `<= 90s` di kanvas `/games/play/*`), dipadukan dengan kecepatan gulir (*Pembaca Utuh vs Skimmer*). |
| **4. Deteksi Friksi UX (*Rage & Dead Clicks*)** | GA4 tidak mendeteksi frustrasi antarmuka (tombol macet / elemen menipu yang diklik berkali-kali). | Sensor mikro mendeteksi **Rage Click** ($\ge 3$ klik dalam `< 800\text{ ms}$ di radius $40\text{ px}$) dan **Dead Click** tanpa merekam layar pengunjung (`0` beban video, `100%` privasi terjaga). |
| **5. Perjalanan Lintas-Subfolder & Atribusi** | `/games/` terpisah di properti `G-BB3GKDLTSQ`, cookie `_ga` terputus ITP/AdBlock, dan atribusi GA4 sulit diaudit. | Menyatukan kelima subfolder di bawah 1 identitas harian *cookieless* ber-salt rotasi (`v_d`), memetakan **Matriks Efek Halo Lintas-Subfolder** dan **Atribusi Multi-Sentuh Berbobot Waktu Perhatian (`Attention-Weighted Attribution`)**. |

> **Batas Kejujuran Ilmiah yang Tetap Dijaga:** Data **pra-klik di halaman hasil pencarian `google.com`** (*Impressions SERP, Posisi Ranking 1–100, & Query sebelum pengunjung mengklik masuk ke `teknotama.com`*) secara fisika internet hanya dimiliki oleh mesin pencari Google dan tetap ditarik dari **Google Search Console API** (`v9.0.1`), kemudian disambungkan secara mulus dengan data pasca-klik `TeknoAnalyticSystem`.

---

### 13.2 Arsitektur 3-Stage Micro-Telemetry Pipeline (Aman 100% di Shared Hosting cPanel)

Pada Bagian 1 dokumen ini, dijelaskan mengapa *raw hit tracker naif* (menjalankan `INSERT/UPDATE` SQLite + memuat session PHP di setiap klik pengunjung publik) dilarang di shared hosting cPanel karena akan memicu `SQLITE_BUSY` dan menghabiskan *CloudLinux Entry Processes*.

Untuk mengatasi batasan tersebut secara permanen, `TeknoAnalyticSystem` menggunakan arsitektur **3-Stage Decoupled Micro-Telemetry Pipeline** (pola industri yang setara dengan arsitektur *collector $\rightarrow$ log buffer $\rightarrow$ batch worker* pada Snowplow & Matomo High-Traffic):

```mermaid
flowchart LR
    subgraph PublicWeb["Stage 1: 5 Zona Publik teknotama.com (0 ms Load Impact)"]
        Sensor["/assets/tas/tas-client.js (~4 KB defer)\n• Active Attention Clock (1s visible tick)\n• Scroll Quartiles & Velocity\n• Kinematic Entropy & Rage/Dead Click\n• Passive GA4-Blocked Probe (2.5s)\n• sendBeacon on pagehide/visibility + 45s pulse"]
    end

    subgraph Collector["Stage 2: Ultra-Fast Micro-Collector (< 3–5 ms, 0 DB Lock)"]
        Ingest["/assets/tas/pulse.php (ea-php83)\n• Tanpa session_start() & tanpa buka SQLite!\n• Validasi Origin/Schema (<= 4 KB) + Rate-Limit\n• Cookieless Daily Salt Hash (0 Raw IP / 0 PII)\n• Atomic FILE_APPEND (LOCK_EX) -> HTTP 204"]
        Buffer[("marketing/data/tas_buffer/ (HTTP 403)\n• events_YYYYMMDD_HH.jsonl\n• live_5m.json (Detak Realtime)")]
    end

    subgraph Processor["Stage 3: Dual-Trigger Batch Rollup & TAS Algorithms"]
        Worker["marketing/includes/tas_engine.php\n• Pemicu A: litespeed_finish_request (tiap 5 mnt)\n• Pemicu B: Lazy Micro-Drain saat buka Dashboard\n• Hitung HAS, AAT, QEI, Halo Matrix, & Zone KPI\n• 1 Transaksi Batch SQLite + Auto-Prune Buffer"]
        Warehouse[("marketing/data/analytics_hub.sqlite3\n5 Tabel Baru tas_* + 8 Tabel Eksisting\n+ Rekonsiliasi Side-by-Side vs GA4")]
    end

    Sensor -->|"POST JSON (sendBeacon)"| Ingest
    Ingest --> Buffer
    Buffer --> Worker
    Worker --> Warehouse
```

#### Karakteristik Beban Server Shared Hosting (`baciro.idweb.host`):
1. **Beban Saat Pengunjung Publik Membuka Halaman:**
   - File statis `/assets/tas/tas-client.js` (`~4 KB`, `Cache-Control: public, max-age=604800`, terkompresi Gzip `~1.6 KB`) dilayani langsung oleh LiteSpeed C-engine (`0` proses PHP saat halaman dibuka!).
   - Pengiriman sinyal hanya terjadi saat tab disembunyikan/berpindah halaman (`visibilitychange` / `pagehide`) atau detak ringan setiap `45 detik` **hanya jika tab sedang aktif digunakan manusia**.
2. **Beban Kolektor `/assets/tas/pulse.php`:**
   - Tidak memanggil `session_start()`, tidak memuat `bootstrap.php` CRM, dan **tidak membuka koneksi SQLite sama sekali**.
   - Hanya memvalidasi JSON `<= 4 KB`, menghitung `hash_hmac('sha256', ...)`, menulis 1 baris `~200 byte` dengan `FILE_APPEND | LOCK_EX`, dan mengembalikan `HTTP 204 No Content` dalam **`< 3–5 ms`** (RAM `< 2 MB`). Bahkan `50` pengunjung bersamaan selesai dalam sekejap tanpa antrean *Entry Processes*.
3. **Beban Pemroses Batch (`includes/tas_engine.php`):**
   - Menguras (*drain*) `events_*.jsonl` secara inkremental memakai pointer byte/file atomik ke dalam `1` transaksi `BEGIN IMMEDIATE ... COMMIT` di `analytics_hub.sqlite3` (`< 15–40 ms` untuk ratusan event), lalu **menghapus otomatis shard `.jsonl` yang sudah selesai diproses** sehingga ruang disk cPanel selalu bersih (`< 2 MB`).

---

### 13.3 Spesifikasi Matematika Eksak 6 Kelompok Algoritma `TeknoAnalyticSystem` (*"Show Your Work"*)

Seluruh konstanta dan rumus di bawah ini bersifat deterministik `100%`, bebas tebakan acak, dan diekspos secara terbuka di laci **Meja Kerja Analis (`#hub-analyst-workbench`)**.

#### Algoritma 1 — Identitas Pengunjung *Cookieless* Harian & Pemulihan AdBlocker (*True Reach & Shielded Recovery*)
- **Hash Pengunjung Harian Tanpa Cookie ($v_d$, Patuh UU PDP No. 27/2022):**
  $$K_d = \text{HMAC-SHA256}(\text{AppKey}_{256}, \text{"tas-salt:"} \parallel \text{YYYY-MM-DD}_{\text{WIB}})$$
  $$v_d = \text{trunc}_{128}\Big(\text{HMAC-SHA256}\big(K_d,\; \text{IP}_{\text{masked}} \parallel \text{UA}_{\text{norm}} \parallel \text{Lang} \parallel \text{ScreenBucket}\big)\Big)$$
  di mana $\text{IP}_{\text{masked}}$ memotong oktet terakhir IPv4 (`/24`) atau `/48` IPv6 di memori sebelum di-hash dan **IP mentah langsung dibuang** (tidak pernah ditulis ke disk). Karena $K_d$ berputar setiap pergantian tanggal WIB, mustahil melacak profil individu lintas hari secara invasif, namun presisi menghitung *Daily Unique Visitors*, *Session Stitching* (`30 menit` *inactivity window*), dan *Cross-Subfolder Journey* pada hari yang sama.
- **Deteksi Pasif Pemblokir GA4 (`ga_blocked`) & Rekonsiliasi Varians vs GA4:**
  - Pada $t = 2500\text{ ms}$ setelah `load` di halaman yang memasang GTM/GA4 publik, `tas-client.js` memeriksa apakah container GTM/gtag berhasil terinisialisasi (`Boolean(window.google_tag_manager && Object.keys(window.google_tag_manager).length > 0)`). Jika gagal padahal `navigator.onLine === true`, sesi ditandai `ga_blocked = 1`.
  - **Rasio Trafik Terselamatkan dari AdBlocker ($R_{\text{shield}}$):**
    $$R_{\text{shield}} = \frac{UV_{\text{TAS, ga\_blocked}=1}}{\max(1,\; UV_{\text{TAS, human}})} \times 100\%$$
  - **Identitas Rekonsiliasi Varians (`TAS vs GA4`):**
    $$\Delta UV = UV_{\text{TAS, human}} - UV_{\text{GA4}} = \underbrace{UV_{\text{TAS, ga\_blocked}=1}}_{\text{+ Pemakai AdBlocker/Shield}} + \underbrace{\varepsilon_{\text{session/tz}}}_{\text{Selisih Cookie vs Cookieless & Jeda Finalisasi GA4}}$$

#### Algoritma 2 — Skor Keaslian Manusia (`Human Authenticity Score` / `HAS 0–100`) & 3-Ember Kemurnian Trafik
Setiap sesi dinilai secara deterministik pada rentang $[0, 100]$:
$$\text{HAS} = \text{clamp}_{0, 100}\Big(30 I_{\text{kin}} + 25 I_{\text{vis}} + 20 I_{\text{geom}} + 15 I_{\text{dwell}} + 10 I_{\text{hdr}} - P_{\text{auto}}\Big)$$
- $I_{\text{kin}} \in [0, 1]$: Entropi kinematik manusia — bernilai $1.0$ bila terdapat $\ge 3$ variasi arah/kecepatan `pointermove`/`touchmove`/`wheel`/`keydown` alami; $0.5$ bila hanya `1–2` event sentuh/klik singkat; $0$ bila nol sinyal input fisik sama sekali.
- $I_{\text{vis}} \in \{0, 1\}$: Bernilai $1$ bila halaman pernah berstatus `document.visibilityState === 'visible'` dengan `requestAnimationFrame` aktif (menangkap *prerender hantu* & *headless background scraper*).
- $I_{\text{geom}} \in \{0, 1\}$: Geometri perangkat wajar (`screen.width >= 240`, `innerWidth > 0`, `devicePixelRatio` $\in [0.5, 6.0]$).
- $I_{\text{dwell}} \in [0, 1]$: Ritme waktu manusia ($\min(1,\; \text{AAT} / 4\text{ detik})$ atau navigasi internal $\ge 2$ halaman dengan jeda $> 1.2\text{ detik}$).
- $I_{\text{hdr}} \in \{0, 1\}$: Header HTTP browser lengkap (`Accept-Language` ada & bukan library CLI `curl`/`python-requests`/`Go-http-client`).
- $P_{\text{auto}} \in [0, 100]$: Penalti otomasi — $+65$ bila `navigator.webdriver === true` atau signature *HeadlessChrome/Phantom/Playwright/Puppeteer*; $+50$ bila laju tembak subnet melampaui batas manusia ($> 25$ halaman dalam $10\text{ detik}$).
- **Klasifikasi 3 Ember Kemurnian:**
  1. **Ember 1 — Bot Pencari & AI Indexer Teridentifikasi (`search_ai_bot`):** User-Agent cocok dengan pola crawler resmi (`Googlebot`, `Bingbot`, `Applebot`, `DuckDuckBot`, `GPTBot`, `OAI-SearchBot`, `ClaudeBot`, `PerplexityBot`, `Meta-ExternalAgent`) $\rightarrow$ dicatat terpisah di `tas_bot_crawlers_daily` untuk intelijen rayapan SEO!
  2. **Ember 2 — Manusia Terverifikasi (`verified_human`):** Bukan `search_ai_bot` dan **$\text{HAS} \ge 55$** $\rightarrow$ **menjadi angka utama seluruh KPI bisnis `TeknoAnalyticSystem`**.
  3. **Ember 3 — Tersangka Otomasi / Scraper (`suspected_bot`):** Bukan `search_ai_bot` dan **$\text{HAS} < 55$** $\rightarrow$ dipisahkan dari pembagi rasio konversi agar metrik bisnis tidak tercemar.

#### Algoritma 3 — Waktu Perhatian Aktif (`AAT`), Klasifikasi Konsumsi, & `Quality Engagement Index` (`QEI 0–100`)
- **Active Attention Time (`AAT`, dalam detik):**
  $$\text{AAT} = \sum_{t=1}^{T_{\text{open}}} \mathbb{I}\Big(\text{visibilityState}_t = \text{'visible'} \;\land\; (t - t_{\text{last\_input}}) \le \tau_{\text{zone}}\Big)$$
  di mana ambang perhatian aktif $\tau_{\text{zone}} = 30\text{ detik}$ pada halaman baca/aplikasi umum, dan diperluas menjadi $\tau_{\text{zone}} = 90\text{ detik}$ saat fokus berada di dalam elemen `<iframe` / `<canvas>` permainan pada `/games/play/*`.
- **Klasifikasi Kedalaman Konsumsi Halaman (3 Kelas Mutually Exclusive):**
  1. **Hard Bounce (`hard_bounce`):** $\text{AAT} < 5\text{ detik}$, kedalaman gulir maksimum $D_{\max} \le 25\%$, dan $0$ aksi interaktif.
  2. **Skimmer / Pemindai Cepat (`skimmer`):** Bukan *Hard Bounce*, namun kecepatan gulir puncak terlalu cepat untuk membaca ($D_{\max} \ge 75\%$ dicapai dalam $\text{AAT} < 8\text{ detik}$ tanpa aksi konversi).
  3. **Pembaca / Pengguna Mendalam (`deep_engaged`):** $\text{AAT} \ge 15\text{ detik}$ dengan progres gulir bertahap ($D_{\max} \ge 50\%$) **atau** mengeksekusi minimal $1$ aksi utilitas/konversi produk.
- **Skor Indeks Kualitas Keterlibatan (`QEI 0–100`) per Halaman / Subfolder:**
  $$\text{QEI} = \text{round}\left(0.45 \cdot \min\left(100,\; \frac{\text{AAT}}{T_{\text{target, zone}}} \times 100\right) + 0.30 \cdot D_{\max} + 0.25 \cdot \min(100,\; 50 \cdot N_{\text{utility\_actions}})\right)$$
  dengan target durasi sehat per zona: $T_{\text{target}} = 45\text{s}$ (`company_profile`), $60\text{s}$ (`teknotools` & `teknotaxai`), $90\text{s}$ (`teknoresearch`), dan $120\text{s}$ (`teknogame`).

#### Algoritma 4 — Deteksi Friksi UX Tanpa Rekaman Layar (*Rage-Click & Dead-Click Telemetry*)
- **Rage Click:** Terjadi apabila pengguna melakukan $\ge 3$ klik dalam jendela waktu $\le 800\text{ ms}$ dengan jarak Euclidean antar-klik $\sqrt{\Delta x^2 + \Delta y^2} \le 40\text{ px}$. Sensor hanya mengirim **tag semantik elemen anonim** (mis. `button#btn-submit` atau `div.card-pricing`, **tanpa** pernah membaca teks pribadi/isi input user!).
- **Dead Click:** Klik pada elemen non-interaktif (bukan `<a>`, `<button>`, `<input>`, `<select>`, `<textarea>`, `<summary>`, `[role="button"]`) yang dalam $450\text{ ms}$ tidak memicu navigasi URL, perubahan hash, maupun mutasi visibilitas modal.
- **Skor Friksi UX Halaman (`UX Friction Rate`):**
  $$\text{Friction Rate}_p = \frac{\text{Views}_{p,\; (\text{rage}>0 \;\lor\; \text{dead}\ge 2)}}{\max(1,\; \text{Human Views}_p)} \times 100\%$$
  Halaman dengan $\text{Human Views}_p \ge 15$ dan $\text{Friction Rate}_p \ge 12\%$ otomatis dinaikkan ke antrean peringatan teknis UI/UX.

#### Algoritma 5 — Matriks Efek Halo Lintas-Subfolder & Atribusi Berbobot Waktu Perhatian (*Ecosystem Synergy*)
- **Transisi Lintas-Subfolder ($M_{A \to B}$):** Setiap kali pengunjung unik harian $v_d$ berpindah dari zona $A$ ke zona $B$ ($A \neq B$, baik melalui klik tautan internal `?ref=teknotamacom` maupun navigasi berurutan dalam hari yang sama), mesin mencatat pasangan transisi $(A \to B)$ ke `tas_cross_zone_flows`.
- **Attention-Weighted Multi-Touch Attribution ($W_z$) Menuju Aksi Bisnis B2B:**
  Untuk setiap pengunjung $v_d$ yang mencapai aksi bernilai tinggi di `company_profile` (mis. menghitung `kalkulator-boq-it.html`, klik WA konsultasi, atau kirim form survei `kontak.html`) setelah mengunjungi rangkaian zona $Z(v_d) = \{z_1, \dots, z_m\}$:
  $$w_{z_k}(v_d) = \frac{\text{AAT}_{z_k}(v_d)}{\max\left(1,\; \sum_{j=1}^{m} \text{AAT}_{z_j}(v_d)\right)}$$
  Sehingga kontribusi asistensi nyata dari `/teknoresearch/`, `/teknotools/`, `/teknotaxai/`, atau `/games/` terhadap perolehan prospek korporat PT Teknotama terukur secara adil!

#### Algoritma 6 — KPI Nilai Utama Adaptif untuk 5 Zona (`Zone-Adaptive North-Star Utility`)
| Zona (`property_id`) | Nama KPI Utama `TAS` | Rumus Deterministik & Sinyal yang Digabungkan |
| :--- | :--- | :--- |
| **`company_profile`** (`/`) | **B2B Buying-Intent Score (`BIS 0–100`)** | Rata-rata tertimbang skor niat beli sesi: $+25$ kunjungan jam kerja korporat (`Sen–Jum 08:00–17:30 WIB`), $+25$ membuka $\ge 2$ halaman `jasa-*.html`, $+30$ interaksi `kalkulator-boq-it.html` / `kontak.html`, $+20$ klik CTA WhatsApp/Telepon/Survei. |
| **`teknotools`** (`/teknotools/`) | **Tool Utility Execution Rate (`TUER %`)** | $\frac{\text{Sesi Manusia yang Mengeksekusi Tool / Unduh Output}}{\max(1,\; \text{Sesi Manusia di Halaman Tool})} \times 100\%$ (menggabungkan sinyal aksi tool di `tas-client.js` & jembatan DB baca-saja `teknotools.sqlite3`). |
| **`teknogame`** (`/games/`) | **Active Play Ratio & Avg Play Minutes** | $\text{Play-to-Browse} = \frac{\text{Sesi Aktif di } /games/play/* \; (\text{AAT} \ge 20\text{s})}{\max(1,\; \text{Total Sesi Manusia } /games/)} \times 100\%$ beserta rata-rata menit bermain nyata ($\overline{\text{AAT}}_{\text{play}} / 60$). |
| **`teknoresearch`** (`/teknoresearch/`) | **Scholarly Deep-Read & Citation Rate (`%`)** | $\frac{\text{Pembaca Mendalam } (\text{AAT} \ge 45\text{s} \land D_{\max} \ge 70\%) \text{ atau Unduh PDF / Salin Sitasi}}{\max(1,\; \text{Sesi Manusia di Halaman Paper})} \times 100\%$. |
| **`teknotaxai`** (`/teknotaxai/`) | **Tax Simulation & Planner Completion (`%`)** | $\frac{\text{Sesi Manusia yang Menyelesaikan Hitung Simulator / Tanya Planner AI}}{\max(1,\; \text{Sesi Manusia di Simulator/Planner})} \times 100\%$ (diselaraskan dengan agregat `teknotaxai.sqlite3`). |

---

### 13.4 Skema 5 Tabel Baru `tas_*` di `analytics_hub.sqlite3` & Peta Integrasi Non-Destruktif 5 Zona

Seluruh 8 tabel eksisting `v9.0` (`analytics_daily_overview`, `analytics_gsc_page_queries`, `analytics_ga4_dimensions`, dll.) **dipertahankan 100% tanpa perubahan breaking**. `tkt_mkt_analytics_ensure_schema()` cukup menambahkan 5 tabel berindeks berikut (kompatibel `PDO SQLite3` & `MySQL/MariaDB`):

1. **`tas_daily_rollup`** — `PRIMARY KEY (property_id, metric_date)`:
   - Menyimpan `tas_unique_visitors`, `tas_sessions`, `tas_pageviews`, `tas_ga_blocked_visitors`, `tas_suspected_bots`, `tas_search_ai_bots`, `tas_total_aat_sec`, `tas_deep_engaged_sessions`, `tas_skimmer_sessions`, `tas_hard_bounce_sessions`, `tas_qei_sum`, `tas_rage_sessions`, `tas_dead_click_sessions`, `tas_utility_actions`, `tas_north_star_num`, `tas_north_star_den`, `updated_at`.
2. **`tas_page_daily`** — `PRIMARY KEY (property_id, metric_date, page_path)`:
   - Menyimpan `unique_visitors`, `views`, `total_aat_sec`, `scroll_sum_pct`, `qei_sum`, `deep_reads`, `skimmers`, `bounces`, `rage_clicks`, `dead_clicks`, `top_friction_target`, `utility_actions`.
3. **`tas_dimensions_daily`** — `PRIMARY KEY (property_id, metric_date, dim_type, dim_key)`:
   - Menyimpan distribusi `source_channel` (`Direct`, `Organic Search`, `Internal Ecosystem`, `Social`, `Referral`), `device_class` (`Mobile`, `Desktop`, `Tablet`), `os_family`, `browser_family`, dan `work_hours_bucket` (`Jam Kerja B2B` vs `Luar Jam Kerja`) lengkap dengan `visitors`, `sessions`, `total_aat_sec`, `utility_actions`.
4. **`tas_cross_zone_flows`** — `PRIMARY KEY (metric_date, from_property, to_property)`:
   - Menyimpan `transition_count`, `unique_visitors`, `assisted_conversions`, dan `attention_credit_sum` untuk Matriks Efek Halo Lintas-Subfolder & Atribusi Multi-Sentuh.
5. **`tas_bot_crawlers_daily`** — `PRIMARY KEY (property_id, metric_date, bot_family)`:
   - Menyimpan frekuensi kunjungan crawler pencari & AI (`Googlebot`, `Bingbot`, `GPTBot`, `ClaudeBot`, `PerplexityBot`, `Other Bot`) per subfolder.

#### Peta Integrasi Sensor `/assets/tas/tas-client.js` pada 5 Zona Publik (*Zero Regresi & CI-Safe*):
| Zona Publik | Titik Pemasangan `<script defer src="/assets/tas/tas-client.js?v=20270102"></script>` | Jaminan Keamanan & Anti-Regresi |
| :--- | :--- | :--- |
| **`/` (`company_profile`)** | 10 halaman HTML B2B publik (`index.html`, `tentang.html`, `kontak.html`, `kalkulator-boq-it.html`, 6 `jasa-*.html`) tepat sebelum `</body>` (**tidak** dipasang di `admin-testimoni.html`). | `GTM-K8MSKHH7`, dual GSC, AdSense, tepat `1 <h1>`, dan `sitemap.xml` 10 URL tetap utuh 100%. |
| **`/teknotools/`** | 1 baris di `teknotools/views/layouts/footer.php` sebelum `</body>`. | Otomatis mencakup seluruh 48+ URL bilingual tool & hub; lulus `audit-seo.php` & `check-php83-compat.php`. |
| **`/games/` (`teknogame`)** | Fungsi idempoten `inject_tas_client_script()` di `.github/scripts/optimize_games_seo.py` (persis mendampingi `inject_holiday_banner_script()`). | **Tahan `rsync -a --delete` CI harian**, tidak mengedit komponen React, **`0` React 19 hydration error**, & langsung mengatasi masalah `0` trafik TeknoGame di GA4 `Tekno Main`! |
| **`/teknoresearch/`** | 1 baris di `teknoresearch/templates/layout.php` (hanya layout publik; `admin-layout.php` tidak disentuh). | Tag Google Scholar `citation_*`, metadata bahasa Inggris, & `audit-seo.php` tetap utuh 100%. |
| **`/teknotaxai/`** | 1 baris di `teknotaxai/views/layout.php` sebelum `</body>`. | Zero-PII (tidak pernah membaca nilai Rupiah/NPWP di form simulator pajak), lulus `check-php83-compat.php`. |

---

### 13.5 Inventaris File `v10.0` & Hasil Verifikasi Otomatis (`2 Januari 2027 — SEMUA GERBANG LULUS 100%`)

| Path File | Aksi | Ukuran Lokal | Peran & Jaminan Keamanan |
| :--- | :---: | ---: | :--- |
| `assets/tas/.htaccess` | **UPLOAD** | `530 B` | Mengunci `ea-php83`, `Options -Indexes`, `nosniff`, `noindex` untuk `.php`, & cache 7 hari untuk `tas-client.js`. |
| `assets/tas/pulse.php` | **UPLOAD** | `17.792 B` | Mikro-kolektor tanpa session/DB (`< 3–5 ms`), *cookieless daily-rotating HMAC salt*, subnet mask `/24`/`/48` (`0` IP mentah/`0` PII), rate-limit `90/mnt` (`429`), clamping numerik anti-poisoning, atomic append `tas_buffer/*.jsonl` + `live_5m.json`. |
| `assets/tas/tas-client.js` | **UPLOAD** | `16.201 B` | Sensor first-party `defer` (`0` mutasi DOM, `0` cookie, `100%` React 19 hydration-safe), arloji `AAT`, probe pasif AdBlock `google_tag_manager`, deteksi *Rage/Dead-Click*, & sinyal utilitas 5 zona. |
| `marketing/includes/tas_engine.php` | **UPLOAD** | `70.355 B` | Pemroses batch atomik `.jsonl -> .proc -> SQLite` + auto-pruning shard, 6 mesin algoritma `TAS` (`HAS`, `AAT/QEI`, `R_shield`, `UX Friction`, `Ecosystem Halo & Attention Attribution`, `GA4 Reconciliation`) + 5 KPI adaptif zona + `live_5m` ber-filter scope. |
| `marketing/includes/analytics_store.php` | `UPDATE` | `52.312 B` | DDL 6 tabel baru `tas_*` (`tas_sessions_daily`, `tas_daily_rollup`, `tas_page_daily`, `tas_dimensions_daily`, `tas_cross_zone_flows`, `tas_bot_crawlers_daily`) & integrasi payload `tas` ke `tkt_mkt_analytics_query_dashboard()`. |
| `marketing/includes/decision_intelligence.php` | `UPDATE` | `87.038 B` | Perluasan disclaimer wajib *cross-check* & Seksi 7 bukti rekonsiliasi + rumus white-box `TAS v10.0` pada `Ekspor Bukti Hitungan (CSV)`. |
| `marketing/api.php` & `marketing/cron.php` | `UPDATE` | `225.645 B` / `3.567 B` | Endpoint `GET ?action=tas_live_pulse` (RBAC 2D `403`), drain non-blocking di `bootstrap`/`auto_tick`/`analytics_sync_now` + `--task=tas` di `cron.php`. |
| `marketing/index.php`, `assets/analytics-hub.js`, `assets/tailwind.min.css` | `UPDATE` | `247.134 B` / `132.365 B` / `40.825 B` | UI 3-Mode (`Bandingkan TAS vs GA4`, `TeknoAnalyticSystem (Mandiri)`, `GA4 + GSC Klasik`), pill `Live Pulse 5m` + drawer halaman aktif, 6 KPI `TAS`, tabel Rekonsiliasi Varians, panel Efek Halo & Friksi/Bot, Seksi E Meja Kerja Analis, & rebuild Tailwind (`?v=20270102`). |
| Hook 5 Zona Publik (`10` HTML B2B root, `teknotools/views/layouts/footer.php`, `teknoresearch/templates/layout.php`, `teknotaxai/views/layout.php`, `.github/scripts/optimize_games_seo.py` + `39` HTML `games/`) | `UPDATE` | *lihat git* | Injeksi non-blocking `<script src="/assets/tas/tas-client.js?v=20270102" defer></script>` (`admin-testimoni.html`, `/marketing/`, `/teknoresearch/admin/`, & `/games/manage-games` dikecualikan). |

#### Ringkasan Hasil Pengujian:
1. **Kompatibilitas PHP & Lint:** `verify_php72_all.php` (`23/23` file PHP kompatibel `7.2.34`–`8.3.37` **PASS**), `check_mkt_php83.php` (`21/21` **PASS**), `teknotools` (`107` PHP + `48` URL SEO **PASS**), `teknoresearch` (`36` PHP + `24` rute SEO **PASS**), `teknotaxai` (`56` PHP **PASS**), audit 10 HTML B2B root + `admin-testimoni.html` (**PASS**).
2. **Unit Matematika & Keamanan `TAS` (`test_v10_tas_engine.php`):** **`31/31 PASS`** (`405`/`403`/`413`/`429`, `0` PII/IP/token di `.jsonl`, clamping `99999 -> 120s`, `100%` AdBlock recovery, pemisahan `GPTBot` & `Headless` `HAS < 55`, *Attention-Weighted Attribution* `0.76`, auto-prune shard, blokir `403` lintas-scope `gamepic`, & Seksi 7 CSV `nosniff`).
3. **E2E Chrome 5-Portal & 5-Viewport (`test_v10_tas_e2e.mjs`):** **`29/29 PASS`** (kunjungan nyata ber-AdBlocker lintas 5 portal tertangkap `tasUv=5` vs `GA4=0`, `0` React 19 hydration error di `/games/`, 3 mode switch mulus, `<= 1` Primary CTA `#d9141d`, `0px` horizontal overflow di `360×640`..`1440×900`, `0` CSP/JS error).
4. **Regresi Penuh:** `test_v9_ui_e2e.mjs` (**50/50**), `test_v81_security_e2e.mjs` (**36/36**), `test_v92_banners_e2e.mjs` (**18/18**), `test_v91_decision_intelligence.php` (**35/35**), `test_v92_banners.php` (**11/11**), `test_v9_full.php` (**77/77**), `teknotools/tests/unit/test_backend.php` (**61/61**), & `teknoresearch/tests/run_tests.php` (**47/47**).

---

## 14. Blueprint Arsitektur & Spesifikasi Matematika `v10.1` — `Product Trend & Catalog-Gap Roadmap Radar` (`TeknoGame` & `TeknoTools`)

**Tanggal Perancangan & Implementasi:** 2 Januari 2027  
**Status:** `IMPLEMENTED & TERVERIFIKASI LOKAL (Siap Rilis Terpadu bersama v10.0)`  
**Keputusan Kunci yang Telah Dikunci User (2 Jan 2027):**
1. **Penempatan UI:** Ditempatkan sebagai **Sub-Tab ke-3 (`Radar Ide Game & Tool`, `#btn-cop-tab-radar`)** di dalam menu **`Peluang & Tren AI`** (`#view-hub_copilot`), otomatis muncul bagi akun yang memiliki akses `teknogame` dan/atau `teknotools` sehingga sidebar `Workspace 2` tetap ringkas `4` menu.
2. **Cakupan Produk:** Mencakup **keduanya sekaligus — `TeknoGame` (`/games/`) dan `TeknoTools` (`/teknotools/`)** dalam satu mesin *Product Trend & Catalog-Gap Engine* yang dipartisi ketat menurut `user.scopes` (developer game berlabel `["teknogame"]` hanya melihat radar game; developer tool berlabel `["teknotools"]` hanya melihat radar tool; CEO/Admin IT melihat keduanya lewat toggle properti).

---

### 14.1 Perbedaan *SEO Content Trend* (`v9.0`) vs *Product Roadmap & Catalog-Gap Intelligence* (`v10.1`)

Fitur `Tangkap Tren Google` pada `v9.0` dirancang untuk *optimasi halaman yang sudah ada* (menambah FAQ Schema pada artikel/layanan). Sebaliknya, tim developer `TeknoGame` dan `TeknoTools` membutuhkan jawaban strategis produk: **"Game HTML5 atau Web Tool apa yang sedang ramai dicari pengguna, cocok dengan audiens kita, layak jalan di infrastruktur kita, dan BELUM ada di katalog kita saat ini?"**

Untuk menjawab pertanyaan tersebut tanpa bias tebakan semata, `marketing/includes/product_radar.php` melakukan **Triangulasi 3 Sinyal Deterministik**:

1. **Sinyal 1 — Pemindai Pasar Eksternal & Niat Pencarian Indonesia (*External Market & Autocomplete Harvester*):**
   - **`TeknoGame`:** Memadukan feed game HTML5 web populer (`https://itch.io/games/tag-html5.xml`), *Google Search Autocomplete Indonesia* (`suggestqueries.google.com`, seed niat pemain browser Indonesia), serta matriks arketipe game browser HTML5 retensi tinggi `2026–2027` (*Daily Word/Tebak Kata RI*, *2D Roguelite Survivor*, *Idle Tycoon Minimarket/UMKM*, *Tower Defense Nusantara*, *2-Player Mini-Sports Billiard/Mini-Golf*, *Cozy Unpacking/Sorting*, *Trivia & Kuis Daerah Mabar*, *Drawing & Guess Party*, *Mahjong/Tile Connect*, *Rhythm Musik Tradisional*).
   - **`TeknoTools`:** Memadukan *Google Search Autocomplete Indonesia* (seed utilitas dokumen, UMKM, kreator, & developer), **Suara Pengguna Asli dari tabel `tool_requests` di `teknotools/data/teknotools.sqlite3`** (dibaca *read-only* `0` PII), serta matriks arketipe *high-traffic browser utilities* yang `100%` kompatibel dengan batasan shared hosting cPanel (*tanpa daemon Node/Python/FFmpeg berat*, seperti *Image ↔ PDF & Tanda Tangan PDF Lokal `pdf-lib`*, *Kalkulator HPP & Margin Harga Jual UMKM*, *Generator Kwitansi & Surat Jalan PDF*, *YAML ↔ JSON ↔ CSV & JWT Decoder*, *Bulk Watermark & Resize Foto Produk Marketplace*, *Pas Foto Warna Latar Client-Side*, *Generator Slip Gaji UMKM*, *Regex & Cron Tester*).
   - **Cache Hemat Kuota:** Sinyal eksternal disimpan selama `12 jam` di `marketing/data/product_radar_cache.json` (mendukung flag `_skip_external_trends` untuk isolasi pengujian offline).
2. **Sinyal 2 — Pemindai Katalog Aktif & Klasifikasi Celah (*Dynamic Live Catalog-Gap & Anti-Cannibalization Classifier*):**
   - Memindai katalog aktif secara dinamis langsung dari disk (baca-saja):
     - `games/play/*.html` $\rightarrow$ mengekstrak JSON-LD `VideoGame` (`name`, `genre`, `description`, slug) dari seluruh game aktif (`26` game saat ini).
     - `teknotools/config/tools.php` $\rightarrow$ membaca metadata array murni seluruh tool aktif (`id`, `category`, `execution_mode`, `card.id.name`, `keywords`) + top usulan komunitas dari `tool_requests` (`SQLITE3_OPEN_READONLY`).
   - Setiap kandidat diklasifikasikan secara otomatis:
     - **`new_gap` (`Celah Baru — Prioritas Buat`):** Mekanik inti / fungsi utilitas belum ada padanan langsung di katalog aktif ($S_{\text{catalog\_gap}} = 95\text{–}100$).
     - **`expansion` (`Ekspansi / Mode Baru Katalog`):** Beririsan sebagian dengan game/tool yang sudah ada $\rightarrow$ merekomendasikan pembuatan *mode baru, sekuel, atau upgrade fitur* pada produk eksisting yang disebutkan namanya ($S_{\text{catalog\_gap}} = 55\text{–}72$).
   - **Guardrail Anti-Kanibalisasi SEO Ekosistem (`AGENTS.md`):** Otomatis menolak/menyaring ide tool yang berbenturan dengan keyword utama B2B root (`kalkulator-boq-it.html`) maupun spesialis pajak (`teknotaxai` — PPh/PPN/Coretax).
3. **Sinyal 3 — Validasi Selera Audiens Internal (`TeknoAnalyticSystem` `AAT`/`QEI` + `GSC` Demand):**
   - Mengukur rata-rata **Active Attention Time (`AAT`)**, **Quality Engagement Index (`QEI`)**, dan tayangan organik **GSC** pada kategori/genre berdekatan di `analytics_hub.sqlite3` untuk membuktikan apakah pengunjung `teknotama.com` memiliki ketertarikan tinggi pada rumpun tersebut.

---

### 14.2 Rumus White-Box `Build Opportunity Score` (`BOS 0–100`) & Generator `Mini-GDD / Mini-PRD`

Setiap kartu ide produk diurutkan berdasarkan skor peluang komposit terbuka (**`BOS 0–100`**):

$$\text{BOS} = \text{round}\Big(0.35\, S_{\text{market\_trend}} + 0.25\, S_{\text{internal\_appetite}} + 0.25\, S_{\text{catalog\_gap}} + 0.15\, S_{\text{build\_feasibility}}\Big)$$

- $S_{\text{market\_trend}} \in [0, 100]$: Kekuatan sinyal tren eksternal (kemunculan di itch.io HTML5 / Google Autocomplete ID / jumlah vote nyata `tool_requests` pengguna TeknoTools).
- $S_{\text{internal\_appetite}} \in [0, 100]$: Skor minat audiens internal dari `TAS` (`AAT` & `QEI` genre/kategori serumpun) + pertumbuhan impresi `GSC` (memakai baseline netral transparan bila data historis baru berjalan).
- $S_{\text{catalog\_gap}} \in [0, 100]$: Skor kekosongan katalog (`95–100` untuk `new_gap` murni; `55–72` untuk `expansion` produk eksisting).
- $S_{\text{build\_feasibility}} \in [0, 100]$: Kelayakan teknis terhadap arsitektur produksi (`100` untuk murni client-side HTML5 Canvas / Vanilla JS tanpa beban server; `85` untuk PHP `8.3` + SQLite ringan di cPanel).

#### Generator 1-Klik `Mini-GDD` (`TeknoGame`) & `Mini-PRD` (`TeknoTools`) (`POST ?action=product_radar_spec`)
- Tersimpan di *Zero-Waste Cache* `24 jam` (`marketing/data/seo_copilot_cache.json`, `0` pemborosan token saat dibuka ulang oleh anggota tim lain) dengan fallback deterministik kaya bila kuota LLM sedang penuh:
  - **Untuk `TeknoGame` (`Mini-GDD`):** *Konsep & Core Gameplay Loop 30 Detik*, *Sentuhan Unik Lokal/Nusantara*, *Skema Kontrol HP Sentuh (`360px`) & Keyboard PC*, *Arsitektur Teknis HTML5 Ringan (Canvas/WebAudio/localStorage)*, serta *Target Keyword SEO Non-Kanibal*.
  - **Untuk `TeknoTools` (`Mini-PRD`):** *Nama & Slug Bilingual (`/id/...` & `/en/...`)*, *Alur Input $\rightarrow$ Proses $\rightarrow$ Output Instan*, *Arsitektur Aman Shared Hosting cPanel (`Client-Side JS` / `PHP 8.3 + SQLite` tanpa Node/Python daemon)*, *Checklist Privasi Zero-Upload & Responsif `360px`*, serta *Target Keyword SEO Bebas Bentrok B2B/Pajak*.
