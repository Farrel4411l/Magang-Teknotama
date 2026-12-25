<?php
/**
 * Tekno AI Marketing - Session Hardening, BCRYPT Auth, CSRF & Safe First-Run Setup
 * Strictly compatible with PHP 7.2+ (ea-php72).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

function tkt_mkt_send_session_cookie_header($isHttps)
{
    if (headers_sent()) {
        return;
    }
    $cookie = session_name() . '=' . rawurlencode(session_id())
        . '; path=/marketing/'
        . '; HttpOnly'
        . ($isHttps ? '; Secure' : '')
        . '; SameSite=Strict';
    header('Set-Cookie: ' . $cookie, false);
}

function tkt_mkt_session_lifetime()
{
    return 28800; // 8 jam idle sliding session lifetime
}

function tkt_mkt_session_absolute_lifetime()
{
    return 57600; // 16 jam batas maksimum sesi absolut
}

function tkt_mkt_start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $ttl = tkt_mkt_session_lifetime();
    $absTtl = tkt_mkt_session_absolute_lifetime();
    $isHttps = tkt_mkt_is_https();
    session_name('TKT_MKT_SESS');
    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');
    @ini_set('session.gc_maxlifetime', (string) $ttl);
    @ini_set('session.gc_probability', '1');
    @ini_set('session.gc_divisor', '50');

    $sessDir = dirname(__DIR__) . '/data/sessions';
    if (function_exists('tkt_mkt_ensure_deny_htaccess')) {
        tkt_mkt_ensure_deny_htaccess($sessDir, 0700);
    } elseif (!is_dir($sessDir)) {
        @mkdir($sessDir, 0700, true);
    }
    if (is_dir($sessDir) && is_writable($sessDir)) {
        @session_save_path($sessDir);
    }

    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params(array(
            'lifetime' => 0,
            'path'     => '/marketing/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Strict',
        ));
        session_start();
    } else {
        session_set_cookie_params(0, '/marketing/', '', $isHttps, true);
        session_start();
        tkt_mkt_send_session_cookie_header($isHttps);
    }

    $now = time();
    $isAutoTick = (isset($_GET['action']) && $_GET['action'] === 'auto_tick');
    if (!empty($_SESSION['tkt_mkt_user'])) {
        $lastActivity = isset($_SESSION['_last_activity']) ? (int) $_SESSION['_last_activity'] : $now;
        $issuedAt = isset($_SESSION['_auth_issued_at']) ? (int) $_SESSION['_auth_issued_at'] : $now;
        if (($now - $lastActivity) > $ttl || ($now - $issuedAt) > $absTtl) {
            $_SESSION = array();
            @session_regenerate_id(true);
            if (PHP_VERSION_ID < 70300) {
                tkt_mkt_send_session_cookie_header($isHttps);
            }
        } elseif (!$isAutoTick && (($now - $lastActivity) >= 30 || !isset($_SESSION['_last_activity']))) {
            $_SESSION['_last_activity'] = $now;
        }
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function tkt_mkt_get_csrf_token()
{
    tkt_mkt_start_session();
    return isset($_SESSION['csrf_token']) ? (string) $_SESSION['csrf_token'] : '';
}

function tkt_mkt_verify_csrf($token)
{
    tkt_mkt_start_session();
    $expected = isset($_SESSION['csrf_token']) ? (string) $_SESSION['csrf_token'] : '';
    $provided = is_string($token) ? trim($token) : '';
    if ($expected === '' || $provided === '') {
        return false;
    }
    return hash_equals($expected, $provided);
}

function tkt_mkt_load_users()
{
    $users = tkt_mkt_read_json('users', array());
    return is_array($users) ? $users : array();
}

function tkt_mkt_allowed_roles()
{
    return array('admin', 'ceo', 'manager', 'staff', 'viewer');
}

function tkt_mkt_normalize_role($role)
{
    $r = strtolower(trim((string) $role));
    return in_array($r, tkt_mkt_allowed_roles(), true) ? $r : 'staff';
}

function tkt_mkt_is_privileged_role($role)
{
    $r = tkt_mkt_normalize_role($role);
    return $r === 'admin' || $r === 'ceo';
}

function tkt_mkt_is_admin_only($role)
{
    return tkt_mkt_normalize_role($role) === 'admin';
}

function tkt_mkt_is_supervisor_role($role)
{
    $r = tkt_mkt_normalize_role($role);
    return $r === 'admin' || $r === 'ceo' || $r === 'manager';
}

function tkt_mkt_is_editor_role($role)
{
    $r = tkt_mkt_normalize_role($role);
    return $r === 'admin' || $r === 'ceo' || $r === 'manager' || $r === 'staff';
}

function tkt_mkt_role_label($role)
{
    $r = tkt_mkt_normalize_role($role);
    $labels = array(
        'admin'   => 'Admin IT',
        'ceo'     => 'CEO / Direksi',
        'manager' => 'Ketua Marketing',
        'staff'   => 'Marketing',
        'viewer'  => 'Pengamat / Analis',
    );
    return isset($labels[$r]) ? $labels[$r] : 'Marketing';
}

function tkt_mkt_validate_password_strength($password, $username = '')
{
    $pw = (string) $password;
    $len = strlen($pw);
    if ($len < 8 || $len > 128) {
        return array('ok' => false, 'error' => 'Password harus terdiri dari 8 hingga 128 karakter.');
    }
    $pwLow = strtolower(trim($pw));
    $weakList = array(
        '12345678', '123456789', '1234567890', 'password', 'password123',
        'qwerty123', 'admin123', 'teknotama', 'teknotama123', 'marketing123',
    );
    if (in_array($pwLow, $weakList, true)) {
        return array('ok' => false, 'error' => 'Password terlalu umum dan mudah ditebak. Gunakan kombinasi yang lebih kuat.');
    }
    $cleanUser = strtolower(trim((string) $username));
    if ($cleanUser !== '' && $pwLow === $cleanUser) {
        return array('ok' => false, 'error' => 'Password tidak boleh sama dengan username Anda.');
    }
    return array('ok' => true);
}

function tkt_mkt_verify_server_key($config, $providedKey)
{
    $provided = trim((string) $providedKey);
    if ($provided === '') {
        return false;
    }
    $hasDedicatedKey = !empty($config['marketing_recovery_key']) || !empty($config['setup_secret_key']);
    if ($hasDedicatedKey) {
        $validMkt = !empty($config['marketing_recovery_key']) && hash_equals((string) $config['marketing_recovery_key'], $provided);
        $validSetup = !empty($config['setup_secret_key']) && hash_equals((string) $config['setup_secret_key'], $provided);
        return $validMkt || $validSetup;
    }
    return !empty($config['cms_admin_key']) && hash_equals((string) $config['cms_admin_key'], $provided);
}

/**
 * Locate user index by exact username or unique recovery email.
 * Returns >=0 index, -1 not found, or -2 when multiple accounts share the email.
 */
