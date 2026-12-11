<?php
/**
 * TeknoResearch — Application Bootstrap & Template Renderer (PHP 8.3-strict)
 */

declare(strict_types=1);

if (!defined('TR_DEBUG')) {
    define('TR_DEBUG', false);
}

require_once __DIR__ . '/../config/site.php';
require_once __DIR__ . '/Helpers.php';
require_once __DIR__ . '/AtomicStore.php';
require_once __DIR__ . '/SchemaValidator.php';
require_once __DIR__ . '/ContentRepository.php';
require_once __DIR__ . '/MarkdownParser.php';
require_once __DIR__ . '/CitationBuilder.php';
require_once __DIR__ . '/SeoBuilder.php';
require_once __DIR__ . '/FeedGenerator.php';
require_once __DIR__ . '/MediaResponder.php';
require_once __DIR__ . '/Router.php';

final class App
{
    private ContentRepository $repo;
    /** @var array<string, array<string, string>> */
    private array $i18n;

    public function __construct(?ContentRepository $repo = null)
    {
        if (!TR_DEBUG && PHP_SAPI !== 'cli') {
            error_reporting(0);
            @ini_set('display_errors', '0');
        }
        $this->repo = $repo ?? new ContentRepository();
        $this->i18n = require TR_ROOT . '/config/i18n.php';
    }

    public function repo(): ContentRepository
    {
        return $this->repo;
    }

    /**
     * @return array<string, string>
     */
    public function langPack(string $lang): array
    {
        return $this->i18n[$lang] ?? $this->i18n[TR_DEFAULT_LANG];
    }

    /**
     * @param array<string, mixed> $vars
     */
    public function renderPublic(string $template, array $vars): string
    {
        $lang = (string) ($vars['lang'] ?? TR_DEFAULT_LANG);
        $vars['t'] = $this->langPack($lang);
        $vars['app'] = $this;
        $vars['repo'] = $this->repo;

        $pagePath = TR_ROOT . '/templates/pages/' . basename($template) . '.php';
        if (!is_file($pagePath)) {
            return '';
        }

        extract($vars, EXTR_SKIP);
        ob_start();
        require $pagePath;
        $pageContent = (string) ob_get_clean();

        $vars['pageContent'] = $pageContent;
        extract($vars, EXTR_SKIP);
        ob_start();
        require TR_ROOT . '/templates/layout.php';
        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed> $vars
     */
    public function renderAdmin(string $template, array $vars): string
    {
        $vars['app'] = $this;
        $vars['repo'] = $this->repo;

        $pagePath = TR_ROOT . '/templates/pages/' . basename($template) . '.php';
        if (!is_file($pagePath)) {
            return '';
        }

        extract($vars, EXTR_SKIP);
        ob_start();
        require $pagePath;
        $pageContent = (string) ob_get_clean();

        $vars['pageContent'] = $pageContent;
        extract($vars, EXTR_SKIP);
        ob_start();
        require TR_ROOT . '/templates/admin-layout.php';
        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed> $vars
     */
    public function renderPartial(string $partial, array $vars = []): string
    {
        $path = TR_ROOT . '/templates/partials/' . basename($partial) . '.php';
        if (!is_file($path)) {
            return '';
        }
        extract($vars, EXTR_SKIP);
        ob_start();
        require $path;
        return (string) ob_get_clean();
    }
}
