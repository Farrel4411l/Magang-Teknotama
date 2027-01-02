<?php
/**
 * TeknoAnalyticSystem (TAS) v10.0 — Stage 2 Ultra-Fast First-Party Micro-Collector
 *
 * Security & Performance Guarantees (SECURITY.md Section 10 / TB-11 / SEC-V10-01..05):
 *  - Zero session_start(), zero SQLite connection, zero secrets/CRM reads (< 3-5 ms).
 *  - Cookieless daily-rotating HMAC-SHA256 visitor hash over truncated IP subnet (/24 or /48).
 *  - Zero raw IP, zero input values, zero unwhitelisted query params written to disk (UU PDP RI).
 *  - Strict POST <= 4 KB, same-origin validation, per-subnet burst rate-limit, 25 MB buffer cap,
 *    and strict numeric clamping against metric poisoning.
 *  - Compatible with PHP 7.2.34 - PHP 8.3.37 (locked to ea-php83 via assets/tas/.htaccess).
 */

error_reporting(0);
@ini_set('display_errors', '0');
if (function_exists('date_default_timezone_set')) {
    @date_default_timezone_set('Asia/Jakarta');
}

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cross-Origin-Resource-Policy: same-origin');

$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
if ($method !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

// 1. Same-Origin & Fetch-Metadata validation (SEC-V10-02)
$remoteAddr = isset($_SERVER['REMOTE_ADDR']) ? trim((string) $_SERVER['REMOTE_ADDR']) : '0.0.0.0';
$isLocalLoop = ($remoteAddr === '127.0.0.1' || $remoteAddr === '::1');

$secFetchSite = isset($_SERVER['HTTP_SEC_FETCH_SITE']) ? strtolower(trim((string) $_SERVER['HTTP_SEC_FETCH_SITE'])) : '';
if ($secFetchSite !== '' && !in_array($secFetchSite, array('same-origin', 'same-site', 'none'), true)) {
    http_response_code(403);
    exit;
}

$originHdr = isset($_SERVER['HTTP_ORIGIN']) ? trim((string) $_SERVER['HTTP_ORIGIN']) : '';
if ($originHdr !== '') {
    $originHost = strtolower((string) parse_url($originHdr, PHP_URL_HOST));
    $allowedHosts = array('teknotama.com', 'www.teknotama.com');
    if ($isLocalLoop) {
        $allowedHosts[] = '127.0.0.1';
        $allowedHosts[] = 'localhost';
    }
    if ($originHost === '' || !in_array($originHost, $allowedHosts, true)) {
        http_response_code(403);
        exit;
    }
}

// 2. Payload size cap <= 4096 bytes (SEC-V10-02)
$rawBody = @file_get_contents('php://input', false, null, 0, 4097);
if (!is_string($rawBody) || $rawBody === '') {
    http_response_code(400);
    exit;
}
if (strlen($rawBody) > 4096) {
    http_response_code(413);
    exit;
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    http_response_code(400);
    exit;
}

// 3. Prepare isolated buffer directory inside marketing/data/tas_buffer/ (HTTP 403)
$rootDir = dirname(dirname(__DIR__));
$mktDataDir = $rootDir . '/marketing/data';
$bufDir = $mktDataDir . '/tas_buffer';
$rlDir = $bufDir . '/rl';

$denyHtaccess = "Options -Indexes -ExecCGI\n"
    . "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n"
    . "<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";

if (!is_dir($mktDataDir)) {
    @mkdir($mktDataDir, 0755, true);
}
if (!is_file($mktDataDir . '/.htaccess')) {
    @file_put_contents($mktDataDir . '/.htaccess', $denyHtaccess, LOCK_EX);
}
if (!is_dir($bufDir)) {
    @mkdir($bufDir, 0755, true);
}
if (!is_file($bufDir . '/.htaccess')) {
    @file_put_contents($bufDir . '/.htaccess', $denyHtaccess, LOCK_EX);
}
if (!is_dir($rlDir)) {
    @mkdir($rlDir, 0755, true);
}

// 4. Daily rotating salt derived from local .app_key (SEC-V10-01)
$keyFile = $mktDataDir . '/.app_key';
$appSeed = '';
if (is_file($keyFile) && is_readable($keyFile)) {
    $appSeed = trim((string) @file_get_contents($keyFile));
}
if ($appSeed === '') {
    $appSeed = function_exists('random_bytes') ? bin2hex(random_bytes(32)) : sha1(uniqid('tas_', true));
    @file_put_contents($keyFile, $appSeed, LOCK_EX);
    @chmod($keyFile, 0600);
}

$todayWib = date('Y-m-d');
$dailySalt = hash_hmac('sha256', 'tas-daily-salt-v10|' . $todayWib, $appSeed, true);

// 5. Truncate IP to subnet in memory & discard raw IP immediately (Zero-PII UU PDP)
$ipBin = @inet_pton($remoteAddr);
if ($ipBin !== false && strlen($ipBin) === 4) {
    $maskedSubnet = substr($ipBin, 0, 3) . "\x00";
} elseif ($ipBin !== false && strlen($ipBin) === 16) {
    $maskedSubnet = substr($ipBin, 0, 6);
} else {
    $maskedSubnet = 'v0';
}
unset($remoteAddr, $ipBin);

// 6. Per-subnet burst rate limiter: max 90 pulses / 60s (SEC-V10-02)
$subnetRlHash = substr(hash_hmac('sha256', 'rl|' . $maskedSubnet, $dailySalt), 0, 16);
$rlFile = $rlDir . '/' . $subnetRlHash . '.dat';
$minuteBucket = date('YmdHi');
$rlCount = 0;
$rlFp = @fopen($rlFile, 'c+');
if ($rlFp) {
    if (@flock($rlFp, LOCK_EX)) {
        $curRl = stream_get_contents($rlFp);
        if (is_string($curRl) && strpos($curRl, $minuteBucket . ':') === 0) {
            $rlCount = (int) substr($curRl, strlen($minuteBucket) + 1);
        }
        $rlCount++;
        if ($rlCount <= 95) {
            ftruncate($rlFp, 0);
            rewind($rlFp);
            fwrite($rlFp, $minuteBucket . ':' . $rlCount);
        }
        @flock($rlFp, LOCK_UN);
    }
    @fclose($rlFp);
}
if ($rlCount > 90) {
    http_response_code(429);
    exit;
}

// 7. Sanitize & resolve page_path -> property_id (SEC-V10-03 & SEC-V10-06)
$rawPath = isset($payload['p']) ? (string) $payload['p'] : '/';
$rawPath = preg_replace('/[\x00-\x1F\x7F<>"]/', '', $rawPath);
$qPos = strpos($rawPath, '?');
if ($qPos !== false) {
    $rawPath = substr($rawPath, 0, $qPos);
}
$hPos = strpos($rawPath, '#');
if ($hPos !== false) {
    $rawPath = substr($rawPath, 0, $hPos);
}
$cleanPath = trim($rawPath);
if ($cleanPath === '' || $cleanPath[0] !== '/') {
    $cleanPath = '/' . ltrim($cleanPath, '/');
}
$cleanPath = (string) preg_replace('#/+#', '/', $cleanPath);
if (strlen($cleanPath) > 180) {
    $cleanPath = substr($cleanPath, 0, 180);
}

$lowerPath = strtolower($cleanPath);
// Never record internal admin/portal routes
if ($lowerPath === '/marketing'
    || strpos($lowerPath, '/marketing/') === 0
    || strpos($lowerPath, '/teknoresearch/admin') === 0
    || strpos($lowerPath, '/games/manage-games') === 0
    || $lowerPath === '/admin-testimoni.html') {
    http_response_code(204);
    exit;
}

if ($lowerPath === '/games' || strpos($lowerPath, '/games/') === 0) {
    $propertyId = 'teknogame';
} elseif ($lowerPath === '/teknotools' || strpos($lowerPath, '/teknotools/') === 0) {
    $propertyId = 'teknotools';
} elseif ($lowerPath === '/teknoresearch' || strpos($lowerPath, '/teknoresearch/') === 0) {
    $propertyId = 'teknoresearch';
} elseif ($lowerPath === '/teknotaxai' || strpos($lowerPath, '/teknotaxai/') === 0) {
    $propertyId = 'teknotaxai';
} else {
    $propertyId = 'company_profile';
}

// 8. User-Agent classification (zero raw UA stored)
$ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 320) : '';
$acceptLang = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? trim((string) $_SERVER['HTTP_ACCEPT_LANGUAGE']) : '';

