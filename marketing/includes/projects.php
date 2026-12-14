<?php
/**
 * Tekno AI Marketing - Project/Site Normalization, Timeline Log, Protected File Uploads & In-Page Link Embeds
 * Compatible with PHP 7.2+ and PHP 8.3+ (ea-php83).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

function tkt_mkt_allowed_statuses()
{
    return array(
        'New Lead',
        'Contacted',
        'Meeting / Site Visit',
        'Quotation',
        'Won / Instalasi',
        'Dokumentasi & Selesai',
        'Stuck / Lost',
    );
}

function tkt_mkt_normalize_status($status)
{
    $raw = trim((string) $status);
    $legacyMap = array(
        'Site Survey' => 'Meeting / Site Visit',
        'Won'         => 'Won / Instalasi',
        'Lost'        => 'Stuck / Lost',
    );
    if (isset($legacyMap[$raw])) {
        return $legacyMap[$raw];
    }
    if (in_array($raw, tkt_mkt_allowed_statuses(), true)) {
        return $raw;
    }
    return 'New Lead';
}

function tkt_mkt_is_won_status($status)
{
    $norm = tkt_mkt_normalize_status($status);
    return $norm === 'Won / Instalasi' || $norm === 'Dokumentasi & Selesai';
}

function tkt_mkt_is_closed_status($status)
{
    $norm = tkt_mkt_normalize_status($status);
    return $norm === 'Dokumentasi & Selesai' || $norm === 'Stuck / Lost';
}

function tkt_mkt_normalize_lead($lead)
{
    if (!is_array($lead)) {
        $lead = array();
    }

    $status = tkt_mkt_normalize_status(isset($lead['status']) ? $lead['status'] : 'New Lead');
    $clientType = isset($lead['client_type']) && $lead['client_type'] === 'Existing Partner'
        ? 'Existing Partner'
        : 'New Candidate';
    $scheme = isset($lead['project_scheme']) && $lead['project_scheme'] === 'Jasa Pasang Saja'
        ? 'Jasa Pasang Saja'
        : 'Turnkey A-Z';
    $branches = isset($lead['branch_count']) ? (int) $lead['branch_count'] : 1;
    if ($branches < 1) {
        $branches = 1;
    }
    if ($branches > 999) {
        $branches = 999;
    }

    $rawChecklist = isset($lead['checklist']) && is_array($lead['checklist']) ? $lead['checklist'] : array();
    $checklist = array(
        'followed_up'     => !empty($rawChecklist['followed_up']),
        'meeting_done'    => !empty($rawChecklist['meeting_done']),
        'site_visit_done' => !empty($rawChecklist['site_visit_done']),
        'docs_complete'   => !empty($rawChecklist['docs_complete']),
    );

    $timeline = isset($lead['timeline']) && is_array($lead['timeline']) ? array_values($lead['timeline']) : array();
    $attachments = isset($lead['attachments']) && is_array($lead['attachments']) ? array_values($lead['attachments']) : array();

    $lead['lead_id'] = isset($lead['lead_id']) ? (string) $lead['lead_id'] : '';
    $lead['created_at'] = isset($lead['created_at']) ? (string) $lead['created_at'] : date('Y-m-d H:i:s');
    $lead['source'] = isset($lead['source']) && $lead['source'] !== '' ? (string) $lead['source'] : 'manual';
    $lead['client_type'] = $clientType;
    $lead['company_name'] = isset($lead['company_name']) ? (string) $lead['company_name'] : '';
    $lead['site_name'] = isset($lead['site_name']) ? (string) $lead['site_name'] : '';
    $lead['site_address'] = isset($lead['site_address']) ? (string) $lead['site_address'] : '';
    $lead['branch_count'] = $branches;
    $lead['project_scheme'] = $scheme;
    $lead['pic_name'] = isset($lead['pic_name']) ? (string) $lead['pic_name'] : 'Bapak/Ibu';
    $lead['assigned_to'] = isset($lead['assigned_to']) ? (string) $lead['assigned_to'] : '';
    $lead['email'] = isset($lead['email']) ? (string) $lead['email'] : '';
    $lead['whatsapp'] = isset($lead['whatsapp']) ? (string) $lead['whatsapp'] : '';
    $lead['location'] = isset($lead['location']) ? (string) $lead['location'] : 'Jabodetabek';
    $lead['service_category'] = isset($lead['service_category']) ? (string) $lead['service_category'] : 'Fiber Optic & LAN Cat6/Cat6A';
    $lead['boq_summary'] = isset($lead['boq_summary']) ? (string) $lead['boq_summary'] : '';
    $lead['status'] = $status;
    $lead['blocker_reason'] = isset($lead['blocker_reason']) ? (string) $lead['blocker_reason'] : '';
    $lead['next_followup_at'] = isset($lead['next_followup_at']) ? (string) $lead['next_followup_at'] : '';
    $lead['last_contact_at'] = isset($lead['last_contact_at']) ? (string) $lead['last_contact_at'] : '';
    $lead['closed_at'] = isset($lead['closed_at']) ? (string) $lead['closed_at'] : '';
    $lead['notes'] = isset($lead['notes']) ? (string) $lead['notes'] : '';
    $lead['last_wa_draft'] = isset($lead['last_wa_draft']) ? (string) $lead['last_wa_draft'] : '';
    $lead['ai_score'] = isset($lead['ai_score']) ? (string) $lead['ai_score'] : 'Medium';
    $lead['score_numeric'] = isset($lead['score_numeric']) ? (int) $lead['score_numeric'] : 50;
    $lead['ai_draft'] = (isset($lead['ai_draft']) && is_array($lead['ai_draft'])) ? $lead['ai_draft'] : null;
    $lead['checklist'] = $checklist;
    $lead['timeline'] = $timeline;
    $lead['attachments'] = $attachments;

    return $lead;
}

function tkt_mkt_make_timeline_entry($actor, $type, $statusTo, $reason, $nextStep)
{
    $allowedTypes = array('status_change', 'site_visit', 'followup', 'meeting', 'blocker', 'doc_upload', 'install_update');
    $cleanType = in_array($type, $allowedTypes, true) ? $type : 'followup';

    return array(
        'entry_id'   => 'TL-' . date('YmdHis') . '-' . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 4)),
        'created_at' => date('Y-m-d H:i:s'),
        'actor'      => tkt_mkt_clean_text($actor !== '' ? $actor : 'tim', 60),
        'type'       => $cleanType,
        'status_to'  => $statusTo !== '' ? tkt_mkt_normalize_status($statusTo) : '',
        'reason'     => tkt_mkt_clean_multiline($reason, 700),
        'next_step'  => tkt_mkt_clean_text($nextStep, 240),
    );
}

function tkt_mkt_append_timeline(&$lead, $entry)
{
    if (!isset($lead['timeline']) || !is_array($lead['timeline'])) {
        $lead['timeline'] = array();
    }
    array_unshift($lead['timeline'], $entry);
    if (count($lead['timeline']) > 80) {
        $lead['timeline'] = array_slice($lead['timeline'], 0, 80);
    }
}

function tkt_mkt_safe_lead_folder($leadId)
{
    $clean = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $leadId);
    if (strlen($clean) < 3 || strlen($clean) > 48) {
        return '';
    }
    return $clean;
}

function tkt_mkt_uploads_base_dir()
{
    $base = dirname(__DIR__) . '/data/uploads';
    if (function_exists('tkt_mkt_ensure_deny_htaccess')) {
        tkt_mkt_ensure_deny_htaccess($base);
        return $base;
    }
    if (!is_dir($base)) {
        @mkdir($base, 0755, true);
    }
    $ht = $base . '/.htaccess';
    if (!is_file($ht)) {
        $rules = "Options -Indexes -ExecCGI\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";
        @file_put_contents($ht, $rules, LOCK_EX);
    }
    return $base;
}

function tkt_mkt_detect_mime($tmpFile)
{
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = @finfo_file($finfo, $tmpFile);
            @finfo_close($finfo);
            if (is_string($mime) && $mime !== '') {
                return strtolower(trim($mime));
            }
        }
    }
    if (function_exists('mime_content_type')) {
        $mime = @mime_content_type($tmpFile);
        if (is_string($mime) && $mime !== '') {
            return strtolower(trim($mime));
        }
    }

    // Strict binary magic-bytes fallback (tidak pernah percaya ekstensi/header browser)
    $fp = @fopen($tmpFile, 'rb');
    if (!$fp) {
        return '';
    }
    $head = (string) fread($fp, 16);
    fclose($fp);
    if (strlen($head) < 4) {
        return '';
    }
    if (substr($head, 0, 3) === "\xFF\xD8\xFF") {
        return 'image/jpeg';
    }
    if (substr($head, 0, 8) === "\x89PNG\r\n\x1A\n") {
        return 'image/png';
    }
    if (strlen($head) >= 12 && substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP') {
        return 'image/webp';
    }
    if (substr($head, 0, 5) === '%PDF-') {
        return 'application/pdf';
    }
    if (strlen($head) >= 8 && substr($head, 4, 4) === 'ftyp') {
        return 'video/mp4';
    }
    if (substr($head, 0, 4) === "\x1A\x45\xDF\xA3") {
        return 'video/webm';
    }
    return '';
}

function tkt_mkt_validate_and_store_upload($leadId, $fileInfo, $title, $caption, $actor)
{
    $safeLead = tkt_mkt_safe_lead_folder($leadId);
    if ($safeLead === '') {
        return array('ok' => false, 'error' => 'ID proyek tidak valid untuk penyimpanan dokumen.');
    }
    if (!is_array($fileInfo) || !isset($fileInfo['error'])) {
        return array('ok' => false, 'error' => 'File tidak ditemukan pada permintaan upload.');
    }

    $errCode = (int) $fileInfo['error'];
    if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
        return array('ok' => false, 'error' => 'Ukuran file melebihi batas server hosting. Kompres file atau gunakan opsi Tempel Link Google Drive untuk video panjang.');
    }
    if ($errCode !== UPLOAD_ERR_OK) {
        return array('ok' => false, 'error' => 'Upload gagal (kode error PHP: ' . $errCode . ').');
    }

    $tmpName = isset($fileInfo['tmp_name']) ? (string) $fileInfo['tmp_name'] : '';
    if ($tmpName === '' || !is_file($tmpName)) {
        return array('ok' => false, 'error' => 'File sementara tidak ditemukan.');
    }

    $size = isset($fileInfo['size']) ? (int) $fileInfo['size'] : (int) @filesize($tmpName);
    if ($size <= 0) {
        return array('ok' => false, 'error' => 'File kosong tidak dapat diunggah.');
    }

    $mime = tkt_mkt_detect_mime($tmpName);
    $allowedMimes = array(
        'image/jpeg'      => array('ext' => 'jpg',  'kind' => 'image', 'max_bytes' => 5242880),
        'image/png'       => array('ext' => 'png',  'kind' => 'image', 'max_bytes' => 5242880),
        'image/webp'      => array('ext' => 'webp', 'kind' => 'image', 'max_bytes' => 5242880),
        'application/pdf' => array('ext' => 'pdf',  'kind' => 'pdf',   'max_bytes' => 5242880),
        'video/mp4'       => array('ext' => 'mp4',  'kind' => 'video', 'max_bytes' => 10485760),
        'video/webm'      => array('ext' => 'webm', 'kind' => 'video', 'max_bytes' => 10485760),
    );

    if (!isset($allowedMimes[$mime])) {
        return array(
            'ok'    => false,
            'error' => 'Format file tidak didukung (' . ($mime !== '' ? $mime : 'tidak dikenal') . '). Gunakan foto JPG/PNG/WebP (maks 5 MB), PDF BAST (maks 5 MB), atau video pendek MP4/WebM (maks 10 MB).',
        );
    }

    $rule = $allowedMimes[$mime];
    if ($size > $rule['max_bytes']) {
        $mb = round($rule['max_bytes'] / 1048576);
        return array(
            'ok'    => false,
            'error' => 'Ukuran file terlalu besar untuk tipe ' . strtoupper($rule['kind']) . ' (maksimal ' . $mb . ' MB). Untuk video panjang, unggah ke Google Drive lalu tempel linknya agar tetap bisa di-preview di sini.',
        );
    }

    // Validasi tambahan khusus gambar agar file teks/skrip yang menyamar tidak lolos
    if ($rule['kind'] === 'image' && function_exists('getimagesize')) {
        $imgInfo = @getimagesize($tmpName);
        if ($imgInfo === false) {
            return array('ok' => false, 'error' => 'File gambar tidak valid atau korup.');
        }
    }

    $baseDir = tkt_mkt_uploads_base_dir();
    $leadDir = $baseDir . '/' . $safeLead;
    if (!is_dir($leadDir)) {
        @mkdir($leadDir, 0755, true);
    }

    $docId = tkt_mkt_new_id('DOC');
    $randHex = bin2hex(random_bytes(4));
    $storedName = $docId . '-' . $randHex . '.' . $rule['ext'];
    $destPath = $leadDir . '/' . $storedName;

    $moved = false;
    if (is_uploaded_file($tmpName)) {
        $moved = @move_uploaded_file($tmpName, $destPath);
    } else {
        $moved = @rename($tmpName, $destPath) || @copy($tmpName, $destPath);
    }

    if (!$moved || !is_file($destPath)) {
        return array('ok' => false, 'error' => 'Gagal menyimpan file di server. Periksa izin tulis folder data/uploads/.');
    }

    $origName = isset($fileInfo['name']) ? tkt_mkt_clean_text(basename((string) $fileInfo['name']), 120) : $storedName;
    $cleanTitle = tkt_mkt_clean_text($title, 120);
    if ($cleanTitle === '') {
        $cleanTitle = $origName;
    }

    $attachment = array(
        'doc_id'       => $docId,
        'kind'         => $rule['kind'],
        'provider'     => 'Server Upload',
        'preview_mode' => $rule['kind'],
        'title'        => $cleanTitle,
        'caption'      => tkt_mkt_clean_text($caption, 300),
        'filename'     => $storedName,
        'orig_name'    => $origName,
        'mime'         => $mime,
        'size_bytes'   => $size,
        'external_url' => '',
        'embed_url'    => '',
        'uploaded_by'  => tkt_mkt_clean_text($actor, 60),
        'uploaded_at'  => date('Y-m-d H:i:s'),
    );

    return array('ok' => true, 'attachment' => $attachment);
}

function tkt_mkt_parse_embed_link($rawUrl)
{
    $url = trim((string) $rawUrl);
    if ($url === '' || strlen($url) > 1000) {
        return array('ok' => false, 'error' => 'URL link dokumentasi wajib diisi.');
    }
    if (preg_match('#^(javascript|data|vbscript|file):#i', $url)) {
        return array('ok' => false, 'error' => 'Skema tautan tidak diizinkan untuk keamanan.');
    }
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . ltrim($url, '/');
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return array('ok' => false, 'error' => 'Format URL tidak valid. Pastikan diawali https://.');
    }

    $parts = parse_url($url);
    $scheme = isset($parts['scheme']) ? strtolower($parts['scheme']) : '';
    $host = isset($parts['host']) ? strtolower(trim($parts['host'], '.')) : '';
    if ($scheme !== 'https' || $host === '') {
        return array('ok' => false, 'error' => 'Hanya tautan HTTPS publik yang diizinkan untuk keamanan dokumentasi.');
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
        return array('ok' => false, 'error' => 'Tautan dengan kredensial tersemat tidak diizinkan.');
    }
    if ($host === 'localhost' || $host === '127.0.0.1' || filter_var($host, FILTER_VALIDATE_IP) || preg_match('/\.(local|internal|localhost|lan|home)$/i', $host)) {
        return array('ok' => false, 'error' => 'Host internal/lokal atau IP mentah tidak diizinkan untuk link dokumentasi.');
    }

    $ips = @gethostbynamel($host);
    if (is_array($ips)) {
        foreach ($ips as $ip) {
            $okPub = function_exists('tkt_mkt_is_public_ip') ? tkt_mkt_is_public_ip($ip) : (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false);
            if (!$okPub) {
                return array('ok' => false, 'error' => 'Host tautan mengarah ke IP privat/lokal dan diblokir.');
            }
        }
    }

    $embedUrl = '';
    $previewMode = 'external';
    $provider = 'External Link';

    // 1. Google Drive File (/file/d/<ID>, /open?id=<ID>, /uc?id=<ID>)
    if ($host === 'drive.google.com') {
        if (preg_match('#/drive/(?:u/\d+/)?folders/([a-zA-Z0-9_-]{10,})#', $url, $m)) {
            $embedUrl = 'https://drive.google.com/embeddedfolderview?id=' . $m[1] . '#grid';
            $previewMode = 'iframe';
            $provider = 'Google Drive Folder';
        } elseif (preg_match('#/file/d/([a-zA-Z0-9_-]{10,})#', $url, $m)) {
            $embedUrl = 'https://drive.google.com/file/d/' . $m[1] . '/preview';
            $previewMode = 'iframe';
            $provider = 'Google Drive';
        } else {
            $qStr = isset($parts['query']) ? $parts['query'] : '';
            $qParams = array();
            parse_str($qStr, $qParams);
            if (!empty($qParams['id']) && preg_match('/^[a-zA-Z0-9_-]{10,}$/', (string) $qParams['id'])) {
                $embedUrl = 'https://drive.google.com/file/d/' . $qParams['id'] . '/preview';
                $previewMode = 'iframe';
                $provider = 'Google Drive';
            }
        }
    }

    // 2. Google Docs / Sheets / Slides
    if ($embedUrl === '' && $host === 'docs.google.com') {
        if (preg_match('#/(document|spreadsheets|presentation)/d/([a-zA-Z0-9_-]{10,})#', $url, $m)) {
            $embedUrl = 'https://docs.google.com/' . $m[1] . '/d/' . $m[2] . '/preview';
            $previewMode = 'iframe';
            $provider = 'Google ' . ucfirst($m[1]);
        }
    }

    // 3. YouTube / youtu.be / Shorts
    if ($embedUrl === '' && preg_match('/(^|\.)(youtube\.com|youtu\.be)$/i', $host)) {
        $ytId = '';
        if ($host === 'youtu.be' && preg_match('#^/([a-zA-Z0-9_-]{11})#', isset($parts['path']) ? $parts['path'] : '', $m)) {
            $ytId = $m[1];
        } elseif (preg_match('#/(?:embed|shorts|live)/([a-zA-Z0-9_-]{11})#', isset($parts['path']) ? $parts['path'] : '', $m)) {
            $ytId = $m[1];
        } else {
            $qParams = array();
            parse_str(isset($parts['query']) ? $parts['query'] : '', $qParams);
            if (!empty($qParams['v']) && preg_match('/^[a-zA-Z0-9_-]{11}$/', (string) $qParams['v'])) {
                $ytId = $qParams['v'];
            }
        }
        if ($ytId !== '') {
            $embedUrl = 'https://www.youtube-nocookie.com/embed/' . $ytId;
            $previewMode = 'iframe';
            $provider = 'YouTube';
        }
    }

    // 4. Loom / Vimeo
    if ($embedUrl === '' && preg_match('/(^|\.)loom\.com$/i', $host) && preg_match('#/(?:share|embed)/([a-zA-Z0-9]{16,})#', isset($parts['path']) ? $parts['path'] : '', $m)) {
        $embedUrl = 'https://www.loom.com/embed/' . $m[1];
        $previewMode = 'iframe';
        $provider = 'Loom Video';
    }
    if ($embedUrl === '' && preg_match('/(^|\.)vimeo\.com$/i', $host) && preg_match('#/(\d{6,})#', isset($parts['path']) ? $parts['path'] : '', $m)) {
        $embedUrl = 'https://player.vimeo.com/video/' . $m[1];
        $previewMode = 'iframe';
        $provider = 'Vimeo';
    }

    // 5. Direct image / video / external HTTPS links (PDF & web sembarang tidak pernah di-frame inline)
    $pathLower = strtolower(isset($parts['path']) ? $parts['path'] : '');
    if ($embedUrl === '') {
        if (preg_match('/\.(jpe?g|png|webp|gif)$/', $pathLower)) {
            $embedUrl = $url;
            $previewMode = 'external';
            $provider = 'Direct Image';
        } elseif (preg_match('/\.(mp4|webm)$/', $pathLower)) {
            $embedUrl = $url;
            $previewMode = 'external';
            $provider = 'Direct Video';
        } elseif (preg_match('/\.pdf$/', $pathLower)) {
            $embedUrl = $url;
            $previewMode = 'external';
            $provider = 'PDF Link';
        } else {
            $embedUrl = $url;
            $previewMode = 'external';
            $provider = 'Web Link';
        }
    }

    return array(
        'ok'           => true,
        'external_url' => $url,
        'embed_url'    => $embedUrl,
        'preview_mode' => $previewMode,
        'provider'     => $provider,
    );
}

function tkt_mkt_delete_attachment_file($leadId, $filename)
{
    $safeLead = tkt_mkt_safe_lead_folder($leadId);
    $safeFile = basename((string) $filename);
    if ($safeLead === '' || $safeFile === '' || $safeFile === '.' || $safeFile === '..') {
        return;
    }
    $path = dirname(__DIR__) . '/data/uploads/' . $safeLead . '/' . $safeFile;
    if (is_file($path)) {
        @unlink($path);
    }
}

function tkt_mkt_cleanup_empty_lead_upload_dir($leadId)
{
    $safeLead = tkt_mkt_safe_lead_folder($leadId);
    if ($safeLead === '') {
        return;
    }
    $dir = dirname(__DIR__) . '/data/uploads/' . $safeLead;
    if (!is_dir($dir)) {
        return;
    }
    $entries = @scandir($dir);
    if (!is_array($entries)) {
        return;
    }
    foreach ($entries as $ent) {
        if ($ent !== '.' && $ent !== '..') {
            return;
        }
    }
    @rmdir($dir);
}

function tkt_mkt_stream_attachment($leadId, $attachment, $forceDownload)
{
    $safeLead = tkt_mkt_safe_lead_folder($leadId);
    $safeFile = isset($attachment['filename']) ? basename((string) $attachment['filename']) : '';
    if ($safeLead === '' || $safeFile === '') {
        http_response_code(404);
        exit('File not found');
    }

    $path = dirname(__DIR__) . '/data/uploads/' . $safeLead . '/' . $safeFile;
    if (!is_file($path) || !is_readable($path)) {
        http_response_code(404);
        exit('File not found');
    }

    $size = (int) filesize($path);
    $mime = isset($attachment['mime']) && $attachment['mime'] !== '' ? (string) $attachment['mime'] : 'application/octet-stream';
    $allowedStreamMimes = array('image/jpeg', 'image/png', 'image/webp', 'application/pdf', 'video/mp4', 'video/webm');
    if (!in_array($mime, $allowedStreamMimes, true)) {
        $mime = 'application/octet-stream';
    }

    $dispName = isset($attachment['orig_name']) && $attachment['orig_name'] !== ''
        ? preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) $attachment['orig_name'])
        : $safeFile;
    if ($mime === 'application/octet-stream') {
        $forceDownload = true;
    }
    $dispType = $forceDownload ? 'attachment' : 'inline';

    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: no-referrer');
    header('Cross-Origin-Resource-Policy: same-origin');
    if ($mime === 'application/pdf') {
        header("Content-Security-Policy: default-src 'none'; script-src 'none'; object-src 'self'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'");
    } elseif (strpos($mime, 'image/') === 0 || strpos($mime, 'video/') === 0) {
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; media-src 'self'; frame-ancestors 'self'; sandbox");
    } else {
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; sandbox");
    }
    header('Cache-Control: private, max-age=300');
    header('Content-Type: ' . $mime);
    header('Content-Disposition: ' . $dispType . '; filename="' . $dispName . '"');
    header('Accept-Ranges: bytes');

    if ($size <= 0) {
        http_response_code(200);
        header('Content-Length: 0');
        exit;
    }

    $start = 0;
    $end = $size - 1;
    $status = 200;

    if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/i', (string) $_SERVER['HTTP_RANGE'], $m)) {
        $reqStart = $m[1] !== '' ? (int) $m[1] : 0;
        $reqEnd = $m[2] !== '' ? (int) $m[2] : ($size - 1);
        if ($reqStart > $end || $reqStart > $reqEnd || $reqEnd >= $size) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            exit;
        }
        $start = $reqStart;
        $end = $reqEnd;
        $status = 206;
        header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
    }

    $length = ($end - $start) + 1;
    http_response_code($status);
    header('Content-Length: ' . $length);

    $fp = @fopen($path, 'rb');
    if (!$fp) {
        http_response_code(500);
        exit;
    }
    if ($start > 0) {
        fseek($fp, $start);
    }
    $remaining = $length;
    while ($remaining > 0 && !feof($fp)) {
        $chunkSize = min(65536, $remaining);
        $buf = fread($fp, $chunkSize);
        if ($buf === false) {
            break;
        }
        echo $buf;
        $remaining -= strlen($buf);
        if (connection_status() !== CONNECTION_NORMAL) {
            break;
        }
    }
    fclose($fp);
    exit;
}
