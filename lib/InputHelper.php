<?php
/**
 * LitDesk — Helper Input, CSRF, Rate-Limit, Escaping, Kode Akses, Kontras Warna & Hak Akses
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class InputHelper
{
    private const CSRF_SESSION_KEY = 'litdesk_csrf_token';
    private const RATE_LIMIT_SESSION_KEY = 'litdesk_rate_limits';

    /**
     * Hash bcrypt tetap (cost 10) untuk penyetaraan waktu verifikasi anti-enumerasi (SEC-02).
     */
    public const DUMMY_ACCESS_CODE_HASH = '$2y$10$5m4.xmt0aFLIgpW4epgZ8.vzqvrnretVHCRDYiVsezSwWedYBfghi';

    private static ?string $rateLimitDirOverride = null;
    private static ?\Closure $passwordVerifyHandler = null;

    /**
     * Mengatur direktori penyimpanan berkas rate-limit (null = sys_get_temp_dir()).
     */
    public static function setRateLimitDir(?string $dir): void
    {
        if ($dir === null || trim($dir) === '') {
            self::$rateLimitDirOverride = null;
            return;
        }
        self::$rateLimitDirOverride = rtrim($dir, '/\\');
    }

    private static function resolveRateLimitDir(): string
    {
        $dir = self::$rateLimitDirOverride !== null
            ? self::$rateLimitDirOverride
            : rtrim(sys_get_temp_dir(), '/\\');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    private static function getRateLimitFilePath(string $rawKey): string
    {
        $hash = sha1($rawKey);
        return self::resolveRateLimitDir() . DIRECTORY_SEPARATOR . 'litdesk_rl_' . substr($hash, 0, 16) . '.json';
    }

    /**
     * Menghapus berkas rate-limit kedaluwarsa (> $maxAgeSeconds) dari direktori penyimpanan (SEC-09).
     */
    public static function cleanupExpiredRateLimitFiles(int $maxAgeSeconds = 86400, ?int $now = null): int
    {
        $dir = self::resolveRateLimitDir();
        $pattern = $dir . DIRECTORY_SEPARATOR . 'litdesk_rl_*.json';
        $files = glob($pattern) ?: [];
        $tsNow = $now ?? time();
        $deleted = 0;

        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $mtime = @filemtime($file);
            if ($mtime !== false && ($tsNow - $mtime) >= $maxAgeSeconds) {
                if (@unlink($file)) {
                    $deleted++;
                }
            }
        }
        return $deleted;
    }

    private static function maybeCleanupRateLimitFiles(): void
    {
        try {
            if (random_int(1, 100) === 1) {
                self::cleanupExpiredRateLimitFiles(86400);
            }
        } catch (\Throwable $e) {
            // Abaikan kegagalan pembersihan oportunistik
        }
    }

    /**
     * Memetakan bucket & batas rate-limit per sesi/IP untuk aksi publik OPAC.
     *
     * @param array<string, mixed>|null $loggedMember
     * @return array{bucket: string, max: int, window: int}
     */
    public static function resolvePublicRateLimitSpec(string $action, ?array $loggedMember = null): array
    {
        if (in_array($action, ['track_ticket', 'reply_ticket'], true)) {
            $loggedMid = trim((string)($loggedMember['member_id'] ?? ''));
            if ($loggedMid !== '') {
                return ['bucket' => 'member_ticket_' . strtoupper($loggedMid), 'max' => 30, 'window' => 600];
            }
            return ['bucket' => 'public_ticket_verify', 'max' => 10, 'window' => 600];
        }
        return ['bucket' => 'public_' . $action, 'max' => 20, 'window' => 600];
    }

    /**
     * Memeriksa apakah kunci global (mis. per kode tiket lintas-IP) sedang terkunci tanpa menambah hitungan.
     */
    public static function isRateLimitedKey(string $key, int $maxAttempts = 15, int $windowSeconds = 900, ?int $now = null): bool
    {
        $rlFile = self::getRateLimitFilePath('key|' . $key);
        if (!is_file($rlFile)) {
            return false;
        }
        $tsNow = $now ?? time();
        $fp = @fopen($rlFile, 'r');
        if ($fp === false) {
            return false;
        }
        $count = 0;
        if (@flock($fp, LOCK_SH)) {
            $raw = stream_get_contents($fp);
            $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
            foreach (is_array($decoded) ? $decoded : [] as $ts) {
                if (($tsNow - (int)$ts) < $windowSeconds) {
                    $count++;
                }
            }
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
        return $count >= $maxAttempts;
    }

    /**
     * Mencatat satu percobaan pada kunci global dan mengembalikan jumlah aktif dalam jendela waktu.
     */
    public static function recordRateLimitKey(string $key, int $windowSeconds = 900, ?int $now = null): int
    {
        self::maybeCleanupRateLimitFiles();
        $rlFile = self::getRateLimitFilePath('key|' . $key);
        $tsNow = $now ?? time();
        $fp = @fopen($rlFile, 'c+');
        if ($fp === false) {
            return 0;
        }
        $count = 0;
        if (@flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
            $active = [];
            foreach (is_array($decoded) ? $decoded : [] as $ts) {
                if (($tsNow - (int)$ts) < $windowSeconds) {
                    $active[] = (int)$ts;
                }
            }
            $active[] = $tsNow;
            $count = count($active);

            @rewind($fp);
            @ftruncate($fp, 0);
            @fwrite($fp, (string)json_encode($active));
            @fflush($fp);
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
        return $count;
    }

    public static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
    }

    public static function getCsrfToken(): string
    {
        self::ensureSession();
        if (empty($_SESSION[self::CSRF_SESSION_KEY]) || !is_string($_SESSION[self::CSRF_SESSION_KEY])) {
            $_SESSION[self::CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CSRF_SESSION_KEY];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        self::ensureSession();
        if (empty($token) || empty($_SESSION[self::CSRF_SESSION_KEY])) {
            return false;
        }
        return hash_equals((string)$_SESSION[self::CSRF_SESSION_KEY], (string)$token);
    }

    public static function checkRateLimit(string $bucket, int $maxRequests = 20, int $windowSeconds = 600): bool
    {
        self::ensureSession();
        self::maybeCleanupRateLimitFiles();
        $now = time();

        if (!isset($_SESSION[self::RATE_LIMIT_SESSION_KEY]) || !is_array($_SESSION[self::RATE_LIMIT_SESSION_KEY])) {
            $_SESSION[self::RATE_LIMIT_SESSION_KEY] = [];
        }
        $timestamps = array_values(array_filter(
            $_SESSION[self::RATE_LIMIT_SESSION_KEY][$bucket] ?? [],
            static function ($ts) use ($now, $windowSeconds): bool {
                return ($now - (int)$ts) < $windowSeconds;
            }
        ));
        if (count($timestamps) >= $maxRequests) {
            $_SESSION[self::RATE_LIMIT_SESSION_KEY][$bucket] = $timestamps;
            return false;
        }

        $ipAllowed = true;
        $ipAddr = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $rlFile = self::getRateLimitFilePath($bucket . '|' . $ipAddr);
        $fp = @fopen($rlFile, 'c+');
        if ($fp !== false) {
            if (@flock($fp, LOCK_EX | LOCK_NB)) {
                $raw = stream_get_contents($fp);
                $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
                $ipTs = array_values(array_filter(
                    is_array($decoded) ? $decoded : [],
                    static function ($ts) use ($now, $windowSeconds): bool {
                        return ($now - (int)$ts) < $windowSeconds;
                    }
                ));
                if (count($ipTs) >= $maxRequests) {
                    $ipAllowed = false;
                } else {
                    $ipTs[] = $now;
                }
                @rewind($fp);
                @ftruncate($fp, 0);
                @fwrite($fp, (string)json_encode($ipTs));
                @fflush($fp);
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        }

        if (!$ipAllowed) {
            $_SESSION[self::RATE_LIMIT_SESSION_KEY][$bucket] = $timestamps;
            return false;
        }
        $timestamps[] = $now;
        $_SESSION[self::RATE_LIMIT_SESSION_KEY][$bucket] = $timestamps;
        return true;
    }

    /**
     * Membersihkan input string; opsi $allowAngleBrackets=true mempertahankan simbol '<'/'>'
     * untuk teks panjang akademik seperti "p < 0,05 dan n > 30" (SEC-08) karena seluruh output di-escape.
     */
    public static function cleanString(?string $value, int $maxLength = 0, bool $allowNewlines = false, bool $allowAngleBrackets = false): string
    {
        if ($value === null) {
            return '';
        }
        $str = (string)$value;
        $str = str_replace(['\\r\\n', '\\n', '\\r'], $allowNewlines ? "\n" : ' ', $str);
        $str = str_replace(["\\'", '\\"', '\\\\'], ["'", '"', '\\'], $str);
        $str = str_replace("\0", '', $str);
        if (!$allowAngleBrackets) {
            $str = strip_tags($str);
        }
        $str = $allowNewlines
            ? (string)preg_replace("/\r\n|\r/", "\n", $str)
            : (string)preg_replace('/[\r\n\t]+/', ' ', $str);
        $str = trim($str);

        if ($maxLength > 0) {
            $str = function_exists('mb_substr') ? mb_substr($str, 0, $maxLength, 'UTF-8') : substr($str, 0, $maxLength);
        }
        return $str;
    }

    public static function post(string $key, string $default = '', int $maxLength = 0, bool $allowNewlines = false, bool $allowAngleBrackets = false): string
    {
        if (!isset($_POST[$key]) || is_array($_POST[$key])) {
            return $default;
        }
        return self::cleanString((string)$_POST[$key], $maxLength, $allowNewlines, $allowAngleBrackets);
    }

    public static function get(string $key, string $default = '', int $maxLength = 0): string
    {
        if (!isset($_GET[$key]) || is_array($_GET[$key])) {
            return $default;
        }
        return self::cleanString((string)$_GET[$key], $maxLength, false, false);
    }

    public static function postInt(string $key, int $default = 0, ?int $min = null, ?int $max = null): int
    {
        $val = isset($_POST[$key]) ? (int)$_POST[$key] : $default;
        if ($min !== null && $val < $min) {
            $val = $min;
        }
        if ($max !== null && $val > $max) {
            $val = $max;
        }
        return $val;
    }

    public static function getInt(string $key, int $default = 0, ?int $min = null, ?int $max = null): int
    {
        $val = isset($_GET[$key]) ? (int)$_GET[$key] : $default;
        if ($min !== null && $val < $min) {
            $val = $min;
        }
        if ($max !== null && $val > $max) {
            $val = $max;
        }
        return $val;
    }

    public static function sanitizeUrl(?string $url): string
    {
        $clean = self::cleanString($url, 500, false, false);
        if ($clean === '') {
            return '';
        }
        if (!preg_match('#^https?://#i', $clean)) {
            $clean = 'https://' . ltrim($clean, '/');
        }
        $filtered = filter_var($clean, FILTER_VALIDATE_URL);
        if ($filtered === false) {
            return '';
        }
        $scheme = strtolower((string)parse_url($filtered, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $filtered : '';
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function generateCode(PDO $db, string $table, string $column, string $prefix, bool $yearlyOnly = false): string
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
            throw new \InvalidArgumentException('Nama tabel atau kolom tidak valid.');
        }
        $datePart = $yearlyOnly ? date('Y') : date('Ymd');
        $like = $prefix . '-' . $datePart . '-%';
        $lockClause = $db->inTransaction() ? ' FOR UPDATE' : '';
        $stmt = $db->prepare(
            "SELECT MAX(CAST(SUBSTRING_INDEX(`{$column}`, '-', -1) AS UNSIGNED))
             FROM `{$table}` WHERE `{$column}` LIKE :p{$lockClause}"
        );
        $stmt->execute(['p' => $like]);
        return sprintf('%s-%s-%03d', $prefix, $datePart, (int)$stmt->fetchColumn() + 1);
    }

    public static function generateTicketAccessCode(int $length = 6): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIdx = strlen($alphabet) - 1;
        $len = max(4, min(16, $length));
        $code = '';
        for ($i = 0; $i < $len; $i++) {
            $code .= $alphabet[random_int(0, $maxIdx)];
        }
        return $code;
    }

    public static function normalizeTicketAccessCode(string $code): string
    {
        return strtoupper((string)preg_replace('/[\s\-]+/', '', trim($code)));
    }

    public static function hashTicketAccessCode(string $code): string
    {
        return password_hash(self::normalizeTicketAccessCode($code), PASSWORD_DEFAULT);
    }

    public static function setPasswordVerifyHandler(?callable $handler): void
    {
        self::$passwordVerifyHandler = $handler === null ? null : \Closure::fromCallable($handler);
    }

    private static function runPasswordVerify(string $candidate, string $hash): bool
    {
        if (self::$passwordVerifyHandler !== null) {
            return (bool)(self::$passwordVerifyHandler)($candidate, $hash);
        }
        return password_verify($candidate, $hash);
    }

    public static function verifyTicketAccessCode(string $input, ?string $hash): bool
    {
        $h = trim((string)$hash);
        $normalized = self::normalizeTicketAccessCode($input);
        if ($h === '' || $normalized === '') {
            return false;
        }
        return self::runPasswordVerify($normalized, $h);
    }

    public static function verifyDummyTicketAccessCode(string $input = ''): bool
    {
        $normalized = self::normalizeTicketAccessCode($input);
        self::runPasswordVerify($normalized !== '' ? $normalized : 'DUMMY0', self::DUMMY_ACCESS_CODE_HASH);
        return false;
    }

    /**
     * @return mixed
     */
    public static function executeWithCodeRetry(callable $fn, int $maxAttempts = 4, ?string $uniqueKeyName = null)
    {
        $attempts = max(1, $maxAttempts);
        for ($i = 0; $i < $attempts; $i++) {
            try {
                return $fn($i);
            } catch (\PDOException $e) {
                $isDup = ((string)$e->getCode() === '23000');
                $matchesKey = ($uniqueKeyName === null) || (strpos($e->getMessage(), $uniqueKeyName) !== false);
                if ($isDup && $matchesKey && $i < $attempts - 1) {
                    usleep(20000);
                    continue;
                }
                throw $e;
            }
        }
        return null;
    }

    public static function maskContact(?string $contact): string
    {
        $c = trim((string)$contact);
        if ($c === '') {
            return '-';
        }
        if (strpos($c, '@') !== false) {
            [$user, $domain] = explode('@', $c, 2);
            $vis = substr($user, 0, min(2, strlen($user)));
            return $vis . str_repeat('*', max(3, strlen($user) - strlen($vis))) . '@' . $domain;
        }
        $len = strlen($c);
        return $len <= 5 ? str_repeat('*', $len) : substr($c, 0, 3) . str_repeat('*', $len - 6) . substr($c, -3);
    }

    public static function darkenHex(string $hex, int $percent = 15): string
    {
        $clean = ltrim($hex, '#');
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $clean)) {
            return '#115e59';
        }
        $r = max(0, (int)round(hexdec(substr($clean, 0, 2)) * (100 - $percent) / 100));
        $g = max(0, (int)round(hexdec(substr($clean, 2, 2)) * (100 - $percent) / 100));
        $b = max(0, (int)round(hexdec(substr($clean, 4, 2)) * (100 - $percent) / 100));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    public static function hexToSoftBg(string $hex): string
    {
        return self::mixHexWithWhite($hex, 0.92, '#f0fdfa');
    }

    public static function hexToSoftBorder(string $hex): string
    {
        return self::mixHexWithWhite($hex, 0.65, '#99f6e4');
    }

    private static function mixHexWithWhite(string $hex, float $whiteWeight, string $fallback): string
    {
        $clean = ltrim(trim($hex), '#');
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $clean)) {
            return $fallback;
        }
        $colorWeight = 1.0 - $whiteWeight;
        $r = min(255, (int)round(255 * $whiteWeight + hexdec(substr($clean, 0, 2)) * $colorWeight));
        $g = min(255, (int)round(255 * $whiteWeight + hexdec(substr($clean, 2, 2)) * $colorWeight));
        $b = min(255, (int)round(255 * $whiteWeight + hexdec(substr($clean, 4, 2)) * $colorWeight));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Menghitung luminansi relatif WCAG 2.1 untuk warna hex #rrggbb (UX-05).
     */
    public static function relativeLuminance(string $hex): float
    {
        $clean = ltrim(trim($hex), '#');
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $clean)) {
            return 0.0;
        }
        $channels = [
            hexdec(substr($clean, 0, 2)) / 255.0,
            hexdec(substr($clean, 2, 2)) / 255.0,
            hexdec(substr($clean, 4, 2)) / 255.0,
        ];
        foreach ($channels as $i => $c) {
            $channels[$i] = ($c <= 0.03928) ? ($c / 12.92) : pow(($c + 0.055) / 1.055, 2.4);
        }
        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * Menghitung rasio kontras WCAG 2.1 antara dua warna hex (1.0 hingga 21.0).
     */
    public static function contrastRatio(string $hex1, string $hex2): float
    {
        $l1 = self::relativeLuminance($hex1);
        $l2 = self::relativeLuminance($hex2);
        $lighter = max($l1, $l2);
        $darker = min($l1, $l2);
        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * Memilih warna teks kontras otomatis (#ffffff atau #0f172a) di atas latar aksen (UX-05 / S3-04).
     */
    public static function getContrastTextColor(string $bgHex): string
    {
        $whiteRatio = self::contrastRatio($bgHex, '#ffffff');
        if ($whiteRatio >= 4.5) {
            return '#ffffff';
        }
        $darkRatio = self::contrastRatio($bgHex, '#0f172a');
        return ($darkRatio >= $whiteRatio) ? '#0f172a' : '#ffffff';
    }

    /**
     * Resolusi hak akses admin LitDesk secara ketat (SEC-04 / D-005 / SEC-06).
     *
     * @return array{mod:string,mod_valid:bool,can_read:bool,can_write:bool,can_manage_settings:bool,is_reporting_mode:bool}
     */
    public static function resolveAdminPrivileges(
        string $rawMod,
        bool $circRead,
        bool $circWrite,
        bool $repRead,
        bool $sysRead,
        bool $sysWrite,
        int $uid = 0
    ): array {
        $mod = strtolower(trim($rawMod));
        if (!in_array($mod, ['circulation', 'reporting', 'system'], true)) {
            return ['mod' => '', 'mod_valid' => false, 'can_read' => false, 'can_write' => false, 'can_manage_settings' => false, 'is_reporting_mode' => false];
        }
        if ($mod === 'reporting') {
            return ['mod' => 'reporting', 'mod_valid' => true, 'can_read' => $repRead || $sysRead, 'can_write' => false, 'can_manage_settings' => false, 'is_reporting_mode' => true];
        }
        $hasValidUid = $uid > 0;
        if ($mod === 'system') {
            $canSysRead = $sysRead || ($hasValidUid && $uid === 1);
            $canSysWrite = $hasValidUid && ($sysWrite || $uid === 1);
            return [
                'mod' => 'system',
                'mod_valid' => true,
                'can_read' => $canSysRead,
                'can_write' => $canSysWrite,
                'can_manage_settings' => $canSysWrite,
                'is_reporting_mode' => false,
            ];
        }
        return [
            'mod' => 'circulation',
            'mod_valid' => true,
            'can_read' => $circRead || $sysRead,
            'can_write' => $hasValidUid && ($circWrite || $sysWrite),
            'can_manage_settings' => $hasValidUid && ($sysWrite || ($uid === 1)),
            'is_reporting_mode' => false,
        ];
    }

    // === Pembungkus kompatibilitas mundur (delegasi ke Http, Upload, Config — S2-02) ===

    public static function csvSafeCell($value): string { return Http::csvSafeCell($value); }
    public static function sendJson(array $payload, int $statusCode = 200): void { Http::sendJson($payload, $statusCode); }
    public static function sendCsv(string $filename, array $headers, array $rows): void { Http::sendCsv($filename, $headers, $rows); }
    public static function buildPublicPortalUrl(array $query = []): string { return Http::buildPublicPortalUrl($query); }
    public static function adminPluginUrl(array $extraParams = []): string { return Http::adminPluginUrl($extraParams); }
    public static function adminModuleFileUrl(string $filename, ?string $preferredMod = null): string { return Http::adminModuleFileUrl($filename, $preferredMod); }
    public static function ensureUploadDir(): array { return Upload::ensureUploadDir(); }
    public static function deleteUploadedFile(string $relPath): void { Upload::deleteUploadedFile($relPath); }
    public static function handleEvidenceUpload(string $fieldName, string $prefix = 'bukti'): array { return Upload::handleEvidenceUpload($fieldName, $prefix); }
    public static function handlePdfUpload(string $fieldName, string $prefix = 'bahan_ajar'): array { return Upload::handlePdfUpload($fieldName, $prefix); }
    public static function getConfig(PDO $db, string $key, $default = null) { return Config::get($db, $key, $default); }
    public static function setConfig(PDO $db, string $key, $value): bool { return Config::set($db, $key, $value); }
}
