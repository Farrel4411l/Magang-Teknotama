# Tool Builder Manifest & Panduan Pembuatan Tool Baru (`TeknoTools`)

> **Ditujukan untuk:** Developer Tim Magang & AI Coding Agent Pembuat Tool Baru  
> **Lokasi Proyek:** `C:\Users\Farrel\Documents\magangteknotama\teknotools\` (branch `main`)  
> **Alamat Produksi:** `https://teknotama.com/teknotools/`  
> **Dokumen Terkait:** [AGENTS.md](./AGENTS.md) &bull; [IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md) &bull; [GITHUB_INTAKE_SOP.md](./GITHUB_INTAKE_SOP.md) &bull; [README.md](./README.md) &bull; [../AGENTS.md](../AGENTS.md)

Dokumen ini adalah **kontrak resmi (*Single Source of Truth*)** untuk membuat dan mengintegrasikan tool baru (Tool #8, #9, dst.) ke dalam **TeknoTools**. Core Shell bilingual (`/id/` dan `/en/`), routing `.htaccess`, engine SEO JSON-LD, Global Search (`Ctrl+K`), Pin/Favorit, *Recent Tools*, *Workflow Chaining*, dan *AdSlot* sudah tersedia—pembuat tool cukup mengisi modul tool-nya secara terisolasi.

---

## 1. Aturan Mutlak & Batas Wilayah Kerja

### A. File yang Boleh Dibuat / Diubah oleh Pembuat Tool
1. **`teknotools/config/tools.php`** — Daftarkan 1 entri metadata baru pada array tool.
2. **`teknotools/config/content/<tool-id>.php`** — Tulis konten editorial unik & FAQ bilingual (`id` & `en`).
3. **`teknotools/views/tools/<tool-id>.php`** — Markup HTML/Tailwind untuk area kerja interaktif tool.
4. **`teknotools/assets/js/tools/<tool-id>.js`** — Logika Vanilla ES6 JS sisi-klien yang terisolasi.
5. **`teknotools/assets/vendor/<lib>.min.js`** *(opsional)* — Library JS pihak ketiga **wajib self-hosted** (tanpa CDN runtime eksternal & tanpa komentar `//# sourceMappingURL=...`).
6. **`teknotools/assets/css/app.min.css`** & **`teknotools/sitemap.xml`** — Dihasilkan otomatis via `npm run build:css` dan `php scripts/build-sitemap.php`.
7. **`teknotools/LOGS.md`** & **`teknotools/README.md`** — Catat rilis dan hasil pengujian tool baru.

### B. Zona Terlarang (Jangan Sentuh Tanpa Persetujuan Lead Developer)
- **DILARANG** mengubah `teknotools/.htaccess`, `router.php`, `index.php`, `404.php`, `includes/*` *(kecuali menambah ikon SVG di `helpers.php`)*, `views/layouts/*`, `views/pages/*`, maupun `teknotools/data/*`.
- **DILARANG** menyentuh Company Profile root (`*.html`, `robots.txt`, `sitemap.xml` B2B, `ads.txt`, `teknotama_secrets.php`), `/marketing/`, `/games/`, maupun `/ai/`.
- **DILARANG** menaruh API key, password, atau secret di JavaScript frontend.
- **DILARANG** memanggil runtime Node.js/Python/Docker/WebSocket di server produksi (shared hosting cPanel/LiteSpeed). Prioritaskan **100% client-side** (`HTML5 Canvas`, `Web Crypto`, `File/Blob API`, atau library JS self-hosted).

### C. Disiplin Kode & Kebijakan Bisnis
- **PHP 8.3-Strict:** Mesin lokal memakai PHP `8.5.5`, sedangkan server produksi memakai **PHP `8.3.37` (`ea-php83`)**. Dilarang memakai fitur khusus PHP 8.4/8.5 (`array_find`, `array_any`, `array_all`, `mb_ucfirst`, `mb_trim`, *property hooks*, *asymmetric visibility*, atau operator pipe `|>`).
- **Positioning Utama:** *"100% Tanpa Upload Server & Tanpa Batas Harian (Zero-Limit Privacy-First)"* — tanpa kuota harian, tanpa login, dan tanpa watermark.
- **Anti-Kanibalisasi & Netralitas:** Dilarang menduplikasi keyword `kalkulator-boq-it.html`, dilarang meng-hardcode harga/nama layanan PT Teknotama pada tool bisnis generik, dan dilarang memakai emoji di UI/teks tool.

---

## 2. Resep 5 Langkah Menambah 1 Tool Baru

### Langkah 1 — Daftarkan Entri di `config/tools.php`

- **Kategori Resmi (`config/categories.php`):**
  `'image-media'` | `'pdf-documents'` | `'marketing-qr'` | `'developer-text'` | `'security-network'`
  *(Jangan membuat halaman kategori kosong—kategori baru hanya ditambahkan bila minimal ada 1 tool `status => 'active'` di dalamnya.)*
- **Ikon Tersedia di `tkt_icon()` (`includes/helpers.php`):**
  `'image'`, `'file-text'`, `'qr-code'`, `'braces'`, `'key-round'`, `'globe-lock'`, `'receipt'`, `'shield-check'`, `'lock'`, `'search'`, `'bookmark'`, `'check'`, `'copy'`, `'download'`, `'upload'`, `'arrow-right'`, `'zap'`, `'sparkles'`, `'sliders'`, `'clock'`, `'globe'`, `'mail'`, `'info'`.
  *(Jika butuh ikon baru, tambahkan definisi `<svg>` path-nya ke `includes/helpers.php` dan sebutkan di Handoff Report.)*
- **Contoh Entri:**
  ```php
  'base64-url-encoder' => [
      'id'              => 'base64-url-encoder',
      'category'        => 'developer-text',
      'status'          => 'active',
      'featured'        => false,
      'icon'            => 'braces',
      'execution_mode'  => 'client',
      'slugs'           => [
          'id' => 'encode-decode-base64-url',
          'en' => 'base64-url-encoder-decoder',
      ],
      'schema_category' => 'DeveloperApplication',
      'js_module'       => 'assets/js/tools/base64-url-encoder.js',
      'vendor_scripts'  => [],
      'view_partial'    => 'views/tools/base64-url-encoder.php',
      'related_tools'   => ['json-formatter', 'password-hash-generator', 'qr-whatsapp-generator'],
      'workflow_next'   => [
          [
              'tool_id' => 'json-formatter',
              'label'   => [
                  'id' => 'Format payload JSON hasil decode Base64 Anda',
                  'en' => 'Format the decoded JSON payload cleanly',
              ],
          ],
      ],
      'cta_teknotama'   => null,
      'date_published'  => '2026-12-09',
      'date_modified'   => '2026-12-09',
      'card'            => [
          'id' => [
              'name'     => 'Base64 & URL Encoder',
              'tagline'  => 'Encode dan decode teks, file, serta URL UTF-8 langsung di browser.',
              'keywords' => ['base64 encoder', 'base64 decoder', 'url encode', 'decode base64'],
          ],
          'en' => [
              'name'     => 'Base64 & URL Encoder',
              'tagline'  => 'Encode and decode UTF-8 text, files, and URLs locally in browser.',
              'keywords' => ['base64 encoder', 'base64 decoder', 'url encoder', 'url decoder'],
          ],
      ],
  ],
  ```

### Langkah 2 — Buat `config/content/<tool-id>.php` (Bilingual `id` & `en`)

Perhatikan kontrak ketat berikut (divalidasi otomatis oleh `scripts/audit-seo.php`):
- **`seo_title`:** Maksimal **60 karakter** (sudah termasuk ` | TeknoTools`).
- **`seo_description`:** Wajib **120–158 karakter**, unik per bahasa.
- **`h1`:** Gunakan `&` biasa (**JANGAN** tulis `&amp;` karena `tool_shell.php` sudah menjalankan `tkt_e()`!).
- **`how_it_works`:** Tepat **3 langkah** (`title` & `body`).
- **`privacy_note`:** Penjelasan teknis spesifik tentang cara data diproses di tool ini.
- **`use_cases`:** Minimal **2 studi kasus nyata**.
- **`faqs`:** Wajib **3–5 item unik** (`q` & `a`), dilarang copy-paste template antar tool. Array ini otomatis dirender ke HTML accordion dan JSON-LD `FAQPage` 1:1.

### Langkah 3 — Buat `views/tools/<tool-id>.php`

Markup ini otomatis masuk ke dalam `<section id="tkt-workbench" class="tkt-card p-5 sm:p-7">`.
- Gunakan kelas komponen yang sudah ada di `src/css/input.css` (otomatis mendukung Light & Dark mode):
  `.tkt-card`, `.tkt-input`, `.tkt-btn-primary`, `.tkt-btn-secondary`, `.tkt-range`, `.tkt-dropzone`.
- Selalu escape string PHP dengan `tkt_e(...)`, gunakan `tkt_icon('nama', 'w-4 h-4')`, jaga tinggi tombol aksi minimal `44px`, dan pastikan nol *horizontal overflow* di layar `360px`.

### Langkah 4 — Buat `assets/js/tools/<tool-id>.js`

- Bungkus dalam IIFE strict: `(function () { 'use strict'; ... })();`
- Baca bahasa aktif via `(window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id'`
- **Anti-XSS:** Render teks atau nama file input user **hanya** menggunakan `.textContent` / `document.createElement` — **dilarang** memakai `innerHTML` dengan data user.
- Manfaatkan helper global dari `assets/js/core.js`:
  - `window.TktUI.toast(message, isError)`
  - `window.TktUI.copyText(text, optionalSuccessMessage)`
  - `window.TktUI.formatBytes(bytes)`
- Wajib kirim event analitik `GTM-K8MSKHH7`:
  - `window.TktAnalytics.track('tool_calculate', { ... })`
  - `window.TktAnalytics.track('tool_export', { format: '...' })`
  *(Event `tool_open` sudah otomatis dicatat oleh `core.js`.)*

### Langkah 5 — Kompilasi CSS & Regenerasi Sitemap

Jalankan dari `C:\Users\Farrel\Documents\magangteknotama\teknotools\`:
```powershell
npm run build:css
php scripts/build-sitemap.php
```

---

## 3. Gate QA Wajib & Format Handoff

Sebelum melaporkan selesai (atau mengajukan PR), wajib lulus **100%**:
```powershell
# 1. Lint PHP seluruh file
Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '\\node_modules\\' } | ForEach-Object { php -l $_.FullName }

