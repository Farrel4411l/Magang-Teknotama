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
require_once dirname(__DIR__, 2) . '/api/pr-kol-dss.php';
require_once dirname(__DIR__, 2) . '/api/queue.php';
require_once dirname(__DIR__, 2) . '/api/coworking-queue.php';
require_once dirname(__DIR__, 2) . '/api/group-queue.php';
require_once dirname(__DIR__, 2) . '/api/ship-queue.php';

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

// 5. Tool #8 AI PR & KOL DSS Gateway Security & Input Validation (Mocked Transport)
putenv('DSS_CLOUD_BACKEND_URL=https://unit-test.invalid');
putenv('DSS_BACKEND_API_KEY=unit_test_dummy_key_123456');

$vShort = tkt_dss_validate_audit_input(['mode' => 'live', 'keyword' => 'x']);
tkt_assert($vShort['ok'] === false, 'DSS rejects keyword shorter than 2 chars');

$vXss = tkt_dss_validate_audit_input(['mode' => 'custom', 'keyword' => 'BrandX', 'custom_text' => '<script>alert(1)</script> keluhan panjang sekali untuk test']);
tkt_assert($vXss['ok'] === false, 'DSS rejects HTML tags in custom VoC input');

$vKey = tkt_dss_validate_audit_input(['mode' => 'live', 'keyword' => 'BrandX', 'gemini_api_key' => "bad\nheader"]);
tkt_assert($vKey['ok'] === false, 'DSS rejects malformed/newline Gemini API key');

$vValid = tkt_dss_validate_audit_input(['mode' => 'live', 'keyword' => '  Tolak   Angin  ', 'niche' => 'UnknownNiche', 'total_budget' => 99]);
tkt_assert($vValid['ok'] === true && $vValid['payload']['keyword'] === 'Tolak Angin' && $vValid['payload']['niche'] === 'All' && $vValid['payload']['total_budget'] === 1000000, 'DSS normalizes whitespace, invalid niche, and clamps min budget');

$mockTransport = static function (string $m, string $path, ?array $payload = null) use (&$mockStatus, &$mockData): array {
    if ($path === '/crisis-presets') {
        return ['status_code' => 200, 'ok' => true, 'data' => ['presets' => ['ecommerce_logistics' => ['title' => 'E-commerce Logistics', 'brand' => 'ShopX', 'data_points' => 12]]]];
    }
    if ($path === '/health') {
        return ['status_code' => 200, 'ok' => true, 'data' => ['status' => 'healthy']];
    }
    if ($path === '/generate-campaign-auto') {
        return ['status_code' => $mockStatus, 'ok' => $mockStatus >= 200 && $mockStatus < 300, 'data' => $mockData, 'error' => 'Upstream mock error'];
    }
    return ['status_code' => 404, 'ok' => false, 'error' => 'Not found'];
};

$dssBoot = tkt_dss_handle_api('GET', ['action' => 'bootstrap'], [], '', $pdo, $ipHashA, true, $mockTransport);
tkt_assert($dssBoot['status_code'] === 200 && !empty($dssBoot['body']['token']) && count($dssBoot['body']['presets']) === 1, 'DSS bootstrap returns HMAC token and normalized presets');

$dssBadTok = tkt_dss_handle_api('POST', ['action' => 'audit'], ['keyword' => 'Tolak Angin'], 'bad.token', $pdo, $ipHashA, true, $mockTransport);
tkt_assert($dssBadTok['status_code'] === 403, 'DSS rejects invalid HMAC security token');

// Upstream 422 array detail guard (must not emit Array to string warning)
$mockStatus = 422;
$mockData = ['detail' => [['loc' => ['body', 'keyword'], 'msg' => 'Empty mentions returned']]];
$dss422 = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'BrandValid'], $freshTok, $pdo, $ipHashA, true, $mockTransport);
tkt_assert($dss422['status_code'] === 422 && ($dss422['body']['error'] ?? '') === 'Empty mentions returned', 'DSS handles upstream FastAPI array detail cleanly without PHP warning');

// Rate limit enforcement: 1st hit already consumed above -> remaining 7 hits pass -> 9th returns 429
$mockStatus = 200;
$mockData = ['keyword_tracked' => 'BrandValid', 'data' => []];
$dssBurstOk = true;
for ($i = 0; $i < 7; $i++) {
    $resDss = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'BrandValid'], $freshTok, $pdo, $ipHashA, true, $mockTransport);
    if ($resDss['status_code'] !== 200) {
        $dssBurstOk = false;
    }
}
$dss9th = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'BrandValid'], $freshTok, $pdo, $ipHashA, true, $mockTransport);
tkt_assert($dssBurstOk === true && $dss9th['status_code'] === 429, 'DSS enforces 8 audits/15m rate limit and returns 429 on 9th request');

