<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Store Tenancy, Branch Switching & Staff Management Service
 */

function apiCreateStoreForUser(
    PDO $pdo,
    bool $isMysql,
    int $userId,
    string $storeName,
    string $memberRole = 'owner',
    string $timezone = 'Asia/Jakarta'
): array {
    $cleanName = trim($storeName);
    if ($cleanName === '') {
        $cleanName = 'Toko Saya';
    }
    $cleanName = kasirkuCut($cleanName, 60);
    $safeTz = kasirkuNormalizeTimezone($timezone);
    $safeRole = in_array($memberRole, KASIRKU_VALID_STORE_ROLES, true) ? $memberRole : 'owner';

    $storeId = 'st_' . bin2hex(random_bytes(6));
    $nowDb = kasirkuToDbDateTime(null, $isMysql);

    $startedTx = false;
    if (!$isMysql) {
        // SQLite PDO::inTransaction() tracks PDO::beginTransaction(), not raw BEGIN IMMEDIATE.
        // Callers control SQLite outer transactions directly.
        $startedTx = false;
    } elseif (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $startedTx = true;
    }

    try {
        $insStore = $pdo->prepare(
            'INSERT INTO stores (id, name, owner_user_id, timezone, created_at) VALUES (?, ?, ?, ?, ?)'
        );
        $insStore->execute([$storeId, $cleanName, $userId, $safeTz, $nowDb]);

        $insMember = $pdo->prepare(
            'INSERT INTO store_members (store_id, user_id, role, created_at) VALUES (?, ?, ?, ?)'
        );
        $insMember->execute([$storeId, $userId, $safeRole, $nowDb]);

        if ($startedTx) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'id' => $storeId,
        'name' => $cleanName,
        'role' => $safeRole,
        'timezone' => $safeTz,
        'createdAt' => kasirkuToIsoDateTime($nowDb, $isMysql),
    ];
}

function apiGetUserStores(PDO $pdo, bool $isMysql, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT s.id, s.name, s.timezone, s.created_at, sm.role
         FROM stores s
         INNER JOIN store_members sm ON sm.store_id = s.id
         WHERE sm.user_id = ?
         ORDER BY s.created_at ASC, s.id ASC'
    );
    $stmt->execute([$userId]);
    $stores = [];
    foreach ($stmt->fetchAll() as $row) {
        $stores[] = [
            'id' => (string) $row['id'],
            'name' => (string) $row['name'],
            'role' => (string) $row['role'],
            'timezone' => kasirkuNormalizeTimezone((string) ($row['timezone'] ?? 'Asia/Jakarta')),
            'createdAt' => kasirkuToIsoDateTime((string) $row['created_at'], $isMysql),
        ];
    }
    return $stores;
}

function apiEnsureUserHasStore(PDO $pdo, bool $isMysql, array $user): array
{
    $stores = apiGetUserStores($pdo, $isMysql, (int) $user['id']);
    if (count($stores) === 0) {
        $fallbackName = 'Toko ' . trim((string) ($user['displayName'] ?: $user['username']));
        $stores[] = apiCreateStoreForUser($pdo, $isMysql, (int) $user['id'], $fallbackName, 'owner');
    }
    return $stores;
}

