<?php
/**
 * TeknoTools — Hardened FIFO Ticketing Queue & Admin Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from updated queuepunyanuel (Visitor + Admin Panel):
 * - Maksimal 3 pengguna aktif bersamaan di halaman pembelian (FIFO Waiting Room)
 * - 4 kategori tiket (VIP, CAT 1, CAT 2, CAT 3) dengan proteksi anti-overselling flock(LOCK_EX)
 * - Timeout checkout 180 detik, heartbeat offline 25 detik, maks 4 tiket/transaksi, E-Ticket SYNK-XXXXXX
 * - Admin Panel (Login HMAC stateless tanpa $_SESSION /tmp, update kuota, kick user, reset antrean/stok)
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
    define('TKT_QUEUE_TX_TIMEOUT', 180);
}
if (!defined('TKT_QUEUE_HEARTBEAT_TIMEOUT')) {
    define('TKT_QUEUE_HEARTBEAT_TIMEOUT', 25);
}
if (!defined('TKT_QUEUE_MAX_TICKETS_PER_TX')) {
    define('TKT_QUEUE_MAX_TICKETS_PER_TX', 4);
}
if (!defined('TKT_QUEUE_MAX_WAITING')) {
    define('TKT_QUEUE_MAX_WAITING', 100);
}
if (!defined('TKT_QUEUE_ADMIN_PASS')) {
    define('TKT_QUEUE_ADMIN_PASS', 'admin123');
}

function tkt_queue_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_queue_default_tickets(): array
{
    return [
        'vip' => [
            'id'      => 'vip',
            'name'    => 'VIP Soundcheck (Standing)',
            'section' => 'Floor Front Stage + Soundcheck',
            'price'   => 3200000,
            'quota'   => 10,
            'sold'    => 0,
        ],
        'cat1' => [
            'id'      => 'cat1',
            'name'    => 'CAT 1 (Standing)',
            'section' => 'Floor Festival A/B',
            'price'   => 2400000,
            'quota'   => 20,
            'sold'    => 0,
        ],
        'cat2' => [
            'id'      => 'cat2',
            'name'    => 'CAT 2 (Numbered Seating)',
            'section' => 'Lower Tribune',
            'price'   => 1750000,
            'quota'   => 25,
            'sold'    => 0,
        ],
        'cat3' => [
            'id'      => 'cat3',
            'name'    => 'CAT 3 (Seating)',
            'section' => 'Upper Tribune',
            'price'   => 1100000,
            'quota'   => 30,
            'sold'    => 0,
        ],
    ];
}

function tkt_queue_default_state(): array
{
    return [
        'tickets' => tkt_queue_default_tickets(),
        'active'  => [],
        'waiting' => [],
        'orders'  => [],
        'counter' => 0,
    ];
}

function tkt_queue_issue_admin_token(): string
{
    $ts = time();
    $nonce = bin2hex(random_bytes(8));
    $payload = 'qadm|' . $ts . '|' . $nonce;
    $sig = hash_hmac('sha256', $payload, tkt_get_app_key(), true);
    return tkt_b64url_encode($payload) . '.' . tkt_b64url_encode($sig);
}

function tkt_queue_verify_admin_token(string $adminToken, int $maxAgeSeconds = 3600): bool
{
    $parts = explode('.', trim($adminToken));
    if (count($parts) !== 2) {
        return false;
    }
    $payloadRaw = tkt_b64url_decode($parts[0]);
    $sigRaw = tkt_b64url_decode($parts[1]);
    if ($payloadRaw === false || $sigRaw === false) {
        return false;
    }
    $expectedSig = hash_hmac('sha256', $payloadRaw, tkt_get_app_key(), true);
    if (!hash_equals($expectedSig, $sigRaw)) {
        return false;
    }
    $seg = explode('|', $payloadRaw);
    if (count($seg) !== 3 || $seg[0] !== 'qadm') {
        return false;
    }
    $age = time() - (int) $seg[1];
    return $age >= 0 && $age <= $maxAgeSeconds;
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
            || !is_array($state['tickets'] ?? null)
            || !is_array($state['active'] ?? null)
            || !is_array($state['waiting'] ?? null)
            || !is_array($state['orders'] ?? null)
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

function tkt_queue_format_tickets(array $tickets): array
{
    $list = [];
    foreach ($tickets as $t) {
        $quota     = (int) ($t['quota'] ?? 0);
        $sold      = (int) ($t['sold'] ?? 0);
        $remaining = max(0, $quota - $sold);
        $list[] = [
            'id'        => (string) ($t['id'] ?? ''),
            'name'      => (string) ($t['name'] ?? ''),
            'section'   => (string) ($t['section'] ?? ''),
            'price'     => (int) ($t['price'] ?? 0),
            'quota'     => $quota,
            'sold'      => $sold,
            'remaining' => $remaining,
            'sold_out'  => $remaining === 0,
        ];
    }
    return $list;
}

function tkt_queue_build_visitor_snapshot(array $state, string $clientId, int $now): array
{
    $myStatus = 'idle';
    $myData   = null;

    if ($clientId !== '') {
        foreach ($state['active'] as $index => $user) {
            if (($user['client_id'] ?? '') === $clientId) {
                $myStatus = 'active';
                $myData = [
                    'queue_no'          => (string) ($user['queue_no'] ?? ''),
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
                        'queue_no'       => (string) ($user['queue_no'] ?? ''),
                        'name'           => (string) ($user['name'] ?? ''),
                        'queue_position' => (int) $index + 1,
                        'people_ahead'   => (int) $index,
                    ];
                    break;
                }
            }
        }
    }

    $tickets = tkt_queue_format_tickets($state['tickets']);
    $totalRemaining = array_sum(array_column($tickets, 'remaining'));

    return [
        'max_active'      => TKT_QUEUE_MAX_ACTIVE,
        'max_per_tx'      => TKT_QUEUE_MAX_TICKETS_PER_TX,
        'active_count'    => count($state['active']),
        'waiting_count'   => count($state['waiting']),
        'is_queue_full'   => count($state['active']) >= TKT_QUEUE_MAX_ACTIVE,
        'total_remaining' => $totalRemaining,
        'my_status'       => $myStatus,
        'my_data'         => $myData,
        'tickets'         => $tickets,
        'server_time'     => $now,
    ];
}

function tkt_queue_build_admin_snapshot(array $state, int $now): array
{
    $tickets        = tkt_queue_format_tickets($state['tickets']);
    $totalQuota     = array_sum(array_column($tickets, 'quota'));
    $totalSold      = array_sum(array_column($tickets, 'sold'));
    $totalRemaining = array_sum(array_column($tickets, 'remaining'));
    $totalRevenue   = 0;

    foreach ($state['orders'] as $order) {
        $totalRevenue += (int) ($order['total_price'] ?? 0);
    }

    $activeList = array_map(
        static function (array $u, int $idx) use ($now): array {
            return [
                'slot'              => $idx + 1,
                'client_id'         => (string) ($u['client_id'] ?? ''),
                'queue_no'          => (string) ($u['queue_no'] ?? ''),
                'name'              => (string) ($u['name'] ?? ''),
                'remaining_seconds' => max(0, ((int) ($u['expires_at'] ?? 0)) - $now),
            ];
        },
        $state['active'],
        array_keys($state['active'])
    );

    $waitingList = array_map(
        static function (array $u, int $idx): array {
            return [
                'position'  => $idx + 1,
                'client_id' => (string) ($u['client_id'] ?? ''),
                'queue_no'  => (string) ($u['queue_no'] ?? ''),
                'name'      => (string) ($u['name'] ?? ''),
                'joined_at' => gmdate('H:i:s', ((int) ($u['joined_at'] ?? $idx)) + (7 * 3600)),
            ];
        },
        $state['waiting'],
        array_keys($state['waiting'])
    );

    return [
        'summary' => [
            'max_active'      => TKT_QUEUE_MAX_ACTIVE,
            'active_count'    => count($state['active']),
            'waiting_count'   => count($state['waiting']),
            'total_quota'     => $totalQuota,
            'total_sold'      => $totalSold,
            'total_remaining' => $totalRemaining,
            'total_orders'    => count($state['orders']),
            'total_revenue'   => $totalRevenue,
        ],
        'tickets'      => $tickets,
        'active_list'  => $activeList,
        'waiting_list' => $waitingList,
        'orders'       => array_slice(array_reverse($state['orders']), 0, 50),
        'server_time'  => $now,
    ];
}

function tkt_queue_generate_booking_code(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return 'SYNK-' . $code;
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
    ?int $nowOverride = null,
    string $adminToken = ''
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
                'data'  => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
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

    // ==========================================
    // ADMIN AUTHENTICATION & MANAGEMENT ACTIONS
    // ==========================================
    if ($action === 'admin_login') {
        $rlLogin = tkt_rate_limit_consume($pdo, 'queue_adm_login', $ipHash, 300, 15);
        if (!$rlLogin['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlLogin['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many admin login attempts. Wait 5 minutes.']];
        }
        $password = (string) ($body['password'] ?? '');
        if (hash_equals(TKT_QUEUE_ADMIN_PASS, $password)) {
            return [
                'status_code' => 200,
                'body'        => [
                    'ok'          => true,
                    'token'       => tkt_issue_action_token(),
                    'admin_token' => tkt_queue_issue_admin_token(),
                    'message'     => 'Admin login successful.',
                ],
            ];
        }
        return [
            'status_code' => 401,
            'body'        => [
                'ok'      => false,
                'token'   => tkt_issue_action_token(),
                'message' => 'Invalid admin password.',
            ],
        ];
    }

    if ($action === 'admin_logout') {
        return [
            'status_code' => 200,
            'body'        => ['ok' => true, 'token' => tkt_issue_action_token(), 'message' => 'Admin logged out.'],
        ];
    }

    $adminActions = ['admin_status', 'admin_update_quota', 'admin_kick', 'admin_reset'];
    if (in_array($action, $adminActions, true)) {
        if (!tkt_queue_verify_admin_token($adminToken)) {
            return [
                'status_code' => 401,
                'body'        => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Admin authentication required.'],
            ];
        }

        $res = tkt_queue_with_lock(static function (array &$state, int $now) use ($action, $body): array {
            if ($action === 'admin_status') {
                return ['status_code' => 200, 'ok' => true, 'data' => tkt_queue_build_admin_snapshot($state, $now)];
            }

            if ($action === 'admin_update_quota') {
                $ticketId = trim((string) ($body['ticket_id'] ?? ''));
                $newQuota = (int) ($body['quota'] ?? -1);
                if (!isset($state['tickets'][$ticketId])) {
                    return ['status_code' => 404, 'ok' => false, 'message' => 'Ticket category not found.'];
                }
                $sold = (int) ($state['tickets'][$ticketId]['sold'] ?? 0);
                if ($newQuota < $sold || $newQuota > 10000) {
                    return [
                        'status_code' => 422,
                        'ok'          => false,
                        'message'     => "Quota must be between {$sold} (already sold) and 10,000.",
                    ];
                }
                $state['tickets'][$ticketId]['quota'] = $newQuota;
                return [
                    'status_code' => 200,
                    'ok'          => true,
                    'message'     => "Quota for {$state['tickets'][$ticketId]['name']} updated to {$newQuota}.",
                    'data'        => tkt_queue_build_admin_snapshot($state, $now),
                ];
            }

            if ($action === 'admin_kick') {
                $targetId = (string) preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($body['target_client_id'] ?? ''));
                if ($targetId === '') {
                    return ['status_code' => 422, 'ok' => false, 'message' => 'Invalid target_client_id.'];
                }
                $state['active'] = array_values(array_filter($state['active'], static function (array $u) use ($targetId): bool {
                    return ($u['client_id'] ?? '') !== $targetId;
                }));
                $state['waiting'] = array_values(array_filter($state['waiting'], static function (array $u) use ($targetId): bool {
                    return ($u['client_id'] ?? '') !== $targetId;
                }));
                tkt_queue_cleanup_and_promote($state, $now);
                return [
                    'status_code' => 200,
                    'ok'          => true,
                    'message'     => 'Participant removed from queue/active slot.',
                    'data'        => tkt_queue_build_admin_snapshot($state, $now),
                ];
            }

            // admin_reset
            $mode = (string) ($body['mode'] ?? 'queue');
            if ($mode === 'all') {
                $state = tkt_queue_default_state();
                $msg = 'All queue slots, ticket stocks, and orders have been reset.';
            } else {
                $state['active'] = [];
                $state['waiting'] = [];
                $msg = 'Active slots and waiting room cleared (stocks & orders preserved).';
            }
            return [
                'status_code' => 200,
                'ok'          => true,
                'message'     => $msg,
                'data'        => tkt_queue_build_admin_snapshot($state, $now),
            ];
        }, $stateFile, $nowOverride);

        $sc = (int) ($res['status_code'] ?? 200);
        unset($res['status_code']);
        $res['token'] = tkt_issue_action_token();
        return ['status_code' => $sc, 'body' => $res];
    }

    // ==========================================
    // VISITOR ACTIONS
    // ==========================================
    if (strlen($clientId) < 4) {
        return ['status_code' => 400, 'body' => ['ok' => false, 'message' => 'Invalid or empty client_id.']];
    }

    if ($action === 'status') {
        $rlRead = tkt_rate_limit_consume($pdo, 'queue_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many status requests.']];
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
                'data'  => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
            ];
        }, $stateFile, $nowOverride);

        return ['status_code' => 200, 'body' => $res];
    }

    if ($action === 'join') {
        $rlJoin = tkt_rate_limit_consume($pdo, 'queue_join_min', $ipHash, 60, 40);
        if (!$rlJoin['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlJoin['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many join attempts.']];
        }

        $rawName = (string) ($body['name'] ?? '');
        if (strip_tags($rawName) !== $rawName || preg_match('/[\x00-\x1f\x7f]/', $rawName) === 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid characters in participant name.']];
        }
        $name = tkt_queue_sanitize_text($rawName, 45);
        if ($name === '') {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Name is required before joining the queue.']];
        }

        $res = tkt_queue_with_lock(static function (array &$state, int $now) use ($clientId, $name): array {
            $totalRemaining = 0;
            foreach ($state['tickets'] as $t) {
                $totalRemaining += max(0, ((int) ($t['quota'] ?? 0)) - ((int) ($t['sold'] ?? 0)));
            }
            if ($totalRemaining <= 0) {
                return [
                    'status_code' => 409,
                    'ok'          => false,
                    'message'     => 'All ticket categories are currently SOLD OUT.',
                    'data'        => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
                ];
            }

            foreach ($state['active'] as &$user) {
                if (($user['client_id'] ?? '') === $clientId) {
                    $user['last_seen'] = $now;
                    return [
                        'status_code' => 200,
                        'ok'          => true,
                        'message'     => 'Already inside an active checkout slot.',
                        'data'        => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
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
                        'message'     => 'Already in the Waiting Room.',
                        'data'        => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
                    ];
                }
            }
            unset($user);

            if (count($state['active']) >= TKT_QUEUE_MAX_ACTIVE && count($state['waiting']) >= TKT_QUEUE_MAX_WAITING) {
                return [
                    'status_code' => 503,
                    'ok'          => false,
                    'message'     => 'Waiting room capacity reached.',
                    'data'        => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
                ];
            }

            $state['counter'] = ((int) ($state['counter'] ?? 0)) + 1;
            $queueNo = 'Q-' . str_pad((string) $state['counter'], 4, '0', STR_PAD_LEFT);

            if (count($state['active']) < TKT_QUEUE_MAX_ACTIVE) {
                $state['active'][] = [
                    'client_id'  => $clientId,
                    'name'       => $name,
                    'queue_no'   => $queueNo,
                    'joined_at'  => $now,
                    'started_at' => $now,
                    'expires_at' => $now + TKT_QUEUE_TX_TIMEOUT,
                    'last_seen'  => $now,
                ];
                return [
                    'status_code' => 200,
                    'ok'          => true,
                    'message'     => "Entered checkout ({$queueNo})! Complete within 3 minutes.",
                    'data'        => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
                ];
            }

            $state['waiting'][] = [
                'client_id' => $clientId,
                'name'      => $name,
                'queue_no'  => $queueNo,
                'joined_at' => $now,
                'last_seen' => $now,
            ];
            $pos = count($state['waiting']);
            return [
                'status_code' => 200,
                'ok'          => true,
                'message'     => "Checkout full (3/3). Queued at Waiting Room #{$pos} ({$queueNo}).",
                'data'        => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
            ];
        }, $stateFile, $nowOverride);

        $sc = (int) ($res['status_code'] ?? 200);
        unset($res['status_code']);
        $res['token'] = tkt_issue_action_token();
        return ['status_code' => $sc, 'body' => $res];
    }

    if ($action === 'complete') {
        $rlTx = tkt_rate_limit_consume($pdo, 'queue_tx_min', $ipHash, 60, 60);
        if (!$rlTx['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlTx['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many checkout requests.']];
        }

        $ticketId = trim((string) ($body['ticket_id'] ?? ''));
        $qty = (int) ($body['qty'] ?? 1);
        $email = trim(strip_tags((string) ($body['email'] ?? '')));

        if ($qty < 1 || $qty > TKT_QUEUE_MAX_TICKETS_PER_TX) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Ticket quantity must be between 1 and ' . TKT_QUEUE_MAX_TICKETS_PER_TX . '.']];
        }
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Enter a valid email address for your E-Ticket.']];
        }

        $res = tkt_queue_with_lock(static function (array &$state, int $now) use ($clientId, $ticketId, $qty, $email): array {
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
                    'message'     => 'Checkout rejected. You do not hold an active slot.',
                    'data'        => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
                ];
            }

            if (!isset($state['tickets'][$ticketId])) {
                return [
                    'status_code' => 422,
                    'ok'          => false,
                    'message'     => 'Invalid ticket category.',
                    'data'        => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
                ];
            }

            $ticket = &$state['tickets'][$ticketId];
            $remaining = max(0, ((int) ($ticket['quota'] ?? 0)) - ((int) ($ticket['sold'] ?? 0)));
            if ($qty > $remaining) {
                return [
                    'status_code' => 409,
                    'ok'          => false,
                    'message'     => $remaining === 0
                        ? "Sorry, {$ticket['name']} just SOLD OUT!"
                        : "Only {$remaining} ticket(s) remaining for {$ticket['name']}.",
                    'data'        => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
                ];
            }

            $ticket['sold'] = ((int) ($ticket['sold'] ?? 0)) + $qty;
            $unitPrice = (int) ($ticket['price'] ?? 0);
            $totalPrice = $unitPrice * $qty;

            $buyer = $state['active'][$foundIndex];
            array_splice($state['active'], (int) $foundIndex, 1);

            $order = [
                'booking_code' => tkt_queue_generate_booking_code(),
                'queue_no'     => (string) ($buyer['queue_no'] ?? ''),
                'buyer_name'   => (string) ($buyer['name'] ?? ''),
                'email'        => $email,
                'ticket_id'    => $ticketId,
                'ticket_name'  => (string) ($ticket['name'] ?? ''),
                'section'      => (string) ($ticket['section'] ?? ''),
                'qty'          => $qty,
                'unit_price'   => $unitPrice,
                'total_price'  => $totalPrice,
                'purchased_at' => gmdate('Y-m-d H:i:s', $now + (7 * 3600)),
            ];

            $state['orders'][] = $order;
            if (count($state['orders']) > 100) {
                $state['orders'] = array_slice($state['orders'], -100);
            }

            tkt_queue_cleanup_and_promote($state, $now);

            return [
                'status_code' => 200,
                'ok'          => true,
                'message'     => 'Ticket purchase complete! Save your E-Ticket.',
                'order'       => $order,
                'data'        => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
            ];
        }, $stateFile, $nowOverride);

        $sc = (int) ($res['status_code'] ?? 200);
        unset($res['status_code']);
        $res['token'] = tkt_issue_action_token();
        return ['status_code' => $sc, 'body' => $res];
    }

    if ($action === 'leave') {
        $rlTx = tkt_rate_limit_consume($pdo, 'queue_tx_min', $ipHash, 60, 60);
        if (!$rlTx['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlTx['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $res = tkt_queue_with_lock(static function (array &$state, int $now) use ($clientId): array {
            $state['active'] = array_values(array_filter($state['active'], static function (array $u) use ($clientId): bool {
                return ($u['client_id'] ?? '') !== $clientId;
            }));
            $state['waiting'] = array_values(array_filter($state['waiting'], static function (array $u) use ($clientId): bool {
                return ($u['client_id'] ?? '') !== $clientId;
            }));
            tkt_queue_cleanup_and_promote($state, $now);
            return [
                'ok'      => true,
                'message' => 'Left the queue cleanly.',
                'data'    => tkt_queue_build_visitor_snapshot($state, $clientId, $now),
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
    $adminToken = (string) ($_SERVER['HTTP_X_TKT_ADMIN_TOKEN'] ?? ($body['admin_token'] ?? ''));

    try {
        $pdo = tkt_pdo();
        $res = tkt_queue_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash(), false, null, null, $adminToken);
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Queue service temporarily unavailable.'], 500);
    }
}
