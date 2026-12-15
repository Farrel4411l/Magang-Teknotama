<?php
/**
 * Editorial Content & FAQs (ID/EN): Transaction Queue Simulator (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Simulasi Antrean Transaksi Online (FIFO) | TeknoTools',
        'seo_description' => 'Uji sistem antrean transaksi online real-time maks 3 slot aktif bersamaan dengan mekanisme FIFO, penguncian file atomik flock(), dan timer otomatis.',
        'h1'              => 'Simulasi Antrean Transaksi Online (FIFO Maks. 3 Slot)',
        'lead'            => 'Demo langsung sistem Virtual Waiting Room dengan batas maksimal 3 pengguna aktif bersamaan, promosi antrean FIFO otomatis, timer sesi 120 detik, serta deteksi heartbeat tab browser.',
        'how_it_works'    => [
            [
                'title' => 'Masukkan Nama Pemesan di Browser',
                'body'  => 'Setiap tab browser memperoleh identitas sesi unik (sessionStorage). Jika 3 slot transaksi masih tersedia, Anda langsung masuk ke form transaksi.',
            ],
            [
                'title' => 'Uji Batas 3 Slot & Ruang Tunggu FIFO',
                'body'  => 'Buka 4 tab browser berbeda di perangkat yang sama: tab ke-1 s.d. ke-3 mengisi Slot 1–3, sedangkan tab ke-4 otomatis masuk Daftar Antrean posisi #1 dengan progress polling 2 detik.',
            ],
            [
                'title' => 'Selesaikan Transaksi atau Simulasikan Timeout',
                'body'  => 'Saat salah satu slot selesai transaksi, klik Batalkan, atau idle 25 detik, server mempromosikan pengantre terdepan secara otomatis menggunakan penguncian file atomik flock().',
            ],
        ],
        'privacy_note'    => 'Simulasi memakai penguncian atomik PHP flock() pada JSON state sementara dengan HMAC CSRF & rate limiting SQLite3. Data antrean (nama tampilan & tiket demo) otomatis kedaluwarsa dalam 25–120 detik tanpa login akun.',
        'use_cases'       => [
            [
                'title' => 'Pembatasan Konkurensi War Tiket & Flash Sale Tanpa Redis',
                'body'  => 'Menunjukkan bagaimana Shared Hosting PHP 8.3 + flock() mampu menahan lonjakan transaksi serentak (concurrency cap) dan menjaga urutan antrean yang adil.',
            ],
            [
                'title' => 'Pelatihan Arsitektur FIFO & Pencegahan Race Condition',
                'body'  => 'Memudahkan tim engineering dan developer menguji skenario multi-tab, validasi kepemilikan slot aktif di backend, serta pembersihan sesi idle secara visual.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Bagaimana sistem membatasi hanya 3 orang yang bisa transaksi bersamaan?',
                'a' => 'Backend PHP menggunakan exclusive file lock (flock LOCK_EX) sebelum membaca dan memperbarui daftar active. Pengguna ke-4 otomatis dialihkan ke daftar waiting berurutan FIFO hingga slot kosong.',
            ],
            [
                'q' => 'Mengapa pengguna yang menutup tab browser otomatis keluar dari slot?',
                'a' => 'Tab yang aktif mengirim heartbeat setiap 2 detik. Jika dalam 25 detik tidak ada pembaruan heartbeat atau masa transaksi 120 detik berakhir, slot dibersihkan otomatis saat pemanggilan status berikutnya.',
            ],
            [
                'q' => 'Apakah saya bisa menguji 4 pengguna sekaligus dari satu laptop saja?',
                'a' => 'Ya. Setiap tab menyimpan client_id di sessionStorage tab masing-masing, sehingga Anda cukup membuka URL alat ini di 4 tab browser untuk menyimulasikan 4 pengguna berbeda.',
            ],
            [
                'q' => 'Bisakah pengantre di ruang tunggu langsung menembak API complete untuk curi transaksi?',
                'a' => 'Tidak. Backend selalu memverifikasi apakah client_id tercantum di array active serta memvalidasi token keamanan HMAC dan Same-Origin sebelum mencatat penyelesaian transaksi.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Live FIFO Transaction Queue Simulator | TeknoTools',
        'seo_description' => 'Test an interactive real-time transaction queue limiting active sessions to 3 concurrent slots with FIFO promotion, atomic PHP flock() locks, and timers.',
        'h1'              => 'Live FIFO Transaction Queue Simulator (3 Active Slots)',
        'lead'            => 'Interactive Virtual Waiting Room allowing at most 3 concurrent active checkout users, automatic FIFO queue promotion, a 120-second session countdown, and tab heartbeat cleanup.',
        'how_it_works'    => [
            [
                'title' => 'Enter a Participant Name to Join',
                'body'  => 'Each browser tab assigns its own sessionStorage client ID. When fewer than 3 active slots are occupied, you immediately receive an active slot and 2-minute countdown.',
            ],
            [
                'title' => 'Test Concurrency Across 4 Browser Tabs',
                'body'  => 'Open this page in 4 tabs: tabs 1–3 hold active Slots 1–3 while the 4th tab automatically enters the FIFO Waiting Room with real-time 2-second polling.',
            ],
            [
                'title' => 'Complete Checkout or Trigger Automatic Promotion',
                'body'  => 'Completing a transaction, clicking Cancel, closing a tab (25s heartbeat timeout), or letting the 120s timer expire promotes the next waiting user via atomic flock() locking.',
            ],
        ],
        'privacy_note'    => 'Powered by atomic PHP 8.3 flock() file locking with HMAC action tokens and SQLite3 rate limiting. Temporary queue display names automatically expire after 25–120 seconds with no account registration.',
        'use_cases'       => [
            [
                'title' => 'Flash-Sale & Ticket Drop Concurrency Throttling Without Redis',
                'body'  => 'Demonstrates how PHP shared hosting handles concurrent checkout throttling cleanly using exclusive file locks instead of external in-memory daemons.',
            ],
            [
                'title' => 'Interactive Race-Condition & Waiting Room QA Testing',
                'body'  => 'Lets developers inspect multi-tab concurrency, server-side slot ownership enforcement, and idle heartbeat eviction live in one screen.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'How is the 3-slot concurrency limit enforced safely?',
                'a' => 'Every API mutation acquires an exclusive LOCK_EX lock via PHP flock() before checking active slots, preventing race conditions when multiple tabs click Join simultaneously.',
            ],
            [
                'q' => 'What happens if an active user closes their tab without cancelling?',
                'a' => 'Active and waiting tabs send status heartbeats every 2 seconds. After 25 seconds without a heartbeat—or once the 120-second session expires—the slot is freed automatically.',
            ],
            [
                'q' => 'Can I test 4 concurrent users from a single browser?',
                'a' => 'Yes. Because client identifiers live inside per-tab sessionStorage rather than cookies, opening 4 tabs in the same browser simulates 4 independent users.',
            ],
            [
                'q' => 'Can a waiting-room user forge a request to bypass the queue?',
                'a' => 'No. The backend verifies Same-Origin headers, signed HMAC tokens, and confirms the caller holds an active slot before allowing any transaction completion.',
            ],
        ],
    ],
];
