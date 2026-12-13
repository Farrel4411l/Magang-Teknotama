<?php
/**
 * TeknoTaxAI — Root Entry Point Fallback (PHP 8.3-strict)
 */

declare(strict_types=1);

if (!defined('TTX_ROUTER_INTERNAL')) {
    define('TTX_ROUTER_INTERNAL', true);
}

$_GET['lang'] = 'id';
$_GET['route'] = '';

require __DIR__ . '/router.php';
