<?php
/**
 * LitDesk — Member & Biblio Lookup SLiMS, Verifikasi Kepemilikan Tiket & Identitas Tamu
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class MemberLookup
{
    public const TICKET_LOCKED_MESSAGE = 'Terlalu banyak percobaan. Coba lagi 15 menit lagi, atau masuk ke Area Anggota / hubungi meja layanan.';
    public const TICKET_AUTH_FAILED_MESSAGE = 'Tiket tidak ditemukan atau verifikasi tidak cocok. Periksa Kode Tiket dan Kode Akses (6 karakter) atau alamat email lengkap, atau masuk ke Area Anggota.';

    public static function mapDepartment(?string $instName, ?string $memberTypeName = '', ?array $departments = null): string
    {
        return DepartmentMapper::mapDepartment($instName, $memberTypeName, $departments);
    }

    public static function importDepartmentsFromMemberTypes(PDO $db, bool $replaceDefaults = false): array
    {
        return DepartmentMapper::importFromMemberTypes($db, $replaceDefaults);
    }

    public static function importDepartmentsFromMembers(PDO $db, bool $replaceDefaults = false): array
    {
        return DepartmentMapper::importFromMembers($db, $replaceDefaults);
    }

    public static function mapRole(?string $memberTypeName, ?string $instName = ''): string
    {
        return DepartmentMapper::mapRole($memberTypeName, $instName);
    }

    public static function isMemberLoggedIn(): bool
    {
        if (class_exists('\utility') && method_exists('\utility', 'isMemberLogin')) {
            return (bool)\utility::isMemberLogin();
        }
        return isset($_SESSION['mid']) && $_SESSION['mid'] !== '' && isset($_SESSION['m_name']);
    }

    /**
     * Mengambil profil anggota aktif yang sedang login di Area Anggota SLiMS.
     *
     * @return array<string, mixed>|null
     */
    public static function getLoggedInMember(PDO $db): ?array
    {
        if (!self::isMemberLoggedIn()) {
            return null;
        }
        $mid = trim((string)($_SESSION['mid'] ?? ''));
        if ($mid === '') {
            return null;
        }
        $departments = Config::get($db, 'departments', Standards::getDefaultDepartments());

        try {
            $stmt = $db->prepare(
                "SELECT m.`member_id`, m.`member_name`, m.`inst_name`, m.`member_phone`, m.`member_email`,
                        m.`is_pending`, m.`expire_date`, mt.`member_type_name`
                 FROM `member` m
                 LEFT JOIN `mst_member_type` mt ON mt.`member_type_id` = m.`member_type_id`
                 WHERE m.`member_id` = :mid LIMIT 1"
            );
            $stmt->execute(['mid' => $mid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || (int)($row['is_pending'] ?? 0) === 1) {
                return null;
            }
            $expireDate = trim((string)($row['expire_date'] ?? ''));
            $isExpired = self::isExpireDatePassed($expireDate);
            $kontak = trim((string)($row['member_phone'] ?? '')) ?: trim((string)($row['member_email'] ?? ''));

            return [
                'member_id' => (string)$row['member_id'],
                'member_name' => (string)$row['member_name'],
                'inst_name' => (string)($row['inst_name'] ?? ''),
                'member_phone' => (string)($row['member_phone'] ?? ''),
                'member_email' => (string)($row['member_email'] ?? ''),
                'kontak' => $kontak,
                'member_type_name' => (string)($row['member_type_name'] ?? ''),
                'peran' => self::mapRole($row['member_type_name'] ?? '', $row['inst_name'] ?? ''),
                'kode_prodi' => self::mapDepartment($row['inst_name'] ?? '', $row['member_type_name'] ?? '', $departments),
                'is_pending' => false,
                'is_expired' => $isExpired,
                'expire_date' => $expireDate,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Memeriksa profil anggota SLiMS berdasarkan member_id.
     *
     * @return array<string, mixed>|null
     */
    public static function verifyMemberById(PDO $db, string $memberId): ?array
    {
        $mid = trim($memberId);
        if ($mid === '') {
            return null;
        }
        $departments = Config::get($db, 'departments', Standards::getDefaultDepartments());

        try {
            $stmt = $db->prepare(
                "SELECT m.`member_id`, m.`member_name`, m.`inst_name`, m.`member_phone`, m.`member_email`,
                        m.`is_pending`, m.`expire_date`, mt.`member_type_name`
                 FROM `member` m
                 LEFT JOIN `mst_member_type` mt ON mt.`member_type_id` = m.`member_type_id`
                 WHERE m.`member_id` = :mid LIMIT 1"
            );
            $stmt->execute(['mid' => $mid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return null;
            }
            $expireDate = trim((string)($row['expire_date'] ?? ''));
            $email = trim((string)($row['member_email'] ?? ''));
            $phone = trim((string)($row['member_phone'] ?? ''));
            $kodeProdi = self::mapDepartment($row['inst_name'] ?? '', $row['member_type_name'] ?? '', $departments);

            return [
                'member_id' => (string)$row['member_id'],
                'member_name' => (string)$row['member_name'],
                'inst_name' => (string)($row['inst_name'] ?? ''),
                'member_email' => $email,
                'member_email_masked' => $email !== '' ? InputHelper::maskContact($email) : '',
                'member_phone' => $phone,
                'kontak' => $email !== '' ? $email : $phone,
                'peran' => self::mapRole($row['member_type_name'] ?? '', $row['inst_name'] ?? ''),
                'kode_prodi' => $kodeProdi,
                'nama_prodi' => $departments[$kodeProdi]['nama'] ?? $kodeProdi,
                'is_pending' => (int)($row['is_pending'] ?? 0) === 1,
                'is_expired' => self::isExpireDatePassed($expireDate),
                'expire_date' => $expireDate,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Pencarian live autocomplete anggota untuk pustakawan di Admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function adminSearchMembers(PDO $db, string $query, int $limit = 10): array
    {
        $q = trim($query);
        if ($q === '') {
            return [];
        }
        $departments = Config::get($db, 'departments', Standards::getDefaultDepartments());
        $limit = max(1, min(25, $limit));

        try {
            $stmt = $db->prepare(
                "SELECT m.`member_id`, m.`member_name`, m.`inst_name`, m.`member_phone`, m.`member_email`, mt.`member_type_name`
                 FROM `member` m
                 LEFT JOIN `mst_member_type` mt ON mt.`member_type_id` = m.`member_type_id`
                 WHERE m.`member_id` LIKE :q1 OR m.`member_name` LIKE :q2
                 ORDER BY CASE WHEN m.`member_id` = :exact THEN 0 ELSE 1 END, m.`member_name` ASC
                 LIMIT {$limit}"
            );
            $like = '%' . $q . '%';
            $stmt->execute(['q1' => $like, 'q2' => $like, 'exact' => $q]);
            $results = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $kontak = trim((string)($row['member_phone'] ?? '')) ?: trim((string)($row['member_email'] ?? ''));
                $results[] = [
                    'member_id' => (string)$row['member_id'],
                    'member_name' => (string)$row['member_name'],
                    'inst_name' => (string)($row['inst_name'] ?? ''),
                    'member_phone' => (string)($row['member_phone'] ?? ''),
                    'member_email' => (string)($row['member_email'] ?? ''),
                    'kontak' => $kontak,
                    'member_type_name' => (string)($row['member_type_name'] ?? ''),
                    'peran' => self::mapRole($row['member_type_name'] ?? '', $row['inst_name'] ?? ''),
                    'kode_prodi' => self::mapDepartment($row['inst_name'] ?? '', $row['member_type_name'] ?? '', $departments),
                ];
            }
            return $results;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Pencarian live katalog biblio SLiMS untuk rekomendasi buku pustakawan.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function searchBiblio(PDO $db, string $query, int $limit = 10): array
    {
        $q = trim($query);
        if ($q === '') {
            return [];
        }
        $limit = max(1, min(20, $limit));
        try {
            $stmt = $db->prepare(
                "SELECT `biblio_id`, `title`, `publish_year`, `call_number`, `isbn_issn`
                 FROM `biblio`
                 WHERE `title` LIKE :q1 OR `call_number` LIKE :q2 OR `isbn_issn` LIKE :q3 OR CAST(`biblio_id` AS CHAR) = :exact
                 ORDER BY `biblio_id` DESC LIMIT {$limit}"
            );
            $like = '%' . $q . '%';
            $stmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like, 'exact' => $q]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function getBiblioById(PDO $db, int $biblioId): ?array
    {
        if ($biblioId <= 0) {
            return null;
        }
        try {
            $stmt = $db->prepare('SELECT `biblio_id`, `title`, `publish_year`, `call_number`, `isbn_issn` FROM `biblio` WHERE `biblio_id` = :id LIMIT 1');
            $stmt->execute(['id' => $biblioId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function generateGuestMemberId(): string
    {
        return 'UMUM-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    }

    /**
     * Menyusun identitas pengunjung umum (mode tamu require_member_* = false, UB-13).
     *
     * @return array<string, mixed>
     */
    public static function buildGuestIdentity(
        string $name,
        string $role,
        string $deptCode,
        string $contact,
        bool $requireContact = true
    ): array {
        $cleanName = trim($name);
        $cleanContact = trim($contact);
        if ($cleanName === '') {
            return ['ok' => false, 'code' => 422, 'error' => 'Nama lengkap Anda wajib diisi.'];
        }
        if ($requireContact && $cleanContact === '') {
            return ['ok' => false, 'code' => 422, 'error' => 'Alamat email atau nomor WhatsApp/HP wajib diisi.'];
        }
        return [
            'ok' => true,
            'is_member' => false,
            'member' => [
                'member_id' => self::generateGuestMemberId(),
                'member_name' => $cleanName,
                'peran' => $role,
                'kode_prodi' => $deptCode,
                'member_email' => MailHelper::isValidEmail($cleanContact) ? $cleanContact : '',
                'kontak' => $cleanContact,
                'is_pending' => false,
                'is_expired' => false,
            ],
        ];
    }

    /**
     * Menyelesaikan identitas pemustaka dari sesi login Area Anggota atau mode tamu (D-012 / UB-13).
     *
     * @param array<string, mixed>|null $loggedMember
     * @param array<int, string> $validRoles
     * @param array<int, string> $validDeptCodes
     * @return array<string, mixed>
     */
    public static function resolvePublicIdentity(
        PDO $db,
        ?array $loggedMember,
        bool $requireMember,
        array $validRoles,
        array $validDeptCodes,
        string $nameField = 'nama_pemustaka',
        bool $requireKontak = true
    ): array {
        if ($loggedMember) {
            $checked = self::verifyMemberById($db, (string)$loggedMember['member_id']);
            if (!$checked || !empty($checked['is_pending'])) {
                return ['ok' => false, 'code' => 403, 'error' => 'Akun keanggotaan Anda tidak aktif atau berstatus pending. Silakan hubungi meja sirkulasi perpustakaan.'];
            }
            if (!empty($checked['is_expired'])) {
                return ['ok' => false, 'code' => 403, 'error' => "Masa aktif keanggotaan Anda ({$checked['member_id']}) telah berakhir ({$checked['expire_date']}). Silakan lakukan perpanjangan di meja sirkulasi perpustakaan."];
            }
            return ['ok' => true, 'is_member' => true, 'member' => $checked];
        }
        if ($requireMember) {
            return [
                'ok' => false,
                'code' => 403,
                'error' => 'Silakan masuk ke Area Anggota terlebih dahulu untuk menggunakan layanan ini. Belum punya kata sandi? Hubungi meja sirkulasi perpustakaan.',
            ];
        }
        $rawRole = InputHelper::post('peran', 'Umum', 20);
        $rawDept = InputHelper::post('kode_prodi', 'EKSTERNAL', 40);
        return self::buildGuestIdentity(
            InputHelper::post($nameField, '', 120),
            in_array($rawRole, $validRoles, true) ? $rawRole : 'Mahasiswa',
            in_array($rawDept, $validDeptCodes, true) ? $rawDept : 'LINTAS_UNIT',
            InputHelper::post('kontak', '', 100),
            $requireKontak
        );
    }

    public static function isTicketOwnedByLoggedMember(?array $ticket, ?array $loggedMember): bool
    {
        if (!$ticket || !$loggedMember) {
            return false;
        }
        $ticketMid = trim((string)($ticket['member_id'] ?? ''));
        $loggedMid = trim((string)($loggedMember['member_id'] ?? ''));
        return $ticketMid !== '' && $loggedMid !== '' && strcasecmp($ticketMid, $loggedMid) === 0;
    }

    public static function verifyTicketOwnership(array $ticket, ?array $loggedMember, string $verifier): bool
    {
        if (self::isTicketOwnedByLoggedMember($ticket, $loggedMember)) {
            return true;
        }
        $v = trim($verifier);
        $accessHash = trim((string)($ticket['access_code_hash'] ?? ''));
        if ($v !== '' && $accessHash !== '') {
            if (InputHelper::verifyTicketAccessCode($v, $accessHash)) {
                return true;
            }
        } else {
            InputHelper::verifyDummyTicketAccessCode($v);
            if ($v === '') {
                return false;
            }
        }
        $kontak = trim((string)($ticket['kontak'] ?? ''));
        return $kontak !== ''
            && filter_var($kontak, FILTER_VALIDATE_EMAIL) !== false
            && filter_var($v, FILTER_VALIDATE_EMAIL) !== false
            && strcasecmp($kontak, $v) === 0;
    }

    /**
     * Otorisasi akses tiket Reference Desk dengan anti-enumerasi (SEC-01/02) & kunci gagal per kode tiket (UB-11).
     *
     * @param array<string, mixed>|null $ticket
     * @param array<string, mixed>|null $loggedMember
     * @return array{ok: bool, status: int, locked: bool, message: string, fail_count: int}
     */
    public static function authorizeTicketAccess(
        ?array $ticket,
        ?array $loggedMember,
        string $kodeTiket,
        string $verifier,
        int $maxTicketFails = 15,
        int $windowSeconds = 900,
        ?int $now = null
    ): array {
        if (self::isTicketOwnedByLoggedMember($ticket, $loggedMember)) {
            return ['ok' => true, 'status' => 200, 'locked' => false, 'message' => '', 'fail_count' => 0];
        }
        $ticketKey = 'ticket_fail_' . strtoupper(trim($kodeTiket));
        if (InputHelper::isRateLimitedKey($ticketKey, $maxTicketFails, $windowSeconds, $now)) {
            return ['ok' => false, 'status' => 429, 'locked' => true, 'message' => self::TICKET_LOCKED_MESSAGE, 'fail_count' => $maxTicketFails];
        }
        if ($ticket === null) {
            InputHelper::verifyDummyTicketAccessCode($verifier);
            $cnt = InputHelper::recordRateLimitKey($ticketKey, $windowSeconds, $now);
            return ['ok' => false, 'status' => 403, 'locked' => ($cnt >= $maxTicketFails), 'message' => self::TICKET_AUTH_FAILED_MESSAGE, 'fail_count' => $cnt];
        }
        if (!self::verifyTicketOwnership($ticket, $loggedMember, $verifier)) {
            $cnt = InputHelper::recordRateLimitKey($ticketKey, $windowSeconds, $now);
            return ['ok' => false, 'status' => 403, 'locked' => ($cnt >= $maxTicketFails), 'message' => self::TICKET_AUTH_FAILED_MESSAGE, 'fail_count' => $cnt];
        }
        return ['ok' => true, 'status' => 200, 'locked' => false, 'message' => '', 'fail_count' => 0];
    }

    private static function isExpireDatePassed(string $expireDate): bool
    {
        if ($expireDate === '' || $expireDate === '0000-00-00') {
            return false;
        }
        $ts = strtotime($expireDate);
        return $ts !== false && $ts < strtotime(date('Y-m-d'));
    }
}
