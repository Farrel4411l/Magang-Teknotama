<?php
/**
 * TeknoTaxAI — Modul 3: PPh Badan Tarif Umum (Ps. 17(1)b) & Fasilitas Pasal 31E UU PPh (PHP 8.3-strict)
 */

declare(strict_types=1);

namespace TeknoTaxAI\Engine;

final class CorporateTaxCalculator
{
    /** @var array<string, mixed> */
    private array $rates;

    /**
     * @param array<string, mixed> $rates
     */
    public function __construct(array $rates)
    {
        $this->rates = $rates;
    }

    /**
     * @return array{
     *     omzet: float,
     *     fiscal_profit: float,
     *     phkp: int,
     *     zone: string,
     *     facility_phkp: int,
     *     non_facility_phkp: int,
     *     facility_tax: int,
     *     non_facility_tax: int,
     *     total_tax: int,
     *     effective_rate_on_profit_pct: float,
     *     effective_rate_on_omzet_pct: float,
     *     cited_regulations: string[]
     * }
     */
    public function calculate(float $omzet, float $fiscalProfit): array
    {
        $safeOmzet = max(0.0, $omzet);
        $safeProfit = max(0.0, $fiscalProfit);
        $cited = ['UU-36-2008-PS31E', 'UU-7-2021-PPH-BADAN', 'SE-02-PJ-2015'];

        if ($safeOmzet <= 0.0 || $safeProfit <= 0.0) {
            return [
                'omzet'                        => $safeOmzet,
                'fiscal_profit'                => $fiscalProfit,
                'phkp'                         => 0,
                'zone'                         => 'loss_or_zero',
                'facility_phkp'                => 0,
                'non_facility_phkp'            => 0,
                'facility_tax'                 => 0,
                'non_facility_tax'             => 0,
                'total_tax'                    => 0,
                'effective_rate_on_profit_pct' => 0.0,
                'effective_rate_on_omzet_pct'  => 0.0,
                'cited_regulations'            => $cited,
            ];
        }

        $badan = $this->rates['pph_badan'];
        $generalRate = (float) $badan['general_rate'];
        $facilityRate = (float) $badan['ps31e_facility_rate'];
        $omzetBase = (float) $badan['ps31e_omzet_base'];
        $omzetCap = (float) $badan['ps31e_omzet_cap'];

        $phkp = TaxMath::floorToThousands($safeProfit);

        if ($safeOmzet <= $omzetBase) {
            $zone = 'full_31e_11pct';
            $facilityPhkp = $phkp;
            $nonFacilityPhkp = 0;
        } elseif ($safeOmzet <= $omzetCap) {
            $zone = 'proportional_31e';
            $facilityPhkp = min($phkp, (int) round(($omzetBase / $safeOmzet) * $phkp));
            $nonFacilityPhkp = max(0, $phkp - $facilityPhkp);
        } else {
            $zone = 'standard_22pct';
            $facilityPhkp = 0;
            $nonFacilityPhkp = $phkp;
        }

        $facilityTax = (int) round($facilityPhkp * $facilityRate);
        $nonFacilityTax = (int) round($nonFacilityPhkp * $generalRate);
        $totalTax = $facilityTax + $nonFacilityTax;

        return [
            'omzet'                        => $safeOmzet,
            'fiscal_profit'                => $safeProfit,
            'phkp'                         => $phkp,
            'zone'                         => $zone,
            'facility_phkp'                => $facilityPhkp,
            'non_facility_phkp'            => $nonFacilityPhkp,
            'facility_tax'                 => $facilityTax,
            'non_facility_tax'             => $nonFacilityTax,
            'total_tax'                    => $totalTax,
            'effective_rate_on_profit_pct' => TaxMath::effectiveRatePct($totalTax, $safeProfit),
            'effective_rate_on_omzet_pct'  => TaxMath::effectiveRatePct($totalTax, $safeOmzet),
            'cited_regulations'            => $cited,
        ];
    }
}
