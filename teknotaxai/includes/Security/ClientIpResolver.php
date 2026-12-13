<?php
/**
 * TeknoTaxAI — Trusted Cloudflare IP & Anti-Spoofing Client IP Resolver (PHP 8.3-strict)
 *
 * Hanya memercayai HTTP_CF_CONNECTING_IP jika trust_cloudflare_proxy = true
 * DAN REMOTE_ADDR terbukti berasal dari daftar CIDR resmi Cloudflare statis.
 */

declare(strict_types=1);

namespace TeknoTaxAI\Security;

final class ClientIpResolver
{
    /** @var string[] */
    private array $ipv4Cidrs;

    /** @var string[] */
    private array $ipv6Cidrs;

    /**
     * @param array{ipv4?: string[], ipv6?: string[]}|null $cidrConfig
     */
    public function __construct(?array $cidrConfig = null)
    {
        if ($cidrConfig === null) {
            $path = TTX_ROOT . '/config/cloudflare_ips.php';
            $cidrConfig = is_file($path) ? require $path : ['ipv4' => [], 'ipv6' => []];
        }
        $this->ipv4Cidrs = array_values(array_map('strval', $cidrConfig['ipv4'] ?? []));
        $this->ipv6Cidrs = array_values(array_map('strval', $cidrConfig['ipv6'] ?? []));
    }

    /**
     * @param array<string, mixed> $server
     */
    public function resolve(array $server, bool $trustCloudflareProxy = false): string
    {
        $remoteRaw = isset($server['REMOTE_ADDR']) ? trim((string) $server['REMOTE_ADDR']) : '';
        $remoteValid = filter_var($remoteRaw, FILTER_VALIDATE_IP) !== false ? $remoteRaw : '0.0.0.0';

        if (!$trustCloudflareProxy || $remoteValid === '0.0.0.0') {
            return $remoteValid;
        }

        if (!$this->isTrustedCloudflareRemote($remoteValid)) {
            return $remoteValid;
        }

        $cfConnectingIp = isset($server['HTTP_CF_CONNECTING_IP']) ? trim((string) $server['HTTP_CF_CONNECTING_IP']) : '';
        if ($cfConnectingIp !== '' && filter_var($cfConnectingIp, FILTER_VALIDATE_IP) !== false) {
            return $cfConnectingIp;
        }

        return $remoteValid;
    }

    public function isTrustedCloudflareRemote(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            foreach ($this->ipv4Cidrs as $cidr) {
                if ($this->ipInCidr($ip, $cidr)) {
                    return true;
                }
            }
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            foreach ($this->ipv6Cidrs as $cidr) {
                if ($this->ipInCidr($ip, $cidr)) {
                    return true;
                }
            }
            return false;
        }

        return false;
    }

    public function ipInCidr(string $ip, string $cidr): bool
    {
        $parts = explode('/', trim($cidr), 2);
        if (count($parts) !== 2) {
            return false;
        }

        [$subnet, $prefixRaw] = $parts;
        if (!ctype_digit($prefixRaw)) {
            return false;
        }
        $prefixLen = (int) $prefixRaw;

        $ipBin = @inet_pton($ip);
        $subnetBin = @inet_pton($subnet);
        if ($ipBin === false || $subnetBin === false) {
            return false;
        }

        $byteLen = strlen($ipBin);
        if ($byteLen !== strlen($subnetBin)) {
            return false;
        }

        $maxBits = $byteLen * 8;
        if ($prefixLen < 0 || $prefixLen > $maxBits) {
            return false;
        }

        $fullBytes = intdiv($prefixLen, 8);
        $remainingBits = $prefixLen % 8;

        if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($subnetBin, 0, $fullBytes)) {
            return false;
        }

        if ($remainingBits > 0) {
            $mask = (0xFF << (8 - $remainingBits)) & 0xFF;
            if ((ord($ipBin[$fullBytes]) & $mask) !== (ord($subnetBin[$fullBytes]) & $mask)) {
                return false;
            }
        }

        return true;
    }

    public function hashIp(string $ip, string $appKey): string
    {
        return hash_hmac('sha256', 'ip|' . $ip, $appKey);
    }
}
