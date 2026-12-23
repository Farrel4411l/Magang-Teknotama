<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Catalog, Category, Atomic Restock & Stock Ledger Service
 */

const KASIRKU_VALID_STOCK_REASONS = ['initial', 'restock', 'adjustment', 'sale', 'void'];
const KASIRKU_MAX_MONEY = 1000000000;
const KASIRKU_MAX_STOCK = 10000000;
const KASIRKU_MAX_RESTOCK_QTY = 1000000;

function apiRecordStockMovements(PDO $pdo, bool $isMysql, string $storeId, string $mode, array $events, string $actor): void
{
    if (count($events) === 0) {
        return;
    }
    $ins = $pdo->prepare(
        'INSERT INTO stock_movements (id, store_id, mode, product_id, product_name, delta, stock_before, stock_after, reason, note, actor, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($events as $ev) {
        if (!is_array($ev) || empty($ev['productId'])) {
            continue;
        }
        $reason = (string) ($ev['reason'] ?? 'adjustment');
        if (!in_array($reason, KASIRKU_VALID_STOCK_REASONS, true)) {
            $reason = 'adjustment';
        }
        $ins->execute([
            'sm_' . bin2hex(random_bytes(8)),
            $storeId,
            $mode,
            kasirkuCut((string) $ev['productId'], 80),
            kasirkuCut((string) ($ev['productName'] ?? ''), 120),
            (int) ($ev['delta'] ?? 0),
            max(0, (int) ($ev['stockBefore'] ?? 0)),
            max(0, (int) ($ev['stockAfter'] ?? 0)),
            $reason,
            kasirkuCut((string) ($ev['note'] ?? ''), 160),
            kasirkuCut($actor, 80),
            kasirkuToDbDateTime(isset($ev['createdAt']) ? (string) $ev['createdAt'] : null, $isMysql),
        ]);
    }
}

function apiListStockMovements(PDO $pdo, bool $isMysql, string $storeId, string $mode, int $limit = 120): array
{
    $safeLimit = max(1, min(300, $limit));
    $stmt = $pdo->prepare(
        'SELECT id, product_id, product_name, delta, stock_before, stock_after, reason, note, actor, created_at
         FROM stock_movements
         WHERE store_id = ? AND mode = ?
         ORDER BY created_at DESC, id DESC
         LIMIT ?'
    );
    $stmt->bindValue(1, $storeId, PDO::PARAM_STR);
    $stmt->bindValue(2, $mode, PDO::PARAM_STR);
    $stmt->bindValue(3, $safeLimit, PDO::PARAM_INT);
    $stmt->execute();

    return array_map(static function (array $r) use ($isMysql): array {
        return [
            'id' => (string) $r['id'],
            'productId' => (string) $r['product_id'],
            'productName' => (string) $r['product_name'],
            'delta' => (int) $r['delta'],
            'stockBefore' => (int) $r['stock_before'],
            'stockAfter' => (int) $r['stock_after'],
            'reason' => (string) $r['reason'],
            'note' => (string) $r['note'],
            'actor' => (string) $r['actor'],
            'createdAt' => kasirkuToIsoDateTime((string) $r['created_at'], $isMysql),
        ];
    }, $stmt->fetchAll());
}

