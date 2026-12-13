<?php
/**
 * TeknoTaxAI — Legal Document Retriever Contract (PHP 8.3-strict)
 */

declare(strict_types=1);

namespace TeknoTaxAI\Rag;

interface LegalRetrieverInterface
{
    /**
     * Retrieve active statutory documents matching query as of a target date.
     *
     * @param array{limit?: int, lang?: string, as_of_date?: string, entity_type?: string} $options
     * @return array<int, array<string, mixed>>
     */
    public function retrieve(string $query, array $options = []): array;

    /**
     * Resolve specific active regulations by ID (for Panel 3 auto-surfacing).
     *
     * @param string[] $ids
     * @return array<int, array<string, mixed>>
     */
    public function findByIds(array $ids, ?string $asOfDate = null): array;

    /**
     * Detect if a query references revoked statutes and return replacement notices.
     *
     * @return array<int, array{revoked: array<string, mixed>, replacements: array<int, array<string, mixed>>}>
     */
    public function findRevokedNotices(string $query): array;
}
