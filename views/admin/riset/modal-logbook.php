<?php
/**
 * LitDesk — Modal Admin Konsultasi Riset: Logbook Sesi, Presensi & Bukti Fisik
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal" id="modalLogbookRiset" tabindex="-1" role="dialog" aria-labelledby="modalLogbookRisetTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="riset_action" value="save_logbook">
                <input type="hidden" name="id_sesi" id="lbIdSesi" value="">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalLogbookRisetTitle">Logbook &amp; Kehadiran Sesi <code id="lbSesiCode"></code></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body">
                    <div class="small text-muted mb-2" id="lbSesiTitle"></div>

                    <div class="litdesk-form-section-title">1. Daftar Hadir Peserta &amp; Tahapan Bimbingan</div>
                    <div id="lbParticipantsBox" class="p-2 bg-light border rounded mb-2"></div>

                    <div class="mb-3">
                        <span class="small font-weight-bold mr-2">Tahapan Pendampingan Terlaksana:</span>
                        <?php foreach (['Fase I', 'Fase II', 'Fase III'] as $idx => $f): ?>
                            <label class="mr-3 mb-0 small litdesk-cursor-pointer" for="lbFase<?= $idx ?>">
                                <input type="checkbox" name="fase_selesai[]" id="lbFase<?= $idx ?>" class="js-lb-fase" value="<?= InputHelper::e($f) ?>"> <?= InputHelper::e($f) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="litdesk-form-section-title">2. Ringkasan Konsultasi &amp; Bukti Pelaksanaan</div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="lbRingkasan">Ringkasan Masalah Riset Peserta</label>
                            <textarea name="ringkasan_masalah" id="lbRingkasan" class="form-control" rows="3" placeholder="Kendala literatur atau riset yang dibahas..."></textarea>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="lbSaran">Saran Kunci &amp; Strategi Pustakawan</label>
                            <textarea name="saran_kunci" id="lbSaran" class="form-control" rows="3" placeholder="Basis data, kata kunci, atau tindak lanjut yang disarankan..."></textarea>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="lbTl">Rekomendasi Tindak Lanjut</label>
                            <select name="tindak_lanjut" id="lbTl" class="form-control">
                                <option value="SELESAI">Selesai</option>
                                <option value="SESI_INDIVIDUAL">Perlu Sesi Individual Lanjutan</option>
                                <option value="RUJUK_DOSEN_PEMBIMBING">Rujuk ke Dosen Pembimbing</option>
                                <option value="MENUNGGU">Menunggu</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="lbStatus">Status Sesi</label>
                            <select name="status_sesi" id="lbStatus" class="form-control">
                                <option value="SELESAI">Selesai Dilaksanakan</option>
                                <option value="TERJADWAL">Masih Terjadwal</option>
                                <option value="BATAL">Dibatalkan</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6 mb-0">
                            <label class="small font-weight-bold" for="lbLink">Tautan Google Drive Bukti <small class="text-muted">(opsional)</small></label>
                            <input type="url" name="link_bukti" id="lbLink" class="form-control" placeholder="https://drive.google.com/...">
                        </div>
                        <div class="form-group col-md-6 mb-0">
                            <label class="small font-weight-bold" for="lbFileBukti">Unggah Foto / Daftar Hadir (PDF/JPG/PNG, maks. 5 MB)</label>
                            <input type="file" name="file_bukti" id="lbFileBukti" accept=".pdf,.jpg,.jpeg,.png" class="form-control-file">
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
                    <?php if ($can_write): ?>
                        <button type="submit" class="btn btn-litdesk-primary">Simpan Logbook &amp; Bukti</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>
