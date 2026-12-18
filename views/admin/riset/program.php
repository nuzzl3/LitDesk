<?php
/**
 * LitDesk — View Admin Konsultasi Riset: Kustomisasi Program & Bahan Ajar PDF
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-subpane <?= $defaultSubtab === 'program' ? 'active is-active' : '' ?>" id="pane-riset-program" role="tabpanel" aria-labelledby="tabRisetProgram" <?= $defaultSubtab === 'program' ? '' : 'hidden' ?>>
    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-header">
            <div>
                <h3 class="litdesk-card-title">Kategori Program Konsultasi Riset &amp; Bahan Ajar PDF</h3>
                <div class="small text-muted">Ubah nama program, penjelasan, target <?= InputHelper::e($unitLbl) ?>, atau unggah modul PDF untuk diunduh pemustaka di Portal Publik.</div>
            </div>
            <?php if ($can_write): ?>
                <button type="button" class="btn btn-sm btn-litdesk-primary" id="btnAddKrProgram"
                        data-default-min="<?= (int)$litdeskSettings['riset_min_quota'] ?>"
                        data-default-max="<?= (int)$litdeskSettings['riset_max_quota'] ?>">+ Tambah Kategori Program</button>
            <?php endif; ?>
        </div>
        <div class="p-0">
            <div class="table-responsive">
                <table class="s-table table table-bordered table-striped litdesk-table">
                    <thead>
                        <tr>
                            <th>Kode &amp; Status</th>
                            <th>Nama Program &amp; Penjelasan</th>
                            <th>Target <?= InputHelper::e($unitLbl) ?></th>
                            <th>PDF Bahan Ajar</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($researchServices as $krCode => $kr): ?>
                            <?php
                            $tj = $kr['target_jurusan'] ?? 'SEMUA';
                            $tjLabel = ($tj === 'SEMUA') ? ('Semua ' . $unitLbl) : ($departments[$tj]['nama'] ?? $tj);
                            ?>
                            <tr>
                                <td class="litdesk-nowrap">
                                    <div class="font-weight-bold"><code><?= InputHelper::e($krCode) ?></code></div>
                                    <span class="litdesk-pill <?= !empty($kr['aktif']) ? 'litdesk-pill--success' : 'litdesk-pill--neutral' ?> mt-1">
                                        <?= !empty($kr['aktif']) ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td class="litdesk-col-mid">
                                    <div class="font-weight-bold"><?= InputHelper::e($kr['nama']) ?></div>
                                    <div class="small text-muted mt-1"><?= InputHelper::e(mb_strimwidth((string)($kr['deskripsi'] ?? ''), 0, 170, '...')) ?></div>
                                    <?php if (!empty($kr['batasan'])): ?>
                                        <div class="small text-secondary mt-1"><em>Batasan: <?= InputHelper::e($kr['batasan']) ?></em></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <span class="litdesk-pill litdesk-pill--info"><?= InputHelper::e($tjLabel) ?></span>
                                    <div class="text-muted mt-1">
                                        Kuota: <strong><?= (int)($kr['min_peserta'] ?? 3) ?>&ndash;<?= (int)($kr['max_peserta'] ?? 5) ?> orang</strong> &bull; <?= (int)($kr['durasi_menit'] ?? 90) ?> menit
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($kr['pdf_bahan_ajar'])): ?>
                                        <a href="<?= InputHelper::e($swb . $kr['pdf_bahan_ajar']) ?>" target="_blank" rel="noopener noreferrer" class="litdesk-pill litdesk-pill--success notAJAX">
                                            <?= InputHelper::e($kr['pdf_label'] ?: 'Unduh PDF') ?> &nearr;
                                        </a>
                                    <?php else: ?>
                                        <span class="small text-muted">Belum ada PDF</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right litdesk-nowrap">
                                    <?php if ($can_write): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary js-btn-edit-kr"
                                                data-prog="<?= InputHelper::e((string)json_encode($kr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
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
