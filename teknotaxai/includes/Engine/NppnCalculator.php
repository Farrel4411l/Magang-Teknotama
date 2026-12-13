<?php
/**
 * TeknoTaxAI — Modul 2: NPPN Orang Pribadi (Pasal 14 UU PPh & PER-17/PJ/2015 Lampiran I, PHP 8.3-strict)
 */

declare(strict_types=1);

namespace TeknoTaxAI\Engine;

final class NppnCalculator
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
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function calculate(array $input): array
    {
        $omzet = max(0.0, (float) ($input['omzet'] ?? 0.0));
        $kluCode = trim((string) ($input['klu_code'] ?? '62010'));
        $regionZone = trim((string) ($input['region_zone'] ?? 'top10_capitals'));
        $customPct = isset($input['custom_nppn_pct']) && $input['custom_nppn_pct'] !== '' && $input['custom_nppn_pct'] !== null
            ? (float) $input['custom_nppn_pct']
            : null;
        $ptkpStatus = (string) ($input['ptkp_status'] ?? 'TK/0');
        $wifeCombined = (bool) ($input['wife_business_combined'] ?? false);
        $actualProfit = isset($input['actual_profit']) && $input['actual_profit'] !== null && $input['actual_profit'] !== ''
            ? max(0.0, (float) $input['actual_profit'])
            : null;

        $validZones = $this->rates['nppn_zones']['keys'] ?? ['top10_capitals', 'other_capitals', 'other_regions'];
        if (!in_array($regionZone, $validZones, true)) {
            $regionZone = 'top10_capitals';
        }

        $threshold = (float) $this->rates['umkm_final']['omzet_threshold'];
        $cited = ['UU-36-2008-PS14', 'PER-17-PJ-2015', 'UU-7-2021-PPH-OP', 'PMK-101-2016'];
        $ptkp = TaxMath::resolvePtkp($ptkpStatus, $wifeCombined, $this->rates);

        // Pasal 14(2) UU PPh: omzet 1 tahun harus KURANG DARI Rp4,8 Miliar (< 4.800.000.000)
        if ($omzet >= $threshold) {
            $bookkeepingTax = null;
            if ($actualProfit !== null) {
                $bkPhkp = TaxMath::floorToThousands(max(0.0, $actualProfit - $ptkp['amount']));
                $bookkeepingTax = TaxMath::computeProgressiveOpTax($bkPhkp, $this->rates['pph_op_brackets']);
            }
            return [
                'eligible'           => false,
                'reason_code'        => 'omzet_exceeds_4_8b_must_bookkeep',
                'omzet'              => $omzet,
                'klu_code'           => $kluCode,
                'region_zone'        => $regionZone,
                'nppn_pct'           => 0.0,
                'net_income'         => 0,
                'ptkp'               => $ptkp,
                'phkp'               => 0,
                'total_tax'          => null,
                'effective_rate_pct' => null,
                'brackets'           => [],
                'bookkeeping_option' => $bookkeepingTax,
                'cited_regulations'  => $cited,
            ];
        }

        $kluTable = $this->rates['nppn_klu_table'] ?? [];
        $kluInfo = null;
        $isCustom = false;

        if ($customPct !== null && $customPct > 0.0 && $customPct <= 100.0) {
            $nppnPct = round($customPct, 2);
            $isCustom = true;
        } else {
            if (!isset($kluTable[$kluCode])) {
                $kluCode = '62010';
            }
            $kluInfo = $kluTable[$kluCode];
            $nppnPct = (float) ($kluInfo['rates'][$regionZone] ?? 50.0);
        }

        $netIncome = (int) round($omzet * ($nppnPct / 100.0));
        $phkp = TaxMath::floorToThousands(max(0, $netIncome - $ptkp['amount']));
        $progressive = TaxMath::computeProgressiveOpTax($phkp, $this->rates['pph_op_brackets']);

        $bookkeepingComparison = null;
        if ($actualProfit !== null) {
            $bkPhkp = TaxMath::floorToThousands(max(0.0, $actualProfit - $ptkp['amount']));
            $bkRes = TaxMath::computeProgressiveOpTax($bkPhkp, $this->rates['pph_op_brackets']);
            $bookkeepingComparison = [
                'actual_profit'      => $actualProfit,
                'phkp'               => $bkRes['phkp'],
                'total_tax'          => $bkRes['total_tax'],
                'effective_rate_pct' => TaxMath::effectiveRatePct($bkRes['total_tax'], $omzet),
                'nppn_saves_amount'  => $bkRes['total_tax'] - $progressive['total_tax'],
            ];
        }

        return [
            'eligible'               => true,
            'reason_code'            => 'eligible',
            'omzet'                  => $omzet,
            'klu_code'               => $isCustom ? 'custom' : $kluCode,
            'klu_name_id'            => $isCustom ? 'Persentase KLU Manual' : (string) ($kluInfo['name_id'] ?? ''),
            'klu_name_en'            => $isCustom ? 'Custom KLU Percentage' : (string) ($kluInfo['name_en'] ?? ''),
            'klu_no_urut'            => $isCustom ? null : (int) ($kluInfo['no_urut'] ?? 0),
            'is_custom_pct'          => $isCustom,
            'region_zone'            => $regionZone,
            'nppn_pct'               => $nppnPct,
            'net_income'             => $netIncome,
            'ptkp'                   => $ptkp,
            'phkp'                   => $progressive['phkp'],
            'total_tax'              => $progressive['total_tax'],
            'marginal_rate_pct'      => $progressive['marginal_rate_pct'],
            'effective_rate_pct'     => TaxMath::effectiveRatePct($progressive['total_tax'], $omzet),
            'brackets'               => $progressive['brackets'],
            'bookkeeping_comparison' => $bookkeepingComparison,
            'cited_regulations'      => $cited,
        ];
    }
}
