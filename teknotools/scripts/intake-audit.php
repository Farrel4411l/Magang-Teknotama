<?php
/**
 * TeknoTools — Automated External GitHub Repo Intake Auditor (CLI, PHP 8.3-strict)
 *
 * Memindai repositori GitHub hasil clone sementara sebelum diintegrasikan ke /teknotools/:
 * - Mendeteksi runtime terlarang di shared hosting (Node/Express/Next SSR/Python/Docker)
 * - Mendeteksi CDN eksternal, API key hardcoded, fungsi berbahaya/XSS (innerHTML, eval)
 * - Mendeteksi sintaks PHP 8.4/8.5 serta karakter emoji di UI
 *
 * Penggunaan: php scripts/intake-audit.php <path-to-cloned-repo>
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$targetDir = $argv[1] ?? '';
if ($targetDir === '' || !is_dir($targetDir)) {
    fwrite(STDERR, "Usage: php scripts/intake-audit.php <path-to-cloned-repo>\n");
    exit(2);
}

$rootPath = realpath($targetDir);
if ($rootPath === false) {
    fwrite(STDERR, "Invalid directory path.\n");
    exit(2);
}

$findings = [
    'critical' => [],
    'high'     => [],
    'medium'   => [],
    'info'     => [],
];

$totalFiles = 0;
$totalBytes = 0;
$phpCount   = 0;
$jsCount    = 0;

$forbiddenServerFiles = [
    'dockerfile',
    'docker-compose.yml',
    'docker-compose.yaml',
    'requirements.txt',
    'pyproject.toml',
    'pipfile',
    'server.js',
    'app.py',
    'main.py',
    'manage.py',
    'go.mod',
    'cargo.toml',
];

$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($rootPath, FilesystemIterator::SKIP_DOTS)
);

foreach ($it as $file) {
    /** @var SplFileInfo $file */
    if (!$file->isFile()) {
        continue;
    }
    $fullPath = $file->getPathname();
    $relPath = ltrim(str_replace('\\', '/', substr($fullPath, strlen($rootPath))), '/');

    if (str_starts_with($relPath, '.git/') || str_contains($relPath, 'node_modules/') || str_contains($relPath, '.next/')) {
        continue;
    }

    $totalFiles++;
    $totalBytes += $file->getSize();
    $lowerRel = strtolower($relPath);
    $baseName = strtolower($file->getBasename());
    $ext = strtolower($file->getExtension());

    // 1. Cek file runtime/secret mencurigakan
    if (in_array($baseName, $forbiddenServerFiles, true)) {
        $findings['critical'][] = "Server/container file detected ({$relPath}) — not runnable on cPanel shared hosting.";
    }
    if ($baseName === '.env' || str_starts_with($baseName, '.env.')) {
        $findings['critical'][] = "Environment file detected ({$relPath}) — check for secrets & never commit.";
    }
    if (preg_match('#(?:pages|app)/api/#', $lowerRel) === 1) {
        $findings['critical'][] = "Next.js server API route detected ({$relPath}) — requires Node runtime; rewrite to client-side or PHP 8.3.";
    }

    // 2. Cek package.json
    if ($baseName === 'package.json') {
        $rawPkg = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($fullPath));
        $pkg = json_decode((string) $rawPkg, true);
        if (!is_array($pkg)) {
            $findings['medium'][] = "Malformed JSON in {$relPath} — could not audit dependencies.";
        } else {
            $deps = array_merge($pkg['dependencies'] ?? [], $pkg['devDependencies'] ?? []);
            $serverDeps = ['express', 'fastify', 'koa', 'nestjs', '@nestjs/core', 'socket.io', 'ws', 'mongoose', 'prisma', 'pg', 'mysql2', 'sqlite3'];
            foreach ($serverDeps as $sd) {
                if (isset($deps[$sd])) {
                    $findings['critical'][] = "Backend/Node dependency '{$sd}' in {$relPath} — cannot run on cPanel.";
                }
            }
            $scripts = $pkg['scripts'] ?? [];
            if (isset($scripts['start']) && str_contains((string) $scripts['start'], 'next start')) {
                $findings['high'][] = "Next.js 'next start' script in {$relPath} — ensure pure static export or port to Vanilla JS.";
            }
            $findings['info'][] = "Framework package.json found ({$relPath}); build/bundle locally or port logic to Vanilla JS.";
        }
    }

    if (!in_array($ext, ['php', 'js', 'mjs', 'cjs', 'ts', 'tsx', 'jsx', 'html', 'htm', 'css'], true)) {
        continue;
    }

    $content = (string) file_get_contents($fullPath);

    // 3. Cek PHP files
    if ($ext === 'php') {
        $phpCount++;
        if (preg_match('/\b(array_find|array_find_key|array_any|array_all|mb_ucfirst|mb_lcfirst|mb_trim|bcdivmod)\s*\(/', $content, $m) === 1) {
            $findings['critical'][] = "PHP 8.4+ function '{$m[1]}' in {$relPath} — incompatible with server ea-php83.";
        }
        if (preg_match('/\b(eval|shell_exec|exec|system|passthru|proc_open|popen)\s*\(/i', $content, $m) === 1) {
            $findings['critical'][] = "Dangerous PHP execution call '{$m[1]}' in {$relPath}.";
        }
    }

    // 4. Cek JS/HTML/TS security & CDN & policies
    if (in_array($ext, ['js', 'mjs', 'ts', 'tsx', 'jsx', 'html', 'htm'], true)) {
        if ($ext === 'js' || $ext === 'mjs') {
            $jsCount++;
        }
        if (preg_match('/(https?:\/\/(?:cdn\.tailwindcss\.com|unpkg\.com|cdn\.jsdelivr\.net|cdnjs\.cloudflare\.com)[^\s"\'<>]+)/i', $content, $m) === 1) {
            $findings['high'][] = "External runtime CDN detected in {$relPath}: {$m[1]} — self-host in assets/vendor/ instead.";
        }
        if (preg_match('/\.(?:innerHTML|outerHTML)\s*=|document\.write\s*\(|\beval\s*\(|new\s+Function\s*\(|dangerouslySetInnerHTML/', $content, $m) === 1) {
            $findings['high'][] = "Potential XSS / dynamic eval pattern '{$m[0]}' in {$relPath} — audit & replace with textContent.";
        }
        if (preg_match('/(?:AIza[0-9A-Za-z\-_]{25,}|sk-[A-Za-z0-9]{20,}|gsk_[A-Za-z0-9]{20,}|ghp_[A-Za-z0-9]{20,}|-----BEGIN (?:RSA|EC|OPENSSH) PRIVATE KEY-----)/', $content) === 1) {
            $findings['critical'][] = "Possible hardcoded API key or private key in {$relPath}!";
        }
        if (preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $content) === 1) {
            $findings['medium'][] = "Emoji characters detected in {$relPath} — replace with SVG icons from tkt_icon().";
        }
    }
}

echo "=== TEKNOTOOLS GITHUB INTAKE AUDIT ===\n";
echo "Target Repo : {$rootPath}\n";
echo "Scanned     : {$totalFiles} files (" . number_format($totalBytes) . " B), PHP={$phpCount}, JS={$jsCount}\n\n";

foreach (['critical', 'high', 'medium', 'info'] as $sev) {
    $list = $findings[$sev];
    echo strtoupper($sev) . ' (' . count($list) . ")\n";
    foreach ($list as $msg) {
        echo "  - {$msg}\n";
    }
    if (count($list) === 0) {
        echo "  - None\n";
    }
    echo "\n";
}

if (count($findings['critical']) > 0) {
    echo "RESULT: BLOCKED (Resolve CRITICAL compatibility/security findings before integration)\n";
    exit(1);
}

if (count($findings['high']) > 0) {
    echo "RESULT: NEEDS_PORTING (Address HIGH CDN/XSS items during adaptation to TeknoTools contract)\n";
    exit(0);
}

echo "RESULT: CLEAN_CANDIDATE (Proceed to Phase 3 adaptation & full QA gates)\n";
exit(0);
