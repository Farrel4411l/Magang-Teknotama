<?php
/**
 * TeknoResearch — Research Hub / Home Page
 */

declare(strict_types=1);

/** @var string $lang */
/** @var array<string, string> $t */
/** @var App $app */
/** @var list<array<string, mixed>> $featured */
/** @var list<array<string, mixed>> $recent */
/** @var list<array<string, mixed>> $entities */
/** @var list<array{name: string, slug: string, count: int}> $topics */
/** @var array{papers: int, topics: int, entities: int, authors: int} $stats */
?>
<section class="border-b border-stone-200 bg-white">
  <div class="tr-container py-12 sm:py-16 lg:py-20">
    <div class="max-w-3xl">
      <p class="font-mono text-xs font-semibold uppercase tracking-[0.16em] text-navy-700">
        <?php echo tr_e($t['hero_eyebrow']); ?>
      </p>
      <h1 class="mt-3 font-serif text-3xl font-bold leading-tight tracking-tight text-ink sm:text-4xl lg:text-5xl">
        <?php echo tr_e($t['hero_title']); ?>
      </h1>
      <p class="mt-4 text-base leading-7 text-slateink sm:text-lg">
        <?php echo tr_e($t['hero_subtitle']); ?>
      </p>

      <form action="<?php echo tr_e(tr_lang_url($lang, 'papers')); ?>" method="get" class="mt-7 flex flex-col gap-2.5 sm:flex-row">
        <label for="tr-hero-search" class="sr-only"><?php echo tr_e($t['hero_search_placeholder']); ?></label>
        <div class="relative flex-1 min-w-0">
          <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-muted">
            <?php echo tr_icon('search', 'h-4 w-4'); ?>
          </span>
          <input id="tr-hero-search"
                 name="q"
                 type="search"
                 placeholder="<?php echo tr_e($t['hero_search_placeholder']); ?>"
                 class="tr-input pl-10">
        </div>
        <button type="submit" class="tr-btn-primary shrink-0">
          <span><?php echo tr_e($t['hero_search_btn']); ?></span>
          <?php echo tr_icon('arrow-right', 'h-4 w-4'); ?>
        </button>
      </form>

      <div class="mt-6 flex flex-wrap items-center gap-3">
        <a href="<?php echo tr_e(tr_lang_url($lang, 'papers')); ?>" class="tr-btn-primary">
          <?php echo tr_icon('book', 'h-4 w-4'); ?>
          <span><?php echo tr_e($t['hero_cta_primary']); ?></span>
        </a>
        <a href="<?php echo tr_e(tr_lang_url($lang, 'about')); ?>" class="tr-btn-secondary">
          <span><?php echo tr_e($t['hero_cta_secondary']); ?></span>
        </a>
      </div>
    </div>

    <div class="mt-12 grid grid-cols-2 gap-4 border-t border-stone-200 pt-8 sm:grid-cols-4">
      <div class="min-w-0">
        <p class="font-serif text-3xl font-bold text-ink"><?php echo (int) $stats['papers']; ?></p>
        <p class="mt-1 text-xs font-medium uppercase tracking-wider text-muted"><?php echo tr_e($t['stats_publications']); ?></p>
      </div>
      <div class="min-w-0">
        <p class="font-serif text-3xl font-bold text-ink"><?php echo (int) $stats['topics']; ?></p>
        <p class="mt-1 text-xs font-medium uppercase tracking-wider text-muted"><?php echo tr_e($t['stats_topics']); ?></p>
      </div>
      <div class="min-w-0">
        <p class="font-serif text-3xl font-bold text-ink"><?php echo (int) $stats['entities']; ?></p>
        <p class="mt-1 text-xs font-medium uppercase tracking-wider text-muted"><?php echo tr_e($t['stats_entities']); ?></p>
      </div>
      <div class="min-w-0">
        <p class="font-serif text-3xl font-bold text-ink"><?php echo (int) $stats['authors']; ?></p>
        <p class="mt-1 text-xs font-medium uppercase tracking-wider text-muted"><?php echo tr_e($t['stats_authors']); ?></p>
      </div>
    </div>
  </div>
</section>

