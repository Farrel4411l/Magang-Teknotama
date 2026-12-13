<?php
/**
 * TeknoTaxAI — Pre-Egress PII Masker (UU PDP No. 27/2022 Compliance, PHP 8.3-strict)
 *
 * Dijalankan HANYA pada teks bebas chat sebelum dikirim ke API LLM eksternal.
 * Melindungi istilah hukum generik (allowlist: PT Perorangan, PT PMA, PT Umum, CV Baru, dll.)
 * serta nominal uang tanpa titik (mis. 15000000000) agar tidak tersensor keliru.
 */

declare(strict_types=1);

namespace TeknoTaxAI\Security;

final class PiiMasker
{
    /**
     * Istilah badan usaha generik yang wajib dilindungi agar tidak tersensor sebagai nama perusahaan.
     *
     * @var string[]
     */
    private const GENERIC_ENTITY_ALLOWLIST = [
        'pt perorangan',
        'pt umum',
        'pt biasa',
        'pt pma',
        'pt pmdn',
        'pt terbuka',
        'pt tbk',
        'pt tertutup',
        'pt baru',
        'pt lama',
        'pt konvensional',
        'pt tradisional',
        'pt lokal',
        'pt eksisting',
        'cv baru',
        'cv lama',
        'cv umum',
        'cv konvensional',
        'firma baru',
        'firma lama',
        'firma umum',
        'koperasi baru',
        'koperasi lama',
        'koperasi umum',
    ];

    /**
     * Kata sifat/posisi umum yang tidak boleh disedot sebagai bagian dari nama PT/CV.
     *
     * @var string[]
     */
    private const ENTITY_STOPWORDS = [
        'baru', 'lama', 'biasa', 'umum', 'perorangan', 'pma', 'pmdn', 'tbk',
        'saya', 'kami', 'anda', 'tersebut', 'ini', 'itu', 'yang', 'atau',
        'dan', 'jika', 'apabila', 'dengan', 'untuk', 'omzet', 'pajak', 'ppn', 'pkp',
    ];

    /**
     * @return array{masked_text: string, redacted_count: int, redacted_types: string[]}
     */
    public function mask(string $text): array
    {
        $out = $text;
        $count = 0;
        $types = [];

        $record = static function (string $type) use (&$count, &$types): void {
            $count++;
            if (!in_array($type, $types, true)) {
                $types[] = $type;
            }
        };

        // 1. NPWP format baku 15 digit (XX.XXX.XXX.X-XXX.XXX)
        $out = (string) preg_replace_callback(
            '/\b\d{2}\.\d{3}\.\d{3}\.\d-\d{3}\.\d{3}\b/',
            static function () use ($record): string {
                $record('tax_id');
                return '[ID_PAJAK_REDACTED]';
            },
            $out
        );

        // 2. NITKU Coretax 22 digit berbasis konteks
        $out = (string) preg_replace_callback(
            '/\b(nitku)\s*([:#=-])?\s*(\d{22})\b/i',
            static function (array $m) use ($record): string {
                $record('nitku');
                $sep = isset($m[2]) && $m[2] !== '' ? $m[2] . ' ' : ' ';
                return $m[1] . $sep . '[NITKU_REDACTED]';
            },
            $out
        );

        // 3. NIK / NPWP 15-16 digit berbasis konteks (dengan pelindung nominal uang)
        $out = (string) preg_replace_callback(
            '/\b(nik|npwp|ktp|no\.?\s*identitas)\s*([:#=-])?\s*(\d[\d\s\-\.]{13,20}\d)\b/i',
            static function (array $m) use ($record): string {
                $digits = (string) preg_replace('/\D/', '', $m[3]);
                $len = strlen($digits);
                if (($len !== 15 && $len !== 16) || str_ends_with($digits, '000000')) {
                    return $m[0];
                }
                $record('tax_id');
                $sep = isset($m[2]) && $m[2] !== '' ? $m[2] . ' ' : ' ';
                return $m[1] . $sep . '[ID_PAJAK_REDACTED]';
            },
            $out
        );

        // 4. Nomor rekening bank berbasis konteks (8-18 digit, lindungi nominal bulat berakhiran 000000)
        $out = (string) preg_replace_callback(
            '/\b((?:no\.?\s*)?rek(?:ening)?|account(?:\s+no\.?)?|bca|mandiri|bri|bni|bsi|cimb|permata|danamon)\s*([:#=-])?\s*(\d{8,18})\b/i',
            static function (array $m) use ($record): string {
                if (str_ends_with($m[3], '000000')) {
                    return $m[0];
                }
                $record('bank_account');
                $sep = isset($m[2]) && $m[2] !== '' ? $m[2] . ' ' : ' ';
                return $m[1] . $sep . '[REKENING_REDACTED]';
            },
            $out
        );

        // 5. Email
        $out = (string) preg_replace_callback(
            '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/',
            static function () use ($record): string {
                $record('email');
                return '[EMAIL_REDACTED]';
            },
            $out
        );

        // 6. Nomor Telepon / WhatsApp Indonesia (+628xxx / 08xxx / 021xxx)
        $out = (string) preg_replace_callback(
            '/(?<!\d)(?:\+?62|0)[\s\-]?8[1-9](?:[\s\-]?\d){7,12}\b/',
            static function () use ($record): string {
                $record('phone');
                return '[TELEPON_REDACTED]';
            },
            $out
        );
        $out = (string) preg_replace_callback(
            '/\b(?:\+?62|0)21[\s\-]?\d(?:[\s\-]?\d){5,8}\b/',
            static function () use ($record): string {
                $record('phone');
                return '[TELEPON_REDACTED]';
            },
            $out
        );

        // 7. Nama badan usaha spesifik (dengan allowlist istilah hukum pajak generik)
        $out = (string) preg_replace_callback(
            '/\b(PT\.?|CV\.?|Firma|Yayasan|Koperasi)\s+([A-Z][A-Za-z0-9&\.\-]*(?:\s+[A-Z][A-Za-z0-9&\.\-]*){0,4})\b/',
            static function (array $m) use ($record): string {
                $prefix = rtrim($m[1], '.');
                $words = preg_split('/\s+/', trim($m[2])) ?: [];

                $cleanWords = [];
                foreach ($words as $idx => $w) {
                    $lw = strtolower(rtrim($w, '.,'));
                    if ($idx === 0 && in_array($prefix . ' ' . $lw, self::GENERIC_ENTITY_ALLOWLIST, true)) {
                        return $m[0];
                    }
                    if ($idx > 0 && in_array($lw, self::ENTITY_STOPWORDS, true)) {
                        break;
                    }
                    $cleanWords[] = $w;
                }

                if (count($cleanWords) === 0) {
                    return $m[0];
                }

                $normalized = strtolower($prefix . ' ' . implode(' ', $cleanWords));
                if (in_array($normalized, self::GENERIC_ENTITY_ALLOWLIST, true)) {
                    return $m[0];
                }

                $suffixRest = '';
                if (count($cleanWords) < count($words)) {
                    $remaining = array_slice($words, count($cleanWords));
                    $suffixRest = ' ' . implode(' ', $remaining);
                }

                $record('entity_name');
                return '[ENTITAS_USAHA]' . $suffixRest;
            },
            $out
        );

        return [
            'masked_text'    => $out,
            'redacted_count' => $count,
            'redacted_types' => $types,
        ];
    }
}
