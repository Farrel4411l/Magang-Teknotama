<?php
/**
 * TeknoTools — Bilingual Custom 404 Handler (PHP 8.3-strict)
 *
 * Selalu mengirim HTTP 404 dan X-Robots-Tag: noindex, nofollow.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!headers_sent()) {
    http_response_code(404);
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}

$reqUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
$lang = (isset($tktLang) && in_array($tktLang, TKT_SUPPORTED_LANGS, true))
    ? $tktLang
    : (str_contains($reqUri, '/en/') ? 'en' : TKT_DEFAULT_LANG);

$t = $tktI18n[$lang];
$seo = [
    'lang'           => $lang,
    'title'          => $t['err_404_title'],
    'description'    => $t['err_404_desc'],
    'canonical'      => null,
    'alternates'     => [
        'id' => tkt_url('id'),
        'en' => tkt_url('en'),
    ],
    'noindex'        => true,
    'og_type'        => 'website',
    'og_image'       => TKT_CANONICAL_ORIGIN . TKT_BASE_PATH . '/assets/img/og-teknotools.webp',
    'schema'         => null,
    'active_nav'     => '',
    'page_scripts'   => [],
    'vendor_scripts' => [],
];

require TKT_TOOLS_ROOT . '/views/layouts/header.php';
?>
<section class="max-w-3xl mx-auto px-4 sm:px-6 py-16 sm:py-24 text-center">
    <div class="tkt-card p-8 sm:p-12 space-y-6">
        <div class="mx-auto w-14 h-14 rounded-2xl bg-brand-50 dark:bg-brand-950/60 border border-brand-200 dark:border-brand-800 text-brand-600 dark:text-brand-400 flex items-center justify-center">
            <?php echo tkt_icon('alert-circle', 'w-7 h-7'); ?>
        </div>
        <div class="space-y-3">
            <p class="text-xs font-extrabold uppercase tracking-widest text-brand-600 dark:text-brand-400">HTTP 404</p>
            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-950 dark:text-white"><?php echo tkt_e($t['err_404_h1']); ?></h1>
            <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 max-w-xl mx-auto leading-relaxed">
                <?php echo tkt_e($t['err_404_desc']); ?>
            </p>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <a href="<?php echo tkt_e(tkt_url($lang)); ?>" class="tkt-btn-primary">
                <?php echo tkt_icon('arrow-right', 'w-4 h-4'); ?>
                <span><?php echo tkt_e($t['err_404_btn']); ?></span>
            </a>
            <a href="<?php echo tkt_e(tkt_url($lang, 'request-tool')); ?>" class="tkt-btn-secondary">
                <span><?php echo tkt_e($t['hero_cta_request']); ?></span>
            </a>
        </div>
    </div>
</section>
<?php
require TKT_TOOLS_ROOT . '/views/layouts/footer.php';
