# Rencana Arsitektur & Spesifikasi Teknis — TeknoShield: Pelindung Karya Seni & Foto Pribadi dari AI (`AI_SHIELD_PLAN.md`)

**Proyek:** TeknoTools (`https://teknotama.com/teknotools/`) — Tool #13 (`ai-art-photo-shield`)  
**Perusahaan:** PT Teknotama Prakarsa Mulia  
**Target Rilis:** `v1.16.0` (Fokus Implementasi: **Tier 1 + Tier 2 — Zero Server GPU Cost**)  
**Status Dokumen:** **Tier 1 & Tier 2 Selesai Diimplementasikan & Terverifikasi (`v1.16.0`, 2 Januari 2027)** | Tier 3 (Cloud Run GPU) Menunggu 3 Syarat Go-Gate §7.3  
**Tanggal Penyusunan:** 2 Januari 2027  
**Target Infrastruktur:** Browser Client (`Web Worker`, `TypedArray DSP`, `ONNX Runtime Web` + `WebGPU` / `WASM SIMD`) + Shared Hosting cPanel LiteSpeed (`ea-php83` / PHP `8.3.37` + SQLite3 + GD)  
**Dokumen Terkait:** [README.md](./README.md) &bull; [IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md) &bull; [MONETIZATION_PLAN.md](./MONETIZATION_PLAN.md) &bull; [TOOL_BUILDER_GUIDE.md](./TOOL_BUILDER_GUIDE.md) &bull; [AGENTS.md](./AGENTS.md)

---

## 1. Visi Produk, Prinsip Kejujuran Ilmiah (*Anti-Snake-Oil*), & Model Ancaman

### 1.1 Masalah Utama Pengguna
Ilustrator, pelukis digital, komikus, fotografer, desainer UMKM, hingga masyarakat umum menghadapi risiko pencurian karya dan penyalahgunaan foto pribadi oleh AI generatif—mulai dari pelatihan **LoRA / DreamBooth** peniru gaya (*style mimicry*), manipulasi **deepfake / inpainting (`img2img`)**, hingga penyedotan massal (*bulk scraping*) yang menghapus seluruh metadata hak cipta. Di sisi lain, alat akademik seperti **Glaze / Nightshade** mewajibkan unduhan aplikasi desktop bergiga-giga dan kartu grafis PC NVIDIA RTX yang tidak dimiliki mayoritas pengguna Indonesia (terutama pengguna HP, tablet, dan laptop tipis).

### 1.2 Prinsip Kejujuran Ilmiah (*Zero Snake-Oil Policy*)
Sesuai temuan riset keamanan modern (*Glaze* USENIX 2023; *PhotoGuard* MIT ICML 2023; *TrustMark* Adobe; serta evaluasi kritis *Hönig, Rando, Carlini, & Tramèr* di ICLR 2025):
1. **DILARANG KERAS membuat "filter anti-AI palsu"** yang sekadar menaburkan *random Gaussian noise* atau filter warna tipis di HTML Canvas. Model difusi modern secara harfiah dilatih sebagai *denoiser* sehingga *random noise* 100% tidak efektif dan hanya merusak kualitas karya pengguna.
2. **Pertahanan Berlapis (*Defense-in-Depth*):** Karena tidak ada satu lapisan tunggal yang 100% mustahil ditembus oleh penyerang bermodal *adversarial purifier* khusus, **TeknoShield** menggabungkan **4 lapis pertahanan nyata** dalam satu alur kerja:
   - **Lapis A (Tier 1 — Sinyal Frekuensi):** *Robust Invisible Frequency Watermark* (`2D-DCT QIM + Error-Correcting Code`) di dalam piksel yang bertahan melewati kompresi WhatsApp/X/Web dan pemotongan (*crop*) parsial.
   - **Lapis B (Tier 1 — Regulasi & Kepatuhan):** Suntikan biner *lossless* metadata standar industri **`Do-Not-Train`** (`CAWG / C2PA-ready XMP` + `PLUS DataMining Prohibited`) dengan pengikat *soft-binding* ke token watermark piksel.
   - **Lapis C (Tier 1 — Bukti Hukum & Anti-Scraper):** Pencatatan **Sertifikat Bukti Prioritas Waktu (*Cryptographic Proof-of-Prior-Art*)** ber-timestamp server PT Teknotama (`SHA-256` + `64-bit Perceptual dHash`, tanpa perlu mengunggah gambar asli!) + opsional **Tautan Pameran Anti-Scraper (`/teknotools/p/<slug>/`)** berbasis *6×6 Scrambled Canvas Tile Puzzle*.
   - **Lapis D (Tier 2 — Gangguan Encoder AI Lokal):** *Client-Side Neural Adversarial Cloak* 1-lintasan (*feed-forward quantized ONNX U-Net/ResNet* via **WebGPU / WASM SIMD**) yang berjalan 100% di perangkat pengguna tanpa mengunggah foto pribadi ke server.

### 1.3 Matriks Pemetaan 3 Ancaman AI vs Lapisan Pertahanan TeknoShield