function tkt_mkt_find_user_index($users, $identifier)
{
    $needle = strtolower(trim((string) $identifier));
    if ($needle === '' || !is_array($users)) {
        return -1;
    }
    foreach ($users as $idx => $u) {
        if (isset($u['username']) && strtolower(trim((string) $u['username'])) === $needle) {
            return $idx;
        }
    }
    if (strpos($needle, '@') !== false) {
        $emailMatches = array();
        foreach ($users as $idx => $u) {
            if (!empty($u['email']) && strtolower(trim((string) $u['email'])) === $needle) {
                $emailMatches[] = $idx;
            }
        }
        if (count($emailMatches) === 1) {
            return $emailMatches[0];
        }
        if (count($emailMatches) > 1) {
            return -2;
        }
    }
    return -1;
}

function tkt_mkt_find_user_record($identifier)
{
    $needle = strtolower(trim((string) $identifier));
    if ($needle === '') {
        return null;
    }
    $users = tkt_mkt_load_users();
    foreach ($users as $u) {
        if ((isset($u['user_id']) && strtolower((string) $u['user_id']) === $needle)
            || (isset($u['username']) && strtolower((string) $u['username']) === $needle)) {
            return $u;
        }
    }
    return null;
}

function tkt_mkt_extract_safe_user_profile($record, $loginAt = '')
{
    $port = isset($record['smtp_port']) ? (int) $record['smtp_port'] : 587;
    if ($port <= 0 || $port > 65535) {
        $port = 587;
    }
    $enc = isset($record['smtp_encryption']) ? strtolower(trim((string) $record['smtp_encryption'])) : 'tls';
    if (!in_array($enc, array('tls', 'ssl'), true)) {
        $enc = 'tls';
    }
    $mode = isset($record['smtp_mode']) && $record['smtp_mode'] === 'custom' ? 'custom' : 'system';
    $normRole = tkt_mkt_normalize_role(isset($record['role']) ? $record['role'] : 'staff');
    $scopes = function_exists('tkt_mkt_normalize_user_scopes') ? tkt_mkt_normalize_user_scopes($record) : array('*');
    $allowedProps = function_exists('tkt_mkt_user_allowed_properties') ? tkt_mkt_user_allowed_properties(array('role' => $normRole, 'scopes' => $scopes)) : array();
    $canCrm = function_exists('tkt_mkt_user_can_access_crm') ? tkt_mkt_user_can_access_crm(array('role' => $normRole, 'scopes' => $scopes)) : true;
    $canHub = function_exists('tkt_mkt_user_can_access_hub') ? tkt_mkt_user_can_access_hub(array('role' => $normRole, 'scopes' => $scopes)) : false;
    $defWs = function_exists('tkt_mkt_user_default_workspace') ? tkt_mkt_user_default_workspace(array('role' => $normRole, 'scopes' => $scopes)) : 'crm';
    return array(
        'user_id'            => isset($record['user_id']) ? (string) $record['user_id'] : 'USR',
        'username'           => isset($record['username']) ? (string) $record['username'] : '',
        'full_name'          => (isset($record['full_name']) && $record['full_name'] !== '') ? (string) $record['full_name'] : (isset($record['username']) ? (string) $record['username'] : ''),
        'email'              => isset($record['email']) ? (string) $record['email'] : '',
        'phone_wa'           => isset($record['phone_wa']) ? (string) $record['phone_wa'] : '',
        'job_title'          => isset($record['job_title']) ? (string) $record['job_title'] : '',
        'email_signature'    => isset($record['email_signature']) ? (string) $record['email_signature'] : '',
        'smtp_mode'          => $mode,
        'smtp_host'          => isset($record['smtp_host']) ? (string) $record['smtp_host'] : '',
        'smtp_port'          => $port,
        'smtp_encryption'    => $enc,
        'smtp_user'          => isset($record['smtp_user']) ? (string) $record['smtp_user'] : '',
        'smtp_pass_set'      => !empty($record['smtp_pass_enc']),
        'role'               => $normRole,
        'scopes'             => $scopes,
        'allowed_properties' => $allowedProps,
        'can_access_crm'     => $canCrm,
        'can_access_hub'     => $canHub,
        'default_workspace'  => $defWs,
        'login_at'           => $loginAt !== '' ? $loginAt : date('Y-m-d H:i:s'),
    );
}

