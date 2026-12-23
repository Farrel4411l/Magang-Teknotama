<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — SSR HTML Helpers & Escaping
 */

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function kasirkuInitialChar(string $name, string $fallback = 'K'): string
{
    $clean = trim($name);
    if ($clean === '') {
        return $fallback;
    }
    if (function_exists('mb_substr') && function_exists('mb_strtoupper')) {
        return mb_strtoupper(mb_substr($clean, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return strtoupper(substr($clean, 0, 1));
}

function kasirkuJsonEncodeSafe($data): string
{
    $encoded = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    return $encoded === false ? '{}' : $encoded;
}

function kasirkuRenderHeadMeta(string $title, string $cssFile): void
{
    $v = KASIRKU_ASSET_VER;
    $csrf = e(kasirkuCsrfToken());
    echo "<!DOCTYPE html>\n";
    echo "<html lang=\"id\">\n";
    echo "<head>\n";
    echo "  <meta charset=\"UTF-8\" />\n";
    echo "  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\" />\n";
    echo "  <meta name=\"theme-color\" content=\"#006A60\" />\n";
    echo "  <meta name=\"robots\" content=\"noindex, nofollow, noarchive\" />\n";
    echo "  <meta name=\"kasirku-csrf\" content=\"{$csrf}\" />\n";
    echo "  <title>" . e($title) . "</title>\n";
    echo "  <link rel=\"stylesheet\" href=\"" . e($cssFile) . "?v={$v}\" />\n";
    echo "</head>\n";
}

function kasirkuRenderBrandIcon(): string
{
    return '<div class="brand-icon" aria-hidden="true">'
        . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
        . '<rect x="2" y="4" width="20" height="16" rx="3"></rect>'
        . '<path d="M2 10h20"></path>'
        . '<path d="M7 15h.01"></path>'
        . '<path d="M11 15h6"></path>'
        . '</svg></div>';
}

function kasirkuRenderLangSwitch(string $id): string
{
    $safeId = e($id);
    return "<div id=\"{$safeId}\" class=\"lang-switch\" role=\"group\" aria-label=\"Pilihan Bahasa\">"
        . '<button type="button" class="lang-btn active" data-lang="id" aria-pressed="true">ID</button>'
        . '<button type="button" class="lang-btn" data-lang="en" aria-pressed="false">EN</button>'
        . '</div>';
}

function kasirkuRenderThemeButton(string $btnId, string $sunId, string $moonId): string
{
    return '<button id="' . e($btnId) . '" class="btn-icon-ghost" type="button" title="Ganti Tema Terang / Gelap" data-i18n-title="theme.toggleTitle" aria-label="Ganti Tema">'
        . '<svg id="' . e($sunId) . '" class="hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
        . '<circle cx="12" cy="12" r="5"></circle>'
        . '<line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line>'
        . '<line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>'
        . '<line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line>'
        . '<line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>'
        . '</svg>'
        . '<svg id="' . e($moonId) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
        . '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>'
        . '</svg></button>';
}

function kasirkuRenderBootScript(array $payload): void
{
    echo '<script id="phpBootData" type="application/json">' . kasirkuJsonEncodeSafe($payload) . "</script>\n";
}
