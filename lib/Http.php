<?php
/**
 * LitDesk — Helper Respons HTTP, JSON, CSV Aman & Pembuat URL
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

class Http
{
    /**
     * Mencegah CSV Formula Injection pada sel yang diawali =, +, -, @, |, tab, atau CR.
     *
     * @param mixed $value
     */
    public static function csvSafeCell($value): string
    {
        $str = (string)($value ?? '');
        $str = str_replace(["\r\n", "\r", "\n"], ' ', $str);
        $trimmed = ltrim($str, " \t");
        if (
            $str !== ''
            && (preg_match('/^[=+\-@|\t\r]/', $str) || ($trimmed !== '' && preg_match('/^[=+\-@|]/', $trimmed)))
        ) {
            $str = "'" . $str;
        }
        return $str;
    }

    /**
     * Menambah 1 baris peringatan di akhir CSV bila hasil kueri mencapai LIMIT (data mungkin terpotong).
     *
     * @param array<int, array<int, mixed>> $rows
     * @return array<int, array<int, mixed>>
     */
    public static function withLimitNotice(array $rows, int $limit, int $columns): array
    {
        if (count($rows) >= $limit) {
            $notice = 'PERINGATAN: ekspor dibatasi ' . $limit . ' baris terbaru; data yang lebih lama mungkin tidak ikut.';
            $rows[] = array_pad([$notice], $columns, '');
        }
        return $rows;
    }

    /**
     * Mengirim respons JSON bersih tanpa kebocoran output buffer, lalu menghentikan skrip.
     *
     * @param array<string, mixed> $payload
     */
    public static function sendJson(array $payload, int $statusCode = 200): void
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=UTF-8');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Mengirim berkas CSV UTF-8 BOM yang aman dari formula injection, lalu menghentikan skrip.
     *
     * @param array<int, string> $headers
     * @param array<int, array<int, mixed>> $rows
     */
    public static function sendCsv(string $filename, array $headers, array $rows): void
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        $safeFilename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        }

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_map([self::class, 'csvSafeCell'], $headers));
        foreach ($rows as $row) {
            $safeRow = [];
            foreach ($row as $cell) {
                $safeRow[] = self::csvSafeCell($cell);
            }
            fputcsv($out, $safeRow);
        }
        fclose($out);
        exit;
    }

    /**
     * Mengalihkan browser ke URL tujuan yang aman.
     */
    public static function redirect(string $url, int $statusCode = 302): void
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Location: ' . $url);
        }
        exit;
    }

    /**
     * Membangun URL publik portal LitDesk berbasis konfigurasi baseurl SLiMS (anti Host Header Injection).
     *
     * @param array<string, mixed> $query
     */
    public static function buildPublicPortalUrl(array $query = []): string
    {
        $base = '';
        if (isset($GLOBALS['sysconf']['baseurl']) && is_string($GLOBALS['sysconf']['baseurl'])) {
            $cand = trim($GLOBALS['sysconf']['baseurl']);
            if ($cand !== '' && preg_match('#^https?://#i', $cand) && filter_var($cand, FILTER_VALIDATE_URL) !== false) {
                $base = rtrim($cand, '/') . '/';
            }
        }
        if ($base === '') {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $rawHost = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
            $host = preg_match('/^[a-zA-Z0-9\.\-]+(:\d{1,5})?$/', $rawHost) ? $rawHost : 'localhost';
            $swbPath = defined('SWB') ? '/' . trim((string)SWB, '/') : '';
            $base = $scheme . '://' . $host . ($swbPath !== '/' && $swbPath !== '' ? $swbPath : '') . '/';
        }

        $params = array_merge(['p' => 'litdesk'], $query);
        return $base . 'index.php?' . http_build_query($params);
    }

    /**
     * Membangun URL plugin_container admin untuk halaman aktif beserta parameter tambahan.
     *
     * @param array<string, mixed> $extraParams
     */
    public static function adminPluginUrl(array $extraParams = []): string
    {
        $base = [
            'mod' => $_GET['mod'] ?? 'circulation',
            'id'  => $_GET['id'] ?? '',
        ];
        $merged = array_merge($base, $extraParams);
        foreach ($merged as $k => $v) {
            if ($v === null) {
                unset($merged[$k]);
            }
        }
        $self = $_SERVER['PHP_SELF'] ?? 'plugin_container.php';
        return $self . '?' . http_build_query($merged);
    }

    /**
     * Membangun URL plugin_container admin untuk berkas modul admin LitDesk tertentu.
     */
    public static function adminModuleFileUrl(string $filename, ?string $preferredMod = null): string
    {
        $mod = $preferredMod ?? ($_GET['mod'] ?? 'circulation');
        $targetPath = realpath(dirname(__DIR__) . '/admin/' . $filename);
        if ($targetPath === false) {
            return self::adminPluginUrl();
        }
        $hash = md5($targetPath);
        $awb = defined('AWB') ? AWB : '/admin/';
        return $awb . 'plugin_container.php?mod=' . urlencode($mod) . '&id=' . urlencode($hash);
    }
}
