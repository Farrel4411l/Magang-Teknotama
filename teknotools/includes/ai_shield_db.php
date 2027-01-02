<?php
/**
 * TeknoTools — TeknoShield (AI Art & Photo Protector) Database, Certificates & Anti-Scraper Media Layer
 * PHP 8.3-strict | SQLite3 zero-config (data/teknotools_shield.sqlite3, DELETE journal, HTTP 403)
 */

declare(strict_types=1);

function tkt_shield_plan_limits(?array $user): array
{
    $isPro = is_array($user) && !empty($user['is_pro']);
    if ($isPro) {
        return [
            'tier'           => (string) ($user['tier'] ?? 'pro'),
            'is_pro'         => true,
            'max_showcases'  => 50,
            'hide_branding'  => true,
        ];
    }
    return [
        'tier'           => is_array($user) ? 'free' : 'guest',
        'is_pro'         => false,
        'max_showcases'  => 3,
        'hide_branding'  => false,
    ];
}

function tkt_shield_utf8_len(string $str): int
{
    return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
}

function tkt_shield_utf8_sub(string $str, int $max): string
{
    return function_exists('mb_substr') ? mb_substr($str, 0, $max, 'UTF-8') : substr($str, 0, $max);
}

function tkt_shield_clean_text(mixed $value, int $maxLen): string
{
    $str = strip_tags((string) $value);
    $str = str_replace("\0", '', $str);
    $str = (string) preg_replace('/\s+/u', ' ', $str);
    return tkt_shield_utf8_sub(trim($str), $maxLen);
}

function tkt_shield_reserved_slugs(): array
{
    return [
        'admin', 'api', 'id', 'en', 'u', 'p', 'assets', 'data', 'config', 'includes',
        'uploads', 'kasirku', 'login', 'masuk', 'daftar', 'register', 'harga',
        'pricing', 'akun', 'account', 'request-tool', 'sitemap', 'robots',
        'test', 'demo', 'www', 'teknotama', 'teknotools', 'shield', 'teknoshield',
    ];
}

