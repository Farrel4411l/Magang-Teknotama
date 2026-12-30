<?php
/**
 * TeknoTaxAI — SQLite3 Rate Limiter & Dual Global Daily FinOps Kill-Switch (PHP 8.3-strict)
 *
 * - Endpoint simulasi deterministik: 120 req/menit per IP (melindungi Entry Processes cPanel)
 * - Endpoint AI chat: 15/jam & 40/hari per IP + plafon global 200 req/hari & 500.000 token/hari
 */

declare(strict_types=1);

namespace TeknoTaxAI\Security;

use PDO;
use TeknoTaxAI\Storage\SqliteStore;
use Throwable;

final class RateLimiter
{
    private SqliteStore $store;
    private int $simulatePerMinute;
    private int $chatPerMinute;
    private int $aiPerHourPerIp;
    private int $aiPerDayPerIp;
    private int $aiGlobalDailyRequests;
    private int $aiGlobalDailyTokens;

    /**
     * @param array<string, int> $limits
     */
    public function __construct(SqliteStore $store, array $limits = [])
    {
        $this->store = $store;
        $this->simulatePerMinute     = max(1, (int) ($limits['simulate_per_minute'] ?? 120));
        $this->chatPerMinute         = max(1, (int) ($limits['chat_per_minute'] ?? 3));
        $this->aiPerHourPerIp        = max(1, (int) ($limits['ai_per_hour_per_ip'] ?? 5));
        $this->aiPerDayPerIp         = max(1, (int) ($limits['ai_per_day_per_ip'] ?? 5));
        $this->aiGlobalDailyRequests = max(1, (int) ($limits['ai_global_daily_requests'] ?? 80));
        $this->aiGlobalDailyTokens   = max(1, (int) ($limits['ai_global_daily_tokens'] ?? 500000));
    }

    /**
     * @return array{allowed: bool, hits: int, remaining: int, retry_after: int}
     */
    public function consumeSimulateLimit(string $ipHash, ?int $now = null): array
    {
        return $this->consumeWindow('sim', $ipHash, 60, $this->simulatePerMinute, $now);
    }

    /**
     * Dedicated per-minute anti-burst limit for AI chat endpoint (default 3/min per IP).
     *
     * @return array{allowed: bool, hits: int, remaining: int, retry_after: int}
     */
    public function consumeChatBurstLimit(string $ipHash, ?int $now = null): array
    {
        return $this->consumeWindow('chat_min', $ipHash, 60, $this->chatPerMinute, $now);
    }

    /**
     * Read-only peek of current remaining AI chat quota for UI counter rendering (0 writes).
     *
     * @return array{
     *     ip_daily_remaining: int,
     *     ip_daily_cap: int,
     *     ip_hourly_remaining: int,
     *     global_requests_remaining: int,
     *     exhausted: bool
     * }
     */
    public function peekAiQuota(string $ipHash, ?int $now = null): array
    {
        $ts = $now ?? time();
        $today = $this->store->jakartaDate($ts);
        $hourStart = (int) (floor($ts / 3600) * 3600);
        $dayStart = (int) (floor($ts / 86400) * 86400);

        $pdo = $this->store->pdo();
        $gStmt = $pdo->prepare('SELECT requests_count, tokens_used FROM daily_ai_usage WHERE usage_date = ?');
        $gStmt->execute([$today]);
        $gRow = $gStmt->fetch();
        $gRequests = is_array($gRow) ? (int) $gRow['requests_count'] : 0;
        $gTokens = is_array($gRow) ? (int) $gRow['tokens_used'] : 0;

        $ipHrHits = $this->readHits($pdo, 'ai_hr:' . $ipHash, $hourStart);
        $ipDayHits = $this->readHits($pdo, 'ai_day:' . $ipHash, $dayStart);

        $ipDailyRem = max(0, $this->aiPerDayPerIp - $ipDayHits);
        $ipHourlyRem = max(0, $this->aiPerHourPerIp - $ipHrHits);
        $globalReqRem = max(0, $this->aiGlobalDailyRequests - $gRequests);
        $globalTokRem = max(0, $this->aiGlobalDailyTokens - $gTokens);

        return [
            'ip_daily_remaining'        => $ipDailyRem,
            'ip_daily_cap'              => $this->aiPerDayPerIp,
            'ip_hourly_remaining'       => $ipHourlyRem,
            'global_requests_remaining' => $globalReqRem,
            'exhausted'                 => ($ipDailyRem <= 0 || $ipHourlyRem <= 0 || $globalReqRem <= 0 || $globalTokRem <= 0),
        ];
    }

