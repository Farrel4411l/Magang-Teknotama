<?php
/**
 * TeknoTools — Global Configuration (PHP 8.3-strict)
 *
 * Seluruh konstanta utama sistem, flag fitur, monetisasi AdSense, dan batas keamanan API.
 */

if (!defined('TKT_TOOLS_ROOT')) {
    define('TKT_TOOLS_ROOT', dirname(__DIR__));
}

if (!defined('TKT_CANONICAL_ORIGIN')) {
    define('TKT_CANONICAL_ORIGIN', 'https://teknotama.com');
}

if (!defined('TKT_BASE_PATH')) {
    define('TKT_BASE_PATH', '/teknotools');
}

if (!defined('TKT_SITE_NAME')) {
    define('TKT_SITE_NAME', 'TeknoTools');
}

if (!defined('TKT_ORG_NAME')) {
    define('TKT_ORG_NAME', 'PT Teknotama Prakarsa Mulia');
}

if (!defined('TKT_ORG_ID')) {
    define('TKT_ORG_ID', 'https://teknotama.com/#organization');
}

if (!defined('TKT_CONTACT_EMAIL')) {
    define('TKT_CONTACT_EMAIL', 'admin@teknotama.com');
}

/**
 * Google Tag Manager publik perusahaan.
 * DILARANG keras menggunakan container GTM-NK99NBN3 milik sub-portal internal /marketing/.
 */
if (!defined('TKT_GTM_ID')) {
    define('TKT_GTM_ID', 'GTM-K8MSKHH7');
}

/**
 * Kontrol slot iklan terpusat (AdSense-Ready).
 * Saat false: komponen AdSlot tidak merender elemen kosong sama sekali.
 * Saat true: komponen AdSlot merender container dengan min-height anti-CLS & jarak aman CTA.
 */
if (!defined('ADS_ENABLED')) {
    define('ADS_ENABLED', false);
}

if (!defined('TKT_ADSENSE_CLIENT')) {
    define('TKT_ADSENSE_CLIENT', 'ca-pub-3146007647541379');
}

/**
 * Mode jurnal SQLite3.
 * Default 'DELETE' aman untuk Shared Hosting CloudLinux CageFS / storage NFS tanpa file -shm/-wal.
 * Dapat diubah ke 'WAL' bila sudah terverifikasi disk lokal; storage.php otomatis fallback ke DELETE bila gagal.
 */
if (!defined('SQLITE_JOURNAL_MODE')) {
    define('SQLITE_JOURNAL_MODE', 'DELETE');
}

if (!defined('TKT_SUPPORTED_LANGS')) {
    define('TKT_SUPPORTED_LANGS', ['id', 'en']);
}

if (!defined('TKT_DEFAULT_LANG')) {
    define('TKT_DEFAULT_LANG', 'id');
}

if (!defined('TKT_X_DEFAULT_LANG')) {
    define('TKT_X_DEFAULT_LANG', 'en');
}

if (!defined('TKT_APP_VERSION')) {
    define('TKT_APP_VERSION', '1.0.0');
}
