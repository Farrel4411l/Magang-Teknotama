<?php
declare(strict_types=1);

return [
    'id' => [
        'seo_title'       => 'Ruang Tunggu Virtual Flash Sale (Maks. 2) | TeknoTools',
        'seo_description' => 'Simulasi ruang tunggu virtual flash sale maks 2 slot aktif bersamaan dengan heartbeat 5 detik, timeout 30 detik, dan promosi antrean otomatis.',
        'h1'              => 'Simulasi Ruang Tunggu Virtual Flash Sale',
        'subtitle'        => 'Batasi trafik masuk ke halaman promo hingga 2 pengguna aktif bersamaan dengan ruang tunggu otomatis.',
        'how_it_works'    => [
            'Saat halaman dibuka, sesi pengunjung otomatis terdaftar ke slot aktif atau ruang tunggu virtual.',
            'Dua pengunjung pertama mendapat akses aktif; pengunjung ke-3+ menunggu dengan nomor urut #1, #2, dst.',
            'Jika pengunjung selesai atau idle lebih dari 30 detik, slot dilepas otomatis untuk antrean berikutnya.',
        ],
        'privacy_note'    => 'Data sesi demo ruang tunggu disimpan sementara di API TeknoTools tanpa login atau data pribadi.',
        'use_cases'       => [
            'Simulasi virtual waiting room untuk event flash sale e-commerce.',
            'Pengujian heartbeat 5 detik dan timeout 30 detik pada server PHP.',
        ],
        'faqs' => [
            [
                'q' => 'Berapa batas pengunjung aktif di halaman utama flash sale?',
                'a' => 'Maksimal 2 pengunjung aktif bersamaan; pengunjung berikutnya otomatis diarahkan ke ruang tunggu virtual.',
            ],
            [
                'q' => 'Berapa lama timeout jika tab pengunjung dibiarkan idle?',
                'a' => 'Sesi yang tidak aktif selama lebih dari 30 detik otomatis dikeluarkan agar slot tersedia untuk antrean berikutnya.',
            ],
            [
                'q' => 'Seberapa sering ruang tunggu mengecek giliran masuk?',
                'a' => 'Halaman mengecek status dan memperbarui heartbeat secara otomatis setiap 5 detik.',
            ],
        ],
    ],
    'en' => [
        'seo_title'       => 'Flash Sale Virtual Waiting Room (Max 2) | TeknoTools',
        'seo_description' => 'Simulate a flash sale virtual waiting room capped at 2 active users with 5-second heartbeat polling, a 30s idle timeout, and auto-promotion.',
        'h1'              => 'Flash Sale Virtual Waiting Room Simulator',
        'subtitle'        => 'Protect promo traffic by capping active users at 2 slots with an automatic virtual waiting room.',
        'how_it_works'    => [
            'Opening the tool automatically registers your session into an active slot or the waiting room.',
            'The first 2 visitors gain active access; the 3rd+ visitor waits with queue number #1, #2, etc.',
            'When a visitor finishes or stays idle over 30 seconds, the slot is released for the next user.',
        ],
        'privacy_note'    => 'Demo waiting room session data is stored temporarily on the TeknoTools API with no login.',
        'use_cases'       => [
            'Simulating virtual waiting rooms for high-traffic e-commerce flash sales.',
            'Testing 5-second heartbeat polling and 30-second idle timeouts in PHP.',
        ],
        'faqs' => [
            [
                'q' => 'How many active users are allowed on the flash sale page?',
                'a' => 'Up to 2 users can be active concurrently; additional visitors wait in the virtual waiting room.',
            ],
            [
                'q' => 'What happens if a visitor closes the tab or stays idle?',
                'a' => 'Sessions inactive for over 30 seconds are automatically removed to free the slot.',
            ],
            [
                'q' => 'How often does the waiting room check for open slots?',
                'a' => 'The client polls status and sends a heartbeat automatically every 5 seconds.',
            ],
        ],
    ],
];