<?php if (count($featured) > 0): ?>
<section class="tr-container pt-12">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <h2 class="font-serif text-2xl font-bold text-ink sm:text-3xl"><?php echo tr_e($t['home_featured_title']); ?></h2>
      <p class="mt-1 text-sm text-muted"><?php echo tr_e($t['home_featured_sub']); ?></p>
    </div>
    <a href="<?php echo tr_e(tr_lang_url($lang, 'papers')); ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-900 hover:text-navy-700">
      <span><?php echo tr_e($t['home_view_all']); ?></span>
      <?php echo tr_icon('arrow-right', 'h-4 w-4'); ?>
    </a>
  </div>

  <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
    <?php foreach ($featured as $paper): ?>
      <?php echo $app->renderPartial('paper-card', ['paper' => $paper, 'lang' => $lang, 't' => $t]); ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="tr-container pt-12">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <h2 class="font-serif text-2xl font-bold text-ink sm:text-3xl"><?php echo tr_e($t['home_recent_title']); ?></h2>
    <a href="<?php echo tr_e(tr_lang_url($lang, 'papers')); ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-900 hover:text-navy-700">
      <span><?php echo tr_e($t['home_view_all']); ?></span>
      <?php echo tr_icon('arrow-right', 'h-4 w-4'); ?>
    </a>
  </div>

  <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($recent as $paper): ?>
      <?php echo $app->renderPartial('paper-card', ['paper' => $paper, 'lang' => $lang, 't' => $t]); ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="tr-container pt-12">
  <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
    <div class="tr-card min-w-0 p-6 lg:col-span-7">
      <h2 class="font-serif text-xl font-bold text-ink"><?php echo tr_e($t['home_entities_title']); ?></h2>
      <p class="mt-1 text-sm text-muted"><?php echo tr_e($t['home_entities_sub']); ?></p>
      <div class="mt-5 space-y-3">
        <?php foreach ($entities as $ent):
            $typeKey = 'entity_type_' . (($ent['type'] ?? 'parent') === 'research_lab' ? 'lab' : ($ent['type'] ?? 'parent'));
            $typeLabel = $t[$typeKey] ?? $t['entity_type_parent'];
        ?>
          <a href="<?php echo tr_e(tr_lang_url($lang, 'entities/' . (string) $ent['slug'])); ?>"
             class="flex items-start justify-between gap-4 rounded-lg border border-stone-200 bg-alabaster p-4 transition-colors hover:border-navy-200 hover:bg-white">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="font-semibold text-ink break-words"><?php echo tr_e((string) $ent['name']); ?></span>
                <span class="tr-badge-navy"><?php echo tr_e($typeLabel); ?></span>
              </div>
              <p class="mt-1 text-xs leading-5 text-muted break-words">
                <?php echo tr_e((string) ($ent['tagline'][$lang] ?? $ent['tagline']['en'] ?? '')); ?>
              </p>
            </div>
            <?php echo tr_icon('arrow-right', 'mt-1 h-4 w-4 shrink-0 text-muted'); ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="flex min-w-0 flex-col gap-6 lg:col-span-5">
      <div class="tr-card p-6">
        <h2 class="font-serif text-xl font-bold text-ink"><?php echo tr_e($t['home_topics_title']); ?></h2>
        <div class="mt-4 flex flex-wrap gap-2">
          <?php foreach ($topics as $tp): ?>
            <a href="<?php echo tr_e(tr_lang_url($lang, 'papers') . '?topic=' . urlencode($tp['slug'])); ?>"
               class="inline-flex items-center gap-1.5 rounded-full border border-stone-200 bg-alabaster px-3 py-1.5 text-xs font-medium text-slateink hover:border-navy-300 hover:bg-navy-50 hover:text-navy-900">
              <span><?php echo tr_e($tp['name']); ?></span>
              <span class="font-mono text-[11px] text-muted"><?php echo (int) $tp['count']; ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="rounded-xl border border-navy-200 bg-navy-50/70 p-6">
        <div class="flex items-center gap-2 text-navy-900">
          <?php echo tr_icon('shield', 'h-5 w-5 shrink-0'); ?>
          <h2 class="font-serif text-lg font-bold"><?php echo tr_e($t['home_studio_cta_title']); ?></h2>
        </div>
        <p class="mt-2 text-sm leading-6 text-slateink">
          <?php echo tr_e($t['home_studio_cta_desc']); ?>
        </p>
        <div class="mt-4">
          <a href="<?php echo tr_e(tr_url('admin/')); ?>" rel="nofollow" class="tr-btn-primary">
            <?php echo tr_icon('lock', 'h-4 w-4'); ?>
            <span><?php echo tr_e($t['home_studio_cta_btn']); ?></span>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>
