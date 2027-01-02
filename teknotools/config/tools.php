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

    'split-bill-calculator' => [
        'id'              => 'split-bill-calculator',
        'status'          => 'active',
        'category'        => 'marketing-qr',
        'icon'            => 'receipt',
        'execution_mode'  => 'client',
        'featured'        => true,
        'slugs'           => [
            'id' => 'kalkulator-split-bill',
            'en' => 'split-bill-calculator',
        ],
        'schema_category' => 'FinanceApplication',
        'js_module'       => 'assets/js/tools/split-bill-calculator.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/split-bill-calculator.php',
        'related_tools'   => ['simple-invoice-generator', 'qr-whatsapp-generator', 'listwedo-bucket-list'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-15',
        'date_modified'   => '2026-12-23',
        'card'            => [
            'id' => [
                'name'     => 'Splitify — Kalkulator Split Bill',
                'tagline'  => 'Bagi tagihan Itemized & Quick Split multi mata uang (IDR/USD/SGD/MYR) dengan pajak, service, & diskon — 100% di browser.',
                'keywords' => ['split bill', 'splitify', 'bagi tagihan', 'patungan tagihan', 'multi currency'],
            ],
            'en' => [
                'name'     => 'Splitify — Bill Splitter',
                'tagline'  => 'Itemized & Quick Equal bill splitter with 4 currencies (IDR/USD/SGD/MYR), tax, tip/service, & discount — 100% client-side.',
                'keywords' => ['split bill', 'splitify', 'bill splitter', 'quick split', 'multi currency'],
            ],
        ],
    ],

    'listwedo-bucket-list' => [
        'id'              => 'listwedo-bucket-list',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'featured'        => true,
        'icon'            => 'target',
        'execution_mode'  => 'client',
        'slugs'           => [
            'id' => 'listwedo-bucket-list',
            'en' => 'listwedo-bucket-list',
        ],
        'schema_category' => 'LifestyleApplication',
        'js_module'       => 'assets/js/tools/listwedo-bucket-list.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/listwedo-bucket-list.php',
        'related_tools'   => ['split-bill-calculator', 'simple-invoice-generator', 'qr-whatsapp-generator'],
        'workflow_next'   => [],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-23',
        'date_modified'   => '2026-12-23',
        'card'            => [
            'id' => [
                'name'     => 'ListWeDo — Bucket List & Life Quest RPG',
                'tagline'  => 'Catat Main & Side Quest per tahun dengan XP, level, streak harian, Fokus Hari Ini, & achievement — 100% lokal di browser.',
                'keywords' => ['bucket list', 'listwedo', 'life quest rpg', 'daftar target', 'fokus hari ini', 'tracker tujuan'],
            ],
            'en' => [
                'name'     => 'ListWeDo — Bucket List & Life Quest RPG',
                'tagline'  => 'Track yearly Main & Side Quests with XP, levels, daily streaks, Today Focus, & achievements — 100% local in browser.',
                'keywords' => ['bucket list', 'listwedo', 'life quest rpg', 'goal tracker', 'todays focus', 'side quests'],
            ],
        ],
    ],

    'kasirku-pos' => [
        'id'              => 'kasirku-pos',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'featured'        => true,
        'icon'            => 'store',
        'execution_mode'  => 'server_app',
        'slugs'           => [
            'id' => 'aplikasi-kasir-pos',
            'en' => 'pos-cashier-app',
        ],
        'schema_category' => 'BusinessApplication',
        'js_module'       => 'assets/js/tools/kasirku-pos.js',
        'vendor_scripts'  => [],
        'view_partial'    => 'views/tools/kasirku-pos.php',
        'related_tools'   => ['simple-invoice-generator', 'split-bill-calculator', 'qr-whatsapp-generator'],
        'workflow_next'   => [
            [
                'tool_id' => 'simple-invoice-generator',
                'label'   => [
                    'id' => 'Buat invoice A4 PDF untuk transaksi grosir atau klien B2B',
                    'en' => 'Create an A4 PDF invoice for wholesale or B2B orders',
                ],
            ],
            [
                'tool_id' => 'qr-whatsapp-generator',
                'label'   => [
                    'id' => 'Buat QR Code & link WhatsApp pemesanan pelanggan toko Anda',
                    'en' => 'Build a QR Code & WhatsApp ordering link for your store',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-23',
        'date_modified'   => '2026-12-23',
        'card'            => [
            'id' => [
                'name'     => 'KasirKu POS — Aplikasi Kasir UMKM',
                'tagline'  => 'Aplikasi kasir web multi-cabang untuk kafe & retail: stok, barcode, struk 58mm/80mm/A4, laporan HPP, & peran staf.',
                'keywords' => ['aplikasi kasir', 'kasirku pos', 'pos online gratis', 'kasir kafe', 'kasir retail', 'cetak struk'],
            ],
            'en' => [
                'name'     => 'KasirKu POS — Multi-Branch Web POS',
                'tagline'  => 'Multi-branch web POS app for cafes & retail: stock, barcodes, 58mm/80mm/A4 receipts, COGS reports, & staff roles.',
                'keywords' => ['pos app', 'kasirku pos', 'free web pos', 'cafe cashier', 'retail pos', 'thermal receipt'],
            ],
        ],
    ],

    'wedding-invitation-maker' => [
        'id'              => 'wedding-invitation-maker',
        'category'        => 'marketing-qr',
        'status'          => 'active',
        'featured'        => true,
        'icon'            => 'heart',
        'execution_mode'  => 'server_app',
        'slugs'           => [
            'id' => 'undangan-pernikahan-digital',
            'en' => 'digital-wedding-invitation',
        ],
        'schema_category' => 'DesignApplication',
        'js_module'       => 'assets/js/tools/wedding-invitation-maker.js',
        'vendor_scripts'  => ['assets/vendor/qrcode.min.js'],
        'view_partial'    => 'views/tools/wedding-invitation-maker.php',
        'related_tools'   => ['qr-whatsapp-generator', 'simple-invoice-generator', 'image-compressor'],
        'workflow_next'   => [
            [
                'tool_id' => 'qr-whatsapp-generator',
                'label'   => [
                    'id' => 'Buat QR Code & link WhatsApp tambahan untuk panitia acara',
                    'en' => 'Create extra QR codes & WhatsApp links for event staff',
                ],
            ],
            [
                'tool_id' => 'image-compressor',
                'label'   => [
                    'id' => 'Kompres foto prewedding Anda ke WebP sebelum diunggah',
                    'en' => 'Compress pre-wedding photos to WebP before uploading',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2026-12-25',
        'date_modified'   => '2026-12-25',
        'card'            => [
            'id' => [
                'name'     => 'Undangan Pernikahan Digital',
                'tagline'  => 'Buat undangan web elegan dengan 5 tema custom, musik, galeri, RSVP, amplop digital, & kamera disposable tamu.',
                'keywords' => ['undangan pernikahan digital', 'undangan online gratis', 'website pernikahan', 'rsvp nikah', 'kamera disposable'],
            ],
            'en' => [
                'name'     => 'Digital Wedding Invitation',
                'tagline'  => 'Build elegant web wedding invites with 5 custom themes, music, gallery, RSVP, digital gift, & disposable guest camera.',
                'keywords' => ['digital wedding invitation', 'online wedding invite', 'wedding website', 'rsvp', 'disposable camera'],
            ],
        ],
    ],

    'ai-art-photo-shield' => [
        'id'              => 'ai-art-photo-shield',
        'category'        => 'image-media',
        'status'          => 'active',
        'featured'        => true,
        'icon'            => 'shield-check',
        'execution_mode'  => 'client',
        'slugs'           => [
            'id' => 'pelindung-karya-foto-ai',
            'en' => 'ai-art-photo-protector',
        ],
        'schema_category' => 'MultimediaApplication',
        'js_module'       => 'assets/js/tools/ai-art-photo-shield.js',
        'vendor_scripts'  => ['assets/vendor/jspdf.umd.min.js', 'assets/vendor/qrcode.min.js'],
        'view_partial'    => 'views/tools/ai-art-photo-shield.php',
        'related_tools'   => ['image-compressor', 'qr-whatsapp-generator', 'password-hash-generator'],
        'workflow_next'   => [
            [
                'tool_id' => 'qr-whatsapp-generator',
                'label'   => [
                    'id' => 'Buat QR Code portofolio atau tanda verifikasi karya Anda',
                    'en' => 'Create a QR code linking to your protected portfolio',
                ],
            ],
            [
                'tool_id' => 'image-compressor',
                'label'   => [
                    'id' => 'Ubah ukuran aset gambar biasa lainnya ke format WebP',
                    'en' => 'Resize and convert regular web assets to WebP',
                ],
            ],
        ],
        'cta_teknotama'   => null,
        'date_published'  => '2027-01-02',
        'date_modified'   => '2027-01-02',
        'card'            => [
            'id' => [
                'name'     => 'TeknoShield — Pelindung Karya & Foto dari AI',
                'tagline'  => 'Lindungi lukisan & foto pribadi dari AI: cloak neural WebGPU lokal, invisible watermark tahan kompresi, & tag Do-Not-Train.',
                'keywords' => ['pelindung karya ai', 'anti ai art', 'anti deepfake foto', 'invisible watermark', 'glaze alternatif web', 'do not train'],
            ],
            'en' => [
                'name'     => 'TeknoShield — AI Art & Photo Protector',
                'tagline'  => 'Protect digital art & personal photos from AI: local WebGPU neural cloak, compression-proof invisible watermark, & Do-Not-Train tags.',
                'keywords' => ['ai art protector', 'anti ai cloak', 'photo deepfake shield', 'invisible watermark', 'do not train xmp', 'anti scraping'],
            ],
        ],
    ],
];
