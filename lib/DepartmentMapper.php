<?php
/**
 * LitDesk — Pemetaan Unit Akademik (Jurusan/Prodi), Peran & Impor dari Data SLiMS
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class DepartmentMapper
{
    /**
     * Memetakan inst_name / member_type_name anggota ke kode unit akademik terkonfigurasi.
     *
     * @param array<string, array<string, mixed>>|null $departments
     */
    public static function mapDepartment(?string $instName, ?string $memberTypeName = '', ?array $departments = null): string
    {
        $depts = $departments ?? Standards::getDefaultDepartments();
        $mtLower = strtolower(trim((string)$memberTypeName));
        $instLower = strtolower(trim((string)$instName));
        $haystack = trim($instLower . ' ' . $mtLower);

        if ($haystack === '') {
            return isset($depts['LINTAS_UNIT']) ? 'LINTAS_UNIT' : (string)array_key_first($depts);
        }

        $orderedCodes = self::orderedDepartmentCodes($depts);

        if ($mtLower !== '') {
            $exact = self::findExactCode($mtLower, $orderedCodes, $depts);
            if ($exact !== null) {
                return $exact;
            }
        }
        if ($instLower !== '') {
            $exact = self::findExactCode($instLower, $orderedCodes, $depts);
            if ($exact !== null) {
                return $exact;
            }
        }

        foreach ($orderedCodes as $code) {
            $meta = $depts[$code];
            $namaLower = strtolower(trim((string)($meta['nama'] ?? '')));
            if ($namaLower !== '' && strpos($haystack, $namaLower) !== false) {
                return $code;
            }
            foreach (($meta['keywords'] ?? []) as $kw) {
                $kwLower = strtolower(trim((string)$kw));
                if ($kwLower === '') {
                    continue;
                }
                if (strlen($kwLower) <= 4) {
                    if (preg_match('/\b' . preg_quote($kwLower, '/') . '\b/', $haystack)) {
                        return $code;
                    }
                } elseif (strpos($haystack, $kwLower) !== false) {
                    return $code;
                }
            }
        }

        foreach ($orderedCodes as $code) {
            if (preg_match('/\b' . preg_quote(strtolower($code), '/') . '\b/', $haystack)) {
                return $code;
            }
        }

        return isset($depts['LINTAS_UNIT']) ? 'LINTAS_UNIT' : (string)array_key_first($depts);
    }

    /**
     * Memetakan tipe keanggotaan / institusi menjadi peran standar LitDesk.
     */
    public static function mapRole(?string $memberTypeName, ?string $instName = ''): string
    {
        $text = strtolower(trim((string)$memberTypeName . ' ' . (string)$instName));
        if ($text === '') {
            return 'Mahasiswa';
        }
        if (strpos($text, 'dosen') !== false || strpos($text, 'lecturer') !== false || strpos($text, 'pengajar') !== false) {
            return 'Dosen';
        }
        $tendikKeywords = ['tendik', 'tenaga kependidikan', 'tenaga teknis', 'pegawai', 'staff', 'karyawan', 'pustakawan'];
        foreach ($tendikKeywords as $kw) {
            if (strpos($text, $kw) !== false) {
                return 'Tendik';
            }
        }
        $umumKeywords = ['umum', 'tamu', 'eksternal', 'external', 'guest'];
        foreach ($umumKeywords as $kw) {
            if (strpos($text, $kw) !== false) {
                return 'Umum';
            }
        }
        return 'Mahasiswa';
    }

    /**
     * Impor daftar Jurusan / Prodi dari tabel Tipe Keanggotaan SLiMS (mst_member_type).
     *
     * @return array{imported: int, removed_defaults: int, total: int}
     */
    public static function importFromMemberTypes(PDO $db, bool $replaceDefaults = false): array
    {
        $depts = self::loadCurrentDepartments($db);
        try {
            $stmt = $db->query(
                "SELECT DISTINCT TRIM(`member_type_name`) AS mt_name
                 FROM `mst_member_type`
                 WHERE `member_type_name` IS NOT NULL AND TRIM(`member_type_name`) != ''
                 ORDER BY mt_name ASC
                 LIMIT 100"
            );
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
            $candidates = [];
            foreach ($rows as $mtRaw) {
                $candidates[] = ['name' => (string)$mtRaw, 'source' => 'Diambil dari Tipe Keanggotaan SLiMS'];
            }
            return self::applyImportedCandidates($db, $depts, $candidates, $replaceDefaults, true);
        } catch (\Throwable $e) {
            return ['imported' => 0, 'removed_defaults' => 0, 'total' => count($depts)];
        }
    }

    /**
     * Impor daftar unit akademik dari master prodi (bila ada) & kolom member.inst_name SLiMS.
     *
     * @return array{imported: int, removed_defaults: int, total: int}
     */
    public static function importFromMembers(PDO $db, bool $replaceDefaults = false): array
    {
        $depts = self::loadCurrentDepartments($db);
        $candidates = [];
        try {
            foreach (['mst_prodi', 'prodi'] as $prodiTbl) {
                $chk = $db->query('SHOW TABLES LIKE ' . $db->quote($prodiTbl))->fetchColumn();
                if (!$chk) {
                    continue;
                }
                $cols = $db->query("SHOW COLUMNS FROM `{$prodiTbl}`")->fetchAll(PDO::FETCH_COLUMN);
                $nameCol = '';
                foreach (['nama_prodi', 'prodi_name', 'name', 'nama'] as $c) {
                    if (in_array($c, $cols, true)) {
                        $nameCol = $c;
                        break;
                    }
                }
                if ($nameCol !== '') {
                    $pRows = $db->query(
                        "SELECT DISTINCT TRIM(`{$nameCol}`) FROM `{$prodiTbl}`
                         WHERE `{$nameCol}` IS NOT NULL AND TRIM(`{$nameCol}`) != '' LIMIT 60"
                    )->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($pRows as $pr) {
                        $candidates[] = ['name' => (string)$pr, 'source' => 'Diambil dari Master Prodi SLiMS'];
                    }
                }
            }

            $stmt = $db->query(
                "SELECT DISTINCT TRIM(`inst_name`) AS inst
                 FROM `member`
                 WHERE `inst_name` IS NOT NULL AND TRIM(`inst_name`) != ''
                 ORDER BY inst ASC
                 LIMIT 60"
            );
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $inst) {
                $candidates[] = ['name' => (string)$inst, 'source' => 'Diambil dari Institusi Anggota SLiMS'];
            }

            return self::applyImportedCandidates($db, $depts, $candidates, $replaceDefaults, false);
        } catch (\Throwable $e) {
            return ['imported' => 0, 'removed_defaults' => 0, 'total' => count($depts)];
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function loadCurrentDepartments(PDO $db): array
    {
        $depts = Config::get($db, 'departments', Standards::getDefaultDepartments());
        return is_array($depts) ? $depts : Standards::getDefaultDepartments();
    }

    /**
     * @param array<string, array<string, mixed>> $depts
     * @param array<int, array{name: string, source: string}> $candidates
     * @return array{imported: int, removed_defaults: int, total: int}
     */
    private static function applyImportedCandidates(
        PDO $db,
        array $depts,
        array $candidates,
        bool $replaceDefaults,
        bool $allowNumericSuffix
    ): array {
        $imported = 0;
        $removedDefaults = 0;

        if ($replaceDefaults && !empty($candidates)) {
            foreach (['PRODI_A', 'PRODI_B', 'PRODI_C'] as $defKey) {
                if (isset($depts[$defKey])) {
                    unset($depts[$defKey]);
                    $removedDefaults++;
                }
            }
        }

        $existingNames = [];
        foreach ($depts as $existingMeta) {
            $en = strtolower(trim((string)($existingMeta['nama'] ?? '')));
            if ($en !== '') {
                $existingNames[$en] = true;
            }
        }

        foreach ($candidates as $cand) {
            $clean = InputHelper::cleanString($cand['name'], 120);
            if ($clean === '' || isset($existingNames[strtolower($clean)])) {
                continue;
            }
            $baseCode = trim(substr(strtoupper((string)preg_replace('/[^A-Za-z0-9]+/', '_', $clean)), 0, 20), '_');
            if ($baseCode === '') {
                continue;
            }
            $code = $baseCode;
            if (isset($depts[$code])) {
                if (!$allowNumericSuffix) {
                    continue;
                }
                $suffix = 2;
                while (isset($depts[$code]) && $suffix <= 99) {
                    $code = substr($baseCode, 0, 17) . '_' . $suffix;
                    $suffix++;
                }
                if (isset($depts[$code])) {
                    continue;
                }
            }

            $words = array_values(array_filter(explode(' ', strtolower($clean)), static function ($w): bool {
                return strlen($w) >= 3;
            }));
            $depts[$code] = [
                'kode' => $code,
                'nama' => $clean,
                'prodi' => $cand['source'],
                'keywords' => array_slice(array_unique(array_merge([strtolower($clean)], $words)), 0, $allowNumericSuffix ? 6 : 5),
            ];
            $existingNames[strtolower($clean)] = true;
            $imported++;
        }

        if ($imported > 0 || $removedDefaults > 0) {
            $depts = self::reorderDepartmentList($depts);
            Config::set($db, 'departments', $depts);
        }

        return ['imported' => $imported, 'removed_defaults' => $removedDefaults, 'total' => count($depts)];
    }

    /**
     * @param array<string, array<string, mixed>> $depts
     * @return array<int, string>
     */
    private static function orderedDepartmentCodes(array $depts): array
    {
        $fallbackCodes = ['LINTAS_UNIT', 'EKSTERNAL'];
        $ordered = [];
        foreach (array_keys($depts) as $c) {
            if (!in_array($c, $fallbackCodes, true)) {
                $ordered[] = (string)$c;
            }
        }
        foreach ($fallbackCodes as $fc) {
            if (isset($depts[$fc])) {
                $ordered[] = $fc;
            }
        }
        return $ordered;
    }

    /**
     * @param array<int, string> $orderedCodes
     * @param array<string, array<string, mixed>> $depts
     */
    private static function findExactCode(string $needleLower, array $orderedCodes, array $depts): ?string
    {
        foreach ($orderedCodes as $code) {
            $namaLower = strtolower(trim((string)($depts[$code]['nama'] ?? '')));
            if (($namaLower !== '' && $needleLower === $namaLower) || $needleLower === strtolower($code)) {
                return $code;
            }
        }
        return null;
    }

    /**
     * @param array<string, array<string, mixed>> $depts
     * @return array<string, array<string, mixed>>
     */
    private static function reorderDepartmentList(array $depts): array
    {
        $tail = [];
        foreach (['LINTAS_UNIT', 'EKSTERNAL'] as $fk) {
            if (isset($depts[$fk])) {
                $tail[$fk] = $depts[$fk];
                unset($depts[$fk]);
            }
        }
        return array_merge($depts, $tail);
    }
}
