<?php
/**
 * Tool #4 UI: JSON Formatter & Validator (PHP 8.3-strict)
 */
declare(strict_types=1);

$isId = ($lang === 'id');
?>
<div id="tkt-json-tool" class="space-y-4">
    <!-- Controls Toolbar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="json-format-btn" class="tkt-btn-primary">
                <?php echo tkt_e($isId ? 'Rapikan (Format)' : 'Format / Beautify'); ?>
            </button>
            <button type="button" id="json-minify-btn" class="tkt-btn-secondary">
                <?php echo tkt_e($isId ? 'Minify' : 'Minify'); ?>
            </button>
            <button type="button" id="json-sort-btn" class="tkt-btn-secondary">
                <?php echo tkt_e($isId ? 'Urutkan Key A-Z' : 'Sort Keys A-Z'); ?>
            </button>
            <select id="json-indent" class="tkt-input w-auto h-[44px]" aria-label="Indentation">
                <option value="2" selected><?php echo tkt_e($isId ? '2 Spasi' : '2 Spaces'); ?></option>
                <option value="4"><?php echo tkt_e($isId ? '4 Spasi' : '4 Spaces'); ?></option>
                <option value="tab">Tab</option>
            </select>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <label for="json-file-input" class="tkt-btn-secondary cursor-pointer">
                <?php echo tkt_icon('upload', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? 'Muat .json' : 'Load .json'); ?></span>
                <input id="json-file-input" type="file" accept=".json,application/json,text/plain" class="sr-only">
            </label>
            <button type="button" id="json-sample-btn" class="tkt-btn-secondary">
                <?php echo tkt_e($isId ? 'Contoh' : 'Sample'); ?>
            </button>
            <button type="button" id="json-clear-btn" class="tkt-btn-secondary">
                <?php echo tkt_e($isId ? 'Hapus' : 'Clear'); ?>
            </button>
        </div>
    </div>

    <!-- Validation Status Banner -->
    <div id="json-status" class="rounded-xl border px-4 py-2.5 text-xs font-bold hidden"></div>

    <!-- Dual Pane Editor -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="space-y-1.5">
            <div class="flex items-center justify-between text-xs font-bold text-slate-600 dark:text-slate-300">
                <label for="json-input"><?php echo tkt_e($isId ? 'Input JSON Mentah' : 'Raw JSON Input'); ?></label>
                <span id="json-input-meta" class="font-mono text-[11px] text-slate-400"></span>
            </div>
            <textarea
                id="json-input"
                rows="14"
                spellcheck="false"
                placeholder='{"nama": "TeknoTools", "aktif": true}'
                class="tkt-input font-mono text-xs leading-relaxed"
            ></textarea>
        </div>

        <div class="space-y-1.5">
            <div class="flex items-center justify-between text-xs font-bold text-slate-600 dark:text-slate-300">
                <label for="json-output"><?php echo tkt_e($isId ? 'Hasil Format / Validasi' : 'Formatted Output'); ?></label>
                <div class="flex items-center gap-2">
                    <button type="button" id="json-copy-btn" class="text-xs font-bold text-brand-600 dark:text-brand-400 hover:underline">
                        <?php echo tkt_e($isId ? 'Salin' : 'Copy'); ?>
                    </button>
                    <button type="button" id="json-dl-btn" class="text-xs font-bold text-brand-600 dark:text-brand-400 hover:underline">
                        <?php echo tkt_e($isId ? 'Unduh .json' : 'Download .json'); ?>
                    </button>
                </div>
            </div>
            <textarea
                id="json-output"
                rows="14"
                readonly
                spellcheck="false"
                class="tkt-input font-mono text-xs leading-relaxed bg-slate-900 text-emerald-300 border-slate-800 dark:bg-[#060911]"
            ></textarea>
        </div>
    </div>
</div>
