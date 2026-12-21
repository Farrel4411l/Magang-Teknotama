<?php
/**
 * TeknoTaxAI — Modul 6: Ambang PKP/PPN (PMK 164/2023, PMK 81/2024, PMK 131/2024) & Deductible Checker (PHP 8.3-strict)
 */

declare(strict_types=1);

namespace TeknoTaxAI\Engine;

final class DeductibleChecker
{
    /**
     * Label sitasi ramah manusia (menggantikan slug internal DB di tampilan UI publik).
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const CITATION_LABELS = [
        'UU-36-2008-PS6-PS9'      => ['id' => 'UU PPh Ps. 6 & 9',               'en' => 'UU PPh Art. 6 & 9'],
        'UU-36-2008-PS4-PS9-CV'   => ['id' => 'UU PPh Ps. 4(3)i & 9(1)j (CV)',  'en' => 'UU PPh Art. 4(3)i & 9(1)j (CV)'],
        'PP-58-2023-PMK-168-2023' => ['id' => 'PP 58/2023 & PMK 168/2023',      'en' => 'PP 58/2023 & PMK 168/2023'],
        'UU-7-2021-PPH-BADAN'     => ['id' => 'UU HPP (UU 7/2021)',             'en' => 'UU HPP (Law 7/2021)'],
        'PMK-66-2023'             => ['id' => 'PMK 66/2023 (Natura)',           'en' => 'PMK 66/2023 (Benefits-in-Kind)'],
        'SE-27-PJ22-1986'         => ['id' => 'SE-27/PJ.22/1986 (Nominatif)',   'en' => 'SE-27/PJ.22/1986 (Nominative List)'],
        'UU-6-2023-DIVIDEN'       => ['id' => 'UU Cipta Kerja Ps. 4(3)f',       'en' => 'Job Creation Law Art. 4(3)f'],
        'PP-20-2026-PS20A'        => ['id' => 'PP 20/2026 Ps. 20A',             'en' => 'PP 20/2026 Art. 20A'],
        'PMK-164-2023-PMK-81-2024'=> ['id' => 'PMK 164/2023 jo. PMK 81/2024',   'en' => 'PMK 164/2023 jo. PMK 81/2024'],
        'PMK-131-2024'            => ['id' => 'PMK 131/2024 (PPN)',             'en' => 'PMK 131/2024 (VAT)'],
    ];

    /**
     * Format daftar slug regulation_ids menjadi string sitasi ramah manusia (tanpa membocorkan ID internal).
     *
     * @param array<int, string> $regIds
     */
    public static function formatRegulationIds(array $regIds, string $lang = 'id'): string
    {
        $code = ($lang === 'en') ? 'en' : 'id';
        $labels = [];
        foreach ($regIds as $rawId) {
            $id = trim((string) $rawId);
            if ($id === '') {
                continue;
            }
            $labels[] = self::CITATION_LABELS[$id][$code] ?? str_replace('-', ' ', $id);
        }
        return implode(' · ', array_values(array_unique($labels)));
    }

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
        $regIds = is_array($item['regulation_ids'] ?? null) ? array_map('strval', $item['regulation_ids']) : [];
        $item['citation_label_id'] = self::formatRegulationIds($regIds, 'id');
        $item['citation_label_en'] = self::formatRegulationIds($regIds, 'en');
        return $item;
    }
}
