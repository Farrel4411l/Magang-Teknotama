<?php
/**
 * TeknoResearch — HTML-First Paper Detail Page (Citation Generator + Lazy PDF Viewer)
 */

declare(strict_types=1);

/** @var string $lang */
/** @var array<string, string> $t */
/** @var App $app */
/** @var list<array{label: string, url: ?string}> $breadcrumbs */
/** @var array<string, mixed> $paper */
/** @var string $bodyHtml */
/** @var list<array{id: string, title: string}> $headings */
/** @var bool $usedIndonesianSummary */
/** @var array{apa: string, ieee: string, bibtex: string, bibtex_key: string} $citations */
/** @var list<array<string, mixed>> $relatedPapers */

$slug = (string) ($paper['slug'] ?? '');
$pdfStreamUrl = tr_url('papers/' . $slug . '/paper.pdf');
$pdfDownloadUrl = tr_url('papers/' . $slug . '/paper.pdf') . '?download=1';
$bibUrl = tr_url('papers/' . $slug . '/citation.bib');

$displayTitle = ($lang === 'id' && !empty($paper['title_id'])) ? (string) $paper['title_id'] : (string) ($paper['title'] ?? '');
$englishTitle = (string) ($paper['title'] ?? '');
$displayAbstract = ($lang === 'id' && !empty($paper['abstract_id'])) ? (string) $paper['abstract_id'] : (string) ($paper['abstract'] ?? '');
$takeaways = ($lang === 'id' && !empty($paper['takeaways_id']) && is_array($paper['takeaways_id']))
    ? $paper['takeaways_id']
    : (array) ($paper['takeaways'] ?? []);

