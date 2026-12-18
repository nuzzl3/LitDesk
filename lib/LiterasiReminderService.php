<?php
/**
 * LitDesk — Service Pengiriman Pengingat H-1 Kegiatan Literasi Informasi (S5-04 / D-010 #5)
 * Idempoten (reminder_h1_sent_at hanya ditandai saat pengiriman sukses), email live dari member.
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class LiterasiReminderService
{
    /**
     * Mengirim (atau menyimulasikan dengan dryRun) pengingat H-1 untuk pendaftar kegiatan esok hari.
     *
     * @param array<string, mixed> $settings
     * @param callable|null $sender Injeksi pengirim khusus pengujian: fn(string $email, array $item, string $portalUrl, array $settings): array{sent: bool, status: string}
     * @return array{target_date: string, total: int, eligible: int, sent: int, no_email: int, failed: int, dry_run: bool, smtp_ready: bool, summary: string}
     */
    public static function dispatchH1Reminders(
        PDO $db,
        array $settings,
        ?string $targetDate = null,
        bool $dryRun = false,
        ?string $onlyEventId = null,
        ?callable $sender = null
    ): array {
        $rawDate = trim((string)($targetDate ?? ''));
        $tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) ? $rawDate : date('Y-m-d', strtotime('+1 day'));

        $rows = LiterasiRegistrationRepository::listPendingH1Reminders($db, $tgl);
        $filterKeg = trim((string)($onlyEventId ?? ''));
        if ($filterKeg !== '') {
            $rows = array_values(array_filter($rows, static fn(array $r): bool => (string)($r['id_kegiatan'] ?? '') === $filterKeg));
        }

        $total = count($rows);
        $smtpReady = $sender !== null ? true : MailHelper::isSmtpConfigured();

        if ($total === 0) {
            return [
                'target_date' => $tgl, 'total' => 0, 'eligible' => 0, 'sent' => 0, 'no_email' => 0, 'failed' => 0,
                'dry_run' => $dryRun, 'smtp_ready' => $smtpReady,
                'summary' => "Tidak ada pendaftar pengingat H-1 yang menunggu untuk kegiatan tanggal {$tgl}.",
            ];
        }

        if ($dryRun) {
            $eligible = 0;
            $noEmail = 0;
            foreach ($rows as $r) {
                if (MailHelper::isValidEmail((string)($r['member_email'] ?? ''))) {
                    $eligible++;
                } else {
                    $noEmail++;
                }
            }
            $summary = "[DRY-RUN] {$eligible}/{$total} pendaftar siap dikirimi pengingat H-1 untuk {$tgl}"
                . ($noEmail > 0 ? " ({$noEmail} tanpa email valid di data anggota SLiMS)." : '.');
            return [
                'target_date' => $tgl, 'total' => $total, 'eligible' => $eligible, 'sent' => 0, 'no_email' => $noEmail, 'failed' => 0,
                'dry_run' => true, 'smtp_ready' => $smtpReady, 'summary' => $summary,
            ];
        }

        if (!$smtpReady) {
            return [
                'target_date' => $tgl, 'total' => $total, 'eligible' => 0, 'sent' => 0, 'no_email' => 0, 'failed' => 0,
                'dry_run' => false, 'smtp_ready' => false,
                'summary' => "SMTP SLiMS (config/mail.php) belum dikonfigurasi — pengingat H-1 ({$total} pendaftar untuk {$tgl}) tidak dikirim.",
            ];
        }

        $portalUrl = Http::buildPublicPortalUrl(['tab' => 'literasi']);
        $eligible = 0;
        $sent = 0;
        $noEmail = 0;
        $failed = 0;

        foreach ($rows as $r) {
            $email = trim((string)($r['member_email'] ?? ''));
            if (!MailHelper::isValidEmail($email)) {
                $noEmail++;
                continue;
            }
            $eligible++;
            $res = $sender !== null
                ? $sender($email, $r, $portalUrl, $settings)
                : MailHelper::sendLiterasiH1ReminderEmail($email, $r, $portalUrl, $settings);

            if (!empty($res['sent'])) {
                LiterasiRegistrationRepository::markH1ReminderSent($db, (int)$r['registration_id']);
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
        $summary = "Pengingat H-1 ({$tgl}): {$sent}/{$total} email terkirim"
            . (!empty($notes) ? ' (' . implode(', ', $notes) . ').' : '.');

        return [
            'target_date' => $tgl, 'total' => $total, 'eligible' => $eligible, 'sent' => $sent,
            'no_email' => $noEmail, 'failed' => $failed, 'dry_run' => false, 'smtp_ready' => true,
            'summary' => $summary,
        ];
    }
}
