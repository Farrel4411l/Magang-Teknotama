<?php
/**
 * TeknoResearch — Safe PDF Streaming (HTTP 206 Range) & Media Responder (PHP 8.3-strict)
 */

declare(strict_types=1);

final class MediaResponder
{
    /**
     * @param array<string, mixed> $paper
     */
    public static function streamPdf(array $paper, bool $forceDownload = false): void
    {
        $pdfPath = (string) ($paper['_pdf_path'] ?? '');
        $slug = (string) ($paper['slug'] ?? 'publication');

        if ($pdfPath === '' || !SchemaValidator::isValidPdfFile($pdfPath)) {
            http_response_code(404);
            header('X-Robots-Tag: noindex, nofollow');
            echo 'PDF not found';
            return;
        }

        $size = (int) filesize($pdfPath);
        $mtime = (int) filemtime($pdfPath);
        $etag = '"' . md5($pdfPath . ':' . $size . ':' . $mtime) . '"';

        header('Content-Type: application/pdf');
        header('X-Content-Type-Options: nosniff');
        header('Accept-Ranges: bytes');
        header('Cache-Control: public, max-age=86400');
        header('ETag: ' . $etag);
        $disposition = $forceDownload ? 'attachment' : 'inline';
        header('Content-Disposition: ' . $disposition . '; filename="' . $slug . '.pdf"');

        $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
        if ($ifNoneMatch !== '' && $ifNoneMatch === $etag) {
            http_response_code(304);
            return;
        }

        $start = 0;
        $end = $size - 1;
        $isPartial = false;

        $rangeHeader = (string) ($_SERVER['HTTP_RANGE'] ?? '');
        if ($rangeHeader !== '' && preg_match('/^bytes=(\d*)-(\d*)$/', trim($rangeHeader), $m) === 1) {
            $reqStart = $m[1] !== '' ? (int) $m[1] : null;
            $reqEnd = $m[2] !== '' ? (int) $m[2] : null;

            if ($reqStart === null && $reqEnd !== null) {
                $suffixLen = min($reqEnd, $size);
                $start = max(0, $size - $suffixLen);
                $end = $size - 1;
            } elseif ($reqStart !== null) {
                $start = $reqStart;
                $end = $reqEnd !== null ? min($reqEnd, $size - 1) : ($size - 1);
            }

            if ($start > $end || $start >= $size || $start < 0) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                return;
            }
            $isPartial = true;
        }

        $length = ($end - $start) + 1;
        if ($isPartial) {
            http_response_code(206);
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
        } else {
            http_response_code(200);
        }
        header('Content-Length: ' . $length);

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'HEAD') {
            return;
        }

        $fp = @fopen($pdfPath, 'rb');
        if ($fp === false) {
            http_response_code(500);
            return;
        }
        if ($start > 0) {
            fseek($fp, $start);
        }
        $remaining = $length;
        while ($remaining > 0 && !feof($fp)) {
            $chunkSize = min(8192, $remaining);
            $chunk = fread($fp, $chunkSize);
            if ($chunk === false || $chunk === '') {
                break;
            }
            echo $chunk;
            $remaining -= strlen($chunk);
            if (function_exists('flush')) {
                flush();
            }
        }
        fclose($fp);
    }

    public static function serveStoreMedia(string $filename, ?string $dataDir = null): void
    {
        if (preg_match('/^[a-z0-9][a-z0-9\-]{1,90}\.(webp|png|jpg|jpeg)$/', $filename, $m) !== 1) {
            http_response_code(404);
            header('X-Robots-Tag: noindex, nofollow');
            return;
        }
        $mediaDir = ($dataDir ?? (TR_ROOT . '/data')) . '/store/media';
        $path = $mediaDir . '/' . $filename;
        $realDir = realpath($mediaDir);
        $realFile = realpath($path);
        if ($realDir === false || $realFile === false || !str_starts_with($realFile, $realDir . DIRECTORY_SEPARATOR) || !is_file($realFile)) {
            http_response_code(404);
            header('X-Robots-Tag: noindex, nofollow');
            return;
        }

        $mimeMap = [
            'webp' => 'image/webp',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
        ];
        header('Content-Type: ' . ($mimeMap[$m[1]] ?? 'application/octet-stream'));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=2592000');
        header('Content-Length: ' . (string) filesize($realFile));
        readfile($realFile);
    }
}
