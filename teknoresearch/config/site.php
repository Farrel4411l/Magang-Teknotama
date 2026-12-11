<?php
/**
 * TeknoResearch — Global Configuration (PHP 8.3-strict)
 *
 * Satu-satunya sumber konstanta global untuk situs publik, SEO Google Scholar,
 * batas upload Research Publishing Studio, dan identitas grup perusahaan.
 */

declare(strict_types=1);

if (!defined('TR_ROOT')) {
    define('TR_ROOT', dirname(__DIR__));
}

if (!defined('TR_CANONICAL_ORIGIN')) {
    define('TR_CANONICAL_ORIGIN', 'https://teknotama.com');
}

if (!defined('TR_BASE_PATH')) {
    define('TR_BASE_PATH', '/teknoresearch');
}

if (!defined('TR_SITE_NAME')) {
    define('TR_SITE_NAME', 'TeknoResearch');
}

if (!defined('TR_ORG_NAME')) {
    define('TR_ORG_NAME', 'PT Teknotama Prakarsa Mulia');
}

if (!defined('TR_ORG_ID')) {
    define('TR_ORG_ID', 'https://teknotama.com/#organization');
}

if (!defined('TR_PARENT_URL')) {
    define('TR_PARENT_URL', 'https://teknotama.com/');
}

if (!defined('TR_CONTACT_EMAIL')) {
    define('TR_CONTACT_EMAIL', 'research@teknotama.com');
}

/**
 * Container Google Tag Manager publik perusahaan.
 * DILARANG keras menggunakan GTM-NK99NBN3 (khusus portal internal /marketing/).
 */
if (!defined('TR_GTM_ID')) {
    define('TR_GTM_ID', 'GTM-K8MSKHH7');
}

if (!defined('TR_SUPPORTED_LANGS')) {
    define('TR_SUPPORTED_LANGS', ['id', 'en']);
}

if (!defined('TR_DEFAULT_LANG')) {
    define('TR_DEFAULT_LANG', 'id');
}

if (!defined('TR_X_DEFAULT_LANG')) {
    define('TR_X_DEFAULT_LANG', 'en');
}

if (!defined('TR_PAPERS_PER_PAGE')) {
    define('TR_PAPERS_PER_PAGE', 9);
}

if (!defined('TR_MAX_PDF_BYTES')) {
    define('TR_MAX_PDF_BYTES', 25 * 1024 * 1024); // 25 MB
}

if (!defined('TR_MAX_IMAGE_BYTES')) {
    define('TR_MAX_IMAGE_BYTES', 2 * 1024 * 1024); // 2 MB
}

if (!defined('TR_SESSION_LIFETIME')) {
    define('TR_SESSION_LIFETIME', 28800); // 8 jam sliding session lifetime
}

if (!defined('TR_APP_VERSION')) {
    define('TR_APP_VERSION', '1.0.0');
}

if (!defined('TR_DOC_TYPES')) {
    define('TR_DOC_TYPES', [
        'academic-paper' => [
            'id' => 'Makalah Akademik',
            'en' => 'Academic Paper',
            'short' => 'Paper',
        ],
        'technical-whitepaper' => [
            'id' => 'Whitepaper Teknis',
            'en' => 'Technical Whitepaper',
            'short' => 'Whitepaper',
        ],
        'preprint' => [
            'id' => 'Pracetak (Preprint)',
            'en' => 'Preprint',
            'short' => 'Preprint',
        ],
        'engineering-benchmark' => [
            'id' => 'Benchmark Rekayasa',
            'en' => 'Engineering Benchmark',
            'short' => 'Benchmark',
        ],
    ]);
}
