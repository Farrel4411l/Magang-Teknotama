<?php
/**
 * TeknoTaxAI — Modul 1: PPh Final UMKM 0,5% (PP 55/2022 jo. PP 20/2026) vs Tarif Umum (PHP 8.3-strict)
 */

declare(strict_types=1);

namespace TeknoTaxAI\Engine;

final class UmkmVsGeneralCalculator
{
    /** @var array<string, mixed> */
    private array $rates;
    private CorporateTaxCalculator $corporateTax;
    private NppnCalculator $nppn;

    /**
     * @param array<string, mixed> $rates
     */
    public function __construct(array $rates)
    {
        $this->rates = $rates;
        $this->corporateTax = new CorporateTaxCalculator($rates);
        $this->nppn = new NppnCalculator($rates);
    }

    /**
     * Evaluasi kelayakan skema PPh Final 0,5% berdasarkan PP 55/2022 jo. PP Nomor 20 Tahun 2026 (berlaku 22 Apr 2026).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function evaluateEligibility(array $input): array
    {
        $umkm = $this->rates['umkm_final'];
        $entityType = strtolower(trim((string) ($input['entity_type'] ?? 'op')));
        $allowedEntities = ['op', 'cv', 'firma', 'pt_perorangan', 'pt', 'koperasi', 'bumdes'];
        if (!in_array($entityType, $allowedEntities, true)) {
            $entityType = 'op';
        }

        $currentOmzet = max(0.0, (float) ($input['omzet'] ?? 0.0));
        $priorYearOmzet = array_key_exists('prior_year_omzet', $input) && $input['prior_year_omzet'] !== null && $input['prior_year_omzet'] !== ''
            ? max(0.0, (float) $input['prior_year_omzet'])
            : $currentOmzet;
        $combinedOtherOmzet = max(0.0, (float) ($input['combined_other_omzet'] ?? 0.0));
        $isFreeProfession = (bool) ($input['is_free_profession'] ?? false);
        $optedOut = (bool) ($input['opted_out_to_general'] ?? false);
        $registeredDate = trim((string) ($input['registered_date'] ?? '2026-06-01'));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $registeredDate) !== 1) {
            $registeredDate = '2026-06-01';
        }
        $yearsUsed = max(0, (int) ($input['years_used'] ?? 0));
        $asOfDate = trim((string) ($input['as_of_date'] ?? $this->rates['last_verified_date'] ?? '2026-12-13'));

        $pp20Effective = (string) $umkm['pp20_2026_effective_date'];
        $threshold = (float) $umkm['omzet_threshold'];
        $postPp20Active = ($asOfDate >= $pp20Effective);
        $warnings = [];
        $cited = ['PP-55-2022-JO-PP-20-2026-UMKM', 'UU-7-2021-PPH-OP'];

        if ($optedOut) {
            return [
                'eligible'             => false,
                'reason_code'          => 'opted_out_irreversible',
                'entity_type'          => $entityType,
                'has_time_limit'       => false,
                'remaining_years'      => 0,
                'is_legacy_transition' => false,
                'exempt_threshold'     => 0,
                'aggregated_omzet'     => $priorYearOmzet + $combinedOtherOmzet,
                'warnings'             => ['opted_out_irreversible_ps57_4'],
                'cited_regulations'    => $cited,
            ];
        }

        // 1. Pengecualian pekerjaan bebas & jasa keahlian sejenis (Pasal 56(3)-(4) & Pasal 57(2)b PP 20/2026)
        if ($isFreeProfession && in_array($entityType, ['op', 'pt_perorangan'], true)) {
            $reason = $entityType === 'op' ? 'op_free_profession_excluded' : 'pt_perorangan_free_profession_excluded';
            return [
                'eligible'             => false,
                'reason_code'          => $reason,
                'entity_type'          => $entityType,
                'has_time_limit'       => false,
                'remaining_years'      => 0,
                'is_legacy_transition' => false,
                'exempt_threshold'     => 0,
                'aggregated_omzet'     => $priorYearOmzet + $combinedOtherOmzet,
                'warnings'             => [$reason],
                'cited_regulations'    => $cited,
            ];
        }

        // 2. Uji ambang omzet Rp4,8 Miliar (+ agregasi pasangan & PT Perorangan sesuai Pasal 57(2)e & Pasal 58)
        $aggregateApplies = in_array($entityType, ['op', 'pt_perorangan'], true);
        $aggregatedOmzet = $aggregateApplies ? ($priorYearOmzet + $combinedOtherOmzet) : $priorYearOmzet;

        if ($aggregatedOmzet > $threshold) {
            $reason = ($aggregateApplies && $combinedOtherOmzet > 0.0)
                ? 'aggregated_omzet_exceeds_4_8b'
                : 'omzet_exceeds_4_8b';
            return [
                'eligible'             => false,
                'reason_code'          => $reason,
                'entity_type'          => $entityType,
                'has_time_limit'       => false,
                'remaining_years'      => 0,
                'is_legacy_transition' => false,
                'exempt_threshold'     => 0,
                'aggregated_omzet'     => $aggregatedOmzet,
                'warnings'             => [$reason],
                'cited_regulations'    => $cited,
            ];
        }

        if ($currentOmzet > $threshold && $aggregatedOmzet <= $threshold) {
            $warnings[] = 'mid_year_exceeds_4_8b_next_year_general';
        }

        // 3. Evaluasi subjek & jangka waktu pasca PP 20/2026 (Pasal 57, penghapusan Pasal 59, & Pasal II)
        if ($postPp20Active) {
            if ($entityType === 'op') {
                return [
                    'eligible'             => true,
                    'reason_code'          => 'eligible_op_unlimited',
                    'entity_type'          => $entityType,
                    'has_time_limit'       => false,
                    'remaining_years'      => null,
                    'is_legacy_transition' => false,
                    'exempt_threshold'     => (int) $umkm['op_exempt_threshold'],
                    'aggregated_omzet'     => $aggregatedOmzet,
                    'warnings'             => $warnings,
                    'cited_regulations'    => $cited,
                ];
            }

            if ($entityType === 'pt_perorangan') {
                return [
                    'eligible'             => true,
                    'reason_code'          => 'eligible_pt_perorangan_unlimited',
                    'entity_type'          => $entityType,
                    'has_time_limit'       => false,
                    'remaining_years'      => null,
                    'is_legacy_transition' => false,
                    'exempt_threshold'     => 0,
                    'aggregated_omzet'     => $aggregatedOmzet,
                    'warnings'             => $warnings,
                    'cited_regulations'    => $cited,
                ];
            }

            if ($entityType === 'koperasi') {
                $maxYears = (int) $umkm['koperasi_max_years'];
                if ($yearsUsed >= $maxYears) {
                    return [
                        'eligible'             => false,
                        'reason_code'          => 'koperasi_4yr_expired',
                        'entity_type'          => $entityType,
                        'has_time_limit'       => true,
                        'remaining_years'      => 0,
                        'is_legacy_transition' => false,
                        'exempt_threshold'     => 0,
                        'aggregated_omzet'     => $aggregatedOmzet,
                        'warnings'             => ['koperasi_4yr_expired'],
                        'cited_regulations'    => $cited,
                    ];
                }
                return [
                    'eligible'             => true,
                    'reason_code'          => 'eligible_koperasi_4yr',
                    'entity_type'          => $entityType,
                    'has_time_limit'       => true,
                    'remaining_years'      => $maxYears - $yearsUsed,
                    'is_legacy_transition' => false,
                    'exempt_threshold'     => 0,
                    'aggregated_omzet'     => $aggregatedOmzet,
                    'warnings'             => $warnings,
                    'cited_regulations'    => $cited,
                ];
            }

            // CV, Firma, PT Biasa, BUMDes
            if ($registeredDate >= $pp20Effective) {
                return [
                    'eligible'             => false,
                    'reason_code'          => 'entity_excluded_under_pp20_2026',
                    'entity_type'          => $entityType,
                    'has_time_limit'       => false,
                    'remaining_years'      => 0,
                    'is_legacy_transition' => false,
                    'exempt_threshold'     => 0,
                    'aggregated_omzet'     => $aggregatedOmzet,
                    'warnings'             => ['entity_excluded_under_pp20_2026'],
                    'cited_regulations'    => $cited,
                ];
            }

            // Ketentuan Peralihan Pasal II angka 1 huruf e PP 20/2026
            $legacyMax = (int) ($umkm['legacy_max_years_pp55'][$entityType] ?? 3);
            if ($yearsUsed >= $legacyMax) {
                return [
                    'eligible'             => false,
                    'reason_code'          => 'legacy_transition_expired',
                    'entity_type'          => $entityType,
                    'has_time_limit'       => true,
                    'remaining_years'      => 0,
                    'is_legacy_transition' => true,
                    'exempt_threshold'     => 0,
                    'aggregated_omzet'     => $aggregatedOmzet,
                    'warnings'             => ['legacy_transition_expired'],
                    'cited_regulations'    => $cited,
                ];
            }

            $warnings[] = 'legacy_transition_active_pp20_2026';
            return [
                'eligible'             => true,
                'reason_code'          => 'eligible_legacy_transition',
                'entity_type'          => $entityType,
                'has_time_limit'       => true,
                'remaining_years'      => $legacyMax - $yearsUsed,
                'is_legacy_transition' => true,
                'exempt_threshold'     => 0,
                'aggregated_omzet'     => $aggregatedOmzet,
                'warnings'             => $warnings,
                'cited_regulations'    => $cited,
            ];
        }

        // Pra-PP 20/2026 (skenario historis sebelum 22 Apr 2026)
        $legacyMax = (int) ($umkm['legacy_max_years_pp55'][$entityType] ?? 4);
        $eligible = ($yearsUsed < $legacyMax);
        return [
            'eligible'             => $eligible,
            'reason_code'          => $eligible ? 'eligible_pp55_2022' : 'pp55_timer_expired',
            'entity_type'          => $entityType,
            'has_time_limit'       => true,
            'remaining_years'      => max(0, $legacyMax - $yearsUsed),
            'is_legacy_transition' => false,
            'exempt_threshold'     => $entityType === 'op' ? (int) $umkm['op_exempt_threshold'] : 0,
            'aggregated_omzet'     => $aggregatedOmzet,
            'warnings'             => $warnings,
            'cited_regulations'    => $cited,
        ];
    }

    /**
     * Simulasi perbandingan PPh Final UMKM 0,5% vs Tarif Umum (Pembukuan Ps. 17/31E & NPPN untuk OP).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function calculate(array $input): array
    {
        $eligibility = $this->evaluateEligibility($input);
        $entityType = (string) $eligibility['entity_type'];
        $omzet = max(0.0, (float) ($input['omzet'] ?? 0.0));
        $profit = max(0.0, (float) ($input['profit'] ?? ($input['fiscal_profit'] ?? 0.0)));
        $ptkpStatus = (string) ($input['ptkp_status'] ?? 'TK/0');
        $wifeCombined = (bool) ($input['wife_business_combined'] ?? false);

        $umkmRate = (float) $this->rates['umkm_final']['rate'];
        $exempt = (int) $eligibility['exempt_threshold'];

        $umkmTaxableOmzet = max(0.0, $omzet - $exempt);
        $umkmTax = $eligibility['eligible'] ? (int) round($umkmTaxableOmzet * $umkmRate) : null;

        $cited = $eligibility['cited_regulations'];

        if ($entityType === 'op') {
            $ptkp = TaxMath::resolvePtkp($ptkpStatus, $wifeCombined, $this->rates);
            $bkPhkp = TaxMath::floorToThousands(max(0.0, $profit - $ptkp['amount']));
            $bookkeeping = TaxMath::computeProgressiveOpTax($bkPhkp, $this->rates['pph_op_brackets']);
            $nppnRes = $this->nppn->calculate([
                'omzet'                  => $omzet,
                'klu_code'               => $input['klu_code'] ?? '62010',
                'region_zone'            => $input['region_zone'] ?? 'top10_capitals',
                'custom_nppn_pct'        => $input['custom_nppn_pct'] ?? null,
                'ptkp_status'            => $ptkpStatus,
                'wife_business_combined' => $wifeCombined,
                'actual_profit'          => $profit,
            ]);
            $generalTax = $bookkeeping['total_tax'];
            $generalDetail = [
                'regime'             => 'op_bookkeeping_ps17',
                'ptkp'               => $ptkp,
                'phkp'               => $bookkeeping['phkp'],
                'total_tax'          => $bookkeeping['total_tax'],
                'effective_rate_pct' => TaxMath::effectiveRatePct($bookkeeping['total_tax'], $omzet),
                'nppn'               => $nppnRes,
            ];
            $cited = array_values(array_unique(array_merge($cited, ['PMK-101-2016'], $nppnRes['cited_regulations'])));
        } else {
            $corpRes = $this->corporateTax->calculate($omzet, $profit);
            $generalTax = $corpRes['total_tax'];
            $generalDetail = [
                'regime'             => 'corporate_ps17_31e',
                'phkp'               => $corpRes['phkp'],
                'zone'               => $corpRes['zone'],
                'facility_phkp'      => $corpRes['facility_phkp'],
                'non_facility_phkp'  => $corpRes['non_facility_phkp'],
                'total_tax'          => $corpRes['total_tax'],
                'effective_rate_pct' => $corpRes['effective_rate_on_omzet_pct'],
            ];
            $cited = array_values(array_unique(array_merge($cited, $corpRes['cited_regulations'])));
        }

        $options = ['general_bookkeeping' => $generalTax];
        if ($umkmTax !== null) {
            $options['umkm_final_0_5'] = $umkmTax;
        }
        if ($entityType === 'op' && isset($generalDetail['nppn']['eligible']) && $generalDetail['nppn']['eligible'] === true) {
            $options['op_nppn'] = (int) $generalDetail['nppn']['total_tax'];
        }

        asort($options, SORT_NUMERIC);
        $bestRegime = (string) array_key_first($options);
        $bestTax = (int) reset($options);
        $savingsVsGeneral = max(0, $generalTax - $bestTax);

        return [
            'entity_type'              => $entityType,
            'omzet'                    => $omzet,
            'profit'                   => $profit,
            'eligibility'              => $eligibility,
            'umkm_final'               => [
                'eligible'           => $eligibility['eligible'],
                'taxable_omzet'      => $eligibility['eligible'] ? $umkmTaxableOmzet : 0.0,
                'exempt_amount'      => $exempt,
                'total_tax'          => $umkmTax,
                'effective_rate_pct' => $umkmTax !== null ? TaxMath::effectiveRatePct($umkmTax, $omzet) : null,
            ],
            'general_regime'           => $generalDetail,
            'best_legal_regime'        => $bestRegime,
            'best_legal_tax'           => $bestTax,
            'estimated_savings_vs_general' => $savingsVsGeneral,
            'warnings'                 => $eligibility['warnings'],
            'cited_regulations'        => $cited,
        ];
    }
}
