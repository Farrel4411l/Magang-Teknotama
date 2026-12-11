<?php
/**
 * TeknoResearch — Entity / Subsidiary Detail Page
 */

declare(strict_types=1);

/** @var string $lang */
/** @var array<string, string> $t */
/** @var App $app */
/** @var list<array{label: string, url: ?string}> $breadcrumbs */
/** @var array<string, mixed> $entity */
/** @var list<array<string, mixed>> $papers */

$typeKey = 'entity_type_' . (($entity['type'] ?? 'parent') === 'research_lab' ? 'lab' : ($entity['type'] ?? 'parent'));
$typeLabel = $t[$typeKey] ?? $t['entity_type_parent'];
$logoFile = trim((string) ($entity['logo'] ?? ''));
?>
<section class="tr-container pt-8 sm:pt-10">
  <?php echo $app->renderPartial('breadcrumbs', ['breadcrumbs' => $breadcrumbs]); ?>

  <div class="tr-card p-6 sm:p-8">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
      <div class="flex min-w-0 items-start gap-4">
        <?php if ($logoFile !== ''): ?>
          <img src="<?php echo tr_e(tr_url('media/' . $logoFile)); ?>" alt="" class="h-16 w-16 shrink-0 rounded-xl border border-stone-200 object-contain bg-white p-1.5">
        <?php else: ?>
          <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl border border-navy-200 bg-navy-50 text-navy-900">
            <?php echo tr_icon('building', 'h-8 w-8'); ?>
          </div>
        <?php endif; ?>
        <div class="min-w-0">
          <span class="tr-badge-navy"><?php echo tr_e($typeLabel); ?></span>
          <h1 class="mt-2 font-serif text-3xl font-bold tracking-tight text-ink sm:text-4xl break-words">
            <?php echo tr_e((string) $entity['name']); ?>
          </h1>
          <p class="mt-1.5 text-sm font-medium text-muted break-words">
            <?php echo tr_e((string) ($entity['tagline'][$lang] ?? $entity['tagline']['en'] ?? '')); ?>
          </p>
        </div>
      </div>

      <?php if (!empty($entity['website'])): ?>
        <a href="<?php echo tr_e((string) $entity['website']); ?>" target="_blank" rel="noopener noreferrer" class="tr-btn-secondary shrink-0">
          <span><?php echo tr_e($t['entity_website']); ?></span>
          <?php echo tr_icon('arrow-up-right', 'h-4 w-4'); ?>
        </a>
      <?php endif; ?>
    </div>

    <p class="mt-5 max-w-3xl text-base leading-7 text-slateink break-words">
      <?php echo tr_e((string) ($entity['description'][$lang] ?? $entity['description']['en'] ?? '')); ?>
    </p>

    <?php if (!empty($entity['research_focus']) && is_array($entity['research_focus'])): ?>
      <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-4">
        <span class="text-xs font-semibold uppercase tracking-wider text-muted"><?php echo tr_e($t['entity_focus_label']); ?>:</span>
        <?php foreach ($entity['research_focus'] as $focus): ?>
          <span class="tr-badge"><?php echo tr_e((string) $focus); ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="mt-10">
    <h2 class="font-serif text-2xl font-bold text-ink"><?php echo tr_e($t['entity_papers_title']); ?> (<?php echo count($papers); ?>)</h2>
    <?php if (count($papers) === 0): ?>
      <p class="mt-3 text-sm text-muted"><?php echo tr_e($t['entity_no_papers']); ?></p>
    <?php else: ?>
      <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($papers as $paper): ?>
          <?php echo $app->renderPartial('paper-card', ['paper' => $paper, 'lang' => $lang, 't' => $t]); ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