function tkt_mkt_has_any_user($config)
{
    $users = tkt_mkt_load_users();
    foreach ($users as $u) {
        if (!empty($u['username']) && !empty($u['password_hash'])) {
            return true;
        }
    }
    if (!empty($config['bootstrap_admin_user']) && !empty($config['bootstrap_admin_hash'])) {
        return true;
    }
    return false;
}

function tkt_mkt_setup_status($config)
{
    if (tkt_mkt_has_any_user($config)) {
        return 'ready';
    }
    $hasKey = !empty($config['marketing_recovery_key']) || !empty($config['cms_admin_key']) || !empty($config['setup_secret_key']);
    if ($hasKey) {
        return 'needs_setup_with_key';
    }
    if (tkt_mkt_is_local_dev()) {
        return 'needs_setup_local';
    }
    return 'blocked_missing_secret';
}

function tkt_mkt_create_first_admin($config, $username, $fullName, $password, $setupKey)
{
    if (!tkt_mkt_rate_limit_allowed('setup_admin_fail', 6, 900)) {
        return array('ok' => false, 'error' => 'Terlalu banyak percobaan aktivasi gagal. Silakan tunggu 15 menit.');
    }

    $status = tkt_mkt_setup_status($config);
    if ($status === 'ready') {
        return array('ok' => false, 'error' => 'Portal sudah diinisialisasi. Silakan login.');
    }
    if ($status === 'blocked_missing_secret') {
        return array('ok' => false, 'error' => 'Setup diblokir: teknotama_secrets.php atau config/portal_config.php belum tersedia di server.');
    }

    if ($status === 'needs_setup_with_key') {
        if (!tkt_mkt_verify_server_key($config, $setupKey)) {
            tkt_mkt_record_rate_limit_hit('setup_admin_fail', 900);
            tkt_mkt_log('auth', 'SECURITY', 'Percobaan aktivasi admin gagal dengan kode verifikasi salah', 'security', $config);
            return array('ok' => false, 'error' => 'Kode Verifikasi Server (marketing_recovery_key / cms_admin_key / setup_secret_key) tidak valid.');
        }
    }

    $cleanUser = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', trim((string) $username)));
    $cleanName = tkt_mkt_clean_text($fullName, 80);
    if (strlen($cleanUser) < 3 || strlen($cleanUser) > 32) {
        return array('ok' => false, 'error' => 'Username minimal 3 karakter (huruf, angka, titik, atau strip).');
    }
    $pwCheck = tkt_mkt_validate_password_strength($password, $cleanUser);
    if (empty($pwCheck['ok'])) {
        return $pwCheck;
    }

    $record = array(
        'user_id'       => 'USR-001',
        'username'      => $cleanUser,
        'full_name'     => $cleanName !== '' ? $cleanName : 'Admin Marketing',
        'role'          => 'admin',
        'scopes'        => array('*'),
        'password_hash' => password_hash((string) $password, PASSWORD_BCRYPT),
        'session_nonce' => bin2hex(random_bytes(16)),
        'active'        => true,
        'created_at'    => date('Y-m-d H:i:s'),
        'last_login_at' => '',
    );

    if (!tkt_mkt_write_json('users', array($record))) {
        return array('ok' => false, 'error' => 'Gagal menyimpan data pengguna ke folder data/. Pastikan izin tulis folder data/ aktif.');
    }

    tkt_mkt_log('auth', 'INFO', 'Akun admin pertama berhasil diaktivasi: ' . $cleanUser, $cleanUser, $config);
    return array('ok' => true, 'user' => $record);
}

