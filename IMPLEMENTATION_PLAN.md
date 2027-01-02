# IMPLEMENTATION_PLAN.md — Rencana Remediasi Audit IEEE 1028 Zona A (`/` Root Company Profile)

> **Zona Arsitektur:** Zona A — Root Multi-Page Company Profile (`/`, 10 halaman publik B2B + `admin-testimoni.html` + `teknotama_api.php`)
> **Acuan Audit:** `IEEE-1028-SAR-TKT-2026-001` (Baseline `7ee4483`, diverifikasi terhadap `HEAD @ f251556` pada 2 Januari 2027)
> **Aturan Induk Wajib:** Baca [AGENTS.md](./AGENTS.md) sebelum mengubah satu baris kode pun.
> **Batas Ruang Lingkup AI Agent Zona A:** Kerjakan **HANYA** berkas Zona A di root repositori (`/*.html`, `/script.js`, `/i18n.js`, `/teknotama_api.php`, `/.htaccess`, `/robots.txt`, `/ads.txt`, `/assets/`). **DILARANG** mengedit `/marketing/`, `/teknotools/`, `/teknoresearch/`, `/teknotaxai/`, dan **DILARANG menyentuh `/games/`** (audit `/games/` sudah diserahkan ke tim developer game eksternal).

---

## 1. Batasan Kritis Runtime & Produksi Khusus Zona A (`/`)

1. **Kompatibilitas Wajib PHP `7.2.34` s.d. `8.3.37` (`teknotama_api.php`):**
   - cPanel AutoSSL / MultiPHP secara berkala dapat me-revert handler `/public_html/.htaccess` root kembali ke **`ea-php72` (PHP `7.2.34`)**, sementara CLI lokal Windows berjalan di **PHP `8.5.5`**.
   - **DILARANG KERAS** memakai fitur PHP `7.3+` / `8.x` di `teknotama_api.php` (dilarang: *typed properties*, *union types*, `str_contains()`, `str_starts_with()`, `str_ends_with()`, `match()`, *named arguments*, *arrow functions* `fn()`, *trailing comma in function calls*, `JSON_THROW_ON_ERROR`). Selalu gunakan `strpos() !== false`, `array()`, dan sintaks yang 100% aman di PHP `7.2+` maupun `8.3.37`.
2. **Integrasi & Kebijakan Konten B2B Wajib Dipertahankan:**
   - Pertahankan container GTM **`GTM-K8MSKHH7`** (jangan pernah mencampur `GTM-NK99NBN3` milik `/marketing/`), verifikasi Google Search Console, sensor first-party `/assets/tas/tas-client.js`, serta integrasi booking survei `kontak.html` → `teknotama_api.php?action=booking` → `/marketing/data/leads.json`.
   - **Larangan Harga Rupiah:** Kalkulator BOQ (`kalkulator-boq-it.html`, `script.js`) dan AI Chatbot publik (`teknotama_api.php?action=chat`) **dilarang menampilkan nominal harga Rupiah**.
   - `admin-testimoni.html` wajib tetap `noindex, nofollow, noarchive` dan **dilarang** ditautkan dari navbar/footer publik.
   - `sitemap.xml` root wajib tetap murni berisi URL halaman publik Company Profile B2B (tanpa mencampur URL `/games/`, `/teknotools/`, `/teknoresearch/`, atau `/teknotaxai/`).
3. **Berkas Live Produksi yang DILARANG Ditimpa Saat Deploy:**
   - `/public_html/teknotama_secrets.php`
   - `/public_html/testimonials_data.json`
   - `/public_html/ads.txt` *(kecuali setelah file Git `ads.txt` disinkronkan identik byte-for-byte memuat 2 publisher live `117 B` pada `MIN-10`)*.

---

## 2. Daftar Issue Audit Zona A & Status Terkini (`HEAD @ f251556`)

