<?php
/**
 * LitDesk — View Admin Literasi Informasi: Kategori Program & Bahan Ajar PDF
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-subpane <?= $defaultSubtab === 'program' ? 'active is-active' : '' ?>" id="pane-lit-program" role="tabpanel" aria-labelledby="tabLitProgram" <?= $defaultSubtab === 'program' ? '' : 'hidden' ?>>
    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-header">
            <div>
                <h3 class="litdesk-card-title">Kategori Program Literasi &amp; Bahan Ajar PDF</h3>
                <div class="small text-muted">Tambah atau ubah kategori program literasi, penjelasan, target <?= InputHelper::e($unitLbl) ?>, dan unggah modul PDF bahan ajar untuk pemustaka di Portal Publik.</div>
            </div>
            <?php if ($can_write): ?>
                <button type="button" class="btn btn-sm btn-litdesk-primary" id="btnAddLitProg">+ Tambah Kategori Program</button>
            <?php endif; ?>
        </div>
        <div class="p-0">
            <div class="table-responsive">
                <table class="s-table table table-bordered table-striped litdesk-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Program &amp; Penjelasan</th>
                            <th>Target <?= InputHelper::e($unitLbl) ?></th>
                            <th>PDF Bahan Ajar</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($litPrograms as $lpCode => $lp): ?>
                            <?php
                            $tj = $lp['target_jurusan'] ?? 'SEMUA';
                            $tjLabel = ($tj === 'SEMUA') ? ('Semua ' . $unitLbl) : ($departments[$tj]['nama'] ?? $tj);
                            ?>
                            <tr>
                                <td class="litdesk-nowrap"><code><?= InputHelper::e($lpCode) ?></code></td>
                                <td class="litdesk-col-mid">
                                    <div class="font-weight-bold"><?= InputHelper::e($lp['nama']) ?></div>
                                    <div class="small text-muted mt-1"><?= InputHelper::e($lp['deskripsi'] ?? '') ?></div>
                                </td>
                                <td><span class="litdesk-pill litdesk-pill--info"><?= InputHelper::e($tjLabel) ?></span></td>
                                <td>
                                    <?php if (!empty($lp['pdf_bahan_ajar'])): ?>
                                        <a href="<?= InputHelper::e($swb . $lp['pdf_bahan_ajar']) ?>" target="_blank" rel="noopener noreferrer" class="litdesk-pill litdesk-pill--success notAJAX">
                                            <?= InputHelper::e($lp['pdf_label'] ?: 'Unduh PDF') ?> &nearr;
                                        </a>
                                    <?php else: ?>
                                        <span class="small text-muted">Belum ada PDF</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right litdesk-nowrap">
                                    <?php if ($can_write): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary js-btn-edit-litprog"
                                                data-prog="<?= InputHelper::e((string)json_encode($lp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
                                            Ubah / Unggah PDF
                                        </button>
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
