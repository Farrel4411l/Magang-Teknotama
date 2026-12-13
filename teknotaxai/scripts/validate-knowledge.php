<?php
/**
 * TeknoTaxAI — Legal Corpus & Deductible Items Schema Validator (CLI)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$regPath = TTX_ROOT . '/knowledge/regulations.json';
$dedPath = TTX_ROOT . '/knowledge/deductible_items.json';

$errors = [];

$regRaw = file_get_contents($regPath);
$regJson = is_string($regRaw) ? json_decode($regRaw, true) : null;
if (!is_array($regJson) || !isset($regJson['regulations']) || !is_array($regJson['regulations'])) {
    fwrite(STDERR, "[FAIL] Invalid or unreadable knowledge/regulations.json\n");
    exit(1);
}

$validLevels = ['UU', 'PP', 'PMK', 'PER', 'SE'];
$validStatuses = ['active', 'amended', 'revoked'];
$regById = [];

$reqRegFields = [
    'id', 'regulation_id', 'hierarchy_level', 'nature', 'article', 'category',
    'applicable_entities', 'effective_date', 'status', 'verification_status',
    'source_url', 'title_id', 'title_en', 'summary_id', 'summary_en',
    'rules_excerpt_official_id', 'keywords_id', 'keywords_en', 'affected_calculators',
];

foreach ($regJson['regulations'] as $idx => $doc) {
    if (!is_array($doc)) {
        $errors[] = "regulations[{$idx}] is not an object";
        continue;
    }
    foreach ($reqRegFields as $f) {
        if (!array_key_exists($f, $doc)) {
            $errors[] = "regulations[{$idx}] missing field '{$f}'";
        }
    }
    $id = (string) ($doc['id'] ?? '');
    if ($id === '') {
        $errors[] = "regulations[{$idx}] has empty id";
        continue;
    }
    if (isset($regById[$id])) {
        $errors[] = "Duplicate regulation id: {$id}";
    }
    $regById[$id] = $doc;

    if (!in_array((string) ($doc['hierarchy_level'] ?? ''), $validLevels, true)) {
        $errors[] = "{$id}: invalid hierarchy_level";
    }
    if (!in_array((string) ($doc['status'] ?? ''), $validStatuses, true)) {
        $errors[] = "{$id}: invalid status";
    }
    $eff = (string) ($doc['effective_date'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $eff) !== 1) {
        $errors[] = "{$id}: invalid effective_date '{$eff}'";
    }
    if (isset($doc['expiry_date']) && $doc['expiry_date'] !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $doc['expiry_date']) !== 1) {
        $errors[] = "{$id}: invalid expiry_date";
    }
    $url = (string) ($doc['source_url'] ?? '');
    if (!str_starts_with($url, 'https://')) {
        $errors[] = "{$id}: source_url must be HTTPS";
    }
}

// Validate superseded_by references point to active regulations
foreach ($regById as $id => $doc) {
    if (isset($doc['superseded_by']) && is_array($doc['superseded_by'])) {
        foreach ($doc['superseded_by'] as $repId) {
            $r = (string) $repId;
            if (!isset($regById[$r])) {
                $errors[] = "{$id}: superseded_by references unknown id '{$r}'";
            } elseif (($regById[$r]['status'] ?? '') !== 'active') {
                $errors[] = "{$id}: superseded_by '{$r}' is not active";
            }
        }
    }
}

$dedRaw = file_get_contents($dedPath);
$dedJson = is_string($dedRaw) ? json_decode($dedRaw, true) : null;
if (!is_array($dedJson) || !isset($dedJson['items']) || !is_array($dedJson['items'])) {
    $errors[] = 'Invalid or unreadable knowledge/deductible_items.json';
} else {
    $seenItems = [];
    foreach ($dedJson['items'] as $idx => $item) {
        $itemId = (string) ($item['id'] ?? '');
        if ($itemId === '' || isset($seenItems[$itemId])) {
            $errors[] = "deductible_items[{$idx}]: missing or duplicate id '{$itemId}'";
            continue;
        }
        $seenItems[$itemId] = true;
        if (!in_array((string) ($item['status'] ?? ''), ['deductible', 'conditional', 'non_deductible'], true)) {
            $errors[] = "deductible_items[{$itemId}]: invalid status";
        }
        foreach (($item['regulation_ids'] ?? []) as $regRef) {
            if (!isset($regById[(string) $regRef])) {
                $errors[] = "deductible_items[{$itemId}]: unknown regulation_id '{$regRef}'";
            }
        }
    }
}

// Validate Engine & Guardrail cited IDs resolve cleanly
$engine = new TeknoTaxAI\Engine\TaxCalculationEngine();
$plannerSample = $engine->runFullPlanner([
    'entity_type'            => 'pt',
    'omzet'                  => 5000000000,
    'operating_profit'       => 800000000,
    'dividend_reinvested'    => true,
]);
foreach ($plannerSample['auto_surfaced_regulation_ids'] as $surfacedId) {
    if (!isset($regById[(string) $surfacedId])) {
        $errors[] = "TaxCalculationEngine surfaced unknown regulation ID '{$surfacedId}'";
    }
}

$activeCount = count(array_filter($regById, static fn (array $d): bool => ($d['status'] ?? '') === 'active'));
$revokedCount = count($regById) - $activeCount;
$dedCount = is_array($dedJson['items'] ?? null) ? count($dedJson['items']) : 0;

if (count($errors) > 0) {
    foreach ($errors as $e) {
        fwrite(STDERR, "[FAIL] {$e}\n");
    }
    exit(1);
}

echo "[PASS] Validated {$activeCount} active regulations, {$revokedCount} revoked notices, and {$dedCount} deductible items with zero broken links.\n";
