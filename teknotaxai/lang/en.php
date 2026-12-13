<?php
/**
 * TeknoTaxAI — English Dictionary (EN) with Preserved Indonesian Statutory Terms — PHP 8.3-strict
 */

declare(strict_types=1);

return [
    'site_tagline'              => 'Legal Indonesian Tax Simulation & Planning Assistant for Businesses',
    'brand_by'                  => 'by PT Teknotama Prakarsa Mulia',
    'nav_home'                  => 'Home',
    'nav_simulators'            => 'Tax Simulators',
    'nav_sim_hub'               => 'All Simulators (Free)',
    'nav_sim_umkm'              => '0.5% MSME Final Tax vs General & NPPN',
    'nav_sim_entity'            => 'Business Entity Comparison (OP/CV/PT)',
    'nav_sim_deductible'        => 'VAT/PKP & Deductible Expense Checker',
    'nav_planner'               => 'AI Planner',
    'nav_planner_badge'         => 'Phase 3',
    'nav_regulations'           => 'Regulations',
    'nav_privacy'               => 'Privacy & Legal',
    'nav_back_teknotama'        => 'Teknotama.com',
    'nav_open_menu'             => 'Open navigation menu',
    'nav_close_menu'            => 'Close navigation menu',

    'badge_bundle'              => 'Statutory Bundle {version}',
    'badge_verified_on'         => 'Verified {date}',
    'badge_zero_pii'            => 'UU PDP Privacy · 0% Financial Data Stored',
    'badge_deterministic'       => '100% Deterministic PHP 8.3 Engine',

    // Landing Page
    'home_eyebrow'              => 'Indonesian Legal Tax Planning · PP 20/2026 & Tax Harmonization Law',
    'home_h1'                   => 'Legal Tax Simulation & Planning for Indonesian Businesses',
    'home_subtitle'             => 'Simulate 0.5% MSME Final Tax (PPh Final UMKM), Net Income Norms (NPPN), Article 31E corporate tax relief, OP vs CV vs Single-Member PT vs Standard PT, and PKP/VAT thresholds deterministically with verified statutory citations.',
    'home_cta_primary'          => 'Run MSME vs General Simulator',
    'home_cta_secondary'        => 'Compare Business Entities',
    'home_cta_regulations'      => 'Browse Statutory Corpus',

    'home_pillar_1_title'       => 'Deterministic Engine (Zero Math Hallucination)',
    'home_pillar_1_desc'        => 'Every Article 17 progressive bracket, Article 31E proportion, 20 verified PER-17/PJ/2015 KLU norm rates, and annual PPh 21 reconciliation runs in tested PHP—never guessed by an LLM.',
    'home_pillar_2_title'       => 'Current Positive Law (PP 20/2026)',
    'home_pillar_2_desc'        => 'Aligned with Government Regulation PP No. 20/2026 (effective 22 Apr 2026), PMK 164/2023 jo. PMK 81/2024 Coretax PKP rules, and PMK 131/2024 12% VAT (11/12 alternate tax base).',
    'home_pillar_3_title'       => 'UU PDP Privacy & 100% Legal Guardrails',
    'home_pillar_3_desc'        => 'Ephemeral calculations with zero raw user financial storage on the server. Built strictly for lawful tax planning—rejecting tax evasion schemes.',

    'home_sim_section_title'    => 'Three Free Deterministic Business Tax Simulators',
    'home_sim_section_sub'      => 'Instant zero-login Indonesian tax calculators backed by verified rules ({version}) with clean non-PII PDF print & summary copy.',
    'home_pp20_title'           => 'Critical 2026 Indonesian Tax Law Updates',
    'home_pp20_sub'             => 'Make sure your corporate or founder tax plan is not relying on revoked statutes.',

    // Simulators Hub
    'sim_hub_h1'                => 'Indonesian Business Tax Simulators (Deterministic)',
    'sim_hub_sub'               => 'Choose the calculator matching your business question. Every output is computed by our deterministic engine (Statutory Bundle {version}) with live statutory citations.',
    'sim_open_tool'             => 'Launch Simulator',

    'sim_card_umkm_title'       => '0.5% MSME Final Tax vs General Regime & NPPN',
    'sim_card_umkm_desc'        => 'Check PP 55/2022 jo. PP 20/2026 eligibility (including Art. 58 spouse/PT Perorangan revenue aggregation & legacy CV/PT transition), vs Art. 17/31E bookkeeping and 20-KLU NPPN.',
    'sim_card_entity_title'     => 'Business Entity Comparison & Salary vs Dividend Optimizer',
    'sim_card_entity_desc'      => 'Compare total tax burden across Sole Proprietor (OP), CV (tax-exempt Prive Art. 4(3)i), PT Perorangan (Rp15B cap PP 7/2021), and Standard PT—plus constrained Director Salary vs EAT Dividend optimization.',
    'sim_card_deductible_title' => 'PKP/VAT Threshold & Deductible Expense Checker',
    'sim_card_deductible_desc'  => 'Evaluate the Rp4.8B Taxable Entrepreneur (PKP) threshold (PMK 164/2023 fiscal year-end deadline), 11% vs 12% VAT (PMK 131/2024), and 18 fiscal correction expense items (Art. 6 & 9, PMK 66/2023, PP 20/2026 Art. 20A).',

    // Common Simulator Controls & Labels
    'btn_calculate'             => 'Run Simulation',
    'btn_print_pdf'             => 'Print / Save PDF',
    'btn_copy_summary'          => 'Copy Summary',
    'btn_copied'                => 'Summary Copied!',
    'btn_find_optimal'          => 'Find Optimal Split Automatically',
    'status_calculating'        => 'Calculating via deterministic PHP engine...',
    'status_ready'              => 'Up-to-date deterministic result',
    'status_error_generic'      => 'Unable to complete the simulation right now. Please try again or refresh the page.',
    'status_csrf_refreshed'     => 'Security token refreshed automatically.',
    'label_cited_regs'          => 'Statutory Basis for This Scenario',
    'label_official_source'     => 'Official JDIH Source',
    'label_print_header_title'  => 'Legal Indonesian Tax Simulation Summary (Non-PII)',
    'label_print_generated'     => 'Generated on',
    'label_print_disclaimer'    => 'This document is an educational simulation generated from TeknoTaxAI statutory rules and does NOT constitute binding legal advice or replace a licensed Indonesian Tax Consultant (Konsultan Pajak BKP).',

    // Simulator 1: MSME vs General & NPPN
    'umkm_h1'                   => '0.5% MSME Final Tax (PPh Final UMKM) vs General & NPPN',
    'umkm_sub'                  => 'Evaluate PP 55/2022 jo. PP No. 20/2026 (effective 22 Apr 2026) eligibility against Article 17 / Article 31E bookkeeping and Net Income Calculation Norms (NPPN).',
    'umkm_klu_note'             => 'KLU Code Note: The 20 preset KLU codes follow Annex I of PER-17/PJ/2015 (KBLI 2009 classification). If your taxpayer registration uses a newer Coretax / KBLI 2020 5-digit code, select the closest business activity or enter a custom NPPN percentage below.',

    // Simulator 2: Business Entity
    'entity_h1'                 => 'Business Entity Tax Comparison: OP vs CV vs PT Perorangan vs PT',
    'entity_sub'                => 'Compare combined entity + owner extraction taxes (director salary PPh 21, CV prive, and EAT dividends) and optimize legal compensation splits.',
    'entity_wife_note'          => 'Leave unchecked if your spouse only earns employment income from a single employer (already taxed finally under husband SPT).',
    'entity_living_cash_help'   => 'Mandatory lower bound so the optimizer never suggests an unrealistic Rp0 director salary when reinvested dividends are locked for 3 years.',

    // Simulator 3: Deductible & PKP
    'deductible_h1'             => 'PKP/VAT Obligation & Deductible vs Non-Deductible Checker',
    'deductible_sub'            => 'Check the Rp4.8B PKP threshold (PMK 164/2023 & PMK 131/2024) and review 18 corporate expense items for fiscal corrections (Income Tax Law Art. 6 & 9, PMK 66/2023, PP 20/2026 Art. 20A).',

    // Regulations Page
    'reg_h1'                    => 'Curated Indonesian Tax Regulation Hub',
    'reg_sub'                   => 'The verified positive-law statutes powering every TeknoTaxAI calculator. Each entry links directly to official Indonesian government repositories (JDIH BPK RI).',
    'reg_search_placeholder'    => 'Search article, statute number, or plain keywords (e.g., PP 20/2026, dividend, VAT, CV, PP 23/2018)...',
    'reg_filter_all'            => 'All Categories',
    'reg_revoked_banner_title'  => 'Revoked / Superseded Regulation Notice (Lex Posterior)',
    'reg_se_note'               => 'Hierarchy Note: Director General of Taxes Circular Letters (SE) serve as internal administrative guidance below UU, PP, PMK, and PER in Indonesia\'s statutory hierarchy.',

    // Privacy & Disclaimer Page
    'privacy_h1'                => 'Privacy Policy (UU PDP) & Legal Disclaimer',
    'privacy_sub'               => 'Our commitment to Indonesia\'s Personal Data Protection Law (UU No. 27/2022), scope limitations of AI/deterministic tax simulations, and instant browser session wipe controls.',
    'privacy_clear_btn'         => 'Clear Browser Session Data Now',
    'privacy_clear_done'        => 'All temporary TeknoTaxAI browser session data (sessionStorage, prefixed localStorage, and /teknotaxai/ cookies) has been cleared.',

    // Planner 3-Panel Workspace (Phase 3)
    'planner_h1'                => '3-Panel Legal Tax Planning Workspace',
    'planner_sub'               => 'Combine structured financial intake (Panel 1), deterministic tax scenario modeling (Panel 2), and citation-grounded assistant with PII masking (Panel 3).',
    'planner_hitl_cta'          => 'Validate This Scenario with a Certified Tax Consultant',

    // 404 Page
    'err404_h1'                 => 'Page Not Found (404)',
    'err404_sub'                => 'The page you requested does not exist on TeknoTaxAI or has moved to a new canonical URL.',
    'err404_cta'                => 'Return to TeknoTaxAI Home',

    // Footer Disclaimer
    'footer_disclaimer_title'   => 'Educational Disclaimer & Limitation of Liability',
    'footer_disclaimer_body'    => 'TeknoTaxAI is a deterministic legal tax simulation and educational planning assistant built by PT Teknotama Prakarsa Mulia. All calculations are indicative estimates to aid business decision-making and do NOT constitute binding legal advice, formal tax opinions, or a substitute for a licensed Indonesian Tax Consultant (Konsultan Pajak Bersertifikat / BKP).',
    'footer_copyright'          => '© {year} PT Teknotama Prakarsa Mulia · TeknoTaxAI Public Portal',
];
