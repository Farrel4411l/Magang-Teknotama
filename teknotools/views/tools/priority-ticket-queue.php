<?php
declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'take_title'    => 'Ambil Nomor Antrean',
    'cat_label'     => 'Kategori Layanan',
    'take_btn'      => 'Ambil Tiket Antrean',
    'panel_title'   => 'Panel Petugas Loket',
    'call_btn'      => 'Panggil Antrian Menunggu (Buka Slot)',
    'reset_btn'     => 'Reset Antrian Kembali ke 0',
    'serving_lbl'   => 'Sedang Dilayani:',
    'waiting_lbl'   => 'Menunggu di Antrian (Maks 3):',
    'total_lbl'     => 'Total Tiket Terbit (Sesi Ini):',
    'notice_title'  => 'Live API Notice:',
    'notice_body'   => 'Data demo tiket antrean dikirim ke /teknotools/api/priority-queue.php tanpa data pribadi.',
    'privacy_link'  => 'Kebijakan Privasi',
] : [
    'take_title'    => 'Take Queue Ticket',
    'cat_label'     => 'Service Category',
    'take_btn'      => 'Get Queue Ticket',
    'panel_title'   => 'Counter Staff Panel',
    'call_btn'      => 'Call Waiting Queue (Open Slots)',
    'reset_btn'     => 'Reset Queue to 0',
    'serving_lbl'   => 'Now Serving:',
    'waiting_lbl'   => 'Waiting in Queue (Max 3):',
    'total_lbl'     => 'Total Tickets Issued (Session):',
    'notice_title'  => 'Live API Notice:',
    'notice_body'   => 'Demo queue tickets are sent to /teknotools/api/priority-queue.php with no personal data.',
    'privacy_link'  => 'Privacy Policy',
];
?>
<div id="tkt-pq-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-6">
    <div id="pq-alert" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['take_title']); ?></h2>
            <div class="space-y-3">
                <label for="pq-category" class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($t['cat_label']); ?></label>
                <select id="pq-category" class="tkt-input min-h-[44px]">
                    <option value="Umum"><?php echo tkt_e($isId ? 'Umum (Kode U)' : 'General (Code U)'); ?></option>
                    <option value="Prioritas"><?php echo tkt_e($isId ? 'Prioritas (Kode P)' : 'Priority (Code P)'); ?></option>
                </select>
                <button type="button" id="pq-take-btn" class="tkt-btn-primary w-full"><?php echo tkt_e($t['take_btn']); ?></button>
            </div>
            <div id="pq-my-ticket" class="hidden rounded-xl border border-emerald-500/30 bg-emerald-50 dark:bg-emerald-950/20 p-4 text-center space-y-1">
                <div class="text-xs text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Nomor Tiket Anda' : 'Your Ticket Number'); ?></div>
                <div id="pq-my-code" class="text-2xl font-extrabold font-mono text-emerald-700 dark:text-emerald-300"></div>
                <div id="pq-my-cat" class="text-xs font-bold text-slate-600 dark:text-slate-300"></div>
            </div>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['panel_title']); ?></h2>
            <div class="flex flex-col sm:flex-row gap-2.5">
                <button type="button" id="pq-call-btn" class="flex-1 py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold"><?php echo tkt_e($t['call_btn']); ?></button>
                <button type="button" id="pq-reset-btn" class="py-2.5 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs sm:text-sm font-bold"><?php echo tkt_e($t['reset_btn']); ?></button>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-tech-card p-4 space-y-2.5 text-xs sm:text-sm">
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['serving_lbl']); ?></span>
                    <strong id="pq-serving" class="font-mono text-sky-600 dark:text-sky-400 text-right">-</strong>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['waiting_lbl']); ?></span>
                    <strong id="pq-waiting" class="font-mono text-amber-600 dark:text-amber-400 text-right">-</strong>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['total_lbl']); ?></span>
                    <strong id="pq-total" class="font-mono text-slate-900 dark:text-white">0</strong>
                </div>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-amber-500/30 bg-amber-50/70 dark:bg-amber-950/20 px-4 py-3 text-xs text-amber-900 dark:text-amber-200">
        <strong><?php echo tkt_e($t['notice_title']); ?></strong>
        <?php echo tkt_e($t['notice_body']); ?>
        <a href="<?php echo tkt_e(tkt_url($lang ?? 'id', tkt_trust_slug($lang ?? 'id', 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['privacy_link']); ?></a>
    </div>
</div>
