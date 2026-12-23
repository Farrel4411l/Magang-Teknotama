<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Authoritative Checkout, Invoice Counters, Void, Held Orders & Daily Capital
 * Resolves AUD-01 (atomic granular writes), AUD-02 (server pricing & RBAC), AUD-03 (strict typing),
 * AUD-05 (sequential daily invoice counter), AUD-12 (cross-day refund adjustment).
 */

function kasirkuSanitizeTxItemsArray($rawItems): array
{
    if (!is_array($rawItems)) {
        return [];
    }
    $clean = [];
    foreach ($rawItems as $it) {
        if (!is_array($it)) {
            continue;
        }
        $clean[] = [
            'productId' => kasirkuCut((string) ($it['productId'] ?? $it['product_id'] ?? ''), 80),
            'sku' => kasirkuCut((string) ($it['sku'] ?? ''), 40),
            'name' => kasirkuCut((string) ($it['name'] ?? ''), 120),
            'price' => max(0, (int) ($it['price'] ?? 0)),
            'cost' => max(0, (int) ($it['cost'] ?? 0)),
            'qty' => max(0, (int) ($it['qty'] ?? 0)),
            'lineTotal' => max(0, (int) ($it['lineTotal'] ?? $it['line_total'] ?? ((int) ($it['price'] ?? 0) * (int) ($it['qty'] ?? 0)))),
            'netLineTotal' => max(0, (int) ($it['netLineTotal'] ?? $it['net_line_total'] ?? ((int) ($it['price'] ?? 0) * (int) ($it['qty'] ?? 0)))),
        ];
    }
    return $clean;
}

function kasirkuSanitizeExtraFeesArray($rawFees): array
{
    if (!is_array($rawFees)) {
        return [];
    }
    $clean = [];
    foreach ($rawFees as $f) {
        if (!is_array($f)) {
            continue;
        }
        $type = (($f['type'] ?? 'amount') === 'percent') ? 'percent' : 'amount';
        $val = (float) ($f['value'] ?? 0);
        if (!is_finite($val) || $val < 0) {
            $val = 0.0;
        }
        if ($type === 'percent') {
            $val = min(100.0, round($val, 2));
        } else {
            $val = (float) min(KASIRKU_MAX_MONEY, (int) round($val));
        }
        $clean[] = [
            'id' => kasirkuCut((string) ($f['id'] ?? ('fee-' . bin2hex(random_bytes(3)))), 40),
            'name' => kasirkuCut(trim((string) ($f['name'] ?? 'Biaya')), 40),
            'type' => $type,
            'value' => $val,
            'amount' => max(0, (int) ($f['amount'] ?? 0)),
        ];
    }
    return $clean;
}

function kasirkuFormatTransactionRow(array $r, bool $isMysql): array
{
    $itemsDecoded = json_decode((string) ($r['items_json'] ?? '[]'), true);
    $feesDecoded = json_decode((string) ($r['extra_fees_json'] ?? '[]'), true);
    $subtotal = max(0, (int) ($r['subtotal'] ?? 0));
    $discount = max(0, (int) ($r['discount_amount'] ?? 0));

    $tx = [
        'id' => (string) $r['id'],
        'createdAt' => kasirkuToIsoDateTime((string) $r['created_at'], $isMysql),
        'cashier' => (string) $r['cashier'],
        'customer' => (string) $r['customer'],
        'items' => kasirkuSanitizeTxItemsArray($itemsDecoded),
        'subtotal' => $subtotal,
        'discountType' => ((string) ($r['discount_type'] ?? 'amount')) === 'percent' ? 'percent' : 'amount',
        'discountInput' => (float) ($r['discount_input'] ?? 0),
        'discountAmount' => $discount,
        'netSales' => isset($r['net_sales']) ? max(0, (int) $r['net_sales']) : max(0, $subtotal - $discount),
        'cogsTotal' => max(0, (int) ($r['cogs_total'] ?? 0)),
        'extraFees' => kasirkuSanitizeExtraFeesArray($feesDecoded),
        'extraFeesTotal' => max(0, (int) ($r['extra_fees_total'] ?? 0)),
        'taxEnabled' => ((int) ($r['tax_enabled'] ?? 0)) === 1,
        'taxRate' => (float) ($r['tax_rate'] ?? 11),
        'taxAmount' => max(0, (int) ($r['tax_amount'] ?? 0)),
        'total' => max(0, (int) ($r['total'] ?? 0)),
        'paymentMethod' => (string) ($r['payment_method'] ?? 'Tunai'),
        'amountPaid' => max(0, (int) ($r['amount_paid'] ?? 0)),
        'change' => max(0, (int) ($r['change_amount'] ?? 0)),
        'reference' => (string) ($r['reference'] ?? ''),
        'status' => ((string) ($r['status'] ?? 'completed')) === 'void' ? 'void' : 'completed',
        'paymentVerified' => ((int) ($r['payment_verified'] ?? 0)) === 1,
    ];
    if (!empty($r['payment_verified_at'])) {
        $tx['paymentVerifiedAt'] = kasirkuToIsoDateTime((string) $r['payment_verified_at'], $isMysql);
    }
    if (!empty($r['voided_at'])) {
        $tx['voidedAt'] = kasirkuToIsoDateTime((string) $r['voided_at'], $isMysql);
    }
    if (!empty($r['voided_by'])) {
        $tx['voidedBy'] = (string) $r['voided_by'];
    }
    if (!empty($r['void_reason'])) {
        $tx['voidReason'] = (string) $r['void_reason'];
    }
    return $tx;
}

