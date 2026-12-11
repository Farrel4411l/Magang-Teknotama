<?php
/**
 * TeknoResearch — Studio Authentication, 8h Isolated Sessions, BCRYPT, & CSRF (PHP 8.3-strict)
 */

declare(strict_types=1);

final class AdminAuth
{
    public static function startSession(?string $dataDir = null): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $baseData = $dataDir ?? (TR_ROOT . '/data');
        AtomicStore::ensureDataStructure($baseData);

        $sessDir = $baseData . '/sessions';
        if (is_dir($sessDir) && is_writable($sessDir)) {
            @session_save_path($sessDir);
        }

        $ttl = TR_SESSION_LIFETIME;
        $isHttps = tr_is_https();

        session_name('TKT_RES_SESS');
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.gc_maxlifetime', (string) $ttl);

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/teknoresearch/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();

        $now = time();
        if (!empty($_SESSION['tr_user'])) {
            $last = isset($_SESSION['_last_activity']) ? (int) $_SESSION['_last_activity'] : $now;
            if (($now - $last) > $ttl) {
                $_SESSION = [];
                @session_regenerate_id(true);
            } elseif (($now - $last) >= 30 || !isset($_SESSION['_last_activity'])) {
                $_SESSION['_last_activity'] = $now;
            }
        }

