<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Paginated History & Accurate Accounting Reports Service
 * Fixes AUD-12 (Net Sales, COGS, Extra Fees, Tax separation & cross-day drawer reconciliation)
 * and AUD-14 (server-side pagination instead of unbounded full-table dump).
 */

function kasirkuTxMatchesBounds(string $iso, array $bounds): bool
{
    if ($bounds['startUtcTs'] === null || $bounds['endUtcTs'] === null) {
        return true;
    }
    $ts = strtotime($iso);
    if ($ts === false) {
        return false;
    }
    return $ts >= $bounds['startUtcTs'] && $ts <= $bounds['endUtcTs'];
}

function kasirkuListTransactions(PDO $pdo, bool $isMysql, array $store, string $mode, array $query): array
{
    $storeId = $store['id'];
    $tz = (string) ($store['timezone'] ?? 'Asia/Jakarta');
    $period = strtolower(trim((string) ($query['period'] ?? 'all')));
    if (!in_array($period, ['today', '7days', '30days', 'month', 'all'], true)) {
        $period = 'all';
    }
    $paymentMethod = trim((string) ($query['paymentMethod'] ?? 'all'));
    $search = strtolower(trim((string) ($query['search'] ?? '')));
    $isExport = (($query['export'] ?? '') === '1');
    $page = max(1, (int) ($query['page'] ?? 1));
    $pageSize = $isExport ? 5000 : max(1, min(100, (int) ($query['pageSize'] ?? 10)));

    $bounds = kasirkuPeriodBoundsUtc($period, $tz);

    $sql = 'SELECT * FROM transactions WHERE store_id = ? AND mode = ?';
    $params = [$storeId, $mode];
    if ($paymentMethod !== '' && $paymentMethod !== 'all') {
        $sql .= ' AND payment_method = ?';
        $params[] = $paymentMethod;
    }
    $sql .= ' ORDER BY created_at DESC, id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $filtered = [];
    $completedCount = 0;
    $voidCount = 0;
    $netSalesTotal = 0;
    $grossCollectedTotal = 0;

    foreach ($stmt->fetchAll() as $row) {
        $iso = kasirkuToIsoDateTime((string) $row['created_at'], $isMysql);
        if (!kasirkuTxMatchesBounds($iso, $bounds)) {
            continue;
        }
        if ($search !== '') {
            $idMatch = strpos(strtolower((string) $row['id']), $search) !== false;
            $custMatch = strpos(strtolower((string) $row['customer']), $search) !== false;
            $cashierMatch = strpos(strtolower((string) $row['cashier']), $search) !== false;
            $refMatch = strpos(strtolower((string) $row['reference']), $search) !== false;
            if (!$idMatch && !$custMatch && !$cashierMatch && !$refMatch) {
                continue;
            }
        }

        $tx = kasirkuFormatTransactionRow($row, $isMysql);
        $filtered[] = $tx;
        if ($tx['status'] === 'void') {
            $voidCount++;
        } else {
            $completedCount++;
            $netSalesTotal += $tx['netSales'];
            $grossCollectedTotal += $tx['total'];
        }
    }

    // Distinct payment methods ever recorded (for history dropdown filter)
    $pmStmt = $pdo->prepare('SELECT DISTINCT payment_method FROM transactions WHERE store_id = ? AND mode = ? ORDER BY payment_method ASC');
    $pmStmt->execute([$storeId, $mode]);
    $usedMethods = array_map(static function (array $r): string {
        return (string) $r['payment_method'];
    }, $pmStmt->fetchAll());

    $total = count($filtered);
    $totalPages = max(1, (int) ceil($total / $pageSize));
    $safePage = min($page, $totalPages);
    $offset = ($safePage - 1) * $pageSize;
    $items = array_slice($filtered, $offset, $pageSize);

    return [
        'items' => $items,
        'pagination' => [
            'page' => $safePage,
            'pageSize' => $pageSize,
            'total' => $total,
            'totalPages' => $totalPages,
            'startNum' => $total === 0 ? 0 : ($offset + 1),
            'endNum' => min($offset + $pageSize, $total),
        ],
        'summary' => [
            'completedCount' => $completedCount,
            'voidCount' => $voidCount,
            'netSalesTotal' => $netSalesTotal,
            'grossCollectedTotal' => $grossCollectedTotal,
        ],
        'usedPaymentMethods' => $usedMethods,
    ];
}

