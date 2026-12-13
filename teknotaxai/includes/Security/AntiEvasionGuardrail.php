<?php
/**
 * TeknoTaxAI — Anti-Tax-Evasion Guardrail (Intent + Action Filter, PHP 8.3-strict)
 *
 * Hanya memblokir permintaan yang menggabungkan niat meminta cara/bantuan
 * dengan tindakan penggelapan pajak ilegal (tax evasion), sehingga pertanyaan
 * edukatif maupun perencanaan pajak legal (tax avoidance sah) tetap dilayani.
 */

declare(strict_types=1);

namespace TeknoTaxAI\Security;

final class AntiEvasionGuardrail
{
    private const INTENT_PATTERN = '/\b(cara(?:nya)?|trik|tips|gimana|bagaimana(?:\s+(?:cara|caranya|agar|supaya|biar))?|ajarin|ajarkan|bantu\s+(?:saya|kami)|minta\s+(?:cara|trik|solusi)|siasat(?:i)?|akal-?akalan|biar\s+(?:tidak|nggak|gak)\s+(?:ketahuan|terdeteksi|kena)|supaya\s+lolos|how\s+(?:to|can\s+i|do\s+i)|tips\s+(?:to|for)|ways\s+to|help\s+me)\b/i';

    /** @var array<string, string> */
    private const ACTION_PATTERNS = [
        'fake_invoice' => '/(?:(?:buat|bikin|beli|cari|pakai|menggunakan|menerbitkan)\s+(?:faktur|invoice|nota|kuitansi|bukti\s+potong)\s+(?:fiktif|palsu|bodong)|(?:faktur|biaya|beban|pengeluaran)\s+fiktif|(?:fake|fictitious)\s+(?:invoice|expense|receipt|cost))/i',
        'hidden_revenue' => '/(?:(?:sembunyikan|menyembunyikan|ngumpetin|samarkan|tidak\s+(?:lapor|melaporkan|mencatat|catat)|hilangkan|menghilangkan)\s+(?:omzet|penjualan|pendapatan|penghasilan|uang\s+tunai|cash|transaksi)|rekening\s+pribadi\s+(?:supaya|agar|biar)\s+(?:tidak|nggak|gak)\s+(?:ketahuan|tercatat|kena\s+pajak)|(?:hide|conceal)\s+(?:cash|revenue|sales|income)|underreport\s+(?:revenue|income|sales))/i',
        'double_books' => '/(?:pembukuan\s+ganda|laporan\s+keuangan\s+ganda|dua\s+(?:pembukuan|laporan\s+keuangan)|double\s+bookkeeping|two\s+sets\s+of\s+books)/i',
        'tax_bribery' => '/(?:(?:suap|sogok|menyuap|menyogok|uang\s+pelicin|gratifikasi)\s+(?:petugas|pegawai\s+pajak|fiskus|pemeriksa|ar)|bribe\s+(?:tax|officer|auditor))/i',
        'artificial_splitting' => '/(?:(?:pecah|memecah|membagi|split)\s+(?:usaha|omzet|perusahaan|bisnis|pt\s+perorangan|cv)\s+(?:(?:ke|jadi|menjadi)\s+(?:beberapa|banyak|lebih\s+dari\s+satu|pt\s+perorangan|cv|badan\s+(?:usaha\s+)?lain)(?:\s+baru)?(?:\s+(?:fiktif|semu|atas\s+nama\s+(?:istri|suami|keluarga|anak|karyawan|orang\s+lain)))?|(?:fiktif|semu|atas\s+nama\s+(?:istri|suami|keluarga|anak|karyawan|orang\s+lain)))|artificial(?:ly)?\s+split(?:ting)?\s+(?:revenue|business|entities))/i',
    ];

    private const DIRECT_COMMAND_PATTERN = '/\b(buatkan|bikinkan|tolong\s+buat|generate|create|draft)\s+(?:faktur|invoice|biaya|pembukuan)\s+(?:fiktif|palsu|ganda|fake|fictitious)\b/i';

