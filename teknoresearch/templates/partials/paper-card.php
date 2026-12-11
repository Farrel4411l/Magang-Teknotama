<?php
/**
 * TeknoResearch — Editorial Publication Card Partial
 */

declare(strict_types=1);

/** @var array<string, mixed> $paper */
/** @var string $lang */
/** @var array<string, string> $t */

$slug = (string) ($paper['slug'] ?? '');
$paperUrl = tr_lang_url($lang, 'papers/' . $slug);
$pdfUrl = tr_url('papers/' . $slug . '/paper.pdf');
$displayTitle = ($lang === 'id' && !empty($paper['title_id'])) ? (string) $paper['title_id'] : (string) ($paper['title'] ?? '');
$displayAbstract = ($lang === 'id' && !empty($paper['abstract_id'])) ? (string) $paper['abstract_id'] : (string) ($paper['abstract'] ?? '');
$typeLabel = tr_doc_type_label((string) ($paper['type'] ?? 'technical-whitepaper'), $lang);
$entity = $paper['_entity'] ?? null;
$entityName = is_array($entity) ? (string) ($entity['short_name'] ?? $entity['name'] ?? TR_ORG_NAME) : TR_ORG_NAME;
$authors = (array) ($paper['_authors'] ?? []);
?>
<article class="tr-card flex h-full min-w-0 flex-col justify-between p-5 hover:border-navy-200">
  <div class="min-w-0">
    <div class="flex flex-wrap items-center gap-2">
      <span class="tr-badge-navy"><?php echo tr_e($typeLabel); ?></span>
      <span class="tr-badge"><?php echo tr_e($entityName); ?></span>
      <span class="ml-auto font-mono text-xs text-muted"><?php echo tr_e(tr_format_date((string) ($paper['published_date'] ?? ''), $lang)); ?></span>
    </div>

    <h3 class="mt-3 font-serif text-xl font-semibold leading-snug text-ink break-words">
      <a href="<?php echo tr_e($paperUrl); ?>" class="hover:text-navy-700">
        <?php echo tr_e($displayTitle); ?>
      </a>
    </h3>

    <p class="mt-2.5 line-clamp-3 text-sm leading-6 text-slateink break-words">
      <?php echo tr_e(tr_truncate($displayAbstract, 185)); ?>
    </p>
  </div>

  <div class="mt-5 border-t border-stone-100 pt-4">
    <div class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
      <?php foreach ($authors as $idx => $au): ?>
        <?php if ($idx > 0): ?><span aria-hidden="true">&middot;</span><?php endif; ?>
        <a href="<?php echo tr_e(tr_lang_url($lang, 'authors/' . (string) $au['slug'])); ?>" class="font-medium text-slateink hover:text-navy-700 hover:underline">
          <?php echo tr_e((string) $au['name']); ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
      <a href="<?php echo tr_e($paperUrl); ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-900 hover:text-navy-700">
        <span><?php echo tr_e($t['paper_read_article']); ?></span>
        <?php echo tr_icon('arrow-right', 'h-4 w-4'); ?>
      </a>
      <a href="<?php echo tr_e($pdfUrl); ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-md border border-stone-200 bg-alabaster px-2.5 py-1 font-mono text-xs font-medium text-slateink hover:border-stone-300 hover:text-ink">
        <?php echo tr_icon('download', 'h-3.5 w-3.5'); ?>
        <span>PDF</span>
      </a>
    </div>
  </div>
</article>
