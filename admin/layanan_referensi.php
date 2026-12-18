<?php
/**
 * LitDesk — Controller Admin: Reference Desk & Asisten Chat
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Config;
use LitDesk\Http;
use LitDesk\InputHelper;
use LitDesk\RefLogRepository;
use LitDesk\ReferensiActions;
use LitDesk\Standards;

defined('INDEX_AUTH') or die('Direct access is not allowed!');

require_once __DIR__ . '/_bootstrap.inc.php';

$departments = $litdeskTablesReady ? Config::get($db, 'departments', Standards::getDefaultDepartments()) : Standards::getDefaultDepartments();
$refServices = $litdeskTablesReady ? Standards::getConfiguredReferenceServices($db) : Standards::getReferenceServices();
$researchServices = $litdeskTablesReady ? Standards::getConfiguredResearchServices($db) : Standards::getResearchServices();
$activeKrCodes = array_keys(array_filter($researchServices, static fn(array $m): bool => !empty($m['aktif'])));
$chatbotFlow = $litdeskTablesReady ? Config::get($db, 'chatbot_flow', Standards::getDefaultChatbotFlow()) : Standards::getDefaultChatbotFlow();
if (!is_array($chatbotFlow) || empty($chatbotFlow['nodes']) || !is_array($chatbotFlow['nodes'])) {
    $chatbotFlow = Standards::getDefaultChatbotFlow();
}
$validRoles = Standards::getValidRoles();

$flashMsg = '';
$flashType = 'success';
$defaultSubtab = InputHelper::get('subtab', 'inbox');
if (!in_array($defaultSubtab, ['inbox', 'chatbot', 'kategori'], true)) {
    $defaultSubtab = 'inbox';
}

if ($litdeskTablesReady && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ref_action'])) {
    if (!$can_write) {
        http_response_code(403);
        $flashMsg = !empty($litdeskIsReportingMode)
            ? 'Mode Pelaporan hanya mengizinkan baca dan ekspor. Untuk mencatat atau mengubah data, buka LitDesk melalui modul Sirkulasi.'
            : 'Anda tidak memiliki hak akses tulis pada modul ini.';
        $flashType = 'danger';
    } elseif (!InputHelper::verifyCsrfToken(InputHelper::post('csrf_token', '', 128))) {
        $flashMsg = 'Token keamanan formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $flashType = 'danger';
    } else {
        $act = InputHelper::post('ref_action', '', 30);
        $res = ReferensiActions::handleAdmin($act, $db, [
            'departments' => $departments,
            'ref_services' => $refServices,
            'research_services' => $researchServices,
            'valid_roles' => $validRoles,
            'admin_user' => $litdeskAdminUser,
            'settings' => $litdeskSettings,
        ]);
        $defaultSubtab = $res['subtab'];
        $flashMsg = $res['message'];
        $flashType = $res['type'];
        if ($res['ok'] && !empty($res['toast_title'])) {
            utility::jsToastr($res['toast_title'], $flashMsg, 'success');
        }
        $chatbotFlow = Config::get($db, 'chatbot_flow', Standards::getDefaultChatbotFlow());
        $refServices = Standards::getConfiguredReferenceServices($db);
    }
}

$filterKanal = InputHelper::get('kanal', '');
$filterStatus = InputHelper::get('status', '');
$filterQ = InputHelper::get('q', '', 80);
$currentPage = InputHelper::getInt('page', 1, 1, 1000);
$filters = ['kanal' => $filterKanal, 'status' => $filterStatus, 'q' => $filterQ];

$counts = ['baru' => 0, 'daring' => 0, 'luring' => 0, 'eskalasi' => 0];
$pagination = ['rows' => [], 'total' => 0, 'page' => 1, 'per_page' => 25, 'total_pages' => 1];

if ($litdeskTablesReady) {
    $counts = RefLogRepository::getMetricCounts($db);

    if (InputHelper::get('export') === 'csv') {
        $expRows = RefLogRepository::listForExport($db, $filters, 5000);
        $csvHeaders = [
            'Kode Tiket', 'Tanggal Dibuat', 'Kanal', 'Kategori', 'ID Anggota', 'Nama Pemustaka',
            'Peran', 'Unit Akademik', 'Kontak', 'Topik Pertanyaan', 'Jawaban / Rekomendasi',
            'ID Biblio', 'Durasi (Menit)', 'Status', 'ID Rujukan Riset', 'Pustakawan', 'Waktu Respon',
        ];
        $csvData = [];
        foreach ($expRows as $er) {
            $csvData[] = [
                $er['id_tiket'] ?? '', $er['created_at'] ?? '', $er['kanal'] ?? '', $er['jenis_sublayanan'] ?? '',
                $er['member_id'] ?? '', $er['nama_pemustaka'] ?? '', $er['peran'] ?? '', $er['kode_prodi'] ?? '',
                $er['kontak'] ?? '', $er['topik_pertanyaan'] ?? '', $er['sumber_direkomendasikan'] ?? '',
                $er['biblio_id'] ?? '', $er['durasi_menit'] ?? 0, $er['status_layanan'] ?? '',
                $er['id_eskalasi_riset'] ?? '', $er['nama_pustakawan'] ?? '', $er['responded_at'] ?? '',
            ];
        }
        Http::sendCsv('litdesk_reference_logs_' . date('Ymd_His') . '.csv', $csvHeaders, $csvData);
    }

    $pagination = RefLogRepository::paginate($db, $filters, $currentPage, 25);
}

$rows = $pagination['rows'];
$selfUrl = Http::adminPluginUrl();
$hasFilter = ($filterKanal !== '' || $filterStatus !== '' || $filterQ !== '');
$unitLbl = (string)($litdeskSettings['unit_label'] ?? 'Jurusan / Prodi');
$memberIdLbl = (string)($litdeskSettings['member_id_label'] ?? 'NIM / NIP');

$headerBtn = $can_write
    ? '<button type="button" class="s-btn btn btn-primary" data-toggle="modal" data-target="#modalQuickRef">+ Catat Layanan Tatap Muka</button>'
    : '';

litdesk_render_admin_header(
    'layanan_referensi.php',
    'Reference Desk & Asisten Chat',
    'Kelola tiket pertanyaan pemustaka, catat layanan tatap muka, atur Asisten Chat, dan rujuk ke Konsultasi Riset.',
    $headerBtn
);

if (!$litdeskTablesReady) {
    litdesk_render_admin_footer();
    return;
}

if ($flashMsg !== '') {
    echo '<div class="alert alert-' . InputHelper::e($flashType) . '" role="status">' . InputHelper::e($flashMsg) . '</div>';
}

$viewDir = dirname(__DIR__) . '/views/admin/referensi';
require $viewDir . '/inbox.php';
require $viewDir . '/chatbot-editor.php';
require $viewDir . '/categories.php';
require $viewDir . '/modal-quicklog.php';
require $viewDir . '/modal-respond.php';
require $viewDir . '/modal-escalate.php';
require $viewDir . '/modal-chatbot-node.php';
require $viewDir . '/modal-category.php';

litdesk_render_admin_footer();
