<?php
/**
 * TeknoTools — Stateless Signed HMAC Action Token & Same-Origin Verification (PHP 8.3-strict)
 *
 * Tidak bergantung pada $_SESSION /tmp cPanel (kebal garbage collector 24 menit).
 */

declare(strict_types=1);

function tkt_b64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function tkt_b64url_decode(string $data): string|false
{
    $padLen = (4 - (strlen($data) % 4)) % 4;
    $padded = $data . str_repeat('=', $padLen);
    return base64_decode(strtr($padded, '-_', '+/'), true);
}

function tkt_ua_fingerprint(): string
{
    $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 120);
    return substr(hash('sha256', $ua), 0, 16);
}

function tkt_issue_action_token(): string
{
    $ts = time();
    $nonce = bin2hex(random_bytes(8));
    $uaFp = tkt_ua_fingerprint();
    $payload = $ts . '|' . $nonce . '|' . $uaFp;
    $sig = hash_hmac('sha256', $payload, tkt_get_app_key(), true);
    return tkt_b64url_encode($payload) . '.' . tkt_b64url_encode($sig);
}

function tkt_verify_action_token(string $token, int $minAgeSeconds = 2, int $maxAgeSeconds = 7200): array
{
    $parts = explode('.', trim($token));
    if (count($parts) !== 2) {
        return ['ok' => false, 'reason' => 'malformed'];
    }

    $payloadRaw = tkt_b64url_decode($parts[0]);
    $sigRaw = tkt_b64url_decode($parts[1]);
    if ($payloadRaw === false || $sigRaw === false) {
        return ['ok' => false, 'reason' => 'decode_failed'];
    }

    $expectedSig = hash_hmac('sha256', $payloadRaw, tkt_get_app_key(), true);
    if (!hash_equals($expectedSig, $sigRaw)) {
        return ['ok' => false, 'reason' => 'invalid_signature'];
    }

    $segments = explode('|', $payloadRaw);
    if (count($segments) !== 3) {
        return ['ok' => false, 'reason' => 'invalid_payload'];
    }

    $ts = (int) $segments[0];
    $uaFp = $segments[2];
    $age = time() - $ts;

    if (!hash_equals(tkt_ua_fingerprint(), $uaFp)) {
        return ['ok' => false, 'reason' => 'client_mismatch'];
    }
    if ($age < $minAgeSeconds) {
        return ['ok' => false, 'reason' => 'too_fast'];
    }
    if ($age > $maxAgeSeconds) {
        return ['ok' => false, 'reason' => 'expired'];
    }

    return ['ok' => true, 'reason' => 'valid'];
}

function tkt_is_same_origin_request(): bool
{
    $allowedHosts = ['teknotama.com'];
    if (tkt_is_local_dev()) {
        $allowedHosts[] = 'localhost';
        $allowedHosts[] = '127.0.0.1';
        $allowedHosts[] = '[::1]';
    }

    $origin = isset($_SERVER['HTTP_ORIGIN']) ? trim((string) $_SERVER['HTTP_ORIGIN']) : '';
    $referer = isset($_SERVER['HTTP_REFERER']) ? trim((string) $_SERVER['HTTP_REFERER']) : '';

    $checkUrl = $origin !== '' ? $origin : $referer;
    if ($checkUrl === '') {
        return tkt_is_local_dev();
    }

    $host = parse_url($checkUrl, PHP_URL_HOST);
    if (!is_string($host) || $host === '') {
        return false;
    }

    return in_array(strtolower($host), $allowedHosts, true);
}
