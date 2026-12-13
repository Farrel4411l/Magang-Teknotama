<?php
/**
 * TeknoTaxAI — OpenAI-Compatible LLM Gateway Client (PHP 8.3-strict)
 *
 * Fitur produksi shared hosting:
 * - Hard cURL timeouts: CURLOPT_CONNECTTIMEOUT = 5s, CURLOPT_TIMEOUT <= 20s
 * - TLS certificate verification wajib aktif
 * - Strip pembungkus opsional ```json ... ``` sebelum json_decode()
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
    private int $connectTimeoutSeconds = 5;
    private int $timeoutSeconds = 20;

    /** @var callable|null */
    private $transport;

    public function __construct(
        ?string $baseUrl = null,
        ?string $apiKey = null,
        ?string $model = null,
        ?int $timeoutSeconds = null,
        ?callable $transport = null
    ) {
        $this->baseUrl = rtrim($baseUrl ?? ttx_secret('LLM_BASE_URL', ''), '/');
        $this->apiKey = trim($apiKey ?? ttx_secret('LLM_API_KEY', ''));
        $this->model = trim($model ?? ttx_secret('LLM_MODEL', ''));

        $rawTimeout = $timeoutSeconds ?? (int) ttx_secret('LLM_TIMEOUT_SECONDS', '20');
        $this->timeoutSeconds = max(5, min(20, $rawTimeout > 0 ? $rawTimeout : 20));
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
    public function chatJson(string $systemPrompt, array $messages, int $maxTokens = 1000): array
    {
        if (!$this->isConfigured()) {
            return [
                'ok'           => false,
                'error_code'   => 'not_configured',
                'tokens_used'  => 0,
                'token_source' => 'none',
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

        $body = json_encode([
            'model'           => $this->model,
            'messages'        => $payloadMessages,
            'temperature'     => 0.1,
            'max_tokens'      => $safeMaxTokens,
            'response_format' => ['type' => 'json_object'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (!is_string($body)) {
            return [
                'ok'           => false,
                'error_code'   => 'encode_failed',
                'tokens_used'  => 0,
                'token_source' => 'none',
            ];
        }

        $httpResp = $this->executeHttp($endpoint, $body);
        $httpCode = (int) ($httpResp['http_status'] ?? 0);
        $rawBody = (string) ($httpResp['body'] ?? '');
        $curlErr = (string) ($httpResp['error'] ?? '');

        if ($curlErr !== '' || $httpCode === 0) {
            return [
                'ok'           => false,
                'error_code'   => 'transport_error',
                'tokens_used'  => self::estimateConservativeTokens($promptCharsConcat, ''),
                'token_source' => 'estimated',
                'http_status'  => $httpCode,
            ];
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            return [
                'ok'           => false,
                'error_code'   => $httpCode === 429 ? 'provider_rate_limited' : 'provider_http_error',
                'tokens_used'  => self::estimateConservativeTokens($promptCharsConcat, ''),
                'token_source' => 'estimated',
                'http_status'  => $httpCode,
            ];
        }

        $envelope = json_decode($rawBody, true);
        if (!is_array($envelope)) {
            return [
                'ok'           => false,
                'error_code'   => 'invalid_provider_envelope',
                'tokens_used'  => self::estimateConservativeTokens($promptCharsConcat, $rawBody),
                'token_source' => 'estimated',
                'http_status'  => $httpCode,
            ];
        }

        $rawContent = (string) ($envelope['choices'][0]['message']['content'] ?? '');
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

        $cleaned = self::stripMarkdownJsonFence($rawContent);
        $decoded = json_decode($cleaned, true);
        if (!is_array($decoded)) {
            return [
                'ok'           => false,
                'error_code'   => 'invalid_llm_json',
                'raw_content'  => $rawContent,
                'tokens_used'  => $totalTokens,
                'token_source' => $tokenSource,
                'http_status'  => $httpCode,
            ];
        }

        return [
            'ok'           => true,
            'raw_content'  => $rawContent,
            'decoded'      => $decoded,
            'tokens_used'  => $totalTokens,
            'token_source' => $tokenSource,
            'http_status'  => $httpCode,
        ];
    }

    /**
     * @return array{http_status: int, body: string, error: string}
     */
    private function executeHttp(string $endpoint, string $jsonBody): array
    {
        if (is_callable($this->transport)) {
            $res = ($this->transport)($endpoint, $jsonBody, $this->connectTimeoutSeconds, $this->timeoutSeconds);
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

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeoutSeconds,
            CURLOPT_TIMEOUT        => $this->timeoutSeconds,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
        ]);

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
