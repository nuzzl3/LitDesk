<?php
/**
 * LitDesk — Handler Aksi Literasi Informasi (Portal Publik OPAC & Modul Admin)
 * Mendukung pendaftaran wajib (UB-15 / LAP-20261128-02) dengan transisi aman kegiatan lama.
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class LiterasiActions
{
    /**
     * Memproses pendaftaran peserta kegiatan Literasi dari Portal Publik OPAC (3.1A auto-accept).
     *
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, code: int, message: string, data: array<string, mixed>}
     */
    public static function handlePublicRegister(PDO $db, array $ctx, ?int $nowTs = null): array
    {
        if (empty($ctx['settings']['enable_literasi'])) {
            return ['ok' => false, 'code' => 403, 'message' => 'Layanan Literasi Informasi sedang ditutup sementara.', 'data' => []];
        }
        $idRes = MemberLookup::resolvePublicIdentity($db, $ctx['logged_member'], true, $ctx['valid_roles'], $ctx['valid_dept_codes'], 'nama_peserta', false);
        if (!$idRes['ok']) {
            return ['ok' => false, 'code' => (int)$idRes['code'], 'message' => (string)$idRes['error'], 'data' => []];
        }
        $idKegiatan = InputHelper::post('id_kegiatan', '', 30);
        if ($idKegiatan === '') {
            return ['ok' => false, 'code' => 422, 'message' => 'Silakan pilih kegiatan terlebih dahulu.', 'data' => []];
        }

        $m = $idRes['member'];
        $res = LiterasiRegistrationRepository::registerMember($db, $idKegiatan, [
            'member_id' => $m['member_id'],
            'nama_peserta' => $m['member_name'],
            'peran' => $m['peran'],
            'kode_prodi' => $m['kode_prodi'],
        ], 'OPAC', false, $nowTs);

        return [
            'ok' => $res['ok'],
            'code' => $res['code'],
            'message' => $res['message'],
            'data' => $res['ok'] ? [
                'id_kegiatan' => $idKegiatan,
                'id_pendaftaran' => $res['id_pendaftaran'],
                'status_pendaftaran' => 'TERDAFTAR',
                'active_count' => LiterasiRegistrationRepository::countActiveForEvent($db, $idKegiatan),
            ] : [],
        ];
    }

    /**
     * Memproses pembatalan pendaftaran mandiri oleh anggota di Portal Publik OPAC (3A).
     *
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, code: int, message: string, data: array<string, mixed>}
     */
    public static function handlePublicCancel(PDO $db, array $ctx, ?int $nowTs = null): array
    {
        if (empty($ctx['settings']['enable_literasi'])) {
            return ['ok' => false, 'code' => 403, 'message' => 'Layanan Literasi Informasi sedang ditutup sementara.', 'data' => []];
        }
        $idRes = MemberLookup::resolvePublicIdentity($db, $ctx['logged_member'], true, $ctx['valid_roles'], $ctx['valid_dept_codes'], 'nama_peserta', false);
        if (!$idRes['ok']) {
            return ['ok' => false, 'code' => (int)$idRes['code'], 'message' => (string)$idRes['error'], 'data' => []];
        }
        $idKegiatan = InputHelper::post('id_kegiatan', '', 30);
        if ($idKegiatan === '') {
            return ['ok' => false, 'code' => 422, 'message' => 'Silakan pilih kegiatan yang ingin dibatalkan.', 'data' => []];
        }

        $res = LiterasiRegistrationRepository::cancelMemberRegistration($db, $idKegiatan, (string)$idRes['member']['member_id'], false, $nowTs);
        return [
            'ok' => $res['ok'],
            'code' => $res['code'],
            'message' => $res['message'],
            'data' => $res['ok'] ? [
                'id_kegiatan' => $idKegiatan,
                'status_pendaftaran' => 'BATAL',
                'active_count' => LiterasiRegistrationRepository::countActiveForEvent($db, $idKegiatan),
            ] : [],
        ];
    }

    /**
     * Memproses presensi digital peserta dari Portal Publik OPAC.
     * Menegakkan pendaftaran wajib (6A) & jendela presensi (4A) hanya bila `wajib_daftar = 1` (transisi aman).
     *
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, code: int, message: string, data: array<string, mixed>}
     */
    public static function handlePublicPresensi(PDO $db, array $ctx, ?int $nowTs = null): array
    {
        $settings = $ctx['settings'];
        if (empty($settings['enable_literasi'])) {
            return ['ok' => false, 'code' => 403, 'message' => 'Layanan Literasi Informasi sedang ditutup sementara.', 'data' => []];
        }

        $idKegiatan = InputHelper::post('id_kegiatan', '', 30);
        $idRes = MemberLookup::resolvePublicIdentity(
            $db,
            $ctx['logged_member'],
            !empty($settings['require_member_literasi']),
            $ctx['valid_roles'],
            $ctx['valid_dept_codes'],
            'nama_peserta',
            false
        );
        if (!$idRes['ok']) {
            return ['ok' => false, 'code' => (int)$idRes['code'], 'message' => (string)$idRes['error'], 'data' => []];
        }
        if ($idKegiatan === '') {
            return ['ok' => false, 'code' => 422, 'message' => 'Silakan pilih kelas atau kegiatan terlebih dahulu.', 'data' => []];
        }

        $ev = LiterasiRepository::findOpenPublicEvent($db, $idKegiatan);
        if (!$ev) {
            return ['ok' => false, 'code' => 404, 'message' => 'Kegiatan tidak ditemukan atau presensi belum dibuka.', 'data' => []];
        }

        $m = $idRes['member'];
        $memberId = $m['member_id'] !== '' ? $m['member_id'] : MemberLookup::generateGuestMemberId();
        $gateErr = self::checkPresensiEligibility($db, $ev, $memberId, !empty($ctx['logged_member']), $nowTs);
        if ($gateErr !== null) {
            return $gateErr;
        }

        try {
            $idAtt = LiterasiRepository::insertAttendeeAndSync($db, [
                'id_kegiatan' => $idKegiatan,
                'member_id' => $memberId,
                'nama_peserta' => $m['member_name'],
                'peran' => $m['peran'],
                'kode_prodi' => $m['kode_prodi'],
                'tingkat_kepuasan' => InputHelper::postInt('tingkat_kepuasan', 4, 1, 4),
                'umpan_balik' => InputHelper::post('umpan_balik', '', 1000, true, true),
            ]);
            $okMsg = "Presensi berhasil dicatat atas nama {$m['member_name']} ({$idAtt}) pada kegiatan: {$ev['judul_kegiatan']}.";
            return ['ok' => true, 'code' => 200, 'message' => $okMsg, 'data' => ['id_presensi' => $idAtt, 'id_kegiatan' => $idKegiatan]];
        } catch (\PDOException $e) {
            if ((string)$e->getCode() === '23000' && strpos($e->getMessage(), 'uk_litdesk_att_keg_member') !== false) {
                return ['ok' => false, 'code' => 409, 'message' => 'Nomor anggota Anda sudah tercatat hadir pada kegiatan ini.', 'data' => []];
            }
            error_log('[LitDesk][lit.presensi] ' . $e->getMessage());
            return ['ok' => false, 'code' => 500, 'message' => 'Gagal menyimpan presensi. Silakan coba kembali.', 'data' => []];
        }
    }

    /**
     * Memproses aksi admin Literasi Informasi.
     *
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, subtab: string, type: string, message: string, toast_title?: string, selected_year?: int}
     */
    public static function handleAdmin(string $action, PDO $db, array $ctx): array
    {
        if ($action === 'create_event') return self::adminCreateEvent($db, $ctx);
        if ($action === 'update_event') return self::adminUpdateEvent($db);
        if ($action === 'add_attendee_manual') return self::adminAddAttendee($db, $ctx);
        if ($action === 'remove_registrant') return self::adminRemoveRegistrant($db);
        if ($action === 'mark_registrant_present') return self::adminMarkPresent($db);
        if ($action === 'send_h1_reminders') return self::adminSendH1Reminders($db, $ctx);
        if ($action === 'save_lit_program') return self::adminSaveProgram($db);
        return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => 'Aksi tidak dikenal.'];
    }

    /**
     * Memeriksa prasyarat pendaftaran (6A) & jendela waktu presensi (4A) dengan transisi aman `wajib_daftar`.
     *
     * @param array<string, mixed> $ev
     * @return array{ok: bool, code: int, message: string, data: array<string, mixed>}|null
     */
    private static function checkPresensiEligibility(PDO $db, array $ev, string $memberId, bool $isLoggedMember, ?int $nowTs): ?array
    {
        $idKegiatan = (string)$ev['id_kegiatan'];
        if (LiterasiPolicy::requiresRegistration($ev)) {
            if (!$isLoggedMember) {
                return ['ok' => false, 'code' => 403, 'message' => 'Kegiatan ini mewajibkan pendaftaran. Silakan masuk ke Area Anggota terlebih dahulu untuk mendaftar dan mengisi presensi.', 'data' => []];
            }
            if (!LiterasiRegistrationRepository::isRegisteredActive($db, $idKegiatan, $memberId)) {
                $activeCnt = LiterasiRegistrationRepository::countActiveForEvent($db, $idKegiatan);
                return ['ok' => false, 'code' => 403, 'message' => LiterasiPolicy::buildNotRegisteredPresensiMessage($ev, $activeCnt, $nowTs), 'data' => ['need_register' => true]];
            }
        }
        $win = LiterasiPolicy::isPresensiWindowOpen($ev, $nowTs);
        if (!$win['open']) {
            return ['ok' => false, 'code' => 403, 'message' => $win['reason'], 'data' => ['window_closed' => true]];
        }
        return null;
    }

    /** @param array<string, mixed> $ctx */
    private static function adminCreateEvent(PDO $db, array $ctx): array
    {
        $judul = InputHelper::post('judul_kegiatan', '', 200);
        $narasumber = InputHelper::post('narasumber', $ctx['admin_user']['realname'], 150);
        if ($judul === '' || $narasumber === '') {
            return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => 'Judul kegiatan dan narasumber wajib diisi.'];
        }
        $uploadPdf = Upload::handlePdfUpload('file_bahan_ajar', 'bahan_lit');
        if (!$uploadPdf['ok']) {
            return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => $uploadPdf['error']];
        }

        $prog = InputHelper::post('kategori_program', 'LIT-PROG-A', 20);
        if (!isset($ctx['lit_programs'][$prog])) $prog = 'LIT-PROG-A';
        $tgl = InputHelper::post('tanggal_pelaksanaan', date('Y-m-d'), 15);
        $tahunEv = max(2020, (int)substr($tgl, 0, 4) ?: (int)date('Y'));
        $metodeRaw = InputHelper::post('metode', 'Luring', 15);
        $stRaw = InputHelper::post('status_kegiatan', 'TERPUBLIKASI', 20);

        try {
            $idKeg = LiterasiRepository::insertEvent($db, [
                'tahun' => $tahunEv,
                'kategori_program' => $prog,
                'is_orientasi_maba' => isset($_POST['is_orientasi_maba']) ? 1 : 0,
                'judul_kegiatan' => $judul,
                'tanggal_pelaksanaan' => $tgl,
                'jam_pelaksanaan' => InputHelper::post('jam_pelaksanaan', '09:00 - 11:00 WIB', 30),
                'jam_mulai' => InputHelper::post('jam_mulai', '', 10),
                'jam_selesai' => InputHelper::post('jam_selesai', '', 10),
                'metode' => in_array($metodeRaw, ['Luring', 'Daring', 'Hybrid'], true) ? $metodeRaw : 'Luring',
                'lokasi_atau_link' => InputHelper::post('lokasi_atau_link', '', 255),
                'sasaran_peserta' => InputHelper::post('sasaran_peserta', 'Mahasiswa & Dosen', 150),
                'kuota_peserta' => InputHelper::postInt('kuota_peserta', 0, 0, 65000),
                'batas_pendaftaran' => InputHelper::post('batas_pendaftaran', '', 25),
                'kode_prodi_target' => InputHelper::post('kode_prodi_target', 'SEMUA', 30),
                'narasumber' => $narasumber,
                'file_bukti' => $uploadPdf['path'],
                'status_kegiatan' => in_array($stRaw, ['DIRENCANAKAN', 'TERPUBLIKASI', 'TERLAKSANA', 'BATAL'], true) ? $stRaw : 'TERPUBLIKASI',
                'mode_presensi' => InputHelper::post('mode_presensi', 'OTOMATIS_HARI_H', 20),
                'wajib_daftar' => isset($_POST['has_reg_settings']) ? (isset($_POST['wajib_daftar']) ? 1 : 0) : 1,
            ]);
            return ['ok' => true, 'subtab' => 'kalender', 'type' => 'success', 'message' => "Kegiatan {$idKeg} berhasil ditambahkan ke kalender.", 'toast_title' => 'Literasi Informasi', 'selected_year' => $tahunEv];
        } catch (\Throwable $e) {
            if ($uploadPdf['path'] !== '') Upload::deleteUploadedFile($uploadPdf['path']);
            error_log('[LitDesk][lit.create_event] ' . $e->getMessage());
            return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => 'Gagal menambahkan kegiatan ke kalender. Silakan coba kembali.'];
        }
    }

    private static function adminUpdateEvent(PDO $db): array
    {
        $idKeg = InputHelper::post('id_kegiatan', '', 30);
        $stRaw = InputHelper::post('status_kegiatan', 'TERLAKSANA', 20);
        $upload = Upload::handleEvidenceUpload('file_bukti', 'lit_' . $idKeg);
        if (!$upload['ok']) {
            return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => $upload['error']];
        }

        $oldFile = $upload['path'] !== '' ? LiterasiRepository::getEventEvidenceFile($db, $idKeg) : '';
        $payload = [
            'status_kegiatan' => in_array($stRaw, ['DIRENCANAKAN', 'TERPUBLIKASI', 'TERLAKSANA', 'BATAL'], true) ? $stRaw : 'TERLAKSANA',
            'jumlah_peserta_hadir' => InputHelper::postInt('jumlah_peserta_hadir', 0, 0, 10000),
            'link_daftar_hadir' => InputHelper::sanitizeUrl(InputHelper::post('link_daftar_hadir', '', 255)),
            'link_dokumen_bukti' => InputHelper::sanitizeUrl(InputHelper::post('link_dokumen_bukti', '', 255)),
            'ringkasan_evaluasi' => InputHelper::post('ringkasan_evaluasi', '', 3000, true, true),
            'is_orientasi_maba' => isset($_POST['is_orientasi_maba']) ? 1 : 0,
            'file_bukti' => $upload['path'],
        ];
        if (isset($_POST['has_reg_settings'])) {
            $payload['kuota_peserta'] = InputHelper::postInt('kuota_peserta', 0, 0, 65000);
            $payload['batas_pendaftaran'] = InputHelper::post('batas_pendaftaran', '', 25);
            $payload['jam_mulai'] = InputHelper::post('jam_mulai', '', 10);
            $payload['jam_selesai'] = InputHelper::post('jam_selesai', '', 10);
            $payload['mode_presensi'] = InputHelper::post('mode_presensi', 'OTOMATIS_HARI_H', 20);
            $payload['wajib_daftar'] = isset($_POST['wajib_daftar']) ? 1 : 0;
        }

        try {
            LiterasiRepository::updateEvent($db, $idKeg, $payload);
            if ($upload['path'] !== '' && $oldFile !== '' && $oldFile !== $upload['path']) {
                Upload::deleteUploadedFile($oldFile);
            }
            return ['ok' => true, 'subtab' => 'kalender', 'type' => 'success', 'message' => "Evaluasi, pendaftaran & bukti kegiatan {$idKeg} berhasil diperbarui.", 'toast_title' => 'Literasi Informasi'];
        } catch (\Throwable $e) {
            if ($upload['path'] !== '') Upload::deleteUploadedFile($upload['path']);
            error_log('[LitDesk][lit.update_event] ' . $e->getMessage());
            return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => 'Gagal memperbarui evaluasi & bukti kegiatan. Silakan coba kembali.'];
        }
    }

    /** @param array<string, mixed> $ctx */
    private static function adminAddAttendee(PDO $db, array $ctx): array
    {
        $idKeg = InputHelper::post('id_kegiatan', '', 30);
        $mid = InputHelper::post('member_id', '', 30);
        $nama = InputHelper::post('nama_peserta', '', 120);
        $idLbl = (string)($ctx['settings']['member_id_label'] ?? 'Nomor Anggota');
        if ($idKeg === '' || $mid === '' || $nama === '') {
            return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => "Kegiatan, {$idLbl}, dan Nama Peserta wajib diisi."];
        }
        $peranRaw = InputHelper::post('peran', 'Mahasiswa', 20);
        $prodiRaw = InputHelper::post('kode_prodi', 'LINTAS_UNIT', 20);
        $peran = in_array($peranRaw, Standards::getValidRoles(), true) ? $peranRaw : 'Mahasiswa';
        $prodi = isset($ctx['departments'][$prodiRaw]) ? $prodiRaw : 'LINTAS_UNIT';
        $mode = InputHelper::post('add_mode', 'register_and_attend', 25);

        if ($mode === 'register_only') {
            $reg = LiterasiRegistrationRepository::registerMember($db, $idKeg, ['member_id' => $mid, 'nama_peserta' => $nama, 'peran' => $peran, 'kode_prodi' => $prodi], 'ADMIN', true);
            return ['ok' => $reg['ok'], 'subtab' => 'kalender', 'type' => $reg['ok'] ? 'success' : 'danger', 'message' => $reg['message'], 'toast_title' => 'Pendaftar Literasi'];
        }

        try {
            if (!LiterasiRegistrationRepository::isRegisteredActive($db, $idKeg, $mid)) {
                LiterasiRegistrationRepository::registerMember($db, $idKeg, ['member_id' => $mid, 'nama_peserta' => $nama, 'peran' => $peran, 'kode_prodi' => $prodi], 'ADMIN', true);
            }
            LiterasiRepository::insertAttendeeAndSync($db, [
                'id_kegiatan' => $idKeg, 'member_id' => $mid, 'nama_peserta' => $nama,
                'peran' => $peran, 'kode_prodi' => $prodi,
                'tingkat_kepuasan' => InputHelper::postInt('tingkat_kepuasan', 4, 1, 4), 'umpan_balik' => '',
            ]);
            return ['ok' => true, 'subtab' => 'kalender', 'type' => 'success', 'message' => "Peserta {$nama} ({$mid}) berhasil dicatat hadir.", 'toast_title' => 'Presensi Literasi'];
        } catch (\PDOException $e) {
            if ((string)$e->getCode() === '23000' && strpos($e->getMessage(), 'uk_litdesk_att_keg_member') !== false) {
                return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => "Anggota {$mid} sudah tercatat hadir pada kegiatan ini."];
            }
            error_log('[LitDesk][lit.add_attendee] ' . $e->getMessage());
            return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => 'Gagal menambahkan presensi peserta. Silakan coba kembali.'];
        }
    }

    private static function adminRemoveRegistrant(PDO $db): array
    {
        $idKeg = InputHelper::post('id_kegiatan', '', 30);
        $mid = InputHelper::post('member_id', '', 30);
        $res = LiterasiRegistrationRepository::removeRegistrationByAdmin($db, $idKeg, $mid);
        return ['ok' => $res['ok'], 'subtab' => 'kalender', 'type' => $res['ok'] ? 'success' : 'danger', 'message' => $res['message'], 'toast_title' => 'Pendaftar Literasi'];
    }

    private static function adminMarkPresent(PDO $db): array
    {
        $idKeg = InputHelper::post('id_kegiatan', '', 30);
        $mid = InputHelper::post('member_id', '', 30);
        $reg = LiterasiRegistrationRepository::findByEventAndMember($db, $idKeg, $mid);
        if (!$reg || (string)$reg['status_pendaftaran'] !== 'TERDAFTAR') {
            return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => 'Data pendaftar aktif tidak ditemukan.'];
        }
        try {
            LiterasiRepository::insertAttendeeAndSync($db, [
                'id_kegiatan' => $idKeg,
                'member_id' => $mid,
                'nama_peserta' => (string)$reg['nama_peserta'],
                'peran' => (string)$reg['peran'],
                'kode_prodi' => (string)$reg['kode_prodi'],
                'tingkat_kepuasan' => InputHelper::postInt('tingkat_kepuasan', 4, 1, 4),
                'umpan_balik' => '',
            ]);
            return ['ok' => true, 'subtab' => 'kalender', 'type' => 'success', 'message' => "Pendaftar {$reg['nama_peserta']} ({$mid}) berhasil ditandai hadir.", 'toast_title' => 'Presensi Literasi'];
        } catch (\PDOException $e) {
            if ((string)$e->getCode() === '23000') {
                return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => "Anggota {$mid} sudah tercatat hadir pada kegiatan ini."];
            }
            error_log('[LitDesk][lit.mark_present] ' . $e->getMessage());
            return ['ok' => false, 'subtab' => 'kalender', 'type' => 'danger', 'message' => 'Gagal menandai kehadiran peserta.'];
        }
    }

    /** @param array<string, mixed> $ctx */
    private static function adminSendH1Reminders(PDO $db, array $ctx): array
    {
        $onlyEventId = InputHelper::post('id_kegiatan', '', 30);
        $res = LiterasiReminderService::dispatchH1Reminders($db, $ctx['settings'], null, false, $onlyEventId !== '' ? $onlyEventId : null);
        $ok = $res['sent'] > 0;
        $out = [
            'ok' => $ok,
            'subtab' => 'kalender',
            'type' => $ok ? 'success' : ($res['total'] === 0 ? 'info' : 'warning'),
            'message' => $res['summary'],
        ];
        if ($ok) {
            $out['toast_title'] = 'Pengingat H-1';
        }
        return $out;
    }

    private static function adminSaveProgram(PDO $db): array
    {
        $kode = trim((string)preg_replace('/[^A-Z0-9\-_]/', '', strtoupper(InputHelper::post('prog_kode', '', 20))));
        $nama = InputHelper::post('prog_nama', '', 180);
        if ($kode === '' || $nama === '') {
            return ['ok' => false, 'subtab' => 'program', 'type' => 'danger', 'message' => 'Kode Program dan Nama Kategori Program Literasi wajib diisi.'];
        }
        $uploadPdf = Upload::handlePdfUpload('prog_pdf_file', 'bahan_lit_' . $kode);
        if (!$uploadPdf['ok']) {
            return ['ok' => false, 'subtab' => 'program', 'type' => 'danger', 'message' => $uploadPdf['error']];
        }

        $singkat = InputHelper::post('prog_singkat', '', 100);
        $targetJurusan = InputHelper::post('prog_target_jurusan', 'SEMUA', 30);
        $pdfLabel = InputHelper::post('prog_pdf_label', '', 120);
        $allProg = Standards::getConfiguredLiteracyPrograms($db);
        $oldPdf = (string)($allProg[$kode]['pdf_bahan_ajar'] ?? '');
        $pdfPath = isset($_POST['prog_remove_pdf']) ? '' : $oldPdf;
        if ($uploadPdf['path'] !== '') $pdfPath = $uploadPdf['path'];

        $allProg[$kode] = [
            'kode' => $kode,
            'nama' => $nama,
            'singkat' => $singkat !== '' ? $singkat : $nama,
            'deskripsi' => InputHelper::post('prog_deskripsi', '', 2000, true, true),
            'target_jurusan' => $targetJurusan !== '' ? $targetJurusan : 'SEMUA',
            'pdf_bahan_ajar' => $pdfPath,
            'pdf_label' => $pdfLabel !== '' ? $pdfLabel : ('Modul ' . ($singkat !== '' ? $singkat : $kode)),
            'aktif' => true,
        ];
        Config::set($db, 'literacy_programs', $allProg);
        if ($oldPdf !== '' && $oldPdf !== $pdfPath) Upload::deleteUploadedFile($oldPdf);
        $note = $uploadPdf['path'] !== '' ? ' beserta PDF bahan ajar.' : '.';
        return ['ok' => true, 'subtab' => 'program', 'type' => 'success', 'message' => "Kategori Program Literasi '{$nama}' ({$kode}) berhasil disimpan{$note}", 'toast_title' => 'Program Literasi'];
    }
}