function tkt_shield_sanitize_slug(string $raw): array
{
    $slug = strtolower(trim($raw));
    if ($slug === '') {
        return ['ok' => false, 'error' => 'Slug URL pameran wajib diisi.'];
    }
    if (preg_match('/^[a-z0-9][a-z0-9-]{1,46}[a-z0-9]$/', $slug) !== 1) {
        return ['ok' => false, 'error' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung (3-48 karakter).'];
    }
    if (str_contains($slug, '--')) {
        return ['ok' => false, 'error' => 'Slug tidak boleh mengandung tanda hubung ganda (--).'];
    }
    if (in_array($slug, tkt_shield_reserved_slugs(), true)) {
        return ['ok' => false, 'error' => 'Slug ini dicadangkan oleh sistem. Silakan pilih slug lain.'];
    }
    return ['ok' => true, 'slug' => $slug];
}

function tkt_shield_pdo(?string $customSqlitePath = null): PDO
{
    static $instances = [];
    $dbPath = $customSqlitePath ?? (tkt_data_dir() . '/teknotools_shield.sqlite3');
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

    tkt_shield_migrate($pdo);
    $instances[$dbPath] = $pdo;
    return $pdo;
}

function tkt_shield_migrate(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS shield_certificates (
            id               INTEGER PRIMARY KEY AUTOINCREMENT,
            cert_code        TEXT NOT NULL UNIQUE,
            owner_user_id    INTEGER NULL,
            creator_name     TEXT NOT NULL,
            work_title       TEXT NOT NULL,
            orig_sha256      TEXT NOT NULL,
            protected_sha256 TEXT NOT NULL,
            perceptual_dhash TEXT NOT NULL,
            wm_token         TEXT NOT NULL,
            protection_mode  TEXT NOT NULL,
            image_dims       TEXT NOT NULL DEFAULT '',
            signature_hmac   TEXT NOT NULL,
            ip_hash          TEXT NOT NULL,
            created_at       INTEGER NOT NULL
        );

        CREATE INDEX IF NOT EXISTS idx_shd_cert_wm ON shield_certificates (wm_token, created_at DESC);
        CREATE INDEX IF NOT EXISTS idx_shd_cert_psha ON shield_certificates (protected_sha256);
        CREATE INDEX IF NOT EXISTS idx_shd_cert_osha ON shield_certificates (orig_sha256);

        CREATE TABLE IF NOT EXISTS shield_showcases (
            id                 INTEGER PRIMARY KEY AUTOINCREMENT,
            owner_user_id      INTEGER NOT NULL,
            slug               TEXT NOT NULL UNIQUE,
            work_title         TEXT NOT NULL,
            creator_name       TEXT NOT NULL,
            description        TEXT NOT NULL DEFAULT '',
            cert_code          TEXT NOT NULL DEFAULT '',
            wm_token           TEXT NOT NULL DEFAULT '',
            scrambled_webp_url TEXT NOT NULL,
            grid_cols          INTEGER NOT NULL DEFAULT 6,
            grid_rows          INTEGER NOT NULL DEFAULT 6,
            perm_json          TEXT NOT NULL,
            img_width          INTEGER NOT NULL,
            img_height         INTEGER NOT NULL,
            hide_branding      INTEGER NOT NULL DEFAULT 0,
            views_count        INTEGER NOT NULL DEFAULT 0,
            created_at         INTEGER NOT NULL,
            updated_at         INTEGER NOT NULL
        );

        CREATE INDEX IF NOT EXISTS idx_shd_show_owner ON shield_showcases (owner_user_id, updated_at DESC);

        CREATE TABLE IF NOT EXISTS shield_rate_limits (
            bucket_key   TEXT NOT NULL,
            window_start INTEGER NOT NULL,
            hits         INTEGER NOT NULL DEFAULT 1,
            PRIMARY KEY (bucket_key, window_start)
        );
    ");
}

function tkt_shield_rate_limit(PDO $pdo, string $bucket, string $idHash, int $windowSec, int $maxHits): array
{
    $now = time();
    $windowStart = (int) (floor($now / $windowSec) * $windowSec);
    $key = $bucket . ':' . substr($idHash, 0, 32);

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO shield_rate_limits (bucket_key, window_start, hits)
             VALUES (?, ?, 1)
             ON CONFLICT(bucket_key, window_start) DO UPDATE SET hits = hits + 1'
        );
        $stmt->execute([$key, $windowStart]);

        $q = $pdo->prepare('SELECT hits FROM shield_rate_limits WHERE bucket_key = ? AND window_start = ? LIMIT 1');
        $q->execute([$key, $windowStart]);
        $hits = (int) $q->fetchColumn();

        if (random_int(1, 50) === 1) {
            $pdo->prepare('DELETE FROM shield_rate_limits WHERE window_start < ?')->execute([$now - 86400]);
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

function tkt_shield_sign_cert(
    string $certCode,
    string $origSha,
    string $protSha,
    string $dhash,
    string $wmToken,
    int $createdAt
): string {
    $msg = implode('|', [$certCode, $origSha, $protSha, $dhash, $wmToken, (string) $createdAt]);
    return hash_hmac('sha256', $msg, tkt_get_app_key());
}

function tkt_shield_register_certificate(
    PDO $pdo,
    ?int $ownerUserId,
    array $input,
    string $ipHash
): array {
    $creator = tkt_shield_clean_text($input['creator_name'] ?? '', 80);
    $title = tkt_shield_clean_text($input['work_title'] ?? '', 120);
    $origSha = strtolower(trim((string) ($input['orig_sha256'] ?? '')));
    $protSha = strtolower(trim((string) ($input['protected_sha256'] ?? '')));
    $dhash = strtolower(trim((string) ($input['perceptual_dhash'] ?? '')));
    $wmToken = strtoupper(trim((string) ($input['wm_token'] ?? '')));
    $mode = strtolower(trim((string) ($input['protection_mode'] ?? 'tier1_dct')));
    $dims = tkt_shield_clean_text($input['image_dims'] ?? '', 24);

    if (tkt_shield_utf8_len($creator) < 2) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Nama kreator minimal 2 karakter.'];
    }
    if (tkt_shield_utf8_len($title) < 2) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Judul karya/foto minimal 2 karakter.'];
    }
    if (preg_match('/^[a-f0-9]{64}$/', $origSha) !== 1 || preg_match('/^[a-f0-9]{64}$/', $protSha) !== 1) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Hash SHA-256 tidak valid.'];
    }
    if (preg_match('/^[a-f0-9]{16}$/', $dhash) !== 1) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Perceptual dHash 64-bit tidak valid.'];
    }
    if (preg_match('/^[A-F0-9]{8}$/', $wmToken) !== 1) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Token watermark 32-bit tidak valid.'];
    }
    $allowedModes = ['tier1_dct', 'tier2_photo', 'tier2_art'];
    if (!in_array($mode, $allowedModes, true)) {
        $mode = 'tier1_dct';
    }
    if ($dims !== '' && preg_match('/^\d{1,5}x\d{1,5}$/', $dims) !== 1) {
        $dims = '';
    }

    // Idempotent check if identical protected_sha256 already registered recently
    $chk = $pdo->prepare('SELECT * FROM shield_certificates WHERE protected_sha256 = ? LIMIT 1');
    $chk->execute([$protSha]);
    $existing = $chk->fetch();
    if (is_array($existing)) {
        return ['ok' => true, 'status_code' => 200, 'certificate' => tkt_shield_format_cert($existing)];
    }

    $now = time();
    $certCode = 'TKT-SHD-' . gmdate('Ymd', $now) . '-' . strtoupper(bin2hex(random_bytes(3)));
    $sig = tkt_shield_sign_cert($certCode, $origSha, $protSha, $dhash, $wmToken, $now);

    $ins = $pdo->prepare(
        'INSERT INTO shield_certificates
         (cert_code, owner_user_id, creator_name, work_title, orig_sha256, protected_sha256, perceptual_dhash, wm_token, protection_mode, image_dims, signature_hmac, ip_hash, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $certCode,
        $ownerUserId,
        $creator,
        $title,
        $origSha,
        $protSha,
        $dhash,
        $wmToken,
        $mode,
        $dims,
        $sig,
        $ipHash,
        $now,
    ]);

    $q = $pdo->prepare('SELECT * FROM shield_certificates WHERE cert_code = ? LIMIT 1');
    $q->execute([$certCode]);
    $row = $q->fetch();
    return [
        'ok'          => true,
        'status_code' => 201,
        'certificate' => is_array($row) ? tkt_shield_format_cert($row) : null,
    ];
}

