<?php
/**
 * TeknoTools — Hardened Clothing Store Gatekeeper Queue Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from toko_bajupunyaarafat:
 * - Maksimal 2 pengunjung aktif di dalam toko bersamaan (timeout idle 120 detik)
 * - Pengunjung ke-3+ masuk daftar tunggu & otomatis dipromosikan saat ada yang keluar/timeout
 * - Atomic flock(LOCK_EX) JSON state di data/store_queue_state.json (403 protected)
 * - Same-Origin guard, HMAC action token, XSS sanitize, & SQLite3 rate limiting
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!defined('TKT_STORE_MAX_ACTIVE')) {
    define('TKT_STORE_MAX_ACTIVE', 2);
}
if (!defined('TKT_STORE_TIMEOUT_SECONDS')) {
    define('TKT_STORE_TIMEOUT_SECONDS', 120);
}

function tkt_store_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_store_default_state(): array
{
    return [
        'counter' => 0,
        'active'  => [],
        'waiting' => [],
    ];
}

function tkt_store_sync(array &$state, int $now): void
{
    $keptActive = [];
    foreach ($state['active'] as $u) {
        if (!is_array($u)) {
            continue;
        }
        $lastActive = (int) ($u['last_active'] ?? 0);
        if (($now - $lastActive) <= TKT_STORE_TIMEOUT_SECONDS) {
            $keptActive[] = $u;
        }
    }
    $state['active'] = $keptActive;

    while (count($state['active']) < TKT_STORE_MAX_ACTIVE && count($state['waiting']) > 0) {
        $next = array_shift($state['waiting']);
        if (!is_array($next)) {
            break;
        }
        $next['last_active'] = $now;
        $state['active'][] = $next;
    }
}

function tkt_store_with_lock(callable $callback, ?string $stateFile = null, ?int $nowOverride = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/store_queue_state.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open store queue storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire store queue lock.');
    }

    try {
        rewind($fp);
        $raw = stream_get_contents($fp);
        $state = json_decode($raw ?: '', true);
        if (
            !is_array($state)
            || !is_array($state['active'] ?? null)
            || !is_array($state['waiting'] ?? null)
            || !isset($state['counter'])
        ) {
            $state = tkt_store_default_state();
        }

        $now = $nowOverride ?? time();
        tkt_store_sync($state, $now);

        $result = $callback($state, $now);

        tkt_store_sync($state, $now);

        ftruncate($fp, 0);
        rewind($fp);
        $encoded = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        fwrite($fp, is_string($encoded) ? $encoded : '{}');
        fflush($fp);

        return $result;
    } finally {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

function tkt_store_snapshot(array $state, string $clientId): array
{
    $myStatus = 'none';
    $myPos = null;
    $myName = '';

    foreach ($state['active'] as $u) {
        if (($u['client_id'] ?? '') === $clientId) {
            $myStatus = 'active';
            $myName = (string) ($u['name'] ?? '');
            break;
        }
    }
    if ($myStatus === 'none') {
        foreach ($state['waiting'] as $idx => $u) {
            if (($u['client_id'] ?? '') === $clientId) {
                $myStatus = 'waiting';
                $myPos = $idx + 1;
                $myName = (string) ($u['name'] ?? '');
                break;
            }
        }
    }

    return [
        'max_active'    => TKT_STORE_MAX_ACTIVE,
        'active_count'  => count($state['active']),
        'waiting_count' => count($state['waiting']),
        'my_status'     => $myStatus,
        'my_position'   => $myPos,
        'my_name'       => $myName,
    ];
}

function tkt_store_handle_api(
    string $method,
    array $query,
    array $body,
    string $token,
    PDO $pdo,
    string $ipHash,
    bool $bypassOriginCheck = false,
    ?string $stateFile = null,
    ?int $nowOverride = null
): array {
    if (!$bypassOriginCheck && !tkt_is_same_origin_request()) {
        return ['status_code' => 403, 'body' => ['ok' => false, 'message' => 'Cross-origin access is denied.']];
    }

    $action = strtolower(trim((string) ($query['action'] ?? ($body['action'] ?? 'status'))));
    $rawUid = (string) ($body['client_id'] ?? ($query['client_id'] ?? ''));
    $clientId = (string) preg_replace('/[^a-zA-Z0-9_-]/', '', $rawUid);
    if (strlen($clientId) > 64) {
        $clientId = substr($clientId, 0, 64);
    }

    if ($method === 'GET' && $action === 'status') {
        $rlRead = tkt_rate_limit_consume($pdo, 'store_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $snap = tkt_store_with_lock(static function (array &$state, int $now) use ($clientId): array {
            foreach ($state['active'] as &$u) {
                if (($u['client_id'] ?? '') === $clientId) {
                    $u['last_active'] = $now;
                }
            }
            unset($u);
            return tkt_store_snapshot($state, $clientId);
        }, $stateFile, $nowOverride);

        return [
            'status_code' => 200,
            'body'        => [
                'ok'    => true,
                'token' => tkt_issue_action_token(),
                'data'  => $snap,
            ],
        ];
    }

    if ($method !== 'POST') {
        return ['status_code' => 405, 'body' => ['ok' => false, 'message' => 'Method not allowed.']];
    }

    $tokCheck = tkt_verify_action_token($token, 0, 7200);
    if (!$tokCheck['ok']) {
        return ['status_code' => 403, 'body' => ['ok' => false, 'message' => 'Security token invalid or expired. Please reload the page.']];
    }

    if (strlen($clientId) < 4) {
        return ['status_code' => 400, 'body' => ['ok' => false, 'message' => 'Invalid client_id.']];
    }

    if ($action === 'join') {
        $rlJoin = tkt_rate_limit_consume($pdo, 'store_join_min', $ipHash, 60, 30);
        if (!$rlJoin['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlJoin['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many join requests.']];
        }

        $rawName = (string) ($body['name'] ?? '');
        if (strip_tags($rawName) !== $rawName || preg_match('/[\x00-\x1f\x7f]/', $rawName) === 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid characters in visitor name.']];
        }
        $name = tkt_store_utf8_substr(trim((string) preg_replace('/\s+/', ' ', $rawName)), 0, 40);
        if ($name === '') {
            $name = 'Pengunjung';
        }

        $snap = tkt_store_with_lock(static function (array &$state, int $now) use ($clientId, $name): array {
            foreach ($state['active'] as $u) {
                if (($u['client_id'] ?? '') === $clientId) {
                    return tkt_store_snapshot($state, $clientId);
                }
            }
            foreach ($state['waiting'] as $u) {
                if (($u['client_id'] ?? '') === $clientId) {
                    return tkt_store_snapshot($state, $clientId);
                }
            }
            $state['counter']++;
            $entry = [
                'id'          => (int) $state['counter'],
                'client_id'   => $clientId,
                'name'        => $name,
                'last_active' => $now,
            ];
            if (count($state['active']) < TKT_STORE_MAX_ACTIVE) {
                $state['active'][] = $entry;
            } else {
                $state['waiting'][] = $entry;
            }
            return tkt_store_snapshot($state, $clientId);
        }, $stateFile, $nowOverride);

        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'data' => $snap]];
    }

    if ($action === 'leave') {
        $snap = tkt_store_with_lock(static function (array &$state) use ($clientId): array {
            $state['active'] = array_values(array_filter($state['active'], static function ($u) use ($clientId) {
                return ($u['client_id'] ?? '') !== $clientId;
            }));
            $state['waiting'] = array_values(array_filter($state['waiting'], static function ($u) use ($clientId) {
                return ($u['client_id'] ?? '') !== $clientId;
            }));
            tkt_store_sync($state, time());
            return tkt_store_snapshot($state, $clientId);
        }, $stateFile, $nowOverride);

        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'data' => $snap]];
    }

    return ['status_code' => 400, 'body' => ['ok' => false, 'message' => 'Unsupported action.']];
}

if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(__FILE__)) {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $rawInput = $method === 'POST' ? (string) file_get_contents('php://input', false, null, 0, 65537) : '';
    if (strlen($rawInput) > 65536) {
        tkt_send_json(['ok' => false, 'message' => 'Request payload exceeds 64 KB limit.'], 413);
    }
    $decodedBody = $rawInput !== '' ? json_decode($rawInput, true) : [];
    $body = is_array($decodedBody) ? $decodedBody : [];
    $token = (string) ($_SERVER['HTTP_X_TKT_TOKEN'] ?? ($body['token'] ?? ''));

    try {
        $pdo = tkt_pdo();
        $res = tkt_store_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash());
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Store queue service unavailable.'], 500);
    }
}
