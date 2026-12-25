<?php
/**
 * TeknoTools — Wedding Invitation Database, Themes & CRUD Layer (PHP 8.3-strict)
 *
 * SQLite3 zero-config di teknotools/data/teknotools_weddings.sqlite3 (HTTP 403, DELETE journal).
 */

declare(strict_types=1);

function tkt_wed_themes(): array
{
    return [
        'javanese-royal' => [
            'id'         => 'javanese-royal',
            'label_id'   => 'Kraton Jawa',
            'label_en'   => 'Javanese Royal',
            'bg'         => '#f8f1e5',
            'surface'    => '#fffaf1',
            'text'       => '#331e12',
            'muted'      => '#6b4d38',
            'accent'     => '#8c5823',
            'accent_2'   => '#c89a4b',
            'border'     => '#e3d0b2',
            'is_dark'    => false,
            'font_pair'  => 'classic-serif',
        ],
        'botanical-sage' => [
            'id'         => 'botanical-sage',
            'label_id'   => 'Botanical Sage',
            'label_en'   => 'Botanical Sage',
            'bg'         => '#f3f7f1',
            'surface'    => '#ffffff',
            'text'       => '#1f3327',
            'muted'      => '#4f6958',
            'accent'     => '#3e6248',
            'accent_2'   => '#7d9e82',
            'border'     => '#cfdecb',
            'is_dark'    => false,
            'font_pair'  => 'romantic-serif',
        ],
        'editorial-minimal' => [
            'id'         => 'editorial-minimal',
            'label_id'   => 'Editorial Minimal',
            'label_en'   => 'Editorial Minimal',
            'bg'         => '#fafaf9',
            'surface'    => '#ffffff',
            'text'       => '#18181b',
            'muted'      => '#52525b',
            'accent'     => '#27272a',
            'accent_2'   => '#b45309',
            'border'     => '#e4e4e7',
            'is_dark'    => false,
            'font_pair'  => 'modern-sans',
        ],
        'midnight-gold' => [
            'id'         => 'midnight-gold',
            'label_id'   => 'Midnight Gold',
            'label_en'   => 'Midnight Gold',
            'bg'         => '#0c111b',
            'surface'    => '#141c2b',
            'text'       => '#f8fafc',
            'muted'      => '#cbd5e1',
            'accent'     => '#d4af37',
            'accent_2'   => '#f3d982',
            'border'     => '#2a3548',
            'is_dark'    => true,
            'font_pair'  => 'classic-serif',
        ],
        'blossom-pastel' => [
            'id'         => 'blossom-pastel',
            'label_id'   => 'Blossom Pastel',
            'label_en'   => 'Blossom Pastel',
            'bg'         => '#fff5f7',
            'surface'    => '#ffffff',
            'text'       => '#3b1e28',
            'muted'      => '#754858',
            'accent'     => '#b44f6e',
            'accent_2'   => '#df92a8',
            'border'     => '#f2d3dc',
            'is_dark'    => false,
            'font_pair'  => 'romantic-serif',
        ],
    ];
}

function tkt_wed_plan_limits(?array $user): array
{
    $isPro = is_array($user) && !empty($user['is_pro']);
    if ($isPro) {
        return [
            'tier'            => (string) ($user['tier'] ?? 'pro'),
            'is_pro'          => true,
            'max_invitations' => 10,
            'max_gallery'     => 24,
            'max_camera'      => 40,
            'hide_branding'   => true,
        ];
    }
    return [
        'tier'            => is_array($user) ? 'free' : 'guest',
        'is_pro'          => false,
        'max_invitations' => 1,
        'max_gallery'     => 6,
        'max_camera'      => 10,
        'hide_branding'   => false,
    ];
}

function tkt_wed_reserved_slugs(): array
{
    return [
        'admin', 'api', 'id', 'en', 'u', 'assets', 'data', 'config', 'includes',
        'uploads', 'kasirku', 'login', 'masuk', 'daftar', 'register', 'harga',
        'pricing', 'akun', 'account', 'request-tool', 'sitemap', 'robots',
        'test', 'demo', 'www', 'teknotama', 'teknotools', 'wedding', 'undangan',
    ];
}

