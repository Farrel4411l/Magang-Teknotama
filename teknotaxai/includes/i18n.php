<?php
/**
 * TeknoTaxAI — Bilingual i18n, Route URL Builder & Asset Cache-Buster Helpers (PHP 8.3-strict)
 */

declare(strict_types=1);

/**
 * Load translation dictionary for the given language ('id' or 'en').
 *
 * @return array<string, string>
 */
function ttx_load_lang(string $lang): array
{
    static $cache = [];
    $code = ($lang === 'en') ? 'en' : 'id';
    if (isset($cache[$code])) {
        return $cache[$code];
    }

    $path = TTX_ROOT . '/lang/' . $code . '.php';
    $dict = is_file($path) ? require $path : [];
    $cache[$code] = is_array($dict) ? $dict : [];
    return $cache[$code];
}

/**
 * Translate dictionary key with optional placeholder replacements ({key}).
 *
 * @param array<string, string|int|float> $vars
 */
function ttx_t(string $key, string $lang = 'id', array $vars = []): string
{
    $dict = ttx_load_lang($lang);
    $text = $dict[$key] ?? (ttx_load_lang('id')[$key] ?? $key);
    if ($vars !== []) {
        $replace = [];
        foreach ($vars as $k => $v) {
            $replace['{' . $k . '}'] = (string) $v;
        }
        $text = strtr($text, $replace);
    }
    return $text;
}

/**
 * Return root-relative URL (starting with /teknotaxai/...) for a named route & language.
 */
function ttx_route_url(string $routeKey, string $lang = 'id'): string
{
    $cfg = ttx_app_config();
    $base = rtrim((string) ($cfg['base_path'] ?? '/teknotaxai'), '/');
    $code = ($lang === 'en') ? 'en' : 'id';
    $routes = $cfg['routes'] ?? [];

    if (isset($routes[$routeKey][$code])) {
        return $base . $routes[$routeKey][$code];
    }
    return $base . ($code === 'en' ? '/en/' : '/');
}

/**
 * Return absolute canonical URL (https://teknotama.com/teknotaxai/...) for SEO & hreflang.
 */
function ttx_canonical_url(string $routeKey, string $lang = 'id'): string
{
    $cfg = ttx_app_config();
    $origin = rtrim((string) ($cfg['canonical_origin'] ?? 'https://teknotama.com'), '/');
    return $origin . ttx_route_url($routeKey, $lang);
}

/**
 * Return root-relative URL for the alternate language of the current route.
 */
function ttx_switch_lang_url(string $routeKey, string $currentLang): string
{
    $targetLang = ($currentLang === 'en') ? 'id' : 'en';
    return ttx_route_url($routeKey, $targetLang);
}

/**
 * Return root-relative asset URL (/teknotaxai/assets/...) with deterministic MD5 cache-buster.
 */
function ttx_asset(string $relativePath): string
{
    $cfg = ttx_app_config();
    $base = rtrim((string) ($cfg['base_path'] ?? '/teknotaxai'), '/');
    $clean = ltrim($relativePath, '/');
    $fullPath = TTX_ROOT . '/assets/' . $clean;
    $hash = is_file($fullPath) ? substr((string) md5_file($fullPath), 0, 10) : '1';
    return $base . '/assets/' . $clean . '?v=' . $hash;
}

/**
 * Format Rupiah integer/float consistently.
 */
function ttx_format_idr(int|float $amount): string
{
    $rounded = (int) round($amount);
    $sign = $rounded < 0 ? '-' : '';
    return $sign . 'Rp ' . number_format(abs($rounded), 0, ',', '.');
}
