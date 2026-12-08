<?php
/**
 * TeknoTools — Category Listing Page (PHP 8.3-strict)
 */

declare(strict_types=1);

$t = $tktI18n[$lang];
$catLabel = $matchedCategory['labels'][$lang];
$catIntro = $matchedCategory['seo'][$lang]['intro'] ?? '';
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-8">
    <!-- Breadcrumb -->
    <nav aria-label="Breadcrumb" class="text-xs text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-1.5">
        <a href="/" class="hover:text-brand-600"><?php echo tkt_e($t['breadcrumb_home']); ?></a>
        <span>/</span>
        <a href="<?php echo tkt_e(tkt_url($lang)); ?>" class="hover:text-brand-600"><?php echo tkt_e($t['breadcrumb_hub']); ?></a>
        <span>/</span>
        <span class="font-bold text-brand-600 dark:text-brand-400"><?php echo tkt_e($catLabel); ?></span>
    </nav>

    <!-- Category Header -->
    <section class="tkt-card p-6 sm:p-8 space-y-3">
        <div class="inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-brand-600 dark:text-brand-400">
            <?php echo tkt_icon($matchedCategory['icon'], 'w-4 h-4'); ?>
            <span><?php echo tkt_e($t['nav_categories']); ?></span>
        </div>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-950 dark:text-white">
            <?php echo tkt_e($catLabel); ?>
        </h1>
        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 max-w-3xl leading-relaxed">
            <?php echo tkt_e($catIntro); ?>
        </p>
    </section>

    <!-- Category Tools Grid -->
    <?php if (count($categoryTools) > 0): ?>
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <?php foreach ($categoryTools as $toolCardItem): ?>
            <?php require TKT_TOOLS_ROOT . '/views/partials/tool_card.php'; ?>
        <?php endforeach; ?>
    </section>
    <?php else: ?>
    <div class="tkt-card p-8 text-center text-sm text-slate-500 dark:text-slate-400">
        <?php echo tkt_e($t['empty_category']); ?>
    </div>
    <?php endif; ?>

    <!-- Other Categories -->
    <section class="tkt-card p-6 space-y-4">
        <h2 class="text-base font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['nav_categories']); ?></h2>
        <div class="flex flex-wrap gap-2.5">
            <?php foreach ($activeCategories as $otherCat): ?>
            <a href="<?php echo tkt_e(tkt_category_url($lang, $otherCat)); ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border text-xs font-bold <?php echo $otherCat['id'] === $matchedCategory['id'] ? 'bg-brand-600 text-white border-brand-600' : 'bg-slate-50 dark:bg-tech-dark border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-brand-400'; ?>">
                <?php echo tkt_icon($otherCat['icon'], 'w-3.5 h-3.5'); ?>
                <span><?php echo tkt_e($otherCat['labels'][$lang]); ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>
