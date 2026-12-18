<?php
/**
 * LitDesk — View Admin Reference Desk: Editor Alur Asisten Chat
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-subpane <?= $defaultSubtab === 'chatbot' ? 'active is-active' : '' ?>" id="pane-ref-chatbot" role="tabpanel" aria-labelledby="tabRefChatbot" <?= $defaultSubtab === 'chatbot' ? '' : 'hidden' ?>>
    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-header">
            <div>
                <h3 class="litdesk-card-title">Identitas &amp; Menu Pembuka Asisten Chat</h3>
                <div class="small text-muted">Menjawab pertanyaan umum pemustaka otomatis sebelum membuat tiket ke pustakawan.</div>
            </div>
            <?php if ($can_write): ?>
                <form method="post" action="<?= InputHelper::e($selfUrl) ?>" class="d-inline" data-confirm="Kembalikan seluruh alur Asisten Chat ke templat bawaan?">
                    <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                    <input type="hidden" name="ref_action" value="reset_chatbot_default">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Kembalikan Templat Bawaan</button>
                </form>
            <?php endif; ?>
        </div>
        <div class="litdesk-card__body litdesk-card-body">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="ref_action" value="save_chatbot_meta">
                <div class="form-row">
                    <div class="form-group col-md-4 mb-2 mb-md-0">
                        <label class="small font-weight-bold" for="botNameInput">Nama Asisten Chat</label>
                        <input type="text" id="botNameInput" name="bot_name" class="form-control" required maxlength="100" value="<?= InputHelper::e($chatbotFlow['bot_name'] ?? 'Asisten Chat LitDesk') ?>">
                    </div>
                    <div class="form-group col-md-5 mb-2 mb-md-0">
                        <label class="small font-weight-bold" for="botSubtitleInput">Keterangan di Bawah Nama</label>
                        <input type="text" id="botSubtitleInput" name="bot_subtitle" class="form-control" maxlength="160" value="<?= InputHelper::e($chatbotFlow['bot_subtitle'] ?? '') ?>">
                    </div>
                    <div class="form-group col-md-3 mb-0">
                        <label class="small font-weight-bold" for="botStartSelect">Menu Pembuka</label>
                        <select id="botStartSelect" name="start_node_id" class="form-control">
                            <?php foreach (($chatbotFlow['nodes'] ?? []) as $nId => $nItem): ?>
                                <option value="<?= InputHelper::e($nId) ?>" <?= ($chatbotFlow['start_node_id'] ?? 'menu_utama') === $nId ? 'selected' : '' ?>>
                                    <?= InputHelper::e(($nItem['title'] ?? $nId) . ' (' . $nId . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php if ($can_write): ?>
                    <div class="mt-3"><button type="submit" class="btn btn-sm btn-litdesk-primary">Simpan Perubahan</button></div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-header">
            <div>
                <h3 class="litdesk-card-title">Daftar Topik &amp; Opsi Jawaban Otomatis (<?= count($chatbotFlow['nodes'] ?? []) ?> Topik)</h3>
                <div class="small text-muted">Setiap topik berisi jawaban otomatis dan tombol pilihan lanjutan untuk pemustaka.</div>
            </div>
            <?php if ($can_write): ?>
                <button type="button" class="btn btn-sm btn-litdesk-primary" id="btnAddChatNode">+ Tambah Topik</button>
            <?php endif; ?>
        </div>
        <div class="p-0">
            <div class="table-responsive">
                <table class="s-table table table-bordered table-striped litdesk-table">
                    <thead>
                        <tr>
                            <th>Topik &amp; Kode</th>
                            <th>Pesan Jawaban</th>
                            <th>Tombol Opsi Lanjutan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($chatbotFlow['nodes'] ?? []) as $nId => $nItem): ?>
                            <?php $isStart = ($chatbotFlow['start_node_id'] ?? 'menu_utama') === $nId; ?>
                            <tr>
                                <td class="litdesk-col-min">
                                    <div class="font-weight-bold"><?= InputHelper::e($nItem['title'] ?? $nId) ?></div>
                                    <code><?= InputHelper::e($nId) ?></code>
                                    <?php if ($isStart): ?><span class="litdesk-pill litdesk-pill--success ml-1">Pembuka</span><?php endif; ?>
                                </td>
                                <td class="litdesk-col-mid">
                                    <div class="small litdesk-preline"><?= InputHelper::e(mb_strimwidth((string)($nItem['message'] ?? ''), 0, 200, '...')) ?></div>
                                </td>
                                <td>
                                    <?php foreach (($nItem['options'] ?? []) as $op): ?>
                                        <div class="small mb-1">
                                            <span class="litdesk-pill <?= ($op['action_type'] ?? '') === 'open_ticket' ? 'litdesk-pill--warn' : 'litdesk-pill--neutral' ?>">
                                                <?= InputHelper::e($op['label'] ?? '') ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td class="text-right litdesk-nowrap">
                                    <?php if ($can_write): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary js-btn-edit-chatnode"
                                                data-node="<?= InputHelper::e(json_encode($nItem, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">Ubah</button>
                                        <?php if (!$isStart): ?>
                                            <form method="post" action="<?= InputHelper::e($selfUrl) ?>" class="d-inline ml-1" data-confirm="Hapus topik Asisten Chat '<?= InputHelper::e($nItem['title'] ?? $nId) ?>'?">
                                                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                                                <input type="hidden" name="ref_action" value="del_chatbot_node">
                                                <input type="hidden" name="node_id" value="<?= InputHelper::e($nId) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
