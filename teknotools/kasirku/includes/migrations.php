<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Versioned Database Schema & Migration Runner
 * Guarantees zero hot-path DDL on normal requests and full MySQL/SQLite parity.
 */

function kasirkuSqliteTableCols(PDO $pdo, string $table): array
{
    $cols = [];
    $stmt = $pdo->query('PRAGMA table_info(' . $table . ')');
    if ($stmt === false) {
        return $cols;
    }
    foreach ($stmt->fetchAll() as $colRow) {
        $cols[] = (string) ($colRow['name'] ?? '');
    }
    return $cols;
}

function kasirkuSqliteTableExists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM sqlite_master WHERE type='table' AND name = ? LIMIT 1");
    $stmt->execute([$table]);
    return (bool) $stmt->fetchColumn();
}

function kasirkuMysqlTableCols(PDO $pdo, string $table): array
{
    $cols = [];
    $stmt = $pdo->query('SHOW COLUMNS FROM `' . $table . '`');
    if ($stmt === false) {
        return $cols;
    }
    foreach ($stmt->fetchAll() as $colRow) {
        $cols[] = (string) ($colRow['Field'] ?? '');
    }
    return $cols;
}

function kasirkuMysqlIndexExists(PDO $pdo, string $table, string $indexName): bool
{
    $stmt = $pdo->prepare('SHOW INDEX FROM `' . $table . '` WHERE Key_name = ?');
    $stmt->execute([$indexName]);
    return (bool) $stmt->fetch();
}

/**
 * Backfill proportional net_line_total, net_sales, cogs_total, and transaction_items rows
 * from legacy JSON payloads stored in transactions.items_json.
 */
function kasirkuBackfillTransactionItems(PDO $pdo, bool $isMysql): void
{
    $txRows = $pdo->query(
        'SELECT store_id, mode, id, items_json, subtotal, discount_amount, net_sales, cogs_total FROM transactions'
    )->fetchAll();

    $countItemsStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM transaction_items WHERE store_id = ? AND mode = ? AND transaction_id = ?'
    );
    $insItemStmt = $pdo->prepare(
        'INSERT INTO transaction_items (store_id, mode, transaction_id, product_id, sku, name, price, cost, qty, line_total, net_line_total)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $updTxStmt = $pdo->prepare(
        'UPDATE transactions SET net_sales = ?, cogs_total = ? WHERE store_id = ? AND mode = ? AND id = ?'
    );

    foreach ($txRows as $tx) {
        $storeId = (string) $tx['store_id'];
        $mode = (string) $tx['mode'];
        $txId = (string) $tx['id'];
        $subtotal = max(0, (int) ($tx['subtotal'] ?? 0));
        $discount = max(0, min($subtotal, (int) ($tx['discount_amount'] ?? 0)));
        $netSales = max(0, $subtotal - $discount);

        $decoded = json_decode((string) ($tx['items_json'] ?? '[]'), true);
        $rawItems = is_array($decoded) ? $decoded : [];

        $normalizedItems = [];
        $cogsTotal = 0;
        $sumGrossLines = 0;
        foreach ($rawItems as $it) {
            if (!is_array($it)) {
                continue;
            }
            $price = max(0, (int) ($it['price'] ?? 0));
            $cost = max(0, (int) ($it['cost'] ?? 0));
            $qty = max(0, (int) ($it['qty'] ?? 0));
            $lineTotal = $price * $qty;
            $cogsTotal += $cost * $qty;
            $sumGrossLines += $lineTotal;
            $normalizedItems[] = [
                'product_id' => kasirkuCut((string) ($it['productId'] ?? $it['product_id'] ?? ''), 80),
                'sku' => kasirkuCut((string) ($it['sku'] ?? ''), 40),
                'name' => kasirkuCut((string) ($it['name'] ?? ''), 120),
                'price' => $price,
                'cost' => $cost,
                'qty' => $qty,
                'line_total' => $lineTotal,
                'net_line_total' => $lineTotal,
            ];
        }

        if ($subtotal === 0 && $sumGrossLines > 0) {
            $subtotal = $sumGrossLines;
            $netSales = max(0, $subtotal - $discount);
        }

        $allocatedSum = 0;
        $largestIdx = -1;
        $largestGross = -1;
        foreach ($normalizedItems as $idx => $ni) {
            if ($ni['line_total'] > $largestGross) {
                $largestGross = $ni['line_total'];
                $largestIdx = $idx;
            }
            if ($subtotal > 0) {
                $netLine = (int) round(($ni['line_total'] * $netSales) / $subtotal);
            } else {
                $netLine = 0;
            }
            $normalizedItems[$idx]['net_line_total'] = max(0, $netLine);
            $allocatedSum += $normalizedItems[$idx]['net_line_total'];
        }
        if ($largestIdx >= 0 && $allocatedSum !== $netSales) {
            $diff = $netSales - $allocatedSum;
            $normalizedItems[$largestIdx]['net_line_total'] = max(0, $normalizedItems[$largestIdx]['net_line_total'] + $diff);
        }

        if (((int) ($tx['net_sales'] ?? 0)) !== $netSales || ((int) ($tx['cogs_total'] ?? 0)) !== $cogsTotal) {
            $updTxStmt->execute([$netSales, $cogsTotal, $storeId, $mode, $txId]);
        }

        $countItemsStmt->execute([$storeId, $mode, $txId]);
        $existingCount = (int) $countItemsStmt->fetchColumn();
        if ($existingCount === 0 && count($normalizedItems) > 0) {
            foreach ($normalizedItems as $ni) {
                $insItemStmt->execute([
                    $storeId,
                    $mode,
                    $txId,
                    $ni['product_id'],
                    $ni['sku'],
                    $ni['name'],
                    $ni['price'],
                    $ni['cost'],
                    $ni['qty'],
                    $ni['line_total'],
                    $ni['net_line_total'],
                ]);
            }
        }
    }
}

