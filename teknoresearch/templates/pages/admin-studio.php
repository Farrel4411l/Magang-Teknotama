<?php
/**
 * TeknoResearch — Research Publishing Studio Dashboard (/teknoresearch/admin/)
 */

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var bool $isAdmin */
/** @var string $csrfToken */
/** @var list<array<string, mixed>> $entities */
/** @var list<array<string, mixed>> $authors */
/** @var list<array<string, mixed>> $papers */
/** @var list<array<string, mixed>> $trash */
/** @var list<array<string, mixed>> $auditLogs */
/** @var list<array<string, mixed>> $teamUsers */
/** @var int $maxPdfMb */
/** @var int $maxImgMb */

$studioPayload = [
    'apiUrl'   => tr_url('admin/api'),
    'csrf'     => $csrfToken,
    'isAdmin'  => $isAdmin,
    'entities' => $entities,
    'authors'  => $authors,
    'papers'   => array_map(static function (array $p): array {
        unset($p['_dir'], $p['_pdf_path']);
        return $p;
    }, $papers),
];
$studioJson = json_encode($studioPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<script id="tr-studio-data" type="application/json"><?php echo is_string($studioJson) ? $studioJson : '{}'; ?></script>

<header class="border-b border-stone-200 bg-white">
  <div class="tr-container flex flex-wrap items-center justify-between gap-3 py-4">
    <div class="flex min-w-0 items-center gap-3">
      <img src="<?php echo tr_e(tr_asset('assets/img/brand-mark.svg')); ?>" alt="" width="32" height="32" class="h-8 w-8 shrink-0 rounded-lg">
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <h1 class="font-serif text-xl font-bold text-ink">Research Publishing Studio</h1>
          <span class="tr-badge-navy"><?php echo tr_e($isAdmin ? 'Managing Editor (Admin)' : 'Contributor (Editor)'); ?></span>
        </div>
        <p class="truncate text-xs text-muted">Masuk sebagai <strong><?php echo tr_e((string) $user['full_name']); ?></strong> (<?php echo tr_e((string) $user['username']); ?>)</p>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <a href="<?php echo tr_e(tr_lang_url('id', '')); ?>" target="_blank" rel="noopener" class="tr-btn-secondary min-h-[38px] px-3 py-1.5 text-xs">
        <span>Lihat Situs Publik</span>
        <?php echo tr_icon('arrow-up-right', 'h-3.5 w-3.5'); ?>
      </a>
      <?php if ($isAdmin): ?>
        <a href="<?php echo tr_e(tr_url('admin/backup.json')); ?>" class="tr-btn-secondary min-h-[38px] px-3 py-1.5 text-xs">
          <?php echo tr_icon('download', 'h-3.5 w-3.5'); ?>
          <span>Backup JSON</span>
        </a>
      <?php endif; ?>
      <form action="<?php echo tr_e(tr_url('admin/logout')); ?>" method="post">
        <input type="hidden" name="_csrf" value="<?php echo tr_e($csrfToken); ?>">
        <button type="submit" class="tr-btn-secondary min-h-[38px] px-3 py-1.5 text-xs text-red-700 hover:bg-red-50">
          <?php echo tr_icon('log-out', 'h-3.5 w-3.5'); ?>
          <span>Keluar</span>
        </button>
      </form>
    </div>
  </div>
</header>

<main class="tr-container py-8">
  <!-- Banner Alur Kerja Terpandu 1 -> 2 -> 3 -->
  <div class="mb-6 rounded-xl border border-navy-200 bg-navy-50/70 p-4 sm:p-5">
    <p class="text-xs font-bold uppercase tracking-wider text-navy-900">Alur Publikasi Cepat (Zero-Maintenance)</p>
    <div class="mt-2 grid grid-cols-1 gap-3 text-xs text-slateink sm:grid-cols-3">
      <div class="rounded-lg bg-white/80 p-3 border border-navy-100">
        <strong class="text-navy-900">1. Siapkan Entitas &amp; Penulis</strong>
        <p class="mt-1">Tambahkan anak perusahaan/lab dan profil peneliti baru lebih dulu bila belum terdaftar.</p>
      </div>
      <div class="rounded-lg bg-white/80 p-3 border border-navy-100">
        <strong class="text-navy-900">2. Unggah PDF &amp; Metadata EN</strong>
        <p class="mt-1">Unggah PDF (maks <?php echo $maxPdfMb; ?> MB), isi metadata Bahasa Inggris untuk SEO &amp; Google Scholar.</p>
      </div>
      <div class="rounded-lg bg-white/80 p-3 border border-navy-100">
        <strong class="text-navy-900">3. Cek Sitasi &amp; Publikasikan</strong>
        <p class="mt-1">Simpan sebagai Draft atau Published; sitemap.xml dan feed.xml otomatis diperbarui.</p>
      </div>
    </div>
  </div>

  <!-- Tab Switcher -->
  <div class="mb-6 flex flex-wrap gap-2 border-b border-stone-200 pb-3" role="tablist">
    <button type="button" data-studio-tab="papers" class="tr-studio-tab rounded-lg bg-navy-900 px-3.5 py-2 text-xs font-semibold text-white">
      Publikasi (<?php echo count($papers); ?>)
    </button>
    <button type="button" data-studio-tab="entities" class="tr-studio-tab rounded-lg border border-stone-300 bg-white px-3.5 py-2 text-xs font-semibold text-ink hover:bg-sand">
      Entitas &amp; Anak Perusahaan (<?php echo count($entities); ?>)
    </button>
    <button type="button" data-studio-tab="authors" class="tr-studio-tab rounded-lg border border-stone-300 bg-white px-3.5 py-2 text-xs font-semibold text-ink hover:bg-sand">
      Peneliti (<?php echo count($authors); ?>)
    </button>
    <button type="button" data-studio-tab="trash" class="tr-studio-tab rounded-lg border border-stone-300 bg-white px-3.5 py-2 text-xs font-semibold text-ink hover:bg-sand">
      Kotak Sampah (<?php echo count($trash); ?>)
    </button>
    <button type="button" data-studio-tab="team" class="tr-studio-tab rounded-lg border border-stone-300 bg-white px-3.5 py-2 text-xs font-semibold text-ink hover:bg-sand">
      Tim &amp; Akun
    </button>
  </div>

  <!-- TAB 1: PAPERS -->
  <section id="tab-papers" class="tr-studio-panel space-y-6">
    <div class="tr-card p-5 sm:p-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 id="paper-form-heading" class="font-serif text-xl font-bold text-ink">Unggah / Edit Publikasi Riset</h2>
          <p class="mt-0.5 text-xs text-muted">Data tersimpan aman di <code class="font-mono">data/store/papers/</code> dan tidak akan tertimpa saat deploy kode.</p>
        </div>
        <button type="button" id="btn-reset-paper-form" class="tr-btn-secondary min-h-[36px] px-3 py-1.5 text-xs">Form Paper Baru</button>
      </div>

      <form id="tr-paper-form" class="mt-5 space-y-5" enctype="multipart/form-data">
        <input type="hidden" name="action" value="paper_save">
        <input type="hidden" id="pf-original-slug" name="original_slug" value="">

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <div class="min-w-0 sm:col-span-2">
            <label for="pf-title" class="mb-1 block text-xs font-semibold text-ink">Judul Resmi (English — untuk Google Scholar &amp; Sitasi) *</label>
            <input id="pf-title" name="title" type="text" required minlength="8" class="tr-input" placeholder="e.g., Zero-Trust Campus Segmentation Architecture">
          </div>
          <div class="min-w-0">
            <label for="pf-slug" class="mb-1 block text-xs font-semibold text-ink">Slug URL *</label>
            <input id="pf-slug" name="slug" type="text" required pattern="[a-z0-9\-]{3,110}" class="tr-input font-mono text-xs" placeholder="otomatis-dari-judul">
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div class="min-w-0">
            <label for="pf-entity" class="mb-1 block text-xs font-semibold text-ink">Entitas Penerbit *</label>
            <select id="pf-entity" name="entity_id" required class="tr-input">
              <?php foreach ($entities as $ent): ?>
                <option value="<?php echo tr_e((string) $ent['id']); ?>"><?php echo tr_e((string) $ent['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="min-w-0">
            <label for="pf-type" class="mb-1 block text-xs font-semibold text-ink">Tipe Dokumen *</label>
            <select id="pf-type" name="type" required class="tr-input">
              <?php foreach (TR_DOC_TYPES as $tKey => $tLabels): ?>
                <option value="<?php echo tr_e($tKey); ?>"><?php echo tr_e($tLabels['en']); ?> (<?php echo tr_e($tLabels['id']); ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="min-w-0">
            <label for="pf-date" class="mb-1 block text-xs font-semibold text-ink">Tanggal Terbit *</label>
            <input id="pf-date" name="published_date" type="date" required value="<?php echo date('Y-m-d'); ?>" class="tr-input font-mono text-xs">
          </div>
          <div class="min-w-0">
            <label for="pf-status" class="mb-1 block text-xs font-semibold text-ink">Status *</label>
            <select id="pf-status" name="status" class="tr-input">
              <option value="published">Published (Tayang Publik)</option>
              <option value="draft">Draft (Internal Saja)</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div class="min-w-0">
            <label for="pf-identifier" class="mb-1 block text-xs font-semibold text-ink">Nomor Dokumen / Report ID</label>
            <input id="pf-identifier" name="identifier" type="text" class="tr-input font-mono text-xs" placeholder="TR-WP-2026-005">
          </div>
          <div class="min-w-0">
            <label for="pf-version" class="mb-1 block text-xs font-semibold text-ink">Versi</label>
            <input id="pf-version" name="version" type="text" value="1.0" class="tr-input font-mono text-xs">
          </div>
          <div class="min-w-0">
            <label for="pf-doi" class="mb-1 block text-xs font-semibold text-ink">DOI (Opsional)</label>
            <input id="pf-doi" name="doi" type="text" class="tr-input font-mono text-xs" placeholder="10.xxxx/xxxxx">
          </div>
          <div class="min-w-0">
            <label for="pf-pdf" class="mb-1 block text-xs font-semibold text-ink">File PDF (maks <?php echo $maxPdfMb; ?> MB)</label>
            <input id="pf-pdf" name="pdf_file" type="file" accept=".pdf,application/pdf" class="tr-input py-1.5 text-xs">
            <p id="pf-pdf-hint" class="mt-1 text-[11px] text-muted">Wajib untuk paper baru; opsional saat mengedit.</p>
          </div>
        </div>

        <div>
          <span class="mb-1.5 block text-xs font-semibold text-ink">Pilih Penulis (Minimal 1) *</span>
          <div class="flex flex-wrap gap-2 rounded-lg border border-stone-200 bg-alabaster p-3">
            <?php foreach ($authors as $au): ?>
              <label class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-stone-200 bg-white px-2.5 py-1.5 text-xs">
                <input type="checkbox" name="authors[]" value="<?php echo tr_e((string) $au['slug']); ?>" class="pf-author-cb h-4 w-4 accent-navy-900">
                <span><?php echo tr_e((string) $au['name']); ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="min-w-0">
            <label for="pf-topics" class="mb-1 block text-xs font-semibold text-ink">Topik Riset (pisahkan dengan koma) *</label>
            <input id="pf-topics" name="topics" type="text" required class="tr-input" placeholder="Zero-Trust Security, Edge AI & Telemetry">
          </div>
          <div class="min-w-0">
            <label for="pf-keywords" class="mb-1 block text-xs font-semibold text-ink">Kata Kunci SEO &amp; Scholar (pisahkan dengan koma)</label>
            <input id="pf-keywords" name="keywords" type="text" class="tr-input" placeholder="zero-trust, micro-segmentation, enterprise network">
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="min-w-0">
            <div class="mb-1 flex items-center justify-between gap-2">
              <label for="pf-seo-title" class="text-xs font-semibold text-ink">SEO Title (English, maks 60 karakter) *</label>
              <span id="pf-seo-title-count" class="font-mono text-[11px] text-muted">0/60</span>
            </div>
            <input id="pf-seo-title" name="seo_title" type="text" maxlength="60" required class="tr-input" placeholder="Short Title | TeknoResearch">
          </div>
          <div class="min-w-0">
            <div class="mb-1 flex items-center justify-between gap-2">
              <label for="pf-seo-desc" class="text-xs font-semibold text-ink">SEO Meta Description (English, 50–160 karakter) *</label>
              <span id="pf-seo-desc-count" class="font-mono text-[11px] text-muted">0/160</span>
            </div>
            <input id="pf-seo-desc" name="seo_description" type="text" minlength="50" maxlength="160" required class="tr-input" placeholder="Concise English summary for Google Search and LinkedIn previews.">
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
          <div class="min-w-0">
            <label for="pf-abstract" class="mb-1 block text-xs font-semibold text-ink">Abstrak (English) *</label>
            <textarea id="pf-abstract" name="abstract" rows="4" required minlength="40" class="tr-input"></textarea>
          </div>
          <div class="min-w-0">
            <label for="pf-abstract-id" class="mb-1 block text-xs font-semibold text-ink">Ringkasan Abstrak (Bahasa Indonesia — Opsional)</label>
            <textarea id="pf-abstract-id" name="abstract_id" rows="4" class="tr-input" placeholder="Bila diisi, tampil sebagai abstrak utama pada rute /id/."></textarea>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
          <div class="min-w-0">
            <label for="pf-title-id" class="mb-1 block text-xs font-semibold text-ink">Judul Bahasa Indonesia (Opsional)</label>
            <input id="pf-title-id" name="title_id" type="text" class="tr-input">
          </div>
          <div class="min-w-0">
            <label for="pf-takeaways" class="mb-1 block text-xs font-semibold text-ink">Key Takeaways EN (1 baris = 1 poin)</label>
            <textarea id="pf-takeaways" name="takeaways" rows="2" class="tr-input"></textarea>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
          <div class="min-w-0">
            <label for="pf-body-md" class="mb-1 block text-xs font-semibold text-ink">Naskah HTML-First Markdown (English) *</label>
            <textarea id="pf-body-md" name="body_md" rows="7" class="tr-input font-mono text-xs" placeholder="## Executive Summary&#10;&#10;Write structured methodology, tables, and findings here..."></textarea>
          </div>
          <div class="min-w-0">
            <label for="pf-body-id-md" class="mb-1 block text-xs font-semibold text-ink">Naskah Markdown Bahasa Indonesia (Opsional)</label>
            <textarea id="pf-body-id-md" name="body_id_md" rows="7" class="tr-input font-mono text-xs" placeholder="## Ringkasan Eksekutif&#10;&#10;Opsional untuk pembaca rute /id/."></textarea>
          </div>
        </div>

        <div class="rounded-lg border border-stone-200 bg-sand p-4">
          <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Pratinjau Sitasi APA Otomatis</p>
          <p id="pf-citation-preview" class="mt-1.5 font-mono text-xs text-ink break-words">-</p>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
          <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
            <input id="pf-featured" name="featured" type="checkbox" value="1" class="h-4 w-4 accent-navy-900">
            <span>Tampilkan di Featured Publications (Beranda)</span>
          </label>
          <button type="submit" class="tr-btn-primary">Simpan &amp; Terapkan Publikasi</button>
        </div>
      </form>
    </div>

    <div class="tr-card overflow-hidden">
      <div class="border-b border-stone-200 px-5 py-4">
        <h2 class="font-serif text-lg font-bold text-ink">Daftar Publikasi Terdaftar</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="border-b border-stone-200 bg-sand text-muted">
            <tr>
              <th class="px-4 py-3 font-semibold">Publikasi</th>
              <th class="px-4 py-3 font-semibold">Entitas</th>
              <th class="px-4 py-3 font-semibold">Tipe &amp; Tanggal</th>
              <th class="px-4 py-3 font-semibold">Status</th>
              <th class="px-4 py-3 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            <?php foreach ($papers as $p):
                $pSlug = (string) ($p['slug'] ?? '');
                $isPub = (($p['status'] ?? 'published') === 'published');
            ?>
              <tr class="hover:bg-alabaster">
                <td class="px-4 py-3">
                  <p class="font-semibold text-ink"><?php echo tr_e((string) $p['title']); ?></p>
                  <p class="mt-0.5 font-mono text-[11px] text-muted"><?php echo tr_e($pSlug); ?> &bull; <?php echo tr_e(tr_format_bytes((int) ($p['_pdf_size'] ?? 0))); ?></p>
                </td>
                <td class="px-4 py-3 text-slateink"><?php echo tr_e((string) ($p['_entity']['short_name'] ?? $p['_entity']['name'] ?? $p['entity_id'])); ?></td>
                <td class="px-4 py-3 font-mono text-slateink">
                  <?php echo tr_e((string) ($p['published_date'] ?? '')); ?><br>
                  <span class="text-[11px] text-muted"><?php echo tr_e(tr_doc_type_label((string) $p['type'], 'en')); ?></span>
                </td>
                <td class="px-4 py-3">
                  <button type="button"
                          data-toggle-paper="<?php echo tr_e($pSlug); ?>"
                          class="rounded-full px-2.5 py-1 text-[11px] font-semibold <?php echo $isPub ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900'; ?>">
                    <?php echo $isPub ? 'Published' : 'Draft'; ?>
                  </button>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <a href="<?php echo tr_e(tr_lang_url('en', 'papers/' . $pSlug)); ?>" target="_blank" rel="noopener" class="mr-2 font-semibold text-navy-700 hover:underline">Buka</a>
                  <button type="button" data-edit-paper="<?php echo tr_e($pSlug); ?>" class="mr-2 font-semibold text-ink hover:underline">Edit</button>
                  <button type="button" data-soft-delete="paper" data-delete-key="<?php echo tr_e($pSlug); ?>" class="font-semibold text-red-700 hover:underline">Hapus</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- TAB 2: ENTITIES / SUBSIDIARIES -->
  <section id="tab-entities" hidden class="tr-studio-panel space-y-6">
    <div class="tr-card p-5 sm:p-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="font-serif text-xl font-bold text-ink">Tambah / Edit Entitas &amp; Anak Perusahaan</h2>
          <p class="mt-0.5 text-xs text-muted">PT Teknotama Prakarsa Mulia terkunci sebagai perusahaan induk. Gunakan form ini untuk menambah anak perusahaan atau lab riset baru.</p>
        </div>
        <button type="button" id="btn-reset-entity-form" class="tr-btn-secondary min-h-[36px] px-3 py-1.5 text-xs">+ Anak Perusahaan Baru</button>
      </div>

      <form id="tr-entity-form" class="mt-5 space-y-4" enctype="multipart/form-data">
        <input type="hidden" name="action" value="entity_save">
        <input type="hidden" id="ef-id" name="id" value="">

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <div class="min-w-0 sm:col-span-2">
            <label for="ef-name" class="mb-1 block text-xs font-semibold text-ink">Nama Resmi Entitas / Anak Perusahaan *</label>
            <input id="ef-name" name="name" type="text" required class="tr-input" placeholder="mis. PT Teknotama Cloud Nusantara">
          </div>
          <div class="min-w-0">
            <label for="ef-type" class="mb-1 block text-xs font-semibold text-ink">Tipe Entitas *</label>
            <select id="ef-type" name="type" class="tr-input">
              <option value="subsidiary">Anak Perusahaan (Subsidiary)</option>
              <option value="research_lab">Unit / Lab Riset</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <div class="min-w-0">
            <label for="ef-short" class="mb-1 block text-xs font-semibold text-ink">Nama Singkat</label>
            <input id="ef-short" name="short_name" type="text" class="tr-input" placeholder="mis. Teknotama Cloud">
          </div>
          <div class="min-w-0">
            <label for="ef-slug" class="mb-1 block text-xs font-semibold text-ink">Slug URL</label>
            <input id="ef-slug" name="slug" type="text" class="tr-input font-mono text-xs" placeholder="otomatis-dari-nama">
          </div>
          <div class="min-w-0">
            <label for="ef-website" class="mb-1 block text-xs font-semibold text-ink">Website Resmi (https://)</label>
            <input id="ef-website" name="website" type="url" class="tr-input" placeholder="https://...">
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="min-w-0">
            <label for="ef-tagline-en" class="mb-1 block text-xs font-semibold text-ink">Tagline Singkat (English) *</label>
            <input id="ef-tagline-en" name="tagline_en" type="text" required class="tr-input">
          </div>
          <div class="min-w-0">
            <label for="ef-tagline-id" class="mb-1 block text-xs font-semibold text-ink">Tagline Singkat (Indonesia)</label>
            <input id="ef-tagline-id" name="tagline_id" type="text" class="tr-input">
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="min-w-0">
            <label for="ef-desc-en" class="mb-1 block text-xs font-semibold text-ink">Deskripsi Profil (English) *</label>
            <textarea id="ef-desc-en" name="description_en" rows="3" required class="tr-input"></textarea>
          </div>
          <div class="min-w-0">
            <label for="ef-desc-id" class="mb-1 block text-xs font-semibold text-ink">Deskripsi Profil (Indonesia)</label>
            <textarea id="ef-desc-id" name="description_id" rows="3" class="tr-input"></textarea>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="min-w-0">
            <label for="ef-focus" class="mb-1 block text-xs font-semibold text-ink">Fokus Riset (pisahkan koma)</label>
            <input id="ef-focus" name="research_focus" type="text" class="tr-input" placeholder="Cloud Security, Managed SOC, Edge IoT">
          </div>
          <div class="min-w-0">
            <label for="ef-logo" class="mb-1 block text-xs font-semibold text-ink">Logo Entitas (PNG/JPG/WebP, maks <?php echo $maxImgMb; ?> MB)</label>
            <input id="ef-logo" name="logo_file" type="file" accept="image/png,image/jpeg,image/webp" class="tr-input py-1.5 text-xs">
          </div>
        </div>

        <div class="flex justify-end">
          <button type="submit" class="tr-btn-primary">Simpan Entitas</button>
        </div>
      </form>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
      <?php foreach ($entities as $ent): ?>
        <div class="tr-card p-5">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <span class="tr-badge-navy"><?php echo tr_e((string) $ent['type']); ?></span>
              <h3 class="mt-2 font-serif text-lg font-bold text-ink break-words"><?php echo tr_e((string) $ent['name']); ?></h3>
              <p class="mt-1 text-xs text-muted break-words"><?php echo tr_e((string) ($ent['tagline']['id'] ?? $ent['tagline']['en'] ?? '')); ?></p>
            </div>
            <div class="flex shrink-0 gap-2 text-xs">
              <button type="button" data-edit-entity="<?php echo tr_e((string) $ent['id']); ?>" class="font-semibold text-navy-700 hover:underline">Edit</button>
              <?php if (empty($ent['locked']) && ($ent['type'] ?? '') !== 'parent'): ?>
                <button type="button" data-soft-delete="entity" data-delete-key="<?php echo tr_e((string) $ent['id']); ?>" class="font-semibold text-red-700 hover:underline">Hapus</button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- TAB 3: AUTHORS -->
  <section id="tab-authors" hidden class="tr-studio-panel space-y-6">
    <div class="tr-card p-5 sm:p-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-serif text-xl font-bold text-ink">Tambah / Edit Profil Peneliti</h2>
        <button type="button" id="btn-reset-author-form" class="tr-btn-secondary min-h-[36px] px-3 py-1.5 text-xs">+ Peneliti Baru</button>
      </div>

      <form id="tr-author-form" class="mt-5 space-y-4" enctype="multipart/form-data">
        <input type="hidden" name="action" value="author_save">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <div class="min-w-0">
            <label for="af-name" class="mb-1 block text-xs font-semibold text-ink">Nama Lengkap / Tim *</label>
            <input id="af-name" name="name" type="text" required class="tr-input">
          </div>
          <div class="min-w-0">
            <label for="af-slug" class="mb-1 block text-xs font-semibold text-ink">Slug URL *</label>
            <input id="af-slug" name="slug" type="text" required class="tr-input font-mono text-xs">
          </div>
          <div class="min-w-0">
            <label for="af-entity" class="mb-1 block text-xs font-semibold text-ink">Afiliasi Entitas *</label>
            <select id="af-entity" name="entity_id" required class="tr-input">
              <?php foreach ($entities as $ent): ?>
                <option value="<?php echo tr_e((string) $ent['id']); ?>"><?php echo tr_e((string) $ent['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="min-w-0">
            <label for="af-role-en" class="mb-1 block text-xs font-semibold text-ink">Jabatan / Peran (English) *</label>
            <input id="af-role-en" name="role_en" type="text" required class="tr-input">
          </div>
          <div class="min-w-0">
            <label for="af-role-id" class="mb-1 block text-xs font-semibold text-ink">Jabatan / Peran (Indonesia)</label>
            <input id="af-role-id" name="role_id" type="text" class="tr-input">
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="min-w-0">
            <label for="af-bio-en" class="mb-1 block text-xs font-semibold text-ink">Bio Singkat (English)</label>
            <textarea id="af-bio-en" name="bio_en" rows="2" class="tr-input"></textarea>
          </div>
          <div class="min-w-0">
            <label for="af-bio-id" class="mb-1 block text-xs font-semibold text-ink">Bio Singkat (Indonesia)</label>
            <textarea id="af-bio-id" name="bio_id" rows="2" class="tr-input"></textarea>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
          <input name="google_scholar" id="af-scholar" type="url" placeholder="Google Scholar URL" class="tr-input text-xs">
          <input name="orcid" id="af-orcid" type="url" placeholder="ORCID URL" class="tr-input text-xs">
          <input name="linkedin" id="af-linkedin" type="url" placeholder="LinkedIn URL" class="tr-input text-xs">
          <input name="github" id="af-github" type="url" placeholder="GitHub URL" class="tr-input text-xs">
          <input name="avatar_file" id="af-avatar" type="file" accept="image/png,image/jpeg,image/webp" aria-label="Avatar Peneliti" class="tr-input py-1.5 text-xs">
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
          <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-ink">
            <input id="af-is-org" name="is_organization" type="checkbox" value="1" class="h-4 w-4 accent-navy-900">
            <span>Tandai sebagai Tim/Organisasi (tidak disingkat di sitasi APA/IEEE)</span>
          </label>
          <button type="submit" class="tr-btn-primary">Simpan Profil Peneliti</button>
        </div>
      </form>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
      <?php foreach ($authors as $au): ?>
        <div class="tr-card p-5">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <h3 class="font-semibold text-ink break-words"><?php echo tr_e((string) $au['name']); ?></h3>
              <p class="mt-0.5 text-xs text-muted break-words"><?php echo tr_e((string) ($au['role']['id'] ?? $au['role']['en'] ?? '')); ?></p>
            </div>
            <div class="flex shrink-0 gap-2 text-xs">
              <button type="button" data-edit-author="<?php echo tr_e((string) $au['slug']); ?>" class="font-semibold text-navy-700 hover:underline">Edit</button>
              <button type="button" data-soft-delete="author" data-delete-key="<?php echo tr_e((string) $au['slug']); ?>" class="font-semibold text-red-700 hover:underline">Hapus</button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- TAB 4: TRASH & AUDIT -->
  <section id="tab-trash" hidden class="tr-studio-panel space-y-6">
    <div class="tr-card p-5">
      <h2 class="font-serif text-lg font-bold text-ink">Kotak Sampah (Soft-Delete)</h2>
      <p class="mt-1 text-xs text-muted">Item di sini tersembunyi dari portal publik tetapi berkasnya tetap aman. Hanya Managing Editor (admin) yang dapat menghapus permanen.</p>
      <?php if (count($trash) === 0): ?>
        <p class="mt-4 text-sm text-muted">Kotak sampah kosong.</p>
      <?php else: ?>
        <div class="mt-4 divide-y divide-stone-100">
          <?php foreach ($trash as $tr): ?>
            <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-xs">
              <div class="min-w-0">
                <span class="tr-badge mr-2"><?php echo tr_e((string) $tr['item_type']); ?></span>
                <strong class="text-ink"><?php echo tr_e((string) $tr['label']); ?></strong>
                <span class="ml-2 font-mono text-muted"><?php echo tr_e((string) $tr['item_key']); ?></span>
              </div>
              <div class="flex gap-3">
                <button type="button" data-trash-restore="<?php echo tr_e((string) $tr['trash_id']); ?>" class="font-semibold text-navy-700 hover:underline">Pulihkan</button>
                <?php if ($isAdmin): ?>
                  <button type="button" data-trash-purge="<?php echo tr_e((string) $tr['trash_id']); ?>" class="font-semibold text-red-700 hover:underline">Hapus Permanen</button>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($isAdmin): ?>
      <div class="tr-card p-5">
        <h2 class="font-serif text-lg font-bold text-ink">Log Aktivitas Studio</h2>
        <div class="mt-4 max-h-80 overflow-y-auto divide-y divide-stone-100 text-xs">
          <?php foreach (array_slice($auditLogs, 0, 50) as $log): ?>
            <div class="flex flex-wrap justify-between gap-2 py-2">
              <span><strong class="font-mono text-navy-900"><?php echo tr_e((string) ($log['action'] ?? '')); ?></strong> &mdash; <?php echo tr_e((string) ($log['summary'] ?? '')); ?></span>
              <span class="font-mono text-muted"><?php echo tr_e((string) ($log['actor'] ?? '')); ?> &bull; <?php echo tr_e(substr((string) ($log['created_at'] ?? ''), 0, 19)); ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </section>

  <!-- TAB 5: TEAM & SECURITY -->
  <section id="tab-team" hidden class="tr-studio-panel space-y-6">
    <div class="tr-card p-5 sm:p-6">
      <h2 class="font-serif text-lg font-bold text-ink">Ubah Password Akun Sendiri</h2>
      <form id="tr-own-password-form" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <input type="hidden" name="action" value="password_change">
        <input name="current_password" type="password" required placeholder="Password saat ini" class="tr-input">
        <input name="new_password" type="password" required minlength="8" placeholder="Password baru (min. 8)" class="tr-input">
        <button type="submit" class="tr-btn-primary">Simpan Password Baru</button>
      </form>
    </div>

    <?php if ($isAdmin): ?>
      <div class="tr-card p-5 sm:p-6">
        <h2 class="font-serif text-lg font-bold text-ink">Tambah Anggota Tim Studio</h2>
        <form id="tr-team-create-form" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
          <input type="hidden" name="action" value="user_save">
          <input type="hidden" name="sub_mode" value="create">
          <input name="username" type="text" required minlength="3" placeholder="Username" class="tr-input">
          <input name="full_name" type="text" required placeholder="Nama lengkap" class="tr-input">
          <select name="role" class="tr-input">
            <option value="editor">Contributor (Editor)</option>
            <option value="admin">Managing Editor (Admin)</option>
          </select>
          <input name="password" type="password" required minlength="8" placeholder="Password awal" class="tr-input">
          <button type="submit" class="tr-btn-primary">Tambah Anggota</button>
        </form>

        <div class="mt-6 divide-y divide-stone-100 text-xs">
          <?php foreach ($teamUsers as $tu): ?>
            <div class="flex flex-wrap items-center justify-between gap-3 py-3">
              <div>
                <strong class="text-ink"><?php echo tr_e((string) $tu['full_name']); ?></strong>
                <span class="ml-1 font-mono text-muted">@<?php echo tr_e((string) $tu['username']); ?></span>
                <span class="tr-badge ml-2"><?php echo tr_e((string) $tu['role']); ?></span>
                <?php if (!$tu['active']): ?><span class="ml-1 font-semibold text-red-700">(Nonaktif)</span><?php endif; ?>
              </div>
              <?php if (strtolower((string) $tu['username']) !== strtolower((string) $user['username'])): ?>
                <button type="button" data-toggle-user="<?php echo tr_e((string) $tu['username']); ?>" class="font-semibold text-navy-700 hover:underline">
                  <?php echo $tu['active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>
                </button>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </section>
</main>
