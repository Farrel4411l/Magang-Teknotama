<?php
/**
 * TeknoTaxAI — Core Application Configuration (PHP 8.3-strict)
 */

declare(strict_types=1);

return [
    'app_name'         => 'TeknoTaxAI',
    'entity_name'      => 'PT Teknotama Prakarsa Mulia',
    'canonical_origin' => 'https://teknotama.com',
    'base_path'        => '/teknotaxai',
    'gtm_id'           => 'GTM-K8MSKHH7',
    'bundle_version'   => 'v2026.12',
    'last_verified_date' => '2026-12-13',
    'timezone'         => 'Asia/Jakarta',

    'routes' => [
        'home'           => ['id' => '/',                                'en' => '/en/'],
        'planner'        => ['id' => '/planner/',                        'en' => '/en/planner/'],
        'simulators'     => ['id' => '/simulators/',                     'en' => '/en/simulators/'],
        'sim_umkm'       => ['id' => '/simulators/umkm-vs-umum/',        'en' => '/en/simulators/msme-vs-general/'],
        'sim_entity'     => ['id' => '/simulators/badan-usaha/',         'en' => '/en/simulators/business-entity/'],
        'sim_deductible' => ['id' => '/simulators/deductible-checker/',  'en' => '/en/simulators/deductible-checker/'],
        'regulations'    => ['id' => '/regulasi/',                       'en' => '/en/regulations/'],
        'privacy'        => ['id' => '/privacy-disclaimer/',             'en' => '/en/privacy-disclaimer/'],
    ],

    'en_redirect_aliases' => [
        '/en/regulasi/'                   => '/en/regulations/',
        '/en/simulators/umkm-vs-umum/'    => '/en/simulators/msme-vs-general/',
        '/en/simulators/badan-usaha/'     => '/en/simulators/business-entity/',
    ],

    'security' => [
        'trust_cloudflare_proxy'    => false,
        'hmac_max_age_seconds'      => 86400,
        'simulate_min_age_seconds'  => 0,
        'chat_min_age_seconds'      => 1,
        'max_simulate_payload_bytes'=> 16384,
        'max_chat_chars'            => 1200,
        'max_llm_output_tokens'     => 1000,
    ],

    'rate_limits' => [
        'simulate_per_minute'     => 120,
        'ai_per_hour_per_ip'      => 15,
        'ai_per_day_per_ip'       => 40,
        'ai_global_daily_requests'=> 200,
        'ai_global_daily_tokens'  => 500000,
    ],

    // Kosong secara default (0% data dummy). Isi lewat config/secrets.php atau env saat siap.
    'hitl' => [
        'consultant_whatsapp' => '',
        'consultant_email'    => '',
        'wa_max_message_chars'=> 1200,
    ],

    'topic_integrity_flags' => [
        'umkm_final'        => 'verified',
        'nppn'              => 'verified',
        'pph_badan'         => 'verified',
        'director_comp'     => 'verified',
        'entity_comparison' => 'verified',
        'ppn_pkp'           => 'verified',
        'deductible'        => 'verified',
    ],
];