function apiFindUserStore(PDO $pdo, bool $isMysql, int $userId, string $storeId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT s.id, s.name, s.timezone, s.created_at, sm.role
         FROM stores s
         INNER JOIN store_members sm ON sm.store_id = s.id
         WHERE s.id = ? AND sm.user_id = ?
         LIMIT 1'
    );
    $stmt->execute([$storeId, $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    return [
        'id' => (string) $row['id'],
        'name' => (string) $row['name'],
        'role' => (string) $row['role'],
        'timezone' => kasirkuNormalizeTimezone((string) ($row['timezone'] ?? 'Asia/Jakarta')),
        'createdAt' => kasirkuToIsoDateTime((string) $row['created_at'], $isMysql),
    ];
}

function apiResolveActiveStore(PDO $pdo, bool $isMysql, array $user, ?string $requestedStoreId = null): array
{
    $userId = (int) $user['id'];

    if ($requestedStoreId !== null && trim($requestedStoreId) !== '') {
        $cleanId = trim($requestedStoreId);
        if (!preg_match('/^[a-zA-Z0-9_-]{3,40}$/', $cleanId)) {
            throw new KasirKuApiException(400, 'Invalid store identifier.', 'err.validation');
        }
        $store = apiFindUserStore($pdo, $isMysql, $userId, $cleanId);
        if (!$store) {
            throw new KasirKuApiException(403, 'Store not found or access denied.', 'err.forbiddenRole');
        }
        $_SESSION['store_id'] = $store['id'];
        return $store;
    }

    $sessionStoreId = isset($_SESSION['store_id']) && is_string($_SESSION['store_id'])
        ? trim($_SESSION['store_id'])
        : '';

    if ($sessionStoreId !== '' && preg_match('/^[a-zA-Z0-9_-]{3,40}$/', $sessionStoreId)) {
        $store = apiFindUserStore($pdo, $isMysql, $userId, $sessionStoreId);
        if ($store) {
            return $store;
        }
    }

    $stores = apiEnsureUserHasStore($pdo, $isMysql, $user);
    $first = $stores[0];
    $_SESSION['store_id'] = $first['id'];
    return $first;
}

function kasirkuListStoreStaff(PDO $pdo, bool $isMysql, string $storeId): array
{
    $stmt = $pdo->prepare(
        'SELECT u.id, u.username, u.display_name, u.is_active, u.created_at, sm.role AS store_role
         FROM store_members sm
         INNER JOIN users u ON u.id = sm.user_id
         WHERE sm.store_id = ?
         ORDER BY CASE sm.role WHEN \'owner\' THEN 1 WHEN \'admin\' THEN 2 ELSE 3 END, u.id ASC'
    );
    $stmt->execute([$storeId]);

    $list = [];
    foreach ($stmt->fetchAll() as $r) {
        $list[] = [
            'id' => (int) $r['id'],
            'username' => (string) $r['username'],
            'displayName' => (string) $r['display_name'],
            'role' => (string) $r['store_role'],
            'isActive' => ((int) ($r['is_active'] ?? 1)) === 1,
            'createdAt' => kasirkuToIsoDateTime((string) $r['created_at'], $isMysql),
        ];
    }
    return $list;
}

function kasirkuCreateStoreStaff(PDO $pdo, bool $isMysql, array $actor, array $store, array $body): array
{
    apiRequireStoreRole($store, ['owner', 'admin']);
    $sec = kasirkuSecurityConfig();

    $displayName = trim((string) ($body['displayName'] ?? ''));
    $username = strtolower(trim((string) ($body['username'] ?? '')));
    $password = (string) ($body['password'] ?? '');
    $role = strtolower(trim((string) ($body['role'] ?? 'cashier')));

    if (!in_array($role, ['cashier', 'admin'], true)) {
        throw new KasirKuApiException(400, 'Peran staf tidak valid.', 'staff.errInvalidRole');
    }
    if ($store['role'] === 'admin' && $role !== 'cashier') {
        throw new KasirKuApiException(403, 'Admin hanya dapat menambahkan akun kasir.', 'err.forbiddenRole');
    }
    if ($displayName === '' || $username === '' || $password === '') {
        throw new KasirKuApiException(400, 'Lengkapi nama, username, dan password staf.', 'staff.errRequired');
    }
    if (kasirkuStrLen($displayName) < 2) {
        throw new KasirKuApiException(400, 'Nama staf minimal 2 karakter.', 'reg.errNameShort');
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

    kasirkuBeginTx($pdo, $isMysql);
    try {
        $exists = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
        $exists->execute([$username]);
        if ($exists->fetchColumn()) {
            kasirkuRollbackTx($pdo, $isMysql);
            throw new KasirKuApiException(409, 'Username sudah digunakan.', 'reg.errTaken');
        }

        $nowDb = kasirkuToDbDateTime(null, $isMysql);
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $safeName = kasirkuCut($displayName, 50);

        $insUser = $pdo->prepare(
            'INSERT INTO users (username, password_hash, display_name, role, is_active, created_by_user_id, created_at)
             VALUES (?, ?, ?, ?, 1, ?, ?)'
        );
        $insUser->execute([$username, $hash, $safeName, $role, (int) $actor['id'], $nowDb]);
        $newUserId = (int) $pdo->lastInsertId();

        $insMem = $pdo->prepare(
            'INSERT INTO store_members (store_id, user_id, role, created_at) VALUES (?, ?, ?, ?)'
        );
        $insMem->execute([$store['id'], $newUserId, $role, $nowDb]);

        kasirkuCommitTx($pdo, $isMysql);
    } catch (KasirKuApiException $e) {
        throw $e;
    } catch (Throwable $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    }

    return [
        'staff' => kasirkuListStoreStaff($pdo, $isMysql, $store['id']),
        'createdId' => $newUserId,
    ];
}

function kasirkuUpdateStoreStaff(PDO $pdo, bool $isMysql, array $actor, array $store, array $body): array
{
    apiRequireStoreRole($store, ['owner', 'admin']);
    $sec = kasirkuSecurityConfig();

    $targetUserId = (int) ($body['userId'] ?? 0);
    if ($targetUserId <= 0) {
        throw new KasirKuApiException(400, 'ID staf tidak valid.', 'err.validation');
    }

    $stmt = $pdo->prepare(
        'SELECT u.id, u.display_name, u.is_active, sm.role AS store_role
         FROM store_members sm
         INNER JOIN users u ON u.id = sm.user_id
         WHERE sm.store_id = ? AND sm.user_id = ?
         LIMIT 1'
    );
    $stmt->execute([$store['id'], $targetUserId]);
    $target = $stmt->fetch();
    if (!$target) {
        throw new KasirKuApiException(404, 'Staf tidak ditemukan di toko ini.', 'staff.errNotFound');
    }

    $targetRole = (string) $target['store_role'];
    if ($store['role'] === 'admin' && $targetRole !== 'cashier') {
        throw new KasirKuApiException(403, 'Admin hanya dapat mengelola akun kasir.', 'err.forbiddenRole');
    }

    $newDisplayName = array_key_exists('displayName', $body)
        ? trim((string) $body['displayName'])
        : (string) $target['display_name'];
    if (kasirkuStrLen($newDisplayName) < 2) {
        throw new KasirKuApiException(400, 'Nama staf minimal 2 karakter.', 'reg.errNameShort');
    }

    $newRole = array_key_exists('role', $body)
        ? strtolower(trim((string) $body['role']))
        : $targetRole;
    if (!in_array($newRole, KASIRKU_VALID_STORE_ROLES, true)) {
        throw new KasirKuApiException(400, 'Peran staf tidak valid.', 'staff.errInvalidRole');
    }
    if ($store['role'] === 'admin' && $newRole !== 'cashier') {
        throw new KasirKuApiException(403, 'Admin tidak dapat menaikkan peran staf.', 'err.forbiddenRole');
    }

    $newIsActive = array_key_exists('isActive', $body)
        ? (!empty($body['isActive']) ? 1 : 0)
        : (int) ($target['is_active'] ?? 1);

    // Protect last active owner of the store
    if ($targetRole === 'owner' && ($newRole !== 'owner' || $newIsActive !== 1)) {
        $ownerCountStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM store_members sm
             INNER JOIN users u ON u.id = sm.user_id
             WHERE sm.store_id = ? AND sm.role = 'owner' AND u.is_active = 1"
        );
        $ownerCountStmt->execute([$store['id']]);
        if ((int) $ownerCountStmt->fetchColumn() <= 1) {
            throw new KasirKuApiException(422, 'Toko harus memiliki minimal 1 pemilik aktif.', 'staff.errLastOwner');
        }
    }

    $newPassword = isset($body['password']) ? (string) $body['password'] : '';
    if ($newPassword !== '' && (kasirkuStrLen($newPassword) < $sec['password_min_length'] || strlen($newPassword) > 72)) {
        throw new KasirKuApiException(
            400,
            'Password minimal ' . $sec['password_min_length'] . ' karakter.',
            'reg.errPwdShort'
        );
    }

    kasirkuBeginTx($pdo, $isMysql);
    try {
        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET display_name = ?, is_active = ?, password_hash = ? WHERE id = ?')
                ->execute([kasirkuCut($newDisplayName, 50), $newIsActive, $hash, $targetUserId]);
        } else {
            $pdo->prepare('UPDATE users SET display_name = ?, is_active = ? WHERE id = ?')
                ->execute([kasirkuCut($newDisplayName, 50), $newIsActive, $targetUserId]);
        }

        $pdo->prepare('UPDATE store_members SET role = ? WHERE store_id = ? AND user_id = ?')
            ->execute([$newRole, $store['id'], $targetUserId]);

        kasirkuCommitTx($pdo, $isMysql);
    } catch (Throwable $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    }

    return ['staff' => kasirkuListStoreStaff($pdo, $isMysql, $store['id'])];
}

