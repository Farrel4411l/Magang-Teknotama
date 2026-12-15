<?php
/**
 * TeknoTools — Hardened Priority & General Ticket Queue Micro-API (PHP 8.3-strict)
 *
 * Ported faithfully from sistem-antrianpunyaastrid:
 * - Kategori Umum (U001-XXX) & Prioritas (P001-XXX)
 * - Maksimal 3 orang dalam daftar tunggu aktif ('menunggu')
 * - Panggil Antrian Menunggu (Buka Slot): panggil maks 3 orang (Prioritas dulu, lalu Umum)
 * - Reset Antrian Kembali ke 0 (sesuai admin.html asli)
 * - Atomic flock(LOCK_EX) JSON state di data/priority_queue_state.json (403 protected)
 * - Same-Origin guard, HMAC action token, & SQLite3 rate limiting
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!defined('TKT_PQ_MAX_WAITING')) {
    define('TKT_PQ_MAX_WAITING', 3);
}

function tkt_pq_default_state(): array
{
    return [
        'counter' => 0,
        'items'   => [],
    ];
}

function tkt_pq_unique_code(string $prefix, int $seq, array $items): string
{
    $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $existing = [];
    foreach ($items as $it) {
        $existing[(string) ($it['nomor_antrian'] ?? '')] = true;
    }
    do {
        $rand = '';
        for ($i = 0; $i < 3; $i++) {
            $rand .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $code = sprintf('%s%03d-%s', $prefix, $seq, $rand);
    } while (isset($existing[$code]));
    return $code;
}

function tkt_pq_snapshot(array $state): array
{
    $serving = [];
    $waiting = [];
    foreach ($state['items'] as $it) {
        $st = (string) ($it['status'] ?? '');
        if ($st === 'dipanggil') {
            $serving[] = $it;
        } elseif ($st === 'menunggu') {
            $waiting[] = $it;
        }
    }
    return [
        'max_waiting' => TKT_PQ_MAX_WAITING,
        'sedang_dilayani' => $serving,
        'menunggu'        => $waiting,
        'total_terbit'    => (int) ($state['counter'] ?? 0),
        'sisa_slot_ambil' => max(0, TKT_PQ_MAX_WAITING - count($waiting)),
    ];
}

function tkt_pq_with_lock(callable $callback, ?string $stateFile = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/priority_queue_state.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open priority queue storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire priority queue lock.');
    }

    try {
        rewind($fp);
        $raw = stream_get_contents($fp);
        $state = json_decode($raw ?: '', true);
        if (!is_array($state) || !is_array($state['items'] ?? null) || !isset($state['counter'])) {
            $state = tkt_pq_default_state();
        }

        $result = $callback($state);

        if (count($state['items']) > 100) {
            $state['items'] = array_slice($state['items'], -100);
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

function tkt_pq_handle_api(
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
        $rlRead = tkt_rate_limit_consume($pdo, 'pq_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $snap = tkt_pq_with_lock(static function (array &$state): array {
            return tkt_pq_snapshot($state);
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

    if ($action === 'ambil') {
        $rlWrite = tkt_rate_limit_consume($pdo, 'pq_ambil_min', $ipHash, 60, 30);
        if (!$rlWrite['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlWrite['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $kategori = ($body['kategori'] ?? 'Umum') === 'Prioritas' ? 'Prioritas' : 'Umum';
        $prefix = $kategori === 'Prioritas' ? 'P' : 'U';

        $res = tkt_pq_with_lock(static function (array &$state) use ($kategori, $prefix): array {
            $waitingCount = 0;
            foreach ($state['items'] as $it) {
                if (($it['status'] ?? '') === 'menunggu') {
                    $waitingCount++;
                }
            }
            if ($waitingCount >= TKT_PQ_MAX_WAITING) {
                return [
                    'status_code' => 409,
                    'ok'          => false,
                    'status'      => 'full',
                    'message'     => 'Antrian penuh (Maksimal 3 orang sedang mengantri). Tunggu hingga antrian berikutnya dipanggil.',
                    'data'        => tkt_pq_snapshot($state),
                ];
            }

            $state['counter']++;
            $urutan = (int) $state['counter'];
            $kodeTiket = tkt_pq_unique_code($prefix, $urutan, $state['items']);
            $entry = [
                'id'            => $urutan,
                'nomor_antrian' => $kodeTiket,
                'kategori'      => $kategori,
                'status'        => 'menunggu',
                'waktu'         => date('H:i:s'),
            ];
            $state['items'][] = $entry;

            return [
                'status_code' => 200,
                'ok'          => true,
                'status'      => 'success',
                'entry'       => $entry,
                'data'        => tkt_pq_snapshot($state),
            ];
        }, $stateFile);

        $sc = (int) ($res['status_code'] ?? 200);
        unset($res['status_code']);
        $res['token'] = tkt_issue_action_token();
        return ['status_code' => $sc, 'body' => $res];
    }

    if ($action === 'panggil') {
        $res = tkt_pq_with_lock(static function (array &$state): array {
            foreach ($state['items'] as &$it) {
                if (($it['status'] ?? '') === 'dipanggil') {
                    $it['status'] = 'selesai';
                }
            }
            unset($it);

            $prioIdx = [];
            $umumIdx = [];
            foreach ($state['items'] as $idx => $it) {
                if (($it['status'] ?? '') === 'menunggu') {
                    if (($it['kategori'] ?? '') === 'Prioritas') {
                        $prioIdx[] = $idx;
                    } else {
                        $umumIdx[] = $idx;
                    }
                }
            }
            $ordered = array_slice(array_merge($prioIdx, $umumIdx), 0, 3);
            if (!$ordered) {
                return [
                    'status'  => 'empty',
                    'ok'      => true,
                    'message' => 'Tidak ada antrian yang menunggu.',
                    'data'    => tkt_pq_snapshot($state),
                ];
            }

            $called = [];
            foreach ($ordered as $idx) {
                $state['items'][$idx]['status'] = 'dipanggil';
                $called[] = $state['items'][$idx];
            }

            return [
                'status'    => 'success',
                'ok'        => true,
                'dipanggil' => $called,
                'data'      => tkt_pq_snapshot($state),
            ];
        }, $stateFile);

        $res['token'] = tkt_issue_action_token();
        return ['status_code' => 200, 'body' => $res];
    }

    if ($action === 'reset') {
        $snap = tkt_pq_with_lock(static function (array &$state): array {
            $state = tkt_pq_default_state();
            return tkt_pq_snapshot($state);
        }, $stateFile);

        return ['status_code' => 200, 'body' => ['ok' => true, 'status' => 'success', 'token' => tkt_issue_action_token(), 'data' => $snap]];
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
        $res = tkt_pq_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash());
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Priority queue service unavailable.'], 500);
    }
}
