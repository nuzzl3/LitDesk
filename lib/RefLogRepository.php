<?php
/**
 * LitDesk — Repository SQL untuk Tabel plg_litdesk_ref_logs (Reference Desk)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class RefLogRepository
{
    private const COLUMNS = '`id`, `id_tiket`, `access_code_hash`, `member_id`, `nama_pemustaka`, `peran`, `kode_prodi`, `kontak`, `kanal`, `jenis_sublayanan`, `topik_pertanyaan`, `sumber_direkomendasikan`, `biblio_id`, `tindak_lanjut_pemustaka`, `durasi_menit`, `status_layanan`, `id_eskalasi_riset`, `pustakawan_uid`, `nama_pustakawan`, `created_at`, `responded_at`';

    /**
     * Menghitung ringkasan metrik Reference Desk (menunggu, daring, luring, eskalasi).
     *
     * @return array{baru: int, daring: int, luring: int, eskalasi: int}
     */
    public static function getMetricCounts(PDO $db): array
    {
        $row = $db->query(
            "SELECT
                SUM(CASE WHEN `status_layanan` = 'BARU' THEN 1 ELSE 0 END) AS baru,
                SUM(CASE WHEN `kanal` = 'Daring' THEN 1 ELSE 0 END) AS daring,
                SUM(CASE WHEN `kanal` = 'Luring' THEN 1 ELSE 0 END) AS luring,
                SUM(CASE WHEN `status_layanan` = 'ESKALASI_RISET' THEN 1 ELSE 0 END) AS eskalasi
             FROM `plg_litdesk_ref_logs`"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'baru' => (int)($row['baru'] ?? 0),
            'daring' => (int)($row['daring'] ?? 0),
            'luring' => (int)($row['luring'] ?? 0),
            'eskalasi' => (int)($row['eskalasi'] ?? 0),
        ];
    }

    /**
     * Mengambil daftar tiket/log terpaginasi dengan filter kanal, status, dan kata kunci.
     *
     * @param array{kanal?: string, status?: string, q?: string} $filters
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginate(PDO $db, array $filters = [], int $page = 1, int $perPage = 25): array
    {
        [$whereSql, $params] = self::buildFilterClause($filters);
        $perPage = max(1, min(100, $perPage));

        $cntStmt = $db->prepare("SELECT COUNT(*) FROM `plg_litdesk_ref_logs` WHERE {$whereSql}");
        $cntStmt->execute($params);
        $total = (int)$cntStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($totalPages, $page));
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT ' . self::COLUMNS
            . " FROM `plg_litdesk_ref_logs` WHERE {$whereSql}"
            . ' ORDER BY CASE WHEN `status_layanan` = \'BARU\' THEN 0 ELSE 1 END, `id` DESC'
            . " LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return [
            'rows' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Mengambil daftar log Reference Desk untuk ekspor CSV (hingga $limit baris).
     *
     * @param array{kanal?: string, status?: string, q?: string, tahun?: int} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function listForExport(PDO $db, array $filters = [], int $limit = 5000): array
    {
        [$whereSql, $params] = self::buildFilterClause($filters);
        $limit = max(1, min(10000, $limit));
        $stmt = $db->prepare('SELECT ' . self::COLUMNS . " FROM `plg_litdesk_ref_logs` WHERE {$whereSql} ORDER BY `id` DESC LIMIT {$limit}");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findById(PDO $db, int $id): ?array
    {
        $stmt = $db->prepare('SELECT ' . self::COLUMNS . ' FROM `plg_litdesk_ref_logs` WHERE `id` = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByTicketCode(PDO $db, string $kodeTiket): ?array
    {
        $stmt = $db->prepare('SELECT ' . self::COLUMNS . ' FROM `plg_litdesk_ref_logs` WHERE `id_tiket` = :t LIMIT 1');
        $stmt->execute(['t' => $kodeTiket]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Riwayat tiket terbaru milik satu anggota untuk tab Area Anggota.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listByMember(PDO $db, string $memberId, int $limit = 15): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $db->prepare(
            'SELECT `id`, `id_tiket`, `topik_pertanyaan`, `sumber_direkomendasikan`, `status_layanan`, `created_at`
             FROM `plg_litdesk_ref_logs` WHERE `member_id` = :m ORDER BY `id` DESC LIMIT ' . $limit
        );
        $stmt->execute(['m' => $memberId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mencatat interaksi tatap muka / quick-log admin dengan retry kode unik.
     *
     * @param array<string, mixed> $data
     */
    public static function insertQuickLog(PDO $db, array $data): string
    {
        return (string)InputHelper::executeWithCodeRetry(static function () use ($db, $data): string {
            $code = InputHelper::generateCode($db, 'plg_litdesk_ref_logs', 'id_tiket', 'REF', false);
            $stmt = $db->prepare(
                "INSERT INTO `plg_litdesk_ref_logs`
                (`id_tiket`, `member_id`, `nama_pemustaka`, `peran`, `kode_prodi`, `kontak`, `kanal`, `jenis_sublayanan`,
                 `topik_pertanyaan`, `sumber_direkomendasikan`, `biblio_id`, `durasi_menit`, `status_layanan`,
                 `pustakawan_uid`, `nama_pustakawan`, `created_at`, `responded_at`)
                VALUES
                (:tiket, :mid, :nama, :peran, :prodi, :kontak, :kanal, :sub,
                 :topik, :jawab, :biblio, :durasi, 'SELESAI', :uid, :pustakawan, NOW(), NOW())"
            );
            $stmt->execute([
                'tiket' => $code,
                'mid' => $data['member_id'] !== '' ? $data['member_id'] : null,
                'nama' => $data['nama_pemustaka'],
                'peran' => $data['peran'],
                'prodi' => $data['kode_prodi'],
                'kontak' => $data['kontak'] !== '' ? $data['kontak'] : null,
                'kanal' => $data['kanal'],
                'sub' => $data['jenis_sublayanan'],
                'topik' => $data['topik_pertanyaan'],
                'jawab' => $data['sumber_direkomendasikan'] !== '' ? $data['sumber_direkomendasikan'] : null,
                'biblio' => ((int)$data['biblio_id'] > 0) ? (int)$data['biblio_id'] : null,
                'durasi' => (int)$data['durasi_menit'],
                'uid' => (int)$data['pustakawan_uid'],
                'pustakawan' => $data['nama_pustakawan'],
            ]);
            return $code;
        }, 4, 'uk_litdesk_ref_tiket');
    }

    /**
     * Membuat tiket daring baru dari portal publik OPAC (dengan access_code_hash).
     *
     * @param array<string, mixed> $data
     */
    public static function insertPublicTicket(PDO $db, array $data): string
    {
        return (string)InputHelper::executeWithCodeRetry(static function () use ($db, $data): string {
            $code = InputHelper::generateCode($db, 'plg_litdesk_ref_logs', 'id_tiket', 'REF', false);
            $stmt = $db->prepare(
                "INSERT INTO `plg_litdesk_ref_logs`
                (`id_tiket`, `access_code_hash`, `member_id`, `nama_pemustaka`, `peran`, `kode_prodi`, `kontak`,
                 `kanal`, `jenis_sublayanan`, `topik_pertanyaan`, `durasi_menit`, `status_layanan`, `created_at`)
                VALUES
                (:tiket, :access_hash, :mid, :nama, :peran, :prodi, :kontak, 'Daring', :sub, :topik, :durasi, 'BARU', NOW())"
            );
            $stmt->execute([
                'tiket' => $code,
                'access_hash' => $data['access_code_hash'],
                'mid' => $data['member_id'],
                'nama' => $data['nama_pemustaka'],
                'peran' => $data['peran'],
                'prodi' => $data['kode_prodi'],
                'kontak' => $data['kontak'],
                'sub' => $data['jenis_sublayanan'],
                'topik' => $data['topik_pertanyaan'],
                'durasi' => max(0, (int)($data['durasi_menit'] ?? 5)),
            ]);
            return $code;
        }, 4, 'uk_litdesk_ref_tiket');
    }

    /**
     * Memperbarui jawaban pustakawan pada tiket referensi.
     *
     * @param array<string, mixed> $data
     */
    public static function saveResponse(PDO $db, int $logId, array $data): bool
    {
        $upd = $db->prepare(
            "UPDATE `plg_litdesk_ref_logs`
             SET `sumber_direkomendasikan` = :jawab,
                 `biblio_id` = :biblio,
                 `durasi_menit` = :durasi,
                 `status_layanan` = :status,
                 `pustakawan_uid` = :uid,
                 `nama_pustakawan` = :pustakawan,
                 `responded_at` = COALESCE(`responded_at`, NOW())
             WHERE `id` = :id"
        );
        return $upd->execute([
            'jawab' => $data['sumber_direkomendasikan'],
            'biblio' => ((int)$data['biblio_id'] > 0) ? (int)$data['biblio_id'] : null,
            'durasi' => (int)$data['durasi_menit'],
            'status' => $data['status_layanan'],
            'uid' => (int)$data['pustakawan_uid'],
            'pustakawan' => $data['nama_pustakawan'],
            'id' => $logId,
        ]);
    }

    public static function updateFollowUp(PDO $db, int $logId, string $mergedFollowUp): bool
    {
        $upd = $db->prepare('UPDATE `plg_litdesk_ref_logs` SET `tindak_lanjut_pemustaka` = :tl WHERE `id` = :id');
        return $upd->execute(['tl' => $mergedFollowUp, 'id' => $logId]);
    }

    /**
     * Merujuk 1 tiket ke antrean Konsultasi Riset secara atomik dalam transaksi.
     *
     * @param array<string, mixed> $refRow
     */
    public static function escalateToRiset(PDO $db, array $refRow, string $jenisKr, int $uid, string $librarianName): string
    {
        $ownsTx = !$db->inTransaction();
        if ($ownsTx) {
            $db->beginTransaction();
        }
        try {
            $idReq = InputHelper::generateCode($db, 'plg_litdesk_riset_requests', 'id_permintaan', 'REQ', false);
            $ins = $db->prepare(
                "INSERT INTO `plg_litdesk_riset_requests`
                (`id_permintaan`, `member_id`, `nama_pemustaka`, `peran`, `kode_prodi`, `kontak`,
                 `jenis_konsultasi`, `topik_riset`, `sumber_tiket_ref`, `status_antrean`, `created_at`)
                VALUES
                (:req, :mid, :nama, :peran, :prodi, :kontak, :kr, :topik, :tiket, 'MENUNGGU_KUOTA', NOW())"
            );
            $ins->execute([
                'req' => $idReq,
                'mid' => !empty($refRow['member_id']) ? $refRow['member_id'] : ('REF-' . $refRow['id']),
                'nama' => $refRow['nama_pemustaka'],
                'peran' => $refRow['peran'],
                'prodi' => $refRow['kode_prodi'],
                'kontak' => !empty($refRow['kontak']) ? $refRow['kontak'] : '-',
                'kr' => $jenisKr,
                'topik' => '[Rujukan ' . $refRow['id_tiket'] . '] ' . $refRow['topik_pertanyaan'],
                'tiket' => $refRow['id_tiket'],
            ]);

            $upd = $db->prepare(
                "UPDATE `plg_litdesk_ref_logs`
                 SET `status_layanan` = 'ESKALASI_RISET',
                     `id_eskalasi_riset` = :req,
                     `pustakawan_uid` = :uid,
                     `nama_pustakawan` = :pustakawan,
                     `responded_at` = COALESCE(`responded_at`, NOW())
                 WHERE `id` = :id"
            );
            $upd->execute([
                'req' => $idReq,
                'uid' => $uid,
                'pustakawan' => $librarianName,
                'id' => (int)$refRow['id'],
            ]);
            if ($ownsTx) {
                $db->commit();
            }
            return $idReq;
        } catch (\Throwable $e) {
            if ($ownsTx && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array{kanal?: string, status?: string, q?: string, tahun?: int} $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private static function buildFilterClause(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        $kanal = (string)($filters['kanal'] ?? '');
        $status = (string)($filters['status'] ?? '');
        $q = trim((string)($filters['q'] ?? ''));

        if (in_array($kanal, ['Luring', 'Daring'], true)) {
            $where[] = '`kanal` = :kanal';
            $params['kanal'] = $kanal;
        }
        if (in_array($status, ['BARU', 'DIPROSES', 'DIJAWAB', 'SELESAI', 'ESKALASI_RISET'], true)) {
            $where[] = '`status_layanan` = :status';
            $params['status'] = $status;
        }
        $tahun = (int)($filters['tahun'] ?? 0);
        if ($tahun >= 2020 && $tahun <= 2099) {
            // Rentang yang sama dengan KPI Rekap Laporan agar jumlah baris CSV cocok dengan layar.
            $range = ReportRepository::buildPeriodRange($tahun);
            $where[] = '`created_at` >= :yr_start AND `created_at` < :yr_end';
            $params['yr_start'] = $range['start_dt'];
            $params['yr_end'] = $range['end_dt'];
        }
        if ($q !== '') {
            $where[] = '(`id_tiket` LIKE :q1 OR `nama_pemustaka` LIKE :q2 OR `member_id` LIKE :q3 OR `topik_pertanyaan` LIKE :q4)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }
        return [implode(' AND ', $where), $params];
    }
}
