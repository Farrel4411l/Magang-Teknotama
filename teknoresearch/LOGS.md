# Development, Decision & QA Logs (`TeknoResearch`)

**Proyek:** TeknoResearch (`https://teknotama.com/teknoresearch/`) — PT Teknotama Prakarsa Mulia & Anak Perusahaan  
**Repository:** `Magang-Teknotama` (`main`, baseline `69bcea6` / `bd29d25`)  
**Tujuan Dokumen:** Catatan kronologis pengembangan, penalaran keputusan (*thought process*), hasil verifikasi terukur lintas viewport/SEO/keamanan, serta *lessons learned* selama pengembangan TeknoResearch.

---

## 1. Ringkasan Linimasa Rilis (Chronological Release Log)

| Tanggal | Commit / Fase | Versi | Ringkasan Perubahan | Status Produksi (`teknotama.com`) |
| :--- | :--- | :--- | :--- | :--- |
| 2026-12-11 | `69bcea6` | **v0.1** (Scaffold) | Inisialisasi subfolder `/teknoresearch/`, `.htaccess` baseline (`ea-php83`, blokir `403` folder internal & `*.md`), `.gitignore`, `AGENTS.md`, dan `README.md` awal. | Live (Scaffold) |
| 2026-12-11 | *(Blueprint v1.0.0)* | **v1.0.0 (Blueprint)** | Audit lintas-zona (`AGENTS.md`, `teknotools/`, `marketing/`), penguncian 6 keputusan diskusi bersama user, penyusunan `ADR-01` s.d. `ADR-09`, & dokumentasi penuh (`IMPLEMENTATION_PLAN.md`, `PUBLISHING_GUIDE.md`, `LOGS.md`, `README.md`). | Disetujui User untuk Eksekusi |
| 2026-12-11 | *(Rilis v1.0.0)* | **v1.0.0** (Full Release) | Implementasi penuh Fase 1–4: `.htaccess` front-controller `ea-php83`, Pure Modular PHP 8.3 (`strict_types`), Layered Storage (`content/` seed + `data/store/` overlay), 3 publikasi contoh + PDF valid, Research Publishing Studio (`/admin/` dengan 8h session, BCRYPT, CSRF, Upload PDF/Logo, anak perusahaan, peneliti, Kotak Sampah, Audit Log, & 2-Tier RBAC), UI bilingual `/id/` & `/en/` dengan English SEO Metadata + Google Scholar `citation_*` + JSON-LD `@graph` + dynamic `sitemap.xml` & `feed.xml`, build Tailwind CSS (`28.916 B`), & seluruh suite QA lulus 100%. | Live |
| 2027-01-02 | *(Hook TAS v10.0)* | **v1.0.2** | Menambahkan 1 baris `<script defer src="/assets/tas/tas-client.js?v=20270102"></script>` khusus pada layout publik `templates/layout.php` (`admin-layout.php` tidak disentuh; mengukur *Scholarly Deep-Read & Citation Rate* bebas cookie/PII). Lulus `check-php83-compat.php` (`36` file), `audit-seo.php` (`24` rute), & `tests/run_tests.php` (`47/47`). | Siap Upload via Deployment Manifest |

---

## 2. Log Detail Pengembangan & Thought Process per Iterasi

