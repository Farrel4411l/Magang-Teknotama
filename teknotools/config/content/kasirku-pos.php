<?php
/**
 * Editorial Content & FAQs (ID/EN): KasirKu POS v2.0 — Multi-Branch Cafe & Retail Web POS (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'KasirKu POS — Aplikasi Kasir Online Gratis | TeknoTools',
        'seo_description' => 'Aplikasi kasir web gratis multi-cabang untuk kafe dan toko retail: kelola stok, barcode, PPN, cetak struk 58mm/80mm/A4, laporan HPP, dan akses staf.',
        'h1'              => 'KasirKu POS — Aplikasi Kasir Kafe & Retail Multi-Cabang',
        'lead'            => 'Jalankan operasional kasir kafe, restoran, dan toko retail langsung dari browser tanpa instalasi aplikasi. Dukung multi-cabang, mode Kasir Makanan & Kasir Barang, barcode/SKU, stok & restock atomik, cetak struk thermal 58mm/80mm hingga A4, laporan laba kotor, serta manajemen peran staf.',
        'how_it_works'    => [
            [
                'title' => 'Daftar Akun Pemilik & Buat Cabang Toko',
                'body'  => 'Buat akun pemilik toko (owner) secara gratis melalui halaman pendaftaran, lalu pilih sistem Kasir Makanan (cafe) atau Kasir Barang (retail) sesuai alur usaha Anda.',
            ],
            [
                'title' => 'Atur Produk, Harga Modal, Pajak & Metode Bayar',
                'body'  => 'Tambahkan kategori, produk lengkap dengan SKU/barcode dan HPP, unggah foto produk atau QRIS, serta konfigurasikan PPN, diskon, dan biaya tambahan toko.',
            ],
            [
                'title' => 'Transaksi Cepat, Cetak Struk & Pantau Laporan',
                'body'  => 'Proses checkout dengan nomor invoice otomatis, tahan pesanan sementara (held orders), cetak struk 58mm/80mm/A4, dan pantau laporan omzet bersih, HPP, serta laba kotor harian.',
            ],
        ],
        'privacy_note'    => 'KasirKu POS berjalan sebagai aplikasi web sisi server (PHP 8.3 + SQLite3) di /teknotools/kasirku/ agar data transaksi, stok, dan akun staf tetap tersinkron lintas perangkat. Setiap toko terisolasi per akun pemilik melalui tabel store_members; kata sandi di-hash aman, gambar produk/QRIS divalidasi MIME dan di-re-encode ulang via GD, sesi disimpan terisolasi di server, serta halaman aplikasi diberi header noindex, nofollow, noarchive agar tidak terindeks mesin pencari.',
        'use_cases'       => [
            [
                'title' => 'Kedai Kopi, Kafe & Warung Makan dengan Pesanan Ditahan',
                'body'  => 'Gunakan mode Kasir Makanan untuk mencatat nama pelanggan/meja, menahan pesanan (held orders) saat antrean ramai, dan mencetak struk thermal 58mm atau 80mm dengan QRIS toko.',
            ],
            [
                'title' => 'Toko Retail, Minimarket & Multi-Cabang dengan Barcode',
                'body'  => 'Gunakan mode Kasir Barang untuk scan SKU/barcode cepat, memantau mutasi stok dan restock, mengatur akun admin & kasir per cabang, serta mengekspor laporan CSV aman.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Apakah KasirKu POS menyimpan data di browser atau di server?',
                'a' => 'Berbeda dari utilitas lokal browser di TeknoTools, KasirKu POS adalah aplikasi web sisi server (PHP 8.3 + SQLite3) sehingga data produk, stok, transaksi, dan akun staf tersimpan terpusat dan terisolasi per toko untuk memudahkan penggunaan lintas perangkat dan multi-staf.',
            ],
            [
                'q' => 'Apakah pengunjung publik bisa membuat akun toko masing-masing?',
                'a' => 'Ya. Instalasi KasirKu POS di TeknoTools mengaktifkan mode open_multitenant sehingga setiap pengunjung dapat mendaftarkan akun pemilik (owner) dan mengelola toko terisolasi sendiri secara gratis.',
            ],
            [
                'q' => 'Apa perbedaan peran Owner, Admin, dan Kasir di KasirKu POS?',
                'a' => 'Owner memiliki akses penuh termasuk membuat cabang baru dan menghapus akses staf. Admin dapat mengelola produk, restock, void transaksi, laporan HPP/laba kotor, pengaturan toko, dan akun kasir. Kasir fokus pada transaksi POS, held orders, cetak struk, riwayat, dan modal awal kas hari ini.',
            ],
            [
                'q' => 'Format cetak struk dan bahasa apa saja yang didukung?',
                'a' => 'KasirKu POS mendukung cetak struk adaptif untuk printer thermal 58mm, 80mm, hingga kertas A4, lengkap dengan dukungan bahasa Indonesia dan Inggris (ID/EN) serta mode terang dan gelap.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'KasirKu POS — Free Multi-Branch Web POS App | TeknoTools',
        'seo_description' => 'Free multi-branch web POS app for cafes and retail stores: manage stock, barcodes, tax, 58mm/80mm/A4 receipts, COGS reports, and role-based staff.',
        'h1'              => 'KasirKu POS — Multi-Branch Cafe & Retail Web POS',
        'lead'            => 'Run cafe, restaurant, and retail cashier operations right from your browser with zero software installation. Supports multi-branch stores, Cafe & Retail workflows, barcode/SKU lookup, atomic stock tracking, 58mm/80mm/A4 receipt printing, gross profit reports, and staff RBAC.',
        'how_it_works'    => [
            [
                'title' => 'Register an Owner Account & Pick a Store Mode',
                'body'  => 'Create a free store owner account via the registration page, then choose Cafe (food & beverage) or Retail (goods & barcode) mode to match your counter workflow.',
            ],
            [
                'title' => 'Configure Products, Cost Prices, Tax & Payments',
                'body'  => 'Add categories, products with SKU/barcode and cost price (COGS), upload validated product or QRIS images, and configure VAT, discounts, and extra fees.',
            ],
            [
                'title' => 'Checkout Fast, Print Receipts & Track Profits',
                'body'  => 'Complete sales with sequential invoice numbers, hold orders during peak hours, print 58mm/80mm/A4 receipts, and review net sales, COGS, and daily gross profit reports.',
            ],
        ],
        'privacy_note'    => 'KasirKu POS runs as a server-side web application (PHP 8.3 + SQLite3) under /teknotools/kasirku/ so transactions, stock, and staff accounts stay synchronized across devices. Each store is isolated through store_members ownership; passwords are hashed, product/QRIS uploads are MIME-checked and re-encoded via GD, sessions are isolated on the server, and all app screens send noindex, nofollow, noarchive headers.',
        'use_cases'       => [
            [
                'title' => 'Coffee Shops, Cafes & Food Stalls with Held Orders',
                'body'  => 'Use Cafe mode to track customer/table labels, park orders temporarily during rush hour, and print 58mm or 80mm thermal receipts with custom footer notes and QRIS.',
            ],
            [
                'title' => 'Retail Shops & Multi-Branch Stores with Barcodes',
                'body'  => 'Use Retail mode for fast SKU/barcode checkout, stock movement and restock logs, branch-scoped admin and cashier accounts, and safe CSV report exports.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Does KasirKu POS store data in the browser or on the server?',
                'a' => 'Unlike browser-local utilities on TeknoTools, KasirKu POS is a server-side web application (PHP 8.3 + SQLite3). Products, inventory, transactions, and staff accounts are stored on the server inside isolated multi-tenant stores so teams can work across devices.',
            ],
            [
                'q' => 'Can public visitors register their own separate store?',
                'a' => 'Yes. This TeknoTools deployment runs in open_multitenant mode, allowing any visitor to register a free owner account and manage their own isolated store immediately.',
            ],
            [
                'q' => 'How do Owner, Admin, and Cashier roles differ?',
                'a' => 'Owners hold full access including creating branches and removing staff access. Admins manage products, restocking, voids, COGS/profit reports, store settings, and cashier accounts. Cashiers handle checkout, held orders, receipt printing, history, and today’s opening cash.',
            ],
            [
                'q' => 'Which receipt formats and languages are supported?',
                'a' => 'KasirKu POS supports adaptive printing for 58mm and 80mm thermal printers as well as A4 sheets, complete with Indonesian/English (ID/EN) switching and light/dark themes.',
            ],
        ],
    ],
];
