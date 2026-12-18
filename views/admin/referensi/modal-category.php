<?php
/**
 * LitDesk — View Admin Reference Desk: Modal Tambah / Ubah Kategori Bantuan
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal" id="modalRefCat" tabindex="-1" role="dialog" aria-labelledby="refCatModalTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="ref_action" value="save_ref_category">
                <div class="modal-header">
                    <h5 class="modal-title" id="refCatModalTitle">Tambah / Ubah Kategori Reference Desk</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="rcKode">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="ref_kode" id="rcKode" class="form-control" required maxlength="20" placeholder="REF-04">
                        </div>
                        <div class="form-group col-md-8">
                            <label class="small font-weight-bold" for="rcSingkat">Nama Singkat</label>
                            <input type="text" name="ref_singkat" id="rcSingkat" class="form-control" maxlength="80">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="small font-weight-bold" for="rcNama">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="ref_nama" id="rcNama" class="form-control" required maxlength="160">
                    </div>
                    <div class="form-group">
                        <label class="small font-weight-bold" for="rcDeskripsi">Penjelasan Singkat</label>
                        <textarea name="ref_deskripsi" id="rcDeskripsi" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-row align-items-center">
                        <div class="form-group col-md-5 mb-0">
                            <label class="small font-weight-bold" for="rcDurasi">Estimasi Durasi (menit)</label>
                            <input type="number" name="ref_durasi" id="rcDurasi" class="form-control" value="10" min="1" max="180">
                        </div>
                        <div class="form-group col-md-7 mb-0 pt-3">
                            <label class="small mb-0 litdesk-cursor-pointer" for="rcAktif">
                                <input type="checkbox" name="ref_aktif" id="rcAktif" value="1" checked> <strong>Aktif di Portal Publik</strong>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-litdesk-primary">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>
