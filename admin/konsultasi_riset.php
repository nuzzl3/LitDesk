<?php
/**
 * LitDesk — Controller Admin: Konsultasi Riset
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Config;
use LitDesk\Http;
use LitDesk\InputHelper;
use LitDesk\QuotaEngine;
use LitDesk\RisetActions;
use LitDesk\RisetRepository;
use LitDesk\Standards;

defined('INDEX_AUTH') or die('Direct access is not allowed!');

require_once __DIR__ . '/_bootstrap.inc.php';

$departments = $litdeskTablesReady ? Config::get($db, 'departments', Standards::getDefaultDepartments()) : Standards::getDefaultDepartments();
$researchServices = $litdeskTablesReady ? Standards::getConfiguredResearchServices($db) : Standards::getResearchServices();
$activeKrCodes = array_keys(array_filter($researchServices, static fn(array $m): bool => !empty($m['aktif'])));
$validRoles = Standards::getValidRoles();

// Ekspor CSV Antrean/Pendaftar atau Jadwal & Logbook Sesi (S5-01 / D-005 — tersedia di Sirkulasi & Pelaporan)
if ($litdeskTablesReady && InputHelper::get('export') === 'csv') {
    $scope = InputHelper::get('scope', 'sessions', 20);
    if ($scope === 'requests') {
        $reqRows = RisetRepository::listRequestsForExport($db, [
            'status' => InputHelper::get('status', '', 25),
            'jenis' => InputHelper::get('jenis', '', 30),
        ]);
        $csvHeaders = [
            'Kode Permintaan', 'Waktu Daftar', 'ID Anggota', 'Nama Pemustaka', 'Peran',
            'Unit Akademik', 'Kontak', 'Kode Program', 'Nama Program', 'Topik Riset',
            'Status Antrean', 'Kode Sesi', 'Tanggal Sesi', 'Hadir', 'Sumber Tiket Referensi',
        ];
        $csvData = [];
        foreach ($reqRows as $r) {
            $csvData[] = [
                $r['id_permintaan'] ?? '', $r['created_at'] ?? '', $r['member_id'] ?? '',
                $r['nama_pemustaka'] ?? '', $r['peran'] ?? '',
                $departments[$r['kode_prodi']]['nama'] ?? ($r['kode_prodi'] ?? ''),
                $r['kontak'] ?? '', $r['jenis_konsultasi'] ?? '',
                $researchServices[$r['jenis_konsultasi']]['nama'] ?? ($r['jenis_konsultasi'] ?? ''),
                $r['topik_riset'] ?? '', $r['status_antrean'] ?? '',
                $r['id_sesi'] ?? '', $r['tanggal_sesi'] ?? '',
                !empty($r['is_present']) ? 'Ya' : 'Tidak',
                $r['sumber_tiket_ref'] ?? '',
            ];
        }
        Http::sendCsv('litdesk-riset-pendaftar-' . date('Ymd') . '.csv', $csvHeaders, $csvData);
    }

    $sesRows = RisetRepository::listSessionsForExport($db, [
        'status' => InputHelper::get('status', '', 20),
        'tahun' => InputHelper::getInt('tahun', 0, 0, 2099),
        'jenis' => InputHelper::get('jenis', '', 30),
    ]);
    $csvHeaders = [
        'Kode Sesi', 'Tanggal Sesi', 'Jam Sesi', 'Kode Program', 'Nama Program',
        'Tipe Kelompok', 'Metode', 'Lokasi / Tautan', 'Terjadwal', 'Hadir',
        'Fase Selesai', 'Ringkasan Masalah', 'Saran Kunci', 'Tindak Lanjut',
        'Pustakawan', 'Status Sesi', 'Bukti',
    ];
    $csvData = [];
    foreach ($sesRows as $s) {
        $bukti = implode(' | ', array_filter([
            trim((string)($s['file_bukti'] ?? '')),
            trim((string)($s['link_bukti'] ?? '')),
        ]));
        $csvData[] = [
            $s['id_sesi'] ?? '', $s['tanggal_sesi'] ?? '', $s['jam_sesi'] ?? '',
            $s['jenis_konsultasi'] ?? '',
            $researchServices[$s['jenis_konsultasi']]['nama'] ?? ($s['jenis_konsultasi'] ?? ''),
            $s['tipe_kelompok'] ?? '', $s['metode'] ?? '', $s['lokasi_atau_link'] ?? '',
            (string)($s['jumlah_peserta_terjadwal'] ?? 0), (string)($s['jumlah_peserta_hadir'] ?? 0),
            $s['fase_selesai'] ?? '', $s['ringkasan_masalah'] ?? '',
            $s['saran_kunci'] ?? '', $s['tindak_lanjut'] ?? '',
            $s['nama_pustakawan'] ?? '', $s['status_sesi'] ?? '', $bukti,
        ];
    }
    Http::sendCsv('litdesk-riset-sesi-' . date('Ymd') . '.csv', $csvHeaders, $csvData);
}

$flashMsg = '';
$flashType = 'success';
$defaultSubtab = InputHelper::get('subtab', 'antrean');
if (!in_array($defaultSubtab, ['antrean', 'sesi', 'program'], true)) {
    $defaultSubtab = 'antrean';
}

if ($litdeskTablesReady && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['riset_action'])) {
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
        $act = InputHelper::post('riset_action', '', 40);
        $res = RisetActions::handleAdmin($act, $db, [
            'departments' => $departments,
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
        $researchServices = Standards::getConfiguredResearchServices($db);
        $activeKrCodes = array_keys(array_filter($researchServices, static fn(array $m): bool => !empty($m['aktif'])));
    }
}

$currentPage = InputHelper::getInt('page', 1, 1, 1000);
$quotaSummary = $litdeskTablesReady ? QuotaEngine::getQueueSummary($db, $activeKrCodes) : [];
$sessionCounts = ['scheduled' => 0, 'done' => 0, 'total' => 0];
$pagination = ['rows' => [], 'participants' => [], 'total' => 0, 'page' => 1, 'per_page' => 25, 'total_pages' => 1];

$statWaiting = 0;
$statReadyTopics = 0;
$populatedQueues = [];
$emptyQueues = [];

foreach ($quotaSummary as $code => $q) {
    if (empty($q['aktif'])) {
        continue;
    }
    $cnt = (int)$q['eval']['count'];
    $statWaiting += $cnt;
    if (!empty($q['eval']['ready'])) {
        $statReadyTopics++;
    }
    if ($cnt > 0) {
        $populatedQueues[$code] = $q;
    } else {
        $emptyQueues[$code] = $q;
    }
}

if ($litdeskTablesReady) {
    $sessionCounts = RisetRepository::getSessionCounts($db);
    $pagination = RisetRepository::paginateSessions($db, $currentPage, 25);
}

$sessions = $pagination['rows'];
$participantsBySession = $pagination['participants'];
$statScheduled = $sessionCounts['scheduled'];
$statDone = $sessionCounts['done'];
$selfUrl = Http::adminPluginUrl();
$swb = defined('SWB') ? SWB : '../';
$unitLbl = (string)($litdeskSettings['unit_label'] ?? 'Jurusan / Prodi');
$memberIdLbl = (string)($litdeskSettings['member_id_label'] ?? 'NIM / NIP');

$headerBtn = $can_write
    ? '<button type="button" class="s-btn btn btn-primary" data-toggle="modal" data-target="#modalAddRisetReq">+ Tambah Pendaftar</button>'
    : '';

litdesk_render_admin_header(
    'konsultasi_riset.php',
    'Konsultasi Riset',
    'Kelola antrean bimbingan riset (' . (int)$litdeskSettings['riset_min_quota'] . '–' . (int)$litdeskSettings['riset_max_quota'] . ' peserta/kelas bawaan), jadwal sesi, logbook, dan bahan ajar PDF.',
    $headerBtn
);

if (!$litdeskTablesReady) {
    litdesk_render_admin_footer();
    return;
}

if ($flashMsg !== '') {
    echo '<div class="alert alert-' . InputHelper::e($flashType) . '" role="status">' . InputHelper::e($flashMsg) . '</div>';
}

$viewDir = dirname(__DIR__) . '/views/admin/riset';
require $viewDir . '/antrean.php';
require $viewDir . '/sesi.php';
require $viewDir . '/program.php';
require $viewDir . '/modal-add-request.php';
require $viewDir . '/modal-schedule.php';
require $viewDir . '/modal-logbook.php';
require $viewDir . '/modal-program.php';

litdesk_render_admin_footer();
