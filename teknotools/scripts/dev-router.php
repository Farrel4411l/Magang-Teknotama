<?php
/**
 * TeknoTools — Local PHP Built-in Server Router (Mirrors .htaccess rules for dev & E2E QA)
 */

declare(strict_types=1);

$docRoot = realpath(dirname(__DIR__, 2));
$uriPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$qs      = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';

// Simulasi blokir 403 direktori internal TeknoTools
if (preg_match('#^/teknotools/(?:config|data|includes|secrets|views|src|scripts|tests|node_modules)(?:/|$)#', $uriPath) === 1) {
    http_response_code(403);
    exit('403 Forbidden');
}
if (preg_match('#^/teknotools/router\.php(?:$|/)#', $uriPath) === 1) {
    http_response_code(403);
    exit('403 Forbidden');
}
if (preg_match('#^/teknotools/uploads/.*\.(?:php[0-9]?|phtml|phar|svg|html?|js|mjs)$#i', $uriPath) === 1) {
    http_response_code(403);
    exit('403 Forbidden');
}
if (preg_match('#^/teknotools/uploads/(?:.*/)?\.[^/]+$#', $uriPath) === 1) {
    http_response_code(403);
    exit('403 Forbidden');
}

// Simulasi proteksi & routing subfolder KasirKu POS (/teknotools/kasirku/)
if (preg_match('#^/teknotools/kasirku/(?:config|data|includes|tests)(?:/|$)#', $uriPath) === 1) {
    http_response_code(403);
    exit('403 Forbidden');
}
if (preg_match('#^/teknotools/kasirku/uploads/.*\.php$#i', $uriPath) === 1) {
    http_response_code(403);
    exit('403 Forbidden');
}
if (preg_match('#^/teknotools/kasirku/(?:.*/)?\.[^/]+$#', $uriPath) === 1) {
    http_response_code(403);
    exit('403 Forbidden');
}
if ($uriPath === '/teknotools/kasirku') {
    header('Location: /teknotools/kasirku/' . $qs, true, 301);
    exit;
}
if ($uriPath === '/teknotools/kasirku/') {
    $kasirIndex = dirname(__DIR__) . '/kasirku/index.php';
    if (is_file($kasirIndex)) {
        require $kasirIndex;
        return true;
    }
}

// Redirect /teknotools/ atau /teknotools/index.php -> /teknotools/id/
if ($uriPath === '/teknotools' || $uriPath === '/teknotools/' || $uriPath === '/teknotools/index.php') {
    header('Location: /teknotools/id/' . $qs, true, 301);
    exit;
}

// Trailing slash enforcement untuk rute bilingual non-file
if (preg_match('#^/teknotools/(id|en)$#', $uriPath, $m) === 1) {
    header('Location: /teknotools/' . $m[1] . '/' . $qs, true, 301);
    exit;
}

$fullPath = $docRoot ? realpath($docRoot . $uriPath) : false;
if ($fullPath !== false && $docRoot !== false && str_starts_with($fullPath, $docRoot) && is_file($fullPath)) {
    if (str_ends_with($fullPath, '.php')) {
        require $fullPath;
        return true;
    }
    return false;
}

// Routing undangan pernikahan digital live (/teknotools/u/<slug>/)
if (preg_match('#^/teknotools/u/([a-z0-9][a-z0-9-]{2,48})$#', $uriPath, $m) === 1) {
    header('Location: /teknotools/u/' . $m[1] . '/' . $qs, true, 301);
    exit;
}
if (preg_match('#^/teknotools/u/([a-z0-9][a-z0-9-]{2,48})/$#', $uriPath, $m) === 1) {
    $_GET['slug'] = $m[1];
    require dirname(__DIR__) . '/invite.php';
    return true;
}

// Routing pameran karya/foto anti-scraper (/teknotools/p/<slug>/)
if (preg_match('#^/teknotools/p/([a-z0-9][a-z0-9-]{2,48})$#', $uriPath, $m) === 1) {
    header('Location: /teknotools/p/' . $m[1] . '/' . $qs, true, 301);
    exit;
}
if (preg_match('#^/teknotools/p/([a-z0-9][a-z0-9-]{2,48})/$#', $uriPath, $m) === 1) {
    $_GET['slug'] = $m[1];
    require dirname(__DIR__) . '/protect-view.php';
    return true;
}

if (preg_match('#^/teknotools/(id|en)(/.*[^/])$#', $uriPath, $m) === 1) {
    header('Location: /teknotools/' . $m[1] . $m[2] . '/' . $qs, true, 301);
    exit;
}

if (preg_match('#^/teknotools/(id|en)/(.*)$#', $uriPath, $m) === 1) {
    define('TKT_ROUTER_ALLOW_DIRECT', true);
    $_GET['lang']  = $m[1];
    $_GET['route'] = $m[2];
    require dirname(__DIR__) . '/router.php';
    return true;
}

http_response_code(404);
require dirname(__DIR__) . '/404.php';
return true;
