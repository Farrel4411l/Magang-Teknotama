<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Store Settings & Payment Method Service
 * Saves settings per independent section and validates QRIS image uploads (AUD-02, AUD-09, AUD-15).
 */

function kasirkuDefaultPaymentMethods(): array
{
    return [
        [
            'id' => 'pm-cash',
            'name' => 'Tunai',
            'type' => 'cash',
            'enabled' => true,
            'isSystem' => true,
            'bankName' => '',
            'accountNumber' => '',
            'accountHolder' => '',
            'qrisImage' => '',
            'note' => '',
        ],
        [
            'id' => 'pm-qris',
            'name' => 'QRIS',
            'type' => 'qris',
            'enabled' => true,
            'isSystem' => false,
            'bankName' => '',
            'accountNumber' => '',
            'accountHolder' => '',
            'qrisImage' => '',
            'note' => '',
        ],
        [
            'id' => 'pm-transfer',
            'name' => 'Transfer',
            'type' => 'transfer',
            'enabled' => true,
            'isSystem' => false,
            'bankName' => '',
            'accountNumber' => '',
            'accountHolder' => '',
            'qrisImage' => '',
            'note' => '',
        ],
        [
            'id' => 'pm-card',
            'name' => 'Kartu',
            'type' => 'card',
            'enabled' => true,
            'isSystem' => false,
            'bankName' => '',
            'accountNumber' => '',
            'accountHolder' => '',
            'qrisImage' => '',
            'note' => '',
        ],
    ];
}

function kasirkuDefaultSettings(string $mode): array
{
    return [
        'storeName' => '',
        'storeAddress' => '',
        'storePhone' => '',
        'cashierName' => '',
        'taxRate' => 11.0,
        'taxDefaultEnabled' => false,
        'defaultDailyCapital' => 0,
        'showCustomerOnReceipt' => $mode !== 'retail',
        'receiptFooter' => '',
        'paymentMethods' => kasirkuDefaultPaymentMethods(),
    ];
}

function kasirkuNormalizePaymentMethodsList($rawList, string $storeId): array
{
    $validTypes = ['cash', 'qris', 'transfer', 'card'];
    $baseList = (is_array($rawList) && count($rawList) > 0) ? $rawList : kasirkuDefaultPaymentMethods();
    $cleaned = [];
    $seenIds = [];
    $seenNames = [];

    foreach ($baseList as $raw) {
        if (!is_array($raw)) {
            continue;
        }
        $name = kasirkuCut(trim((string) ($raw['name'] ?? '')), 30);
        if ($name === '') {
            continue;
        }
        $lowerName = strtolower($name);
        if (isset($seenNames[$lowerName])) {
            continue;
        }
        $seenNames[$lowerName] = true;

        $type = in_array($raw['type'] ?? '', $validTypes, true)
            ? (string) $raw['type']
            : ($lowerName === 'tunai' ? 'cash' : 'card');
        $rawId = trim((string) ($raw['id'] ?? ''));
        $id = $rawId !== '' ? kasirkuCut($rawId, 48) : ('pm-' . (count($cleaned) + 1));
        if (isset($seenIds[$id])) {
            continue;
        }
        $seenIds[$id] = true;

        $isCash = ($id === 'pm-cash' || $type === 'cash');
        $qrisImg = (string) ($raw['qrisImage'] ?? '');
        // Allow safe local upload paths OR legacy raster base64 already stored before migration
        if ($qrisImg !== '' && !kasirkuIsLocalUploadPath($qrisImg, $storeId)) {
            if (!preg_match('#^data:image/(jpeg|png|webp);base64,#i', $qrisImg)) {
                $qrisImg = '';
            }
        }

        $cleaned[] = [
            'id' => $isCash ? 'pm-cash' : $id,
            'name' => $isCash ? 'Tunai' : $name,
            'type' => $isCash ? 'cash' : $type,
            'enabled' => $isCash ? true : (($raw['enabled'] ?? true) !== false),
            'isSystem' => $isCash,
            'bankName' => $type === 'transfer' ? kasirkuCut(trim((string) ($raw['bankName'] ?? '')), 40) : '',
            'accountNumber' => $type === 'transfer' ? kasirkuCut(trim((string) ($raw['accountNumber'] ?? '')), 40) : '',
            'accountHolder' => $type === 'transfer' ? kasirkuCut(trim((string) ($raw['accountHolder'] ?? '')), 60) : '',
            'qrisImage' => ($type === 'qris' && !$isCash) ? $qrisImg : '',
            'note' => kasirkuCut(trim((string) ($raw['note'] ?? '')), 80),
        ];
    }

    $hasCash = false;
    foreach ($cleaned as $item) {
        if ($item['type'] === 'cash') {
            $hasCash = true;
            break;
        }
    }
    if (!$hasCash) {
        array_unshift($cleaned, kasirkuDefaultPaymentMethods()[0]);
    }
    return $cleaned;
}

