<?php
declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'form_title'    => 'Buat Pesanan Antrean Kafe',
    'name_label'    => 'Nama Pemesan',
    'menu_label'    => 'Menu Best Seller',
    'party_label'   => 'Jumlah Orang (1–12)',
    'submit_btn'    => 'Masuk Antrean Kafe',
    'list_title'    => 'Daftar Antrean Kafe Real-Time',
    'active_cap'    => 'Maks. 3 slot CONFIRMED aktif (60 detik)',
    'notice_title'  => 'Live API Notice:',
    'notice_body'   => 'Data demo antrean dikirim ke /teknotools/api/cafe-queue.php untuk sinkronisasi timer 60 detik lintas tab.',
    'privacy_link'  => 'Kebijakan Privasi',
] : [
    'form_title'    => 'Place Cafe Queue Order',
    'name_label'    => 'Customer Name',
    'menu_label'    => 'Best Seller Menu',
    'party_label'   => 'Party Size (1–12)',
    'submit_btn'    => 'Join Cafe Queue',
    'list_title'    => 'Real-Time Cafe Queue Board',
    'active_cap'    => 'Max 3 active CONFIRMED slots (60s)',
    'notice_title'  => 'Live API Notice:',
    'notice_body'   => 'Demo queue entries are sent to /teknotools/api/cafe-queue.php for 60s timer synchronization.',
    'privacy_link'  => 'Privacy Policy',
];
?>
<div id="tkt-cafe-queue-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-6">
    <div id="cafe-alert" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['form_title']); ?></h2>
            <form id="cafe-order-form" class="space-y-4">
                <div>
                    <label for="cafe-customer-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['name_label']); ?></label>
                    <input id="cafe-customer-name" type="text" maxlength="45" required placeholder="<?php echo tkt_e($isId ? 'Contoh: Lee' : 'e.g. Lee'); ?>" class="tkt-input min-h-[44px]">
                </div>
                <div>
                    <label for="cafe-menu-choice" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['menu_label']); ?></label>
                    <select id="cafe-menu-choice" class="tkt-input min-h-[44px]">
                        <option value="Kopi Susu Gula Aren">Kopi Susu Gula Aren</option>
                        <option value="Matcha Latte">Matcha Latte</option>
                        <option value="Caramel Macchiato">Caramel Macchiato</option>
                        <option value="Croissant Butter">Croissant Butter</option>
                        <option value="Americano Iced">Americano Iced</option>
                    </select>
                </div>
                <div>
                    <label for="cafe-party-size" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['party_label']); ?></label>
                    <input id="cafe-party-size" type="number" min="1" max="12" value="2" required class="tkt-input min-h-[44px] font-mono">
                </div>
                <button type="submit" id="cafe-submit-btn" class="tkt-btn-primary w-full"><?php echo tkt_e($t['submit_btn']); ?></button>
            </form>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['list_title']); ?></h2>
                <span class="px-2.5 py-1 rounded-full bg-amber-500/10 text-amber-700 dark:text-amber-300 text-xs font-bold"><?php echo tkt_e($t['active_cap']); ?></span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                            <th class="py-2 pr-3">#</th>
                            <th class="py-2 pr-3"><?php echo tkt_e($isId ? 'Pemesan' : 'Customer'); ?></th>
                            <th class="py-2 pr-3">Menu</th>
                            <th class="py-2 pr-3"><?php echo tkt_e($isId ? 'Pax' : 'Pax'); ?></th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody id="cafe-queue-tbody" class="divide-y divide-slate-100 dark:divide-slate-800/70"></tbody>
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
