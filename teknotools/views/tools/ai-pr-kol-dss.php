<?php
/**
 * Tool #8 UI: AI PR & KOL Specialist Decision Support System (PHP 8.3-strict)
 */
declare(strict_types=1);

$isId = ($lang === 'id');
$niches = [
    'All'                       => $isId ? 'Deteksi Otomatis (Semua Niche)' : 'Auto-Detect Industry Niche',
    'Health & Wellness'         => 'Health & Wellness',
    'Tech & E-commerce'         => 'Tech & E-commerce',
    'Beauty & Skincare'         => 'Beauty & Skincare',
    'F&B & FMCG'                => 'F&B & FMCG',
    'Finance & Business'        => 'Finance & Business',
    'Automotive & Mobility'     => 'Automotive & Mobility',
    'Lifestyle & Entertainment' => 'Lifestyle & Entertainment',
];
?>
<div id="tkt-dss-tool" class="space-y-6">
    <!-- Freemium Quota & Account Status Bar -->
    <div id="dss-quota-bar" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-card px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs">
        <div class="flex items-center gap-2 text-slate-700 dark:text-slate-200 font-semibold">
            <?php echo tkt_icon('coins', 'w-4 h-4 text-amber-500 flex-shrink-0'); ?>
            <span id="dss-quota-text">
                <?php if (is_array($tktCurrentUser)): ?>
                    <?php echo tkt_e($isId
                        ? ('Saldo Anda: ' . (int) ($tktCurrentUser['credits_balance'] ?? 0) . ' Kredit AI (1 kredit / audit)')
                        : ('Your Balance: ' . (int) ($tktCurrentUser['credits_balance'] ?? 0) . ' AI Credits (1 credit / audit)')); ?>
                <?php else: ?>
                    <?php echo tkt_e($isId
                        ? 'Coba gratis 2x tanpa login • Daftar gratis dapat +3 Kredit AI'
                        : '2 free guest trials • Sign up free for +3 bonus AI credits'); ?>
                <?php endif; ?>
            </span>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            <?php if (!is_array($tktCurrentUser)): ?>
            <a href="<?php echo tkt_e(tkt_url($lang, tkt_auth_slug($lang, 'register'))); ?>" class="font-bold text-brand-600 dark:text-brand-400 hover:underline">
                <?php echo tkt_e($isId ? 'Daftar Gratis' : 'Sign Up Free'); ?>
            </a>
            <?php else: ?>
            <a href="<?php echo tkt_e(tkt_url($lang, tkt_auth_slug($lang, 'pricing'))); ?>" class="font-bold text-brand-600 dark:text-brand-400 hover:underline">
                <?php echo tkt_e($isId ? 'Upgrade / Isi Kredit' : 'Upgrade / Buy Credits'); ?>
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Top Control Panel -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-4 sm:p-5 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <!-- 3 Input Modes -->
            <div class="flex flex-wrap gap-2" role="tablist" aria-label="<?php echo tkt_e($isId ? 'Mode Analisis' : 'Audit Mode'); ?>">
                <button
                    type="button"
                    data-dss-mode="live"
                    class="dss-mode-btn min-h-[44px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold border border-brand-600 bg-brand-600 text-white transition-all"
                    aria-selected="true"
                >
                    <?php echo tkt_e($isId ? 'Live Multi-Source' : 'Live Multi-Source'); ?>
                </button>
                <button
                    type="button"
                    data-dss-mode="preset"
                    class="dss-mode-btn min-h-[44px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-brand-500 transition-all"
                    aria-selected="false"
                >
                    <?php echo tkt_e($isId ? 'Studi Kasus Preset' : 'Crisis Case Presets'); ?>
                </button>
                <button
                    type="button"
                    data-dss-mode="custom"
                    class="dss-mode-btn min-h-[44px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-brand-500 transition-all"
                    aria-selected="false"
                >
                    <?php echo tkt_e($isId ? 'Paste Data VoC' : 'Custom VoC Notes'); ?>
                </button>
            </div>

            <!-- Live Engine Status -->
            <div class="flex items-center gap-2 text-xs">
                <span id="dss-engine-pill" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-card px-3 py-1 font-semibold text-slate-600 dark:text-slate-300">
                    <span id="dss-engine-dot" class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <span id="dss-engine-status-text"><?php echo tkt_e($isId ? 'Menghubungkan Cloud Engine...' : 'Connecting Cloud Engine...'); ?></span>
                </span>
            </div>
        </div>

        <form id="dss-audit-form" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5">
                <!-- Live Keyword Field -->
                <div id="dss-live-field" class="md:col-span-5 space-y-1.5">
                    <label for="dss-keyword-input" class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                        <?php echo tkt_e($isId ? 'Nama Brand / Topik PR' : 'Brand Name / PR Topic'); ?>
                    </label>
                    <input
                        id="dss-keyword-input"
                        type="text"
                        maxlength="80"
                        value="tolak angin"
                        placeholder="<?php echo tkt_e($isId ? 'Contoh: Tolak Angin, Oreo, Ferrari, Tokopedia' : 'e.g. Tolak Angin, Oreo, Ferrari, Gojek'); ?>"
                        class="tkt-input min-h-[44px]"
                    >
                </div>

                <!-- Preset Selector Field -->
                <div id="dss-preset-field" class="hidden md:col-span-5 space-y-1.5">
                    <label for="dss-preset-select" class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                        <?php echo tkt_e($isId ? 'Pilih Skenario Krisis Terkurasi' : 'Choose Curated Crisis Scenario'); ?>
                    </label>
                    <select id="dss-preset-select" class="tkt-input min-h-[44px]">
                        <option value=""><?php echo tkt_e($isId ? 'Memuat daftar preset...' : 'Loading presets...'); ?></option>
                    </select>
                </div>

                <!-- Target Niche -->
                <div class="md:col-span-4 space-y-1.5">
                    <label for="dss-niche-select" class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                        <?php echo tkt_e($isId ? 'Sektor Industri / Niche KOL' : 'Industry Niche'); ?>
                    </label>
                    <select id="dss-niche-select" class="tkt-input min-h-[44px]">
                        <?php foreach ($niches as $nVal => $nLabel): ?>
                        <option value="<?php echo tkt_e($nVal); ?>"><?php echo tkt_e($nLabel); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Budget Input -->
                <div class="md:col-span-3 space-y-1.5">
                    <label for="dss-budget-input" class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                        <?php echo tkt_e($isId ? 'Anggaran Awal (IDR)' : 'Campaign Budget (IDR)'); ?>
                    </label>
                    <input
                        id="dss-budget-input"
                        type="number"
                        min="1000000"
                        max="5000000000"
                        step="1000000"
                        value="50000000"
                        class="tkt-input min-h-[44px] font-mono"
                    >
                </div>
            </div>

            <!-- Custom VoC Input -->
            <div id="dss-custom-field" class="hidden space-y-1.5">
                <label for="dss-custom-text" class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                    <?php echo tkt_e($isId ? 'Tempel Keluhan Pelanggan / Komentar Sosial Media (1 baris = 1 opini)' : 'Paste Voice of Customer Feedback / Reviews (one item per line)'); ?>
                </label>
                <textarea
                    id="dss-custom-text"
                    rows="4"
                    maxlength="12000"
                    placeholder="<?php echo tkt_e($isId ? "Pengiriman terlambat 4 hari dan CS lambat merespons.\nKemasan produk rapi, namun harga mulai terasa mahal.\nKualitas rasa tetap konsisten enak dan terpercaya." : "Delivery arrived 4 days late with slow CS response.\nGreat product packaging, though pricing feels slightly high."); ?>"
                    class="tkt-input font-sans text-xs sm:text-sm"
                ></textarea>
            </div>

            <!-- Quick Samples + Submit Row -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-1">
                <div id="dss-sample-chips" class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Contoh cepat:' : 'Quick test:'); ?></span>
                    <?php foreach (['Tolak Angin', 'Oreo', 'Ferrari', 'Gojek', 'Skintific'] as $sampleBrand): ?>
                    <button
                        type="button"
                        data-dss-sample="<?php echo tkt_e(strtolower($sampleBrand)); ?>"
                        class="min-h-[34px] px-3 py-1 rounded-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-tech-card hover:border-brand-500 font-semibold text-slate-700 dark:text-slate-200 transition-colors"
                    ><?php echo tkt_e($sampleBrand); ?></button>
                    <?php endforeach; ?>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                        <input id="dss-force-refresh" type="checkbox" class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                        <span><?php echo tkt_e($isId ? 'Bypass cache' : 'Force refresh'); ?></span>
                    </label>
                    <button type="submit" id="dss-submit-btn" class="tkt-btn-primary w-full sm:w-auto px-6">
                        <?php echo tkt_icon('sparkles', 'w-4 h-4'); ?>
                        <span id="dss-submit-label"><?php echo tkt_e($isId ? 'Analisis Brand & Rancang Strategi' : 'Audit Brand & Build Strategy'); ?></span>
                    </button>
                </div>
            </div>

            <!-- Optional Advanced Settings -->
            <div class="text-xs text-slate-600 dark:text-slate-400 pt-1">
                <button type="button" id="dss-adv-toggle" aria-expanded="false" class="font-semibold hover:text-slate-900 dark:hover:text-slate-200 inline-flex items-center gap-1.5">
                    <?php echo tkt_icon('sliders', 'w-3.5 h-3.5'); ?>
                    <span><?php echo tkt_e($isId ? 'Opsi Lanjutan: Pakai Gemini API Key Pribadi (Opsional)' : 'Advanced: Use Custom Gemini API Key (Optional)'); ?></span>
                </button>
                <div id="dss-adv-box" class="hidden mt-2.5 max-w-md space-y-1">
                    <input
                        id="dss-custom-gemini"
                        type="password"
                        autocomplete="off"
                        placeholder="AIza..."
                        class="tkt-input min-h-[44px] font-mono text-xs"
                    >
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        <?php echo tkt_e($isId ? 'Kosongkan untuk memakai engine default server. Tidak pernah disimpan ke browser maupun server.' : 'Leave blank to use default server key. Never persisted to storage or logs.'); ?>
                    </p>
                </div>
            </div>
        </form>

        <!-- Explicit Live API & AI Data Flow Disclosure -->
        <div class="rounded-xl border border-amber-200/80 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/25 px-3.5 py-2.5 text-[11px] sm:text-xs text-amber-900 dark:text-amber-200 flex items-start gap-2.5">
            <?php echo tkt_icon('info', 'w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5'); ?>
            <p class="leading-relaxed">
                <strong><?php echo tkt_e($isId ? 'Transparansi Live API & AI:' : 'Live API & AI Data Disclosure:'); ?></strong>
                <?php echo tkt_e($isId
                    ? 'Kata kunci brand, pilihan preset/VoC, budget, dan Gemini API key opsional dikirim melalui gateway PHP TeknoTools terenkripsi ke mesin analitik Google Cloud Run (asia-southeast2) & Gemini AI untuk merangkum berita/opini publik. Riwayat riset, teks VoC, dan key pribadi Anda tidak disimpan permanen di server.'
                    : 'Your brand keyword, preset/VoC text, budget, and optional Gemini API key are routed securely via our PHP gateway to our Google Cloud Run (asia-southeast2) analytics & Gemini AI engine to aggregate public media mentions. Queries, VoC notes, and personal keys are never permanently stored.'); ?>
                <a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['footer_privacy']); ?></a>
            </p>
        </div>
    </div>

    <!-- Progress / Error Notice -->
    <div id="dss-loading-box" class="hidden rounded-2xl border border-brand-200 dark:border-brand-900/60 bg-brand-50/60 dark:bg-brand-950/25 p-5 space-y-3" aria-live="polite">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-sm font-bold text-slate-900 dark:text-white">
                <?php echo tkt_icon('refresh', 'w-4 h-4 text-brand-600 animate-spin'); ?>
                <span id="dss-loading-title"><?php echo tkt_e($isId ? 'Menjalankan Multi-Source Scraping & AI PR Pipeline...' : 'Running Live Multi-Source Scraping & AI PR Pipeline...'); ?></span>
            </div>
            <span id="dss-loading-timer" class="font-mono text-xs font-bold text-brand-700 dark:text-brand-300">0s</span>
        </div>
        <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
            <div id="dss-loading-bar" class="h-full bg-brand-600 transition-all duration-300" style="width: 15%;"></div>
        </div>
        <p id="dss-loading-sub" class="text-xs text-slate-600 dark:text-slate-300">
            <?php echo tkt_e($isId ? 'Cache hit selesai < 1 detik; audit brand baru menarik data riil dalam 10–25 detik.' : 'Cached brands return in under 1 second; fresh live scrapes complete in 10–25 seconds.'); ?>
        </p>
    </div>

    <div id="dss-error-box" role="alert" class="hidden rounded-2xl border border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/40 px-4 py-3.5 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300"></div>

    <!-- 5-Tab SaaS Results Workspace -->
    <div id="dss-results-root" class="hidden space-y-6">
        <!-- Result Header Meta -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
            <div class="space-y-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="dss-res-brand" class="text-lg sm:text-2xl font-extrabold text-slate-950 dark:text-white truncate"></h2>
                    <span id="dss-res-cache-badge" class="text-[11px] font-bold px-2.5 py-0.5 rounded-full"></span>
                </div>
                <p id="dss-res-source-line" class="text-xs text-slate-500 dark:text-slate-400 break-words"></p>
            </div>
            <div id="dss-res-source-pills" class="flex flex-wrap gap-1.5"></div>
        </div>

        <!-- Horizontal Scrollable 5-Tab Bar -->
        <div class="overflow-x-auto -mx-1 px-1 pb-1">
            <div class="inline-flex min-w-full sm:flex flex-nowrap sm:flex-wrap gap-2 border-b border-slate-200 dark:border-slate-800 pb-3" role="tablist" aria-label="DSS Analytics Tabs">
                <button type="button" data-dss-tab="health" role="tab" aria-selected="true" class="dss-tab-btn min-h-[44px] whitespace-nowrap px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-brand-600 text-white shadow-sm">
                    <?php echo tkt_e($isId ? '1. Brand Health & Data' : '1. Brand Health & Feed'); ?>
                </button>
                <button type="button" data-dss-tab="brief" role="tab" aria-selected="false" class="dss-tab-btn min-h-[44px] whitespace-nowrap px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700">
                    <?php echo tkt_e($isId ? '2. Brief & SCCT Matrix' : '2. Brief & SCCT Matrix'); ?>
                </button>
                <button type="button" data-dss-tab="kol" role="tab" aria-selected="false" class="dss-tab-btn min-h-[44px] whitespace-nowrap px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700">
                    <?php echo tkt_e($isId ? '3. Kreator & Roster KOL' : '3. Creators & KOL Roster'); ?>
                </button>
                <button type="button" data-dss-tab="budget" role="tab" aria-selected="false" class="dss-tab-btn min-h-[44px] whitespace-nowrap px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700">
                    <?php echo tkt_e($isId ? '4. Simulator Budget AI' : '4. AI Budget Simulator'); ?>
                </button>
                <button type="button" data-dss-tab="export" role="tab" aria-selected="false" class="dss-tab-btn min-h-[44px] whitespace-nowrap px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700">
                    <?php echo tkt_e($isId ? '5. Export Dossier' : '5. Export Dossier'); ?>
                </button>
            </div>
        </div>

        <!-- TAB 1: Brand Health & Live Data Feed -->
        <div id="dss-panel-health" class="dss-tab-panel space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <!-- SVG Crisis Severity Gauge -->
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 flex flex-col items-center justify-center text-center space-y-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <?php echo tkt_e($isId ? 'PR Crisis Severity Index' : 'PR Crisis Severity Index'); ?>
                    </h3>
                    <div class="relative w-44 h-28 flex items-end justify-center">
                        <svg viewBox="0 0 180 100" class="w-full h-full overflow-visible" aria-hidden="true">
                            <path d="M 18 90 A 72 72 0 0 1 162 90" fill="none" stroke="currentColor" stroke-width="14" stroke-linecap="round" class="text-slate-200 dark:text-slate-800"/>
                            <path id="dss-gauge-arc" d="M 18 90 A 72 72 0 0 1 162 90" fill="none" stroke="#10b981" stroke-width="14" stroke-linecap="round" stroke-dasharray="226.2" stroke-dashoffset="226.2" class="transition-all duration-700"/>
                        </svg>
                        <div class="absolute bottom-1 text-center">
                            <span id="dss-crisis-score" class="text-3xl font-extrabold font-mono text-slate-950 dark:text-white">0</span>
                            <span class="text-xs font-bold text-slate-400">/100</span>
                        </div>
                    </div>
                    <span id="dss-crisis-level-badge" class="text-xs font-extrabold px-3 py-1 rounded-full"></span>
                </div>

                <!-- Sentiment Polarity & Emotion + Distribution Bar -->
                <div class="lg:col-span-2 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="rounded-xl bg-slate-50 dark:bg-tech-card p-3 border border-slate-200/70 dark:border-slate-800">
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Sentimen Agregat' : 'Overall Sentiment'); ?></p>
                            <p id="dss-kpi-sentiment" class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white mt-0.5">-</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 dark:bg-tech-card p-3 border border-slate-200/70 dark:border-slate-800">
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Skor Polaritas' : 'Polarity Score'); ?></p>
                            <p id="dss-kpi-polarity" class="text-base sm:text-lg font-extrabold font-mono text-slate-950 dark:text-white mt-0.5">0.00</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 dark:bg-tech-card p-3 border border-slate-200/70 dark:border-slate-800">
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Emosi Dominan' : 'Dominant Emotion'); ?></p>
                            <p id="dss-kpi-emotion" class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white mt-0.5 truncate">-</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 dark:bg-tech-card p-3 border border-slate-200/70 dark:border-slate-800">
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Item Dianalisis' : 'Items Analyzed'); ?></p>
                            <p id="dss-kpi-count" class="text-base sm:text-lg font-extrabold font-mono text-slate-950 dark:text-white mt-0.5">0</p>
                        </div>
                    </div>

                    <!-- Stacked Distribution Bar -->
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold">
                            <span class="text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Distribusi Opini Publik' : 'Sentiment Distribution'); ?></span>
                            <span id="dss-dist-summary" class="font-mono text-slate-500 dark:text-slate-400"></span>
                        </div>
                        <div class="w-full h-3.5 rounded-full overflow-hidden flex bg-slate-200 dark:bg-slate-800">
                            <div id="dss-bar-pos" class="bg-emerald-500 transition-all duration-500" style="width: 0%;"></div>
                            <div id="dss-bar-neu" class="bg-slate-400 transition-all duration-500" style="width: 0%;"></div>
                            <div id="dss-bar-neg" class="bg-red-500 transition-all duration-500" style="width: 0%;"></div>
                        </div>
                    </div>

                    <!-- Risk Triggers -->
                    <div class="space-y-1.5">
                        <p class="text-xs font-bold text-slate-600 dark:text-slate-300"><?php echo tkt_e($isId ? 'Kata Kunci Risiko Terdeteksi:' : 'Triggered Crisis Risk Signals:'); ?></p>
                        <div id="dss-risk-tags" class="flex flex-wrap gap-1.5 text-xs"></div>
                    </div>
                </div>
            </div>

            <!-- 5-Dimension ABSA -->
            <div class="space-y-3">
                <h3 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Aspect-Based Sentiment Analysis (ABSA 5 Dimensi)' : '5-Dimension Aspect-Based Sentiment (ABSA)'); ?>
                </h3>
                <div id="dss-absa-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3"></div>
            </div>

            <!-- Live Voice of Customer Evidence Feed -->
            <div class="space-y-3">
                <h3 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Jejak Opini Publik Riil (Evidence Feed)' : 'Real Public Evidence Feed'); ?>
                </h3>
                <div id="dss-evidence-list" class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-[440px] overflow-y-auto pr-1"></div>
            </div>
        </div>

        <!-- TAB 2: Strategic Brief & SCCT Matrix -->
        <div id="dss-panel-brief" class="dss-tab-panel hidden space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-tech-dark/60 px-4 py-3 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-slate-500 dark:text-slate-400">AI Engine:</span>
                    <span id="dss-ai-engine-badge" class="font-bold px-2.5 py-0.5 rounded-full"></span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-slate-500 dark:text-slate-400">Niche:</span>
                    <span id="dss-brief-niche-badge" class="font-bold px-2.5 py-0.5 rounded-full bg-brand-50 dark:bg-brand-950/50 text-brand-700 dark:text-brand-300 border border-brand-200 dark:border-brand-800"></span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-600 dark:text-brand-400">Coombs SCCT Posture</h3>
                    <p id="dss-brief-scct" class="text-sm sm:text-base font-bold text-slate-950 dark:text-white"></p>
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400 pt-2">Campaign Objective</h4>
                    <p id="dss-brief-objective" class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed"></p>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-600 dark:text-brand-400">Psychological Angle</h3>
                    <p id="dss-brief-angle" class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed"></p>
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400 pt-2">Target Creator Persona</h4>
                    <p id="dss-brief-persona" class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed"></p>
                </div>
            </div>

            <!-- Storyline -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-2">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-600 dark:text-brand-400">
                    <?php echo tkt_e($isId ? 'Alur Naskah Video 45–60 Detik (Storyline)' : '45–60s Creator Video Storyline'); ?>
                </h3>
                <div id="dss-brief-storyline" class="text-sm text-slate-800 dark:text-slate-200 whitespace-pre-line leading-relaxed"></div>
            </div>

            <!-- Do's & Don'ts + Platform Distribution -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div class="rounded-2xl border border-emerald-200/80 dark:border-emerald-900/60 bg-emerald-50/40 dark:bg-emerald-950/20 p-5 space-y-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">KOL Do's</h3>
                    <ul id="dss-brief-dos" class="space-y-1.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 list-disc pl-4"></ul>
                </div>

                <div class="rounded-2xl border border-red-200/80 dark:border-red-900/60 bg-red-50/40 dark:bg-red-950/20 p-5 space-y-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-red-700 dark:text-red-300">KOL Don'ts</h3>
                    <ul id="dss-brief-donts" class="space-y-1.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 list-disc pl-4"></ul>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-600 dark:text-brand-400">
                        <?php echo tkt_e($isId ? 'Distribusi Multi-Platform' : 'Platform Angles'); ?>
                    </h3>
                    <dl id="dss-brief-platforms" class="space-y-2 text-xs"></dl>
                </div>
            </div>

            <!-- RAG Frameworks Grounding -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-4">
                <button type="button" id="dss-rag-toggle" aria-expanded="false" class="w-full flex items-center justify-between gap-2 text-left text-xs sm:text-sm font-bold text-slate-900 dark:text-white">
                    <span><?php echo tkt_e($isId ? 'Lihat Referensi Literatur RAG (Coombs SCCT / 5R / Psikologi Persuasi)' : 'Inspect Retrieved RAG Communication Frameworks'); ?></span>
                    <?php echo tkt_icon('chevron-down', 'w-4 h-4 text-slate-400 flex-shrink-0'); ?>
                </button>
                <div id="dss-rag-list" class="hidden mt-3 space-y-2 text-xs text-slate-600 dark:text-slate-300"></div>
            </div>
        </div>

        <!-- TAB 3: Real Voices & Balanced KOL Roster -->
        <div id="dss-panel-kol" class="dss-tab-panel hidden space-y-6">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-tech-dark/60 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <h3 id="dss-roster-strategy" class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white"></h3>
                    <p id="dss-roster-rationale" class="text-xs text-slate-600 dark:text-slate-300"></p>
                </div>
                <span id="dss-roster-safety-pill" class="self-start sm:self-center text-xs font-bold px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 whitespace-nowrap"></span>
            </div>

            <!-- Section A: Discovered Real Creators -->
            <div class="space-y-3">
                <h3 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'A. Kreator Aktif Terdeteksi Live (YouTube / Instagram)' : 'A. Discovered Active Creators (Live Scrape)'); ?>
                </h3>
                <div id="dss-live-creators" class="grid grid-cols-1 md:grid-cols-2 gap-3"></div>
            </div>

            <!-- Section B: Balanced Benchmark Roster -->
            <div class="space-y-3">
                <h3 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'B. Balanced Benchmark KOL Roster (Rate-Card & Brand Safety)' : 'B. Balanced Benchmark KOL Roster'); ?>
                </h3>
                <div id="dss-benchmark-kols" class="grid grid-cols-1 lg:grid-cols-3 gap-4"></div>
            </div>
        </div>

        <!-- TAB 4: Interactive Budget Simulator & XGBoost Media Plan -->
        <div id="dss-panel-budget" class="dss-tab-panel hidden space-y-6">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white">
                            <?php echo tkt_e($isId ? 'Simulator Alokasi Anggaran Interaktif' : 'Interactive Budget Allocation Simulator'); ?>
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            <?php echo tkt_e($isId ? 'Geser slider untuk menguji proyeksi CPM, CPE, dan porsi tier KOL tanpa re-scraping.' : 'Drag slider to recalculate tier allocations and XGBoost KPI forecasts without re-scraping.'); ?>
                        </p>
                    </div>
                    <span id="dss-sim-budget-display" class="text-lg sm:text-xl font-extrabold font-mono text-brand-600 dark:text-brand-400">Rp 50,000,000</span>
                </div>

                <input id="dss-budget-slider" type="range" min="5000000" max="500000000" step="5000000" value="50000000" class="tkt-range">

                <div class="flex flex-wrap gap-2">
                    <?php foreach ([15000000 => 'Rp 15 Jt', 50000000 => 'Rp 50 Jt', 150000000 => 'Rp 150 Jt', 300000000 => 'Rp 300 Jt'] as $bVal => $bLbl): ?>
                    <button type="button" data-dss-budget-preset="<?php echo (int) $bVal; ?>" class="min-h-[36px] px-3 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-tech-card text-xs font-bold hover:border-brand-500">
                        <?php echo tkt_e($bLbl); ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div id="dss-media-plan-cards" class="grid grid-cols-2 lg:grid-cols-4 gap-3"></div>
            <div id="dss-tier-allocation" class="grid grid-cols-1 md:grid-cols-3 gap-4"></div>

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                <span id="dss-ml-engine-note" class="font-semibold text-slate-600 dark:text-slate-300"></span>
                <span id="dss-ml-predicted-rate" class="font-mono font-bold text-slate-950 dark:text-white"></span>
            </div>
        </div>

        <!-- TAB 5: Executive Dossier Export -->
        <div id="dss-panel-export" class="dss-tab-panel hidden space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white">
                        <?php echo tkt_e($isId ? 'Laporan Eksekutif Kampanye PR & KOL' : 'Executive PR & KOL Strategy Dossier'); ?>
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        <?php echo tkt_e($isId ? 'Siap dibagikan ke klien, tim manajemen, atau tim eksekusi kreatif.' : 'Ready for executive presentation, client sign-off, or offline archiving.'); ?>
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" id="dss-copy-md-btn" class="tkt-btn-secondary text-xs">
                        <?php echo tkt_icon('copy', 'w-4 h-4'); ?>
                        <span><?php echo tkt_e($isId ? 'Salin Dossier' : 'Copy Dossier'); ?></span>
                    </button>
                    <button type="button" id="dss-dl-md-btn" class="tkt-btn-secondary text-xs">
                        <?php echo tkt_icon('download', 'w-4 h-4'); ?>
                        <span>Markdown (.md)</span>
                    </button>
                    <button type="button" id="dss-dl-json-btn" class="tkt-btn-secondary text-xs">
                        <?php echo tkt_icon('download', 'w-4 h-4'); ?>
                        <span>JSON (.json)</span>
                    </button>
                    <button type="button" id="dss-print-btn" class="tkt-btn-primary text-xs">
                        <?php echo tkt_icon('file-text', 'w-4 h-4'); ?>
                        <span><?php echo tkt_e($isId ? 'Cetak / Save PDF' : 'Print / Save PDF'); ?></span>
                    </button>
                </div>
            </div>

            <pre id="dss-export-preview" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-tech-dark p-4 sm:p-5 text-xs font-mono text-slate-800 dark:text-slate-200 overflow-x-auto max-h-[460px] whitespace-pre-wrap leading-relaxed"></pre>
        </div>
    </div>
</div>