function kasirkuLoadStoreSettings(PDO $pdo, string $storeId, string $mode): array
{
    $defaults = kasirkuDefaultSettings($mode);
    $stmt = $pdo->prepare('SELECT payload_json FROM store_settings WHERE store_id = ? AND mode = ? LIMIT 1');
    $stmt->execute([$storeId, $mode]);
    $row = $stmt->fetch();
    if (!$row || empty($row['payload_json'])) {
        return $defaults;
    }

    $decoded = json_decode((string) $row['payload_json'], true);
    if (!is_array($decoded)) {
        return $defaults;
    }

    $merged = array_merge($defaults, $decoded);
    $merged['taxRate'] = max(0.0, min(50.0, (float) ($merged['taxRate'] ?? 11.0)));
    $merged['taxDefaultEnabled'] = !empty($merged['taxDefaultEnabled']);
    $merged['defaultDailyCapital'] = max(0, (int) ($merged['defaultDailyCapital'] ?? 0));
    $merged['showCustomerOnReceipt'] = $mode === 'retail' ? false : (($merged['showCustomerOnReceipt'] ?? true) !== false);
    $merged['paymentMethods'] = kasirkuNormalizePaymentMethodsList($merged['paymentMethods'] ?? null, $storeId);
    return $merged;
}

function kasirkuPersistStoreSettings(PDO $pdo, bool $isMysql, string $storeId, string $mode, array $settings): void
{
    $nowDb = kasirkuToDbDateTime(null, $isMysql);
    $json = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($isMysql) {
        $upsert = $pdo->prepare(
            'INSERT INTO store_settings (store_id, mode, payload_json, updated_at)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE payload_json = VALUES(payload_json), updated_at = VALUES(updated_at)'
        );
        $upsert->execute([$storeId, $mode, $json, $nowDb]);
    } else {
        $upsert = $pdo->prepare(
            'INSERT INTO store_settings (store_id, mode, payload_json, updated_at)
             VALUES (?, ?, ?, ?)
             ON CONFLICT(store_id, mode) DO UPDATE SET payload_json = excluded.payload_json, updated_at = excluded.updated_at'
        );
        $upsert->execute([$storeId, $mode, $json, $nowDb]);
    }
}