function tkt_mkt_attempt_login($config, $username, $password)
{
    $cleanUser = strtolower(trim((string) $username));
    $rawPass = (string) $password;
    $acctBucket = 'login_acct_' . hash('sha256', $cleanUser !== '' ? $cleanUser : '_empty');

    if (!tkt_mkt_rate_limit_allowed('login_fail', 8, 600) || !tkt_mkt_rate_limit_allowed($acctBucket, 8, 600, 'global')) {
        tkt_mkt_log('auth', 'SECURITY', 'Rate limit login tercapai untuk target: ' . ($cleanUser !== '' ? $cleanUser : '-') . ' dari IP ' . tkt_mkt_get_client_ip(), 'security', $config);
        return array('ok' => false, 'error' => 'Terlalu banyak percobaan login gagal. Silakan tunggu 10 menit.');
    }

    if ($cleanUser === '' || $rawPass === '') {
        return array('ok' => false, 'error' => 'Username dan password wajib diisi.');
    }

    $users = tkt_mkt_load_users();
    $matchedUser = null;
    $matchedIdx = tkt_mkt_find_user_index($users, $cleanUser);
    if ($matchedIdx === -2) {
        return array('ok' => false, 'error' => 'Email tersebut terhubung ke lebih dari 1 akun. Silakan login memakai username Anda.');
    }
    if ($matchedIdx >= 0) {
        $matchedUser = $users[$matchedIdx];
    }

    if ($matchedUser === null && !empty($config['bootstrap_admin_user']) && !empty($config['bootstrap_admin_hash'])) {
        if (strtolower((string) $config['bootstrap_admin_user']) === $cleanUser) {
            $matchedUser = array(
                'user_id'       => 'USR-BOOT',
                'username'      => $cleanUser,
                'full_name'     => 'Administrator',
                'role'          => 'admin',
                'password_hash' => (string) $config['bootstrap_admin_hash'],
                'active'        => true,
            );
        }
    }

    // Constant-time timing protection: selalu jalankan password_verify termasuk saat akun tidak ada / nonaktif
    $dummyHash = '$2y$10$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ01234';
    $hashToCheck = ($matchedUser !== null && !empty($matchedUser['password_hash'])) ? (string) $matchedUser['password_hash'] : $dummyHash;
    $passOk = password_verify($rawPass, $hashToCheck);

    if ($matchedUser === null || empty($matchedUser['active']) || !$passOk) {
        tkt_mkt_record_rate_limit_hit('login_fail', 600);
        tkt_mkt_record_rate_limit_hit($acctBucket, 600, 'global');
        tkt_mkt_log('auth', 'SECURITY', 'Percobaan login gagal untuk username: ' . $cleanUser . ' dari IP ' . tkt_mkt_get_client_ip(), 'security', $config);
        return array('ok' => false, 'error' => 'Username atau password salah.');
    }

    tkt_mkt_clear_rate_limit($acctBucket, 'global');

    tkt_mkt_start_session();
    session_regenerate_id(true);
    if (PHP_VERSION_ID < 70300) {
        tkt_mkt_send_session_cookie_header(tkt_mkt_is_https());
    }

    $sessionNonce = !empty($matchedUser['session_nonce']) ? (string) $matchedUser['session_nonce'] : '';
    if ($matchedIdx >= 0 && isset($matchedUser['user_id'])) {
        $targetUid = (string) $matchedUser['user_id'];
        $generatedNonce = $sessionNonce !== '' ? $sessionNonce : bin2hex(random_bytes(16));
        $mutated = tkt_mkt_mutate_json('users', array(), function ($curUsers) use ($targetUid, $generatedNonce) {
            if (!is_array($curUsers)) {
                return array('data' => $curUsers, 'write' => false, 'result' => null);
            }
            $changed = false;
            $updatedRec = null;
            foreach ($curUsers as $idx => $cu) {
                if (isset($cu['user_id']) && (string) $cu['user_id'] === $targetUid) {
                    $curUsers[$idx]['last_login_at'] = date('Y-m-d H:i:s');
                    if (empty($curUsers[$idx]['session_nonce'])) {
                        $curUsers[$idx]['session_nonce'] = $generatedNonce;
                    }
                    $updatedRec = $curUsers[$idx];
                    $changed = true;
                    break;
                }
            }
            return array('data' => $curUsers, 'write' => $changed, 'result' => $updatedRec);
        });
        if (is_array($mutated)) {
            $matchedUser = $mutated;
            $sessionNonce = isset($mutated['session_nonce']) ? (string) $mutated['session_nonce'] : $generatedNonce;
        }
    }

    $nowTs = time();
    $_SESSION['tkt_mkt_user'] = tkt_mkt_extract_safe_user_profile($matchedUser, date('Y-m-d H:i:s', $nowTs));
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['_last_activity'] = $nowTs;
    $_SESSION['_auth_issued_at'] = $nowTs;
    $_SESSION['_auth_nonce'] = $sessionNonce;

    tkt_mkt_log('auth', 'INFO', 'Login berhasil ke Tekno AI Marketing', $matchedUser['username'], $config);
    return array('ok' => true, 'user' => $_SESSION['tkt_mkt_user']);
}

