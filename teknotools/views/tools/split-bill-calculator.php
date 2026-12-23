<?php
/**
 * TeknoTools — Splitify v2 Bill Splitter View Partial (100% Client-Side, PHP 8.3-strict)
 */

declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'reset'           => 'Reset',
    'tab_itemized'    => 'Split Per Item (Detail)',
    'tab_quick'       => 'Split Cepat (Rata)',
    'who_title'       => 'Siapa saja yang ikut patungan?',
    'who_desc'        => 'Tambahkan nama teman yang ikut berbagi tagihan ini.',
    'person_ph'       => 'Masukkan nama (mis. Collin, Stella)',
    'add_person'      => '+ Tambah',
    'items_title'     => 'Daftar Pesanan / Item',
    'items_desc'      => 'Tambahkan item dan pilih siapa yang memesan. Item tanpa pilihan otomatis dibagi rata.',
    'item_name'       => 'Nama Item',
    'item_name_ph'    => 'mis. Ribeye Steak',
    'item_price'      => 'Harga',
    'item_qty'        => 'Qty',
    'add_item'        => 'Tambah Item',
    'quick_title'     => 'Total Tagihan',
    'quick_desc'      => 'Masukkan nominal total tagihan untuk langsung dibagi rata ke semua peserta di atas.',
    'extras_title'    => 'Pajak, Tip/Service & Diskon',
    'extras_desc'     => 'Atur biaya tambahan atau diskon. Nilai ini dibagikan secara proporsional.',
    'tax_lbl'         => 'Pajak (%)',
    'svc_lbl'         => 'Tip/Service',
    'disc_lbl'        => 'Diskon',
    'currency_lbl'    => 'Mata Uang',
    'grand_total'     => 'Grand Total',
    'subtotal'        => 'Subtotal',
    'fees_lbl'        => 'Pajak & Tip/Service',
    'breakdown_title' => 'Rincian Tagihan per Orang',
    'copy_btn'        => 'Salin Ringkasan Teks',
] : [
    'reset'           => 'Reset',
    'tab_itemized'    => 'Itemized Split (Detailed)',
    'tab_quick'       => 'Quick Split (Equal)',
    'who_title'       => 'Who is sharing the bill?',
    'who_desc'        => 'Add friends who are participating in this bill split.',
    'person_ph'       => 'Enter name (e.g. Collin, Stella)',
    'add_person'      => '+ Add',
    'items_title'     => 'Items Purchased',
    'items_desc'      => 'Add individual items and assign who ordered them. Unassigned items are split equally.',
    'item_name'       => 'Item Name',
    'item_name_ph'    => 'e.g. Ribeye Steak',
    'item_price'      => 'Price',
    'item_qty'        => 'Qty',
    'add_item'        => 'Add Item',
    'quick_title'     => 'Total Bill Amount',
    'quick_desc'      => 'Enter the total bill and it will be split equally among everyone above.',
    'extras_title'    => 'Taxes, Tips & Discounts',
    'extras_desc'     => 'Configure extra charges or discounts. These are distributed proportionally.',
    'tax_lbl'         => 'Tax (%)',
    'svc_lbl'         => 'Tip/Service',
    'disc_lbl'        => 'Discount',
    'currency_lbl'    => 'Currency',
    'grand_total'     => 'Grand Total',
    'subtotal'        => 'Subtotal',
    'fees_lbl'        => 'Tax & Tip/Service',
    'breakdown_title' => 'Individual Split Breakdown',
    'copy_btn'        => 'Copy Text Summary',
];
?>
<div id="tkt-splitify-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-5">
    <!-- Mini Brand & Reset Bar -->
    <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-tech-dark/70 px-4 py-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 rounded-xl bg-brand-600 text-white flex items-center justify-center font-extrabold text-sm flex-shrink-0" aria-hidden="true">S</span>
            <span class="text-base sm:text-lg font-extrabold tracking-tight text-slate-950 dark:text-white truncate">Splitify</span>
        </div>
        <button type="button" id="sp-reset-btn" class="inline-flex items-center gap-1.5 min-h-[38px] px-3.5 py-1.5 rounded-xl border border-red-300 dark:border-red-800/80 bg-white dark:bg-tech-card text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 text-xs font-bold transition-colors flex-shrink-0">
            <?php echo tkt_icon('refresh', 'w-3.5 h-3.5'); ?>
            <span><?php echo tkt_e($t['reset']); ?></span>
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Left Column -->
        <div class="lg:col-span-6 space-y-5">
            <!-- Mode Tabs -->
            <div class="grid grid-cols-2 gap-1.5 rounded-2xl bg-slate-200/70 dark:bg-slate-800/80 p-1.5" role="tablist" aria-label="Split mode">
                <button type="button" id="sp-tab-itemized" role="tab" aria-selected="true" aria-controls="sp-itemized-section" data-mode="itemized" class="min-h-[42px] rounded-xl px-2.5 py-2 text-xs sm:text-sm font-bold transition-all bg-white dark:bg-tech-card text-slate-950 dark:text-white shadow-sm">
                    <?php echo tkt_e($t['tab_itemized']); ?>
                </button>
                <button type="button" id="sp-tab-quick" role="tab" aria-selected="false" aria-controls="sp-quick-section" data-mode="quick" class="min-h-[42px] rounded-xl px-2.5 py-2 text-xs sm:text-sm font-bold transition-all text-slate-600 dark:text-slate-300 hover:text-slate-950 dark:hover:text-white">
                    <?php echo tkt_e($t['tab_quick']); ?>
                </button>
            </div>

            <!-- Who is sharing the bill? -->
            <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-3">
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['who_title']); ?></h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"><?php echo tkt_e($t['who_desc']); ?></p>
                </div>
                <form id="sp-person-form" class="flex flex-col sm:flex-row gap-2">
                    <input id="sp-person-input" type="text" maxlength="32" required placeholder="<?php echo tkt_e($t['person_ph']); ?>" class="tkt-input min-h-[44px] flex-1">
                    <button type="submit" class="tkt-btn-primary px-5 whitespace-nowrap"><?php echo tkt_e($t['add_person']); ?></button>
                </form>
                <div id="sp-people-list" class="flex flex-wrap gap-2"></div>
            </section>

            <!-- Mode Itemized: Items Purchased -->
            <section id="sp-itemized-section" role="tabpanel" aria-labelledby="sp-tab-itemized" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-4">
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['items_title']); ?></h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"><?php echo tkt_e($t['items_desc']); ?></p>
                </div>
                <form id="sp-item-form" class="grid grid-cols-12 gap-2.5 items-end">
                    <div class="col-span-12 sm:col-span-5">
                        <label for="sp-item-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['item_name']); ?></label>
                        <input id="sp-item-name" type="text" maxlength="60" required placeholder="<?php echo tkt_e($t['item_name_ph']); ?>" class="tkt-input min-h-[42px]">
                    </div>
                    <div class="col-span-6 sm:col-span-3">
                        <label for="sp-item-price" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['item_price']); ?></label>
                        <input id="sp-item-price" type="number" min="0" step="any" required placeholder="0" class="tkt-input min-h-[42px] font-mono">
                    </div>
                    <div class="col-span-3 sm:col-span-2">
                        <label for="sp-item-qty" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['item_qty']); ?></label>
                        <input id="sp-item-qty" type="number" min="1" max="999" value="1" required class="tkt-input min-h-[42px] font-mono">
                    </div>
                    <div class="col-span-3 sm:col-span-2">
                        <button type="submit" class="tkt-btn-primary w-full min-h-[42px] px-2 text-xs whitespace-nowrap"><?php echo tkt_e($t['add_item']); ?></button>
                    </div>
                </form>
                <div id="sp-items-list" class="space-y-2.5"></div>
            </section>

            <!-- Mode Quick: Total Bill Amount -->
            <section id="sp-quick-section" role="tabpanel" aria-labelledby="sp-tab-quick" class="hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-3">
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['quick_title']); ?></h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"><?php echo tkt_e($t['quick_desc']); ?></p>
                </div>
                <div class="flex items-stretch">
                    <span id="sp-quick-prefix" class="inline-flex items-center px-3.5 rounded-l-xl border border-r-0 border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-sm font-bold text-slate-700 dark:text-slate-200 font-mono">Rp</span>
                    <input id="sp-quick-total" type="number" min="0" step="any" placeholder="0" class="tkt-input rounded-l-none min-h-[48px] text-base font-mono font-bold">
                </div>
            </section>

            <!-- Taxes, Tips & Discounts -->
            <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-4">
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['extras_title']); ?></h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"><?php echo tkt_e($t['extras_desc']); ?></p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="sp-tax-pct" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['tax_lbl']); ?></label>
                        <div class="flex items-stretch">
                            <input id="sp-tax-pct" type="number" min="0" step="0.1" value="0" class="tkt-input rounded-r-none min-h-[42px] font-mono">
                            <span class="inline-flex items-center px-3 rounded-r-xl border border-l-0 border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300">%</span>
                        </div>
                    </div>

                    <div>
                        <label for="sp-currency" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['currency_lbl']); ?></label>
                        <select id="sp-currency" class="tkt-input min-h-[42px]">
                            <option value="IDR">Rp (IDR)</option>
                            <option value="USD">$ (USD)</option>
                            <option value="SGD">S$ (SGD)</option>
                            <option value="MYR">RM (MYR)</option>
                        </select>
                    </div>

                    <div>
                        <label for="sp-svc-amt" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['svc_lbl']); ?></label>
                        <div class="flex items-stretch gap-1.5">
                            <div class="flex items-stretch flex-1 min-w-0">
                                <span id="sp-svc-prefix" class="inline-flex items-center px-2.5 rounded-l-xl border border-r-0 border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 font-mono">Rp</span>
                                <input id="sp-svc-amt" type="number" min="0" step="0.1" value="0" class="tkt-input rounded-l-none min-h-[42px] font-mono min-w-0">
                            </div>
                            <select id="sp-svc-type" aria-label="Service charge unit" class="tkt-input w-[72px] px-2 min-h-[42px] text-xs font-bold flex-shrink-0">
                                <option value="flat">Rp</option>
                                <option value="percent">%</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="sp-disc-amt" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($t['disc_lbl']); ?></label>
                        <div class="flex items-stretch gap-1.5">
                            <div class="flex items-stretch flex-1 min-w-0">
                                <span id="sp-disc-prefix" class="inline-flex items-center px-2.5 rounded-l-xl border border-r-0 border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 font-mono">Rp</span>
                                <input id="sp-disc-amt" type="number" min="0" step="0.1" value="0" class="tkt-input rounded-l-none min-h-[42px] font-mono min-w-0">
                            </div>
                            <select id="sp-disc-type" aria-label="Discount unit" class="tkt-input w-[72px] px-2 min-h-[42px] text-xs font-bold flex-shrink-0">
                                <option value="flat">Rp</option>
                                <option value="percent">%</option>
                            </select>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Right Column: Sticky Summary -->
        <aside class="lg:col-span-6 lg:sticky lg:top-20 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-6 space-y-5">
            <!-- Grand Total Highlight -->
            <div class="rounded-2xl border border-brand-200/80 dark:border-brand-900/70 bg-gradient-to-br from-brand-50 via-rose-50 to-slate-50 dark:from-brand-950/60 dark:via-tech-card dark:to-tech-dark p-5 text-center space-y-3">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['grand_total']); ?></p>
                <div id="sp-grand-total" class="text-3xl sm:text-4xl font-extrabold font-mono text-slate-950 dark:text-white tracking-tight">Rp 0</div>
                <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-200/80 dark:border-slate-800 text-xs sm:text-sm">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['subtotal']); ?></p>
                        <p id="sp-subtotal" class="font-mono font-bold text-slate-900 dark:text-white mt-0.5">Rp 0</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400"><?php echo tkt_e($t['fees_lbl']); ?></p>
                        <p id="sp-fees" class="font-mono font-bold text-brand-600 dark:text-brand-400 mt-0.5">+Rp 0</p>
                    </div>
                </div>
            </div>

            <!-- Individual Split Breakdown -->
            <div class="space-y-3">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['breakdown_title']); ?></h2>
                <div id="sp-breakdown-list" class="space-y-2.5"></div>
            </div>

            <!-- Copy Button -->
            <button type="button" id="sp-copy-btn" class="tkt-btn-primary w-full py-3 text-sm sm:text-base">
                <?php echo tkt_icon('copy', 'w-4 h-4'); ?>
                <span id="sp-copy-label"><?php echo tkt_e($t['copy_btn']); ?></span>
            </button>
        </aside>
    </div>
</div>
