<?php
/**
 * TeknoTaxAI — Gate-1 JSON Schema & Citation ID Whitelist Verifier (PHP 8.3-strict)
 *
 * Mencegah halusinasi sitasi peraturan (mis. PMK fiktif atau PP yang telah dicabut).
 */

declare(strict_types=1);

namespace TeknoTaxAI\Ai;

final class ResponseVerifier
{
    private const DEFAULT_PTKP_MAP = [
        'TK/0'  => 54000000,
        'TK/1'  => 58500000,
        'TK/2'  => 63000000,
        'TK/3'  => 67500000,
        'K/0'   => 58500000,
        'K/1'   => 63000000,
        'K/2'   => 67500000,
        'K/3'   => 72000000,
        'K/I/0' => 112500000,
        'K/I/1' => 117000000,
        'K/I/2' => 121500000,
        'K/I/3' => 126000000,
    ];

    /** @var array<string, int> */
    private array $ptkpMap;

    /**
     * @param array<string, int|float|string>|null $ptkpMap
     */
    public function __construct(?array $ptkpMap = null)
    {
        $source = $ptkpMap;
        if ($source === null && function_exists('ttx_tax_rates')) {
            $rates = ttx_tax_rates();
            $source = isset($rates['ptkp']) && is_array($rates['ptkp']) ? $rates['ptkp'] : null;
        }

        $filtered = [];
        if (is_array($source)) {
            foreach ($source as $code => $amount) {
                $norm = strtoupper(trim((string) $code));
                if (preg_match('/^(?:TK|K|K\/I)\/[0-3]$/', $norm) === 1) {
                    $filtered[$norm] = (int) $amount;
                }
            }
        }

        $this->ptkpMap = $filtered !== [] ? $filtered : self::DEFAULT_PTKP_MAP;
    }

    /**
     * Validate LLM JSON payload against schema and whitelist of active retrieved regulation IDs.
     *
     * @param array<string, mixed> $decoded
     * @param string[] $allowedRegulationIds
     * @return array{
     *     ok: bool,
     *     reason: string,
     *     data?: array{
     *         answer: string,
     *         legal_options: string[],
     *         next_steps: string[],
     *         cited_regulation_ids: string[],
     *         abstained: bool
     *     }
     * }
     */
    public function verify(array $decoded, array $allowedRegulationIds): array
    {
        if (!isset($decoded['answer']) || !is_string($decoded['answer'])) {
            return ['ok' => false, 'reason' => 'missing_answer'];
        }
        $answer = trim($decoded['answer']);
        if ($answer === '' || mb_strlen($answer, 'UTF-8') > 4000) {
            return ['ok' => false, 'reason' => 'invalid_answer_length'];
        }

        if (!isset($decoded['abstained']) || !is_bool($decoded['abstained'])) {
            return ['ok' => false, 'reason' => 'missing_abstained_bool'];
        }
        $abstained = $decoded['abstained'];

        foreach (['legal_options', 'next_steps', 'cited_regulation_ids'] as $listField) {
            if (!isset($decoded[$listField]) || !is_array($decoded[$listField])) {
                return ['ok' => false, 'reason' => 'invalid_array_' . $listField];
            }
        }

        $legalOptions = $this->sanitizeStringList($decoded['legal_options'], 8, 400);
        $nextSteps = $this->sanitizeStringList($decoded['next_steps'], 8, 400);
        $rawCited = $this->sanitizeStringList($decoded['cited_regulation_ids'], 12, 80);

        $allowedMap = [];
        foreach ($allowedRegulationIds as $id) {
            $cleanId = trim((string) $id);
            if ($cleanId !== '') {
                $allowedMap[$cleanId] = true;
            }
        }

        foreach ($rawCited as $citedId) {
            if (!isset($allowedMap[$citedId])) {
                return ['ok' => false, 'reason' => 'fabricated_or_unretrieved_citation:' . $citedId];
            }
        }

        if (!$abstained && $allowedMap !== [] && $rawCited === []) {
            return ['ok' => false, 'reason' => 'missing_grounded_citation'];
        }

        $ptkpCheck = $this->checkPtkpConsistency($answer, $legalOptions, $nextSteps);
        if (!$ptkpCheck['ok']) {
            return ['ok' => false, 'reason' => $ptkpCheck['reason']];
        }

        return [
            'ok'     => true,
            'reason' => 'verified',
            'data'   => [
                'answer'               => $answer,
                'legal_options'        => $legalOptions,
                'next_steps'           => $nextSteps,
                'cited_regulation_ids' => array_values(array_unique($rawCited)),
                'abstained'            => $abstained,
            ],
        ];
    }

