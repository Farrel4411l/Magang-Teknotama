<?php
/**
 * Tekno AI Marketing - Pure PHP STARTTLS/SSL SMTP Client (PHP 7.2+ & 8.3 Compatible)
 * Mendukung Gmail App Password (smtp.gmail.com:587/465) dan SMTP cPanel @teknotama.com.
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

function tkt_mkt_smtp_read_reply($fp)
{
    $lines = array();
    $code = 0;
    while (!feof($fp)) {
        $line = @fgets($fp, 1024);
        if ($line === false) {
            break;
        }
        $clean = rtrim($line, "\r\n");
        $lines[] = $clean;
        if (preg_match('/^(\d{3})([\s\-])/', $clean, $m)) {
            $code = (int) $m[1];
            if ($m[2] === ' ') {
                break;
            }
        } else {
            break;
        }
    }
    return array('code' => $code, 'text' => implode(' | ', $lines));
}

function tkt_mkt_smtp_expect($fp, $command, $allowedCodes)
{
    if ($command !== null) {
        @fwrite($fp, $command . "\r\n");
    }
    $reply = tkt_mkt_smtp_read_reply($fp);
    if (!in_array($reply['code'], $allowedCodes, true)) {
        return array('ok' => false, 'code' => $reply['code'], 'error' => $reply['text']);
    }
    return array('ok' => true, 'code' => $reply['code'], 'text' => $reply['text']);
}

function tkt_mkt_smtp_encode_header($text)
{
    $clean = str_replace(array("\r", "\n"), ' ', trim((string) $text));
    if ($clean === '') {
        return '';
    }
    if (preg_match('/[^\x20-\x7E]/', $clean)) {
        return '=?UTF-8?B?' . base64_encode($clean) . '?=';
    }
    return $clean;
}

function tkt_mkt_smtp_safe_envelope_email($email)
{
    $clean = preg_replace('/[\x00-\x1F\x7F\s<>",;:\\\\]+/', '', trim((string) $email));
    if ($clean === '' || !filter_var($clean, FILTER_VALIDATE_EMAIL)) {
        return '';
    }
    if (!preg_match('/^[A-Za-z0-9.!#$%&\'*+\/=?^_`{|}~-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+$/', $clean)) {
        return '';
    }
    return $clean;
}

function tkt_mkt_smtp_validate_host($rawHost, $port, $enc)
{
    $p = (int) $port;
    $e = strtolower(trim((string) $enc));
    if ($p !== 465 && $p !== 587) {
        return array('ok' => false, 'error' => 'Port SMTP hanya diizinkan pada port resmi terenkripsi 587 (STARTTLS) atau 465 (SSL/TLS).');
    }
    if ($e !== 'tls' && $e !== 'ssl') {
        return array('ok' => false, 'error' => 'Koneksi SMTP wajib menggunakan enkripsi TLS atau SSL.');
    }

    $host = strtolower(trim((string) $rawHost, ". \t\r\n"));
    if ($host === '' || strlen($host) > 253) {
        return array('ok' => false, 'error' => 'Hostname server SMTP wajib diisi.');
    }
    $blockedHosts = array('localhost', 'localhost.localdomain', 'ip6-localhost', 'metadata.google.internal');
    if (in_array($host, $blockedHosts, true) || preg_match('/\.(local|internal|localhost|lan|home)$/i', $host)) {
        return array('ok' => false, 'error' => 'Host SMTP internal/lokal diblokir oleh proteksi SSRF.');
    }
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return array('ok' => false, 'error' => 'Gunakan nama domain SMTP resmi (mis. smtp.gmail.com), bukan alamat IP mentah.');
    }
    if (!preg_match('/^[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?)+$/', $host)) {
        return array('ok' => false, 'error' => 'Format hostname server SMTP tidak valid.');
    }

    $ipCheckFn = function_exists('tkt_mkt_is_public_ip') ? 'tkt_mkt_is_public_ip' : null;
    $ips = @gethostbynamel($host);
    $resolvedIp = '';
    if (is_array($ips) && !empty($ips)) {
        foreach ($ips as $ip) {
            $okPub = $ipCheckFn ? $ipCheckFn($ip) : (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false);
            if (!$okPub) {
                return array('ok' => false, 'error' => 'Domain SMTP mengarah ke alamat IP privat/lokal dan diblokir.');
            }
        }
        $resolvedIp = $ips[0];
    }

    if (function_exists('dns_get_record')) {
        $aaaa = @dns_get_record($host, DNS_AAAA);
        if (is_array($aaaa)) {
            foreach ($aaaa as $rec) {
                if (!empty($rec['ipv6'])) {
                    $okPub6 = $ipCheckFn ? $ipCheckFn($rec['ipv6']) : (filter_var($rec['ipv6'], FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false);
                    if (!$okPub6) {
                        return array('ok' => false, 'error' => 'Domain SMTP mengarah ke IPv6 privat/lokal dan diblokir.');
                    }
                }
            }
        }
    }

    if ($resolvedIp === '') {
        return array('ok' => false, 'error' => 'Hostname server SMTP tidak dapat di-resolve melalui DNS publik.');
    }

    return array('ok' => true, 'host' => $host, 'port' => $p, 'encryption' => $e, 'ip' => $resolvedIp);
}

function tkt_mkt_smtp_format_address($email, $name)
{
    $safeEmail = tkt_mkt_smtp_safe_envelope_email($email);
    $safeName = preg_replace('/[\x00-\x1F\x7F"<>\\\\,;]+/', '', trim((string) $name));
    if ($safeName === '') {
        return '<' . $safeEmail . '>';
    }
    return tkt_mkt_smtp_encode_header($safeName) . ' <' . $safeEmail . '>';
}

function tkt_mkt_smtp_send($smtpCfg, $message)
{
    if (!function_exists('stream_socket_client')) {
        return array('ok' => false, 'error' => 'stream_socket_client tidak tersedia di server PHP.');
    }

    $rawHost = isset($smtpCfg['host']) ? (string) $smtpCfg['host'] : '';
    $port = isset($smtpCfg['port']) ? (int) $smtpCfg['port'] : 587;
    $enc = isset($smtpCfg['encryption']) ? strtolower(trim((string) $smtpCfg['encryption'])) : 'tls';
    $user = trim((string) (isset($smtpCfg['user']) ? $smtpCfg['user'] : ''));
    $pass = (string) (isset($smtpCfg['pass']) ? $smtpCfg['pass'] : '');

    if (trim($rawHost) === '' || $user === '' || $pass === '') {
        return array('ok' => false, 'error' => 'Konfigurasi host, port, username, atau password SMTP belum lengkap.');
    }

    $netCheck = tkt_mkt_smtp_validate_host($rawHost, $port, $enc);
    if (empty($netCheck['ok'])) {
        return array('ok' => false, 'error' => $netCheck['error']);
    }
    $host = $netCheck['host'];
    $port = $netCheck['port'];
    $enc = $netCheck['encryption'];
    $resolvedIp = $netCheck['ip'];

    $fromEmail = tkt_mkt_smtp_safe_envelope_email(isset($message['from_email']) ? $message['from_email'] : $user);
    $fromName = isset($message['from_name']) ? (string) $message['from_name'] : '';
    $replyToEmail = tkt_mkt_smtp_safe_envelope_email(isset($message['reply_to']) && $message['reply_to'] !== '' ? $message['reply_to'] : $fromEmail);
    $toEmail = tkt_mkt_smtp_safe_envelope_email(isset($message['to_email']) ? $message['to_email'] : '');
    $toName = isset($message['to_name']) ? (string) $message['to_name'] : '';
    $subject = isset($message['subject']) ? (string) $message['subject'] : '';
    $htmlBody = isset($message['html_body']) ? (string) $message['html_body'] : '';

    if ($fromEmail === '' || $toEmail === '') {
        return array('ok' => false, 'error' => 'Alamat email pengirim atau penerima SMTP tidak valid.');
    }
    if ($replyToEmail === '') {
        $replyToEmail = $fromEmail;
    }

    // Koneksi langsung ke IP publik tervalidasi + SNI peer_name asli (anti DNS rebinding & anti port-scan)
    $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $resolvedIp . ':' . $port;
    $ctx = stream_context_create(array(
        'ssl' => array(
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'allow_self_signed' => false,
            'peer_name'         => $host,
            'SNI_enabled'       => true,
        ),
    ));

    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client($remote, $errno, $errstr, 8, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        return array('ok' => false, 'error' => 'Gagal terhubung ke server SMTP ' . $host . ':' . $port . '. Pastikan host & port benar.');
    }
    @stream_set_timeout($fp, 12);

    $closeWith = function ($ok, $errMsg = '') use ($fp) {
        @fclose($fp);
        return $ok ? array('ok' => true, 'mail_sent' => true, 'transport' => 'custom_smtp') : array('ok' => false, 'mail_sent' => false, 'error' => $errMsg);
    };

    $greet = tkt_mkt_smtp_expect($fp, null, array(220));
    if (!$greet['ok']) {
        return $closeWith(false, 'Server SMTP menolak koneksi awal (kode ' . (int) $greet['code'] . ').');
    }

    $ehloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', isset($_SERVER['SERVER_NAME']) ? (string) $_SERVER['SERVER_NAME'] : 'teknotama.com');
    if ($ehloHost === '') {
        $ehloHost = 'teknotama.com';
    }

    $ehlo = tkt_mkt_smtp_expect($fp, 'EHLO ' . $ehloHost, array(250));
    if (!$ehlo['ok']) {
        $ehlo = tkt_mkt_smtp_expect($fp, 'HELO ' . $ehloHost, array(250));
        if (!$ehlo['ok']) {
            return $closeWith(false, 'Jabat tangan EHLO/HELO SMTP ditolak (kode ' . (int) $ehlo['code'] . ').');
        }
    }

    if ($enc === 'tls') {
        $startTls = tkt_mkt_smtp_expect($fp, 'STARTTLS', array(220));
        if (!$startTls['ok']) {
            return $closeWith(false, 'Server SMTP tidak mendukung STARTTLS (kode ' . (int) $startTls['code'] . ').');
        }
        $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
            $cryptoMethod = $cryptoMethod | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        }
        if (!@stream_socket_enable_crypto($fp, true, $cryptoMethod)) {
            return $closeWith(false, 'Negosiasi enkripsi TLS ke server SMTP gagal.');
        }
        $ehlo2 = tkt_mkt_smtp_expect($fp, 'EHLO ' . $ehloHost, array(250));
        if (!$ehlo2['ok']) {
            return $closeWith(false, 'EHLO ulang pasca-TLS gagal (kode ' . (int) $ehlo2['code'] . ').');
        }
    }

    $auth = tkt_mkt_smtp_expect($fp, 'AUTH LOGIN', array(334));
    if (!$auth['ok']) {
        return $closeWith(false, 'Autentikasi AUTH LOGIN ditolak server SMTP (kode ' . (int) $auth['code'] . ').');
    }
    $userResp = tkt_mkt_smtp_expect($fp, base64_encode($user), array(334));
    if (!$userResp['ok']) {
        return $closeWith(false, 'Username SMTP ditolak server (kode ' . (int) $userResp['code'] . ').');
    }
    $passResp = tkt_mkt_smtp_expect($fp, base64_encode($pass), array(235));
    if (!$passResp['ok']) {
        $hint = (stripos($host, 'gmail') !== false)
            ? ' Gunakan 16-digit Google App Password (bukan password login Google biasa).'
            : '';
        return $closeWith(false, 'Login SMTP gagal (kode ' . (int) $passResp['code'] . ', cek username/password).' . $hint);
    }

    $mailFrom = tkt_mkt_smtp_expect($fp, 'MAIL FROM:<' . $fromEmail . '>', array(250));
    if (!$mailFrom['ok']) {
        return $closeWith(false, 'Perintah MAIL FROM ditolak server SMTP (kode ' . (int) $mailFrom['code'] . ').');
    }
    $rcptTo = tkt_mkt_smtp_expect($fp, 'RCPT TO:<' . $toEmail . '>', array(250, 251));
    if (!$rcptTo['ok']) {
        return $closeWith(false, 'Alamat penerima ditolak server SMTP (kode ' . (int) $rcptTo['code'] . ').');
    }
    $dataReady = tkt_mkt_smtp_expect($fp, 'DATA', array(354));
    if (!$dataReady['ok']) {
        return $closeWith(false, 'Perintah DATA SMTP ditolak (kode ' . (int) $dataReady['code'] . ').');
    }

    $atDomain = substr(strrchr($fromEmail, '@') ?: '@teknotama.com', 1);
    $msgId = '<tkt.' . date('YmdHis') . '.' . bin2hex(random_bytes(5)) . '@' . $atDomain . '>';
    $headers = array(
        'Date: ' . date('r'),
        'Message-ID: ' . $msgId,
        'From: ' . tkt_mkt_smtp_format_address($fromEmail, $fromName),
        'Reply-To: ' . tkt_mkt_smtp_format_address($replyToEmail, $fromName),
        'To: ' . tkt_mkt_smtp_format_address($toEmail, $toName),
        'Subject: ' . tkt_mkt_smtp_encode_header($subject),
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    );

    $encodedBody = rtrim(chunk_split(base64_encode($htmlBody), 76, "\r\n"));
    $rawData = implode("\r\n", $headers) . "\r\n\r\n" . $encodedBody;
    $rawData = preg_replace('/^\./m', '..', $rawData);

    @fwrite($fp, $rawData . "\r\n.\r\n");
    $sentReply = tkt_mkt_smtp_read_reply($fp);
    @fwrite($fp, "QUIT\r\n");

    if ((int) $sentReply['code'] !== 250) {
        return $closeWith(false, 'Pengiriman data email SMTP gagal (kode ' . (int) $sentReply['code'] . ').');
    }
    return $closeWith(true);
}