| ID & Prioritas | Status | Ringkasan Temuan & Lokasi Eksak di Kode | Gate Konfirmasi (`CFM`) |
| :--- | :--- | :--- | :--- |
| **MAJ-04 [P0 Blocker]** | **OPEN** | **Ketidakpatuhan UU PDP No. 27/2022:** (1) Link *Kebijakan Privasi* di footer (`index.html:1220`, `kontak.html:499`, `tentang.html`, dll.) mengarah semu ke `kontak.html`/`#kontak` tanpa dokumen privasi; (2) `#contact-form` di `kontak.html` belum memiliki checkbox *explicit consent*; (3) `?action=chat` di `teknotama_api.php:554–695` mengirim pesan pengunjung ke cloud LLM lintas negara (Groq/Gemini/OpenRouter) tanpa *PII masking*. | `CFM-03` (Email kontak privasi/PPDP & masa retensi CRM; default aman: `admin@teknotama.com`) |
| **MAJ-07 [P1 High]** | **OPEN** | **Dilusi Brand B2B & Klaim ISO Tanpa Kualifikasi:** (1) Script `adsbygoogle.js` aktif di seluruh 10 halaman B2B; (2) Footer `index.html:1212` (& halaman lain) menulis `ISO 27001 & ISO 9001` tanpa nomor sertifikat / kualifikasi *"Mengacu Standar..."*. | **WAJIB tanya user dulu:** `CFM-01` (redaksi ISO) & `CFM-02` (cabut/pertahankan AdSense di 10 halaman B2B) |
| **MAJ-10 [P1 High]** | **OPEN** | **Supply-Chain Unpinned CDN:** Seluruh 11 file HTML root (10 halaman publik + `admin-testimoni.html`) memuat runtime `cdn.tailwindcss.com` (~400 KB JIT) dan `unpkg.com/lucide@latest` tanpa versi terkunci maupun atribut SRI (`integrity`). | Siap dieksekusi teknis langsung |
| **MIN-01 [P2 Minor]** | **OPEN** | **Cacat CRO & Hotlink Unsplash:** (1) `<section id="cta-tentang">` di `tentang.html:392–398` tidak memiliki tombol CTA; (2) 3 kartu studi kasus di `index.html:966, 985, 1004` masih hotlink ke `images.unsplash.com`. | Siap dieksekusi teknis langsung |
| **MIN-02 [P2 Minor]** | **OPEN** | **Paritas Bahasa Inggris (EN) & Raw LaTeX:** (1) Tabel hasil BOQ dinamis & pesan chatbot di `script.js:873–970` belum diterjemahkan saat mode EN aktif; (2) Fallback lokal `teknotama_local_technical_engine()` di `teknotama_api.php:719` mencetak teks mentah `$m^2$` (bukan `m²`). | Siap dieksekusi teknis langsung |
| **MIN-03 [P2 Minor]** | **OPEN** | **Hardening `.htaccess`, Artefak `/redesign/`, & Atomic Write:** (1) `.htaccess` root belum memasang `Options -Indexes`, HSTS, CSP kompatibel GTM, & blokir/redirect `/redesign/` (`redesign/index.html` masih menampilkan PT fiktif *NexusTech*; `js/jquery-1.11.0.min.js` ber-CVE XSS); (2) `teknotama_api.php?action=health` (baris 28) mengekspos detail status ke publik; (3) `teknotama_save_testimonials_store()` (`teknotama_api.php:1435`) belum memakai `teknotama_atomic_write_json()`. | Siap dieksekusi teknis langsung *(cek dulu apakah folder legacy `redesign/` & `js/` cukup diblokir `.htaccess` sesuai aturan Folder Legacy Terproteksi `AGENTS.md` §2.G!)* |
| **MIN-04 [P2 Minor]** | **OPEN** | **Aksesibilitas WCAG 2.2 AA & Konsistensi Footer:** (1) `#widget-help-search` (`index.html:1277`) & input chat belum memiliki `aria-label` dan `aria-live="polite"`; (2) tombol nav/FAQ memakai `focus:outline-none` tanpa `focus-visible:ring`; (3) grup input nonaktif kalkulator (`script.js:1010–1012`) hanya toggle `opacity-40` tanpa atribut `disabled` aktual pada field di dalamnya; (4) ke-6 halaman `jasa-*.html` memakai footer ringkas 2 baris (belum seragam dengan footer multi-kolom utama). | Siap dieksekusi teknis langsung |
| **MIN-10 [P2 Minor]** | **OPEN** | **Sinkronisasi `/ads.txt` Root:** Pada saat audit (`7ee4483` / 31 Des 2026) live server `117 B` memuat 2 publisher (`pub-3146007647541379` & `pub-2185327779136938`) sedangkan Git `58 B`; namun per inspeksi FTPS 2 Jan 2027 ukuran live terbaca `58 B` (1 publisher). | **Wajib konfirmasi ke user dulu** apakah publisher ke-2 (`pub-2185327779136938`) perlu dipulihkan ke Git & server live atau memang dicabut |
| **MIN-05 [P2 Minor]** | **HOLD** | **Pendaftaran Cross-Portal `/teknoresearch/` & `/teknotaxai/`:** Menambahkan `Sitemap:` di `robots.txt` root dan link `rel="nofollow"` di menu `Lainnya` 10 halaman utama. | **TAHAN** hingga AI Agent `/teknoresearch/` menutup `MAJ-03` dan `/teknotaxai/` membuka `seo_public_indexing = true` pasca-validasi BKP |

---

