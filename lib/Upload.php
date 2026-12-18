<?php
/**
 * LitDesk — Helper Unggah Berkas Bukti & Modul PDF Bahan Ajar (Whitelist + MIME + Magic Bytes)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

class Upload
{
    /**
     * Memastikan direktori files/litdesk_uploads/ beserta .htaccess & index.html tersedia.
     *
     * @return array{ok: bool, dir: string, error: string}
     */
    public static function ensureUploadDir(): array
    {
        $baseDir = defined('SB') ? rtrim(SB, '/\\') : dirname(__DIR__, 3);
        $targetDir = $baseDir . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'litdesk_uploads';
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
            return ['ok' => false, 'dir' => '', 'error' => 'Tidak dapat membuat direktori penyimpanan files/litdesk_uploads/.'];
        }

        $indexPath = $targetDir . DIRECTORY_SEPARATOR . 'index.html';
        if (!file_exists($indexPath)) {
            @file_put_contents($indexPath, '');
        }

        $htPath = $targetDir . DIRECTORY_SEPARATOR . '.htaccess';
        $htContent = "Options -Indexes\n"
            . "<IfModule mod_php.c>\n"
            . "  php_flag engine off\n"
            . "</IfModule>\n"
            . "<FilesMatch \"\\.(?!(pdf|jpe?g|png)$)[^.]+$\">\n"
            . "  Require all denied\n"
            . "</FilesMatch>\n";
        $existingHt = file_exists($htPath) ? (string)@file_get_contents($htPath) : '';
        if ($existingHt === '' || strpos($existingHt, '(?!(pdf|jpe?g|png)$)') === false) {
            @file_put_contents($htPath, $htContent);
        }

        return ['ok' => true, 'dir' => $targetDir, 'error' => ''];
    }

    /**
     * Memeriksa magic bytes berkas PDF, JPG, atau PNG.
     */
    public static function hasValidMagicBytes(string $tmpPath, string $ext): bool
    {
        if (!is_readable($tmpPath)) {
            return false;
        }
        if ($ext === 'pdf') {
            $head = @file_get_contents($tmpPath, false, null, 0, 5);
            return $head === '%PDF-';
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            $info = @getimagesize($tmpPath);
            if (!is_array($info) || !isset($info[2])) {
                return false;
            }
            if ($ext === 'png') {
                return (int)$info[2] === IMAGETYPE_PNG;
            }
            return (int)$info[2] === IMAGETYPE_JPEG;
        }
        return false;
    }

    /**
     * Menghapus berkas unggahan di dalam files/litdesk_uploads/ secara aman (anti path traversal).
     */
    public static function deleteUploadedFile(string $relPath): void
    {
        $rel = str_replace('\\', '/', trim($relPath));
        if (
            $rel === ''
            || strpos($rel, 'files/litdesk_uploads/') !== 0
            || strpos($rel, '..') !== false
            || strpos($rel, "\0") !== false
        ) {
            return;
        }
        $baseDir = defined('SB') ? rtrim(SB, '/\\') : dirname(__DIR__, 3);
        $uploadDir = realpath($baseDir . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'litdesk_uploads');
        $fullPath = realpath($baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel));
        if ($uploadDir === false || $fullPath === false || !is_file($fullPath)) {
            return;
        }
        if (strpos($fullPath, $uploadDir . DIRECTORY_SEPARATOR) === 0) {
            @unlink($fullPath);
        }
    }

    /**
     * Memvalidasi dan memindahkan unggahan bukti (PDF/JPG/PNG, maks 5 MB).
     *
     * @return array{ok: bool, path: string, error: string}
     */
    public static function handleEvidenceUpload(string $fieldName, string $prefix = 'bukti'): array
    {
        if (!isset($_FILES[$fieldName]) || !is_array($_FILES[$fieldName]) || (int)$_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => '', 'error' => ''];
        }

        $file = $_FILES[$fieldName];
        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'path' => '', 'error' => 'Gagal mengunggah berkas bukti (kode galat: ' . (int)$file['error'] . '). Silakan coba kembali.'];
        }

        $maxBytes = 5 * 1024 * 1024;
        if ((int)$file['size'] > $maxBytes || (int)$file['size'] <= 0) {
            return ['ok' => false, 'path' => '', 'error' => 'Ukuran berkas bukti harus antara 1 byte hingga maksimal 5 MB.'];
        }

        $allowedExtMime = [
            'pdf' => ['application/pdf', 'application/x-pdf'],
            'jpg' => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png' => ['image/png'],
        ];

        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!isset($allowedExtMime[$ext])) {
            return ['ok' => false, 'path' => '', 'error' => 'Format berkas bukti harus PDF, JPG, atau PNG.'];
        }

        $detectedMime = self::detectMime((string)$file['tmp_name']);
        if ($detectedMime !== '' && !in_array($detectedMime, $allowedExtMime[$ext], true)) {
            return ['ok' => false, 'path' => '', 'error' => 'Tipe MIME berkas (' . $detectedMime . ') tidak sesuai dengan ekstensi .' . $ext . '.'];
        }
        if (!self::hasValidMagicBytes((string)$file['tmp_name'], $ext)) {
            return ['ok' => false, 'path' => '', 'error' => 'Isi berkas tidak sesuai dengan format .' . $ext . ' yang valid.'];
        }

        return self::moveValidatedFile((string)$file['tmp_name'], $prefix, $ext, 'Gagal memindahkan berkas bukti ke direktori tujuan.');
    }

    /**
     * Memvalidasi dan memindahkan unggahan bahan ajar PDF (maks 10 MB).
     *
     * @return array{ok: bool, path: string, error: string}
     */
    public static function handlePdfUpload(string $fieldName, string $prefix = 'bahan_ajar'): array
    {
        if (!isset($_FILES[$fieldName]) || !is_array($_FILES[$fieldName]) || (int)$_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => '', 'error' => ''];
        }

        $file = $_FILES[$fieldName];
        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'path' => '', 'error' => 'Gagal mengunggah PDF bahan ajar (kode galat: ' . (int)$file['error'] . '). Silakan coba kembali.'];
        }

        $maxBytes = 10 * 1024 * 1024;
        if ((int)$file['size'] > $maxBytes || (int)$file['size'] <= 0) {
            return ['ok' => false, 'path' => '', 'error' => 'Ukuran berkas PDF bahan ajar maksimal 10 MB.'];
        }

        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            return ['ok' => false, 'path' => '', 'error' => 'Bahan ajar harus berformat PDF (.pdf).'];
        }

        $detectedMime = self::detectMime((string)$file['tmp_name']);
        if ($detectedMime !== '' && !in_array($detectedMime, ['application/pdf', 'application/x-pdf'], true)) {
            return ['ok' => false, 'path' => '', 'error' => 'Berkas yang diunggah bukan PDF yang valid (MIME: ' . $detectedMime . ').'];
        }
        if (!self::hasValidMagicBytes((string)$file['tmp_name'], 'pdf')) {
            return ['ok' => false, 'path' => '', 'error' => 'Isi berkas yang diunggah bukan dokumen PDF yang valid.'];
        }

        return self::moveValidatedFile((string)$file['tmp_name'], $prefix, 'pdf', 'Gagal menyimpan berkas PDF bahan ajar.');
    }

    private static function detectMime(string $tmpPath): string
    {
        if (!function_exists('finfo_open')) {
            return '';
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if (!$finfo) {
            return '';
        }
        $mime = (string)finfo_file($finfo, $tmpPath);
        finfo_close($finfo);
        return $mime;
    }

    /**
     * @return array{ok: bool, path: string, error: string}
     */
    private static function moveValidatedFile(string $tmpPath, string $prefix, string $ext, string $failMsg): array
    {
        $dirRes = self::ensureUploadDir();
        if (!$dirRes['ok']) {
            return ['ok' => false, 'path' => '', 'error' => $dirRes['error']];
        }
        $safePrefix = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $prefix);
        $filename = $safePrefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $dirRes['dir'] . DIRECTORY_SEPARATOR . $filename;

        if (!@move_uploaded_file($tmpPath, $dest)) {
            return ['ok' => false, 'path' => '', 'error' => $failMsg];
        }
        @chmod($dest, 0644);
        return ['ok' => true, 'path' => 'files/litdesk_uploads/' . $filename, 'error' => ''];
    }
}
