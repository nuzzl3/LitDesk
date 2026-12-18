<?php
/**
 * LitDesk — Penanda Tampil Menu LitDesk di Sidebar Admin untuk Staf Non-Admin (UB-17 / LAP-20261218-08 Opsi A)
 *
 * SLiMS v9.7.2 menyimpan centang submenu plugin sebagai md5(path), tetapi sidebar mencari md5(URL)
 * di $_SESSION['priv'][md5(URL)]['menus'] (slims/lib/module.inc.php:189-190, slims/lib/utility.inc.php:190-195).
 * Akibatnya menu plugin selalu tersembunyi untuk uid > 1 walaupun sudah dicentang.
 *
 * Kelas ini hanya menulis penanda tampil untuk menu milik LitDesk. Penanda tidak memuat hak r/w
 * dan BUKAN pengaman: hak akses halaman tetap diperiksa di admin/_bootstrap.inc.php.
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use SLiMS\Plugins;

class AdminMenuVisibility
{
    public const MODULES = ['circulation', 'reporting', 'system'];

    /**
     * Dipanggil hook ADMIN_SESSION_AFTER_START pada setiap request admin.
     * Kegagalan di sini tidak boleh mengganggu halaman admin lain.
     */
    public static function sync(): void
    {
        try {
            if (!isset($_SESSION['priv']) || !is_array($_SESSION['priv'])) {
                return;
            }
            $rights = [];
            foreach (self::MODULES as $mod) {
                $rights[$mod] = [
                    'r' => \utility::havePrivilege($mod, 'r'),
                    'w' => \utility::havePrivilege($mod, 'w'),
                ];
            }
            $_SESSION['priv'] = self::apply(
                $_SESSION['priv'],
                (int)($_SESSION['uid'] ?? 0),
                $rights,
                self::ownMenus(Plugins::getInstance()->getMenus(), dirname(__DIR__) . '/admin')
            );
        } catch (\Throwable $e) {
            error_log('[LitDesk][AdminMenuVisibility] ' . $e->getMessage());
        }
    }

    /**
     * Menyaring menu terdaftar sehingga hanya tersisa halaman admin milik LitDesk.
     *
     * @param array $allMenus keluaran Plugins::getMenus(): [modul => [hash => [label, url, deskripsi, path]]]
     * @return array<int, array{mod:string,hash:string,key:string}>
     */
    public static function ownMenus(array $allMenus, string $adminDir): array
    {
        $ownDir = realpath($adminDir);
        $own = [];
        if ($ownDir === false) {
            return $own;
        }
        foreach (self::MODULES as $mod) {
            foreach ($allMenus[$mod] ?? [] as $hash => $menu) {
                $path = $menu[3] ?? null;
                if (!is_string($path) || realpath(dirname($path)) !== $ownDir) {
                    continue;
                }
                $own[] = ['mod' => $mod, 'hash' => (string)$hash, 'key' => md5((string)$menu[1])];
            }
        }
        return $own;
    }

    /**
     * Fungsi murni: menghitung ulang penanda LitDesk. Semua kunci lain dikembalikan apa adanya.
     *
     * @param array $priv isi $_SESSION['priv']
     * @param array<string, array{r:bool,w:bool}> $rights hak modul yang sudah tervalidasi
     * @param array $ownMenus keluaran ownMenus()
     */
    public static function apply(array $priv, int $uid, array $rights, array $ownMenus): array
    {
        foreach ($ownMenus as $menu) {
            // Hapus dulu agar hak/centang yang dicabut tidak meninggalkan penanda lama.
            unset($priv[$menu['key']]);
            $ticked = $priv[$menu['mod']]['menus'] ?? null;
            if (
                $uid > 1 // uid = 1 tidak pernah disaring core, jadi tidak butuh penanda
                && is_array($ticked)
                && in_array($menu['hash'], $ticked, true)
                && self::isModuleAllowed($menu['mod'], $uid, $rights)
            ) {
                $priv[$menu['key']] = ['menus' => [$menu['key']]];
            }
        }
        return $priv;
    }

    /**
     * Grup harus punya hak baca modul itu sendiri DAN lolos resolveAdminPrivileges().
     * Menu di modul Sistem (Pengaturan LitDesk) hanya untuk yang berhak mengelola pengaturan.
     */
    private static function isModuleAllowed(string $mod, int $uid, array $rights): bool
    {
        $has = static fn (string $m, string $type): bool => ($rights[$m][$type] ?? false) === true;
        if (!$has($mod, 'r')) {
            return false;
        }
        $resolved = InputHelper::resolveAdminPrivileges(
            $mod,
            $has('circulation', 'r'),
            $has('circulation', 'w'),
            $has('reporting', 'r'),
            $has('system', 'r'),
            $has('system', 'w'),
            $uid
        );
        return $mod === 'system' ? $resolved['can_manage_settings'] : $resolved['can_read'];
    }
}
