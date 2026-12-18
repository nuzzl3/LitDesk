<?php
/**
 * Plugin Name: LitDesk — Literasi & Reference Desk
 * Plugin URI: https://github.com/nuzzl3
 * Description: Layanan Reference Desk, Konsultasi Riset, dan Literasi Informasi untuk SLiMS.
 * Version: 1.0.0
 * Author: Kamal Abdul Halim
 * Author URI: https://github.com/nuzzl3
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 *
 * Program ini adalah perangkat lunak bebas: Anda dapat menyebarluaskan dan/atau
 * mengubahnya di bawah ketentuan GNU General Public License versi 3 atau
 * (sesuai pilihan Anda) versi yang lebih baru. Program ini disebarluaskan dengan
 * harapan bermanfaat, tetapi TANPA JAMINAN APA PUN. Lihat berkas LICENSE.
 */

use LitDesk\AdminMenuVisibility;
use SLiMS\Plugins;

$plugin = Plugins::getInstance();

// 1. Grup Menu pada Modul Sirkulasi (circulation) — 3 Menu Operasional Layanan (LAP-20261218-07 / 1B)
Plugins::group('LITDESK — LAYANAN', function () use ($plugin) {
    $plugin->registerMenu(
        'circulation',
        'Reference Desk',
        __DIR__ . '/admin/layanan_referensi.php',
        'Kotak Masuk Tiket Anggota, Catat Layanan Tatap Muka, Asisten Chat Bot & Kategori Referensi'
    );
    $plugin->registerMenu(
        'circulation',
        'Konsultasi Riset',
        __DIR__ . '/admin/konsultasi_riset.php',
        'Antrean Kuota Kelas Custom, Jadwal & Logbook Sesi, Program & Bahan Ajar PDF'
    );
    $plugin->registerMenu(
        'circulation',
        'Literasi Informasi',
        __DIR__ . '/admin/literasi_informasi.php',
        'Kalender Kelas Literasi, Presensi Anggota, Program & Bahan Ajar PDF'
    );
});

// 2. Modul Pelaporan (reporting) — Rekap Laporan & Pusat Ekspor CSV (100% Baca & Ekspor Saja — D-005 / 1B)
Plugins::group('LITDESK — PELAPORAN', function () use ($plugin) {
    $plugin->registerMenu(
        'reporting',
        'Rekap Laporan',
        __DIR__ . '/admin/rekap_laporan.php',
        'Laporan Rekap Bulanan & Tahunan Lintas Layanan + Pusat Ekspor CSV (Mode Baca & Ekspor Saja)'
    );
});

// 3. Modul Sistem (system) — Pengaturan LitDesk (Khusus Administrator Sistem — 1B)
Plugins::group('LITDESK — SISTEM', function () use ($plugin) {
    $plugin->registerMenu(
        'system',
        'Pengaturan LitDesk',
        __DIR__ . '/admin/pengaturan_litdesk.php',
        'Identitas Kampus, Kuota Kelas Default, Warna Tema, Jurusan/Prodi & Data Contoh'
    );
});

// Tampilkan menu di atas pada sidebar staf non-admin sesuai hak modul & centang Grup Pengguna (UB-17)
Plugins::hook(Plugins::ADMIN_SESSION_AFTER_START, function () {
    require_once __DIR__ . '/lib/InputHelper.php';
    require_once __DIR__ . '/lib/AdminMenuVisibility.php';
    AdminMenuVisibility::sync();
});

// 3. Portal Publik OPAC & Repository (+ endpoint AJAX litdesk_api agar dilewati VisitorWebCounter)
$plugin->registerMenu(
    'opac',
    'litdesk',
    __DIR__ . '/pages/opac/litdesk_portal.php',
    'LitDesk'
);

$plugin->registerMenu(
    'opac',
    'litdesk_riset',
    __DIR__ . '/pages/opac/litdesk_portal.php',
    'Konsultasi Riset'
);

$plugin->registerMenu(
    'opac',
    'litdesk_literasi',
    __DIR__ . '/pages/opac/litdesk_portal.php',
    'Literasi Informasi'
);

$plugin->registerMenu(
    'opac',
    'litdesk_api',
    __DIR__ . '/pages/opac/litdesk_portal.php',
    'LitDesk API'
);

// 4. Integrasi ke Menu Utama OPAC, Pintasan Beranda & Tab "Layanan Saya" di Area Anggota
Plugins::hook(Plugins::CONTENT_BEFORE_LOAD, function ($opac) {
    require_once __DIR__ . '/bootstrap.php';
    \LitDesk\OpacIntegration::inject($opac);
});