### 2026-12-11 — Implementasi Penuh `v1.0.0` (Fase 1 → Fase 4) & Verifikasi QA
- **Lingkup Eksekusi (100% Zero Blast Radius):**
  - Seluruh berkas dibangun terisolasi di dalam `teknoresearch/` tanpa menyentuh file root `public_html/`, `.github/`, `/marketing/`, `/teknotools/`, `/games/`, maupun `/teknotaxai/`.
  - **Fase 1 (Fondasi & Content Engine):** `index.php`, `teknoresearch/.htaccess`, `config/{site.php, i18n.php, admin_secrets.example.php}`, `src/{App.php, Helpers.php, Router.php, AtomicStore.php, SchemaValidator.php, ContentRepository.php, MarkdownParser.php, CitationBuilder.php, MediaResponder.php}`, serta 3 *dummy paper* realistis (`enterprise-zero-trust-campus-network-architecture`, `edge-ai-predictive-maintenance-telemetry-benchmark`, `hybrid-cloud-resilience-indonesian-enterprise-erp`) lengkap dengan `meta.json`, `body.md`, `body_id.md`, dan biner `%PDF-1.4` valid.
  - **Fase 2 (UI Editorial & Research Studio):** Tailwind CSS v3.4 lokal (`src-css/input.css` → `assets/css/app.min.css` `28.916 B`), `assets/img/{brand-mark.svg, og-teknoresearch.png}`, `assets/js/{app.js, admin.js}`, `src/{AdminAuth.php, AdminController.php}`, seluruh halaman publik (`home`, `papers`, `paper-detail`, `entities`, `entity-detail`, `author-detail`, `about`, `404`), dan Studio internal (`admin-login`, `admin-studio`).
  - **Fase 3 (SEO Akademik & Feed):** `src/{SeoBuilder.php, FeedGenerator.php}` (`GTM-K8MSKHH7` khusus publik, `citation_*` Google Scholar terkonsolidasi ke `/en/papers/{slug}/`, JSON-LD `@graph`, `sitemap.xml` & `feed.xml` dinamis), serta 3 skrip verifikasi (`check-php83-compat.php`, `validate-content.php`, `audit-seo.php`).
  - **Fase 4 (Otomasi QA, Dokumentasi, & Deployment Manifest):** Template FTP manual `docs/deploy-ftp.yml.example`, suite `tests/run_tests.php` + `tests/e2e_responsive.mjs`, serta pembaruan dokumentasi & **Deployment Manifest** resmi untuk Ops Agent.
- **Hasil Verifikasi QA Terukur (`2026-12-11`):**
  - `npm run build:css`: Sukses (`424 ms`), menghasilkan `assets/css/app.min.css` (`28.916 B`).
  - `php -l` seluruh file `.php` di `teknoresearch/`: **36/36 PASS** (0 syntax error).
  - `php scripts/check-php83-compat.php`: **36/36 PASS** (0 sintaks/fungsi PHP `8.4`/`8.5` — aman 100% di server produksi `ea-php83` `8.3.37`).
  - `php scripts/validate-content.php`: **PASS** (`1` entitas induk, `3` penulis, `3` publikasi, seluruh skema JSON & biner PDF `%PDF-` valid).
  - `php scripts/audit-seo.php`: **24/24 rute publik + XML PASS** (`title <= 60`, `description 50–160`, tepat `1` `<h1>`, nol *double-escape*, canonical & `hreflang` timbal balik, Google Scholar meta + `@graph` JSON-LD, `sitemap.xml` & `feed.xml` valid, `GTM-K8MSKHH7` aktif tanpa `GTM-NK99NBN3`).
  - `node --check`: `assets/js/app.js`, `assets/js/admin.js`, dan `tests/e2e_responsive.mjs` seluruhnya lulus tanpa error.
  - `php tests/run_tests.php`: **47 PASSED, 0 FAILED** (MarkdownParser anti-XSS, CitationBuilder APA/IEEE/BibTeX, layered overlay + trash filtering, SchemaValidator, AdminAuth production secret guardrails & 429 brute-force rate limit, serta server HTTP lokal: 301 `?ref=`, `403` JSON/MD/src, PDF `200` + `206 Range`, `.bib`, `404 noindex`, `/admin/` `noindex, nofollow, noarchive` + 0 GTM).
  - `node tests/e2e_responsive.mjs` (Chrome Headless CDP pada **`360x640`**, **`768x1024`**, dan **`1440x900`**): **155 PASSED, 0 FAILED** (0 horizontal overflow di seluruh 12 rute × 3 viewport, 0 runtime JS error, 0 broken local HTTP asset, paritas menu 1:1 desktop & mobile, lazy PDF preview `<iframe>` on-click, citation tab switcher, serta E2E Studio UI First-Run Setup → Tambah Anak Perusahaan → Upload PDF → Live di `/entities/`, `/papers/`, & `sitemap.xml`).

