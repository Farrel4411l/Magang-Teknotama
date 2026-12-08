<?php
/**
 * Editorial Content & FAQs (ID/EN): PDF Merge & Split (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Gabung & Pisah PDF Gratis Tanpa Upload | TeknoTools',
        'seo_description' => 'Gabungkan banyak file PDF atau ekstrak halaman tertentu secara lokal di browser. Aman untuk dokumen kontrak dan KTP tanpa antrean maupun batas harian.',
        'h1'              => 'Gabung & Pisah File PDF Lokal di Browser',
        'lead'            => 'Satukan beberapa dokumen PDF dalam urutan rapi atau ambil halaman tertentu saja sepenuhnya di perangkat Anda tanpa mengunggah dokumen rahasia.',
        'how_it_works'    => [
            [
                'title' => 'Pilih Mode Gabung atau Pisah PDF',
                'body'  => 'Gunakan tab Gabung PDF untuk menyatukan banyak file, atau tab Pisah PDF untuk mengambil halaman tertentu dari 1 dokumen.',
            ],
            [
                'title' => 'Atur Urutan Berkas atau Rentang Halaman',
                'body'  => 'Pada mode Gabung, atur urutan naik/turun tiap file. Pada mode Pisah, tulis rentang halaman seperti 1-3, 5, 8-10.',
            ],
            [
                'title' => 'Unduh Dokumen PDF Baru Secara Instan',
                'body'  => 'Mesin pdf-lib langsung menyusun ulang halaman di memori browser Anda dan menghasilkan file PDF bersih tanpa watermark.',
            ],
        ],
        'privacy_note'    => 'Dokumen PDF sensitif seperti kontrak kerja, slip gaji, faktur pajak, dan berkas legal diproses 100% di RAM browser Anda dan tidak pernah menyentuh server cloud.',
        'use_cases'       => [
            [
                'title' => 'Menyatukan Berkas Lamaran & Tender Proyek',
                'body'  => 'Gabungkan CV, portofolio, sertifikat, atau dokumen penawaran B2B menjadi satu berkas PDF berurutan dalam hitungan detik.',
            ],
            [
                'title' => 'Mengambil Halaman Tanda Tangan atau Bab Tertentu',
                'body'  => 'Ekstrak halaman lampiran penting dari buku manual atau kontrak tebal agar lebih ringkas saat dikirim melalui email dan WhatsApp.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Apakah file PDF saya aman jika berisi data perusahaan atau pribadi?',
                'a' => 'Sangat aman. Berbeda dengan konverter PDF biasa yang mengunggah berkas Anda ke server asing, TeknoTools memproses struktur halaman PDF secara lokal di browser Anda.',
            ],
            [
                'q' => 'Bagaimana format penulisan rentang halaman saat Pisah PDF?',
                'a' => 'Pisahkan dengan koma untuk mengambil beberapa bagian sekaligus, misalnya "1-3, 5, 8-10" untuk mengambil halaman 1 sampai 3, halaman 5, serta halaman 8 sampai 10.',
            ],
            [
                'q' => 'Mengapa PDF yang terkunci password tidak bisa digabungkan?',
                'a' => 'PDF terenkripsi melindungi struktur halamannya agar tidak dapat dibaca atau dimodifikasi sembarangan. Buka proteksi password-nya terlebih dahulu sebelum digabungkan.',
            ],
            [
                'q' => 'Berapa batas ukuran PDF yang disarankan?',
                'a' => 'Anda bebas memproses ukuran berapa pun tanpa batas kuota server, namun kami menyarankan total ukuran di bawah 50 MB agar browser ponsel tetap responsif.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Merge & Split PDF Locally — Zero Upload | TeknoTools',
        'seo_description' => 'Combine multiple PDFs or extract custom page ranges right in your browser. Ideal for confidential contracts and invoices with zero upload limits.',
        'h1'              => 'Merge & Split PDF Files Locally',
        'lead'            => 'Reorder and combine multiple PDFs or extract specific page ranges entirely inside your browser without uploading private documents.',
        'how_it_works'    => [
            [
                'title' => 'Switch Between Merge or Split Mode',
                'body'  => 'Pick Merge PDF to combine several documents, or choose Split PDF to pull selected pages out of a single document.',
            ],
            [
                'title' => 'Reorder Files or Specify Page Ranges',
                'body'  => 'Arrange file order with the up/down buttons for merging, or type ranges like 1-3, 5, 8-10 when splitting.',
            ],
            [
                'title' => 'Download Clean PDF Output Immediately',
                'body'  => 'Your browser assembles the final PDF directly in local memory with zero server queues and zero watermarks.',
            ],
        ],
        'privacy_note'    => 'Confidential PDFs such as signed contracts, tax filings, and HR records stay strictly inside your browser memory and are never uploaded anywhere.',
        'use_cases'       => [
            [
                'title' => 'Combining Proposals & Job Applications',
                'body'  => 'Bundle resumes, cover letters, certificates, or vendor compliance documents into a single clean PDF packet.',
            ],
            [
                'title' => 'Extracting Signature Pages from Large Manuals',
                'body'  => 'Pull just the relevant 2–3 pages out of a 100-page report before emailing or archiving.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Are my PDF documents sent to a TeknoTools server?',
                'a' => 'Never. All page copying and document assembly runs client-side inside your browser using pdf-lib with zero network file uploads.',
            ],
            [
                'q' => 'How do I format page ranges when splitting a PDF?',
                'a' => 'Use commas and hyphens such as "1-3, 5, 8-10" to extract pages 1 through 3, page 5, and pages 8 through 10 into one new file.',
            ],
            [
                'q' => 'Can I split each page into individual PDF files?',
                'a' => 'Yes. Click "Download Each Page" to save every selected page as its own standalone PDF document.',
            ],
            [
                'q' => 'Why did a password-protected PDF fail to load?',
                'a' => 'Encrypted PDFs prevent browser-level parsing without decryption. Remove or unlock the document password before loading it here.',
            ],
        ],
    ],
];