function kasirkuNextInvoiceId(PDO $pdo, bool $isMysql, string $storeId, string $mode, string $dateKey): string
{
    $nowDb = kasirkuToDbDateTime(null, $isMysql);
    $insSql = $isMysql
        ? 'INSERT IGNORE INTO invoice_counters (store_id, mode, date_key, last_seq, updated_at) VALUES (?, ?, ?, 0, ?)'
        : 'INSERT OR IGNORE INTO invoice_counters (store_id, mode, date_key, last_seq, updated_at) VALUES (?, ?, ?, 0, ?)';
    $pdo->prepare($insSql)->execute([$storeId, $mode, $dateKey, $nowDb]);

    $selSql = $isMysql
        ? 'SELECT last_seq FROM invoice_counters WHERE store_id = ? AND mode = ? AND date_key = ? LIMIT 1 FOR UPDATE'
        : 'SELECT last_seq FROM invoice_counters WHERE store_id = ? AND mode = ? AND date_key = ? LIMIT 1';
    $sel = $pdo->prepare($selSql);
    $sel->execute([$storeId, $mode, $dateKey]);
    $nextSeq = ((int) $sel->fetchColumn()) + 1;

    $pdo->prepare(
        'UPDATE invoice_counters SET last_seq = ?, updated_at = ? WHERE store_id = ? AND mode = ? AND date_key = ?'
    )->execute([$nextSeq, $nowDb, $storeId, $mode, $dateKey]);

    $compactDate = str_replace('-', '', $dateKey);
    $seqPart = $nextSeq < 10000 ? str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT) : (string) $nextSeq;
    return 'INV-' . $compactDate . '-' . $seqPart;
}

function kasirkuBootstrapPos(PDO $pdo, bool $isMysql, array $store, string $mode): array
{
    $storeId = $store['id'];
    $tz = (string) ($store['timezone'] ?? 'Asia/Jakarta');
    $todayKey = kasirkuStoreTodayKey($tz);

    $settings = kasirkuLoadStoreSettings($pdo, $storeId, $mode);

    // Ensure today's default capital row exists when defaultDailyCapital > 0
    $defaultCap = (int) ($settings['defaultDailyCapital'] ?? 0);
    if ($defaultCap > 0) {
        $chk = $pdo->prepare('SELECT 1 FROM daily_capitals WHERE store_id = ? AND mode = ? AND date_key = ? LIMIT 1');
        $chk->execute([$storeId, $mode, $todayKey]);
        if (!$chk->fetchColumn()) {
            $nowDb = kasirkuToDbDateTime(null, $isMysql);
            $pdo->prepare(
                'INSERT INTO daily_capitals (store_id, mode, date_key, amount, note, updated_at, updated_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $storeId,
                $mode,
                $todayKey,
                $defaultCap,
                'Modal default otomatis',
                $nowDb,
                kasirkuCut((string) ($settings['cashierName'] ?: 'Sistem'), 80),
            ]);
        }
    }

    $heldStmt = $pdo->prepare('SELECT payload_json FROM held_orders WHERE store_id = ? AND mode = ? ORDER BY sort_order ASC, created_at DESC');
    $heldStmt->execute([$storeId, $mode]);
    $heldOrders = [];
    foreach ($heldStmt->fetchAll() as $row) {
        $parsed = json_decode((string) $row['payload_json'], true);
        if (is_array($parsed) && !empty($parsed['id'])) {
            $heldOrders[] = $parsed;
        }
    }

    $capStmt = $pdo->prepare(
        'SELECT date_key, amount, note, updated_at, updated_by FROM daily_capitals WHERE store_id = ? AND mode = ? ORDER BY date_key DESC'
    );
    $capStmt->execute([$storeId, $mode]);
    $dailyCapitals = [];
    foreach ($capStmt->fetchAll() as $row) {
        $dailyCapitals[(string) $row['date_key']] = [
            'amount' => max(0, (int) $row['amount']),
            'note' => (string) $row['note'],
            'updatedAt' => kasirkuToIsoDateTime((string) $row['updated_at'], $isMysql),
            'updatedBy' => (string) $row['updated_by'],
        ];
    }

    // Load only top 20 recent transactions for fast startup (AUD-14)
    $txStmt = $pdo->prepare(
        'SELECT * FROM transactions WHERE store_id = ? AND mode = ? ORDER BY created_at DESC, id DESC LIMIT 20'
    );
    $txStmt->execute([$storeId, $mode]);
    $recentTransactions = array_map(static function (array $r) use ($isMysql): array {
        return kasirkuFormatTransactionRow($r, $isMysql);
    }, $txStmt->fetchAll());

    $profileConfigured = (trim((string) ($settings['storeName'] ?? '')) !== '')
        && (trim((string) ($settings['cashierName'] ?? '')) !== '');

    return [
        'store' => $store,
        'mode' => $mode,
        'todayKey' => $todayKey,
        'profileConfigured' => $profileConfigured,
        'settings' => $settings,
        'categories' => kasirkuLoadCategories($pdo, $storeId, $mode),
        'products' => kasirkuLoadProducts($pdo, $storeId, $mode),
        'heldOrders' => $heldOrders,
        'dailyCapitals' => (object) $dailyCapitals,
        'recentTransactions' => $recentTransactions,
    ];
}

