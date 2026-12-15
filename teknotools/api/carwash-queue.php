<?php
/**
 * TeknoTools — Hardened AutoClean Car Wash Queue Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from autocleanpunyaeyga:
 * - Antrean cuci kendaraan AutoClean (Cuci Reguler, Cuci + Wax, Cuci Detailing)
 * - Atomic flock(LOCK_EX) JSON state di data/carwash_queue_state.json (403 protected)
 * - Same-Origin guard, HMAC action token, XSS sanitize, & SQLite3 rate limiting
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

function tkt_cw2_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_cw2_packages(): array
{
    return ['Cuci Reguler', 'Cuci + Wax', 'Cuci Detailing'];
}

function tkt_cw2_default_state(): array
{
    return ['counter' => 0, 'items' => []];
}

function tkt_cw2_with_lock(callable $callback, ?string $stateFile = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/carwash_queue_state.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open carwash queue storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire carwash queue lock.');
    }

    try {
        rewind($fp);
        $raw = stream_get_contents($fp);
        $state = json_decode($raw ?: '', true);
        if (!is_array($state) || !is_array($state['items'] ?? null) || !isset($state['counter'])) {
            $state = tkt_cw2_default_state();
        }

        $result = $callback($state);

        if (count($state['items']) > 80) {
            $state['items'] = array_slice($state['items'], -80);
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

function tkt_cw2_handle_api(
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
        $rlRead = tkt_rate_limit_consume($pdo, 'cw2_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $items = tkt_cw2_with_lock(static function (array &$state): array {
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

    if ($action === 'enqueue') {
        $rlWrite = tkt_rate_limit_consume($pdo, 'cw2_enq_min', $ipHash, 60, 30);
        if (!$rlWrite['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlWrite['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $rawName = (string) ($body['customer_name'] ?? '');
        if (strip_tags($rawName) !== $rawName || preg_match('/[\x00-\x1f\x7f]/', $rawName) === 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid characters in customer name.']];
        }
        $customerName = tkt_cw2_utf8_substr(trim((string) preg_replace('/\s+/', ' ', $rawName)), 0, 45);
        if ($customerName === '') {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Customer name is required.']];
        }

        $package = trim((string) ($body['package'] ?? 'Cuci Reguler'));
        if (!in_array($package, tkt_cw2_packages(), true)) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid wash package.']];
        }

        $res = tkt_cw2_with_lock(static function (array &$state) use ($customerName, $package): array {
            $state['counter']++;
            $id = (int) $state['counter'];
            $entry = [
                'id'            => $id,
                'ticket'        => 'AC-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT),
                'customer_name' => $customerName,
                'package'       => $package,
                'status'        => 'Menunggu',
            ];
            $state['items'][] = $entry;
            return ['entry' => $entry, 'items' => array_values($state['items'])];
        }, $stateFile);

        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'entry' => $res['entry'], 'items' => $res['items']]];
    }

    if ($action === 'advance') {
        $id = (int) ($body['id'] ?? 0);
        $items = tkt_cw2_with_lock(static function (array &$state) use ($id): array {
            foreach ($state['items'] as &$it) {
                if ((int) ($it['id'] ?? 0) === $id) {
                    if (($it['status'] ?? '') === 'Menunggu') {
                        $it['status'] = 'Dicuci';
                    } elseif (($it['status'] ?? '') === 'Dicuci') {
                        $it['status'] = 'Selesai';
                    }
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
        $res = tkt_cw2_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash());
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Carwash queue service unavailable.'], 500);
    }
}
