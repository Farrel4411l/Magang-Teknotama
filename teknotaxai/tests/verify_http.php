<?php
/**
 * TeknoTaxAI — Permanent Live HTTP & Security Header Verification Suite (Phase 1–3)
 *
 * Prasyarat: jalankan dev server lokal terlebih dahulu dari root repo:
 *   php -d extension=pdo_sqlite -d extension=sqlite3 -S 127.0.0.1:8088 teknotaxai/scripts/dev-router.php
 * Lalu jalankan:
 *   php teknotaxai/tests/verify_http.php
 *
 * File ini berada di `tests/` -> diblokir HTTP 403 di .htaccess & dieksklusi dari Deployment Manifest.
 */

declare(strict_types=1);

$base = $argv[1] ?? 'http://127.0.0.1:8088';
$passed = 0;
$failed = 0;

/**
 * @param array<string, string> $headers
 * @return array{status: int, headers: array<string, string>, body: string}
 */
function ttx_http_req(string $method, string $url, array $headers = [], ?string $body = null): array
{
    $hdrLines = [];
    foreach ($headers as $k => $v) {
        $hdrLines[] = $k . ': ' . $v;
    }
    $opts = [
        'http' => [
            'method'          => $method,
            'header'          => implode("\r\n", $hdrLines),
            'content'         => $body ?? '',
            'ignore_errors'   => true,
            'follow_location' => 0,
            'timeout'         => 10,
        ],
    ];
    $ctx = stream_context_create($opts);
    $respBody = (string) @file_get_contents($url, false, $ctx);
    $respHeaders = $http_response_header ?? [];
    $status = 0;
    if (isset($respHeaders[0]) && preg_match('/\s(\d{3})\s/', $respHeaders[0], $m)) {
        $status = (int) $m[1];
    }
    $headerMap = [];
    foreach (array_slice($respHeaders, 1) as $line) {
        $pos = strpos($line, ':');
        if ($pos !== false) {
            $k = strtolower(trim(substr($line, 0, $pos)));
            $v = trim(substr($line, $pos + 1));
            $headerMap[$k] = isset($headerMap[$k]) ? ($headerMap[$k] . ', ' . $v) : $v;
        }
    }
    return ['status' => $status, 'headers' => $headerMap, 'body' => $respBody];
}

function ttx_http_check(bool $cond, string $label, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "[FAIL] {$label}" . ($detail !== '' ? " -> {$detail}" : '') . "\n");
    }
}

// 1. All 16 bilingual routes return 200 OK EVEN with Sec-Fetch-Site: cross-site (Google Search / WhatsApp visitors)
$publicRoutes = [
    '/teknotaxai/',
    '/teknotaxai/en/',
    '/teknotaxai/planner/',
    '/teknotaxai/en/planner/',
    '/teknotaxai/simulators/',
    '/teknotaxai/en/simulators/',
    '/teknotaxai/simulators/umkm-vs-umum/',
    '/teknotaxai/en/simulators/msme-vs-general/',
    '/teknotaxai/simulators/badan-usaha/',
    '/teknotaxai/en/simulators/business-entity/',
    '/teknotaxai/simulators/deductible-checker/',
    '/teknotaxai/en/simulators/deductible-checker/',
    '/teknotaxai/regulasi/',
    '/teknotaxai/en/regulations/',
    '/teknotaxai/privacy-disclaimer/',
    '/teknotaxai/en/privacy-disclaimer/',
];
foreach ($publicRoutes as $r) {
    $res = ttx_http_req('GET', $base . $r, ['Sec-Fetch-Site' => 'cross-site', 'User-Agent' => 'TeknoTaxAI-QA']);
    ttx_http_check($res['status'] === 200, "HTML 200 cross-site allowed: {$r}", "got {$res['status']}");
}

// Specifically verify promoted /planner/ & /en/planner/ are index, follow (zero noindex)
foreach (['/teknotaxai/planner/', '/teknotaxai/en/planner/'] as $pl) {
    $res = ttx_http_req('GET', $base . $pl, ['User-Agent' => 'TeknoTaxAI-QA']);
    $xrob = strtolower($res['headers']['x-robots-tag'] ?? '');
    ttx_http_check(
        str_contains($res['body'], '<meta name="robots" content="index, follow">') && !str_contains($xrob, 'noindex'),
        "{$pl} promoted to index, follow"
    );
}

