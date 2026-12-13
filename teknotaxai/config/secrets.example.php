<?php
/**
 * TeknoTaxAI — Production Secrets Template (PHP 8.3-strict)
 *
 * Salin file ini menjadi `config/secrets.php` di server produksi
 * (`/public_html/teknotaxai/config/secrets.php`).
 * DILARANG keras mem-commit `config/secrets.php` ke Git.
 */

declare(strict_types=1);

return [
    'LLM_BASE_URL'           => '',
    'LLM_API_KEY'            => '',
    'LLM_MODEL'              => '',
    'LLM_TIMEOUT_SECONDS'    => '12',
    'SUPABASE_URL'           => '',
    'SUPABASE_SERVICE_KEY'   => '',
    'TURNSTILE_SITE_KEY'     => '',
    'TURNSTILE_SECRET_KEY'   => '',
    'TRUST_CLOUDFLARE_PROXY' => 'false',
    'HITL_WEBHOOK_URL'       => '',
    'CONSULTANT_WHATSAPP'    => '',
    'CONSULTANT_EMAIL'       => '',
];
