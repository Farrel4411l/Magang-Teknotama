<?php
declare(strict_types=1);

return [
    'id' => [
        'seo_title'       => 'Simulasi Antrean War KRS Kampus | TeknoTools',
        'seo_description' => 'Simulasi antrean War KRS kampus maks 3 kursi mahasiswa aktif bersamaan dengan timer 30 detik dan promosi otomatis dari WAITING_LIST.',
        'h1'              => 'Simulasi Antrean War KRS (Maks. 3 Kursi Aktif)',
        'subtitle'        => 'Uji antrean War KRS dengan kuota 3 mahasiswa aktif bersamaan, timer 30 detik, dan promosi otomatis.',
        'how_it_works'    => [
            'Masukkan nama mahasiswa dan klik Ikut War KRS.',
            'Tiga mahasiswa pertama langsung masuk memilih KRS (BERHASIL) selama 30 detik; berikutnya masuk WAITING_LIST.',
            'Saat timer 30 detik habis, slot otomatis dilepas dan mahasiswa di WAITING_LIST teratas langsung masuk.',
        ],
        'privacy_note'    => 'Data demo War KRS disimpan sementara di API TeknoTools tanpa NIM atau data akademik asli.',
        'use_cases'       => [
            'Simulasi antrean portal akademik saat pembukaan KRS serentak.',
            'Pengujian promosi waiting list berbasis timeout 30 detik.',
        ],
        'faqs' => [
            [
                'q' => 'Berapa kuota maksimal mahasiswa yang bisa masuk bersamaan?',
                'a' => 'Maksimal 3 mahasiswa dapat berada di dalam sesi aktif bersamaan; mahasiswa ke-4+ masuk WAITING_LIST.',
            ],
            [
                'q' => 'Berapa lama batas waktu sesi aktif di simulator War KRS ini?',
                'a' => 'Setiap sesi aktif berdurasi 30 detik sebelum otomatis timeout dan digantikan oleh antrean berikutnya.',
            ],
            [
                'q' => 'Apakah tool ini menyimpan NIM atau data kampus?',
                'a' => 'Tidak. Simulasi ini hanya memakai nama tampilan sementara.',
            ],
        ],
    ],
    'en' => [
        'seo_title'       => 'Course Registration (War KRS) Queue Simulator | TeknoTools',
        'seo_description' => 'Simulate a university War KRS course registration queue capped at 3 active student seats with a 30-second timer and auto waiting-list.',
        'h1'              => 'Course Registration (War KRS) Queue Simulator',
        'subtitle'        => 'Test a concurrent course registration queue capped at 3 active seats with a 30-second timer.',
        'how_it_works'    => [
            'Enter a student name and click Join War KRS.',
            'The first 3 students enter active registration (BERHASIL) for 30 seconds; others enter WAITING_LIST.',
            'When the 30-second timer expires, the slot is released and the next waiting student is promoted.',
        ],
        'privacy_note'    => 'Demo War KRS entries are stored temporarily on the TeknoTools API with no student IDs.',
        'use_cases'       => [
            'Simulating university portal traffic spikes during course enrollment.',
            'Testing 30-second timeout waiting-list promotion in PHP.',
        ],
        'faqs' => [
            [
                'q' => 'How many students can enter active registration at once?',
                'a' => 'Up to 3 students can hold active seats concurrently; the 4th+ student enters WAITING_LIST.',
            ],
            [
                'q' => 'How long does an active registration seat last?',
                'a' => 'Each active seat lasts 30 seconds before timing out automatically.',
            ],
            [
                'q' => 'Does this simulator store student IDs?',
                'a' => 'No. Only temporary display names are processed.',
            ],
        ],
    ],
];
