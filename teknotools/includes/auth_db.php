<?php
/**
 * TeknoTools — Dual-Driver Auth & Quota Database Layer (PHP 8.3-strict)
 *
 * - Default 'sqlite' (zero-config di teknotools/data/teknotools_auth.sqlite3, HTTP 403)
 * - Drop-in compatible dengan MySQL/MariaDB cPanel ('mysql' InnoDB utf8mb4) untuk Fase C
 */

declare(strict_types=1);

function tkt_auth_config(bool $reload = false): array
{
    static $cache = null;
    if (!$reload && is_array($cache)) {
        return $cache;
    }

    $cfg = [
        'db_driver' => 'sqlite',
        'mysql' => [
            'host'     => '127.0.0.1',
            'port'     => 3306,
            'database' => '',
            'username' => '',
            'password' => '',
            'charset'  => 'utf8mb4',
        ],
        'google_oauth' => [
            'client_id'     => '',
            'client_secret' => '',
            'redirect_uri'  => TKT_CANONICAL_ORIGIN . TKT_BASE_PATH . '/api/auth-google-callback.php',
        ],
    ];

    $secretsFile = TKT_TOOLS_ROOT . '/config/auth_secrets.php';
    if (is_file($secretsFile) && is_readable($secretsFile)) {
        $loaded = require $secretsFile;
        if (is_array($loaded)) {
            if (isset($loaded['db_driver']) && is_string($loaded['db_driver'])) {
                $cfg['db_driver'] = strtolower(trim($loaded['db_driver'])) === 'mysql' ? 'mysql' : 'sqlite';
            }
            if (isset($loaded['mysql']) && is_array($loaded['mysql'])) {
                $cfg['mysql'] = array_merge($cfg['mysql'], $loaded['mysql']);
            }
            if (isset($loaded['google_oauth']) && is_array($loaded['google_oauth'])) {
                $cfg['google_oauth'] = array_merge($cfg['google_oauth'], $loaded['google_oauth']);
            }
        }
    }

    $envDriver = getenv('TKT_AUTH_DB_DRIVER');
    if ($envDriver !== false && trim($envDriver) !== '') {
        $cfg['db_driver'] = strtolower(trim($envDriver)) === 'mysql' ? 'mysql' : 'sqlite';
    }
    $envClientId = getenv('TKT_GOOGLE_CLIENT_ID');
    if ($envClientId !== false && trim($envClientId) !== '') {
        $cfg['google_oauth']['client_id'] = trim($envClientId);
    }
    $envClientSecret = getenv('TKT_GOOGLE_CLIENT_SECRET');
    if ($envClientSecret !== false && trim($envClientSecret) !== '') {
        $cfg['google_oauth']['client_secret'] = trim($envClientSecret);
    }
    $envRedirect = getenv('TKT_GOOGLE_REDIRECT_URI');
    if ($envRedirect !== false && trim($envRedirect) !== '') {
        $cfg['google_oauth']['redirect_uri'] = trim($envRedirect);
    }

    $cache = $cfg;
    return $cache;
}

function tkt_auth_is_mysql(PDO $pdo): bool
{
    return strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'mysql';
}

function tkt_auth_tx_begin(PDO $pdo): void
{
    if (tkt_auth_is_mysql($pdo)) {
        $pdo->beginTransaction();
    } else {
        $pdo->exec('BEGIN IMMEDIATE;');
    }
}

function tkt_auth_tx_commit(PDO $pdo): void
{
    if (tkt_auth_is_mysql($pdo)) {
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
    } else {
        $pdo->exec('COMMIT;');
    }
}

function tkt_auth_tx_rollback(PDO $pdo): void
{
    try {
        if (tkt_auth_is_mysql($pdo)) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        } else {
            $pdo->exec('ROLLBACK;');
        }
    } catch (Throwable $e) {
        // Ignore rollback errors if transaction already closed
    }
}

