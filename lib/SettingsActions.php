<?php
/**
 * LitDesk — Handler Aksi Pengaturan LitDesk (Identitas, Kebijakan, Unit Akademik & Data Contoh)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class SettingsActions
{
    /**
     * Memproses aksi POST pada halaman Pengaturan LitDesk.
     *
     * @param array<string, mixed> $settings
     * @return array{ok: bool, subtab: string, type: string, message: string, toast_title?: string, toast_type?: string}
     */
    public static function handleAdmin(string $action, PDO $db, array $settings): array
    {
        $unitLbl = (string)($settings['unit_label'] ?? 'Jurusan / Prodi');

        if ($action === 'save_general') {
            $cur = Standards::getSettings($db);
            $color = trim(InputHelper::post('accent_color', '#0f766e', 10));
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                $color = '#0f766e';
            }
            $cur['library_name'] = InputHelper::post('library_name', '', 160);
            $cur['library_address'] = InputHelper::post('library_address', '', 250);
            $cur['library_hours'] = InputHelper::post('library_hours', '', 160);
            $cur['library_contact'] = InputHelper::post('library_contact', '', 160);
            $cur['repository_url'] = InputHelper::post('repository_url', '', 250);
            $cur['portal_title'] = InputHelper::post('portal_title', 'LitDesk — Literasi & Reference Desk', 160);
            $cur['portal_subtitle'] = InputHelper::post('portal_subtitle', '', 250);
            $cur['accent_color'] = strtolower($color);
            $cur['unit_label'] = InputHelper::post('unit_label', 'Jurusan / Prodi', 50);
            $cur['member_id_label'] = InputHelper::post('member_id_label', 'NIM / NIP', 50);
            self::stripComputedSettings($cur);
            Config::set($db, 'litdesk_settings', $cur);
            return ['ok' => true, 'subtab' => 'identitas', 'type' => 'success', 'message' => 'Pengaturan identitas dan warna tema berhasil disimpan.', 'toast_title' => 'Pengaturan LitDesk'];
        }

        if ($action === 'save_policy') {
            $cur = Standards::getSettings($db);
            $minQ = InputHelper::postInt('riset_min_quota', 3, 1, 50);
            $maxQ = InputHelper::postInt('riset_max_quota', 5, $minQ, 100);
            $cur['riset_min_quota'] = $minQ;
            $cur['riset_max_quota'] = $maxQ;
            $cur['enable_referensi'] = isset($_POST['enable_referensi']);
            $cur['enable_riset'] = isset($_POST['enable_riset']);
            $cur['enable_literasi'] = isset($_POST['enable_literasi']);
            $cur['require_member_referensi'] = isset($_POST['require_member_referensi']);
            $cur['require_member_riset'] = isset($_POST['require_member_riset']);
            $cur['require_member_literasi'] = isset($_POST['require_member_literasi']);
            $cur['show_member_area_tab'] = isset($_POST['show_member_area_tab']);
            self::stripComputedSettings($cur);
            Config::set($db, 'litdesk_settings', $cur);

            if (isset($_POST['apply_quota_all_programs'])) {
                $progs = Standards::getConfiguredResearchServices($db);
                foreach ($progs as $k => $p) {
                    $progs[$k]['min_peserta'] = $minQ;
                    $progs[$k]['max_peserta'] = $maxQ;
                }
                Config::set($db, 'research_programs', $progs);
            }
            return ['ok' => true, 'subtab' => 'kebijakan', 'type' => 'success', 'message' => "Kebijakan layanan dan kuota bawaan ({$minQ}–{$maxQ} peserta) berhasil disimpan.", 'toast_title' => 'Pengaturan LitDesk'];
        }

        if ($action === 'save_department') {
            $depts = Config::get($db, 'departments', Standards::getDefaultDepartments());
            $code = trim((string)preg_replace('/[^A-Z0-9_]/', '_', strtoupper(InputHelper::post('dept_code', '', 20))), '_');
            $nama = InputHelper::post('dept_nama', '', 120);
            $prodi = InputHelper::post('dept_prodi', '', 180);
            $keywords = array_values(array_filter(array_map(static function (string $k): string {
                return strtolower(trim($k));
            }, explode(',', InputHelper::post('dept_keywords', '', 300)))));

            if ($code === '' || $nama === '') {
                return ['ok' => false, 'subtab' => 'unit', 'type' => 'danger', 'message' => 'Kode dan Nama ' . $unitLbl . ' wajib diisi.'];
            }
            $depts[$code] = [
                'kode' => $code,
                'nama' => $nama,
                'prodi' => $prodi !== '' ? $prodi : $nama,
                'keywords' => !empty($keywords) ? $keywords : [strtolower($code), strtolower($nama)],
            ];
            Config::set($db, 'departments', $depts);
            return ['ok' => true, 'subtab' => 'unit', 'type' => 'success', 'message' => "{$unitLbl} '{$nama}' ({$code}) berhasil disimpan.", 'toast_title' => $unitLbl];
        }

        if ($action === 'del_department') {
            $depts = Config::get($db, 'departments', Standards::getDefaultDepartments());
            $code = InputHelper::post('dept_code', '', 20);
            if (in_array($code, ['LINTAS_UNIT', 'EKSTERNAL'], true)) {
                return ['ok' => false, 'subtab' => 'unit', 'type' => 'danger', 'message' => 'Kategori LINTAS_UNIT dan EKSTERNAL tidak dapat dihapus.'];
            }
            if (isset($depts[$code])) {
                unset($depts[$code]);
                Config::set($db, 'departments', $depts);
                return ['ok' => true, 'subtab' => 'unit', 'type' => 'success', 'message' => "{$unitLbl} '{$code}' berhasil dihapus."];
            }
            return ['ok' => false, 'subtab' => 'unit', 'type' => 'warning', 'message' => 'Data yang dipilih tidak ditemukan.'];
        }

        if ($action === 'import_depts_member_type') {
            $imp = MemberLookup::importDepartmentsFromMemberTypes($db, isset($_POST['replace_defaults']));
            $changed = ($imp['imported'] > 0 || $imp['removed_defaults'] > 0);
            $rmNote = $imp['removed_defaults'] > 0 ? " ({$imp['removed_defaults']} contoh bawaan dibersihkan)" : '';
            $msg = $changed
                ? "Berhasil mengambil {$imp['imported']} data dari Tipe Keanggotaan SLiMS{$rmNote}. Total saat ini: {$imp['total']}."
                : 'Tidak ada data baru yang ditemukan pada Tipe Keanggotaan SLiMS.';
            return ['ok' => true, 'subtab' => 'unit', 'type' => 'success', 'message' => $msg, 'toast_title' => $unitLbl, 'toast_type' => $changed ? 'success' : 'info'];
        }

        if ($action === 'import_depts_members' || $action === 'import_depts') {
            $imp = MemberLookup::importDepartmentsFromMembers($db, isset($_POST['replace_defaults']));
            $changed = ($imp['imported'] > 0 || $imp['removed_defaults'] > 0);
            $rmNote = $imp['removed_defaults'] > 0 ? " ({$imp['removed_defaults']} contoh bawaan dibersihkan)" : '';
            $msg = $changed
                ? "Berhasil mengambil {$imp['imported']} data dari Institusi Anggota SLiMS{$rmNote}. Total saat ini: {$imp['total']}."
                : 'Tidak ada data baru yang ditemukan pada kolom Institusi Anggota SLiMS.';
            return ['ok' => true, 'subtab' => 'unit', 'type' => 'success', 'message' => $msg, 'toast_title' => $unitLbl, 'toast_type' => $changed ? 'success' : 'info'];
        }

        if ($action === 'seed_dummy') {
            $res = DummySeeder::seed($db);
            $msg = "Data contoh berhasil dimuat (Anggota contoh: {$res['members']}, Tiket: {$res['ref']}, Antrean Riset: {$res['riset_req']}, Sesi: {$res['riset_sesi']}, Kelas Literasi: {$res['lit_ev']}, Presensi: {$res['lit_att']}).";
            return ['ok' => true, 'subtab' => 'demo', 'type' => 'success', 'message' => $msg, 'toast_title' => 'Data Contoh'];
        }

        if ($action === 'clear_dummy') {
            $res = DummySeeder::clear($db);
            $msg = "Seluruh data contoh ber-kode DEMO telah dibersihkan (Tiket: {$res['ref']}, Riset: {$res['riset_req']}, Sesi: {$res['riset_sesi']}, Literasi: {$res['lit_ev']}, Presensi: {$res['lit_att']}).";
            return ['ok' => true, 'subtab' => 'demo', 'type' => 'success', 'message' => $msg, 'toast_title' => 'Data Contoh', 'toast_type' => 'info'];
        }

        return ['ok' => false, 'subtab' => 'identitas', 'type' => 'danger', 'message' => 'Aksi tidak dikenal.'];
    }

    /** @param array<string, mixed> $cur */
    private static function stripComputedSettings(array &$cur): void
    {
        unset(
            $cur['library_name_resolved'],
            $cur['accent_color_dark'],
            $cur['accent_color_soft'],
            $cur['accent_color_border'],
            $cur['accent_on_color'],
            $cur['accent_contrast_white'],
            $cur['accent_contrast_ratio']
        );
    }
}
