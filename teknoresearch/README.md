# TeknoResearch (`https://teknotama.com/teknoresearch/`)

Portal publikasi riset resmi bergaya *corporate research lab* milik **PT Teknotama Prakarsa Mulia & Anak Perusahaan** untuk mempublikasikan *academic paper*, *technical whitepaper*, *preprint*, dan *engineering benchmark* secara **HTML-First**, bilingual (**ID / EN**) dengan **metadata SEO & Google Scholar berbahasa Inggris**, serta dilengkapi **Research Publishing Studio (`/admin/`)** untuk upload paper dan pengelolaan anak perusahaan langsung dari UI.

> **Status Proyek:** `v1.0.0 Kode Selesai — HOLD PUBLIKASI INDEKS (Menunggu Penutupan Audit P0 MAJ-03 PDF Stub & Hardening MIN-09)`  
> **Dokumentasi Lengkap & SOP Wajib Dibaca:**
> - **[IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md)** — Blueprint arsitektur lengkap, *Layered Flat-File Storage* (`content/` + `data/store/`), skema JSON, kontrak SEO/Google Scholar, keamanan Studio `/admin/`, `ADR-01` s.d. `ADR-09`, serta **Bagian 9: Backlog Remediasi Audit IEEE 1028 (`MAJ-03 [P0]`, `MIN-09 [P2]`, `MIN-05 [P2]`)**.
> - **[PUBLISHING_GUIDE.md](./PUBLISHING_GUIDE.md)** — Panduan operasional <5 menit bagi staf non-teknis & developer untuk menambah anak perusahaan, profil peneliti, dan mengunggah paper baru.
> - **[LOGS.md](./LOGS.md)** — Log kronologis rilis, *thought process*, hasil QA terukur, & *lessons learned*.
> - **[AGENTS.md](./AGENTS.md)** — Kontrak teknis server riil (**cPanel / CloudLinux EL8 `baciro.idweb.host` + LiteSpeed HTTP/3 + PHP `8.3.37` `ea-php83`**; awas CLI lokal PHP `8.5.5`), limitasi keras, & SOP Deployment Manifest.
> - **[../AGENTS.md](../AGENTS.md)** — Aturan lintas-zona `teknotama.com` & daftar file live yang dilarang ditimpa.

---

## Ringkasan Arsitektur Utama

- **Isolasi 100% (*Zero Blast Radius*):** Seluruh kode, CSS hasil build, template SSR, flat-file content, sitemap, Atom feed, dan aset berada mandiri di dalam `/teknoresearch/` tanpa memuat CSS/JS ataupun secret milik situs induk `teknotama.com`.
- **Stack Produksi:** Pure Modular **PHP 8.3 (`declare(strict_types=1);`)** tanpa framework/database MySQL + **Pre-compiled Tailwind CSS** (`assets/css/app.min.css`, dikompilasi lokal) + **Vanilla ES6 JS** minimal + inline SVG (`tr_icon()`) + cache-buster otomatis berbasis `md5_file()`.
- **Bilingual UI + English SEO Metadata:**
  - UI publik lengkap dalam Bahasa Indonesia (`/teknoresearch/id/...`) & Bahasa Inggris (`/teknoresearch/en/...`) dengan *switcher* 1 klik dan redirect `301` `/teknoresearch/` → `/teknoresearch/id/` *(mempertahankan `?ref=...`)*.
  - Metadata `<title>`, `<meta description>`, OpenGraph/Twitter, Google Scholar `citation_*`, dan Schema.org `@graph` JSON-LD seluruhnya dalam **Bahasa Inggris** dengan `citation_abstract_html_url` terkonsolidasi ke `/en/papers/{slug}/` dan `citation_pdf_url` di `/papers/{slug}/paper.pdf`.
- **Layered Storage & Research Publishing Studio (`/teknoresearch/admin/`, `noindex`):**
  - Seed bawaan (`content/`) berisi entitas induk **PT Teknotama Prakarsa Mulia** beserta contoh publikasi awal.
  - Seluruh unggahan UI (anak perusahaan baru, peneliti, paper PDF, metadata, soft-delete **Kotak Sampah**, sesi 8 jam terisolasi, & audit log) disimpan atomik di `data/` (HTTP `403`, `.gitignore`, dan selalu dikecualikan dari Deployment Manifest agar **zero data loss** saat update kode).
