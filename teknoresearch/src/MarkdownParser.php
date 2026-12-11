<?php
/**
 * TeknoResearch — Strict XSS-Safe Native Markdown Parser (PHP 8.3-strict)
 *
 * Seluruh input di-escape terlebih dahulu dan hanya subset Markdown akademik
 * yang diizinkan (tanpa HTML mentah, tanpa script/event handler, tanpa skema URL berbahaya).
 */

declare(strict_types=1);

final class MarkdownParser
{
    public static function toHtml(string $markdown): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($markdown));
        if ($normalized === '') {
            return '';
        }

        $lines = explode("\n", $normalized);
        $html = [];
        $count = count($lines);
        $i = 0;

        while ($i < $count) {
            $line = $lines[$i];
            $trimmed = trim($line);

            if ($trimmed === '') {
                $i++;
                continue;
            }

            // 1. Fenced code block ```lang
            if (str_starts_with($trimmed, '```')) {
                $lang = tr_slugify(substr($trimmed, 3));
                $codeLines = [];
                $i++;
                while ($i < $count && !str_starts_with(trim($lines[$i]), '```')) {
                    $codeLines[] = $lines[$i];
                    $i++;
                }
                if ($i < $count && str_starts_with(trim($lines[$i]), '```')) {
                    $i++;
                }
                $langAttr = $lang !== '' ? ' data-lang="' . tr_e($lang) . '"' : '';
                $html[] = '<pre class="tr-code"><code' . $langAttr . '>' . tr_e(implode("\n", $codeLines)) . '</code></pre>';
                continue;
            }

            // 2. Headings (# downgraded to h2 so page preserves single H1)
            if (preg_match('/^(#{1,4})\s+(.+)$/', $trimmed, $m) === 1) {
                $level = strlen($m[1]);
                $tagLevel = $level <= 2 ? 2 : ($level === 3 ? 3 : 4);
                $rawHeading = trim($m[2]);
                $id = tr_slugify($rawHeading);
                $idAttr = $id !== '' ? ' id="' . tr_e($id) . '"' : '';
                $html[] = '<h' . $tagLevel . $idAttr . '>' . self::parseInline($rawHeading) . '</h' . $tagLevel . '>';
                $i++;
                continue;
            }

            // 3. Horizontal rule
            if (preg_match('/^(-{3,}|\*{3,})$/', $trimmed) === 1) {
                $html[] = '<hr class="my-8 border-stone-200">';
                $i++;
                continue;
            }

            // 4. Blockquote
            if (str_starts_with($trimmed, '>')) {
                $quoteLines = [];
                while ($i < $count && str_starts_with(trim($lines[$i]), '>')) {
                    $quoteLines[] = ltrim(substr(trim($lines[$i]), 1));
                    $i++;
                }
                $html[] = '<blockquote><p>' . self::parseInline(implode(' ', $quoteLines)) . '</p></blockquote>';
                continue;
            }

            // 5. GFM Table
            if (str_contains($trimmed, '|') && ($i + 1) < $count && preg_match('/^\s*\|?[\s:\-|]+\|[\s:\-|]*$/', $lines[$i + 1]) === 1) {
                $headers = self::splitTableRow($trimmed);
                $i += 2; // Skip header and separator
                $rows = [];
                while ($i < $count && trim($lines[$i]) !== '' && str_contains($lines[$i], '|')) {
                    $rows[] = self::splitTableRow(trim($lines[$i]));
                    $i++;
                }
                $table = '<div class="tr-table-wrap"><table><thead><tr>';
                foreach ($headers as $cell) {
                    $table .= '<th>' . self::parseInline($cell) . '</th>';
                }
                $table .= '</tr></thead><tbody>';
                foreach ($rows as $row) {
                    $table .= '<tr>';
                    for ($col = 0; $col < count($headers); $col++) {
                        $val = $row[$col] ?? '';
                        $table .= '<td>' . self::parseInline($val) . '</td>';
                    }
                    $table .= '</tr>';
                }
                $table .= '</tbody></table></div>';
                $html[] = $table;
                continue;
            }

            // 6. Unordered List
            if (preg_match('/^[-*+]\s+(.+)$/', $trimmed) === 1) {
                $items = [];
                while ($i < $count && preg_match('/^\s*[-*+]\s+(.+)$/', $lines[$i], $lm) === 1) {
                    $items[] = '<li>' . self::parseInline(trim($lm[1])) . '</li>';
                    $i++;
                }
                $html[] = '<ul>' . implode('', $items) . '</ul>';
                continue;
            }

            // 7. Ordered List
            if (preg_match('/^\d+\.\s+(.+)$/', $trimmed) === 1) {
                $items = [];
                while ($i < $count && preg_match('/^\s*\d+\.\s+(.+)$/', $lines[$i], $lm) === 1) {
                    $items[] = '<li>' . self::parseInline(trim($lm[1])) . '</li>';
                    $i++;
                }
                $html[] = '<ol>' . implode('', $items) . '</ol>';
                continue;
            }

            // 8. Paragraph
            $paraLines = [];
            while ($i < $count) {
                $curr = trim($lines[$i]);
                if (
                    $curr === '' ||
                    str_starts_with($curr, '```') ||
                    str_starts_with($curr, '>') ||
                    preg_match('/^#{1,4}\s+/', $curr) === 1 ||
                    preg_match('/^[-*+]\s+/', $curr) === 1 ||
                    preg_match('/^\d+\.\s+/', $curr) === 1 ||
                    preg_match('/^(-{3,}|\*{3,})$/', $curr) === 1
                ) {
                    break;
                }
                $paraLines[] = $curr;
                $i++;
            }
            $html[] = '<p>' . self::parseInline(implode(' ', $paraLines)) . '</p>';
        }

        return implode("\n", $html);
    }

    /**
     * @return list<array{id: string, title: string}>
     */
    public static function extractHeadings(string $markdown): array
    {
        $headings = [];
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $markdown));
        $inCode = false;
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (str_starts_with($trimmed, '```')) {
                $inCode = !$inCode;
                continue;
            }
            if ($inCode) {
                continue;
            }
            if (preg_match('/^##\s+(.+)$/', $trimmed, $m) === 1) {
                $title = trim($m[1]);
                $id = tr_slugify($title);
                if ($id !== '') {
                    $headings[] = ['id' => $id, 'title' => $title];
                }
            }
        }
        return $headings;
    }

    /**
     * @return list<string>
     */
    private static function splitTableRow(string $row): array
    {
        $row = trim($row, " \t|");
        $parts = explode('|', $row);
        return array_map(static fn (string $c): string => trim($c), $parts);
    }

    private static function parseInline(string $text): string
    {
        $codeStore = [];
        $masked = preg_replace_callback('/`([^`]+)`/', static function (array $m) use (&$codeStore): string {
            $token = '@@TRCODE' . count($codeStore) . '@@';
            $codeStore[$token] = '<code>' . tr_e($m[1]) . '</code>';
            return $token;
        }, $text) ?? $text;

        $escaped = tr_e($masked);

        // Safe links: only http://, https://, or relative /path
        $escaped = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)\s]+)\)/',
            static function (array $m): string {
                $label = $m[1];
                $rawUrl = html_entity_decode($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $trimmedUrl = trim($rawUrl);
                if (preg_match('#^(https?://|/)#i', $trimmedUrl) !== 1) {
                    return $label;
                }
                $isExternal = str_starts_with(strtolower($trimmedUrl), 'http');
                $attrs = $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
                return '<a href="' . tr_e($trimmedUrl) . '"' . $attrs . '>' . $label . '</a>';
            },
            $escaped
        ) ?? $escaped;

        // Bold **text** and Italic *text*
        $escaped = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $escaped) ?? $escaped;
        $escaped = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $escaped) ?? $escaped;

        if (count($codeStore) > 0) {
            $escaped = strtr($escaped, $codeStore);
        }
        return $escaped;
    }
}