// 6. Tool #9 FIFO Transaction Queue Simulator Security & Concurrency Rules (Temp JSON flock)
$tmpQueueFile = sys_get_temp_dir() . '/tkt_queue_' . bin2hex(random_bytes(4)) . '.json';
$qBadTok = tkt_queue_handle_api('POST', ['action' => 'join'], ['client_id' => 'tab_1111', 'name' => 'Andi'], 'bad.token', $pdo, $ipHashA, true, $tmpQueueFile, 1000);
tkt_assert($qBadTok['status_code'] === 403, 'Queue rejects invalid HMAC token');

$qXss = tkt_queue_handle_api('POST', ['action' => 'join'], ['client_id' => 'tab_1111', 'name' => '<script>alert(1)</script>'], $freshTok, $pdo, $ipHashA, true, $tmpQueueFile, 1000);
tkt_assert($qXss['status_code'] === 422, 'Queue rejects HTML tags in participant name');

$q1 = tkt_queue_handle_api('POST', ['action' => 'join'], ['client_id' => 'tab_user1', 'name' => 'User Satu'], $freshTok, $pdo, $ipHashA, true, $tmpQueueFile, 1000);
$q2 = tkt_queue_handle_api('POST', ['action' => 'join'], ['client_id' => 'tab_user2', 'name' => 'User Dua'], $freshTok, $pdo, $ipHashA, true, $tmpQueueFile, 1000);
$q3 = tkt_queue_handle_api('POST', ['action' => 'join'], ['client_id' => 'tab_user3', 'name' => 'User Tiga'], $freshTok, $pdo, $ipHashA, true, $tmpQueueFile, 1000);
$q4 = tkt_queue_handle_api('POST', ['action' => 'join'], ['client_id' => 'tab_user4', 'name' => 'User Empat'], $freshTok, $pdo, $ipHashA, true, $tmpQueueFile, 1000);
tkt_assert(
    ($q1['body']['data']['my_status'] ?? '') === 'active'
    && ($q3['body']['data']['active_count'] ?? 0) === 3
    && ($q4['body']['data']['my_status'] ?? '') === 'waiting'
    && ($q4['body']['data']['my_data']['queue_position'] ?? 0) === 1,
    'Queue fills 3 active slots and places 4th user into FIFO waiting #1'
);

// Public snapshot must not leak other client_ids (visitor snapshot hides active_list)
tkt_assert(!isset($q4['body']['data']['active_list']), 'Queue visitor snapshot does not expose other client_ids');

// Waiting user #4 must be blocked from completing before promotion
$qWaitBlock = tkt_queue_handle_api('POST', ['action' => 'complete'], ['client_id' => 'tab_user4', 'ticket_id' => 'vip', 'qty' => 1, 'email' => 'u4@example.com'], $freshTok, $pdo, $ipHashA, true, $tmpQueueFile, 1001);
tkt_assert($qWaitBlock['status_code'] === 409, 'Queue blocks waiting user from completing transaction prematurely');

// User 1 purchases 2 VIP tickets -> E-Ticket issued, VIP remaining drops 10->8, & User 4 promoted FIFO
$qDone1 = tkt_queue_handle_api('POST', ['action' => 'complete'], ['client_id' => 'tab_user1', 'ticket_id' => 'vip', 'qty' => 2, 'email' => 'u1@example.com'], $freshTok, $pdo, $ipHashA, true, $tmpQueueFile, 1002);
$qStatus4 = tkt_queue_handle_api('POST', ['action' => 'status'], ['client_id' => 'tab_user4'], $freshTok, $pdo, $ipHashA, true, $tmpQueueFile, 1002);
tkt_assert(
    $qDone1['status_code'] === 200
    && str_starts_with((string) ($qDone1['body']['order']['booking_code'] ?? ''), 'SYNK-')
    && ($qStatus4['body']['data']['my_status'] ?? '') === 'active'
    && ($qStatus4['body']['data']['tickets'][0]['remaining'] ?? 0) === 8,
    'Queue issues SYNK E-Ticket, decrements VIP stock atomically, and promotes waiting #1 FIFO'
);

// Admin login + quota update
$admLogin = tkt_queue_handle_api('POST', ['action' => 'admin_login'], ['password' => TKT_QUEUE_ADMIN_PASS], $freshTok, $pdo, $ipHashA, true, $tmpQueueFile, 1003);
$admTok = (string) ($admLogin['body']['admin_token'] ?? '');
$admQuota = tkt_queue_handle_api('POST', ['action' => 'admin_update_quota'], ['ticket_id' => 'vip', 'quota' => 15], $freshTok, $pdo, $ipHashA, true, $tmpQueueFile, 1004, $admTok);
tkt_assert($admLogin['status_code'] === 200 && $admQuota['status_code'] === 200 && ($admQuota['body']['data']['tickets'][0]['quota'] ?? 0) === 15, 'Admin HMAC login and quota update succeed');

