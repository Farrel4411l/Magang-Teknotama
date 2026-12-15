<?php
declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'form_title'   => 'Masuk Antrean War KRS',
    'name_label'   => 'Nama Mahasiswa',
    'join_btn'     => 'Ikut War KRS',
    'reset_btn'    => 'Reset Simulasi',
    'active_title' => 'Sedang Memilih KRS (Maks. 3 — Timer 30s)',
    'wait_title'   => 'Daftar Tunggu (WAITING_LIST)',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Data demo War KRS dikirim ke /teknotools/api/krs-queue.php tanpa NIM atau data akademik asli.',
    'privacy_link' => 'Kebijakan Privasi',
] : [
    'form_title'   => 'Join Course Registration Queue',
    'name_label'   => 'Student Name',
    'join_btn'     => 'Join War KRS',
    'reset_btn'    => 'Reset Simulation',
    'active_title' => 'Active Seats (Max 3 — 30s Timer)',
    'wait_title'   => 'Waiting List',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Demo War KRS entries are sent to /teknotools/api/krs-queue.php with no student IDs.',
    'privacy_link' => 'Privacy Policy',
];
?>
<div id="tkt-krs-queue-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-6">
    <div id="krs-alert" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 flex flex-col sm:flex-row gap-3 items-end">
        <div class="flex-1 w-full">
            <label for="krs-student-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['name_label']); ?></label>
            <input id="krs-student-name" type="text" maxlength="45" placeholder="<?php echo tkt_e($isId ? 'Contoh: Faiz' : 'e.g. Faiz'); ?>" class="tkt-input min-h-[44px]">
        </div>
        <button type="button" id="krs-join-btn" class="tkt-btn-primary w-full sm:w-auto px-6"><?php echo tkt_e($t['join_btn']); ?></button>
        <button type="button" id="krs-reset-btn" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold"><?php echo tkt_e($t['reset_btn']); ?></button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-3">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['active_title']); ?></h2>
            <ul id="krs-active-list" class="space-y-2 text-xs"></ul>
        </div>
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-3">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['wait_title']); ?></h2>
            <ul id="krs-waiting-list" class="space-y-2 text-xs"></ul>
        </div>
    </div>

    <div class="rounded-xl border border-amber-500/30 bg-amber-50/70 dark:bg-amber-950/20 px-4 py-3 text-xs text-amber-900 dark:text-amber-200">
        <strong><?php echo tkt_e($t['notice_title']); ?></strong>
        <?php echo tkt_e($t['notice_body']); ?>
        <a href="<?php echo tkt_e(tkt_url($lang ?? 'id', tkt_trust_slug($lang ?? 'id', 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['privacy_link']); ?></a>
    </div>
</div>