function kasirkuAggregateItems(array $txRows): array
{
    $map = [];
    foreach ($txRows as $tx) {
        if ($tx['status'] === 'void') {
            continue;
        }
        foreach ($tx['items'] as $it) {
            $key = $it['productId'] !== '' ? $it['productId'] : $it['name'];
            if (!isset($map[$key])) {
                $map[$key] = [
                    'productId' => $it['productId'],
                    'name' => $it['name'],
                    'qty' => 0,
                    'grossTotal' => 0,
                    'netRevenue' => 0,
                    'costTotal' => 0,
                ];
            }
            $qty = max(0, (int) $it['qty']);
            $grossLine = isset($it['lineTotal']) ? (int) $it['lineTotal'] : ((int) $it['price'] * $qty);
            $netLine = isset($it['netLineTotal']) ? (int) $it['netLineTotal'] : $grossLine;

            $map[$key]['qty'] += $qty;
            $map[$key]['grossTotal'] += $grossLine;
            $map[$key]['netRevenue'] += $netLine;
            $map[$key]['costTotal'] += ((int) $it['cost']) * $qty;
        }
    }

    $result = [];
    foreach ($map as $entry) {
        $qty = $entry['qty'];
        $entry['unitPrice'] = $qty > 0 ? (int) round($entry['grossTotal'] / $qty) : 0;
        $entry['grossProfit'] = $entry['netRevenue'] - $entry['costTotal'];
        $result[] = $entry;
    }

    usort($result, static function (array $a, array $b): int {
        if ($b['qty'] !== $a['qty']) {
            return $b['qty'] <=> $a['qty'];
        }
        if ($b['netRevenue'] !== $a['netRevenue']) {
            return $b['netRevenue'] <=> $a['netRevenue'];
        }
        return strcmp($a['name'], $b['name']);
    });

    return $result;
}

function kasirkuBuildChartBuckets(string $period, array $activeTx, string $tzName): array
{
    $tz = new DateTimeZone(kasirkuNormalizeTimezone($tzName));
    $todayLocal = (new DateTimeImmutable('now', $tz))->setTime(0, 0, 0);

    if ($period === 'today') {
        $slots = [
            ['key' => '00-06', 'label' => '00-06', 'startH' => 0, 'endH' => 6, 'total' => 0],
            ['key' => '06-10', 'label' => '06-10', 'startH' => 6, 'endH' => 10, 'total' => 0],
            ['key' => '10-14', 'label' => '10-14', 'startH' => 10, 'endH' => 14, 'total' => 0],
            ['key' => '14-18', 'label' => '14-18', 'startH' => 14, 'endH' => 18, 'total' => 0],
            ['key' => '18-22', 'label' => '18-22', 'startH' => 18, 'endH' => 22, 'total' => 0],
            ['key' => '22-24', 'label' => '22-24', 'startH' => 22, 'endH' => 24, 'total' => 0],
        ];
        foreach ($activeTx as $tx) {
            $dt = (new DateTimeImmutable($tx['createdAt']))->setTimezone($tz);
            $h = (int) $dt->format('G');
            foreach ($slots as $idx => $slot) {
                if ($h >= $slot['startH'] && $h < $slot['endH']) {
                    $slots[$idx]['total'] += $tx['netSales'];
                    break;
                }
            }
        }
        return array_map(static function (array $s): array {
            return ['key' => $s['key'], 'label' => $s['label'], 'total' => $s['total']];
        }, $slots);
    }

    if ($period === '30days') {
        $buckets = [];
        $dayIdx = [];
        for ($b = 0; $b < 6; $b++) {
            $startOff = 29 - ($b * 5);
            $endOff = 25 - ($b * 5);
            $sDate = $todayLocal->modify('-' . $startOff . ' days');
            $eDate = $todayLocal->modify('-' . $endOff . ' days');
            for ($off = $startOff; $off >= $endOff; $off--) {
                $d = $todayLocal->modify('-' . $off . ' days');
                $dayIdx[$d->format('Y-m-d')] = $b;
            }
            $buckets[] = [
                'key' => $sDate->format('Y-m-d') . '_' . $eDate->format('Y-m-d'),
                'startDate' => $sDate->format('Y-m-d'),
                'endDate' => $eDate->format('Y-m-d'),
                'label' => $sDate->format('d/m') . '-' . $eDate->format('d/m'),
                'total' => 0,
            ];
        }
        foreach ($activeTx as $tx) {
            $dk = kasirkuDateKeyForIso($tx['createdAt'], $tzName);
            if (isset($dayIdx[$dk])) {
                $buckets[$dayIdx[$dk]]['total'] += $tx['netSales'];
            }
        }
        return $buckets;
    }

    if ($period === 'all') {
        $monthMap = [];
        foreach ($activeTx as $tx) {
            $dt = (new DateTimeImmutable($tx['createdAt']))->setTimezone($tz);
            $key = $dt->format('Y-m');
            if (!isset($monthMap[$key])) {
                $monthMap[$key] = ['key' => $key, 'label' => $dt->format('M y'), 'total' => 0];
            }
            $monthMap[$key]['total'] += $tx['netSales'];
        }
        ksort($monthMap);
        $list = array_values($monthMap);
        if (count($list) === 0) {
            return [['key' => $todayLocal->format('Y-m'), 'label' => $todayLocal->format('M y'), 'total' => 0]];
        }
        return count($list) > 8 ? array_slice($list, -8) : $list;
    }

    // Default: 7days
    $days = [];
    $idxMap = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = $todayLocal->modify('-' . $i . ' days');
        $dk = $d->format('Y-m-d');
        $idxMap[$dk] = count($days);
        $days[] = ['key' => $dk, 'label' => $d->format('d M'), 'total' => 0];
    }
    foreach ($activeTx as $tx) {
        $dk = kasirkuDateKeyForIso($tx['createdAt'], $tzName);
        if (isset($idxMap[$dk])) {
            $days[$idxMap[$dk]]['total'] += $tx['netSales'];
        }
    }
    return $days;
}