function tkt_shield_format_cert(array $row): array
{
    $expectedSig = tkt_shield_sign_cert(
        (string) $row['cert_code'],
        (string) $row['orig_sha256'],
        (string) $row['protected_sha256'],
        (string) $row['perceptual_dhash'],
        (string) $row['wm_token'],
        (int) $row['created_at']
    );
    $sigValid = hash_equals($expectedSig, (string) ($row['signature_hmac'] ?? ''));

    return [
        'cert_code'        => (string) $row['cert_code'],
        'creator_name'     => (string) $row['creator_name'],
        'work_title'       => (string) $row['work_title'],
        'orig_sha256'      => (string) $row['orig_sha256'],
        'protected_sha256' => (string) $row['protected_sha256'],
        'perceptual_dhash' => (string) $row['perceptual_dhash'],
        'wm_token'         => (string) $row['wm_token'],
        'protection_mode'  => (string) $row['protection_mode'],
        'image_dims'       => (string) ($row['image_dims'] ?? ''),
        'signature_hmac'   => substr((string) $row['signature_hmac'], 0, 24) . '...',
        'signature_valid'  => $sigValid,
        'created_at'       => (int) $row['created_at'],
        'created_iso'      => gmdate('Y-m-d\TH:i:s\Z', (int) $row['created_at']),
    ];
}

function tkt_shield_dhash_distance(string $hexA, string $hexB): int
{
    if (strlen($hexA) !== 16 || strlen($hexB) !== 16) {
        return 64;
    }
    $popTable = [0, 1, 1, 2, 1, 2, 2, 3, 1, 2, 2, 3, 2, 3, 3, 4];
    $dist = 0;
    for ($i = 0; $i < 16; $i++) {
        $va = hexdec($hexA[$i]);
        $vb = hexdec($hexB[$i]);
        $dist += $popTable[($va ^ $vb) & 0x0F];
    }
    return $dist;
}

