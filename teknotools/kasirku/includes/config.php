<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Core Configuration & Storage Path Resolution
 * Target Runtime: PHP 8.3 (ea-php83), syntax-compatible with PHP 8.0–8.5.
 */

const KASIRKU_ASSET_VER = '2026122302';
const KASIRKU_SCHEMA_VERSION = 2;
const KASIRKU_VALID_MODES = ['cafe', 'retail'];
const KASIRKU_VALID_STORE_ROLES = ['owner', 'admin', 'cashier'];

function kasirkuRootDir(): string
{
    return dirname(__DIR__);
}

function kasirkuConfigDir(): string
{
    return kasirkuRootDir() . DIRECTORY_SEPARATOR . 'config';
}

function kasirkuIncludesDir(): string
{
    return kasirkuRootDir() . DIRECTORY_SEPARATOR . 'includes';
}

function kasirkuUploadsDir(): string
{
    return kasirkuRootDir() . DIRECTORY_SEPARATOR . 'uploads';
}

function kasirkuLoadConfig(bool $reload = false): array
{
    static $cache = null;
    if (!$reload && is_array($cache)) {
        return $cache;
    }

    $defaults = [
        'driver' => 'sqlite',
        'storage_dir' => '',
        'mysql' => [
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'kasirku_db',
            'username' => 'root',
            'password' => '',
            'charset' => 'utf8mb4',
        ],
        'security' => [
            'registration_mode' => 'open_multitenant',
            'password_min_length' => 8,
            'login_max_attempts' => 5,
            'login_lockout_seconds' => 900,
        ],
    ];

    $cfgPath = kasirkuConfigDir() . DIRECTORY_SEPARATOR . 'database.php';
    if (is_file($cfgPath)) {
        $loaded = require $cfgPath;
        if (is_array($loaded)) {
            $merged = array_merge($defaults, $loaded);
            if (isset($loaded['mysql']) && is_array($loaded['mysql'])) {
                $merged['mysql'] = array_merge($defaults['mysql'], $loaded['mysql']);
            }
            if (isset($loaded['security']) && is_array($loaded['security'])) {
                $merged['security'] = array_merge($defaults['security'], $loaded['security']);
            }
            $cache = $merged;
            return $cache;
        }
    }

    $cache = $defaults;
    return $cache;
}

function kasirkuLoadDbConfig(): array
{
    return kasirkuLoadConfig();
}

function kasirkuSecurityConfig(): array
{
    $cfg = kasirkuLoadConfig();
    $sec = is_array($cfg['security'] ?? null) ? $cfg['security'] : [];
    $envRegMode = getenv('KASIRKU_REGISTRATION_MODE');
    $regMode = $envRegMode !== false && trim($envRegMode) !== ''
        ? strtolower(trim($envRegMode))
        : strtolower(trim((string) ($sec['registration_mode'] ?? 'open_multitenant')));

    if (!in_array($regMode, ['initial_only', 'open_multitenant'], true)) {
        $regMode = 'open_multitenant';
    }

    return [
        'registration_mode' => $regMode,
        'password_min_length' => max(8, min(72, (int) ($sec['password_min_length'] ?? 8))),
        'login_max_attempts' => max(3, min(20, (int) ($sec['login_max_attempts'] ?? 5))),
        'login_lockout_seconds' => max(60, min(86400, (int) ($sec['login_lockout_seconds'] ?? 900))),
    ];
}

function kasirkuDbDriver(): string
{
    $envDriver = getenv('KASIRKU_DB_DRIVER');
    if ($envDriver !== false && trim($envDriver) !== '') {
        $d = strtolower(trim($envDriver));
        return $d === 'mysql' ? 'mysql' : 'sqlite';
    }
    $cfg = kasirkuLoadConfig();
    $driver = strtolower(trim((string) ($cfg['driver'] ?? 'sqlite')));
    return $driver === 'mysql' ? 'mysql' : 'sqlite';
}

function kasirkuIsMysql(): bool
{
    return kasirkuDbDriver() === 'mysql';
}

function kasirkuResolveStorageInfo(): array
{
    $root = kasirkuRootDir();
    $envDir = getenv('KASIRKU_STORAGE_DIR');
    if ($envDir !== false && trim($envDir) !== '') {
        $dir = rtrim(trim($envDir), "\\/");
        return ['dir' => $dir, 'external' => !kasirkuPathIsInside($dir, $root)];
    }

    $cfg = kasirkuLoadConfig();
    $cfgDir = trim((string) ($cfg['storage_dir'] ?? ''));
    if ($cfgDir !== '') {
        $dir = rtrim($cfgDir, "\\/");
        return ['dir' => $dir, 'external' => !kasirkuPathIsInside($dir, $root)];
    }

    $siblingPrivate = dirname($root) . DIRECTORY_SEPARATOR . 'kasirku_private';
    if (is_dir($siblingPrivate) && is_writable($siblingPrivate)) {
        return ['dir' => $siblingPrivate, 'external' => true];
    }

    return ['dir' => $root . DIRECTORY_SEPARATOR . 'data', 'external' => false];
}

function kasirkuPathIsInside(string $child, string $parent): bool
{
    $normChild = strtolower(str_replace('\\', '/', rtrim($child, "\\/")));
    $normParent = strtolower(str_replace('\\', '/', rtrim($parent, "\\/")));
    $realChild = realpath($child);
    $realParent = realpath($parent);
    if ($realChild !== false && $realParent !== false) {
        $normChild = strtolower(str_replace('\\', '/', rtrim($realChild, "\\/")));
        $normParent = strtolower(str_replace('\\', '/', rtrim($realParent, "\\/")));
    }
    return $normChild === $normParent || strpos($normChild, $normParent . '/') === 0;
}

function kasirkuDataDir(): string
{
    return kasirkuResolveStorageInfo()['dir'];
}

function kasirkuSessionDir(): string
{
    return kasirkuDataDir() . DIRECTORY_SEPARATOR . 'sessions';
}

function kasirkuDbPath(): string
{
    $info = kasirkuResolveStorageInfo();
    $dataDir = $info['dir'];

    if ($info['external']) {
        return $dataDir . DIRECTORY_SEPARATOR . 'kasirku.db';
    }

    // Preserve legacy single filename if an existing database is already present
    $legacyDb = $dataDir . DIRECTORY_SEPARATOR . 'kasirku.db';
    if (is_file($legacyDb)) {
        return $legacyDb;
    }

    // For fresh in-webroot installs, use a randomized DB filename stored in config/storage_key.php (AUD-08)
    $keyFile = kasirkuConfigDir() . DIRECTORY_SEPARATOR . 'storage_key.php';
    if (is_file($keyFile)) {
        $loaded = require $keyFile;
        if (is_string($loaded) && preg_match('/^kasirku_[a-f0-9]{16}\.db$/', $loaded)) {
            return $dataDir . DIRECTORY_SEPARATOR . $loaded;
        }
    }

    $dbName = 'kasirku_' . bin2hex(random_bytes(8)) . '.db';
    $content = "<?php\ndeclare(strict_types=1);\nreturn '" . $dbName . "';\n";
    @file_put_contents($keyFile, $content, LOCK_EX);

    return $dataDir . DIRECTORY_SEPARATOR . $dbName;
}

function kasirkuMysqlSchemaCachePath(): string
{
    return kasirkuDataDir() . DIRECTORY_SEPARATOR . '.mysql_schema_v' . KASIRKU_SCHEMA_VERSION . '.cache';
}