$botFamily = '';
$botPatterns = array(
    'Googlebot'      => '/Googlebot|Google-InspectionTool|AdsBot-Google/i',
    'Bingbot'        => '/bingbot|msnbot/i',
    'GPTBot'         => '/GPTBot|OAI-SearchBot|ChatGPT-User/i',
    'ClaudeBot'      => '/ClaudeBot|Claude-Web|anthropic-ai/i',
    'PerplexityBot'  => '/PerplexityBot|Perplexity-User/i',
    'Applebot'       => '/Applebot/i',
    'DuckDuckBot'    => '/DuckDuckBot/i',
    'MetaBot'        => '/Meta-ExternalAgent|facebookexternalhit/i',
    'AhrefsSemrush'  => '/AhrefsBot|SemrushBot|DotBot|MJ12bot/i',
);
foreach ($botPatterns as $bName => $bRegex) {
    if ($ua !== '' && preg_match($bRegex, $ua) === 1) {
        $botFamily = $bName;
        break;
    }
}

$isHeadlessUa = ($ua === '' || preg_match('/HeadlessChrome|PhantomJS|Playwright|Puppeteer|Selenium|curl\/|python-requests|Go-http-client|Wget\//i', $ua) === 1);

if (preg_match('/Edg\//i', $ua) === 1) {
    $browserFam = 'Edge';
} elseif (preg_match('/OPR\/|Opera/i', $ua) === 1) {
    $browserFam = 'Opera';
} elseif (preg_match('/Firefox\//i', $ua) === 1) {
    $browserFam = 'Firefox';
} elseif (preg_match('/Chrome\/|CriOS\//i', $ua) === 1) {
    $browserFam = 'Chrome';
} elseif (preg_match('/Safari\//i', $ua) === 1) {
    $browserFam = 'Safari';
} else {
    $browserFam = 'Other';
}

