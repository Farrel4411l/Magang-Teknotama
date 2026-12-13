<?php
/**
 * TeknoTaxAI — Bilingual Custom 404 Page (HTTP 404 + X-Robots-Tag: noindex, nofollow)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/i18n.php';

use TeknoTaxAI\Security\CsrfGuard;
use TeknoTaxAI\Storage\SqliteStore;

$reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
$lang = 'id';
if (isset($GLOBALS['ttx_404_lang']) && $GLOBALS['ttx_404_lang'] === 'en') {
    $lang = 'en';
} elseif (preg_match('#^/teknotaxai/en(?:/|$)#i', $reqUri) === 1) {
    $lang = 'en';
}

if (!headers_sent()) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
}

$appConfig = ttx_app_config();
$store = new SqliteStore();
$csrfToken = (new CsrfGuard($store->getAppKey()))->issueToken((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'));

$routeKey = 'error_404';
$meta = [
    'route_key'   => 'error_404',
    'lang'        => $lang,
    'html_lang'   => $lang === 'en' ? 'en' : 'id',
    'og_locale'   => $lang === 'en' ? 'en_US' : 'id_ID',
    'title'       => $lang === 'en' ? '404 Page Not Found | TeknoTaxAI' : '404 Halaman Tidak Ditemukan | TeknoTaxAI',
    'description' => ttx_t('err404_sub', $lang),
    'robots'      => 'noindex, nofollow',
    'canonical'   => ttx_canonical_url('home', $lang),
    'hreflang_id' => ttx_canonical_url('home', 'id'),
    'hreflang_en' => ttx_canonical_url('home', 'en'),
    'hreflang_x'  => ttx_canonical_url('home', 'id'),
    'json_ld'     => null,
];

$viewData = [
    'lang'       => $lang,
    'route_key'  => $routeKey,
    'app_config' => $appConfig,
    'csrf_token' => $csrfToken,
    'meta'       => $meta,
];

ob_start();
?>
<section class="py-16 sm:py-24">
  <div class="mx-auto max-w-2xl px-4 sm:px-6 text-center">
    <div class="inline-flex items-center gap-2 rounded-full border border-amber-200 bg-amber-50 px-3.5 py-1 text-xs font-semibold text-amber-800">
      HTTP 404
    </div>
    <h1 class="mt-4 text-3xl sm:text-4xl font-bold tracking-tight text-slate-900">
      <?= ttx_e(ttx_t('err404_h1', $lang)) ?>
    </h1>
    <p class="mt-3 text-base text-slate-600 leading-relaxed">
      <?= ttx_e(ttx_t('err404_sub', $lang)) ?>
    </p>
    <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
      <a href="<?= ttx_e(ttx_route_url('home', $lang)) ?>" class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 transition">
        <?= ttx_e(ttx_t('err404_cta', $lang)) ?>
      </a>
      <a href="<?= ttx_e(ttx_route_url('simulators', $lang)) ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
        <?= ttx_e(ttx_t('nav_sim_hub', $lang)) ?>
      </a>
    </div>
  </div>
</section>
<?php
$contentHtml = (string) ob_get_clean();

require __DIR__ . '/views/layout.php';
