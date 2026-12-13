<?php
/**
 * TeknoTaxAI — Core Bootstrap, Autoloader & Safe Helpers (PHP 8.3-strict)
 */

declare(strict_types=1);

if (!defined('TTX_ROOT')) {
    define('TTX_ROOT', dirname(__DIR__));
}

spl_autoload_register(static function (string $className): void {
    $prefix = 'TeknoTaxAI\\';
    if (!str_starts_with($className, $prefix)) {
        return;
    }
    $relative = substr($className, strlen($prefix));
    $path = TTX_ROOT . '/includes/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

/**
 * Load key-value overrides from local .env file without external dependencies.
 *
 * @return array<string, string>
 */
function ttx_load_dotenv(): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }

    $cache = [];
    $envPath = TTX_ROOT . '/.env';
    if (!is_file($envPath) || !is_readable($envPath)) {
        return $cache;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return $cache;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false || $eqPos === 0) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));
        $len = strlen($val);
        if ($len >= 2 && (($val[0] === '"' && $val[$len - 1] === '"') || ($val[0] === "'" && $val[$len - 1] === "'"))) {
            $val = substr($val, 1, -1);
        }
        if ($key !== '') {
            $cache[$key] = $val;
        }
    }

    return $cache;
}

/**
 * Load optional PHP secrets array from config/secrets.php.
 *
 * @return array<string, string>
 */
function ttx_load_secrets_file(): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }

    $cache = [];
    $secretsPath = TTX_ROOT . '/config/secrets.php';
    if (is_file($secretsPath) && is_readable($secretsPath)) {
        $loaded = require $secretsPath;
        if (is_array($loaded)) {
            foreach ($loaded as $k => $v) {
                $cache[(string) $k] = trim((string) $v);
            }
        }
    }

    return $cache;
}

function ttx_secret(string $key, string $default = ''): string
{
    $secrets = ttx_load_secrets_file();
    if (isset($secrets[$key]) && $secrets[$key] !== '') {
        return $secrets[$key];
    }

    $env = ttx_load_dotenv();
    if (isset($env[$key]) && $env[$key] !== '') {
        return $env[$key];
    }

    $sysEnv = getenv($key);
    if (is_string($sysEnv) && trim($sysEnv) !== '') {
        return trim($sysEnv);
    }

    return $default;
}

/**
 * Return merged non-secret application configuration.
 *
 * @return array<string, mixed>
 */
function ttx_app_config(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }

    $base = require TTX_ROOT . '/config/app.php';
    $trustCf = strtolower(ttx_secret('TRUST_CLOUDFLARE_PROXY', ''));
    if ($trustCf === 'true' || $trustCf === '1') {
        $base['security']['trust_cloudflare_proxy'] = true;
    } elseif ($trustCf === 'false' || $trustCf === '0') {
        $base['security']['trust_cloudflare_proxy'] = false;
    }

    $wa = ttx_secret('CONSULTANT_WHATSAPP', '');
    if ($wa !== '') {
        $base['hitl']['consultant_whatsapp'] = $wa;
    }
    $email = ttx_secret('CONSULTANT_EMAIL', '');
    if ($email !== '') {
        $base['hitl']['consultant_email'] = $email;
    }

    $config = $base;
    return $config;
}

/**
 * Return single-source-of-truth Indonesian tax rates & thresholds.
 *
 * @return array<string, mixed>
 */
function ttx_tax_rates(): array
{
    static $rates = null;
    if (is_array($rates)) {
        return $rates;
    }

    $rates = require TTX_ROOT . '/config/tax_rates_id.php';
    return $rates;
}

function ttx_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ttx_is_local_dev(): bool
{
    if (PHP_SAPI === 'cli') {
        return true;
    }
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower((string) preg_replace('/:\d+$/', '', (string) $_SERVER['HTTP_HOST'])) : '';
    $remote = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $localHosts = ['localhost', '127.0.0.1', '[::1]'];
    $localIps = ['127.0.0.1', '::1', ''];

    return in_array($host, $localHosts, true) && in_array($remote, $localIps, true);
}

/**
 * Send JSON API response with strict noindex & no-store headers.
 *
 * @param array<string, mixed> $payload
 */
function ttx_send_json(array $payload, int $statusCode = 200): never
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
