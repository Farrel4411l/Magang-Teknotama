<?php
/**
 * TeknoTaxAI — Optional Cloudflare Turnstile Verifier (PHP 8.3-strict)
 *
 * Aktif hanya bila TURNSTILE_SITE_KEY & TURNSTILE_SECRET_KEY terisi DAN bukan localhost dev.
 * Memakai injectable transport agar unit test berjalan deterministik tanpa panggilan keluar.
 */

declare(strict_types=1);

namespace TeknoTaxAI\Security;

final class TurnstileVerifier
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private string $siteKey;
    private string $secretKey;
    private bool $isLocalDev;

    /** @var callable|null */
    private $transport;

    public function __construct(
        ?string $siteKey = null,
        ?string $secretKey = null,
        ?bool $isLocalDev = null,
        ?callable $transport = null
    ) {
        $this->siteKey = trim($siteKey ?? ttx_secret('TURNSTILE_SITE_KEY', ''));
        $this->secretKey = trim($secretKey ?? ttx_secret('TURNSTILE_SECRET_KEY', ''));
        $this->isLocalDev = $isLocalDev ?? ttx_is_local_dev();
        $this->transport = $transport;
    }

    public function isRequired(): bool
    {
        if ($this->isLocalDev) {
            return false;
        }
        return $this->siteKey !== '' && $this->secretKey !== '';
    }

    /**
     * @return array{ok: bool, bypassed: bool, reason: string}
     */
    public function verify(string $token, string $clientIp = ''): array
    {
        if (!$this->isRequired()) {
            return ['ok' => true, 'bypassed' => true, 'reason' => $this->isLocalDev ? 'local_dev_bypass' : 'turnstile_not_configured'];
        }

        $cleanToken = trim($token);
        if ($cleanToken === '') {
            return ['ok' => false, 'bypassed' => false, 'reason' => 'missing_turnstile_token'];
        }

        $postFields = [
            'secret'   => $this->secretKey,
            'response' => $cleanToken,
        ];
        if ($clientIp !== '' && $clientIp !== '0.0.0.0') {
            $postFields['remoteip'] = $clientIp;
        }

        $resp = $this->executeVerifyRequest($postFields);
        if (($resp['error'] ?? '') !== '' || ($resp['http_status'] ?? 0) !== 200) {
            return ['ok' => false, 'bypassed' => false, 'reason' => 'turnstile_network_error'];
        }

        $decoded = json_decode((string) ($resp['body'] ?? ''), true);
        if (!is_array($decoded) || !($decoded['success'] ?? false)) {
            return ['ok' => false, 'bypassed' => false, 'reason' => 'turnstile_verification_failed'];
        }

        return ['ok' => true, 'bypassed' => false, 'reason' => 'verified'];
    }

    /**
     * @param array<string, string> $postFields
     * @return array{http_status: int, body: string, error: string}
     */
    private function executeVerifyRequest(array $postFields): array
    {
        if (is_callable($this->transport)) {
            $res = ($this->transport)(self::VERIFY_URL, $postFields);
            return [
                'http_status' => (int) ($res['http_status'] ?? 0),
                'body'        => (string) ($res['body'] ?? ''),
                'error'       => (string) ($res['error'] ?? ''),
            ];
        }

        if (!function_exists('curl_init')) {
            return ['http_status' => 0, 'body' => '', 'error' => 'curl_unavailable'];
        }

        $ch = curl_init(self::VERIFY_URL);
        if ($ch === false) {
            return ['http_status' => 0, 'body' => '', 'error' => 'curl_init_failed'];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($postFields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        return [
            'http_status' => $status,
            'body'        => is_string($body) ? $body : '',
            'error'       => $err,
        ];
    }
}
