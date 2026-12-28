<?php
/**
 * Tekno AI Marketing - Core Bootstrap, Config Loader, Atomic JSON Storage & Alerting
 * Strictly compatible with PHP 7.2+ (ea-php72).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

error_reporting(0);
@ini_set('display_errors', '0');
if (function_exists('date_default_timezone_set')) {
    @date_default_timezone_set('Asia/Jakarta');
}

function tkt_mkt_is_https()
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    return false;
}

function tkt_mkt_is_local_dev()
{
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower(preg_replace('/:\d+$/', '', (string) $_SERVER['HTTP_HOST'])) : '';
    $remote = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $localHosts = array('localhost', '127.0.0.1', '[::1]');
    $localIps = array('127.0.0.1', '::1');
    return in_array($host, $localHosts, true) && in_array($remote, $localIps, true);
}

function tkt_mkt_send_security_headers($isJson)
{
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    if (tkt_mkt_is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    if ($isJson) {
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
        header('Content-Type: application/json; charset=UTF-8');
    } else {
        header("Content-Security-Policy: default-src 'self'; script-src 'self' https://www.googletagmanager.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https://www.googletagmanager.com; media-src 'self' blob:; connect-src 'self' https://www.google-analytics.com https://analytics.google.com https://region1.google-analytics.com https://stats.g.doubleclick.net; frame-src 'self' https://drive.google.com https://docs.google.com https://www.youtube-nocookie.com https://www.loom.com https://player.vimeo.com; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");
        header('Content-Type: text/html; charset=UTF-8');
    }
}

function tkt_mkt_ensure_deny_htaccess($dir, $mode = 0755)
{
    if (!is_dir($dir)) {
        @mkdir($dir, $mode, true);
    }
    if (is_dir($dir)) {
        $ht = rtrim($dir, '/\\') . '/.htaccess';
        $rules = "Options -Indexes -ExecCGI\n"
            . "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";
        $existing = is_file($ht) ? (string) @file_get_contents($ht) : '';
        if ($existing === '' || strpos($existing, '-ExecCGI') === false) {
            @file_put_contents($ht, $rules, LOCK_EX);
        }
    }
}

function tkt_mkt_is_public_ip($ip)
{
    $rawIp = trim((string) $ip);
    if ($rawIp === '' || strpos($rawIp, '%') !== false) {
        return false;
    }
    $bin = @inet_pton($rawIp);
    if ($bin === false) {
        return false;
    }

    if (strlen($bin) === 16) {
        // IPv4-mapped ::ffff:0:0/96 (termasuk format hex ::ffff:7f00:1 / ::ffff:a9fe:a9fe)
        if (substr($bin, 0, 12) === "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff") {
            $v4 = @inet_ntop(substr($bin, 12, 4));
            return $v4 !== false ? tkt_mkt_is_public_ip($v4) : false;
        }
        // IPv4-compatible ::/96 (loopback ::1, unspecified ::, atau IPv4 tersemat)
        if (substr($bin, 0, 12) === str_repeat("\x00", 12)) {
            $tail = substr($bin, 12, 4);
            if ($tail === "\x00\x00\x00\x00" || $tail === "\x00\x00\x00\x01") {
                return false;
            }
            $v4 = @inet_ntop($tail);
            return $v4 !== false ? tkt_mkt_is_public_ip($v4) : false;
        }
        // NAT64 well-known 64:ff9b::/96 & local 64:ff9b:1::/48
        if (substr($bin, 0, 12) === "\x00\x64\xff\x9b\x00\x00\x00\x00\x00\x00\x00\x00"
            || substr($bin, 0, 6) === "\x00\x64\xff\x9b\x00\x01") {
            $v4 = @inet_ntop(substr($bin, 12, 4));
            return $v4 !== false ? tkt_mkt_is_public_ip($v4) : false;
        }
        // Teredo (2001:0000::/32), 6to4 (2002::/16), Benchmark (2001:0002::/48), Orchid (2001:0010::/28), Docs (2001:db8::/32)
        $b0 = ord($bin[0]);
        $b1 = ord($bin[1]);
        $b2 = ord($bin[2]);
        $b3 = ord($bin[3]);
        if ($b0 === 0x20 && $b1 === 0x02) {
            return false;
        }
        if ($b0 === 0x20 && $b1 === 0x01 && $b2 === 0x00 && $b3 === 0x00) {
            return false;
        }
        if ($b0 === 0x20 && $b1 === 0x01 && $b2 === 0x0d && $b3 === 0xb8) {
            return false;
        }
        // ULA fc00::/7, Link-local fe80::/10, Site-local fec0::/10, Multicast ff00::/8
        if (($b0 & 0xfe) === 0xfc || $b0 === 0xff) {
            return false;
        }
        if ($b0 === 0xfe && (($b1 & 0xc0) === 0x80 || ($b1 & 0xc0) === 0xc0)) {
            return false;
        }
        return filter_var($rawIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    if (strlen($bin) === 4) {
        $b0 = ord($bin[0]);
        $b1 = ord($bin[1]);
        $b2 = ord($bin[2]);
        if ($b0 === 0 || $b0 === 10 || $b0 === 127 || $b0 >= 224) {
            return false;
        }
        if ($b0 === 100 && $b1 >= 64 && $b1 <= 127) { // CGNAT 100.64.0.0/10
            return false;
        }
        if ($b0 === 169 && $b1 === 254) { // Link-local & Cloud Metadata
            return false;
        }
        if ($b0 === 172 && $b1 >= 16 && $b1 <= 31) {
            return false;
        }
        if ($b0 === 192 && (($b1 === 0 && ($b2 === 0 || $b2 === 2)) || ($b1 === 88 && $b2 === 99) || $b1 === 168)) {
            return false;
        }
        if ($b0 === 198 && ($b1 === 18 || $b1 === 19 || ($b1 === 51 && $b2 === 100))) {
            return false;
        }
        if ($b0 === 203 && $b1 === 0 && $b2 === 113) {
            return false;
        }
        return filter_var($rawIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    return false;
}

function tkt_mkt_send_json($data, $statusCode)
{
    http_response_code((int) $statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function tkt_mkt_finish_http_request()
{
    if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }
    while (@ob_get_level() > 0) {
        @ob_end_flush();
    }
    @flush();
    if (function_exists('litespeed_finish_request')) {
        @litespeed_finish_request();
        return true;
    }
    if (function_exists('fastcgi_finish_request')) {
        @fastcgi_finish_request();
        return true;
    }
    return false;
}

function tkt_mkt_get_client_ip()
{
    return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}

function tkt_mkt_data_path($storeKey)
{
    $map = array(
        'users'             => 'users.json',
        'password_resets'   => 'password_resets.json',
        'leads'             => 'leads.json',
        'pricing'           => 'pricing.json',
        'outbound'          => 'outbound.json',
        'case_studies'      => 'case_studies.json',
        'logs'              => 'system_logs.json',
        'business'          => 'business_profile.json',
        'integrations'      => 'integrations.json',
        'outbound_quota'    => 'outbound_quota.json',
        'research_accounts' => 'research_accounts.json',
        'rss_feeds'         => 'rss_feeds.json',
        'market_signals'    => 'market_signals.json',
        'funnel_traffic'    => 'funnel_traffic.json',
        'trash'             => 'trash.json',
        'ignored_companies' => 'ignored_companies.json',
        'prospector_cache'  => 'prospector_cache.json',
        'search_quota'      => 'search_quota.json',
        'banners'           => 'banners.json',
    );
    if (!isset($map[$storeKey])) {
        return '';
    }
    $dir = dirname(__DIR__) . '/data';
    tkt_mkt_ensure_deny_htaccess($dir);
    return $dir . '/' . $map[$storeKey];
}

function tkt_mkt_lock_path($storeKey)
{
    $safe = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) $storeKey);
    $locksDir = dirname(__DIR__) . '/data/.locks';
    tkt_mkt_ensure_deny_htaccess($locksDir);
    return $locksDir . '/' . $safe . '.lock';
}

function tkt_mkt_atomic_write_file($file, $contents)
{
    $str = (string) $contents;
    $rand = function_exists('random_bytes') ? bin2hex(random_bytes(4)) : substr(md5(uniqid('', true)), 0, 8);
    $tmp = $file . '.tmp.' . getmypid() . '.' . $rand;
    $fp = @fopen($tmp, 'wb');
    if (!$fp) {
        return false;
    }
    $len = strlen($str);
    $written = fwrite($fp, $str);
    fflush($fp);
    fclose($fp);
    if ($written === false || $written !== $len) {
        @unlink($tmp);
        return false;
    }
    if (!@rename($tmp, $file)) {
        if (is_file($file)) {
            @unlink($file);
        }
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            return false;
        }
    }
    return true;
}

function tkt_mkt_read_json($storeKey, $default)
{
    $file = tkt_mkt_data_path($storeKey);
    if ($file === '') {
        return $default;
    }
    $lockFile = tkt_mkt_lock_path($storeKey);
    $lockFp = @fopen($lockFile, 'c+');
    if ($lockFp) {
        @flock($lockFp, LOCK_SH);
    }

    $result = $default;
    if (is_file($file) && is_readable($file)) {
        $raw = @file_get_contents($file);
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $result = $decoded;
            }
        }
    }

    if ($lockFp) {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
    }
    return $result;
}

function tkt_mkt_utf8_substr($val, $maxLen)
{
    $str = (string) $val;
    if ($maxLen <= 0) {
        return '';
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($str, 'UTF-8') > $maxLen) {
            return mb_substr($str, 0, $maxLen, 'UTF-8');
        }
        return $str;
    }
    return strlen($str) > $maxLen ? substr($str, 0, $maxLen) : $str;
}

function tkt_mkt_write_json($storeKey, $data)
{
    $file = tkt_mkt_data_path($storeKey);
    if ($file === '') {
        return false;
    }
    $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    $json = json_encode($data, $flags);
    if (!is_string($json) || $json === '') {
        return false;
    }

    $lockFile = tkt_mkt_lock_path($storeKey);
    $lockFp = @fopen($lockFile, 'c+');
    if (!$lockFp || !@flock($lockFp, LOCK_EX)) {
        if ($lockFp) {
            @fclose($lockFp);
        }
        return tkt_mkt_atomic_write_file($file, $json);
    }

    $ok = tkt_mkt_atomic_write_file($file, $json);
    @flock($lockFp, LOCK_UN);
    @fclose($lockFp);
    return $ok;
}

function tkt_mkt_mutate_json($storeKey, $default, $callback)
{
    $file = tkt_mkt_data_path($storeKey);
    if ($file === '' || !is_callable($callback)) {
        return false;
    }
    $lockFile = tkt_mkt_lock_path($storeKey);
    $lockFp = @fopen($lockFile, 'c+');
    if (!$lockFp || !@flock($lockFp, LOCK_EX)) {
        if ($lockFp) {
            @fclose($lockFp);
        }
        return false;
    }

    $current = $default;
    if (is_file($file) && is_readable($file)) {
        $raw = @file_get_contents($file);
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $current = $decoded;
            }
        }
    }

    $outcome = call_user_func($callback, $current);
    $shouldWrite = is_array($outcome) && array_key_exists('data', $outcome) && (!isset($outcome['write']) || !empty($outcome['write']));
    $ok = true;
    if ($shouldWrite) {
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        $json = json_encode($outcome['data'], $flags);
        if (!is_string($json) || $json === '') {
            $ok = false;
        } else {
            $ok = tkt_mkt_atomic_write_file($file, $json);
        }
    }

    @flock($lockFp, LOCK_UN);
    @fclose($lockFp);

    if (!$ok) {
        return false;
    }
    return (is_array($outcome) && array_key_exists('result', $outcome)) ? $outcome['result'] : true;
}

function tkt_mkt_clean_text($val, $maxLen)
{
    $raw = (string) $val;
    $raw = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $raw);
    $clean = trim(strip_tags($raw));
    $clean = preg_replace("/[ \t]+/", ' ', $clean);
    if ($maxLen > 0) {
        $clean = tkt_mkt_utf8_substr($clean, $maxLen);
    }
    return $clean;
}

function tkt_mkt_clean_multiline($val, $maxLen)
{
    $raw = (string) $val;
    $raw = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $raw);
    $clean = trim(strip_tags($raw));
    $clean = str_replace(array("\r\n", "\r"), "\n", $clean);
    if ($maxLen > 0) {
        $clean = tkt_mkt_utf8_substr($clean, $maxLen);
    }
    return $clean;
}

function tkt_mkt_default_business_profile()
{
    return array(
        'company_name'       => 'PT Teknotama Prakarsa Mulia',
        'brand_short'        => 'Teknotama IT Solution',
        'domain'             => 'https://teknotama.com/',
        'industry_focus'     => 'B2B IT System Integrator & Enterprise Infrastructure Contractor',
        'office_address'     => 'Infiniti Office, Belleza BSA Lt. 1 Unit 106, Jl. Letjen Soepeno, Jakarta Selatan 12210',
        'official_email'     => 'admin@teknotama.com',
        'official_phone'     => '+62-21 58905002',
        'official_whatsapp'  => '6285167694457',
        'services_summary'   => 'Instalasi Kabel LAN Cat6/Cat6A + Uji Fluke, Fusion Splicing Fiber Optic + OTDR, Perapihan Rack & Data Center ANSI/TIA-942, Next-Gen Firewall (Fortinet/Cisco/MikroTik), Enterprise Wi-Fi Heatmap, IP CCTV & Door Access Control, Managed IT NOC 24/7',
        'value_proposition'  => 'Eksekusi Zero-Downtime, Standar ANSI/TIA-568 & TIA-942, Garansi Uji Sertifikasi Fluke/OTDR, Free Site Survey Jabodetabek & Kawasan Industri',
        'ai_tone'            => 'Profesional B2B, solutif, akurat secara teknis namun tetap mudah dipahami manajemen/pengambil keputusan non-IT, tanpa mengarang angka harga jika belum disurvei.',
    );
}

function tkt_mkt_get_business_profile()
{
    $defaults = tkt_mkt_default_business_profile();
    $saved = tkt_mkt_read_json('business', array());
    if (!is_array($saved) || empty($saved)) {
        return $defaults;
    }
    return array_merge($defaults, $saved);
}

function tkt_mkt_load_config()
{
    $defaults = array(
        'groq_api_key'         => getenv('TEKNOTAMA_GROQ_KEY') ?: '',
        'gemini_api_key'       => getenv('TEKNOTAMA_GEMINI_KEY') ?: '',
        'openrouter_api_key'   => getenv('TEKNOTAMA_OPENROUTER_KEY') ?: '',
        'tavily_api_key'       => getenv('TEKNOTAMA_TAVILY_KEY') ?: '',
        'serper_api_key'       => getenv('TEKNOTAMA_SERPER_KEY') ?: '',
        'email_from'           => 'noreply@teknotama.com',
        'email_reply_to'       => 'admin@teknotama.com',
        'alert_email_to'       => 'admin@teknotama.com',
        'whatsapp_number'        => '6285167694457',
        'cms_admin_key'          => getenv('TEKNOTAMA_CMS_KEY') ?: '',
        'marketing_recovery_key' => getenv('TEKNOTAMA_MKT_RECOVERY_KEY') ?: '',
        'cron_secret'            => getenv('TEKNOTAMA_CRON_SECRET') ?: '',
        'setup_secret_key'     => '',
        'bootstrap_admin_user' => 'admin',
        'bootstrap_admin_hash' => '',
        'telegram_bot_token'   => '',
        'telegram_chat_id'     => '',
        'gas_webhook_url'      => '',
        'gas_shared_secret'    => '',
        'gdrive_folder_url'    => '',
        'gsheet_url'                 => '',
        'outbound_daily_limit'       => 25,
        'parent_secrets_found'       => false,
        'gsc_site_url'               => 'https://teknotama.com/',
        'ga4_main_property_id'       => '565390864',
        'ga4_override_teknogame'     => '',
        'ga4_override_teknotools'    => '',
        'ga4_override_teknoresearch' => '',
        'ga4_override_teknotaxai'    => '',
        'google_sa_json'             => '',
        'analytics_mysql_dsn'        => '',
        'analytics_mysql_user'       => '',
        'analytics_mysql_pass'       => '',
        'google_oauth_client_id'     => '',
        'google_oauth_client_secret' => '',
        'google_oauth_refresh_token' => '',
        'google_oauth_account_email' => '',
        'google_oauth_published'     => '',
    );

    // 1. Baca teknotama_secrets.php milik server utama (di /public_html/ atau 1 level di atasnya)
    if (!defined('TEKNOTAMA_API_INTERNAL')) {
        define('TEKNOTAMA_API_INTERNAL', true);
    }
    $parentCandidates = array(
        dirname(__DIR__) . '/teknotama_secrets.php',
        dirname(dirname(__DIR__)) . '/teknotama_secrets.php',
    );
    foreach ($parentCandidates as $secretPath) {
        if (is_file($secretPath) && is_readable($secretPath)) {
            $loaded = include $secretPath;
            if (is_array($loaded)) {
                $defaults['parent_secrets_found'] = true;
                $mapKeys = array(
                    'groq_api_key'       => 'groq_api_key',
                    'gemini_api_key'     => 'gemini_api_key',
                    'openrouter_api_key' => 'openrouter_api_key',
                    'tavily_api_key'     => 'tavily_api_key',
                    'serper_api_key'     => 'serper_api_key',
                    'booking_email_to'   => 'alert_email_to',
                    'booking_email_from' => 'email_from',
                    'whatsapp_number'        => 'whatsapp_number',
                    'cms_admin_key'          => 'cms_admin_key',
                    'marketing_recovery_key' => 'marketing_recovery_key',
                    'cron_secret'            => 'cron_secret',
                );
                foreach ($mapKeys as $srcKey => $dstKey) {
                    if (!empty($loaded[$srcKey])) {
                        $defaults[$dstKey] = $loaded[$srcKey];
                    }
                }
                if (!empty($loaded['booking_email_to'])) {
                    $defaults['email_reply_to'] = $loaded['booking_email_to'];
                }
                break;
            }
        }
    }

    // 2. Override dari config/portal_config.php lokal bila ada
    $localConfig = dirname(__DIR__) . '/config/portal_config.php';
    if (is_file($localConfig) && is_readable($localConfig)) {
        $loadedLocal = include $localConfig;
        if (is_array($loadedLocal)) {
            foreach ($loadedLocal as $k => $v) {
                if ($v !== '' && $v !== null) {
                    $defaults[$k] = $v;
                }
            }
        }
    }

    // 3. Pengaturan integrasi yang disimpan via UI (di data/integrations.json, secret terenkripsi AES-256-GCM)
    $savedIntegrations = tkt_mkt_read_json('integrations', array());
    if (is_array($savedIntegrations)) {
        $plainUiKeys = array(
            'telegram_chat_id',
            'gas_webhook_url',
            'gdrive_folder_url',
            'gsheet_url',
            'outbound_daily_limit',
            'email_reply_to',
            'alert_email_to',
            'gsc_site_url',
            'ga4_main_property_id',
            'ga4_override_teknogame',
            'ga4_override_teknotools',
            'ga4_override_teknoresearch',
            'ga4_override_teknotaxai',
            'analytics_mysql_dsn',
            'analytics_mysql_user',
            'google_oauth_client_id',
            'google_oauth_account_email',
            'google_oauth_published',
        );
        foreach ($plainUiKeys as $k) {
            if (isset($savedIntegrations[$k]) && $savedIntegrations[$k] !== '') {
                $defaults[$k] = $savedIntegrations[$k];
            }
        }
        $secretUiKeys = array(
            'telegram_bot_token',
            'gas_shared_secret',
            'tavily_api_key',
            'serper_api_key',
            'cron_secret',
            'google_sa_json',
            'analytics_mysql_pass',
            'google_oauth_client_secret',
            'google_oauth_refresh_token',
        );
        foreach ($secretUiKeys as $sk) {
            if (!empty($savedIntegrations[$sk . '_enc'])) {
                $dec = tkt_mkt_decrypt_secret($savedIntegrations[$sk . '_enc'], $defaults);
                if ($dec !== '') {
                    $defaults[$sk] = $dec;
                    continue;
                }
            }
            if (isset($savedIntegrations[$sk]) && $savedIntegrations[$sk] !== '') {
                $defaults[$sk] = $savedIntegrations[$sk];
            }
        }
    }

    $limit = (int) $defaults['outbound_daily_limit'];
    if ($limit < 1) {
        $limit = 1;
    }
    if ($limit > 200) {
        $limit = 200;
    }
    $defaults['outbound_daily_limit'] = $limit;

    return $defaults;
}

function tkt_mkt_rate_limit_file($bucket, $keyOverride = null)
{
    $rateDir = dirname(__DIR__) . '/data/ratelimit';
    tkt_mkt_ensure_deny_htaccess($rateDir);
    $safeBucket = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) $bucket);
    $keyBase = ($keyOverride !== null && $keyOverride !== '') ? (string) $keyOverride : tkt_mkt_get_client_ip();
    $ipHash = hash('sha256', $keyBase . '|' . $safeBucket);
    return array('dir' => $rateDir, 'file' => $rateDir . '/' . $ipHash . '.json');
}

function tkt_mkt_rate_limit_op($bucket, $maxRequests, $windowSeconds, $recordHit, $keyOverride = null)
{
    $paths = tkt_mkt_rate_limit_file($bucket, $keyOverride);
    $rateDir = $paths['dir'];
    $file = $paths['file'];
    $now = time();

    // Probabilistic garbage collection untuk mencegah penumpukan inode
    if (mt_rand(1, 50) === 1 && is_dir($rateDir)) {
        $oldFiles = @glob($rateDir . '/*.json');
        if (is_array($oldFiles)) {
            $cleaned = 0;
            foreach ($oldFiles as $of) {
                if (@filemtime($of) !== false && ($now - @filemtime($of)) > 3600) {
                    @unlink($of);
                    $cleaned++;
                    if ($cleaned >= 40) {
                        break;
                    }
                }
            }
        }
    }

    $fp = @fopen($file, 'c+');
    if (!$fp || !@flock($fp, LOCK_EX)) {
        if ($fp) {
            @fclose($fp);
        }
        return true;
    }

    $entries = array();
    $raw = stream_get_contents($fp);
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $ts) {
                if (is_int($ts) && ($now - $ts) < $windowSeconds) {
                    $entries[] = $ts;
                }
            }
        }
    }

    $allowed = (count($entries) < $maxRequests);
    if ($allowed && $recordHit) {
        $entries[] = $now;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($entries));
        fflush($fp);
    } elseif (!$recordHit && count($entries) > 0) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($entries));
        fflush($fp);
    }

    @flock($fp, LOCK_UN);
    @fclose($fp);
    return $allowed;
}

function tkt_mkt_check_rate_limit($bucket, $maxRequests, $windowSeconds, $keyOverride = null)
{
    return tkt_mkt_rate_limit_op($bucket, $maxRequests, $windowSeconds, true, $keyOverride);
}

function tkt_mkt_rate_limit_allowed($bucket, $maxRequests, $windowSeconds, $keyOverride = null)
{
    return tkt_mkt_rate_limit_op($bucket, $maxRequests, $windowSeconds, false, $keyOverride);
}

function tkt_mkt_record_rate_limit_hit($bucket, $windowSeconds, $keyOverride = null)
{
    return tkt_mkt_rate_limit_op($bucket, PHP_INT_MAX, $windowSeconds, true, $keyOverride);
}

function tkt_mkt_clear_rate_limit($bucket, $keyOverride = null)
{
    $paths = tkt_mkt_rate_limit_file($bucket, $keyOverride);
    if (is_file($paths['file'])) {
        @unlink($paths['file']);
    }
}

function tkt_mkt_log($module, $level, $message, $actor, $config)
{
    $rand = function_exists('random_bytes') ? bin2hex(random_bytes(2)) : substr(md5(uniqid('', true)), 0, 4);
    $entry = array(
        'log_id'     => 'LOG-' . date('YmdHis') . '-' . $rand,
        'created_at' => date('Y-m-d H:i:s'),
        'module'     => tkt_mkt_clean_text($module, 40),
        'level'      => strtoupper(tkt_mkt_clean_text($level, 12)),
        'message'    => tkt_mkt_clean_text($message, 400),
        'actor'      => tkt_mkt_clean_text($actor !== '' ? $actor : 'system', 60),
        'ip'         => tkt_mkt_get_client_ip(),
    );

    tkt_mkt_mutate_json('logs', array(), function ($logs) use ($entry) {
        if (!is_array($logs)) {
            $logs = array();
        }
        array_unshift($logs, $entry);
        if (count($logs) > 500) {
            $logs = array_slice($logs, 0, 500);
        }
        return array('data' => $logs, 'write' => true, 'result' => true);
    });

    if (($entry['level'] === 'ERROR' || $entry['level'] === 'SECURITY') && is_array($config) && function_exists('tkt_mkt_dispatch_error_alert')) {
        tkt_mkt_dispatch_error_alert($config, $entry);
    }
}

function tkt_mkt_new_id($prefix)
{
    $rand = function_exists('random_bytes') ? strtoupper(bin2hex(random_bytes(3))) : strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 6));
    return $prefix . '-' . date('Ymd') . '-' . substr($rand, 0, 5);
}

function tkt_mkt_csv_safe_cell($value)
{
    $str = str_replace(array("\r\n", "\r", "\n"), ' ', (string) $value);
    $trimmed = ltrim($str, ' ');
    if ($str !== '' && ($str[0] === "\t" || ($trimmed !== '' && in_array($trimmed[0], array('=', '+', '-', '@'), true)))) {
        return "'" . $str;
    }
    return $str;
}

function tkt_mkt_app_cipher_key_v1($config)
{
    $seed = '';
    if (!empty($config['cms_admin_key'])) {
        $seed = (string) $config['cms_admin_key'];
    } elseif (!empty($config['setup_secret_key'])) {
        $seed = (string) $config['setup_secret_key'];
    } else {
        $keyFile = dirname(__DIR__) . '/data/.app_key';
        if (is_file($keyFile) && is_readable($keyFile)) {
            $seed = trim((string) @file_get_contents($keyFile));
        }
    }
    return hash('sha256', 'tkt_mkt_v7_cipher|' . $seed, true);
}

function tkt_mkt_app_cipher_key_v2()
{
    $dataDir = dirname(__DIR__) . '/data';
    tkt_mkt_ensure_deny_htaccess($dataDir);
    $keyFile = $dataDir . '/.app_key';
    $lockFile = tkt_mkt_lock_path('app_key');
    $lockFp = @fopen($lockFile, 'c+');
    if ($lockFp) {
        @flock($lockFp, LOCK_EX);
    }

    $seed = '';
    if (is_file($keyFile) && is_readable($keyFile)) {
        $seed = trim((string) @file_get_contents($keyFile));
    }
    if ($seed === '') {
        $seed = bin2hex(random_bytes(32));
        tkt_mkt_atomic_write_file($keyFile, $seed);
        @chmod($keyFile, 0600);
    }

    if ($lockFp) {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
    }
    return hash('sha256', 'tkt_mkt_v81_cipher|' . $seed, true);
}

function tkt_mkt_encrypt_secret($plaintext, $config)
{
    $plain = (string) $plaintext;
    if ($plain === '' || !function_exists('openssl_encrypt')) {
        return '';
    }
    $key = tkt_mkt_app_cipher_key_v2();
    $iv = random_bytes(12);
    $tag = '';
    $cipher = @openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false || $tag === '') {
        return '';
    }
    return 'v2:' . base64_encode($iv . $tag . $cipher);
}

function tkt_mkt_decrypt_secret($encoded, $config)
{
    $raw = trim((string) $encoded);
    if ($raw === '' || !function_exists('openssl_decrypt')) {
        return '';
    }
    $isV2 = (strpos($raw, 'v2:') === 0);
    $isV1 = (strpos($raw, 'v1:') === 0);
    if (!$isV2 && !$isV1) {
        return '';
    }
    $bin = base64_decode(substr($raw, 3), true);
    if (!is_string($bin) || strlen($bin) <= 28) {
        return '';
    }
    $iv = substr($bin, 0, 12);
    $tag = substr($bin, 12, 16);
    $cipher = substr($bin, 28);
    $key = $isV2 ? tkt_mkt_app_cipher_key_v2() : tkt_mkt_app_cipher_key_v1($config);
    $plain = @openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return is_string($plain) ? $plain : '';
}
