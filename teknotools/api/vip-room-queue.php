<?php
/**
 * TeknoTools — Hardened VIP Rooms Queue Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from vip-roomspunyalutfi:
 * - 5 VIP Rooms (kapasitas 5 peserta 'masuk' per room, sisanya 'menunggu')
 * - Atomic flock(LOCK_EX) JSON state di data/vip_room_queue_state.json (403 protected)
 * - Same-Origin guard, HMAC action token, XSS sanitize, & SQLite3 rate limiting
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!defined('TKT_VIP_ROOM_CAP')) {
    define('TKT_VIP_ROOM_CAP', 5);
}

function tkt_vip_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_vip_rooms_catalog(): array
{
    return [
        1 => 'Room 1 - Main Stage VIP',
        2 => 'Room 2 - Backstage Cam',
        3 => 'Room 3 - Exclusive Lounge',
        4 => 'Room 4 - Meet & Greet',
        5 => 'Room 5 - Acoustic Session',
    ];
}

function tkt_vip_default_state(): array
{
    $rooms = [];
    foreach (tkt_vip_rooms_catalog() as $id => $name) {
        $rooms[(string) $id] = [
            'id'       => $id,
            'name'     => $name,
            'capacity' => TKT_VIP_ROOM_CAP,
            'inside'   => [],
            'waiting'  => [],
        ];
    }
    return ['rooms' => $rooms];
}

function tkt_vip_promote(array &$room): void
{
    while (count($room['inside']) < TKT_VIP_ROOM_CAP && count($room['waiting']) > 0) {
        $next = array_shift($room['waiting']);
        if (!is_array($next)) {
            break;
        }
        $room['inside'][] = $next;
    }
}

function tkt_vip_with_lock(callable $callback, ?string $stateFile = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/vip_room_queue_state.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open VIP room queue storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire VIP room queue lock.');
    }

    try {
        rewind($fp);
        $raw = stream_get_contents($fp);
        $state = json_decode($raw ?: '', true);
        if (!is_array($state) || !is_array($state['rooms'] ?? null)) {
            $state = tkt_vip_default_state();
        }

        $result = $callback($state);

        foreach ($state['rooms'] as &$r) {
            tkt_vip_promote($r);
        }
        unset($r);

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

function tkt_vip_snapshot(array $state, string $clientId): array
{
    $roomsOut = [];
    $myRoomId = null;
    $myStatus = 'none';
    $myPos = null;

    foreach ($state['rooms'] as $rKey => $r) {
        $rId = (int) ($r['id'] ?? $rKey);
        foreach ($r['inside'] as $u) {
            if (($u['client_id'] ?? '') === $clientId) {
                $myRoomId = $rId;
                $myStatus = 'masuk';
                break;
            }
        }
        if ($myStatus === 'none') {
            foreach ($r['waiting'] as $idx => $u) {
                if (($u['client_id'] ?? '') === $clientId) {
                    $myRoomId = $rId;
                    $myStatus = 'menunggu';
                    $myPos = $idx + 1;
                    break;
                }
            }
        }
        $roomsOut[] = [
            'id'            => $rId,
            'name'          => (string) ($r['name'] ?? ''),
            'capacity'      => (int) ($r['capacity'] ?? TKT_VIP_ROOM_CAP),
            'inside_count'  => count($r['inside'] ?? []),
            'waiting_count' => count($r['waiting'] ?? []),
        ];
    }

    return [
        'rooms'      => $roomsOut,
        'my_room_id' => $myRoomId,
        'my_status'  => $myStatus,
        'my_pos'     => $myPos,
    ];
}

function tkt_vip_handle_api(
    string $method,
    array $query,
    array $body,
    string $token,
    PDO $pdo,
    string $ipHash,
    bool $bypassOriginCheck = false,
    ?string $stateFile = null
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
        $rlRead = tkt_rate_limit_consume($pdo, 'vip_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $snap = tkt_vip_with_lock(static function (array &$state) use ($clientId): array {
            return tkt_vip_snapshot($state, $clientId);
        }, $stateFile);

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

    if ($action === 'join') {
        $rlWrite = tkt_rate_limit_consume($pdo, 'vip_join_min', $ipHash, 60, 30);
        if (!$rlWrite['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlWrite['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many join requests.']];
        }

        $roomId = (int) ($body['room_id'] ?? 1);
        $catalog = tkt_vip_rooms_catalog();
        if (!isset($catalog[$roomId])) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid room selection.']];
        }

        $rawName = (string) ($body['name'] ?? '');
        if (strip_tags($rawName) !== $rawName || preg_match('/[\x00-\x1f\x7f]/', $rawName) === 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid characters in name.']];
        }
        $name = tkt_vip_utf8_substr(trim((string) preg_replace('/\s+/', ' ', $rawName)), 0, 40);
        if ($name === '') {
            $name = 'Guest';
        }

        $snap = tkt_vip_with_lock(static function (array &$state) use ($clientId, $roomId, $name): array {
            foreach ($state['rooms'] as &$r) {
                $r['inside'] = array_values(array_filter($r['inside'], static function ($u) use ($clientId) {
                    return ($u['client_id'] ?? '') !== $clientId;
                }));
                $r['waiting'] = array_values(array_filter($r['waiting'], static function ($u) use ($clientId) {
                    return ($u['client_id'] ?? '') !== $clientId;
                }));
                tkt_vip_promote($r);
            }
            unset($r);

            $key = (string) $roomId;
            $entry = ['client_id' => $clientId, 'name' => $name];
            if (count($state['rooms'][$key]['inside']) < TKT_VIP_ROOM_CAP) {
                $state['rooms'][$key]['inside'][] = $entry;
            } else {
                $state['rooms'][$key]['waiting'][] = $entry;
            }
            return tkt_vip_snapshot($state, $clientId);
        }, $stateFile);

        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'data' => $snap]];
    }

    if ($action === 'leave') {
        $snap = tkt_vip_with_lock(static function (array &$state) use ($clientId): array {
            foreach ($state['rooms'] as &$r) {
                $r['inside'] = array_values(array_filter($r['inside'], static function ($u) use ($clientId) {
                    return ($u['client_id'] ?? '') !== $clientId;
                }));
                $r['waiting'] = array_values(array_filter($r['waiting'], static function ($u) use ($clientId) {
                    return ($u['client_id'] ?? '') !== $clientId;
                }));
                tkt_vip_promote($r);
            }
            unset($r);
            return tkt_vip_snapshot($state, $clientId);
        }, $stateFile);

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
        $res = tkt_vip_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash());
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'VIP room queue service unavailable.'], 500);
    }
}
