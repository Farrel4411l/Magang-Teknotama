<?php
/**
 * TeknoResearch — Automated Unit & Integration Test Suite (PHP 8.3-strict)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/App.php';
require_once dirname(__DIR__) . '/src/AdminAuth.php';
require_once dirname(__DIR__) . '/src/AdminController.php';

$pass = 0;
$fail = 0;

$assert = static function (bool $cond, string $label) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
    } else {
        $fail++;
        fwrite(STDERR, "[FAIL] {$label}\n");
    }
};

// 1. MarkdownParser XSS Defense
$xssInput = "## Heading One\n\nHello <script>alert(1)</script> and [bad](javascript:alert(2)) and [ok](https://teknotama.com/) with **bold** and `<code>`.";
$parsedHtml = MarkdownParser::toHtml($xssInput);
$assert(!str_contains($parsedHtml, '<script>'), 'MarkdownParser escapes raw <script> tags');
$assert(!str_contains($parsedHtml, 'javascript:'), 'MarkdownParser strips javascript: URLs');
$assert(str_contains($parsedHtml, '<a href="https://teknotama.com/" target="_blank" rel="noopener noreferrer">ok</a>'), 'MarkdownParser permits safe https links');
$assert(str_contains($parsedHtml, '<strong>bold</strong>'), 'MarkdownParser renders bold');
$assert(str_contains($parsedHtml, '<h2 id="heading-one">Heading One</h2>'), 'MarkdownParser generates heading IDs');

$h1Downgrade = MarkdownParser::toHtml("# Must Not Be H1");
$assert(!str_contains($h1Downgrade, '<h1') && str_contains($h1Downgrade, '<h2'), 'MarkdownParser downgrades # to <h2>');

// 2. CitationBuilder Formatting
$repo = new ContentRepository();
$seedPaper = $repo->findPaperBySlug('enterprise-zero-trust-campus-network-architecture', false);
$assert($seedPaper !== null, 'Seed paper #1 loads successfully');
if ($seedPaper !== null) {
    $cites = CitationBuilder::buildAll($seedPaper, (array) $seedPaper['_authors']);
    $assert(str_contains($cites['apa'], 'Hartono, B., & Teknotama Systems Engineering Group (2026).'), 'APA author formatting combines personal initials and group name');
    $assert(str_contains($cites['ieee'], 'B. Hartono and Teknotama Systems Engineering Group'), 'IEEE author formatting');
    $assert(str_starts_with($cites['bibtex'], '@techreport{'), 'BibTeX uses @techreport for technical-whitepaper');
    $assert(str_contains($cites['bibtex'], 'https://teknotama.com/teknoresearch/en/papers/enterprise-zero-trust-campus-network-architecture/'), 'BibTeX consolidates canonical English URL');
}

// 3. Layered Storage & Filtering in Isolated Temp Dir
$tmpRoot = sys_get_temp_dir() . '/tr_unit_' . bin2hex(random_bytes(4));
$tmpData = $tmpRoot . '/data';
AtomicStore::ensureDataStructure($tmpData);

$testRepo = new ContentRepository(TR_ROOT, $tmpData);
$allSeed = $testRepo->getAllPapers(false);
$assert(count($allSeed) === 3, 'Repository returns 3 seed papers initially');
$filteredYear = $testRepo->filterPapers($allSeed, ['year' => '2025']);
$assert(count($filteredYear) === 1 && $filteredYear[0]['slug'] === 'hybrid-cloud-resilience-indonesian-enterprise-erp', 'Year filter 2025 matches 1 paper');
$filteredTopic = $testRepo->filterPapers($allSeed, ['topic' => 'edge-ai-telemetry']);
$assert(count($filteredTopic) === 1, 'Topic filter matches Edge AI paper');

// 4. SchemaValidator Checks
$badPdfFile = $tmpRoot . '/fake.pdf';
file_put_contents($badPdfFile, '<html>not a pdf</html>');
$assert(!SchemaValidator::isValidPdfFile($badPdfFile), 'SchemaValidator rejects non-PDF payload');
$realPdf = TR_ROOT . '/content/papers/enterprise-zero-trust-campus-network-architecture/paper.pdf';
$assert(SchemaValidator::isValidPdfFile($realPdf), 'SchemaValidator accepts real seed PDF');

// 5. AdminAuth Setup Guardrails (Production vs Secret Key)
define('TR_FORCE_PROD_MODE', true);
$assert(AdminAuth::setupStatus($tmpData, $tmpRoot . '/missing_secrets.php') === 'blocked_missing_secret', 'Production blocks first-run setup without admin_secrets.php');

$secretFile = $tmpRoot . '/admin_secrets.php';
file_put_contents($secretFile, "<?php return ['setup_secret_key' => 'super-strong-random-key-at-least-32-chars'];\n");
$assert(AdminAuth::setupStatus($tmpData, $secretFile) === 'needs_setup_with_key', 'Detects needs_setup_with_key when secrets file exists');

$badSetup = AdminAuth::createFirstAdmin('lead_admin', 'Lead Admin', 'StrongPass123!', 'wrong-key', $tmpData, $secretFile);
$assert(!$badSetup['ok'], 'Rejects wrong setup secret key');

$okSetup = AdminAuth::createFirstAdmin('lead_admin', 'Lead Admin', 'StrongPass123!', 'super-strong-random-key-at-least-32-chars', $tmpData, $secretFile);
$assert($okSetup['ok'] === true, 'Creates first admin with valid secret key');
$assert(AdminAuth::setupStatus($tmpData, $secretFile) === 'ready', 'Setup status switches to ready after first admin created');

// 6. Store Overlay (Add Subsidiary + Soft Delete + Restore)
$storeEntities = [[
    'id' => 'teknotama-cloud',
    'slug' => 'pt-teknotama-cloud-nusantara',
    'name' => 'PT Teknotama Cloud Nusantara',
    'short_name' => 'Teknotama Cloud',
    'type' => 'subsidiary',
    'locked' => false,
    'status' => 'active',
    'website' => 'https://teknotama.com/',
    'logo' => '',
    'founded_year' => 2026,
    'headquarters' => 'Jakarta',
    'tagline' => ['en' => 'Cloud Reliability', 'id' => 'Keandalan Cloud'],
    'description' => ['en' => 'Cloud infrastructure subsidiary.', 'id' => 'Anak perusahaan infrastruktur cloud.'],
    'research_focus' => ['Cloud Infrastructure'],
]];
AtomicStore::writeJson($tmpData . '/store/entities.json', $storeEntities);
$mergedEntities = $testRepo->getAllEntities(false);
$assert(count($mergedEntities) === 2, 'Layered store merges new subsidiary with parent entity');

// Trash hides entity
AtomicStore::writeJson($tmpData . '/trash.json', [[
    'trash_id' => 't1', 'item_type' => 'entity', 'item_key' => 'teknotama-cloud',
    'label' => 'PT Teknotama Cloud Nusantara', 'origin' => 'store',
    'deleted_by' => 'lead_admin', 'deleted_at' => date(DATE_ATOM),
]]);
$assert(count($testRepo->getAllEntities(false)) === 1, 'Soft-deleted subsidiary is hidden from public catalog');

// Restore brings it back
AtomicStore::writeJson($tmpData . '/trash.json', []);
$assert(count($testRepo->getAllEntities(false)) === 2, 'Restoring from trash makes subsidiary visible again');

// 7. Live HTTP Server Tests (php -S)
$sock = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
$assert($sock !== false, 'Bound ephemeral port for PHP dev server');
$addr = $sock ? stream_socket_get_name($sock, false) : '127.0.0.1:18923';
if ($sock) {
    fclose($sock);
}
$parts = explode(':', (string) $addr);
$port = end($parts);
$baseUrl = 'http://127.0.0.1:' . $port;

$nullDev = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
$cmd = [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', TR_ROOT, TR_ROOT . '/index.php'];
$proc = proc_open($cmd, [0 => ['file', $nullDev, 'r'], 1 => ['file', $nullDev, 'w'], 2 => ['file', $nullDev, 'w']], $pipes, TR_ROOT);
$assert(is_resource($proc), 'Started local PHP server for HTTP integration tests');

$httpReq = static function (string $url, array $headers = []): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_PROXY, '');
    curl_setopt($ch, CURLOPT_NOPROXY, '*');
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    if (count($headers) > 0) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $err = curl_error($ch);
    curl_close($ch);
    $rawStr = is_string($raw) ? $raw : '';
    return ['code' => $code, 'headers' => substr($rawStr, 0, $hSize), 'body' => substr($rawStr, $hSize), 'err' => $err];
};

// Wait for server (backup data dir temporarily so admin setup stays clean)
$liveData = TR_ROOT . '/data';
$bakData = sys_get_temp_dir() . '/tr_http_bak_' . bin2hex(random_bytes(4));
$hadData = false;
if (is_dir($liveData)) {
    @rename($liveData, $bakData);
    $hadData = true;
}

$ready = false;
for ($w = 0; $w < 40; $w++) {
    $probe = $httpReq($baseUrl . '/teknoresearch/en/');
    if ($probe['code'] === 200) {
        $ready = true;
        break;
    }
    usleep(100000);
}
if (!$ready) {
    fwrite(STDERR, "[DEBUG] url={$baseUrl} code={$probe['code']} err={$probe['err']} body=" . trim($probe['body']) . "\n");
}
$assert($ready, 'Local PHP test server became ready');

if ($ready) {
    // Root 301 preserving ?ref=
    $rRoot = $httpReq($baseUrl . '/teknoresearch/?ref=teknotamacom');
    $assert($rRoot['code'] === 301 && str_contains($rRoot['headers'], 'Location: /teknoresearch/id/?ref=teknotamacom'), 'Root /teknoresearch/?ref=teknotamacom redirects 301 preserving query string');

    // 403 Protections
    $rJson = $httpReq($baseUrl . '/teknoresearch/content/entities.json');
    $assert($rJson['code'] === 403, 'Direct access to content/entities.json returns HTTP 403');
    $rMd = $httpReq($baseUrl . '/teknoresearch/AGENTS.md');
    $assert($rMd['code'] === 403, 'Direct access to AGENTS.md returns HTTP 403');
    $rSrc = $httpReq($baseUrl . '/teknoresearch/src/App.php');
    $assert($rSrc['code'] === 403, 'Direct access to src/App.php returns HTTP 403');

    // PDF 200 & 206 Partial Content
    $rPdf = $httpReq($baseUrl . '/teknoresearch/papers/enterprise-zero-trust-campus-network-architecture/paper.pdf');
    $assert($rPdf['code'] === 200 && str_starts_with($rPdf['body'], '%PDF-'), 'Canonical PDF endpoint streams valid PDF (HTTP 200)');
    $rRange = $httpReq($baseUrl . '/teknoresearch/papers/enterprise-zero-trust-campus-network-architecture/paper.pdf', ['Range: bytes=0-63']);
    $assert($rRange['code'] === 206 && strlen($rRange['body']) === 64 && str_starts_with($rRange['body'], '%PDF-'), 'Canonical PDF endpoint supports HTTP 206 Range streaming');

    // BibTeX download
    $rBib = $httpReq($baseUrl . '/teknoresearch/papers/enterprise-zero-trust-campus-network-architecture/citation.bib');
    $assert($rBib['code'] === 200 && str_contains($rBib['body'], '@techreport{'), 'BibTeX endpoint serves valid .bib file');

    // 404 + noindex
    $r404 = $httpReq($baseUrl . '/teknoresearch/en/papers/does-not-exist/');
    $assert($r404['code'] === 404 && str_contains(strtolower($r404['headers']), 'x-robots-tag: noindex, nofollow'), 'Unknown route returns HTTP 404 with X-Robots-Tag: noindex, nofollow');

    // Admin noindex & 0 GTM
    $rAdmin = $httpReq($baseUrl . '/teknoresearch/admin/');
    $assert($rAdmin['code'] === 200 && str_contains(strtolower($rAdmin['headers']), 'x-robots-tag: noindex, nofollow, noarchive') && !str_contains($rAdmin['body'], TR_GTM_ID), 'Admin Studio enforces noindex, nofollow, noarchive and zero GTM');
}

// 8. AdminAuth Login Rate Limit & RBAC Checks
$assert(AdminAuth::isAdmin(['role' => 'admin']) === true, 'Admin role passes isAdmin');
$assert(AdminAuth::isAdmin(['role' => 'editor']) === false, 'Editor role fails isAdmin');
$_SERVER['REMOTE_ADDR'] = '198.51.100.42';
for ($attempt = 0; $attempt < 8; $attempt++) {
    $res = AdminAuth::attemptLogin('lead_admin', 'wrongpass', $tmpData);
    $assert(($res['status'] ?? 0) === 401, 'Failed login returns 401 before lockout #' . ($attempt + 1));
}
$locked = AdminAuth::attemptLogin('lead_admin', 'StrongPass123!', $tmpData);
$assert(($locked['status'] ?? 0) === 429, '9th login attempt within 10m returns HTTP 429 rate limit');

if (is_resource($proc)) {
    foreach ($pipes as $p) {
        if (is_resource($p)) {
            fclose($p);
        }
    }
    proc_terminate($proc);
    proc_close($proc);
}

$rmTree = static function (string $dir): void {
    if (!is_dir($dir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
        if ($f->isDir()) {
            @rmdir($f->getPathname());
        } else {
            @unlink($f->getPathname());
        }
    }
    @rmdir($dir);
};

$rmTree($tmpRoot);
if (!$hadData) {
    $rmTree($liveData);
} else {
    $rmTree($liveData);
    @rename($bakData, $liveData);
}

echo sprintf("Unit & Integration Tests: %d PASSED, %d FAILED\n", $pass, $fail);
exit($fail > 0 ? 1 : 0);
