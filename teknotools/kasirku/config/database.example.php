<?php
declare(strict_types=1);

/**
 * Template konfigurasi KasirKu POS v2.0.
 * Salin file ini menjadi config/database.php lalu isi sesuai kredensial server.
 * (JANGAN commit config/database.php ke Git.)
 */
return [
    // Pilih 'mysql' (XAMPP phpMyAdmin / cPanel MySQL) atau 'sqlite'
    'driver' => 'mysql',

    // Opsional: arahkan direktori penyimpanan data & session ke luar public_html/webroot
    // Contoh cPanel: '/home/username/kasirku_private' (kosongkan untuk memakai auto-detect / folder data/)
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
        // 'initial_only' (default aman): registrasi publik hanya terbuka saat belum ada user (setup Owner pertama).
        //                                Staf kasir/admin ditambahkan oleh Owner melalui menu Pengaturan.
        // 'open_multitenant' (mode SaaS): siapa pun dapat mendaftar & otomatis menjadi 'owner' toko barunya sendiri.
        'registration_mode' => 'initial_only',
        'password_min_length' => 8,
        'login_max_attempts' => 5,
        'login_lockout_seconds' => 900,
    ],
];
