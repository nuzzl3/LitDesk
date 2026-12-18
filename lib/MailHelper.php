<?php
/**
 * LitDesk — Helper Pengiriman Email Notifikasi Tiket Referensi (Template Dinamis Sesuai Tema)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

class MailHelper
{
    public static function isSmtpConfigured(): bool
    {
        if (!function_exists('config')) {
            return false;
        }
        $mail = config('mail');
        if (!is_array($mail)) {
            return false;
        }
        $server = trim((string)($mail['server'] ?? ''));
        $from = trim((string)($mail['from'] ?? ''));
        return $server !== '' && $from !== '' && stripos($server, 'example.com') === false;
    }

    public static function isValidEmail(?string $email): bool
    {
        $e = trim((string)$email);
        return $e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * @return array{sent: bool, status: string}
     */
    public static function send(string $toEmail, string $toName, string $subject, string $htmlBody, string $plainBody): array
    {
        if (!self::isValidEmail($toEmail)) {
            return ['sent' => false, 'status' => 'Alamat email anggota belum tercatat atau tidak valid.'];
        }
        if (!self::isSmtpConfigured()) {
            return ['sent' => false, 'status' => 'SMTP SLiMS (config/mail.php) belum dikonfigurasi — notifikasi tetap tersedia di Cek Status Tiket.'];
        }
        if (!class_exists('\SLiMS\Mail')) {
            return ['sent' => false, 'status' => 'Layanan pengiriman email SLiMS tidak tersedia.'];
        }

        try {
            \SLiMS\Mail::$mode = 'new';
            $mailer = \SLiMS\Mail::to($toEmail, $toName !== '' ? $toName : 'Anggota Perpustakaan');
            $mailer->SMTPDebug = 0;
            $mailer->Timeout = 8;
            $mailer->subject($subject);
            $mailer->isHTML(true);
            $mailer->Body = $htmlBody;
            $mailer->AltBody = $plainBody;
            $mailer->send();
            return ['sent' => true, 'status' => 'Email notifikasi terkirim ke ' . InputHelper::maskContact($toEmail) . '.'];
        } catch (\Throwable $e) {
            error_log('[LitDesk][mail.send] ' . $e->getMessage());
            return ['sent' => false, 'status' => 'Pengiriman email belum berhasil (periksa pengaturan SMTP perpustakaan) — tiket tetap tersimpan.'];
        }
    }

    /**
     * Merender konten HTML & teks polos email konfirmasi tiket baru (UX-04 / S2-15).
     *
     * @param array<string, mixed> $settings
     * @return array{subject: string, html: string, plain: string}
     */
    public static function buildTicketCreatedEmailContent(
        string $memberName,
        string $ticketCode,
        string $question,
        string $trackUrl,
        array $settings = [],
        string $accessCode = ''
    ): array {
        $inst = (string)($settings['library_name_resolved'] ?? 'Perpustakaan Kampus');
        $addr = (string)($settings['library_address'] ?? '');
        $accent = (string)($settings['accent_color'] ?? '#0f766e');
        $accentSoft = (string)($settings['accent_color_soft'] ?? InputHelper::hexToSoftBg($accent));
        $accentBorder = (string)($settings['accent_color_border'] ?? InputHelper::hexToSoftBorder($accent));
        $subject = "[{$ticketCode}] Konfirmasi Tiket Reference Desk - {$inst}";

        ob_start();
        require dirname(__DIR__) . '/views/email/ticket-created.php';
        $html = (string)ob_get_clean();

        $accessPlain = $accessCode !== ''
            ? "Kode Akses Tiket: {$accessCode}\nPENTING: Simpan Kode Akses ini dengan baik. Kode Akses hanya dikirim satu kali dan diperlukan bersama Kode Tiket untuk mengecek status atau membalas tiket tanpa masuk Area Anggota (atau gunakan alamat email lengkap Anda).\n"
            : '';

        $plain = "Halo {$memberName},\n\n"
            . "Pertanyaan Anda telah diterima oleh {$inst}.\n"
            . "Kode Tiket: {$ticketCode}\n"
            . $accessPlain . "\n"
            . "Pertanyaan:\n{$question}\n\n"
            . "Cek status & balasan tiket di:\n{$trackUrl}\n\n"
            . "Salam,\n{$inst}";

        return ['subject' => $subject, 'html' => $html, 'plain' => $plain];
    }

    /**
     * @param array<string, mixed> $settings
     * @return array{sent: bool, status: string}
     */
    public static function sendTicketCreatedEmail(
        string $toEmail,
        string $memberName,
        string $ticketCode,
        string $question,
        string $trackUrl,
        array $settings = [],
        string $accessCode = ''
    ): array {
        $content = self::buildTicketCreatedEmailContent($memberName, $ticketCode, $question, $trackUrl, $settings, $accessCode);
        return self::send($toEmail, $memberName, $content['subject'], $content['html'], $content['plain']);
    }

    /**
     * Merender konten HTML & teks polos email balasan pustakawan (UX-04 / S2-15).
     *
     * @param array<string, mixed>|null $biblio
     * @param array<string, mixed> $settings
     * @return array{subject: string, html: string, plain: string}
     */
    public static function buildTicketReplyEmailContent(
        string $memberName,
        string $ticketCode,
        string $question,
        string $reply,
        string $librarianName,
        string $trackUrl,
        ?array $biblio = null,
        array $settings = []
    ): array {
        $inst = (string)($settings['library_name_resolved'] ?? 'Perpustakaan Kampus');
        $addr = (string)($settings['library_address'] ?? '');
        $accent = (string)($settings['accent_color'] ?? '#0f766e');
        $accentSoft = (string)($settings['accent_color_soft'] ?? InputHelper::hexToSoftBg($accent));
        $librarianName = $librarianName !== '' ? $librarianName : 'Pustakawan Referensi';
        $subject = "[{$ticketCode}] Balasan Pustakawan - {$inst}";

        ob_start();
        require dirname(__DIR__) . '/views/email/ticket-reply.php';
        $html = (string)ob_get_clean();

        $biblioPlain = ($biblio && !empty($biblio['title']))
            ? "\nRekomendasi Koleksi: {$biblio['title']}" . (!empty($biblio['call_number']) ? " (No. Panggil: {$biblio['call_number']})" : '') . "\n"
            : '';

        $plain = "Halo {$memberName},\n\n"
            . "Pustakawan ({$librarianName}) telah membalas tiket {$ticketCode}:\n\n"
            . "Pertanyaan Anda:\n{$question}\n\n"
            . "Jawaban Pustakawan:\n{$reply}\n"
            . $biblioPlain . "\n"
            . "Lihat selengkapnya di:\n{$trackUrl}\n\n"
            . "Salam,\n{$inst}";

        return ['subject' => $subject, 'html' => $html, 'plain' => $plain];
    }

    /**
     * @param array<string, mixed>|null $biblio
     * @param array<string, mixed> $settings
     * @return array{sent: bool, status: string}
     */
    public static function sendTicketReplyEmail(
        string $toEmail,
        string $memberName,
        string $ticketCode,
        string $question,
        string $reply,
        string $librarianName,
        string $trackUrl,
        ?array $biblio = null,
        array $settings = []
    ): array {
        $content = self::buildTicketReplyEmailContent($memberName, $ticketCode, $question, $reply, $librarianName, $trackUrl, $biblio, $settings);
        return self::send($toEmail, $memberName, $content['subject'], $content['html'], $content['plain']);
    }

    /**
     * Merender konten HTML & teks polos email notifikasi jadwal sesi Konsultasi Riset (S5-02 / UX-04).
     *
     * @param array<string, mixed> $session
     * @param array<string, mixed> $participant
     * @param array<string, mixed> $settings
     * @return array{subject: string, html: string, plain: string}
     */
    public static function buildRisetScheduledEmailContent(
        array $session,
        array $participant,
        string $portalUrl,
        array $settings = []
    ): array {
        $inst = (string)($settings['library_name_resolved'] ?? 'Perpustakaan Kampus');
        $addr = (string)($settings['library_address'] ?? '');
        $accent = (string)($settings['accent_color'] ?? '#0f766e');
        $accentSoft = (string)($settings['accent_color_soft'] ?? InputHelper::hexToSoftBg($accent));
        $accentBorder = (string)($settings['accent_color_border'] ?? InputHelper::hexToSoftBorder($accent));

        $idSesi = (string)($session['id_sesi'] ?? '');
        $programCode = (string)($session['jenis_konsultasi'] ?? '');
        $programName = trim((string)($session['nama_program'] ?? '')) ?: $programCode;
        $tanggalSesi = (string)($session['tanggal_sesi'] ?? '');
        $jamSesi = (string)($session['jam_sesi'] ?? '');
        $metode = (string)($session['metode'] ?? 'Luring');
        $lokasi = trim((string)($session['lokasi_atau_link'] ?? ''));
        $lokasiUrl = InputHelper::sanitizeUrl($lokasi);
        $pustakawan = trim((string)($session['nama_pustakawan'] ?? '')) ?: 'Pustakawan Referensi';

        $memberName = trim((string)($participant['nama_pemustaka'] ?? '')) ?: 'Pemustaka';
        $topikRiset = trim((string)($participant['topik_riset'] ?? ''));
        $subject = "[{$idSesi}] Jadwal Konsultasi Riset ({$programCode}) - {$inst}";

        ob_start();
        require dirname(__DIR__) . '/views/email/riset-scheduled.php';
        $html = (string)ob_get_clean();

        $lokasiPlain = $lokasiUrl !== '' ? $lokasiUrl : ($lokasi !== '' ? $lokasi : 'Ruang Konsultasi Riset Perpustakaan');
        $topikPlain = $topikRiset !== '' ? "\nTopik Riset Anda:\n{$topikRiset}\n" : '';
        $plain = "Halo {$memberName},\n\n"
            . "Jadwal sesi Konsultasi Riset Anda di {$inst} telah ditetapkan:\n"
            . "Kode Sesi  : {$idSesi}\n"
            . "Program    : {$programCode} - {$programName}\n"
            . "Tanggal    : {$tanggalSesi}\n"
            . "Jam        : {$jamSesi}\n"
            . "Metode     : {$metode}\n"
            . "Lokasi     : {$lokasiPlain}\n"
            . "Pendamping : {$pustakawan}\n"
            . $topikPlain . "\n"
            . "Pantau status jadwal di:\n{$portalUrl}\n\n"
            . "Salam,\n{$inst}";

        return ['subject' => $subject, 'html' => $html, 'plain' => $plain];
    }

    /**
     * Mengirim email notifikasi jadwal sesi Konsultasi Riset ke satu peserta (S5-02).
     *
     * @param array<string, mixed> $session
     * @param array<string, mixed> $participant
     * @param array<string, mixed> $settings
     * @return array{sent: bool, status: string}
     */
    public static function sendRisetScheduledEmail(
        string $toEmail,
        array $session,
        array $participant,
        string $portalUrl,
        array $settings = []
    ): array {
        $content = self::buildRisetScheduledEmailContent($session, $participant, $portalUrl, $settings);
        $toName = trim((string)($participant['nama_pemustaka'] ?? ''));
        return self::send($toEmail, $toName, $content['subject'], $content['html'], $content['plain']);
    }

    /**
     * Merender konten HTML & teks polos email pengingat H-1 kegiatan Literasi Informasi (S5-04).
     *
     * @param array<string, mixed> $item
     * @param array<string, mixed> $settings
     * @return array{subject: string, html: string, plain: string}
     */
    public static function buildLiterasiH1ReminderEmailContent(
        array $item,
        string $portalUrl,
        array $settings = []
    ): array {
        $inst = (string)($settings['library_name_resolved'] ?? 'Perpustakaan Kampus');
        $addr = (string)($settings['library_address'] ?? '');
        $accent = (string)($settings['accent_color'] ?? '#0f766e');
        $accentSoft = (string)($settings['accent_color_soft'] ?? InputHelper::hexToSoftBg($accent));
        $accentBorder = (string)($settings['accent_color_border'] ?? InputHelper::hexToSoftBorder($accent));

        $memberName = trim((string)($item['nama_peserta'] ?? '')) ?: 'Peserta';
        $idPendaftaran = (string)($item['id_pendaftaran'] ?? '');
        $judulKegiatan = trim((string)($item['judul_kegiatan'] ?? 'Kegiatan Literasi Informasi'));
        $tanggal = (string)($item['tanggal_pelaksanaan'] ?? '');
        $jm = trim((string)($item['jam_mulai'] ?? ''));
        $js = trim((string)($item['jam_selesai'] ?? ''));
        $jam = ($jm !== '' && $js !== '')
            ? (substr($jm, 0, 5) . ' - ' . substr($js, 0, 5) . ' WIB')
            : (trim((string)($item['jam_pelaksanaan'] ?? '')) ?: '-');
        $metode = (string)($item['metode'] ?? 'Luring');
        $lokasi = trim((string)($item['lokasi_atau_link'] ?? ''));
        $lokasiUrl = InputHelper::sanitizeUrl($lokasi);
        $subject = "[Pengingat H-1] {$judulKegiatan} - {$inst}";

        ob_start();
        require dirname(__DIR__) . '/views/email/literasi-reminder-h1.php';
        $html = (string)ob_get_clean();

        $lokasiPlain = $lokasiUrl !== '' ? $lokasiUrl : ($lokasi !== '' ? $lokasi : 'Ruang Kegiatan Perpustakaan');
        $plain = "Halo {$memberName},\n\n"
            . "Pengingat H-1 kegiatan Literasi Informasi {$inst} besok:\n"
            . "Kegiatan         : {$judulKegiatan}\n"
            . "Kode Pendaftaran : {$idPendaftaran}\n"
            . "Tanggal & Jam    : {$tanggal} ({$jam})\n"
            . "Metode           : {$metode}\n"
            . "Lokasi / Tautan  : {$lokasiPlain}\n\n"
            . "Presensi digital dibuka saat kegiatan berlangsung melalui:\n{$portalUrl}\n\n"
            . "Salam,\n{$inst}";

        return ['subject' => $subject, 'html' => $html, 'plain' => $plain];
    }

    /**
     * Mengirim email pengingat H-1 kegiatan Literasi Informasi ke satu peserta (S5-04).
     *
     * @param array<string, mixed> $item
     * @param array<string, mixed> $settings
     * @return array{sent: bool, status: string}
     */
    public static function sendLiterasiH1ReminderEmail(
        string $toEmail,
        array $item,
        string $portalUrl,
        array $settings = []
    ): array {
        $content = self::buildLiterasiH1ReminderEmailContent($item, $portalUrl, $settings);
        $toName = trim((string)($item['nama_peserta'] ?? ''));
        return self::send($toEmail, $toName, $content['subject'], $content['html'], $content['plain']);
    }
}
