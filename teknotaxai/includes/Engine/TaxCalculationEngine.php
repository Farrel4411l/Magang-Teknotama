<?php
/**
 * TeknoTaxAI — Unified Deterministic Tax Calculation Engine Facade (PHP 8.3-strict)
 */

declare(strict_types=1);

namespace TeknoTaxAI\Engine;

final class TaxCalculationEngine
{
    /** @var array<string, mixed> */
    private array $rates;

    /** @var array<string, mixed> */
    private array $appConfig;

    private UmkmVsGeneralCalculator $umkm;
    private NppnCalculator $nppn;
    private CorporateTaxCalculator $corporate;
    private DirectorCompensationCalculator $director;
    private EntityComparisonCalculator $entityCompare;
    private DeductibleChecker $deductible;

    /**
     * @param array<string, mixed>|null $rates
     * @param array<string, mixed>|null $appConfig
     */
    public function __construct(?array $rates = null, ?array $appConfig = null, ?string $deductibleItemsPath = null)
    {
        $this->rates = $rates ?? ttx_tax_rates();
        $this->appConfig = $appConfig ?? ttx_app_config();

        $this->umkm = new UmkmVsGeneralCalculator($this->rates);
        $this->nppn = new NppnCalculator($this->rates);
        $this->corporate = new CorporateTaxCalculator($this->rates);
        $this->director = new DirectorCompensationCalculator($this->rates);
        $this->entityCompare = new EntityComparisonCalculator($this->rates);
        $this->deductible = new DeductibleChecker($this->rates, $deductibleItemsPath);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function umkmVsGeneral(array $input): array
    {
        return $this->withIntegrityStamp($this->umkm->calculate($input));
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function nppn(array $input): array
    {
        return $this->withIntegrityStamp($this->nppn->calculate($input));
    }

    /**
     * @return array<string, mixed>
     */
    public function corporateTax(float $omzet, float $fiscalProfit): array
    {
        return $this->withIntegrityStamp($this->corporate->calculate($omzet, $fiscalProfit));
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function directorCompensation(array $input): array
    {
        return $this->withIntegrityStamp($this->director->optimizeSalaryVsDividend($input));
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function compareEntities(array $input): array
    {
        return $this->withIntegrityStamp($this->entityCompare->compare($input));
    }

    /**
     * @param array<int, array{id: string, amount?: float|int}> $expenseEntries
     * @return array<string, mixed>
     */
    public function deductibleAndPkp(
        float $omzet,
        bool $isAlreadyPkp = false,
        bool $sellsLuxuryGoods = false,
        array $expenseEntries = [],
        string $entityType = 'pt'
    ): array {
        $pkp = $this->deductible->evaluatePkpStatus($omzet, $isAlreadyPkp, $sellsLuxuryGoods);
        $expenses = $this->deductible->evaluateExpenses($expenseEntries, $entityType);
        $cited = array_values(array_unique(array_merge($pkp['cited_regulations'], $expenses['cited_regulations'])));

        return $this->withIntegrityStamp([
            'pkp_status'        => $pkp,
            'expenses_review'   => $expenses,
            'cited_regulations' => $cited,
        ]);
    }

    /**
     * Jalankan kalkulasi menyeluruh untuk Workspace /planner & kumpulkan auto_surfaced_regulation_ids.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function runFullPlanner(array $input): array
    {
        $currentEntity = strtolower(trim((string) ($input['entity_type'] ?? 'op')));
        $omzet = max(0.0, (float) ($input['omzet'] ?? 0.0));
        $isAlreadyPkp = (bool) ($input['is_already_pkp'] ?? false);
        $sellsLuxuryGoods = (bool) ($input['sells_luxury_goods'] ?? false);

        $currentScenario = $this->umkm->calculate($input);
        $comparison = $this->entityCompare->compare($input, $currentEntity === 'op' ? $currentScenario : null);
        $pkpStatus = $this->deductible->evaluatePkpStatus($omzet, $isAlreadyPkp, $sellsLuxuryGoods);

        $autoRegIds = array_values(array_unique(array_merge(
            $currentScenario['cited_regulations'] ?? [],
            $comparison['cited_regulations'] ?? [],
            $pkpStatus['cited_regulations'] ?? []
        )));

        return $this->withIntegrityStamp([
            'current_entity_type'          => $currentEntity,
            'current_scenario'             => $currentScenario,
            'entity_comparison'            => $comparison,
            'pkp_status'                   => $pkpStatus,
            'auto_surfaced_regulation_ids' => $autoRegIds,
            'cited_regulations'            => $autoRegIds,
        ]);
    }

    public function getDeductibleChecker(): DeductibleChecker
    {
        return $this->deductible;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function withIntegrityStamp(array $payload): array
    {
        $payload['bundle_version'] = (string) ($this->rates['bundle_version'] ?? $this->appConfig['bundle_version'] ?? 'v2026.12');
        $payload['last_verified_date'] = (string) ($this->rates['last_verified_date'] ?? $this->appConfig['last_verified_date'] ?? '2026-12-13');
        $payload['topic_integrity_flags'] = $this->appConfig['topic_integrity_flags'] ?? [];
        return $payload;
    }
}
