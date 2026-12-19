<?php
/**
 * TeknoTaxAI — OpenAI-Compatible LLM Gateway Client (PHP 8.3-strict)
 *
 * Fitur produksi shared hosting (v1.1.0 hardened):
 * - Hard cURL timeouts: connect <= 5s, total <= 20s (mendukung override dinamis sisa budget failover)
 * - TLS certificate verification wajib aktif (+ CURL_CA_BUNDLE opsional khusus lokal dev)
 * - Hardening parser JSON nyata: strip <think>...</think>, pagar ```json, & ekstraksi objek {...}
 * - Penanganan eksplisit message.content === null/kosong (empty_llm_content) & HTTP 400/429
 * - Flag supports_json_mode per-provider & extraHeaders (OpenRouter HTTP-Referer / X-Title)
 * - Fallback hitung token konservatif ceil((prompt + reply) / 3) bila vendor tidak kirim usage.total_tokens
 * - Injectable transport callable untuk unit testing terisolasi tanpa panggilan jaringan keluar
 */

declare(strict_types=1);

namespace TeknoTaxAI\Ai;

final class OpenAICompatibleClient implements LLMClientInterface
{
    private string $baseUrl;
    private string $apiKey;
    private string $model;
    private string $providerName = 'custom';
    private bool $supportsJsonMode = true;
    /** @var array<string, string> */
    private array $extraHeaders = [];
    private int $connectTimeoutSeconds = 5;
    private int $timeoutSeconds = 20;
    private ?string $caBundlePath = null;

    /** @var callable|null */
    private $transport;

    /**
     * @param array<string, string> $extraHeaders
     */
    public function __construct(
        ?string $baseUrl = null,
        ?string $apiKey = null,
        ?string $model = null,
        ?int $timeoutSeconds = null,
        ?callable $transport = null,
        string $providerName = 'custom',
        bool $supportsJsonMode = true,
        array $extraHeaders = [],
        int $connectTimeoutSeconds = 5,
        ?string $caBundlePath = null
    ) {
        $this->baseUrl = rtrim($baseUrl ?? ttx_secret('LLM_BASE_URL', ''), '/');
        $this->apiKey = trim($apiKey ?? ttx_secret('LLM_API_KEY', ''));
        $this->model = trim($model ?? ttx_secret('LLM_MODEL', ''));

        $cleanProvider = strtolower((string) preg_replace('/[^a-z0-9_\-]/i', '', trim($providerName)));
        $this->providerName = $cleanProvider !== '' ? substr($cleanProvider, 0, 24) : 'custom';
        $this->supportsJsonMode = $supportsJsonMode;
        $this->extraHeaders = $extraHeaders;

        $this->connectTimeoutSeconds = max(2, min(5, $connectTimeoutSeconds));
        $rawTimeout = $timeoutSeconds ?? (int) ttx_secret('LLM_TIMEOUT_SECONDS', '20');
        $this->timeoutSeconds = max(3, min(20, $rawTimeout > 0 ? $rawTimeout : 20));
        $trimmedCa = $caBundlePath !== null ? trim($caBundlePath) : null;
        $this->caBundlePath = ($trimmedCa !== null && $trimmedCa !== '') ? $trimmedCa : null;
        $this->transport = $transport;
    }

    public function isConfigured(): bool
    {
        if ($this->baseUrl === '' || $this->apiKey === '' || $this->model === '') {
            return false;
        }
        $scheme = strtolower((string) parse_url($this->baseUrl, PHP_URL_SCHEME));
        return $scheme === 'https' || ($scheme === 'http' && ttx_is_local_dev());
    }

    public function getProviderName(): string
    {
        return $this->providerName;
    }

    public function supportsJsonMode(): bool
    {
        return $this->supportsJsonMode;
    }

    public function getConnectTimeoutSeconds(): int
    {
        return $this->connectTimeoutSeconds;
    }

    public function getTimeoutSeconds(): int
    {
        return $this->timeoutSeconds;
    }

