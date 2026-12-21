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
     * Aturan cabutan dipisahkan ketat per topik (PP 23/2018 -> UMKM, PMK 197/2013 -> PKP).
     *
     * @var array<int, string[]>
     */
    private const SYNONYM_GROUPS = [
        ['omzet', 'peredaran bruto', 'revenue', 'turnover', 'penjualan kotor', 'gross receipts'],
        ['umkm', '0,5%', '0.5%', 'pp 55', 'pp 20/2026', 'pp 20', 'pp 23', 'pp 23/2018', 'msme', 'final tax', 'pph final'],
        ['dividen', 'dividend', 'reinvestasi', 'reinvest', 'tax-free', 'bebas pajak', 'pmk 18'],
        ['gaji', 'salary', 'pph 21', 'direktur', 'director', 'biaya jabatan', 'pmk 168', 'ter'],
        ['pkp', 'ppn', 'vat', 'pengukuhan', '11%', '12%', 'dpp nilai lain', 'pmk 164', 'pmk 131', 'pmk 81', 'pmk 197', 'pmk 197/2013', '197/2013', 'coretax'],
        ['natura', 'kenikmatan', 'benefit in kind', 'pmk 66', 'bingkisan', 'makan'],
        ['cv', 'prive', 'sekutu', 'komanditer', 'partner withdrawal'],
        ['pt perorangan', 'perseroan perorangan', 'single member llc', 'umk', '15 miliar'],
        ['pma', 'foreign owned', 'pt', 'perseroan terbatas', 'corporate tax', 'pph badan', '31e', '11%', '22%'],
        ['nppn', 'norma', 'klu', 'pencatatan', 'per-17', 'pekerjaan bebas', 'freelancer', 'dokter', 'pengacara', 'konsultan'],
        ['deductible', 'biaya', 'koreksi fiskal', 'non-deductible', 'entertainment', 'nominatif', 'suap', 'bribe', '20a'],
        ['ptkp', 'tk/0', 'k/0', 'istri', 'tanggungan', 'pmk 101'],
    ];

    /**
     * Awalan jenis peraturan / kata hubung umum yang tidak boleh mengotori skor teks bebas
     * saat kueri sudah memuat nomor aturan atau kata kunci spesifik.
     *
     * @var string[]
     */
    private const STATUTORY_PREFIX_TOKENS = [
        'uu', 'pp', 'pmk', 'per', 'se', 'no', 'nomor', 'tahun', 'ps', 'pasal', 'art', 'jo',
    ];

    /**
     * Kata penghubung umum ID/EN yang diabaikan dari token skor apabila ada kata kunci spesifik.
     *
     * @var string[]
     */
    private const QUERY_STOPWORDS = [
        'dan', 'atau', 'yang', 'untuk', 'pada', 'dari', 'dengan', 'bisa', 'boleh', 'masih',
        'apakah', 'saya', 'kami', 'jika', 'kalau', 'tidak', 'pakai', 'memakai', 'tentang',
        'the', 'and', 'for', 'can', 'how', 'are', 'with', 'from', 'that', 'this', 'under',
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
        $hasQuery = trim($query) !== '';

        // Revoked Replacement Boost: saat kueri menyebut aturan dicabut (mis. PP 23/2018 atau PMK 197/2013),
        // prioritaskan regulasi aktif penggantinya (superseded_by) ke peringkat teratas.
        $replacementBoostIds = [];
        if ($hasQuery) {
            foreach ($this->findRevokedNotices($query) as $notice) {
                foreach (($notice['replacements'] ?? []) as $rep) {
                    $repId = (string) ($rep['id'] ?? '');
                    if ($repId !== '') {
                        $replacementBoostIds[$repId] = true;
                    }
                }
            }
        }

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

            $docId = (string) ($doc['id'] ?? '');
            $isReplacement = $docId !== '' && isset($replacementBoostIds[$docId]);
            $score = $this->scoreDocument($doc, $query, $expandedTerms) + ($isReplacement ? 40 : 0);
            if ($score <= 0 && count($expandedTerms) > 0 && $hasQuery) {
                continue;
            }

            $doc['_score'] = $score;
            $doc['_is_replacement'] = $isReplacement;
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

        // Noise floor saat kueri spesifik menghasilkan kecocokan kuat (cegah 18/20 hasil meluber)
        if ($hasQuery && $scored !== []) {
            $topScore = (int) ($scored[0]['_score'] ?? 0);
            if ($topScore >= 30) {
                $minKeep = max(12, (int) floor($topScore * 0.25));
                $filtered = [];
                foreach ($scored as $row) {
                    if (!empty($row['_is_replacement']) || (int) ($row['_score'] ?? 0) >= $minKeep) {
                        $filtered[] = $row;
                    }
                }
                if ($filtered !== []) {
                    $scored = $filtered;
                }
            }
        }

        $sliced = array_slice($scored, 0, $limit);
        foreach ($sliced as &$item) {
            unset($item['_is_replacement']);
        }
        unset($item);

        return $sliced;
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
        $rawTokens = [];
        $specificTokens = [];

        foreach ($tokens as $tok) {
            $clean = trim($tok, '.');
            if (strlen($clean) < 2) {
                continue;
            }
            $rawTokens[] = $clean;
            if (
                !in_array($clean, self::STATUTORY_PREFIX_TOKENS, true)
                && !in_array($clean, self::QUERY_STOPWORDS, true)
            ) {
                $specificTokens[] = $clean;
            }
        }

        $terms = $specificTokens !== [] ? $specificTokens : $rawTokens;

        foreach (self::SYNONYM_GROUPS as $group) {
            $hit = false;
            foreach ($group as $phrase) {
                if ($this->containsTerm($low, $phrase)) {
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
        if ($rawLow !== '' && ($this->containsTerm($titles, $rawLow) || $this->containsTerm($regId, $rawLow))) {
            $score += 20;
        }

        foreach ($expandedTerms as $term) {
            $isPrefixOnly = in_array($term, self::STATUTORY_PREFIX_TOKENS, true);
            if ($this->containsTerm($regId, $term)) {
                $score += 12;
            }
            if ($isPrefixOnly) {
                continue;
            }
            if ($this->containsTerm($keywords, $term)) {
                $score += 8;
            }
            if ($this->containsTerm($titles, $term)) {
                $score += 6;
            }
            if ($this->containsTerm($bodies, $term)) {
                $score += 3;
            }
        }

        return $score;
    }

    /**
     * Word-boundary matching untuk token pendek alfanumerik (<= 4 karakter seperti pp, uu, cv, pt, pkp)
     * agar 'pp' tidak pernah cocok keliru dengan 'pph', 'ppn', atau 'hpp'.
     */
    private function containsTerm(string $haystack, string $term): bool
    {
        if ($term === '' || $haystack === '') {
            return false;
        }
        if (strlen($term) <= 4 && preg_match('/^[a-z0-9]+$/i', $term) === 1) {
            return preg_match('/(?<![a-z0-9])' . preg_quote($term, '/') . '(?![a-z0-9])/i', $haystack) === 1;
        }
        return str_contains($haystack, $term);
    }

    private function normalizeDate(?string $date): string
    {
        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($date)) === 1) {
            return trim($date);
        }
        return date('Y-m-d');
    }
}
