<?php
/**
 * TeknoTools — Server-Authoritative Usage Quota & Atomic Credit Deduction Engine (PHP 8.3-strict)
 *
 * - Tamu (belum login): maksimal 2x audit AI gratis per bulan (cookie HMAC + IP hash).
 *   Pemakaian ke-3 ditahan dengan kode LOGIN_REQUIRED (HTTP 401).
 * - Member login: memotong 1 kredit dari tkt_credit_wallets + mencatat buku besar tkt_credit_ledger.
 *   Jika saldo habis -> CREDITS_EXHAUSTED (HTTP 402).
 * - Auto-refund: jika panggilan Cloud Run / Gemini gagal (5xx/timeout), reservasi dikembalikan otomatis.
 */

declare(strict_types=1);

function tkt_quota_period_key(): string
{
    return 'm_' . gmdate('Y-m');
}

function tkt_quota_read_counter(PDO $pdo, string $subjectType, string $subjectHash, string $toolId, string $periodKey): int
{
    $stmt = $pdo->prepare(
        'SELECT used_count FROM tkt_usage_counters
         WHERE subject_type = ? AND subject_hash = ? AND tool_id = ? AND period_key = ?
         LIMIT 1'
    );
    $stmt->execute([$subjectType, $subjectHash, $toolId, $periodKey]);
    $val = $stmt->fetchColumn();
    return $val === false ? 0 : max(0, (int) $val);
}

