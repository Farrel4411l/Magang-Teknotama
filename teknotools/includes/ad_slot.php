<?php
/**
 * TeknoTools — Centralized AdSlot Component (AdSense-Ready, PHP 8.3-strict)
 *
 * Saat ADS_ENABLED === false, komponen ini sengaja tidak menghasilkan markup
 * agar halaman tetap bersih dan bebas ruang kosong mengganggu.
 * Saat ADS_ENABLED === true, wrapper menyediakan min-height anti-CLS dan
 * jarak aman >= 24px (my-6 / my-8) dari tombol aksi utama.
 */

declare(strict_types=1);

function tkt_render_ad_slot(string $placement, string $lang, array $i18n): void
{
    if (!ADS_ENABLED) {
        return;
    }

    $minHeightMap = [
        'hub_mid'      => 'min-h-[100px] sm:min-h-[110px]',
        'after_result' => 'min-h-[260px]',
        'editorial'    => 'min-h-[250px]',
    ];
    $minH = $minHeightMap[$placement] ?? 'min-h-[120px]';
    $label = $i18n[$lang]['ad_label'] ?? 'Advertisement';
    ?>
    <aside
        aria-label="<?php echo tkt_e($label); ?>"
        data-ad-placement="<?php echo tkt_e($placement); ?>"
        class="my-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-100/70 dark:bg-slate-900/50 p-4 text-center flex flex-col items-center justify-center <?php echo tkt_e($minH); ?>"
    >
        <span class="text-[10px] font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500 mb-2">
            <?php echo tkt_e($label); ?>
        </span>
        <!-- Slot AdSense diisi saat publisher jaringan iklan aktif (client: <?php echo tkt_e(TKT_ADSENSE_CLIENT); ?>) -->
    </aside>
    <?php
}