        if (empty($_SESSION['tr_csrf'])) {
            $_SESSION['tr_csrf'] = bin2hex(random_bytes(32));
        }
    }

    public static function getCsrfToken(?string $dataDir = null): string
    {
        self::startSession($dataDir);
        return (string) ($_SESSION['tr_csrf'] ?? '');
    }

    public static function verifyCsrf(?string $token, ?string $dataDir = null): bool
    {
        self::startSession($dataDir);
        $expected = (string) ($_SESSION['tr_csrf'] ?? '');
        $provided = trim((string) $token);
        if ($expected === '' || $provided === '') {
            return false;
        }
        return hash_equals($expected, $provided);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function loadUsers(?string $dataDir = null): array
    {
        $base = $dataDir ?? (TR_ROOT . '/data');
        $users = AtomicStore::readJson($base . '/users.json', []);
        return is_array($users) ? $users : [];
    }

    public static function saveUsers(array $users, ?string $dataDir = null): bool
    {
        $base = $dataDir ?? (TR_ROOT . '/data');
        AtomicStore::ensureDataStructure($base);
        return AtomicStore::writeJson($base . '/users.json', array_values($users));
    }

    public static function getSetupSecretKey(?string $secretsFile = null): string
    {
        $path = $secretsFile ?? (TR_ROOT . '/config/admin_secrets.php');
        if (!is_file($path)) {
            return '';
        }
        $cfg = require $path;
        if (!is_array($cfg)) {
            return '';
        }
        $key = trim((string) ($cfg['setup_secret_key'] ?? ''));
        if ($key === '' || str_starts_with($key, 'CHANGE_ME_')) {
            return '';
        }
        return $key;
    }

    public static function setupStatus(?string $dataDir = null, ?string $secretsFile = null): string
    {
        foreach (self::loadUsers($dataDir) as $u) {
            if (!empty($u['username']) && !empty($u['password_hash']) && (!isset($u['active']) || $u['active'] === true)) {
                return 'ready';
            }
        }
        if (self::getSetupSecretKey($secretsFile) !== '') {
            return 'needs_setup_with_key';
        }
        if (tr_is_local_dev()) {
            return 'needs_setup_local';
        }
        return 'blocked_missing_secret';
    }

    /**
     * @return array{ok: bool, error?: string, user?: array<string, mixed>}
     */
    public static function createFirstAdmin(
        string $username,
        string $fullName,
        string $password,
        string $setupKey,
        ?string $dataDir = null,
        ?string $secretsFile = null
    ): array {
        $status = self::setupStatus($dataDir, $secretsFile);
        if ($status === 'ready') {
            return ['ok' => false, 'error' => 'Portal sudah diinisialisasi. Silakan login.'];
        }
        if ($status === 'blocked_missing_secret') {
            return ['ok' => false, 'error' => 'Setup produksi diblokir: salin config/admin_secrets.example.php menjadi config/admin_secrets.php di server terlebih dahulu.'];
        }
        if ($status === 'needs_setup_with_key') {
            $expected = self::getSetupSecretKey($secretsFile);
            if ($expected === '' || trim($setupKey) === '' || !hash_equals($expected, trim($setupKey))) {
                return ['ok' => false, 'error' => 'Setup Secret Key tidak valid.'];
            }
        }

        $cleanUser = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', trim($username)) ?? '');
        $cleanName = tr_clean_text($fullName, 80);
        if (strlen($cleanUser) < 3 || strlen($cleanUser) > 32) {
            return ['ok' => false, 'error' => 'Username minimal 3 karakter (huruf, angka, titik, strip).'];
        }
        if (strlen($password) < 8) {
            return ['ok' => false, 'error' => 'Password minimal 8 karakter.'];
        }

        $record = [
            'user_id'       => 'USR-001',
            'username'      => $cleanUser,
            'full_name'     => $cleanName !== '' ? $cleanName : 'Managing Editor',
            'role'          => 'admin',
            'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            'active'        => true,
            'created_at'    => date(DATE_ATOM),
            'last_login_at' => date(DATE_ATOM),
        ];

        if (!self::saveUsers([$record], $dataDir)) {
            return ['ok' => false, 'error' => 'Gagal menulis data pengguna ke folder data/. Periksa izin tulis server.'];
        }

        self::startSession($dataDir);
        @session_regenerate_id(true);
        $_SESSION['tr_user'] = self::safeProfile($record);
        $_SESSION['_last_activity'] = time();
        self::logAudit('setup', 'Admin pertama diaktivasi: ' . $cleanUser, $cleanUser, $dataDir);

        return ['ok' => true, 'user' => self::safeProfile($record)];
    }

    /**
     * @return array{ok: bool, error?: string, status?: int, user?: array<string, mixed>}
     */
    public static function attemptLogin(string $username, string $password, ?string $dataDir = null): array
    {
        if (!self::checkRateLimit('login', 8, 600, $dataDir)) {
            return ['ok' => false, 'status' => 429, 'error' => 'Terlalu banyak percobaan login. Silakan tunggu 10 menit.'];
        }

        $needle = strtolower(trim($username));
        if ($needle === '' || $password === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Username dan password wajib diisi.'];
        }

        $users = self::loadUsers($dataDir);
        $matchedIdx = null;
        foreach ($users as $idx => $u) {
            if (strtolower((string) ($u['username'] ?? '')) === $needle) {
                $matchedIdx = $idx;
                break;
            }
        }

        if ($matchedIdx === null) {
            self::logAudit('login_failed', 'Username tidak ditemukan: ' . $needle, $needle, $dataDir);
            return ['ok' => false, 'status' => 401, 'error' => 'Username atau password salah.'];
        }

        $record = $users[$matchedIdx];
        if (isset($record['active']) && $record['active'] === false) {
            return ['ok' => false, 'status' => 403, 'error' => 'Akun dinonaktifkan oleh Managing Editor.'];
        }

        if (!password_verify($password, (string) ($record['password_hash'] ?? ''))) {
            self::logAudit('login_failed', 'Password salah untuk: ' . $needle, $needle, $dataDir);
            return ['ok' => false, 'status' => 401, 'error' => 'Username atau password salah.'];
        }

        $users[$matchedIdx]['last_login_at'] = date(DATE_ATOM);
        self::saveUsers($users, $dataDir);

        self::startSession($dataDir);
        @session_regenerate_id(true);
        $_SESSION['tr_user'] = self::safeProfile($users[$matchedIdx]);
        $_SESSION['_last_activity'] = time();
        self::logAudit('login', 'Login berhasil', $needle, $dataDir);

        return ['ok' => true, 'user' => $_SESSION['tr_user']];
    }

    public static function currentUser(?string $dataDir = null): ?array
    {
        self::startSession($dataDir);
        $u = $_SESSION['tr_user'] ?? null;
        return is_array($u) && !empty($u['username']) ? $u : null;
    }

    public static function isAdmin(?array $user): bool
    {
        return is_array($user) && (($user['role'] ?? '') === 'admin');
    }

    public static function logout(?string $dataDir = null): void
    {
        self::startSession($dataDir);
        $user = self::currentUser($dataDir);
        if ($user !== null) {
            self::logAudit('logout', 'Logout dari Research Studio', (string) $user['username'], $dataDir);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', [
                'expires'  => time() - 3600,
                'path'     => '/teknoresearch/',
                'domain'   => '',
                'secure'   => tr_is_https(),
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
        }
        @session_destroy();
    }

    public static function checkRateLimit(string $bucket, int $maxHits, int $windowSeconds, ?string $dataDir = null): bool
    {
        $base = $dataDir ?? (TR_ROOT . '/data');
        AtomicStore::ensureDataStructure($base);
        $key = hash('sha256', $bucket . '|' . tr_client_ip());
        $file = $base . '/ratelimit/' . substr($key, 0, 32) . '.json';
        $now = time();
        $records = AtomicStore::readJson($file, []);
        $recent = [];
        if (is_array($records)) {
            foreach ($records as $ts) {
                $t = (int) $ts;
                if ($t > ($now - $windowSeconds)) {
                    $recent[] = $t;
                }
            }
        }
        if (count($recent) >= $maxHits) {
            return false;
        }
        $recent[] = $now;
        AtomicStore::writeJson($file, $recent);
        return true;
    }

    public static function logAudit(string $action, string $summary, string $actor = 'system', ?string $dataDir = null): void
    {
        $base = $dataDir ?? (TR_ROOT . '/data');
        AtomicStore::ensureDataStructure($base);
        $file = $base . '/audit_logs.json';
        $logs = AtomicStore::readJson($file, []);
        if (!is_array($logs)) {
            $logs = [];
        }
        array_unshift($logs, [
            'id'         => bin2hex(random_bytes(6)),
            'action'     => $action,
            'actor'      => $actor,
            'summary'    => $summary,
            'created_at' => date(DATE_ATOM),
        ]);
        $logs = array_slice($logs, 0, 200);
        AtomicStore::writeJson($file, $logs);
    }

    /**
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    public static function safeProfile(array $record): array
    {
        return [
            'user_id'       => (string) ($record['user_id'] ?? 'USR'),
            'username'      => (string) ($record['username'] ?? ''),
            'full_name'     => (string) ($record['full_name'] ?? ''),
            'role'          => (($record['role'] ?? '') === 'admin') ? 'admin' : 'editor',
            'active'        => !isset($record['active']) || (bool) $record['active'],
            'created_at'    => (string) ($record['created_at'] ?? ''),
            'last_login_at' => (string) ($record['last_login_at'] ?? ''),
        ];
    }
}
