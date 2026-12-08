<?php
/**
 * Editorial Content & FAQs (ID/EN): DNS & SSL Checker (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Cek DNS Domain & Masa Aktif SSL Gratis | TeknoTools',
        'seo_description' => 'Periksa record DNS (A, AAAA, MX, TXT, NS, CNAME, CAA), status email SPF/DMARC, dan tanggal kedaluwarsa sertifikat SSL HTTPS domain secara instan.',
        'h1'              => 'Cek Record DNS &amp; Sertifikat SSL Domain',
        'lead'            => 'Audit propagasi DNS (A, MX, TXT, NS, CAA), deteksi kesiapan keamanan email SPF/DMARC, dan periksa detail penerbit serta sisa masa aktif sertifikat SSL HTTPS port 443.',
        'how_it_works'    => [
            [
                'title' => 'Masukkan Nama Domain Publik',
                'body'  => 'Ketik nama domain seperti teknotama.com (tanpa perlu menulis port khusus) lalu klik tombol Cek DNS & SSL.',
            ],
            [
                'title' => 'Lihat Kesehatan SSL & Keamanan Email',
                'body'  => 'Kartu teratas langsung menampilkan status validitas SSL, CA penerbit, daftar domain SAN, sisa hari aktif, serta keberadaan record SPF dan DMARC.',
            ],
            [
                'title' => 'Audit Tabel DNS & Salin Laporan',
                'body'  => 'Periksa seluruh record A, AAAA, CNAME, MX, NS, TXT, dan CAA beserta nilai TTL-nya, lalu salin laporan ringkas ke tim IT Anda.',
            ],
        ],
        'privacy_note'    => 'Karena browser tidak diizinkan membuka soket DNS/TLS mentah, pemeriksaan ini dijalankan lewat micro-API ringan berproteksi anti-SSRF yang tidak menyimpan riwayat domain yang Anda cari.',
        'use_cases'       => [
            [
                'title' => 'Mencegah Downtime Website Akibat SSL Kadaluarsa',
                'body'  => 'Pantau sisa hari berlaku sertifikat SSL dan kecocokan Subject Alt Name (SAN) sebelum pengunjung disambut peringatan keamanan browser.',
            ],
            [
                'title' => 'Verifikasi Migrasi Email Bisnis & Anti-Spoofing',
                'body'  => 'Pastikan record MX sudah mengarah ke mail server yang benar dan TXT SPF serta _dmarc telah aktif agar email kantor tidak masuk folder spam.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Data DNS apa saja yang diperiksa oleh alat ini?',
                'a' => 'Alat ini membaca record A, AAAA (IPv6), CNAME, MX (mail server), NS (nameserver), TXT (termasuk deteksi otomatis SPF), CAA, serta record TXT pada subdomain _dmarc.',
            ],
            [
                'q' => 'Mengapa hasil pemeriksaan dapat bertahan selama 2 menit?',
                'a' => 'Untuk menjaga kecepatan dan mencegah beban berlebih saat pemeriksaan berulang, hasil lookup valid disimpan dalam cache singkat selama 120 detik.',
            ],
            [
                'q' => 'Mengapa alamat IP lokal atau domain .internal ditolak?',
                'a' => 'Demi keamanan jaringan, sistem memblokir alamat IP langsung, localhost, jaringan privat, dan port selain 443 agar layanan hanya memeriksa domain publik yang sah.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Free DNS Record & SSL Expiry Checker | TeknoTools',
        'seo_description' => 'Inspect live A, AAAA, MX, TXT, NS, CNAME, and CAA DNS records, SPF/DMARC email authentication status, and HTTPS port 443 SSL certificate expiration dates.',
        'h1'              => 'Live DNS &amp; SSL Certificate Checker',
        'lead'            => 'Verify public DNS propagation, check SPF & DMARC email authentication records, and inspect TLS certificate issuer, SAN coverage, and remaining validity days.',
        'how_it_works'    => [
            [
                'title' => 'Enter a Public Domain Name',
                'body'  => 'Type a root domain or subdomain (such as teknotama.com) and trigger a live inspection.',
            ],
            [
                'title' => 'Inspect TLS Certificate & Email Health',
                'body'  => 'Immediately review SSL trust status, Certificate Authority issuer, remaining days before expiry, and SPF/DMARC configuration.',
            ],
            [
                'title' => 'Review Full DNS Tables & Copy Report',
                'body'  => 'Check every A, AAAA, CNAME, MX, NS, TXT, and CAA entry with TTL values and copy a plain-text diagnostic summary.',
            ],
        ],
        'privacy_note'    => 'Browsers cannot open raw DNS or TLS sockets directly, so this utility performs a live lookup via our SSRF-hardened PHP micro-API without logging user search histories.',
        'use_cases'       => [
            [
                'title' => 'Preventing Unexpected HTTPS Outages',
                'body'  => 'Confirm SSL auto-renewal succeeded by inspecting valid-to dates, certificate chain trust, and covered SAN hostnames.',
            ],
            [
                'title' => 'Troubleshooting Email Deliverability & Migrations',
                'body'  => 'Confirm MX priority targets, TXT SPF policies, and _dmarc enforcement tags right after DNS changes.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Which DNS record types are queried?',
                'a' => 'The checker queries A, AAAA, CNAME, MX, NS, TXT, CAA, and _dmarc TXT entries and automatically flags whether SPF and DMARC policies exist.',
            ],
            [
                'q' => 'How does the SSL certificate inspection work?',
                'a' => 'After resolving your domain to a verified public IP address, the backend connects over TLS SNI on port 443 to parse the certificate chain and expiration window.',
            ],
            [
                'q' => 'Why are IP literals and private domains blocked?',
                'a' => 'Strict input validation and private IP filtering protect our shared infrastructure against SSRF abuse while keeping diagnostics focused on public domains.',
            ],
        ],
    ],
];
