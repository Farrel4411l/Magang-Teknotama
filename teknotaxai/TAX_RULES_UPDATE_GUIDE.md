# SOP Pembaruan Tarif & Regulasi Pajak (`TAX_RULES_UPDATE_GUIDE.md`)

Dokumen serah terima operasional untuk memperbarui konfigurasi tarif pajak, persentase NPPN, dan korpus regulasi **TeknoTaxAI** tanpa mengubah logika mesin hitung maupun membahayakan produksi.

---

## 1. Pembaruan Tarif, Ambang Batas, PTKP, atau Tabel KLU (`config/tax_rates_id.php`)

Seluruh konstanta pajak berada di satu file terpusat: **`teknotaxai/config/tax_rates_id.php`** (tidak tersebar di kode HTML/JS maupun prompt LLM).

1. **Verifikasi Dokumen Primer Terlebih Dahulu:**
   - Unduh naskah PDF resmi dari **JDIH BPK (`peraturan.bpk.go.id`)** atau **DJP (`pajak.go.id`)** sebelum menyentuh angka apa pun. **Dilarang mengisi tarif atau tabel KLU dari ingatan.**
   - Periksa tanggal mulai berlaku efektif, subjek badan usaha, serta ketentuan peralihan (*Lex Posterior*).
2. **Edit Array Konfigurasi:**
   - Perbarui `bundle_version` (mis. `v2027.01`) dan `last_verified_date` (`YYYY-MM-DD`).
   - Pastikan nilai pembulatan, batas omzet (`omzet_threshold`), PTKP (`TK/0..K/3` dan `K/I/0..K/I/3`), tarif PPh Badan/PPN, dan 3 zona NPPN sesuai lampiran peraturan.
   - Sinkronkan `bundle_version` & `last_verified_date` di **`teknotaxai/config/app.php`**.
3. **Jika Ada Topik yang Masih Menunggu PMK Pelaksana / Penegasan:**
   - Ubah `topic_integrity_flags` terkait di `config/app.php` dan tambahkan tanda eksplisit `[NEEDS_TAX_EXPERT_VERIFICATION]` pada `verification_note` di `knowledge/regulations.json`.

---

## 2. Pembaruan Korpus Regulasi (`knowledge/regulations.json` & `deductible_items.json`)

1. **Menambah Peraturan Baru:**
   - Tambahkan entri baru dengan skema wajib: `id`, `regulation_id`, `hierarchy_level` (`UU` | `PP` | `PMK` | `PER` | `SE`), `nature` (`statutory` | `administrative_guidance`), `article`, `category` (harus cocok dengan salah satu kategori di `views/regulasi.php`), `applicable_entities`, `effective_date`, `expiry_date`, `status` (`active`), `verification_status`, `source_url` resmi, `title_id`/`title_en`, `summary_id`/`summary_en`, `rules_excerpt_official_id`, dan `keywords_id`/`keywords_en`.
2. **Mencabut Peraturan Lama (Wajib — Jangan Dihapus!):**
   - Ubah `status` aturan lama dari `"active"` menjadi **`"revoked"`**, isi `expiry_date`, tambahkan array `"superseded_by": ["ID_ATURAN_PENGGANTI"]`, dan lengkapi `"match_aliases"` agar pengguna yang mencari aturan lama langsung mendapat peringatan **Lex Posterior** serta tautan penggantinya.
3. **Mengelola Kategori Filter di Halaman `/regulasi/`:**
   - Jika menambah kategori baru di `regulations.json`, tambahkan kunci kategori yang sama di `$categories` pada `views/regulasi.php` (tes otomatis di `tests/run_tests.php` akan gagal jika kedua daftar tidak sinkron).

---

## 3. Gerbang Uji Wajib Sebelum Rilis (CLI Lokal)

Jalankan seluruh perintah berikut dari `teknotaxai/` dan pastikan lulus 100%:

```powershell
# 1. Cek sintaks & kompatibilitas ketat PHP 8.3.37 (target live ea-php83)
Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '\\node_modules\\' } | ForEach-Object { php -l $_.FullName; if ($LASTEXITCODE -ne 0) { exit 1 } }
php scripts/check-php83-compat.php

# 2. Validasi integritas JSON korpus & item deductible
php scripts/validate-knowledge.php

# 3. Perbarui/tambah test vector di tests/fixtures/tax_test_vectors.json, lalu jalankan suite penuh
php -d extension=pdo_sqlite -d extension=sqlite3 tests/run_tests.php

# 4. Pastikan SEO & sitemap.xml tetap sinkron
php -d extension=pdo_sqlite -d extension=sqlite3 scripts/audit-seo.php
```
