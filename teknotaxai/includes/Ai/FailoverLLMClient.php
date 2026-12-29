<?php
/**
 * TeknoTaxAI — Stateless Ordered Multi-Provider LLM Failover Client (PHP 8.3-strict)
 *
 * Implements ADR-006:
 * - Rantai terurut ramping tanpa circuit-breaker SQLite:
 *   Tier 0 (Legacy LLM_* opsional) -> Tier 1 (Groq) -> Tier 2 (Gemini OpenAI-compat) -> Tier 3 (OpenRouter)
 * - Batas anggaran waktu total (LLM_TOTAL_BUDGET_SECONDS, default 18s) agar proses LSAPI cPanel selalu < 20s
 * - Mendukung Verifier-Triggered Failover via chatJsonWithVerifier()
 * - Menjumlahkan tokens_used lintas seluruh percobaan demi akuntansi FinOps bebas bocor
 */

declare(strict_types=1);

namespace TeknoTaxAI\Ai;

final class FailoverLLMClient implements LLMClientInterface
{
    /**
     * @var array<int, array{
     *     name: string,
     *     client: LLMClientInterface,
     *     max_timeout: int,
     *     connect_timeout: int
     * }>
     */
    private array $entries = [];
    private int $totalBudgetSeconds;
    private int $minRemainingSeconds;
    /** @var callable */
    private $clock;
    /** @var callable */
    private $logger;

    /**
     * @param array<int, array{
     *     name?: string,
     *     client?: LLMClientInterface,
     *     max_timeout?: int,
     *     connect_timeout?: int
     * }> $providers
     */
    public function __construct(
        array $providers = [],
        int $totalBudgetSeconds = 18,
        int $minRemainingSeconds = 4,
        ?callable $clock = null,
        ?callable $logger = null
    ) {
        $this->totalBudgetSeconds = max(8, min(20, $totalBudgetSeconds));
        $this->minRemainingSeconds = max(3, min(6, $minRemainingSeconds));
        $this->clock = $clock ?? static fn (): float => microtime(true);
        $this->logger = $logger ?? static function (string $line): void {
            if (PHP_SAPI !== 'cli') {
                error_log($line);
            }
        };

        foreach ($providers as $entry) {
            $client = $entry['client'] ?? null;
            if (!$client instanceof LLMClientInterface || !$client->isConfigured()) {
                continue;
            }
            $name = strtolower(trim((string) ($entry['name'] ?? 'custom')));
            $maxTimeout = (int) ($entry['max_timeout'] ?? ($client instanceof OpenAICompatibleClient ? $client->getTimeoutSeconds() : 10));
            $connectTimeout = (int) ($entry['connect_timeout'] ?? ($client instanceof OpenAICompatibleClient ? $client->getConnectTimeoutSeconds() : 4));

            $this->entries[] = [
                'name'            => $name !== '' ? $name : 'custom',
                'client'          => $client,
                'max_timeout'     => max(4, min(20, $maxTimeout)),
                'connect_timeout' => max(2, min(5, $connectTimeout)),
            ];
        }
    }

    public static function fromSecrets(?callable $transport = null, ?callable $clock = null, ?callable $logger = null): self
    {
        $keys = [
            'LLM_TOTAL_BUDGET_SECONDS',
            'LLM_BASE_URL',
            'LLM_API_KEY',
            'LLM_MODEL',
            'LLM_TIMEOUT_SECONDS',
            'LLM_JSON_MODE',
            'GROQ_API_KEY',
            'GROQ_MODEL',
            'GROQ_BASE_URL',
            'GROQ_TIMEOUT_SECONDS',
            'GROQ_JSON_MODE',
            'GEMINI_API_KEY',
            'GEMINI_MODEL',
            'GEMINI_BASE_URL',
            'GEMINI_TIMEOUT_SECONDS',
            'GEMINI_JSON_MODE',
            'OPENROUTER_API_KEY',
            'OPENROUTER_MODEL',
            'OPENROUTER_BASE_URL',
            'OPENROUTER_TIMEOUT_SECONDS',
            'OPENROUTER_JSON_MODE',
            'CURL_CA_BUNDLE',
        ];

        $cfg = [];
        foreach ($keys as $k) {
            $cfg[$k] = ttx_secret($k, '');
        }

        return self::fromConfig($cfg, $transport, $clock, $logger);
    }

