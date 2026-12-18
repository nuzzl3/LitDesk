<?php
/**
 * LitDesk — View OPAC: Reference Desk — Mode Buat Tiket ke Pustakawan
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div id="ref-mode-tanya"
     class="litdesk-pane-narrow <?= $refSubView === 'tanya' ? '' : 'd-none' ?>"
     role="tabpanel"
     aria-labelledby="btnSwitchTicketMode">
    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-head">Buat Tiket ke Pustakawan</div>
        <div class="litdesk-card__body litdesk-card-body">
            <!-- Kartu Sukses Tiket Baru (D-002 / SEC-01) -->
            <div id="litdeskTicketCreatedBox" class="litdesk-ticket-success-card <?= $createdTicketInfo ? '' : 'd-none' ?>" aria-live="polite">
                <div class="font-weight-bold text-success mb-2">&#10003; Tiket Pertanyaan Berhasil Dibuat</div>
                <div class="small mb-2">
                    Kode Tiket Anda:
                    <strong id="createdTicketCode" class="litdesk-ticket-code-accent"><?= InputHelper::e($createdTicketInfo['id_tiket'] ?? '') ?></strong>
                </div>
                <div class="small mb-2 <?= ($createdTicketInfo && !empty($createdTicketInfo['access_code'])) ? '' : 'd-none' ?>" id="createdTicketAccessWrap">
                    Kode Akses Tiket (6 karakter):
                    <code id="createdTicketAccessCode" class="litdesk-access-code-box"><?= InputHelper::e($createdTicketInfo['access_code'] ?? '') ?></code>
                </div>
                <div class="alert alert-warning py-2 px-3 small mb-2" id="createdTicketSaveNotice">
                    <strong>Penting — Simpan Kode Akses ini dengan aman!</strong> Kode Akses hanya ditampilkan <strong>satu kali ini</strong> dan tidak dapat dilihat ulang. Anda membutuhkannya bersama Kode Tiket untuk membuka status atau membalas tiket tanpa masuk Area Anggota (atau gunakan alamat email lengkap yang terdaftar).
                </div>
                <div class="small text-muted mb-2" id="createdTicketMailNote"><?= InputHelper::e($createdTicketInfo['email_status'] ?? '') ?></div>
                <div class="d-flex flex-wrap litdesk-gap-sm">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCopyTicketCredentials">
                        Salin Kode Tiket &amp; Akses
                    </button>
                    <button type="button" class="btn btn-sm litdesk-btn-primary" id="btnGoTrackCreated">
                        Cek Status Tiket &rarr;
                    </button>
                </div>
            </div>

            <?php if ($reqMemRef && !$verifiedMember): ?>
                <div id="litdeskLoginRequiredRef" class="p-3 bg-light border rounded mb-2">
                    <div class="font-weight-bold small mb-2">Masuk Area Anggota Diperlukan</div>
                    <p class="small text-muted mb-3">
                        Untuk membuat tiket pertanyaan ke pustakawan, silakan masuk terlebih dahulu menggunakan akun Area Anggota perpustakaan Anda.
                    </p>
                    <a href="<?= InputHelper::e($memberLoginUrl) ?>" class="btn btn-sm litdesk-btn-primary">
                        Masuk ke Area Anggota &rarr;
                    </a>
                    <p class="small text-muted mt-3 mb-0">
                        Belum punya kata sandi? Hubungi meja sirkulasi perpustakaan untuk aktivasi atau pengaturan kata sandi akun Area Anggota Anda.
                    </p>
                </div>
            <?php endif; ?>

            <div id="litdeskTicketFormWrap" class="<?= (!$reqMemRef || $verifiedMember) ? '' : 'd-none' ?>">
                <?php if ($verifiedMember): ?>
                    <div class="litdesk-verified-box d-flex justify-content-between align-items-start flex-wrap litdesk-gap-sm" id="refVerifiedInfoBox">
                        <div class="small">
                            <strong id="verMemberName"><?= InputHelper::e($verifiedMember['member_name'] ?? '') ?></strong>
                            (<code id="verMemberIdLabel"><?= InputHelper::e($verifiedMember['member_id'] ?? '') ?></code>)<br>
                            <span class="text-muted">
                                <span id="verMemberRoleProdi"><?= InputHelper::e(($verifiedMember['peran'] ?? '') . ' · ' . ($verifiedMember['nama_prodi'] ?? '')) ?></span>
                                &middot; Email:
                                <strong id="verMemberEmailLabel">
                                    <?= !empty($verifiedMember['member_email_masked']) ? InputHelper::e($verifiedMember['member_email_masked']) : 'Belum tercatat' ?>
                                </strong>
                            </span>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= InputHelper::e($selfUrl . '&tab=referensi&view=tanya') ?>" class="litdesk-ajax-form" data-form-type="referensi">
                    <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                    <input type="hidden" name="litdesk_action" value="submit_referensi">

                    <?php if (!$reqMemRef && !$verifiedMember): ?>
                        <div class="alert alert-light border small py-2 px-3 mb-3 d-flex justify-content-between align-items-center flex-wrap litdesk-gap-sm" id="litdeskGuestNoticeRef">
                            <span>Anda mengisi sebagai pengunjung umum (riwayat tidak ditautkan ke Area Anggota).</span>
                            <a href="<?= InputHelper::e($memberLoginUrl) ?>" class="font-weight-bold">Sudah punya akun? Masuk Area Anggota &rarr;</a>
                        </div>
                        <div class="form-group">
                            <label class="small font-weight-bold" for="refGuestNama">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" id="refGuestNama" name="nama_pemustaka" class="form-control" required maxlength="120" placeholder="Nama lengkap Anda">
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label class="small font-weight-bold" for="refGuestPeran">Peran</label>
                                <select id="refGuestPeran" name="peran" class="form-control">
                                    <?php foreach ($validRoles as $vr): ?>
                                        <option value="<?= InputHelper::e($vr) ?>" <?= $vr === 'Umum' ? 'selected' : '' ?>><?= InputHelper::e($vr) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small font-weight-bold" for="refGuestProdi"><?= InputHelper::e($unitLabel) ?></label>
                                <select id="refGuestProdi" name="kode_prodi" class="form-control">
                                    <?php foreach ($departments as $dCode => $dMeta): ?>
                                        <option value="<?= InputHelper::e($dCode) ?>" <?= $dCode === 'EKSTERNAL' ? 'selected' : '' ?>><?= InputHelper::e($dMeta['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small font-weight-bold" for="refGuestKontak">Email / No. HP <span class="text-danger">*</span></label>
                                <input type="text" id="refGuestKontak" name="kontak" class="form-control" required maxlength="100" placeholder="nama@kampus.ac.id / 0812...">
                            </div>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="member_id" id="ticketMemberIdHidden" value="<?= InputHelper::e($verifiedMember['member_id'] ?? '') ?>">
                        <div class="form-group <?= ($verifiedMember && !empty($verifiedMember['member_email'])) ? 'd-none' : '' ?>" id="ticketFallbackEmailWrap">
                            <label class="small font-weight-bold" for="ticketFallbackEmail">Email untuk Notifikasi Balasan <span class="text-muted font-weight-normal">(opsional)</span></label>
                            <input type="email" name="member_email_fallback" id="ticketFallbackEmail" class="form-control" maxlength="100" placeholder="nama@email.com">
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="small font-weight-bold" for="refSublayananSelect">Kebutuhan Bantuan</label>
                        <select id="refSublayananSelect" name="jenis_sublayanan" class="form-control">
                            <?php foreach ($refServices as $rCode => $rMeta): ?>
                                <?php if (empty($rMeta['aktif'])) continue; ?>
                                <option value="<?= InputHelper::e($rCode) ?>"><?= InputHelper::e($rMeta['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold" for="refTopikPertanyaan">Pertanyaan Anda <span class="text-danger">*</span></label>
                        <textarea id="refTopikPertanyaan" name="topik_pertanyaan" class="form-control" rows="4" required maxlength="2000"
                                  placeholder="Tuliskan judul buku, topik referensi yang dicari, atau kendala Anda..."></textarea>
                    </div>

                    <button type="submit" class="btn litdesk-btn-primary">Kirim Pertanyaan</button>
                </form>
            </div>
        </div>
    </div>
</div>
