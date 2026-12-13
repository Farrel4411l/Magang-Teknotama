<?php
/**
 * TeknoTaxAI — Single Source of Truth Indonesian Tax Rates & Thresholds (PHP 8.3-strict)
 *
 * Seluruh angka hukum positif diverifikasi langsung ke dokumen primer JDIH BPK & DJP
 * per 2026-12-13 (UU 36/2008, UU 7/2021 HPP, UU 6/2023 Cipta Kerja, PP 55/2022 jo. PP 20/2026,
 * PP 7/2021 & PP 8/2021, PMK 101/2016, PMK 18/2021, PMK 66/2023, PMK 164/2023, PMK 168/2023,
 * PMK 81/2024, PMK 131/2024, PER-17/PJ/2015 Lampiran I, & SE-02/PJ/2015).
 */

declare(strict_types=1);

return [
    'bundle_version'     => 'v2026.12',
    'last_verified_date' => '2026-12-13',

    'umkm_final' => [
        'rate'                               => 0.005,
        'omzet_threshold'                    => 4800000000,
        'op_exempt_threshold'                => 500000000,
        'pp20_2026_effective_date'           => '2026-04-22',
        'eligible_entities_post_pp20'        => ['op', 'pt_perorangan', 'koperasi'],
        'unlimited_duration_entities_post_pp20' => ['op', 'pt_perorangan'],
        'koperasi_max_years'                 => 4,
        // Batas waktu PP 55/2022 lama untuk ketentuan peralihan Pasal II angka 1 huruf e PP 20/2026
        'legacy_max_years_pp55'              => [
            'op'            => 7,
            'cv'            => 4,
            'firma'         => 4,
            'koperasi'      => 4,
            'bumdes'        => 4,
            'pt_perorangan' => 4,
            'pt'            => 3,
        ],
    ],

    'entity_rules' => [
        // Batas Usaha Kecil berdasarkan PP Nomor 7 Tahun 2021 & syarat PT Perorangan PP 8/2021
        'pt_perorangan_max_umk_omzet'   => 15000000000,
        'pt_perorangan_max_umk_capital' => 5000000000,
    ],

    // Lapisan tarif progresif PPh Orang Pribadi (Pasal 17 ayat (1) huruf a UU PPh jo. UU 7/2021)
    'pph_op_brackets' => [
        ['min' => 0,          'max' => 60000000,   'rate' => 0.05],
        ['min' => 60000000,   'max' => 250000000,  'rate' => 0.15],
        ['min' => 250000000,  'max' => 500000000,  'rate' => 0.25],
        ['min' => 500000000,  'max' => 5000000000, 'rate' => 0.30],
        ['min' => 5000000000, 'max' => null,       'rate' => 0.35],
    ],

    // Besaran PTKP (PMK 101/PMK.010/2016)
    'ptkp' => [
        'TK/0'  => 54000000,
        'TK/1'  => 58500000,
        'TK/2'  => 63000000,
        'TK/3'  => 67500000,
        'K/0'   => 58500000,
        'K/1'   => 63000000,
        'K/2'   => 67500000,
        'K/3'   => 72000000,
        'K/I/0' => 112500000,
        'K/I/1' => 117000000,
        'K/I/2' => 121500000,
        'K/I/3' => 126000000,
        'wife_combined_addition' => 54000000,
    ],

    // Rekonsiliasi PPh 21 Tahunan Masa Pajak Terakhir (PMK 168/2023)
    'pph21_director' => [
        'biaya_jabatan_rate'       => 0.05,
        'biaya_jabatan_max_annual' => 6000000,
    ],

    // PPh Badan Pasal 17 ayat (1) huruf b & Fasilitas Pasal 31E UU PPh (SE-02/PJ/2015)
    'pph_badan' => [
        'general_rate'       => 0.22,
        'ps31e_discount'     => 0.50,
        'ps31e_facility_rate'=> 0.11,
        'ps31e_omzet_base'   => 4800000000,
        'ps31e_omzet_cap'    => 50000000000,
    ],

    // Perlakuan Pajak Dividen WP Orang Pribadi Dalam Negeri (Pasal 4(3)f jo. PMK 18/2021 & Ps. 17(2c))
    'dividend_op' => [
        'reinvested_rate'        => 0.0,
        'reinvest_min_years'     => 3,
        'non_reinvested_final_rate' => 0.10,
    ],

    // Ambang Pengukuhan PKP (PMK 164/2023 Ps. 17 jo. PMK 81/2024 Ps. 60) & Tarif PPN (PMK 131/2024)
    'ppn_pkp' => [
        'pkp_threshold'              => 4800000000,
        'statutory_rate'             => 0.12,
        'non_luxury_dpp_numerator'   => 11,
        'non_luxury_dpp_denominator' => 12,
        'non_luxury_effective_rate'  => 0.11,
        'luxury_effective_rate'      => 0.12,
        'registration_deadline_code' => 'end_of_fiscal_year',
    ],

    'nppn_zones' => [
        'keys' => ['top10_capitals', 'other_capitals', 'other_regions'],
        'top10_capitals_list' => [
            'Medan',
            'Palembang',
            'Jakarta',
            'Bandung',
            'Semarang',
            'Surabaya',
            'Denpasar',
            'Manado',
            'Makassar',
            'Pontianak',
        ],
    ],

    // 20 KLU Terverifikasi Langsung dari Lampiran I PER-17/PJ/2015
    // Format rates: [top10_capitals, other_capitals, other_regions] dalam persen (%)
    'nppn_klu_table' => [
        '62010' => [
            'no_urut' => 1151,
            'klu'     => '62010',
            'name_id' => 'Kegiatan Pemrograman Komputer',
            'name_en' => 'Computer Programming Activities',
            'rates'   => ['top10_capitals' => 50.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '62020' => [
            'no_urut' => 1152,
            'klu'     => '62020',
            'name_id' => 'Kegiatan Konsultasi Komputer & Manajemen Fasilitas Komputer',
            'name_en' => 'Computer Consultancy & Facilities Management',
            'rates'   => ['top10_capitals' => 50.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '63120' => [
            'no_urut' => 1156,
            'klu'     => '63120',
            'name_id' => 'Portal Web',
            'name_en' => 'Web Portals',
            'rates'   => ['top10_capitals' => 55.0, 'other_capitals' => 53.0, 'other_regions' => 51.0],
        ],
        '66221' => [
            'no_urut' => 1205,
            'klu'     => '66221',
            'name_id' => 'Jasa Agen Asuransi',
            'name_en' => 'Insurance Agent Services',
            'rates'   => ['top10_capitals' => 50.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '68200' => [
            'no_urut' => 1213,
            'klu'     => '68200',
            'name_id' => 'Real Estat Atas Dasar Balas Jasa (Fee) atau Kontrak',
            'name_en' => 'Real Estate on a Fee or Contract Basis',
            'rates'   => ['top10_capitals' => 20.0, 'other_capitals' => 17.5, 'other_regions' => 17.0],
        ],
        '69100' => [
            'no_urut' => 1214,
            'klu'     => '69100',
            'name_id' => 'Jasa Hukum (Advokat / Penasihat Hukum)',
            'name_en' => 'Legal Services (Lawyer / Legal Counsel)',
            'rates'   => ['top10_capitals' => 51.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '69200' => [
            'no_urut' => 1215,
            'klu'     => '69200',
            'name_id' => 'Jasa Akuntansi, Pembukuan & Pemeriksa; Konsultasi Pajak',
            'name_en' => 'Accounting, Bookkeeping, Auditing & Tax Consultancy',
            'rates'   => ['top10_capitals' => 50.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '70209' => [
            'no_urut' => 1219,
            'klu'     => '70209',
            'name_id' => 'Kegiatan Konsultasi Manajemen Lainnya',
            'name_en' => 'Other Management Consultancy Activities',
            'rates'   => ['top10_capitals' => 50.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '71100' => [
            'no_urut' => 1220,
            'klu'     => '71100',
            'name_id' => 'Jasa Arsitektur & Teknik Sipil serta Konsultasi Teknis',
            'name_en' => 'Architectural & Civil Engineering Consultancy',
            'rates'   => ['top10_capitals' => 50.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '73100' => [
            'no_urut' => 1231,
            'klu'     => '73100',
            'name_id' => 'Periklanan (Agen Iklan & Kampanye Pemasaran)',
            'name_en' => 'Advertising Services',
            'rates'   => ['top10_capitals' => 50.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '74100' => [
            'no_urut' => 1233,
            'klu'     => '74100',
            'name_id' => 'Jasa Perancangan Khusus (Desain Grafis, Interior, Produk)',
            'name_en' => 'Specialized Design Activities',
            'rates'   => ['top10_capitals' => 32.0, 'other_capitals' => 31.0, 'other_regions' => 29.0],
        ],
        '74201' => [
            'no_urut' => 1234,
            'klu'     => '74201',
            'name_id' => 'Jasa Fotografi',
            'name_en' => 'Photographic Services',
            'rates'   => ['top10_capitals' => 50.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '85499' => [
            'no_urut' => 1311,
            'klu'     => '85499',
            'name_id' => 'Jasa Pendidikan Lainnya Swasta',
            'name_en' => 'Other Private Education Services',
            'rates'   => ['top10_capitals' => 30.0, 'other_capitals' => 27.5, 'other_regions' => 25.0],
        ],
        '86201' => [
            'no_urut' => 1322,
            'klu'     => '86201',
            'name_id' => 'Praktik Dokter Umum',
            'name_en' => 'General Medical Practice',
            'rates'   => ['top10_capitals' => 50.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '86202' => [
            'no_urut' => 1323,
            'klu'     => '86202',
            'name_id' => 'Praktik Dokter Spesialis',
            'name_en' => 'Specialist Medical Practice',
            'rates'   => ['top10_capitals' => 50.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '90002' => [
            'no_urut' => 1342,
            'klu'     => '90002',
            'name_id' => 'Kegiatan Pekerja Seni (Artis, Musisi, Kreator Konten)',
            'name_en' => 'Performing & Creative Arts Workers',
            'rates'   => ['top10_capitals' => 50.0, 'other_capitals' => 50.0, 'other_regions' => 50.0],
        ],
        '47112' => [
            'no_urut' => 815,
            'klu'     => '47112',
            'name_id' => 'Perdagangan Eceran Makanan, Minuman & Tembakau (Tradisional)',
            'name_en' => 'Traditional Retail of Food, Beverages & Tobacco',
            'rates'   => ['top10_capitals' => 30.0, 'other_capitals' => 25.0, 'other_regions' => 20.0],
        ],
        '47711' => [
            'no_urut' => 870,
            'klu'     => '47711',
            'name_id' => 'Perdagangan Eceran Pakaian',
            'name_en' => 'Retail Sale of Clothing',
            'rates'   => ['top10_capitals' => 30.0, 'other_capitals' => 25.0, 'other_regions' => 20.0],
        ],
        '47919' => [
            'no_urut' => 985,
            'klu'     => '47919',
            'name_id' => 'Perdagangan Eceran Melalui Media / Online Lainnya',
            'name_en' => 'Retail Sale via Media / Online Commerce',
            'rates'   => ['top10_capitals' => 30.0, 'other_capitals' => 25.0, 'other_regions' => 20.0],
        ],
        '56101' => [
            'no_urut' => 1106,
            'klu'     => '56101',
            'name_id' => 'Restoran',
            'name_en' => 'Restaurants',
            'rates'   => ['top10_capitals' => 25.0, 'other_capitals' => 20.0, 'other_regions' => 20.0],
        ],
    ],
];
