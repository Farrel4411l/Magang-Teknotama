<?php
declare(strict_types=1);

return [
    'id' => [
        'seo_title'       => 'Split Bill & Parser Struk Gratis (Splitify) | TeknoTools',
        'seo_description' => 'Hitung patungan tagihan restoran secara adil lewat input manual atau tempel teks struk Rupiah langsung di browser tanpa upload.',
        'h1'              => 'Kalkulator Split Bill & Parser Teks Struk (Splitify)',
        'subtitle'        => 'Bagi tagihan makan bersama secara adil dengan input item manual atau tempel teks struk Rupiah — 100% di browser.',
        'how_it_works'    => [
            'Tambahkan nama peserta yang ikut patungan (misalnya Andi, Budi, Citra).',
            'Tempel teks struk belanja untuk diurai otomatis (mendukung format Rp 25.000, 100.000, 2x item) atau tambah item secara manual.',
            'Tentukan siapa yang membagi tiap item, atur pajak/service charge & diskon, lalu salin ringkasan tagihan per orang.',
        ],
        'privacy_note'    => 'Seluruh teks struk, daftar menu, dan perhitungan split bill diproses 100% secara lokal di browser Anda tanpa dikirim ke server.',
        'use_cases'       => [
            'Membagi tagihan makan malam atau nongkrong bersama teman dengan pajak dan service charge proporsional.',
            'Mengurai teks struk atau nota WhatsApp menjadi daftar item patungan dalam hitungan detik.',
        ],
        'faqs' => [
            [
                'q' => 'Format harga apa saja yang didukung oleh parser teks struk?',
                'a' => 'Parser mendukung format Rupiah dan internasional seperti Rp 25.000, 100.000, 35,000, 45000, 14.50, hingga 1.234,50 beserta jumlah item (mis. 2x Burger).',
            ],
            [
                'q' => 'Bagaimana cara menghitung pajak dan service charge?',
                'a' => 'Pajak dan service charge dibagikan secara proporsional berdasarkan subtotal item masing-masing peserta.',
            ],
            [
                'q' => 'Apakah teks struk saya dikirim ke server?',
                'a' => 'Tidak. Semua proses parsing dan kalkulasi berjalan 100% di browser perangkat Anda.',
            ],
        ],
    ],
    'en' => [
        'seo_title'       => 'Split Bill & Receipt Text Parser (Splitify) | TeknoTools',
        'seo_description' => 'Split restaurant bills fairly via manual item entry or paste receipt text directly in your browser with zero server upload.',
        'h1'              => 'Split Bill Calculator & Receipt Text Parser (Splitify)',
        'subtitle'        => 'Split group dining bills fairly using manual items or pasted receipt text — 100% local in your browser.',
        'how_it_works'    => [
            'Add the participants sharing the bill (e.g. Alice, Bob, Charlie).',
            'Paste receipt text to parse items automatically (supports Rp 25.000, 100.000, 2x items) or add items manually.',
            'Assign participants to each item, set tax/service charge & discount, and copy each person\'s total.',
        ],
        'privacy_note'    => 'All receipt text, items, and calculations run 100% locally in your browser with zero server uploads.',
        'use_cases'       => [
            'Splitting group dinner bills with proportional tax and service charges.',
            'Converting pasted receipt text or chat notes into itemized split totals.',
        ],
        'faqs' => [
            [
                'q' => 'Which price formats does the receipt text parser support?',
                'a' => 'It supports Indonesian and international formats including Rp 25.000, 100.000, 35,000, 45000, 14.50, and 1.234,50 plus quantities like 2x Burger.',
            ],
            [
                'q' => 'How are tax and service charges divided?',
                'a' => 'Tax and service charges are distributed proportionally based on each participant\'s item subtotal.',
            ],
            [
                'q' => 'Is my receipt text uploaded to any server?',
                'a' => 'No. All parsing and calculations stay 100% inside your browser.',
            ],
        ],
    ],
];