function tkt_shield_verify_lookup(PDO $pdo, array $query): array
{
    $certCode = strtoupper(trim((string) ($query['cert_code'] ?? '')));
    $sha256 = strtolower(trim((string) ($query['sha256'] ?? '')));
    $wmToken = strtoupper(trim((string) ($query['wm_token'] ?? '')));
    $dhash = strtolower(trim((string) ($query['perceptual_dhash'] ?? '')));

    $matches = [];
    $seenCodes = [];

    if ($certCode !== '' && preg_match('/^TKT-SHD-\d{8}-[A-F0-9]{6}$/', $certCode) === 1) {
        $q = $pdo->prepare('SELECT * FROM shield_certificates WHERE cert_code = ? LIMIT 1');
        $q->execute([$certCode]);
        $r = $q->fetch();
        if (is_array($r)) {
            $fmt = tkt_shield_format_cert($r);
            $fmt['match_reason'] = 'cert_code';
            $matches[] = $fmt;
            $seenCodes[$fmt['cert_code']] = true;
        }
    }

    if ($sha256 !== '' && preg_match('/^[a-f0-9]{64}$/', $sha256) === 1) {
        $q = $pdo->prepare('SELECT * FROM shield_certificates WHERE protected_sha256 = ? OR orig_sha256 = ? ORDER BY created_at ASC LIMIT 5');
        $q->execute([$sha256, $sha256]);
        foreach ($q->fetchAll() as $r) {
            $code = (string) $r['cert_code'];
            if (isset($seenCodes[$code])) {
                continue;
            }
            $fmt = tkt_shield_format_cert($r);
            $fmt['match_reason'] = ($r['orig_sha256'] === $sha256) ? 'exact_original_sha256' : 'exact_protected_sha256';
            $matches[] = $fmt;
            $seenCodes[$code] = true;
        }
    }

    if ($wmToken !== '' && preg_match('/^[A-F0-9]{8}$/', $wmToken) === 1) {
        $q = $pdo->prepare('SELECT * FROM shield_certificates WHERE wm_token = ? ORDER BY created_at ASC LIMIT 10');
        $q->execute([$wmToken]);
        foreach ($q->fetchAll() as $r) {
            $code = (string) $r['cert_code'];
            if (isset($seenCodes[$code])) {
                continue;
            }
            $fmt = tkt_shield_format_cert($r);
            $fmt['match_reason'] = 'invisible_pixel_watermark';
            if (preg_match('/^[a-f0-9]{16}$/', $dhash) === 1) {
                $fmt['dhash_hamming_distance'] = tkt_shield_dhash_distance($dhash, (string) $r['perceptual_dhash']);
            }
            $matches[] = $fmt;
            $seenCodes[$code] = true;
        }
    }

    // Fallback perceptual similarity scan on recent 300 certificates if watermark was stripped by extreme crop
    if (count($matches) === 0 && preg_match('/^[a-f0-9]{16}$/', $dhash) === 1) {
        $q = $pdo->query('SELECT * FROM shield_certificates ORDER BY created_at DESC LIMIT 300');
        if ($q !== false) {
            foreach ($q->fetchAll() as $r) {
                $dist = tkt_shield_dhash_distance($dhash, (string) $r['perceptual_dhash']);
                if ($dist <= 8) {
                    $fmt = tkt_shield_format_cert($r);
                    $fmt['match_reason'] = 'perceptual_dhash_similarity';
                    $fmt['dhash_hamming_distance'] = $dist;
                    $matches[] = $fmt;
                    if (count($matches) >= 3) {
                        break;
                    }
                }
            }
        }
    }

    return $matches;
}

