<?php
/**
 * LitDesk — Controller Admin: Pengaturan LitDesk
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Config;
use LitDesk\InputHelper;
use LitDesk\SettingsActions;
use LitDesk\Standards;

defined('INDEX_AUTH') or die('Direct access is not allowed!');

require_once __DIR__ . '/_bootstrap.inc.php';

if ($litdeskMod !== 'system') {
    http_response_code(403);
    die('<div class="errorBox">Pengaturan LitDesk hanya dapat diakses melalui modul Sistem oleh Administrator.</div>');
}

$flashMsg = '';
$flashType = 'success';
$defaultSubtab = InputHelper::get('subtab', 'identitas');
if (!in_array($defaultSubtab, ['identitas', 'kebijakan', 'unit', 'demo'], true)) {
    $defaultSubtab = 'identitas';
}

if ($litdeskTablesReady && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['settings_action'])) {
    if (!$can_manage_settings) {
        http_response_code(403);
        $flashMsg = 'Hanya Administrator Sistem yang memiliki hak akses untuk mengubah pengaturan LitDesk melalui modul Sistem.';
        $flashType = 'danger';
    } elseif (!InputHelper::verifyCsrfToken(InputHelper::post('csrf_token', '', 128))) {
        $flashMsg = 'Token keamanan formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $flashType = 'danger';
    } else {
        $act = InputHelper::post('settings_action', '', 40);
        $res = SettingsActions::handleAdmin($act, $db, $litdeskSettings);
        $defaultSubtab = $res['subtab'];
        $flashMsg = $res['message'];
        $flashType = $res['type'];
        if ($res['ok'] && !empty($res['toast_title'])) {
            utility::jsToastr($res['toast_title'], $flashMsg, $res['toast_type'] ?? 'success');
        }
        $litdeskSettings = Standards::getSettings($db);
    }
}

$themePresets = Standards::getThemePresets();
$unitLbl = (string)($litdeskSettings['unit_label'] ?? 'Jurusan / Prodi');
$departments = $litdeskTablesReady
    ? Config::get($db, 'departments', Standards::getDefaultDepartments())
    : Standards::getDefaultDepartments();
$hasDefaultSamples = isset($departments['PRODI_A']) || isset($departments['PRODI_B']) || isset($departments['PRODI_C']);

$demoCount = 0;
if ($litdeskTablesReady) {
    try {
        $demoCount = (int)$db->query(
            "SELECT
                (SELECT COUNT(*) FROM `plg_litdesk_ref_logs` WHERE `id_tiket` LIKE 'REF-DEMO-%')
                + (SELECT COUNT(*) FROM `plg_litdesk_riset_requests` WHERE `id_permintaan` LIKE 'REQ-DEMO-%')
                + (SELECT COUNT(*) FROM `plg_litdesk_lit_events` WHERE `id_kegiatan` LIKE 'LIT-DEMO-%')"
        )->fetchColumn();
    } catch (\Throwable $e) {
        $demoCount = 0;
    }
}

litdesk_render_admin_header(
    'pengaturan_litdesk.php',
    'Pengaturan LitDesk',
    'Atur profil perpustakaan, warna tema, kuota kelas, daftar ' . $unitLbl . ', dan data contoh.'
);

if ($flashMsg !== '') {
    echo '<div class="alert alert-' . InputHelper::e($flashType) . '" role="status">' . InputHelper::e($flashMsg) . '</div>';
}

if (!$can_manage_settings && empty($litdeskIsReportingMode)) {
    echo '<div class="alert alert-info small"><strong>Mode Baca Saja:</strong> Perubahan pengaturan LitDesk hanya dapat dilakukan oleh Administrator Sistem.</div>';
}

if ($litdeskTablesReady) {
    $viewDir = dirname(__DIR__) . '/views/admin/pengaturan';
    require $viewDir . '/identitas.php';
    require $viewDir . '/kebijakan.php';
    require $viewDir . '/unit.php';
    require $viewDir . '/demo.php';
}

litdesk_render_admin_footer();
