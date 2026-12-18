<?php
/**
 * LitDesk — Helper Konfigurasi Database dengan Cache Per-Request
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class Config
{
    /** @var array<string, array{found: bool, value: mixed}> */
    private static array $cache = [];

    private static function cacheKey(PDO $db, string $key): string
    {
        return spl_object_id($db) . ':' . $key;
    }

    /**
     * Membaca konfigurasi dari tabel plg_litdesk_config (memanfaatkan cache per-request).
     *
     * @param mixed $default
     * @return mixed
     */
    public static function get(PDO $db, string $key, $default = null)
    {
        $ck = self::cacheKey($db, $key);
        if (!$db->inTransaction() && array_key_exists($ck, self::$cache)) {
            return self::$cache[$ck]['found'] ? self::$cache[$ck]['value'] : $default;
        }

        try {
            $stmt = $db->prepare('SELECT `config_value` FROM `plg_litdesk_config` WHERE `config_key` = :k LIMIT 1');
            $stmt->execute(['k' => $key]);
            $val = $stmt->fetchColumn();
            if ($val === false) {
                if (!$db->inTransaction()) {
                    self::$cache[$ck] = ['found' => false, 'value' => null];
                }
                return $default;
            }
            $decoded = json_decode((string)$val, true);
            $resolved = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $val;
            if (!$db->inTransaction()) {
                self::$cache[$ck] = ['found' => true, 'value' => $resolved];
            }
            return $resolved;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Menyimpan konfigurasi ke tabel plg_litdesk_config dan memperbarui cache per-request.
     *
     * @param mixed $value
     */
    public static function set(PDO $db, string $key, $value): bool
    {
        $encoded = is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $stmt = $db->prepare(
            'INSERT INTO `plg_litdesk_config` (`config_key`, `config_value`, `updated_at`)
             VALUES (:k, :v, NOW())
             ON DUPLICATE KEY UPDATE `config_value` = VALUES(`config_value`), `updated_at` = NOW()'
        );
        $ok = $stmt->execute(['k' => $key, 'v' => $encoded]);
        if ($ok) {
            $ck = self::cacheKey($db, $key);
            if ($db->inTransaction()) {
                unset(self::$cache[$ck]);
            } else {
                self::$cache[$ck] = ['found' => true, 'value' => $value];
            }
        }
        return $ok;
    }

    /**
     * Menghapus cache konfigurasi di memori (seluruhnya atau untuk kunci tertentu).
     */
    public static function clearCache(?PDO $db = null, ?string $key = null): void
    {
        if ($db === null) {
            self::$cache = [];
            return;
        }
        if ($key !== null) {
            unset(self::$cache[self::cacheKey($db, $key)]);
            return;
        }
        $prefix = spl_object_id($db) . ':';
        foreach (array_keys(self::$cache) as $ck) {
            if (str_starts_with($ck, $prefix)) {
                unset(self::$cache[$ck]);
            }
        }
    }
}
