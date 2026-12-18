<?php
/**
 * LitDesk — View Admin Reference Desk: Modal Catat Layanan Tatap Muka
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal litdesk-modal-compact" id="modalQuickRef" tabindex="-1" role="dialog" aria-labelledby="modalQuickRefTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="ref_action" value="quick_log">
                <input type="hidden" name="kanal" value="Luring">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalQuickRefTitle">Catat Layanan Tatap Muka</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body">
                    <div class="litdesk-form-section-title">Data Pemustaka</div>
                    <div class="form-row">
                        <div class="form-group col-md-6 litdesk-ac-wrap">
                            <label class="small font-weight-bold" for="refMemberId">Cari Anggota SLiMS</label>
                            <div class="input-group">
                                <input type="text" name="member_id" id="refMemberId" class="form-control" maxlength="30" autocomplete="off" placeholder="Ketik <?= InputHelper::e($memberIdLbl) ?> atau nama...">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary" id="btnRefLookupMember">Cari</button>
                                </div>
                            </div>
                            <div id="refMemberMenu" class="litdesk-ac-menu"></div>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="refNama">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama_pemustaka" id="refNama" class="form-control" required maxlength="120" placeholder="Terisi otomatis atau ketik manual">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label class="small font-weight-bold" for="refPeran">Peran</label>
                            <select name="peran" id="refPeran" class="form-control">
                                <?php foreach ($validRoles as $r): ?>
                                    <option value="<?= InputHelper::e($r) ?>"><?= InputHelper::e($r) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-7">
                            <label class="small font-weight-bold" for="refProdi"><?= InputHelper::e($unitLbl) ?></label>
                            <select name="kode_prodi" id="refProdi" class="form-control">
                                <?php foreach ($departments as $code => $dept): ?>
                                    <option value="<?= InputHelper::e($code) ?>"><?= InputHelper::e($dept['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="litdesk-form-section-title mt-2">Detail Interaksi</div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="refSub">Kategori Bimbingan</label>
                            <select name="jenis_sublayanan" id="refSub" class="form-control">
                                <?php foreach ($refServices as $rCode => $rMeta): ?>
                                    <option value="<?= InputHelper::e($rCode) ?>" data-durasi="<?= (int)$rMeta['durasi_menit'] ?>">
                                        <?= InputHelper::e($rMeta['singkat'] . ' (' . $rMeta['rentang_durasi'] . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6 litdesk-ac-wrap">
                            <label class="small font-weight-bold" for="refBiblioSearch">Tautkan Buku Katalog <span class="text-muted font-weight-normal">(opsional)</span></label>
                            <input type="hidden" name="biblio_id" id="refBiblioId" value="">
                            <input type="text" id="refBiblioSearch" class="form-control" autocomplete="off" placeholder="Ketik judul atau nomor panggil...">
                            <div id="refBiblioMenu" class="litdesk-ac-menu"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6 mb-2">
                            <label class="small font-weight-bold" for="refQuickTopik">Pertanyaan <span class="text-danger">*</span></label>
                            <textarea id="refQuickTopik" name="topik_pertanyaan" class="form-control" rows="3" required placeholder="Ringkasan informasi atau koleksi yang dicari..."></textarea>
                        </div>
                        <div class="form-group col-md-6 mb-2">
                            <label class="small font-weight-bold" for="refQuickJawab">Jawaban / Lokasi Rak</label>
                            <textarea id="refQuickJawab" name="sumber_direkomendasikan" class="form-control" rows="3" placeholder="Nomor panggil rak, kata kunci OPAC, atau sumber rujukan..."></textarea>
                        </div>
                    </div>

                    <button type="button" class="litdesk-toggle-extra-btn js-litdesk-toggle-extra"
                            data-target="#refExtraFields" aria-expanded="false" aria-controls="refExtraFields"
                            data-label-closed="+ Opsi tambahan (Kontak & Durasi)"
                            data-label-open="- Sembunyikan opsi tambahan (Kontak & Durasi)">
                        + Opsi tambahan (Kontak &amp; Durasi)
                    </button>

                    <div id="refExtraFields" class="form-row mt-2 pt-2 border-top d-none">
                        <div class="form-group col-md-8 mb-0">
                            <label class="small font-weight-bold" for="refKontak">Kontak <span class="text-muted font-weight-normal">(opsional)</span></label>
                            <input type="text" name="kontak" id="refKontak" class="form-control" maxlength="100" placeholder="No. WA atau email">
                        </div>
                        <div class="form-group col-md-4 mb-0">
                            <label class="small font-weight-bold" for="refDurasi">Durasi (menit)</label>
                            <input type="number" name="durasi_menit" id="refDurasi" class="form-control" value="5" min="1" max="180">
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-litdesk-primary">Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>
</div>
