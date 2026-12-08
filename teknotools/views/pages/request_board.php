<?php
/**
 * TeknoTools — Papan Request & Voting Ide Tool (Tanpa Login, PHP 8.3-strict)
 */

declare(strict_types=1);

require_once TKT_TOOLS_ROOT . '/includes/storage.php';
require_once TKT_TOOLS_ROOT . '/includes/csrf_token.php';

$t = $tktI18n[$lang];
$isId = ($lang === 'id');
$actionToken = tkt_issue_action_token();
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-8">
    <!-- Breadcrumb -->
    <nav aria-label="Breadcrumb" class="text-xs text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-1.5">
        <a href="/" class="hover:text-brand-600"><?php echo tkt_e($t['breadcrumb_home']); ?></a>
        <span>/</span>
        <a href="<?php echo tkt_e(tkt_url($lang)); ?>" class="hover:text-brand-600"><?php echo tkt_e($t['breadcrumb_hub']); ?></a>
        <span>/</span>
        <span class="font-bold text-brand-600 dark:text-brand-400"><?php echo tkt_e($t['nav_requests']); ?></span>
    </nav>

    <header class="tkt-card p-6 sm:p-8 space-y-3">
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-950 dark:text-white"><?php echo $t['req_h1']; ?></h1>
        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 max-w-3xl leading-relaxed">
            <?php echo tkt_e($t['req_lead']); ?>
        </p>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Submit Form -->
        <section class="lg:col-span-5 tkt-card p-5 sm:p-6 space-y-4">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($isId ? 'Usulkan Tool Baru' : 'Suggest a New Tool'); ?>
            </h2>
            <form id="req-submit-form" class="space-y-4" data-token="<?php echo tkt_e($actionToken); ?>">
                <!-- Honeypot anti-bot -->
                <div class="hidden" aria-hidden="true">
                    <label for="req-honeypot">Company Website</label>
                    <input id="req-honeypot" name="company_website" type="text" tabindex="-1" autocomplete="off">
                </div>

                <div>
                    <label for="req-title" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                        <?php echo tkt_e($isId ? 'Nama Tool yang Diusulkan (5–80 karakter)' : 'Proposed Tool Name (5–80 chars)'); ?>
                    </label>
                    <input id="req-title" type="text" required minlength="5" maxlength="80" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'mis. Konverter SVG ke PNG Transparan' : 'e.g. SVG to Transparent PNG Converter'); ?>">
                </div>

                <div>
                    <label for="req-category" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                        <?php echo tkt_e($isId ? 'Kategori' : 'Category'); ?>
                    </label>
                    <select id="req-category" class="tkt-input">
                        <?php foreach ($tktCategories as $cat): ?>
                        <option value="<?php echo tkt_e($cat['id']); ?>"><?php echo tkt_e($cat['labels'][$lang]); ?></option>
                        <?php endforeach; ?>
                        <option value="other"><?php echo tkt_e($isId ? 'Lainnya' : 'Other'); ?></option>
                    </select>
                </div>

                <div>
                    <label for="req-desc" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                        <?php echo tkt_e($isId ? 'Deskripsi Singkat & Manfaat (10–400 karakter, tanpa URL)' : 'Short Description & Use Case (10–400 chars, no URLs)'); ?>
                    </label>
                    <textarea id="req-desc" rows="3" required minlength="10" maxlength="400" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Jelaskan masalah yang ingin dibantu tool ini...' : 'Describe what problem this utility solves...'); ?>"></textarea>
                </div>

                <div id="req-form-msg" class="hidden rounded-xl border px-3.5 py-2.5 text-xs font-bold"></div>

                <button type="submit" id="req-submit-btn" class="tkt-btn-primary w-full">
                    <?php echo tkt_icon('plus', 'w-4 h-4'); ?>
                    <span><?php echo tkt_e($isId ? 'Kirim Usulan Tool' : 'Submit Suggestion'); ?></span>
                </button>
            </form>
        </section>

        <!-- Voting Board List -->
        <section class="lg:col-span-7 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <label for="req-filter-cat" class="sr-only">Filter Category</label>
                    <select id="req-filter-cat" class="tkt-input w-auto text-xs h-10">
                        <option value="all"><?php echo tkt_e($t['filter_all']); ?></option>
                        <?php foreach ($tktCategories as $cat): ?>
                        <option value="<?php echo tkt_e($cat['id']); ?>"><?php echo tkt_e($cat['labels'][$lang]); ?></option>
                        <?php endforeach; ?>
                        <option value="other"><?php echo tkt_e($isId ? 'Lainnya' : 'Other'); ?></option>
                    </select>
                </div>
                <div class="inline-flex rounded-xl bg-slate-100 dark:bg-tech-card border border-slate-200 dark:border-slate-700 p-0.5 text-xs font-bold">
                    <button type="button" data-req-sort="top" class="px-3 py-1.5 rounded-lg bg-white dark:bg-tech-dark text-brand-600 dark:text-brand-400 shadow-sm">
                        <?php echo tkt_e($isId ? 'Suara Terbanyak' : 'Top Voted'); ?>
                    </button>
                    <button type="button" data-req-sort="newest" class="px-3 py-1.5 rounded-lg text-slate-600 dark:text-slate-300">
                        <?php echo tkt_e($isId ? 'Terbaru' : 'Newest'); ?>
                    </button>
                </div>
            </div>

            <div id="req-board-list" class="space-y-3"></div>
        </section>
    </div>
</div>