function tkt_wed_utf8_len(string $str): int
{
    return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
}

function tkt_wed_utf8_sub(string $str, int $max): string
{
    return function_exists('mb_substr') ? mb_substr($str, 0, $max, 'UTF-8') : substr($str, 0, $max);
}

function tkt_wed_clean_text(mixed $value, int $maxLen, bool $multiline = false): string
{
    $str = (string) $value;
    $str = strip_tags($str);
    $str = str_replace("\0", '', $str);
    if ($multiline) {
        $str = str_replace(["\r\n", "\r"], "\n", $str);
        $str = (string) preg_replace("/\n{3,}/", "\n\n", $str);
    } else {
        $str = (string) preg_replace('/\s+/u', ' ', $str);
    }
    return tkt_wed_utf8_sub(trim($str), $maxLen);
}

function tkt_wed_sanitize_slug(string $raw): array
{
    $slug = strtolower(trim($raw));
    if ($slug === '') {
        return ['ok' => false, 'error' => 'Slug URL undangan wajib diisi.'];
    }
    if (preg_match('/^[a-z0-9][a-z0-9-]{1,46}[a-z0-9]$/', $slug) !== 1) {
        return ['ok' => false, 'error' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung (3-48 karakter).'];
    }
    if (str_contains($slug, '--')) {
        return ['ok' => false, 'error' => 'Slug tidak boleh mengandung tanda hubung ganda (--).'];
    }
    if (in_array($slug, tkt_wed_reserved_slugs(), true)) {
        return ['ok' => false, 'error' => 'Slug ini dicadangkan oleh sistem. Silakan pilih nama lain.'];
    }
    return ['ok' => true, 'slug' => $slug];
}

function tkt_wed_safe_hex(mixed $value, string $fallback): string
{
    $hex = trim((string) $value);
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $hex) === 1) {
        return strtolower($hex);
    }
    return $fallback;
}

function tkt_wed_safe_https_url(mixed $value): string
{
    $url = trim((string) $value);
    if ($url === '') {
        return '';
    }
    if (strlen($url) > 320 || preg_match('/[\r\n\x00-\x1f<>"\']/', $url) === 1) {
        return '';
    }
    if (preg_match('#^https://#i', $url) !== 1) {
        return '';
    }
    return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : '';
}

function tkt_wed_safe_photo_url(mixed $value, string $slug): string
{
    $url = trim((string) $value);
    if ($url === '') {
        return '';
    }
    $prefix = TKT_BASE_PATH . '/uploads/weddings/' . $slug . '/';
    if (!str_starts_with($url, $prefix)) {
        return '';
    }
    $file = substr($url, strlen($prefix));
    if (preg_match('/^[a-z0-9][a-z0-9_\-]{3,80}\.(?:webp|jpg|jpeg|png)$/', $file) !== 1) {
        return '';
    }
    return $prefix . $file;
}

function tkt_wed_sanitize_date(mixed $value): string
{
    $v = trim((string) $value);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) === 1) {
        return $v;
    }
    return '';
}

function tkt_wed_sanitize_time(mixed $value): string
{
    $v = trim((string) $value);
    if (preg_match('/^\d{2}:\d{2}$/', $v) === 1) {
        return $v;
    }
    return '';
}

