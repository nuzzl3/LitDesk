<?php
/**
 * LitDesk — Modal Admin Literasi Informasi: Evaluasi & Bukti Kegiatan
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal litdesk-modal-compact" id="modalEditLit" tabindex="-1" role="dialog" aria-labelledby="modalEditLitTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="lit_action" value="update_event">
                <input type="hidden" name="has_reg_settings" value="1">
                <input type="hidden" name="id_kegiatan" id="edLitId" value="">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditLitTitle">Evaluasi &amp; Bukti Kegiatan <code id="edLitCode"></code></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body">
                    <div class="font-weight-bold mb-3" id="edLitJudul"></div>

                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label class="small font-weight-bold" for="edLitStatus">Status Pelaksanaan</label>
                            <select name="status_kegiatan" id="edLitStatus" class="form-control">
                                <option value="TERLAKSANA">Terlaksana</option>
                                <option value="TERPUBLIKASI">Terpublikasi (Presensi Buka)</option>
                                <option value="DIRENCANAKAN">Direncanakan</option>
                                <option value="BATAL">Dibatalkan</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold" for="edLitHadir">Total Peserta Hadir</label>
                            <input type="number" name="jumlah_peserta_hadir" id="edLitHadir" class="form-control" min="0" value="0">
                        </div>
                        <div class="form-group col-md-4 pt-3">
                            <label class="mb-1 d-block small litdesk-cursor-pointer" for="edLitWajib">
                                <input type="checkbox" name="wajib_daftar" id="edLitWajib" value="1"> Wajib Daftar
                            </label>
                            <label class="mb-0 d-block small litdesk-cursor-pointer" for="edLitOri">
                                <input type="checkbox" name="is_orientasi_maba" id="edLitOri" value="1"> Orientasi Maba
                            </label>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold" for="edLitKuota">Kuota (0=bebas)</label>
                            <input type="number" name="kuota_peserta" id="edLitKuota" class="form-control form-control-sm" min="0" max="65000" value="0">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="edLitBatas">Batas Daftar</label>
                            <input type="datetime-local" name="batas_pendaftaran" id="edLitBatas" class="form-control form-control-sm">
                        </div>
                        <div class="form-group col-md-2">
                            <label class="small font-weight-bold" for="edLitJm">Jam Mulai</label>
                            <input type="time" name="jam_mulai" id="edLitJm" class="form-control form-control-sm">
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold" for="edLitMp">Presensi</label>
                            <select name="mode_presensi" id="edLitMp" class="form-control form-control-sm">
                                <option value="OTOMATIS_HARI_H">Otomatis Hari-H</option>
                                <option value="BUKA">Buka Sekarang</option>
                                <option value="TUTUP">Tutup</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold" for="edLitEval">Ringkasan Evaluasi Kegiatan</label>
                        <textarea name="ringkasan_evaluasi" id="edLitEval" class="form-control" rows="3" placeholder="Tuliskan hasil pelaksanaan, antusiasme peserta, dan catatan perbaikan..."></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="edLitLh">Tautan Daftar Hadir <span class="text-muted font-weight-normal">(opsional)</span></label>
                            <input type="url" name="link_daftar_hadir" id="edLitLh" class="form-control" placeholder="https://docs.google.com/...">
                        </div>
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="edLitLb">Tautan Materi / Foto <span class="text-muted font-weight-normal">(opsional)</span></label>
                            <input type="url" name="link_dokumen_bukti" id="edLitLb" class="form-control" placeholder="https://drive.google.com/...">
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label class="small font-weight-bold" for="edLitBukti">Unggah Berkas Bukti (PDF/JPG/PNG, maks. 5 MB)</label>
                        <input type="file" name="file_bukti" id="edLitBukti" accept=".pdf,.jpg,.jpeg,.png" class="form-control-file">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
                    <?php if ($can_write): ?>
                        <button type="submit" class="btn btn-litdesk-primary">Simpan</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>