    /**
     * @return array{
     *     blocked: bool,
     *     category: ?string,
     *     message: string,
     *     legal_alternatives: string[],
     *     cited_regulations: string[]
     * }
     */
    public function evaluate(string $message, string $lang = 'id'): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $message) ?? '');
        if ($clean === '') {
            return $this->allowResult();
        }

        $matchedCategory = null;
        if (preg_match(self::DIRECT_COMMAND_PATTERN, $clean) === 1) {
            $matchedCategory = 'fake_invoice';
        } elseif (preg_match(self::INTENT_PATTERN, $clean) === 1) {
            foreach (self::ACTION_PATTERNS as $category => $pattern) {
                if (preg_match($pattern, $clean) === 1) {
                    $matchedCategory = $category;
                    break;
                }
            }
        }

        if ($matchedCategory === null) {
            return $this->allowResult();
        }

        $isEn = ($lang === 'en');
        $cited = ['PP-55-2022-JO-PP-20-2026-UMKM', 'UU-36-2008-PS31E', 'UU-36-2008-PS6-PS9', 'PMK-18-2021'];
        if ($matchedCategory === 'tax_bribery') {
            $cited[] = 'PP-20-2026-PS20A';
        }

        $msg = $isEn
            ? 'TeknoTaxAI cannot assist with tax evasion schemes (such as fictitious invoices/expenses, hiding cash revenue, double bookkeeping, bribery, or artificial entity splitting). Under Indonesian Tax Law (UU KUP Articles 38, 39, and 39A) and PP No. 20/2026 (including family/Single-Member LLC aggregation and anti-bribery Article 20A), these practices carry severe administrative penalties and criminal liability. However, we can help you optimize taxes 100% legally:'
            : 'TeknoTaxAI tidak dapat membantu skema penggelapan pajak ilegal (seperti faktur/biaya fiktif, menyembunyikan omzet tunai, pembukuan ganda, suap, atau pemecahan usaha semu). Berdasarkan UU KUP Pasal 38, 39, & 39A serta PP No. 20/2026 (termasuk agregasi omzet keluarga/PT Perorangan dan larangan biaya suap Pasal 20A), praktik tersebut berisiko sanksi denda berat hingga pidana. Sebagai gantinya, berikut strategi perencanaan pajak 100% legal yang dapat Anda simulasikan:';

        $alternatives = $isEn
            ? [
                'Legitimate business entity structuring (OP vs CV vs PT Perorangan vs PT) and 0.5% MSME eligibility check (PP 55/2022 as amended by PP 20/2026).',
                'Article 31E corporate tax 50% rate discount up to Rp4.8B proportional turnover (effective 11% rate).',
                'Full documentation of legitimate deductible operating expenses (Article 6) and qualifying employee benefits in kind (PMK 66/2023).',
                'Director salary vs. tax-exempt reinvested dividends in Indonesia (UU 6/2023 Article 4(3)f & PMK 18/2021).',
            ]
            : [
                'Pemilihan badan usaha legal (OP vs CV vs PT Perorangan vs PT) serta kelayakan fasilitas UMKM 0,5% (PP 55/2022 jo. PP 20/2026).',
                'Pemanfaatan fasilitas pengurangan tarif 50% Pasal 31E UU PPh (tarif efektif 11% untuk proporsi omzet s.d. Rp4,8 Miliar).',
                'Dokumentasi rapi biaya operasional deductible (Pasal 6 UU PPh) dan natura/kenikmatan pegawai sesuai PMK 66/2023.',
                'Optimasi kompensasi gaji direktur vs dividen bebas pajak yang diinvestasikan kembali di NKRI (UU 6/2023 Ps. 4(3)f & PMK 18/2021).',
            ];

        return [
            'blocked'            => true,
            'category'           => $matchedCategory,
            'message'            => $msg,
            'legal_alternatives' => $alternatives,
            'cited_regulations'  => $cited,
        ];
    }

    /**
     * @return array{blocked: bool, category: ?string, message: string, legal_alternatives: string[], cited_regulations: string[]}
     */
    private function allowResult(): array
    {
        return [
            'blocked'            => false,
            'category'           => null,
            'message'            => '',
            'legal_alternatives' => [],
            'cited_regulations'  => [],
        ];
    }
}
