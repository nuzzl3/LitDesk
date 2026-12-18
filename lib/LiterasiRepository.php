<?php
/**
 * LitDesk — Repository SQL untuk Kalender & Presensi Literasi Informasi
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class LiterasiRepository
{
    private const EVENT_COLUMNS = '`id`, `id_kegiatan`, `tahun`, `judul_kegiatan`, `kategori_program`, `is_orientasi_maba`, `kode_prodi_target`, `tanggal_pelaksanaan`, `jam_pelaksanaan`, `jam_mulai`, `jam_selesai`, `metode`, `lokasi_atau_link`, `sasaran_peserta`, `kuota_peserta`, `batas_pendaftaran`, `narasumber`, `jumlah_peserta_hadir`, `skor_evaluasi_rata2`, `ringkasan_evaluasi`, `file_bukti`, `link_daftar_hadir`, `link_dokumen_bukti`, `status_kegiatan`, `mode_presensi`, `wajib_daftar`, `created_at`';
    private const ATTENDEE_COLUMNS = '`id`, `id_presensi`, `id_kegiatan`, `member_id`, `nama_peserta`, `peran`, `kode_prodi`, `tingkat_kepuasan`, `umpan_balik`, `created_at`';

    /**
     * Mengambil KPI tahunan kalender literasi.
     *
     * @return array{total: int, executed: int, total_attendees: int}
     */
    public static function getYearKpi(PDO $db, int $year): array
    {
        $stmt = $db->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN `status_kegiatan` = 'TERLAKSANA' THEN 1 ELSE 0 END) AS executed,
                COALESCE(SUM(`jumlah_peserta_hadir`), 0) AS total_attendees
             FROM `plg_litdesk_lit_events` WHERE `tahun` = :y"
        );
        $stmt->execute(['y' => $year]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return [
            'total' => (int)($row['total'] ?? 0),
            'executed' => (int)($row['executed'] ?? 0),
            'total_attendees' => (int)($row['total_attendees'] ?? 0),
        ];
    }

    /**
     * Mengambil kalender kegiatan tahunan terpaginasi (admin, default 25/halaman) beserta presensi.
     *
     * @return array{rows: array<int, array<string, mixed>>, attendees: array<string, array<int, array<string, mixed>>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateByYear(PDO $db, int $year, int $page = 1, int $perPage = 25): array
    {
        $perPage = max(1, min(100, $perPage));
        $cntStmt = $db->prepare('SELECT COUNT(*) FROM `plg_litdesk_lit_events` WHERE `tahun` = :y');
        $cntStmt->execute(['y' => $year]);
        $total = (int)$cntStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($totalPages, $page));
        $offset = ($page - 1) * $perPage;

        $evStmt = $db->prepare(
            'SELECT ' . self::EVENT_COLUMNS
            . " FROM `plg_litdesk_lit_events` WHERE `tahun` = :y ORDER BY `tanggal_pelaksanaan` DESC, `id` DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $evStmt->execute(['y' => $year]);
        $events = $evStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $attendees = [];
        $registeredCounts = [];
        if (!empty($events)) {
            $kegIds = array_column($events, 'id_kegiatan');
            $ph = implode(',', array_fill(0, count($kegIds), '?'));
            $attStmt = $db->prepare('SELECT ' . self::ATTENDEE_COLUMNS . " FROM `plg_litdesk_lit_attendees` WHERE `id_kegiatan` IN ({$ph}) ORDER BY `id` DESC");
            $attStmt->execute($kegIds);
            foreach ($attStmt->fetchAll(PDO::FETCH_ASSOC) as $at) {
                $attendees[(string)$at['id_kegiatan']][] = $at;
            }
            $registeredCounts = LiterasiRegistrationRepository::countActiveByEvents($db, $kegIds);
        }

        return [
            'rows' => $events,
            'attendees' => $attendees,
            'registered_counts' => $registeredCounts,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Mengambil agenda kelas literasi publik (OPAC, default 10 kartu/halaman — S3-03).
     *
     * @return array{rows: array<int, array<string, mixed>>, registered_counts: array<string, int>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginatePublicEvents(PDO $db, int $minYear, int $page = 1, int $perPage = 10): array
    {
        $perPage = max(1, min(50, $perPage));
        $cntStmt = $db->prepare(
            "SELECT COUNT(*) FROM `plg_litdesk_lit_events`
             WHERE `tahun` >= :y AND `status_kegiatan` IN ('TERPUBLIKASI', 'TERLAKSANA')"
        );
        $cntStmt->execute(['y' => $minYear]);
        $total = (int)$cntStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($totalPages, $page));
        $offset = ($page - 1) * $perPage;

        $evStmt = $db->prepare(
            'SELECT ' . self::EVENT_COLUMNS
            . " FROM `plg_litdesk_lit_events`
                WHERE `tahun` >= :y AND `status_kegiatan` IN ('TERPUBLIKASI', 'TERLAKSANA')
                ORDER BY `tanggal_pelaksanaan` DESC, `id` DESC
                LIMIT {$perPage} OFFSET {$offset}"
        );
        $evStmt->execute(['y' => $minYear]);
        $rows = $evStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $kegIds = array_column($rows, 'id_kegiatan');

        return [
            'rows' => $rows,
            'registered_counts' => LiterasiRegistrationRepository::countActiveByEvents($db, $kegIds),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findOpenPublicEvent(PDO $db, string $idKegiatan): ?array
    {
        $stmt = $db->prepare(
            "SELECT `id_kegiatan`, `judul_kegiatan`, `tanggal_pelaksanaan`, `jam_pelaksanaan`,
                    `jam_mulai`, `jam_selesai`, `kuota_peserta`, `batas_pendaftaran`,
                    `status_kegiatan`, `mode_presensi`, `wajib_daftar`
             FROM `plg_litdesk_lit_events`
             WHERE `id_kegiatan` = :k AND `status_kegiatan` IN ('TERPUBLIKASI', 'TERLAKSANA')
             LIMIT 1"
        );
        $stmt->execute(['k' => $idKegiatan]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function hasAttended(PDO $db, string $idKegiatan, string $memberId): bool
    {
        $stmt = $db->prepare(
            'SELECT 1 FROM `plg_litdesk_lit_attendees` WHERE `id_kegiatan` = :k AND `member_id` = :m LIMIT 1'
        );
        $stmt->execute(['k' => $idKegiatan, 'm' => $memberId]);
        return $stmt->fetchColumn() !== false;
    }

    public static function getEventEvidenceFile(PDO $db, string $idKegiatan): string
    {
        $stmt = $db->prepare('SELECT `file_bukti` FROM `plg_litdesk_lit_events` WHERE `id_kegiatan` = :k LIMIT 1');
        $stmt->execute(['k' => $idKegiatan]);
        return (string)($stmt->fetchColumn() ?: '');
    }

    /**
     * Menambahkan jadwal kegiatan literasi baru (kolom is_muatan_lokal memakai default DB 0 — UX-07).
     *
     * @param array<string, mixed> $data
     */
    public static function insertEvent(PDO $db, array $data): string
    {
        return (string)InputHelper::executeWithCodeRetry(static function () use ($db, $data): string {
            $code = InputHelper::generateCode($db, 'plg_litdesk_lit_events', 'id_kegiatan', 'LIT', true);
            $quotaRaw = isset($data['kuota_peserta']) && $data['kuota_peserta'] !== '' ? (int)$data['kuota_peserta'] : 0;
            $quota = $quotaRaw > 0 ? min(65000, $quotaRaw) : null;
            $batas = LiterasiPolicy::normalizeDateTime(isset($data['batas_pendaftaran']) ? (string)$data['batas_pendaftaran'] : null);
            $jamMulai = LiterasiPolicy::normalizeTime(isset($data['jam_mulai']) ? (string)$data['jam_mulai'] : null);
            $jamSelesai = LiterasiPolicy::normalizeTime(isset($data['jam_selesai']) ? (string)$data['jam_selesai'] : null);
            $modeRaw = (string)($data['mode_presensi'] ?? 'OTOMATIS_HARI_H');
            $mode = in_array($modeRaw, LiterasiPolicy::VALID_PRESENSI_MODES, true) ? $modeRaw : 'OTOMATIS_HARI_H';
            $wajibDaftar = array_key_exists('wajib_daftar', $data) ? (!empty($data['wajib_daftar']) ? 1 : 0) : 1;

            $ins = $db->prepare(
                "INSERT INTO `plg_litdesk_lit_events`
                (`id_kegiatan`, `tahun`, `kategori_program`, `is_orientasi_maba`,
                 `judul_kegiatan`, `tanggal_pelaksanaan`, `jam_pelaksanaan`, `jam_mulai`, `jam_selesai`,
                 `metode`, `lokasi_atau_link`, `sasaran_peserta`, `kuota_peserta`, `batas_pendaftaran`,
                 `kode_prodi_target`, `narasumber`, `file_bukti`, `status_kegiatan`, `mode_presensi`, `wajib_daftar`, `created_at`)
                VALUES
                (:id_keg, :thn, :prog, :ori, :judul, :tgl, :jam, :jm, :js, :metode, :lok, :sas, :kuota, :batas, :prodi, :nara, :fb, :st, :mp, :wd, NOW())"
            );
            $ins->execute([
                'id_keg' => $code,
                'thn' => (int)$data['tahun'],
                'prog' => $data['kategori_program'],
                'ori' => (int)$data['is_orientasi_maba'],
                'judul' => $data['judul_kegiatan'],
                'tgl' => $data['tanggal_pelaksanaan'],
                'jam' => $data['jam_pelaksanaan'],
                'jm' => $jamMulai,
                'js' => $jamSelesai,
                'metode' => $data['metode'],
                'lok' => $data['lokasi_atau_link'] !== '' ? $data['lokasi_atau_link'] : null,
                'sas' => $data['sasaran_peserta'],
                'kuota' => $quota,
                'batas' => $batas,
                'prodi' => $data['kode_prodi_target'],
                'nara' => $data['narasumber'],
                'fb' => ($data['file_bukti'] ?? '') !== '' ? $data['file_bukti'] : null,
                'st' => $data['status_kegiatan'],
                'mp' => $mode,
                'wd' => $wajibDaftar,
            ]);
            return $code;
        }, 4, 'uk_litdesk_lit_keg');
    }

    /**
     * Memperbarui evaluasi, status, jumlah hadir, bukti & pengaturan pendaftaran/presensi kegiatan.
     *
     * @param array<string, mixed> $data
     */
    public static function updateEvent(PDO $db, string $idKegiatan, array $data): bool
    {
        $extraSql = '';
        $params = [
            'st' => $data['status_kegiatan'],
            'jml' => (int)$data['jumlah_peserta_hadir'],
            'lh' => $data['link_daftar_hadir'] !== '' ? $data['link_daftar_hadir'] : null,
            'lb' => $data['link_dokumen_bukti'] !== '' ? $data['link_dokumen_bukti'] : null,
            'ev' => $data['ringkasan_evaluasi'] !== '' ? $data['ringkasan_evaluasi'] : null,
            'ori' => (int)$data['is_orientasi_maba'],
            'id_keg' => $idKegiatan,
        ];

        $filePath = (string)($data['file_bukti'] ?? '');
        if ($filePath !== '') {
            $extraSql .= ', `file_bukti` = :fb';
            $params['fb'] = $filePath;
        }
        if (array_key_exists('kuota_peserta', $data)) {
            $q = $data['kuota_peserta'] !== '' && $data['kuota_peserta'] !== null ? (int)$data['kuota_peserta'] : 0;
            $extraSql .= ', `kuota_peserta` = :kuota';
            $params['kuota'] = $q > 0 ? min(65000, $q) : null;
        }
        if (array_key_exists('batas_pendaftaran', $data)) {
            $extraSql .= ', `batas_pendaftaran` = :batas';
            $params['batas'] = LiterasiPolicy::normalizeDateTime((string)$data['batas_pendaftaran']);
        }
        if (array_key_exists('jam_mulai', $data)) {
            $extraSql .= ', `jam_mulai` = :jm';
            $params['jm'] = LiterasiPolicy::normalizeTime((string)$data['jam_mulai']);
        }
        if (array_key_exists('jam_selesai', $data)) {
            $extraSql .= ', `jam_selesai` = :js';
            $params['js'] = LiterasiPolicy::normalizeTime((string)$data['jam_selesai']);
        }
        if (array_key_exists('mode_presensi', $data)) {
            $mp = (string)$data['mode_presensi'];
            if (in_array($mp, LiterasiPolicy::VALID_PRESENSI_MODES, true)) {
                $extraSql .= ', `mode_presensi` = :mp';
                $params['mp'] = $mp;
            }
        }
        if (array_key_exists('wajib_daftar', $data)) {
            $extraSql .= ', `wajib_daftar` = :wd';
            $params['wd'] = !empty($data['wajib_daftar']) ? 1 : 0;
        }

        $sql = "UPDATE `plg_litdesk_lit_events`
                SET `status_kegiatan` = :st,
                    `jumlah_peserta_hadir` = :jml,
                    `link_daftar_hadir` = :lh,
                    `link_dokumen_bukti` = :lb,
                    `ringkasan_evaluasi` = :ev,
                    `is_orientasi_maba` = :ori
                    {$extraSql}
                WHERE `id_kegiatan` = :id_keg";
        return $db->prepare($sql)->execute($params);
    }

    /**
     * Menambahkan presensi peserta dan menyinkronkan jumlah hadir serta skor rata-rata kegiatan.
     *
     * @param array<string, mixed> $data
     */
    public static function insertAttendeeAndSync(PDO $db, array $data): string
    {
        $idAtt = (string)InputHelper::executeWithCodeRetry(static function () use ($db, $data): string {
            $code = InputHelper::generateCode($db, 'plg_litdesk_lit_attendees', 'id_presensi', 'ATT', false);
            $db->prepare(
                "INSERT INTO `plg_litdesk_lit_attendees`
                (`id_presensi`, `id_kegiatan`, `member_id`, `nama_peserta`, `peran`, `kode_prodi`, `tingkat_kepuasan`, `umpan_balik`, `created_at`)
                VALUES (:att, :keg, :mid, :nama, :peran, :prodi, :skor, :ub, NOW())"
            )->execute([
                'att' => $code,
                'keg' => $data['id_kegiatan'],
                'mid' => $data['member_id'],
                'nama' => $data['nama_peserta'],
                'peran' => $data['peran'],
                'prodi' => $data['kode_prodi'],
                'skor' => (int)$data['tingkat_kepuasan'],
                'ub' => $data['umpan_balik'] ?? '',
            ]);
            return $code;
        }, 4, 'uk_litdesk_att_code');

        $idKeg = (string)$data['id_kegiatan'];
        $db->prepare(
            "UPDATE `plg_litdesk_lit_events` e
             SET e.`jumlah_peserta_hadir` = GREATEST(e.`jumlah_peserta_hadir`, (
                     SELECT COUNT(*) FROM `plg_litdesk_lit_attendees` a WHERE a.`id_kegiatan` = :k1
                 )),
                 e.`skor_evaluasi_rata2` = (
                     SELECT ROUND(AVG(`tingkat_kepuasan`), 2) FROM `plg_litdesk_lit_attendees` a WHERE a.`id_kegiatan` = :k2
                 )
             WHERE e.`id_kegiatan` = :k3"
        )->execute(['k1' => $idKeg, 'k2' => $idKeg, 'k3' => $idKeg]);

        return $idAtt;
    }

    /**
     * Riwayat presensi literasi milik satu anggota untuk tab Area Anggota.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listByMember(PDO $db, string $memberId, int $limit = 15): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $db->prepare(
            'SELECT a.`id`, a.`id_presensi`, a.`id_kegiatan`, a.`created_at`,
                    e.`judul_kegiatan`, e.`tanggal_pelaksanaan`, e.`kategori_program`
             FROM `plg_litdesk_lit_attendees` a
             LEFT JOIN `plg_litdesk_lit_events` e ON e.`id_kegiatan` = a.`id_kegiatan`
             WHERE a.`member_id` = :m
             ORDER BY a.`id` DESC LIMIT ' . $limit
        );
        $stmt->execute(['m' => $memberId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Data kalender tahunan lengkap beserta jumlah pendaftar aktif untuk Ekspor CSV (5A / S5-01).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForCalendarExport(PDO $db, int $year): array
    {
        $stmt = $db->prepare(
            'SELECT ' . self::EVENT_COLUMNS
            . ' FROM `plg_litdesk_lit_events` WHERE `tahun` = :y ORDER BY `tanggal_pelaksanaan` DESC, `id` DESC'
        );
        $stmt->execute(['y' => $year]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $regCounts = LiterasiRegistrationRepository::countActiveByEvents($db, array_column($rows, 'id_kegiatan'));
        foreach ($rows as &$r) {
            $r['jumlah_terdaftar'] = $regCounts[(string)$r['id_kegiatan']] ?? 0;
        }
        unset($r);
        return $rows;
    }
}
