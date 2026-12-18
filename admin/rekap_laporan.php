<?php
/**
 * LitDesk — Controller Admin: Laporan Rekap Bulanan & Tahunan Lintas 3 Layanan (S5-03 / LAP-20261218-07 1B)
 * Halaman 100% baca & ekspor saja (aktif di modul Pelaporan; pusat Ekspor CSV rekap & detail).
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Config;
use LitDesk\Http;
use LitDesk\InputHelper;
use LitDesk\LiterasiRepository;
use LitDesk\RefLogRepository;
use LitDesk\ReportRepository;
use LitDesk\RisetRepository;
use LitDesk\Standards;

defined('INDEX_AUTH') or die('Direct access is not allowed!');

require_once __DIR__ . '/_bootstrap.inc.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(403);
    die('<div class="errorBox">Halaman Rekap Laporan bersifat baca dan ekspor saja.</div>');
}

$monthNames = ReportRepository::getMonthNames();
$selectedYear = InputHelper::getInt('tahun', (int)date('Y'), 2020, 2099);
$selectedMonthRaw = InputHelper::getInt('bulan', 0, 0, 12);
$selectedMonth = $selectedMonthRaw > 0 ? $selectedMonthRaw : null;
$departments = $litdeskTablesReady ? Config::get($db, 'departments', Standards::getDefaultDepartments()) : Standards::getDefaultDepartments();
$unitLbl = (string)($litdeskSettings['unit_label'] ?? 'Jurusan / Prodi');
$periodLabel = $selectedMonth !== null
    ? ($monthNames[$selectedMonth] . ' ' . $selectedYear)
    : ('Tahun ' . $selectedYear . ' (Semua Bulan)');
$exportLimit = 5000;

// Ekspor CSV Rekap Bulanan, Sebaran Unit, atau Detail 3 Layanan (S5-03 / LAP-20261218-07 1B — 100% Baca & Ekspor)
if ($litdeskTablesReady && InputHelper::get('export') === 'csv') {
    $scope = InputHelper::get('scope', 'monthly', 25);
    $periodSlug = $selectedMonth !== null ? sprintf('%04d-%02d', $selectedYear, $selectedMonth) : (string)$selectedYear;

    if ($scope === 'ref') {
        $expRows = RefLogRepository::listForExport($db, ['tahun' => $selectedYear], $exportLimit);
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
        $csvData = Http::withLimitNotice($csvData, $exportLimit, count($csvHeaders));
        Http::sendCsv("litdesk-referensi-{$selectedYear}.csv", $csvHeaders, $csvData);
    }

    if ($scope === 'riset_requests' || $scope === 'riset_sessions') {
        $researchServices = Standards::getConfiguredResearchServices($db);
        if ($scope === 'riset_requests') {
            $reqRows = RisetRepository::listRequestsForExport($db, ['tahun' => $selectedYear], $exportLimit);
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
            $csvData = Http::withLimitNotice($csvData, $exportLimit, count($csvHeaders));
            Http::sendCsv("litdesk-riset-pendaftar-{$selectedYear}.csv", $csvHeaders, $csvData);
        }

        $sesRows = RisetRepository::listSessionsForExport($db, ['tahun' => $selectedYear]);
        $csvHeaders = [
            'Kode Sesi', 'Tanggal Sesi', 'Jam Sesi', 'Kode Program', 'Nama Program',
            'Tipe Kelompok', 'Metode', 'Lokasi / Tautan', 'Terjadwal', 'Hadir',
            'Fase Selesai', 'Ringkasan Masalah', 'Saran Kunci', 'Tindak Lanjut',
            'Pustakawan', 'Status Sesi', 'Bukti',
        ];
        $csvData = [];
        foreach ($sesRows as $s) {
            $bukti = implode(' | ', array_filter([trim((string)($s['file_bukti'] ?? '')), trim((string)($s['link_bukti'] ?? ''))]));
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
        Http::sendCsv("litdesk-riset-sesi-{$selectedYear}.csv", $csvHeaders, $csvData);
    }

    if ($scope === 'literasi') {
        $litPrograms = Standards::getConfiguredLiteracyPrograms($db);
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

    if ($scope === 'unit') {
        $unitRows = ReportRepository::getDepartmentBreakdown($db, $selectedYear, $selectedMonth, $departments);
        $csvHeaders = ['Kode Unit', $unitLbl, 'Reference Desk', 'Pendaftar Riset', 'Peserta Literasi', 'Total Layanan'];
        $csvData = [];
        foreach ($unitRows as $u) {
            $csvData[] = [$u['kode'], $u['nama'], (string)$u['ref'], (string)$u['riset'], (string)$u['lit'], (string)$u['total']];
        }
        Http::sendCsv("litdesk-rekap-unit-{$periodSlug}.csv", $csvHeaders, $csvData);
    }

    $monthly = ReportRepository::getMonthlyBreakdown($db, $selectedYear);
    $csvHeaders = [
        'Bulan', 'Ref Total', 'Ref Luring', 'Ref Daring', 'Ref Dijawab/Selesai',
        'Riset Pendaftar', 'Riset Sesi Selesai', 'Riset Peserta Hadir',
        'Literasi Kegiatan Terlaksana', 'Literasi Peserta Hadir', 'Literasi Skor Rata-Rata',
    ];
    $csvData = [];
    foreach ($monthly['months'] as $mNum => $m) {
        if ($selectedMonth !== null && $mNum !== $selectedMonth) {
            continue;
        }
        $csvData[] = [
            $m['label'] . ' ' . $selectedYear,
            (string)$m['ref_total'], (string)$m['ref_luring'], (string)$m['ref_daring'], (string)$m['ref_resolved'],
            (string)$m['riset_requests'], (string)$m['riset_sessions_done'], (string)$m['riset_present'],
            (string)$m['lit_events_done'], (string)$m['lit_attendees'],
            $m['lit_avg_score'] !== null ? (string)$m['lit_avg_score'] : '',
        ];
    }
    if ($selectedMonth === null) {
        $t = $monthly['totals'];
        $csvData[] = [
            'TOTAL ' . $selectedYear,
            (string)$t['ref_total'], (string)$t['ref_luring'], (string)$t['ref_daring'], (string)$t['ref_resolved'],
            (string)$t['riset_requests'], (string)$t['riset_sessions_done'], (string)$t['riset_present'],
            (string)$t['lit_events_done'], (string)$t['lit_attendees'],
            $t['lit_avg_score'] !== null ? (string)$t['lit_avg_score'] : '',
        ];
    }
    Http::sendCsv("litdesk-rekap-bulanan-{$periodSlug}.csv", $csvHeaders, $csvData);
}

$availableYears = $litdeskTablesReady ? ReportRepository::getAvailableYears($db) : [(int)date('Y')];
if (!in_array($selectedYear, $availableYears, true)) {
    $availableYears[] = $selectedYear;
    rsort($availableYears, SORT_NUMERIC);
}

$summary = $litdeskTablesReady ? ReportRepository::getSummary($db, $selectedYear, $selectedMonth) : [
    'ref' => ['total' => 0, 'luring' => 0, 'daring' => 0, 'resolved' => 0, 'escalated' => 0, 'avg_duration' => null],
    'riset' => ['requests' => 0, 'sessions_total' => 0, 'sessions_done' => 0, 'sessions_scheduled' => 0, 'participants_scheduled' => 0, 'participants_present' => 0],
    'lit' => ['events_total' => 0, 'events_done' => 0, 'registrations' => 0, 'attendees' => 0, 'avg_score' => null],
];
$monthlyData = $litdeskTablesReady ? ReportRepository::getMonthlyBreakdown($db, $selectedYear) : ['months' => [], 'totals' => []];
$deptRows = $litdeskTablesReady ? ReportRepository::getDepartmentBreakdown($db, $selectedYear, $selectedMonth, $departments) : [];
$roleRows = $litdeskTablesReady ? ReportRepository::getRoleBreakdown($db, $selectedYear, $selectedMonth) : [];
$exportTruncated = max((int)($monthlyData['totals']['ref_total'] ?? 0), (int)($monthlyData['totals']['riset_requests'] ?? 0)) >= $exportLimit;

$csvMonthlyUrl = Http::adminPluginUrl(['tahun' => $selectedYear, 'bulan' => $selectedMonthRaw, 'export' => 'csv', 'scope' => 'monthly']);
$csvUnitUrl = Http::adminPluginUrl(['tahun' => $selectedYear, 'bulan' => $selectedMonthRaw, 'export' => 'csv', 'scope' => 'unit']);
$csvRefUrl = Http::adminPluginUrl(['tahun' => $selectedYear, 'export' => 'csv', 'scope' => 'ref']);
$csvRisetReqUrl = Http::adminPluginUrl(['tahun' => $selectedYear, 'export' => 'csv', 'scope' => 'riset_requests']);
$csvRisetSesUrl = Http::adminPluginUrl(['tahun' => $selectedYear, 'export' => 'csv', 'scope' => 'riset_sessions']);
$csvLitUrl = Http::adminPluginUrl(['tahun' => $selectedYear, 'export' => 'csv', 'scope' => 'literasi']);
$headerBtn = '<button type="button" class="s-btn btn btn-default litdesk-no-print" data-litdesk-print="1">Cetak Laporan</button>';

litdesk_render_admin_header(
    'rekap_laporan.php',
    'Rekap Laporan LitDesk',
    'Ringkasan kinerja bulanan & tahunan lintas layanan Reference Desk, Konsultasi Riset, dan Literasi Informasi.',
    $headerBtn
);

if (!$litdeskTablesReady) {
    litdesk_render_admin_footer();
    return;
}

require dirname(__DIR__) . '/views/admin/rekap.php';

litdesk_render_admin_footer();
