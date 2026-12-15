<?php
declare(strict_types=1);

return [
    'id' => [
        'seo_title'       => 'Antrean Tiket Prioritas & Umum (Maks. 3) | TeknoTools',
        'seo_description' => 'Simulasi sistem antrean tiket Umum (U) dan Prioritas (P) maks 3 antrean menunggu dengan pemanggilan loket dan reset.',
        'h1'              => 'Simulasi Antrean Tiket Umum & Prioritas',
        'subtitle'        => 'Ambil tiket antrean Umum (U) atau Prioritas (P) dengan batas 3 antrean menunggu dan panel pemanggilan petugas loket.',
        'how_it_works'    => [
            'Pilih kategori layanan Umum (U) atau Prioritas (P) untuk mendapatkan kode tiket unik (mis. U001-ABC).',
            'Daftar tunggu aktif dibatasi maksimal 3 orang bersamaan; jika penuh, tunggu petugas memanggil antrean.',
            'Petugas loket memanggil hingga 3 antrean menunggu (Prioritas didahulukan) untuk membuka slot baru.',
        ],
        'privacy_note'    => 'Data demo antrean tiket disimpan sementara di API TeknoTools tanpa data pribadi pengunjung.',
        'use_cases'       => [
            'Simulasi loket layanan publik dengan jalur prioritas dan pembatasan daftar tunggu.',
            'Pengujian urutan pemanggilan Prioritas vs Umum secara atomik di PHP.',
        ],
        'faqs' => [
            [
                'q' => 'Berapa batas maksimal antrean menunggu aktif?',
                'a' => 'Maksimal 3 orang dalam daftar tunggu aktif secara bersamaan sebelum loket memanggil dan membuka slot.',
            ],
            [
                'q' => 'Apa perbedaan tiket Umum (U) dan Prioritas (P)?',
                'a' => 'Saat petugas memanggil antrean berikutnya, tiket berkode P (Prioritas) selalu didahulukan dibanding kode U (Umum).',
            ],
            [
                'q' => 'Apakah tool ini menyimpan identitas pribadi?',
                'a' => 'Tidak. Sistem hanya menerbitkan kode tiket acak tanpa nama atau kontak pribadi.',
            ],
        ],
    ],
    'en' => [
        'seo_title'       => 'Priority & General Ticket Queue (Max 3) | TeknoTools',
        'seo_description' => 'Simulate a General (U) and Priority (P) ticket queue capped at 3 waiting entries with atomic counter calling, priority sorting, and reset.',
        'h1'              => 'Priority & General Ticket Queue Simulator',
        'subtitle'        => 'Issue General (U) or Priority (P) queue tickets capped at 3 waiting entries with a counter calling panel.',
        'how_it_works'    => [
            'Choose General (U) or Priority (P) to receive a unique ticket code (e.g. U001-ABC).',
            'The active waiting queue is capped at 3 entries; wait for the counter to call before taking new tickets.',
            'Counter staff call up to 3 waiting tickets (Priority first) to free slots for new visitors.',
        ],
        'privacy_note'    => 'Demo ticket queue entries are stored temporarily on the TeknoTools API with no personal data.',
        'use_cases'       => [
            'Simulating service counters with priority lanes and waiting-list caps.',
            'Testing Priority vs General queue ordering atomically in PHP.',
        ],
        'faqs' => [
            [
                'q' => 'How many tickets can wait in the queue at once?',
                'a' => 'Up to 3 tickets can wait concurrently until the counter calls and opens new slots.',
            ],
            [
                'q' => 'What is the difference between General (U) and Priority (P)?',
                'a' => 'When the counter calls the next batch, Priority (P) tickets are always served before General (U) tickets.',
            ],
            [
                'q' => 'Does this simulator collect personal details?',
                'a' => 'No. It only generates random ticket codes without personal names or contacts.',
            ],
        ],
    ],
];
