<?php
/**
 * TeknoResearch — Atomic Flat-File JSON Store & Runtime Directory Hardening (PHP 8.3-strict)
 */

declare(strict_types=1);

final class AtomicStore
{
    public static function ensureDataStructure(?string $baseDataDir = null): void
    {
        $dataDir = $baseDataDir ?? (TR_ROOT . '/data');
        $dirs = [
            $dataDir,
            $dataDir . '/store',
            $dataDir . '/store/papers',
            $dataDir . '/store/media',
            $dataDir . '/sessions',
            $dataDir . '/ratelimit',
        ];
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0750, true);
            }
        }
        $denyRules = "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";
        foreach ([$dataDir . '/.htaccess', $dataDir . '/sessions/.htaccess', $dataDir . '/store/.htaccess'] as $ht) {
            if (!is_file($ht)) {
                @file_put_contents($ht, $denyRules, LOCK_EX);
            }
        }
    }

    public static function readJson(string $filePath, mixed $default = []): mixed
    {
        if (!is_file($filePath)) {
            return $default;
        }
        $fp = @fopen($filePath, 'rb');
        if ($fp === false) {
            return $default;
        }
        try {
            @flock($fp, LOCK_SH);
            $raw = stream_get_contents($fp);
            @flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }
        if (!is_string($raw) || trim($raw) === '') {
            return $default;
        }
        $decoded = json_decode($raw, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $default;
    }

    public static function writeJson(string $filePath, mixed $data): bool
    {
        $dir = dirname($filePath);
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
            return false;
        }
        $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($encoded)) {
            return false;
        }
        $tmpPath = $dir . '/.' . basename($filePath) . '.' . bin2hex(random_bytes(6)) . '.tmp';
        $bytes = @file_put_contents($tmpPath, $encoded . "\n", LOCK_EX);
        if ($bytes === false) {
            @unlink($tmpPath);
            return false;
        }
        if (@rename($tmpPath, $filePath)) {
            return true;
        }
        @unlink($filePath);
        $renamed = @rename($tmpPath, $filePath);
        if (!$renamed) {
            @unlink($tmpPath);
        }
        return $renamed;
    }

    public static function deleteStorePaperDir(string $slug, ?string $baseDataDir = null): bool
    {
        $cleanSlug = tr_slugify($slug);
        if ($cleanSlug === '') {
            return false;
        }
        $storePapersRoot = ($baseDataDir ?? (TR_ROOT . '/data')) . '/store/papers';
        $target = $storePapersRoot . '/' . $cleanSlug;
        if (!is_dir($target)) {
            return true;
        }
        $realRoot = realpath($storePapersRoot);
        $realTarget = realpath($target);
        if ($realRoot === false || $realTarget === false || !str_starts_with($realTarget, $realRoot . DIRECTORY_SEPARATOR)) {
            return false;
        }
        $items = scandir($realTarget);
        if (is_array($items)) {
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $child = $realTarget . DIRECTORY_SEPARATOR . $item;
                if (is_file($child)) {
                    @unlink($child);
                }
            }
        }
        return @rmdir($realTarget);
    }
}
