<?php
declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'active_badge'  => 'Akses Diberikan (Slot Aktif)',
    'active_title'  => 'Flash Sale Smartphone 90% OFF!',
    'active_desc'   => 'Selamat! Anda berhasil masuk ke halaman utama tanpa hambatan server.',
    'sid_label'     => 'ID Sesi Anda:',
    'leave_note'    => 'Setelah selesai checkout, klik tombol di bawah untuk keluar dan memberikan giliran kepada pengantre berikutnya:',
    'leave_btn'     => 'Selesai Belanja & Keluar Antrean',
    'wait_title'    => 'Trafik Sedang Sangat Ramai',
    'wait_desc'     => 'Anda berada di ruang tunggu virtual. Mohon jangan menutup halaman ini.',
    'wait_num_lbl'  => 'Nomor Urut Antrean Anda:',
    'wait_hint'     => 'Halaman ini mengecek ketersediaan slot secara otomatis setiap 5 detik. Anda akan langsung dialihkan begitu giliran tiba.',
    'done_title'    => 'Terima kasih telah berbelanja!',
    'done_desc'     => 'Slot Anda telah dilepaskan untuk pengunjung berikutnya.',
    'rejoin_btn'    => 'Masuk Kembali ke Antrean',
    'notice_title'  => 'Live API Notice:',
    'notice_body'   => 'Status ruang tunggu dikirim ke /teknotools/api/waiting-room-queue.php setiap 5 detik (timeout idle 30 detik).',
    'privacy_link'  => 'Kebijakan Privasi',
] : [
    'active_badge'  => 'Access Granted (Active Slot)',
    'active_title'  => 'Flash Sale Smartphone 90% OFF!',
    'active_desc'   => 'Congratulations! You entered the main promo page without server congestion.',
    'sid_label'     => 'Your Session ID:',
    'leave_note'    => 'After finishing checkout, click below to leave and pass the turn to the next visitor:',
    'leave_btn'     => 'Finish Shopping & Leave Queue',
    'wait_title'    => 'Traffic Is Very High',
    'wait_desc'     => 'You are in the virtual waiting room. Please keep this page open.',
    'wait_num_lbl'  => 'Your Queue Number:',
    'wait_hint'     => 'This page checks slot availability automatically every 5 seconds and redirects you as soon as it is your turn.',
    'done_title'    => 'Thank you for shopping!',
    'done_desc'     => 'Your slot has been released for the next visitor.',
    'rejoin_btn'    => 'Rejoin Queue',
    'notice_title'  => 'Live API Notice:',
    'notice_body'   => 'Waiting room status syncs with /teknotools/api/waiting-room-queue.php every 5 seconds (30s idle timeout).',
    'privacy_link'  => 'Privacy Policy',
];
?>
<div id="tkt-wr-queue-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-6">
    <!-- View 1: Active Slot -->
    <div id="wr-active-view" class="hidden max-w-xl mx-auto rounded-2xl border border-emerald-500/30 bg-white dark:bg-tech-dark/70 p-6 text-center space-y-4">
        <span class="inline-block px-3 py-1 rounded-full bg-emerald-600 text-white text-xs font-bold"><?php echo tkt_e($t['active_badge']); ?></span>
        <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['active_title']); ?></h2>
        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300"><?php echo tkt_e($t['active_desc']); ?></p>
        <p class="text-xs text-slate-500 dark:text-slate-400">
            <?php echo tkt_e($t['sid_label']); ?>
            <code id="wr-session-id" class="font-mono font-bold text-slate-800 dark:text-slate-200"></code>
        </p>
        <hr class="border-slate-200 dark:border-slate-800">
        <p class="text-xs text-slate-600 dark:text-slate-300"><?php echo tkt_e($t['leave_note']); ?></p>
        <button type="button" id="wr-leave-btn" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs sm:text-sm font-bold">
            <?php echo tkt_e($t['leave_btn']); ?>
        </button>
    </div>

    <!-- View 2: Virtual Waiting Room -->
    <div id="wr-waiting-view" class="hidden max-w-xl mx-auto rounded-2xl border border-slate-700 bg-slate-900 text-white p-6 text-center space-y-4">
        <h2 class="text-lg sm:text-xl font-extrabold"><?php echo tkt_e($t['wait_title']); ?></h2>
        <p class="text-xs sm:text-sm text-slate-300"><?php echo tkt_e($t['wait_desc']); ?></p>
        <p class="text-xs text-slate-400"><?php echo tkt_e($t['wait_num_lbl']); ?></p>
        <div id="wr-queue-number" class="text-4xl sm:text-5xl font-extrabold font-mono text-sky-400">#1</div>
        <p class="text-xs text-slate-400"><?php echo tkt_e($t['wait_hint']); ?></p>
    </div>

    <!-- View 3: Done / Left Queue -->
    <div id="wr-done-view" class="hidden max-w-xl mx-auto rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-6 text-center space-y-4">
        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['done_title']); ?></h2>
        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300"><?php echo tkt_e($t['done_desc']); ?></p>
        <button type="button" id="wr-rejoin-btn" class="tkt-btn-primary px-5 py-2.5 text-xs sm:text-sm">
            <?php echo tkt_e($t['rejoin_btn']); ?>
        </button>
    </div>

    <div class="rounded-xl border border-amber-500/30 bg-amber-50/70 dark:bg-amber-950/20 px-4 py-3 text-xs text-amber-900 dark:text-amber-200">
        <strong><?php echo tkt_e($t['notice_title']); ?></strong>
        <?php echo tkt_e($t['notice_body']); ?>
        <a href="<?php echo tkt_e(tkt_url($lang ?? 'id', tkt_trust_slug($lang ?? 'id', 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['privacy_link']); ?></a>
    </div>
</div>
