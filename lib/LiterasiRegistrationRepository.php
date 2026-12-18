<?php
/**
 * LitDesk — Repository SQL Pendaftaran Kegiatan Literasi & Persiapan Pengingat H-1
 * (UB-15 / LAP-20261128-02 — Opsi 1B, 2A, 3A+3.1A, 4A, 5A, 6A + Revisi poin 7 tanpa email_peserta)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class LiterasiRegistrationRepository
{
    /**
     * Mendaftarkan anggota ke kegiatan (auto-accept 3.1A, cek kuota FOR UPDATE 2A, mendukung daftar ulang).
     *
     * @param array<string, mixed> $memberData
     * @return array{ok: bool, code: int, message: string, id_pendaftaran: string, reactivated: bool}
     */
    public static function registerMember(
        PDO $db,
        string $idKegiatan,
        array $memberData,
        string $sumber = 'OPAC',
        bool $bypassLimits = false,
        ?int $nowTs = null
    ): array {
        $sumberSafe = $sumber === 'ADMIN' ? 'ADMIN' : 'OPAC';
        $memberId = trim((string)($memberData['member_id'] ?? ''));
        $nama = trim((string)($memberData['nama_peserta'] ?? ''));
        if ($idKegiatan === '' || $memberId === '' || $nama === '') {
            return self::regError(422, 'Data kegiatan dan identitas peserta wajib lengkap.');
        }

        $ownTx = !$db->inTransaction();
        if ($ownTx) {
            $db->beginTransaction();
        }
        try {
            $ev = self::lockEvent($db, $idKegiatan);
            if (!$ev) {
                return self::rollbackReg($db, $ownTx, 404, 'Kegiatan literasi tidak ditemukan.');
            }
            $existing = self::findByEventAndMember($db, $idKegiatan, $memberId);
            if ($existing && (string)$existing['status_pendaftaran'] === 'TERDAFTAR') {
                return self::rollbackReg($db, $ownTx, 409, 'Nomor anggota ini sudah terdaftar pada kegiatan tersebut.', (string)$existing['id_pendaftaran']);
            }
            if (!$bypassLimits) {
                $open = LiterasiPolicy::isRegistrationOpen($ev, self::countActiveForEvent($db, $idKegiatan), $nowTs);
                if (!$open['open']) {
                    $code = ($open['is_full'] || $open['is_past_deadline']) ? 409 : 403;
                    return self::rollbackReg($db, $ownTx, $code, $open['reason']);
                }
            }

            [$regCode, $reactivated] = self::upsertRegistrationRow($db, $existing, $idKegiatan, $memberId, $nama, $memberData, $sumberSafe);
            if ($ownTx) {
                $db->commit();
            }
            return [
                'ok' => true,
                'code' => 200,
                'message' => "Pendaftaran berhasil atas nama {$nama} ({$regCode}) pada kegiatan: {$ev['judul_kegiatan']}.",
                'id_pendaftaran' => $regCode,
                'reactivated' => $reactivated,
            ];
        } catch (\Throwable $e) {
            error_log('[LitDesk][lit.register] ' . $e->getMessage());
            return self::rollbackReg($db, $ownTx, 500, 'Gagal menyimpan pendaftaran. Silakan coba kembali.');
        }
    }

    /**
     * Membatalkan pendaftaran peserta (3A mandiri oleh anggota atau oleh admin).
     *
     * @return array{ok: bool, code: int, message: string}
     */
    public static function cancelMemberRegistration(
        PDO $db,
        string $idKegiatan,
        string $memberId,
        bool $isAdmin = false,
        ?int $nowTs = null
    ): array {
        $existing = self::findByEventAndMember($db, $idKegiatan, $memberId);
        if (!$existing || (string)$existing['status_pendaftaran'] !== 'TERDAFTAR') {
            return ['ok' => false, 'code' => 404, 'message' => 'Data pendaftaran aktif tidak ditemukan pada kegiatan ini.'];
        }

        $hasAttended = LiterasiRepository::hasAttended($db, $idKegiatan, $memberId);
        if (!$isAdmin) {
            $ev = self::lockEvent($db, $idKegiatan, false);
            if (!$ev) {
                return ['ok' => false, 'code' => 404, 'message' => 'Kegiatan literasi tidak ditemukan.'];
            }
            $chk = LiterasiPolicy::canMemberCancel($ev, $hasAttended, $nowTs);
            if (!$chk['ok']) {
                return ['ok' => false, 'code' => 409, 'message' => $chk['reason']];
            }
        } elseif ($hasAttended) {
            return ['ok' => false, 'code' => 409, 'message' => 'Peserta ini sudah tercatat hadir sehingga pendaftarannya tidak dapat dibatalkan.'];
        }

        $db->prepare(
            "UPDATE `plg_litdesk_lit_registrations`
             SET `status_pendaftaran` = 'BATAL', `cancelled_at` = NOW()
             WHERE `id` = :id"
        )->execute(['id' => (int)$existing['id']]);

        return ['ok' => true, 'code' => 200, 'message' => 'Pendaftaran kegiatan berhasil dibatalkan.'];
    }

    /**
     * Menghapus baris pendaftaran manual oleh admin (ditolak bila peserta sudah tercatat hadir — 5A).
     *
     * @return array{ok: bool, code: int, message: string}
     */
    public static function removeRegistrationByAdmin(PDO $db, string $idKegiatan, string $memberId): array
    {
        if (LiterasiRepository::hasAttended($db, $idKegiatan, $memberId)) {
            return ['ok' => false, 'code' => 409, 'message' => 'Peserta sudah tercatat hadir sehingga tidak dapat dihapus dari daftar.'];
        }
        $stmt = $db->prepare('DELETE FROM `plg_litdesk_lit_registrations` WHERE `id_kegiatan` = :k AND `member_id` = :m');
        $stmt->execute(['k' => $idKegiatan, 'm' => $memberId]);
        if ($stmt->rowCount() < 1) {
            return ['ok' => false, 'code' => 404, 'message' => 'Data pendaftaran tidak ditemukan.'];
        }
        return ['ok' => true, 'code' => 200, 'message' => "Pendaftar {$memberId} berhasil dihapus dari kegiatan ini."];
    }

    /** @return array<string, mixed>|null */
    public static function findByEventAndMember(PDO $db, string $idKegiatan, string $memberId): ?array
    {
        $stmt = $db->prepare(
            'SELECT `id`, `id_pendaftaran`, `id_kegiatan`, `member_id`, `nama_peserta`, `peran`,
                    `kode_prodi`, `status_pendaftaran`, `sumber_daftar`, `reminder_h1_sent_at`,
                    `registered_at`, `cancelled_at`
             FROM `plg_litdesk_lit_registrations`
             WHERE `id_kegiatan` = :k AND `member_id` = :m LIMIT 1'
        );
        $stmt->execute(['k' => $idKegiatan, 'm' => $memberId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function isRegisteredActive(PDO $db, string $idKegiatan, string $memberId): bool
    {
        $row = self::findByEventAndMember($db, $idKegiatan, $memberId);
        return $row !== null && (string)$row['status_pendaftaran'] === 'TERDAFTAR';
    }

    public static function countActiveForEvent(PDO $db, string $idKegiatan): int
    {
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM `plg_litdesk_lit_registrations`
             WHERE `id_kegiatan` = :k AND `status_pendaftaran` = 'TERDAFTAR'"
        );
        $stmt->execute(['k' => $idKegiatan]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Menghitung jumlah pendaftar aktif (`TERDAFTAR`) massal untuk daftar kegiatan (anti N+1).
     *
     * @param array<int, string> $eventIds
     * @return array<string, int>
     */
    public static function countActiveByEvents(PDO $db, array $eventIds): array
    {
        if (empty($eventIds)) {
            return [];
        }
        try {
            $ph = implode(',', array_fill(0, count($eventIds), '?'));
            $stmt = $db->prepare(
                "SELECT `id_kegiatan`, COUNT(*) AS total
                 FROM `plg_litdesk_lit_registrations`
                 WHERE `status_pendaftaran` = 'TERDAFTAR' AND `id_kegiatan` IN ({$ph})
                 GROUP BY `id_kegiatan`"
            );
            $stmt->execute(array_values($eventIds));
            $out = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $out[(string)$r['id_kegiatan']] = (int)$r['total'];
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Peta status pendaftaran & kehadiran seorang anggota untuk halaman agenda OPAC (2 query batch).
     *
     * @param array<int, string> $eventIds
     * @return array<string, array{registered: bool, status_pendaftaran: ?string, id_pendaftaran: ?string, attended: bool, id_presensi: ?string}>
     */
    public static function getMemberStatusMapForEvents(PDO $db, string $memberId, array $eventIds): array
    {
        if ($memberId === '' || empty($eventIds)) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($eventIds), '?'));
        $params = array_merge([$memberId], array_values($eventIds));
        $map = [];

        $regStmt = $db->prepare(
            "SELECT `id_kegiatan`, `id_pendaftaran`, `status_pendaftaran`
             FROM `plg_litdesk_lit_registrations`
             WHERE `member_id` = ? AND `id_kegiatan` IN ({$ph})"
        );
        $regStmt->execute($params);
        foreach ($regStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $k = (string)$r['id_kegiatan'];
            $map[$k] = [
                'registered' => (string)$r['status_pendaftaran'] === 'TERDAFTAR',
                'status_pendaftaran' => (string)$r['status_pendaftaran'],
                'id_pendaftaran' => (string)$r['id_pendaftaran'],
                'attended' => false,
                'id_presensi' => null,
            ];
        }

        $attStmt = $db->prepare(
            "SELECT `id_kegiatan`, `id_presensi`
             FROM `plg_litdesk_lit_attendees`
             WHERE `member_id` = ? AND `id_kegiatan` IN ({$ph})"
        );
        $attStmt->execute($params);
        foreach ($attStmt->fetchAll(PDO::FETCH_ASSOC) as $a) {
            $k = (string)$a['id_kegiatan'];
            if (!isset($map[$k])) {
                $map[$k] = ['registered' => false, 'status_pendaftaran' => null, 'id_pendaftaran' => null, 'attended' => true, 'id_presensi' => (string)$a['id_presensi']];
            } else {
                $map[$k]['attended'] = true;
                $map[$k]['id_presensi'] = (string)$a['id_presensi'];
            }
        }
        return $map;
    }

    /**
     * Riwayat pendaftaran kegiatan literasi milik satu anggota untuk tab Area Anggota.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listByMember(PDO $db, string $memberId, int $limit = 15): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $db->prepare(
            'SELECT r.`id_pendaftaran`, r.`id_kegiatan`, r.`status_pendaftaran`, r.`registered_at`,
                    a.`id_presensi`, a.`created_at` AS `attended_at`,
                    e.`judul_kegiatan`, e.`tanggal_pelaksanaan`, e.`jam_pelaksanaan`, e.`metode`,
                    e.`lokasi_atau_link`, e.`status_kegiatan`
             FROM `plg_litdesk_lit_registrations` r
             LEFT JOIN `plg_litdesk_lit_events` e ON e.`id_kegiatan` = r.`id_kegiatan`
             LEFT JOIN `plg_litdesk_lit_attendees` a
               ON a.`id_kegiatan` = r.`id_kegiatan` AND a.`member_id` = r.`member_id`
             WHERE r.`member_id` = :m
             ORDER BY r.`id` DESC LIMIT ' . $limit
        );
        $stmt->execute(['m' => $memberId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Daftar gabungan Pendaftar + Presensi untuk modal Admin & Ekspor CSV (5A),
     * mencakup presensi tanpa baris pendaftaran dan mengambil email langsung dari `member` (revisi poin 7).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listCombinedParticipantsForEvent(PDO $db, string $idKegiatan, string $statusFilter = ''): array
    {
        $sqlReg = "SELECT r.`id_pendaftaran`, a.`id_presensi`, r.`id_kegiatan`, r.`member_id`,
                          r.`nama_peserta`, COALESCE(m.`member_email`, '') AS `member_email`,
                          r.`peran`, r.`kode_prodi`, r.`status_pendaftaran`, r.`sumber_daftar`,
                          r.`registered_at`, r.`cancelled_at`, r.`reminder_h1_sent_at`,
                          a.`tingkat_kepuasan`, a.`umpan_balik`, a.`created_at` AS `attended_at`,
                          0 AS `is_legacy_attendee`
                   FROM `plg_litdesk_lit_registrations` r
                   LEFT JOIN `plg_litdesk_lit_attendees` a
                     ON a.`id_kegiatan` = r.`id_kegiatan` AND a.`member_id` = r.`member_id`
                   LEFT JOIN `member` m ON m.`member_id` = r.`member_id`
                   WHERE r.`id_kegiatan` = :k1";

        $sqlLegacy = "SELECT NULL AS `id_pendaftaran`, a.`id_presensi`, a.`id_kegiatan`, a.`member_id`,
                             a.`nama_peserta`, COALESCE(m.`member_email`, '') AS `member_email`,
                             a.`peran`, a.`kode_prodi`, NULL AS `status_pendaftaran`, 'LEGACY' AS `sumber_daftar`,
                             NULL AS `registered_at`, NULL AS `cancelled_at`, NULL AS `reminder_h1_sent_at`,
                             a.`tingkat_kepuasan`, a.`umpan_balik`, a.`created_at` AS `attended_at`,
                             1 AS `is_legacy_attendee`
                      FROM `plg_litdesk_lit_attendees` a
                      LEFT JOIN `plg_litdesk_lit_registrations` r
                        ON r.`id_kegiatan` = a.`id_kegiatan` AND r.`member_id` = a.`member_id`
                      LEFT JOIN `member` m ON m.`member_id` = a.`member_id`
                      WHERE a.`id_kegiatan` = :k2 AND r.`id` IS NULL";

        $stmt = $db->prepare("SELECT * FROM ({$sqlReg} UNION ALL {$sqlLegacy}) combined ORDER BY COALESCE(`attended_at`, `registered_at`) DESC");
        $stmt->execute(['k1' => $idKegiatan, 'k2' => $idKegiatan]);

        $filter = strtoupper(trim($statusFilter));
        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $eff = !empty($row['id_presensi']) ? 'HADIR' : (string)($row['status_pendaftaran'] ?? 'BATAL');
            $row['status_efektif'] = $eff;
            $row['is_legacy_attendee'] = (int)$row['is_legacy_attendee'] === 1;
            if ($filter === '' || $eff === $filter) {
                $result[] = $row;
            }
        }
        return $result;
    }

    /**
     * Daftar pendaftar target pengingat H-1 (D-010 #5 / S5-04); email dibaca langsung dari `member`.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listPendingH1Reminders(PDO $db, ?string $targetDate = null): array
    {
        $tgl = $targetDate !== null && trim($targetDate) !== '' ? trim($targetDate) : date('Y-m-d', strtotime('+1 day'));
        $stmt = $db->prepare(
            "SELECT r.`id` AS `registration_id`, r.`id_pendaftaran`, r.`id_kegiatan`,
                    r.`member_id`, r.`nama_peserta`, COALESCE(m.`member_email`, '') AS `member_email`,
                    e.`judul_kegiatan`, e.`tanggal_pelaksanaan`, e.`jam_pelaksanaan`,
                    e.`jam_mulai`, e.`jam_selesai`, e.`metode`, e.`lokasi_atau_link`
             FROM `plg_litdesk_lit_registrations` r
             INNER JOIN `plg_litdesk_lit_events` e ON e.`id_kegiatan` = r.`id_kegiatan`
             LEFT JOIN `member` m ON m.`member_id` = r.`member_id`
             WHERE r.`status_pendaftaran` = 'TERDAFTAR'
               AND r.`reminder_h1_sent_at` IS NULL
               AND e.`status_kegiatan` = 'TERPUBLIKASI'
               AND e.`tanggal_pelaksanaan` = :tgl
             ORDER BY r.`id` ASC"
        );
        $stmt->execute(['tgl' => $tgl]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function markH1ReminderSent(PDO $db, int $registrationId): bool
    {
        $stmt = $db->prepare(
            'UPDATE `plg_litdesk_lit_registrations`
             SET `reminder_h1_sent_at` = NOW()
             WHERE `id` = :id AND `reminder_h1_sent_at` IS NULL'
        );
        $stmt->execute(['id' => $registrationId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @param array<string, mixed>|null $existing
     * @param array<string, mixed> $memberData
     * @return array{0: string, 1: bool}
     */
    private static function upsertRegistrationRow(PDO $db, ?array $existing, string $idKeg, string $mid, string $nama, array $memberData, string $sumber): array
    {
        $peran = in_array((string)($memberData['peran'] ?? ''), Standards::getValidRoles(), true) ? (string)$memberData['peran'] : 'Mahasiswa';
        $prodi = trim((string)($memberData['kode_prodi'] ?? 'LINTAS_UNIT')) ?: 'LINTAS_UNIT';

        if ($existing) {
            $db->prepare(
                "UPDATE `plg_litdesk_lit_registrations`
                 SET `nama_peserta` = :nama, `peran` = :peran, `kode_prodi` = :prodi,
                     `status_pendaftaran` = 'TERDAFTAR', `sumber_daftar` = :sumber,
                     `reminder_h1_sent_at` = NULL, `registered_at` = NOW(), `cancelled_at` = NULL
                 WHERE `id` = :id"
            )->execute(['nama' => $nama, 'peran' => $peran, 'prodi' => $prodi, 'sumber' => $sumber, 'id' => (int)$existing['id']]);
            return [(string)$existing['id_pendaftaran'], true];
        }

        $code = (string)InputHelper::executeWithCodeRetry(static function () use ($db, $idKeg, $mid, $nama, $peran, $prodi, $sumber): string {
            $c = InputHelper::generateCode($db, 'plg_litdesk_lit_registrations', 'id_pendaftaran', 'REG', false);
            $db->prepare(
                "INSERT INTO `plg_litdesk_lit_registrations`
                (`id_pendaftaran`, `id_kegiatan`, `member_id`, `nama_peserta`, `peran`, `kode_prodi`,
                 `status_pendaftaran`, `sumber_daftar`, `registered_at`)
                VALUES (:reg, :keg, :mid, :nama, :peran, :prodi, 'TERDAFTAR', :sumber, NOW())"
            )->execute(['reg' => $c, 'keg' => $idKeg, 'mid' => $mid, 'nama' => $nama, 'peran' => $peran, 'prodi' => $prodi, 'sumber' => $sumber]);
            return $c;
        }, 4, 'uk_litdesk_reg_code');
        return [$code, false];
    }

    /** @return array<string, mixed>|null */
    private static function lockEvent(PDO $db, string $idKegiatan, bool $forUpdate = true): ?array
    {
        $lock = ($forUpdate && $db->inTransaction()) ? ' FOR UPDATE' : '';
        $stmt = $db->prepare(
            "SELECT `id_kegiatan`, `judul_kegiatan`, `tanggal_pelaksanaan`, `jam_pelaksanaan`,
                    `jam_mulai`, `jam_selesai`, `kuota_peserta`, `batas_pendaftaran`,
                    `status_kegiatan`, `mode_presensi`, `wajib_daftar`
             FROM `plg_litdesk_lit_events` WHERE `id_kegiatan` = :k LIMIT 1{$lock}"
        );
        $stmt->execute(['k' => $idKegiatan]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @return array{ok: bool, code: int, message: string, id_pendaftaran: string, reactivated: bool} */
    private static function regError(int $code, string $message, string $regCode = ''): array
    {
        return ['ok' => false, 'code' => $code, 'message' => $message, 'id_pendaftaran' => $regCode, 'reactivated' => false];
    }

    /** @return array{ok: bool, code: int, message: string, id_pendaftaran: string, reactivated: bool} */
    private static function rollbackReg(PDO $db, bool $ownTx, int $code, string $message, string $regCode = ''): array
    {
        if ($ownTx && $db->inTransaction()) {
            $db->rollBack();
        }
        return self::regError($code, $message, $regCode);
    }
}
