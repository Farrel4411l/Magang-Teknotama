<?php
/**
 * TeknoResearch — Academic Citation Generator (APA, IEEE, & BibTeX) (PHP 8.3-strict)
 */

declare(strict_types=1);

final class CitationBuilder
{
    /**
     * @param array<string, mixed> $paper
     * @param list<array<string, mixed>> $authors
     * @return array{apa: string, ieee: string, bibtex: string, bibtex_key: string}
     */
    public static function buildAll(array $paper, array $authors): array
    {
        $slug = (string) ($paper['slug'] ?? 'publication');
        $title = trim((string) ($paper['title'] ?? 'Untitled Publication'));
        $pubDate = (string) ($paper['published_date'] ?? date('Y-m-d'));
        $ts = strtotime($pubDate);
        $year = $ts !== false ? date('Y', $ts) : date('Y');
        $monthShort = $ts !== false ? date('M', $ts) : 'Jan';
        $monthNum = $ts !== false ? date('n', $ts) : '1';
        $publisher = trim((string) ($paper['publisher'] ?? TR_ORG_NAME));
        $typeLabel = tr_doc_type_label((string) ($paper['type'] ?? 'technical-whitepaper'), 'en');
        $identifier = trim((string) ($paper['identifier'] ?? ''));
        $version = trim((string) ($paper['version'] ?? '1.0'));
        $doi = trim((string) ($paper['doi'] ?? ''));
        $abstractUrl = tr_lang_url('en', 'papers/' . $slug, true);
        $pdfUrl = tr_url('papers/' . $slug . '/paper.pdf', true);

        $apaAuthors = self::formatApaAuthors($authors);
        $ieeeAuthors = self::formatIeeeAuthors($authors);
        $bibAuthors = self::formatBibAuthors($authors);

        $metaParts = [$typeLabel];
        if ($identifier !== '') {
            $metaParts[] = $identifier;
        }
        if ($version !== '') {
            $metaParts[] = 'v' . $version;
        }
        $locator = $doi !== '' ? ('https://doi.org/' . $doi) : $abstractUrl;

        $apa = sprintf(
            '%s (%s). %s (%s). %s. %s',
            $apaAuthors,
            $year,
            rtrim($title, '.'),
            implode(', ', $metaParts),
            rtrim($publisher, '.'),
            $locator
        );

        $ieeeMonth = $monthShort === 'May' ? 'May' : ($monthShort . '.');
        $ieee = sprintf(
            '[1] %s, "%s," %s%s, %s %s. [Online]. Available: %s',
            $ieeeAuthors,
            rtrim($title, '.'),
            $publisher,
            $identifier !== '' ? (', Rep. ' . $identifier) : '',
            $ieeeMonth,
            $year,
            $abstractUrl
        );
        if ($doi !== '') {
            $ieee .= ', doi: ' . $doi . '.';
        }

        $firstAuthorToken = self::firstAuthorKeyToken($authors);
        $titleWords = preg_split('/[^a-z0-9]+/i', strtolower($title), -1, PREG_SPLIT_NO_EMPTY);
        $titleWord = is_array($titleWords) && count($titleWords) > 0 ? $titleWords[0] : 'research';
        $bibKey = preg_replace('/[^a-z0-9]/', '', $firstAuthorToken . $year . $titleWord) ?? ('teknotama' . $year);

        $bibType = match ((string) ($paper['type'] ?? '')) {
            'academic-paper' => 'article',
            'preprint' => 'misc',
            default => 'techreport',
        };

        $bibLines = [
            '@' . $bibType . '{' . $bibKey . ',',
            '  author      = {' . self::cleanBibValue($bibAuthors) . '},',
            '  title       = {' . self::cleanBibValue($title) . '},',
        ];
        if ($bibType === 'techreport') {
            $bibLines[] = '  institution = {' . self::cleanBibValue($publisher) . '},';
        } else {
            $bibLines[] = '  publisher   = {' . self::cleanBibValue($publisher) . '},';
        }
        $bibLines[] = '  year        = {' . $year . '},';
        $bibLines[] = '  month       = {' . strtolower($monthShort) . '},';
        if ($identifier !== '') {
            $bibLines[] = '  number      = {' . self::cleanBibValue($identifier) . '},';
        }
        if ($doi !== '') {
            $bibLines[] = '  doi         = {' . self::cleanBibValue($doi) . '},';
        }
        $bibLines[] = '  url         = {' . $abstractUrl . '},';
        $bibLines[] = '  note        = {Type: ' . self::cleanBibValue($typeLabel) . '; PDF: ' . $pdfUrl . '},';
        $bibLines[] = '  key_month   = {' . $monthNum . '}';
        $bibLines[] = '}';

        return [
            'apa'        => $apa,
            'ieee'       => $ieee,
            'bibtex'     => implode("\n", $bibLines),
            'bibtex_key' => $bibKey,
        ];
    }

