<?php
/**
 * Tekno AI Marketing - SSRF-Safe Company Researcher, ICP Analyzer, RSS Signal Radar & Funnel Coach
 * Strictly compatible with PHP 7.2+ (ea-php72).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

function tkt_mkt_normalize_target_url($rawUrl)
{
    $url = trim((string) $rawUrl);
    if ($url === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . ltrim($url, '/');
    }
    return $url;
}

function tkt_mkt_is_public_ip($ip)
{
    $rawIp = trim((string) $ip);
    if (stripos($rawIp, '::ffff:') === 0) {
        $mapped = substr($rawIp, 7);
        if (filter_var($mapped, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $rawIp = $mapped;
        }
    }
    return filter_var($rawIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

function tkt_mkt_validate_public_url($rawUrl)
{
    $url = tkt_mkt_normalize_target_url($rawUrl);
    if ($url === '' || strlen($url) > 300 || !filter_var($url, FILTER_VALIDATE_URL)) {
        return array('ok' => false, 'error' => 'Format URL website tidak valid.');
    }

    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return array('ok' => false, 'error' => 'URL harus memiliki skema http/https dan nama domain.');
    }

    $scheme = strtolower($parts['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') {
        return array('ok' => false, 'error' => 'Hanya protokol HTTP/HTTPS publik yang diizinkan.');
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
        return array('ok' => false, 'error' => 'URL dengan kredensial tersemat tidak diizinkan.');
    }
    if (isset($parts['port']) && (int) $parts['port'] !== 80 && (int) $parts['port'] !== 443) {
        return array('ok' => false, 'error' => 'Hanya port standar HTTP (80) atau HTTPS (443) yang diizinkan.');
    }

    $host = strtolower(trim($parts['host'], '.'));
    $blockedHosts = array('localhost', 'localhost.localdomain', 'ip6-localhost', 'metadata.google.internal');
    if (in_array($host, $blockedHosts, true) || preg_match('/\.(local|internal|localhost|lan|home)$/i', $host)) {
        return array('ok' => false, 'error' => 'Host internal/lokal diblokir oleh proteksi SSRF.');
    }

    if (filter_var($host, FILTER_VALIDATE_IP)) {
        if (!tkt_mkt_is_public_ip($host)) {
            return array('ok' => false, 'error' => 'Alamat IP privat atau reserved diblokir oleh proteksi SSRF.');
        }
        return array('ok' => true, 'url' => $url, 'host' => $host, 'port' => ($scheme === 'https' ? 443 : 80), 'ip' => $host);
    }

    $ips = @gethostbynamel($host);
    $resolvedIp = '';
    if (is_array($ips) && !empty($ips)) {
        foreach ($ips as $ip) {
            if (!tkt_mkt_is_public_ip($ip)) {
                return array('ok' => false, 'error' => 'Domain mengarah ke IP privat/lokal dan diblokir.');
            }
        }
        $resolvedIp = $ips[0];
    }

    if (function_exists('dns_get_record')) {
        $aaaa = @dns_get_record($host, DNS_AAAA);
        if (is_array($aaaa)) {
            foreach ($aaaa as $rec) {
                if (!empty($rec['ipv6']) && !tkt_mkt_is_public_ip($rec['ipv6'])) {
                    return array('ok' => false, 'error' => 'Domain mengarah ke IPv6 privat/lokal dan diblokir.');
                }
            }
        }
    }

    if ($resolvedIp === '') {
        return array('ok' => false, 'error' => 'Domain target tidak dapat di-resolve melalui DNS publik.');
    }

    return array(
        'ok'   => true,
        'url'  => $url,
        'host' => $host,
        'port' => isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80),
        'ip'   => $resolvedIp,
    );
}

function tkt_mkt_resolve_relative_url($baseUrl, $rel)
{
    $rel = trim((string) $rel);
    if ($rel === '' || strpos($rel, '#') === 0 || stripos($rel, 'javascript:') === 0 || stripos($rel, 'mailto:') === 0 || stripos($rel, 'tel:') === 0) {
        return '';
    }
    if (preg_match('#^https?://#i', $rel)) {
        return $rel;
    }
    $base = parse_url($baseUrl);
    if (!is_array($base) || empty($base['scheme']) || empty($base['host'])) {
        return '';
    }
    $prefix = $base['scheme'] . '://' . $base['host'];
    if (substr($rel, 0, 2) === '//') {
        return $base['scheme'] . ':' . $rel;
    }
    if (substr($rel, 0, 1) === '/') {
        return $prefix . $rel;
    }
    $path = isset($base['path']) ? $base['path'] : '/';
    $dir = rtrim(dirname($path), '/');
    return $prefix . ($dir === '' ? '' : $dir) . '/' . $rel;
}

function tkt_mkt_fetch_public_http($rawUrl, $maxBytes, $timeoutSec)
{
    if (!function_exists('curl_init')) {
        return array('ok' => false, 'error' => 'cURL tidak tersedia di server.');
    }

    $currentUrl = $rawUrl;
    $maxRedirects = 2;

    for ($hop = 0; $hop <= $maxRedirects; $hop++) {
        $check = tkt_mkt_validate_public_url($currentUrl);
        if (empty($check['ok'])) {
            return $check;
        }

        $body = '';
        $limit = (int) $maxBytes;
        $ch = curl_init($check['url']);
        $opts = array(
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => (int) $timeoutSec,
            CURLOPT_ENCODING       => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'TeknotamaResearchBot/1.0 (+https://teknotama.com/)',
            CURLOPT_HTTPHEADER     => array('Accept: text/html,application/xhtml+xml,application/xml,text/plain;q=0.9'),
            CURLOPT_WRITEFUNCTION  => function ($curl, $chunk) use (&$body, $limit) {
                $remain = $limit - strlen($body);
                if ($remain <= 0) {
                    return 0;
                }
                if (strlen($chunk) > $remain) {
                    $body .= substr($chunk, 0, $remain);
                    return strlen($chunk);
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        );
        if (!empty($check['ip']) && $check['ip'] !== $check['host'] && defined('CURLOPT_RESOLVE')) {
            $opts[CURLOPT_RESOLVE] = array($check['host'] . ':' . $check['port'] . ':' . $check['ip']);
        }
        if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
            $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
        }
        if (defined('CURLOPT_REDIR_PROTOCOLS') && defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
            $opts[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
        }
        if (defined('PHP_OS_FAMILY') && PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        curl_setopt_array($ch, $opts);
        curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $err = curl_error($ch);
        curl_close($ch);

        $rawHeaders = substr($body, 0, $headerSize);
        $payload = substr($body, $headerSize);

        if ($httpCode >= 300 && $httpCode < 400 && preg_match('/^Location:\s*(.+)$/im', $rawHeaders, $locM)) {
            $nextUrl = tkt_mkt_resolve_relative_url($check['url'], trim($locM[1]));
            if ($nextUrl === '') {
                return array('ok' => false, 'error' => 'Redirect tujuan tidak valid.');
            }
            $currentUrl = $nextUrl;
            continue;
        }

        if ($httpCode < 200 || $httpCode >= 300 || ($payload === '' && $err !== '')) {
            return array('ok' => false, 'status' => $httpCode, 'error' => $err !== '' ? $err : ('HTTP ' . $httpCode));
        }

        return array('ok' => true, 'status' => $httpCode, 'url' => $check['url'], 'host' => $check['host'], 'body' => $payload);
    }

    return array('ok' => false, 'error' => 'Terlalu banyak redirect pada URL target.');
}

function tkt_mkt_is_robots_disallow_all($robotsTxt)
{
    $lines = preg_split("/\r?\n/", (string) $robotsTxt);
    $inStar = false;
    foreach ($lines as $line) {
        $line = trim(preg_replace('/#.*$/', '', $line));
        if ($line === '') {
            continue;
        }
        if (preg_match('/^User-agent:\s*(.+)$/i', $line, $m)) {
            $agent = trim($m[1]);
            $inStar = ($agent === '*');
        } elseif ($inStar && preg_match('/^Disallow:\s*(.*)$/i', $line, $m)) {
            if (trim($m[1]) === '/') {
                return true;
            }
        }
    }
    return false;
}

function tkt_mkt_decode_cf_email($hex)
{
    $clean = preg_replace('/[^0-9a-fA-F]/', '', (string) $hex);
    if (strlen($clean) < 4 || (strlen($clean) % 2) !== 0) {
        return '';
    }
    $key = hexdec(substr($clean, 0, 2));
    $out = '';
    for ($i = 2; $i < strlen($clean); $i += 2) {
        $out .= chr(hexdec(substr($clean, $i, 2)) ^ $key);
    }
    $out = strtolower(trim($out));
    return filter_var($out, FILTER_VALIDATE_EMAIL) ? $out : '';
}

function tkt_mkt_is_junk_scraped_email($emLow)
{
    $emLow = strtolower(trim((string) $emLow));
    if ($emLow === '' || !filter_var($emLow, FILTER_VALIDATE_EMAIL)) {
        return true;
    }
    if (preg_match('/\.(png|jpg|jpeg|webp|gif|svg|css|js|woff2?|ico|map)$/i', $emLow)) {
        return true;
    }
    $blockedSubstrings = array(
        'example.', 'sentry.', 'wixpress.', 'yourdomain.', 'domain.com',
        'email.com', 'test@', 'noreply@', 'no-reply@', 'u003e'
    );
    foreach ($blockedSubstrings as $bad) {
        if (strpos($emLow, $bad) !== false) {
            return true;
        }
    }
    return false;
}

function tkt_mkt_prioritize_emails_for_host($emails, $baseHost)
{
    $rootHost = preg_replace('/^www\./i', '', strtolower((string) $baseHost));
    $matched = array();
    $others = array();
    foreach ($emails as $em) {
        $emLow = strtolower(trim((string) $em));
        if (tkt_mkt_is_junk_scraped_email($emLow)) {
            continue;
        }
        $atPos = strrpos($emLow, '@');
        $emDom = $atPos !== false ? substr($emLow, $atPos + 1) : '';
        $isHostMatch = ($rootHost !== '' && $emDom !== '' && ($emDom === $rootHost || substr($emDom, -strlen('.' . $rootHost)) === '.' . $rootHost));
        if ($isHostMatch) {
            $matched[$emLow] = $emLow;
        } else {
            $others[$emLow] = $emLow;
        }
    }
    return array_values(array_merge($matched, $others));
}

function tkt_mkt_normalize_indo_phone_candidate($raw, &$normKey = '', &$isMobile = false, $forceMobile = false)
{
    $clean = trim(preg_replace('/^(?:tel:|href=["\']tel:)/i', '', (string) $raw));
    $clean = trim(preg_replace('/\s+/', ' ', $clean), " \t\n\r\0\x0B,;:|\"'");
    $digits = preg_replace('/\D+/', '', $clean);

    // Tangani format campuran +62 (021) -> buang 0 tepat setelah 62
    if (substr($digits, 0, 3) === '620' && strlen($digits) >= 10) {
        $digits = '62' . substr($digits, 3);
    }

    // Jika berasal dari wa.me/62... atau 08... pastikan panjang valid 9-14 digit
    if (strlen($digits) < 9 || strlen($digits) > 14) {
        return '';
    }
    if (!preg_match('/^(?:62|0)[2-9]\d{6,12}$/', $digits)) {
        return '';
    }

    $normKey = substr($digits, 0, 1) === '0' ? ('62' . substr($digits, 1)) : $digits;
    $isMobile = $forceMobile || (bool) preg_match('/^628[1-9]/', $normKey);
    if ($clean === '' || preg_match('/^\d+$/', $clean)) {
        $clean = '+' . $normKey;
    }
    return $clean;
}

function tkt_mkt_sort_and_dedupe_phones($rawList)
{
    $mobiles = array();
    $landlines = array();
    foreach ($rawList as $raw) {
        $normKey = '';
        $isMobile = false;
        $forceMob = false;
        if (is_array($raw)) {
            $val = isset($raw['value']) ? $raw['value'] : '';
            $forceMob = !empty($raw['mobile']);
        } else {
            $val = (string) $raw;
        }
        $display = tkt_mkt_normalize_indo_phone_candidate($val, $normKey, $isMobile, $forceMob);
        if ($display === '' || $normKey === '') {
            continue;
        }
        if ($isMobile) {
            if (!isset($mobiles[$normKey])) {
                $mobiles[$normKey] = $display;
            }
        } else {
            if (!isset($landlines[$normKey]) && !isset($mobiles[$normKey])) {
                $landlines[$normKey] = $display;
            }
        }
    }
    return array_values(array_merge($mobiles, $landlines));
}

function tkt_mkt_extract_company_intel_from_html($html, $baseUrl)
{
    $rawHtml = (string) $html;
    $title = '';
    if (preg_match('#<title[^>]*>([\s\S]*?)</title>#i', $rawHtml, $m)) {
        $title = tkt_mkt_clean_text(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), 180);
    }
    $metaDesc = '';
    if (preg_match('#<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']+)["\']#i', $rawHtml, $m)
        || preg_match('#<meta[^>]+content=["\']([^"\']+)["\'][^>]+name=["\']description["\']#i', $rawHtml, $m)) {
        $metaDesc = tkt_mkt_clean_text(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), 320);
    }

    $baseHost = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));
    $rawEmails = array();
    if (preg_match_all('/href=["\']mailto:([^"\'?#]+)/i', $rawHtml, $mtMatches)) {
        foreach ($mtMatches[1] as $em) {
            $rawEmails[] = html_entity_decode(urldecode($em), ENT_QUOTES, 'UTF-8');
        }
    }
    if (preg_match_all('/data-cfemail=["\']([0-9a-fA-F]{6,})["\']/i', $rawHtml, $cfMatches)) {
        foreach ($cfMatches[1] as $hex) {
            $decoded = tkt_mkt_decode_cf_email($hex);
            if ($decoded !== '') {
                $rawEmails[] = $decoded;
            }
        }
    }
    $entityDecodedHtml = html_entity_decode($rawHtml, ENT_QUOTES, 'UTF-8');
    if (preg_match_all('/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,10}/', $entityDecodedHtml, $emMatches)) {
        foreach ($emMatches[0] as $em) {
            $rawEmails[] = $em;
        }
    }
    $emails = tkt_mkt_prioritize_emails_for_host($rawEmails, $baseHost);

    // Ekstrak nomor WA/Telepon: utamakan link wa.me / api.whatsapp.com, lalu tel:, lalu teks terlihat
    $rawPhoneEntries = array();
    if (preg_match_all('/(?:wa\.me\/|whatsapp\.com\/send[^"\']*?[?&]phone=)(\+?[0-9]{9,15})/i', $rawHtml, $waMatches)) {
        foreach ($waMatches[1] as $wa) {
            $rawPhoneEntries[] = array('value' => '+' . ltrim($wa, '+'), 'mobile' => true);
        }
    }
    if (preg_match_all('/href=["\']tel:([^"\']+)["\']/i', $rawHtml, $telMatches)) {
        foreach ($telMatches[1] as $tel) {
            $rawPhoneEntries[] = array('value' => urldecode($tel), 'mobile' => false);
        }
    }

    $noScripts = preg_replace('#<(script|style|noscript|svg)\b[^>]*>[\s\S]*?</\1>#is', ' ', $rawHtml);
    $spacedTags = preg_replace('#<[^>]+>#', ' ', (string) $noScripts);
    $plain = html_entity_decode((string) $spacedTags, ENT_QUOTES, 'UTF-8');
    $plain = trim(preg_replace('/\s+/', ' ', $plain));

    if (preg_match_all('/(?<![0-9A-Za-z_])(?:\+\s*62\s*(?:\(\s*0?\s*[2-9]\d{0,2}\s*\))?|\(\s*0[2-9]\d{1,2}\s*\)|0[2-9]\d{1,2})(?:[\s.\-()]*\d){5,12}(?!\d)/', $plain, $phMatches)) {
        foreach ($phMatches[0] as $ph) {
            $rawPhoneEntries[] = array('value' => $ph, 'mobile' => false);
        }
    }
    $phones = tkt_mkt_sort_and_dedupe_phones($rawPhoneEntries);

    // Prioritaskan halaman Kontak / Hubungi Kami terlebih dahulu, baru Profil / Tentang
    $rootBaseHost = preg_replace('/^www\./i', '', $baseHost);
    $contactLinks = array();
    $profileLinks = array();
    if (preg_match_all('#<a[^>]+href=["\']([^"\']+)["\'][^>]*>([\s\S]*?)</a>#i', $rawHtml, $lkMatches, PREG_SET_ORDER)) {
        foreach ($lkMatches as $lk) {
            $href = trim($lk[1]);
            if ($href === '' || substr($href, 0, 1) === '#' || preg_match('/^(?:mailto:|tel:|javascript:)/i', $href)) {
                continue;
            }
            $anchor = trim(strip_tags(html_entity_decode($lk[2], ENT_QUOTES, 'UTF-8')));
            $haystack = $href . ' ' . $anchor;
            $isContact = (bool) preg_match('/(kontak|contact|hubungi|lokasi|cabang|reach-us|get-in-touch)/i', $haystack);
            $isProfile = (bool) preg_match('/(tentang|about|profil|profile|layanan|services|perusahaan|company)/i', $haystack);
            if (!$isContact && !$isProfile) {
                continue;
            }
            $resolved = tkt_mkt_resolve_relative_url($baseUrl, $href);
            if ($resolved === '') {
                continue;
            }
            $hashPos = strpos($resolved, '#');
            if ($hashPos !== false) {
                $resolved = substr($resolved, 0, $hashPos);
            }
            $pathOnly = (string) parse_url($resolved, PHP_URL_PATH);
            if (preg_match('/(?:\/wp-json\/|\/feed\/?|\.(?:pdf|jpe?g|png|webp|gif|svg|zip|rar|docx?|xlsx?|mp4|css|js)$)/i', $pathOnly)) {
                continue;
            }
            $lh = preg_replace('/^www\./i', '', strtolower((string) parse_url($resolved, PHP_URL_HOST)));
            if ($lh === $rootBaseHost && rtrim($resolved, '/') !== rtrim($baseUrl, '/')) {
                if ($isContact) {
                    $contactLinks[$resolved] = $resolved;
                } elseif (!isset($contactLinks[$resolved])) {
                    $profileLinks[$resolved] = $resolved;
                }
            }
        }
    }
    $candidateLinks = array_values(array_merge($contactLinks, $profileLinks));

    $locations = array();
    if (preg_match_all('/\b(Jakarta(?:\s+(?:Selatan|Pusat|Barat|Timur|Utara))?|Tangerang(?:\s+Selatan)?|Bekasi|Depok|Bogor|Cikarang|Karawang|BSD|SCBD|Surabaya|Bandung|Semarang|Medan|Bali|Balikpapan)\b/i', $plain, $locMatches)) {
        foreach ($locMatches[1] as $loc) {
            $norm = strlen($loc) <= 4 ? strtoupper($loc) : ucwords(strtolower($loc));
            $locations[$norm] = $norm;
        }
    }

    return array(
        'title'           => $title,
        'meta_desc'       => $metaDesc,
        'text_excerpt'    => tkt_mkt_utf8_substr($plain, 2600),
        'emails'          => array_values(array_slice($emails, 0, 6)),
        'phones'          => array_values(array_slice($phones, 0, 6)),
        'locations'       => array_values(array_slice($locations, 0, 6)),
        'candidate_links' => array_values(array_slice($candidateLinks, 0, 3)),
    );
}

function tkt_mkt_fetch_company_public_pages($rawUrl)
{
    $check = tkt_mkt_validate_public_url($rawUrl);
    if (empty($check['ok'])) {
        return array('ok' => false, 'error' => $check['error'], 'pages_checked' => 0, 'robots_blocked' => false);
    }

    // Cek robots.txt secara ringan (hanya memblokir jika Disallow: / penuh)
    $robotsUrl = parse_url($check['url'], PHP_URL_SCHEME) . '://' . $check['host'] . '/robots.txt';
    $robotsRes = tkt_mkt_fetch_public_http($robotsUrl, 30000, 3);
    if (!empty($robotsRes['ok']) && tkt_mkt_is_robots_disallow_all($robotsRes['body'])) {
        return array(
            'ok'             => false,
            'robots_blocked' => true,
            'error'          => 'Website target memasang Disallow: / di robots.txt sehingga crawler menghormati larangan tersebut.',
            'pages_checked'  => 0,
            'url'            => $check['url'],
        );
    }

    $homeRes = tkt_mkt_fetch_public_http($check['url'], 750000, 7);
    if (empty($homeRes['ok'])) {
        return array(
            'ok'             => false,
            'robots_blocked' => false,
            'error'          => isset($homeRes['error']) ? $homeRes['error'] : 'Gagal mengakses website target.',
            'pages_checked'  => 0,
            'url'            => $check['url'],
        );
    }

    $homeIntel = tkt_mkt_extract_company_intel_from_html($homeRes['body'], $homeRes['url']);
    $allEmails = $homeIntel['emails'];
    $allPhones = $homeIntel['phones'];
    $allLocations = $homeIntel['locations'];
    $combinedText = "TITLE: {$homeIntel['title']}\nDESC: {$homeIntel['meta_desc']}\nHOME: {$homeIntel['text_excerpt']}";
    $pagesChecked = 1;

    foreach ($homeIntel['candidate_links'] as $subUrl) {
        $subRes = tkt_mkt_fetch_public_http($subUrl, 450000, 5);
        if (!empty($subRes['ok'])) {
            $pagesChecked++;
            $subIntel = tkt_mkt_extract_company_intel_from_html($subRes['body'], $subRes['url']);
            $allEmails = tkt_mkt_prioritize_emails_for_host(array_merge($allEmails, $subIntel['emails']), $homeRes['host']);
            $allPhones = tkt_mkt_sort_and_dedupe_phones(array_merge($allPhones, $subIntel['phones']));
            $allLocations = array_values(array_unique(array_merge($allLocations, $subIntel['locations'])));
            $combinedText .= "\nSUBPAGE ({$subUrl}): " . tkt_mkt_utf8_substr($subIntel['text_excerpt'], 1400);
        }
    }

    return array(
        'ok'             => true,
        'robots_blocked' => false,
        'url'            => $homeRes['url'],
        'host'           => $homeRes['host'],
        'title'          => $homeIntel['title'],
        'meta_desc'      => $homeIntel['meta_desc'],
        'text_excerpt'   => tkt_mkt_utf8_substr($combinedText, 4500),
        'emails'         => array_slice($allEmails, 0, 6),
        'phones'         => array_slice($allPhones, 0, 6),
        'locations'      => array_slice($allLocations, 0, 6),
        'pages_checked'  => $pagesChecked,
    );
}

function tkt_mkt_heuristic_company_icp($companyName, $industry, $contextText, $crawlOk)
{
    $haystack = strtolower($companyName . ' ' . $industry . ' ' . $contextText);
    $score = 48;
    $signals = array();

    if (preg_match('/(pabrik|manufaktur|gudang|logistik|industri|ekspedisi|distribusi|cold\s*storage)/i', $haystack)) {
        $score += 20;
        $signals[] = 'Fasilitas multi-area / gudang: butuh jaringan Fiber Optic antar gedung, Wi-Fi cakupan luas & IP CCTV terpusat';
    }
    if (preg_match('/(kantor|korporat|tower|gedung|properti|fit[\s\-]*out|interior|kontraktor|arsitek)/i', $haystack)) {
        $score += 16;
        $signals[] = 'Operasional gedung/fit-out: relevan dengan instalasi kabel terstruktur Cat6/Cat6A + uji sertifikasi Fluke & Access Control';
    }
    if (preg_match('/(cabang|branch|multi[\s\-]*site|nasional|jakarta|cikarang|karawang|tangerang|bekasi|surabaya)/i', $haystack)) {
        $score += 12;
        $signals[] = 'Skala multi-lokasi / area Jabodetabek-Industri: cocok untuk IPsec VPN, Next-Gen Firewall, & Free Site Survey';
    }
    if (preg_match('/(server|cloud|erp|data|rumah\s*sakit|klinik|sekolah|kampus|perbankan|fintech)/i', $haystack)) {
        $score += 14;
        $signals[] = 'Beban aplikasi kritikal: butuh perapihan Rack Server ANSI/TIA-942, redundansi UPS, & Managed IT NOC 24/7';
    }
    if ($crawlOk) {
        $score += 5;
    }

    if (empty($signals)) {
        $signals[] = 'Evaluasi kelayakan kabel LAN Cat6, stabilitas Wi-Fi ruang meeting, & sistem keamanan jaringan/CCTV kantor';
    }

    $score = min(98, $score);
    $tier = $score >= 75 ? 'High Fit' : ($score >= 55 ? 'Medium Fit' : 'Low Fit');

    return array('score' => $score, 'tier' => $tier, 'signals' => $signals);
}

function tkt_mkt_clean_sentence($val, $maxLen)
{
    $clean = tkt_mkt_clean_text($val, 0);
    if ($maxLen <= 0 || $clean === '') {
        return $clean;
    }
    $len = function_exists('mb_strlen') ? mb_strlen($clean, 'UTF-8') : strlen($clean);
    if ($len <= $maxLen) {
        return $clean;
    }
    $slice = trim(tkt_mkt_utf8_substr($clean, $maxLen));
    $minKeep = (int) floor($maxLen * 0.6);
    $bestEnd = -1;
    foreach (array('. ', '! ', '? ') as $sep) {
        $pos = function_exists('mb_strrpos') ? mb_strrpos($slice, $sep, 0, 'UTF-8') : strrpos($slice, $sep);
        if ($pos !== false && $pos >= $minKeep && $pos > $bestEnd) {
            $bestEnd = $pos + 1;
        }
    }
    if ($bestEnd > 0) {
        return trim(tkt_mkt_utf8_substr($slice, $bestEnd));
    }
    $sp = function_exists('mb_strrpos') ? mb_strrpos($slice, ' ', 0, 'UTF-8') : strrpos($slice, ' ');
    if ($sp !== false && $sp >= (int) floor($maxLen * 0.4)) {
        $slice = trim(tkt_mkt_utf8_substr($slice, $sp));
    }
    return rtrim($slice, ".,;:- ") . '...';
}

function tkt_mkt_canonical_company_key($name)
{
    $raw = strtolower(trim((string) $name));
    if ($raw === '') {
        return '';
    }
    $raw = preg_replace('/\((?:persero|tbk)\)/i', ' ', $raw);
    $raw = preg_replace('/\b(?:persero|tbk)\b\.?/i', ' ', $raw);
    $raw = preg_replace('/[^a-z0-9\s]/', ' ', $raw);
    $raw = trim(preg_replace('/\s+/', ' ', $raw));
    return $raw;
}

function tkt_mkt_is_blocked_discovery_domain($host)
{
    $h = preg_replace('/^www\./i', '', strtolower(trim((string) $host)));
    if ($h === '') {
        return true;
    }
    $blocked = array(
        'google.com', 'news.google.com', 'google.co.id', 'youtube.com', 'youtu.be',
        'facebook.com', 'fb.com', 'instagram.com', 'linkedin.com', 'tiktok.com',
        'twitter.com', 'x.com', 'wikipedia.org', 'kompas.com', 'detik.com',
        'kontan.co.id', 'bisnis.com', 'cnbcindonesia.com', 'antaranews.com',
        'tempo.co', 'liputan6.com', 'tribunnews.com', 'okezone.com', 'sindonews.com',
        'suara.com', 'kumparan.com', 'republika.co.id', 'cnnindonesia.com',
        'idx.co.id', 'jobstreet.co.id', 'jobstreet.com', 'glints.com', 'kalibrr.com',
        'karir.com', 'indonetwork.co.id', 'yellowpages.co.id', 'scribd.com',
        'slideshare.net', 'kemenkumham.go.id', 'oss.go.id',
    );
    foreach ($blocked as $bad) {
        if ($h === $bad || substr($h, -strlen('.' . $bad)) === '.' . $bad) {
            return true;
        }
    }
    return false;
}

function tkt_mkt_company_distinctive_tokens($companyName)
{
    $clean = strtolower(preg_replace('/[^a-zA-Z0-9\s]/', ' ', (string) $companyName));
    $parts = preg_split('/\s+/', trim($clean));
    $stop = array('pt', 'cv', 'ud', 'tbk', 'persero', 'perum', 'indonesia', 'nusantara', 'abadi', 'jaya', 'mandiri', 'group', 'grup', 'kawasan', 'industri', 'dan', 'the');
    $distinct = array();
    foreach ($parts as $p) {
        if (strlen($p) >= 3 && !in_array($p, $stop, true)) {
            $distinct[$p] = $p;
        }
    }
    if (empty($distinct)) {
        foreach ($parts as $p) {
            if (strlen($p) >= 3 && !in_array($p, array('pt', 'cv', 'ud', 'tbk', 'persero'), true)) {
                $distinct[$p] = $p;
            }
        }
    }
    return array_values($distinct);
}

function tkt_mkt_score_website_candidate($url, $title, $snippet, $companyName)
{
    $parts = parse_url((string) $url);
    $host = isset($parts['host']) ? preg_replace('/^www\./i', '', strtolower($parts['host'])) : '';
    if ($host === '' || tkt_mkt_is_blocked_discovery_domain($host)) {
        return -1;
    }

    $tokens = tkt_mkt_company_distinctive_tokens($companyName);
    $hostCompact = preg_replace('/[^a-z0-9]/', '', $host);
    $titleLow = strtolower((string) $title);
    $snipLow = strtolower((string) $snippet);
    $cleanNameLow = strtolower(trim(preg_replace('/\b(?:pt|cv|ud|tbk|persero)\b\.?/i', '', (string) $companyName)));
    $joinedSlug = preg_replace('/[^a-z0-9]/', '', $cleanNameLow);

    $score = 20;
    if (preg_match('/\.(co\.id|id)$/i', $host)) {
        $score += 18;
    } elseif (preg_match('/\.com$/i', $host)) {
        $score += 10;
    }
    if ($joinedSlug !== '' && strlen($joinedSlug) >= 4 && strpos($hostCompact, $joinedSlug) !== false) {
        $score += 45;
    }

    $initials = '';
    foreach ($tokens as $tk) {
        $initials .= substr($tk, 0, 1);
        if (strpos($hostCompact, $tk) !== false) {
            $score += 24;
        }
        if (strpos($titleLow, $tk) !== false) {
            $score += 12;
        } elseif (strpos($snipLow, $tk) !== false) {
            $score += 6;
        }
    }
    if (strlen($initials) >= 2 && strpos($hostCompact, $initials) === 0) {
        $score += 15;
    }

    $path = isset($parts['path']) ? trim($parts['path'], '/') : '';
    if ($path === '') {
        $score += 12;
    } elseif (preg_match('/(news|artikel|berita|blog|press|tag|category)/i', $path)) {
        $score -= 20;
    }

    return $score;
}

function tkt_mkt_rank_search_candidates($rawResults, $companyName, $sourceTag)
{
    if (!is_array($rawResults) || empty($rawResults)) {
        return array();
    }
    $byHost = array();
    foreach ($rawResults as $row) {
        $rawUrl = isset($row['url']) ? trim((string) $row['url']) : '';
        if ($rawUrl === '' || !preg_match('#^https?://#i', $rawUrl)) {
            continue;
        }
        $parts = parse_url($rawUrl);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            continue;
        }
        $rootUrl = strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . '/';
        $title = isset($row['title']) ? trim((string) $row['title']) : '';
        $snippet = isset($row['snippet']) ? trim((string) $row['snippet']) : '';
        $sc = tkt_mkt_score_website_candidate($rawUrl, $title, $snippet, $companyName);
        if ($sc < 25) {
            continue;
        }
        $hostKey = preg_replace('/^www\./i', '', strtolower($parts['host']));
        if (!isset($byHost[$hostKey]) || $sc > $byHost[$hostKey]['score']) {
            $byHost[$hostKey] = array(
                'url'    => $rootUrl,
                'title'  => tkt_mkt_clean_text($title !== '' ? $title : $hostKey, 120),
                'score'  => $sc,
                'source' => $sourceTag,
            );
        }
    }
    $list = array_values($byHost);
    usort($list, function ($a, $b) {
        return $b['score'] - $a['score'];
    });
    return array_slice($list, 0, 3);
}

function tkt_mkt_probe_official_domains($companyName)
{
    $tokens = tkt_mkt_company_distinctive_tokens($companyName);
    if (empty($tokens)) {
        return array();
    }
    $slugJoined = implode('', array_slice($tokens, 0, 3));
    $firstToken = $tokens[0];
    $guesses = array();
    if (strlen($slugJoined) >= 4) {
        $guesses[] = $slugJoined . '.co.id';
        $guesses[] = $slugJoined . '.com';
    }
    if (strlen($firstToken) >= 4 && $firstToken !== $slugJoined) {
        $guesses[] = $firstToken . '.co.id';
    }
    $guesses = array_values(array_unique(array_slice($guesses, 0, 3)));

    $candidates = array();
    foreach ($guesses as $dom) {
        $url = 'https://' . $dom . '/';
        $res = tkt_mkt_fetch_public_http($url, 45000, 3);
        if (empty($res['ok']) || empty($res['body'])) {
            continue;
        }
        $title = '';
        if (preg_match('#<title[^>]*>([\s\S]*?)</title>#i', $res['body'], $tm)) {
            $title = tkt_mkt_clean_text(html_entity_decode($tm[1], ENT_QUOTES, 'UTF-8'), 120);
        }
        $sc = tkt_mkt_score_website_candidate($res['url'], $title, '', $companyName);
        if ($sc >= 35) {
            $candidates[] = array(
                'url'    => $res['url'],
                'title'  => $title !== '' ? $title : $dom,
                'score'  => $sc,
                'source' => 'domain_probe',
            );
            break;
        }
    }
    return $candidates;
}

function tkt_mkt_find_official_website($companyName, $config, $contextNotes = '', $allowDomainProbe = true)
{
    $cleanCompany = tkt_mkt_clean_text($companyName, 140);
    if ($cleanCompany === '') {
        return array('ok' => false, 'best_url' => '', 'candidates' => array(), 'provider' => 'none', 'note' => 'Nama perusahaan kosong.');
    }

    // 1. Cek apakah URL resmi non-berita sudah disebut dalam catatan/trigger
    if ($contextNotes !== '' && preg_match_all('#https?://[^\s\)\]]+#i', (string) $contextNotes, $noteUrls)) {
        $noteRows = array();
        foreach ($noteUrls[0] as $u) {
            $cleanU = rtrim($u, ".,;:\"')]}");
            $noteRows[] = array('url' => $cleanU, 'title' => $cleanCompany, 'snippet' => '');
        }
        $rankedNotes = tkt_mkt_rank_search_candidates($noteRows, $cleanCompany, 'notes_url');
        if (!empty($rankedNotes)) {
            $check = tkt_mkt_validate_public_url($rankedNotes[0]['url']);
            if (!empty($check['ok'])) {
                return array(
                    'ok'         => true,
                    'best_url'   => $rankedNotes[0]['url'],
                    'candidates' => $rankedNotes,
                    'provider'   => 'notes_url',
                    'note'       => 'URL terdeteksi otomatis dari catatan referensi.',
                );
            }
        }
    }

    $query = '"' . preg_replace('/["<>]/', '', $cleanCompany) . '" official website OR kontak';

    // 2. Tier 1: Tavily AI Search API (1.000 gratis/bln tanpa kartu kredit)
    if (!empty($config['tavily_api_key']) && function_exists('tkt_mkt_http_post_json')) {
        $tavRes = tkt_mkt_http_post_json(
            'https://api.tavily.com/search',
            array('Content-Type: application/json'),
            array(
                'api_key'      => trim((string) $config['tavily_api_key']),
                'query'        => $query,
                'search_depth' => 'basic',
                'max_results'  => 6,
            ),
            7
        );
        if (!empty($tavRes['ok']) && !empty($tavRes['data']['results']) && is_array($tavRes['data']['results'])) {
            $mapped = array();
            foreach ($tavRes['data']['results'] as $r) {
                $mapped[] = array(
                    'url'     => isset($r['url']) ? $r['url'] : '',
                    'title'   => isset($r['title']) ? $r['title'] : '',
                    'snippet' => isset($r['content']) ? $r['content'] : '',
                );
            }
            $ranked = tkt_mkt_rank_search_candidates($mapped, $cleanCompany, 'tavily');
            if (!empty($ranked)) {
                return array(
                    'ok'         => true,
                    'best_url'   => $ranked[0]['url'],
                    'candidates' => $ranked,
                    'provider'   => 'tavily',
                    'note'       => 'Website ditemukan otomatis via Tavily Search API.',
                );
            }
        }
    }

    // 3. Tier 2: Serper.dev Google SERP API (cadangan gratis tanpa kartu kredit)
    if (!empty($config['serper_api_key']) && function_exists('tkt_mkt_http_post_json')) {
        $serpRes = tkt_mkt_http_post_json(
            'https://google.serper.dev/search',
            array(
                'Content-Type: application/json',
                'X-API-KEY: ' . trim((string) $config['serper_api_key']),
            ),
            array(
                'q'   => $query,
                'gl'  => 'id',
                'hl'  => 'id',
                'num' => 6,
            ),
            7
        );
        if (!empty($serpRes['ok']) && !empty($serpRes['data']['organic']) && is_array($serpRes['data']['organic'])) {
            $ranked = tkt_mkt_rank_search_candidates($serpRes['data']['organic'], $cleanCompany, 'serper');
            if (!empty($ranked)) {
                return array(
                    'ok'         => true,
                    'best_url'   => $ranked[0]['url'],
                    'candidates' => $ranked,
                    'provider'   => 'serper',
                    'note'       => 'Website ditemukan otomatis via Serper Search API.',
                );
            }
        }
    }

    // 4. Tier 3: Zero-Key Domain Probing fallback (.co.id / .com)
    if ($allowDomainProbe) {
        $probed = tkt_mkt_probe_official_domains($cleanCompany);
        if (!empty($probed)) {
            return array(
                'ok'         => true,
                'best_url'   => $probed[0]['url'],
                'candidates' => $probed,
                'provider'   => 'domain_probe',
                'note'       => 'Website ditemukan lewat pencocokan domain publik.',
            );
        }
    }

    $hint = (empty($config['tavily_api_key']) && empty($config['serper_api_key']))
        ? 'Pasang Tavily Search API Key (gratis 1.000/bln di Pengaturan Integrasi) untuk pencarian website otomatis penuh, atau tempel URL website secara manual.'
        : 'Website resmi belum terdeteksi otomatis — gunakan tombol Cari di Google untuk verifikasi manual.';

    return array(
        'ok'         => false,
        'best_url'   => '',
        'candidates' => array(),
        'provider'   => 'none',
        'note'       => $hint,
    );
}

function tkt_mkt_analyze_company_account($config, $business, $input, $crawlResult)
{
    $companyName = isset($input['company_name']) ? $input['company_name'] : '';
    $industry = isset($input['industry']) ? $input['industry'] : '';
    $notes = isset($input['notes']) ? $input['notes'] : '';
    $websiteText = !empty($crawlResult['text_excerpt']) ? $crawlResult['text_excerpt'] : '';

    $heuristic = tkt_mkt_heuristic_company_icp($companyName, $industry, $websiteText . ' ' . $notes, !empty($crawlResult['ok']));

    // Bersihkan pola email/telepon dari teks sebelum dikirim ke LLM free-tier
    $scrubbedText = tkt_mkt_scrub_pii_patterns(tkt_mkt_utf8_substr($websiteText, 3200));
    $scrubbedNotes = tkt_mkt_scrub_pii_patterns($notes);

    $systemPrompt = "Anda adalah B2B Account Researcher & Solutions Strategist untuk {$business['company_name']} ({$business['industry_focus']}).\n"
        . "Layanan kami: {$business['services_summary']}.\n"
        . "Tugas: Analisa profil perusahaan calon klien B2B berdasarkan teks publik situsnya, identifikasi potensi kebutuhan infrastruktur IT yang relevan dengan Teknotama, dan susun strategi pendekatan yang singkat dan utuh.\n"
        . "Dilarang menyebut nominal harga Rupiah. Pastikan setiap kalimat selesai utuh (ringkasan 2-3 kalimat, penawaran pembuka 1 kalimat, strategi pendekatan 2-3 kalimat). Balas HANYA JSON valid dengan struktur:\n"
        . '{"icp_score":80,"company_summary":"...","it_infrastructure_signals":["..."],"pain_points":["..."],"decision_maker_roles":["..."],"recommended_entry_offer":"...","approach_strategy":"..."}';

    $userPrompt = "Analisa Akun B2B:\n"
        . "- Nama Perusahaan: {$companyName}\n"
        . "- Industri / Sektor: " . ($industry !== '' ? $industry : 'Umum / Terdeteksi dari website') . "\n"
        . "- Catatan Tambahan / Trigger: " . ($scrubbedNotes !== '' ? $scrubbedNotes : '-') . "\n"
        . "- Status Crawl Situs Publik: " . (!empty($crawlResult['ok']) ? 'Berhasil (' . $crawlResult['pages_checked'] . ' halaman)' : 'Tidak terbaca / hanya analisa profil') . "\n"
        . "- Konten Publik (PII scrubbed):\n{$scrubbedText}";

    $cloud = tkt_mkt_run_cloud_llm($config, $systemPrompt, $userPrompt);
    $usedEngine = 'local_research_engine';
    $usedModel = 'teknotama-icp-analyzer-v1';
    $parsed = null;

    if ($cloud !== null && preg_match('/\{[\s\S]*\}/', $cloud['text'], $m)) {
        $decoded = json_decode($m[0], true);
        if (is_array($decoded) && !empty($decoded['company_summary'])) {
            $parsed = $decoded;
            $usedEngine = $cloud['engine'];
            $usedModel = $cloud['model'];
        }
    }

    if ($parsed === null) {
        $metaSummary = !empty($crawlResult['meta_desc']) ? $crawlResult['meta_desc'] : (!empty($crawlResult['title']) ? $crawlResult['title'] : "Perusahaan di sektor {$industry}");
        $parsed = array(
            'icp_score'               => $heuristic['score'],
            'company_summary'         => "{$companyName} — {$metaSummary}. Memiliki potensi kecocokan {$heuristic['tier']} untuk solusi infrastruktur IT terstruktur.",
            'it_infrastructure_signals' => $heuristic['signals'],
            'pain_points'             => array(
                'Risiko downtime jaringan atau blind-spot Wi-Fi saat ekspansi tim/operasional',
                'Kebutuhan dokumentasi topologi, pelabelan port, & sertifikasi kabel standar enterprise (Fluke/OTDR)',
                'Keamanan akses antar cabang & pengawasan CCTV terintegrasi',
            ),
            'decision_maker_roles'    => array('IT Manager / Head of IT', 'General Affairs (GA) / Facility Manager', 'Procurement / Project Manager'),
            'recommended_entry_offer' => 'Free Site Survey & Audit Kelayakan Jaringan/Rack/CCTV tanpa komitmen biaya',
            'approach_strategy'       => "Kirim email pengantar B2B yang menyoroti eksekusi Zero-Downtime di luar jam operasional serta tawarkan Free Site Survey 30 menit di lokasi " . (!empty($crawlResult['locations'][0]) ? $crawlResult['locations'][0] : 'kantor klien') . '.',
        );
    }

    $scoreVal = isset($parsed['icp_score']) ? max(10, min(99, (int) $parsed['icp_score'])) : $heuristic['score'];
    $tierVal = $scoreVal >= 75 ? 'High Fit' : ($scoreVal >= 55 ? 'Medium Fit' : 'Low Fit');

    return array(
        'icp_score'                 => $scoreVal,
        'icp_tier'                  => $tierVal,
        'company_summary'           => tkt_mkt_clean_sentence(isset($parsed['company_summary']) ? $parsed['company_summary'] : '', 1200),
        'it_infrastructure_signals' => isset($parsed['it_infrastructure_signals']) && is_array($parsed['it_infrastructure_signals']) ? array_slice($parsed['it_infrastructure_signals'], 0, 5) : $heuristic['signals'],
        'pain_points'               => isset($parsed['pain_points']) && is_array($parsed['pain_points']) ? array_slice($parsed['pain_points'], 0, 4) : array(),
        'decision_maker_roles'      => isset($parsed['decision_maker_roles']) && is_array($parsed['decision_maker_roles']) ? array_slice($parsed['decision_maker_roles'], 0, 4) : array('IT Manager', 'GA Manager'),
        'recommended_entry_offer'   => tkt_mkt_clean_sentence(isset($parsed['recommended_entry_offer']) ? $parsed['recommended_entry_offer'] : 'Free Site Survey & Technical Audit', 400),
        'approach_strategy'         => tkt_mkt_clean_sentence(isset($parsed['approach_strategy']) ? $parsed['approach_strategy'] : '', 1200),
        'engine'                    => $usedEngine,
        'model'                     => $usedModel,
    );
}

function tkt_mkt_default_signal_keywords()
{
    return 'kantor baru,pindah kantor,gudang baru,pabrik baru,resmikan pabrik,kawasan industri,data center,fit-out,renovasi kantor,ekspansi cabang,tender jaringan,server,cctv,cikarang,karawang,bekasi,tangerang,jakarta';
}

function tkt_mkt_preset_b2b_feeds()
{
    $kw = tkt_mkt_default_signal_keywords();
    return array(
        array(
            'feed_id'      => 'RSS-PRESET-PABRIK',
            'label'        => 'Google News: Pabrik & Gudang Baru RI',
            'feed_url'     => 'https://news.google.com/rss/search?q=' . urlencode('("pabrik baru" OR "gudang baru" OR "resmikan pabrik" OR "kawasan industri") PT OR Tbk Indonesia') . '&hl=id&gl=ID&ceid=ID:id',
            'keywords'     => $kw,
            'last_scan_at' => '',
            'active'       => true,
        ),
        array(
            'feed_id'      => 'RSS-PRESET-KANTOR',
            'label'        => 'Google News: Kantor Baru & Data Center Jabodetabek',
            'feed_url'     => 'https://news.google.com/rss/search?q=' . urlencode('("pindah kantor" OR "kantor baru" OR "data center" OR "gedung baru") Jakarta OR Cikarang OR Karawang OR Tangerang') . '&hl=id&gl=ID&ceid=ID:id',
            'keywords'     => $kw,
            'last_scan_at' => '',
            'active'       => true,
        ),
        array(
            'feed_id'      => 'RSS-PRESET-ANTARA',
            'label'        => 'ANTARA News: Ekonomi & Bisnis',
            'feed_url'     => 'https://www.antaranews.com/rss/ekonomi-bisnis.xml',
            'keywords'     => $kw,
            'last_scan_at' => '',
            'active'       => true,
        ),
        array(
            'feed_id'      => 'RSS-PRESET-KONTAN',
            'label'        => 'KONTAN: Berita Industri & Pabrik',
            'feed_url'     => 'https://industri.kontan.co.id/rss',
            'keywords'     => $kw,
            'last_scan_at' => '',
            'active'       => true,
        ),
    );
}

function tkt_mkt_extract_company_from_signal($title, $summary)
{
    // Buang nama media di belakang tanda " - Kompas.com / Bisnis.com" agar tidak salah deteksi
    $cleanTitle = preg_replace('/\s+-\s+[^\-]{2,45}$/', '', (string) $title);
    $text = trim($cleanTitle . ' ' . (string) $summary);
    $stopWordsRegex = '\s+(?:sah|resmi|resmikan|jadi|siap|buka|bangun|pindah|ekspansi|investasi|target|targetkan|teken|gandeng|dorong|gelar|mulai|operasikan|kembangkan|luncurkan|perluas|perkuat|catat|raih|cetak|senilai|untuk|pada|yang|di|ke|dari|akan|telah|kini|berhasil|segera|gelontorkan|umumkan|siapkan|relokasi|terpilih|merger|berubah|suntik|raup)\b.*$';

    if (preg_match('/\b((?:PT|CV|UD)\s+[A-Z0-9][A-Za-z0-9&.\']*(?:\s+(?:[A-Z0-9][A-Za-z0-9&.\']*|Indonesia|Tbk|Persero)){0,4}(?:\s*\((?:Persero|Tbk)\)\.?)?)/', $text, $m)) {
        $cand = trim(preg_replace('/' . $stopWordsRegex . '/i', '', $m[1]));
        $cand = rtrim($cand, ".,;:- ");
        if (strlen($cand) >= 5) {
            return tkt_mkt_clean_text($cand, 90);
        }
    }
    if (preg_match('/\b([A-Z][A-Za-z0-9&]{2,25}(?:\s+[A-Z][A-Za-z0-9&]{2,20}){0,2}\s+Tbk)\b/', $text, $m)) {
        $cand = trim(preg_replace('/' . $stopWordsRegex . '/i', '', $m[1]));
        return tkt_mkt_clean_text(rtrim($cand, ".,;:- "), 90);
    }
    return '';
}

function tkt_mkt_parse_rss_xml($xmlString, $keywordsCsv, $sourceLabel)
{
    $xmlStr = trim((string) $xmlString);
    if ($xmlStr === '') {
        return array();
    }

    $prev = libxml_use_internal_errors(true);
    $opts = LIBXML_NOCDATA | (defined('LIBXML_NONET') ? LIBXML_NONET : 0);
    $doc = @simplexml_load_string($xmlStr, 'SimpleXMLElement', $opts);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    if ($doc === false) {
        return array();
    }

    $keywords = array();
    foreach (explode(',', (string) $keywordsCsv) as $kw) {
        $kw = strtolower(trim($kw));
        if ($kw !== '') {
            $keywords[] = $kw;
        }
    }

    $rawItems = array();
    // RSS 2.0 (<channel><item>)
    if (isset($doc->channel->item)) {
        foreach ($doc->channel->item as $it) {
            $rawItems[] = array(
                'title'   => (string) $it->title,
                'link'    => (string) $it->link,
                'pub'     => (string) $it->pubDate,
                'summary' => (string) $it->description,
            );
        }
    } elseif (isset($doc->entry)) {
        // Atom (<feed><entry> - format Google Alerts RSS!)
        foreach ($doc->entry as $entry) {
            $linkHref = '';
            if (isset($entry->link)) {
                foreach ($entry->link as $lk) {
                    $attrs = $lk->attributes();
                    if (isset($attrs['href'])) {
                        $linkHref = (string) $attrs['href'];
                        break;
                    }
                }
            }
            $rawItems[] = array(
                'title'   => (string) $entry->title,
                'link'    => $linkHref,
                'pub'     => !empty($entry->published) ? (string) $entry->published : (string) $entry->updated,
                'summary' => !empty($entry->content) ? (string) $entry->content : (string) $entry->summary,
            );
        }
    }

    $signals = array();
    foreach (array_slice($rawItems, 0, 25) as $item) {
        $cleanTitle = tkt_mkt_clean_text(html_entity_decode($item['title'], ENT_QUOTES, 'UTF-8'), 200);
        $cleanSummary = tkt_mkt_clean_text(html_entity_decode($item['summary'], ENT_QUOTES, 'UTF-8'), 360);
        $cleanLink = trim((string) $item['link']);

        // Unwrap Google Alerts redirect URL (?url=https://...)
        if (strpos($cleanLink, 'google.com/url?') !== false) {
            $qStr = parse_url($cleanLink, PHP_URL_QUERY);
            $qParams = array();
            parse_str((string) $qStr, $qParams);
            if (!empty($qParams['url'])) {
                $cleanLink = trim((string) $qParams['url']);
            }
        }
        if ($cleanLink !== '' && (!preg_match('#^https?://#i', $cleanLink) || !filter_var($cleanLink, FILTER_VALIDATE_URL))) {
            $cleanLink = '';
        }

        $haystack = strtolower($cleanTitle . ' ' . $cleanSummary);
        $matched = array();
        foreach ($keywords as $kw) {
            if (strpos($haystack, $kw) !== false) {
                $matched[] = $kw;
            }
        }

        $relevance = 40 + (count($matched) * 18);
        $detectedCompany = tkt_mkt_extract_company_from_signal($cleanTitle, $cleanSummary);
        if ($detectedCompany !== '') {
            $relevance += 12;
        }
        $relevance = min(99, $relevance);

        $signals[] = array(
            'signal_id'        => 'SIG-' . substr(md5($cleanTitle . '|' . $cleanLink), 0, 10),
            'title'            => $cleanTitle,
            'link'             => $cleanLink,
            'published_at'     => $item['pub'] !== '' ? date('Y-m-d', strtotime($item['pub']) ?: time()) : date('Y-m-d'),
            'summary'          => $cleanSummary,
            'source_label'     => tkt_mkt_clean_text($sourceLabel, 60),
            'matched_keywords' => array_slice($matched, 0, 5),
            'detected_company' => $detectedCompany,
            'relevance_score'  => $relevance,
            'status'           => 'New Signal',
        );
    }

    usort($signals, function ($a, $b) {
        return $b['relevance_score'] - $a['relevance_score'];
    });

    return $signals;
}

function tkt_mkt_compute_funnel_stats($leads, $outbound, $researchAccounts, $marketSignals, $trafficConfig)
{
    $statusCounts = array(
        'New Lead'              => 0,
        'Contacted'             => 0,
        'Meeting / Site Visit'  => 0,
        'Quotation'             => 0,
        'Won / Instalasi'       => 0,
        'Dokumentasi & Selesai' => 0,
        'Stuck / Lost'          => 0,
    );
    $sourceCounts = array('web_booking' => 0, 'research_ai' => 0, 'manual' => 0);
    $serviceCounts = array();

    foreach ($leads as $l) {
        $rawSt = isset($l['status']) ? $l['status'] : 'New Lead';
        $st = function_exists('tkt_mkt_normalize_status') ? tkt_mkt_normalize_status($rawSt) : $rawSt;
        if (isset($statusCounts[$st])) {
            $statusCounts[$st]++;
        }
        $src = isset($l['source']) ? $l['source'] : 'manual';
        if ($src === 'web_booking') {
            $sourceCounts['web_booking']++;
        } elseif ($src === 'research_ai' || $src === 'outbound') {
            $sourceCounts['research_ai']++;
        } else {
            $sourceCounts['manual']++;
        }
        $svc = isset($l['service_category']) && $l['service_category'] !== '' ? $l['service_category'] : 'Lainnya';
        if (!isset($serviceCounts[$svc])) {
            $serviceCounts[$svc] = 0;
        }
        $serviceCounts[$svc]++;
    }

    $outboundSent = 0;
    foreach ($outbound as $o) {
        if (isset($o['approval_status']) && $o['approval_status'] === 'Sent') {
            $outboundSent++;
        }
    }

    $totalLeads = count($leads);
    $wonDeals = $statusCounts['Won / Instalasi'] + $statusCounts['Dokumentasi & Selesai'];
    $quotationPlus = $statusCounts['Quotation'] + $wonDeals;
    $surveyPlus = $statusCounts['Meeting / Site Visit'] + $quotationPlus;
    $qualifiedLeads = $statusCounts['Contacted'] + $surveyPlus;

    $webVisits = isset($trafficConfig['web_visits']) ? max(0, (int) $trafficConfig['web_visits']) : 0;
    $boqUsers = isset($trafficConfig['boq_calculator_uses']) ? max(0, (int) $trafficConfig['boq_calculator_uses']) : 0;

    $rate = function ($num, $den) {
        if ($den <= 0) {
            return 0;
        }
        return round(($num / $den) * 100, 1);
    };

    return array(
        'traffic' => array(
            'web_visits'          => $webVisits,
            'boq_calculator_uses' => $boqUsers,
            'period_label'        => isset($trafficConfig['period_label']) ? (string) $trafficConfig['period_label'] : 'Bulan Berjalan',
        ),
        'stages' => array(
            array('key' => 'tofu_signals',   'zone' => 'TOFU', 'label' => 'Sinyal Pasar & Riset Perusahaan', 'count' => count($marketSignals) + count($researchAccounts)),
            array('key' => 'mofu_outbound',  'zone' => 'MOFU', 'label' => 'Prospek Outbound (Total / Terkirim)', 'count' => count($outbound), 'sub' => $outboundSent . ' terkirim'),
            array('key' => 'mofu_leads',     'zone' => 'MOFU', 'label' => 'Total Leads Masuk (Web + Riset + Manual)', 'count' => $totalLeads),
            array('key' => 'mofu_qualified', 'zone' => 'MOFU', 'label' => 'Terhubung / Qualified (Contacted+)', 'count' => $qualifiedLeads, 'rate_from_leads' => $rate($qualifiedLeads, $totalLeads)),
            array('key' => 'bofu_survey',    'zone' => 'BOFU', 'label' => 'Tahap Site Survey & Quotation', 'count' => $surveyPlus, 'rate_from_leads' => $rate($surveyPlus, $totalLeads)),
            array('key' => 'bofu_won',       'zone' => 'BOFU', 'label' => 'Proyek Closing (Won)', 'count' => $wonDeals, 'rate_from_leads' => $rate($wonDeals, $totalLeads)),
        ),
        'conversions' => array(
            'lead_to_qualified_pct' => $rate($qualifiedLeads, $totalLeads),
            'lead_to_survey_pct'    => $rate($surveyPlus, $totalLeads),
            'survey_to_quote_pct'   => $rate($quotationPlus, $surveyPlus),
            'lead_to_won_pct'       => $rate($wonDeals, $totalLeads),
            'web_to_lead_pct'       => $rate($sourceCounts['web_booking'], $webVisits),
        ),
        'source_counts'  => $sourceCounts,
        'status_counts'  => $statusCounts,
        'service_counts' => $serviceCounts,
    );
}

function tkt_mkt_ai_funnel_coach($config, $business, $funnelStats)
{
    $stagesSummary = array();
    foreach ($funnelStats['stages'] as $st) {
        $stagesSummary[] = $st['zone'] . ' - ' . $st['label'] . ': ' . $st['count'];
    }
    $conv = $funnelStats['conversions'];

    $systemPrompt = "Anda adalah B2B RevOps & Marketing Funnel Coach untuk {$business['company_name']}.\n"
        . "Berikan analisa singkat, objektif, dan actionable dalam Bahasa Indonesia (maksimal 220 kata) tanpa mengarang data baru dan tanpa menyebut harga Rupiah.";

    $userPrompt = "Analisa performa Marketing Funnel berikut:\n"
        . implode("\n", $stagesSummary) . "\n"
        . "Konversi: Lead->Qualified {$conv['lead_to_qualified_pct']}%, Lead->Survey {$conv['lead_to_survey_pct']}%, Lead->Won {$conv['lead_to_won_pct']}%\n"
        . "Sumber Lead: Web Booking={$funnelStats['source_counts']['web_booking']}, Riset/Outbound={$funnelStats['source_counts']['research_ai']}, Manual={$funnelStats['source_counts']['manual']}\n"
        . "Sebutkan: (1) Bottleneck utama saat ini, (2) 3 aksi prioritas minggu ini untuk meningkatkan konversi ke Site Survey.";

    $cloud = tkt_mkt_run_cloud_llm($config, $systemPrompt, $userPrompt);
    if ($cloud !== null && !empty($cloud['text'])) {
        return array('advice' => $cloud['text'], 'engine' => $cloud['engine'], 'model' => $cloud['model']);
    }

    $advice = "### Ringkasan Diagnosa Funnel\n"
        . "- **Tahap Aktif:** Lead->Qualified **{$conv['lead_to_qualified_pct']}%** | Lead->Site Survey **{$conv['lead_to_survey_pct']}%** | Closing **{$conv['lead_to_won_pct']}%**.\n"
        . "- **Rekomendasi Aksi Minggu Ini:**\n"
        . "  1. Pastikan setiap lead baru dari web (`Web Kontak`) mendapat respon teknis awal + tawaran *Free Site Survey* dalam < 1 jam.\n"
        . "  2. Tambah minimal 10 perusahaan target baru per minggu lewat **Riset & Prospek AI** (prioritaskan segmen *Fit-Out Interior*, *Gudang/Pabrik*, dan *Gedung Perkantoran* Jabodetabek).\n"
        . "  3. Gunakan **AI Case Study Generator** setelah setiap proyek selesai untuk memperkuat kepercayaan prospek di tahap *Quotation*.";

    return array('advice' => $advice, 'engine' => 'local_funnel_coach', 'model' => 'teknotama-funnel-v1');
}
