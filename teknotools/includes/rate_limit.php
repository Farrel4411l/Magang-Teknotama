<?php
/**
 * TeknoTools — SQLite3 Dual-Window Rate Limiter (PHP 8.3-strict)
 */

declare(strict_types=1);

function tkt_rate_limit_consume(PDO $pdo, string $bucketPrefix, string $subjectHash, int $windowSeconds, int $maxHits): array
{
    $now = time();
    $windowStart = (int) (floor($now / $windowSeconds) * $windowSeconds);
    $bucketKey = $bucketPrefix . ':' . $subjectHash;
    $retryAfter = max(1, ($windowStart + $windowSeconds) - $now);

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        // Pembersihan ringan record kadaluarsa (> 48 jam)
        if (random_int(1, 25) === 1) {
            $delStmt = $pdo->prepare('DELETE FROM rate_limits WHERE window_start < ?');
            $delStmt->execute([$now - 172800]);
        }

        $sel = $pdo->prepare('SELECT hits FROM rate_limits WHERE bucket_key = ? AND window_start = ?');
        $sel->execute([$bucketKey, $windowStart]);
        $currentHits = $sel->fetchColumn();
        $hits = $currentHits === false ? 0 : (int) $currentHits;

        if ($hits >= $maxHits) {
            $pdo->exec('COMMIT');
            return [
                'allowed'     => false,
                'hits'        => $hits,
                'remaining'   => 0,
                'retry_after' => $retryAfter,
            ];
        }

        $up = $pdo->prepare('
            INSERT INTO rate_limits (bucket_key, window_start, hits)
            VALUES (?, ?, 1)
            ON CONFLICT(bucket_key, window_start) DO UPDATE SET hits = hits + 1
        ');
        $up->execute([$bucketKey, $windowStart]);
        $pdo->exec('COMMIT');

        $newHits = $hits + 1;
        return [
            'allowed'     => true,
            'hits'        => $newHits,
            'remaining'   => max(0, $maxHits - $newHits),
            'retry_after' => $retryAfter,
        ];
    } catch (Throwable $e) {
        try {
            $pdo->exec('ROLLBACK');
        } catch (Throwable $ignored) {
        }
        throw $e;
    }
}