function tkt_quota_increment_counter(PDO $pdo, string $subjectType, string $subjectHash, string $toolId, string $periodKey, int $now): void
{
    if (tkt_auth_is_mysql($pdo)) {
        $stmt = $pdo->prepare(
            'INSERT INTO tkt_usage_counters (subject_type, subject_hash, tool_id, period_key, used_count, updated_at)
             VALUES (?, ?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE used_count = used_count + 1, updated_at = VALUES(updated_at)'
        );
        $stmt->execute([$subjectType, $subjectHash, $toolId, $periodKey, $now]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO tkt_usage_counters (subject_type, subject_hash, tool_id, period_key, used_count, updated_at)
             VALUES (?, ?, ?, ?, 1, ?)
             ON CONFLICT(subject_type, subject_hash, tool_id, period_key)
             DO UPDATE SET used_count = used_count + 1, updated_at = excluded.updated_at'
        );
        $stmt->execute([$subjectType, $subjectHash, $toolId, $periodKey, $now]);
    }
}

function tkt_quota_decrement_counter(PDO $pdo, string $subjectType, string $subjectHash, string $toolId, string $periodKey, int $now): void
{
    if (tkt_auth_is_mysql($pdo)) {
        $stmt = $pdo->prepare(
            'UPDATE tkt_usage_counters
             SET used_count = CASE WHEN used_count > 0 THEN used_count - 1 ELSE 0 END, updated_at = ?
             WHERE subject_type = ? AND subject_hash = ? AND tool_id = ? AND period_key = ?'
        );
        $stmt->execute([$now, $subjectType, $subjectHash, $toolId, $periodKey]);
    } else {
        $stmt = $pdo->prepare(
            'UPDATE tkt_usage_counters
             SET used_count = MAX(0, used_count - 1), updated_at = ?
             WHERE subject_type = ? AND subject_hash = ? AND tool_id = ? AND period_key = ?'
        );
        $stmt->execute([$now, $subjectType, $subjectHash, $toolId, $periodKey]);
    }
}

function tkt_quota_status(PDO $pdo, string $toolId, ?array $user, string $guestCookieHash, string $ipHash): array
{
    $guestLimit = defined('TKT_AI_GUEST_FREE_LIMIT') ? (int) TKT_AI_GUEST_FREE_LIMIT : 2;
    $cost = defined('TKT_AI_AUDIT_COST') ? (int) TKT_AI_AUDIT_COST : 1;
    $period = tkt_quota_period_key();

    if (is_array($user) && !empty($user['id'])) {
        $wStmt = $pdo->prepare('SELECT balance FROM tkt_credit_wallets WHERE user_id = ? LIMIT 1');
        $wStmt->execute([(int) $user['id']]);
        $bal = $wStmt->fetchColumn();
        $balance = $bal === false ? 0 : max(0, (int) $bal);
        $canRun = $balance >= $cost;
        return [
            'is_logged_in'    => true,
            'tier'            => (string) ($user['tier'] ?? 'free'),
            'is_pro'          => !empty($user['is_pro']),
            'guest_used'      => 0,
            'guest_limit'     => $guestLimit,
            'guest_remaining' => 0,
            'credits_balance' => $balance,
            'audit_cost'      => $cost,
            'can_run'         => $canRun,
            'gate_reason'     => $canRun ? null : 'CREDITS_EXHAUSTED',
        ];
    }

    $cookieUsed = $guestCookieHash !== '' ? tkt_quota_read_counter($pdo, 'guest_cookie', $guestCookieHash, $toolId, $period) : 0;
    $ipUsed = $ipHash !== '' ? tkt_quota_read_counter($pdo, 'guest_ip', $ipHash, $toolId, $period) : 0;
    $used = max($cookieUsed, $ipUsed);
    $remaining = max(0, $guestLimit - $used);
    $canRun = $remaining > 0;

    return [
        'is_logged_in'    => false,
        'tier'            => 'guest',
        'is_pro'          => false,
        'guest_used'      => $used,
        'guest_limit'     => $guestLimit,
        'guest_remaining' => $remaining,
        'credits_balance' => 0,
        'audit_cost'      => $cost,
        'can_run'         => $canRun,
        'gate_reason'     => $canRun ? null : 'LOGIN_REQUIRED',
    ];
}

function tkt_quota_reserve(PDO $pdo, string $toolId, ?array $user, string $guestCookieHash, string $ipHash, int $cost = 1): array
{
    $guestLimit = defined('TKT_AI_GUEST_FREE_LIMIT') ? (int) TKT_AI_GUEST_FREE_LIMIT : 2;
    $period = tkt_quota_period_key();
    $now = time();
    $runRef = 'run_' . bin2hex(random_bytes(8));

    tkt_auth_tx_begin($pdo);
    try {
        if (is_array($user) && !empty($user['id'])) {
            $userId = (int) $user['id'];
            $lockSql = tkt_auth_is_mysql($pdo)
                ? 'SELECT balance FROM tkt_credit_wallets WHERE user_id = ? FOR UPDATE'
                : 'SELECT balance FROM tkt_credit_wallets WHERE user_id = ? LIMIT 1';
            $wStmt = $pdo->prepare($lockSql);
            $wStmt->execute([$userId]);
            $balRaw = $wStmt->fetchColumn();
            $balance = $balRaw === false ? 0 : (int) $balRaw;

            if ($balance < $cost) {
                tkt_auth_tx_rollback($pdo);
                return [
                    'allowed'     => false,
                    'status_code' => 402,
                    'code'        => 'CREDITS_EXHAUSTED',
                    'error'       => 'Your free AI credits are exhausted. Join the Pro / Credit Pack early access list to continue.',
                    'quota'       => tkt_quota_status($pdo, $toolId, $user, $guestCookieHash, $ipHash),
                ];
            }

            $newBalance = $balance - $cost;
            $upd = $pdo->prepare(
                'UPDATE tkt_credit_wallets
                 SET balance = ?, lifetime_used = lifetime_used + ?, updated_at = ?
                 WHERE user_id = ?'
            );
            $upd->execute([$newBalance, $cost, $now, $userId]);

            $insL = $pdo->prepare(
                'INSERT INTO tkt_credit_ledger (user_id, delta, balance_after, reason, reference_type, reference_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insL->execute([$userId, -$cost, $newBalance, 'tool_usage', 'tool_run', $toolId . ':' . $runRef, $now]);
            tkt_auth_tx_commit($pdo);

            return [
                'allowed'     => true,
                'reservation' => [
                    'type'       => 'member',
                    'user_id'    => $userId,
                    'tool_id'    => $toolId,
                    'cost'       => $cost,
                    'ref'        => $runRef,
                ],
                'quota'       => tkt_quota_status($pdo, $toolId, $user, $guestCookieHash, $ipHash),
            ];
        }

        $cookieUsed = $guestCookieHash !== '' ? tkt_quota_read_counter($pdo, 'guest_cookie', $guestCookieHash, $toolId, $period) : 0;
        $ipUsed = $ipHash !== '' ? tkt_quota_read_counter($pdo, 'guest_ip', $ipHash, $toolId, $period) : 0;
        $used = max($cookieUsed, $ipUsed);

        if ($used >= $guestLimit) {
            tkt_auth_tx_rollback($pdo);
            return [
                'allowed'     => false,
                'status_code' => 401,
                'code'        => 'LOGIN_REQUIRED',
                'error'       => 'Guest free limit reached (2/2). Sign in for free to receive +3 bonus AI credits.',
                'quota'       => tkt_quota_status($pdo, $toolId, null, $guestCookieHash, $ipHash),
            ];
        }

        if ($guestCookieHash !== '') {
            tkt_quota_increment_counter($pdo, 'guest_cookie', $guestCookieHash, $toolId, $period, $now);
        }
        if ($ipHash !== '') {
            tkt_quota_increment_counter($pdo, 'guest_ip', $ipHash, $toolId, $period, $now);
        }
        tkt_auth_tx_commit($pdo);

        return [
            'allowed'     => true,
            'reservation' => [
                'type'              => 'guest',
                'tool_id'           => $toolId,
                'period_key'        => $period,
                'guest_cookie_hash' => $guestCookieHash,
                'ip_hash'           => $ipHash,
            ],
            'quota'       => tkt_quota_status($pdo, $toolId, null, $guestCookieHash, $ipHash),
        ];
    } catch (Throwable $e) {
        tkt_auth_tx_rollback($pdo);
        return [
            'allowed'     => false,
            'status_code' => 500,
            'code'        => 'QUOTA_ERROR',
            'error'       => 'Unable to verify usage quota right now.',
        ];
    }
}

function tkt_quota_refund(PDO $pdo, array $reservation): void
{
    $now = time();
    tkt_auth_tx_begin($pdo);
    try {
        if (($reservation['type'] ?? '') === 'member') {
            $userId = (int) ($reservation['user_id'] ?? 0);
            $cost = max(1, (int) ($reservation['cost'] ?? 1));
            $toolId = (string) ($reservation['tool_id'] ?? 'ai');
            $runRef = (string) ($reservation['ref'] ?? 'refund');
            if ($userId <= 0) {
                tkt_auth_tx_rollback($pdo);
                return;
            }
            $lockSql = tkt_auth_is_mysql($pdo)
                ? 'SELECT balance FROM tkt_credit_wallets WHERE user_id = ? FOR UPDATE'
                : 'SELECT balance FROM tkt_credit_wallets WHERE user_id = ? LIMIT 1';
            $wStmt = $pdo->prepare($lockSql);
            $wStmt->execute([$userId]);
            $balance = (int) ($wStmt->fetchColumn() ?: 0);
            $newBalance = $balance + $cost;

            $upd = $pdo->prepare(
                'UPDATE tkt_credit_wallets
                 SET balance = ?, lifetime_used = CASE WHEN lifetime_used >= ? THEN lifetime_used - ? ELSE 0 END, updated_at = ?
                 WHERE user_id = ?'
            );
            $upd->execute([$newBalance, $cost, $cost, $now, $userId]);

            $insL = $pdo->prepare(
                'INSERT INTO tkt_credit_ledger (user_id, delta, balance_after, reason, reference_type, reference_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insL->execute([$userId, $cost, $newBalance, 'upstream_refund', 'tool_run', $toolId . ':' . $runRef, $now]);
        } elseif (($reservation['type'] ?? '') === 'guest') {
            $toolId = (string) ($reservation['tool_id'] ?? '');
            $period = (string) ($reservation['period_key'] ?? tkt_quota_period_key());
            $cHash = (string) ($reservation['guest_cookie_hash'] ?? '');
            $iHash = (string) ($reservation['ip_hash'] ?? '');
            if ($cHash !== '') {
                tkt_quota_decrement_counter($pdo, 'guest_cookie', $cHash, $toolId, $period, $now);
            }
            if ($iHash !== '') {
                tkt_quota_decrement_counter($pdo, 'guest_ip', $iHash, $toolId, $period, $now);
            }
        }
        tkt_auth_tx_commit($pdo);
    } catch (Throwable $e) {
        tkt_auth_tx_rollback($pdo);
    }
}
