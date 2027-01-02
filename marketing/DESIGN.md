# Spesifikasi Arsitektur UI/UX & Design System (`Tekno AI Marketing`)

**Proyek:** Tekno AI Marketing (`https://teknotama.com/marketing/`)  
**Perusahaan:** PT Teknotama Prakarsa Mulia  
**Repository:** `Magang-Teknotama` (branch `main`)  
**Status Dokumen:** Acuan Resmi Frontend, Arsitektur Informasi, Ergonomi Interaksi & QA Visual — **Baseline `v8.0` + `v9.0–v9.2` Live + `v10.0` `TeknoAnalyticSystem` (`TAS`) 3-Mode UI IMPLEMENTED & TERVERIFIKASI (`2 Jan 2027`)**  
**Dokumen Terkait:** [README.md](./README.md) &bull; [IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md) &bull; [SECURITY.md](./SECURITY.md) &bull; [SEO_CMS_ANALYTICS_RFC.md](./SEO_CMS_ANALYTICS_RFC.md) &bull; [LOGS.md](./LOGS.md) &bull; [../AGENTS.md](../AGENTS.md)

> Dokumen ini memisahkan secara khusus seluruh perencanaan, standar desain antarmuka (*User Interface*), dan rekayasa pengalaman pengguna (*User Experience*) dari arsitektur backend. Setiap penambahan fitur, tombol, modal, atau perubahan tata letak pada `/marketing/` **wajib** mematuhi aturan di dokumen ini agar portal selalu intuitif bagi staf marketing lapangan maupun direksi tanpa perlu bertanya cara memakainya.

---

## 1. Filosofi Desain & 5 Prinsip Utama UX

Dalam prinsip *Human-Computer Interaction (HCI)*, apabila sebuah fitur/tombol sebenarnya sudah ada di halaman namun pengguna masih bingung atau harus bertanya apakah proses berjalan otomatis atau manual, maka **kesalahan berada pada desain antarmuka, bukan pada pengguna**.

Seluruh antarmuka `Tekno AI Marketing` wajib dibangun di atas **5 prinsip UX inti**:

1. **Locality of Action (*Kontrol Menempel pada Objeknya*):** Tombol yang menambah, menyegarkan, atau memfilter sebuah daftar **wajib berada langsung di header atau kartu daftar tersebut** — dilarang meletakkan tombol pemicu di kolom/area lain yang terpisah jauh saat layar di-scroll.
2. **Intent-Driven Modes (*Satu Mode untuk Satu Niat Kerja*):** Jangan menumpuk aktivitas *"Mencari prospek baru dari nol"* dengan aktivitas *"Memeriksa & menghubungi calon klien yang sudah ada"* dalam satu layar panjang. Pisahkan dengan sub-tab / mode kerja yang jelas.
3. **2-Second Sales Scannability (*Kontak & Status Lebih Dulu dari Narasi Panjang*):** Dalam 2 detik pertama membuka kartu perusahaan, staf sales harus langsung melihat: **(a) Apakah website ini benar milik target (bukan salah masuk ke Induk/Holding)?**, dan **(b) Apa email & nomor telepon/WA yang bisa dihubungi?**. Paragraf analisa AI diletakkan setelah informasi kontak utama.
4. **Visibility of System Status (*Transparansi Kesegaran, Kuota & Proses*):** Pengguna tidak boleh menebak-nebak. Tampilkan kapan sinyal berita terakhir diperbarui, berapa sisa kuota pencarian bulanan, progres *inline* langsung pada tombol yang diklik, serta kemana data berpindah setelah diklik.
5. **Zero-Fear Recoverability (*Aman dari Salah Klik di Lapangan*):** Kondisi kerja sales penuh tekanan waktu. Hapus data memakai *Soft-Delete* (**Kotak Sampah**), perusahaan yang dibuang dari riset masuk daftar **Diabaikan** (bisa dibuka kembali), dan pengiriman ke situs berindikasi *Holding/Afiliasi* dilindungi dialog konfirmasi sadar.

---

## 2. Profil Persona Pengguna & Konteks Perangkat

| Persona | Peran Sistem | Perangkat Dominan | Tujuan Utama & Batasan Kognitif |
| :--- | :---: | :--- | :--- |
| **Staf Marketing B2B** (2–3 orang aktif) | `Marketing` (`staff`) | Laptop `1366×768` di kantor & HP Android `360×640`–`400×738` saat *site survey* | Fokus mencari calon klien baru, mengirim perkenalan WA/Email, mencatat hasil *visit*, & unggah foto/BAST. **Bukan berlatar belakang IT** — alergi istilah teknis (`ICP`, `HITL`, `TOFU`) dan tidak punya waktu scroll bolak-balik. |
| **CEO / Direksi** (Pak Bram) | `CEO / Direksi` (`ceo`) | Laptop/Desktop `1280×800`–`1440×900` & HP | Membuka portal secara singkat untuk melihat angka *closing*, alasan proyek *Stuck/Lost*, tagihan proyek Deal yang BAST-nya belum lengkap, cetak PDF rapat, & kelola anggota tim. **Tidak boleh** dibebani form teknis API/webhook/log server. |
| **Ketua Marketing** *(disiapkan saat posisi terisi)* | `Ketua Marketing` (`manager`) | Laptop `1366×768`+ | Memantau beban prospek per PIC, memperbarui tabel **Master Harga**, dan membersihkan permanen item sampah yang tidak valid. |
| **Admin IT / Pengembang** | `Admin IT` (`admin`) | Desktop `1440×900`+ | Mengonfigurasi API key (Tavily/Telegram/GAS), memantau status Auto-Scheduler tanpa cPanel, dan mengaudit `System Logs`. |

---

## 3. Audit Heuristik Antarmuka `v7.1.1` (Akar Masalah yang Diperbaiki di `v8.0`)

Audit langsung pada layar produksi menemukan **6 cacat ergonomi spesifik** yang menjadi dasar perombakan tata letak `v8.0`:

| # | Gejala Kebingungan Pengguna | Prinsip UX yang Dilanggar | Akar Masalah pada Tata Letak `v7.1.1` | Solusi Struktural di `v8.0` |
| :- | :--- | :--- | :--- | :--- |
| **1** | Separuh kiri layar putih kosong saat melihat `Daftar Calon Klien`, tombol *Scan Berita* tidak terlihat. | *Gestalt Proximity* & *Locality of Action* | Grid 2 kolom timpang (`lg:col-span-5` tinggi `~650px` vs `lg:col-span-7` tinggi `~2.200px`). Kontrol pemicu tertinggal di kiri atas di luar viewport. | Pola **2-Mode Sub-Tab** + **Sticky Master-Detail**; tombol `+ Cari Klien Baru` & `Segarkan Berita` menempel langsung di header daftar masing-masing. |
| **2** | Harus scroll jauh ke bawah untuk melihat daftar klien, lalu scroll naik lagi setiap ganti PT (*yo-yo scrolling*). | *Master-Detail Convention* | Kartu detail 1 PT (`~1.000px`) ditaruh **di atas** kartu `Daftar Calon Klien Diriset`. | **Master di Kiri (`lg:col-span-4 sticky`), Detail di Kanan (`lg:col-span-8`)**. Klik PT di kiri langsung mengganti panel kanan tanpa scroll. |
| **3** | Bingung membedakan form riset 1 PT, radar berita, impor CSV, daftar riset, dan berita mentah. | *Signal-to-Noise Ratio* (*Minimalist Design*) | 3 niat kerja berbeda dijejalkan dalam satu halaman sekaligus. | Dipisah menjadi **Tab 1: `Meja Kerja Calon Klien`** (kurasi & kontak) dan **Tab 2: `+ Temukan Prospek Baru`** (pencarian sektor, berita, & input manual). |
| **4** | Mata bingung menentukan tombol mana yang harus diklik lebih dulu. | *Visual Hierarchy* (*Von Restorff Effect*) | Terdapat **4 tombol merah `#d9141d` sekaligus** dalam satu tampilan `#view-research`. | **Aturan 1 Primary Brand CTA (`#d9141d`)** per panel aktif; tombol lain wajib memakai level *Secondary* atau *Tertiary*. |
| **5** | Tidak tahu apakah daftar berita sudah basi (tanggal `1–3 Des`) atau otomatis terisi saat daftar menipis. | *Nielsen #1: Visibility of System Status* | Tidak ada timestamp *"Terakhir diperbarui"* dan tidak ada panduan saat daftar tinggal `<= 2` item. | Wajib tampilkan **Freshness Timestamp**, badge sinyal baru harian (Opsi A), & **Low-Stock Action Card** di dalam daftar antrean. |
| **6** | Email/telepon tertutup paragraf panjang; kolom kanan Kanban (`Quotation`/`Won`) tersembunyi di laptop `1366px`. | *F-Pattern Scanning* & *Cross-View Flow* | Kotak kontak ditaruh di bawah narasi AI; papan Kanban 7 kolom hanya mengandalkan scrollbar horizontal bawah. | Naikkan **Zona Kontak Siap Pakai** tepat di bawah judul perusahaan; tambah **7 Pill Loncat Tahap Kanban** & chip filter **`Prospek Saya`**. |

