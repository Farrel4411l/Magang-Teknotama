<?php
/**
 * TeknoTools — Hardened AI PR & KOL DSS Micro-API Gateway (PHP 8.3-strict)
 *
 * Arsitektur Hybrid Split:
 * - Frontend browser memanggil endpoint same-origin /teknotools/api/pr-kol-dss.php
 * - Server cPanel (PHP 8.3) memvalidasi same-origin, token HMAC stateless, & rate limit SQLite3
 * - Request diteruskan via HTTPS cURL + header rahasia X-DSS-Backend-Key ke Cloud Run Jakarta
 * - Tidak ada secret vendor (Gemini / Apify / NewsAPI) atau DSS bridge key yang pernah dikirim ke browser
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

function tkt_dss_utf8_len(string $str): int
{
    return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
}

function tkt_dss_load_config(): array
{
    $secretsPath = TKT_TOOLS_ROOT . '/config/dss_secrets.php';
    if (is_file($secretsPath) && is_readable($secretsPath)) {
        require_once $secretsPath;
    }

    $url = defined('TKT_DSS_BACKEND_URL')
        ? (string) TKT_DSS_BACKEND_URL
        : (string) (getenv('DSS_CLOUD_BACKEND_URL') ?: '');
    $key = defined('TKT_DSS_BACKEND_KEY')
        ? (string) TKT_DSS_BACKEND_KEY
        : (string) (getenv('DSS_BACKEND_API_KEY') ?: '');

    $url = rtrim(trim($url), '/');
    $key = trim($key);

    if (
        $url === ''
        || $key === ''
        || str_contains($url, 'your-cloud-run-backend')
        || str_starts_with($key, 'CHANGE_ME')
    ) {
        return ['ok' => false, 'url' => '', 'key' => ''];
    }

    $isLocal = tkt_is_local_dev();
    if (!str_starts_with($url, 'https://') && !($isLocal && str_starts_with($url, 'http://'))) {
        return ['ok' => false, 'url' => '', 'key' => ''];
    }
    $parsedHost = parse_url($url, PHP_URL_HOST);
    if (!is_string($parsedHost) || $parsedHost === '') {
        return ['ok' => false, 'url' => '', 'key' => ''];
    }

    return ['ok' => true, 'url' => $url, 'key' => $key];
}

function tkt_dss_allowed_niches(): array
{
    return [
        'All',
        'Health & Wellness',
        'Tech & E-commerce',
        'Beauty & Skincare',
        'F&B & FMCG',
        'Finance & Business',
        'Automotive & Mobility',
        'Lifestyle & Entertainment',
    ];
}

function tkt_dss_validate_audit_input(array $body): array
{
    $mode = strtolower(trim((string) ($body['mode'] ?? 'live')));
    if (!in_array($mode, ['live', 'preset', 'custom'], true)) {
        $mode = 'live';
    }

    $rawKeyword = (string) ($body['keyword'] ?? '');
    $keyword = trim((string) preg_replace('/\s+/', ' ', $rawKeyword));
    if (preg_match('/[\x00-\x1f\x7f]/', $keyword) === 1 || strip_tags($keyword) !== $keyword) {
        return ['ok' => false, 'error' => 'Invalid characters in brand keyword.'];
    }

    $presetKey = trim((string) ($body['preset_key'] ?? ''));
    if ($mode === 'preset') {
        if ($presetKey === '' || preg_match('/^[a-z0-9_]{2,48}$/', $presetKey) !== 1) {
            return ['ok' => false, 'error' => 'Please select a valid crisis simulation preset.'];
        }
        if ($keyword === '') {
            $keyword = $presetKey;
        }
    } else {
        $presetKey = '';
        $kwLen = tkt_dss_utf8_len($keyword);
        if ($kwLen < 2 || $kwLen > 80) {
            return ['ok' => false, 'error' => 'Brand keyword must be between 2 and 80 characters.'];
        }
    }

    $niche = trim((string) ($body['niche'] ?? 'All'));
    if (!in_array($niche, tkt_dss_allowed_niches(), true)) {
        $niche = 'All';
    }

    $budget = (int) ($body['total_budget'] ?? 50000000);
    if ($budget < 1000000) {
        $budget = 1000000;
    } elseif ($budget > 5000000000) {
        $budget = 5000000000;
    }

    $customText = '';
    if ($mode === 'custom') {
        $rawCustom = (string) ($body['custom_text'] ?? '');
        $cleanCustom = trim((string) preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '', $rawCustom));
        if (strip_tags($cleanCustom) !== $cleanCustom) {
            return ['ok' => false, 'error' => 'HTML tags are not permitted in VoC notes.'];
        }
        $ctLen = tkt_dss_utf8_len($cleanCustom);
        if ($ctLen < 15 || $ctLen > 12000) {
            return ['ok' => false, 'error' => 'Custom VoC text must be between 15 and 12,000 characters.'];
        }
        $customText = $cleanCustom;
    }

    $customGemini = trim((string) ($body['gemini_api_key'] ?? ''));
    if ($customGemini !== '') {
        if (preg_match('/^[A-Za-z0-9_\-]{15,200}$/', $customGemini) !== 1) {
            return ['ok' => false, 'error' => 'Invalid Gemini API key format.'];
        }
    }

    $forceRefresh = !empty($body['force_refresh']);

    return [
        'ok'           => true,
        'mode'         => $mode,
        'payload'      => [
            'keyword'       => $keyword,
            'preset_key'    => $presetKey !== '' ? $presetKey : null,
            'niche'         => $niche,
            'total_budget'  => $budget,
            'custom_text'   => $customText !== '' ? $customText : null,
            'force_refresh' => $forceRefresh,
        ],
        'gemini_key'   => $customGemini,
    ];
}

function tkt_dss_validate_simulate_input(array $body): array
{
    $budget = (int) ($body['total_budget'] ?? 50000000);
    if ($budget < 1000000) {
        $budget = 1000000;
    } elseif ($budget > 5000000000) {
        $budget = 5000000000;
    }

    $sentimentScore = (float) ($body['sentiment_score'] ?? 0.0);
    if ($sentimentScore < -1.0) {
        $sentimentScore = -1.0;
    } elseif ($sentimentScore > 1.0) {
        $sentimentScore = 1.0;
    }

    $crisisLevel = trim((string) ($body['crisis_level'] ?? 'LOW RISK'));
    if (tkt_dss_utf8_len($crisisLevel) > 80 || strip_tags($crisisLevel) !== $crisisLevel) {
        $crisisLevel = 'LOW RISK';
    }

    $niche = trim((string) ($body['niche'] ?? 'Lifestyle & Entertainment'));
    if (!in_array($niche, tkt_dss_allowed_niches(), true) || $niche === 'All') {
        $niche = 'Lifestyle & Entertainment';
    }

    $dominantEmotion = trim((string) ($body['dominant_emotion'] ?? 'Neutral'));
    if (tkt_dss_utf8_len($dominantEmotion) > 50 || strip_tags($dominantEmotion) !== $dominantEmotion) {
        $dominantEmotion = 'Neutral';
    }

    $followers = (int) ($body['followers'] ?? 500000);
    $followers = max(1000, min(50000000, $followers));

    $engagementRate = (float) ($body['engagement_rate'] ?? 4.5);
    $engagementRate = max(0.1, min(50.0, $engagementRate));

    $rosterData = is_array($body['roster_data'] ?? null) ? $body['roster_data'] : null;

    return [
        'ok'      => true,
        'payload' => [
            'total_budget'     => $budget,
            'sentiment_score'  => $sentimentScore,
            'crisis_level'     => $crisisLevel,
            'niche'            => $niche,
            'dominant_emotion' => $dominantEmotion,
            'followers'        => $followers,
            'engagement_rate'  => $engagementRate,
            'roster_data'      => $rosterData,
        ],
    ];
}

function tkt_dss_upstream_call(
    string $baseUrl,
    string $backendKey,
    string $method,
    string $routePath,
    ?array $jsonBody = null,
    int $timeoutSec = 55,
    array $extraHeaders = []
): array {
    $allowedRoutes = [
        '/health',
        '/crisis-presets',
        '/generate-campaign-auto',
        '/simulate-budget',
        '/export-campaign',
    ];
    if (!in_array($routePath, $allowedRoutes, true)) {
        return ['status_code' => 400, 'ok' => false, 'error' => 'Invalid upstream route.'];
    }

    if (!function_exists('curl_init')) {
        return ['status_code' => 500, 'ok' => false, 'error' => 'Server cURL extension is unavailable.'];
    }

    $targetUrl = rtrim($baseUrl, '/') . $routePath;
    $isLocal = tkt_is_local_dev();
    $allowedProtos = $isLocal ? (CURLPROTO_HTTPS | CURLPROTO_HTTP) : CURLPROTO_HTTPS;

    $headers = [
        'Accept: application/json',
        'X-DSS-Backend-Key: ' . $backendKey,
    ];
    if ($jsonBody !== null) {
        $headers[] = 'Content-Type: application/json';
    }
    foreach ($extraHeaders as $hName => $hVal) {
        if (is_string($hName) && is_string($hVal) && $hVal !== '') {
            $headers[] = $hName . ': ' . str_replace(["\r", "\n"], '', $hVal);
        }
    }

    $ch = curl_init($targetUrl);
    if ($ch === false) {
        return ['status_code' => 500, 'ok' => false, 'error' => 'Failed to initialize upstream request.'];
    }

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeoutSec);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 0);
    curl_setopt($ch, CURLOPT_PROTOCOLS, $allowedProtos);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    if ($isLocal && trim((string) ini_get('curl.cainfo')) === '') {
        $localCa = (string) (getenv('SSL_CERT_FILE') ?: getenv('CURL_CA_BUNDLE') ?: '');
        if ($localCa !== '' && is_file($localCa) && is_readable($localCa)) {
            curl_setopt($ch, CURLOPT_CAINFO, $localCa);
        }
    }

    if ($jsonBody !== null) {
        $encoded = json_encode($jsonBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($encoded) ? $encoded : '{}');
    }

    $rawBody = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErrno = curl_errno($ch);
    curl_close($ch);

    if ($rawBody === false || $curlErrno !== 0) {
        if ($curlErrno === CURLE_OPERATION_TIMEDOUT) {
            return ['status_code' => 504, 'ok' => false, 'error' => 'AI analysis timed out. Try again or use shorter scope.'];
        }
        return ['status_code' => 502, 'ok' => false, 'error' => 'Unable to reach AI analytics engine at the moment.'];
    }

    $decoded = json_decode((string) $rawBody, true);
    if (!is_array($decoded)) {
        return ['status_code' => 502, 'ok' => false, 'error' => 'Invalid response from AI analytics engine.'];
    }

    return [
        'status_code' => $httpCode > 0 ? $httpCode : 502,
        'ok'          => $httpCode >= 200 && $httpCode < 300,
        'data'        => $decoded,
    ];
}

function tkt_dss_handle_api(
    string $method,
    array $query,
    array $body,
    string $token,
    PDO $pdo,
    string $ipHash,
    bool $bypassOriginCheck = false,
    ?callable $transport = null,
    ?PDO $authPdo = null,
    ?array $currentUser = null,
    string $guestCookieHash = '',
    bool $enforceQuota = false
): array {
    if (!$bypassOriginCheck && !tkt_is_same_origin_request()) {
        return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Cross-origin access is denied.']];
    }

    $cfg = tkt_dss_load_config();
    if (!$cfg['ok']) {
        return [
            'status_code' => 503,
            'body'        => ['ok' => false, 'error' => 'AI PR & KOL DSS backend configuration is not initialized.'],
        ];
    }

    $callUpstream = $transport ?? static function (
        string $m,
        string $path,
        ?array $payload = null,
        int $timeout = 55,
        array $extraHeaders = []
    ) use ($cfg): array {
        return tkt_dss_upstream_call($cfg['url'], $cfg['key'], $m, $path, $payload, $timeout, $extraHeaders);
    };

    $action = strtolower(trim((string) ($query['action'] ?? ($body['action'] ?? 'bootstrap'))));

    if ($method === 'GET' && in_array($action, ['bootstrap', 'presets', 'health'], true)) {
        $rlRead = tkt_rate_limit_consume($pdo, 'dss_read_min', $ipHash, 60, 30);
        if (!$rlRead['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rlRead['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Too many requests. Please wait a moment.'],
            ];
        }

        $presetsResp = $callUpstream('GET', '/crisis-presets', null, 12, []);
        $healthResp  = $callUpstream('GET', '/health', null, 8, []);

        $presets = [];
        if ($presetsResp['ok'] && is_array($presetsResp['data']['presets'] ?? null)) {
            foreach ($presetsResp['data']['presets'] as $pKey => $pVal) {
                if (is_array($pVal)) {
                    $itemKey = isset($pVal['key']) ? (string) $pVal['key'] : (string) $pKey;
                    $presets[] = [
                        'key'         => $itemKey,
                        'title'       => (string) ($pVal['title'] ?? $itemKey),
                        'brand'       => (string) ($pVal['brand'] ?? ''),
                        'description' => (string) ($pVal['description'] ?? ''),
                        'data_points' => (int) ($pVal['data_points'] ?? 0),
                    ];
                }
            }
        }

        $quotaStatus = ($authPdo instanceof PDO)
            ? tkt_quota_status($authPdo, 'ai-pr-kol-dss', $currentUser, $guestCookieHash, $ipHash)
            : null;

        return [
            'status_code' => 200,
            'body'        => [
                'ok'      => true,
                'token'   => tkt_issue_action_token(),
                'presets' => $presets,
                'health'  => $healthResp['ok'] ? ($healthResp['data'] ?? ['status' => 'healthy']) : ['status' => 'waking_up'],
                'quota'   => $quotaStatus,
            ],
        ];
    }

    if ($method !== 'POST') {
        return ['status_code' => 405, 'body' => ['ok' => false, 'error' => 'Method not allowed.']];
    }

    $tokCheck = tkt_verify_action_token($token, 0, 7200);
    if (!$tokCheck['ok']) {
        return [
            'status_code' => 403,
            'body'        => ['ok' => false, 'error' => 'Security token invalid or expired. Please reload the page.'],
        ];
    }

    if ($action === 'audit') {
        $valid = tkt_dss_validate_audit_input($body);
        if (!$valid['ok']) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'error' => $valid['error']]];
        }

        $rl15m = tkt_rate_limit_consume($pdo, 'dss_audit_15m', $ipHash, 900, 8);
        if (!$rl15m['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rl15m['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Audit quota exceeded (max 8 live audits / 15 min). Please wait before running another analysis.'],
            ];
        }
        $rlHr = tkt_rate_limit_consume($pdo, 'dss_audit_hr', $ipHash, 3600, 20);
        if (!$rlHr['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rlHr['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Hourly audit quota reached. Please try again later.'],
            ];
        }

        // Server-Authoritative Freemium Quota Gate (2x tamu gratis -> ke-3 wajib login -> kredit member)
        $quotaReservation = null;
        if ($enforceQuota && $authPdo instanceof PDO) {
            $cost = defined('TKT_AI_AUDIT_COST') ? (int) TKT_AI_AUDIT_COST : 1;
            $qRes = tkt_quota_reserve($authPdo, 'ai-pr-kol-dss', $currentUser, $guestCookieHash, $ipHash, $cost);
            if (!$qRes['allowed']) {
                return [
                    'status_code' => (int) ($qRes['status_code'] ?? 402),
                    'body'        => [
                        'ok'    => false,
                        'code'  => (string) ($qRes['code'] ?? 'QUOTA_EXCEEDED'),
                        'error' => (string) ($qRes['error'] ?? 'Quota exceeded.'),
                        'quota' => $qRes['quota'] ?? null,
                        'token' => tkt_issue_action_token(),
                    ],
                ];
            }
            $quotaReservation = $qRes['reservation'] ?? null;
        }

        @set_time_limit(65);
        $extraHeaders = [];
        if ($valid['gemini_key'] !== '') {
            $extraHeaders['X-Gemini-Key'] = $valid['gemini_key'];
        }

        $up = $callUpstream('POST', '/generate-campaign-auto', $valid['payload'], 58, $extraHeaders);
        if (!$up['ok']) {
            if ($quotaReservation !== null && $authPdo instanceof PDO) {
                tkt_quota_refund($authPdo, $quotaReservation);
            }
            $rawDetail = is_array($up['data'] ?? null) ? ($up['data']['detail'] ?? '') : '';
            $detail = '';
            if (is_string($rawDetail)) {
                $detail = trim($rawDetail);
            } elseif (is_array($rawDetail) && isset($rawDetail[0]['msg']) && is_string($rawDetail[0]['msg'])) {
                $detail = trim($rawDetail[0]['msg']);
            }
            $fallbackErr = is_string($up['error'] ?? null) ? $up['error'] : 'Failed to process brand audit.';
            $errMsg = $detail !== '' ? $detail : $fallbackErr;
            return [
                'status_code' => (int) ($up['status_code'] ?: 502),
                'body'        => [
                    'ok'    => false,
                    'error' => $errMsg,
                    'quota' => ($authPdo instanceof PDO) ? tkt_quota_status($authPdo, 'ai-pr-kol-dss', $currentUser, $guestCookieHash, $ipHash) : null,
                    'token' => tkt_issue_action_token(),
                ],
            ];
        }

        return [
            'status_code' => 200,
            'body'        => [
                'ok'     => true,
                'result' => $up['data'],
                'quota'  => ($authPdo instanceof PDO) ? tkt_quota_status($authPdo, 'ai-pr-kol-dss', $currentUser, $guestCookieHash, $ipHash) : null,
                'token'  => tkt_issue_action_token(),
            ],
        ];
    }

    if ($action === 'simulate') {
        $rlSim = tkt_rate_limit_consume($pdo, 'dss_sim_min', $ipHash, 60, 40);
        if (!$rlSim['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rlSim['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Budget simulation rate limit exceeded.'],
            ];
        }

        $validSim = tkt_dss_validate_simulate_input($body);
        $up = $callUpstream('POST', '/simulate-budget', $validSim['payload'], 15, []);
        if (!$up['ok']) {
            return [
                'status_code' => (int) ($up['status_code'] ?: 502),
                'body'        => [
                    'ok'    => false,
                    'error' => (string) ($up['error'] ?? 'Failed to simulate budget.'),
                    'token' => tkt_issue_action_token(),
                ],
            ];
        }

        return [
            'status_code' => 200,
            'body'        => [
                'ok'     => true,
                'result' => $up['data'],
                'token'  => tkt_issue_action_token(),
            ],
        ];
    }

    if ($action === 'export') {
        $rlExp = tkt_rate_limit_consume($pdo, 'dss_exp_10m', $ipHash, 600, 20);
        if (!$rlExp['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rlExp['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Export rate limit exceeded.'],
            ];
        }

        $campaignData = is_array($body['campaign_data'] ?? null) ? $body['campaign_data'] : [];
        if (count($campaignData) === 0) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'error' => 'Campaign audit payload is required for export.']];
        }

        $up = $callUpstream('POST', '/export-campaign', ['campaign_data' => $campaignData], 15, []);
        if (!$up['ok']) {
            return [
                'status_code' => (int) ($up['status_code'] ?: 502),
                'body'        => [
                    'ok'    => false,
                    'error' => (string) ($up['error'] ?? 'Failed to build markdown dossier.'),
                    'token' => tkt_issue_action_token(),
                ],
            ];
        }

        return [
            'status_code' => 200,
            'body'        => [
                'ok'     => true,
                'result' => $up['data'],
                'token'  => tkt_issue_action_token(),
            ],
        ];
    }

    return ['status_code' => 400, 'body' => ['ok' => false, 'error' => 'Unsupported action.']];
}

if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(__FILE__)) {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $rawInput = $method === 'POST' ? (string) file_get_contents('php://input', false, null, 0, 1048577) : '';
    if (strlen($rawInput) > 1048576) {
        tkt_send_json(['ok' => false, 'error' => 'Request payload exceeds 1 MB limit.'], 413);
    }
    $decodedBody = $rawInput !== '' ? json_decode($rawInput, true) : [];
    $body = is_array($decodedBody) ? $decodedBody : [];
    $token = (string) ($_SERVER['HTTP_X_TKT_TOKEN'] ?? ($body['token'] ?? ''));

    try {
        $pdo = tkt_pdo();
        $authPdo = tkt_auth_pdo();
        $currentUser = tkt_auth_current_user($authPdo);
        $guestHash = tkt_auth_guest_cookie_hash(true);
        $res = tkt_dss_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash(), false, null, $authPdo, $currentUser, $guestHash, true);
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'error' => 'PR & KOL analytics gateway unavailable.'], 500);
    }
}
