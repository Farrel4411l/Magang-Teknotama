# TeknoTax AI (`https://teknotama.com/teknotaxai/`)

Subfolder layanan baru **PT Teknotama Prakarsa Mulia** untuk asisten & portal **AI Spesialis Perpajakan Indonesia** pada alamat `https://teknotama.com/teknotaxai/` (`/public_html/teknotaxai/`).

> **Wajib Dibaca AI Developer Agent Sebelum Mulai Ngoding:**
> Baca lengkap **[AGENTS.md](./AGENTS.md)** dan aturan induk **[../AGENTS.md](../AGENTS.md)** untuk memahami:
> 1. Profil riil server (**cPanel / CloudLinux EL8 `baciro.idweb.host` + LiteSpeed `lsapi V8.4` + PHP `8.3.37` `ea-php83`**; awas CLI lokal PHP `8.5.5`).
> 2. Stack yang didukung (Frontend Static Build + AI Gateway PHP `8.3.37` / SQLite3) & limitasi keras (**tidak bisa Node/Python/Vector-DB daemon & tidak auto-deploy dari Git `main`**).
> 3. Aturan khusus AI Pajak (proteksi API key server-side, rate limit, PII masking NPWP/NIK, disclaimer perpajakan Indonesia wajib, `GTM-K8MSKHH7`, SEO publik `index, follow`) & format **Deployment Manifest** untuk Ops Agent.

## Struktur Starter Saat Ini
- `.htaccess` — Proteksi `Options -Indexes`, blokir HTTP `403` untuk `config/`, `data/`, `includes/`, `secrets/`, `views/`, `src/`, `scripts/`, `tests/`, `node_modules/`, serta file `*.md`/`*.log`/`*.sqlite*`/secrets; mengunci handler **`ea-php83`** (`PHP 8.3.37`).
- `.gitignore` — Mengabaikan `.env*`, `data/`, `sessions/`, `uploads/`, `config/*secrets*.php`, `*.sqlite3*`, `node_modules/`, dan `*.log`.
- `AGENTS.md` — Kontrak teknis server, kapabilitas, limitasi, keamanan AI pajak, dan SOP AI Agent Developer.
- `README.md` — Ringkasan folder & indeks dokumentasi.
