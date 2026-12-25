<?php
/**
 * TeknoTools — User Account & Credit Wallet Dashboard (/id/akun/ & /en/account/)
 * noindex, follow | disable_ads = true
 */
declare(strict_types=1);

$isId = ($lang === 'id');
$ledger = [];
try {
    $ledger = tkt_auth_get_ledger(tkt_auth_pdo(), (int) $tktCurrentUser['id'], 20);
} catch (Throwable $e) {
    $ledger = [];
}

$reasonLabels = [
    'welcome_bonus'   => $isId ? 'Bonus Sambutan Daftar Akun' : 'Welcome Signup Bonus',
    'purchase'        => $isId ? 'Pembelian Paket Kredit' : 'Credit Pack Purchase',
    'pro_refill'      => $isId ? 'Pengisian Kuota Bulanan Pro' : 'Monthly Pro Refill',
    'tool_usage'      => $isId ? 'Pemakaian AI PR & KOL Audit' : 'AI PR & KOL Audit Run',
    'upstream_refund' => $isId ? 'Pengembalian Otomatis (Error Server AI)' : 'Auto-Refund (AI Upstream Error)',
];
$tierLabel = strtoupper((string) ($tktCurrentUser['tier'] ?? 'free'));
$dssUrl = tkt_tool_url($lang, $tktActiveTools['ai-pr-kol-dss'] ?? ['id' => 'ai-pr-kol-dss', 'slugs' => ['id' => 'strategi-pr-kol-ai', 'en' => 'ai-pr-kol-strategist']]);
?>
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8">
    <header class="tkt-card p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4 min-w-0">
            <div class="w-12 h-12 rounded-2xl bg-brand-50 dark:bg-brand-950/60 border border-brand-200 dark:border-brand-900 text-brand-600 dark:text-brand-400 flex items-center justify-center flex-shrink-0">
                <?php echo tkt_icon('user', 'w-6 h-6'); ?>
            </div>
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-950 dark:text-white truncate">
                    <?php echo tkt_e($tktCurrentUser['display_name']); ?>
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 truncate">
                    <?php echo tkt_e($tktCurrentUser['email']); ?>
                </p>
            </div>
        </div>
        <button type="button" id="tkt-logout-btn" class="tkt-btn-secondary min-h-[42px] text-xs px-4 flex-shrink-0">
            <?php echo tkt_icon('log-out', 'w-4 h-4'); ?>
            <span><?php echo tkt_e($t['nav_logout']); ?></span>
        </button>
    </header>

    <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="tkt-card p-5 space-y-1">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Saldo Kredit AI' : 'AI Credit Balance'); ?></p>
            <p class="text-3xl font-extrabold text-emerald-700 dark:text-emerald-400 flex items-center gap-2">
                <?php echo tkt_icon('coins', 'w-6 h-6'); ?>
                <span><?php echo (int) ($tktCurrentUser['credits_balance'] ?? 0); ?></span>
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? '1 kredit = 1x audit AI lengkap' : '1 credit = 1 full AI audit'); ?></p>
        </div>

        <div class="tkt-card p-5 space-y-1">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Status Paket' : 'Current Tier'); ?></p>
            <p class="text-2xl font-extrabold text-slate-950 dark:text-white flex items-center gap-2">
                <?php echo tkt_icon('crown', 'w-5 h-5 text-amber-500'); ?>
                <span><?php echo tkt_e($tierLabel); ?></span>
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                <?php echo tkt_e(!empty($tktCurrentUser['is_pro'])
                    ? ($isId ? 'Bebas iklan aktif' : 'Ad-free mode active')
                    : ($isId ? 'Upgrade ke Pro untuk bebas iklan' : 'Upgrade to Pro for ad-free access')); ?>
            </p>
        </div>

        <div class="tkt-card p-5 flex flex-col justify-between gap-3">
            <button type="button" id="tkt-account-upgrade-btn" class="tkt-btn-primary w-full min-h-[42px] justify-center text-xs">
                <?php echo tkt_e($isId ? 'Upgrade Pro / Isi Kredit' : 'Upgrade Pro / Buy Credits'); ?>
            </button>
            <div class="flex gap-2">
                <a href="<?php echo tkt_e($dssUrl); ?>" class="tkt-btn-secondary flex-1 min-h-[40px] justify-center text-xs">AI PR &amp; KOL</a>
                <a href="/teknotools/kasirku/login.php" class="tkt-btn-secondary flex-1 min-h-[40px] justify-center text-xs">KasirKu POS</a>
            </div>
        </div>
    </section>

    <section class="tkt-card p-6 space-y-4">
        <h2 class="text-base sm:text-lg font-extrabold text-slate-950 dark:text-white">
            <?php echo tkt_e($isId ? 'Riwayat Mutasi Kredit' : 'Credit Ledger History'); ?>
        </h2>
        <?php if (count($ledger) === 0): ?>
        <p class="text-sm text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Belum ada transaksi kredit.' : 'No credit activity yet.'); ?></p>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[460px] text-left text-xs sm:text-sm border-collapse">
                <thead class="border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="py-2.5 pr-3 font-bold"><?php echo tkt_e($isId ? 'Keterangan' : 'Description'); ?></th>
                        <th class="py-2.5 px-3 font-bold text-right"><?php echo tkt_e($isId ? 'Perubahan' : 'Delta'); ?></th>
                        <th class="py-2.5 px-3 font-bold text-right"><?php echo tkt_e($isId ? 'Saldo Akhir' : 'Balance'); ?></th>
                        <th class="py-2.5 pl-3 font-bold text-right"><?php echo tkt_e($isId ? 'Waktu (UTC)' : 'Time (UTC)'); ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    <?php foreach ($ledger as $row):
                        $delta = (int) ($row['delta'] ?? 0);
                        $rKey = (string) ($row['reason'] ?? '');
                        $rLabel = $reasonLabels[$rKey] ?? $rKey;
                    ?>
                    <tr>
                        <td class="py-2.5 pr-3 text-slate-700 dark:text-slate-200 font-medium"><?php echo tkt_e($rLabel); ?></td>
                        <td class="py-2.5 px-3 text-right font-mono font-bold <?php echo $delta >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'; ?>">
                            <?php echo ($delta >= 0 ? '+' : '') . $delta; ?>
                        </td>
                        <td class="py-2.5 px-3 text-right font-mono text-slate-700 dark:text-slate-200"><?php echo (int) ($row['balance_after'] ?? 0); ?></td>
                        <td class="py-2.5 pl-3 text-right text-xs text-slate-500 dark:text-slate-400"><?php echo tkt_e(gmdate('Y-m-d H:i', (int) ($row['created_at'] ?? 0))); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</div>