## 3. Spesifikasi Teknis Implementasi Langkah-demi-Langkah (Untuk AI Agent Zona A)

### Paket 1 — Kepatuhan UU PDP (`MAJ-04 [P0]`)
1. **Halaman `kebijakan-privasi.html` & `syarat-ketentuan.html`:**
   - Bangun dengan struktur header, navigasi bilingual (`i18n.js` `data-en` / `data-en-html`), sensor `/assets/tas/tas-client.js`, container `GTM-K8MSKHH7`, dan footer korporat yang konsisten 1:1 dengan `tentang.html` / `kontak.html`.
   - Muat klausul eksplisit sesuai UU No. 27 Tahun 2022 (UU PDP): dasar & tujuan pengumpulan data formulir survei B2B, penyimpanan terbatas di sistem CRM internal PT Teknotama, mekanisme penyamaran otomatis (*PII Masking*) & *zero-chat-retention* pada fitur asisten teknis AI lintas penyedia cloud, hak subjek data (akses, koreksi, penghapusan), serta kanal permohonan resmi ke kontak privasi perusahaan.
   - Ganti seluruh tautan semu `<a href="kontak.html">Kebijakan Privasi</a>` / `<a href="#kontak">Kebijakan Privasi</a>` di ke-10 halaman HTML publik menjadi `kebijakan-privasi.html` (dan tautkan `syarat-ketentuan.html` berdampingan).
2. **Explicit Consent pada `#contact-form` (`kontak.html` + `script.js` + `teknotama_api.php`):**
   - Tambahkan `<input type="checkbox" id="booking-privacy-consent" name="privacy_consent" value="1" required>` lengkap dengan `<label for="booking-privacy-consent">` bilingual yang menautkan `kebijakan-privasi.html`.
   - Validasi di `script.js` sebelum `fetch()` dan validasi wajib di `teknotama_api.php` (`?action=booking` menolak HTTP `422` bila `empty($payload['privacy_consent'])`).
3. **Server-Side PII Masking pada `?action=chat` (`teknotama_api.php` — Wajib Kompatibel PHP `7.2+`):**
   - Buat fungsi `teknotama_mask_pii_for_llm($text)` menggunakan `preg_replace` standar PHP 7.2 untuk menyensor:
     - Alamat email → `[EMAIL_DISAMARKAN]`
     - Nomor telepon / WhatsApp Indonesia (`+62` / `62` / `08...`, 9–15 digit, hati-hati jangan menyensor spesifikasi teknis seperti `Cat6A`, `24-Port`, `10G`, atau luas `250 m2`) → `[TELEPON_DISAMARKAN]`
     - Pola NIK / NPWP 15–16 digit → `[ID_PAJAK_DISAMARKAN]`
     - Public/Private IPv4 spesifik klien bila disertai kredensial → tetap izinkan CIDR contoh jaringan umum (`192.168.x.x`, `10.x.x.x`) agar diskusi VLAN/subnet B2B tidak rusak.
   - Terapkan `teknotama_mask_pii_for_llm()` pada `$userMessage` dan seluruh item `$history` **sebelum** dikirim ke `teknotama_call_groq()`, `teknotama_call_gemini()`, maupun `teknotama_call_openrouter()`.

### Paket 2 — Self-Hosted Tailwind & Lucide + Hardening Root (`MAJ-10 [P1]`, `MIN-03 [P2]`, `MIN-10 [P2]`)
1. **Kompilasi Tailwind CSS Lokal & Self-Host Lucide:**
   - Siapkan konfigurasi build Tailwind lokal (memindai `/*.html`, `/script.js`, `/i18n.js`, termasuk kelas dinamis JS di `safelist`) untuk menghasilkan `assets/css/tailwind-root.min.css`, dan salin `lucide.min.js` versi terkunci (dapat menyelaraskan versi UMD lokal seperti di `marketing/assets/vendor/lucide.min.js`) ke `assets/vendor/lucide.min.js`.
   - Ganti `<script src="https://cdn.tailwindcss.com"></script>` + blok inline `tailwind.config` serta `<script src="https://unpkg.com/lucide@latest"></script>` di seluruh **11 file HTML root** menjadi referensi lokal ber-cache-buster `?v=YYYYMMDD`.