---

## 4. Design System & Aturan Visual Baku

### 4.1 Hirarki 3-Tingkat Tombol (*Strict Button Hierarchy*)
Dilarang menggunakan warna merah utama (`#d9141d`) untuk lebih dari satu aksi primer pada satu panel yang sedang dilihat pengguna.

| Tingkat | Peruntukan | Kelas Tailwind Standar | Contoh Penggunaan Spesifik |
| :--- | :--- | :--- | :--- |
| **1. Primary Brand CTA** | **Satu aksi tujuan akhir/utama** pada panel aktif | `bg-[#d9141d] hover:bg-[#b50e16] text-white font-bold shadow-sm` | `Pindahkan ke Pipeline & Site` (di Detail Riset), `Cari Daftar Perusahaan` (di Prospektor Sektor), `+ Tambah Lead / Site` (di Pipeline). |
| **2. Secondary Action** | Aksi penting pendamping atau pemicu langkah perantara | **Solid Gelap:** `bg-[#090d16] hover:bg-slate-800 text-white font-bold`<br>**Outline Putih:** `bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 font-bold` | `Buat Draf Email Perkenalan`, `Auto-Cari Web`, `Segarkan Berita Sekarang`, `+ Masukkan ke Meja Kerja`, `Proses Antrean`. |
| **3. Tertiary / Ghost & Destructive** | Aksi pemeliharaan, navigasi mikro, atau penghapusan | **Ghost:** `bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold`<br>**Destructive Subtle:** `bg-red-50 hover:bg-red-100 text-red-700 font-bold` | `Analisa Ulang`, `Ubah ke Holding`, `Ekspor CSV`, `Kelola Diabaikan`, dan `Hapus` (soft-delete / abaikan). |

### 4.2 Kamus 4 Warna Status Semantik
Seluruh badge, banner, dan indikator wajib konsisten menggunakan 4 kelompok warna berikut (dilarang menambah warna dekoratif acak yang mengaburkan arti status):

1. **Emerald (`bg-emerald-50 text-emerald-700 border-emerald-200`):** Terverifikasi, Siap Dihubungi (`Web OK` + ada kontak), Proyek `Deal / Selesai`, `Tersimpan DB (0 Token)`, Auto-Scheduler Aktif.
2. **Amber (`bg-amber-50 text-amber-900 border-amber-300`):** Membutuhkan perhatian/keputusan manusia — `Perlu Cek Web`, `Indikasi Induk / Holding`, `Duplikat Domain`, `Kontak Afiliasi Beda Domain`, `Follow-Up Jatuh Tempo`, `BAST Belum Lengkap`.
3. **Sky (`bg-sky-50 text-sky-900 border-sky-200`):** Alat bantu riset & sinyal baru — `+X Sinyal Berita Baru Hari Ini`, pintasan `Cari PIC IT/GA (LinkedIn)`, status `Sudah Dicek`.
4. **Red / Rose (`bg-red-50 text-red-700 border-red-200`):** Prioritas `Hot / High`, `Lewat Jatuh Tempo (Overdue)`, status `Stuck / Lost`, atau aksi destruktif.

### 4.3 Tipografi, Bahasa Antarmuka (*UX Copywriting*), & Kontras
- **Bahasa Operasional Sales (Anti-Jargon):** Gunakan istilah sehari-hari tim marketing Indonesia (*"Skor Kecocokan"* bukan *"ICP Tier"*; *"Outbox & Antrean Email"* bukan *"HITL Outbound Console"*; *"Meja Kerja Calon Klien"* & *"Temukan Prospek Baru"*).
- **Skala Keterbacaan:**
  - Judul halaman (`h1`): `14px–16px` (`font-extrabold text-slate-950`).
  - Judul kartu (`h2`/`h3`): `14px` (`font-extrabold text-slate-950`).
  - Isi teks, input form, & tabel utama: `12px` (`text-xs text-slate-700`), tinggi baris longgar (`leading-relaxed`).
  - Label mikro / badge: minimum `10px–11px` (`font-bold`), kontras teks terhadap latar wajib memenuhi **WCAG AA (`>= 4.5:1`)**.
  - Alamat email, nomor telepon, URL, dan ID tiket wajib memakai `font-mono` dengan `break-all` agar mudah dipindai mata dan tidak pernah merusak lebar kartu di layar sempit.

---

## 5. Arsitektur Informasi & Wireframe Halaman (`v8.0`)

### 5.1 Peta Alur Kerja Lintas-Menu (*End-to-End User Flow*)

```mermaid
flowchart LR
    A["1. Cari Target Klien\nMode: + Temukan Prospek Baru\n(Sektor Tavily / 10 RSS / Manual)"] -->|"Pilih Kandidat"| B["2. Cari Target Klien\nMode: Meja Kerja Calon Klien\n(Verifikasi Web & Pilih Kontak)"]
    B -->|"Buat Draf Email"| C["Outbox & Antrean Email\n(Auto-Buka Lipatan Sidebar\n+ Highlight Baris Baru)"]
    B -->|"Pindahkan ke Pipeline"| D["3. Pipeline & Site\n(Filter 'Prospek Saya' +\n7 Pill Tahap Kanban + BAST)"]
    D -->|"Jatuh Tempo H+3"| E["Lonceng Pengingat Header\n(Tindak Lanjut 1-Klik\nTanpa Scroll Kanban)"]
    D -->|"Rekap Mingguan/Bulanan"| F["4. Laporan Manajemen\n(Cetak PDF Direksi & Excel)"]
```

---

### 5.2 Spesifikasi Detail `Cari Target Klien` (`#view-research` — Redesign 2-Mode)

#### A. Bar Sub-Navigasi Atas (`Segmented Intent Bar`)
Terletak paling atas di `#view-research`, selalu terlihat jelas:
- **Tombol Mode 1:** **`Meja Kerja Calon Klien`** + badge jumlah antrean aktif `(X)`. *(Aktif secara default apabila `X > 0`; jika antrean `0` sama sekali, otomatis membuka Mode 2 agar pengguna baru langsung diarahkan mencari prospek!).*
- **Tombol Mode 2:** **`+ Temukan Prospek Baru`** + badge biru muda **`N sinyal baru`** apabila Auto-Refresh harian (Opsi A) menemukan berita peluang baru hari ini yang belum ditinjau.
- **Sisi Kanan Bar:** Tombol ringan `Diabaikan (Y)` (membuka daftar perusahaan yang pernah dihapus/diabaikan untuk dipulihkan bila perlu) & `Ekspor Riset CSV`.

