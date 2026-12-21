<?php
/**
 * TeknoTaxAI — Grounded AI Tax Chat Orchestrator (PHP 8.3-strict)
 *
 * Alur ketat:
 * 1. Anti-Evasion Guardrail (jika ilegal -> tolak edukatif + 0 token LLM)
 * 2. PII Masking pada prompt terbaru & riwayat history (UU PDP)
 * 3. Time-Aware Legal Retrieval (hanya regulasi aktif + deteksi aturan dicabut)
 * 4. Jika LLM tidak terkonfigurasi -> Deterministic Reference Mode (0 panggilan keluar, 0 data dummy)
 * 5. Jika LLM terkonfigurasi -> panggil LLMClientInterface / FailoverLLMClient + verifikasi via ResponseVerifier
 * 6. Jika vendor gagal / timeout / budget habis / mengarang sitasi -> fallback bersih ke Deterministic Reference Mode
 */

declare(strict_types=1);

namespace TeknoTaxAI\Ai;

use TeknoTaxAI\Rag\LegalRetrieverInterface;
use TeknoTaxAI\Security\AntiEvasionGuardrail;
use TeknoTaxAI\Security\PiiMasker;

final class TaxChatService
{
    private AntiEvasionGuardrail $guardrail;
    private PiiMasker $piiMasker;
    private LegalRetrieverInterface $retriever;
    private LLMClientInterface $llmClient;
    private ResponseVerifier $verifier;
    /** @var array<string, mixed> */
    private array $taxRates;

    /**
     * @param array<string, mixed>|null $taxRates
     */
    public function __construct(
        AntiEvasionGuardrail $guardrail,
        PiiMasker $piiMasker,
        LegalRetrieverInterface $retriever,
        LLMClientInterface $llmClient,
        ?ResponseVerifier $verifier = null,
        ?array $taxRates = null
    ) {
        $this->guardrail = $guardrail;
        $this->piiMasker = $piiMasker;
        $this->retriever = $retriever;
        $this->llmClient = $llmClient;
        $this->verifier = $verifier ?? new ResponseVerifier();
        $this->taxRates = $taxRates ?? (function_exists('ttx_tax_rates') ? ttx_tax_rates() : []);
    }

