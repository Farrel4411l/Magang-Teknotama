<?php
/**
 * TeknoResearch — Layered Content Repository (content/ Seed + data/store/ Live Overlay) (PHP 8.3-strict)
 */

declare(strict_types=1);

final class ContentRepository
{
    private string $rootDir;
    private string $dataDir;

    public function __construct(?string $rootDir = null, ?string $dataDir = null)
    {
        $this->rootDir = $rootDir ?? TR_ROOT;
        $this->dataDir = $dataDir ?? ($this->rootDir . '/data');
    }

    /**
     * @return array{entity: array<string, bool>, author: array<string, bool>, paper: array<string, bool>}
     */
    public function getTrashKeys(): array
    {
        $keys = ['entity' => [], 'author' => [], 'paper' => []];
        $trash = AtomicStore::readJson($this->dataDir . '/trash.json', []);
        if (!is_array($trash)) {
            return $keys;
        }
        foreach ($trash as $item) {
            if (!is_array($item)) {
                continue;
            }
            $type = (string) ($item['item_type'] ?? '');
            $key = (string) ($item['item_key'] ?? '');
            if (isset($keys[$type]) && $key !== '') {
                $keys[$type][$key] = true;
            }
        }
        return $keys;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllEntities(bool $includeInactive = false): array
    {
        $seed = AtomicStore::readJson($this->rootDir . '/content/entities.json', []);
        $overlay = AtomicStore::readJson($this->dataDir . '/store/entities.json', []);
        $trash = $this->getTrashKeys()['entity'];

        $merged = [];
        foreach ([$seed, $overlay] as $list) {
            if (!is_array($list)) {
                continue;
            }
            foreach ($list as $item) {
                if (!is_array($item) || empty($item['id'])) {
                    continue;
                }
                $id = (string) $item['id'];
                if (isset($trash[$id])) {
                    continue;
                }
                $merged[$id] = $item;
            }
        }

        $result = [];
        foreach ($merged as $entity) {
            if (!$includeInactive && (($entity['status'] ?? 'active') !== 'active')) {
                continue;
            }
            $result[] = $entity;
        }

        usort($result, static function (array $a, array $b): int {
            $aParent = (($a['type'] ?? '') === 'parent') ? 0 : 1;
            $bParent = (($b['type'] ?? '') === 'parent') ? 0 : 1;
            if ($aParent !== $bParent) {
                return $aParent <=> $bParent;
            }
            return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });

        return $result;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getEntitiesMapById(bool $includeInactive = false): array
    {
        $map = [];
        foreach ($this->getAllEntities($includeInactive) as $entity) {
            $map[(string) $entity['id']] = $entity;
        }
        return $map;
    }

    public function findEntityBySlug(string $slug, bool $includeInactive = false): ?array
    {
        foreach ($this->getAllEntities($includeInactive) as $entity) {
            if (($entity['slug'] ?? '') === $slug || ($entity['id'] ?? '') === $slug) {
                return $entity;
            }
        }
        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllAuthors(bool $includeInactive = false): array
    {
        $seed = AtomicStore::readJson($this->rootDir . '/content/authors.json', []);
        $overlay = AtomicStore::readJson($this->dataDir . '/store/authors.json', []);
        $trash = $this->getTrashKeys()['author'];

        $merged = [];
        foreach ([$seed, $overlay] as $list) {
            if (!is_array($list)) {
                continue;
            }
            foreach ($list as $item) {
                if (!is_array($item) || empty($item['slug'])) {
                    continue;
                }
                $slug = (string) $item['slug'];
                if (isset($trash[$slug])) {
                    continue;
                }
                $merged[$slug] = $item;
            }
        }

        $result = [];
        foreach ($merged as $author) {
            if (!$includeInactive && (($author['status'] ?? 'active') !== 'active')) {
                continue;
            }
            $result[] = $author;
        }

        usort($result, static fn (array $a, array $b): int => strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? '')));
        return $result;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getAuthorsMapBySlug(bool $includeInactive = false): array
    {
        $map = [];
        foreach ($this->getAllAuthors($includeInactive) as $author) {
            $map[(string) $author['slug']] = $author;
        }
        return $map;
    }

    public function findAuthorBySlug(string $slug, bool $includeInactive = false): ?array
    {
        $map = $this->getAuthorsMapBySlug($includeInactive);
        return $map[$slug] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllPapers(bool $includeDrafts = false): array
    {
        $trash = $this->getTrashKeys()['paper'];
        $entitiesMap = $this->getEntitiesMapById(true);
        $authorsMap = $this->getAuthorsMapBySlug(true);

        $seedDirs = $this->scanPaperDirs($this->rootDir . '/content/papers');
        $storeDirs = $this->scanPaperDirs($this->dataDir . '/store/papers');

        $allSlugs = array_unique(array_merge(array_keys($seedDirs), array_keys($storeDirs)));
        $papers = [];

        foreach ($allSlugs as $slug) {
            if (isset($trash[$slug])) {
                continue;
            }
            $seedDir = $seedDirs[$slug] ?? null;
            $storeDir = $storeDirs[$slug] ?? null;
            $primaryDir = $storeDir ?? $seedDir;
            if ($primaryDir === null) {
                continue;
            }
            $meta = AtomicStore::readJson($primaryDir . '/meta.json', null);
            if (!is_array($meta) || empty($meta['title'])) {
                continue;
            }
            $meta['slug'] = (string) ($meta['slug'] ?? $slug);
            $status = (string) ($meta['status'] ?? 'published');
            if (!$includeDrafts && $status !== 'published') {
                continue;
            }

            $pdfFilename = basename((string) ($meta['pdf_file'] ?? 'paper.pdf'));
            $pdfPath = $primaryDir . '/' . $pdfFilename;
            if (!is_file($pdfPath) && $seedDir !== null) {
                $fallbackPdf = $seedDir . '/' . $pdfFilename;
                if (is_file($fallbackPdf)) {
                    $pdfPath = $fallbackPdf;
                }
            }
            $pdfSize = is_file($pdfPath) ? (int) filesize($pdfPath) : (int) ($meta['pdf_size_bytes'] ?? 0);

            $bodyFile = basename((string) ($meta['body_file'] ?? 'body.md'));
            $bodyPath = $primaryDir . '/' . $bodyFile;
            if (!is_file($bodyPath) && $seedDir !== null && is_file($seedDir . '/' . $bodyFile)) {
                $bodyPath = $seedDir . '/' . $bodyFile;
            }
            $bodyMd = is_file($bodyPath) ? (string) file_get_contents($bodyPath) : '';

            $bodyIdFile = basename((string) ($meta['body_id_file'] ?? 'body_id.md'));
            $bodyIdPath = $primaryDir . '/' . $bodyIdFile;
            if (!is_file($bodyIdPath) && $seedDir !== null && is_file($seedDir . '/' . $bodyIdFile)) {
                $bodyIdPath = $seedDir . '/' . $bodyIdFile;
            }
            $bodyIdMd = is_file($bodyIdPath) ? (string) file_get_contents($bodyIdPath) : '';

            $resolvedAuthors = [];
            foreach ((array) ($meta['authors'] ?? []) as $aSlug) {
                $key = (string) $aSlug;
                if (isset($authorsMap[$key])) {
                    $resolvedAuthors[] = $authorsMap[$key];
                }
            }
            $entity = $entitiesMap[(string) ($meta['entity_id'] ?? '')] ?? null;

            $meta['_storage_origin'] = $storeDir !== null ? 'store' : 'seed';
            $meta['_has_seed'] = $seedDir !== null;
            $meta['_dir'] = $primaryDir;
            $meta['_pdf_path'] = is_file($pdfPath) ? $pdfPath : '';
            $meta['_pdf_size'] = $pdfSize;
            $meta['_body_md'] = $bodyMd;
            $meta['_body_id_md'] = $bodyIdMd;
            $meta['_reading_minutes'] = tr_reading_time($bodyMd, (string) ($meta['abstract'] ?? ''));
            $meta['_entity'] = $entity;
            $meta['_authors'] = $resolvedAuthors;
            $meta['_year'] = substr((string) ($meta['published_date'] ?? ''), 0, 4);

            $papers[] = $meta;
        }

        usort($papers, static function (array $a, array $b): int {
            $cmp = strcmp((string) ($b['published_date'] ?? ''), (string) ($a['published_date'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcasecmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? ''));
        });

        return $papers;
    }

    public function findPaperBySlug(string $slug, bool $includeDrafts = false): ?array
    {
        foreach ($this->getAllPapers($includeDrafts) as $paper) {
            if (($paper['slug'] ?? '') === $slug) {
                return $paper;
            }
        }
        return null;
    }

    /**
     * @param list<array<string, mixed>> $papers
     * @param array<string, string> $filters
     * @return list<array<string, mixed>>
     */
    public function filterPapers(array $papers, array $filters): array
    {
        $q = strtolower(trim((string) ($filters['q'] ?? '')));
        $entityFilter = strtolower(trim((string) ($filters['entity'] ?? '')));
        $topicFilter = strtolower(trim((string) ($filters['topic'] ?? '')));
        $yearFilter = trim((string) ($filters['year'] ?? ''));
        $typeFilter = strtolower(trim((string) ($filters['type'] ?? '')));
        $sort = strtolower(trim((string) ($filters['sort'] ?? 'newest')));

        $filtered = [];
        foreach ($papers as $paper) {
            if ($entityFilter !== '') {
                $eId = strtolower((string) ($paper['entity_id'] ?? ''));
                $eSlug = strtolower((string) ($paper['_entity']['slug'] ?? ''));
                if ($entityFilter !== $eId && $entityFilter !== $eSlug) {
                    continue;
                }
            }
            if ($typeFilter !== '' && strtolower((string) ($paper['type'] ?? '')) !== $typeFilter) {
                continue;
            }
            if ($yearFilter !== '' && (string) ($paper['_year'] ?? '') !== $yearFilter) {
                continue;
            }
            if ($topicFilter !== '') {
                $topicMatch = false;
                foreach ((array) ($paper['topics'] ?? []) as $t) {
                    $tStr = (string) $t;
                    if (strtolower($tStr) === $topicFilter || tr_slugify($tStr) === $topicFilter) {
                        $topicMatch = true;
                        break;
                    }
                }
                if (!$topicMatch) {
                    continue;
                }
            }
            if ($q !== '') {
                $haystackParts = [
                    (string) ($paper['title'] ?? ''),
                    (string) ($paper['title_id'] ?? ''),
                    (string) ($paper['abstract'] ?? ''),
                    (string) ($paper['abstract_id'] ?? ''),
                    (string) ($paper['identifier'] ?? ''),
                    (string) ($paper['_entity']['name'] ?? ''),
                    implode(' ', (array) ($paper['topics'] ?? [])),
                    implode(' ', (array) ($paper['keywords'] ?? [])),
                ];
                foreach ((array) ($paper['_authors'] ?? []) as $au) {
                    $haystackParts[] = (string) ($au['name'] ?? '');
                }
                $haystack = strtolower(implode(' ', $haystackParts));
                if (!str_contains($haystack, $q)) {
                    continue;
                }
            }
            $filtered[] = $paper;
        }

        if ($sort === 'oldest') {
            usort($filtered, static fn (array $a, array $b): int => strcmp((string) ($a['published_date'] ?? ''), (string) ($b['published_date'] ?? '')));
        } elseif ($sort === 'title') {
            usort($filtered, static fn (array $a, array $b): int => strcasecmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? '')));
        } else {
            usort($filtered, static fn (array $a, array $b): int => strcmp((string) ($b['published_date'] ?? ''), (string) ($a['published_date'] ?? '')));
        }

        return $filtered;
    }

    /**
     * @param list<array<string, mixed>> $allPapers
     * @return list<array<string, mixed>>
     */
    public function getRelatedPapers(array $paper, array $allPapers, int $limit = 3): array
    {
        $targetSlug = (string) ($paper['slug'] ?? '');
        $targetTopics = array_map(static fn (mixed $t): string => strtolower((string) $t), (array) ($paper['topics'] ?? []));
        $targetEntity = (string) ($paper['entity_id'] ?? '');
        $targetType = (string) ($paper['type'] ?? '');

        $scored = [];
        foreach ($allPapers as $candidate) {
            if (($candidate['slug'] ?? '') === $targetSlug) {
                continue;
            }
            $score = 0;
            foreach ((array) ($candidate['topics'] ?? []) as $topic) {
                if (in_array(strtolower((string) $topic), $targetTopics, true)) {
                    $score += 3;
                }
            }
            if (($candidate['entity_id'] ?? '') === $targetEntity) {
                $score += 2;
            }
            if (($candidate['type'] ?? '') === $targetType) {
                $score += 1;
            }
            $scored[] = ['score' => $score, 'paper' => $candidate];
        }

        usort($scored, static function (array $a, array $b): int {
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }
            return strcmp((string) ($b['paper']['published_date'] ?? ''), (string) ($a['paper']['published_date'] ?? ''));
        });

        $result = [];
        foreach (array_slice($scored, 0, $limit) as $row) {
            $result[] = $row['paper'];
        }
        return $result;
    }

    /**
     * @param list<array<string, mixed>> $papers
     * @return list<array{name: string, slug: string, count: int}>
     */
    public function getTopicsIndex(array $papers): array
    {
        $counts = [];
        foreach ($papers as $paper) {
            foreach ((array) ($paper['topics'] ?? []) as $topic) {
                $name = trim((string) $topic);
                if ($name === '') {
                    continue;
                }
                $slug = tr_slugify($name);
                if (!isset($counts[$slug])) {
                    $counts[$slug] = ['name' => $name, 'slug' => $slug, 'count' => 0];
                }
                $counts[$slug]['count']++;
            }
        }
        $list = array_values($counts);
        usort($list, static function (array $a, array $b): int {
            if ($a['count'] !== $b['count']) {
                return $b['count'] <=> $a['count'];
            }
            return strcasecmp($a['name'], $b['name']);
        });
        return $list;
    }

    /**
     * @param list<array<string, mixed>> $papers
     * @return list<array{year: string, count: int}>
     */
    public function getYearsIndex(array $papers): array
    {
        $counts = [];
        foreach ($papers as $paper) {
            $y = (string) ($paper['_year'] ?? '');
            if (preg_match('/^\d{4}$/', $y) === 1) {
                $counts[$y] = ($counts[$y] ?? 0) + 1;
            }
        }
        krsort($counts);
        $list = [];
        foreach ($counts as $y => $c) {
            $list[] = ['year' => (string) $y, 'count' => $c];
        }
        return $list;
    }

    /**
     * @return array<string, string>
     */
    private function scanPaperDirs(string $baseDir): array
    {
        if (!is_dir($baseDir)) {
            return [];
        }
        $entries = scandir($baseDir);
        if (!is_array($entries)) {
            return [];
        }
        $dirs = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (preg_match('/^[a-z0-9][a-z0-9\-]{2,110}$/', $entry) !== 1) {
                continue;
            }
            $full = $baseDir . '/' . $entry;
            if (is_dir($full) && is_file($full . '/meta.json')) {
                $dirs[$entry] = $full;
            }
        }
        return $dirs;
    }
}
