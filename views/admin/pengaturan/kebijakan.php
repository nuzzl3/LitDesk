<?php
/**
 * LitDesk — View Admin Pengaturan: Kebijakan Layanan & Kuota
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Http;
use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-subpane <?= $defaultSubtab === 'kebijakan' ? 'active is-active' : '' ?>" id="pane-set-kebijakan" role="tabpanel" aria-labelledby="tabSetKebijakan" <?= $defaultSubtab === 'kebijakan' ? '' : 'hidden' ?>>
    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-header">
            <h3 class="litdesk-card-title">Kuota Konsultasi Riset &amp; Kebijakan Layanan</h3>
        </div>
        <div class="litdesk-card__body litdesk-card-body">
            <form method="post" action="<?= InputHelper::e(Http::adminPluginUrl(['subtab' => 'kebijakan'])) ?>">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="settings_action" value="save_policy">

                <div class="litdesk-form-section-title">Kuota Peserta Bawaan (Konsultasi Riset)</div>
                <div class="form-row align-items-end mb-3">
                    <div class="form-group col-md-4 mb-2 mb-md-0">
                        <label class="small font-weight-bold" for="setRisetMin">Minimal Peserta per Kelas</label>
                        <input type="number" name="riset_min_quota" id="setRisetMin" class="form-control" min="1" max="50"
                               value="<?= (int)$litdeskSettings['riset_min_quota'] ?>">
                    </div>
                    <div class="form-group col-md-4 mb-2 mb-md-0">
                        <label class="small font-weight-bold" for="setRisetMax">Maksimal Peserta per Kelas</label>
                        <input type="number" name="riset_max_quota" id="setRisetMax" class="form-control" min="1" max="100"
                               value="<?= (int)$litdeskSettings['riset_max_quota'] ?>">
                    </div>
                    <div class="form-group col-md-4 mb-0">
                        <label class="small mb-2 litdesk-cursor-pointer" for="setApplyAll">
                            <input type="checkbox" name="apply_quota_all_programs" id="setApplyAll" value="1">
                            Terapkan ke semua program riset sekarang
                        </label>
                    </div>
                </div>

                <div class="litdesk-form-section-title">Aktivasi Layanan &amp; Verifikasi Anggota</div>
                <div class="row mb-3">
                    <div class="col-md-4 mb-2">
                        <div class="p-3 bg-light border rounded h-100">
                            <div class="font-weight-bold small mb-2">Reference Desk</div>
                            <label class="d-block small mb-1 litdesk-cursor-pointer" for="setEnRef">
                                <input type="checkbox" name="enable_referensi" id="setEnRef" value="1" <?= !empty($litdeskSettings['enable_referensi']) ? 'checked' : '' ?>> Tampilkan di Portal Publik
                            </label>
                            <label class="d-block small mb-0 litdesk-cursor-pointer" for="setReqRef">
                                <input type="checkbox" name="require_member_referensi" id="setReqRef" value="1" <?= !empty($litdeskSettings['require_member_referensi']) ? 'checked' : '' ?>> Wajib masuk Area Anggota untuk buat tiket
                            </label>
                        </div>
                    </div>
                    <div class="col-md-4 mb-2">
                        <div class="p-3 bg-light border rounded h-100">
                            <div class="font-weight-bold small mb-2">Konsultasi Riset</div>
                            <label class="d-block small mb-1 litdesk-cursor-pointer" for="setEnRiset">
                                <input type="checkbox" name="enable_riset" id="setEnRiset" value="1" <?= !empty($litdeskSettings['enable_riset']) ? 'checked' : '' ?>> Tampilkan di Portal Publik
                            </label>
                            <label class="d-block small mb-0 litdesk-cursor-pointer" for="setReqRiset">
                                <input type="checkbox" name="require_member_riset" id="setReqRiset" value="1" <?= !empty($litdeskSettings['require_member_riset']) ? 'checked' : '' ?>> Wajib masuk Area Anggota untuk mendaftar
                            </label>
                        </div>
                    </div>
                    <div class="col-md-4 mb-2">
                        <div class="p-3 bg-light border rounded h-100">
                            <div class="font-weight-bold small mb-2">Literasi Informasi</div>
                            <label class="d-block small mb-1 litdesk-cursor-pointer" for="setEnLit">
                                <input type="checkbox" name="enable_literasi" id="setEnLit" value="1" <?= !empty($litdeskSettings['enable_literasi']) ? 'checked' : '' ?>> Tampilkan di Portal Publik
                            </label>
                            <label class="d-block small mb-0 litdesk-cursor-pointer" for="setReqLit">
                                <input type="checkbox" name="require_member_literasi" id="setReqLit" value="1" <?= !empty($litdeskSettings['require_member_literasi']) ? 'checked' : '' ?>> Wajib masuk Area Anggota untuk presensi
                            </label>
                        </div>
                    </div>
                </div>

                <div class="small text-muted mb-3">
                    Catatan: jika opsi <em>Wajib masuk Area Anggota</em> tidak dicentang, pengunjung yang belum masuk dicatat sebagai pengunjung umum (<code>UMUM-*</code>) dan tidak ditautkan ke Area Anggota.
                </div>

                <div class="mb-3">
                    <label class="d-block small mb-0 litdesk-cursor-pointer" for="setShowMemTab">
                        <input type="checkbox" name="show_member_area_tab" id="setShowMemTab" value="1" <?= !empty($litdeskSettings['show_member_area_tab']) ? 'checked' : '' ?>>
                        Tampilkan tab <em>Layanan Saya</em> di Area Anggota OPAC
                    </label>
                </div>

                <?php if ($can_manage_settings): ?>
                    <button type="submit" class="btn btn-sm btn-litdesk-primary">Simpan Perubahan</button>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