    /**
     * Atomically enforce simulation rate limit AND record aggregate non-PII telemetry
     * inside a single SQLite write transaction (eliminating dual journal fsync contention).
     *
     * @return array{allowed: bool, hits: int, remaining: int, retry_after: int}
     */
    public function consumeSimulateAndRecordTelemetry(
        string $ipHash,
        string $eventType,
        string $lang,
        int $latencyMs = 0,
        ?int $now = null
    ): array {
        $ts = $now ?? time();
        $windowSeconds = 60;
        $windowStart = (int) (floor($ts / $windowSeconds) * $windowSeconds);
        $bucketKey = 'sim:' . $ipHash;
        $retryAfter = max(1, ($windowStart + $windowSeconds) - $ts);

        $safeEvent = preg_replace('/[^a-z0-9_\-]/i', '', $eventType) ?: 'unknown';
        $safeLang = $lang === 'en' ? 'en' : 'id';
        $safeLatency = max(0, $latencyMs);
        $date = $this->store->jakartaDate($ts);

        $pdo = $this->store->pdo();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $this->pruneExpiredWindows($pdo, $ts);

            $hits = $this->readHits($pdo, $bucketKey, $windowStart);
            if ($hits >= $this->simulatePerMinute) {
                $pdo->exec('COMMIT');
                return [
                    'allowed'     => false,
                    'hits'        => $hits,
                    'remaining'   => 0,
                    'retry_after' => $retryAfter,
                ];
            }

            $this->incrementHits($pdo, $bucketKey, $windowStart);

            $tStmt = $pdo->prepare('
                INSERT INTO telemetry_daily (metric_date, event_type, lang, hits, total_latency_ms)
                VALUES (?, ?, ?, 1, ?)
                ON CONFLICT(metric_date, event_type, lang) DO UPDATE SET
                    hits = hits + 1,
                    total_latency_ms = total_latency_ms + excluded.total_latency_ms
            ');
            $tStmt->execute([$date, $safeEvent, $safeLang, $safeLatency]);

            $pdo->exec('COMMIT');

            $newHits = $hits + 1;
            return [
                'allowed'     => true,
                'hits'        => $newHits,
                'remaining'   => max(0, $this->simulatePerMinute - $newHits),
                'retry_after' => $retryAfter,
            ];
        } catch (Throwable $e) {
            $this->safeRollback($pdo);
            throw $e;
        }
    }

