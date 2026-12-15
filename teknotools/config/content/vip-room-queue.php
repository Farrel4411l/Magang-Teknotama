<?php
declare(strict_types=1);

return [
    'id' => [
        'seo_title'       => 'Simulasi Antrean VIP Rooms (5 Ruangan) | TeknoTools',
        'seo_description' => 'Simulasi antrean 5 VIP Rooms berkapasitas 5 peserta per ruangan dengan penguncian PHP flock() dan promosi otomatis dari daftar tunggu.',
        'h1'              => 'Simulasi Antrean VIP Rooms (5 Ruangan, Kapasitas 5)',
        'subtitle'        => 'Pilih salah satu dari 5 ruangan VIP berkapasitas 5 orang dengan antrean tunggu dan promosi otomatis.',
        'how_it_works'    => [
            'Masukkan nama tampilan dan pilih salah satu dari 5 VIP Rooms.',
            'Lima peserta pertama langsung masuk ke dalam room; peserta ke-6+ masuk daftar menunggu.',
            'Saat peserta keluar dari room, antrean menunggu teratas otomatis dipromosikan masuk.',
        ],
        'privacy_note'    => 'Data sesi demo VIP Rooms disimpan sementara di API TeknoTools tanpa login atau data pribadi.',
        'use_cases'       => [
            'Simulasi manajemen kapasitas multi-room untuk event virtual atau lounge VIP.',
            'Pengujian promosi antrean per ruangan secara atomik di PHP.',
        ],
        'faqs' => [
            [
                'q' => 'Berapa jumlah ruangan dan kapasitas tiap VIP Room?',
                'a' => 'Tersedia 5 VIP Rooms dan masing-masing berkapasitas maksimal 5 peserta aktif.',
            ],
            [
                'q' => 'Apa yang terjadi jika ruangan sudah penuh (5/5)?',
                'a' => 'Peserta berikutnya otomatis masuk ke daftar tunggu ruangan tersebut dan dipromosikan saat ada yang keluar.',
            ],
            [
                'q' => 'Apakah tool ini memerlukan akun atau login?',
                'a' => 'Tidak. Simulasi ini berjalan langsung tanpa registrasi.',
            ],
        ],
    ],
    'en' => [
        'seo_title'       => 'VIP Rooms Queue Simulator (5 Rooms) | TeknoTools',
        'seo_description' => 'Simulate a 5-room VIP queue capped at 5 active guests per room with atomic PHP flock() locks and automatic waiting-list promotion.',
        'h1'              => 'VIP Rooms Queue Simulator (5 Rooms, Cap 5)',
        'subtitle'        => 'Join any of the 5 VIP rooms capped at 5 active guests each with automatic waiting-list promotion.',
        'how_it_works'    => [
            'Enter a display name and choose one of the 5 VIP Rooms.',
            'The first 5 guests enter the room immediately; the 6th+ guest joins the room waiting list.',
            'When a guest leaves, the next waiting guest is promoted automatically.',
        ],
        'privacy_note'    => 'Demo VIP Rooms session data is stored temporarily on the TeknoTools API with no login.',
        'use_cases'       => [
            'Simulating multi-room capacity control for virtual events or VIP lounges.',
            'Testing per-room atomic queue promotion in PHP.',
        ],
        'faqs' => [
            [
                'q' => 'How many rooms and seats are available?',
                'a' => 'There are 5 VIP Rooms, each capped at 5 active guests.',
            ],
            [
                'q' => 'What happens when a room is full (5/5)?',
                'a' => 'Additional guests enter that room waiting list and are promoted automatically when a seat opens.',
            ],
            [
                'q' => 'Does this simulator require an account?',
                'a' => 'No. It runs without registration.',
            ],
        ],
    ],
];
