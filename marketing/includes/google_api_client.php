<?php
/**
 * Tekno AI Marketing v9.0 - Pure-PHP Google Search Console & GA4 Data API Client
 * Zero Composer dependencies: RS256 JWT via openssl_sign().
 * Strict Anti-SSRF: ALL endpoints are hardcoded official *.googleapis.com hosts.
 * Strictly compatible with PHP 7.2+ (ea-php72) and PHP 8.3.37 (ea-php83).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

function tkt_mkt_base64url_encode($data)
{
    return rtrim(strtr(base64_encode((string) $data), '+/', '-_'), '=');
}

function tkt_mkt_google_parse_service_account($jsonString)
{
    $raw = trim((string) $jsonString);
    if ($raw === '') {
        return array('ok' => false, 'error' => 'File JSON Service Account kosong.');
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return array('ok' => false, 'error' => 'Format JSON Service Account tidak valid.');
    }
    if (empty($data['type']) || $data['type'] !== 'service_account') {
        return array('ok' => false, 'error' => 'Field "type" wajib bernilai "service_account".');
    }
    $email = isset($data['client_email']) ? trim((string) $data['client_email']) : '';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/\.iam\.gserviceaccount\.com$/i', $email)) {
        return array('ok' => false, 'error' => 'Field "client_email" harus alamat Service Account (*.iam.gserviceaccount.com).');
    }
    $pk = isset($data['private_key']) ? (string) $data['private_key'] : '';
    if ($pk === '' || strpos($pk, 'PRIVATE KEY') === false) {
        return array('ok' => false, 'error' => 'Field "private_key" RSA PEM tidak ditemukan.');
    }
    if (function_exists('openssl_pkey_get_private')) {
        $res = @openssl_pkey_get_private($pk);
        if ($res === false) {
            return array('ok' => false, 'error' => 'Private key RSA di dalam JSON tidak dapat dibaca oleh OpenSSL.');
        }
    }
    return array(
        'ok'           => true,
        'client_email' => $email,
        'private_key'  => $pk,
        'project_id'   => isset($data['project_id']) ? (string) $data['project_id'] : '',
    );
}

function tkt_mkt_google_build_jwt($saArray, $scopes)
{
    if (!function_exists('openssl_sign')) {
        return array('ok' => false, 'error' => 'Ekstensi OpenSSL PHP tidak aktif.');
    }
    $now = time();
    $header = array('alg' => 'RS256', 'typ' => 'JWT');
    $claim = array(
        'iss'   => (string) $saArray['client_email'],
        'scope' => is_array($scopes) ? implode(' ', $scopes) : (string) $scopes,
        'aud'   => 'https://oauth2.googleapis.com/token',
        'iat'   => $now,
        'exp'   => $now + 3600,
    );
    $segments = tkt_mkt_base64url_encode(json_encode($header)) . '.' . tkt_mkt_base64url_encode(json_encode($claim));
    $signature = '';
    $signed = @openssl_sign($segments, $signature, (string) $saArray['private_key'], OPENSSL_ALGO_SHA256);
    if (!$signed || $signature === '') {
        return array('ok' => false, 'error' => 'Gagal menandatangani JWT RS256 dengan private key.');
    }
    return array('ok' => true, 'jwt' => $segments . '.' . tkt_mkt_base64url_encode($signature));
}

function tkt_mkt_google_http_post_json($hardcodedUrl, $body, $headers = array(), $timeout = 18)
{
    // Strict allowlist host check (defense-in-depth anti-SSRF)
    $allowedExactHosts = array(
        'oauth2.googleapis.com',
        'www.googleapis.com',
        'searchconsole.googleapis.com',
        'analyticsdata.googleapis.com',
    );
    $parsed = @parse_url($hardcodedUrl);
    $scheme = isset($parsed['scheme']) ? strtolower((string) $parsed['scheme']) : '';
    $host = isset($parsed['host']) ? strtolower((string) $parsed['host']) : '';
    if ($scheme !== 'https' || !in_array($host, $allowedExactHosts, true)) {
        return array('ok' => false, 'status' => 0, 'error' => 'Host Google API tidak diizinkan.');
    }
    if (!function_exists('curl_init')) {
        return array('ok' => false, 'status' => 0, 'error' => 'Ekstensi cURL PHP tidak aktif.');
    }

    $ch = curl_init($hardcodedUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, (int) $timeout);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
    }
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $resp = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        return array('ok' => false, 'status' => 0, 'error' => 'Koneksi ke Google API gagal: ' . $curlErr);
    }
    $decoded = json_decode((string) $resp, true);
    if ($httpCode < 200 || $httpCode >= 300) {
        $apiMsg = '';
        if (is_array($decoded)) {
            if (isset($decoded['error']['message'])) {
                $apiMsg = (string) $decoded['error']['message'];
            } elseif (isset($decoded['error_description'])) {
                $apiMsg = (string) $decoded['error_description'];
            } elseif (isset($decoded['error']) && is_string($decoded['error'])) {
                $apiMsg = $decoded['error'];
            }
        }
        return array(
            'ok'     => false,
            'status' => $httpCode,
            'error'  => 'Google API HTTP ' . $httpCode . ($apiMsg !== '' ? ': ' . $apiMsg : ''),
            'data'   => is_array($decoded) ? $decoded : null,
        );
    }
    return array('ok' => true, 'status' => $httpCode, 'data' => is_array($decoded) ? $decoded : array());
}

function tkt_mkt_google_http_get_json($hardcodedUrl, $headers = array(), $timeout = 12)
{
    $allowedExactHosts = array(
        'oauth2.googleapis.com',
        'www.googleapis.com',
        'searchconsole.googleapis.com',
        'analyticsdata.googleapis.com',
    );
    $parsed = @parse_url($hardcodedUrl);
    $scheme = isset($parsed['scheme']) ? strtolower((string) $parsed['scheme']) : '';
    $host = isset($parsed['host']) ? strtolower((string) $parsed['host']) : '';
    if ($scheme !== 'https' || !in_array($host, $allowedExactHosts, true)) {
        return array('ok' => false, 'status' => 0, 'error' => 'Host Google API tidak diizinkan.');
    }
    if (!function_exists('curl_init')) {
        return array('ok' => false, 'status' => 0, 'error' => 'Ekstensi cURL PHP tidak aktif.');
    }

    $ch = curl_init($hardcodedUrl);
    curl_setopt($ch, CURLOPT_HTTPGET, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, (int) $timeout);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
    }
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $resp = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        return array('ok' => false, 'status' => 0, 'error' => 'Koneksi ke Google API gagal: ' . $curlErr);
    }
    $decoded = json_decode((string) $resp, true);
    if ($httpCode < 200 || $httpCode >= 300) {
        return array(
            'ok'     => false,
            'status' => $httpCode,
            'error'  => 'Google API HTTP ' . $httpCode,
            'data'   => is_array($decoded) ? $decoded : null,
        );
    }
    return array('ok' => true, 'status' => $httpCode, 'data' => is_array($decoded) ? $decoded : array());
}

function tkt_mkt_google_active_auth_mode($config)
{
    $cid = isset($config['google_oauth_client_id']) ? trim((string) $config['google_oauth_client_id']) : '';
    $csec = isset($config['google_oauth_client_secret']) ? trim((string) $config['google_oauth_client_secret']) : '';
    $rtok = isset($config['google_oauth_refresh_token']) ? trim((string) $config['google_oauth_refresh_token']) : '';
    if ($cid !== '' && $csec !== '' && $rtok !== '') {
        return 'oauth';
    }
    $sa = isset($config['google_sa_json']) ? trim((string) $config['google_sa_json']) : '';
    if ($sa !== '') {
        return 'service_account';
    }
    return 'none';
}

function tkt_mkt_google_has_credentials($config)
{
    return tkt_mkt_google_active_auth_mode($config) !== 'none';
}

function tkt_mkt_google_oauth_redirect_uri()
{
    $httpHost = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : '';
    if ($httpHost !== '' && preg_match('/^(127\.0\.0\.1|localhost)(:\d{2,5})?$/i', $httpHost)) {
        return 'http://' . $httpHost . '/marketing/api.php?action=google_oauth_callback';
    }
    return 'https://teknotama.com/marketing/api.php?action=google_oauth_callback';
}

function tkt_mkt_google_oauth_build_auth_url($config, $state, $redirectUri = '')
{
    $cid = isset($config['google_oauth_client_id']) ? trim((string) $config['google_oauth_client_id']) : '';
    if ($cid === '') {
        return array('ok' => false, 'error' => 'OAuth 2.0 Client ID belum disimpan.');
    }
    $redir = $redirectUri !== '' ? $redirectUri : tkt_mkt_google_oauth_redirect_uri();
    $scopes = array(
        'https://www.googleapis.com/auth/webmasters.readonly',
        'https://www.googleapis.com/auth/analytics.readonly',
        'https://www.googleapis.com/auth/userinfo.email',
    );
    $params = array(
        'client_id'              => $cid,
        'redirect_uri'           => $redir,
        'response_type'          => 'code',
        'scope'                  => implode(' ', $scopes),
        'access_type'            => 'offline',
        'prompt'                 => 'consent',
        'include_granted_scopes' => 'true',
        'state'                  => (string) $state,
    );
    return array(
        'ok'           => true,
        'auth_url'     => 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params),
        'redirect_uri' => $redir,
    );
}

function tkt_mkt_google_oauth_exchange_code($config, $code, $redirectUri)
{
    $cid = isset($config['google_oauth_client_id']) ? trim((string) $config['google_oauth_client_id']) : '';
    $csec = isset($config['google_oauth_client_secret']) ? trim((string) $config['google_oauth_client_secret']) : '';
    if ($cid === '' || $csec === '') {
        return array('ok' => false, 'error' => 'OAuth 2.0 Client ID / Secret belum lengkap.');
    }
    $postBody = http_build_query(array(
        'code'          => (string) $code,
        'client_id'     => $cid,
        'client_secret' => $csec,
        'redirect_uri'  => (string) $redirectUri,
        'grant_type'    => 'authorization_code',
    ));
    $res = tkt_mkt_google_http_post_json(
        'https://oauth2.googleapis.com/token',
        $postBody,
        array('Content-Type: application/x-www-form-urlencoded'),
        15
    );
    if (empty($res['ok']) || empty($res['data']['access_token'])) {
        return array('ok' => false, 'error' => isset($res['error']) ? $res['error'] : 'Gagal menukar kode OAuth2 dengan token Google.');
    }
    $accessToken = (string) $res['data']['access_token'];
    $refreshToken = isset($res['data']['refresh_token']) ? trim((string) $res['data']['refresh_token']) : '';
    $email = '';
    $uInfo = tkt_mkt_google_http_get_json(
        'https://www.googleapis.com/oauth2/v2/userinfo',
        array('Authorization: Bearer ' . $accessToken),
        10
    );
    if (!empty($uInfo['ok']) && !empty($uInfo['data']['email']) && filter_var($uInfo['data']['email'], FILTER_VALIDATE_EMAIL)) {
        $email = (string) $uInfo['data']['email'];
    }
    return array(
        'ok'            => true,
        'access_token'  => $accessToken,
        'refresh_token' => $refreshToken,
        'expires_in'    => isset($res['data']['expires_in']) ? (int) $res['data']['expires_in'] : 3500,
        'email'         => $email,
    );
}

function tkt_mkt_google_get_oauth_access_token($config)
{
    $cid = isset($config['google_oauth_client_id']) ? trim((string) $config['google_oauth_client_id']) : '';
    $csec = isset($config['google_oauth_client_secret']) ? trim((string) $config['google_oauth_client_secret']) : '';
    $rtok = isset($config['google_oauth_refresh_token']) ? trim((string) $config['google_oauth_refresh_token']) : '';
    if ($cid === '' || $csec === '' || $rtok === '') {
        return array('ok' => false, 'error' => 'Kredensial OAuth2 Read-Only belum lengkap.');
    }

    $cacheKey = hash('sha256', 'oauth|' . $cid . '|' . substr(hash('sha256', $rtok), 0, 16));
    $cacheFile = dirname(__DIR__) . '/data/google_oauth_cache.json';
    if (is_file($cacheFile) && is_readable($cacheFile)) {
        $raw = @file_get_contents($cacheFile);
        $cached = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($cached)
            && isset($cached['key'], $cached['exp'], $cached['token_enc'])
            && $cached['key'] === $cacheKey
            && (int) $cached['exp'] > (time() + 120)) {
            $tok = tkt_mkt_decrypt_secret((string) $cached['token_enc'], $config);
            if ($tok !== '') {
                return array('ok' => true, 'token' => $tok, 'cached' => true, 'auth_mode' => 'oauth');
            }
        }
    }

    $postBody = http_build_query(array(
        'client_id'     => $cid,
        'client_secret' => $csec,
        'refresh_token' => $rtok,
        'grant_type'    => 'refresh_token',
    ));
    $res = tkt_mkt_google_http_post_json(
        'https://oauth2.googleapis.com/token',
        $postBody,
        array('Content-Type: application/x-www-form-urlencoded'),
        15
    );
    if (empty($res['ok']) || empty($res['data']['access_token'])) {
        $errTxt = isset($res['error']) ? (string) $res['error'] : 'Gagal memperbarui token OAuth2 Google.';
        if (stripos($errTxt, 'invalid_grant') !== false) {
            $errTxt = 'Token OAuth2 Google kedaluwarsa atau dicabut (invalid_grant). Klik "Hubungkan Akun Google (OAuth2)" untuk login ulang.';
        }
        return array('ok' => false, 'error' => $errTxt);
    }

    $accessToken = (string) $res['data']['access_token'];
    $ttl = isset($res['data']['expires_in']) ? max(300, min(3600, (int) $res['data']['expires_in'])) : 3500;
    tkt_mkt_ensure_deny_htaccess(dirname($cacheFile));
    tkt_mkt_atomic_write_file($cacheFile, json_encode(array(
        'key'       => $cacheKey,
        'exp'       => time() + $ttl,
        'token_enc' => tkt_mkt_encrypt_secret($accessToken, $config),
    )));
    return array('ok' => true, 'token' => $accessToken, 'cached' => false, 'auth_mode' => 'oauth');
}

function tkt_mkt_google_get_active_token($config)
{
    $mode = tkt_mkt_google_active_auth_mode($config);
    if ($mode === 'oauth') {
        $r = tkt_mkt_google_get_oauth_access_token($config);
        if (!empty($r['ok'])) {
            $r['auth_mode'] = 'oauth';
            $r['account_email'] = isset($config['google_oauth_account_email']) ? (string) $config['google_oauth_account_email'] : '';
        }
        return $r;
    }
    if ($mode === 'service_account') {
        $sa = tkt_mkt_google_parse_service_account((string) $config['google_sa_json']);
        if (empty($sa['ok'])) {
            return $sa;
        }
        $r = tkt_mkt_google_get_access_token($config, $sa);
        if (!empty($r['ok'])) {
            $r['auth_mode'] = 'service_account';
            $r['account_email'] = $sa['client_email'];
        }
        return $r;
    }
    return array('ok' => false, 'error' => 'Belum ada kredensial Google (OAuth2 Read-Only maupun Service Account) yang dikonfigurasi.');
}

function tkt_mkt_google_get_access_token($config, $saArray)
{
    $scopes = array(
        'https://www.googleapis.com/auth/webmasters.readonly',
        'https://www.googleapis.com/auth/analytics.readonly',
    );
    $cacheKey = hash('sha256', (string) $saArray['client_email'] . '|' . implode(' ', $scopes));
    $cacheFile = dirname(__DIR__) . '/data/google_oauth_cache.json';

    if (is_file($cacheFile) && is_readable($cacheFile)) {
        $raw = @file_get_contents($cacheFile);
        $cached = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($cached)
            && isset($cached['key'], $cached['exp'], $cached['token_enc'])
            && $cached['key'] === $cacheKey
            && (int) $cached['exp'] > (time() + 120)) {
            $tok = tkt_mkt_decrypt_secret((string) $cached['token_enc'], $config);
            if ($tok !== '') {
                return array('ok' => true, 'token' => $tok, 'cached' => true);
            }
        }
    }

    $jwtRes = tkt_mkt_google_build_jwt($saArray, $scopes);
    if (empty($jwtRes['ok'])) {
        return $jwtRes;
    }

    $postBody = http_build_query(array(
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion'  => $jwtRes['jwt'],
    ));
    $res = tkt_mkt_google_http_post_json(
        'https://oauth2.googleapis.com/token',
        $postBody,
        array('Content-Type: application/x-www-form-urlencoded'),
        15
    );
    if (empty($res['ok']) || empty($res['data']['access_token'])) {
        return array('ok' => false, 'error' => isset($res['error']) ? $res['error'] : 'Gagal memperoleh OAuth2 access token Google.');
    }
    $accessToken = (string) $res['data']['access_token'];
    $ttl = isset($res['data']['expires_in']) ? max(300, min(3600, (int) $res['data']['expires_in'])) : 3500;
    tkt_mkt_ensure_deny_htaccess(dirname($cacheFile));
    tkt_mkt_atomic_write_file($cacheFile, json_encode(array(
        'key'       => $cacheKey,
        'exp'       => time() + $ttl,
        'token_enc' => tkt_mkt_encrypt_secret($accessToken, $config),
    )));
    return array('ok' => true, 'token' => $accessToken, 'cached' => false);
}

function tkt_mkt_google_validate_gsc_site_url($siteUrl)
{
    $u = trim((string) $siteUrl);
    if ($u === '') {
        return 'https://teknotama.com/';
    }
    if ($u === 'https://teknotama.com/' || $u === 'sc-domain:teknotama.com') {
        return $u;
    }
    if (preg_match('#^https://teknotama\.com/(?:[a-z0-9\-]+/)?$#i', $u)) {
        return rtrim($u, '/') . '/';
    }
    return '';
}

function tkt_mkt_google_fetch_gsc($token, $siteUrl, $startDate, $endDate)
{
    $validSite = tkt_mkt_google_validate_gsc_site_url($siteUrl);
    if ($validSite === '') {
        return array('ok' => false, 'error' => 'GSC Site URL hanya boleh mengarah ke teknotama.com.');
    }
    $endpoint = 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode($validSite) . '/searchAnalytics/query';
    $headers = array(
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    );

    // 1. Date + Page rollup -> daily_overview per property
    $resPages = tkt_mkt_google_http_post_json($endpoint, json_encode(array(
        'startDate'  => $startDate,
        'endDate'    => $endDate,
        'dimensions' => array('date', 'page'),
        'rowLimit'   => 5000,
    )), $headers, 20);
    if (empty($resPages['ok'])) {
        return $resPages;
    }

    $ovAgg = array();
    $rowsP = isset($resPages['data']['rows']) && is_array($resPages['data']['rows']) ? $resPages['data']['rows'] : array();
    foreach ($rowsP as $row) {
        if (!isset($row['keys'][0], $row['keys'][1])) {
            continue;
        }
        $date = (string) $row['keys'][0];
        $pageUrl = (string) $row['keys'][1];
        $pid = tkt_mkt_map_path_to_property($pageUrl);
        if ($pid === '') {
            continue;
        }
        $key = $pid . '|' . $date;
        if (!isset($ovAgg[$key])) {
            $ovAgg[$key] = array(
                'property_id'  => $pid,
                'metric_date'  => $date,
                'impressions'  => 0,
                'clicks'       => 0,
                'pos_weighted' => 0.0,
            );
        }
        $imp = (int) (isset($row['impressions']) ? $row['impressions'] : 0);
        $clk = (int) (isset($row['clicks']) ? $row['clicks'] : 0);
        $pos = (float) (isset($row['position']) ? $row['position'] : 0);
        $ovAgg[$key]['impressions'] += $imp;
        $ovAgg[$key]['clicks'] += $clk;
        $ovAgg[$key]['pos_weighted'] += ($pos * $imp);
    }
    $overviewRows = array();
    foreach ($ovAgg as $item) {
        $item['avg_position'] = $item['impressions'] > 0 ? ($item['pos_weighted'] / $item['impressions']) : 0.0;
        $overviewRows[] = $item;
    }

    // 2. Date + Page + Query -> keyword matrix
    $resKw = tkt_mkt_google_http_post_json($endpoint, json_encode(array(
        'startDate'  => $startDate,
        'endDate'    => $endDate,
        'dimensions' => array('date', 'page', 'query'),
        'rowLimit'   => 5000,
    )), $headers, 25);
    $queryRows = array();
    if (!empty($resKw['ok']) && isset($resKw['data']['rows']) && is_array($resKw['data']['rows'])) {
        foreach ($resKw['data']['rows'] as $row) {
            if (!isset($row['keys'][0], $row['keys'][1], $row['keys'][2])) {
                continue;
            }
            $pid = tkt_mkt_map_path_to_property((string) $row['keys'][1]);
            if ($pid === '') {
                continue;
            }
            $queryRows[] = array(
                'property_id'  => $pid,
                'metric_date'  => (string) $row['keys'][0],
                'page_path'    => tkt_mkt_normalize_url_path_key((string) $row['keys'][1]),
                'query_text'   => tkt_mkt_clean_text((string) $row['keys'][2], 180),
                'impressions'  => (int) (isset($row['impressions']) ? $row['impressions'] : 0),
                'clicks'       => (int) (isset($row['clicks']) ? $row['clicks'] : 0),
                'avg_position' => (float) (isset($row['position']) ? $row['position'] : 0),
            );
        }
    }

    return array(
        'ok'            => true,
        'overview_rows' => $overviewRows,
        'query_rows'    => $queryRows,
    );
}

function tkt_mkt_google_fetch_ga4($token, $ga4PropertyId, $startDate, $endDate, $forcedScope = '', $skipScopes = array())
{
    $propId = preg_replace('/[^0-9]/', '', (string) $ga4PropertyId);
    if (!preg_match('/^\d{5,15}$/', $propId)) {
        return array('ok' => false, 'error' => 'GA4 Property ID harus berupa angka 5–15 digit.');
    }
    $endpoint = 'https://analyticsdata.googleapis.com/v1beta/properties/' . $propId . ':runReport';
    $headers = array(
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    );
    // Wajib filter hostName == teknotama.com untuk membuang trafik staging lokal (/Work/pakBram/...)
    $hostFilter = array(
        'filter' => array(
            'fieldName'    => 'hostName',
            'stringFilter' => array(
                'matchType' => 'EXACT',
                'value'     => 'teknotama.com',
            ),
        ),
    );

    $resPages = tkt_mkt_google_http_post_json($endpoint, json_encode(array(
        'dateRanges'      => array(array('startDate' => $startDate, 'endDate' => $endDate)),
        'dimensions'      => array(array('name' => 'date'), array('name' => 'pagePath')),
        'metrics'         => array(
            array('name' => 'activeUsers'),
            array('name' => 'newUsers'),
            array('name' => 'sessions'),
            array('name' => 'engagedSessions'),
            array('name' => 'userEngagementDuration'),
            array('name' => 'screenPageViews'),
        ),
        'dimensionFilter' => $hostFilter,
        'limit'           => 10000,
    )), $headers, 25);

    if (empty($resPages['ok'])) {
        return $resPages;
    }

    $ovAgg = array();
    $dimRows = array();
    $rowsP = isset($resPages['data']['rows']) && is_array($resPages['data']['rows']) ? $resPages['data']['rows'] : array();
    foreach ($rowsP as $row) {
        if (!isset($row['dimensionValues'][0]['value'], $row['dimensionValues'][1]['value'])) {
            continue;
        }
        $rawDate = (string) $row['dimensionValues'][0]['value'];
        if (strlen($rawDate) === 8) {
            $date = substr($rawDate, 0, 4) . '-' . substr($rawDate, 4, 2) . '-' . substr($rawDate, 6, 2);
        } else {
            continue;
        }
        $pagePath = tkt_mkt_normalize_url_path_key((string) $row['dimensionValues'][1]['value']);
        $pid = ($forcedScope !== '') ? $forcedScope : tkt_mkt_map_path_to_property($pagePath);
        if ($pid === '' || in_array($pid, $skipScopes, true)) {
            continue;
        }
        $mv = isset($row['metricValues']) ? $row['metricValues'] : array();
        $actU = isset($mv[0]['value']) ? (int) $mv[0]['value'] : 0;
        $newU = isset($mv[1]['value']) ? (int) $mv[1]['value'] : 0;
        $sess = isset($mv[2]['value']) ? (int) $mv[2]['value'] : 0;
        $engS = isset($mv[3]['value']) ? (int) $mv[3]['value'] : 0;
        $durTotal = isset($mv[4]['value']) ? (float) $mv[4]['value'] : 0.0;
        $pvs = isset($mv[5]['value']) ? (int) $mv[5]['value'] : 0;

        $ovKey = $pid . '|' . $date;
        if (!isset($ovAgg[$ovKey])) {
            $ovAgg[$ovKey] = array(
                'property_id'      => $pid,
                'metric_date'      => $date,
                'active_users'     => 0,
                'new_users'        => 0,
                'sessions'         => 0,
                'engaged_sessions' => 0,
                'dur_total'        => 0.0,
                'pageviews'        => 0,
            );
        }
        $ovAgg[$ovKey]['active_users'] += $actU;
        $ovAgg[$ovKey]['new_users'] += $newU;
        $ovAgg[$ovKey]['sessions'] += $sess;
        $ovAgg[$ovKey]['engaged_sessions'] += $engS;
        $ovAgg[$ovKey]['dur_total'] += $durTotal;
        $ovAgg[$ovKey]['pageviews'] += $pvs;

        $dimRows[] = array(
            'property_id'      => $pid,
            'metric_date'      => $date,
            'dim_type'         => 'page_path',
            'dim_key'          => $pagePath,
            'active_users'     => $actU,
            'sessions'         => $sess,
            'engaged_sessions' => $engS,
            'pageviews'        => $pvs,
            'event_count'      => 0,
        );
    }

    $overviewRows = array();
    foreach ($ovAgg as $it) {
        $it['avg_duration_sec'] = $it['sessions'] > 0 ? ($it['dur_total'] / $it['sessions']) : 0.0;
        $overviewRows[] = $it;
    }

    // Secondary dimensions: channel, source_medium, device, city
    $secondarySpecs = array(
        'channel'       => 'sessionDefaultChannelGroup',
        'source_medium' => 'sessionSourceMedium',
        'device'        => 'deviceCategory',
        'city'          => 'city',
    );
    foreach ($secondarySpecs as $dimType => $gaDimName) {
        $dims = array(array('name' => 'date'), array('name' => $gaDimName));
        if ($forcedScope === '') {
            $dims[] = array('name' => 'pagePath');
        }
        $resD = tkt_mkt_google_http_post_json($endpoint, json_encode(array(
            'dateRanges'      => array(array('startDate' => $startDate, 'endDate' => $endDate)),
            'dimensions'      => $dims,
            'metrics'         => array(
                array('name' => 'activeUsers'),
                array('name' => 'sessions'),
                array('name' => 'engagedSessions'),
                array('name' => 'screenPageViews'),
            ),
            'dimensionFilter' => $hostFilter,
            'limit'           => 5000,
        )), $headers, 15);
        if (empty($resD['ok']) || empty($resD['data']['rows'])) {
            continue;
        }
        $dAgg = array();
        foreach ($resD['data']['rows'] as $row) {
            $rawDate = isset($row['dimensionValues'][0]['value']) ? (string) $row['dimensionValues'][0]['value'] : '';
            if (strlen($rawDate) !== 8) {
                continue;
            }
            $date = substr($rawDate, 0, 4) . '-' . substr($rawDate, 4, 2) . '-' . substr($rawDate, 6, 2);
            $dVal = isset($row['dimensionValues'][1]['value']) ? trim((string) $row['dimensionValues'][1]['value']) : '(not set)';
            if ($dVal === '') {
                $dVal = '(not set)';
            }
            if ($forcedScope !== '') {
                $pid = $forcedScope;
            } else {
                $pp = isset($row['dimensionValues'][2]['value']) ? (string) $row['dimensionValues'][2]['value'] : '/';
                $pid = tkt_mkt_map_path_to_property($pp);
            }
            if ($pid === '' || in_array($pid, $skipScopes, true)) {
                continue;
            }
            $ak = $pid . '|' . $date . '|' . $dVal;
            $mv = isset($row['metricValues']) ? $row['metricValues'] : array();
            if (!isset($dAgg[$ak])) {
                $dAgg[$ak] = array(
                    'property_id'      => $pid,
                    'metric_date'      => $date,
                    'dim_type'         => $dimType,
                    'dim_key'          => substr($dVal, 0, 180),
                    'active_users'     => 0,
                    'sessions'         => 0,
                    'engaged_sessions' => 0,
                    'pageviews'        => 0,
                    'event_count'      => 0,
                );
            }
            $dAgg[$ak]['active_users'] += isset($mv[0]['value']) ? (int) $mv[0]['value'] : 0;
            $dAgg[$ak]['sessions'] += isset($mv[1]['value']) ? (int) $mv[1]['value'] : 0;
            $dAgg[$ak]['engaged_sessions'] += isset($mv[2]['value']) ? (int) $mv[2]['value'] : 0;
            $dAgg[$ak]['pageviews'] += isset($mv[3]['value']) ? (int) $mv[3]['value'] : 0;
        }
        foreach ($dAgg as $item) {
            $dimRows[] = $item;
        }
    }

    return array(
        'ok'            => true,
        'overview_rows' => $overviewRows,
        'dim_rows'      => $dimRows,
    );
}

function tkt_mkt_google_run_sync($config, $pdo, $days = 28, $triggeredBy = 'auto')
{
    if (!($pdo instanceof PDO)) {
        return array('ok' => false, 'configured' => false, 'error' => 'Database PDO SQLite3 tidak tersedia di server.');
    }
    if (!tkt_mkt_google_has_credentials($config)) {
        return array(
            'ok'         => true,
            'configured' => false,
            'message'    => 'Kredensial Google (OAuth2 Read-Only / Service Account) belum dikonfigurasi. Data First-Party tetap aktif; hubungkan akun Google di Pengaturan Admin IT untuk menarik data GSC & GA4 otomatis.',
        );
    }

    $tokRes = tkt_mkt_google_get_active_token($config);
    if (empty($tokRes['ok'])) {
        tkt_mkt_analytics_log_sync($pdo, 'oauth', 'all', '', '', 0, 'error', $tokRes['error'], 0);
        return array('ok' => false, 'configured' => true, 'error' => $tokRes['error']);
    }
    $token = $tokRes['token'];

    $daysClamped = max(7, min(90, (int) $days));
    $endDate = date('Y-m-d', strtotime('-1 day'));
    $startDate = date('Y-m-d', strtotime($endDate . ' -' . ($daysClamped - 1) . ' days'));
    $gscSite = !empty($config['gsc_site_url']) ? (string) $config['gsc_site_url'] : 'https://teknotama.com/';
    $ga4Main = !empty($config['ga4_main_property_id']) ? preg_replace('/[^0-9]/', '', (string) $config['ga4_main_property_id']) : '565390864';

    $summary = array();

    // 1. Sync GSC
    $t0 = microtime(true);
    $gscRes = tkt_mkt_google_fetch_gsc($token, $gscSite, $startDate, $endDate);
    $durGsc = (int) round((microtime(true) - $t0) * 1000);
    if (!empty($gscRes['ok'])) {
        $nOv = tkt_mkt_analytics_upsert_gsc_overview($pdo, $gscRes['overview_rows']);
        $nKw = tkt_mkt_analytics_upsert_gsc_queries($pdo, $gscRes['query_rows']);
        tkt_mkt_analytics_log_sync($pdo, 'gsc', 'all', $startDate, $endDate, $nOv + $nKw, 'ok', "GSC synced ({$nOv} rollup, {$nKw} keyword rows)", $durGsc);
        $summary['gsc'] = array('ok' => true, 'rows' => $nOv + $nKw);
    } else {
        tkt_mkt_analytics_log_sync($pdo, 'gsc', 'all', $startDate, $endDate, 0, 'error', $gscRes['error'], $durGsc);
        $summary['gsc'] = array('ok' => false, 'error' => $gscRes['error']);
    }

    // 2. Check dedicated GA4 overrides (avoid double-counting scopes handled by their own property)
    $overrides = array(
        'teknogame'     => !empty($config['ga4_override_teknogame']) ? preg_replace('/[^0-9]/', '', (string) $config['ga4_override_teknogame']) : '',
        'teknotools'    => !empty($config['ga4_override_teknotools']) ? preg_replace('/[^0-9]/', '', (string) $config['ga4_override_teknotools']) : '',
        'teknoresearch' => !empty($config['ga4_override_teknoresearch']) ? preg_replace('/[^0-9]/', '', (string) $config['ga4_override_teknoresearch']) : '',
        'teknotaxai'    => !empty($config['ga4_override_teknotaxai']) ? preg_replace('/[^0-9]/', '', (string) $config['ga4_override_teknotaxai']) : '',
    );
    $skipInMain = array();
    foreach ($overrides as $scopeKey => $ovPropId) {
        if ($ovPropId !== '' && $ovPropId !== $ga4Main) {
            $tO = microtime(true);
            $rO = tkt_mkt_google_fetch_ga4($token, $ovPropId, $startDate, $endDate, $scopeKey, array());
            $durO = (int) round((microtime(true) - $tO) * 1000);
            if (!empty($rO['ok'])) {
                $cntO = tkt_mkt_analytics_upsert_ga4($pdo, $rO['overview_rows'], $rO['dim_rows']);
                tkt_mkt_analytics_log_sync($pdo, 'ga4', $scopeKey, $startDate, $endDate, $cntO, 'ok', "GA4 override {$ovPropId} synced", $durO);
                $summary['ga4_' . $scopeKey] = array('ok' => true, 'rows' => $cntO);
                $skipInMain[] = $scopeKey;
            } else {
                tkt_mkt_analytics_log_sync($pdo, 'ga4', $scopeKey, $startDate, $endDate, 0, 'partial', $rO['error'], $durO);
                $summary['ga4_' . $scopeKey] = array('ok' => false, 'error' => $rO['error']);
            }
        }
    }

    // 3. Sync Main GA4 (565390864 Tekno Main, excluding scopes successfully pulled via dedicated override)
    if ($ga4Main !== '') {
        $tM = microtime(true);
        $rM = tkt_mkt_google_fetch_ga4($token, $ga4Main, $startDate, $endDate, '', $skipInMain);
        $durM = (int) round((microtime(true) - $tM) * 1000);
        if (!empty($rM['ok'])) {
            $cntM = tkt_mkt_analytics_upsert_ga4($pdo, $rM['overview_rows'], $rM['dim_rows']);
            tkt_mkt_analytics_log_sync($pdo, 'ga4', 'tekno_main', $startDate, $endDate, $cntM, 'ok', "GA4 Tekno Main {$ga4Main} synced", $durM);
            $summary['ga4_main'] = array('ok' => true, 'rows' => $cntM);
        } else {
            tkt_mkt_analytics_log_sync($pdo, 'ga4', 'tekno_main', $startDate, $endDate, 0, 'error', $rM['error'], $durM);
            $summary['ga4_main'] = array('ok' => false, 'error' => $rM['error']);
        }
    }

    tkt_mkt_fp_drain_root_queue($pdo);
    tkt_mkt_log('analytics', 'INFO', 'Sinkronisasi analitik GSC/GA4 selesai oleh ' . $triggeredBy, $triggeredBy, $config);

    return array(
        'ok'         => true,
        'configured' => true,
        'window'     => array('start' => $startDate, 'end' => $endDate),
        'summary'    => $summary,
    );
}

function tkt_mkt_google_test_connection($config)
{
    if (!tkt_mkt_google_has_credentials($config)) {
        return array('ok' => false, 'error' => 'Hubungkan Akun Google (OAuth2 Read-Only) atau simpan JSON Service Account terlebih dahulu.');
    }
    $tokRes = tkt_mkt_google_get_active_token($config);
    if (empty($tokRes['ok'])) {
        return $tokRes;
    }
    $token = $tokRes['token'];
    $gscSite = !empty($config['gsc_site_url']) ? (string) $config['gsc_site_url'] : 'https://teknotama.com/';
    $ga4Main = !empty($config['ga4_main_property_id']) ? preg_replace('/[^0-9]/', '', (string) $config['ga4_main_property_id']) : '565390864';
    $ovTools = !empty($config['ga4_override_teknotools']) ? preg_replace('/[^0-9]/', '', (string) $config['ga4_override_teknotools']) : '';
    $checks = array(
        'auth_mode'             => isset($tokRes['auth_mode']) ? $tokRes['auth_mode'] : 'none',
        'account_email'         => isset($tokRes['account_email']) ? $tokRes['account_email'] : '',
        'service_account_email' => (isset($tokRes['auth_mode']) && $tokRes['auth_mode'] === 'service_account' && isset($tokRes['account_email'])) ? $tokRes['account_email'] : '',
    );

    $yday = date('Y-m-d', strtotime('-2 days'));
    $gscChk = tkt_mkt_google_http_post_json(
        'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode($gscSite) . '/searchAnalytics/query',
        json_encode(array('startDate' => $yday, 'endDate' => $yday, 'dimensions' => array('date'), 'rowLimit' => 1)),
        array('Authorization: Bearer ' . $token, 'Content-Type: application/json'),
        12
    );
    $checks['gsc'] = !empty($gscChk['ok']) ? array('ok' => true, 'site' => $gscSite) : array('ok' => false, 'error' => $gscChk['error']);

    if ($ga4Main !== '') {
        $gaChk = tkt_mkt_google_http_post_json(
            'https://analyticsdata.googleapis.com/v1beta/properties/' . $ga4Main . ':runReport',
            json_encode(array(
                'dateRanges' => array(array('startDate' => '7daysAgo', 'endDate' => 'today')),
                'metrics'    => array(array('name' => 'activeUsers')),
                'limit'      => 1,
            )),
            array('Authorization: Bearer ' . $token, 'Content-Type: application/json'),
            12
        );
        $checks['ga4_main'] = !empty($gaChk['ok']) ? array('ok' => true, 'property_id' => $ga4Main) : array('ok' => false, 'error' => $gaChk['error']);
    }

    if ($ovTools !== '' && $ovTools !== $ga4Main) {
        $gaToolsChk = tkt_mkt_google_http_post_json(
            'https://analyticsdata.googleapis.com/v1beta/properties/' . $ovTools . ':runReport',
            json_encode(array(
                'dateRanges' => array(array('startDate' => '7daysAgo', 'endDate' => 'today')),
                'metrics'    => array(array('name' => 'activeUsers')),
                'limit'      => 1,
            )),
            array('Authorization: Bearer ' . $token, 'Content-Type: application/json'),
            12
        );
        $checks['ga4_override_teknotools'] = !empty($gaToolsChk['ok']) ? array('ok' => true, 'property_id' => $ovTools) : array('ok' => false, 'error' => $gaToolsChk['error']);
    }

    return array('ok' => true, 'checks' => $checks);
}

/**
 * Non-blocking analytics background sync with its own lock file (analytics_sync.lock),
 * completely isolated from auto_cron.lock (Outbox / Reminder 08:30 / RSS 07:00).
 */
