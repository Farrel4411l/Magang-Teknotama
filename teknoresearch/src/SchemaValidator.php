<?php
/**
 * TeknoResearch — Strict JSON Schema Validator (PHP 8.3-strict)
 */

declare(strict_types=1);

final class SchemaValidator
{
    /**
     * @param array<string, mixed> $entity
     * @return list<string>
     */
    public static function validateEntity(array $entity): array
    {
        $errors = [];
        $id = trim((string) ($entity['id'] ?? ''));
        $slug = trim((string) ($entity['slug'] ?? ''));
        $name = trim((string) ($entity['name'] ?? ''));
        $type = trim((string) ($entity['type'] ?? ''));
        $status = trim((string) ($entity['status'] ?? 'active'));

        if ($id === '' || preg_match('/^[a-z0-9][a-z0-9\-]{1,60}$/', $id) !== 1) {
            $errors[] = 'Entity id must be lowercase alphanumeric/hyphen (2-61 chars).';
        }
        if ($slug === '' || preg_match('/^[a-z0-9][a-z0-9\-]{1,80}$/', $slug) !== 1) {
            $errors[] = 'Entity slug must be lowercase alphanumeric/hyphen.';
        }
        if ($name === '' || mb_strlen($name, 'UTF-8') < 2) {
            $errors[] = 'Entity name is required.';
        }
        if (!in_array($type, ['parent', 'subsidiary', 'research_lab'], true)) {
            $errors[] = 'Entity type must be parent, subsidiary, or research_lab.';
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            $errors[] = 'Entity status must be active or inactive.';
        }
        $website = trim((string) ($entity['website'] ?? ''));
        if ($website !== '' && tr_valid_http_url($website) === '') {
            $errors[] = 'Entity website must start with http:// or https://.';
        }
        $taglineEn = trim((string) ($entity['tagline']['en'] ?? ''));
        $descEn = trim((string) ($entity['description']['en'] ?? ''));
        if ($taglineEn === '') {
            $errors[] = 'Entity English tagline is required.';
        }
        if ($descEn === '') {
            $errors[] = 'Entity English description is required.';
        }
        return $errors;
    }

    /**
     * @param array<string, mixed> $author
     * @param array<string, array<string, mixed>> $entitiesById
     * @return list<string>
     */
    public static function validateAuthor(array $author, array $entitiesById): array
    {
        $errors = [];
        $slug = trim((string) ($author['slug'] ?? ''));
        $name = trim((string) ($author['name'] ?? ''));
        $entityId = trim((string) ($author['entity_id'] ?? ''));

        if ($slug === '' || preg_match('/^[a-z0-9][a-z0-9\-]{1,80}$/', $slug) !== 1) {
            $errors[] = 'Author slug must be lowercase alphanumeric/hyphen.';
        }
        if ($name === '' || mb_strlen($name, 'UTF-8') < 2) {
            $errors[] = 'Author name is required.';
        }
        if ($entityId === '' || !isset($entitiesById[$entityId])) {
            $errors[] = 'Author entity_id must reference a valid entity: ' . $entityId;
        }
        $links = is_array($author['links'] ?? null) ? $author['links'] : [];
        foreach (['google_scholar', 'orcid', 'linkedin', 'github'] as $linkKey) {
            $val = trim((string) ($links[$linkKey] ?? ''));
            if ($val !== '' && tr_valid_http_url($val) === '') {
                $errors[] = "Author link '{$linkKey}' must be a valid http(s) URL.";
            }
        }
        return $errors;
    }

    /**
     * @param array<string, mixed> $meta
     * @param array<string, array<string, mixed>> $entitiesById
     * @param array<string, array<string, mixed>> $authorsBySlug
     * @return list<string>
     */
    public static function validatePaperMeta(array $meta, array $entitiesById, array $authorsBySlug): array
    {
        $errors = [];
        $slug = trim((string) ($meta['slug'] ?? ''));
        $title = trim((string) ($meta['title'] ?? ''));
        $seoTitle = trim((string) ($meta['seo_title'] ?? ''));
        $seoDesc = trim((string) ($meta['seo_description'] ?? ''));
        $abstract = trim((string) ($meta['abstract'] ?? ''));
        $type = trim((string) ($meta['type'] ?? ''));
        $status = trim((string) ($meta['status'] ?? 'published'));
        $entityId = trim((string) ($meta['entity_id'] ?? ''));
        $pubDate = trim((string) ($meta['published_date'] ?? ''));
        $authors = $meta['authors'] ?? [];

        if ($slug === '' || preg_match('/^[a-z0-9][a-z0-9\-]{2,110}$/', $slug) !== 1) {
            $errors[] = 'Paper slug must be lowercase alphanumeric/hyphen (3-111 chars).';
        }
        if ($title === '' || mb_strlen($title, 'UTF-8') < 8) {
            $errors[] = 'Paper English title is required (min 8 chars).';
        }
        if ($seoTitle === '' || mb_strlen($seoTitle, 'UTF-8') > 60) {
            $errors[] = 'Paper seo_title must be 1-60 chars.';
        }
        $descLen = mb_strlen($seoDesc, 'UTF-8');
        if ($descLen < 50 || $descLen > 160) {
            $errors[] = 'Paper seo_description must be 50-160 chars (current: ' . $descLen . ').';
        }
        if ($abstract === '' || mb_strlen($abstract, 'UTF-8') < 40) {
            $errors[] = 'Paper English abstract is required (min 40 chars).';
        }
        if (!array_key_exists($type, TR_DOC_TYPES)) {
            $errors[] = 'Invalid document type: ' . $type;
        }
        if (!in_array($status, ['published', 'draft'], true)) {
            $errors[] = 'Invalid paper status: ' . $status;
        }
        if ($entityId === '' || !isset($entitiesById[$entityId])) {
            $errors[] = 'Paper entity_id does not exist: ' . $entityId;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $pubDate) !== 1 || strtotime($pubDate) === false) {
            $errors[] = 'Paper published_date must follow YYYY-MM-DD format.';
        }
        if (!is_array($authors) || count($authors) < 1) {
            $errors[] = 'Paper must have at least one author slug.';
        } else {
            foreach ($authors as $aSlug) {
                $aKey = trim((string) $aSlug);
                if ($aKey === '' || !isset($authorsBySlug[$aKey])) {
                    $errors[] = 'Paper references unknown author slug: ' . $aKey;
                }
            }
        }
        $topics = $meta['topics'] ?? [];
        if (!is_array($topics) || count($topics) < 1) {
            $errors[] = 'Paper must have at least one topic.';
        }
        return $errors;
    }

    public static function isValidPdfFile(string $filePath): bool
    {
        if (!is_file($filePath) || filesize($filePath) < 64) {
            return false;
        }
        $fh = @fopen($filePath, 'rb');
        if ($fh === false) {
            return false;
        }
        $head = (string) fread($fh, 5);
        fclose($fh);
        if ($head !== '%PDF-') {
            return false;
        }
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = (string) @finfo_file($finfo, $filePath);
                @finfo_close($finfo);
                if ($mime !== '' && $mime !== 'application/pdf' && $mime !== 'application/x-pdf' && $mime !== 'application/octet-stream') {
                    return false;
                }
            }
        }
        return true;
    }
}