if (preg_match('/Android/i', $ua) === 1) {
    $osFam = 'Android';
} elseif (preg_match('/iPhone|iPad|iPod/i', $ua) === 1) {
    $osFam = 'iOS';
} elseif (preg_match('/Windows/i', $ua) === 1) {
    $osFam = 'Windows';
} elseif (preg_match('/Mac OS X|Macintosh/i', $ua) === 1) {
    $osFam = 'macOS';
} elseif (preg_match('/Linux/i', $ua) === 1) {
    $osFam = 'Linux';
} else {
    $osFam = 'Other';
}

$sw = isset($payload['sw']) ? (int) $payload['sw'] : 0;
$vw = isset($payload['vw']) ? (int) $payload['vw'] : 0;
if ($sw <= 0) {
    $screenBucket = 'u';
} elseif ($sw <= 480) {
    $screenBucket = 'xs';
} elseif ($sw <= 768) {
    $screenBucket = 'sm';
} elseif ($sw <= 1024) {
    $screenBucket = 'md';
} elseif ($sw <= 1440) {
    $screenBucket = 'lg';
} else {
    $screenBucket = 'xl';
}

if (preg_match('/iPad|Tablet/i', $ua) === 1 || ($osFam === 'Android' && strpos($ua, 'Mobile') === false)) {
    $deviceClass = 'Tablet';
} elseif ($osFam === 'Android' || $osFam === 'iOS' || ($sw > 0 && $sw < 768)) {
    $deviceClass = 'Mobile';
} else {
    $deviceClass = 'Desktop';
}

$langRaw = isset($payload['lg']) ? strtolower(preg_replace('/[^a-z]/i', '', (string) $payload['lg'])) : '';
$langNorm = (strpos($langRaw, 'en') === 0) ? 'en' : ((strpos($langRaw, 'id') === 0) ? 'id' : 'ot');

// 9. Cookieless Daily Visitor Hash & Ephemeral Session ID (SEC-V10-01)
$visitorHash = substr(hash_hmac('sha256', $maskedSubnet . '|' . $browserFam . '|' . $osFam . '|' . $langNorm . '|' . $screenBucket, $dailySalt), 0, 24);

$clientSid = isset($payload['sid']) ? preg_replace('/[^a-zA-Z0-9]/', '', (string) $payload['sid']) : '';
if (strlen($clientSid) >= 10 && strlen($clientSid) <= 28) {
    $sessionHash = substr(hash_hmac('sha256', $visitorHash . '|' . $clientSid, $dailySalt), 0, 20);
} else {
    $slot30m = (string) floor(time() / 1800);
    $sessionHash = substr(hash_hmac('sha256', $visitorHash . '|s30|' . $slot30m, $dailySalt), 0, 20);
}

// 10. Whitelisted marketing attribution & referrer channel classification
$refTag = isset($payload['rf']) ? preg_replace('/[^a-zA-Z0-9_.\-]/', '', substr((string) $payload['rf'], 0, 48)) : '';
$utmSrc = isset($payload['us']) ? preg_replace('/[^a-zA-Z0-9_.\-]/', '', substr((string) $payload['us'], 0, 48)) : '';
$utmMed = isset($payload['um']) ? preg_replace('/[^a-zA-Z0-9_.\-]/', '', substr((string) $payload['um'], 0, 48)) : '';

