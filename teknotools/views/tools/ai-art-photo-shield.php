<?php
/**
 * Tool #13 View: TeknoShield — AI Art & Personal Photo Protector (PHP 8.3-strict)
 * Note: Strictly zero <details> tags inside so audit-seo.php FAQ count matches JSON-LD 1:1.
 */
declare(strict_types=1);

$isId = ($lang === 'id');
$privacyUrl = tkt_url($lang, tkt_trust_slug($lang, 'privacy-policy'));
$isLoggedIn = is_array($tktCurrentUser);
$isPro = $isLoggedIn && !empty($tktCurrentUser['is_pro']);
?>
<div
    id="tkt-shield-tool"
    data-lang="<?php echo tkt_e($lang); ?>"
    data-worker-url="<?php echo tkt_e(tkt_asset('assets/js/tools/ai-shield.worker.js')); ?>"
    data-model-photo="<?php echo tkt_e(tkt_asset('assets/models/shield-photo-v1.onnx')); ?>"
    data-model-art="<?php echo tkt_e(tkt_asset('assets/models/shield-art-v1.onnx')); ?>"
    data-api-url="/teknotools/api/ai-shield.php"
    class="space-y-6"
>
    <!-- Top Mode Navigation Tabs -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="TeknoShield Modes">
            <button type="button" role="tab" aria-selected="true" data-shd-tab="protect" class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-brand-600 text-white transition-colors">
                <?php echo tkt_icon('shield-check', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? '1. Lindungi Karya & Foto' : '1. Protect Art & Photo'); ?></span>
            </button>
            <button type="button" role="tab" aria-selected="false" data-shd-tab="verify" class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-brand-400 transition-colors">
                <?php echo tkt_icon('search', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? '2. Verifikasi & Ekstrak Bukti' : '2. Verify & Extract Proof'); ?></span>
            </button>
            <button type="button" role="tab" aria-selected="false" data-shd-tab="showcase" class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-brand-400 transition-colors">
                <?php echo tkt_icon('layers', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? '3. Pameran Anti-Scraper' : '3. Anti-Scraper Showcase'); ?></span>
            </button>
        </div>

        <button type="button" id="shd-sample-btn" class="tkt-btn-secondary min-h-[40px] px-3.5 py-2 text-xs whitespace-nowrap">
            <?php echo tkt_icon('sparkles', 'w-3.5 h-3.5'); ?>
            <span><?php echo tkt_e($isId ? 'Muat Karya Contoh' : 'Load Sample Artwork'); ?></span>
        </button>
    </div>

    <div id="shd-alert" role="status" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <!-- =================================================================== -->
    <!-- TAB 1: PROTECT ARTWORK & PERSONAL PHOTO (100% LOCAL IN BROWSER)     -->
    <!-- =================================================================== -->
    <div data-shd-panel="protect" class="space-y-6">
        <!-- Dropzone -->
        <label for="shd-file-input" id="shd-dropzone" class="tkt-dropzone block cursor-pointer rounded-2xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-tech-dark/50 p-6 sm:p-8 text-center hover:border-brand-500 transition-colors">
            <input id="shd-file-input" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
            <div class="mx-auto w-12 h-12 rounded-2xl bg-brand-50 dark:bg-brand-950/60 text-brand-600 dark:text-brand-400 flex items-center justify-center mb-3">
                <?php echo tkt_icon('upload', 'w-6 h-6'); ?>
            </div>
            <p class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                <?php echo tkt_e($isId ? 'Pilih atau tarik lukisan, ilustrasi, atau foto pribadi ke sini (JPG, PNG, WebP)' : 'Select or drop your artwork, illustration, or personal photo here (JPG, PNG, WebP)'); ?>
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                <?php echo tkt_e($isId ? '100% diproses di memori perangkat Anda (s.d. 4096x4096 px) — file asli tidak pernah diunggah ke server.' : '100% processed in your device memory (up to 4096x4096 px) — raw files never leave your browser.'); ?>
            </p>
        </label>

        <!-- Configuration Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-tech-dark/40 p-4">
            <div class="lg:col-span-2">
                <label for="shd-mode" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                    <?php echo tkt_e($isId ? 'Profil Pertahanan Berlapis' : 'Defense-in-Depth Profile'); ?>
                </label>
                <select id="shd-mode" class="tkt-input">
                    <option value="tier2_art" selected><?php echo tkt_e($isId ? 'Lukisan & Ilustrasi — Cloak Gaya Neural (WebGPU/ONNX) + Watermark DCT + XMP' : 'Digital Art & Illustration — Neural Style Cloak (WebGPU/ONNX) + DCT + XMP'); ?></option>
                    <option value="tier2_photo"><?php echo tkt_e($isId ? 'Foto Pribadi — Cloak Anti-Deepfake/Edit (WebGPU/ONNX) + Watermark DCT + XMP' : 'Personal Photo — Anti-Deepfake Neural Cloak (WebGPU/ONNX) + DCT + XMP'); ?></option>
                    <option value="tier1_dct"><?php echo tkt_e($isId ? 'Mode Instan (<0,3 dtk) — Invisible Watermark 2D-DCT + Tag Do-Not-Train Saja' : 'Instant Mode (<0.3s) — 2D-DCT Invisible Watermark + Do-Not-Train XMP Only'); ?></option>
                </select>
            </div>

            <div>
                <label for="shd-strength" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                    <?php echo tkt_e($isId ? 'Intensitas Perisai' : 'Shield Intensity'); ?>
                </label>
                <select id="shd-strength" class="tkt-input">
                    <option value="subtle"><?php echo tkt_e($isId ? 'Halus (PSNR > 43 dB)' : 'Subtle (PSNR > 43 dB)'); ?></option>
                    <option value="balanced" selected><?php echo tkt_e($isId ? 'Seimbang (Disarankan)' : 'Balanced (Recommended)'); ?></option>
                    <option value="strong"><?php echo tkt_e($isId ? 'Kuat (Ketahanan Maksimal)' : 'Strong (Max Resilience)'); ?></option>
                </select>
            </div>

            <div>
                <label for="shd-format" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                    <?php echo tkt_e($isId ? 'Format Unduhan' : 'Export Format'); ?>
                </label>
                <select id="shd-format" class="tkt-input">
                    <option value="image/png" selected>PNG (Lossless + XMP)</option>
                    <option value="image/webp">WebP (95% + XMP)</option>
                    <option value="image/jpeg">JPEG (95% + APP1 XMP)</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="shd-creator" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                    <?php echo tkt_e($isId ? 'Nama Kreator / Pemilik Hak Cipta' : 'Creator / Copyright Holder Name'); ?>
                </label>
                <input id="shd-creator" type="text" maxlength="80" class="tkt-input" value="<?php echo tkt_e($isLoggedIn ? (string) ($tktCurrentUser['display_name'] ?? '') : ''); ?>" placeholder="<?php echo tkt_e($isId ? 'Mis. Studio Senja / Nama Anda' : 'e.g. Jane Doe / Studio Name'); ?>">
            </div>

            <div class="lg:col-span-2">
                <label for="shd-work-title" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                    <?php echo tkt_e($isId ? 'Judul Karya / Foto' : 'Artwork / Photo Title'); ?>
                </label>
                <input id="shd-work-title" type="text" maxlength="120" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Mis. Ilustrasi Komisi #14 / Potret Pribadi' : 'e.g. Original Illustration #14'); ?>">
            </div>
        </div>

        <!-- Primary Action & Progress -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div id="shd-file-meta" class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                <?php echo tkt_e($isId ? 'Belum ada gambar dipilih. Klik kotak di atas atau tombol Muat Karya Contoh.' : 'No image selected yet. Drop a file above or click Load Sample Artwork.'); ?>
            </div>
            <button type="button" id="shd-protect-btn" disabled class="tkt-btn-primary min-h-[44px] px-6">
                <?php echo tkt_icon('cpu', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? 'Terapkan Perisai Anti-AI' : 'Apply Anti-AI Shield'); ?></span>
            </button>
        </div>

        <div id="shd-progress-wrap" class="hidden rounded-2xl border border-brand-200 dark:border-brand-900 bg-brand-50/50 dark:bg-brand-950/30 p-4 space-y-2">
            <div class="flex items-center justify-between text-xs font-bold text-brand-700 dark:text-brand-300">
                <span id="shd-progress-label"><?php echo tkt_e($isId ? 'Memproses di Web Worker...' : 'Processing in Web Worker...'); ?></span>
                <span id="shd-progress-pct">0%</span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                <div id="shd-progress-bar" class="h-full bg-brand-600 transition-all duration-150" style="width:0%"></div>
            </div>
        </div>

        <!-- RESULT & SELF-VERIFICATION WORKBENCH -->
        <div id="shd-result-panel" class="hidden space-y-5 pt-2">
            <!-- 4 Objective Metric Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/60 p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Kemurnian Visual (PSNR / SSIM)' : 'Visual Fidelity (PSNR / SSIM)'); ?></p>
                    <p id="shd-metric-psnr" class="text-base sm:text-lg font-extrabold text-emerald-700 dark:text-emerald-400 mt-0.5">—</p>
                </div>
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/60 p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Uji Kompresi Sosmed JPEG 75%' : 'JPEG 75% Survival Test'); ?></p>
                    <p id="shd-metric-survival" class="text-base sm:text-lg font-extrabold text-emerald-700 dark:text-emerald-400 mt-0.5">—</p>
                </div>
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/60 p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'ID Watermark Piksel (32-Bit)' : 'Pixel Watermark ID (32-Bit)'); ?></p>
                    <p id="shd-metric-token" class="text-base sm:text-lg font-mono font-extrabold text-brand-600 dark:text-brand-400 mt-0.5">—</p>
                </div>
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/60 p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Mesin Eksekusi Lokal' : 'Local Compute Engine'); ?></p>
                    <p id="shd-metric-backend" class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white mt-1 truncate">—</p>
                </div>
            </div>

            <!-- Interactive Split Comparison + 400% Pixel Loupe -->
            <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_250px] gap-4 items-start">
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-900 p-3 sm:p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-200">
                        <span class="font-bold"><?php echo tkt_e($isId ? 'Perbandingan Asli (Kiri) vs Terlindungi (Kanan)' : 'Original (Left) vs Protected (Right)'); ?></span>
                        <label class="inline-flex items-center gap-2 cursor-pointer font-semibold">
                            <input id="shd-heatmap-toggle" type="checkbox" class="rounded">
                            <span><?php echo tkt_e($isId ? 'Tampilkan Heatmap Peta Perisai' : 'Show Shield Energy Heatmap'); ?></span>
                        </label>
                    </div>
                    <div class="flex justify-center overflow-hidden rounded-xl bg-slate-950">
                        <canvas id="shd-compare-canvas" width="480" height="320" class="max-w-full max-h-[420px] w-auto h-auto cursor-crosshair"></canvas>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-[11px] font-bold text-slate-400"><?php echo tkt_e($isId ? 'Asli' : 'Original'); ?></span>
                        <input id="shd-split-range" type="range" min="0" max="100" value="50" class="tkt-range flex-1" aria-label="Split slider">
                        <span class="text-[11px] font-bold text-brand-400"><?php echo tkt_e($isId ? 'Terlindungi' : 'Protected'); ?></span>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/60 p-3.5 space-y-2.5 text-center">
                    <p class="text-xs font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($isId ? 'Kaca Pembesar Piksel 400%' : '400% Pixel Loupe'); ?></p>
                    <canvas id="shd-loupe-canvas" width="200" height="200" class="mx-auto rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-950 w-[180px] h-[180px]"></canvas>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">
                        <?php echo tkt_e($isId ? 'Arahkan kursor/sentuh kanvas untuk menginspeksi kehalusan JND di area wajah/langit vs tekstur.' : 'Hover or touch the canvas to inspect perceptual JND smoothness across flat vs textured areas.'); ?>
                    </p>
                </div>
            </div>

            <!-- Action Buttons: Download + Zero-Upload PDF Certificate + Send to Showcase -->
            <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900/70 bg-emerald-50/70 dark:bg-emerald-950/30 p-4 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center justify-between gap-3">
                <div class="space-y-0.5 min-w-0">
                    <p class="text-sm font-extrabold text-emerald-950 dark:text-emerald-100">
                        <?php echo tkt_e($isId ? 'Gambar Terlindungi Siap Diunduh (Metadata XMP Do-Not-Train Tersemat)' : 'Protected Image Ready (Lossless Do-Not-Train XMP Embedded)'); ?>
                    </p>
                    <p id="shd-hash-preview" class="text-[11px] font-mono text-emerald-800 dark:text-emerald-300 break-all"></p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a id="shd-download-btn" href="#" download="protected.png" class="tkt-btn-primary min-h-[44px] px-5 text-xs sm:text-sm">
                        <?php echo tkt_icon('download', 'w-4 h-4'); ?>
                        <span><?php echo tkt_e($isId ? 'Unduh Gambar Terlindungi' : 'Download Protected Image'); ?></span>
                    </a>
                    <button type="button" id="shd-cert-btn" class="tkt-btn-secondary min-h-[44px] px-4 text-xs sm:text-sm">
                        <?php echo tkt_icon('file-text', 'w-4 h-4'); ?>
                        <span><?php echo tkt_e($isId ? 'Cetak Sertifikat Bukti PDF' : 'Issue Prior-Art PDF Cert'); ?></span>
                    </button>
                    <button type="button" id="shd-goto-showcase-btn" class="tkt-btn-secondary min-h-[44px] px-4 text-xs sm:text-sm">
                        <?php echo tkt_icon('layers', 'w-4 h-4'); ?>
                        <span><?php echo tkt_e($isId ? 'Buat Link Anti-Scraper' : 'Create Anti-Scrape Link'); ?></span>
                    </button>
                </div>
            </div>

            <!-- Tier 3 Heavy Cloud GPU Demand Validation Card (Go-Gate #3) -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-0.5">
                    <p class="text-xs font-extrabold text-slate-900 dark:text-white">
                        <?php echo tkt_e($isId ? 'Butuh Mode Cloud GPU PGD Ekstra Berat (80-Iterasi Setara Glaze / PhotoGuard Penuh)?' : 'Need Heavy 80-Step Cloud GPU PGD Cloaking (Full Glaze / PhotoGuard Class)?'); ?>
                    </p>
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        <?php echo tkt_e($isId ? 'Mode NVIDIA L4 Cloud GPU untuk studio komersial sedang disiapkan bagi pengguna Kredit AI & Pro.' : 'Serverless NVIDIA L4 GPU multi-step PGD cloaking for commercial studios is coming to AI Credits & Pro.'); ?>
                    </p>
                </div>
                <button type="button" id="shd-tier3-waitlist-btn" class="tkt-btn-secondary min-h-[40px] px-4 text-xs whitespace-nowrap flex-shrink-0">
                    <?php echo tkt_icon('crown', 'w-3.5 h-3.5 text-amber-500'); ?>
                    <span><?php echo tkt_e($isId ? 'Daftar Akses Awal Cloud GPU' : 'Join Cloud GPU Early Access'); ?></span>
                </button>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 2: VERIFY & BLIND WATERMARK / CERTIFICATE FORENSIC EXTRACTOR    -->
    <!-- =================================================================== -->
    <div data-shd-panel="verify" class="hidden space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label for="shd-verify-file" class="tkt-dropzone block cursor-pointer rounded-2xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-tech-dark/50 p-6 text-center hover:border-brand-500 transition-colors">
                <input id="shd-verify-file" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                <div class="mx-auto w-10 h-10 rounded-xl bg-brand-50 dark:bg-brand-950/60 text-brand-600 dark:text-brand-400 flex items-center justify-center mb-2">
                    <?php echo tkt_icon('search', 'w-5 h-5'); ?>
                </div>
                <p class="text-sm font-extrabold text-slate-900 dark:text-white">
                    <?php echo tkt_e($isId ? 'Periksa File Gambar (Termasuk Hasil Kompresi WA / Crop)' : 'Inspect Image File (Even Compressed or Cropped)'); ?>
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    <?php echo tkt_e($isId ? 'Mengekstrak sidik jari piksel 2D-DCT, tag XMP Do-Not-Train, & mencocokkan sertifikat.' : 'Extracts 2D-DCT pixel watermark, XMP Do-Not-Train tags, & matches registered certificates.'); ?>
                </p>
            </label>

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-3">
                <label for="shd-cert-query" class="block text-xs font-extrabold text-slate-800 dark:text-slate-200">
                    <?php echo tkt_e($isId ? 'Atau Cari Berdasarkan Kode Sertifikat TeknoShield' : 'Or Lookup by TeknoShield Certificate Code'); ?>
                </label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input id="shd-cert-query" type="text" maxlength="40" class="tkt-input font-mono text-xs flex-1" placeholder="TKT-SHD-20270102-XXXXXX">
                    <button type="button" id="shd-cert-lookup-btn" class="tkt-btn-primary min-h-[44px] px-4 text-xs whitespace-nowrap">
                        <?php echo tkt_icon('search', 'w-4 h-4'); ?>
                        <span><?php echo tkt_e($isId ? 'Cek Sertifikat' : 'Lookup Cert'); ?></span>
                    </button>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    <?php echo tkt_e($isId ? 'Pindai QR pada Sertifikat PDF untuk memverifikasi tanda tangan HMAC-SHA256 server secara instan.' : 'Scan the QR code on any Prior-Art PDF Certificate to verify its server HMAC-SHA256 signature.'); ?>
                </p>
            </div>
        </div>

        <div id="shd-verify-output" class="hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 p-5 space-y-4"></div>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 3: 6x6 SCRAMBLED TILE ANTI-SCRAPER SHOWCASE (/teknotools/p/*)   -->
    <!-- =================================================================== -->
    <div data-shd-panel="showcase" class="hidden space-y-5">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-extrabold text-slate-950 dark:text-white">
                        <?php echo tkt_e($isId ? 'Terbitkan Tautan Pameran Puzzle 6x6 Anti-Scraper (/teknotools/p/slug/)' : 'Publish 6x6 Scrambled Anti-Scraper Showcase (/teknotools/p/slug/)'); ?>
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                        <?php echo tkt_e($isId ? 'Gambar diacak menjadi 36 keping di browser sebelum diunggah. Bot pencuri URL gambar hanya akan mengunduh puzzle berantakan.' : 'Your browser shuffles the image into 36 tiles before upload. Bots scraping raw image URLs only get scrambled blocks.'); ?>
                    </p>
                </div>
                <span id="shd-showcase-quota" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800">
                    <?php echo tkt_e($isPro ? ($isId ? 'Kuota Pro: 50 Pameran Aktif' : 'Pro Quota: 50 Showcases') : ($isId ? 'Gratis Login: 3 Pameran Aktif' : 'Free Account: 3 Showcases')); ?>
                </span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_220px] gap-4 items-start">
                <div class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="shd-show-slug" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Slug URL (/teknotools/p/...)</label>
                            <input id="shd-show-slug" type="text" maxlength="48" class="tkt-input font-mono text-xs" placeholder="lukisan-senja-01">
                        </div>
                        <div>
                            <label for="shd-show-creator" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($isId ? 'Nama Kreator' : 'Creator Name'); ?></label>
                            <input id="shd-show-creator" type="text" maxlength="80" class="tkt-input text-xs" placeholder="<?php echo tkt_e($isId ? 'Nama Anda / Studio' : 'Your Name / Studio'); ?>">
                        </div>
                    </div>
                    <div>
                        <label for="shd-show-title" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($isId ? 'Judul Karya' : 'Artwork Title'); ?></label>
                        <input id="shd-show-title" type="text" maxlength="120" class="tkt-input text-xs" placeholder="<?php echo tkt_e($isId ? 'Judul karya atau portofolio' : 'Artwork title'); ?>">
                    </div>
                    <div>
                        <label for="shd-show-desc" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"><?php echo tkt_e($isId ? 'Catatan Hak Cipta / Komisi (Opsional)' : 'Copyright / Commission Note (Optional)'); ?></label>
                        <input id="shd-show-desc" type="text" maxlength="240" class="tkt-input text-xs" placeholder="<?php echo tkt_e($isId ? 'Dilarang menggunakan karya ini untuk dataset AI / NFT / cetak ulang.' : 'Do not use for AI datasets, LoRA training, or reposting.'); ?>">
                    </div>
                    <button type="button" id="shd-publish-showcase-btn" class="tkt-btn-primary min-h-[44px] px-5 text-xs sm:text-sm">
                        <?php echo tkt_icon('upload', 'w-4 h-4'); ?>
                        <span><?php echo tkt_e($isId ? 'Acak 6x6 & Terbitkan Pameran' : 'Scramble 6x6 & Publish Showcase'); ?></span>
                    </button>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-900 p-3 text-center space-y-2">
                    <p class="text-[11px] font-bold text-slate-300"><?php echo tkt_e($isId ? 'File Fisik di Server (Teracak)' : 'Raw File Stored on Server'); ?></p>
                    <canvas id="shd-puzzle-preview" width="180" height="180" class="mx-auto rounded-lg border border-slate-700 bg-slate-950 w-[160px] h-[160px]"></canvas>
                    <p class="text-[10px] text-slate-400"><?php echo tkt_e($isId ? '36 keping diacak sebelum upload' : '36 shuffled tiles pre-upload'); ?></p>
                </div>
            </div>
        </div>

        <!-- Owned Showcases List -->
        <div class="space-y-2.5">
            <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                <?php echo tkt_e($isId ? 'Daftar Tautan Pameran Aktif Anda' : 'Your Active Protected Showcases'); ?>
            </h4>
            <div id="shd-showcases-list" class="space-y-2"></div>
        </div>
    </div>

    <!-- Transparency & Scientific Honesty Notice -->
    <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900/70 bg-emerald-50/60 dark:bg-emerald-950/25 p-4 flex items-start gap-3">
        <span class="text-emerald-700 dark:text-emerald-400 flex-shrink-0 mt-0.5">
            <?php echo tkt_icon('shield-check', 'w-4 h-4'); ?>
        </span>
        <p class="text-xs sm:text-sm text-emerald-950 dark:text-emerald-100 leading-relaxed">
            <strong><?php echo tkt_e($isId ? 'Transparansi Privasi & Kejujuran Ilmiah:' : 'Privacy & Scientific Transparency:'); ?></strong>
            <?php if ($isId): ?>
                Cloak Neural ONNX/WebGPU dan Watermark 2D-DCT diproses <strong>100% di perangkat Anda</strong> tanpa mengunggah foto asli. TeknoShield menerapkan pertahanan berlapis (<em>Defense-in-Depth</em>: gangguan fitur encoder + sidik jari piksel tahan kompresi + tag <code class="font-mono text-xs">Do-Not-Train</code> + sertifikat hash). Baca detail teknis di <a href="<?php echo tkt_e($privacyUrl); ?>" class="font-bold underline hover:text-emerald-700 dark:hover:text-white">Kebijakan Privasi</a>.
            <?php else: ?>
                ONNX/WebGPU neural cloaking and 2D-DCT watermarking run <strong>100% on your device</strong> without uploading raw photos. TeknoShield layers real defenses (encoder feature disruption + compression-resilient pixel watermark + <code class="font-mono text-xs">Do-Not-Train</code> XMP + hash certificate). Details in our <a href="<?php echo tkt_e($privacyUrl); ?>" class="font-bold underline hover:text-emerald-700 dark:hover:text-white">Privacy Policy</a>.
            <?php endif; ?>
        </p>
    </div>
</div>