function tkt_mkt_maybe_run_analytics_sync($config, $triggeredBy = 'auto_sync', $cooldownSeconds = 14400)
{
    if (!tkt_mkt_google_has_credentials($config)) {
        return array('ok' => true, 'ran' => false, 'reason' => 'not_configured');
    }
    $lockFile = tkt_mkt_lock_path('analytics_sync');
    $stateFile = dirname(__DIR__) . '/data/analytics_sync_state.json';
    $fp = @fopen($lockFile, 'c+');
    if (!$fp || !@flock($fp, LOCK_EX | LOCK_NB)) {
        if ($fp) {
            @fclose($fp);
        }
        return array('ok' => true, 'ran' => false, 'reason' => 'locked');
    }
    try {
        $state = array('last_run_ts' => 0);
        if (is_file($stateFile)) {
            $dec = json_decode((string) @file_get_contents($stateFile), true);
            if (is_array($dec)) {
                $state = array_merge($state, $dec);
            }
        }
        $now = time();
        if (($now - (int) $state['last_run_ts']) < $cooldownSeconds) {
            return array('ok' => true, 'ran' => false, 'reason' => 'cooldown');
        }
        $pdo = tkt_mkt_analytics_pdo($config);
        $res = tkt_mkt_google_run_sync($config, $pdo, 28, $triggeredBy);
        $state['last_run_ts'] = time();
        $state['last_run_at'] = date('Y-m-d H:i:s');
        $state['last_ok'] = !empty($res['ok']);
        tkt_mkt_atomic_write_file($stateFile, json_encode($state));
        return array('ok' => true, 'ran' => true, 'result' => $res);
    } finally {
        @flock($fp, LOCK_UN);
        @fclose($fp);
    }
}
