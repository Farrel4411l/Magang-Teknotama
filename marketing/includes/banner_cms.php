<?php
/**
 * Tekno AI Marketing v9.2 - Multi-Portal Holiday & Promo Banner CMS
 * Manages public non-PII manifest /assets/banners/active_banners.json and GD-reencoded poster images.
 * Security Controls:
 *  - SEC-V92-01: 2D RBAC (supervisor role + every target property must be in allowed_properties)
 *  - SEC-V92-02: Strict anti-XSS (no angle brackets/markup), YYYY-MM-DD schedule, theme whitelist, internal URL lock
 *  - SEC-V92-03: Image upload <= 2MB, finfo MIME + getimagesize, full GD re-encode to WebP/JPG (strips metadata/polyglots)
 * Strictly compatible with PHP 7.2+ (ea-php72) and PHP 8.3.37 (ea-php83).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

function tkt_banner_allowed_themes()
{
    return array(
        'holiday_purple_gold' => 'Natal & Tahun Baru (Ungu Emas)',
        'crimson'             => 'Teknotama Crimson (Merah Gelap)',
        'ramadan_emerald'     => 'Ramadan / Lebaran (Hijau Emas)',
        'imlek_gold'          => 'Imlek / Spesial (Merah Emas)',
    );
}

function tkt_banner_public_dir($rootDir = null)
{
    $root = ($rootDir !== null && $rootDir !== '') ? rtrim((string) $rootDir, '/\\') : dirname(dirname(__DIR__));
    $dir = $root . '/assets/banners';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function tkt_banner_public_json_path($rootDir = null)
{
    return tkt_banner_public_dir($rootDir) . '/active_banners.json';
}

function tkt_banner_default_seed()
{
    return array(
        array(
            'id'             => 'natal-2026-teknotama',
            'enabled'        => true,
            'theme'          => 'holiday_purple_gold',
            'targets'        => array('teknotools', 'teknogame'),
            'start_date'     => '2026-12-24',
            'end_date'       => '2027-01-05',
            'show_ribbon'    => true,
            'show_hero_card' => true,
            'dismissible'    => true,
            'image_url'      => '/assets/banners/natal-2026-teknotama.webp',
            'badge_id'       => 'PT Teknotama Prakarsa Mulia',
            'badge_en'       => 'PT Teknotama Prakarsa Mulia',
            'ribbon_id'      => 'Selamat Hari Natal 2026 & Tahun Baru 2027! Semoga damai, sukacita, & kesuksesan menyertai kita semua.',
            'ribbon_en'      => 'Merry Christmas 2026 & Happy New Year 2027! Wishing you joy, peace, and great success ahead.',
            'title_id'       => 'Selamat Natal 2026 & Tahun Baru 2027',
            'title_en'       => 'Merry Christmas 2026 & Happy New Year 2027',
            'message_id'     => 'Semoga kedamaian, kebahagiaan, dan kehangatan bersama keluarga mengiringi perayaan Natal ini, serta membawa peluang dan kesuksesan baru di tahun 2027.',
            'message_en'     => 'May peace, happiness, and warmth with your loved ones surround you this Christmas, and bring exciting opportunities and success in 2027.',
            'cta_label_id'   => '',
            'cta_label_en'   => '',
            'cta_url'        => '',
            'updated_at'     => '2026-12-28 18:35:00',
            'updated_by'     => 'system',
        ),
    );
}

function tkt_banner_load_all($rootDir = null)
{
    $items = tkt_mkt_read_json('banners', null);
    if (is_array($items)) {
        return array_values($items);
    }

    // Bootstrap from existing public manifest if present
    $pubFile = tkt_banner_public_json_path($rootDir);
    if (is_file($pubFile) && is_readable($pubFile)) {
        $dec = json_decode((string) @file_get_contents($pubFile), true);
        if (is_array($dec) && isset($dec['banners']) && is_array($dec['banners'])) {
            return array_values($dec['banners']);
        }
    }

    return tkt_banner_default_seed();
}

function tkt_banner_clean_text_field($val, $maxLen)
{
    $s = preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) $val);
    $s = trim((string) preg_replace('/\s+/', ' ', (string) $s));
    if (function_exists('tkt_mkt_utf8_substr')) {
        return tkt_mkt_utf8_substr($s, $maxLen);
    }
    return substr($s, 0, $maxLen);
}

function tkt_banner_validate_internal_url($raw, $allowAssetsOnly = false)
{
    $u = trim((string) $raw);
    if ($u === '') {
        return array('ok' => true, 'url' => '');
    }
    if (preg_match('/[<>"\'\x00-\x1F\s]/', $u) || preg_match('/^(?:javascript|vbscript|data):/i', $u)) {
        return array('ok' => false, 'error' => 'Format URL tidak aman.');
    }
    if ($allowAssetsOnly) {
        if (preg_match('#^/assets/banners/[a-zA-Z0-9._\-]+\.(?:webp|jpe?g|png)$#i', $u)) {
            return array('ok' => true, 'url' => $u);
        }
        if (preg_match('#^https://(?:www\.)?teknotama\.com(/assets/banners/[a-zA-Z0-9._\-]+\.(?:webp|jpe?g|png))$#i', $u, $m)) {
            return array('ok' => true, 'url' => $m[1]);
        }
        return array('ok' => false, 'error' => 'URL gambar harus berasal dari /assets/banners/*.webp|jpg|png.');
    }
    if (strpos($u, '/') === 0 && strpos($u, '//') !== 0) {
        return array('ok' => true, 'url' => $u);
    }
    if (preg_match('#^https://(?:www\.)?teknotama\.com(?:/.*)?$#i', $u)) {
        return array('ok' => true, 'url' => $u);
    }
    return array('ok' => false, 'error' => 'URL CTA hanya diizinkan path internal (/...) atau https://teknotama.com/...');
}

function tkt_banner_sync_public_file($banners, $rootDir = null)
{
    $publicList = array();
    foreach ($banners as $b) {
        if (!is_array($b)) {
            continue;
        }
        $publicList[] = array(
            'id'             => (string) (isset($b['id']) ? $b['id'] : ''),
            'enabled'        => !empty($b['enabled']),
            'theme'          => (string) (isset($b['theme']) ? $b['theme'] : 'holiday_purple_gold'),
            'targets'        => isset($b['targets']) && is_array($b['targets']) ? array_values($b['targets']) : array(),
            'start_date'     => (string) (isset($b['start_date']) ? $b['start_date'] : ''),
            'end_date'       => (string) (isset($b['end_date']) ? $b['end_date'] : ''),
            'show_ribbon'    => !empty($b['show_ribbon']),
            'show_hero_card' => !empty($b['show_hero_card']),
            'dismissible'    => !empty($b['dismissible']),
            'image_url'      => (string) (isset($b['image_url']) ? $b['image_url'] : ''),
            'badge_id'       => (string) (isset($b['badge_id']) ? $b['badge_id'] : ''),
            'badge_en'       => (string) (isset($b['badge_en']) ? $b['badge_en'] : ''),
            'ribbon_id'      => (string) (isset($b['ribbon_id']) ? $b['ribbon_id'] : ''),
            'ribbon_en'      => (string) (isset($b['ribbon_en']) ? $b['ribbon_en'] : ''),
            'title_id'       => (string) (isset($b['title_id']) ? $b['title_id'] : ''),
            'title_en'       => (string) (isset($b['title_en']) ? $b['title_en'] : ''),
            'message_id'     => (string) (isset($b['message_id']) ? $b['message_id'] : ''),
            'message_en'     => (string) (isset($b['message_en']) ? $b['message_en'] : ''),
            'cta_label_id'   => (string) (isset($b['cta_label_id']) ? $b['cta_label_id'] : ''),
            'cta_label_en'   => (string) (isset($b['cta_label_en']) ? $b['cta_label_en'] : ''),
            'cta_url'        => (string) (isset($b['cta_url']) ? $b['cta_url'] : ''),
            'updated_at'     => (string) (isset($b['updated_at']) ? $b['updated_at'] : date('Y-m-d H:i:s')),
        );
    }

    $payload = array(
        'version'    => '1',
        'updated_at' => date('Y-m-d H:i:s'),
        'banners'    => $publicList,
    );
    $pubPath = tkt_banner_public_json_path($rootDir);
    return tkt_mkt_atomic_write_file($pubPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
}

function tkt_banner_list_for_user($user, $rootDir = null)
{
    $allowed = tkt_mkt_user_allowed_properties($user);
    if (empty($allowed)) {
        return array();
    }
    $all = tkt_banner_load_all($rootDir);
    $out = array();
    foreach ($all as $b) {
        if (!is_array($b)) {
            continue;
        }
        $targets = isset($b['targets']) && is_array($b['targets']) ? $b['targets'] : array();
        $hit = false;
        foreach ($targets as $t) {
            if (in_array($t, $allowed, true)) {
                $hit = true;
                break;
            }
        }
        if ($hit) {
            $out[] = $b;
        }
    }
    return $out;
}

function tkt_banner_validate_and_save($input, $user, $config, $rootDir = null)
{
    $role = isset($user['role']) ? (string) $user['role'] : 'staff';
    if (!tkt_mkt_is_supervisor_role($role)) {
        return array('ok' => false, 'status' => 403, 'error' => 'Hanya Ketua Divisi, CEO, atau Admin IT yang dapat mengelola banner hari raya & promo.');
    }
    $allowedProps = tkt_mkt_user_allowed_properties($user);
    if (empty($allowedProps)) {
        return array('ok' => false, 'status' => 403, 'error' => 'Akun Anda belum memiliki akses properti web.');
    }

    $pubWhitelist = tkt_mkt_public_property_ids();
    $rawTargets = isset($input['targets']) && is_array($input['targets']) ? $input['targets'] : array();
    $targets = array();
    foreach ($rawTargets as $t) {
        $tid = strtolower(trim((string) $t));
        if (!in_array($tid, $pubWhitelist, true)) {
            continue;
        }
        if (!in_array($tid, $allowedProps, true)) {
            tkt_mkt_log('banners', 'SECURITY', 'Percobaan ubah banner lintas-label "' . $tid . '" ditolak untuk @' . $user['username'], $user['username'], $config);
            return array('ok' => false, 'status' => 403, 'error' => 'Akses ditolak. Anda tidak memiliki izin untuk target "' . $tid . '".');
        }
        if (!in_array($tid, $targets, true)) {
            $targets[] = $tid;
        }
    }
    if (empty($targets)) {
        return array('ok' => false, 'status' => 422, 'error' => 'Pilih minimal satu subfolder target banner.');
    }

    $rawId = isset($input['id']) ? trim((string) $input['id']) : '';
    $id = strtolower((string) preg_replace('/[^a-zA-Z0-9_-]/', '-', $rawId));
    $id = trim((string) preg_replace('/-+/', '-', $id), '-');
    if ($id === '') {
        $id = 'banner-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    }

    $themes = tkt_banner_allowed_themes();
    $theme = isset($input['theme']) ? strtolower(trim((string) $input['theme'])) : 'holiday_purple_gold';
    if (!isset($themes[$theme])) {
        return array('ok' => false, 'status' => 422, 'error' => 'Tema warna banner tidak valid.');
    }

    $startDate = isset($input['start_date']) ? trim((string) $input['start_date']) : '';
    $endDate = isset($input['end_date']) ? trim((string) $input['end_date']) : '';
    if ($startDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
        return array('ok' => false, 'status' => 422, 'error' => 'Format Tanggal Mulai wajib YYYY-MM-DD.');
    }
    if ($endDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
        return array('ok' => false, 'status' => 422, 'error' => 'Format Tanggal Berakhir wajib YYYY-MM-DD.');
    }
    if ($startDate !== '' && $endDate !== '' && $endDate < $startDate) {
        return array('ok' => false, 'status' => 422, 'error' => 'Tanggal Berakhir tidak boleh sebelum Tanggal Mulai.');
    }

    $textSpecs = array(
        'badge_id'     => 60,
        'badge_en'     => 60,
        'ribbon_id'    => 180,
        'ribbon_en'    => 180,
        'title_id'     => 100,
        'title_en'     => 100,
        'message_id'   => 320,
        'message_en'   => 320,
        'cta_label_id' => 45,
        'cta_label_en' => 45,
    );
    $cleanedTexts = array();
    foreach ($textSpecs as $fk => $maxLen) {
        $rawVal = isset($input[$fk]) ? (string) $input[$fk] : '';
        if (function_exists('tkt_seo_has_dangerous_markup') && tkt_seo_has_dangerous_markup($rawVal)) {
            return array('ok' => false, 'status' => 422, 'error' => 'Teks banner dilarang memuat tag HTML, script, atau karakter < > (' . $fk . ').');
        }
        $cleanedTexts[$fk] = tkt_banner_clean_text_field($rawVal, $maxLen);
    }
    if ($cleanedTexts['title_id'] === '' && $cleanedTexts['ribbon_id'] === '') {
        return array('ok' => false, 'status' => 422, 'error' => 'Isi minimal Judul Kartu atau Teks Pita (Bahasa Indonesia).');
    }

    $imgCheck = tkt_banner_validate_internal_url(isset($input['image_url']) ? $input['image_url'] : '', true);
    if (empty($imgCheck['ok'])) {
        return array('ok' => false, 'status' => 422, 'error' => $imgCheck['error']);
    }
    $ctaCheck = tkt_banner_validate_internal_url(isset($input['cta_url']) ? $input['cta_url'] : '', false);
    if (empty($ctaCheck['ok'])) {
        return array('ok' => false, 'status' => 422, 'error' => $ctaCheck['error']);
    }

    $nowStr = date('Y-m-d H:i:s');
    $record = array(
        'id'             => $id,
        'enabled'        => !empty($input['enabled']),
        'theme'          => $theme,
        'targets'        => $targets,
        'start_date'     => $startDate,
        'end_date'       => $endDate,
        'show_ribbon'    => !empty($input['show_ribbon']),
        'show_hero_card' => !empty($input['show_hero_card']),
        'dismissible'    => !isset($input['dismissible']) || !empty($input['dismissible']),
        'image_url'      => $imgCheck['url'],
        'badge_id'       => $cleanedTexts['badge_id'],
        'badge_en'       => $cleanedTexts['badge_en'],
        'ribbon_id'      => $cleanedTexts['ribbon_id'],
        'ribbon_en'      => $cleanedTexts['ribbon_en'],
        'title_id'       => $cleanedTexts['title_id'],
        'title_en'       => $cleanedTexts['title_en'],
        'message_id'     => $cleanedTexts['message_id'],
        'message_en'     => $cleanedTexts['message_en'],
        'cta_label_id'   => $cleanedTexts['cta_label_id'],
        'cta_label_en'   => $cleanedTexts['cta_label_en'],
        'cta_url'        => $ctaCheck['url'],
        'updated_at'     => $nowStr,
        'updated_by'     => (string) $user['username'],
    );

    $seed = tkt_banner_load_all($rootDir);
    $res = tkt_mkt_mutate_json('banners', $seed, function ($list) use ($record, $allowedProps, $user) {
        if (!is_array($list)) {
            $list = array();
        }
        $foundIdx = -1;
        foreach ($list as $idx => $ex) {
            if (is_array($ex) && isset($ex['id']) && $ex['id'] === $record['id']) {
                $foundIdx = $idx;
                break;
            }
        }
        if ($foundIdx >= 0) {
            $oldTargets = isset($list[$foundIdx]['targets']) && is_array($list[$foundIdx]['targets']) ? $list[$foundIdx]['targets'] : array();
            foreach ($oldTargets as $ot) {
                if (!in_array($ot, $allowedProps, true)) {
                    return array(
                        'data'   => $list,
                        'write'  => false,
                        'result' => array('ok' => false, 'status' => 403, 'error' => 'Banner ini mencakup subfolder di luar izin Anda (' . $ot . ').'),
                    );
                }
            }
            $list[$foundIdx] = $record;
        } else {
            array_unshift($list, $record);
        }
        return array('data' => array_values($list), 'write' => true, 'result' => array('ok' => true, 'list' => array_values($list)));
    });

    if (!is_array($res) || empty($res['ok'])) {
        return array(
            'ok'     => false,
            'status' => isset($res['status']) ? (int) $res['status'] : 500,
            'error'  => isset($res['error']) ? (string) $res['error'] : 'Gagal menyimpan banner.',
        );
    }

    tkt_banner_sync_public_file($res['list'], $rootDir);
    tkt_mkt_log('banners', 'INFO', 'Banner "' . $record['id'] . '" disimpan (' . implode(',', $targets) . ', ' . ($record['enabled'] ? 'AKTIF' : 'NONAKTIF') . ')', $user['username'], $config);
    return array('ok' => true, 'banner' => $record);
}

function tkt_banner_delete($bannerId, $user, $config, $rootDir = null)
{
    $role = isset($user['role']) ? (string) $user['role'] : 'staff';
    if (!tkt_mkt_is_supervisor_role($role)) {
        return array('ok' => false, 'status' => 403, 'error' => 'Hanya Ketua Divisi, CEO, atau Admin IT yang dapat menghapus banner.');
    }
    $id = trim((string) $bannerId);
    if ($id === '') {
        return array('ok' => false, 'status' => 422, 'error' => 'ID banner wajib diisi.');
    }
    $allowedProps = tkt_mkt_user_allowed_properties($user);
    $seed = tkt_banner_load_all($rootDir);

    $res = tkt_mkt_mutate_json('banners', $seed, function ($list) use ($id, $allowedProps) {
        if (!is_array($list)) {
            $list = array();
        }
        $next = array();
        $found = false;
        foreach ($list as $ex) {
            if (is_array($ex) && isset($ex['id']) && $ex['id'] === $id) {
                $oldTargets = isset($ex['targets']) && is_array($ex['targets']) ? $ex['targets'] : array();
                foreach ($oldTargets as $ot) {
                    if (!in_array($ot, $allowedProps, true)) {
                        return array(
                            'data'   => $list,
                            'write'  => false,
                            'result' => array('ok' => false, 'status' => 403, 'error' => 'Banner ini mencakup subfolder di luar izin Anda (' . $ot . ').'),
                        );
                    }
                }
                $found = true;
                continue;
            }
            $next[] = $ex;
        }
        if (!$found) {
            return array('data' => $list, 'write' => false, 'result' => array('ok' => false, 'status' => 404, 'error' => 'Banner tidak ditemukan.'));
        }
        return array('data' => array_values($next), 'write' => true, 'result' => array('ok' => true, 'list' => array_values($next)));
    });

    if (!is_array($res) || empty($res['ok'])) {
        return array(
            'ok'     => false,
            'status' => isset($res['status']) ? (int) $res['status'] : 500,
            'error'  => isset($res['error']) ? (string) $res['error'] : 'Gagal menghapus banner.',
        );
    }

    tkt_banner_sync_public_file($res['list'], $rootDir);
    tkt_mkt_log('banners', 'INFO', 'Banner "' . $id . '" dihapus.', $user['username'], $config);
    return array('ok' => true);
}

function tkt_banner_upload_image($file, $user, $config, $rootDir = null)
{
    $role = isset($user['role']) ? (string) $user['role'] : 'staff';
    if (!tkt_mkt_is_supervisor_role($role)) {
        return array('ok' => false, 'status' => 403, 'error' => 'Hanya Ketua Divisi, CEO, atau Admin IT yang dapat mengunggah poster banner.');
    }
    if (!tkt_mkt_user_can_access_hub($user)) {
        return array('ok' => false, 'status' => 403, 'error' => 'Akun Anda tidak memiliki akses ke SEO & Analytics Hub.');
    }
    if (!is_array($file) || !isset($file['tmp_name'], $file['error'], $file['size'])) {
        return array('ok' => false, 'status' => 422, 'error' => 'Berkas gambar tidak ditemukan.');
    }
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        return array('ok' => false, 'status' => 422, 'error' => 'Upload gambar gagal (kode ' . (int) $file['error'] . ').');
    }
    $size = (int) $file['size'];
    if ($size <= 0 || $size > (2 * 1024 * 1024)) {
        return array('ok' => false, 'status' => 422, 'error' => 'Ukuran gambar wajib <= 2 MB.');
    }
    $tmp = (string) $file['tmp_name'];
    if (!is_file($tmp) || (!is_uploaded_file($tmp) && PHP_SAPI !== 'cli')) {
        return array('ok' => false, 'status' => 422, 'error' => 'Berkas unggahan tidak valid.');
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        if ($fi) {
            $mime = (string) finfo_file($fi, $tmp);
            finfo_close($fi);
        }
    }
    $imgInfo = @getimagesize($tmp);
    if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1]) || empty($imgInfo['mime'])) {
        return array('ok' => false, 'status' => 422, 'error' => 'File bukan gambar valid.');
    }
    $realMime = strtolower($mime !== '' ? $mime : (string) $imgInfo['mime']);
    if (!in_array($realMime, array('image/jpeg', 'image/png', 'image/webp'), true)) {
        return array('ok' => false, 'status' => 422, 'error' => 'Format gambar wajib JPG, PNG, atau WebP.');
    }
    $w = (int) $imgInfo[0];
    $h = (int) $imgInfo[1];
    if ($w > 4096 || $h > 4096 || $w < 100 || $h < 60) {
        return array('ok' => false, 'status' => 422, 'error' => 'Dimensi gambar wajib antara 100x60 hingga 4096x4096 px.');
    }
    if (!extension_loaded('gd')) {
        return array('ok' => false, 'status' => 500, 'error' => 'Ekstensi GD server tidak aktif untuk memproses poster.');
    }

    $srcImg = null;
    if ($realMime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
        $srcImg = @imagecreatefromjpeg($tmp);
    } elseif ($realMime === 'image/png' && function_exists('imagecreatefrompng')) {
        $srcImg = @imagecreatefrompng($tmp);
    } elseif ($realMime === 'image/webp' && function_exists('imagecreatefromwebp')) {
        $srcImg = @imagecreatefromwebp($tmp);
    }
    if (!$srcImg) {
        return array('ok' => false, 'status' => 422, 'error' => 'Gagal membaca data piksel gambar.');
    }

    $nw = min(1280, $w);
    $nh = max(1, (int) round($h * ($nw / $w)));
    $dstImg = imagecreatetruecolor($nw, $nh);
    imagealphablending($dstImg, true);
    imagesavealpha($dstImg, false);
    imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($srcImg);

    $dir = tkt_banner_public_dir($rootDir);
    $hex = bin2hex(random_bytes(6));
    $useWebp = function_exists('imagewebp');
    $filename = 'banner_' . date('Ymd') . '_' . $hex . ($useWebp ? '.webp' : '.jpg');
    $destPath = $dir . '/' . $filename;

    $saved = $useWebp ? @imagewebp($dstImg, $destPath, 84) : @imagejpeg($dstImg, $destPath, 86);
    imagedestroy($dstImg);
    if (!$saved || !is_file($destPath)) {
        return array('ok' => false, 'status' => 500, 'error' => 'Gagal menyimpan poster banner ke server.');
    }
    @chmod($destPath, 0644);
    tkt_mkt_log('banners', 'INFO', 'Poster banner baru diunggah: ' . $filename . ' (' . filesize($destPath) . ' B)', $user['username'], $config);
    return array(
        'ok'        => true,
        'image_url' => '/assets/banners/' . $filename,
        'filename'  => $filename,
        'bytes'     => (int) filesize($destPath),
    );
}
