<?php
/**
 * TeknoTools — Global Quick Search Modal (Ctrl+K) (PHP 8.3-strict)
 */

declare(strict_types=1);

$lang = $seo['lang'] ?? TKT_DEFAULT_LANG;
$t    = $tktI18n[$lang];
?>
<div id="tkt-search-modal" role="dialog" aria-modal="true" aria-labelledby="tkt-search-title" class="hidden fixed inset-0 z-[60] bg-slate-950/60 backdrop-blur-sm p-4 sm:pt-20 overflow-y-auto">
    <div class="max-w-xl mx-auto tkt-card overflow-hidden shadow-2xl">
        <div class="flex items-center gap-3 px-4 py-3 border-b border-slate-200 dark:border-slate-800">
            <?php echo tkt_icon('search', 'w-5 h-5 text-brand-600 dark:text-brand-400 flex-shrink-0'); ?>
            <h2 id="tkt-search-title" class="sr-only"><?php echo tkt_e($t['search_title']); ?></h2>
            <input
                id="tkt-modal-search-input"
                type="search"
                autocomplete="off"
                placeholder="<?php echo tkt_e($t['hero_search_ph']); ?>"
                class="w-full bg-transparent text-sm sm:text-base text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none"
            >
            <button type="button" id="tkt-search-close" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="Close">
                <?php echo tkt_icon('x', 'w-4 h-4'); ?>
            </button>
        </div>

        <ul id="tkt-modal-search-results" class="max-h-80 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/80 p-2"></ul>

        <div class="px-4 py-2.5 bg-slate-50 dark:bg-tech-dark/80 border-t border-slate-200 dark:border-slate-800 text-[11px] text-slate-500 dark:text-slate-400 flex items-center justify-between gap-2">
            <span><?php echo tkt_e($t['search_hint']); ?></span>
            <kbd class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono text-[10px]">Esc</kbd>
        </div>
    </div>
</div>
