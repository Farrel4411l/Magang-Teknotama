# Rencana Implementasi & Riset Mendalam Monetisasi Hybrid — TeknoTools (`MONETIZATION_PLAN.md`)

**Proyek:** TeknoTools (`https://teknotama.com/teknotools/`)  
**Badan Hukum Penerbit:** PT Teknotama Prakarsa Mulia (`teknotama.com`)  
**Status Dokumen:** **Fase A & Fase B Selesai & Terverifikasi (`v1.14.0`, 25 Des 2026 — Siap Upload via Deployment Manifest)** | Fase C (Payment Gateway Midtrans) Menunggu KYC PT & Diskusi Akhir  
**Tanggal Penyusunan:** 25 Desember 2026  
**Target Infrastruktur:** Shared Hosting cPanel / CloudLinux EL8 (`baciro.idweb.host`), LiteSpeed Web Server (`ea-php83` / PHP `8.3.37`), MySQL/MariaDB cPanel + SQLite3  
**Dokumen Terkait:** [IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md) &bull; [AI_SHIELD_PLAN.md](./AI_SHIELD_PLAN.md) &bull; [README.md](./README.md) &bull; [AGENTS.md](./AGENTS.md) &bull; [LOGS.md](./LOGS.md)

---

## Ringkasan Eksekutif (Bahan Diskusi Langsung dengan Mentor / Pak Bram)

Dokumen ini merangkum hasil audit aktual Google Analytics perusahaan, bedah mekanisme iklan TeknoGames, riset komparatif **6 Payment Gateway resmi di Indonesia**, serta rancangan arsitektur teknis end-to-end untuk mengubah TeknoTools menjadi produk yang menghasilkan pendapatan ganda (**Dual-Engine Revenue**) tanpa mengorbankan pengalaman pengunjung maupun trafik SEO:

1. **Mesin Revenue 1 — Google AdSense Non-Intrusif (`ca-pub-3146007647541379`):** Dipasang khusus pada **9 tool utilitas harian gratis** (penarik trafik SEO massal) di titik *high-viewability* pasca-hasil (`after_result`) dan *desktop side-rail* (`>= 1600px`), **tanpa iklan pengganggu di dalam area kerja utama (`#tkt-workbench`)** dan **0 iklan di layar kasir aktif (`kasir.php`)**.
2. **Mesin Revenue 2 — Freemium Login Gate + Hybrid Monetization (Langganan Pro Bulanan/Tahunan + Dompet Kredit Sekali Beli):** Diterapkan khusus pada **tool bernilai bisnis tinggi & berbiaya server nyata** (seperti *AI PR & KOL Strategist* dan *KasirKu POS Multi-Cabang*), dilengkapi benefit silang **100% Bebas Iklan (*Ad-Free*)** bagi seluruh pelanggan berbayar.
3. **Rekomendasi Payment Gateway Utama untuk PT Teknotama Prakarsa Mulia:** **Midtrans (Prioritas #1)** atau **Duitku (Alternatif #2 Efisiensi VA)**. Berdasarkan simulasi matematis biaya MDR nyata, untuk pembelian paket kredit mikro **Rp 20.000 via QRIS**, Midtrans/Duitku hanya memotong **Rp 140 (`0,7%`, bersih Rp 19.860)**, sedangkan struktur biaya Xendit (`0,7% + Rp 4.000`) akan memotong **Rp 4.140 (`20,7%`)** per transaksi kecil.
4. **Urutan Eksekusi Aman 3 Fase:**
   - **Fase A (Minggu 1):** Pemisahan Properti GA4 khusus `TeknoTools` + pelacakan 14 *custom event* funnel + aktivasi AdSense terkurasi.
   - **Fase B (Minggu 2):** Pembangunan *TeknoTools Unified Auth* (Email/Password + Google Sign-In 1-Klik di MySQL cPanel) & *Server-Side Quota Gate* (*2x Tamu Gratis → Kali ke-3 Wajib Login Gratis*).
   - **Fase C (Minggu 3–4):** Integrasi Payment Gateway (QRIS, Virtual Account, E-Wallet, Kartu Kredit), Dompet Kredit Atomik (`credit_ledger`), & Langganan *TeknoTools Pro* (*Prepaid Pass* + *Auto-Recurring Card*).

---

## 1. Audit Aktual Google Analytics & SOP Pemisahan GA4 `TeknoTools`

### 1.1 Fakta Hasil Inspeksi Dashboard Google Analytics (`25 Des 2026`)

Berdasarkan pemeriksaan langsung pada dashboard Google Analytics yang terhubung ke akun perusahaan:

| Akun Google Analytics | Nama Properti GA4 | Property ID | Nama Web Stream & URL | Measurement ID (`G-...`) | Status Aktual |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`Teknotama`** (`417137224`) | **`Tekno Main`** | `565390864` | `Teknotama` (`https://teknotama.com`)<br>`Tekno Game` (`https://teknotama.com/games/` — lama) | **`G-2ZLVTN857V`**<br>`G-C7DB0J5TH0` | **Aktif** (menerima trafik)<br>Tidak aktif (0 data 48 jam) |
| **`Teknotama`** (`417137224`) | **`Tekno Game`** | `565380895` | `Tekno Game` (`https://teknotama.com/games/`) | **`G-BB3GKDLTSQ`** | **Aktif** (terpisah mandiri) |
| **`Teknotama`** (`417137224`) | **`Tekno AI Marketing`** | `565696102` | `Tekno AI Marketing` (`https://teknotama.com/ai`) | **`G-3H3XCLJBVT`** | **Aktif** (terpisah mandiri) |
| **`Teknotama`** (`417137224`) | **`TeknoTools`** | **`571573158`** | `TeknoTools` (`https://teknotama.com/teknotools/`, Stream ID `16624591291`) | **`G-BLDXETL0LY`** | **SUDAH DIBUAT (`25 Des 2026`, IDR, GMT+7 Jakarta)** — siap dipasang di Fase A |

**Diagnosis Izin Akun Saat Ini:**
- Di menu **Admin (`Setelan Admin`)** akun `Teknotama (417137224)`, tombol **`+ Buat → Properti`** dan **`Tambahkan aliran data`** pada akun email yang sedang login berstatus **nonaktif (*greyed out*)** karena level aksesnya saat ini masih **Viewer / Analyst** (bukan *Editor* atau *Administrator*).
- Selain itu, inspeksi pada container live `GTM-K8MSKHH7` menunjukkan bahwa *custom event* `teknotools_*` dari `assets/js/core.js` belum dipetakan ke trigger GA4 di dalam GTM.

### 1.2 SOP Langkah-demi-Langkah Membuat Properti GA4 Terpisah untuk `TeknoTools`

Agar pola analitik TeknoTools sejajar rapi dengan `Tekno Game` (`565380895`) dan `Tekno AI Marketing` (`565696102`) di bawah satu payung akun korporat **`Teknotama` (`417137224`)**:

1. **Langkah Admin (Dilakukan Pak Bram / Pemilik Akun GA `Teknotama 417137224` — Durasi ±1 Menit):**
   - **Opsi 1 (Menaikkan Akses Tim Developer):** Buka Google Analytics → **Admin (ikon roda gigi kiri bawah)** → **Pengelolaan akses akun (*Account access management*)** → klik email developer → ubah peran dari *Viewer/Analyst* menjadi **Editor** → Simpan. Setelah itu pembuatan properti & *custom dimensions* dapat dieksekusi langsung.
   - **Opsi 2 (Admin Langsung Membuatkan Properti):** Di bawah akun `Teknotama (417137224)`, klik **`Admin → + Buat → Properti`** dengan parameter standar berikut:
     - **Nama properti:** `TeknoTools`
     - **Zona waktu pelaporan:** `Indonesia — (GMT+07:00) Waktu Indonesia Barat (Jakarta)`
     - **Mata uang:** `Rupiah Indonesia (IDR)` *(Wajib IDR agar laporan pembelian paket kredit/Pro & estimasi AdSense terbaca akurat dalam Rupiah)*
     - **Kategori industri:** `Komputer & Elektronik` atau `Internet & Telekomunikasi`
     - **Tujuan bisnis:** Pilih *Memeriksa perilaku pengguna* & *Mendorong penjualan online*
     - **Siapkan Aliran Data (*Data Stream*) → Pilih `Web`:**
       - **URL Situs:** `https://teknotama.com/teknotools/`
       - **Nama aliran data:** `TeknoTools Web`
       - **Pengukuran yang disempurnakan (*Enhanced Measurement*):** Aktif (*Page views, Scrolls, Outbound clicks, Site search*)
   - Catat **`ID Pengukuran` (`G-XXXXXXXXXX`)** yang dihasilkan dan serahkan ke Lead Developer.

2. **Rancangan Integrasi Teknis di Kode TeknoTools (Fase A — Siap Eksekusi dengan `G-BLDXETL0LY`):**
   - Tambahkan konstanta `TKT_GA4_ID` di `teknotools/config/site.php` (`define('TKT_GA4_ID', 'G-BLDXETL0LY');`).
   - Muat `gtag.js?id=G-BLDXETL0LY` secara async di `teknotools/views/layouts/header.php` berdampingan dengan `GTM-K8MSKHH7` (sesuai aturan `AGENTS.md`), sehingga korporat tetap utuh sementara properti mandiri `TeknoTools` (`571573158`) menerima seluruh trafik dan *custom event* secara terpisah.
   - Perbarui `window.TktAnalytics.track()` di `teknotools/assets/js/core.js` agar otomatis menembakkan `gtag('event', ...)` langsung ke properti `TeknoTools` lengkap dengan parameter dimensi kustom (`tool_id`, `tkt_lang`, `execution_mode`, `user_tier`) serta event standar E-Commerce GA4 (`begin_checkout`, `purchase`).

### 1.3 Taksonomi 14 Event Analitik & Funnel Monetisasi GA4

| Kelompok | Nama Event GA4 | Kapan Ditembakkan | Parameter Kunci | Kegunaan Bisnis & Produk |
| :--- | :--- | :--- | :--- | :--- |
| **Pemakaian Tool** | `tkt_tool_open` | Halaman tool dibuka | `tool_id`, `lang`, `category`, `user_tier` | Mengetahui tool dengan trafik organik tertinggi |
| **Pemakaian Tool** | `tkt_tool_execute` | User klik tombol proses/hitung/audit | `tool_id`, `mode`, `quota_remaining` | Mengukur rasio *open-to-use* & beban pemakaian per sesi |
| **Pemakaian Tool** | `tkt_tool_export` | User unduh hasil (PDF/PNG/WebP/MD/CSV) atau copy | `tool_id`, `export_format` | Mengukur *value delivery* (user benar-benar terbantu) |
| **Pemakaian Tool** | `tkt_workflow_chain` | User klik rekomendasi tool berikutnya | `from_tool`, `to_tool` | Mengukur efektivitas retensi multi-tool per kunjungan |
| **Funnel Kuota** | `tkt_quota_warning` | Pemakaian gratis tersisa 1x lagi | `tool_id`, `used_count`, `limit_count` | Melihat seberapa banyak user mendekati batas gratis |
| **Funnel Kuota** | `tkt_login_gate_shown` | Pemakaian ke-3 ditahan modal *"Masuk Gratis"* | `tool_id`, `trigger_reason` | Mengukur ukuran *top-of-funnel* kandidat member baru |
| **Funnel Auth** | `sign_up` *(Standar GA4)* | Pendaftaran akun baru berhasil | `method` (`email` / `google`), `source_tool` | Mengetahui tool mana yang paling banyak melahirkan akun baru |
| **Funnel Auth** | `login` *(Standar GA4)* | Login berhasil | `method` (`email` / `google`), `user_tier` | Memantau pengguna aktif bulanan (*logged-in MAU*) |
| **Funnel Paywall** | `tkt_paywall_shown` | Kuota member gratis habis → tampil modal Pro/Kredit | `tool_id`, `offers_shown` | Mengukur impresi halaman/modal harga |
| **Funnel Paywall** | `view_item_list` *(GA4)* | User membuka halaman `/id/harga/` (`/en/pricing/`) | `items` (daftar paket Pro & Kredit) | Analisis minat paket bulanan vs paket kredit |
| **Funnel Bayar** | `begin_checkout` *(GA4)* | User memilih paket & membuka popup pembayaran | `currency: 'IDR'`, `value`, `plan_code` | Mengukur niat beli (*checkout initiation rate*) |
| **Funnel Bayar** | `purchase` *(Standar GA4)* | Pembayaran terkonfirmasi lunas | `transaction_id`, `value` (Rp), `currency: 'IDR'`, `items`, `payment_type` | **Laporan Revenue Rupiah real-time langsung di dashboard GA4** |
| **Iklan & B2B** | `tkt_ad_slot_rendered` | Unit iklan masuk ke viewport (*IntersectionObserver*) | `placement` (`after_result`, `hub_mid`, `rail`) | Mengukur *viewability* slot iklan per halaman |
| **Iklan & B2B** | `tkt_b2b_cta_click` | Klik konsultasi infrastruktur PT Teknotama | `tool_id`, `cta_target` | Mengukur kontribusi lead B2B ke bisnis inti perusahaan |

---

## 2. Strategi Google AdSense Non-Intrusif (`ca-pub-3146007647541379`)

### 2.1 Keputusan Akun Publisher & Pemisahan Laporan Revenue Iklan
- **Publisher ID Terpilih:** Menggunakan akun AdSense utama korporat **`ca-pub-3146007647541379`** (yang sudah aktif di Company Profile dan sudah terdaftar resmi di `/public_html/ads.txt` live `117 B`, sehingga **tidak bercampur** dengan akun TeknoGames `ca-pub-2185327779136938` dan **tidak perlu mengutak-atik `ads.txt` root**).
- **Cara Memisahkan Laporan Uang Iklan TeknoTools dari Website Utama di Dalam 1 Akun AdSense:**
  1. **Saluran URL (*URL Channels*) di Dashboard AdSense:** Tambahkan `teknotama.com/teknotools/` pada menu *Brand Safety / Pelaporan → URL Channels*. AdSense otomatis memisahkan impresi, klik, CTR, RPM, dan penghasilan Rupiah khusus `/teknotools/` tanpa tercampur halaman utama.
  2. **Unit Iklan Khusus (*Dedicated Ad Units* `data-ad-slot`):** Saat Pak Bram / admin membuka dashboard AdSense (`Iklan → Menurut unit iklan → Buat unit iklan baru`), buat **3 unit iklan khusus bernama awalan `TeknoTools - ...`**:
     - `TeknoTools - After Result Responsive` (Display Horizontal/Rectangle responsif → menghasilkan kode angka `data-ad-slot`, misal `1234567890`)
     - `TeknoTools - Hub & Editorial Banner` (Display Horizontal `728x90` / responsif)
     - `TeknoTools - Desktop Skyscraper Rail` (Display Vertikal `160x600`)
  3. **Bagaimana Jika Awalnya Belum Tahu `data-ad-slot`?** Arsitektur komponen `teknotools/includes/ad_slot.php` dirancang mendukung **2 mode konfigurasi di `config/site.php`**:
     - Jika `TKT_AD_SLOTS` sudah berisi ID angka slot → render unit manual presisi di titik aman (paling direkomendasikan).
     - Jika `TKT_AD_SLOTS` masih kosong tetapi `ADS_ENABLED = true` → tidak merender kotak placeholder kosong yang jelek (mengikuti pelajaran dari TeknoGames), dan hanya memuat skrip AdSense dengan pengaturan dashboard *Auto Ads* yang sudah dibatasi ketat.

### 2.2 Peta Penempatan Iklan "High Revenue, Zero Annoyance"

```text
+-----------------------------------------------------------------------------------+
| NAVBAR: [Logo Teknotama | TeknoTools]   Semua Tool  Kategori  Harga  [Masuk / Pro]|
+----------+-------------------------------------------------------------+----------+
|          |  Breadcrumb > H1 Judul Tool + Badge Privasi       [Favorit] |          |
|  [RAIL]  |  +-------------------------------------------------------+  |  [RAIL]  |
|  160x600 |  |                                                       |  |  160x600 |
|  Desktop |  |   ZONA 1: WORKBENCH TOOL INTERAKTIF                   |  |  Desktop |
|  Ekstra  |  |   (100% BERSIH DARI IKLAN — User langsung bekerja!)   |  |  Ekstra  |
|  Lebar   |  |                                                       |  |  Lebar   |
| >=1600px |  +-------------------------------------------------------+  | >=1600px |
|  SAJA    |                                                             |  SAJA    |
| (0 gang- |  [Workflow Chaining: Lanjut ke Tool Terkait ->]             | (0 gang- |
|  guan di |                                                             |  guan di |
|  laptop/ |  +--- Jarak Aman >= 28px (my-7) + Label "IKLAN" ---------+  |  laptop/ |
|  HP!)    |  |   SLOT UTAMA #1: after_result (min-h-[250px] anti-CLS)|  |  HP!)    |
|          |  |   Viewability >75% tepat saat user selesai melihat    |  |          |
|          |  |   hasil, tanpa rawan salah klik tombol Download!      |  |          |
|          |  +-------------------------------------------------------+  |          |
|          |                                                             |          |
|          |  ZONA 3: Panduan Cara Kerja + Jaminan Privasi + Studi Kasus |          |
|          |  +--- SLOT #2: editorial_mid (90px tipis, opsional) -----+  |          |
|          |  ZONA 4: 4 FAQ Unik (1:1 JSON-LD) + Tool Terkait            |          |
+----------+-------------------------------------------------------------+----------+
```

**5 Aturan Mutlak Penjaga UX & Keamanan Akun AdSense:**
1. **Zero Ads di `#tkt-workbench`:** Dilarang menaruh iklan di atas H1 atau berdekatan `< 24px` dengan tombol *Upload / Proses / Download / Copy*.
2. **Zero Ads di Layar Aplikasi Operasional & Auth:** Halaman `/teknotools/kasirku/*` (dashboard kasir aktif), halaman Login/Register, halaman Checkout/Harga, dan `404.php` **100% bebas skrip iklan** (sekaligus mematuhi aturan AdSense yang melarang iklan di halaman tanpa konten publik/login wall).
3. **Matikan *In-Page Auto Ads* Acak di Dashboard AdSense:** Agar Google tidak pernah menyisipkan banner otomatis yang merusak tata letak kalkulator atau form invoice.
4. **Anti-CLS (`Cumulative Layout Shift` = 0):** Setiap container `<aside>` iklan wajib mengunci `min-height` (`90px` / `250px`) sebelum skrip iklan selesai dimuat agar layar tidak "melompat" saat pengguna hendak mengklik tombol.
5. **Bypass Otomatis bagi Member Pro (`Ad-Free Benefit`):** Di PHP server (`includes/ad_slot.php`), jika session pengguna berstatus **`Pro Aktif` (`$currentUser['is_pro'] === true`)**, fungsi `tkt_render_ad_slot()` langsung melakukan `return;` dan `<head>` tidak memuat `adsbygoogle.js` sama sekali (halaman lebih ringan & bersih 100%).

---

## 3. Matriks Tiering 11 Tool, Skema Hybrid (Pro + Kredit), & Simulasi Harga

### 3.1 Klasifikasi Monetisasi Seluruh 11 Tool TeknoTools

| Tier | Daftar Tool | Mode Teknis | Aturan Pemakaian Tamu (Tanpa Login) | Aturan Member Gratis (Login Gratis) | Aturan Pelanggan Berbayar (Kredit / Pro) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Tier A — Magnet SEO & Iklan** *(7 Tool)* | 1. Image Compressor<br>2. PDF Merge & Split<br>3. QR & WA Generator<br>4. JSON Formatter<br>5. Password & Hash<br>7. Simple Invoice PDF<br>9. Splitify Bill Splitter<br>10. ListWeDo RPG | `client` (100% Browser) | **Unlimited Gratis** + Tampil Iklan Non-Intrusif | **Unlimited Gratis** + Sinkronisasi Favorit/Preferensi Lintas Perangkat | **100% Bebas Iklan (*Ad-Free*)** + Fitur Ekstensi Cloud/Batch Pro ke depan |
| **Tier B — Tool Analitik & Server Ringan** *(1 Tool)* | 6. DNS & SSL Checker | `hybrid_api` (PHP 8.3) | **10x Cek / hari** + Iklan + CTA Konsultasi B2B Teknotama | **30x Cek / hari** + Simpan Daftar Domain Pantauan | **Bebas Iklan** + Bulk Check & Pengingat Email Kadaluarsa SSL (Roadmap Pro) |
| **Tier C — High-Value AI & Cloud Compute** *(1+ Tool)* | 8. **AI PR & KOL Strategist** *(+ kandidat Tier 3 Cloud GPU pada [AI_SHIELD_PLAN.md](./AI_SHIELD_PLAN.md) pasca Fase C aktif)* | `hybrid_api` (PHP → Cloud Run + Gemini/GPU) | **2x Audit Gratis** *(Lifetime/30-hari per perangkat+IP hash)* → **Klik ke-3 wajib Login** | **Bonus Awal +3 Kredit Gratis** saat daftar pertama kali (cukup merasakan nilai penuh!) | **Potong 1 Kredit / Eksekusi** *(Dompet Kredit)* **ATAU** termasuk kuota rutin **40 Kredit/bulan** di paket **TeknoTools Pro** + Export Tanpa Watermark + **Bebas Iklan** |
| **Tier D — Aplikasi Operasional & Kreator Server** *(2+ Tool)* | 11. **KasirKu POS v2.0** (`/teknotools/kasirku/`)<br>12. **Undangan Pernikahan Digital** (`/teknotools/u/<slug>/`, `v1.15.0`)<br>13. *(Planned `v1.16.0`)* **TeknoShield Anti-AI** (`/teknotools/p/<slug>/` — Tier 1+2 Browser Gratis, Pameran Anti-Scraper berkuota akun) | `server_app` / `client` + SQLite3 | Preview/draf & pemrosesan lokal **100% Gratis Tanpa Login** | **Starter Gratis Selamanya:** KasirKu (1 cabang), Undangan Digital (`1` undangan aktif, `6` galeri, `10` kamera tamu), TeknoShield (`3` pameran puzzle anti-scraper) | **Pro / Business:** KasirKu Unlimited multi-cabang, Undangan Pro (`10` undangan, `24` galeri, `40` kamera, tanpa kredit footer), TeknoShield Pro (`50` pameran aktif) |

> **Mengapa Skema Ini Sangat Kuat?**
> - Pengunjung pencari tool cepat (kompres foto, gabung PDF, format JSON) **tidak pernah diusir paywall** → trafik organik Google terus tumbuh dan menghasilkan uang dari **AdSense**.
> - Pengunjung profesional/agensi yang memakai **AI PR & KOL Strategist** merasakan 2x hasil nyata secara gratis, lalu dengan senang hati login di pemakaian ke-3 (+3 kredit gratis = *email lead* berkualitas!), dan saat habis tinggal scan **QRIS Rp 20.000** untuk isi kredit atau langganan **Pro Rp 49.000/bulan**.
> - Pemilik kafe/toko di **KasirKu POS** bisa langsung menjalankan 1 toko kecil gratis sampai operasionalnya bergantung penuh pada sistem, lalu upgrade ke **Business Pro Rp 79.000/bulan** saat produknya melebihi 35 SKU atau membuka cabang ke-2.

### 3.2 Usulan Struktur Paket Hybrid (Kombinasi Kredit Sekali Beli + Langganan Bulanan/Tahunan)

#### A. Paket Dompet Kredit (*Pay-As-You-Go* — Sekali Bayar via QRIS/VA, Tanpa Komitmen Bulanan)
Cocok untuk mahasiswa, freelancer, atau brand yang butuh riset AI sesekali. **Kredit berlaku 365 hari (tidak hangus tiap akhir bulan)** dan selama masih punya saldo kredit `> 0` atau dalam 30 hari setelah top-up dapat diberi bonus bebas iklan opsional:

| Nama Paket Kredit | Harga Jual | Isi Kredit | Harga Efektif / Kredit | Contoh Pemakaian |
| :--- | :---: | :---: | :---: | :--- |
| **Kredit Saku** | **Rp 20.000** | **15 Kredit** | Rp 1.333 / kredit | 15x Audit penuh AI PR & KOL Strategist + Export Dossier |
| **Kredit Populer** | **Rp 50.000** | **45 Kredit** *(hemat 25%)* | Rp 1.111 / kredit | 45x Audit AI PR & KOL / tool AI masa depan |
| **Kredit Agensi** | **Rp 120.000** | **125 Kredit** *(hemat 36%)* | Rp 960 / kredit | Riset banyak brand klien agensi sepanjang kuartal |

#### B. Paket Langganan (*Subscription* — Bulanan & Tahunan Hemat 2 Bulan)
Cocok untuk pengguna rutin, agensi PR/marketing, dan UMKM pengguna KasirKu POS:

| Paket Langganan | Harga Bulanan | Harga Tahunan *(Hemat 17%)* | Benefit Utama yang Didapat |
| :--- | :---: | :---: | :--- |
| **Free Member** | **Rp 0** | **Rp 0** | Semua tool browser gratis (dengan iklan), +3 kredit AI sambutan satu kali, KasirKu Starter (1 cabang, s.d. 35 produk, 1 staf kasir). |
| **TeknoTools Pro** | **Rp 49.000 / bln** | **Rp 490.000 / thn** | **100% Bebas Iklan di seluruh TeknoTools**, kuota **40 Kredit AI / bulan** otomatis terisi ulang, Export Dossier PDF/MD bersih tanpa atribut promo, prioritas fitur baru. |
| **TeknoTools Business (POS + AI)** | **Rp 79.000 / bln** | **Rp 790.000 / thn** | **Seluruh benefit TeknoTools Pro** + **KasirKu POS Business Unlimited** (Multi-cabang toko, produk & SKU tak terbatas, staf Admin & Kasir tak terbatas, laporan laba/HPP & CSV historis penuh) + **80 Kredit AI / bulan**. |

*(Catatan: Seluruh angka harga dan kuota di atas disimpan terpusat di tabel/konfigurasi server `tkt_plans` sehingga Pak Bram dapat mengubah nominal atau membuat kode promo kapan saja tanpa bongkar kode UI.)*

---

## 4. Riset Mendalam & Perbandingan 6 Payment Gateway Indonesia

Karena **PT Teknotama Prakarsa Mulia** sudah berbadan hukum **Perseroan Terbatas (PT)** resmi, kita memiliki akses penuh ke seluruh Payment Gateway berlisensi **Bank Indonesia (PJP Kategori 1)** — tidak terbatas pada gateway kelas kreator/perorangan yang potongannya mahal.

### 4.1 Tabel Perbandingan Lengkap Biaya (MDR), Fitur, Settlement, & Kompatibilitas cPanel PHP 8.3

| Kriteria Evaluasi | **1. Midtrans** *(GoTo Financial)* | **2. Duitku** | **3. DOKU** | **4. Xendit** | **5. TriPay** | **6. Mayar.id** |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Lisensi Resmi BI & Reputasi** | **BI PJP Kat. 1** (Standar emas startup, SaaS & korporat ID) | **BI Resmi** (Sangat kuat di efisiensi VA & produk digital) | **BI PJP Kat. 1** (Pelopor PG tertua & enterprise ID) | **BI PJP Kat. 1** (API modern skala regional SEA) | Populer di produk digital, SaaS lokal & UMKM | Platform SaaS kreator & membership *all-in-one* |
| **Biaya Daftar & Biaya Bulanan** | **Rp 0** / **Rp 0** | **Rp 0** / **Rp 0** | **Rp 0** / **Rp 0** | **Rp 0** / **Rp 0** *(Subscriptions API: Rp 2.500/plan aktif/bln)* | **Rp 0** / **Rp 0** | Paket Starter **Rp 0** *(Paket Business ~Rp 349rb–499rb/bln)* |
| **Biaya QRIS** *(Metode #1 untuk Kredit Mikro!)* | **`0,7%`** *(sudah termasuk PPN)* | **`0,7%`** *(sudah termasuk PPN)* | **`0,7%`** | **`0,7% + Rp 4.000`** *(Processing fee tetap!)* | ~`0,7%` + fee flat kecil (~Rp 750–800) | **`4%` (Platform Starter) + `0,7%` QRIS = `4,7%`** |
| **Biaya Virtual Account (VA Bank)** | **Rp 4.000** / trx *(+ PPN → ~Rp 4.440)* | **Rp 1.500 – Rp 5.000** / trx *(umumnya sudah termasuk PPN; BNI/BRI Rp 3.000, Mandiri Rp 4.000, BCA Rp 5.000)* | **Rp 4.000 – Rp 4.500** / trx *(+ PPN)* | **Rp 9.000 + Rp 4.000 = Rp 13.000** / trx *(tarif publik standar)* | ~**Rp 4.250 – Rp 5.000** / trx | **`4%` Platform + Rp 4.000** VA |
| **Biaya E-Wallet** *(GoPay/OVO/DANA/ShopeePay)* | GoPay **`2%`** *(inklusif PPN)*, QRIS mendukung semua e-wallet di `0,7%`! | `1,5% – 3%` (atau lewat QRIS `0,7%`) | `1,5% – 3%` | `2% – 3% + Rp 4.000` | `2% – 3%` | `4% Platform + 1,5%–2%` |
| **Biaya Kartu Kredit (Visa/MC/JCB)** | **`2,9% + Rp 2.000`** *(+ PPN)* | ~`2,5% – 2,9% + Rp 2.500` | ~`2,8% + Rp 2.500` | **`2,9% + Rp 2.000`** *(+ processing fee skema tertentu)* | Tidak fokus kartu internasional | `4% Platform + 2,6% + Rp 2.000` |
| **Dukungan Auto-Recurring (Langganan Otomatis)** | **YA** (`/v1/subscriptions`: Card Tokenization & GoPay Tokenization tanpa biaya bulanan ekstra) | Pembayaran berulang via **Prepaid Invoice / Reminder API** | **YA** (DOKU Recurring Card / Direct Debit) | **YA** (`Xendit Subscriptions`: Card, Direct Debit, E-Wallet — +Rp 2.500/plan aktif/bln) | Prepaid Invoice / Webhook | **YA** (Membership tier bawaan) |
| **Opsi Bebankan Biaya Admin ke Pembeli** | Bisa dihitung di kode checkout PHP sebelum buat Snap Token | **Fitur bawaan API/Dashboard** atau hitung di PHP | Bisa dihitung di checkout PHP | Bisa dihitung di checkout PHP | **Fitur bawaan API** (`merchant` vs `customer`) | **Fitur bawaan 1-klik** di dashboard |
| **Jadwal Settlement (Cair ke Rekening PT)** | QRIS/GoPay/VA **H+1 s.d. H+2 hari kerja**, Kartu **H+2/H+3** (otomatis ke rekening PT) | **H+1 s.d. H+2 hari kerja** | **H+1 s.d. H+2 hari kerja** | VA instan/T+1, QRIS H+1..H+3, Kartu T+2 | H+1 hari kerja | Manual withdrawal (**Rp 2.775** / penarikan) |
| **Kemudahan Integrasi di cPanel PHP 8.3 (Tanpa Node)** | **Sangat Mudah (10/10)** — Popup **Snap.js** + REST cURL PHP + Webhook SHA-512 | **Sangat Mudah (9.5/10)** — Popup/Redirect + REST cURL PHP + Callback MD5/SHA256 | **Baik (8.5/10)** — Checkout Jokul REST HMAC-SHA256 (header agak lebih panjang) | **Sangat Mudah (9.5/10)** — Hosted Invoice + Webhook `x-callback-token` | **Mudah (9/10)** — REST cURL PHP + HMAC-SHA256 | **Mudah (8.5/10)** — Hosted Link + Webhook |

### 4.2 Simulasi Matematis Potongan Biaya Nyata (Bukti Mengapa Pemilihan Gateway Krusial!)

Mari kita hitung **uang bersih (Net Revenue)** yang masuk ke rekening **PT Teknotama Prakarsa Mulia** pada 3 skenario pembelian nyata (asumsi biaya ditanggung merchant agar harga di mata user bulat & konversi tinggi):

| Skenario Transaksi User | **Midtrans** | **Duitku** | **Xendit (Tarif Publik)** | **Mayar.id (Starter)** |
| :--- | :--- | :--- | :--- | :--- |
| **1. Beli Kredit Saku `Rp 20.000` via QRIS** | Potongan: **Rp 140** (`0,7%`)<br>**Bersih: Rp 19.860 (`99,3%`)** | Potongan: **Rp 140** (`0,7%`)<br>**Bersih: Rp 19.860 (`99,3%`)** | Potongan: **Rp 4.140** (`0,7% + 4.000`)<br>Bersih: Rp 15.860 (`79,3%` — **rugi 20,7%!**) | Potongan: **Rp 940** (`4,7%`)<br>Bersih: Rp 19.060 (`95,3%`) |
| **2. Langganan Pro 1 Bulan `Rp 49.000` via QRIS** | Potongan: **Rp 343** (`0,7%`)<br>**Bersih: Rp 48.657 (`99,3%`)** | Potongan: **Rp 343** (`0,7%`)<br>**Bersih: Rp 48.657 (`99,3%`)** | Potongan: **Rp 4.343**<br>Bersih: Rp 44.657 (`91,1%`) | Potongan: **Rp 2.303** (`4,7%`)<br>Bersih: Rp 46.697 (`95,3%`) |
| **3. Langganan Pro 1 Bulan `Rp 49.000` via VA Mandiri/BNI** | Potongan: **~Rp 4.440**<br>Bersih: **Rp 44.560 (`90,9%`)** | Potongan: **Rp 3.000 – Rp 4.000**<br>**Bersih: Rp 45.000–46.000 (`92–93,8%`)** | Potongan: **Rp 13.000**<br>Bersih: Rp 36.000 (`73,5%` — **tergerus 26,5%!**) | Potongan: **Rp 5.960**<br>Bersih: Rp 43.040 (`87,8%`) |
| **4. Business Tahunan `Rp 790.000` via VA BCA** | Potongan: **~Rp 4.440** (`0,56%`)<br>**Bersih: Rp 785.560 (`99,4%`)** | Potongan: **Rp 5.000** (`0,63%`)<br>**Bersih: Rp 785.000 (`99,4%`)** | Potongan: **Rp 13.000** (`1,65%`)<br>Bersih: Rp 777.000 (`98,3%`) | Potongan: **Rp 35.600** (`4% + 4rb`)<br>Bersih: Rp 754.400 (`95,5%`) |

### 4.3 Kesimpulan Rekomendasi Payment Gateway untuk Didiskusikan dengan Pak Bram

1. **Rekomendasi Utama (#1 Terbaik Secara Menyeluruh): MIDTRANS (`Snap` + `Subscription API`)**
   - **Alasan:**
     - Potongan **QRIS murni `0,7%` tanpa biaya flat tambahan** — sangat ramah untuk penjualan paket kredit mikro Rp 20.000–Rp 50.000 (**margin bersih `99,3%`**!).
     - Untuk transaksi besar (tahunan Rp 490.000 / Rp 790.000), biaya **Virtual Account flat Rp 4.000 (+PPN)** hanya `~0,5%` dari nilai transaksi.
     - Mendukung **Kartu Kredit internasional Visa/Mastercard/JCB** (penting karena TeknoTools punya rute Bahasa Inggris `/teknotools/en/` yang bisa dibeli user luar negeri!) **sekaligus** mendukung **Auto-Recurring Subscription** (Kartu Kredit & GoPay Tokenization) tanpa biaya sewa plan Rp 2.500/bulan.
     - Pengalaman UI **Midtrans Snap Popup** adalah yang paling dikenal dan dipercaya pembeli B2B maupun UMKM di Indonesia (user bayar di popup modal di atas halaman TeknoTools tanpa terlempar pindah domain).
2. **Rekomendasi Alternatif (#2 Efisiensi Biaya VA & Verifikasi Cepat): DUITKU**
   - **Alasan:** Biaya Virtual Account bank BNI/BRI/CIMB hanya **Rp 3.000 (sudah termasuk PPN)** dan QRIS tetap **`0,7%`**. Sangat cocok dijadikan gateway alternatif atau pendamping jika mayoritas UMKM membayar memakai transfer Virtual Account nominal kecil-menengah.
3. **Tips Strategi Checkout Pintar (Meningkatkan Margin hingga >99%):**
   - Di halaman checkout TeknoTools, jadikan **QRIS sebagai metode pembayaran default paling atas (Rekomendasi — Instan & Bebas Biaya Admin Tambahan)** untuk transaksi di bawah Rp 250.000 (karena semua m-banking BCA, Mandiri, Livin, BRImo, SeaBank, GoPay, OVO, DANA, ShopeePay bisa langsung scan QRIS dengan potongan merchant hanya `0,7%`!).
   - Untuk metode Virtual Account pada pembelian kecil (`< Rp 50.000`), sistem dapat menerapkan *convenience fee* transparan (mis. `+ Rp 2.500` untuk VA, sementara **QRIS Gratis Biaya Admin Rp 0**) sehingga pembeli otomatis terdorong memilih QRIS yang instan dan hemat!

### 4.4 Checklist Dokumen Legalitas PT Teknotama Prakarsa Mulia untuk Aktivasi Production Midtrans/Duitku

Agar Pak Bram / bagian administrasi bisa langsung menyiapkan berkas KYC (*proses review standar 2–4 hari kerja, sementara coding bisa langsung berjalan hari pertama memakai akun **Sandbox***):
- [ ] **KTP & NPWP Direktur** (sesuai yang tercantum di Akta perusahaan).
- [ ] **NPWP Badan Usaha** (`PT Teknotama Prakarsa Mulia`).
- [ ] **NIB (Nomor Induk Berusaha)** berbasis OSS.
- [ ] **Akta Pendirian PT + SK Pengesahan Kemenkumham** (beserta Akta Perubahan terakhir jika ada).
- [ ] **Rekening Koran / Halaman Depan Buku Tabungan Bank atas nama `PT Teknotama Prakarsa Mulia`** untuk tujuan *auto-settlement*.
- [ ] **Halaman Publik Harga & Kebijakan di Website** (wajib ada sebelum pengajuan *Go-Live* review tim kepatuhan bank: halaman `/teknotools/id/harga/` yang memuat daftar harga jelas dalam Rupiah, halaman *Syarat & Ketentuan* memuat kebijakan refund/pembatalan langganan, dan *Kontak* memuat alamat kantor & email/telepon resmi — 3 dari 4 halaman ini sudah kita miliki!).

### 4.5 Realita Teknis "Langganan Bulanan" di Indonesia: Pola Dual-Track Subscription

Di perbankan Indonesia, **QRIS dan Virtual Account tidak mengizinkan pendebetan saldo otomatis sepihak setiap bulan** (hanya Kartu Kredit/Debit tertentu dan tokenisasi GoPay/e-wallet yang mendukung *auto-debit*). Karena itu, sistem langganan TeknoTools dirancang mendukung **2 jalur sekaligus** seperti standar SaaS Indonesia terkemuka (Niagahoster, Majoo, Kasir Pintar):

1. **Jalur Prepaid Access Pass (QRIS / Virtual Account / Semua E-Wallet):**
   - User membayar paket `1 Bulan` atau `12 Bulan` → webhook langsung mengisi `pro_expires_at = GREATEST(NOW(), pro_expires_at) + INTERVAL 30 DAY` (bisa diperpanjang kapan saja tanpa kehilangan sisa hari!).
   - Cron job harian cPanel mengirim email pengingat ramah **H-7**, **H-2**, dan **H-0** berisi tautan perpanjangan QRIS 1-klik.
   - **Graceful Downgrade (Anti Kehilangan Data):** Jika masa aktif habis dan belum diperpanjang, akun otomatis kembali ke *Free Member* — **tidak ada data toko/transaksi KasirKu yang dihapus**; cabang ke-2 atau produk di atas kuota gratis hanya berstatus *read-only* sampai user memperpanjang kembali.
2. **Jalur Auto-Recurring (Kartu Kredit Visa/Mastercard/JCB & GoPay Tokenization via Midtrans `/v1/subscriptions`):**
   - Bagi user korporat/agensi yang memilih *"Perpanjang Otomatis"*, Midtrans menagih otomatis setiap bulan dan menembak webhook ke server PHP kita untuk menambah `+1 bulan` masa aktif + mengisi ulang kuota kredit bulanan secara otomatis. User dapat menekan tombol *"Batalkan Perpanjangan Otomatis"* kapan saja dari dashboard profilnya.

---

## 5. Arsitektur Teknis Backend PHP 8.3 di Shared Hosting cPanel (`baciro.idweb.host`)

Seluruh sistem dirancang **100% kompatibel dengan spesifikasi riil server produksi Teknotama** (LiteSpeed + PHP `8.3.37` `ea-php83`, tanpa daemon Node.js/Python/Redis, isolasi session dari cron `/tmp` 24 menit).

### 5.1 Mengapa Fase B & C Menggunakan MySQL cPanel (Bukan Lagi SQLite Tunggal)?

- Pada Fase 1 (`v1.0.0`–`v1.13.0`), SQLite3 sangat ideal karena *zero-config* dan penulisan datanya ringan (Request Board & DNS cache).
- Namun untuk **Autentikasi Multi-User, Pemotongan Kuota Kredit Konkuren, dan Webhook Pembayaran Uang Nyata**, **MySQL / MariaDB cPanel (`InnoDB`)** wajib digunakan karena:
  1. Mendukung **Row-Level Locking (`SELECT ... FOR UPDATE`)** tanpa mengunci seluruh file database saat webhook Midtrans dan eksekusi tool AI berjalan bersamaan.
  2. Mudah dipantau, di-backup otomatis oleh cPanel JetBackup/phpMyAdmin, dan diaudit bagian keuangan perusahaan.
  3. Database SQLite lama (`teknotools/data/teknotools.sqlite3`) tetap dibiarkan berjalan untuk Request Board & DNS cache agar tidak ada migrasi yang merusak fitur live.

### 5.2 Diagram Alur End-to-End (Auth, Quota Gate, Checkout, & Webhook SHA-512)

```mermaid
sequenceDiagram
    autonumber
    actor U as Pengunjung / Member
    participant UI as TeknoTools UI (Browser)
    participant API as PHP 8.3 API (/teknotools/api/*)
    participant DB as MySQL cPanel (InnoDB ACID)
    participant PG as Midtrans Snap / Subscription API
    participant AI as Cloud Run AI (PR & KOL DSS)

    Note over U,AI: SKENARIO A — KUOTA TAMU (2x Gratis -> Kali ke-3 Wajib Login)
    U->>UI: Klik "Analisis Brand" di Tool #8
    UI->>API: POST /api/pr-kol-dss.php (Cookie Tamu HMAC + Token)
    API->>DB: Cek usage_counters (guest_device_hash + ip_hash)
    alt Pemakaian ke-1 atau ke-2
        DB-->>API: Allowed (used = 1..2 of 2)
        API->>AI: Forward request terproteksi
        AI-->>UI: Hasil Analisis + Banner "Sisa kuota tamu: 0/2"
    else Pemakaian ke-3 (Belum Login)
        DB-->>API: Blocked (CODE: LOGIN_REQUIRED)
        API-->>UI: HTTP 402/403 { code: "LOGIN_REQUIRED" }
        UI-->>U: Tampilkan Modal "Masuk Gratis (Google 1-Klik) untuk +3 Kredit!"
    end

    Note over U,PG: SKENARIO B — PEMBELIAN KREDIT / LANGGANAN PRO & WEBHOOK OTOMATIS
    U->>UI: Pilih "Kredit Populer Rp 50.000" / "Pro Rp 49.000"
    UI->>API: POST /api/billing.php?action=create_order (plan_code)
    API->>DB: Ambil harga resmi dari tabel tkt_plans (Server-Authoritative!) & INSERT tkt_payment_orders (PENDING)
    API->>PG: Server-to-Server cURL Create Snap Token (Server Key rahasia)
    PG-->>API: snap_token
    API-->>UI: { order_id, snap_token }
    UI->>PG: window.snap.pay(snap_token) — User scan QRIS & bayar
    PG->>API: POST /api/payment-webhook.php (JSON Notification + signature_key)
    API->>API: Verifikasi SHA-512(order_id + status_code + gross_amount + SERVER_KEY)
    API->>DB: BEGIN -> Cek UNIQUE(gateway_event_id) + SELECT order FOR UPDATE
    API->>DB: UPDATE order=PAID + Tambah credit_ledger (+45) / pro_expires_at (+30 hari) -> COMMIT
    API-->>PG: HTTP 200 OK
    UI-->>U: Status Pro / Saldo Kredit langsung aktif & seluruh iklan hilang otomatis!
```

### 5.3 Rancangan Skema 9 Tabel MySQL (`InnoDB`, `utf8mb4_unicode_ci`)

1. **`tkt_users`** — Akun terpusat TeknoTools:
   - `id` (`BIGINT UNSIGNED PK`), `email` (`VARCHAR(190) UNIQUE`), `password_hash` (`VARCHAR(255) NULL` — boleh `NULL` jika daftar murni via Google OAuth), `display_name`, `avatar_url`, `email_verified_at`, `status` (`active` / `suspended`), `created_at`, `last_login_at`.
2. **`tkt_oauth_accounts`** — Tautan Login Google 1-Klik:
   - `id`, `user_id` (`FK -> tkt_users.id`), `provider` (`'google'`), `provider_uid` (`VARCHAR(128)`), `UNIQUE(provider, provider_uid)`.
3. **`tkt_plans`** — Master Katalog Harga Server-Authoritative:
   - `code` (`VARCHAR(40) PK`, mis. `'credit_15'`, `'credit_45'`, `'pro_monthly'`, `'biz_monthly'`, `'biz_yearly'`), `kind` (`'credit_pack'` | `'subscription'`), `name_id`, `name_en`, `price_idr` (`INT UNSIGNED`), `credits_granted` (`INT UNSIGNED`), `duration_days` (`INT UNSIGNED NULL`), `kasirku_tier` (`'starter'` | `'business'`), `ad_free` (`TINYINT(1)`), `is_active` (`TINYINT(1)`).
4. **`tkt_subscriptions`** — Status Langganan Aktif & Masa Berlaku:
   - `id`, `user_id` (`FK`), `plan_code` (`FK`), `status` (`'active'` | `'past_due'` | `'canceled'` | `'expired'`), `starts_at`, `expires_at` (`DATETIME INDEX`), `auto_renew` (`TINYINT(1)`), `gateway_subscription_id` (`VARCHAR(100) NULL`), `monthly_quota_remaining` (`INT UNSIGNED`), `quota_reset_at` (`DATETIME NULL`).
5. **`tkt_credit_wallets`** — Ringkasan Saldo Kredit *Pay-As-You-Go*:
   - `user_id` (`BIGINT UNSIGNED PK`), `balance` (`INT UNSIGNED NOT NULL DEFAULT 0`), `lifetime_purchased` (`INT UNSIGNED`), `lifetime_used` (`INT UNSIGNED`), `updated_at`.
6. **`tkt_credit_ledger`** — Buku Besar Mutasi Kredit Atomik (*Audit-Grade, Append-Only*):
   - `id`, `user_id` (`FK`), `delta` (`INT NOT NULL` — mis. `+3` welcome bonus, `+45` purchase, `-1` AI PR audit, `+1` auto-refund jika upstream Cloud Run error `5xx`!), `balance_after` (`INT UNSIGNED`), `reason` (`'welcome_bonus'` | `'purchase'` | `'pro_refill'` | `'tool_usage'` | `'upstream_refund'`), `reference_type` (`'order'` | `'tool_run'`), `reference_id` (`VARCHAR(80)`), `created_at`.
   - *Catatan Penting Keandalan:* Jika user memakai 1 kredit untuk *AI PR & KOL Strategist*, namun server Cloud Run / Gemini gagal (`HTTP 502/504`), sistem otomatis mencatat `+1 upstream_refund` sehingga **kredit user tidak pernah terpotong sia-sia saat server gangguan**!
7. **`tkt_usage_counters`** — Penghitung Kuota Tamu & Rate Limit Harian/Bulanan:
   - `id`, `subject_type` (`'guest'` | `'user'`), `subject_hash` (`CHAR(64)` — gabungan HMAC cookie perangkat + IP subnet untuk tamu, atau `user_id` untuk member), `tool_id` (`VARCHAR(50)`), `period_key` (`VARCHAR(20)` — `'lifetime'` / `'2026-12'` / `'2026-12-25'`), `used_count` (`INT UNSIGNED`), `UNIQUE(subject_type, subject_hash, tool_id, period_key)`.
8. **`tkt_payment_orders`** — Pesanan Checkout:
   - `order_id` (`VARCHAR(48) PK`, format `TKT-YYYYMMDD-XXXXXXXX`), `user_id` (`FK`), `plan_code` (`FK`), `gross_amount` (`INT UNSIGNED`), `convenience_fee` (`INT UNSIGNED DEFAULT 0`), `currency` (`CHAR(3) DEFAULT 'IDR'`), `payment_channel` (`VARCHAR(40) NULL`), `status` (`'pending'` | `'paid'` | `'expired'` | `'failed'` | `'refunded'`), `snap_token` (`VARCHAR(128) NULL`), `paid_at`, `expires_at`, `created_at`.
9. **`tkt_payment_webhooks`** — Log Idempotensi Webhook Payment Gateway:
   - `id`, `gateway` (`'midtrans'` | `'duitku'`), `gateway_event_key` (`VARCHAR(128) UNIQUE` — mis. `order_id + ':' + transaction_status`), `order_id`, `signature_valid` (`TINYINT(1)`), `raw_payload` (`MEDIUMTEXT`), `processed_at`.

### 5.4 Integrasi SSO Halus antara TeknoTools & KasirKu POS (`/teknotools/kasirku/`)

Tanpa merombak UI atau fitur asli KasirKu POS v2.0:
- Saat user sudah login di TeknoTools (`TKT_AUTH_SESS`), mereka dapat menekan tombol **"Masuk Satu Klik dengan Akun TeknoTools"** di KasirKu (atau otomatis terhubung berdasarkan email/user bridge).
- Helper ringan di `kasirku/includes/store_service.php` memeriksa tier `kasirku_tier` milik akun pemilik toko:
  - Jika `'starter'` (Gratis): tombol `+ Cabang Baru` menampilkan info upgrade ramah ke *TeknoTools Business*, produk aktif dibatasi maksimal `35` item, dan staf kasir maksimal `1` orang.
  - Jika `'business'` (Berbayar Aktif): seluruh batas langsung terbuka **Unlimited**.

### 5.5 Standar Keamanan Finansial & Kepatuhan Server (`AGENTS.md` Compliant)

1. **Isolasi Rahasia Server (`config/payment_secrets.php` & `config/auth_secrets.php`):**
   - Menyimpan kredensial MySQL, `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan `GOOGLE_OAUTH_CLIENT_SECRET` di `teknotools/config/*secrets*.php` (otomatis diblokir HTTP `403` oleh `.htaccess` & diabaikan `.gitignore` — **tidak pernah masuk ke Git atau JS frontend**).
2. **Verifikasi Kriptografis Webhook (`hash_equals` SHA-512):**
   - Endpoint `teknotools/api/payment-webhook.php` menolak (`HTTP 403`) setiap request yang tidak cocok dengan `hash('sha512', $orderId . $statusCode . $grossAmount . TKT_MIDTRANS_SERVER_KEY)` **dan** memverifikasi bahwa `$grossAmount` persis sama dengan `tkt_payment_orders.gross_amount` di database!
3. **Zero Composer Bloat untuk Google Sign-In:**
   - Menggunakan alur standar **OAuth 2.0 Authorization Code + PKCE** murni via PHP 8.3 `cURL` & `openssl_verify()` terhadap Google JWKS publik — tidak perlu mengunggah ribuan file `vendor/google/apiclient` lewat FTPS!
4. **Isolasi Session Login:**
   - Session login TeknoTools disimpan di `teknotools/data/sessions/` (`HTTP 403`, cookie `TKT_SESS` dengan `HttpOnly`, `Secure`, `SameSite=Lax` agar redirect kembali dari Google OAuth & Payment Gateway tetap mempertahankan sesi login).

---

## 6. Peta Jalan Eksekusi Bertahap (Fase A → Fase B → Fase C)

Pembagian 3 fase ini memastikan kita bisa **mulai mengumpulkan data analitik & revenue iklan lebih dulu dalam hitungan hari**, sambil menunggu proses verifikasi dokumen legalitas PT di Payment Gateway untuk Fase C:

### Fase A — Analitik GA4 Terpisah & Monetisasi Iklan Non-Intrusif *(Status: SELESAI — `v1.14.0`)*
- **Prasyarat Eksternal:** Pak Bram / Admin GA membuat Properti GA4 `TeknoTools` di bawah akun `Teknotama (417137224)` dan memberikan `G-XXXXXXXXXX` (+ opsional 3 kode `data-ad-slot` dari AdSense `ca-pub-3146007647541379`).
- **Deliverable Teknis:**
  1. Integrasi `TKT_GA4_ID` di `config/site.php`, `views/layouts/header.php`, dan upgrade `TktAnalytics.track()` di `assets/js/core.js` untuk mengirim event langsung ke GA4 `TeknoTools`.
  2. Upgrade `includes/ad_slot.php` untuk mendukung *manual slot IDs* (`after_result`, `hub_mid`, `editorial`, dan *desktop side-rail* `>= 1600px`), anti-CLS ketat, pengecualian halaman auth/POS/404, serta kesiapan bypass `is_pro`.
  3. Penambahan *Viewability Tracking* ringan & audit ulang Core Web Vitals / E2E 5 viewport (`0` overflow, `CLS < 0.05`).

### Fase B — TeknoTools Unified Auth & Server-Side Quota Gate *(Status: SELESAI — `v1.14.0`, Dual-Driver SQLite3 Zero-Config + Siap MySQL cPanel; OAuth GCP `TeknoTools Web` Live `In production`)*
- **Prasyarat Eksternal:** Admin cPanel membuatkan 1 database & user MySQL (mis. `teknotam_teknotools`) di cPanel `baciro.idweb.host` + membuat *OAuth 2.0 Client ID* Web di Google Cloud Console (`Authorized redirect URI: https://teknotama.com/teknotools/api/auth-google-callback.php`).
- **Deliverable Teknis:**
  1. Modul koneksi MySQL PDO & migrasi skema tabel `tkt_users`, `tkt_oauth_accounts`, `tkt_usage_counters`, `tkt_credit_wallets`, `tkt_credit_ledger`.
  2. Halaman & modal bilingual **Masuk / Daftar** (`/id/masuk/`, `/en/login/`, `/id/akun/`, `/en/account/`) dengan Email+Password (BCRYPT + rate limit + verifikasi/reset email via `mail()`/SMTP cPanel) & tombol **Masuk dengan Google 1-Klik**.
  3. Implementasi **Server-Side Quota Gate** pada Tool #8 (*AI PR & KOL Strategist*): *2x Tamu Gratis → Modal Login Gratis (+3 Kredit Sambutan) → Indikator sisa kredit real-time di header workbench + auto-refund jika upstream gagal*.
  4. Halaman preview `/id/harga/` (`/en/pricing/`) lengkap dengan tombol *Waitlist / Hubungi Admin* atau siap sambung ke Sandbox Payment Gateway.

### Fase C — Payment Gateway Otomatis (QRIS/VA/Card), Dompet Kredit, & Tier KasirKu Business *(Target: 5–6 Hari Kerja)*
- **Prasyarat Eksternal:** Akun **Midtrans** (atau Duitku) PT Teknotama Prakarsa Mulia aktif (uji penuh di *Sandbox* dulu, lalu switch *Server Key* ke *Production* begitu KYC PT disetujui).
- **Deliverable Teknis:**
  1. Endpoint checkout `api/billing.php` (pembuatan order atomik & Snap Token) + halaman bilingual `/id/harga/` (`/en/pricing/`) & riwayat invoice pembayaran PDF di `/id/akun/`.
  2. Endpoint `api/payment-webhook.php` (validasi SHA-512, idempotensi `tkt_payment_webhooks`, aktivasi instan saldo kredit & masa aktif `TeknoTools Pro` / `Business`, plus tembak event revenue `purchase` ke GA4).
  3. Integrasi *Auto-Recurring Card/GoPay* (opsional bagi paket bulanan) + skrip CLI cron cPanel harian (`scripts/cron-billing.php`) untuk pengingat perpanjangan H-7/H-2 dan *graceful downgrade* akun kedaluwarsa.
  4. Jembatan entitlement `TeknoTools Business` ↔ `KasirKu POS` (pembukaan limit 1 cabang / 35 produk / 1 staf kasir menjadi *Unlimited*) & **100% Ad-Free** otomatis di seluruh halaman TeknoTools bagi member aktif.

---

## 7. Daftar Keputusan Singkat untuk Dibawa Diskusi ke Pak Bram

Saat berdiskusi dengan Pak Bram, Anda sudah memegang seluruh data di atas dan cukup mengonfirmasi **5 lampu hijau eksekutif** berikut:

1. ~~**Google Analytics (`ID Akun: 417137224`):**~~ **SELESAI (`25 Des 2026`)** — Properti GA4 **`TeknoTools`** (`Property ID: 571573158`, `Stream ID: 16624591291`, **`Measurement ID: G-BLDXETL0LY`**, mata uang `IDR`, `GMT+07:00 Jakarta`) sudah aktif dan siap dipasang pada Fase A.
2. **Google AdSense (`ca-pub-3146007647541379`):** Konfirmasi penggunaan akun AdSense utama dengan pembuatan **3 Unit Iklan Display khusus TeknoTools** + *URL Channel* `teknotama.com/teknotools/` agar laporan penghasilan iklannya terpisah rapi dari web utama & TeknoGames.
3. **Pemilihan Payment Gateway Resmi PT:** Persetujuan memakai **Midtrans** atas nama **PT Teknotama Prakarsa Mulia** (QRIS `0,7%` bersih `99,3%`, VA Rp 4.000, mendukung Kartu Internasional & Auto-Recurring) serta penyiapan dokumen KYC PT (Akta, NIB, NPWP Badan, KTP Direktur, Rekening Bank PT).
4. **Persetujuan Angka Harga Awal & Kuota:** Konfirmasi nominal paket awal (**Kredit mulai Rp 20.000 / 15 kredit**, **TeknoTools Pro Rp 49.000/bln**, **TeknoTools Business + KasirKu Unlimited Rp 79.000/bln**) dan batas *KasirKu Starter Gratis* (1 cabang, 35 produk, 1 kasir).
5. **Database MySQL cPanel (Untuk Fase B):** Pembuatan 1 database MySQL kosong + user di cPanel `baciro.idweb.host` khusus menyimpan akun user, kuota kredit, dan ledger transaksi pembayaran TeknoTools.
