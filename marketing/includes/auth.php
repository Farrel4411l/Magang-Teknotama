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
    return 28800; // 8 jam sliding session lifetime
}

function tkt_mkt_start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $ttl = tkt_mkt_session_lifetime();
    $isHttps = tkt_mkt_is_https();
    session_name('TKT_MKT_SESS');
    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');
    @ini_set('session.gc_maxlifetime', (string) $ttl);

    $sessDir = dirname(__DIR__) . '/data/sessions';
    if (!is_dir($sessDir)) {
        @mkdir($sessDir, 0700, true);
    }
    if (is_dir($sessDir) && is_writable($sessDir)) {
        $htFile = $sessDir . '/.htaccess';
        if (!is_file($htFile)) {
            @file_put_contents(
                $htFile,
                "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n",
                LOCK_EX
            );
        }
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
    if (!empty($_SESSION['tkt_mkt_user'])) {
        $lastActivity = isset($_SESSION['_last_activity']) ? (int) $_SESSION['_last_activity'] : $now;
        if (($now - $lastActivity) > $ttl) {
            $_SESSION = array();
            @session_regenerate_id(true);
            if (PHP_VERSION_ID < 70300) {
                tkt_mkt_send_session_cookie_header($isHttps);
            }
        } elseif (($now - $lastActivity) >= 30 || !isset($_SESSION['_last_activity'])) {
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
    return array('admin', 'ceo', 'manager', 'staff');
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

function tkt_mkt_role_label($role)
{
    $r = tkt_mkt_normalize_role($role);
    $labels = array(
        'admin'   => 'Admin IT',
        'ceo'     => 'CEO / Direksi',
        'manager' => 'Ketua Marketing',
        'staff'   => 'Marketing',
    );
    return isset($labels[$r]) ? $labels[$r] : 'Marketing';
}

function tkt_mkt_verify_server_key($config, $providedKey)
{
    $provided = trim((string) $providedKey);
    if ($provided === '') {
        return false;
    }
    $validCms = !empty($config['cms_admin_key']) && hash_equals((string) $config['cms_admin_key'], $provided);
    $validSetup = !empty($config['setup_secret_key']) && hash_equals((string) $config['setup_secret_key'], $provided);
    return $validCms || $validSetup;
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
    if (!in_array($enc, array('tls', 'ssl', 'none'), true)) {
        $enc = 'tls';
    }
    $mode = isset($record['smtp_mode']) && $record['smtp_mode'] === 'custom' ? 'custom' : 'system';
    return array(
        'user_id'         => isset($record['user_id']) ? (string) $record['user_id'] : 'USR',
        'username'        => isset($record['username']) ? (string) $record['username'] : '',
        'full_name'       => (isset($record['full_name']) && $record['full_name'] !== '') ? (string) $record['full_name'] : (isset($record['username']) ? (string) $record['username'] : ''),
        'email'           => isset($record['email']) ? (string) $record['email'] : '',
        'phone_wa'        => isset($record['phone_wa']) ? (string) $record['phone_wa'] : '',
        'job_title'       => isset($record['job_title']) ? (string) $record['job_title'] : '',
        'email_signature' => isset($record['email_signature']) ? (string) $record['email_signature'] : '',
        'smtp_mode'       => $mode,
        'smtp_host'       => isset($record['smtp_host']) ? (string) $record['smtp_host'] : '',
        'smtp_port'       => $port,
        'smtp_encryption' => $enc,
        'smtp_user'       => isset($record['smtp_user']) ? (string) $record['smtp_user'] : '',
        'smtp_pass_set'   => !empty($record['smtp_pass_enc']),
        'role'            => tkt_mkt_normalize_role(isset($record['role']) ? $record['role'] : 'staff'),
        'login_at'        => $loginAt !== '' ? $loginAt : date('Y-m-d H:i:s'),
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
    $hasKey = !empty($config['cms_admin_key']) || !empty($config['setup_secret_key']);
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
    $status = tkt_mkt_setup_status($config);
    if ($status === 'ready') {
        return array('ok' => false, 'error' => 'Portal sudah diinisialisasi. Silakan login.');
    }
    if ($status === 'blocked_missing_secret') {
        return array('ok' => false, 'error' => 'Setup diblokir: teknotama_secrets.php (cms_admin_key) atau config/portal_config.php belum tersedia di server.');
    }

    if ($status === 'needs_setup_with_key') {
        if (!tkt_mkt_verify_server_key($config, $setupKey)) {
            return array('ok' => false, 'error' => 'Kode Verifikasi Server (cms_admin_key / setup_secret_key) tidak valid.');
        }
    }

    $cleanUser = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', trim((string) $username)));
    $cleanName = tkt_mkt_clean_text($fullName, 80);
    if (strlen($cleanUser) < 3 || strlen($cleanUser) > 32) {
        return array('ok' => false, 'error' => 'Username minimal 3 karakter (huruf, angka, titik, atau strip).');
    }
    if (strlen((string) $password) < 8) {
        return array('ok' => false, 'error' => 'Password minimal 8 karakter.');
    }

    $record = array(
        'user_id'       => 'USR-001',
        'username'      => $cleanUser,
        'full_name'     => $cleanName !== '' ? $cleanName : 'Admin Marketing',
        'role'          => 'admin',
        'password_hash' => password_hash((string) $password, PASSWORD_BCRYPT),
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
    if (!tkt_mkt_check_rate_limit('login_fail', 8, 600)) {
        return array('ok' => false, 'error' => 'Terlalu banyak percobaan login. Silakan tunggu 10 menit.');
    }

    $cleanUser = strtolower(trim((string) $username));
    $rawPass = (string) $password;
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

    if ($matchedUser === null || empty($matchedUser['active']) || !password_verify($rawPass, (string) $matchedUser['password_hash'])) {
        tkt_mkt_log('auth', 'WARN', 'Percobaan login gagal untuk username: ' . $cleanUser . ' dari IP ' . tkt_mkt_get_client_ip(), 'security', $config);
        return array('ok' => false, 'error' => 'Username atau password salah.');
    }

    tkt_mkt_start_session();
    session_regenerate_id(true);
    if (PHP_VERSION_ID < 70300) {
        tkt_mkt_send_session_cookie_header(tkt_mkt_is_https());
    }

    $_SESSION['tkt_mkt_user'] = tkt_mkt_extract_safe_user_profile($matchedUser, date('Y-m-d H:i:s'));
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['_last_activity'] = time();

    if ($matchedIdx >= 0) {
        $users[$matchedIdx]['last_login_at'] = date('Y-m-d H:i:s');
        tkt_mkt_write_json('users', $users);
    }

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
                    $_SESSION['tkt_mkt_user'] = null;
                    return null;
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
    $resets = tkt_mkt_read_json('password_resets', array());
    if (!is_array($resets)) {
        return;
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
    tkt_mkt_write_json('password_resets', $filtered);
}

function tkt_mkt_reset_password_with_server_key($config, $username, $serverKey, $newPassword, $confirmPassword)
{
    if (!tkt_mkt_check_rate_limit('pw_reset_key', 6, 900)) {
        return array('ok' => false, 'error' => 'Terlalu banyak percobaan reset password. Silakan tunggu 15 menit.');
    }

    $cleanUser = strtolower(trim((string) $username));
    $providedKey = trim((string) $serverKey);
    $newPass = (string) $newPassword;
    $confirmPass = (string) $confirmPassword;

    if ($cleanUser === '' || $providedKey === '' || $newPass === '') {
        return array('ok' => false, 'error' => 'Username / Email Akun, Kode Verifikasi Server, dan Password Baru wajib diisi.');
    }
    if (strlen($newPass) < 8 || strlen($newPass) > 128) {
        return array('ok' => false, 'error' => 'Password baru harus minimal 8 karakter.');
    }
    if (!hash_equals($newPass, $confirmPass)) {
        return array('ok' => false, 'error' => 'Konfirmasi password baru tidak cocok.');
    }

    if (!tkt_mkt_verify_server_key($config, $providedKey)) {
        tkt_mkt_log('auth', 'WARN', 'Percobaan reset password gagal: Kode Verifikasi Server tidak valid untuk ' . $cleanUser . ' dari IP ' . tkt_mkt_get_client_ip(), 'security', $config);
        return array('ok' => false, 'error' => 'Kode Verifikasi Server (cms_admin_key / setup_secret_key) tidak valid atau belum dikonfigurasi.');
    }

    $users = tkt_mkt_load_users();
    $matchedIdx = tkt_mkt_find_user_index($users, $cleanUser);
    if ($matchedIdx === -2) {
        return array('ok' => false, 'error' => 'Email tersebut terhubung ke beberapa akun. Masukkan username spesifik Anda.');
    }

    if ($matchedIdx < 0 || empty($users[$matchedIdx]['active'])) {
        return array('ok' => false, 'error' => 'Akun dengan username/email tersebut tidak ditemukan atau sedang nonaktif.');
    }

    $canonicalUser = strtolower((string) $users[$matchedIdx]['username']);
    $users[$matchedIdx]['password_hash'] = password_hash($newPass, PASSWORD_BCRYPT);
    $users[$matchedIdx]['password_updated_at'] = date('Y-m-d H:i:s');
    if (!tkt_mkt_write_json('users', $users)) {
        return array('ok' => false, 'error' => 'Gagal menyimpan password baru ke penyimpanan server.');
    }

    tkt_mkt_clear_user_reset_tokens($canonicalUser);
    tkt_mkt_log('auth', 'INFO', 'Password direset menggunakan Kode Verifikasi Server untuk @' . $canonicalUser, $canonicalUser, $config);
    if (function_exists('tkt_mkt_send_telegram')) {
        tkt_mkt_send_telegram($config, "[Keamanan Akun] Password akun @" . $canonicalUser . " baru saja direset menggunakan Kode Verifikasi Server pada " . date('d M Y H:i') . " WIB.");
    }

    return array('ok' => true, 'username' => $users[$matchedIdx]['username']);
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

    $genericOkMsg = 'Jika akun aktif terdaftar dan saluran notifikasi (Email / Telegram) tersedia di server, kode reset 8 karakter (berlaku 15 menit) telah dikirim.';

    if ($matchedUser === null || empty($matchedUser['active'])) {
        tkt_mkt_log('auth', 'WARN', 'Permintaan OTP reset password untuk akun tidak ditemukan/nonaktif: ' . $cleanInput, 'security', $config);
        return array('ok' => true, 'delivered' => false, 'message' => $genericOkMsg);
    }

    $cleanUser = strtolower((string) $matchedUser['username']);

    $rawOtp = strtoupper(bin2hex(random_bytes(4)));
    $now = time();
    $expiresAt = $now + 900;

    $resets = tkt_mkt_read_json('password_resets', array());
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
        'code_hash'  => hash('sha256', $rawOtp),
        'expires_at' => $expiresAt,
        'attempts'   => 0,
        'created_at' => date('Y-m-d H:i:s'),
    );
    tkt_mkt_write_json('password_resets', $cleanResets);

    $userEmail = isset($matchedUser['email']) ? trim((string) $matchedUser['email']) : '';
    $targetEmail = ($userEmail !== '' && filter_var($userEmail, FILTER_VALIDATE_EMAIL))
        ? $userEmail
        : (isset($config['alert_email_to']) ? trim((string) $config['alert_email_to']) : '');

    $sentChannels = array();
    $bodyText = "Halo {$matchedUser['full_name']} (@{$cleanUser}),\n\n"
        . "Ada permintaan reset password untuk akun portal Tekno AI Marketing.\n"
        . "Kode Reset Sekali Pakai Anda: {$rawOtp}\n"
        . "Berlaku selama: 15 menit (hingga " . date('H:i', $expiresAt) . " WIB).\n\n"
        . "Masukkan kode di atas pada halaman Lupa Password -> tab Kode OTP.\n"
        . "Jika Anda tidak merasa meminta reset ini, abaikan pesan ini.";

    if ($targetEmail !== '' && function_exists('tkt_mkt_send_email')) {
        $mailRes = tkt_mkt_send_email($config, $business, $targetEmail, $matchedUser['full_name'], 'Kode Reset Password Tekno AI Marketing (@' . $cleanUser . ')', $bodyText);
        if (!empty($mailRes['ok'])) {
            $sentChannels[] = 'Email';
        }
    }

    if (function_exists('tkt_mkt_send_telegram')) {
        $tgMsg = "[Reset Password Tekno AI Marketing]\nAkun: {$matchedUser['full_name']} (@{$cleanUser})\nKode OTP Reset: {$rawOtp}\nBerlaku 15 menit (hingga " . date('H:i', $expiresAt) . " WIB).";
        $tgRes = tkt_mkt_send_telegram($config, $tgMsg);
        if (!empty($tgRes['ok'])) {
            $sentChannels[] = 'Telegram';
        }
    }

    if (empty($sentChannels)) {
        tkt_mkt_clear_user_reset_tokens($cleanUser);
        tkt_mkt_log('auth', 'WARN', 'Permintaan OTP reset password gagal kirim (mail & Telegram belum siap) untuk @' . $cleanUser, 'auth', $config);
        return array(
            'ok'    => false,
            'error' => 'Pengiriman Email / Telegram belum aktif di server ini. Gunakan opsi "Pakai Kode Verifikasi Server (cms_admin_key)" atau minta Admin / CEO mereset dari menu Manajemen Anggota.',
        );
    }

    tkt_mkt_log('auth', 'INFO', 'Kode OTP reset password dikirim via ' . implode(' & ', $sentChannels) . ' untuk @' . $cleanUser, $cleanUser, $config);
    return array('ok' => true, 'delivered' => true, 'channels' => $sentChannels, 'message' => $genericOkMsg);
}

function tkt_mkt_confirm_password_reset_otp($config, $username, $otpCode, $newPassword, $confirmPassword)
{
    if (!tkt_mkt_check_rate_limit('pw_reset_confirm', 8, 900)) {
        return array('ok' => false, 'error' => 'Terlalu banyak percobaan kode reset. Silakan tunggu 15 menit.');
    }

    $cleanInput = strtolower(trim((string) $username));
    $cleanOtp = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim((string) $otpCode)));
    $newPass = (string) $newPassword;
    $confirmPass = (string) $confirmPassword;

    if ($cleanInput === '' || $cleanOtp === '' || $newPass === '') {
        return array('ok' => false, 'error' => 'Username / Email Akun, Kode OTP, dan Password Baru wajib diisi.');
    }
    if (strlen($newPass) < 8 || strlen($newPass) > 128) {
        return array('ok' => false, 'error' => 'Password baru harus minimal 8 karakter.');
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

    $resets = tkt_mkt_read_json('password_resets', array());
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
            tkt_mkt_clear_user_reset_tokens($cleanUser);
        }
        return array('ok' => false, 'error' => 'Kode OTP tidak ditemukan atau sudah kedaluwarsa. Minta kode reset baru.');
    }

    $attempts = isset($resets[$foundIdx]['attempts']) ? (int) $resets[$foundIdx]['attempts'] : 0;
    if ($attempts >= 5) {
        tkt_mkt_clear_user_reset_tokens($cleanUser);
        return array('ok' => false, 'error' => 'Batas kesalahan kode OTP (5x) tercapai. Minta kode reset baru.');
    }

    $inputHash = hash('sha256', $cleanOtp);
    if (!hash_equals((string) $resets[$foundIdx]['code_hash'], $inputHash)) {
        $resets[$foundIdx]['attempts'] = $attempts + 1;
        tkt_mkt_write_json('password_resets', $resets);
        return array('ok' => false, 'error' => 'Kode OTP tidak cocok.');
    }

    if ($matchedIdx < 0 || empty($users[$matchedIdx]['active'])) {
        tkt_mkt_clear_user_reset_tokens($cleanUser);
        return array('ok' => false, 'error' => 'Akun tidak aktif atau tidak ditemukan.');
    }

    $users[$matchedIdx]['password_hash'] = password_hash($newPass, PASSWORD_BCRYPT);
    $users[$matchedIdx]['password_updated_at'] = date('Y-m-d H:i:s');
    tkt_mkt_write_json('users', $users);
    tkt_mkt_clear_user_reset_tokens($cleanUser);
    tkt_mkt_log('auth', 'INFO', 'Password berhasil direset via Kode OTP untuk @' . $cleanUser, $cleanUser, $config);

    return array('ok' => true, 'username' => $users[$matchedIdx]['username']);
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
