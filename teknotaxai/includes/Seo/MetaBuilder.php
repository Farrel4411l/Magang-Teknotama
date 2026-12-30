<?php
/**
 * TeknoTaxAI — Bilingual SEO Metadata, Hreflang & JSON-LD Builder (PHP 8.3-strict)
 */

declare(strict_types=1);

namespace TeknoTaxAI\Seo;

final class MetaBuilder
{
    /**
     * Build validated metadata bundle for any route & language.
     *
     * @return array<string, mixed>
     */
    public static function forRoute(string $routeKey, string $lang): array
    {
        $code = ($lang === 'en') ? 'en' : 'id';
        $cfg = ttx_app_config();
        $canonical = ttx_canonical_url($routeKey, $code);
        $altId = ttx_canonical_url($routeKey, 'id');
        $altEn = ttx_canonical_url($routeKey, 'en');

        $catalog = self::catalog();
        $entry = $catalog[$routeKey][$code] ?? $catalog['home'][$code];

        $seoPublicIndexing = (bool) ($cfg['seo_public_indexing'] ?? false);
        $robots = $seoPublicIndexing
            ? (string) ($entry['robots'] ?? 'index, follow')
            : 'noindex, nofollow, noarchive';

        $breadcrumbs = [
            [
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => 'TeknoTaxAI',
                'item'     => ttx_canonical_url('home', $code),
            ],
        ];
        if ($routeKey !== 'home') {
            if (in_array($routeKey, ['sim_umkm', 'sim_entity', 'sim_deductible'], true)) {
                $breadcrumbs[] = [
                    '@type'    => 'ListItem',
                    'position' => 2,
                    'name'     => ttx_t('nav_simulators', $code),
                    'item'     => ttx_canonical_url('simulators', $code),
                ];
                $breadcrumbs[] = [
                    '@type'    => 'ListItem',
                    'position' => 3,
                    'name'     => (string) $entry['crumb'],
                    'item'     => $canonical,
                ];
            } else {
                $breadcrumbs[] = [
                    '@type'    => 'ListItem',
                    'position' => 2,
                    'name'     => (string) $entry['crumb'],
                    'item'     => $canonical,
                ];
            }
        }

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type'               => 'WebApplication',
                    'name'                => 'TeknoTaxAI',
                    'url'                 => ttx_canonical_url('home', $code),
                    'applicationCategory' => 'FinanceApplication',
                    'operatingSystem'     => 'Web',
                    'inLanguage'          => $code === 'en' ? 'en-US' : 'id-ID',
                    'offers'              => [
                        '@type'         => 'Offer',
                        'price'         => '0',
                        'priceCurrency' => 'IDR',
                    ],
                    'publisher'           => [
                        '@type' => 'Organization',
                        'name'  => (string) ($cfg['entity_name'] ?? 'PT Teknotama Prakarsa Mulia'),
                        'url'   => (string) ($cfg['canonical_origin'] ?? 'https://teknotama.com'),
                    ],
                ],
                [
                    '@type'           => 'BreadcrumbList',
                    'itemListElement' => $breadcrumbs,
                ],
            ],
        ];

        if ($routeKey === 'home') {
            $jsonLd['@graph'][] = self::homeFaqSchema($code);
        }

        $result = [
            'route_key'   => $routeKey,
            'lang'        => $code,
            'html_lang'   => $code === 'en' ? 'en' : 'id',
            'og_locale'   => $code === 'en' ? 'en_US' : 'id_ID',
            'title'       => (string) $entry['title'],
            'description' => (string) $entry['description'],
            'robots'      => $robots,
            'canonical'   => $canonical,
            'hreflang_id' => $altId,
            'hreflang_en' => $altEn,
            'hreflang_x'  => $altId,
            'json_ld'     => $jsonLd,
        ];
        return self::applySeoHubOverride($result);
    }

    /**
     * Thin read-only SEO Hub override hook (< 0.1 ms, zero effect when compiled file is absent).
     * Strictly preserves canonical, hreflang, and skips noindex/404 routes.
     *
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    private static function applySeoHubOverride(array $meta): array
    {
        if (($meta['route_key'] ?? '') === 'error_404' || empty($meta['canonical'])) {
            return $meta;
        }
        $compiledFile = dirname(__DIR__, 3) . '/marketing/data/seo_compiled/teknotaxai.json';
        if (!is_file($compiledFile) || !is_readable($compiledFile)) {
            return $meta;
        }
        $raw = @file_get_contents($compiledFile);
        $map = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($map)) {
            return $meta;
        }
        $path = (string) (parse_url((string) $meta['canonical'], PHP_URL_PATH) ?? '');
        if ($path === '' || !isset($map[$path]) || !is_array($map[$path])) {
            return $meta;
        }
        $ov = $map[$path];
        if (!empty($ov['title']) && is_string($ov['title'])) {
            $meta['title'] = $ov['title'];
        }
        if (!empty($ov['description']) && is_string($ov['description'])) {
            $meta['description'] = $ov['description'];
        }
        if (!empty($ov['og_image']) && is_string($ov['og_image']) && str_starts_with($ov['og_image'], 'https://teknotama.com/')) {
            $meta['og_image'] = $ov['og_image'];
        }
        if (!empty($ov['faqs']) && is_array($ov['faqs']) && !empty($meta['json_ld']['@graph']) && is_array($meta['json_ld']['@graph'])) {
            $entities = [];
            foreach ($ov['faqs'] as $faq) {
                if (is_array($faq) && !empty($faq['q']) && !empty($faq['a'])) {
                    $entities[] = [
                        '@type'          => 'Question',
                        'name'           => (string) $faq['q'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => (string) $faq['a']],
                    ];
                }
            }
            if ($entities !== []) {
                $meta['json_ld']['@graph'][] = [
                    '@type'      => 'FAQPage',
                    'mainEntity' => $entities,
                ];
            }
        }
        return $meta;
    }

    /**
     * @return array<string, array<string, array<string, string>>>
     */
    private static function catalog(): array
    {
        // Semua title <= 60 karakter dan meta description <= 160 karakter
        return [
            'home' => [
                'id' => [
                    'title'       => 'TeknoTaxAI — Simulasi & Perencanaan Pajak Legal Indonesia',
                    'description' => 'Asisten simulasi pajak legal Indonesia: hitung PPh Final UMKM 0,5% (PP 20/2026), NPPN, Pasal 31E, komparasi OP/CV/PT, dan PKP gratis.',
                    'crumb'       => 'Beranda',
                ],
                'en' => [
                    'title'       => 'TeknoTaxAI — Legal Indonesian Tax Simulation & Planning',
                    'description' => 'Deterministic Indonesian tax simulators: 0.5% MSME Final Tax (PP 20/2026), NPPN, Art. 31E corporate tax, OP/CV/PT comparison & PKP/VAT.',
                    'crumb'       => 'Home',
                ],
            ],
            'simulators' => [
                'id' => [
                    'title'       => 'Simulator Pajak Bisnis Indonesia Gratis | TeknoTaxAI',
                    'description' => 'Kumpulan kalkulator pajak deterministik gratis: PPh Final UMKM vs Umum, Komparasi Badan Usaha OP/CV/PT, dan Cek PKP/PPN serta Biaya Deductible.',
                    'crumb'       => 'Simulator Pajak',
                ],
                'en' => [
                    'title'       => 'Free Indonesian Business Tax Simulators | TeknoTaxAI',
                    'description' => 'Free deterministic tax calculators for Indonesia: 0.5% MSME vs General & NPPN, OP/CV/PT entity comparison, and PKP/VAT deductible checker.',
                    'crumb'       => 'Tax Simulators',
                ],
            ],
            'sim_umkm' => [
                'id' => [
                    'title'       => 'Kalkulator PPh Final UMKM 0,5% vs Umum & NPPN | TeknoTaxAI',
                    'description' => 'Hitung kelayakan PPh Final 0,5% PP 55/2022 jo. PP 20/2026, batas Rp500jt OP, agregasi Ps. 58, tarif umum Ps. 17/31E, dan NPPN PER-17/PJ/2015.',
                    'crumb'       => 'UMKM 0,5% vs Umum',
                ],
                'en' => [
                    'title'       => '0.5% MSME Final Tax vs General & NPPN | TeknoTaxAI',
                    'description' => 'Simulate PP 55/2022 jo. PP 20/2026 0.5% MSME Final Tax eligibility, Rp500M exemption, Art. 17/31E general tax, and 20-KLU NPPN norms.',
                    'crumb'       => 'MSME vs General',
                ],
            ],
            'sim_entity' => [
                'id' => [
                    'title'       => 'Komparasi Pajak OP vs CV vs PT Perorangan vs PT | TeknoTaxAI',
                    'description' => 'Bandingkan beban pajak OP, CV (prive 0%), PT Perorangan (maks Rp15M), dan PT Biasa plus optimizer Gaji Direktur PPh 21 vs Dividen EAT.',
                    'crumb'       => 'Komparasi Badan Usaha',
                ],
                'en' => [
                    'title'       => 'Indonesia Entity Tax: OP vs CV vs PT | TeknoTaxAI',
                    'description' => 'Compare total tax across OP, CV (tax-free prive), Single-Member PT, and Standard PT plus constrained Director Salary vs EAT Dividend optimizer.',
                    'crumb'       => 'Entity Comparison',
                ],
            ],
            'sim_deductible' => [
                'id' => [
                    'title'       => 'Cek PKP/PPN & Biaya Deductible Pajak | TeknoTaxAI',
                    'description' => 'Cek kewajiban PKP Rp4,8M (PMK 164/2023), PPN 11%/12% (PMK 131/2024), dan 18 pos biaya deductible vs non-deductible Pasal 6 & 9 UU PPh.',
                    'crumb'       => 'Deductible & PKP',
                ],
                'en' => [
                    'title'       => 'Indonesia PKP/VAT & Deductible Checker | TeknoTaxAI',
                    'description' => 'Check Indonesia Rp4.8B PKP threshold (PMK 164/2023), 11%/12% VAT (PMK 131/2024), and 18 deductible vs non-deductible corporate expense rules.',
                    'crumb'       => 'Deductible & PKP',
                ],
            ],
            'regulations' => [
                'id' => [
                    'title'       => 'Korpus Regulasi Pajak Indonesia Aktif | TeknoTaxAI',
                    'description' => 'Referensi terkurasi peraturan pajak positif Indonesia: UU HPP, UU Cipta Kerja, PP 20/2026, PMK 164/2023, PMK 131/2024, dan PER-17/PJ/2015.',
                    'crumb'       => 'Regulasi',
                ],
                'en' => [
                    'title'       => 'Curated Indonesian Tax Regulations Hub | TeknoTaxAI',
                    'description' => 'Verified Indonesian positive tax statutes powering TeknoTaxAI: UU HPP, PP 20/2026, PMK 164/2023, PMK 131/2024, and PER-17/PJ/2015.',
                    'crumb'       => 'Regulations',
                ],
            ],
            'privacy' => [
                'id' => [
                    'title'       => 'Privasi UU PDP & Disclaimer Hukum | TeknoTaxAI',
                    'description' => 'Kebijakan privasi UU PDP No. 27/2022, jaminan nol simpan data keuangan mentah, batasan tanggung jawab edukatif, dan hapus sesi browser.',
                    'crumb'       => 'Privasi & Legal',
                ],
                'en' => [
                    'title'       => 'UU PDP Privacy Policy & Legal Disclaimer | TeknoTaxAI',
                    'description' => 'Personal Data Protection (UU PDP No. 27/2022) policy, zero financial storage commitment, educational tax simulation limits, and session wipe.',
                    'crumb'       => 'Privacy & Legal',
                ],
            ],
            'planner' => [
                'id' => [
                    'title'       => 'Planner Pajak AI 3-Panel & Simulasi Legal | TeknoTaxAI',
                    'description' => 'Workspace 3-panel TeknoTaxAI: input keuangan terstruktur, dashboard skenario pajak deterministik, & asisten AI bersitasi regulasi resmi + sensor PII.',
                    'crumb'       => 'Planner AI',
                    'robots'      => 'index, follow',
                ],
                'en' => [
                    'title'       => '3-Panel Indonesian AI Tax Planner Workspace | TeknoTaxAI',
                    'description' => 'All-in-one Indonesian tax workspace: guided intake, deterministic scenario dashboard, PII-masked citation-grounded chat, & BKP consultant escalation.',
                    'crumb'       => 'AI Planner',
                    'robots'      => 'index, follow',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function homeFaqSchema(string $lang): array
    {
        if ($lang === 'en') {
            return [
                '@type'      => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type'          => 'Question',
                        'name'           => 'Are newly incorporated CVs and Standard PTs still eligible for the 0.5% MSME Final Tax in 2026?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Under PP No. 20/2026 (effective 22 April 2026), newly registered CVs, Firmas, Standard PTs, and BUMDes are excluded from the 0.5% MSME Final Tax and use the general Article 17 / Article 31E corporate income tax regime. Only Individuals (OP), Single-Member PTs (PT Perorangan), and Cooperatives (max 4 years) qualify, while pre-22 April 2026 entities keep their remaining PP 55/2022 transition period.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'Does TeknoTaxAI store my company revenue or tax simulation figures?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'No. TeknoTaxAI runs ephemeral server-side deterministic calculations and stores zero user financial figures, company names, or chat prompts on the server, in compliance with Indonesia\'s UU PDP No. 27/2022.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'When must a business register as a Taxable Entrepreneur (PKP) once annual revenue exceeds Rp4.8 billion?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Under PMK 164/2023 Article 17 jo. PMK 81/2024 Article 60, a taxpayer whose gross revenue exceeds Rp4.8 billion must apply for PKP registration no later than the end of that fiscal year, and starts collecting VAT from the first tax period of the following fiscal year unless opting in earlier.',
                        ],
                    ],
                ],
            ];
        }

        return [
            '@type'      => 'FAQPage',
            'mainEntity' => [
                [
                    '@type'          => 'Question',
                    'name'           => 'Apakah CV dan PT Biasa baru masih boleh memakai PPh Final UMKM 0,5% pada tahun 2026?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => 'Berdasarkan PP Nomor 20 Tahun 2026 (berlaku 22 April 2026), CV, Firma, PT Biasa, dan BUMDes yang baru terdaftar mulai 22 April 2026 tidak lagi termasuk subjek PPh Final 0,5% dan langsung menggunakan tarif umum Pasal 17 / fasilitas Pasal 31E. Hanya Orang Pribadi (OP), PT Perorangan (tanpa batas waktu), dan Koperasi (maks 4 tahun) yang berhak, sementara CV/PT terdaftar sebelum 22 April 2026 melanjutkan sisa jangka waktu peralihan PP 55/2022.',
                    ],
                ],
                [
                    '@type'          => 'Question',
                    'name'           => 'Apakah TeknoTaxAI menyimpan data omzet atau keuangan perusahaan saya di server?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => 'Tidak. Seluruh simulasi TeknoTaxAI bersifat efemeral tanpa menyimpan angka keuangan mentah, NPWP, nama perusahaan, maupun teks chat di server sesuai prinsip minimalisasi data UU PDP No. 27/2022.',
                    ],
                ],
                [
                    '@type'          => 'Question',
                    'name'           => 'Kapan batas waktu wajib daftar PKP jika omzet melewati Rp4,8 Miliar?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => 'Sesuai PMK 164 Tahun 2023 Pasal 17 jo. PMK 81 Tahun 2024 Pasal 60, wajib pajak yang omzetnya melampaui Rp4,8 Miliar wajib melaporkan usaha untuk dikukuhkan sebagai PKP paling lambat akhir tahun buku yang bersangkutan, dan mulai memungut PPN sejak masa pajak pertama tahun buku berikutnya.',
                    ],
                ],
            ],
        ];
    }
}