function tkt_mkt_current_user()
{
    tkt_mkt_start_session();
    if (!empty($_SESSION['tkt_mkt_user']) && is_array($_SESSION['tkt_mkt_user'])) {
        $sessUser = $_SESSION['tkt_mkt_user'];
        $uid = isset($sessUser['user_id']) ? (string) $sessUser['user_id'] : '';
        if ($uid !== '' && $uid !== 'USR-BOOT') {
            $users = tkt_mkt_load_users();
            if (!empty($users)) {
                $found = null;
                foreach ($users as $u) {
                    if (isset($u['user_id']) && (string) $u['user_id'] === $uid) {
                        $found = $u;
                        break;
                    }
                }
                if ($found === null || empty($found['active'])) {
                    $_SESSION = array();
                    @session_regenerate_id(true);
                    return null;
                }
                // Invalidasi seketika bila password diubah/direset (session_nonce berubah atau password_updated_at > _auth_issued_at)
                $dbNonce = isset($found['session_nonce']) ? (string) $found['session_nonce'] : '';
                $sessNonce = isset($_SESSION['_auth_nonce']) ? (string) $_SESSION['_auth_nonce'] : '';
                if ($dbNonce !== '' && ($sessNonce === '' || !hash_equals($dbNonce, $sessNonce))) {
                    $_SESSION = array();
                    @session_regenerate_id(true);
                    return null;
                }
                if (!empty($found['password_updated_at']) && isset($_SESSION['_auth_issued_at'])) {
                    $pwdTs = strtotime((string) $found['password_updated_at']);
                    if ($pwdTs !== false && $pwdTs > (int) $_SESSION['_auth_issued_at']) {
                        $_SESSION = array();
                        @session_regenerate_id(true);
                        return null;
                    }
                }
                $loginAt = isset($sessUser['login_at']) ? (string) $sessUser['login_at'] : date('Y-m-d H:i:s');
                $sessUser = tkt_mkt_extract_safe_user_profile($found, $loginAt);
                $_SESSION['tkt_mkt_user'] = $sessUser;
            }
        }
        return $sessUser;
    }
    return null;
}

function tkt_mkt_require_auth($isApi)
{
    $user = tkt_mkt_current_user();
    if ($user !== null) {
        return $user;
    }
    if ($isApi) {
        tkt_mkt_send_json(array(
            'ok' => false,
            'error' => 'Sesi login tidak aktif atau telah kedaluwarsa. Silakan login kembali.',
            'auth_required' => true,
        ), 401);
    }
    header('Location: ./login.php');
    exit;
}

function tkt_mkt_clear_user_reset_tokens($username)
{
    $cleanUser = strtolower(trim((string) $username));
    tkt_mkt_mutate_json('password_resets', array(), function ($resets) use ($cleanUser) {
        if (!is_array($resets)) {
            return array('data' => array(), 'write' => false, 'result' => true);
        }
        $now = time();
        $filtered = array();
        foreach ($resets as $r) {
            if (!is_array($r) || empty($r['expires_at']) || (int) $r['expires_at'] < $now) {
                continue;
            }
            if (isset($r['username']) && strtolower((string) $r['username']) === $cleanUser) {
                continue;
            }
            $filtered[] = $r;
        }
        return array('data' => $filtered, 'write' => true, 'result' => true);
    });
}