@unlink($tmpQueueFile);

// 7. Tool #10 Co-Working Desk Booking Queue (Temp JSON flock)
$tmpCwFile = sys_get_temp_dir() . '/tkt_cw_' . bin2hex(random_bytes(4)) . '.json';
$cwBadTok = tkt_cw_handle_api('POST', ['action' => 'heartbeat'], ['user_id' => 'cw_u1', 'name' => 'A'], 'bad.token', $pdo, $ipHashA, true, $tmpCwFile, 2000);
tkt_assert($cwBadTok['status_code'] === 403, 'Coworking queue rejects invalid HMAC token');

$cwXss = tkt_cw_handle_api('POST', ['action' => 'heartbeat'], ['user_id' => 'cw_u1', 'name' => '<img src=x onerror=alert(1)>'], $freshTok, $pdo, $ipHashA, true, $tmpCwFile, 2000);
tkt_assert($cwXss['status_code'] === 422, 'Coworking queue rejects HTML/XSS in participant name');

$c1 = tkt_cw_handle_api('POST', ['action' => 'heartbeat'], ['user_id' => 'cw_u1', 'name' => 'Clau 1'], $freshTok, $pdo, $ipHashA, true, $tmpCwFile, 2000);
$c2 = tkt_cw_handle_api('POST', ['action' => 'heartbeat'], ['user_id' => 'cw_u2', 'name' => 'Clau 2'], $freshTok, $pdo, $ipHashA, true, $tmpCwFile, 2000);
$c3 = tkt_cw_handle_api('POST', ['action' => 'heartbeat'], ['user_id' => 'cw_u3', 'name' => 'Clau 3'], $freshTok, $pdo, $ipHashA, true, $tmpCwFile, 2000);
$c4 = tkt_cw_handle_api('POST', ['action' => 'heartbeat'], ['user_id' => 'cw_u4', 'name' => 'Clau 4'], $freshTok, $pdo, $ipHashA, true, $tmpCwFile, 2000);
tkt_assert(
    ($c1['body']['data']['status'] ?? '') === 'active'
    && ($c3['body']['data']['active_count'] ?? 0) === 3
    && ($c4['body']['data']['status'] ?? '') === 'waiting'
    && ($c4['body']['data']['queue_position'] ?? 0) === 1,
    'Coworking queue allows 3 concurrent desk selectors and puts 4th user at waiting #1'
);

$cwBlockBook = tkt_cw_handle_api('POST', ['action' => 'book'], ['user_id' => 'cw_u4', 'name' => 'Clau 4', 'table_id' => 1], $freshTok, $pdo, $ipHashA, true, $tmpCwFile, 2001);
tkt_assert($cwBlockBook['status_code'] === 409, 'Coworking queue blocks waiting user from booking desk');

$cwBook1 = tkt_cw_handle_api('POST', ['action' => 'book'], ['user_id' => 'cw_u1', 'name' => 'Clau 1', 'table_id' => 1], $freshTok, $pdo, $ipHashA, true, $tmpCwFile, 2002);
$cwHb4 = tkt_cw_handle_api('POST', ['action' => 'heartbeat'], ['user_id' => 'cw_u4', 'name' => 'Clau 4'], $freshTok, $pdo, $ipHashA, true, $tmpCwFile, 2002);
tkt_assert(
    $cwBook1['status_code'] === 200
    && ($cwBook1['body']['data']['tables'][0]['booked_by'] ?? '') === 'Clau 1'
    && ($cwHb4['body']['data']['status'] ?? '') === 'active',
    'Coworking desk book claims Desk #1 cleanly and promotes 4th user to active'
);
@unlink($tmpCwFile);

// 8. Tool #11 Group Registration Queue (Max 3 People per Transaction)
$tmpGrpFile = sys_get_temp_dir() . '/tkt_grp_' . bin2hex(random_bytes(4)) . '.json';
$gBadTok = tkt_group_handle_api('POST', ['action' => 'register'], ['leader_name' => 'Rina', 'group_size' => 2], 'bad.token', $pdo, $ipHashA, true, $tmpGrpFile, 3000);
tkt_assert($gBadTok['status_code'] === 403, 'Group queue rejects invalid HMAC token');

$gOver = tkt_group_handle_api('POST', ['action' => 'register'], ['leader_name' => 'Rina', 'group_size' => 4], $freshTok, $pdo, $ipHashA, true, $tmpGrpFile, 3000);
tkt_assert($gOver['status_code'] === 422, 'Group queue rejects >3 people per transaction (422)');

