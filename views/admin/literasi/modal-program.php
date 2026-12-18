<?php
/**
 * LitDesk — Modal Admin Literasi Informasi: Tambah / Ubah Program & Bahan Ajar PDF
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal" id="modalEditLitProg" tabindex="-1" role="dialog" aria-labelledby="lpModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="lit_action" value="save_lit_program">

                <div class="modal-header">
                    <h5 class="modal-title" id="lpModalTitle">Ubah Kategori Program Literasi &amp; Bahan Ajar</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold" for="lpKode">Kode Program <span class="text-danger">*</span></label>
                            <input type="text" name="prog_kode" id="lpKode" class="form-control" required maxlength="20" placeholder="LIT-PROG-D">
                        </div>
                        <div class="form-group col-md-5">
                            <label class="small font-weight-bold" for="lpNama">Nama Lengkap Program <span class="text-danger">*</span></label>
                            <input type="text" name="prog_nama" id="lpNama" class="form-control" required maxlength="180">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="lpSingkat">Nama Singkat</label>
                            <input type="text" name="prog_singkat" id="lpSingkat" class="form-control" maxlength="100">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold" for="lpDeskripsi">Penjelasan / Deskripsi Program</label>
                        <textarea name="prog_deskripsi" id="lpDeskripsi" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold" for="lpTargetJurusan">Target <?= InputHelper::e($unitLbl) ?> Bawaan</label>
                        <select name="prog_target_jurusan" id="lpTargetJurusan" class="form-control">
                            <option value="SEMUA">Semua <?= InputHelper::e($unitLbl) ?></option>
                            <?php foreach ($departments as $dCode => $dept): ?>
                                <option value="<?= InputHelper::e($dCode) ?>"><?= InputHelper::e($dept['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="border-top pt-3">
                        <div class="litdesk-form-section-title">Bahan Ajar / Modul PDF (Opsional — Maks. 10 MB)</div>
                        <div class="form-row">
                            <div class="form-group col-md-6 mb-2">
                                <label class="small font-weight-bold" for="lpPdfLabel">Label Tombol Unduh PDF</label>
                                <input type="text" name="prog_pdf_label" id="lpPdfLabel" class="form-control" maxlength="120" placeholder="Contoh: Modul Literasi Program A (PDF)">
                            </div>
                            <div class="form-group col-md-6 mb-2">
                                <label class="small font-weight-bold" for="lpPdfFile">Unggah Berkas PDF Bahan Ajar</label>
                                <input type="file" name="prog_pdf_file" id="lpPdfFile" accept=".pdf,application/pdf" class="form-control-file">
                            </div>
                        </div>
                        <div id="lpCurrentPdfWrap" class="small text-muted d-none">
                            Berkas tersimpan: <code id="lpCurrentPdfName"></code>
                            <label class="ml-3 text-danger mb-0 litdesk-cursor-pointer" for="lpRemovePdf">
                                <input type="checkbox" name="prog_remove_pdf" id="lpRemovePdf" value="1"> Hapus PDF saat ini
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-litdesk-primary">Simpan Program &amp; Bahan Ajar</button>
                </div>
            </form>
        </div>
    </div>
</div>
