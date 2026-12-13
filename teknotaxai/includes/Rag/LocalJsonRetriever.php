<?php
/**
 * TeknoTaxAI — Time-Aware Local JSON Legal Retriever with Bilingual Synonym Expansion (PHP 8.3-strict)
 *
 * Nol ketergantungan eksternal (latensi < 5ms). Menyaring status='active' serta rentang
 * effective_date / expiry_date dan mendeteksi regulasi dicabut (superseded_by).
 */

declare(strict_types=1);

namespace TeknoTaxAI\Rag;

final class LocalJsonRetriever implements LegalRetrieverInterface
{
    private const HIERARCHY_WEIGHTS = [
        'UU'  => 5,
        'PP'  => 4,
        'PMK' => 3,
        'PER' => 2,
        'SE'  => 1,
    ];

    /**
     * Kelompok sinonim awam dwibahasa ID <-> EN agar pencarian non-teknis tetap akurat.
     *
     * @var array<int, string[]>
     */
    private const SYNONYM_GROUPS = [
        ['omzet', 'peredaran bruto', 'revenue', 'turnover', 'penjualan kotor', 'gross receipts'],
        ['umkm', '0,5%', '0.5%', 'pp 55', 'pp 20/2026', 'pp 20', 'msme', 'final tax', 'pph final'],
        ['dividen', 'dividend', 'reinvestasi', 'reinvest', 'tax-free', 'bebas pajak', 'pmk 18'],
        ['gaji', 'salary', 'pph 21', 'direktur', 'director', 'biaya jabatan', 'pmk 168', 'ter'],
        ['pkp', 'ppn', 'vat', 'pengukuhan', '11%', '12%', 'dpp nilai lain', 'pmk 164', 'pmk 131', 'pmk 81', 'coretax'],
        ['natura', 'kenikmatan', 'benefit in kind', 'pmk 66', 'bingkisan', 'makan'],
        ['cv', 'prive', 'sekutu', 'komanditer', 'partner withdrawal'],
        ['pt perorangan', 'perseroan perorangan', 'single member llc', 'umk', '15 miliar'],
        ['pma', 'foreign owned', 'pt', 'perseroan terbatas', 'corporate tax', 'pph badan', '31e', '11%', '22%'],
        ['nppn', 'norma', 'klu', 'pencatatan', 'per-17', 'pekerjaan bebas', 'freelancer', 'dokter', 'pengacara', 'konsultan'],
        ['deductible', 'biaya', 'koreksi fiskal', 'non-deductible', 'entertainment', 'nominatif', 'suap', 'bribe', '20a'],
        ['ptkp', 'tk/0', 'k/0', 'istri', 'tanggungan', 'pmk 101'],
        ['pp 23', 'pp 23/2018', 'pmk 197', '197/2013', 'dicabut', 'revoked'],
    ];

    private string $jsonPath;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $docsCache = null;