#### B. Tata Letak Mode 1 — `Meja Kerja Calon Klien` (*Sticky Master-Detail*)

```text
+---------------------------------------------------------------------------------------------------+
|  [● Meja Kerja Calon Klien (2) ]   [ + Temukan Prospek Baru (4 baru) ]     Diabaikan (3) | CSV    |
+-----------------------------------+---------------------------------------------------------------+
| ANTREAN KLIEN (lg:col-span-4)     | DETAIL & KONTAK PERUSAHAAN (lg:col-span-8)                    |
| (Sticky lg:top-20, max-h calc)    |                                                               |
| [Cari nama/industri...] [+ Baru]  | ZONA 1 — IDENTITAS & KEPERCAYAAN WEBSITE                      |
| --------------------------------- | [Anak Usaha / Site] [Ubah ke Holding] [Domain Terverifikasi]  |
| ● PT JIEP              [Skor 84]  | PT Jakarta Industrial Estate Pulogadung (JIEP)     [84 / 100] |
|   Kawasan Industri • Siap Kontak  | https://jiep.co.id  •  [Perbarui / Cek Ulang URL Website v]   |
| --------------------------------- | (Banner Kuning muncul DI SINI hanya bila Indikasi Holding /   |
|   PT Kawasan Industri  [Skor 85]  |  Duplikat Domain / Verify-Before-Lock pilih kandidat)         |
|   Sinyal B2B • Cek Ulang Web      | ------------------------------------------------------------- |
| --------------------------------- | ZONA 2 — KONTAK SIAP PAKAI (Posisi Atas, Langsung Terlihat!)  |
| +-------------------------------+ | EMAIL DOMAIN UTAMA (Klik untuk pilih tujuan):                 |
| | Antrean tinggal 2 perusahaan. | | [✓ sekretariat@jiep.co.id]  [info@jiep.co.id]                 |
| | Cari pabrik, gudang, RS, atau | | Bantu cari: [Cari Email ("@jiep.co.id") ->] [PIC LinkedIn ->] |
| | kantor baru per sektor/berita.| | TELEPON / WA & LOKASI (Klik untuk pilih):                     |
| |   [ + Temukan Prospek Baru ]  | | [✓ +62 (21) 4600305]  •  Jakarta Timur, Pulogadung            |
| +-------------------------------+ | (Kotak Amber terpisah bila ada Email Anak Usaha + Riset Ini)  |
|                                   | ------------------------------------------------------------- |
|                                   | ZONA 3 — ANALISA KEBUTUHAN IT & STRATEGI PENDEKATAN           |
|                                   | Ringkasan profil 2-3 kalimat, bullet kebutuhan Fiber/CCTV/    |
|                                   | Rack Server, Jabatan Target PIC, & Strategi Pendekatan.       |
|                                   | ------------------------------------------------------------- |
|                                   | ZONA 4 — BAR EKSEKUSI & KONTAK TERPILIH                       |
|                                   | Kontak aktif: sekretariat@jiep.co.id • +62 (21) 4600305       |
|                                   | [ Pindahkan ke Pipeline & Site ] [ Buat Draf Email ] [Ulang]  |
+-----------------------------------+---------------------------------------------------------------+
```

- **Adaptasi Mobile (`360×640` – `768×1024`):**
  - Saat pengguna di HP mengetuk salah satu perusahaan pada `Antrean Klien`, viewport otomatis bergulir halus (*smooth scroll*) ke puncak `Detail & Kontak Perusahaan`.
  - Di puncak kartu detail pada layar `< 1024px`, tampil bar navigasi tipis **`↑ Kembali ke Antrean Klien (2)`** sehingga pengguna HP dapat berpindah daftar ↔ detail dalam 1 ketukan tanpa scroll manual panjang.

#### C. Tata Letak Mode 2 — `+ Temukan Prospek Baru` (*3 Jalur Akuisisi Hulu yang Terorganisir*)
Di dalam Mode 2, pengguna memilih sumber prospek lewat **3 sub-pilihan jelas** (tanpa menumpuk form panjang sekaligus):

1. **Jalur 1 (Default Mode 2): `Cari per Sektor & Wilayah` (*Active B2B Prospector — Tavily/Serper*)**
   - **Bar Kontrol Visual Ringkas:**
     - **Pilih Sektor (6 Kartu/Chip Klik Cepat):** `Pabrik & Manufaktur`, `Gudang & Logistik`, `RS & Klinik`, `Kantor & Fit-Out`, `Hotel & Kampus`, `Mitra Kontraktor Interior`.
     - **Pilih Wilayah Fokus:** Dropdown + input bebas (*Cikarang, Karawang, Bekasi, Tangerang, Pulogadung/Jaktim, Jakarta Selatan, Surabaya, Seluruh Indonesia*).
     - **Mode Sinyal:** `Perusahaan & Fasilitas Aktif` | `Sedang Rekrut Tim IT` | `Ekspansi & e-Procurement`.
     - **Bar Bawah Form:** Indikator transparan `Kuota Pencarian Gratis: X / 1.000 bulan ini (Cache 24 jam aktif)` + 1 Primary CTA **`Cari Daftar Perusahaan`**. *(Jika API key belum dipasang, otomatis menampilkan banner panduan jujur + tombol 1-klik **Buka Pencarian Google Terkurasi** agar staf tetap produktif 100%).*
   - **Area Hasil Preview (`0` Token AI — *Selective Import*):**
     - Menampilkan daftar perusahaan yang ditemukan lengkap dengan **Nama**, **Domain Resmi**, **Cuplikan Singkat**, **Skor Awal**, serta **Badge Deduplikasi 4-Lapis** (`Baru`, `Sudah di Pipeline`, `Sudah di Meja Kerja`, `Pernah Diabaikan`).
     - Tombol per baris **`+ Ambil & Cek Kontak`** (dan tombol kolektif **`+ Ambil 3 Teratas Baru`**) yang langsung mem-crawl kontak situsnya dan memindahkannya ke Mode 1 (`Meja Kerja Calon Klien`).

2. **Jalur 2: `Sinyal Berita Ekspansi (10 Sumber RSS)`**
   - **Header Transparan & Co-located Action:** Menampilkan **`10 Sumber Aktif • Terakhir diperbarui: Hari ini, 07:30 WIB`** tepat bersebelahan dengan tombol **`Segarkan Berita Sekarang`** dan **`Kelola Sumber (10)`** (lipatan `<details>` untuk mengaktifkan/menonaktifkan tiap sumber atau menambah Google Alerts).
   - **Filter Cepat Sinyal:** Chip **`Ada Nama Perusahaan (Siap Riset)`** *(default terpilih agar staf langsung melihat peluang yang punya target jelas!)* | **`Semua Berita`** | **`Info Tren Pasar`**.
   - Setiap kartu sinyal yang memiliki perusahaan menampilkan chip hijau `Target: [Nama Perusahaan]` (termasuk hasil ekstraktor 2-tahap tanpa awalan `"PT"`) dan tombol langsung **`+ Masukkan ke Meja Kerja`**.

3. **Jalur 3: `Input Manual 1 Perusahaan / Impor CSV`**
   - Form bersih untuk mengetik 1 Nama PT + Website Resmi (saat staf mendapat referensi lapangan/kartu nama) serta kotak tempel CSV massal (`Nama, Website, Industri`) untuk mengimpor daftar tenant kawasan industri.

---

### 5.3 Penyempurnaan Ergonomi Halaman Lain (`v8.0`)

1. **`Ringkasan` (`#view-overview`):**
   - Strip **Alur Harian Tim** disempurnakan menjadi 4 langkah utuh yang dapat diklik langsung:
     `1. Temukan Prospek Baru` → `2. Cek Pengingat Follow-Up` → `3. Update Site & Upload BAST` → `4. Cetak Laporan Rapat`.