    /**
     * Strip optional Markdown code fence (```json ... ``` or ``` ... ```) before json_decode().
     */
    public static function stripMarkdownJsonFence(string $raw): string
    {
        $trimmed = trim($raw);
        if (preg_match('/^```(?:json)?\s*\R?(.*?)\R?```$/is', $trimmed, $m) === 1) {
            return trim($m[1]);
        }
        return $trimmed;
    }

    /**
     * Hardened JSON extraction from real-world LLM responses:
     * 1. Remove <think>...</think> reasoning blocks.
     * 2. Unwrap optional ```json ... ``` fences even when surrounded by preamble/postscript text.
     * 3. Fall back to balanced outer {...} extraction respecting JSON strings/escapes.
     */
    public static function extractJsonString(string $raw): string
    {
        $noThink = preg_replace('/<think\b[^>]*>.*?<\/think>/is', '', $raw);
        $cleaned = trim(is_string($noThink) ? $noThink : $raw);
        if ($cleaned === '') {
            return '';
        }

        $direct = json_decode($cleaned, true);
        if (is_array($direct)) {
            return $cleaned;
        }

        $firstFenceCandidate = null;
        if (preg_match_all('/```(?:json)?\s*\R?(.*?)\R?```/is', $cleaned, $matches) > 0) {
            foreach ($matches[1] as $block) {
                $cand = trim((string) $block);
                if ($cand === '') {
                    continue;
                }
                if ($firstFenceCandidate === null) {
                    $firstFenceCandidate = $cand;
                }
                $decoded = json_decode($cand, true);
                if (is_array($decoded)) {
                    return $cand;
                }
            }
        }

        $balanced = self::extractBalancedJsonObject($cleaned);
        if ($balanced !== null) {
            return $balanced;
        }

        if ($firstFenceCandidate !== null) {
            $balancedFence = self::extractBalancedJsonObject($firstFenceCandidate);
            if ($balancedFence !== null) {
                return $balancedFence;
            }
            return $firstFenceCandidate;
        }

        return self::stripMarkdownJsonFence($cleaned);
    }

    /**
     * Find the first syntactically balanced {...} JSON object that json_decode accepts.
     */
    private static function extractBalancedJsonObject(string $text): ?string
    {
        $len = strlen($text);
        $offset = 0;

        while ($offset < $len) {
            $start = strpos($text, '{', $offset);
            if ($start === false) {
                return null;
            }

            $depth = 0;
            $inString = false;
            $escape = false;

            for ($i = $start; $i < $len; $i++) {
                $ch = $text[$i];
                if ($inString) {
                    if ($escape) {
                        $escape = false;
                    } elseif ($ch === '\\') {
                        $escape = true;
                    } elseif ($ch === '"') {
                        $inString = false;
                    }
                    continue;
                }

                if ($ch === '"') {
                    $inString = true;
                } elseif ($ch === '{') {
                    $depth++;
                } elseif ($ch === '}') {
                    $depth--;
                    if ($depth === 0) {
                        $candidate = substr($text, $start, $i - $start + 1);
                        $decoded = json_decode($candidate, true);
                        if (is_array($decoded)) {
                            return $candidate;
                        }
                        $offset = $i + 1;
                        continue 2;
                    }
                }
            }

            // Unbalanced starting at $start — advance past it and scan next '{'
            $offset = $start + 1;
        }

        return null;
    }

    /**
     * Estimate conservative token usage when provider omits usage.total_tokens.
     */
    public static function estimateConservativeTokens(string $promptText, string $replyText): int
    {
        $chars = strlen($promptText) + strlen($replyText);
        return max(1, (int) ceil($chars / 3.0));
    }

