<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Authentication, Rate Limiting, Store Context & RBAC
 */

class KasirKuApiException extends RuntimeException
{
    private int $httpStatus;
    private string $errorKey;
    private array $extra;

    public function __construct(int $httpStatus, string $message, string $errorKey = '', array $extra = [])
    {
        parent::__construct($message, $httpStatus);
        $this->httpStatus = $httpStatus;
        $this->errorKey = $errorKey;
        $this->extra = $extra;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function getErrorKey(): string
    {
        return $this->errorKey;
    }

    public function getExtra(): array
    {
        return $this->extra;
    }
}

const KASIRKU_DUMMY_BCRYPT_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

function kasirkuCountUsers(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
}

function kasirkuIsRegistrationOpen(PDO $pdo): bool
{
    $sec = kasirkuSecurityConfig();
    if ($sec['registration_mode'] === 'open_multitenant') {
        return true;
    }
    return kasirkuCountUsers($pdo) === 0;
}

function kasirkuCurrentUser(): ?array
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || empty($user['username'])) {
        return null;
    }
    return $user;
}

function kasirkuCurrentMode(): ?string
{
    $mode = $_SESSION['pos_mode'] ?? null;
    if (!is_string($mode) || !in_array($mode, KASIRKU_VALID_MODES, true)) {
        return null;
    }
    return $mode;
}

function kasirkuRequireAuthPage(): array
{
    $user = kasirkuCurrentUser();
    if ($user === null) {
        kasirkuRedirect('login.php');
    }
    try {
        $pdo = kasirkuGetDb();
        $stmt = $pdo->prepare('SELECT id, username, display_name, role, is_active FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) ($user['id'] ?? 0)]);
        $row = $stmt->fetch();
        if (!$row || ((int) ($row['is_active'] ?? 1)) !== 1) {
            unset($_SESSION['user'], $_SESSION['store_id'], $_SESSION['pos_mode']);
            kasirkuRedirect('login.php');
        }
        $synced = [
            'id' => (int) $row['id'],
            'username' => (string) $row['username'],
            'displayName' => (string) $row['display_name'],
            'role' => (string) $row['role'],
            'loggedInAt' => (string) ($user['loggedInAt'] ?? gmdate('c')),
        ];
        $_SESSION['user'] = $synced;
        return $synced;
    } catch (Throwable $e) {
        error_log('[KasirKu][page_auth] ' . $e->getMessage());
        return $user;
    }
}

function kasirkuRequireModeOrRedirect(): string
{
    $mode = kasirkuCurrentMode();
    if ($mode === null) {
        kasirkuRedirect('pilih-sistem.php');
    }
    return $mode;
}

function kasirkuRedirectIfAuthenticated(): void
{
    if (kasirkuCurrentUser() !== null) {
        $target = kasirkuCurrentMode() !== null ? 'kasir.php' : 'pilih-sistem.php';
        kasirkuRedirect($target);
    }
}

function apiRequireMethod(string $method): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== strtoupper($method)) {
        throw new KasirKuApiException(405, 'Method not allowed.', 'err.methodNotAllowed');
    }
}

function apiRequireCsrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        throw new KasirKuApiException(403, 'Invalid CSRF token.', 'err.csrfInvalid');
    }
}

function apiNormalizeMode(string $mode): string
{
    $clean = trim(strtolower($mode));
    if (!in_array($clean, KASIRKU_VALID_MODES, true)) {
        throw new KasirKuApiException(400, 'Invalid cashier system mode.', 'err.validation');
    }
    return $clean;
}