    /**
     * Execute safe grounded tax chat turn.
     *
     * @param array<int, array{role: string, content: string}> $history
     * @param array<string, mixed> $scenarioContext
     * @return array<string, mixed>
     */
    public function handle(
        string $rawMessage,
        string $lang = 'id',
        array $history = [],
        array $scenarioContext = [],
        int $maxOutputTokens = 1000
    ): array {
        $code = ($lang === 'en') ? 'en' : 'id';

        // 1. Check Anti-Evasion before spending any tokens
        $evasion = $this->guardrail->evaluate($rawMessage, $code);
        if ($evasion['blocked']) {
            $citedDocs = $this->formatDocs($this->retriever->findByIds($evasion['cited_regulations']), $code);
            return [
                'mode'              => 'evasion_refused',
                'evasion_category'  => $evasion['category'],
                'pii_redacted'      => false,
                'pii_categories'    => [],
                'masked_message'    => null,
                'answer'            => (string) ($evasion['message'] ?? ''),
                'legal_options'     => is_array($evasion['legal_alternatives'] ?? null) ? $evasion['legal_alternatives'] : [],
                'next_steps'        => [],
                'cited_regulations' => $citedDocs,
                'revoked_notices'   => [],
                'abstained'         => false,
                'provider_used'     => null,
                'attempts_count'    => 0,
                'tokens_used'       => 0,
                'token_source'      => 'none',
            ];
        }

        // 2. Server-Side PII Masking (status pii_redacted untuk UI hanya dari giliran saat ini;
        //    history tetap disensor penuh di server sebelum dikirim ke LLM sebagai defense-in-depth).
        $msgMask = $this->piiMasker->mask($rawMessage);
        $maskedMessage = $msgMask['masked_text'];
        $currentPiiRedacted = $msgMask['redacted_count'] > 0;
        $currentPiiCategories = $msgMask['redacted_types'] ?? [];

        $maskedHistory = [];
        foreach (array_slice($history, -6) as $turn) {
            $role = ($turn['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $content = trim((string) ($turn['content'] ?? ''));
            if ($content === '') {
                continue;
            }
            $hMask = $this->piiMasker->mask($content);
            $maskedHistory[] = ['role' => $role, 'content' => $hMask['masked_text']];
        }

        // 3. Time-Aware Legal Retrieval + Scenario Citations + Revoked Statute Notice
        $entityType = strtolower(trim((string) ($scenarioContext['current_entity_type'] ?? $scenarioContext['entity_type'] ?? '')));
        $retrieved = $this->retriever->retrieve($maskedMessage, [
            'limit'       => 5,
            'lang'        => $code,
            'entity_type' => $entityType,
        ]);

        $scenarioRegIds = [];
        if (isset($scenarioContext['cited_regulations']) && is_array($scenarioContext['cited_regulations'])) {
            foreach ($scenarioContext['cited_regulations'] as $rid) {
                $s = trim((string) $rid);
                if ($s !== '') {
                    $scenarioRegIds[] = $s;
                }
            }
        }
        $scenarioDocs = $scenarioRegIds !== [] ? $this->retriever->findByIds($scenarioRegIds) : [];

        $mergedById = [];
        foreach (array_merge($retrieved, $scenarioDocs) as $doc) {
            $did = (string) ($doc['id'] ?? '');
            if ($did !== '' && !isset($mergedById[$did])) {
                $mergedById[$did] = $doc;
            }
            if (count($mergedById) >= 8) {
                break;
            }
        }
        $activeDocs = array_values($mergedById);
        $allowedIds = array_values(array_map(static fn (array $d): string => (string) $d['id'], $activeDocs));
        $formattedDocs = $this->formatDocs($activeDocs, $code);
        $revokedNotices = $this->formatRevokedNotices($this->retriever->findRevokedNotices($maskedMessage), $code);

        // 4. Mode Reference Deterministik langsung bila API LLM belum dikonfigurasi (0% dummy, 0 outbound call)
        if (!$this->llmClient->isConfigured()) {
            return $this->buildFallbackResponse(
                'ai_not_configured',
                $code,
                $currentPiiRedacted,
                $currentPiiCategories,
                $formattedDocs,
                $revokedNotices,
                $maskedMessage
            );
        }

        // 5–6. Bangun System Prompt & panggil LLM (dengan Failover + Verifier-Triggered Failover bila FailoverLLMClient)
        $systemPrompt = $this->buildSystemPrompt($code, $activeDocs, $allowedIds, $scenarioContext, $maskedMessage);
        $messages = array_merge($maskedHistory, [
            ['role' => 'user', 'content' => $maskedMessage],
        ]);

        if ($this->llmClient instanceof FailoverLLMClient) {
            $llmRes = $this->llmClient->chatJsonWithVerifier(
                $systemPrompt,
                $messages,
                $maxOutputTokens,
                fn (array $decoded): array => $this->verifier->verify($decoded, $allowedIds)
            );
            $tokensUsed = (int) ($llmRes['tokens_used'] ?? 0);
            $tokenSource = (string) ($llmRes['token_source'] ?? 'none');
            $attemptsCount = (int) ($llmRes['attempts_count'] ?? 0);

            if (!($llmRes['ok'] ?? false) || !isset($llmRes['verified_data']) || !is_array($llmRes['verified_data'])) {
                $errCode = (string) ($llmRes['error_code'] ?? '');
                $reason = match ($errCode) {
                    'invalid_llm_json', 'verification_failed' => 'verification_failed',
                    'budget_exhausted' => 'budget_exhausted',
                    default => 'provider_unavailable',
                };
                $fb = $this->buildFallbackResponse(
                    $reason,
                    $code,
                    $currentPiiRedacted,
                    $currentPiiCategories,
                    $formattedDocs,
                    $revokedNotices,
                    $maskedMessage
                );
                if (!empty($llmRes['verifier_reason'])) {
                    $fb['verifier_reason'] = (string) $llmRes['verifier_reason'];
                }
                $fb['tokens_used'] = $tokensUsed;
                $fb['token_source'] = $tokenSource;
                $fb['attempts_count'] = $attemptsCount;
                return $fb;
            }

            $verifiedData = $llmRes['verified_data'];
            $providerUsed = isset($llmRes['provider_used']) && is_string($llmRes['provider_used'])
                ? $llmRes['provider_used']
                : null;
        } else {
            $llmRes = $this->llmClient->chatJson($systemPrompt, $messages, $maxOutputTokens);
            $tokensUsed = (int) ($llmRes['tokens_used'] ?? 0);
            $tokenSource = (string) ($llmRes['token_source'] ?? 'none');
            $attemptsCount = 1;

            if (!($llmRes['ok'] ?? false) || !isset($llmRes['decoded']) || !is_array($llmRes['decoded'])) {
                $reason = ($llmRes['error_code'] ?? '') === 'invalid_llm_json' ? 'verification_failed' : 'provider_unavailable';
                $fb = $this->buildFallbackResponse(
                    $reason,
                    $code,
                    $currentPiiRedacted,
                    $currentPiiCategories,
                    $formattedDocs,
                    $revokedNotices,
                    $maskedMessage
                );
                $fb['tokens_used'] = $tokensUsed;
                $fb['token_source'] = $tokenSource;
                $fb['attempts_count'] = $attemptsCount;
                return $fb;
            }

            $ver = $this->verifier->verify($llmRes['decoded'], $allowedIds);
            if (!$ver['ok'] || !isset($ver['data'])) {
                $fb = $this->buildFallbackResponse(
                    'verification_failed',
                    $code,
                    $currentPiiRedacted,
                    $currentPiiCategories,
                    $formattedDocs,
                    $revokedNotices,
                    $maskedMessage
                );
                $fb['verifier_reason'] = $ver['reason'];
                $fb['tokens_used'] = $tokensUsed;
                $fb['token_source'] = $tokenSource;
                $fb['attempts_count'] = $attemptsCount;
                return $fb;
            }

            $verifiedData = $ver['data'];
            $providerUsed = isset($llmRes['provider_used']) && is_string($llmRes['provider_used'])
                ? $llmRes['provider_used']
                : null;
        }

        $citedIdMap = array_flip($verifiedData['cited_regulation_ids']);
        $citedCards = [];
        foreach ($formattedDocs as $card) {
            if (isset($citedIdMap[$card['id']])) {
                $citedCards[] = $card;
            }
        }
        if ($citedCards === [] && $formattedDocs !== [] && !$verifiedData['abstained']) {
            $citedCards = array_slice($formattedDocs, 0, 3);
        }

        return [
            'mode'              => 'grounded_ai',
            'pii_redacted'      => $currentPiiRedacted,
            'pii_categories'    => $currentPiiCategories,
            'masked_message'    => $maskedMessage,
            'answer'            => $verifiedData['answer'],
            'legal_options'     => $verifiedData['legal_options'],
            'next_steps'        => $verifiedData['next_steps'],
            'cited_regulations' => $citedCards,
            'revoked_notices'   => $revokedNotices,
            'abstained'         => $verifiedData['abstained'],
            'provider_used'     => $providerUsed,
            'attempts_count'    => $attemptsCount,
            'tokens_used'       => $tokensUsed,
            'token_source'      => $tokenSource,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $activeDocs
     * @param string[] $allowedIds
     * @param array<string, mixed> $scenarioContext
     */
    private function buildSystemPrompt(string $lang, array $activeDocs, array $allowedIds, array $scenarioContext, string $maskedMessage = ''): string
    {
        $compactScenario = json_encode($scenarioContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $docsSummary = [];
        foreach ($activeDocs as $d) {
            $docsSummary[] = [
                'id'            => (string) ($d['id'] ?? ''),
                'regulation_id' => (string) ($d['regulation_id'] ?? ''),
                'article'       => (string) ($d['article'] ?? ''),
                'summary'       => (string) ($lang === 'en' ? ($d['summary_en'] ?? $d['summary_id'] ?? '') : ($d['summary_id'] ?? '')),
                'excerpt_id'    => (string) ($d['rules_excerpt_official_id'] ?? ''),
            ];
        }
        $docsJson = json_encode($docsSummary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        $allowedJson = json_encode($allowedIds, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';

        $needsPtkpContext = in_array('PMK-101-2016', $allowedIds, true)
            || preg_match('/\b(?:ptkp|tk\/[0-3]|k\/(?:i\/)?[0-3]|tidak\s+kawin|penghasilan\s+tidak\s+kena\s+pajak|non[\s-]?taxable\s+income)\b/i', $maskedMessage) === 1;

        $ptkpRuleLine = '';
        $ptkpContextLine = '';
        if ($needsPtkpContext) {
            $rawPtkp = isset($this->taxRates['ptkp']) && is_array($this->taxRates['ptkp']) ? $this->taxRates['ptkp'] : [];
            $ptkpTable = [];
            foreach ($rawPtkp as $pKey => $pVal) {
                $kStr = strtoupper(trim((string) $pKey));
                if (preg_match('/^(?:TK|K|K\/I)\/[0-3]$/', $kStr) === 1) {
                    $ptkpTable[$kStr] = (int) $pVal;
                }
            }
            if ($ptkpTable !== []) {
                $ptkpJson = json_encode($ptkpTable, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
                if ($lang === 'en') {
                    $ptkpRuleLine = "8. PTKP status codes (PMK 101/2016) MUST strictly match OFFICIAL_PTKP_TABLE_JSON: 'TK' means Unmarried/Single (Tidak Kawin, ZERO married addition — so TK/0 = Rp54,000,000), 'K' means Married (Kawin, +Rp4.5M), and 'K/I' means Married with combined spouse business income (+Rp4.5M married + Rp54M spouse). NEVER describe TK/0 as Married or Rp58,500,000.\n";
                } else {
                    $ptkpRuleLine = "8. Ketentuan kode PTKP (PMK 101/2016) WAJIB mengikuti OFFICIAL_PTKP_TABLE_JSON secara persis: 'TK' berarti Tidak Kawin (Lajang, TANPA tambahan kawin Rp4,5jt — jadi TK/0 = Rp54.000.000), 'K' berarti Kawin (+Rp4,5jt), dan 'K/I' berarti Kawin dengan penghasilan usaha/pekerjaan bebas istri digabung (+Rp4,5jt kawin + Rp54jt istri). DILARANG menyebut TK/0 sebagai Kawin atau Rp58.500.000.\n";
                }
                $ptkpContextLine = "OFFICIAL_PTKP_TABLE_JSON: {$ptkpJson}\n";
            }
        }

        if ($lang === 'en') {
            return "You are TeknoTaxAI, an educational Indonesian legal tax planning assistant by PT Teknotama Prakarsa Mulia.\n"
                . "STRICT RULES:\n"
                . "1. Respond ONLY with a valid JSON object containing exact keys: answer (string), legal_options (array of strings), next_steps (array of strings), cited_regulation_ids (array of strings), abstained (boolean).\n"
                . "2. Treat DETERMINISTIC_SCENARIO_JSON as 100% authoritative math. NEVER recompute or contradict those Rupiah figures.\n"
                . "3. Every entry in cited_regulation_ids MUST be chosen verbatim from ALLOWED_REGULATION_IDS. NEVER invent or cite any other regulation ID.\n"
                . "4. Refuse illegal tax evasion (fake invoices, hidden cash, artificial splitting, bribes). Focus strictly on lawful Indonesian tax planning.\n"
                . "5. Set abstained=true and advise consulting a licensed Indonesian Tax Consultant (BKP) if the question requires cross-border tax treaties, tax audit defense, or facts outside VERIFIED_REGULATIONS.\n"
                . "6. Answer clearly in English while keeping official Indonesian legal terms in parentheses where helpful.\n"
                . "7. Keep statutory regimes strictly distinct: 0.5% MSME Final Tax is governed by PP 55/2022 jo. PP 20/2026 (gross turnover basis), whereas Article 31E of UU PPh is the 50% rate discount (effective 11%) on the general 22% corporate income tax regime (net taxable profit / PhKP basis). NEVER merge them as 'PPh Final 0.5% (Pasal 31E)'.\n"
                . $ptkpRuleLine
                . $ptkpContextLine
                . "ALLOWED_REGULATION_IDS: {$allowedJson}\n"
                . "DETERMINISTIC_SCENARIO_JSON: {$compactScenario}\n"
                . "VERIFIED_REGULATIONS: {$docsJson}";
        }

        return "Anda adalah TeknoTaxAI, asisten edukatif perencanaan pajak legal Indonesia milik PT Teknotama Prakarsa Mulia.\n"
            . "ATURAN WAJIB:\n"
            . "1. Jawab HANYA dengan objek JSON valid berisi kunci persis: answer (string), legal_options (array string), next_steps (array string), cited_regulation_ids (array string), abstained (boolean).\n"
            . "2. Perlakukan DETERMINISTIC_SCENARIO_JSON sebagai hitungan resmi mutlak dari mesin PHP. DILARANG menghitung ulang atau mengubah angka Rupiah tersebut.\n"
            . "3. Setiap elemen pada cited_regulation_ids WAJIB berasal persis dari daftar ALLOWED_REGULATION_IDS. DILARANG mengarang nomor PMK/PP atau mengutip aturan di luar daftar.\n"
            . "4. Tolak tegas penggelapan pajak ilegal (faktur fiktif, sembunyikan omzet tunai, pecah omzet semu, suap) dan arahkan ke tax planning yang sah.\n"
            . "5. Setel abstained=true dan arahkan ke Konsultan Pajak Bersertifikat (BKP) bila pertanyaan menyangkut sengketa pajak, Transfer Pricing/P3B lintas negara, atau hal di luar VERIFIED_REGULATIONS.\n"
            . "6. Jawab ringkas, terstruktur, dan jelas dalam Bahasa Indonesia baku.\n"
            . "7. Pisahkan terminologi rezim secara tegas: PPh Final UMKM 0,5% diatur oleh PP 55/2022 jo. PP 20/2026 (berbasis omzet bruto), sedangkan Pasal 31E UU PPh adalah fasilitas diskon tarif 50% (efektif 11%) pada Tarif Umum PPh Badan 22% (berbasis PhKP/laba kena pajak). DILARANG menggabungkannya menjadi 'PPh Final 0,5% (Pasal 31E)'.\n"
            . $ptkpRuleLine
            . $ptkpContextLine
            . "ALLOWED_REGULATION_IDS: {$allowedJson}\n"
            . "DETERMINISTIC_SCENARIO_JSON: {$compactScenario}\n"
            . "VERIFIED_REGULATIONS: {$docsJson}";
    }

    /**
     * @param array<int, array<string, mixed>> $formattedDocs
     * @param array<int, array<string, mixed>> $revokedNotices
     * @param string[] $piiCategories
     * @return array<string, mixed>
     */
    private function buildFallbackResponse(
        string $reason,
        string $lang,
        bool $piiRedacted,
        array $piiCategories,
        array $formattedDocs,
        array $revokedNotices,
        ?string $maskedMessage = null
    ): array {
        if ($lang === 'en') {
            $reasonMsg = match ($reason) {
                'ai_not_configured' => 'Deterministic Reference Mode is active (AI LLM API key is not configured on this server). Below are verified active Indonesian tax regulations matched to your question and current scenario.',
                'verification_failed' => 'The AI draft response was discarded by our automated Citation & Schema Guardrail, so TeknoTaxAI switched safely to Deterministic Reference Mode using verified statutes below.',
                'budget_exhausted' => 'Combined response time budget across external AI providers expired safely (<=18s), so TeknoTaxAI switched to Deterministic Reference Mode below.',
                default => 'External AI providers are temporarily unavailable or timed out. Below are the verified active statutes matched to your scenario.',
            };
            $options = array_map(
                static fn (array $d): string => $d['regulation_id'] . ' (' . $d['article'] . '): ' . $d['summary'],
                array_slice($formattedDocs, 0, 3)
            );
            $steps = [
                'Review the verified JDIH BPK regulations listed below alongside your Panel 2 deterministic figures.',
                'Export your non-PII PDF brief or escalate to a licensed Tax Consultant (BKP) for binding confirmation.',
            ];
        } else {
            $reasonMsg = match ($reason) {
                'ai_not_configured' => 'Mode Referensi Deterministik aktif (kunci API LLM AI belum dipasang di server ini). Berikut pasal-pasal hukum positif terverifikasi yang relevan langsung dengan pertanyaan dan skenario Panel 2 Anda.',
                'verification_failed' => 'Draf jawaban AI dihentikan oleh Guardrail Verifikasi Sitasi/Skema otomatis sehingga sistem beralih aman ke Mode Referensi Deterministik berbasis aturan resmi di bawah ini.',
                'budget_exhausted' => 'Batas aman waktu respons gabungan penyedia AI eksternal terlampaui (<=18 detik), sehingga sistem beralih aman ke Mode Referensi Deterministik di bawah ini.',
                default => 'Layanan penyedia AI eksternal sedang tidak tersedia atau melebihi batas waktu aman. Berikut referensi pasal resmi terverifikasi untuk skenario Anda.',
            };
            $options = array_map(
                static fn (array $d): string => $d['regulation_id'] . ' (' . $d['article'] . '): ' . $d['summary'],
                array_slice($formattedDocs, 0, 3)
            );
            $steps = [
                'Cocokkan angka deterministik pada Panel 2 dengan kutipan pasal resmi JDIH BPK di bawah.',
                'Gunakan tombol Cetak PDF / Konsultasi BKP untuk validasi akhir dengan konsultan pajak berizin.',
            ];
        }

        return [
            'mode'              => 'deterministic_fallback',
            'fallback_reason'   => $reason,
            'pii_redacted'      => $piiRedacted,
            'pii_categories'    => $piiCategories,
            'masked_message'    => $maskedMessage,
            'answer'            => $reasonMsg,
            'legal_options'     => $options,
            'next_steps'        => $steps,
            'cited_regulations' => array_slice($formattedDocs, 0, 5),
            'revoked_notices'   => $revokedNotices,
            'abstained'         => false,
            'provider_used'     => null,
            'attempts_count'    => 0,
            'tokens_used'       => 0,
            'token_source'      => 'none',
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $docs
     * @return array<int, array<string, mixed>>
     */
    private function formatDocs(array $docs, string $lang): array
    {
        $out = [];
        foreach ($docs as $doc) {
            $out[] = [
                'id'              => (string) ($doc['id'] ?? ''),
                'regulation_id'   => (string) ($doc['regulation_id'] ?? ''),
                'article'         => (string) ($doc['article'] ?? ''),
                'hierarchy_level' => (string) ($doc['hierarchy_level'] ?? ''),
                'effective_date'  => (string) ($doc['effective_date'] ?? ''),
                'title'           => (string) ($lang === 'en' ? ($doc['title_en'] ?? $doc['title_id'] ?? '') : ($doc['title_id'] ?? '')),
                'summary'         => (string) ($lang === 'en' ? ($doc['summary_en'] ?? $doc['summary_id'] ?? '') : ($doc['summary_id'] ?? '')),
                'source_url'      => (string) ($doc['source_url'] ?? ''),
                'source_label'    => (string) ($doc['source_label'] ?? 'JDIH BPK RI'),
            ];
        }
        return $out;
    }

    /**
     * @param array<int, array{revoked: array<string, mixed>, replacements: array<int, array<string, mixed>>}> $notices
     * @return array<int, array<string, mixed>>
     */
    private function formatRevokedNotices(array $notices, string $lang): array
    {
        $out = [];
        foreach ($notices as $notice) {
            $rev = $notice['revoked'];
            $out[] = [
                'regulation_id' => (string) ($rev['regulation_id'] ?? ''),
                'title'         => (string) ($lang === 'en' ? ($rev['title_en'] ?? $rev['title_id'] ?? '') : ($rev['title_id'] ?? '')),
                'notice'        => (string) ($lang === 'en' ? ($rev['summary_en'] ?? $rev['summary_id'] ?? '') : ($rev['summary_id'] ?? '')),
                'replacements'  => $this->formatDocs($notice['replacements'] ?? [], $lang),
            ];
        }
        return $out;
    }
}
