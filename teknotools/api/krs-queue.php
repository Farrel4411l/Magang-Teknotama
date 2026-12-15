<?php
/**
 * TeknoTools — Hardened War KRS Queue Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from war-krspunyafaiz:
 * - Kuota maksimal 3 mahasiswa masuk memilih KRS bersamaan (batas waktu 30 detik)
 * - Mahasiswa ke-4+ masuk WAITING_LIST dan otomatis dipromosikan saat ada slot kosong/timeout
 * - Atomic flock(LOCK_EX) JSON state di data/krs_queue_state.json (403 protected)
 * - Same-Origin guard, HMAC action token, XSS sanitize, & SQLite3 rate limiting
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!defined('TKT_KRS_MAX_SEATS')) {
    define('TKT_KRS_MAX_SEATS', 3);
}
if (!defined('TKT_KRS_TIMEOUT_SECONDS')) {
    define('TKT_KRS_TIMEOUT_SECONDS', 30);
}

function tkt_krs_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_krs_default_state(): array
{
    return [
        'counter' => 0,
        'active'  => [],
        'waiting' => [],
    ];
}

function tkt_krs_sync(array &$state, int $now): void
{
    $kept = [];
    foreach ($state['active'] as $u) {
        if (!is_array($u)) {
            continue;
        }
        if (($now - (int) ($u['entered_at'] ?? 0)) < TKT_KRS_TIMEOUT_SECONDS) {
            $kept[] = $u;
        }
    }
    $state['active'] = $kept;

    while (count($state['active']) < TKT_KRS_MAX_SEATS && count($state['waiting']) > 0) {
        $next = array_shift($state['waiting']);
        if (!is_array($next)) {
            break;
        }
        $next['status'] = 'BERHASIL';
        $next['entered_at'] = $now;
        $state['active'][] = $next;
    }
}

function tkt_krs_with_lock(callable $callback, ?string $stateFile = null, ?int $nowOverride = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/krs_queue_state.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open KRS queue storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire KRS queue lock.');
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
            $state = tkt_krs_default_state();
        }

        $now = $nowOverride ?? time();
        tkt_krs_sync($state, $now);

        $result = $callback($state, $now);

        tkt_krs_sync($state, $now);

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

function tkt_krs_handle_api(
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

    $action = strtolower(trim((string) ($query['action'] ?? ($body['action'] ?? 'list'))));

    if ($method === 'GET' && $action === 'list') {
        $rlRead = tkt_rate_limit_consume($pdo, 'krs_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $data = tkt_krs_with_lock(static function (array &$state, int $now): array {
            return [
                'server_now' => $now,
                'max_seats'  => TKT_KRS_MAX_SEATS,
                'active'     => array_values($state['active']),
                'waiting'    => array_values($state['waiting']),
            ];
        }, $stateFile, $nowOverride);

        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'data' => $data]];
    }

    if ($method !== 'POST') {
        return ['status_code' => 405, 'body' => ['ok' => false, 'message' => 'Method not allowed.']];
    }

    $tokCheck = tkt_verify_action_token($token, 0, 7200);
    if (!$tokCheck['ok']) {
        return ['status_code' => 403, 'body' => ['ok' => false, 'message' => 'Security token invalid or expired. Please reload the page.']];
    }

    if ($action === 'enqueue') {
        $rlWrite = tkt_rate_limit_consume($pdo, 'krs_enq_min', $ipHash, 60, 30);
        if (!$rlWrite['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlWrite['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $rawName = (string) ($body['student_name'] ?? '');
        if (strip_tags($rawName) !== $rawName || preg_match('/[\x00-\x1f\x7f]/', $rawName) === 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid characters in student name.']];
        }
        $studentName = tkt_krs_utf8_substr(trim((string) preg_replace('/\s+/', ' ', $rawName)), 0, 45);
        if ($studentName === '') {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Student name is required.']];
        }

        $res = tkt_krs_with_lock(static function (array &$state, int $now) use ($studentName): array {
            $state['counter']++;
            $qNum = (int) $state['counter'];
            $isActive = count($state['active']) < TKT_KRS_MAX_SEATS;
            $entry = [
                'id'           => $qNum,
                'queue_number' => $qNum,
                'student_name' => $studentName,
                'status'       => $isActive ? 'BERHASIL' : 'WAITING_LIST',
                'entered_at'   => $isActive ? $now : null,
            ];
            if ($isActive) {
                $state['active'][] = $entry;
            } else {
                $state['waiting'][] = $entry;
            }
            return [
                'entry'      => $entry,
                'server_now' => $now,
                'max_seats'  => TKT_KRS_MAX_SEATS,
                'active'     => array_values($state['active']),
                'waiting'    => array_values($state['waiting']),
            ];
        }, $stateFile, $nowOverride);

        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'data' => $res]];
    }

    if ($action === 'reset') {
        $data = tkt_krs_with_lock(static function (array &$state, int $now): array {
            $state = tkt_krs_default_state();
            return ['server_now' => $now, 'max_seats' => TKT_KRS_MAX_SEATS, 'active' => [], 'waiting' => []];
        }, $stateFile, $nowOverride);
        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'data' => $data]];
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
        $res = tkt_krs_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash());
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'KRS queue service unavailable.'], 500);
    }
}
