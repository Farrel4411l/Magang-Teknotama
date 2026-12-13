<?php
/**
 * TeknoTaxAI — Kamus Bahasa Indonesia (ID) — PHP 8.3-strict
 */

declare(strict_types=1);

return [
    'site_tagline'              => 'Asisten Simulasi & Perencanaan Pajak Legal untuk Pengusaha Indonesia',
    'brand_by'                  => 'oleh PT Teknotama Prakarsa Mulia',
    'nav_home'                  => 'Beranda',
    'nav_simulators'            => 'Simulator Pajak',
    'nav_sim_hub'               => 'Semua Simulator (Gratis)',
    'nav_sim_umkm'              => 'PPh Final UMKM 0,5% vs Umum & NPPN',
    'nav_sim_entity'            => 'Komparasi Badan Usaha (OP/CV/PT)',
    'nav_sim_deductible'        => 'Cek PKP/PPN & Biaya Deductible',
    'nav_planner'               => 'Planner AI',
    'nav_planner_badge'         => 'Fase 3',
    'nav_regulations'           => 'Regulasi',
    'nav_privacy'               => 'Privasi & Legal',
    'nav_back_teknotama'        => 'Teknotama.com',
    'nav_open_menu'             => 'Buka menu navigasi',
    'nav_close_menu'            => 'Tutup menu navigasi',

    'badge_bundle'              => 'Basis Hukum {version}',
    'badge_verified_on'         => 'Terverifikasi {date}',
    'badge_zero_pii'            => 'Privasi UU PDP · 0% Simpan Data Keuangan',
    'badge_deterministic'       => '100% Kalkulasi Deterministik PHP 8.3',

    // Landing Page
    'home_eyebrow'              => 'Perencanaan Pajak Legal Indonesia · PP 20/2026 & UU HPP',
    'home_h1'                   => 'Simulasi & Perencanaan Pajak Legal untuk Pengusaha Indonesia',
    'home_subtitle'             => 'Hitung posisi PPh Final UMKM 0,5%, NPPN, Pasal 31E, komparasi OP vs CV vs PT Perorangan vs PT, hingga kewajiban PKP secara deterministik dengan sitasi pasal resmi—bukan tebakan angka.',
    'home_cta_primary'          => 'Mulai Simulasi UMKM vs Umum',
    'home_cta_secondary'        => 'Bandingkan Badan Usaha',
    'home_cta_regulations'      => 'Telusuri Korpus Regulasi',

    'home_pillar_1_title'       => 'Mesin Deterministik (Nol Halusinasi Angka)',
    'home_pillar_1_desc'        => 'Seluruh lapisan tarif Pasal 17, proporsi Pasal 31E, 20 KLU Lampiran I PER-17/PJ/2015, dan rekonsiliasi PPh 21 tahunan dieksekusi kode PHP teruji—bukan karangan AI.',
    'home_pillar_2_title'       => 'Hukum Positif Terkini (PP 20/2026)',
    'home_pillar_2_desc'        => 'Mengakomodasi PP Nomor 20 Tahun 2026 (berlaku 22 April 2026), PMK 164/2023 jo. PMK 81/2024 Coretax, hingga PMK 131/2024 PPN 12% DPP Nilai Lain 11/12.',
    'home_pillar_3_title'       => 'Privasi UU PDP & 100% Legal',
    'home_pillar_3_desc'        => 'Simulasi bersifat efemeral tanpa menyimpan data keuangan mentah di server. Fokus eksklusif pada tax planning legal—menolak praktik penggelapan pajak.',

    'home_sim_section_title'    => 'Tiga Simulator Deterministik Tanpa Login',
    'home_sim_section_sub'      => 'Akses langsung seluruh kalkulator pajak bisnis Indonesia secara gratis, cepat, lengkap dengan cetak PDF ringkasan bersih tanpa PII.',
    'home_pp20_title'           => 'Sorotan Perubahan Krusial Regulasi Pajak 2026',
    'home_pp20_sub'             => 'Pastikan strategi bisnis Anda tidak lagi berpatokan pada aturan lama yang sudah dicabut.',

    // Simulators Hub
    'sim_hub_h1'                => 'Simulator Pajak Bisnis Indonesia (Deterministik)',
    'sim_hub_sub'               => 'Pilih kalkulator sesuai kebutuhan Anda. Semua hasil dihitung langsung oleh mesin tarif resmi (Basis Hukum {version}) dan menampilkan sitasi pasal aktif.',
    'sim_open_tool'             => 'Buka Simulator',

    'sim_card_umkm_title'       => 'PPh Final UMKM 0,5% vs Tarif Umum & NPPN',
    'sim_card_umkm_desc'        => 'Cek kelayakan PP 55/2022 jo. PP 20/2026 (termasuk agregasi omzet pasangan/PT Perorangan Pasal 58 & transisi CV/PT lama), bandingkan dengan Pembukuan Ps. 17/31E dan NPPN 20 KLU.',
    'sim_card_entity_title'     => 'Komparasi Badan Usaha & Optimasi Gaji vs Dividen',
    'sim_card_entity_desc'      => 'Bandingkan beban pajak total OP, CV (prive bebas pajak Ps. 4(3)i), PT Perorangan (batas Rp15M PP 7/2021), dan PT Biasa, plus cari titik optimal Gaji Direktur vs Dividen EAT.',
    'sim_card_deductible_title' => 'Cek Kewajiban PKP/PPN & Biaya Deductible',
    'sim_card_deductible_desc'  => 'Evaluasi batas PKP Rp4,8M (PMK 164/2023 akhir tahun buku), tarif efektif PPN 11% vs 12% (PMK 131/2024), serta 18 pos koreksi fiskal Pasal 6 & 9 (termasuk natura PMK 66/2023 & suap Ps. 20A).',

    // Common Simulator Controls & Labels
    'btn_calculate'             => 'Hitung Simulasi',
    'btn_print_pdf'             => 'Cetak / Simpan PDF',
    'btn_copy_summary'          => 'Salin Ringkasan',
    'btn_copied'                => 'Ringkasan Tersalin!',
    'btn_find_optimal'          => 'Cari Titik Optimal Otomatis',
    'status_calculating'        => 'Menghitung via mesin PHP...',
    'status_ready'              => 'Hasil deterministik terbaru',
    'status_error_generic'      => 'Terjadi kendala saat menghitung. Silakan coba lagi atau muat ulang halaman.',
    'status_csrf_refreshed'     => 'Sesi keamanan diperbarui otomatis.',
    'label_cited_regs'          => 'Dasar Hukum Terkait Skenario Ini',
    'label_official_source'     => 'Sumber JDIH Resmi',
    'label_print_header_title'  => 'Ringkasan Simulasi Pajak Legal (Non-PII)',
    'label_print_generated'     => 'Dicetak pada',
    'label_print_disclaimer'    => 'Dokumen ini adalah hasil simulasi edukatif berbasis konfigurasi regulasi TeknoTaxAI dan BUKAN merupakan opini hukum atau nasihat pajak mengikat dari Konsultan Pajak berizin (BKP).',

    // Simulator 1: UMKM vs Umum & NPPN
    'umkm_h1'                   => 'Kalkulator PPh Final UMKM 0,5% vs Tarif Umum & NPPN',
    'umkm_sub'                  => 'Simulasi kelayakan PP 55/2022 jo. PP Nomor 20 Tahun 2026 (berlaku 22 April 2026) dibandingkan tarif umum Pasal 17 / Pasal 31E dan Norma Penghitungan Penghasilan Neto (NPPN).',
    'umkm_klu_note'             => 'Catatan Kode KLU: Daftar 20 KLU di atas mengacu langsung pada Lampiran I PER-17/PJ/2015 (basis KBLI 2009). Jika Anda memegang kode KLU 5 digit versi Coretax/KBLI 2020, silakan pilih berdasarkan bidang usaha terdekat atau isi kolom Persentase NPPN Manual di bawah.',

    // Simulator 2: Badan Usaha
    'entity_h1'                 => 'Komparasi Badan Usaha: OP vs CV vs PT Perorangan vs PT',
    'entity_sub'                => 'Bandingkan total beban pajak entitas + penarikan hasil ke pemilik (gaji direktur, prive CV, dan dividen dari EAT) serta temukan kombinasi legal paling efisien.',
    'entity_wife_note'          => 'Jangan dicentang bila istri hanya bekerja sebagai karyawan pada 1 pemberi kerja (penghasilan final di SPT suami).',
    'entity_living_cash_help'   => 'Batas bawah wajib agar optimizer tidak menyarankan gaji Rp0 yang tidak realistis untuk biaya hidup maupun kewajaran fiskal.',

    // Simulator 3: Deductible & PKP
    'deductible_h1'             => 'Cek Kewajiban PKP/PPN & Biaya Deductible vs Non-Deductible',
    'deductible_sub'            => 'Uji ambang batas Pengusaha Kena Pajak Rp4,8 Miliar (PMK 164/2023 & PMK 131/2024) serta simulasi koreksi fiskal 18 pos biaya usaha (Pasal 6 & 9 UU PPh, PMK 66/2023, PP 20/2026 Ps. 20A).',

    // Regulations Page
    'reg_h1'                    => 'Pusat Pengetahuan Regulasi Pajak Indonesia',
    'reg_sub'                   => 'Daftar peraturan perpajakan positif yang menjadi dasar tunggal seluruh kalkulator TeknoTaxAI. Setiap entri ditautkan langsung ke naskah resmi JDIH BPK RI.',
    'reg_search_placeholder'    => 'Cari pasal, nomor aturan, atau kata awam (mis. PP 20/2026, dividen, PKP, CV, PP 23/2018)...',
    'reg_filter_all'            => 'Semua Kategori',
    'reg_revoked_banner_title'  => 'Peringatan Aturan Dicabut / Digantikan (Lex Posterior)',
    'reg_se_note'               => 'Catatan Hierarki: Surat Edaran Dirjen Pajak (SE) berstatus pedoman administratif internal DJP, berada di bawah UU, PP, PMK, dan PER dalam hierarki peraturan perundang-undangan.',

    // Privacy & Disclaimer Page
    'privacy_h1'                => 'Kebijakan Privasi (UU PDP) & Disclaimer Hukum TeknoTaxAI',
    'privacy_sub'               => 'Komitmen perlindungan data pribadi sesuai UU No. 27 Tahun 2022, batasan layanan simulasi edukatif, serta kontrol penghapusan data sesi browser Anda.',
    'privacy_clear_btn'         => 'Hapus Data Sesi Browser Sekarang',
    'privacy_clear_done'        => 'Seluruh data sementara sesi TeknoTaxAI di browser Anda (sessionStorage, localStorage terkait, & cookie /teknotaxai/) telah dibersihkan.',

    // Planner 3-Panel Workspace (Phase 3)
    'planner_h1'                => 'Workspace Perencanaan Pajak Legal (3-Panel)',
    'planner_sub'               => 'Gabungkan profil usaha Anda (Panel 1), dashboard kalkulasi deterministik (Panel 2), dan asisten edukatif bersitasi resmi + sensor PII otomatis (Panel 3).',
    'planner_hitl_cta'          => 'Validasi Skenario Ini dengan Konsultan Pajak Bersertifikat',

    // 404 Page
    'err404_h1'                 => 'Halaman Tidak Ditemukan (404)',
    'err404_sub'                => 'Alamat yang Anda tuju tidak tersedia di portal TeknoTaxAI atau telah berpindah ke tautan kanonik terbaru.',
    'err404_cta'                => 'Kembali ke Beranda TeknoTaxAI',

    // Footer Disclaimer
    'footer_disclaimer_title'   => 'Disclaimer Edukatif & Batasan Tanggung Jawab',
    'footer_disclaimer_body'    => 'TeknoTaxAI adalah asisten simulasi dan edukasi perencanaan pajak legal berbasis aturan deterministik yang dikembangkan oleh PT Teknotama Prakarsa Mulia. Seluruh hasil kalkulasi bersifat estimasi indikatif untuk membantu pemahaman awal pengusaha dan BUKAN merupakan nasihat hukum, opini pajak mengikat, maupun pengganti Konsultan Pajak Bersertifikat (BKP) berizin praktik resmi.',
    'footer_copyright'          => '© {year} PT Teknotama Prakarsa Mulia · Portal Publik TeknoTaxAI',
];
