<?php
/**
 * LitDesk — Mesin Kuota Kelas Konsultasi Riset Dinamis (Custom Min–Max Peserta per Kelas)
 *
 * Penulis : Kamal Abdul Halim (https://github.com/nuzzl3)
 *
 * Mendukung kebijakan kuota yang berbeda di setiap perpustakaan maupun per program:
 * - 0 pendaftar                -> EMPTY
 * - 1 .. (min-1) pendaftar     -> WAITING_FOR_QUOTA (kurang min - n orang)
 * - min .. max pendaftar       -> READY_TO_SCHEDULE (siap dijadwalkan)
 * - > max pendaftar            -> OVER_CAPACITY_SPLIT (pecah otomatis ke gelombang per max orang + sisa)
 * - Mode INDIVIDUAL (1..max)   -> diizinkan untuk pendampingan khusus / tindak lanjut
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class QuotaEngine
{
    public const DEFAULT_MIN_GROUP_SIZE = 3;
    public const DEFAULT_MAX_GROUP_SIZE = 5;

    /**
     * Evaluasi status kuota berdasarkan jumlah pendaftar menunggu & batas min/max kelas
     */
    public static function evaluateCount(
        int $waitingCount,
        int $minSize = self::DEFAULT_MIN_GROUP_SIZE,
        int $maxSize = self::DEFAULT_MAX_GROUP_SIZE
    ): array {
        $count = max(0, $waitingCount);
        $min = max(1, min(50, $minSize));
        $max = max($min, min(100, $maxSize));

        if ($count === 0) {
            return [
                'count' => 0,
                'min_size' => $min,
                'max_size' => $max,
                'status' => 'EMPTY',
                'ready' => false,
                'needed_for_min' => $min,
                'batches_ready' => 0,
                'remainder' => 0,
                'min_progress_pct' => 0,
                'max_progress_pct' => 0,
                'badge_class' => 'badge-secondary',
                'label' => 'Belum Ada Antrean',
            ];
        }

        if ($count < $min) {
            $needed = $min - $count;
            return [
                'count' => $count,
                'min_size' => $min,
                'max_size' => $max,
                'status' => 'WAITING_FOR_QUOTA',
                'ready' => false,
                'needed_for_min' => $needed,
                'batches_ready' => 0,
                'remainder' => $count,
                'min_progress_pct' => (int)round(($count / $min) * 100),
                'max_progress_pct' => (int)round(($count / $max) * 100),
                'badge_class' => 'badge-warning',
                'label' => "Menunggu Kuota ({$count}/{$min} min · kurang {$needed} orang)",
            ];
        }

        if ($count <= $max) {
            return [
                'count' => $count,
                'min_size' => $min,
                'max_size' => $max,
                'status' => 'READY_TO_SCHEDULE',
                'ready' => true,
                'needed_for_min' => 0,
                'batches_ready' => 1,
                'remainder' => 0,
                'min_progress_pct' => 100,
                'max_progress_pct' => (int)round(($count / $max) * 100),
                'badge_class' => 'badge-success',
                'label' => "Siap Dijadwalkan ({$count}/{$max} orang)",
            ];
        }

        $fullBatches = intdiv($count, $max);
        $rem = $count % $max;
        $batchesReady = $fullBatches + ($rem >= $min ? 1 : 0);
        $sisaLabel = $rem > 0 ? " (+ {$rem} sisa)" : '';

        return [
            'count' => $count,
            'min_size' => $min,
            'max_size' => $max,
            'status' => 'OVER_CAPACITY_SPLIT',
            'ready' => true,
            'needed_for_min' => 0,
            'batches_ready' => $batchesReady,
            'remainder' => $rem,
            'min_progress_pct' => 100,
            'max_progress_pct' => 100,
            'badge_class' => 'badge-info',
            'label' => "Dibagi {$fullBatches} Gelombang{$sisaLabel}",
        ];
    }

    /**
     * Memecah daftar antrean pendaftar menjadi gelombang sesuai batas max peserta per kelas
     */
    public static function splitBatches(
        array $requests,
        int $minSize = self::DEFAULT_MIN_GROUP_SIZE,
        int $maxSize = self::DEFAULT_MAX_GROUP_SIZE
    ): array {
        if (empty($requests)) {
            return [];
        }
        $min = max(1, min(50, $minSize));
        $max = max($min, min(100, $maxSize));
        $chunks = array_chunk($requests, $max);
        $result = [];
        foreach ($chunks as $idx => $chunk) {
            $cnt = count($chunk);
            $result[] = [
                'batch_no' => $idx + 1,
                'count' => $cnt,
                'min_size' => $min,
                'max_size' => $max,
                'ready' => $cnt >= $min,
                'status' => $cnt >= $min ? 'READY_TO_SCHEDULE' : 'WAITING_FOR_QUOTA',
                'needed_for_min' => max(0, $min - $cnt),
                'items' => $chunk,
            ];
        }
        return $result;
    }

    /**
     * Ringkasan kuota real-time dari database untuk seluruh jenis Konsultasi Riset aktif
     */
    public static function getQueueSummary(PDO $db, ?array $activeKrCodes = null): array
    {
        $allServices = Standards::getConfiguredResearchServices($db);
        if ($activeKrCodes === null) {
            $activeKrCodes = [];
            foreach ($allServices as $c => $m) {
                if (!empty($m['aktif'])) {
                    $activeKrCodes[] = $c;
                }
            }
        }

        $waitingByJenis = [];
        try {
            $stmt = $db->query(
                "SELECT `id`, `id_permintaan`, `member_id`, `nama_pemustaka`, `peran`, `kode_prodi`, `kontak`,
                        `jenis_konsultasi`, `topik_riset`, `status_antrean`, `id_sesi`, `is_present`, `sumber_tiket_ref`, `created_at`
                 FROM `plg_litdesk_riset_requests`
                 WHERE `status_antrean` = 'MENUNGGU_KUOTA'
                 ORDER BY `created_at` ASC, `id` ASC"
            );
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $k = $row['jenis_konsultasi'];
                if (!isset($waitingByJenis[$k])) {
                    $waitingByJenis[$k] = [];
                }
                $waitingByJenis[$k][] = $row;
            }
        } catch (\Throwable $e) {
            $waitingByJenis = [];
        }

        $summary = [];
        foreach ($allServices as $code => $meta) {
            $isActive = !empty($meta['aktif']) && in_array($code, $activeKrCodes, true);
            $items = $waitingByJenis[$code] ?? [];
            $minP = (int)($meta['min_peserta'] ?? self::DEFAULT_MIN_GROUP_SIZE);
            $maxP = (int)($meta['max_peserta'] ?? self::DEFAULT_MAX_GROUP_SIZE);
            $eval = self::evaluateCount(count($items), $minP, $maxP);
            $summary[$code] = [
                'kode' => $code,
                'nama' => $meta['nama'],
                'singkat' => $meta['singkat'],
                'deskripsi' => $meta['deskripsi'] ?? '',
                'batasan' => $meta['batasan'] ?? '',
                'target_jurusan' => $meta['target_jurusan'] ?? 'SEMUA',
                'pdf_bahan_ajar' => $meta['pdf_bahan_ajar'] ?? '',
                'pdf_label' => $meta['pdf_label'] ?? '',
                'durasi_menit' => (int)($meta['durasi_menit'] ?? 90),
                'min_peserta' => $minP,
                'max_peserta' => $maxP,
                'aktif' => $isActive,
                'eval' => $eval,
                'batches' => self::splitBatches($items, $minP, $maxP),
                'requests' => $items,
            ];
        }

        return $summary;
    }

    /**
     * Membuat sesi Konsultasi Riset baru dan mengaitkan pendaftar secara atomik
     *
     * @return array{ok: bool, id_sesi: string, count: int, error: string}
     */
    public static function createSessionFromRequests(
        PDO $db,
        string $jenisKonsultasi,
        array $requestIds,
        array $sessionData,
        string $tipeKelompok = 'KELOMPOK',
        ?int $minSize = null,
        ?int $maxSize = null
    ): array {
        $allServices = Standards::getConfiguredResearchServices($db);
        $progMeta = $allServices[$jenisKonsultasi] ?? [];
        $min = $minSize !== null ? max(1, min(50, $minSize)) : (int)($progMeta['min_peserta'] ?? self::DEFAULT_MIN_GROUP_SIZE);
        $max = $maxSize !== null ? max($min, min(100, $maxSize)) : (int)($progMeta['max_peserta'] ?? self::DEFAULT_MAX_GROUP_SIZE);

        $tipe = ($tipeKelompok === 'INDIVIDUAL') ? 'INDIVIDUAL' : 'KELOMPOK';
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $requestIds), function ($v) {
            return $v > 0;
        })));

        $cnt = count($cleanIds);
        if ($tipe === 'KELOMPOK' && ($cnt < $min || $cnt > $max)) {
            return [
                'ok' => false,
                'id_sesi' => '',
                'count' => $cnt,
                'error' => "Sesi KELOMPOK untuk program ini wajib memilih minimal {$min} dan maksimal {$max} pendaftar (terpilih: {$cnt}). Gunakan mode INDIVIDUAL jika kurang dari {$min} orang.",
            ];
        }
        if ($tipe === 'INDIVIDUAL' && ($cnt < 1 || $cnt > $max)) {
            return [
                'ok' => false,
                'id_sesi' => '',
                'count' => $cnt,
                'error' => "Sesi INDIVIDUAL wajib memilih minimal 1 pendaftar (maksimal {$max}).",
            ];
        }

        $tanggal = $sessionData['tanggal_sesi'] ?? date('Y-m-d');
        $jam = trim((string)($sessionData['jam_sesi'] ?? '09:00 - 10:30 WIB'));
        $metode = in_array($sessionData['metode'] ?? 'Luring', ['Luring', 'Daring', 'Hybrid'], true)
            ? $sessionData['metode']
            : 'Luring';
        $lokasi = trim((string)($sessionData['lokasi_atau_link'] ?? 'Ruang Konsultasi Riset Perpustakaan'));
        $pustakawanUid = null;
        if (isset($sessionData['pustakawan_uid'])) {
            $pustakawanUid = (int)$sessionData['pustakawan_uid'];
        }
        $namaPustakawan = trim((string)($sessionData['nama_pustakawan'] ?? 'Pustakawan Referensi'));
        if ($namaPustakawan === '') {
            $namaPustakawan = 'Pustakawan Referensi';
        }

        try {
            $ownsTx = !$db->inTransaction();
            if ($ownsTx) {
                $db->beginTransaction();
            }

            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $checkStmt = $db->prepare(
                "SELECT `id`, `jenis_konsultasi`, `status_antrean`
                 FROM `plg_litdesk_riset_requests`
                 WHERE `id` IN ({$placeholders})
                   AND `jenis_konsultasi` = ?
                   AND `status_antrean` = 'MENUNGGU_KUOTA'
                 FOR UPDATE"
            );
            $checkStmt->execute(array_merge($cleanIds, [$jenisKonsultasi]));
            $validRows = $checkStmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($validRows) !== $cnt) {
                if ($ownsTx && $db->inTransaction()) {
                    $db->rollBack();
                }
                return [
                    'ok' => false,
                    'id_sesi' => '',
                    'count' => count($validRows),
                    'error' => 'Sebagian pendaftar yang dipilih sudah terjadwal, dibatalkan, atau tidak sesuai jenis konsultasi. Muat ulang daftar antrean.',
                ];
            }

            $idSesi = InputHelper::generateCode($db, 'plg_litdesk_riset_sessions', 'id_sesi', 'SES', false);

            $ins = $db->prepare(
                "INSERT INTO `plg_litdesk_riset_sessions`
                (`id_sesi`, `jenis_konsultasi`, `tipe_kelompok`, `tanggal_sesi`, `jam_sesi`, `metode`,
                 `lokasi_atau_link`, `jumlah_peserta_terjadwal`, `jumlah_peserta_hadir`, `fase_selesai`,
                 `tindak_lanjut`, `status_sesi`, `pustakawan_uid`, `nama_pustakawan`, `created_at`)
                VALUES
                (:id_sesi, :jenis, :tipe, :tgl, :jam, :metode,
                 :lokasi, :jml, 0, '',
                 'MENUNGGU', 'TERJADWAL', :uid, :nama_p, NOW())"
            );
            $ins->execute([
                'id_sesi' => $idSesi,
                'jenis' => $jenisKonsultasi,
                'tipe' => $tipe,
                'tgl' => $tanggal,
                'jam' => $jam,
                'metode' => $metode,
                'lokasi' => $lokasi,
                'jml' => $cnt,
                'uid' => $pustakawanUid,
                'nama_p' => $namaPustakawan,
            ]);

            $upd = $db->prepare(
                "UPDATE `plg_litdesk_riset_requests`
                 SET `status_antrean` = 'TERJADWAL', `id_sesi` = ?
                 WHERE `id` IN ({$placeholders})
                   AND `status_antrean` = 'MENUNGGU_KUOTA'
                   AND `jenis_konsultasi` = ?"
            );
            $upd->execute(array_merge([$idSesi], $cleanIds, [$jenisKonsultasi]));

            if ($upd->rowCount() !== $cnt) {
                if ($ownsTx && $db->inTransaction()) {
                    $db->rollBack();
                }
                return [
                    'ok' => false,
                    'id_sesi' => '',
                    'count' => $upd->rowCount(),
                    'error' => 'Terjadi perubahan antrean secara bersamaan. Muat ulang daftar antrean lalu coba kembali.',
                ];
            }

            if ($ownsTx && $db->inTransaction()) {
                $db->commit();
            }

            return [
                'ok' => true,
                'id_sesi' => $idSesi,
                'count' => $cnt,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            if (!empty($ownsTx) && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('[LitDesk QuotaEngine] ' . $e->getMessage());
            return [
                'ok' => false,
                'id_sesi' => '',
                'count' => 0,
                'error' => 'Gagal membuat sesi konsultasi. Silakan muat ulang halaman dan coba kembali.',
            ];
        }
    }
}
