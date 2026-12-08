# TeknoTools (`https://teknotama.com/teknotools/`)

Subfolder layanan baru untuk **PT Teknotama Prakarsa Mulia** pada alamat `https://teknotama.com/teknotools/` (`/public_html/teknotools/`).

> **Wajib Dibaca AI Developer Agent Sebelum Mulai Ngoding:**
> Silakan baca lengkap **[AGENTS.md](./AGENTS.md)** dan panduan induk **[../AGENTS.md](../AGENTS.md)** untuk memahami:
> 1. Spesifikasi riil server (**Shared Hosting cPanel / CloudLinux EL8 + LiteSpeed `lsapi V8.4` + PHP `8.3.37` `ea-php83`**).
> 2. Stack yang didukung (Static HTML/JS, Static Export SPA/Next.js/Vite, atau PHP 8.3 + JSON/SQLite/MySQL) beserta limitasi keras (**tidak bisa Node/Python/Docker daemon di server live & tidak auto-deploy dari Git `main`**).
> 3. Hal wajib sebelum membangun (klarifikasi Publik vs Internal/SEO, proteksi rahasia & data live, cache-buster CSS/JS, serta format handoff **Deployment Manifest** ke Ops Agent).

## Struktur Starter Saat Ini
- `.htaccess` — Proteksi `Options -Indexes`, blokir HTTP `403` untuk `config/`, `data/`, `includes/`, `secrets/`, file `*.md`/`*.log`/`*.sqlite*`/config/secret, serta penguncian handler **`ea-php83`** (`PHP 8.3.37`).
- `.gitignore` — Mencegah `.env`, `data/`, `sessions/`, `uploads/`, `config/*.php` rahasia, `node_modules/`, dan database lokal masuk ke Git.
- `AGENTS.md` — Kontrak teknis lengkap server, kapabilitas, limitasi, dan SOP AI Agent Developer.
- `README.md` — Ringkasan folder & indeks dokumentasi.
