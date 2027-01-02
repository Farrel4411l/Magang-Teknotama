<?php
/**
 * Tekno AI Marketing - Authenticated B2B RevOps & Marketing Automation Console
 * Strictly compatible with PHP 7.2+ (ea-php72).
 */
define('TEKNOTAMA_MARKETING_INTERNAL', true);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

tkt_mkt_send_security_headers(false);
$user = tkt_mkt_require_auth(false);
$csrfToken = tkt_mkt_get_csrf_token();
$business = tkt_mkt_get_business_profile();

$esc = function ($val) {
    return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- GTM: Tekno AI Marketing -->
    <script src="./assets/gtm-init.js?v=20261214"></script>
    <script async src="https://www.googletagmanager.com/gtm.js?id=GTM-NK99NBN3"></script>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tekno AI Marketing — Portal Pipeline &amp; Laporan Tim | <?php echo $esc($business['company_name']); ?></title>
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="googlebot" content="noindex, nofollow">
    <meta name="csrf-token" content="<?php echo $esc($csrfToken); ?>">
    <link rel="icon" type="image/svg+xml" href="./assets/favicon.svg">

    <link rel="stylesheet" href="./assets/tailwind.min.css?v=20270102b">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/style.css?v=20270102">
    <script src="./assets/vendor/lucide.min.js?v=20261214" defer></script>
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased min-h-screen flex flex-col">

    <!-- Mobile Overlay -->
    <div id="mobile-sidebar-backdrop" class="hidden fixed inset-0 bg-slate-950/60 z-40 lg:hidden"></div>

    <!-- Sidebar Dark Corporate -->
    <aside id="portal-sidebar" class="fixed inset-y-0 left-0 z-50 lg:z-30 h-screen w-64 bg-[#090d16] text-slate-100 border-r border-slate-800/80 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 flex-shrink-0 no-print">
        <div class="p-5 border-b border-slate-800/80 flex items-center justify-between gap-2">
            <div class="flex items-center gap-3 min-w-0">
                <img src="./assets/favicon.svg" alt="Teknotama" class="w-9 h-9 rounded-xl flex-shrink-0">
                <div class="min-w-0">
                    <span class="block text-sm font-extrabold text-white tracking-tight truncate">Tekno AI Marketing</span>
                    <span id="sidebar-brand-sub" class="block text-[10px] font-semibold text-red-400 uppercase tracking-wider truncate"><?php echo $esc($business['brand_short']); ?></span>
                </div>
            </div>
            <button id="mobile-sidebar-close" type="button" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white" aria-label="Tutup Menu">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Adaptive Dual-Workspace Switcher (v9.0 — tampil otomatis sesuai label user) -->
        <div id="workspace-switcher-wrap" class="hidden px-3.5 pt-3 pb-1">
            <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-900 border border-slate-800">
                <button id="btn-ws-crm" type="button" data-workspace="crm" class="px-2 py-1.5 rounded-lg text-[11px] font-bold bg-[#d9141d] text-white transition-colors truncate">CRM B2B</button>
                <button id="btn-ws-hub" type="button" data-workspace="hub" class="px-2 py-1.5 rounded-lg text-[11px] font-bold text-slate-300 hover:text-white transition-colors truncate">SEO &amp; Analitik</button>
            </div>
        </div>
        <div id="workspace-locked-badge" class="hidden px-3.5 pt-3 pb-1">
            <div class="px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-[10px] font-bold text-sky-300 uppercase tracking-wider truncate">
                Area Kerja: <span id="workspace-locked-label">SEO &amp; Analitik</span>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto tkt-scroll p-3.5 space-y-1.5" aria-label="Menu Console">
            <!-- WORKSPACE 1: CRM & PROSPEK B2B (v8.0 — utuh 100%) -->
            <div id="nav-workspace-crm" class="space-y-1.5">
            <button type="button" data-view="overview" class="nav-pill active w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                <i data-lucide="layout-dashboard" class="w-4 h-4 flex-shrink-0"></i>
                <span>Ringkasan</span>
            </button>
            <button type="button" data-view="leads" class="nav-pill w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                <span class="flex items-center gap-3">
                    <i data-lucide="kanban" class="w-4 h-4 flex-shrink-0"></i>
                    <span>Pipeline &amp; Site</span>
                </span>
                <span id="badge-leads-count" class="px-2 py-0.5 rounded-full text-[10px] bg-white/10 text-slate-200">0</span>
            </button>
            <button type="button" data-view="research" class="nav-pill w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                <span class="flex items-center gap-3">
                    <i data-lucide="radar" class="w-4 h-4 flex-shrink-0"></i>
                    <span>Cari Target Klien</span>
                </span>
                <span id="badge-research-count" class="px-2 py-0.5 rounded-full text-[10px] bg-white/10 text-slate-200">0</span>
            </button>
            <button type="button" data-view="reports" class="nav-pill w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                <i data-lucide="file-spreadsheet" class="w-4 h-4 flex-shrink-0"></i>
                <span>Laporan Manajemen</span>
            </button>

            <details id="sidebar-tools-group" class="pt-2 mt-2 border-t border-slate-800/80 group">
                <summary class="list-none cursor-pointer flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-[11px] font-bold uppercase tracking-wider text-slate-400 hover:text-slate-200 select-none">
                    <span>Alat Bantu (Opsional)</span>
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform group-open:rotate-180"></i>
                </summary>
                <div class="mt-1 space-y-1">
                    <button type="button" data-view="outbound" class="nav-pill w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                        <span class="flex items-center gap-3">
                            <i data-lucide="send" class="w-4 h-4 flex-shrink-0"></i>
                            <span>Outbox &amp; Antrean Email</span>
                        </span>
                        <span id="badge-outbound-count" class="px-2 py-0.5 rounded-full text-[10px] bg-white/10 text-slate-200">0</span>
                    </button>
                    <button type="button" data-view="pricing" class="nav-pill w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                        <i data-lucide="calculator" class="w-4 h-4 flex-shrink-0"></i>
                        <span>Master Harga &amp; Estimasi</span>
                    </button>
                    <button type="button" data-view="casestudy" class="nav-pill w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                        <i data-lucide="file-text" class="w-4 h-4 flex-shrink-0"></i>
                        <span>Draf Studi Kasus AI</span>
                    </button>
                    <button type="button" data-view="funnel" class="nav-pill w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                        <i data-lucide="filter" class="w-4 h-4 flex-shrink-0"></i>
                        <span>Analisa Funnel</span>
                    </button>
                </div>
            </details>
            </div>

            <!-- WORKSPACE 2: SEO & ANALYTICS HUB (v9.0 — 4 menu fokus) -->
            <div id="nav-workspace-hub" class="hidden space-y-1.5">
                <button type="button" data-view="hub_overview" class="nav-pill w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                    <i data-lucide="bar-chart-3" class="w-4 h-4 flex-shrink-0"></i>
                    <span>Trafik &amp; Konversi</span>
                </button>
                <button type="button" data-view="hub_keywords" class="nav-pill w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                    <i data-lucide="search" class="w-4 h-4 flex-shrink-0"></i>
                    <span>Kata Kunci &amp; Halaman</span>
                </button>
                <button type="button" data-view="hub_seo_cms" class="nav-pill w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                    <i data-lucide="tags" class="w-4 h-4 flex-shrink-0"></i>
                    <span>Kelola Tag SEO</span>
                </button>
                <button type="button" data-view="hub_copilot" class="nav-pill w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                    <i data-lucide="sparkles" class="w-4 h-4 flex-shrink-0"></i>
                    <span>Peluang &amp; Tren AI</span>
                </button>
            </div>

            <!-- Menu Bersama (Pengaturan) -->
            <div class="pt-1.5 border-t border-slate-800/80">
                <button type="button" data-view="settings" class="nav-pill w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left">
                    <i data-lucide="sliders-horizontal" class="w-4 h-4 flex-shrink-0"></i>
                    <span>Pengaturan</span>
                </button>
            </div>
        </nav>

        <div class="p-4 border-t border-slate-800/80 space-y-3">
            <div id="sidebar-quota-box" class="bg-slate-900/90 border border-slate-800 rounded-xl p-3 text-[11px] space-y-1">
                <div class="flex items-center justify-between">
                    <span class="text-slate-400">Kuota Email Prospek Hari Ini</span>
                    <span id="sidebar-quota-label" class="font-bold text-emerald-400">0 / 25</span>
                </div>
                <div class="w-full h-1.5 bg-slate-800 rounded-full overflow-hidden">
                    <div id="sidebar-quota-bar" class="h-full bg-emerald-500 transition-all" style="width: 0%;"></div>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="block text-xs font-bold text-white truncate"><?php echo $esc($user['full_name']); ?></span>
                    <span id="sidebar-user-role" class="block text-[10px] text-slate-400 uppercase tracking-wider"><?php echo $esc(tkt_mkt_role_label($user['role'])); ?></span>
                </div>
                <form method="POST" action="./logout.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $esc($csrfToken); ?>">
                    <button type="submit" title="Keluar" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-[#d9141d] text-slate-200 hover:text-white text-[11px] font-bold transition-colors flex items-center gap-1">
                        <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Shell -->
    <div class="flex-1 min-w-0 flex flex-col lg:pl-64">
        <!-- Top Header -->
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200 px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3 no-print">
            <div class="flex items-center gap-3 min-w-0">
                <button id="mobile-sidebar-open" type="button" class="lg:hidden p-2 rounded-xl border border-slate-200 text-slate-700 hover:text-[#d9141d]" aria-label="Buka Menu">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div class="min-w-0">
                    <h1 id="header-view-title" class="text-sm sm:text-base font-extrabold text-slate-950 truncate">Ringkasan &amp; Pantauan Tim</h1>
                    <p id="header-company-name" class="text-[11px] text-slate-500 truncate"><?php echo $esc($business['company_name']); ?></p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-shrink-0">
                <button id="header-reminder-btn" type="button" class="relative inline-flex items-center gap-1.5 text-xs font-bold px-2.5 sm:px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 transition-colors" title="Tugas Follow-Up &amp; BAST Hari Ini">
                    <i data-lucide="bell" class="w-3.5 h-3.5 text-[#d9141d]"></i>
                    <span class="hidden sm:inline">Pengingat</span>
                    <span id="badge-reminder-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-200 text-slate-700">0</span>
                </button>
                <span id="ai-engine-pill" class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-bold px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Asisten AI Siap</span>
                </span>
                <button id="header-sync-gas-btn" type="button" class="hidden items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 transition-colors">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span>Sync Sheets</span>
                </button>
                <a href="https://teknotama.com/" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white transition-colors">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Web Publik</span>
                </a>
            </div>
        </header>

        <!-- Dynamic Views Container -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">

            <!-- VIEW 1: OVERVIEW & MONITORING -->
            <section id="view-overview" class="portal-view space-y-6">
                <div class="rounded-2xl bg-white border border-slate-200 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 shadow-sm">
                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5">
                        <span class="font-extrabold text-[#d9141d] uppercase text-[10px] tracking-wider">Alur Harian Tim</span>
                        <span><strong>1.</strong> <button type="button" data-jump-view="research" class="font-bold text-slate-900 underline hover:text-[#d9141d]">Temukan Prospek Baru</button></span>
                        <span class="text-slate-300 hidden sm:inline">&rarr;</span>
                        <span><strong>2.</strong> <button type="button" data-action="open-reminders" class="font-bold text-slate-900 underline hover:text-[#d9141d]">Cek Pengingat Follow-Up</button></span>
                        <span class="text-slate-300 hidden sm:inline">&rarr;</span>
                        <span><strong>3.</strong> Update Site &amp; BAST di <button type="button" data-jump-view="leads" class="font-bold text-slate-900 underline hover:text-[#d9141d]">Pipeline &amp; Site</button></span>
                        <span class="text-slate-300 hidden sm:inline">&rarr;</span>
                        <span><strong>4.</strong> Cetak PDF/Excel di <button type="button" data-jump-view="reports" class="font-bold text-slate-900 underline hover:text-[#d9141d]">Laporan Manajemen</button></span>
                    </div>
                </div>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="tkt-card rounded-2xl p-4 sm:p-5">
                        <span class="text-[11px] font-bold uppercase text-slate-500">Total Leads Pipeline</span>
                        <div class="mt-2 flex items-baseline justify-between">
                            <span id="kpi-total-leads" class="text-2xl sm:text-3xl font-extrabold text-slate-950">0</span>
                            <span class="text-[11px] font-semibold text-slate-500">CRM</span>
                        </div>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 sm:p-5">
                        <span class="text-[11px] font-bold uppercase text-slate-500">Prioritas High / Survey</span>
                        <div class="mt-2 flex items-baseline justify-between">
                            <span id="kpi-high-leads" class="text-2xl sm:text-3xl font-extrabold text-[#d9141d]">0</span>
                            <span class="text-[11px] font-semibold text-red-600">Hot B2B</span>
                        </div>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 sm:p-5">
                        <span class="text-[11px] font-bold uppercase text-slate-500">Proyek Deal / Selesai</span>
                        <div class="mt-2 flex items-baseline justify-between">
                            <span id="kpi-won-leads" class="text-2xl sm:text-3xl font-extrabold text-emerald-600">0</span>
                            <span id="kpi-won-docs-hint" class="text-[11px] font-semibold text-emerald-700">Closing</span>
                        </div>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 sm:p-5">
                        <span class="text-[11px] font-bold uppercase text-slate-500">Email Prospek Terkirim</span>
                        <div class="mt-2 flex items-baseline justify-between">
                            <span id="kpi-outbound-sent" class="text-2xl sm:text-3xl font-extrabold text-slate-950">0</span>
                            <span class="text-[11px] font-semibold text-slate-500">Terkirim</span>
                        </div>
                    </div>
                </div>

                <div class="grid lg:grid-cols-12 gap-6">
                    <!-- Left: Follow-Up Radar & Executive Field Updates -->
                    <div class="lg:col-span-7 min-w-0 space-y-5">
                        <div class="tkt-card rounded-2xl p-5 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h2 class="text-sm font-extrabold text-slate-950">Antrean Follow-Up H+3 / H+7</h2>
                                    <p class="text-xs text-slate-500">Prospek yang jatuh tempo tindak lanjut hari ini atau terlewat.</p>
                                </div>
                                <button type="button" data-jump-view="leads" class="text-xs font-bold text-[#d9141d] hover:underline">Buka Pipeline &rarr;</button>
                            </div>
                            <div id="overview-followup-list" class="space-y-2.5 text-xs"></div>
                        </div>

                        <div class="tkt-card rounded-2xl p-5 space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h2 class="text-sm font-extrabold text-slate-950">Pantauan BAST &amp; Update Terbaru Tim</h2>
                                    <p class="text-xs text-slate-500">Ringkasan progres kunjungan lapangan dan proyek Deal yang menunggu kelengkapan BAST.</p>
                                </div>
                                <button type="button" data-jump-view="reports" class="text-xs font-bold text-[#d9141d] hover:underline">Lihat Laporan &rarr;</button>
                            </div>
                            <div id="overview-bast-alert" class="hidden rounded-xl bg-amber-50 border border-amber-300 p-3 text-xs text-amber-900"></div>
                            <div id="overview-recent-updates" class="space-y-2 text-xs"></div>
                        </div>
                    </div>

                    <!-- Export & Health -->
                    <div class="lg:col-span-5 min-w-0 space-y-5">
                        <div class="tkt-card rounded-2xl p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-sm font-extrabold text-slate-950">Ekspor Laporan Excel &amp; PDF Manajemen</h2>
                                <button type="button" data-jump-view="reports" class="text-xs font-bold text-[#d9141d] hover:underline">Buka Laporan &rarr;</button>
                            </div>
                            <p class="text-xs text-slate-500">Unduh file CSV (UTF-8 BOM) untuk Excel/Sheets atau cetak Laporan PDF Bulanan/Tahunan di menu Laporan Manajemen.</p>
                            <div class="grid grid-cols-2 gap-2.5 pt-1">
                                <a href="./api.php?action=export_csv&module=leads" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-red-50 border border-slate-200 hover:border-red-200 text-xs font-bold text-slate-800 flex items-center justify-center gap-1.5 transition-colors">
                                    <i data-lucide="download" class="w-3.5 h-3.5 text-[#d9141d]"></i>
                                    <span>Leads CSV</span>
                                </a>
                                <a href="./api.php?action=export_csv&module=pricing" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-red-50 border border-slate-200 hover:border-red-200 text-xs font-bold text-slate-800 flex items-center justify-center gap-1.5 transition-colors">
                                    <i data-lucide="download" class="w-3.5 h-3.5 text-[#d9141d]"></i>
                                    <span>Harga CSV</span>
                                </a>
                                <a href="./api.php?action=export_csv&module=outbound" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-red-50 border border-slate-200 hover:border-red-200 text-xs font-bold text-slate-800 flex items-center justify-center gap-1.5 transition-colors">
                                    <i data-lucide="download" class="w-3.5 h-3.5 text-[#d9141d]"></i>
                                    <span>Outbound CSV</span>
                                </a>
                                <a href="./api.php?action=export_csv&module=casestudies" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-red-50 border border-slate-200 hover:border-red-200 text-xs font-bold text-slate-800 flex items-center justify-center gap-1.5 transition-colors">
                                    <i data-lucide="download" class="w-3.5 h-3.5 text-[#d9141d]"></i>
                                    <span>Studi Kasus CSV</span>
                                </a>
                            </div>
                        </div>

                        <div class="tkt-card rounded-2xl p-5 space-y-3">
                            <h2 class="text-sm font-extrabold text-slate-950">Status Layanan &amp; Akses Cepat</h2>
                            <div id="overview-integration-badges" class="space-y-2 text-xs"></div>
                            <div id="overview-workspace-links" class="hidden pt-2 border-t border-slate-100 flex flex-wrap gap-2"></div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW 2: LEAD PIPELINE & SITE TRACKER (KANBAN + TABLE) -->
            <section id="view-leads" class="portal-view hidden space-y-5">
                <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <input id="leads-search" type="search" placeholder="Cari perusahaan, site, PIC, lokasi..." class="w-full sm:w-52 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]">
                        <div class="inline-flex rounded-xl bg-white border border-slate-200 p-0.5">
                            <button id="leads-owner-all" type="button" class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-[#090d16] text-white transition-colors">Semua Tim</button>
                            <button id="leads-owner-mine" type="button" class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-slate-600 hover:text-slate-950 transition-colors">Prospek Saya</button>
                        </div>
                        <select id="leads-client-type-filter" class="px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#d9141d]">
                            <option value="all">Semua Tipe Klien</option>
                            <option value="New Candidate">New Candidate</option>
                            <option value="Existing Partner">Existing Partner</option>
                        </select>
                        <select id="leads-status-filter" class="px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#d9141d]">
                            <option value="all">Semua Tahap</option>
                            <option value="New Lead">New Lead</option>
                            <option value="Contacted">Contacted</option>
                            <option value="Meeting / Site Visit">Meeting / Site Visit</option>
                            <option value="Quotation">Quotation</option>
                            <option value="Won / Instalasi">Won / Instalasi</option>
                            <option value="Dokumentasi & Selesai">Dokumentasi &amp; Selesai</option>
                            <option value="Stuck / Lost">Stuck / Lost</option>
                        </select>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1">
                            <button id="btn-leads-mode-kanban" type="button" class="view-mode-btn active px-3 py-1.5 rounded-lg text-[11px] font-bold flex items-center gap-1.5 transition-colors">
                                <i data-lucide="kanban" class="w-3.5 h-3.5"></i>
                                <span>Papan Kanban</span>
                            </button>
                            <button id="btn-leads-mode-table" type="button" class="view-mode-btn px-3 py-1.5 rounded-lg text-[11px] font-bold text-slate-600 hover:text-slate-900 flex items-center gap-1.5 transition-colors">
                                <i data-lucide="table" class="w-3.5 h-3.5"></i>
                                <span>Tabel</span>
                            </button>
                        </div>
                        <button id="btn-open-trash" type="button" data-action="trash-open" class="px-3 py-2.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
                            <i data-lucide="trash-2" class="w-4 h-4 text-slate-500"></i>
                            <span>Kotak Sampah</span>
                            <span id="badge-trash-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-700">0</span>
                        </button>
                        <button id="btn-open-add-lead" type="button" class="px-4 py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold shadow-md shadow-red-600/20 flex items-center justify-center gap-1.5">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>Tambah Lead / Site</span>
                        </button>
                    </div>
                </div>

                <!-- 7-Stage Kanban Quick Jump Bar -->
                <div id="leads-stage-jumpbar" class="flex flex-wrap items-center gap-1.5 pb-1"></div>

                <!-- Kanban Board View (Trello / Redmine Style) -->
                <div id="leads-kanban-wrap" class="w-full overflow-x-auto tkt-scroll pb-3">
                    <div id="leads-kanban-board" class="flex items-start gap-3.5 min-w-max"></div>
                </div>

                <!-- Table View -->
                <div id="leads-table-wrap" class="hidden tkt-card rounded-2xl overflow-hidden">
                    <div class="overflow-x-auto tkt-scroll">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-600">
                                <tr>
                                    <th class="py-3 px-4">Perusahaan &amp; Site</th>
                                    <th class="py-3 px-4">Kebutuhan, Skema &amp; Cabang</th>
                                    <th class="py-3 px-4">Checklist &amp; Docs</th>
                                    <th class="py-3 px-4">Tahap Pipeline</th>
                                    <th class="py-3 px-4">Follow-Up</th>
                                    <th class="py-3 px-4 text-right">Aksi Cepat</th>
                                </tr>
                            </thead>
                            <tbody id="leads-table-body" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- VIEW 2B: LAPORAN MANAJEMEN (EXCEL CSV & PDF CETAK) -->
            <section id="view-reports" class="portal-view hidden space-y-5">
                <!-- Controls (Hidden on Print) -->
                <div class="tkt-card rounded-2xl p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 no-print">
                    <div class="flex flex-wrap items-center gap-2">
                        <select id="report-period-mode" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700">
                            <option value="all">Semua Periode</option>
                            <option value="month">Laporan Bulanan</option>
                            <option value="year">Laporan Tahunan</option>
                        </select>
                        <input id="report-month-input" type="month" class="hidden px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700">
                        <select id="report-year-input" class="hidden px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700"></select>
                        <select id="report-client-type" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700">
                            <option value="all">Semua Tipe Klien</option>
                            <option value="New Candidate">New Candidate</option>
                            <option value="Existing Partner">Existing Partner</option>
                        </select>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a id="btn-report-export-csv" href="./api.php?action=export_csv&module=leads" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center gap-1.5 transition-colors">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                            <span>Unduh Excel (CSV Internal)</span>
                        </a>
                        <button id="btn-report-print-pdf" type="button" class="px-3.5 py-2 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-xs font-bold flex items-center gap-1.5 transition-colors">
                            <i data-lucide="printer" class="w-4 h-4"></i>
                            <span>Cetak / Simpan PDF Manajemen</span>
                        </button>
                    </div>
                </div>

                <!-- Printable Executive Report Canvas -->
                <div class="print-area space-y-5">
                    <div class="tkt-card rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-l-4 border-l-[#d9141d]">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-[#d9141d]">Laporan Eksekutif Operasional &amp; Marketing</span>
                            <h2 id="report-header-company" class="text-base sm:text-lg font-extrabold text-slate-950 mt-0.5"><?php echo $esc($business['company_name']); ?></h2>
                            <p id="report-period-subtitle" class="text-xs text-slate-500">Periode: Semua Periode &bull; Dicetak otomatis dari Tekno AI Marketing</p>
                        </div>
                        <div class="text-left sm:text-right text-[11px] text-slate-500">
                            <span class="block font-bold text-slate-800">Win Rate Periode</span>
                            <span id="report-win-rate" class="text-xl font-extrabold text-emerald-600">0%</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
                        <div class="tkt-card rounded-2xl p-4">
                            <span class="text-[10px] font-bold uppercase text-slate-500">Total Prospek / Site</span>
                            <div id="rep-kpi-total" class="mt-1.5 text-2xl font-extrabold text-slate-950">0</div>
                        </div>
                        <div class="tkt-card rounded-2xl p-4">
                            <span class="text-[10px] font-bold uppercase text-slate-500">Sedang Berjalan</span>
                            <div id="rep-kpi-progress" class="mt-1.5 text-2xl font-extrabold text-blue-600">0</div>
                        </div>
                        <div class="tkt-card rounded-2xl p-4">
                            <span class="text-[10px] font-bold uppercase text-slate-500">Deal / Instalasi</span>
                            <div id="rep-kpi-won" class="mt-1.5 text-2xl font-extrabold text-emerald-600">0</div>
                        </div>
                        <div class="tkt-card rounded-2xl p-4">
                            <span class="text-[10px] font-bold uppercase text-slate-500">Stuck / Lost</span>
                            <div id="rep-kpi-lost" class="mt-1.5 text-2xl font-extrabold text-[#d9141d]">0</div>
                        </div>
                        <div class="tkt-card rounded-2xl p-4 col-span-2 lg:col-span-1">
                            <span class="text-[10px] font-bold uppercase text-slate-500">Docs BAST Lengkap</span>
                            <div id="rep-kpi-docs" class="mt-1.5 text-2xl font-extrabold text-slate-950">0 / 0</div>
                        </div>
                    </div>

                    <div id="report-billing-alert" class="hidden rounded-2xl bg-amber-50 border border-amber-300 p-4 text-xs text-amber-900"></div>

                    <!-- Blocker / Stuck & Lost Reason Recap -->
                    <div class="tkt-card rounded-2xl p-5 space-y-3">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-950">Rekap Kendala &amp; Alasan Stuck / Lost</h3>
                            <p class="text-xs text-slate-500">Evaluasi penyebab prospek belum deal / terkendala berdasarkan catatan kunjungan terakhir.</p>
                        </div>
                        <div id="report-blockers-list" class="space-y-2 text-xs"></div>
                    </div>

                    <!-- Full Final Site Status Table -->
                    <div class="tkt-card rounded-2xl overflow-hidden">
                        <div class="p-4 sm:p-5 border-b border-slate-200">
                            <h3 class="text-sm font-extrabold text-slate-950">Daftar Status Akhir Site, Skema &amp; Kelengkapan Dokumentasi</h3>
                        </div>
                        <div class="overflow-x-auto tkt-scroll">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-600">
                                    <tr>
                                        <th class="py-2.5 px-4">Klien / Site</th>
                                        <th class="py-2.5 px-4">Tipe &amp; Skema</th>
                                        <th class="py-2.5 px-4">Status Akhir</th>
                                        <th class="py-2.5 px-4">Dokumentasi</th>
                                        <th class="py-2.5 px-4">Alasan / Update Terakhir</th>
                                    </tr>
                                </thead>
                                <tbody id="report-sites-tbody" class="divide-y divide-slate-100"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW 3: OUTBOX TERPADU & ANTREAN EMAIL PROSPEK -->
            <section id="view-outbound" class="portal-view hidden space-y-5">
                <div class="bg-[#090d16] text-white rounded-2xl p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 border border-slate-800">
                    <div class="min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-red-400">Outbox Terpadu &amp; Antrean Terjadwal</span>
                        <h2 class="text-base font-extrabold mt-0.5">Outbox &amp; Antrean Email Prospek B2B</h2>
                        <p class="text-xs text-slate-300 mt-1">Menghimpun seluruh draf email perkenalan &amp; follow-up dari <strong>Pipeline &amp; Site</strong> maupun <strong>Cari Target Klien</strong>. Email dikirim memakai identitas / SMTP akun Anda dalam batas kuota harian.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
                        <div class="bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-center">
                            <span id="outbound-quota-pill" class="block text-sm font-extrabold text-emerald-400">0 / 25</span>
                            <span class="block text-[10px] text-slate-400">Limit Harian</span>
                        </div>
                        <button id="btn-outbound-process-queue" type="button" class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs font-bold flex items-center gap-1.5">
                            <i data-lucide="send-horizontal" class="w-4 h-4"></i>
                            <span>Proses Antrean</span>
                        </button>
                        <button id="btn-open-add-outbound" type="button" class="px-4 py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold flex items-center gap-1.5">
                            <i data-lucide="user-plus" class="w-4 h-4"></i>
                            <span>Tambah Prospek</span>
                        </button>
                    </div>
                </div>

                <div class="tkt-card rounded-2xl overflow-hidden">
                    <div class="overflow-x-auto tkt-scroll">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-600">
                                <tr>
                                    <th class="py-3 px-4">Target Perusahaan &amp; PIC</th>
                                    <th class="py-3 px-4">Segmen</th>
                                    <th class="py-3 px-4">Sinyal / Trigger</th>
                                    <th class="py-3 px-4">Status Approval</th>
                                    <th class="py-3 px-4 text-right">Aksi AI &amp; Kirim</th>
                                </tr>
                            </thead>
                            <tbody id="outbound-table-body" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- VIEW 4: MASTER HARGA & ESTIMATOR INTERNAL -->
            <section id="view-pricing" class="portal-view hidden space-y-6">
                <div class="grid lg:grid-cols-12 gap-6 items-start">
                    <!-- Editable Pricing Table -->
                    <div class="lg:col-span-7 min-w-0 tkt-card rounded-2xl p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-950">Master Harga Internal</h2>
                                <p class="text-xs text-slate-500">Hanya untuk referensi sales internal. Kalkulator publik tetap bebas nominal Rupiah.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span id="pricing-readonly-hint" class="hidden text-[11px] font-semibold text-slate-600 bg-slate-100 border border-slate-200 px-2.5 py-1.5 rounded-lg">Mode Baca (Edit khusus Ketua Marketing / CEO)</span>
                                <div id="pricing-edit-controls" class="flex flex-wrap gap-2">
                                    <button id="btn-load-pricing-starter" type="button" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">Muat Template (Rp 0)</button>
                                    <button id="btn-open-add-pricing" type="button" class="px-3 py-2 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold">+ Item Harga</button>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto tkt-scroll">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-600">
                                    <tr>
                                        <th class="py-2.5 px-3">Kode / Item</th>
                                        <th class="py-2.5 px-3">Satuan</th>
                                        <th class="py-2.5 px-3">Rentang (IDR)</th>
                                        <th class="py-2.5 px-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="pricing-table-body" class="divide-y divide-slate-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Dynamic Sales Quick Estimator -->
                    <div class="lg:col-span-5 min-w-0 bg-[#090d16] text-white rounded-2xl p-5 space-y-4 border border-slate-800">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-red-400">Sales Internal Tool</span>
                            <h2 class="text-sm font-extrabold mt-0.5">Kalkulator Rentang Estimasi Cepat</h2>
                            <p class="text-xs text-slate-400">Dihitung dinamis dari Master Harga di samping (bukan angka hardcode).</p>
                        </div>

                        <div id="estimator-inputs-list" class="space-y-2.5 max-h-64 overflow-y-auto tkt-scroll pr-1"></div>

                        <button id="btn-run-internal-estimate" type="button" class="w-full py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold transition-colors">
                            Hitung Estimasi Internal
                        </button>

                        <div id="estimator-result-box" class="hidden bg-slate-900 border border-slate-700 rounded-xl p-4 space-y-2 text-xs">
                            <span class="text-[10px] uppercase font-bold text-slate-400">Rentang Estimasi Kasar (Internal Sales)</span>
                            <div id="estimator-range-text" class="text-lg font-extrabold text-emerald-400"></div>
                            <ul id="estimator-breakdown-list" class="space-y-1 text-[11px] text-slate-300"></ul>
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW 5: AI CASE STUDY & PROPOSAL GENERATOR -->
            <section id="view-casestudy" class="portal-view hidden space-y-6">
                <div class="grid lg:grid-cols-12 gap-6 items-start">
                    <form id="casestudy-form" class="lg:col-span-5 min-w-0 tkt-card rounded-2xl p-5 space-y-3.5 no-print">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-950">Form Proyek Selesai (3 Menit)</h2>
                            <p class="text-xs text-slate-500">Ubah catatan lapangan menjadi Draf Artikel Studi Kasus SEO + Outline Proposal B2B.</p>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Judul Proyek *</label>
                            <input id="cs-title" type="text" required placeholder="Re-Cabling Cat6A & Perapihan Rack Server 2 Lantai" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Sektor Industri *</label>
                                <input id="cs-industry" type="text" required placeholder="Logistik / Manufaktur" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Jumlah Titik / Perangkat</label>
                                <input id="cs-points" type="text" placeholder="64 titik Cat6A + 4 link FO" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Masalah Awal Klien *</label>
                            <textarea id="cs-problem" rows="3" required placeholder="Kabel antar switch semrawut tanpa label, sering loop/packet loss di jam operasional..." class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]"></textarea>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Hasil Uji (Fluke / OTDR / Zero-Downtime)</label>
                            <input id="cs-test" type="text" placeholder="64/64 titik Pass Fluke DSX, eksekusi Sabtu-Minggu Zero-Downtime" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]">
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold shadow-md shadow-red-600/20">
                            Generate Studi Kasus &amp; Proposal AI
                        </button>
                    </form>

                    <div class="lg:col-span-7 min-w-0 space-y-4 print-area">
                        <div class="tkt-card rounded-2xl p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 no-print">
                                <h2 class="text-sm font-extrabold text-slate-950">Hasil Draf &amp; Arsip Studi Kasus</h2>
                                <button id="btn-print-casestudy" type="button" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-800">Cetak / Simpan PDF</button>
                            </div>
                            <div id="casestudy-preview-box" class="space-y-4 text-xs">
                                <p class="text-slate-500">Pilih arsip di bawah atau isi form untuk menghasilkan studi kasus &amp; proposal baru.</p>
                            </div>
                        </div>
                        <div id="casestudy-history-list" class="space-y-2.5 no-print"></div>
                    </div>
                </div>
            </section>

            <!-- VIEW 6: PENGATURAN AKUN, TIM & INTEGRASI -->
            <section id="view-settings" class="portal-view hidden space-y-6">
                <div class="grid lg:grid-cols-12 gap-6 items-start">
                    <!-- Admin IT Only: Business Profile & Technical Integrations -->
                    <div id="settings-admin-col" class="lg:col-span-6 min-w-0 space-y-6">
                        <form id="business-profile-form" class="tkt-card rounded-2xl p-5 space-y-3.5">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#d9141d]">Modular White-Label Config</span>
                                <h2 class="text-sm font-extrabold text-slate-950">Profil Bisnis &amp; Konteks AI</h2>
                                <p class="text-xs text-slate-500">Diubah lewat UI tanpa mengedit kode (mendukung adaptasi multi-bisnis).</p>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Nama Perusahaan</label>
                                    <input id="biz-company" type="text" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Brand Singkat</label>
                                    <input id="biz-short" type="text" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Email Resmi</label>
                                    <input id="biz-email" type="email" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">No. WhatsApp (628...)</label>
                                    <input id="biz-wa" type="text" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Ringkasan Layanan &amp; Standar Teknis</label>
                                <textarea id="biz-services" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs"></textarea>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Proposisi Nilai Utama</label>
                                <textarea id="biz-value" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs"></textarea>
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-xs font-bold transition-colors">Simpan Profil Bisnis</button>
                        </form>

                        <form id="integrations-form" autocomplete="off" class="tkt-card rounded-2xl p-5 space-y-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h2 class="text-sm font-extrabold text-slate-950">Notifikasi Telegram, Sinkronisasi Google Sheets &amp; Kuota Email</h2>
                                    <p class="text-xs text-slate-500">Semua integrasi di bawah bersifat opsional. Kunci disimpan aman di server dan tidak dikirim kembali ke browser.</p>
                                </div>
                                <button id="btn-test-telegram" type="button" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-800">Tes Telegram</button>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Bot Token Telegram (kosongkan jika tetap)</label>
                                    <input id="int-tg-token" type="password" readonly data-no-autofill="1" autocomplete="new-password" placeholder="Contoh: 123456:ABC..." class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Chat ID Grup / Akun Telegram</label>
                                    <input id="int-tg-chat" type="text" readonly data-no-autofill="1" autocomplete="off" placeholder="Contoh: -100123456789" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Link Folder Arsip Google Drive Kantor (Opsional)</label>
                                <input id="int-gdrive-folder" type="url" readonly data-no-autofill="1" autocomplete="off" placeholder="https://drive.google.com/drive/folders/..." class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Link Google Sheet CRM Kantor (Opsional)</label>
                                <input id="int-gsheet-url" type="url" readonly data-no-autofill="1" autocomplete="off" placeholder="https://docs.google.com/spreadsheets/d/.../edit" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Link Otomatisasi Google Sheets Web App (Opsional)</label>
                                <input id="int-gas-url" type="url" readonly data-no-autofill="1" autocomplete="off" placeholder="https://script.google.com/macros/s/.../exec" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                <p class="text-[10px] text-slate-400 mt-1">Isi hanya jika memakai skrip sinkronisasi otomatis Google Sheets (<code>gas/Code.gs</code>). Jika kosong, ekspor Excel/CSV tetap berjalan penuh.</p>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Kode Keamanan Google Sheets (Opsional)</label>
                                    <input id="int-gas-secret" type="password" readonly data-no-autofill="1" autocomplete="new-password" placeholder="Kosongkan jika tetap / tidak pakai" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Batas Aman Email Outbound / Hari</label>
                                    <input id="int-daily-limit" type="number" min="1" max="200" value="25" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                </div>
                            </div>
                            <div class="pt-2 border-t border-slate-100 space-y-2.5">
                                <span class="block text-[11px] font-extrabold uppercase text-slate-800">Auto-Pencari Website Resmi (Search API) &amp; Auto-Scheduler Pengingat</span>
                                <div id="auto-scheduler-status" class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-900">Auto-Scheduler Bawaan Portal Aktif (Tanpa cPanel): memproses antrean Outbox &amp; pengingat 08:30 WIB di latar belakang saat portal dibuka atau standby.</div>
                                <div class="grid sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="int-tavily-key" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Tavily API Key (1.000/bln Gratis Tanpa CC)</label>
                                        <input id="int-tavily-key" type="password" readonly data-no-autofill="1" autocomplete="new-password" placeholder="tvly-... (kosongkan jika tetap)" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                    </div>
                                    <div>
                                        <label for="int-serper-key" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Serper.dev Key (Cadangan Opsional)</label>
                                        <input id="int-serper-key" type="password" readonly data-no-autofill="1" autocomplete="new-password" placeholder="Kosongkan jika tetap / tidak pakai" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                    </div>
                                </div>
                                <div>
                                    <label for="int-cron-secret" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Cron HTTP Secret (Opsional &mdash; Khusus Server/cPanel)</label>
                                    <input id="int-cron-secret" type="password" readonly data-no-autofill="1" autocomplete="new-password" placeholder="Opsional (Portal sudah punya Auto-Scheduler Bawaan)" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                    <p class="text-[10px] text-slate-500 mt-1">Tanpa akses cPanel pun antrean Outbox &amp; pengingat &ge; 08:30 WIB berjalan otomatis di latar belakang portal. Untuk eksekusi 24/7 walau seluruh browser tutup, aktifkan trigger harian di Google Apps Script (<code>dailyFollowUpReminder0830</code> di <code>Code.gs</code>) atau minta pemegang cPanel memasang <code>php -q ~/public_html/marketing/cron.php --task=all</code>.</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold">Simpan Pengaturan Integrasi</button>
                                <button id="btn-test-reminders" type="button" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">Tes Kirim Pengingat Harian</button>
                            </div>
                        </form>

                        <!-- v9.0 Admin IT: Integrasi Google Search Console & GA4 Data API (Read-Only Service Account) -->
                        <form id="analytics-integrations-form" autocomplete="off" class="tkt-card rounded-2xl p-5 space-y-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-sky-700">Workspace 2 &bull; Unified Analytics</span>
                                    <h2 class="text-sm font-extrabold text-slate-950">Google Search Console &amp; GA4 Data API (Read-Only)</h2>
                                    <p class="text-xs text-slate-500">Pilih <strong>OAuth2 Read-Only</strong> (disarankan — kebal bug validasi Service Account GSC/GA4) atau JSON Service Account. Seluruh kredensial dienkripsi AES-256-GCM (<code>v2:</code>) dan tidak pernah dikirim ulang ke browser.</p>
                                </div>
                                <button id="btn-test-google-analytics" type="button" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-800">Tes Koneksi Google</button>
                            </div>
                            <div id="an-sa-status-badge" class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-700">Status: Menunggu koneksi OAuth2 Read-Only atau JSON Service Account (First-Party Conversion tetap aktif).</div>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="an-gsc-site-url" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">GSC Site URL</label>
                                    <input id="an-gsc-site-url" type="text" value="https://teknotama.com/" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono">
                                </div>
                                <div>
                                    <label for="an-ga4-main" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">GA4 Property ID Utama (Tekno Main)</label>
                                    <input id="an-ga4-main" type="text" value="565390864" placeholder="565390864" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono">
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label for="an-ga4-ov-game" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">GA4 Override TeknoGame (opsional)</label>
                                    <input id="an-ga4-ov-game" type="text" placeholder="Kosong = ikut Tekno Main" class="w-full px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono">
                                </div>
                                <div>
                                    <label for="an-ga4-ov-tools" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">GA4 Override TeknoTools (opsional)</label>
                                    <input id="an-ga4-ov-tools" type="text" placeholder="571573158" class="w-full px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono">
                                </div>
                                <div>
                                    <label for="an-ga4-ov-research" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">GA4 Override TeknoResearch (opsional)</label>
                                    <input id="an-ga4-ov-research" type="text" placeholder="Kosong = ikut Tekno Main" class="w-full px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono">
                                </div>
                                <div>
                                    <label for="an-ga4-ov-tax" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">GA4 Override TeknoTax AI (opsional)</label>
                                    <input id="an-ga4-ov-tax" type="text" placeholder="Kosong = ikut Tekno Main" class="w-full px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono">
                                </div>
                            </div>
                            <!-- Opsi Utama (Disarankan): Google OAuth2 Read-Only -->
                            <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-sky-900">Mode 1 (Disarankan): OAuth2 Read-Only</span>
                                    <span class="px-2 py-0.5 rounded-full bg-white border border-sky-200 text-[10px] font-bold text-sky-800">webmasters.readonly + analytics.readonly</span>
                                </div>
                                <div>
                                    <label for="an-oauth-redirect-uri" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Authorized Redirect URI (salin ke Google Cloud Console)</label>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input id="an-oauth-redirect-uri" type="text" readonly value="https://teknotama.com/marketing/api.php?action=google_oauth_callback" class="flex-1 min-w-0 px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-[11px] font-mono text-slate-700">
                                        <button id="btn-copy-oauth-uri" type="button" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-[11px] font-bold text-slate-800 flex-shrink-0">Salin URI</button>
                                    </div>
                                </div>
                                <div class="grid sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label for="an-oauth-client-id" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">OAuth 2.0 Client ID</label>
                                        <input id="an-oauth-client-id" type="text" autocomplete="off" placeholder="771851861119-xxxx.apps.googleusercontent.com" class="w-full px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-mono">
                                    </div>
                                    <div>
                                        <label for="an-oauth-client-secret" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">OAuth 2.0 Client Secret (kosongkan jika tetap)</label>
                                        <input id="an-oauth-client-secret" type="password" readonly data-no-autofill="1" autocomplete="new-password" placeholder="GOCSPX-..." class="w-full px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-mono">
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button id="btn-google-oauth-connect" type="button" class="px-3.5 py-2 rounded-xl bg-sky-700 hover:bg-sky-800 text-white text-xs font-bold">Hubungkan Akun Google (OAuth2)</button>
                                    <button id="btn-google-oauth-disconnect" type="button" class="hidden px-3 py-2 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-bold">Putus OAuth2</button>
                                </div>
                                <details class="text-[11px] text-slate-600 pt-1">
                                    <summary class="cursor-pointer font-bold text-slate-700">Input Manual Refresh Token (Opsional)</summary>
                                    <input id="an-oauth-refresh-token" type="password" readonly data-no-autofill="1" autocomplete="new-password" placeholder="1//0g..." class="w-full mt-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-mono">
                                </details>
                            </div>
                            <!-- Opsi Alternatif: Service Account JSON -->
                            <details class="rounded-xl bg-slate-50 border border-slate-200 p-2.5 text-[11px] text-slate-600">
                                <summary class="cursor-pointer font-bold text-slate-800">Mode 2 (Alternatif): JSON Google Cloud Service Account</summary>
                                <div class="mt-2">
                                    <label for="an-sa-json" class="block text-[10px] font-bold uppercase text-slate-700 mb-1">JSON Google Cloud Service Account (Kosongkan jika tetap)</label>
                                    <textarea id="an-sa-json" rows="3" readonly data-no-autofill="1" autocomplete="off" placeholder='{"type":"service_account","client_email":"...iam.gserviceaccount.com","private_key":"..."}' class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-[11px] font-mono"></textarea>
                                </div>
                            </details>
                            <details class="rounded-xl bg-slate-50 border border-slate-200 p-2.5 text-[11px] text-slate-600">
                                <summary class="cursor-pointer font-bold text-slate-800">Panduan 4 Langkah Setup OAuth2 Read-Only (Rp 0, Tanpa Undang Email)</summary>
                                <ol class="list-decimal ml-4 mt-1.5 space-y-1">
                                    <li>Di proyek <code>teknotama-analytics-hub</code>, pastikan <em>Google Search Console API</em> &amp; <em>Google Analytics Data API</em> aktif (sudah selesai).</li>
                                    <li>Buka <em>APIs &amp; Services &rarr; OAuth consent screen</em> &rarr; pilih <strong>External</strong> &rarr; tambahkan email Anda sebagai <strong>Test user</strong> (atau <em>Publish app</em> agar refresh token tidak kedaluwarsa 7 hari).</li>
                                    <li>Buka <em>Credentials &rarr; Create Credentials &rarr; OAuth client ID &rarr; Web application</em> &rarr; tempel <strong>Authorized Redirect URI</strong> di atas &rarr; salin <strong>Client ID</strong> &amp; <strong>Client Secret</strong>.</li>
                                    <li>Tempel Client ID &amp; Client Secret di form atas &rarr; klik <strong>Hubungkan Akun Google (OAuth2)</strong> &rarr; izinkan akses baca-saja &rarr; klik <strong>Tes Koneksi Google</strong> &amp; <strong>Tarik Data 28 Hari</strong>.</li>
                                </ol>
                            </details>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-xs font-bold">Simpan Integrasi Analitik</button>
                                <button id="btn-an-sync-initial" type="button" class="px-3.5 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-900 text-xs font-bold">Tarik Data 28 Hari</button>
                            </div>
                        </form>
                    </div>

                    <!-- Main Settings Column: Account Security, Team Management, Trash Bin, SOP & Admin Logs -->
                    <div id="settings-main-col" class="lg:col-span-6 min-w-0 space-y-6">
                        <!-- Account Profile, Optional Personal SMTP & Security (All Logged-In Users) -->
                        <div id="account-security-card" class="tkt-card rounded-2xl p-5 space-y-3">
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-950">Profil Pengirim, SMTP Pribadi &amp; Keamanan Akun</h2>
                                <p class="text-xs text-slate-500">Email &amp; No. WA dipakai sebagai identitas balasan penawaran (<code>Reply-To</code> &amp; draf WA), email pemulihan OTP, serta koneksi SMTP pribadi/kantor opsional.</p>
                            </div>
                            <form id="account-security-form" autocomplete="off" class="space-y-3">
                                <div class="grid sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label for="sec-email" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Email Akun / Balasan &amp; OTP</label>
                                        <input id="sec-email" type="email" readonly data-no-autofill="1" autocomplete="off" placeholder="nama@teknotama.com / gmail.com" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                    </div>
                                    <div>
                                        <label for="sec-phone-wa" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">No. WhatsApp Anda (Untuk Signature &amp; Draf)</label>
                                        <input id="sec-phone-wa" type="text" readonly data-no-autofill="1" autocomplete="off" placeholder="0812xxxxxxxx" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                    </div>
                                </div>
                                <div class="grid sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label for="sec-job-title" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Jabatan di Tanda Tangan Email</label>
                                        <input id="sec-job-title" type="text" placeholder="Marketing &amp; Business Development" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                    </div>
                                    <div>
                                        <label for="sec-signature" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Tanda Tangan Email Kustom (Opsional)</label>
                                        <textarea id="sec-signature" rows="2" placeholder="Kosongkan untuk format otomatis Nama, Jabatan, WA &amp; PT Teknotama" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs"></textarea>
                                    </div>
                                </div>

                                <details id="smtp-settings-group" class="rounded-xl border border-slate-200 bg-slate-50/80 p-3 space-y-2.5 group">
                                    <summary class="list-none cursor-pointer flex items-center justify-between gap-2 text-xs font-extrabold text-slate-800 select-none">
                                        <span>Pengiriman Email Akun Sendiri (Opsi Hibrida E3 &bull; Opsional)</span>
                                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 transition-transform group-open:rotate-180"></i>
                                    </summary>
                                    <div class="pt-2 space-y-2.5 text-xs">
                                        <div>
                                            <label for="sec-smtp-mode" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Mode Pengiriman Email Keluar</label>
                                            <select id="sec-smtp-mode" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold">
                                                <option value="system">Default Domain @teknotama.com (From: Nama Anda, Reply-To: Email Anda)</option>
                                                <option value="custom">Kirim Langsung via SMTP Akun Saya (Gmail App Password / Email cPanel @teknotama.com)</option>
                                            </select>
                                        </div>
                                        <div id="sec-smtp-custom-box" class="hidden space-y-2.5 pt-1">
                                            <div class="flex flex-wrap gap-1.5">
                                                <button type="button" id="btn-smtp-preset-gmail" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-[10px] font-bold text-slate-700">Preset Gmail (587 TLS)</button>
                                                <button type="button" id="btn-smtp-preset-cpanel" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-[10px] font-bold text-slate-700">Preset Email Kantor cPanel (465 SSL)</button>
                                            </div>
                                            <div class="grid sm:grid-cols-3 gap-2">
                                                <div class="sm:col-span-2">
                                                    <label for="sec-smtp-host" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Host SMTP</label>
                                                    <input id="sec-smtp-host" type="text" placeholder="smtp.gmail.com / mail.teknotama.com" class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs">
                                                </div>
                                                <div class="grid grid-cols-2 gap-1.5">
                                                    <div>
                                                        <label for="sec-smtp-port" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Port</label>
                                                        <select id="sec-smtp-port" class="w-full px-2 py-1.5 rounded-lg bg-white border border-slate-200 text-xs">
                                                            <option value="587">587</option>
                                                            <option value="465">465</option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label for="sec-smtp-enc" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">TLS/SSL</label>
                                                        <select id="sec-smtp-enc" class="w-full px-2 py-1.5 rounded-lg bg-white border border-slate-200 text-xs">
                                                            <option value="tls">TLS</option>
                                                            <option value="ssl">SSL</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="grid sm:grid-cols-2 gap-2">
                                                <div>
                                                    <label for="sec-smtp-user" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Email / Username SMTP</label>
                                                    <input id="sec-smtp-user" type="email" readonly data-no-autofill="1" autocomplete="off" placeholder="emailanda@gmail.com" class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs">
                                                </div>
                                                <div>
                                                    <label for="sec-smtp-pass" class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Password / Google App Password</label>
                                                    <input id="sec-smtp-pass" type="password" readonly data-no-autofill="1" autocomplete="new-password" placeholder="Kosongkan jika tetap" class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs">
                                                </div>
                                            </div>
                                            <p id="sec-smtp-status" class="text-[10px] text-slate-500">Password SMTP dienkripsi AES-256-GCM di server. Untuk Gmail, aktifkan 2FA dan buat 16-digit App Password.</p>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 pt-1">
                                            <button type="button" id="btn-account-smtp-test" class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-800 text-[11px] font-bold">Tes Kirim Email Sekarang</button>
                                        </div>
                                    </div>
                                </details>

                                <div class="grid sm:grid-cols-3 gap-2">
                                    <div>
                                        <label for="sec-cur-pass" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Password Saat Ini</label>
                                        <div class="relative">
                                            <input id="sec-cur-pass" type="password" readonly data-no-autofill="1" autocomplete="new-password" placeholder="Isi jika ganti pass" class="w-full pl-3 pr-12 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                            <button type="button" data-toggle-pw="sec-cur-pass" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-500 hover:text-[#d9141d]">Lihat</button>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="sec-new-pass" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Password Baru</label>
                                        <div class="relative">
                                            <input id="sec-new-pass" type="password" minlength="8" readonly data-no-autofill="1" autocomplete="new-password" placeholder="Min. 8 karakter" class="w-full pl-3 pr-12 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                            <button type="button" data-toggle-pw="sec-new-pass" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-500 hover:text-[#d9141d]">Lihat</button>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="sec-conf-pass" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Ulangi Password</label>
                                        <div class="relative">
                                            <input id="sec-conf-pass" type="password" minlength="8" readonly data-no-autofill="1" autocomplete="new-password" placeholder="Ulangi password baru" class="w-full pl-3 pr-12 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                            <button type="button" data-toggle-pw="sec-conf-pass" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-500 hover:text-[#d9141d]">Lihat</button>
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-xs font-bold">Simpan Keamanan Akun</button>
                            </form>
                        </div>

                        <!-- User Management (CEO / Admin IT) -->
                        <div id="users-management-card" class="tkt-card rounded-2xl p-5 space-y-4">
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-950">Manajemen Anggota &amp; Hak Akses Tim</h2>
                                <p class="text-xs text-slate-500">Tambah anggota, atur peran (Marketing, Ketua Marketing, CEO / Direksi), reset password, nonaktifkan, atau hapus akun tim langsung dari sini.</p>
                            </div>
                            <form id="user-add-form" autocomplete="off" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                <input id="new-user-name" type="text" required readonly data-no-autofill="1" autocomplete="off" placeholder="Nama Lengkap" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                <input id="new-user-username" type="text" required minlength="3" readonly data-no-autofill="1" autocomplete="off" placeholder="username" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                <input id="new-user-email" type="email" readonly data-no-autofill="1" autocomplete="off" placeholder="Email pemulihan (opsional)" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                <input id="new-user-password" type="password" required minlength="8" readonly data-no-autofill="1" autocomplete="new-password" placeholder="Pass min 8 char" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                <select id="new-user-role" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700">
                                    <option value="staff">Marketing</option>
                                    <option value="manager">Ketua Marketing</option>
                                    <option value="viewer">Pengamat / Analis</option>
                                    <option value="ceo">CEO / Direksi</option>
                                    <option value="admin" data-admin-only="1">Admin IT</option>
                                </select>
                                <button type="submit" class="px-3 py-2 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-xs font-bold">Tambah</button>
                                <div id="new-user-scopes-box" class="sm:col-span-2 lg:col-span-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                                    <span class="block text-[10px] font-bold uppercase text-slate-600">Label Akses Area / Subfolder (Kosong = otomatis sesuai peran)</span>
                                    <div class="flex flex-wrap gap-x-3 gap-y-1.5 text-[11px] text-slate-700">
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="checkbox" name="new_user_scopes" value="b2b_crm" checked class="rounded border-slate-300 text-[#d9141d]"> CRM B2B</label>
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="checkbox" name="new_user_scopes" value="company_profile" class="rounded border-slate-300 text-[#d9141d]"> Web Utama (/)</label>
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="checkbox" name="new_user_scopes" value="teknogame" class="rounded border-slate-300 text-[#d9141d]"> TeknoGame</label>
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="checkbox" name="new_user_scopes" value="teknotools" class="rounded border-slate-300 text-[#d9141d]"> TeknoTools</label>
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="checkbox" name="new_user_scopes" value="teknoresearch" class="rounded border-slate-300 text-[#d9141d]"> TeknoResearch</label>
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="checkbox" name="new_user_scopes" value="teknotaxai" class="rounded border-slate-300 text-[#d9141d]"> TeknoTax AI</label>
                                        <label class="inline-flex items-center gap-1 cursor-pointer font-bold"><input type="checkbox" name="new_user_scopes" value="*" class="rounded border-slate-300 text-[#d9141d]"> Semua Ekosistem (*)</label>
                                    </div>
                                </div>
                            </form>
                            <div id="users-list-box" class="space-y-2 text-xs"></div>
                        </div>

                        <!-- Kotak Sampah Shortcut Card (All Roles) -->
                        <div id="trash-shortcut-card" class="tkt-card rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-950">Kotak Sampah &amp; Pemulihan Data</h2>
                                <p class="text-xs text-slate-500">Lead/Site atau dokumen BAST yang terhapus tetap tersimpan sementara agar dapat dipulihkan jika salah hapus di lapangan.</p>
                            </div>
                            <button type="button" data-action="trash-open" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-800 text-xs font-bold flex items-center justify-center gap-1.5 flex-shrink-0">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                <span>Buka Kotak Sampah (<span id="settings-trash-count">0</span>)</span>
                            </button>
                        </div>

                        <!-- Panduan Singkat Tim -->
                        <div class="tkt-card rounded-2xl p-5 space-y-3 text-xs leading-relaxed text-slate-700">
                            <h2 class="text-sm font-extrabold text-slate-950">Panduan Singkat Penggunaan Portal</h2>
                            <ol class="list-decimal ml-4 space-y-1.5">
                                <li><strong>Cek Ringkasan Pagi:</strong> Buka <em>Ringkasan</em> untuk melihat jadwal follow-up hari ini, proyek yang menunggu BAST, dan update kunjungan terbaru tim.</li>
                                <li><strong>Catat Progres Lapangan:</strong> Di <em>Pipeline &amp; Site</em>, buka kartu proyek untuk menandai checklist, mencatat <em>Reason</em> kunjungan, dan mengunggah foto/PDF BAST.</li>
                                <li><strong>Salah Hapus di Lapangan?</strong> Buka <strong>Kotak Sampah</strong> untuk memulihkan Lead/Site atau dokumen yang terhapus. Hapus permanen hanya oleh Ketua Marketing, CEO, atau Admin IT.</li>
                                <li><strong>Laporan Rapat:</strong> Buka <em>Laporan Manajemen</em> untuk mengunduh Excel (CSV) atau mencetak Laporan PDF Bulanan/Tahunan untuk direksi.</li>
                            </ol>
                        </div>

                        <!-- System Logs (Admin IT Only) -->
                        <div id="system-logs-card" class="tkt-card rounded-2xl p-5 space-y-3">
                            <div class="flex items-center justify-between">
                                <h2 class="text-sm font-extrabold text-slate-950">Log Aktivitas &amp; Error Alerting (Admin IT)</h2>
                                <a href="./api.php?action=export_csv&module=logs" class="text-xs font-bold text-[#d9141d] hover:underline">Ekspor Logs CSV</a>
                            </div>
                            <div id="system-logs-list" class="max-h-60 overflow-y-auto tkt-scroll space-y-1.5 text-[11px]"></div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW 7: CARI TARGET KLIEN & PROSPECTOR B2B (2-MODE STICKY MASTER-DETAIL v8.0) -->
            <section id="view-research" class="portal-view hidden space-y-4 min-w-0">
                <!-- Segmented Intent Bar (Mode 1: Meja Kerja vs Mode 2: + Temukan Prospek Baru) -->
                <div id="research-mode-bar" class="flex flex-col md:flex-row md:items-center justify-between gap-2.5 min-w-0">
                    <div class="inline-flex flex-wrap items-center rounded-2xl bg-white border border-slate-200 p-1 shadow-sm gap-1 min-w-0">
                        <button id="btn-res-mode-desk" type="button" class="px-3.5 py-2 rounded-xl bg-[#090d16] text-white text-xs font-bold flex items-center gap-2 transition-colors">
                            <i data-lucide="briefcase" class="w-3.5 h-3.5 flex-shrink-0"></i>
                            <span>Meja Kerja Calon Klien</span>
                            <span id="res-tab-desk-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white/15 text-white">0</span>
                        </button>
                        <button id="btn-res-mode-discover" type="button" class="px-3.5 py-2 rounded-xl text-slate-700 hover:bg-slate-100 text-xs font-bold flex items-center gap-2 transition-colors">
                            <i data-lucide="compass" class="w-3.5 h-3.5 text-[#d9141d] flex-shrink-0"></i>
                            <span>+ Temukan Prospek Baru</span>
                            <span id="res-tab-signals-badge" class="hidden px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-200">+0 baru</span>
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button id="btn-open-ignored" type="button" data-action="ign-open" class="px-3 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold flex items-center gap-1.5 transition-colors">
                            <i data-lucide="eye-off" class="w-3.5 h-3.5 text-slate-500"></i>
                            <span>Diabaikan</span>
                            <span id="res-ignored-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-700">0</span>
                        </button>
                        <a href="./api.php?action=export_csv&module=research" class="px-3 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold flex items-center gap-1.5 transition-colors">
                            <i data-lucide="download" class="w-3.5 h-3.5 text-slate-500"></i>
                            <span>Ekspor CSV</span>
                        </a>
                    </div>
                </div>

                <!-- MODE 1: MEJA KERJA CALON KLIEN (STICKY MASTER-DETAIL 4:8, ZERO DEAD COLUMN) -->
                <div id="res-panel-desk" class="grid lg:grid-cols-12 gap-5 items-start min-w-0">
                    <!-- Left Sticky Queue (4 Cols) -->
                    <div id="res-queue-col" class="lg:col-span-4 lg:sticky lg:top-20 min-w-0 space-y-3">
                        <div class="tkt-card rounded-2xl p-4 space-y-3 min-w-0">
                            <div class="flex items-center justify-between gap-2 min-w-0">
                                <h2 class="text-sm font-extrabold text-slate-950 truncate">Antrean Calon Klien</h2>
                                <button type="button" data-action="res-goto-discover" class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-[#d9141d] text-white text-[11px] font-bold flex items-center gap-1 flex-shrink-0 transition-colors">
                                    <i data-lucide="plus" class="w-3 h-3"></i>
                                    <span>Cari Baru</span>
                                </button>
                            </div>
                            <input id="research-search" type="search" placeholder="Cari perusahaan, industri, website..." class="w-full min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]">
                            <div id="research-accounts-list" class="space-y-2 max-h-[54vh] lg:max-h-[58vh] overflow-y-auto tkt-scroll pr-0.5"></div>
                            <div id="res-low-stock-cta" class="hidden p-3.5 rounded-xl bg-slate-50 border border-dashed border-slate-300 space-y-2 text-xs">
                                <p id="res-low-stock-msg" class="text-slate-700 font-semibold leading-snug">Stok calon klien sedang tipis. Tambah target baru per sektor atau dari 10 sumber berita B2B.</p>
                                <button type="button" data-action="res-goto-discover" class="w-full py-2 px-3 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-900 text-[11px] font-bold transition-colors">+ Temukan Prospek Baru &rarr;</button>
                            </div>
                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                                <button type="button" data-action="ign-open" class="hover:text-slate-900 font-semibold underline">Daftar Diabaikan (<span id="res-ignored-footer-count">0</span>)</button>
                                <span id="res-queue-freshness-hint" class="text-[10px] text-slate-400 truncate max-w-[55%]"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Right Detail & Actionable Contacts Canvas (8 Cols) -->
                    <div class="lg:col-span-8 min-w-0 space-y-3">
                        <div id="res-mobile-back-bar" class="hidden lg:hidden">
                            <button type="button" data-action="res-scroll-queue" class="w-full py-2 px-3 rounded-xl bg-white border border-slate-200 text-slate-800 text-xs font-bold flex items-center justify-center gap-1.5 shadow-sm">
                                <span>&uarr; Kembali ke Antrean Klien (<span id="res-mobile-queue-count">0</span>)</span>
                            </button>
                        </div>
                        <div id="research-detail-card" class="tkt-card rounded-2xl p-4 sm:p-5 space-y-4 min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-1 border-b border-slate-100">
                                <h2 class="text-sm font-extrabold text-slate-950">Detail Perusahaan &amp; Kontak Siap Pakai</h2>
                                <span class="text-[10px] font-semibold text-slate-400">Pilih kontak lalu pindahkan ke Pipeline atau Outbox</span>
                            </div>
                            <div id="research-detail-body" class="text-xs text-slate-500 min-w-0">
                                Pilih perusahaan di Antrean Klien sebelah kiri, atau klik <strong>+ Temukan Prospek Baru</strong> untuk mencari perusahaan target.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- MODE 2: + TEMUKAN PROSPEK BARU (3 JALUR AKUISISI HULU) -->
                <div id="res-panel-discover" class="hidden space-y-4 min-w-0">
                    <!-- Sub-Tab Navigation -->
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <button id="btn-disc-tab-sector" type="button" class="px-3.5 py-2 rounded-xl bg-[#090d16] text-white text-xs font-bold flex items-center gap-1.5 transition-colors">
                            <i data-lucide="building-2" class="w-3.5 h-3.5"></i>
                            <span>Cari per Sektor &amp; Wilayah</span>
                        </button>
                        <button id="btn-disc-tab-signals" type="button" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold flex items-center gap-1.5 transition-colors">
                            <i data-lucide="newspaper" class="w-3.5 h-3.5"></i>
                            <span>Sinyal Berita (10 Sumber)</span>
                            <span id="disc-signals-count-pill" class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-700">0</span>
                        </button>
                        <button id="btn-disc-tab-manual" type="button" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold flex items-center gap-1.5 transition-colors">
                            <i data-lucide="file-plus-2" class="w-3.5 h-3.5"></i>
                            <span>Input Manual / Impor CSV</span>
                        </button>
                    </div>

                    <!-- JALUR 1: ACTIVE B2B PROSPECTOR PER SEKTOR & WILAYAH -->
                    <div id="res-disc-sector" class="space-y-4 min-w-0">
                        <form id="prospector-search-form" class="tkt-card rounded-2xl p-4 sm:p-5 space-y-4 min-w-0">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#d9141d]">Active B2B Prospector &bull; Preview 0 Token AI</span>
                                    <h3 class="text-sm font-extrabold text-slate-950 mt-0.5">Cari Daftar Perusahaan Berdasarkan Sektor &amp; Wilayah</h3>
                                    <p class="text-xs text-slate-500">Pilih sektor target &amp; area industri di bawah. Sistem menyaring direktori/portal berita dan menandai perusahaan yang sudah ada di Pipeline atau Diabaikan.</p>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <span class="block text-[11px] font-bold uppercase text-slate-700">1. Pilih Sektor Target</span>
                                <div id="prospector-sector-chips" class="flex flex-wrap gap-2"></div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="min-w-0">
                                    <label for="prospector-region" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">2. Wilayah Fokus</label>
                                    <select id="prospector-region" class="w-full min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:border-[#d9141d]"></select>
                                </div>
                                <div class="min-w-0">
                                    <label for="prospector-intent" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">3. Jenis Sinyal</label>
                                    <select id="prospector-intent" class="w-full min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:border-[#d9141d]"></select>
                                </div>
                                <div class="min-w-0">
                                    <label for="prospector-keyword" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Kata Kunci Tambahan <span class="font-normal text-slate-400">(opsional)</span></label>
                                    <input id="prospector-keyword" type="text" placeholder="Mis: cold storage, otomotif, ISO..." class="w-full min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]">
                                </div>
                            </div>

                            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-600 min-w-0">
                                    <span id="prospector-quota-meter" class="font-semibold">Kuota Pencarian Gratis: 0 / 1.000 bln ini &bull; Cache 24 jam aktif</span>
                                    <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 cursor-pointer select-none">
                                        <input id="prospector-force-refresh" type="checkbox" class="rounded border-slate-300 text-[#d9141d] focus:ring-[#d9141d]">
                                        <span>Paksa ambil data segar</span>
                                    </label>
                                </div>
                                <button id="btn-prospector-search" type="submit" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold shadow-md shadow-red-600/20 flex items-center justify-center gap-1.5 flex-shrink-0 transition-colors">
                                    <i data-lucide="search" class="w-4 h-4"></i>
                                    <span>Cari Daftar Perusahaan</span>
                                </button>
                            </div>
                        </form>

                        <!-- Prospector Preview Results -->
                        <div id="prospector-results-card" class="tkt-card rounded-2xl p-4 sm:p-5 space-y-3 min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <h4 id="prospector-results-title" class="text-sm font-extrabold text-slate-950">Hasil Preview Kandidat</h4>
                                    <p id="prospector-results-subtitle" class="text-[11px] text-slate-500">Pilih sektor &amp; wilayah di atas lalu klik <strong>Cari Daftar Perusahaan</strong>. Preview tidak memakan token AI.</p>
                                </div>
                                <div id="prospector-results-actions" class="hidden flex flex-wrap items-center gap-2">
                                    <button id="btn-prospector-import-top" type="button" class="px-3 py-1.5 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-[11px] font-bold transition-colors">+ Ambil 3 Teratas Baru</button>
                                </div>
                            </div>
                            <div id="prospector-results-list" class="space-y-2.5 text-xs">
                                <div class="p-5 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-center text-slate-500">
                                    Belum ada pencarian dijalankan pada sesi ini. Pilih sektor (misal <strong>Pabrik &amp; Manufaktur</strong> di <strong>Cikarang</strong>) lalu klik <strong>Cari Daftar Perusahaan</strong>.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- JALUR 2: SINYAL BERITA EKSPANSI (10 SUMBER RSS PARALEL) -->
                    <div id="res-disc-signals" class="hidden space-y-4 min-w-0">
                        <div class="tkt-card rounded-2xl p-4 sm:p-5 space-y-4 min-w-0">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-extrabold text-slate-950">Radar Berita Ekspansi Bisnis Indonesia</h3>
                                    <p id="rss-freshness-meta" class="text-[11px] text-slate-500 mt-0.5">Memuat status sumber berita...</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                                    <button id="btn-rss-auto-discover" type="button" class="px-3.5 py-2 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold shadow-sm flex items-center gap-1.5 transition-colors">
                                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                                        <span>Segarkan Berita Sekarang</span>
                                    </button>
                                    <button id="btn-rss-presets" type="button" class="px-3 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 text-xs font-bold transition-colors">Muat 10 Sumber B2B RI</button>
                                    <a href="./api.php?action=export_csv&module=signals" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">Ekspor CSV</a>
                                </div>
                            </div>

                            <!-- Signal Kind Filter Pills -->
                            <div id="rss-signal-filters" class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" data-sig-filter="company" class="px-3 py-1.5 rounded-xl bg-[#090d16] text-white text-[11px] font-bold transition-colors">Ada Nama Perusahaan (<span id="sig-count-company">0</span>)</button>
                                    <button type="button" data-sig-filter="all" class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 text-[11px] font-bold transition-colors">Semua Berita (<span id="sig-count-all">0</span>)</button>
                                    <button type="button" data-sig-filter="trend" class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 text-[11px] font-bold transition-colors">Info Tren Pasar (<span id="sig-count-trend">0</span>)</button>
                                </div>
                                <span class="text-[10px] text-slate-400">Auto-refresh 1x/hari setelah 07:00 WIB (hanya daftar berita, Meja Kerja tidak disentuh)</span>
                            </div>

                            <div id="market-signals-list" class="space-y-2.5 max-h-[58vh] overflow-y-auto tkt-scroll text-xs"></div>

                            <!-- Collapsible RSS Source Manager -->
                            <details id="rss-manage-details" class="pt-3 border-t border-slate-100 group">
                                <summary class="list-none cursor-pointer flex items-center justify-between text-xs font-bold text-slate-700 hover:text-slate-950 select-none">
                                    <span>Kelola Sumber Berita &amp; Google Alerts (<span id="rss-feeds-count-badge">0</span>)</span>
                                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 transition-transform group-open:rotate-180"></i>
                                </summary>
                                <div class="mt-3 space-y-3">
                                    <form id="rss-feed-form" class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                                        <span class="block text-[11px] font-bold text-slate-700">Tambah Feed RSS / Google Alerts Baru</span>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <input id="rss-label" type="text" placeholder="Label (mis: Google Alert Pabrik)" class="w-full min-w-0 px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                                            <input id="rss-url" type="url" required placeholder="https://www.google.co.id/alerts/feeds/..." class="w-full min-w-0 px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                                        </div>
                                        <div class="flex flex-col sm:flex-row gap-2">
                                            <input id="rss-keywords" type="text" placeholder="Kata kunci (pisah koma, opsional)" class="w-full min-w-0 sm:flex-1 px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-xs font-bold flex-shrink-0">+ Tambah Sumber</button>
                                        </div>
                                    </form>
                                    <div id="rss-feeds-list" class="space-y-1.5 text-xs"></div>
                                </div>
                            </details>
                        </div>
                    </div>

                    <!-- JALUR 3: INPUT MANUAL 1 PERUSAHAAN & IMPOR CSV MASSAL -->
                    <div id="res-disc-manual" class="hidden grid lg:grid-cols-12 gap-5 items-start min-w-0">
                        <form id="research-form" class="lg:col-span-7 tkt-card rounded-2xl p-4 sm:p-5 space-y-3.5 min-w-0">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#d9141d]">Input Manual 1 Target</span>
                                <h3 class="text-sm font-extrabold text-slate-950">Riset Website Perusahaan Target</h3>
                                <p class="text-xs text-slate-500">Masukkan nama &amp; website resmi perusahaan dari referensi lapangan/kartu nama. Sistem membaca halaman publik (aman SSRF), mengekstrak kontak resmi, &amp; menilai kecocokan layanan.</p>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div class="min-w-0">
                                    <label for="res-company" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Nama Perusahaan</label>
                                    <input id="res-company" type="text" placeholder="PT Mitra Logistik Nusantara" class="w-full min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]">
                                </div>
                                <div class="min-w-0">
                                    <label for="res-industry" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Sektor / Industri</label>
                                    <input id="res-industry" type="text" placeholder="Logistik / Manufaktur / Fit-Out" class="w-full min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]">
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div class="min-w-0">
                                    <label for="res-entity-level" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Tingkat Entitas Target</label>
                                    <select id="res-entity-level" class="w-full min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:border-[#d9141d]">
                                        <option value="subsidiary">Anak Perusahaan / Entitas Operasional / Site</option>
                                        <option value="holding">Induk / Holding / Kantor Pusat</option>
                                    </select>
                                </div>
                                <div class="min-w-0">
                                    <label for="res-url" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Website Resmi <span class="font-normal text-slate-400">(opsional)</span></label>
                                    <input id="res-url" type="text" placeholder="Kosongkan untuk auto-cari / https://..." class="w-full min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]">
                                </div>
                            </div>
                            <div>
                                <label for="res-notes" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Catatan / Info Tambahan (Opsional)</label>
                                <textarea id="res-notes" rows="2" placeholder="Misal: Buka gudang baru di Cikarang atau lowongan IT Support..." class="w-full min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]"></textarea>
                            </div>
                            <button id="btn-run-research" type="submit" class="w-full py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold shadow-md shadow-red-600/20 flex items-center justify-center gap-1.5">
                                <i data-lucide="search-check" class="w-4 h-4"></i>
                                <span>Riset Website &amp; Analisa AI</span>
                            </button>
                        </form>

                        <div class="lg:col-span-5 tkt-card rounded-2xl p-4 sm:p-5 space-y-3 min-w-0">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Impor Massal</span>
                                <h3 class="text-sm font-extrabold text-slate-950">Tempel Daftar Banyak Target (CSV)</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Cocok untuk daftar tenant kawasan industri atau direktori asosiasi (1 baris = <code>Nama Perusahaan, Website, Industri</code>).</p>
                            </div>
                            <textarea id="res-batch-text" rows="5" placeholder="PT Maju Jaya, https://majujaya.co.id, Logistik&#10;PT Karya Bangun, https://karyabangun.id, Fit-Out Interior" class="w-full min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono focus:outline-none focus:border-[#d9141d]"></textarea>
                            <button id="btn-research-batch" type="button" class="w-full py-2.5 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-xs font-bold transition-colors">
                                Masukkan ke Antrean Meja Kerja
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW 8: MARKETING FUNNEL ANALYTICS (TOFU -> MOFU -> BOFU) -->
            <section id="view-funnel" class="portal-view hidden space-y-6">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="tkt-card rounded-2xl p-4 sm:p-5">
                        <span class="text-[11px] font-bold uppercase text-slate-500">Lead &rarr; Qualified</span>
                        <div class="mt-2 text-2xl font-extrabold text-slate-950" id="funnel-rate-qualified">0%</div>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 sm:p-5">
                        <span class="text-[11px] font-bold uppercase text-slate-500">Lead &rarr; Site Survey</span>
                        <div class="mt-2 text-2xl font-extrabold text-[#d9141d]" id="funnel-rate-survey">0%</div>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 sm:p-5">
                        <span class="text-[11px] font-bold uppercase text-slate-500">Survey &rarr; Quotation</span>
                        <div class="mt-2 text-2xl font-extrabold text-slate-950" id="funnel-rate-quote">0%</div>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 sm:p-5">
                        <span class="text-[11px] font-bold uppercase text-slate-500">Win Rate (Lead &rarr; Won)</span>
                        <div class="mt-2 text-2xl font-extrabold text-emerald-600" id="funnel-rate-won">0%</div>
                    </div>
                </div>

                <div class="grid lg:grid-cols-12 gap-6 items-start">
                    <!-- Funnel Stages Bar Visualization -->
                    <div class="lg:col-span-7 min-w-0 tkt-card rounded-2xl p-5 space-y-4">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-950">Alur Konversi Klien (Prospek &rarr; Survey &rarr; Deal)</h2>
                            <p class="text-xs text-slate-500">Dihitung otomatis dari data Cari Target Klien, Kirim Email Prospek, dan Pipeline &amp; Site.</p>
                        </div>
                        <div id="funnel-stages-bars" class="space-y-3 text-xs"></div>

                        <div class="pt-3 border-t border-slate-100 grid sm:grid-cols-2 gap-4">
                            <div>
                                <h3 class="text-xs font-extrabold text-slate-900 mb-2">Leads Berdasarkan Sumber</h3>
                                <div id="funnel-source-breakdown" class="space-y-1.5 text-xs"></div>
                            </div>
                            <div>
                                <h3 class="text-xs font-extrabold text-slate-900 mb-2">Permintaan per Kategori Layanan</h3>
                                <div id="funnel-service-breakdown" class="space-y-1.5 text-xs"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Top-of-Funnel Traffic Input + AI Funnel Coach -->
                    <div class="lg:col-span-5 min-w-0 space-y-5">
                        <form id="funnel-traffic-form" class="tkt-card rounded-2xl p-5 space-y-3">
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-950">Catat Pengunjung Website (GA4)</h3>
                                <p class="text-xs text-slate-500">Masukkan ringkasan pengunjung dari Google Analytics agar rasio konversi Web &rarr; Prospek terhitung lengkap.</p>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Pengunjung Web</label>
                                    <input id="fn-web-visits" type="number" min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Pakai Kalkulator BOQ</label>
                                    <input id="fn-boq-uses" type="number" min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Label Periode</label>
                                <input id="fn-period" type="text" value="Bulan Berjalan" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            </div>
                            <button type="submit" class="w-full py-2 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-xs font-bold transition-colors">Simpan Data Pengunjung</button>
                        </form>

                        <div class="bg-[#090d16] text-white rounded-2xl p-5 space-y-3 border border-slate-800">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-widest text-red-400">AI Funnel Coach</span>
                                    <h3 class="text-sm font-extrabold">Diagnosa Bottleneck &amp; Strategi</h3>
                                </div>
                                <button id="btn-run-funnel-coach" type="button" class="px-3 py-1.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold">Analisa AI</button>
                            </div>
                            <div id="funnel-coach-output" class="ai-markdown ai-markdown-dark text-xs text-slate-200 leading-relaxed bg-slate-900/90 border border-slate-800 rounded-xl p-4">Klik "Analisa AI" untuk membaca bottleneck konversi funnel saat ini dan prioritas aksi minggu ini.</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ================================================================
                 WORKSPACE 2: SEO & ANALYTICS HUB (v9.0 — Phases 9A, 9B, 9C, 9D)
                 ================================================================ -->
            <!-- HUB VIEW 1: TRAFIK & KONVERSI -->
            <section id="view-hub_overview" class="portal-view hidden space-y-5 min-w-0">
                <div class="tkt-card rounded-2xl p-4 space-y-3 min-w-0">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 min-w-0">
                        <div id="hub-scope-pills" class="flex flex-wrap items-center gap-1.5 min-w-0"></div>
                        <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                            <select id="hub-range-select" class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-800">
                                <option value="7">7 Hari Terakhir</option>
                                <option value="28" selected>28 Hari Terakhir</option>
                                <option value="90">90 Hari Terakhir</option>
                            </select>
                            <button id="btn-hub-sync-now" type="button" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 text-xs font-bold inline-flex items-center gap-1.5">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                                <span>Segarkan Data</span>
                            </button>
                            <a id="btn-hub-export-csv" href="./api.php?action=export_csv&module=analytics_overview" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Ekspor CSV</a>
                            <button id="btn-hub-print" type="button" class="px-3 py-1.5 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-xs font-bold no-print">Cetak PDF</button>
                        </div>
                    </div>
                    <p id="hub-sync-meta" class="text-[11px] text-slate-500">Memuat status koneksi Google Search Console &amp; GA4...</p>

                    <!-- v10.0 TEKNOANALYTICSYSTEM (TAS) 3-MODE ENGINE SWITCHER + LIVE 5M PULSE -->
                    <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 min-w-0">
                        <div id="tas-engine-bar" class="flex flex-wrap items-center gap-1.5 min-w-0" role="tablist" aria-label="Mode Mesin Analitik">
                            <button type="button" data-tas-engine-mode="compare" class="px-3 py-1.5 rounded-xl bg-[#090d16] text-white text-[11px] font-bold transition-colors">Bandingkan TAS vs GA4</button>
                            <button type="button" data-tas-engine-mode="tas" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition-colors">TeknoAnalyticSystem (Mandiri)</button>
                            <button type="button" data-tas-engine-mode="classic" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition-colors">GA4 + GSC Klasik</button>
                        </div>
                        <button id="tas-live-pulse-pill" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-[11px] font-bold transition-colors max-w-full">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0"></span>
                            <span class="truncate"><strong id="tas-live-count">0</strong> Manusia Aktif (5 mnt)</span>
                        </button>
                    </div>
                    <div id="tas-live-pages-drawer" class="hidden p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1.5 min-w-0"></div>

                    <div id="hub-ops-reminders" class="hidden space-y-2 pt-1"></div>
                </div>

                <!-- v10.0 TEKNOANALYTICSYSTEM (TAS) SOVEREIGN METRICS & GA4 RECONCILIATION -->
                <div id="tas-sovereign-panel" class="space-y-4 min-w-0">
                    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 min-w-0">
                        <div class="tkt-card rounded-2xl p-4 min-w-0 border-l-4 border-l-emerald-500">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Manusia Asli (TAS)</span>
                            <span id="tas-kpi-uv" class="block text-xl font-extrabold text-slate-950 mt-1">0</span>
                            <span id="tas-sub-adblock" class="block text-[10px] font-bold text-emerald-700 mt-0.5 break-words">0% AdBlock terselamatkan</span>
                        </div>
                        <div class="tkt-card rounded-2xl p-4 min-w-0">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Perhatian Aktif (AAT)</span>
                            <span id="tas-kpi-aat" class="block text-xl font-extrabold text-sky-700 mt-1">0 dtk</span>
                            <span id="tas-sub-qei" class="block text-[10px] font-bold text-slate-600 mt-0.5 break-words">Skor QEI: 0/100</span>
                        </div>
                        <div class="tkt-card rounded-2xl p-4 min-w-0">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Konsumsi Mendalam</span>
                            <span id="tas-kpi-deep" class="block text-xl font-extrabold text-slate-950 mt-1">0%</span>
                            <span id="tas-sub-bounce" class="block text-[10px] font-semibold text-slate-500 mt-0.5 break-words">Skimmer 0% &bull; Bounce 0%</span>
                        </div>
                        <div class="tkt-card rounded-2xl p-4 min-w-0">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Kemurnian Trafik</span>
                            <span id="tas-kpi-purity" class="block text-xl font-extrabold text-emerald-700 mt-1">100%</span>
                            <span id="tas-sub-bots" class="block text-[10px] font-semibold text-slate-500 mt-0.5 break-words">0 Scraper &bull; 0 Bot AI</span>
                        </div>
                        <div class="tkt-card rounded-2xl p-4 min-w-0">
                            <span id="tas-kpi-northstar-lbl" class="text-[10px] font-bold uppercase text-slate-500 block break-words">KPI Utama Zona</span>
                            <span id="tas-kpi-northstar" class="block text-xl font-extrabold text-[#d9141d] mt-1">0</span>
                            <span id="tas-sub-northstar" class="block text-[10px] font-semibold text-slate-500 mt-0.5 break-words">Adaptif per subfolder</span>
                        </div>
                        <div class="tkt-card rounded-2xl p-4 min-w-0">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Kesehatan UX</span>
                            <span id="tas-kpi-ux" class="block text-xl font-extrabold text-slate-950 mt-1">100%</span>
                            <span id="tas-sub-friction" class="block text-[10px] font-semibold text-slate-500 mt-0.5 break-words">0 Rage &bull; 0 Dead-Click</span>
                        </div>
                    </div>

                    <div id="tas-compare-grid" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start min-w-0">
                        <div id="tas-reconcile-card" class="lg:col-span-7 tkt-card rounded-2xl p-4 sm:p-5 space-y-3 min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700">Audit Varians White-Box</span>
                                    <h3 class="text-sm font-extrabold text-slate-950">Rekonsiliasi TeknoAnalyticSystem vs Google Analytics 4</h3>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold">Cookieless &bull; UU PDP RI</span>
                            </div>
                            <p id="tas-reconcile-headline" class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-xl p-3 leading-relaxed break-words">Memuat perbandingan metrik TeknoAnalyticSystem vs GA4...</p>
                            <div class="overflow-x-auto max-w-full">
                                <table class="w-full text-xs text-left min-w-[540px]">
                                    <thead class="text-[10px] uppercase text-slate-500 border-b border-slate-200">
                                        <tr>
                                            <th class="py-2 pr-2">Metrik</th>
                                            <th class="py-2 px-2 text-right">TAS (1st-Party)</th>
                                            <th class="py-2 px-2 text-right">GA4</th>
                                            <th class="py-2 px-2 text-right">Selisih</th>
                                            <th class="py-2 pl-2">Penyebab Algoritma</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tas-reconcile-tbody" class="divide-y divide-slate-100"></tbody>
                                </table>
                            </div>
                        </div>

                        <div id="tas-ecosystem-card" class="lg:col-span-5 tkt-card rounded-2xl p-4 sm:p-5 space-y-3.5 min-w-0">
                            <div id="tas-halo-section" class="space-y-2 min-w-0">
                                <h3 class="text-sm font-extrabold text-slate-950">Sinergi Lintas-Subfolder (Efek Halo &amp; Atribusi AAT)</h3>
                                <div id="tas-halo-box" class="space-y-1.5 text-xs"></div>
                            </div>
                            <div class="pt-2 border-t border-slate-100 space-y-2 min-w-0">
                                <h3 class="text-xs font-extrabold uppercase text-slate-700">Radar Friksi UX &amp; Rayapan Bot AI/Search</h3>
                                <div id="tas-friction-bots-box" class="space-y-1.5 text-xs"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- v9.1 AUGMENTED ANALYTICS & DECISION INTELLIGENCE (2-LAYER + MANDATORY CROSS-CHECK) -->
                <div id="hub-di-panel" class="tkt-card rounded-2xl p-4 sm:p-5 space-y-4 min-w-0">
                    <div class="flex flex-wrap items-start justify-between gap-3 min-w-0">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#d9141d]">Analis &amp; Data Scientist Otomatis</span>
                                <span id="hub-di-health-badge" class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-800 text-[10px] font-bold">Skor: &mdash;/100</span>
                                <span id="hub-di-sample-badge" class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold">Memuat sampel...</span>
                            </div>
                            <h2 id="hub-di-headline" class="text-sm sm:text-base font-extrabold text-slate-950 leading-snug break-words">Menganalisis tren, anomali, dan konversi produk lintas subfolder...</h2>
                        </div>
                        <button id="btn-hub-ai-brief" type="button" class="px-3 py-1.5 rounded-xl bg-[#090d16] hover:bg-slate-800 text-white text-xs font-bold flex-shrink-0 no-print">Ringkas Bahasa Rapat AI</button>
                    </div>

                    <div id="hub-di-ai-brief-box" class="hidden p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 space-y-1.5 min-w-0"></div>

                    <!-- Layer 1: Bahasa Bisnis Eksekutif (3 Kolom) -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 min-w-0">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 min-w-0">
                            <h3 class="text-[11px] font-extrabold uppercase text-slate-700">1. Mengapa Angka Berubah?</h3>
                            <div id="hub-di-rootcause-box" class="text-xs text-slate-700 space-y-1.5 break-words"></div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 min-w-0">
                            <h3 class="text-[11px] font-extrabold uppercase text-slate-700">2. Radar Anomali &amp; Konten Layu</h3>
                            <div id="hub-di-anomaly-box" class="text-xs text-slate-700 space-y-1.5 break-words"></div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 min-w-0">
                            <h3 class="text-[11px] font-extrabold uppercase text-slate-700">3. Aksi Prioritas Minggu Ini</h3>
                            <div id="hub-di-actions-box" class="text-xs text-slate-700 space-y-2 break-words"></div>
                        </div>
                    </div>

                    <!-- Mandatory Non-Dismissible Cross-Check Governance Disclaimer (UI + PDF Print) -->
                    <div id="hub-di-disclaimer" role="note" class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-[11px] text-amber-950 leading-relaxed break-words">
                        <strong>Catatan Tata Kelola &amp; Wajib Cross-Check:</strong> <span id="hub-di-disclaimer-text">Kesimpulan otomatis, deteksi anomali, kuadran konversi, dan proyeksi 14 hari dihitung secara statistik dari data GSC (jeda finalisasi Google ~48 jam), GA4 (terpengaruh AdBlocker browser), serta agregat database internal. Data Analyst / PIC terkait wajib melakukan cross-check (verifikasi silang) terhadap tabel bukti hitungan mentah dan konteks operasional lapangan sebelum mengambil keputusan strategis, kampanye, atau anggaran.</span>
                    </div>

                    <!-- Layer 2: Meja Kerja Analis ("Show Your Work") -->
                    <details id="hub-analyst-workbench" class="rounded-xl border border-slate-200 bg-white overflow-hidden min-w-0">
                        <summary class="px-3.5 py-2.5 bg-slate-100/80 hover:bg-slate-100 cursor-pointer flex flex-wrap items-center justify-between gap-2 text-xs font-extrabold text-slate-900 select-none">
                            <span>Buka Meja Kerja Analis &amp; Bukti Hitungan Statistik Lengkap (Rumus, Sampel, &amp; Tabel Mentah)</span>
                            <a id="btn-hub-export-workbench" href="./api.php?action=analytics_export_workbench" class="px-2.5 py-1 rounded-lg bg-white hover:bg-slate-50 border border-slate-300 text-[10px] font-bold text-slate-800 no-print">Ekspor Bukti Hitungan (CSV)</a>
                        </summary>
                        <div id="hub-di-workbench-body" class="p-3.5 sm:p-4 space-y-4 text-xs text-slate-700 min-w-0">
                            <p class="text-slate-400">Memuat tabel bukti hitungan matematis...</p>
                        </div>
                    </details>
                </div>

                <!-- 6 Baseline GSC & GA4 KPI Cards -->
                <div id="hub-baseline-kpi-strip" class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3">
                    <div class="tkt-card rounded-2xl p-4 min-w-0">
                        <span class="text-[10px] font-bold uppercase text-slate-500 block">Tayangan Google</span>
                        <span id="hub-kpi-imp" class="block text-xl font-extrabold text-slate-950 mt-1">0</span>
                        <span id="hub-delta-imp" class="text-[10px] font-bold text-slate-400">&mdash;</span>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 min-w-0">
                        <span class="text-[10px] font-bold uppercase text-slate-500 block">Klik Organik</span>
                        <span id="hub-kpi-clk" class="block text-xl font-extrabold text-[#d9141d] mt-1">0</span>
                        <span id="hub-delta-clk" class="text-[10px] font-bold text-slate-400">&mdash;</span>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 min-w-0">
                        <span class="text-[10px] font-bold uppercase text-slate-500 block">CTR &amp; Posisi</span>
                        <span id="hub-kpi-ctr" class="block text-xl font-extrabold text-slate-950 mt-1">0%</span>
                        <span id="hub-delta-pos" class="text-[10px] font-bold text-slate-400">Pos &mdash;</span>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 min-w-0">
                        <span class="text-[10px] font-bold uppercase text-slate-500 block">Pengunjung Aktif</span>
                        <span id="hub-kpi-users" class="block text-xl font-extrabold text-sky-700 mt-1">0</span>
                        <span id="hub-delta-users" class="text-[10px] font-bold text-slate-400">&mdash;</span>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 min-w-0">
                        <span class="text-[10px] font-bold uppercase text-slate-500 block">Engagement Rate</span>
                        <span id="hub-kpi-eng" class="block text-xl font-extrabold text-slate-950 mt-1">0%</span>
                        <span id="hub-delta-eng" class="text-[10px] font-bold text-slate-400">&mdash;</span>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 min-w-0">
                        <span class="text-[10px] font-bold uppercase text-slate-500 block">Konversi 1st-Party</span>
                        <span id="hub-kpi-conv" class="block text-xl font-extrabold text-emerald-600 mt-1">0</span>
                        <span id="hub-delta-conv" class="text-[10px] font-bold text-slate-400">&mdash;</span>
                    </div>
                </div>

                <!-- Pure Local SVG Dual-Line Chart + SEO Annotation Pins -->
                <div class="tkt-card rounded-2xl p-4 sm:p-5 space-y-3 min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 id="hub-chart-title" class="text-sm font-extrabold text-slate-950">Tren Klik Organik &amp; Pengunjung Aktif</h2>
                            <p class="text-[11px] text-slate-500">Garis putus-putus vertikal menandai tanggal perubahan SEO yang diterbitkan dari CMS (bebas CDN, patuh CSP ketat).</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-[11px] font-bold">
                            <span class="inline-flex items-center gap-1.5 text-[#d9141d]"><span class="w-2.5 h-2.5 rounded-full bg-[#d9141d]"></span><span id="hub-chart-leg-red">Klik Organik (GSC)</span></span>
                            <span class="inline-flex items-center gap-1.5 text-sky-700"><span class="w-2.5 h-2.5 rounded-full bg-sky-600"></span><span id="hub-chart-leg-blue">Pengunjung Aktif (GA4)</span></span>
                            <span class="inline-flex items-center gap-1.5 text-slate-600"><span class="w-3 h-0.5 border-t-2 border-dashed border-sky-600"></span>Proyeksi 14 Hari (Pita 80%)</span>
                            <span class="inline-flex items-center gap-1.5 text-rose-700"><span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span>Anomali</span>
                            <span class="inline-flex items-center gap-1.5 text-amber-700"><span class="w-2.5 h-2.5 rounded-sm bg-amber-400"></span>Perubahan SEO</span>
                        </div>
                    </div>
                    <div id="hub-trend-chart" class="w-full min-w-0"></div>
                    <p id="hub-forecast-meta" class="text-[11px] text-slate-500"></p>
                </div>

                <!-- v9.1 4-Quadrant Product & Funnel Friction Matrix -->
                <div id="hub-quadrant-panel" class="tkt-card rounded-2xl p-4 sm:p-5 space-y-3 min-w-0">
                    <div class="flex flex-wrap items-start justify-between gap-2 min-w-0">
                        <div class="min-w-0">
                            <h3 class="text-sm font-extrabold text-slate-950">Matriks 4 Kuadran: Trafik vs Nilai Bisnis Nyata</h3>
                            <p id="hub-quadrant-meta" class="text-[11px] text-slate-500">Memisahkan dengan tegas label <strong>[Konversi DB Riil]</strong> dan <strong>[Proksi Engagement GA4]</strong>.</p>
                        </div>
                        <div id="hub-quadrant-tabs" class="flex flex-wrap gap-1.5">
                            <button type="button" data-di-quadrant="hidden_gems" class="px-2.5 py-1 rounded-full bg-[#090d16] text-white text-[10px] font-bold">Permata Tersembunyi (<span id="q-cnt-hidden_gems">0</span>)</button>
                            <button type="button" data-di-quadrant="stars" class="px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold">Bintang Utama (<span id="q-cnt-stars">0</span>)</button>
                            <button type="button" data-di-quadrant="leaky_bucket" class="px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold">Bocor / Friksi UX (<span id="q-cnt-leaky_bucket">0</span>)</button>
                            <button type="button" data-di-quadrant="dormant" class="px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold">Halaman Pasif (<span id="q-cnt-dormant">0</span>)</button>
                        </div>
                    </div>
                    <div class="overflow-x-auto max-w-full">
                        <table class="w-full text-xs text-left min-w-[600px]">
                            <thead class="text-[10px] uppercase text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="py-2 pr-2">Halaman &amp; Subfolder</th>
                                    <th class="py-2 px-2 text-right">Pengunjung</th>
                                    <th class="py-2 px-2 text-right">Aksi DB</th>
                                    <th class="py-2 px-2 text-right">Skor Aksi</th>
                                    <th class="py-2 px-2">Sumber Aksi</th>
                                    <th class="py-2 pl-2 text-right">Langkah</th>
                                </tr>
                            </thead>
                            <tbody id="hub-quadrant-body" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Subfolder Breakdown + Full Funnel + Channels/Devices -->
                <div class="grid lg:grid-cols-12 gap-4 items-start min-w-0">
                    <div class="lg:col-span-7 tkt-card rounded-2xl p-4 sm:p-5 space-y-3 min-w-0">
                        <h3 class="text-sm font-extrabold text-slate-950">Perbandingan Performa Subfolder</h3>
                        <div class="overflow-x-auto max-w-full">
                            <table class="w-full text-xs text-left min-w-[520px]">
                                <thead class="text-[10px] uppercase text-slate-500 border-b border-slate-200">
                                    <tr>
                                        <th class="py-2 pr-3">Properti</th>
                                        <th class="py-2 px-2 text-right">Impresi</th>
                                        <th class="py-2 px-2 text-right">Klik</th>
                                        <th class="py-2 px-2 text-right">CTR</th>
                                        <th class="py-2 px-2 text-right">Pos</th>
                                        <th class="py-2 px-2 text-right">Users TAS</th>
                                        <th class="py-2 px-2 text-right">Users GA4</th>
                                        <th class="py-2 pl-2 text-right">Konversi</th>
                                    </tr>
                                </thead>
                                <tbody id="hub-property-table" class="divide-y divide-slate-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="lg:col-span-5 tkt-card rounded-2xl p-4 sm:p-5 space-y-3 min-w-0">
                        <h3 class="text-sm font-extrabold text-slate-950">Corong Lengkap (Pra-Klik &rarr; Konversi)</h3>
                        <div id="hub-funnel-box" class="space-y-2.5 text-xs"></div>
                    </div>
                </div>

                <div class="grid md:grid-cols-3 gap-4 min-w-0">
                    <div class="tkt-card rounded-2xl p-4 space-y-2.5 min-w-0">
                        <h3 class="text-xs font-extrabold uppercase text-slate-700">Sumber Akuisisi &amp; Referral</h3>
                        <div id="hub-channels-box" class="space-y-1.5 text-xs"></div>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 space-y-2.5 min-w-0">
                        <h3 class="text-xs font-extrabold uppercase text-slate-700">Perangkat Pengunjung</h3>
                        <div id="hub-devices-box" class="space-y-1.5 text-xs"></div>
                    </div>
                    <div class="tkt-card rounded-2xl p-4 space-y-2.5 min-w-0">
                        <h3 class="text-xs font-extrabold uppercase text-slate-700">Konversi Internal (Kebal AdBlock)</h3>
                        <div id="hub-conversions-box" class="space-y-1.5 text-xs"></div>
                    </div>
                </div>
            </section>

            <!-- HUB VIEW 2: KATA KUNCI & HALAMAN -->
            <section id="view-hub_keywords" class="portal-view hidden space-y-4 min-w-0">
                <div class="tkt-card rounded-2xl p-4 space-y-3 min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1">
                            <button id="btn-kw-tab-queries" type="button" class="px-3 py-1.5 rounded-lg bg-[#090d16] text-white text-xs font-bold">Kata Kunci Google</button>
                            <button id="btn-kw-tab-pages" type="button" class="px-3 py-1.5 rounded-lg text-slate-700 text-xs font-bold">Halaman Terpopuler</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <input id="hub-kw-search" type="search" placeholder="Cari kata kunci / path..." class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs w-full sm:w-56">
                            <a id="btn-kw-export-csv" href="./api.php?action=export_csv&module=analytics_keywords" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Ekspor CSV</a>
                        </div>
                    </div>
                    <div id="hub-kw-filter-chips" class="flex flex-wrap gap-1.5">
                        <button type="button" data-kw-filter="all" class="px-3 py-1 rounded-full bg-[#090d16] text-white text-[11px] font-bold">Semua</button>
                        <button type="button" data-kw-filter="striking_distance" class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-bold">Peluang Naik (Pos 4–20)</button>
                        <button type="button" data-kw-filter="low_ctr" class="px-3 py-1 rounded-full bg-red-50 border border-red-200 text-red-700 text-[11px] font-bold">CTR Rendah</button>
                        <button type="button" data-kw-filter="rising" class="px-3 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-900 text-[11px] font-bold">Naik Daun (Rising)</button>
                        <button type="button" data-kw-filter="cannibalized" class="px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-800 text-[11px] font-bold">Indikasi Bentrok</button>
                    </div>
                </div>
                <div class="tkt-card rounded-2xl p-4 min-w-0">
                    <div class="overflow-x-auto max-w-full">
                        <table class="w-full text-xs text-left min-w-[640px]">
                            <thead id="hub-kw-thead" class="text-[10px] uppercase text-slate-500 border-b border-slate-200"></thead>
                            <tbody id="hub-kw-tbody" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- HUB VIEW 3: KELOLA TAG SEO & BANNER HARI RAYA (STICKY MASTER-DETAIL 4:8) -->
            <section id="view-hub_seo_cms" class="portal-view hidden space-y-4 min-w-0">
                <div class="tkt-card rounded-2xl p-3 flex flex-wrap items-center justify-between gap-2 min-w-0">
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1">
                        <button id="btn-seo-subtab-tags" type="button" class="px-3 py-1.5 rounded-lg bg-[#090d16] text-white text-xs font-bold">Tag SEO Halaman</button>
                        <button id="btn-seo-subtab-banners" type="button" class="px-3 py-1.5 rounded-lg text-slate-700 text-xs font-bold">Banner Hari Raya &amp; Promo</button>
                    </div>
                    <span class="text-[11px] text-slate-500">Atur metadata SEO atau banner musiman lintas subfolder tanpa mengedit kode.</span>
                </div>

                <div id="seo-panel-tags" class="space-y-4 min-w-0">
                <div class="tkt-card rounded-2xl p-3.5 flex flex-wrap items-center justify-between gap-2 min-w-0">
                    <div id="seo-scope-pills" class="flex flex-wrap items-center gap-1.5 min-w-0"></div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button id="btn-seo-rescan" type="button" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 text-xs font-bold">Pindai Sitemap</button>
                        <button id="btn-seo-export-patch" type="button" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Unduh Patch Git</button>
                    </div>
                </div>

                <div class="grid lg:grid-cols-12 gap-5 items-start min-w-0">
                    <div id="seo-list-col" class="lg:col-span-4 lg:sticky lg:top-20 min-w-0">
                        <div class="tkt-card rounded-2xl p-4 space-y-3 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-sm font-extrabold text-slate-950 truncate">Daftar Halaman</h2>
                                <span id="seo-page-count-badge" class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">0</span>
                            </div>
                            <input id="seo-page-search" type="search" placeholder="Cari path atau judul..." class="w-full min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <div id="seo-pages-list" class="space-y-1.5 max-h-[58vh] overflow-y-auto tkt-scroll pr-0.5"></div>
                        </div>
                    </div>

                    <div id="seo-editor-col" class="lg:col-span-8 min-w-0 space-y-4">
                        <div id="seo-mobile-back-bar" class="hidden lg:hidden">
                            <button type="button" id="btn-seo-scroll-list" class="w-full py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-800">&uarr; Kembali ke Daftar Halaman</button>
                        </div>

                        <div id="seo-editor-card" class="tkt-card rounded-2xl p-4 sm:p-5 space-y-4 min-w-0">
                            <div id="seo-editor-empty" class="py-10 text-center text-xs text-slate-500">Pilih halaman di sebelah kiri untuk mengoptimalkan judul, deskripsi meta, gambar OG, atau FAQ Schema.</div>
                            <form id="seo-editor-form" class="hidden space-y-4 min-w-0">
                                <input id="seo-ed-page-key" type="hidden">
                                <div class="flex flex-wrap items-start justify-between gap-2 pb-3 border-b border-slate-100">
                                    <div class="min-w-0">
                                        <span id="seo-ed-mode-badge" class="inline-block px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-800 text-[10px] font-bold uppercase mb-1">PHP Hook</span>
                                        <h3 id="seo-ed-path" class="text-sm font-extrabold font-mono text-slate-950 break-all">/</h3>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span id="seo-ed-h1-badge" class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-bold">Selaras H1: &mdash;</span>
                                    </div>
                                </div>

                                <!-- Live Google SERP Pixel Preview -->
                                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2 min-w-0">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-[10px] font-bold uppercase text-slate-600">Pratinjau Google SERP (Real-Time)</span>
                                        <div class="inline-flex rounded-lg bg-white border border-slate-200 p-0.5 text-[10px] font-bold">
                                            <button type="button" id="btn-serp-desktop" class="px-2 py-0.5 rounded bg-slate-900 text-white">Desktop</button>
                                            <button type="button" id="btn-serp-mobile" class="px-2 py-0.5 rounded text-slate-600">Mobile</button>
                                        </div>
                                    </div>
                                    <div id="seo-serp-preview-box" class="p-3 rounded-xl bg-white border border-slate-200 space-y-0.5 max-w-[600px]">
                                        <p class="text-[11px] text-emerald-800 truncate font-mono" id="serp-prev-url">https://teknotama.com/</p>
                                        <p class="text-base font-semibold text-blue-700 leading-snug break-words" id="serp-prev-title">Judul Halaman</p>
                                        <p class="text-xs text-slate-600 leading-relaxed break-words" id="serp-prev-desc">Deskripsi halaman akan tampil di sini...</p>
                                    </div>
                                    <div class="text-[11px] text-slate-600 flex flex-wrap gap-x-4 gap-y-1">
                                        <span><strong>H1 Aktual:</strong> <span id="seo-ed-h1-text" class="italic">&mdash;</span></span>
                                        <span class="text-emerald-700 font-semibold">&#128274; GTM, Verifikasi GSC, Canonical, AdSense &amp; Scholar Terkunci Sistem</span>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <div>
                                        <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                                            <label for="seo-ed-title" class="text-[11px] font-bold uppercase text-slate-700">Judul SEO (&lt;title&gt;)</label>
                                            <span id="seo-title-meter" class="text-[10px] font-mono text-slate-500">0 char &bull; 0/580px</span>
                                        </div>
                                        <input id="seo-ed-title" type="text" maxlength="90" placeholder="Judul menarik selaras H1 (50–60 karakter)..." class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]">
                                        <p class="text-[10px] text-slate-400 mt-0.5">Mendukung variabel otomatis aman: <code>{{year}}</code>, <code>{{tools_count}}</code>, <code>{{games_count}}</code>. Tanpa tag HTML.</p>
                                    </div>
                                    <div id="seo-ed-title-en-wrap" class="hidden">
                                        <label for="seo-ed-title-en" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Judul Bahasa Inggris (i18n-title-en)</label>
                                        <input id="seo-ed-title-en" type="text" maxlength="90" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                    </div>
                                    <div>
                                        <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                                            <label for="seo-ed-desc" class="text-[11px] font-bold uppercase text-slate-700">Deskripsi Meta (&lt;meta description&gt;)</label>
                                            <span id="seo-desc-meter" class="text-[10px] font-mono text-slate-500">0 char &bull; 0/920px</span>
                                        </div>
                                        <textarea id="seo-ed-desc" rows="2" maxlength="200" placeholder="Ringkasan yang mendorong klik dari hasil Google (120–158 karakter)..." class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-[#d9141d]"></textarea>
                                    </div>
                                    <div class="grid sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="seo-ed-og" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Gambar OG (khusus teknotama.com)</label>
                                            <input id="seo-ed-og" type="text" placeholder="https://teknotama.com/..." class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono">
                                        </div>
                                        <div>
                                            <label for="seo-ed-focus" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Kata Kunci Fokus (Pantau GSC)</label>
                                            <input id="seo-ed-focus" type="text" placeholder="Mis: jasa instalasi fiber optic jakarta" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                    </div>
                                    <div class="grid sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="seo-ed-robots" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Direktif Indeksasi (Robots)</label>
                                            <select id="seo-ed-robots" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold">
                                                <option value="">Default Sistem (index, follow)</option>
                                                <option value="index, follow">index, follow</option>
                                                <option value="noindex, follow">noindex, follow (Terkunci pada Money Page)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="seo-ed-note" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Alasan / Hipotesis Perubahan</label>
                                            <input id="seo-ed-note" type="text" placeholder="Mis: Tambah kata kunci CTR posisi 7" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                    </div>
                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                                        <div class="flex items-center justify-between">
                                            <span class="text-[11px] font-bold uppercase text-slate-700">FAQPage Schema Terstruktur (Opsional)</span>
                                            <button id="btn-seo-add-faq" type="button" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[10px] font-bold text-slate-800">+ Tambah Tanya-Jawab</button>
                                        </div>
                                        <div id="seo-faq-items-box" class="space-y-2"></div>
                                    </div>
                                    <div id="seo-ed-warnings" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 space-y-1"></div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                                    <button id="btn-seo-save-draft" type="button" class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 text-xs font-bold">Simpan Draf</button>
                                    <button id="btn-seo-publish" type="submit" class="px-5 py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold shadow-sm">Terbitkan Perubahan SEO</button>
                                </div>
                            </form>
                        </div>

                        <!-- Revision History & 1-Click Rollback -->
                        <div class="tkt-card rounded-2xl p-4 space-y-2.5 min-w-0">
                            <h3 class="text-xs font-extrabold uppercase text-slate-700">Riwayat Revisi &amp; Rollback 1-Klik</h3>
                            <div id="seo-revisions-list" class="space-y-2 text-xs text-slate-500">Pilih halaman untuk melihat riwayat perubahan SEO.</div>
                        </div>
                    </div>
                </div>
                </div>

                <!-- SUB-TAB 2: KELOLA BANNER HARI RAYA & PROMO (v9.2) -->
                <div id="seo-panel-banners" class="hidden space-y-4 min-w-0">
                    <div class="grid lg:grid-cols-12 gap-5 items-start min-w-0">
                        <div class="lg:col-span-4 lg:sticky lg:top-20 min-w-0">
                            <div class="tkt-card rounded-2xl p-4 space-y-3 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="text-sm font-extrabold text-slate-950 truncate">Daftar Banner</h2>
                                    <button id="btn-banner-new" type="button" class="px-2.5 py-1 rounded-lg bg-[#090d16] hover:bg-slate-800 text-white text-[10px] font-bold flex-shrink-0">+ Baru</button>
                                </div>
                                <p class="text-[11px] text-slate-500">Setiap perubahan tersimpan langsung ke manifest publik <code>/assets/banners/active_banners.json</code> (hanya untuk subfolder sesuai label izin Anda).</p>
                                <div id="banner-list-box" class="space-y-2 max-h-[55vh] overflow-y-auto tkt-scroll pr-0.5 text-xs"></div>
                            </div>
                        </div>

                        <div class="lg:col-span-8 min-w-0 space-y-4">
                            <div class="tkt-card rounded-2xl p-4 sm:p-5 space-y-4 min-w-0">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                                    <h3 id="banner-form-heading" class="text-sm font-extrabold text-slate-950">Editor Banner Hari Raya &amp; Promo</h3>
                                    <span id="banner-perm-badge" class="hidden px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-900 text-[10px] font-bold">Mode Baca Saja</span>
                                </div>

                                <!-- Live Visual Preview -->
                                <div class="space-y-2 min-w-0">
                                    <span class="block text-[10px] font-bold uppercase text-slate-500">Pratinjau Langsung (Pita Atas &amp; Kartu Beranda)</span>
                                    <div id="banner-preview-ribbon" class="w-full rounded-xl px-3 py-2 text-white text-[11px] font-semibold text-center border break-words" style="background:linear-gradient(90deg,#1b0b36 0%,#3b1469 50%,#7c183c 100%);border-color:rgba(251,191,36,0.42);">
                                        Pratinjau Pita Pengumuman
                                    </div>
                                    <div id="banner-preview-card" class="relative overflow-hidden rounded-2xl text-white border border-amber-400/40 min-h-[140px]" style="background:linear-gradient(115deg,#180930 0%,#2a0f4d 58%,#4d1344 100%);">
                                        <img id="banner-prev-img" src="/assets/banners/natal-2026-teknotama.webp" alt="" class="absolute inset-0 w-full h-full object-cover object-right pointer-events-none">
                                        <div id="banner-prev-ov" class="absolute inset-0 pointer-events-none" style="background:linear-gradient(90deg,rgba(20,7,42,0.94) 0%,rgba(28,10,56,0.82) 48%,rgba(28,10,56,0.22) 100%);"></div>
                                        <div class="relative z-10 p-4 space-y-1.5 max-w-lg">
                                            <span id="banner-prev-badge" class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border border-amber-300/50 bg-amber-400/20 text-amber-200">PT Teknotama Prakarsa Mulia</span>
                                            <h4 id="banner-prev-title" class="text-base sm:text-lg font-extrabold leading-snug break-words">Judul Banner</h4>
                                            <p id="banner-prev-msg" class="text-[11px] text-slate-100/90 leading-relaxed break-words">Pesan ucapan tampil di sini...</p>
                                            <span id="banner-prev-cta" class="hidden inline-block mt-1 px-3 py-1 rounded-full bg-[#d9141d] text-white text-[10px] font-bold"></span>
                                        </div>
                                    </div>
                                </div>

                                <form id="banner-editor-form" class="space-y-3 min-w-0">
                                    <input id="bn-id" type="hidden" value="">
                                    <div class="flex flex-wrap gap-3 text-xs font-semibold text-slate-800 bg-slate-50 border border-slate-200 rounded-xl p-3">
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer"><input id="bn-enabled" type="checkbox" checked> <span>Aktifkan Banner</span></label>
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer"><input id="bn-show-ribbon" type="checkbox" checked> <span>Pita Atas</span></label>
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer"><input id="bn-show-card" type="checkbox" checked> <span>Kartu Beranda</span></label>
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer"><input id="bn-dismissible" type="checkbox" checked> <span>Boleh Ditutup (&times;)</span></label>
                                    </div>

                                    <div class="space-y-1">
                                        <span class="block text-[11px] font-bold uppercase text-slate-700">Target Subfolder (Sesuai Izin Anda) *</span>
                                        <div id="bn-targets-box" class="flex flex-wrap gap-2 text-xs"></div>
                                    </div>

                                    <div class="grid sm:grid-cols-3 gap-3">
                                        <div>
                                            <label for="bn-theme" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Tema Warna</label>
                                            <select id="bn-theme" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold">
                                                <option value="holiday_purple_gold">Natal &amp; Tahun Baru (Ungu Emas)</option>
                                                <option value="crimson">Teknotama Crimson (Merah Gelap)</option>
                                                <option value="ramadan_emerald">Ramadan / Lebaran (Hijau Emas)</option>
                                                <option value="imlek_gold">Imlek / Spesial (Merah Emas)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="bn-start" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Mulai Tayang (WIB)</label>
                                            <input id="bn-start" type="date" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                        <div>
                                            <label for="bn-end" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Berakhir (WIB)</label>
                                            <input id="bn-end" type="date" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                    </div>

                                    <div class="grid sm:grid-cols-12 gap-3 items-end">
                                        <div class="sm:col-span-7">
                                            <label for="bn-image-url" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Gambar Poster (/assets/banners/...)</label>
                                            <input id="bn-image-url" type="text" placeholder="/assets/banners/natal-2026-teknotama.webp" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono">
                                        </div>
                                        <div class="sm:col-span-5">
                                            <label for="bn-image-file" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Unggah Poster Baru (&le; 2 MB)</label>
                                            <input id="bn-image-file" type="file" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:bg-slate-900 file:text-white file:text-[10px] file:font-bold">
                                        </div>
                                    </div>

                                    <div class="grid sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="bn-badge-id" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Lencana (ID)</label>
                                            <input id="bn-badge-id" type="text" maxlength="60" placeholder="PT Teknotama Prakarsa Mulia" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                        <div>
                                            <label for="bn-badge-en" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Badge (EN)</label>
                                            <input id="bn-badge-en" type="text" maxlength="60" placeholder="PT Teknotama Prakarsa Mulia" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                        <div>
                                            <label for="bn-title-id" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Judul Kartu (ID) *</label>
                                            <input id="bn-title-id" type="text" maxlength="100" placeholder="Selamat Natal 2026 & Tahun Baru 2027" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                        <div>
                                            <label for="bn-title-en" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Card Title (EN)</label>
                                            <input id="bn-title-en" type="text" maxlength="100" placeholder="Merry Christmas 2026 & Happy New Year 2027" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                        <div>
                                            <label for="bn-ribbon-id" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Teks Pita Atas (ID)</label>
                                            <input id="bn-ribbon-id" type="text" maxlength="180" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                        <div>
                                            <label for="bn-ribbon-en" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Top Ribbon Text (EN)</label>
                                            <input id="bn-ribbon-en" type="text" maxlength="180" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                        <div>
                                            <label for="bn-msg-id" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Pesan Ucapan (ID)</label>
                                            <textarea id="bn-msg-id" rows="2" maxlength="320" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs"></textarea>
                                        </div>
                                        <div>
                                            <label for="bn-msg-en" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Message (EN)</label>
                                            <textarea id="bn-msg-en" rows="2" maxlength="320" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs"></textarea>
                                        </div>
                                    </div>

                                    <div class="grid sm:grid-cols-3 gap-3">
                                        <div>
                                            <label for="bn-cta-id" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Label Tombol (ID, Opsional)</label>
                                            <input id="bn-cta-id" type="text" maxlength="45" placeholder="Mis: Main Edisi Natal →" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                        <div>
                                            <label for="bn-cta-en" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Button Label (EN, Optional)</label>
                                            <input id="bn-cta-en" type="text" maxlength="45" placeholder="e.g. Play Christmas Edition →" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        </div>
                                        <div>
                                            <label for="bn-cta-url" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">URL Tombol (Internal)</label>
                                            <input id="bn-cta-url" type="text" placeholder="/games/play/fruit-christmas" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono">
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                                        <button id="btn-banner-delete" type="button" class="hidden px-4 py-2 rounded-xl bg-white hover:bg-red-50 border border-red-200 text-red-700 text-xs font-bold">Hapus Banner</button>
                                        <button id="btn-banner-save" type="submit" class="ml-auto px-5 py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold shadow-sm">Simpan &amp; Terbitkan Banner</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- HUB VIEW 4: PELUANG & TREN AI (SMART HITL COPILOT — FASE 9D + v10.1 PRODUCT RADAR) -->
            <section id="view-hub_copilot" class="portal-view hidden space-y-4 min-w-0">
                <div class="tkt-card rounded-2xl p-4 flex flex-wrap items-center justify-between gap-2 min-w-0">
                    <div class="flex flex-wrap rounded-xl bg-slate-100 p-1 gap-1 min-w-0">
                        <button id="btn-cop-tab-ctr" type="button" class="px-3 py-1.5 rounded-lg bg-[#090d16] text-white text-xs font-bold">Peluang CTR (Posisi 4–20)</button>
                        <button id="btn-cop-tab-trends" type="button" class="px-3 py-1.5 rounded-lg text-slate-700 text-xs font-bold">Tangkap Tren Google (FAQ &amp; Brief)</button>
                        <button id="btn-cop-tab-radar" type="button" class="px-3 py-1.5 rounded-lg text-slate-700 text-xs font-bold">Radar Ide Game &amp; Tool</button>
                    </div>
                    <span class="text-[11px] text-slate-500">Zero-Auto-Risk: seluruh perubahan menunggu <strong>1-Click Approve</strong> &amp; dipantau 14 hari.</span>
                </div>

                <div id="cop-panel-ctr" class="space-y-4 min-w-0">
                    <div id="cop-striking-list" class="space-y-3 text-xs"></div>
                    <div class="tkt-card rounded-2xl p-4 sm:p-5 space-y-3 min-w-0">
                        <h3 class="text-sm font-extrabold text-slate-950">Eksperimen CTR 14-Hari (Pre vs Post)</h3>
                        <div class="overflow-x-auto max-w-full">
                            <table class="w-full text-xs text-left min-w-[600px]">
                                <thead class="text-[10px] uppercase text-slate-500 border-b border-slate-200">
                                    <tr>
                                        <th class="py-2 pr-2">Halaman &amp; Query</th>
                                        <th class="py-2 px-2">Pre-14d</th>
                                        <th class="py-2 px-2">Post-14d</th>
                                        <th class="py-2 px-2">Status</th>
                                        <th class="py-2 pl-2 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="cop-experiments-tbody" class="divide-y divide-slate-100"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="cop-panel-trends" class="hidden space-y-4 min-w-0">
                    <form id="cop-manual-brief-form" class="tkt-card rounded-2xl p-4 flex flex-col sm:flex-row gap-2">
                        <select id="cop-brief-prop" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold"></select>
                        <input id="cop-brief-topic" type="text" required placeholder="Ketik topik tren (mis: Coretax 2026 / Wi-Fi 7 kantor)..." class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold flex-shrink-0">Buat FAQ &amp; Brief AI</button>
                    </form>
                    <div id="cop-trends-list" class="grid md:grid-cols-2 gap-3 text-xs"></div>
                    <div id="cop-brief-result" class="hidden tkt-card rounded-2xl p-4 sm:p-5 space-y-3 text-xs"></div>
                </div>

                <!-- v10.1: PRODUCT TREND & CATALOG-GAP ROADMAP RADAR (TEKNOGAME & TEKNOTOOLS) -->
                <div id="cop-panel-radar" class="hidden space-y-4 min-w-0">
                    <div class="tkt-card rounded-2xl p-4 space-y-3 min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-2 min-w-0">
                            <div id="radar-prop-pills" class="flex flex-wrap items-center gap-1.5 min-w-0"></div>
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <span id="radar-sync-meta" class="text-[11px] text-slate-500">Memindai katalog &amp; sinyal pasar...</span>
                                <button id="btn-radar-refresh" type="button" class="px-3.5 py-1.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold flex-shrink-0">Segarkan Radar Pasar</button>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 min-w-0">
                            <div id="radar-filter-chips" class="flex flex-wrap items-center gap-1.5 min-w-0"></div>
                            <span class="text-[10px] font-mono text-slate-500 break-words">BOS (0–100) = 35% Pasar + 25% Audiens TAS/GSC + 25% Celah Katalog + 15% Kelayakan</span>
                        </div>
                    </div>

                    <div id="radar-kpi-grid" class="grid grid-cols-2 lg:grid-cols-4 gap-3 min-w-0"></div>

                    <div id="radar-spec-box" class="hidden tkt-card rounded-2xl p-4 sm:p-5 space-y-3 border-2 border-slate-900/15 text-xs min-w-0"></div>

                    <form id="radar-custom-form" class="tkt-card rounded-2xl p-4 flex flex-col sm:flex-row gap-2 min-w-0">
                        <input id="radar-custom-title" type="text" required maxlength="120" placeholder="Punya ide game / tool sendiri? Ketik konsepnya untuk cek celah katalog &amp; buat Mini-GDD / Mini-PRD..." class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <input id="radar-custom-cat" type="text" maxlength="60" placeholder="Genre / Kategori (opsional)" class="sm:w-48 min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <button id="btn-radar-custom-submit" type="submit" class="px-4 py-2 rounded-xl bg-[#090d16] hover:bg-slate-800 text-white text-xs font-bold flex-shrink-0">Uji Celah &amp; Buat Spesifikasi</button>
                    </form>

                    <div id="radar-ideas-grid" class="grid grid-cols-1 lg:grid-cols-2 gap-3.5 text-xs min-w-0"></div>

                    <details id="radar-catalog-drawer" class="tkt-card rounded-2xl p-4 text-xs min-w-0">
                        <summary class="cursor-pointer font-extrabold text-slate-900">Bukti Pemindaian Katalog Aktif, Sinyal Mentah &amp; Catatan Tata Kelola Tim Produk</summary>
                        <div id="radar-catalog-evidence" class="mt-3 space-y-3 text-slate-700 min-w-0"></div>
                    </details>
                </div>
            </section>
        </main>
    </div>

    <!-- MODAL: ADD / EDIT LEAD & SITE -->
    <div id="modal-lead" class="hidden fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-2xl max-h-[90vh] overflow-y-auto tkt-scroll p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 id="modal-lead-title" class="text-base font-extrabold text-slate-950">Tambah Lead &amp; Proyek Site B2B</h3>
                <button type="button" data-close-modal="modal-lead" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form id="lead-form" class="space-y-3">
                <input type="hidden" id="lead-id" value="">
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Tipe Klien</label>
                        <select id="lead-client-type" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <option value="New Candidate">New Candidate (Prospek Baru)</option>
                            <option value="Existing Partner">Existing Partner (Klien / Repeat Order)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Skema Pekerjaan</label>
                        <select id="lead-scheme" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <option value="Turnkey A-Z">Turnkey A–Z (Hardware + Instalasi)</option>
                            <option value="Jasa Pasang Saja">Jasa Pasang Saja (Hardware dari Klien)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Perusahaan *</label>
                        <input id="lead-company" type="text" required placeholder="PT Contoh Manufaktur" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Nama Site / Pabrik / Gedung</label>
                        <input id="lead-site-name" type="text" placeholder="Misal: Pabrik Ciawi - Site A" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Nama PIC Klien</label>
                        <input id="lead-pic" type="text" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">PIC Marketing (Tim Internal)</label>
                        <input id="lead-assigned" type="text" list="team-members-datalist" placeholder="Otomatis terisi nama Anda" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <datalist id="team-members-datalist"></datalist>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">No. WhatsApp / HP</label>
                        <input id="lead-wa" type="text" placeholder="0812..." class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Email Kerja</label>
                        <input id="lead-email" type="email" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Kota / Area</label>
                            <input id="lead-location" type="text" placeholder="Cikarang / Jaksel" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Cabang</label>
                            <input id="lead-branches" type="number" min="1" max="999" value="1" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Kategori Layanan</label>
                        <select id="lead-service" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <option value="Fiber Optic & LAN Cat6/Cat6A">Fiber Optic &amp; LAN Cat6/Cat6A</option>
                            <option value="Server, Rack & Data Center">Server, Rack &amp; Data Center</option>
                            <option value="Firewall Security & VPN">Firewall Security &amp; VPN</option>
                            <option value="IP CCTV & Access Control">IP CCTV &amp; Access Control</option>
                            <option value="Enterprise Wi-Fi & Heatmap">Enterprise Wi-Fi &amp; Heatmap</option>
                            <option value="Managed IT & NOC 24/7">Managed IT &amp; NOC 24/7</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Tahap Pipeline</label>
                            <select id="lead-status" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                <option value="New Lead">New Lead</option>
                                <option value="Contacted">Contacted</option>
                                <option value="Meeting / Site Visit">Meeting / Site Visit</option>
                                <option value="Quotation">Quotation</option>
                                <option value="Won / Instalasi">Won / Instalasi</option>
                                <option value="Dokumentasi & Selesai">Dokumentasi &amp; Selesai</option>
                                <option value="Stuck / Lost">Stuck / Lost</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Jadwal Follow-Up</label>
                            <input id="lead-followup" type="date" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Alamat Lengkap Site (untuk tombol Google Maps teknisi/sales)</label>
                    <textarea id="lead-site-address" rows="2" placeholder="Jl. Raya Bogor Km 45, Kawasan Industri..., Patokan gerbang utara" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs"></textarea>
                </div>
                <div id="lead-blocker-wrap" class="hidden p-3 rounded-xl bg-red-50 border border-red-200">
                    <label class="block text-[11px] font-bold uppercase text-[#d9141d] mb-1">Alasan Kendala / Stuck / Lost (Wajib Diisi) *</label>
                    <textarea id="lead-blocker-reason" rows="2" placeholder="Misal: Klien menunda anggaran ke Q3 / Kalah harga / Menunggu izin manajemen gedung..." class="w-full px-3 py-2 rounded-xl bg-white border border-red-200 text-xs"></textarea>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Ringkasan BOQ / Parameter Teknis</label>
                    <textarea id="lead-boq" rows="2" placeholder="Misal: 10 cabang x 15 AP hotspot, 45 titik Cat6A, 2 link FO OS2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs"></textarea>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Catatan Sales</label>
                    <textarea id="lead-notes" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs"></textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold">Simpan Data Lead / Site</button>
            </form>
        </div>
    </div>

    <!-- MODAL: SITE DETAIL, CHECKLIST, MINI-GDRIVE & TIMELINE (MOBILE-FRIENDLY) -->
    <div id="modal-site-detail" class="hidden fixed inset-0 z-50 bg-slate-950/65 flex items-center justify-center p-2 sm:p-4">
        <div class="bg-white rounded-2xl sm:rounded-3xl w-full max-w-4xl max-h-[94vh] flex flex-col overflow-hidden shadow-2xl">
            <!-- Sticky Site Header -->
            <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/90 flex items-start justify-between gap-3 flex-shrink-0">
                <div class="min-w-0 space-y-1">
                    <div id="sd-badges" class="flex flex-wrap items-center gap-1.5"></div>
                    <h3 id="sd-title" class="text-base sm:text-lg font-extrabold text-slate-950 truncate">Detail Site &amp; Proyek</h3>
                    <p id="sd-subtitle" class="text-xs text-slate-600 truncate"></p>
                </div>
                <button type="button" data-close-modal="modal-site-detail" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 flex-shrink-0" aria-label="Tutup">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Scrollable Body -->
            <div class="flex-1 overflow-y-auto tkt-scroll p-4 sm:p-5 space-y-5">
                <!-- Field Quick Actions + Stage Switcher -->
                <div class="grid md:grid-cols-12 gap-3.5 items-stretch">
                    <div class="md:col-span-7 rounded-2xl bg-slate-50 border border-slate-200 p-3.5 space-y-2.5">
                        <div class="text-xs text-slate-700 space-y-1">
                            <p><strong class="text-slate-900">Alamat Site:</strong> <span id="sd-address">-</span></p>
                            <p><strong class="text-slate-900">PIC Klien &amp; Kontak:</strong> <span id="sd-pic-contact">-</span></p>
                            <p><strong class="text-slate-900">PIC Marketing:</strong> <span id="sd-assigned">-</span></p>
                            <p><strong class="text-slate-900">Lingkup / BOQ:</strong> <span id="sd-boq">-</span></p>
                        </div>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <a id="sd-btn-maps" href="#" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold inline-flex items-center gap-1.5">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                                <span>Buka Google Maps</span>
                            </a>
                            <a id="sd-btn-wa" href="#" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-xl bg-[#25D366] hover:bg-[#1ebe5d] text-white text-[11px] font-bold inline-flex items-center gap-1.5">
                                <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                                <span>WhatsApp PIC</span>
                            </a>
                            <a id="sd-btn-tel" href="#" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold inline-flex items-center gap-1.5">
                                <i data-lucide="phone" class="w-3.5 h-3.5"></i>
                                <span>Telepon</span>
                            </a>
                            <button id="sd-btn-edit" type="button" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-[11px] font-bold inline-flex items-center gap-1.5">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                <span>Edit Info</span>
                            </button>
                        </div>
                    </div>

                    <div class="md:col-span-5 rounded-2xl bg-[#090d16] text-white p-3.5 space-y-2.5 flex flex-col justify-between">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-red-400">Tahap Progres (Trello Stage)</span>
                            <div class="mt-2 flex gap-2">
                                <select id="sd-status-select" class="flex-1 px-2.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white font-semibold">
                                    <option value="New Lead">New Lead</option>
                                    <option value="Contacted">Contacted</option>
                                    <option value="Meeting / Site Visit">Meeting / Site Visit</option>
                                    <option value="Quotation">Quotation</option>
                                    <option value="Won / Instalasi">Won / Instalasi</option>
                                    <option value="Dokumentasi & Selesai">Dokumentasi &amp; Selesai</option>
                                    <option value="Stuck / Lost">Stuck / Lost</option>
                                </select>
                                <button id="sd-btn-move-status" type="button" class="px-3 py-2 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold flex-shrink-0">Update</button>
                            </div>
                            <input id="sd-status-reason" type="text" placeholder="Catatan perubahan / wajib diisi jika Stuck/Lost..." class="mt-2 w-full px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-[11px] text-slate-100 placeholder-slate-400">
                        </div>
                        <div id="sd-blocker-banner" class="hidden p-2 rounded-lg bg-red-950/80 border border-red-500/40 text-[11px] text-red-200"></div>
                    </div>
                </div>

                <!-- Trello-Style 4-Item Checklist -->
                <div class="rounded-2xl bg-white border border-slate-200 p-3.5">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-extrabold text-slate-900">Checklist Operasional Lapangan</span>
                        <span id="sd-checklist-badge" class="text-[11px] font-bold text-[#d9141d]">0 / 4 Selesai</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                        <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer hover:border-red-300">
                            <input id="sd-chk-followup" type="checkbox" class="rounded accent-[#d9141d]">
                            <span class="font-semibold text-slate-800">Sudah Follow-Up</span>
                        </label>
                        <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer hover:border-red-300">
                            <input id="sd-chk-meeting" type="checkbox" class="rounded accent-[#d9141d]">
                            <span class="font-semibold text-slate-800">Sudah Meeting</span>
                        </label>
                        <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer hover:border-red-300">
                            <input id="sd-chk-visit" type="checkbox" class="rounded accent-[#d9141d]">
                            <span class="font-semibold text-slate-800">Sudah Site Visit</span>
                        </label>
                        <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer hover:border-red-300">
                            <input id="sd-chk-docs" type="checkbox" class="rounded accent-[#d9141d]">
                            <span class="font-semibold text-slate-800">BAST Lengkap</span>
                        </label>
                    </div>
                </div>

                <!-- Inner Tabs: Dokumentasi Lapangan vs Riwayat Kunjungan -->
                <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
                    <button id="sd-tab-btn-docs" type="button" class="site-tab-btn active px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold flex items-center gap-1.5 transition-colors">
                        <i data-lucide="folder-open" class="w-4 h-4"></i>
                        <span>Dokumentasi Lapangan (Mini-GDrive)</span>
                        <span id="sd-docs-count-pill" class="px-1.5 py-0.5 rounded-full text-[10px] bg-white/20">0</span>
                    </button>
                    <button id="sd-tab-btn-timeline" type="button" class="site-tab-btn px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold flex items-center gap-1.5 transition-colors">
                        <i data-lucide="history" class="w-4 h-4"></i>
                        <span>Riwayat Kunjungan &amp; Reason Log</span>
                        <span id="sd-timeline-count-pill" class="px-1.5 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-700">0</span>
                    </button>
                </div>

                <!-- PANEL A: MINI-GDRIVE DOKUMENTASI LAPANGAN -->
                <div id="sd-panel-docs" class="space-y-4">
                    <div id="sd-workspace-drive-banner" class="hidden rounded-2xl bg-blue-50 border border-blue-200 p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs"></div>
                    <div class="grid md:grid-cols-2 gap-4">
                        <!-- Direct File Upload (Auto-compress foto) -->
                        <form id="sd-upload-form" class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2.5">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#d9141d]">Upload Langsung ke Server Terproteksi</span>
                                <h4 class="text-xs font-extrabold text-slate-900">Foto Lapangan, PDF BAST, atau Video Pendek (&le; 10 MB)</h4>
                                <p class="text-[11px] text-slate-500">Foto HP dikompresi otomatis sebelum diunggah agar cepat &amp; hemat kuota.</p>
                            </div>
                            <input id="sd-upload-file" type="file" required accept="image/jpeg,image/png,image/webp,application/pdf,video/mp4,video/webm" class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#090d16] file:text-white hover:file:bg-[#d9141d]">
                            <input id="sd-upload-title" type="text" placeholder="Judul (mis: Foto Rack Server Lt. 2 / PDF BAST)" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                            <input id="sd-upload-caption" type="text" placeholder="Catatan singkat (opsional)" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                            <button id="sd-btn-upload-submit" type="submit" class="w-full py-2 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold flex items-center justify-center gap-1.5">
                                <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                                <span>Unggah Dokumentasi</span>
                            </button>
                        </form>

                        <!-- Paste Google Drive / YouTube Link with In-Page Preview -->
                        <form id="sd-link-form" class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2.5">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700">In-Page Embed Preview</span>
                                <h4 class="text-xs font-extrabold text-slate-900">Tempel Link Video Panjang / Folder Google Drive / YouTube</h4>
                                <p class="text-[11px] text-slate-500">Link Drive (File/Folder) &amp; YouTube otomatis dikonversi agar bisa <strong>di-preview langsung di halaman ini</strong> tanpa keluar dari portal.</p>
                            </div>
                            <input id="sd-link-url" type="url" required placeholder="https://drive.google.com/file/d/... atau /drive/folders/..." class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                            <input id="sd-link-title" type="text" placeholder="Judul (mis: Video Uji Tarik Kabel / Folder Site A)" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                            <input id="sd-link-caption" type="text" placeholder="Catatan / keterangan durasi (opsional)" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                            <button type="submit" class="w-full py-2 rounded-xl bg-[#090d16] hover:bg-slate-800 text-white text-xs font-bold flex items-center justify-center gap-1.5">
                                <i data-lucide="link" class="w-3.5 h-3.5"></i>
                                <span>Simpan Link (Dengan Preview)</span>
                            </button>
                        </form>
                    </div>

                    <!-- Gallery / Attachments Grid -->
                    <div id="sd-docs-grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3"></div>
                </div>

                <!-- PANEL B: ACTIVITY TIMELINE & REASON LOG -->
                <div id="sd-panel-timeline" class="hidden space-y-4">
                    <form id="sd-timeline-form" class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                        <div>
                            <h4 class="text-xs font-extrabold text-slate-900">Catat Kunjungan, Meeting, Follow-Up, atau Kendala Baru</h4>
                            <p class="text-[11px] text-slate-500">Semua anggota tim melihat riwayat ini secara kronologis agar tidak mengulang pertanyaan ke klien.</p>
                        </div>
                        <div class="grid sm:grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Jenis Aktivitas</label>
                                <select id="sd-tl-type" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                                    <option value="site_visit">Site Visit / Survei Lokasi</option>
                                    <option value="followup">Follow-Up (WA / Telp / Email)</option>
                                    <option value="meeting">Meeting / Presentasi</option>
                                    <option value="install_update">Update Instalasi Lapangan</option>
                                    <option value="blocker">Kendala / Blocker Proyek</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Ubah Tahap (Opsional)</label>
                                <select id="sd-tl-status" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                                    <option value="">(Tetap di tahap saat ini)</option>
                                    <option value="Contacted">Contacted</option>
                                    <option value="Meeting / Site Visit">Meeting / Site Visit</option>
                                    <option value="Quotation">Quotation</option>
                                    <option value="Won / Instalasi">Won / Instalasi</option>
                                    <option value="Dokumentasi & Selesai">Dokumentasi &amp; Selesai</option>
                                    <option value="Stuck / Lost">Stuck / Lost</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Jadwal Follow-Up Baru</label>
                                <input id="sd-tl-followup" type="date" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Hasil Kunjungan / Alasan (Reason) *</label>
                            <textarea id="sd-tl-reason" rows="2" required placeholder="Misal: Kunjungan ke Pabrik Ciawi bertemu Pak Budi; jalur FO antar gudang 180m butuh pipa galvanis; PIC minta penawaran skema Turnkey A-Z..." class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs"></textarea>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <input id="sd-tl-next" type="text" placeholder="Langkah lanjutan (mis: Kirim BOQ revisi hari Kamis)" class="flex-1 px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold flex-shrink-0">Simpan ke Timeline</button>
                        </div>
                    </form>

                    <div id="sd-timeline-list" class="space-y-2.5"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: IN-PAGE MEDIA & LINK PREVIEW LIGHTBOX -->
    <div id="modal-media-preview" class="hidden fixed inset-0 z-[70] bg-slate-950/90 flex items-center justify-center p-2 sm:p-5">
        <div class="bg-[#090d16] text-white border border-slate-800 rounded-2xl sm:rounded-3xl w-full max-w-5xl max-h-[94vh] flex flex-col overflow-hidden shadow-2xl">
            <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between gap-3 flex-shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span id="mp-provider" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-500/20 text-red-300 border border-red-500/30">Preview</span>
                        <h3 id="mp-title" class="text-xs sm:text-sm font-extrabold text-white truncate">Preview Dokumen</h3>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <a id="mp-open-external" href="#" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 text-[11px] font-bold inline-flex items-center gap-1.5">
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        <span id="mp-open-label">Buka Tab Baru</span>
                    </a>
                    <button id="mp-close-btn" type="button" class="p-1.5 rounded-xl bg-slate-800 hover:bg-[#d9141d] text-white" aria-label="Tutup Preview">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
            <div id="mp-stage" class="flex-1 bg-slate-950 p-3 sm:p-4 flex items-center justify-center overflow-auto min-h-[320px]"></div>
            <div class="px-4 py-2.5 border-t border-slate-800 bg-slate-900/80 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[11px] text-slate-300 flex-shrink-0">
                <span id="mp-meta" class="truncate"></span>
                <span id="mp-hint" class="text-[10px] text-slate-400"></span>
            </div>
        </div>
    </div>

    <!-- MODAL: AI LEAD SCORE & HUMAN-APPROVED QUICK RESPONSE -->
    <div id="modal-lead-ai" class="hidden fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl sm:rounded-3xl w-full max-w-2xl max-h-[90vh] overflow-y-auto tkt-scroll p-4 sm:p-6 space-y-4 shadow-2xl min-w-0">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">PII Masking Aktif</span>
                    <h3 id="ai-lead-modal-title" class="text-base font-extrabold text-slate-950 mt-1">AI Lead Scoring &amp; Draf Balas Cepat</h3>
                </div>
                <button type="button" data-close-modal="modal-lead-ai" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800 flex-shrink-0"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div id="ai-lead-score-banner" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-1"></div>
            <details class="bg-slate-50 border border-slate-200 rounded-xl p-3 text-[11px]">
                <summary class="font-bold text-slate-700 cursor-pointer">Audit Masking PII (Data yang Dikirim ke LLM Free-Tier)</summary>
                <pre id="ai-lead-masked-preview" class="mt-2 whitespace-pre-wrap text-slate-600 font-mono text-[10px] break-all"></pre>
            </details>
            <div class="space-y-3 min-w-0">
                <input type="hidden" id="ai-lead-id" value="">
                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3 space-y-2 min-w-0">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 min-w-0">
                        <div class="min-w-0">
                            <label for="ai-lead-to-email" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Email Tujuan Klien</label>
                            <input id="ai-lead-to-email" type="email" placeholder="Isi email resmi (mis. info@perusahaan.co.id)" class="min-w-0 w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                        </div>
                        <div class="min-w-0">
                            <label for="ai-lead-to-wa" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">No. WhatsApp / Telepon Tujuan</label>
                            <input id="ai-lead-to-wa" type="text" placeholder="Nomor HP/WA aktif, mis. 0812..." class="min-w-0 w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs">
                        </div>
                    </div>
                    <p id="ai-lead-contact-hint" class="hidden text-[11px] leading-relaxed rounded-lg px-2.5 py-1.5 border"></p>
                    <div id="ai-lead-contact-helpers" class="hidden flex flex-wrap items-center gap-1.5 pt-0.5"></div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                        <button id="btn-lead-save-contact" type="button" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold transition-colors">Simpan Kontak ke Lead</button>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" data-action="copy-text" data-target="ai-lead-email-body" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-[11px] font-semibold">Salin Email</button>
                            <button type="button" data-action="copy-text" data-target="ai-lead-wa-draft" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-[11px] font-semibold">Salin Draf WA</button>
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 min-w-0">
                    <span class="text-[11px] font-bold uppercase text-slate-700">Subject Email (Dapat Diedit)</span>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span id="ai-lead-cache-badge" class="hidden px-2 py-0.5 rounded-full text-[10px] font-bold border"></span>
                        <button id="btn-lead-ai-regenerate" type="button" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-bold border border-slate-200">Buat Ulang Draf AI</button>
                    </div>
                </div>
                <div>
                    <input id="ai-lead-email-subject" type="text" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Isi Email Penawaran / Survei (Review Manusia)</label>
                    <textarea id="ai-lead-email-body" rows="7" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs"></textarea>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Draf WhatsApp Click-to-Chat</label>
                    <textarea id="ai-lead-wa-draft" rows="3" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs"></textarea>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2">
                <button id="btn-lead-send-approved-email" type="button" class="py-2.5 px-3 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
                    <i data-lucide="mail" class="w-4 h-4 flex-shrink-0"></i>
                    <span>Kirim Email Sekarang</span>
                </button>
                <button id="btn-lead-queue-outbound" type="button" class="py-2.5 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 border border-slate-200 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
                    <i data-lucide="clock-3" class="w-4 h-4 flex-shrink-0"></i>
                    <span>Jadwalkan Outbox</span>
                </button>
                <a id="btn-lead-open-wa" href="#" rel="noopener noreferrer" data-wa-ready="0" class="py-2.5 px-3 rounded-xl bg-slate-200 text-slate-600 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
                    <i data-lucide="message-circle" class="w-4 h-4 flex-shrink-0"></i>
                    <span id="btn-lead-open-wa-label">Isi No. WA untuk Buka wa.me</span>
                </a>
            </div>
        </div>
    </div>

    <!-- MODAL: ADD / EDIT OUTBOUND PROSPECT -->
    <div id="modal-outbound" class="hidden fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-lg p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-950">Tambah Target Outbound B2B</h3>
                <button type="button" data-close-modal="modal-outbound" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form id="outbound-form" class="space-y-3">
                <input type="hidden" id="out-id" value="">
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Segmen Target</label>
                        <select id="out-segment" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <option value="Kontraktor Interior / Fit-Out">Kontraktor Interior / Fit-Out</option>
                            <option value="Pengelola Gedung / Building Mgmt">Pengelola Gedung / Building Mgmt</option>
                            <option value="IT Manager / Head of Infra">IT Manager / Head of Infra</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Perusahaan *</label>
                        <input id="out-company" type="text" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Nama PIC</label>
                        <input id="out-pic" type="text" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Jabatan PIC</label>
                        <input id="out-role" type="text" placeholder="Project Manager / IT Lead" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Email Target *</label>
                        <input id="out-email" type="email" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">WhatsApp</label>
                        <input id="out-wa" type="text" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Sinyal Trigger Bisnis *</label>
                    <input id="out-trigger" type="text" required placeholder="Misal: Baru buka cabang SCBD / tender renovasi kantor 3 lantai" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold">Simpan Prospek Outbound</button>
            </form>
        </div>
    </div>

    <!-- MODAL: OUTBOUND HUMAN-IN-THE-LOOP REVIEW & SEND -->
    <div id="modal-outbound-review" class="hidden fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-xl max-h-[90vh] overflow-y-auto tkt-scroll p-6 space-y-4 shadow-2xl">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-extrabold text-slate-950">Review Draf Outbox</h3>
                    <span id="rev-out-cache-badge" class="hidden px-2 py-0.5 rounded-full text-[10px] font-bold border"></span>
                </div>
                <div class="flex items-center gap-1.5">
                    <button id="btn-outbound-regen-draft" type="button" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-bold">Buat Ulang Draf AI</button>
                    <button type="button" data-close-modal="modal-outbound-review" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
            </div>
            <input type="hidden" id="rev-out-id" value="">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Subject Email</label>
                <input id="rev-out-subject" type="text" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Isi Email Personalisasi (Wajib Review Staf)</label>
                <textarea id="rev-out-body" rows="8" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs"></textarea>
            </div>
            <div class="grid sm:grid-cols-2 gap-2.5">
                <button id="btn-outbound-send-approved" type="button" class="w-full py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold">
                    Setujui &amp; Kirim Email Sekarang
                </button>
                <button id="btn-outbound-schedule" type="button" class="w-full py-2.5 rounded-xl bg-[#090d16] hover:bg-slate-800 text-white text-xs font-bold">
                    Masukkan Antrean Terjadwal
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL: ADD / EDIT PRICING ITEM -->
    <div id="modal-pricing" class="hidden fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-md p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-950">Item Master Harga Internal</h3>
                <button type="button" data-close-modal="modal-pricing" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form id="pricing-form" class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Kode Item</label>
                        <input id="prc-code" type="text" placeholder="Otomatis jika kosong" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Satuan *</label>
                        <input id="prc-unit" type="text" required value="titik" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Nama Material / Jasa *</label>
                    <input id="prc-name" type="text" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Kategori</label>
                    <input id="prc-category" type="text" value="Structured Cabling" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Harga Min (IDR)</label>
                        <input id="prc-min" type="number" min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Harga Max (IDR)</label>
                        <input id="prc-max" type="number" min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Catatan Teknis</label>
                    <input id="prc-notes" type="text" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold">Simpan Item Harga</button>
            </form>
        </div>
    </div>

    <!-- MODAL: RESET USER PASSWORD (ADMIN / CEO) -->
    <div id="modal-user-reset" class="hidden fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-md p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-950">Reset Password Anggota</h3>
                <button type="button" data-close-modal="modal-user-reset" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <p id="ur-user-label" class="text-xs text-slate-600">Setel password baru sementara untuk akun anggota.</p>
            <form id="user-reset-form" autocomplete="off" class="space-y-3">
                <input id="ur-user-id" type="hidden">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="ur-new-pass" class="block text-[11px] font-bold uppercase text-slate-700">Password Baru (Min. 8 Karakter) *</label>
                        <div class="flex items-center gap-2">
                            <button type="button" data-action="gen-reset-pass" class="text-[11px] font-bold text-[#d9141d] hover:underline">Buat Acak</button>
                            <button type="button" data-action="copy-text" data-target="ur-new-pass" class="text-[11px] font-bold text-slate-600 hover:text-slate-950">Salin</button>
                        </div>
                    </div>
                    <div class="relative">
                        <input id="ur-new-pass" type="password" required minlength="8" readonly data-no-autofill="1" autocomplete="new-password" placeholder="Masukkan password baru" class="w-full pl-3 pr-14 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono">
                        <button type="button" data-toggle-pw="ur-new-pass" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-500 hover:text-[#d9141d]">Lihat</button>
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold">Simpan Password Baru</button>
            </form>
        </div>
    </div>

    <!-- MODAL: EDIT USER RECOVERY EMAIL (ADMIN / CEO) -->
    <div id="modal-user-email" class="hidden fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-md p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-950">Atur Email Pemulihan Anggota</h3>
                <button type="button" data-close-modal="modal-user-email" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <p id="ue-user-label" class="text-xs text-slate-600">Simpan email agar anggota bisa menerima kode OTP Lupa Password langsung ke inbox-nya.</p>
            <form id="user-email-form" autocomplete="off" class="space-y-3">
                <input id="ue-user-id" type="hidden">
                <div>
                    <label for="ue-email" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">Email Pemulihan OTP</label>
                    <input id="ue-email" type="email" readonly data-no-autofill="1" autocomplete="off" placeholder="nama@teknotama.com (kosongkan untuk hapus)" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-xs font-bold">Simpan Email Pemulihan</button>
            </form>
        </div>
    </div>

    <!-- MODAL: FOCUS TUGAS FOLLOW-UP & BAST HARI INI (TANPA SCROLL) -->
    <div id="modal-reminders" class="hidden fixed inset-0 z-50 bg-slate-950/65 flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl sm:rounded-3xl w-full max-w-2xl max-h-[88vh] flex flex-col overflow-hidden shadow-2xl min-w-0">
            <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/90 flex items-start justify-between gap-3 flex-shrink-0">
                <div class="min-w-0">
                    <h3 class="text-base font-extrabold text-slate-950">Daftar Tugas Follow-Up &amp; BAST Hari Ini</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Langsung tindak lanjuti lewat WA, Email, atau Tunda +2 Hari tanpa perlu scroll papan Kanban.</p>
                </div>
                <button type="button" data-close-modal="modal-reminders" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800 flex-shrink-0" aria-label="Tutup">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="px-4 sm:px-5 py-2.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-white flex-shrink-0">
                <div class="flex items-center gap-1.5">
                    <button type="button" id="btn-rem-filter-mine" class="px-3 py-1 rounded-lg bg-[#090d16] text-white text-[11px] font-bold">Tugas Saya</button>
                    <button type="button" id="btn-rem-filter-all" class="px-3 py-1 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold">Semua Tim</button>
                </div>
                <button type="button" id="btn-enable-browser-notif" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 text-[11px] font-bold">Aktifkan Notif Browser</button>
            </div>
            <div id="reminders-list-box" class="flex-1 overflow-y-auto tkt-scroll p-4 sm:p-5 space-y-2.5 text-xs"></div>
        </div>
    </div>

    <!-- MODAL: KOTAK SAMPAH & PEMULIHAN DATA (SOFT-DELETE TRASH BIN) -->
    <div id="modal-trash" class="hidden fixed inset-0 z-50 bg-slate-950/65 flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl sm:rounded-3xl w-full max-w-2xl max-h-[88vh] flex flex-col overflow-hidden shadow-2xl">
            <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/90 flex items-start justify-between gap-3 flex-shrink-0">
                <div class="min-w-0">
                    <h3 class="text-base font-extrabold text-slate-950">Kotak Sampah &amp; Pemulihan Data</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Lead/Site dan dokumen yang terhapus disimpan sementara di sini agar bisa dipulihkan bila salah hapus. Hapus permanen khusus Ketua Marketing, CEO / Direksi, atau Admin IT.</p>
                </div>
                <button type="button" data-close-modal="modal-trash" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800 flex-shrink-0" aria-label="Tutup">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div id="trash-list-box" class="flex-1 overflow-y-auto tkt-scroll p-4 sm:p-5 space-y-2.5 text-xs"></div>
        </div>
    </div>

    <!-- MODAL: DAFTAR PERUSAHAAN DIABAIKAN (SUPPRESSION MEMORY v8.0) -->
    <div id="modal-ignored-companies" class="hidden fixed inset-0 z-50 bg-slate-950/65 flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl sm:rounded-3xl w-full max-w-2xl max-h-[88vh] flex flex-col overflow-hidden shadow-2xl min-w-0">
            <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/90 flex items-start justify-between gap-3 flex-shrink-0">
                <div class="min-w-0">
                    <h3 class="text-base font-extrabold text-slate-950">Daftar Perusahaan Diabaikan</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Perusahaan yang pernah Anda hapus dari Meja Kerja otomatis diingat agar tidak masuk ulang saat scan berita atau prospector. Klik <strong>Buka Blokir</strong> jika ingin mengizinkannya muncul lagi.</p>
                </div>
                <button type="button" data-close-modal="modal-ignored-companies" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800 flex-shrink-0" aria-label="Tutup">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div id="ignored-companies-list" class="flex-1 overflow-y-auto tkt-scroll p-4 sm:p-5 space-y-2.5 text-xs"></div>
        </div>
    </div>

    <!-- MODAL: EDIT USER PROPERTY SCOPE LABELS (CEO / ADMIN IT — v9.0) -->
    <div id="modal-user-scopes" class="hidden fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-md p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-950">Atur Label Akses Properti</h3>
                <button type="button" data-close-modal="modal-user-scopes" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <p id="us-user-label" class="text-xs text-slate-600">Pilih area kerja dan subfolder yang boleh diakses anggota ini.</p>
            <form id="user-scopes-form" class="space-y-3">
                <input id="us-user-id" type="hidden">
                <div class="space-y-2 text-xs text-slate-800">
                    <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer"><input type="checkbox" name="edit_user_scopes" value="b2b_crm"> <span><strong>CRM Sales B2B</strong> (Pipeline, Riset Klien, Harga, BAST)</span></label>
                    <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer"><input type="checkbox" name="edit_user_scopes" value="company_profile"> <span><strong>Web Utama B2B (/)</strong></span></label>
                    <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer"><input type="checkbox" name="edit_user_scopes" value="teknogame"> <span><strong>TeknoGame (/games/)</strong></span></label>
                    <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer"><input type="checkbox" name="edit_user_scopes" value="teknotools"> <span><strong>TeknoTools (/teknotools/)</strong></span></label>
                    <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer"><input type="checkbox" name="edit_user_scopes" value="teknoresearch"> <span><strong>TeknoResearch (/teknoresearch/)</strong></span></label>
                    <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer"><input type="checkbox" name="edit_user_scopes" value="teknotaxai"> <span><strong>TeknoTax AI (/teknotaxai/)</strong></span></label>
                    <label class="flex items-center gap-2 p-2 rounded-xl bg-red-50 border border-red-200 cursor-pointer font-bold"><input type="checkbox" name="edit_user_scopes" value="*"> <span>Semua Ekosistem (*)</span></label>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold">Simpan Label Akses</button>
            </form>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast-container" class="hidden fixed bottom-5 right-5 z-[60] bg-[#090d16] text-white border border-red-500/60 px-4 py-2.5 rounded-xl shadow-2xl text-xs font-semibold no-print"></div>

    <script src="./assets/app.js?v=20261225" defer></script>
    <script src="./assets/analytics-hub.js?v=20270102b" defer></script>
</body>
</html>
