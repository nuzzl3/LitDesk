<?php
/**
 * LitDesk — View Admin Reference Desk: Modal Rujuk ke Konsultasi Riset
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal" id="modalEscalateRef" tabindex="-1" role="dialog" aria-labelledby="modalEscalateRefTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="ref_action" value="escalate_riset">
                <input type="hidden" name="log_id" id="escLogId" value="">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalEscalateRefTitle">Rujuk ke Konsultasi Riset</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body">
                    <p class="small text-muted mb-2">
                        Pindahkan pemustaka <strong id="escNama"></strong> (<code id="escTiket"></code>) ke antrean Konsultasi Riset:
                    </p>
                    <div class="p-2 bg-light border rounded small mb-3" id="escTanya"></div>

                    <div class="form-group mb-0">
                        <label class="small font-weight-bold" for="escJenisKr">Pilih Topik Konsultasi Riset Tujuan</label>
                        <select id="escJenisKr" name="jenis_konsultasi" class="form-control">
                            <?php foreach ($researchServices as $krCode => $krMeta): ?>
                                <?php if (!in_array($krCode, $activeKrCodes, true)) continue; ?>
                                <option value="<?= InputHelper::e($krCode) ?>"><?= InputHelper::e($krMeta['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-litdesk-primary">Rujuk ke Konsultasi Riset</button>
                </div>
            </form>
        </div>
    </div>
</div>