function tkt_mkt_reset_password_with_server_key($config, $username, $serverKey, $newPassword, $confirmPassword)
{
    if (!tkt_mkt_rate_limit_allowed('pw_reset_key_fail', 6, 900)) {
        return array('ok' => false, 'error' => 'Terlalu banyak percobaan reset password gagal. Silakan tunggu 15 menit.');
    }

    $cleanUser = strtolower(trim((string) $username));
    $providedKey = trim((string) $serverKey);
    $newPass = (string) $newPassword;
    $confirmPass = (string) $confirmPassword;

    if ($cleanUser === '' || $providedKey === '' || $newPass === '') {
        return array('ok' => false, 'error' => 'Username / Email Akun, Kode Verifikasi Server, dan Password Baru wajib diisi.');
    }
    if (!hash_equals($newPass, $confirmPass)) {
        return array('ok' => false, 'error' => 'Konfirmasi password baru tidak cocok.');
    }

    if (!tkt_mkt_verify_server_key($config, $providedKey)) {
        tkt_mkt_record_rate_limit_hit('pw_reset_key_fail', 900);
        tkt_mkt_log('auth', 'SECURITY', 'Percobaan reset password gagal: Kode Verifikasi Server tidak valid untuk ' . $cleanUser . ' dari IP ' . tkt_mkt_get_client_ip(), 'security', $config);
        return array('ok' => false, 'error' => 'Kode Verifikasi Server tidak valid atau belum dikonfigurasi.');
    }

    $newNonce = bin2hex(random_bytes(16));
    $mutRes = tkt_mkt_mutate_json('users', array(), function ($users) use ($cleanUser, $newPass, $newNonce) {
        if (!is_array($users)) {
            $users = array();
        }
        $matchedIdx = tkt_mkt_find_user_index($users, $cleanUser);
        if ($matchedIdx === -2) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'error' => 'Email tersebut terhubung ke beberapa akun. Masukkan username spesifik Anda.'));
        }
        if ($matchedIdx < 0 || empty($users[$matchedIdx]['active'])) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'error' => 'Akun dengan username/email tersebut tidak ditemukan atau sedang nonaktif.'));
        }
        $canonicalUser = strtolower((string) $users[$matchedIdx]['username']);
        $pwCheck = tkt_mkt_validate_password_strength($newPass, $canonicalUser);
        if (empty($pwCheck['ok'])) {
            return array('data' => $users, 'write' => false, 'result' => $pwCheck);
        }
        $users[$matchedIdx]['password_hash'] = password_hash($newPass, PASSWORD_BCRYPT);
        $users[$matchedIdx]['password_updated_at'] = date('Y-m-d H:i:s');
        $users[$matchedIdx]['session_nonce'] = $newNonce;
        return array('data' => $users, 'write' => true, 'result' => array('ok' => true, 'canonical' => $canonicalUser, 'username' => $users[$matchedIdx]['username']));
    });

    if (!is_array($mutRes)) {
        return array('ok' => false, 'error' => 'Gagal menyimpan password baru ke penyimpanan server.');
    }
    if (empty($mutRes['ok'])) {
        return $mutRes;
    }

    $canonicalUser = $mutRes['canonical'];
    tkt_mkt_clear_user_reset_tokens($canonicalUser);
    tkt_mkt_log('auth', 'INFO', 'Password direset menggunakan Kode Verifikasi Server untuk @' . $canonicalUser, $canonicalUser, $config);
    if (function_exists('tkt_mkt_send_telegram')) {
        tkt_mkt_send_telegram($config, "[Keamanan Akun] Password akun @" . $canonicalUser . " baru saja direset menggunakan Kode Verifikasi Server dari IP " . tkt_mkt_get_client_ip() . " pada " . date('d M Y H:i') . " WIB. Semua sesi lama dicabut.");
    }

    return array('ok' => true, 'username' => $mutRes['username']);
}

