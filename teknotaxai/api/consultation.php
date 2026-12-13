<?php
/**
 * TeknoTaxAI — Optional HITL Consultation Webhook Endpoint (POST /teknotaxai/api/consultation.php)
 *
 * - Default Mode A (client_handoff_only): Jika HITL_WEBHOOK_URL kosong, langsung mengembalikan HTTP 503
 *   bersih tanpa panggilan jaringan keluar & tanpa data dummy.
 * - Jika HITL_WEBHOOK_URL dikonfigurasi (Mode B): wajib https:// publik (anti-SSRF), timeout ketat (5s/10s),
 *   CSRF HMAC + Same-Origin + rate limit 5/jam/IP, & 0% penyimpanan PII kontak di SQLite.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use TeknoTaxAI\Security\ClientIpResolver;
use TeknoTaxAI\Security\CsrfGuard;
use TeknoTaxAI\Security\RateLimiter;
use TeknoTaxAI\Storage\SqliteStore;

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method !== 'POST') {
    if (!headers_sent()) {
        header('Allow: POST');
    }
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'method_not_allowed',
        'message'    => 'Only POST JSON requests are allowed.',
    ], 405);
}

$rawBody = (string) file_get_contents('php://input');
if (strlen($rawBody) > 8192) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'payload_too_large',
        'message'    => 'Payload exceeds 8 KB limit.',
    ], 413);
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'invalid_json',
        'message'    => 'Request body must be valid JSON.',
    ], 400);
}

$cfg = ttx_app_config();
$sec = $cfg['security'] ?? [];
$store = new SqliteStore();
$appKey = $store->getAppKey();
$csrf = new CsrfGuard($appKey);

if (!$csrf->isSameOrigin($_SERVER, ttx_is_local_dev())) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'cross_origin_blocked',
        'message'    => 'Cross-origin request rejected.',
    ], 403);
}

$headerToken = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? trim((string) $_SERVER['HTTP_X_CSRF_TOKEN']) : '';
$bodyToken = isset($payload['csrf_token']) ? trim((string) $payload['csrf_token']) : '';
$token = $headerToken !== '' ? $headerToken : $bodyToken;

$csrfCheck = $csrf->verifyToken(
    $token,
    (int) ($sec['chat_min_age_seconds'] ?? 1),
    (int) ($sec['hmac_max_age_seconds'] ?? 86400),
    (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown')
);
if (!$csrfCheck['ok']) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => $csrfCheck['reason'] === 'expired' ? 'csrf_expired' : 'csrf_invalid',
        'reason'     => $csrfCheck['reason'],
        'message'    => 'Security token is invalid or expired.',
    ], 403);
}

$lang = (isset($payload['lang']) && strtolower(trim((string) $payload['lang'])) === 'en') ? 'en' : 'id';

// Cek ketersediaan HITL_WEBHOOK_URL sebelum melakukan apa pun ke luar
$webhookUrl = trim(ttx_secret('HITL_WEBHOOK_URL', ''));
if ($webhookUrl === '') {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'webhook_not_configured',
        'mode'       => 'client_handoff_only',
        'message'    => $lang === 'en'
            ? 'Direct server webhook is not configured. Please use the Copy Brief button to share your non-PII summary with a licensed tax consultant.'
            : 'Webhook server langsung belum dikonfigurasi. Silakan gunakan tombol Salin Ringkasan Skenario untuk dibagikan langsung ke konsultan pajak Anda.',
    ], 503);
}

// Validasi anti-SSRF ketat: wajib https:// + host publik non-private
$parts = parse_url($webhookUrl);
$scheme = strtolower((string) ($parts['scheme'] ?? ''));
$host = strtolower((string) ($parts['host'] ?? ''));
$isValidPublicHttps = ($scheme === 'https' && $host !== '' && $host !== 'localhost' && !str_ends_with($host, '.local'));
if ($isValidPublicHttps) {
    $resolvedIps = gethostbynamel($host);
    if (!is_array($resolvedIps) || $resolvedIps === []) {
        $isValidPublicHttps = false;
    } else {
        foreach ($resolvedIps as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                $isValidPublicHttps = false;
                break;
            }
        }
    }
}
if (!$isValidPublicHttps) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'invalid_webhook_configuration',
        'message'    => 'Configured webhook endpoint failed HTTPS public origin security check.',
    ], 503);
}

// Rate limit 5 submissions / hour / IP
$ipResolver = new ClientIpResolver();
$clientIp = $ipResolver->resolve($_SERVER, (bool) ($sec['trust_cloudflare_proxy'] ?? false));
$ipHash = $ipResolver->hashIp($clientIp, $appKey);
try {
    $limiter = new RateLimiter($store, $cfg['rate_limits'] ?? []);
    $rl = $limiter->consumeWindow('hitl', $ipHash, 3600, 5);
    if (!$rl['allowed']) {
        if (!headers_sent()) {
            header('Retry-After: ' . (int) $rl['retry_after']);
        }
        ttx_send_json([
            'ok'          => false,
            'error_code'  => 'rate_limited',
            'retry_after' => (int) $rl['retry_after'],
            'message'     => $lang === 'en' ? 'Consultation submission limit reached.' : 'Batas pengajuan konsultasi per jam tercapai.',
        ], 429);
    }
} catch (Throwable $ignored) {
}

if (empty($payload['consent_accepted'])) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'consent_required',
        'message'    => $lang === 'en' ? 'Please accept the UU PDP consent box.' : 'Harap setujui pernyataan privasi UU PDP.',
    ], 400);
}

$contactHandle = trim((string) ($payload['contact_handle'] ?? ''));
$briefSummary = trim((string) ($payload['brief_summary'] ?? ''));
if ($contactHandle === '' || mb_strlen($contactHandle, 'UTF-8') > 120 || $briefSummary === '' || mb_strlen($briefSummary, 'UTF-8') > 1500) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'invalid_consultation_fields',
        'message'    => $lang === 'en'
            ? 'Please enter a valid contact handle (<=120 chars) and scenario brief (<=1500 chars).'
            : 'Harap isi kontak aktif (maks 120 karakter) dan ringkasan skenario (maks 1.500 karakter).',
    ], 400);
}

if (!function_exists('curl_init')) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'curl_unavailable',
        'message'    => 'Server cURL extension is unavailable.',
    ], 503);
}

$forwardJson = json_encode([
    'source'         => 'TeknoTaxAI',
    'bundle_version' => (string) ($cfg['bundle_version'] ?? 'v2026.12'),
    'lang'           => $lang,
    'contact_handle' => $contactHandle,
    'preferred_time' => substr(trim((string) ($payload['preferred_time'] ?? '')), 0, 80),
    'brief_summary'  => $briefSummary,
    'submitted_at'   => gmdate('c'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

$ch = curl_init($webhookUrl);
if ($ch === false) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'webhook_init_failed',
        'message'    => 'Unable to initialize webhook client.',
    ], 502);
}

curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $forwardJson,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
]);

curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);
curl_close($ch);

if ($err !== '' || $httpCode < 200 || $httpCode >= 300) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'webhook_delivery_failed',
        'message'    => $lang === 'en'
            ? 'Consultation webhook could not be reached right now. Please copy your brief instead.'
            : 'Webhook konsultasi sedang gagal dihubungi. Silakan gunakan tombol Salin Ringkasan sebagai cadangan.',
    ], 502);
}

try {
    $store->recordTelemetry('hitl_webhook', $lang, 0);
} catch (Throwable $ignored) {
}

ttx_send_json([
    'ok'      => true,
    'mode'    => 'webhook_delivered',
    'message' => $lang === 'en'
        ? 'Your non-PII tax brief has been forwarded to the licensed tax partner channel.'
        : 'Ringkasan skenario (non-PII) telah diteruskan ke kanal konsultan pajak mitra.',
], 200);