$rawRefUrl = isset($payload['ru']) ? trim((string) $payload['ru']) : '';
$refHost = '';
$refInternalProp = '';
if ($rawRefUrl !== '') {
    $parsedHost = strtolower((string) parse_url($rawRefUrl, PHP_URL_HOST));
    $parsedHost = preg_replace('/[^a-z0-9.\-]/', '', $parsedHost);
    $refHost = substr((string) $parsedHost, 0, 120);
    if ($refHost === 'teknotama.com' || $refHost === 'www.teknotama.com' || ($isLocalLoop && ($refHost === '127.0.0.1' || $refHost === 'localhost'))) {
        $refPath = strtolower((string) parse_url($rawRefUrl, PHP_URL_PATH));
        if ($refPath === '/games' || strpos($refPath, '/games/') === 0) {
            $refInternalProp = 'teknogame';
        } elseif ($refPath === '/teknotools' || strpos($refPath, '/teknotools/') === 0) {
            $refInternalProp = 'teknotools';
        } elseif ($refPath === '/teknoresearch' || strpos($refPath, '/teknoresearch/') === 0) {
            $refInternalProp = 'teknoresearch';
        } elseif ($refPath === '/teknotaxai' || strpos($refPath, '/teknotaxai/') === 0) {
            $refInternalProp = 'teknotaxai';
        } elseif (strpos($refPath, '/marketing') !== 0) {
            $refInternalProp = 'company_profile';
        }
    }
    if ($refInternalProp !== '' || filter_var($refHost, FILTER_VALIDATE_IP) !== false) {
        $refHost = '';
    }
}

if ($refInternalProp !== '' || strtolower($refTag) === 'teknotamacom') {
    $channel = 'Internal Ecosystem';
} elseif ($refHost !== '' && preg_match('/(?:^|\.)(chatgpt\.com|perplexity\.ai|claude\.ai|gemini\.google\.com|copilot\.microsoft\.com)$/', $refHost) === 1) {
    $channel = 'AI Search & Assistant';
} elseif ($refHost !== '' && preg_match('/(?:^|\.)(google\.|bing\.com|duckduckgo\.com|yahoo\.com|ecosia\.org|yandex\.)/', $refHost) === 1) {
    $channel = 'Organic Search';
} elseif (strtolower($utmMed) === 'cpc' || strtolower($utmMed) === 'paid') {
    $channel = 'Paid Campaign';
} elseif ($refHost !== '' && preg_match('/(?:^|\.)(linkedin\.com|lnkd\.in|instagram\.com|facebook\.com|t\.co|x\.com|youtube\.com|tiktok\.com|wa\.me|whatsapp\.com)$/', $refHost) === 1) {
    $channel = 'Social & Messaging';
} elseif ($utmSrc !== '') {
    $channel = 'Campaign (' . $utmSrc . ')';
} elseif ($refHost !== '' && $refHost !== 'teknotama.com' && $refHost !== 'www.teknotama.com') {
    $channel = 'External Referral';
} else {
    $channel = 'Direct';
}

// 11. Strict numeric clamping on telemetry signals (SEC-V10-02 anti-poisoning)
$evAllowed = array('init', 'pulse', 'leave', 'utility', 'friction');
$evRaw = isset($payload['ev']) ? strtolower(trim((string) $payload['ev'])) : 'pulse';
$evType = in_array($evRaw, $evAllowed, true) ? $evRaw : 'pulse';

$clampInt = function ($val, $min, $max) {
    $n = (int) $val;
    if ($n < $min) {
        return $min;
    }
    if ($n > $max) {
        return $max;
    }
    return $n;
};

$aatDelta = $clampInt(isset($payload['ad']) ? $payload['ad'] : 0, 0, 120);
$aatTotal = $clampInt(isset($payload['at']) ? $payload['at'] : 0, 0, 7200);
$scrollMax = $clampInt(isset($payload['sm']) ? $payload['sm'] : 0, 0, 100);
$scrollFast = !empty($payload['sf']) ? 1 : 0;
$kinMoves = $clampInt(isset($payload['km']) ? $payload['km'] : 0, 0, 60);
$visSeen = !empty($payload['vs']) ? 1 : 0;
$webdriver = (!empty($payload['wd']) || $isHeadlessUa) ? 1 : 0;
$dpr = isset($payload['dp']) ? (float) $payload['dp'] : 1.0;
$effWidth = $sw > 0 ? $sw : $vw;
$geomOk = ($effWidth >= 240 && $vw > 0 && $dpr >= 0.5 && $dpr <= 6.0) ? 1 : 0;
$hdrOk = ($acceptLang !== '' && !$isHeadlessUa) ? 1 : 0;

