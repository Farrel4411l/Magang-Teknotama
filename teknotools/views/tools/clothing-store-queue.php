<?php
declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'active_lbl'   => 'Pengunjung Aktif di Toko',
    'wait_lbl'     => 'Dalam Ruang Tunggu',
    'name_label'   => 'Nama Pengunjung',
    'join_btn'     => 'Masuk Toko',
    'leave_btn'    => 'Keluar Toko',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Status antrean toko dikirim ke /teknotools/api/store-queue.php dengan timeout idle 120 detik.',
    'privacy_link' => 'Kebijakan Privasi',
] : [
    'active_lbl'   => 'Active Shoppers in Store',
    'wait_lbl'     => 'In Waiting Room',
    'name_label'   => 'Visitor Name',
    'join_btn'     => 'Enter Store',
    'leave_btn'    => 'Leave Store',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Store queue state is synced with /teknotools/api/store-queue.php with a 120s idle timeout.',
    'privacy_link' => 'Privacy Policy',
];
?>
<div id="tkt-store-queue-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-6">
    <div id="store-alert" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['active_lbl']); ?></div>
            <div id="store-active-count" class="text-2xl font-extrabold font-mono text-slate-900 dark:text-white mt-1">0 / 2</div>
        </div>
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['wait_lbl']); ?></div>
            <div id="store-wait-count" class="text-2xl font-extrabold font-mono text-slate-900 dark:text-white mt-1">0</div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
        <div id="store-join-box" class="flex flex-col sm:flex-row gap-3 items-end">
            <div class="flex-1 w-full">
                <label for="store-visitor-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['name_label']); ?></label>
                <input id="store-visitor-name" type="text" maxlength="40" placeholder="<?php echo tkt_e($isId ? 'Contoh: Arafat' : 'e.g. Arafat'); ?>" class="tkt-input min-h-[44px]">
            </div>
            <button type="button" id="store-join-btn" class="tkt-btn-primary w-full sm:w-auto px-6"><?php echo tkt_e($t['join_btn']); ?></button>
        </div>

        <div id="store-status-panel" class="hidden rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-tech-card p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <span id="store-my-badge" class="inline-block px-3 py-1 rounded-full text-xs font-extrabold"></span>
                <p id="store-my-desc" class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 mt-1.5"></p>
            </div>
            <button type="button" id="store-leave-btn" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold"><?php echo tkt_e($t['leave_btn']); ?></button>
        </div>
    </div>

    <div class="rounded-xl border border-amber-500/30 bg-amber-50/70 dark:bg-amber-950/20 px-4 py-3 text-xs text-amber-900 dark:text-amber-200">
        <strong><?php echo tkt_e($t['notice_title']); ?></strong>
        <?php echo tkt_e($t['notice_body']); ?>
        <a href="<?php echo tkt_e(tkt_url($lang ?? 'id', tkt_trust_slug($lang ?? 'id', 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['privacy_link']); ?></a>
    </div>
</div>