- **Analytics:** Menggunakan container GTM publik **`GTM-K8MSKHH7`** khusus halaman publik (**dilarang** memakai `GTM-NK99NBN3` milik `/marketing/`, dan tidak dimuat di `/admin/`).

---

## Peta Fitur Utama (Target `v1.0.0`)

| Rute | Fungsi |
| :--- | :--- |
| `/id/` & `/en/` | **Research Hub:** Hero editorial, statistik ringkas, *Featured Publications*, entitas grup, & pencarian cepat. |
| `/id/papers/` & `/en/papers/` | **Katalog Riset:** Multi-filter (Entitas, Topik, Tahun, Tipe Dokumen), pencarian instan, pengurutan, & paginasi bersih. |
| `/id/papers/{slug}/` & `/en/papers/{slug}/` | **Detail Paper (HTML-First):** Abstrak, *Key Takeaways*, konten Markdown tersanitasi, **Citation Generator (APA, IEEE, BibTeX + unduh `.bib`)**, tombol **Download PDF**, *lazy-loaded* PDF viewer, & *Related Papers*. |
| `/id/entities/` & `/en/entities/{slug}/` | **Direktori Entitas Grup:** Profil PT Teknotama Prakarsa Mulia & anak perusahaan/unit riset yang ditambahkan lewat Studio UI. |
| `/id/authors/{slug}/` | **Profil Peneliti:** Bio, afiliasi, ORCID/Google Scholar/LinkedIn/GitHub, & daftar kontribusi. |
| `/id/about/` & `/en/about/` | **Tentang & Standar Editorial:** Visi R&D, standar kualitas publikasi, & kontak kolaborasi riset. |
| `/sitemap.xml` & `/feed.xml` | XML Sitemap bilingual (`xhtml:link hreflang`) & Atom feed dinamis langsung dari repositori konten. |
| `/admin/` *(Internal `noindex`)* | **Research Publishing Studio:** Login aman (BCRYPT, sesi 8 jam, CSRF, Safe First-Run Setup), upload paper PDF, kelola anak perusahaan & peneliti, Kotak Sampah, & Audit Log. |

---

## Perintah Pengembangan & QA Lokal *(Tersedia Setelah Fase 1–4 Diimplementasikan)*

```powershell
# 1. Jalankan server pengembangan lokal di dalam folder teknoresearch/
php -S localhost:8088 index.php

# 2. Kompilasi Tailwind CSS produksi ter-minify (Node.js lokal saja)
npm run build:css

# 3. Verifikasi sintaks PHP & kompatibilitas ketat PHP 8.3 (ea-php83)
php scripts/check-php83-compat.php

# 4. Validasi skema JSON konten, relasi entity/author, & file PDF valid
php scripts/validate-content.php

# 5. Audit SEO akademik, Google Scholar meta, JSON-LD, sitemap & feed
php scripts/audit-seo.php

# 6. Verifikasi sintaks JS & jalankan unit/integration test + E2E responsif
node --check assets/js/app.js
node --check assets/js/admin.js
php tests/run_tests.php
node tests/e2e_responsive.mjs
```

---

## Aturan Deployment ke Production (`/public_html/teknoresearch/`)

- Rilis ke server produksi dilakukan via **Deployment Manifest kepada Ops Agent** (bukan auto-deploy dari `git push main`). Template referensi GitHub Actions FTP tersedia secara terisolasi di `docs/deploy-ftp.yml.example`.
- **WAJIB dikecualikan dari Deployment Manifest (jangan pernah ditimpa di live server):** `data/` (menyimpan seluruh paper, PDF, anak perusahaan, akun admin, sesi, dan Kotak Sampah hasil unggahan UI), `config/*secrets*.php` *(kecuali `.example.php`)*, `*.md`, `docs/`, `src-css/`, `scripts/`, `tests/`, `node_modules/`, `package*.json`, `tailwind.config.js`, dan `.gitignore`.
- **Dilarang** membuat `ads.txt` di dalam `/teknoresearch/` atau mengubah `../sitemap.xml` B2B root.
