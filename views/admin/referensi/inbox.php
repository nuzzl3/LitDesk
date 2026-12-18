<?php
/**
 * LitDesk — View Admin Reference Desk: Tabs, Metric Strip & Kotak Masuk Terpaginasi
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Http;
use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-tabs litdesk-subtabs" role="tablist" aria-label="Tab Reference Desk">
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'inbox' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-ref-inbox" id="tabRefInbox" role="tab"
            aria-selected="<?= $defaultSubtab === 'inbox' ? 'true' : 'false' ?>" aria-controls="pane-ref-inbox"
            tabindex="<?= $defaultSubtab === 'inbox' ? '0' : '-1' ?>">
        Kotak Masuk &amp; Buku Log
        <span class="litdesk-pill <?= $counts['baru'] > 0 ? 'litdesk-pill--danger' : 'litdesk-pill--neutral' ?>"><?= (int)$counts['baru'] ?> Baru</span>
    </button>
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'chatbot' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-ref-chatbot" id="tabRefChatbot" role="tab"
            aria-selected="<?= $defaultSubtab === 'chatbot' ? 'true' : 'false' ?>" aria-controls="pane-ref-chatbot"
            tabindex="<?= $defaultSubtab === 'chatbot' ? '0' : '-1' ?>">
        Asisten Chat
        <span class="litdesk-pill litdesk-pill--info"><?= count($chatbotFlow['nodes'] ?? []) ?> Topik</span>
    </button>
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'kategori' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-ref-kategori" id="tabRefKategori" role="tab"
            aria-selected="<?= $defaultSubtab === 'kategori' ? 'true' : 'false' ?>" aria-controls="pane-ref-kategori"
            tabindex="<?= $defaultSubtab === 'kategori' ? '0' : '-1' ?>">
        Kategori Reference Desk
        <span class="litdesk-pill litdesk-pill--success"><?= count($refServices) ?></span>
    </button>
</div>

<div class="litdesk-subpane <?= $defaultSubtab === 'inbox' ? 'active is-active' : '' ?>" id="pane-ref-inbox" role="tabpanel" aria-labelledby="tabRefInbox" <?= $defaultSubtab === 'inbox' ? '' : 'hidden' ?>>
    <div class="litdesk-metric-strip">
        <a href="<?= InputHelper::e(Http::adminPluginUrl($filterStatus === 'BARU' ? [] : ['status' => 'BARU'])) ?>" class="litdesk-metric-item <?= $filterStatus === 'BARU' ? 'is-active' : '' ?>">
            <span class="litdesk-metric-dot litdesk-dot-red" aria-hidden="true"></span>
            <span class="litdesk-metric-val"><?= number_format((int)$counts['baru'], 0, ',', '.') ?></span>
            <span class="litdesk-metric-lbl">Baru</span>
        </a>
        <a href="<?= InputHelper::e(Http::adminPluginUrl($filterKanal === 'Luring' ? [] : ['kanal' => 'Luring'])) ?>" class="litdesk-metric-item <?= $filterKanal === 'Luring' ? 'is-active' : '' ?>">
            <span class="litdesk-metric-dot litdesk-dot-accent" aria-hidden="true"></span>
            <span class="litdesk-metric-val"><?= number_format((int)$counts['luring'], 0, ',', '.') ?></span>
            <span class="litdesk-metric-lbl">Tatap Muka</span>
        </a>
        <a href="<?= InputHelper::e(Http::adminPluginUrl($filterKanal === 'Daring' ? [] : ['kanal' => 'Daring'])) ?>" class="litdesk-metric-item <?= $filterKanal === 'Daring' ? 'is-active' : '' ?>">
            <span class="litdesk-metric-dot litdesk-dot-blue" aria-hidden="true"></span>
            <span class="litdesk-metric-val"><?= number_format((int)$counts['daring'], 0, ',', '.') ?></span>
            <span class="litdesk-metric-lbl">Daring</span>
        </a>
        <a href="<?= InputHelper::e(Http::adminPluginUrl($filterStatus === 'ESKALASI_RISET' ? [] : ['status' => 'ESKALASI_RISET'])) ?>" class="litdesk-metric-item <?= $filterStatus === 'ESKALASI_RISET' ? 'is-active' : '' ?>">
            <span class="litdesk-metric-dot litdesk-dot-amber" aria-hidden="true"></span>
            <span class="litdesk-metric-val"><?= number_format((int)$counts['eskalasi'], 0, ',', '.') ?></span>
            <span class="litdesk-metric-lbl">Dirujuk Riset</span>
        </a>
    </div>

    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-header">
            <h3 class="litdesk-card-title">Kotak Masuk &amp; Buku Log</h3>
            <form method="get" action="<?= InputHelper::e($_SERVER['PHP_SELF']) ?>" class="form-inline litdesk-filter-bar">
                <input type="hidden" name="mod" value="<?= InputHelper::e($litdeskMod) ?>">
                <input type="hidden" name="id" value="<?= InputHelper::e($_GET['id'] ?? '') ?>">
                <label class="sr-only" for="filterRefKanal">Filter kanal</label>
                <select id="filterRefKanal" name="kanal" class="form-control form-control-sm">
                    <option value="">Semua Kanal</option>
                    <option value="Daring" <?= $filterKanal === 'Daring' ? 'selected' : '' ?>>Daring</option>
                    <option value="Luring" <?= $filterKanal === 'Luring' ? 'selected' : '' ?>>Tatap Muka</option>
                </select>
                <label class="sr-only" for="filterRefStatus">Filter status</label>
                <select id="filterRefStatus" name="status" class="form-control form-control-sm">
                    <option value="">Semua Status</option>
                    <option value="BARU" <?= $filterStatus === 'BARU' ? 'selected' : '' ?>>Baru</option>
                    <option value="DIPROSES" <?= $filterStatus === 'DIPROSES' ? 'selected' : '' ?>>Diproses</option>
                    <option value="DIJAWAB" <?= $filterStatus === 'DIJAWAB' ? 'selected' : '' ?>>Dijawab</option>
                    <option value="SELESAI" <?= $filterStatus === 'SELESAI' ? 'selected' : '' ?>>Selesai</option>
                    <option value="ESKALASI_RISET" <?= $filterStatus === 'ESKALASI_RISET' ? 'selected' : '' ?>>Dirujuk ke Konsultasi Riset</option>
                </select>
                <label class="sr-only" for="filterRefQ">Cari tiket</label>
                <input type="text" id="filterRefQ" name="q" class="form-control form-control-sm" value="<?= InputHelper::e($filterQ) ?>" placeholder="Cari tiket, nama, topik...">
                <button type="submit" class="btn btn-sm btn-secondary">Cari</button>
                <?php if ($hasFilter): ?>
                    <a href="<?= InputHelper::e($selfUrl) ?>" class="btn btn-sm btn-link">Hapus Filter</a>
                <?php endif; ?>
                <a href="<?= InputHelper::e(Http::adminPluginUrl(['kanal' => $filterKanal, 'status' => $filterStatus, 'q' => $filterQ, 'export' => 'csv'])) ?>" class="btn btn-sm btn-outline-success notAJAX">&#8681; Ekspor CSV</a>
            </form>
        </div>

        <div class="p-0">
            <?php if (empty($rows)): ?>
                <div class="litdesk-empty">
                    <div class="litdesk-empty-title"><?= $hasFilter ? 'Tidak ada hasil untuk filter ini.' : 'Belum ada tiket layanan referensi' ?></div>
                    <div class="litdesk-empty-sub">
                        <?= $hasFilter ? 'Ubah kata kunci atau hapus filter untuk menampilkan seluruh data.' : 'Pertanyaan daring dari pemustaka di OPAC atau pencatatan layanan tatap muka akan tampil di sini.' ?>
                    </div>
                    <?php if ($hasFilter): ?>
                        <a href="<?= InputHelper::e($selfUrl) ?>" class="btn btn-sm btn-outline-secondary">Hapus Filter</a>
                    <?php elseif ($can_write): ?>
                        <button type="button" class="btn btn-sm btn-litdesk-primary" data-toggle="modal" data-target="#modalQuickRef">+ Catat Layanan Tatap Muka</button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="s-table table table-bordered table-striped litdesk-table">
                        <thead>
                            <tr>
                                <th>Tiket</th>
                                <th>Pemustaka</th>
                                <th>Pertanyaan</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <?php
                                $kanalLbl = $row['kanal'] === 'Luring' ? 'Tatap Muka' : 'Daring';
                                $deptName = $departments[$row['kode_prodi']]['nama'] ?? $row['kode_prodi'];
                                $modalInfoParts = [$row['member_id'] ?: 'Non-Anggota', $row['peran'], $deptName, $kanalLbl, $row['jenis_sublayanan']];
                                if (!empty($row['kontak'])) $modalInfoParts[] = $row['kontak'];
                                ?>
                                <tr class="<?= $row['status_layanan'] === 'BARU' ? 'litdesk-row-urgent' : '' ?>">
                                    <td class="litdesk-nowrap">
                                        <div class="font-weight-bold"><code><?= InputHelper::e($row['id_tiket']) ?></code></div>
                                        <div class="small text-muted mt-1">
                                            <?= InputHelper::e(litdesk_format_short_datetime($row['created_at'])) ?> &middot;
                                            <span class="litdesk-pill <?= $row['kanal'] === 'Daring' ? 'litdesk-pill--info' : 'litdesk-pill--neutral' ?>"><?= InputHelper::e($kanalLbl) ?></span>
                                        </div>
                                    </td>
                                    <td class="litdesk-nowrap">
                                        <div class="font-weight-bold"><?= InputHelper::e($row['nama_pemustaka']) ?></div>
                                        <div class="small text-muted"><?= InputHelper::e(($row['member_id'] ?: 'Non-Anggota') . ' · ' . $row['peran']) ?></div>
                                    </td>
                                    <td class="litdesk-col-wide">
                                        <div title="<?= InputHelper::e($row['topik_pertanyaan']) ?>"><?= InputHelper::e(mb_strimwidth((string)$row['topik_pertanyaan'], 0, 100, '...')) ?></div>
                                        <?php if (!empty($row['sumber_direkomendasikan']) || !empty($row['tindak_lanjut_pemustaka']) || !empty($row['biblio_id'])): ?>
                                            <div class="small text-muted mt-1">
                                                <?php if (!empty($row['sumber_direkomendasikan'])): ?><span class="text-success mr-2">&#10003; Dijawab</span><?php endif; ?>
                                                <?php if (!empty($row['tindak_lanjut_pemustaka'])): ?><span class="text-primary mr-2">&#10003; Dikonfirmasi</span><?php endif; ?>
                                                <?php if (!empty($row['biblio_id'])): ?><span>Biblio #<?= (int)$row['biblio_id'] ?></span><?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="litdesk-nowrap">
                                        <?php $pillStatus = (string)$row['status_layanan']; $pillExtraClass = ''; require dirname(__DIR__, 2) . '/partials/status-pill.php'; ?>
                                        <?php if (!empty($row['id_eskalasi_riset'])): ?><div class="small mt-1"><code><?= InputHelper::e($row['id_eskalasi_riset']) ?></code></div><?php endif; ?>
                                    </td>
                                    <td class="text-right litdesk-nowrap">
                                        <button type="button"
                                                class="btn btn-sm <?= ($can_write && $row['status_layanan'] === 'BARU') ? 'btn-litdesk-primary' : 'btn-outline-primary' ?> js-btn-respond-ref"
                                                data-id="<?= (int)$row['id'] ?>"
                                                data-tiket="<?= InputHelper::e($row['id_tiket']) ?>"
                                                data-nama="<?= InputHelper::e($row['nama_pemustaka']) ?>"
                                                data-info="<?= InputHelper::e(implode(' · ', $modalInfoParts)) ?>"
                                                data-tanya="<?= InputHelper::e($row['topik_pertanyaan']) ?>"
                                                data-jawab="<?= InputHelper::e($row['sumber_direkomendasikan'] ?? '') ?>"
                                                data-konfirmasi="<?= InputHelper::e($row['tindak_lanjut_pemustaka'] ?? '') ?>"
                                                data-biblio="<?= (int)($row['biblio_id'] ?? 0) ?>"
                                                data-durasi="<?= (int)($row['durasi_menit'] ?? 10) ?>"
                                                data-status="<?= InputHelper::e(in_array($row['status_layanan'], ['DIPROSES', 'DIJAWAB', 'SELESAI'], true) ? $row['status_layanan'] : 'DIJAWAB') ?>"
                                                data-can-escalate="<?= ($can_write && $row['status_layanan'] !== 'ESKALASI_RISET') ? '1' : '0' ?>">
                                            <?= ($can_write && $row['status_layanan'] === 'BARU') ? 'Balas' : 'Detail' ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php
                $pgTotal = $pagination['total'];
                $pgPage = $pagination['page'];
                $pgPerPage = $pagination['per_page'];
                $pgTotalPages = $pagination['total_pages'];
                $pgLabel = 'tiket';
                $pgUrlBuilder = static function (int $p) use ($filterKanal, $filterStatus, $filterQ): string {
                    return Http::adminPluginUrl(['kanal' => $filterKanal, 'status' => $filterStatus, 'q' => $filterQ, 'page' => $p]);
                };
                require dirname(__DIR__, 2) . '/partials/pagination.php';
                ?>
            <?php endif; ?>
        </div>
    </div>
</div>