function kasirkuCheckout(PDO $pdo, bool $isMysql, array $user, array $store, string $mode, array $body): array
{
    $storeId = $store['id'];
    $tz = (string) ($store['timezone'] ?? 'Asia/Jakarta');
    $todayKey = kasirkuStoreTodayKey($tz);
    $actor = kasirkuCut(trim((string) ($user['displayName'] ?: $user['username'])), 80);

    // Optional idempotency key from client
    $rawReqId = trim((string) ($body['clientRequestId'] ?? ''));
    $clientRequestId = null;
    if ($rawReqId !== '') {
        if (!preg_match('/^[a-zA-Z0-9_-]{8,64}$/', $rawReqId)) {
            throw new KasirKuApiException(400, 'Format clientRequestId tidak valid.', 'err.validation');
        }
        $clientRequestId = $rawReqId;
    }

    // Strict validation on requested items (reject non-numeric / XSS strings immediately — AUD-03!)
    $rawItems = $body['items'] ?? null;
    if (!is_array($rawItems) || count($rawItems) === 0) {
        throw new KasirKuApiException(400, 'Keranjang masih kosong.', 'cart.emptyWarn');
    }
    if (count($rawItems) > 200) {
        throw new KasirKuApiException(422, 'Terlalu banyak jenis item dalam satu transaksi.', 'err.validation');
    }

    $mergedCart = [];
    foreach ($rawItems as $it) {
        if (!is_array($it)) {
            throw new KasirKuApiException(422, 'Item transaksi tidak valid.', 'err.validation');
        }
        $pid = trim((string) ($it['productId'] ?? ''));
        if ($pid === '') {
            throw new KasirKuApiException(422, 'ID produk tidak boleh kosong.', 'err.validation');
        }
        $qty = kasirkuParseBoundedInt($it['qty'] ?? null, 1, 100000, 'Jumlah (qty) item harus bilangan bulat >= 1.');
        if (!isset($mergedCart[$pid])) {
            $mergedCart[$pid] = 0;
        }
        $mergedCart[$pid] += $qty;
        if ($mergedCart[$pid] > 100000) {
            throw new KasirKuApiException(422, 'Jumlah item melebihi batas.', 'err.validation');
        }
    }

    // Strict validation on discount & extraFees
    $discountType = (($body['discountType'] ?? 'amount') === 'percent') ? 'percent' : 'amount';
    $rawDiscVal = $body['discountInput'] ?? 0;
    if (is_bool($rawDiscVal) || is_array($rawDiscVal) || is_object($rawDiscVal) || !is_numeric($rawDiscVal)) {
        throw new KasirKuApiException(422, 'Nilai diskon tidak valid.', 'err.validation');
    }
    $discountInput = (float) $rawDiscVal;
    if (!is_finite($discountInput) || $discountInput < 0) {
        throw new KasirKuApiException(422, 'Nilai diskon tidak boleh negatif.', 'err.validation');
    }
    if ($discountType === 'percent') {
        $discountInput = min(100.0, round($discountInput, 2));
    } else {
        $discountInput = (float) min(KASIRKU_MAX_MONEY, (int) round($discountInput));
    }

    $rawFees = $body['extraFees'] ?? [];
    if (!is_array($rawFees)) {
        throw new KasirKuApiException(422, 'Format biaya tambahan tidak valid.', 'err.validation');
    }
    if (count($rawFees) > 20) {
        throw new KasirKuApiException(422, 'Maksimal 20 biaya tambahan per transaksi.', 'err.validation');
    }
    $cleanFeeInputs = [];
    foreach ($rawFees as $rf) {
        if (!is_array($rf)) {
            throw new KasirKuApiException(422, 'Format biaya tambahan tidak valid.', 'err.validation');
        }
        $fname = kasirkuCut(trim((string) ($rf['name'] ?? '')), 40);
        if ($fname === '') {
            throw new KasirKuApiException(422, 'Nama biaya tambahan wajib diisi.', 'fee.nameReqErr');
        }
        $ftype = (($rf['type'] ?? 'amount') === 'percent') ? 'percent' : 'amount';
        $frawVal = $rf['value'] ?? null;
        if (is_bool($frawVal) || is_array($frawVal) || is_object($frawVal) || !is_numeric($frawVal)) {
            throw new KasirKuApiException(422, 'Nilai biaya tambahan harus berupa angka.', 'err.validation');
        }
        $fval = (float) $frawVal;
        if (!is_finite($fval) || $fval < 0) {
            throw new KasirKuApiException(422, 'Nilai biaya tambahan tidak valid.', 'fee.valReqErr');
        }
        $fval = $ftype === 'percent' ? min(100.0, round($fval, 2)) : (float) min(KASIRKU_MAX_MONEY, (int) round($fval));
        $fidRaw = trim((string) ($rf['id'] ?? ''));
        $fid = ($fidRaw !== '' && preg_match('/^[a-zA-Z0-9_-]{1,40}$/', $fidRaw)) ? $fidRaw : ('fee-' . bin2hex(random_bytes(3)));
        $cleanFeeInputs[] = [
            'id' => $fid,
            'name' => $fname,
            'type' => $ftype,
            'value' => $fval,
        ];
    }

    $taxEnabled = !empty($body['taxEnabled']);
    $customer = $mode === 'retail' ? '' : kasirkuCut(trim((string) ($body['customer'] ?? '')), 60);
    if ($mode !== 'retail' && $customer === '') {
        $customer = 'Pelanggan Umum';
    }
    $reference = kasirkuCut(trim((string) ($body['reference'] ?? '')), 80);
    $paymentVerifiedInput = !empty($body['paymentVerified']);
    $reqMethodId = trim((string) ($body['paymentMethodId'] ?? ''));
    $reqMethodName = trim((string) ($body['paymentMethod'] ?? ''));

    // Sort product IDs alphabetically to prevent InnoDB deadlocks during concurrent checkouts
    $productIds = array_keys($mergedCart);
    sort($productIds, SORT_STRING);

    kasirkuBeginTx($pdo, $isMysql);
    try {
        // 1. Idempotency check
        if ($clientRequestId !== null) {
            $idemStmt = $pdo->prepare(
                'SELECT * FROM transactions WHERE store_id = ? AND mode = ? AND client_request_id = ? LIMIT 1'
            );
            $idemStmt->execute([$storeId, $mode, $clientRequestId]);
            $existingTx = $idemStmt->fetch();
            if ($existingTx) {
                $stockRows = [];
                $placeholders = implode(',', array_fill(0, count($productIds), '?'));
                $stStmt = $pdo->prepare(
                    "SELECT id, stock FROM products WHERE store_id = ? AND mode = ? AND id IN ({$placeholders})"
                );
                $stStmt->execute(array_merge([$storeId, $mode], $productIds));
                foreach ($stStmt->fetchAll() as $sr) {
                    $stockRows[] = ['productId' => (string) $sr['id'], 'stock' => max(0, (int) $sr['stock'])];
                }
                kasirkuCommitTx($pdo, $isMysql);
                return [
                    'replayed' => true,
                    'transaction' => kasirkuFormatTransactionRow($existingTx, $isMysql),
                    'updatedStocks' => $stockRows,
                ];
            }
        }

        // 2. Load authoritative settings & payment method from DB
        $settings = kasirkuLoadStoreSettings($pdo, $storeId, $mode);
        $methods = $settings['paymentMethods'] ?? kasirkuDefaultPaymentMethods();
        $selectedMethod = null;
        foreach ($methods as $m) {
            if (($m['enabled'] ?? true) === false) {
                continue;
            }
            if ($reqMethodId !== '' && $m['id'] === $reqMethodId) {
                $selectedMethod = $m;
                break;
            }
            if ($reqMethodId === '' && $reqMethodName !== '' && strtolower($m['name']) === strtolower($reqMethodName)) {
                $selectedMethod = $m;
                break;
            }
        }
        if ($selectedMethod === null) {
            kasirkuRollbackTx($pdo, $isMysql);
            throw new KasirKuApiException(422, 'Metode pembayaran tidak aktif atau tidak ditemukan.', 'err.validation');
        }
        $isCash = ($selectedMethod['type'] === 'cash');

        // 3. Lock & verify products + stock in DB
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $lockSql = $isMysql
            ? "SELECT id, sku, name, price, cost, stock, unit FROM products WHERE store_id = ? AND mode = ? AND id IN ({$placeholders}) FOR UPDATE"
            : "SELECT id, sku, name, price, cost, stock, unit FROM products WHERE store_id = ? AND mode = ? AND id IN ({$placeholders})";
        $prodStmt = $pdo->prepare($lockSql);
        $prodStmt->execute(array_merge([$storeId, $mode], $productIds));

        $prodMap = [];
        foreach ($prodStmt->fetchAll() as $pRow) {
            $prodMap[(string) $pRow['id']] = $pRow;
        }

        $txItems = [];
        $subtotal = 0;
        $cogsTotal = 0;
        $updatedStocks = [];
        $stockEvents = [];

        foreach ($productIds as $pid) {
            if (!isset($prodMap[$pid])) {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(404, 'Produk tidak ditemukan atau sudah dihapus.', 'err.notFound');
            }
            $prod = $prodMap[$pid];
            $qty = $mergedCart[$pid];
            $stockBefore = max(0, (int) $prod['stock']);
            if ($stockBefore < $qty) {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(
                    409,
                    'Stok "' . (string) $prod['name'] . '" tidak mencukupi (tersisa ' . $stockBefore . ').',
                    'pay.stockNotEnough',
                    ['productId' => $pid, 'productName' => (string) $prod['name'], 'availableStock' => $stockBefore]
                );
            }

            $unitPrice = max(0, (int) $prod['price']);
            $unitCost = max(0, (int) $prod['cost']);
            $lineTotal = $unitPrice * $qty;
            $subtotal += $lineTotal;
            $cogsTotal += $unitCost * $qty;

            $txItems[] = [
                'productId' => $pid,
                'sku' => (string) $prod['sku'],
                'name' => (string) $prod['name'],
                'price' => $unitPrice,
                'cost' => $unitCost,
                'qty' => $qty,
                'lineTotal' => $lineTotal,
                'netLineTotal' => $lineTotal,
            ];
            $updatedStocks[] = [
                'productId' => $pid,
                'stock' => $stockBefore - $qty,
            ];
        }

        // 4. Server-authoritative discount, proportional net_line_total, extra fees, tax & total
        if ($discountType === 'percent') {
            $discountAmount = (int) round(($subtotal * $discountInput) / 100);
        } else {
            $discountAmount = min($subtotal, (int) round($discountInput));
        }
        $discountAmount = max(0, min($subtotal, $discountAmount));
        $netSales = max(0, $subtotal - $discountAmount);

        $allocatedSum = 0;
        $largestIdx = -1;
        $largestGross = -1;
        foreach ($txItems as $idx => $ti) {
            if ($ti['lineTotal'] > $largestGross) {
                $largestGross = $ti['lineTotal'];
                $largestIdx = $idx;
            }
            $netLine = $subtotal > 0 ? (int) round(($ti['lineTotal'] * $netSales) / $subtotal) : 0;
            $txItems[$idx]['netLineTotal'] = max(0, $netLine);
            $allocatedSum += $txItems[$idx]['netLineTotal'];
        }
        if ($largestIdx >= 0 && $allocatedSum !== $netSales) {
            $txItems[$largestIdx]['netLineTotal'] = max(0, $txItems[$largestIdx]['netLineTotal'] + ($netSales - $allocatedSum));
        }

        $computedFees = [];
        $extraFeesTotal = 0;
        foreach ($cleanFeeInputs as $fi) {
            $amt = $fi['type'] === 'percent'
                ? (int) round(($netSales * $fi['value']) / 100)
                : (int) round($fi['value']);
            $amt = max(0, $amt);
            $extraFeesTotal += $amt;
            $computedFees[] = [
                'id' => $fi['id'],
                'name' => $fi['name'],
                'type' => $fi['type'],
                'value' => $fi['value'],
                'amount' => $amt,
            ];
        }

        $taxRate = max(0.0, min(50.0, (float) ($settings['taxRate'] ?? 11.0)));
        $taxBase = $netSales + $extraFeesTotal;
        $taxAmount = $taxEnabled ? (int) round(($taxBase * $taxRate) / 100) : 0;
        $total = $taxBase + $taxAmount;

        // 5. Verify payment amount / non-cash cashier confirmation
        if ($isCash) {
            $amountPaid = kasirkuParseBoundedInt($body['amountPaid'] ?? 0, 0, KASIRKU_MAX_MONEY * 10, 'Nominal tunai tidak valid.');
            if ($amountPaid < $total) {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(
                    422,
                    'Uang tunai yang diterima masih kurang dari total tagihan.',
                    'pay.cashInsufficient',
                    ['totalDue' => $total]
                );
            }
            $changeAmount = $amountPaid - $total;
            $paymentVerified = 0;
            $paymentVerifiedAtDb = null;
            $reference = '';
        } else {
            if (!$paymentVerifiedInput) {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(
                    422,
                    'Verifikasi dulu: pastikan dana sudah masuk sebelum konfirmasi pembayaran.',
                    'pay.verifyRequiredErr'
                );
            }
            $amountPaid = $total;
            $changeAmount = 0;
            $paymentVerified = 1;
            $paymentVerifiedAtDb = kasirkuToDbDateTime(null, $isMysql);
        }

        // 6. Generate atomic sequential invoice ID (AUD-05)
        $invoiceId = kasirkuNextInvoiceId($pdo, $isMysql, $storeId, $mode, $todayKey);
        $nowDb = kasirkuToDbDateTime(null, $isMysql);

        // 7. Persist transaction, items, atomic stock updates & stock movements
        $updStockStmt = $pdo->prepare(
            'UPDATE products SET stock = stock - ?, updated_at = ? WHERE store_id = ? AND mode = ? AND id = ? AND stock >= ?'
        );
        foreach ($txItems as $ti) {
            $pid = $ti['productId'];
            $qty = $ti['qty'];
            $before = max(0, (int) $prodMap[$pid]['stock']);
            $updStockStmt->execute([$qty, $nowDb, $storeId, $mode, $pid, $qty]);
            if ($updStockStmt->rowCount() !== 1) {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(409, 'Stok berubah saat transaksi diproses. Silakan coba lagi.', 'pay.stockNotEnough');
            }
            $stockEvents[] = [
                'productId' => $pid,
                'productName' => $ti['name'],
                'delta' => -$qty,
                'stockBefore' => $before,
                'stockAfter' => $before - $qty,
                'reason' => 'sale',
                'note' => $invoiceId,
                'createdAt' => gmdate('c'),
            ];
        }

        $pdo->prepare(
            'INSERT INTO transactions (
                store_id, mode, id, client_request_id, created_at, created_by_user_id, cashier, customer,
                items_json, subtotal, discount_type, discount_input, discount_amount, net_sales, cogs_total,
                extra_fees_json, extra_fees_total, tax_enabled, tax_rate, tax_amount, total,
                payment_method, amount_paid, change_amount, reference, status, voided_at, voided_by, void_reason,
                payment_verified, payment_verified_at, sort_order
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL, NULL, ?, ?, 0)'
        )->execute([
            $storeId,
            $mode,
            $invoiceId,
            $clientRequestId,
            $nowDb,
            (int) $user['id'],
            $actor,
            $customer,
            json_encode($txItems, JSON_UNESCAPED_UNICODE),
            $subtotal,
            $discountType,
            $discountInput,
            $discountAmount,
            $netSales,
            $cogsTotal,
            json_encode($computedFees, JSON_UNESCAPED_UNICODE),
            $extraFeesTotal,
            $taxEnabled ? 1 : 0,
            $taxRate,
            $taxAmount,
            $total,
            (string) $selectedMethod['name'],
            $amountPaid,
            $changeAmount,
            $reference,
            'completed',
            $paymentVerified,
            $paymentVerifiedAtDb,
        ]);

        $insItem = $pdo->prepare(
            'INSERT INTO transaction_items (store_id, mode, transaction_id, product_id, sku, name, price, cost, qty, line_total, net_line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($txItems as $ti) {
            $insItem->execute([
                $storeId,
                $mode,
                $invoiceId,
                $ti['productId'],
                $ti['sku'],
                $ti['name'],
                $ti['price'],
                $ti['cost'],
                $ti['qty'],
                $ti['lineTotal'],
                $ti['netLineTotal'],
            ]);
        }

        apiRecordStockMovements($pdo, $isMysql, $storeId, $mode, $stockEvents, $actor);
        kasirkuCommitTx($pdo, $isMysql);

        $txOut = [
            'id' => $invoiceId,
            'createdAt' => kasirkuToIsoDateTime($nowDb, $isMysql),
            'cashier' => $actor,
            'customer' => $customer,
            'items' => $txItems,
            'subtotal' => $subtotal,
            'discountType' => $discountType,
            'discountInput' => $discountInput,
            'discountAmount' => $discountAmount,
            'netSales' => $netSales,
            'cogsTotal' => $cogsTotal,
            'extraFees' => $computedFees,
            'extraFeesTotal' => $extraFeesTotal,
            'taxEnabled' => $taxEnabled,
            'taxRate' => $taxRate,
            'taxAmount' => $taxAmount,
            'total' => $total,
            'paymentMethod' => (string) $selectedMethod['name'],
            'amountPaid' => $amountPaid,
            'change' => $changeAmount,
            'reference' => $reference,
            'status' => 'completed',
            'paymentVerified' => $paymentVerified === 1,
        ];
        if ($paymentVerifiedAtDb !== null) {
            $txOut['paymentVerifiedAt'] = kasirkuToIsoDateTime($paymentVerifiedAtDb, $isMysql);
        }

        return [
            'replayed' => false,
            'transaction' => $txOut,
            'updatedStocks' => $updatedStocks,
        ];
    } catch (KasirKuApiException $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    } catch (Throwable $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    }
}

