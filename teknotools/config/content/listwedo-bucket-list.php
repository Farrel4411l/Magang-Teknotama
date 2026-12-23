<?php
/**
 * Editorial Content & FAQs (ID/EN): ListWeDo — Personal Bucket List & Life Quest RPG (PHP 8.3-strict)
 */
return [
    'id' => [
        'seo_title'       => 'ListWeDo — Bucket List & Life Quest RPG Gratis | TeknoTools',
        'seo_description' => 'Kelola bucket list personal dengan mode Life Quest RPG: Main & Side Quest, XP, level, streak harian, Fokus Hari Ini, dan achievement lokal di browser.',
        'h1'              => 'ListWeDo — Bucket List & Life Quest RPG',
        'lead'            => 'Setiap daftar punya cerita untuk dijalani. Susun target hidup sebagai Main Quest & Side Quest per tahun, raih XP, naik level, jaga streak harian, pilih Fokus Hari Ini, dan buka achievement—100% lokal di browser tanpa login.',
        'how_it_works'    => [
            [
                'title' => 'Buat Main Quest & Pecah Menjadi Side Quest',
                'body'  => 'Tentukan judul target, kategori, tahun target, ukuran Main Quest (50–400 XP), serta ukuran Side Quest (10–50 XP) dengan satu langkah kecil per baris.',
            ],
            [
                'title' => 'Pilih Fokus Hari Ini & Jaga Streak Harian',
                'body'  => 'Pilih hingga 5 Side Quest ke tab Hari Ini untuk bonus +10 XP saat semua tuntas. Selesaikan minimal 1 quest per hari untuk membangun streak dengan 1 hari aman per minggu.',
            ],
            [
                'title' => 'Refleksi "What You Learn", Naik Level & Backup JSON',
                'body'  => 'Tulis catatan pelajaran saat menuntaskan Main Quest untuk membuka achievement refleksi. Ekspor cadangan JSON kapan saja agar data lokal tetap aman saat ganti perangkat.',
            ],
        ],
        'privacy_note'    => 'Seluruh target bucket list, XP, level, streak, catatan refleksi, dan achievement disimpan 100% di localStorage browser Anda tanpa akun, tanpa server eksternal, dan tanpa upload cloud. Gunakan tombol Export/Import JSON di tab Profil untuk mencadangkan data secara mandiri.',
        'use_cases'       => [
            [
                'title' => 'Resolusi Tahunan yang Terukur dengan Gamifikasi',
                'body'  => 'Pecah target besar tahunan seperti belajar bahasa baru atau maraton menjadi Side Quest kecil yang memberi XP dan progres level nyata setiap hari.',
            ],
            [
                'title' => 'Perencanaan Fokus Harian Tanpa Registrasi',
                'body'  => 'Saring hingga 5 langkah prioritas ke panel Fokus Hari Ini dan lihat kembali saran fokus kemarin yang belum selesai setiap pagi.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'Bagaimana perhitungan XP dan kenaikan level di ListWeDo?',
                'a' => 'Side Quest memberi 10/25/50 XP (Kecil/Sedang/Besar) hingga maksimal 10 Side Quest per Main Quest, dengan bonus streak +5% tiap kelipatan 7 hari (maks +20%). Main Quest memberi bonus 50/100/200/400 XP (Kecil/Sedang/Besar/Epic). Biaya tiap level dihitung dengan rumus round(50 × level^1.5) XP.',
            ],
            [
                'q' => 'Apa fungsi 1 hari aman per minggu pada streak dan batas 50 XP cepat?',
                'a' => 'Jika Anda melewatkan 1 hari (selisih 2 hari kalender), streak kunjungan maupun quest tetap aman sekali dalam seminggu (dimulai Senin). Selain itu, Side Quest yang dibuat lalu langsung diselesaikan dalam 5 menit berbagi batas 50 XP per hari agar progres tetap seimbang.',
            ],
            [
                'q' => 'Berapa banyak Side Quest yang bisa masuk ke Fokus Hari Ini?',
                'a' => 'Maksimal 5 Side Quest aktif dapat dipilih ke Fokus Hari Ini. Jika semua fokus hari ini diselesaikan, Anda memperoleh bonus +10 XP satu kali per hari.',
            ],
            [
                'q' => 'Apakah data bucket list saya hilang jika berganti perangkat?',
                'a' => 'Karena versi ini berjalan 100% di browser (localStorage) tanpa cloud Supabase, data hanya ada di perangkat tempat Anda menulis. Gunakan fitur Export JSON dan Import JSON di tab Profil & Pencapaian untuk memindahkan atau mencadangkan progres Anda.',
            ],
        ],
    ],

    'en' => [
        'seo_title'       => 'ListWeDo — Personal Bucket List & RPG Quests | TeknoTools',
        'seo_description' => 'Organize your personal bucket list with Life Quest RPG mode: Main & Side Quests, XP, levels, daily streaks, Today Focus, and achievements in your browser.',
        'h1'              => 'ListWeDo — Personal Bucket List & Life Quest RPG',
        'lead'            => 'Every list has a story to live. Turn yearly goals into Main & Side Quests, earn XP, level up, keep daily streaks alive, plan Today’s Focus, and unlock achievements—100% local in your browser with no signup.',
        'how_it_works'    => [
            [
                'title' => 'Create Main Quests & Break Down Side Quests',
                'body'  => 'Set a goal title, category, target year, Main Quest XP size (50–400 XP), and Side Quest size (10–50 XP) with one small action step per line.',
            ],
            [
                'title' => 'Pick Today’s Focus & Build Daily Streaks',
                'body'  => 'Select up to 5 Side Quests for Today’s Focus to earn a +10 XP completion bonus. Finish at least one quest daily to grow your streak with 1 weekly safety day.',
            ],
            [
                'title' => 'Record Reflections, Level Up & Backup JSON',
                'body'  => 'Write what you learned when completing a Main Quest to unlock reflection achievements. Export a JSON backup anytime to move or safeguard your progress.',
            ],
        ],
        'privacy_note'    => 'All bucket list quests, XP, levels, streaks, reflections, and achievements stay 100% inside your browser localStorage with zero accounts, zero external servers, and zero cloud uploads. Use Export/Import JSON in the Profile tab to back up your data.',
        'use_cases'       => [
            [
                'title' => 'Gamified Annual Goal Tracking',
                'body'  => 'Break ambitious yearly goals—travel, career milestones, health, or learning—into small Side Quests that reward XP and visible level progress.',
            ],
            [
                'title' => 'Frictionless Daily Focus Planning',
                'body'  => 'Curate up to 5 concrete Side Quests into Today’s Focus and review unfinished suggestions carried over from yesterday without logging in.',
            ],
        ],
        'faqs'            => [
            [
                'q' => 'How do XP rewards and leveling work in ListWeDo?',
                'a' => 'Side Quests award 10/25/50 XP (Small/Medium/Large) up to 10 XP-earning Side Quests per Main Quest, boosted by +5% per 7-day quest streak (capped at +20%). Main Quests grant 50/100/200/400 XP. Each level requires round(50 × level^1.5) XP.',
            ],
            [
                'q' => 'How do the weekly safety day and 50 XP quick-complete cap work?',
                'a' => 'If you miss exactly one day (a 2-day calendar gap), your quest and login streaks are preserved once per week (starting Monday). Side Quests created and completed within 5 minutes share a 50 XP daily cap to keep progress balanced.',
            ],
            [
                'q' => 'How many Side Quests can I add to Today’s Focus?',
                'a' => 'You can select up to 5 Side Quests for Today’s Focus. Completing every selected focus quest awards a +10 XP daily bonus once per day.',
            ],
            [
                'q' => 'Can I back up or transfer my bucket list between devices?',
                'a' => 'Yes. Since this personal edition runs 100% in browser localStorage with no Supabase cloud backend, use the Export JSON and Import JSON buttons in the Profile & Achievements tab to save or restore your progress.',
            ],
        ],
    ],
];
