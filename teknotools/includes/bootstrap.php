<?php
/**
 * TeknoTools — Core Bootstrap (PHP 8.3-strict)
 */

declare(strict_types=1);

if (!defined('TKT_DEBUG')) {
    define('TKT_DEBUG', false);
}

if (!TKT_DEBUG && PHP_SAPI !== 'cli') {
    error_reporting(0);
    @ini_set('display_errors', '0');
}

require_once __DIR__ . '/../config/site.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/holiday_banner.php';
require_once __DIR__ . '/ad_slot.php';
require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/auth_db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/quota.php';

$tktI18n        = require TKT_TOOLS_ROOT . '/config/i18n.php';
$tktCategories  = require TKT_TOOLS_ROOT . '/config/categories.php';
$tktTools       = require TKT_TOOLS_ROOT . '/config/tools.php';
$tktActiveTools = tkt_tools_active($tktTools);

// Lazy auth lookup: tidak membuat file session bagi pengunjung anonim / Googlebot.
$tktCurrentUser = null;
if (PHP_SAPI !== 'cli') {
    try {
        $tktCurrentUser = tkt_auth_current_user();
    } catch (Throwable $e) {
        $tktCurrentUser = null;
    }
}
