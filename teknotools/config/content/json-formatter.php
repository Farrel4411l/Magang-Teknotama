<?php
/**
 * Editorial Content & FAQs (ID/EN): JSON Formatter & Validator (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'JSON Formatter & Validator Online Cepat | TeknoTools',
        'seo_description' => 'Rapikan, minify, urutkan key A-Z, dan validasi sintaks JSON dengan deteksi baris error instan langsung di browser. Aman untuk payload API sensitif.',
        'h1'              => 'JSON Formatter &amp; Validator Online',
        'lead'            => 'Format payload JSON berantakan menjadi struktur rapi yang mudah dibaca, minify untuk produksi, urutkan key A–Z, dan temukan letak koma yang salah secara instan.',
        'how_it_works'    => [
            [
                'title' => 'Tempel Teks JSON atau Muat File .json',
                'body'  => 'Masukkan payload JSON mentah dari log API, Postman, atau unggah berkas .json lokal langsung ke panel editor kiri.',
            ],
            [
                'title' => 'Pilih Aksi Format, Minify, atau Urutkan Key',
                'body'  => 'Pilih indentasi 2 spasi, 4 spasi, atau Tab. Jika ada error sintaks, banner merah menunjukkan pesan beserta posisi baris dan kolomnya.',
            ],
            [
                'title' => 'Salin Hasil atau Unduh File .json Bersih',
                'body'  => 'Gunakan tombol Salin atau Unduh .json di panel kanan setelah validasi menyatakan struktur JSON 100% valid.',
            ],
        ],
        'privacy_note'    => 'Token API, respons webhook, maupun data pelanggan di dalam payload JSON Anda tidak pernah keluar dari tab browser. Seluruh parsing memakai JSON.parse() bawaan browser.',
        'use_cases'       => [
            [
                'title' => 'Debugging Webhook & API Backend',
                'body'  => 'Baca respons JSON satu baris dari log server dengan cepat serta bandingkan dua konfigurasi setelah mengurutkan seluruh key secara alfabetis.',
            ],
            [
                'title' => 'Validasi File Konfigurasi Sebelum Deploy',
                'body'  => 'Tangkap trailing comma, tanda kutip tunggal, atau kurung kurawal yang hilang sebelum file konfigurasi JSON diunggah ke server produksi.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Apakah aman menempelkan payload JSON berisi data sensitif di sini?',
                'a' => 'Aman, karena tidak ada pengiriman data ke backend mana pun. Semua proses validasi dan pemformatan berjalan offline di memori JavaScript browser Anda.',
            ],
            [
                'q' => 'Mengapa JSON saya gagal validasi padahal terlihat benar di JavaScript?',
                'a' => 'Standar JSON (RFC 8259) lebih ketat dari objek JavaScript: nama key wajib memakai tanda kutip ganda (") dan tidak boleh ada koma di elemen terakhir (trailing comma).',
            ],
            [
                'q' => 'Apa fungsi fitur Urutkan Key A-Z (Sort Keys)?',
                'a' => 'Fitur ini menyusun seluruh properti objek JSON secara alfabetis hingga ke level bersarang (nested), sehingga sangat mudah dibandingkan dengan tool diff.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'JSON Formatter & Validator — Privacy-First | TeknoTools',
        'seo_description' => 'Format, minify, sort keys alphabetically, and validate JSON syntax with instant error line diagnostics right inside your browser with zero uploads.',
        'h1'              => 'Online JSON Formatter &amp; Validator',
        'lead'            => 'Turn minified API payloads into readable indented JSON, compress for production, sort keys A–Z, and catch syntax errors locally.',
        'how_it_works'    => [
            [
                'title' => 'Paste Raw JSON or Load a Local .json File',
                'body'  => 'Drop JSON snippets from server logs or open a local .json file in the left editor pane.',
            ],
            [
                'title' => 'Format, Minify, or Sort Keys Alphabetically',
                'body'  => 'Choose 2 spaces, 4 spaces, or Tabs. Syntax errors display a clear banner pointing to the failing line and column.',
            ],
            [
                'title' => 'Copy Output or Download Clean .json',
                'body'  => 'Once validated, copy the clean JSON output with one click or download it directly as formatted.json.',
            ],
        ],
        'privacy_note'    => 'API keys, tokens, and customer payloads pasted here stay strictly inside your browser tab via native JSON.parse()—zero requests are made to any server.',
        'use_cases'       => [
            [
                'title' => 'Inspecting Minified Webhook Logs',
                'body'  => 'Quickly expand single-line production logs to inspect nested objects and arrays without exposing payload data online.',
            ],
            [
                'title' => 'Pre-Deployment Config Checks',
                'body'  => 'Spot trailing commas, single quotes, or unescaped characters before deploying package.json or app config files.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Is my JSON payload ever uploaded to your servers?',
                'a' => 'No. Parsing, validation, sorting, and formatting happen 100% locally inside your browser JavaScript engine.',
            ],
            [
                'q' => 'Why does valid JavaScript object syntax sometimes fail JSON validation?',
                'a' => 'Strict JSON (RFC 8259) requires double quotes around every property name and string, and disallows trailing commas or comments.',
            ],
            [
                'q' => 'When should I use Sort Keys A-Z?',
                'a' => 'Recursive key sorting standardizes property order across two JSON payloads, making manual inspection or file diffing much cleaner.',
            ],
        ],
    ],
];
