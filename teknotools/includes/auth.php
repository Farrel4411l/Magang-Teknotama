<?php
/**
 * TeknoTools — Unified Auth, Isolated Sessions, Guest Cookie & Wallet Helpers (PHP 8.3-strict)
 *
 * - Session disimpan terisolasi di teknotools/data/sessions/ (HTTP 403, kebal cron /tmp 24 menit).
 * - Pengunjung anonim TIDAK memicu pembuatan file session (lazy read hanya jika cookie TKT_AUTH_SESS ada).
 */

declare(strict_types=1);

function tkt_auth_sessions_dir(): string
{
    $dir = tkt_data_dir() . '/sessions';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $htFile = $dir . '/.htaccess';
    if (is_dir($dir) && !is_file($htFile)) {
        $htContent = "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";
        @file_put_contents($htFile, $htContent, LOCK_EX);
    }
    $idxFile = $dir . '/index.php';
    if (is_dir($dir) && !is_file($idxFile)) {
        @file_put_contents($idxFile, "<?php\ndeclare(strict_types=1);\nhttp_response_code(403);\nexit('Forbidden');\n", LOCK_EX);
    }
    return $dir;
}

function tkt_auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (headers_sent()) {
        return;
    }

    session_save_path(tkt_auth_sessions_dir());
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '28800');
    session_name('TKT_AUTH_SESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => TKT_BASE_PATH . '/',
        'secure'   => tkt_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function tkt_auth_google_enabled(): bool
{
    $cfg = tkt_auth_config();
    $g = is_array($cfg['google_oauth'] ?? null) ? $cfg['google_oauth'] : [];
    $cid = trim((string) ($g['client_id'] ?? ''));
    $sec = trim((string) ($g['client_secret'] ?? ''));
    if ($cid === '' || $sec === '') {
        return false;
    }
    if (str_starts_with($cid, 'CHANGE_ME') || str_starts_with($sec, 'CHANGE_ME')) {
        return false;
    }
    return str_contains($cid, '.apps.googleusercontent.com') && strlen($sec) >= 12;
}

function tkt_auth_utf8_len(string $str): int
{
    return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
}

function tkt_auth_sanitize_next_url(string $next, string $lang = 'id'): string
{
    $fallback = tkt_url($lang, tkt_auth_slug($lang, 'account'));
    $clean = trim($next);
    if ($clean === '') {
        return $fallback;
    }
    if (preg_match('/[\r\n\x00-\x1f]/', $clean) === 1) {
        return $fallback;
    }
    if (!str_starts_with($clean, TKT_BASE_PATH . '/')) {
        return $fallback;
    }
    if (str_starts_with($clean, '//')) {
        return $fallback;
    }
    return $clean;
}

function tkt_auth_guest_cookie_hash(bool $issueIfMissing = true): string
{
    $cookieName = 'TKT_GUEST_ID';
    $raw = isset($_COOKIE[$cookieName]) ? (string) $_COOKIE[$cookieName] : '';
    $key = tkt_get_app_key();

    if ($raw !== '' && str_contains($raw, '.')) {
        $parts = explode('.', $raw, 2);
        if (count($parts) === 2 && preg_match('/^[a-f0-9]{32}$/', $parts[0]) === 1) {
            $expected = hash_hmac('sha256', 'guest_cookie|' . $parts[0], $key);
            if (hash_equals($expected, $parts[1])) {
                return tkt_hash_identifier('guest|' . $parts[0]);
            }
        }
    }

    $gid = bin2hex(random_bytes(16));
    if ($issueIfMissing && !headers_sent()) {
        $sig = hash_hmac('sha256', 'guest_cookie|' . $gid, $key);
        setcookie($cookieName, $gid . '.' . $sig, [
            'expires'  => time() + (30 * 86400),
            'path'     => TKT_BASE_PATH . '/',
            'secure'   => tkt_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    return tkt_hash_identifier('guest|' . $gid);
}

function tkt_auth_format_user(array $row): array
{
    $now = time();
    $rawTier = strtolower((string) ($row['tier'] ?? 'free'));
    $expiresAt = isset($row['pro_expires_at']) && $row['pro_expires_at'] !== null ? (int) $row['pro_expires_at'] : null;
    $isProActive = in_array($rawTier, ['pro', 'business'], true) && ($expiresAt === null || $expiresAt > $now);
    $effectiveTier = $isProActive ? $rawTier : 'free';

    return [
        'id'              => (int) $row['id'],
        'email'           => (string) $row['email'],
        'display_name'    => (string) $row['display_name'],
        'avatar_url'      => (string) ($row['avatar_url'] ?? ''),
        'tier'            => $effectiveTier,
        'is_pro'          => $isProActive,
        'pro_expires_at'  => $isProActive ? $expiresAt : null,
        'credits_balance' => max(0, (int) ($row['balance'] ?? 0)),
        'lifetime_used'   => max(0, (int) ($row['lifetime_used'] ?? 0)),
        'created_at'      => (int) ($row['created_at'] ?? $now),
        'last_login_at'   => (int) ($row['last_login_at'] ?? $now),
    ];
}

function tkt_auth_fetch_user_by_id(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT u.*, COALESCE(w.balance, 0) AS balance, COALESCE(w.lifetime_used, 0) AS lifetime_used
         FROM tkt_users u
         LEFT JOIN tkt_credit_wallets w ON w.user_id = u.id
         WHERE u.id = ? AND u.status = ?
         LIMIT 1'
    );
    $stmt->execute([$userId, 'active']);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return null;
    }
    return tkt_auth_format_user($row);
}

function tkt_auth_current_user(?PDO $pdo = null): ?array
{
    $hasSessionCookie = !empty($_COOKIE['TKT_AUTH_SESS']);
    $isActive = (session_status() === PHP_SESSION_ACTIVE);
    if (!$isActive && !$hasSessionCookie) {
        return null;
    }
    if (!$isActive) {
        tkt_auth_start_session();
    }

    $uid = isset($_SESSION['tkt_user_id']) ? (int) $_SESSION['tkt_user_id'] : 0;
    if ($uid <= 0) {
        return null;
    }

    $db = $pdo ?? tkt_auth_pdo();
    $user = tkt_auth_fetch_user_by_id($db, $uid);
    if ($user === null) {
        unset($_SESSION['tkt_user_id']);
        return null;
    }
    return $user;
}

function tkt_auth_set_session_user(int $userId): void
{
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        tkt_auth_start_session();
        @session_regenerate_id(true);
    }
    $_SESSION['tkt_user_id'] = $userId;
}

function tkt_auth_logout(): void
{
    $hasCookie = !empty($_COOKIE['TKT_AUTH_SESS']);
    if (session_status() !== PHP_SESSION_ACTIVE && $hasCookie && !headers_sent()) {
        tkt_auth_start_session();
    }
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_destroy();
    }
    if (!headers_sent()) {
        setcookie('TKT_AUTH_SESS', '', [
            'expires'  => time() - 3600,
            'path'     => TKT_BASE_PATH . '/',
            'secure'   => tkt_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

function tkt_auth_rate_limit(PDO $pdo, string $bucket, string $idHash, int $windowSec, int $maxHits): array
{
    $now = time();
    $windowStart = (int) (floor($now / $windowSec) * $windowSec);
    $bucketKey = $bucket . ':' . substr($idHash, 0, 32);

    try {
        if (tkt_auth_is_mysql($pdo)) {
            $stmt = $pdo->prepare(
                'INSERT INTO tkt_auth_rate_limits (bucket_key, window_start, hits)
                 VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE hits = hits + 1'
            );
            $stmt->execute([$bucketKey, $windowStart]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO tkt_auth_rate_limits (bucket_key, window_start, hits)
                 VALUES (?, ?, 1)
                 ON CONFLICT(bucket_key, window_start) DO UPDATE SET hits = hits + 1'
            );
            $stmt->execute([$bucketKey, $windowStart]);
        }

        $q = $pdo->prepare('SELECT hits FROM tkt_auth_rate_limits WHERE bucket_key = ? AND window_start = ? LIMIT 1');
        $q->execute([$bucketKey, $windowStart]);
        $hits = (int) $q->fetchColumn();

        if (random_int(1, 50) === 1) {
            $del = $pdo->prepare('DELETE FROM tkt_auth_rate_limits WHERE window_start < ?');
            $del->execute([$now - 86400]);
        }

        $retryAfter = max(1, ($windowStart + $windowSec) - $now);
        return [
            'allowed'     => $hits <= $maxHits,
            'hits'        => $hits,
            'retry_after' => $retryAfter,
        ];
    } catch (Throwable $e) {
        return ['allowed' => true, 'hits' => 0, 'retry_after' => 0];
    }
}

function tkt_auth_grant_welcome_credits(PDO $pdo, int $userId, int $now): void
{
    $welcome = defined('TKT_WELCOME_CREDITS') ? (int) TKT_WELCOME_CREDITS : 3;
    $w = $pdo->prepare(
        'INSERT INTO tkt_credit_wallets (user_id, balance, lifetime_purchased, lifetime_used, updated_at)
         VALUES (?, ?, 0, 0, ?)'
    );
    $w->execute([$userId, $welcome, $now]);

    if ($welcome > 0) {
        $l = $pdo->prepare(
            'INSERT INTO tkt_credit_ledger (user_id, delta, balance_after, reason, reference_type, reference_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $l->execute([$userId, $welcome, $welcome, 'welcome_bonus', 'system', 'signup_' . $userId, $now]);
    }
}

function tkt_auth_register_email(PDO $pdo, string $displayName, string $email, string $password): array
{
    $name = trim((string) preg_replace('/\s+/', ' ', $displayName));
    $cleanEmail = strtolower(trim($email));

    if ($name === '' || strip_tags($name) !== $name || tkt_auth_utf8_len($name) < 2 || tkt_auth_utf8_len($name) > 60) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Display name must be between 2 and 60 characters.'];
    }
    if (filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false || strlen($cleanEmail) > 190) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Please enter a valid email address.'];
    }
    $pwdLen = strlen($password);
    if ($pwdLen < 8 || $pwdLen > 72) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Password must be between 8 and 72 characters.'];
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $now = time();

    tkt_auth_tx_begin($pdo);
    try {
        $chk = $pdo->prepare('SELECT id FROM tkt_users WHERE email = ? LIMIT 1');
        $chk->execute([$cleanEmail]);
        if ($chk->fetchColumn() !== false) {
            tkt_auth_tx_rollback($pdo);
            return ['ok' => false, 'status_code' => 409, 'error' => 'This email is already registered. Please sign in instead.'];
        }

        $ins = $pdo->prepare(
            'INSERT INTO tkt_users (email, password_hash, display_name, avatar_url, tier, pro_expires_at, status, created_at, last_login_at)
             VALUES (?, ?, ?, ?, ?, NULL, ?, ?, ?)'
        );
        $ins->execute([$cleanEmail, $hash, $name, null, 'free', 'active', $now, $now]);
        $userId = (int) $pdo->lastInsertId();

        tkt_auth_grant_welcome_credits($pdo, $userId, $now);
        tkt_auth_tx_commit($pdo);

        tkt_auth_set_session_user($userId);
        $user = tkt_auth_fetch_user_by_id($pdo, $userId);
        return ['ok' => true, 'status_code' => 201, 'user' => $user];
    } catch (Throwable $e) {
        tkt_auth_tx_rollback($pdo);
        return ['ok' => false, 'status_code' => 500, 'error' => 'Unable to create account right now.'];
    }
}

function tkt_auth_login_email(PDO $pdo, string $email, string $password): array
{
    $cleanEmail = strtolower(trim($email));
    if (filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false || $password === '') {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Please enter a valid email and password.'];
    }

    $stmt = $pdo->prepare('SELECT * FROM tkt_users WHERE email = ? LIMIT 1');
    $stmt->execute([$cleanEmail]);
    $row = $stmt->fetch();

    if (!is_array($row) || empty($row['password_hash']) || !password_verify($password, (string) $row['password_hash'])) {
        return ['ok' => false, 'status_code' => 401, 'error' => 'Incorrect email or password.'];
    }
    if (($row['status'] ?? 'active') !== 'active') {
        return ['ok' => false, 'status_code' => 403, 'error' => 'This account has been suspended.'];
    }

    $now = time();
    $upd = $pdo->prepare('UPDATE tkt_users SET last_login_at = ? WHERE id = ?');
    $upd->execute([$now, (int) $row['id']]);

    tkt_auth_set_session_user((int) $row['id']);
    $user = tkt_auth_fetch_user_by_id($pdo, (int) $row['id']);
    return ['ok' => true, 'status_code' => 200, 'user' => $user];
}

function tkt_auth_login_or_create_google(
    PDO $pdo,
    string $sub,
    string $email,
    string $displayName,
    string $avatarUrl = ''
): array {
    $cleanSub = trim($sub);
    $cleanEmail = strtolower(trim($email));
    $cleanName = trim((string) preg_replace('/\s+/', ' ', strip_tags($displayName)));
    if ($cleanName === '') {
        $cleanName = explode('@', $cleanEmail)[0] ?: 'Member';
    }
    $cleanName = function_exists('mb_substr') ? mb_substr($cleanName, 0, 60, 'UTF-8') : substr($cleanName, 0, 60);
    $cleanAvatar = preg_match('#^https://#i', $avatarUrl) === 1 ? substr($avatarUrl, 0, 490) : '';

    if ($cleanSub === '' || filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'error' => 'Invalid Google account profile.'];
    }

    $now = time();
    $isNew = false;

    tkt_auth_tx_begin($pdo);
    try {
        $qOauth = $pdo->prepare('SELECT user_id FROM tkt_oauth_accounts WHERE provider = ? AND provider_uid = ? LIMIT 1');
        $qOauth->execute(['google', $cleanSub]);
        $existingUid = $qOauth->fetchColumn();

        if ($existingUid !== false) {
            $userId = (int) $existingUid;
            $upd = $pdo->prepare('UPDATE tkt_users SET last_login_at = ?, avatar_url = COALESCE(NULLIF(avatar_url, \'\'), ?) WHERE id = ?');
            $upd->execute([$now, $cleanAvatar !== '' ? $cleanAvatar : null, $userId]);
        } else {
            $qEmail = $pdo->prepare('SELECT id FROM tkt_users WHERE email = ? LIMIT 1');
            $qEmail->execute([$cleanEmail]);
            $emailUid = $qEmail->fetchColumn();

            if ($emailUid !== false) {
                $userId = (int) $emailUid;
                $upd = $pdo->prepare('UPDATE tkt_users SET last_login_at = ? WHERE id = ?');
                $upd->execute([$now, $userId]);
            } else {
                $isNew = true;
                $insU = $pdo->prepare(
                    'INSERT INTO tkt_users (email, password_hash, display_name, avatar_url, tier, pro_expires_at, status, created_at, last_login_at)
                     VALUES (?, NULL, ?, ?, ?, NULL, ?, ?, ?)'
                );
                $insU->execute([$cleanEmail, $cleanName, $cleanAvatar !== '' ? $cleanAvatar : null, 'free', 'active', $now, $now]);
                $userId = (int) $pdo->lastInsertId();
                tkt_auth_grant_welcome_credits($pdo, $userId, $now);
            }

            $insO = $pdo->prepare(
                'INSERT INTO tkt_oauth_accounts (user_id, provider, provider_uid, created_at)
                 VALUES (?, ?, ?, ?)'
            );
            $insO->execute([$userId, 'google', $cleanSub, $now]);
        }

        tkt_auth_tx_commit($pdo);

        tkt_auth_set_session_user($userId);
        $user = tkt_auth_fetch_user_by_id($pdo, $userId);
        if ($user === null) {
            return ['ok' => false, 'error' => 'Account is suspended or unavailable.'];
        }
        return ['ok' => true, 'user' => $user, 'is_new' => $isNew];
    } catch (Throwable $e) {
        tkt_auth_tx_rollback($pdo);
        return ['ok' => false, 'error' => 'Failed to complete Google sign-in.'];
    }
}

function tkt_auth_get_ledger(PDO $pdo, int $userId, int $limit = 20): array
{
    $safeLimit = max(1, min(100, $limit));
    $stmt = $pdo->prepare(
        'SELECT id, delta, balance_after, reason, reference_type, reference_id, created_at
         FROM tkt_credit_ledger
         WHERE user_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT ' . $safeLimit
    );
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}
