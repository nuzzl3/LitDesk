<?php
/**
 * LitDesk — Literasi & Reference Desk
 * Migrasi Inkremental v1.0.1: Sinkronisasi Kolom & ENUM tanpa Kehilangan Data
 *
 * Penulis : Kamal Abdul Halim (https://github.com/nuzzl3)
 * Target  : SLiMS v9.6.1 & v9.7.2+, PHP 8.1+, MariaDB 10.11+
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use SLiMS\DB;
use SLiMS\Migration\Migration;

class SyncLitDeskSchema extends Migration
{
    public function up()
    {
        $db = DB::getInstance();

        // 1. Sinkronisasi tabel plg_litdesk_ref_logs (ENUM status_layanan + kolom id_eskalasi_riset)
        $refTableExists = $db->query("SHOW TABLES LIKE 'plg_litdesk_ref_logs'")->fetchColumn();
        if ($refTableExists) {
            $refCols = $db->query("SHOW COLUMNS FROM `plg_litdesk_ref_logs`")->fetchAll(\PDO::FETCH_COLUMN);

            $db->exec(
                "ALTER TABLE `plg_litdesk_ref_logs`
                 MODIFY COLUMN `status_layanan` ENUM('BARU','DIPROSES','DIJAWAB','SELESAI','ESKALASI_RISET') NOT NULL DEFAULT 'BARU'"
            );

            // Perbaiki baris lama yang terpotong menjadi '' saat status DIJAWAB sebelumnya di luar ENUM
            $db->exec(
                "UPDATE `plg_litdesk_ref_logs`
                 SET `status_layanan` = 'DIJAWAB'
                 WHERE `status_layanan` = '' AND `sumber_direkomendasikan` IS NOT NULL"
            );

            if (!in_array('id_eskalasi_riset', $refCols, true)) {
                $db->exec(
                    "ALTER TABLE `plg_litdesk_ref_logs`
                     ADD COLUMN `id_eskalasi_riset` VARCHAR(30) DEFAULT NULL AFTER `status_layanan`"
                );
            }
        }

        // 2. Perbaiki baris lama di plg_litdesk_riset_requests yang status_antrean-nya terpotong menjadi '' saat is_present = 1
        $risetReqExists = $db->query("SHOW TABLES LIKE 'plg_litdesk_riset_requests'")->fetchColumn();
        if ($risetReqExists) {
            $db->exec(
                "UPDATE `plg_litdesk_riset_requests`
                 SET `status_antrean` = 'HADIR'
                 WHERE `status_antrean` = '' AND `is_present` = 1"
            );
        }

        // 3. Sinkronisasi tabel plg_litdesk_lit_events (link_daftar_hadir + link_dokumen_bukti)
        $litTableExists = $db->query("SHOW TABLES LIKE 'plg_litdesk_lit_events'")->fetchColumn();
        if ($litTableExists) {
            $litCols = $db->query("SHOW COLUMNS FROM `plg_litdesk_lit_events`")->fetchAll(\PDO::FETCH_COLUMN);

            if (!in_array('link_daftar_hadir', $litCols, true)) {
                $db->exec(
                    "ALTER TABLE `plg_litdesk_lit_events`
                     ADD COLUMN `link_daftar_hadir` VARCHAR(255) DEFAULT NULL AFTER `file_bukti`"
                );
            }
            if (!in_array('link_dokumen_bukti', $litCols, true)) {
                $db->exec(
                    "ALTER TABLE `plg_litdesk_lit_events`
                     ADD COLUMN `link_dokumen_bukti` VARCHAR(255) DEFAULT NULL AFTER `link_daftar_hadir`"
                );
            }
        }
    }

    public function down()
    {
        // No-op aman: jangan menghapus tabel atau kolom data operasional pada rollback migrasi sinkronisasi.
    }
}
