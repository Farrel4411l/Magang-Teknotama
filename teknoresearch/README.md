# TeknoResearch (`https://teknotama.com/teknoresearch/`)

Subfolder layanan baru **PT Teknotama Prakarsa Mulia** untuk mempublikasikan hasil riset, kajian teknis, dan penelitian perusahaan pada alamat `https://teknotama.com/teknoresearch/` (`/public_html/teknoresearch/`).

> **Wajib Dibaca AI Developer Agent Sebelum Mulai Ngoding:**
> Baca lengkap **[AGENTS.md](./AGENTS.md)** dan aturan induk **[../AGENTS.md](../AGENTS.md)** untuk memahami:
> 1. Profil riil server (**cPanel / CloudLinux EL8 `baciro.idweb.host` + LiteSpeed `lsapi V8.4` + PHP `8.3.37` `ea-php83`**; awas CLI lokal PHP `8.5.5`).
> 2. Stack yang didukung (Static Export / PHP `8.3.37` + SQLite3/JSON) & limitasi keras (**tidak bisa Node/Python/Docker daemon & tidak auto-deploy dari Git `main`**).
> 3. Standar SEO publik (`index, follow`), `GTM-K8MSKHH7`, proteksi file sensitif, dan format handoff **Deployment Manifest** ke Ops Agent.

## Struktur Starter Saat Ini
- `.htaccess` — Proteksi `Options -Indexes`, blokir HTTP `403` untuk `config/`, `data/`, `includes/`, `secrets/`, `views/`, `src/`, `scripts/`, `tests/`, `node_modules/`, serta file `*.md`/`*.log`/`*.sqlite*`/secrets; mengunci handler **`ea-php83`** (`PHP 8.3.37`).
- `.gitignore` — Mengabaikan `.env*`, `data/`, `sessions/`, `uploads/`, `config/*secrets*.php`, `*.sqlite3*`, `node_modules/`, dan `*.log`.
- `AGENTS.md` — Kontrak teknis server, kapabilitas, limitasi, dan SOP AI Agent Developer.
- `README.md` — Ringkasan folder & indeks dokumentasi.