| Vektor Ancaman AI | Skenario Serangan | Lapisan TeknoShield yang Menangkal | Tingkat Efektivitas Nyata & Transparansi ke User |
| :--- | :--- | :--- | :--- |
| **1. Manipulasi Foto Pribadi (`img2img` / Inpainting / 1-Click Deepfake)** | Bot atau aplikasi mengedit 1 foto wajah/tubuh lewat VAE Encoder & Face-Swap. | **Tier 2 Profil Foto (*Encoder & Landmark Disruptor*)** + **Tier 1D (*Scrambled Viewer*)** | **Tinggi terhadap tool otomatis/kasual** (mengacaukan representasi laten VAE/wajah tanpa merusak tampilan mata manusia); foto pribadi **0% diupload ke server**. |
| **2. Peniruan Gaya Lukisan (*LoRA / DreamBooth Fine-Tuning*)** | Scraper mengambil belasan ilustrasi seniman untuk melatih model peniru gaya. | **Tier 2 Profil Seni (*Multi-Scale Feature Shift*)** + **Tier 1A/1B/1C** | **Menengah–Tinggi terhadap pipeline LoRA standar**; jika pembajak memakai pencuci *DiffPure*, kreator tetap memegang **bukti forensik watermark frekuensi + sertifikat timestamp SHA-256/pHash**. |
| **3. Penyedotan Bot Massal & Penghapusan EXIF Sosmed** | Crawler AI menyedot portofolio web; sosmed membuang header hak cipta. | **Tier 1D (`6×6` Scrambled Tile + `noai, noimageai`)** + **Tier 1A (`DCT-QIM` Piksel)** + **Tier 1B (`XMP Do-Not-Train`)** | **Sangat Tinggi:** crawler resmi patuh pada tag `Do-Not-Train` & header `noai`; bot pencuri file mentah di `/p/<slug>/` hanya mendapat kotak puzzle acak; sidik jari piksel selamat walau EXIF dihapus. |

---

## 2. Arsitektur Sistem End-to-End (Tier 1 + Tier 2)

### 2.1 Diagram Alur Data & Pemisahan Beban Komputasi (`Zero Server GPU`)

```mermaid
flowchart TB
    subgraph Browser["100% Di Dalam Browser Pengguna (Privasi Mutlak — 0 Biaya GPU Server)"]
        IN["Input Gambar Asli\n(JPG / PNG / WebP s.d. 4096x4096)"]
        WW["Dedicated Web Worker (ai-shield.worker.js)\nBebas Freeze UI Main Thread"]
        T1A["Tier 1A: 8x8 Y-Channel 2D-DCT + QIM\n+ Hamming/BCH ECC 64-bit Watermark\n(< 250 ms, 0 MB download model)"]
        T2["Tier 2 (Lazy-Loaded On-Demand):\nONNX Runtime Web (WebGPU -> WASM SIMD)\nTiled 512x512 Residual Cloak + JND Mask\n(Cached di Browser Cache Storage)"]
        T1B["Tier 1B: Binary Chunk Injector\nPNG iTXt / JPEG APP1 / WebP XMP\ncawg.ai_generative_training = notAllowed"]
        VERIFY["Self-Verification Meter:\n1. PSNR & SSIM + Split Slider 400%\n2. In-Memory JPEG Q=75 Survival Test\n3. Decoder / Ekstraktor Bukti 64-bit"]
        HASH["SHA-256 Cryptographic Hash\n+ 64-bit Perceptual dHash (< 1 KB)"]
        SCRAMBLE["Opsional Pameran Anti-Scraper:\nPotong & Acak Fisik Grid 6x6 WebP\n+ 128-bit Permutation Seed"]
    end

    subgraph Server["cPanel / LiteSpeed PHP 8.3.37 (ea-php83) — /public_html/teknotools/"]
        API["api/ai-shield.php\nSame-Origin + HMAC Token + Rate Limit"]
        DB[("data/teknotools_shield.sqlite3\nHTTP 403 | DELETE Journal\nCertificates + Scrambled Showcases")]
        UP[("uploads/shield/<slug>/\nHANYA menyimpan WebP Puzzle Teracak!\nOptions -Indexes + CSP Sandbox")]
        VIEW["protect-view.php (/teknotools/p/<slug>/)\nX-Robots-Tag: noindex, nofollow, noai, noimageai\n0 AdSense | Protected Canvas Reassembler"]
    end

    IN --> WW
    WW --> T2 --> T1A --> T1B --> VERIFY
    VERIFY -->|"Unduh Langsung (100% Lokal)"| OUT["File Terlindungi Resolusi Penuh\n(PNG / WebP / JPG + PDF Sertifikat)"]
    VERIFY -.->|"Opsional: Hanya Kirim Hash <1 KB"| HASH --> API
    VERIFY -.->|"Opsional Member Login: Kirim Puzzle Teracak"| SCRAMBLE --> API
    API <--> DB
    API --> UP
    VIEW <--> DB
    VIEW --> UP
```

> **Urutan Pemrosesan Matematis yang Benar (`Tier 2 → Tier 1A → Tier 1B`):**
> Perturbasi neural Tier 2 **wajib diterapkan lebih dulu**, baru diikuti penyisipan *Invisible Frequency Watermark* Tier 1A (`DCT-QIM`), dan terakhir penyuntikan chunk biner metadata `XMP Do-Not-Train` Tier 1B. Jika urutannya dibalik, sinyal *cloak* Tier 2 berisiko sedikit melemahkan bit QIM watermark Tier 1A, atau re-encode Canvas akan menghapus chunk biner XMP Tier 1B.

### 2.2 Rencana Struktur Berkas Baru & Perubahan (`v1.16.0`)

