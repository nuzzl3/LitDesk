<?php
/**
 * LitDesk — Literasi & Reference Desk
 * Migrasi Database Awal (6 Tabel Inti InnoDB, UTF8MB4)
 *
 * Penulis : Kamal Abdul Halim (https://github.com/nuzzl3)
 * Target  : SLiMS v9.6.1 & v9.7.2+, PHP 8.1+, MariaDB 10.11+
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use SLiMS\DB;
use SLiMS\Migration\Migration;
use LitDesk\Standards;

class CreateLitDeskTables extends Migration
{
    public function up()
    {
        $db = DB::getInstance();

        // 1. Konfigurasi dinamis LitDesk (identitas kampus, kuota default, tema, unit akademik, chatbot, program)
        $db->exec("
            CREATE TABLE IF NOT EXISTS `plg_litdesk_config` (
                `config_key` VARCHAR(100) NOT NULL,
                `config_value` LONGTEXT NOT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`config_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 2. Log & Tiket Layanan Reference Desk (Luring & Daring + Asisten Chat Bot)
        $db->exec("
            CREATE TABLE IF NOT EXISTS `plg_litdesk_ref_logs` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_tiket` VARCHAR(30) NOT NULL,
                `member_id` VARCHAR(30) DEFAULT NULL,
                `nama_pemustaka` VARCHAR(120) NOT NULL,
                `peran` ENUM('Mahasiswa','Dosen','Tendik','Umum') NOT NULL DEFAULT 'Mahasiswa',
                `kode_prodi` VARCHAR(40) NOT NULL DEFAULT 'LINTAS_UNIT',
                `kontak` VARCHAR(100) DEFAULT NULL,
                `kanal` ENUM('Luring','Daring') NOT NULL DEFAULT 'Daring',
                `jenis_sublayanan` VARCHAR(20) NOT NULL DEFAULT 'REF-01',
                `topik_pertanyaan` TEXT NOT NULL,
                `sumber_direkomendasikan` TEXT DEFAULT NULL,
                `biblio_id` INT UNSIGNED DEFAULT NULL,
                `tindak_lanjut_pemustaka` TEXT DEFAULT NULL,
                `durasi_menit` SMALLINT UNSIGNED NOT NULL DEFAULT 5,
                `status_layanan` ENUM('BARU','DIPROSES','DIJAWAB','SELESAI','ESKALASI_RISET') NOT NULL DEFAULT 'BARU',
                `id_eskalasi_riset` VARCHAR(30) DEFAULT NULL,
                `pustakawan_uid` INT UNSIGNED DEFAULT NULL,
                `nama_pustakawan` VARCHAR(100) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `responded_at` DATETIME DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_litdesk_ref_tiket` (`id_tiket`),
                KEY `idx_litdesk_ref_kanal_tgl` (`kanal`, `created_at`),
                KEY `idx_litdesk_ref_status` (`status_layanan`),
                KEY `idx_litdesk_ref_member` (`member_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 3. Sesi & Logbook Konsultasi Riset (Kuota Kelas Custom Min-Max)
        $db->exec("
            CREATE TABLE IF NOT EXISTS `plg_litdesk_riset_sessions` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_sesi` VARCHAR(30) NOT NULL,
                `jenis_konsultasi` VARCHAR(20) NOT NULL,
                `tipe_kelompok` ENUM('KELOMPOK','INDIVIDUAL') NOT NULL DEFAULT 'KELOMPOK',
                `tanggal_sesi` DATE NOT NULL,
                `jam_sesi` VARCHAR(30) NOT NULL DEFAULT '09:00 - 10:30 WIB',
                `metode` ENUM('Luring','Daring','Hybrid') NOT NULL DEFAULT 'Luring',
                `lokasi_atau_link` VARCHAR(255) DEFAULT NULL,
                `jumlah_peserta_terjadwal` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `jumlah_peserta_hadir` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `fase_selesai` VARCHAR(60) NOT NULL DEFAULT '',
                `ringkasan_masalah` TEXT DEFAULT NULL,
                `saran_kunci` TEXT DEFAULT NULL,
                `tindak_lanjut` ENUM('MENUNGGU','SELESAI','SESI_INDIVIDUAL','RUJUK_DOSEN_PEMBIMBING') NOT NULL DEFAULT 'MENUNGGU',
                `file_bukti` VARCHAR(255) DEFAULT NULL,
                `link_bukti` VARCHAR(255) DEFAULT NULL,
                `status_sesi` ENUM('TERJADWAL','SELESAI','BATAL') NOT NULL DEFAULT 'TERJADWAL',
                `pustakawan_uid` INT UNSIGNED DEFAULT NULL,
                `nama_pustakawan` VARCHAR(100) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_litdesk_sesi` (`id_sesi`),
                KEY `idx_litdesk_sesi_jenis_tgl` (`jenis_konsultasi`, `tanggal_sesi`),
                KEY `idx_litdesk_sesi_status` (`status_sesi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 4. Antrean & Pendaftar Konsultasi Riset
        $db->exec("
            CREATE TABLE IF NOT EXISTS `plg_litdesk_riset_requests` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_permintaan` VARCHAR(30) NOT NULL,
                `member_id` VARCHAR(30) NOT NULL,
                `nama_pemustaka` VARCHAR(120) NOT NULL,
                `peran` ENUM('Mahasiswa','Dosen','Tendik','Umum') NOT NULL DEFAULT 'Mahasiswa',
                `kode_prodi` VARCHAR(40) NOT NULL DEFAULT 'LINTAS_UNIT',
                `kontak` VARCHAR(100) NOT NULL,
                `jenis_konsultasi` VARCHAR(20) NOT NULL,
                `topik_riset` TEXT NOT NULL,
                `status_antrean` ENUM('MENUNGGU_KUOTA','TERJADWAL','HADIR','TIDAK_HADIR','BATAL') NOT NULL DEFAULT 'MENUNGGU_KUOTA',
                `id_sesi` VARCHAR(30) DEFAULT NULL,
                `is_present` TINYINT(1) NOT NULL DEFAULT 0,
                `sumber_tiket_ref` VARCHAR(30) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_litdesk_req` (`id_permintaan`),
                KEY `idx_litdesk_req_jenis_status` (`jenis_konsultasi`, `status_antrean`),
                KEY `idx_litdesk_req_sesi` (`id_sesi`),
                KEY `idx_litdesk_req_member` (`member_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 5. Kalender & Evaluasi Kelas Literasi Informasi
        $db->exec("
            CREATE TABLE IF NOT EXISTS `plg_litdesk_lit_events` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_kegiatan` VARCHAR(30) NOT NULL,
                `tahun` SMALLINT UNSIGNED NOT NULL,
                `judul_kegiatan` VARCHAR(200) NOT NULL,
                `kategori_program` VARCHAR(20) NOT NULL DEFAULT 'LIT-PROG-A',
                `is_orientasi_maba` TINYINT(1) NOT NULL DEFAULT 0,
                `is_muatan_lokal` TINYINT(1) NOT NULL DEFAULT 0,
                `kode_prodi_target` VARCHAR(40) NOT NULL DEFAULT 'SEMUA',
                `tanggal_pelaksanaan` DATE NOT NULL,
                `jam_pelaksanaan` VARCHAR(30) DEFAULT NULL,
                `metode` ENUM('Luring','Daring','Hybrid') NOT NULL DEFAULT 'Luring',
                `lokasi_atau_link` VARCHAR(255) DEFAULT NULL,
                `sasaran_peserta` VARCHAR(150) NOT NULL DEFAULT 'Mahasiswa & Dosen',
                `narasumber` VARCHAR(150) NOT NULL,
                `jumlah_peserta_hadir` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `skor_evaluasi_rata2` DECIMAL(3,2) DEFAULT NULL,
                `ringkasan_evaluasi` TEXT DEFAULT NULL,
                `file_bukti` VARCHAR(255) DEFAULT NULL,
                `link_daftar_hadir` VARCHAR(255) DEFAULT NULL,
                `link_dokumen_bukti` VARCHAR(255) DEFAULT NULL,
                `link_bukti_eksternal` VARCHAR(255) DEFAULT NULL,
                `status_kegiatan` ENUM('DIRENCANAKAN','TERPUBLIKASI','TERLAKSANA','BATAL') NOT NULL DEFAULT 'TERPUBLIKASI',
                `created_by` INT UNSIGNED DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_litdesk_lit_keg` (`id_kegiatan`),
                KEY `idx_litdesk_lit_thn_kat` (`tahun`, `kategori_program`),
                KEY `idx_litdesk_lit_status` (`status_kegiatan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 6. Presensi Digital Peserta Kelas Literasi
        $db->exec("
            CREATE TABLE IF NOT EXISTS `plg_litdesk_lit_attendees` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_presensi` VARCHAR(30) NOT NULL,
                `id_kegiatan` VARCHAR(30) NOT NULL,
                `member_id` VARCHAR(30) NOT NULL,
                `nama_peserta` VARCHAR(120) NOT NULL,
                `peran` ENUM('Mahasiswa','Dosen','Tendik','Umum') NOT NULL DEFAULT 'Mahasiswa',
                `kode_prodi` VARCHAR(40) NOT NULL DEFAULT 'LINTAS_UNIT',
                `tingkat_kepuasan` TINYINT UNSIGNED NOT NULL DEFAULT 4,
                `umpan_balik` TEXT DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_litdesk_att_code` (`id_presensi`),
                UNIQUE KEY `uk_litdesk_att_keg_member` (`id_kegiatan`, `member_id`),
                KEY `idx_litdesk_att_keg` (`id_kegiatan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Seed konfigurasi bawaan generik
        require_once dirname(__DIR__) . '/lib/Standards.php';
        $seeds = [
            'litdesk_settings' => Standards::getDefaultSettings(),
            'departments' => Standards::getDefaultDepartments(),
            'chatbot_flow' => Standards::getDefaultChatbotFlow(),
            'reference_services' => Standards::getReferenceServices(),
            'research_programs' => Standards::getResearchServices(),
            'literacy_programs' => Standards::getLiteracyPrograms(),
        ];

        $stmt = $db->prepare(
            'INSERT IGNORE INTO `plg_litdesk_config` (`config_key`, `config_value`, `updated_at`) VALUES (:k, :v, NOW())'
        );
        foreach ($seeds as $key => $val) {
            $stmt->execute([
                'k' => $key,
                'v' => json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        }
    }

    public function down()
    {
        $db = DB::getInstance();
        $tables = [
            'plg_litdesk_lit_attendees',
            'plg_litdesk_lit_events',
            'plg_litdesk_riset_requests',
            'plg_litdesk_riset_sessions',
            'plg_litdesk_ref_logs',
            'plg_litdesk_config',
        ];
        foreach ($tables as $t) {
            $db->exec("DROP TABLE IF EXISTS `{$t}`");
        }
    }
}
