<?php
/**
 * TeknoTaxAI — Modul 4: PPh 21 Tahunan Direktur (PMK 168/2023) & Dividen EAT (PHP 8.3-strict)
 *
 * Mencakup:
 * 1. Rekonsiliasi PPh 21 Masa Pajak Terakhir (Pasal 17 + Biaya Jabatan + PTKP)
 * 2. Basis dividen wajib dari Laba Setelah Gaji & Setelah PPh Badan (EAT)
 * 3. Gaji tidak mengurangi PPh Final 0,5% saat PT memakai rezim Final UMKM
 * 4. Optimizer terikat constraint "Kebutuhan Kas Hidup Bulanan Minimum Direktur"
 */

declare(strict_types=1);

namespace TeknoTaxAI\Engine;

final class DirectorCompensationCalculator
{
    /** @var array<string, mixed> */
    private array $rates;
    private CorporateTaxCalculator $corporateTax;

    /**
     * @param array<string, mixed> $rates
     */
    public function __construct(array $rates)
    {
        $this->rates = $rates;
        $this->corporateTax = new CorporateTaxCalculator($rates);
    }

    /**
     * Hitung PPh 21 Tahunan Masa Pajak Terakhir (Desember) sesuai PMK 168/2023 & Pasal 17 UU PPh.
     *
     * @return array<string, mixed>
     */
    public function calculateAnnualPph21(
        float $annualGrossSalary,
        string $ptkpStatus = 'TK/0',
        bool $wifeBusinessCombined = false,
        float $annualPensionContrib = 0.0
    ): array {
        $gross = max(0.0, $annualGrossSalary);
        $pph21Cfg = $this->rates['pph21_director'];
        $biayaJabatanRate = (float) $pph21Cfg['biaya_jabatan_rate'];
        $biayaJabatanMax = (int) $pph21Cfg['biaya_jabatan_max_annual'];

        $biayaJabatan = (int) min($biayaJabatanMax, round($gross * $biayaJabatanRate));
        $pension = max(0, (int) round($annualPensionContrib));
        $netIncome = max(0, (int) round($gross) - $biayaJabatan - $pension);

        $ptkp = TaxMath::resolvePtkp($ptkpStatus, $wifeBusinessCombined, $this->rates);
        $phkp = TaxMath::floorToThousands(max(0, $netIncome - $ptkp['amount']));
        $progressive = TaxMath::computeProgressiveOpTax($phkp, $this->rates['pph_op_brackets']);

        return [
            'annual_gross_salary' => (int) round($gross),
            'monthly_gross_salary'=> (int) round($gross / 12.0),
            'biaya_jabatan'       => $biayaJabatan,
            'pension_deduction'   => $pension,
            'net_income'          => $netIncome,
            'ptkp'                => $ptkp,
            'phkp'                => $progressive['phkp'],
            'total_tax'           => $progressive['total_tax'],
            'marginal_rate_pct'   => $progressive['marginal_rate_pct'],
            'effective_rate_pct'  => TaxMath::effectiveRatePct($progressive['total_tax'], $gross),
            'brackets'            => $progressive['brackets'],
        ];
    }

