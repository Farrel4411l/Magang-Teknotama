<?php
/**
 * Editorial Content & FAQs (ID/EN): Group Ticket Queue Validator (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Antrean Pendaftaran Kelompok (Maks. 3 Orang) | TeknoTools',
        'seo_description' => 'Sistem antrean pendaftaran kelompok & beasiswa dengan validasi server maks 3 orang per transaksi, penomoran tiket GRP-001 otomatis, & file lock flock() PHP 8.3.',
        'h1'              => 'Antrean Pendaftaran Kelompok (Maks. 3 Orang/Transaksi)',
        'lead'            => 'Demo validasi antrean kelompok & event dengan penomoran tiket otomatis berurutan serta pembatasan otoritatif maksimal 3 peserta per satu kali transaksi via flock() PHP 8.3.',
        'how_it_works'    => [
            [
                'title' => 'Isi Nama Pendaftar Utama & Jumlah Peserta',
                'body'  => 'Masukkan nama perwakilan kelompok serta jumlah peserta (1 sampai 3 orang) untuk menguji aturan batasan per transaksi.',
            ],
            [
                'title' => 'Uji Penolakan Otoritatif di Sisi Server',
                'body'  => 'Coba masukkan angka di atas 3 orang atau 0: selain divalidasi di browser, endpoint PHP 8.3 menolak permintaan tidak sah dengan status HTTP 422.',
            ],
            [
                'title' => 'Pantau Kode Tiket Berurut & Rekap Peserta',
                'body'  => 'Setiap pendaftaran sah memperoleh kode berurut GRP-001, GRP-002, dst. secara atomik bebas bentrok serta memperbarui ringkasan total transaksi dan total peserta.',
            ],
        ],
        'privacy_note'    => 'Penerbitan kode antrean berjalan lewat PHP 8.3 micro-API berproteksi Same-Origin, HMAC action token, dan flock(LOCK_EX) dengan penyimpanan sementara maks 100 entri tanpa memerlukan login pengguna.',
        'use_cases'       => [
            [
                'title' => 'Registrasi Acara, Beasiswa, & Loket Kelompok Terbatas',
                'body'  => 'Menjaga kuota per transaksi agar satu pendaftar tidak memborong tiket rombongan melebihi batas kebijakan penyelenggara (maks. 3 orang).',
            ],
            [
                'title' => 'Validasi Kode Tiket Berurut Tanpa Tabrakan (Zero Collision)',
                'body'  => 'Memastikan penomoran GRP-001 -> GRP-002 selalu unik berurutan meski beberapa pengguna menekan tombol daftar secara serentak.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Mengapa jumlah orang dibatasi hanya 1 sampai 3 per transaksi?',
                'a' => 'Ini adalah aturan domain sistem agar setiap rombongan adil (maksimal 3 orang per pengajuan) dan tidak ada satu transaksi yang langsung menghabiskan kapasitas antrean.',
            ],
            [
                'q' => 'Bagaimana jaminan aturan maks 3 orang tidak bisa diakali lewat DevTools?',
                'a' => 'Validasi di browser hanyalah kemudahan UX; validasi otoritatif berjalan di backend PHP 8.3 (/teknotools/api/group-queue.php) yang memeriksa rentang integer 1..3 dan HMAC token.',
            ],
            [
                'q' => 'Apakah penomoran tiket GRP-001 butuh database MySQL?',
                'a' => 'Tidak. Nomor urut disimpan dan dinaikkan secara atomik dalam file JSON menggunakan penguncian eksklusif flock(LOCK_EX) sehingga sangat ringan di shared hosting.',
            ],
            [
                'q' => 'Berapa banyak riwayat antrean yang disimpan pada mode demo ini?',
                'a' => 'Demi menjaga kinerja, daftar demo dibatasi maksimal 100 entri terakhir dan dapat direset kapan saja melalui tombol Reset Antrean.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Group Registration Queue Validator (Max 3/Tx) | TeknoTools',
        'seo_description' => 'Enforce a 3-person cap per group registration with sequential GRP-001 ticket numbering and atomic PHP flock() locking. Free interactive online demo.',
        'h1'              => 'Group Registration Queue (Max 3 People per Transaction)',
        'lead'            => 'Interactive demo enforcing a strict 3-person cap per group registration with collision-free sequential ticket numbering powered by atomic PHP 8.3 flock() locks.',
        'how_it_works'    => [
            [
                'title' => 'Enter Primary Registrant & Group Size (1–3)',
                'body'  => 'Type the group leader display name and select between 1 and 3 participants for a single registration request.',
            ],
            [
                'title' => 'Verify Authoritative Server-Side Validation',
                'body'  => 'Test entering 4 or 0 participants: even if client validation is bypassed, the hardened PHP API strictly rejects out-of-range payloads with HTTP 422.',
            ],
            [
                'title' => 'Inspect Sequential Ticket Codes & Summary Counters',
                'body'  => 'Valid submissions increment the counter atomically under flock(LOCK_EX), issuing unique GRP-001+ tickets and updating total transactions cleanly.',
            ],
        ],
        'privacy_note'    => 'Sequential ticket generation uses Same-Origin + HMAC-signed PHP 8.3 endpoints with SQLite3 rate limiting and caps temporary demo storage to the last 100 entries.',
        'use_cases'       => [
            [
                'title' => 'Fair Event, Scholarship, & Workshop Group Quotas',
                'body'  => 'Prevents automated or bulk signups from bundling excessive seats into one registration by enforcing a strict 3-person per-checkout rule.',
            ],
            [
                'title' => 'Atomic Sequential ID Issuance Without Extra DB Daemons',
                'body'  => 'Illustrates collision-free counter increments on shared PHP hosting without requiring Redis or external message brokers.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'What happens if someone submits 4 or more people via curl or DevTools?',
                'a' => 'The PHP API validates group_size strictly server-side using FILTER_VALIDATE_INT and returns HTTP 422 before modifying the queue file.',
            ],
            [
                'q' => 'How are duplicate ticket codes avoided on concurrent clicks?',
                'a' => 'Every write request opens the queue JSON file with an exclusive flock(LOCK_EX) lock before reading nomor_terakhir, incrementing, and flushing to disk.',
            ],
            [
                'q' => 'Does this tool store personal identities or require signup?',
                'a' => 'No. Display names are sanitized, capped at 50 characters, capped at 100 temporary entries, and can be cleared anytime with the Reset button.',
            ],
            [
                'q' => 'Why does it show total transactions separately from total participants?',
                'a' => 'Because a single group transaction can register 1, 2, or 3 participants, tracking both metrics helps organizers plan physical capacity accurately.',
            ],
        ],
    ],
];
