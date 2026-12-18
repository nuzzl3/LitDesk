<?php
/**
 * LitDesk — Repository SQL Agregasi Laporan Rekap Bulanan & Tahunan Lintas 3 Layanan (S5-03)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class ReportRepository
{
    /** @return array<int, string> */
    public static function getMonthNames(): array
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
    }

    /**
     * Menghitung rentang setengah-terbuka [start, end) agar kompatibel dengan indeks tanggal/DATETIME.
     *
     * @return array{start_dt: string, end_dt: string, start_date: string, end_date: string}
     */
    public static function buildPeriodRange(int $year, ?int $month = null): array
    {
        $y = max(2020, min(2099, $year));
        if ($month !== null && $month >= 1 && $month <= 12) {
            $m = $month;
            $nextY = $m === 12 ? $y + 1 : $y;
            $nextM = $m === 12 ? 1 : $m + 1;
            $startDate = sprintf('%04d-%02d-01', $y, $m);
            $endDate = sprintf('%04d-%02d-01', $nextY, $nextM);
        } else {
            $startDate = sprintf('%04d-01-01', $y);
            $endDate = sprintf('%04d-01-01', $y + 1);
        }
        return [
            'start_dt' => $startDate . ' 00:00:00',
            'end_dt' => $endDate . ' 00:00:00',
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    /**
     * Mengambil daftar tahun yang tersedia pada seluruh layanan (+ tahun berjalan).
     *
     * @return array<int, int>
     */
    public static function getAvailableYears(PDO $db): array
    {
        $cur = (int)date('Y');
        $years = [$cur => true];
        $queries = [
            'SELECT DISTINCT YEAR(`created_at`) FROM `plg_litdesk_ref_logs`',
            'SELECT DISTINCT YEAR(`tanggal_sesi`) FROM `plg_litdesk_riset_sessions`',
            'SELECT DISTINCT `tahun` FROM `plg_litdesk_lit_events`',
        ];
        foreach ($queries as $sql) {
            try {
                foreach ($db->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $yr) {
                    $yi = (int)$yr;
                    if ($yi >= 2020 && $yi <= 2099) {
                        $years[$yi] = true;
                    }
                }
            } catch (\Throwable $e) {
                // Abaikan jika tabel belum tersedia
            }
        }
        $list = array_keys($years);
        rsort($list, SORT_NUMERIC);
        return $list;
    }

    /**
     * Ringkasan KPI lintas 3 layanan untuk periode tahunan atau bulanan.
     *
     * @return array{ref: array<string, mixed>, riset: array<string, mixed>, lit: array<string, mixed>}
     */
    public static function getSummary(PDO $db, int $year, ?int $month = null): array
    {
        $r = self::buildPeriodRange($year, $month);

        $stRef = $db->prepare(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN `kanal` = 'Luring' THEN 1 ELSE 0 END) AS luring,
                    SUM(CASE WHEN `kanal` = 'Daring' THEN 1 ELSE 0 END) AS daring,
                    SUM(CASE WHEN `status_layanan` IN ('DIJAWAB','SELESAI') THEN 1 ELSE 0 END) AS resolved,
                    SUM(CASE WHEN `status_layanan` = 'ESKALASI_RISET' THEN 1 ELSE 0 END) AS escalated,
                    AVG(`durasi_menit`) AS avg_duration
             FROM `plg_litdesk_ref_logs`
             WHERE `created_at` >= :s AND `created_at` < :e"
        );
        $stRef->execute(['s' => $r['start_dt'], 'e' => $r['end_dt']]);
        $ref = $stRef->fetch(PDO::FETCH_ASSOC) ?: [];

        $stReq = $db->prepare(
            'SELECT COUNT(*) FROM `plg_litdesk_riset_requests` WHERE `created_at` >= :s AND `created_at` < :e'
        );
        $stReq->execute(['s' => $r['start_dt'], 'e' => $r['end_dt']]);
        $risetReqs = (int)$stReq->fetchColumn();

        $stSes = $db->prepare(
            "SELECT COUNT(*) AS sessions_total,
                    SUM(CASE WHEN `status_sesi` = 'SELESAI' THEN 1 ELSE 0 END) AS sessions_done,
                    SUM(CASE WHEN `status_sesi` = 'TERJADWAL' THEN 1 ELSE 0 END) AS sessions_scheduled,
                    COALESCE(SUM(CASE WHEN `status_sesi` != 'BATAL' THEN `jumlah_peserta_terjadwal` ELSE 0 END), 0) AS participants_scheduled,
                    COALESCE(SUM(CASE WHEN `status_sesi` = 'SELESAI' THEN `jumlah_peserta_hadir` ELSE 0 END), 0) AS participants_present
             FROM `plg_litdesk_riset_sessions`
             WHERE `tanggal_sesi` >= :sd AND `tanggal_sesi` < :ed"
        );
        $stSes->execute(['sd' => $r['start_date'], 'ed' => $r['end_date']]);
        $ses = $stSes->fetch(PDO::FETCH_ASSOC) ?: [];

        $stLit = $db->prepare(
            "SELECT COUNT(*) AS events_total,
                    SUM(CASE WHEN `status_kegiatan` = 'TERLAKSANA' THEN 1 ELSE 0 END) AS events_done,
                    COALESCE(SUM(CASE WHEN `status_kegiatan` != 'BATAL' THEN `jumlah_peserta_hadir` ELSE 0 END), 0) AS attendees,
                    AVG(CASE WHEN `status_kegiatan` != 'BATAL' AND `skor_evaluasi_rata2` IS NOT NULL THEN `skor_evaluasi_rata2` ELSE NULL END) AS avg_score
             FROM `plg_litdesk_lit_events`
             WHERE `tanggal_pelaksanaan` >= :sd AND `tanggal_pelaksanaan` < :ed"
        );
        $stLit->execute(['sd' => $r['start_date'], 'ed' => $r['end_date']]);
        $lit = $stLit->fetch(PDO::FETCH_ASSOC) ?: [];

        $litRegs = 0;
        try {
            $stReg = $db->prepare(
                "SELECT COUNT(*) FROM `plg_litdesk_lit_registrations`
                 WHERE `registered_at` >= :s AND `registered_at` < :e
                   AND `status_pendaftaran` IN ('TERDAFTAR','HADIR')"
            );
            $stReg->execute(['s' => $r['start_dt'], 'e' => $r['end_dt']]);
            $litRegs = (int)$stReg->fetchColumn();
        } catch (\Throwable $e) {
            $litRegs = 0;
        }

        return [
            'ref' => [
                'total' => (int)($ref['total'] ?? 0),
                'luring' => (int)($ref['luring'] ?? 0),
                'daring' => (int)($ref['daring'] ?? 0),
                'resolved' => (int)($ref['resolved'] ?? 0),
                'escalated' => (int)($ref['escalated'] ?? 0),
                'avg_duration' => isset($ref['avg_duration']) && $ref['avg_duration'] !== null ? round((float)$ref['avg_duration'], 1) : null,
            ],
            'riset' => [
                'requests' => $risetReqs,
                'sessions_total' => (int)($ses['sessions_total'] ?? 0),
                'sessions_done' => (int)($ses['sessions_done'] ?? 0),
                'sessions_scheduled' => (int)($ses['sessions_scheduled'] ?? 0),
                'participants_scheduled' => (int)($ses['participants_scheduled'] ?? 0),
                'participants_present' => (int)($ses['participants_present'] ?? 0),
            ],
            'lit' => [
                'events_total' => (int)($lit['events_total'] ?? 0),
                'events_done' => (int)($lit['events_done'] ?? 0),
                'registrations' => $litRegs,
                'attendees' => (int)($lit['attendees'] ?? 0),
                'avg_score' => isset($lit['avg_score']) && $lit['avg_score'] !== null ? round((float)$lit['avg_score'], 2) : null,
            ],
        ];
    }

    /**
     * Rekap bulanan 12 bulan (Januari–Desember) beserta baris total tahunan.
     *
     * @return array{months: array<int, array<string, mixed>>, totals: array<string, mixed>}
     */
    public static function getMonthlyBreakdown(PDO $db, int $year): array
    {
        $r = self::buildPeriodRange($year, null);
        $months = [];
        foreach (self::getMonthNames() as $mNum => $mName) {
            $months[$mNum] = [
                'month' => $mNum, 'label' => $mName,
                'ref_total' => 0, 'ref_luring' => 0, 'ref_daring' => 0, 'ref_resolved' => 0,
                'riset_requests' => 0, 'riset_sessions_done' => 0, 'riset_present' => 0,
                'lit_events_done' => 0, 'lit_attendees' => 0, 'lit_avg_score' => null,
            ];
        }

        $stRef = $db->prepare(
            "SELECT MONTH(`created_at`) AS m, COUNT(*) AS total,
                    SUM(CASE WHEN `kanal` = 'Luring' THEN 1 ELSE 0 END) AS luring,
                    SUM(CASE WHEN `kanal` = 'Daring' THEN 1 ELSE 0 END) AS daring,
                    SUM(CASE WHEN `status_layanan` IN ('DIJAWAB','SELESAI') THEN 1 ELSE 0 END) AS resolved
             FROM `plg_litdesk_ref_logs`
             WHERE `created_at` >= :s AND `created_at` < :e GROUP BY MONTH(`created_at`)"
        );
        $stRef->execute(['s' => $r['start_dt'], 'e' => $r['end_dt']]);
        foreach ($stRef->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $m = (int)$row['m'];
            if (isset($months[$m])) {
                $months[$m]['ref_total'] = (int)$row['total'];
                $months[$m]['ref_luring'] = (int)$row['luring'];
                $months[$m]['ref_daring'] = (int)$row['daring'];
                $months[$m]['ref_resolved'] = (int)$row['resolved'];
            }
        }

        $stReq = $db->prepare(
            'SELECT MONTH(`created_at`) AS m, COUNT(*) AS cnt FROM `plg_litdesk_riset_requests`
             WHERE `created_at` >= :s AND `created_at` < :e GROUP BY MONTH(`created_at`)'
        );
        $stReq->execute(['s' => $r['start_dt'], 'e' => $r['end_dt']]);
        foreach ($stReq->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $m = (int)$row['m'];
            if (isset($months[$m])) {
                $months[$m]['riset_requests'] = (int)$row['cnt'];
            }
        }

        $stSes = $db->prepare(
            "SELECT MONTH(`tanggal_sesi`) AS m,
                    SUM(CASE WHEN `status_sesi` = 'SELESAI' THEN 1 ELSE 0 END) AS done_cnt,
                    COALESCE(SUM(CASE WHEN `status_sesi` = 'SELESAI' THEN `jumlah_peserta_hadir` ELSE 0 END), 0) AS present_cnt
             FROM `plg_litdesk_riset_sessions`
             WHERE `tanggal_sesi` >= :sd AND `tanggal_sesi` < :ed GROUP BY MONTH(`tanggal_sesi`)"
        );
        $stSes->execute(['sd' => $r['start_date'], 'ed' => $r['end_date']]);
        foreach ($stSes->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $m = (int)$row['m'];
            if (isset($months[$m])) {
                $months[$m]['riset_sessions_done'] = (int)$row['done_cnt'];
                $months[$m]['riset_present'] = (int)$row['present_cnt'];
            }
        }

        $stLit = $db->prepare(
            "SELECT MONTH(`tanggal_pelaksanaan`) AS m,
                    SUM(CASE WHEN `status_kegiatan` = 'TERLAKSANA' THEN 1 ELSE 0 END) AS done_cnt,
                    COALESCE(SUM(CASE WHEN `status_kegiatan` != 'BATAL' THEN `jumlah_peserta_hadir` ELSE 0 END), 0) AS att_cnt,
                    AVG(CASE WHEN `status_kegiatan` != 'BATAL' AND `skor_evaluasi_rata2` IS NOT NULL THEN `skor_evaluasi_rata2` ELSE NULL END) AS avg_sc
             FROM `plg_litdesk_lit_events`
             WHERE `tanggal_pelaksanaan` >= :sd AND `tanggal_pelaksanaan` < :ed GROUP BY MONTH(`tanggal_pelaksanaan`)"
        );
        $stLit->execute(['sd' => $r['start_date'], 'ed' => $r['end_date']]);
        foreach ($stLit->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $m = (int)$row['m'];
            if (isset($months[$m])) {
                $months[$m]['lit_events_done'] = (int)$row['done_cnt'];
                $months[$m]['lit_attendees'] = (int)$row['att_cnt'];
                $months[$m]['lit_avg_score'] = $row['avg_sc'] !== null ? round((float)$row['avg_sc'], 2) : null;
            }
        }

        $totals = [
            'ref_total' => 0, 'ref_luring' => 0, 'ref_daring' => 0, 'ref_resolved' => 0,
            'riset_requests' => 0, 'riset_sessions_done' => 0, 'riset_present' => 0,
            'lit_events_done' => 0, 'lit_attendees' => 0, 'lit_avg_score' => null,
        ];
        $scoreSum = 0.0;
        $scoreMonths = 0;
        foreach ($months as $row) {
            foreach (['ref_total', 'ref_luring', 'ref_daring', 'ref_resolved', 'riset_requests', 'riset_sessions_done', 'riset_present', 'lit_events_done', 'lit_attendees'] as $k) {
                $totals[$k] += $row[$k];
            }
            if ($row['lit_avg_score'] !== null) {
                $scoreSum += (float)$row['lit_avg_score'];
                $scoreMonths++;
            }
        }
        $totals['lit_avg_score'] = $scoreMonths > 0 ? round($scoreSum / $scoreMonths, 2) : null;

        return ['months' => $months, 'totals' => $totals];
    }

    /**
     * Sebaran interaksi per Unit Akademik (kode_prodi) lintas 3 layanan.
     *
     * @param array<string, array<string, mixed>> $departments
     * @return array<int, array{kode: string, nama: string, ref: int, riset: int, lit: int, total: int}>
     */
    public static function getDepartmentBreakdown(PDO $db, int $year, ?int $month = null, array $departments = []): array
    {
        $r = self::buildPeriodRange($year, $month);
        $map = [];
        $add = static function (string $code, string $bucket, int $cnt) use (&$map, $departments): void {
            $k = trim($code) !== '' ? trim($code) : 'LINTAS_UNIT';
            if (!isset($map[$k])) {
                $map[$k] = [
                    'kode' => $k,
                    'nama' => (string)($departments[$k]['nama'] ?? $k),
                    'ref' => 0, 'riset' => 0, 'lit' => 0, 'total' => 0,
                ];
            }
            $map[$k][$bucket] += $cnt;
            $map[$k]['total'] += $cnt;
        };

        $st1 = $db->prepare('SELECT `kode_prodi`, COUNT(*) AS c FROM `plg_litdesk_ref_logs` WHERE `created_at` >= :s AND `created_at` < :e GROUP BY `kode_prodi`');
        $st1->execute(['s' => $r['start_dt'], 'e' => $r['end_dt']]);
        foreach ($st1->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $add((string)$row['kode_prodi'], 'ref', (int)$row['c']);
        }

        $st2 = $db->prepare('SELECT `kode_prodi`, COUNT(*) AS c FROM `plg_litdesk_riset_requests` WHERE `created_at` >= :s AND `created_at` < :e GROUP BY `kode_prodi`');
        $st2->execute(['s' => $r['start_dt'], 'e' => $r['end_dt']]);
        foreach ($st2->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $add((string)$row['kode_prodi'], 'riset', (int)$row['c']);
        }

        $st3 = $db->prepare(
            'SELECT a.`kode_prodi`, COUNT(*) AS c
             FROM `plg_litdesk_lit_attendees` a
             INNER JOIN `plg_litdesk_lit_events` e ON e.`id_kegiatan` = a.`id_kegiatan`
             WHERE e.`tanggal_pelaksanaan` >= :sd AND e.`tanggal_pelaksanaan` < :ed
             GROUP BY a.`kode_prodi`'
        );
        $st3->execute(['sd' => $r['start_date'], 'ed' => $r['end_date']]);
        foreach ($st3->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $add((string)$row['kode_prodi'], 'lit', (int)$row['c']);
        }

        $rows = array_values($map);
        usort($rows, static fn(array $a, array $b): int => $b['total'] <=> $a['total'] ?: strcmp($a['kode'], $b['kode']));
        return $rows;
    }

    /**
     * Sebaran interaksi per Peran Pemustaka lintas 3 layanan.
     *
     * @return array<int, array{peran: string, ref: int, riset: int, lit: int, total: int}>
     */
    public static function getRoleBreakdown(PDO $db, int $year, ?int $month = null): array
    {
        $r = self::buildPeriodRange($year, $month);
        $map = [];
        foreach (Standards::getValidRoles() as $role) {
            $map[$role] = ['peran' => $role, 'ref' => 0, 'riset' => 0, 'lit' => 0, 'total' => 0];
        }
        $add = static function (string $role, string $bucket, int $cnt) use (&$map): void {
            $k = isset($map[$role]) ? $role : 'Umum';
            $map[$k][$bucket] += $cnt;
            $map[$k]['total'] += $cnt;
        };

        $st1 = $db->prepare('SELECT `peran`, COUNT(*) AS c FROM `plg_litdesk_ref_logs` WHERE `created_at` >= :s AND `created_at` < :e GROUP BY `peran`');
        $st1->execute(['s' => $r['start_dt'], 'e' => $r['end_dt']]);
        foreach ($st1->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $add((string)$row['peran'], 'ref', (int)$row['c']);
        }

        $st2 = $db->prepare('SELECT `peran`, COUNT(*) AS c FROM `plg_litdesk_riset_requests` WHERE `created_at` >= :s AND `created_at` < :e GROUP BY `peran`');
        $st2->execute(['s' => $r['start_dt'], 'e' => $r['end_dt']]);
        foreach ($st2->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $add((string)$row['peran'], 'riset', (int)$row['c']);
        }

        $st3 = $db->prepare(
            'SELECT a.`peran`, COUNT(*) AS c
             FROM `plg_litdesk_lit_attendees` a
             INNER JOIN `plg_litdesk_lit_events` e ON e.`id_kegiatan` = a.`id_kegiatan`
             WHERE e.`tanggal_pelaksanaan` >= :sd AND e.`tanggal_pelaksanaan` < :ed
             GROUP BY a.`peran`'
        );
        $st3->execute(['sd' => $r['start_date'], 'ed' => $r['end_date']]);
        foreach ($st3->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $add((string)$row['peran'], 'lit', (int)$row['c']);
        }

        return array_values($map);
    }
}
