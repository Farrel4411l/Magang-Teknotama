<?php
/**
 * TeknoTaxAI — Read-Only Curated Legal Corpus Search API (GET /teknotaxai/api/regulations.php)
 *
 * - Mendukung pencarian sinonim dwibahasa ID <-> EN, filter kategori/entitas, & deteksi aturan dicabut (superseded_by)
 * - Cache-Control: public, max-age=300 (aman untuk browser cache karena 100% read-only & non-PII)
 * - Tetap memblokir Sec-Fetch-Site: cross-site khusus /api/*
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use TeknoTaxAI\Rag\LocalJsonRetriever;

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    header('Vary: Sec-Fetch-Site');
}

if ($method !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode([
        'ok'         => false,
        'error_code' => 'method_not_allowed',
        'message'    => 'Only GET is allowed.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Blokir permintaan cross-site khusus pada /api/*
$secFetchSite = isset($_SERVER['HTTP_SEC_FETCH_SITE']) ? strtolower(trim((string) $_SERVER['HTTP_SEC_FETCH_SITE'])) : '';
if ($secFetchSite === 'cross-site') {
    http_response_code(403);
    header('Cache-Control: no-store, private');
    echo json_encode([
        'ok'         => false,
        'error_code' => 'cross_origin_blocked',
        'message'    => 'Cross-site API requests are not permitted.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$cfg = ttx_app_config();
$retriever = new LocalJsonRetriever();

$lang = (isset($_GET['lang']) && strtolower(trim((string) $_GET['lang'])) === 'en') ? 'en' : 'id';
$query = isset($_GET['q']) ? substr(trim((string) $_GET['q']), 0, 160) : '';
$category = isset($_GET['category']) ? trim((string) $_GET['category']) : '';
$entityType = isset($_GET['entity_type']) ? trim((string) $_GET['entity_type']) : '';
$limit = isset($_GET['limit']) ? max(1, min(30, (int) $_GET['limit'])) : 20;
$idsParam = isset($_GET['ids']) ? trim((string) $_GET['ids']) : '';

if ($idsParam !== '') {
    $ids = array_values(array_filter(array_map('trim', explode(',', $idsParam))));
    $docs = $retriever->findByIds(array_slice($ids, 0, 20));
    $revokedNotices = [];
} else {
    $docs = $retriever->retrieve($query, [
        'limit'       => $limit,
        'lang'        => $lang,
        'category'    => $category,
        'entity_type' => $entityType,
    ]);
    $revokedNotices = $query !== '' ? $retriever->findRevokedNotices($query) : [];
}

$formatDoc = static function (array $doc) use ($lang): array {
    return [
        'id'                  => (string) ($doc['id'] ?? ''),
        'regulation_id'       => (string) ($doc['regulation_id'] ?? ''),
        'article'             => (string) ($doc['article'] ?? ''),
        'hierarchy_level'     => (string) ($doc['hierarchy_level'] ?? ''),
        'category'            => (string) ($doc['category'] ?? ''),
        'applicable_entities' => $doc['applicable_entities'] ?? ['all'],
        'effective_date'      => (string) ($doc['effective_date'] ?? ''),
        'status'              => (string) ($doc['status'] ?? 'active'),
        'title'               => (string) ($lang === 'en' ? ($doc['title_en'] ?? $doc['title_id'] ?? '') : ($doc['title_id'] ?? '')),
        'summary'             => (string) ($lang === 'en' ? ($doc['summary_en'] ?? $doc['summary_id'] ?? '') : ($doc['summary_id'] ?? '')),
        'excerpt_official_id' => (string) ($doc['rules_excerpt_official_id'] ?? ''),
        'source_url'          => (string) ($doc['source_url'] ?? ''),
        'source_label'        => (string) ($doc['source_label'] ?? 'JDIH BPK RI'),
    ];
};

$formattedDocs = array_map($formatDoc, $docs);
$formattedRevoked = [];
foreach ($revokedNotices as $notice) {
    $rev = $notice['revoked'];
    $formattedRevoked[] = [
        'regulation_id' => (string) ($rev['regulation_id'] ?? ''),
        'title'         => (string) ($lang === 'en' ? ($rev['title_en'] ?? $rev['title_id'] ?? '') : ($rev['title_id'] ?? '')),
        'notice'        => (string) ($lang === 'en' ? ($rev['summary_en'] ?? $rev['summary_id'] ?? '') : ($rev['summary_id'] ?? '')),
        'revoked_date'  => (string) ($rev['expiry_date'] ?? ''),
        'replacements'  => array_map($formatDoc, $notice['replacements'] ?? []),
    ];
}

if (!headers_sent()) {
    header('Cache-Control: public, max-age=300');
}

echo json_encode([
    'ok'                 => true,
    'lang'               => $lang,
    'bundle_version'     => (string) ($cfg['bundle_version'] ?? 'v2026.12'),
    'last_verified_date' => (string) ($cfg['last_verified_date'] ?? '2026-12-13'),
    'query'              => $query,
    'total_results'      => count($formattedDocs),
    'regulations'        => $formattedDocs,
    'revoked_notices'    => $formattedRevoked,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
