<?php
/**
 * Editorial Content & FAQs (ID/EN): Simple Invoice Generator (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Buat Invoice PDF Online Gratis & Cepat | TeknoTools',
        'seo_description' => 'Buat invoice atau faktur tagihan A4 profesional dengan logo usaha, multi mata uang IDR/USD, diskon, PPN, dan unduh PDF instan tanpa daftar akun.',
        'h1'              => 'Pembuat Invoice PDF Online Gratis',
        'lead'            => 'Susun faktur tagihan rapi berukuran A4 lengkap dengan logo bisnis, rincian item, diskon, PPN, catatan rekening, serta export PDF instan langsung dari browser.',
        'how_it_works'    => [
            [
                'title' => 'Isi Profil Usaha, Klien & Nomor Invoice',
                'body'  => 'Masukkan nama pengirim, alamat kontak, tanggal terbit, jatuh tempo, mata uang (IDR/USD/SGD/EUR/GBP), dan unggah logo lokal bila ada.',
            ],
            [
                'title' => 'Tambahkan Daftar Barang / Jasa, Diskon & Pajak',
                'body'  => 'Tambah baris item secara dinamis; subtotal, diskon persentase, dan pajak PPN dihitung otomatis di pratinjau kanan secara real-time.',
            ],
            [
                'title' => 'Unduh File Invoice PDF Siap Kirim',
                'body'  => 'Klik tombol Unduh Invoice PDF (A4) untuk langsung menghasilkan file PDF profesional yang rapi dibuka di laptop maupun ponsel klien.',
            ],
        ],
        'privacy_note'    => 'Logo usaha, daftar klien, harga item, hingga nomor rekening bank Anda hanya tersimpan di browser Anda sendiri (draf lokal) dan tidak pernah dikirim ke server TeknoTools.',
        'use_cases'       => [
            [
                'title' => 'Penagihan Cepat Freelancer & Konsultan',
                'body'  => 'Terbitkan invoice bernomor seri rapi beserta instruksi transfer dalam hitungan menit tanpa perlu membuka software akuntansi berat.',
            ],
            [
                'title' => 'Faktur Resmi UMKM & Vendor Proyek',
                'body'  => 'Dukungan diskon, PPN 11% yang bisa disesuaikan, serta logo perusahaan membuat tagihan tampak kredibel saat dikirim ke bagian keuangan klien.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Apakah data klien dan nominal tagihan saya tersimpan di server?',
                'a' => 'Tidak sama sekali. Dokumen PDF dirakit langsung di perangkat Anda memakai jsPDF, dan draf hanya disimpan sementara di localStorage browser Anda agar tidak hilang saat refresh.',
            ],
            [
                'q' => 'Apakah tersedia mata uang selain Rupiah (IDR)?',
                'a' => 'Ya. Anda dapat mengganti format mata uang secara instan antara IDR, USD, SGD, EUR, dan GBP sesuai kebutuhan klien lokal maupun luar negeri.',
            ],
            [
                'q' => 'Apakah ada watermark pada hasil PDF invoice?',
                'a' => 'Tidak ada watermark merek alat ini maupun batasan jumlah invoice yang dapat Anda unduh setiap hari.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Free PDF Invoice Generator — No Watermark | TeknoTools',
        'seo_description' => 'Create clean printable A4 PDF invoices in seconds with custom logo upload, IDR/USD/EUR currencies, tax/discount fields, and zero account signups.',
        'h1'              => 'Simple Free PDF Invoice Generator',
        'lead'            => 'Build crisp A4 client invoices complete with your logo, multi-currency formatting, dynamic line items, discount, tax, and payment notes directly in your browser.',
        'how_it_works'    => [
            [
                'title' => 'Enter Business, Client & Currency Details',
                'body'  => 'Fill in sender and client details, invoice number, issue/due dates, pick IDR/USD/SGD/EUR/GBP, and optionally attach a local company logo.',
            ],
            [
                'title' => 'Add Line Items, Discounts & Tax Rates',
                'body'  => 'Add as many line items as needed while the live A4 preview automatically recalculates subtotal, discount, and tax totals.',
            ],
            [
                'title' => 'Export Printable A4 PDF Instantly',
                'body'  => 'Click Download PDF Invoice to render a sharp A4 PDF document locally via jsPDF with zero server queues or watermarks.',
            ],
        ],
        'privacy_note'    => 'Your client addresses, pricing rates, logo image, and bank account notes remain strictly inside your own browser memory and localStorage draft—nothing is uploaded.',
        'use_cases'       => [
            [
                'title' => 'Freelance & Agency Milestone Billing',
                'body'  => 'Generate clean, numbered invoices ready for WhatsApp or email attachment in under two minutes without paying for monthly invoicing software.',
            ],
            [
                'title' => 'Cross-Border & SME Service Receipts',
                'body'  => 'Switch effortlessly between USD, EUR, SGD, GBP, and IDR with configurable tax/VAT rates and payment terms.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Are my client details and invoice amounts stored on your server?',
                'a' => 'Never. PDF generation happens locally in your browser using jsPDF, and your work-in-progress draft stays only inside your own browser localStorage.',
            ],
            [
                'q' => 'Does the generated PDF include a watermark or brand footer?',
                'a' => 'No. Your exported A4 PDF contains only your business info, optional logo, itemized billing table, and payment instructions.',
            ],
            [
                'q' => 'Can I edit tax percentage or turn tax off completely?',
                'a' => 'Yes. Set Tax (%) or Discount (%) to 0 whenever not applicable and those rows automatically hide from both preview and PDF export.',
            ],
        ],
    ],
];