    /**
     * Simulasi penarikan laba PT (Gaji Direktur + Dividen dari EAT).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function simulatePtExtraction(array $input): array
    {
        $omzet = max(0.0, (float) ($input['omzet'] ?? 0.0));
        $profitBeforeSalary = max(0.0, (float) ($input['profit_before_director_salary'] ?? 0.0));
        $rawSalary = max(0.0, (float) ($input['annual_director_salary'] ?? 0.0));
        $annualSalary = min($profitBeforeSalary, $rawSalary);

        $ptkpStatus = (string) ($input['ptkp_status'] ?? 'TK/0');
        $wifeCombined = (bool) ($input['wife_business_combined'] ?? false);
        $annualPension = max(0.0, (float) ($input['annual_pension_contrib'] ?? 0.0));
        $dividendReinvested = (bool) ($input['dividend_reinvested'] ?? false);
        $payoutRatio = max(0.0, min(1.0, (float) ($input['dividend_payout_ratio'] ?? 1.0)));
        $useUmkmFinal = (bool) ($input['use_umkm_final_regime'] ?? false);

        $pph21 = $this->calculateAnnualPph21($annualSalary, $ptkpStatus, $wifeCombined, $annualPension);
        $warnings = [];
        $cited = ['PP-58-2023-PMK-168-2023', 'PMK-101-2016', 'UU-36-2008-PS17-2C'];

        if ($useUmkmFinal) {
            // Rezim Final 0,5%: basis tetap Omzet Bruto (gaji direktur TIDAK mengurangi pajak badan!)
            $finalRate = (float) $this->rates['umkm_final']['rate'];
            $corporateTax = (int) round($omzet * $finalRate);
            $ebt = max(0.0, $profitBeforeSalary - $annualSalary);
            $eat = max(0, (int) round($ebt) - $corporateTax);
            $corpDetail = [
                'regime'    => 'umkm_final_0_5',
                'zone'      => 'final_0_5_gross',
                'phkp'      => 0,
                'total_tax' => $corporateTax,
            ];
            $cited[] = 'PP-55-2022-JO-PP-20-2026-UMKM';
            if ($pph21['total_tax'] > 0) {
                $warnings[] = 'salary_creates_double_tax_under_final_regime';
            }
        } else {
            // Rezim Umum Ps. 17/31E: gaji direktur merupakan biaya deductible (Ps. 6(1)a)
            $ebt = max(0.0, $profitBeforeSalary - $annualSalary);
            $corpDetail = $this->corporateTax->calculate($omzet, $ebt);
            $corporateTax = (int) $corpDetail['total_tax'];
            $eat = max(0, (int) round($ebt) - $corporateTax);
            $cited = array_values(array_unique(array_merge($cited, $corpDetail['cited_regulations'])));
        }

        // Dividen WAJIB berasal dari EAT (Laba Setelah Gaji & Setelah PPh Badan)
        $dividendGross = (int) round($eat * $payoutRatio);
        $retainedEarnings = max(0, $eat - $dividendGross);

        if ($dividendReinvested) {
            $dividendRate = (float) $this->rates['dividend_op']['reinvested_rate'];
            $dividendTax = 0;
            $cited[] = 'UU-6-2023-DIVIDEN';
            $cited[] = 'PMK-18-2021';
        } else {
            $dividendRate = (float) $this->rates['dividend_op']['non_reinvested_final_rate'];
            $dividendTax = (int) round($dividendGross * $dividendRate);
        }

        $totalTax = $corporateTax + (int) $pph21['total_tax'] + $dividendTax;
        $netSalary = (int) round($annualSalary) - (int) $pph21['total_tax'];
        $netDividend = $dividendGross - $dividendTax;
        $liquidCashOwner = $dividendReinvested ? $netSalary : ($netSalary + $netDividend);

        return [
            'omzet'                             => $omzet,
            'profit_before_director_salary'     => $profitBeforeSalary,
            'annual_director_salary'            => (int) round($annualSalary),
            'monthly_director_salary'           => (int) round($annualSalary / 12.0),
            'ebt_after_salary'                  => (int) round($ebt),
            'corporate_tax'                     => $corporateTax,
            'corporate_detail'                  => $corpDetail,
            'eat_after_corporate_tax'           => $eat,
            'pph21_director'                    => $pph21,
            'dividend_reinvested'               => $dividendReinvested,
            'dividend_gross'                    => $dividendGross,
            'dividend_tax'                      => $dividendTax,
            'dividend_rate_pct'                 => round($dividendRate * 100.0, 2),
            'retained_earnings'                 => $retainedEarnings,
            'total_combined_tax'                => $totalTax,
            'effective_tax_on_profit_pct'       => TaxMath::effectiveRatePct($totalTax, $profitBeforeSalary),
            'net_wealth_owner_incl_reinvested'  => $netSalary + $netDividend,
            'liquid_personal_cash_owner'        => $liquidCashOwner,
            'warnings'                          => $warnings,
            'cited_regulations'                 => array_values(array_unique($cited)),
        ];
    }

    /**
     * Grid-search + titik patahan eksak lapisan PPh 21 untuk mencari split Gaji vs Dividen legal terendah
     * dengan batas bawah WAJIB "Kebutuhan Kas Hidup Bulanan Minimum Direktur".
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function optimizeSalaryVsDividend(array $input): array
    {
        $profitBeforeSalary = max(0.0, (float) ($input['profit_before_director_salary'] ?? 0.0));
        $minMonthlyLiving = max(0.0, (float) ($input['min_monthly_living_cash'] ?? 0.0));
        $minAnnualSalary = min($profitBeforeSalary, $minMonthlyLiving * 12.0);

        $ptkpStatus = (string) ($input['ptkp_status'] ?? 'TK/0');
        $wifeCombined = (bool) ($input['wife_business_combined'] ?? false);
        $ptkp = TaxMath::resolvePtkp($ptkpStatus, $wifeCombined, $this->rates);
        $ptkpVal = $ptkp['amount'];

        $candidates = [
            (int) round($minAnnualSalary),
            (int) round($profitBeforeSalary),
        ];

        // Titik patahan eksak lapisan PPh 21 & plafon Biaya Jabatan Rp6 juta (di gaji Rp120 jt/th)
        $breakpoints = [
            (int) floor($ptkpVal / 0.95),
            120000000,
            (int) floor(($ptkpVal + 60000000) / 0.95),
            $ptkpVal + 6000000 + 60000000,
            $ptkpVal + 6000000 + 250000000,
            $ptkpVal + 6000000 + 500000000,
        ];
        foreach ($breakpoints as $bp) {
            if ($bp >= $minAnnualSalary && $bp <= $profitBeforeSalary) {
                $candidates[] = $bp;
            }
        }

        // Grid Rp1 juta/bulan = Rp12 juta/tahun
        $step = 12000000;
        for ($s = (int) round($minAnnualSalary); $s < (int) round($profitBeforeSalary); $s += $step) {
            $candidates[] = $s;
        }

        $candidates = array_values(array_unique($candidates));
        sort($candidates, SORT_NUMERIC);

        $bestSim = null;
        foreach ($candidates as $candidateSalary) {
            $simInput = $input;
            $simInput['annual_director_salary'] = $candidateSalary;
            $sim = $this->simulatePtExtraction($simInput);

            if ($bestSim === null) {
                $bestSim = $sim;
                continue;
            }

            if ($sim['total_combined_tax'] < $bestSim['total_combined_tax']) {
                $bestSim = $sim;
            } elseif (
                $sim['total_combined_tax'] === $bestSim['total_combined_tax']
                && $sim['annual_director_salary'] > $bestSim['annual_director_salary']
            ) {
                // Jika pajak sama persis, pilih gaji lebih besar agar kas likuid pribadi lebih tinggi
                $bestSim = $sim;
            }
        }

        $baseline = $this->simulatePtExtraction($input);
        $savingsVsBaseline = max(0, (int) $baseline['total_combined_tax'] - (int) ($bestSim['total_combined_tax'] ?? 0));

        return [
            'constraint_min_monthly_living_cash' => (int) round($minMonthlyLiving),
            'constraint_min_annual_salary'       => (int) round($minAnnualSalary),
            'optimal_annual_salary'              => $bestSim['annual_director_salary'] ?? 0,
            'optimal_monthly_salary'             => $bestSim['monthly_director_salary'] ?? 0,
            'optimal_simulation'                 => $bestSim,
            'baseline_simulation'                => $baseline,
            'savings_vs_baseline'                => $savingsVsBaseline,
        ];
    }
}
