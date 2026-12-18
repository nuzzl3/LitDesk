<?php
/**
 * LitDesk — View Admin Reference Desk: Daftar Kategori Bantuan
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-subpane <?= $defaultSubtab === 'kategori' ? 'active is-active' : '' ?>" id="pane-ref-kategori" role="tabpanel" aria-labelledby="tabRefKategori" <?= $defaultSubtab === 'kategori' ? '' : 'hidden' ?>>
    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-header">
            <div>
                <h3 class="litdesk-card-title">Kategori Bantuan Reference Desk (<?= count($refServices) ?>)</h3>
                <div class="small text-muted">Tampil pada formulir Buat Tiket di Portal Publik dan pencatatan layanan tatap muka.</div>
            </div>
            <?php if ($can_write): ?>
                <button type="button" class="btn btn-sm btn-litdesk-primary" id="btnAddRefCat">+ Tambah Kategori</button>
            <?php endif; ?>
        </div>
        <div class="p-0">
            <div class="table-responsive">
                <table class="s-table table table-bordered table-striped litdesk-table">
                    <thead>
                        <tr>
                            <th>Kode &amp; Status</th>
                            <th>Nama Kategori &amp; Penjelasan</th>
                            <th>Estimasi Durasi</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($refServices as $rCode => $rMeta): ?>
                            <tr>
                                <td class="litdesk-nowrap">
                                    <code><?= InputHelper::e($rCode) ?></code><br>
                                    <span class="litdesk-pill <?= !empty($rMeta['aktif']) ? 'litdesk-pill--success' : 'litdesk-pill--neutral' ?> mt-1">
                                        <?= !empty($rMeta['aktif']) ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="font-weight-bold"><?= InputHelper::e($rMeta['nama']) ?></div>
                                    <div class="small text-muted"><?= InputHelper::e($rMeta['deskripsi'] ?? '') ?></div>
                                </td>
                                <td class="small litdesk-nowrap"><?= (int)($rMeta['durasi_menit'] ?? 10) ?> menit</td>
                                <td class="text-right litdesk-nowrap">
                                    <?php if ($can_write): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary js-btn-edit-refcat"
                                                data-cat="<?= InputHelper::e(json_encode($rMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">Ubah</button>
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
