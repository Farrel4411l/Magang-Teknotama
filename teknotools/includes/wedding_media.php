<?php
/**
 * TeknoTools — Wedding Invitation GD Image Sanitizer & Upload Manager (PHP 8.3-strict)
 *
 * - Menerima JPEG/PNG/WebP base64 maks 2.5 MB
 * - Validasi finfo MIME + getimagesizefromstring() maks 4096x4096
 * - Re-encode penuh via GD ke WebP (fallback JPEG) di teknotools/uploads/weddings/<slug>/
 */

declare(strict_types=1);

function tkt_wed_uploads_base(?string $overrideDir = null): string
{
    $base = $overrideDir ?? (TKT_TOOLS_ROOT . '/uploads');
    if (!is_dir($base)) {
        @mkdir($base, 0755, true);
    }

    $htFile = $base . '/.htaccess';
    if (is_dir($base) && !is_file($htFile)) {
        $htContent = "Options -Indexes\n"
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
            . "</IfModule>\n";
        @file_put_contents($htFile, $htContent, LOCK_EX);
    }

    $idxFile = $base . '/index.php';
    if (is_dir($base) && !is_file($idxFile)) {
        @file_put_contents($idxFile, "<?php\ndeclare(strict_types=1);\nhttp_response_code(403);\nexit('Forbidden');\n", LOCK_EX);
    }

    $wedRoot = $base . '/weddings';
    if (!is_dir($wedRoot)) {
        @mkdir($wedRoot, 0755, true);
    }
    $wedIdx = $wedRoot . '/index.php';
    if (is_dir($wedRoot) && !is_file($wedIdx)) {
        @file_put_contents($wedIdx, "<?php\ndeclare(strict_types=1);\nhttp_response_code(403);\nexit('Forbidden');\n", LOCK_EX);
    }

    return $wedRoot;
}

