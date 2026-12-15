<?php
/**
 * Editorial Content & FAQs (ID/EN): Co-Working Desk Booking Queue (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Simulasi Antrean Booking Meja Co-Working | TeknoTools',
        'seo_description' => 'Simulasi reservasi 10 meja fokus co-working dengan batas maksimal 3 pemesan aktif bersamaan, timer giliran 30 detik, antrean FIFO, dan lock flock() PHP.',
        'h1'              => 'Simulasi Antrean Booking Meja Fokus Co-Working',
        'lead'            => 'Uji skenario rebutan 10 meja fokus kampus/kantor dengan pembatasan maksimal 3 pengguna aktif yang boleh memilih meja secara bersamaan dan rotasi antrean FIFO real-time.',
        'how_it_works'    => [
            [
                'title' => 'Dapat ID Tab & Masuk Slot Memilih Meja',
                'body'  => 'Setiap tab browser otomatis memperoleh identitas sesi unik (dapat diubah namanya). Jika slot aktif < 3, Anda langsung diberi jendela 30 detik untuk memilih salah satu dari 10 Meja Fokus.',
            ],
            [
                'title' => 'Uji Tab Ke-4 & Antrean Ruang Tunggu Otomatis',
                'body'  => 'Saat 3 tab sudah berada di slot aktif, tab ke-4 otomatis ditempatkan di daftar antrean FIFO dengan pembaruan status tiap 1,5 detik hingga ada slot kosong.',
            ],
            [
                'title' => 'Booking Meja Mengunci Kursi & Melepas Slot',
                'body'  => 'Begitu pengguna aktif menekan tombol Booking pada Meja Fokus #1–#10, meja terkunci oleh namanya dan slot memilih meja langsung diberikan ke pengantre posisi #1.',
            ],
        ],
        'privacy_note'    => 'State 10 meja dan daftar antrean sementara diproses lewat PHP 8.3 micro-API dengan lock atomik flock() serta proteksi HMAC & rate limit SQLite3. Data sesi idle otomatis bersih dalam 12–30 detik.',
        'use_cases'       => [
            [
                'title' => 'Demonstrasi Anti Double-Booking Kursi / Ruangan Serentak',
                'body'  => 'Menunjukkan mekanisme backend flock(LOCK_EX) agar dua mahasiswa atau tim tidak pernah tercatat mem-booking meja fokus yang sama ketika mengklik secara bersamaan.',
            ],
            [
                'title' => 'Pengujian Time-Boxing Pemilihan Meja (30 Detik)',
                'body'  => 'Menguji perilaku sistem ketika pemegang slot aktif menunda terlalu lama (>30 detik) atau menutup tab (>12 detik): giliran segera berpindah ke antrean berikutnya.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Apa perbedaan simulator ini dengan antrean transaksi umum?',
                'a' => 'Alat ini menyimulasikan reservasi resource spesifik (10 Meja Fokus terpisah) di mana pengguna aktif hanya punya 30 detik untuk mengklaim meja, lalu otomatis keluar dari slot pemilih agar peserta berikut segera masuk.',
            ],
            [
                'q' => 'Bagaimana mencegah dua orang mengklaim Meja Fokus yang sama persis bersamaan?',
                'a' => 'Backend membuka file state dengan penguncian eksklusif (flock LOCK_EX) sehingga pengecekan status booked_by === null dan penulisan pemesan diproses secara atomik satu per satu.',
            ],
            [
                'q' => 'Berapa lama batas waktu memilih meja di slot aktif?',
                'a' => 'Pemegang slot aktif memiliki waktu 30 detik per giliran dan harus menjaga tab tetap terbuka agar heartbeat setiap 1,5 detik tidak melewati batas 12 detik.',
            ],
            [
                'q' => 'Mengapa tombol Booking tidak aktif ketika saya berada di status menunggu?',
                'a' => 'Selain dinonaktifkan di antarmuka, backend PHP juga menolak permintaan POST booking (HTTP 409) apabila user_id Anda belum tercatat dalam 3 slot pengguna aktif.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Co-Working Desk Booking Queue Simulator | TeknoTools',
        'seo_description' => 'Interactive 10-desk co-working booking simulation capped at 3 concurrent active selectors with 30s turn timers, FIFO queue promotion, and PHP flock() locking.',
        'h1'              => 'Co-Working Desk Booking Queue Simulator',
        'lead'            => 'Simulate real-time seat reservations across 10 focus desks with at most 3 concurrent active selectors, 30-second turn expiry, and automatic FIFO waiting-room promotion.',
        'how_it_works'    => [
            [
                'title' => 'Receive Tab Session & Enter Active Selector Slot',
                'body'  => 'Each browser tab gets an isolated sessionStorage ID (name customizable). While fewer than 3 selectors are active, your tab unlocks desk buttons for 30 seconds.',
            ],
            [
                'title' => 'Test Overflow with 4+ Simultaneous Browser Tabs',
                'body'  => 'When all 3 active selector slots are full, a 4th tab automatically enters the FIFO waiting queue and polls every 1.5 seconds until someone books or times out.',
            ],
            [
                'title' => 'Book a Focus Desk & Auto-Advance Next User',
                'body'  => 'Clicking Book claims that specific desk atomically under LOCK_EX, frees your selector slot immediately, and promotes the front-of-line waiting user.',
            ],
        ],
        'privacy_note'    => 'Temporary desk states and participant display names run through an HMAC-protected PHP 8.3 micro-API with flock() synchronization and automatic 12–30s idle session eviction.',
        'use_cases'       => [
            [
                'title' => 'Preventing Double-Booking Race Conditions Across Shared Desks',
                'body'  => 'Verifies how exclusive file locks serialize concurrent booking requests so only one participant can claim any focus desk.',
            ],
            [
                'title' => 'Time-Boxed Seat Selection & Stale Heartbeat Recovery',
                'body'  => 'Demonstrates how 30-second selection timeouts and 12-second heartbeat checks reclaim abandoned slots without manual operator cleanup.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'How is this different from a generic checkout queue?',
                'a' => 'This tool manages contention over 10 shared physical desks while limiting active desk selectors to 3 concurrent tabs with a 30-second time-boxed turn.',
            ],
            [
                'q' => 'How does the backend stop double-booking on the same desk?',
                'a' => 'The PHP API acquires an exclusive flock(LOCK_EX) handle before checking booked_by === null and recording the desk owner.',
            ],
            [
                'q' => 'What happens if an active user closes their tab before booking?',
                'a' => 'If no heartbeat arrives for 12 seconds—or the 30-second turn expires—the selector slot is evicted and given to the first waiting participant.',
            ],
            [
                'q' => 'Can a waiting tab force a booking API request early?',
                'a' => 'No. The server enforces Same-Origin, HMAC action tokens, and active-slot membership (returning HTTP 409 if still in the queue).',
            ],
        ],
    ],
];
