<?php
/**
 * TeknoTools — Anti-Scraper Protected Artwork & Photo Showcase Viewer (/teknotools/p/<slug>/)
 *
 * - Strictly X-Robots-Tag: noindex, nofollow, noarchive, noai, noimageai
 * - Strictly ZERO AdSense scripts
 * - Never serves an unscrambled image file; reassembles 6x6 scrambled puzzle onto protected <canvas>
 * - PHP 8.3-strict
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/storage.php';
require_once __DIR__ . '/includes/csrf_token.php';
require_once __DIR__ . '/includes/ai_shield_db.php';

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow, noarchive, noai, noimageai');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Content-Type-Options: nosniff');
}

$rawSlug = (string) ($_GET['slug'] ?? '');
$slugCheck = tkt_shield_sanitize_slug($rawSlug);
$showcase = null;

if ($slugCheck['ok']) {
    try {
        $shieldPdo = tkt_shield_pdo();
        $showcase = tkt_shield_get_showcase_by_slug($shieldPdo, $slugCheck['slug']);
        if ($showcase !== null) {
            $shieldPdo->prepare('UPDATE shield_showcases SET views_count = views_count + 1 WHERE id = ?')->execute([(int) $showcase['id']]);
        }
    } catch (Throwable $e) {
        $showcase = null;
    }
}

if ($showcase === null) {
    http_response_code(404);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive, noai, noimageai">
    <title>Pameran Karya Tidak Ditemukan — TeknoShield</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:#090d16;color:#f8fafc;text-align:center}.card{max-width:440px;width:100%;background:#131b2e;border:1px solid #1e293b;border-radius:24px;padding:36px 28px}h1{margin:0 0 10px;font-size:22px}p{margin:0 0 22px;font-size:14px;line-height:1.6;color:#94a3b8}a{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 22px;border-radius:12px;background:#dc2626;color:#fff;text-decoration:none;font-size:14px;font-weight:700}
    </style>
</head>
<body>
    <main class="card">
        <h1>Pameran Tidak Ditemukan</h1>
        <p>Tautan pameran terproteksi ini belum diterbitkan, salah ketik, atau telah dihapus oleh pemilik karya.</p>
        <a href="/teknotools/id/pelindung-karya-foto-ai/">Buka TeknoShield Anti-AI</a>
    </main>
</body>
</html>
    <?php
    exit;
}

$slug = (string) $showcase['slug'];
$title = (string) $showcase['work_title'];
$creator = (string) $showcase['creator_name'];
$desc = (string) ($showcase['description'] ?? '');
$certCode = (string) ($showcase['cert_code'] ?? '');
$wmToken = (string) ($showcase['wm_token'] ?? '');
$imgW = max(96, (int) $showcase['img_width']);
$imgH = max(96, (int) $showcase['img_height']);
$hideBrand = ((int) ($showcase['hide_branding'] ?? 0)) === 1;
$ticket = tkt_shield_issue_view_ticket($slug);
$verifyUrl = '/teknotools/id/pelindung-karya-foto-ai/' . ($certCode !== '' ? ('?cert=' . rawurlencode($certCode)) : '');

$initPayload = [
    'slug'    => $slug,
    'api_url' => TKT_BASE_PATH . '/api/ai-shield.php',
    'ticket'  => $ticket,
    'width'   => $imgW,
    'height'  => $imgH,
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive, noai, noimageai">
    <meta name="googlebot" content="noindex, nofollow">
    <title><?php echo tkt_e($title . ' — ' . $creator . ' | TeknoShield Protected View'); ?></title>
    <meta name="description" content="<?php echo tkt_e('Karya/foto terproteksi milik ' . $creator . '. Dilarang keras menyalin atau menggunakan untuk pelatihan AI (AI Training Prohibited).'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}
        html,body{margin:0;padding:0;background:#090d16;color:#f1f5f9;font-family:'Plus Jakarta Sans',system-ui,sans-serif;overflow-x:clip}
        .wrap{max-width:980px;margin:0 auto;padding:24px 16px 56px}
        .top{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:20px}
        .badge{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;background:rgba(220,38,38,.14);border:1px solid rgba(248,113,113,.35);color:#fca5a5;font-size:12px;font-weight:700}
        .stage{position:relative;background:#131b2e;border:1px solid #1e293b;border-radius:22px;padding:16px;display:flex;align-items:center;justify-content:center;min-height:280px;user-select:none;-webkit-user-select:none;box-shadow:0 24px 60px rgba(0,0,0,.4)}
        canvas{max-width:100%;max-height:76vh;width:auto;height:auto;border-radius:12px;display:block;pointer-events:none}
        .guard{position:absolute;inset:0;z-index:5;cursor:default}
        .status{font-size:13px;color:#94a3b8;text-align:center}
        .meta{margin-top:20px;background:#131b2e;border:1px solid #1e293b;border-radius:20px;padding:20px;display:grid;gap:12px}
        h1{margin:0;font-size:clamp(20px,4vw,28px);font-weight:800;line-height:1.25}
        .by{margin:0;font-size:14px;color:#cbd5e1}
        .desc{margin:0;font-size:13px;color:#94a3b8;line-height:1.6}
        .chips{display:flex;flex-wrap:wrap;gap:8px;padding-top:4px}
        .chip{font-size:11px;font-weight:700;padding:5px 11px;border-radius:10px;background:#0f172a;border:1px solid #334155;color:#cbd5e1;font-family:ui-monospace,Menlo,monospace}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;padding:8px 16px;border-radius:12px;background:#dc2626;color:#fff;font-size:12px;font-weight:700;text-decoration:none}
        .foot{margin-top:26px;text-align:center;font-size:12px;color:#64748b}
        .foot a{color:#f87171;text-decoration:none;font-weight:700}
    </style>
</head>
<body>
    <div class="wrap">
        <header class="top">
            <span class="badge">
                <?php echo tkt_icon('shield-check', 'w-4 h-4'); ?>
                <span>TeknoShield Protected Canvas • AI Training Prohibited</span>
            </span>
            <?php if ($certCode !== ''): ?>
            <a href="<?php echo tkt_e($verifyUrl); ?>" class="btn">Verifikasi Sertifikat Hak Cipta</a>
            <?php endif; ?>
        </header>

        <section class="stage" id="shd-stage" aria-label="<?php echo tkt_e($title); ?>">
            <p id="shd-loading" class="status">Menyusun keping terenkripsi di kanvas terproteksi...</p>
            <canvas id="shd-canvas" width="<?php echo (int) $imgW; ?>" height="<?php echo (int) $imgH; ?>" style="display:none"></canvas>
            <div class="guard" id="shd-guard" aria-hidden="true"></div>
        </section>

        <section class="meta">
            <h1><?php echo tkt_e($title); ?></h1>
            <p class="by">Hak Cipta &copy; <strong><?php echo tkt_e($creator); ?></strong> • Seluruh Hak Dilindungi</p>
            <?php if ($desc !== ''): ?>
            <p class="desc"><?php echo tkt_e($desc); ?></p>
            <?php endif; ?>
            <div class="chips">
                <span class="chip">cawg.ai_generative_training = notAllowed</span>
                <span class="chip">6x6 Scrambled Tile Delivery</span>
                <?php if ($wmToken !== ''): ?>
                <span class="chip">DCT Watermark ID: <?php echo tkt_e($wmToken); ?></span>
                <?php endif; ?>
                <?php if ($certCode !== ''): ?>
                <span class="chip">Cert: <?php echo tkt_e($certCode); ?></span>
                <?php endif; ?>
            </div>
        </section>

        <?php if (!$hideBrand): ?>
        <footer class="foot">
            Dilindungi dengan <a href="/teknotools/id/pelindung-karya-foto-ai/">TeknoShield — Pelindung Karya Seni &amp; Foto Pribadi dari AI</a>
        </footer>
        <?php endif; ?>
    </div>

    <script id="shd-view-init" type="application/json"><?php echo tkt_json_encode_safe($initPayload); ?></script>
    <script src="<?php echo tkt_e(tkt_asset('assets/js/protect-view.js')); ?>" defer></script>
</body>
</html>
