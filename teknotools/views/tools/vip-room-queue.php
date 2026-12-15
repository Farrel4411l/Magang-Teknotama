<?php
declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'name_label'   => 'Nama Peserta',
    'leave_btn'    => 'Keluar dari Room',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Status antrean VIP Rooms dikirim ke /teknotools/api/vip-room-queue.php tanpa login atau data pribadi.',
    'privacy_link' => 'Kebijakan Privasi',
] : [
    'name_label'   => 'Guest Name',
    'leave_btn'    => 'Leave Room',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'VIP Rooms queue state is synced with /teknotools/api/vip-room-queue.php with no login.',
    'privacy_link' => 'Privacy Policy',
];
?>
<div id="tkt-vip-queue-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-6">
    <div id="vip-alert" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 flex flex-wrap items-end justify-between gap-4">
        <div class="flex-1 min-w-[220px]">
            <label for="vip-guest-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['name_label']); ?></label>
            <input id="vip-guest-name" type="text" maxlength="40" placeholder="<?php echo tkt_e($isId ? 'Contoh: Lutfi' : 'e.g. Lutfi'); ?>" class="tkt-input min-h-[44px]">
        </div>
        <div id="vip-my-status" class="hidden flex items-center gap-3">
            <span id="vip-my-badge" class="px-3 py-1.5 rounded-full text-xs font-extrabold"></span>
            <button type="button" id="vip-leave-btn" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold"><?php echo tkt_e($t['leave_btn']); ?></button>
        </div>
    </div>

    <div id="vip-rooms-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4"></div>

    <div class="rounded-xl border border-amber-500/30 bg-amber-50/70 dark:bg-amber-950/20 px-4 py-3 text-xs text-amber-900 dark:text-amber-200">
        <strong><?php echo tkt_e($t['notice_title']); ?></strong>
        <?php echo tkt_e($t['notice_body']); ?>
        <a href="<?php echo tkt_e(tkt_url($lang ?? 'id', tkt_trust_slug($lang ?? 'id', 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['privacy_link']); ?></a>
    </div>
</div>