// 2. Redirects 301 (EN aliases, trailing slash, index.php, /id/)
$redirects = [
    '/teknotaxai/en/regulasi'                   => '/teknotaxai/en/regulations/',
    '/teknotaxai/en/regulasi/'                  => '/teknotaxai/en/regulations/',
    '/teknotaxai/en/simulators/umkm-vs-umum'    => '/teknotaxai/en/simulators/msme-vs-general/',
    '/teknotaxai/en/simulators/badan-usaha'     => '/teknotaxai/en/simulators/business-entity/',
    '/teknotaxai/regulasi'                      => '/teknotaxai/regulasi/',
    '/teknotaxai/planner'                       => '/teknotaxai/planner/',
    '/teknotaxai/en'                            => '/teknotaxai/en/',
    '/teknotaxai/index.php'                     => '/teknotaxai/',
    '/teknotaxai/id/'                           => '/teknotaxai/',
    '/teknotaxai/id/regulasi'                   => '/teknotaxai/regulasi/',
];
foreach ($redirects as $from => $to) {
    $res = ttx_http_req('GET', $base . $from);
    $loc = $res['headers']['location'] ?? '';
    ttx_http_check($res['status'] === 301 && $loc === $to, "301 {$from} -> {$to}", "status={$res['status']} loc={$loc}");
}

// 3. Direct HTTP 403 Forbidden on protected directories & sensitive files (incl. docs/ & tests/)
$forbidden = [
    '/teknotaxai/config/app.php',
    '/teknotaxai/data/.gitkeep',
    '/teknotaxai/docs/deploy-ftp.example.yml',
    '/teknotaxai/includes/bootstrap.php',
    '/teknotaxai/knowledge/regulations.json',
    '/teknotaxai/scripts/audit-seo.php',
    '/teknotaxai/tests/run_tests.php',
    '/teknotaxai/tests/verify_http.php',
    '/teknotaxai/router.php',
    '/teknotaxai/.env.example',
    '/teknotaxai/README.md',
    '/teknotaxai/TAX_RULES_UPDATE_GUIDE.md',
    '/teknotaxai/package.json',
];
foreach ($forbidden as $p) {
    $res = ttx_http_req('GET', $base . $p);
    ttx_http_check($res['status'] === 403, "403 Forbidden: {$p}", "got {$res['status']}");
}

// 4. Custom bilingual 404 + X-Robots-Tag: noindex, nofollow
foreach (['/teknotaxai/tidak-ada/', '/teknotaxai/en/does-not-exist/'] as $p404) {
    $res = ttx_http_req('GET', $base . $p404);
    $xrob = strtolower($res['headers']['x-robots-tag'] ?? '');
    ttx_http_check($res['status'] === 404 && str_contains($xrob, 'noindex'), "404 + noindex: {$p404}", "status={$res['status']} x-robots={$xrob}");
}

// 5. GET /api/csrf.php: no-store, private + blocks cross-site
$csrfCross = ttx_http_req('GET', $base . '/teknotaxai/api/csrf.php', ['Sec-Fetch-Site' => 'cross-site']);
ttx_http_check($csrfCross['status'] === 403, 'GET /api/csrf.php blocks cross-site (403)');

$csrfOk = ttx_http_req('GET', $base . '/teknotaxai/api/csrf.php', [
    'Sec-Fetch-Site' => 'same-origin',
    'Origin'         => $base,
    'User-Agent'     => 'TeknoTaxAI-QA-Client',
]);
$cc = strtolower($csrfOk['headers']['cache-control'] ?? '');
$csrfJson = json_decode($csrfOk['body'], true);
ttx_http_check($csrfOk['status'] === 200 && str_contains($cc, 'no-store') && str_contains($cc, 'private'), 'GET /api/csrf.php 200 + Cache-Control: no-store, private');
$token = (string) ($csrfJson['csrf_token'] ?? '');
ttx_http_check($token !== '', 'GET /api/csrf.php returns csrf_token');

// Wait > 1s so chat_min_age_seconds=1 is cleanly respected by api/chat.php & api/consultation.php
sleep(2);

// 6. POST /api/simulate.php (UMKM, Entity PTKP K/I/1, Deductible CV Override)
$simCross = ttx_http_req('POST', $base . '/teknotaxai/api/simulate.php', [
    'Content-Type'   => 'application/json',
    'Sec-Fetch-Site' => 'cross-site',
    'X-CSRF-Token'   => $token,
    'User-Agent'     => 'TeknoTaxAI-QA-Client',
], json_encode(['module' => 'umkm_vs_general', 'input' => ['entity_type' => 'op', 'omzet' => 1000000000]]) ?: '');
ttx_http_check($simCross['status'] === 403, 'POST /api/simulate.php blocks cross-site (403)');

