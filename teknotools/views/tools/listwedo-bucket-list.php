<?php
/**
 * TeknoTools — ListWeDo Personal Bucket List & Life Quest RPG (100% Client-Side, PHP 8.3-strict)
 */

declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'tagline'          => 'Setiap daftar punya cerita untuk dijalani.',
    'name_ph'          => 'Nama Petualang',
    'tab_list'         => 'Bucket List',
    'tab_today'        => 'Hari Ini',
    'tab_profile'      => 'Profil & Pencapaian',
    'add_heading'      => 'Tambah Main Quest Baru',
    'main_quest_lbl'   => 'Main Quest · tujuan utama',
    'title_ph'         => 'Apa targetmu?',
    'category_lbl'     => 'Kategori',
    'year_lbl'         => 'Tahun target',
    'main_size_lbl'    => 'Ukuran Main Quest',
    'side_size_lbl'    => 'Ukuran Side Quest baru',
    'xp_note'          => 'Side Quest: 10 / 25 / 50 XP (maks. 10 per Main Quest). Main Quest: bonus 50 / 100 / 200 / 400 XP.',
    'fast_note'        => 'Side Quest yang dibuat & diselesaikan dalam 5 menit berbagi batas 50 XP per hari.',
    'steps_lbl'        => 'Side Quest · langkah kecil (satu per baris)',
    'steps_ph'         => "Langkah kecil, satu per baris\nContoh: Riset rute\nContoh: Sisihkan tabungan",
    'add_btn'          => 'Tambah Main Quest',
    'focus_title'      => 'Fokus Hari Ini',
    'focus_suggest'    => 'Saran dari Fokus Kemarin',
    'profile_stats'    => 'Ringkasan Progres RPG',
    'stat_xp'          => 'Total XP',
    'stat_level'       => 'Level & Gelar',
    'stat_qstreak'     => 'Streak Quest',
    'stat_lstreak'     => 'Streak Kunjungan',
    'stat_main_done'   => 'Main Quest Selesai',
    'stat_side_done'   => 'Side Quest Selesai',
    'ach_title'        => 'Pencapaian (7 Achievement Personal)',
    'backup_title'     => 'Cadangan & Portabilitas Data Lokal',
    'backup_desc'      => 'Data disimpan 100% di localStorage browser Anda. Ekspor file JSON untuk cadangan atau memindahkan progres ke perangkat lain.',
    'export_btn'       => 'Ekspor JSON',
    'import_btn'       => 'Impor JSON',
    'reset_btn'        => 'Reset Progres Lokal',
    'modal_title'      => 'Selesaikan Main Quest',
    'modal_warn'       => 'Side Quest yang belum selesai akan ditutup tanpa XP saat Main Quest diselesaikan.',
    'learn_lbl'        => 'What You Learn (Hal yang dipelajari)',
    'learn_ph'         => 'Apa yang kamu pelajari dari perjalanan mencapai target ini?',
    'modal_cancel'     => 'Batal',
    'modal_save'       => 'Simpan & Selesaikan',
    'cat_travel'       => 'Perjalanan',
    'cat_career'       => 'Karier',
    'cat_health'       => 'Kesehatan',
    'cat_learning'     => 'Belajar',
    'cat_life'         => 'Hidup',
    'cat_other'        => 'Lainnya',
    'size_small_m'     => 'Kecil (+50 XP)',
    'size_medium_m'    => 'Sedang (+100 XP)',
    'size_large_m'     => 'Besar (+200 XP)',
    'size_epic_m'      => 'Epic (+400 XP)',
    'size_small_s'     => 'Kecil (+10 XP)',
    'size_medium_s'    => 'Sedang (+25 XP)',
    'size_large_s'     => 'Besar (+50 XP)',
] : [
    'tagline'          => 'Every List Has a Story to Live.',
    'name_ph'          => 'Adventurer Name',
    'tab_list'         => 'Bucket List',
    'tab_today'        => 'Today',
    'tab_profile'      => 'Profile & Achievements',
    'add_heading'      => 'Add New Main Quest',
    'main_quest_lbl'   => 'Main Quest · the goal',
    'title_ph'         => "What's your goal?",
    'category_lbl'     => 'Category',
    'year_lbl'         => 'Target year',
    'main_size_lbl'    => 'Main Quest size',
    'side_size_lbl'    => 'Size for new Side Quests',
    'xp_note'          => 'Side Quest: 10 / 25 / 50 XP (max 10 per Main Quest). Main Quest: 50 / 100 / 200 / 400 XP bonus.',
    'fast_note'        => 'Side Quests created & completed within 5 minutes share a 50 XP daily cap.',
    'steps_lbl'        => 'Side Quests · small steps (one per line)',
    'steps_ph'         => "Small steps, one per line\ne.g. Research routes\ne.g. Set aside savings",
    'add_btn'          => 'Add Main Quest',
    'focus_title'      => "Today's Focus",
    'focus_suggest'    => 'Unfinished Focus from Yesterday',
    'profile_stats'    => 'RPG Progress Summary',
    'stat_xp'          => 'Total XP',
    'stat_level'       => 'Level & Title',
    'stat_qstreak'     => 'Quest Streak',
    'stat_lstreak'     => 'Login Streak',
    'stat_main_done'   => 'Main Quests Done',
    'stat_side_done'   => 'Side Quests Done',
    'ach_title'        => 'Achievements (7 Personal Milestones)',
    'backup_title'     => 'Local Backup & Data Portability',
    'backup_desc'      => 'All progress lives 100% in browser localStorage. Export JSON to back up or transfer your bucket list across devices.',
    'export_btn'       => 'Export JSON',
    'import_btn'       => 'Import JSON',
    'reset_btn'        => 'Reset Local Progress',
    'modal_title'      => 'Complete Main Quest',
    'modal_warn'       => 'Unfinished Side Quests will close without XP when you complete the Main Quest.',
    'learn_lbl'        => 'What You Learn (Reflection)',
    'learn_ph'         => 'What did you learn along the way?',
    'modal_cancel'     => 'Cancel',
    'modal_save'       => 'Save & Complete',
    'cat_travel'       => 'Travel',
    'cat_career'       => 'Career',
    'cat_health'       => 'Health',
    'cat_learning'     => 'Learning',
    'cat_life'         => 'Life',
    'cat_other'        => 'Other',
    'size_small_m'     => 'Small (+50 XP)',
    'size_medium_m'    => 'Medium (+100 XP)',
    'size_large_m'     => 'Large (+200 XP)',
    'size_epic_m'      => 'Epic (+400 XP)',
    'size_small_s'     => 'Small (+10 XP)',
    'size_medium_s'    => 'Medium (+25 XP)',
    'size_large_s'     => 'Large (+50 XP)',
];
$curYear = (int) date('Y');
?>
<div id="tkt-listwedo-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-5">
    <!-- Feedback / Level-Up Banner -->
    <div id="lwd-banner" role="status" aria-live="polite" class="hidden rounded-xl border border-emerald-300 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 px-4 py-3 text-xs sm:text-sm font-bold text-emerald-800 dark:text-emerald-200"></div>

    <!-- RPG Profile Header Card -->
    <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-gradient-to-br from-rose-50/80 via-white to-amber-50/50 dark:from-brand-950/35 dark:via-tech-dark/80 dark:to-tech-card p-4 sm:p-5 space-y-3.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-brand-600 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                    <?php echo tkt_icon('target', 'w-5 h-5'); ?>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white leading-tight">ListWeDo</span>
                        <span id="lwd-level-rank" class="inline-flex items-center rounded-full bg-brand-600 text-white px-2.5 py-0.5 text-[11px] font-extrabold whitespace-nowrap">Level 1 · <?php echo tkt_e($isId ? 'Pemula' : 'Beginner'); ?></span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"><?php echo tkt_e($t['tagline']); ?></p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-shrink-0">
                <label for="lwd-profile-name" class="sr-only"><?php echo tkt_e($t['name_ph']); ?></label>
                <input id="lwd-profile-name" type="text" maxlength="24" placeholder="<?php echo tkt_e($t['name_ph']); ?>" class="tkt-input min-h-[38px] py-1.5 text-xs font-semibold w-40 sm:w-44">
            </div>
        </div>

        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 font-semibold text-slate-600 dark:text-slate-300">
                    <span id="lwd-quest-streak"></span>
                    <span aria-hidden="true" class="hidden sm:inline text-slate-300 dark:text-slate-700">•</span>
                    <span id="lwd-login-streak"></span>
                </div>
                <span id="lwd-xp-text" class="font-mono font-bold text-slate-800 dark:text-slate-100">0 / 50 XP</span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-slate-200/90 dark:bg-slate-800 overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="lwd-xp-track">
                <div id="lwd-xp-bar" class="h-full rounded-full bg-gradient-to-r from-brand-500 to-amber-500 transition-all duration-300" style="width: 0%;"></div>
            </div>
        </div>
    </section>

    <!-- Main 3-Tab Navigation -->
    <div class="grid grid-cols-3 gap-1.5 rounded-2xl bg-slate-200/70 dark:bg-slate-800/80 p-1.5" role="tablist" aria-label="ListWeDo sections">
        <button type="button" id="lwd-tab-btn-list" role="tab" aria-selected="true" aria-controls="lwd-panel-list" data-lwd-tab="list" class="min-h-[42px] rounded-xl px-2 py-2 text-xs sm:text-sm font-bold transition-all bg-white dark:bg-tech-card text-slate-950 dark:text-white shadow-sm">
            <?php echo tkt_e($t['tab_list']); ?>
        </button>
        <button type="button" id="lwd-tab-btn-today" role="tab" aria-selected="false" aria-controls="lwd-panel-today" data-lwd-tab="today" class="min-h-[42px] rounded-xl px-2 py-2 text-xs sm:text-sm font-bold transition-all text-slate-600 dark:text-slate-300 hover:text-slate-950 dark:hover:text-white inline-flex items-center justify-center gap-1.5">
            <span><?php echo tkt_e($t['tab_today']); ?></span>
            <span id="lwd-focus-tab-badge" class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-brand-100 dark:bg-brand-950 text-brand-700 dark:text-brand-300 text-[10px] font-mono font-extrabold">0</span>
        </button>
        <button type="button" id="lwd-tab-btn-profile" role="tab" aria-selected="false" aria-controls="lwd-panel-profile" data-lwd-tab="profile" class="min-h-[42px] rounded-xl px-2 py-2 text-xs sm:text-sm font-bold transition-all text-slate-600 dark:text-slate-300 hover:text-slate-950 dark:hover:text-white truncate">
            <?php echo tkt_e($t['tab_profile']); ?>
        </button>
    </div>

    <!-- PANEL 1: BUCKET LIST -->
    <div id="lwd-panel-list" role="tabpanel" aria-labelledby="lwd-tab-btn-list" class="space-y-5">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['add_heading']); ?></h2>
            <form id="lwd-add-form" class="mt-4 space-y-3.5">
                <div>
                    <label for="lwd-title" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['main_quest_lbl']); ?></label>
                    <input id="lwd-title" type="text" maxlength="200" required placeholder="<?php echo tkt_e($t['title_ph']); ?>" class="tkt-input min-h-[44px]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div>
                        <label for="lwd-category" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['category_lbl']); ?></label>
                        <select id="lwd-category" class="tkt-input min-h-[42px]">
                            <option value="travel"><?php echo tkt_e($t['cat_travel']); ?></option>
                            <option value="career"><?php echo tkt_e($t['cat_career']); ?></option>
                            <option value="health"><?php echo tkt_e($t['cat_health']); ?></option>
                            <option value="learning"><?php echo tkt_e($t['cat_learning']); ?></option>
                            <option value="life" selected><?php echo tkt_e($t['cat_life']); ?></option>
                            <option value="other"><?php echo tkt_e($t['cat_other']); ?></option>
                        </select>
                    </div>
                    <div>
                        <label for="lwd-year" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['year_lbl']); ?></label>
                        <input id="lwd-year" type="number" min="2000" max="2100" value="<?php echo $curYear; ?>" required class="tkt-input min-h-[42px] font-mono">
                    </div>
                    <div>
                        <label for="lwd-main-size" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['main_size_lbl']); ?></label>
                        <select id="lwd-main-size" class="tkt-input min-h-[42px]">
                            <option value="small"><?php echo tkt_e($t['size_small_m']); ?></option>
                            <option value="medium" selected><?php echo tkt_e($t['size_medium_m']); ?></option>
                            <option value="large"><?php echo tkt_e($t['size_large_m']); ?></option>
                            <option value="epic"><?php echo tkt_e($t['size_epic_m']); ?></option>
                        </select>
                    </div>
                    <div>
                        <label for="lwd-side-size" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['side_size_lbl']); ?></label>
                        <select id="lwd-side-size" class="tkt-input min-h-[42px]">
                            <option value="small"><?php echo tkt_e($t['size_small_s']); ?></option>
                            <option value="medium" selected><?php echo tkt_e($t['size_medium_s']); ?></option>
                            <option value="large"><?php echo tkt_e($t['size_large_s']); ?></option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="lwd-steps" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['steps_lbl']); ?></label>
                    <textarea id="lwd-steps" rows="3" placeholder="<?php echo tkt_e($t['steps_ph']); ?>" class="tkt-input text-xs sm:text-sm"></textarea>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed space-y-0.5">
                        <p><?php echo tkt_e($t['xp_note']); ?></p>
                        <p><?php echo tkt_e($t['fast_note']); ?></p>
                    </div>
                    <button type="submit" id="lwd-add-btn" class="tkt-btn-primary px-6 whitespace-nowrap flex-shrink-0">
                        <?php echo tkt_icon('plus', 'w-4 h-4'); ?>
                        <span><?php echo tkt_e($t['add_btn']); ?></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Filters -->
        <div class="space-y-2.5">
            <div id="lwd-year-tabs" class="flex flex-wrap gap-1.5" aria-label="Year filter"></div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div id="lwd-status-tabs" class="flex flex-wrap gap-1.5" aria-label="Status filter"></div>
                <div id="lwd-cat-tabs" class="flex flex-wrap gap-1.5" aria-label="Category filter"></div>
            </div>
        </div>

        <!-- Quests Grid -->
        <div id="lwd-quest-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
    </div>

    <!-- PANEL 2: TODAY'S FOCUS -->
    <div id="lwd-panel-today" role="tabpanel" aria-labelledby="lwd-tab-btn-today" class="hidden space-y-5">
        <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['focus_title']); ?></h2>
                    <p id="lwd-focus-count" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"></p>
                </div>
                <span id="lwd-focus-bonus-badge" class="inline-flex items-center rounded-full bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 px-3 py-1 text-xs font-extrabold text-amber-800 dark:text-amber-300">Bonus +10 XP</span>
            </div>
            <div id="lwd-focus-list" class="space-y-2.5"></div>
        </section>

        <section id="lwd-focus-suggest-wrap" class="hidden rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-tech-card/50 p-4 sm:p-5 space-y-3">
            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['focus_suggest']); ?></h3>
            <div id="lwd-focus-suggest-list" class="space-y-2"></div>
        </section>
    </div>

    <!-- PANEL 3: PROFILE & ACHIEVEMENTS -->
    <div id="lwd-panel-profile" role="tabpanel" aria-labelledby="lwd-tab-btn-profile" class="hidden space-y-5">
        <section class="space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['profile_stats']); ?></h2>
            <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['stat_xp']); ?></p>
                    <p id="lwd-stat-xp" class="text-xl sm:text-2xl font-extrabold font-mono text-brand-600 dark:text-brand-400 mt-1">0 XP</p>
                </div>
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['stat_level']); ?></p>
                    <p id="lwd-stat-level" class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white mt-1">Lv 1</p>
                </div>
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['stat_qstreak']); ?></p>
                    <p id="lwd-stat-qstreak" class="text-sm sm:text-base font-extrabold font-mono text-slate-950 dark:text-white mt-1">0</p>
                </div>
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['stat_lstreak']); ?></p>
                    <p id="lwd-stat-lstreak" class="text-sm sm:text-base font-extrabold font-mono text-slate-950 dark:text-white mt-1">0</p>
                </div>
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['stat_main_done']); ?></p>
                    <p id="lwd-stat-main" class="text-xl sm:text-2xl font-extrabold font-mono text-emerald-600 dark:text-emerald-400 mt-1">0</p>
                </div>
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['stat_side_done']); ?></p>
                    <p id="lwd-stat-side" class="text-xl sm:text-2xl font-extrabold font-mono text-emerald-600 dark:text-emerald-400 mt-1">0</p>
                </div>
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['ach_title']); ?></h2>
            <div id="lwd-achievements-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3"></div>
        </section>

        <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-3">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['backup_title']); ?></h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"><?php echo tkt_e($t['backup_desc']); ?></p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" id="lwd-export-btn" class="tkt-btn-secondary text-xs">
                    <?php echo tkt_icon('download', 'w-4 h-4'); ?>
                    <span><?php echo tkt_e($t['export_btn']); ?></span>
                </button>
                <label class="tkt-btn-secondary text-xs cursor-pointer">
                    <?php echo tkt_icon('upload', 'w-4 h-4'); ?>
                    <span><?php echo tkt_e($t['import_btn']); ?></span>
                    <input type="file" id="lwd-import-input" accept="application/json,.json" class="sr-only">
                </label>
                <button type="button" id="lwd-reset-btn" class="inline-flex items-center gap-1.5 min-h-[44px] px-4 py-2 rounded-xl border border-red-300 dark:border-red-800 bg-white dark:bg-tech-card text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 text-xs font-bold transition-colors">
                    <?php echo tkt_icon('trash', 'w-4 h-4'); ?>
                    <span><?php echo tkt_e($t['reset_btn']); ?></span>
                </button>
            </div>
        </section>
    </div>

    <!-- Complete / Reflection Modal -->
    <div id="lwd-modal" role="dialog" aria-modal="true" aria-labelledby="lwd-modal-heading" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
        <div class="w-full max-w-lg rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-card p-5 sm:p-6 shadow-2xl space-y-4">
            <h3 id="lwd-modal-heading" class="text-lg font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['modal_title']); ?></h3>
            <p id="lwd-modal-quest-title" class="text-sm font-bold text-brand-600 dark:text-brand-400"></p>
            <p id="lwd-modal-warn" class="hidden rounded-xl border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/40 px-3 py-2 text-xs font-semibold text-amber-800 dark:text-amber-200"><?php echo tkt_e($t['modal_warn']); ?></p>
            <div>
                <label for="lwd-learn-input" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['learn_lbl']); ?></label>
                <textarea id="lwd-learn-input" rows="4" maxlength="5000" placeholder="<?php echo tkt_e($t['learn_ph']); ?>" class="tkt-input text-sm"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" id="lwd-modal-cancel" class="tkt-btn-secondary text-xs sm:text-sm"><?php echo tkt_e($t['modal_cancel']); ?></button>
                <button type="button" id="lwd-modal-save" class="tkt-btn-primary text-xs sm:text-sm"><?php echo tkt_e($t['modal_save']); ?></button>
            </div>
        </div>
    </div>
</div>
