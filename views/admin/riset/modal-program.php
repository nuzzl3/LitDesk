<?php
/**
 * LitDesk — Modal Admin Konsultasi Riset: Tambah / Ubah Program & Bahan Ajar PDF
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal" id="modalEditKrProg" tabindex="-1" role="dialog" aria-labelledby="krModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="riset_action" value="save_research_program">

                <div class="modal-header">
                    <h5 class="modal-title" id="krModalTitle">Ubah Program Konsultasi Riset &amp; Bahan Ajar PDF</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold" for="krKode">Kode Program <span class="text-danger">*</span></label>
                            <input type="text" name="prog_kode" id="krKode" class="form-control" required maxlength="15" placeholder="KR-08">
                        </div>
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="krNama">Nama Lengkap Program <span class="text-danger">*</span></label>
                            <input type="text" name="prog_nama" id="krNama" class="form-control" required maxlength="160">
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold" for="krSingkat">Nama Singkat</label>
                            <input type="text" name="prog_singkat" id="krSingkat" class="form-control" maxlength="80">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold" for="krDeskripsi">Penjelasan / Deskripsi Program (tampil ke pemustaka)</label>
                        <textarea name="prog_deskripsi" id="krDeskripsi" class="form-control" rows="3" placeholder="Jelaskan materi bimbingan, tahapan Fase I–III, dan manfaat program..."></textarea>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold" for="krBatasan">Batasan SOP / Catatan Layanan <small class="text-muted">(opsional)</small></label>
                        <input type="text" name="prog_batasan" id="krBatasan" class="form-control" maxlength="500" placeholder="Contoh: Membimbing strategi penelusuran, bukan menuliskan naskah.">
                    </div>

                    <div class="form-row align-items-center">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="krTargetJurusan">Target <?= InputHelper::e($unitLbl) ?></label>
                            <select name="prog_target_jurusan" id="krTargetJurusan" class="form-control">
                                <option value="SEMUA">Semua <?= InputHelper::e($unitLbl) ?></option>
                                <?php foreach ($departments as $dCode => $dept): ?>
                                    <option value="<?= InputHelper::e($dCode) ?>"><?= InputHelper::e($dept['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-2">
                            <label class="small font-weight-bold" for="krMinPeserta">Min. Peserta</label>
                            <input type="number" name="prog_min_peserta" id="krMinPeserta" class="form-control" value="<?= (int)$litdeskSettings['riset_min_quota'] ?>" min="1" max="50">
                        </div>
                        <div class="form-group col-md-2">
                            <label class="small font-weight-bold" for="krMaxPeserta">Maks. Peserta</label>
                            <input type="number" name="prog_max_peserta" id="krMaxPeserta" class="form-control" value="<?= (int)$litdeskSettings['riset_max_quota'] ?>" min="1" max="100">
                        </div>
                        <div class="form-group col-md-2">
                            <label class="small font-weight-bold" for="krDurasi">Durasi (mnt)</label>
                            <input type="number" name="prog_durasi" id="krDurasi" class="form-control" value="90" min="15" max="240">
                        </div>
                        <div class="form-group col-md-2 pt-3">
                            <label class="small mb-0 litdesk-cursor-pointer" for="krAktif">
                                <input type="checkbox" name="prog_aktif" id="krAktif" value="1" checked> <strong>Aktif</strong>
                            </label>
                        </div>
                    </div>

                    <div class="border-top pt-3 mt-1">
                        <div class="litdesk-form-section-title">Bahan Ajar / Modul PDF (Opsional — Maks. 10 MB)</div>
                        <div class="form-row">
                            <div class="form-group col-md-6 mb-2">
                                <label class="small font-weight-bold" for="krPdfLabel">Judul / Label Tombol Unduh PDF</label>
                                <input type="text" name="prog_pdf_label" id="krPdfLabel" class="form-control" maxlength="120" placeholder="Contoh: Modul Panduan Pencarian PubMed (PDF)">
                            </div>
                            <div class="form-group col-md-6 mb-2">
                                <label class="small font-weight-bold" for="krPdfFile">Unggah Berkas PDF Bahan Ajar</label>
                                <input type="file" name="prog_pdf_file" id="krPdfFile" accept=".pdf,application/pdf" class="form-control-file">
                            </div>
                        </div>
                        <div id="krCurrentPdfWrap" class="small text-muted d-none">
                            Berkas tersimpan saat ini: <code id="krCurrentPdfName"></code>
                            <label class="ml-3 text-danger mb-0 litdesk-cursor-pointer" for="krRemovePdf">
                                <input type="checkbox" name="prog_remove_pdf" id="krRemovePdf" value="1"> Hapus PDF saat ini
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
