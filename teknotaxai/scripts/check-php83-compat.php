<?php
/**
 * TeknoTaxAI — PHP 8.3-Strict Compatibility Scanner (CLI)
 *
 * Memastikan tidak ada fitur/fungsi khusus PHP 8.4/8.5 (karena CLI lokal memakai PHP 8.5.5
 * sementara server production CloudLinux cPanel memakai ea-php83 / PHP 8.3.37).
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

$forbiddenFuncs = [
    'array_find',
    'array_find_key',
    'array_any',
    'array_all',
    'mb_ucfirst',
    'mb_lcfirst',
    'mb_trim',
    'mb_ltrim',
    'mb_rtrim',
    'bcdivmod',
    'bcfloor',
    'bcceil',
    'bcround',
    'fpow',
    'get_error_handler',
    'get_exception_handler',
    'http_get_last_response_headers',
    'http_clear_last_response_headers',
];

$checkedFiles = 0;
$violations = [];

foreach ($it as $file) {
    /** @var SplFileInfo $file */
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    $path = str_replace('\\', '/', $file->getPathname());
    if (
        str_contains($path, '/node_modules/')
        || str_contains($path, '/vendor/')
        || $path === str_replace('\\', '/', __FILE__)
    ) {
        continue;
    }

    $checkedFiles++;
    $code = (string) file_get_contents($file->getPathname());
    $tokens = token_get_all($code);

    for ($i = 0; $i < count($tokens); $i++) {
        $tok = $tokens[$i];
        if (!is_array($tok)) {
            continue;
        }
        $id = $tok[0];
        $text = $tok[1];
        $line = $tok[2];

        if ($id === T_STRING && in_array(strtolower($text), $forbiddenFuncs, true)) {
            $nextIdx = $i + 1;
            while ($nextIdx < count($tokens) && is_array($tokens[$nextIdx]) && $tokens[$nextIdx][0] === T_WHITESPACE) {
                $nextIdx++;
            }
            if ($nextIdx < count($tokens) && $tokens[$nextIdx] === '(') {
                $violations[] = "{$path}:{$line} uses PHP 8.4+ function {$text}()";
            }
        }

        if (defined('T_PIPE') && $id === T_PIPE) {
            $violations[] = "{$path}:{$line} uses PHP 8.5 pipe operator |>";
        }

        if (defined('T_PUBLIC_SET') && in_array($id, [T_PUBLIC_SET, T_PROTECTED_SET, T_PRIVATE_SET], true)) {
            $violations[] = "{$path}:{$line} uses PHP 8.4 asymmetric visibility";
        }
    }

    if (preg_match('/#\[\s*\\\\?Deprecated\b/i', $code) === 1) {
        $violations[] = "{$path} uses PHP 8.4 #[Deprecated] attribute";
    }
}

echo "Checked {$checkedFiles} PHP files for strict PHP 8.3 compatibility." . PHP_EOL;
if (count($violations) > 0) {
    foreach ($violations as $v) {
        fwrite(STDERR, "[FAIL] {$v}" . PHP_EOL);
    }
    exit(1);
}

echo '[PASS] Zero PHP 8.4/8.5 incompatibilities detected.' . PHP_EOL;
