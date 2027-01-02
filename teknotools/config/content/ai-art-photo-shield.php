<?php
/**
 * Editorial Content & FAQs (ID/EN): Tool #13 — TeknoShield AI Art & Personal Photo Protector (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Pelindung Karya & Foto dari AI Gratis | TeknoTools',
        'seo_description' => 'Lindungi lukisan, ilustrasi, dan foto pribadi dari scraping serta edit AI: cloak neural WebGPU lokal, invisible watermark tahan kompresi, & tag Do-Not-Train.',
        'h1'              => 'Pelindung Karya Seni & Foto Pribadi dari AI (TeknoShield)',
        'lead'            => 'Lindungi lukisan digital, ilustrasi, komik, dan foto pribadi Anda menggunakan pertahanan berlapis (Defense-in-Depth) langsung di browser tanpa mengunggah foto asli ke server: gangguan neural WebGPU/ONNX lokal untuk mengacaukan encoder AI, watermark frekuensi 2D-DCT tak kasatmata yang tahan kompresi sosmed, metadata biner Do-Not-Train (CAWG/PLUS), sertifikat prioritas hak cipta PDF, hingga tautan pameran puzzle anti-scraper.',
        'how_it_works'    => [
            [
                'title' => 'Pilih Profil Perlindungan (Foto Pribadi, Lukisan, atau Cepat)',
                'body'  => 'Muat gambar JPG, PNG, atau WebP Anda lalu pilih profil Cloak Neural Foto Pribadi (mengganggu fitur laten img2img/face-swap), Cloak Gaya Lukisan (menggeser korelasi tekstur Gram Matrix), atau mode cepat Watermark Frekuensi DCT + Tag Do-Not-Train.',
            ],
            [
                'title' => 'Proses 100% Lokal di Web Worker & Uji Ketahanan Otomatis',
                'body'  => 'Web Worker menerapkan masker perseptual mata manusia (JND), menyisipkan 64-bit sidik jari 2D-DCT QIM ber-koreksi error Hamming(7,4), menyuntikkan paket XMP cawg:ai_generative_training=notAllowed secara lossless, lalu menguji ketahanan kompresi JPEG 75% secara otomatis.',
            ],
            [
                'title' => 'Unduh Resolusi Penuh, Cetak Sertifikat Hash, atau Pajang Anti-Scrape',
                'body'  => 'Unduh karya terlindungi tanpa penurunan resolusi, catat sertifikat bukti waktu SHA-256 + dHash (tanpa mengunggah gambar asli), atau terbitkan ke tautan Pameran Puzzle 6x6 (/teknotools/p/slug/) agar bot pencuri hanya mendapat keping gambar teracak.',
            ],
        ],
        'privacy_note'    => 'Seluruh proses Cloak Neural ONNX/WebGPU, penyisipan Invisible Watermark 2D-DCT, dan pembacaan bukti berjalan 100% di memori browser perangkat Anda—foto pribadi maupun lukisan asli tidak pernah dikirim ke server kami. Fitur opsional Sertifikat Hak Cipta hanya mengirimkan sidik jari hash kriptografis (< 1 KB), sedangkan fitur opsional Pameran Anti-Scraper (/teknotools/p/<slug>/) hanya menyimpan gambar yang sudah dipotong & diacak 6x6 di browser dengan header X-Robots-Tag: noindex, nofollow, noai, noimageai serta 0 iklan AdSense.',
        'use_cases'       => [
            [
                'title' => 'Ilustrator, Komikus & Desainer yang Memajang Portofolio Online',
                'body'  => 'Tanamkan cloak gaya tekstur, sidik jari piksel tahan crop/kompresi, dan sertifikat bukti kepemilikan ber-timestamp sebelum mengunggah komisi atau karya orisinal ke X, Instagram, dan web portofolio.',
            ],
            [
                'title' => 'Perlindungan Privasi Foto Wajah & Dokumentasi Pribadi',
                'body'  => 'Gunakan profil Foto Pribadi 100% lokal di browser tanpa risiko kebocoran upload cloud untuk menyulitkan bot manipulasi img2img otomatis sekaligus membagikan foto lewat kanvas puzzle anti-klik-kanan.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Apakah ada alat yang bisa menjamin karya 100% mustahil ditiru AI selamanya?',
                'a' => 'Secara ilmiah tidak ada satu gembok tunggal yang 100% kebal selamanya jika pembajak menggunakan teknik pencucian khusus (adversarial purification). Karena itu TeknoShield tidak memakai random noise palsu, melainkan menggabungkan 4 lapis pertahanan sekaligus: gangguan fitur neural terstruktur (EOT-trained ONNX), watermark frekuensi 2D-DCT QIM ber-ECC yang tahan kompresi, tag XMP Do-Not-Train standar CAWG/PLUS, serta bukti sertifikat hash & kanvas puzzle anti-scraper.',
            ],
            [
                'q' => 'Apakah foto pribadi saya aman dan tidak diunggah ke server?',
                'a' => 'Ya, 100% aman. Pemrosesan Cloak Neural Tier 2 dan Watermark Tier 1 berjalan sepenuhnya di dalam Web Worker browser Anda. Bahkan saat Anda mencetak Sertifikat Bukti Hak Cipta PDF, browser hanya mengirim ringkasan hash SHA-256 dan 64-bit dHash berukuran kurang dari 1 KB—bukan file foto Anda.',
            ],
            [
                'q' => 'Apakah watermark tak kasatmata akan hilang jika dikirim lewat WhatsApp atau di-crop?',
                'a' => 'Berbeda dari metadata EXIF yang langsung terhapus di media sosial, sidik jari 64-bit TeknoShield ditanam di koefisien frekuensi menengah luminansi 2D-DCT secara berulang di setiap blok 64x64 piksel lengkap dengan kode koreksi error Hamming(7,4). Selama gambar tidak dihancurkan ekstrem, tab Verifikasi Bukti tetap dapat mengekstrak token kepemilikan meskipun gambar dikompresi JPEG 75% atau terpotong sebagian.',
            ],
            [
                'q' => 'Bagaimana cara kerja Pameran Anti-Scraper (/teknotools/p/slug/)?',
                'a' => 'Sebelum diunggah, browser memotong gambar Anda menjadi 36 keping puzzle (6x6) dan mengacak posisinya secara fisik. Server hanya menyimpan file WebP yang sudah berantakan tersebut, sehingga bot scraper yang mengunduh URL file gambar secara langsung hanya mendapatkan potongan acak yang tidak berguna untuk melatih AI.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Free AI Art & Personal Photo Protector | TeknoTools',
        'seo_description' => 'Protect digital art, illustrations, and personal photos from AI scraping and deepfakes: local WebGPU cloak, robust invisible watermark, & Do-Not-Train tags.',
        'h1'              => 'AI Art & Personal Photo Protector (TeknoShield)',
        'lead'            => 'Safeguard digital paintings, illustrations, comics, and personal photos using multi-layered Defense-in-Depth right inside your browser with zero raw photo uploads: local WebGPU/ONNX neural feature cloaking, compression-resilient 2D-DCT invisible watermarking, lossless Do-Not-Train XMP assertions (CAWG/PLUS), timestamped prior-art PDF certificates, and a 6x6 scrambled anti-scraper showcase.',
        'how_it_works'    => [
            [
                'title' => 'Select a Protection Profile (Personal Photo, Artwork, or Fast)',
                'body'  => 'Load any JPG, PNG, or WebP image and choose Personal Photo Neural Cloak (disrupts img2img/face-editing encoders), Artwork Style Cloak (shifts multi-scale Gram texture correlations), or Fast DCT Watermark + Do-Not-Train metadata.',
            ],
            [
                'title' => 'Process 100% Locally in a Web Worker & Run Survival Checks',
                'body'  => 'Our dedicated Web Worker applies human perceptual JND masking, embeds a Hamming-ECC 64-bit 2D-DCT QIM pixel signature, losslessly injects cawg:ai_generative_training=notAllowed XMP packets, and runs an instant JPEG-75 compression survival test.',
            ],
            [
                'title' => 'Export Full Resolution, Issue Hash Certificate, or Publish Puzzle View',
                'body'  => 'Download your protected file at full native resolution, register a zero-upload SHA-256 + dHash PDF certificate, or publish a 6x6 physically scrambled showcase (/teknotools/p/slug/) so raw image scrapers only get unusable puzzle tiles.',
            ],
        ],
        'privacy_note'    => 'All ONNX/WebGPU neural cloaking, 2D-DCT frequency watermarking, and forensic extraction run 100% locally inside your browser memory—your raw personal photos and original artworks are never uploaded to our server. Optional Prior-Art Certificates transmit less than 1 KB of cryptographic hashes, and optional Anti-Scraper Showcases (/teknotools/p/<slug>/) store only pre-scrambled 6x6 puzzle tiles behind X-Robots-Tag: noindex, nofollow, noai, noimageai with zero AdSense scripts.',
        'use_cases'       => [
            [
                'title' => 'Illustrators, Comic Artists & Designers Sharing Portfolios Online',
                'body'  => 'Embed style-disrupting perturbations, crop-resilient pixel watermarks, and verifiable prior-art certificates before posting commissions or original works to social media and portfolio sites.',
            ],
            [
                'title' => 'Personal Portrait & Family Photo Privacy Protection',
                'body'  => 'Run the Personal Photo profile 100% on-device with zero cloud upload risk to disrupt casual 1-click img2img/deepfake bots and share view-only albums through a scrambled canvas link.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Can any tool guarantee 100% unbreakable protection against AI forever?',
                'a' => 'Scientifically, no standalone pixel perturbation is 100% immune forever against dedicated adaptive purification attacks. That is why TeknoShield rejects fake random Gaussian noise and instead layers four real defenses together: EOT-trained neural feature cloaking, Hamming-ECC 2D-DCT frequency watermarking, CAWG/PLUS Do-Not-Train XMP tags, and cryptographic hash certificates plus scrambled delivery.',
            ],
            [
                'q' => 'Are my personal photos kept private without being uploaded to a server?',
                'a' => 'Yes. Both Tier 2 neural cloaking and Tier 1 invisible watermarking execute entirely inside your browser Web Worker. Even when generating an official PDF Ownership Certificate, only cryptographic SHA-256 and 64-bit perceptual dHash digests (< 1 KB) are sent—never your image.',
            ],
            [
                'q' => 'Does the invisible watermark survive social media compression and partial cropping?',
                'a' => 'Unlike EXIF headers that social platforms strip immediately, TeknoShield embeds its 64-bit token into mid-frequency luminance 2D-DCT coefficients tiled across every 64x64 pixel macro-block with Hamming(7,4) error correction. Our Verify tab can blindly recover the token after JPEG 75% recompression and aligned or shifted partial crops.',
            ],
            [
                'q' => 'How does the Anti-Scraper Showcase (/teknotools/p/slug/) defeat image bots?',
                'a' => 'Your browser slices the protected image into a 6x6 grid (36 tiles) and physically shuffles them before uploading. Our server only stores the scrambled puzzle WebP, meaning any scraper downloading the raw image file URL receives disorganized blocks unsuitable for AI training.',
            ],
        ],
    ],
];
