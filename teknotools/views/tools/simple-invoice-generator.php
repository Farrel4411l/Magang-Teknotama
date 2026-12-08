<?php
/**
 * Tool #7 UI: Simple Invoice Generator (100% Generic Client-Side A4 PDF)
 * PHP 8.3-strict
 */
declare(strict_types=1);

$isId = ($lang === 'id');
?>
<div id="tkt-invoice-tool" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
    <!-- Form Controls (Left / Top) -->
    <div class="xl:col-span-7 space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label for="inv-number" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                    <?php echo tkt_e($isId ? 'Nomor Invoice' : 'Invoice Number'); ?>
                </label>
                <input id="inv-number" type="text" class="tkt-input font-mono" value="INV-2026-001">
            </div>
            <div>
                <label for="inv-date" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                    <?php echo tkt_e($isId ? 'Tanggal Terbit' : 'Issue Date'); ?>
                </label>
                <input id="inv-date" type="date" class="tkt-input" value="2026-12-08">
            </div>
            <div>
                <label for="inv-currency" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                    <?php echo tkt_e($isId ? 'Mata Uang' : 'Currency'); ?>
                </label>
                <select id="inv-currency" class="tkt-input">
                    <option value="IDR" selected>IDR (Rp)</option>
                    <option value="USD">USD ($)</option>
                    <option value="SGD">SGD (S$)</option>
                    <option value="EUR">EUR (€)</option>
                    <option value="GBP">GBP (£)</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-3.5 space-y-2.5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <?php echo tkt_e($isId ? 'Pengirim (Dari)' : 'From (Sender)'); ?>
                </p>
                <input id="inv-from-name" type="text" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Nama Anda / Bisnis' : 'Your Name / Business'); ?>" value="<?php echo tkt_e($isId ? 'Studio Kreatif Nusantara' : 'Nusantara Creative Studio'); ?>">
                <textarea id="inv-from-addr" rows="2" class="tkt-input text-xs" placeholder="<?php echo tkt_e($isId ? 'Alamat, email, atau nomor kontak' : 'Address, email, or phone'); ?>"><?php echo tkt_e($isId ? 'Jl. Merdeka No. 10, Jakarta • halo@bisnisanda.com' : '10 Merdeka Street, Jakarta • hello@yourbusiness.com'); ?></textarea>
                <div class="flex items-center justify-between gap-2 pt-1">
                    <label for="inv-logo-input" class="text-xs font-bold text-brand-600 dark:text-brand-400 cursor-pointer hover:underline">
                        <?php echo tkt_e($isId ? '+ Unggah Logo (Opsional)' : '+ Upload Logo (Optional)'); ?>
                        <input id="inv-logo-input" type="file" accept="image/png,image/jpeg" class="sr-only">
                    </label>
                    <button type="button" id="inv-logo-clear" class="hidden text-xs font-bold text-slate-400 hover:text-red-600">
                        <?php echo tkt_e($isId ? 'Hapus Logo' : 'Remove'); ?>
                    </button>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-3.5 space-y-2.5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <?php echo tkt_e($isId ? 'Ditagihkan Kepada' : 'Bill To (Client)'); ?>
                </p>
                <input id="inv-to-name" type="text" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Nama Klien / Perusahaan' : 'Client / Company Name'); ?>" value="<?php echo tkt_e($isId ? 'PT Maju Bersama' : 'Acme Corp'); ?>">
                <textarea id="inv-to-addr" rows="2" class="tkt-input text-xs" placeholder="<?php echo tkt_e($isId ? 'Alamat atau email klien' : 'Client address or email'); ?>"><?php echo tkt_e($isId ? 'Jakarta Selatan • finance@klien.co.id' : 'South Jakarta • ap@client.com'); ?></textarea>
                <div>
                    <label for="inv-due" class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 mb-1">
                        <?php echo tkt_e($isId ? 'Jatuh Tempo' : 'Due Date'); ?>
                    </label>
                    <input id="inv-due" type="date" class="tkt-input text-xs" value="2026-12-22">
                </div>
            </div>
        </div>

        <!-- Dynamic Line Items -->
        <div class="space-y-2.5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                    <?php echo tkt_e($isId ? 'Rincian Item / Jasa' : 'Line Items'); ?>
                </p>
                <button type="button" id="inv-add-row" class="tkt-btn-secondary text-xs min-h-[36px] py-1 px-3">
                    <?php echo tkt_icon('plus', 'w-3.5 h-3.5'); ?>
                    <span><?php echo tkt_e($isId ? 'Tambah Baris' : 'Add Item'); ?></span>
                </button>
            </div>
            <div id="inv-items-container" class="space-y-2"></div>
        </div>

        <!-- Discount, Tax & Notes -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="inv-discount" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                    <?php echo tkt_e($isId ? 'Diskon (%)' : 'Discount (%)'); ?>
                </label>
                <input id="inv-discount" type="number" min="0" max="100" step="0.5" value="0" class="tkt-input">
            </div>
            <div>
                <label for="inv-tax" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                    <?php echo tkt_e($isId ? 'Pajak / PPN (%)' : 'Tax / VAT (%)'); ?>
                </label>
                <input id="inv-tax" type="number" min="0" max="100" step="0.5" value="11" class="tkt-input">
            </div>
        </div>

        <div>
            <label for="inv-notes" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                <?php echo tkt_e($isId ? 'Catatan Pembayaran / Rekening Bank' : 'Payment Instructions / Notes'); ?>
            </label>
            <textarea id="inv-notes" rows="2" class="tkt-input text-xs"><?php echo tkt_e($isId ? 'Transfer ke Bank ABC No. Rek 123-456-7890 a/n Studio Kreatif Nusantara.' : 'Please transfer payment within 14 days to Bank ABC Acc 123-456-7890.'); ?></textarea>
        </div>

        <div class="flex flex-wrap gap-2.5 pt-1">
            <button type="button" id="inv-download-pdf" class="tkt-btn-primary">
                <?php echo tkt_icon('download', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? 'Unduh Invoice PDF (A4)' : 'Download PDF Invoice (A4)'); ?></span>
            </button>
            <button type="button" id="inv-reset-btn" class="tkt-btn-secondary">
                <?php echo tkt_e($isId ? 'Reset Draf' : 'Reset Draft'); ?>
            </button>
        </div>
    </div>

    <!-- Live A4 Paper Preview (Right / Bottom) -->
    <div class="xl:col-span-5">
        <div class="rounded-2xl border border-slate-300 bg-white text-slate-900 p-5 sm:p-6 shadow-md space-y-5">
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-4">
                <div class="space-y-1 min-w-0">
                    <img id="inv-prev-logo" src="" alt="Invoice Logo" class="hidden max-h-12 w-auto object-contain mb-2">
                    <p id="inv-prev-from-name" class="text-sm font-extrabold text-slate-950 break-words"></p>
                    <p id="inv-prev-from-addr" class="text-[11px] text-slate-500 whitespace-pre-line break-words"></p>
                </div>
                <div class="text-right flex-shrink-0">
                    <p class="text-lg font-extrabold tracking-tight text-brand-600">INVOICE</p>
                    <p id="inv-prev-number" class="text-xs font-mono font-bold text-slate-800"></p>
                    <p id="inv-prev-dates" class="text-[11px] text-slate-500 mt-1"></p>
                </div>
            </div>

            <div class="text-xs space-y-0.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400"><?php echo tkt_e($isId ? 'Ditagihkan Kepada' : 'Bill To'); ?></p>
                <p id="inv-prev-to-name" class="font-extrabold text-slate-900"></p>
                <p id="inv-prev-to-addr" class="text-[11px] text-slate-500 whitespace-pre-line break-words"></p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500">
                            <th class="py-2 text-left font-bold"><?php echo tkt_e($isId ? 'Item' : 'Item'); ?></th>
                            <th class="py-2 text-right font-bold"><?php echo tkt_e($isId ? 'Qty' : 'Qty'); ?></th>
                            <th class="py-2 text-right font-bold"><?php echo tkt_e($isId ? 'Total' : 'Total'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="inv-prev-items" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 pt-3 space-y-1 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal</span>
                    <span id="inv-prev-subtotal" class="font-mono"></span>
                </div>
                <div id="inv-prev-disc-row" class="hidden flex justify-between text-slate-600">
                    <span id="inv-prev-disc-label"></span>
                    <span id="inv-prev-disc-val" class="font-mono"></span>
                </div>
                <div id="inv-prev-tax-row" class="hidden flex justify-between text-slate-600">
                    <span id="inv-prev-tax-label"></span>
                    <span id="inv-prev-tax-val" class="font-mono"></span>
                </div>
                <div class="flex justify-between text-sm font-extrabold text-slate-950 pt-2 border-t border-slate-200">
                    <span>Total</span>
                    <span id="inv-prev-total" class="font-mono text-brand-600"></span>
                </div>
            </div>

            <p id="inv-prev-notes" class="text-[11px] text-slate-500 border-t border-slate-100 pt-3 whitespace-pre-line break-words"></p>
        </div>
    </div>
</div>
