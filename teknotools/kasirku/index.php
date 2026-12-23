<?php
declare(strict_types=1);

/**
 * KasirKu POS (PHP Edition) — Server Entry Router
 */

require_once __DIR__ . '/bootstrap.php';

kasirkuSendSecurityHeaders(false);
kasirkuInitSession();

if (kasirkuCurrentUser() === null) {
    kasirkuRedirect('login.php');
}

if (kasirkuCurrentMode() === null) {
    kasirkuRedirect('pilih-sistem.php');
}

kasirkuRedirect('kasir.php');