    /**
     * Build ordered failover chain from config associative array (supports offline testing without env mutation).
     *
     * @param array<string, mixed> $cfg
     */
    public static function fromConfig(array $cfg, ?callable $transport = null, ?callable $clock = null, ?callable $logger = null): self
    {
        $val = static fn (string $k, string $default = ''): string => isset($cfg[$k]) && trim((string) $cfg[$k]) !== ''
            ? trim((string) $cfg[$k])
            : $default;

        $totalBudget = (int) $val('LLM_TOTAL_BUDGET_SECONDS', '18');
        $caBundle = ttx_is_local_dev() ? $val('CURL_CA_BUNDLE', '') : '';
        $caArg = $caBundle !== '' ? $caBundle : null;

        $entries = [];

        // Tier 0: Legacy v1.0.0 single-provider override (zero breaking change)
        $legacyUrl = $val('LLM_BASE_URL');
        $legacyKey = $val('LLM_API_KEY');
        $legacyModel = $val('LLM_MODEL');
        if ($legacyUrl !== '' && $legacyKey !== '' && $legacyModel !== '') {
            $legacyTimeout = max(5, min(20, (int) $val('LLM_TIMEOUT_SECONDS', '12')));
            $entries[] = [
                'name'            => 'custom',
                'max_timeout'     => $legacyTimeout,
                'connect_timeout' => 4,
                'client'          => new OpenAICompatibleClient(
                    $legacyUrl,
                    $legacyKey,
                    $legacyModel,
                    $legacyTimeout,
                    $transport,
                    'custom',
                    self::parseBool($cfg['LLM_JSON_MODE'] ?? null, true),
                    [],
                    4,
                    $caArg
                ),
            ];
        }

        // Tier 1: Primary — Groq
        $groqKey = $val('GROQ_API_KEY');
        if ($groqKey !== '') {
            $groqTimeout = max(4, min(15, (int) $val('GROQ_TIMEOUT_SECONDS', '11')));
            $entries[] = [
                'name'            => 'groq',
                'max_timeout'     => $groqTimeout,
                'connect_timeout' => 4,
                'client'          => new OpenAICompatibleClient(
                    $val('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),
                    $groqKey,
                    $val('GROQ_MODEL', 'qwen/qwen3.8-27b'),
                    $groqTimeout,
                    $transport,
                    'groq',
                    self::parseBool($cfg['GROQ_JSON_MODE'] ?? null, true),
                    [],
                    4,
                    $caArg
                ),
            ];
        }

        // Tier 2: Secondary — Google AI Studio Gemini OpenAI-Compatible Endpoint
        $geminiKey = $val('GEMINI_API_KEY');
        if ($geminiKey !== '') {
            $geminiTimeout = max(4, min(15, (int) $val('GEMINI_TIMEOUT_SECONDS', '10')));
            $entries[] = [
                'name'            => 'gemini',
                'max_timeout'     => $geminiTimeout,
                'connect_timeout' => 4,
                'client'          => new OpenAICompatibleClient(
                    $val('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta/openai'),
                    $geminiKey,
                    $val('GEMINI_MODEL', 'gemini-3.5-flash'),
                    $geminiTimeout,
                    $transport,
                    'gemini',
                    self::parseBool($cfg['GEMINI_JSON_MODE'] ?? null, true),
                    [],
                    4,
                    $caArg
                ),
            ];
        }

        // Tier 3: Tertiary — OpenRouter (OPENROUTER_JSON_MODE defaults to false to prevent reasoning null-content trap)
        $orKey = $val('OPENROUTER_API_KEY');
        if ($orKey !== '') {
            $orTimeout = max(4, min(15, (int) $val('OPENROUTER_TIMEOUT_SECONDS', '10')));
            $entries[] = [
                'name'            => 'openrouter',
                'max_timeout'     => $orTimeout,
                'connect_timeout' => 4,
                'client'          => new OpenAICompatibleClient(
                    $val('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
                    $orKey,
                    $val('OPENROUTER_MODEL', 'openrouter/free'),
                    $orTimeout,
                    $transport,
                    'openrouter',
                    self::parseBool($cfg['OPENROUTER_JSON_MODE'] ?? null, false),
                    [
                        'HTTP-Referer' => 'https://teknotama.com/teknotaxai/',
                        'X-Title'      => 'TeknoTaxAI',
                    ],
                    4,
                    $caArg
                ),
            ];
        }

        return new self($entries, $totalBudget, 4, $clock, $logger);
    }

    public function isConfigured(): bool
    {
        return $this->entries !== [];
    }

    /**
     * @return string[]
     */
    public function getConfiguredProviders(): array
    {
        return array_map(static fn (array $e): string => $e['name'], $this->entries);
    }

    /**
     * Expose configured entries for inspection in unit tests (without exposing keys).
     *
     * @return array<int, array{name: string, max_timeout: int, connect_timeout: int, supports_json_mode: bool}>
     */
    public function describeChain(): array
    {
        return array_map(static function (array $e): array {
            $client = $e['client'];
            return [
                'name'               => $e['name'],
                'max_timeout'        => $e['max_timeout'],
                'connect_timeout'    => $e['connect_timeout'],
                'supports_json_mode' => $client instanceof OpenAICompatibleClient ? $client->supportsJsonMode() : true,
            ];
        }, $this->entries);
    }

    public function getTotalBudgetSeconds(): int
    {
        return $this->totalBudgetSeconds;
    }

    /**
     * @param array<int, array{role: string, content: string}> $messages
     */
    public function chatJson(string $systemPrompt, array $messages, int $maxTokens = 1000): array
    {
        return $this->chatJsonWithVerifier($systemPrompt, $messages, $maxTokens, null);
    }

    /**
     * Execute failover chain with cumulative budget guard and optional Gate-1 ResponseVerifier callback.
     *
     * @param array<int, array{role: string, content: string}> $messages
     * @param callable|null $verifier fn(array $decoded): array{ok: bool, reason: string, data?: array<string, mixed>}
     * @return array<string, mixed>
     */
    public function chatJsonWithVerifier(
        string $systemPrompt,
        array $messages,
        int $maxTokens = 1000,
        ?callable $verifier = null
    ): array {
        if (!$this->isConfigured()) {
            return [
                'ok'             => false,
                'error_code'     => 'not_configured',
                'provider_used'  => null,
                'attempts_count' => 0,
                'tokens_used'    => 0,
                'token_source'   => 'none',
            ];
        }

        $startedAt = (float) ($this->clock)();
        $totalTokens = 0;
        $sawProviderTokens = false;
        $sawEstimatedTokens = false;
        $attempts = 0;
        $lastErrorCode = 'provider_unavailable';
        $lastVerifierReason = null;
        $lastHttpStatus = 0;

        foreach ($this->entries as $entry) {
            $elapsed = max(0.0, (float) ($this->clock)() - $startedAt);
            $remaining = (int) floor($this->totalBudgetSeconds - $elapsed);

            if ($attempts > 0 && $remaining < $this->minRemainingSeconds) {
                $lastErrorCode = 'budget_exhausted';
                $this->logFailure($attempts + 1, $entry['name'], 'budget_exhausted', 0, 0, 'remaining_sec:' . $remaining);
                break;
            }

            $effTimeout = min($entry['max_timeout'], max($this->minRemainingSeconds, $remaining));
            $effConnect = min($entry['connect_timeout'], max(2, $effTimeout - 1));
            $attempts++;
            $attemptStart = (float) ($this->clock)();

            $client = $entry['client'];
            $res = $client instanceof OpenAICompatibleClient
                ? $client->chatJson($systemPrompt, $messages, $maxTokens, $effTimeout, $effConnect)
                : $client->chatJson($systemPrompt, $messages, $maxTokens);

            $attemptMs = (int) round(max(0.0, (float) ($this->clock)() - $attemptStart) * 1000.0);

            $attemptTokens = max(0, (int) ($res['tokens_used'] ?? 0));
            $attemptTokenSource = (string) ($res['token_source'] ?? 'none');
            $totalTokens += $attemptTokens;
            if ($attemptTokens > 0) {
                if ($attemptTokenSource === 'provider') {
                    $sawProviderTokens = true;
                } elseif ($attemptTokenSource === 'estimated') {
                    $sawEstimatedTokens = true;
                }
            }

            if (!($res['ok'] ?? false) || !isset($res['decoded']) || !is_array($res['decoded'])) {
                $lastErrorCode = (string) ($res['error_code'] ?? 'provider_unavailable');
                $lastHttpStatus = (int) ($res['http_status'] ?? 0);
                $this->logFailure($attempts, $entry['name'], $lastErrorCode, $lastHttpStatus, $attemptMs, null);
                continue;
            }

            if ($verifier !== null) {
                $ver = $verifier($res['decoded']);
                if (!is_array($ver) || !($ver['ok'] ?? false) || !isset($ver['data']) || !is_array($ver['data'])) {
                    $lastErrorCode = 'verification_failed';
                    $lastVerifierReason = (string) ($ver['reason'] ?? 'verification_failed');
                    $this->logFailure($attempts, $entry['name'], 'verification_failed', (int) ($res['http_status'] ?? 200), $attemptMs, $lastVerifierReason);
                    continue;
                }

                return [
                    'ok'             => true,
                    'provider_used'  => $entry['name'],
                    'attempts_count' => $attempts,
                    'raw_content'    => $res['raw_content'] ?? '',
                    'decoded'        => $res['decoded'],
                    'verified_data'  => $ver['data'],
                    'tokens_used'    => $totalTokens,
                    'token_source'   => self::combineTokenSource($sawProviderTokens, $sawEstimatedTokens),
                    'http_status'    => (int) ($res['http_status'] ?? 200),
                ];
            }

            return [
                'ok'             => true,
                'provider_used'  => $entry['name'],
                'attempts_count' => $attempts,
                'raw_content'    => $res['raw_content'] ?? '',
                'decoded'        => $res['decoded'],
                'tokens_used'    => $totalTokens,
                'token_source'   => self::combineTokenSource($sawProviderTokens, $sawEstimatedTokens),
                'http_status'    => (int) ($res['http_status'] ?? 200),
            ];
        }

        return [
            'ok'              => false,
            'error_code'      => $lastErrorCode,
            'verifier_reason' => $lastVerifierReason,
            'provider_used'   => null,
            'attempts_count'  => $attempts,
            'tokens_used'     => $totalTokens,
            'token_source'    => self::combineTokenSource($sawProviderTokens, $sawEstimatedTokens),
            'http_status'     => $lastHttpStatus,
        ];
    }

    private function logFailure(
        int $tier,
        string $provider,
        string $errorCode,
        int $httpStatus,
        int $attemptMs,
        ?string $detail = null
    ): void {
        $cleanProv = (string) preg_replace('/[^a-zA-Z0-9_:\-\/]/', '', $provider);
        $cleanErr = (string) preg_replace('/[^a-zA-Z0-9_:\-\/]/', '', $errorCode);
        $line = "[TeknoTaxAI failover] tier={$tier} provider={$cleanProv} error={$cleanErr} http={$httpStatus} ms={$attemptMs}";
        if ($detail !== null && $detail !== '') {
            $cleanDetail = substr((string) preg_replace('/[^a-zA-Z0-9_:\-\/]/', '', $detail), 0, 64);
            if ($cleanDetail !== '') {
                $line .= " detail={$cleanDetail}";
            }
        }
        ($this->logger)($line);
    }

    private static function combineTokenSource(bool $sawProvider, bool $sawEstimated): string
    {
        if ($sawProvider && $sawEstimated) {
            return 'mixed';
        }
        if ($sawProvider) {
            return 'provider';
        }
        if ($sawEstimated) {
            return 'estimated';
        }
        return 'none';
    }

    private static function parseBool(mixed $value, bool $default): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if ($value === null) {
            return $default;
        }
        $normalized = strtolower(trim((string) $value));
        if ($normalized === '') {
            return $default;
        }
        if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }
        return $default;
    }
}