2. **Hardening `.htaccess` Root (Tanpa Menghapus Folder Legacy Fisik):**
   - Sesuai `AGENTS.md` §2.G (*"Jangan menghapus atau mengubah nama file di `img/`, `icons/`, `css/`, `js/`, `fonts/`, `redesign/`, `teknotama.com/` tanpa persetujuan eksplisit"*), **jangan menghapus** folder `redesign/` atau `js/jquery-1.11.0.min.js` dari disk tanpa izin; cukup **blokir akses HTTP `403` atau redirect `301`** di `.htaccess` (`RewriteRule ^redesign(?:/|$) https://teknotama.com/ [L,R=301]` dan blokir akses langsung ke `js/jquery-1.11.0.min.js` bila tidak dipakai halaman aktif mana pun).
   - Tambahkan `Options -Indexes` dan header `Strict-Transport-Security "max-age=31536000"` (`env=HTTPS`) di `.htaccess` root. Bila memasang `Content-Security-Policy`, uji ketat agar `GTM-K8MSKHH7`, Google Analytics, font, dan `tas-client.js` (+ AdSense bila aktif) tidak terblokir!
3. **Perbaikan `teknotama_api.php` & `ads.txt`:**
   - Pada `?action=health` (`teknotama_api.php:28`): hanya kembalikan `array('ok' => true, 'status' => 'healthy')` untuk pemanggil tanpa header `X-Admin-Key` valid; rincian daftar provider AI hanya dikembalikan jika `X-Admin-Key` cocok dengan `cms_admin_key`.
   - Pada `teknotama_save_testimonials_store()` (`teknotama_api.php:1435`): gunakan `teknotama_atomic_write_json($lockFile, $file, array_values($items))`.
   - Pada `ads.txt` root: sinkronkan isi file Git dengan kedua baris publisher live (`pub-3146007647541379` & `pub-2185327779136938`, verifikasi format `DIRECT, f08c47fec0942fa0`).

### Paket 3 — Brand B2B, Bilingual EN, CRO, & WCAG 2.2 AA (`MAJ-07 [P1]`, `MIN-01..04 [P2]`)
1. **Brand B2B (`MAJ-07` — Eksekusi Sesuai Keputusan `CFM-01` & `CFM-02`):**
   - Ubah teks `ISO 27001 & ISO 9001` menjadi *"Mengacu Standar ISO/IEC 27001 & ISO 9001"* (`data-en="Aligned with ISO/IEC 27001 & ISO 9001 Standards"`), kecuali manajemen menyerahkan nomor registrasi sertifikat aktif.
   - Eksekusi pencabutan `adsbygoogle.js` dari 10 halaman B2B apabila disetujui pada `CFM-02`.
2. **CRO, Aset Lokal, & Bilingual (`MIN-01`, `MIN-02`):**
   - Tambahkan tombol CTA menuju `kontak.html` di `#cta-tentang` (`tentang.html:392–398`).
   - Ganti 3 URL `images.unsplash.com` di `index.html:966, 985, 1004` dengan gambar WebP lokal di `assets/`.
   - Ganti `$m^2$` di `teknotama_api.php:719` menjadi `m²`, dan tambahkan kamus ID/EN berdasarkan state bahasa aktif (`localStorage.getItem('teknotama_lang')` / `document.documentElement.lang`) pada renderer tabel BOQ & UI chatbot di `script.js`.
3. **WCAG 2.2 AA & Penyeragaman Footer 6 `jasa-*.html` (`MIN-04`):**
   - Pasang `aria-label` pada `#widget-help-search` dan input chat, serta `aria-live="polite"` pada kontainer balasan chat & ringkasan hasil BOQ.
   - Ganti `focus:outline-none` tanpa pengganti menjadi `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#d9141d]`.
   - Di `script.js:1010–1012`, saat `!calcState.enableCctv` atau `!calcState.enableServer`, iterasi seluruh `input, select, button` di dalam grup tersebut untuk men-set `el.disabled = true/false` selain `opacity-40`.
   - Seragamkan `<footer>` pada ke-6 halaman `jasa-*.html` agar memakai footer multi-kolom korporat yang sama dengan `index.html` / `tentang.html` (termasuk link `Lainnya` & `kebijakan-privasi.html`).

---

## 4. Gate Verifikasi Wajib Sebelum Serah Terima / Deploy Zona A

1. `php -l teknotama_api.php` lulus `0` error, **plus** audit AST/regex memastikan `0` fungsi eksklusif PHP `7.3+` / `8.x`.
2. `node --check script.js` dan `node --check i18n.js` lulus `0` error.
3. Inspeksi seluruh 10 halaman publik + `admin-testimoni.html` pada 5 viewport wajib (`360x640`, `400x738`, `768x1024`, `1024x768`, `1440x900`): `0` *horizontal overflow*, `0` console error, `0` request ke `cdn.tailwindcss.com` / `unpkg.com` / `images.unsplash.com`, dan paritas 1:1 menu Desktop vs `#mobile-menu`.
4. Serahkan **Deployment Manifest** Zona A ke Ops Agent dengan mencantumkan eksplisit `[EXCLUDED_FILES]`: `*.md`, `teknotama_secrets.php`, `testimonials_data.json`.
