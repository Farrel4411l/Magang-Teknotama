<?php
/**
 * TeknoTools — Hardened Reservation Queue Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from weebpunyahulaimi (reservasi):
 * - Dihapus: exec(), worker.php, & session_start()
 * - Atomic flock(LOCK_EX) JSON state di data/reservation_queue_state.json (403 protected)
 * - Same-Origin guard, HMAC action token, XSS sanitize, & SQLite3 rate limiting
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!defined('TKT_RESV_CAPACITY')) {
    define('TKT_RESV_CAPACITY', 100);
}

function tkt_resv_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_resv_default_state(): array
{
    return [
        'counter' => 0,
        'items'   => [],
    ];
}

function tkt_resv_with_lock(callable $callback, ?string $stateFile = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/reservation_queue_state.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open reservation queue storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire reservation queue lock.');
    }

    try {
        rewind($fp);
        $raw = stream_get_contents($fp);
        $state = json_decode($raw ?: '', true);
        if (!is_array($state) || !is_array($state['items'] ?? null) || !isset($state['counter'])) {
            $state = tkt_resv_default_state();
        }

        $result = $callback($state);

        if (count($state['items']) > TKT_RESV_CAPACITY) {
            $state['items'] = array_slice($state['items'], -TKT_RESV_CAPACITY);
        }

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

function tkt_resv_handle_api(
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

    $action = strtolower(trim((string) ($query['action'] ?? ($body['action'] ?? 'list'))));

    if ($method === 'GET' && $action === 'list') {
        $rlRead = tkt_rate_limit_consume($pdo, 'resv_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $items = tkt_resv_with_lock(static function (array &$state): array {
            return array_values($state['items']);
        }, $stateFile);

        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'items' => $items]];
    }

    if ($method !== 'POST') {
        return ['status_code' => 405, 'body' => ['ok' => false, 'message' => 'Method not allowed.']];
    }

    $tokCheck = tkt_verify_action_token($token, 0, 7200);
    if (!$tokCheck['ok']) {
        return ['status_code' => 403, 'body' => ['ok' => false, 'message' => 'Security token invalid or expired. Please reload the page.']];
    }

    if ($action === 'reserve') {
        $rlWrite = tkt_rate_limit_consume($pdo, 'resv_write_min', $ipHash, 60, 30);
        if (!$rlWrite['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlWrite['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many reservation requests.']];
        }

        $rawName = (string) ($body['guest_name'] ?? '');
        if (strip_tags($rawName) !== $rawName || preg_match('/[\x00-\x1f\x7f]/', $rawName) === 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid characters in guest name.']];
        }
        $guestName = tkt_resv_utf8_substr(trim((string) preg_replace('/\s+/', ' ', $rawName)), 0, 45);
        if ($guestName === '') {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Guest name is required.']];
        }

        $partySize = max(1, min(12, (int) ($body['party_size'] ?? 2)));
        $slotTime = tkt_resv_utf8_substr(trim(strip_tags((string) ($body['slot_time'] ?? '19:00'))), 0, 16);

        $res = tkt_resv_with_lock(static function (array &$state) use ($guestName, $partySize, $slotTime): array {
            $state['counter']++;
            $id = (int) $state['counter'];
            $code = 'RSV-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
            $entry = [
                'id'         => $id,
                'code'       => $code,
                'guest_name' => $guestName,
                'party_size' => $partySize,
                'slot_time'  => $slotTime,
                'status'     => 'CONFIRMED',
            ];
            $state['items'][] = $entry;
            return ['entry' => $entry, 'items' => array_values($state['items'])];
        }, $stateFile);

        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'entry' => $res['entry'], 'items' => $res['items']]];
    }

    if ($action === 'cancel') {
        $id = (int) ($body['id'] ?? 0);
        $items = tkt_resv_with_lock(static function (array &$state) use ($id): array {
            foreach ($state['items'] as &$it) {
                if ((int) ($it['id'] ?? 0) === $id) {
                    $it['status'] = 'CANCELLED';
                    break;
                }
            }
            unset($it);
            return array_values($state['items']);
        }, $stateFile);
        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'items' => $items]];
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
        $res = tkt_resv_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash());
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Reservation queue service unavailable.'], 500);
    }
}