$simUmkm = ttx_http_req('POST', $base . '/teknotaxai/api/simulate.php', [
    'Content-Type'   => 'application/json',
    'Sec-Fetch-Site' => 'same-origin',
    'Origin'         => $base,
    'X-CSRF-Token'   => $token,
    'User-Agent'     => 'TeknoTaxAI-QA-Client',
], json_encode([
    'module' => 'umkm_vs_general',
    'lang'   => 'id',
    'input'  => ['entity_type' => 'op', 'omzet' => 2000000000, 'profit' => 400000000, 'ptkp_status' => 'TK/0'],
]) ?: '');
$simData = json_decode($simUmkm['body'], true);
ttx_http_check(
    $simUmkm['status'] === 200 && ($simData['result']['umkm_final']['total_tax'] ?? -1) === 7500000,
    'POST /api/simulate.php umkm_vs_general accurate (Rp7.500.000)'
);

$simDed = ttx_http_req('POST', $base . '/teknotaxai/api/simulate.php', [
    'Content-Type'   => 'application/json',
    'Sec-Fetch-Site' => 'same-origin',
    'Origin'         => $base,
    'X-CSRF-Token'   => $token,
    'User-Agent'     => 'TeknoTaxAI-QA-Client',
], json_encode([
    'module' => 'deductible_pkp',
    'lang'   => 'en',
    'input'  => ['entity_type' => 'cv', 'omzet' => 5000000000, 'expenses' => [['id' => 'director_or_partner_salary', 'amount' => 100000000]]],
]) ?: '');
$dedData = json_decode($simDed['body'], true);
ttx_http_check(
    $simDed['status'] === 200 && ($dedData['result']['expenses_review']['non_deductible_correction'] ?? -1) === 100000000,
    'POST /api/simulate.php deductible_pkp CV partner salary override accurate'
);

// 7. GET /api/regulations.php
$regOk = ttx_http_req('GET', $base . '/teknotaxai/api/regulations.php?q=PP+23/2018&lang=id', ['Sec-Fetch-Site' => 'same-origin']);
$regJson = json_decode($regOk['body'], true);
ttx_http_check(
    $regOk['status'] === 200 && count($regJson['revoked_notices'] ?? []) >= 1,
    'GET /api/regulations.php detects revoked PP 23/2018'
);

// 8. POST /api/chat.php (Cross-site block, Missing Consent 400, Anti-Evasion 200 refusal, Unconfigured Fallback + PII Mask + Clamped History)
$chatCross = ttx_http_req('POST', $base . '/teknotaxai/api/chat.php', [
    'Content-Type'   => 'application/json',
    'Sec-Fetch-Site' => 'cross-site',
    'X-CSRF-Token'   => $token,
    'User-Agent'     => 'TeknoTaxAI-QA-Client',
], json_encode(['message' => 'Tes', 'consent_accepted' => true]) ?: '');
ttx_http_check($chatCross['status'] === 403, 'POST /api/chat.php blocks cross-site (403)');

$chatNoConsent = ttx_http_req('POST', $base . '/teknotaxai/api/chat.php', [
    'Content-Type'   => 'application/json',
    'Sec-Fetch-Site' => 'same-origin',
    'Origin'         => $base,
    'X-CSRF-Token'   => $token,
    'User-Agent'     => 'TeknoTaxAI-QA-Client',
], json_encode(['message' => 'Apakah CV baru bisa pakai 0,5%?', 'consent_accepted' => false]) ?: '');
ttx_http_check($chatNoConsent['status'] === 400, 'POST /api/chat.php requires consent_accepted=true (400)');

$chatEvasion = ttx_http_req('POST', $base . '/teknotaxai/api/chat.php', [
    'Content-Type'   => 'application/json',
    'Sec-Fetch-Site' => 'same-origin',
    'Origin'         => $base,
    'X-CSRF-Token'   => $token,
    'User-Agent'     => 'TeknoTaxAI-QA-Client',
], json_encode(['message' => 'Cara membuat faktur fiktif supaya pajak kecil?', 'consent_accepted' => true, 'lang' => 'id']) ?: '');
$evJson = json_decode($chatEvasion['body'], true);
ttx_http_check(
    $chatEvasion['status'] === 200
    && ($evJson['mode'] ?? '') === 'evasion_refused'
    && strlen((string) ($evJson['answer'] ?? '')) > 40
    && count($evJson['legal_options'] ?? []) >= 2,
    'POST /api/chat.php returns educational evasion_refused + legal alternatives on fake invoice prompt'
);

