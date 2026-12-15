<?php
/**
 * Tool #11 UI: Group Registration Queue (Max 3 People per Transaction)
 * Ported & hardened from Web_Tech1_SistemAntrianpunyaivandi (PHP 8.3-strict)
 */
declare(strict_types=1);

$isId = ($lang === 'id');
?>
<div id="tkt-group-queue-tool" class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- LEFT PANEL: REGISTRATION FORM -->
        <div class="lg:col-span-5 space-y-4">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
                <div class="space-y-1">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 dark:bg-brand-950/60 border border-brand-200 dark:border-brand-800 px-3 py-1 text-[11px] font-extrabold text-brand-700 dark:text-brand-300">
                        <?php echo tkt_icon('shield-check', 'w-3.5 h-3.5'); ?>
                        <span><?php echo tkt_e($isId ? 'Aturan Baku: 1x Transaksi Maks. 3 Orang' : 'Rule: Max 3 People / Transaction'); ?></span>
                    </span>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white pt-1">
                        <?php echo tkt_e($isId ? 'Ambil Tiket Antrean Kelompok' : 'Issue Group Queue Ticket'); ?>
                    </h2>
                </div>

                <div id="gq-alert" role="alert" class="hidden rounded-xl border px-3.5 py-2.5 text-xs sm:text-sm font-semibold"></div>

                <form id="gq-form" class="space-y-3.5" novalidate>
                    <div>
                        <label for="gq-leader-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            <?php echo tkt_e($isId ? 'Nama Pendaftar Utama' : 'Primary Registrant Name'); ?>
                        </label>
                        <input
                            id="gq-leader-name"
                            type="text"
                            maxlength="50"
                            required
                            autocomplete="off"
                            placeholder="<?php echo tkt_e($isId ? 'Contoh: Rina Wijaya' : 'e.g. Rina Wijaya'); ?>"
                            class="tkt-input min-h-[44px]"
                        >
                    </div>

                    <div>
                        <label for="gq-group-size" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            <?php echo tkt_e($isId ? 'Jumlah Orang (1 – 3 Orang per Transaksi)' : 'Group Size (1 – 3 People per Tx)'); ?>
                        </label>
                        <input
                            id="gq-group-size"
                            type="number"
                            min="1"
                            max="3"
                            value="1"
                            required
                            class="tkt-input min-h-[44px] font-mono"
                        >
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            <?php echo tkt_e($isId ? 'Coba isi 4 untuk menguji penolakan batas maksimal.' : 'Try entering 4 to verify server/client rejection.'); ?>
                        </p>
                    </div>

                    <button type="submit" id="gq-submit-btn" class="tkt-btn-primary w-full">
                        <?php echo tkt_icon('plus', 'w-4 h-4'); ?>
                        <span><?php echo tkt_e($isId ? 'Ambil Tiket Antrean' : 'Get Queue Ticket'); ?></span>
                    </button>
                </form>
            </div>

            <!-- Explicit Live API Data Flow Disclosure -->
            <div class="rounded-xl border border-amber-200/80 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/25 px-3.5 py-2.5 text-[11px] sm:text-xs text-amber-900 dark:text-amber-200 flex items-start gap-2.5">
                <?php echo tkt_icon('info', 'w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5'); ?>
                <p class="leading-relaxed">
                    <strong><?php echo tkt_e($isId ? 'Transparansi Live API:' : 'Live API Notice:'); ?></strong>
                    <?php echo tkt_e($isId
                        ? 'Nama pendaftar dan jumlah peserta dikirim ke micro-API PHP 8.3 (/teknotools/api/group-queue.php) untuk validasi aturan 1–3 orang serta penomoran kode tiket atomik (maks 100 entri demo).'
                        : 'Registrant names and group counts are sent to our PHP 8.3 micro-API (/teknotools/api/group-queue.php) to enforce the 1–3 person rule and sequential ticket locking (capped at 100 demo entries).'); ?>
                    <a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['footer_privacy']); ?></a>
                </p>
            </div>
        </div>

        <!-- RIGHT PANEL: QUEUE TABLE & SUMMARY -->
        <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
                <div class="space-y-0.5">
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white">
                        <?php echo tkt_e($isId ? 'Daftar Antrean Terbit' : 'Issued Group Queue List'); ?>
                    </h2>
                    <p id="gq-summary" class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                        <?php echo tkt_e($isId ? 'Total transaksi: 0 | Total peserta: 0 orang' : 'Total transactions: 0 | Total participants: 0'); ?>
                    </p>
                </div>

                <button type="button" id="gq-reset-btn" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition-colors">
                    <?php echo tkt_e($isId ? 'Reset Antrean' : 'Reset Queue'); ?>
                </button>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left text-xs border-collapse min-w-[460px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-tech-card text-slate-700 dark:text-slate-200 border-b border-slate-200 dark:border-slate-800">
                            <th class="px-3 py-2.5 font-extrabold"><?php echo tkt_e($isId ? 'Kode' : 'Code'); ?></th>
                            <th class="px-3 py-2.5 font-extrabold"><?php echo tkt_e($isId ? 'Nama' : 'Name'); ?></th>
                            <th class="px-3 py-2.5 font-extrabold"><?php echo tkt_e($isId ? 'Jumlah' : 'Count'); ?></th>
                            <th class="px-3 py-2.5 font-extrabold"><?php echo tkt_e($isId ? 'Kategori' : 'Tier'); ?></th>
                            <th class="px-3 py-2.5 font-extrabold"><?php echo tkt_e($isId ? 'Waktu' : 'Time'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="gq-tbody" class="divide-y divide-slate-200 dark:divide-slate-800">
                        <tr>
                            <td colspan="5" class="px-3 py-5 text-center text-slate-500 dark:text-slate-400">
                                <?php echo tkt_e($isId ? 'Memuat data antrean...' : 'Loading queue data...'); ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
