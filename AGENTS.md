# AGENTS.md — Aturan Kerja Tim & AI Agent (`teknotama.com`)

Dokumen ini adalah panduan wajib bagi seluruh **Developer, Ops Agent, QC Agent, dan AI Coding Assistant** yang bekerja di repository `Magang-Teknotama`.

---

## 1. ATURAN PRODUCTION & DEPLOYMENT (WAJIB DIPATUHI)

- **Lingkungan Server Live:** cPanel / LiteSpeed dengan **PHP 8.3.37 (`ea-php83`)** (telah diperbarui dari `ea-php72` oleh tim DevOps).
  - Tetap tulis kode PHP yang bersih, bebas *deprecation warning* PHP 8.3, dan selalu cek dengan `php -l` sebelum commit/upload.
- **Mekanisme Deploy:**
  - Branch `main` **TIDAK** otomatis deploy ke `/public_html/` untuk Company Profile dan `/marketing/`. Deploy dilakukan lewat FileZilla atau Ops Agent.
  - Pengecualian: folder `/games/` disinkronkan otomatis harian ke `main` oleh GitHub Actions (`.github/workflows/sync-games.yml`) dari repo `ImmanuelValentino/Teknogames`.

### PERINGATAN KERAS: FILE & DATA LIVE YANG DILARANG DITIMPA / DIHAPUS SAAT UPLOAD
Saat mengunggah pembaruan via FileZilla atau Ops Agent ke `/public_html/`, **DILARANG MENIMPA atau MENGHAPUS**:
1. **`/public_html/teknotama_secrets.php`** (berisi API key AI & `cms_admin_key` — tidak ada di Git).
2. **`/public_html/testimonials_data.json`** (data ulasan klien asli).
3. **`/public_html/marketing/data/`** (seluruh file JSON live: `users.json`, `leads.json`, `trash.json`, `password_resets.json`, `pricing.json`, `outbound.json`, `research_accounts.json`, `rss_feeds.json`, `market_signals.json`, `funnel_traffic.json`, `integrations.json`, `outbound_quota.json`, `system_logs.json`, `ratelimit/`, `sessions/`, serta **`uploads/`** berisi foto/PDF BAST/video dokumentasi lapangan!) — **menimpa folder ini akan menghapus akun login admin, data CRM, dan seluruh dokumentasi proyek production!**
4. **`/public_html/marketing/config/portal_config.php`** (bila dibuat manual di server).

---

## 2. PEMBAGIAN ZONA & BATASAN ARSITEKTUR

### A. Root Company Profile (`/` — B2B Public Site)
- Halaman aktif: `index.html`, `tentang.html`, `kontak.html`, `kalkulator-boq-it.html`, dan 6 halaman layanan `jasa-*.html`.
- **Integrasi Wajib Dipertahankan:** GTM **`GTM-K8MSKHH7`**, dual Google Search Console verification, AdSense `ca-pub-3146007647541379`, dan kanonik non-`www` HTTPS (`.htaccess`).
- **Kebijakan Konten B2B:** Kalkulator & AI publik (`kalkulator-boq-it.html`, `script.js`, `teknotama_api.php?action=chat`) **dilarang menampilkan nominal harga Rupiah** (hanya BOQ teknis).
- **Sinkronisasi CRM:** Form survei di `kontak.html` mengirim ke `teknotama_api.php?action=booking` yang otomatis meneruskan lead baru ke `/marketing/data/leads.json` (non-blocking, skip honeypot).
- **CMS Admin Testimoni:** `admin-testimoni.html` berstatus `noindex, nofollow, noarchive` — **dilarang** menautkannya dari navbar atau footer publik.

### B. Sub-Portal Internal (`/marketing/` — Tekno AI Marketing)
- Portal internal B2B RevOps, AI Account Researcher, RSS Market Radar, Outbound Console (HITL), Master Harga Internal, Case Study AI, & Marketing Funnel Analytics.
- **Keamanan & SEO:**
  - Wajib tetap `noindex, nofollow, noarchive` (`<meta>`, `X-Robots-Tag`, `marketing/robots.txt`) dan diwajibkan login (BCRYPT + CSRF + `HttpOnly; SameSite=Strict`).
  - Memakai property GTM terpisah **`GTM-NK99NBN3`** (jangan campurkan dengan `GTM-K8MSKHH7`).
  - Backend membaca AI key dari `teknotama_secrets.php` secara server-side, menerapkan **PII Masking** sebelum ke LLM free-tier, serta **proteksi SSRF** untuk crawl website & RSS.
  - Subfolder `config/`, `data/`, `includes/`, `gas/` wajib tetap HTTP `403` via `.htaccess`.
- **Dokumentasi Wajib Diperbarui:** Baca & perbarui [marketing/README.md](marketing/README.md), [marketing/IMPLEMENTATION_PLAN.md](marketing/IMPLEMENTATION_PLAN.md) (rencana & ADR *thought process*), dan [marketing/LOGS.md](marketing/LOGS.md) (log rilis, QA & troubleshooting) setiap kali ada perubahan fitur atau keputusan arsitektur.

### C. Portal TeknoGame (`/games/`)
- Dikelola oleh tim developer game (`ImmanuelValentino/Teknogames`) via `.github/workflows/sync-games.yml`.
- **Jangan edit isi `games/` secara manual** di repo ini agar tidak konflik dengan sinkronisasi CI.
- **Cross-Portal Link & Isolasi SEO B2B:**
  - Navigasi desktop (`Lainnya`), `#mobile-menu`, dan footer `Lainnya` di halaman Company Profile menautkan ke `/games/?ref=teknotamacom` menggunakan `rel="nofollow"` agar sinyal referral GA4 (`?ref=teknotamacom` vs Google Search) terbaca jelas tanpa mencampur otoritas kata kunci B2B utama.
  - `sitemap.xml` root tetap hanya berisi URL Company Profile B2B murni (tanpa mencampur URL `/games/`), sementara `/games/` dibiarkan terindeks terpisah untuk pencarian TeknoGame (tanpa dipaksa `noindex` di `.htaccess` root).

### D. Folder Legacy Terproteksi
- Jangan menghapus atau mengubah nama file di `img/`, `icons/`, `css/`, `js/`, `fonts/`, `redesign/`, `teknotama.com/` tanpa persetujuan eksplisit.

---

## 3. CHECKLIST WAJIB SEBELUM `git push` / RILIS
1. Jalankan `php -l` pada setiap file `.php` yang diubah dan pastikan bebas error/warning pada PHP 8.3 (`ea-php83`).
2. Pastikan **tidak ada** file rahasia (`teknotama_secrets.php`, `marketing/config/portal_config.php`, `marketing/data/*.json`, `marketing/data/uploads/*`) yang masuk ke `git status` atau `git diff --cached`.
3. Untuk perubahan UI publik, wajib verifikasi **lintas ukuran layar & perangkat** (`360x640`, `400x738`, `768x1024`, `1024x768`, dan `1440x900`) tanpa *horizontal overflow*, tanpa elemen bertumpuk/terpotong (termasuk widget melayang vs CTA hero/footer & tinggi `100dvh`), tanpa *console error* lokal, serta **paritas 1:1 seluruh menu & fitur** antara navigasi Desktop, dropdown sentuh (`hover: none`), dan `#mobile-menu` (termasuk `Layanan IT`, `Lainnya`, dan `Tekno AI & WhatsApp CS`).
4. Untuk deploy ke `/public_html/marketing/`, selalu kecualikan `marketing/data/` dan `marketing/config/portal_config.php`.
