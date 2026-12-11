<?php
/**
 * TeknoResearch — Clean URL Dispatcher, SEO Consolidator & Route Controller (PHP 8.3-strict)
 */

declare(strict_types=1);

final class Router
{
    private App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function dispatch(?string $overrideUri = null): void
    {
        $rawUri = $overrideUri ?? (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $parsed = parse_url($rawUri);
        $rawPath = is_array($parsed) ? (string) ($parsed['path'] ?? '/') : '/';
        $queryString = is_array($parsed) && isset($parsed['query']) ? (string) $parsed['query'] : '';

        // Strip /teknoresearch prefix agar bekerja identik di localhost maupun production subfolder
        $subPath = preg_replace('#^/teknoresearch(?=/|$)#', '', $rawPath) ?? $rawPath;
        if ($subPath === '') {
            $subPath = '/';
        }

        // 1. Endpoint XML Teknis Dinamis
        if ($subPath === '/sitemap.xml') {
            header('Content-Type: application/xml; charset=utf-8');
            header('Cache-Control: no-cache, must-revalidate');
            echo FeedGenerator::buildSitemapXml($this->app->repo());
            return;
        }
        if ($subPath === '/feed.xml') {
            header('Content-Type: application/atom+xml; charset=utf-8');
            header('Cache-Control: no-cache, must-revalidate');
            echo FeedGenerator::buildAtomFeedXml($this->app->repo());
            return;
        }

        // 2. Endpoint PDF Kanonik & BibTeX Download (lintas bahasa)
        if (preg_match('#^/papers/([a-z0-9\-]+)/paper\.pdf$#', $subPath, $m) === 1) {
            $isDownload = (($_GET['download'] ?? '') === '1');
            $paper = $this->app->repo()->findPaperBySlug($m[1], false);
            if ($paper === null && (($_GET['preview'] ?? '') === '1')) {
                $this->loadAdminClasses();
                if (AdminAuth::currentUser() !== null) {
                    $paper = $this->app->repo()->findPaperBySlug($m[1], true);
                }
            }
            if ($paper === null) {
                $this->render404(TR_DEFAULT_LANG);
                return;
            }
            MediaResponder::streamPdf($paper, $isDownload);
            return;
        }

        if (preg_match('#^/papers/([a-z0-9\-]+)/citation\.bib$#', $subPath, $m) === 1) {
            $paper = $this->app->repo()->findPaperBySlug($m[1], false);
            if ($paper === null) {
                $this->render404(TR_DEFAULT_LANG);
                return;
            }
            $citations = CitationBuilder::buildAll($paper, (array) ($paper['_authors'] ?? []));
            header('Content-Type: application/x-bibtex; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $m[1] . '.bib"');
            header('X-Robots-Tag: noindex, follow');
            header('X-Content-Type-Options: nosniff');
            echo $citations['bibtex'] . "\n";
            return;
        }

        // 3. Media Logo/Avatar yang Diunggah lewat Studio UI
        if (preg_match('#^/media/([a-z0-9\-\.]+)$#', $subPath, $m) === 1) {
            MediaResponder::serveStoreMedia($m[1]);
            return;
        }

        // 4. Research Publishing Studio (/admin/*) — Strictly noindex
        if ($subPath === '/admin' || str_starts_with($subPath, '/admin/')) {
            if ($subPath === '/admin') {
                $this->redirect(tr_url('admin/'), $queryString, 301);
                return;
            }
            $this->loadAdminClasses();
            $controller = new AdminController($this->app);
            $controller->handle($subPath);
            return;
        }

        // 5. Root /teknoresearch/ & alias tanpa prefix bahasa -> 301 ke /teknoresearch/id/...
        if ($subPath === '/' || $subPath === '/index.php') {
            $this->redirect(tr_lang_url(TR_DEFAULT_LANG), $queryString, 301);
            return;
        }
        if (preg_match('#^/(papers(?:/[a-z0-9\-]+)?|entities(?:/[a-z0-9\-]+)?|authors/[a-z0-9\-]+|about)/?$#', $subPath, $m) === 1) {
            $this->redirect(tr_lang_url(TR_DEFAULT_LANG, trim($m[1], '/')), $queryString, 301);
            return;
        }

        // 6. Enforce trailing slash pada rute bilingual /(id|en)...
        if (preg_match('#^/(id|en)$#', $subPath, $m) === 1) {
            $this->redirect(tr_lang_url($m[1]), $queryString, 301);
            return;
        }
        if (preg_match('#^/(id|en)/(.+?[^/])$#', $subPath, $m) === 1) {
            $this->redirect(tr_lang_url($m[1], $m[2]), $queryString, 301);
            return;
        }

        // 7. Dispatch Halaman Publik Bilingual (/id/... & /en/...)
        if (preg_match('#^/(id|en)/(.*)$#', $subPath, $m) === 1) {
            $lang = $m[1];
            $route = trim($m[2], '/');
            $this->dispatchPublicRoute($lang, $route);
            return;
        }

        $this->render404(TR_DEFAULT_LANG);
    }

    private function dispatchPublicRoute(string $lang, string $route): void
    {
        $repo = $this->app->repo();

        // A. Beranda: /{lang}/
        if ($route === '') {
            $allPapers = $repo->getAllPapers(false);
            $entities = $repo->getAllEntities(false);
            $authors = $repo->getAllAuthors(false);
            $topics = $repo->getTopicsIndex($allPapers);
            $featured = array_values(array_filter($allPapers, static fn (array $p): bool => !empty($p['featured'])));
            if (count($featured) === 0) {
                $featured = array_slice($allPapers, 0, 2);
            }
            $recent = array_slice($allPapers, 0, 6);

            $canonical = tr_lang_url($lang, '', true);
            $seoTitle = 'TeknoResearch | Applied Systems & IT Research';
            $seoDesc = 'Official research portal of PT Teknotama Prakarsa Mulia publishing academic papers, technical whitepapers, preprints, and engineering benchmarks.';
            $breadcrumbs = [
                ['name' => 'Teknotama', 'url' => TR_PARENT_URL],
                ['name' => 'TeknoResearch', 'url' => $canonical],
            ];

            echo $this->app->renderPublic('home', [
                'lang'        => $lang,
                'switchPath'  => '',
                'navActive'   => 'home',
                'featured'    => $featured,
                'recent'      => $recent,
                'entities'    => $entities,
                'topics'      => $topics,
                'stats'       => [
                    'papers'   => count($allPapers),
                    'topics'   => count($topics),
                    'entities' => count($entities),
                    'authors'  => count($authors),
                ],
                'breadcrumbs' => $this->uiBreadcrumbs($lang, [['label' => $this->app->langPack($lang)['bc_home'], 'url' => null]]),
                'seo'         => [
                    'title'       => $seoTitle,
                    'description' => $seoDesc,
                    'canonical'   => $canonical,
                    'robots'      => 'index, follow',
                    'hreflang'    => $this->hreflangSet(''),
                    'json_ld'     => SeoBuilder::buildHomeSchema($canonical, $seoTitle, $seoDesc, $featured, $breadcrumbs),
                ],
            ]);
            return;
        }

        // B. Katalog: /{lang}/papers/
        if ($route === 'papers') {
            $allPapers = $repo->getAllPapers(false);
            $entities = $repo->getAllEntities(false);
            $topics = $repo->getTopicsIndex($allPapers);
            $years = $repo->getYearsIndex($allPapers);

            $filters = [
                'q'      => tr_clean_text($_GET['q'] ?? '', 120),
                'entity' => tr_clean_text($_GET['entity'] ?? '', 80),
                'topic'  => tr_clean_text($_GET['topic'] ?? '', 80),
                'year'   => tr_clean_text($_GET['year'] ?? '', 10),
                'type'   => tr_clean_text($_GET['type'] ?? '', 40),
                'sort'   => tr_clean_text($_GET['sort'] ?? 'newest', 20),
            ];
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $filtered = $repo->filterPapers($allPapers, $filters);
            $total = count($filtered);
            $perPage = TR_PAPERS_PER_PAGE;
            $totalPages = max(1, (int) ceil($total / $perPage));
            $page = min($page, $totalPages);
            $offset = ($page - 1) * $perPage;
            $pagedPapers = array_slice($filtered, $offset, $perPage);

            $hasFilters = ($filters['q'] !== '' || $filters['entity'] !== '' || $filters['topic'] !== '' || $filters['year'] !== '' || $filters['type'] !== '' || $filters['sort'] !== 'newest' || $page > 1);
            $canonical = tr_lang_url($lang, 'papers', true);
            $seoTitle = 'Research Publications & Whitepapers | TeknoResearch';
            $seoDesc = 'Explore peer-reviewed papers, technical whitepapers, preprints, and engineering benchmarks across PT Teknotama Prakarsa Mulia and subsidiaries.';
            $breadcrumbs = [
                ['name' => 'Teknotama', 'url' => TR_PARENT_URL],
                ['name' => 'TeknoResearch', 'url' => tr_lang_url($lang, '', true)],
                ['name' => 'Publications', 'url' => $canonical],
            ];

            echo $this->app->renderPublic('papers', [
                'lang'        => $lang,
                'switchPath'  => 'papers',
                'navActive'   => 'papers',
                'papers'      => $pagedPapers,
                'totalCount'  => $total,
                'page'        => $page,
                'totalPages'  => $totalPages,
                'filters'     => $filters,
                'entities'    => $entities,
                'topics'      => $topics,
                'years'       => $years,
                'breadcrumbs' => $this->uiBreadcrumbs($lang, [
                    ['label' => $this->app->langPack($lang)['bc_home'], 'url' => tr_lang_url($lang)],
                    ['label' => $this->app->langPack($lang)['bc_papers'], 'url' => null],
                ]),
                'seo'         => [
                    'title'       => $seoTitle,
                    'description' => $seoDesc,
                    'canonical'   => $canonical,
                    'robots'      => $hasFilters ? 'noindex, follow' : 'index, follow',
                    'hreflang'    => $this->hreflangSet('papers'),
                    'json_ld'     => SeoBuilder::buildCatalogSchema($canonical, $seoTitle, $seoDesc, $allPapers, $breadcrumbs),
                ],
            ]);
            return;
        }

        // C. Detail Paper: /{lang}/papers/{slug}/
        if (preg_match('#^papers/([a-z0-9\-]+)$#', $route, $m) === 1) {
            $slug = $m[1];
            $paper = $repo->findPaperBySlug($slug, false);
            if ($paper === null) {
                $this->render404($lang);
                return;
            }

            $allPapers = $repo->getAllPapers(false);
            $related = $repo->getRelatedPapers($paper, $allPapers, 3);
            $citations = CitationBuilder::buildAll($paper, (array) ($paper['_authors'] ?? []));
            $bodySource = ($lang === 'id' && trim((string) ($paper['_body_id_md'] ?? '')) !== '')
                ? (string) $paper['_body_id_md']
                : (string) ($paper['_body_md'] ?? '');
            $usedIndonesianSummary = ($lang === 'id' && trim((string) ($paper['_body_id_md'] ?? '')) === '');
            $bodyHtml = MarkdownParser::toHtml($bodySource);
            $headings = MarkdownParser::extractHeadings($bodySource);

            $canonical = tr_lang_url($lang, 'papers/' . $slug, true);
            $seoTitle = (string) ($paper['seo_title'] ?? tr_truncate((string) $paper['title'], 44) . ' | TeknoResearch');
            $seoDesc = (string) ($paper['seo_description'] ?? tr_truncate((string) $paper['abstract'], 158));
            $breadcrumbs = [
                ['name' => 'Teknotama', 'url' => TR_PARENT_URL],
                ['name' => 'TeknoResearch', 'url' => tr_lang_url($lang, '', true)],
                ['name' => 'Publications', 'url' => tr_lang_url($lang, 'papers', true)],
                ['name' => (string) $paper['title'], 'url' => $canonical],
            ];

            echo $this->app->renderPublic('paper-detail', [
                'lang'                  => $lang,
                'switchPath'            => 'papers/' . $slug,
                'navActive'             => 'papers',
                'paper'                 => $paper,
                'bodyHtml'              => $bodyHtml,
                'headings'              => $headings,
                'usedIndonesianSummary' => $usedIndonesianSummary,
                'citations'             => $citations,
                'relatedPapers'         => $related,
                'breadcrumbs'           => $this->uiBreadcrumbs($lang, [
                    ['label' => $this->app->langPack($lang)['bc_home'], 'url' => tr_lang_url($lang)],
                    ['label' => $this->app->langPack($lang)['bc_papers'], 'url' => tr_lang_url($lang, 'papers')],
                    ['label' => tr_truncate((string) ($lang === 'id' && !empty($paper['title_id']) ? $paper['title_id'] : $paper['title']), 48), 'url' => null],
                ]),
                'seo'                   => [
                    'title'       => $seoTitle,
                    'description' => $seoDesc,
                    'canonical'   => $canonical,
                    'robots'      => 'index, follow',
                    'og_type'     => 'article',
                    'hreflang'    => $this->hreflangSet('papers/' . $slug),
                    'scholar'     => SeoBuilder::buildScholarTags($paper),
                    'json_ld'     => SeoBuilder::buildPaperSchema($canonical, $paper, $breadcrumbs),
                ],
            ]);
            return;
        }

        // D. Direktori Entitas: /{lang}/entities/
        if ($route === 'entities') {
            $entities = $repo->getAllEntities(false);
            $allPapers = $repo->getAllPapers(false);
            $counts = [];
            foreach ($allPapers as $p) {
                $eid = (string) ($p['entity_id'] ?? '');
                $counts[$eid] = ($counts[$eid] ?? 0) + 1;
            }
            $canonical = tr_lang_url($lang, 'entities', true);
            $seoTitle = 'Research Entities & Subsidiaries | TeknoResearch';
            $seoDesc = 'Directory of PT Teknotama Prakarsa Mulia and affiliated research subsidiaries publishing enterprise IT papers and engineering benchmarks.';
            $breadcrumbs = [
                ['name' => 'Teknotama', 'url' => TR_PARENT_URL],
                ['name' => 'TeknoResearch', 'url' => tr_lang_url($lang, '', true)],
                ['name' => 'Entities', 'url' => $canonical],
            ];

            echo $this->app->renderPublic('entities', [
                'lang'        => $lang,
                'switchPath'  => 'entities',
                'navActive'   => 'entities',
                'entities'    => $entities,
                'paperCounts' => $counts,
                'breadcrumbs' => $this->uiBreadcrumbs($lang, [
                    ['label' => $this->app->langPack($lang)['bc_home'], 'url' => tr_lang_url($lang)],
                    ['label' => $this->app->langPack($lang)['bc_entities'], 'url' => null],
                ]),
                'seo'         => [
                    'title'       => $seoTitle,
                    'description' => $seoDesc,
                    'canonical'   => $canonical,
                    'robots'      => 'index, follow',
                    'hreflang'    => $this->hreflangSet('entities'),
                    'json_ld'     => SeoBuilder::buildCatalogSchema($canonical, $seoTitle, $seoDesc, $allPapers, $breadcrumbs),
                ],
            ]);
            return;
        }

        // E. Detail Entitas: /{lang}/entities/{slug}/
        if (preg_match('#^entities/([a-z0-9\-]+)$#', $route, $m) === 1) {
            $entity = $repo->findEntityBySlug($m[1], false);
            if ($entity === null) {
                $this->render404($lang);
                return;
            }
            $papers = $repo->filterPapers($repo->getAllPapers(false), ['entity' => (string) $entity['id']]);
            $canonical = tr_lang_url($lang, 'entities/' . (string) $entity['slug'], true);
            $seoTitle = tr_truncate((string) $entity['name'], 44) . ' | TeknoResearch';
            $seoDesc = tr_truncate((string) ($entity['description']['en'] ?? $entity['tagline']['en'] ?? ''), 158);
            $breadcrumbs = [
                ['name' => 'Teknotama', 'url' => TR_PARENT_URL],
                ['name' => 'TeknoResearch', 'url' => tr_lang_url($lang, '', true)],
                ['name' => 'Entities', 'url' => tr_lang_url($lang, 'entities', true)],
                ['name' => (string) $entity['name'], 'url' => $canonical],
            ];

            echo $this->app->renderPublic('entity-detail', [
                'lang'        => $lang,
                'switchPath'  => 'entities/' . (string) $entity['slug'],
                'navActive'   => 'entities',
                'entity'      => $entity,
                'papers'      => $papers,
                'breadcrumbs' => $this->uiBreadcrumbs($lang, [
                    ['label' => $this->app->langPack($lang)['bc_home'], 'url' => tr_lang_url($lang)],
                    ['label' => $this->app->langPack($lang)['bc_entities'], 'url' => tr_lang_url($lang, 'entities')],
                    ['label' => (string) $entity['name'], 'url' => null],
                ]),
                'seo'         => [
                    'title'       => $seoTitle,
                    'description' => $seoDesc,
                    'canonical'   => $canonical,
                    'robots'      => 'index, follow',
                    'hreflang'    => $this->hreflangSet('entities/' . (string) $entity['slug']),
                    'json_ld'     => SeoBuilder::buildEntitySchema($canonical, $entity, $breadcrumbs),
                ],
            ]);
            return;
        }

        // F. Profil Peneliti: /{lang}/authors/{slug}/
        if (preg_match('#^authors/([a-z0-9\-]+)$#', $route, $m) === 1) {
            $author = $repo->findAuthorBySlug($m[1], false);
            if ($author === null) {
                $this->render404($lang);
                return;
            }
            $entitiesMap = $repo->getEntitiesMapById(true);
            $entity = $entitiesMap[(string) ($author['entity_id'] ?? '')] ?? null;
            $allPapers = $repo->getAllPapers(false);
            $papers = [];
            foreach ($allPapers as $p) {
                if (in_array((string) $author['slug'], (array) ($p['authors'] ?? []), true)) {
                    $papers[] = $p;
                }
            }
            $canonical = tr_lang_url($lang, 'authors/' . (string) $author['slug'], true);
            $seoTitle = tr_truncate((string) $author['name'], 44) . ' | TeknoResearch';
            $seoDesc = tr_truncate((string) ($author['bio']['en'] ?? ($author['name'] . ' — Researcher at ' . TR_ORG_NAME)), 158);
            $breadcrumbs = [
                ['name' => 'Teknotama', 'url' => TR_PARENT_URL],
                ['name' => 'TeknoResearch', 'url' => tr_lang_url($lang, '', true)],
                ['name' => (string) $author['name'], 'url' => $canonical],
            ];

            echo $this->app->renderPublic('author-detail', [
                'lang'        => $lang,
                'switchPath'  => 'authors/' . (string) $author['slug'],
                'navActive'   => 'papers',
                'author'      => $author,
                'entity'      => $entity,
                'papers'      => $papers,
                'breadcrumbs' => $this->uiBreadcrumbs($lang, [
                    ['label' => $this->app->langPack($lang)['bc_home'], 'url' => tr_lang_url($lang)],
                    ['label' => $this->app->langPack($lang)['bc_authors'], 'url' => tr_lang_url($lang, 'papers')],
                    ['label' => (string) $author['name'], 'url' => null],
                ]),
                'seo'         => [
                    'title'       => $seoTitle,
                    'description' => $seoDesc,
                    'canonical'   => $canonical,
                    'robots'      => 'index, follow',
                    'hreflang'    => $this->hreflangSet('authors/' . (string) $author['slug']),
                    'json_ld'     => SeoBuilder::buildAuthorSchema($canonical, $author, $entity, $breadcrumbs),
                ],
            ]);
            return;
        }

        // G. Tentang & Standar Editorial: /{lang}/about/
        if ($route === 'about') {
            $canonical = tr_lang_url($lang, 'about', true);
            $seoTitle = 'About & Editorial Standards | TeknoResearch';
            $seoDesc = 'Learn about PT Teknotama Prakarsa Mulia R&D mission, open HTML-first publishing workflow, peer review standards, and research collaboration.';
            $breadcrumbs = [
                ['name' => 'Teknotama', 'url' => TR_PARENT_URL],
                ['name' => 'TeknoResearch', 'url' => tr_lang_url($lang, '', true)],
                ['name' => 'About', 'url' => $canonical],
            ];

            echo $this->app->renderPublic('about', [
                'lang'        => $lang,
                'switchPath'  => 'about',
                'navActive'   => 'about',
                'breadcrumbs' => $this->uiBreadcrumbs($lang, [
                    ['label' => $this->app->langPack($lang)['bc_home'], 'url' => tr_lang_url($lang)],
                    ['label' => $this->app->langPack($lang)['bc_about'], 'url' => null],
                ]),
                'seo'         => [
                    'title'       => $seoTitle,
                    'description' => $seoDesc,
                    'canonical'   => $canonical,
                    'robots'      => 'index, follow',
                    'hreflang'    => $this->hreflangSet('about'),
                    'json_ld'     => [
                        '@context' => 'https://schema.org',
                        '@graph'   => [
                            [
                                '@type'       => 'AboutPage',
                                '@id'         => $canonical . '#about',
                                'url'         => $canonical,
                                'name'        => $seoTitle,
                                'description' => $seoDesc,
                                'inLanguage'  => 'en',
                            ],
                            SeoBuilder::breadcrumbsNode($canonical, $breadcrumbs),
                        ],
                    ],
                ],
            ]);
            return;
        }

        $this->render404($lang);
    }

    public function render404(string $lang): void
    {
        $safeLang = in_array($lang, TR_SUPPORTED_LANGS, true) ? $lang : TR_DEFAULT_LANG;
        http_response_code(404);
        header('X-Robots-Tag: noindex, nofollow');
        echo $this->app->renderPublic('404', [
            'lang'        => $safeLang,
            'switchPath'  => '',
            'navActive'   => '',
            'breadcrumbs' => [],
            'seo'         => [
                'title'       => '404 Not Found | TeknoResearch',
                'description' => 'The requested TeknoResearch page, publication, entity, or author profile could not be found.',
                'canonical'   => tr_lang_url($safeLang, '', true),
                'robots'      => 'noindex, nofollow',
                'hreflang'    => [],
                'json_ld'     => null,
            ],
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function hreflangSet(string $subpath): array
    {
        return [
            'id'        => tr_lang_url('id', $subpath, true),
            'en'        => tr_lang_url('en', $subpath, true),
            'x-default' => tr_lang_url(TR_X_DEFAULT_LANG, $subpath, true),
        ];
    }

    /**
     * @param list<array{label: string, url: ?string}> $items
     * @return list<array{label: string, url: ?string}>
     */
    private function uiBreadcrumbs(string $lang, array $items): array
    {
        return $items;
    }

    private function redirect(string $targetPath, string $queryString, int $status = 301): void
    {
        $location = $targetPath . ($queryString !== '' ? '?' . $queryString : '');
        http_response_code($status);
        header('Location: ' . $location);
    }

    private function loadAdminClasses(): void
    {
        require_once __DIR__ . '/AdminAuth.php';
        require_once __DIR__ . '/AdminController.php';
    }
}
