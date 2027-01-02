# AGENTS.md — Panduan Kerja & Spesifikasi Server untuk AI Agent Developer (`/marketing/`)

> **Lokasi Proyek:** `C:\Users\Farrel\Documents\magangteknotama\marketing\` (branch `main`)
> **Alamat Production Target:** `https://teknotama.com/marketing/` (direktori server: `/public_html/marketing/`)
> **Tujuan Layanan:** Portal internal B2B RevOps, CRM, Active Prospector, Outbound HITL, Unified Analytics Hub (`TeknoAnalyticSystem` + GA4/GSC), & Multi-Portal SEO CMS milik **PT Teknotama Prakarsa Mulia** (`noindex, nofollow, noarchive` wajib login).
> **Panduan Induk Repo:** Baca juga [`../AGENTS.md`](../AGENTS.md) untuk aturan lintas-zona `teknotama.com`.

---

## 1. Spesifikasi Server Production & Batasan Runtime (`/marketing/`)

- **Hosting & Web Server:** Shared Hosting cPanel CloudLinux EL8 (`baciro.idweb.host`) + **LiteSpeed (`lsapi V8.4`, HTTP/3)** — **TIDAK ADA** daemon Node.js/Python/Docker/Redis persisten; tidak ada auto-deploy dari `git push main` (rilis wajib lewat **Deployment Manifest** ke Ops Agent).
- **Target PHP Runtime:** **PHP `8.3.37` (`ea-php83`)** yang dikunci eksplisit di `marketing/.htaccess`. *(Perhatian: CLI lokal Windows menjalankan PHP `8.5.5` — **DILARANG** memakai fungsi/sintaks khusus PHP `8.4`/`8.5`; selalu jalankan `php -l` pada seluruh file `.php` sebelum commit).*
- **Keamanan, Privasi & Isolasi SEO Internal (WAJIB DIPERTAHANKAN):**
  1. Wajib tetap **`noindex, nofollow, noarchive`** 3 lapis (`<meta name="robots">`, header HTTP `X-Robots-Tag` di `marketing/.htaccess`, dan `marketing/robots.txt`).
  2. Wajib menggunakan property GTM terpisah **`GTM-NK99NBN3`** (**DILARANG** mencampur `GTM-K8MSKHH7` milik portal publik).
  3. Wajib mempertahankan `Content-Security-Policy` ketat tanpa inline JS (`script-src 'self' ...`), aset Tailwind & Lucide *self-hosted* (`assets/tailwind.min.css`, `assets/vendor/lucide.min.js`), otentikasi BCRYPT + dummy-hash + CSRF 256-bit + sesi terisolasi `data/sessions/` (`HttpOnly; SameSite=Strict`), enkripsi rahasia `AES-256-GCM` (`v2:` menggunakan `data/.app_key`), 2D RBAC (`Role × Property Scopes`), proteksi SSRF biner IPv4/IPv6/NAT64 + IP pinning (`CURLOPT_RESOLVE`), serta *PII Masking* & `<untrusted_data>` sebelum memanggil LLM.
  4. Subfolder `config/`, `data/`, `includes/`, `gas/`, dan seluruh file `*.md` / `*.json` / `*.sqlite*` wajib tetap HTTP `403` via `marketing/.htaccess`.

---

## 2. PERINGATAN KERAS: DATA PRODUKSI YANG DILARANG DITIMPA / DI-COMMIT

- **DILARANG KERAS** menambahkan ke Git atau menyertakan ke Deployment Manifest:
  - Seluruh isi **`marketing/data/`** (`users.json`, `leads.json`, `trash.json`, `integrations.json`, `pricing.json`, `outbound.json`, `research_accounts.json`, `ignored_companies.json`, `rss_feeds.json`, `market_signals.json`, `system_logs.json`, `analytics_hub.sqlite3*`, `.app_key`, `.locks/`, `sessions/`, `tas_buffer/`, `seo_compiled/`, `seo_backups/`, dan **`uploads/`** dokumentasi BAST lapangan).
  - **`marketing/config/portal_config.php`** serta **`/public_html/teknotama_secrets.php`**.
- **Isolasi Zona:** Kerjakan perubahan kode di dalam `marketing/` (dan `/assets/tas/` hanya bila menyentuh sensor `TeknoAnalyticSystem`). **DILARANG** mengedit `/games/` (dikelola tim developer game eksternal) atau mengubah sub-portal lain tanpa instruksi eksplisit user.
- **Cache-Buster Aset Statis:** Karena root `.htaccess` meng-cache `.css`/`.js` selama `7 days`, setiap modifikasi pada `assets/*.js` atau `assets/*.css` **wajib** menaikkan parameter `?v=YYYYMMDD...` di `index.php` / `login.php`.

---

## 3. Dokumentasi Wajib & Backlog Remediasi Audit IEEE 1028

Setiap perubahan fitur, hotfix keamanan, atau keputusan arsitektur di `/marketing/` **wajib** dicatat pada:
1. **[IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md)** — Blueprint arsitektur, ADR, serta **Bagian 14: Backlog Remediasi Audit IEEE 1028 (`MAJ-01 [P0]`, `MAJ-07 [P1]`, `MIN-06 [P2]`, `MIN-07 [P2]`)**.
2. **[README.md](./README.md)** — Ringkasan kapabilitas aktif & panduan operasional/deployment.
3. **[LOGS.md](./LOGS.md)** — Catatan rilis kronologis & bukti hasil pengujian (`php -l`, `node --check`, test suite `tests/`).
4. **[SECURITY.md](./SECURITY.md)** & **[DESIGN.md](./DESIGN.md)** *(bila menyentuh kontrol keamanan atau tata letak UI)*.
