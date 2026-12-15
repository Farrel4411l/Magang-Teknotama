<?php
declare(strict_types=1);

return [
    'id' => [
        'seo_title'       => 'Simulasi Antrean Rumah Sakit & Poli | TeknoTools',
        'seo_description' => 'Simulasi antrean poliklinik rumah sakit (Poli Umum, Gigi, & Anak) dengan tiket atomik A/B/C, pemanggilan loket, dan tampilan real-time.',
        'h1'              => 'Simulasi Antrean Poliklinik Rumah Sakit',
        'subtitle'        => 'Ambil nomor antrean Poli Umum, Gigi, atau Anak dan pantau layar pemanggilan loket secara real-time.',
        'how_it_works'    => [
            'Masukkan nama pasien dan pilih poliklinik tujuan (Poli Umum, Gigi, atau Anak).',
            'Sistem menerbitkan nomor tiket berurut per poli (A-001, B-001, C-001) secara atomik.',
            'Petugas loket dapat memanggil pasien berikutnya per poliklinik dari panel Display & Loket.',
        ],
        'privacy_note'    => 'Data demo antrean pasien disimpan sementara di API TeknoTools tanpa data medis atau NIK.',
        'use_cases'       => [
            'Simulasi alur registrasi pasien dan display antrean poliklinik.',
            'Pengujian pemisahan antrean multi-poli berbasis file locking PHP.',
        ],
        'faqs' => [
            [
                'q' => 'Poliklinik apa saja yang tersedia di simulator ini?',
                'a' => 'Tersedia tiga poliklinik: Poli Umum (kode A), Poli Gigi (kode B), dan Poli Anak (kode C).',
            ],
            [
                'q' => 'Apakah nomor antrean bisa bentrok jika banyak pasien mendaftar bersamaan?',
                'a' => 'Tidak. Server menggunakan flock(LOCK_EX) sehingga setiap tiket diterbitkan berurut dan unik.',
            ],
            [
                'q' => 'Apakah tool ini menyimpan rekam medis pasien?',
                'a' => 'Tidak. Simulasi ini hanya memakai nama tampilan sementara tanpa data medis atau identitas resmi.',
            ],
        ],
    ],
    'en' => [
        'seo_title'       => 'Hospital Polyclinic Queue Simulator | TeknoTools',
        'seo_description' => 'Simulate a hospital polyclinic queue (General, Dental, & Pediatric) with atomic A/B/C tickets, counter calling, and live display board.',
        'h1'              => 'Hospital Polyclinic Queue Simulator',
        'subtitle'        => 'Issue polyclinic queue tickets (General, Dental, Pediatric) and monitor counter calls in real time.',
        'how_it_works'    => [
            'Enter a patient name and select a polyclinic (General, Dental, or Pediatric).',
            'The server issues sequential atomic tickets per clinic (A-001, B-001, C-001).',
            'Staff can call the next waiting patient per clinic from the Counter Display panel.',
        ],
        'privacy_note'    => 'Demo patient queue entries are stored temporarily on the TeknoTools API with no medical records.',
        'use_cases'       => [
            'Simulating outpatient registration and polyclinic queue displays.',
            'Testing multi-clinic queue separation with atomic PHP file locking.',
        ],
        'faqs' => [
            [
                'q' => 'Which polyclinics are supported in this simulator?',
                'a' => 'Three clinics are available: General (A), Dental (B), and Pediatric (C).',
            ],
            [
                'q' => 'Can two patients receive the same ticket number?',
                'a' => 'No. The backend uses flock(LOCK_EX) to guarantee sequential, unique ticket numbers.',
            ],
            [
                'q' => 'Does this tool store medical records?',
                'a' => 'No. It only processes temporary display names for queue demonstration.',
            ],
        ],
    ],
];
