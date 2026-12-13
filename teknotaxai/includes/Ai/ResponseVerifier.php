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