### 2026-12-11 — Blueprint `v1.0.0` & Dokumentasi Perencanaan Lengkap (Pra-Coding)
- **Pemicu & Konteks Diskusi:**
  - Sebelum menulis kode aplikasi pertama, dilakukan klarifikasi kebutuhan bersama Lead Developer serta audit terhadap dua sub-portal aktif di repositori yang sama (`marketing/` dan `teknotools/`) guna mengambil pola terbaik yang sudah teruji di server produksi `baciro.idweb.host` (cPanel CloudLinux EL8 + LiteSpeed HTTP/3 + PHP `8.3.37` `ea-php83`).
- **6 Keputusan Final Terkunci:**
  1. **Isolasi Ruang Lingkup:** Fokus penuh hanya pada `teknoresearch/`; `teknotaxai/` ditangani AI agent lain dan tidak disentuh.
  2. **Opsi A — Zero Blast Radius Deploy:** Rilis ke produksi dikelola lewat **Deployment Manifest untuk Ops Agent** sesuai `AGENTS.md`. Template workflow GitHub Actions FTP disimpan mandiri di `teknoresearch/docs/deploy-ftp.yml.example` (manual `workflow_dispatch`) tanpa mengubah `.github/` di root repo.
  3. **Opsi C — Bilingual UI (`/id/` & `/en/`) + English SEO Metadata:** Antarmuka publik bilingual penuh Indonesia/Inggris dengan switcher `ID | EN`, namun seluruh metadata SEO (`<title>`, `<meta description>`, OpenGraph/Twitter, Google Scholar `citation_*`, `@graph` JSON-LD) tetap berbahasa Inggris dengan `citation_abstract_html_url` terkonsolidasi ke `/en/papers/{slug}/`.
  4. **Induk PT Teknotama + Tempat Upload UI/UX:** Karena belum ada anak perusahaan riil, seed awal hanya memuat **PT Teknotama Prakarsa Mulia** sebagai entitas induk terkunci (`locked: true`), disertai **Research Publishing Studio (`/teknoresearch/admin/`, strictly `noindex`)** agar staf non-teknis dapat langsung menambah anak perusahaan/unit riset, profil peneliti, dan mengunggah paper PDF dari UI tanpa mengedit JSON/FTP manual.
  5. **Desain Editorial & Lazy PDF Viewer:** Visual bergaya *research lab* (*warm alabaster*, tinta gelap, aksen biru korporat, serif editorial + sans UI + mono sitasi) dan pratinjau PDF *on-demand* native browser (`<iframe>` lazy) agar skor Lighthouse tetap `>= 95`.
  6. **Identitas Korporat & Kontak:** Tautan balik ringan `teknotama.com ↗` di navbar/footer tanpa ketergantungan CSS/JS root, plus email kontak kolaborasi riset terkonfigurasi di `config/site.php`.

---

## 3. Catatan Troubleshooting & Lessons Learned

| # | Temuan Saat Pengembangan / QA | Akar Masalah | Solusi Permanen |
| :-: | :--- | :--- | :--- |
| 1 | `npm run build:css` awal gagal karena token `decoration-navy-300` | Skala warna `navy` di `tailwind.config.js` belum menyertakan shade `300` untuk `decoration-navy-300` pada `.tr-prose a`. | Menambahkan `'300' => '#93C5FD'` pada objek warna `navy` di `tailwind.config.js` sehingga `app.min.css` ter-build bersih (`28.916 B`). |
| 2 | `scripts/validate-content.php` mendeteksi `seo_description` paper #3 sepanjang `162` karakter | Deskripsi contoh awal melebihi ambang maksimal `160` karakter yang berisiko terpotong di SERP Google. | Merapikan `seo_description` pada paper `hybrid-cloud-resilience-indonesian-enterprise-erp` menjadi `150` karakter sebelum QA final. |
| 3 | `curl` PHP di Windows CLI pada `tests/run_tests.php` terkena HTTP `400` dari proxy lokal (`Direct IP access is not allowed`) | Variabel lingkungan proxy di sesi lokal mencegat request cURL ke `127.0.0.1` bila tidak di-bypass. | Menambahkan `CURLOPT_PROXY => ''` dan `CURLOPT_NOPROXY => '*'` khusus test harness `tests/run_tests.php` agar seluruh uji integrasi HTTP ke `php -S` berjalan deterministik. |