function tkt_mkt_request_password_reset_otp($config, $business, $username)
{
    if (!tkt_mkt_check_rate_limit('pw_reset_req', 5, 900)) {
        return array('ok' => false, 'error' => 'Terlalu banyak permintaan kode reset. Silakan tunggu 15 menit.');
    }

    $cleanInput = strtolower(trim((string) $username));
    if ($cleanInput === '') {
        return array('ok' => false, 'error' => 'Masukkan username atau email pemulihan akun Anda terlebih dahulu.');
    }

    $users = tkt_mkt_load_users();
    $matchedIdx = tkt_mkt_find_user_index($users, $cleanInput);
    if ($matchedIdx === -2) {
        return array('ok' => false, 'error' => 'Email tersebut terhubung ke beberapa akun. Silakan masukkan username spesifik Anda.');
    }
    $matchedUser = ($matchedIdx >= 0) ? $users[$matchedIdx] : null;

    // Respons seragam (Anti-Enumeration + Isolasi OTP pribadi: tidak pernah fallback ke email/Telegram grup)
    $genericOkMsg = 'Jika akun aktif tersebut memiliki email pemulihan pribadi yang terdaftar, kode reset 8 karakter (berlaku 15 menit) telah dikirim ke inbox pribadi Anda.';

    if ($matchedUser === null || empty($matchedUser['active'])) {
        tkt_mkt_log('auth', 'SECURITY', 'Permintaan OTP reset password untuk akun tidak ditemukan/nonaktif: ' . $cleanInput, 'security', $config);
        return array('ok' => true, 'delivered' => false, 'message' => $genericOkMsg);
    }

    $cleanUser = strtolower((string) $matchedUser['username']);
    $userEmail = isset($matchedUser['email']) ? trim((string) $matchedUser['email']) : '';
    if ($userEmail === '' || !filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
        tkt_mkt_log('auth', 'WARN', 'Permintaan OTP reset ditolak (tanpa mengirim kode): akun @' . $cleanUser . ' belum memiliki email pemulihan pribadi.', 'security', $config);
        return array('ok' => true, 'delivered' => false, 'message' => $genericOkMsg);
    }

    $rawOtp = strtoupper(bin2hex(random_bytes(4)));
    $now = time();
    $expiresAt = $now + 900;
    $otpHash = hash('sha256', $rawOtp);

    tkt_mkt_mutate_json('password_resets', array(), function ($resets) use ($cleanUser, $otpHash, $expiresAt, $now) {
        if (!is_array($resets)) {
            $resets = array();
        }
        $cleanResets = array();
        foreach ($resets as $r) {
            if (!is_array($r) || empty($r['expires_at']) || (int) $r['expires_at'] < $now) {
                continue;
            }
            if (isset($r['username']) && strtolower((string) $r['username']) === $cleanUser) {
                continue;
            }
            $cleanResets[] = $r;
        }
        $cleanResets[] = array(
            'username'   => $cleanUser,
            'code_hash'  => $otpHash,
            'expires_at' => $expiresAt,
            'attempts'   => 0,
            'created_at' => date('Y-m-d H:i:s'),
        );
        return array('data' => $cleanResets, 'write' => true, 'result' => true);
    });

    $bodyText = "Halo {$matchedUser['full_name']} (@{$cleanUser}),\n\n"
        . "Ada permintaan reset password untuk akun portal Tekno AI Marketing.\n"
        . "Kode Reset Sekali Pakai Anda: {$rawOtp}\n"
        . "Berlaku selama: 15 menit (hingga " . date('H:i', $expiresAt) . " WIB).\n\n"
        . "Masukkan kode di atas pada halaman Lupa Password -> tab Kode OTP.\n"
        . "Jika Anda tidak merasa meminta reset ini, abaikan pesan ini.";

    $emailSent = false;
    if (function_exists('tkt_mkt_send_email')) {
        $mailRes = tkt_mkt_send_email($config, $business, $userEmail, $matchedUser['full_name'], 'Kode Reset Password Tekno AI Marketing (@' . $cleanUser . ')', $bodyText);
        $emailSent = !empty($mailRes['ok']);
    }

    // SEC-01: Telegram HANYA menerima notifikasi keamanan TANPA kode OTP!
    if (function_exists('tkt_mkt_send_telegram') && tkt_mkt_check_rate_limit('tg_otp_notice_' . $cleanUser, 2, 600)) {
        $tgNotice = "[Keamanan Akun] Permintaan OTP reset password diterima untuk @{$cleanUser} dari IP " . tkt_mkt_get_client_ip() . ". Kode OTP HANYA dikirim ke email pribadi pemilik akun.";
        tkt_mkt_send_telegram($config, $tgNotice);
    }

    if (!$emailSent) {
        tkt_mkt_clear_user_reset_tokens($cleanUser);
        tkt_mkt_log('auth', 'WARN', 'Permintaan OTP reset password gagal kirim via email untuk @' . $cleanUser, 'auth', $config);
        return array('ok' => true, 'delivered' => false, 'message' => $genericOkMsg);
    }

    tkt_mkt_log('auth', 'INFO', 'Kode OTP reset password dikirim eksklusif ke email pribadi @' . $cleanUser, $cleanUser, $config);
    return array('ok' => true, 'delivered' => true, 'channels' => array('Email'), 'message' => $genericOkMsg);
}

