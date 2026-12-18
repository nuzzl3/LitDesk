<?php
/**
 * LitDesk — Repository SQL untuk Antrean & Sesi Konsultasi Riset
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class RisetRepository
{
    private const SESSION_COLUMNS = '`id`, `id_sesi`, `jenis_konsultasi`, `tipe_kelompok`, `tanggal_sesi`, `jam_sesi`, `metode`, `lokasi_atau_link`, `jumlah_peserta_terjadwal`, `jumlah_peserta_hadir`, `fase_selesai`, `ringkasan_masalah`, `saran_kunci`, `tindak_lanjut`, `file_bukti`, `link_bukti`, `status_sesi`, `pustakawan_uid`, `nama_pustakawan`, `created_at`';
    private const REQUEST_COLUMNS = '`id`, `id_permintaan`, `member_id`, `nama_pemustaka`, `peran`, `kode_prodi`, `kontak`, `jenis_konsultasi`, `topik_riset`, `status_antrean`, `id_sesi`, `is_present`, `sumber_tiket_ref`, `created_at`';

    /**
     * Menghitung ringkasan jumlah sesi terjadwal dan selesai.
     *
     * @return array{scheduled: int, done: int, total: int}
     */
    public static function getSessionCounts(PDO $db): array
    {
        $row = $db->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN `status_sesi` = 'TERJADWAL' THEN 1 ELSE 0 END) AS scheduled,
                SUM(CASE WHEN `status_sesi` = 'SELESAI' THEN 1 ELSE 0 END) AS done
             FROM `plg_litdesk_riset_sessions`"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'scheduled' => (int)($row['scheduled'] ?? 0),
            'done' => (int)($row['done'] ?? 0),
            'total' => (int)($row['total'] ?? 0),
        ];
    }

    /**
     * Mengambil daftar sesi konsultasi riset terpaginasi beserta peserta per sesi.
     *
     * @return array{rows: array<int, array<string, mixed>>, participants: array<string, array<int, array<string, mixed>>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateSessions(PDO $db, int $page = 1, int $perPage = 25): array
    {
        $perPage = max(1, min(100, $perPage));
        $total = (int)$db->query('SELECT COUNT(*) FROM `plg_litdesk_riset_sessions`')->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($totalPages, $page));
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT ' . self::SESSION_COLUMNS
            . " FROM `plg_litdesk_riset_sessions`
                ORDER BY CASE WHEN `status_sesi` = 'TERJADWAL' THEN 0 ELSE 1 END, `tanggal_sesi` DESC, `id` DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $sessions = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $participants = [];
        if (!empty($sessions)) {
            $sesCodes = array_column($sessions, 'id_sesi');
            $ph = implode(',', array_fill(0, count($sesCodes), '?'));
            $pStmt = $db->prepare('SELECT ' . self::REQUEST_COLUMNS . " FROM `plg_litdesk_riset_requests` WHERE `id_sesi` IN ({$ph}) ORDER BY `id` ASC");
            $pStmt->execute($sesCodes);
            foreach ($pStmt->fetchAll(PDO::FETCH_ASSOC) as $pr) {
                $participants[(string)$pr['id_sesi']][] = $pr;
            }
        }

        return [
            'rows' => $sessions,
            'participants' => $participants,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Memeriksa apakah anggota sudah memiliki antrean/jadwal aktif pada topik tertentu.
     *
     * @return array<string, mixed>|null
     */
    public static function findActiveRequest(PDO $db, string $memberId, string $jenis): ?array
    {
        $stmt = $db->prepare(
            "SELECT `id_permintaan`, `status_antrean` FROM `plg_litdesk_riset_requests`
             WHERE `member_id` = :mid AND `jenis_konsultasi` = :j AND `status_antrean` IN ('MENUNGGU_KUOTA', 'TERJADWAL')
             LIMIT 1"
        );
        $stmt->execute(['mid' => $memberId, 'j' => $jenis]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function countWaitingByJenis(PDO $db, string $jenis): int
    {
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM `plg_litdesk_riset_requests`
             WHERE `jenis_konsultasi` = :j AND `status_antrean` = 'MENUNGGU_KUOTA'"
        );
        $stmt->execute(['j' => $jenis]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Menambahkan pendaftar antrean baru dengan retry kode unik.
     *
     * @param array<string, mixed> $data
     */
    public static function insertRequest(PDO $db, array $data): string
    {
        return (string)InputHelper::executeWithCodeRetry(static function () use ($db, $data): string {
            $code = InputHelper::generateCode($db, 'plg_litdesk_riset_requests', 'id_permintaan', 'REQ', false);
            $ins = $db->prepare(
                "INSERT INTO `plg_litdesk_riset_requests`
                (`id_permintaan`, `member_id`, `nama_pemustaka`, `peran`, `kode_prodi`, `kontak`,
                 `jenis_konsultasi`, `topik_riset`, `status_antrean`, `created_at`)
                VALUES (:req, :mid, :nama, :peran, :prodi, :kontak, :jenis, :topik, 'MENUNGGU_KUOTA', NOW())"
            );
            $ins->execute([
                'req' => $code,
                'mid' => $data['member_id'],
                'nama' => $data['nama_pemustaka'],
                'peran' => $data['peran'],
                'prodi' => $data['kode_prodi'],
                'kontak' => $data['kontak'] !== '' ? $data['kontak'] : '-',
                'jenis' => $data['jenis_konsultasi'],
                'topik' => $data['topik_riset'],
            ]);
            return $code;
        }, 4, 'uk_litdesk_req');
    }

    public static function cancelWaitingRequest(PDO $db, int $requestId): bool
    {
        $stmt = $db->prepare(
            "UPDATE `plg_litdesk_riset_requests`
             SET `status_antrean` = 'BATAL'
             WHERE `id` = :id AND `status_antrean` = 'MENUNGGU_KUOTA'"
        );
        return $stmt->execute(['id' => $requestId]);
    }

    public static function getSessionEvidenceFile(PDO $db, string $idSesi): string
    {
        $stmt = $db->prepare('SELECT `file_bukti` FROM `plg_litdesk_riset_sessions` WHERE `id_sesi` = :s LIMIT 1');
        $stmt->execute(['s' => $idSesi]);
        return (string)($stmt->fetchColumn() ?: '');
    }

    /**
     * Menyimpan logbook sesi dan memperbarui status kehadiran peserta dalam satu transaksi.
     *
     * @param array<int, int> $presentIds
     * @param array<string, mixed> $data
     */
    public static function saveLogbook(PDO $db, string $idSesi, array $presentIds, array $data): int
    {
        $ownsTx = !$db->inTransaction();
        if ($ownsTx) {
            $db->beginTransaction();
        }
        try {
            $pStmt = $db->prepare('SELECT `id` FROM `plg_litdesk_riset_requests` WHERE `id_sesi` = :s');
            $pStmt->execute(['s' => $idSesi]);
            $allParticipantIds = $pStmt->fetchAll(PDO::FETCH_COLUMN);
            $hadirCount = 0;

            $statusSesi = (string)$data['status_sesi'];
            $updPart = $db->prepare('UPDATE `plg_litdesk_riset_requests` SET `is_present` = :p, `status_antrean` = :st WHERE `id` = :id');
            foreach ($allParticipantIds as $pid) {
                $pidInt = (int)$pid;
                $isPres = in_array($pidInt, $presentIds, true) ? 1 : 0;
                if ($isPres === 1) {
                    $hadirCount++;
                }
                if ($statusSesi === 'SELESAI') {
                    $newAntrean = $isPres === 1 ? 'HADIR' : 'TIDAK_HADIR';
                } elseif ($statusSesi === 'BATAL') {
                    $newAntrean = 'BATAL';
                } else {
                    $newAntrean = 'TERJADWAL';
                }
                $updPart->execute(['p' => $isPres, 'st' => $newAntrean, 'id' => $pidInt]);
            }

            $filePath = (string)($data['file_bukti'] ?? '');
            $fileSqlPart = $filePath !== '' ? ', `file_bukti` = :fb' : '';
            $sqlUpd = "UPDATE `plg_litdesk_riset_sessions`
                       SET `jumlah_peserta_hadir` = :hadir,
                           `fase_selesai` = :fase,
                           `ringkasan_masalah` = :ringkasan,
                           `saran_kunci` = :saran,
                           `tindak_lanjut` = :tl,
                           `link_bukti` = :lb,
                           `status_sesi` = :st
                           {$fileSqlPart}
                       WHERE `id_sesi` = :s";
            $paramsUpd = [
                'hadir' => $hadirCount,
                'fase' => $data['fase_selesai'],
                'ringkasan' => $data['ringkasan_masalah'],
                'saran' => $data['saran_kunci'],
                'tl' => $data['tindak_lanjut'],
                'lb' => $data['link_bukti'] !== '' ? $data['link_bukti'] : null,
                'st' => $statusSesi,
                's' => $idSesi,
            ];
            if ($filePath !== '') {
                $paramsUpd['fb'] = $filePath;
            }
            $db->prepare($sqlUpd)->execute($paramsUpd);

            if ($ownsTx) {
                $db->commit();
            }
            return $hadirCount;
        } catch (\Throwable $e) {
            if ($ownsTx && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Riwayat pendaftaran riset milik satu anggota untuk tab Area Anggota.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listByMember(PDO $db, string $memberId, int $limit = 15): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $db->prepare(
            'SELECT r.`id`, r.`id_permintaan`, r.`jenis_konsultasi`, r.`topik_riset`, r.`status_antrean`,
                    s.`tanggal_sesi`, s.`jam_sesi`, s.`metode`, s.`lokasi_atau_link`, s.`nama_pustakawan`, s.`status_sesi`
             FROM `plg_litdesk_riset_requests` r
             LEFT JOIN `plg_litdesk_riset_sessions` s ON s.`id_sesi` = r.`id_sesi`
             WHERE r.`member_id` = :m
             ORDER BY r.`id` DESC LIMIT ' . $limit
        );
        $stmt->execute(['m' => $memberId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil daftar pendaftar/antrean konsultasi riset untuk Ekspor CSV (S5-01).
     *
     * @param array{status?: string, jenis?: string, tahun?: int} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function listRequestsForExport(PDO $db, array $filters = [], int $limit = 5000): array
    {
        $limit = max(1, min(5000, $limit));
        $validStatuses = ['MENUNGGU_KUOTA', 'TERJADWAL', 'HADIR', 'TIDAK_HADIR', 'BATAL'];
        $where = [];
        $params = [];

        $status = trim((string)($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, $validStatuses, true)) {
            $where[] = 'r.`status_antrean` = :st';
            $params['st'] = $status;
        }
        $jenis = trim((string)($filters['jenis'] ?? ''));
        if ($jenis !== '') {
            $where[] = 'r.`jenis_konsultasi` = :j';
            $params['j'] = mb_substr($jenis, 0, 30);
        }
        $tahun = (int)($filters['tahun'] ?? 0);
        if ($tahun >= 2020 && $tahun <= 2099) {
            $range = ReportRepository::buildPeriodRange($tahun);
            $where[] = 'r.`created_at` >= :yr_start AND r.`created_at` < :yr_end';
            $params['yr_start'] = $range['start_dt'];
            $params['yr_end'] = $range['end_dt'];
        }

        $sql = 'SELECT r.`id_permintaan`, r.`created_at`, r.`member_id`, r.`nama_pemustaka`, r.`peran`,
                       r.`kode_prodi`, r.`kontak`, r.`jenis_konsultasi`, r.`topik_riset`, r.`status_antrean`,
                       r.`id_sesi`, r.`is_present`, r.`sumber_tiket_ref`,
                       s.`tanggal_sesi`, s.`status_sesi`
                FROM `plg_litdesk_riset_requests` r
                LEFT JOIN `plg_litdesk_riset_sessions` s ON s.`id_sesi` = r.`id_sesi`';
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY r.`id` DESC LIMIT ' . $limit;

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil daftar sesi & logbook konsultasi riset untuk Ekspor CSV (S5-01).
     *
     * @param array{status?: string, tahun?: int, jenis?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function listSessionsForExport(PDO $db, array $filters = [], int $limit = 5000): array
    {
        $limit = max(1, min(5000, $limit));
        $validStatuses = ['TERJADWAL', 'SELESAI', 'BATAL'];
        $where = [];
        $params = [];

        $status = trim((string)($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, $validStatuses, true)) {
            $where[] = '`status_sesi` = :st';
            $params['st'] = $status;
        }
        $tahun = (int)($filters['tahun'] ?? 0);
        if ($tahun >= 2020 && $tahun <= 2099) {
            $where[] = '`tanggal_sesi` >= :yr_start AND `tanggal_sesi` <= :yr_end';
            $params['yr_start'] = $tahun . '-01-01';
            $params['yr_end'] = $tahun . '-12-31';
        }
        $jenis = trim((string)($filters['jenis'] ?? ''));
        if ($jenis !== '') {
            $where[] = '`jenis_konsultasi` = :j';
            $params['j'] = mb_substr($jenis, 0, 30);
        }

        $sql = 'SELECT ' . self::SESSION_COLUMNS . ' FROM `plg_litdesk_riset_sessions`';
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY `tanggal_sesi` DESC, `id` DESC LIMIT ' . $limit;

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil satu data sesi Konsultasi Riset berdasarkan kode sesi (S5-02).
     *
     * @return array<string, mixed>|null
     */
    public static function findSessionByCode(PDO $db, string $idSesi): ?array
    {
        $stmt = $db->prepare('SELECT ' . self::SESSION_COLUMNS . ' FROM `plg_litdesk_riset_sessions` WHERE `id_sesi` = :s LIMIT 1');
        $stmt->execute(['s' => $idSesi]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Mengambil peserta suatu sesi beserta alamat email terkini dari tabel member SLiMS (S5-02).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listSessionParticipantsWithEmail(PDO $db, string $idSesi): array
    {
        $stmt = $db->prepare(
            'SELECT r.`id`, r.`id_permintaan`, r.`member_id`, r.`nama_pemustaka`, r.`kontak`,
                    r.`jenis_konsultasi`, r.`topik_riset`, r.`status_antrean`, m.`member_email`
             FROM `plg_litdesk_riset_requests` r
             LEFT JOIN `member` m ON m.`member_id` = r.`member_id`
             WHERE r.`id_sesi` = :s
             ORDER BY r.`id` ASC'
        );
        $stmt->execute(['s' => $idSesi]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
