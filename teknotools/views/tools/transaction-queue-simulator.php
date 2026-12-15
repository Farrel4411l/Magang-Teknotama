<?php
/**
 * Tool #9 UI: Live FIFO Transaction Queue Simulator (Max 3 Active Slots)
 * Ported & styled for TeknoTools Light/Dark & Responsive Layout (PHP 8.3-strict)
 */
declare(strict_types=1);

$isId = ($lang === 'id');
$demoPackages = $isId
    ? [
        'Tiket Reguler - Rp 50.000',
        'Tiket VIP - Rp 120.000',
        'Paket Bundling (2 Orang) - Rp 90.000',
    ]
    : [
        'Standard Ticket - Rp 50,000',
        'VIP Pass - Rp 120,000',
        'Group Bundle (2 Pax) - Rp 90,000',
    ];
?>
<div id="tkt-queue-tool" class="space-y-6">
    <!-- Top Live Status & Stats Header -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <div class="inline-flex items-center gap-2 rounded-full bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-3 py-1 text-xs font-bold text-emerald-800 dark:text-emerald-300">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span><?php echo tkt_e($isId ? 'Live Queue Engine (Polling 2s)' : 'Live Queue Engine (2s Polling)'); ?></span>
            </div>
            <p class="text-xs text-slate-600 dark:text-slate-300">
                <?php echo tkt_e($isId
                    ? 'Maksimal 3 orang bertransaksi bersamaan. Tab ke-4 otomatis masuk ruang tunggu FIFO.'
                    : 'At most 3 concurrent active users. Tab #4 enters the FIFO Waiting Room automatically.'); ?>
            </p>
        </div>

        <div class="grid grid-cols-2 gap-3 flex-shrink-0">
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-card px-4 py-2.5 text-center min-w-[116px]">
                <span class="block text-[11px] font-bold text-slate-500 dark:text-slate-400">
                    <?php echo tkt_e($isId ? 'Slot Aktif' : 'Active Slots'); ?>
                </span>
                <strong class="text-lg font-extrabold font-mono text-slate-950 dark:text-white">
                    <span id="q-stat-active">0</span> / <span id="q-stat-max">3</span>
                </strong>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-card px-4 py-2.5 text-center min-w-[116px]">
                <span class="block text-[11px] font-bold text-slate-500 dark:text-slate-400">
                    <?php echo tkt_e($isId ? 'Mengantre' : 'Waiting'); ?>
                </span>
                <strong id="q-stat-waiting" class="text-lg font-extrabold font-mono text-brand-600 dark:text-brand-400">0</strong>
            </div>
        </div>
    </div>

    <!-- Dynamic Status Alert Banner -->
    <div id="q-alert-box" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <!-- Main 2-Column Interactive Workspace -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- LEFT PANEL: 3 User States (Idle -> Waiting -> Active) -->
        <div class="lg:col-span-7 space-y-5">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 sm:p-6">
                <!-- STATE 1: IDLE / JOIN QUEUE -->
                <div id="q-view-idle" class="space-y-4">
                    <div class="space-y-1">
                        <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">
                            <?php echo tkt_e($isId ? 'Masuk Sesi Antrean Transaksi' : 'Enter Transaction Queue'); ?>
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            <?php echo tkt_e($isId
                                ? 'Masukkan nama tampilan Anda. Jika 3 slot masih tersedia Anda langsung aktif; jika penuh Anda masuk ruang tunggu.'
                                : 'Enter a display name. If fewer than 3 slots are taken you enter checkout right away; otherwise you enter the waiting room.'); ?>
                        </p>
                    </div>

                    <form id="q-join-form" class="space-y-3.5">
                        <div>
                            <label for="q-user-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                <?php echo tkt_e($isId ? 'Nama Lengkap / Pemesan' : 'Participant Name'); ?>
                            </label>
                            <input
                                id="q-user-name"
                                type="text"
                                maxlength="40"
                                required
                                autocomplete="off"
                                placeholder="<?php echo tkt_e($isId ? 'Contoh: Budi Santoso' : 'e.g. Alex Rivera'); ?>"
                                class="tkt-input min-h-[44px]"
                            >
                        </div>
                        <button type="submit" id="q-join-btn" class="tkt-btn-primary w-full">
                            <?php echo tkt_icon('arrow-right', 'w-4 h-4'); ?>
                            <span><?php echo tkt_e($isId ? 'Masuk Antrean / Transaksi' : 'Join Queue / Checkout'); ?></span>
                        </button>
                    </form>

                    <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-tech-card/60 p-3.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        <strong><?php echo tkt_e($isId ? 'Tips Demo Multi-Tab:' : 'Multi-Tab Demo Tip:'); ?></strong>
                        <?php echo tkt_e($isId
                            ? 'Buka halaman ini di 4 tab browser sekaligus pada satu laptop. Tab ke-1 s.d. ke-3 mengisi Slot 1–3, sedangkan tab ke-4 otomatis masuk Ruang Tunggu.'
                            : 'Open this URL across 4 browser tabs on the same machine. Tabs 1–3 occupy active Slots 1–3 while tab #4 enters the Waiting Room.'); ?>
                    </div>
                </div>

                <!-- STATE 2: WAITING ROOM -->
                <div id="q-view-waiting" class="hidden space-y-5">
                    <div class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 dark:bg-amber-950/60 border border-amber-300 dark:border-amber-800 px-3 py-1 text-xs font-extrabold text-amber-800 dark:text-amber-300">
                        <?php echo tkt_icon('clock', 'w-3.5 h-3.5'); ?>
                        <span><?php echo tkt_e($isId ? 'Sedang Mengantre (Slot Penuh 3/3)' : 'In Waiting Room (3/3 Slots Busy)'); ?></span>
                    </div>

                    <div class="space-y-1">
                        <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">
                            <?php echo tkt_e($isId ? 'Anda Berada di Ruang Tunggu FIFO' : 'Waiting Room Active'); ?>
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                            <?php echo tkt_e($isId
                                ? 'Halaman ini tetap mengirim heartbeat dan otomatis memindahkan Anda ke form transaksi saat slot kosong.'
                                : 'Keep this tab open. You will automatically advance to checkout the moment any active slot frees up.'); ?>
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-tech-card p-4 text-center">
                        <div>
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <?php echo tkt_e($isId ? 'Nomor Antrean' : 'Queue Ticket'); ?>
                            </span>
                            <div id="q-wait-ticket" class="text-2xl font-extrabold font-mono text-slate-950 dark:text-white mt-1">A-000</div>
                        </div>
                        <div>
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <?php echo tkt_e($isId ? 'Posisi Anda' : 'Position'); ?>
                            </span>
                            <div id="q-wait-position" class="text-2xl font-extrabold font-mono text-brand-600 dark:text-brand-400 mt-1">#1</div>
                        </div>
                    </div>

                    <p class="text-xs text-slate-600 dark:text-slate-300 text-center">
                        <?php echo tkt_e($isId ? 'Pemesan:' : 'Name:'); ?>
                        <strong id="q-wait-name" class="text-slate-950 dark:text-white">-</strong>
                        &bull;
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

                <!-- STATE 3: ACTIVE TRANSACTION FORM -->
                <div id="q-view-active" class="hidden space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 px-3 py-1 text-xs font-extrabold text-emerald-800 dark:text-emerald-300">
                            <?php echo tkt_icon('check', 'w-3.5 h-3.5'); ?>
                            <span><?php echo tkt_e($isId ? 'Giliran Anda • Slot' : 'Your Turn • Slot'); ?> <span id="q-active-slot">1</span>/3</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-semibold text-slate-700 dark:text-slate-200">
                            <span><?php echo tkt_e($isId ? 'Sisa waktu:' : 'Time left:'); ?></span>
                            <strong id="q-active-timer" class="font-mono text-brand-600 dark:text-brand-400">02:00</strong>
                        </span>
                    </div>

                    <div class="space-y-1">
                        <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">
                            <?php echo tkt_e($isId ? 'Form Transaksi Aktif' : 'Active Transaction Form'); ?>
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                            <?php echo tkt_e($isId ? 'Halo' : 'Hello'); ?>
                            <strong id="q-active-name" class="text-slate-950 dark:text-white">-</strong>
                            (<?php echo tkt_e($isId ? 'Tiket' : 'Ticket'); ?> <strong id="q-active-ticket" class="font-mono text-brand-600 dark:text-brand-400">A-001</strong>),
                            <?php echo tkt_e($isId ? 'selesaikan simulasi transaksi sebelum timer berakhir.' : 'complete your simulated order before the session expires.'); ?>
                        </p>
                    </div>

                    <form id="q-tx-form" class="space-y-3.5">
                        <div>
                            <label for="q-tx-item" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                <?php echo tkt_e($isId ? 'Pilih Item Simulasi' : 'Select Demo Item'); ?>
                            </label>
                            <select id="q-tx-item" class="tkt-input min-h-[44px]" required>
                                <?php foreach ($demoPackages as $pkg): ?>
                                <option value="<?php echo tkt_e($pkg); ?>"><?php echo tkt_e($pkg); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="q-tx-qty" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                <?php echo tkt_e($isId ? 'Jumlah (Maks. 10)' : 'Quantity (Max 10)'); ?>
                            </label>
                            <input id="q-tx-qty" type="number" min="1" max="10" value="1" required class="tkt-input min-h-[44px] font-mono">
                        </div>

                        <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
                            <button type="submit" id="q-complete-btn" class="tkt-btn-primary flex-1">
                                <?php echo tkt_icon('check', 'w-4 h-4'); ?>
                                <span><?php echo tkt_e($isId ? 'Selesaikan Transaksi' : 'Complete Transaction'); ?></span>
                            </button>
                            <button type="button" id="q-btn-cancel-active" class="tkt-btn-secondary text-red-600 dark:text-red-400 border-red-200 dark:border-red-900">
                                <?php echo tkt_e($isId ? 'Batalkan' : 'Cancel'); ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Explicit Live API Data Flow Disclosure -->
            <div class="rounded-xl border border-amber-200/80 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/25 px-3.5 py-2.5 text-[11px] sm:text-xs text-amber-900 dark:text-amber-200 flex items-start gap-2.5">
                <?php echo tkt_icon('info', 'w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5'); ?>
                <p class="leading-relaxed">
                    <strong><?php echo tkt_e($isId ? 'Transparansi Live API:' : 'Live API Notice:'); ?></strong>
                    <?php echo tkt_e($isId
                        ? 'Nama tampilan antrean dan client ID tab sementara dikirim ke PHP micro-API TeknoTools (/teknotools/api/queue.php) agar sinkron antar-tab dengan kunci file flock(). Sesi otomatis bersih setelah 25–120 detik idle.'
                        : 'Your temporary queue display name and browser-tab client ID are synchronized via our flock()-locked PHP micro-API (/teknotools/api/queue.php). Idle sessions expire automatically in 25–120s.'); ?>
                    <a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['footer_privacy']); ?></a>
                </p>
            </div>
        </div>

        <!-- RIGHT PANEL: LIVE SLOTS, WAITING LIST, COMPLETED LOG -->
        <div class="lg:col-span-5 space-y-4">
            <!-- Active 3 Slots -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-extrabold text-slate-950 dark:text-white">
                        <?php echo tkt_e($isId ? 'Slot Transaksi Aktif (Maks. 3)' : 'Active Checkout Slots (Max 3)'); ?>
                    </h3>
                    <button type="button" id="q-btn-reset" class="text-xs font-bold text-red-600 dark:text-red-400 hover:underline px-2 py-1">
                        <?php echo tkt_e($isId ? 'Reset Demo' : 'Reset Demo'); ?>
                    </button>
                </div>
                <div id="q-active-slots-list" class="space-y-2"></div>
            </div>

            <!-- Waiting List -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Daftar Antrean Menunggu' : 'FIFO Waiting List'); ?>
                </h3>
                <ul id="q-waiting-list" class="space-y-2 text-xs"></ul>
            </div>

            <!-- Completed History -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Riwayat Transaksi Selesai' : 'Recent Completed Transactions'); ?>
                </h3>
                <ul id="q-completed-list" class="space-y-2 text-xs"></ul>
            </div>
        </div>
    </div>
</div>