function tkt_wed_sanitize_payload(array $raw, string $slug, array $limits): array
{
    $themes = tkt_wed_themes();
    $themeId = (string) ($raw['theme_id'] ?? 'javanese-royal');
    if (!isset($themes[$themeId])) {
        $themeId = 'javanese-royal';
    }
    $theme = $themes[$themeId];

    $fontPairs = ['classic-serif', 'romantic-serif', 'modern-sans'];
    $fontPair = (string) ($raw['font_pair'] ?? $theme['font_pair']);
    if (!in_array($fontPair, $fontPairs, true)) {
        $fontPair = $theme['font_pair'];
    }

    $musicPresets = ['none', 'music-box', 'soft-piano', 'warm-strings'];
    $musicPreset = (string) ($raw['music_preset'] ?? 'soft-piano');
    if (!in_array($musicPreset, $musicPresets, true)) {
        $musicPreset = 'soft-piano';
    }

    $groomRaw = is_array($raw['groom'] ?? null) ? $raw['groom'] : [];
    $brideRaw = is_array($raw['bride'] ?? null) ? $raw['bride'] : [];
    $akadRaw = is_array($raw['akad'] ?? null) ? $raw['akad'] : [];
    $resepsiRaw = is_array($raw['resepsi'] ?? null) ? $raw['resepsi'] : [];
    $secRaw = is_array($raw['sections'] ?? null) ? $raw['sections'] : [];

    $storyItems = [];
    if (is_array($raw['love_story'] ?? null)) {
        foreach (array_slice($raw['love_story'], 0, 6) as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $sTitle = tkt_wed_clean_text($entry['title'] ?? '', 80);
            $sDesc = tkt_wed_clean_text($entry['desc'] ?? '', 280, true);
            $sYear = tkt_wed_clean_text($entry['year'] ?? '', 24);
            if ($sTitle !== '' || $sDesc !== '') {
                $storyItems[] = ['year' => $sYear, 'title' => $sTitle, 'desc' => $sDesc];
            }
        }
    }

    $gifts = [];
    if (is_array($raw['digital_gift'] ?? null)) {
        foreach (array_slice($raw['digital_gift'], 0, 4) as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $bank = tkt_wed_clean_text($entry['bank'] ?? '', 50);
            $accNo = tkt_wed_clean_text($entry['account_number'] ?? '', 60);
            $accName = tkt_wed_clean_text($entry['account_name'] ?? '', 80);
            if ($bank !== '' && $accNo !== '') {
                $gifts[] = [
                    'bank'           => $bank,
                    'account_number' => $accNo,
                    'account_name'   => $accName,
                ];
            }
        }
    }

    $gallery = [];
    $maxGallery = (int) ($limits['max_gallery'] ?? 6);
    if (is_array($raw['gallery'] ?? null)) {
        foreach (array_slice($raw['gallery'], 0, $maxGallery) as $url) {
            $safe = tkt_wed_safe_photo_url($url, $slug);
            if ($safe !== '' && !in_array($safe, $gallery, true)) {
                $gallery[] = $safe;
            }
        }
    }

    $hideBranding = !empty($limits['hide_branding']) && !empty($raw['hide_branding']);

    return [
        'theme_id'        => $themeId,
        'accent_color'    => tkt_wed_safe_hex($raw['accent_color'] ?? '', $theme['accent']),
        'accent_2_color'  => tkt_wed_safe_hex($raw['accent_2_color'] ?? '', $theme['accent_2']),
        'bg_color'        => tkt_wed_safe_hex($raw['bg_color'] ?? '', $theme['bg']),
        'surface_color'   => tkt_wed_safe_hex($raw['surface_color'] ?? '', $theme['surface']),
        'text_color'      => tkt_wed_safe_hex($raw['text_color'] ?? '', $theme['text']),
        'font_pair'       => $fontPair,
        'music_preset'    => $musicPreset,
        'music_url'       => tkt_wed_safe_https_url($raw['music_url'] ?? ''),
        'title'           => tkt_wed_clean_text($raw['title'] ?? 'The Wedding Of', 60),
        'cover_subtitle'  => tkt_wed_clean_text($raw['cover_subtitle'] ?? 'Dengan penuh rasa syukur kami mengundang Anda', 140),
        'greeting_quote'  => tkt_wed_clean_text($raw['greeting_quote'] ?? '', 360, true),
        'closing_note'    => tkt_wed_clean_text($raw['closing_note'] ?? '', 320, true),
        'dress_code'      => tkt_wed_clean_text($raw['dress_code'] ?? '', 120),
        'live_stream_url' => tkt_wed_safe_https_url($raw['live_stream_url'] ?? ''),
        'cover_photo'     => tkt_wed_safe_photo_url($raw['cover_photo'] ?? '', $slug),
        'hide_branding'   => $hideBranding,
        'groom'           => [
            'nickname'  => tkt_wed_clean_text($groomRaw['nickname'] ?? '', 30),
            'full_name' => tkt_wed_clean_text($groomRaw['full_name'] ?? '', 90),
            'parents'   => tkt_wed_clean_text($groomRaw['parents'] ?? '', 140),
            'instagram' => ltrim(tkt_wed_clean_text($groomRaw['instagram'] ?? '', 40), '@'),
            'photo'     => tkt_wed_safe_photo_url($groomRaw['photo'] ?? '', $slug),
        ],
        'bride'           => [
            'nickname'  => tkt_wed_clean_text($brideRaw['nickname'] ?? '', 30),
            'full_name' => tkt_wed_clean_text($brideRaw['full_name'] ?? '', 90),
            'parents'   => tkt_wed_clean_text($brideRaw['parents'] ?? '', 140),
            'instagram' => ltrim(tkt_wed_clean_text($brideRaw['instagram'] ?? '', 40), '@'),
            'photo'     => tkt_wed_safe_photo_url($brideRaw['photo'] ?? '', $slug),
        ],
        'akad'            => [
            'label'    => tkt_wed_clean_text($akadRaw['label'] ?? 'Akad Nikah', 40),
            'date'     => tkt_wed_sanitize_date($akadRaw['date'] ?? ''),
            'time'     => tkt_wed_sanitize_time($akadRaw['time'] ?? ''),
            'timezone' => in_array((string) ($akadRaw['timezone'] ?? 'WIB'), ['WIB', 'WITA', 'WIT'], true) ? (string) ($akadRaw['timezone'] ?? 'WIB') : 'WIB',
            'venue'    => tkt_wed_clean_text($akadRaw['venue'] ?? '', 120),
            'address'  => tkt_wed_clean_text($akadRaw['address'] ?? '', 240, true),
            'maps_url' => tkt_wed_safe_https_url($akadRaw['maps_url'] ?? ''),
        ],
        'resepsi'         => [
            'enabled'  => array_key_exists('enabled', $resepsiRaw) ? !empty($resepsiRaw['enabled']) : true,
            'label'    => tkt_wed_clean_text($resepsiRaw['label'] ?? 'Resepsi', 40),
            'date'     => tkt_wed_sanitize_date($resepsiRaw['date'] ?? ''),
            'time'     => tkt_wed_sanitize_time($resepsiRaw['time'] ?? ''),
            'timezone' => in_array((string) ($resepsiRaw['timezone'] ?? 'WIB'), ['WIB', 'WITA', 'WIT'], true) ? (string) ($resepsiRaw['timezone'] ?? 'WIB') : 'WIB',
            'venue'    => tkt_wed_clean_text($resepsiRaw['venue'] ?? '', 120),
            'address'  => tkt_wed_clean_text($resepsiRaw['address'] ?? '', 240, true),
            'maps_url' => tkt_wed_safe_https_url($resepsiRaw['maps_url'] ?? ''),
        ],
        'love_story'      => $storyItems,
        'digital_gift'    => $gifts,
        'gallery'         => $gallery,
        'sections'        => [
            'story'   => array_key_exists('story', $secRaw) ? !empty($secRaw['story']) : true,
            'gallery' => array_key_exists('gallery', $secRaw) ? !empty($secRaw['gallery']) : true,
            'gift'    => array_key_exists('gift', $secRaw) ? !empty($secRaw['gift']) : true,
            'rsvp'    => array_key_exists('rsvp', $secRaw) ? !empty($secRaw['rsvp']) : true,
            'camera'  => array_key_exists('camera', $secRaw) ? !empty($secRaw['camera']) : true,
        ],
    ];
}

