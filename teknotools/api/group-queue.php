<?php
/**
 * TeknoTools — Hardened Group Registration Queue Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from Web_Tech1_SistemAntrianpunyaivandi:
 * - Validasi ketat: maksimal 3 peserta per 1x transaksi (tolak <=0 atau >3 di backend)
 * - Penerbitan kode antrean berurut & penguncian file atomik flock()
 * - Data JSON runtime otomatis di data/group_queue.json (403 protected, maks 100 entri)
 * - Same-Origin guard, signed HMAC action token, sanitasi XSS, & rate limiting SQLite3
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!defined('TKT_GROUP_MAX_PEOPLE')) {
    define('TKT_GROUP_MAX_PEOPLE', 3);
}
if (!defined('TKT_GROUP_MAX_ENTRIES')) {
    define('TKT_GROUP_MAX_ENTRIES', 100);
}

function tkt_group_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_group_default_data(): array
{
    return [
        'nomor_terakhir' => 0,
        'antrean'        => [],
    ];
}

function tkt_group_read_handle($fp): array
{
    rewind($fp);
    $raw = stream_get_contents($fp);
    if (!is_string($raw) || trim($raw) === '') {
        return tkt_group_default_data();
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return tkt_group_default_data();
    }
    return [
        'nomor_terakhir' => (int) ($decoded['nomor_terakhir'] ?? 0),
        'antrean'        => is_array($decoded['antrean'] ?? null) ? $decoded['antrean'] : [],
    ];
}

function tkt_group_write_handle($fp, array $data): bool
{
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json)) {
        return false;
    }
    ftruncate($fp, 0);
    rewind($fp);
    $written = fwrite($fp, $json);
    fflush($fp);
    return $written !== false;
}

function tkt_group_handle_api(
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

    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/group_queue.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    if ($method === 'GET') {
        $rlRead = tkt_rate_limit_consume($pdo, 'grp_read_min', $ipHash, 60, 120);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $fp = @fopen($path, 'c+');
        if ($fp === false) {
            return ['status_code' => 500, 'body' => ['ok' => false, 'message' => 'Unable to open queue storage.']];
        }
        flock($fp, LOCK_SH);
        $data = tkt_group_read_handle($fp);
        flock($fp, LOCK_UN);
        fclose($fp);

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

    $action = strtolower(trim((string) ($body['action'] ?? ($query['action'] ?? 'register'))));

    if ($action === 'reset') {
        $rlReset = tkt_rate_limit_consume($pdo, 'grp_reset_min', $ipHash, 60, 12);
        if (!$rlReset['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlReset['retry_after'], 'body' => ['ok' => false, 'message' => 'Reset cooldown active.']];
        }

        $fp = @fopen($path, 'c+');
        if ($fp === false) {
            return ['status_code' => 500, 'body' => ['ok' => false, 'message' => 'Unable to open queue storage.']];
        }
        if (!flock($fp, LOCK_EX)) {
            fclose($fp);
            return ['status_code' => 503, 'body' => ['ok' => false, 'message' => 'Queue storage busy.']];
        }
        $resetData = tkt_group_default_data();
        $okWrite = tkt_group_write_handle($fp, $resetData);
        flock($fp, LOCK_UN);
        fclose($fp);

        if (!$okWrite) {
            return ['status_code' => 500, 'body' => ['ok' => false, 'message' => 'Failed to reset queue storage.']];
        }

        return [
            'status_code' => 200,
            'body'        => [
                'ok'      => true,
                'token'   => tkt_issue_action_token(),
                'message' => 'Queue list has been reset.',
                'data'    => $resetData,
            ],
        ];
    }

    if ($action === 'register') {
        $rlReg = tkt_rate_limit_consume($pdo, 'grp_reg_min', $ipHash, 60, 40);
        if (!$rlReg['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlReg['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many registrations. Please wait a minute.']];
        }

        $rawName = (string) ($body['leader_name'] ?? '');
        if (strip_tags($rawName) !== $rawName || preg_match('/[\x00-\x1f\x7f]/', $rawName) === 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid characters in participant name.']];
        }
        $leaderName = tkt_group_utf8_substr(trim((string) preg_replace('/\s+/', ' ', $rawName)), 0, 50);
        if ($leaderName === '') {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Primary registrant name is required.']];
        }

        $rawCount = $body['group_size'] ?? null;
        $groupSize = is_int($rawCount) ? $rawCount : filter_var($rawCount, FILTER_VALIDATE_INT);
        if ($groupSize === false || $groupSize < 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Group size must be at least 1 person.']];
        }
        if ($groupSize > TKT_GROUP_MAX_PEOPLE) {
            return [
                'status_code' => 422,
                'body'        => [
                    'ok'      => false,
                    'token'   => tkt_issue_action_token(),
                    'message' => 'Rejected! Maximum ' . TKT_GROUP_MAX_PEOPLE . ' people allowed per transaction.',
                ],
            ];
        }

        $fp = @fopen($path, 'c+');
        if ($fp === false) {
            return ['status_code' => 500, 'body' => ['ok' => false, 'message' => 'Unable to open queue storage.']];
        }
        if (!flock($fp, LOCK_EX)) {
            fclose($fp);
            return ['status_code' => 503, 'body' => ['ok' => false, 'message' => 'Queue system busy, please retry.']];
        }

        $now = $nowOverride ?? time();
        $current = tkt_group_read_handle($fp);
        $nextNum = ((int) $current['nomor_terakhir']) + 1;
        $ticketCode = 'GRP-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);

        $newItem = [
            'kode_antrean' => $ticketCode,
            'nama'         => $leaderName,
            'jumlah_orang' => (int) $groupSize,
            'status_biaya' => 'Gratis 100% (Kelompok <= 3)',
            'waktu'        => gmdate('Y-m-d H:i:s', $now + (7 * 3600)),
        ];

        $current['nomor_terakhir'] = $nextNum;
        $current['antrean'][] = $newItem;
        if (count($current['antrean']) > TKT_GROUP_MAX_ENTRIES) {
            $current['antrean'] = array_slice($current['antrean'], -TKT_GROUP_MAX_ENTRIES);
        }

        $okWrite = tkt_group_write_handle($fp, $current);
        flock($fp, LOCK_UN);
        fclose($fp);

        if (!$okWrite) {
            return ['status_code' => 500, 'body' => ['ok' => false, 'message' => 'Failed to save queue ticket.']];
        }

        return [
            'status_code' => 200,
            'body'        => [
                'ok'      => true,
                'token'   => tkt_issue_action_token(),
                'message' => "Ticket {$ticketCode} issued for {$groupSize} participant(s).",
                'ticket'  => $newItem,
                'data'    => $current,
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
        $res = tkt_group_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash(), false);
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Group queue service temporarily unavailable.'], 500);
    }
}
