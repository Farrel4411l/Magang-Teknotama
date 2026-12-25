<?php
/**
 * TeknoTools — Digital Wedding Invitation REST API (PHP 8.3-strict)
 *
 * Actions:
 * - GET  bootstrap | public | manage
 * - POST save | upload_image | delete_invitation | rsvp | delete_rsvp | guest_photo | delete_photo
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/csrf_token.php';
require_once __DIR__ . '/../includes/wedding_db.php';
require_once __DIR__ . '/../includes/wedding_media.php';

function tkt_wed_handle_api(
    string $method,
    array $query,
    array $body,
    string $token,
    PDO $wedPdo,
    ?array $currentUser,
    string $ipHash,
    bool $bypassOriginCheck = false,
    ?string $overrideUploadsDir = null
): array {
    if (!$bypassOriginCheck && !tkt_is_same_origin_request()) {
        return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Cross-origin access is denied.']];
    }

    $action = strtolower(trim((string) ($query['action'] ?? ($body['action'] ?? 'bootstrap'))));
    $limits = tkt_wed_plan_limits($currentUser);

    if ($method === 'GET' && $action === 'bootstrap') {
        $owned = is_array($currentUser) ? tkt_wed_list_by_owner($wedPdo, (int) $currentUser['id']) : [];
        return [
            'status_code' => 200,
            'body'        => [
                'ok'          => true,
                'user'        => is_array($currentUser) ? [
                    'id'           => (int) $currentUser['id'],
                    'display_name' => (string) $currentUser['display_name'],
                    'email'        => (string) $currentUser['email'],
                    'tier'         => (string) ($currentUser['tier'] ?? 'free'),
                    'is_pro'       => !empty($currentUser['is_pro']),
                ] : null,
                'limits'      => $limits,
                'themes'      => array_values(tkt_wed_themes()),
                'invitations' => $owned,
                'token'       => tkt_issue_action_token(),
            ],
        ];
    }

    if ($method === 'GET' && $action === 'public') {
        $slugCheck = tkt_wed_sanitize_slug((string) ($query['slug'] ?? ''));
        if (!$slugCheck['ok']) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Undangan tidak ditemukan.']];
        }
        $inv = tkt_wed_get_by_slug($wedPdo, $slugCheck['slug'], false);
        if ($inv === null || $inv['status'] !== 'published') {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Undangan tidak ditemukan.']];
        }
        return [
            'status_code' => 200,
            'body'        => [
                'ok'            => true,
                'invitation'    => $inv,
                'rsvps'         => tkt_wed_list_rsvps($wedPdo, (int) $inv['id'], 100),
                'rsvp_summary'  => tkt_wed_rsvp_summary($wedPdo, (int) $inv['id']),
                'camera_photos' => tkt_wed_list_camera_photos($wedPdo, (int) $inv['id'], 60),
                'token'         => tkt_issue_action_token(),
            ],
        ];
    }

    if ($method === 'GET' && $action === 'manage') {
        if (!is_array($currentUser)) {
            return ['status_code' => 401, 'body' => ['ok' => false, 'code' => 'LOGIN_REQUIRED', 'error' => 'Silakan masuk terlebih dahulu.']];
        }
        $slugCheck = tkt_wed_sanitize_slug((string) ($query['slug'] ?? ''));
        if (!$slugCheck['ok']) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Undangan tidak ditemukan.']];
        }
        $inv = tkt_wed_get_by_slug($wedPdo, $slugCheck['slug'], true);
        if ($inv === null) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Undangan tidak ditemukan.']];
        }
        if ((int) $inv['owner_user_id'] !== (int) $currentUser['id']) {
            return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Anda tidak memiliki akses ke undangan ini.']];
        }
        unset($inv['owner_user_id']);
        return [
            'status_code' => 200,
            'body'        => [
                'ok'            => true,
                'invitation'    => $inv,
                'rsvps'         => tkt_wed_list_rsvps($wedPdo, (int) $inv['id'], 200),
                'rsvp_summary'  => tkt_wed_rsvp_summary($wedPdo, (int) $inv['id']),
                'camera_photos' => tkt_wed_list_camera_photos($wedPdo, (int) $inv['id'], 80),
                'limits'        => $limits,
                'token'         => tkt_issue_action_token(),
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

    // --- 1. SAVE / PUBLISH INVITATION (Auth required) ---
    if ($action === 'save') {
        if (!is_array($currentUser)) {
            return [
                'status_code' => 401,
                'body'        => [
                    'ok'    => false,
                    'code'  => 'LOGIN_REQUIRED',
                    'error' => 'Daftar atau masuk gratis untuk menerbitkan 1 tautan undangan digital aktif.',
                    'token' => tkt_issue_action_token(),
                ],
            ];
        }
        $rl = tkt_wed_rate_limit($wedPdo, 'wed_save_hr', $ipHash, 3600, 30);
        if (!$rl['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rl['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Terlalu banyak penyimpanan dalam 1 jam. Coba lagi nanti.', 'token' => tkt_issue_action_token()],
            ];
        }
        $rawPayload = is_array($body['payload'] ?? null) ? $body['payload'] : [];
        $res = tkt_wed_save_invitation($wedPdo, (int) $currentUser['id'], (string) ($body['slug'] ?? ''), $rawPayload, $limits);
        if (!$res['ok']) {
            return [
                'status_code' => (int) $res['status_code'],
                'body'        => [
                    'ok'    => false,
                    'code'  => $res['code'] ?? 'VALIDATION_ERROR',
                    'error' => $res['error'],
                    'token' => tkt_issue_action_token(),
                ],
            ];
        }
        return [
            'status_code' => (int) $res['status_code'],
            'body'        => [
                'ok'          => true,
                'is_new'      => !empty($res['is_new']),
                'invitation'  => $res['invitation'],
                'invitations' => tkt_wed_list_by_owner($wedPdo, (int) $currentUser['id']),
                'token'       => tkt_issue_action_token(),
            ],
        ];
    }

    // --- 2. UPLOAD OWNER PHOTO (cover / groom / bride / gallery) ---
    if ($action === 'upload_image') {
        if (!is_array($currentUser)) {
            return [
                'status_code' => 401,
                'body'        => ['ok' => false, 'code' => 'LOGIN_REQUIRED', 'error' => 'Masuk terlebih dahulu untuk mengunggah foto.', 'token' => tkt_issue_action_token()],
            ];
        }
        $rl = tkt_wed_rate_limit($wedPdo, 'wed_img_10m', $ipHash, 600, 30);
        if (!$rl['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rl['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Batas unggah foto tercapai sementara. Coba lagi sebentar.', 'token' => tkt_issue_action_token()],
            ];
        }
        $slugCheck = tkt_wed_sanitize_slug((string) ($body['slug'] ?? ''));
        if (!$slugCheck['ok']) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'error' => $slugCheck['error'], 'token' => tkt_issue_action_token()]];
        }
        $inv = tkt_wed_get_by_slug($wedPdo, $slugCheck['slug'], true);
        if ($inv === null) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Terbitkan undangan terlebih dahulu sebelum mengunggah foto.', 'token' => tkt_issue_action_token()]];
        }
        if ((int) $inv['owner_user_id'] !== (int) $currentUser['id']) {
            return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Akses ditolak.', 'token' => tkt_issue_action_token()]];
        }

        $slot = strtolower(trim((string) ($body['slot'] ?? 'gallery')));
        if (!in_array($slot, ['cover', 'groom', 'bride', 'gallery'], true)) {
            $slot = 'gallery';
        }
        $payload = is_array($inv['payload']) ? $inv['payload'] : [];
        if ($slot === 'gallery') {
            $currGallery = is_array($payload['gallery'] ?? null) ? $payload['gallery'] : [];
            if (count($currGallery) >= (int) $limits['max_gallery']) {
                return [
                    'status_code' => 402,
                    'body'        => [
                        'ok'    => false,
                        'code'  => 'UPGRADE_REQUIRED',
                        'error' => 'Batas galeri paket Anda (' . (int) $limits['max_gallery'] . ' foto) telah penuh. Upgrade ke Pro untuk 24 foto.',
                        'token' => tkt_issue_action_token(),
                    ],
                ];
            }
        }

        $stored = tkt_wed_store_base64_image((string) ($body['image_data'] ?? ''), $slugCheck['slug'], $slot, $overrideUploadsDir);
        if (!$stored['ok']) {
            return [
                'status_code' => (int) $stored['status_code'],
                'body'        => ['ok' => false, 'error' => $stored['error'], 'token' => tkt_issue_action_token()],
            ];
        }

        if ($slot === 'cover') {
            $oldUrl = (string) ($payload['cover_photo'] ?? '');
            $payload['cover_photo'] = $stored['url'];
            if ($oldUrl !== '' && $oldUrl !== $stored['url']) {
                tkt_wed_delete_upload_file($oldUrl, $slugCheck['slug'], $overrideUploadsDir);
            }
        } elseif ($slot === 'groom') {
            $oldUrl = (string) ($payload['groom']['photo'] ?? '');
            $payload['groom']['photo'] = $stored['url'];
            if ($oldUrl !== '' && $oldUrl !== $stored['url']) {
                tkt_wed_delete_upload_file($oldUrl, $slugCheck['slug'], $overrideUploadsDir);
            }
        } elseif ($slot === 'bride') {
            $oldUrl = (string) ($payload['bride']['photo'] ?? '');
            $payload['bride']['photo'] = $stored['url'];
            if ($oldUrl !== '' && $oldUrl !== $stored['url']) {
                tkt_wed_delete_upload_file($oldUrl, $slugCheck['slug'], $overrideUploadsDir);
            }
        } else {
            if (!isset($payload['gallery']) || !is_array($payload['gallery'])) {
                $payload['gallery'] = [];
            }
            $payload['gallery'][] = $stored['url'];
        }

        $enc = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $upd = $wedPdo->prepare('UPDATE wed_invitations SET payload_json = ?, cover_photo_url = ?, updated_at = ? WHERE id = ?');
        $upd->execute([$enc, (string) ($payload['cover_photo'] ?? ''), time(), (int) $inv['id']]);

        return [
            'status_code' => 201,
            'body'        => [
                'ok'         => true,
                'slot'       => $slot,
                'url'        => $stored['url'],
                'invitation' => tkt_wed_get_by_slug($wedPdo, $slugCheck['slug'], false),
                'token'      => tkt_issue_action_token(),
            ],
        ];
    }

    // --- 3. DELETE INVITATION (Owner only) ---
    if ($action === 'delete_invitation') {
        if (!is_array($currentUser)) {
            return ['status_code' => 401, 'body' => ['ok' => false, 'code' => 'LOGIN_REQUIRED', 'error' => 'Silakan masuk terlebih dahulu.', 'token' => tkt_issue_action_token()]];
        }
        $slugCheck = tkt_wed_sanitize_slug((string) ($body['slug'] ?? ''));
        if (!$slugCheck['ok']) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Undangan tidak ditemukan.', 'token' => tkt_issue_action_token()]];
        }
        $inv = tkt_wed_get_by_slug($wedPdo, $slugCheck['slug'], true);
        if ($inv === null) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Undangan tidak ditemukan.', 'token' => tkt_issue_action_token()]];
        }
        if ((int) $inv['owner_user_id'] !== (int) $currentUser['id']) {
            return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Akses ditolak.', 'token' => tkt_issue_action_token()]];
        }
        $del = $wedPdo->prepare('DELETE FROM wed_invitations WHERE id = ? AND owner_user_id = ?');
        $del->execute([(int) $inv['id'], (int) $currentUser['id']]);
        tkt_wed_delete_slug_dir($slugCheck['slug'], $overrideUploadsDir);

        return [
            'status_code' => 200,
            'body'        => [
                'ok'          => true,
                'invitations' => tkt_wed_list_by_owner($wedPdo, (int) $currentUser['id']),
                'token'       => tkt_issue_action_token(),
            ],
        ];
    }

    // --- 4. GUEST RSVP & WISHES (Public) ---
    if ($action === 'rsvp') {
        if (!empty($body['website'])) {
            return ['status_code' => 400, 'body' => ['ok' => false, 'error' => 'Permintaan ditolak.']];
        }
        $slugCheck = tkt_wed_sanitize_slug((string) ($body['slug'] ?? ''));
        if (!$slugCheck['ok']) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Undangan tidak ditemukan.']];
        }
        $inv = tkt_wed_get_by_slug($wedPdo, $slugCheck['slug'], false);
        if ($inv === null || $inv['status'] !== 'published') {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Undangan tidak ditemukan.']];
        }
        $rl = tkt_wed_rate_limit($wedPdo, 'wed_rsvp_' . $slugCheck['slug'], $ipHash, 600, 12);
        if (!$rl['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rl['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Terlalu banyak pengiriman ucapan. Coba beberapa menit lagi.', 'token' => tkt_issue_action_token()],
            ];
        }
        $res = tkt_wed_create_rsvp(
            $wedPdo,
            (int) $inv['id'],
            (string) ($body['guest_name'] ?? ''),
            (string) ($body['attendance'] ?? 'attending'),
            (int) ($body['guest_count'] ?? 1),
            (string) ($body['message'] ?? ''),
            $ipHash
        );
        if (!$res['ok']) {
            return [
                'status_code' => (int) $res['status_code'],
                'body'        => ['ok' => false, 'error' => $res['error'], 'token' => tkt_issue_action_token()],
            ];
        }
        return [
            'status_code' => 201,
            'body'        => [
                'ok'           => true,
                'id'           => $res['id'],
                'rsvps'        => tkt_wed_list_rsvps($wedPdo, (int) $inv['id'], 100),
                'rsvp_summary' => tkt_wed_rsvp_summary($wedPdo, (int) $inv['id']),
                'token'        => tkt_issue_action_token(),
            ],
        ];
    }

    // --- 5. DELETE RSVP (Owner moderation) ---
    if ($action === 'delete_rsvp') {
        if (!is_array($currentUser)) {
            return ['status_code' => 401, 'body' => ['ok' => false, 'code' => 'LOGIN_REQUIRED', 'error' => 'Silakan masuk terlebih dahulu.', 'token' => tkt_issue_action_token()]];
        }
        $rsvpId = (int) ($body['rsvp_id'] ?? 0);
        $q = $wedPdo->prepare(
            'SELECT r.id, r.invitation_id, i.owner_user_id
             FROM wed_rsvps r
             JOIN wed_invitations i ON i.id = r.invitation_id
             WHERE r.id = ? LIMIT 1'
        );
        $q->execute([$rsvpId]);
        $row = $q->fetch();
        if (!is_array($row)) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Data RSVP tidak ditemukan.', 'token' => tkt_issue_action_token()]];
        }
        if ((int) $row['owner_user_id'] !== (int) $currentUser['id']) {
            return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Akses ditolak.', 'token' => tkt_issue_action_token()]];
        }
        $wedPdo->prepare('DELETE FROM wed_rsvps WHERE id = ?')->execute([$rsvpId]);
        return [
            'status_code' => 200,
            'body'        => [
                'ok'           => true,
                'rsvps'        => tkt_wed_list_rsvps($wedPdo, (int) $row['invitation_id'], 200),
                'rsvp_summary' => tkt_wed_rsvp_summary($wedPdo, (int) $row['invitation_id']),
                'token'        => tkt_issue_action_token(),
            ],
        ];
    }

    // --- 6. DISPOSABLE GUEST CAMERA UPLOAD (Public on published invitation) ---
    if ($action === 'guest_photo') {
        $slugCheck = tkt_wed_sanitize_slug((string) ($body['slug'] ?? ''));
        if (!$slugCheck['ok']) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Undangan tidak ditemukan.']];
        }
        $inv = tkt_wed_get_by_slug($wedPdo, $slugCheck['slug'], true);
        if ($inv === null || $inv['status'] !== 'published') {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Undangan tidak ditemukan.']];
        }
        $sec = is_array($inv['payload']['sections'] ?? null) ? $inv['payload']['sections'] : [];
        if (array_key_exists('camera', $sec) && empty($sec['camera'])) {
            return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Kamera Momen Tamu dinonaktifkan oleh pemilik undangan.', 'token' => tkt_issue_action_token()]];
        }

        // Camera cap follows owner's plan (40 Pro if hide_branding unlocked, otherwise 10 Free unless owner is currently Pro)
        $ownerCap = !empty($inv['payload']['hide_branding']) ? 40 : 10;
        if (is_array($currentUser) && (int) $currentUser['id'] === (int) $inv['owner_user_id'] && !empty($currentUser['is_pro'])) {
            $ownerCap = 40;
        }
        $currPhotos = tkt_wed_count_camera_photos($wedPdo, (int) $inv['id']);
        if ($currPhotos >= $ownerCap) {
            return [
                'status_code' => 402,
                'body'        => [
                    'ok'    => false,
                    'code'  => 'CAMERA_ROLL_FULL',
                    'error' => "Rol kamera disposable ({$ownerCap} foto) sudah penuh.",
                    'token' => tkt_issue_action_token(),
                ],
            ];
        }

        $rl = tkt_wed_rate_limit($wedPdo, 'wed_cam_' . $slugCheck['slug'], $ipHash, 600, 8);
        if (!$rl['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $rl['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Terlalu banyak jepretan dalam 10 menit. Tunggu sebentar ya.', 'token' => tkt_issue_action_token()],
            ];
        }

        $stored = tkt_wed_store_base64_image((string) ($body['image_data'] ?? ''), $slugCheck['slug'], 'camera', $overrideUploadsDir);
        if (!$stored['ok']) {
            return [
                'status_code' => (int) $stored['status_code'],
                'body'        => ['ok' => false, 'error' => $stored['error'], 'token' => tkt_issue_action_token()],
            ];
        }

        $saved = tkt_wed_create_camera_photo(
            $wedPdo,
            (int) $inv['id'],
            (string) ($body['uploader_name'] ?? 'Tamu'),
            (string) ($body['caption'] ?? ''),
            (string) ($body['filter_preset'] ?? 'retro-warm'),
            $stored['url'],
            $ipHash
        );
        return [
            'status_code' => 201,
            'body'        => [
                'ok'            => true,
                'photo'         => $saved['photo'],
                'camera_photos' => tkt_wed_list_camera_photos($wedPdo, (int) $inv['id'], 60),
                'token'         => tkt_issue_action_token(),
            ],
        ];
    }

    // --- 7. DELETE CAMERA PHOTO (Owner moderation) ---
    if ($action === 'delete_photo') {
        if (!is_array($currentUser)) {
            return ['status_code' => 401, 'body' => ['ok' => false, 'code' => 'LOGIN_REQUIRED', 'error' => 'Silakan masuk terlebih dahulu.', 'token' => tkt_issue_action_token()]];
        }
        $photoId = (int) ($body['photo_id'] ?? 0);
        $q = $wedPdo->prepare(
            'SELECT p.id, p.invitation_id, p.photo_path, i.slug, i.owner_user_id
             FROM wed_camera_photos p
             JOIN wed_invitations i ON i.id = p.invitation_id
             WHERE p.id = ? LIMIT 1'
        );
        $q->execute([$photoId]);
        $row = $q->fetch();
        if (!is_array($row)) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Foto tidak ditemukan.', 'token' => tkt_issue_action_token()]];
        }
        if ((int) $row['owner_user_id'] !== (int) $currentUser['id']) {
            return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Akses ditolak.', 'token' => tkt_issue_action_token()]];
        }
        $wedPdo->prepare('DELETE FROM wed_camera_photos WHERE id = ?')->execute([$photoId]);
        tkt_wed_delete_upload_file((string) $row['photo_path'], (string) $row['slug'], $overrideUploadsDir);

        return [
            'status_code' => 200,
            'body'        => [
                'ok'            => true,
                'camera_photos' => tkt_wed_list_camera_photos($wedPdo, (int) $row['invitation_id'], 80),
                'token'         => tkt_issue_action_token(),
            ],
        ];
    }

    return ['status_code' => 400, 'body' => ['ok' => false, 'error' => 'Aksi tidak didukung.']];
}

if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(__FILE__)) {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $maxBytes = 3670016; // 3.5 MB cap for base64 image uploads
    $rawInput = $method === 'POST' ? (string) file_get_contents('php://input', false, null, 0, $maxBytes + 1) : '';
    if (strlen($rawInput) > $maxBytes) {
        tkt_send_json(['ok' => false, 'error' => 'Ukuran permintaan melebihi batas 3.5 MB.'], 413);
    }
    $decoded = $rawInput !== '' ? json_decode($rawInput, true) : [];
    $body = is_array($decoded) ? $decoded : [];
    $token = (string) ($_SERVER['HTTP_X_TKT_TOKEN'] ?? ($body['token'] ?? ''));

    try {
        $wedPdo = tkt_wed_pdo();
        $res = tkt_wed_handle_api($method, $_GET, $body, $token, $wedPdo, $tktCurrentUser, tkt_get_ip_hash(), false);
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'error' => 'Layanan undangan digital sedang sibuk. Coba lagi sebentar.'], 500);
    }
}