function tkt_wed_store_base64_image(
    string $dataUri,
    string $slug,
    string $slot = 'gallery',
    ?string $overrideUploadsDir = null
): array {
    if (!extension_loaded('gd')) {
        return ['ok' => false, 'status_code' => 500, 'error' => 'Ekstensi GD server tidak tersedia.'];
    }
    if (preg_match('/^[a-z0-9][a-z0-9-]{2,48}$/', $slug) !== 1) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Slug folder tidak valid.'];
    }

    $allowedSlots = ['cover', 'groom', 'bride', 'gallery', 'camera'];
    $cleanSlot = in_array($slot, $allowedSlots, true) ? $slot : 'gallery';

    $rawB64 = trim($dataUri);
    if (preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $rawB64, $m) === 1) {
        $rawB64 = substr($rawB64, strlen($m[0]));
    }
    $rawB64 = str_replace(["\r", "\n", ' '], '', $rawB64);
    if ($rawB64 === '') {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Data gambar kosong.'];
    }

    $maxBytes = 2621440; // 2.5 MB decoded
    $estimated = (int) floor((strlen($rawB64) * 3) / 4);
    if ($estimated > ($maxBytes + 65536)) {
        return ['ok' => false, 'status_code' => 413, 'error' => 'Ukuran foto melebihi batas 2.5 MB.'];
    }

    $bin = base64_decode($rawB64, true);
    if ($bin === false || strlen($bin) === 0) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Format base64 gambar tidak valid.'];
    }
    if (strlen($bin) > $maxBytes) {
        return ['ok' => false, 'status_code' => 413, 'error' => 'Ukuran foto melebihi batas 2.5 MB.'];
    }

    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->buffer($bin);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return ['ok' => false, 'status_code' => 422, 'error' => 'Tipe file wajib JPG, PNG, atau WebP asli.'];
        }
    }

    $imgInfo = @getimagesizefromstring($bin);
    if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'File tidak terbaca sebagai gambar valid.'];
    }
    $srcW = (int) $imgInfo[0];
    $srcH = (int) $imgInfo[1];
    $imgType = (int) ($imgInfo[2] ?? 0);
    if (!in_array($imgType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Hanya mendukung JPG, PNG, dan WebP.'];
    }
    if ($srcW < 1 || $srcH < 1 || $srcW > 4096 || $srcH > 4096) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Dimensi gambar tidak diizinkan (maks 4096x4096 px).'];
    }

    $srcImg = @imagecreatefromstring($bin);
    if (!$srcImg) {
        return ['ok' => false, 'status_code' => 422, 'error' => 'Gagal memproses gambar melalui GD.'];
    }

    $maxDim = ($cleanSlot === 'groom' || $cleanSlot === 'bride') ? 800 : ($cleanSlot === 'camera' ? 1080 : 1280);
    $scale = min(1.0, $maxDim / max($srcW, $srcH));
    $dstW = max(1, (int) round($srcW * $scale));
    $dstH = max(1, (int) round($srcH * $scale));

    $dstImg = imagecreatetruecolor($dstW, $dstH);
    if (!$dstImg) {
        imagedestroy($srcImg);
        return ['ok' => false, 'status_code' => 500, 'error' => 'Gagal mengalokasikan kanvas gambar.'];
    }

    // Isi latar putih lembut bila gambar PNG transparan agar JPEG fallback tetap rapi
    $bgFill = imagecolorallocate($dstImg, 255, 255, 255);
    if ($bgFill !== false) {
        imagefilledrectangle($dstImg, 0, 0, $dstW, $dstH, $bgFill);
    }
    imagealphablending($dstImg, true);
    imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
    imagedestroy($srcImg);

    $wedRoot = tkt_wed_uploads_base($overrideUploadsDir);
    $targetDir = $wedRoot . '/' . $slug;
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }
    $dirIdx = $targetDir . '/index.php';
    if (is_dir($targetDir) && !is_file($dirIdx)) {
        @file_put_contents($dirIdx, "<?php\ndeclare(strict_types=1);\nhttp_response_code(403);\nexit('Forbidden');\n", LOCK_EX);
    }

    $useWebp = function_exists('imagewebp');
    $ext = $useWebp ? 'webp' : 'jpg';
    $filename = $cleanSlot . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $outPath = $targetDir . '/' . $filename;

    $saved = $useWebp ? @imagewebp($dstImg, $outPath, 82) : @imagejpeg($dstImg, $outPath, 84);
    imagedestroy($dstImg);

    if (!$saved || !is_file($outPath)) {
        return ['ok' => false, 'status_code' => 500, 'error' => 'Gagal menyimpan gambar hasil optimasi.'];
    }
    @chmod($outPath, 0644);

    return [
        'ok'          => true,
        'status_code' => 201,
        'filename'    => $filename,
        'url'         => TKT_BASE_PATH . '/uploads/weddings/' . $slug . '/' . $filename,
        'width'       => $dstW,
        'height'      => $dstH,
        'bytes'       => (int) filesize($outPath),
    ];
}

function tkt_wed_delete_upload_file(string $publicUrl, string $slug, ?string $overrideUploadsDir = null): void
{
    $prefix = TKT_BASE_PATH . '/uploads/weddings/' . $slug . '/';
    if (!str_starts_with($publicUrl, $prefix)) {
        return;
    }
    $file = substr($publicUrl, strlen($prefix));
    if (preg_match('/^[a-z0-9][a-z0-9_\-]{3,80}\.(?:webp|jpg|jpeg|png)$/', $file) !== 1) {
        return;
    }
    $wedRoot = realpath(tkt_wed_uploads_base($overrideUploadsDir));
    if ($wedRoot === false) {
        return;
    }
    $candidate = realpath($wedRoot . '/' . $slug . '/' . $file);
    if ($candidate !== false && str_starts_with($candidate, $wedRoot . DIRECTORY_SEPARATOR) && is_file($candidate)) {
        @unlink($candidate);
    }
}

function tkt_wed_delete_slug_dir(string $slug, ?string $overrideUploadsDir = null): void
{
    if (preg_match('/^[a-z0-9][a-z0-9-]{2,48}$/', $slug) !== 1) {
        return;
    }
    $wedRoot = realpath(tkt_wed_uploads_base($overrideUploadsDir));
    if ($wedRoot === false) {
        return;
    }
    $dir = realpath($wedRoot . '/' . $slug);
    if ($dir === false || !str_starts_with($dir, $wedRoot . DIRECTORY_SEPARATOR) || !is_dir($dir)) {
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