function tkt_shield_uploads_root(?string $overrideUploadsBase = null): string
{
    $base = $overrideUploadsBase ?? (TKT_TOOLS_ROOT . '/uploads');
    if (!is_dir($base)) {
        @mkdir($base, 0755, true);
    }
    $htFile = $base . '/.htaccess';
    if (is_dir($base) && !is_file($htFile)) {
        $ht = "Options -Indexes\n"
            . "<IfModule mod_mime.c>\n"
            . "  RemoveHandler .php .php3 .php4 .php5 .php7 .php8 .phtml .phar .pl .py .cgi .sh .shtml\n"
            . "  RemoveType .php .php3 .php4 .php5 .php7 .php8 .phtml .phar .pl .py .cgi .sh .shtml\n"
            . "</IfModule>\n"
            . "<FilesMatch \"\\.(?:php[0-9]?|phtml|phar|pl|py|cgi|sh|shtml|html?|svg|js|mjs|htaccess|htpasswd)$\">\n"
            . "  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n"
            . "  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n"
            . "</FilesMatch>\n"
            . "<IfModule mod_headers.c>\n"
            . "  Header set X-Content-Type-Options \"nosniff\"\n"
            . "  Header set Content-Security-Policy \"default-src 'none'; img-src 'self'; sandbox\"\n"
            . "  Header set X-Robots-Tag \"noindex, nofollow, noai, noimageai\"\n"
            . "</IfModule>\n";
        @file_put_contents($htFile, $ht, LOCK_EX);
    }
    $idxFile = $base . '/index.php';
    if (is_dir($base) && !is_file($idxFile)) {
        @file_put_contents($idxFile, "<?php\ndeclare(strict_types=1);\nhttp_response_code(403);\nexit('Forbidden');\n", LOCK_EX);
    }

    $shieldDir = $base . '/shield';
    if (!is_dir($shieldDir)) {
        @mkdir($shieldDir, 0755, true);
    }
    $sIdx = $shieldDir . '/index.php';
    if (is_dir($shieldDir) && !is_file($sIdx)) {
        @file_put_contents($sIdx, "<?php\ndeclare(strict_types=1);\nhttp_response_code(403);\nexit('Forbidden');\n", LOCK_EX);
    }
    return $shieldDir;
}

function tkt_shield_store_scrambled_image(
    string $dataUri,
    string $slug,
    ?string $overrideUploadsBase = null
): array {
    if (!extension_loaded('gd')) {
        return ['ok' => false, 'status_code' => 500, 'error' => 'Ekstensi GD server tidak tersedia.'];
    }
    $rawB64 = trim($dataUri);
    if (preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $rawB64, $m) === 1) {
        $rawB64 = substr($rawB64, strlen($m[0]));
    }
    $rawB64 = str_replace(["\r", "\n", ' '], '', $rawB64);
    if ($rawB64 === '') {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Data puzzle gambar kosong.'];
    }

    $maxBytes = 2621440; // 2.5 MB
    $bin = base64_decode($rawB64, true);
    if ($bin === false || strlen($bin) === 0) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Format base64 puzzle tidak valid.'];
    }
    if (strlen($bin) > $maxBytes) {
        return ['ok' => false, 'status_code' => 413, 'error' => 'Ukuran puzzle melebihi batas 2.5 MB.'];
    }

    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->buffer($bin);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return ['ok' => false, 'status_code' => 422, 'error' => 'File puzzle wajib berupa gambar JPG/PNG/WebP asli.'];
        }
    }

    $info = @getimagesizefromstring($bin);
    if (!is_array($info) || empty($info[0]) || empty($info[1])) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Gambar puzzle tidak valid.'];
    }
    $w = (int) $info[0];
    $h = (int) $info[1];
    $type = (int) ($info[2] ?? 0);
    if (!in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Format gambar tidak didukung.'];
    }
    if ($w < 96 || $h < 96 || $w > 2400 || $h > 2400) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Dimensi kanvas pameran wajib 96..2400 px.'];
    }
    if (($w % 6) !== 0 || ($h % 6) !== 0) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Dimensi kanvas puzzle wajib kelipatan grid 6x6.'];
    }

    $src = @imagecreatefromstring($bin);
    if (!$src) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Gagal membaca gambar melalui GD.'];
    }
    $dst = imagecreatetruecolor($w, $h);
    if (!$dst) {
        imagedestroy($src);
        return ['ok' => false, 'status_code' => 500, 'error' => 'Gagal membuat kanvas GD.'];
    }
    $white = imagecolorallocate($dst, 255, 255, 255);
    if ($white !== false) {
        imagefilledrectangle($dst, 0, 0, $w, $h, $white);
    }
    imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
    imagedestroy($src);

    $rootDir = tkt_shield_uploads_root($overrideUploadsBase);
    $slugDir = $rootDir . '/' . $slug;
    if (!is_dir($slugDir)) {
        @mkdir($slugDir, 0755, true);
    }
    $idx = $slugDir . '/index.php';
    if (is_dir($slugDir) && !is_file($idx)) {
        @file_put_contents($idx, "<?php\ndeclare(strict_types=1);\nhttp_response_code(403);\nexit('Forbidden');\n", LOCK_EX);
    }

    $useWebp = function_exists('imagewebp');
    $ext = $useWebp ? 'webp' : 'png';
    $fname = 'puzzle_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $outPath = $slugDir . '/' . $fname;

    // Quality 94 + 16px-aligned tiles prevents macroblock seam bleeding across 6x6 tiles
    $ok = $useWebp ? @imagewebp($dst, $outPath, 94) : @imagepng($dst, $outPath, 6);
    imagedestroy($dst);

    if (!$ok || !is_file($outPath)) {
        return ['ok' => false, 'status_code' => 500, 'error' => 'Gagal menyimpan file pameran teracak.'];
    }
    @chmod($outPath, 0644);

    return [
        'ok'     => true,
        'url'    => TKT_BASE_PATH . '/uploads/shield/' . $slug . '/' . $fname,
        'width'  => $w,
        'height' => $h,
    ];
}

