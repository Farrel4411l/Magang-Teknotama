# TEKNOGAME DEVELOPMENT & SEO/ADSENSE UPGRADE GUIDE

> **Status Dokumen:** Blueprint Final & Rekaman Implementasi PR `v3.19.0` (`feat/seo-adsense-sports-upgrade`)  
> **Tanggal Disusun:** 2026-12-08 (Diperbarui pasca sinkronisasi baseline `Teknogames@v3.18.0`)  
> **Target Repositori Upstream:** `https://github.com/ImmanuelValentino/Teknogames` (via Branch & Pull Request)  
> **Target Repositori Integrasi & Production:** `Farrel4411l/Magang-Teknotama` (`/games/` via `.github/workflows/sync-games.yml` → `/public_html/games/`)  
> **Kontak Resmi Penerbit:** PT Teknotama Prakarsa Mulia (`admin@teknotama.com` | `https://teknotama.com`)

Dokumen ini menjadi **satu sumber kebenaran (*single source of truth*)** bagi tim developer game (`ImmanuelValentino/Teknogames`), tim SEO/Company Profile (`Magang-Teknotama`), Ops Agent, dan AI Coding Assistant agar seluruh perbaikan SEO, pemenuhan kebijakan Google AdSense (*Low value content*), dan pengembangan game baru berjalan terstruktur, konsisten, dan tidak saling menimpa.

---

## 1. Tujuan & Masalah Utama yang Diselesaikan

### 1.1 Target Bisnis & Teknis
1. **Ranking SEO Pencarian *"Game Online Gratis Tanpa Download"*:** Memperbaiki sinyal indeksasi, canonical, struktur data, kecepatan, dan kata kunci di seluruh rute `/games/`, `/games/category/*`, dan `/games/play/*` agar mudah naik di Google Indonesia.
2. **Lolos Re-Review Google AdSense (*Low Value Content*):** Menghilangkan seluruh sinyal halaman tipis (*thin/duplicate content*), kategori kosong, dan kekurangan transparansi penerbit, lalu menambahkan konten editorial unik per game/kategori serta 4 halaman kepercayaan wajib AdSense.
3. **Menyediakan Katalog Ide Game Siap Eksekusi (Beban Server 0%):** Memanfaatkan arsitektur HTML5 static client-side di cPanel/LiteSpeed dengan game-game yang sedang dicari di Indonesia (mengisi kategori **Olahraga** yang kosong + daftar *backlog* game viral).

### 1.2 Ringkasan Akar Masalah yang Teridentifikasi (Audit `Teknogames@4940073` & Sisa Celah `v3.18.0`)
> **Catatan Sinkronisasi:** Per rilis `v3.18.0` (`2026-12-07`), tim game sudah menambahkan `undercover` & `tetris` (`14` game), memisahkan `HomeView.tsx` & `page.tsx`, menambahkan `manage-games/layout.tsx`, mengisi `alt` `GameCard`, dan menambahkan `public/robots.txt`. Sisa celah di `v3.18.0` yang langsung diselesaikan pada PR `v3.19.0` meliputi URL beranda tanpa trailing slash & `history.replaceState`, regex `.htaccess` (`/games/games/*/index.html`), kategori `sports` yang masih kosong, `+10px` overflow `Navbar.tsx` di `360px`, ketiadaan 4 halaman trust AdSense, duplikat `WebSite` JSON-LD di `HomeView.tsx`, serta konten editorial + FAQ unik untuk seluruh `17` game.
| Area | Masalah yang Ditemukan di Source Upstream | Dampak ke SEO & AdSense |
| :--- | :--- | :--- |
| **`src/app/layout.tsx`** | Tag `<head>` ditulis ganda (JSX manual baris 125–167 + `export const metadata`), canonical mengarah ke `https://www.teknotama.com/games/` (301 redirect), `og:image` masih placeholder `path-gambar-og-games.jpg`, dan `history.replaceState` menghapus trailing slash `/games/`. | Google melihat 2 `<title>` & 2 `<link rel="canonical">`; seluruh halaman kategori & game dianggap duplikat beranda `www.`. |
| **`src/lib/games-data.ts`** | `thumbnailUrl` seluruh game terpotong menjadi `/games/images/games/.webp` (tanpa slug) → menjadi `/games/games/images/games/.webp` (HTTP 404) di OG & schema `VideoGame`. | Rich Result `VideoGame` gagal memvalidasi gambar; preview share media sosial rusak. |
| **`src/app/play/[slug]/page.tsx`** | `<title>` 110–122 karakter & meta description 200–216 karakter (terpotong di SERP); schema `BreadcrumbList` memakai `/games` tanpa slash. | CTR di hasil pencarian turun; inkonsistensi URL kanonik. |
| **`src/lib/i18n/dictionaries.ts` & `PlayPageView.tsx`** | 85–90% teks di semua 12 halaman game adalah template identik (*Fitur Utama*, *Tips*, *FAQ* sama persis kata demi kata). | Pemicu utama penolakan Google AdSense **"Low value content"**. |
| **Kategori `sports`** | `/games/category/sports` kosong (`0` game) tetapi tampil di navbar, footer, dan `sitemap.xml` dengan status `index, follow`. | Halaman kosong di indeks = sinyal kuat *thin content* / situs belum selesai. |
| **Halaman Utility & Raw Iframes** | `/games/manage-games` ter-index (`index, follow`); `404.html` punya konflik `noindex` vs `index, follow`; 12 file mentah `/games/games/<slug>/index.html` (`43–95` kata) tanpa `noindex` & `canonical`. | Mengotori indeks Google dan menurunkan rata-rata kualitas konten domain di mata reviewer AdSense. |
| **Trust Pages AdSense** | Belum ada halaman `/games/privacy-policy`, `/games/about`, `/games/terms`, dan `/games/contact` di footer portal game. | Gagal memenuhi baseline kebijakan penerbit AdSense (transparansi cookie iklan & identitas penerbit). |
| **UI & Aksesibilitas** | `GameCard.tsx` memakai `alt=""` kosong pada gambar kartu; `Navbar.tsx` mengalami *horizontal overflow* `+10px` pada layar HP `360×640` (`scrollWidth: 370px`). | Pengurangan skor Lighthouse/SEO gambar dan pengalaman mobile terganggu di HP layar kecil. |