```text
teknotools/
├── .htaccess                                    # [UPDATE] Rule #8 /p/<slug>/ -> protect-view.php + MIME .wasm/.onnx
├── protect-view.php                             # [NEW-PROD] Viewer Pameran Anti-Scraper (noindex, noai, 0 AdSense)
├── config/
│   ├── tools.php                                # [UPDATE] Daftar Tool #13 'ai-art-photo-shield' (status: active, image-media)
│   └── content/
│       └── ai-art-photo-shield.php              # [NEW-PROD] Editorial bilingual ID/EN & 4 FAQ sinkron 1:1 JSON-LD
├── includes/
│   └── ai_shield_db.php                         # [NEW-PROD] SQLite3 teknotools_shield.sqlite3, sertifikat hash, showcase CRUD
├── api/
│   └── ai-shield.php                            # [NEW-PROD] JSON API: register_cert, verify_cert, publish_showcase, delete_showcase
├── views/
│   ├── tools/
│   │   └── ai-art-photo-shield.php              # [NEW-PROD] UI 3-Tab Workbench (Lindungi Karya, Verifikasi Bukti, Pameran Anti-Scrape)
│   └── pages/trust/
│       └── privacy-policy.php                   # [UPDATE] Pengungkapan hash sertifikat & pameran puzzle /teknotools/p/*
├── assets/
│   ├── js/
│   │   ├── protect-view.js                      # [NEW-PROD] Reassembler Canvas 6x6 puzzle + anti-drag/context guard
│   │   └── tools/
│   │       ├── ai-art-photo-shield.js           # [NEW-PROD] UI controller, Split Slider, Loupe 400%, PDF Cert (jsPDF), XMP muxer
│   │       └── ai-shield.worker.js              # [NEW-PROD] Web Worker: 2D-DCT QIM + ECC codec + ONNX WebGPU/WASM tiled runner
│   ├── vendor/
│   │   └── ort/                                 # [NEW-PROD] Self-hosted ONNX Runtime Web minimal (lazy-loaded on Tier 2 only!)
│   │       ├── ort.webgpu.min.js
│   │       └── ort-wasm-simd-threaded.wasm      # Disajikan dengan AddType application/wasm & cache 30 hari
│   └── models/                                  # [NEW-PROD] Self-hosted INT8 quantized feed-forward generators (<= 8-10 MB total)
│       ├── shield-photo-v1.int8.onnx            # Disruptor encoder/face-inpainting (512x512 residual)
│       └── shield-art-v1.int8.onnx              # Disruptor multi-scale style feature (512x512 residual)
└── scripts/
    └── train-export-shield-onnx.py              # [DEV-ONLY] Skrip lokal PyTorch -> ONNX INT8 PTQ + verifikasi paritas output
```

---

## 3. Spesifikasi Teknis Mendalam — Tier 1 (Zero-ML Download, `< 300 ms`)

### 3.1 Modul 1A: *Robust Invisible Frequency Watermark* (`2D-DCT + QIM + ECC`)
1. **Konversi Ruang Warna:** Gambar input pada `ImageData` (`RGBA`) dikonversi ke `YCbCr` (`Float32Array`). Penyisipan hanya dilakukan pada kanal luminansi **`Y`** karena kompresi JPEG/WebP melakukan *chroma subsampling* `4:2:0` yang merusak kanal `Cb`/`Cr`, tetapi menjaga detail kanal `Y`.
2. **Struktur Payload `64-Bit` Terkoreksi Error:**
   - `Bit 0..15` (`16 bit`): *Sync Magic Header* tetap `0x544B` (`"TK"`) untuk deteksi orientasi/keberadaan watermark.
   - `Bit 16..47` (`32 bit`): *Ownership / Certificate Token* (diturunkan secara deterministik dari `HMAC/SHA-256(Nama Kreator + Salt/Timestamp)` atau ID sertifikat TeknoTools).
   - `Bit 48..63` (`16 bit`): `CRC-16-CCITT` untuk menolak *false positive* secara matematis (`< 1 / 65.536`).
   - Seluruh `64 bit` dikodekan dengan **Hamming(7,4) / BCH Interleaved** menjadi **`112 bit` simbol kode**.
3. **Penyisipan *Quantization Index Modulation (QIM)* pada Blok `8×8` DCT:**
   - Gambar dibagi menjadi kisi blok `8×8` piksel. Pada setiap blok, dihitung `2D-DCT` cepat (separable `1D-DCT` baris & kolom).
   - Digunakan pasangan koefisien frekuensi menengah $(u_1, v_1) = (2, 1)$ dan $(u_2, v_2) = (1, 2)$ atau modulasi tangga dithered QIM dengan langkah kuantisasi adaptif $\Delta_q \in [14, 26]$ (mengikuti kekuatan *Halus / Seimbang / Kuat* dan varians lokal blok agar area datar seperti langit tidak berkerut).
   - Ke-112 bit diulang secara periodik dalam **makro-ubin spasial `64×64` piksel** di seluruh bidang gambar.
4. **Ketahanan & Ekstraksi (*Majority-Vote Blind Decoder*):**
   - Tidak membutuhkan gambar asli (*blind extraction*).
   - Saat gambar yang sudah dikompresi WhatsApp/Web atau dipotong (*cropped*) diunggah ke tab **Verifikasi Bukti**, dekoder membaca seluruh makro-ubin `64×64` yang tersisa, melakukan *soft-decision majority voting* per posisi bit, mendekode Hamming ECC, dan memvalidasi `Magic 0x544B` + `CRC-16`.
   - **Target Kualitas Wajib:** `PSNR >= 41.0 dB`, `SSIM >= 0.985`, tingkat keberhasilan baca ulang pasca-kompresi `JPEG Q=72` **`100%` (`64/64 bit`)**, dan pasca-crop tengah `50%` area **`>= 98%`**.

