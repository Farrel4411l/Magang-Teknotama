<?php
/**
 * TeknoResearch — Content Schema & PDF Integrity Validator (CLI)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/App.php';

$repo = new ContentRepository();
$entities = $repo->getAllEntities(true);
$entitiesMap = $repo->getEntitiesMapById(true);
$authors = $repo->getAllAuthors(true);
$authorsMap = $repo->getAuthorsMapBySlug(true);
$papers = $repo->getAllPapers(true);

$errors = [];

if (count($entities) < 1) {
    $errors[] = 'At least one entity (PT Teknotama Prakarsa Mulia) must exist.';
}
if (!isset($entitiesMap['teknotama'])) {
    $errors[] = "Parent entity 'teknotama' is missing.";
}

foreach ($entities as $ent) {
    foreach (SchemaValidator::validateEntity($ent) as $err) {
        $errors[] = '[Entity ' . ($ent['id'] ?? '?') . '] ' . $err;
    }
}

foreach ($authors as $au) {
    foreach (SchemaValidator::validateAuthor($au, $entitiesMap) as $err) {
        $errors[] = '[Author ' . ($au['slug'] ?? '?') . '] ' . $err;
    }
}

if (count($papers) < 1) {
    $errors[] = 'At least one paper must exist.';
}

foreach ($papers as $paper) {
    $slug = (string) ($paper['slug'] ?? '?');
    foreach (SchemaValidator::validatePaperMeta($paper, $entitiesMap, $authorsMap) as $err) {
        $errors[] = "[Paper {$slug}] {$err}";
    }
    $pdfPath = (string) ($paper['_pdf_path'] ?? '');
    if ($pdfPath === '' || !SchemaValidator::isValidPdfFile($pdfPath)) {
        $errors[] = "[Paper {$slug}] Missing or invalid PDF file: {$pdfPath}";
    }
    if (trim((string) ($paper['_body_md'] ?? '')) === '') {
        $errors[] = "[Paper {$slug}] Missing or empty body.md";
    }
}

echo sprintf("Validated %d entities, %d authors, %d papers.\n", count($entities), count($authors), count($papers));
if (count($errors) > 0) {
    foreach ($errors as $e) {
        fwrite(STDERR, "[FAIL] {$e}\n");
    }
    exit(1);
}

echo "[PASS] All content schemas, relationships, and PDF binaries are valid.\n";
