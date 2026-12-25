<?php
/**
 * TeknoTools — Centralized Smart AdSlot Component (AdSense-Ready, PHP 8.3-strict)
 *
 * Aturan keamanan UX & kebijakan AdSense:
 * - Tidak pernah merender iklan pada halaman noindex (404/auth/account), halaman disable_ads (pricing),
 *   area aplikasi POS (/kasirku/), maupun untuk pelanggan Pro/Business aktif (Ad-Free).
 * - Tidak pernah merender kotak kosong selama ID unit data-ad-slot pada TKT_AD_SLOTS masih kosong.
 * - Mengunci min-height untuk anti-CLS dan memberi jarak aman >= 24px (my-7) dari tombol aksi utama.
 */

declare(strict_types=1);

function tkt_should_show_ads(array $seo = [], ?array $currentUser = null): bool
{
    if (!defined('ADS_ENABLED') || !ADS_ENABLED) {
        return false;
    }
    if (!empty($seo['noindex']) || !empty($seo['disable_ads'])) {
        return false;
    }
    if (is_array($currentUser) && !empty($currentUser['is_pro'])) {
        return false;
    }
    return defined('TKT_ADSENSE_CLIENT') && trim((string) TKT_ADSENSE_CLIENT) !== '';
}

function tkt_render_ad_slot(string $placement, string $lang, array $i18n, array $seo = [], ?array $currentUser = null): void
{
    if (!tkt_should_show_ads($seo, $currentUser)) {
        return;
    }

    $slots = defined('TKT_AD_SLOTS') && is_array(TKT_AD_SLOTS) ? TKT_AD_SLOTS : [];
    $slotId = trim((string) ($slots[$placement] ?? ''));
    if ($slotId === '') {
        return;
    }

    $label = $i18n[$lang]['ad_label'] ?? 'Advertisement';
    $client = (string) TKT_ADSENSE_CLIENT;

    if ($placement === 'desktop_left' || $placement === 'desktop_right') {
        $isLeft = ($placement === 'desktop_left');
        $posClass = $isLeft
            ? 'left-[calc((100vw-1280px)/2-180px)]'
            : 'right-[calc((100vw-1280px)/2-180px)]';
        ?>
        <aside
            aria-label="<?php echo tkt_e($label); ?>"
            data-ad-placement="<?php echo tkt_e($placement); ?>"
            class="hidden min-[1600px]:flex flex-col items-center fixed top-24 z-20 w-[160px] <?php echo tkt_e($posClass); ?>"
        >
            <span class="text-[10px] font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500 mb-1.5 select-none">
                <?php echo tkt_e($label); ?>
            </span>
            <div class="w-[160px] min-h-[600px] rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/40 overflow-hidden flex items-center justify-center">
                <ins class="adsbygoogle"
                     style="display:inline-block;width:160px;height:600px"
                     data-ad-client="<?php echo tkt_e($client); ?>"
                     data-ad-slot="<?php echo tkt_e($slotId); ?>"></ins>
                <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
            </div>
        </aside>
        <?php
        return;
    }

    $minHeightMap = [
        'hub_mid'      => 'min-h-[100px] sm:min-h-[110px]',
        'after_result' => 'min-h-[250px]',
        'editorial'    => 'min-h-[120px] sm:min-h-[250px]',
    ];
    $minH = $minHeightMap[$placement] ?? 'min-h-[120px]';
    ?>
    <aside
        aria-label="<?php echo tkt_e($label); ?>"
        data-ad-placement="<?php echo tkt_e($placement); ?>"
        class="my-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-100/70 dark:bg-slate-900/50 p-4 text-center flex flex-col items-center justify-center overflow-hidden <?php echo tkt_e($minH); ?>"
    >
        <span class="text-[10px] font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500 mb-2 select-none">
            <?php echo tkt_e($label); ?>
        </span>
        <ins class="adsbygoogle"
             style="display:block;width:100%"
             data-ad-client="<?php echo tkt_e($client); ?>"
             data-ad-slot="<?php echo tkt_e($slotId); ?>"
             data-ad-format="auto"
             data-full-width-responsive="true"></ins>
        <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
    </aside>
    <?php
}
