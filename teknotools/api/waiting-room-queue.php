<?php
/**
 * TeknoTools — Hardened Flash Sale Virtual Waiting Room Micro-API (PHP 8.3-strict)
 *
 * Ported faithfully from waiting_roompunyacalista:
 * - MAX_ACTIVE_USERS = 2
 * - TIMEOUT_SECONDS = 30 (idle > 30s otomatis dikeluarkan & waiting terdepan dipromosikan)
 * - Atomic flock(LOCK_EX) JSON state di data/waiting_room_queue_state.json (403 protected)
 * - Same-Origin guard, HMAC action token, & SQLite3 rate limiting
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!defined('TKT_WR_MAX_ACTIVE')) {
    define('TKT_WR_MAX_ACTIVE', 2);
}
if (!defined('TKT_WR_TIMEOUT_SECONDS')) {
    define('TKT_WR_TIMEOUT_SECONDS', 30);
}

function tkt_wr_default_state(): array
{
    return [
        'counter' => 0,
        'active'  => [],
        'waiting' => [],
    ];
}

function tkt_wr_sync(array &$state, int $now): void
{
    $keptActive = [];
    foreach ($state['active'] as $u) {
        if (!is_array($u)) {
            continue;
        }
        if (($now - (int) ($u['last_seen'] ?? 0)) <= TKT_WR_TIMEOUT_SECONDS) {
            $keptActive[] = $u;
        }
    }
    $state['active'] = $keptActive;

    $keptWaiting = [];
    foreach ($state['waiting'] as $u) {
        if (!is_array($u)) {
            continue;
        }
        if (($now - (int) ($u['last_seen'] ?? 0)) <= TKT_WR_TIMEOUT_SECONDS) {
            $keptWaiting[] = $u;
        }
    }
    $state['waiting'] = $keptWaiting;

    while (count($state['active']) < TKT_WR_MAX_ACTIVE && count($state['waiting']) > 0) {
        $next = array_shift($state['waiting']);
        if (!is_array($next)) {
            break;
        }
        $next['last_seen'] = $now;
        $state['active'][] = $next;
    }
}

function tkt_wr_with_lock(callable $callback, ?string $stateFile = null, ?int $nowOverride = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/waiting_room_queue_state.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open waiting room storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire waiting room lock.');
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
            $state = tkt_wr_default_state();
        }

        $now = $nowOverride ?? time();
        tkt_wr_sync($state, $now);

        $result = $callback($state, $now);

        tkt_wr_sync($state, $now);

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

function tkt_wr_snapshot(array $state, string $clientId): array
{
    $myStatus = 'none';
    $posisi = null;

    foreach ($state['active'] as $u) {
        if (($u['client_id'] ?? '') === $clientId) {
            $myStatus = 'active';
            break;
        }
    }
    if ($myStatus === 'none') {
        foreach ($state['waiting'] as $idx => $u) {
            if (($u['client_id'] ?? '') === $clientId) {
                $myStatus = 'waiting';
                $posisi = $idx + 1;
                break;
            }
        }
    }

    return [
        'max_active'    => TKT_WR_MAX_ACTIVE,
        'active_count'  => count($state['active']),
        'waiting_count' => count($state['waiting']),
        'my_status'     => $myStatus,
        'posisi'        => $posisi,
        'session_id'    => $clientId,
    ];
}

function tkt_wr_handle_api(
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

    $action = strtolower(trim((string) ($query['action'] ?? ($body['action'] ?? 'heartbeat'))));
    $rawUid = (string) ($body['client_id'] ?? ($query['client_id'] ?? ''));
    $clientId = (string) preg_replace('/[^a-zA-Z0-9_-]/', '', $rawUid);
    if (strlen($clientId) > 64) {
        $clientId = substr($clientId, 0, 64);
    }

    if ($method === 'GET' && $action === 'heartbeat') {
        $rlRead = tkt_rate_limit_consume($pdo, 'wr_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        if (strlen($clientId) < 4) {
            return ['status_code' => 400, 'body' => ['ok' => false, 'message' => 'Invalid client_id.']];
        }

        $snap = tkt_wr_with_lock(static function (array &$state, int $now) use ($clientId): array {
            $found = false;
            foreach ($state['active'] as &$u) {
                if (($u['client_id'] ?? '') === $clientId) {
                    $u['last_seen'] = $now;
                    $found = true;
                    break;
                }
            }
            unset($u);

            if (!$found) {
                foreach ($state['waiting'] as &$u) {
                    if (($u['client_id'] ?? '') === $clientId) {
                        $u['last_seen'] = $now;
                        $found = true;
                        break;
                    }
                }
                unset($u);
            }

            if (!$found) {
                $state['counter']++;
                $entry = [
                    'id'        => (int) $state['counter'],
                    'client_id' => $clientId,
                    'last_seen' => $now,
                ];
                if (count($state['active']) < TKT_WR_MAX_ACTIVE) {
                    $state['active'][] = $entry;
                } else {
                    $state['waiting'][] = $entry;
                }
            }

            return tkt_wr_snapshot($state, $clientId);
        }, $stateFile, $nowOverride);

        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'data' => $snap]];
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

    if ($action === 'leave') {
        $snap = tkt_wr_with_lock(static function (array &$state, int $now) use ($clientId): array {
            $state['active'] = array_values(array_filter($state['active'], static function ($u) use ($clientId) {
                return ($u['client_id'] ?? '') !== $clientId;
            }));
            $state['waiting'] = array_values(array_filter($state['waiting'], static function ($u) use ($clientId) {
                return ($u['client_id'] ?? '') !== $clientId;
            }));
            tkt_wr_sync($state, $now);
            return tkt_wr_snapshot($state, $clientId);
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
        $res = tkt_wr_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash());
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Waiting room service unavailable.'], 500);
    }
}