    /**
     * @param array<int, array{role: string, content: string}> $messages
     */
    public function chatJson(
        string $systemPrompt,
        array $messages,
        int $maxTokens = 1000,
        ?int $timeoutOverride = null,
        ?int $connectTimeoutOverride = null
    ): array {
        if (!$this->isConfigured()) {
            return [
                'ok'            => false,
                'error_code'    => 'not_configured',
                'provider_used' => $this->providerName,
                'tokens_used'   => 0,
                'token_source'  => 'none',
            ];
        }

        $safeMaxTokens = max(128, min(2000, $maxTokens));
        $payloadMessages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];
        $promptCharsConcat = $systemPrompt;

        foreach ($messages as $msg) {
            $role = ($msg['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $content = trim((string) ($msg['content'] ?? ''));
            if ($content === '') {
                continue;
            }
            $payloadMessages[] = ['role' => $role, 'content' => $content];
            $promptCharsConcat .= "\n" . $content;
        }

        $endpoint = str_ends_with($this->baseUrl, '/chat/completions')
            ? $this->baseUrl
            : ($this->baseUrl . '/chat/completions');

        $payload = [
            'model'       => $this->model,
            'messages'    => $payloadMessages,
            'temperature' => 0.1,
            'max_tokens'  => $safeMaxTokens,
        ];
        if ($this->supportsJsonMode) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (!is_string($body)) {
            return [
                'ok'            => false,
                'error_code'    => 'encode_failed',
                'provider_used' => $this->providerName,
                'tokens_used'   => 0,
                'token_source'  => 'none',
            ];
        }

        $effTimeout = $timeoutOverride !== null
            ? max(3, min($this->timeoutSeconds, $timeoutOverride))
            : $this->timeoutSeconds;
        $effConnect = $connectTimeoutOverride !== null
            ? max(2, min($this->connectTimeoutSeconds, $connectTimeoutOverride))
            : $this->connectTimeoutSeconds;
        $effConnect = min($effConnect, max(2, $effTimeout - 1));

        $headersMap = [
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer ' . $this->apiKey,
        ];
        foreach ($this->extraHeaders as $hName => $hVal) {
            $cleanName = trim(str_replace(["\r", "\n", ':'], '', (string) $hName));
            $cleanVal = trim(str_replace(["\r", "\n"], '', (string) $hVal));
            if ($cleanName !== '' && $cleanVal !== '') {
                $headersMap[$cleanName] = $cleanVal;
            }
        }
        $headerLines = [];
        foreach ($headersMap as $k => $v) {
            $headerLines[] = $k . ': ' . $v;
        }

        $httpResp = $this->executeHttp($endpoint, $body, $effConnect, $effTimeout, $headerLines);
        $httpCode = (int) ($httpResp['http_status'] ?? 0);
        $rawBody = (string) ($httpResp['body'] ?? '');
        $curlErr = (string) ($httpResp['error'] ?? '');

        if ($curlErr !== '' || $httpCode === 0) {
            return [
                'ok'            => false,
                'error_code'    => 'transport_error',
                'provider_used' => $this->providerName,
                'tokens_used'   => self::estimateConservativeTokens($promptCharsConcat, ''),
                'token_source'  => 'estimated',
                'http_status'   => $httpCode,
            ];
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $httpErrCode = match ($httpCode) {
                429 => 'provider_rate_limited',
                400 => 'provider_bad_request',
                401, 403 => 'provider_auth_error',
                404 => 'provider_model_not_found',
                default => 'provider_http_error',
            };
            return [
                'ok'            => false,
                'error_code'    => $httpErrCode,
                'provider_used' => $this->providerName,
                'tokens_used'   => self::estimateConservativeTokens($promptCharsConcat, ''),
                'token_source'  => 'estimated',
                'http_status'   => $httpCode,
            ];
        }

        $envelope = json_decode($rawBody, true);
        if (!is_array($envelope)) {
            return [
                'ok'            => false,
                'error_code'    => 'invalid_provider_envelope',
                'provider_used' => $this->providerName,
                'tokens_used'   => self::estimateConservativeTokens($promptCharsConcat, $rawBody),
                'token_source'  => 'estimated',
                'http_status'   => $httpCode,
            ];
        }

        $rawNode = $envelope['choices'][0]['message']['content'] ?? null;
        $rawContent = '';
        if (is_string($rawNode)) {
            $rawContent = $rawNode;
        } elseif (is_array($rawNode)) {
            foreach ($rawNode as $part) {
                if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
                    $rawContent .= $part['text'];
                } elseif (is_string($part)) {
                    $rawContent .= $part;
                }
            }
        }

        $usage = isset($envelope['usage']) && is_array($envelope['usage']) ? $envelope['usage'] : [];
        $totalTokens = isset($usage['total_tokens']) ? (int) $usage['total_tokens'] : 0;
        if ($totalTokens <= 0 && (isset($usage['prompt_tokens']) || isset($usage['completion_tokens']))) {
            $totalTokens = max(0, (int) ($usage['prompt_tokens'] ?? 0)) + max(0, (int) ($usage['completion_tokens'] ?? 0));
        }

        $tokenSource = 'provider';
        if ($totalTokens <= 0) {
            $totalTokens = self::estimateConservativeTokens($promptCharsConcat, $rawContent);
            $tokenSource = 'estimated';
        }

        if (trim($rawContent) === '') {
            return [
                'ok'            => false,
                'error_code'    => 'empty_llm_content',
                'provider_used' => $this->providerName,
                'raw_content'   => $rawContent,
                'tokens_used'   => $totalTokens,
                'token_source'  => $tokenSource,
                'http_status'   => $httpCode,
            ];
        }

        $cleaned = self::extractJsonString($rawContent);
        $decoded = json_decode($cleaned, true);
        if (!is_array($decoded)) {
            return [
                'ok'            => false,
                'error_code'    => 'invalid_llm_json',
                'provider_used' => $this->providerName,
                'raw_content'   => $rawContent,
                'tokens_used'   => $totalTokens,
                'token_source'  => $tokenSource,
                'http_status'   => $httpCode,
            ];
        }

        return [
            'ok'            => true,
            'provider_used' => $this->providerName,
            'raw_content'   => $rawContent,
            'decoded'       => $decoded,
            'tokens_used'   => $totalTokens,
            'token_source'  => $tokenSource,
            'http_status'   => $httpCode,
        ];
    }

