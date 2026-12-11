<?php
/**
 * TeknoResearch — Group Entities & Subsidiaries Directory
 */

declare(strict_types=1);

/** @var string $lang */
/** @var array<string, string> $t */
/** @var App $app */
/** @var list<array{label: string, url: ?string}> $breadcrumbs */
/** @var list<array<string, mixed>> $entities */
/** @var array<string, int> $paperCounts */

$subsidiaries = array_values(array_filter($entities, static fn (array $e): bool => ($e['type'] ?? 'parent') !== 'parent'));
?>
<section class="tr-container pt-8 sm:pt-10">
  <?php echo $app->renderPartial('breadcrumbs', ['breadcrumbs' => $breadcrumbs]); ?>

  <div class="max-w-3xl">
    <h1 class="font-serif text-3xl font-bold tracking-tight text-ink sm:text-4xl">
      <?php echo tr_e($t['entities_title']); ?>
    </h1>
    <p class="mt-2.5 text-base leading-7 text-slateink">
      <?php echo tr_e($t['entities_sub']); ?>
    </p>
  </div>

  <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2">
    <?php foreach ($entities as $ent):
        $typeKey = 'entity_type_' . (($ent['type'] ?? 'parent') === 'research_lab' ? 'lab' : ($ent['type'] ?? 'parent'));
        $typeLabel = $t[$typeKey] ?? $t['entity_type_parent'];
        $count = $paperCounts[(string) $ent['id']] ?? 0;
        $entUrl = tr_lang_url($lang, 'entities/' . (string) $ent['slug']);
        $logoFile = trim((string) ($ent['logo'] ?? ''));
    ?>
      <article class="tr-card flex h-full min-w-0 flex-col justify-between p-6 hover:border-navy-200">
        <div class="min-w-0">
          <div class="flex items-start justify-between gap-4">
            <div class="flex min-w-0 items-center gap-3">
              <?php if ($logoFile !== ''): ?>
                <img src="<?php echo tr_e(tr_url('media/' . $logoFile)); ?>" alt="" class="h-12 w-12 shrink-0 rounded-lg border border-stone-200 object-contain bg-white p-1">
              <?php else: ?>
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-navy-200 bg-navy-50 text-navy-900">
                  <?php echo tr_icon('building', 'h-6 w-6'); ?>
                </div>
              <?php endif; ?>
              <div class="min-w-0">
                <span class="tr-badge-navy"><?php echo tr_e($typeLabel); ?></span>
                <h2 class="mt-1.5 font-serif text-xl font-bold text-ink break-words">
                  <a href="<?php echo tr_e($entUrl); ?>" class="hover:text-navy-700"><?php echo tr_e((string) $ent['name']); ?></a>
                </h2>
              </div>
            </div>
            <span class="shrink-0 rounded-lg border border-stone-200 bg-sand px-2.5 py-1 font-mono text-xs font-semibold text-ink">
              <?php echo (int) $count; ?> <?php echo tr_e($t['entity_pubs_label']); ?>
            </span>
          </div>

          <p class="mt-4 text-sm leading-6 text-slateink break-words">
            <?php echo tr_e((string) ($ent['description'][$lang] ?? $ent['description']['en'] ?? '')); ?>
          </p>

          <?php if (!empty($ent['research_focus']) && is_array($ent['research_focus'])): ?>
            <div class="mt-4 flex flex-wrap gap-1.5">
              <?php foreach ($ent['research_focus'] as $focus): ?>
                <span class="tr-badge"><?php echo tr_e((string) $focus); ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-4">
          <a href="<?php echo tr_e($entUrl); ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-900 hover:text-navy-700">
            <span><?php echo tr_e($t['entity_papers_title']); ?></span>
            <?php echo tr_icon('arrow-right', 'h-4 w-4'); ?>
          </a>
          <?php if (!empty($ent['website'])): ?>
            <a href="<?php echo tr_e((string) $ent['website']); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-medium text-muted hover:text-ink">
              <span><?php echo tr_e($t['entity_website']); ?></span>
              <?php echo tr_icon('arrow-up-right', 'h-3.5 w-3.5'); ?>
            </a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>

    <?php if (count($subsidiaries) === 0): ?>
      <div class="flex min-w-0 flex-col justify-between rounded-xl border border-dashed border-stone-300 bg-white p-6">
        <div>
          <span class="tr-badge"><?php echo tr_e($t['entity_type_subsidiary']); ?></span>
          <h2 class="mt-3 font-serif text-xl font-bold text-ink"><?php echo tr_e($t['entity_no_subs_title']); ?></h2>
          <p class="mt-2 text-sm leading-6 text-muted"><?php echo tr_e($t['entity_no_subs_desc']); ?></p>
        </div>
        <div class="mt-6">
          <a href="<?php echo tr_e(tr_url('admin/')); ?>" rel="nofollow" class="tr-btn-secondary">
            <?php echo tr_icon('plus', 'h-4 w-4'); ?>
            <span><?php echo tr_e($t['home_studio_cta_btn']); ?></span>
          </a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
