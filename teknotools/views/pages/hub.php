<?php
/**
 * TeknoTools — Bilingual Catalog Hub View (PHP 8.3-strict)
 */

declare(strict_types=1);

$t = $tktI18n[$lang];
?>
<?php if (is_array($tktPromoBanner ?? null) && !empty($tktPromoBanner['show_hero_card'])): ?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6">
    <?php tkt_render_promo_hero_card($tktPromoBanner, $lang); ?>
</div>
<?php endif; ?>

<!-- Hero & Search Section -->
<section class="border-b border-slate-200/80 dark:border-slate-800 bg-white dark:bg-tech-dark/70">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-6">
        <div class="max-w-3xl space-y-4">
            <span class="tkt-badge-privacy">
                <?php echo tkt_icon('shield-check', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($t['hero_badge']); ?></span>
            </span>

            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-slate-950 dark:text-white leading-tight">
                <?php echo $t['hero_title']; ?>
            </h1>

            <p class="text-sm sm:text-base lg:text-lg text-slate-600 dark:text-slate-300 leading-relaxed">
                <?php echo tkt_e($t['hero_subtitle']); ?>
            </p>
        </div>

        <!-- Inline Quick Search & Action Bar -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 max-w-4xl pt-1">
            <div class="relative flex-1">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <?php echo tkt_icon('search', 'w-4 h-4'); ?>
                </span>
                <input
                    id="hub-search-input"
                    type="search"
                    autocomplete="off"
                    placeholder="<?php echo tkt_e($t['hero_search_ph']); ?>"
                    aria-label="<?php echo tkt_e($t['nav_search_btn']); ?>"
                    class="tkt-input pl-10 pr-16 h-12"
                >
                <button type="button" data-open-search class="hidden sm:inline-flex items-center px-2 py-1 text-[11px] font-mono rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2">
                    <?php echo tkt_e($t['nav_search_kbd']); ?>
                </button>
            </div>
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5">
                <a href="#tkt-catalog-heading" class="tkt-btn-primary h-12 flex-1 sm:flex-initial whitespace-nowrap">
                    <?php echo tkt_icon('zap', 'w-4 h-4'); ?>
                    <span><?php echo tkt_e($t['hero_cta_explore']); ?></span>
                </a>
                <a href="<?php echo tkt_e(tkt_url($lang, 'request-tool')); ?>" class="tkt-btn-secondary h-12 flex-1 sm:flex-initial whitespace-nowrap">
                    <?php echo tkt_icon('plus', 'w-4 h-4 text-brand-600 dark:text-brand-400'); ?>
                    <span><?php echo tkt_e($t['hero_cta_request']); ?></span>
                </a>
            </div>
        </div>

        <!-- Instant Category Filter Chips -->
        <div class="flex items-center gap-2 flex-wrap pt-1" role="group" aria-label="<?php echo tkt_e($t['nav_categories']); ?>">
            <button type="button" data-cat-filter="all" aria-pressed="true" class="tkt-cat-chip min-h-[38px] px-4 py-1.5 rounded-full text-xs font-bold bg-brand-600 text-white border border-brand-600 transition-colors">
                <?php echo tkt_e($t['filter_all']); ?> (<?php echo count($tktActiveTools); ?>)
            </button>
            <?php foreach ($activeCategories as $cat): ?>
            <button type="button" data-cat-filter="<?php echo tkt_e($cat['id']); ?>" aria-pressed="false" class="tkt-cat-chip min-h-[38px] px-4 py-1.5 rounded-full text-xs font-semibold bg-slate-100 dark:bg-tech-card text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 hover:border-brand-400 transition-colors">
                <?php echo tkt_e($cat['labels'][$lang]); ?> (<?php echo (int) $cat['_count']; ?>)
            </button>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-10">

    <!-- Dynamic Pinned Favorites (localStorage, tersembunyi bila kosong) -->
    <section id="tkt-favorites-section" hidden aria-hidden="true" class="hidden space-y-4">
        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
            <?php echo tkt_icon('bookmark', 'w-4 h-4 text-brand-600 dark:text-brand-400'); ?>
            <span><?php echo tkt_e($t['section_favorites']); ?></span>
        </h2>
        <div id="tkt-favorites-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4"></div>
    </section>

    <!-- Dynamic Recently Used (localStorage, tersembunyi bila kosong) -->
    <section id="tkt-recent-section" hidden aria-hidden="true" class="hidden space-y-3">
        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 flex items-center gap-2">
            <?php echo tkt_icon('clock', 'w-4 h-4'); ?>
            <span><?php echo tkt_e($t['section_recent']); ?></span>
        </h2>
        <div id="tkt-recent-list" class="flex flex-wrap gap-2.5"></div>
    </section>

    <!-- Main Tools Grid -->
    <section aria-labelledby="tkt-catalog-heading" class="space-y-5">
        <div class="flex items-center justify-between gap-4">
            <h2 id="tkt-catalog-heading" class="text-xl sm:text-2xl font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($t['section_all_tools']); ?>
            </h2>
            <span id="hub-tools-count" class="text-xs font-bold text-slate-500 dark:text-slate-400">
                <?php echo count($tktActiveTools); ?> / <?php echo count($tktActiveTools); ?>
            </span>
        </div>

        <div id="hub-tools-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ($tktActiveTools as $toolCardItem): ?>
                <?php require TKT_TOOLS_ROOT . '/views/partials/tool_card.php'; ?>
            <?php endforeach; ?>
        </div>

        <p id="hub-empty-state" class="hidden text-center py-10 text-sm text-slate-500 dark:text-slate-400 tkt-card">
            <?php echo tkt_e($t['search_empty']); ?>
        </p>
    </section>

    <?php tkt_render_ad_slot('hub_mid', $lang, $tktI18n, $seo, $tktCurrentUser); ?>

    <!-- Editorial Context Block (Anti-Thin-Content Hub) -->
    <section class="tkt-card p-6 sm:p-8 space-y-4">
        <h2 class="text-lg sm:text-xl font-extrabold text-slate-950 dark:text-white">
            <?php echo tkt_e($t['hub_seo_title']); ?>
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
            <p><?php echo tkt_e($t['hub_seo_body_1']); ?></p>
            <p><?php echo tkt_e($t['hub_seo_body_2']); ?></p>
        </div>
        <div class="pt-2 flex flex-wrap gap-3">
            <?php foreach ($activeCategories as $cat): ?>
            <a href="<?php echo tkt_e(tkt_category_url($lang, $cat)); ?>" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-600 dark:text-brand-400 hover:underline">
                <span><?php echo tkt_e($cat['labels'][$lang]); ?></span>
                <?php echo tkt_icon('chevron-right', 'w-3.5 h-3.5'); ?>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>
