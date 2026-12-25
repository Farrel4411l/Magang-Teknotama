<?php
/**
 * TeknoTools — Reusable Tool Card Partial (PHP 8.3-strict)
 * Memerlukan variabel $toolCardItem, $lang, $tktCategories, $tktI18n.
 */

declare(strict_types=1);

$t        = $tktI18n[$lang];
$catObj   = $tktCategories[$toolCardItem['category']] ?? null;
$catLabel = $catObj ? $catObj['labels'][$lang] : $toolCardItem['category'];
$cardInfo = $toolCardItem['card'][$lang];
$toolHref = tkt_tool_url($lang, $toolCardItem);
$execMode = $toolCardItem['execution_mode'] ?? 'client';
$isClient = $execMode === 'client';
$isServerApp = $execMode === 'server_app';
?>
<article
    class="tkt-card p-5 flex flex-col justify-between gap-4 hover:border-brand-300 dark:hover:border-brand-700 hover:shadow-md group relative"
    data-tool-card="<?php echo tkt_e($toolCardItem['id']); ?>"
    data-category="<?php echo tkt_e($toolCardItem['category']); ?>"
    data-keywords="<?php echo tkt_e(strtolower($cardInfo['name'] . ' ' . $cardInfo['tagline'] . ' ' . implode(' ', $cardInfo['keywords'] ?? []))); ?>"
>
    <div class="space-y-3">
        <div class="flex items-start justify-between gap-3">
            <div class="w-11 h-11 rounded-xl bg-brand-50 dark:bg-brand-950/60 border border-brand-100 dark:border-brand-900 text-brand-600 dark:text-brand-400 flex items-center justify-center flex-shrink-0">
                <?php echo tkt_icon($toolCardItem['icon'], 'w-5 h-5'); ?>
            </div>
            <div class="flex items-center gap-1.5">
                <?php if ($isServerApp): ?>
                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-semibold bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border border-sky-200/80 dark:border-sky-800/70">
                    <?php echo tkt_icon($toolCardItem['icon'] ?? 'globe', 'w-3 h-3'); ?>
                    <span><?php echo tkt_e($t['badge_server_app_short']); ?></span>
                </span>
                <?php else: ?>
                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-semibold <?php echo $isClient ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/70' : 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/70'; ?>">
                    <?php echo tkt_icon($isClient ? 'lock' : 'globe', 'w-3 h-3'); ?>
                    <span><?php echo tkt_e($isClient ? $t['badge_client_short'] : $t['badge_server_short']); ?></span>
                </span>
                <?php endif; ?>
                <button
                    type="button"
                    data-pin-tool="<?php echo tkt_e($toolCardItem['id']); ?>"
                    aria-pressed="false"
                    title="<?php echo tkt_e($t['pin_add']); ?>"
                    aria-label="<?php echo tkt_e($t['pin_add'] . ' ' . $cardInfo['name']); ?>"
                    class="tkt-pin-btn inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-400 hover:text-brand-600 hover:border-brand-300 dark:hover:text-brand-400 transition-colors"
                >
                    <?php echo tkt_icon('bookmark', 'w-4 h-4'); ?>
                </button>
            </div>
        </div>

        <div class="space-y-1.5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                <?php echo tkt_e($catLabel); ?>
            </span>
            <h3 class="text-base font-extrabold text-slate-950 dark:text-white group-hover:text-brand-600 dark:group-hover:text-brand-400 transition-colors">
                <a href="<?php echo tkt_e($toolHref); ?>" class="focus:outline-none">
                    <?php echo tkt_e($cardInfo['name']); ?>
                </a>
            </h3>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                <?php echo tkt_e($cardInfo['tagline']); ?>
            </p>
        </div>
    </div>

    <div class="pt-2 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between">
        <a href="<?php echo tkt_e($toolHref); ?>" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-600 dark:text-brand-400 hover:underline min-h-[36px]">
            <span><?php echo tkt_e($t['open_tool']); ?></span>
            <?php echo tkt_icon('arrow-right', 'w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5'); ?>
        </a>
    </div>
</article>
