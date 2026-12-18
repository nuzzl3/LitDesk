<?php
/**
 * LitDesk — Handler Aksi Konsultasi Riset (Portal Publik OPAC & Modul Admin)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class RisetActions
{
    /**
     * Mengembalikan data kuota publik tanpa informasi pribadi (untuk GET quota_status).
     *
     * @param array<int, string> $activeKrCodes
     * @return array<string, array<string, mixed>>
     */
    public static function buildPublicQuotaStatus(PDO $db, array $activeKrCodes): array
    {
        $summary = QuotaEngine::getQueueSummary($db, $activeKrCodes);
        $publicQuota = [];
        foreach ($summary as $code => $item) {
            if (!$item['aktif']) {
                continue;
            }
            $publicQuota[$code] = [
                'kode' => $code,
                'nama' => $item['nama'],
                'singkat' => $item['singkat'],
                'count' => $item['eval']['count'],
                'min_size' => $item['eval']['min_size'],
                'max_size' => $item['eval']['max_size'],
                'status' => $item['eval']['status'],
                'label' => $item['eval']['label'],
                'batches_ready' => $item['eval']['batches_ready'],
                'needed_for_min' => $item['eval']['needed_for_min'],
                'min_progress_pct' => $item['eval']['min_progress_pct'],
                'max_progress_pct' => $item['eval']['max_progress_pct'],
            ];
        }
        return $publicQuota;
    }

    /**
     * Memproses pendaftaran antrean Konsultasi Riset dari Portal Publik OPAC.
     *
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, code: int, message: string, data: array<string, mixed>}
     */
    public static function handlePublicSubmit(PDO $db, array $ctx): array
    {
        $settings = $ctx['settings'];
        if (empty($settings['enable_riset'])) {
            return ['ok' => false, 'code' => 403, 'message' => 'Layanan Konsultasi Riset sedang ditutup sementara.', 'data' => []];
        }

        $idRes = MemberLookup::resolvePublicIdentity(
            $db,
            $ctx['logged_member'],
            !empty($settings['require_member_riset']),
            $ctx['valid_roles'],
            $ctx['valid_dept_codes'],
            'nama_pemustaka',
            true
        );
        if (!$idRes['ok']) {
            return ['ok' => false, 'code' => (int)$idRes['code'], 'message' => (string)$idRes['error'], 'data' => []];
        }

        $jenis = InputHelper::post('jenis_konsultasi', 'KR-01', 15);
        $topik = InputHelper::post('topik_riset', '', 2000, true, true);
        $researchServices = $ctx['research_services'];
        if (!in_array($jenis, $ctx['active_kr_codes'], true) || !isset($researchServices[$jenis])) {
            return ['ok' => false, 'code' => 422, 'message' => 'Topik Konsultasi Riset yang dipilih tidak tersedia.', 'data' => []];
        }
        if ($topik === '') {
            return ['ok' => false, 'code' => 422, 'message' => 'Rencana judul atau topik riset wajib diisi.', 'data' => []];
        }

        $m = $idRes['member'];
        $memberId = $m['member_id'] !== '' ? $m['member_id'] : MemberLookup::generateGuestMemberId();
        $existingReq = RisetRepository::findActiveRequest($db, $memberId, $jenis);
        if ($existingReq) {
            $err = ($existingReq['status_antrean'] === 'TERJADWAL')
                ? "Anda sudah memiliki sesi terjadwal pada topik ini ({$existingReq['id_permintaan']}). Selesaikan sesi terlebih dahulu sebelum mendaftar ulang."
                : "Anda sudah terdaftar pada antrean topik ini ({$existingReq['id_permintaan']}). Pustakawan akan menghubungi Anda saat jadwal sesi ditetapkan.";
            return ['ok' => false, 'code' => 409, 'message' => $err, 'data' => []];
        }

        try {
            $idReq = RisetRepository::insertRequest($db, [
                'member_id' => $memberId,
                'nama_pemustaka' => $m['member_name'],
                'peran' => $m['peran'],
                'kode_prodi' => $m['kode_prodi'],
                'kontak' => $m['kontak'] !== '' ? $m['kontak'] : $memberId,
                'jenis_konsultasi' => $jenis,
                'topik_riset' => $topik,
            ]);
            $qCount = RisetRepository::countWaitingByJenis($db, $jenis);
            $minP = (int)($researchServices[$jenis]['min_peserta'] ?? $settings['riset_min_quota']);
            $maxP = (int)($researchServices[$jenis]['max_peserta'] ?? $settings['riset_max_quota']);
            $eval = QuotaEngine::evaluateCount($qCount, $minP, $maxP);
            $okMsg = "Pendaftaran berhasil atas nama {$m['member_name']} ({$idReq})! Status kuota saat ini: {$eval['label']}.";
            return ['ok' => true, 'code' => 200, 'message' => $okMsg, 'data' => ['id_permintaan' => $idReq, 'quota' => $eval]];
        } catch (\Throwable $e) {
            error_log('[LitDesk][riset.submit] ' . $e->getMessage());
            return ['ok' => false, 'code' => 500, 'message' => 'Gagal menyimpan pendaftaran Konsultasi Riset. Silakan coba kembali.', 'data' => []];
        }
    }

    /**
     * Memproses aksi admin Konsultasi Riset.
     *
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, subtab: string, type: string, message: string, toast_title?: string}
     */
    public static function handleAdmin(string $action, PDO $db, array $ctx): array
    {
        if ($action === 'add_request') {
            return self::adminAddRequest($db, $ctx);
        }
        if ($action === 'schedule_session') {
            return self::adminScheduleSession($db, $ctx);
        }
        if ($action === 'resend_session_email') {
            return self::adminResendSessionEmail($db, $ctx);
        }
        if ($action === 'save_logbook') {
            return self::adminSaveLogbook($db);
        }
        if ($action === 'cancel_request') {
            $reqId = InputHelper::postInt('request_id', 0, 1);
            if ($reqId > 0) {
                RisetRepository::cancelWaitingRequest($db, $reqId);
            }
            return ['ok' => true, 'subtab' => 'antrean', 'type' => 'success', 'message' => 'Pendaftaran antrean telah dibatalkan.'];
        }
        if ($action === 'save_research_program') {
            return self::adminSaveProgram($db, $ctx);
        }
        return ['ok' => false, 'subtab' => 'antrean', 'type' => 'danger', 'message' => 'Aksi tidak dikenal.'];
    }

    /** @param array<string, mixed> $ctx */
    private static function adminAddRequest(PDO $db, array $ctx): array
    {
        $mid = InputHelper::post('member_id', '', 30);
        $nama = InputHelper::post('nama_pemustaka', '', 120);
        $jenis = InputHelper::post('jenis_konsultasi', 'KR-01', 10);
        $topik = InputHelper::post('topik_riset', '', 2000, true, true);
        $idLbl = (string)($ctx['settings']['member_id_label'] ?? 'Nomor Anggota');

        if ($mid === '' || $nama === '' || $topik === '' || !isset($ctx['research_services'][$jenis])) {
            return ['ok' => false, 'subtab' => 'antrean', 'type' => 'danger', 'message' => "{$idLbl}, Nama Lengkap, Topik Konsultasi, dan Rencana Topik Riset wajib diisi."];
        }
        $peranRaw = InputHelper::post('peran', 'Mahasiswa', 20);
        $prodiRaw = InputHelper::post('kode_prodi', 'LINTAS_UNIT', 20);

        try {
            $idReq = RisetRepository::insertRequest($db, [
                'member_id' => $mid,
                'nama_pemustaka' => $nama,
                'peran' => in_array($peranRaw, $ctx['valid_roles'], true) ? $peranRaw : 'Mahasiswa',
                'kode_prodi' => isset($ctx['departments'][$prodiRaw]) ? $prodiRaw : 'LINTAS_UNIT',
                'kontak' => InputHelper::post('kontak', '', 100),
                'jenis_konsultasi' => $jenis,
                'topik_riset' => $topik,
            ]);
            return ['ok' => true, 'subtab' => 'antrean', 'type' => 'success', 'message' => "Pendaftar berhasil ditambahkan ke antrean {$jenis} ({$idReq}).", 'toast_title' => 'Konsultasi Riset'];
        } catch (\Throwable $e) {
            error_log('[LitDesk][riset.add_request] ' . $e->getMessage());
            return ['ok' => false, 'subtab' => 'antrean', 'type' => 'danger', 'message' => 'Gagal menambahkan pendaftar ke antrean. Silakan coba kembali.'];
        }
    }

    /** @param array<string, mixed> $ctx */
    private static function adminScheduleSession(PDO $db, array $ctx): array
    {
        $jenis = InputHelper::post('jenis_konsultasi', 'KR-01', 10);
        $tipe = InputHelper::post('tipe_kelompok', 'KELOMPOK', 15);
        $reqIds = isset($_POST['request_ids']) && is_array($_POST['request_ids']) ? $_POST['request_ids'] : [];
        $sessionData = [
            'tanggal_sesi' => InputHelper::post('tanggal_sesi', date('Y-m-d'), 15),
            'jam_sesi' => InputHelper::post('jam_sesi', '09:00 - 10:30 WIB', 30),
            'metode' => InputHelper::post('metode', 'Luring', 15),
            'lokasi_atau_link' => InputHelper::post('lokasi_atau_link', 'Ruang Konsultasi Riset', 255),
            'pustakawan_uid' => $ctx['admin_user']['uid'],
            'nama_pustakawan' => InputHelper::post('nama_pustakawan', $ctx['admin_user']['realname'], 100),
        ];

        $res = QuotaEngine::createSessionFromRequests($db, $jenis, $reqIds, $sessionData, $tipe);
        if ($res['ok']) {
            $msg = "Sesi {$res['id_sesi']} ({$jenis}) berhasil dijadwalkan untuk {$res['count']} peserta.";
            if (InputHelper::post('send_email_notify', '', 5) === '1') {
                $notify = self::sendSessionScheduleNotifications($db, (string)$res['id_sesi'], $ctx['research_services'], $ctx['settings']);
                $msg .= ' ' . $notify['summary'];
            }
            return ['ok' => true, 'subtab' => 'sesi', 'type' => 'success', 'message' => $msg, 'toast_title' => 'Jadwal Sesi'];
        }
        return ['ok' => false, 'subtab' => 'antrean', 'type' => 'danger', 'message' => (string)$res['error']];
    }

    /**
     * Memilih alamat email penerima: prioritas member.member_email SLiMS, fallback kontak jika email valid (S5-02).
     *
     * @param array<string, mixed> $participant
     */
    public static function resolveParticipantEmail(array $participant): string
    {
        $memberEmail = trim((string)($participant['member_email'] ?? ''));
        if (MailHelper::isValidEmail($memberEmail)) {
            return $memberEmail;
        }
        $kontak = trim((string)($participant['kontak'] ?? ''));
        return MailHelper::isValidEmail($kontak) ? $kontak : '';
    }

    /**
     * Mengirim email notifikasi jadwal sesi ke seluruh peserta secara non-blocking (S5-02).
     *
     * @param array<string, array<string, mixed>> $researchServices
     * @param array<string, mixed> $settings
     * @return array{total: int, sent: int, no_email: int, failed: int, smtp_ready: bool, summary: string}
     */
    public static function sendSessionScheduleNotifications(
        PDO $db,
        string $idSesi,
        array $researchServices,
        array $settings
    ): array {
        $session = RisetRepository::findSessionByCode($db, $idSesi);
        if (!$session) {
            return ['total' => 0, 'sent' => 0, 'no_email' => 0, 'failed' => 0, 'smtp_ready' => false, 'summary' => 'Data sesi tidak ditemukan.'];
        }
        $participants = RisetRepository::listSessionParticipantsWithEmail($db, $idSesi);
        $total = count($participants);
        if ($total === 0) {
            return ['total' => 0, 'sent' => 0, 'no_email' => 0, 'failed' => 0, 'smtp_ready' => MailHelper::isSmtpConfigured(), 'summary' => 'Tidak ada peserta terdaftar pada sesi ini.'];
        }
        if (!MailHelper::isSmtpConfigured()) {
            return ['total' => $total, 'sent' => 0, 'no_email' => 0, 'failed' => 0, 'smtp_ready' => false, 'summary' => '(SMTP SLiMS belum dikonfigurasi — notifikasi email tidak dikirim; jadwal tetap tampil di Area Anggota.)'];
        }

        $jenis = (string)($session['jenis_konsultasi'] ?? '');
        $session['nama_program'] = (string)($researchServices[$jenis]['nama'] ?? $jenis);
        $portalUrl = Http::buildPublicPortalUrl(['tab' => 'riset']);
        $sent = 0;
        $noEmail = 0;
        $failed = 0;

        foreach ($participants as $p) {
            $email = self::resolveParticipantEmail($p);
            if ($email === '') {
                $noEmail++;
                continue;
            }
            $r = MailHelper::sendRisetScheduledEmail($email, $session, $p, $portalUrl, $settings);
            if (!empty($r['sent'])) {
                $sent++;
            } else {
                $failed++;
            }
        }

        $notes = [];
        if ($noEmail > 0) {
            $notes[] = "{$noEmail} tanpa email valid";
        }
        if ($failed > 0) {
            $notes[] = "{$failed} gagal kirim";
        }
        $summary = "Email notifikasi: {$sent}/{$total} terkirim" . (!empty($notes) ? ' (' . implode(', ', $notes) . ').' : '.');
        return ['total' => $total, 'sent' => $sent, 'no_email' => $noEmail, 'failed' => $failed, 'smtp_ready' => true, 'summary' => $summary];
    }

    /** @param array<string, mixed> $ctx */
    private static function adminResendSessionEmail(PDO $db, array $ctx): array
    {
        $idSesi = InputHelper::post('id_sesi', '', 30);
        if ($idSesi === '') {
            return ['ok' => false, 'subtab' => 'sesi', 'type' => 'danger', 'message' => 'Kode sesi tidak valid.'];
        }
        $session = RisetRepository::findSessionByCode($db, $idSesi);
        if (!$session) {
            return ['ok' => false, 'subtab' => 'sesi', 'type' => 'danger', 'message' => 'Data sesi tidak ditemukan.'];
        }
        if (($session['status_sesi'] ?? '') !== 'TERJADWAL') {
            return ['ok' => false, 'subtab' => 'sesi', 'type' => 'warning', 'message' => 'Kirim ulang notifikasi hanya tersedia untuk sesi berstatus Terjadwal.'];
        }

        $notify = self::sendSessionScheduleNotifications($db, $idSesi, $ctx['research_services'], $ctx['settings']);
        $ok = $notify['sent'] > 0;
        $res = [
            'ok' => $ok,
            'subtab' => 'sesi',
            'type' => $ok ? 'success' : 'warning',
            'message' => "Notifikasi jadwal sesi {$idSesi}: {$notify['summary']}",
        ];
        if ($ok) {
            $res['toast_title'] = 'Notifikasi Jadwal';
        }
        return $res;
    }

    private static function adminSaveLogbook(PDO $db): array
    {
        $idSesi = InputHelper::post('id_sesi', '', 30);
        $faseArr = isset($_POST['fase_selesai']) && is_array($_POST['fase_selesai']) ? $_POST['fase_selesai'] : [];
        $faseStr = implode(',', array_intersect(['Fase I', 'Fase II', 'Fase III'], $faseArr));
        $tlRaw = InputHelper::post('tindak_lanjut', 'SELESAI', 30);
        $tindakLanjut = in_array($tlRaw, ['MENUNGGU', 'SELESAI', 'SESI_INDIVIDUAL', 'RUJUK_DOSEN_PEMBIMBING'], true) ? $tlRaw : 'SELESAI';
        $stRaw = InputHelper::post('status_sesi', 'SELESAI', 15);
        $statusSesi = in_array($stRaw, ['TERJADWAL', 'SELESAI', 'BATAL'], true) ? $stRaw : 'SELESAI';
        $presentIds = isset($_POST['present_ids']) && is_array($_POST['present_ids']) ? array_map('intval', $_POST['present_ids']) : [];

        $upload = Upload::handleEvidenceUpload('file_bukti', 'riset_' . $idSesi);
        if (!$upload['ok']) {
            return ['ok' => false, 'subtab' => 'sesi', 'type' => 'danger', 'message' => $upload['error']];
        }

        $oldFile = $upload['path'] !== '' ? RisetRepository::getSessionEvidenceFile($db, $idSesi) : '';
        try {
            $hadirCount = RisetRepository::saveLogbook($db, $idSesi, $presentIds, [
                'fase_selesai' => $faseStr,
                'ringkasan_masalah' => InputHelper::post('ringkasan_masalah', '', 3000, true, true),
                'saran_kunci' => InputHelper::post('saran_kunci', '', 3000, true, true),
                'tindak_lanjut' => $tindakLanjut,
                'link_bukti' => InputHelper::sanitizeUrl(InputHelper::post('link_bukti', '', 255)),
                'status_sesi' => $statusSesi,
                'file_bukti' => $upload['path'],
            ]);
            if ($upload['path'] !== '' && $oldFile !== '' && $oldFile !== $upload['path']) {
                Upload::deleteUploadedFile($oldFile);
            }
            return ['ok' => true, 'subtab' => 'sesi', 'type' => 'success', 'message' => "Logbook & kehadiran sesi {$idSesi} ({$hadirCount} hadir) berhasil disimpan.", 'toast_title' => 'Logbook Riset'];
        } catch (\Throwable $e) {
            if ($upload['path'] !== '') {
                Upload::deleteUploadedFile($upload['path']);
            }
            error_log('[LitDesk][riset.logbook] ' . $e->getMessage());
            return ['ok' => false, 'subtab' => 'sesi', 'type' => 'danger', 'message' => 'Gagal menyimpan logbook sesi. Silakan coba kembali.'];
        }
    }

    /** @param array<string, mixed> $ctx */
    private static function adminSaveProgram(PDO $db, array $ctx): array
    {
        $kode = (string)preg_replace('/[^A-Z0-9\-]/', '', strtoupper(InputHelper::post('prog_kode', '', 15)));
        $nama = InputHelper::post('prog_nama', '', 160);
        if ($kode === '' || $nama === '') {
            return ['ok' => false, 'subtab' => 'program', 'type' => 'danger', 'message' => 'Kode Program dan Nama Program Konsultasi Riset wajib diisi.'];
        }
        $uploadPdf = Upload::handlePdfUpload('prog_pdf_file', 'bahan_riset_' . $kode);
        if (!$uploadPdf['ok']) {
            return ['ok' => false, 'subtab' => 'program', 'type' => 'danger', 'message' => $uploadPdf['error']];
        }

        $settings = $ctx['settings'];
        $minP = InputHelper::postInt('prog_min_peserta', (int)($settings['riset_min_quota'] ?? 3), 1, 50);
        $maxP = InputHelper::postInt('prog_max_peserta', (int)($settings['riset_max_quota'] ?? 5), $minP, 100);
        $singkat = InputHelper::post('prog_singkat', '', 80);
        $targetJurusan = InputHelper::post('prog_target_jurusan', 'SEMUA', 30);
        $pdfLabel = InputHelper::post('prog_pdf_label', '', 120);

        $allProg = Standards::getConfiguredResearchServices($db);
        $existing = $allProg[$kode] ?? [];
        $oldPdf = (string)($existing['pdf_bahan_ajar'] ?? '');
        $pdfPath = isset($_POST['prog_remove_pdf']) ? '' : $oldPdf;
        if ($uploadPdf['path'] !== '') {
            $pdfPath = $uploadPdf['path'];
        }

        $allProg[$kode] = [
            'kode' => $kode,
            'nama' => $nama,
            'singkat' => $singkat !== '' ? $singkat : $nama,
            'deskripsi' => InputHelper::post('prog_deskripsi', '', 2000, true, true),
            'batasan' => InputHelper::post('prog_batasan', '', 500, true, true),
            'durasi_menit' => InputHelper::postInt('prog_durasi', 90, 15, 240),
            'min_peserta' => $minP,
            'max_peserta' => $maxP,
            'target_jurusan' => $targetJurusan !== '' ? $targetJurusan : 'SEMUA',
            'pdf_bahan_ajar' => $pdfPath,
            'pdf_label' => $pdfLabel !== '' ? $pdfLabel : ('Modul ' . ($singkat !== '' ? $singkat : $kode)),
            'fase' => $existing['fase'] ?? [],
            'aktif' => isset($_POST['prog_aktif']),
        ];

        Config::set($db, 'research_programs', $allProg);
        if ($oldPdf !== '' && $oldPdf !== $pdfPath) {
            Upload::deleteUploadedFile($oldPdf);
        }
        $note = $uploadPdf['path'] !== '' ? ' beserta PDF bahan ajar.' : '.';
        return ['ok' => true, 'subtab' => 'program', 'type' => 'success', 'message' => "Program Konsultasi Riset '{$nama}' ({$kode}) berhasil disimpan{$note}", 'toast_title' => 'Program Konsultasi Riset'];
    }
}