function tkt_auth_pdo(?string $customSqlitePath = null): PDO
{
    static $instances = [];

    if ($customSqlitePath !== null) {
        $cacheKey = 'sqlite:' . $customSqlitePath;
        if (isset($instances[$cacheKey])) {
            return $instances[$cacheKey];
        }
        $pdo = tkt_auth_connect_sqlite($customSqlitePath);
        tkt_auth_migrate_sqlite($pdo);
        $instances[$cacheKey] = $pdo;
        return $pdo;
    }

    $cfg = tkt_auth_config();
    if ($cfg['db_driver'] === 'mysql') {
        $m = $cfg['mysql'];
        $cacheKey = 'mysql:' . $m['host'] . ':' . $m['port'] . '/' . $m['database'];
        if (isset($instances[$cacheKey])) {
            return $instances[$cacheKey];
        }
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('PDO MySQL extension is required for mysql auth driver.');
        }
        $charset = preg_replace('/[^a-z0-9_]/i', '', (string) ($m['charset'] ?? 'utf8mb4'));
        $dsn = 'mysql:host=' . $m['host'] . ';port=' . (int) $m['port'] . ';dbname=' . $m['database'] . ';charset=' . $charset;
        $pdo = new PDO($dsn, (string) $m['username'], (string) $m['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        tkt_auth_migrate_mysql($pdo);
        $instances[$cacheKey] = $pdo;
        return $pdo;
    }

    $dbPath = tkt_data_dir() . '/teknotools_auth.sqlite3';
    $cacheKey = 'sqlite:' . $dbPath;
    if (isset($instances[$cacheKey])) {
        return $instances[$cacheKey];
    }

    $pdo = tkt_auth_connect_sqlite($dbPath);
    tkt_auth_migrate_sqlite($pdo);
    $instances[$cacheKey] = $pdo;
    return $pdo;
}

function tkt_auth_connect_sqlite(string $dbPath): PDO
{
    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('PDO SQLite extension is required.');
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000;');
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA journal_mode = DELETE;');
    return $pdo;
}

function tkt_auth_migrate_sqlite(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tkt_users (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            email          TEXT NOT NULL UNIQUE,
            password_hash  TEXT NULL,
            display_name   TEXT NOT NULL,
            avatar_url     TEXT NULL,
            tier           TEXT NOT NULL DEFAULT 'free',
            pro_expires_at INTEGER NULL,
            status         TEXT NOT NULL DEFAULT 'active',
            created_at     INTEGER NOT NULL,
            last_login_at  INTEGER NOT NULL
        );

        CREATE TABLE IF NOT EXISTS tkt_oauth_accounts (
            id           INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id      INTEGER NOT NULL,
            provider     TEXT NOT NULL,
            provider_uid TEXT NOT NULL,
            created_at   INTEGER NOT NULL,
            UNIQUE (provider, provider_uid),
            FOREIGN KEY (user_id) REFERENCES tkt_users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS tkt_credit_wallets (
            user_id            INTEGER PRIMARY KEY,
            balance            INTEGER NOT NULL DEFAULT 0,
            lifetime_purchased INTEGER NOT NULL DEFAULT 0,
            lifetime_used      INTEGER NOT NULL DEFAULT 0,
            updated_at         INTEGER NOT NULL,
            FOREIGN KEY (user_id) REFERENCES tkt_users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS tkt_credit_ledger (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id        INTEGER NOT NULL,
            delta          INTEGER NOT NULL,
            balance_after  INTEGER NOT NULL,
            reason         TEXT NOT NULL,
            reference_type TEXT NOT NULL,
            reference_id   TEXT NOT NULL,
            created_at     INTEGER NOT NULL,
            FOREIGN KEY (user_id) REFERENCES tkt_users(id) ON DELETE CASCADE
        );

        CREATE INDEX IF NOT EXISTS idx_tkt_ledger_user_time
            ON tkt_credit_ledger (user_id, created_at DESC, id DESC);

        CREATE TABLE IF NOT EXISTS tkt_usage_counters (
            id           INTEGER PRIMARY KEY AUTOINCREMENT,
            subject_type TEXT NOT NULL,
            subject_hash TEXT NOT NULL,
            tool_id      TEXT NOT NULL,
            period_key   TEXT NOT NULL,
            used_count   INTEGER NOT NULL DEFAULT 0,
            updated_at   INTEGER NOT NULL,
            UNIQUE (subject_type, subject_hash, tool_id, period_key)
        );

        CREATE TABLE IF NOT EXISTS tkt_pro_waitlist (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id     INTEGER NULL,
            email       TEXT NOT NULL,
            plan_code   TEXT NOT NULL,
            source_tool TEXT NOT NULL DEFAULT '',
            lang        TEXT NOT NULL DEFAULT 'id',
            note        TEXT NOT NULL DEFAULT '',
            ip_hash     TEXT NOT NULL,
            created_at  INTEGER NOT NULL
        );

        CREATE TABLE IF NOT EXISTS tkt_auth_rate_limits (
            bucket_key   TEXT NOT NULL,
            window_start INTEGER NOT NULL,
            hits         INTEGER NOT NULL DEFAULT 1,
            PRIMARY KEY (bucket_key, window_start)
        );
    ");
}

function tkt_auth_migrate_mysql(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tkt_users (
            id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            email          VARCHAR(190) NOT NULL,
            password_hash  VARCHAR(255) NULL DEFAULT NULL,
            display_name   VARCHAR(80) NOT NULL,
            avatar_url     VARCHAR(500) NULL DEFAULT NULL,
            tier           VARCHAR(20) NOT NULL DEFAULT 'free',
            pro_expires_at BIGINT NULL DEFAULT NULL,
            status         VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at     BIGINT NOT NULL,
            last_login_at  BIGINT NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_tkt_users_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tkt_oauth_accounts (
            id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id      BIGINT UNSIGNED NOT NULL,
            provider     VARCHAR(32) NOT NULL,
            provider_uid VARCHAR(128) NOT NULL,
            created_at   BIGINT NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_tkt_oauth_provider_uid (provider, provider_uid),
            KEY idx_tkt_oauth_user (user_id),
            CONSTRAINT fk_tkt_oauth_user FOREIGN KEY (user_id) REFERENCES tkt_users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tkt_credit_wallets (
            user_id            BIGINT UNSIGNED NOT NULL,
            balance            INT UNSIGNED NOT NULL DEFAULT 0,
            lifetime_purchased INT UNSIGNED NOT NULL DEFAULT 0,
            lifetime_used      INT UNSIGNED NOT NULL DEFAULT 0,
            updated_at         BIGINT NOT NULL,
            PRIMARY KEY (user_id),
            CONSTRAINT fk_tkt_wallet_user FOREIGN KEY (user_id) REFERENCES tkt_users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tkt_credit_ledger (
            id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id        BIGINT UNSIGNED NOT NULL,
            delta          INT NOT NULL,
            balance_after  INT UNSIGNED NOT NULL,
            reason         VARCHAR(40) NOT NULL,
            reference_type VARCHAR(40) NOT NULL,
            reference_id   VARCHAR(80) NOT NULL,
            created_at     BIGINT NOT NULL,
            PRIMARY KEY (id),
            KEY idx_tkt_ledger_user_time (user_id, created_at, id),
            CONSTRAINT fk_tkt_ledger_user FOREIGN KEY (user_id) REFERENCES tkt_users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tkt_usage_counters (
            id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            subject_type VARCHAR(24) NOT NULL,
            subject_hash CHAR(64) NOT NULL,
            tool_id      VARCHAR(60) NOT NULL,
            period_key   VARCHAR(24) NOT NULL,
            used_count   INT UNSIGNED NOT NULL DEFAULT 0,
            updated_at   BIGINT NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_tkt_usage_subject (subject_type, subject_hash, tool_id, period_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tkt_pro_waitlist (
            id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id     BIGINT UNSIGNED NULL DEFAULT NULL,
            email       VARCHAR(190) NOT NULL,
            plan_code   VARCHAR(40) NOT NULL,
            source_tool VARCHAR(60) NOT NULL DEFAULT '',
            lang        VARCHAR(8) NOT NULL DEFAULT 'id',
            note        VARCHAR(500) NOT NULL DEFAULT '',
            ip_hash     CHAR(64) NOT NULL,
            created_at  BIGINT NOT NULL,
            PRIMARY KEY (id),
            KEY idx_tkt_waitlist_time (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tkt_auth_rate_limits (
            bucket_key   VARCHAR(140) NOT NULL,
            window_start BIGINT NOT NULL,
            hits         INT UNSIGNED NOT NULL DEFAULT 1,
            PRIMARY KEY (bucket_key, window_start)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
}
