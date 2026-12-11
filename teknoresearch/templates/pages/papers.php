<?php
/**
 * TeknoResearch — Multi-Filter Publication Catalog
 */

declare(strict_types=1);

/** @var string $lang */
/** @var array<string, string> $t */
/** @var App $app */
/** @var list<array{label: string, url: ?string}> $breadcrumbs */
/** @var list<array<string, mixed>> $papers */
/** @var int $totalCount */
/** @var int $page */
/** @var int $totalPages */
/** @var array<string, string> $filters */
/** @var list<array<string, mixed>> $entities */
/** @var list<array{name: string, slug: string, count: int}> $topics */
/** @var list<array{year: string, count: int}> $years */

$catalogBase = tr_lang_url($lang, 'papers');
$buildPageUrl = static function (int $targetPage) use ($catalogBase, $filters): string {
    $params = array_filter($filters, static fn (string $v): bool => $v !== '' && $v !== 'newest');
    if ($targetPage > 1) {
        $params['page'] = (string) $targetPage;
    }
    return $catalogBase . (count($params) > 0 ? '?' . http_build_query($params) : '');
};
?>
<section class="tr-container pt-8 sm:pt-10">
  <?php echo $app->renderPartial('breadcrumbs', ['breadcrumbs' => $breadcrumbs]); ?>

  <div class="max-w-3xl">
    <h1 class="font-serif text-3xl font-bold tracking-tight text-ink sm:text-4xl">
      <?php echo tr_e($t['catalog_title']); ?>
    </h1>
    <p class="mt-2.5 text-base leading-7 text-slateink">
      <?php echo tr_e($t['catalog_sub']); ?>
    </p>
  </div>

  <form id="tr-catalog-filter-form" action="<?php echo tr_e($catalogBase); ?>" method="get" class="tr-card mt-7 p-4 sm:p-5">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
      <div class="min-w-0 sm:col-span-2">
        <label for="f-q" class="mb-1 block text-xs font-semibold text-muted"><?php echo tr_e($t['filter_search_label']); ?></label>
        <input id="f-q" name="q" type="search" value="<?php echo tr_e($filters['q']); ?>" placeholder="<?php echo tr_e($t['hero_search_placeholder']); ?>" class="tr-input">
      </div>

      <div class="min-w-0">
        <label for="f-entity" class="mb-1 block text-xs font-semibold text-muted"><?php echo tr_e($t['filter_entity_label']); ?></label>
        <select id="f-entity" name="entity" class="tr-input" data-auto-submit>
          <option value=""><?php echo tr_e($t['filter_all']); ?></option>
          <?php foreach ($entities as $ent):
              $sel = ($filters['entity'] === $ent['id'] || $filters['entity'] === $ent['slug']) ? ' selected' : '';
          ?>
            <option value="<?php echo tr_e((string) $ent['slug']); ?>"<?php echo $sel; ?>>
              <?php echo tr_e((string) $ent['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="min-w-0">
        <label for="f-topic" class="mb-1 block text-xs font-semibold text-muted"><?php echo tr_e($t['filter_topic_label']); ?></label>
        <select id="f-topic" name="topic" class="tr-input" data-auto-submit>
          <option value=""><?php echo tr_e($t['filter_all']); ?></option>
          <?php foreach ($topics as $tp):
              $sel = ($filters['topic'] === $tp['slug'] || strtolower($filters['topic']) === strtolower($tp['name'])) ? ' selected' : '';
          ?>
            <option value="<?php echo tr_e($tp['slug']); ?>"<?php echo $sel; ?>>
              <?php echo tr_e($tp['name']); ?> (<?php echo (int) $tp['count']; ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="min-w-0">
        <label for="f-type" class="mb-1 block text-xs font-semibold text-muted"><?php echo tr_e($t['filter_type_label']); ?></label>
        <select id="f-type" name="type" class="tr-input" data-auto-submit>
          <option value=""><?php echo tr_e($t['filter_all']); ?></option>
          <?php foreach (TR_DOC_TYPES as $tKey => $tLabels):
              $sel = ($filters['type'] === $tKey) ? ' selected' : '';
          ?>
            <option value="<?php echo tr_e($tKey); ?>"<?php echo $sel; ?>>
              <?php echo tr_e($tLabels[$lang] ?? $tLabels['en']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="min-w-0">
        <label for="f-year" class="mb-1 block text-xs font-semibold text-muted"><?php echo tr_e($t['filter_year_label']); ?></label>
        <select id="f-year" name="year" class="tr-input" data-auto-submit>
          <option value=""><?php echo tr_e($t['filter_all']); ?></option>
          <?php foreach ($years as $yr):
              $sel = ($filters['year'] === $yr['year']) ? ' selected' : '';
          ?>
            <option value="<?php echo tr_e($yr['year']); ?>"<?php echo $sel; ?>>
              <?php echo tr_e($yr['year']); ?> (<?php echo (int) $yr['count']; ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-3">
      <div class="flex flex-wrap items-center gap-2">
        <label for="f-sort" class="text-xs font-semibold text-muted"><?php echo tr_e($t['filter_sort_label']); ?>:</label>
        <select id="f-sort" name="sort" class="rounded-lg border border-stone-300 bg-white px-2.5 py-1.5 text-xs font-medium text-ink" data-auto-submit>
          <option value="newest"<?php echo $filters['sort'] === 'newest' ? ' selected' : ''; ?>><?php echo tr_e($t['sort_newest']); ?></option>
          <option value="oldest"<?php echo $filters['sort'] === 'oldest' ? ' selected' : ''; ?>><?php echo tr_e($t['sort_oldest']); ?></option>
          <option value="title"<?php echo $filters['sort'] === 'title' ? ' selected' : ''; ?>><?php echo tr_e($t['sort_title_az']); ?></option>
        </select>
        <span class="ml-2 text-xs text-muted">
          <?php echo tr_e($t['catalog_showing']); ?> <strong><?php echo count($papers); ?></strong> <?php echo tr_e($t['catalog_of']); ?> <strong><?php echo (int) $totalCount; ?></strong> <?php echo tr_e($t['catalog_results']); ?>
        </span>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <a href="<?php echo tr_e($catalogBase); ?>" class="tr-btn-secondary min-h-[38px] px-3 py-1.5 text-xs">
          <?php echo tr_e($t['filter_reset']); ?>
        </a>
        <button type="submit" class="tr-btn-primary min-h-[38px] px-3.5 py-1.5 text-xs">
          <?php echo tr_icon('filter', 'h-3.5 w-3.5'); ?>
          <span><?php echo tr_e($t['filter_apply']); ?></span>
        </button>
      </div>
    </div>
  </form>

  <?php if (count($papers) === 0): ?>
    <div class="tr-card mt-8 p-10 text-center">
      <h2 class="font-serif text-xl font-bold text-ink"><?php echo tr_e($t['catalog_empty_title']); ?></h2>
      <p class="mt-2 text-sm text-muted"><?php echo tr_e($t['catalog_empty_desc']); ?></p>
      <a href="<?php echo tr_e($catalogBase); ?>" class="tr-btn-secondary mt-5"><?php echo tr_e($t['filter_reset']); ?></a>
    </div>
  <?php else: ?>
    <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($papers as $paper): ?>
        <?php echo $app->renderPartial('paper-card', ['paper' => $paper, 'lang' => $lang, 't' => $t]); ?>
      <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav aria-label="Pagination" class="mt-10 flex flex-wrap items-center justify-center gap-2">
        <?php for ($p = 1; $p <= $totalPages; $p++):
            $activeCls = $p === $page
                ? 'bg-navy-900 text-white border-navy-900'
                : 'bg-white text-ink border-stone-300 hover:bg-sand';
        ?>
          <a href="<?php echo tr_e($buildPageUrl($p)); ?>"
             class="inline-flex h-10 min-w-[40px] items-center justify-center rounded-lg border px-3 text-sm font-semibold <?php echo $activeCls; ?>"
             <?php echo $p === $page ? 'aria-current="page"' : ''; ?>>
            <?php echo $p; ?>
          </a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
