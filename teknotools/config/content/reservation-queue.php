<?php
declare(strict_types=1);

return [
    'id' => [
        'seo_title'       => 'Simulasi Antrean Reservasi Meja & Tamu | TeknoTools',
        'seo_description' => 'Simulasi antrean reservasi meja & tamu dengan kode booking RSV-001 atomik, kapasitas 100 entri, dan pembatalan instan.',
        'h1'              => 'Simulasi Antrean Reservasi Meja & Tamu',
        'subtitle'        => 'Kelola reservasi tamu dengan kode booking berurut RSV-001 secara atomik dan pembaruan status instan.',
        'how_it_works'    => [
            'Isi nama tamu, jumlah orang (1–12), dan jam kedatangan.',
            'Server menerbitkan kode reservasi berurut (RSV-001, RSV-002, ...) menggunakan flock(LOCK_EX).',
            'Tamu atau admin dapat membatalkan reservasi langsung dari papan daftar.',
        ],
        'privacy_note'    => 'Data demo reservasi disimpan sementara di API TeknoTools tanpa nomor telepon atau email pribadi.',
        'use_cases'       => [
            'Simulasi sistem reservasi restoran, klinik, atau ruang rapat.',
            'Pengujian penerbitan kode reservasi berurut tanpa tabrakan.',
        ],
        'faqs' => [
            [
                'q' => 'Berapa kapasitas maksimal daftar reservasi di simulator ini?',
                'a' => 'Daftar reservasi menyimpan hingga 100 entri terbaru secara atomik.',
            ],
            [
                'q' => 'Apakah kode reservasi RSV-001 bisa ganda?',
                'a' => 'Tidak. Server menggunakan file locking flock(LOCK_EX) agar setiap kode tetap unik.',
            ],
            [
                'q' => 'Apakah tool ini menyimpan kontak pribadi tamu?',
                'a' => 'Tidak. Simulasi ini hanya memakai nama tampilan sementara.',
            ],
        ],
    ],
    'en' => [
        'seo_title'       => 'Table & Guest Reservation Queue Simulator | TeknoTools',
        'seo_description' => 'Simulate a restaurant table and guest reservation queue with atomic RSV-001 codes, 100-entry capacity, and instant board cancellation.',
        'h1'              => 'Table & Guest Reservation Queue Simulator',
        'subtitle'        => 'Manage guest reservations with atomic sequential RSV-001 codes and instant status updates.',
        'how_it_works'    => [
            'Enter a guest name, party size (1–12), and arrival time slot.',
            'The server issues sequential reservation codes (RSV-001, RSV-002, ...) via flock(LOCK_EX).',
            'Reservations can be cancelled directly from the live board.',
        ],
        'privacy_note'    => 'Demo reservation entries are stored temporarily on the TeknoTools API with no phone or email data.',
        'use_cases'       => [
            'Simulating restaurant, clinic, or meeting-room reservation queues.',
            'Testing collision-free sequential booking code generation.',
        ],
        'faqs' => [
            [
                'q' => 'How many reservation entries are kept in the demo board?',
                'a' => 'Up to 100 recent reservation entries are stored atomically.',
            ],
            [
                'q' => 'Can two guests receive the same RSV code?',
                'a' => 'No. Server-side flock(LOCK_EX) guarantees unique sequential codes.',
            ],
            [
                'q' => 'Does this simulator store guest contact details?',
                'a' => 'No. Only temporary display names are processed.',
            ],
        ],
    ],
];
