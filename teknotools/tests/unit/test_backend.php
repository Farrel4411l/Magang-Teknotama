<?php
/**
 * TeknoTools — Backend Security & Repository Unit Tests (PHP 8.3-strict)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/storage.php';
require_once dirname(__DIR__, 2) . '/includes/rate_limit.php';
require_once dirname(__DIR__, 2) . '/includes/csrf_token.php';
require_once dirname(__DIR__, 2) . '/includes/request_repository.php';
require_once dirname(__DIR__, 2) . '/api/dns-ssl.php';
require_once dirname(__DIR__, 2) . '/api/requests.php';

$passed = 0;
$failed = 0;

function tkt_assert(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "[FAIL] {$label}" . PHP_EOL);
    }
}

$tmpDb = sys_get_temp_dir() . '/tkt_unit_' . bin2hex(random_bytes(4)) . '.sqlite3';
$pdo = tkt_pdo($tmpDb);

// 1. SQLite Schema & Initial Seed
$seedCount = (int) $pdo->query('SELECT COUNT(*) FROM tool_requests')->fetchColumn();
tkt_assert($seedCount >= 3, 'Initial DB seeding created starter requests');

// 2. DNS Domain Validation & Anti-SSRF IP Filtering
tkt_assert(tkt_dns_normalize_domain('https://Teknotama.COM/about')['domain'] === 'teknotama.com', 'Normalizes URL to domain');
tkt_assert(tkt_dns_normalize_domain('127.0.0.1')['ok'] === false, 'Blocks IPv4 loopback literal');
tkt_assert(tkt_dns_normalize_domain('169.254.169.254')['ok'] === false, 'Blocks AWS metadata IP literal');
tkt_assert(tkt_dns_normalize_domain('[::1]')['ok'] === false, 'Blocks IPv6 loopback');
tkt_assert(tkt_dns_normalize_domain('localhost')['ok'] === false, 'Blocks localhost');
tkt_assert(tkt_dns_normalize_domain('printer.local')['ok'] === false, 'Blocks .local domain');
tkt_assert(tkt_dns_normalize_domain('db.internal')['ok'] === false, 'Blocks .internal domain');
tkt_assert(tkt_dns_normalize_domain('example.com:8443')['ok'] === false, 'Blocks custom port');
tkt_assert(tkt_dns_normalize_domain('user:pass@example.com')['ok'] === false, 'Blocks userinfo @ injection');

tkt_assert(tkt_is_public_ip('127.0.0.1') === false, 'tkt_is_public_ip blocks 127.0.0.1');
tkt_assert(tkt_is_public_ip('10.20.30.40') === false, 'tkt_is_public_ip blocks 10/8');
tkt_assert(tkt_is_public_ip('172.16.0.5') === false, 'tkt_is_public_ip blocks 172.16/12');
tkt_assert(tkt_is_public_ip('192.168.1.1') === false, 'tkt_is_public_ip blocks 192.168/16');
tkt_assert(tkt_is_public_ip('100.64.5.1') === false, 'tkt_is_public_ip blocks CGNAT 100.64/10');
tkt_assert(tkt_is_public_ip('169.254.169.254') === false, 'tkt_is_public_ip blocks metadata 169.254/16');
tkt_assert(tkt_is_public_ip('::ffff:127.0.0.1') === false, 'tkt_is_public_ip blocks IPv4-mapped ::ffff:127.0.0.1');
tkt_assert(tkt_is_public_ip('fc00::1') === false, 'tkt_is_public_ip blocks IPv6 ULA fc00::/7');
tkt_assert(tkt_is_public_ip('fe80::1') === false, 'tkt_is_public_ip blocks IPv6 link-local');
tkt_assert(tkt_is_public_ip('8.8.8.8') === true, 'tkt_is_public_ip allows 8.8.8.8');
tkt_assert(tkt_is_public_ip('2606:4700:4700::1111') === true, 'tkt_is_public_ip allows public IPv6');

// 3. Rate Limit Enforcement (DNS 15 req/min -> 16th hits 429)
$rlHash = tkt_hash_identifier('unit-rl-user');
$rlOk = true;
for ($i = 0; $i < 15; $i++) {
    $res = tkt_rate_limit_consume($pdo, 'test_dns_min', $rlHash, 60, 15);
    if (!$res['allowed']) {
        $rlOk = false;
    }
}
$rlBlocked = tkt_rate_limit_consume($pdo, 'test_dns_min', $rlHash, 60, 15);
tkt_assert($rlOk === true && $rlBlocked['allowed'] === false, 'Rate limiter allows 15 hits and blocks 16th');

// 4. HMAC Token & Request Board Security
$_SERVER['HTTP_USER_AGENT'] = 'UnitTestAgent/1.0';
$freshTok = tkt_issue_action_token();
tkt_assert(tkt_verify_action_token($freshTok, 0, 60)['ok'] === true, 'Validates freshly issued HMAC token');
tkt_assert(tkt_verify_action_token($freshTok, 5, 60)['ok'] === false, 'Time-trap rejects too-fast submission');
tkt_assert(tkt_verify_action_token($freshTok . 'tamper', 0, 60)['ok'] === false, 'Rejects tampered HMAC signature');

// Craft token backdated by 5s so create test passes time-trap cleanly
$tsOld = time() - 5;
$payloadOld = $tsOld . '|deadbeef|' . tkt_ua_fingerprint();
$oldTok = tkt_b64url_encode($payloadOld) . '.' . tkt_b64url_encode(hash_hmac('sha256', $payloadOld, tkt_get_app_key(), true));

$ipHashA = tkt_hash_identifier('198.51.100.10');
$voterA = tkt_hash_identifier('voter-A');
$voterB = tkt_hash_identifier('voter-B');

// Honeypot check
$hpRes = tkt_handle_requests_api('POST', [], [
    'action'          => 'create',
    'title'           => 'Valid Tool Name',
    'description'     => 'Valid description text long enough.',
    'category'        => 'developer-text',
    'company_website' => 'https://spam.invalid',
], $oldTok, $pdo, $tktCategories, $ipHashA, $voterA, true);
tkt_assert($hpRes['status_code'] === 400, 'Honeypot blocks bot submission');

// Anti-URL & XSS check
$xssRes = tkt_handle_requests_api('POST', [], [
    'action'      => 'create',
    'title'       => '<script>alert(1)</script> Tool',
    'description' => 'Check https://evil.example/payload here',
    'category'    => 'developer-text',
], $oldTok, $pdo, $tktCategories, $ipHashA, $voterA, true);
tkt_assert($xssRes['status_code'] === 422, 'Rejects HTML tags & URLs in request payload');

// Valid creation
$createRes = tkt_handle_requests_api('POST', [], [
    'action'      => 'create',
    'title'       => 'Base64 & URL Encoder Decoder',
    'description' => 'Quickly encode and decode Base64 strings and URL parameters locally in browser.',
    'category'    => 'developer-text',
    'lang'        => 'en',
], $oldTok, $pdo, $tktCategories, $ipHashA, $voterA, true);
tkt_assert($createRes['status_code'] === 201 && ($createRes['body']['item']['votes_count'] ?? 0) === 1, 'Creates request with initial vote=1');

$createdId = (int) ($createRes['body']['item']['id'] ?? 0);

// Toggle vote (voterA unvotes -> 0, then voterB votes -> 1, then voterA re-votes -> 2)
$unvoteA = tkt_handle_requests_api('POST', [], ['action' => 'vote', 'request_id' => $createdId], $freshTok, $pdo, $tktCategories, $ipHashA, $voterA, true);
tkt_assert($unvoteA['status_code'] === 200 && $unvoteA['body']['votes_count'] === 0 && $unvoteA['body']['has_voted'] === false, 'Voter A toggle unvotes cleanly');

$voteB = tkt_handle_requests_api('POST', [], ['action' => 'vote', 'request_id' => $createdId], $freshTok, $pdo, $tktCategories, $ipHashA, $voterB, true);
tkt_assert($voteB['status_code'] === 200 && $voteB['body']['votes_count'] === 1 && $voteB['body']['has_voted'] === true, 'Voter B upvote increments cleanly');

// Daily request create limit (3/day)
tkt_handle_requests_api('POST', [], ['action' => 'create', 'title' => 'Tool Request Two', 'description' => 'Another useful tool description.', 'category' => 'other'], $oldTok, $pdo, $tktCategories, $ipHashA, $voterA, true);
tkt_handle_requests_api('POST', [], ['action' => 'create', 'title' => 'Tool Request Three', 'description' => 'Third useful tool description.', 'category' => 'other'], $oldTok, $pdo, $tktCategories, $ipHashA, $voterA, true);
$fourth = tkt_handle_requests_api('POST', [], ['action' => 'create', 'title' => 'Tool Request Four', 'description' => 'Fourth useful tool description.', 'category' => 'other'], $oldTok, $pdo, $tktCategories, $ipHashA, $voterA, true);
tkt_assert($fourth['status_code'] === 429, 'Blocks 4th tool suggestion within 24 hours');

// Clean up temp sqlite
$pdo = null;
@unlink($tmpDb);
@unlink($tmpDb . '-wal');
@unlink($tmpDb . '-shm');

echo "Backend Unit Tests: {$passed} PASS, {$failed} FAIL" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
