<?php
/**
 * TeknoTools — Shareable Live Digital Wedding Invitation Viewer (/teknotools/u/<slug>/)
 *
 * - Strictly noindex, nofollow + Cache-Control: no-store
 * - Strictly ZERO AdSense scripts on personal wedding invitations
 * - Dynamic Open Graph tags + ?to=<Guest Name> personalization
 * - PHP 8.3-strict
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/storage.php';
require_once __DIR__ . '/includes/csrf_token.php';
require_once __DIR__ . '/includes/wedding_db.php';

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Content-Type-Options: nosniff');
}

$rawSlug = (string) ($_GET['slug'] ?? '');
$slugCheck = tkt_wed_sanitize_slug($rawSlug);
$inv = null;
$rsvps = [];
$rsvpSummary = ['attending' => 0, 'attending_pax' => 0, 'maybe' => 0, 'declining' => 0, 'total' => 0];
$cameraPhotos = [];
$cameraCap = 10;

if ($slugCheck['ok']) {
    try {
        $wedPdo = tkt_wed_pdo();
        $inv = tkt_wed_get_by_slug($wedPdo, $slugCheck['slug'], false);
        if ($inv !== null && $inv['status'] === 'published') {
            tkt_wed_increment_view($wedPdo, (int) $inv['id']);
            $rsvps = tkt_wed_list_rsvps($wedPdo, (int) $inv['id'], 100);
            $rsvpSummary = tkt_wed_rsvp_summary($wedPdo, (int) $inv['id']);
            $cameraPhotos = tkt_wed_list_camera_photos($wedPdo, (int) $inv['id'], 60);
            $cameraCap = !empty($inv['payload']['hide_branding']) ? 40 : 10;
        } else {
            $inv = null;
        }
    } catch (Throwable $e) {
        $inv = null;
    }
}

if ($inv === null) {
    http_response_code(404);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Undangan Tidak Ditemukan — TeknoTools</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:#f8f1e5;color:#331e12;text-align:center}.card{max-width:440px;width:100%;background:#fffaf1;border:1px solid #e3d0b2;border-radius:24px;padding:36px 28px;box-shadow:0 20px 50px rgba(51,30,18,.08)}h1{margin:0 0 10px;font-size:24px}p{margin:0 0 24px;font-size:14px;line-height:1.6;color:#6b4d38}a{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 22px;border-radius:999px;background:#8c5823;color:#fff;text-decoration:none;font-size:14px;font-weight:700}
    </style>
</head>
<body>
    <main class="card">
        <h1>Undangan Tidak Ditemukan</h1>
        <p>Tautan undangan pernikahan ini mungkin belum diterbitkan, salah ketik, atau sudah dihapus oleh pemiliknya.</p>
        <a href="/teknotools/id/undangan-pernikahan-digital/">Buat Undangan Digital Gratis</a>
    </main>
</body>
</html>
    <?php
    exit;
}

$p = is_array($inv['payload']) ? $inv['payload'] : [];
$themes = tkt_wed_themes();
$themeId = (string) ($p['theme_id'] ?? 'javanese-royal');
$theme = $themes[$themeId] ?? $themes['javanese-royal'];

$bgColor = (string) ($p['bg_color'] ?? $theme['bg']);
$surfaceColor = (string) ($p['surface_color'] ?? $theme['surface']);
$textColor = (string) ($p['text_color'] ?? $theme['text']);
$accentColor = (string) ($p['accent_color'] ?? $theme['accent']);
$accent2Color = (string) ($p['accent_2_color'] ?? $theme['accent_2']);
$mutedColor = $theme['muted'];
$borderColor = $theme['border'];
$isDarkTheme = !empty($theme['is_dark']);

$fontPair = (string) ($p['font_pair'] ?? $theme['font_pair']);
$headingFont = $fontPair === 'modern-sans'
    ? "'Plus Jakarta Sans', system-ui, sans-serif"
    : ($fontPair === 'romantic-serif'
        ? "'Playfair Display', Georgia, serif"
        : "'Cormorant Garamond', Georgia, serif");

$guestTo = tkt_wed_clean_text($_GET['to'] ?? '', 80);
$groomNick = (string) (($p['groom']['nickname'] ?? '') !== '' ? $p['groom']['nickname'] : $inv['groom_name']);
$brideNick = (string) (($p['bride']['nickname'] ?? '') !== '' ? $p['bride']['nickname'] : $inv['bride_name']);
$monogram = strtoupper(substr($groomNick, 0, 1) . ' & ' . substr($brideNick, 0, 1));
$coupleDisplay = $groomNick . ' & ' . $brideNick;

$akad = is_array($p['akad'] ?? null) ? $p['akad'] : [];
$resepsi = is_array($p['resepsi'] ?? null) ? $p['resepsi'] : [];
$sections = is_array($p['sections'] ?? null) ? $p['sections'] : [];
$showStory = !array_key_exists('story', $sections) || !empty($sections['story']);
$showGallery = !array_key_exists('gallery', $sections) || !empty($sections['gallery']);
$showGift = !array_key_exists('gift', $sections) || !empty($sections['gift']);
$showRsvp = !array_key_exists('rsvp', $sections) || !empty($sections['rsvp']);
$showCamera = !array_key_exists('camera', $sections) || !empty($sections['camera']);

$loveStory = is_array($p['love_story'] ?? null) ? $p['love_story'] : [];
$gifts = is_array($p['digital_gift'] ?? null) ? $p['digital_gift'] : [];
$gallery = is_array($p['gallery'] ?? null) ? $p['gallery'] : [];
$coverPhoto = (string) ($p['cover_photo'] ?? '');
$hideBranding = !empty($p['hide_branding']);

function tkt_wed_format_date_id(string $isoDate): string
{
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $isoDate, $m) !== 1) {
        return $isoDate;
    }
    $months = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
    ];
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $ts = mktime(12, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]);
    $dayName = $ts !== false ? ($days[(int) date('w', $ts)] ?? '') : '';
    $monthName = $months[$m[2]] ?? $m[2];
    return trim($dayName . ', ' . (int) $m[3] . ' ' . $monthName . ' ' . $m[1]);
}

$primaryDate = (string) ($akad['date'] ?? ($resepsi['date'] ?? $inv['event_date']));
$primaryTime = (string) ($akad['time'] ?? ($resepsi['time'] ?? '09:00'));
$primaryTz = (string) ($akad['timezone'] ?? 'WIB');
$tzOffset = $primaryTz === 'WITA' ? '+08:00' : ($primaryTz === 'WIT' ? '+09:00' : '+07:00');
$countdownIso = $primaryDate !== '' ? ($primaryDate . 'T' . ($primaryTime !== '' ? $primaryTime : '09:00') . ':00' . $tzOffset) : '';

$gcalUrl = '';
if ($primaryDate !== '') {
    $dateCompact = str_replace('-', '', $primaryDate);
    $timeCompact = str_replace(':', '', ($primaryTime !== '' ? $primaryTime : '09:00')) . '00';
    $startUtc = $dateCompact . 'T' . $timeCompact;
    $endHour = min(23, ((int) substr($timeCompact, 0, 2)) + 3);
    $endCompact = sprintf('%02d%s00', $endHour, substr($timeCompact, 2, 2));
    $calTitle = 'Pernikahan ' . $coupleDisplay;
    $calLoc = trim((string) (($akad['venue'] ?? '') . ' ' . ($akad['address'] ?? '')));
    $gcalUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
        . '&text=' . rawurlencode($calTitle)
        . '&dates=' . rawurlencode($startUtc . '/' . $dateCompact . 'T' . $endCompact)
        . '&location=' . rawurlencode($calLoc)
        . '&details=' . rawurlencode('Undangan pernikahan ' . $coupleDisplay . ' — ' . $inv['abs_url']);
}

$ogTitle = ($p['title'] ?? 'The Wedding Of') . ' ' . $coupleDisplay;
$ogDesc = ($primaryDate !== '' ? tkt_wed_format_date_id($primaryDate) . ' — ' : '')
    . ($akad['venue'] ?? 'Kami mengundang Anda untuk berbagi kebahagiaan.');
$ogImage = $coverPhoto !== ''
    ? (TKT_CANONICAL_ORIGIN . $coverPhoto)
    : (TKT_CANONICAL_ORIGIN . TKT_BASE_PATH . '/assets/img/og-teknotools.webp');

$ornamentSvg = '<svg viewBox="0 0 180 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="width:150px;height:34px;color:var(--wed-accent-2)">'
    . '<path d="M12 20H70M110 20H168" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" opacity="0.65"/>'
    . '<path d="M90 6L96 20L90 34L84 20L90 6Z" stroke="currentColor" stroke-width="1.4"/>'
    . '<circle cx="90" cy="20" r="3" fill="currentColor"/>'
    . '<circle cx="72" cy="20" r="2.2" fill="currentColor" opacity="0.8"/>'
    . '<circle cx="108" cy="20" r="2.2" fill="currentColor" opacity="0.8"/>'
    . '<path d="M52 20C58 13 64 13 70 20C64 27 58 27 52 20Z" stroke="currentColor" stroke-width="1.1" opacity="0.6"/>'
    . '<path d="M128 20C122 13 116 13 110 20C116 27 122 27 128 20Z" stroke="currentColor" stroke-width="1.1" opacity="0.6"/>'
    . '</svg>';

$initData = [
    'slug'          => $inv['slug'],
    'api_url'       => TKT_BASE_PATH . '/api/wedding.php',
    'token'         => tkt_issue_action_token(),
    'countdown_iso' => $countdownIso,
    'music_preset'  => (string) ($p['music_preset'] ?? 'soft-piano'),
    'music_url'     => (string) ($p['music_url'] ?? ''),
    'guest_to'      => $guestTo,
    'camera_cap'    => $cameraCap,
    'camera_count'  => count($cameraPhotos),
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo tkt_e($ogTitle); ?></title>
    <meta name="description" content="<?php echo tkt_e($ogDesc); ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo tkt_e($ogTitle); ?>">
    <meta property="og:description" content="<?php echo tkt_e($ogDesc); ?>">
    <meta property="og:image" content="<?php echo tkt_e($ogImage); ?>">
    <meta property="og:url" content="<?php echo tkt_e($inv['abs_url']); ?>">
    <meta name="theme-color" content="<?php echo tkt_e($accentColor); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,500&family=Playfair+Display:ital,wght@0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --wed-bg: <?php echo tkt_e($bgColor); ?>;
            --wed-surface: <?php echo tkt_e($surfaceColor); ?>;
            --wed-text: <?php echo tkt_e($textColor); ?>;
            --wed-muted: <?php echo tkt_e($mutedColor); ?>;
            --wed-accent: <?php echo tkt_e($accentColor); ?>;
            --wed-accent-2: <?php echo tkt_e($accent2Color); ?>;
            --wed-border: <?php echo tkt_e($borderColor); ?>;
            --wed-heading-font: <?php echo $headingFont; ?>;
            --wed-body-font: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; overflow-x: clip; }
        body {
            margin: 0;
            background: var(--wed-bg);
            color: var(--wed-text);
            font-family: var(--wed-body-font);
            line-height: 1.65;
            overflow-x: clip;
        }
        body.wed-locked { overflow: hidden; height: 100dvh; }
        h1, h2, h3, .wed-serif { font-family: var(--wed-heading-font); line-height: 1.18; }
        img { max-width: 100%; display: block; }
        .wed-wrap { max-width: 820px; margin: 0 auto; padding: 0 20px; }
        .wed-cover {
            position: fixed; inset: 0; z-index: 60;
            display: flex; align-items: center; justify-content: center;
            padding: 24px;
            background: var(--wed-bg);
            transition: opacity .55s ease, transform .55s ease, visibility .55s ease;
        }
        .wed-cover.is-open { opacity: 0; transform: translateY(-28px); visibility: hidden; pointer-events: none; }
        .wed-cover-bg {
            position: absolute; inset: 0;
            background-size: cover; background-position: center;
            opacity: <?php echo $isDarkTheme ? '0.28' : '0.20'; ?>;
        }
        .wed-cover-card {
            position: relative; z-index: 2;
            max-width: 460px; width: 100%;
            text-align: center;
            padding: 40px 28px;
            border-radius: 28px;
            background: <?php echo $isDarkTheme ? 'rgba(20,28,43,0.92)' : 'rgba(255,255,255,0.90)'; ?>;
            border: 1px solid var(--wed-border);
            backdrop-filter: blur(8px);
            box-shadow: 0 24px 70px rgba(0,0,0,0.12);
        }
        .wed-monogram {
            width: 72px; height: 72px; margin: 0 auto 18px;
            border-radius: 999px;
            border: 1.5px solid var(--wed-accent-2);
            display: flex; align-items: center; justify-content: center;
            font-family: var(--wed-heading-font);
            font-size: 20px; font-weight: 700; color: var(--wed-accent);
            letter-spacing: 0.04em;
        }
        .wed-kicker {
            margin: 0 0 8px; font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.22em;
            color: var(--wed-accent);
        }
        .wed-cover-title { margin: 0 0 8px; font-size: clamp(32px, 8vw, 48px); font-weight: 700; }
        .wed-cover-sub { margin: 0 0 22px; font-size: 13px; color: var(--wed-muted); }
        .wed-guest-box {
            margin: 0 auto 22px; padding: 14px 16px; border-radius: 16px;
            border: 1px dashed var(--wed-accent-2);
            background: var(--wed-bg);
        }
        .wed-guest-label { margin: 0; font-size: 11px; color: var(--wed-muted); }
        .wed-guest-name { margin: 4px 0 0; font-size: 17px; font-weight: 800; color: var(--wed-text); }
        .wed-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            min-height: 44px; padding: 10px 22px;
            border: 0; border-radius: 999px;
            background: var(--wed-accent); color: <?php echo $isDarkTheme ? '#0c111b' : '#ffffff'; ?>;
            font-family: inherit; font-size: 13px; font-weight: 700;
            text-decoration: none; cursor: pointer;
            transition: transform .15s ease, opacity .15s ease;
        }
        .wed-btn:hover { opacity: 0.92; transform: translateY(-1px); }
        .wed-btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .wed-btn-outline {
            background: transparent; color: var(--wed-accent);
            border: 1.5px solid var(--wed-accent);
        }
        .wed-section { padding: 64px 0; text-align: center; }
        .wed-section + .wed-section { border-top: 1px solid var(--wed-border); }
        .wed-section-title { margin: 8px 0 10px; font-size: clamp(28px, 6vw, 40px); font-weight: 700; }
        .wed-section-lead { margin: 0 auto 28px; max-width: 560px; font-size: 14px; color: var(--wed-muted); }
        .wed-card {
            background: var(--wed-surface);
            border: 1px solid var(--wed-border);
            border-radius: 24px;
            padding: 26px 22px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.04);
        }
        .wed-hero { padding: 72px 0 56px; text-align: center; }
        .wed-hero-photo {
            width: 240px; height: 310px; margin: 0 auto 26px;
            border-radius: 140px 140px 24px 24px;
            overflow: hidden; border: 2px solid var(--wed-accent-2);
            background: var(--wed-surface);
            box-shadow: 0 18px 44px rgba(0,0,0,0.12);
        }
        .wed-hero-photo img { width: 100%; height: 100%; object-fit: cover; }
        .wed-hero-names { margin: 8px 0 10px; font-size: clamp(36px, 9vw, 58px); font-weight: 700; }
        .wed-countdown {
            display: grid; grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px; max-width: 400px; margin: 26px auto 24px;
        }
        .wed-cd-box {
            background: var(--wed-surface); border: 1px solid var(--wed-border);
            border-radius: 16px; padding: 12px 6px;
        }
        .wed-cd-num { display: block; font-size: 22px; font-weight: 800; color: var(--wed-accent); line-height: 1.1; }
        .wed-cd-lbl { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: 0.12em; color: var(--wed-muted); margin-top: 4px; }
        .wed-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        @media (max-width: 640px) { .wed-grid-2 { grid-template-columns: 1fr; } }
        .wed-avatar {
            width: 124px; height: 124px; margin: 0 auto 14px;
            border-radius: 999px; overflow: hidden;
            border: 2px solid var(--wed-accent-2);
            background: var(--wed-bg);
            display: flex; align-items: center; justify-content: center;
            font-family: var(--wed-heading-font); font-size: 36px; font-weight: 700; color: var(--wed-accent);
        }
        .wed-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .wed-person-name { margin: 0 0 6px; font-size: 26px; font-weight: 700; }
        .wed-person-parents { margin: 0 0 8px; font-size: 13px; color: var(--wed-muted); }
        .wed-story-list { text-align: left; max-width: 600px; margin: 0 auto; border-left: 2px solid var(--wed-accent-2); padding-left: 20px; display: grid; gap: 20px; }
        .wed-story-year { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.16em; color: var(--wed-accent); }
        .wed-story-title { margin: 2px 0 4px; font-size: 20px; font-weight: 700; }
        .wed-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 12px; }
        .wed-gallery-btn { border: 0; padding: 0; background: none; border-radius: 16px; overflow: hidden; aspect-ratio: 4/5; cursor: pointer; border: 1px solid var(--wed-border); }
        .wed-gallery-btn img { width: 100%; height: 100%; object-fit: cover; }
        .wed-input, .wed-select, .wed-textarea {
            width: 100%; border-radius: 12px;
            border: 1px solid var(--wed-border);
            background: var(--wed-bg); color: var(--wed-text);
            padding: 11px 13px; font-family: inherit; font-size: 14px;
        }
        .wed-input:focus, .wed-select:focus, .wed-textarea:focus {
            outline: 2px solid var(--wed-accent); outline-offset: 1px;
        }
        .wed-form-grid { display: grid; gap: 12px; text-align: left; }
        .wed-label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px; }
        .wed-pills { display: flex; flex-wrap: wrap; gap: 8px; }
        .wed-pill {
            min-height: 38px; padding: 6px 14px; border-radius: 999px;
            border: 1px solid var(--wed-border); background: var(--wed-bg); color: var(--wed-text);
            font-size: 12px; font-weight: 700; cursor: pointer;
        }
        .wed-pill.is-active { background: var(--wed-accent); color: <?php echo $isDarkTheme ? '#0c111b' : '#ffffff'; ?>; border-color: var(--wed-accent); }
        .wed-polaroid-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 16px; margin-top: 24px;
        }
        .wed-polaroid {
            background: #ffffff; color: #1f2937;
            padding: 9px 9px 14px; border-radius: 6px;
            box-shadow: 0 12px 26px rgba(0,0,0,0.12);
            border: 1px solid #e5e7eb;
            cursor: pointer; text-align: left;
            transition: transform .18s ease;
        }
        .wed-polaroid:nth-child(odd) { transform: rotate(-1.5deg); }
        .wed-polaroid:nth-child(even) { transform: rotate(1.4deg); }
        .wed-polaroid:hover { transform: rotate(0deg) scale(1.03); }
        .wed-polaroid img { width: 100%; aspect-ratio: 1/1; object-fit: cover; border-radius: 3px; }
        .wed-polaroid-cap { margin: 8px 0 2px; font-size: 12px; font-weight: 700; line-height: 1.3; word-break: break-word; }
        .wed-polaroid-by { margin: 0; font-size: 10px; color: #6b7280; }
        .wed-rsvp-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-bottom: 18px; }
        .wed-rsvp-list { display: grid; gap: 10px; margin-top: 18px; text-align: left; max-height: 360px; overflow-y: auto; }
        .wed-wish {
            background: var(--wed-bg); border: 1px solid var(--wed-border);
            border-radius: 14px; padding: 12px 14px;
        }
        .wed-wish-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 4px; }
        .wed-wish-badge {
            font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 999px;
            background: var(--wed-surface); border: 1px solid var(--wed-border); color: var(--wed-accent);
        }
        .wed-alert { padding: 10px 14px; border-radius: 12px; font-size: 13px; font-weight: 600; margin-top: 8px; }
        .wed-alert-ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .wed-alert-err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .wed-music-btn {
            position: fixed; right: 16px; bottom: 16px; z-index: 45;
            width: 48px; height: 48px; border-radius: 999px;
            border: 1.5px solid var(--wed-accent-2);
            background: var(--wed-surface); color: var(--wed-accent);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 10px 26px rgba(0,0,0,0.18); cursor: pointer;
        }
        @keyframes wedSpin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        .wed-music-btn.is-playing svg { animation: wedSpin 6s linear infinite; }
        .wed-lightbox {
            position: fixed; inset: 0; z-index: 80;
            background: rgba(0,0,0,0.88);
            display: flex; align-items: center; justify-content: center; padding: 20px;
        }
        .wed-lightbox.is-hidden, .is-hidden { display: none !important; }
        .wed-lightbox img { max-height: 82vh; max-width: 92vw; border-radius: 12px; object-fit: contain; }
        .wed-footer {
            padding: 40px 20px 80px; text-align: center;
            border-top: 1px solid var(--wed-border); font-size: 12px; color: var(--wed-muted);
        }
        .wed-footer a { color: var(--wed-accent); font-weight: 700; text-decoration: none; }
        .wed-toast {
            position: fixed; left: 50%; bottom: 20px; transform: translateX(-50%);
            z-index: 90; padding: 10px 18px; border-radius: 999px;
            background: #111827; color: #fff; font-size: 12px; font-weight: 700;
            box-shadow: 0 12px 30px rgba(0,0,0,0.3);
        }
        .wed-preview-canvas { max-width: 100%; border-radius: 12px; border: 1px solid var(--wed-border); margin: 10px auto 0; }
        .wed-honeypot { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
    </style>
</head>
<body class="wed-locked">
    <!-- COVER ENVELOPE OVERLAY -->
    <div id="wed-cover" class="wed-cover" role="dialog" aria-modal="true" aria-label="Buka Undangan">
        <?php if ($coverPhoto !== ''): ?>
        <div class="wed-cover-bg" style="background-image:url('<?php echo tkt_e($coverPhoto); ?>')"></div>
        <?php endif; ?>
        <div class="wed-cover-card">
            <div class="wed-monogram"><?php echo tkt_e($monogram); ?></div>
            <p class="wed-kicker"><?php echo tkt_e($p['title'] ?? 'The Wedding Of'); ?></p>
            <h1 class="wed-cover-title"><?php echo tkt_e($coupleDisplay); ?></h1>
            <?php if ($primaryDate !== ''): ?>
            <p class="wed-cover-sub"><?php echo tkt_e(tkt_wed_format_date_id($primaryDate)); ?></p>
            <?php else: ?>
            <p class="wed-cover-sub"><?php echo tkt_e($p['cover_subtitle'] ?? ''); ?></p>
            <?php endif; ?>

            <div class="wed-guest-box">
                <p class="wed-guest-label">Kepada Yth. Bapak/Ibu/Saudara/i</p>
                <p class="wed-guest-name"><?php echo tkt_e($guestTo !== '' ? $guestTo : 'Tamu Undangan Spesial'); ?></p>
            </div>

            <button type="button" id="wed-open-btn" class="wed-btn">
                <?php echo tkt_icon('heart', 'w-4 h-4'); ?>
                <span>Buka Undangan</span>
            </button>
        </div>
    </div>

    <main id="wed-main">
        <!-- HERO SECTION -->
        <section class="wed-hero">
            <div class="wed-wrap">
                <?php if ($coverPhoto !== ''): ?>
                <div class="wed-hero-photo"><img src="<?php echo tkt_e($coverPhoto); ?>" alt="<?php echo tkt_e($coupleDisplay); ?>"></div>
                <?php endif; ?>
                <?php echo $ornamentSvg; ?>
                <p class="wed-kicker" style="margin-top:10px"><?php echo tkt_e($p['title'] ?? 'The Wedding Of'); ?></p>
                <h2 class="wed-hero-names"><?php echo tkt_e($coupleDisplay); ?></h2>
                <p class="wed-section-lead" style="margin-bottom:12px"><?php echo tkt_e($p['cover_subtitle'] ?? ''); ?></p>
                <?php if ($primaryDate !== ''): ?>
                <p style="font-weight:700;color:var(--wed-accent);margin:0"><?php echo tkt_e(tkt_wed_format_date_id($primaryDate)); ?></p>
                <?php endif; ?>

                <?php if ($countdownIso !== ''): ?>
                <div class="wed-countdown" id="wed-countdown" aria-label="Hitung mundur hari bahagia">
                    <div class="wed-cd-box"><span class="wed-cd-num" id="wed-cd-d">00</span><span class="wed-cd-lbl">Hari</span></div>
                    <div class="wed-cd-box"><span class="wed-cd-num" id="wed-cd-h">00</span><span class="wed-cd-lbl">Jam</span></div>
                    <div class="wed-cd-box"><span class="wed-cd-num" id="wed-cd-m">00</span><span class="wed-cd-lbl">Menit</span></div>
                    <div class="wed-cd-box"><span class="wed-cd-num" id="wed-cd-s">00</span><span class="wed-cd-lbl">Detik</span></div>
                </div>
                <?php endif; ?>

                <?php if ($gcalUrl !== ''): ?>
                <a href="<?php echo tkt_e($gcalUrl); ?>" target="_blank" rel="noopener noreferrer" class="wed-btn wed-btn-outline">
                    <?php echo tkt_icon('calendar', 'w-4 h-4'); ?>
                    <span>Simpan ke Google Calendar</span>
                </a>
                <?php endif; ?>
            </div>
        </section>

        <!-- QUOTE & COUPLE -->
        <section class="wed-section">
            <div class="wed-wrap">
                <?php if (!empty($p['greeting_quote'])): ?>
                <blockquote style="max-width:600px;margin:0 auto 38px;font-style:italic;font-size:15px;color:var(--wed-muted)">
                    &ldquo;<?php echo nl2br(tkt_e($p['greeting_quote'])); ?>&rdquo;
                </blockquote>
                <?php endif; ?>

                <?php echo $ornamentSvg; ?>
                <h2 class="wed-section-title">Mempelai</h2>
                <p class="wed-section-lead">Dengan memohon rahmat dan ridho Tuhan Yang Maha Esa, kami bermaksud menyelenggarakan pernikahan kami.</p>

                <div class="wed-grid-2">
                    <?php foreach ([['role' => 'Mempelai Pria', 'data' => $p['groom'] ?? []], ['role' => 'Mempelai Wanita', 'data' => $p['bride'] ?? []]] as $person):
                        $pd = is_array($person['data']) ? $person['data'] : [];
                        $pName = (string) (($pd['full_name'] ?? '') !== '' ? $pd['full_name'] : ($pd['nickname'] ?? ''));
                        $pInit = strtoupper(substr($pName !== '' ? $pName : 'M', 0, 1));
                    ?>
                    <article class="wed-card">
                        <div class="wed-avatar">
                            <?php if (!empty($pd['photo'])): ?>
                            <img src="<?php echo tkt_e($pd['photo']); ?>" alt="<?php echo tkt_e($pName); ?>" loading="lazy">
                            <?php else: ?>
                            <span><?php echo tkt_e($pInit); ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="wed-kicker"><?php echo tkt_e($person['role']); ?></p>
                        <h3 class="wed-person-name"><?php echo tkt_e($pName); ?></h3>
                        <?php if (!empty($pd['parents'])): ?>
                        <p class="wed-person-parents"><?php echo tkt_e($pd['parents']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($pd['instagram'])): ?>
                        <a href="https://instagram.com/<?php echo tkt_e(rawurlencode((string) $pd['instagram'])); ?>" target="_blank" rel="noopener noreferrer" style="font-size:12px;font-weight:700;color:var(--wed-accent);text-decoration:none">@<?php echo tkt_e($pd['instagram']); ?></a>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- EVENT SCHEDULE -->
        <section class="wed-section">
            <div class="wed-wrap">
                <?php echo $ornamentSvg; ?>
                <h2 class="wed-section-title">Rangkaian Acara</h2>
                <p class="wed-section-lead">Merupakan kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir.</p>

                <div class="<?php echo (!array_key_exists('enabled', $resepsi) || !empty($resepsi['enabled'])) ? 'wed-grid-2' : ''; ?>">
                    <?php
                    $events = [$akad];
                    if (!array_key_exists('enabled', $resepsi) || !empty($resepsi['enabled'])) {
                        $events[] = $resepsi;
                    }
                    foreach ($events as $ev):
                    ?>
                    <article class="wed-card">
                        <p class="wed-kicker"><?php echo tkt_e($ev['label'] ?? 'Acara'); ?></p>
                        <?php if (!empty($ev['date'])): ?>
                        <h3 class="wed-serif" style="margin:6px 0 8px;font-size:24px"><?php echo tkt_e(tkt_wed_format_date_id((string) $ev['date'])); ?></h3>
                        <?php endif; ?>
                        <?php if (!empty($ev['time'])): ?>
                        <p style="margin:0 0 12px;font-weight:700;color:var(--wed-accent)">Pukul <?php echo tkt_e($ev['time'] . ' ' . ($ev['timezone'] ?? 'WIB')); ?> — Selesai</p>
                        <?php endif; ?>
                        <?php if (!empty($ev['venue'])): ?>
                        <p style="margin:0 0 4px;font-weight:700;font-size:15px"><?php echo tkt_e($ev['venue']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($ev['address'])): ?>
                        <p style="margin:0 0 16px;font-size:13px;color:var(--wed-muted)"><?php echo nl2br(tkt_e($ev['address'])); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($ev['maps_url'])): ?>
                        <a href="<?php echo tkt_e($ev['maps_url']); ?>" target="_blank" rel="noopener noreferrer" class="wed-btn">Buka Google Maps</a>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>

                <?php if (!empty($p['dress_code']) || !empty($p['live_stream_url'])): ?>
                <div style="margin-top:20px;display:flex;flex-wrap:wrap;gap:12px;justify-content:center;align-items:center">
                    <?php if (!empty($p['dress_code'])): ?>
                    <span class="wed-wish-badge" style="padding:8px 16px;font-size:12px">Dress Code: <?php echo tkt_e($p['dress_code']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($p['live_stream_url'])): ?>
                    <a href="<?php echo tkt_e($p['live_stream_url']); ?>" target="_blank" rel="noopener noreferrer" class="wed-btn wed-btn-outline">Tonton Live Streaming</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- LOVE STORY -->
        <?php if ($showStory && count($loveStory) > 0): ?>
        <section class="wed-section">
            <div class="wed-wrap">
                <?php echo $ornamentSvg; ?>
                <h2 class="wed-section-title">Kisah Cinta</h2>
                <div class="wed-story-list" style="margin-top:26px">
                    <?php foreach ($loveStory as $st): ?>
                    <div>
                        <span class="wed-story-year"><?php echo tkt_e($st['year'] ?? ''); ?></span>
                        <h3 class="wed-story-title"><?php echo tkt_e($st['title'] ?? ''); ?></h3>
                        <p style="margin:0;font-size:14px;color:var(--wed-muted)"><?php echo nl2br(tkt_e($st['desc'] ?? '')); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- GALLERY -->
        <?php if ($showGallery && count($gallery) > 0): ?>
        <section class="wed-section">
            <div class="wed-wrap">
                <?php echo $ornamentSvg; ?>
                <h2 class="wed-section-title">Galeri Foto</h2>
                <div class="wed-gallery" style="margin-top:24px">
                    <?php foreach ($gallery as $gUrl): ?>
                    <button type="button" class="wed-gallery-btn" data-lightbox-src="<?php echo tkt_e($gUrl); ?>" data-lightbox-cap="<?php echo tkt_e($coupleDisplay); ?>">
                        <img src="<?php echo tkt_e($gUrl); ?>" alt="Galeri <?php echo tkt_e($coupleDisplay); ?>" loading="lazy">
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- DIGITAL GIFT -->
        <?php if ($showGift && count($gifts) > 0): ?>
        <section class="wed-section">
            <div class="wed-wrap">
                <?php echo $ornamentSvg; ?>
                <h2 class="wed-section-title">Tanda Kasih</h2>
                <p class="wed-section-lead">Doa restu Anda merupakan karunia terindah bagi kami. Namun bila ingin mengirimkan tanda kasih, dapat melalui rekening berikut:</p>
                <div class="wed-grid-2">
                    <?php foreach ($gifts as $g): ?>
                    <article class="wed-card">
                        <p class="wed-kicker"><?php echo tkt_e($g['bank'] ?? ''); ?></p>
                        <p style="margin:8px 0 4px;font-size:20px;font-weight:800;letter-spacing:0.04em;word-break:break-all"><?php echo tkt_e($g['account_number'] ?? ''); ?></p>
                        <p style="margin:0 0 16px;font-size:13px;color:var(--wed-muted)">a.n. <?php echo tkt_e($g['account_name'] ?? ''); ?></p>
                        <button type="button" class="wed-btn wed-btn-outline" data-copy-text="<?php echo tkt_e($g['account_number'] ?? ''); ?>">Salin Nomor Rekening</button>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- DISPOSABLE GUEST CAMERA -->
        <?php if ($showCamera): ?>
        <section class="wed-section" id="wed-camera-section">
            <div class="wed-wrap">
                <?php echo $ornamentSvg; ?>
                <h2 class="wed-section-title">Kamera Momen Tamu</h2>
                <p class="wed-section-lead">Abadikan momen seru Anda dengan filter film retro ala kamera disposable dan tempel langsung ke dinding kenangan pengantin.</p>

                <div class="wed-card" style="max-width:540px;margin:0 auto">
                    <p style="margin:0 0 14px;font-size:12px;font-weight:700;color:var(--wed-accent)">
                        Rol Kamera: <span id="wed-cam-count"><?php echo count($cameraPhotos); ?></span> / <?php echo (int) $cameraCap; ?> foto
                    </p>
                    <form id="wed-camera-form" class="wed-form-grid">
                        <div>
                            <label for="wed-cam-file" class="wed-label">Ambil / Pilih Foto</label>
                            <input id="wed-cam-file" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" class="wed-input">
                        </div>
                        <div>
                            <span class="wed-label">Filter Film Retro</span>
                            <div class="wed-pills" role="group" aria-label="Filter film">
                                <button type="button" class="wed-pill is-active" data-cam-filter="retro-warm">Retro Warm</button>
                                <button type="button" class="wed-pill" data-cam-filter="kodak-film">Kodak Film</button>
                                <button type="button" class="wed-pill" data-cam-filter="classic-bw">Classic B&amp;W</button>
                                <button type="button" class="wed-pill" data-cam-filter="natural">Natural</button>
                            </div>
                        </div>
                        <label style="display:flex;align-items:center;gap:8px;font-size:12px;font-weight:600;cursor:pointer">
                            <input id="wed-cam-stamp" type="checkbox" checked>
                            <span>Tambahkan stempel tanggal vintage di sudut foto</span>
                        </label>
                        <canvas id="wed-cam-canvas" class="wed-preview-canvas is-hidden" width="600" height="600"></canvas>
                        <div>
                            <label for="wed-cam-name" class="wed-label">Nama Anda</label>
                            <input id="wed-cam-name" type="text" maxlength="50" class="wed-input" value="<?php echo tkt_e($guestTo); ?>" placeholder="Contoh: Bima &amp; Sinta">
                        </div>
                        <div>
                            <label for="wed-cam-caption" class="wed-label">Caption Singkat</label>
                            <input id="wed-cam-caption" type="text" maxlength="140" class="wed-input" placeholder="Happy wedding! Bahagia selalu ya.">
                        </div>
                        <button type="submit" id="wed-cam-submit" class="wed-btn">
                            <?php echo tkt_icon('camera', 'w-4 h-4'); ?>
                            <span>Jepret &amp; Tempel ke Dinding</span>
                        </button>
                        <div id="wed-cam-msg" class="wed-alert is-hidden" role="status"></div>
                    </form>
                </div>

                <div id="wed-polaroid-wall" class="wed-polaroid-grid">
                    <?php foreach ($cameraPhotos as $cp): ?>
                    <button type="button" class="wed-polaroid" data-lightbox-src="<?php echo tkt_e($cp['photo_path']); ?>" data-lightbox-cap="<?php echo tkt_e(($cp['caption'] ?: 'Momen Bahagia') . ' — ' . $cp['uploader_name']); ?>">
                        <img src="<?php echo tkt_e($cp['photo_path']); ?>" alt="<?php echo tkt_e($cp['caption'] ?: 'Foto Tamu'); ?>" loading="lazy">
                        <p class="wed-polaroid-cap"><?php echo tkt_e($cp['caption'] ?: 'Momen Bahagia'); ?></p>
                        <p class="wed-polaroid-by">Oleh <?php echo tkt_e($cp['uploader_name']); ?></p>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- RSVP & WISHES -->
        <?php if ($showRsvp): ?>
        <section class="wed-section" id="wed-rsvp-section">
            <div class="wed-wrap">
                <?php echo $ornamentSvg; ?>
                <h2 class="wed-section-title">RSVP &amp; Ucapan</h2>
                <p class="wed-section-lead">Konfirmasi kehadiran Anda serta tuliskan doa dan harapan terbaik untuk kami.</p>

                <div class="wed-card" style="max-width:560px;margin:0 auto">
                    <div class="wed-rsvp-stats">
                        <div class="wed-cd-box"><span class="wed-cd-num" id="wed-rsvp-att"><?php echo (int) $rsvpSummary['attending']; ?></span><span class="wed-cd-lbl">Hadir</span></div>
                        <div class="wed-cd-box"><span class="wed-cd-num" id="wed-rsvp-maybe"><?php echo (int) $rsvpSummary['maybe']; ?></span><span class="wed-cd-lbl">Ragu</span></div>
                        <div class="wed-cd-box"><span class="wed-cd-num" id="wed-rsvp-dec"><?php echo (int) $rsvpSummary['declining']; ?></span><span class="wed-cd-lbl">Absen</span></div>
                    </div>

                    <form id="wed-rsvp-form" class="wed-form-grid">
                        <input type="text" name="website" id="wed-rsvp-hp" class="wed-honeypot" tabindex="-1" autocomplete="off" aria-hidden="true">
                        <div>
                            <label for="wed-rsvp-name" class="wed-label">Nama Lengkap</label>
                            <input id="wed-rsvp-name" type="text" required minlength="2" maxlength="60" class="wed-input" value="<?php echo tkt_e($guestTo); ?>" placeholder="Nama Anda">
                        </div>
                        <div class="wed-grid-2">
                            <div>
                                <label for="wed-rsvp-status" class="wed-label">Konfirmasi Kehadiran</label>
                                <select id="wed-rsvp-status" class="wed-select">
                                    <option value="attending">InsyaAllah Hadir</option>
                                    <option value="maybe">Masih Ragu</option>
                                    <option value="declining">Maaf Berhalangan</option>
                                </select>
                            </div>
                            <div>
                                <label for="wed-rsvp-pax" class="wed-label">Jumlah Tamu</label>
                                <select id="wed-rsvp-pax" class="wed-select">
                                    <option value="1">1 Orang</option>
                                    <option value="2">2 Orang</option>
                                    <option value="3">3 Orang</option>
                                    <option value="4">4 Orang</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="wed-rsvp-message" class="wed-label">Doa &amp; Ucapan</label>
                            <textarea id="wed-rsvp-message" rows="3" maxlength="320" class="wed-textarea" placeholder="Tulis doa terbaik untuk kedua mempelai..."></textarea>
                        </div>
                        <button type="submit" id="wed-rsvp-submit" class="wed-btn">Kirim Konfirmasi &amp; Ucapan</button>
                        <div id="wed-rsvp-msg" class="wed-alert is-hidden" role="status"></div>
                    </form>

                    <div id="wed-rsvp-list" class="wed-rsvp-list">
                        <?php foreach ($rsvps as $rv):
                            $attLbl = $rv['attendance'] === 'attending' ? 'Hadir' : ($rv['attendance'] === 'maybe' ? 'Ragu' : 'Berhalangan');
                        ?>
                        <article class="wed-wish">
                            <div class="wed-wish-head">
                                <strong style="font-size:13px"><?php echo tkt_e($rv['guest_name']); ?></strong>
                                <span class="wed-wish-badge"><?php echo tkt_e($attLbl); ?></span>
                            </div>
                            <?php if (!empty($rv['message'])): ?>
                            <p style="margin:0;font-size:13px;color:var(--wed-muted)"><?php echo nl2br(tkt_e($rv['message'])); ?></p>
                            <?php endif; ?>
                        </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- CLOSING -->
        <section class="wed-section">
            <div class="wed-wrap">
                <p class="wed-section-lead"><?php echo nl2br(tkt_e($p['closing_note'] ?? 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Anda berkenan hadir memberikan doa restu.')); ?></p>
                <p class="wed-kicker">Kami yang berbahagia</p>
                <h2 class="wed-section-title" style="margin-top:6px"><?php echo tkt_e($coupleDisplay); ?></h2>
            </div>
        </section>
    </main>

    <footer class="wed-footer">
        <?php if (!$hideBranding): ?>
        <p style="margin:0">Dibuat dengan <a href="/teknotools/id/undangan-pernikahan-digital/">TeknoTools — Undangan Pernikahan Digital Gratis</a></p>
        <?php else: ?>
        <p style="margin:0">&copy; <?php echo date('Y'); ?> <?php echo tkt_e($coupleDisplay); ?></p>
        <?php endif; ?>
    </footer>

    <?php if (($p['music_preset'] ?? 'soft-piano') !== 'none' || !empty($p['music_url'])): ?>
    <button type="button" id="wed-music-toggle" class="wed-music-btn" aria-label="Putar atau jeda musik" title="Musik Latar">
        <?php echo tkt_icon('music', 'w-5 h-5'); ?>
    </button>
    <?php endif; ?>

    <div id="wed-lightbox" class="wed-lightbox is-hidden" role="dialog" aria-modal="true" aria-label="Pratinjau Foto">
        <div style="text-align:center">
            <img id="wed-lightbox-img" src="" alt="Foto">
            <p id="wed-lightbox-cap" style="color:#f3f4f6;font-size:13px;margin:12px 0 14px"></p>
            <button type="button" id="wed-lightbox-close" class="wed-btn">Tutup</button>
        </div>
    </div>

    <div id="wed-toast" class="wed-toast is-hidden" role="status" aria-live="polite"></div>

    <script id="wed-init-data" type="application/json"><?php echo tkt_json_encode_safe($initData); ?></script>
    <script src="<?php echo tkt_e(tkt_asset('assets/js/wedding-invite.js')); ?>" defer></script>
</body>
</html>
