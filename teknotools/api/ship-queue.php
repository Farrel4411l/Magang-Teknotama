<?php
/**
 * TeknoTools — Hardened Ship Booking Queue & Admin Approval Micro-API (PHP 8.3-strict)
 *
 * Ported & hardened from punyaguafarrel:
 * - Maksimal 2 pesanan aktif bersamaan (Loket 1 & Loket 2) menunggu Approval Admin
 * - Privasi antrean pengunjung: nomor urut & pemesan lain disembunyikan dari endpoint publik
 * - Admin Panel (PIN 102938 via token HMAC stateless tanpa $_SESSION /tmp)
 * - Atomic flock(LOCK_EX) JSON state di data/ship_queue_state.json (403 protected)
 * - Same-Origin guard, HMAC action token, XSS sanitize, & SQLite3 rate limiting
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!defined('TKT_SHIP_MAX_SLOTS')) {
    define('TKT_SHIP_MAX_SLOTS', 2);
}
if (!defined('TKT_SHIP_ADMIN_PIN')) {
    define('TKT_SHIP_ADMIN_PIN', '102938');
}
if (!defined('TKT_SHIP_MAX_WAITING')) {
    define('TKT_SHIP_MAX_WAITING', 80);
}

function tkt_ship_utf8_substr(string $str, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    return substr($str, $start, $length);
}

function tkt_ship_catalog(): array
{
    return [
        'km-nusantara-express' => [
            'id'    => 'km-nusantara-express',
            'code'  => 'KMN-EXP',
            'name'  => 'KM Nusantara Express',
            'route' => 'Merak - Bakauheni',
            'cabin' => ['id' => 'Kelas Eksekutif', 'en' => 'Executive Class'],
            'price' => 175000,
        ],
        'kmp-samudra-jaya' => [
            'id'    => 'kmp-samudra-jaya',
            'code'  => 'KMP-SMJ',
            'name'  => 'KMP Samudra Jaya',
            'route' => 'Ketapang - Gilimanuk',
            'cabin' => ['id' => 'Kabin VIP Laut', 'en' => 'VIP Sea Cabin'],
            'price' => 240000,
        ],
        'km-kelimutu-bahari' => [
            'id'    => 'km-kelimutu-bahari',
            'code'  => 'KMK-BHR',
            'name'  => 'KM Kelimutu Bahari',
            'route' => 'Tanjung Priok - Makassar',
            'cabin' => ['id' => 'Kabin Kelas 1', 'en' => 'First Class Cabin'],
            'price' => 680000,
        ],
        'mv-karimun-wave' => [
            'id'    => 'mv-karimun-wave',
            'code'  => 'MVK-WAV',
            'name'  => 'MV Karimun Wave',
            'route' => 'Jepara - Karimunjawa',
            'cabin' => ['id' => 'Deck Wisata AC', 'en' => 'AC Tourist Deck'],
            'price' => 210000,
        ],
    ];
}

function tkt_ship_default_state(): array
{
    return [
        'counter' => 0,
        'active'  => [],
        'waiting' => [],
        'history' => [],
    ];
}

function tkt_ship_issue_admin_token(): string
{
    $ts = time();
    $nonce = bin2hex(random_bytes(8));
    $payload = 'sadm|' . $ts . '|' . $nonce;
    $sig = hash_hmac('sha256', $payload, tkt_get_app_key(), true);
    return tkt_b64url_encode($payload) . '.' . tkt_b64url_encode($sig);
}

function tkt_ship_verify_admin_token(string $adminToken, int $maxAgeSeconds = 3600): bool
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
    if (count($seg) !== 3 || $seg[0] !== 'sadm') {
        return false;
    }
    $age = time() - (int) $seg[1];
    return $age >= 0 && $age <= $maxAgeSeconds;
}

function tkt_ship_promote(array &$state): void
{
    while (count($state['active']) < TKT_SHIP_MAX_SLOTS && count($state['waiting']) > 0) {
        $next = array_shift($state['waiting']);
        if (!is_array($next)) {
            break;
        }
        $next['status'] = 'awaiting_approval';
        $state['active'][] = $next;
    }
}

function tkt_ship_with_lock(callable $callback, ?string $stateFile = null, ?int $nowOverride = null): array
{
    $path = $stateFile ?? (TKT_TOOLS_ROOT . '/data/ship_queue_state.json');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Unable to open ship queue storage.');
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new RuntimeException('Unable to acquire ship queue lock.');
    }

    try {
        rewind($fp);
        $raw = stream_get_contents($fp);
        $state = json_decode($raw ?: '', true);

        if (
            !is_array($state)
            || !is_array($state['active'] ?? null)
            || !is_array($state['waiting'] ?? null)
            || !is_array($state['history'] ?? null)
            || !isset($state['counter'])
        ) {
            $state = tkt_ship_default_state();
        }

        $now = $nowOverride ?? time();
        tkt_ship_promote($state);

        $result = $callback($state, $now);

        tkt_ship_promote($state);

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

function tkt_ship_visitor_snapshot(array $state, string $clientId): array
{
    $myStatus = 'idle';
    $myBooking = null;

    if ($clientId !== '') {
        foreach ($state['active'] as $idx => $item) {
            if (($item['client_id'] ?? '') === $clientId) {
                $myStatus = 'active';
                $myBooking = [
                    'slot'       => (int) $idx + 1,
                    'ship_name'  => (string) ($item['ship_name'] ?? ''),
                    'route'      => (string) ($item['route'] ?? ''),
                    'passengers' => (int) ($item['passengers'] ?? 1),
                    'total_idr'  => (int) ($item['total_idr'] ?? 0),
                    'payment'    => (string) ($item['payment'] ?? ''),
                    'status'     => 'Menunggu Approval Admin',
                ];
                break;
            }
        }

        if ($myStatus === 'idle') {
            foreach ($state['waiting'] as $item) {
                if (($item['client_id'] ?? '') === $clientId) {
                    $myStatus = 'waiting';
                    $myBooking = [
                        'ship_name'  => (string) ($item['ship_name'] ?? ''),
                        'route'      => (string) ($item['route'] ?? ''),
                        'passengers' => (int) ($item['passengers'] ?? 1),
                        'total_idr'  => (int) ($item['total_idr'] ?? 0),
                        'status'     => 'Dalam Ruang Tunggu',
                    ];
                    break;
                }
            }
        }

        if ($myStatus === 'idle') {
            foreach (array_reverse($state['history']) as $hist) {
                if (($hist['client_id'] ?? '') === $clientId) {
                    $myStatus = ($hist['decision'] ?? '') === 'approved' ? 'approved' : 'rejected';
                    $myBooking = [
                        'ticket_code' => (string) ($hist['ticket_code'] ?? ''),
                        'ship_name'   => (string) ($hist['ship_name'] ?? ''),
                        'route'       => (string) ($hist['route'] ?? ''),
                        'passengers'  => (int) ($hist['passengers'] ?? 1),
                        'total_idr'   => (int) ($hist['total_idr'] ?? 0),
                        'decision'    => (string) ($hist['decision'] ?? ''),
                    ];
                    break;
                }
            }
        }
    }

    // Privasi Pengunjung: tidak mengirim nomor urut antrean atau daftar pemesan lain
    return [
        'max_slots' => TKT_SHIP_MAX_SLOTS,
        'my_status' => $myStatus,
        'my_booking'=> $myBooking,
        'slots_busy'=> count($state['active']) >= TKT_SHIP_MAX_SLOTS,
    ];
}

function tkt_ship_admin_snapshot(array $state): array
{
    $activeList = array_map(
        static function (array $u, int $idx): array {
            return [
                'slot'        => $idx + 1,
                'client_id'   => (string) ($u['client_id'] ?? ''),
                'ticket_code' => (string) ($u['ticket_code'] ?? ''),
                'buyer_name'  => (string) ($u['buyer_name'] ?? ''),
                'ship_name'   => (string) ($u['ship_name'] ?? ''),
                'route'       => (string) ($u['route'] ?? ''),
                'passengers'  => (int) ($u['passengers'] ?? 1),
                'total_idr'   => (int) ($u['total_idr'] ?? 0),
                'payment'     => (string) ($u['payment'] ?? ''),
            ];
        },
        $state['active'],
        array_keys($state['active'])
    );

    $waitingList = array_map(
        static function (array $u, int $idx): array {
            return [
                'position'    => $idx + 1,
                'client_id'   => (string) ($u['client_id'] ?? ''),
                'ticket_code' => (string) ($u['ticket_code'] ?? ''),
                'buyer_name'  => (string) ($u['buyer_name'] ?? ''),
                'ship_name'   => (string) ($u['ship_name'] ?? ''),
                'passengers'  => (int) ($u['passengers'] ?? 1),
                'total_idr'   => (int) ($u['total_idr'] ?? 0),
            ];
        },
        $state['waiting'],
        array_keys($state['waiting'])
    );

    return [
        'max_slots'    => TKT_SHIP_MAX_SLOTS,
        'active_list'  => $activeList,
        'waiting_list' => $waitingList,
        'history'      => array_slice(array_reverse($state['history']), 0, 20),
    ];
}

function tkt_ship_handle_api(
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
    $rawUid = (string) ($body['client_id'] ?? ($query['client_id'] ?? ''));
    $clientId = (string) preg_replace('/[^a-zA-Z0-9_-]/', '', $rawUid);
    if (strlen($clientId) > 64) {
        $clientId = substr($clientId, 0, 64);
    }

    if ($method === 'GET' && in_array($action, ['bootstrap', 'status'], true)) {
        $rlRead = tkt_rate_limit_consume($pdo, 'ship_read_min', $ipHash, 60, 240);
        if (!$rlRead['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlRead['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many requests.']];
        }

        $snap = tkt_ship_with_lock(static function (array &$state) use ($clientId): array {
            return tkt_ship_visitor_snapshot($state, $clientId);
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
        $rlLogin = tkt_rate_limit_consume($pdo, 'ship_adm_login', $ipHash, 300, 15);
        if (!$rlLogin['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlLogin['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many login attempts. Wait 5 minutes.']];
        }
        $pin = (string) ($body['pin'] ?? '');
        if (hash_equals(TKT_SHIP_ADMIN_PIN, $pin)) {
            return [
                'status_code' => 200,
                'body'        => [
                    'ok'          => true,
                    'token'       => tkt_issue_action_token(),
                    'admin_token' => tkt_ship_issue_admin_token(),
                    'message'     => 'Admin PIN verified.',
                ],
            ];
        }
        return ['status_code' => 401, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid Admin PIN.']];
    }

    $adminActions = ['admin_status', 'admin_approve', 'admin_reject', 'admin_reset'];
    if (in_array($action, $adminActions, true)) {
        if (!tkt_ship_verify_admin_token($adminToken)) {
            return ['status_code' => 401, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Admin authentication required.']];
        }

        $res = tkt_ship_with_lock(static function (array &$state, int $now) use ($action, $body): array {
            if ($action === 'admin_status') {
                return ['status_code' => 200, 'ok' => true, 'data' => tkt_ship_admin_snapshot($state)];
            }
            if ($action === 'admin_reset') {
                $state = tkt_ship_default_state();
                return ['status_code' => 200, 'ok' => true, 'message' => 'Ship booking queue reset.', 'data' => tkt_ship_admin_snapshot($state)];
            }

            $targetId = (string) preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($body['target_client_id'] ?? ''));
            $foundIdx = null;
            foreach ($state['active'] as $idx => $item) {
                if (($item['client_id'] ?? '') === $targetId) {
                    $foundIdx = $idx;
                    break;
                }
            }
            if ($foundIdx === null) {
                return ['status_code' => 404, 'ok' => false, 'message' => 'Active booking slot not found.', 'data' => tkt_ship_admin_snapshot($state)];
            }

            $item = $state['active'][$foundIdx];
            array_splice($state['active'], (int) $foundIdx, 1);

            $decision = ($action === 'admin_approve') ? 'approved' : 'rejected';
            $item['decision'] = $decision;
            $item['decided_at'] = gmdate('H:i:s', $now + (7 * 3600));
            $state['history'][] = $item;
            if (count($state['history']) > 60) {
                $state['history'] = array_slice($state['history'], -60);
            }

            tkt_ship_promote($state);

            return [
                'status_code' => 200,
                'ok'          => true,
                'message'     => ($decision === 'approved' ? 'Booking approved: ' : 'Booking rejected: ') . ($item['ticket_code'] ?? ''),
                'data'        => tkt_ship_admin_snapshot($state),
            ];
        }, $stateFile, $nowOverride);

        $sc = (int) ($res['status_code'] ?? 200);
        unset($res['status_code']);
        $res['token'] = tkt_issue_action_token();
        return ['status_code' => $sc, 'body' => $res];
    }

    if (strlen($clientId) < 4) {
        return ['status_code' => 400, 'body' => ['ok' => false, 'message' => 'Invalid client_id.']];
    }

    if ($action === 'status') {
        $snap = tkt_ship_with_lock(static function (array &$state) use ($clientId): array {
            return tkt_ship_visitor_snapshot($state, $clientId);
        }, $stateFile, $nowOverride);
        return ['status_code' => 200, 'body' => ['ok' => true, 'token' => tkt_issue_action_token(), 'data' => $snap]];
    }

    if ($action === 'enqueue') {
        $rlEnq = tkt_rate_limit_consume($pdo, 'ship_enq_min', $ipHash, 60, 40);
        if (!$rlEnq['allowed']) {
            return ['status_code' => 429, 'retry_after' => $rlEnq['retry_after'], 'body' => ['ok' => false, 'message' => 'Too many booking requests.']];
        }

        $rawName = (string) ($body['buyer_name'] ?? '');
        if (strip_tags($rawName) !== $rawName || preg_match('/[\x00-\x1f\x7f]/', $rawName) === 1) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid characters in passenger name.']];
        }
        $buyerName = tkt_ship_utf8_substr(trim((string) preg_replace('/\s+/', ' ', $rawName)), 0, 45);
        if ($buyerName === '') {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Passenger name is required.']];
        }

        $catalog = tkt_ship_catalog();
        $shipId = trim((string) ($body['ship_id'] ?? 'km-nusantara-express'));
        if (!isset($catalog[$shipId])) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'token' => tkt_issue_action_token(), 'message' => 'Invalid ship selection.']];
        }
        $ship = $catalog[$shipId];
        $passengers = max(1, min(10, (int) ($body['passengers'] ?? 1)));
        $payment = tkt_ship_utf8_substr(trim(strip_tags((string) ($body['payment'] ?? 'QRIS / VA'))), 0, 32);

        $res = tkt_ship_with_lock(static function (array &$state, int $now) use ($clientId, $buyerName, $ship, $passengers, $payment): array {
            foreach ($state['active'] as $u) {
                if (($u['client_id'] ?? '') === $clientId) {
                    return ['status_code' => 200, 'ok' => true, 'message' => 'Already in active counter slot.', 'data' => tkt_ship_visitor_snapshot($state, $clientId)];
                }
            }
            foreach ($state['waiting'] as $u) {
                if (($u['client_id'] ?? '') === $clientId) {
                    return ['status_code' => 200, 'ok' => true, 'message' => 'Already in Waiting Room.', 'data' => tkt_ship_visitor_snapshot($state, $clientId)];
                }
            }
            if (count($state['waiting']) >= TKT_SHIP_MAX_WAITING && count($state['active']) >= TKT_SHIP_MAX_SLOTS) {
                return ['status_code' => 503, 'ok' => false, 'message' => 'Waiting room full.', 'data' => tkt_ship_visitor_snapshot($state, $clientId)];
            }

            $state['counter'] = ((int) ($state['counter'] ?? 0)) + 1;
            $code = 'KPL-' . str_pad((string) $state['counter'], 3, '0', STR_PAD_LEFT);
            $entry = [
                'client_id'   => $clientId,
                'ticket_code' => $code,
                'buyer_name'  => $buyerName,
                'ship_id'     => $ship['id'],
                'ship_name'   => $ship['name'],
                'route'       => $ship['route'],
                'passengers'  => $passengers,
                'total_idr'   => ((int) $ship['price']) * $passengers,
                'payment'     => $payment !== '' ? $payment : 'QRIS / VA',
                'joined_at'   => $now,
            ];

            if (count($state['active']) < TKT_SHIP_MAX_SLOTS) {
                $state['active'][] = $entry;
                $msg = 'Entered active counter! Waiting for Admin approval.';
            } else {
                $state['waiting'][] = $entry;
                $msg = 'Counters busy (2/2). Placed in FIFO Waiting Room.';
            }

            return ['status_code' => 200, 'ok' => true, 'message' => $msg, 'data' => tkt_ship_visitor_snapshot($state, $clientId)];
        }, $stateFile, $nowOverride);

        $sc = (int) ($res['status_code'] ?? 200);
        unset($res['status_code']);
        $res['token'] = tkt_issue_action_token();
        return ['status_code' => $sc, 'body' => $res];
    }

    if ($action === 'cancel') {
        $res = tkt_ship_with_lock(static function (array &$state) use ($clientId): array {
            $state['active'] = array_values(array_filter($state['active'], static function (array $u) use ($clientId): bool {
                return ($u['client_id'] ?? '') !== $clientId;
            }));
            $state['waiting'] = array_values(array_filter($state['waiting'], static function (array $u) use ($clientId): bool {
                return ($u['client_id'] ?? '') !== $clientId;
            }));
            tkt_ship_promote($state);
            return ['ok' => true, 'message' => 'Booking cancelled.', 'data' => tkt_ship_visitor_snapshot($state, $clientId)];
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
        $res = tkt_ship_handle_api($method, $_GET, $body, $token, $pdo, tkt_get_ip_hash(), false, null, null, $adminToken);
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'message' => 'Ship booking queue service unavailable.'], 500);
    }
}
