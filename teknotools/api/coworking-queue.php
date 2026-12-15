<?php
/**
 * TeknoTools — Hardened Co-Working Desk Booking Queue Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from coworking-queuepunyaclau:
 * - Maksimal 3 pengguna bersamaan memilih 10 Meja Fokus (FIFO Waiting Room)
 * - Timeout pilih meja 30 detik & heartbeat offline 12 detik
 * - Atomic flock(LOCK_EX) JSON state di data/coworking_queue.json (403 protected)
 * - Zero session_start() /tmp dependency, Same-Origin, HMAC action token, XSS sanitize, & SQLite3 rate limit
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!defined('TKT_CW_MAX_ACTIVE')) {
    define('TKT_CW_MAX_ACTIVE', 3);
}
if (!defined('TKT_CW_TIMEOUT_SEC')) {
    define('TKT_CW_TIMEOUT_SEC', 30);
}
if (!defined('TKT_CW_HEARTBEAT_SEC')) {
    define('TKT_CW_HEARTBEAT_SEC', 12);
}
if (!defined('TKT_CW_MAX_QUEUE')) {
    define('TKT_CW_MAX_QUEUE', 80);
}
if (!defined('TKT_CW_ADMIN_PIN')) {
    define('TKT_CW_ADMIN_PIN', '123');
}

function tkt_cw_issue_admin_token(): string
{
    $payload = 'cwadm|' . time() . '|' . bin2hex(random_bytes(8));
    $sig = hash_hmac('sha256', $payload, tkt_get_app_key(), true);
    return tkt_b64url_encode($payload) . '.' . tkt_b64url_encode($sig);
}

function tkt_cw_verify_admin_token(string $token, int $maxAgeSeconds = 7200): bool
{
    $parts = explode('.', trim($token), 2);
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
    if (count($seg) !== 3 || $seg[0] !== 'cwadm') {
        return false;
    }
    $age = time() - (int) $seg[1];
    return $age >= 0 && $age <= $maxAgeSeconds;
}

function tkt_cw_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_cw_default_tables(): array
{
    $tables = [];
    for ($i = 1; $i <= 10; $i++) {
        $tables[] = [
            'id'        => $i,
            'name'      => 'Meja Fokus #' . $i,
            'booked_by' => null,
        ];
    }
    return $tables;
}

function tkt_cw_default_state(): array
{
    return [
        'active_users' => [],
        'queue'        => [],
        'tables'       => tkt_cw_default_tables(),
    ];
}

function tkt_cw_cleanup_and_promote(array &$state, int $now): void
{
    foreach ($state['active_users'] as $id => $info) {
        $expired = ((int) ($info['expires_at'] ?? 0)) <= $now;
        $stale   = ($now - ((int) ($info['last_seen'] ?? $now))) > TKT_CW_HEARTBEAT_SEC;
        if ($expired || $stale) {
            unset($state['active_users'][$id]);
        }
    }

    $state['queue'] = array_values(array_filter(
        $state['queue'],
        static function (array $q) use ($now): bool {
            return ($now - ((int) ($q['last_seen'] ?? 0))) <= TKT_CW_HEARTBEAT_SEC;
        }
    ));

    while (count($state['active_users']) < TKT_CW_MAX_ACTIVE && count($state['queue']) > 0) {
        $nextUser = array_shift($state['queue']);
        if (!is_array($nextUser) || empty($nextUser['id'])) {
            break;
        }
        $uid = (string) $nextUser['id'];
        $state['active_users'][$uid] = [
            'name'       => (string) ($nextUser['name'] ?? 'Peserta'),
            'expires_at' => $now + TKT_CW_TIMEOUT_SEC,
            'last_seen'  => $now,
        ];
    }
}

function tkt_cw_with_lock(callable $callback, ?string $stateFile = null, ?int $nowOverride = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/coworking_queue.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open coworking queue storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire coworking queue lock.');
    }

    try {
        rewind($fp);
        $raw = stream_get_contents($fp);
        $state = json_decode($raw ?: '', true);

        if (
            !is_array($state)
            || !is_array($state['active_users'] ?? null)
            || !is_array($state['queue'] ?? null)
            || !is_array($state['tables'] ?? null)
        ) {
            $state = tkt_cw_default_state();
        }

        $now = $nowOverride ?? time();
        tkt_cw_cleanup_and_promote($state, $now);

        $result = $callback($state, $now);

        tkt_cw_cleanup_and_promote($state, $now);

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

function tkt_cw_build_snapshot(array $state, string $userId, int $now): array
{
    $status = 'waiting';
    $queuePosition = null;
    $remainingSeconds = 0;

    if ($userId !== '' && isset($state['active_users'][$userId])) {
        $status = 'active';
        $remainingSeconds = max(0, ((int) ($state['active_users'][$userId]['expires_at'] ?? 0)) - $now);
    } elseif ($userId !== '') {
        foreach ($state['queue'] as $idx => $q) {
            if (($q['id'] ?? '') === $userId) {
                $queuePosition = (int) $idx + 1;
                break;
            }
        }
    }

    // Jangan bocorkan userId asli peserta lain pada payload publik
    $activeUsersPublic = [];
    foreach ($state['active_users'] as $uid => $info) {
        $activeUsersPublic[] = [
            'name'              => (string) ($info['name'] ?? 'Peserta'),
            'remaining_seconds' => max(0, ((int) ($info['expires_at'] ?? 0)) - $now),
            'is_me'             => $userId !== '' && ((string) $uid === $userId),
        ];
    }

    $queuePublic = [];
    foreach ($state['queue'] as $idx => $q) {
        $queuePublic[] = [
            'position' => (int) $idx + 1,
            'name'     => (string) ($q['name'] ?? 'Peserta'),
            'is_me'    => $userId !== '' && (($q['id'] ?? '') === $userId),
        ];
    }

    return [
        'status'            => $status,
        'queue_position'    => $queuePosition,
        'queue_total'       => count($queuePublic),
        'active_count'      => count($activeUsersPublic),
        'max_active'        => TKT_CW_MAX_ACTIVE,
        'active_users'      => $activeUsersPublic,
        'queue_list'        => $queuePublic,
        'remaining_seconds' => $remainingSeconds,
        'tables'            => $state['tables'],
    ];
}

function tkt_cw_sanitize_name(string $raw, string $fallbackId): array
{
    if (strip_tags($raw) !== $raw || preg_match('/[\x00-\x1f\x7f]/', $raw) === 1) {
        return ['ok' => false, 'name' => ''];
    }
    $trimmed = trim((string) preg_replace('/\s+/', ' ', $raw));
    if ($trimmed === '') {
        $suffix = substr(preg_replace('/[^a-zA-Z0-9]/', '', $fallbackId) ?: '100', -4);
        $trimmed = 'Peserta #' . $suffix;
    }
    return ['ok' => true, 'name' => tkt_cw_utf8_substr($trimmed, 0, 32)];
}

function tkt_cw_handle_api(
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
    $rawUid = (string) ($body['user_id'] ?? ($query['user_id'] ?? ''));
    $userId = (string) preg_replace('/[^a-zA-Z0-9_-]/', '', $rawUid);
    if (strlen($userId) > 64) {
        $userId = substr($userId, 0, 64);
    }

    if ($method === 'GET' && $action === 'bootstrap') {
        $rlRead = tkt_rate_limit_consume($pdo, 'cw_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Rate limit reached.']];
        }

        $snap = tkt_cw_with_lock(static function (array &$state, int $now) use ($userId): array {
            return tkt_cw_build_snapshot($state, $userId, $now);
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

    if ($action === 'admin_login') {
        $rlLogin = tkt_rate_limit_consume($pdo, 'cw_adm_login', $ipHash, 300, 15);
        if (!$rlLogin['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlLogin['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many login attempts. Wait 5 minutes.']];
        }
        $pin = (string) ($body['pin'] ?? '');
        if (hash_equals(TKT_CW_ADMIN_PIN, $pin)) {
            return [
                'status_code' => 200,
                'body'        => [
                    'ok'          => true,
                    'token'       => tkt_issue_action_token(),
                    'admin_token' => tkt_cw_issue_admin_token(),
                    'message'     => 'Admin PIN verified.',
                ],
            ];
        }
        return ['status_code' => 401, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid Admin PIN.']];
    }

    if ($action !== 'reset' && strlen($userId) < 4) {
        return ['status_code' => 400, 'body' => ['ok' => false, 'message' => 'Invalid user_id parameter.']];
    }

    if ($action === 'reset') {
        if (!tkt_cw_verify_admin_token($adminToken)) {
            return ['status_code' => 401, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Admin PIN required to reset data.']];
        }

        $rlReset = tkt_rate_limit_consume($pdo, 'cw_reset_min', $ipHash, 60, 12);
        if (!$rlReset['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlReset['retry_after'], 'body' => ['ok' => false, 'message' => 'Reset cooldown active.']];
        }

        $res = tkt_cw_with_lock(static function (array &$state, int $now) use ($userId): array {
            $state = tkt_cw_default_state();
            return [
                'ok'      => true,
                'message' => 'All 10 focus desks and active queue slots have been reset.',
                'data'    => tkt_cw_build_snapshot($state, $userId, $now),
            ];
        }, $stateFile, $nowOverride);

        $res['token'] = tkt_issue_action_token();
        return ['status_code' => 200, 'body' => $res];
    }

    $nameCheck = tkt_cw_sanitize_name((string) ($body['name'] ?? ''), $userId);
    if (!$nameCheck['ok']) {
        return ['status_code' => 422, 'body' => ['ok' => false, 'message' => 'Invalid characters in participant name.']];
    }
    $userName = $nameCheck['name'];

    if ($action === 'leave') {
        $rlLeave = tkt_rate_limit_consume($pdo, 'cw_tx_min', $ipHash, 60, 60);
        if (!$rlLeave['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlLeave['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $res = tkt_cw_with_lock(static function (array &$state, int $now) use ($userId): array {
            unset($state['active_users'][$userId]);
            $state['queue'] = array_values(array_filter($state['queue'], static function (array $q) use ($userId): bool {
                return ($q['id'] ?? '') !== $userId;
            }));
            tkt_cw_cleanup_and_promote($state, $now);
            return [
                'ok'      => true,
                'message' => 'Exited the coworking session.',
                'data'    => tkt_cw_build_snapshot($state, $userId, $now),
            ];
        }, $stateFile, $nowOverride);

        $res['token'] = tkt_issue_action_token();
        return ['status_code' => 200, 'body' => $res];
    }

    if ($action === 'heartbeat') {
        $rlHb = tkt_rate_limit_consume($pdo, 'cw_read_min', $ipHash, 60, 240);
        if (!$rlHb['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlHb['retry_after'], 'body' => ['ok' => false, 'message' => 'Polling rate limit reached.']];
        }

        $res = tkt_cw_with_lock(static function (array &$state, int $now) use ($userId, $userName): array {
            if (isset($state['active_users'][$userId])) {
                $state['active_users'][$userId]['last_seen'] = $now;
                $state['active_users'][$userId]['name'] = $userName;
            } else {
                $foundIdx = null;
                foreach ($state['queue'] as $idx => $q) {
                    if (($q['id'] ?? '') === $userId) {
                        $foundIdx = $idx;
                        break;
                    }
                }
                if ($foundIdx !== null) {
                    $state['queue'][$foundIdx]['last_seen'] = $now;
                    $state['queue'][$foundIdx]['name'] = $userName;
                } else {
                    if (count($state['queue']) >= TKT_CW_MAX_QUEUE && count($state['active_users']) >= TKT_CW_MAX_ACTIVE) {
                        return [
                            'status_code' => 503,
                            'ok'          => false,
                            'message'     => 'Waiting room capacity full.',
                            'data'        => tkt_cw_build_snapshot($state, $userId, $now),
                        ];
                    }
                    $state['queue'][] = [
                        'id'        => $userId,
                        'name'      => $userName,
                        'last_seen' => $now,
                    ];
                }
            }

            tkt_cw_cleanup_and_promote($state, $now);

            return [
                'status_code' => 200,
                'ok'          => true,
                'data'        => tkt_cw_build_snapshot($state, $userId, $now),
            ];
        }, $stateFile, $nowOverride);

        $sc = (int) ($res['status_code'] ?? 200);
        unset($res['status_code']);
        $res['token'] = tkt_issue_action_token();
        return ['status_code' => $sc, 'body' => $res];
    }

    if ($action === 'book') {
        $rlBook = tkt_rate_limit_consume($pdo, 'cw_tx_min', $ipHash, 60, 60);
        if (!$rlBook['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlBook['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many booking attempts.']];
        }

        $tableId = (int) ($body['table_id'] ?? 0);
        if ($tableId < 1 || $tableId > 10) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'message' => 'Invalid desk ID (must be 1..10).']];
        }

        $res = tkt_cw_with_lock(static function (array &$state, int $now) use ($userId, $userName, $tableId): array {
            if (isset($state['active_users'][$userId])) {
                $state['active_users'][$userId]['last_seen'] = $now;
            }

            if (!isset($state['active_users'][$userId])) {
                return [
                    'status_code' => 409,
                    'ok'          => false,
                    'message'     => 'Rejected! You are still in the waiting queue, not in an active slot.',
                    'data'        => tkt_cw_build_snapshot($state, $userId, $now),
                ];
            }

            $booked = false;
            $tableName = 'Meja Fokus #' . $tableId;
            $conflict = false;
            foreach ($state['tables'] as &$table) {
                if ((int) ($table['id'] ?? 0) === $tableId) {
                    $tableName = (string) ($table['name'] ?? $tableName);
                    if (($table['booked_by'] ?? null) === null) {
                        $table['booked_by'] = $userName;
                        $booked = true;
                    } else {
                        $conflict = true;
                    }
                    break;
                }
            }
            unset($table);

            if ($booked) {
                unset($state['active_users'][$userId]);
                tkt_cw_cleanup_and_promote($state, $now);
                return [
                    'status_code' => 200,
                    'ok'          => true,
                    'message'     => "Booked {$tableName} successfully!",
                    'data'        => tkt_cw_build_snapshot($state, $userId, $now),
                ];
            }

            return [
                'status_code' => $conflict ? 409 : 404,
                'ok'          => false,
                'message'     => $conflict ? "{$tableName} was already claimed." : 'Desk not found.',
                'data'        => tkt_cw_build_snapshot($state, $userId, $now),
            ];
        }, $stateFile, $nowOverride);

        $sc = (int) ($res['status_code'] ?? 200);
        unset($res['status_code']);
        $res['token'] = tkt_issue_action_token();
        return ['status_code' => $sc, 'body' => $res];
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
        $res = tkt_cw_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash(), false, null, null, $adminToken);
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Coworking queue service temporarily unavailable.'], 500);
    }
}