function kasirkuSaveSettingsSection(
    PDO $pdo,
    bool $isMysql,
    array $store,
    string $mode,
    array $body,
    string $actor
): array {
    apiRequireStoreRole($store, ['owner', 'admin']);
    $storeId = $store['id'];
    $section = strtolower(trim((string) ($body['section'] ?? 'profile')));
    $data = is_array($body['data'] ?? null) ? $body['data'] : $body;

    $validSections = ['profile', 'tax', 'capital_default', 'payment_method_upsert', 'payment_method_delete'];
    if (!in_array($section, $validSections, true)) {
        throw new KasirKuApiException(400, 'Bagian pengaturan tidak valid.', 'err.validation');
    }

    kasirkuBeginTx($pdo, $isMysql);
    try {
        $settings = kasirkuLoadStoreSettings($pdo, $storeId, $mode);
        $globalStoreUpdated = false;
        $newGlobalName = $store['name'];
        $seededTodayCapital = null;

        if ($section === 'profile') {
            $storeName = kasirkuCut(trim((string) ($data['storeName'] ?? '')), 60);
            $cashierName = kasirkuCut(trim((string) ($data['cashierName'] ?? '')), 40);
            if ($storeName === '' || $cashierName === '') {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(400, 'Nama toko dan nama kasir wajib diisi.', 'set.profileReqErr');
            }
            $settings['storeName'] = $storeName;
            $settings['storeAddress'] = kasirkuCut(trim((string) ($data['storeAddress'] ?? '')), 120);
            $settings['storePhone'] = kasirkuCut(trim((string) ($data['storePhone'] ?? '')), 30);
            $settings['cashierName'] = $cashierName;
            $settings['receiptFooter'] = kasirkuCut(trim((string) ($data['receiptFooter'] ?? '')), 160);
            $settings['showCustomerOnReceipt'] = $mode === 'retail'
                ? false
                : !empty($data['showCustomerOnReceipt']);

            // Fix AUD-15: do NOT silently overwrite global stores.name across cafe/retail modes
            $syncGlobal = !empty($data['syncGlobalStoreName']);
            $currentGlobalName = (string) ($store['name'] ?? '');
            if ($syncGlobal || strpos($currentGlobalName, 'Toko ') === 0) {
                $pdo->prepare('UPDATE stores SET name = ? WHERE id = ?')->execute([$storeName, $storeId]);
                $newGlobalName = $storeName;
                $globalStoreUpdated = true;
            }
        } elseif ($section === 'tax') {
            $taxRate = (float) ($data['taxRate'] ?? 0);
            if (!is_finite($taxRate) || $taxRate < 0 || $taxRate > 50) {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(400, 'Tarif PPN harus antara 0% sampai 50%.', 'err.validation');
            }
            $settings['taxRate'] = round($taxRate, 2);
            $settings['taxDefaultEnabled'] = !empty($data['taxDefaultEnabled']);
        } elseif ($section === 'capital_default') {
            $defaultCap = (int) round((float) ($data['defaultDailyCapital'] ?? 0));
            if ($defaultCap < 0 || $defaultCap > 1000000000) {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(400, 'Default modal harian tidak valid.', 'err.validation');
            }
            $settings['defaultDailyCapital'] = $defaultCap;

            if ($defaultCap > 0) {
                $todayKey = kasirkuStoreTodayKey((string) ($store['timezone'] ?? 'Asia/Jakarta'));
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
                        kasirkuCut($actor, 80),
                    ]);
                    $seededTodayCapital = [
                        'dateKey' => $todayKey,
                        'amount' => $defaultCap,
                        'note' => 'Modal default otomatis',
                        'updatedAt' => kasirkuToIsoDateTime($nowDb, $isMysql),
                        'updatedBy' => $actor,
                    ];
                }
            }
        } elseif ($section === 'payment_method_upsert') {
            $methods = kasirkuNormalizePaymentMethodsList($settings['paymentMethods'] ?? null, $storeId);
            $pmId = trim((string) ($data['id'] ?? ''));
            $pmName = kasirkuCut(trim((string) ($data['name'] ?? '')), 30);
            $pmType = strtolower(trim((string) ($data['type'] ?? 'card')));
            if (!in_array($pmType, ['qris', 'transfer', 'card'], true)) {
                $pmType = 'card';
            }
            if ($pmName === '') {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(400, 'Nama metode pembayaran wajib diisi.', 'pm.nameReqErr');
            }

            foreach ($methods as $m) {
                if (strtolower($m['name']) === strtolower($pmName) && $m['id'] !== $pmId) {
                    kasirkuRollbackTx($pdo, $isMysql);
                    throw new KasirKuApiException(409, 'Nama metode pembayaran sudah ada.', 'pm.dupNameErr');
                }
            }

            $bankName = $pmType === 'transfer' ? kasirkuCut(trim((string) ($data['bankName'] ?? '')), 40) : '';
            $accountNumber = $pmType === 'transfer' ? kasirkuCut(trim((string) ($data['accountNumber'] ?? '')), 40) : '';
            $accountHolder = $pmType === 'transfer' ? kasirkuCut(trim((string) ($data['accountHolder'] ?? '')), 60) : '';
            if ($pmType === 'transfer' && $accountNumber === '') {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(400, 'Nomor rekening wajib diisi.', 'pm.acctReqErr');
            }

            $note = kasirkuCut(trim((string) ($data['note'] ?? '')), 80);
            $enabled = ($data['enabled'] ?? true) !== false;

            $existingIdx = -1;
            $previousQris = '';
            if ($pmId !== '') {
                foreach ($methods as $idx => $m) {
                    if ($m['id'] === $pmId) {
                        if (!empty($m['isSystem'])) {
                            kasirkuRollbackTx($pdo, $isMysql);
                            throw new KasirKuApiException(400, 'Metode sistem tidak dapat diubah.', 'err.validation');
                        }
                        $existingIdx = $idx;
                        $previousQris = (string) ($m['qrisImage'] ?? '');
                        break;
                    }
                }
            }

            $rawQris = $pmType === 'qris' ? (string) ($data['qrisImage'] ?? '') : '';
            $qrisPath = '';
            if ($pmType === 'qris') {
                $qrisPath = kasirkuProcessImageField($storeId, 'qris', $rawQris, $previousQris, 1000, 90);
            } elseif ($previousQris !== '') {
                kasirkuDeleteStoreImage($storeId, $previousQris);
            }

            if ($existingIdx >= 0) {
                $methods[$existingIdx] = [
                    'id' => $pmId,
                    'name' => $pmName,
                    'type' => $pmType,
                    'enabled' => $enabled,
                    'isSystem' => false,
                    'bankName' => $bankName,
                    'accountNumber' => $accountNumber,
                    'accountHolder' => $accountHolder,
                    'qrisImage' => $qrisPath,
                    'note' => $note,
                ];
            } else {
                $newId = 'pm-' . bin2hex(random_bytes(5));
                $methods[] = [
                    'id' => $newId,
                    'name' => $pmName,
                    'type' => $pmType,
                    'enabled' => $enabled,
                    'isSystem' => false,
                    'bankName' => $bankName,
                    'accountNumber' => $accountNumber,
                    'accountHolder' => $accountHolder,
                    'qrisImage' => $qrisPath,
                    'note' => $note,
                ];
            }

            $settings['paymentMethods'] = $methods;
        } elseif ($section === 'payment_method_delete') {
            $pmId = trim((string) ($data['id'] ?? ''));
            $methods = kasirkuNormalizePaymentMethodsList($settings['paymentMethods'] ?? null, $storeId);
            $next = [];
            $found = false;
            foreach ($methods as $m) {
                if ($m['id'] === $pmId) {
                    if (!empty($m['isSystem'])) {
                        kasirkuRollbackTx($pdo, $isMysql);
                        throw new KasirKuApiException(400, 'Metode Tunai bawaan tidak dapat dihapus.', 'err.validation');
                    }
                    $found = true;
                    if (!empty($m['qrisImage'])) {
                        kasirkuDeleteStoreImage($storeId, (string) $m['qrisImage']);
                    }
                    continue;
                }
                $next[] = $m;
            }
            if (!$found) {
                kasirkuRollbackTx($pdo, $isMysql);
                throw new KasirKuApiException(404, 'Metode pembayaran tidak ditemukan.', 'err.notFound');
            }
            $settings['paymentMethods'] = $next;
        }

        kasirkuPersistStoreSettings($pdo, $isMysql, $storeId, $mode, $settings);
        kasirkuCommitTx($pdo, $isMysql);
    } catch (KasirKuApiException $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    } catch (Throwable $e) {
        kasirkuRollbackTx($pdo, $isMysql);
        throw $e;
    }

    return [
        'settings' => $settings,
        'storeNameGlobal' => $newGlobalName,
        'globalStoreUpdated' => $globalStoreUpdated,
        'seededTodayCapital' => $seededTodayCapital,
    ];
}
