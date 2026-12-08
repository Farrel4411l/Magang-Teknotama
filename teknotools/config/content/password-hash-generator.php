<?php
/**
 * Editorial Content & FAQs (ID/EN): Password & Hash Generator (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Generator Password Kuat & Hash SHA-256 | TeknoTools',
        'seo_description' => 'Buat kata sandi acak kriptografis lewat Web Crypto API tanpa disimpan di server, serta hitung checksum MD5, SHA-256, dan SHA-512 dari teks maupun file.',
        'h1'              => 'Generator Password Kuat &amp; Hash Kriptografi',
        'lead'            => 'Hasilkan kata sandi entropi tinggi dengan CSPRNG browser (crypto.getRandomValues) serta verifikasi integritas checksum SHA-256, SHA-512, dan MD5 secara lokal.',
        'how_it_works'    => [
            [
                'title' => 'Tentukan Panjang & Jenis Karakter Sandi',
                'body'  => 'Atur panjang 8–64 karakter, pilih huruf besar/kecil/angka/simbol, dan aktifkan filter anti-karakter mirip bila sandi perlu diketik manual.',
            ],
            [
                'title' => 'Periksa Nilai Entropi & Buat Hingga 10 Sekaligus',
                'body'  => 'Gunakan indikator bits entropi untuk memastikan kekuatan kata sandi memenuhi standar keamanan akun admin, database, maupun server.',
            ],
            [
                'title' => 'Hitung & Bandingkan Checksum Teks atau File Lokal',
                'body'  => 'Buka tab Hash untuk menghitung SHA-256/384/512 dan MD5 dari teks atau file ISO/installer lokal lalu cocokkan otomatis dengan checksum resmi.',
            ],
        ],
        'privacy_note'    => 'Seluruh pembangkitan sandi menggunakan sumber keacakan perangkat keras crypto.getRandomValues() di browser Anda sendiri dan tidak pernah dicatat di log maupun server mana pun.',
        'use_cases'       => [
            [
                'title' => 'Membuat Kredensial Admin Server & Router',
                'body'  => 'Hasilkan kata sandi acak 20+ karakter untuk akun root server, database MySQL, portal cPanel, maupun perangkat router dan firewall.',
            ],
            [
                'title' => 'Memverifikasi Keaslian Checksum File Unduhan',
                'body'  => 'Bandingkan hash SHA-256 file ISO Linux atau arsip software lokal dengan hash resmi penerbit agar aman dari kerusakan unduhan maupun sisipan berbahaya.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Apakah generator ini memakai Math.random() yang mudah ditebak?',
                'a' => 'Tidak. Alat ini wajib memakai window.crypto.getRandomValues() (CSPRNG standar Web Crypto API) dengan rejection sampling agar distribusi tiap karakter bebas bias.',
            ],
            [
                'q' => 'Berapa panjang password yang aman untuk akun penting saat ini?',
                'a' => 'Untuk akun admin, email bisnis, atau server produksi, disarankan minimal 16 karakter kombinasi huruf besar, kecil, angka, dan simbol (~95–105 bits entropi).',
            ],
            [
                'q' => 'Apakah hash MD5 masih aman untuk menyimpan password di database?',
                'a' => 'Tidak. MD5 hanya cocok untuk mengecek integritas file (checksum non-kriptografis). Untuk penyimpanan password aplikasi web, gunakan algoritma khusus seperti bcrypt atau Argon2id.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Strong Password & SHA-256 Hash Generator | TeknoTools',
        'seo_description' => 'Generate cryptographically random passwords locally with Web Crypto API and compute MD5, SHA-256, SHA-384, or SHA-512 file checksums without uploads.',
        'h1'              => 'Cryptographic Password &amp; Hash Generator',
        'lead'            => 'Create high-entropy passwords powered by browser CSPRNG (crypto.getRandomValues) and verify SHA-256, SHA-512, and MD5 checksums offline.',
        'how_it_works'    => [
            [
                'title' => 'Configure Length & Character Sets',
                'body'  => 'Pick 8–64 characters, toggle uppercase, lowercase, digits, and symbols, and optionally exclude ambiguous lookalike characters (0/O/l/1).',
            ],
            [
                'title' => 'Review Entropy Bits & Copy Securely',
                'body'  => 'Verify the calculated bit entropy strength and copy individual passwords or batch-generate up to 10 credentials at once.',
            ],
            [
                'title' => 'Compute & Compare Local File Checksums',
                'body'  => 'Switch to the Hash tab to calculate MD5 and SHA-256/384/512 digests on any text string or local file and verify against an expected checksum.',
            ],
        ],
        'privacy_note'    => 'Passwords and hashes are computed inside your browser using native Web Crypto CSPRNG hardware entropy. Nothing is ever logged, cached, or transmitted.',
        'use_cases'       => [
            [
                'title' => 'Provisioning Server & Cloud Credentials',
                'body'  => 'Produce 20+ character zero-bias secrets for SSH accounts, database users, firewall logins, and API keys.',
            ],
            [
                'title' => 'Verifying Downloaded Installer Integrity',
                'body'  => 'Drop a local archive or OS image into the file hasher and paste the publisher SHA-256 checksum to confirm zero tampering.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Does this password generator use Math.random()?',
                'a' => 'No. It strictly uses window.crypto.getRandomValues() with modulo-bias rejection sampling so every character selection is cryptographically unpredictable.',
            ],
            [
                'q' => 'How many characters should a strong password have?',
                'a' => 'We recommend at least 16 mixed characters (~100 bits of entropy) for critical work emails, hosting accounts, and server administration.',
            ],
            [
                'q' => 'Why is MD5 included alongside SHA-256?',
                'a' => 'MD5 remains widely used by legacy software mirrors for quick file integrity checks, though SHA-256 or SHA-512 should always be preferred for security verification.',
            ],
        ],
    ],
];