function kasirkuLoadProducts(PDO $pdo, string $storeId, string $mode): array
{
    $stmt = $pdo->prepare(
        'SELECT id, sku, name, category, cost, price, stock, unit, photo
         FROM products
         WHERE store_id = ? AND mode = ?
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([$storeId, $mode]);

    return array_map(static function (array $r) use ($storeId): array {
        $photo = (string) $r['photo'];
        if ($photo !== '' && !kasirkuIsLocalUploadPath($photo, $storeId)) {
            if (!preg_match('#^data:image/(jpeg|png|webp);base64,#i', $photo)) {
                $photo = '';
            }
        }
        return [
            'id' => (string) $r['id'],
            'sku' => (string) $r['sku'],
            'name' => (string) $r['name'],
            'category' => (string) $r['category'],
            'cost' => max(0, (int) $r['cost']),
            'price' => max(0, (int) $r['price']),
            'stock' => max(0, (int) $r['stock']),
            'unit' => (string) $r['unit'],
            'photo' => $photo,
        ];
    }, $stmt->fetchAll());
}

function kasirkuLoadCategories(PDO $pdo, string $storeId, string $mode): array
{
    $stmt = $pdo->prepare('SELECT name FROM categories WHERE store_id = ? AND mode = ? ORDER BY name ASC');
    $stmt->execute([$storeId, $mode]);
    return array_map(static function (array $r): string {
        return (string) $r['name'];
    }, $stmt->fetchAll());
}

function kasirkuParseBoundedInt($value, int $min, int $max, string $errMsg, string $errKey = 'err.validation'): int
{
    if (is_bool($value) || is_array($value) || is_object($value)) {
        throw new KasirKuApiException(422, $errMsg, $errKey);
    }
    if (is_int($value)) {
        $parsed = $value;
    } elseif (is_float($value) && is_finite($value) && floor($value) === $value) {
        $parsed = (int) $value;
    } elseif (is_string($value) && preg_match('/^-?\d+$/', trim($value))) {
        $num = trim($value);
        if (strlen(ltrim($num, '-')) > 15) {
            throw new KasirKuApiException(422, $errMsg, $errKey);
        }
        $parsed = (int) $num;
    } else {
        throw new KasirKuApiException(422, $errMsg, $errKey);
    }

    if ($parsed < $min || $parsed > $max) {
        throw new KasirKuApiException(422, $errMsg, $errKey);
    }
    return $parsed;
}

function kasirkuSaveProduct(PDO $pdo, bool $isMysql, array $store, string $mode, array $body, string $actor): array
{
    apiRequireStoreRole($store, ['owner', 'admin']);
    $storeId = $store['id'];

    $id = trim((string) ($body['id'] ?? ''));
    $sku = strtoupper(kasirkuCut(trim((string) ($body['sku'] ?? '')), 40));
    $name = kasirkuCut(trim((string) ($body['name'] ?? '')), 120);
    $category = kasirkuCut(trim((string) ($body['category'] ?? '')), 60);
    $unit = kasirkuCut(trim((string) ($body['unit'] ?? 'pcs')), 30);
    if ($unit === '') {
        $unit = 'pcs';
    }

    if ($sku === '' || $name === '') {
        throw new KasirKuApiException(400, 'SKU dan Nama Produk wajib diisi.', 'prod.reqFieldsErr');
    }
    if ($category === '') {
        throw new KasirKuApiException(400, 'Kategori produk wajib diisi.', 'prod.reqCategoryErr');
    }

    $cost = kasirkuParseBoundedInt($body['cost'] ?? 0, 0, KASIRKU_MAX_MONEY, 'Harga modal tidak valid.');
    $price = kasirkuParseBoundedInt($body['price'] ?? 0, 0, KASIRKU_MAX_MONEY, 'Harga jual tidak valid.');
    $stock = kasirkuParseBoundedInt($body['stock'] ?? 0, 0, KASIRKU_MAX_STOCK, 'Jumlah stok tidak valid (0–10.000.000).');
    $incomingPhoto = is_string($body['photo'] ?? null) ? (string) $body['photo'] : '';

    $newPhotoPath = '';
    $savedProduct = null;
    $nowDb = kasirkuToDbDateTime(null, $isMysql);

    kasirkuBeginTx($pdo, $isMysql);
    try {
        // Enforce case-insensitive SKU uniqueness within (store_id, mode)
        $dupStmt = $pdo->prepare(
            'SELECT id FROM products WHERE store_id = ? AND mode = ? AND UPPER(sku) = UPPER(?) LIMIT 1'
        );
        $dupStmt->execute([$storeId, $mode, $sku]);
        $dupId = $dupStmt->fetchColumn();
        if ($dupId !== false && (string) $dupId !== $id) {
            kasirkuRollbackTx($pdo, $isMysql);
            throw new KasirKuApiException(409, 'Kode SKU sudah digunakan produk lain.', 'prod.dupSkuErr');
        }

        // Canonicalize category name case-insensitively
        $catRows = $pdo->prepare('SELECT name FROM categories WHERE store_id = ? AND mode = ?');
        $catRows->execute([$storeId, $mode]);
        $finalCategory = $category;
        $catExists = false;
        foreach ($catRows->fetchAll() as $cr) {
            if (strtolower((string) $cr['name']) === strtolower($category)) {
                $finalCategory = (string) $cr['name'];
                $catExists = true;
                break;
            }
        }
        if (!$catExists) {
            $sqlCat = $isMysql
                ? 'INSERT IGNORE INTO categories (store_id, mode, name) VALUES (?, ?, ?)'
                : 'INSERT OR IGNORE INTO categories (store_id, mode, name) VALUES (?, ?, ?)';
            $pdo->prepare($sqlCat)->execute([$storeId, $mode, $finalCategory]);
        }

        if ($id !== '') {
            $selSql = $isMysql
                ? 'SELECT id, stock, photo, sort_order FROM products WHERE store_id = ? AND mode = ? AND id = ? LIMIT 1 FOR UPDATE'
                : 'SELECT id, stock, photo, sort_order FROM products WHERE store_id = ? AND mode = ? AND id = ? LIMIT 1';
            $sel = $pdo->prepare($selSql);
            $sel->execute([$storeId, $mode, $id]);
            $existing = $sel->fetch();
            if (!$existing) {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(404, 'Produk tidak ditemukan.', 'err.notFound');
            }

            $oldPhoto = (string) ($existing['photo'] ?? '');
            $oldStock = max(0, (int) ($existing['stock'] ?? 0));
            $newPhotoPath = kasirkuProcessImageField($storeId, 'prod', $incomingPhoto, $oldPhoto, 560, 82);

            $pdo->prepare(
                'UPDATE products SET sku = ?, name = ?, category = ?, cost = ?, price = ?, stock = ?, unit = ?, photo = ?, updated_at = ?
                 WHERE store_id = ? AND mode = ? AND id = ?'
            )->execute([$sku, $name, $finalCategory, $cost, $price, $stock, $unit, $newPhotoPath, $nowDb, $storeId, $mode, $id]);

            if ($stock !== $oldStock) {
                apiRecordStockMovements($pdo, $isMysql, $storeId, $mode, [[
                    'productId' => $id,
                    'productName' => $name,
                    'delta' => $stock - $oldStock,
                    'stockBefore' => $oldStock,
                    'stockAfter' => $stock,
                    'reason' => 'adjustment',
                    'note' => 'Edit stok dari data produk',
                    'createdAt' => gmdate('c'),
                ]], $actor);
            }

            $productId = $id;
        } else {
            $productId = 'p-' . bin2hex(random_bytes(6));
            $minOrderStmt = $pdo->prepare('SELECT COALESCE(MIN(sort_order), 0) FROM products WHERE store_id = ? AND mode = ?');
            $minOrderStmt->execute([$storeId, $mode]);
            $sortOrder = ((int) $minOrderStmt->fetchColumn()) - 1;

            $newPhotoPath = kasirkuProcessImageField($storeId, 'prod', $incomingPhoto, '', 560, 82);

            $pdo->prepare(
                'INSERT INTO products (store_id, mode, id, sku, name, category, cost, price, stock, unit, photo, sort_order, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$storeId, $mode, $productId, $sku, $name, $finalCategory, $cost, $price, $stock, $unit, $newPhotoPath, $sortOrder, $nowDb]);

            if ($stock > 0) {
                apiRecordStockMovements($pdo, $isMysql, $storeId, $mode, [[
                    'productId' => $productId,
                    'productName' => $name,
                    'delta' => $stock,
                    'stockBefore' => 0,
                    'stockAfter' => $stock,
                    'reason' => 'initial',
                    'note' => 'Stok awal produk baru',
                    'createdAt' => gmdate('c'),
                ]], $actor);
            }
        }

        kasirkuCommitTx($pdo, $isMysql);
        $savedProduct = [
            'id' => $productId,
            'sku' => $sku,
            'name' => $name,
            'category' => $finalCategory,
            'cost' => $cost,
            'price' => $price,
            'stock' => $stock,
            'unit' => $unit,
            'photo' => $newPhotoPath,
        ];
    } catch (KasirKuApiException $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    } catch (Throwable $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    }

    return [
        'product' => $savedProduct,
        'categories' => kasirkuLoadCategories($pdo, $storeId, $mode),
    ];
}

function kasirkuDeleteProduct(PDO $pdo, bool $isMysql, array $store, string $mode, array $body): array
{
    apiRequireStoreRole($store, ['owner', 'admin']);
    $storeId = $store['id'];
    $productId = trim((string) ($body['id'] ?? ''));
    if ($productId === '') {
        throw new KasirKuApiException(400, 'ID produk wajib diisi.', 'err.validation');
    }

    $sel = $pdo->prepare('SELECT photo FROM products WHERE store_id = ? AND mode = ? AND id = ? LIMIT 1');
    $sel->execute([$storeId, $mode, $productId]);
    $row = $sel->fetch();
    if (!$row) {
        throw new KasirKuApiException(404, 'Produk tidak ditemukan.', 'err.notFound');
    }

    $pdo->prepare('DELETE FROM products WHERE store_id = ? AND mode = ? AND id = ?')->execute([$storeId, $mode, $productId]);
    if (!empty($row['photo'])) {
        kasirkuDeleteStoreImage($storeId, (string) $row['photo']);
    }

    return ['deletedId' => $productId];
}

function kasirkuRestockProduct(PDO $pdo, bool $isMysql, array $store, string $mode, array $body, string $actor): array
{
    apiRequireStoreRole($store, ['owner', 'admin']);
    $storeId = $store['id'];

    $productId = trim((string) ($body['productId'] ?? ''));
    if ($productId === '') {
        throw new KasirKuApiException(400, 'Produk tidak valid.', 'err.validation');
    }

    // Strict upper bound prevents MySQL INT overflow (AUD-14 / TC-13)
    $addQty = kasirkuParseBoundedInt(
        $body['qty'] ?? 0,
        1,
        KASIRKU_MAX_RESTOCK_QTY,
        'Jumlah stok masuk harus antara 1 sampai 1.000.000.',
        'restock.invalidErr'
    );
    $note = kasirkuCut(trim((string) ($body['note'] ?? '')), 160);

    kasirkuBeginTx($pdo, $isMysql);
    try {
        $selSql = $isMysql
            ? 'SELECT id, name, stock FROM products WHERE store_id = ? AND mode = ? AND id = ? LIMIT 1 FOR UPDATE'
            : 'SELECT id, name, stock FROM products WHERE store_id = ? AND mode = ? AND id = ? LIMIT 1';
        $sel = $pdo->prepare($selSql);
        $sel->execute([$storeId, $mode, $productId]);
        $prod = $sel->fetch();
        if (!$prod) {
            kasirkuRollbackTx($pdo, $isMysql);
            throw new KasirKuApiException(404, 'Produk tidak ditemukan di toko ini.', 'err.notFound');
        }

        $before = max(0, (int) $prod['stock']);
        $after = $before + $addQty;
        if ($after > KASIRKU_MAX_STOCK) {
            kasirkuRollbackTx($pdo, $isMysql);
            throw new KasirKuApiException(422, 'Total stok melebihi batas maksimum 10.000.000.', 'restock.invalidErr');
        }

        $nowDb = kasirkuToDbDateTime(null, $isMysql);
        $pdo->prepare('UPDATE products SET stock = ?, updated_at = ? WHERE store_id = ? AND mode = ? AND id = ?')
            ->execute([$after, $nowDb, $storeId, $mode, $productId]);

        apiRecordStockMovements($pdo, $isMysql, $storeId, $mode, [[
            'productId' => (string) $prod['id'],
            'productName' => (string) $prod['name'],
            'delta' => $addQty,
            'stockBefore' => $before,
            'stockAfter' => $after,
            'reason' => 'restock',
            'note' => $note !== '' ? $note : 'Tambah stok manual',
            'createdAt' => gmdate('c'),
        ]], $actor);

        kasirkuCommitTx($pdo, $isMysql);
    } catch (KasirKuApiException $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    } catch (Throwable $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    }

    return [
        'storeId' => $storeId,
        'mode' => $mode,
        'product' => ['id' => $productId, 'stock' => $after],
        'stockMovements' => apiListStockMovements($pdo, $isMysql, $storeId, $mode, 120),
    ];
}

function kasirkuAddCategory(PDO $pdo, bool $isMysql, array $store, string $mode, array $body): array
{
    apiRequireStoreRole($store, ['owner', 'admin']);
    $storeId = $store['id'];
    $name = kasirkuCut(trim((string) ($body['name'] ?? '')), 60);
    if ($name === '') {
        throw new KasirKuApiException(400, 'Nama kategori wajib diisi.', 'err.validation');
    }

    $existing = kasirkuLoadCategories($pdo, $storeId, $mode);
    foreach ($existing as $cat) {
        if (strtolower($cat) === strtolower($name)) {
            throw new KasirKuApiException(409, 'Kategori sudah ada.', 'cat.existsWarn');
        }
    }

    $sql = $isMysql
        ? 'INSERT IGNORE INTO categories (store_id, mode, name) VALUES (?, ?, ?)'
        : 'INSERT OR IGNORE INTO categories (store_id, mode, name) VALUES (?, ?, ?)';
    $pdo->prepare($sql)->execute([$storeId, $mode, $name]);

    return ['categories' => kasirkuLoadCategories($pdo, $storeId, $mode)];
}

function kasirkuDeleteCategory(PDO $pdo, bool $isMysql, array $store, string $mode, array $body): array
{
    apiRequireStoreRole($store, ['owner', 'admin']);
    $storeId = $store['id'];
    $name = trim((string) ($body['name'] ?? ''));
    if ($name === '') {
        throw new KasirKuApiException(400, 'Nama kategori tidak valid.', 'err.validation');
    }

    $allCats = kasirkuLoadCategories($pdo, $storeId, $mode);
    $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE store_id = ? AND mode = ? AND category = ?');
    $cntStmt->execute([$storeId, $mode, $name]);
    $usedCount = (int) $cntStmt->fetchColumn();

    if (count($allCats) <= 1 && $usedCount > 0 && in_array(strtolower($name), ['lainnya', 'umum'], true)) {
        throw new KasirKuApiException(422, 'Minimal harus tersisa 1 kategori.', 'cat.lastCatWarn');
    }

    $fallback = strtolower($name) === 'lainnya' ? 'Umum' : 'Lainnya';

    kasirkuBeginTx($pdo, $isMysql);
    try {
        if ($usedCount > 0) {
            $sqlCat = $isMysql
                ? 'INSERT IGNORE INTO categories (store_id, mode, name) VALUES (?, ?, ?)'
                : 'INSERT OR IGNORE INTO categories (store_id, mode, name) VALUES (?, ?, ?)';
            $pdo->prepare($sqlCat)->execute([$storeId, $mode, $fallback]);
            $pdo->prepare('UPDATE products SET category = ? WHERE store_id = ? AND mode = ? AND category = ?')
                ->execute([$fallback, $storeId, $mode, $name]);
        }
        $pdo->prepare('DELETE FROM categories WHERE store_id = ? AND mode = ? AND name = ?')
            ->execute([$storeId, $mode, $name]);
        kasirkuCommitTx($pdo, $isMysql);
    } catch (Throwable $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    }

    return [
        'categories' => kasirkuLoadCategories($pdo, $storeId, $mode),
        'reassignedTo' => $usedCount > 0 ? $fallback : null,
        'reassignedCount' => $usedCount,
    ];
}
