<?php
/**
 * Editorial Content & FAQs (ID/EN): Splitify — Bill Splitter (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Splitify — Kalkulator Split Bill Gratis | TeknoTools',
        'seo_description' => 'Bagi tagihan makan bersama secara adil dengan mode Itemized & Quick Split, 4 mata uang (IDR/USD/SGD/MYR), pajak, service, dan diskon 100% di browser.',
        'h1'              => 'Splitify — Kalkulator Split Bill Multi Mata Uang',
        'lead'            => 'Bagi tagihan makan bersama atau perjalanan grup secara adil dengan mode Split Per Item (Detail) maupun Split Cepat (Rata), dukungan 4 mata uang, pajak, tip/service, dan diskon—100% lokal di browser.',
        'how_it_works'    => [
            [
                'title' => 'Pilih Mode & Tambahkan Peserta Patungan',
                'body'  => 'Pilih mode Itemized Split untuk pembagian detail per menu atau Quick Split untuk bagi rata nominal total, lalu tambahkan nama peserta dengan avatar berwarna otomatis.',
            ],
            [
                'title' => 'Masukkan Item atau Total Tagihan & Atur Biaya',
                'body'  => 'Tambahkan menu beserta harga dan qty (klik chip peserta untuk menugaskan; item tanpa penugasan otomatis dibagi rata). Sesuaikan pajak (%), tip/service, diskon (nominal atau %), dan mata uang (IDR/USD/SGD/MYR).',
            ],
            [
                'title' => 'Periksa Ringkasan & Salin Hasil Split Bill',
                'body'  => 'Lihat Grand Total, subtotal, serta biaya tambahan per orang secara real-time, lalu klik Salin Ringkasan Teks untuk langsung dikirim ke grup chat.',
            ],
        ],
        'privacy_note'    => 'Seluruh daftar peserta, item pesanan, dan nominal tagihan diproses serta disimpan otomatis (auto-save) hanya di localStorage browser perangkat Anda—tidak dikirim ke server TeknoTools dan aman dipakai bersamaan oleh banyak pengguna.',
        'use_cases'       => [
            [
                'title' => 'Patungan Makan Bersama di Restoran atau Kafe',
                'body'  => 'Gunakan mode Itemized Split agar setiap orang membayar tepat sesuai pesanan ditambah proporsi pajak, service charge, dan diskon promo.',
            ],
            [
                'title' => 'Bagi Rata Tagihan Grup & Perjalanan Lintas Negara',
                'body'  => 'Pakai Quick Split dengan pilihan mata uang IDR, USD, SGD, atau MYR untuk membagi total tagihan penginapan, transportasi, atau makan grup dalam hitungan detik.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Apa perbedaan mode Itemized Split dan Quick Split?',
                'a' => 'Mode Itemized Split menghitung tagihan per menu yang bisa ditugaskan ke peserta tertentu (item tanpa penugasan otomatis dibagi rata). Mode Quick Split langsung membagi satu nominal total secara merata ke seluruh peserta.',
            ],
            [
                'q' => 'Apakah pajak, tip/service, dan diskon dihitung secara proporsional?',
                'a' => 'Ya. Total biaya tambahan (pajak %, tip/service nominal atau %, dikurangi diskon nominal atau %) didistribusikan secara proporsional berdasarkan subtotal masing-masing peserta.',
            ],
            [
                'q' => 'Mata uang apa saja yang didukung oleh Splitify?',
                'a' => 'Splitify mendukung 4 mata uang: Rupiah (IDR / Rp), Dolar AS (USD / $), Dolar Singapura (SGD / S$), dan Ringgit Malaysia (MYR / RM).',
            ],
            [
                'q' => 'Apakah data tagihan saya aman dan tidak tertimpa pengguna lain?',
                'a' => 'Aman sepenuhnya. Semua data tersimpan lokal di browser Anda sendiri melalui localStorage tanpa database bersama di server, sehingga tidak mungkin tertimpa oleh pengunjung lain.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Splitify — Free Multi-Currency Split Bill Tool | TeknoTools',
        'seo_description' => 'Split restaurant bills fairly with Itemized & Quick Equal modes, 4 currencies (IDR/USD/SGD/MYR), proportional tax, service, and discount in your browser.',
        'h1'              => 'Splitify — Multi-Currency Bill Splitter',
        'lead'            => 'Split group dining and trip expenses fairly with Itemized (Detailed) and Quick Equal modes, 4 currencies, proportional tax, tip/service, and discount—100% local in your browser.',
        'how_it_works'    => [
            [
                'title' => 'Choose a Mode & Add Participants',
                'body'  => 'Switch between Itemized Split for per-item assignment or Quick Split for equal division, then add friends with automatic colored avatars.',
            ],
            [
                'title' => 'Add Items or Total & Configure Extras',
                'body'  => 'Enter item names, prices, and quantities (click participant badges to assign; unassigned items split equally). Set tax (%), tip/service, discount (flat or %), and currency (IDR/USD/SGD/MYR).',
            ],
            [
                'title' => 'Review Breakdown & Copy Summary',
                'body'  => 'Check the live Grand Total, subtotal, and per-person breakdown, then click Copy Text Summary to share straight into your group chat.',
            ],
        ],
        'privacy_note'    => 'All participant names, ordered items, and bill amounts are processed and auto-saved strictly inside your browser localStorage—never uploaded to TeknoTools servers and isolated per visitor.',
        'use_cases'       => [
            [
                'title' => 'Itemized Group Dining Bills',
                'body'  => 'Assign shared appetizers or individual entrees so everyone pays their exact share plus proportional tax, service charges, and discounts.',
            ],
            [
                'title' => 'Equal Group Trips & Cross-Border Expenses',
                'body'  => 'Switch to Quick Split with IDR, USD, SGD, or MYR formatting to divide hotel stays, rides, or group meals evenly in seconds.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'What is the difference between Itemized Split and Quick Split?',
                'a' => 'Itemized Split tracks individual items that can be assigned to specific people (unassigned items split equally). Quick Split divides one total bill amount evenly across all participants.',
            ],
            [
                'q' => 'How are tax, tip/service, and discounts distributed?',
                'a' => 'Extra charges (percentage tax plus flat or percentage tip/service minus flat or percentage discount) are distributed proportionally according to each person\'s item subtotal.',
            ],
            [
                'q' => 'Which currencies does Splitify support?',
                'a' => 'Splitify supports 4 currencies: IDR (Rp), USD ($), SGD (S$), and MYR (RM) with matching locale number formatting.',
            ],
            [
                'q' => 'Is my bill data private and safe from other visitors?',
                'a' => 'Yes. Everything is stored locally in your own browser via localStorage with zero shared server database, so nobody else can see or overwrite your bill.',
            ],
        ],
    ],
];
