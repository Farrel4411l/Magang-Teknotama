<?php
/**
 * Tool #1 UI: Image Compressor & Converter (PHP 8.3-strict)
 */
declare(strict_types=1);

$isId = ($lang === 'id');
?>
<div id="tkt-img-tool" class="space-y-6">
    <!-- Dropzone -->
    <label for="img-file-input" id="img-dropzone" class="tkt-dropzone block cursor-pointer rounded-2xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-tech-dark/50 p-6 sm:p-10 text-center hover:border-brand-500 transition-colors">
        <input id="img-file-input" type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
        <div class="mx-auto w-12 h-12 rounded-2xl bg-brand-50 dark:bg-brand-950/60 text-brand-600 dark:text-brand-400 flex items-center justify-center mb-3">
            <?php echo tkt_icon('upload', 'w-6 h-6'); ?>
        </div>
        <p class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
            <?php echo tkt_e($isId ? 'Pilih atau tarik gambar ke sini (JPG, PNG, WebP)' : 'Select or drop images here (JPG, PNG, WebP)'); ?>
        </p>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            <?php echo tkt_e($isId ? 'Maks 10 file sekaligus. Disarankan < 25 MB/file agar browser HP tetap ringan.' : 'Up to 10 files at once. Recommended < 25 MB/file for smooth mobile performance.'); ?>
        </p>
    </label>

    <!-- Settings Panel -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-tech-dark/40 p-4">
        <div>
            <label for="img-format" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                <?php echo tkt_e($isId ? 'Format Output' : 'Output Format'); ?>
            </label>
            <select id="img-format" class="tkt-input">
                <option value="image/webp" selected>WebP (<?php echo tkt_e($isId ? 'Paling Ringan' : 'Smallest Size'); ?>)</option>
                <option value="image/jpeg">JPEG / JPG</option>
                <option value="image/png">PNG (Lossless)</option>
            </select>
        </div>

        <div>
            <div class="flex items-center justify-between text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                <label for="img-quality"><?php echo tkt_e($isId ? 'Kualitas' : 'Quality'); ?></label>
                <span id="img-quality-val" class="text-brand-600 dark:text-brand-400 font-extrabold">82%</span>
            </div>
            <input id="img-quality" type="range" min="10" max="100" value="82" class="tkt-range mt-2">
        </div>

        <div>
            <label for="img-max-width" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                <?php echo tkt_e($isId ? 'Lebar Maksimal (Resize)' : 'Max Width (Resize)'); ?>
            </label>
            <select id="img-max-width" class="tkt-input">
                <option value="0"><?php echo tkt_e($isId ? 'Ukuran Asli (Tidak Ubah Dimensi)' : 'Original Size (No Resize)'); ?></option>
                <option value="1920">1920 px (Full HD)</option>
                <option value="1280">1280 px (Web Standard)</option>
                <option value="800">800 px (Blog / Email)</option>
            </select>
        </div>
    </div>

    <!-- Action Bar -->
    <div id="img-actions" class="hidden flex flex-wrap items-center justify-between gap-3 pt-1">
        <div class="text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200" id="img-summary"></div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" id="img-recompress-btn" class="tkt-btn-secondary">
                <?php echo tkt_icon('refresh', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? 'Terapkan Pengaturan' : 'Re-process All'); ?></span>
            </button>
            <button type="button" id="img-download-all-btn" class="tkt-btn-primary">
                <?php echo tkt_icon('download', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? 'Unduh Semua' : 'Download All'); ?></span>
            </button>
            <button type="button" id="img-clear-btn" class="tkt-btn-secondary text-red-600 dark:text-red-400">
                <?php echo tkt_icon('trash', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? 'Bersihkan' : 'Clear'); ?></span>
            </button>
        </div>
    </div>

    <!-- Results Grid -->
    <div id="img-results" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
</div>
