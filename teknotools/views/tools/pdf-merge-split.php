<?php
/**
 * Tool #2 UI: PDF Merge & Split (PHP 8.3-strict)
 */
declare(strict_types=1);

$isId = ($lang === 'id');
?>
<div id="tkt-pdf-tool" class="space-y-6">
    <!-- Mode Tabs -->
    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-tech-dark border border-slate-200 dark:border-slate-700 p-1" role="tablist">
        <button type="button" role="tab" aria-selected="true" data-pdf-tab="merge" class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold bg-white dark:bg-tech-card text-brand-600 dark:text-brand-400 shadow-sm">
            <?php echo tkt_e($isId ? 'Gabung PDF (Merge)' : 'Merge PDF'); ?>
        </button>
        <button type="button" role="tab" aria-selected="false" data-pdf-tab="split" class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold text-slate-600 dark:text-slate-300">
            <?php echo tkt_e($isId ? 'Pisah PDF (Split)' : 'Split PDF'); ?>
        </button>
    </div>

    <!-- MERGE PANEL -->
    <div id="pdf-panel-merge" class="space-y-4">
        <label for="pdf-merge-input" id="pdf-merge-dropzone" class="tkt-dropzone block cursor-pointer rounded-2xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-tech-dark/50 p-6 sm:p-8 text-center hover:border-brand-500 transition-colors">
            <input id="pdf-merge-input" type="file" accept="application/pdf,.pdf" multiple class="sr-only">
            <div class="mx-auto w-11 h-11 rounded-2xl bg-brand-50 dark:bg-brand-950/60 text-brand-600 dark:text-brand-400 flex items-center justify-center mb-2.5">
                <?php echo tkt_icon('upload', 'w-5 h-5'); ?>
            </div>
            <p class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                <?php echo tkt_e($isId ? 'Tambahkan 2 atau lebih file PDF untuk digabungkan' : 'Add 2 or more PDF files to combine'); ?>
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                <?php echo tkt_e($isId ? 'Urutkan posisi file sebelum digabung. Disarankan total ukuran < 50 MB.' : 'Reorder files before merging. Recommended total size < 50 MB.'); ?>
            </p>
        </label>

        <ul id="pdf-merge-list" class="space-y-2"></ul>

        <div id="pdf-merge-actions" class="hidden flex flex-wrap items-center justify-between gap-3 pt-2">
            <span id="pdf-merge-stats" class="text-xs font-bold text-slate-600 dark:text-slate-300"></span>
            <div class="flex flex-wrap gap-2.5">
                <button type="button" id="pdf-merge-clear" class="tkt-btn-secondary">
                    <?php echo tkt_e($isId ? 'Reset' : 'Clear'); ?>
                </button>
                <button type="button" id="pdf-merge-run" class="tkt-btn-primary">
                    <?php echo tkt_icon('download', 'w-4 h-4'); ?>
                    <span><?php echo tkt_e($isId ? 'Gabung & Unduh PDF' : 'Merge & Download PDF'); ?></span>
                </button>
            </div>
        </div>
    </div>

    <!-- SPLIT PANEL -->
    <div id="pdf-panel-split" class="hidden space-y-4">
        <label for="pdf-split-input" id="pdf-split-dropzone" class="tkt-dropzone block cursor-pointer rounded-2xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-tech-dark/50 p-6 sm:p-8 text-center hover:border-brand-500 transition-colors">
            <input id="pdf-split-input" type="file" accept="application/pdf,.pdf" class="sr-only">
            <div class="mx-auto w-11 h-11 rounded-2xl bg-brand-50 dark:bg-brand-950/60 text-brand-600 dark:text-brand-400 flex items-center justify-center mb-2.5">
                <?php echo tkt_icon('file-text', 'w-5 h-5'); ?>
            </div>
            <p class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                <?php echo tkt_e($isId ? 'Pilih 1 file PDF yang ingin diambil halamannya' : 'Select 1 PDF file to extract pages from'); ?>
            </p>
            <p id="pdf-split-fileinfo" class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                <?php echo tkt_e($isId ? 'Ekstrak halaman tertentu (mis. 1-3, 5, 7-9) secara lokal.' : 'Extract specific page ranges (e.g. 1-3, 5, 7-9) locally.'); ?>
            </p>
        </label>

        <div id="pdf-split-controls" class="hidden space-y-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-tech-dark/40 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                <div>
                    <label for="pdf-split-ranges" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                        <?php echo tkt_e($isId ? 'Rentang Halaman (pisahkan dengan koma)' : 'Page Ranges (comma-separated)'); ?>
                    </label>
                    <input id="pdf-split-ranges" type="text" placeholder="1-3, 5" class="tkt-input">
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" id="pdf-split-extract-btn" class="tkt-btn-primary">
                        <?php echo tkt_icon('download', 'w-4 h-4'); ?>
                        <span><?php echo tkt_e($isId ? 'Ekstrak ke 1 PDF' : 'Extract as 1 PDF'); ?></span>
                    </button>
                    <button type="button" id="pdf-split-each-btn" class="tkt-btn-secondary">
                        <span><?php echo tkt_e($isId ? 'Unduh Per Halaman' : 'Download Each Page'); ?></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