    public function __construct(?string $jsonPath = null)
    {
        $this->jsonPath = $jsonPath ?? (TTX_ROOT . '/knowledge/regulations.json');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllDocuments(): array
    {
        if ($this->docsCache !== null) {
            return $this->docsCache;
        }
        if (!is_file($this->jsonPath) || !is_readable($this->jsonPath)) {
            $this->docsCache = [];
            return $this->docsCache;
        }
        $decoded = json_decode((string) file_get_contents($this->jsonPath), true);
        $this->docsCache = is_array($decoded) && isset($decoded['regulations']) && is_array($decoded['regulations'])
            ? $decoded['regulations']
            : [];
        return $this->docsCache;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveDocuments(?string $asOfDate = null): array
    {
        $date = $this->normalizeDate($asOfDate);
        $active = [];
        foreach ($this->getAllDocuments() as $doc) {
            if (!$this->isDocumentActive($doc, $date)) {
                continue;
            }
            $active[] = $doc;
        }
        return $active;
    }

    /**
     * @param array{limit?: int, lang?: string, as_of_date?: string, entity_type?: string, category?: string} $options
     * @return array<int, array<string, mixed>>
     */
    public function retrieve(string $query, array $options = []): array
    {
        $limit = max(1, min(20, (int) ($options['limit'] ?? 5)));
        $asOfDate = $this->normalizeDate($options['as_of_date'] ?? null);
        $entityFilter = isset($options['entity_type']) ? strtolower(trim((string) $options['entity_type'])) : '';
        $catFilter = isset($options['category']) ? strtolower(trim((string) $options['category'])) : '';

        $activeDocs = $this->getActiveDocuments($asOfDate);
        $expandedTerms = $this->expandQueryTerms($query);

        $scored = [];
        foreach ($activeDocs as $doc) {
            if ($catFilter !== '' && $catFilter !== 'all' && strtolower((string) ($doc['category'] ?? '')) !== $catFilter) {
                continue;
            }
            if ($entityFilter !== '' && isset($doc['applicable_entities']) && is_array($doc['applicable_entities'])) {
                $entities = array_map('strtolower', array_map('strval', $doc['applicable_entities']));
                if (!in_array('all', $entities, true) && !in_array($entityFilter, $entities, true)) {
                    continue;
                }
            }

            $score = $this->scoreDocument($doc, $query, $expandedTerms);
            if ($score <= 0 && count($expandedTerms) > 0 && trim($query) !== '') {
                continue;
            }

            $doc['_score'] = $score;
            $scored[] = $doc;
        }

        usort($scored, function (array $a, array $b): int {
            $cmpScore = ($b['_score'] ?? 0) <=> ($a['_score'] ?? 0);
            if ($cmpScore !== 0) {
                return $cmpScore;
            }
            $wA = self::HIERARCHY_WEIGHTS[strtoupper((string) ($a['hierarchy_level'] ?? ''))] ?? 0;
            $wB = self::HIERARCHY_WEIGHTS[strtoupper((string) ($b['hierarchy_level'] ?? ''))] ?? 0;
            if ($wA !== $wB) {
                return $wB <=> $wA;
            }
            return strcmp((string) ($b['effective_date'] ?? ''), (string) ($a['effective_date'] ?? ''));
        });

        return array_slice($scored, 0, $limit);
    }

    /**
     * @param string[] $ids
     * @return array<int, array<string, mixed>>
     */
    public function findByIds(array $ids, ?string $asOfDate = null): array
    {
        $date = $this->normalizeDate($asOfDate);
        $byId = [];
        foreach ($this->getAllDocuments() as $doc) {
            if (isset($doc['id']) && $this->isDocumentActive($doc, $date)) {
                $byId[(string) $doc['id']] = $doc;
            }
        }

        $result = [];
        foreach ($ids as $id) {
            $key = trim((string) $id);
            if ($key !== '' && isset($byId[$key])) {
                $result[] = $byId[$key];
            }
        }
        return $result;
    }

    /**
     * @return array<int, array{revoked: array<string, mixed>, replacements: array<int, array<string, mixed>>}>
     */
    public function findRevokedNotices(string $query): array
    {
        $cleanQuery = strtolower(trim($query));
        if ($cleanQuery === '') {
            return [];
        }

        $activeById = [];
        $revokedDocs = [];
        $today = $this->normalizeDate(null);

        foreach ($this->getAllDocuments() as $doc) {
            $status = strtolower((string) ($doc['status'] ?? ''));
            if ($status === 'revoked' || $status === 'amended') {
                $revokedDocs[] = $doc;
            } elseif ($this->isDocumentActive($doc, $today) && isset($doc['id'])) {
                $activeById[(string) $doc['id']] = $doc;
            }
        }

        $notices = [];
        foreach ($revokedDocs as $rev) {
            $regId = strtolower((string) ($rev['regulation_id'] ?? ''));
            $regAlt = str_replace(['-', '/'], ' ', $regId);
            $matched = str_contains($cleanQuery, $regId) || str_contains($cleanQuery, $regAlt);

            if (!$matched && isset($rev['match_aliases']) && is_array($rev['match_aliases'])) {
                foreach ($rev['match_aliases'] as $alias) {
                    $al = strtolower(trim((string) $alias));
                    if ($al !== '' && str_contains($cleanQuery, $al)) {
                        $matched = true;
                        break;
                    }
                }
            }

            if ($matched) {
                $replacements = [];
                foreach (($rev['superseded_by'] ?? []) as $repId) {
                    $rid = (string) $repId;
                    if (isset($activeById[$rid])) {
                        $replacements[] = $activeById[$rid];
                    }
                }
                $notices[] = [
                    'revoked'      => $rev,
                    'replacements' => $replacements,
                ];
            }
        }

        return $notices;
    }

    /**
     * @param array<string, mixed> $doc
     */
    private function isDocumentActive(array $doc, string $asOfDate): bool
    {
        if (strtolower((string) ($doc['status'] ?? '')) !== 'active') {
            return false;
        }
        $eff = (string) ($doc['effective_date'] ?? '1900-01-01');
        $exp = $doc['expiry_date'] ?? null;

        if ($eff > $asOfDate) {
            return false;
        }
        if (is_string($exp) && $exp !== '' && $exp < $asOfDate) {
            return false;
        }
        return true;
    }

    /**
     * @return array<int, string>
     */
    private function expandQueryTerms(string $query): array
    {
        $low = strtolower(trim($query));
        if ($low === '') {
            return [];
        }

        $tokens = preg_split('/[\s,?!;:"\'()\[\]]+/', $low) ?: [];
        $terms = [];
        foreach ($tokens as $tok) {
            $clean = trim($tok, '.');
            if (strlen($clean) >= 2) {
                $terms[] = $clean;
            }
        }

        foreach (self::SYNONYM_GROUPS as $group) {
            $hit = false;
            foreach ($group as $phrase) {
                if (str_contains($low, $phrase)) {
                    $hit = true;
                    break;
                }
            }
            if ($hit) {
                foreach ($group as $phrase) {
                    $terms[] = $phrase;
                }
            }
        }

        return array_values(array_unique($terms));
    }

    /**
     * @param array<string, mixed> $doc
     * @param string[] $expandedTerms
     */
    private function scoreDocument(array $doc, string $rawQuery, array $expandedTerms): int
    {
        if (trim($rawQuery) === '') {
            return self::HIERARCHY_WEIGHTS[strtoupper((string) ($doc['hierarchy_level'] ?? ''))] ?? 1;
        }

        $regId = strtolower((string) ($doc['regulation_id'] ?? '') . ' ' . ($doc['article'] ?? ''));
        $titles = strtolower((string) ($doc['title_id'] ?? '') . ' ' . ($doc['title_en'] ?? ''));
        $keywords = strtolower(
            implode(' ', $doc['keywords_id'] ?? []) . ' ' .
            implode(' ', $doc['keywords_en'] ?? [])
        );
        $bodies = strtolower(
            (string) ($doc['summary_id'] ?? '') . ' ' .
            ($doc['summary_en'] ?? '') . ' ' .
            ($doc['rules_excerpt_official_id'] ?? '')
        );

        $score = 0;
        $rawLow = strtolower(trim($rawQuery));
        if ($rawLow !== '' && (str_contains($titles, $rawLow) || str_contains($regId, $rawLow))) {
            $score += 20;
        }

        foreach ($expandedTerms as $term) {
            if (str_contains($regId, $term)) {
                $score += 12;
            }
            if (str_contains($keywords, $term)) {
                $score += 8;
            }
            if (str_contains($titles, $term)) {
                $score += 6;
            }
            if (str_contains($bodies, $term)) {
                $score += 3;
            }
        }

        return $score;
    }

    private function normalizeDate(?string $date): string
    {
        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($date)) === 1) {
            return trim($date);
        }
        return date('Y-m-d');
    }
}