function tkt_wed_pdo(?string $customSqlitePath = null): PDO
{
    static $instances = [];
    $dbPath = $customSqlitePath ?? (tkt_data_dir() . '/teknotools_weddings.sqlite3');
    if (isset($instances[$dbPath])) {
        return $instances[$dbPath];
    }

    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('PDO SQLite extension is required.');
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000;');
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA journal_mode = DELETE;');

    tkt_wed_migrate($pdo);
    $instances[$dbPath] = $pdo;
    return $pdo;
}

function tkt_wed_migrate(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS wed_invitations (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            owner_user_id   INTEGER NOT NULL,
            slug            TEXT NOT NULL UNIQUE,
            status          TEXT NOT NULL DEFAULT 'published',
            theme_id        TEXT NOT NULL DEFAULT 'javanese-royal',
            title           TEXT NOT NULL,
            groom_name      TEXT NOT NULL,
            bride_name      TEXT NOT NULL,
            event_date      TEXT NOT NULL DEFAULT '',
            payload_json    TEXT NOT NULL,
            cover_photo_url TEXT NOT NULL DEFAULT '',
            views_count     INTEGER NOT NULL DEFAULT 0,
            created_at      INTEGER NOT NULL,
            updated_at      INTEGER NOT NULL
        );

        CREATE INDEX IF NOT EXISTS idx_wed_owner ON wed_invitations (owner_user_id, updated_at DESC);

        CREATE TABLE IF NOT EXISTS wed_rsvps (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            invitation_id INTEGER NOT NULL,
            guest_name    TEXT NOT NULL,
            attendance    TEXT NOT NULL,
            guest_count   INTEGER NOT NULL DEFAULT 1,
            message       TEXT NOT NULL DEFAULT '',
            ip_hash       TEXT NOT NULL,
            created_at    INTEGER NOT NULL,
            FOREIGN KEY (invitation_id) REFERENCES wed_invitations(id) ON DELETE CASCADE
        );

        CREATE INDEX IF NOT EXISTS idx_wed_rsvps_inv ON wed_rsvps (invitation_id, created_at DESC);

        CREATE TABLE IF NOT EXISTS wed_camera_photos (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            invitation_id INTEGER NOT NULL,
            uploader_name TEXT NOT NULL,
            caption       TEXT NOT NULL DEFAULT '',
            filter_preset TEXT NOT NULL DEFAULT 'retro-warm',
            photo_path    TEXT NOT NULL,
            ip_hash       TEXT NOT NULL,
            created_at    INTEGER NOT NULL,
            FOREIGN KEY (invitation_id) REFERENCES wed_invitations(id) ON DELETE CASCADE
        );

        CREATE INDEX IF NOT EXISTS idx_wed_cam_inv ON wed_camera_photos (invitation_id, created_at DESC);

        CREATE TABLE IF NOT EXISTS wed_rate_limits (
            bucket_key   TEXT NOT NULL,
            window_start INTEGER NOT NULL,
            hits         INTEGER NOT NULL DEFAULT 1,
            PRIMARY KEY (bucket_key, window_start)
        );
    ");
}