2. **`Pipeline & Site` (`#view-leads`):**
   - **Chip Filter Kepemilikan Cepat:** Toggle 1-klik **`Semua Tim`** vs **`Prospek Saya`** (memfilter `assigned_to` sesuai akun yang sedang login) tepat di sebelah kotak pencarian.
   - **Bar Navigasi 7 Tahap Kanban (*Stage Jump Bar*):** Deretan chip ringkas (`New Lead (2)` • `Contacted (1)` • `Visit (1)` • `Quotation (0)` • `Won (1)` • `Selesai (0)` • `Stuck/Lost (0)`) tepat di atas papan Kanban. Mengklik salah satu tahap otomatis menggeser papan Kanban secara halus ke kolom tersebut sehingga kolom kanan tidak lagi tersembunyi di layar laptop `1280px–1366px`.
3. **`Outbox & Antrean Email` (`#view-outbound`):**
   - Saat pengguna menekan `Buat Draf Email Perkenalan` dari `Cari Target Klien` atau `Jadwalkan Outbox` dari `Pipeline`, sistem otomatis membuka grup sidebar `Alat Bantu (Opsional)`, berpindah ke tampilan `Outbox` (bila dari Riset), dan memberi sorotan visual sementara (`ring-2 ring-amber-400 bg-amber-50/40`) pada baris prospek yang baru dibuat agar konteks fokus pengguna tidak terputus.

---

## 6. Standar State Mikro, Interaksi & Pencegahan Kesalahan

Setiap komponen interaktif di frontend wajib menangani **5 state** berikut secara eksplisit:

1. **Idle / Ready State:** Label tombol menggunakan kata kerja aktif yang menjelaskan hasil (*"Cari Daftar Perusahaan"*, *"Segarkan Berita Sekarang"*, *"Pindahkan ke Pipeline & Site"*).
2. **Loading / In-Flight State (*Inline Feedback*):** Tombol yang diklik langsung `disabled`, menampilkan spinner kecil + teks progres spesifik (*"Memindai 10 sumber berita..."*, *"Mencari website & kontak..."*), mencegah klik ganda (*double-submit*).
3. **Empty & Low-Stock State:** Dilarang hanya menampilkan teks mati *"Belum ada data."* tanpa jalan keluar. Wajib sertakan tombol tindakan yang relevan (contoh: saat `Outbox` kosong, tampilkan tombol *Buka Meja Kerja Calon Klien* atau *Tambah Prospek Manual*).
4. **Background Tick Safety:** Pembaruan berkala di latar belakang (`POST ?action=auto_tick` tiap 5 menit) **dilarang keras** memanggil fungsi render penuh yang me-reset nilai `<input>` / `<textarea>` yang sedang diketik pengguna (`document.activeElement` protection).
5. **Anti-Autofill Browser:** Input kredensial/kunci rahasia di Pengaturan & Manajemen User wajib mempertahankan pola `readonly data-no-autofill="1"` yang terbuka otomatis saat menerima fokus pengguna (`pointerdown`/`focus`/`keydown`).

---

## 7. Matriks Breakpoint & Checklist Wajib QA Frontend

Setiap perubahan UI pada `/marketing/` wajib diuji secara terukur (via headless Chrome CDP / browser verifier) pada **5 ukuran layar referensi** sebelum di-push dan dibuatkan Deployment Manifest:

| Kategori Perangkat | Resolusi Uji | Syarat Lulus Mutlak |
| :--- | :---: | :--- |
| **Mobile Kecil (Android Lapangan)** | `360 × 640` | `document.documentElement.scrollWidth <= window.innerWidth + 1` (`0px` overflow), kartu/modal tidak terpotong di tepi kanan, target sentuh tombol `>= 32px–36px`, navigasi *back-to-list* berfungsi. |
| **Mobile Standar** | `400 × 738` | Chip kontak, URL panjang (`break-all`), dan banner peringatan terbungkus rapi (`flex-wrap`, `min-w-0`). |
| **Tablet Potret** | `768 × 1024` | Grid form 2 kolom (`sm:grid-cols-2`) proporsional, modal berada di tengah dengan scroll internal (`max-h-[90vh]`). |
| **Tablet Lanskap / Laptop Kecil** | `1024 × 768` | Sidebar tetap (`w-64`) aktif, layout *Sticky Master-Detail* `4:8` di `Cari Target Klien` sejajar tanpa tumpang tindih, *Stage Jump Bar* Kanban berfungsi. |
| **Desktop Kantor** | `1440 × 900` | Kepadatan informasi seimbang (`max-w-7xl`), tidak ada ruang kosong timpang (*dead column*), hirarki 1 Primary CTA terjaga. |

### Checklist 8 Poin Sebelum Rilis Frontend (`v8.0` Terverifikasi)
- [x] Hanya ada **1 Primary Brand CTA (`#d9141d`)** pada setiap area kerja aktif (terverifikasi otomatis lewat `test_v8_ui_e2e.mjs`; chip email aktif diubah ke `sky-700` & tombol `Auto-Cari Web` diubah ke Secondary Outline).
- [x] Kontrol tambah/segarkan/filter berada langsung di header atau footer daftar yang dimanipulasinya (*Locality of Action*).
- [x] Seluruh data dinamis dirender melewati `escapeHtml()` / `safeHttpUrl()` (bebas XSS) dan seluruh `POST` menyertakan header `X-CSRF-Token`.
- [x] `0` uncaught JavaScript error di console browser dan `0` kegagalan pemuatan aset lokal.
- [x] Cache-buster `./assets/app.js?v=20261212` sudah dinaikkan di `marketing/index.php`.
- [x] Tag `GTM-NK99NBN3` dan `<meta name="robots" content="noindex, nofollow, noarchive">` tetap utuh.
- [x] Seluruh tampilan khusus `Admin IT` tersembunyi bersih saat login sebagai `CEO / Direksi`, `Ketua Marketing`, dan `Marketing` (lulus regresi `test_v6_ui_e2e.mjs`).
- [x] Lulus pengujian `360×640`, `400×738`, `768×1024`, `1024×768`, dan `1440×900` tanpa *horizontal overflow* dan tanpa *card clipping* (`test_v8_ui_e2e.mjs` + `test_v6_ui_e2e.mjs` `offenders: []`).

---

## 8. Spesifikasi UI/UX Ekspansi `v9.0` — *Dual-Workspace Switcher* & `Workspace 2: SEO & Analytics Hub` (`STATUS: IMPLEMENTED & TERVERIFIKASI — 25 Des 2026`)

Bagian ini mendefinisikan arsitektur informasi, tata letak visual, dan ergonomi interaksi untuk ekspansi [SEO_CMS_ANALYTICS_RFC.md](./SEO_CMS_ANALYTICS_RFC.md) agar penambahan fitur analitik multi-subfolder dan SEO CMS **sama sekali tidak mengotori kesederhanaan meja kerja sales B2B `v8.0`**, sekaligus langsung dipahami oleh PIC sub-portal (`teknogame`, `teknotools`, dll.), Mentor, maupun CEO (Pak Bram).

### 8.1 Tambahan Persona Pengguna Baru (`v9.0`)
| Persona Baru | Peran & Label Scope | Tujuan Utama & Aturan Isolasi Tampilan |
| :--- | :--- | :--- |
| **PIC / Lead Sub-Portal Produk** *(mis. Tim TeknoGame / TeknoTools)* | `manager` / `staff` + `scopes: ["teknogame"]` | Memantau jumlah pengunjung, kata kunci Google yang masuk ke `/games/`, mengoptimalkan judul/deskripsi game yang CTR-nya rendah, & melihat ide tren game. **Wajib memiliki tampilan bersih khusus produknya sendiri (0 menu CRM B2B, 0 tombol ganti ke subfolder lain).** |
| **Growth / Mentor Multi-Produk** | `manager` + `scopes: [5 zona publik]` | Membandingkan performa trafik antar-subfolder, meninjau & menyetujui eksperimen CTR 14 hari, serta menjaga kualitas tag SEO tanpa harus membuka proyek BAST konstruksi kabel. |