    /**
     * @param string[] $headerLines
     * @return array{http_status: int, body: string, error: string}
     */
    private function executeHttp(
        string $endpoint,
        string $jsonBody,
        int $connectTimeout,
        int $timeout,
        array $headerLines
    ): array {
        if (is_callable($this->transport)) {
            $res = ($this->transport)($endpoint, $jsonBody, $connectTimeout, $timeout, $headerLines);
            return [
                'http_status' => (int) ($res['http_status'] ?? 0),
                'body'        => (string) ($res['body'] ?? ''),
                'error'       => (string) ($res['error'] ?? ''),
            ];
        }

        if (!function_exists('curl_init')) {
            return ['http_status' => 0, 'body' => '', 'error' => 'curl_unavailable'];
        }

        $ch = curl_init($endpoint);
        if ($ch === false) {
            return ['http_status' => 0, 'body' => '', 'error' => 'curl_init_failed'];
        }

        $curlOpts = [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => $headerLines,
        ];

        // Optional CA bundle override strictly for local dev environments (e.g. Windows PHP missing curl.cainfo)
        if (ttx_is_local_dev()) {
            $caFile = $this->caBundlePath ?? ttx_secret('CURL_CA_BUNDLE', '');
            if ($caFile !== '' && is_file($caFile) && is_readable($caFile)) {
                $curlOpts[CURLOPT_CAINFO] = $caFile;
            }
        }

        curl_setopt_array($ch, $curlOpts);

        $responseBody = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        return [
            'http_status' => $httpCode,
            'body'        => is_string($responseBody) ? $responseBody : '',
            'error'       => $err,
        ];
    }
}