function apiRequireAuth(PDO $pdo): array
{
    $user = kasirkuCurrentUser();
    if ($user === null) {
        throw new KasirKuApiException(401, 'Authentication required.', 'err.authRequired');
    }

    $stmt = $pdo->prepare('SELECT id, username, display_name, role, is_active FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([(string) $user['username']]);
    $row = $stmt->fetch();
    if (!$row || ((int) ($row['is_active'] ?? 1)) !== 1) {
        unset($_SESSION['user'], $_SESSION['store_id'], $_SESSION['pos_mode']);
        throw new KasirKuApiException(401, 'Authentication required or account deactivated.', 'err.authRequired');
    }

    $synced = [
        'id' => (int) $row['id'],
        'username' => (string) $row['username'],
        'displayName' => (string) $row['display_name'],
        'role' => (string) $row['role'],
        'loggedInAt' => (string) ($user['loggedInAt'] ?? gmdate('c')),
    ];
    $_SESSION['user'] = $synced;
    return $synced;
}

function apiRequireStoreRole(array $store, array $allowedRoles): void
{
    $role = (string) ($store['role'] ?? '');
    if (!in_array($role, $allowedRoles, true)) {
        throw new KasirKuApiException(
            403,
            'Anda tidak memiliki izin untuk melakukan tindakan ini.',
            'err.forbiddenRole'
        );
    }
}

function kasirkuCheckRateLimit(PDO $pdo, bool $isMysql, string $rateKey, int $windowSeconds): void
{
    $stmt = $pdo->prepare('SELECT attempts, first_attempt_at, locked_until FROM auth_rate_limits WHERE rate_key = ? LIMIT 1');
    $stmt->execute([$rateKey]);
    $row = $stmt->fetch();
    if (!$row) {
        return;
    }

    $lockedUntilRaw = trim((string) ($row['locked_until'] ?? ''));
    if ($lockedUntilRaw === '') {
        return;
    }

    $lockedTs = strtotime($isMysql ? ($lockedUntilRaw . ' UTC') : $lockedUntilRaw);
    $now = time();
    if ($lockedTs !== false && $lockedTs > $now) {
        $retryAfter = max(1, $lockedTs - $now);
        throw new KasirKuApiException(
            429,
            'Terlalu banyak percobaan gagal. Silakan coba lagi beberapa saat lagi.',
            'auth.rateLimited',
            ['retryAfterSeconds' => $retryAfter]
        );
    }

    // Lock expired -> reset stale entry
    if ($lockedTs !== false && $lockedTs <= $now) {
        $pdo->prepare('DELETE FROM auth_rate_limits WHERE rate_key = ?')->execute([$rateKey]);
    }
}

function kasirkuRecordRateFailure(PDO $pdo, bool $isMysql, string $rateKey, int $maxAttempts, int $windowSeconds): void
{
    $now = time();
    $nowDb = $isMysql ? gmdate('Y-m-d H:i:s', $now) : gmdate('c', $now);

    $stmt = $pdo->prepare('SELECT attempts, first_attempt_at, locked_until FROM auth_rate_limits WHERE rate_key = ? LIMIT 1');
    $stmt->execute([$rateKey]);
    $row = $stmt->fetch();

    if (!$row) {
        $attempts = 1;
        $firstDb = $nowDb;
    } else {
        $firstRaw = trim((string) ($row['first_attempt_at'] ?? ''));
        $firstTs = strtotime($isMysql ? ($firstRaw . ' UTC') : $firstRaw);
        if ($firstTs === false || ($now - $firstTs) > $windowSeconds) {
            $attempts = 1;
            $firstDb = $nowDb;
        } else {
            $attempts = ((int) $row['attempts']) + 1;
            $firstDb = $firstRaw;
        }
    }

    $lockedUntilDb = $attempts >= $maxAttempts
        ? ($isMysql ? gmdate('Y-m-d H:i:s', $now + $windowSeconds) : gmdate('c', $now + $windowSeconds))
        : null;

    if ($isMysql) {
        $upsert = $pdo->prepare(
            'INSERT INTO auth_rate_limits (rate_key, attempts, first_attempt_at, locked_until, updated_at)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               attempts = VALUES(attempts),
               first_attempt_at = VALUES(first_attempt_at),
               locked_until = VALUES(locked_until),
               updated_at = VALUES(updated_at)'
        );
        $upsert->execute([$rateKey, $attempts, $firstDb, $lockedUntilDb, $nowDb]);
    } else {
        $upsert = $pdo->prepare(
            'INSERT INTO auth_rate_limits (rate_key, attempts, first_attempt_at, locked_until, updated_at)
             VALUES (?, ?, ?, ?, ?)
             ON CONFLICT(rate_key) DO UPDATE SET
               attempts = excluded.attempts,
               first_attempt_at = excluded.first_attempt_at,
               locked_until = excluded.locked_until,
               updated_at = excluded.updated_at'
        );
        $upsert->execute([$rateKey, $attempts, $firstDb, $lockedUntilDb, $nowDb]);
    }
}

function kasirkuClearRateLimit(PDO $pdo, string $rateKey): void
{
    $pdo->prepare('DELETE FROM auth_rate_limits WHERE rate_key = ?')->execute([$rateKey]);
}

function kasirkuRegisterUser(PDO $pdo, bool $isMysql, array $body): array
{
    $sec = kasirkuSecurityConfig();
    $ip = kasirkuClientIp();
    $rateKey = 'reg:ip:' . $ip;
    kasirkuCheckRateLimit($pdo, $isMysql, $rateKey, $sec['login_lockout_seconds']);

    $displayName = trim((string) ($body['fullName'] ?? ''));
    $username = strtolower(trim((string) ($body['username'] ?? '')));
    $password = (string) ($body['password'] ?? '');
    $storeName = trim((string) ($body['storeName'] ?? ''));

    if ($displayName === '' || $username === '' || $password === '') {
        throw new KasirKuApiException(400, 'Lengkapi semua kolom terlebih dahulu.', 'reg.errRequired');
    }
    if (kasirkuStrLen($displayName) < 2) {
        throw new KasirKuApiException(400, 'Nama lengkap minimal 2 karakter.', 'reg.errNameShort');
    }
    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $username)) {
        throw new KasirKuApiException(400, 'Format username tidak valid.', 'reg.errUsernameFormat');
    }
    if (kasirkuStrLen($password) < $sec['password_min_length'] || strlen($password) > 72) {
        throw new KasirKuApiException(
            400,
            'Password minimal ' . $sec['password_min_length'] . ' karakter.',
            'reg.errPwdShort'
        );
    }

    $gotLock = 0;
    if ($isMysql) {
        $gotLock = (int) $pdo->query("SELECT COALESCE(GET_LOCK('kasirku_init_user', 5), 0)")->fetchColumn();
    }

    kasirkuBeginTx($pdo, $isMysql);
    try {
        $existingUsers = kasirkuCountUsers($pdo);
        $isFirstUser = $existingUsers === 0;

        if (!$isFirstUser && $sec['registration_mode'] !== 'open_multitenant') {
            kasirkuRollbackTx($pdo, $isMysql);
            throw new KasirKuApiException(
                403,
                'Pendaftaran akun baru ditutup. Hubungi pemilik toko untuk dibuatkan akun kasir.',
                'reg.errClosed'
            );
        }

        $exists = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
        $exists->execute([$username]);
        if ($exists->fetchColumn()) {
            kasirkuRollbackTx($pdo, $isMysql);
            kasirkuRecordRateFailure($pdo, $isMysql, $rateKey, 10, $sec['login_lockout_seconds']);
            throw new KasirKuApiException(409, 'Username sudah digunakan.', 'reg.errTaken');
        }

        $userRole = $isFirstUser ? 'admin' : 'owner';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $safeName = kasirkuCut($displayName, 50);
        $nowDb = kasirkuToDbDateTime(null, $isMysql);

        $ins = $pdo->prepare(
            'INSERT INTO users (username, password_hash, display_name, role, is_active, created_by_user_id, created_at)
             VALUES (?, ?, ?, ?, 1, NULL, ?)'
        );
        $ins->execute([$username, $hash, $safeName, $userRole, $nowDb]);
        $userId = (int) $pdo->lastInsertId();

        $initialStoreName = $storeName !== '' ? $storeName : ('Toko ' . $safeName);
        $firstStore = apiCreateStoreForUser($pdo, $isMysql, $userId, $initialStoreName, 'owner');

        kasirkuCommitTx($pdo, $isMysql);
    } catch (KasirKuApiException $e) {
        if ($isMysql && $gotLock === 1) {
            $pdo->query("SELECT RELEASE_LOCK('kasirku_init_user')");
        }
        throw $e;
    } catch (Throwable $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        if ($isMysql && $gotLock === 1) {
            $pdo->query("SELECT RELEASE_LOCK('kasirku_init_user')");
        }
        throw $e;
    }

    if ($isMysql && $gotLock === 1) {
        $pdo->query("SELECT RELEASE_LOCK('kasirku_init_user')");
    }

    kasirkuClearRateLimit($pdo, $rateKey);
    $_SESSION['auth_flash'] = ['type' => 'registered', 'username' => $username];

    return [
        'hasUsers' => true,
        'registrationOpen' => $sec['registration_mode'] === 'open_multitenant',
        'user' => [
            'id' => $userId,
            'username' => $username,
            'displayName' => $safeName,
            'role' => $userRole,
        ],
        'store' => $firstStore,
    ];
}

