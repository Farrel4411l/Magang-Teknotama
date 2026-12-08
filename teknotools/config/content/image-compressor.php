<?php
/**
 * Editorial Content & FAQs (ID/EN): Image Compressor & Converter (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Kompres & Konversi Gambar WebP Gratis | TeknoTools',
        'seo_description' => 'Kompres ukuran JPG dan PNG atau ubah ke WebP langsung di browser tanpa upload server. Bebas batas harian, tanpa watermark, dan privasi foto terjaga.',
        'h1'              => 'Kompres & Konversi Gambar Online',
        'lead'            => 'Perkecil ukuran file foto JPG/PNG atau konversi ke format WebP secara instan di memori browser Anda tanpa batas kuota harian.',
        'how_it_works'    => [
            [
                'title' => 'Tarik atau Pilih Hingga 10 Gambar',
                'body'  => 'Unggah foto JPG, PNG, atau WebP langsung dari komputer maupun ponsel Anda ke area dropzone di atas.',
            ],
            [
                'title' => 'Atur Format, Kualitas, & Dimensi',
                'body'  => 'Pilih WebP untuk kompresi maksimal website, sesuaikan slider kualitas (10–100%), dan batasi lebar maksimal bila diperlukan.',
            ],
            [
                'title' => 'Cek Penghematan & Unduh Instan',
                'body'  => 'Bandingkan ukuran sebelum dan sesudah pada setiap kartu gambar, lalu unduh satu per satu atau sekaligus.',
            ],
        ],
        'privacy_note'    => 'Seluruh proses dekode dan kompresi gambar dijalankan memakai HTML5 Canvas di RAM browser Anda sendiri. Tidak ada satu pun piksel atau metadata foto yang dikirim ke server.',
        'use_cases'       => [
            [
                'title' => 'Mempercepat Skor Core Web Vitals Website',
                'body'  => 'Mengubah banner PNG/JPG berukuran besar menjadi WebP beresolusi pas (1280px atau 1920px) membantu mempercepat LCP dan menghemat bandwidth hosting.',
            ],
            [
                'title' => 'Memenuhi Batas Ukuran Unggah Formulir Online',
                'body'  => 'Perkecil pas foto, KTP, atau bukti pembayaran agar lolos batas unggah portal rekrutmen, kampus, maupun sistem administrasi pemerintahan.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Apakah foto saya diunggah ke server saat dikompres di TeknoTools?',
                'a' => 'Tidak. Semua proses kompresi gambar terjadi 100% secara lokal di tab browser Anda melalui HTML5 Canvas sehingga foto pribadi atau dokumen tidak pernah keluar dari perangkat Anda.',
            ],
            [
                'q' => 'Apakah ada batasan jumlah gambar atau kuota harian?',
                'a' => 'Tidak ada kuota harian maupun watermark. Anda dapat mengompres hingga 10 gambar per batch berulang kali secara gratis.',
            ],
            [
                'q' => 'Format apa yang paling hemat untuk website saat ini?',
                'a' => 'Format WebP rata-rata 25–35% lebih kecil dibanding JPEG pada ketajaman visual yang setara dan sudah didukung penuh oleh seluruh browser modern.',
            ],
            [
                'q' => 'Apakah konversi PNG transparan ke JPEG mengubah latar belakang?',
                'a' => 'Karena format JPEG tidak mendukung transparansi alpha, alat ini otomatis mengisi latar belakang transparan dengan warna putih bersih saat Anda memilih output JPEG.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Free Image Compressor & WebP Converter | TeknoTools',
        'seo_description' => 'Compress JPG and PNG images or convert photos to WebP locally inside your browser with zero server uploads, no daily limits, and instant downloads.',
        'h1'              => 'Online Image Compressor & WebP Converter',
        'lead'            => 'Shrink photo file sizes and convert between WebP, JPEG, and PNG directly inside your browser memory without uploading a single byte.',
        'how_it_works'    => [
            [
                'title' => 'Drop Up to 10 Images at Once',
                'body'  => 'Select or drag JPG, PNG, or WebP files from your desktop or mobile gallery into the dropzone.',
            ],
            [
                'title' => 'Pick Output Format, Quality & Max Width',
                'body'  => 'Switch to WebP for web performance, tune the quality slider (10–100%), and optionally constrain maximum image width.',
            ],
            [
                'title' => 'Review Savings & Save Instantly',
                'body'  => 'Inspect the before-and-after byte savings on each preview card and download files individually or all together.',
            ],
        ],
        'privacy_note'    => 'Image decoding and re-encoding run strictly inside your browser via the HTML5 Canvas API. Your photos never leave your device or touch a remote server.',
        'use_cases'       => [
            [
                'title' => 'Improving Web Core Web Vitals & LCP',
                'body'  => 'Convert heavy hero photos to properly sized 1280px or 1920px WebP assets to cut page weight and boost mobile loading speed.',
            ],
            [
                'title' => 'Meeting Portal Upload Size Limits',
                'body'  => 'Quickly shrink scanned receipts, ID photos, or product shots to fit strict 200 KB–1 MB form upload ceilings.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Are my images uploaded to a TeknoTools server?',
                'a' => 'No. Everything executes locally in your browser memory via HTML5 Canvas, keeping confidential scans and private photos completely on your device.',
            ],
            [
                'q' => 'Is there a daily file limit or paid tier?',
                'a' => 'No. You can process batches of up to 10 images repeatedly for free with zero watermarks or signup walls.',
            ],
            [
                'q' => 'Which output format should I choose for websites?',
                'a' => 'WebP typically achieves 25–35% smaller file sizes than JPEG at equivalent visual sharpness and works across all modern browsers.',
            ],
            [
                'q' => 'What happens to transparent PNG areas when converting to JPEG?',
                'a' => 'Because JPEG does not support alpha transparency, transparent backgrounds are cleanly filled with solid white during JPEG export.',
            ],
        ],
    ],
];
