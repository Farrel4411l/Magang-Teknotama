<?php
/**
 * TeknoTools — Hardened FIFO Transaction Queue Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from queuepunyanuel:
 * - Maksimal 3 slot transaksi bersamaan (FIFO Waiting Room)
 * - Timeout sesi transaksi 120 detik & heartbeat offline 25 detik
 * - Penyimpanan file JSON atomik (flock) di data/queue_state.json (403 protected)
 * - Same-origin guard, signed HMAC action token, SQLite3 rate limiting, & XSS sanitization
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!defined('TKT_QUEUE_MAX_ACTIVE')) {
    define('TKT_QUEUE_MAX_ACTIVE', 3);
}
if (!defined('TKT_QUEUE_TX_TIMEOUT')) {
    define('TKT_QUEUE_TX_TIMEOUT', 120);
}
if (!defined('TKT_QUEUE_HEARTBEAT_TIMEOUT')) {
    define('TKT_QUEUE_HEARTBEAT_TIMEOUT', 25);
}
if (!defined('TKT_QUEUE_MAX_WAITING')) {
    define('TKT_QUEUE_MAX_WAITING', 100);
}

function tkt_queue_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_queue_default_state(): array
{
    return [
        'active'    => [],
        'waiting'   => [],
        'completed' => [],
        'counter'   => 0,
    ];
}

function tkt_queue_cleanup_and_promote(array &$state, int $now): void
{
    $state['active'] = array_values(array_filter(
        $state['active'],
        static function (array $user) use ($now): bool {
            $notExpired = ((int) ($user['expires_at'] ?? 0)) > $now;
            $isAlive    = ($now - ((int) ($user['last_seen'] ?? 0))) <= TKT_QUEUE_HEARTBEAT_TIMEOUT;
            return $notExpired && $isAlive;
        }
    ));

    $state['waiting'] = array_values(array_filter(
        $state['waiting'],
        static function (array $user) use ($now): bool {
            return ($now - ((int) ($user['last_seen'] ?? 0))) <= TKT_QUEUE_HEARTBEAT_TIMEOUT;
        }
    ));

    while (count($state['active']) < TKT_QUEUE_MAX_ACTIVE && count($state['waiting']) > 0) {
        $nextUser = array_shift($state['waiting']);
        if (!is_array($nextUser)) {
            break;
        }
        $nextUser['started_at'] = $now;
        $nextUser['expires_at'] = $now + TKT_QUEUE_TX_TIMEOUT;
        $nextUser['last_seen']  = $now;
        $state['active'][] = $nextUser;
    }
}

function tkt_queue_with_lock(callable $callback, ?string $stateFile = null, ?int $nowOverride = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/queue_state.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open queue state storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire queue lock.');
    }

    try {
        rewind($fp);
        $raw = stream_get_contents($fp);
        $state = json_decode($raw ?: '', true);

        if (
            !is_array($state)
            || !is_array($state['active'] ?? null)
            || !is_array($state['waiting'] ?? null)
            || !is_array($state['completed'] ?? null)
            || !isset($state['counter'])
        ) {
            $state = tkt_queue_default_state();
        }

        $now = $nowOverride ?? time();
        tkt_queue_cleanup_and_promote($state, $now);

        $result = $callback($state, $now);

        tkt_queue_cleanup_and_promote($state, $now);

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

function tkt_queue_build_snapshot(array $state, string $clientId, int $now): array
{
    $myStatus = 'idle';
    $myData   = null;

    if ($clientId !== '') {
        foreach ($state['active'] as $index => $user) {
            if (($user['client_id'] ?? '') === $clientId) {
                $myStatus = 'active';
                $myData = [
                    'ticket_no'         => (string) ($user['ticket_no'] ?? ''),
                    'name'              => (string) ($user['name'] ?? ''),
                    'slot_number'       => (int) $index + 1,
                    'remaining_seconds' => max(0, ((int) ($user['expires_at'] ?? 0)) - $now),
                ];
                break;
            }
        }

        if ($myStatus === 'idle') {
            foreach ($state['waiting'] as $index => $user) {
                if (($user['client_id'] ?? '') === $clientId) {
                    $myStatus = 'waiting';
                    $myData = [
                        'ticket_no'      => (string) ($user['ticket_no'] ?? ''),
                        'name'           => (string) ($user['name'] ?? ''),
                        'queue_position' => (int) $index + 1,
                        'people_ahead'   => (int) $index,
                    ];
                    break;
                }
            }
        }
    }

    $activeList = array_map(
        static function (array $user) use ($clientId, $now): array {
            return [
                'ticket_no'         => (string) ($user['ticket_no'] ?? ''),
                'name'              => (string) ($user['name'] ?? ''),
                'remaining_seconds' => max(0, ((int) ($user['expires_at'] ?? 0)) - $now),
                'is_me'             => $clientId !== '' && (($user['client_id'] ?? '') === $clientId),
            ];
        },
        $state['active']
    );

    $waitingList = array_map(
        static function (array $user, int $idx) use ($clientId): array {
            return [
                'position'  => $idx + 1,
                'ticket_no' => (string) ($user['ticket_no'] ?? ''),
                'name'      => (string) ($user['name'] ?? ''),
                'is_me'     => $clientId !== '' && (($user['client_id'] ?? '') === $clientId),
            ];
        },
        $state['waiting'],
        array_keys($state['waiting'])
    );

    return [
        'max_active'       => TKT_QUEUE_MAX_ACTIVE,
        'active_count'     => count($state['active']),
        'waiting_count'    => count($state['waiting']),
        'slots_available'  => max(0, TKT_QUEUE_MAX_ACTIVE - count($state['active'])),
        'my_status'        => $myStatus,
        'my_data'          => $myData,
        'active_list'      => $activeList,
        'waiting_list'     => $waitingList,
        'recent_completed' => array_slice(array_reverse($state['completed']), 0, 8),
        'server_time'      => $now,
    ];
}

function tkt_queue_sanitize_text(string $raw, int $maxLen): string
{
    $stripped = strip_tags($raw);
    $clean = trim((string) preg_replace('/[\x00-\x1f\x7f\s]+/', ' ', $stripped));
    return tkt_queue_utf8_substr($clean, 0, $maxLen);
}

function tkt_queue_handle_api(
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

    $action = strtolower(trim((string) ($query['action'] ?? ($body['action'] ?? 'bootstrap'))));
    $rawClientId = (string) ($body['client_id'] ?? ($query['client_id'] ?? ''));
    $clientId = (string) preg_replace('/[^a-zA-Z0-9_-]/', '', $rawClientId);
    if (strlen($clientId) > 64) {
        $clientId = substr($clientId, 0, 64);
    }

    if ($method === 'GET' && in_array($action, ['bootstrap', 'status'], true)) {
        $rlRead = tkt_rate_limit_consume($pdo, 'queue_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rlRead['retry_after'],
                'body'        => ['ok' => false, 'message' => 'Too many status requests. Please wait a moment.'],
            ];
        }

        $res = tkt_queue_with_lock(static function (array &$state, int $now) use ($clientId): array {
            if ($clientId !== '') {
                foreach ($state['active'] as &$user) {
                    if (($user['client_id'] ?? '') === $clientId) {
                        $user['last_seen'] = $now;
                        break;
                    }
                }
                unset($user);

                foreach ($state['waiting'] as &$user) {
                    if (($user['client_id'] ?? '') === $clientId) {
                        $user['last_seen'] = $now;
                        break;
                    }
                }
                unset($user);
            }

            return [
                'ok'    => true,
                'token' => tkt_issue_action_token(),
                'data'  => tkt_queue_build_snapshot($state, $clientId, $now),
            ];
        }, $stateFile, $nowOverride);

        return ['status_code' => 200, 'body' => $res];
    }

    if ($method !== 'POST') {
        return ['status_code' => 405, 'body' => ['ok' => false, 'message' => 'Method not allowed.']];
    }

    $tokCheck = tkt_verify_action_token($token, 0, 7200);
    if (!$tokCheck['ok']) {
        return [
            'status_code' => 403,
            'body'        => ['ok' => false, 'message' => 'Security token invalid or expired. Please reload the page.'],
        ];
    }

    if ($action !== 'reset' && strlen($clientId) < 4) {
        return ['status_code' => 400, 'body' => ['ok' => false, 'message' => 'Invalid or empty client_id.']];
    }

    if ($action === 'status') {
        $rlRead = tkt_rate_limit_consume($pdo, 'queue_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rlRead['retry_after'],
                'body'        => ['ok' => false, 'message' => 'Too many status requests. Please wait a moment.'],
            ];
        }

        $res = tkt_queue_with_lock(static function (array &$state, int $now) use ($clientId): array {
            foreach ($state['active'] as &$user) {
                if (($user['client_id'] ?? '') === $clientId) {
                    $user['last_seen'] = $now;
                    break;
                }
            }
            unset($user);

            foreach ($state['waiting'] as &$user) {
                if (($user['client_id'] ?? '') === $clientId) {
                    $user['last_seen'] = $now;
                    break;
                }
            }
            unset($user);

            return [
                'ok'    => true,
                'token' => tkt_issue_action_token(),
                'data'  => tkt_queue_build_snapshot($state, $clientId, $now),
            ];
        }, $stateFile, $nowOverride);

        return ['status_code' => 200, 'body' => $res];
    }

    if ($action === 'join') {
        $rlJoin = tkt_rate_limit_consume($pdo, 'queue_join_min', $ipHash, 60, 40);
        if (!$rlJoin['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rlJoin['retry_after'],
                'body'        => ['ok' => false, 'message' => 'Too many join attempts. Please wait a minute.'],
            ];
        }

        $rawName = (string) ($body['name'] ?? '');
        if (strip_tags($rawName) !== $rawName || preg_match('/[\x00-\x1f\x7f]/', $rawName) === 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'message' => 'Invalid characters in participant name.']];
        }
        $name = tkt_queue_sanitize_text($rawName, 40);
        if ($name === '') {
            return ['status_code' => 422, 'body' => ['ok' => false, 'message' => 'Name is required before joining the queue.']];
        }

        $res = tkt_queue_with_lock(static function (array &$state, int $now) use ($clientId, $name): array {
            foreach ($state['active'] as &$user) {
                if (($user['client_id'] ?? '') === $clientId) {
                    $user['last_seen'] = $now;
                    return [
                        'status_code' => 200,
                        'ok'          => true,
                        'code'        => 'already_active',
                        'message'     => 'Already inside an active transaction slot.',
                        'data'        => tkt_queue_build_snapshot($state, $clientId, $now),
                    ];
                }
            }
            unset($user);

            foreach ($state['waiting'] as &$user) {
                if (($user['client_id'] ?? '') === $clientId) {
                    $user['last_seen'] = $now;
                    return [
                        'status_code' => 200,
                        'ok'          => true,
                        'code'        => 'already_waiting',
                        'message'     => 'Already inside the waiting room.',
                        'data'        => tkt_queue_build_snapshot($state, $clientId, $now),
                    ];
                }
            }
            unset($user);

            if (count($state['active']) >= TKT_QUEUE_MAX_ACTIVE && count($state['waiting']) >= TKT_QUEUE_MAX_WAITING) {
                return [
                    'status_code' => 503,
                    'ok'          => false,
                    'code'        => 'queue_full',
                    'message'     => 'Waiting room capacity reached. Please try again shortly.',
                    'data'        => tkt_queue_build_snapshot($state, $clientId, $now),
                ];
            }

            $state['counter'] = ((int) ($state['counter'] ?? 0)) + 1;
            $ticketNo = 'A-' . str_pad((string) $state['counter'], 3, '0', STR_PAD_LEFT);

            if (count($state['active']) < TKT_QUEUE_MAX_ACTIVE) {
                $state['active'][] = [
                    'client_id'  => $clientId,
                    'name'       => $name,
                    'ticket_no'  => $ticketNo,
                    'joined_at'  => $now,
                    'started_at' => $now,
                    'expires_at' => $now + TKT_QUEUE_TX_TIMEOUT,
                    'last_seen'  => $now,
                ];
                return [
                    'status_code' => 200,
                    'ok'          => true,
                    'code'        => 'entered_active',
                    'ticket_no'   => $ticketNo,
                    'message'     => "Slot available ({$ticketNo}). Entered active transaction form.",
                    'data'        => tkt_queue_build_snapshot($state, $clientId, $now),
                ];
            }

            $state['waiting'][] = [
                'client_id' => $clientId,
                'name'      => $name,
                'ticket_no' => $ticketNo,
                'joined_at' => $now,
                'last_seen' => $now,
            ];
            $pos = count($state['waiting']);
            return [
                'status_code' => 200,
                'ok'          => true,
                'code'        => 'entered_waiting',
                'ticket_no'   => $ticketNo,
                'position'    => $pos,
                'message'     => "All 3 active slots are full. Queued at #{$pos} ({$ticketNo}).",
                'data'        => tkt_queue_build_snapshot($state, $clientId, $now),
            ];
        }, $stateFile, $nowOverride);

        $statusCode = (int) ($res['status_code'] ?? 200);
        unset($res['status_code']);
        $res['token'] = tkt_issue_action_token();
        return ['status_code' => $statusCode, 'body' => $res];
    }

    if ($action === 'complete') {
        $rlTx = tkt_rate_limit_consume($pdo, 'queue_tx_min', $ipHash, 60, 60);
        if (!$rlTx['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rlTx['retry_after'],
                'body'        => ['ok' => false, 'message' => 'Too many transaction requests. Please wait.'],
            ];
        }

        $rawItem = (string) ($body['item'] ?? 'Standard Package');
        if (strip_tags($rawItem) !== $rawItem) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'message' => 'Invalid item name.']];
        }
        $item = tkt_queue_sanitize_text($rawItem, 80);
        if ($item === '') {
            $item = 'Standard Package';
        }
        $qty = max(1, min(10, (int) ($body['qty'] ?? 1)));

        $res = tkt_queue_with_lock(static function (array &$state, int $now) use ($clientId, $item, $qty): array {
            $foundIndex = null;
            foreach ($state['active'] as $idx => $user) {
                if (($user['client_id'] ?? '') === $clientId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === null) {
                return [
                    'status_code' => 409,
                    'ok'          => false,
                    'code'        => 'not_active',
                    'message'     => 'Transaction rejected. You do not hold an active slot.',
                    'data'        => tkt_queue_build_snapshot($state, $clientId, $now),
                ];
            }

            $finishedUser = $state['active'][$foundIndex];
            array_splice($state['active'], (int) $foundIndex, 1);

            $state['completed'][] = [
                'ticket_no'    => (string) ($finishedUser['ticket_no'] ?? ''),
                'name'         => (string) ($finishedUser['name'] ?? ''),
                'item'         => $item,
                'qty'          => $qty,
                'completed_at' => gmdate('H:i:s', $now + (7 * 3600)),
            ];
            if (count($state['completed']) > 30) {
                $state['completed'] = array_slice($state['completed'], -30);
            }

            tkt_queue_cleanup_and_promote($state, $now);

            return [
                'status_code' => 200,
                'ok'          => true,
                'code'        => 'completed',
                'ticket_no'   => (string) ($finishedUser['ticket_no'] ?? ''),
                'message'     => 'Transaction ' . ($finishedUser['ticket_no'] ?? '') . ' completed.',
                'data'        => tkt_queue_build_snapshot($state, $clientId, $now),
            ];
        }, $stateFile, $nowOverride);

        $statusCode = (int) ($res['status_code'] ?? 200);
        unset($res['status_code']);
        $res['token'] = tkt_issue_action_token();
        return ['status_code' => $statusCode, 'body' => $res];
    }

    if ($action === 'leave') {
        $rlTx = tkt_rate_limit_consume($pdo, 'queue_tx_min', $ipHash, 60, 60);
        if (!$rlTx['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rlTx['retry_after'],
                'body'        => ['ok' => false, 'message' => 'Too many requests. Please wait.'],
            ];
        }

        $res = tkt_queue_with_lock(static function (array &$state, int $now) use ($clientId): array {
            $state['active'] = array_values(array_filter(
                $state['active'],
                static function (array $u) use ($clientId): bool {
                    return ($u['client_id'] ?? '') !== $clientId;
                }
            ));
            $state['waiting'] = array_values(array_filter(
                $state['waiting'],
                static function (array $u) use ($clientId): bool {
                    return ($u['client_id'] ?? '') !== $clientId;
                }
            ));

            tkt_queue_cleanup_and_promote($state, $now);

            return [
                'ok'      => true,
                'code'    => 'left',
                'message' => 'Exited the queue cleanly.',
                'data'    => tkt_queue_build_snapshot($state, $clientId, $now),
            ];
        }, $stateFile, $nowOverride);

        $res['token'] = tkt_issue_action_token();
        return ['status_code' => 200, 'body' => $res];
    }

    if ($action === 'reset') {
        $rlReset = tkt_rate_limit_consume($pdo, 'queue_reset_min', $ipHash, 60, 12);
        if (!$rlReset['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rlReset['retry_after'],
                'body'        => ['ok' => false, 'message' => 'Reset cooldown active. Please wait a moment.'],
            ];
        }

        $res = tkt_queue_with_lock(static function (array &$state, int $now) use ($clientId): array {
            $state = tkt_queue_default_state();
            return [
                'ok'      => true,
                'code'    => 'reset',
                'message' => 'Queue state and history have been reset.',
                'data'    => tkt_queue_build_snapshot($state, $clientId, $now),
            ];
        }, $stateFile, $nowOverride);

        $res['token'] = tkt_issue_action_token();
        return ['status_code' => 200, 'body' => $res];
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
        $res = tkt_queue_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash(), false);
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Queue service temporarily unavailable.'], 500);
    }
}