function kasirkuLoginUser(PDO $pdo, bool $isMysql, array $body): array
{
    $sec = kasirkuSecurityConfig();
    $ip = kasirkuClientIp();
    $username = strtolower(trim((string) ($body['username'] ?? '')));
    $password = (string) ($body['password'] ?? '');

    $ipKey = 'login:ip:' . $ip;
    $acctKey = 'login:acct:' . $username . '|' . $ip;

    kasirkuCheckRateLimit($pdo, $isMysql, $ipKey, $sec['login_lockout_seconds']);
    if ($username !== '') {
        kasirkuCheckRateLimit($pdo, $isMysql, $acctKey, $sec['login_lockout_seconds']);
    }

    if ($username === '' || $password === '') {
        kasirkuRecordRateFailure($pdo, $isMysql, $ipKey, $sec['login_max_attempts'] * 4, $sec['login_lockout_seconds']);
        throw new KasirKuApiException(401, 'Username atau password salah.', 'auth.invalidErr');
    }

    $stmt = $pdo->prepare(
        'SELECT id, username, password_hash, display_name, role, is_active FROM users WHERE username = ? LIMIT 1'
    );
    $stmt->execute([$username]);
    $row = $stmt->fetch();

    if (!$row) {
        // Shield against timing-based username enumeration
        password_verify($password, KASIRKU_DUMMY_BCRYPT_HASH);
        kasirkuRecordRateFailure($pdo, $isMysql, $ipKey, $sec['login_max_attempts'] * 4, $sec['login_lockout_seconds']);
        kasirkuRecordRateFailure($pdo, $isMysql, $acctKey, $sec['login_max_attempts'], $sec['login_lockout_seconds']);
        throw new KasirKuApiException(401, 'Username atau password salah.', 'auth.invalidErr');
    }

    if (((int) ($row['is_active'] ?? 1)) !== 1) {
        kasirkuRecordRateFailure($pdo, $isMysql, $ipKey, $sec['login_max_attempts'] * 4, $sec['login_lockout_seconds']);
        kasirkuRecordRateFailure($pdo, $isMysql, $acctKey, $sec['login_max_attempts'], $sec['login_lockout_seconds']);
        throw new KasirKuApiException(403, 'Akun Anda telah dinonaktifkan oleh pemilik toko.', 'auth.accountDisabled');
    }

    if (!password_verify($password, (string) $row['password_hash'])) {
        kasirkuRecordRateFailure($pdo, $isMysql, $ipKey, $sec['login_max_attempts'] * 4, $sec['login_lockout_seconds']);
        kasirkuRecordRateFailure($pdo, $isMysql, $acctKey, $sec['login_max_attempts'], $sec['login_lockout_seconds']);
        throw new KasirKuApiException(401, 'Username atau password salah.', 'auth.invalidErr');
    }

    kasirkuClearRateLimit($pdo, $acctKey);

    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    unset($_SESSION['auth_flash'], $_SESSION['pos_mode'], $_SESSION['store_id']);

    $userSession = [
        'id' => (int) $row['id'],
        'username' => (string) $row['username'],
        'displayName' => (string) $row['display_name'],
        'role' => (string) $row['role'],
        'loggedInAt' => gmdate('c'),
    ];
    $_SESSION['user'] = $userSession;

    $stores = apiEnsureUserHasStore($pdo, $isMysql, $userSession);
    $activeStore = apiResolveActiveStore($pdo, $isMysql, $userSession);

    return [
        'csrfToken' => $_SESSION['csrf_token'],
        'user' => $userSession,
        'stores' => $stores,
        'activeStoreId' => $activeStore['id'],
        'activeStore' => $activeStore,
        'posMode' => null,
    ];
}