$entity = $paper['_entity'] ?? null;
$authors = (array) ($paper['_authors'] ?? []);
$typeLabel = tr_doc_type_label((string) ($paper['type'] ?? 'technical-whitepaper'), $lang);
?>
<article class="tr-container pt-8 sm:pt-10"
         data-paper-slug="<?php echo tr_e($slug); ?>"
         data-paper-type="<?php echo tr_e((string) ($paper['type'] ?? '')); ?>"
         data-paper-entity="<?php echo tr_e((string) ($paper['entity_id'] ?? '')); ?>"
         data-paper-lang="<?php echo tr_e($lang); ?>">

  <?php echo $app->renderPartial('breadcrumbs', ['breadcrumbs' => $breadcrumbs]); ?>

  <header class="border-b border-stone-200 pb-8">
    <div class="flex flex-wrap items-center gap-2">
      <span class="tr-badge-navy"><?php echo tr_e($typeLabel); ?></span>
      <?php if (is_array($entity)): ?>
        <a href="<?php echo tr_e(tr_lang_url($lang, 'entities/' . (string) $entity['slug'])); ?>" class="tr-badge hover:border-navy-300">
          <?php echo tr_icon('building', 'h-3.5 w-3.5 text-navy-700'); ?>
          <span><?php echo tr_e((string) $entity['name']); ?></span>
        </a>
      <?php endif; ?>
      <?php if (!empty($paper['identifier'])): ?>
        <span class="rounded-full border border-stone-200 bg-white px-2.5 py-0.5 font-mono text-xs text-muted">
          <?php echo tr_e((string) $paper['identifier']); ?>
        </span>
      <?php endif; ?>
      <span class="rounded-full border border-stone-200 bg-white px-2.5 py-0.5 font-mono text-xs text-muted">
        v<?php echo tr_e((string) ($paper['version'] ?? '1.0')); ?>
      </span>
    </div>

    <h1 class="mt-4 max-w-4xl font-serif text-3xl font-bold leading-tight tracking-tight text-ink sm:text-4xl lg:text-[2.6rem]">
      <?php echo tr_e($displayTitle); ?>
    </h1>

    <?php if ($lang === 'id' && $displayTitle !== $englishTitle): ?>
      <p class="mt-2 max-w-4xl font-serif text-base italic text-muted">
        Official Scholarly Title: <?php echo tr_e($englishTitle); ?>
      </p>
    <?php endif; ?>

    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slateink">
      <div class="flex flex-wrap items-center gap-2">
        <?php echo tr_icon('user', 'h-4 w-4 shrink-0 text-muted'); ?>
        <?php foreach ($authors as $idx => $au): ?>
          <?php if ($idx > 0): ?><span class="text-stone-400">&middot;</span><?php endif; ?>
          <a href="<?php echo tr_e(tr_lang_url($lang, 'authors/' . (string) $au['slug'])); ?>" class="font-semibold text-navy-900 hover:underline">
            <?php echo tr_e((string) $au['name']); ?>
          </a>
        <?php endforeach; ?>
      </div>
      <span class="text-stone-300" aria-hidden="true">|</span>
      <span><?php echo tr_e($t['paper_published_on']); ?>: <time datetime="<?php echo tr_e((string) $paper['published_date']); ?>" class="font-medium text-ink"><?php echo tr_e(tr_format_date((string) $paper['published_date'], $lang)); ?></time></span>
      <span class="text-stone-300" aria-hidden="true">|</span>
      <span><?php echo (int) ($paper['_reading_minutes'] ?? 4); ?> <?php echo tr_e($t['paper_minutes']); ?></span>
    </div>

    <div class="mt-6 flex flex-wrap items-center gap-3">
      <a href="<?php echo tr_e($pdfDownloadUrl); ?>"
         data-track-pdf-download="<?php echo tr_e($slug); ?>"
         class="tr-btn-primary">
        <?php echo tr_icon('download', 'h-4 w-4'); ?>
        <span><?php echo tr_e($t['paper_download_pdf']); ?></span>
        <span class="rounded bg-white/15 px-1.5 py-0.5 font-mono text-[11px]"><?php echo tr_e(tr_format_bytes((int) ($paper['_pdf_size'] ?? 0))); ?></span>
      </a>

      <button type="button"
              id="tr-pdf-preview-btn"
              data-pdf-src="<?php echo tr_e($pdfStreamUrl); ?>"
              data-label-open="<?php echo tr_e($t['paper_preview_toggle']); ?>"
              data-label-close="<?php echo tr_e($t['paper_preview_hide']); ?>"
              aria-expanded="false"
              aria-controls="tr-pdf-viewer-panel"
              class="tr-btn-secondary">
        <?php echo tr_icon('eye', 'h-4 w-4'); ?>
        <span id="tr-pdf-preview-label"><?php echo tr_e($t['paper_preview_toggle']); ?></span>
      </button>

      <a href="#cite-paper" class="tr-btn-secondary">
        <?php echo tr_icon('quote', 'h-4 w-4'); ?>
        <span><?php echo tr_e($t['paper_citation_title']); ?></span>
      </a>
    </div>

    <div id="tr-pdf-viewer-panel" hidden class="mt-5 rounded-xl border border-stone-300 bg-white p-4">
      <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
        <span><?php echo tr_e($t['paper_preview_hint']); ?></span>
        <a href="<?php echo tr_e($pdfStreamUrl); ?>" target="_blank" rel="noopener" class="font-semibold text-navy-700 hover:underline">
          <?php echo tr_e($t['paper_download_pdf']); ?> &nearr;
        </a>
      </div>
      <div id="tr-pdf-frame-host" class="w-full overflow-hidden rounded-lg border border-stone-200 bg-sand"></div>
    </div>
  </header>

  <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
    <div class="min-w-0 lg:col-span-8">
      <section aria-labelledby="sec-abstract" class="tr-card p-6">
        <h2 id="sec-abstract" class="font-serif text-xl font-bold text-ink"><?php echo tr_e($t['paper_abstract']); ?></h2>
        <p class="mt-3 text-base leading-7 text-slateink break-words">
          <?php echo tr_e($displayAbstract); ?>
        </p>

        <?php if (count($takeaways) > 0): ?>
          <div class="mt-5 border-t border-stone-100 pt-5">
            <h3 class="text-sm font-bold uppercase tracking-wider text-navy-900"><?php echo tr_e($t['paper_takeaways']); ?></h3>
            <ul class="mt-3 space-y-2 text-sm leading-6 text-slateink">
              <?php foreach ($takeaways as $point): ?>
                <li class="flex items-start gap-2.5">
                  <span class="mt-1 shrink-0 text-navy-700"><?php echo tr_icon('check', 'h-4 w-4'); ?></span>
                  <span class="min-w-0 break-words"><?php echo tr_e((string) $point); ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
      </section>

      <?php if ($usedIndonesianSummary && $t['paper_full_text_note'] !== ''): ?>
        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-900">
          <?php echo tr_e($t['paper_full_text_note']); ?>
        </div>
      <?php endif; ?>

      <div class="tr-prose mt-6 min-w-0">
        <?php echo $bodyHtml; ?>
      </div>

      <!-- Citation Box -->
      <section id="cite-paper" aria-labelledby="sec-cite" class="tr-card mt-10 p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 id="sec-cite" class="font-serif text-xl font-bold text-ink"><?php echo tr_e($t['paper_citation_title']); ?></h2>
            <p class="mt-1 text-xs text-muted"><?php echo tr_e($t['paper_citation_sub']); ?></p>
          </div>
          <a href="<?php echo tr_e($bibUrl); ?>" data-track-bib="<?php echo tr_e($slug); ?>" class="tr-btn-secondary min-h-[38px] px-3 py-1.5 text-xs">
            <?php echo tr_icon('download', 'h-3.5 w-3.5'); ?>
            <span><?php echo tr_e($t['paper_download_bib']); ?></span>
          </a>
        </div>

        <div class="mt-4 flex flex-wrap gap-2" role="tablist" aria-label="Citation Formats">
          <button type="button" role="tab" aria-selected="true" data-cite-tab="apa" class="tr-cite-tab rounded-lg border border-navy-900 bg-navy-900 px-3 py-1.5 text-xs font-semibold text-white">APA</button>
          <button type="button" role="tab" aria-selected="false" data-cite-tab="ieee" class="tr-cite-tab rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-xs font-semibold text-slateink hover:bg-sand">IEEE</button>
          <button type="button" role="tab" aria-selected="false" data-cite-tab="bibtex" class="tr-cite-tab rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-xs font-semibold text-slateink hover:bg-sand">BibTeX</button>
        </div>

        <div class="mt-3 rounded-lg border border-stone-200 bg-sand p-4">
          <pre id="tr-cite-apa" class="tr-cite-pane whitespace-pre-wrap break-words font-mono text-xs leading-6 text-ink"><?php echo tr_e($citations['apa']); ?></pre>
          <pre id="tr-cite-ieee" hidden class="tr-cite-pane whitespace-pre-wrap break-words font-mono text-xs leading-6 text-ink"><?php echo tr_e($citations['ieee']); ?></pre>
          <pre id="tr-cite-bibtex" hidden class="tr-cite-pane overflow-x-auto whitespace-pre font-mono text-xs leading-6 text-ink"><?php echo tr_e($citations['bibtex']); ?></pre>
        </div>

        <div class="mt-3 flex items-center justify-end">
          <button type="button"
                  id="tr-copy-cite-btn"
                  data-label-default="<?php echo tr_e($t['paper_copy_btn']); ?>"
                  data-label-copied="<?php echo tr_e($t['paper_copied_btn']); ?>"
                  class="tr-btn-secondary min-h-[38px] px-3.5 py-1.5 text-xs">
            <?php echo tr_icon('copy', 'h-3.5 w-3.5'); ?>
            <span id="tr-copy-cite-label"><?php echo tr_e($t['paper_copy_btn']); ?></span>
          </button>
        </div>
      </section>
    </div>

    <aside class="min-w-0 space-y-6 lg:col-span-4">
      <div class="tr-card p-5">
        <h2 class="text-xs font-bold uppercase tracking-wider text-muted">Metadata</h2>
        <dl class="mt-4 space-y-3 text-sm">
          <div>
            <dt class="text-xs text-muted"><?php echo tr_e($t['paper_entity']); ?></dt>
            <dd class="mt-0.5 font-semibold text-ink break-words">
              <?php if (is_array($entity)): ?>
                <a href="<?php echo tr_e(tr_lang_url($lang, 'entities/' . (string) $entity['slug'])); ?>" class="text-navy-900 hover:underline"><?php echo tr_e((string) $entity['name']); ?></a>
              <?php else: ?>
                <?php echo tr_e((string) ($paper['publisher'] ?? TR_ORG_NAME)); ?>
              <?php endif; ?>
            </dd>
          </div>
          <div class="grid grid-cols-2 gap-3 border-t border-stone-100 pt-3">
            <div>
              <dt class="text-xs text-muted"><?php echo tr_e($t['paper_published_on']); ?></dt>
              <dd class="mt-0.5 font-mono text-xs text-ink"><?php echo tr_e((string) ($paper['published_date'] ?? '')); ?></dd>
            </div>
            <div>
              <dt class="text-xs text-muted"><?php echo tr_e($t['paper_updated_on']); ?></dt>
              <dd class="mt-0.5 font-mono text-xs text-ink"><?php echo tr_e((string) ($paper['updated_date'] ?? $paper['published_date'] ?? '')); ?></dd>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3 border-t border-stone-100 pt-3">
            <div>
              <dt class="text-xs text-muted"><?php echo tr_e($t['paper_version']); ?></dt>
              <dd class="mt-0.5 font-mono text-xs text-ink">v<?php echo tr_e((string) ($paper['version'] ?? '1.0')); ?></dd>
            </div>
            <div>
              <dt class="text-xs text-muted"><?php echo tr_e($t['paper_identifier']); ?></dt>
              <dd class="mt-0.5 font-mono text-xs text-ink break-all"><?php echo tr_e((string) ($paper['identifier'] ?? '-')); ?></dd>
            </div>
          </div>
          <?php if (!empty($paper['doi'])): ?>
            <div class="border-t border-stone-100 pt-3">
              <dt class="text-xs text-muted"><?php echo tr_e($t['paper_doi']); ?></dt>
              <dd class="mt-0.5 font-mono text-xs text-navy-700 break-all">
                <a href="https://doi.org/<?php echo tr_e((string) $paper['doi']); ?>" target="_blank" rel="noopener noreferrer" class="hover:underline">
                  <?php echo tr_e((string) $paper['doi']); ?>
                </a>
              </dd>
            </div>
          <?php endif; ?>
        </dl>

        <?php if (!empty($paper['keywords']) && is_array($paper['keywords'])): ?>
          <div class="mt-5 border-t border-stone-100 pt-4">
            <p class="text-xs font-semibold text-muted"><?php echo tr_e($t['paper_keywords']); ?></p>
            <div class="mt-2 flex flex-wrap gap-1.5">
              <?php foreach ($paper['keywords'] as $kw): ?>
                <a href="<?php echo tr_e(tr_lang_url($lang, 'papers') . '?q=' . urlencode((string) $kw)); ?>"
                   class="rounded-md border border-stone-200 bg-alabaster px-2 py-1 text-[11px] font-medium text-slateink hover:border-navy-200 hover:text-navy-900">
                  <?php echo tr_e((string) $kw); ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <?php if (count($headings) > 0): ?>
        <nav aria-label="Table of Contents" class="tr-card hidden p-5 lg:sticky lg:top-24 lg:block">
          <h2 class="text-xs font-bold uppercase tracking-wider text-muted">Contents</h2>
          <ul class="mt-3 space-y-2 text-xs">
            <?php foreach ($headings as $hd): ?>
              <li>
                <a href="#<?php echo tr_e($hd['id']); ?>" class="block text-slateink hover:text-navy-700 hover:underline">
                  <?php echo tr_e($hd['title']); ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </nav>
      <?php endif; ?>
    </aside>
  </div>

  <?php if (count($relatedPapers) > 0): ?>
    <section class="mt-14 border-t border-stone-200 pt-10">
      <h2 class="font-serif text-2xl font-bold text-ink"><?php echo tr_e($t['paper_related_title']); ?></h2>
      <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($relatedPapers as $rel): ?>
          <?php echo $app->renderPartial('paper-card', ['paper' => $rel, 'lang' => $lang, 't' => $t]); ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</article>