    /**
     * Targeted PTKP consistency check against official PMK 101/2016 schedule (zero false positives
     * on component breakdowns, unrelated salaries, or multi-code comparisons).
     *
     * @param string[] $legalOptions
     * @param string[] $nextSteps
     * @return array{ok: bool, reason: string}
     */
    private function checkPtkpConsistency(string $answer, array $legalOptions, array $nextSteps): array
    {
        $texts = array_merge([$answer], $legalOptions, $nextSteps);
        $bindPattern = '/(?<![A-Za-z0-9\/])(K\/I\/[0-3]|TK\/[0-3]|K\/[0-3])(?![A-Za-z0-9\/])(?:\s*\(([^()]{1,45})\))?\s*(?:=|adalah|sebesar|yaitu|senilai|bernilai|berjumlah|is|equals|at|:|-|–|—)\s*(?:sebesar\s+|total\s+)?(?:Rp\.?\s*|IDR\s*)(\d{1,3}(?:[.,]\d{3})+(?:[.,]00)?|\d+(?:[.,]\d+)?\s*(?:juta|jt|million|m\b))(\s*(?:\/|per\s+)(?:bulan|bln|month|mo)\b)?/iu';
        $skipParenPattern = '/(?:tambahan|plus|ditambah|gaji|omzet|laba|penghasilan|salary|revenue|income)/iu';

        foreach ($texts as $text) {
            // Rule B: Semantic acronym inversion check
            if (
                preg_match('/(?<![A-Za-z0-9\/])(TK\/[0-3])\s*\(\s*(?:status\s+)?(?:kawin|menikah|married)\b/iu', $text, $m) === 1
                || preg_match('/(?<![A-Za-z0-9\/])(TK\/[0-3])\s+(?:adalah|berarti|artinya|merupakan|untuk\s+wajib\s+pajak|stands\s+for|means|is\s+for)\s+(?:status\s+)?(?:wajib\s+pajak\s+)?(?:kawin|menikah|married)\b/iu', $text, $m) === 1
            ) {
                return ['ok' => false, 'reason' => 'ptkp_status_contradiction:' . strtoupper($m[1])];
            }

            if (
                preg_match('/(?<![A-Za-z0-9\/])(K\/(?:I\/)?[0-3])\s*\(\s*(?:tidak\s+kawin|belum\s+kawin|lajang|unmarried|single)\b/iu', $text, $m) === 1
                || preg_match('/(?<![A-Za-z0-9\/])(K\/(?:I\/)?[0-3])\s+(?:adalah|berarti|artinya|merupakan|stands\s+for|means)\s+(?:status\s+)?(?:wajib\s+pajak\s+)?(?:tidak\s+kawin|belum\s+kawin|lajang|unmarried|single)\b/iu', $text, $m) === 1
            ) {
                return ['ok' => false, 'reason' => 'ptkp_status_contradiction:' . strtoupper($m[1])];
            }

            // Rule A: Direct PTKP code-to-amount binding check per clause
            $segments = preg_split('/(?<!\d)\.(?!\d)|[;\r\n!?]+/u', $text);
            if (!is_array($segments)) {
                $segments = [$text];
            }
            foreach ($segments as $segment) {
                if (preg_match_all($bindPattern, $segment, $matches, PREG_SET_ORDER) < 1) {
                    continue;
                }
                foreach ($matches as $match) {
                    $paren = $match[2] ?? '';
                    if ($paren !== '' && preg_match($skipParenPattern, $paren) === 1) {
                        continue;
                    }
                    $code = strtoupper($match[1]);
                    if (!isset($this->ptkpMap[$code])) {
                        continue;
                    }
                    $parsed = $this->parseIdrAmount($match[3]);
                    if ($parsed === null) {
                        continue;
                    }
                    $expected = $this->ptkpMap[$code];
                    $isMonthly = isset($match[4]) && trim($match[4]) !== '';
                    $targetExpected = $isMonthly ? intdiv($expected, 12) : $expected;
                    if ($parsed !== $targetExpected) {
                        return ['ok' => false, 'reason' => 'ptkp_amount_mismatch:' . $code . ':' . $parsed];
                    }
                }
            }
        }

        // Rule C: Single-code "total PTKP" consistency check
        $fullText = implode("\n", $texts);
        if (preg_match_all('/(?<![A-Za-z0-9\/])(K\/I\/[0-3]|TK\/[0-3]|K\/[0-3])(?![A-Za-z0-9\/])/i', $fullText, $codeMatches) >= 1) {
            $distinctCodes = [];
            foreach ($codeMatches[1] as $rawCode) {
                $distinctCodes[strtoupper($rawCode)] = true;
            }
            if (count($distinctCodes) === 1) {
                $singleCode = (string) array_key_first($distinctCodes);
                if (isset($this->ptkpMap[$singleCode])) {
                    $expected = $this->ptkpMap[$singleCode];
                    if (preg_match_all('/(?:total\s+ptkp)\s+(?:adalah|sebesar|yaitu|=|is|equals)\s*(?:Rp\.?\s*|IDR\s*)(\d{1,3}(?:[.,]\d{3})+(?:[.,]00)?|\d+(?:[.,]\d+)?\s*(?:juta|jt|million|m\b))(\s*(?:\/|per\s+)(?:bulan|bln|month|mo)\b)?/iu', $fullText, $tMatches, PREG_SET_ORDER) >= 1) {
                        foreach ($tMatches as $tMatch) {
                            $parsed = $this->parseIdrAmount($tMatch[1]);
                            if ($parsed === null) {
                                continue;
                            }
                            $isMonthly = isset($tMatch[2]) && trim($tMatch[2]) !== '';
                            $targetExpected = $isMonthly ? intdiv($expected, 12) : $expected;
                            if ($parsed !== $targetExpected) {
                                return ['ok' => false, 'reason' => 'ptkp_total_mismatch:' . $singleCode . ':' . $parsed];
                            }
                        }
                    }
                }
            }
        }

        return ['ok' => true, 'reason' => 'ok'];
    }

    private function parseIdrAmount(string $raw): ?int
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*(?:juta|jt|million|m)$/iu', $trimmed, $m) === 1) {
            $num = (float) str_replace(',', '.', $m[1]);
            return (int) round($num * 1000000.0);
        }

        $withoutDecimals = preg_replace('/[.,]00$/', '', $trimmed);
        $digitsOnly = preg_replace('/[.,]/', '', (string) $withoutDecimals);
        if ($digitsOnly === null || $digitsOnly === '' || !ctype_digit($digitsOnly)) {
            return null;
        }

        return (int) $digitsOnly;
    }

    /**
     * @param array<int|string, mixed> $items
     * @return string[]
     */
    private function sanitizeStringList(array $items, int $maxItems, int $maxItemLen): array
    {
        $out = [];
        foreach ($items as $item) {
            if (!is_string($item) && !is_numeric($item)) {
                continue;
            }
            $s = trim((string) $item);
            if ($s === '') {
                continue;
            }
            if (mb_strlen($s, 'UTF-8') > $maxItemLen) {
                $s = mb_substr($s, 0, $maxItemLen, 'UTF-8');
            }
            $out[] = $s;
            if (count($out) >= $maxItems) {
                break;
            }
        }
        return $out;
    }
}
