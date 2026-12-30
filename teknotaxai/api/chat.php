<?php
/**
 * TeknoTaxAI — Grounded AI Tax Chat Endpoint (POST /teknotaxai/api/chat.php)
 *
 * Keamanan & FinOps berlapis:
 * - Same-Origin + Sec-Fetch-Site: cross-site block
 * - Stateless HMAC CSRF (minAge=1s, TTL 24h) + Consent checkbox wajib
 * - Optional Cloudflare Turnstile verifier
 * - Batas payload <= 16 KB, message <= 1200 chars, server-side clamp history[] maks 6 giliran terakhir
 * - Per-IP hourly/daily + global daily kill-switch (200 req & 500k tokens/hari) dengan fallback estimasi karakter
 * - 0% penyimpanan teks chat di server (telemetri agregat saja)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use TeknoTaxAI\Ai\FailoverLLMClient;
use TeknoTaxAI\Ai\OpenAICompatibleClient;
use TeknoTaxAI\Ai\ResponseVerifier;
use TeknoTaxAI\Ai\TaxChatService;
use TeknoTaxAI\Rag\LocalJsonRetriever;
use TeknoTaxAI\Security\AntiEvasionGuardrail;
use TeknoTaxAI\Security\ClientIpResolver;
use TeknoTaxAI\Security\CsrfGuard;
use TeknoTaxAI\Security\PiiMasker;
use TeknoTaxAI\Security\RateLimiter;
use TeknoTaxAI\Security\TurnstileVerifier;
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
        'message'    => 'Chat request payload exceeds the 16 KB security limit.',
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

// 1. Same-Origin & Sec-Fetch-Site protection
if (!$csrf->isSameOrigin($_SERVER, ttx_is_local_dev())) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'cross_origin_blocked',
        'message'    => 'Cross-origin chat request rejected.',
    ], 403);
}

// 2. Stateless HMAC CSRF check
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
        'message'    => 'Security token is invalid, expired, or submitted too quickly.',
    ], 403);
}

$lang = (isset($payload['lang']) && strtolower(trim((string) $payload['lang'])) === 'en') ? 'en' : 'id';

// 3. Mandatory UU PDP consent checkbox
if (empty($payload['consent_accepted'])) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'consent_required',
        'message'    => $lang === 'en'
            ? 'Please check the UU PDP consent box before starting chat.'
            : 'Harap centang persetujuan privasi UU PDP sebelum mengirim pertanyaan.',
    ], 400);
}

// 3b. Server-side Honeypot Anti-Bot Guard (0 tokens spent)
$honeypotVal = trim((string) ($payload['website_hp'] ?? ''));
if ($honeypotVal !== '') {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'bot_detected',
        'message'    => $lang === 'en'
            ? 'Automated spam submission rejected.'
            : 'Permintaan otomatis (spam/bot) ditolak.',
    ], 403);
}

// 4. Resolve client IP (Cloudflare CIDR verified) & verify optional Turnstile
$ipResolver = new ClientIpResolver();
$clientIp = $ipResolver->resolve($_SERVER, (bool) ($sec['trust_cloudflare_proxy'] ?? false));
$ipHash = $ipResolver->hashIp($clientIp, $appKey);

$turnstile = new TurnstileVerifier();
$tsCheck = $turnstile->verify((string) ($payload['turnstile_token'] ?? ''), $clientIp);
if (!$tsCheck['ok']) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'turnstile_failed',
        'reason'     => $tsCheck['reason'],
        'message'    => $lang === 'en'
            ? 'Bot verification failed. Please reload the Turnstile check and try again.'
            : 'Verifikasi anti-bot gagal. Silakan muat ulang verifikasi dan coba lagi.',
    ], 403);
}

// 5. Validate message & clamp server-side history[] (max 6 turns, <= 600 chars each)
$maxChars = (int) ($sec['max_chat_chars'] ?? 1200);
$rawMessage = trim((string) ($payload['message'] ?? ''));
$msgLen = mb_strlen($rawMessage, 'UTF-8');
if ($msgLen === 0) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'empty_message',
        'message'    => $lang === 'en' ? 'Question message cannot be empty.' : 'Pertanyaan tidak boleh kosong.',
    ], 400);
}
if ($msgLen > $maxChars) {
    ttx_send_json([
        'ok'         => false,
        'error_code' => 'message_too_long',
        'message'    => $lang === 'en'
            ? "Message exceeds the {$maxChars}-character limit."
            : "Pertanyaan melebihi batas maksimal {$maxChars} karakter.",
    ], 400);
}

$rawHistory = isset($payload['history']) && is_array($payload['history']) ? $payload['history'] : [];
$clampedHistory = [];
$cumulativeHistoryChars = 0;
foreach (array_slice($rawHistory, -6) as $turn) {
    if (!is_array($turn)) {
        continue;
    }
    $role = strtolower(trim((string) ($turn['role'] ?? 'user'))) === 'assistant' ? 'assistant' : 'user';
    $content = trim((string) ($turn['content'] ?? ''));
    if ($content === '') {
        continue;
    }
    if (mb_strlen($content, 'UTF-8') > 600) {
        $content = mb_substr($content, 0, 600, 'UTF-8');
    }
    $cumulativeHistoryChars += mb_strlen($content, 'UTF-8');
    if ($cumulativeHistoryChars > 3600) {
        break;
    }
    $clampedHistory[] = ['role' => $role, 'content' => $content];
}

// Filter scenario_context strictly to compact numeric/enum/cited_id fields
$rawCtx = isset($payload['scenario_context']) && is_array($payload['scenario_context']) ? $payload['scenario_context'] : [];
$safeCited = [];
if (isset($rawCtx['cited_regulations']) && is_array($rawCtx['cited_regulations'])) {
    foreach (array_slice($rawCtx['cited_regulations'], 0, 12) as $rid) {
        $cleanId = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $rid);
        if (is_string($cleanId) && $cleanId !== '') {
            $safeCited[] = $cleanId;
        }
    }
}
$safeScenario = [
    'current_entity_type'           => preg_replace('/[^a-z_]/', '', strtolower((string) ($rawCtx['current_entity_type'] ?? 'op'))),
    'omzet'                         => max(0, (int) round((float) ($rawCtx['omzet'] ?? 0))),
    'best_legal_regime'             => preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($rawCtx['best_legal_regime'] ?? ''))),
    'best_legal_tax'                => max(0, (int) round((float) ($rawCtx['best_legal_tax'] ?? 0))),
    'recommended_lowest_tax_entity' => preg_replace('/[^a-z_]/', '', strtolower((string) ($rawCtx['recommended_lowest_tax_entity'] ?? ''))),
    'recommended_lowest_tax_amount' => max(0, (int) round((float) ($rawCtx['recommended_lowest_tax_amount'] ?? 0))),
    'must_register_pkp'             => (bool) ($rawCtx['must_register_pkp'] ?? false),
    'effective_ppn_rate_pct'        => (float) ($rawCtx['effective_ppn_rate_pct'] ?? 11.0),
    'cited_regulations'             => $safeCited,
];

// 6. Rate limiting & FinOps kill-switch
$guardrail = new AntiEvasionGuardrail();
$retriever = new LocalJsonRetriever();
$llmClient = FailoverLLMClient::fromSecrets();
$chatService = new TaxChatService($guardrail, new PiiMasker(), $retriever, $llmClient, new ResponseVerifier());

$limiter = new RateLimiter($store, $cfg['rate_limits'] ?? []);

try {
    // Dedicated per-minute anti-burst guard for AI chat (default 3 req/min per IP)
    $chatBurst = $limiter->consumeChatBurstLimit($ipHash);
    if (!$chatBurst['allowed']) {
        if (!headers_sent()) {
            header('Retry-After: ' . (int) $chatBurst['retry_after']);
        }
        ttx_send_json([
            'ok'          => false,
            'error_code'  => 'rate_limited',
            'retry_after' => (int) $chatBurst['retry_after'],
            'message'     => $lang === 'en'
                ? 'Please wait a few seconds before sending the next message (max 3 messages/minute).'
                : 'Mohon jeda sebentar sebelum mengirim pesan berikutnya (maksimal 3 pesan/menit).',
        ], 429);
    }
} catch (Throwable $e) {
    error_log('[TeknoTaxAI chat spam guard] ' . $e->getMessage());
}

$evasionPrecheck = $guardrail->evaluate($rawMessage, $lang);
$shouldReserveAiQuota = (!$evasionPrecheck['blocked'] && $llmClient->isConfigured());
$reservedTokens = 0;
$quotaRemaining = null;

if ($shouldReserveAiQuota) {
    $estInputConcat = $rawMessage . "\n" . (json_encode($clampedHistory) ?: '') . "\n" . (json_encode($safeScenario) ?: '');
    $reservedTokens = OpenAICompatibleClient::estimateConservativeTokens($estInputConcat, '');
    try {
        $aiQuota = $limiter->consumeAiRequest($ipHash, $reservedTokens);
        if (!$aiQuota['allowed']) {
            if (!headers_sent()) {
                header('Retry-After: ' . (int) $aiQuota['retry_after']);
            }
            $fallbackDocs = array_map(static function (array $d) use ($lang): array {
                return [
                    'id'              => (string) ($d['id'] ?? ''),
                    'regulation_id'   => (string) ($d['regulation_id'] ?? ''),
                    'article'         => (string) ($d['article'] ?? ''),
                    'hierarchy_level' => (string) ($d['hierarchy_level'] ?? ''),
                    'title'           => (string) ($lang === 'en' ? ($d['title_en'] ?? $d['title_id'] ?? '') : ($d['title_id'] ?? '')),
                    'summary'         => (string) ($lang === 'en' ? ($d['summary_en'] ?? $d['summary_id'] ?? '') : ($d['summary_id'] ?? '')),
                    'source_url'      => (string) ($d['source_url'] ?? ''),
                    'source_label'    => (string) ($d['source_label'] ?? 'JDIH BPK RI'),
                ];
            }, $retriever->retrieve($rawMessage, ['limit' => 3, 'lang' => $lang]));

            ttx_send_json([
                'ok'                => false,
                'error_code'        => 'ai_quota_exceeded',
                'reason'            => $aiQuota['reason'],
                'retry_after'       => (int) $aiQuota['retry_after'],
                'quota'             => [
                    'ip_hourly_remaining'       => $aiQuota['ip_hourly_remaining'],
                    'ip_daily_remaining'        => $aiQuota['ip_daily_remaining'],
                    'ip_daily_cap'              => $aiQuota['ip_daily_cap'] ?? 5,
                    'global_requests_remaining' => $aiQuota['global_requests_remaining'],
                    'global_tokens_remaining'   => $aiQuota['global_tokens_remaining'],
                    'exhausted'                 => true,
                ],
                'cited_regulations' => $fallbackDocs,
                'message'           => $lang === 'en'
                    ? 'Free daily AI chat preview quota (5/5) reached. All deterministic tax calculators and verified statutes remain unlimited and free.'
                    : 'Kuota preview Chat AI gratis hari ini (5/5) telah tercapai. Seluruh kalkulator pajak deterministik dan pasal referensi resmi tetap gratis tanpa batas.',
            ], 429);
        }
        $quotaRemaining = [
            'ip_hourly_remaining'       => $aiQuota['ip_hourly_remaining'],
            'ip_daily_remaining'        => $aiQuota['ip_daily_remaining'],
            'ip_daily_cap'              => $aiQuota['ip_daily_cap'] ?? 5,
            'global_requests_remaining' => $aiQuota['global_requests_remaining'],
            'global_tokens_remaining'   => $aiQuota['global_tokens_remaining'],
            'exhausted'                 => ($aiQuota['ip_daily_remaining'] <= 0 || $aiQuota['global_requests_remaining'] <= 0),
        ];
    } catch (Throwable $e) {
        error_log('[TeknoTaxAI chat quota] ' . $e->getMessage());
    }
} else {
    try {
        $quotaRemaining = $limiter->peekAiQuota($ipHash);
    } catch (Throwable $ignored) {
    }
}

$maxOutTokens = (int) ($sec['max_llm_output_tokens'] ?? 1000);
$chatRes = $chatService->handle($rawMessage, $lang, $clampedHistory, $safeScenario, $maxOutTokens);

if ($shouldReserveAiQuota && ($chatRes['tokens_used'] ?? 0) > $reservedTokens) {
    $deltaTokens = (int) $chatRes['tokens_used'] - $reservedTokens;
    try {
        $limiter->addGlobalAiTokens($deltaTokens);
    } catch (Throwable $ignored) {
    }
}

$latencyMs = (int) round((microtime(true) - $startedAt) * 1000.0);
$providerTag = isset($chatRes['provider_used']) && is_string($chatRes['provider_used'])
    ? (string) preg_replace('/[^a-z0-9_]/', '', strtolower($chatRes['provider_used']))
    : '';
$telemetryEvent = match ($chatRes['mode'] ?? '') {
    'evasion_refused' => 'chat_evasion',
    'grounded_ai'     => $providerTag !== '' ? ('chat_ai_' . $providerTag) : 'chat_ai',
    default           => 'chat_fallback',
};
try {
    $store->recordTelemetry($telemetryEvent, $lang, $latencyMs);
} catch (Throwable $ignored) {
}

ttx_send_json([
    'ok'                 => true,
    'lang'               => $lang,
    'latency_ms'         => $latencyMs,
    'bundle_version'     => (string) ($cfg['bundle_version'] ?? 'v2026.12'),
    'quota'              => $quotaRemaining,
    'mode'               => $chatRes['mode'],
    'fallback_reason'    => $chatRes['fallback_reason'] ?? null,
    'provider_used'      => $chatRes['provider_used'] ?? null,
    'attempts_count'     => (int) ($chatRes['attempts_count'] ?? 0),
    'evasion_category'   => $chatRes['evasion_category'] ?? null,
    'pii_redacted'       => (bool) ($chatRes['pii_redacted'] ?? false),
    'pii_categories'     => $chatRes['pii_categories'] ?? [],
    'masked_message'     => $chatRes['masked_message'] ?? null,
    'answer'             => (string) ($chatRes['answer'] ?? ''),
    'legal_options'      => $chatRes['legal_options'] ?? [],
    'next_steps'         => $chatRes['next_steps'] ?? [],
    'cited_regulations'  => $chatRes['cited_regulations'] ?? [],
    'revoked_notices'    => $chatRes['revoked_notices'] ?? [],
    'abstained'          => (bool) ($chatRes['abstained'] ?? false),
    'token_source'       => $chatRes['token_source'] ?? 'none',
], 200);
