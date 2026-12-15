<?php
declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'form_title'   => 'Daftar Antrean AutoClean (3 Slot)',
    'name_label'   => 'Nama Pelanggan',
    'plate_label'  => 'Plat Nomor',
    'pkg_label'    => 'Paket Cuci',
    'reg_btn'      => 'Ambil Tiket AutoClean',
    'list_title'   => 'Papan Antrean & Slot Cuci',
    'reset_btn'    => 'Reset Antrean',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Data demo antrean AutoClean dikirim ke /teknotools/api/carwash-queue.php (3 slot aktif bersamaan, tiket A-001).',
    'privacy_link' => 'Kebijakan Privasi',
] : [
    'form_title'   => 'Join AutoClean Queue (3 Slots)',
    'name_label'   => 'Customer Name',
    'plate_label'  => 'License Plate',
    'pkg_label'    => 'Wash Package',
    'reg_btn'      => 'Get AutoClean Ticket',
    'list_title'   => 'Queue & Wash Slots Board',
    'reset_btn'    => 'Reset Queue',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Demo AutoClean queue entries are sent to /teknotools/api/carwash-queue.php (3 concurrent slots, A-001 tickets).',
    'privacy_link' => 'Privacy Policy',
];
?>
<div id="tkt-cw2-queue-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-6">
    <div id="cw2-alert" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['form_title']); ?></h2>
            <form id="cw2-form" class="space-y-4">
                <div>
                    <label for="cw2-customer-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['name_label']); ?></label>
                    <input id="cw2-customer-name" type="text" maxlength="45" required placeholder="<?php echo tkt_e($isId ? 'Contoh: Eyga' : 'e.g. Eyga'); ?>" class="tkt-input min-h-[44px]">
                </div>
                <div>
                    <label for="cw2-plate-number" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['plate_label']); ?></label>
                    <input id="cw2-plate-number" type="text" maxlength="14" required placeholder="B 1234 XYZ" class="tkt-input min-h-[44px] font-mono uppercase">
                </div>
                <div>
                    <label for="cw2-package" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['pkg_label']); ?></label>
                    <select id="cw2-package" class="tkt-input min-h-[44px]">
                        <option value="1">Cuci Reguler (20m — Rp 45.000)</option>
                        <option value="2">Cuci + Wax (35m — Rp 85.000)</option>
                        <option value="3">Cuci Detailing (60m — Rp 150.000)</option>
                    </select>
                </div>
                <button type="submit" id="cw2-submit-btn" class="tkt-btn-primary w-full"><?php echo tkt_e($t['reg_btn']); ?></button>
            </form>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['list_title']); ?></h2>
                <button type="button" id="cw2-reset-btn" class="px-3 py-1.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold"><?php echo tkt_e($t['reset_btn']); ?></button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                            <th class="py-2 pr-3"><?php echo tkt_e($isId ? 'Tiket' : 'Ticket'); ?></th>
                            <th class="py-2 pr-3"><?php echo tkt_e($isId ? 'Pelanggan / Plat' : 'Customer / Plate'); ?></th>
                            <th class="py-2 pr-3"><?php echo tkt_e($isId ? 'Paket' : 'Package'); ?></th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2"><?php echo tkt_e($isId ? 'Aksi' : 'Action'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="cw2-tbody" class="divide-y divide-slate-100 dark:divide-slate-800/70"></tbody>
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
