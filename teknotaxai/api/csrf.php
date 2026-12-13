<?php
/**
 * TeknoTaxAI — Stateless HMAC CSRF Token Endpoint (GET /teknotaxai/api/csrf.php)
 *
 * Wajib mengirim Cache-Control: no-store, private + cek Same-Origin / Sec-Fetch-Site
 * agar token HMAC tidak pernah ikut ter-cache oleh browser atau CDN/Cloudflare.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use TeknoTaxAI\Security\CsrfGuard;
use TeknoTaxAI\Storage\SqliteStore;

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
CsrfGuard::applyNoStoreHeaders();
if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
}

if ($method !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode([
        'ok'         => false,
        'error_code' => 'method_not_allowed',
        'message'    => 'Only GET is allowed.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$cfg = ttx_app_config();
$store = new SqliteStore();
$csrf = new CsrfGuard($store->getAppKey());

if (!$csrf->isSameOrigin($_SERVER, ttx_is_local_dev())) {
    http_response_code(403);
    echo json_encode([
        'ok'         => false,
        'error_code' => 'cross_origin_blocked',
        'message'    => 'Cross-origin requests are not permitted.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
$token = $csrf->issueToken($ua);
$ttl = (int) ($cfg['security']['hmac_max_age_seconds'] ?? 86400);

echo json_encode([
    'ok'          => true,
    'csrf_token'  => $token,
    'ttl_seconds' => $ttl,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
