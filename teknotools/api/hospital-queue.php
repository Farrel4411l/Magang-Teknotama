<?php
/**
 * TeknoTools — Hardened Hospital Polyclinic Queue Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from antrian-rumah-sakitpunyadelfin (Node/Express -> PHP 8.3 cPanel):
 * - Antrean Poliklinik Rumah Sakit (Poli Umum A, Poli Gigi B, Poli Anak C)
 * - Atomic flock(LOCK_EX) JSON state di data/hospital_queue_state.json (403 protected)
 * - Same-Origin guard, HMAC action token, XSS sanitize, & SQLite3 rate limiting
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

function tkt_hosp_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_hosp_polyclinics(): array
{
    return [
        'umum' => ['prefix' => 'A', 'name' => 'Poli Umum'],
        'gigi' => ['prefix' => 'B', 'name' => 'Poli Gigi'],
        'anak' => ['prefix' => 'C', 'name' => 'Poli Anak'],
    ];
}

function tkt_hosp_default_state(): array
{
    return [
        'counters' => ['umum' => 0, 'gigi' => 0, 'anak' => 0],
        'serving'  => ['umum' => null, 'gigi' => null, 'anak' => null],
        'waiting'  => [],
    ];
}

function tkt_hosp_with_lock(callable $callback, ?string $stateFile = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/hospital_queue_state.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open hospital queue storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire hospital queue lock.');
    }

    try {
        rewind($fp);
        $raw = stream_get_contents($fp);
        $state = json_decode($raw ?: '', true);
        if (
            !is_array($state)
            || !is_array($state['counters'] ?? null)
            || !is_array($state['serving'] ?? null)
            || !is_array($state['waiting'] ?? null)
        ) {
            $state = tkt_hosp_default_state();
        }

        $result = $callback($state);

        if (count($state['waiting']) > 100) {
            $state['waiting'] = array_slice($state['waiting'], 0, 100);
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

function tkt_hosp_handle_api(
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

    if ($method === 'GET' && $action === 'status') {
        $rlRead = tkt_rate_limit_consume($pdo, 'hosp_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $data = tkt_hosp_with_lock(static function (array &$state): array {
            return [
                'serving' => $state['serving'],
                'waiting' => array_values($state['waiting']),
            ];
        }, $stateFile);

        return [
            'status_code' => 200,
            'body'        => [
                'ok'    => true,
                'token' => tkt_issue_action_token(),
                'data'  => $data,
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

    $polis = tkt_hosp_polyclinics();

    if ($action === 'register') {
        $rlWrite = tkt_rate_limit_consume($pdo, 'hosp_reg_min', $ipHash, 60, 30);
        if (!$rlWrite['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlWrite['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many registrations.']];
        }

        $rawName = (string) ($body['patient_name'] ?? '');
        if (strip_tags($rawName) !== $rawName || preg_match('/[\x00-\x1f\x7f]/', $rawName) === 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid characters in patient name.']];
        }
        $patientName = tkt_hosp_utf8_substr(trim((string) preg_replace('/\s+/', ' ', $rawName)), 0, 45);
        if ($patientName === '') {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Patient name is required.']];
        }

        $poli = strtolower(trim((string) ($body['poli'] ?? 'umum')));
        if (!isset($polis[$poli])) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid polyclinic selection.']];
        }

        $res = tkt_hosp_with_lock(static function (array &$state) use ($patientName, $poli, $polis): array {
            $state['counters'][$poli] = (int) ($state['counters'][$poli] ?? 0) + 1;
            $ticket = $polis[$poli]['prefix'] . '-' . str_pad((string) $state['counters'][$poli], 3, '0', STR_PAD_LEFT);
            $entry = [
                'ticket'       => $ticket,
                'patient_name' => $patientName,
                'poli'         => $poli,
                'poli_name'    => $polis[$poli]['name'],
                'created_at'   => time(),
            ];
            $state['waiting'][] = $entry;
            return [
                'ticket'  => $entry,
                'serving' => $state['serving'],
                'waiting' => array_values($state['waiting']),
            ];
        }, $stateFile);

        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'data' => $res]];
    }

    if ($action === 'call_next') {
        $poli = strtolower(trim((string) ($body['poli'] ?? 'umum')));
        if (!isset($polis[$poli])) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid polyclinic selection.']];
        }

        $res = tkt_hosp_with_lock(static function (array &$state) use ($poli): array {
            $nextIdx = null;
            foreach ($state['waiting'] as $idx => $item) {
                if (($item['poli'] ?? '') === $poli) {
                    $nextIdx = $idx;
                    break;
                }
            }
            if ($nextIdx === null) {
                $state['serving'][$poli] = null;
            } else {
                $picked = $state['waiting'][$nextIdx];
                array_splice($state['waiting'], $nextIdx, 1);
                $state['serving'][$poli] = $picked;
            }
            return [
                'serving' => $state['serving'],
                'waiting' => array_values($state['waiting']),
            ];
        }, $stateFile);

        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'data' => $res]];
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
        $res = tkt_hosp_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash());
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Hospital queue service unavailable.'], 500);
    }
}
