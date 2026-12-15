<?php
/**
 * TeknoTools — Anti-Thin-Content Editorial & FAQ Partial (Sinkron 1:1 JSON-LD)
 * PHP 8.3-strict
 */

declare(strict_types=1);

$t = $tktI18n[$lang];
?>
<div class="space-y-8">
    <!-- How It Works + Privacy -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section class="tkt-card p-6 lg:col-span-2 space-y-5">
            <h2 class="text-lg sm:text-xl font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($t['how_it_works_title']); ?>
            </h2>
            <ol class="space-y-4">
                <?php foreach ($toolContent['how_it_works'] ?? [] as $idx => $step): ?>
                <li class="flex items-start gap-3.5">
                    <span class="w-7 h-7 rounded-full bg-brand-600 text-white text-xs font-extrabold flex items-center justify-center flex-shrink-0 mt-0.5">
                        <?php echo (int) ($idx + 1); ?>
                    </span>
                    <div>
                        <?php if (is_array($step)): ?>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white"><?php echo tkt_e((string) ($step['title'] ?? '')); ?></h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 mt-1 leading-relaxed"><?php echo tkt_e((string) ($step['body'] ?? '')); ?></p>
                        <?php else: ?>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed"><?php echo tkt_e((string) $step); ?></p>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <section class="tkt-card p-6 space-y-4 bg-emerald-50/40 dark:bg-emerald-950/20 border-emerald-200/80 dark:border-emerald-900/60">
            <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center">
                <?php echo tkt_icon('shield-check', 'w-5 h-5'); ?>
            </div>
            <h2 class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($t['privacy_title']); ?>
            </h2>
            <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                <?php echo tkt_e($toolContent['privacy_note'] ?? ''); ?>
            </p>
        </section>
    </div>

    <!-- Real-World Use Cases -->
    <?php if (!empty($toolContent['use_cases'])): ?>
    <section class="tkt-card p-6 space-y-4">
        <h2 class="text-lg sm:text-xl font-extrabold text-slate-950 dark:text-white">
            <?php echo tkt_e($t['use_cases_title']); ?>
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($toolContent['use_cases'] as $uc): ?>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/60 p-4 space-y-1.5">
                <?php if (is_array($uc)): ?>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white"><?php echo tkt_e((string) ($uc['title'] ?? '')); ?></h3>
                <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed"><?php echo tkt_e((string) ($uc['body'] ?? '')); ?></p>
                <?php else: ?>
                <p class="text-sm font-semibold text-slate-700 dark:text-slate-200 leading-relaxed"><?php echo tkt_e((string) $uc); ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- FAQ Accordion (1:1 Match with JSON-LD FAQPage) -->
    <?php if (!empty($toolContent['faqs'])): ?>
    <section class="tkt-card p-6 space-y-4">
        <h2 class="text-lg sm:text-xl font-extrabold text-slate-950 dark:text-white">
            <?php echo tkt_e($t['faq_title']); ?>
        </h2>
        <div class="divide-y divide-slate-200 dark:divide-slate-800">
            <?php foreach ($toolContent['faqs'] as $fIdx => $faq): ?>
            <details class="group py-3.5" <?php echo $fIdx === 0 ? 'open' : ''; ?>>
                <summary class="flex items-center justify-between gap-4 cursor-pointer list-none font-bold text-sm sm:text-base text-slate-900 dark:text-white">
                    <span><?php echo tkt_e($faq['q']); ?></span>
                    <?php echo tkt_icon('chevron-down', 'w-4 h-4 text-slate-400 transition-transform group-open:rotate-180 flex-shrink-0'); ?>
                </summary>
                <p class="mt-2.5 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    <?php echo tkt_e($faq['a']); ?>
                </p>
            </details>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
