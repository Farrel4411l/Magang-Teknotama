<?php
/**
 * TeknoTaxAI — Modul 5: Komparasi Badan Usaha End-to-End (OP vs CV vs PT Perorangan vs PT Biasa, PHP 8.3-strict)
 */

declare(strict_types=1);

namespace TeknoTaxAI\Engine;

final class EntityComparisonCalculator
{
    /** @var array<string, mixed> */
    private array $rates;
    private UmkmVsGeneralCalculator $umkmCalc;
    private CorporateTaxCalculator $corpCalc;
    private DirectorCompensationCalculator $directorCalc;

    /**
     * @param array<string, mixed> $rates
     */
    public function __construct(array $rates)
    {
        $this->rates = $rates;
        $this->umkmCalc = new UmkmVsGeneralCalculator($rates);
        $this->corpCalc = new CorporateTaxCalculator($rates);
        $this->directorCalc = new DirectorCompensationCalculator($rates);
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $precomputedOp Optional OP result from UmkmVsGeneralCalculator to avoid recomputation
     * @return array<string, mixed>
     */
    public function compare(array $input, ?array $precomputedOp = null): array
    {
        $omzet = max(0.0, (float) ($input['omzet'] ?? 0.0));
        $operatingProfit = max(0.0, (float) ($input['operating_profit'] ?? ($input['profit'] ?? 0.0)));
        $ptkpStatus = (string) ($input['ptkp_status'] ?? 'TK/0');
        $wifeCombined = (bool) ($input['wife_business_combined'] ?? false);
        $isFreeProfession = (bool) ($input['is_free_profession'] ?? false);
        $registeredDate = (string) ($input['registered_date'] ?? '2026-06-01');
        $yearsUsed = max(0, (int) ($input['years_used'] ?? 0));
        $combinedOtherOmzet = max(0.0, (float) ($input['combined_other_omzet'] ?? 0.0));
        $dividendReinvested = (bool) ($input['dividend_reinvested'] ?? false);
        $minMonthlyLiving = max(0.0, (float) ($input['min_monthly_living_cash'] ?? 0.0));
        $annualDirectorSalary = isset($input['annual_director_salary']) && $input['annual_director_salary'] !== '' && $input['annual_director_salary'] !== null
            ? max(0.0, (float) $input['annual_director_salary'])
            : min($operatingProfit, max($minMonthlyLiving * 12.0, 120000000.0));

        // 1. Orang Pribadi (OP) — reuse precomputed scenario when identical inputs match
        if (
            is_array($precomputedOp)
            && empty($input['opted_out_to_general'])
            && ($precomputedOp['entity_type'] ?? '') === 'op'
            && isset(
                $precomputedOp['best_legal_regime'],
                $precomputedOp['best_legal_tax'],
                $precomputedOp['eligibility'],
                $precomputedOp['warnings'],
                $precomputedOp['cited_regulations']
            )
            && abs((float) ($precomputedOp['omzet'] ?? -1.0) - $omzet) < 0.01
            && abs((float) ($precomputedOp['profit'] ?? -1.0) - $operatingProfit) < 0.01
        ) {
            $opRes = $precomputedOp;
        } else {
            $opRes = $this->umkmCalc->calculate([
                'entity_type'            => 'op',
                'omzet'                  => $omzet,
                'profit'                 => $operatingProfit,
                'prior_year_omzet'       => $input['prior_year_omzet'] ?? $omzet,
                'combined_other_omzet'   => $combinedOtherOmzet,
                'is_free_profession'     => $isFreeProfession,
                'registered_date'        => $registeredDate,
                'years_used'             => $yearsUsed,
                'ptkp_status'            => $ptkpStatus,
                'wife_business_combined' => $wifeCombined,
                'klu_code'               => $input['klu_code'] ?? '62010',
                'region_zone'            => $input['region_zone'] ?? 'top10_capitals',
                'custom_nppn_pct'        => $input['custom_nppn_pct'] ?? null,
            ]);
        }

        $opCard = [
            'entity_type'          => 'op',
            'eligible_entity_scale'=> true,
            'best_regime'          => $opRes['best_legal_regime'],
            'entity_tax'           => (int) $opRes['best_legal_tax'],
            'owner_extraction_tax' => 0,
            'total_combined_tax'   => (int) $opRes['best_legal_tax'],
            'effective_on_omzet_pct'  => TaxMath::effectiveRatePct((int) $opRes['best_legal_tax'], $omzet),
            'effective_on_profit_pct' => TaxMath::effectiveRatePct((int) $opRes['best_legal_tax'], $operatingProfit),
            'net_cash_to_owner'    => max(0, (int) round($operatingProfit) - (int) $opRes['best_legal_tax']),
            'umkm_eligible'        => (bool) $opRes['eligibility']['eligible'],
            'warnings'             => $opRes['warnings'],
            'detail'               => $opRes,
        ];

        // 2. CV (Persekutuan Komanditer): gaji sekutu non-deductible Ps. 9(1)j, prive 0% bebas kunci investasi Ps. 4(3)i
        $cvElig = $this->umkmCalc->evaluateEligibility([
            'entity_type'      => 'cv',
            'omzet'            => $omzet,
            'prior_year_omzet' => $input['prior_year_omzet'] ?? $omzet,
            'registered_date'  => $registeredDate,
            'years_used'       => $yearsUsed,
        ]);
        $cvGeneral = $this->corpCalc->calculate($omzet, $operatingProfit);
        $cvUmkmTax = $cvElig['eligible'] ? (int) round($omzet * (float) $this->rates['umkm_final']['rate']) : null;
        $cvUseUmkm = ($cvUmkmTax !== null && $cvUmkmTax < $cvGeneral['total_tax']);
        $cvBestTax = $cvUseUmkm ? (int) $cvUmkmTax : (int) $cvGeneral['total_tax'];

        $cvCard = [
            'entity_type'             => 'cv',
            'eligible_entity_scale'   => true,
            'best_regime'             => $cvUseUmkm ? 'umkm_final_0_5_transition' : 'corporate_ps17_31e',
            'entity_tax'              => $cvBestTax,
            'owner_extraction_tax'    => 0, // Prive sekutu CV bukan objek pajak (Pasal 4(3)i)
            'total_combined_tax'      => $cvBestTax,
            'effective_on_omzet_pct'  => TaxMath::effectiveRatePct($cvBestTax, $omzet),
            'effective_on_profit_pct' => TaxMath::effectiveRatePct($cvBestTax, $operatingProfit),
            'net_cash_to_owner'       => max(0, (int) round($operatingProfit) - $cvBestTax),
            'umkm_eligible'           => (bool) $cvElig['eligible'],
            'prive_tax_exempt'        => true,
            'partner_salary_deductible' => false,
            'warnings'                => array_values(array_unique(array_merge(
                $cvElig['warnings'],
                ['cv_partner_salary_non_deductible_ps9_1j']
            ))),
            'detail'                  => ['eligibility' => $cvElig, 'general' => $cvGeneral, 'umkm_tax' => $cvUmkmTax],
        ];

        // 3. PT Perorangan (batas UMK PP 7/2021 & PP 8/2021: maks omzet Rp15 Miliar)
        $ptpMaxOmzet = (float) $this->rates['entity_rules']['pt_perorangan_max_umk_omzet'];
        $ptpScaleEligible = ($omzet <= $ptpMaxOmzet);
        $ptpElig = $this->umkmCalc->evaluateEligibility([
            'entity_type'          => 'pt_perorangan',
            'omzet'                => $omzet,
            'prior_year_omzet'     => $input['prior_year_omzet'] ?? $omzet,
            'combined_other_omzet' => $combinedOtherOmzet,
            'is_free_profession'   => $isFreeProfession,
            'registered_date'      => $registeredDate,
            'years_used'           => $yearsUsed,
        ]);

        $ptpGeneralOpt = $this->directorCalc->optimizeSalaryVsDividend([
            'omzet'                         => $omzet,
            'profit_before_director_salary' => $operatingProfit,
            'annual_director_salary'        => $annualDirectorSalary,
            'min_monthly_living_cash'       => $minMonthlyLiving,
            'ptkp_status'                   => $ptkpStatus,
            'wife_business_combined'        => $wifeCombined,
            'dividend_reinvested'           => $dividendReinvested,
            'use_umkm_final_regime'         => false,
        ]);

        $ptpSelectedRegime = 'corporate_ps17_31e_optimized';
        $ptpSelectedOpt = $ptpGeneralOpt;
        $ptpUmkmOpt = null;
        if ($ptpElig['eligible']) {
            $ptpUmkmOpt = $this->directorCalc->optimizeSalaryVsDividend([
                'omzet'                         => $omzet,
                'profit_before_director_salary' => $operatingProfit,
                'annual_director_salary'        => $annualDirectorSalary,
                'min_monthly_living_cash'       => $minMonthlyLiving,
                'ptkp_status'                   => $ptkpStatus,
                'wife_business_combined'        => $wifeCombined,
                'dividend_reinvested'           => $dividendReinvested,
                'use_umkm_final_regime'         => true,
            ]);
            if ((int) $ptpUmkmOpt['optimal_simulation']['total_combined_tax'] < (int) $ptpGeneralOpt['optimal_simulation']['total_combined_tax']) {
                $ptpSelectedRegime = 'umkm_final_0_5';
                $ptpSelectedOpt = $ptpUmkmOpt;
            }
        }

        $ptpBestSim = $ptpSelectedOpt['optimal_simulation'];
        $ptpWarnings = $ptpElig['warnings'];
        if (!$ptpScaleEligible) {
            $ptpWarnings[] = 'pt_perorangan_exceeds_15b_must_convert_to_pt';
        }
        $ptpCard = [
            'entity_type'             => 'pt_perorangan',
            'eligible_entity_scale'   => $ptpScaleEligible,
            'best_regime'             => $ptpSelectedRegime,
            'entity_tax'              => (int) $ptpBestSim['corporate_tax'],
            'owner_extraction_tax'    => (int) $ptpBestSim['pph21_director']['total_tax'] + (int) $ptpBestSim['dividend_tax'],
            'total_combined_tax'      => (int) $ptpBestSim['total_combined_tax'],
            'effective_on_omzet_pct'  => TaxMath::effectiveRatePct((int) $ptpBestSim['total_combined_tax'], $omzet),
            'effective_on_profit_pct' => TaxMath::effectiveRatePct((int) $ptpBestSim['total_combined_tax'], $operatingProfit),
            'net_cash_to_owner'       => (int) $ptpBestSim['net_wealth_owner_incl_reinvested'],
            'umkm_eligible'           => (bool) $ptpElig['eligible'],
            'warnings'                => array_values(array_unique($ptpWarnings)),
            'detail'                  => ['eligibility' => $ptpElig, 'selected_optimizer' => $ptpSelectedOpt, 'general_optimizer' => $ptpGeneralOpt, 'umkm_optimizer' => $ptpUmkmOpt],
        ];

        // 4. PT Biasa (Non-Perorangan)
        $ptElig = $this->umkmCalc->evaluateEligibility([
            'entity_type'      => 'pt',
            'omzet'            => $omzet,
            'prior_year_omzet' => $input['prior_year_omzet'] ?? $omzet,
            'registered_date'  => $registeredDate,
            'years_used'       => $yearsUsed,
        ]);

        $ptGeneralOpt = $ptpGeneralOpt;

        $ptSelectedRegime = 'corporate_ps17_31e_optimized';
        $ptSelectedOpt = $ptGeneralOpt;
        $ptUmkmOpt = null;
        if ($ptElig['eligible']) {
            $ptUmkmOpt = $this->directorCalc->optimizeSalaryVsDividend([
                'omzet'                         => $omzet,
                'profit_before_director_salary' => $operatingProfit,
                'annual_director_salary'        => $annualDirectorSalary,
                'min_monthly_living_cash'       => $minMonthlyLiving,
                'ptkp_status'                   => $ptkpStatus,
                'wife_business_combined'        => $wifeCombined,
                'dividend_reinvested'           => $dividendReinvested,
                'use_umkm_final_regime'         => true,
            ]);
            if ((int) $ptUmkmOpt['optimal_simulation']['total_combined_tax'] < (int) $ptGeneralOpt['optimal_simulation']['total_combined_tax']) {
                $ptSelectedRegime = 'umkm_final_0_5_transition';
                $ptSelectedOpt = $ptUmkmOpt;
            }
        }

        $ptBestSim = $ptSelectedOpt['optimal_simulation'];
        $ptCard = [
            'entity_type'             => 'pt',
            'eligible_entity_scale'   => true,
            'best_regime'             => $ptSelectedRegime,
            'entity_tax'              => (int) $ptBestSim['corporate_tax'],
            'owner_extraction_tax'    => (int) $ptBestSim['pph21_director']['total_tax'] + (int) $ptBestSim['dividend_tax'],
            'total_combined_tax'      => (int) $ptBestSim['total_combined_tax'],
            'effective_on_omzet_pct'  => TaxMath::effectiveRatePct((int) $ptBestSim['total_combined_tax'], $omzet),
            'effective_on_profit_pct' => TaxMath::effectiveRatePct((int) $ptBestSim['total_combined_tax'], $operatingProfit),
            'net_cash_to_owner'       => (int) $ptBestSim['net_wealth_owner_incl_reinvested'],
            'umkm_eligible'           => (bool) $ptElig['eligible'],
            'warnings'                => $ptElig['warnings'],
            'detail'                  => ['eligibility' => $ptElig, 'selected_optimizer' => $ptSelectedOpt, 'general_optimizer' => $ptGeneralOpt, 'umkm_optimizer' => $ptUmkmOpt],
        ];

        $entities = [
            'op'            => $opCard,
            'cv'            => $cvCard,
            'pt_perorangan' => $ptpCard,
            'pt'            => $ptCard,
        ];

        $bestEntity = 'op';
        $lowestTax = PHP_INT_MAX;
        foreach ($entities as $key => $card) {
            if (!$card['eligible_entity_scale']) {
                continue;
            }
            if ((int) $card['total_combined_tax'] < $lowestTax) {
                $lowestTax = (int) $card['total_combined_tax'];
                $bestEntity = $key;
            }
        }

        $cited = array_values(array_unique(array_merge(
            $opRes['cited_regulations'],
            ['UU-36-2008-PS4-PS9-CV', 'PP-7-2021-PP-8-2021', 'PP-58-2023-PMK-168-2023', 'UU-36-2008-PS17-2C'],
            $dividendReinvested ? ['UU-6-2023-DIVIDEN', 'PMK-18-2021'] : []
        )));

        return [
            'omzet'                         => $omzet,
            'operating_profit'              => $operatingProfit,
            'entities'                      => $entities,
            'recommended_lowest_tax_entity' => $bestEntity,
            'recommended_lowest_tax_amount' => $lowestTax === PHP_INT_MAX ? 0 : $lowestTax,
            'cited_regulations'             => $cited,
        ];
    }
}