function tkt_wed_rate_limit(PDO $pdo, string $bucket, string $idHash, int $windowSec, int $maxHits): array
{
    $now = time();
    $windowStart = (int) (floor($now / $windowSec) * $windowSec);
    $key = $bucket . ':' . substr($idHash, 0, 32);

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO wed_rate_limits (bucket_key, window_start, hits)
             VALUES (?, ?, 1)
             ON CONFLICT(bucket_key, window_start) DO UPDATE SET hits = hits + 1'
        );
        $stmt->execute([$key, $windowStart]);

        $q = $pdo->prepare('SELECT hits FROM wed_rate_limits WHERE bucket_key = ? AND window_start = ? LIMIT 1');
        $q->execute([$key, $windowStart]);
        $hits = (int) $q->fetchColumn();

        if (random_int(1, 50) === 1) {
            $del = $pdo->prepare('DELETE FROM wed_rate_limits WHERE window_start < ?');
            $del->execute([$now - 86400]);
        }

        return [
            'allowed'     => $hits <= $maxHits,
            'hits'        => $hits,
            'retry_after' => max(1, ($windowStart + $windowSec) - $now),
        ];
    } catch (Throwable $e) {
        return ['allowed' => true, 'hits' => 0, 'retry_after' => 0];
    }
}

