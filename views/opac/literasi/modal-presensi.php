<?php
/**
 * LitDesk — View OPAC: Modal Presensi Kelas Literasi Informasi
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal" id="modalLitPresensi" tabindex="-1" role="dialog" aria-labelledby="modalLitPresensiTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalLitPresensiTitle">Presensi Kelas Literasi</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="litdesk-selected-summary mb-3">
                    <div class="small text-muted" id="modalLitTanggal"></div>
                    <strong id="modalLitJudul"></strong>
                </div>

                <?php if ($reqMemLit && !$verifiedMember): ?>
                    <div id="litdeskLoginRequiredLit" class="p-3 bg-light border rounded">
                        <div class="font-weight-bold small mb-2">Masuk Area Anggota Diperlukan</div>
                        <p class="small text-muted mb-3">
                            Untuk mendaftar atau mengisi presensi kelas Literasi Informasi, silakan masuk terlebih dahulu menggunakan akun Area Anggota perpustakaan Anda.
                        </p>
                        <a href="<?= InputHelper::e($memberLoginUrl) ?>" class="btn btn-sm litdesk-btn-primary btn-block">
                            Masuk ke Area Anggota &rarr;
                        </a>
                        <p class="small text-muted mt-3 mb-0">
                            Belum punya kata sandi? Hubungi meja sirkulasi perpustakaan untuk aktivasi atau pengaturan kata sandi akun Area Anggota Anda.
                        </p>
                    </div>
                <?php endif; ?>

                <div class="js-member-form-wrap <?= (!$reqMemLit || $verifiedMember) ? '' : 'd-none' ?>">
                    <?php if ($verifiedMember): ?>
                        <div class="litdesk-verified-box d-flex justify-content-between align-items-start flex-wrap litdesk-gap-sm">
                            <div class="small">
                                <strong class="js-ver-name"><?= InputHelper::e($verifiedMember['member_name'] ?? '') ?></strong>
                                (<code class="js-ver-mid"><?= InputHelper::e($verifiedMember['member_id'] ?? '') ?></code>)<br>
                                <span class="text-muted js-ver-meta"><?= InputHelper::e(($verifiedMember['peran'] ?? '') . ' · ' . ($verifiedMember['nama_prodi'] ?? '')) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= InputHelper::e($selfUrl . '&tab=literasi') ?>" class="litdesk-ajax-form" data-form-type="presensi">
                        <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                        <input type="hidden" name="litdesk_action" value="submit_presensi">
                        <input type="hidden" name="id_kegiatan" id="selectIdKegiatan" value="">

                        <?php if (!$reqMemLit && !$verifiedMember): ?>
                            <div class="alert alert-light border small py-2 px-3 mb-3" id="litdeskGuestNoticeLit">
                                <div>Anda mengisi sebagai pengunjung umum (riwayat tidak ditautkan ke Area Anggota).</div>
                                <a href="<?= InputHelper::e($memberLoginUrl) ?>" class="font-weight-bold d-inline-block mt-1">Sudah punya akun? Masuk Area Anggota &rarr;</a>
                            </div>
                            <div class="form-group">
                                <label class="small font-weight-bold" for="litGuestNama">Nama Peserta <span class="text-danger">*</span></label>
                                <input type="text" id="litGuestNama" name="nama_peserta" class="form-control" required maxlength="120">
                            </div>
                            <div class="form-row">
                                <div class="form-group col-6">
                                    <label class="small font-weight-bold" for="litGuestPeran">Peran</label>
                                    <select id="litGuestPeran" name="peran" class="form-control">
                                        <?php foreach ($validRoles as $vr): ?>
                                            <option value="<?= InputHelper::e($vr) ?>" <?= $vr === 'Umum' ? 'selected' : '' ?>><?= InputHelper::e($vr) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group col-6">
                                    <label class="small font-weight-bold" for="litGuestProdi"><?= InputHelper::e($unitLabel) ?></label>
                                    <select id="litGuestProdi" name="kode_prodi" class="form-control">
                                        <?php foreach ($departments as $dCode => $dMeta): ?>
                                            <option value="<?= InputHelper::e($dCode) ?>" <?= $dCode === 'EKSTERNAL' ? 'selected' : '' ?>><?= InputHelper::e($dMeta['nama']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="member_id" class="js-hidden-mid" value="<?= InputHelper::e($verifiedMember['member_id'] ?? '') ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="small font-weight-bold" for="litKepuasanSelect">Penilaian Materi <span class="text-danger">*</span></label>
                            <select id="litKepuasanSelect" name="tingkat_kepuasan" class="form-control" required>
                                <option value="4">Sangat Bermanfaat (4)</option>
                                <option value="3">Bermanfaat (3)</option>
                                <option value="2">Cukup (2)</option>
                                <option value="1">Kurang (1)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="small font-weight-bold" for="litUmpanBalik">Kesan / Usulan Materi <span class="text-muted font-weight-normal">(opsional)</span></label>
                            <textarea id="litUmpanBalik" name="umpan_balik" class="form-control" rows="2" maxlength="1000" placeholder="Topik pelatihan yang ingin diadakan selanjutnya..."></textarea>
                        </div>

                        <button type="submit" class="btn litdesk-btn-primary btn-block">Simpan Presensi</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
