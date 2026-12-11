# Panduan Publikasi & Serah Terima — TeknoResearch (`PUBLISHING_GUIDE.md`)

**Portal:** TeknoResearch (`https://teknotama.com/teknoresearch/`)  
**Pengelola:** PT Teknotama Prakarsa Mulia & Anak Perusahaan  
**Target Pembaca:** Tim Riset, Staf Non-Teknis, Managing Editor, & Developer Penerus  
**Estimasi Waktu Publikasi Paper Baru:** **< 5 Menit**

> Panduan ini dirancang untuk tujuan **Zero-Maintenance Handover**: siapa pun di tim dapat menambahkan **anak perusahaan baru**, **profil peneliti**, atau **mempublikasikan paper/whitepaper baru** dengan aman tanpa risiko merusak kode inti atau database.

---

## 1. Memilih Jalur Publikasi (Dua Cara Resmi)

TeknoResearch memakai arsitektur **Layered Flat-File Storage**:

| Jalur | Cocok Untuk | Lokasi Penyimpanan | Butuh Git / FTP? |
| :--- | :--- | :--- | :---: |
| **Jalur A — Research Publishing Studio UI** (`/teknoresearch/admin/`) | **Staf non-teknis, Tim Riset, Managing Editor** (rekomendasi harian) | `teknoresearch/data/store/` *(dilindungi dari penimpaan saat deploy kode)* | **Tidak** (100% dari browser) |
| **Jalur B — Git / Flat-File CMS** (`content/`) | **Developer / Tim Engineering** yang ingin review via Pull Request Git | `teknoresearch/content/` | Ya (Git + Deployment Manifest) |

> **Catatan Penting:** Perubahan melalui **Jalur A (Studio UI)** langsung aktif secara real-time di halaman publik (`/id/`, `/en/`), `/teknoresearch/sitemap.xml`, dan `/teknoresearch/feed.xml` tanpa perlu *rebuild* atau upload ulang kode.

---

## 2. Jalur A — Publikasi & Manajemen via Research Studio UI (`/teknoresearch/admin/`)

### 2.1 Aktivasi Pertama Kali (Sekali Saja Saat Rilis Awal)
1. *(Khusus Server Live)* Admin IT menyalin `config/admin_secrets.example.php` menjadi `config/admin_secrets.php` di `/public_html/teknoresearch/config/` dan mengisi `setup_secret_key` acak (minimal 32 karakter). *(Pada server lokal `localhost`, langkah ini tidak diperlukan).*
2. Buka `https://teknotama.com/teknoresearch/admin/`.
3. Isi formulir **Aktivasi Admin Pertama** (Username, Nama Lengkap, Password minimal 8 karakter, + *Setup Key* untuk produksi).
4. Setelah berhasil, formulir aktivasi otomatis terkunci permanen. Login selanjutnya memakai username & password yang baru dibuat (sesi aktif selama **8 jam sliding**).

### 2.2 Cara Menambahkan Anak Perusahaan / Unit Riset Baru
Saat rilis awal, entitas yang tersedia baru **PT Teknotama Prakarsa Mulia** (entitas induk). Begitu anak perusahaan atau unit riset baru siap ditampilkan:
1. Login ke `/teknoresearch/admin/` → pilih tab **`Entitas & Anak Perusahaan`**.
2. Klik tombol **`+ Tambah Anak Perusahaan / Unit Riset`**.
3. Lengkapi kolom berikut:
   - **Nama Resmi Entitas** (mis. *PT Teknotama Cloud Nusantara*) — `slug` URL otomatis terbentuk dan dapat disesuaikan.
   - **Tipe Entitas:** `Anak Perusahaan (subsidiary)` atau `Unit / Lab Riset (research_lab)`.
   - **Tagline & Deskripsi (EN & ID):** Deskripsi EN digunakan untuk metadata SEO & versi `/en/`; deskripsi ID ditampilkan di UI `/id/`.
   - **Fokus Riset:** Pisahkan dengan koma (mis. `Cloud Security, Applied AI, Edge Computing`).
   - **Website Resmi** *(opsional, wajib diawali `https://`)* dan **Logo Entitas** *(opsional: PNG/JPG/WebP, maks 2 MB; jangan unggah SVG)*.
