<?php
/**
 * Editorial Content & FAQs (ID/EN): Tool #12 — Digital Wedding Invitation Maker (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'Undangan Pernikahan Digital Gratis | TeknoTools',
        'seo_description' => 'Buat undangan pernikahan digital elegan gratis: 5 tema, custom warna & font, musik latar, galeri foto, RSVP, amplop digital, dan kamera momen tamu.',
        'h1'              => 'Pembuat Undangan Pernikahan Digital & Kamera Tamu',
        'lead'            => 'Rancang website undangan pernikahan elegan dalam hitungan menit tanpa keahlian desain. Pilih dari 5 tema siap pakai, modifikasi warna dan font sesuai selera, tambahkan musik romantis, galeri foto, amplop digital, QR meja resepsi, RSVP & buku ucapan, serta fitur kamera film disposable untuk tamu.',
        'how_it_works'    => [
            [
                'title' => 'Pilih Tema, Modifikasi Warna & Susun Konten',
                'body'  => 'Edit profil kedua mempelai, jadwal Akad & Resepsi, tautan Google Maps, kisah cinta, dan rekening tanda kasih sambil memantau pratinjau langsung di bingkai ponsel. Draf tersimpan otomatis di browser Anda tanpa perlu login.',
            ],
            [
                'title' => 'Terbitkan Tautan Undangan Unik (/u/slug/)',
                'body'  => 'Masuk atau daftar akun TeknoTools gratis untuk menerbitkan 1 tautan undangan aktif, mengunggah foto sampul, mempelai, dan galeri WebP teroptimasi, serta mengatur privasi tamu.',
            ],
            [
                'title' => 'Bagikan ke Tamu, Terima RSVP & Foto Disposable',
                'body'  => 'Buat tautan personal (?to=Nama+Tamu) dan pesan WhatsApp massal secara instan, unduh QR Code meja resepsi, pantau konfirmasi hadir, dan moderasi dinding foto Polaroid dari tamu Anda.',
            ],
        ],
        'privacy_note'    => 'Draf suntingan disimpan lokal di browser Anda (localStorage). Saat Anda menekan Terbitkan, data undangan, ucapan RSVP, serta foto galeri/kamera tamu (divalidasi MIME dan di-re-encode ulang via GD ke WebP aman) disimpan di server TeknoTools (/teknotools/u/<slug>/). Seluruh halaman undangan pribadi dilindungi header X-Robots-Tag: noindex, nofollow, bebas iklan AdSense, dan dapat dihapus permanen oleh pemiliknya kapan saja.',
        'use_cases'       => [
            [
                'title' => 'Pasangan Pengantin yang Ingin Desain Custom Tanpa Vendor Mahal',
                'body'  => 'Ubah palet warna tema Kraton Jawa, Botanical Sage, Editorial Minimal, Midnight Gold, atau Blossom Pastel secara bebas lengkap dengan daftar tamu WhatsApp otomatis.',
            ],
            [
                'title' => 'Resepsi Modern dengan Dinding Foto Polaroid Interaktif',
                'body'  => 'Cetak QR Code undangan untuk meja resepsi agar tamu dapat memotret momen langsung dari kamera ponsel dengan filter film retro dan stempel tanggal vintage.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Apakah saya bisa mencoba dan mengedit undangan tanpa login?',
                'a' => 'Ya. Anda dapat memilih tema, mengubah warna, font, nama mempelai, jadwal acara, dan melihat pratinjau langsung di layar ponsel tanpa login (draf tersimpan di localStorage browser). Login gratis hanya diperlukan saat menerbitkan tautan publik /teknotools/u/nama-pasangan/ dan mengunggah foto.',
            ],
            [
                'q' => 'Berapa kuota undangan dan foto untuk akun gratis vs Pro?',
                'a' => 'Setiap akun gratis mendapatkan 1 undangan aktif selamanya dengan kapasitas hingga 6 foto galeri dan 10 jepretan Kamera Momen Tamu. Paket TeknoTools Pro meningkatkan batas menjadi 10 undangan aktif, 24 foto galeri, 40 foto kamera tamu, serta opsi menyembunyikan teks kredit footer.',
            ],
            [
                'q' => 'Apakah halaman undangan pernikahan saya muncul di Google atau menampilkan iklan?',
                'a' => 'Tidak. Seluruh halaman undangan live di /teknotools/u/<slug>/ secara tegas diberi meta & header noindex, nofollow serta tidak memuat skrip iklan Google AdSense agar privasi dan kenyamanan tamu terjaga.',
            ],
            [
                'q' => 'Bagaimana cara mempersonalisasi nama tamu pada tautan undangan?',
                'a' => 'Gunakan tab Bagikan & Tamu untuk menempelkan daftar nama tamu (satu baris per nama). Sistem otomatis membuat tautan khusus ?to=Nama+Tamu lengkap dengan tombol kirim langsung ke WhatsApp.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'Free Digital Wedding Invitation Maker | TeknoTools',
        'seo_description' => 'Create elegant digital wedding invitations for free: 5 themes, custom colors & fonts, background music, gallery, RSVP, digital gift, and guest camera.',
        'h1'              => 'Digital Wedding Invitation Maker & Guest Camera',
        'lead'            => 'Design an elegant web wedding invitation in minutes with zero design skills required. Pick from 5 curated themes, customize colors and typography, add romantic background music, photo gallery, digital gift details, reception QR code, RSVP & wishes, and a retro disposable guest camera.',
        'how_it_works'    => [
            [
                'title' => 'Choose a Theme, Customize Style & Fill Details',
                'body'  => 'Edit couple profiles, ceremony and reception schedules, Google Maps links, love story timeline, and digital gift accounts while previewing live in a mobile frame. Drafts auto-save locally with no login required.',
            ],
            [
                'title' => 'Publish Your Unique Link (/u/slug/)',
                'body'  => 'Sign in or create a free TeknoTools account to publish 1 active invitation URL, upload GD-sanitized WebP cover, couple, and gallery photos, and unlock owner moderation.',
            ],
            [
                'title' => 'Share with Guests, Collect RSVPs & Disposable Photos',
                'body'  => 'Generate personalized guest links (?to=Guest+Name) and WhatsApp invite messages in bulk, download a reception QR code, review RSVPs, and moderate the Polaroid guest photo wall.',
            ],
        ],
        'privacy_note'    => 'Editing drafts stay locally in your browser (localStorage). When you publish, invitation details, RSVP wishes, and MIME-checked/GD-re-encoded WebP photos are saved on the TeknoTools server for /teknotools/u/<slug>/. Every live invitation page enforces X-Robots-Tag: noindex, nofollow, loads zero AdSense scripts, and can be permanently deleted by its owner anytime.',
        'use_cases'       => [
            [
                'title' => 'Couples Wanting Custom Styling Without Heavy Vendor Costs',
                'body'  => 'Fine-tune Javanese Royal, Botanical Sage, Editorial Minimal, Midnight Gold, or Blossom Pastel themes with personalized colors, fonts, and instant WhatsApp guest links.',
            ],
            [
                'title' => 'Modern Receptions with an Interactive Polaroid Photo Wall',
                'body'  => 'Place the downloadable QR code on reception tables so guests can snap candid moments using retro film filters and vintage date stamps right from their phones.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Can I customize and preview my wedding invitation without logging in?',
                'a' => 'Yes. You can switch themes, edit colors, fonts, couple details, schedules, and view the live mobile preview freely without an account (drafts persist in localStorage). A free login is only required when publishing your live link under /teknotools/u/your-slug/ and uploading photos.',
            ],
            [
                'q' => 'What is included in the Free plan versus TeknoTools Pro?',
                'a' => 'Every free account includes 1 active published invitation with up to 6 gallery photos and 10 Disposable Guest Camera shots. TeknoTools Pro unlocks up to 10 invitations, 24 gallery photos, 40 guest camera shots, and the option to hide footer branding.',
            ],
            [
                'q' => 'Will my live wedding invitation be indexed by Google or show ads?',
                'a' => 'No. Every live invitation served under /teknotools/u/<slug>/ sends noindex, nofollow headers and loads zero AdSense advertising scripts to protect guest privacy and keep the celebration elegant.',
            ],
            [
                'q' => 'How do I personalize the guest name on each shared link?',
                'a' => 'Open the Share & Guests tab and paste one guest name per line. The builder automatically generates unique ?to=Guest+Name URLs paired with one-click WhatsApp share buttons.',
            ],
        ],
    ],
];
