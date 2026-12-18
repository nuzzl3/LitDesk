<?php
/**
 * LitDesk — View Admin Konsultasi Riset: Tabs, Metric Strip & Antrean Kuota
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Http;
use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-tabs litdesk-subtabs" role="tablist" aria-label="Tab Konsultasi Riset">
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'antrean' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-riset-antrean" id="tabRisetAntrean" role="tab"
            aria-selected="<?= $defaultSubtab === 'antrean' ? 'true' : 'false' ?>" aria-controls="pane-riset-antrean"
            tabindex="<?= $defaultSubtab === 'antrean' ? '0' : '-1' ?>">
        Antrean Pendaftar
        <span class="litdesk-pill <?= $statWaiting > 0 ? 'litdesk-pill--warn' : 'litdesk-pill--neutral' ?>"><?= (int)$statWaiting ?></span>
    </button>
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'sesi' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-riset-sesi" id="tabRisetSesi" role="tab"
            aria-selected="<?= $defaultSubtab === 'sesi' ? 'true' : 'false' ?>" aria-controls="pane-riset-sesi"
            tabindex="<?= $defaultSubtab === 'sesi' ? '0' : '-1' ?>">
        Jadwal &amp; Logbook Sesi
        <span class="litdesk-pill litdesk-pill--info"><?= (int)$sessionCounts['total'] ?></span>
    </button>
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'program' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-riset-program" id="tabRisetProgram" role="tab"
            aria-selected="<?= $defaultSubtab === 'program' ? 'true' : 'false' ?>" aria-controls="pane-riset-program"
            tabindex="<?= $defaultSubtab === 'program' ? '0' : '-1' ?>">
        Program &amp; Bahan Ajar (PDF)
        <span class="litdesk-pill litdesk-pill--success"><?= count($activeKrCodes) ?> Aktif</span>
    </button>
</div>

<div class="litdesk-metric-strip">
    <div class="litdesk-metric-item">
        <span class="litdesk-metric-dot litdesk-dot-amber" aria-hidden="true"></span>
        <span class="litdesk-metric-val"><?= number_format((int)$statWaiting, 0, ',', '.') ?></span>
        <span class="litdesk-metric-lbl">Menunggu Jadwal</span>
    </div>
    <div class="litdesk-metric-item">
        <span class="litdesk-metric-dot litdesk-dot-accent" aria-hidden="true"></span>
        <span class="litdesk-metric-val"><?= number_format((int)$statReadyTopics, 0, ',', '.') ?></span>
        <span class="litdesk-metric-lbl">Kuota Terpenuhi</span>
    </div>
    <div class="litdesk-metric-item">
        <span class="litdesk-metric-dot litdesk-dot-blue" aria-hidden="true"></span>
        <span class="litdesk-metric-val"><?= number_format((int)$statScheduled, 0, ',', '.') ?></span>
        <span class="litdesk-metric-lbl">Sesi Terjadwal</span>
    </div>
    <div class="litdesk-metric-item">
        <span class="litdesk-metric-dot litdesk-dot-slate" aria-hidden="true"></span>
        <span class="litdesk-metric-val"><?= number_format((int)$statDone, 0, ',', '.') ?></span>
        <span class="litdesk-metric-lbl">Sesi Selesai</span>
    </div>
</div>

<div class="litdesk-subpane <?= $defaultSubtab === 'antrean' ? 'active is-active' : '' ?>" id="pane-riset-antrean" role="tabpanel" aria-labelledby="tabRisetAntrean" <?= $defaultSubtab === 'antrean' ? '' : 'hidden' ?>>
    <div class="d-flex justify-content-end align-items-center flex-wrap mb-3 litdesk-gap-sm">
        <a href="<?= InputHelper::e(Http::adminPluginUrl(['export' => 'csv', 'scope' => 'requests', 'status' => 'MENUNGGU_KUOTA'])) ?>"
           class="btn btn-sm btn-outline-secondary notAJAX"
           title="Unduh daftar pendaftar yang sedang menunggu antrean kuota (CSV)">
            Ekspor CSV Antrean Aktif
        </a>
        <a href="<?= InputHelper::e(Http::adminPluginUrl(['export' => 'csv', 'scope' => 'requests'])) ?>"
           class="btn btn-sm btn-outline-secondary notAJAX"
           title="Unduh seluruh data pendaftar konsultasi riset (CSV)">
            Ekspor Semua Pendaftar
        </a>
    </div>
    <?php if (empty($populatedQueues)): ?>
        <div class="litdesk-card">
            <div class="litdesk-empty">
                <div class="litdesk-empty-title">Belum ada pendaftar yang menunggu antrean kuota</div>
                <div class="litdesk-empty-sub">
                    Pendaftar dari Portal Publik OPAC atau rujukan dari Reference Desk akan otomatis dikelompokkan per topik layanan (kuota bawaan <?= (int)$litdeskSettings['riset_min_quota'] ?>&ndash;<?= (int)$litdeskSettings['riset_max_quota'] ?> orang per sesi, dapat disesuaikan per program).
                </div>
                <?php if ($can_write): ?>
                    <button type="button" class="btn btn-sm btn-litdesk-primary" data-toggle="modal" data-target="#modalAddRisetReq">
                        + Tambah Pendaftar Manual
                    </button>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($populatedQueues as $code => $q): ?>
                <?php
                $ev = $q['eval'];
                $barTone = !empty($ev['ready']) ? 'litdesk-progress__bar--success' : 'litdesk-progress__bar--warn';
                ?>
                <div class="col-lg-6 mb-3">
                    <div class="litdesk-card h-100 mb-0">
                        <div class="litdesk-card__head litdesk-card-header">
                            <div>
                                <span class="litdesk-pill litdesk-pill--neutral mr-1"><?= InputHelper::e($code) ?></span>
                                <strong class="text-dark"><?= InputHelper::e($q['nama']) ?></strong>
                            </div>
                            <span class="litdesk-pill <?= !empty($ev['ready']) ? 'litdesk-pill--success' : 'litdesk-pill--warn' ?>">
                                <?= InputHelper::e($ev['label']) ?>
                            </span>
                        </div>
                        <div class="litdesk-card__body litdesk-card-body">
                            <div class="litdesk-progress mb-3" role="progressbar" aria-valuenow="<?= (int)$ev['max_progress_pct'] ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="litdesk-progress__bar <?= $barTone ?>" style="width: <?= (int)$ev['max_progress_pct'] ?>%;"></div>
                            </div>

                            <div class="mb-3 litdesk-scroll-sm">
                                <?php foreach ($q['requests'] as $req): ?>
                                    <div class="d-flex justify-content-between align-items-start py-2 border-bottom">
                                        <div class="pr-2">
                                            <div class="font-weight-bold small">
                                                <?= InputHelper::e($req['nama_pemustaka']) ?>
                                                <span class="text-muted font-weight-normal">(<?= InputHelper::e($req['member_id'] . ' · ' . $req['kode_prodi']) ?>)</span>
                                            </div>
                                            <div class="small text-muted"><?= InputHelper::e(mb_strimwidth((string)$req['topik_riset'], 0, 100, '...')) ?></div>
                                        </div>
                                        <?php if ($can_write): ?>
                                            <form method="post" action="<?= InputHelper::e($selfUrl) ?>" data-confirm="Batalkan antrean pendaftar ini?">
                                                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                                                <input type="hidden" name="riset_action" value="cancel_request">
                                                <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-link text-danger p-0" aria-label="Batalkan antrean <?= InputHelper::e($req['nama_pemustaka']) ?>">&times;</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php if ($can_write): ?>
                                <button type="button"
                                        class="btn btn-sm <?= !empty($ev['ready']) ? 'btn-litdesk-primary' : 'btn-outline-primary' ?> btn-block js-btn-open-schedule"
                                        data-code="<?= InputHelper::e($code) ?>"
                                        data-nama="<?= InputHelper::e($q['nama']) ?>"
                                        data-min="<?= (int)($q['min_peserta'] ?? 3) ?>"
                                        data-max="<?= (int)($q['max_peserta'] ?? 5) ?>"
                                        data-ready="<?= !empty($ev['ready']) ? '1' : '0' ?>"
                                        data-requests="<?= InputHelper::e((string)json_encode(array_map(static function (array $r): array {
                                            return [
                                                'id' => (int)$r['id'],
                                                'nama' => $r['nama_pemustaka'],
                                                'mid' => $r['member_id'],
                                                'prodi' => $r['kode_prodi'],
                                                'topik' => mb_strimwidth((string)$r['topik_riset'], 0, 90, '...'),
                                            ];
                                        }, $q['requests']), JSON_UNESCAPED_UNICODE)) ?>">
                                    <?= !empty($ev['ready']) ? 'Jadwalkan Gelombang Sesi Sekarang' : 'Jadwalkan Sesi (Mode Individual / Khusus)' ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($emptyQueues)): ?>
        <div class="litdesk-card">
            <div class="litdesk-card__body litdesk-card-body py-3 d-flex align-items-center justify-content-between flex-wrap litdesk-gap-sm">
                <div class="small text-muted">
                    <strong>Topik aktif lainnya (0 antrean):</strong>
                    <?php foreach ($emptyQueues as $code => $q): ?>
                        <span class="litdesk-pill litdesk-pill--neutral ml-1"><?= InputHelper::e($code . ' · ' . ($researchServices[$code]['singkat'] ?? $code)) ?></span>
                    <?php endforeach; ?>
                </div>
                <span class="small text-muted">Kuota bawaan: <?= (int)$litdeskSettings['riset_min_quota'] ?>&ndash;<?= (int)$litdeskSettings['riset_max_quota'] ?> orang / kelas (dapat disesuaikan per program)</span>
            </div>
        </div>
    <?php endif; ?>
</div>