### 8.2 Desain *Adaptive Dual-Workspace Switcher* (Anti-Kebingungan Peran)
Kontrol perpindahan ruang kerja di puncak sidebar (`w-64`) beradaptasi secara otomatis berdasarkan `user.scopes`:
1. **Akun Sales Murni (`scopes: ["b2b_crm"]`):** *Workspace Switcher* **disembunyikan penuh**. Staf sales melihat sidebar 5-menu CRM `v8.0` yang identik 100% seperti hari ini (nol beban kognitif baru).
2. **Akun Sub-Portal Murni (`scopes: ["teknogame"]`):** *Workspace Switcher* **disembunyikan penuh**, diganti badge identitas terkunci di bawah logo: **`Area Kerja: TeknoGame (/games/)`**. User langsung berada di Workspace 2 tanpa bisa tersesat ke menu lain.
3. **Akun Eksekutif / Multi-Scope (`Pak Bram CEO`, `Admin IT`, `Mentor`):** Menampilkan **Segmented Workspace Switcher** kompak 2 tombol di puncak sidebar:
   - `[ 💼 CRM B2B ]`  |  `[ 📈 SEO & Analitik ]`
   - Saat `[ 📈 SEO & Analitik ]` aktif, header atas menampilkan **Bar Pill Pemilih Subfolder** (*Locality of Action*):
     `Semua Ekosistem` • `Web Utama (/)` • `TeknoGame` • `TeknoTools` • `TeknoResearch` • `TeknoTax AI` *(hanya merender pill yang diizinkan di `user.scopes`, `flex-wrap` rapi di mobile `360×640`)*.

### 8.3 Struktur 4 Menu Fokus di Sidebar `Workspace 2: SEO & Analytics Hub`
Mengikuti aturan kesederhanaan `v6.0–v8.0`, sidebar Workspace 2 dibatasi ketat hanya **4 menu operasional + Pengaturan**:
1. **`Trafik & Konversi` (`#view-hub-overview` — Fase 9A):**
   - **Bar Kontrol Konteks (Sticky Top):** Pemilih Subfolder + Pemilih Rentang Waktu (`7 Hari`, `28 Hari`, `90 Hari`, `Custom`) + Toggle `Bandingkan Periode Sebelumnya` + Timestamp kesegaran data (*"Sinkron terakhir: 2 jam lalu"*) + tombol Secondary `Segarkan Data`.
   - **Strip 6 Kartu KPI Ber-Delta (`▲ +14.2%` Emerald / `▼ -5.1%` Rose):**
     1) *Tayangan Google (Impressions)*, 2) *Klik Pencarian Organik & CTR*, 3) *Posisi Rata-Rata Google*, 4) *Pengunjung Aktif (GA4)*, 5) *Engagement Rate & Durasi*, 6) *Konversi Bisnis Nyata (1st-Party)*.
   - **Grafik Garis Ganda & Overlay Anotasi SEO (SVG Lokal Bebas CDN):** Memplot kurva *Klik Organik / Pengunjung Aktif* bersama **garis vertikal bertanda pin** setiap kali ada perubahan tag SEO pada subfolder tersebut, sehingga korelasi kenaikan/penurunan langsung terlihat mata.
   - **Grid Bawah 3 Panel Ringkas:** *Corong Penuh (Tayang SERP → Klik → Sesi Engaged → Konversi Produk)*, *Sumber Akuisisi & Referral Internal (`?ref=teknotamacom`)*, serta *Perangkat & Kota Teratas*.
2. **`Kata Kunci & Halaman` (`#view-hub-keywords` — Fase 9A):**
   - Sub-tab `Kata Kunci Pencarian Google` vs `Halaman Terpopuler`.
   - Chip filter cepat 1-klik: `Semua` • `Peluang Naik (Posisi 4–20)` • `CTR Rendah` • `Sedang Naik Daun (Rising)` • `Indikasi Bentrok (Cannibalization)`.
   - Di setiap baris halaman tersedia tombol aksi langsung (*Locality of Action*): **`Optimasi SEO Halaman Ini →`** yang langsung membuka halaman tersebut di menu #3.
3. **`Kelola Tag SEO` (`#view-hub-seo-cms` — Fase 9B & 9C):**
   - Menggunakan pola **Sticky Master-Detail `4:8`** yang sudah terbukti ergonomis di `Cari Target Klien v8.0` (dengan tombol `↑ Kembali ke Daftar Halaman` pada mobile `< 1024px`):
     - **Kolom Kiri (`lg:col-span-4`):** Daftar halaman dari `sitemap.xml` subfolder terpilih + pencarian path/judul + badge kesehatan (`SEO Optimal` Emerald, `Perlu Optimasi CTR` Amber, `Override Aktif` Sky).
     - **Kolom Kanan (`lg:col-span-8`):**
       1. **Live Google SERP Pixel Preview (Toggle `Mobile` / `Desktop`):** Menampilkan pratinjau hasil pencarian Google secara *real-time* saat mengetik lengkap dengan meter lebar piksel (`Title <= 580px`, `Description <= 920px`).
       2. **Kartu Keselarasan `<h1>` & Tag Terkunci:** Menampilkan teks `<h1>` aktual halaman berdampingan dengan `<title>` + indikator kecocokan topik, serta deretan badge gembok hijau (*"GTM, Verifikasi GSC, Canonical & AdSense Terlindungi Sistem"*).
       3. **Form Atribut Terstruktur:** Input `Judul SEO`, `Deskripsi Meta`, `Gambar Share OG`, builder tanya-jawab `FAQ Schema` (tanpa ketik JSON mentah), & catatan alasan perubahan.
       4. **Aturan Ketat 1 Primary Brand CTA:** Tepat **1 tombol merah `#d9141d`** (`Terbitkan Perubahan SEO` untuk `Lead/CEO/Admin`, atau `Simpan Usulan Draf` untuk `Staff`), didampingi tombol Secondary `Riwayat & Kembalikan Versi Sebelumnya (1-Klik)`.
4. **`Peluang & Tren AI` (`#view-hub-copilot` — Fase 9D):**
   - **Tab 1 — `Peluang CTR Cepat (Posisi 4–20)`:** Kartu rekomendasi siap tinjau dari data nyata GSC + perbandingan *Judul Saat Ini vs Usulan AI* + tepat 1 Primary CTA **`Setujui & Mulai Uji 14 Hari`**, dilengkapi papan status eksperimen berjalan (`Running`, `Winner`, atau tombol `Kembalikan ke Judul Awal`).
   - **Tab 2 — `Tangkap Tren Google (FAQ & Ide Konten)`:** Menampilkan topik *Rising/Breakout* yang relevan dengan subfolder terpilih beserta generator `Paket FAQ Schema Pendukung` atau `Content Brief Halaman Baru` (*0 mutasi otomatis tanpa persetujuan manusia*).
5. **`Pengaturan` (`#view-settings` — Bersama):**
   - Di Manajemen Anggota Tim (`CEO` & `Admin IT`), modal tambah/edit user dilengkapi **Pemilih Label Akses (`Checkboxes Scope`)** yang jelas: `CRM Sales B2B`, `Web Utama (/)`, `TeknoGame`, `TeknoTools`, `TeknoResearch`, `TeknoTax AI`, atau `Semua Ekosistem`.
   - Khusus `Admin IT`: Kartu `Integrasi Google Search Console & GA4 (Read-Only Service Account)` dengan input ber-proteksi `data-no-autofill="1"` dan tombol `Tes Koneksi`.

