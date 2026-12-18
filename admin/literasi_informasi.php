<?php
/**
 * LitDesk — Controller Admin: Literasi Informasi & Orientasi
 * Mendukung manajemen pendaftar, kontrol wajib-daftar/kuota/presensi & Ekspor CSV (UB-15 / 5A / D-005).
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Config;
use LitDesk\Http;
use LitDesk\InputHelper;
use LitDesk\LiterasiActions;
use LitDesk\LiterasiRegistrationRepository;
use LitDesk\LiterasiRepository;
use LitDesk\Standards;

defined('INDEX_AUTH') or die('Direct access is not allowed!');

require_once __DIR__ . '/_bootstrap.inc.php';

$selectedYear = InputHelper::getInt('tahun', (int)date('Y'), 2020, 2099);
$currentPage = InputHelper::getInt('page', 1, 1, 1000);
$departments = $litdeskTablesReady ? Config::get($db, 'departments', Standards::getDefaultDepartments()) : Standards::getDefaultDepartments();
$litPrograms = $litdeskTablesReady ? Standards::getConfiguredLiteracyPrograms($db) : Standards::getLiteracyPrograms();
$validRoles = Standards::getValidRoles();

// Endpoint AJAX modal Pendaftar & Presensi (5A — baca-saja, tersedia di Sirkulasi & Pelaporan)
if ($litdeskTablesReady && InputHelper::get('lit_ajax') === 'participants') {
    $kegId = InputHelper::get('id_kegiatan', '', 30);
    $stFilter = InputHelper::get('status', '', 20);
    if ($kegId === '') {
        Http::sendJson(['ok' => false, 'message' => 'ID kegiatan tidak valid.'], 400);
    }
    $items = LiterasiRegistrationRepository::listCombinedParticipantsForEvent($db, $kegId, $stFilter);
    Http::sendJson(['ok' => true, 'items' => $items]);
}

// Ekspor CSV Peserta Kegiatan atau Rekap Kalender Tahunan (5A / S5-01 / D-005 — tersedia di Sirkulasi & Pelaporan)
if ($litdeskTablesReady && InputHelper::get('export') === 'csv') {
    $scope = InputHelper::get('scope', 'calendar', 20);
    if ($scope === 'event') {
        $kegId = InputHelper::get('id_kegiatan', '', 30);
        $stFilter = InputHelper::get('status', '', 20);
        $rows = $kegId !== '' ? LiterasiRegistrationRepository::listCombinedParticipantsForEvent($db, $kegId, $stFilter) : [];
        $csvHeaders = [
            'Kode Pendaftaran', 'Kode Presensi', 'ID Anggota', 'Nama Peserta', 'Email Anggota (SLiMS)',
            'Peran', 'Unit Akademik', 'Status', 'Sumber', 'Waktu Daftar', 'Waktu Hadir', 'Skor Kepuasan', 'Umpan Balik',
        ];
        $csvData = [];
        foreach ($rows as $r) {
            $csvData[] = [
                $r['id_pendaftaran'] ?? '', $r['id_presensi'] ?? '', $r['member_id'] ?? '',
                $r['nama_peserta'] ?? '', $r['member_email'] ?? '', $r['peran'] ?? '',
                $departments[$r['kode_prodi']]['nama'] ?? ($r['kode_prodi'] ?? ''),
                $r['status_efektif'] ?? '', $r['sumber_daftar'] ?? '',
                $r['registered_at'] ?? '', $r['attended_at'] ?? '',
                $r['tingkat_kepuasan'] ?? '', $r['umpan_balik'] ?? '',
            ];
        }
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '', $kegId) ?: 'kegiatan';
        Http::sendCsv("litdesk-peserta-{$safeCode}.csv", $csvHeaders, $csvData);
    }

    $calRows = LiterasiRepository::listForCalendarExport($db, $selectedYear);
    $csvHeaders = [
        'Kode Kegiatan', 'Tanggal', 'Jam', 'Judul Kegiatan', 'Program', 'Metode', 'Lokasi / Tautan',
        'Narasumber', 'Wajib Daftar', 'Kuota', 'Terdaftar Aktif', 'Peserta Hadir', 'Skor Rata-Rata',
        'Mode Presensi', 'Status',
    ];
    $csvData = [];
    foreach ($calRows as $c) {
        $csvData[] = [
            $c['id_kegiatan'] ?? '', $c['tanggal_pelaksanaan'] ?? '', $c['jam_pelaksanaan'] ?? '',
            $c['judul_kegiatan'] ?? '', $litPrograms[$c['kategori_program']]['singkat'] ?? ($c['kategori_program'] ?? ''),
            $c['metode'] ?? '', $c['lokasi_atau_link'] ?? '', $c['narasumber'] ?? '',
            !empty($c['wajib_daftar']) ? 'Ya' : 'Tidak',
            $c['kuota_peserta'] !== null ? (string)$c['kuota_peserta'] : 'Tanpa Batas',
            (string)($c['jumlah_terdaftar'] ?? 0), (string)($c['jumlah_peserta_hadir'] ?? 0),
            $c['skor_evaluasi_rata2'] !== null ? (string)$c['skor_evaluasi_rata2'] : '',
            $c['mode_presensi'] ?? 'OTOMATIS_HARI_H', $c['status_kegiatan'] ?? '',
        ];
    }
    Http::sendCsv("litdesk-literasi-{$selectedYear}.csv", $csvHeaders, $csvData);
}

$flashMsg = '';
$flashType = 'success';
$defaultSubtab = InputHelper::get('subtab', 'kalender');
if (!in_array($defaultSubtab, ['kalender', 'program'], true)) {
    $defaultSubtab = 'kalender';
}

if ($litdeskTablesReady && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lit_action'])) {
    $wantJson = InputHelper::post('lit_ajax', '', 5) === '1';
    if (!$can_write) {
        $msg = !empty($litdeskIsReportingMode)
            ? 'Mode Pelaporan hanya mengizinkan baca dan ekspor. Untuk mencatat atau mengubah data, buka LitDesk melalui modul Sirkulasi.'
            : 'Anda tidak memiliki hak akses tulis pada modul ini.';
        if ($wantJson) Http::sendJson(['ok' => false, 'message' => $msg], 403);
        http_response_code(403);
        $flashMsg = $msg;
        $flashType = 'danger';
    } elseif (!InputHelper::verifyCsrfToken(InputHelper::post('csrf_token', '', 128))) {
        $msg = 'Token keamanan formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
        if ($wantJson) Http::sendJson(['ok' => false, 'message' => $msg], 403);
        $flashMsg = $msg;
        $flashType = 'danger';
    } else {
        $act = InputHelper::post('lit_action', '', 30);
        $res = LiterasiActions::handleAdmin($act, $db, [
            'departments' => $departments,
            'lit_programs' => $litPrograms,
            'admin_user' => $litdeskAdminUser,
            'settings' => $litdeskSettings,
        ]);
        if ($wantJson) {
            Http::sendJson(['ok' => $res['ok'], 'message' => $res['message']], $res['ok'] ? 200 : 409);
        }
        $defaultSubtab = $res['subtab'];
        $flashMsg = $res['message'];
        $flashType = $res['type'];
        if (!empty($res['selected_year'])) {
            $selectedYear = (int)$res['selected_year'];
        }
        if ($res['ok'] && !empty($res['toast_title'])) {
            utility::jsToastr($res['toast_title'], $flashMsg, 'success');
        }
        $litPrograms = Standards::getConfiguredLiteracyPrograms($db);
    }
}

$kpi = ['total' => 0, 'executed' => 0, 'total_attendees' => 0];
$pagination = ['rows' => [], 'attendees' => [], 'registered_counts' => [], 'total' => 0, 'page' => 1, 'per_page' => 25, 'total_pages' => 1];
$pendingH1Count = 0;

if ($litdeskTablesReady) {
    $kpi = LiterasiRepository::getYearKpi($db, $selectedYear);
    $pagination = LiterasiRepository::paginateByYear($db, $selectedYear, $currentPage, 25);
    if ($can_write) {
        $pendingH1Count = count(LiterasiRegistrationRepository::listPendingH1Reminders($db));
    }
}

$events = $pagination['rows'];
$attendeesByEvent = $pagination['attendees'];
$registeredCounts = $pagination['registered_counts'] ?? [];
$selfUrl = Http::adminPluginUrl(['tahun' => $selectedYear]);
$swb = defined('SWB') ? SWB : '../';
$unitLbl = (string)($litdeskSettings['unit_label'] ?? 'Jurusan / Prodi');
$memberIdLbl = (string)($litdeskSettings['member_id_label'] ?? 'NIM / NIP');

$headerBtn = $can_write
    ? '<button type="button" class="s-btn btn btn-primary" data-toggle="modal" data-target="#modalCreateLit">+ Tambah Kegiatan</button>'
    : '';

litdesk_render_admin_header(
    'literasi_informasi.php',
    'Literasi Informasi & Orientasi',
    'Kelola jadwal kelas literasi informasi, pendaftaran wajib, presensi peserta, evaluasi kegiatan, dan modul bahan ajar PDF.',
    $headerBtn
);

if (!$litdeskTablesReady) {
    litdesk_render_admin_footer();
    return;
}

if ($flashMsg !== '') {
    echo '<div class="alert alert-' . InputHelper::e($flashType) . '" role="status">' . InputHelper::e($flashMsg) . '</div>';
}

$viewDir = dirname(__DIR__) . '/views/admin/literasi';
require $viewDir . '/kalender.php';
require $viewDir . '/program.php';
require $viewDir . '/modal-create.php';
require $viewDir . '/modal-evaluate.php';
require $viewDir . '/modal-attendees.php';
require $viewDir . '/modal-program.php';

litdesk_render_admin_footer();
