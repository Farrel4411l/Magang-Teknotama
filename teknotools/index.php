<?php
/**
 * TeknoTools — Root Entry Fallback (PHP 8.3-strict)
 *
 * Jika server langsung mengeksekusi /teknotools/index.php tanpa mod_rewrite,
 * arahkan permanen (301) ke /teknotools/id/ sambil mempertahankan query string (?ref=...).
 */

declare(strict_types=1);

require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/includes/helpers.php';

$qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== ''
    ? '?' . (string) $_SERVER['QUERY_STRING']
    : '';

$targetPath = TKT_BASE_PATH . '/' . TKT_DEFAULT_LANG . '/' . $qs;
$targetUrl = tkt_is_local_dev()
    ? $targetPath
    : TKT_CANONICAL_ORIGIN . $targetPath;

header('Location: ' . $targetUrl, true, 301);
exit;