4. Klik **Simpan Entitas**. Entitas baru langsung tampil di `/id/entities/`, `/en/entities/`, dropdown filter katalog, dan siap dipilih saat mengunggah paper.

> **Proteksi Data:** Entitas induk **PT Teknotama Prakarsa Mulia** bersifat terkunci (`locked`) sehingga tidak dapat dihapus (hanya bisa diedit deskripsi/fokusnya). Anak perusahaan yang masih memiliki paper aktif juga dilindungi dari penghapusan agar tautan publik tidak rusak.

### 2.3 Cara Menambahkan Profil Peneliti / Penulis
1. Buka tab **`Peneliti (Authors)`** → klik **`+ Tambah Peneliti`**.
2. Isi **Nama Lengkap**, pilih **Afiliasi Entitas**, **Jabatan/Peran (EN & ID)**, **Bio Singkat (EN & ID)**, serta tautan akademik opsional (**Google Scholar**, **ORCID**, **LinkedIn**, **GitHub**) dan foto avatar opsional (PNG/JPG/WebP ≤ 2 MB).
3. Klik **Simpan Peneliti**. Profil peneliti langsung memiliki halaman publik sendiri di `/id/authors/{slug}/` dan `/en/authors/{slug}/`.

### 2.4 Cara Mengunggah & Mempublikasikan Paper Baru (Alur 3 Langkah)
1. Buka tab **`Publikasi (Papers)`** → klik **`+ Unggah Paper Baru`**.
2. **Langkah 1 — Berkas PDF & Identitas Dasar:**
   - Unggah file **PDF** final (maks **`25 MB`**, pastikan bukan hasil scan mentah raksasa; ideal `< 5 MB` agar cepat dibuka di HP).
   - Pilih **Tipe Dokumen**: `Academic Paper`, `Technical Whitepaper`, `Preprint`, atau `Engineering Benchmark`.
   - Pilih **Entitas Penerbit** (PT Teknotama atau anak perusahaan) dan centang **Penulis** (bisa lebih dari satu).
   - Isi **Tanggal Publikasi** (`YYYY-MM-DD`), **Versi** (`1.0`), serta **DOI** / **Nomor Laporan** bila ada.
3. **Langkah 2 — Metadata Akademik & SEO (Wajib Bahasa Inggris):**
   - **Title (EN):** Judul akademik resmi (digunakan untuk Google Scholar `citation_title` & sitasi APA/IEEE/BibTeX).
   - **SEO Title (EN):** Perhatikan indikator penghitung karakter — **target `<= 60` karakter** (mis. `Zero-Trust Campus Networks | TeknoResearch`).
   - **SEO Meta Description (EN):** Target **`120–160` karakter** ringkas dan deskriptif.
   - **Topics & Keywords (EN):** Masukkan 2–4 topik katalog dan 3–6 kata kunci riset.
   - **Abstract (EN)** & **Key Takeaways (EN)** (2–4 poin temuan utama).
   - *(Opsional)* Isi **Judul, Abstrak, & Key Takeaways Bahasa Indonesia** agar pembaca di rute `/id/` melihat ringkasan berbahasa Indonesia.
4. **Langkah 3 — Konten HTML-First (Markdown) & Publikasi:**
   - Tulis ringkasan eksekutif, metodologi, hasil utama, dan referensi menggunakan Markdown sederhana (`## Judul Bagian`, `- Poin daftar`, `**tebal**`, tabel, blok kode).
   - Periksa kotak **Pratinjau Sitasi Otomatis (APA / IEEE / BibTeX)** untuk memastikan penulisan nama penulis, tahun, dan judul sudah rapi.
   - Pilih status **`Draft`** (belum tampil ke publik, aman untuk review internal) atau **`Published`** (langsung tayang di katalog, Google Scholar meta aktif, dan otomatis masuk `sitemap.xml` + `feed.xml`).
   - Centang **`Featured Publication`** jika ingin ditampilkan di bagian sorotan Beranda.