### 3.2 Modul 1B: *Lossless Binary "Do-Not-Train" Metadata Injector*
Tanpa menggambar ulang piksel (agar watermark frekuensi tidak bergeser sedikit pun), byte array file hasil ekspor disisipi paket **XMP standar C2PA/CAWG & PLUS**:
- Namespace & properti yang disematkan:
  - `plus:DataMining="http://ns.useplus.org/ldf/vocab/DMI-PROHIBITED-AIML"`
  - `cawg:ai_training="notAllowed"` dan `cawg:ai_generative_training="notAllowed"`
  - `dc:creator` (nama kreator), `xmpRights:Marked="True"`, `xmpRights:WebStatement` (URL verifikasi sertifikat TeknoTools), serta `tkt:softBindingToken` (token 32-bit hex yang sama dengan watermark piksel Tier 1A!).
- Implementasi multiplexer biner murni di JS:
  - **PNG:** menyisipkan chunk `iTXt` (`keyword = "XML:com.adobe.xmp"`) lengkap dengan perhitungan `CRC32` standar IEEE 802.3 tepat sebelum chunk `IEND`.
  - **JPEG:** menyisipkan marker `APP1` (`0xFFE1`) berheader `"http://ns.adobe.com/xap/1.0/\x00"` tepat setelah marker `SOI` (`0xFFD8`).
  - **WebP:** memperbarui header `RIFF` / flag `VP8X` bit XMP (`0x04`) dan menambahkan chunk `XMP ` di akhir kontainer RIFF.

### 3.3 Modul 1C: *Proof-of-Prior-Art Certificate Registry* (Privasi 100% — Tanpa Upload Gambar)
1. **Masalah yang Diselesaikan:** Jika karya seniman dicuri, di-crop, atau dilatih tanpa izin, seniman sering kesulitan membuktikan di DMCA / platform *takedown* bahwa ia adalah pemilik asli sebelum tanggal pencurian.
2. **Alur Zero-Image-Upload:**
   - Browser menghitung `SHA-256` file asli, `SHA-256` file terlindungi, **`64-bit Perceptual dHash`** (`9×8` grayscale gradient hash untuk pencocokan kemiripan visual walau gambar diubah resolusinya), serta `wm_token` (`8` karakter hex).
   - Hanya payload JSON `< 1 KB` tersebut yang dikirim ke `POST /teknotools/api/ai-shield.php?action=register_cert`.
   - Server PHP 8.3 menyimpan entri ke `data/teknotools_shield.sqlite3` dan mengembalikan kode sertifikat publik (`TKT-SHIELD-YYYYMMDD-XXXXXX`) + tanda tangan digital `HMAC-SHA256` server.
   - Browser membuat **Sertifikat Bukti Kepemilikan PDF A4** siap unduh (memakai `assets/vendor/jspdf.umd.min.js` + QR Code verifikasi dari `assets/vendor/qrcode.min.js` yang sudah tersedia di TeknoTools).

### 3.4 Modul 1D: *Anti-Scraper Scrambled Tile Showcase* (`/teknotools/p/<slug>/`)
1. **Inovasi Keamanan Utama — File di Server Fisik Sudah Teracak:**
   - Banyak galeri web mencoba memblokir klik kanan dengan JavaScript, tetapi bot scraper cukup membaca URL `<img src="...">` atau tab Network untuk mengunduh file asli.
   - Di **TeknoShield**, pengacakan dilakukan **sebelum unggah**: browser memotong gambar menjadi matriks `6 × 6 = 36` ubin, mengacak urutannya memakai kunci permutasi acak (`perm_seed`), lalu merender gambar puzzle berantakan ke WebP (`maks 1600px`, `<= 1.8 MB`).
   - Server PHP (`includes/wedding_media.php` / sanitizer GD serupa) memvalidasi MIME `finfo` + `getimagesizefromstring()` dan re-encode GD WebP ke `uploads/shield/<slug>/tile_<rand>.webp`. Bahkan jika bot mencuri URL file `.webp` secara langsung, **gambar tersebut secara fisik hanyalah 36 kotak acak yang tidak bisa dipakai melatih AI!**