function kasirkuRemoveStoreStaff(PDO $pdo, bool $isMysql, array $actor, array $store, array $body): array
{
    apiRequireStoreRole($store, ['owner']);
    $targetUserId = (int) ($body['userId'] ?? 0);
    if ($targetUserId <= 0) {
        throw new KasirKuApiException(400, 'ID staf tidak valid.', 'err.validation');
    }

    $stmt = $pdo->prepare('SELECT role FROM store_members WHERE store_id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$store['id'], $targetUserId]);
    $role = $stmt->fetchColumn();
    if ($role === false) {
        throw new KasirKuApiException(404, 'Staf tidak ditemukan di toko ini.', 'staff.errNotFound');
    }
    if ((string) $role === 'owner') {
        $ownerCount = $pdo->prepare("SELECT COUNT(*) FROM store_members WHERE store_id = ? AND role = 'owner'");
        $ownerCount->execute([$store['id']]);
        if ((int) $ownerCount->fetchColumn() <= 1) {
            throw new KasirKuApiException(422, 'Pemilik terakhir tidak dapat dihapus dari toko.', 'staff.errLastOwner');
        }
    }

    $pdo->prepare('DELETE FROM store_members WHERE store_id = ? AND user_id = ?')->execute([$store['id'], $targetUserId]);
    // Also deactivate orphan cashier accounts created solely for this store
    $otherStores = $pdo->prepare('SELECT COUNT(*) FROM store_members WHERE user_id = ?');
    $otherStores->execute([$targetUserId]);
    if ((int) $otherStores->fetchColumn() === 0 && $targetUserId !== (int) $actor['id']) {
        $pdo->prepare('UPDATE users SET is_active = 0 WHERE id = ?')->execute([$targetUserId]);
    }

    return ['staff' => kasirkuListStoreStaff($pdo, $isMysql, $store['id'])];
}
