<?php
/**
 * TeknoTools — TeknoShield REST API (Certificates, Blind Watermark Lookup, & Anti-Scraper Showcase)
 * PHP 8.3-strict
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/csrf_token.php';
require_once __DIR__ . '/../includes/ai_shield_db.php';

function tkt_shield_handle_api(
    string $method,
    array $query,
    array $body,
    string $token,
    PDO $shieldPdo,
    ?array $currentUser,
    string $ipHash,
    bool $bypassOriginCheck = false,
    ?string $overrideUploadsBase = null
): array {
    if (!$bypassOriginCheck && !tkt_is_same_origin_request()) {
        return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Cross-origin access is denied.']];
    }

    $action = strtolower(trim((string) ($query['action'] ?? ($body['action'] ?? 'bootstrap'))));
    $limits = tkt_shield_plan_limits($currentUser);

    if ($method === 'GET' && $action === 'bootstrap') {
        $owned = is_array($currentUser) ? tkt_shield_list_showcases_by_owner($shieldPdo, (int) $currentUser['id']) : [];
        return [
            'status_code' => 200,
            'body'        => [
                'ok'        => true,
                'user'      => is_array($currentUser) ? [
                    'id'           => (int) $currentUser['id'],
                    'display_name' => (string) $currentUser['display_name'],
                    'tier'         => (string) ($currentUser['tier'] ?? 'free'),
                    'is_pro'       => !empty($currentUser['is_pro']),
                ] : null,
                'limits'    => $limits,
                'showcases' => $owned,
                'token'     => tkt_issue_action_token(),
            ],
        ];
    }

    // Short-lived ticketed fetch for /teknotools/p/<slug>/ canvas tile reassembler
    if ($method === 'GET' && $action === 'showcase_key') {
        $slugCheck = tkt_shield_sanitize_slug((string) ($query['slug'] ?? ''));
        $ticket = (string) ($query['ticket'] ?? '');
        if (!$slugCheck['ok'] || !tkt_shield_verify_view_ticket($slugCheck['slug'], $ticket, 900)) {
            return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Tiket tampilan pameran kedaluwarsa. Muat ulang halaman.']];
        }
        $row = tkt_shield_get_showcase_by_slug($shieldPdo, $slugCheck['slug']);
        if ($row === null) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Pameran tidak ditemukan.']];
        }
        $perm = json_decode((string) $row['perm_json'], true);
        return [
            'status_code' => 200,
            'body'        => [
                'ok'                 => true,
                'scrambled_webp_url' => (string) $row['scrambled_webp_url'],
                'grid_cols'          => (int) $row['grid_cols'],
                'grid_rows'          => (int) $row['grid_rows'],
                'perm'               => is_array($perm) ? $perm : [],
                'img_width'          => (int) $row['img_width'],
                'img_height'         => (int) $row['img_height'],
                'creator_name'       => (string) $row['creator_name'],
            ],
        ];
    }

    if (($method === 'GET' || $method === 'POST') && $action === 'verify') {
        $rl = tkt_shield_rate_limit($shieldPdo, 'shd_verify_10m', $ipHash, 600, 45);
        if (!$rl['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rl['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Terlalu banyak permintaan verifikasi. Coba lagi sebentar.'],
            ];
        }
        $params = $method === 'GET' ? $query : array_merge($query, $body);
        $matches = tkt_shield_verify_lookup($shieldPdo, $params);
        return [
            'status_code' => 200,
            'body'        => [
                'ok'      => true,
                'found'   => count($matches) > 0,
                'matches' => $matches,
                'token'   => tkt_issue_action_token(),
            ],
        ];
    }

    if ($method !== 'POST') {
        return ['status_code' => 405, 'body' => ['ok' => false, 'error' => 'Method not allowed.']];
    }

    $tokCheck = tkt_verify_action_token($token, 0, 7200);
    if (!$tokCheck['ok']) {
        return [
            'status_code' => 403,
            'body'        => ['ok' => false, 'error' => 'Token keamanan tidak valid atau kedaluwarsa. Muat ulang halaman.'],
        ];
    }

    // 1. Register Zero-Image-Upload Proof-of-Prior-Art Certificate (Open to Guests & Members)
    if ($action === 'register_cert') {
        $rl = tkt_shield_rate_limit($shieldPdo, 'shd_cert_hr', $ipHash, 3600, 25);
        if (!$rl['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rl['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Batas pencatatan sertifikat per jam tercapai. Coba lagi nanti.', 'token' => tkt_issue_action_token()],
            ];
        }
        $uid = is_array($currentUser) ? (int) $currentUser['id'] : null;
        $res = tkt_shield_register_certificate($shieldPdo, $uid, $body, $ipHash);
        if (!$res['ok']) {
            return [
                'status_code' => (int) $res['status_code'],
                'body'        => ['ok' => false, 'error' => $res['error'], 'token' => tkt_issue_action_token()],
            ];
        }
        return [
            'status_code' => (int) $res['status_code'],
            'body'        => [
                'ok'          => true,
                'certificate' => $res['certificate'],
                'token'       => tkt_issue_action_token(),
            ],
        ];
    }

    // 2. Publish 6x6 Scrambled Tile Anti-Scraper Showcase (/teknotools/p/<slug>/)
    if ($action === 'publish_showcase') {
        if (!is_array($currentUser)) {
            return [
                'status_code' => 401,
                'body'        => [
                    'ok'    => false,
                    'code'  => 'LOGIN_REQUIRED',
                    'error' => 'Daftar atau masuk gratis untuk menerbitkan hingga 3 tautan Pameran Anti-Scraper (/p/slug/).',
                    'token' => tkt_issue_action_token(),
                ],
            ];
        }

        $rl = tkt_shield_rate_limit($shieldPdo, 'shd_pub_hr', $ipHash, 3600, 20);
        if (!$rl['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rl['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Terlalu banyak publikasi pameran dalam 1 jam.', 'token' => tkt_issue_action_token()],
            ];
        }

        $slugCheck = tkt_shield_sanitize_slug((string) ($body['slug'] ?? ''));
        if (!$slugCheck['ok']) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'error' => $slugCheck['error'], 'token' => tkt_issue_action_token()]];
        }
        $cleanSlug = $slugCheck['slug'];

        $title = tkt_shield_clean_text($body['work_title'] ?? '', 120);
        $creator = tkt_shield_clean_text($body['creator_name'] ?? ($currentUser['display_name'] ?? ''), 80);
        $desc = tkt_shield_clean_text($body['description'] ?? '', 280);
        $certCode = strtoupper(tkt_shield_clean_text($body['cert_code'] ?? '', 32));
        $wmToken = strtoupper(tkt_shield_clean_text($body['wm_token'] ?? '', 16));
        if (tkt_shield_utf8_len($title) < 2 || tkt_shield_utf8_len($creator) < 2) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'error' => 'Judul karya dan nama kreator wajib diisi.', 'token' => tkt_issue_action_token()]];
        }

        $perm = tkt_shield_validate_permutation($body['perm'] ?? null, 36);
        if ($perm === null) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'error' => 'Kunci permutasi puzzle 6x6 tidak valid.', 'token' => tkt_issue_action_token()]];
        }

        $existing = tkt_shield_get_showcase_by_slug($shieldPdo, $cleanSlug);
        $ownerId = (int) $currentUser['id'];
        if ($existing !== null && (int) $existing['owner_user_id'] !== $ownerId) {
            return ['status_code' => 409, 'body' => ['ok' => false, 'error' => 'Slug URL pameran ini sudah dipakai kreator lain.', 'token' => tkt_issue_action_token()]];
        }

        if ($existing === null) {
            $cntStmt = $shieldPdo->prepare('SELECT COUNT(*) FROM shield_showcases WHERE owner_user_id = ?');
            $cntStmt->execute([$ownerId]);
            $ownedCount = (int) $cntStmt->fetchColumn();
            if ($ownedCount >= (int) $limits['max_showcases']) {
                return [
                    'status_code' => 402,
                    'body'        => [
                        'ok'    => false,
                        'code'  => 'UPGRADE_REQUIRED',
                        'error' => 'Kuota pameran anti-scraper akun gratis (' . (int) $limits['max_showcases'] . ' karya) telah penuh. Upgrade ke Pro untuk 50 pameran aktif.',
                        'token' => tkt_issue_action_token(),
                    ],
                ];
            }
        }

        // Clean previous tile image if updating own slug
        if ($existing !== null) {
            tkt_shield_delete_slug_dir($cleanSlug, $overrideUploadsBase);
        }

        $stored = tkt_shield_store_scrambled_image((string) ($body['scrambled_image'] ?? ''), $cleanSlug, $overrideUploadsBase);
        if (!$stored['ok']) {
            return [
                'status_code' => (int) ($stored['status_code'] ?? 422),
                'body'        => ['ok' => false, 'error' => $stored['error'], 'token' => tkt_issue_action_token()],
            ];
        }

        $now = time();
        $hideBrand = (!empty($limits['hide_branding']) && !empty($body['hide_branding'])) ? 1 : 0;
        $permJson = (string) json_encode($perm);

        if ($existing !== null) {
            $upd = $shieldPdo->prepare(
                'UPDATE shield_showcases
                 SET work_title = ?, creator_name = ?, description = ?, cert_code = ?, wm_token = ?,
                     scrambled_webp_url = ?, perm_json = ?, img_width = ?, img_height = ?, hide_branding = ?, updated_at = ?
                 WHERE id = ? AND owner_user_id = ?'
            );
            $upd->execute([
                $title, $creator, $desc, $certCode, $wmToken,
                $stored['url'], $permJson, $stored['width'], $stored['height'], $hideBrand, $now,
                (int) $existing['id'], $ownerId,
            ]);
            $statusCode = 200;
        } else {
            $ins = $shieldPdo->prepare(
                'INSERT INTO shield_showcases
                 (owner_user_id, slug, work_title, creator_name, description, cert_code, wm_token,
                  scrambled_webp_url, grid_cols, grid_rows, perm_json, img_width, img_height, hide_branding, views_count, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 6, 6, ?, ?, ?, ?, 0, ?, ?)'
            );
            $ins->execute([
                $ownerId, $cleanSlug, $title, $creator, $desc, $certCode, $wmToken,
                $stored['url'], $permJson, $stored['width'], $stored['height'], $hideBrand, $now, $now,
            ]);
            $statusCode = 201;
        }

        return [
            'status_code' => $statusCode,
            'body'        => [
                'ok'        => true,
                'slug'      => $cleanSlug,
                'url'       => TKT_BASE_PATH . '/p/' . $cleanSlug . '/',
                'abs_url'   => TKT_CANONICAL_ORIGIN . TKT_BASE_PATH . '/p/' . $cleanSlug . '/',
                'showcases' => tkt_shield_list_showcases_by_owner($shieldPdo, $ownerId),
                'token'     => tkt_issue_action_token(),
            ],
        ];
    }

    // 3. Delete Showcase (Owner only)
    if ($action === 'delete_showcase') {
        if (!is_array($currentUser)) {
            return ['status_code' => 401, 'body' => ['ok' => false, 'code' => 'LOGIN_REQUIRED', 'error' => 'Silakan masuk terlebih dahulu.', 'token' => tkt_issue_action_token()]];
        }
        $slugCheck = tkt_shield_sanitize_slug((string) ($body['slug'] ?? ''));
        if (!$slugCheck['ok']) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Pameran tidak ditemukan.', 'token' => tkt_issue_action_token()]];
        }
        $row = tkt_shield_get_showcase_by_slug($shieldPdo, $slugCheck['slug']);
        if ($row === null) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Pameran tidak ditemukan.', 'token' => tkt_issue_action_token()]];
        }
        if ((int) $row['owner_user_id'] !== (int) $currentUser['id']) {
            return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Akses ditolak.', 'token' => tkt_issue_action_token()]];
        }
        $shieldPdo->prepare('DELETE FROM shield_showcases WHERE id = ? AND owner_user_id = ?')->execute([(int) $row['id'], (int) $currentUser['id']]);
        tkt_shield_delete_slug_dir($slugCheck['slug'], $overrideUploadsBase);

        return [
            'status_code' => 200,
            'body'        => [
                'ok'        => true,
                'showcases' => tkt_shield_list_showcases_by_owner($shieldPdo, (int) $currentUser['id']),
                'token'     => tkt_issue_action_token(),
            ],
        ];
    }

    return ['status_code' => 400, 'body' => ['ok' => false, 'error' => 'Aksi tidak didukung.']];
}

if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(__FILE__)) {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $maxBytes = 3670016; // 3.5 MB cap
    $rawInput = $method === 'POST' ? (string) file_get_contents('php://input', false, null, 0, $maxBytes + 1) : '';
    if (strlen($rawInput) > $maxBytes) {
        tkt_send_json(['ok' => false, 'error' => 'Ukuran permintaan melebihi batas 3.5 MB.'], 413);
    }
    $decoded = $rawInput !== '' ? json_decode($rawInput, true) : [];
    $body = is_array($decoded) ? $decoded : [];
    $token = (string) ($_SERVER['HTTP_X_TKT_TOKEN'] ?? ($body['token'] ?? ''));

    try {
        $shieldPdo = tkt_shield_pdo();
        $res = tkt_shield_handle_api($method, $_GET, $body, $token, $shieldPdo, $tktCurrentUser, tkt_get_ip_hash(), false);
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'error' => 'Layanan TeknoShield sedang sibuk. Coba lagi sebentar.'], 500);
    }
}