function kasirkuGetReportsSummary(PDO $pdo, bool $isMysql, array $store, string $mode, array $query): array
{
    // RBAC: COGS, gross profit, and margin reports are owner/admin only (AUD-02)
    apiRequireStoreRole($store, ['owner', 'admin']);

    $storeId = $store['id'];
    $tz = (string) ($store['timezone'] ?? 'Asia/Jakarta');
    $todayKey = kasirkuStoreTodayKey($tz);
    $period = strtolower(trim((string) ($query['period'] ?? '7days')));
    if (!in_array($period, ['today', '7days', '30days', 'month', 'all'], true)) {
        $period = '7days';
    }
    $bounds = kasirkuPeriodBoundsUtc($period, $tz);

    // Load all transactions for this store/mode once (fast indexed scan)
    $txStmt = $pdo->prepare('SELECT * FROM transactions WHERE store_id = ? AND mode = ? ORDER BY created_at DESC, id DESC');
    $txStmt->execute([$storeId, $mode]);

    $allTx = [];
    foreach ($txStmt->fetchAll() as $row) {
        $allTx[] = kasirkuFormatTransactionRow($row, $isMysql);
    }

    // Load transaction_items for accurate reconciled net_line_total
    $itemsByTx = [];
    $tiStmt = $pdo->prepare(
        'SELECT transaction_id, product_id, sku, name, price, cost, qty, line_total, net_line_total
         FROM transaction_items WHERE store_id = ? AND mode = ?'
    );
    $tiStmt->execute([$storeId, $mode]);
    foreach ($tiStmt->fetchAll() as $ir) {
        $tid = (string) $ir['transaction_id'];
        if (!isset($itemsByTx[$tid])) {
            $itemsByTx[$tid] = [];
        }
        $itemsByTx[$tid][] = [
            'productId' => (string) $ir['product_id'],
            'sku' => (string) $ir['sku'],
            'name' => (string) $ir['name'],
            'price' => (int) $ir['price'],
            'cost' => (int) $ir['cost'],
            'qty' => (int) $ir['qty'],
            'lineTotal' => (int) $ir['line_total'],
            'netLineTotal' => (int) $ir['net_line_total'],
        ];
    }

    foreach ($allTx as $idx => $tx) {
        if (isset($itemsByTx[$tx['id']])) {
            $allTx[$idx]['items'] = $itemsByTx[$tx['id']];
        }
    }

    // Load daily capitals & cash drawer adjustments (for void_refund tracking)
    $capStmt = $pdo->prepare('SELECT date_key, amount, note, updated_at, updated_by FROM daily_capitals WHERE store_id = ? AND mode = ?');
    $capStmt->execute([$storeId, $mode]);
    $capitals = [];
    foreach ($capStmt->fetchAll() as $cr) {
        $capitals[(string) $cr['date_key']] = [
            'amount' => max(0, (int) $cr['amount']),
            'note' => (string) $cr['note'],
            'updatedAt' => kasirkuToIsoDateTime((string) $cr['updated_at'], $isMysql),
            'updatedBy' => (string) $cr['updated_by'],
        ];
    }

    $adjStmt = $pdo->prepare(
        'SELECT date_key, delta_amount, reason, related_tx_id, note FROM cash_drawer_adjustments WHERE store_id = ? AND mode = ?'
    );
    $adjStmt->execute([$storeId, $mode]);
    $adjByDate = [];
    $crossDayVoidTxIds = [];
    foreach ($adjStmt->fetchAll() as $ar) {
        $dk = (string) $ar['date_key'];
        if (!isset($adjByDate[$dk])) {
            $adjByDate[$dk] = 0;
        }
        $adjByDate[$dk] += (int) $ar['delta_amount'];
        if ((string) $ar['reason'] === 'void_refund' && !empty($ar['related_tx_id'])) {
            $crossDayVoidTxIds[(string) $ar['related_tx_id']] = true;
        }
    }

    // Filter period transactions & today transactions
    $periodActive = [];
    $periodVoidCount = 0;
    $todayActive = [];

    $grossSales = 0;
    $discountTotal = 0;
    $netSales = 0;
    $cogsTotal = 0;
    $extraFeesTotal = 0;
    $taxTotal = 0;
    $grossCollected = 0;
    $itemsSold = 0;
    $periodCashCollected = 0;
    $periodNonCashCollected = 0;
    $methodMap = [];

    $cashByDate = [];
    $nonCashByDate = [];
    $allTxDatesInPeriod = [];

    foreach ($allTx as $tx) {
        $txDateKey = kasirkuDateKeyForIso($tx['createdAt'], $tz);
        $isCash = strtolower(trim($tx['paymentMethod'])) === 'tunai';

        // Daily drawer cash/non-cash bookkeeping:
        // Retain prior-day voided cash tx in its original date ONLY when refunded from a later day's drawer.
        $includeInCashDrawer = ($tx['status'] !== 'void') || ($isCash && isset($crossDayVoidTxIds[$tx['id']]));
        if ($includeInCashDrawer && $isCash) {
            if (!isset($cashByDate[$txDateKey])) {
                $cashByDate[$txDateKey] = 0;
            }
            $cashByDate[$txDateKey] += $tx['total'];
        }
        if ($tx['status'] !== 'void' && !$isCash) {
            if (!isset($nonCashByDate[$txDateKey])) {
                $nonCashByDate[$txDateKey] = 0;
            }
            $nonCashByDate[$txDateKey] += $tx['total'];
        }

        if ($txDateKey === $todayKey && $tx['status'] !== 'void') {
            $todayActive[] = $tx;
        }

        if (!kasirkuTxMatchesBounds($tx['createdAt'], $bounds)) {
            continue;
        }

        $allTxDatesInPeriod[$txDateKey] = true;
        if ($tx['status'] === 'void') {
            $periodVoidCount++;
            continue;
        }

        $periodActive[] = $tx;
        $grossSales += $tx['subtotal'];
        $discountTotal += $tx['discountAmount'];
        $netSales += $tx['netSales'];
        $cogsTotal += $tx['cogsTotal'];
        $extraFeesTotal += $tx['extraFeesTotal'];
        $taxTotal += $tx['taxAmount'];
        $grossCollected += $tx['total'];

        if ($isCash) {
            $periodCashCollected += $tx['total'];
        } else {
            $periodNonCashCollected += $tx['total'];
        }

        foreach ($tx['items'] as $it) {
            $itemsSold += max(0, (int) $it['qty']);
        }

        $mName = $tx['paymentMethod'] ?: 'Tunai';
        if (!isset($methodMap[$mName])) {
            $methodMap[$mName] = ['method' => $mName, 'count' => 0, 'total' => 0];
        }
        $methodMap[$mName]['count']++;
        $methodMap[$mName]['total'] += $tx['total'];
    }

    // Standard retail accounting formulas (AUD-12)
    $grossProfit = $netSales - $cogsTotal;
    $marginPct = $netSales > 0 ? round(($grossProfit / $netSales) * 100, 1) : 0.0;
    $completedCount = count($periodActive);
    $avgBasketNet = $completedCount > 0 ? (int) round($netSales / $completedCount) : 0;
    $avgBasketGross = $completedCount > 0 ? (int) round($grossCollected / $completedCount) : 0;

    // Daily drawer recap rows
    $dateKeySet = [$todayKey => true];
    if ($period === '7days') {
        $tzObj = new DateTimeZone(kasirkuNormalizeTimezone($tz));
        $nowDt = (new DateTimeImmutable('now', $tzObj))->setTime(0, 0, 0);
        for ($i = 0; $i < 7; $i++) {
            $dateKeySet[$nowDt->modify('-' . $i . ' days')->format('Y-m-d')] = true;
        }
    }
    foreach (array_keys($allTxDatesInPeriod) as $dk) {
        $dateKeySet[$dk] = true;
    }
    foreach (array_keys($capitals) as $dk) {
        if ($bounds['startDateKey'] === null || ($dk >= $bounds['startDateKey'] && $dk <= $bounds['endDateKey'])) {
            $dateKeySet[$dk] = true;
        }
    }
    foreach (array_keys($adjByDate) as $dk) {
        if ($bounds['startDateKey'] === null || ($dk >= $bounds['startDateKey'] && $dk <= $bounds['endDateKey'])) {
            $dateKeySet[$dk] = true;
        }
    }

    $sortedDates = [];
    foreach (array_keys($dateKeySet) as $dk) {
        if ($bounds['startDateKey'] === null || ($dk >= $bounds['startDateKey'] && $dk <= $bounds['endDateKey'])) {
            $sortedDates[] = $dk;
        }
    }
    rsort($sortedDates, SORT_STRING);

    $periodCapitalSum = 0;
    foreach ($capitals as $dk => $entry) {
        if ($bounds['startDateKey'] === null || ($dk >= $bounds['startDateKey'] && $dk <= $bounds['endDateKey'])) {
            $periodCapitalSum += $entry['amount'];
        }
    }

    $dailyRecap = [];
    foreach ($sortedDates as $dk) {
        $capAmt = isset($capitals[$dk]) ? $capitals[$dk]['amount'] : 0;
        $capNote = isset($capitals[$dk]) ? $capitals[$dk]['note'] : '';
        $cashSales = isset($cashByDate[$dk]) ? $cashByDate[$dk] : 0;
        $nonCashSales = isset($nonCashByDate[$dk]) ? $nonCashByDate[$dk] : 0;
        $adjustments = isset($adjByDate[$dk]) ? $adjByDate[$dk] : 0;
        $dailyRecap[] = [
            'dateKey' => $dk,
            'isToday' => ($dk === $todayKey),
            'capital' => $capAmt,
            'cashSales' => $cashSales,
            'nonCashSales' => $nonCashSales,
            'adjustments' => $adjustments,
            'remaining' => $capAmt + $cashSales + $adjustments,
            'note' => $capNote,
        ];
    }

    $todayCapEntry = $capitals[$todayKey] ?? null;
    $todayCapitalAmt = $todayCapEntry ? $todayCapEntry['amount'] : 0;
    $todayCashSales = $cashByDate[$todayKey] ?? 0;
    $todayAdj = $adjByDate[$todayKey] ?? 0;

    $paymentBreakdown = array_values($methodMap);
    usort($paymentBreakdown, static function (array $a, array $b): int {
        return $b['total'] <=> $a['total'];
    });

    $topProducts = array_slice(kasirkuAggregateItems($periodActive), 0, 10);
    $soldToday = kasirkuAggregateItems($todayActive);

    return [
        'period' => $period,
        'todayKey' => $todayKey,
        'kpis' => [
            'grossSales' => $grossSales,
            'discountTotal' => $discountTotal,
            'netSales' => $netSales,
            'cogsTotal' => $cogsTotal,
            'grossProfit' => $grossProfit,
            'marginPct' => $marginPct,
            'extraFeesTotal' => $extraFeesTotal,
            'taxTotal' => $taxTotal,
            'grossCollected' => $grossCollected,
            'completedCount' => $completedCount,
            'voidCount' => $periodVoidCount,
            'itemsSold' => $itemsSold,
            'avgBasketNet' => $avgBasketNet,
            'avgBasketGross' => $avgBasketGross,
        ],
        'cashDrawer' => [
            'todayCapital' => $todayCapitalAmt,
            'todayCapitalSet' => $todayCapEntry !== null,
            'todayCapitalNote' => $todayCapEntry ? $todayCapEntry['note'] : '',
            'todayCashSales' => $todayCashSales,
            'todayAdjustments' => $todayAdj,
            'todayRemaining' => $todayCapitalAmt + $todayCashSales + $todayAdj,
            'periodCapitalTotal' => $periodCapitalSum,
            'periodCashCollected' => $periodCashCollected,
            'periodNonCashCollected' => $periodNonCashCollected,
            'dailyRecap' => $dailyRecap,
        ],
        'chartBuckets' => kasirkuBuildChartBuckets($period, $periodActive, $tz),
        'topProducts' => $topProducts,
        'soldToday' => $soldToday,
        'paymentBreakdown' => $paymentBreakdown,
    ];
}
