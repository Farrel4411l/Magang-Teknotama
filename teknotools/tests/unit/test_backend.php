<?php
/**
 * TeknoTools â€” Backend Security & Repository Unit Tests (PHP 8.3-strict)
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
require_once dirname(__DIR__, 2) . '/api/auth.php';
require_once dirname(__DIR__, 2) . '/api/wedding.php';
require_once dirname(__DIR__, 2) . '/api/ai-shield.php';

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

// 6. Phase A + B: Smart AdSlot, Unified Auth DB, Google OAuth Link, Quota Gate (2x guest -> login -> 3 credits -> auto-refund), & Waitlist
tkt_assert(tkt_should_show_ads(['noindex' => false, 'disable_ads' => false], null) === true, 'AdSlot allows ads for guest on public page');
tkt_assert(tkt_should_show_ads(['noindex' => true], null) === false, 'AdSlot blocks ads on noindex page');
tkt_assert(tkt_should_show_ads(['disable_ads' => true], null) === false, 'AdSlot blocks ads on pricing/auth page');
tkt_assert(tkt_should_show_ads(['noindex' => false], ['id' => 1, 'is_pro' => true]) === false, 'AdSlot disables ads for active Pro user');
tkt_assert(tkt_auth_sanitize_next_url('https://evil.example/phish', 'id') === '/teknotools/id/akun/', 'Blocks external open redirect in OAuth next');
tkt_assert(tkt_auth_sanitize_next_url('/teknotools/id/strategi-pr-kol-ai/', 'id') === '/teknotools/id/strategi-pr-kol-ai/', 'Allows same-origin /teknotools/ redirect');

$tmpAuthDb = sys_get_temp_dir() . '/tkt_auth_unit_' . bin2hex(random_bytes(4)) . '.sqlite3';
$authPdo = tkt_auth_pdo($tmpAuthDb);
$guestHash = tkt_hash_identifier('guest-cookie-unit-1');
$guestIpHash = tkt_hash_identifier('guest-ip-unit-1');

// Guest runs #1 and #2 pass -> #3 returns 401 LOGIN_REQUIRED
$mockStatus = 200;
$mockData = ['keyword_tracked' => 'BrandGuest', 'data' => []];
$gRun1 = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'BrandGuest'], $freshTok, $pdo, $guestIpHash, true, $mockTransport, $authPdo, null, $guestHash, true);
$gRun2 = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'BrandGuest'], $freshTok, $pdo, $guestIpHash, true, $mockTransport, $authPdo, null, $guestHash, true);
$gRun3 = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'BrandGuest'], $freshTok, $pdo, $guestIpHash, true, $mockTransport, $authPdo, null, $guestHash, true);
tkt_assert($gRun1['status_code'] === 200 && $gRun2['status_code'] === 200 && $gRun3['status_code'] === 401 && ($gRun3['body']['code'] ?? '') === 'LOGIN_REQUIRED', 'Guest hits 401 LOGIN_REQUIRED on 3rd AI audit');

// Guest upstream failure auto-refund check
$guestIp2 = tkt_hash_identifier('guest-ip-unit-2');
$guestC2 = tkt_hash_identifier('guest-cookie-unit-2');
$mockStatus = 502;
$gFail = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'BrandFail'], $freshTok, $pdo, $guestIp2, true, $mockTransport, $authPdo, null, $guestC2, true);
$gStatusAfterFail = tkt_quota_status($authPdo, 'ai-pr-kol-dss', null, $guestC2, $guestIp2);
tkt_assert($gFail['status_code'] === 502 && $gStatusAfterFail['guest_used'] === 0, 'Guest quota auto-refunds on upstream 502 failure');

// Email register grants +3 welcome credits; duplicate email returns 409
$reg1 = tkt_auth_handle_api('POST', ['action' => 'register'], ['display_name' => 'Budi Santoso', 'email' => 'budi@example.com', 'password' => 'StrongPass123!'], $freshTok, $authPdo, $guestIp2, $guestC2, true);
$regDup = tkt_auth_handle_api('POST', ['action' => 'register'], ['display_name' => 'Budi Dup', 'email' => 'budi@example.com', 'password' => 'StrongPass123!'], $freshTok, $authPdo, $guestIp2, $guestC2, true);
tkt_assert($reg1['status_code'] === 201 && ($reg1['body']['user']['credits_balance'] ?? 0) === 3 && $regDup['status_code'] === 409, 'Email signup grants 3 credits and blocks duplicate email');

// Member uses 3 credits -> upstream failure refunds -> 4th run hits 402 CREDITS_EXHAUSTED
$memberUser = $reg1['body']['user'];
$memberIp = tkt_hash_identifier('member-ip-unit-1');
$mockStatus = 502;
$mFail = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'MemberFail'], $freshTok, $pdo, $memberIp, true, $mockTransport, $authPdo, $memberUser, '', true);
tkt_assert($mFail['status_code'] === 502 && ($mFail['body']['quota']['credits_balance'] ?? -1) === 3, 'Member credit auto-refunds on upstream 502');

$mockStatus = 200;
$m1 = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'MemberRun'], $freshTok, $pdo, $memberIp, true, $mockTransport, $authPdo, $memberUser, '', true);
$m2 = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'MemberRun'], $freshTok, $pdo, $memberIp, true, $mockTransport, $authPdo, $memberUser, '', true);
$m3 = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'MemberRun'], $freshTok, $pdo, $memberIp, true, $mockTransport, $authPdo, $memberUser, '', true);
$m4 = tkt_dss_handle_api('POST', ['action' => 'audit'], ['mode' => 'live', 'keyword' => 'MemberRun'], $freshTok, $pdo, $memberIp, true, $mockTransport, $authPdo, $memberUser, '', true);
tkt_assert(
    $m1['status_code'] === 200 && $m2['status_code'] === 200 && $m3['status_code'] === 200
    && $m4['status_code'] === 402 && ($m4['body']['code'] ?? '') === 'CREDITS_EXHAUSTED',
    'Member consumes 3 welcome credits and hits 402 CREDITS_EXHAUSTED on 4th run'
);

// Google OAuth create + link existing email
$gNew = tkt_auth_login_or_create_google($authPdo, 'google-sub-123', 'newgoogle@example.com', 'Google User', 'https://lh3.googleusercontent.com/a/test');
$gLink = tkt_auth_login_or_create_google($authPdo, 'google-sub-456', 'budi@example.com', 'Budi Google', '');
tkt_assert($gNew['ok'] === true && $gNew['is_new'] === true && ($gNew['user']['credits_balance'] ?? 0) === 3 && $gLink['ok'] === true && $gLink['is_new'] === false && (int) $gLink['user']['id'] === (int) $memberUser['id'], 'Google OAuth creates new +3 user and links existing email account');

// Pro Waitlist API
$wlRes = tkt_auth_handle_api('POST', ['action' => 'waitlist'], ['email' => 'budi@example.com', 'plan_code' => 'biz_yearly', 'source_tool' => 'pricing_page', 'note' => '2 cabang kafe'], $freshTok, $authPdo, $memberIp, '', true);
tkt_assert($wlRes['status_code'] === 201 && ($wlRes['body']['plan_code'] ?? '') === 'biz_yearly', 'Pro waitlist saves early access lead cleanly');

// 7. Tool #12 Digital Wedding Invitation Maker (DB, GD WebP Sanitizer, Free Cap, RSVP XSS Strip, Camera Moderation & RBAC)
$tmpWedDb = sys_get_temp_dir() . '/tkt_wed_unit_' . bin2hex(random_bytes(4)) . '.sqlite3';
$tmpWedUploads = sys_get_temp_dir() . '/tkt_wed_up_' . bin2hex(random_bytes(4));
$wedPdo = tkt_wed_pdo($tmpWedDb);
$ownerA = ['id' => 101, 'display_name' => 'Raka', 'email' => 'raka@example.test', 'tier' => 'free', 'is_pro' => false];
$ownerB = ['id' => 202, 'display_name' => 'Other', 'email' => 'other@example.test', 'tier' => 'free', 'is_pro' => false];

tkt_assert(tkt_wed_sanitize_slug('admin')['ok'] === false && tkt_wed_sanitize_slug('raka--nadia')['ok'] === false && tkt_wed_sanitize_slug('raka-nadia')['ok'] === true, 'Wedding slug validation blocks reserved & double-dash slugs');

$unauthSave = tkt_wed_handle_api('POST', ['action' => 'save'], ['slug' => 'raka-nadia', 'payload' => []], $freshTok, $wedPdo, null, $memberIp, true, $tmpWedUploads);
tkt_assert($unauthSave['status_code'] === 401 && ($unauthSave['body']['code'] ?? '') === 'LOGIN_REQUIRED', 'Wedding save requires login (401 LOGIN_REQUIRED)');

$save1 = tkt_wed_handle_api('POST', ['action' => 'save'], [
    'slug'    => 'raka-nadia',
    'payload' => [
        'theme_id' => 'botanical-sage',
        'groom'    => ['nickname' => 'Raka', 'full_name' => 'Raka Pratama'],
        'bride'    => ['nickname' => 'Nadia', 'full_name' => 'Nadia Kusuma'],
        'akad'     => ['date' => '2027-02-14', 'time' => '09:00', 'venue' => 'Pendopo', 'maps_url' => 'javascript:alert(1)'],
    ],
], $freshTok, $wedPdo, $ownerA, $memberIp, true, $tmpWedUploads);
tkt_assert($save1['status_code'] === 201 && ($save1['body']['invitation']['payload']['akad']['maps_url'] ?? 'x') === '', 'Wedding save creates invite and strips non-HTTPS maps_url');

$save2Cap = tkt_wed_handle_api('POST', ['action' => 'save'], [
    'slug'    => 'raka-nadia-2',
    'payload' => ['groom' => ['nickname' => 'Raka'], 'bride' => ['nickname' => 'Nadia']],
], $freshTok, $wedPdo, $ownerA, $memberIp, true, $tmpWedUploads);
tkt_assert($save2Cap['status_code'] === 402 && ($save2Cap['body']['code'] ?? '') === 'UPGRADE_REQUIRED', 'Free account capped at 1 active wedding invitation (402)');

$otherManage = tkt_wed_handle_api('GET', ['action' => 'manage', 'slug' => 'raka-nadia'], [], '', $wedPdo, $ownerB, $memberIp, true, $tmpWedUploads);
tkt_assert($otherManage['status_code'] === 403, 'Non-owner cannot manage another couple invitation (403)');

$rsvpXss = tkt_wed_handle_api('POST', ['action' => 'rsvp'], [
    'slug'        => 'raka-nadia',
    'guest_name'  => '<b>Pak Bram</b>',
    'attendance'  => 'attending',
    'guest_count' => 2,
    'message'     => '<script>alert(1)</script>Selamat menempuh hidup baru!',
], $freshTok, $wedPdo, null, $memberIp, true, $tmpWedUploads);
tkt_assert(
    $rsvpXss['status_code'] === 201
    && ($rsvpXss['body']['rsvps'][0]['guest_name'] ?? '') === 'Pak Bram'
    && !str_contains((string) ($rsvpXss['body']['rsvps'][0]['message'] ?? ''), '<script>'),
    'Wedding RSVP strips HTML/script tags cleanly'
);

// Real tiny PNG generated via GD for media sanitizer + disposable camera test
$gdImg = imagecreatetruecolor(24, 24);
$gdCol = imagecolorallocate($gdImg, 220, 38, 38);
imagefilledrectangle($gdImg, 0, 0, 24, 24, $gdCol);
ob_start();
imagepng($gdImg);
$pngBytes = (string) ob_get_clean();
imagedestroy($gdImg);
$pngUri = 'data:image/png;base64,' . base64_encode($pngBytes);

$badUpload = tkt_wed_handle_api('POST', ['action' => 'guest_photo'], [
    'slug'       => 'raka-nadia',
    'image_data' => 'data:image/png;base64,' . base64_encode('<?php echo 1; ?>'),
], $freshTok, $wedPdo, null, $memberIp, true, $tmpWedUploads);
tkt_assert($badUpload['status_code'] === 422, 'GD media sanitizer rejects fake PHP payload disguised as PNG');

$camUp = tkt_wed_handle_api('POST', ['action' => 'guest_photo'], [
    'slug'          => 'raka-nadia',
    'uploader_name' => 'Sinta',
    'caption'       => 'Seru banget!',
    'filter_preset' => 'retro-warm',
    'image_data'    => $pngUri,
], $freshTok, $wedPdo, null, $memberIp, true, $tmpWedUploads);
$camPhotoId = (int) ($camUp['body']['photo']['id'] ?? 0);
$camPhotoPath = (string) ($camUp['body']['photo']['photo_path'] ?? '');
tkt_assert($camUp['status_code'] === 201 && $camPhotoId > 0 && str_starts_with($camPhotoPath, '/teknotools/uploads/weddings/raka-nadia/'), 'Disposable camera re-encodes valid PNG via GD and stores safely');

$nonOwnerDel = tkt_wed_handle_api('POST', ['action' => 'delete_photo'], ['photo_id' => $camPhotoId], $freshTok, $wedPdo, $ownerB, $memberIp, true, $tmpWedUploads);
$ownerDel = tkt_wed_handle_api('POST', ['action' => 'delete_photo'], ['photo_id' => $camPhotoId], $freshTok, $wedPdo, $ownerA, $memberIp, true, $tmpWedUploads);
tkt_assert($nonOwnerDel['status_code'] === 403 && $ownerDel['status_code'] === 200 && count($ownerDel['body']['camera_photos'] ?? []) === 0, 'Only invitation owner can moderate/delete guest camera photos');

// Clean up temp wedding sqlite & uploads
$wedPdo = null;
@unlink($tmpWedDb);
@unlink($tmpWedDb . '-wal');
@unlink($tmpWedDb . '-shm');
tkt_wed_delete_slug_dir('raka-nadia', $tmpWedUploads);
@unlink($tmpWedUploads . '/weddings/index.php');
@rmdir($tmpWedUploads . '/weddings');
@unlink($tmpWedUploads . '/.htaccess');
@unlink($tmpWedUploads . '/index.php');
@rmdir($tmpWedUploads);

// 8. Tool #13 TeknoShield (Zero-Upload Certificates, Blind Lookup, dHash Similarity, Scrambled 6x6 Showcase, Free Cap 3 & RBAC)
$tmpShdDb = sys_get_temp_dir() . '/tkt_shd_unit_' . bin2hex(random_bytes(4)) . '.sqlite3';
$tmpShdUploads = sys_get_temp_dir() . '/tkt_shd_up_' . bin2hex(random_bytes(4));
$shdPdo = tkt_shield_pdo($tmpShdDb);

tkt_assert(
    tkt_shield_sanitize_slug('p')['ok'] === false
    && tkt_shield_sanitize_slug('senja--01')['ok'] === false
    && tkt_shield_sanitize_slug('senja-nusantara-01')['ok'] === true,
    'TeknoShield slug validation blocks reserved & double-dash slugs'
);

$origSha = hash('sha256', 'original-artwork-bytes');
$protSha = hash('sha256', 'protected-artwork-bytes');
$certReg = tkt_shield_handle_api('POST', ['action' => 'register_cert'], [
    'creator_name'     => '<b>Studio Senja</b>',
    'work_title'       => 'Lukisan Garuda #1',
    'orig_sha256'      => $origSha,
    'protected_sha256' => $protSha,
    'perceptual_dhash' => 'a1b2c3d4e5f60718',
    'wm_token'         => 'CAFE2027',
    'protection_mode'  => 'tier2_art',
    'image_dims'       => '1920x1080',
], $freshTok, $shdPdo, null, $memberIp, true, $tmpShdUploads);
$certCode = (string) ($certReg['body']['certificate']['cert_code'] ?? '');
tkt_assert(
    $certReg['status_code'] === 201
    && str_starts_with($certCode, 'TKT-SHD-')
    && ($certReg['body']['certificate']['creator_name'] ?? '') === 'Studio Senja'
    && ($certReg['body']['certificate']['signature_valid'] ?? false) === true,
    'TeknoShield registers zero-upload certificate, strips HTML tags, and verifies HMAC signature'
);

$verWm = tkt_shield_handle_api('GET', ['action' => 'verify', 'wm_token' => 'CAFE2027'], [], '', $shdPdo, null, $memberIp, true, $tmpShdUploads);
$verNearDhash = tkt_shield_handle_api('GET', ['action' => 'verify', 'perceptual_dhash' => 'a1b2c3d4e5f60719'], [], '', $shdPdo, null, $memberIp, true, $tmpShdUploads);
tkt_assert(
    $verWm['status_code'] === 200 && ($verWm['body']['found'] ?? false) === true
    && $verNearDhash['status_code'] === 200 && ($verNearDhash['body']['found'] ?? false) === true
    && ($verNearDhash['body']['matches'][0]['dhash_hamming_distance'] ?? 99) === 1,
    'TeknoShield verifies certificate by invisible watermark token and 1-bit perceptual dHash similarity'
);

// Build valid 96x96 (divisible by 6) PNG + non-identity 36-tile permutation
$gd96 = imagecreatetruecolor(96, 96);
$col96 = imagecolorallocate($gd96, 30, 64, 175);
imagefilledrectangle($gd96, 0, 0, 96, 96, $col96);
ob_start();
imagepng($gd96);
$png96Uri = 'data:image/png;base64,' . base64_encode((string) ob_get_clean());
imagedestroy($gd96);

$identityPerm = range(0, 35);
$shuffledPerm = array_reverse($identityPerm);

$unauthPub = tkt_shield_handle_api('POST', ['action' => 'publish_showcase'], ['slug' => 'senja-01'], $freshTok, $shdPdo, null, $memberIp, true, $tmpShdUploads);
tkt_assert($unauthPub['status_code'] === 401 && ($unauthPub['body']['code'] ?? '') === 'LOGIN_REQUIRED', 'TeknoShield showcase requires login (401)');

$identReject = tkt_shield_handle_api('POST', ['action' => 'publish_showcase'], [
    'slug'            => 'senja-01',
    'work_title'      => 'Senja 1',
    'creator_name'    => 'Raka',
    'perm'            => $identityPerm,
    'scrambled_image' => $png96Uri,
], $freshTok, $shdPdo, $ownerA, $memberIp, true, $tmpShdUploads);
tkt_assert($identReject['status_code'] === 422, 'TeknoShield rejects unscrambled identity tile permutation');

$s1 = tkt_shield_handle_api('POST', ['action' => 'publish_showcase'], ['slug' => 'senja-01', 'work_title' => 'Senja 1', 'creator_name' => 'Raka', 'perm' => $shuffledPerm, 'scrambled_image' => $png96Uri], $freshTok, $shdPdo, $ownerA, $memberIp, true, $tmpShdUploads);
$s2 = tkt_shield_handle_api('POST', ['action' => 'publish_showcase'], ['slug' => 'senja-02', 'work_title' => 'Senja 2', 'creator_name' => 'Raka', 'perm' => $shuffledPerm, 'scrambled_image' => $png96Uri], $freshTok, $shdPdo, $ownerA, $memberIp, true, $tmpShdUploads);
$s3 = tkt_shield_handle_api('POST', ['action' => 'publish_showcase'], ['slug' => 'senja-03', 'work_title' => 'Senja 3', 'creator_name' => 'Raka', 'perm' => $shuffledPerm, 'scrambled_image' => $png96Uri], $freshTok, $shdPdo, $ownerA, $memberIp, true, $tmpShdUploads);
$s4Cap = tkt_shield_handle_api('POST', ['action' => 'publish_showcase'], ['slug' => 'senja-04', 'work_title' => 'Senja 4', 'creator_name' => 'Raka', 'perm' => $shuffledPerm, 'scrambled_image' => $png96Uri], $freshTok, $shdPdo, $ownerA, $memberIp, true, $tmpShdUploads);
tkt_assert(
    $s1['status_code'] === 201 && $s2['status_code'] === 201 && $s3['status_code'] === 201
    && $s4Cap['status_code'] === 402 && ($s4Cap['body']['code'] ?? '') === 'UPGRADE_REQUIRED',
    'TeknoShield allows 3 free anti-scraper showcases and caps 4th with 402 UPGRADE_REQUIRED'
);

$badTicket = tkt_shield_handle_api('GET', ['action' => 'showcase_key', 'slug' => 'senja-01', 'ticket' => 'invalid'], [], '', $shdPdo, null, $memberIp, true, $tmpShdUploads);
$goodTicket = tkt_shield_handle_api('GET', ['action' => 'showcase_key', 'slug' => 'senja-01', 'ticket' => tkt_shield_issue_view_ticket('senja-01')], [], '', $shdPdo, null, $memberIp, true, $tmpShdUploads);
tkt_assert($badTicket['status_code'] === 403 && $goodTicket['status_code'] === 200 && count($goodTicket['body']['perm'] ?? []) === 36, 'TeknoShield enforces short-lived signed view tickets for tile key');

$nonOwnerShdDel = tkt_shield_handle_api('POST', ['action' => 'delete_showcase'], ['slug' => 'senja-01'], $freshTok, $shdPdo, $ownerB, $memberIp, true, $tmpShdUploads);
$ownerShdDel = tkt_shield_handle_api('POST', ['action' => 'delete_showcase'], ['slug' => 'senja-01'], $freshTok, $shdPdo, $ownerA, $memberIp, true, $tmpShdUploads);
tkt_assert($nonOwnerShdDel['status_code'] === 403 && $ownerShdDel['status_code'] === 200 && count($ownerShdDel['body']['showcases'] ?? []) === 2, 'Only owner can delete protected showcase');

$shdPdo = null;
@unlink($tmpShdDb);
@unlink($tmpShdDb . '-wal');
@unlink($tmpShdDb . '-shm');
foreach (['senja-01', 'senja-02', 'senja-03'] as $sl) {
    tkt_shield_delete_slug_dir($sl, $tmpShdUploads);
}
@unlink($tmpShdUploads . '/shield/index.php');
@rmdir($tmpShdUploads . '/shield');
@unlink($tmpShdUploads . '/.htaccess');
@unlink($tmpShdUploads . '/index.php');
@rmdir($tmpShdUploads);

// Clean up temp sqlite
$authPdo = null;
@unlink($tmpAuthDb);
@unlink($tmpAuthDb . '-wal');
@unlink($tmpAuthDb . '-shm');
$pdo = null;
@unlink($tmpDb);
@unlink($tmpDb . '-wal');
@unlink($tmpDb . '-shm');

echo "Backend Unit Tests: {$passed} PASS, {$failed} FAIL" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
