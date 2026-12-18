<?php
/**
 * LitDesk — View Admin: Rekap Laporan Bulanan & Tahunan Lintas 3 Layanan (S5-03)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');

$refSum = $summary['ref'];
$risSum = $summary['riset'];
$litSum = $summary['lit'];
$visibleMonths = [];
foreach ($monthlyData['months'] as $mNum => $mRow) {
    if ($selectedMonth === null || $mNum === $selectedMonth) {
        $visibleMonths[$mNum] = $mRow;
    }
}
$totals = $monthlyData['totals'];
?>
<div class="litdesk-print-only mb-3">
    <h3 class="mb-1"><?= InputHelper::e((string)($litdeskSettings['library_name_resolved'] ?? 'Perpustakaan Kampus')) ?></h3>
    <div class="small">Laporan Rekap Layanan LitDesk &mdash; Periode: <strong><?= InputHelper::e($periodLabel) ?></strong> &middot; Dicetak: <?= InputHelper::e(date('d/m/Y H:i')) ?></div>
</div>

<div class="litdesk-card mb-3 litdesk-no-print">
    <div class="litdesk-card__body litdesk-card-body py-3 d-flex justify-content-between align-items-center flex-wrap litdesk-gap-sm">
        <form method="get" action="<?= InputHelper::e($_SERVER['PHP_SELF']) ?>" class="form-inline litdesk-filter-bar">
            <input type="hidden" name="mod" value="<?= InputHelper::e($litdeskMod) ?>">
            <input type="hidden" name="id" value="<?= InputHelper::e($_GET['id'] ?? '') ?>">
            <label class="small font-weight-bold mr-2" for="filterRekapTahun">Tahun:</label>
            <select id="filterRekapTahun" name="tahun" class="form-control form-control-sm mr-2 js-litdesk-auto-submit">
                <?php foreach ($availableYears as $yr): ?>
                    <option value="<?= (int)$yr ?>" <?= (int)$yr === $selectedYear ? 'selected' : '' ?>><?= (int)$yr ?></option>
                <?php endforeach; ?>
            </select>
            <label class="small font-weight-bold mr-2" for="filterRekapBulan">Bulan:</label>
            <select id="filterRekapBulan" name="bulan" class="form-control form-control-sm mr-2 js-litdesk-auto-submit">
                <option value="0" <?= $selectedMonth === null ? 'selected' : '' ?>>Semua Bulan (Rekap Tahunan)</option>
                <?php foreach ($monthNames as $mNum => $mName): ?>
                    <option value="<?= (int)$mNum ?>" <?= $selectedMonth === (int)$mNum ? 'selected' : '' ?>><?= InputHelper::e($mName) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-secondary">Tampilkan</button>
        </form>
        <div class="d-flex flex-wrap litdesk-gap-sm">
            <a href="<?= InputHelper::e($csvMonthlyUrl) ?>" class="btn btn-sm btn-default notAJAX" title="Unduh tabel rekap bulanan (CSV)">Ekspor CSV Bulanan</a>
            <a href="<?= InputHelper::e($csvUnitUrl) ?>" class="btn btn-sm btn-default notAJAX" title="Unduh sebaran per <?= InputHelper::e($unitLbl) ?> (CSV)">Ekspor CSV Unit</a>
        </div>
    </div>
    <div class="px-3 pb-3 pt-2 border-top d-flex justify-content-between align-items-center flex-wrap litdesk-gap-sm bg-light">
        <span class="font-weight-bold text-muted">Ekspor CSV Detail per Layanan (Tahun <?= (int)$selectedYear ?>):</span>
        <div class="d-flex flex-wrap litdesk-gap-sm">
            <a href="<?= InputHelper::e($csvRefUrl) ?>" class="btn btn-sm btn-outline-secondary notAJAX" title="Unduh detail tiket & log Reference Desk (CSV)">CSV Reference Desk</a>
            <a href="<?= InputHelper::e($csvRisetReqUrl) ?>" class="btn btn-sm btn-outline-secondary notAJAX" title="Unduh daftar pendaftar Konsultasi Riset (CSV)">CSV Pendaftar Riset</a>
            <a href="<?= InputHelper::e($csvRisetSesUrl) ?>" class="btn btn-sm btn-outline-secondary notAJAX" title="Unduh daftar sesi & logbook Konsultasi Riset (CSV)">CSV Sesi Riset</a>
            <a href="<?= InputHelper::e($csvLitUrl) ?>" class="btn btn-sm btn-outline-secondary notAJAX" title="Unduh kalender & evaluasi Literasi Informasi (CSV)">CSV Kalender Literasi</a>
        </div>
    </div>
</div>

<?php if ($exportTruncated): ?>
    <div class="alert alert-warning litdesk-no-print" role="alert">
        Data tahun <?= (int)$selectedYear ?> mencapai batas ekspor <?= number_format($exportLimit, 0, ',', '.') ?> baris.
        CSV Reference Desk / Pendaftar Riset hanya memuat baris terbaru.
    </div>
<?php endif; ?>

<div class="row mb-3">
    <div class="col-md-4 mb-2 mb-md-0">
        <div class="litdesk-card h-100 mb-0">
            <div class="litdesk-card__body litdesk-card-body">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Reference Desk</div>
                <div class="h4 font-weight-bold mb-1"><?= number_format((int)$refSum['total'], 0, ',', '.') ?> <span class="small font-weight-normal text-muted">interaksi</span></div>
                <div class="small text-muted">
                    Luring: <strong><?= number_format((int)$refSum['luring'], 0, ',', '.') ?></strong> &middot;
                    Daring: <strong><?= number_format((int)$refSum['daring'], 0, ',', '.') ?></strong><br>
                    Dijawab/Selesai: <strong><?= number_format((int)$refSum['resolved'], 0, ',', '.') ?></strong> &middot;
                    Rujuk Riset: <strong><?= number_format((int)$refSum['escalated'], 0, ',', '.') ?></strong><br>
                    Rata-rata durasi: <strong><?= $refSum['avg_duration'] !== null ? InputHelper::e(number_format((float)$refSum['avg_duration'], 1, ',', '.') . ' mnt') : '-' ?></strong>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-2 mb-md-0">
        <div class="litdesk-card h-100 mb-0">
            <div class="litdesk-card__body litdesk-card-body">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Konsultasi Riset</div>
                <div class="h4 font-weight-bold mb-1"><?= number_format((int)$risSum['sessions_done'], 0, ',', '.') ?> <span class="small font-weight-normal text-muted">sesi selesai</span></div>
                <div class="small text-muted">
                    Pendaftar masuk: <strong><?= number_format((int)$risSum['requests'], 0, ',', '.') ?></strong> &middot;
                    Terjadwal: <strong><?= number_format((int)$risSum['sessions_scheduled'], 0, ',', '.') ?></strong> sesi<br>
                    Peserta hadir: <strong><?= number_format((int)$risSum['participants_present'], 0, ',', '.') ?></strong>
                    dari <?= number_format((int)$risSum['participants_scheduled'], 0, ',', '.') ?> terjadwal
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="litdesk-card h-100 mb-0">
            <div class="litdesk-card__body litdesk-card-body">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Literasi Informasi</div>
                <div class="h4 font-weight-bold mb-1"><?= number_format((int)$litSum['attendees'], 0, ',', '.') ?> <span class="small font-weight-normal text-muted">peserta hadir</span></div>
                <div class="small text-muted">
                    Kegiatan terlaksana: <strong><?= number_format((int)$litSum['events_done'], 0, ',', '.') ?></strong>
                    (total <?= number_format((int)$litSum['events_total'], 0, ',', '.') ?>)<br>
                    Pendaftar aktif: <strong><?= number_format((int)$litSum['registrations'], 0, ',', '.') ?></strong> &middot;
                    Skor rata-rata: <strong><?= $litSum['avg_score'] !== null ? InputHelper::e(number_format((float)$litSum['avg_score'], 2, ',', '.') . ' / 5') : '-' ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="litdesk-card mb-3">
    <div class="litdesk-card__head litdesk-card-header">
        <h3 class="litdesk-card-title">Rekap Bulanan Lintas Layanan &mdash; <?= InputHelper::e($periodLabel) ?></h3>
    </div>
    <div class="p-0">
        <div class="table-responsive">
            <table class="s-table table table-bordered table-striped litdesk-table">
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th class="text-right">Ref Total (L/D)</th>
                        <th class="text-right">Ref Selesai</th>
                        <th class="text-right">Riset Daftar</th>
                        <th class="text-right">Riset Sesi</th>
                        <th class="text-right">Riset Hadir</th>
                        <th class="text-right">Lit Kelas</th>
                        <th class="text-right">Lit Hadir</th>
                        <th class="text-right">Skor Lit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($visibleMonths as $m): ?>
                        <tr>
                            <td class="font-weight-bold"><?= InputHelper::e($m['label']) ?></td>
                            <td class="text-right"><?= number_format((int)$m['ref_total'], 0, ',', '.') ?> <span class="small text-muted">(<?= (int)$m['ref_luring'] ?>/<?= (int)$m['ref_daring'] ?>)</span></td>
                            <td class="text-right"><?= number_format((int)$m['ref_resolved'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= number_format((int)$m['riset_requests'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= number_format((int)$m['riset_sessions_done'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= number_format((int)$m['riset_present'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= number_format((int)$m['lit_events_done'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= number_format((int)$m['lit_attendees'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= $m['lit_avg_score'] !== null ? InputHelper::e(number_format((float)$m['lit_avg_score'], 2, ',', '.')) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($selectedMonth === null && !empty($totals)): ?>
                        <tr class="font-weight-bold bg-light">
                            <td>TOTAL <?= (int)$selectedYear ?></td>
                            <td class="text-right"><?= number_format((int)$totals['ref_total'], 0, ',', '.') ?> (<?= (int)$totals['ref_luring'] ?>/<?= (int)$totals['ref_daring'] ?>)</td>
                            <td class="text-right"><?= number_format((int)$totals['ref_resolved'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= number_format((int)$totals['riset_requests'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= number_format((int)$totals['riset_sessions_done'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= number_format((int)$totals['riset_present'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= number_format((int)$totals['lit_events_done'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= number_format((int)$totals['lit_attendees'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= $totals['lit_avg_score'] !== null ? InputHelper::e(number_format((float)$totals['lit_avg_score'], 2, ',', '.')) : '-' ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-7 mb-3 mb-lg-0">
        <div class="litdesk-card h-100 mb-0">
            <div class="litdesk-card__head litdesk-card-header">
                <h3 class="litdesk-card-title">Sebaran per <?= InputHelper::e($unitLbl) ?></h3>
            </div>
            <div class="p-0">
                <?php if (empty($deptRows)): ?>
                    <div class="litdesk-empty py-4">
                        <div class="litdesk-empty-title">Belum ada data pada periode <?= InputHelper::e($periodLabel) ?></div>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="s-table table table-bordered table-striped litdesk-table">
                            <thead>
                                <tr>
                                    <th><?= InputHelper::e($unitLbl) ?></th>
                                    <th class="text-right">Ref</th>
                                    <th class="text-right">Riset</th>
                                    <th class="text-right">Literasi</th>
                                    <th class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($deptRows as $d): ?>
                                    <tr>
                                        <td>
                                            <strong><?= InputHelper::e($d['nama']) ?></strong>
                                            <span class="small text-muted">(<?= InputHelper::e($d['kode']) ?>)</span>
                                        </td>
                                        <td class="text-right"><?= number_format((int)$d['ref'], 0, ',', '.') ?></td>
                                        <td class="text-right"><?= number_format((int)$d['riset'], 0, ',', '.') ?></td>
                                        <td class="text-right"><?= number_format((int)$d['lit'], 0, ',', '.') ?></td>
                                        <td class="text-right font-weight-bold"><?= number_format((int)$d['total'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="litdesk-card h-100 mb-0">
            <div class="litdesk-card__head litdesk-card-header">
                <h3 class="litdesk-card-title">Sebaran per Peran Pemustaka</h3>
            </div>
            <div class="p-0">
                <div class="table-responsive">
                    <table class="s-table table table-bordered table-striped litdesk-table">
                        <thead>
                            <tr>
                                <th>Peran</th>
                                <th class="text-right">Ref</th>
                                <th class="text-right">Riset</th>
                                <th class="text-right">Literasi</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($roleRows as $rr): ?>
                                <tr>
                                    <td class="font-weight-bold"><?= InputHelper::e($rr['peran']) ?></td>
                                    <td class="text-right"><?= number_format((int)$rr['ref'], 0, ',', '.') ?></td>
                                    <td class="text-right"><?= number_format((int)$rr['riset'], 0, ',', '.') ?></td>
                                    <td class="text-right"><?= number_format((int)$rr['lit'], 0, ',', '.') ?></td>
                                    <td class="text-right font-weight-bold"><?= number_format((int)$rr['total'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
