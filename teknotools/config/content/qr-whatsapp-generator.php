<?php
/**
 * Editorial Content & FAQs (ID/EN): QR Code & WhatsApp Link Generator (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Buat QR Code & Link WhatsApp PNG/SVG | TeknoTools',
        'seo_description' => 'Buat QR Code tajam format PNG dan SVG, tautan chat WhatsApp wa.me otomatis dengan pesan pembuka, serta QR Wi-Fi gratis langsung di browser.',
        'h1'              => 'Generator QR Code &amp; Link WhatsApp Otomatis',
        'lead'            => 'Susun tautan chat WhatsApp (wa.me) lengkap dengan teks pesan pembuka, ubah URL atau kredensial Wi-Fi menjadi QR Code, lalu ekspor ke PNG atau SVG.',
        'how_it_works'    => [
            [
                'title' => 'Pilih Jenis Konten: WhatsApp, URL, atau Wi-Fi',
                'body'  => 'Pada tab WhatsApp, masukkan nomor HP (mis. 0812...) dan sistem otomatis menormalisasi awalan 62 beserta pesan pembuka.',
            ],
            [
                'title' => 'Sesuaikan Warna, Error Correction, & Ukuran',
                'body'  => 'Ubah warna QR sesuai identitas brand Anda, atur tingkat koreksi error (M/Q/H), dan pilih resolusi hingga 1024 px.',
            ],
            [
                'title' => 'Salin Link atau Unduh QR PNG/SVG',
                'body'  => 'Salin link wa.me untuk bio media sosial atau unduh QR berformat vektor SVG agar tajam saat dicetak pada banner maupun kartu nama.',
            ],
        ],
        'privacy_note'    => 'Tautan WhatsApp, teks, maupun kata sandi Wi-Fi tamu Anda dikodekan menjadi matriks QR sepenuhnya di browser. Kami tidak menyimpan nomor telepon atau membuat redirect tracker pihak ketiga.',
        'use_cases'       => [
            [
                'title' => 'Katalog Toko, Meja Restoran & Kartu Nama',
                'body'  => 'Ekspor QR dalam format SVG vektor supaya bebas pecah saat dicetak di stiker meja kasir, spanduk toko, maupun kemasan produk.',
            ],
            [
                'title' => 'Akses Wi-Fi Tamu Kantor Tanpa Ketik Password',
                'body'  => 'Gunakan tab Wi-Fi QR agar klien atau tamu kantor cukup memindai QR dengan kamera ponsel untuk langsung terhubung ke SSID tamu.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Apakah QR Code yang dibuat di sini bisa kadaluarsa?',
                'a' => 'Tidak pernah. QR Code yang dihasilkan bersifat statis langsung menuju tautan atau teks Anda (tanpa perantara URL shortener berbayar), sehingga aktif selamanya.',
            ],
            [
                'q' => 'Apa perbedaan mengunduh PNG dan SVG?',
                'a' => 'PNG adalah gambar raster siap pakai untuk website atau WhatsApp, sedangkan SVG adalah format vektor yang dapat diperbesar ke ukuran baliho tanpa buram.',
            ],
            [
                'q' => 'Bagaimana cara penulisan nomor WhatsApp yang benar?',
                'a' => 'Anda cukup mengetik angka biasa seperti 081234567890; generator otomatis mengubah angka 0 di depan menjadi kode negara 62 sesuai standar resmi wa.me.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Free WhatsApp Link & PNG/SVG QR Generator | TeknoTools',
        'seo_description' => 'Create direct wa.me WhatsApp chat links with custom messages and download crisp PNG or vector SVG QR codes for URLs and Wi-Fi right in your browser.',
        'h1'              => 'QR Code &amp; WhatsApp Link Generator',
        'lead'            => 'Build ready-to-share wa.me WhatsApp links, website URLs, and instant Wi-Fi QR codes with live customization and vector SVG/PNG exports.',
        'how_it_works'    => [
            [
                'title' => 'Pick WhatsApp, URL/Text, or Wi-Fi Mode',
                'body'  => 'Enter your country code and phone number plus an optional pre-filled greeting to automatically assemble a clean wa.me link.',
            ],
            [
                'title' => 'Customize Colors & Error Correction',
                'body'  => 'Adjust foreground/background colors, error correction level (L/M/Q/H), and PNG resolution up to 1024 px.',
            ],
            [
                'title' => 'Copy Link or Download PNG / SVG',
                'body'  => 'Copy the WhatsApp URL for social bios or download crisp vector SVG files ready for print flyers and packaging.',
            ],
        ],
        'privacy_note'    => 'Your phone numbers, URLs, and guest Wi-Fi passwords are encoded locally inside your browser. No dynamic redirect trackers or databases sit in between.',
        'use_cases'       => [
            [
                'title' => 'Print Menus, Flyers & Business Cards',
                'body'  => 'Use the lossless SVG download in Illustrator, Figma, or Canva so your QR code prints razor-sharp at any physical size.',
            ],
            [
                'title' => 'Instant Office Guest Wi-Fi Onboarding',
                'body'  => 'Generate a Wi-Fi QR card for reception desks so visitors connect with one camera scan without typing long WPA2 keys.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Do these generated QR codes ever expire?',
                'a' => 'No. Every QR code encodes your target URL, WhatsApp link, or Wi-Fi payload directly (static QR), so it works indefinitely with zero tracking redirects.',
            ],
            [
                'q' => 'Should I download PNG or SVG?',
                'a' => 'Choose PNG for quick web sharing and social posts, or SVG when embedding the QR code into print materials or vector design tools.',
            ],
            [
                'q' => 'Why should I use higher error correction like Q or H?',
                'a' => 'Higher error correction adds redundancy data so the QR remains scannable even if a printed label is slightly scratched or curved.',
            ],
        ],
    ],
];
