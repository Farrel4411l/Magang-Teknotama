<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Thin Granular Multi-Tenant JSON REST API Router
 * Replaces legacy full-state overwrite with atomic, server-authoritative, RBAC-protected actions.
 */

require_once __DIR__ . '/bootstrap.php';

kasirkuSendSecurityHeaders(true);
kasirkuInitSession();

function apiSendJson(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function apiReadJsonBody(): array
{
    $raw = file_get_contents('php://input');
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $postMaxBytes = kasirkuParseIniBytes((string) ini_get('post_max_size'));

    if (($raw === false || trim($raw) === '') && $contentLength > 0 && $postMaxBytes > 0 && $contentLength > $postMaxBytes) {
        throw new KasirKuApiException(
            413,
            'Ukuran data yang dikirim melebihi batas server.',
            'err.payloadTooLarge'
        );
    }

    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        throw new KasirKuApiException(400, 'Invalid JSON payload.', 'err.validation');
    }
    return $decoded;
}

$action = trim((string) ($_GET['action'] ?? 'session'));

try {
    $pdo = kasirkuGetDb();
    $isMysql = kasirkuIsMysql();

    switch ($action) {
        case 'session':
            apiRequireMethod('GET');
            $flash = $_SESSION['auth_flash'] ?? null;
            if (isset($_GET['consumeFlash']) && $_GET['consumeFlash'] === '1' && $flash) {
                unset($_SESSION['auth_flash']);
            }
            $user = kasirkuCurrentUser();
            $stores = [];
            $activeStore = null;
            $activeStoreId = null;
            if ($user !== null) {
                $user = apiRequireAuth($pdo);
                $stores = apiEnsureUserHasStore($pdo, $isMysql, $user);
                $activeStore = apiResolveActiveStore($pdo, $isMysql, $user);
                $activeStoreId = $activeStore['id'];
            }
            $hasUsers = kasirkuCountUsers($pdo) > 0;
            apiSendJson(200, [
                'ok' => true,
                'driver' => $isMysql ? 'mysql' : 'sqlite',
                'csrfToken' => kasirkuCsrfToken(),
                'hasUsers' => $hasUsers,
                'registrationOpen' => kasirkuIsRegistrationOpen($pdo),
                'user' => $user,
                'stores' => $stores,
                'activeStoreId' => $activeStoreId,
                'activeStore' => $activeStore,
                'posMode' => kasirkuCurrentMode(),
                'flash' => is_array($flash) ? $flash : null,
            ]);

        case 'register':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $res = kasirkuRegisterUser($pdo, $isMysql, apiReadJsonBody());
            apiSendJson(201, array_merge(['ok' => true], $res));

        case 'login':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $res = kasirkuLoginUser($pdo, $isMysql, apiReadJsonBody());
            apiSendJson(200, array_merge(['ok' => true], $res));

        case 'logout':
            apiRequireMethod('POST');
            apiRequireCsrf();
            unset($_SESSION['user'], $_SESSION['store_id'], $_SESSION['pos_mode'], $_SESSION['auth_flash']);
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            apiSendJson(200, [
                'ok' => true,
                'csrfToken' => $_SESSION['csrf_token'],
            ]);

        case 'stores':
            apiRequireMethod('GET');
            $user = apiRequireAuth($pdo);
            $stores = apiEnsureUserHasStore($pdo, $isMysql, $user);
            $activeStore = apiResolveActiveStore($pdo, $isMysql, $user);
            apiSendJson(200, [
                'ok' => true,
                'stores' => $stores,
                'activeStoreId' => $activeStore['id'],
                'activeStore' => $activeStore,
            ]);

        case 'create_store':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $activeStore = apiResolveActiveStore($pdo, $isMysql, $user);
            // Only owners (or admins creating under owner flow — strictly owner) may add branches
            if (($activeStore['role'] ?? '') !== 'owner') {
                throw new KasirKuApiException(403, 'Hanya pemilik toko yang dapat membuat cabang baru.', 'err.forbiddenRole');
            }
            $body = apiReadJsonBody();
            $name = trim((string) ($body['name'] ?? ''));
            if (kasirkuStrLen($name) < 2) {
                throw new KasirKuApiException(400, 'Nama toko minimal 2 karakter.', 'err.validation');
            }
            $timezone = (string) ($body['timezone'] ?? 'Asia/Jakarta');
            $created = apiCreateStoreForUser($pdo, $isMysql, (int) $user['id'], $name, 'owner', $timezone);
            $_SESSION['store_id'] = $created['id'];
            apiSendJson(201, [
                'ok' => true,
                'store' => $created,
                'stores' => apiGetUserStores($pdo, $isMysql, (int) $user['id']),
                'activeStoreId' => $created['id'],
            ]);

        case 'select_store':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $storeId = trim((string) ($body['storeId'] ?? ''));
            if ($storeId === '') {
                throw new KasirKuApiException(400, 'Missing storeId.', 'err.validation');
            }
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $storeId);
            apiSendJson(200, [
                'ok' => true,
                'store' => $store,
                'stores' => apiGetUserStores($pdo, $isMysql, (int) $user['id']),
                'activeStoreId' => $store['id'],
            ]);

        case 'set_mode':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            if (!empty($body['storeId'])) {
                apiResolveActiveStore($pdo, $isMysql, $user, (string) $body['storeId']);
            }
            $rawMode = trim((string) ($body['mode'] ?? ''));
            if ($rawMode === '' || $rawMode === 'clear') {
                unset($_SESSION['pos_mode']);
                apiSendJson(200, ['ok' => true, 'posMode' => null]);
            }
            $mode = apiNormalizeMode($rawMode);
            $_SESSION['pos_mode'] = $mode;
            apiSendJson(200, ['ok' => true, 'posMode' => $mode]);

        case 'bootstrap_pos':
            apiRequireMethod('GET');
            $user = apiRequireAuth($pdo);
            $mode = apiNormalizeMode((string) ($_GET['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($_GET['storeId']) ? (string) $_GET['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            $_SESSION['pos_mode'] = $mode;
            apiSendJson(200, array_merge(['ok' => true], kasirkuBootstrapPos($pdo, $isMysql, $store, $mode)));

        case 'checkout':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $mode = apiNormalizeMode((string) ($body['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            $res = kasirkuCheckout($pdo, $isMysql, $user, $store, $mode, $body);
            $status = !empty($res['replayed']) ? 200 : 201;
            apiSendJson($status, array_merge(['ok' => true], $res));

        case 'void_transaction':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $mode = apiNormalizeMode((string) ($body['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            $res = kasirkuVoidTransaction($pdo, $isMysql, $user, $store, $mode, $body);
            apiSendJson(200, array_merge(['ok' => true], $res));

        case 'product_save':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $mode = apiNormalizeMode((string) ($body['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            $actor = kasirkuCut((string) ($user['displayName'] ?: $user['username']), 80);
            $res = kasirkuSaveProduct($pdo, $isMysql, $store, $mode, $body, $actor);
            apiSendJson(200, array_merge(['ok' => true], $res));

        case 'product_delete':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $mode = apiNormalizeMode((string) ($body['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            $res = kasirkuDeleteProduct($pdo, $isMysql, $store, $mode, $body);
            apiSendJson(200, array_merge(['ok' => true], $res));

        case 'restock_product':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $mode = apiNormalizeMode((string) ($body['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            $actor = kasirkuCut((string) ($user['displayName'] ?: $user['username']), 80);
            $res = kasirkuRestockProduct($pdo, $isMysql, $store, $mode, $body, $actor);
            apiSendJson(200, array_merge(['ok' => true], $res));

        case 'stock_movements':
            apiRequireMethod('GET');
            $user = apiRequireAuth($pdo);
            $mode = apiNormalizeMode((string) ($_GET['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($_GET['storeId']) ? (string) $_GET['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiRequireStoreRole($store, ['owner', 'admin']);
            apiSendJson(200, [
                'ok' => true,
                'store' => $store,
                'mode' => $mode,
                'movements' => apiListStockMovements($pdo, $isMysql, $store['id'], $mode, 150),
            ]);

        case 'category_add':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $mode = apiNormalizeMode((string) ($body['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiSendJson(200, array_merge(['ok' => true], kasirkuAddCategory($pdo, $isMysql, $store, $mode, $body)));

        case 'category_delete':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $mode = apiNormalizeMode((string) ($body['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiSendJson(200, array_merge(['ok' => true], kasirkuDeleteCategory($pdo, $isMysql, $store, $mode, $body)));

        case 'held_save':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $mode = apiNormalizeMode((string) ($body['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiSendJson(200, array_merge(['ok' => true], kasirkuSaveHeldOrder($pdo, $isMysql, $store, $mode, $body)));

        case 'held_delete':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $mode = apiNormalizeMode((string) ($body['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiSendJson(200, array_merge(['ok' => true], kasirkuDeleteHeldOrder($pdo, $store, $mode, $body)));

        case 'capital_save':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $mode = apiNormalizeMode((string) ($body['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiSendJson(200, array_merge(['ok' => true], kasirkuSaveDailyCapital($pdo, $isMysql, $user, $store, $mode, $body)));

        case 'settings_save':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $mode = apiNormalizeMode((string) ($body['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            $actor = kasirkuCut((string) ($user['displayName'] ?: $user['username']), 80);
            apiSendJson(200, array_merge(['ok' => true], kasirkuSaveSettingsSection($pdo, $isMysql, $store, $mode, $body, $actor)));

        case 'transactions_list':
            apiRequireMethod('GET');
            $user = apiRequireAuth($pdo);
            $mode = apiNormalizeMode((string) ($_GET['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($_GET['storeId']) ? (string) $_GET['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiSendJson(200, array_merge(['ok' => true], kasirkuListTransactions($pdo, $isMysql, $store, $mode, $_GET)));

        case 'reports_summary':
            apiRequireMethod('GET');
            $user = apiRequireAuth($pdo);
            $mode = apiNormalizeMode((string) ($_GET['mode'] ?? ($_SESSION['pos_mode'] ?? '')));
            $requestedStore = isset($_GET['storeId']) ? (string) $_GET['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiSendJson(200, array_merge(['ok' => true], kasirkuGetReportsSummary($pdo, $isMysql, $store, $mode, $_GET)));

        case 'staff_list':
            apiRequireMethod('GET');
            $user = apiRequireAuth($pdo);
            $requestedStore = isset($_GET['storeId']) ? (string) $_GET['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiRequireStoreRole($store, ['owner', 'admin']);
            apiSendJson(200, [
                'ok' => true,
                'store' => $store,
                'staff' => kasirkuListStoreStaff($pdo, $isMysql, $store['id']),
            ]);

        case 'staff_create':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiSendJson(201, array_merge(['ok' => true], kasirkuCreateStoreStaff($pdo, $isMysql, $user, $store, $body)));

        case 'staff_update':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiSendJson(200, array_merge(['ok' => true], kasirkuUpdateStoreStaff($pdo, $isMysql, $user, $store, $body)));

        case 'staff_remove':
            apiRequireMethod('POST');
            apiRequireCsrf();
            $user = apiRequireAuth($pdo);
            $body = apiReadJsonBody();
            $requestedStore = isset($body['storeId']) ? (string) $body['storeId'] : null;
            $store = apiResolveActiveStore($pdo, $isMysql, $user, $requestedStore);
            apiSendJson(200, array_merge(['ok' => true], kasirkuRemoveStoreStaff($pdo, $isMysql, $user, $store, $body)));

        default:
            throw new KasirKuApiException(404, 'Unknown API action.', 'err.notFound');
    }
} catch (KasirKuApiException $e) {
    $payload = [
        'ok' => false,
        'error' => $e->getMessage(),
    ];
    if ($e->getErrorKey() !== '') {
        $payload['errorKey'] = $e->getErrorKey();
    }
    foreach ($e->getExtra() as $k => $v) {
        $payload[$k] = $v;
    }
    apiSendJson($e->getHttpStatus(), $payload);
} catch (Throwable $e) {
    error_log(sprintf('[KasirKu][%s] %s in %s:%d', $action, $e->getMessage(), $e->getFile(), $e->getLine()));
    apiSendJson(500, [
        'ok' => false,
        'errorKey' => 'err.serverDb',
        'error' => 'Terjadi gangguan pada database server. Silakan hubungi administrator.',
    ]);
}
