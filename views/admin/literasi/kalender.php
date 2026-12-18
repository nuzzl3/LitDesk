<?php
/**
 * LitDesk — View Admin Literasi Informasi: Tabs, KPI & Kalender Terpaginasi
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Http;
use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-tabs litdesk-subtabs" role="tablist" aria-label="Tab Literasi Informasi">
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'kalender' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-lit-kalender" id="tabLitKalender" role="tab"
            aria-selected="<?= $defaultSubtab === 'kalender' ? 'true' : 'false' ?>" aria-controls="pane-lit-kalender"
            tabindex="<?= $defaultSubtab === 'kalender' ? '0' : '-1' ?>">
        Kalender &amp; Evaluasi Kegiatan
        <span class="litdesk-pill litdesk-pill--info"><?= (int)$kpi['total'] ?></span>
    </button>
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'program' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-lit-program" id="tabLitProgram" role="tab"
            aria-selected="<?= $defaultSubtab === 'program' ? 'true' : 'false' ?>" aria-controls="pane-lit-program"
            tabindex="<?= $defaultSubtab === 'program' ? '0' : '-1' ?>">
        Program &amp; Bahan Ajar (PDF)
        <span class="litdesk-pill litdesk-pill--success"><?= count($litPrograms) ?> Program</span>
    </button>
</div>

<div class="litdesk-subpane <?= $defaultSubtab === 'kalender' ? 'active is-active' : '' ?>" id="pane-lit-kalender" role="tabpanel" aria-labelledby="tabLitKalender" <?= $defaultSubtab === 'kalender' ? '' : 'hidden' ?>>
    <div class="litdesk-metric-strip">
        <div class="litdesk-metric-item">
            <span class="litdesk-metric-dot litdesk-dot-blue" aria-hidden="true"></span>
            <span class="litdesk-metric-val"><?= number_format((int)$kpi['total'], 0, ',', '.') ?></span>
            <span class="litdesk-metric-lbl">Total Kegiatan (<?= (int)$selectedYear ?>)</span>
        </div>
        <div class="litdesk-metric-item">
            <span class="litdesk-metric-dot litdesk-dot-accent" aria-hidden="true"></span>
            <span class="litdesk-metric-val"><?= number_format((int)$kpi['executed'], 0, ',', '.') ?></span>
            <span class="litdesk-metric-lbl">Terlaksana</span>
        </div>
        <div class="litdesk-metric-item">
            <span class="litdesk-metric-dot litdesk-dot-amber" aria-hidden="true"></span>
            <span class="litdesk-metric-val"><?= number_format((int)$kpi['total_attendees'], 0, ',', '.') ?></span>
            <span class="litdesk-metric-lbl">Total Peserta Hadir</span>
        </div>
    </div>

    <?php if ($can_write && !empty($pendingH1Count)): ?>
        <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap litdesk-gap-sm py-2 mb-3" role="status">
            <div class="small">
                <strong>Pengingat H-1 Tersedia:</strong>
                Ada <strong><?= (int)$pendingH1Count ?></strong> pendaftar untuk kegiatan esok hari yang belum dikirimi email pengingat.
            </div>
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>" class="mb-0" data-confirm="Kirim email pengingat H-1 ke <?= (int)$pendingH1Count ?> pendaftar kegiatan besok?">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="lit_action" value="send_h1_reminders">
                <button type="submit" class="btn btn-sm btn-litdesk-primary">Kirim Pengingat H-1 (<?= (int)$pendingH1Count ?>)</button>
            </form>
        </div>
    <?php endif; ?>

    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-header">
            <h3 class="litdesk-card-title">Kalender Kegiatan Tahun <?= (int)$selectedYear ?></h3>
            <form method="get" action="<?= InputHelper::e($_SERVER['PHP_SELF']) ?>" class="form-inline litdesk-filter-bar">
                <input type="hidden" name="mod" value="<?= InputHelper::e($litdeskMod) ?>">
                <input type="hidden" name="id" value="<?= InputHelper::e($_GET['id'] ?? '') ?>">
                <label class="small font-weight-bold mr-2" for="filterLitYear">Tahun:</label>
                <select id="filterLitYear" name="tahun" class="form-control form-control-sm mr-2 js-litdesk-auto-submit">
                    <?php for ($y = (int)date('Y') + 1; $y >= (int)date('Y') - 4; $y--): ?>
                        <option value="<?= $y ?>" <?= $y === $selectedYear ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-secondary">Tampilkan</button>
                <a href="<?= InputHelper::e(Http::adminPluginUrl(['tahun' => $selectedYear, 'export' => 'csv'])) ?>"
                   class="btn btn-sm btn-outline-secondary ml-2 notAJAX"
                   title="Unduh rekap kalender kegiatan tahun <?= (int)$selectedYear ?> (CSV)">
                    Ekspor CSV
                </a>
            </form>
        </div>

        <div class="p-0">
            <?php if (empty($events)): ?>
                <div class="litdesk-empty">
                    <div class="litdesk-empty-title">Belum ada jadwal kegiatan pada tahun <?= (int)$selectedYear ?></div>
                    <div class="litdesk-empty-sub">
                        Tambahkan jadwal kelas literasi informasi atau orientasi mahasiswa baru agar pemustaka dapat melihat agenda dan mengisi presensi di OPAC.
                    </div>
                    <?php if ($can_write): ?>
                        <button type="button" class="btn btn-sm btn-litdesk-primary" data-toggle="modal" data-target="#modalCreateLit">
                            + Tambah Jadwal Kegiatan
                        </button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="s-table table table-bordered table-striped litdesk-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kegiatan</th>
                                <th>Peserta &amp; Evaluasi</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($events as $ev): ?>
                                <?php
                                $atts = $attendeesByEvent[$ev['id_kegiatan']] ?? [];
                                $regCnt = (int)($registeredCounts[$ev['id_kegiatan']] ?? 0);
                                $quota = isset($ev['kuota_peserta']) && $ev['kuota_peserta'] !== null ? (int)$ev['kuota_peserta'] : 0;
                                $isWajibDaftar = !empty($ev['wajib_daftar']);
                                $modePres = (string)($ev['mode_presensi'] ?? 'OTOMATIS_HARI_H');
                                $batasInputVal = !empty($ev['batas_pendaftaran']) ? str_replace(' ', 'T', substr((string)$ev['batas_pendaftaran'], 0, 16)) : '';
                                $jmInputVal = !empty($ev['jam_mulai']) ? substr((string)$ev['jam_mulai'], 0, 5) : '';
                                $jsInputVal = !empty($ev['jam_selesai']) ? substr((string)$ev['jam_selesai'], 0, 5) : '';
                                $progShort = $litPrograms[$ev['kategori_program']]['singkat'] ?? $ev['kategori_program'];
                                $buktiUrl = '';
                                if (!empty($ev['file_bukti'])) {
                                    $buktiUrl = $swb . $ev['file_bukti'];
                                } elseif (!empty($ev['link_dokumen_bukti'])) {
                                    $buktiUrl = $ev['link_dokumen_bukti'];
                                } elseif (!empty($ev['link_daftar_hadir'])) {
                                    $buktiUrl = $ev['link_daftar_hadir'];
                                }
                                ?>
                                <tr>
                                    <td class="litdesk-nowrap">
                                        <div class="font-weight-bold"><?= InputHelper::e($ev['tanggal_pelaksanaan']) ?></div>
                                        <div class="small text-muted mb-1"><?= InputHelper::e($ev['jam_pelaksanaan'] ?: '-') ?></div>
                                        <?php $pillStatus = (string)$ev['status_kegiatan']; $pillExtraClass = ''; require dirname(__DIR__, 2) . '/partials/status-pill.php'; ?>
                                    </td>
                                    <td class="litdesk-col-wide">
                                        <div class="font-weight-bold">
                                            <?= InputHelper::e($ev['judul_kegiatan']) ?>
                                            <?php if ((int)$ev['is_orientasi_maba'] === 1): ?>
                                                <span class="litdesk-pill litdesk-pill--info ml-1">Orientasi Maba</span>
                                            <?php endif; ?>
                                            <?php if ($isWajibDaftar): ?>
                                                <span class="litdesk-pill litdesk-pill--accent ml-1">Wajib Daftar</span>
                                            <?php else: ?>
                                                <span class="litdesk-pill litdesk-pill--neutral ml-1">Presensi Langsung</span>
                                            <?php endif; ?>
                                            <?php if ($modePres === 'BUKA'): ?>
                                                <span class="litdesk-pill litdesk-pill--success ml-1">Presensi Buka</span>
                                            <?php elseif ($modePres === 'TUTUP'): ?>
                                                <span class="litdesk-pill litdesk-pill--danger ml-1">Presensi Tutup</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small text-muted mt-1">
                                            <?= InputHelper::e($progShort) ?> &middot;
                                            <?= InputHelper::e($ev['metode']) ?> &middot;
                                            <?= InputHelper::e($ev['narasumber']) ?>
                                        </div>
                                    </td>
                                    <td class="litdesk-nowrap">
                                        <?php if ($isWajibDaftar || $regCnt > 0): ?>
                                            <div class="small">
                                                <strong><?= $regCnt ?></strong><?= $quota > 0 ? '/' . $quota : '' ?> terdaftar
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <strong><?= (int)$ev['jumlah_peserta_hadir'] ?></strong> hadir
                                            <?php if ($ev['skor_evaluasi_rata2'] !== null && (float)$ev['skor_evaluasi_rata2'] > 0): ?>
                                                <span class="text-muted">&middot; &#9733; <?= number_format((float)$ev['skor_evaluasi_rata2'], 2) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($buktiUrl !== ''): ?>
                                            <div class="small mt-1">
                                                <a href="<?= InputHelper::e($buktiUrl) ?>" target="_blank" rel="noopener noreferrer" class="text-primary notAJAX">Bukti &nearr;</a>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right litdesk-nowrap">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary js-btn-edit-lit"
                                                data-id="<?= InputHelper::e($ev['id_kegiatan']) ?>"
                                                data-judul="<?= InputHelper::e($ev['judul_kegiatan']) ?>"
                                                data-status="<?= InputHelper::e($ev['status_kegiatan']) ?>"
                                                data-hadir="<?= (int)$ev['jumlah_peserta_hadir'] ?>"
                                                data-ori="<?= (int)$ev['is_orientasi_maba'] ?>"
                                                data-eval="<?= InputHelper::e($ev['ringkasan_evaluasi'] ?? '') ?>"
                                                data-lh="<?= InputHelper::e($ev['link_daftar_hadir'] ?? '') ?>"
                                                data-lb="<?= InputHelper::e($ev['link_dokumen_bukti'] ?? '') ?>"
                                                data-kuota="<?= $quota ?>"
                                                data-batas="<?= InputHelper::e($batasInputVal) ?>"
                                                data-jm="<?= InputHelper::e($jmInputVal) ?>"
                                                data-js="<?= InputHelper::e($jsInputVal) ?>"
                                                data-mp="<?= InputHelper::e($modePres) ?>"
                                                data-wd="<?= $isWajibDaftar ? '1' : '0' ?>">
                                            <?= $can_write ? 'Evaluasi' : 'Detail' ?>
                                        </button>

                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary ml-1 js-btn-attendees-lit"
                                                data-id="<?= InputHelper::e($ev['id_kegiatan']) ?>"
                                                data-judul="<?= InputHelper::e($ev['judul_kegiatan']) ?>"
                                                data-can-write="<?= $can_write ? '1' : '0' ?>"
                                                data-csv-url="<?= InputHelper::e(Http::adminPluginUrl(['export' => 'csv', 'scope' => 'event', 'id_kegiatan' => $ev['id_kegiatan']])) ?>">
                                            Peserta (<?= $regCnt > 0 ? ($regCnt . ' / ' . count($atts)) : count($atts) ?>)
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
                $pgLabel = 'kegiatan';
                $pgUrlBuilder = static function (int $p) use ($selectedYear): string {
                    return Http::adminPluginUrl(['tahun' => $selectedYear, 'page' => $p]);
                };
                require dirname(__DIR__, 2) . '/partials/pagination.php';
                ?>
            <?php endif; ?>
        </div>
    </div>
</div>
