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
    // Total wall-clock budget (detik) untuk seluruh rantai failover LLM (clamp 8-20s)
    'LLM_TOTAL_BUDGET_SECONDS' => '18',

    // Ordered Multi-Provider Failover (ADR-006): Tier 1 Groq -> Tier 2 Gemini -> Tier 3 OpenRouter
    'GROQ_API_KEY'             => '',
    'GROQ_MODEL'               => 'qwen/qwen3.8-27b',
    'GROQ_TIMEOUT_SECONDS'     => '11',
    'GROQ_BASE_URL'            => 'https://api.groq.com/openai/v1',
    'GROQ_JSON_MODE'           => 'true',

    'GEMINI_API_KEY'           => '',
    'GEMINI_MODEL'             => 'gemini-3.5-flash',
    'GEMINI_BASE_URL'          => 'https://generativelanguage.googleapis.com/v1beta/openai',
    'GEMINI_JSON_MODE'         => 'true',

    'OPENROUTER_API_KEY'       => '',
    'OPENROUTER_MODEL'         => 'openrouter/free',
    'OPENROUTER_BASE_URL'      => 'https://openrouter.ai/api/v1',
    'OPENROUTER_JSON_MODE'     => 'false',

    // Tier 0 Opsional — Kompatibilitas balik single-provider v1.0.0 (kosongkan bila pakai 3-provider di atas)
    'LLM_BASE_URL'             => '',
    'LLM_API_KEY'              => '',
    'LLM_MODEL'                => '',
    'LLM_TIMEOUT_SECONDS'      => '12',

    'SUPABASE_URL'             => '',
    'SUPABASE_SERVICE_KEY'     => '',
    'TURNSTILE_SITE_KEY'       => '',
    'TURNSTILE_SECRET_KEY'     => '',
    'TRUST_CLOUDFLARE_PROXY'   => 'false',
    'HITL_WEBHOOK_URL'         => '',
    'CONSULTANT_WHATSAPP'      => '',
    'CONSULTANT_EMAIL'         => '',
];
