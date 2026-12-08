<?php
/**
 * TeknoTools — Hardened DNS & SSL Checker Micro-API (PHP 8.3-strict)
 *
 * Keamanan:
 * - Same-origin guard (tanpa wildcard CORS)
 * - Validasi FQDN ketat (tolak IP literal, localhost, .local/.internal, user@host, custom port)
 * - Anti-SSRF & DNS Rebinding: blokir seluruh IP privat/reserved/CGNAT/metadata + IP Pinning port 443
 * - Dual-window rate limit (15/menit & 60/jam) + short cache 120 detik via SQLite3
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';

function tkt_dns_normalize_domain(string $raw): array
{
    $input = trim($raw);
    if ($input === '' || strlen($input) > 300) {
        return ['ok' => false, 'error' => 'Domain is required.'];
    }

    // Tolak karakter berbahaya / control / whitespace / userinfo
    if (preg_match('/[\s\x00-\x1f\x7f@\\\\]/', $input) === 1) {
        return ['ok' => false, 'error' => 'Invalid domain format.'];
    }

    // Potong skema http(s):// jika user menempel URL lengkap
    if (preg_match('#^https?://#i', $input) === 1) {
        $parsed = parse_url($input);
        if (!is_array($parsed) || empty($parsed['host'])) {
            return ['ok' => false, 'error' => 'Invalid URL host.'];
        }
        if (isset($parsed['port']) || isset($parsed['user']) || isset($parsed['pass'])) {
            return ['ok' => false, 'error' => 'Custom ports and credentials are not allowed.'];
        }
        $input = (string) $parsed['host'];
    } else {
        // Jika ada slash path tanpa skema (mis. example.com/about)
        $slashPos = strpos($input, '/');
        if ($slashPos !== false) {
            $input = substr($input, 0, $slashPos);
        }
    }

    // Tolak custom port mis. example.com:8443
    if (str_contains($input, ':')) {
        return ['ok' => false, 'error' => 'Custom ports are not allowed.'];
    }

    $domain = strtolower(rtrim($input, '.'));

    // Konversi domain IDN jika ekstensi intl tersedia
    if (preg_match('/[^\x20-\x7e]/', $domain) === 1) {
        if (function_exists('idn_to_ascii')) {
            $ascii = @idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if (!is_string($ascii) || $ascii === '') {
                return ['ok' => false, 'error' => 'Invalid internationalized domain.'];
            }
            $domain = strtolower($ascii);
        } else {
            return ['ok' => false, 'error' => 'Non-ASCII domain names are not supported in this environment.'];
        }
    }

    // Tolak IP literal (IPv4 / IPv6)
    if (filter_var($domain, FILTER_VALIDATE_IP) !== false) {
        return ['ok' => false, 'error' => 'Direct IP addresses are not allowed. Enter a domain name.'];
    }

    // Validasi FQDN ketat
    if (preg_match('/^(?=.{4,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $domain) !== 1) {
        return ['ok' => false, 'error' => 'Please enter a valid domain name (e.g. teknotama.com).'];
    }

    // Blokir domain/TLD internal & reserved
    $blockedExact = ['localhost', 'localdomain', 'broadcasthost', 'ip6-localhost'];
    if (in_array($domain, $blockedExact, true)) {
        return ['ok' => false, 'error' => 'Reserved internal domains are not allowed.'];
    }
    $blockedSuffixes = ['.localhost', '.local', '.internal', '.lan', '.home', '.corp', '.arpa', '.test', '.invalid', '.example', '.localdomain'];
    foreach ($blockedSuffixes as $suffix) {
        if (str_ends_with($domain, $suffix)) {
            return ['ok' => false, 'error' => 'Reserved internal domains are not allowed.'];
        }
    }

    return ['ok' => true, 'domain' => $domain];
}

function tkt_is_public_ip(string $ip): bool
{
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return false;
    }

    // Tangani IPv4-mapped IPv6 (mis. ::ffff:127.0.0.1)
    if (str_contains($ip, ':')) {
        $packed = @inet_pton($ip);
        if ($packed === false || strlen($packed) !== 16) {
            return false;
        }
        $prefix12 = substr($packed, 0, 12);
        if ($prefix12 === str_repeat("\x00", 10) . "\xff\xff") {
            $mappedV4 = @inet_ntop(substr($packed, 12, 4));
            return is_string($mappedV4) ? tkt_is_public_ip($mappedV4) : false;
        }
        // Blokir ULA fc00::/7 dan link-local fe80::/10
        $firstByte = ord($packed[0]);
        if (($firstByte & 0xfe) === 0xfc) {
            return false;
        }
        if ($firstByte === 0xfe && (ord($packed[1]) & 0xc0) === 0x80) {
            return false;
        }
        return true;
    }

    $long = ip2long($ip);
    if ($long === false) {
        return false;
    }
    $u = (int) sprintf('%u', $long);

    // Blokir eksplisit 0.0.0.0/8, CGNAT 100.64.0.0/10, 169.254.0.0/16, benchmarking 198.18.0.0/15
    $extraBlocked = [
        [0x00000000, 0x00FFFFFF],
        [0x64400000, 0x647FFFFF],
        [0xA9FE0000, 0xA9FEFFFF],
        [0xC6120000, 0xC613FFFF],
    ];
    foreach ($extraBlocked as $range) {
        if ($u >= $range[0] && $u <= $range[1]) {
            return false;
        }
    }

    return true;
}

function tkt_safe_dns_records(string $domain): array
{
    $records = [
        'A'     => [],
        'AAAA'  => [],
        'CNAME' => [],
        'MX'    => [],
        'TXT'   => [],
        'NS'    => [],
        'CAA'   => [],
    ];

    $typeMap = [
        'A'     => DNS_A,
        'AAAA'  => DNS_AAAA,
        'CNAME' => DNS_CNAME,
        'MX'    => DNS_MX,
        'TXT'   => DNS_TXT,
        'NS'    => DNS_NS,
        'CAA'   => DNS_CAA,
    ];

    foreach ($typeMap as $label => $constVal) {
        $raw = @dns_get_record($domain, $constVal);
        if (!is_array($raw)) {
            continue;
        }
        $slice = array_slice($raw, 0, 25);
        foreach ($slice as $item) {
            if (!is_array($item)) {
                continue;
            }
            $ttl = isset($item['ttl']) ? (int) $item['ttl'] : 0;
            if ($label === 'A' && !empty($item['ip'])) {
                $records['A'][] = ['value' => (string) $item['ip'], 'ttl' => $ttl];
            } elseif ($label === 'AAAA' && !empty($item['ipv6'])) {
                $records['AAAA'][] = ['value' => (string) $item['ipv6'], 'ttl' => $ttl];
            } elseif ($label === 'CNAME' && !empty($item['target'])) {
                $records['CNAME'][] = ['value' => (string) $item['target'], 'ttl' => $ttl];
            } elseif ($label === 'MX' && !empty($item['target'])) {
                $records['MX'][] = [
                    'value'    => (string) $item['target'],
                    'priority' => isset($item['pri']) ? (int) $item['pri'] : 0,
                    'ttl'      => $ttl,
                ];
            } elseif ($label === 'TXT' && isset($item['txt'])) {
                $records['TXT'][] = ['value' => substr((string) $item['txt'], 0, 512), 'ttl' => $ttl];
            } elseif ($label === 'NS' && !empty($item['target'])) {
                $records['NS'][] = ['value' => (string) $item['target'], 'ttl' => $ttl];
            } elseif ($label === 'CAA') {
                $tag = (string) ($item['tag'] ?? '');
                $val = (string) ($item['value'] ?? '');
                if ($tag !== '' || $val !== '') {
                    $records['CAA'][] = ['value' => trim($tag . ' ' . $val), 'ttl' => $ttl];
                }
            }
        }
    }

    // Lookup _dmarc.<domain> TXT untuk cek perlindungan email
    $dmarcRaw = @dns_get_record('_dmarc.' . $domain, DNS_TXT);
    $dmarcTxt = [];
    if (is_array($dmarcRaw)) {
        foreach (array_slice($dmarcRaw, 0, 5) as $dItem) {
            if (!empty($dItem['txt']) && stripos((string) $dItem['txt'], 'v=DMARC1') !== false) {
                $dmarcTxt[] = substr((string) $dItem['txt'], 0, 512);
            }
        }
    }

    $spfTxt = [];
    foreach ($records['TXT'] as $tItem) {
        if (stripos($tItem['value'], 'v=spf1') !== false) {
            $spfTxt[] = $tItem['value'];
        }
    }

    return [
        'records' => $records,
        'email_security' => [
            'has_spf'   => count($spfTxt) > 0,
            'spf'       => $spfTxt,
            'has_dmarc' => count($dmarcTxt) > 0,
            'dmarc'     => $dmarcTxt,
        ],
    ];
}

function tkt_probe_ssl_pinned(string $domain, string $pinnedIp): array
{
    $remoteAddr = str_contains($pinnedIp, ':')
        ? 'ssl://[' . $pinnedIp . ']:443'
        : 'ssl://' . $pinnedIp . ':443';

    $inspectCtx = stream_context_create([
        'ssl' => [
            'peer_name'         => $domain,
            'SNI_enabled'       => true,
            'capture_peer_cert' => true,
            'verify_peer'       => false,
            'verify_peer_name'  => false,
            'allow_self_signed' => true,
        ],
    ]);

    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client($remoteAddr, $errno, $errstr, 4.0, STREAM_CLIENT_CONNECT, $inspectCtx);
    if ($fp === false) {
        return [
            'status' => 'unreachable',
            'error'  => 'Port 443 HTTPS could not be reached within 4 seconds.',
        ];
    }

    @stream_set_timeout($fp, 4);
    $params = stream_context_get_params($fp);
    @fclose($fp);

    if (empty($params['options']['ssl']['peer_certificate'])) {
        return [
            'status' => 'no_certificate',
            'error'  => 'No TLS certificate was presented on port 443.',
        ];
    }

    $parsed = @openssl_x509_parse($params['options']['ssl']['peer_certificate']);
    if (!is_array($parsed)) {
        return [
            'status' => 'parse_error',
            'error'  => 'Unable to inspect certificate attributes.',
        ];
    }

    // Verifikasi apakah rantai CA & nama host dipercaya
    $verifyCtx = stream_context_create([
        'ssl' => [
            'peer_name'        => $domain,
            'SNI_enabled'      => true,
            'verify_peer'      => true,
            'verify_peer_name' => true,
        ],
    ]);
    $fpVerify = @stream_socket_client($remoteAddr, $vErr, $vStr, 3.0, STREAM_CLIENT_CONNECT, $verifyCtx);
    $chainTrusted = ($fpVerify !== false);
    if ($fpVerify !== false) {
        @fclose($fpVerify);
    }

    $validFromTs = isset($parsed['validFrom_time_t']) ? (int) $parsed['validFrom_time_t'] : 0;
    $validToTs   = isset($parsed['validTo_time_t']) ? (int) $parsed['validTo_time_t'] : 0;
    $now         = time();
    $daysLeft    = $validToTs > 0 ? (int) floor(($validToTs - $now) / 86400) : 0;

    $subjectCn = (string) ($parsed['subject']['CN'] ?? '');
    $issuerOrg = (string) ($parsed['issuer']['O'] ?? ($parsed['issuer']['CN'] ?? 'Unknown CA'));
    $issuerCn  = (string) ($parsed['issuer']['CN'] ?? '');
    $isSelfSigned = ($subjectCn !== '' && $issuerCn !== '' && ($parsed['subject'] === $parsed['issuer']));

    $sanList = [];
    if (!empty($parsed['extensions']['subjectAltName'])) {
        $rawSans = explode(',', (string) $parsed['extensions']['subjectAltName']);
        foreach (array_slice($rawSans, 0, 25) as $sanItem) {
            $cleaned = trim(str_ireplace('DNS:', '', trim($sanItem)));
            if ($cleaned !== '') {
                $sanList[] = $cleaned;
            }
        }
    }

    if ($validToTs > 0 && $now > $validToTs) {
        $status = 'expired';
    } elseif ($validFromTs > 0 && $now < $validFromTs) {
        $status = 'not_yet_valid';
    } elseif ($isSelfSigned) {
        $status = 'self_signed';
    } elseif (!$chainTrusted) {
        $status = 'untrusted_or_mismatch';
    } else {
        $status = 'valid';
    }

    return [
        'status'              => $status,
        'chain_trusted'       => $chainTrusted,
        'subject_cn'          => $subjectCn,
        'issuer'              => trim($issuerOrg . ($issuerCn !== '' && $issuerCn !== $issuerOrg ? ' (' . $issuerCn . ')' : '')),
        'valid_from'          => $validFromTs > 0 ? gmdate('Y-m-d H:i:s \U\T\C', $validFromTs) : null,
        'valid_to'            => $validToTs > 0 ? gmdate('Y-m-d H:i:s \U\T\C', $validToTs) : null,
        'days_remaining'      => $daysLeft,
        'san'                 => $sanList,
        'signature_algorithm' => (string) ($parsed['signatureTypeLN'] ?? ''),
    ];
}

function tkt_run_dns_ssl_lookup(string $rawDomain, PDO $pdo, string $ipHash, bool $bypassOriginCheck = false): array
{
    if (!$bypassOriginCheck && !tkt_is_same_origin_request()) {
        return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Cross-origin access is denied.']];
    }

    $norm = tkt_dns_normalize_domain($rawDomain);
    if (!$norm['ok']) {
        return ['status_code' => 400, 'body' => ['ok' => false, 'error' => $norm['error']]];
    }
    $domain = $norm['domain'];

    // Rate limiting: 15 req/min dan 60 req/hour
    $minLimit = tkt_rate_limit_consume($pdo, 'dns_min', $ipHash, 60, 15);
    if (!$minLimit['allowed']) {
        return [
            'status_code' => 429,
            'retry_after' => $minLimit['retry_after'],
            'body'        => ['ok' => false, 'error' => 'Rate limit exceeded. Please wait before trying again.'],
        ];
    }
    $hourLimit = tkt_rate_limit_consume($pdo, 'dns_hr', $ipHash, 3600, 60);
    if (!$hourLimit['allowed']) {
        return [
            'status_code' => 429,
            'retry_after' => $hourLimit['retry_after'],
            'body'        => ['ok' => false, 'error' => 'Hourly lookup quota reached. Please try again later.'],
        ];
    }

    // Cek short cache 120 detik
    $now = time();
    $cacheStmt = $pdo->prepare('SELECT payload, expires_at FROM dns_cache WHERE domain = ?');
    $cacheStmt->execute([$domain]);
    $cacheRow = $cacheStmt->fetch();
    if ($cacheRow && (int) $cacheRow['expires_at'] > $now) {
        $decoded = json_decode((string) $cacheRow['payload'], true);
        if (is_array($decoded)) {
            $decoded['cached'] = true;
            return ['status_code' => 200, 'body' => $decoded];
        }
    }

    @set_time_limit(12);
    $dnsData = tkt_safe_dns_records($domain);
    $records = $dnsData['records'];

    $resolvedIps = [];
    foreach ($records['A'] as $recA) {
        $resolvedIps[] = $recA['value'];
    }
    foreach ($records['AAAA'] as $recAAAA) {
        $resolvedIps[] = $recAAAA['value'];
    }
    if (count($resolvedIps) === 0) {
        $fallbackIps = @gethostbynamel($domain);
        if (is_array($fallbackIps)) {
            foreach ($fallbackIps as $fIp) {
                $resolvedIps[] = $fIp;
            }
        }
    }

    $publicIps = [];
    $blockedPrivateCount = 0;
    foreach (array_unique($resolvedIps) as $ip) {
        if (tkt_is_public_ip($ip)) {
            $publicIps[] = $ip;
        } else {
            $blockedPrivateCount++;
        }
    }

    if ($blockedPrivateCount > 0 && count($publicIps) === 0) {
        return [
            'status_code' => 422,
            'body'        => [
                'ok'    => false,
                'error' => 'Domain resolves exclusively to a private or reserved IP address and cannot be probed.',
            ],
        ];
    }

    if (count($publicIps) > 0) {
        $ssl = tkt_probe_ssl_pinned($domain, $publicIps[0]);
    } else {
        $ssl = [
            'status' => 'no_ip',
            'error'  => 'No public A/AAAA IP address found for HTTPS probe.',
        ];
    }

    $payload = [
        'ok'             => true,
        'domain'         => $domain,
        'checked_at'     => gmdate('Y-m-d\TH:i:s\Z', $now),
        'cached'         => false,
        'records'        => $records,
        'email_security' => $dnsData['email_security'],
        'ssl'            => $ssl,
    ];

    try {
        $up = $pdo->prepare('
            INSERT INTO dns_cache (domain, payload, expires_at)
            VALUES (?, ?, ?)
            ON CONFLICT(domain) DO UPDATE SET payload = excluded.payload, expires_at = excluded.expires_at
        ');
        $up->execute([$domain, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $now + 120]);
    } catch (Throwable $ignored) {
    }

    return ['status_code' => 200, 'body' => $payload];
}

// Jalankan HTTP handler hanya saat dieksekusi langsung (bukan saat di-include oleh unit test)
if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(__FILE__)) {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['GET', 'POST'], true)) {
        tkt_send_json(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }

    $rawDomain = '';
    if ($method === 'GET') {
        $rawDomain = isset($_GET['domain']) ? (string) $_GET['domain'] : '';
    } else {
        $json = json_decode((string) file_get_contents('php://input'), true);
        if (is_array($json) && isset($json['domain'])) {
            $rawDomain = (string) $json['domain'];
        }
    }

    try {
        $pdo = tkt_pdo();
        $result = tkt_run_dns_ssl_lookup($rawDomain, $pdo, tkt_get_ip_hash(), false);
        if (!empty($result['retry_after'])) {
            header('Retry-After: ' . (int) $result['retry_after']);
        }
        tkt_send_json($result['body'], (int) $result['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'error' => 'Lookup service temporarily unavailable.'], 500);
    }
}
