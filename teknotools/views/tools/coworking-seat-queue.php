<?php
/**
 * Tool #10 UI: Co-Working Desk Booking Queue Simulator (Ported from coworking-queuepunyaclau)
 * PHP 8.3-strict
 */
declare(strict_types=1);

$isId = ($lang === 'id');
?>
<div id="tkt-cw-tool" class="space-y-6">
    <!-- Top Identity, Name Customization, & Reset Bar -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 min-w-0">
            <span id="cw-user-badge" class="inline-flex items-center gap-1.5 rounded-full bg-white dark:bg-tech-card border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-xs font-extrabold text-slate-800 dark:text-slate-200 self-start">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span id="cw-user-label"><?php echo tkt_e($isId ? 'Memuat identitas sesi...' : 'Loading session ID...'); ?></span>
            </span>

            <form id="cw-name-form" class="flex items-center gap-2">
                <label for="cw-name-input" class="sr-only"><?php echo tkt_e($isId ? 'Ubah Nama Pemesan' : 'Display Name'); ?></label>
                <input
                    id="cw-name-input"
                    type="text"
                    maxlength="32"
                    placeholder="<?php echo tkt_e($isId ? 'Ganti nama Anda...' : 'Custom display name...'); ?>"
                    class="tkt-input min-h-[40px] py-1.5 text-xs w-44 sm:w-48"
                >
                <button type="submit" class="tkt-btn-secondary min-h-[40px] py-1.5 px-3 text-xs">
                    <?php echo tkt_e($isId ? 'Pakai Nama' : 'Set Name'); ?>
                </button>
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" id="cw-leave-btn" class="tkt-btn-secondary min-h-[40px] py-1.5 px-3 text-xs">
                <?php echo tkt_e($isId ? 'Keluar / Ulang Giliran' : 'Leave / Rejoin'); ?>
            </button>
        </div>
    </div>

    <!-- Turn Status Banner -->
    <div id="cw-status-banner" role="status" aria-live="polite" class="rounded-2xl border border-amber-200 dark:border-amber-900/60 bg-amber-50 dark:bg-amber-950/30 px-4 py-3.5 text-xs sm:text-sm font-semibold text-amber-900 dark:text-amber-200">
        <?php echo tkt_e($isId ? 'Menghubungkan ke server antrean co-working...' : 'Connecting to coworking queue server...'); ?>
    </div>

    <!-- Dynamic Notice Alert -->
    <div id="cw-feedback-box" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <!-- Main 10 Desks Grid + Live Monitor -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 space-y-4">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white">
                        <?php echo tkt_e($isId ? 'Daftar 10 Meja Fokus Tersedia' : '10 Focus Desks Availability'); ?>
                    </h2>
                    <span id="cw-free-count" class="text-xs font-bold text-slate-500 dark:text-slate-400"></span>
                </div>

                <div id="cw-tables-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3"></div>
            </div>

            <!-- Explicit Live API Data Flow Disclosure -->
            <div class="rounded-xl border border-amber-200/80 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/25 px-3.5 py-2.5 text-[11px] sm:text-xs text-amber-900 dark:text-amber-200 flex items-start gap-2.5">
                <?php echo tkt_icon('info', 'w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5'); ?>
                <p class="leading-relaxed">
                    <strong><?php echo tkt_e($isId ? 'Transparansi Live API:' : 'Live API Notice:'); ?></strong>
                    <?php echo tkt_e($isId
                        ? 'Nama tampilan, status pilihan meja, dan heartbeat tab sementara diproses oleh PHP 8.3 micro-API (/teknotools/api/coworking-queue.php) memakai flock() agar aman dari double-booking. Sesi idle terhapus otomatis setelah 12–30 detik.'
                        : 'Participant display names, desk reservations, and tab heartbeats sync through our flock()-locked PHP micro-API (/teknotools/api/coworking-queue.php). Idle sessions expire automatically in 12–30s.'); ?>
                    <a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['footer_privacy']); ?></a>
                </p>
            </div>
        </div>

        <!-- Right Monitor Panel -->
        <aside class="lg:col-span-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-4 sm:p-5 space-y-5">
            <h2 class="text-base font-extrabold text-slate-950 dark:text-white">
                <?php echo tkt_e($isId ? 'Monitor Ruang Tunggu (Live)' : 'Live Queue Monitor'); ?>
            </h2>

            <div class="space-y-2">
                <p class="text-xs font-bold text-slate-700 dark:text-slate-300">
                    <?php echo tkt_e($isId ? 'Sedang Memilih Meja' : 'Active Selectors'); ?>
                    (<span id="cw-active-count" class="font-mono text-brand-600 dark:text-brand-400">0</span>/3):
                </p>
                <div id="cw-active-list" class="flex flex-wrap gap-1.5 text-xs"></div>
            </div>

            <div class="space-y-2">
                <p class="text-xs font-bold text-slate-700 dark:text-slate-300">
                    <?php echo tkt_e($isId ? 'Daftar Antrean Menunggu' : 'Waiting Room Queue'); ?>
                    (<span id="cw-queue-count" class="font-mono text-brand-600 dark:text-brand-400">0</span>):
                </p>
                <div id="cw-queue-list" class="flex flex-wrap gap-1.5 text-xs"></div>
            </div>

            <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-tech-card/60 p-3 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                <strong><?php echo tkt_e($isId ? 'Tips Demo 4 Tab:' : '4-Tab Test Tip:'); ?></strong>
                <?php echo tkt_e($isId
                    ? 'Buka halaman ini di 4 tab sekaligus. Tab 1–3 bisa langsung booking meja, sedangkan tab ke-4 masuk antrean hingga salah satu selesai atau timeout 30 detik.'
                    : 'Open 4 tabs simultaneously: tabs 1–3 receive booking access while tab #4 waits until a user books or reaches the 30s turn timeout.'); ?>
            </div>

            <!-- Admin Reset Panel (PIN 123) -->
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-card/60 p-3.5 space-y-2.5">
                <p class="text-xs font-extrabold text-slate-900 dark:text-white">
                    <?php echo tkt_e($isId ? 'Akses Admin (Reset ke 0)' : 'Admin Access (Reset to 0)'); ?>
                </p>
                <form id="cw-adm-login-form" class="flex gap-2">
                    <input id="cw-adm-pin" type="password" required placeholder="<?php echo tkt_e($isId ? 'PIN Admin (123)' : 'Admin PIN (123)'); ?>" class="tkt-input min-h-[38px] py-1 text-xs font-mono flex-1">
                    <button type="submit" id="cw-adm-login-btn" class="tkt-btn-secondary min-h-[38px] px-3 py-1 text-xs font-bold">
                        <?php echo tkt_e($isId ? 'Masuk' : 'Unlock'); ?>
                    </button>
                </form>
                <div id="cw-adm-panel" class="hidden space-y-2">
                    <button type="button" id="cw-reset-btn" class="w-full inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition-colors">
                        <?php echo tkt_e($isId ? 'Hapus Data ke 0 (Reset Sistem)' : 'Reset Data to 0'); ?>
                    </button>
                </div>
            </div>
        </aside>
    </div>
</div>