function tkt_wed_format_row(array $row, bool $includeOwner = false): array
{
    $payload = json_decode((string) ($row['payload_json'] ?? '{}'), true);
    if (!is_array($payload)) {
        $payload = [];
    }
    $out = [
        'id'              => (int) $row['id'],
        'slug'            => (string) $row['slug'],
        'url'             => TKT_BASE_PATH . '/u/' . $row['slug'] . '/',
        'abs_url'         => TKT_CANONICAL_ORIGIN . TKT_BASE_PATH . '/u/' . $row['slug'] . '/',
        'status'          => (string) ($row['status'] ?? 'published'),
        'theme_id'        => (string) ($row['theme_id'] ?? 'javanese-royal'),
        'title'           => (string) ($row['title'] ?? ''),
        'groom_name'      => (string) ($row['groom_name'] ?? ''),
        'bride_name'      => (string) ($row['bride_name'] ?? ''),
        'event_date'      => (string) ($row['event_date'] ?? ''),
        'cover_photo_url' => (string) ($row['cover_photo_url'] ?? ''),
        'views_count'     => (int) ($row['views_count'] ?? 0),
        'payload'         => $payload,
        'created_at'      => (int) ($row['created_at'] ?? 0),
        'updated_at'      => (int) ($row['updated_at'] ?? 0),
    ];
    if ($includeOwner) {
        $out['owner_user_id'] = (int) $row['owner_user_id'];
    }
    return $out;
}

function tkt_wed_get_by_slug(PDO $pdo, string $slug, bool $includeOwner = false): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM wed_invitations WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return null;
    }
    return tkt_wed_format_row($row, $includeOwner);
}

function tkt_wed_list_by_owner(PDO $pdo, int $ownerUserId): array
{
    $stmt = $pdo->prepare('SELECT * FROM wed_invitations WHERE owner_user_id = ? ORDER BY updated_at DESC, id DESC');
    $stmt->execute([$ownerUserId]);
    $rows = $stmt->fetchAll();
    if (!is_array($rows)) {
        return [];
    }
    $out = [];
    foreach ($rows as $row) {
        $item = tkt_wed_format_row($row, false);
        $cntR = $pdo->prepare('SELECT COUNT(*) FROM wed_rsvps WHERE invitation_id = ?');
        $cntR->execute([$item['id']]);
        $item['rsvp_count'] = (int) $cntR->fetchColumn();

        $cntP = $pdo->prepare('SELECT COUNT(*) FROM wed_camera_photos WHERE invitation_id = ?');
        $cntP->execute([$item['id']]);
        $item['camera_count'] = (int) $cntP->fetchColumn();
        $out[] = $item;
    }
    return $out;
}

function tkt_wed_count_by_owner(PDO $pdo, int $ownerUserId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM wed_invitations WHERE owner_user_id = ? AND status = ?');
    $stmt->execute([$ownerUserId, 'published']);
    return (int) $stmt->fetchColumn();
}

function tkt_wed_increment_view(PDO $pdo, int $invitationId): void
{
    try {
        $stmt = $pdo->prepare('UPDATE wed_invitations SET views_count = views_count + 1 WHERE id = ?');
        $stmt->execute([$invitationId]);
    } catch (Throwable $e) {
        // Non-blocking analytics counter
    }
}

