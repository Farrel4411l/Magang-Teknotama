<?php
declare(strict_types=1);

return [
    'id' => [
        'seo_title'       => 'Simulasi Antrean Kafe & Timer Slot | TeknoTools',
        'seo_description' => 'Simulasi antrean pemesanan kafe real-time maks 3 slot aktif berdurasi 60 detik dengan promosi otomatis dari daftar tunggu dan timer server.',
        'h1'              => 'Simulasi Antrean Pemesanan Kafe (Timer 60 Detik)',
        'subtitle'        => 'Uji antrean pemesanan kafe real-time dengan 3 slot konfirmasi aktif berdurasi 60 detik dan promosi otomatis.',
        'how_it_works'    => [
            'Isi nama pemesan, pilih menu favorit, dan tentukan jumlah orang (1–12).',
            'Tiga pemesan pertama langsung berstatus CONFIRMED dengan timer 60 detik; pemesan berikutnya masuk WAITING.',
            'Saat timer 60 detik habis, slot otomatis berstatus EXPIRED dan antrean WAITING teratas dipromosikan.',
        ],
        'privacy_note'    => 'Data demo antrean kafe disimpan sementara di API TeknoTools tanpa login atau penyimpanan data pribadi permanen.',
        'use_cases'       => [
            'Simulasi antrean kasir kafe atau kedai kopi saat jam sibuk.',
            'Demonstrasi promosi otomatis daftar tunggu berbasis timer server.',
        ],
        'faqs' => [
            [
                'q' => 'Berapa lama durasi satu slot aktif di antrean kafe ini?',
                'a' => 'Setiap slot berstatus CONFIRMED berlaku selama 60 detik sebelum otomatis kedaluwarsa dan membuka slot untuk antrean berikutnya.',
            ],
            [
                'q' => 'Berapa maksimal pemesan yang bisa berstatus CONFIRMED bersamaan?',
                'a' => 'Maksimal 3 pemesan dapat berstatus CONFIRMED secara bersamaan; pemesan ke-4 dan seterusnya masuk ke daftar WAITING.',
            ],
            [
                'q' => 'Apakah antrean ini menyimpan data akun pelanggan?',
                'a' => 'Tidak. Simulasi ini hanya memakai nama tampilan sementara tanpa registrasi atau penyimpanan data pribadi.',
            ],
        ],
    ],
    'en' => [
        'seo_title'       => 'Cafe Order Queue & 60s Slot Simulator | TeknoTools',
        'seo_description' => 'Simulate a real-time cafe order queue capped at 3 active 60-second confirmed slots with automatic server waiting-list promotion.',
        'h1'              => 'Cafe Order Queue Simulator (60s Slot Timer)',
        'subtitle'        => 'Test a real-time cafe order queue with 3 active 60-second confirmed slots and automatic promotion.',
        'how_it_works'    => [
            'Enter a customer name, choose a menu item, and set the party size (1–12).',
            'The first 3 orders receive CONFIRMED status with a 60-second timer; additional orders enter WAITING.',
            'Once a 60-second timer expires, the slot becomes EXPIRED and the next WAITING order is promoted.',
        ],
        'privacy_note'    => 'Demo cafe queue entries are stored temporarily on the TeknoTools API with no login or permanent personal data.',
        'use_cases'       => [
            'Simulating cafe or coffee shop order queues during peak hours.',
            'Demonstrating server-driven waiting-list promotion with slot timers.',
        ],
        'faqs' => [
            [
                'q' => 'How long does an active CONFIRMED slot last?',
                'a' => 'Each CONFIRMED slot lasts 60 seconds before expiring automatically and freeing space for the next waiting order.',
            ],
            [
                'q' => 'How many orders can be CONFIRMED at the same time?',
                'a' => 'Up to 3 orders can hold CONFIRMED status concurrently; the 4th order and beyond enter WAITING.',
            ],
            [
                'q' => 'Does this simulator store customer account data?',
                'a' => 'No. It only processes temporary display names for queue demonstration without registration.',
            ],
        ],
    ],
];
