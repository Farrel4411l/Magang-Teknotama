<?php
/**
 * TeknoTaxAI — Modul 6: Ambang PKP/PPN (PMK 164/2023, PMK 81/2024, PMK 131/2024) & Deductible Checker (PHP 8.3-strict)
 */

declare(strict_types=1);

namespace TeknoTaxAI\Engine;

final class DeductibleChecker
{
    /** @var array<string, mixed> */
    private array $rates;
    private string $itemsPath;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $itemsCache = null;

    /**
     * @param array<string, mixed> $rates
     */
    public function __construct(array $rates, ?string $itemsJsonPath = null)
    {
        $this->rates = $rates;
        $this->itemsPath = $itemsJsonPath ?? (TTX_ROOT . '/knowledge/deductible_items.json');
    }

    /**
     * Evaluasi kewajiban Pengusaha Kena Pajak (PKP) dan tarif efektif PPN 2025+.
     *
     * @return array<string, mixed>
     */
    public function evaluatePkpStatus(
        float $omzet,
        bool $isAlreadyPkp = false,
        bool $sellsLuxuryGoods = false
    ): array {
        $safeOmzet = max(0.0, $omzet);
        $ppn = $this->rates['ppn_pkp'];
        $threshold = (float) $ppn['pkp_threshold'];
        $exceedsThreshold = ($safeOmzet > $threshold);
        $mustRegister = ($exceedsThreshold && !$isAlreadyPkp);

        $effectivePct = $sellsLuxuryGoods
            ? round((float) $ppn['luxury_effective_rate'] * 100.0, 2)
            : round((float) $ppn['non_luxury_effective_rate'] * 100.0, 2);

        $statusCode = 'small_enterprise_optional_pkp';
        if ($isAlreadyPkp) {
            $statusCode = 'registered_pkp';
        } elseif ($exceedsThreshold) {
            $statusCode = 'mandatory_pkp_by_end_of_fiscal_year';
        }

        return [
            'omzet'                     => $safeOmzet,
            'pkp_threshold'             => (int) $threshold,
            'exceeds_pkp_threshold'     => $exceedsThreshold,
            'is_already_pkp'            => $isAlreadyPkp,
            'must_register_pkp'         => $mustRegister,
            'status_code'               => $statusCode,
            'registration_deadline'     => $mustRegister ? (string) $ppn['registration_deadline_code'] : null,
            'ppn_collection_starts'     => $mustRegister ? 'first_tax_period_next_fiscal_year' : ($isAlreadyPkp ? 'active_now' : 'not_applicable'),
            'statutory_ppn_rate_pct'    => round((float) $ppn['statutory_rate'] * 100.0, 2),
            'dpp_ratio_non_luxury'      => $ppn['non_luxury_dpp_numerator'] . '/' . $ppn['non_luxury_dpp_denominator'],
            'effective_ppn_rate_pct'    => $effectivePct,
            'sells_luxury_goods'        => $sellsLuxuryGoods,
            'cited_regulations'         => ['PMK-164-2023-PMK-81-2024', 'PMK-131-2024'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllItems(): array
    {
        if ($this->itemsCache !== null) {
            return $this->itemsCache;
        }
        if (!is_file($this->itemsPath) || !is_readable($this->itemsPath)) {
            $this->itemsCache = [];
            return $this->itemsCache;
        }
        $decoded = json_decode((string) file_get_contents($this->itemsPath), true);
        $this->itemsCache = is_array($decoded) && isset($decoded['items']) && is_array($decoded['items'])
            ? $decoded['items']
            : [];
        return $this->itemsCache;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listCatalog(?string $category = null, ?string $query = null, string $entityType = 'pt'): array
    {
        $items = $this->getAllItems();
        $cleanCat = $category !== null ? strtolower(trim($category)) : '';
        $cleanQuery = $query !== null ? strtolower(trim($query)) : '';
        $cleanEntity = strtolower(trim($entityType));

        $result = [];
        foreach ($items as $item) {
            if ($cleanCat !== '' && $cleanCat !== 'all' && strtolower((string) ($item['category'] ?? '')) !== $cleanCat) {
                continue;
            }
            $evaluated = $this->applyEntityOverride($item, $cleanEntity);

            if ($cleanQuery !== '') {
                $haystack = strtolower(
                    ($evaluated['name_id'] ?? '') . ' ' .
                    ($evaluated['name_en'] ?? '') . ' ' .
                    ($evaluated['explanation_id'] ?? '') . ' ' .
                    ($evaluated['explanation_en'] ?? '') . ' ' .
                    implode(' ', $evaluated['keywords'] ?? [])
                );
                if (!str_contains($haystack, $cleanQuery)) {
                    continue;
                }
            }
            $result[] = $evaluated;
        }

        return $result;
    }

    /**
     * Evaluasi daftar pos pengeluaran untuk entitas tertentu & hitung potensi koreksi fiskal positif.
     *
     * @param array<int, array{id: string, amount?: float|int}> $expenseEntries
     * @return array<string, mixed>
     */
    public function evaluateExpenses(array $expenseEntries, string $entityType = 'pt'): array
    {
        $catalogById = [];
        foreach ($this->getAllItems() as $item) {
            if (isset($item['id'])) {
                $catalogById[(string) $item['id']] = $item;
            }
        }

        $cleanEntity = strtolower(trim($entityType));
        $evaluatedItems = [];
        $totalInput = 0;
        $totalDeductible = 0;
        $totalConditional = 0;
        $totalNonDeductible = 0;
        $cited = ['UU-36-2008-PS6-PS9'];

        foreach ($expenseEntries as $entry) {
            $id = trim((string) ($entry['id'] ?? ''));
            $amount = max(0, (int) round((float) ($entry['amount'] ?? 0)));
            if ($id === '' || !isset($catalogById[$id])) {
                continue;
            }

            $item = $this->applyEntityOverride($catalogById[$id], $cleanEntity);
            $status = (string) ($item['status'] ?? 'non_deductible');
            $totalInput += $amount;

            if ($status === 'deductible') {
                $totalDeductible += $amount;
            } elseif ($status === 'conditional') {
                $totalConditional += $amount;
            } else {
                $totalNonDeductible += $amount;
            }

            foreach (($item['regulation_ids'] ?? []) as $regId) {
                $cited[] = (string) $regId;
            }

            $item['evaluated_amount'] = $amount;
            $evaluatedItems[] = $item;
        }

        return [
            'entity_type'               => $cleanEntity,
            'items'                     => $evaluatedItems,
            'total_amount'              => $totalInput,
            'deductible_amount'         => $totalDeductible,
            'conditional_amount'        => $totalConditional,
            'non_deductible_correction' => $totalNonDeductible,
            'cited_regulations'         => array_values(array_unique($cited)),
        ];
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function applyEntityOverride(array $item, string $entityType): array
    {
        $overrides = $item['entity_overrides'] ?? [];
        if (is_array($overrides) && isset($overrides[$entityType]) && is_array($overrides[$entityType])) {
            foreach ($overrides[$entityType] as $k => $v) {
                $item[$k] = $v;
            }
        }
        return $item;
    }
}
