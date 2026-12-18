<?php
/**
 * LitDesk — Bootstrap Tunggal Pemuatan Pustaka Inti (ARC-04 / S2-01)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

if (!defined('INDEX_AUTH') && PHP_SAPI !== 'cli') {
    exit('No direct access');
}

$litdeskLibDir = __DIR__ . '/lib';

$litdeskCoreFiles = [
    'Http.php',
    'Config.php',
    'Upload.php',
    'InputHelper.php',
    'AdminMenuVisibility.php',
    'Standards.php',
    'DepartmentMapper.php',
    'MemberLookup.php',
    'MailHelper.php',
    'QuotaEngine.php',
    'DummySeeder.php',
    'RefLogRepository.php',
    'RisetRepository.php',
    'LiterasiPolicy.php',
    'LiterasiRepository.php',
    'LiterasiRegistrationRepository.php',
    'LiterasiReminderService.php',
    'ReportRepository.php',
    'ReferensiActions.php',
    'RisetActions.php',
    'LiterasiActions.php',
    'SettingsActions.php',
    'OpacIntegration.php',
];

foreach ($litdeskCoreFiles as $litdeskFile) {
    $litdeskPath = $litdeskLibDir . '/' . $litdeskFile;
    if (is_file($litdeskPath)) {
        require_once $litdeskPath;
    }
}

if (!function_exists('litdesk_format_short_datetime')) {
    /**
     * Memformat tanggal/waktu singkat dalam Bahasa Indonesia (contoh: 28 Nov 2026 14:30).
     */
    function litdesk_format_short_datetime(?string $dt): string
    {
        $s = trim((string)$dt);
        if ($s === '') {
            return '-';
        }
        $ts = strtotime($s);
        if ($ts === false) {
            return substr($s, 0, 16);
        }
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $m = $months[(int)date('n', $ts)] ?? date('M', $ts);
        return date('d', $ts) . ' ' . $m . ' ' . date('Y H:i', $ts);
    }
}