$gZero = tkt_group_handle_api('POST', ['action' => 'register'], ['leader_name' => 'Rina', 'group_size' => 0], $freshTok, $pdo, $ipHashA, true, $tmpGrpFile, 3000);
tkt_assert($gZero['status_code'] === 422, 'Group queue rejects 0 people per transaction (422)');

$gXss = tkt_group_handle_api('POST', ['action' => 'register'], ['leader_name' => '<script>bad</script>', 'group_size' => 2], $freshTok, $pdo, $ipHashA, true, $tmpGrpFile, 3000);
tkt_assert($gXss['status_code'] === 422, 'Group queue rejects HTML tags in registrant name');

$gOk = tkt_group_handle_api('POST', ['action' => 'register'], ['leader_name' => 'Ivandi Team', 'group_size' => 3], $freshTok, $pdo, $ipHashA, true, $tmpGrpFile, 3000);
tkt_assert(
    $gOk['status_code'] === 200
    && ($gOk['body']['ticket']['kode_antrean'] ?? '') === 'GRP-001'
    && ($gOk['body']['ticket']['jumlah_orang'] ?? 0) === 3,
    'Group queue issues GRP-001 for valid 3-person group'
);
@unlink($tmpGrpFile);

// 9. Tool #12 Ship Booking Queue (2 active slots max + Admin PIN 102938 approval)
$tmpShipFile = sys_get_temp_dir() . '/tkt_ship_' . bin2hex(random_bytes(4)) . '.json';
$s1 = tkt_ship_handle_api('POST', ['action' => 'enqueue'], ['client_id' => 'usr_s1', 'buyer_name' => 'Budi Kapal', 'ship_id' => 'km-nusantara-express', 'passengers' => 2], $freshTok, $pdo, $ipHashA, true, $tmpShipFile, 4000);
$s2 = tkt_ship_handle_api('POST', ['action' => 'enqueue'], ['client_id' => 'usr_s2', 'buyer_name' => 'Siti Kapal', 'ship_id' => 'km-nusantara-express', 'passengers' => 1], $freshTok, $pdo, $ipHashA, true, $tmpShipFile, 4001);
$s3 = tkt_ship_handle_api('POST', ['action' => 'enqueue'], ['client_id' => 'usr_s3', 'buyer_name' => 'Andi Kapal', 'ship_id' => 'km-nusantara-express', 'passengers' => 1], $freshTok, $pdo, $ipHashA, true, $tmpShipFile, 4002);
tkt_assert(
    ($s1['body']['data']['my_status'] ?? '') === 'active'
    && ($s2['body']['data']['my_status'] ?? '') === 'active'
    && ($s3['body']['data']['my_status'] ?? '') === 'waiting'
    && ($s3['body']['data']['slots_busy'] ?? false) === true,
    'Ship queue allows 2 active slots and places 3rd user in waiting with slots_busy=true'
);

$sBadPin = tkt_ship_handle_api('POST', ['action' => 'admin_login'], ['pin' => '000000'], $freshTok, $pdo, $ipHashA, true, $tmpShipFile, 4003);
tkt_assert($sBadPin['status_code'] === 401, 'Ship queue rejects invalid Admin PIN (401)');

$sGoodPin = tkt_ship_handle_api('POST', ['action' => 'admin_login'], ['pin' => '102938'], $freshTok, $pdo, $ipHashA, true, $tmpShipFile, 4004);
$admTok = (string) ($sGoodPin['body']['admin_token'] ?? '');
tkt_assert($sGoodPin['status_code'] === 200 && $admTok !== '', 'Ship queue issues HMAC admin token for valid PIN 102938');

$sApprove = tkt_ship_handle_api('POST', ['action' => 'admin_approve'], ['target_client_id' => 'usr_s1'], $freshTok, $pdo, $ipHashA, true, $tmpShipFile, 4005, $admTok);
$s3After = tkt_ship_handle_api('GET', ['action' => 'status', 'client_id' => 'usr_s3'], [], '', $pdo, $ipHashA, true, $tmpShipFile, 4006);
tkt_assert(
    $sApprove['status_code'] === 200
    && ($s3After['body']['data']['my_status'] ?? '') === 'active',
    'Ship queue admin approve releases slot and promotes 3rd user to active'
);
@unlink($tmpShipFile);

// Clean up temp sqlite
$pdo = null;
@unlink($tmpDb);
@unlink($tmpDb . '-wal');
@unlink($tmpDb . '-shm');

echo "Backend Unit Tests: {$passed} PASS, {$failed} FAIL" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
