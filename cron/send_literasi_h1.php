<?php
/**
 * LitDesk — Skrip Cron CLI: Pengingat H-1 Kegiatan Literasi Informasi (S5-04 / D-010 #5)
 *
 * Contoh crontab harian (Ubuntu, pukul 08:00 WIB):
 *   0 8 * * * /usr/bin/php /var/www/html/slims/plugins/litdesk/cron/send_literasi_h1.php >> /var/log/litdesk-h1.log 2>&1
 *
 * Opsi CLI:
 *   --dry-run             Pratinjau jumlah penerima tanpa mengirim email & tanpa ubah DB
 *   --date=YYYY-MM-DD     Target tanggal pelaksanaan kegiatan (bawaan: besok / H+1)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\LiterasiReminderService;
use LitDesk\Standards;
use SLiMS\DB;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Forbidden: CLI only.');
}

$dryRun = false;
$targetDate = null;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if ($arg === '--dry-run') {
        $dryRun = true;
    } elseif (strpos($arg, '--date=') === 0) {
        $cand = trim(substr($arg, 7));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $cand)) {
            fwrite(STDERR, "[LitDesk][H-1] Format --date tidak valid (gunakan YYYY-MM-DD).\n");
            exit(2);
        }
        $targetDate = $cand;
    }
}

$slimsCandidates = [
    dirname(__DIR__, 3) . '/sysconfig.inc.php',
];
if (!empty($_SERVER['SCRIPT_FILENAME'])) {
    $slimsCandidates[] = dirname((string)$_SERVER['SCRIPT_FILENAME'], 4) . '/sysconfig.inc.php';
}
$sysconfigPath = '';
foreach ($slimsCandidates as $candPath) {
    if (is_file($candPath)) {
        $sysconfigPath = $candPath;
        break;
    }
}
if ($sysconfigPath === '') {
    fwrite(STDERR, "[LitDesk][H-1] Tidak menemukan sysconfig.inc.php SLiMS. Jalankan skrip dari direktori plugins/litdesk/cron/ di dalam SLiMS.\n");
    exit(1);
}

if (!defined('INDEX_AUTH')) {
    define('INDEX_AUTH', '1');
}

require_once $sysconfigPath;
require_once dirname(__DIR__) . '/bootstrap.php';

try {
    $db = DB::getInstance();
    $settings = Standards::getSettings($db);
    $res = LiterasiReminderService::dispatchH1Reminders($db, $settings, $targetDate, $dryRun);
    echo '[' . date('Y-m-d H:i:s') . '] [LitDesk][H-1] ' . $res['summary'] . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    error_log('[LitDesk][cron.h1] ' . $e->getMessage());
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] [LitDesk][H-1] Gagal menjalankan pengingat H-1: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