function tkt_wed_save_invitation(PDO $pdo, int $ownerUserId, string $slug, array $rawPayload, array $limits): array
{
    $slugCheck = tkt_wed_sanitize_slug($slug);
    if (!$slugCheck['ok']) {
        return ['ok' => false, 'status_code' => 422, 'error' => $slugCheck['error']];
    }
    $cleanSlug = $slugCheck['slug'];

    $payload = tkt_wed_sanitize_payload($rawPayload, $cleanSlug, $limits);
    $groomNick = $payload['groom']['nickname'] !== '' ? $payload['groom']['nickname'] : $payload['groom']['full_name'];
    $brideNick = $payload['bride']['nickname'] !== '' ? $payload['bride']['nickname'] : $payload['bride']['full_name'];
    if ($groomNick === '' || $brideNick === '') {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Nama panggilan mempelai pria dan wanita wajib diisi.'];
    }

    $eventDate = $payload['akad']['date'] !== '' ? $payload['akad']['date'] : $payload['resepsi']['date'];
    $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($encoded)) {
        return ['ok' => false, 'status_code' => 500, 'error' => 'Gagal memproses data undangan.'];
    }

    $now = time();
    $existing = tkt_wed_get_by_slug($pdo, $cleanSlug, true);

    if ($existing !== null) {
        if ((int) $existing['owner_user_id'] !== $ownerUserId) {
            return ['ok' => false, 'status_code' => 409, 'error' => 'Slug URL ini sudah digunakan oleh pasangan lain. Silakan pilih slug berbeda.'];
        }
        // Preserve already uploaded gallery/cover/couple photos if omitted or trimmed securely
        $stmt = $pdo->prepare(
            'UPDATE wed_invitations
             SET theme_id = ?, title = ?, groom_name = ?, bride_name = ?, event_date = ?, payload_json = ?, cover_photo_url = ?, updated_at = ?
             WHERE id = ? AND owner_user_id = ?'
        );
        $stmt->execute([
            $payload['theme_id'],
            $payload['title'],
            $groomNick,
            $brideNick,
            $eventDate,
            $encoded,
            $payload['cover_photo'],
            $now,
            $existing['id'],
            $ownerUserId,
        ]);
        $saved = tkt_wed_get_by_slug($pdo, $cleanSlug, false);
        return ['ok' => true, 'status_code' => 200, 'is_new' => false, 'invitation' => $saved];
    }

    $ownedCount = tkt_wed_count_by_owner($pdo, $ownerUserId);
    $maxInv = (int) ($limits['max_invitations'] ?? 1);
    if ($ownedCount >= $maxInv) {
        return [
            'ok'          => false,
            'status_code' => 402,
            'code'        => 'UPGRADE_REQUIRED',
            'error'       => "Batas paket gratis ({$maxInv} undangan aktif) telah tercapai. Upgrade ke TeknoTools Pro untuk membuat hingga 10 undangan.",
        ];
    }

    $ins = $pdo->prepare(
        'INSERT INTO wed_invitations (owner_user_id, slug, status, theme_id, title, groom_name, bride_name, event_date, payload_json, cover_photo_url, views_count, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)'
    );
    $ins->execute([
        $ownerUserId,
        $cleanSlug,
        'published',
        $payload['theme_id'],
        $payload['title'],
        $groomNick,
        $brideNick,
        $eventDate,
        $encoded,
        $payload['cover_photo'],
        $now,
        $now,
    ]);

    $saved = tkt_wed_get_by_slug($pdo, $cleanSlug, false);
    return ['ok' => true, 'status_code' => 201, 'is_new' => true, 'invitation' => $saved];
}

