<?php
/**
 * LitDesk — Modal Admin Literasi Informasi: Tambah Jadwal Kegiatan Baru
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal" id="modalCreateLit" tabindex="-1" role="dialog" aria-labelledby="modalCreateLitTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="lit_action" value="create_event">
                <input type="hidden" name="has_reg_settings" value="1">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalCreateLitTitle">Tambah Jadwal Kegiatan Literasi / Orientasi</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body">
                    <div class="litdesk-form-section-title">1. Informasi Kegiatan</div>
                    <div class="form-row">
                        <div class="form-group col-md-7">
                            <label class="small font-weight-bold" for="crtLitJudul">Judul Kegiatan <span class="text-danger">*</span></label>
                            <input type="text" name="judul_kegiatan" id="crtLitJudul" class="form-control" required maxlength="200" placeholder="Contoh: Kelas Mendeley & Strategi Pencarian PubMed">
                        </div>
                        <div class="form-group col-md-5">
                            <label class="small font-weight-bold" for="crtLitProg">Kategori Program <span class="text-danger">*</span></label>
                            <select name="kategori_program" id="crtLitProg" class="form-control">
                                <?php foreach ($litPrograms as $pCode => $pMeta): ?>
                                    <option value="<?= InputHelper::e($pCode) ?>"><?= InputHelper::e($pMeta['singkat']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="litdesk-form-section-title">2. Jadwal &amp; Lokasi</div>
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold" for="crtLitTgl">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_pelaksanaan" id="crtLitTgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold" for="crtLitJam">Jam</label>
                            <input type="text" name="jam_pelaksanaan" id="crtLitJam" class="form-control" value="09:00 - 11:00 WIB">
                        </div>
                        <div class="form-group col-md-2">
                            <label class="small font-weight-bold" for="crtLitMetode">Metode</label>
                            <select name="metode" id="crtLitMetode" class="form-control">
                                <option value="Luring">Luring</option>
                                <option value="Daring">Daring</option>
                                <option value="Hybrid">Hybrid</option>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="crtLitLokasi">Ruangan / Tautan Pertemuan</label>
                            <input type="text" name="lokasi_atau_link" id="crtLitLokasi" class="form-control" placeholder="Aula / Ruang Kelas / Tautan Zoom">
                        </div>
                    </div>

                    <div class="litdesk-form-section-title">3. Sasaran &amp; Penanda Khusus</div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="crtLitProdi">Target <?= InputHelper::e($unitLbl) ?></label>
                            <select name="kode_prodi_target" id="crtLitProdi" class="form-control">
                                <option value="SEMUA">Semua <?= InputHelper::e($unitLbl) ?></option>
                                <?php foreach ($departments as $code => $dept): ?>
                                    <option value="<?= InputHelper::e($code) ?>"><?= InputHelper::e($dept['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="crtLitSasaran">Sasaran Peserta</label>
                            <input type="text" name="sasaran_peserta" id="crtLitSasaran" class="form-control" value="Mahasiswa & Dosen">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="crtLitNara">Narasumber <span class="text-danger">*</span></label>
                            <input type="text" name="narasumber" id="crtLitNara" class="form-control" value="<?= InputHelper::e($litdeskAdminUser['realname']) ?>" required>
                        </div>
                    </div>

                    <div class="form-row align-items-center">
                        <div class="form-group col-md-5 mb-2">
                            <label class="small font-weight-bold" for="crtLitStatus">Status Publikasi</label>
                            <select name="status_kegiatan" id="crtLitStatus" class="form-control">
                                <option value="TERPUBLIKASI">Terpublikasi (Buka Pendaftaran/OPAC)</option>
                                <option value="DIRENCANAKAN">Draf / Direncanakan</option>
                                <option value="TERLAKSANA">Sudah Terlaksana</option>
                            </select>
                        </div>
                        <div class="form-group col-md-7 mb-2 pt-3">
                            <label class="mb-1 d-block small litdesk-cursor-pointer" for="crtLitWajib">
                                <input type="checkbox" name="wajib_daftar" id="crtLitWajib" value="1" checked>
                                <strong>Wajib mendaftar sebelum mengisi presensi</strong>
                            </label>
                            <label class="mb-0 d-block small litdesk-cursor-pointer" for="crtLitOri">
                                <input type="checkbox" name="is_orientasi_maba" id="crtLitOri" value="1"> Termasuk Orientasi Mahasiswa Baru
                            </label>
                        </div>
                    </div>

                    <div class="litdesk-form-section-title mt-2">4. Kuota, Batas Pendaftaran &amp; Jendela Presensi (Opsional)</div>
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold" for="crtLitKuota">Kuota Peserta</label>
                            <input type="number" name="kuota_peserta" id="crtLitKuota" class="form-control" min="0" max="65000" value="0" placeholder="0 = tanpa batas">
                            <small class="text-muted">0 = tanpa batas</small>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="crtLitBatas">Batas Pendaftaran</label>
                            <input type="datetime-local" name="batas_pendaftaran" id="crtLitBatas" class="form-control">
                        </div>
                        <div class="form-group col-md-2">
                            <label class="small font-weight-bold" for="crtLitJm">Jam Mulai</label>
                            <input type="time" name="jam_mulai" id="crtLitJm" class="form-control">
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold" for="crtLitMp">Jendela Presensi</label>
                            <select name="mode_presensi" id="crtLitMp" class="form-control">
                                <option value="OTOMATIS_HARI_H">Otomatis Hari-H</option>
                                <option value="BUKA">Buka Sekarang</option>
                                <option value="TUTUP">Tutup</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mt-2 mb-0">
                        <label class="small font-weight-bold" for="crtLitPdf">Unggah PDF Bahan Ajar / Materi Kelas <small class="text-muted">(opsional, PDF maks. 10 MB)</small></label>
                        <input type="file" name="file_bahan_ajar" id="crtLitPdf" accept=".pdf,application/pdf" class="form-control-file">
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
