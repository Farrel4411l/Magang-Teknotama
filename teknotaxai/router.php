<?php
/**
 * TeknoTaxAI — Bilingual Front Controller (PHP 8.3-strict)
 *
 * Melayani 8 pasang rute bilingual (ID & EN) tanpa duplikasi template.
 * Halaman HTML publik TIDAK pernah memblokir Sec-Fetch-Site: cross-site
 * agar pengunjung dari Google Search / WhatsApp tetap masuk 200 OK.
 */

declare(strict_types=1);

// Blokir akses langsung HTTP ke router.php (selain rewrite internal Apache/LiteSpeed atau dev-router)
$reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
if (
    PHP_SAPI !== 'cli'
    && !defined('TTX_ROUTER_INTERNAL')
    && preg_match('#/router\.php(?:$|\?)#i', $reqUri) === 1
) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('403 Forbidden');
}

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/i18n.php';

use TeknoTaxAI\Ai\FailoverLLMClient;
use TeknoTaxAI\Engine\DeductibleChecker;
use TeknoTaxAI\Rag\LocalJsonRetriever;
use TeknoTaxAI\Security\ClientIpResolver;
use TeknoTaxAI\Security\CsrfGuard;
use TeknoTaxAI\Security\RateLimiter;
use TeknoTaxAI\Security\TurnstileVerifier;
use TeknoTaxAI\Seo\MetaBuilder;
use TeknoTaxAI\Storage\SqliteStore;

$lang = (isset($_GET['lang']) && strtolower((string) $_GET['lang']) === 'en') ? 'en' : 'id';
$rawRoute = isset($_GET['route']) ? trim((string) $_GET['route'], '/') : '';

// Pemetaan path bersih per bahasa -> routeKey kanonik & file view
$routeMap = [
    'id' => [
        ''                              => ['key' => 'home',           'view' => 'landing.php'],
        'planner'                       => ['key' => 'planner',        'view' => 'planner.php'],
        'simulators'                    => ['key' => 'simulators',     'view' => 'simulators/index.php'],
        'simulators/umkm-vs-umum'       => ['key' => 'sim_umkm',       'view' => 'simulators/umkm-vs-umum.php'],
        'simulators/badan-usaha'        => ['key' => 'sim_entity',     'view' => 'simulators/badan-usaha.php'],
        'simulators/deductible-checker' => ['key' => 'sim_deductible', 'view' => 'simulators/deductible-checker.php'],
        'regulasi'                      => ['key' => 'regulations',    'view' => 'regulasi.php'],
        'privacy-disclaimer'            => ['key' => 'privacy',        'view' => 'privacy-disclaimer.php'],
    ],
    'en' => [
        ''                              => ['key' => 'home',           'view' => 'landing.php'],
        'planner'                       => ['key' => 'planner',        'view' => 'planner.php'],
        'simulators'                    => ['key' => 'simulators',     'view' => 'simulators/index.php'],
        'simulators/msme-vs-general'    => ['key' => 'sim_umkm',       'view' => 'simulators/umkm-vs-umum.php'],
        'simulators/business-entity'    => ['key' => 'sim_entity',     'view' => 'simulators/badan-usaha.php'],
        'simulators/deductible-checker' => ['key' => 'sim_deductible', 'view' => 'simulators/deductible-checker.php'],
        'regulations'                   => ['key' => 'regulations',    'view' => 'regulasi.php'],
        'privacy-disclaimer'            => ['key' => 'privacy',        'view' => 'privacy-disclaimer.php'],
    ],
];

// Fallback 301 jika entah bagaimana alias EN masuk langsung ke router
$enAliases = [
    'regulasi'                => 'regulations',
    'simulators/umkm-vs-umum' => 'sim_umkm',
    'simulators/badan-usaha'  => 'sim_entity',
];
if ($lang === 'en' && isset($enAliases[$rawRoute])) {
    $qs = isset($_SERVER['QUERY_STRING']) ? '' : '';
    $target = ttx_route_url($enAliases[$rawRoute], 'en');
    if (!headers_sent()) {
        header('Location: ' . $target, true, 301);
    }
    exit;
}

if (!isset($routeMap[$lang][$rawRoute])) {
    $GLOBALS['ttx_404_lang'] = $lang;
    require __DIR__ . '/404.php';
    exit;
}

$matched = $routeMap[$lang][$rawRoute];
$routeKey = $matched['key'];
$viewFile = __DIR__ . '/views/' . $matched['view'];

if (!is_file($viewFile)) {
    $GLOBALS['ttx_404_lang'] = $lang;
    require __DIR__ . '/404.php';
    exit;
}

$appConfig = ttx_app_config();
$taxRates = ttx_tax_rates();
$meta = MetaBuilder::forRoute($routeKey, $lang);

// Terbitkan token CSRF HMAC stateless untuk disisipkan di <meta name="ttx-csrf">
$store = new SqliteStore();
$csrfGuard = new CsrfGuard($store->getAppKey());
$csrfToken = $csrfGuard->issueToken((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'));

// Data kontekstual siap pakai per halaman (0% data dummy)
$viewData = [
    'lang'       => $lang,
    'route_key'  => $routeKey,
    'app_config' => $appConfig,
    'tax_rates'  => $taxRates,
    'csrf_token' => $csrfToken,
    'meta'       => $meta,
];

if ($routeKey === 'regulations' || $routeKey === 'home') {
    $retriever = new LocalJsonRetriever();
    $viewData['active_regulations'] = $retriever->getActiveDocuments();
}
if ($routeKey === 'sim_deductible') {
    $checker = new DeductibleChecker($taxRates);
    $viewData['deductible_catalog'] = $checker->listCatalog(null, null, 'pt');
}
if ($routeKey === 'planner') {
    $turnstile = new TurnstileVerifier();
    $viewData['ai_configured'] = FailoverLLMClient::fromSecrets()->isConfigured();
    $viewData['turnstile_site_key'] = $turnstile->isRequired() ? ttx_secret('TURNSTILE_SITE_KEY', '') : '';
    $viewData['hitl_webhook_enabled'] = trim(ttx_secret('HITL_WEBHOOK_URL', '')) !== '';
    $dailyCapDefault = max(1, (int) ($appConfig['rate_limits']['ai_per_day_per_ip'] ?? 5));
    try {
        $ipRes = new ClientIpResolver();
        $cIp = $ipRes->resolve($_SERVER, (bool) ($appConfig['security']['trust_cloudflare_proxy'] ?? false));
        $ipH = $ipRes->hashIp($cIp, $store->getAppKey());
        $lim = new RateLimiter($store, $appConfig['rate_limits'] ?? []);
        $viewData['chat_quota'] = $lim->peekAiQuota($ipH);
    } catch (Throwable $ignored) {
        $viewData['chat_quota'] = [
            'ip_daily_remaining'        => $dailyCapDefault,
            'ip_daily_cap'              => $dailyCapDefault,
            'ip_hourly_remaining'       => $dailyCapDefault,
            'global_requests_remaining' => max(1, (int) ($appConfig['rate_limits']['ai_global_daily_requests'] ?? 80)),
            'exhausted'                 => false,
        ];
    }
}

if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
    $robotsDirective = (string) ($meta['robots'] ?? '');
    if (str_contains($robotsDirective, 'noindex')) {
        header('X-Robots-Tag: ' . $robotsDirective);
    }
}

ob_start();
require $viewFile;
$contentHtml = (string) ob_get_clean();

require __DIR__ . '/views/layout.php';
