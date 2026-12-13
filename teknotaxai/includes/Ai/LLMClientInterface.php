<?php
/**
 * TeknoTaxAI — LLM Provider Interface (PHP 8.3-strict)
 */

declare(strict_types=1);

namespace TeknoTaxAI\Ai;

interface LLMClientInterface
{
    public function isConfigured(): bool;

    /**
     * Send chat messages requesting structured JSON response.
     *
     * @param array<int, array{role: string, content: string}> $messages
     * @return array{
     *     ok: bool,
     *     error_code?: string,
     *     raw_content?: string,
     *     decoded?: array<string, mixed>,
     *     tokens_used: int,
     *     token_source: string,
     *     http_status?: int
     * }
     */
    public function chatJson(string $systemPrompt, array $messages, int $maxTokens = 1000): array;
}