### 8.4 Tambahan Aturan QA Visual Khusus `Workspace 2` & Status Verifikasi (`25 Des 2026`)
- **Grafik SVG Responsif & Patuh CSP:** Seluruh chart dirender memakai elemen `<svg viewBox="...">` responsif dengan `w-full h-auto` dan legenda `flex-wrap` sehingga **tidak pernah memicu horizontal overflow pada layar `360×640`** dan **0 ketergantungan script CDN eksternal**.
- **Tabel Lebar di Mobile `360×640`:** Tabel kata kunci dan halaman wajib dibungkus kontainer `overflow-x-auto max-w-full` lokal (atau tampilan kartu ringkas pada `< 640px`) sehingga halaman utama tetap terkunci `scrollWidth <= innerWidth`.
- **Hasil QA Otomatis `v9.0` (`test_v9_ui_e2e.mjs` — `41/41 PASS`):** *Adaptive Dual-Workspace Switcher* (Admin/CEO switcher, `gamepic` terkunci Workspace 2 tanpa menu CRM, `sales1` tanpa switcher), grafik SVG 2-seri + pin anotasi SEO, filter Kata Kunci, *Sticky Master-Detail SEO Editor* + *Live Desktop/Mobile SERP Pixel Preview*, tepat **1 Primary Brand CTA (`#d9141d`)** per view aktif, Copilot cards, modal `Label Akses`, **`20/20` cek overflow lintas `360×640`–`1440×900` × 4 view**, serta **`0` pelanggaran CSP / CDN / console error JS**. Regresi `v8.0` (`49/49 PASS`), `v6.0` (`33/33 PASS`, 9 view `offenders: []`), `v8.1` (`36/36 PASS`), dan `v4.0` (`20/20 PASS`) seluruhnya lulus.

---

## 9. Spesifikasi UI/UX `v9.1` — Arsitektur Penyajian 2-Lapis (*Bahasa Bisnis Eksekutif* + *Meja Kerja Analis "Show Your Work"*) & Disclaimer Verifikasi Silang (`STATUS: IMPLEMENTED & TERVERIFIKASI — 27 Des 2026`)

Bagian ini mendefinisikan standar desain interaksi untuk fitur **Augmented Analytics & Decision Intelligence (`v9.1`)** pada `[SEO_CMS_ANALYTICS_RFC.md Bagian 12](./SEO_CMS_ANALYTICS_RFC.md)`.

### 9.1 Masalah UX yang Diselesaikan: Menjembatani CEO/Mentor vs Data Analyst
Dashboard tingkat lanjut sering gagal karena salah satu dari dua ekstrem:
- **Terlalu teknis di permukaan** (penuh istilah *Z-Score*, *MAD*, *RMSE*, *Kitagawa-Oaxaca* yang membingungkan CEO/manajer bisnis), atau
- **Kotak hitam tanpa bukti (*Black-Box Insight*)** (hanya kalimat klaim AI tanpa tabel pembuktian matematika, sehingga Data Analyst tidak berani memercayainya).

Solusi `v9.1` menggunakan pola **2-Layer Progressive Disclosure**:
1. **Lapis 1 — Bahasa Bisnis Eksekutif (*Tampil Terbuka Secara Default*):**
   - Menjawab dalam 5 detik memakai Bahasa Indonesia bisnis polos tanpa jargon statistik: **(a) Kesimpulan Kesehatan & Arah Tren**, **(b) Mengapa Berubah (Penyumbang Terbesar)**, **(c) Peringatan Anomali / Kebocoran Halaman**, dan **(d) 3 Rekomendasi Prioritas Berdampak Tertinggi** lengkap dengan tombol aksi 1-klik.
2. **Lapis 2 — Meja Kerja Analis (*"Lihat Bukti Hitungan & Meja Kerja Analis"* — Laci `<details>` / Tabular Workbench):**
   - Tepat di bawah kartu kesimpulan tersedia pengungkit **`Buka Meja Kerja Analis & Bukti Hitungan Lengkap`**.
   - Ketika dibuka oleh Data Analyst / Mentor, menampilkan **meja kerja statistik utuh**: rumus matematis eksplisit, parameter model ($N$ hari observasi, median strata $\tilde{x}_G$, $\text{MAD}_G$, skor $M_t$, komponen Kitagawa $\Delta C_{\text{demand}}$ vs $\Delta C_{\text{rank/ctr}}$, parameter Holt $\alpha, \beta, \phi, \hat{\sigma}_e$), asal sumber tabel (`GSC` / `GA4` / `SQLite Produk Riil` vs `[Proksi Engagement GA4]`), tabel angka mentah periode berjalan vs pembanding, serta tombol Secondary **`Ekspor Bukti Hitungan (CSV)`** untuk diaudit ulang di Excel/Python/R.

### 9.2 Desain Wajib Tata Kelola Verifikasi: *Mandatory Cross-Check Disclaimer*
Sesuai arahan tata kelola analitik perusahaan, sistem analitik otomatis berfungsi sebagai **asisten triase awal (*first-pass analyst*)**, bukan pengganti verifikasi manusia. Oleh karena itu:
1. **Banner Permanen Tidak Dapat Ditutup (*Non-Dismissible Governance Notice*):**
   - Diletakkan langsung di footer/header kartu **Analisa & Rekomendasi Otomatis** (dan wajib ikut tercetak saat pengguna menekan **`Cetak PDF`** maupun baris header **`Ekspor Bukti Hitungan (CSV)`**):
   > **Catatan Tata Kelola & Wajib Cross-Check:** *Kesimpulan otomatis, deteksi anomali, kuadran konversi, dan proyeksi 14 hari dihitung secara statistik dari data GSC (jeda finalisasi Google ~48 jam), GA4 (terpengaruh AdBlocker browser), serta agregat database internal. **Data Analyst / PIC terkait wajib melakukan cross-check (verifikasi silang) terhadap tabel bukti hitungan mentah dan konteks operasional lapangan sebelum mengambil keputusan strategis, kampanye, atau anggaran.***
2. **Badge Kepercayaan Sampel (*Sample-Confidence Pill*):**
   - Setiap kartu insight wajib menyertakan indikator kejujuran sampel:
     - `Kepercayaan Tinggi (N >= 28 hari)` — Emerald
     - `Indikasi Awal (14 <= N < 28 hari)` — Sky
     - `Sampel Terbatas — Perlu Cross-Check Ekstra (N < 14 hari, Proyeksi Dinonaktifkan)` — Amber.

### 9.3 Tata Letak Spasial di `#view-hub_overview` & Aturan Responsif `360×640`
Urutan vertikal pada tab **`Trafik & Konversi`** diatur agar alur berpikir mengalir dari *Keputusan $\rightarrow$ Angka Utama $\rightarrow$ Tren & Proyeksi $\rightarrow$ Kuadran Halaman $\rightarrow$ Bukti Analis*:
1. **Bar Filter Konteks & Pengingat Operasional** *(eksisting `v9.0.2`: Subfolder Pills, Rentang Waktu, `#hub-sync-meta`, `#hub-ops-reminders`)*.
2. **Panel `Ringkasan Analis Otomatis` (Lapis 1 + Lapis 2 + Disclaimer Cross-Check):**
   - Header: Kalimat utama bahasa bisnis + badge **Skor Kesehatan Subfolder (`0–100`)** + badge **Kepercayaan Sampel ($N$)**.
   - Grid 3 Kolom (`grid-cols-1 lg:grid-cols-3 gap-3 min-w-0`):
     1) *Mengapa Angka Berubah? ( Penyumbang Utama )*,
     2) *Radar Anomali & Halaman Mulai Layu*,
     3) *3 Aksi Prioritas Minggu Ini* (maksimal 1 tombol merah `#d9141d` di seluruh view aktif sesuai aturan Design System; aksi kartu memakai *Secondary Dark/Outline*).
   - Banner **Wajib Cross-Check** (`bg-amber-50/70 border-amber-200 text-[11px]`).
   - Laci lipat `<details id="hub-analyst-workbench">`: **Meja Kerja Analis & Bukti Hitungan Statistik** (4 sub-tabel ber-`overflow-x-auto max-w-full` + tombol `Ekspor Bukti Hitungan CSV`).