---

## 2. Alur Kerja 2 Repositori & Aturan Mutlak (Guardrails)

```mermaid
flowchart LR
  A["ImmanuelValentino/Teknogames<br/>Branch: feat/seo-adsense-sports-upgrade"] -->|"PR Review & Merge"| B["ImmanuelValentino/Teknogames<br/>Branch: main (berisi src/ + out/)"]
  B -->|"CI Harian 00:00 WIB / Manual<br/>sync-games.yml + optimize_games_seo.py"| C["Farrel4411l/Magang-Teknotama<br/>Branch: main (/games/)"]
  C -->|"Deployment Manifest via Ops Agent"| D["Production Server cPanel/LiteSpeed<br/>/public_html/games/"]
```

### 2.1 Aturan Wajib dari Repo `ImmanuelValentino/Teknogames` (`AGENTS.md` & `game-guide.md`)
Setiap developer maupun AI Agent yang mengedit `Teknogames` **WAJIB** mematuhi:
1. **PR-First Workflow:** Semua perubahan dikerjakan di branch baru **`feat/seo-adsense-sports-upgrade`**, bukan push langsung ke `main` repo `Teknogames`, agar tim game bisa meninjau dan me-merge dengan aman.
2. **Single-File Standalone Game:** Setiap game baru wajib berupa 1 file HTML+CSS+JS mandiri di `public/games/<slug>/index.html` dengan **0 CDN eksternal** (dilarang memuat library JS, Tailwind CDN, atau Google Fonts dari internet di dalam file game).
3. **Zero-Emoji Policy (MUTLAK):** Dilarang menggunakan karakter emoji apa pun di teks website, katalog, tombol, judul, instruksi, maupun teks *share* di dalam game. Gunakan ikon SVG (Lucide / SVG inline) atau simbol teks/ASCII bersih.
4. **Proteksi Slot Iklan & Konfigurasi Inti:** Dilarang menghapus, memindahkan, atau merusak komponen AdSense (`AdCompanion`, `GoogleAdSlot`, `AdBottomAnchor`, `AdNativeTile`, `AdSkyscraper`), `ads.txt`, maupun `.env`.
5. **Larangan Konten Blacklist (`game-guide.md` §9):** Dilarang keras membuat, menyarankan, atau memulihkan game bertema terlarang sesuai daftar hitam di `game-guide.md` §9.
6. **Mandatory Logging & Build Verification:**
   - Perbarui `UPDATE.md` (SemVer) dan `game/UPDATE.md` (jika ada).
   - Tambahkan entri terbaru di paling atas `laporan.md`.
   - Tambahkan entri terbaru di paling atas `game-log.md` untuk setiap game baru.
   - Jalankan `npm run build` (`next build --webpack`) sampai sukses tanpa error TypeScript/ESLint dan memastikan output statis di folder `out/` ikut ter-update.
7. **Isolasi Browser Testing:** Pengujian otomatis/Chrome wajib menggunakan instance baru terisolasi (`--headless=new` + `--user-data-dir` sementara & port tersendiri), dilarang menyentuh browser utama pengguna.

### 2.2 Aturan Wajib dari Repo `Farrel4411l/Magang-Teknotama` (`AGENTS.md`)
1. **Isolasi SEO B2B vs Game:** `sitemap.xml` root tetap hanya berisi 10 URL B2B; `games/sitemap.xml` berdiri sendiri dan sudah didaftarkan di `robots.txt` root. Tautan dari Company Profile ke `/games/?ref=teknotamacom` tetap `rel="nofollow"`.
2. **Proteksi File Live Server:** Saat deploy ke production, dilarang menimpa `/public_html/ads.txt` (memuat dual publisher `pub-3146007647541379` & `pub-2185327779136938`), `teknotama_secrets.php`, `testimonials_data.json`, `marketing/config/portal_config.php`, dan seluruh `marketing/data/*`.
3. **Sinkronisasi Otomatis:** Setelah PR di `Teknogames` di-merge ke `main`, `Magang-Teknotama` tinggal menjalankan workflow `Sync TeknoGame (out/) to /games` (otomatis 00:00 WIB atau manual *workflow_dispatch*).

---

## 3. Kontrak Teknis Integrasi Game & Kapasitas Server

