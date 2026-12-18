<?php
/**
 * LitDesk — Literasi & Reference Desk
 * Migrasi Inkremental calon v1.4.0 (UB-15 / LAP-20261128-02):
 *   1. Tabel baru `plg_litdesk_lit_registrations` (pendaftaran wajib sebelum presensi + `reminder_h1_sent_at`,
 *      tanpa duplikasi `email_peserta` — email diambil langsung dari tabel `member` saat pengingat dikirim).
 *   2. Kolom kuota, batas pendaftaran, jam opsional & mode jendela presensi pada `plg_litdesk_lit_events`.
 *   3. Tabel `plg_litdesk_lit_attendees` tidak diubah agar seluruh data presensi lama tetap utuh.
 *
 * Penulis : Kamal Abdul Halim (https://github.com/nuzzl3)
 * Target  : SLiMS v9.7.2+, PHP 8.1+, MariaDB 10.11+ (`STRICT_TRANS_TABLES`)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use SLiMS\DB;
use SLiMS\Migration\Migration;

class AddLiterasiRegistration extends Migration
{
    public function up()
    {
        $db = DB::getInstance();

        $db->exec("
            CREATE TABLE IF NOT EXISTS `plg_litdesk_lit_registrations` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_pendaftaran` VARCHAR(30) NOT NULL,
                `id_kegiatan` VARCHAR(30) NOT NULL,
                `member_id` VARCHAR(30) NOT NULL,
                `nama_peserta` VARCHAR(120) NOT NULL,
                `peran` ENUM('Mahasiswa','Dosen','Tendik','Umum') NOT NULL DEFAULT 'Mahasiswa',
                `kode_prodi` VARCHAR(40) NOT NULL DEFAULT 'LINTAS_UNIT',
                `status_pendaftaran` ENUM('TERDAFTAR','BATAL') NOT NULL DEFAULT 'TERDAFTAR',
                `sumber_daftar` ENUM('OPAC','ADMIN') NOT NULL DEFAULT 'OPAC',
                `reminder_h1_sent_at` DATETIME DEFAULT NULL,
                `registered_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `cancelled_at` DATETIME DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_litdesk_reg_code` (`id_pendaftaran`),
                UNIQUE KEY `uk_litdesk_reg_keg_member` (`id_kegiatan`, `member_id`),
                KEY `idx_litdesk_reg_keg_status` (`id_kegiatan`, `status_pendaftaran`),
                KEY `idx_litdesk_reg_member` (`member_id`),
                KEY `idx_litdesk_reg_reminder` (`status_pendaftaran`, `reminder_h1_sent_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        if (!$this->tableExists($db, 'plg_litdesk_lit_events')) {
            return;
        }

        $columns = [
            'kuota_peserta' => 'ADD COLUMN `kuota_peserta` SMALLINT UNSIGNED DEFAULT NULL AFTER `sasaran_peserta`',
            'batas_pendaftaran' => 'ADD COLUMN `batas_pendaftaran` DATETIME DEFAULT NULL AFTER `kuota_peserta`',
            'jam_mulai' => 'ADD COLUMN `jam_mulai` TIME DEFAULT NULL AFTER `jam_pelaksanaan`',
            'jam_selesai' => 'ADD COLUMN `jam_selesai` TIME DEFAULT NULL AFTER `jam_mulai`',
            'mode_presensi' => "ADD COLUMN `mode_presensi` ENUM('OTOMATIS_HARI_H','BUKA','TUTUP') NOT NULL DEFAULT 'OTOMATIS_HARI_H' AFTER `status_kegiatan`",
            'wajib_daftar' => 'ADD COLUMN `wajib_daftar` TINYINT(1) NOT NULL DEFAULT 0 AFTER `mode_presensi`',
        ];

        foreach ($columns as $col => $ddl) {
            if (!$this->columnExists($db, 'plg_litdesk_lit_events', $col)) {
                $db->exec("ALTER TABLE `plg_litdesk_lit_events` {$ddl}");
            }
        }
    }

    public function down()
    {
        $db = DB::getInstance();

        $db->exec('DROP TABLE IF EXISTS `plg_litdesk_lit_registrations`');

        if (!$this->tableExists($db, 'plg_litdesk_lit_events')) {
            return;
        }

        $dropCols = ['wajib_daftar', 'mode_presensi', 'jam_selesai', 'jam_mulai', 'batas_pendaftaran', 'kuota_peserta'];
        foreach ($dropCols as $col) {
            if ($this->columnExists($db, 'plg_litdesk_lit_events', $col)) {
                $db->exec("ALTER TABLE `plg_litdesk_lit_events` DROP COLUMN `{$col}`");
            }
        }
    }

    private function tableExists(\PDO $db, string $table): bool
    {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM `information_schema`.`TABLES`
             WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :t'
        );
        $stmt->execute(['t' => $table]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function columnExists(\PDO $db, string $table, string $column): bool
    {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM `information_schema`.`COLUMNS`
             WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :t AND `COLUMN_NAME` = :c'
        );
        $stmt->execute(['t' => $table, 'c' => $column]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