function tkt_mkt_confirm_password_reset_otp($config, $username, $otpCode, $newPassword, $confirmPassword)
{
    if (!tkt_mkt_rate_limit_allowed('pw_reset_confirm_fail', 8, 900)) {
        return array('ok' => false, 'error' => 'Terlalu banyak percobaan kode reset gagal. Silakan tunggu 15 menit.');
    }

    $cleanInput = strtolower(trim((string) $username));
    $cleanOtp = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim((string) $otpCode)));
    $newPass = (string) $newPassword;
    $confirmPass = (string) $confirmPassword;

    if ($cleanInput === '' || $cleanOtp === '' || $newPass === '') {
        return array('ok' => false, 'error' => 'Username / Email Akun, Kode OTP, dan Password Baru wajib diisi.');
    }
    if (!hash_equals($newPass, $confirmPass)) {
        return array('ok' => false, 'error' => 'Konfirmasi password baru tidak cocok.');
    }

    $users = tkt_mkt_load_users();
    $matchedIdx = tkt_mkt_find_user_index($users, $cleanInput);
    if ($matchedIdx === -2) {
        return array('ok' => false, 'error' => 'Email tersebut dipakai lebih dari satu akun. Silakan masukkan username Anda.');
    }
    $cleanUser = ($matchedIdx >= 0) ? strtolower((string) $users[$matchedIdx]['username']) : $cleanInput;

    $pwCheck = tkt_mkt_validate_password_strength($newPass, $cleanUser);
    if (empty($pwCheck['ok'])) {
        return $pwCheck;
    }

    $inputHash = hash('sha256', $cleanOtp);
    $otpVerify = tkt_mkt_mutate_json('password_resets', array(), function ($resets) use ($cleanUser, $inputHash) {
        if (!is_array($resets)) {
            $resets = array();
        }
        $now = time();
        $foundIdx = -1;
        foreach ($resets as $idx => $r) {
            if (isset($r['username']) && strtolower((string) $r['username']) === $cleanUser) {
                $foundIdx = $idx;
                break;
            }
        }
        if ($foundIdx < 0 || empty($resets[$foundIdx]['expires_at']) || (int) $resets[$foundIdx]['expires_at'] < $now) {
            if ($foundIdx >= 0) {
                array_splice($resets, $foundIdx, 1);
                return array('data' => array_values($resets), 'write' => true, 'result' => array('ok' => false, 'error' => 'Kode OTP tidak ditemukan atau sudah kedaluwarsa. Minta kode reset baru.'));
            }
            return array('data' => $resets, 'write' => false, 'result' => array('ok' => false, 'error' => 'Kode OTP tidak ditemukan atau sudah kedaluwarsa. Minta kode reset baru.'));
        }
        $attempts = isset($resets[$foundIdx]['attempts']) ? (int) $resets[$foundIdx]['attempts'] : 0;
        if ($attempts >= 5) {
            array_splice($resets, $foundIdx, 1);
            return array('data' => array_values($resets), 'write' => true, 'result' => array('ok' => false, 'error' => 'Batas kesalahan kode OTP (5x) tercapai. Minta kode reset baru.'));
        }
        if (!hash_equals((string) $resets[$foundIdx]['code_hash'], $inputHash)) {
            $resets[$foundIdx]['attempts'] = $attempts + 1;
            return array('data' => $resets, 'write' => true, 'result' => array('ok' => false, 'bad_otp' => true, 'error' => 'Kode OTP tidak cocok.'));
        }
        return array('data' => $resets, 'write' => false, 'result' => array('ok' => true));
    });

    if (!is_array($otpVerify) || empty($otpVerify['ok'])) {
        tkt_mkt_record_rate_limit_hit('pw_reset_confirm_fail', 900);
        if (!empty($otpVerify['bad_otp'])) {
            tkt_mkt_log('auth', 'SECURITY', 'Percobaan kode OTP salah untuk @' . $cleanUser . ' dari IP ' . tkt_mkt_get_client_ip(), 'security', $config);
        }
        return is_array($otpVerify) ? $otpVerify : array('ok' => false, 'error' => 'Verifikasi kode OTP gagal.');
    }

    $newNonce = bin2hex(random_bytes(16));
    $userMut = tkt_mkt_mutate_json('users', array(), function ($curUsers) use ($cleanUser, $newPass, $newNonce) {
        if (!is_array($curUsers)) {
            $curUsers = array();
        }
        $uIdx = tkt_mkt_find_user_index($curUsers, $cleanUser);
        if ($uIdx < 0 || empty($curUsers[$uIdx]['active'])) {
            return array('data' => $curUsers, 'write' => false, 'result' => array('ok' => false, 'error' => 'Akun tidak aktif atau tidak ditemukan.'));
        }
        $curUsers[$uIdx]['password_hash'] = password_hash($newPass, PASSWORD_BCRYPT);
        $curUsers[$uIdx]['password_updated_at'] = date('Y-m-d H:i:s');
        $curUsers[$uIdx]['session_nonce'] = $newNonce;
        return array('data' => $curUsers, 'write' => true, 'result' => array('ok' => true, 'username' => $curUsers[$uIdx]['username']));
    });

    if (!is_array($userMut) || empty($userMut['ok'])) {
        tkt_mkt_clear_user_reset_tokens($cleanUser);
        return is_array($userMut) ? $userMut : array('ok' => false, 'error' => 'Akun tidak aktif atau tidak ditemukan.');
    }

    tkt_mkt_clear_user_reset_tokens($cleanUser);
    tkt_mkt_log('auth', 'INFO', 'Password berhasil direset via Kode OTP untuk @' . $cleanUser, $cleanUser, $config);

    return array('ok' => true, 'username' => $userMut['username']);
}

function tkt_mkt_logout()
{
    tkt_mkt_start_session();
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $isHttps = tkt_mkt_is_https();
        if (PHP_VERSION_ID >= 70300) {
            setcookie(session_name(), '', array(
                'expires'  => time() - 3600,
                'path'     => '/marketing/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Strict',
            ));
        } else {
            setcookie(session_name(), '', time() - 3600, '/marketing/', '', $isHttps, true);
        }
    }
    session_destroy();
}
