<?php
/**
 * Tool #9 UI: Live FIFO Concert Ticketing Queue & Admin Panel
 * Ported & hardened from updated queuepunyanuel (Visitor + Admin Panel, PHP 8.3-strict)
 */
declare(strict_types=1);

$isId = ($lang === 'id');
?>
<div id="tkt-queue-tool" class="space-y-6">
    <!-- Top Live Status, Mode Switcher (Visitor vs Admin Panel), & Stats -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-2.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-3 py-1 text-xs font-bold text-emerald-800 dark:text-emerald-300">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span><?php echo tkt_e($isId ? 'SYNK Ticketing Queue (Live 2s)' : 'SYNK Ticketing Queue (2s Live)'); ?></span>
                </span>
            </div>

            <div class="flex flex-wrap gap-2" role="tablist" aria-label="<?php echo tkt_e($isId ? 'Mode Panel Antrean' : 'Queue Panel Mode'); ?>">
                <button type="button" data-q-panel="visitor" aria-selected="true" class="q-panel-btn min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-bold bg-brand-600 text-white transition-all">
                    <?php echo tkt_e($isId ? '1. Halaman Visitor (Beli Tiket)' : '1. Visitor Queue & Checkout'); ?>
                </button>
                <button type="button" data-q-panel="admin" aria-selected="false" class="q-panel-btn min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-brand-500 transition-all">
                    <?php echo tkt_e($isId ? '2. Admin Panel (Stok & Monitor)' : '2. Admin Panel (Stock & Monitor)'); ?>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-2.5 flex-shrink-0">
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-card px-3 py-2 text-center">
                <span class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                    <?php echo tkt_e($isId ? 'Slot Aktif' : 'Active'); ?>
                </span>
                <strong class="text-base font-extrabold font-mono text-slate-950 dark:text-white">
                    <span id="q-stat-active">0</span>/<span id="q-stat-max">3</span>
                </strong>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-card px-3 py-2 text-center">
                <span class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                    <?php echo tkt_e($isId ? 'Waiting' : 'Waiting'); ?>
                </span>
                <strong id="q-stat-waiting" class="text-base font-extrabold font-mono text-brand-600 dark:text-brand-400">0</strong>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-card px-3 py-2 text-center">
                <span class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                    <?php echo tkt_e($isId ? 'Sisa Tiket' : 'Tickets Left'); ?>
                </span>
                <strong id="q-stat-remaining" class="text-base font-extrabold font-mono text-emerald-600 dark:text-emerald-400">85</strong>
            </div>
        </div>
    </div>

    <div id="q-alert-box" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <!-- ================= TAB 1: VISITOR VIEW ================= -->
    <div id="q-panel-visitor" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- LEFT: 4 VISITOR STATES (Idle -> Waiting -> Active Checkout -> E-Ticket Receipt) -->
            <div class="lg:col-span-7 space-y-5">
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 sm:p-6">
                    <!-- STATE 1: IDLE / JOIN -->
                    <div id="q-view-idle" class="space-y-4">
                        <div class="space-y-1">
                            <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">
                                <?php echo tkt_e($isId ? 'Masuk Antrean Pembelian Tiket' : 'Join Ticket Checkout Queue'); ?>
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                                <?php echo tkt_e($isId
                                    ? 'Maksimal 3 pembeli aktif bersamaan (3 menit checkout). Tab ke-4 otomatis masuk Waiting Room FIFO.'
                                    : 'At most 3 concurrent buyers in checkout (3-min timer). Tab #4 enters the FIFO Waiting Room automatically.'); ?>
                            </p>
                        </div>

                        <form id="q-join-form" class="space-y-3.5">
                            <div>
                                <label for="q-user-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    <?php echo tkt_e($isId ? 'Nama Lengkap Pembeli' : 'Buyer Full Name'); ?>
                                </label>
                                <input id="q-user-name" type="text" maxlength="45" required autocomplete="off" placeholder="<?php echo tkt_e($isId ? 'Contoh: Budi Santoso' : 'e.g. Alex Rivera'); ?>" class="tkt-input min-h-[44px]">
                            </div>
                            <button type="submit" id="q-join-btn" class="tkt-btn-primary w-full">
                                <?php echo tkt_icon('arrow-right', 'w-4 h-4'); ?>
                                <span><?php echo tkt_e($isId ? 'Masuk Antrean / Beli Tiket' : 'Enter Queue / Buy Tickets'); ?></span>
                            </button>
                        </form>

                        <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-tech-card/60 p-3.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                            <strong><?php echo tkt_e($isId ? 'Tips Demo 4 Tab:' : '4-Tab Demo Tip:'); ?></strong>
                            <?php echo tkt_e($isId
                                ? 'Buka halaman ini di 4 tab browser berbeda untuk menguji batas 3 pembeli aktif + tab ke-4 di Waiting Room.'
                                : 'Open 4 browser tabs to verify 3 active checkout slots and tab #4 entering the Waiting Room.'); ?>
                        </div>
                    </div>

                    <!-- STATE 2: WAITING ROOM -->
                    <div id="q-view-waiting" class="hidden space-y-5">
                        <div class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 dark:bg-amber-950/60 border border-amber-300 dark:border-amber-800 px-3 py-1 text-xs font-extrabold text-amber-800 dark:text-amber-300">
                            <?php echo tkt_icon('clock', 'w-3.5 h-3.5'); ?>
                            <span><?php echo tkt_e($isId ? 'Waiting Room Aktif (3/3 Penuh)' : 'Waiting Room (3/3 Busy)'); ?></span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-tech-card p-4 text-center">
                            <div>
                                <span class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    <?php echo tkt_e($isId ? 'Nomor Antrean' : 'Queue Number'); ?>
                                </span>
                                <div id="q-wait-ticket" class="text-2xl font-extrabold font-mono text-slate-950 dark:text-white mt-1">Q-0001</div>
                            </div>
                            <div>
                                <span class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    <?php echo tkt_e($isId ? 'Posisi Anda' : 'Your Position'); ?>
                                </span>
                                <div id="q-wait-position" class="text-2xl font-extrabold font-mono text-brand-600 dark:text-brand-400 mt-1">#1</div>
                            </div>
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-300 text-center">
                            <strong id="q-wait-name">-</strong> &bull;
                            <?php echo tkt_e($isId ? 'Antrean di depan Anda:' : 'Ahead of you:'); ?>
                            <strong id="q-wait-ahead" class="font-mono text-slate-950 dark:text-white">0</strong>
                        </p>
                        <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden" aria-hidden="true">
                            <div class="h-full w-2/3 bg-amber-500 rounded-full animate-pulse"></div>
                        </div>
                        <button type="button" id="q-btn-cancel-wait" class="tkt-btn-secondary w-full text-red-600 dark:text-red-400 border-red-200 dark:border-red-900">
                            <?php echo tkt_e($isId ? 'Keluar dari Antrean' : 'Leave Queue'); ?>
                        </button>
                    </div>

                    <!-- STATE 3: ACTIVE CHECKOUT -->
                    <div id="q-view-active" class="hidden space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 px-3 py-1 text-xs font-extrabold text-emerald-800 dark:text-emerald-300">
                                <?php echo tkt_icon('check', 'w-3.5 h-3.5'); ?>
                                <span><?php echo tkt_e($isId ? 'Giliran Anda • Slot' : 'Your Turn • Slot'); ?> <span id="q-active-slot">1</span>/3</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                <span><?php echo tkt_e($isId ? 'Sisa waktu:' : 'Time left:'); ?></span>
                                <strong id="q-active-timer" class="font-mono text-brand-600 dark:text-brand-400">03:00</strong>
                            </span>
                        </div>

                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                            <?php echo tkt_e($isId ? 'Halo' : 'Hello'); ?> <strong id="q-active-name" class="text-slate-950 dark:text-white">-</strong>
                            (<strong id="q-active-ticket" class="font-mono text-brand-600 dark:text-brand-400">Q-0001</strong>),
                            <?php echo tkt_e($isId ? 'pilih kategori & jumlah tiket (maks. 4 tiket/transaksi).' : 'pick ticket tier and quantity (max 4 per order).'); ?>
                        </p>

                        <form id="q-tx-form" class="space-y-3.5">
                            <div>
                                <label for="q-tx-ticket" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    <?php echo tkt_e($isId ? 'Kategori Tiket' : 'Ticket Category'); ?>
                                </label>
                                <select id="q-tx-ticket" class="tkt-input min-h-[44px]" required></select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="q-tx-qty" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                        <?php echo tkt_e($isId ? 'Jumlah (1–4 Tiket)' : 'Quantity (1–4)'); ?>
                                    </label>
                                    <input id="q-tx-qty" type="number" min="1" max="4" value="1" required class="tkt-input min-h-[44px] font-mono">
                                </div>
                                <div>
                                    <label for="q-tx-email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                        <?php echo tkt_e($isId ? 'Email E-Ticket' : 'E-Ticket Email'); ?>
                                    </label>
                                    <input id="q-tx-email" type="email" required placeholder="nama@email.com" class="tkt-input min-h-[44px]">
                                </div>
                            </div>

                            <div class="rounded-xl bg-slate-50 dark:bg-tech-card border border-slate-200 dark:border-slate-700 px-3.5 py-2.5 flex items-center justify-between text-xs font-bold">
                                <span class="text-slate-600 dark:text-slate-300"><?php echo tkt_e($isId ? 'Estimasi Total:' : 'Estimated Total:'); ?></span>
                                <span id="q-tx-total" class="font-mono text-sm text-brand-600 dark:text-brand-400">Rp 0</span>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
                                <button type="submit" id="q-complete-btn" class="tkt-btn-primary flex-1">
                                    <?php echo tkt_icon('check', 'w-4 h-4'); ?>
                                    <span><?php echo tkt_e($isId ? 'Bayar & Terbitkan E-Ticket' : 'Confirm & Issue E-Ticket'); ?></span>
                                </button>
                                <button type="button" id="q-btn-cancel-active" class="tkt-btn-secondary text-red-600 dark:text-red-400 border-red-200 dark:border-red-900">
                                    <?php echo tkt_e($isId ? 'Batalkan' : 'Cancel'); ?>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- STATE 4: E-TICKET RECEIPT -->
                    <div id="q-view-receipt" class="hidden space-y-4">
                        <div class="rounded-2xl border-2 border-emerald-500/60 bg-emerald-50/50 dark:bg-emerald-950/20 p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                                    <?php echo tkt_e($isId ? 'E-Ticket Terbit' : 'E-Ticket Issued'); ?>
                                </span>
                                <strong id="q-rec-code" class="text-base font-extrabold font-mono text-slate-950 dark:text-white">SYNK-XXXXXX</strong>
                            </div>
                            <dl id="q-rec-details" class="grid grid-cols-2 gap-2 text-xs"></dl>
                        </div>
                        <button type="button" id="q-btn-buy-again" class="tkt-btn-secondary w-full">
                            <?php echo tkt_e($isId ? 'Kembali ke Halaman Awal' : 'Back to Queue Home'); ?>
                        </button>
                    </div>
                </div>

                <!-- Explicit Live API Notice -->
                <div class="rounded-xl border border-amber-200/80 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/25 px-3.5 py-2.5 text-[11px] sm:text-xs text-amber-900 dark:text-amber-200 flex items-start gap-2.5">
                    <?php echo tkt_icon('info', 'w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5'); ?>
                    <p class="leading-relaxed">
                        <strong><?php echo tkt_e($isId ? 'Transparansi Live API:' : 'Live API Notice:'); ?></strong>
                        <?php echo tkt_e($isId
                            ? 'Nama pembeli, email demo E-Ticket, stok tiket, dan heartbeat tab disinkronkan via micro-API PHP 8.3 (/teknotools/api/queue.php) memakai flock() agar bebas overselling. Sesi idle terhapus otomatis dalam 25–180 detik.'
                            : 'Display names, demo order emails, ticket inventory, and tab heartbeats sync via our flock()-locked PHP API (/teknotools/api/queue.php) to prevent overselling. Idle sessions auto-expire in 25–180s.'); ?>
                        <a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['footer_privacy']); ?></a>
                    </p>
                </div>
            </div>

            <!-- RIGHT: LIVE TICKET INVENTORY -->
            <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Ketersediaan Tiket Konser (Live)' : 'Live Ticket Inventory'); ?>
                </h3>
                <div id="q-tickets-stock-list" class="space-y-2.5"></div>
            </div>
        </div>
    </div>

    <!-- ================= TAB 2: ADMIN PANEL ================= -->
    <div id="q-panel-admin" class="hidden space-y-5">
        <!-- Admin Login Box -->
        <div id="q-adm-login-box" class="max-w-md mx-auto rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 sm:p-6 space-y-4">
            <div class="space-y-1">
                <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Login Admin Panel Antrean' : 'Admin Dashboard Login'); ?>
                </h2>
                <p class="text-xs text-slate-600 dark:text-slate-300">
                    <?php echo tkt_e($isId ? 'Gunakan password demo bawaan: admin123' : 'Default demo password: admin123'); ?>
                </p>
            </div>
            <form id="q-adm-login-form" class="space-y-3">
                <div>
                    <label for="q-adm-password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                        <?php echo tkt_e($isId ? 'Password Admin' : 'Admin Password'); ?>
                    </label>
                    <input id="q-adm-password" type="password" required placeholder="admin123" class="tkt-input min-h-[44px]">
                </div>
                <button type="submit" id="q-adm-login-btn" class="tkt-btn-primary w-full">
                    <?php echo tkt_e($isId ? 'Masuk Dashboard Admin' : 'Open Admin Dashboard'); ?>
                </button>
            </form>
        </div>

        <!-- Admin Dashboard -->
        <div id="q-adm-dashboard" class="hidden space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Dashboard Stok Tiket & Antrean Live' : 'Live Stock, Queue & Orders Dashboard'); ?>
                </h2>
                <div class="flex flex-wrap gap-2">
                    <button type="button" id="q-adm-reset-queue" class="tkt-btn-secondary min-h-[38px] text-xs text-amber-700 dark:text-amber-300">
                        <?php echo tkt_e($isId ? 'Kosongkan Antrean' : 'Clear Queue Only'); ?>
                    </button>
                    <button type="button" id="q-adm-reset-all" class="min-h-[38px] px-3 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold">
                        <?php echo tkt_e($isId ? 'Reset Semua (Stok & Order)' : 'Reset All'); ?>
                    </button>
                    <button type="button" id="q-adm-logout" class="tkt-btn-secondary min-h-[38px] text-xs">
                        <?php echo tkt_e($isId ? 'Logout' : 'Logout'); ?>
                    </button>
                </div>
            </div>

            <!-- KPIs -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-3.5">
                    <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Sisa Tiket' : 'Remaining'); ?></p>
                    <p id="q-adm-kpi-rem" class="text-xl font-extrabold font-mono text-slate-950 dark:text-white mt-0.5">0</p>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-3.5">
                    <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Terjual' : 'Sold'); ?></p>
                    <p id="q-adm-kpi-sold" class="text-xl font-extrabold font-mono text-emerald-600 dark:text-emerald-400 mt-0.5">0</p>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-3.5">
                    <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Total Omzet' : 'Revenue'); ?></p>
                    <p id="q-adm-kpi-rev" class="text-base sm:text-lg font-extrabold font-mono text-brand-600 dark:text-brand-400 mt-0.5">Rp 0</p>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-3.5">
                    <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Antrean Live' : 'Live Queue'); ?></p>
                    <p id="q-adm-kpi-q" class="text-base sm:text-lg font-extrabold font-mono text-slate-950 dark:text-white mt-0.5">0/3 • 0</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Stock Management -->
                <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($isId ? 'Kelola Kuota Tiket' : 'Manage Ticket Quotas'); ?></h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse min-w-[440px]">
                            <thead>
                                <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                                    <th class="py-2 pr-2 font-bold"><?php echo tkt_e($isId ? 'Kategori' : 'Tier'); ?></th>
                                    <th class="py-2 pr-2 font-bold"><?php echo tkt_e($isId ? 'Terjual' : 'Sold'); ?></th>
                                    <th class="py-2 pr-2 font-bold"><?php echo tkt_e($isId ? 'Sisa' : 'Left'); ?></th>
                                    <th class="py-2 font-bold"><?php echo tkt_e($isId ? 'Kuota' : 'Quota'); ?></th>
                                </tr>
                            </thead>
                            <tbody id="q-adm-tickets-tbody" class="divide-y divide-slate-200 dark:divide-slate-800"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Active 3 + Waiting Room Kick -->
                <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 space-y-4">
                    <div class="space-y-2">
                        <h3 class="text-sm font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($isId ? '3 Slot Aktif' : 'Active Slots'); ?></h3>
                        <div id="q-adm-active-list" class="space-y-2 text-xs"></div>
                    </div>
                    <div class="space-y-2">
                        <h3 class="text-sm font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($isId ? 'Waiting Room' : 'Waiting Room'); ?></h3>
                        <div id="q-adm-waiting-list" class="space-y-2 text-xs"></div>
                    </div>
                </div>
            </div>

            <!-- Orders History -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($isId ? 'Riwayat E-Ticket Terjual' : 'Issued Orders History'); ?></h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse min-w-[540px]">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                                <th class="py-2 pr-2 font-bold"><?php echo tkt_e($isId ? 'Kode' : 'Code'); ?></th>
                                <th class="py-2 pr-2 font-bold"><?php echo tkt_e($isId ? 'Pembeli' : 'Buyer'); ?></th>
                                <th class="py-2 pr-2 font-bold"><?php echo tkt_e($isId ? 'Kategori' : 'Tier'); ?></th>
                                <th class="py-2 pr-2 font-bold">Qty</th>
                                <th class="py-2 font-bold">Total</th>
                            </tr>
                        </thead>
                        <tbody id="q-adm-orders-tbody" class="divide-y divide-slate-200 dark:divide-slate-800"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
