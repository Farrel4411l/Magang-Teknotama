<?php
/**
 * TeknoTools — Auth, Dual-Driver DB & Google OAuth 2.0 Secret Template (PHP 8.3-strict)
 *
 * Salin menjadi config/auth_secrets.php pada server production (/public_html/teknotools/config/auth_secrets.php).
 * JANGAN pernah commit file config/auth_secrets.php yang berisi secret asli ke Git.
 */

declare(strict_types=1);

return [
    // 'sqlite' (zero-config, otomatis di data/teknotools_auth.sqlite3 HTTP 403) atau 'mysql' (cPanel Fase C)
    'db_driver' => 'sqlite',

    'mysql' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'CHANGE_ME_DB_NAME',
        'username' => 'CHANGE_ME_DB_USER',
        'password' => 'CHANGE_ME_DB_PASS',
        'charset'  => 'utf8mb4',
    ],

    // Kredensial Google Cloud Console -> Project Teknotama (gen-lang-client-0313471355) -> TeknoTools Web
    'google_oauth' => [
        'client_id'     => '113560540228-d40blnajd0hthdo55n3etek35tv713cm.apps.googleusercontent.com',
        'client_secret' => 'CHANGE_ME_FROM_GOOGLE_CLOUD_CONSOLE',
        'redirect_uri'  => 'https://teknotama.com/teknotools/api/auth-google-callback.php',
    ],
];