function tkt_wed_list_rsvps(PDO $pdo, int $invitationId, int $limit = 100): array
{
    $safeLimit = max(1, min(300, $limit));
    $stmt = $pdo->prepare(
        'SELECT id, guest_name, attendance, guest_count, message, created_at
         FROM wed_rsvps
         WHERE invitation_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT ' . $safeLimit
    );
    $stmt->execute([$invitationId]);
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

function tkt_wed_rsvp_summary(PDO $pdo, int $invitationId): array
{
    $stmt = $pdo->prepare(
        'SELECT attendance, COUNT(*) AS cnt, COALESCE(SUM(guest_count), 0) AS total_pax
         FROM wed_rsvps
         WHERE invitation_id = ?
         GROUP BY attendance'
    );
    $stmt->execute([$invitationId]);
    $summary = ['attending' => 0, 'attending_pax' => 0, 'maybe' => 0, 'declining' => 0, 'total' => 0];
    foreach ($stmt->fetchAll() as $r) {
        $att = (string) ($r['attendance'] ?? '');
        $cnt = (int) ($r['cnt'] ?? 0);
        if (isset($summary[$att])) {
            $summary[$att] = $cnt;
        }
        if ($att === 'attending') {
            $summary['attending_pax'] = (int) ($r['total_pax'] ?? 0);
        }
        $summary['total'] += $cnt;
    }
    return $summary;
}

function tkt_wed_create_rsvp(
    PDO $pdo,
    int $invitationId,
    string $guestName,
    string $attendance,
    int $guestCount,
    string $message,
    string $ipHash
): array {
    $name = tkt_wed_clean_text($guestName, 60);
    $msg = tkt_wed_clean_text($message, 320, true);
    if (tkt_wed_utf8_len($name) < 2) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Nama tamu minimal 2 karakter.'];
    }
    $att = in_array($attendance, ['attending', 'declining', 'maybe'], true) ? $attendance : 'attending';
    $pax = $att === 'attending' ? max(1, min(10, $guestCount)) : 0;

    $stmt = $pdo->prepare(
        'INSERT INTO wed_rsvps (invitation_id, guest_name, attendance, guest_count, message, ip_hash, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$invitationId, $name, $att, $pax, $msg, $ipHash, time()]);

    return [
        'ok'          => true,
        'status_code' => 201,
        'id'          => (int) $pdo->lastInsertId(),
    ];
}

function tkt_wed_list_camera_photos(PDO $pdo, int $invitationId, int $limit = 60): array
{
    $safeLimit = max(1, min(120, $limit));
    $stmt = $pdo->prepare(
        'SELECT id, uploader_name, caption, filter_preset, photo_path, created_at
         FROM wed_camera_photos
         WHERE invitation_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT ' . $safeLimit
    );
    $stmt->execute([$invitationId]);
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

function tkt_wed_count_camera_photos(PDO $pdo, int $invitationId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM wed_camera_photos WHERE invitation_id = ?');
    $stmt->execute([$invitationId]);
    return (int) $stmt->fetchColumn();
}

function tkt_wed_create_camera_photo(
    PDO $pdo,
    int $invitationId,
    string $uploaderName,
    string $caption,
    string $filterPreset,
    string $photoPath,
    string $ipHash
): array {
    $name = tkt_wed_clean_text($uploaderName, 50);
    if (tkt_wed_utf8_len($name) < 2) {
        $name = 'Tamu Spesial';
    }
    $cap = tkt_wed_clean_text($caption, 140);
    $allowedFilters = ['retro-warm', 'kodak-film', 'classic-bw', 'natural'];
    $filter = in_array($filterPreset, $allowedFilters, true) ? $filterPreset : 'retro-warm';

    $stmt = $pdo->prepare(
        'INSERT INTO wed_camera_photos (invitation_id, uploader_name, caption, filter_preset, photo_path, ip_hash, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$invitationId, $name, $cap, $filter, $photoPath, $ipHash, time()]);

    return [
        'ok'          => true,
        'status_code' => 201,
        'photo'       => [
            'id'            => (int) $pdo->lastInsertId(),
            'uploader_name' => $name,
            'caption'       => $cap,
            'filter_preset' => $filter,
            'photo_path'    => $photoPath,
            'created_at'    => time(),
        ],
    ];
}
