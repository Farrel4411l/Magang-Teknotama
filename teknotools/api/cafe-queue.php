<?php
/**
 * TeknoTools — Hardened Kopiskuy Cafe Order Queue Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from cafe-queue-testpunyalee:
 * - Antrean pemesanan kafe (Kopiskuy) dengan maks 3 slot CONFIRMED aktif (60 detik)
 * - Slot berlebih masuk WAITING dan otomatis dipromosikan saat slot aktif kedaluwarsa
 * - Atomic flock(LOCK_EX) JSON state di data/cafe_queue_state.json (403 protected)
 * - Same-Origin guard, HMAC action token, XSS sanitize, & SQLite3 rate limiting
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!defined('TKT_CAFE_MAX_ACTIVE')) {
    define('TKT_CAFE_MAX_ACTIVE', 3);
}
if (!defined('TKT_CAFE_SLOT_SECONDS')) {
    define('TKT_CAFE_SLOT_SECONDS', 60);
}

function tkt_cafe_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_cafe_menu_list(): array
{
    return [
        'Kopi Susu Gula Aren',
        'Matcha Latte',
        'Caramel Macchiato',
        'Croissant Butter',
        'Americano Iced',
    ];
}

function tkt_cafe_default_state(): array
{
    return [
        'counter' => 0,
        'queues'  => [],
    ];
}

function tkt_cafe_sync(array &$state, int $now): void
{
    $activeCount = 0;
    foreach ($state['queues'] as &$q) {
        if (($q['status'] ?? '') === 'CONFIRMED') {
            if ((int) ($q['expires_at'] ?? 0) <= $now) {
                $q['status'] = 'EXPIRED';
            } else {
                $activeCount++;
            }
        }
    }
    unset($q);

    foreach ($state['queues'] as &$q) {
        if ($activeCount >= TKT_CAFE_MAX_ACTIVE) {
            break;
        }
        if (($q['status'] ?? '') === 'WAITING') {
            $q['status'] = 'CONFIRMED';
            $q['expires_at'] = $now + TKT_CAFE_SLOT_SECONDS;
            $activeCount++;
        }
    }
    unset($q);

    if (count($state['queues']) > 80) {
        $state['queues'] = array_slice($state['queues'], -80);
    }
}

function tkt_cafe_with_lock(callable $callback, ?string $stateFile = null, ?int $nowOverride = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/cafe_queue_state.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open cafe queue storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire cafe queue lock.');
    }

    try {
        rewind($fp);
        $raw = stream_get_contents($fp);
        $state = json_decode($raw ?: '', true);
        if (!is_array($state) || !is_array($state['queues'] ?? null) || !isset($state['counter'])) {
            $state = tkt_cafe_default_state();
        }

        $now = $nowOverride ?? time();
        tkt_cafe_sync($state, $now);

        $result = $callback($state, $now);

        tkt_cafe_sync($state, $now);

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

function tkt_cafe_handle_api(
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
        $rlRead = tkt_rate_limit_consume($pdo, 'cafe_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $data = tkt_cafe_with_lock(static function (array &$state, int $now): array {
            return [
                'server_now' => $now,
                'queues'     => array_values($state['queues']),
            ];
        }, $stateFile, $nowOverride);

        return [
            'status_code' => 200,
            'body'        => [
                'ok'         => true,
                'token'      => tkt_issue_action_token(),
                'server_now' => $data['server_now'],
                'queues'     => $data['queues'],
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

    if ($action === 'enqueue') {
        $rlWrite = tkt_rate_limit_consume($pdo, 'cafe_enq_min', $ipHash, 60, 30);
        if (!$rlWrite['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlWrite['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many order requests.']];
        }

        $rawName = (string) ($body['customer_name'] ?? '');
        if (strip_tags($rawName) !== $rawName || preg_match('/[\x00-\x1f\x7f]/', $rawName) === 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid characters in customer name.']];
        }
        $customerName = tkt_cafe_utf8_substr(trim((string) preg_replace('/\s+/', ' ', $rawName)), 0, 45);
        if ($customerName === '') {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Customer name is required.']];
        }

        $menuChoice = trim((string) ($body['menu_choice'] ?? ''));
        if (!in_array($menuChoice, tkt_cafe_menu_list(), true)) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Please select a valid menu item.']];
        }

        $partySize = (int) ($body['party_size'] ?? 0);
        if ($partySize < 1 || $partySize > 12) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Party size must be between 1 and 12.']];
        }

        $res = tkt_cafe_with_lock(static function (array &$state, int $now) use ($customerName, $menuChoice, $partySize): array {
            $state['counter']++;
            $qNum = (int) $state['counter'];

            $activeCount = 0;
            foreach ($state['queues'] as $q) {
                if (($q['status'] ?? '') === 'CONFIRMED') {
                    $activeCount++;
                }
            }

            $isConfirmed = $activeCount < TKT_CAFE_MAX_ACTIVE;
            $entry = [
                'id'            => $qNum,
                'queue_number'  => $qNum,
                'customer_name' => $customerName,
                'menu_choice'   => $menuChoice,
                'party_size'    => $partySize,
                'status'        => $isConfirmed ? 'CONFIRMED' : 'WAITING',
                'expires_at'    => $isConfirmed ? ($now + TKT_CAFE_SLOT_SECONDS) : null,
                'created_at'    => $now,
            ];
            $state['queues'][] = $entry;

            return [
                'entry'      => $entry,
                'server_now' => $now,
                'queues'     => array_values($state['queues']),
            ];
        }, $stateFile, $nowOverride);

        return [
            'status_code' => 200,
            'body'        => [
                'ok'         => true,
                'token'      => tkt_issue_action_token(),
                'entry'      => $res['entry'],
                'server_now' => $res['server_now'],
                'queues'     => $res['queues'],
            ],
        ];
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
        $res = tkt_cafe_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash());
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Cafe queue service unavailable.'], 500);
    }
}
