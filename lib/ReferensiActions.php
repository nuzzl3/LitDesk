<?php
/**
 * LitDesk — Handler Aksi Reference Desk (Portal Publik OPAC & Modul Admin)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class ReferensiActions
{
    /**
     * Memproses aksi publik Reference Desk (submit_referensi, track_ticket, reply_ticket).
     *
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, code: int, message: string, data: array<string, mixed>}
     */
    public static function handlePublic(string $action, PDO $db, array $ctx): array
    {
        $settings = $ctx['settings'];
        if (empty($settings['enable_referensi'])) {
            return ['ok' => false, 'code' => 403, 'message' => 'Layanan Reference Desk sedang ditutup sementara.', 'data' => []];
        }

        if ($action === 'submit_referensi') {
            return self::publicSubmitTicket($db, $ctx);
        }
        if ($action === 'track_ticket') {
            return self::publicTrackTicket($db, $ctx);
        }
        if ($action === 'reply_ticket') {
            return self::publicReplyTicket($db, $ctx);
        }

        return ['ok' => false, 'code' => 400, 'message' => 'Aksi tidak dikenal.', 'data' => []];
    }

    /**
     * Memproses aksi admin Reference Desk (quick_log, respond_ticket, escalate_riset, chatbot, kategori).
     *
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, subtab: string, type: string, message: string, toast_title?: string}
     */
    public static function handleAdmin(string $action, PDO $db, array $ctx): array
    {
        if ($action === 'quick_log') {
            return self::adminQuickLog($db, $ctx);
        }
        if ($action === 'respond_ticket') {
            return self::adminRespondTicket($db, $ctx);
        }
        if ($action === 'escalate_riset') {
            return self::adminEscalateRiset($db, $ctx);
        }
        if ($action === 'save_chatbot_meta') {
            return self::adminSaveChatbotMeta($db);
        }
        if ($action === 'save_chatbot_node') {
            return self::adminSaveChatbotNode($db);
        }
        if ($action === 'del_chatbot_node') {
            return self::adminDeleteChatbotNode($db);
        }
        if ($action === 'reset_chatbot_default') {
            Config::set($db, 'chatbot_flow', Standards::getDefaultChatbotFlow());
            return ['ok' => true, 'subtab' => 'chatbot', 'type' => 'success', 'message' => 'Alur Asisten Chat dikembalikan ke templat bawaan.', 'toast_title' => 'Asisten Chat'];
        }
        if ($action === 'save_ref_category') {
            return self::adminSaveCategory($db);
        }
        return ['ok' => false, 'subtab' => 'inbox', 'type' => 'danger', 'message' => 'Aksi tidak dikenal.'];
    }

    /**
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, code: int, message: string, data: array<string, mixed>}
     */
    private static function publicSubmitTicket(PDO $db, array $ctx): array
    {
        $settings = $ctx['settings'];
        $refServices = $ctx['ref_services'];
        $activeRefCodes = $ctx['active_ref_codes'];
        $idRes = MemberLookup::resolvePublicIdentity(
            $db,
            $ctx['logged_member'],
            !empty($settings['require_member_referensi']),
            $ctx['valid_roles'],
            $ctx['valid_dept_codes'],
            'nama_pemustaka',
            true
        );

        $defaultRefCode = !empty($activeRefCodes) ? $activeRefCodes[0] : 'REF-01';
        $sub = InputHelper::post('jenis_sublayanan', $defaultRefCode, 20);
        if (!isset($refServices[$sub])) {
            $sub = $defaultRefCode;
        }
        $topik = InputHelper::post('topik_pertanyaan', '', 2000, true, true);
        $fallbackEmail = InputHelper::post('member_email_fallback', '', 100);

        if (!$idRes['ok']) {
            return ['ok' => false, 'code' => (int)$idRes['code'], 'message' => (string)$idRes['error'], 'data' => []];
        }
        if ($topik === '') {
            return ['ok' => false, 'code' => 422, 'message' => 'Pertanyaan Anda wajib diisi. Tuliskan informasi atau koleksi yang dicari.', 'data' => []];
        }

        $memberCheck = $idRes['member'];
        $targetEmail = MailHelper::isValidEmail($memberCheck['member_email'])
            ? (string)$memberCheck['member_email']
            : (MailHelper::isValidEmail($fallbackEmail) ? $fallbackEmail : '');
        $kontakSave = $targetEmail !== ''
            ? $targetEmail
            : ($memberCheck['kontak'] !== '' ? $memberCheck['kontak'] : ($memberCheck['member_id'] ?: '-'));
        $saveMid = $memberCheck['member_id'] !== '' ? $memberCheck['member_id'] : MemberLookup::generateGuestMemberId();

        try {
            $accessCode = InputHelper::generateTicketAccessCode(6);
            $idTiket = RefLogRepository::insertPublicTicket($db, [
                'access_code_hash' => InputHelper::hashTicketAccessCode($accessCode),
                'member_id' => $saveMid,
                'nama_pemustaka' => $memberCheck['member_name'],
                'peran' => $memberCheck['peran'],
                'kode_prodi' => $memberCheck['kode_prodi'],
                'kontak' => $kontakSave,
                'jenis_sublayanan' => $sub,
                'topik_pertanyaan' => $topik,
                'durasi_menit' => (int)$refServices[$sub]['durasi_menit'],
            ]);

            $trackFullUrl = Http::buildPublicPortalUrl(['tab' => 'referensi', 'view' => 'lacak', 'tiket' => $idTiket]);
            $mailRes = MailHelper::sendTicketCreatedEmail($targetEmail, $memberCheck['member_name'], $idTiket, $topik, $trackFullUrl, $settings, $accessCode);
            $okMsg = "Pertanyaan berhasil dikirim! Kode Tiket: {$idTiket} · Kode Akses: {$accessCode}. "
                . 'Simpan Kode Akses ini dengan aman karena hanya ditampilkan satu kali ini untuk membuka status atau membalas tiket tanpa masuk Area Anggota. '
                . ($mailRes['sent'] ? $mailRes['status'] : '(' . $mailRes['status'] . ')');

            return [
                'ok' => true,
                'code' => 200,
                'message' => $okMsg,
                'data' => [
                    'id_tiket' => $idTiket,
                    'access_code' => $accessCode,
                    'member_id' => $saveMid,
                    'email_sent' => $mailRes['sent'],
                    'email_status' => $mailRes['status'],
                ],
            ];
        } catch (\Throwable $e) {
            error_log('[LitDesk][ref.submit] ' . $e->getMessage());
            return ['ok' => false, 'code' => 500, 'message' => 'Gagal menyimpan pertanyaan. Silakan coba kembali.', 'data' => []];
        }
    }

    /**
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, code: int, message: string, data: array<string, mixed>}
     */
    private static function publicTrackTicket(PDO $db, array $ctx): array
    {
        $kodeTiket = strtoupper(InputHelper::post('kode_tiket', '', 30));
        $verifier = InputHelper::post('verifier', '', 100);
        if ($kodeTiket === '') {
            return ['ok' => false, 'code' => 422, 'message' => 'Masukkan Kode Tiket Anda (contoh: REF-' . date('Ymd') . '-001).', 'data' => []];
        }

        $ticket = RefLogRepository::findByTicketCode($db, $kodeTiket);
        $auth = MemberLookup::authorizeTicketAccess($ticket, $ctx['logged_member'], $kodeTiket, $verifier, 15, 900);
        if (!$auth['ok']) {
            return ['ok' => false, 'code' => $auth['status'], 'message' => $auth['message'], 'data' => []];
        }

        $biblio = !empty($ticket['biblio_id']) ? MemberLookup::getBiblioById($db, (int)$ticket['biblio_id']) : null;
        return [
            'ok' => true,
            'code' => 200,
            'message' => 'Tiket ditemukan.',
            'data' => [
                'ticket_row' => $ticket,
                'biblio' => $biblio,
                'ticket' => [
                    'id_tiket' => $ticket['id_tiket'],
                    'nama_pemustaka' => $ticket['nama_pemustaka'],
                    'kontak_masked' => InputHelper::maskContact($ticket['kontak'] ?? ''),
                    'jenis_sublayanan' => $ticket['jenis_sublayanan'],
                    'topik_pertanyaan' => $ticket['topik_pertanyaan'],
                    'sumber_direkomendasikan' => $ticket['sumber_direkomendasikan'],
                    'tindak_lanjut_pemustaka' => $ticket['tindak_lanjut_pemustaka'],
                    'status_layanan' => $ticket['status_layanan'],
                    'nama_pustakawan' => $ticket['nama_pustakawan'],
                    'created_at' => $ticket['created_at'],
                    'responded_at' => $ticket['responded_at'],
                    'biblio' => $biblio,
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, code: int, message: string, data: array<string, mixed>}
     */
    private static function publicReplyTicket(PDO $db, array $ctx): array
    {
        $kodeTiket = strtoupper(InputHelper::post('kode_tiket', '', 30));
        $verifier = InputHelper::post('verifier', '', 100);
        $balasan = InputHelper::post('tindak_lanjut_pemustaka', '', 1500, true, true);
        if ($kodeTiket === '' || $balasan === '') {
            return ['ok' => false, 'code' => 422, 'message' => 'Kode tiket dan tanggapan wajib diisi.', 'data' => []];
        }

        $ticket = RefLogRepository::findByTicketCode($db, $kodeTiket);
        $auth = MemberLookup::authorizeTicketAccess($ticket, $ctx['logged_member'], $kodeTiket, $verifier, 15, 900);
        if (!$auth['ok']) {
            return ['ok' => false, 'code' => $auth['status'], 'message' => $auth['message'], 'data' => []];
        }

        $existing = trim((string)($ticket['tindak_lanjut_pemustaka'] ?? ''));
        $merged = $existing !== '' ? ($existing . "\n[" . date('Y-m-d H:i') . '] ' . $balasan) : ('[' . date('Y-m-d H:i') . '] ' . $balasan);
        RefLogRepository::updateFollowUp($db, (int)$ticket['id'], $merged);
        $ticket['tindak_lanjut_pemustaka'] = $merged;
        $biblio = !empty($ticket['biblio_id']) ? MemberLookup::getBiblioById($db, (int)$ticket['biblio_id']) : null;

        return [
            'ok' => true,
            'code' => 200,
            'message' => 'Terima kasih! Tanggapan Anda pada tiket ' . $kodeTiket . ' telah tersimpan.',
            'data' => ['tindak_lanjut_pemustaka' => $merged, 'ticket_row' => $ticket, 'biblio' => $biblio],
        ];
    }

    /**
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, subtab: string, type: string, message: string, toast_title?: string}
     */
    private static function adminQuickLog(PDO $db, array $ctx): array
    {
        $departments = $ctx['departments'];
        $refServices = $ctx['ref_services'];
        $validRoles = $ctx['valid_roles'];
        $admin = $ctx['admin_user'];

        $nama = InputHelper::post('nama_pemustaka', '', 120);
        $topik = InputHelper::post('topik_pertanyaan', '', 2000, true, true);
        if ($nama === '' || $topik === '') {
            return ['ok' => false, 'subtab' => 'inbox', 'type' => 'danger', 'message' => 'Nama pemustaka dan pertanyaan wajib diisi.'];
        }
        $peranRaw = InputHelper::post('peran', 'Mahasiswa', 20);
        $prodiRaw = InputHelper::post('kode_prodi', 'LINTAS_UNIT', 20);
        $subRaw = InputHelper::post('jenis_sublayanan', 'REF-01', 10);
        $kanalRaw = InputHelper::post('kanal', 'Luring', 10);
        $sub = isset($refServices[$subRaw]) ? $subRaw : 'REF-01';
        $kanal = in_array($kanalRaw, ['Luring', 'Daring'], true) ? $kanalRaw : 'Luring';

        try {
            $idTiket = RefLogRepository::insertQuickLog($db, [
                'member_id' => InputHelper::post('member_id', '', 30),
                'nama_pemustaka' => $nama,
                'peran' => in_array($peranRaw, $validRoles, true) ? $peranRaw : 'Mahasiswa',
                'kode_prodi' => isset($departments[$prodiRaw]) ? $prodiRaw : 'LINTAS_UNIT',
                'kontak' => InputHelper::post('kontak', '', 100),
                'kanal' => $kanal,
                'jenis_sublayanan' => $sub,
                'topik_pertanyaan' => $topik,
                'sumber_direkomendasikan' => InputHelper::post('sumber_direkomendasikan', '', 2000, true, true),
                'biblio_id' => InputHelper::postInt('biblio_id', 0, 0),
                'durasi_menit' => InputHelper::postInt('durasi_menit', (int)$refServices[$sub]['durasi_menit'], 1, 180),
                'pustakawan_uid' => $admin['uid'],
                'nama_pustakawan' => $admin['realname'],
            ]);
            return ['ok' => true, 'subtab' => 'inbox', 'type' => 'success', 'message' => "Interaksi referensi {$kanal} berhasil dicatat ({$idTiket}).", 'toast_title' => 'Reference Desk'];
        } catch (\Throwable $e) {
            error_log('[LitDesk][ref.quick_log] ' . $e->getMessage());
            return ['ok' => false, 'subtab' => 'inbox', 'type' => 'danger', 'message' => 'Gagal menyimpan catatan referensi. Silakan coba kembali.'];
        }
    }

    /**
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, subtab: string, type: string, message: string, toast_title?: string}
     */
    private static function adminRespondTicket(PDO $db, array $ctx): array
    {
        $logId = InputHelper::postInt('log_id', 0, 1);
        $jawaban = InputHelper::post('sumber_direkomendasikan', '', 3000, true, true);
        $biblioId = InputHelper::postInt('biblio_id', 0, 0);
        $durasi = InputHelper::postInt('durasi_menit', 15, 1, 180);
        $rawStatus = InputHelper::post('status_layanan', 'DIJAWAB', 20);
        $status = in_array($rawStatus, ['DIPROSES', 'DIJAWAB', 'SELESAI'], true) ? $rawStatus : 'DIJAWAB';
        $admin = $ctx['admin_user'];

        if ($logId <= 0 || $jawaban === '') {
            return ['ok' => false, 'subtab' => 'inbox', 'type' => 'danger', 'message' => 'Jawaban atau rekomendasi sumber wajib diisi.'];
        }

        try {
            RefLogRepository::saveResponse($db, $logId, [
                'sumber_direkomendasikan' => $jawaban,
                'biblio_id' => $biblioId,
                'durasi_menit' => $durasi,
                'status_layanan' => $status,
                'pustakawan_uid' => $admin['uid'],
                'nama_pustakawan' => $admin['realname'],
            ]);

            $mailNote = '';
            $tRow = RefLogRepository::findById($db, $logId);
            if ($tRow) {
                $targetEmail = '';
                if (!empty($tRow['member_id'])) {
                    $mInfo = MemberLookup::verifyMemberById($db, (string)$tRow['member_id']);
                    if ($mInfo && MailHelper::isValidEmail($mInfo['member_email'])) {
                        $targetEmail = (string)$mInfo['member_email'];
                    }
                }
                if ($targetEmail === '' && MailHelper::isValidEmail($tRow['kontak'] ?? '')) {
                    $targetEmail = trim((string)$tRow['kontak']);
                }
                $biblioInfo = $biblioId > 0 ? MemberLookup::getBiblioById($db, $biblioId) : null;
                $trackFullUrl = Http::buildPublicPortalUrl(['tab' => 'referensi', 'view' => 'lacak', 'tiket' => (string)$tRow['id_tiket']]);
                $mailRes = MailHelper::sendTicketReplyEmail(
                    $targetEmail,
                    (string)$tRow['nama_pemustaka'],
                    (string)$tRow['id_tiket'],
                    (string)$tRow['topik_pertanyaan'],
                    $jawaban,
                    $admin['realname'],
                    $trackFullUrl,
                    $biblioInfo,
                    $ctx['settings']
                );
                $mailNote = ' ' . $mailRes['status'];
            }
            return ['ok' => true, 'subtab' => 'inbox', 'type' => 'success', 'message' => 'Jawaban tiket berhasil disimpan.' . $mailNote, 'toast_title' => 'Reference Desk'];
        } catch (\Throwable $e) {
            error_log('[LitDesk][ref.respond] ' . $e->getMessage());
            return ['ok' => false, 'subtab' => 'inbox', 'type' => 'danger', 'message' => 'Gagal menyimpan jawaban tiket. Silakan coba kembali.'];
        }
    }

    /**
     * @param array<string, mixed> $ctx
     * @return array{ok: bool, subtab: string, type: string, message: string, toast_title?: string}
     */
    private static function adminEscalateRiset(PDO $db, array $ctx): array
    {
        $logId = InputHelper::postInt('log_id', 0, 1);
        $jenisKr = InputHelper::post('jenis_konsultasi', 'KR-01', 10);
        if (!isset($ctx['research_services'][$jenisKr])) {
            $jenisKr = 'KR-01';
        }
        $refRow = RefLogRepository::findById($db, $logId);
        if (!$refRow) {
            return ['ok' => false, 'subtab' => 'inbox', 'type' => 'danger', 'message' => 'Data referensi tidak ditemukan.'];
        }
        if ($refRow['status_layanan'] === 'ESKALASI_RISET' && !empty($refRow['id_eskalasi_riset'])) {
            return ['ok' => false, 'subtab' => 'inbox', 'type' => 'warning', 'message' => 'Tiket ini sudah dirujuk sebelumnya ke ' . $refRow['id_eskalasi_riset'] . '.'];
        }

        try {
            $idReq = RefLogRepository::escalateToRiset($db, $refRow, $jenisKr, (int)$ctx['admin_user']['uid'], (string)$ctx['admin_user']['realname']);
            return ['ok' => true, 'subtab' => 'inbox', 'type' => 'success', 'message' => "Tiket {$refRow['id_tiket']} berhasil dirujuk ke Konsultasi Riset {$jenisKr} ({$idReq}).", 'toast_title' => 'Rujuk Konsultasi Riset'];
        } catch (\Throwable $e) {
            error_log('[LitDesk][ref.escalate] ' . $e->getMessage());
            return ['ok' => false, 'subtab' => 'inbox', 'type' => 'danger', 'message' => 'Gagal merujuk tiket ke antrean Konsultasi Riset. Silakan coba kembali.'];
        }
    }

    /** @return array{ok: bool, subtab: string, type: string, message: string, toast_title?: string} */
    private static function adminSaveChatbotMeta(PDO $db): array
    {
        $flow = Config::get($db, 'chatbot_flow', Standards::getDefaultChatbotFlow());
        $flow['bot_name'] = InputHelper::post('bot_name', 'Asisten Chat LitDesk', 100);
        $flow['bot_subtitle'] = InputHelper::post('bot_subtitle', '{{NAMA_PERPUSTAKAAN}} · Online 24/7', 160);
        $startId = InputHelper::post('start_node_id', 'menu_utama', 50);
        if (isset($flow['nodes'][$startId])) {
            $flow['start_node_id'] = $startId;
        }
        Config::set($db, 'chatbot_flow', $flow);
        return ['ok' => true, 'subtab' => 'chatbot', 'type' => 'success', 'message' => 'Identitas dan menu pembuka Asisten Chat berhasil diperbarui.', 'toast_title' => 'Asisten Chat'];
    }

    /** @return array{ok: bool, subtab: string, type: string, message: string, toast_title?: string} */
    private static function adminSaveChatbotNode(PDO $db): array
    {
        $flow = Config::get($db, 'chatbot_flow', Standards::getDefaultChatbotFlow());
        if (!isset($flow['nodes']) || !is_array($flow['nodes'])) {
            $flow['nodes'] = [];
        }
        $nodeId = trim((string)preg_replace('/[^a-z0-9_]/', '_', strtolower(InputHelper::post('node_id', '', 50))), '_');
        $title = InputHelper::post('node_title', '', 120);
        $message = InputHelper::post('node_message', '', 3000, true, true);
        if ($nodeId === '' || $title === '' || $message === '') {
            return ['ok' => false, 'subtab' => 'chatbot', 'type' => 'danger', 'message' => 'Kode Topik, Judul Topik, dan Pesan Jawaban Asisten Chat wajib diisi.'];
        }

        $linkUrlRaw = InputHelper::post('node_link_url', '', 300);
        $linkUrl = ($linkUrlRaw !== '' && preg_match('/^index\.php(\?[A-Za-z0-9_\-&=%#]+)?$/', $linkUrlRaw))
            ? $linkUrlRaw
            : InputHelper::sanitizeUrl($linkUrlRaw);

        $optLabels = isset($_POST['opt_label']) && is_array($_POST['opt_label']) ? $_POST['opt_label'] : [];
        $optTypes = isset($_POST['opt_type']) && is_array($_POST['opt_type']) ? $_POST['opt_type'] : [];
        $optTargets = isset($_POST['opt_target']) && is_array($_POST['opt_target']) ? $_POST['opt_target'] : [];
        $options = [];
        foreach ($optLabels as $i => $lblRaw) {
            $lbl = InputHelper::cleanString((string)$lblRaw, 140);
            if ($lbl === '') {
                continue;
            }
            $type = (string)($optTypes[$i] ?? 'node');
            if (!in_array($type, ['node', 'open_ticket', 'switch_tab', 'url'], true)) {
                $type = 'node';
            }
            $tgt = InputHelper::cleanString((string)($optTargets[$i] ?? ''), 250);
            if ($type === 'url' && $tgt !== '' && !preg_match('/^index\.php(\?[A-Za-z0-9_\-&=%#]+)?$/', $tgt)) {
                $tgt = InputHelper::sanitizeUrl($tgt);
            }
            $options[] = ['label' => $lbl, 'action_type' => $type, 'target' => $tgt];
        }

        $flow['nodes'][$nodeId] = [
            'id' => $nodeId,
            'title' => $title,
            'message' => $message,
            'link_label' => InputHelper::post('node_link_label', '', 120),
            'link_url' => $linkUrl,
            'options' => $options,
        ];
        if (empty($flow['start_node_id'])) {
            $flow['start_node_id'] = $nodeId;
        }
        Config::set($db, 'chatbot_flow', $flow);
        return ['ok' => true, 'subtab' => 'chatbot', 'type' => 'success', 'message' => "Topik Asisten Chat '{$title}' ({$nodeId}) berhasil disimpan.", 'toast_title' => 'Asisten Chat'];
    }

    /** @return array{ok: bool, subtab: string, type: string, message: string} */
    private static function adminDeleteChatbotNode(PDO $db): array
    {
        $nodeId = InputHelper::post('node_id', '', 50);
        $flow = Config::get($db, 'chatbot_flow', Standards::getDefaultChatbotFlow());
        if ($nodeId === ($flow['start_node_id'] ?? 'menu_utama')) {
            return ['ok' => false, 'subtab' => 'chatbot', 'type' => 'danger', 'message' => 'Menu pembuka (Menu Utama) tidak dapat dihapus.'];
        }
        if (isset($flow['nodes'][$nodeId])) {
            unset($flow['nodes'][$nodeId]);
            Config::set($db, 'chatbot_flow', $flow);
            return ['ok' => true, 'subtab' => 'chatbot', 'type' => 'success', 'message' => "Topik Asisten Chat '{$nodeId}' berhasil dihapus."];
        }
        return ['ok' => false, 'subtab' => 'chatbot', 'type' => 'warning', 'message' => 'Topik yang dipilih tidak ditemukan.'];
    }

    /** @return array{ok: bool, subtab: string, type: string, message: string, toast_title?: string} */
    private static function adminSaveCategory(PDO $db): array
    {
        $kode = trim((string)preg_replace('/[^A-Z0-9\-_]/', '', strtoupper(InputHelper::post('ref_kode', '', 20))));
        $nama = InputHelper::post('ref_nama', '', 160);
        if ($kode === '' || $nama === '') {
            return ['ok' => false, 'subtab' => 'kategori', 'type' => 'danger', 'message' => 'Kode dan Nama Kategori Reference Desk wajib diisi.'];
        }
        $singkat = InputHelper::post('ref_singkat', '', 80);
        $durasi = InputHelper::postInt('ref_durasi', 10, 1, 180);
        $allRef = Standards::getConfiguredReferenceServices($db);
        $allRef[$kode] = [
            'kode' => $kode,
            'nama' => $nama,
            'singkat' => $singkat !== '' ? $singkat : $nama,
            'durasi_menit' => $durasi,
            'rentang_durasi' => $durasi . ' menit',
            'deskripsi' => InputHelper::post('ref_deskripsi', '', 1000, true, true),
            'aktif' => isset($_POST['ref_aktif']),
        ];
        Config::set($db, 'reference_services', $allRef);
        return ['ok' => true, 'subtab' => 'kategori', 'type' => 'success', 'message' => "Kategori Reference Desk '{$nama}' ({$kode}) berhasil disimpan.", 'toast_title' => 'Kategori Referensi'];
    }
}
