<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Database Connection, ACID Helpers & String/Date Utilities
 */

const KASIRKU_ALLOWED_MYSQL_CHARSETS = [
    'utf8mb4' => 'utf8mb4_unicode_ci',
    'utf8' => 'utf8_unicode_ci',
];

function kasirkuCut(string $value, int $maxLen): string
{
    if ($maxLen <= 0) {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLen, 'UTF-8');
    }
    return substr($value, 0, $maxLen);
}

function kasirkuStrLen(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    return strlen($value);
}

function kasirkuToDbDateTime(?string $iso, bool $isMysql): string
{
    $raw = trim((string) ($iso ?? ''));
    $ts = $raw !== '' ? strtotime($raw) : false;
    if ($ts === false) {
        $ts = time();
    }
    return $isMysql ? gmdate('Y-m-d H:i:s', $ts) : gmdate('c', $ts);
}

function kasirkuToIsoDateTime(?string $val, bool $isMysql): string
{
    $raw = trim((string) ($val ?? ''));
    if ($raw === '') {
        return gmdate('c');
    }
    if (!$isMysql) {
        return $raw;
    }
    $ts = strtotime($raw . ' UTC');
    return $ts !== false ? gmdate('c', $ts) : $raw;
}

function kasirkuNormalizeTimezone(?string $tz): string
{
    $clean = trim((string) ($tz ?? 'Asia/Jakarta'));
    if ($clean !== '' && in_array($clean, timezone_identifiers_list(), true)) {
        return $clean;
    }
    return 'Asia/Jakarta';
}

function kasirkuDateKeyForIso(?string $iso, string $tzName = 'Asia/Jakarta'): string
{
    $tz = new DateTimeZone(kasirkuNormalizeTimezone($tzName));
    $raw = trim((string) ($iso ?? ''));
    try {
        $dt = $raw !== '' ? new DateTimeImmutable($raw) : new DateTimeImmutable('now', new DateTimeZone('UTC'));
    } catch (Throwable $e) {
        $dt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
    return $dt->setTimezone($tz)->format('Y-m-d');
}

function kasirkuStoreTodayKey(string $tzName = 'Asia/Jakarta'): string
{
    return kasirkuDateKeyForIso(null, $tzName);
}

function kasirkuPeriodBoundsUtc(string $period, string $tzName = 'Asia/Jakarta'): array
{
    $tz = new DateTimeZone(kasirkuNormalizeTimezone($tzName));
    $utc = new DateTimeZone('UTC');
    $nowLocal = new DateTimeImmutable('now', $tz);
    $todayStart = $nowLocal->setTime(0, 0, 0);

    if ($period === 'today') {
        return [
            'startDateKey' => $todayStart->format('Y-m-d'),
            'endDateKey' => $todayStart->format('Y-m-d'),
            'startUtcTs' => $todayStart->setTimezone($utc)->getTimestamp(),
            'endUtcTs' => $todayStart->modify('+1 day')->setTimezone($utc)->getTimestamp() - 1,
        ];
    }

    if ($period === '7days') {
        $start = $todayStart->modify('-6 days');
        return [
            'startDateKey' => $start->format('Y-m-d'),
            'endDateKey' => $todayStart->format('Y-m-d'),
            'startUtcTs' => $start->setTimezone($utc)->getTimestamp(),
            'endUtcTs' => $todayStart->modify('+1 day')->setTimezone($utc)->getTimestamp() - 1,
        ];
    }

    if ($period === '30days') {
        $start = $todayStart->modify('-29 days');
        return [
            'startDateKey' => $start->format('Y-m-d'),
            'endDateKey' => $todayStart->format('Y-m-d'),
            'startUtcTs' => $start->setTimezone($utc)->getTimestamp(),
            'endUtcTs' => $todayStart->modify('+1 day')->setTimezone($utc)->getTimestamp() - 1,
        ];
    }

    if ($period === 'month') {
        $start = $todayStart->modify('first day of this month');
        return [
            'startDateKey' => $start->format('Y-m-d'),
            'endDateKey' => $todayStart->format('Y-m-d'),
            'startUtcTs' => $start->setTimezone($utc)->getTimestamp(),
            'endUtcTs' => $todayStart->modify('+1 day')->setTimezone($utc)->getTimestamp() - 1,
        ];
    }

    return [
        'startDateKey' => null,
        'endDateKey' => null,
        'startUtcTs' => null,
        'endUtcTs' => null,
    ];
}

function kasirkuBeginTx(PDO $pdo, bool $isMysql): void
{
    if ($isMysql) {
        $pdo->beginTransaction();
    } else {
        $pdo->exec('BEGIN IMMEDIATE;');
    }
}

function kasirkuCommitTx(PDO $pdo, bool $isMysql): void
{
    if ($isMysql) {
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
    } else {
        $pdo->exec('COMMIT;');
    }
}

function kasirkuRollbackTx(PDO $pdo, bool $isMysql): void
{
    try {
        if ($isMysql) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        } else {
            $pdo->exec('ROLLBACK;');
        }
    } catch (Throwable $ignored) {
        // Ignore rollback errors when no active transaction exists
    }
}

function kasirkuGetDb(bool $forceReconnect = false): PDO
{
    static $cachedPdo = null;
    if (!$forceReconnect && $cachedPdo instanceof PDO) {
        return $cachedPdo;
    }

    kasirkuEnsureProtectedDirs();
    $cfg = kasirkuLoadConfig();
    $driver = kasirkuDbDriver();

    if ($driver === 'mysql') {
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('Ekstensi PHP pdo_mysql tidak aktif pada server.');
        }
        $mysqlCfg = is_array($cfg['mysql'] ?? null) ? $cfg['mysql'] : [];
        $host = trim((string) ($mysqlCfg['host'] ?? '127.0.0.1'));
        $port = (int) ($mysqlCfg['port'] ?? 3306);
        $dbname = trim((string) ($mysqlCfg['database'] ?? 'kasirku_db'));
        $user = (string) ($mysqlCfg['username'] ?? 'root');
        $pass = (string) ($mysqlCfg['password'] ?? '');
        $rawCharset = strtolower(trim((string) ($mysqlCfg['charset'] ?? 'utf8mb4')));

        // Whitelist charset & collation to prevent syntax error / config injection (AUD-21)
        if (!array_key_exists($rawCharset, KASIRKU_ALLOWED_MYSQL_CHARSETS)) {
            $charset = 'utf8mb4';
        } else {
            $charset = $rawCharset;
        }
        $collation = KASIRKU_ALLOWED_MYSQL_CHARSETS[$charset];

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbname, $charset);
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET NAMES {$charset} COLLATE {$collation}");
        $pdo->exec("SET time_zone = '+00:00'");

        kasirkuEnsureMysqlSchemaUpToDate($pdo, $host, $port, $dbname);
        $cachedPdo = $pdo;
        return $pdo;
    }

    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('Ekstensi PHP pdo_sqlite tidak aktif pada server.');
    }

    $pdo = new PDO('sqlite:' . kasirkuDbPath(), null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA busy_timeout = 5000;');
    $pdo->exec('PRAGMA foreign_keys = ON;');

    kasirkuEnsureSqliteSchemaUpToDate($pdo);
    $cachedPdo = $pdo;
    return $pdo;
}
