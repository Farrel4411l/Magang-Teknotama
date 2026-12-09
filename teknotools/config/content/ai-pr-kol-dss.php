<?php
/**
 * Editorial Content & FAQs (ID/EN): AI PR & KOL Specialist DSS (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'AI PR & KOL Strategist: Audit Krisis Brand | TeknoTools',
        'seo_description' => 'Audit sentimen opini publik brand secara real-time, hitung skor krisis Coombs SCCT, temukan kreator aktif, & simulasi anggaran kampanye KOL dengan AI.',
        'h1'              => 'AI PR & KOL Strategist — Audit Krisis & Kampanye',
        'lead'            => 'Diagnosis opini publik real-time dari berita Indonesia, YouTube, Instagram & ulasan pengguna menjadi skor Crisis Index (0–100), brief strategis berbasis Coombs SCCT, daftar kreator aktif, dan simulasi budget KOL terkalibrasi.',
        'how_it_works'    => [
            [
                'title' => 'Pilih Mode & Masukkan Nama Brand / Skenario Krisis',
                'body'  => 'Jalankan Mode Live untuk menarik pemberitaan & ulasan video terbaru brand Anda, pilih Studi Kasus Preset, atau tempel data Voice of Customer (VoC) internal.',
            ],
            [
                'title' => 'Tinjau Brand Health, Matrix ABSA, & Brief Coombs SCCT',
                'body'  => 'Sistem memetakan polaritas sentimen, 5 dimensi aspek keluhan (ABSA), skor PR Crisis Index 0–100, serta menyusun brief konten kreator berbasis literatur komunikasi krisis.',
            ],
            [
                'title' => 'Pilih Roster KOL, Simulasikan Anggaran, & Export Dossier',
                'body'  => 'Bandingkan kreator aktif dengan rekomendasi roster terkalibrasi Brand Safety, geser slider budget untuk melihat proyeksi CPM/CPE instan, lalu unduh laporan Markdown/JSON atau cetak PDF.',
            ],
        ],
        'privacy_note'    => 'Pemrosesan AI, scraping opini publik terbuka, & model ML anggaran berjalan lewat gateway micro-API terproteksi HMAC dan pembatasan trafik per IP tanpa menyimpan riwayat riset brand maupun akun media sosial pengguna.',
        'use_cases'       => [
            [
                'title' => 'Respon Cepat Ketika Isu Viral atau Krisis Kepercayaan Muncul',
                'body'  => 'Tim PR & brand manager segera mengetahui apakah sentimen negatif berada di level aman atau sudah memicu postur Rebuild / Apology 5R lengkap dengan sudut edukasi kreator yang objektif.',
            ],
            [
                'title' => 'Perencanaan Kampanye KOL & Alokasi Budget Macro–Nano Berbasis Data',
                'body'  => 'Agensi maupun UMKM dapat mencocokkan niche industri brand secara otomatis serta mensimulasikan pembagian porsi Macro, Micro, dan Nano influencer agar CPM dan engagement lebih efisien.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Dari mana saja sumber opini publik diambil pada Mode Live?',
                'a' => 'Mesin analitik menarik data diskusi publik terkini untuk kata kunci brand dari Google News Indonesia, ulasan video YouTube Indonesia, postingan hashtag Instagram, serta ulasan Google Play Store jika kata kunci merujuk pada aplikasi seluler.',
            ],
            [
                'q' => 'Bagaimana PR Crisis Severity Index (0–100) dihitung?',
                'a' => 'Indeks dihitung dari rasio postingan bersentimen negatif, tingkat keparahan kata kunci risiko reputasi (seperti hoaks, boikot, penipuan, error, atau keluhan keamanan), serta polaritas sentimen agregat.',
            ],
            [
                'q' => 'Apakah menggeser slider anggaran akan mengulang proses scraping dan memakan waktu lama?',
                'a' => 'Tidak. Slider simulasi anggaran memanggil endpoint perhitungan terpisah berbasis XGBoost dan rate-card pasar Indonesia tanpa melakukan scraping atau pemanggilan ulang LLM sehingga responsnya instan.',
            ],
            [
                'q' => 'Mengapa pencarian berulang pada brand populer tampil jauh lebih cepat?',
                'a' => 'Hasil audit untuk kata kunci dan parameter anggaran yang sama disimpan dalam TTL cache sementara selama 20 menit agar kuota analitik hemat dan respons berikutnya selesai dalam hitungan milidetik.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'AI PR & KOL Strategist: Brand Crisis Audit | TeknoTools',
        'seo_description' => 'Audit real-time Indonesian brand sentiment, calculate Coombs SCCT crisis severity scores, discover active creators, & simulate KOL budgets using AI.',
        'h1'              => 'AI PR & KOL Strategist — Brand Crisis & Campaign Hub',
        'lead'            => 'Transform live Indonesian news, YouTube reviews, social hashtags, and user feedback into a 0–100 Crisis Index, Coombs SCCT creative brief, active creator discovery, and calibrated KOL budget plan.',
        'how_it_works'    => [
            [
                'title' => 'Select Audit Mode & Enter Your Brand or Crisis Preset',
                'body'  => 'Run Live Multi-Source Mode for fresh Indonesian media & social signals, load a curated Crisis Case Study, or paste internal Voice of Customer (VoC) tickets.',
            ],
            [
                'title' => 'Inspect Brand Health, 5-Aspect ABSA, & SCCT Brief',
                'body'  => 'Review the PR Crisis Severity gauge (0–100), sentiment distribution bars, five-dimension ABSA breakdown, and AI-grounded campaign storyline tailored to current issues.',
            ],
            [
                'title' => 'Explore KOL Roster, Tune Budget Slider, & Export Dossier',
                'body'  => 'Compare discovered live creators alongside safety-vetted benchmark KOL tiers, test budget allocations in real time, and export clean Markdown, JSON, or print-ready PDF briefs.',
            ],
        ],
        'privacy_note'    => 'Public web aggregation, NLP crisis scoring, and LLM strategy synthesis run via an HMAC-signed, IP-rate-limited PHP micro-API gateway without storing user search histories or private credentials.',
        'use_cases'       => [
            [
                'title' => 'Rapid PR Crisis Triage & Fact-Check Creator Briefs',
                'body'  => 'Quickly verify whether viral negative chatter requires simple monitoring or a Coombs SCCT Rebuild posture backed by credible fact-checking creators.',
            ],
            [
                'title' => 'Data-Driven KOL Tier Allocation & CPM/CPE Forecasting',
                'body'  => 'Match Indonesian brands to the right sector automatically and test how shifting budget between Macro, Micro, and Nano creators impacts projected reach and engagement.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Which public sources power Live Multi-Source brand audits?',
                'a' => 'When running a live keyword audit, the analytics service aggregates recent Indonesian signals from Google News ID, YouTube reviews and creators, Instagram hashtag posts, and Google Play Store app reviews when relevant.',
            ],
            [
                'q' => 'What frameworks guide the generated AI PR & KOL Brief?',
                'a' => 'The retrieval layer matches brand sentiment and triggered risk signals against 12 crisis communication and persuasion frameworks including Coombs SCCT postures, 5R Corporate Apology, Cialdini principles, PAS, and AIDA.',
            ],
            [
                'q' => 'Does adjusting the interactive budget slider trigger a full re-scrape?',
                'a' => 'No. Budget simulation runs exclusively against the calibrated rate-card and XGBoost forecasting endpoint without re-scraping web sources or re-running LLM inference.',
            ],
            [
                'q' => 'Why are nonsense or fictitious keywords rejected with an error?',
                'a' => 'The system enforces an anti-fabrication guardrail: if zero verifiable public mentions are returned across news, video, and social channels, it returns an explicit empty-data notice instead of inventing synthetic metrics.',
            ],
        ],
    ],
];