    /**
     * @param list<array<string, mixed>> $authors
     */
    private static function formatApaAuthors(array $authors): string
    {
        if (count($authors) === 0) {
            return TR_ORG_NAME;
        }
        $formatted = [];
        foreach ($authors as $author) {
            $formatted[] = self::formatSingleApaName($author);
        }
        if (count($formatted) === 1) {
            return $formatted[0];
        }
        if (count($formatted) === 2) {
            return $formatted[0] . ', & ' . $formatted[1];
        }
        $last = array_pop($formatted);
        return implode(', ', $formatted) . ', & ' . $last;
    }

    /**
     * @param list<array<string, mixed>> $authors
     */
    private static function formatIeeeAuthors(array $authors): string
    {
        if (count($authors) === 0) {
            return TR_ORG_NAME;
        }
        $formatted = [];
        foreach ($authors as $author) {
            $formatted[] = self::formatSingleIeeeName($author);
        }
        if (count($formatted) === 1) {
            return $formatted[0];
        }
        if (count($formatted) === 2) {
            return $formatted[0] . ' and ' . $formatted[1];
        }
        $last = array_pop($formatted);
        return implode(', ', $formatted) . ', and ' . $last;
    }

    /**
     * @param list<array<string, mixed>> $authors
     */
    private static function formatBibAuthors(array $authors): string
    {
        if (count($authors) === 0) {
            return '{' . TR_ORG_NAME . '}';
        }
        $parts = [];
        foreach ($authors as $author) {
            $name = trim((string) ($author['name'] ?? TR_ORG_NAME));
            if (self::isGroupName($author)) {
                $parts[] = '{' . $name . '}';
            } else {
                $parts[] = $name;
            }
        }
        return implode(' and ', $parts);
    }

    /**
     * @param array<string, mixed> $author
     */
    private static function formatSingleApaName(array $author): string
    {
        $name = trim((string) ($author['name'] ?? TR_ORG_NAME));
        if (self::isGroupName($author)) {
            return $name;
        }
        $tokens = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($tokens) || count($tokens) < 2) {
            return $name;
        }
        $surname = array_pop($tokens);
        $initials = array_map(static fn (string $t): string => strtoupper(mb_substr($t, 0, 1, 'UTF-8')) . '.', $tokens);
        return $surname . ', ' . implode(' ', $initials);
    }

    /**
     * @param array<string, mixed> $author
     */
    private static function formatSingleIeeeName(array $author): string
    {
        $name = trim((string) ($author['name'] ?? TR_ORG_NAME));
        if (self::isGroupName($author)) {
            return $name;
        }
        $tokens = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($tokens) || count($tokens) < 2) {
            return $name;
        }
        $surname = array_pop($tokens);
        $initials = array_map(static fn (string $t): string => strtoupper(mb_substr($t, 0, 1, 'UTF-8')) . '.', $tokens);
        return implode(' ', $initials) . ' ' . $surname;
    }

    /**
     * @param array<string, mixed> $author
     */
    private static function isGroupName(array $author): bool
    {
        if (!empty($author['is_organization'])) {
            return true;
        }
        $name = strtolower((string) ($author['name'] ?? ''));
        foreach (['group', 'team', 'lab', 'division', 'collective', 'pt ', 'teknotama', 'research'] as $marker) {
            if (str_contains($name, $marker)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param list<array<string, mixed>> $authors
     */
    private static function firstAuthorKeyToken(array $authors): string
    {
        if (count($authors) === 0) {
            return 'teknotama';
        }
        $first = $authors[0];
        $name = trim((string) ($first['name'] ?? 'teknotama'));
        $tokens = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($tokens) || count($tokens) === 0) {
            return 'teknotama';
        }
        if (self::isGroupName($first)) {
            return tr_slugify($tokens[0]);
        }
        return tr_slugify((string) end($tokens));
    }

    private static function cleanBibValue(string $value): string
    {
        $clean = str_replace(["\r", "\n", '{', '}'], [' ', ' ', '', ''], $value);
        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }
}