# 2. Scanner PHP 8.3-strict (nol sintaks PHP 8.4/8.5)
php scripts/check-php83-compat.php

# 3. Validasi sintaks JS
node --check assets/js/tools/<tool-id>.js

# 4. Audit SEO & JSON-LD otomatis
php -d extension_dir="C:\php-8.5.5-Win32-vs17-x64\ext" -d extension=pdo_sqlite -d extension=sqlite3 -d extension=intl -d extension=gd scripts/audit-seo.php

# 5. Uji E2E Headless Chrome lintas viewport (360x640, 768x1024, 1440x900)
node tests/e2e/run_e2e.mjs
```

### Format Laporan Serah Terima (`Tool Handoff Report`)

```tool-handoff
[TOOL_ID]: <tool-id>
[STATUS]: READY_FOR_REVIEW
[URLS]:
  - ID: https://teknotama.com/teknotools/id/<slug-id>/
  - EN: https://teknotama.com/teknotools/en/<slug-en>/
[EXECUTION_MODE]: client (0 server upload) | hybrid_api
[FILES_CHANGED_OR_ADDED]:
  - ADDED  | teknotools/config/content/<tool-id>.php     | <size> B
  - ADDED  | teknotools/views/tools/<tool-id>.php        | <size> B
  - ADDED  | teknotools/assets/js/tools/<tool-id>.js     | <size> B
  - ADDED  | teknotools/assets/vendor/<lib>.min.js       | <size> B
  - UPDATE | teknotools/config/tools.php                 | <size> B
  - UPDATE | teknotools/assets/css/app.min.css           | <size> B
  - UPDATE | teknotools/sitemap.xml                      | <size> B
[QA_RESULTS]:
  - php -l & check-php83-compat.php : <PASS/FAIL>
  - node --check                    : <PASS/FAIL>
  - scripts/audit-seo.php           : <PASS/FAIL>
  - Viewport 360x640 / 768x1024 / 1440x900 & Functional Test : <PASS/FAIL>
[NOTES_FOR_LEAD_DEV]: <Lisensi vendor baru, penambahan ikon tkt_icon(), atau catatan rilis>
```

> **Catatan Jika Menyerahkan via Link GitHub Terpisah:** Pastikan repo mengikuti ketentuan di **[GITHUB_INTAKE_SOP.md](./GITHUB_INTAKE_SOP.md)** (tanpa backend Node/Python, tanpa CDN tracker, bebas XSS/secret, dan kompatibel *client-side*).