2. **Viewer `/teknotools/p/<slug>/` (`protect-view.php`):**
   - Mengirimkan header HTTP ketat:
     - `X-Robots-Tag: noindex, nofollow, noarchive, noai, noimageai`
     - `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`
   - **0 iklan AdSense** (sama seperti `invite.php` pada Tool #12).
   - Meminta parameter matriks susun ulang via endpoint Same-Origin ber-token singkat, lalu menyusun ulang karya di atas `<canvas>` terproteksi (lengkap dengan nama kreator, lencana *AI Training Prohibited*, serta pencegahan `contextmenu` / `dragstart`).
3. **Integrasi Freemium Auth (`v1.14.0`):**
   - Seluruh fitur lokal (**Watermark DCT + Dekoder Bukti + Metadata Do-Not-Train + Sertifikat PDF + Cloak WebGPU Tier 2**) **100% Gratis Tanpa Login** agar menarik trafik SEO & impresi AdSense sebesar mungkin!
   - Fitur penyimpanan server **Pameran Anti-Scraper `/teknotools/p/<slug>/`** terhubung ke `window.TktAuthModal`: **Akun Gratis** mendapat **`3` pameran aktif**, sedangkan **TeknoTools Pro** mendapat **`50` pameran aktif** + kustomisasi branding.

---

## 4. Spesifikasi Teknis Mendalam — Tier 2 (*Client-Side Neural Cloak via WebGPU / ONNX*)

### 4.1 Arsitektur Model *1-Pass Feed-Forward Residual Generator*
Berbeda dari PGD iteratif (yang butuh 50–150 langkah *backpropagation* lambat melalui model 4 GB), Tier 2 menggunakan jaringan generator konvolusional ringan bergaya **ResNet-UNet Nano (*AdvGAN / Surrogate Ensemble Distilled*)** yang hanya memprediksi **peta residu gangguan** $\Delta = G_\theta(X) \in [-1, 1]^{3 \times H \times W}$ dalam **1 kali *forward pass***:

1. **Dua Bobot Spesialis Terkuantisasi (`INT8`, masing-masing `<= 4.5 MB`):**
   - `shield-photo-v1.int8.onnx` (**Mode Foto Pribadi — Anti-Deepfake & Inpainting**): dilatih secara offline memaksimalkan jarak kosinus & MSE terhadap ruang laten *SD-VAE Encoder* + *CLIP ViT Patch Embeddings* + *Face-Mesh Feature Maps* agar aplikasi manipulasi wajah/tubuh kehilangan koherensi struktur.
   - `shield-art-v1.int8.onnx` (**Mode Lukisan & Ilustrasi — Anti-Style-Mimicry**): dilatih memaksimalkan pergeseran *Gram Matrix* (statistik korelasi tekstur gaya lukisan) pada lapisan menengah *CLIP ViT* & *VGG/ConvNeXt* sehingga ekstraktor gaya LoRA salah mengenali karakteristik sapuan kuas.
2. **Pemeliharaan Resolusi Penuh `4K` via *Overlapping Tiled Inference* (`512×512`, Overlap `64px`):**
   - Kanvas asli kreator (mis. `2400×3200 px`) **TIDAK PERNAH di-downscale lalu di-upscale blur**.
   - Web Worker memotong citra menjadi ubin `512×512` dengan overlap `64px` (jendela *2D Hann / Cosine Feathering* agar sambungan antar-ubin 100% mulus tanpa garis kotak), menjalankan ONNX pada tiap ubin, lalu menjumlahkan hanya tensor gangguan $\delta$ kembali ke piksel asli beresolusi penuh!
   - Puncak pemakaian VRAM/RAM terjaga di bawah **`~250–280 MB`**, aman untuk browser ponsel Android/iOS maupun laptop Intel Iris/UHD.
3. **Masker Perseptual Mata Manusia (*JND — Just Noticeable Difference Masking*):**
   - Sebelum ditambahkan ke gambar asli, gangguan $\Delta(x,y)$ dikalikan dengan masker sensitivitas visual lokal $M_{\text{JND}}(x,y) \in [0.25, 1.0]$ berbasis gradien tepi Sobel + luminansi Weber:
     $$I_{\text{protected}}(x,y) = \text{clip}\!\left(I(x,y) + \epsilon \cdot M_{\text{JND}}(x,y) \cdot \Delta(x,y),\; 0,\; 255\right)$$
   - Area mulus (pipi wajah, langit gradasi halus) hanya menerima `25–35%` amplitudo $\epsilon$ agar bebas bintik kasar, sedangkan area bertekstur (rambut, pakaian, goresan kuas, dedaunan) menerima `100%` energi adversarial ($\epsilon \in \{4, 7, 11\}$ pada skala `0–255`).

### 4.2 ADR-08: Kompatibilitas WebGPU / WASM dengan GTM, GA4, & Google AdSense (KRITIS!)
- **Temuan Risiko Produksi:** Secara default, multi-threading WebAssembly (`SharedArrayBuffer`) mewajibkan header HTTP `Cross-Origin-Opener-Policy: same-origin` dan `Cross-Origin-Embedder-Policy: require-corp`. Jika header `COEP: require-corp` dipasang di halaman TeknoTools, **browser akan langsung memblokir iframe & skrip lintas-domain milik Google AdSense (`adsbygoogle.js`), Google Tag Manager (`GTM-K8MSKHH7`), dan Google Analytics (`G-BLDXETL0LY`)**!
- **Keputusan Arsitektur (`ADR-08`):**
  1. **DILARANG memasang `COEP: require-corp`** pada halaman TeknoTools.
  2. Gunakan **`WebGPU` (`executionProviders: ['webgpu', 'wasm']`)** sebagai mesin utama di Chrome/Edge/Safari/Firefox modern (mengeksekusi shader GPU langsung dalam `0.4–1.5 detik` per ubin tanpa butuh `SharedArrayBuffer`), dan konfigurasikan fallback CPU `ort.env.wasm.numThreads = 1` + `ort.env.wasm.simd = true` di dalam **Dedicated Web Worker (`ai-shield.worker.js`)** sehingga UI tetap `60 FPS` responsif dan **100% kompatibel dengan AdSense & GA4**.
  3. **Zero Initial Page Weight + Persistent Browser Cache:** Skrip `ort.webgpu.min.js`, binary `.wasm`, dan model `.onnx` **TIDAK dimuat saat halaman dibuka** (`0 KB` overhead LCP/CLS). Aset tersebut baru diunduh saat user memilih mode **Tier 2 Neural Cloak**, dan langsung disimpan di **Browser `CacheStorage` (`tkt-shield-models-v1`)** agar kunjungan berikutnya instan (`0 MB` kuota internet ulang).
  4. Tambahkan deklarasi MIME eksplisit di `teknotools/.htaccess`:
     ```apache
     <IfModule mime_module>
       AddType application/wasm .wasm
       AddType application/octet-stream .onnx
     </IfModule>
     ```

### 4.3 Panel Kejujuran & Uji Ketahanan Mandiri di UI (*Built-in Self-Verification*)
Agar pengguna benar-benar melihat bukti kerja teknis (bukan sekadar tombol "Selesai" gelap), UI menampilkan:
1. **Before / After Split Slider + Kaca Pembesar `400%` (*Pixel Loupe*)** + tombol toggle *Heatmap Peta Pelindung* (memperlihatkan di mana energi JND + DCT disuntikkan secara visual).
2. **Skor Kualitas Visual Objektif:** `PSNR (dB)` dan `SSIM (%)` dihitung langsung di Web Worker.
3. **Uji Simulasi Kompresi Sosmed Otomatis (*1-Click WhatsApp/Web Survival Test*):** Browser mengompres hasil ke `JPEG Quality 75%` di memori, lalu menjalankan dekoder Tier 1A secara langsung dan menampilkan badge terukur: *"Tes Kompresi JPEG 75%: LULUS — 64/64 Bit Kepemilikan Terbaca Utuh"*.

---

## 5. Kontrak SEO Bilingual, Skema Database SQLite3, & Keamanan API

### 5.1 Metadata SEO & Konten Editorial Anti-Thin-Content
- **ID (`/teknotools/id/pelindung-karya-foto-ai/`):**
  - `seo_title`: `Pelindung Karya & Foto dari AI Gratis | TeknoTools` (`50` karakter `<= 60`)
  - `seo_description`: `Lindungi lukisan, ilustrasi, dan foto pribadi dari scraping & edit AI: adversarial cloak WebGPU lokal, invisible watermark tahan kompresi, & tag Do-Not-Train.` (`158` karakter)
  - `h1`: `Pelindung Karya Seni & Foto Pribadi dari AI (TeknoShield)`
- **EN (`/teknotools/en/ai-art-photo-protector/`):**
  - `seo_title`: `Free AI Art & Personal Photo Protector | TeknoTools` (`51` karakter `<= 60`)
  - `seo_description`: `Protect digital art, illustrations, and personal photos from AI scraping & deepfakes: local WebGPU cloak, robust invisible watermark, and Do-Not-Train tags.` (`156` karakter)
  - `h1`: `AI Art & Personal Photo Protector (TeknoShield)`
- **Kategori:** `image-media` (`Gambar & Media` / `Images & Media`), `execution_mode => 'client'` (karena fitur inti Tier 1A+1B+Tier 2 berjalan 100% lokal di browser tanpa wajib server!), `vendor_scripts => ['assets/vendor/jspdf.umd.min.js', 'assets/vendor/qrcode.min.js']`.
- **Aturan DOM Ketat:** Tepat `0` elemen `<details>` di dalam `views/tools/ai-art-photo-shield.php` agar 4 FAQ unik di `config/content/ai-art-photo-shield.php` sinkron `1:1` dengan JSON-LD `FAQPage` pada `scripts/audit-seo.php`.

### 5.2 Skema SQLite3 Terisolasi (`data/teknotools_shield.sqlite3`, `DELETE` Journal)
1. **`shield_certificates`** (Bukti Prioritas Waktu — Tanpa File Gambar):
   - `id` (`INTEGER PK AUTOINCREMENT`), `cert_code` (`TEXT UNIQUE` — `TKT-SHIELD-YYYYMMDD-XXXXXX`), `owner_user_id` (`INTEGER NULL`), `creator_name` (`TEXT`), `work_title` (`TEXT`), `orig_sha256` (`TEXT`), `protected_sha256` (`TEXT`), `perceptual_dhash` (`TEXT`), `wm_token` (`TEXT`), `protection_tier` (`TEXT`), `signature_hmac` (`TEXT`), `ip_hash` (`TEXT`), `created_at` (`INTEGER`).
   - Indeks pencarian cepat pada `(cert_code)`, `(wm_token)`, dan `(protected_sha256)`.
2. **`shield_showcases`** (Pameran Puzzle Anti-Scraper `/teknotools/p/<slug>/`):
   - `id` (`INTEGER PK AUTOINCREMENT`), `owner_user_id` (`INTEGER NOT NULL`), `slug` (`TEXT UNIQUE`), `title` (`TEXT`), `creator_name` (`TEXT`), `cert_code` (`TEXT`), `scrambled_webp_url` (`TEXT`), `grid_cols` (`INTEGER DEFAULT 6`), `grid_rows` (`INTEGER DEFAULT 6`), `perm_json` (`TEXT`), `img_width` (`INTEGER`), `img_height` (`INTEGER`), `views_count` (`INTEGER DEFAULT 0`), `created_at` (`INTEGER`).
3. **`shield_rate_limits`**:
   - `(bucket_key, window_start)` PK, `hits` (`INTEGER`) — membatasi `register_cert` (`15/jam` per IP), `verify_cert` (`40/10m` per IP), dan `publish_showcase` (`20/jam` per user).

---

## 6. Tahapan Implementasi & Gate Verifikasi (`v1.16.0` — 5 Langkah Terukur)

| Tahap | Lingkup Pekerjaan | Gate Verifikasi Wajib |
| :---: | :--- | :--- |
| **Langkah 1** | **Mesin DSP Tier 1A + Binary XMP Tier 1B di Web Worker:** Implementasi `2D-DCT/IDCT`, QIM embedder/decoder, Hamming ECC + `CRC-16`, dan multiplexer biner `PNG/JPEG/WebP XMP` tanpa dependensi eksternal. | Uji unit otomatis: embed `64-bit` → re-encode `JPEG Q=72` → decode sukses `64/64 bit`; `PSNR >= 41 dB`; XMP terbaca utuh tanpa re-encode piksel. |
| **Langkah 2** | **Pipeline Bobot ONNX INT8 & Tier 2 WebGPU Runner:** Ekspor 2 model generator residu ringan (`shield-photo-v1.int8.onnx` & `shield-art-v1.int8.onnx`, masing-masing `<= 4.5 MB`), integrasi *lazy-load* `ort.webgpu.min.js` + `CacheStorage` + *Tiled `512×512` Cosine Feathering* + *JND Mask*. | Uji browser Chrome CDP: halaman awal memuat `0 KB` ONNX; saat Tier 2 aktif, resolusi asli `2000px` terjaga penuh, `SSIM >= 0.96`, `0` error AdSense/GA4 (`0` COEP conflict). |
| **Langkah 3** | **Backend Sertifikat Hash & Pameran Puzzle Anti-Scraper:** Bangun `includes/ai_shield_db.php`, `api/ai-shield.php`, `protect-view.php` (`/teknotools/p/<slug>/`), `assets/js/protect-view.js`, serta Rule #8 & MIME `.wasm`/`.onnx` di `teknotools/.htaccess` & `scripts/dev-router.php`. | Uji unit keamanan: validasi GD WebP pada file puzzle, `401`/`402` kuota pameran (`3` Free / `50` Pro), `X-Robots-Tag: noindex, nofollow, noai, noimageai`, `0` AdSense di `/p/<slug>/`, file fisik di disk terbukti teracak. |
| **Langkah 4** | **Workbench UI 3-Tab, Sertifikat PDF A4, & Editorial Bilingual:** Bangun `views/tools/ai-art-photo-shield.php`, `assets/js/tools/ai-art-photo-shield.js`, `config/content/ai-art-photo-shield.php`, registrasi di `config/tools.php`, update `privacy-policy.php`, rebuild `app.min.css`, & `sitemap.xml` (**50 URL**). | `audit-seo.php` lulus `50` URL publik + `4` auth + `404.php` + `sitemap.xml`; tepat `1` `<h1>`, `0` `<details>` di view tool, `0` emoji. |
| **Langkah 5** | **Full QA Suite & Deployment Manifest:** Jalankan `php -l`, `check-php83-compat.php`, `node --check`, `test_backend.php`, dan `run_e2e.mjs` lintas 5 viewport (`360x640` s.d. `1440x900`). | `0` fail di seluruh suite, `BOM_COUNT = 0`, eksklusi `data/teknotools_shield.sqlite3` & `uploads/shield/*` tercatat di Manifest. |

---

## 7. Evaluasi Awal Kelayakan Finansial & ROI Tier 3 (*Cloud Run NVIDIA L4 GPU*)

> Bagian ini disusun sebagai **analisis kelayakan awal berbasis data harga riil** untuk menentukan **apakah dan kapan** Tier 3 (*Iterative PGD Heavy GPU Cloak* setara *Glaze / Mist v2 / PhotoGuard* penuh di Google Cloud Run) layak diajukan dalam dokumen proposal anggaran resmi kepada Pak Bram.

### 7.1 Perhitungan Biaya Infrastruktur Riil per Gambar (Google Cloud Run `asia-southeast1` Singapura)
Menggunakan tarif resmi *per-second instance-based billing* Google Cloud Run untuk konfigurasi **1× GPU NVIDIA L4 (24 GB VRAM, non-zonal) + 4 vCPU + 16 GiB RAM** (kurs asumsi konservatif `Rp 16.200 / USD`):
- **GPU NVIDIA L4:** `\$0.0001867 / detik`
- **4 vCPU:** `4 × \$0.000018 = \$0.0000720 / detik`
- **16 GiB RAM:** `16 × \$0.000002 = \$0.0000320 / detik`
- **Total Tarif Komputasi Aktif:** **`\$0.0002907 / detik`** (**`Rp 4,71 / detik`** atau `~Rp 16.954 / jam instance`).

**Jebakan *Cold-Start & Idle Tail* pada Serverless GPU yang Wajib Dihitung:**
Karena Cloud Run GPU menagih seluruh siklus hidup instance (`scale-to-zero` `min-instances = 0`), biaya riil per 1 gambar sangat bergantung pada kepadatan antrean:

| Skenario Beban Trafik | Rincian Waktu Ditagih Google Cloud | Total Detik Ditagih | HPP Cloud Run Riil / Gambar |
| :--- | :--- | :---: | :---: |
| **Skenario Sepi (*Isolated Cold-Start*)** — 1 user datang sendirian | `18s` muat container/model ke VRAM + `18s` PGD 80-iterasi + `15s` *idle spin-down* | `51 detik` | **`Rp 240 / gambar`** |
| **Skenario Sedang (*Semi-Warm*)** — 3 gambar diproses berurutan dalam 1 sesi | `(18s start + 15s tail)/3` + `18s` PGD = `29s` efektif | `29 detik` | **`Rp 137 / gambar`** |
| **Skenario Ramai (*Warm Queue*)** — antrean batch kreator aktif | `18s` PGD + `~2s` overhead rata-rata | `20 detik` | **`Rp 94 / gambar`** |

*(Biaya tetap bulanan saat trafik `0` request = **Rp 0/bulan** untuk compute + hanya **~Rp 25.000–Rp 40.000/bulan** untuk penyimpanan image Docker ~8 GB di Google Artifact Registry.)*

### 7.2 Margin Kotor (*Unit Economics*) terhadap Harga Paket Kredit TeknoTools
Mengacu pada struktur harga kredit di [MONETIZATION_PLAN.md](./MONETIZATION_PLAN.md#32-usulan-struktur-paket-hybrid-kombinasi-kredit-sekali-beli--langganan-bulanantahunan) dengan potongan **Midtrans QRIS `0,7%`** dan tarif **1 Gambar Heavy GPU Cloak = `1 Kredit AI`**:

| Paket yang Dibeli User | Pendapatan Bersih / Kredit *(Setelah MDR QRIS `0,7%`)* | HPP GPU Konservatif *(Cold-Start `Rp 240`)* | Laba Kotor / Gambar *(Cold-Start)* | Margin Kotor *(Cold → Warm)* |
| :--- | :---: | :---: | :---: | :---: |
| **Kredit Saku** (`Rp 20.000` / 15 kredit) | **Rp 1.324** | Rp 240 *(warm: Rp 94)* | **+Rp 1.084** *(+Rp 1.230)* | **`81,9%` – `92,9%`** |
| **Kredit Populer** (`Rp 50.000` / 45 kredit) | **Rp 1.103** | Rp 240 *(warm: Rp 94)* | **+Rp 863** *(+Rp 1.009)* | **`78,2%` – `91,5%`** |
| **Kredit Agensi** (`Rp 120.000` / 125 kredit) | **Rp 953** | Rp 240 *(warm: Rp 94)* | **+Rp 713** *(+Rp 859)* | **`74,8%` – `90,1%`** |

### 7.3 Kesimpulan Jujur: Mengapa Tier 3 **Worth It Secara Bisnis**, TETAPI **Harus Menunggu 3 Syarat Go-Gate**
1. **Mengapa JANGAN Dibangun Sebelum Payment Gateway Fase C Aktif:**
   Jika Tier 3 dirilis hari ini (saat pembayaran QRIS otomatis Fase C belum dibuka) dan diberikan kuota gratis `2x tamu + 3 kredit sambutan` untuk semua pengunjung, maka `1.000` pengunjung gratis yang mencoba `3` gambar akan menghabiskan `3.000 × Rp 200 = Rp 600.000` tagihan GCP dengan pemasukan langsung **Rp 0**. Sebaliknya, **Tier 1 + Tier 2 memiliki biaya server Rp 0** untuk `100.000` gambar sekalipun!
2. **Aturan Proteksi Subsidi Saat Tier 3 Dibuka Kelak:**
   - Pengunjung gratis & tamu diarahkan penuh ke **Tier 1 + Tier 2 WebGPU (Gratis Unlimited, Biaya Server Rp 0)**.
   - **Tier 3 Cloud GPU** dikunci khusus bagi **Member Terverifikasi (`maks 1x sampel gratis per akun terverifikasi`)** dan selanjutnya eksklusif memotong **Kredit Berbayar / Kuota Bulanan TeknoTools Pro**.
   - Dengan aturan ini, titik impas (*Break-Even Point* menutup biaya Artifact Registry `Rp 35.000/bln` + subsidi `300` sampel member baru `~Rp 60.000/bln` = `Rp 95.000/bln`) tercapai hanya dari **6 transaksi Paket Kredit Saku (`Rp 20.000`) per bulan**!
3. **3 Indikator *Go / No-Go Gate* (Pemicu Pengajuan Proposal Tier 3 ke Pak Bram):**
   - **Gate 1:** Tier 1 + Tier 2 sudah live dan mencatat minimal **`>= 1.500` sesi unik/bulan** atau **`>= 500` ekspor gambar terlindungi/bulan** di properti GA4 `TeknoTools` (`G-BLDXETL0LY`).
   - **Gate 2:** Integrasi Payment Gateway **Fase C (Midtrans QRIS)** sudah aktif menerima pembayaran produksi.
   - **Gate 3:** Tombol minat *"Butuh Proteksi Cloud GPU PGD Ekstra Kuat (Glaze/PhotoGuard-Class)?"* di UI Tier 2 mencatat klik/waitlist minimal **`>= 50` kreator unik**.

*(Begitu ketiga indikator di atas terpenuhi—atau kapan pun Pak Bram meminta dokumen pengajuan resmi—angka HPP, margin `75%–93%`, dan skema BEP di atas siap diekspor langsung menjadi dokumen Proposal Investasi & ROI 2 halaman yang rapi.)*
