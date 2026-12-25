<?php
/**
 * TeknoTools — Global Configuration (PHP 8.3-strict)
 *
 * Seluruh konstanta utama sistem, GA4 terpisah, monetisasi AdSense,
 * serta kuota freemium & kredit awal.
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
 * Google Tag Manager publik perusahaan (tetap dipertahankan sesuai AGENTS.md).
 * DILARANG keras menggunakan container GTM-NK99NBN3 milik sub-portal internal /marketing/.
 */
if (!defined('TKT_GTM_ID')) {
    define('TKT_GTM_ID', 'GTM-K8MSKHH7');
}

/**
 * Properti Google Analytics 4 terpisah khusus TeknoTools (Account 417137224, Property 571573158, IDR, GMT+7).
 */
if (!defined('TKT_GA4_ID')) {
    define('TKT_GA4_ID', 'G-BLDXETL0LY');
}

/**
 * Kontrol slot iklan terpusat (AdSense-Ready, publisher utama PT Teknotama).
 * Saat true: skrip AdSense dimuat hanya pada halaman publik non-noindex, bukan auth/pricing/POS,
 * dan bukan untuk member Pro aktif (Ad-Free).
 * Selama nilai TKT_AD_SLOTS masih kosong (''), tidak ada kotak placeholder kosong yang dirender.
 */
if (!defined('ADS_ENABLED')) {
    define('ADS_ENABLED', true);
}

if (!defined('TKT_ADSENSE_CLIENT')) {
    define('TKT_ADSENSE_CLIENT', 'ca-pub-3146007647541379');
}

if (!defined('TKT_AD_SLOTS')) {
    define('TKT_AD_SLOTS', [
        'hub_mid'       => '',
        'after_result'  => '',
        'editorial'     => '',
        'desktop_left'  => '',
        'desktop_right' => '',
    ]);
}

/**
 * Kuota Freemium & Kredit Sambutan (Fase B — Server-Authoritative).
 */
if (!defined('TKT_AI_GUEST_FREE_LIMIT')) {
    define('TKT_AI_GUEST_FREE_LIMIT', 2);
}

if (!defined('TKT_WELCOME_CREDITS')) {
    define('TKT_WELCOME_CREDITS', 3);
}

if (!defined('TKT_AI_AUDIT_COST')) {
    define('TKT_AI_AUDIT_COST', 1);
}

/**
 * Mode jurnal SQLite3.
 * Default 'DELETE' aman untuk Shared Hosting CloudLinux CageFS / storage NFS tanpa file -shm/-wal.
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
    define('TKT_APP_VERSION', '1.14.0');
}
