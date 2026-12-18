<?php
/**
 * LitDesk — View OPAC: Reference Desk — Mode Cek Status & Balasan Tiket
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div id="ref-mode-lacak"
     class="litdesk-pane-narrow <?= $refSubView === 'lacak' ? '' : 'd-none' ?>"
     role="tabpanel"
     aria-labelledby="btnSwitchTrackMode">
    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-head">Cek Status &amp; Balasan Tiket</div>
        <div class="litdesk-card__body litdesk-card-body">
            <form method="post" action="<?= InputHelper::e($selfUrl . '&tab=referensi&view=lacak') ?>" id="litdeskTrackTicketForm">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="litdesk_action" value="track_ticket">
                <div class="form-row align-items-end">
                    <div class="form-group col-md-5 mb-2">
                        <label class="small font-weight-bold" for="trackKodeTiket">Kode Tiket <span class="text-danger">*</span></label>
                        <input type="text" name="kode_tiket" id="trackKodeTiket" class="form-control" required
                               value="<?= InputHelper::e($trackedTicket['id_tiket'] ?? $getTiketParam) ?>" placeholder="REF-<?= date('Ymd') ?>-001">
                    </div>
                    <div class="form-group col-md-5 mb-2">
                        <label class="small font-weight-bold" for="trackVerifier">
                            <?= $loggedMember ? 'Kode Akses atau Email (opsional — sudah masuk)' : 'Kode Akses (6 karakter) atau Email Lengkap' ?>
                        </label>
                        <input type="text" name="verifier" id="trackVerifier" class="form-control"
                               value="<?= InputHelper::e($createdTicketInfo['access_code'] ?? '') ?>"
                               placeholder="<?= $loggedMember ? 'Otomatis dari akun Anda' : 'Contoh: A7K9P2 atau nama@email.com' ?>">
                    </div>
                    <div class="form-group col-md-2 mb-2">
                        <button type="submit" class="btn litdesk-btn-primary btn-block">Periksa</button>
                    </div>
                </div>
                <div class="small text-muted">
                    Anggota yang masuk ke Area Anggota dapat langsung membuka tiket miliknya tanpa Kode Akses. Untuk tiket lama, masuk ke Area Anggota atau masukkan alamat email lengkap saat membuat tiket.
                </div>
            </form>

            <div id="litdeskTrackResultBox" aria-live="polite">
                <?php if ($trackedTicket): ?>
                    <div class="mt-3 p-3 bg-light rounded border">
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                            <div>
                                <strong>Tiket <code><?= InputHelper::e($trackedTicket['id_tiket']) ?></code></strong>
                                <span class="text-muted small ml-2"><?= InputHelper::e(litdesk_format_short_datetime($trackedTicket['created_at'])) ?></span>
                            </div>
                            <?php
                            $pillStatus = (string)$trackedTicket['status_layanan'];
                            $pillExtraClass = '';
                            require dirname(__DIR__, 2) . '/partials/status-pill.php';
                            ?>
                        </div>

                        <div class="mb-2">
                            <div class="small text-muted font-weight-bold">Pertanyaan Anda:</div>
                            <div class="litdesk-preline"><?= InputHelper::e($trackedTicket['topik_pertanyaan']) ?></div>
                        </div>

                        <div class="p-3 bg-white rounded border mb-3">
                            <div class="small text-muted font-weight-bold mb-1">
                                Jawaban Pustakawan <?= !empty($trackedTicket['nama_pustakawan']) ? '(' . InputHelper::e($trackedTicket['nama_pustakawan']) . ')' : '' ?>:
                            </div>
                            <?php if (!empty($trackedTicket['sumber_direkomendasikan'])): ?>
                                <div class="litdesk-preline"><?= InputHelper::e($trackedTicket['sumber_direkomendasikan']) ?></div>
                            <?php else: ?>
                                <div class="text-muted small"><em>Pertanyaan Anda sedang dalam antrean pustakawan.</em></div>
                            <?php endif; ?>

                            <?php if ($trackedBiblio): ?>
                                <div class="mt-2 pt-2 border-top small">
                                    <strong>Koleksi Direkomendasikan:</strong>
                                    <a href="<?= InputHelper::e($swb . 'index.php?p=show_detail&id=' . (int)$trackedBiblio['biblio_id']) ?>" target="_blank" rel="noopener noreferrer" class="font-weight-bold ml-1">
                                        <?= InputHelper::e($trackedBiblio['title']) ?> &nearr;
                                    </a>
                                    <?php if (!empty($trackedBiblio['call_number'])): ?>
                                        <span class="text-muted">(No. Panggil: <?= InputHelper::e($trackedBiblio['call_number']) ?>)</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3 small js-track-followup-wrap <?= !empty($trackedTicket['tindak_lanjut_pemustaka']) ? '' : 'd-none' ?>">
                            <strong>Riwayat Tanggapan Anda:</strong>
                            <div class="p-2 bg-white rounded border mt-1 js-track-followup-text litdesk-preline"><?= InputHelper::e($trackedTicket['tindak_lanjut_pemustaka'] ?? '') ?></div>
                        </div>

                        <form method="post" action="<?= InputHelper::e($selfUrl . '&tab=referensi&view=lacak') ?>" class="js-litdesk-reply-ticket-form">
                            <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                            <input type="hidden" name="litdesk_action" value="reply_ticket">
                            <input type="hidden" name="kode_tiket" value="<?= InputHelper::e($trackedTicket['id_tiket']) ?>">
                            <input type="hidden" name="verifier" value="<?= InputHelper::e(InputHelper::post('verifier', '', 100)) ?>">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold mb-1" for="trackReplyText">Balas / Konfirmasi Jawaban:</label>
                                <textarea id="trackReplyText" name="tindak_lanjut_pemustaka" class="form-control form-control-sm" rows="2" required placeholder="Contoh: Terima kasih, bukunya sudah saya temukan di rak."></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-success">Kirim Tanggapan</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
