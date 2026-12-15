<?php
declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'form_title'   => 'Daftar Antrean Servis Bengkel',
    'name_label'   => 'Nama Pelanggan',
    'svc_label'    => 'Jenis Servis',
    'reg_btn'      => 'Ambil Nomor Antrean',
    'list_title'   => 'Papan Antrean Bengkel',
    'reset_btn'    => 'Reset Antrean',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Data demo antrean bengkel dikirim ke /teknotools/api/workshop-queue.php tanpa data pelat atau kontak pribadi.',
    'privacy_link' => 'Kebijakan Privasi',
] : [
    'form_title'   => 'Register Workshop Service',
    'name_label'   => 'Customer Name',
    'svc_label'    => 'Service Type',
    'reg_btn'      => 'Get Queue Number',
    'list_title'   => 'Workshop Queue Board',
    'reset_btn'    => 'Reset Queue',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Demo workshop queue entries are sent to /teknotools/api/workshop-queue.php with no personal contact data.',
    'privacy_link' => 'Privacy Policy',
];
?>
<div id="tkt-ws-queue-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-6">
    <div id="ws-alert" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['form_title']); ?></h2>
            <form id="ws-reg-form" class="space-y-4">
                <div>
                    <label for="ws-customer-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['name_label']); ?></label>
                    <input id="ws-customer-name" type="text" maxlength="45" required placeholder="<?php echo tkt_e($isId ? 'Contoh: Emilio' : 'e.g. Emilio'); ?>" class="tkt-input min-h-[44px]">
                </div>
                <div>
                    <label for="ws-service-type" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['svc_label']); ?></label>
                    <select id="ws-service-type" class="tkt-input min-h-[44px]">
                        <option value="Ganti Oli"><?php echo tkt_e($isId ? 'Ganti Oli (Jalur Express)' : 'Oil Change (Express)'); ?></option>
                        <option value="Servis Ringan"><?php echo tkt_e($isId ? 'Servis Ringan (Jalur Express)' : 'Light Service (Express)'); ?></option>
                        <option value="Tune Up"><?php echo tkt_e($isId ? 'Tune Up (Jalur Reguler)' : 'Tune Up (Regular)'); ?></option>
                        <option value="Servis Berat"><?php echo tkt_e($isId ? 'Servis Berat (Jalur Reguler)' : 'Heavy Service (Regular)'); ?></option>
                    </select>
                </div>
                <button type="submit" id="ws-reg-btn" class="tkt-btn-primary w-full"><?php echo tkt_e($t['reg_btn']); ?></button>
            </form>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['list_title']); ?></h2>
                <button type="button" id="ws-reset-btn" class="px-3 py-1.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold hover:opacity-90"><?php echo tkt_e($t['reset_btn']); ?></button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                            <th class="py-2 pr-3"><?php echo tkt_e($isId ? 'Tiket' : 'Ticket'); ?></th>
                            <th class="py-2 pr-3"><?php echo tkt_e($isId ? 'Pelanggan' : 'Customer'); ?></th>
                            <th class="py-2 pr-3"><?php echo tkt_e($isId ? 'Servis' : 'Service'); ?></th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2"><?php echo tkt_e($isId ? 'Aksi' : 'Action'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="ws-queue-tbody" class="divide-y divide-slate-100 dark:divide-slate-800/70"></tbody>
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