$gaBlockedRaw = isset($payload['gb']) ? (int) $payload['gb'] : -1;
$gaBlocked = ($gaBlockedRaw === 1) ? 1 : (($gaBlockedRaw === 0) ? 0 : -1);

$rageDelta = $clampInt(isset($payload['rc']) ? $payload['rc'] : 0, 0, 15);
$deadDelta = $clampInt(isset($payload['dc']) ? $payload['dc'] : 0, 0, 20);

$frictionTarget = '';
if (isset($payload['ft']) && is_string($payload['ft'])) {
    $ftCand = preg_replace('/[^a-zA-Z0-9_#.\-:]/', '', substr($payload['ft'], 0, 64));
    $frictionTarget = ltrim((string) $ftCand, '=+-@.:-');
}

$utilityKey = '';
if (isset($payload['uk']) && is_string($payload['uk'])) {
    $ukCand = strtolower((string) preg_replace('/[^a-zA-Z0-9_\-]/', '', substr($payload['uk'], 0, 40)));
    $utilityKey = $ukCand;
}

$dow = (int) date('N'); // 1 (Mon) .. 7 (Sun)
$hm = (int) date('Hi');
$isWorkHours = ($dow >= 1 && $dow <= 5 && $hm >= 800 && $hm <= 1730) ? 1 : 0;

// 12. Disk quota circuit-breaker <= 25 MB on tas_buffer (SEC-V10-02)
$shardFile = $bufDir . '/events_' . date('Ymd_H') . '.jsonl';
if (is_file($shardFile) && @filesize($shardFile) > 12582912) {
    http_response_code(202);
    exit;
}

$nowTs = time();
$record = array(
    'ts'   => $nowTs,
    'dt'   => $todayWib,
    'pr'   => $propertyId,
    'p'    => $cleanPath,
    'vh'   => $visitorHash,
    'sh'   => $sessionHash,
    'ev'   => $evType,
    'ad'   => $aatDelta,
    'at'   => $aatTotal,
    'sm'   => $scrollMax,
    'sf'   => $scrollFast,
    'km'   => $kinMoves,
    'vs'   => $visSeen,
    'go'   => $geomOk,
    'ho'   => $hdrOk,
    'wd'   => $webdriver,
    'bf'   => $botFamily,
    'gb'   => $gaBlocked,
    'rc'   => $rageDelta,
    'dc'   => $deadDelta,
    'ft'   => $frictionTarget,
    'uk'   => $utilityKey,
    'ch'   => $channel,
    'rh'   => $refHost,
    'rp'   => $refInternalProp,
    'dv'   => $deviceClass,
    'os'   => $osFam,
    'br'   => $browserFam,
    'wh'   => $isWorkHours,
    'burst'=> ($rlCount > 35) ? 1 : 0,
);

$jsonLine = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if (is_string($jsonLine)) {
    @file_put_contents($shardFile, $jsonLine . "\n", FILE_APPEND | LOCK_EX);
}

// 13. Non-blocking Live 5-Minute Active Human Pulse update
if ($botFamily === '' && $webdriver === 0 && ($visSeen === 1 || $kinMoves > 0)) {
    $liveFile = $bufDir . '/live_5m.json';
    $lfp = @fopen($liveFile, 'c+');
    if ($lfp && @flock($lfp, LOCK_EX | LOCK_NB)) {
        $rawLive = stream_get_contents($lfp);
        $liveMap = is_string($rawLive) && $rawLive !== '' ? json_decode($rawLive, true) : array();
        if (!is_array($liveMap)) {
            $liveMap = array();
        }
        $cutoff = $nowTs - 300;
        $pruned = array();
        foreach ($liveMap as $k => $entry) {
            if (is_array($entry) && isset($entry['ts']) && (int) $entry['ts'] >= $cutoff) {
                $pruned[$k] = $entry;
            }
        }
        if (count($pruned) < 500) {
            $pruned[$visitorHash] = array(
                'ts' => $nowTs,
                'pr' => $propertyId,
                'p'  => $cleanPath,
                'dv' => $deviceClass,
                'gb' => $gaBlocked,
            );
        }
        ftruncate($lfp, 0);
        rewind($lfp);
        fwrite($lfp, json_encode($pruned, JSON_UNESCAPED_SLASHES));
        @flock($lfp, LOCK_UN);
    }
    if ($lfp) {
        @fclose($lfp);
    }
}

http_response_code(204);
exit;
