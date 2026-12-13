<?php
/**
 * TeknoTaxAI — SQLite3 Storage, Auto-Migration & HMAC Key Manager (PHP 8.3-strict)
 *
 * Aman untuk Shared Hosting CloudLinux CageFS + LiteSpeed:
 * - Memakai folder data/ yang dikunci HTTP 403 & .gitignore
 * - PRAGMA journal_mode = DELETE & PRAGMA busy_timeout = 5000
 * - 0% penyimpanan teks chat/PII pengguna; hanya rate limit, plafon token, & telemetri agregat
 */

declare(strict_types=1);

namespace TeknoTaxAI\Storage;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;

final class SqliteStore
{
    private string $dbPath;
    private bool $isDefaultPath;
    private ?PDO $pdo = null;
    private ?string $appKey = null;

    public function __construct(?string $customDbPath = null)
    {
        if ($customDbPath !== null && trim($customDbPath) !== '') {
            $this->dbPath = $customDbPath;
            $this->isDefaultPath = false;
        } else {
            $this->dbPath = TTX_ROOT . '/data/teknotaxai.sqlite3';
            $this->isDefaultPath = true;
        }
    }

    public function getDbPath(): string
    {
        return $this->dbPath;
    }

    public function ensureDirectory(): string
    {
        $dir = dirname($this->dbPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        if ($this->isDefaultPath) {
            $htFile = $dir . '/.htaccess';
            if (is_dir($dir) && !is_file($htFile)) {
                $htContent = "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n"
                    . "<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";
                @file_put_contents($htFile, $htContent, LOCK_EX);
            }
        }

        return $dir;
    }

    public function getAppKeyFilePath(): string
    {
        $dir = $this->ensureDirectory();
        if ($this->isDefaultPath) {
            return $dir . '/.app_key';
        }
        return $dir . '/.app_key_' . substr(md5($this->dbPath), 0, 10);
    }

    public function getAppKey(): string
    {
        if ($this->appKey !== null) {
            return $this->appKey;
        }

        $keyFile = $this->getAppKeyFilePath();
        if (is_file($keyFile) && is_readable($keyFile)) {
            $existing = trim((string) @file_get_contents($keyFile));
            if (strlen($existing) >= 32) {
                $this->appKey = $existing;
                return $this->appKey;
            }
        }

        $newKey = bin2hex(random_bytes(32));
        @file_put_contents($keyFile, $newKey, LOCK_EX);
        @chmod($keyFile, 0600);
        $this->appKey = $newKey;
        return $this->appKey;
    }

    public function pdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        if (!extension_loaded('pdo_sqlite')) {
            throw new RuntimeException('PDO SQLite extension (pdo_sqlite) is required.');
        }

        $this->ensureDirectory();

        $pdo = new PDO('sqlite:' . $this->dbPath, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $pdo->exec('PRAGMA busy_timeout = 5000;');
        $pdo->exec('PRAGMA journal_mode = DELETE;');
        $pdo->exec('PRAGMA foreign_keys = ON;');

        $this->migrate($pdo);
        $this->pdo = $pdo;

        return $this->pdo;
    }

    /**
     * Close active PDO handle explicitly (helpful before deleting temp test DB files on Windows).
     */
    public function close(): void
    {
        $this->pdo = null;
    }

    private function migrate(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS rate_limits (
                bucket_key   TEXT NOT NULL,
                window_start INTEGER NOT NULL,
                hits         INTEGER NOT NULL DEFAULT 1,
                PRIMARY KEY (bucket_key, window_start)
            );

            CREATE TABLE IF NOT EXISTS daily_ai_usage (
                usage_date     TEXT PRIMARY KEY,
                requests_count INTEGER NOT NULL DEFAULT 0,
                tokens_used    INTEGER NOT NULL DEFAULT 0
            );

            CREATE TABLE IF NOT EXISTS telemetry_daily (
                metric_date      TEXT NOT NULL,
                event_type       TEXT NOT NULL,
                lang             TEXT NOT NULL,
                hits             INTEGER NOT NULL DEFAULT 0,
                total_latency_ms INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY (metric_date, event_type, lang)
            );
        ");
    }

    /**
     * Record strictly aggregate non-PII counters (zero user text, zero IP).
     */
    public function recordTelemetry(string $eventType, string $lang, int $latencyMs = 0, ?int $now = null): void
    {
        $safeEvent = preg_replace('/[^a-z0-9_\-]/i', '', $eventType) ?: 'unknown';
        $safeLang = $lang === 'en' ? 'en' : 'id';
        $safeLatency = max(0, $latencyMs);
        $date = $this->jakartaDate($now);

        $stmt = $this->pdo()->prepare('
            INSERT INTO telemetry_daily (metric_date, event_type, lang, hits, total_latency_ms)
            VALUES (?, ?, ?, 1, ?)
            ON CONFLICT(metric_date, event_type, lang) DO UPDATE SET
                hits = hits + 1,
                total_latency_ms = total_latency_ms + excluded.total_latency_ms
        ');
        $stmt->execute([$date, $safeEvent, $safeLang, $safeLatency]);
    }

    public function jakartaDate(?int $timestamp = null): string
    {
        $ts = $timestamp ?? time();
        $dt = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone('Asia/Jakarta'));
        return $dt->format('Y-m-d');
    }
}