### 3.1 Kontrak Komunikasi Iframe (`src/components/game/GameFrame.tsx`)
Semua game HTML5 di `public/games/<slug>/index.html` dimuat melalui `<iframe>` dengan:
- **URL Resolve:** `${NEXT_PUBLIC_BASE_PATH ?? "/games"}${game.gamePath}` → `gamePath: "/games/<slug>/index.html"` → live di `/games/games/<slug>/index.html`.
- **Dimensi Container:** `h-[450px] sm:h-[540px] md:h-[600px]` (dan `h-screen` saat mode Fullscreen).
- **Atribut Sandbox:** `sandbox="allow-scripts allow-same-origin allow-pointer-lock"` dan `allow="autoplay; fullscreen; pointer-lock"`.
- **Protokol `postMessage` Wajib:**
  - **Dari Game ke Portal (saat ronde/permainan selesai):**
    ```js
    window.parent.postMessage({ type: "GAME_OVER", score: Number(finalScore) || 0 }, window.location.origin);
    ```
    Portal akan otomatis menampilkan notifikasi skor dan menyimpannya ke `localStorage` leaderboard (`saveLocalScore(game.id, score)`).
  - **Dari Portal ke Game (pergantian bahasa `ID` / `EN`):**
    ```js
    window.addEventListener("message", (event) => {
      if (event.data && event.data.type === "LANG_CHANGE" && (event.data.lang === "id" || event.data.lang === "en")) {
        applyLanguage(event.data.lang);
      }
    });
    ```
- **Penyimpanan Lokal Game:** Gunakan key unik `teknogames_<slug>_highscore` pada `localStorage` (dibungkus `try/catch`).
- **Aset Thumbnail Ganda (Kompatibel `GameCard.tsx` & `game-guide.md`):**
  1. `public/images/games/<slug>.webp` (`600×400px`, ≤ 150 KB — prioritas utama `GameCard.tsx`, OG image, & `VideoGame` JSON-LD).
  2. `public/games/<slug>/preview.png` (`600×400px`, ≤ 200 KB — standar `game-guide.md` §3).
- **Header SEO Anti-Thin Content di File Game Mentah:**
  Di `<head>` setiap `public/games/<slug>/index.html`, wajib ada:
  ```html
  <meta name="robots" content="noindex, follow">
  <link rel="canonical" href="https://teknotama.com/games/play/<slug>">
  ```

