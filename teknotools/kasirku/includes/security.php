<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Security Headers, Protected Directories, Session & CSRF
 */

function kasirkuSendSecurityHeaders(bool $isJson = false): void
{
    if (headers_sent()) {
        return;
    }

    if (function_exists('header_remove')) {
        @header_remove('X-Powered-By');
    }

    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
    } else {
        header('Content-Type: text/html; charset=utf-8');
        header(
            "Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; object-src 'none'; "
            . "base-uri 'self'; frame-ancestors 'self'; form-action 'self'"
        );
    }

    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function kasirkuEnsureProtectedDirs(): void
{
    $dataDir = kasirkuDataDir();
    $sessionDir = kasirkuSessionDir();
    $configDir = kasirkuConfigDir();
    $includesDir = kasirkuIncludesDir();
    $uploadsDir = kasirkuUploadsDir();

    foreach ([$dataDir, $sessionDir, $uploadsDir] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
    }

    $denyRules = "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n"
        . "<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";

    foreach ([$dataDir, $configDir, $includesDir] as $dir) {
        if (!is_dir($dir)) {
            continue;
        }
        $htaccessPath = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htaccessPath)) {
            @file_put_contents($htaccessPath, $denyRules, LOCK_EX);
        }
        $indexPath = $dir . DIRECTORY_SEPARATOR . 'index.php';
        if (!is_file($indexPath)) {
            @file_put_contents($indexPath, "<?php\ndeclare(strict_types=1);\nhttp_response_code(403);\nexit('Forbidden');\n", LOCK_EX);
        }
    }

    if (is_dir($sessionDir) && !is_file($sessionDir . DIRECTORY_SEPARATOR . 'index.php')) {
        @file_put_contents($sessionDir . DIRECTORY_SEPARATOR . 'index.php', "<?php\ndeclare(strict_types=1);\nhttp_response_code(403);\nexit('Forbidden');\n", LOCK_EX);
    }

    if (is_dir($uploadsDir)) {
        $uploadHtaccess = $uploadsDir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($uploadHtaccess)) {
            $uploadRules = "Options -Indexes\n"
                . "RemoveHandler .php .phtml .php8 .phar .cgi .pl\n"
                . "RemoveType .php .phtml .php8 .phar .cgi .pl\n"
                . "<IfModule mod_php.c>\n  php_flag engine off\n</IfModule>\n"
                . "<IfModule mod_php8.c>\n  php_flag engine off\n</IfModule>\n"
                . "<FilesMatch \"\\.(php|phtml|php8|phar|pl|py|cgi|sh|htaccess|htpasswd|svg|html|htm)$\">\n"
                . "  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n"
                . "  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n"
                . "</FilesMatch>\n"
                . "<IfModule mod_headers.c>\n"
                . "  Header set Content-Security-Policy \"default-src 'none'; img-src 'self'; sandbox\"\n"
                . "  Header always set X-Content-Type-Options \"nosniff\"\n"
                . "</IfModule>\n";
            @file_put_contents($uploadHtaccess, $uploadRules, LOCK_EX);
        }
        $uploadIndex = $uploadsDir . DIRECTORY_SEPARATOR . 'index.php';
        if (!is_file($uploadIndex)) {
            @file_put_contents($uploadIndex, "<?php\ndeclare(strict_types=1);\nhttp_response_code(403);\nexit('Forbidden');\n", LOCK_EX);
        }
    }
}

function kasirkuInitSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    kasirkuEnsureProtectedDirs();

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (($_SERVER['SERVER_PORT'] ?? '') === '443')
    );

    session_save_path(kasirkuSessionDir());
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '28800');
    session_name('KASIRKU_SESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function kasirkuCsrfToken(): string
{
    return (string) ($_SESSION['csrf_token'] ?? '');
}

function kasirkuClientIp(): string
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
    return $ip !== '' ? substr($ip, 0, 64) : '0.0.0.0';
}

function kasirkuRedirect(string $target): void
{
    header('Location: ' . $target, true, 302);
    exit;
}

function kasirkuParseIniBytes(string $val): int
{
    $val = trim($val);
    if ($val === '' || $val === '0' || $val === '-1') {
        return 0;
    }
    $unit = strtolower(substr($val, -1));
    $num = (float) $val;
    if ($unit === 'g') {
        $num *= 1024 * 1024 * 1024;
    } elseif ($unit === 'm') {
        $num *= 1024 * 1024;
    } elseif ($unit === 'k') {
        $num *= 1024;
    }
    return (int) round($num);
}
