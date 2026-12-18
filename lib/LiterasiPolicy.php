<?php
/**
 * LitDesk — Aturan Domain Murni Pendaftaran Wajib, Kuota & Jendela Presensi Literasi
 * (UB-15 / LAP-20261128-02 — Opsi 2A, 3A+3.1A, 4A, 6A)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

class LiterasiPolicy
{
    public const VALID_PRESENSI_MODES = ['OTOMATIS_HARI_H', 'BUKA', 'TUTUP'];
    public const VALID_REG_STATUSES = ['TERDAFTAR', 'BATAL'];

    /**
     * Menentukan apakah kegiatan menerapkan kebijakan wajib mendaftar sebelum presensi.
     * Kegiatan lama pra-migrasi 4_* bernilai DEFAULT 0 (tidak wajib daftar) agar transisi aman.
     *
     * @param array<string, mixed> $event
     */
    public static function requiresRegistration(array $event): bool
    {
        return !empty($event['wajib_daftar']);
    }

    /**
     * Memvalidasi & menormalisasi input TIME opsional (HH:MM atau HH:MM:SS) untuk MariaDB STRICT.
     */
    public static function normalizeTime(?string $val): ?string
    {
        $s = trim((string)$val);
        if ($s === '') {
            return null;
        }
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $s, $m)) {
            return null;
        }
        return sprintf('%02d:%02d:%02d', (int)$m[1], (int)$m[2], isset($m[3]) ? (int)$m[3] : 0);
    }

    /**
     * Memvalidasi & menormalisasi input DATETIME opsional (termasuk HTML datetime-local) untuk MariaDB STRICT.
     */
    public static function normalizeDateTime(?string $val): ?string
    {
        $s = str_replace('T', ' ', trim((string)$val));
        if ($s === '') {
            return null;
        }
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $fmt) {
            $dt = \DateTime::createFromFormat($fmt, $s);
            if ($dt instanceof \DateTime && $dt->format($fmt) === $s) {
                return $dt->format('Y-m-d H:i:s');
            }
        }
        return null;
    }

    /**
     * Mengevaluasi apakah pendaftaran kegiatan masih dibuka (2A: kuota & batas waktu opsional).
     *
     * @param array<string, mixed> $event
     * @return array{open: bool, reason: string, remaining: ?int, is_full: bool, is_past_deadline: bool}
     */
    public static function isRegistrationOpen(array $event, int $activeCount, ?int $nowTs = null): array
    {
        $now = $nowTs ?? time();
        $quota = isset($event['kuota_peserta']) && $event['kuota_peserta'] !== null ? (int)$event['kuota_peserta'] : 0;
        $remaining = $quota > 0 ? max(0, $quota - $activeCount) : null;

        if ((string)($event['status_kegiatan'] ?? '') !== 'TERPUBLIKASI') {
            return ['open' => false, 'reason' => 'Pendaftaran untuk kegiatan ini sedang tidak dibuka.', 'remaining' => $remaining, 'is_full' => false, 'is_past_deadline' => false];
        }

        $deadline = trim((string)($event['batas_pendaftaran'] ?? ''));
        if ($deadline !== '') {
            $dlTs = strtotime($deadline);
            if ($dlTs !== false && $now > $dlTs) {
                return ['open' => false, 'reason' => 'Pendaftaran kegiatan ini telah melewati batas waktu.', 'remaining' => $remaining, 'is_full' => false, 'is_past_deadline' => true];
            }
        } else {
            $evDate = trim((string)($event['tanggal_pelaksanaan'] ?? ''));
            if ($evDate !== '' && date('Y-m-d', $now) > $evDate) {
                return ['open' => false, 'reason' => 'Tanggal pelaksanaan kegiatan ini telah berlalu.', 'remaining' => $remaining, 'is_full' => false, 'is_past_deadline' => true];
            }
        }

        if ($quota > 0 && $activeCount >= $quota) {
            return ['open' => false, 'reason' => 'Kuota peserta untuk kegiatan ini sudah penuh.', 'remaining' => 0, 'is_full' => true, 'is_past_deadline' => false];
        }

        return ['open' => true, 'reason' => '', 'remaining' => $remaining, 'is_full' => false, 'is_past_deadline' => false];
    }

    /**
     * Mengevaluasi apakah jendela presensi kegiatan sedang dibuka (4A: otomatis hari-H + sakelar admin).
     *
     * @param array<string, mixed> $event
     * @return array{open: bool, reason: string, mode: string}
     */
    public static function isPresensiWindowOpen(array $event, ?int $nowTs = null): array
    {
        $now = $nowTs ?? time();
        $status = (string)($event['status_kegiatan'] ?? '');
        $mode = (string)($event['mode_presensi'] ?? 'OTOMATIS_HARI_H');
        if (!in_array($mode, self::VALID_PRESENSI_MODES, true)) {
            $mode = 'OTOMATIS_HARI_H';
        }

        if (in_array($status, ['DIRENCANAKAN', 'BATAL'], true)) {
            return ['open' => false, 'reason' => 'Kegiatan ini belum dipublikasikan atau telah dibatalkan.', 'mode' => $mode];
        }
        if ($mode === 'TUTUP') {
            return ['open' => false, 'reason' => 'Presensi untuk kegiatan ini sedang ditutup oleh pustakawan.', 'mode' => $mode];
        }
        if ($mode === 'BUKA') {
            return ['open' => true, 'reason' => '', 'mode' => $mode];
        }
        // Kegiatan tanpa wajib daftar pada mode default menerima presensi tanpa batas jendela hari-H
        if (!self::requiresRegistration($event)) {
            return ['open' => true, 'reason' => '', 'mode' => $mode];
        }
        if ($status === 'TERLAKSANA') {
            return ['open' => false, 'reason' => 'Kegiatan ini telah selesai dan presensi sudah ditutup.', 'mode' => $mode];
        }

        $evDate = trim((string)($event['tanggal_pelaksanaan'] ?? ''));
        $today = date('Y-m-d', $now);
        if ($evDate !== '' && $today < $evDate) {
            return ['open' => false, 'reason' => "Presensi baru dibuka pada hari pelaksanaan ({$evDate}).", 'mode' => $mode];
        }
        if ($evDate !== '' && $today > $evDate) {
            return ['open' => false, 'reason' => 'Waktu pengisian presensi pada hari pelaksanaan telah berakhir. Hubungi pustakawan jika memerlukan pencatatan manual.', 'mode' => $mode];
        }

        $jamMulai = trim((string)($event['jam_mulai'] ?? ''));
        if ($evDate !== '' && $jamMulai !== '') {
            $startTs = strtotime($evDate . ' ' . $jamMulai);
            if ($startTs !== false && $now < ($startTs - 900)) {
                return ['open' => false, 'reason' => 'Presensi dibuka 15 menit sebelum acara dimulai (mulai ' . substr($jamMulai, 0, 5) . ').', 'mode' => $mode];
            }
        }

        return ['open' => true, 'reason' => '', 'mode' => $mode];
    }

    /**
     * Memeriksa apakah anggota boleh membatalkan pendaftarannya secara mandiri (3A).
     *
     * @param array<string, mixed> $event
     * @return array{ok: bool, reason: string}
     */
    public static function canMemberCancel(array $event, bool $hasAttended, ?int $nowTs = null): array
    {
        if ($hasAttended) {
            return ['ok' => false, 'reason' => 'Pendaftaran tidak dapat dibatalkan karena presensi Anda sudah tercatat hadir.'];
        }
        if ((string)($event['status_kegiatan'] ?? '') !== 'TERPUBLIKASI') {
            return ['ok' => false, 'reason' => 'Pendaftaran tidak dapat dibatalkan karena kegiatan sudah selesai atau tidak aktif.'];
        }

        $now = $nowTs ?? time();
        $deadline = trim((string)($event['batas_pendaftaran'] ?? ''));
        if ($deadline !== '') {
            $dlTs = strtotime($deadline);
            if ($dlTs !== false && $now > $dlTs) {
                return ['ok' => false, 'reason' => 'Batas waktu pendaftaran telah lewat sehingga pendaftaran tidak dapat dibatalkan mandiri.'];
            }
        }

        $evDate = trim((string)($event['tanggal_pelaksanaan'] ?? ''));
        $today = date('Y-m-d', $now);
        if ($evDate !== '' && $today > $evDate) {
            return ['ok' => false, 'reason' => 'Tanggal pelaksanaan kegiatan telah berlalu.'];
        }
        $jamMulai = trim((string)($event['jam_mulai'] ?? ''));
        if ($evDate !== '' && $today === $evDate && $jamMulai !== '') {
            $startTs = strtotime($evDate . ' ' . $jamMulai);
            if ($startTs !== false && $now >= $startTs) {
                return ['ok' => false, 'reason' => 'Kegiatan sudah dimulai sehingga pendaftaran tidak dapat dibatalkan mandiri.'];
            }
        }

        return ['ok' => true, 'reason' => ''];
    }

    /**
     * Pesan kontekstual bagi anggota yang mencoba presensi sebelum mendaftar (6A).
     *
     * @param array<string, mixed> $event
     */
    public static function buildNotRegisteredPresensiMessage(array $event, int $activeCount, ?int $nowTs = null): string
    {
        $regState = self::isRegistrationOpen($event, $activeCount, $nowTs);
        if ($regState['open']) {
            return 'Anda belum terdaftar pada kegiatan ini. Silakan daftar terlebih dahulu melalui tombol "Daftar Kegiatan" sebelum mengisi presensi.';
        }
        return 'Anda belum terdaftar pada kegiatan ini dan pendaftaran sudah ditutup atau kuota penuh. Jika Anda hadir di lokasi, silakan hubungi pustakawan pendamping untuk pencatatan presensi manual.';
    }
}
