<?php
/**
 * TeknoTaxAI — Deterministic Tax Simulation API (POST /teknotaxai/api/simulate.php)
 *
 * Proteksi berlapis:
 * - POST JSON only + batas payload <= 16 KB
 * - Same-Origin & Sec-Fetch-Site check (khusus /api/*)
 * - Stateless HMAC CSRF (TTL 24 jam, minAge=0)
 * - SQLite RateLimiter (120 req/menit per IP terverifikasi CIDR Cloudflare)
 * - 0% penyimpanan angka keuangan pengguna; hanya telemetri agregat non-PII
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use TeknoTaxAI\Engine\TaxCalculationEngine;
use TeknoTaxAI\Rag\LocalJsonRetriever;
use TeknoTaxAI\Security\ClientIpResolver;
use TeknoTaxAI\Security\CsrfGuard;
use TeknoTaxAI\Security\RateLimiter;
use TeknoTaxAI\Storage\SqliteStore;

$startedAt = microtime(true);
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

$cfg = ttx_app_config();
$sec = $cfg['security'] ?? [];
$maxPayload = (int) ($sec['max_simulate_payload_bytes'] ?? 16384);

$rawBody = (string) file_get_contents('php://input');
if (strlen($rawBody) > $maxPayload) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'payload_too_large',
        'message'    => 'Request payload exceeds the maximum allowed size.',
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

$store = new SqliteStore();
$appKey = $store->getAppKey();
$csrf = new CsrfGuard($appKey);

// 1. Cek Same-Origin & Sec-Fetch-Site (khusus /api/*)
if (!$csrf->isSameOrigin($_SERVER, ttx_is_local_dev())) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'cross_origin_blocked',
        'message'    => 'Cross-origin API request rejected.',
    ], 403);
}

// 2. Cek Stateless HMAC CSRF Token (header X-CSRF-Token atau body csrf_token)
$headerToken = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? trim((string) $_SERVER['HTTP_X_CSRF_TOKEN']) : '';
$bodyToken = isset($payload['csrf_token']) ? trim((string) $payload['csrf_token']) : '';
$token = $headerToken !== '' ? $headerToken : $bodyToken;

$csrfCheck = $csrf->verifyToken(
    $token,
    (int) ($sec['simulate_min_age_seconds'] ?? 0),
    (int) ($sec['hmac_max_age_seconds'] ?? 86400),
    (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown')
);
if (!$csrfCheck['ok']) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => $csrfCheck['reason'] === 'expired' ? 'csrf_expired' : 'csrf_invalid',
        'reason'     => $csrfCheck['reason'],
        'message'    => 'Security token is invalid or expired. Please refresh the token and retry.',
    ], 403);
}

// 3. Validasi allowlist modul sebelum kalkulasi PHP & transaksi SQLite
$module = strtolower(trim((string) ($payload['module'] ?? 'umkm_vs_general')));
$lang = (isset($payload['lang']) && strtolower(trim((string) $payload['lang'])) === 'en') ? 'en' : 'id';
$input = isset($payload['input']) && is_array($payload['input']) ? $payload['input'] : $payload;

$allowedModules = [
    'umkm_vs_general',
    'nppn',
    'corporate_tax',
    'director_comp',
    'entity_comparison',
    'deductible_pkp',
    'full_planner',
];
if (!in_array($module, $allowedModules, true)) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'unknown_module',
        'message'    => 'Unknown simulation module requested.',
    ], 400);
}

// 4. Eksekusi Deterministic Tax Calculation Engine (pure PHP, tanpa menahan lock SQLite)
$engine = new TaxCalculationEngine(ttx_tax_rates(), $cfg);

switch ($module) {
    case 'umkm_vs_general':
        $result = $engine->umkmVsGeneral($input);
        break;

    case 'nppn':
        $result = $engine->nppn($input);
        break;

    case 'corporate_tax':
        $omzet = max(0.0, (float) ($input['omzet'] ?? 0.0));
        $profit = max(0.0, (float) ($input['fiscal_profit'] ?? ($input['profit'] ?? 0.0)));
        $result = $engine->corporateTax($omzet, $profit);
        break;

    case 'director_comp':
        $result = $engine->directorCompensation($input);
        break;

    case 'entity_comparison':
        $result = $engine->compareEntities($input);
        break;

    case 'deductible_pkp':
        $omzet = max(0.0, (float) ($input['omzet'] ?? 0.0));
        $isAlreadyPkp = (bool) ($input['is_already_pkp'] ?? false);
        $sellsLuxury = (bool) ($input['sells_luxury_goods'] ?? false);
        $entityType = strtolower(trim((string) ($input['entity_type'] ?? 'pt')));
        $rawExpenses = isset($input['expenses']) && is_array($input['expenses']) ? $input['expenses'] : [];
        $expenses = [];
        foreach (array_slice($rawExpenses, 0, 40) as $row) {
            if (!is_array($row) || !isset($row['id'])) {
                continue;
            }
            $expenses[] = [
                'id'     => (string) $row['id'],
                'amount' => max(0.0, (float) ($row['amount'] ?? 0.0)),
            ];
        }
        $result = $engine->deductibleAndPkp($omzet, $isAlreadyPkp, $sellsLuxury, $expenses, $entityType);
        $result['catalog'] = $engine->getDeductibleChecker()->listCatalog(
            isset($input['category']) ? (string) $input['category'] : null,
            isset($input['query']) ? (string) $input['query'] : null,
            $entityType
        );
        break;

    case 'full_planner':
    default:
        $result = $engine->runFullPlanner($input);
        break;
}

// 5. Auto-surface pasal hukum resmi sesuai cited_regulations hasil mesin PHP
$retriever = new LocalJsonRetriever();
$citedIds = isset($result['cited_regulations']) && is_array($result['cited_regulations'])
    ? array_map('strval', $result['cited_regulations'])
    : [];
$surfacedRaw = $retriever->findByIds($citedIds);
$surfaced = [];
foreach ($surfacedRaw as $doc) {
    $surfaced[] = [
        'id'              => (string) ($doc['id'] ?? ''),
        'regulation_id'   => (string) ($doc['regulation_id'] ?? ''),
        'article'         => (string) ($doc['article'] ?? ''),
        'hierarchy_level' => (string) ($doc['hierarchy_level'] ?? ''),
        'effective_date'  => (string) ($doc['effective_date'] ?? ''),
        'title'           => (string) ($lang === 'en' ? ($doc['title_en'] ?? $doc['title_id'] ?? '') : ($doc['title_id'] ?? '')),
        'summary'         => (string) ($lang === 'en' ? ($doc['summary_en'] ?? $doc['summary_id'] ?? '') : ($doc['summary_id'] ?? '')),
        'source_url'      => (string) ($doc['source_url'] ?? ''),
        'source_label'    => (string) ($doc['source_label'] ?? 'JDIH BPK RI'),
    ];
}

// 6. Single-transaction SQLite: Rate Limit (120 req/menit/IP) + telemetri agregat 0% PII
$latencyMs = (int) round((microtime(true) - $startedAt) * 1000.0);
$ipResolver = new ClientIpResolver();
$clientIp = $ipResolver->resolve($_SERVER, (bool) ($sec['trust_cloudflare_proxy'] ?? false));
$ipHash = $ipResolver->hashIp($clientIp, $appKey);

try {
    $limiter = new RateLimiter($store, $cfg['rate_limits'] ?? []);
    $rl = $limiter->consumeSimulateAndRecordTelemetry($ipHash, 'sim_' . $module, $lang, $latencyMs);
    if (!$rl['allowed']) {
        if (!headers_sent()) {
            header('Retry-After: ' . (int) $rl['retry_after']);
        }
        ttx_send_json([
            'ok'          => false,
            'error_code'  => 'rate_limited',
            'retry_after' => (int) $rl['retry_after'],
            'message'     => 'Too many simulation requests. Please wait a moment before trying again.',
        ], 429);
    }
} catch (Throwable $e) {
    // Jika ekstensi SQLite tidak tersedia pada lingkungan darurat, jangan bocorkan trace ke klien
    error_log('[TeknoTaxAI simulate rate_limit] ' . $e->getMessage());
}

ttx_send_json([
    'ok'                        => true,
    'module'                    => $module,
    'lang'                      => $lang,
    'latency_ms'                => $latencyMs,
    'result'                    => $result,
    'auto_surfaced_regulations' => $surfaced,
], 200);
