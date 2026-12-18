<?php
/**
 * LitDesk — Modal Admin Literasi Informasi: Pendaftar & Presensi Digital (Muat AJAX + Ekspor CSV — 5A)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal" id="modalAttendeesLit" tabindex="-1" role="dialog" aria-labelledby="modalAttendeesLitTitle" aria-hidden="true"
     data-csrf="<?= InputHelper::e($csrfToken) ?>"
     data-post-url="<?= InputHelper::e($selfUrl) ?>">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalAttendeesLitTitle">Pendaftar &amp; Presensi: <span id="attLitJudul"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body p-0">
                <div id="litAttModalAlert" class="px-3 pt-2" aria-live="polite"></div>

                <?php if ($can_write): ?>
                    <div class="p-3 bg-light border-bottom">
                        <div class="litdesk-form-section-title">Tambah Pendaftar / Peserta Manual (Sinkron Anggota SLiMS)</div>
                        <form method="post" action="<?= InputHelper::e($selfUrl) ?>">
                            <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                            <input type="hidden" name="lit_action" value="add_attendee_manual">
                            <input type="hidden" name="id_kegiatan" id="litAttKegId" value="">
                            <div class="form-row">
                                <div class="form-group col-md-4 mb-2 litdesk-ac-wrap">
                                    <label class="small font-weight-bold" for="litAttMemberId"><?= InputHelper::e($memberIdLbl) ?> <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="member_id" id="litAttMemberId" class="form-control" required maxlength="30" autocomplete="off" placeholder="Ketik nomor anggota atau nama...">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary" id="btnLitAttLookup">Cari</button>
                                        </div>
                                    </div>
                                    <div id="litAttMemberMenu" class="litdesk-ac-menu"></div>
                                </div>
                                <div class="form-group col-md-4 mb-2">
                                    <label class="small font-weight-bold" for="litAttNama">Nama Peserta <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_peserta" id="litAttNama" class="form-control form-control-sm" required maxlength="120" placeholder="Terisi otomatis atau ketik manual">
                                </div>
                                <div class="form-group col-md-4 mb-2">
                                    <label class="small font-weight-bold" for="litAttAddMode">Mode Penambahan</label>
                                    <select name="add_mode" id="litAttAddMode" class="form-control form-control-sm">
                                        <option value="register_and_attend">Daftar &amp; Langsung Hadir (Walk-in)</option>
                                        <option value="register_only">Daftarkan Saja (Status Terdaftar)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-row align-items-end">
                                <div class="form-group col-md-3 mb-0">
                                    <label class="small font-weight-bold" for="litAttPeran">Peran</label>
                                    <select name="peran" id="litAttPeran" class="form-control form-control-sm">
                                        <?php foreach ($validRoles as $r): ?>
                                            <option value="<?= InputHelper::e($r) ?>"><?= InputHelper::e($r) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group col-md-4 mb-0">
                                    <label class="small font-weight-bold" for="litAttProdi"><?= InputHelper::e($unitLbl) ?></label>
                                    <select name="kode_prodi" id="litAttProdi" class="form-control form-control-sm">
                                        <?php foreach ($departments as $code => $dept): ?>
                                            <option value="<?= InputHelper::e($code) ?>"><?= InputHelper::e($dept['nama']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group col-md-3 mb-0">
                                    <label class="small font-weight-bold" for="litAttSkor">Kepuasan (1&ndash;4)</label>
                                    <select name="tingkat_kepuasan" id="litAttSkor" class="form-control form-control-sm">
                                        <option value="4" selected>4 - Sangat Bermanfaat</option>
                                        <option value="3">3 - Bermanfaat</option>
                                        <option value="2">2 - Cukup</option>
                                        <option value="1">1 - Kurang</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-2 mb-0">
                                    <button type="submit" class="btn btn-sm btn-litdesk-primary btn-block">+ Tambah</button>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center flex-wrap px-3 py-2 border-bottom litdesk-gap-sm">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Filter status peserta">
                        <button type="button" class="btn btn-outline-secondary active js-lit-att-filter" data-status="">Semua</button>
                        <button type="button" class="btn btn-outline-secondary js-lit-att-filter" data-status="TERDAFTAR">Terdaftar</button>
                        <button type="button" class="btn btn-outline-secondary js-lit-att-filter" data-status="HADIR">Hadir</button>
                        <button type="button" class="btn btn-outline-secondary js-lit-att-filter" data-status="BATAL">Batal</button>
                    </div>
                    <a href="#" id="btnLitAttCsv" class="btn btn-sm btn-outline-secondary notAJAX">Ekspor CSV Peserta</a>
                </div>

                <div class="table-responsive litdesk-scroll-md">
                    <table class="s-table table table-bordered table-striped litdesk-table">
                        <thead>
                            <tr>
                                <th>Peserta</th>
                                <th><?= InputHelper::e($unitLbl) ?> / Peran</th>
                                <th>Status</th>
                                <th>Kepuasan &amp; Catatan</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="attLitBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
