<?php
declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'form_title'   => 'Buat Reservasi Baru',
    'name_label'   => 'Nama Tamu',
    'party_label'  => 'Jumlah Orang (1–12)',
    'time_label'   => 'Jam Kedatangan',
    'submit_btn'   => 'Simpan Reservasi',
    'list_title'   => 'Daftar Reservasi Aktif',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Data demo reservasi dikirim ke /teknotools/api/reservation-queue.php tanpa kontak pribadi.',
    'privacy_link' => 'Kebijakan Privasi',
] : [
    'form_title'   => 'Create New Reservation',
    'name_label'   => 'Guest Name',
    'party_label'  => 'Party Size (1–12)',
    'time_label'   => 'Arrival Time',
    'submit_btn'   => 'Confirm Reservation',
    'list_title'   => 'Active Reservations',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Demo reservation entries are sent to /teknotools/api/reservation-queue.php with no personal contact data.',
    'privacy_link' => 'Privacy Policy',
];
?>
<div id="tkt-resv-queue-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-6">
    <div id="resv-alert" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['form_title']); ?></h2>
            <form id="resv-form" class="space-y-4">
                <div>
                    <label for="resv-guest-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['name_label']); ?></label>
                    <input id="resv-guest-name" type="text" maxlength="45" required placeholder="<?php echo tkt_e($isId ? 'Contoh: Hulaimi' : 'e.g. Hulaimi'); ?>" class="tkt-input min-h-[44px]">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="resv-party-size" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['party_label']); ?></label>
                        <input id="resv-party-size" type="number" min="1" max="12" value="2" required class="tkt-input min-h-[44px] font-mono">
                    </div>
                    <div>
                        <label for="resv-slot-time" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['time_label']); ?></label>
                        <select id="resv-slot-time" class="tkt-input min-h-[44px]">
                            <option value="12:00">12:00</option>
                            <option value="15:00">15:00</option>
                            <option value="19:00" selected>19:00</option>
                            <option value="20:30">20:30</option>
                        </select>
                    </div>
                </div>
                <button type="submit" id="resv-submit-btn" class="tkt-btn-primary w-full"><?php echo tkt_e($t['submit_btn']); ?></button>
            </form>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['list_title']); ?></h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                            <th class="py-2 pr-3"><?php echo tkt_e($isId ? 'Kode' : 'Code'); ?></th>
                            <th class="py-2 pr-3"><?php echo tkt_e($isId ? 'Tamu' : 'Guest'); ?></th>
                            <th class="py-2 pr-3">Pax</th>
                            <th class="py-2 pr-3"><?php echo tkt_e($isId ? 'Jam' : 'Time'); ?></th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2"><?php echo tkt_e($isId ? 'Aksi' : 'Action'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="resv-tbody" class="divide-y divide-slate-100 dark:divide-slate-800/70"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-amber-500/30 bg-amber-50/70 dark:bg-amber-950/20 px-4 py-3 text-xs text-amber-900 dark:text-amber-200">
        <strong><?php echo tkt_e($t['notice_title']); ?></strong>
        <?php echo tkt_e($t['notice_body']); ?>
        <a href="<?php echo tkt_e(tkt_url($lang ?? 'id', tkt_trust_slug($lang ?? 'id', 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['privacy_link']); ?></a>
    </div>
</div>
