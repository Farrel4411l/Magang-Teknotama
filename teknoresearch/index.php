<?php
/**
 * TeknoResearch — Front Controller (PHP 8.3-strict)
 */

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $reqPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $rel = preg_replace('#^/teknoresearch(?=/|$)#', '', $reqPath) ?? $reqPath;

    // Simulasi aturan .htaccess 403 saat diuji dengan built-in PHP server lokal
    if (preg_match('#^/(config|data|includes|secrets|views|src|templates|scripts|tests|docs|src-css|node_modules)(/|$)#', $rel) === 1
        || preg_match('#\.(json|md|log|lock|ya?ml|sqlite3?|env.*)$#i', $rel) === 1
        || preg_match('#^/(\.htaccess|\.gitignore|package(-lock)?\.json|tailwind\.config\.(js|cjs|mjs))$#i', $rel) === 1) {
        http_response_code(403);
        header('X-Robots-Tag: noindex, nofollow');
        echo '403 Forbidden';
        return true;
    }

    if (str_starts_with($rel, '/assets/')) {
        $candidate = __DIR__ . $rel;
        $realBase = realpath(__DIR__ . '/assets');
        $realFile = realpath($candidate);
        if ($realBase !== false && $realFile !== false && str_starts_with($realFile, $realBase . DIRECTORY_SEPARATOR) && is_file($realFile)) {
            $ext = strtolower(pathinfo($realFile, PATHINFO_EXTENSION));
            $mimes = [
                'css'  => 'text/css; charset=utf-8',
                'js'   => 'application/javascript; charset=utf-8',
                'svg'  => 'image/svg+xml',
                'png'  => 'image/png',
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                'ico'  => 'image/x-icon',
            ];
            if (isset($mimes[$ext])) {
                header('Content-Type: ' . $mimes[$ext]);
                header('X-Content-Type-Options: nosniff');
                readfile($realFile);
                return true;
            }
        }
    }
}

require_once __DIR__ . '/src/App.php';

$app = new App();
$router = new Router($app);
$router->dispatch();
