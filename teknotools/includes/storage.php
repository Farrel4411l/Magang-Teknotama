<?php
/**
 * TeknoTools — SQLite3 Storage, Auto-Migration & HMAC Key Manager (PHP 8.3-strict)
 *
 * Aman untuk Shared Hosting CloudLinux CageFS + LiteSpeed:
 * - Default journal_mode = DELETE (menghindari masalah mmap/-shm pada CageFS/NFS)
 * - Fallback otomatis ke DELETE apabila SQLITE_JOURNAL_MODE = WAL gagal
 * - busy_timeout = 5000ms untuk mencegah transient lock error
 * - Otomatis memproteksi folder data/ dengan .htaccess lapis kedua
 */

declare(strict_types=1);

function tkt_data_dir(): string
{
    $dir = TKT_TOOLS_ROOT . '/data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $htFile = $dir . '/.htaccess';
    if (is_dir($dir) && !is_file($htFile)) {
        $htContent = "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";
        @file_put_contents($htFile, $htContent, LOCK_EX);
    }

    return $dir;
}

function tkt_get_app_key(): string
{
    static $cachedKey = null;
    if ($cachedKey !== null) {
        return $cachedKey;
    }

    $keyFile = tkt_data_dir() . '/.app_key';
    if (is_file($keyFile) && is_readable($keyFile)) {
        $existing = trim((string) @file_get_contents($keyFile));
        if (strlen($existing) >= 32) {
            $cachedKey = $existing;
            return $cachedKey;
        }
    }

    $newKey = bin2hex(random_bytes(32));
    @file_put_contents($keyFile, $newKey, LOCK_EX);
    @chmod($keyFile, 0600);
    $cachedKey = $newKey;
    return $cachedKey;
}

function tkt_get_client_ip(): string
{
    return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}

function tkt_hash_identifier(string $raw): string
{
    return hash_hmac('sha256', $raw, tkt_get_app_key());
}

function tkt_get_voter_hash(): string
{
    $ip = tkt_get_client_ip();
    $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 120);
    return tkt_hash_identifier('voter|' . $ip . '|' . $ua);
}

function tkt_get_ip_hash(): string
{
    return tkt_hash_identifier('ip|' . tkt_get_client_ip());
}

function tkt_pdo(?string $customDbPath = null): PDO
{
    static $instances = [];

    $dbPath = $customDbPath ?? (tkt_data_dir() . '/teknotools.sqlite3');
    if (isset($instances[$dbPath])) {
        return $instances[$dbPath];
    }

    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('PDO SQLite extension is required.');
    }

    $isFresh = !is_file($dbPath);
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    $pdo->exec('PRAGMA busy_timeout = 5000;');
    $pdo->exec('PRAGMA foreign_keys = ON;');

    $desiredMode = defined('SQLITE_JOURNAL_MODE') ? strtoupper((string) SQLITE_JOURNAL_MODE) : 'DELETE';
    if (!in_array($desiredMode, ['DELETE', 'WAL', 'TRUNCATE'], true)) {
        $desiredMode = 'DELETE';
    }

    if ($desiredMode === 'WAL') {
        try {
            $res = $pdo->query('PRAGMA journal_mode = WAL;')->fetchColumn();
            if (strtoupper((string) $res) !== 'WAL') {
                $pdo->exec('PRAGMA journal_mode = DELETE;');
            }
        } catch (Throwable $e) {
            $pdo->exec('PRAGMA journal_mode = DELETE;');
        }
    } else {
        $pdo->exec('PRAGMA journal_mode = ' . $desiredMode . ';');
    }

    tkt_migrate_schema($pdo, $isFresh);

    $instances[$dbPath] = $pdo;
    return $pdo;
}

