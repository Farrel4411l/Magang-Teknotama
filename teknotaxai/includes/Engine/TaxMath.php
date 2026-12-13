<?php
/**
 * TeknoTaxAI — Deterministic Tax Math & PTKP Primitives (PHP 8.3-strict)
 */

declare(strict_types=1);

namespace TeknoTaxAI\Engine;

final class TaxMath
{
    /**
     * Pembulatan ke bawah ribuan penuh atas Penghasilan Kena Pajak (Pasal 17 ayat (4) UU PPh & SE-02/PJ/2015).
     */
    public static function floorToThousands(float|int $amount): int
    {
        if ($amount <= 0) {
            return 0;
        }
        $floored = (int) floor((float) $amount);
        if ($floored < 1000) {
            return 0;
        }
        return intdiv($floored, 1000) * 1000;
    }

    /**
     * Hitung PPh progresif Orang Pribadi Pasal 17 ayat (1) huruf a UU PPh jo. UU HPP.
     *
     * @param array<int, array{min: int, max: ?int, rate: float}> $brackets
     * @return array{
     *     phkp: int,
     *     total_tax: int,
     *     marginal_rate_pct: float,
     *     brackets: array<int, array{min: int, max: ?int, rate_pct: float, taxable_slice: int, tax: int}>
     * }
     */
    public static function computeProgressiveOpTax(int $phkp, array $brackets): array
    {
        $safePhkp = max(0, $phkp);
        $remaining = $safePhkp;
        $totalTaxExact = 0.0;
        $marginalRate = 0.0;
        $breakdown = [];

        foreach ($brackets as $tier) {
            if ($remaining <= 0) {
                break;
            }
            $min = (int) $tier['min'];
            $max = $tier['max'] !== null ? (int) $tier['max'] : null;
            $rate = (float) $tier['rate'];

            $bandCap = $max === null ? $remaining : max(0, $max - $min);
            $slice = min($remaining, $bandCap);
            if ($slice <= 0) {
                continue;
            }

            $sliceTax = $slice * $rate;
            $totalTaxExact += $sliceTax;
            $marginalRate = $rate * 100.0;

            $breakdown[] = [
                'min'           => $min,
                'max'           => $max,
                'rate_pct'      => round($rate * 100.0, 2),
                'taxable_slice' => $slice,
                'tax'           => (int) round($sliceTax),
            ];

            $remaining -= $slice;
        }

        return [
            'phkp'              => $safePhkp,
            'total_tax'         => (int) round($totalTaxExact),
            'marginal_rate_pct' => round($marginalRate, 2),
            'brackets'          => $breakdown,
        ];
    }

    /**
     * Resolusi PTKP dengan dukungan dropdown 8 status dasar (TK/0..K/3) + checkbox pisah usaha istri (K/I/0..K/I/3).
     *
     * @param array<string, mixed> $rates
     * @return array{code: string, amount: int}
     */
    public static function resolvePtkp(string $baseStatus, bool $wifeBusinessCombined, array $rates): array
    {
        $ptkpTable = $rates['ptkp'] ?? [];
        $clean = strtoupper(trim($baseStatus));

        if ($wifeBusinessCombined && str_starts_with($clean, 'K/') && !str_starts_with($clean, 'K/I/')) {
            $clean = 'K/I/' . substr($clean, 2);
        }

        if (!isset($ptkpTable[$clean]) || $clean === 'WIFE_COMBINED_ADDITION') {
            $clean = $wifeBusinessCombined ? 'K/I/0' : 'TK/0';
        }

        return [
            'code'   => $clean,
            'amount' => (int) ($ptkpTable[$clean] ?? 54000000),
        ];
    }

    public static function effectiveRatePct(int|float $tax, int|float $base): float
    {
        if ($base <= 0 || $tax <= 0) {
            return 0.0;
        }
        return round(((float) $tax / (float) $base) * 100.0, 2);
    }
}
