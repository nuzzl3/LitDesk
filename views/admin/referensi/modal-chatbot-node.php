<?php
/**
 * LitDesk — View Admin Reference Desk: Modal Tambah / Ubah Topik Asisten Chat
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="modal fade litdesk-modal litdesk-modal-compact" id="modalChatNode" tabindex="-1" role="dialog" aria-labelledby="chatNodeModalTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="ref_action" value="save_chatbot_node">

                <div class="modal-header">
                    <h5 class="modal-title" id="chatNodeModalTitle">Tambah / Ubah Topik Asisten Chat</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label class="small font-weight-bold" for="cnId">Kode Topik <span class="text-danger">*</span></label>
                            <input type="text" name="node_id" id="cnId" class="form-control" required maxlength="50" placeholder="cara_bebas_pustaka">
                        </div>
                        <div class="form-group col-md-7">
                            <label class="small font-weight-bold" for="cnTitle">Judul Topik <span class="text-danger">*</span></label>
                            <input type="text" name="node_title" id="cnTitle" class="form-control" required maxlength="120" placeholder="Prosedur Bebas Pustaka">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="small font-weight-bold" for="cnMessage">Pesan Jawaban Asisten Chat <span class="text-danger">*</span></label>
                        <textarea name="node_message" id="cnMessage" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label class="small font-weight-bold" for="cnLinkLabel">Label Tombol Tautan <span class="text-muted font-weight-normal">(opsional)</span></label>
                            <input type="text" name="node_link_label" id="cnLinkLabel" class="form-control" maxlength="120">
                        </div>
                        <div class="form-group col-md-7">
                            <label class="small font-weight-bold" for="cnLinkUrl">URL Tautan <span class="text-muted font-weight-normal">(opsional)</span></label>
                            <input type="text" name="node_link_url" id="cnLinkUrl" class="form-control" maxlength="300">
                        </div>
                    </div>
                    <div class="border-top pt-3 mt-2">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small font-weight-bold">Tombol Opsi di Bawah Jawaban</span>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddChatOptRow">+ Tambah Opsi</button>
                        </div>
                        <div id="cnOptionsContainer"></div>
                        <small class="text-muted">Target untuk <strong>Buka Halaman Layanan</strong>: <code>riset</code> atau <code>literasi</code>. Target untuk <strong>Buka Form Tiket</strong>: kosongkan.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-litdesk-primary">Simpan Topik</button>
                </div>
            </form>
        </div>
    </div>
</div>
