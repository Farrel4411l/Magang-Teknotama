<?php
declare(strict_types=1);

return [
    'id' => [
        'seo_title'       => 'Simulasi Antrean Cuci Mobil AutoClean | TeknoTools',
        'seo_description' => 'Simulasi antrean cuci kendaraan AutoClean dengan tiket AC-001 atomik dan pelacakan status Menunggu, Dicuci, Selesai.',
        'h1'              => 'Simulasi Antrean Cuci Kendaraan (AutoClean)',
        'subtitle'        => 'Ambil nomor antrean cuci kendaraan (AC-001) dan pantau progres pengerjaan secara real-time.',
        'how_it_works'    => [
            'Masukkan nama pelanggan dan pilih paket cuci (Cuci Reguler, Cuci + Wax, atau Cuci Detailing).',
            'Server menerbitkan nomor tiket berurut AC-001 secara atomik.',
            'Petugas dapat memajukan status antrean dari Menunggu menjadi Dicuci hingga Selesai.',
        ],
        'privacy_note'    => 'Data demo antrean AutoClean disimpan sementara di API TeknoTools tanpa pelat nomor atau kontak pribadi.',
        'use_cases'       => [
            'Simulasi antrean layanan cuci mobil atau motor.',
            'Pengujian pelacakan status layanan bertahap berbasis PHP.',
        ],
        'faqs' => [
            [
                'q' => 'Paket cuci apa saja yang tersedia di simulator ini?',
                'a' => 'Tersedia tiga paket: Cuci Reguler, Cuci + Wax, dan Cuci Detailing.',
            ],
            [
                'q' => 'Bagaimana alur perubahan status antrean AutoClean?',
                'a' => 'Setiap tiket dimulai dari status Menunggu, lalu diproses menjadi Dicuci, dan terakhir Selesai.',
            ],
            [
                'q' => 'Apakah tool ini menyimpan data pribadi pelanggan?',
                'a' => 'Tidak. Simulasi ini hanya memakai nama tampilan sementara.',
            ],
        ],
    ],
    'en' => [
        'seo_title'       => 'AutoClean Car Wash Queue Simulator | TeknoTools',
        'seo_description' => 'Simulate an AutoClean car and motorcycle wash queue with sequential AC-001 tickets and Waiting, Washing, Done live status tracking.',
        'h1'              => 'AutoClean Car Wash Queue Simulator',
        'subtitle'        => 'Issue vehicle wash queue tickets (AC-001) and track service progress in real time.',
        'how_it_works'    => [
            'Enter a customer name and select a wash package (Regular, Wash + Wax, or Detailing).',
            'The server issues sequential atomic AC-001 tickets.',
            'Staff can advance each ticket from Waiting to Washing and Done.',
        ],
        'privacy_note'    => 'Demo AutoClean queue entries are stored temporarily on the TeknoTools API with no personal data.',
        'use_cases'       => [
            'Simulating car or motorcycle wash service queues.',
            'Testing multi-step service status tracking in PHP.',
        ],
        'faqs' => [
            [
                'q' => 'Which wash packages are available?',
                'a' => 'Three packages are available: Regular Wash, Wash + Wax, and Detailing.',
            ],
            [
                'q' => 'How does the ticket status progress?',
                'a' => 'Each ticket starts as Waiting, moves to Washing, and finishes as Done.',
            ],
            [
                'q' => 'Does this simulator store personal customer data?',
                'a' => 'No. Only temporary display names are processed.',
            ],
        ],
    ],
];