3. **Strip 6 Kartu KPI + Grafik SVG Tren & Proyeksi 14 Hari:**
   - Grafik SVG lokal (`<svg viewBox="...">`) diperluas di sisi kanan dengan **garis putus-putus proyeksi 14 hari** + **poligon bayangan pita kepercayaan 80% (`fill-opacity="0.12"`)** + **titik penanda anomali** (tanpa library chart CDN eksternal, `0` pelanggaran CSP).
4. **Panel `Matriks 4 Kuadran: Trafik vs Nilai Bisnis Nyata`:**
   - 4 tab/kartu kuadran (*Bintang Utama*, *Permata Tersembunyi — Prioritas SEO*, *Bocor / Friksi UX*, *Halaman Pasif*) dengan pembeda visual tegas antara **`[Konversi DB Riil]`** dan **`[Proksi Engagement GA4]`**.
5. **Aturan Anti-Overflow Mobile `360×640` & Hasil QA (`27 Des 2026`):**
   - Seluruh tabel pembuktian statistik di dalam *Meja Kerja Analis* dibungkus `overflow-x-auto max-w-full` dengan kolom rumus memakai `break-words`, sehingga `document.documentElement.scrollWidth <= window.innerWidth` terjaga di seluruh 5 ukuran layar (`360×640` s.d. `1440×900`).
   - Terverifikasi di `test_v9_ui_e2e.mjs` **`47/47 PASS`** (termasuk saat `<details id="hub-analyst-workbench">` terbuka penuh, grafik SVG tetap 2 `<polyline>` + `<polygon>`/`<path>` proyeksi 14 hari, banner disclaimer permanen `#hub-di-disclaimer`, `0` pelanggaran CSP / CDN / error JS).

---

## 10. Spesifikasi UI/UX `v10.0` — `TeknoAnalyticSystem` (`TAS`) & Mode Pembanding Side-by-Side vs GA4 (`STATUS: IMPLEMENTED & TERVERIFIKASI — 2 Jan 2027`)

Bagian ini mendefinisikan bagaimana mesin analitik mandiri **`TeknoAnalyticSystem` (`TAS`)** (`[SEO_CMS_ANALYTICS_RFC.md Bagian 13](./SEO_CMS_ANALYTICS_RFC.md)`) disajikan di dalam **`Workspace 2: SEO & Analitik`** agar **jelas perbedaannya dari GA4, tidak membingungkan CEO/Mentor, tetap patuh aturan *1 Primary Brand CTA*, dan `0px` horizontal overflow di `360×640`**.

### 10.1 Prinsip UX Utama: *3-Mode Engine Switcher* tanpa Menumpuk Dua Dashboard
Menampilkan seluruh kartu `TeknoAnalyticSystem` dan seluruh kartu `GA4` sekaligus secara vertikal akan menggandakan tinggi halaman dan memicu kelelahan kognitif (*cognitive overload*). Sesuai prinsip **Intent-Driven Modes** (Bagian 1.2), header kontrol `#view-hub_overview` dilengkapi **Bar Pemilih Mesin Analitik (`Segmented Engine Bar`)** + **Indikator Detak Pengunjung Aktif (`Live Pulse 5m`)**:

1. **Mode Default — `TeknoAnalyticSystem (Utama)`:**
   - Menampilkan metrik kedaulatan *first-party* `TAS` sebagai angka utama (*Manusia Terverifikasi `HAS >= 55`*, *Waktu Perhatian Aktif `AAT` & `QEI`*, *Kemurnian Trafik & `% AdBlock Terselamatkan`*, *KPI Utama Spesifik Zona*, *Kesehatan Friksi UX*, ditambah *Klik/Tayangan Pra-Klik GSC*).
2. **Mode Prototipe / Audit — `Bandingkan TAS vs GA4` (*Side-by-Side Benchmark*):**
   - Setiap kartu KPI dan grafik SVG menampilkan perbandingan langsung **`Angka TAS` vs `Angka GA4`** beserta selisih (`Δ %`) dan membuka **Panel Rekonsiliasi Varians `TeknoAnalyticSystem vs GA4`** yang menjelaskan *mengapa* angkanya berbeda dalam Bahasa Bisnis polos (*mis. "+31% pengunjung di TAS karena 24 pengunjung memakai AdBlocker yang memblokir GA4; durasi TAS 1m 18d lebih realistis karena tidak menghitung tab menganggur"*).
3. **Mode Referensi — `GA4 + GSC Klasik`:**
   - Mempertahankan tampilan murni `v9.1` (`GA4 Data API + GSC API`) kapan saja tim ingin mencocokkan angka mentah `1:1` terhadap layar konsol Google Analytics.

- **Pill Detak Aktif Realtime (`#tas-live-pulse-pill`):**
  - Menempel di kanan bar kontrol: titik hijau berdenyut halus (`bg-emerald-500`) + teks **`X Manusia Aktif (5 mnt)`** (hanya menghitung subfolder yang diizinkan di `user.scopes`). Klik pada pill membuka popover/baris ringkas halaman yang sedang dilihat pengunjung saat ini.

### 10.2 Anatomi Kartu & Panel Baru `TeknoAnalyticSystem` (Tetap 2-Lapis: Bahasa Bisnis $\rightarrow$ Meja Kerja Analis)

1. **Strip 6 Kartu KPI `TeknoAnalyticSystem` (`grid-cols-2 lg:grid-cols-6 gap-3 min-w-0`):**
   - **Kartu 1 — Manusia Terverifikasi (`UV_TAS`):** Angka pengunjung unik manusia (`HAS >= 55`) + sub-badge Emerald `🛡️ +X% Terselamatkan dari AdBlock`. *(Di mode Bandingkan: menampilkan `GA4: Y user` di baris pembanding).*
   - **Kartu 2 — Waktu Perhatian Aktif (`AAT` & `QEI`):** Rata-rata menit/detik perhatian nyata di layar + skor `QEI (0–100)` (`Pembaca/Pemakai Mendalam` vs `Skimmer`).
   - **Kartu 3 — Kemurnian Trafik (`3-Bucket Purity`):** Persentase `Manusia Asli` vs `Bot Search/AI` (`Googlebot`/`GPTBot`) vs `Scraper Tersaring` (`HAS < 55`).
   - **Kartu 4 — KPI Nilai Utama Zona (*Zone-Adaptive North-Star*):** Otomatis berubah kontekstual mengikuti pill subfolder aktif:
     - `Semua Ekosistem`: *Total Aksi Utilitas & Konversi Produk*
     - `Web Utama (/)`: *Skor Niat Beli B2B (`BIS 0–100`)*
     - `TeknoTools`: *Rasio Eksekusi Tool (`TUER %`)*
     - `TeknoGame`: *Rasio Main Nyata & Rata-Rata Menit Main*
     - `TeknoResearch`: *Rasio Baca Mendalam & Unduh/Sitasi (`%`)*
     - `TeknoTax AI`: *Rasio Selesai Simulasi / Konsultasi Pajak (`%`)*
   - **Kartu 5 — Kesehatan UX (`Bebas Friksi`):** Persentase sesi bebas frustrasi (`100% - Friction Rate`) + jumlah peringatan *Rage-Click / Dead-Click*.
   - **Kartu 6 — Visibilitas Google Pra-Klik (`GSC`):** Klik & Tayangan Organik SERP + CTR rata-rata.

