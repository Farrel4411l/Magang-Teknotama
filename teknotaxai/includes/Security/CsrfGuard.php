<?php
/**
 * TeknoTaxAI — Stateless HMAC-SHA256 CSRF Token & Same-Origin Guard (PHP 8.3-strict)
 *
 * Kebal terhadap garbage collector session /tmp 24 menit di cPanel.
 */

declare(strict_types=1);

namespace TeknoTaxAI\Security;

final class CsrfGuard
{
    private string $appKey;

    public function __construct(string $appKey)
    {
        $this->appKey = $appKey;
    }

    public function issueToken(?string $userAgent = null, ?int $now = null): string
    {
        $ts = $now ?? time();
        $nonce = bin2hex(random_bytes(8));
        $uaFp = $this->uaFingerprint($userAgent);
        $payload = $ts . '|' . $nonce . '|' . $uaFp;
        $sig = hash_hmac('sha256', $payload, $this->appKey, true);
        return $this->b64urlEncode($payload) . '.' . $this->b64urlEncode($sig);
    }

    /**
     * @return array{ok: bool, reason: string}
     */
    public function verifyToken(
        string $token,
        int $minAgeSeconds = 0,
        int $maxAgeSeconds = 86400,
        ?string $userAgent = null,
        ?int $now = null
    ): array {
        $parts = explode('.', trim($token));
        if (count($parts) !== 2) {
            return ['ok' => false, 'reason' => 'malformed'];
        }

        $payloadRaw = $this->b64urlDecode($parts[0]);
        $sigRaw = $this->b64urlDecode($parts[1]);
        if ($payloadRaw === false || $sigRaw === false) {
            return ['ok' => false, 'reason' => 'decode_failed'];
        }

        $expectedSig = hash_hmac('sha256', $payloadRaw, $this->appKey, true);
        if (!hash_equals($expectedSig, $sigRaw)) {
            return ['ok' => false, 'reason' => 'invalid_signature'];
        }

        $segments = explode('|', $payloadRaw);
        if (count($segments) !== 3 || !ctype_digit($segments[0])) {
            return ['ok' => false, 'reason' => 'invalid_payload'];
        }

        $ts = (int) $segments[0];
        $uaFp = $segments[2];
        $age = ($now ?? time()) - $ts;

        if (!hash_equals($this->uaFingerprint($userAgent), $uaFp)) {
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

    /**
     * Validate Same-Origin using Sec-Fetch-Site, Origin, and Referer headers.
     *
     * @param array<string, mixed> $server
     */
    public function isSameOrigin(array $server, bool $isLocalDev = false): bool
    {
        $secFetchSite = isset($server['HTTP_SEC_FETCH_SITE']) ? strtolower(trim((string) $server['HTTP_SEC_FETCH_SITE'])) : '';
        if ($secFetchSite === 'cross-site') {
            return false;
        }

        $allowedHosts = ['teknotama.com'];
        if ($isLocalDev) {
            $allowedHosts[] = 'localhost';
            $allowedHosts[] = '127.0.0.1';
            $allowedHosts[] = '[::1]';
        }

        $origin = isset($server['HTTP_ORIGIN']) ? trim((string) $server['HTTP_ORIGIN']) : '';
        $referer = isset($server['HTTP_REFERER']) ? trim((string) $server['HTTP_REFERER']) : '';
        $checkUrl = $origin !== '' ? $origin : $referer;

        if ($checkUrl === '') {
            if ($secFetchSite === 'same-origin') {
                return true;
            }
            return $isLocalDev;
        }

        $host = parse_url($checkUrl, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return false;
        }

        return in_array(strtolower($host), $allowedHosts, true);
    }

    /**
     * Send strict no-cache headers for GET /api/csrf.php so tokens are never cached by CDN/browser.
     */
    public static function applyNoStoreHeaders(): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, private');
            header('Pragma: no-cache');
            header('X-Robots-Tag: noindex, nofollow');
            header('X-Content-Type-Options: nosniff');
        }
    }

    private function uaFingerprint(?string $userAgent): string
    {
        $raw = $userAgent ?? (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
        return substr(hash('sha256', substr($raw, 0, 120)), 0, 16);
    }

    private function b64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function b64urlDecode(string $data): string|false
    {
        $padLen = (4 - (strlen($data) % 4)) % 4;
        $padded = $data . str_repeat('=', $padLen);
        return base64_decode(strtr($padded, '-_', '+/'), true);
    }
}
