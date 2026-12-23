<?php
/**
 * Tool #11 View: KasirKu POS v2.0 — Bilingual Catalog Launcher (PHP 8.3-strict)
 * Note: Strictly zero <details> tags here so audit-seo.php FAQ count matches JSON-LD 1:1.
 */
declare(strict_types=1);

$isId = ($lang === 'id');
$privacyUrl = tkt_url($lang, tkt_trust_slug($lang, 'privacy-policy'));
?>
<div id="tkt-kasirku-launcher" class="space-y-6">
    <!-- Primary Launch CTA Bar -->
    <div class="rounded-2xl border border-sky-200/80 dark:border-sky-800/70 bg-gradient-to-br from-sky-50 via-white to-slate-50 dark:from-sky-950/40 dark:via-slate-900 dark:to-slate-900 p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div class="space-y-2 max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300">
                <?php echo tkt_e($isId ? 'KasirKu POS v2.0 • PHP 8.3 Server-Native • ID / EN' : 'KasirKu POS v2.0 • Server-Native PHP 8.3 • ID / EN'); ?>
            </p>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-950 dark:text-white leading-snug">
                <?php echo tkt_e($isId ? 'Siap Digunakan untuk Kafe, Restoran, & Toko Retail' : 'Ready for Cafes, Restaurants, & Retail Stores'); ?>
            </h2>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                <?php echo tkt_e($isId ? 'Aplikasi kasir penuh dibuka di halaman mandiri (/teknotools/kasirku/) dengan antarmuka layar penuh, mode terang/gelap, dukungan ID/EN, dan database multi-cabang terisolasi.' : 'The full POS workspace opens at /teknotools/kasirku/ with a distraction-free interface, light/dark themes, ID/EN switching, and isolated multi-branch storage.'); ?>
            </p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-shrink-0">
            <a
                href="/teknotools/kasirku/login.php"
                data-kasirku-launch="login"
                class="tkt-btn-primary min-h-[44px] px-5 justify-center whitespace-nowrap"
            >
                <?php echo tkt_icon('store', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? 'Buka Aplikasi KasirKu' : 'Launch KasirKu App'); ?></span>
                <?php echo tkt_icon('arrow-right', 'w-4 h-4'); ?>
            </a>
            <a
                href="/teknotools/kasirku/register.php"
                data-kasirku-launch="register"
                class="tkt-btn-secondary min-h-[44px] px-5 justify-center whitespace-nowrap"
            >
                <?php echo tkt_icon('plus', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($isId ? 'Daftar Toko Baru Gratis' : 'Register New Store'); ?></span>
            </a>
        </div>
    </div>

    <!-- 2-Column Capability Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 p-5 space-y-3">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-brand-50 dark:bg-brand-950/60 border border-brand-200/70 dark:border-brand-900 text-brand-600 dark:text-brand-400 flex items-center justify-center flex-shrink-0">
                    <?php echo tkt_icon('receipt', 'w-4 h-4'); ?>
                </span>
                <h3 class="text-base font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Mode Kasir Makanan / Kafe' : 'Cafe & Food Service Mode'); ?>
                </h3>
            </div>
            <ul class="space-y-2 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                <li class="flex items-start gap-2">
                    <?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5'); ?>
                    <span><?php echo tkt_e($isId ? 'Catat nama pelanggan atau nomor meja dan tahan pesanan (held orders) saat antrean padat.' : 'Record customer or table labels and park orders (held orders) during peak rush hours.'); ?></span>
                </li>
                <li class="flex items-start gap-2">
                    <?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5'); ?>
                    <span><?php echo tkt_e($isId ? 'Cetak struk adaptif thermal 58mm / 80mm hingga A4 lengkap dengan logo dan QRIS toko.' : 'Print adaptive 58mm / 80mm thermal receipts up to A4 with custom footer notes and QRIS.'); ?></span>
                </li>
                <li class="flex items-start gap-2">
                    <?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5'); ?>
                    <span><?php echo tkt_e($isId ? 'Hitung otomatis PPN, diskon proporsional per item, biaya tambahan, dan kembalian tunai.' : 'Automatic VAT, proportional item discounts, extra fees, and cash change calculation.'); ?></span>
                </li>
            </ul>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 p-5 space-y-3">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-950/60 border border-sky-200/70 dark:border-sky-900 text-sky-600 dark:text-sky-400 flex items-center justify-center flex-shrink-0">
                    <?php echo tkt_icon('shield-check', 'w-4 h-4'); ?>
                </span>
                <h3 class="text-base font-extrabold text-slate-950 dark:text-white">
                    <?php echo tkt_e($isId ? 'Mode Kasir Barang / Retail' : 'Retail & Inventory Mode'); ?>
                </h3>
            </div>
            <ul class="space-y-2 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                <li class="flex items-start gap-2">
                    <?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5'); ?>
                    <span><?php echo tkt_e($isId ? 'Dukungan pencarian SKU / barcode, restock atomik, dan riwayat mutasi stok per cabang.' : 'SKU / barcode lookup, atomic restocking, and branch-level stock movement logs.'); ?></span>
                </li>
                <li class="flex items-start gap-2">
                    <?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5'); ?>
                    <span><?php echo tkt_e($isId ? 'Nomor invoice harian berurutan (INV-YYYYMMDD-0001) dengan pencegahan duplikasi checkout.' : 'Sequential daily invoices (INV-YYYYMMDD-0001) with checkout idempotency protection.'); ?></span>
                </li>
                <li class="flex items-start gap-2">
                    <?php echo tkt_icon('check', 'w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5'); ?>
                    <span><?php echo tkt_e($isId ? 'Laporan omzet bersih, HPP, laba kotor, void lintas hari, dan ekspor CSV aman (CWE-1236).' : 'Net sales, COGS, gross profit, cross-day void adjustments, and CWE-1236-safe CSV export.'); ?></span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Compact RBAC Access Table -->
    <div class="space-y-3">
        <h3 class="text-sm sm:text-base font-extrabold text-slate-950 dark:text-white">
            <?php echo tkt_e($isId ? 'Ringkasan Hak Akses Staf (RBAC)' : 'Staff Role Permissions (RBAC)'); ?>
        </h3>
        <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
            <table class="w-full min-w-[480px] text-left text-xs sm:text-sm border-collapse">
                <thead class="bg-slate-100/90 dark:bg-slate-800/80 text-slate-700 dark:text-slate-200">
                    <tr>
                        <th class="px-4 py-3 font-bold"><?php echo tkt_e($isId ? 'Fitur Operasional' : 'Capability'); ?></th>
                        <th class="px-3 py-3 font-bold text-center">Owner</th>
                        <th class="px-3 py-3 font-bold text-center">Admin</th>
                        <th class="px-3 py-3 font-bold text-center"><?php echo tkt_e($isId ? 'Kasir' : 'Cashier'); ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                    <tr>
                        <td class="px-4 py-2.5"><?php echo tkt_e($isId ? 'Transaksi POS, held orders, cetak struk, & modal kas hari ini' : 'POS checkout, held orders, receipts, & today opening cash'); ?></td>
                        <td class="px-3 py-2.5 text-center font-semibold text-emerald-700 dark:text-emerald-400"><?php echo tkt_e($isId ? 'Ya' : 'Yes'); ?></td>
                        <td class="px-3 py-2.5 text-center font-semibold text-emerald-700 dark:text-emerald-400"><?php echo tkt_e($isId ? 'Ya' : 'Yes'); ?></td>
                        <td class="px-3 py-2.5 text-center font-semibold text-emerald-700 dark:text-emerald-400"><?php echo tkt_e($isId ? 'Ya' : 'Yes'); ?></td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5"><?php echo tkt_e($isId ? 'Produk, restock, void transaksi, laporan HPP, & profil toko' : 'Products, restock, voids, COGS reports, & store settings'); ?></td>
                        <td class="px-3 py-2.5 text-center font-semibold text-emerald-700 dark:text-emerald-400"><?php echo tkt_e($isId ? 'Ya' : 'Yes'); ?></td>
                        <td class="px-3 py-2.5 text-center font-semibold text-emerald-700 dark:text-emerald-400"><?php echo tkt_e($isId ? 'Ya' : 'Yes'); ?></td>
                        <td class="px-3 py-2.5 text-center text-slate-400">—</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5"><?php echo tkt_e($isId ? 'Manajemen staf & cabang baru' : 'Staff accounts & new store branches'); ?></td>
                        <td class="px-3 py-2.5 text-center font-semibold text-emerald-700 dark:text-emerald-400"><?php echo tkt_e($isId ? 'Penuh' : 'Full'); ?></td>
                        <td class="px-3 py-2.5 text-center font-semibold text-sky-700 dark:text-sky-400"><?php echo tkt_e($isId ? 'Kasir Saja' : 'Cashier Only'); ?></td>
                        <td class="px-3 py-2.5 text-center text-slate-400">—</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Server Web App Privacy & Data Notice -->
    <div class="rounded-2xl border border-sky-200 dark:border-sky-900/80 bg-sky-50/70 dark:bg-sky-950/30 p-4 flex items-start gap-3">
        <span class="text-sky-700 dark:text-sky-300 flex-shrink-0 mt-0.5">
            <?php echo tkt_icon('info', 'w-4 h-4'); ?>
        </span>
        <p class="text-xs sm:text-sm text-sky-950 dark:text-sky-100 leading-relaxed">
            <strong><?php echo tkt_e($isId ? 'Transparansi Aplikasi Web (Server):' : 'Server Web App Notice:'); ?></strong>
            <?php if ($isId): ?>
                Data akun, toko, produk, stok, foto produk/QRIS, dan transaksi disimpan terisolasi di server TeknoTools (<code class="font-mono text-xs">/teknotools/kasirku/</code>) agar bisa diakses lintas perangkat dan multi-staf. Halaman aplikasi bersifat privat (<code class="font-mono text-xs">noindex</code>). Pelajari selengkapnya di <a href="<?php echo tkt_e($privacyUrl); ?>" class="font-bold underline hover:text-sky-700 dark:hover:text-white">Kebijakan Privasi</a>.
            <?php else: ?>
                Store accounts, products, inventory, uploaded product/QRIS images, and transactions are stored in isolated server storage under <code class="font-mono text-xs">/teknotools/kasirku/</code> for multi-device and staff access. All app pages send <code class="font-mono text-xs">noindex</code> headers. Read more in our <a href="<?php echo tkt_e($privacyUrl); ?>" class="font-bold underline hover:text-sky-700 dark:hover:text-white">Privacy Policy</a>.
            <?php endif; ?>
        </p>
    </div>
</div>
