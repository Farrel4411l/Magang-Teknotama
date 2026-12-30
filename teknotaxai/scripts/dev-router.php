<?php
/**
 * TeknoTaxAI — Local PHP Built-in Server Router (Mirrors teknotaxai/.htaccess for Dev & QA)
 *
 * Jalankan dari root repo:
 *   php -d extension=pdo_sqlite -d extension=sqlite3 -S 127.0.0.1:8088 teknotaxai/scripts/dev-router.php
 */

declare(strict_types=1);

$docRoot = realpath(dirname(__DIR__, 2));
$uriPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';

// 1. Blokir 403 direktori internal & file sensitif (mirror .htaccess)
if (preg_match('#^/teknotaxai/(?:config|data|docs|includes|knowledge|secrets|views|src|scripts|tests|node_modules)(?:/|$)#i', $uriPath) === 1) {
    http_response_code(403);
    exit('403 Forbidden');
}
if (preg_match('#^/teknotaxai/router\.php(?:/|$)#i', $uriPath) === 1) {
    http_response_code(403);
    exit('403 Forbidden');
}
$baseName = basename($uriPath);
if (
    str_starts_with($uriPath, '/teknotaxai/')
    && preg_match('/^(\.htaccess|\.gitignore|\.env.*|.*secrets.*\.php|.*portal_config.*\.php|.*local\.php|.*\.md|.*\.log|.*\.sql|.*\.sqlite3?(?:-(?:wal|shm|journal))?|.*\.json|package(-lock)?\.json|tailwind\.config\.(?:js|cjs|mjs))$/i', $baseName) === 1
) {
    http_response_code(403);
    exit('403 Forbidden');
}

// 2. Canonical 301 index.php / index.html / /teknotaxai (tanpa slash)
if ($uriPath === '/teknotaxai' || $uriPath === '/teknotaxai/index.php' || $uriPath === '/teknotaxai/index.html') {
    header('Location: /teknotaxai/' . $qs, true, 301);
    exit;
}

// 3. Normalisasi /teknotaxai/id/... -> /teknotaxai/...
if (preg_match('#^/teknotaxai/id/?$#', $uriPath) === 1) {
    header('Location: /teknotaxai/' . $qs, true, 301);
    exit;
}
if (preg_match('#^/teknotaxai/id/(.+)$#', $uriPath, $m) === 1) {
    $sub = rtrim($m[1], '/');
    header('Location: /teknotaxai/' . $sub . '/' . $qs, true, 301);
    exit;
}

// 4. 3 Redirect ramah 301 EN translated slugs
$enRedirects = [
    '#^/teknotaxai/en/regulasi/?$#'                   => '/teknotaxai/en/regulations/',
    '#^/teknotaxai/en/simulators/umkm-vs-umum/?$#'    => '/teknotaxai/en/simulators/msme-vs-general/',
    '#^/teknotaxai/en/simulators/badan-usaha/?$#'     => '/teknotaxai/en/simulators/business-entity/',
];
foreach ($enRedirects as $pattern => $target) {
    if (preg_match($pattern, $uriPath) === 1) {
        header('Location: ' . $target . $qs, true, 301);
        exit;
    }
}

// 5. Layani file fisik valid (assets, sitemap.xml, api/*.php)
$fullPath = ($docRoot !== false) ? realpath($docRoot . $uriPath) : false;
if ($fullPath !== false && $docRoot !== false && str_starts_with($fullPath, $docRoot) && is_file($fullPath)) {
    if (str_ends_with($fullPath, '.php')) {
        require $fullPath;
        return true;
    }
    if (str_ends_with(strtolower($fullPath), '.pdf') || str_ends_with(strtolower($fullPath), '.xml')) {
        $devAppCfg = require dirname(__DIR__) . '/config/app.php';
        $isPdf = str_ends_with(strtolower($fullPath), '.pdf');
        header('Content-Type: ' . ($isPdf ? 'application/pdf' : 'application/xml; charset=utf-8'));
        header('Content-Length: ' . (string) filesize($fullPath));
        if (empty($devAppCfg['seo_public_indexing'])) {
            header('X-Robots-Tag: noindex, nofollow, noarchive');
        }
        readfile($fullPath);
        return true;
    }
    return false;
}

// 6. Normalisasi trailing slash untuk rute non-file/non-api/non-assets
if (
    str_starts_with($uriPath, '/teknotaxai/')
    && !str_ends_with($uriPath, '/')
    && !str_starts_with($uriPath, '/teknotaxai/api/')
    && !str_starts_with($uriPath, '/teknotaxai/assets/')
) {
    header('Location: ' . $uriPath . '/' . $qs, true, 301);
    exit;
}

// 7. Dispatch root & bilingual clean URLs ke router.php
if ($uriPath === '/teknotaxai/') {
    define('TTX_ROUTER_INTERNAL', true);
    $_GET['lang'] = 'id';
    $_GET['route'] = '';
    require dirname(__DIR__) . '/router.php';
    return true;
}

if (preg_match('#^/teknotaxai/en/(.*)$#', $uriPath, $m) === 1) {
    define('TTX_ROUTER_INTERNAL', true);
    $_GET['lang'] = 'en';
    $_GET['route'] = $m[1];
    require dirname(__DIR__) . '/router.php';
    return true;
}

if (preg_match('#^/teknotaxai/(.+)$#', $uriPath, $m) === 1) {
    define('TTX_ROUTER_INTERNAL', true);
    $_GET['lang'] = 'id';
    $_GET['route'] = $m[1];
    require dirname(__DIR__) . '/router.php';
    return true;
}

http_response_code(404);
require dirname(__DIR__) . '/404.php';
return true;
