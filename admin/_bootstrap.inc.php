<?php
/**
 * LitDesk — Bootstrap Admin (Auth, Privilege, DB, Settings & AJAX Autocomplete)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use SLiMS\DB;
use LitDesk\Standards;
use LitDesk\InputHelper;
use LitDesk\MemberLookup;

defined('INDEX_AUTH') or die('Direct access is not allowed!');

require SB . 'admin/default/session.inc.php';
require SB . 'admin/default/session_check.inc.php';

require_once dirname(__DIR__) . '/bootstrap.php';

$rawMod = isset($_GET['mod']) && is_string($_GET['mod']) ? $_GET['mod'] : '';
$litdeskPriv = InputHelper::resolveAdminPrivileges(
    $rawMod,
    utility::havePrivilege('circulation', 'r'),
    utility::havePrivilege('circulation', 'w'),
    utility::havePrivilege('reporting', 'r'),
    utility::havePrivilege('system', 'r'),
    utility::havePrivilege('system', 'w'),
    (int)($_SESSION['uid'] ?? 0)
);
$litdeskMod = $litdeskPriv['mod'];
$can_read = $litdeskPriv['can_read'];
$can_write = $litdeskPriv['can_write'];
$can_manage_settings = $litdeskPriv['can_manage_settings'];
$litdeskIsReportingMode = $litdeskPriv['is_reporting_mode'];

if (!$can_read) {
    http_response_code(403);
    die('<div class="errorBox">' . __('You are not authorized to view this section') . '</div>');
}

$db = DB::getInstance();
$csrfToken = InputHelper::getCsrfToken();

$litdeskTablesReady = false;
try {
    $db->query('SELECT 1 FROM `plg_litdesk_config` LIMIT 1');
    $litdeskTablesReady = true;
} catch (\Throwable $e) {
    $litdeskTablesReady = false;
}

$litdeskSettings = $litdeskTablesReady ? Standards::getSettings($db) : Standards::getDefaultSettings();
if (empty($litdeskSettings['library_name_resolved'])) {
    $litdeskSettings['library_name_resolved'] = $GLOBALS['sysconf']['library_name'] ?? 'Perpustakaan Kampus';
}
if (empty($litdeskSettings['accent_color_dark'])) {
    $litdeskSettings['accent_color_dark'] = InputHelper::darkenHex((string)($litdeskSettings['accent_color'] ?? '#0f766e'), 18);
}
if (empty($litdeskSettings['accent_color_soft'])) {
    $litdeskSettings['accent_color_soft'] = InputHelper::hexToSoftBg((string)($litdeskSettings['accent_color'] ?? '#0f766e'));
}
if (empty($litdeskSettings['accent_color_border'])) {
    $litdeskSettings['accent_color_border'] = InputHelper::hexToSoftBorder((string)($litdeskSettings['accent_color'] ?? '#0f766e'));
}
if (empty($litdeskSettings['accent_on_color'])) {
    $litdeskSettings['accent_on_color'] = InputHelper::getContrastTextColor((string)($litdeskSettings['accent_color'] ?? '#0f766e'));
}
if (!isset($litdeskSettings['accent_contrast_white'])) {
    $litdeskSettings['accent_contrast_white'] = round(InputHelper::contrastRatio((string)($litdeskSettings['accent_color'] ?? '#0f766e'), '#ffffff'), 2);
}

// Endpoint AJAX terpusat admin: Live Autocomplete Anggota & Katalog Biblio
if (isset($_GET['litdesk_ajax'])) {
    $ajaxType = InputHelper::get('litdesk_ajax', '', 30);
    $q = InputHelper::get('q', '', 100);
    if ($ajaxType === 'lookup_member') {
        InputHelper::sendJson(['ok' => true, 'items' => MemberLookup::adminSearchMembers($db, $q, 8)]);
    }
    if ($ajaxType === 'lookup_biblio') {
        InputHelper::sendJson(['ok' => true, 'items' => MemberLookup::searchBiblio($db, $q, 8)]);
    }
    InputHelper::sendJson(['ok' => false, 'message' => 'Permintaan tidak valid.'], 400);
}

$litdeskAdminUser = [
    'uid' => (int)($_SESSION['uid'] ?? 0),
    'realname' => (string)($_SESSION['realname'] ?? $_SESSION['uname'] ?? 'Pustakawan'),
];

if (!function_exists('litdesk_render_admin_header')) {
    function litdesk_render_admin_header(string $activeFile, string $pageTitle, string $pageDesc, string $primaryActionsHtml = ''): void
    {
        global $litdeskTablesReady, $litdeskSettings, $litdeskIsReportingMode;
        require dirname(__DIR__) . '/views/partials/admin-header.php';
    }
}

if (!function_exists('litdesk_render_admin_footer')) {
    function litdesk_render_admin_footer(): void
    {
        require dirname(__DIR__) . '/views/partials/admin-footer.php';
    }
}