2. **Grafik Tren SVG Lokal (Menjaga Invarian `2 <polyline>` + Pita Proyeksi 14 Hari):**
   - Tetap dirender 100% dengan SVG lokal di `assets/analytics-hub.js` (0 CDN eksternal, patuh Strict CSP `v8.1`):
     - Pada mode `TeknoAnalyticSystem`: Garis 1 = **Manusia Terverifikasi (`TAS`)**, Garis 2 = **Sesi Berkualitas Mendalam (`Deep Engaged`)** + pita proyeksi 14 hari *Damped Holt*.
     - Pada mode `Bandingkan TAS vs GA4`: Garis 1 (Crimson `#d9141d`) = **Manusia Terverifikasi (`TAS`)**, Garis 2 (Slate/Sky putus-putus) = **Pengunjung Aktif (`GA4`)**, sehingga jurang *blind-spot* AdBlocker GA4 langsung terlihat secara visual dari hari ke hari!

3. **Grid Analitik Ekosistem & Diagnostik UX (`grid-cols-1 lg:grid-cols-2 gap-4 min-w-0`):**
   - **Panel A — `Rekonsiliasi TeknoAnalyticSystem vs GA4` & `3-Ember Kemurnian Trafik + Rayapan Bot AI`:**
     - Tabel ringkas dekomposisi selisih angka `TAS` vs `GA4` + rincian aktivitas `Googlebot` / `Bingbot` / `GPTBot` / `ClaudeBot` pada subfolder terpilih.
   - **Panel B — `Sinergi Lintas-Subfolder (Efek Halo)` & `Radar Friksi UX (Rage/Dead Click)`:**
     - Untuk `CEO / Admin IT` (atau user dengan $\ge 2$ scope): menampilkan matriks perpindahan antar-zona (mis. `TeknoTools → Web Utama`) & kredit *Attention-Weighted Attribution*.
     - Untuk PIC 1 zona (mis. `teknogame`): otomatis menampilkan **Peringkat Halaman menurut Skor Kualitas `QEI` & Titik Friksi UX** tanpa membocorkan nama/angka zona lain (`SEC-V10-04`).

4. **Perluasan Laci `<details id="hub-analyst-workbench">` (*Meja Kerja Analis*) & Disclaimer Permanen:**
   - Menambahkan tab/tabel bukti rumus `TeknoAnalyticSystem` (`HAS`, `AAT`, `QEI`, `R_shield`, `UX Friction`, dan bukti rekonsiliasi harian `TAS vs GA4`) lengkap dengan ekspor CSV (`analytics_export_workbench&engine=tas`).
   - Banner permanen **`#hub-di-disclaimer` (Wajib Cross-Check)** diperluas teksnya agar mencakup catatan metodologi *cookieless daily-rotating hash* `TeknoAnalyticSystem` vs cookie `_ga` milik GA4.

### 10.3 Kontrak Anti-Regresi Visual & Responsif (`360×640` s.d. `1440×900`)
- Segmented Engine Bar dan `#tas-live-pulse-pill` wajib memakai `flex-wrap` + `min-w-0` agar pada layar `360×640` turun rapi menjadi 2 baris tanpa mendorong lebar viewport (`scrollWidth <= innerWidth`).
- Tetap menjaga **maksimal 1 tombol merah `bg-[#d9141d]`** yang terlihat pada setiap view aktif, serta mempertahankan seluruh ID DOM kontrak pengujian regresi `test_v9_ui_e2e.mjs`.

---

## 11. Spesifikasi UI/UX `v10.1` — Sub-Tab `Radar Ide Game & Tool` (`#cop-panel-radar`)

### 11.1 Penempatan Navigasi Bebas Beban Kognitif (*Zero Extra Sidebar Menu*)
- Sesuai keputusan yang dikunci user pada `2 Januari 2027`, fitur intelijen roadmap produk ditempatkan sebagai **Sub-Tab ke-3 (`#btn-cop-tab-radar`: `Radar Ide Game & Tool`)** di dalam menu **`Peluang & Tren AI`** (`#view-hub_copilot`).
- **Visibilitas Adaptif Berbasis Scope:**
  - Tombol `#btn-cop-tab-radar` otomatis tampil jika `user.allowed_properties` memuat `teknogame` dan/atau `teknotools` (dan disembunyikan otomatis bagi akun yang hanya memegang `company_profile`, `teknoresearch`, atau `teknotaxai`).
  - Tab default saat membuka `#view-hub_copilot` tetap `Peluang CTR (Posisi 4–20)` (`#cop-panel-ctr`) agar alur SEO harian dan kontrak regresi `test_v9_ui_e2e.mjs` tidak terganggu.

### 11.2 Tata Letak & Anatomi Komponen `#cop-panel-radar`
1. **Bar Kontrol Properti & Penyegaran Sinyal (`flex-wrap min-w-0`):**
   - **Toggle Properti Produk:** Pill `🎮 TeknoGame` dan `🛠️ TeknoTools` (otomatis hanya merender properti yang diizinkan pada `user.scopes`; akun developer game hanya melihat `TeknoGame`).
   - **Filter Klasifikasi:** Chip `Semua Peluang`, `Celah Baru (Prioritas Buat)`, `Ekspansi Katalog`, serta `Usulan User Terpopuler` (khusus `TeknoTools` dari tabel `tool_requests`).
   - **Satu-Satunya Primary Brand CTA (`<= 1` tombol `bg-[#d9141d]`):** Tombol `#btn-radar-refresh` (**`Segarkan Radar Pasar`**) menggunakan `bg-[#d9141d]`, sementara seluruh tombol aksi pada kartu ide dan generator kustom menggunakan *Secondary Dark* (`bg-[#090d16]`) atau *Tertiary Neutral* (`bg-slate-100`).
2. **Strip 4 Kartu Ringkasan Katalog & Sinyal (`grid-cols-2 lg:grid-cols-4 gap-3 min-w-0`):**
   - *Produk Aktif Terdeteksi* (`26 Game` / `11+ Tool` langsung dari katalog disk), *Peluang Celah Baru (`new_gap`)*, *Sinyal Pasar & Vote User*, serta *Rumpun Terkuat di `TeknoAnalyticSystem` (`AAT`/`QEI`)*.
3. **Kartu Ide Produk Berperingkat `BOS (0–100)` (`grid-cols-1 lg:grid-cols-2 gap-3.5 min-w-0`):**
   - Header kartu: Badge tipe (`[Celah Baru — Prioritas Buat]` hijau Emerald atau `[Ekspansi Katalog]` biru Sky), kategori/genre, estimasi waktu bangun (`Ringan 3–5 Hari` / `Menengah 1–2 Minggu`), dan lencana skor **`BOS XX/100`**.
   - Bukti 4 Sub-Skor Terbuka: Bar ringkas *Tren Pasar (35%)*, *Minat Audiens TAS/GSC (25%)*, *Kekosongan Katalog (25%)*, dan *Kelayakan Teknis HTML5/cPanel (15%)* + daftar sumber sinyal nyata (mis. *itch.io HTML5*, *Google Autocomplete ID*, atau *X Vote User di Request Board*).
   - Baris Aksi: Tombol `bg-[#090d16]` **`Buat Mini-GDD`** (untuk game) atau **`Buat Mini-PRD Tool`** (untuk tool) yang membuka spesifikasi teknis siap pakai tanpa keluar halaman.
4. **Form Uji Ide Kustom & Panel Hasil `Mini-GDD / Mini-PRD` + Catatan Cross-Check:**
   - Memungkinkan ketua tim/developer mengetik ide game/tool sendiri untuk dicek tumpang-tindih katalognya dan dibuatkan draf `Mini-GDD / Mini-PRD` ter-cache 24 jam, ditutup dengan catatan tata kelola bahwa tim produk tetap wajib melakukan *playtest / validasi teknis* sebelum masuk sprint pengembangan.
   - Seluruh kontainer memakai `min-w-0`, `flex-wrap`, dan `break-words` sehingga bebas *horizontal overflow* (`0px`) pada viewport `360×640` s.d. `1440×900`.
