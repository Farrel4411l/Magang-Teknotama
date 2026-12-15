<?php
/**
 * TeknoTools — Master Tool Registry (PHP 8.3-strict)
 *
 * Setiap tool memiliki entri metadata ringan di sini, sementara konten editorial
 * panjang & FAQ dipisahkan di config/content/<tool-id>.php agar anti-konflik Git.
 */

return [
    'image-compressor' => [
        'id'              => 'image-compressor',
        'category'        => 'image-media',
        'status'          => 'active',
        'featured'        => true,
        'icon'            => 'image',
        'execution_mode'  => 'client',
        'slugs'           => [
            'id' => 'kompres-gambar',
            'en' => 'compress-image',
        ],
        'schema_category' => 'MultimediaApplication',
        'js_module'       => 'assets/js/tools/image-compressor.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/image-compressor.php',
        'related_tools'   => ['pdf-merge-split', 'qr-whatsapp-generator', 'simple-invoice-generator'],
        'workflow_next'   => [
            [
                'tool_id' => 'pdf-merge-split',
                'label'   => [
                    'id' => 'Perlu menggabungkan atau memecah dokumen PDF?',
                    'en' => 'Need to merge or split PDF documents next?',
                ],
            ],
            [
                'tool_id' => 'qr-whatsapp-generator',
                'label'   => [
                    'id' => 'Buat QR Code untuk membagikan link aset Anda',
                    'en' => 'Create a QR Code to share your link quickly',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-08',
        'date_modified'   => '2026-12-08',
        'card'            => [
            'id' => [
                'name'     => 'Kompres & Konversi Gambar',
                'tagline'  => 'Kecilkan ukuran JPG/PNG & ubah ke WebP instan langsung di browser.',
                'keywords' => ['kompres gambar', 'compress image', 'webp converter', 'resize foto', 'jpg png'],
            ],
            'en' => [
                'name'     => 'Image Compressor & Converter',
                'tagline'  => 'Shrink JPG/PNG files and convert to WebP locally in your browser.',
                'keywords' => ['image compressor', 'webp converter', 'resize image', 'compress jpg png'],
            ],
        ],
    ],

    'pdf-merge-split' => [
        'id'              => 'pdf-merge-split',
        'category'        => 'pdf-documents',
        'status'          => 'active',
        'featured'        => true,
        'icon'            => 'file-text',
        'execution_mode'  => 'client',
        'slugs'           => [
            'id' => 'gabung-pisah-pdf',
            'en' => 'merge-split-pdf',
        ],
        'schema_category' => 'BusinessApplication',
        'js_module'       => 'assets/js/tools/pdf-merge-split.js',
        'vendor_scripts'  => ['assets/vendor/pdf-lib.min.js'],
        'view_partial'    => 'views/tools/pdf-merge-split.php',
        'related_tools'   => ['image-compressor', 'simple-invoice-generator', 'qr-whatsapp-generator'],
        'workflow_next'   => [
            [
                'tool_id' => 'simple-invoice-generator',
                'label'   => [
                    'id' => 'Buat invoice PDF profesional untuk dokumen tagihan',
                    'en' => 'Generate a clean PDF invoice for your billing',
                ],
            ],
            [
                'tool_id' => 'image-compressor',
                'label'   => [
                    'id' => 'Kompres gambar lampiran sebelum dikirim',
                    'en' => 'Compress attachment images before sending',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-08',
        'date_modified'   => '2026-12-08',
        'card'            => [
            'id' => [
                'name'     => 'Gabung & Pisah PDF',
                'tagline'  => 'Satukan beberapa PDF atau ekstrak halaman tertentu tanpa upload ke server.',
                'keywords' => ['gabung pdf', 'pisah pdf', 'merge pdf', 'split pdf', 'potong halaman pdf'],
            ],
            'en' => [
                'name'     => 'PDF Merge & Split',
                'tagline'  => 'Combine multiple PDFs or extract custom page ranges locally in-browser.',
                'keywords' => ['merge pdf', 'split pdf', 'combine pdf', 'extract pdf pages'],
            ],
        ],
    ],

    'qr-whatsapp-generator' => [
        'id'              => 'qr-whatsapp-generator',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'featured'        => true,
        'icon'            => 'qr-code',
        'execution_mode'  => 'client',
        'slugs'           => [
            'id' => 'buat-qr-code-whatsapp',
            'en' => 'whatsapp-qr-code-generator',
        ],
        'schema_category' => 'UtilitiesApplication',
        'js_module'       => 'assets/js/tools/qr-whatsapp-generator.js',
        'vendor_scripts'  => ['assets/vendor/qrcode.min.js'],
        'view_partial'    => 'views/tools/qr-whatsapp-generator.php',
        'related_tools'   => ['simple-invoice-generator', 'image-compressor', 'password-hash-generator'],
        'workflow_next'   => [
            [
                'tool_id' => 'simple-invoice-generator',
                'label'   => [
                    'id' => 'Siapkan invoice PDF resmi untuk pelanggan Anda',
                    'en' => 'Create a printable PDF invoice for your customer',
                ],
            ],
            [
                'tool_id' => 'image-compressor',
                'label'   => [
                    'id' => 'Konversi & perkecil aset gambar promosi ke WebP',
                    'en' => 'Compress & convert promotional images to WebP',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-08',
        'date_modified'   => '2026-12-08',
        'card'            => [
            'id' => [
                'name'     => 'QR Code & Link WhatsApp',
                'tagline'  => 'Buat QR Code PNG/SVG, tautan chat wa.me otomatis, & QR Wi-Fi gratis.',
                'keywords' => ['qr code', 'buat qr code', 'link whatsapp', 'wa me generator', 'qr wifi'],
            ],
            'en' => [
                'name'     => 'QR Code & WhatsApp Link Generator',
                'tagline'  => 'Generate sharp PNG/SVG QR codes, pre-filled wa.me links, & Wi-Fi QR.',
                'keywords' => ['qr code generator', 'whatsapp link', 'wa.me generator', 'svg qr', 'wifi qr'],
            ],
        ],
    ],

    'json-formatter' => [
        'id'              => 'json-formatter',
        'category'        => 'developer-text',
        'status'          => 'active',
        'featured'        => false,
        'icon'            => 'braces',
        'execution_mode'  => 'client',
        'slugs'           => [
            'id' => 'json-formatter',
            'en' => 'json-formatter',
        ],
        'schema_category' => 'DeveloperApplication',
        'js_module'       => 'assets/js/tools/json-formatter.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/json-formatter.php',
        'related_tools'   => ['password-hash-generator', 'dns-ssl-checker', 'qr-whatsapp-generator'],
        'workflow_next'   => [
            [
                'tool_id' => 'password-hash-generator',
                'label'   => [
                    'id' => 'Buat hash SHA-256 atau API secret acak',
                    'en' => 'Generate SHA-256 hashes or random API secrets',
                ],
            ],
            [
                'tool_id' => 'dns-ssl-checker',
                'label'   => [
                    'id' => 'Cek DNS & sertifikat SSL endpoint API Anda',
                    'en' => 'Inspect DNS & SSL status for your API domain',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-08',
        'date_modified'   => '2026-12-08',
        'card'            => [
            'id' => [
                'name'     => 'JSON Formatter & Validator',
                'tagline'  => 'Rapikan, minify, urutkan key, dan temukan error sintaks JSON secara instan.',
                'keywords' => ['json formatter', 'json validator', 'json beautifier', 'json minify'],
            ],
            'en' => [
                'name'     => 'JSON Formatter & Validator',
                'tagline'  => 'Beautify, minify, sort keys, and pinpoint JSON syntax errors instantly.',
                'keywords' => ['json formatter', 'json validator', 'json beautifier', 'json parser'],
            ],
        ],
    ],

    'password-hash-generator' => [
        'id'              => 'password-hash-generator',
        'category'        => 'security-network',
        'status'          => 'active',
        'featured'        => false,
        'icon'            => 'key-round',
        'execution_mode'  => 'client',
        'slugs'           => [
            'id' => 'generator-password',
            'en' => 'password-generator',
        ],
        'schema_category' => 'SecurityApplication',
        'js_module'       => 'assets/js/tools/password-hash-generator.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/password-hash-generator.php',
        'related_tools'   => ['dns-ssl-checker', 'json-formatter', 'qr-whatsapp-generator'],
        'workflow_next'   => [
            [
                'tool_id' => 'dns-ssl-checker',
                'label'   => [
                    'id' => 'Lanjut audit keamanan DNS, SPF/DMARC, & SSL domain',
                    'en' => 'Audit domain DNS, SPF/DMARC, & SSL health',
                ],
            ],
            [
                'tool_id' => 'json-formatter',
                'label'   => [
                    'id' => 'Validasi file konfigurasi JSON di browser',
                    'en' => 'Validate JSON configuration files locally',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-08',
        'date_modified'   => '2026-12-08',
        'card'            => [
            'id' => [
                'name'     => 'Generator Password & Hash',
                'tagline'  => 'Buat kata sandi kuat berbasis Web Crypto & hitung hash SHA-256/SHA-512/MD5.',
                'keywords' => ['generator password', 'password kuat', 'sha256 generator', 'md5 hash'],
            ],
            'en' => [
                'name'     => 'Password & Hash Generator',
                'tagline'  => 'Create CSPRNG passwords via Web Crypto and compute SHA-256/512 & MD5 hashes.',
                'keywords' => ['password generator', 'strong password', 'sha256 hash', 'md5 checksum'],
            ],
        ],
    ],

    'dns-ssl-checker' => [
        'id'              => 'dns-ssl-checker',
        'category'        => 'security-network',
        'status'          => 'active',
        'featured'        => true,
        'icon'            => 'globe-lock',
        'execution_mode'  => 'hybrid_api',
        'slugs'           => [
            'id' => 'cek-dns-ssl',
            'en' => 'dns-ssl-checker',
        ],
        'schema_category' => 'UtilitiesApplication',
        'js_module'       => 'assets/js/tools/dns-ssl-checker.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/dns-ssl-checker.php',
        'related_tools'   => ['password-hash-generator', 'json-formatter', 'qr-whatsapp-generator'],
        'workflow_next'   => [
            [
                'tool_id' => 'password-hash-generator',
                'label'   => [
                    'id' => 'Buat kredensial server atau token acak baru',
                    'en' => 'Generate fresh server passwords or random tokens',
                ],
            ],
            [
                'tool_id' => 'json-formatter',
                'label'   => [
                    'id' => 'Format & periksa respons JSON API domain Anda',
                    'en' => 'Format & inspect JSON API responses locally',
                ],
            ],
        ],
        'cta_teknotama'   => 'network_security',
        'date_published'  => '2026-12-08',
        'date_modified'   => '2026-12-08',
        'card'            => [
            'id' => [
                'name'     => 'Cek DNS & Sertifikat SSL',
                'tagline'  => 'Periksa record A/MX/TXT/NS, status SPF/DMARC, & masa aktif SSL HTTPS.',
                'keywords' => ['cek dns', 'cek ssl', 'dns lookup', 'ssl checker', 'spf dmarc'],
            ],
            'en' => [
                'name'     => 'DNS & SSL Certificate Checker',
                'tagline'  => 'Inspect A/MX/TXT/NS DNS records, SPF/DMARC health, and TLS SSL expiry.',
                'keywords' => ['dns checker', 'ssl checker', 'mx lookup', 'certificate expiry', 'spf dmarc'],
            ],
        ],
    ],

    'simple-invoice-generator' => [
        'id'              => 'simple-invoice-generator',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'featured'        => true,
        'icon'            => 'receipt',
        'execution_mode'  => 'client',
        'slugs'           => [
            'id' => 'buat-invoice-online',
            'en' => 'invoice-generator',
        ],
        'schema_category' => 'BusinessApplication',
        'js_module'       => 'assets/js/tools/simple-invoice-generator.js',
        'vendor_scripts'  => ['assets/vendor/jspdf.umd.min.js'],
        'view_partial'    => 'views/tools/simple-invoice-generator.php',
        'related_tools'   => ['pdf-merge-split', 'qr-whatsapp-generator', 'image-compressor'],
        'workflow_next'   => [
            [
                'tool_id' => 'pdf-merge-split',
                'label'   => [
                    'id' => 'Gabungkan invoice dengan dokumen lampiran PDF lainnya',
                    'en' => 'Merge your invoice PDF with supporting attachments',
                ],
            ],
            [
                'tool_id' => 'qr-whatsapp-generator',
                'label'   => [
                    'id' => 'Buat tautan WhatsApp penagihan untuk dikirim ke klien',
                    'en' => 'Create a WhatsApp link to follow up with your client',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-08',
        'date_modified'   => '2026-12-08',
        'card'            => [
            'id' => [
                'name'     => 'Pembuat Invoice PDF Gratis',
                'tagline'  => 'Buat faktur tagihan A4 dengan logo, pajak/diskon, & export PDF instan.',
                'keywords' => ['buat invoice', 'invoice generator', 'faktur pdf', 'nota online'],
            ],
            'en' => [
                'name'     => 'Simple PDF Invoice Generator',
                'tagline'  => 'Create clean A4 invoices with logo, tax/discount, and instant PDF export.',
                'keywords' => ['invoice generator', 'pdf invoice', 'free invoice maker', 'billing template'],
            ],
        ],
    ],

    'ai-pr-kol-dss' => [
        'id'              => 'ai-pr-kol-dss',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'featured'        => true,
        'icon'            => 'sparkles',
        'execution_mode'  => 'hybrid_api',
        'slugs'           => [
            'id' => 'strategi-pr-kol-ai',
            'en' => 'ai-pr-kol-strategist',
        ],
        'schema_category' => 'BusinessApplication',
        'js_module'       => 'assets/js/tools/ai-pr-kol-dss.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/ai-pr-kol-dss.php',
        'related_tools'   => ['simple-invoice-generator', 'qr-whatsapp-generator', 'dns-ssl-checker'],
        'workflow_next'   => [
            [
                'tool_id' => 'qr-whatsapp-generator',
                'label'   => [
                    'id' => 'Buat QR Code & link WhatsApp brief kampanye untuk kreator KOL',
                    'en' => 'Build a QR Code & WhatsApp campaign onboarding link for KOL creators',
                ],
            ],
            [
                'tool_id' => 'simple-invoice-generator',
                'label'   => [
                    'id' => 'Siapkan invoice PDF kerja sama endorsement sesuai budget plan',
                    'en' => 'Generate a printable PDF invoice matching your KOL campaign budget',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-09',
        'date_modified'   => '2026-12-09',
        'card'            => [
            'id' => [
                'name'     => 'AI PR & KOL Strategist',
                'tagline'  => 'Analisis media publik real-time via server AI: skor krisis SCCT, roster KOL, & simulator budget.',
                'keywords' => ['strategi pr', 'analisis krisis brand', 'rekomendasi kol', 'influencer budget', 'coombs scct'],
            ],
            'en' => [
                'name'     => 'AI PR & KOL Strategist',
                'tagline'  => 'Cloud AI public media & VoC audit: Coombs SCCT crisis score, KOL roster, & budget simulator.',
                'keywords' => ['pr crisis analyzer', 'kol strategist', 'influencer budget', 'brand sentiment', 'coombs scct'],
            ],
        ],
    ],

    'transaction-queue-simulator' => [
        'id'              => 'transaction-queue-simulator',
        'category'        => 'developer-text',
        'status'          => 'active',
        'featured'        => false,
        'icon'            => 'clock',
        'execution_mode'  => 'hybrid_api',
        'slugs'           => [
            'id' => 'simulasi-antrean-transaksi',
            'en' => 'transaction-queue-simulator',
        ],
        'schema_category' => 'DeveloperApplication',
        'js_module'       => 'assets/js/tools/transaction-queue-simulator.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/transaction-queue-simulator.php',
        'related_tools'   => ['json-formatter', 'simple-invoice-generator', 'qr-whatsapp-generator'],
        'workflow_next'   => [
            [
                'tool_id' => 'json-formatter',
                'label'   => [
                    'id' => 'Format & validasi payload JSON API antrean di browser',
                    'en' => 'Inspect and format queue API JSON payloads locally',
                ],
            ],
            [
                'tool_id' => 'simple-invoice-generator',
                'label'   => [
                    'id' => 'Lanjut buat bukti invoice PDF untuk transaksi yang selesai',
                    'en' => 'Generate a printable PDF invoice for your completed order',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Simulasi Antrean Transaksi FIFO',
                'tagline'  => 'Demo sistem ruang tunggu virtual maks 3 slot aktif bersamaan dengan lock atomik flock() PHP 8.3.',
                'keywords' => ['antrean transaksi', 'waiting room fifo', 'flock php', 'simulasi antrean'],
            ],
            'en' => [
                'name'     => 'FIFO Transaction Queue Simulator',
                'tagline'  => 'Live virtual waiting room demo capped at 3 concurrent checkout slots via atomic PHP flock().',
                'keywords' => ['transaction queue', 'fifo waiting room', 'php flock demo', 'concurrency limiter'],
            ],
        ],
    ],

    'coworking-seat-queue' => [
        'id'              => 'coworking-seat-queue',
        'category'        => 'developer-text',
        'status'          => 'active',
        'featured'        => false,
        'icon'            => 'sliders',
        'execution_mode'  => 'hybrid_api',
        'slugs'           => [
            'id' => 'antrean-booking-meja-coworking',
            'en' => 'coworking-desk-booking-queue',
        ],
        'schema_category' => 'DeveloperApplication',
        'js_module'       => 'assets/js/tools/coworking-seat-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/coworking-seat-queue.php',
        'related_tools'   => ['transaction-queue-simulator', 'group-ticket-queue', 'json-formatter'],
        'workflow_next'   => [
            [
                'tool_id' => 'transaction-queue-simulator',
                'label'   => [
                    'id' => 'Bandingkan dengan Simulasi Antrean Transaksi FIFO (120s timer)',
                    'en' => 'Compare with the FIFO Transaction Queue Simulator (120s session)',
                ],
            ],
            [
                'tool_id' => 'group-ticket-queue',
                'label'   => [
                    'id' => 'Uji validasi kuota antrean kelompok maks 3 peserta/transaksi',
                    'en' => 'Test the 3-person per-transaction Group Queue Validator',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Antrean Booking Meja Co-Working',
                'tagline'  => 'Simulasi booking 10 meja fokus dengan batas 3 pemilih bersamaan & timer 30 detik.',
                'keywords' => ['booking meja', 'coworking queue', 'antrean fifo', 'anti double booking'],
            ],
            'en' => [
                'name'     => 'Co-Working Desk Booking Queue',
                'tagline'  => 'Reserve 10 focus desks with 3 concurrent selector slots, 30s turn timers & FIFO locks.',
                'keywords' => ['desk booking queue', 'coworking reservation', 'fifo lock', 'race condition demo'],
            ],
        ],
    ],

    'group-ticket-queue' => [
        'id'              => 'group-ticket-queue',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'featured'        => false,
        'icon'            => 'check',
        'execution_mode'  => 'hybrid_api',
        'slugs'           => [
            'id' => 'antrean-tiket-kelompok',
            'en' => 'group-ticket-queue',
        ],
        'schema_category' => 'BusinessApplication',
        'js_module'       => 'assets/js/tools/group-ticket-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/group-ticket-queue.php',
        'related_tools'   => ['transaction-queue-simulator', 'coworking-seat-queue', 'qr-whatsapp-generator'],
        'workflow_next'   => [
            [
                'tool_id' => 'qr-whatsapp-generator',
                'label'   => [
                    'id' => 'Buat QR Code & tautan konfirmasi WhatsApp untuk pendaftar',
                    'en' => 'Create a QR Code & WhatsApp confirmation link for registrants',
                ],
            ],
            [
                'tool_id' => 'coworking-seat-queue',
                'label'   => [
                    'id' => 'Lanjut uji antrean pemilihan meja fokus maks 3 orang bersamaan',
                    'en' => 'Test concurrent 10-desk reservation queue (3 active selectors)',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Antrean Pendaftaran Kelompok (Maks. 3)',
                'tagline'  => 'Validasi kuota maks 3 peserta per transaksi dengan kode tiket berurut GRP-001 atomik.',
                'keywords' => ['antrean tiket', 'antrean beasiswa', 'maks 3 orang', 'validasi kuota antrean'],
            ],
            'en' => [
                'name'     => 'Group Registration Queue (Max 3/Tx)',
                'tagline'  => 'Server-enforced 3-person cap per group registration with atomic GRP-001+ ticket numbers.',
                'keywords' => ['group ticket queue', 'registration cap', 'sequential ticket php', 'flock api'],
            ],
        ],
    ],
    'ship-booking-queue' => [
        'id'              => 'ship-booking-queue',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'icon'            => 'globe',
        'execution_mode'  => 'hybrid_api',
        'badge_type'      => 'api',
        'featured'        => false,
        'popular_rank'    => 12,
        'slugs'           => [
            'id' => 'antrean-booking-kapal',
            'en' => 'ship-booking-queue',
        ],
        'js_module'       => 'assets/js/tools/ship-booking-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/ship-booking-queue.php',
        'content_file'    => 'config/content/ship-booking-queue.php',
        'related_tools'   => ['coworking-seat-queue', 'group-ticket-queue', 'qr-whatsapp-generator'],
        'workflow_next'   => [
            [
                'tool_id' => 'qr-whatsapp-generator',
                'label'   => [
                    'id' => 'Buat QR Code & tautan konfirmasi WhatsApp untuk penumpang kapal',
                    'en' => 'Create a QR Code & WhatsApp confirmation link for ship passengers',
                ],
            ],
            [
                'tool_id' => 'coworking-seat-queue',
                'label'   => [
                    'id' => 'Bandingkan dengan antrean pemilihan meja coworking (maks 3 aktif)',
                    'en' => 'Compare with the 10-desk coworking queue (max 3 active selectors)',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Antrean Booking Kapal (2 Slot + Admin)',
                'tagline'  => 'Simulasi antrean booking tiket kapal maks 2 slot aktif dengan approval admin & proteksi privasi.',
                'keywords' => ['antrean kapal', 'booking tiket kapal', 'admin approval', 'antrean 2 slot'],
            ],
            'en' => [
                'name'     => 'Ship Booking Queue (2 Slots + Admin)',
                'tagline'  => 'Ship ticket booking queue capped at 2 active slots with admin approval and privacy redaction.',
                'keywords' => ['ship booking queue', 'ferry ticket queue', 'admin approval queue', '2 slot queue'],
            ],
        ],
    ],
    'cafe-order-queue' => [
        'id'              => 'cafe-order-queue',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'icon'            => 'qr',
        'execution_mode'  => 'hybrid_api',
        'badge_type'      => 'api',
        'featured'        => false,
        'popular_rank'    => 13,
        'slugs'           => [
            'id' => 'antrean-pesan-kafe',
            'en' => 'cafe-order-queue',
        ],
        'js_module'       => 'assets/js/tools/cafe-order-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/cafe-order-queue.php',
        'content_file'    => 'config/content/cafe-order-queue.php',
        'related_tools'   => ['ship-booking-queue', 'workshop-queue', 'qr-whatsapp-generator'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Antrean Pemesanan Kafe (Timer 60s)',
                'tagline'  => 'Simulasi antrean kafe maks 3 slot CONFIRMED aktif berdurasi 60 detik dengan promosi otomatis.',
                'keywords' => ['antrean kafe', 'kopiskuy', 'timer 60 detik', 'waiting list'],
            ],
            'en' => [
                'name'     => 'Cafe Order Queue (60s Timer)',
                'tagline'  => 'Cafe order queue simulator with 3 active 60s confirmed slots and auto-promotion.',
                'keywords' => ['cafe queue', 'order timer', '60s slot', 'waiting list'],
            ],
        ],
    ],
    'clothing-store-queue' => [
        'id'              => 'clothing-store-queue',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'icon'            => 'globe',
        'execution_mode'  => 'hybrid_api',
        'badge_type'      => 'api',
        'featured'        => false,
        'popular_rank'    => 14,
        'slugs'           => [
            'id' => 'antrean-toko-baju',
            'en' => 'clothing-store-queue',
        ],
        'js_module'       => 'assets/js/tools/clothing-store-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/clothing-store-queue.php',
        'content_file'    => 'config/content/clothing-store-queue.php',
        'related_tools'   => ['ship-booking-queue', 'cafe-order-queue', 'coworking-seat-queue'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Gatekeeper Antrean Toko Baju (Maks. 2)',
                'tagline'  => 'Batasi trafik masuk toko hingga 2 pengunjung aktif bersamaan dengan timeout idle 120 detik.',
                'keywords' => ['gatekeeper toko', 'antrean toko baju', 'maks 2 pengunjung', 'idle timeout'],
            ],
            'en' => [
                'name'     => 'Clothing Store Gatekeeper (Max 2)',
                'tagline'  => 'Cap concurrent store shoppers at 2 active slots with 120s idle timeout.',
                'keywords' => ['store gatekeeper', 'shopper queue', '2 active slots', 'idle timeout'],
            ],
        ],
    ],
    'hospital-queue' => [
        'id'              => 'hospital-queue',
        'category'        => 'developer-text',
        'status'          => 'active',
        'icon'            => 'globe',
        'execution_mode'  => 'hybrid_api',
        'badge_type'      => 'api',
        'featured'        => false,
        'popular_rank'    => 15,
        'slugs'           => [
            'id' => 'antrean-rumah-sakit',
            'en' => 'hospital-polyclinic-queue',
        ],
        'js_module'       => 'assets/js/tools/hospital-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/hospital-queue.php',
        'content_file'    => 'config/content/hospital-queue.php',
        'related_tools'   => ['workshop-queue', 'group-ticket-queue', 'transaction-queue-simulator'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Antrean Poliklinik Rumah Sakit',
                'tagline'  => 'Ambil nomor antrean Poli Umum, Gigi, & Anak (A/B/C) dengan layar pemanggilan loket.',
                'keywords' => ['antrean rumah sakit', 'poliklinik', 'loket pasien', 'nomor antrean'],
            ],
            'en' => [
                'name'     => 'Hospital Polyclinic Queue',
                'tagline'  => 'Issue General, Dental, & Pediatric clinic tickets (A/B/C) with counter calling.',
                'keywords' => ['hospital queue', 'polyclinic', 'patient ticket', 'counter display'],
            ],
        ],
    ],
    'workshop-queue' => [
        'id'              => 'workshop-queue',
        'category'        => 'developer-text',
        'status'          => 'active',
        'icon'            => 'globe',
        'execution_mode'  => 'hybrid_api',
        'badge_type'      => 'api',
        'featured'        => false,
        'popular_rank'    => 16,
        'slugs'           => [
            'id' => 'antrean-servis-bengkel',
            'en' => 'workshop-service-queue',
        ],
        'js_module'       => 'assets/js/tools/workshop-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/workshop-queue.php',
        'content_file'    => 'config/content/workshop-queue.php',
        'related_tools'   => ['hospital-queue', 'cafe-order-queue', 'transaction-queue-simulator'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Antrean Servis Bengkel (Express/Reguler)',
                'tagline'  => 'Routing otomatis Jalur Express (EX) & Reguler (RG) dengan kunci 1 bay aktif.',
                'keywords' => ['antrean bengkel', 'jalur express', 'servis motor', 'servis mobil'],
            ],
            'en' => [
                'name'     => 'Workshop Service Queue (Express/Regular)',
                'tagline'  => 'Automatic Express (EX) & Regular (RG) lane routing with single-bay locking.',
                'keywords' => ['workshop queue', 'express lane', 'service bay', 'ticket queue'],
            ],
        ],
    ],
    'reservation-queue' => [
        'id'              => 'reservation-queue',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'icon'            => 'globe',
        'execution_mode'  => 'hybrid_api',
        'badge_type'      => 'api',
        'featured'        => false,
        'popular_rank'    => 17,
        'slugs'           => [
            'id' => 'antrean-reservasi-meja',
            'en' => 'table-reservation-queue',
        ],
        'js_module'       => 'assets/js/tools/reservation-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/reservation-queue.php',
        'content_file'    => 'config/content/reservation-queue.php',
        'related_tools'   => ['cafe-order-queue', 'clothing-store-queue', 'ship-booking-queue'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Antrean Reservasi Meja & Tamu',
                'tagline'  => 'Kode reservasi RSV-001 atomik (kapasitas 100 entri) dengan pembatalan instan.',
                'keywords' => ['reservasi meja', 'booking tamu', 'kode rsv', 'antrean reservasi'],
            ],
            'en' => [
                'name'     => 'Table & Guest Reservation Queue',
                'tagline'  => 'Atomic RSV-001 reservation codes (100-entry cap) with instant cancellation.',
                'keywords' => ['table reservation', 'guest booking', 'rsv code', 'reservation queue'],
            ],
        ],
    ],
    'krs-queue' => [
        'id'              => 'krs-queue',
        'category'        => 'developer-text',
        'status'          => 'active',
        'icon'            => 'globe',
        'execution_mode'  => 'hybrid_api',
        'badge_type'      => 'api',
        'featured'        => false,
        'popular_rank'    => 18,
        'slugs'           => [
            'id' => 'simulasi-war-krs',
            'en' => 'war-krs-queue-simulator',
        ],
        'js_module'       => 'assets/js/tools/krs-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/krs-queue.php',
        'content_file'    => 'config/content/krs-queue.php',
        'related_tools'   => ['hospital-queue', 'workshop-queue', 'transaction-queue-simulator'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Simulasi Antrean War KRS (Maks. 3)',
                'tagline'  => 'Kuota 3 mahasiswa aktif bersamaan dengan timer 30 detik & promosi WAITING_LIST.',
                'keywords' => ['war krs', 'antrean krs', 'timer 30 detik', 'waiting list'],
            ],
            'en' => [
                'name'     => 'War KRS Queue Simulator (Max 3)',
                'tagline'  => '3 concurrent active registration seats with 30s timeout & auto-promotion.',
                'keywords' => ['war krs', 'course registration queue', '30s timer', 'waiting list'],
            ],
        ],
    ],
    'carwash-queue' => [
        'id'              => 'carwash-queue',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'icon'            => 'globe',
        'execution_mode'  => 'hybrid_api',
        'badge_type'      => 'api',
        'featured'        => false,
        'popular_rank'    => 19,
        'slugs'           => [
            'id' => 'antrean-cuci-mobil',
            'en' => 'carwash-queue-simulator',
        ],
        'js_module'       => 'assets/js/tools/carwash-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/carwash-queue.php',
        'content_file'    => 'config/content/carwash-queue.php',
        'related_tools'   => ['workshop-queue', 'reservation-queue', 'cafe-order-queue'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Antrean Cuci Kendaraan (AutoClean)',
                'tagline'  => 'Tiket antrean AC-001 atomik dengan pelacakan status Menunggu, Dicuci, & Selesai.',
                'keywords' => ['antrean cuci mobil', 'autoclean', 'tracking cuci', 'carwash queue'],
            ],
            'en' => [
                'name'     => 'AutoClean Car Wash Queue',
                'tagline'  => 'Atomic AC-001 wash tickets with Waiting, Washing, & Done status tracking.',
                'keywords' => ['carwash queue', 'autoclean', 'wash tracking', 'vehicle queue'],
            ],
        ],
    ],
    'vip-room-queue' => [
        'id'              => 'vip-room-queue',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'icon'            => 'globe',
        'execution_mode'  => 'hybrid_api',
        'badge_type'      => 'api',
        'featured'        => false,
        'popular_rank'    => 20,
        'slugs'           => [
            'id' => 'antrean-vip-rooms',
            'en' => 'vip-rooms-queue-simulator',
        ],
        'js_module'       => 'assets/js/tools/vip-room-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/vip-room-queue.php',
        'content_file'    => 'config/content/vip-room-queue.php',
        'related_tools'   => ['coworking-seat-queue', 'reservation-queue', 'ship-booking-queue'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Antrean VIP Rooms (5 Ruangan)',
                'tagline'  => '5 ruangan VIP berkapasitas 5 peserta per room dengan promosi otomatis dari daftar tunggu.',
                'keywords' => ['vip rooms', 'antrean ruangan', 'kapasitas 5', 'waiting list'],
            ],
            'en' => [
                'name'     => 'VIP Rooms Queue (5 Rooms)',
                'tagline'  => '5 VIP rooms capped at 5 active guests each with automatic waitlist promotion.',
                'keywords' => ['vip rooms', 'room queue', '5 seats', 'waitlist'],
            ],
        ],
    ],
    'flash-sale-waiting-room' => [
        'id'              => 'flash-sale-waiting-room',
        'status'          => 'active',
        'category'        => 'marketing-qr',
        'icon'            => 'globe',
        'execution_mode'  => 'hybrid_api',
        'badge_type'      => 'api',
        'featured'        => false,
        'popular_rank'    => 21,
        'slugs'           => [
            'id' => 'ruang-tunggu-flash-sale',
            'en' => 'flash-sale-waiting-room',
        ],
        'js_module'       => 'assets/js/tools/flash-sale-waiting-room.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/flash-sale-waiting-room.php',
        'content_file'    => 'config/content/flash-sale-waiting-room.php',
        'related_tools'   => ['clothing-store-queue', 'vip-room-queue', 'ship-booking-queue'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Ruang Tunggu Flash Sale (Maks. 2)',
                'tagline'  => 'Virtual waiting room maks 2 pengguna aktif bersamaan dengan heartbeat 5s & timeout 30s.',
                'keywords' => ['waiting room', 'flash sale', 'maks 2 user', 'ruang tunggu virtual'],
            ],
            'en' => [
                'name'     => 'Flash Sale Waiting Room (Max 2)',
                'tagline'  => 'Virtual waiting room capped at 2 active users with 5s heartbeat & 30s timeout.',
                'keywords' => ['waiting room', 'flash sale', 'max 2 users', 'virtual queue'],
            ],
        ],
    ],
    'priority-ticket-queue' => [
        'id'              => 'priority-ticket-queue',
        'status'          => 'active',
        'category'        => 'marketing-qr',
        'icon'            => 'globe',
        'execution_mode'  => 'hybrid_api',
        'badge_type'      => 'api',
        'featured'        => false,
        'popular_rank'    => 22,
        'slugs'           => [
            'id' => 'antrean-tiket-prioritas',
            'en' => 'priority-ticket-queue',
        ],
        'js_module'       => 'assets/js/tools/priority-ticket-queue.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/priority-ticket-queue.php',
        'content_file'    => 'config/content/priority-ticket-queue.php',
        'related_tools'   => ['group-ticket-queue', 'hospital-queue', 'flash-sale-waiting-room'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-15',
        'card'            => [
            'id' => [
                'name'     => 'Antrean Tiket Prioritas & Umum (Maks. 3)',
                'tagline'  => 'Tiket antrean Umum (U) & Prioritas (P) maks 3 menunggu dengan panel panggil petugas & reset.',
                'keywords' => ['antrean prioritas', 'tiket umum', 'loket antrean', 'maks 3 menunggu'],
            ],
            'en' => [
                'name'     => 'Priority & General Ticket Queue (Max 3)',
                'tagline'  => 'General (U) & Priority (P) queue tickets capped at 3 waiting entries with counter call & reset.',
                'keywords' => ['priority queue', 'general ticket', 'counter call', 'max 3 waiting'],
            ],
        ],
    ],
];