### 2.5 Soft-Delete, Kotak Sampah, & Pembatalan Publikasi
- Menekan tombol **Hapus** pada Paper, Anak Perusahaan, atau Penulis **tidak langsung menghapus file PDF secara permanen** — item dipindahkan ke tab **`Kotak Sampah (Trash)`**.
- Baik **Editor** maupun **Admin** dapat memulihkan (*Restore*) item dari Kotak Sampah dalam 1 klik.
- Hanya akun ber-peran **Managing Editor (`admin`)** yang berhak menekan **Hapus Permanen (*Purge*)** untuk menghapus file fisik dari server.

---

## 3. Jalur B — Menambah Paper Secara Manual via Git (`content/`)

Untuk developer yang ingin memasukkan publikasi permanen ke dalam repositori Git:

1. Buat folder baru dengan nama slug huruf kecil dan tanda hubung (tanpa spasi):
   `teknoresearch/content/papers/{slug-paper-anda}/`
2. Letakkan minimal 3 berkas di dalam folder tersebut:
   - `meta.json` — mengikuti skema lengkap pada Bagian 3.4 [IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md).
   - `body.md` — naskah HTML-First dalam Markdown standar (gunakan heading mulai dari `##` karena `<h1>` sudah dipakai oleh judul halaman).
   - `paper.pdf` — file PDF valid yang dimulai dengan header `%PDF-`.
   - *(Opsional)* `body_id.md` — versi ringkasan Bahasa Indonesia untuk ditampilkan di rute `/id/papers/{slug}/`.
3. Pastikan `entity_id` merujuk ke `id` valid di `content/entities.json` dan setiap nilai pada `authors[]` merujuk ke `slug` valid di `content/authors.json`.
4. Jalankan validasi otomatis sebelum commit:
   ```powershell
   php scripts/validate-content.php
   php scripts/audit-seo.php
   ```

---

## 4. Format Markdown yang Didukung (`body.md`)

Parser internal `src/MarkdownParser.php` menyanitasi seluruh HTML mentah demi keamanan XSS, dan mendukung sintaks berikut:
- Heading: `## Bagian Utama`, `### Sub-Bagian`, `#### Detail` *(jangan gunakan `#` tunggal agar aturan SEO 1 `<h1>` per halaman tetap terjaga)*.
- Penekanan: `**tebal**`, `*miring*`, `` `kode inline` ``.
- Daftar: `- item bullet` atau `1. item bernomor`.
- Kutipan (*Blockquote*): `> Sorotan atau definisi penting`.
- Tabel GFM sederhana (`| Kolom A | Kolom B |`).
- Blok kode (*Fenced Code Block*): ```` ```json ... ``` ````.
- Tautan eksternal aman: `[Teks Tautan](https://contoh.com)` *(hanya skema `http://` & `https://` yang diizinkan)*.

---

## 5. Checklist Kualitas Wajib Sebelum Mempublikasikan Paper

- [ ] **Judul & Metadata SEO (EN):** `seo_title <= 60` karakter dan `seo_description` antara `120–160` karakter dalam Bahasa Inggris yang jelas.
- [ ] **Format Tanggal:** `published_date` memakai format ISO `YYYY-MM-DD` (otomatis dikonversi menjadi `YYYY/MM/DD` pada tag Google Scholar `citation_publication_date`).
- [ ] **Abstrak & Ringkasan HTML-First:** Abstrak utuh (`>= 80` kata) dan `body.md` berisi ringkasan metodologi/temuan agar bukan *thin content* atau sekadar tautan PDF kosong.
- [ ] **PDF Valid & Optimal:** File `.pdf` dapat dibuka bersih di browser, teks dapat diseleksi (*searchable PDF*, bukan gambar mentah tak terbaca), dan ukuran wajar (`<= 25 MB`, ideal `<= 5 MB`).
- [ ] **Verifikasi Sitasi:** Format APA, IEEE, dan file unduhan `.bib` sudah diperiksa ejaan nama penulis, tahun, dan penerbitnya.
- [ ] **Status & Entitas:** Entitas penerbit & profil penulis sudah benar, serta status diubah dari `draft` menjadi `published` setelah review final selesai.
