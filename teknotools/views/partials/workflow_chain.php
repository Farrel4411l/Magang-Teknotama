<?php
/**
 * TeknoTools — Contextual Workflow Chaining Partial (PHP 8.3-strict)
 */

declare(strict_types=1);

$workflows = $matchedTool['workflow_next'] ?? [];
if (count($workflows) === 0) {
    return;
}
$t = $tktI18n[$lang];
?>
<section aria-labelledby="tkt-workflow-heading" class="tkt-card p-5 sm:p-6 bg-slate-50/80 dark:bg-tech-card/80">
    <div class="space-y-1 mb-4">
        <h2 id="tkt-workflow-heading" class="text-sm font-extrabold uppercase tracking-wider text-slate-800 dark:text-slate-100 flex items-center gap-2">
            <?php echo tkt_icon('sparkles', 'w-4 h-4 text-brand-600 dark:text-brand-400'); ?>
            <span><?php echo tkt_e($t['workflow_title']); ?></span>
        </h2>
        <p class="text-xs text-slate-600 dark:text-slate-400"><?php echo tkt_e($t['workflow_subtitle']); ?></p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <?php foreach ($workflows as $wf):
            $nextId = $wf['tool_id'] ?? '';
            if (!isset($tktActiveTools[$nextId])) {
                continue;
            }
            $nextTool = $tktActiveTools[$nextId];
            $nextName = $nextTool['card'][$lang]['name'];
            $nextLabel = $wf['label'][$lang] ?? $nextName;
            $nextUrl = tkt_tool_url($lang, $nextTool);
        ?>
        <a
            href="<?php echo tkt_e($nextUrl); ?>"
            data-workflow-from="<?php echo tkt_e($matchedTool['id']); ?>"
            data-workflow-to="<?php echo tkt_e($nextId); ?>"
            class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-dark p-3.5 hover:border-brand-400 dark:hover:border-brand-600 transition-colors group"
        >
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-lg bg-brand-50 dark:bg-brand-950/60 text-brand-600 dark:text-brand-400 flex items-center justify-center flex-shrink-0">
                    <?php echo tkt_icon($nextTool['icon'], 'w-4 h-4'); ?>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate group-hover:text-brand-600 dark:group-hover:text-brand-400">
                        <?php echo tkt_e($nextName); ?>
                    </p>
                    <p class="text-[11px] text-slate-600 dark:text-slate-400 line-clamp-1">
                        <?php echo tkt_e($nextLabel); ?>
                    </p>
                </div>
            </div>
            <?php echo tkt_icon('arrow-right', 'w-4 h-4 text-slate-400 group-hover:text-brand-600 flex-shrink-0'); ?>
        </a>
        <?php endforeach; ?>
    </div>
</section>
