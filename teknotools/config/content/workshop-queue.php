<?php
declare(strict_types=1);

return [
    'id' => [
        'seo_title'       => 'Simulasi Antrean Bengkel Express & Reguler | TeknoTools',
        'seo_description' => 'Simulasi antrean servis bengkel dengan pemisahan Jalur Express (EX) dan Reguler (RG) serta penguncian 1 bay servis aktif secara atomik.',
        'h1'              => 'Simulasi Antrean Servis Bengkel (Express & Reguler)',
        'subtitle'        => 'Kelola antrean pelanggan bengkel dengan pemisahan otomatis Jalur Express (EX) dan Jalur Reguler (RG).',
        'how_it_works'    => [
            'Masukkan nama pelanggan dan pilih jenis servis (Ganti Oli, Servis Ringan, Tune Up, atau Servis Berat).',
            'Ganti Oli & Servis Ringan otomatis masuk Jalur Express (EX); servis lainnya masuk Jalur Reguler (RG).',
            'Hanya 1 kendaraan yang dapat berstatus Diproses pada satu waktu; selesaikan sebelum memanggil berikutnya.',
        ],
        'privacy_note'    => 'Data demo antrean bengkel disimpan sementara di API TeknoTools tanpa data pelat nomor atau kontak pribadi.',
        'use_cases'       => [
            'Simulasi pemisahan jalur servis cepat dan reguler di bengkel motor/mobil.',
            'Pengujian validasi slot tunggal aktif (409 Conflict) pada server PHP.',
        ],
        'faqs' => [
            [
                'q' => 'Apa perbedaan Jalur Express (EX) dan Jalur Reguler (RG)?',
                'a' => 'Ganti Oli dan Servis Ringan otomatis mendapat kode EX (Jalur Express), sedangkan Tune Up dan Servis Berat mendapat kode RG (Jalur Reguler).',
            ],
            [
                'q' => 'Mengapa tidak bisa memanggil 2 antrean sekaligus?',
                'a' => 'Sistem membatasi maksimal 1 kendaraan berstatus Diproses bersamaan agar alur pengerjaan di bay servis tetap tertib.',
            ],
            [
                'q' => 'Apakah tool ini menyimpan data pribadi pelanggan?',
                'a' => 'Tidak. Simulasi ini hanya memakai nama tampilan sementara.',
            ],
        ],
    ],
    'en' => [
        'seo_title'       => 'Workshop Service Queue (Express & Regular) | TeknoTools',
        'seo_description' => 'Simulate an automotive workshop service queue with automatic Express (EX) and Regular (RG) lane routing plus single-bay server locking.',
        'h1'              => 'Workshop Service Queue (Express & Regular)',
        'subtitle'        => 'Manage vehicle service queues with automatic Express (EX) and Regular (RG) lane routing.',
        'how_it_works'    => [
            'Enter a customer name and choose a service type (Oil Change, Light Service, Tune Up, or Heavy Service).',
            'Oil Change and Light Service route to Express (EX); others route to Regular (RG).',
            'Only 1 vehicle can be In Progress at a time; mark it Done before calling the next ticket.',
        ],
        'privacy_note'    => 'Demo workshop queue entries are stored temporarily on the TeknoTools API with no personal contact data.',
        'use_cases'       => [
            'Simulating fast-lane vs regular-lane routing in automotive workshops.',
            'Testing single-active-slot concurrency guards (HTTP 409) in PHP.',
        ],
        'faqs' => [
            [
                'q' => 'How are Express (EX) and Regular (RG) tickets assigned?',
                'a' => 'Oil Change and Light Service automatically receive EX tickets, while Tune Up and Heavy Service receive RG tickets.',
            ],
            [
                'q' => 'Why can only one ticket be In Progress at a time?',
                'a' => 'The server enforces a single active service bay lock so the next ticket cannot be called until the current one finishes.',
            ],
            [
                'q' => 'Does this simulator store personal customer data?',
                'a' => 'No. Only temporary display names are used for demonstration.',
            ],
        ],
    ],
];