### 3.2 Analisis Kekuatan Server (cPanel / LiteSpeed Shared Hosting)
- **Mengapa Kuat untuk Ribuan Pemain Bersamaan:** Karena Next.js di-export statis (`output: "export"`) dan game berupa HTML5 Canvas/JS lokal, **seluruh komputasi game berjalan di perangkat (HP/PC) pemain**. Server hanya menyajikan file statis kecil (`~30–150 KB`) yang langsung di-cache browser.
- **Arsitektur yang Direkomendasikan (0% Beban CPU Server):**
  - Single-player melawan **AI Bots adaptif** (termasuk game gaya `.io` menggunakan 10–15 AI bot lokal).
  - **2-Player Lokal** di 1 perangkat (split keyboard desktop atau bergantian/*pass-and-play* di HP).
  - **Daily Puzzle** berbasis seed tanggal kalender (`YYYY-MM-DD` di JS lokal — semua pemain mendapat soal harian yang sama tanpa database).
- **Arsitektur yang Dilarang di Shared Hosting Ini:** Real-time online multiplayer via WebSocket/Socket.io room server (membutuhkan VPS Node.js terpisah).

---

## 4. Rencana Eksekusi Detail (Fase 1 → Fase 4)

### FASE 1 — Perbaikan Technical SEO, Metadata, & UI Responsive di Source Upstream

| # | File Target (`ImmanuelValentino/Teknogames`) | Perubahan Spesifik yang Harus Dilakukan |
| :--- | :--- | :--- |
| **1.1** | `src/app/layout.tsx` | - Hapus seluruh tag SEO duplikat hardcoded di dalam JSX `<head>` (baris 125–167: `<title>`, `<meta description>`, `<meta robots>`, `<link canonical>`, `og:*`, `twitter:*`, dan JSON-LD `www.teknotama.com`). Pertahankan `<script>` inisialisasi theme/lang, `<link rel="preconnect">`, `<meta name="google-adsense-account">`, dan `<script adsbygoogle>`.<br>- Pada `export const metadata`: ubah `title.default` → `"TeknoGame — Main Game Online Gratis Tanpa Download"`, `description` (`≤ 158` char), `alternates.canonical` → `"https://teknotama.com/games/"`, `openGraph.url` → `"https://teknotama.com/games/"`, dan `openGraph.images` / `twitter.images` → `"https://teknotama.com/games/images/games/nusantara-runner.webp"`.<br>- Hapus blok `window.history.replaceState(..., "/games" ...)` agar URL kanonik `/games/` tidak dipaksa kehilangan trailing slash. |
| **1.2** | `src/lib/site.ts` & `src/lib/games-data.ts` | - Di `src/lib/site.ts`: pastikan `getGamePortalUrl("")` mengembalikan `"https://teknotama.com/games/"` (dengan trailing slash untuk root `/games/`, sedangkan subpath `/play/<slug>` & `/category/<id>` tetap tanpa trailing slash). Tambahkan helper `getGameAssetUrl(path)` agar tidak pernah terjadi penggabungan ganda `/games/games/...`.<br>- Di `src/lib/games-data.ts`: perbaiki `thumbnailUrl` seluruh 12 game eksisting menjadi `/images/games/<slug>.webp` (bukan `/games/images/games/.webp`). |
| **1.3** | `src/app/page.tsx` | - Perbarui JSON-LD beranda menjadi `@graph` berisi `WebSite` (`url: "https://teknotama.com/games/"`, `potentialAction: SearchAction`) + `CollectionPage` + `ItemList` seluruh game aktif beserta URL & thumbnail `.webp` valid.<br>- Tambahkan 1 seksi ringkas panduan editorial *"Cara Bermain & Mengapa Memilih TeknoGame"* di bawah katalog untuk memperkuat konteks teks halaman utama. |
| **1.4** | `src/app/play/[slug]/page.tsx` | - Padatkan `<title>` menjadi `≤ 65` karakter (format: `${game.title} — Main Gratis | TeknoGame` atau versi pendek sebelum `:`).<br>- Padatkan `description` menjadi `≤ 158` karakter.<br>- Pastikan `openGraph.images`, `twitter.images`, dan `VideoGame.image` memakai `getGameAssetUrl(game.thumbnailUrl)` yang valid `.webp`.<br>- Lengkapi `VideoGame` JSON-LD dengan `"isAccessibleForFree": true` dan `"playMode": game.slug === "werewolf" ? "MultiPlayer" : "SinglePlayer"`.<br>- Ubah `BreadcrumbList` posisi #2 ke `"https://teknotama.com/games/"`.<br>- Bangun `FAQPage` JSON-LD **secara dinamis dari daftar FAQ unik per game** (sinkron 1:1 dengan FAQ yang tampil di `PlayPageView.tsx`!). |
| **1.5** | `src/app/category/[category]/page.tsx` | - Optimalkan `title` → `Game ${label} Online Gratis Tanpa Download | TeknoGame` (`≤ 60` char).<br>- Buat `description` spesifik kategori yang menyebut judul-judul game nyata di kategori tsb (`≤ 158` char).<br>- Override `openGraph` (`title`, `description`, `url`, `images` memakai game pertama di kategori tsb) dan `twitter`.<br>- Jika `games.length === 0`, otomatis return `robots: { index: false, follow: true }` agar kategori kosong tidak pernah masuk indeks. |
| **1.6** | `src/app/manage-games/page.tsx` & `src/app/not-found.tsx` | - `manage-games`: ekspor `metadata` (atau bungkus client component di dalam Server Component wrapper `page.tsx`) dengan `title: "CMS Manajemen Permainan"`, `robots: { index: false, follow: false }`, tanpa canonical beranda.<br>- `not-found`: pastikan `robots: noindex, follow` dan tanpa canonical beranda. |
| **1.7** | `src/app/sitemap.ts` | - Gunakan `"https://teknotama.com/games/"` (trailing slash, HTTP 200) untuk homepage.<br>- Filter kategori agar hanya kategori dengan `getGamesByCategory(c.id).length > 0` yang masuk sitemap.<br>- Tambahkan 4 halaman statis wajib AdSense (`/about`, `/privacy-policy`, `/terms`, `/contact`) dengan priority `0.6–0.7`.<br>- Pertahankan seluruh halaman `/play/<slug>` (`priority: 0.9`). |
| **1.8** | `src/components/game/GameCard.tsx` | - Ganti `alt=""` (baris 105) menjadi `alt={lang === "en" ? \`${game.title} browser game cover\` : \`Sampul game ${game.title} - TeknoGame\`}`. |
| **1.9** | `src/components/layout/Navbar.tsx` | - Perbaiki overflow `+10px` di layar `360×640`: ubah padding container `px-3 sm:px-6 lg:px-8`, rapatkan grup kanan `gap-1.5 sm:gap-2`, padding switcher bahasa `px-2 sm:px-2.5` (`h-10 sm:h-11`), tombol tema & hamburger `h-10 w-10 sm:h-11 sm:w-11` (`min-w-10 min-h-10 sm:min-w-11 sm:min-h-11`), dan jaga brand logo `gap-2 sm:gap-2.5` agar `scrollWidth <= 360` pada viewport `360×640`. |
| **1.10** | `public/games/*/index.html` (semua game eksisting) | - Pastikan seluruh 12 file iframe mentah memiliki `<meta name="robots" content="noindex, follow">` dan `<link rel="canonical" href="https://teknotama.com/games/play/<slug>">` di `<head>`. |

---

### FASE 2 — 4 Halaman Kebijakan & Kepercayaan Wajib Google AdSense

Semua 4 halaman memakai layout tema TeknoGame (mendukung dark/light mode & dwi-bahasa ID/EN), bebas emoji, memiliki metadata unik, canonical self-referencing non-`www`, dan ditautkan secara permanen di `src/components/layout/Footer.tsx`.

#### 2.1 `/games/about` (`src/app/about/page.tsx`) — Tentang TeknoGame
- **Judul SERP:** `Tentang TeknoGame — Portal Game HTML5 PT Teknotama | TeknoGame`
- **Isi Wajib:**
  - Profil penerbit legal: **PT Teknotama Prakarsa Mulia (`teknotama.com`)**, perusahaan infrastruktur & teknologi informasi Indonesia yang mengembangkan TeknoGame sebagai wadah kreativitas game web ringan.
  - Diferensiasi & nilai unik: koleksi game HTML5 **original karya tim lokal** bertema budaya Nusantara dan teknologi (bukan portal embed agregator anonim), 100% gratis, 0 MB download, kompatibel HP & desktop.
  - Standar kurasi & pemeliharaan berkala: proses pengujian lintas perangkat, audit performa tanpa CDN eksternal di dalam game, dan penambahan katalog game secara berkala.
  - Tautan ke katalog kategori populer, halaman kebijakan privasi, dan kontak resmi.

#### 2.2 `/games/privacy-policy` (`src/app/privacy-policy/page.tsx`) — Kebijakan Privasi & Cookie Iklan
- **Judul SERP:** `Kebijakan Privasi & Cookie Iklan | TeknoGame`
- **Isi Wajib (Sesuai Google AdSense Program Policies):**
  1. **Pengelola Data:** PT Teknotama Prakarsa Mulia (`https://teknotama.com/games/`), kontak `admin@teknotama.com`.
  2. **Data Tanpa Login & `localStorage`:** Penjelasan bahwa TeknoGame tidak mewajibkan pembuatan akun/login dan tidak mengumpulkan data pribadi sensitif untuk bermain. Data skor tertinggi (`teknogames_*`), game favorit, tema, dan bahasa disimpan secara lokal di browser pengguna (`localStorage`) dan dapat dihapus kapan saja.
  3. **Klausul Google AdSense & Cookie Pihak Ketiga (WAJIB):**
     - Menyatakan secara jelas bahwa vendor pihak ketiga, termasuk **Google**, menggunakan cookie untuk menayangkan iklan berdasarkan kunjungan pengguna sebelumnya ke situs ini maupun situs lain di internet.
     - Penggunaan cookie iklan memungkinkan Google dan mitranya menayangkan iklan yang relevan kepada pengguna.
     - Menyertakan tautan aktif untuk menonaktifkan iklan personalisasi: [Pengaturan Iklan Google (`https://adssettings.google.com/`)](https://adssettings.google.com/) dan informasi [Kebijakan Teknologi Iklan Google (`https://policies.google.com/technologies/ads`)](https://policies.google.com/technologies/ads).
  4. **Analitik & Log Server:** Penjelasan penggunaan analitik trafik agregat (GTM/GA4) dan log server standar (IP/User-Agent untuk keamanan anti-spam/DDoS).
  5. **Privasi Anak & Pembaruan Kebijakan:** Pernyataan keamanan konten umum/keluarga, mekanisme permintaan penghapusan data via `admin@teknotama.com`, serta tanggal pembaruan terakhir.

#### 2.3 `/games/terms` (`src/app/terms/page.tsx`) — Syarat & Ketentuan
- **Judul SERP:** `Syarat & Ketentuan Layanan | TeknoGame`
- **Isi Wajib:**
  - Ketentuan akses gratis tanpa registrasi dan perilaku penggunaan wajar.
  - Hak Kekayaan Intelektual atas seluruh kode sumber, grafis, desain level, audio sintetis, dan teks editorial milik PT Teknotama Prakarsa Mulia / tim pengembang TeknoGame.
  - Larangan *hotlinking*, *re-embedding iframe* di domain lain tanpa izin tertulis, *scraping* otomatis, dan manipulasi sistem skor.
  - *Disclaimer* ketersediaan layanan gratis ("sebagaimana adanya") dan batasan tanggung jawab atas tautan/iklan pihak ketiga.

#### 2.4 `/games/contact` (`src/app/contact/page.tsx`) — Kontak & Masukan Game
- **Judul SERP:** `Kontak Redaksi & Laporan Bug Game | TeknoGame`
- **Isi Wajib:**
  - Email resmi pengelola: **`admin@teknotama.com`** (dengan tombol `mailto:` + salin alamat email).
  - Saluran komunikasi untuk 3 kebutuhan: (1) Laporan bug/kendala teknis game, (2) Saran ide game Nusantara baru, (3) Kerja sama media/iklan & hak cipta.
  - Identitas perusahaan induk **PT Teknotama Prakarsa Mulia** beserta tautan ke halaman kontak korporat (`https://teknotama.com/kontak.html`).

#### 2.5 Integrasi di `src/components/layout/Footer.tsx`
- Tambahkan grup tautan **Informasi & Kebijakan** (atau baris tautan resmi di kolom Navigasi & baris bawah copyright):
  - `Tentang TeknoGame` (`/about`)
  - `Kebijakan Privasi` (`/privacy-policy`)
  - `Syarat & Ketentuan` (`/terms`)
  - `Kontak & Laporan Bug` (`/contact`)

---

### FASE 3 — Pengayaan Konten Editorial Unik (Mematahkan *"Low Value Content"*)

#### 3.1 Upgrade Struktur Konten Game (`src/lib/i18n/dictionaries.ts` & `PlayPageView.tsx`)
Tambahkan modul editorial terstruktur `src/lib/games-editorial.ts` (`getGameEditorial` & `getCategoryEditorial` ID/EN) beserta pembaruan `src/lib/i18n/dictionaries.ts`, `PlayPageView.tsx`, dan `src/app/play/[slug]/page.tsx` untuk **seluruh 14 game eksisting (`v3.18.0`) + 3 game baru = 17 game**:
```ts
export interface GameFaqItem {
  q: string;
  a: string;
}

export interface GameEditorialContent {
  storyOverview: string[];    // 2 paragraf latar Nusantara/tema & objektif utama (unik)
  mechanicsGuide: string;     // Cara kerja skor, rintangan, & eskalasi kesulitan (unik)
  strategyTips: string[];     // 3 tips taktis khusus game tersebut (menggantikan tips generik)
  faqs: GameFaqItem[];        // 3 FAQ spesifik game (sinkron 1:1 dengan FAQPage JSON-LD!)
  playMode?: "SinglePlayer" | "MultiPlayer" | ("SinglePlayer" | "MultiPlayer")[];
}
```
- **Target Panjang Teks Unik per Halaman `/games/play/*`:** **200–350+ kata unik** (di luar header/footer/rekomendasi) agar setiap halaman memiliki nilai informatif tinggi bagi pemain dan reviewer Google AdSense.
- **Daftar 14 Game Eksisting + 3 Game Baru (`17` Game Total) yang Terisi Konten Uniknya:**
  1. `nusantara-runner` (Latar Malioboro–Bromo–Kuta, timing lompat vs meluncur, strategi kumpulkan tiket kapal di kecepatan tinggi)
  2. `kapal-feri` (Latar penyeberangan Selat Sunda Merak–Bakauheni, efek arus ombak & inersia kemudi, teknik sandar dermaga presisi)
  3. `packing-master` (Strategi rotasi `R`/dobel klik, prioritas barang besar sudut koper dulu sebelum barang kecil, manajemen waktu boarding)
  4. `becak-drift` (Latar lorong Malioboro & Keraton Jogja, sudut *drift* aman menghindari andong, rute penjemputan turis)
  5. `candi-stacker` (Latar batu andesit Borobudur, menjaga lebar pijakan awal, ritme jatuhan presisi agar potongan balok tetap lebar)
  6. `layangan-sanur` (Latar tradisi layangan bebean Pantai Sanur Bali, keseimbangan tarik menukik vs ulur benang agar tidak putus)
  7. `kopi-klotok` (Latar tradisi kopi klotok Yogyakarta, membaca ketukan ritme tetesan & biji panggang, menjaga *streak* kombo)
  8. `pasar-terapung` (Latar perahu jukung Sungai Martapura Banjarmasin, membedakan buah bonus vs batu sungai, posisi tengah arus)
  9. `werewolf` (Aturan peran Warga/Werewolf/Moderator, etika *pass-and-play* 1 perangkat, strategi diskusi siang & bertahan di malam hari)
  10. `cyber-bird` (Teknik ketukan mikro stabil di celah pilar neon, penyesuaian gravitasi saat kecepatan meningkat)
  11. `tekno-memory` (Teknik pemetaan memori baris-kolom saat jumlah kartu simbol teknologi membesar per level)
  12. `circuit-flow` (Strategi menyambung terminal tepi papan lebih dulu agar jalur kabel warna tidak saling memotong di 9 matriks)
  13. `undercover` (Aturan peran Civilian/Undercover/Mr. White tebakan 20 detik, koordinasi petunjuk offline 4–20 pemain & Room Chat Online Supabase)
  14. `tetris` (Fisika SRS+, 7-Bag randomizer, teknik T-Spin/Back-to-Back Tetris, serta pengaturan handling DAS/ARR/SDF)
  15. `garuda-penalty` *(BARU — Sports)* (3 babak turnamen + Sudden Death, lengkungan bola, & Duel 2 Pemain *blind-pick*)
  16. `smash-badminton` *(BARU — Sports)* (Fisika *air-drag* shuttlecock, variasi Lob/Dropshot/Jumping Smash, 3 level AI & Duel 2P 1 Keyboard)
  17. `buah-nusantara-merge` *(BARU — Casual)* (9 tingkat evolusi buah Duku..Durian Raja, kombo berantai, garis bahaya 2 detik)

#### 3.2 Pengantar Editorial Kategori (`src/components/game/CategoryView.tsx`)
Tambahkan paragraf pengantar editorial unik (`100–150` kata, ID & EN) untuk setiap kategori (`arcade`, `adventure`, `puzzle`, `action`, `casual`, `sports`) agar halaman kategori tidak sekadar daftar 1–4 kartu kosong teks.

---

### FASE 4 — Pembangunan Game Baru & Blueprint Backlog Tim Game

#### 4.1 Game Baru yang Langsung Dibangun pada PR Eksekusi (Mengisi Kategori `sports` + Optional Viral)

##### A. Game #1 (WAJIB — Kategori `sports`): `garuda-penalty` — *Garuda Penalty: Adu Penalti Nusantara*
- **Target Kata Kunci SEO:** `game adu penalti online gratis`, `game sepak bola browser tanpa download`, `game bola gratis`.
- **Lokasi File:**
  - `public/games/garuda-penalty/index.html` (Single-file HTML5 Canvas 2D + Web Audio API, 0 CDN, 0 emoji)
  - `public/images/games/garuda-penalty.webp` (`600×400px`, ≤ 150 KB)
  - `public/games/garuda-penalty/preview.png` (`600×400px`, ≤ 200 KB)
- **Gameplay & Mekanik Inti:**
  - **Mode 1 Pemain (Turnamen Piala Nusantara — 5 Ronde + Sudden Death):** Bergantian menjadi **Penendang** (pilih arah target gawang, kekuatan tendangan, dan efek *curve/spin* dengan indikator bar bergerak) lalu menjadi **Kiper** (baca animasi gerak lawan dan pilih zona *diving* kiri/tengah/kanan atas-bawah untuk menepis bola).
  - **Mode 2 Pemain Lokal (Duel Penalti):** Bergantian di 1 perangkat (HP atau PC) dengan skor 5 tendangan + *sudden death*.
  - **AI Progresif:** Reaksi kiper & variasi tendangan lawan meningkat di tiap babak (Penyisihan → Semifinal → Final Stadion Utama).
  - **Kontrol Dual-Input:**
    - Desktop: Klik/geser Mouse atau tombol `Panah` + `Spasi` untuk mengunci arah & tenaga.
    - Mobile: Tap zona gawang / swipe arah bola ke target.
  - **Audio & Feedback:** Web Audio sintetis (peluit wasit, tendangan bola, tiang gawang, tepisan kiper, sorak gol), tombol Mute/Unmute, animasi jaring bergoyang & papan skor stadion.
  - **Integrasi Portal:** `localStorage` key `teknogames_garuda-penalty_highscore`, kirim `{ type: "GAME_OVER", score }`, dengar `{ type: "LANG_CHANGE" }` (`id`/`en`), metadata `games-data.ts`, konten editorial 250+ kata di `dictionaries.ts`, dan catatan di `game-log.md`.

##### B. Game #2 (WAJIB — Kategori `sports`): `smash-badminton` — *Smash Badminton: Istora Clash*
- **Target Kata Kunci SEO:** `game badminton online gratis`, `game bulu tangkis browser tanpa download`, `main badminton online`.
- **Lokasi File:**
  - `public/games/smash-badminton/index.html` (Single-file HTML5 Canvas 2D + Web Audio API, 0 CDN, 0 emoji)
  - `public/images/games/smash-badminton.webp` (`600×400px`, ≤ 150 KB)
  - `public/games/smash-badminton/preview.png` (`600×400px`, ≤ 200 KB)
- **Gameplay & Mekanik Inti:**
  - **Fisika Shuttlecock 2D Realistis:** Memodelkan gravitasi + hambatan udara (*aerodynamic drag*) sehingga arah kok melambung alami dan tajam saat di-*smash* — terasa seperti bulu tangkis sungguhan, bukan sekadar bola memantul.
  - **3 Jenis Pukulan:** *Lob* (lambung tinggi ke belakang), *Dropshot / Drive* (datar cepat dekat net), dan **Jumping Smash** (lompat + smash menukik cepat saat kok tinggi).
  - **Mode Permainan:**
    - **1P vs AI** (3 tingkat kesulitan: *Latihan*, *Nasional*, *Juara Istora*; sistem skor reli 11 poin + bonus poin dari *smash winner* & *rally streak*).
    - **2P Lokal (1 Keyboard Desktop):** Pemain 1 (`A/D` gerak, `W` lompat, `F`/`G` pukul & smash) vs Pemain 2 (`Panah Kiri/Kanan` gerak, `Panah Atas` lompat, `K`/`L` pukul & smash).
  - **Kontrol Mobile (`360×640`+):** Tombol sentuh ergonomis kiri-kanan di sudut kiri bawah + tombol `LOMPAT`, `LOB`, `SMASH` di sudut kanan bawah (responsif *multi-touch*).
  - **Audio & Visual:** Latar arena lapangan hijau khas Istora, suara sintetis kok dipukul, smash tajam, peluit poin, tombol Mute/Unmute, dan transisi papan skor.
  - **Integrasi Portal:** `localStorage` key `teknogames_smash-badminton_highscore`, kirim `{ type: "GAME_OVER", score }`, dengar `{ type: "LANG_CHANGE" }`, metadata `games-data.ts`, konten editorial 250+ kata, dan entri `game-log.md`.

##### C. Game #3 (OPSIONAL — Jika Disetujui Ikut PR Ini atau PR Tahap 2): *Buah Nusantara Merge* (`buah-nusantara-merge`)
- **Kategori:** `casual` | **Inspirasi Tren:** *Suika / Watermelon Game* (durasi main panjang & sangat ramah HP).
- **Mekanik:** Jatuhkan buah lokal dari atas wadah kaca; dua buah sama yang bersentuhan bergabung menjadi buah lebih besar (`Duku → Rambutan → Salak → Jeruk Bali → Mangga → Manggis → Kelapa → Semangka → Durian Raja`). Fisika lingkaran memantul 2D lokal di Canvas, efek suara *pop* ASMR sintetis, skor berlipat dari kombo berantai.

---

#### 4.2 Blueprint Backlog Ide Game untuk Tim Developer Game (Tinggal Eksekusi!)

Daftar ini disiapkan khusus agar tim developer game di `ImmanuelValentino/Teknogames` tidak perlu bingung mencari ide dan semua game dijamin **ringan di cPanel (0% beban server)** serta mematuhi `game-guide.md`:

| Urutan | Slug & Judul Usulan | Kategori | Target Keyword SEO | Mekanik Inti & Syarat Teknis |
| :--- | :--- | :--- | :--- | :--- |
| **Backlog 1** | `tebak-kata-nusantara` — **Tebak Kata Nusantara (Daily + Unlimited)** | `puzzle` | `game tebak kata online`, `katla online gratis` | Tebak kata 5 huruf bahasa Indonesia & istilah Nusantara dalam 6 kesempatan. Mode **Tantangan Harian** memakai seed tanggal kalender lokal (0 backend) + mode Bebas. Tombol *Salin Ringkasan Skor* memakai pola teks/ASCII bersih (tanpa emoji sesuai `AGENTS.md` §6) agar tetap mudah dibagikan ke WhatsApp. |
| **Backlog 2** | `buah-nusantara-merge` — **Buah Nusantara Merge** *(jika belum masuk PR #1)* | `casual` | `game gabung buah online`, `suika game browser gratis` | Physics drop-and-merge 9 tingkat buah Nusantara. Garis batas merah di atas kotak memicu *Game Over* jika buah meluap 2 detik. Sangat efektif menaikkan *Average Engagement Time*. |
| **Backlog 3** | `blok-nusantara` — **Blok Nusantara 8x8** | `puzzle` | `game block blast online gratis`, `puzzle balok tanpa download` | Papan grid `8×8`, 3 bidak balok acak yang ditarik-lepas. Bersihkan baris/kolom penuh untuk poin & kombo beruntun. Sangat ringan (`~25 KB`), cocok dimainkan 1 tangan di HP. |
| **Backlog 4** | `ular-neon-arena` — **Ular Neon Arena** | `arcade` | `game cacing online gratis`, `game ular arena browser` | Gaya *Slither.io* di arena besar melawan 10–15 **bot AI lokal** yang mencari orb & menghindari tabrakan. Ada tombol *Boost* (mengorbankan panjang ekor). Terasa ramai seperti multiplayer dengan **0% beban server**. |

---

## 5. Checklist Quality Gate & Prosedur Rilis

### 5.1 Checklist Verifikasi Sebelum Membuat Pull Request (`Teknogames`)
- [x] Seluruh perubahan ada di branch **`feat/seo-adsense-sports-upgrade`** (`ImmanuelValentino/Teknogames`), bukan langsung di `main`.
- [x] **Zero-Emoji & Zero-CDN Check:** Tidak ada karakter emoji maupun tautan CDN eksternal di dalam file `public/games/*/index.html` maupun UI portal.
- [x] **Slot Iklan Utuh:** Komponen AdSense (`AdCompanion`, `GoogleAdSlot`, dll.) dan `public/ads.txt` tidak rusak/dihapus.
- [x] **Build Bersih:** `npm run build` (`next build --webpack`) sukses `0` error TypeScript dan seluruh hasil di `out/` ikut ter-commit.
- [x] **Audit SEO Output Statis (`out/`):**
  - Tepat **1 `<title>`** (`<= 62` char), **1 `<meta description>`** (`<= 158` char), dan **1 `<link rel="canonical">`** (non-`www`) di setiap halaman publik.
  - `0` URL `www.teknotama.com`, `0` `path-gambar-og-games.jpg`, `0` `/games/games/` double path di sitemap/OG.
  - Seluruh 17 halaman `/games/play/*` memiliki `VideoGame`, `BreadcrumbList`, dan `FAQPage` JSON-LD valid yang sinkron dengan DOM.
  - `/games/about`, `/games/privacy-policy`, `/games/terms`, `/games/contact` ter-build (`200 OK`), tercantum di footer & `out/sitemap.xml`.
  - `/games/category/sports` terisi 2 game (`garuda-penalty`, `smash-badminton`) dan tampil di `out/sitemap.xml` (28 URL total).
  - `/games/manage-games`, `_not-found.html`, dan seluruh 17 file `out/games/*/index.html` berstatus `noindex`.
- [x] **Uji Browser Terisolasi (Headless Chrome):**
  - `0` console/pageerror pada `/games/`, `/games/category/sports`, `/games/play/garuda-penalty`, `/games/play/smash-badminton`, `/games/play/buah-nusantara-merge`, `/games/about`, `/games/privacy-policy`, `/games/terms`, `/games/contact`.
  - `0` broken image (`naturalWidth > 0`) dan seluruh `<img>` kartu game memiliki `alt` deskriptif.
  - `0` horizontal overflow pada viewport **`360x640`**, **`768x1024`**, dan **`1440x900`** (termasuk verifikasi fix `Navbar.tsx` di `360px`).
  - Uji interaktif seluruh 3 game baru (`garuda-penalty`, `smash-badminton`, `buah-nusantara-merge`): *Start -> Active Gameplay -> Game Over (`postMessage` & `localStorage` highscore) -> Restart bersih*.
- [x] **Dokumentasi Wajib Repo `Teknogames` Terbarui:** `UPDATE.md`, `game/UPDATE.md`, `laporan.md`, dan `game-log.md`.

### 5.2 Langkah Pasca-Merge PR (Sinkronisasi & Production)
1. Setelah tim game me-review dan me-merge PR ke `ImmanuelValentino/Teknogames` (`main`):
   - Trigger workflow **`Sync TeknoGame (out/) to /games`** di GitHub Actions repo `Magang-Teknotama` (atau tunggu sinkronisasi otomatis pukul `00:00 WIB`).
   - Pastikan commit sinkronisasi di `Magang-Teknotama` lulus `optimize_games_seo.py` tanpa error.
2. Buat **Deployment Manifest** resmi untuk Ops Agent agar mengunggah pembaruan `/games/`, `robots.txt`, `.htaccess` (jika belum tersinkron), dan menjaga file sensitif (`/public_html/ads.txt`, `teknotama_secrets.php`, `testimonials_data.json`, `marketing/data/*`).
3. **Protokol Google Search Console & Re-Review AdSense (Timeline 7–14 Hari):**
   - Pastikan `https://teknotama.com/ads.txt` tetap mencantumkan `pub-3146007647541379` & `pub-2185327779136938`.
   - Di Google Search Console (`teknotama.com`): submit `https://teknotama.com/games/sitemap.xml` dan jalankan *URL Inspection → Request Indexing* pada `/games/`, `/games/category/sports`, `/games/play/garuda-penalty`, `/games/play/smash-badminton`, `/games/about`, dan `/games/privacy-policy`.
   - Tunggu **7–14 hari** hingga Googlebot mengindeks ulang konten editorial & halaman kebijakan baru (serta menghapus file iframe mentah dari indeks) sebelum mengajukan *Request Review* ulang di Google AdSense.

---

## 6. Status Keputusan & Eksekusi (Selesai di PR v3.19.0)

1. **Cakupan Game Baru:** Diputuskan mengeksekusi ketiganya sekaligus (**2 game Olahraga** `garuda-penalty` + `smash-badminton` + **Game #3 Casual** `buah-nusantara-merge`) di branch `feat/seo-adsense-sports-upgrade`.
2. **Akses Push & Review Tim:** Perubahan di-push ke branch PR `feat/seo-adsense-sports-upgrade` pada `ImmanuelValentino/Teknogames` agar tim game tinggal review & merge, serta panduan ini disinkronkan pula ke repositori `Farrel4411l/Magang-Teknotama` (`main`, `Company-Profile`, dan `SEO-Optimization-Company-Profile`).