    /**
     * @return array{allowed: bool, hits: int, remaining: int, retry_after: int}
     */
    public function consumeWindow(
        string $bucketPrefix,
        string $subjectHash,
        int $windowSeconds,
        int $maxHits,
        ?int $now = null
    ): array {
        $ts = $now ?? time();
        $windowStart = (int) (floor($ts / $windowSeconds) * $windowSeconds);
        $bucketKey = $bucketPrefix . ':' . $subjectHash;
        $retryAfter = max(1, ($windowStart + $windowSeconds) - $ts);

        $pdo = $this->store->pdo();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $this->pruneExpiredWindows($pdo, $ts);

            $hits = $this->readHits($pdo, $bucketKey, $windowStart);
            if ($hits >= $maxHits) {
                $pdo->exec('COMMIT');
                return [
                    'allowed'     => false,
                    'hits'        => $hits,
                    'remaining'   => 0,
                    'retry_after' => $retryAfter,
                ];
            }

            $this->incrementHits($pdo, $bucketKey, $windowStart);
            $pdo->exec('COMMIT');

            $newHits = $hits + 1;
            return [
                'allowed'     => true,
                'hits'        => $newHits,
                'remaining'   => max(0, $maxHits - $newHits),
                'retry_after' => $retryAfter,
            ];
        } catch (Throwable $e) {
            $this->safeRollback($pdo);
            throw $e;
        }
    }

    /**
     * Atomically verify & consume AI quota across per-IP hourly/daily and global daily request/token caps.
     *
     * @return array{
     *     allowed: bool,
     *     reason: string,
     *     retry_after: int,
     *     ip_hourly_remaining: int,
     *     ip_daily_remaining: int,
     *     global_requests_remaining: int,
     *     global_tokens_remaining: int
     * }
     */
    public function consumeAiRequest(string $ipHash, int $estimatedTokens = 0, ?int $now = null): array
    {
        $ts = $now ?? time();
        $safeEstTokens = max(0, $estimatedTokens);
        $today = $this->store->jakartaDate($ts);

        $hourWindow = 3600;
        $dayWindow = 86400;
        $hourStart = (int) (floor($ts / $hourWindow) * $hourWindow);
        $dayStart = (int) (floor($ts / $dayWindow) * $dayWindow);
        $hourKey = 'ai_hr:' . $ipHash;
        $dayKey = 'ai_day:' . $ipHash;

        $pdo = $this->store->pdo();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $this->pruneExpiredWindows($pdo, $ts);

            // 1. Read global daily usage
            $gStmt = $pdo->prepare('SELECT requests_count, tokens_used FROM daily_ai_usage WHERE usage_date = ?');
            $gStmt->execute([$today]);
            $gRow = $gStmt->fetch();
            $gRequests = is_array($gRow) ? (int) $gRow['requests_count'] : 0;
            $gTokens = is_array($gRow) ? (int) $gRow['tokens_used'] : 0;

            $ipHrHits = $this->readHits($pdo, $hourKey, $hourStart);
            $ipDayHits = $this->readHits($pdo, $dayKey, $dayStart);

            if ($gRequests >= $this->aiGlobalDailyRequests) {
                $pdo->exec('COMMIT');
                return [
                    'allowed'                   => false,
                    'reason'                    => 'global_requests_cap',
                    'retry_after'               => max(60, ($dayStart + $dayWindow) - $ts),
                    'ip_hourly_remaining'       => max(0, $this->aiPerHourPerIp - $ipHrHits),
                    'ip_daily_remaining'        => max(0, $this->aiPerDayPerIp - $ipDayHits),
                    'ip_daily_cap'              => $this->aiPerDayPerIp,
                    'global_requests_remaining' => 0,
                    'global_tokens_remaining'   => max(0, $this->aiGlobalDailyTokens - $gTokens),
                ];
            }

            if ($gTokens >= $this->aiGlobalDailyTokens || ($gTokens + $safeEstTokens) > $this->aiGlobalDailyTokens) {
                $pdo->exec('COMMIT');
                return [
                    'allowed'                   => false,
                    'reason'                    => 'global_tokens_cap',
                    'retry_after'               => max(60, ($dayStart + $dayWindow) - $ts),
                    'ip_hourly_remaining'       => max(0, $this->aiPerHourPerIp - $ipHrHits),
                    'ip_daily_remaining'        => max(0, $this->aiPerDayPerIp - $ipDayHits),
                    'ip_daily_cap'              => $this->aiPerDayPerIp,
                    'global_requests_remaining' => max(0, $this->aiGlobalDailyRequests - $gRequests),
                    'global_tokens_remaining'   => max(0, $this->aiGlobalDailyTokens - $gTokens),
                ];
            }

            if ($ipHrHits >= $this->aiPerHourPerIp) {
                $pdo->exec('COMMIT');
                return [
                    'allowed'                   => false,
                    'reason'                    => 'ip_hourly',
                    'retry_after'               => max(1, ($hourStart + $hourWindow) - $ts),
                    'ip_hourly_remaining'       => 0,
                    'ip_daily_remaining'        => max(0, $this->aiPerDayPerIp - $ipDayHits),
                    'ip_daily_cap'              => $this->aiPerDayPerIp,
                    'global_requests_remaining' => max(0, $this->aiGlobalDailyRequests - $gRequests),
                    'global_tokens_remaining'   => max(0, $this->aiGlobalDailyTokens - $gTokens),
                ];
            }

            if ($ipDayHits >= $this->aiPerDayPerIp) {
                $pdo->exec('COMMIT');
                return [
                    'allowed'                   => false,
                    'reason'                    => 'ip_daily',
                    'retry_after'               => max(1, ($dayStart + $dayWindow) - $ts),
                    'ip_hourly_remaining'       => max(0, $this->aiPerHourPerIp - $ipHrHits),
                    'ip_daily_remaining'        => 0,
                    'ip_daily_cap'              => $this->aiPerDayPerIp,
                    'global_requests_remaining' => max(0, $this->aiGlobalDailyRequests - $gRequests),
                    'global_tokens_remaining'   => max(0, $this->aiGlobalDailyTokens - $gTokens),
                ];
            }

            $this->incrementHits($pdo, $hourKey, $hourStart);
            $this->incrementHits($pdo, $dayKey, $dayStart);

            $upGlobal = $pdo->prepare('
                INSERT INTO daily_ai_usage (usage_date, requests_count, tokens_used)
                VALUES (?, 1, ?)
                ON CONFLICT(usage_date) DO UPDATE SET
                    requests_count = requests_count + 1,
                    tokens_used = tokens_used + excluded.tokens_used
            ');
            $upGlobal->execute([$today, $safeEstTokens]);

            $pdo->exec('COMMIT');

            return [
                'allowed'                   => true,
                'reason'                    => 'allowed',
                'retry_after'               => 0,
                'ip_hourly_remaining'       => max(0, $this->aiPerHourPerIp - ($ipHrHits + 1)),
                'ip_daily_remaining'        => max(0, $this->aiPerDayPerIp - ($ipDayHits + 1)),
                'ip_daily_cap'              => $this->aiPerDayPerIp,
                'global_requests_remaining' => max(0, $this->aiGlobalDailyRequests - ($gRequests + 1)),
                'global_tokens_remaining'   => max(0, $this->aiGlobalDailyTokens - ($gTokens + $safeEstTokens)),
            ];
        } catch (Throwable $e) {
            $this->safeRollback($pdo);
            throw $e;
        }
    }

    public function addGlobalAiTokens(int $actualTokens, ?int $now = null): void
    {
        $safeTokens = max(0, $actualTokens);
        if ($safeTokens === 0) {
            return;
        }
        $today = $this->store->jakartaDate($now);
        $pdo = $this->store->pdo();
        $stmt = $pdo->prepare('
            INSERT INTO daily_ai_usage (usage_date, requests_count, tokens_used)
            VALUES (?, 0, ?)
            ON CONFLICT(usage_date) DO UPDATE SET
                tokens_used = tokens_used + excluded.tokens_used
        ');
        $stmt->execute([$today, $safeTokens]);
    }

    /**
     * @return array{usage_date: string, requests_count: int, tokens_used: int, requests_cap: int, tokens_cap: int}
     */
    public function getGlobalDailyUsage(?int $now = null): array
    {
        $today = $this->store->jakartaDate($now);
        $stmt = $this->store->pdo()->prepare('SELECT requests_count, tokens_used FROM daily_ai_usage WHERE usage_date = ?');
        $stmt->execute([$today]);
        $row = $stmt->fetch();

        return [
            'usage_date'     => $today,
            'requests_count' => is_array($row) ? (int) $row['requests_count'] : 0,
            'tokens_used'    => is_array($row) ? (int) $row['tokens_used'] : 0,
            'requests_cap'   => $this->aiGlobalDailyRequests,
            'tokens_cap'     => $this->aiGlobalDailyTokens,
        ];
    }

    private function readHits(PDO $pdo, string $bucketKey, int $windowStart): int
    {
        $sel = $pdo->prepare('SELECT hits FROM rate_limits WHERE bucket_key = ? AND window_start = ?');
        $sel->execute([$bucketKey, $windowStart]);
        $val = $sel->fetchColumn();
        return $val === false ? 0 : (int) $val;
    }

    private function incrementHits(PDO $pdo, string $bucketKey, int $windowStart): void
    {
        $up = $pdo->prepare('
            INSERT INTO rate_limits (bucket_key, window_start, hits)
            VALUES (?, ?, 1)
            ON CONFLICT(bucket_key, window_start) DO UPDATE SET hits = hits + 1
        ');
        $up->execute([$bucketKey, $windowStart]);
    }

    private function pruneExpiredWindows(PDO $pdo, int $now): void
    {
        if (random_int(1, 25) === 1) {
            $del = $pdo->prepare('DELETE FROM rate_limits WHERE window_start < ?');
            $del->execute([$now - 172800]);
        }
    }

    private function safeRollback(PDO $pdo): void
    {
        try {
            $pdo->exec('ROLLBACK');
        } catch (Throwable $ignored) {
        }
    }
}
