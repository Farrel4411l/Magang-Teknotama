<?php
/**
 * Tool #5 UI: Password & Hash Generator (PHP 8.3-strict)
 */
declare(strict_types=1);

$isId = ($lang === 'id');
?>
<div id="tkt-pw-tool" class="space-y-6">
    <!-- Mode Tabs -->
    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-tech-dark border border-slate-200 dark:border-slate-700 p-1" role="tablist">
        <button type="button" role="tab" aria-selected="true" data-pw-tab="password" class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold bg-white dark:bg-tech-card text-brand-600 dark:text-brand-400 shadow-sm">
            <?php echo tkt_e($isId ? 'Generator Password' : 'Password Generator'); ?>
        </button>
        <button type="button" role="tab" aria-selected="false" data-pw-tab="hash" class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold text-slate-600 dark:text-slate-300">
            <?php echo tkt_e($isId ? 'Hash SHA-256 / MD5' : 'SHA-256 / MD5 Hash'); ?>
        </button>
    </div>

    <!-- PASSWORD PANEL -->
    <div id="pw-panel-password" class="space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-tech-dark/40 p-4 sm:p-5">
            <div class="space-y-4">
                <div>
                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                        <label for="pw-length"><?php echo tkt_e($isId ? 'Panjang Password' : 'Password Length'); ?></label>
                        <span id="pw-length-val" class="text-brand-600 dark:text-brand-400 font-extrabold">16</span>
                    </div>
                    <input id="pw-length" type="range" min="8" max="64" value="16" class="tkt-range">
                </div>

                <div>
                    <label for="pw-count" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                        <?php echo tkt_e($isId ? 'Jumlah Sekaligus' : 'Quantity'); ?>
                    </label>
                    <select id="pw-count" class="tkt-input">
                        <option value="1">1</option>
                        <option value="3" selected>3</option>
                        <option value="5">5</option>
                        <option value="10">10</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-dark px-3 py-2.5 cursor-pointer">
                    <input type="checkbox" id="pw-upper" checked class="accent-brand-600 w-4 h-4">
                    <span><?php echo tkt_e($isId ? 'Huruf Besar (A-Z)' : 'Uppercase (A-Z)'); ?></span>
                </label>
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-dark px-3 py-2.5 cursor-pointer">
                    <input type="checkbox" id="pw-lower" checked class="accent-brand-600 w-4 h-4">
                    <span><?php echo tkt_e($isId ? 'Huruf Kecil (a-z)' : 'Lowercase (a-z)'); ?></span>
                </label>
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-dark px-3 py-2.5 cursor-pointer">
                    <input type="checkbox" id="pw-digits" checked class="accent-brand-600 w-4 h-4">
                    <span><?php echo tkt_e($isId ? 'Angka (0-9)' : 'Digits (0-9)'); ?></span>
                </label>
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-dark px-3 py-2.5 cursor-pointer">
                    <input type="checkbox" id="pw-symbols" checked class="accent-brand-600 w-4 h-4">
                    <span><?php echo tkt_e($isId ? 'Simbol (!@#$%)' : 'Symbols (!@#$%)'); ?></span>
                </label>
                <label class="sm:col-span-2 flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-dark px-3 py-2.5 cursor-pointer">
                    <input type="checkbox" id="pw-no-ambiguous" class="accent-brand-600 w-4 h-4">
                    <span><?php echo tkt_e($isId ? 'Hindari karakter mirip (0, O, l, 1, I)' : 'Exclude ambiguous characters (0, O, l, 1, I)'); ?></span>
                </label>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div id="pw-entropy-badge" class="text-xs font-bold text-slate-600 dark:text-slate-300"></div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="pw-generate-btn" class="tkt-btn-primary">
                    <?php echo tkt_icon('refresh', 'w-4 h-4'); ?>
                    <span><?php echo tkt_e($isId ? 'Generate Password Baru' : 'Generate New Passwords'); ?></span>
                </button>
                <button type="button" id="pw-copy-all-btn" class="tkt-btn-secondary">
                    <?php echo tkt_icon('copy', 'w-4 h-4'); ?>
                    <span><?php echo tkt_e($isId ? 'Salin Semua' : 'Copy All'); ?></span>
                </button>
            </div>
        </div>

        <ul id="pw-results-list" class="space-y-2.5"></ul>
    </div>

    <!-- HASH PANEL -->
    <div id="pw-panel-hash" class="hidden space-y-5">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label for="hash-text-input" class="text-xs font-bold text-slate-700 dark:text-slate-200">
                        <?php echo tkt_e($isId ? 'Teks Input untuk Dihitung Hash-nya' : 'Input Text to Hash'); ?>
                    </label>
                    <label for="hash-file-input" class="text-xs font-bold text-brand-600 dark:text-brand-400 cursor-pointer hover:underline">
                        <?php echo tkt_e($isId ? 'Atau pilih file lokal...' : 'Or pick local file...'); ?>
                        <input id="hash-file-input" type="file" class="sr-only">
                    </label>
                </div>
                <textarea id="hash-text-input" rows="4" class="tkt-input font-mono text-xs" placeholder="<?php echo tkt_e($isId ? 'Ketik teks di sini...' : 'Type text here...'); ?>">teknotools-privacy-check</textarea>
                <p id="hash-source-meta" class="text-[11px] text-slate-500 dark:text-slate-400"></p>
            </div>

            <div class="space-y-2">
                <label for="hash-compare-input" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                    <?php echo tkt_e($isId ? 'Bandingkan dengan Hash Pembanding (Opsional)' : 'Compare Expected Checksum (Optional)'); ?>
                </label>
                <input id="hash-compare-input" type="text" class="tkt-input font-mono text-xs" placeholder="<?php echo tkt_e($isId ? 'Tempel MD5 atau SHA-256 di sini...' : 'Paste expected MD5 or SHA-256 hash...'); ?>">
                <div id="hash-compare-result" class="hidden rounded-xl border px-3.5 py-2 text-xs font-bold"></div>
            </div>
        </div>

        <div class="space-y-2.5" id="hash-outputs">
            <?php foreach (['MD5' => 'hash-out-md5', 'SHA-256' => 'hash-out-sha256', 'SHA-384' => 'hash-out-sha384', 'SHA-512' => 'hash-out-sha512'] as $algo => $elemId): ?>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-tech-dark/50 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-brand-600 dark:text-brand-400"><?php echo tkt_e($algo); ?></span>
                    <p id="<?php echo tkt_e($elemId); ?>" class="text-xs font-mono text-slate-900 dark:text-slate-100 break-all mt-0.5"></p>
                </div>
                <button type="button" data-copy-target="<?php echo tkt_e($elemId); ?>" class="tkt-btn-secondary text-xs min-h-[36px] py-1.5 flex-shrink-0">
                    <?php echo tkt_icon('copy', 'w-3.5 h-3.5'); ?>
                    <span><?php echo tkt_e($isId ? 'Salin' : 'Copy'); ?></span>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
