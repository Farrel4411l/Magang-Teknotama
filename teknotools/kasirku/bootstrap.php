<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Thin Shared Bootstrap Loader
 * Target Runtime: PHP 8.3 (ea-php83) on cPanel / LiteSpeed / Apache / Nginx.
 * Syntax-compatible with PHP 8.0–8.5 (no PHP 8.4/8.5-only features).
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/migrations.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/media.php';
require_once __DIR__ . '/includes/view_helpers.php';
require_once __DIR__ . '/includes/services/store_service.php';
require_once __DIR__ . '/includes/services/catalog_service.php';
require_once __DIR__ . '/includes/services/settings_service.php';
require_once __DIR__ . '/includes/services/pos_service.php';
require_once __DIR__ . '/includes/services/report_service.php';
