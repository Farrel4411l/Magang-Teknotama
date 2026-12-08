<?php
/**
 * TeknoTools — Optional Halus B2B CTA (Khusus Tool IT Relevan)
 * PHP 8.3-strict
 */

declare(strict_types=1);

if (empty($matchedTool['cta_teknotama'])) {
    return;
}
$t = $tktI18n[$lang];
?>
<aside class="rounded-3xl bg-gradient-to-br from-tech-dark via-[#19101c] to-tech-card text-white border border-brand-900/60 p-6 sm:p-8 shadow-lg">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="space-y-2 max-w-2xl">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-brand-400">
                <?php echo tkt_icon('shield-check', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($t['cta_it_badge']); ?></span>
            </span>
            <h2 class="text-lg sm:text-2xl font-extrabold text-white"><?php echo tkt_e($t['cta_it_title']); ?></h2>
            <p class="text-sm text-slate-300 leading-relaxed"><?php echo tkt_e($t['cta_it_desc']); ?></p>
        </div>
        <div class="flex-shrink-0">
            <a
                href="/jasa-firewall-keamanan-jaringan-vpn.html?ref=teknotools-dns-ssl"
                data-tkt-cta="<?php echo tkt_e($matchedTool['id']); ?>"
                class="tkt-btn-primary whitespace-nowrap"
            >
                <span><?php echo tkt_e($t['cta_it_btn']); ?></span>
                <?php echo tkt_icon('arrow-right', 'w-4 h-4'); ?>
            </a>
        </div>
    </div>
</aside>
