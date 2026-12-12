# Spesifikasi Arsitektur UI/UX & Design System (`Tekno AI Marketing`)

**Proyek:** Tekno AI Marketing (`https://teknotama.com/marketing/`)  
**Perusahaan:** PT Teknotama Prakarsa Mulia  
**Repository:** `Magang-Teknotama` (branch `main`)  
**Status Dokumen:** Acuan Resmi Frontend, Arsitektur Informasi, Ergonomi Interaksi & QA Visual — **IMPLEMENTED & TERVERIFIKASI (`v8.0`, 13 Des 2026)**  
**Dokumen Terkait:** [README.md](./README.md) &bull; [IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md) &bull; [LOGS.md](./LOGS.md) &bull; [../AGENTS.md](../AGENTS.md)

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
