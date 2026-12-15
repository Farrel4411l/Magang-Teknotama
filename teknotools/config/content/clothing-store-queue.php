<?php
declare(strict_types=1);

return [
    'id' => [
        'seo_title'       => 'Simulasi Gatekeeper Antrean Toko Baju | TeknoTools',
        'seo_description' => 'Simulasi gatekeeper antrean toko baju online maks 2 pengunjung aktif bersamaan dengan timeout idle 120 detik dan promosi ruang tunggu.',
        'h1'              => 'Simulasi Gatekeeper Antrean Toko Baju (Maks. 2 Aktif)',
        'subtitle'        => 'Batasi trafik masuk katalog toko hingga 2 pengunjung aktif bersamaan dengan promosi otomatis dari ruang tunggu.',
        'how_it_works'    => [
            'Masukkan nama pengunjung dan klik Masuk Toko untuk meminta slot akses.',
            'Dua pengunjung pertama langsung masuk ke dalam toko; pengunjung ke-3+ menunggu di ruang tunggu.',
            'Saat pengunjung keluar atau idle lebih dari 120 detik, antrean berikutnya otomatis masuk.',
        ],
        'privacy_note'    => 'Data sesi demo disimpan sementara di API TeknoTools tanpa login atau penyimpanan data pribadi.',
        'use_cases'       => [
            'Simulasi gatekeeper flash sale atau rilis koleksi terbatas toko pakaian.',
            'Pengujian batas kapasitas pengunjung aktif dengan heartbeat timeout.',
        ],
        'faqs' => [
            [
                'q' => 'Berapa batas maksimal pengunjung aktif di dalam toko?',
                'a' => 'Maksimal 2 pengunjung dapat berada di dalam toko secara bersamaan; sisanya otomatis masuk ruang tunggu.',
            ],
            [
                'q' => 'Bagaimana jika pengunjung lupa menekan tombol keluar?',
                'a' => 'Sistem memiliki timeout idle 120 detik yang otomatis membebaskan slot agar antrean berikutnya bisa masuk.',
            ],
            [
                'q' => 'Apakah tool ini memerlukan akun atau database eksternal?',
                'a' => 'Tidak. Semua proses berjalan menggunakan API TeknoTools tanpa login.',
            ],
        ],
    ],
    'en' => [
        'seo_title'       => 'Clothing Store Gatekeeper Queue Simulator | TeknoTools',
        'seo_description' => 'Simulate an online store traffic gatekeeper capped at 2 active shoppers with 120-second idle timeout and waiting-room auto-promotion.',
        'h1'              => 'Clothing Store Gatekeeper Queue (Max 2 Active)',
        'subtitle'        => 'Cap concurrent store access at 2 active shoppers with automatic waiting-room promotion.',
        'how_it_works'    => [
            'Enter a visitor name and click Enter Store to request an access slot.',
            'The first 2 shoppers enter the store immediately; the 3rd+ shopper waits in the waiting room.',
            'When a shopper leaves or stays idle for over 120 seconds, the next waiting visitor enters automatically.',
        ],
        'privacy_note'    => 'Demo session data is stored temporarily on the TeknoTools API with no login or personal data.',
        'use_cases'       => [
            'Simulating flash-sale or limited-drop gatekeepers for online apparel stores.',
            'Testing concurrent shopper caps with heartbeat-based idle timeouts.',
        ],
        'faqs' => [
            [
                'q' => 'How many active shoppers are allowed inside the store at once?',
                'a' => 'Up to 2 shoppers can access the store concurrently; additional visitors are placed in the waiting room.',
            ],
            [
                'q' => 'What happens if a shopper closes the tab without leaving?',
                'a' => 'A 120-second idle timeout automatically releases the slot so the next waiting visitor can enter.',
            ],
            [
                'q' => 'Does this simulator require user registration?',
                'a' => 'No. It runs without any login or external account.',
            ],
        ],
    ],
];
