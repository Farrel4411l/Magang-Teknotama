<?php
declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'people_title'  => '1. Peserta Patungan',
    'person_ph'     => 'Nama peserta baru...',
    'add_person'    => 'Tambah',
    'paste_title'   => '2. Tempel Teks Struk (Opsional)',
    'paste_ph'      => "Contoh:\n2x Nasi Goreng Spesial 45.000\nEs Teh Manis 12.000\nAyam Bakar Madu 65.000",
    'parse_btn'     => 'Parse Teks Struk',
    'manual_title'  => '3. Tambah Item Manual',
    'item_name'     => 'Nama Item',
    'item_price'    => 'Harga Satuan',
    'item_qty'      => 'Qty',
    'add_item'      => 'Tambah Item',
    'items_title'   => '4. Daftar Item & Pembagian',
    'extras_title'  => '5. Pajak, Service, & Diskon',
    'tax_lbl'       => 'Pajak (%)',
    'svc_lbl'       => 'Service (%)',
    'disc_lbl'      => 'Diskon (Nominal)',
    'summary_title' => 'Ringkasan Split Bill',
    'copy_btn'      => 'Salin Ringkasan',
    'copied_msg'    => 'Ringkasan disalin ke clipboard.',
] : [
    'people_title'  => '1. Participants',
    'person_ph'     => 'New participant name...',
    'add_person'    => 'Add',
    'paste_title'   => '2. Paste Receipt Text (Optional)',
    'paste_ph'      => "Example:\n2x Special Fried Rice 45.000\nIced Tea 12.000\nGrilled Chicken 65.000",
    'parse_btn'     => 'Parse Receipt Text',
    'manual_title'  => '3. Add Item Manually',
    'item_name'     => 'Item Name',
    'item_price'    => 'Unit Price',
    'item_qty'      => 'Qty',
    'add_item'      => 'Add Item',
    'items_title'   => '4. Items & Assignment',
    'extras_title'  => '5. Tax, Service, & Discount',
    'tax_lbl'       => 'Tax (%)',
    'svc_lbl'       => 'Service (%)',
    'disc_lbl'      => 'Discount (Amount)',
    'summary_title' => 'Split Bill Summary',
    'copy_btn'      => 'Copy Summary',
    'copied_msg'    => 'Summary copied to clipboard.',
];
?>
<div id="tkt-splitify-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-6">
    <div id="sp-alert" role="status" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 space-y-5">
            <!-- 1. Participants -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-3">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['people_title']); ?></h2>
                <form id="sp-person-form" class="flex gap-2">
                    <input id="sp-person-input" type="text" maxlength="32" placeholder="<?php echo tkt_e($t['person_ph']); ?>" class="tkt-input min-h-[42px] flex-1">
                    <button type="submit" class="tkt-btn-primary px-4 text-xs sm:text-sm"><?php echo tkt_e($t['add_person']); ?></button>
                </form>
                <div id="sp-people-list" class="flex flex-wrap gap-2"></div>
            </div>

            <!-- 2. Paste Receipt Text -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-3">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['paste_title']); ?></h2>
                <textarea id="sp-receipt-text" rows="4" placeholder="<?php echo tkt_e($t['paste_ph']); ?>" class="tkt-input font-mono text-xs"></textarea>
                <button type="button" id="sp-parse-btn" class="tkt-btn-secondary w-full sm:w-auto px-5 text-xs sm:text-sm"><?php echo tkt_e($t['parse_btn']); ?></button>
            </div>

            <!-- 3. Add Item Manually -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-3">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['manual_title']); ?></h2>
                <form id="sp-item-form" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                    <div class="sm:col-span-5">
                        <label for="sp-item-name" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1"><?php echo tkt_e($t['item_name']); ?></label>
                        <input id="sp-item-name" type="text" maxlength="60" required class="tkt-input min-h-[42px]">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="sp-item-price" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1"><?php echo tkt_e($t['item_price']); ?></label>
                        <input id="sp-item-price" type="number" min="1" step="any" required class="tkt-input min-h-[42px] font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="sp-item-qty" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1"><?php echo tkt_e($t['item_qty']); ?></label>
                        <input id="sp-item-qty" type="number" min="1" max="99" value="1" required class="tkt-input min-h-[42px] font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="tkt-btn-primary w-full min-h-[42px] text-xs"><?php echo tkt_e($t['add_item']); ?></button>
                    </div>
                </form>
            </div>

            <!-- 4. Items List -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-3">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['items_title']); ?></h2>
                <div id="sp-items-list" class="space-y-2.5"></div>
            </div>
        </div>

        <!-- Right: Tax/Service/Discount + Summary -->
        <aside class="lg:col-span-5 space-y-5">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-3">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['extras_title']); ?></h2>
                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label for="sp-tax-pct" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1"><?php echo tkt_e($t['tax_lbl']); ?></label>
                        <input id="sp-tax-pct" type="number" min="0" max="100" step="0.5" value="10" class="tkt-input min-h-[40px] font-mono text-xs">
                    </div>
                    <div>
                        <label for="sp-svc-pct" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1"><?php echo tkt_e($t['svc_lbl']); ?></label>
                        <input id="sp-svc-pct" type="number" min="0" max="100" step="0.5" value="5" class="tkt-input min-h-[40px] font-mono text-xs">
                    </div>
                    <div>
                        <label for="sp-disc-amt" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1"><?php echo tkt_e($t['disc_lbl']); ?></label>
                        <input id="sp-disc-amt" type="number" min="0" step="any" value="0" class="tkt-input min-h-[40px] font-mono text-xs">
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['summary_title']); ?></h2>
                    <button type="button" id="sp-copy-btn" class="tkt-btn-secondary px-3 py-1.5 text-xs"><?php echo tkt_e($t['copy_btn']); ?></button>
                </div>
                <div id="sp-summary-list" class="space-y-2.5 text-xs sm:text-sm"></div>
                <div class="border-t border-slate-200 dark:border-slate-800 pt-3 flex items-center justify-between text-sm font-extrabold text-slate-900 dark:text-white">
                    <span>Total</span>
                    <span id="sp-grand-total" class="font-mono text-brand-600 dark:text-brand-400">Rp 0</span>
                </div>
            </div>
        </aside>
    </div>
</div>
