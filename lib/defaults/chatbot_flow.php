<?php
/**
 * LitDesk — Templat Alur Asisten Chat Bawaan Lintas Kampus
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

return [
    'bot_name' => 'Asisten Chat LitDesk',
    'bot_subtitle' => '{{NAMA_PERPUSTAKAAN}} · Online 24/7',
    'start_node_id' => 'menu_utama',
    'nodes' => [
        'menu_utama' => [
            'id' => 'menu_utama',
            'title' => 'Menu Utama (Sapaan Pembuka)',
            'message' => "Halo! Selamat datang di {{NAMA_PERPUSTAKAAN}}.\nAda yang bisa kami bantu hari ini? Silakan pilih salah satu topik di bawah ini:",
            'link_label' => '',
            'link_url' => '',
            'options' => [
                ['label' => '1. Jam Layanan & Lokasi Perpustakaan', 'action_type' => 'node', 'target' => 'jam_lokasi'],
                ['label' => '2. Cara Cari Buku (OPAC) & Karya Ilmiah', 'action_type' => 'node', 'target' => 'cari_koleksi'],
                ['label' => '3. Keanggotaan, Peminjaman & Bebas Pustaka', 'action_type' => 'node', 'target' => 'sirkulasi_anggota'],
                ['label' => '4. Konsultasi Riset & Cek Plagiarisme', 'action_type' => 'node', 'target' => 'bantuan_riset'],
                ['label' => '5. Jadwal Kelas Literasi Informasi', 'action_type' => 'node', 'target' => 'info_literasi'],
                ['label' => '6. Pertanyaan Lain / Bicara dengan Pustakawan', 'action_type' => 'open_ticket', 'target' => ''],
            ],
        ],
        'jam_lokasi' => [
            'id' => 'jam_lokasi',
            'title' => 'Jam Layanan & Lokasi',
            'message' => "{{NAMA_PERPUSTAKAAN}} berlokasi di {{ALAMAT}}.\n\nJam layanan tatap muka: {{JAM_LAYANAN}}.\nKontak: {{KONTAK}}.\nKatalog OPAC dapat diakses daring 24/7.",
            'link_label' => '',
            'link_url' => '',
            'options' => [
                ['label' => 'Pertanyaan Belum Terjawab — Buat Tiket ke Pustakawan', 'action_type' => 'open_ticket', 'target' => ''],
                ['label' => 'Kembali ke Menu Utama', 'action_type' => 'node', 'target' => 'menu_utama'],
            ],
        ],
        'cari_koleksi' => [
            'id' => 'cari_koleksi',
            'title' => 'Cara Cari Buku & Karya Ilmiah',
            'message' => "Untuk mencari buku teks & koleksi cetak, gunakan kotak pencarian OPAC di halaman depan lalu catat Nomor Panggil (Call Number) untuk menemukan lokasi rak.\n\nUntuk KTI, Skripsi, Tesis, atau Laporan Penelitian, silakan akses {{URL_REPOSITORY}}.",
            'link_label' => 'Kembali ke Pencarian Katalog OPAC',
            'link_url' => 'index.php',
            'options' => [
                ['label' => 'Cara Pinjam & Perpanjangan Buku', 'action_type' => 'node', 'target' => 'sirkulasi_anggota'],
                ['label' => 'Butuh Bantuan Cari Referensi — Tanya Pustakawan', 'action_type' => 'open_ticket', 'target' => ''],
                ['label' => 'Kembali ke Menu Utama', 'action_type' => 'node', 'target' => 'menu_utama'],
            ],
        ],
        'sirkulasi_anggota' => [
            'id' => 'sirkulasi_anggota',
            'title' => 'Keanggotaan, Peminjaman & Bebas Pustaka',
            'message' => "Sivitas akademika dapat masuk ke Area Anggota menggunakan {{LABEL_ID}} untuk melihat status peminjaman dan perpanjangan mandiri.\n\nUntuk pendaftaran anggota baru, atur ulang kata sandi, atau surat Bebas Pustaka, silakan datang ke meja sirkulasi atau buat tiket pertanyaan ke pustakawan.",
            'link_label' => 'Buka Masuk Area Anggota',
            'link_url' => 'index.php?p=member',
            'options' => [
                ['label' => 'Tanya Pustakawan Terkait Keanggotaan / Bebas Pustaka', 'action_type' => 'open_ticket', 'target' => ''],
                ['label' => 'Kembali ke Menu Utama', 'action_type' => 'node', 'target' => 'menu_utama'],
            ],
        ],
        'bantuan_riset' => [
            'id' => 'bantuan_riset',
            'title' => 'Konsultasi Riset & Cek Plagiarisme',
            'message' => "Butuh pendampingan menyusun proposal, penelusuran literatur, reviu literatur, bibliometrika, atau cek plagiarisme?\n\nPerpustakaan membuka sesi Konsultasi Riset (kuota {{KUOTA_RISET}} orang/kelas, sesuai program) dilengkapi bahan ajar PDF.",
            'link_label' => '',
            'link_url' => '',
            'options' => [
                ['label' => 'Buka Menu Konsultasi Riset & Bahan Ajar', 'action_type' => 'switch_tab', 'target' => 'riset'],
                ['label' => 'Tanya Pustakawan via Tiket', 'action_type' => 'open_ticket', 'target' => ''],
                ['label' => 'Kembali ke Menu Utama', 'action_type' => 'node', 'target' => 'menu_utama'],
            ],
        ],
        'info_literasi' => [
            'id' => 'info_literasi',
            'title' => 'Kelas Literasi Informasi',
            'message' => "Perpustakaan menyelenggarakan kelas Literasi Informasi rutin (Akses Sumber Informasi, Perangkat Akademik Mendeley/Zotero/Plagiarism Checker, serta Penulisan Karya Ilmiah) dan Orientasi Mahasiswa Baru.\n\nAnda dapat melihat jadwal, mengunduh bahan ajar PDF, dan mengisi presensi kehadiran di halaman Literasi Informasi.",
            'link_label' => '',
            'link_url' => '',
            'options' => [
                ['label' => 'Buka Menu Literasi Informasi', 'action_type' => 'switch_tab', 'target' => 'literasi'],
                ['label' => 'Tanya Pustakawan via Tiket', 'action_type' => 'open_ticket', 'target' => ''],
                ['label' => 'Kembali ke Menu Utama', 'action_type' => 'node', 'target' => 'menu_utama'],
            ],
        ],
    ],
];
