<?php
/**
 * LitDesk — Literasi & Reference Desk
 * Migrasi Inkremental v1.2.0 (SEC-01 / D-002): Tambah Kolom `access_code_hash` pada Tiket Reference Desk
 *
 * Penulis : Kamal Abdul Halim (https://github.com/nuzzl3)
 * Target  : SLiMS v9.7.2+, PHP 8.1+, MariaDB 10.11+
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use SLiMS\DB;
use SLiMS\Migration\Migration;

class AddTicketAccessCode extends Migration
{
    public function up()
    {
        $db = DB::getInstance();

        $tableExists = $db->query("SHOW TABLES LIKE 'plg_litdesk_ref_logs'")->fetchColumn();
        if (!$tableExists) {
            return;
        }

        $colStmt = $db->prepare(
            "SELECT COUNT(*) FROM `information_schema`.`COLUMNS`
             WHERE `TABLE_SCHEMA` = DATABASE()
               AND `TABLE_NAME` = 'plg_litdesk_ref_logs'
               AND `COLUMN_NAME` = 'access_code_hash'"
        );
        $colStmt->execute();
        if ((int)$colStmt->fetchColumn() === 0) {
            $db->exec(
                "ALTER TABLE `plg_litdesk_ref_logs`
                 ADD COLUMN `access_code_hash` VARCHAR(255) DEFAULT NULL AFTER `id_tiket`"
            );
        }
    }

    public function down()
    {
        $db = DB::getInstance();

        $tableExists = $db->query("SHOW TABLES LIKE 'plg_litdesk_ref_logs'")->fetchColumn();
        if (!$tableExists) {
            return;
        }

        $colStmt = $db->prepare(
            "SELECT COUNT(*) FROM `information_schema`.`COLUMNS`
             WHERE `TABLE_SCHEMA` = DATABASE()
               AND `TABLE_NAME` = 'plg_litdesk_ref_logs'
               AND `COLUMN_NAME` = 'access_code_hash'"
        );
        $colStmt->execute();
        if ((int)$colStmt->fetchColumn() > 0) {
            $db->exec(
                "ALTER TABLE `plg_litdesk_ref_logs`
                 DROP COLUMN `access_code_hash`"
            );
        }
    }
}
