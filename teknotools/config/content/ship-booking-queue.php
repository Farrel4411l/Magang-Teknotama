<?php
/**
 * Editorial Content & FAQs (ID/EN): Ship Booking Queue & Admin Approval (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Simulasi Antrean Booking Kapal & Approval Admin | TeknoTools',
        'seo_description' => 'Simulasi pemesanan tiket kapal maks 2 loket aktif bersamaan dengan privasi nomor antrean pengunjung, lock flock() PHP 8.3, dan Panel Admin Approve/Tolak.',
        'h1'              => 'Simulasi Antrean Booking Kapal & Approval Admin',
        'lead'            => 'Demo pemesanan tiket & charter kapal laut dengan maksimal 2 loket aktif bersamaan, redaksi privasi antrean di sisi pemesan, serta Panel Admin ber-PIN untuk Approve atau Tolak pesanan.',
        'how_it_works'    => [
            [
                'title' => 'Pilih Kapal & Kirim Pemesanan di Tab Pengunjung',
                'body'  => 'Pemesan ke-1 dan ke-2 langsung masuk Loket 1 & 2 menunggu persetujuan Admin. Pemesan ke-3 masuk Layar Tunggu FIFO tanpa melihat posisi antrean orang lain.',
            ],
            [
                'title' => 'Buka Tab Panel Admin (PIN Demo: 102938)',
                'body'  => 'Admin dapat melihat lengkap Loket 1, Loket 2, daftar tunggu berurutan (#1, #2), dan kode KPL-001+, lalu menekan Approve atau Tolak.',
            ],
            [
                'title' => 'Promosi FIFO Otomatis Saat Admin Memproses Loket',
                'body'  => 'Begitu Admin menekan Approve/Tolak pada satu loket, pemesan terdepan dari Layar Tunggu otomatis naik mengisi loket yang baru kosong.',
            ],
        ],
        'privacy_note'    => 'Endpoint pengunjung menyembunyikan nomor urut & identitas pemesan lain. Data pesanan demo diproses via PHP 8.3 flock() dengan HMAC token & SQLite3 rate limit tanpa menyimpan akun pribadi.',
        'use_cases'       => [
            [
                'title' => 'Loket Verifikasi Pembayaran Manual (Maks. 2 Aktif)',
                'body'  => 'Mengilustrasikan antrean di mana slot tetap terkunci sampai petugas Admin melakukan verifikasi transfer sebelum meneruskan ke pemesan berikutnya.',
            ],
            [
                'title' => 'Redaksi Privasi Data Antar-Pengunjung',
                'body'  => 'Menjaga agar pengunjung tidak dapat mengintip jumlah maupun nama pemesan lain pada payload API publik maupun antarmuka browser.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Mengapa pemesan tidak melihat nomor urut antreannya sendiri?',
                'a' => 'Sistem menerapkan redaksi privasi pada endpoint publik agar nomor tiket internal (KPL-001+) dan posisi antrean hanya tampil di Panel Admin.',
            ],
            [
                'q' => 'Apakah slot loket otomatis kosong setelah beberapa detik?',
                'a' => 'Tidak. Dalam skenario verifikasi kapal ini, loket tetap ditahan (SHIP_MAX_SLOTS = 2) sampai Admin menekan Approve/Tolak atau pemesan membatalkan.',
            ],
            [
                'q' => 'Berapa PIN default untuk mencoba Panel Admin?',
                'a' => 'Gunakan PIN demo 102938 pada tab Panel Admin untuk melihat daftar tunggu lengkap serta menyetujui atau menolak pesanan.',
            ],
            [
                'q' => 'Bagaimana keamanan tombol Approve agar tidak ditembak sembarangan?',
                'a' => 'Aksi Admin dilindungi verifikasi PIN server-side, token HMAC stateless, Same-Origin check, dan rate limiting login.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Ship Booking Queue & Admin Approval Simulator | TeknoTools',
        'seo_description' => 'Simulate ship ticket booking capped at 2 active counters with visitor queue privacy redaction, atomic PHP flock() locking, and a PIN-protected Admin Panel.',
        'h1'              => 'Ship Booking Queue & Admin Approval Simulator',
        'lead'            => 'Interactive maritime ticket & charter queue capped at 2 concurrent active counters, featuring visitor queue privacy redaction and a PIN-protected Admin Approval console.',
        'how_it_works'    => [
            [
                'title' => 'Select Vessel & Submit Order in Visitor Tab',
                'body'  => 'Buyers 1 and 2 enter Active Counters 1 & 2 awaiting Admin approval. Buyer 3 enters the FIFO Waiting Room without seeing queue numbers.',
            ],
            [
                'title' => 'Switch to Admin Panel (Demo PIN: 102938)',
                'body'  => 'Admins see full Active Counter details, ordered Waiting Room positions (#1, #2), and KPL-001+ codes, and can click Approve or Reject.',
            ],
            [
                'title' => 'Automatic FIFO Promotion Upon Decision',
                'body'  => 'Once an Admin approves or rejects an active counter, the front-of-line waiting buyer automatically advances into the freed counter.',
            ],
        ],
        'privacy_note'    => 'Public visitor endpoints redact queue positions and other buyers. Demo bookings use atomic PHP 8.3 flock() locks, HMAC tokens, and SQLite3 rate limits with zero account storage.',
        'use_cases'       => [
            [
                'title' => 'Manual Payment Verification Counters (2 Active Max)',
                'body'  => 'Models reservation workflows where active counters stay held until an operator verifies payment and issues approval.',
            ],
            [
                'title' => 'Privacy-Redacted Public Queue APIs',
                'body'  => 'Demonstrates stripping sequential ticket numbers and peer order details from unauthenticated public polling responses.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Why are queue position numbers hidden from visitors?',
                'a' => 'The public visitor API intentionally redacts sequential KPL-001+ codes and peer queue positions so only authenticated Admins can inspect full queue order.',
            ],
            [
                'q' => 'Do active counters auto-expire on a timer?',
                'a' => 'No. Counters remain held until an Admin clicks Approve or Reject, or the buyer cancels their own pending booking.',
            ],
            [
                'q' => 'What is the demo PIN for the Admin Panel?',
                'a' => 'Enter PIN 102938 in the Admin Panel tab to unlock Active Counters, Waiting Room positions, and Approve/Reject actions.',
            ],
            [
                'q' => 'How is the Admin Panel protected on shared hosting?',
                'a' => 'Admin actions use stateless HMAC-signed tokens (immune to cPanel /tmp session cleanup), Same-Origin checks, and login rate limiting.',
            ],
        ],
    ],
];
