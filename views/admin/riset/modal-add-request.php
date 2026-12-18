<?php
/**
 * LitDesk — Modal Admin Konsultasi Riset: Tambah Pendaftar Manual
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal litdesk-modal-compact" id="modalAddRisetReq" tabindex="-1" role="dialog" aria-labelledby="modalAddRisetReqTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="riset_action" value="add_request">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalAddRisetReqTitle">Tambah Pendaftar Konsultasi Riset</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-6 litdesk-ac-wrap">
                            <label class="small font-weight-bold" for="risMemberId"><?= InputHelper::e($memberIdLbl) ?> <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" name="member_id" id="risMemberId" class="form-control" required maxlength="30" autocomplete="off" placeholder="Ketik nomor anggota atau nama...">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary" id="btnRisLookupMember">Cari</button>
                                </div>
                            </div>
                            <div id="risMemberMenu" class="litdesk-ac-menu"></div>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="risNama">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama_pemustaka" id="risNama" class="form-control" required maxlength="120">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="risPeran">Peran</label>
                            <select name="peran" id="risPeran" class="form-control">
                                <?php foreach ($validRoles as $r): ?>
                                    <option value="<?= InputHelper::e($r) ?>"><?= InputHelper::e($r) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="risProdi"><?= InputHelper::e($unitLbl) ?></label>
                            <select name="kode_prodi" id="risProdi" class="form-control">
                                <?php foreach ($departments as $code => $dept): ?>
                                    <option value="<?= InputHelper::e($code) ?>"><?= InputHelper::e($dept['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="risKontak">Kontak WA / Email</label>
                            <input type="text" name="kontak" id="risKontak" class="form-control" maxlength="100">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold" for="risJenis">Topik Konsultasi Riset <span class="text-danger">*</span></label>
                        <select name="jenis_konsultasi" id="risJenis" class="form-control">
                            <?php foreach ($researchServices as $krCode => $krMeta): ?>
                                <?php if (!in_array($krCode, $activeKrCodes, true)) continue; ?>
                                <option value="<?= InputHelper::e($krCode) ?>"><?= InputHelper::e($krCode . ' — ' . $krMeta['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label class="small font-weight-bold" for="risTopik">Rencana Topik Riset &amp; Kebutuhan <span class="text-danger">*</span></label>
                        <textarea name="topik_riset" id="risTopik" class="form-control" rows="3" required placeholder="Jelaskan rencana KTI, skripsi, atau publikasi dan kendala utama..."></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-litdesk-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
