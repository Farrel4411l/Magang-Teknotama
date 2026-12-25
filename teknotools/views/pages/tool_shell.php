<?php
/**
 * TeknoTools — Standard 4-Zone Tool Shell (Anti-Thin-Content, PHP 8.3-strict)
 */

declare(strict_types=1);

$t = $tktI18n[$lang];
$execMode = $matchedTool['execution_mode'] ?? 'client';
$isClientTool = $execMode === 'client';
$isServerAppTool = $execMode === 'server_app';
$toolViewPath = TKT_TOOLS_ROOT . '/' . ltrim($matchedTool['view_partial'], '/');
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-8 relative">
    <?php tkt_render_ad_slot('desktop_left', $lang, $tktI18n, $seo, $tktCurrentUser); ?>
    <?php tkt_render_ad_slot('desktop_right', $lang, $tktI18n, $seo, $tktCurrentUser); ?>
    <!-- ZONA 1: Breadcrumb + H1 + Privacy Badge + Pin + Interactive Workbench -->
    <nav aria-label="Breadcrumb" class="text-xs text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-1.5">
        <a href="/" class="hover:text-brand-600"><?php echo tkt_e($t['breadcrumb_home']); ?></a>
        <span>/</span>
        <a href="<?php echo tkt_e(tkt_url($lang)); ?>" class="hover:text-brand-600"><?php echo tkt_e($t['breadcrumb_hub']); ?></a>
        <span>/</span>
        <a href="<?php echo tkt_e(tkt_category_url($lang, $toolCategory)); ?>" class="hover:text-brand-600"><?php echo tkt_e($toolCategory['labels'][$lang]); ?></a>
        <span>/</span>
        <span class="font-bold text-brand-600 dark:text-brand-400"><?php echo tkt_e($matchedTool['card'][$lang]['name']); ?></span>
    </nav>

    <header class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="space-y-3 max-w-3xl">
            <div class="flex flex-wrap items-center gap-2">
                <?php if ($isServerAppTool): ?>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border border-sky-200/80 dark:border-sky-800/70">
                    <?php echo tkt_icon($matchedTool['icon'] ?? 'globe', 'w-3.5 h-3.5'); ?>
                    <span><?php echo tkt_e($t['badge_server_app']); ?></span>
                </span>
                <?php else: ?>
                <span class="<?php echo $isClientTool ? 'tkt-badge-privacy' : 'tkt-badge-server'; ?>">
                    <?php echo tkt_icon($isClientTool ? 'lock' : 'globe', 'w-3.5 h-3.5'); ?>
                    <span><?php echo tkt_e($isClientTool ? $t['badge_client'] : $t['badge_server']); ?></span>
                </span>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-slate-950 dark:text-white leading-tight">
                <?php echo tkt_e($toolContent['h1'] ?? $matchedTool['card'][$lang]['name']); ?>
            </h1>
            <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
                <?php echo tkt_e($toolContent['lead'] ?? $matchedTool['card'][$lang]['tagline']); ?>
            </p>
        </div>

        <div class="flex-shrink-0">
            <button
                type="button"
                data-pin-tool="<?php echo tkt_e($matchedTool['id']); ?>"
                aria-pressed="false"
                class="tkt-pin-btn tkt-btn-secondary text-xs"
            >
                <?php echo tkt_icon('bookmark', 'w-4 h-4'); ?>
                <span data-pin-label><?php echo tkt_e($t['pin_add']); ?></span>
            </button>
        </div>
    </header>

    <!-- Interactive Tool Workbench -->
    <section id="tkt-workbench" class="tkt-card p-5 sm:p-7">
        <?php
        if (is_file($toolViewPath)) {
            require $toolViewPath;
        }
        ?>
    </section>

    <!-- ZONA 2: Contextual Workflow Chaining & AdSlot (ADS_ENABLED controlled) -->
    <?php require TKT_TOOLS_ROOT . '/views/partials/workflow_chain.php'; ?>
    <?php tkt_render_ad_slot('after_result', $lang, $tktI18n, $seo, $tktCurrentUser); ?>

    <!-- ZONA 3: Unique Editorial & 1:1 FAQ -->
    <?php require TKT_TOOLS_ROOT . '/views/partials/editorial_block.php'; ?>

    <!-- ZONA 4: Related Tools & Optional B2B CTA -->
    <?php
    $relatedList = [];
    foreach ($matchedTool['related_tools'] ?? [] as $relId) {
        if (isset($tktActiveTools[$relId])) {
            $relatedList[] = $tktActiveTools[$relId];
        }
    }
    if (count($relatedList) > 0):
    ?>
    <section class="space-y-4">
        <h2 class="text-lg sm:text-xl font-extrabold text-slate-950 dark:text-white">
            <?php echo tkt_e($t['related_title']); ?>
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ($relatedList as $toolCardItem): ?>
                <?php require TKT_TOOLS_ROOT . '/views/partials/tool_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php require TKT_TOOLS_ROOT . '/views/partials/cta_teknotama.php'; ?>
</div>
