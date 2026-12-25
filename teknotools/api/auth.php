<?php
/**
 * TeknoTools — Unified Auth, Quota Status & Pro Waitlist JSON API (PHP 8.3-strict)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/csrf_token.php';

function tkt_auth_allowed_plans(): array
{
    return ['credit_15', 'credit_45', 'credit_125', 'pro_monthly', 'pro_yearly', 'biz_monthly', 'biz_yearly'];
}

function tkt_auth_handle_api(
    string $method,
    array $query,
    array $body,
    string $token,
    PDO $authPdo,
    string $ipHash,
    string $guestCookieHash = '',
    bool $bypassOriginCheck = false
): array {
    if (!$bypassOriginCheck && !tkt_is_same_origin_request()) {
        return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Cross-origin access is denied.']];
    }

    $action = strtolower(trim((string) ($query['action'] ?? ($body['action'] ?? 'me'))));

    if ($method === 'GET' && $action === 'me') {
        $user = tkt_auth_current_user($authPdo);
        $toolId = trim((string) ($query['tool_id'] ?? 'ai-pr-kol-dss'));
        if (preg_match('/^[a-z0-9\-]{2,60}$/', $toolId) !== 1) {
            $toolId = 'ai-pr-kol-dss';
        }
        return [
            'status_code' => 200,
            'body'        => [
                'ok'             => true,
                'user'           => $user,
                'google_enabled' => tkt_auth_google_enabled(),
                'token'          => tkt_issue_action_token(),
                'quota'          => tkt_quota_status($authPdo, $toolId, $user, $guestCookieHash, $ipHash),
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
            'body'        => ['ok' => false, 'error' => 'Security token invalid or expired. Please refresh the page.'],
        ];
    }

    if ($action === 'register') {
        $rl = tkt_auth_rate_limit($authPdo, 'reg_ip_15m', $ipHash, 900, 6);
        if (!$rl['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rl['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Too many registration attempts. Please try again shortly.'],
            ];
        }
        $res = tkt_auth_register_email(
            $authPdo,
            (string) ($body['display_name'] ?? ''),
            (string) ($body['email'] ?? ''),
            (string) ($body['password'] ?? '')
        );
        return [
            'status_code' => (int) $res['status_code'],
            'body'        => $res['ok']
                ? ['ok' => true, 'user' => $res['user'], 'token' => tkt_issue_action_token()]
                : ['ok' => false, 'error' => $res['error'], 'token' => tkt_issue_action_token()],
        ];
    }

    if ($action === 'login') {
        $emailKey = strtolower(trim((string) ($body['email'] ?? '')));
        $rlIp = tkt_auth_rate_limit($authPdo, 'login_ip_15m', $ipHash, 900, 12);
        $rlAcct = tkt_auth_rate_limit($authPdo, 'login_acct_15m', tkt_hash_identifier('acct|' . $emailKey), 900, 6);
        if (!$rlIp['allowed'] || !$rlAcct['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => max($rlIp['retry_after'], $rlAcct['retry_after']),
                'body'        => ['ok' => false, 'error' => 'Too many sign-in attempts. Please wait a few minutes.'],
            ];
        }
        $res = tkt_auth_login_email($authPdo, $emailKey, (string) ($body['password'] ?? ''));
        return [
            'status_code' => (int) $res['status_code'],
            'body'        => $res['ok']
                ? ['ok' => true, 'user' => $res['user'], 'token' => tkt_issue_action_token()]
                : ['ok' => false, 'error' => $res['error'], 'token' => tkt_issue_action_token()],
        ];
    }

    if ($action === 'logout') {
        tkt_auth_logout();
        return [
            'status_code' => 200,
            'body'        => ['ok' => true, 'token' => tkt_issue_action_token()],
        ];
    }

    if ($action === 'waitlist') {
        $rl = tkt_auth_rate_limit($authPdo, 'waitlist_ip_hr', $ipHash, 3600, 6);
        if (!$rl['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rl['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Too many requests submitted. Please try again later.'],
            ];
        }

        $user = tkt_auth_current_user($authPdo);
        $email = strtolower(trim((string) ($body['email'] ?? ($user['email'] ?? ''))));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'error' => 'Please enter a valid email address.', 'token' => tkt_issue_action_token()]];
        }

        $planCode = trim((string) ($body['plan_code'] ?? 'pro_monthly'));
        if (!in_array($planCode, tkt_auth_allowed_plans(), true)) {
            $planCode = 'pro_monthly';
        }
        $sourceTool = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) ($body['source_tool'] ?? '')));
        $lang = (($body['lang'] ?? 'id') === 'en') ? 'en' : 'id';
        $note = trim((string) strip_tags((string) ($body['note'] ?? '')));
        $note = function_exists('mb_substr') ? mb_substr($note, 0, 480, 'UTF-8') : substr($note, 0, 480);

        $ins = $authPdo->prepare(
            'INSERT INTO tkt_pro_waitlist (user_id, email, plan_code, source_tool, lang, note, ip_hash, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            is_array($user) ? (int) $user['id'] : null,
            $email,
            $planCode,
            substr((string) $sourceTool, 0, 60),
            $lang,
            $note,
            $ipHash,
            time(),
        ]);

        return [
            'status_code' => 201,
            'body'        => [
                'ok'        => true,
                'plan_code' => $planCode,
                'token'     => tkt_issue_action_token(),
            ],
        ];
    }

    return ['status_code' => 400, 'body' => ['ok' => false, 'error' => 'Unsupported action.']];
}

if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(__FILE__)) {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $rawInput = $method === 'POST' ? (string) file_get_contents('php://input', false, null, 0, 65537) : '';
    if (strlen($rawInput) > 65536) {
        tkt_send_json(['ok' => false, 'error' => 'Payload exceeds 64 KB limit.'], 413);
    }
    $decoded = $rawInput !== '' ? json_decode($rawInput, true) : [];
    $body = is_array($decoded) ? $decoded : [];
    $token = (string) ($_SERVER['HTTP_X_TKT_TOKEN'] ?? ($body['token'] ?? ''));

    try {
        $authPdo = tkt_auth_pdo();
        $guestHash = tkt_auth_guest_cookie_hash(true);
        $res = tkt_auth_handle_api($method, $_GET, $body, $token, $authPdo, tkt_get_ip_hash(), $guestHash, false);
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'error' => 'Authentication service is temporarily unavailable.'], 500);
    }
}