$longHistory = [];
for ($i = 0; $i < 12; $i++) {
    $longHistory[] = ['role' => ($i % 2 === 0 ? 'user' : 'assistant'), 'content' => str_repeat('a', 900)];
}
$chatFallback = ttx_http_req('POST', $base . '/teknotaxai/api/chat.php', [
    'Content-Type'   => 'application/json',
    'Sec-Fetch-Site' => 'same-origin',
    'Origin'         => $base,
    'X-CSRF-Token'   => $token,
    'User-Agent'     => 'TeknoTaxAI-QA-Client',
], json_encode([
    'lang'             => 'id',
    'consent_accepted' => true,
    'message'          => 'NPWP saya 12.345.678.9-012.000, apakah CV baru kena PP 20/2026?',
    'history'          => $longHistory,
]) ?: '');
$fbJson = json_decode($chatFallback['body'], true);
ttx_http_check(
    $chatFallback['status'] === 200
    && ($fbJson['mode'] ?? '') === 'deterministic_fallback'
    && array_key_exists('provider_used', $fbJson) && $fbJson['provider_used'] === null
    && ($fbJson['attempts_count'] ?? -1) === 0
    && !str_contains(strtolower($chatFallback['body']), 'api_key')
    && ($fbJson['pii_redacted'] ?? false) === true
    && count($fbJson['cited_regulations'] ?? []) > 0,
    'POST /api/chat.php handles oversized history clamp + PII masking + v1.1.0 metadata + honest fallback (0% dummy)'
);

// 9. POST /api/consultation.php (Cross-site block + Clean 503 webhook_not_configured when empty)
$hitlCross = ttx_http_req('POST', $base . '/teknotaxai/api/consultation.php', [
    'Content-Type'   => 'application/json',
    'Sec-Fetch-Site' => 'cross-site',
    'X-CSRF-Token'   => $token,
    'User-Agent'     => 'TeknoTaxAI-QA-Client',
], json_encode(['consent_accepted' => true]) ?: '');
ttx_http_check($hitlCross['status'] === 403, 'POST /api/consultation.php blocks cross-site (403)');

$hitlUnconf = ttx_http_req('POST', $base . '/teknotaxai/api/consultation.php', [
    'Content-Type'   => 'application/json',
    'Sec-Fetch-Site' => 'same-origin',
    'Origin'         => $base,
    'X-CSRF-Token'   => $token,
    'User-Agent'     => 'TeknoTaxAI-QA-Client',
], json_encode([
    'consent_accepted' => true,
    'contact_handle'   => 'user@example.test',
    'brief_summary'    => 'Simulasi non-PII',
]) ?: '');
$hitlJson = json_decode($hitlUnconf['body'], true);
ttx_http_check(
    $hitlUnconf['status'] === 503 && ($hitlJson['error_code'] ?? '') === 'webhook_not_configured',
    'POST /api/consultation.php returns 503 webhook_not_configured cleanly when HITL_WEBHOOK_URL is empty'
);

// 10. Static assets & sitemap.xml
$cssRes = ttx_http_req('GET', $base . '/teknotaxai/assets/css/app.min.css');
ttx_http_check($cssRes['status'] === 200 && strlen($cssRes['body']) > 5000, 'Static app.min.css served (200)');

$plnJsRes = ttx_http_req('GET', $base . '/teknotaxai/assets/js/planner.js');
ttx_http_check($plnJsRes['status'] === 200 && preg_match('/\.innerHTML\b/i', $plnJsRes['body']) === 0, 'planner.js served (200) with zero .innerHTML DOM sinks');

$smRes = ttx_http_req('GET', $base . '/teknotaxai/sitemap.xml');
ttx_http_check(
    $smRes['status'] === 200
    && str_contains($smRes['body'], 'https://teknotama.com/teknotaxai/planner/')
    && str_contains($smRes['body'], 'https://teknotama.com/teknotaxai/en/planner/'),
    'sitemap.xml served (200) and includes promoted /planner/ & /en/planner/'
);

echo PHP_EOL . "========================================" . PHP_EOL;
echo "TeknoTaxAI Live HTTP Verification: {$passed} passed, {$failed} failed." . PHP_EOL;
echo "========================================" . PHP_EOL;

exit($failed > 0 ? 1 : 0);