function kasirkuVoidTransaction(PDO $pdo, bool $isMysql, array $user, array $store, string $mode, array $body): array
{
    // RBAC: Only store owner or admin can void completed transactions (AUD-02)
    apiRequireStoreRole($store, ['owner', 'admin']);

    $storeId = $store['id'];
    $tz = (string) ($store['timezone'] ?? 'Asia/Jakarta');
    $todayKey = kasirkuStoreTodayKey($tz);
    $txId = trim((string) ($body['transactionId'] ?? ''));
    $reason = kasirkuCut(trim((string) ($body['reason'] ?? '')), 160);
    $refundFromTodayDrawer = array_key_exists('refundFromTodayDrawer', $body)
        ? !empty($body['refundFromTodayDrawer'])
        : true;
    $actor = kasirkuCut(trim((string) ($user['displayName'] ?: $user['username'])), 80);

    if ($txId === '') {
        throw new KasirKuApiException(400, 'ID transaksi wajib diisi.', 'err.validation');
    }

    kasirkuBeginTx($pdo, $isMysql);
    try {
        $selSql = $isMysql
            ? 'SELECT * FROM transactions WHERE store_id = ? AND mode = ? AND id = ? LIMIT 1 FOR UPDATE'
            : 'SELECT * FROM transactions WHERE store_id = ? AND mode = ? AND id = ? LIMIT 1';
        $sel = $pdo->prepare($selSql);
        $sel->execute([$storeId, $mode, $txId]);
        $txRow = $sel->fetch();
        if (!$txRow) {
            kasirkuRollbackTx($pdo, $isMysql);
            throw new KasirKuApiException(404, 'Transaksi tidak ditemukan.', 'err.notFound');
        }
        if ((string) $txRow['status'] === 'void') {
            kasirkuRollbackTx($pdo, $isMysql);
            throw new KasirKuApiException(409, 'Transaksi ini sudah dibatalkan sebelumnya.', 'err.validation');
        }

        $nowDb = kasirkuToDbDateTime(null, $isMysql);
        $pdo->prepare(
            'UPDATE transactions SET status = ?, voided_at = ?, voided_by = ?, void_reason = ? WHERE store_id = ? AND mode = ? AND id = ?'
        )->execute(['void', $nowDb, $actor, $reason !== '' ? $reason : null, $storeId, $mode, $txId]);

        $itemsStmt = $pdo->prepare(
            'SELECT product_id, name, qty FROM transaction_items WHERE store_id = ? AND mode = ? AND transaction_id = ?'
        );
        $itemsStmt->execute([$storeId, $mode, $txId]);
        $itemRows = $itemsStmt->fetchAll();

        $stockEvents = [];
        $updatedStocks = [];
        foreach ($itemRows as $it) {
            $pid = (string) $it['product_id'];
            $qty = max(0, (int) $it['qty']);
            if ($pid === '' || $qty <= 0) {
                continue;
            }
            $pSelSql = $isMysql
                ? 'SELECT stock, name FROM products WHERE store_id = ? AND mode = ? AND id = ? LIMIT 1 FOR UPDATE'
                : 'SELECT stock, name FROM products WHERE store_id = ? AND mode = ? AND id = ? LIMIT 1';
            $pSel = $pdo->prepare($pSelSql);
            $pSel->execute([$storeId, $mode, $pid]);
            $prod = $pSel->fetch();
            if (!$prod) {
                continue;
            }
            $before = max(0, (int) $prod['stock']);
            $after = min(KASIRKU_MAX_STOCK, $before + $qty);
            $pdo->prepare('UPDATE products SET stock = ?, updated_at = ? WHERE store_id = ? AND mode = ? AND id = ?')
                ->execute([$after, $nowDb, $storeId, $mode, $pid]);

            $updatedStocks[] = ['productId' => $pid, 'stock' => $after];
            $stockEvents[] = [
                'productId' => $pid,
                'productName' => (string) $prod['name'],
                'delta' => $after - $before,
                'stockBefore' => $before,
                'stockAfter' => $after,
                'reason' => 'void',
                'note' => 'Void ' . $txId,
                'createdAt' => gmdate('c'),
            ];
        }

        if (count($stockEvents) > 0) {
            apiRecordStockMovements($pdo, $isMysql, $storeId, $mode, $stockEvents, $actor);
        }

        // Cross-day cash refund drawer reconciliation (AUD-12)
        $drawerAdjustment = null;
        $txCreatedIso = kasirkuToIsoDateTime((string) $txRow['created_at'], $isMysql);
        $txDateKey = kasirkuDateKeyForIso($txCreatedIso, $tz);
        $isCashTx = strtolower(trim((string) $txRow['payment_method'])) === 'tunai';

        if ($isCashTx && $txDateKey !== $todayKey && $refundFromTodayDrawer) {
            $refundAmt = -max(0, (int) $txRow['total']);
            if ($refundAmt !== 0) {
                $adjId = 'adj_' . bin2hex(random_bytes(8));
                $adjNote = kasirkuCut('Refund void ' . $txId . ($reason !== '' ? ': ' . $reason : ''), 160);
                $pdo->prepare(
                    'INSERT INTO cash_drawer_adjustments (id, store_id, mode, date_key, delta_amount, reason, related_tx_id, note, actor, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$adjId, $storeId, $mode, $todayKey, $refundAmt, 'void_refund', $txId, $adjNote, $actor, $nowDb]);
                $drawerAdjustment = [
                    'id' => $adjId,
                    'dateKey' => $todayKey,
                    'deltaAmount' => $refundAmt,
                    'note' => $adjNote,
                ];
            }
        }

        $finalStmt = $pdo->prepare('SELECT * FROM transactions WHERE store_id = ? AND mode = ? AND id = ? LIMIT 1');
        $finalStmt->execute([$storeId, $mode, $txId]);
        $updatedTx = kasirkuFormatTransactionRow($finalStmt->fetch(), $isMysql);

        kasirkuCommitTx($pdo, $isMysql);

        return [
            'transaction' => $updatedTx,
            'updatedStocks' => $updatedStocks,
            'drawerAdjustment' => $drawerAdjustment,
        ];
    } catch (KasirKuApiException $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    } catch (Throwable $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    }
}

function kasirkuSaveHeldOrder(PDO $pdo, bool $isMysql, array $store, string $mode, array $body): array
{
    $storeId = $store['id'];
    $held = is_array($body['heldOrder'] ?? null) ? $body['heldOrder'] : $body;

    $rawId = trim((string) ($held['id'] ?? ''));
    $id = ($rawId !== '' && preg_match('/^[a-zA-Z0-9_-]{3,48}$/', $rawId))
        ? $rawId
        : ('HLD-' . strtoupper(bin2hex(random_bytes(5))));

    $rawCart = is_array($held['cart'] ?? null) ? $held['cart'] : [];
    if (count($rawCart) === 0) {
        throw new KasirKuApiException(400, 'Keranjang masih kosong.', 'cart.emptyWarn');
    }

    $cleanCart = [];
    foreach ($rawCart as $ci) {
        if (!is_array($ci) || empty($ci['productId'])) {
            continue;
        }
        $cleanCart[] = [
            'productId' => kasirkuCut((string) $ci['productId'], 80),
            'qty' => max(1, min(100000, (int) ($ci['qty'] ?? 1))),
        ];
    }
    if (count($cleanCart) === 0) {
        throw new KasirKuApiException(400, 'Keranjang masih kosong.', 'cart.emptyWarn');
    }

    $cleanFees = kasirkuSanitizeExtraFeesArray($held['extraFees'] ?? []);
    $createdIso = isset($held['createdAt']) ? kasirkuToIsoDateTime((string) $held['createdAt'], false) : gmdate('c');
    $nowDb = kasirkuToDbDateTime($createdIso, $isMysql);

    $record = [
        'id' => $id,
        'createdAt' => $createdIso,
        'customerName' => $mode === 'retail' ? '' : kasirkuCut(trim((string) ($held['customerName'] ?? '')), 60),
        'cart' => $cleanCart,
        'discountType' => (($held['discountType'] ?? 'amount') === 'percent') ? 'percent' : 'amount',
        'discountValue' => max(0.0, (float) ($held['discountValue'] ?? 0)),
        'extraFees' => $cleanFees,
        'taxEnabled' => !empty($held['taxEnabled']),
        'itemCount' => max(0, (int) ($held['itemCount'] ?? 0)),
        'totalPreview' => max(0, (int) ($held['totalPreview'] ?? 0)),
    ];
    $json = json_encode($record, JSON_UNESCAPED_UNICODE);

    if ($isMysql) {
        $pdo->prepare(
            'INSERT INTO held_orders (store_id, mode, id, created_at, payload_json, sort_order)
             VALUES (?, ?, ?, ?, ?, 0)
             ON DUPLICATE KEY UPDATE payload_json = VALUES(payload_json), created_at = VALUES(created_at)'
        )->execute([$storeId, $mode, $id, $nowDb, $json]);
    } else {
        $pdo->prepare(
            'INSERT INTO held_orders (store_id, mode, id, created_at, payload_json, sort_order)
             VALUES (?, ?, ?, ?, ?, 0)
             ON CONFLICT(store_id, mode, id) DO UPDATE SET payload_json = excluded.payload_json, created_at = excluded.created_at'
        )->execute([$storeId, $mode, $id, $nowDb, $json]);
    }

    return ['heldOrder' => $record];
}

function kasirkuDeleteHeldOrder(PDO $pdo, array $store, string $mode, array $body): array
{
    $id = trim((string) ($body['id'] ?? ''));
    if ($id === '') {
        throw new KasirKuApiException(400, 'ID transaksi ditahan tidak valid.', 'err.validation');
    }
    $pdo->prepare('DELETE FROM held_orders WHERE store_id = ? AND mode = ? AND id = ?')
        ->execute([$store['id'], $mode, $id]);
    return ['deletedId' => $id];
}

function kasirkuSaveDailyCapital(PDO $pdo, bool $isMysql, array $user, array $store, string $mode, array $body): array
{
    $storeId = $store['id'];
    $tz = (string) ($store['timezone'] ?? 'Asia/Jakarta');
    $todayKey = kasirkuStoreTodayKey($tz);
    $dateKey = trim((string) ($body['dateKey'] ?? $todayKey));

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateKey)) {
        throw new KasirKuApiException(400, 'Format tanggal tidak valid.', 'err.validation');
    }

    // RBAC: cashiers may only record opening float for TODAY (AUD-02)
    if ($store['role'] === 'cashier' && $dateKey !== $todayKey) {
        throw new KasirKuApiException(
            403,
            'Kasir hanya dapat mengatur modal awal untuk hari ini.',
            'err.forbiddenRole'
        );
    }

    $amount = kasirkuParseBoundedInt($body['amount'] ?? 0, 0, KASIRKU_MAX_MONEY, 'Nominal modal awal tidak valid.');
    $note = kasirkuCut(trim((string) ($body['note'] ?? '')), 160);
    $actor = kasirkuCut(trim((string) ($user['displayName'] ?: $user['username'])), 80);
    $nowDb = kasirkuToDbDateTime(null, $isMysql);

    if ($isMysql) {
        $pdo->prepare(
            'INSERT INTO daily_capitals (store_id, mode, date_key, amount, note, updated_at, updated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE amount = VALUES(amount), note = VALUES(note), updated_at = VALUES(updated_at), updated_by = VALUES(updated_by)'
        )->execute([$storeId, $mode, $dateKey, $amount, $note, $nowDb, $actor]);
    } else {
        $pdo->prepare(
            'INSERT INTO daily_capitals (store_id, mode, date_key, amount, note, updated_at, updated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT(store_id, mode, date_key) DO UPDATE SET amount = excluded.amount, note = excluded.note, updated_at = excluded.updated_at, updated_by = excluded.updated_by'
        )->execute([$storeId, $mode, $dateKey, $amount, $note, $nowDb, $actor]);
    }

    return [
        'dateKey' => $dateKey,
        'entry' => [
            'amount' => $amount,
            'note' => $note,
            'updatedAt' => kasirkuToIsoDateTime($nowDb, $isMysql),
            'updatedBy' => $actor,
        ],
    ];
}
