<?php
/**
 * LitDesk — View Admin Pengaturan: Daftar Jurusan / Prodi & Impor Data SLiMS
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Http;
use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-subpane <?= $defaultSubtab === 'unit' ? 'active is-active' : '' ?>" id="pane-set-unit" role="tabpanel" aria-labelledby="tabSetUnit" <?= $defaultSubtab === 'unit' ? '' : 'hidden' ?>>
    <?php if ($can_manage_settings): ?>
        <div class="litdesk-card">
            <div class="litdesk-card__head litdesk-card-header">
                <div>
                    <h3 class="litdesk-card-title">Ambil Daftar <?= InputHelper::e($unitLbl) ?> dari Data SLiMS</h3>
                    <div class="small text-muted">Cocok untuk perpustakaan yang menyimpan daftar prodi pada Tipe Keanggotaan atau kolom Institusi anggota SLiMS.</div>
                </div>
            </div>
            <div class="litdesk-card__body litdesk-card-body">
                <form method="post" action="<?= InputHelper::e(Http::adminPluginUrl(['subtab' => 'unit'])) ?>" id="formImportDepts">
                    <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                    <input type="hidden" name="settings_action" id="deptImportActionInput" value="import_depts_member_type">

                    <div class="d-flex flex-wrap align-items-center mb-2 litdesk-gap-sm">
                        <button type="submit" class="btn btn-sm btn-litdesk-primary js-dept-import-btn" data-import-action="import_depts_member_type">
                            Ambil dari Tipe Keanggotaan SLiMS
                        </button>
                        <button type="submit" class="btn btn-sm btn-outline-secondary js-dept-import-btn" data-import-action="import_depts_members">
                            Ambil dari Institusi Anggota (inst_name)
                        </button>
                    </div>

                    <label class="small text-muted mb-0 litdesk-cursor-pointer" for="setReplaceDefaults">
                        <input type="checkbox" name="replace_defaults" id="setReplaceDefaults" value="1" <?= $hasDefaultSamples ? 'checked' : '' ?>>
                        Ganti daftar contoh bawaan (PRODI_A, PRODI_B, PRODI_C)
                    </label>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-header">
            <h3 class="litdesk-card-title">Daftar <?= InputHelper::e($unitLbl) ?> Aktif (<?= count($departments) ?>)</h3>
        </div>
        <div class="litdesk-card__body litdesk-card-body">
            <?php if ($can_manage_settings): ?>
                <form method="post" action="<?= InputHelper::e(Http::adminPluginUrl(['subtab' => 'unit'])) ?>" class="p-3 bg-light border rounded mb-3">
                    <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                    <input type="hidden" name="settings_action" value="save_department">
                    <div class="litdesk-form-section-title">Tambah atau Ubah <?= InputHelper::e($unitLbl) ?></div>
                    <div class="form-row">
                        <div class="form-group col-md-3 mb-2">
                            <label class="small font-weight-bold" for="setDeptCode">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="dept_code" id="setDeptCode" class="form-control" required maxlength="20" placeholder="TI / GIZI / FEB">
                        </div>
                        <div class="form-group col-md-5 mb-2">
                            <label class="small font-weight-bold" for="setDeptNama">Nama <?= InputHelper::e($unitLbl) ?> <span class="text-danger">*</span></label>
                            <input type="text" name="dept_nama" id="setDeptNama" class="form-control" required maxlength="120" placeholder="Teknik Informatika">
                        </div>
                        <div class="form-group col-md-4 mb-2">
                            <label class="small font-weight-bold" for="setDeptProdi">Keterangan / Jenjang</label>
                            <input type="text" name="dept_prodi" id="setDeptProdi" class="form-control" maxlength="180" placeholder="D3 / S1 / Sarjana Terapan">
                        </div>
                    </div>
                    <div class="form-row align-items-end">
                        <div class="form-group col-md-9 mb-2 mb-md-0">
                            <label class="small font-weight-bold" for="setDeptKw">Kata Kunci Pencocokan Otomatis (pisahkan dengan koma)</label>
                            <input type="text" name="dept_keywords" id="setDeptKw" class="form-control" maxlength="300" placeholder="informatika, komputer, ti">
                        </div>
                        <div class="form-group col-md-3 mb-0">
                            <button type="submit" class="btn btn-sm btn-litdesk-primary btn-block litdesk-btn-tall">Simpan</button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="s-table table table-bordered table-striped litdesk-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama <?= InputHelper::e($unitLbl) ?></th>
                            <th>Kata Kunci Pencocokan</th>
                            <?php if ($can_manage_settings): ?><th class="text-right">Aksi</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departments as $dCode => $dInfo): ?>
                            <tr>
                                <td class="litdesk-nowrap"><code><?= InputHelper::e($dCode) ?></code></td>
                                <td>
                                    <div class="font-weight-bold"><?= InputHelper::e($dInfo['nama'] ?? $dCode) ?></div>
                                    <?php if (!empty($dInfo['prodi'])): ?>
                                        <div class="small text-muted"><?= InputHelper::e($dInfo['prodi']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= InputHelper::e(implode(', ', $dInfo['keywords'] ?? [])) ?></td>
                                <?php if ($can_manage_settings): ?>
                                    <td class="text-right litdesk-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary js-set-dept-fill"
                                                data-code="<?= InputHelper::e($dCode) ?>"
                                                data-nama="<?= InputHelper::e($dInfo['nama'] ?? '') ?>"
                                                data-prodi="<?= InputHelper::e($dInfo['prodi'] ?? '') ?>"
                                                data-kw="<?= InputHelper::e(implode(', ', $dInfo['keywords'] ?? [])) ?>">Ubah</button>
                                        <?php if (!in_array($dCode, ['LINTAS_UNIT', 'EKSTERNAL'], true)): ?>
                                            <form method="post" action="<?= InputHelper::e(Http::adminPluginUrl(['subtab' => 'unit'])) ?>" class="d-inline ml-1" data-confirm="Hapus data ini?">
                                                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                                                <input type="hidden" name="settings_action" value="del_department">
                                                <input type="hidden" name="dept_code" value="<?= InputHelper::e($dCode) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
