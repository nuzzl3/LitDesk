<?php
/**
 * LitDesk — View Admin Reference Desk: Modal Detail & Balas Tiket
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal litdesk-modal-compact" id="modalRespondRef" tabindex="-1" role="dialog" aria-labelledby="modalRespondRefTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="ref_action" value="respond_ticket">
                <input type="hidden" name="log_id" id="respLogId" value="">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalRespondRefTitle">Tiket Referensi <code id="respTiketCode"></code></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body">
                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="font-weight-bold" id="respPemustaka"></div>
                        <div class="small text-muted mb-2" id="respInfo"></div>
                        <div id="respPertanyaan" class="litdesk-preline"></div>
                        <div id="respKonfirmasiWrap" class="mt-2 pt-2 border-top text-success small d-none">
                            <strong>Tanggapan Pemustaka:</strong>
                            <div id="respKonfirmasiText" class="litdesk-preline"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold" for="respJawaban">Jawaban Pustakawan &amp; Rekomendasi Sumber <span class="text-danger">*</span></label>
                        <textarea name="sumber_direkomendasikan" id="respJawaban" class="form-control" rows="4" required placeholder="Tuliskan jawaban, lokasi rak, atau panduan penelusuran untuk pemustaka..."></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6 litdesk-ac-wrap mb-0">
                            <label class="small font-weight-bold" for="respBiblioSearch">Rekomendasikan Buku Katalog <span class="text-muted font-weight-normal">(opsional)</span></label>
                            <input type="hidden" name="biblio_id" id="respBiblioId" value="">
                            <input type="text" id="respBiblioSearch" class="form-control" autocomplete="off" placeholder="Ketik judul buku / ID Biblio...">
                            <div id="respBiblioMenu" class="litdesk-ac-menu"></div>
                        </div>
                        <div class="form-group col-md-3 mb-0">
                            <label class="small font-weight-bold" for="respDurasi">Durasi (menit)</label>
                            <input type="number" name="durasi_menit" id="respDurasi" class="form-control" value="10" min="1" max="180">
                        </div>
                        <div class="form-group col-md-3 mb-0">
                            <label class="small font-weight-bold" for="respStatus">Status</label>
                            <select name="status_layanan" id="respStatus" class="form-control">
                                <option value="DIPROSES">Diproses</option>
                                <option value="DIJAWAB">Dijawab</option>
                                <option value="SELESAI">Selesai</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer d-flex justify-content-between align-items-center">
                    <div>
                        <?php if ($can_write): ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="btnEscalateFromDetail">
                                Rujuk ke Konsultasi Riset
                            </button>
                        <?php endif; ?>
                    </div>
                    <div>
                        <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
                        <?php if ($can_write): ?>
                            <button type="submit" class="btn btn-litdesk-primary ml-1">Simpan Jawaban</button>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
