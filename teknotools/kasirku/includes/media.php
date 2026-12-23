<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Secure Image Validation, GD Re-Encoding & Upload Manager
 * Eliminates arbitrary base64/URL/SVG/oversized image payloads in DB (AUD-09).
 */

const KASIRKU_MAX_IMAGE_BYTES = 2097152; // 2 MB raw decoded image limit
const KASIRKU_MAX_IMAGE_DIM = 4096;
const KASIRKU_NO_GD_MAX_BYTES = 524288; // 512 KB strict fallback when GD unavailable

const KASIRKU_ALLOWED_IMAGE_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

function kasirkuIsLocalUploadPath(string $value, ?string $storeId = null): bool
{
    $clean = trim($value);
    if ($clean === '' || strpos($clean, '..') !== false) {
        return false;
    }
    if ($storeId !== null && $storeId !== '') {
        $quotedStore = preg_quote($storeId, '#');
        return (bool) preg_match('#^uploads/' . $quotedStore . '/[a-zA-Z0-9_-]+\.(webp|jpg|jpeg|png)$#', $clean);
    }
    return (bool) preg_match('#^uploads/[a-zA-Z0-9_-]+/[a-zA-Z0-9_-]+\.(webp|jpg|jpeg|png)$#', $clean);
}

function kasirkuDeleteStoreImage(string $storeId, string $relPath): void
{
    if (!kasirkuIsLocalUploadPath($relPath, $storeId)) {
        return;
    }
    $fullPath = kasirkuRootDir() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function kasirkuProcessImageField(
    string $storeId,
    string $prefix,
    string $incoming,
    string $previousPath = '',
    int $maxDim = 560,
    int $jpegQuality = 82
): string {
    $raw = trim($incoming);

    // Explicit clear/remove photo
    if ($raw === '') {
        if ($previousPath !== '') {
            kasirkuDeleteStoreImage($storeId, $previousPath);
        }
        return '';
    }

    // Keep unchanged existing local upload path belonging to THIS store
    if (kasirkuIsLocalUploadPath($raw, $storeId)) {
        return $raw;
    }

    // Only accept strict JPEG/PNG/WebP base64 data URIs (reject SVG, http://, javascript:, etc.)
    if (!preg_match('#^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/=\s]+)$#i', $raw, $m)) {
        throw new KasirKuApiException(
            422,
            'Format gambar tidak valid. Gunakan file JPG, PNG, atau WebP.',
            'media.invalidImage'
        );
    }

    $b64 = preg_replace('/\s+/', '', $m[2]);
    $decoded = base64_decode((string) $b64, true);
    if ($decoded === false || $decoded === '') {
        throw new KasirKuApiException(
            422,
            'Data gambar tidak dapat dibaca.',
            'media.invalidImage'
        );
    }

    $byteLen = strlen($decoded);
    if ($byteLen > KASIRKU_MAX_IMAGE_BYTES) {
        throw new KasirKuApiException(
            413,
            'Ukuran foto terlalu besar (maksimal 2 MB).',
            'media.tooLarge'
        );
    }

    // Verify true magic-byte MIME type
    $detectedMime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $detected = finfo_buffer($finfo, $decoded);
            if (is_string($detected)) {
                $detectedMime = strtolower(trim($detected));
            }
            // finfo_close is deprecated in PHP 8.5 and unnecessary since PHP 8.1+ (finfo objects auto-close)
        }
    }

    $imgInfo = @getimagesizefromstring($decoded);
    if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1]) || empty($imgInfo['mime'])) {
        throw new KasirKuApiException(
            422,
            'File bukan gambar raster yang valid.',
            'media.invalidImage'
        );
    }

    $infoMime = strtolower(trim((string) $imgInfo['mime']));
    $finalMime = $detectedMime !== '' ? $detectedMime : $infoMime;
    if (!array_key_exists($finalMime, KASIRKU_ALLOWED_IMAGE_MIMES) || $finalMime !== $infoMime) {
        throw new KasirKuApiException(
            422,
            'Hanya gambar JPG, PNG, atau WebP asli yang diizinkan.',
            'media.invalidImage'
        );
    }

    $srcW = (int) $imgInfo[0];
    $srcH = (int) $imgInfo[1];
    if ($srcW <= 0 || $srcH <= 0 || $srcW > KASIRKU_MAX_IMAGE_DIM || $srcH > KASIRKU_MAX_IMAGE_DIM) {
        throw new KasirKuApiException(
            422,
            'Dimensi gambar melebihi batas maksimal 4096x4096 px.',
            'media.invalidImage'
        );
    }

    $safeStore = preg_replace('/[^a-zA-Z0-9_-]/', '', $storeId);
    $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix);
    $storeUploadDir = kasirkuUploadsDir() . DIRECTORY_SEPARATOR . $safeStore;
    if (!is_dir($storeUploadDir)) {
        @mkdir($storeUploadDir, 0750, true);
    }

    $outputBytes = '';
    $ext = KASIRKU_ALLOWED_IMAGE_MIMES[$finalMime];

    if (function_exists('imagecreatefromstring') && function_exists('imagecreatetruecolor')) {
        $srcImg = @imagecreatefromstring($decoded);
        if ($srcImg === false) {
            throw new KasirKuApiException(
                422,
                'Gagal mendekode file gambar.',
                'media.invalidImage'
            );
        }

        $dstW = $srcW;
        $dstH = $srcH;
        if ($dstW > $maxDim || $dstH > $maxDim) {
            if ($dstW >= $dstH) {
                $dstH = max(1, (int) round(($srcH * $maxDim) / $srcW));
                $dstW = $maxDim;
            } else {
                $dstW = max(1, (int) round(($srcW * $maxDim) / $srcH));
                $dstH = $maxDim;
            }
        }

        $canvas = imagecreatetruecolor($dstW, $dstH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $white);
        imagecopyresampled($canvas, $srcImg, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

        ob_start();
        if (function_exists('imagewebp')) {
            $ok = imagewebp($canvas, null, max(60, min(95, $jpegQuality)));
            $ext = 'webp';
        } else {
            $ok = imagejpeg($canvas, null, max(60, min(95, $jpegQuality)));
            $ext = 'jpg';
        }
        $outputBytes = (string) ob_get_clean();

        // ImGdImage auto-frees on unset/end of scope in PHP 8.0+
        unset($canvas, $srcImg);

        if (!$ok || $outputBytes === '') {
            throw new KasirKuApiException(500, 'Gagal menyimpan gambar terkompresi.', 'err.serverDb');
        }
    } else {
        // Strict fallback without GD: smaller limit & magic-byte verified raw file
        if ($byteLen > KASIRKU_NO_GD_MAX_BYTES) {
            throw new KasirKuApiException(
                413,
                'Ukuran gambar maksimal 512 KB (ekstensi GD tidak aktif).',
                'media.tooLarge'
            );
        }
        $outputBytes = $decoded;
    }

    $filename = $safePrefix . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $targetPath = $storeUploadDir . DIRECTORY_SEPARATOR . $filename;
    $written = @file_put_contents($targetPath, $outputBytes, LOCK_EX);
    if ($written === false) {
        throw new KasirKuApiException(500, 'Gagal menulis berkas gambar ke server.', 'err.serverDb');
    }
    @chmod($targetPath, 0644);

    if ($previousPath !== '' && $previousPath !== ('uploads/' . $safeStore . '/' . $filename)) {
        kasirkuDeleteStoreImage($storeId, $previousPath);
    }

    return 'uploads/' . $safeStore . '/' . $filename;
}