function tkt_migrate_schema(PDO $pdo, bool $isFresh): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS schema_meta (
            meta_key   TEXT PRIMARY KEY,
            meta_value TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS tool_requests (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            title       TEXT NOT NULL,
            description TEXT NOT NULL,
            category    TEXT NOT NULL,
            lang        TEXT NOT NULL DEFAULT 'id',
            status      TEXT NOT NULL DEFAULT 'open',
            votes_count INTEGER NOT NULL DEFAULT 1,
            author_hash TEXT NOT NULL,
            created_at  INTEGER NOT NULL
        );

        CREATE INDEX IF NOT EXISTS idx_tool_requests_status_votes
            ON tool_requests (status, votes_count DESC, created_at DESC);

        CREATE TABLE IF NOT EXISTS tool_votes (
            request_id  INTEGER NOT NULL,
            voter_hash  TEXT NOT NULL,
            created_at  INTEGER NOT NULL,
            PRIMARY KEY (request_id, voter_hash),
            FOREIGN KEY (request_id) REFERENCES tool_requests(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS rate_limits (
            bucket_key   TEXT NOT NULL,
            window_start INTEGER NOT NULL,
            hits         INTEGER NOT NULL DEFAULT 1,
            PRIMARY KEY (bucket_key, window_start)
        );

        CREATE TABLE IF NOT EXISTS dns_cache (
            domain     TEXT PRIMARY KEY,
            payload    TEXT NOT NULL,
            expires_at INTEGER NOT NULL
        );
    ");

    // Seed awal tepat sekali pada database baru
    $seeded = $pdo->query("SELECT meta_value FROM schema_meta WHERE meta_key = 'initial_seed_v1'")->fetchColumn();
    if ($seeded === false && $isFresh) {
        $now = time();
        $seeds = [
            [
                'title'       => 'Kalkulator Subnet IPv4 / CIDR & VLAN Planner',
                'description' => 'Hitung range IP, subnet mask, wildcard, broadcast, dan daftar VLAN otomatis untuk engineer jaringan.',
                'category'    => 'security-network',
                'lang'        => 'id',
                'status'      => 'planned',
                'votes_count' => 5,
                'created_at'  => $now - 7200,
            ],
            [
                'title'       => 'PDF to JPG / PNG Image Exporter',
                'description' => 'Convert PDF pages into crisp JPG or PNG images directly in browser without server upload.',
                'category'    => 'pdf-documents',
                'lang'        => 'en',
                'status'      => 'open',
                'votes_count' => 3,
                'created_at'  => $now - 3600,
            ],
            [
                'title'       => 'Konverter YAML ke JSON & JWT Decoder',
                'description' => 'Inspeksi header/payload JWT secara lokal dan konversi file YAML atau ENV ke JSON.',
                'category'    => 'developer-text',
                'lang'        => 'id',
                'status'      => 'open',
                'votes_count' => 2,
                'created_at'  => $now - 1800,
            ],
        ];

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO tool_requests (title, description, category, lang, status, votes_count, author_hash, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($seeds as $s) {
                $stmt->execute([
                    $s['title'],
                    $s['description'],
                    $s['category'],
                    $s['lang'],
                    $s['status'],
                    $s['votes_count'],
                    'system_seed',
                    $s['created_at'],
                ]);
            }
            $pdo->prepare("INSERT OR REPLACE INTO schema_meta (meta_key, meta_value) VALUES ('initial_seed_v1', '1')")->execute();
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    } elseif ($seeded === false) {
        $pdo->prepare("INSERT OR REPLACE INTO schema_meta (meta_key, meta_value) VALUES ('initial_seed_v1', '1')")->execute();
    }

    // Patch v1.0.1 idempoten: bersihkan karakter "<->" pada entri system_seed lama di DB live
    $seedV101 = $pdo->query("SELECT meta_value FROM schema_meta WHERE meta_key = 'seed_cleanup_v101'")->fetchColumn();
    if ($seedV101 === false) {
        $pdo->prepare("UPDATE tool_requests SET title = 'Konverter YAML ke JSON & JWT Decoder' WHERE author_hash = 'system_seed' AND title LIKE 'Konverter YAML%JSON & JWT Decoder'")->execute();
        $pdo->prepare("INSERT OR REPLACE INTO schema_meta (meta_key, meta_value) VALUES ('seed_cleanup_v101', '1')")->execute();
    }
}
