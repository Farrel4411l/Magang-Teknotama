<?php
/**
 * Tool #12 UI: Ship Booking Queue & Admin Approval Simulator (Ported from punyaguafarrel)
 * PHP 8.3-strict
 */
declare(strict_types=1);

$isId = ($lang === 'id');
$ships = [
    'km-nusantara-express' => 'KM Nusantara Express (Merak - Bakauheni • Rp 175.000)',
    'kmp-samudra-jaya'     => 'KMP Samudra Jaya (Ketapang - Gilimanuk • Rp 240.000)',
    'km-kelimutu-bahari'   => 'KM Kelimutu Bahari (Tanjung Priok - Makassar • Rp 680.000)',
    'mv-karimun-wave'      => 'MV Karimun Wave (Jepara - Karimunjawa • Rp 210.000)',
];
?>
<div id="tkt-ship-tool" class="space-y-6">
    <!-- Top Switcher -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="<?php echo tkt_e($isId ? 'Mode Antrean Kapal' : 'Ship Queue Mode'); ?>">
            <button type="button" data-ship-panel="visitor" aria-selected="true" class="ship-panel-btn min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-bold bg-brand-600 text-white">
                <?php echo tkt_e($isId ? '1. Halaman Pemesan (Visitor)' : '1. Buyer Booking View'); ?>
            </button>
            <button type="button" data-ship-panel="admin" aria-selected="false" class="ship-panel-btn min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                <?php echo tkt_e($isId ? '2. Panel Admin (PIN: 102938)' : '2. Admin Panel (PIN: 102938)'); ?>
            </button>
        </div>

        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-3 py-1 text-xs font-bold text-emerald-800 dark:text-emerald-300 self-start sm:self-center">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span><?php echo tkt_e($isId ? 'Maks. 2 Loket Aktif' : 'Max 2 Active Counters'); ?></span>
        </span>
    </div>

    <div id="ship-alert" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <!-- TAB 1: VISITOR VIEW -->
    <div id="ship-panel-visitor" class="space-y-5">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 sm:p-6 space-y-5">
            <!-- Idle Form -->
            <form id="ship-book-form" class="space-y-4">
                <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Pesan Tiket Kapal' : 'Book Ship Ticket'); ?>
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label for="ship-buyer-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            <?php echo tkt_e($isId ? 'Nama Pemesan' : 'Passenger Name'); ?>
                        </label>
                        <input id="ship-buyer-name" type="text" maxlength="45" required placeholder="<?php echo tkt_e($isId ? 'Contoh: Farrel' : 'e.g. Farrel'); ?>" class="tkt-input min-h-[44px]">
                    </div>
                    <div>
                        <label for="ship-select" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            <?php echo tkt_e($isId ? 'Pilih Kapal & Rute' : 'Select Vessel & Route'); ?>
                        </label>
                        <select id="ship-select" class="tkt-input min-h-[44px]">
                            <?php foreach ($ships as $sId => $sLabel): ?>
                            <option value="<?php echo tkt_e($sId); ?>"><?php echo tkt_e($sLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="ship-passengers" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            <?php echo tkt_e($isId ? 'Jumlah Penumpang (1–10)' : 'Passengers (1–10)'); ?>
                        </label>
                        <input id="ship-passengers" type="number" min="1" max="10" value="1" required class="tkt-input min-h-[44px] font-mono">
                    </div>
                    <div>
                        <label for="ship-payment" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            <?php echo tkt_e($isId ? 'Metode Pembayaran' : 'Payment Method'); ?>
                        </label>
                        <select id="ship-payment" class="tkt-input min-h-[44px]">
                            <option value="QRIS">QRIS</option>
                            <option value="Virtual Account">Virtual Account</option>
                            <option value="Transfer Bank">Transfer Bank</option>
                        </select>
                    </div>
                </div>

                <button type="submit" id="ship-submit-btn" class="tkt-btn-primary w-full sm:w-auto px-6">
                    <?php echo tkt_icon('arrow-right', 'w-4 h-4'); ?>
                    <span><?php echo tkt_e($isId ? 'Kirim Pemesanan Kapal' : 'Submit Ship Booking'); ?></span>
                </button>
            </form>

            <!-- Active / Waiting / Decided Status Card -->
            <div id="ship-status-card" class="hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-tech-card p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span id="ship-status-badge" class="px-3 py-1 rounded-full text-xs font-extrabold"></span>
                    <button type="button" id="ship-cancel-btn" class="hidden text-xs font-bold text-red-600 dark:text-red-400 hover:underline">
                        <?php echo tkt_e($isId ? 'Batalkan Pesanan' : 'Cancel Booking'); ?>
                    </button>
                </div>
                <p id="ship-status-desc" class="text-xs sm:text-sm text-slate-700 dark:text-slate-300"></p>
                <div id="ship-status-meta" class="text-xs font-mono font-bold text-slate-900 dark:text-white"></div>
            </div>
        </div>

        <!-- Explicit Live API Disclosure -->
        <div class="rounded-xl border border-amber-200/80 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/25 px-3.5 py-2.5 text-[11px] sm:text-xs text-amber-900 dark:text-amber-200 flex items-start gap-2.5">
            <?php echo tkt_icon('info', 'w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5'); ?>
            <p class="leading-relaxed">
                <strong><?php echo tkt_e($isId ? 'Transparansi Live API:' : 'Live API Notice:'); ?></strong>
                <?php echo tkt_e($isId
                    ? 'Data pesanan demo dikirim ke micro-API PHP 8.3 (/teknotools/api/ship-queue.php) dengan penguncian flock(). Endpoint pengunjung merahasiakan nomor antrean & data pemesan lain.'
                    : 'Demo orders are routed to our flock()-locked PHP 8.3 micro-API (/teknotools/api/ship-queue.php). Public visitor responses redact queue positions and peer buyer data.'); ?>
                <a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['footer_privacy']); ?></a>
            </p>
        </div>
    </div>

    <!-- TAB 2: ADMIN PANEL -->
    <div id="ship-panel-admin" class="hidden space-y-5">
        <div id="ship-adm-login-box" class="max-w-md mx-auto rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($isId ? 'Login Panel Admin Kapal' : 'Ship Admin Panel Login'); ?>
            </h2>
            <p class="text-xs text-slate-600 dark:text-slate-300">
                <?php echo tkt_e($isId ? 'Masukkan PIN demo default: 102938' : 'Default demo PIN: 102938'); ?>
            </p>
            <form id="ship-adm-login-form" class="space-y-3">
                <input id="ship-adm-pin" type="password" required placeholder="102938" class="tkt-input min-h-[44px] font-mono">
                <button type="submit" id="ship-adm-login-btn" class="tkt-btn-primary w-full">
                    <?php echo tkt_e($isId ? 'Verifikasi PIN Admin' : 'Verify Admin PIN'); ?>
                </button>
            </form>
        </div>

        <div id="ship-adm-dashboard" class="hidden space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Loket Approval & Daftar Tunggu' : 'Approval Counters & Waiting List'); ?>
                </h2>
                <button type="button" id="ship-adm-reset-btn" class="min-h-[38px] px-3 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold">
                    <?php echo tkt_e($isId ? 'Reset Simulasi' : 'Reset Simulation'); ?>
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-950 dark:text-white">
                        <?php echo tkt_e($isId ? 'Loket Aktif (Maks. 2)' : 'Active Counters (Max 2)'); ?>
                    </h3>
                    <div id="ship-adm-active-list" class="space-y-2.5 text-xs"></div>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-950 dark:text-white">
                        <?php echo tkt_e($isId ? 'Layar Tunggu FIFO' : 'FIFO Waiting List'); ?>
                    </h3>
                    <div id="ship-adm-waiting-list" class="space-y-2 text-xs"></div>
                </div>
            </div>
        </div>
    </div>
</div>