function tkt_shield_delete_slug_dir(string $slug, ?string $overrideUploadsBase = null): void
{
    if (preg_match('/^[a-z0-9][a-z0-9-]{2,48}$/', $slug) !== 1) {
        return;
    }
    $root = realpath(tkt_shield_uploads_root($overrideUploadsBase));
    if ($root === false) {
        return;
    }
    $dir = realpath($root . '/' . $slug);
    if ($dir === false || !str_starts_with($dir, $root . DIRECTORY_SEPARATOR) || !is_dir($dir)) {
        return;
    }
    $items = @scandir($dir);
    if (is_array($items)) {
        foreach ($items as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $p = $dir . DIRECTORY_SEPARATOR . $name;
            if (is_file($p) || is_link($p)) {
                @unlink($p);
            }
        }
    }
    @rmdir($dir);
}

function tkt_shield_validate_permutation(mixed $perm, int $totalTiles = 36): ?array
{
    if (!is_array($perm) || count($perm) !== $totalTiles) {
        return null;
    }
    $seen = [];
    $clean = [];
    foreach ($perm as $v) {
        if (!is_int($v) && !(is_string($v) && ctype_digit($v))) {
            return null;
        }
        $iv = (int) $v;
        if ($iv < 0 || $iv >= $totalTiles || isset($seen[$iv])) {
            return null;
        }
        $seen[$iv] = true;
        $clean[] = $iv;
    }
    // Reject identity unscrambled permutation so stored image is guaranteed scrambled!
    $isIdentity = true;
    for ($i = 0; $i < $totalTiles; $i++) {
        if ($clean[$i] !== $i) {
            $isIdentity = false;
            break;
        }
    }
    return $isIdentity ? null : $clean;
}

function tkt_shield_issue_view_ticket(string $slug): string
{
    $ts = time();
    $sig = hash_hmac('sha256', 'shield_view|' . $slug . '|' . $ts, tkt_get_app_key());
    return $ts . '.' . substr($sig, 0, 32);
}

function tkt_shield_verify_view_ticket(string $slug, string $ticket, int $maxAge = 900): bool
{
    $parts = explode('.', trim($ticket), 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])) {
        return false;
    }
    $ts = (int) $parts[0];
    if (abs(time() - $ts) > $maxAge) {
        return false;
    }
    $expected = substr(hash_hmac('sha256', 'shield_view|' . $slug . '|' . $ts, tkt_get_app_key()), 0, 32);
    return hash_equals($expected, $parts[1]);
}

function tkt_shield_list_showcases_by_owner(PDO $pdo, int $ownerUserId): array
{
    $stmt = $pdo->prepare('SELECT * FROM shield_showcases WHERE owner_user_id = ? ORDER BY updated_at DESC, id DESC');
    $stmt->execute([$ownerUserId]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[] = [
            'id'           => (int) $row['id'],
            'slug'         => (string) $row['slug'],
            'url'          => TKT_BASE_PATH . '/p/' . $row['slug'] . '/',
            'abs_url'      => TKT_CANONICAL_ORIGIN . TKT_BASE_PATH . '/p/' . $row['slug'] . '/',
            'work_title'   => (string) $row['work_title'],
            'creator_name' => (string) $row['creator_name'],
            'cert_code'    => (string) $row['cert_code'],
            'img_width'    => (int) $row['img_width'],
            'img_height'   => (int) $row['img_height'],
            'views_count'  => (int) $row['views_count'],
            'created_at'   => (int) $row['created_at'],
        ];
    }
    return $out;
}

function tkt_shield_get_showcase_by_slug(PDO $pdo, string $slug): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM shield_showcases WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}
