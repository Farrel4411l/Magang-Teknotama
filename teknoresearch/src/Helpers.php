<?php
/**
 * TeknoResearch — Core Helper Utilities (PHP 8.3-strict)
 */

declare(strict_types=1);

function tr_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tr_slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-');
}

function tr_url(string $path = '', bool $absolute = false): string
{
    $clean = ltrim($path, '/');
    $rel = TR_BASE_PATH . ($clean !== '' ? '/' . $clean : '/');
    $rel = preg_replace('#/+#', '/', $rel) ?? $rel;
    if ($absolute) {
        return rtrim(TR_CANONICAL_ORIGIN, '/') . $rel;
    }
    return $rel;
}

function tr_lang_url(string $lang, string $subpath = '', bool $absolute = false): string
{
    $safeLang = in_array($lang, TR_SUPPORTED_LANGS, true) ? $lang : TR_DEFAULT_LANG;
    $clean = trim($subpath, '/');
    $relPath = $safeLang . '/' . ($clean !== '' ? $clean . '/' : '');
    return tr_url($relPath, $absolute);
}

function tr_asset(string $relativePath): string
{
    static $hashes = [];
    $clean = ltrim($relativePath, '/');
    if (!isset($hashes[$clean])) {
        $fullPath = TR_ROOT . '/' . $clean;
        $hashes[$clean] = is_file($fullPath) ? substr((string) md5_file($fullPath), 0, 10) : TR_APP_VERSION;
    }
    return tr_url($clean) . '?v=' . $hashes[$clean];
}

function tr_format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / 1048576, 2) . ' MB';
}

function tr_format_date(string $ymd, string $lang = 'en'): string
{
    $ts = strtotime($ymd);
    if ($ts === false) {
        return $ymd;
    }
    $monthsEn = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $monthsId = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $m = (int) date('n', $ts);
    $d = (int) date('j', $ts);
    $y = date('Y', $ts);
    $map = $lang === 'id' ? $monthsId : $monthsEn;
    $monthName = $map[$m] ?? date('M', $ts);
    return $lang === 'id' ? ($d . ' ' . $monthName . ' ' . $y) : ($monthName . ' ' . $d . ', ' . $y);
}

function tr_truncate(string $text, int $maxLength = 160): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    if (mb_strlen($text, 'UTF-8') <= $maxLength) {
        return $text;
    }
    $slice = mb_substr($text, 0, max(1, $maxLength - 1), 'UTF-8');
    $lastSpace = mb_strrpos($slice, ' ', 0, 'UTF-8');
    if ($lastSpace !== false && $lastSpace > (int) ($maxLength * 0.6)) {
        $slice = mb_substr($slice, 0, $lastSpace, 'UTF-8');
    }
    return rtrim($slice, " \t\n\r\0\x0B.,;:") . '…';
}

function tr_reading_time(string $markdown, string $abstract = ''): int
{
    $combined = trim($abstract . ' ' . strip_tags($markdown));
    $words = preg_split('/\s+/u', $combined, -1, PREG_SPLIT_NO_EMPTY);
    $count = is_array($words) ? count($words) : 0;
    return max(2, (int) ceil($count / 200));
}

function tr_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443;
}

function tr_is_local_dev(): bool
{
    if (defined('TR_FORCE_PROD_MODE') && TR_FORCE_PROD_MODE === true) {
        return false;
    }
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host) ?? $host;
    return in_array($host, ['localhost', '127.0.0.1', '[::1]', '::1'], true)
        || str_ends_with($host, '.local');
}

function tr_doc_type_label(string $type, string $lang = 'en'): string
{
    $types = TR_DOC_TYPES;
    if (isset($types[$type][$lang])) {
        return (string) $types[$type][$lang];
    }
    return $types['technical-whitepaper'][$lang] ?? 'Technical Whitepaper';
}

function tr_client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function tr_is_same_origin(): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return false;
    }
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    if ($origin !== '') {
        $parsedHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
        $parsedPort = parse_url($origin, PHP_URL_PORT);
        $originAuthority = $parsedHost . ($parsedPort ? ':' . $parsedPort : '');
        return $originAuthority === $host || $parsedHost === preg_replace('/:\d+$/', '', $host);
    }
    if ($referer !== '') {
        $parsedHost = strtolower((string) parse_url($referer, PHP_URL_HOST));
        $parsedPort = parse_url($referer, PHP_URL_PORT);
        $refAuthority = $parsedHost . ($parsedPort ? ':' . $parsedPort : '');
        return $refAuthority === $host || $parsedHost === preg_replace('/:\d+$/', '', $host);
    }
    return true; // Direct form submit without Origin header in non-CORS browsers
}

function tr_clean_text(mixed $value, int $maxLen = 500): string
{
    $str = trim((string) $value);
    $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $str) ?? $str;
    if (mb_strlen($str, 'UTF-8') > $maxLen) {
        $str = mb_substr($str, 0, $maxLen, 'UTF-8');
    }
    return $str;
}

function tr_clean_multiline(mixed $value, int $maxLen = 60000): string
{
    $str = str_replace(["\r\n", "\r"], "\n", trim((string) $value));
    $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $str) ?? $str;
    if (mb_strlen($str, 'UTF-8') > $maxLen) {
        $str = mb_substr($str, 0, $maxLen, 'UTF-8');
    }
    return $str;
}

function tr_valid_http_url(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $url)) {
        return '';
    }
    $valid = filter_var($url, FILTER_VALIDATE_URL);
    return is_string($valid) ? $valid : '';
}

function tr_icon(string $name, string $class = 'w-5 h-5'): string
{
    $cls = tr_e($class);
    $paths = [
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
        'copy' => '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
        'check' => '<polyline points="20 6 9 17 4 12"/>',
        'file-text' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
        'building' => '<rect width="16" height="20" x="4" y="2" rx="2" ry="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'arrow-up-right' => '<path d="M7 7h10v10"/><path d="M7 17 17 7"/>',
        'menu' => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
        'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'filter' => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        'book' => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20"/>',
        'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'trash' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'edit' => '<path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z"/>',
        'lock' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'log-out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'rss' => '<path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/>',
        'quote' => '<path d="M16 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/><path d="M5 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/>',
    ];
    $inner = $paths[$name] ?? $paths['file-text'];
    return '<svg class="' . $cls . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}