function kasirkuCreateSqliteV2Tables(PDO $pdo, string $suffix = ''): void
{
    $s = $suffix;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS schema_migrations{$s} (
            version INTEGER NOT NULL PRIMARY KEY,
            description TEXT NOT NULL,
            applied_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS users{$s} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            display_name TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'cashier',
            is_active INTEGER NOT NULL DEFAULT 1,
            created_by_user_id INTEGER DEFAULT NULL,
            created_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS stores{$s} (
            id TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            owner_user_id INTEGER NOT NULL,
            timezone TEXT NOT NULL DEFAULT 'Asia/Jakarta',
            created_at TEXT NOT NULL,
            FOREIGN KEY (owner_user_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS store_members{$s} (
            store_id TEXT NOT NULL,
            user_id INTEGER NOT NULL,
            role TEXT NOT NULL DEFAULT 'owner',
            created_at TEXT NOT NULL,
            PRIMARY KEY (store_id, user_id),
            FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS auth_rate_limits{$s} (
            rate_key TEXT PRIMARY KEY,
            attempts INTEGER NOT NULL DEFAULT 0,
            first_attempt_at TEXT NOT NULL,
            locked_until TEXT DEFAULT NULL,
            updated_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS categories{$s} (
            store_id TEXT NOT NULL,
            mode TEXT NOT NULL,
            name TEXT NOT NULL,
            PRIMARY KEY (store_id, mode, name),
            FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS products{$s} (
            store_id TEXT NOT NULL,
            mode TEXT NOT NULL,
            id TEXT NOT NULL,
            sku TEXT NOT NULL,
            name TEXT NOT NULL,
            category TEXT NOT NULL,
            cost INTEGER NOT NULL DEFAULT 0,
            price INTEGER NOT NULL DEFAULT 0,
            stock INTEGER NOT NULL DEFAULT 0,
            unit TEXT NOT NULL DEFAULT 'pcs',
            photo TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0,
            updated_at TEXT DEFAULT NULL,
            PRIMARY KEY (store_id, mode, id),
            FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS stock_movements{$s} (
            id TEXT PRIMARY KEY,
            store_id TEXT NOT NULL,
            mode TEXT NOT NULL,
            product_id TEXT NOT NULL,
            product_name TEXT NOT NULL,
            delta INTEGER NOT NULL,
            stock_before INTEGER NOT NULL,
            stock_after INTEGER NOT NULL,
            reason TEXT NOT NULL DEFAULT 'adjustment',
            note TEXT NOT NULL DEFAULT '',
            actor TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL,
            FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS invoice_counters{$s} (
            store_id TEXT NOT NULL,
            mode TEXT NOT NULL,
            date_key TEXT NOT NULL,
            last_seq INTEGER NOT NULL DEFAULT 0,
            updated_at TEXT NOT NULL,
            PRIMARY KEY (store_id, mode, date_key),
            FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS transactions{$s} (
            store_id TEXT NOT NULL,
            mode TEXT NOT NULL,
            id TEXT NOT NULL,
            client_request_id TEXT DEFAULT NULL,
            created_at TEXT NOT NULL,
            created_by_user_id INTEGER DEFAULT NULL,
            cashier TEXT NOT NULL,
            customer TEXT NOT NULL DEFAULT '',
            items_json TEXT NOT NULL,
            subtotal INTEGER NOT NULL DEFAULT 0,
            discount_type TEXT NOT NULL DEFAULT 'amount',
            discount_input REAL NOT NULL DEFAULT 0,
            discount_amount INTEGER NOT NULL DEFAULT 0,
            net_sales INTEGER NOT NULL DEFAULT 0,
            cogs_total INTEGER NOT NULL DEFAULT 0,
            extra_fees_json TEXT NOT NULL DEFAULT '[]',
            extra_fees_total INTEGER NOT NULL DEFAULT 0,
            tax_enabled INTEGER NOT NULL DEFAULT 0,
            tax_rate REAL NOT NULL DEFAULT 11,
            tax_amount INTEGER NOT NULL DEFAULT 0,
            total INTEGER NOT NULL DEFAULT 0,
            payment_method TEXT NOT NULL DEFAULT 'Tunai',
            amount_paid INTEGER NOT NULL DEFAULT 0,
            change_amount INTEGER NOT NULL DEFAULT 0,
            reference TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'completed',
            voided_at TEXT DEFAULT NULL,
            voided_by TEXT DEFAULT NULL,
            void_reason TEXT DEFAULT NULL,
            payment_verified INTEGER NOT NULL DEFAULT 0,
            payment_verified_at TEXT DEFAULT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0,
            PRIMARY KEY (store_id, mode, id),
            FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS transaction_items{$s} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            store_id TEXT NOT NULL,
            mode TEXT NOT NULL,
            transaction_id TEXT NOT NULL,
            product_id TEXT NOT NULL,
            sku TEXT NOT NULL,
            name TEXT NOT NULL,
            price INTEGER NOT NULL DEFAULT 0,
            cost INTEGER NOT NULL DEFAULT 0,
            qty INTEGER NOT NULL DEFAULT 1,
            line_total INTEGER NOT NULL DEFAULT 0,
            net_line_total INTEGER NOT NULL DEFAULT 0,
            FOREIGN KEY (store_id, mode, transaction_id)
                REFERENCES transactions(store_id, mode, id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS held_orders{$s} (
            store_id TEXT NOT NULL,
            mode TEXT NOT NULL,
            id TEXT NOT NULL,
            created_at TEXT NOT NULL,
            payload_json TEXT NOT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0,
            PRIMARY KEY (store_id, mode, id),
            FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS daily_capitals{$s} (
            store_id TEXT NOT NULL,
            mode TEXT NOT NULL,
            date_key TEXT NOT NULL,
            amount INTEGER NOT NULL DEFAULT 0,
            note TEXT NOT NULL DEFAULT '',
            updated_at TEXT NOT NULL,
            updated_by TEXT NOT NULL DEFAULT '',
            PRIMARY KEY (store_id, mode, date_key),
            FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS cash_drawer_adjustments{$s} (
            id TEXT PRIMARY KEY,
            store_id TEXT NOT NULL,
            mode TEXT NOT NULL,
            date_key TEXT NOT NULL,
            delta_amount INTEGER NOT NULL,
            reason TEXT NOT NULL,
            related_tx_id TEXT DEFAULT NULL,
            note TEXT NOT NULL DEFAULT '',
            actor TEXT NOT NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS store_settings{$s} (
            store_id TEXT NOT NULL,
            mode TEXT NOT NULL,
            payload_json TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            PRIMARY KEY (store_id, mode),
            FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE
        );
    ");
}

function kasirkuCreateSqliteV2Indexes(PDO $pdo): void
{
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_stores_owner ON stores (owner_user_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_store_members_user ON store_members (user_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_rate_limits_updated ON auth_rate_limits (updated_at)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_store_mode_sort ON products (store_id, mode, sort_order)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_store_mode_sku ON products (store_id, mode, sku)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_stock_movements_store_mode_time ON stock_movements (store_id, mode, created_at)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_transactions_store_mode_sort ON transactions (store_id, mode, sort_order)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_transactions_store_mode_created ON transactions (store_id, mode, created_at)');
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS uq_tx_client_req ON transactions (store_id, mode, client_request_id) WHERE client_request_id IS NOT NULL');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tx_items_tx ON transaction_items (store_id, mode, transaction_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tx_items_product ON transaction_items (store_id, mode, product_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_held_orders_store_mode_sort ON held_orders (store_id, mode, sort_order)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_drawer_adj_store_date ON cash_drawer_adjustments (store_id, mode, date_key)');
}

function kasirkuEnsureSqliteSchemaUpToDate(PDO $pdo): void
{
    // Zero hot-path DDL: return immediately when already on target schema version (AUD-14)
    $currentVersion = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($currentVersion >= KASIRKU_SCHEMA_VERSION) {
        return;
    }

    $hasUsersTable = kasirkuSqliteTableExists($pdo, 'users');
    if (!$hasUsersTable) {
        // Brand-new SQLite database: create v2 schema directly
        $pdo->exec('BEGIN IMMEDIATE;');
        try {
            kasirkuCreateSqliteV2Tables($pdo);
            kasirkuCreateSqliteV2Indexes($pdo);
            $insMig = $pdo->prepare(
                'INSERT OR IGNORE INTO schema_migrations (version, description, applied_at) VALUES (?, ?, ?)'
            );
            $insMig->execute([1, 'Initial multi-tenant base schema', gmdate('c')]);
            $insMig->execute([2, 'KasirKu v2.0 full FK parity, invoice counters, idempotency, rate limits, ledger & accounting', gmdate('c')]);
            $pdo->exec('PRAGMA user_version = ' . KASIRKU_SCHEMA_VERSION);
            $pdo->exec('COMMIT;');
        } catch (Throwable $e) {
            try {
                $pdo->exec('ROLLBACK;');
            } catch (Throwable $ignored) {
            }
            throw $e;
        }
        return;
    }

    // Upgrading an existing legacy (single-tenant) or v1 (multi-tenant) SQLite database to v2.0
    $pdo->exec('PRAGMA foreign_keys = OFF;');
    $pdo->exec('BEGIN IMMEDIATE;');
    try {
        $allTables = [
            'users', 'stores', 'store_members', 'categories', 'products',
            'stock_movements', 'transactions', 'held_orders', 'daily_capitals', 'store_settings',
        ];
        $existingCols = [];
        foreach ($allTables as $t) {
            $existingCols[$t] = kasirkuSqliteTableExists($pdo, $t) ? kasirkuSqliteTableCols($pdo, $t) : [];
        }

        // Clean any leftover temp v2 tables
        $tempTables = [
            'schema_migrations__v2', 'users__v2', 'stores__v2', 'store_members__v2',
            'auth_rate_limits__v2', 'categories__v2', 'products__v2', 'stock_movements__v2',
            'invoice_counters__v2', 'transactions__v2', 'transaction_items__v2',
            'held_orders__v2', 'daily_capitals__v2', 'cash_drawer_adjustments__v2', 'store_settings__v2',
        ];
        foreach ($tempTables as $tmp) {
            $pdo->exec('DROP TABLE IF EXISTS ' . $tmp);
        }

        kasirkuCreateSqliteV2Tables($pdo, '__v2');

        $nowIso = gmdate('c');

        // 1. Copy users
        $userRows = $pdo->query('SELECT * FROM users ORDER BY id ASC')->fetchAll();
        $insUser = $pdo->prepare(
            'INSERT INTO users__v2 (id, username, password_hash, display_name, role, is_active, created_by_user_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($userRows as $u) {
            $insUser->execute([
                (int) $u['id'],
                (string) $u['username'],
                (string) $u['password_hash'],
                (string) $u['display_name'],
                (string) ($u['role'] ?? 'cashier'),
                isset($u['is_active']) ? (int) $u['is_active'] : 1,
                isset($u['created_by_user_id']) ? (int) $u['created_by_user_id'] : null,
                (string) ($u['created_at'] ?? $nowIso),
            ]);
        }

        // 2. Copy or synthesize stores & store_members (Fix MIG-01 / AUD-06: enroll ALL legacy users!)
        $existingStores = count($existingCols['stores']) > 0
            ? $pdo->query('SELECT * FROM stores ORDER BY created_at ASC, id ASC')->fetchAll()
            : [];
        $legacyStoreId = '';

        if (count($existingStores) > 0) {
            $insStore = $pdo->prepare(
                'INSERT OR IGNORE INTO stores__v2 (id, name, owner_user_id, timezone, created_at) VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($existingStores as $st) {
                if ($legacyStoreId === '') {
                    $legacyStoreId = (string) $st['id'];
                }
                $insStore->execute([
                    (string) $st['id'],
                    (string) $st['name'],
                    (int) $st['owner_user_id'],
                    kasirkuNormalizeTimezone($st['timezone'] ?? 'Asia/Jakarta'),
                    (string) ($st['created_at'] ?? $nowIso),
                ]);
            }

            if (count($existingCols['store_members']) > 0) {
                $memberRows = $pdo->query('SELECT * FROM store_members')->fetchAll();
                $insMem = $pdo->prepare(
                    'INSERT OR IGNORE INTO store_members__v2 (store_id, user_id, role, created_at) VALUES (?, ?, ?, ?)'
                );
                foreach ($memberRows as $m) {
                    $role = in_array($m['role'] ?? '', KASIRKU_VALID_STORE_ROLES, true) ? (string) $m['role'] : 'cashier';
                    $insMem->execute([
                        (string) $m['store_id'],
                        (int) $m['user_id'],
                        $role,
                        (string) ($m['created_at'] ?? $nowIso),
                    ]);
                }
            }
        } elseif (count($userRows) > 0) {
            $legacyStoreId = 'st_legacy';
            $ownerRow = null;
            foreach ($userRows as $u) {
                if (($u['role'] ?? '') === 'admin') {
                    $ownerRow = $u;
                    break;
                }
            }
            if ($ownerRow === null) {
                $ownerRow = $userRows[0];
            }
            $ownerId = (int) $ownerRow['id'];

            $legacyStoreName = '';
            if (count($existingCols['store_settings']) > 0) {
                $setRows = $pdo->query('SELECT payload_json FROM store_settings ORDER BY updated_at DESC')->fetchAll();
                foreach ($setRows as $sr) {
                    $decoded = json_decode((string) ($sr['payload_json'] ?? ''), true);
                    if (is_array($decoded) && !empty($decoded['storeName'])) {
                        $cand = trim((string) $decoded['storeName']);
                        if ($cand !== '') {
                            $legacyStoreName = kasirkuCut($cand, 60);
                            break;
                        }
                    }
                }
            }
            if ($legacyStoreName === '') {
                $ownerLabel = trim((string) ($ownerRow['display_name'] ?: $ownerRow['username']));
                $legacyStoreName = kasirkuCut('Toko ' . ($ownerLabel !== '' ? $ownerLabel : 'Utama'), 60);
            }

            $pdo->prepare(
                'INSERT OR IGNORE INTO stores__v2 (id, name, owner_user_id, timezone, created_at) VALUES (?, ?, ?, ?, ?)'
            )->execute([$legacyStoreId, $legacyStoreName, $ownerId, 'Asia/Jakarta', $nowIso]);

            // Enroll ALL legacy users so old cashiers keep access to st_legacy (AUD-06)
            $insMem = $pdo->prepare(
                'INSERT OR IGNORE INTO store_members__v2 (store_id, user_id, role, created_at) VALUES (?, ?, ?, ?)'
            );
            foreach ($userRows as $u) {
                $uid = (int) $u['id'];
                $memberRole = ($uid === $ownerId || ($u['role'] ?? '') === 'admin') ? 'owner' : 'cashier';
                $insMem->execute([$legacyStoreId, $uid, $memberRole, $nowIso]);
            }
        }

        // Valid store IDs set to protect FK integrity on orphaned legacy rows
        $validStoreIds = [];
        foreach ($pdo->query('SELECT id FROM stores__v2')->fetchAll() as $row) {
            $validStoreIds[(string) $row['id']] = true;
        }
        $resolveStoreId = static function (?string $candidate) use ($legacyStoreId, $validStoreIds): ?string {
            $clean = trim((string) ($candidate ?? ''));
            if ($clean !== '' && isset($validStoreIds[$clean])) {
                return $clean;
            }
            if ($legacyStoreId !== '' && isset($validStoreIds[$legacyStoreId])) {
                return $legacyStoreId;
            }
            return null;
        };

        // 3. Copy categories
        if (count($existingCols['categories']) > 0) {
            $insCat = $pdo->prepare('INSERT OR IGNORE INTO categories__v2 (store_id, mode, name) VALUES (?, ?, ?)');
            foreach ($pdo->query('SELECT * FROM categories')->fetchAll() as $r) {
                $sid = $resolveStoreId($r['store_id'] ?? null);
                if ($sid === null) {
                    continue;
                }
                $insCat->execute([$sid, (string) $r['mode'], (string) $r['name']]);
            }
        }

        // 4. Copy products
        if (count($existingCols['products']) > 0) {
            $insProd = $pdo->prepare(
                'INSERT OR IGNORE INTO products__v2 (store_id, mode, id, sku, name, category, cost, price, stock, unit, photo, sort_order, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($pdo->query('SELECT * FROM products')->fetchAll() as $r) {
                $sid = $resolveStoreId($r['store_id'] ?? null);
                if ($sid === null) {
                    continue;
                }
                $insProd->execute([
                    $sid,
                    (string) $r['mode'],
                    (string) $r['id'],
                    (string) ($r['sku'] ?? ''),
                    (string) ($r['name'] ?? ''),
                    (string) ($r['category'] ?? 'Lainnya'),
                    max(0, (int) ($r['cost'] ?? 0)),
                    max(0, (int) ($r['price'] ?? 0)),
                    max(0, (int) ($r['stock'] ?? 0)),
                    (string) ($r['unit'] ?? 'pcs'),
                    (string) ($r['photo'] ?? ''),
                    (int) ($r['sort_order'] ?? 0),
                    isset($r['updated_at']) ? (string) $r['updated_at'] : null,
                ]);
            }
        }

        // 5. Copy stock_movements
        if (count($existingCols['stock_movements']) > 0) {
            $insSm = $pdo->prepare(
                'INSERT OR IGNORE INTO stock_movements__v2 (id, store_id, mode, product_id, product_name, delta, stock_before, stock_after, reason, note, actor, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($pdo->query('SELECT * FROM stock_movements')->fetchAll() as $r) {
                $sid = $resolveStoreId($r['store_id'] ?? null);
                if ($sid === null) {
                    continue;
                }
                $insSm->execute([
                    (string) $r['id'],
                    $sid,
                    (string) $r['mode'],
                    (string) $r['product_id'],
                    (string) ($r['product_name'] ?? ''),
                    (int) ($r['delta'] ?? 0),
                    max(0, (int) ($r['stock_before'] ?? 0)),
                    max(0, (int) ($r['stock_after'] ?? 0)),
                    (string) ($r['reason'] ?? 'adjustment'),
                    (string) ($r['note'] ?? ''),
                    (string) ($r['actor'] ?? ''),
                    (string) ($r['created_at'] ?? $nowIso),
                ]);
            }
        }

        // 6. Copy transactions
        if (count($existingCols['transactions']) > 0) {
            $insTx = $pdo->prepare(
                'INSERT OR IGNORE INTO transactions__v2 (
                    store_id, mode, id, client_request_id, created_at, created_by_user_id, cashier, customer,
                    items_json, subtotal, discount_type, discount_input, discount_amount, net_sales, cogs_total,
                    extra_fees_json, extra_fees_total, tax_enabled, tax_rate, tax_amount, total, payment_method,
                    amount_paid, change_amount, reference, status, voided_at, voided_by, void_reason,
                    payment_verified, payment_verified_at, sort_order
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($pdo->query('SELECT * FROM transactions')->fetchAll() as $r) {
                $sid = $resolveStoreId($r['store_id'] ?? null);
                if ($sid === null) {
                    continue;
                }
                $sub = max(0, (int) ($r['subtotal'] ?? 0));
                $disc = max(0, min($sub, (int) ($r['discount_amount'] ?? 0)));
                $insTx->execute([
                    $sid,
                    (string) $r['mode'],
                    (string) $r['id'],
                    isset($r['client_request_id']) && trim((string) $r['client_request_id']) !== '' ? (string) $r['client_request_id'] : null,
                    (string) ($r['created_at'] ?? $nowIso),
                    isset($r['created_by_user_id']) ? (int) $r['created_by_user_id'] : null,
                    (string) ($r['cashier'] ?? ''),
                    (string) ($r['customer'] ?? ''),
                    (string) ($r['items_json'] ?? '[]'),
                    $sub,
                    (string) ($r['discount_type'] ?? 'amount'),
                    (float) ($r['discount_input'] ?? 0),
                    $disc,
                    isset($r['net_sales']) ? max(0, (int) $r['net_sales']) : max(0, $sub - $disc),
                    isset($r['cogs_total']) ? max(0, (int) $r['cogs_total']) : 0,
                    (string) ($r['extra_fees_json'] ?? '[]'),
                    max(0, (int) ($r['extra_fees_total'] ?? 0)),
                    (int) ($r['tax_enabled'] ?? 0),
                    (float) ($r['tax_rate'] ?? 11),
                    max(0, (int) ($r['tax_amount'] ?? 0)),
                    max(0, (int) ($r['total'] ?? 0)),
                    (string) ($r['payment_method'] ?? 'Tunai'),
                    max(0, (int) ($r['amount_paid'] ?? 0)),
                    max(0, (int) ($r['change_amount'] ?? 0)),
                    (string) ($r['reference'] ?? ''),
                    (string) ($r['status'] ?? 'completed'),
                    !empty($r['voided_at']) ? (string) $r['voided_at'] : null,
                    !empty($r['voided_by']) ? (string) $r['voided_by'] : null,
                    !empty($r['void_reason']) ? (string) $r['void_reason'] : null,
                    (int) ($r['payment_verified'] ?? 0),
                    !empty($r['payment_verified_at']) ? (string) $r['payment_verified_at'] : null,
                    (int) ($r['sort_order'] ?? 0),
                ]);
            }
        }

        // 7. Copy held_orders
        if (count($existingCols['held_orders']) > 0) {
            $insHeld = $pdo->prepare(
                'INSERT OR IGNORE INTO held_orders__v2 (store_id, mode, id, created_at, payload_json, sort_order) VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($pdo->query('SELECT * FROM held_orders')->fetchAll() as $r) {
                $sid = $resolveStoreId($r['store_id'] ?? null);
                if ($sid === null) {
                    continue;
                }
                $insHeld->execute([
                    $sid,
                    (string) $r['mode'],
                    (string) $r['id'],
                    (string) ($r['created_at'] ?? $nowIso),
                    (string) ($r['payload_json'] ?? '{}'),
                    (int) ($r['sort_order'] ?? 0),
                ]);
            }
        }

        // 8. Copy daily_capitals
        if (count($existingCols['daily_capitals']) > 0) {
            $insCap = $pdo->prepare(
                'INSERT OR IGNORE INTO daily_capitals__v2 (store_id, mode, date_key, amount, note, updated_at, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($pdo->query('SELECT * FROM daily_capitals')->fetchAll() as $r) {
                $sid = $resolveStoreId($r['store_id'] ?? null);
                if ($sid === null) {
                    continue;
                }
                $insCap->execute([
                    $sid,
                    (string) $r['mode'],
                    (string) $r['date_key'],
                    max(0, (int) ($r['amount'] ?? 0)),
                    (string) ($r['note'] ?? ''),
                    (string) ($r['updated_at'] ?? $nowIso),
                    (string) ($r['updated_by'] ?? ''),
                ]);
            }
        }

        // 9. Copy store_settings
        if (count($existingCols['store_settings']) > 0) {
            $insSet = $pdo->prepare(
                'INSERT OR IGNORE INTO store_settings__v2 (store_id, mode, payload_json, updated_at) VALUES (?, ?, ?, ?)'
            );
            foreach ($pdo->query('SELECT * FROM store_settings')->fetchAll() as $r) {
                $sid = $resolveStoreId($r['store_id'] ?? null);
                if ($sid === null) {
                    continue;
                }
                $insSet->execute([
                    $sid,
                    (string) $r['mode'],
                    (string) ($r['payload_json'] ?? '{}'),
                    (string) ($r['updated_at'] ?? $nowIso),
                ]);
            }
        }

        // Drop old tables & rename __v2 into place
        $dropOrder = [
            'cash_drawer_adjustments', 'transaction_items', 'held_orders', 'daily_capitals',
            'store_settings', 'invoice_counters', 'stock_movements', 'transactions',
            'products', 'categories', 'auth_rate_limits', 'store_members', 'stores', 'users', 'schema_migrations',
        ];
        foreach ($dropOrder as $oldTbl) {
            $pdo->exec('DROP TABLE IF EXISTS ' . $oldTbl);
        }

        $renameOrder = [
            'schema_migrations', 'users', 'stores', 'store_members', 'auth_rate_limits',
            'categories', 'products', 'stock_movements', 'invoice_counters', 'transactions',
            'transaction_items', 'held_orders', 'daily_capitals', 'cash_drawer_adjustments', 'store_settings',
        ];
        foreach ($renameOrder as $tbl) {
            $pdo->exec('ALTER TABLE ' . $tbl . '__v2 RENAME TO ' . $tbl);
        }

        kasirkuCreateSqliteV2Indexes($pdo);
        kasirkuBackfillTransactionItems($pdo, false);

        $insMig = $pdo->prepare(
            'INSERT OR IGNORE INTO schema_migrations (version, description, applied_at) VALUES (?, ?, ?)'
        );
        $insMig->execute([1, 'Migrated legacy/v1 multi-tenant schema', $nowIso]);
        $insMig->execute([2, 'KasirKu v2.0 full FK parity, invoice counters, idempotency, rate limits, ledger & accounting', $nowIso]);

        $pdo->exec('PRAGMA user_version = ' . KASIRKU_SCHEMA_VERSION);
        $pdo->exec('COMMIT;');
    } catch (Throwable $e) {
        try {
            $pdo->exec('ROLLBACK;');
        } catch (Throwable $ignored) {
        }
        throw $e;
    } finally {
        $pdo->exec('PRAGMA foreign_keys = ON;');
    }
}

function kasirkuEnsureMysqlSchemaUpToDate(PDO $pdo, string $host, int $port, string $dbname): void
{
    $cacheKey = hash('sha256', $host . '|' . $port . '|' . $dbname . '|v' . KASIRKU_SCHEMA_VERSION);
    $cacheFile = kasirkuMysqlSchemaCachePath();

    // Fast path: zero DDL queries on normal requests (AUD-14)
    if (is_file($cacheFile)) {
        $cached = trim((string) @file_get_contents($cacheFile));
        if ($cached === $cacheKey) {
            return;
        }
    }

    // Acquire advisory lock so concurrent workers do not race on DDL
    $gotLock = (int) $pdo->query("SELECT COALESCE(GET_LOCK('kasirku_migrate', 10), 0)")->fetchColumn();
    try {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS schema_migrations (
                version INT UNSIGNED NOT NULL,
                description VARCHAR(120) NOT NULL,
                applied_at DATETIME NOT NULL,
                PRIMARY KEY (version)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $maxVer = (int) $pdo->query('SELECT COALESCE(MAX(version), 0) FROM schema_migrations')->fetchColumn();
        if ($maxVer >= KASIRKU_SCHEMA_VERSION) {
            @file_put_contents($cacheFile, $cacheKey, LOCK_EX);
            return;
        }

        $statements = [
            "CREATE TABLE IF NOT EXISTS users (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                username VARCHAR(40) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                display_name VARCHAR(80) NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'cashier',
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_by_user_id INT UNSIGNED NULL DEFAULT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_users_username (username)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS stores (
                id VARCHAR(40) NOT NULL,
                name VARCHAR(80) NOT NULL,
                owner_user_id INT UNSIGNED NOT NULL,
                timezone VARCHAR(40) NOT NULL DEFAULT 'Asia/Jakarta',
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_stores_owner (owner_user_id),
                CONSTRAINT fk_stores_owner FOREIGN KEY (owner_user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS store_members (
                store_id VARCHAR(40) NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'owner',
                created_at DATETIME NOT NULL,
                PRIMARY KEY (store_id, user_id),
                KEY idx_store_members_user (user_id),
                CONSTRAINT fk_store_members_store FOREIGN KEY (store_id) REFERENCES stores (id) ON DELETE CASCADE,
                CONSTRAINT fk_store_members_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS auth_rate_limits (
                rate_key VARCHAR(128) NOT NULL,
                attempts INT UNSIGNED NOT NULL DEFAULT 0,
                first_attempt_at DATETIME NOT NULL,
                locked_until DATETIME NULL DEFAULT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (rate_key),
                KEY idx_rate_limits_updated (updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS categories (
                store_id VARCHAR(40) NOT NULL,
                mode VARCHAR(16) NOT NULL,
                name VARCHAR(60) NOT NULL,
                PRIMARY KEY (store_id, mode, name),
                CONSTRAINT fk_categories_store FOREIGN KEY (store_id) REFERENCES stores (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS products (
                store_id VARCHAR(40) NOT NULL,
                mode VARCHAR(16) NOT NULL,
                id VARCHAR(80) NOT NULL,
                sku VARCHAR(40) NOT NULL,
                name VARCHAR(120) NOT NULL,
                category VARCHAR(60) NOT NULL,
                cost BIGINT UNSIGNED NOT NULL DEFAULT 0,
                price BIGINT UNSIGNED NOT NULL DEFAULT 0,
                stock INT NOT NULL DEFAULT 0,
                unit VARCHAR(30) NOT NULL DEFAULT 'pcs',
                photo LONGTEXT NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                updated_at DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (store_id, mode, id),
                KEY idx_products_store_mode_sort (store_id, mode, sort_order),
                KEY idx_products_store_mode_sku (store_id, mode, sku),
                CONSTRAINT fk_products_store FOREIGN KEY (store_id) REFERENCES stores (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS stock_movements (
                id VARCHAR(40) NOT NULL,
                store_id VARCHAR(40) NOT NULL,
                mode VARCHAR(16) NOT NULL,
                product_id VARCHAR(80) NOT NULL,
                product_name VARCHAR(120) NOT NULL,
                delta INT NOT NULL,
                stock_before INT NOT NULL,
                stock_after INT NOT NULL,
                reason VARCHAR(24) NOT NULL DEFAULT 'adjustment',
                note VARCHAR(160) NOT NULL DEFAULT '',
                actor VARCHAR(80) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_stock_movements_store_mode_time (store_id, mode, created_at),
                CONSTRAINT fk_stock_movements_store FOREIGN KEY (store_id) REFERENCES stores (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS invoice_counters (
                store_id VARCHAR(40) NOT NULL,
                mode VARCHAR(16) NOT NULL,
                date_key VARCHAR(10) NOT NULL,
                last_seq INT UNSIGNED NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (store_id, mode, date_key),
                CONSTRAINT fk_inv_counter_store FOREIGN KEY (store_id) REFERENCES stores (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS transactions (
                store_id VARCHAR(40) NOT NULL,
                mode VARCHAR(16) NOT NULL,
                id VARCHAR(80) NOT NULL,
                client_request_id VARCHAR(64) NULL DEFAULT NULL,
                created_at DATETIME NOT NULL,
                created_by_user_id INT UNSIGNED NULL DEFAULT NULL,
                cashier VARCHAR(80) NOT NULL,
                customer VARCHAR(80) NOT NULL DEFAULT '',
                items_json LONGTEXT NOT NULL,
                subtotal BIGINT UNSIGNED NOT NULL DEFAULT 0,
                discount_type VARCHAR(16) NOT NULL DEFAULT 'amount',
                discount_input DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                discount_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
                net_sales BIGINT UNSIGNED NOT NULL DEFAULT 0,
                cogs_total BIGINT UNSIGNED NOT NULL DEFAULT 0,
                extra_fees_json LONGTEXT NOT NULL,
                extra_fees_total BIGINT UNSIGNED NOT NULL DEFAULT 0,
                tax_enabled TINYINT(1) NOT NULL DEFAULT 0,
                tax_rate DECIMAL(5,2) NOT NULL DEFAULT 11.00,
                tax_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
                total BIGINT UNSIGNED NOT NULL DEFAULT 0,
                payment_method VARCHAR(30) NOT NULL DEFAULT 'Tunai',
                amount_paid BIGINT UNSIGNED NOT NULL DEFAULT 0,
                change_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
                reference VARCHAR(80) NOT NULL DEFAULT '',
                status VARCHAR(20) NOT NULL DEFAULT 'completed',
                voided_at DATETIME NULL DEFAULT NULL,
                voided_by VARCHAR(80) NULL DEFAULT NULL,
                void_reason VARCHAR(160) NULL DEFAULT NULL,
                payment_verified TINYINT(1) NOT NULL DEFAULT 0,
                payment_verified_at DATETIME NULL DEFAULT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                PRIMARY KEY (store_id, mode, id),
                UNIQUE KEY uq_tx_client_req (store_id, mode, client_request_id),
                KEY idx_transactions_store_mode_sort (store_id, mode, sort_order),
                KEY idx_transactions_store_mode_created (store_id, mode, created_at),
                CONSTRAINT fk_transactions_store FOREIGN KEY (store_id) REFERENCES stores (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS transaction_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                store_id VARCHAR(40) NOT NULL,
                mode VARCHAR(16) NOT NULL,
                transaction_id VARCHAR(80) NOT NULL,
                product_id VARCHAR(80) NOT NULL,
                sku VARCHAR(40) NOT NULL,
                name VARCHAR(120) NOT NULL,
                price BIGINT UNSIGNED NOT NULL DEFAULT 0,
                cost BIGINT UNSIGNED NOT NULL DEFAULT 0,
                qty INT NOT NULL DEFAULT 1,
                line_total BIGINT UNSIGNED NOT NULL DEFAULT 0,
                net_line_total BIGINT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                KEY idx_tx_items_tx (store_id, mode, transaction_id),
                KEY idx_tx_items_product (store_id, mode, product_id),
                CONSTRAINT fk_tx_items_transaction FOREIGN KEY (store_id, mode, transaction_id)
                    REFERENCES transactions (store_id, mode, id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS held_orders (
                store_id VARCHAR(40) NOT NULL,
                mode VARCHAR(16) NOT NULL,
                id VARCHAR(80) NOT NULL,
                created_at DATETIME NOT NULL,
                payload_json LONGTEXT NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                PRIMARY KEY (store_id, mode, id),
                KEY idx_held_orders_store_mode_sort (store_id, mode, sort_order),
                CONSTRAINT fk_held_orders_store FOREIGN KEY (store_id) REFERENCES stores (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS daily_capitals (
                store_id VARCHAR(40) NOT NULL,
                mode VARCHAR(16) NOT NULL,
                date_key VARCHAR(20) NOT NULL,
                amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
                note VARCHAR(160) NOT NULL DEFAULT '',
                updated_at DATETIME NOT NULL,
                updated_by VARCHAR(80) NOT NULL DEFAULT '',
                PRIMARY KEY (store_id, mode, date_key),
                CONSTRAINT fk_daily_capitals_store FOREIGN KEY (store_id) REFERENCES stores (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS cash_drawer_adjustments (
                id VARCHAR(40) NOT NULL,
                store_id VARCHAR(40) NOT NULL,
                mode VARCHAR(16) NOT NULL,
                date_key VARCHAR(10) NOT NULL,
                delta_amount BIGINT NOT NULL,
                reason VARCHAR(32) NOT NULL,
                related_tx_id VARCHAR(80) NULL DEFAULT NULL,
                note VARCHAR(160) NOT NULL DEFAULT '',
                actor VARCHAR(80) NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_drawer_adj_store_date (store_id, mode, date_key),
                CONSTRAINT fk_drawer_adj_store FOREIGN KEY (store_id) REFERENCES stores (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS store_settings (
                store_id VARCHAR(40) NOT NULL,
                mode VARCHAR(16) NOT NULL,
                payload_json LONGTEXT NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (store_id, mode),
                CONSTRAINT fk_store_settings_store FOREIGN KEY (store_id) REFERENCES stores (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        foreach ($statements as $sql) {
            $pdo->exec($sql);
        }

        // Incremental column upgrades for existing v1 MySQL databases
        $userCols = kasirkuMysqlTableCols($pdo, 'users');
        if (!in_array('is_active', $userCols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role');
        }
        if (!in_array('created_by_user_id', $userCols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN created_by_user_id INT UNSIGNED NULL DEFAULT NULL AFTER is_active');
        }

        $storeCols = kasirkuMysqlTableCols($pdo, 'stores');
        if (!in_array('timezone', $storeCols, true)) {
            $pdo->exec("ALTER TABLE stores ADD COLUMN timezone VARCHAR(40) NOT NULL DEFAULT 'Asia/Jakarta' AFTER owner_user_id");
        }

        $prodCols = kasirkuMysqlTableCols($pdo, 'products');
        if (!in_array('updated_at', $prodCols, true)) {
            $pdo->exec('ALTER TABLE products ADD COLUMN updated_at DATETIME NULL DEFAULT NULL AFTER sort_order');
        }

        $txCols = kasirkuMysqlTableCols($pdo, 'transactions');
        if (!in_array('client_request_id', $txCols, true)) {
            $pdo->exec('ALTER TABLE transactions ADD COLUMN client_request_id VARCHAR(64) NULL DEFAULT NULL AFTER id');
        }
        if (!in_array('created_by_user_id', $txCols, true)) {
            $pdo->exec('ALTER TABLE transactions ADD COLUMN created_by_user_id INT UNSIGNED NULL DEFAULT NULL AFTER created_at');
        }
        if (!in_array('net_sales', $txCols, true)) {
            $pdo->exec('ALTER TABLE transactions ADD COLUMN net_sales BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER discount_amount');
        }
        if (!in_array('cogs_total', $txCols, true)) {
            $pdo->exec('ALTER TABLE transactions ADD COLUMN cogs_total BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER net_sales');
        }
        if (!in_array('voided_by', $txCols, true)) {
            $pdo->exec('ALTER TABLE transactions ADD COLUMN voided_by VARCHAR(80) NULL DEFAULT NULL AFTER voided_at');
        }
        if (!in_array('void_reason', $txCols, true)) {
            $pdo->exec('ALTER TABLE transactions ADD COLUMN void_reason VARCHAR(160) NULL DEFAULT NULL AFTER voided_by');
        }
        if (!in_array('payment_verified', $txCols, true)) {
            $pdo->exec('ALTER TABLE transactions ADD COLUMN payment_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER void_reason');
        }
        if (!in_array('payment_verified_at', $txCols, true)) {
            $pdo->exec('ALTER TABLE transactions ADD COLUMN payment_verified_at DATETIME NULL DEFAULT NULL AFTER payment_verified');
        }
        if (!kasirkuMysqlIndexExists($pdo, 'transactions', 'uq_tx_client_req')) {
            $pdo->exec('ALTER TABLE transactions ADD UNIQUE KEY uq_tx_client_req (store_id, mode, client_request_id)');
        }

        $txItemCols = kasirkuMysqlTableCols($pdo, 'transaction_items');
        if (!in_array('net_line_total', $txItemCols, true)) {
            $pdo->exec('ALTER TABLE transaction_items ADD COLUMN net_line_total BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER line_total');
        }

        kasirkuBackfillTransactionItems($pdo, true);

        $nowDb = gmdate('Y-m-d H:i:s');
        $insMig = $pdo->prepare(
            'INSERT IGNORE INTO schema_migrations (version, description, applied_at) VALUES (?, ?, ?)'
        );
        $insMig->execute([1, 'Initial multi-tenant MySQL schema', $nowDb]);
        $insMig->execute([2, 'KasirKu v2.0 invoice counters, idempotency, rate limits, ledger & accounting', $nowDb]);

        @file_put_contents($cacheFile, $cacheKey, LOCK_EX);
    } finally {
        if ($gotLock === 1) {
            $pdo->query("SELECT RELEASE_LOCK('kasirku_migrate')");
        }
    }
}
