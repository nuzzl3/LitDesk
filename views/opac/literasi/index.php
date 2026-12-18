<?php
/**
 * LitDesk — View OPAC: Literasi Informasi (Agenda Terpaginasi 10/hal, Pendaftaran Wajib & Bahan Ajar PDF)
 * (UB-15 / LAP-20261128-02 — Transisi aman: kegiatan lama wajib_daftar=0 tetap bisa presensi langsung)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;
use LitDesk\LiterasiPolicy;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-tabs litdesk-utabs" id="litUnderlineTabs" role="tablist" aria-label="Menu Literasi Informasi">
    <button type="button"
            class="litdesk-tabs__btn litdesk-utab-btn <?= $litSubtab === 'agenda' ? 'active is-active' : '' ?>"
            data-lit-mode="agenda"
            id="btnLitTabAgenda"
            role="tab"
            aria-selected="<?= $litSubtab === 'agenda' ? 'true' : 'false' ?>"
            aria-controls="lit-mode-agenda"
            tabindex="<?= $litSubtab === 'agenda' ? '0' : '-1' ?>">
        Agenda, Pendaftaran &amp; Presensi
    </button>
    <button type="button"
            class="litdesk-tabs__btn litdesk-utab-btn <?= $litSubtab === 'materi' ? 'active is-active' : '' ?>"
            data-lit-mode="materi"
            id="btnLitTabMateri"
            role="tab"
            aria-selected="<?= $litSubtab === 'materi' ? 'true' : 'false' ?>"
            aria-controls="lit-mode-materi"
            tabindex="<?= $litSubtab === 'materi' ? '0' : '-1' ?>">
        Program &amp; Bahan Ajar (PDF)
    </button>
</div>

<div id="lit-mode-agenda" class="<?= $litSubtab === 'agenda' ? '' : 'd-none' ?>" role="tabpanel" aria-labelledby="btnLitTabAgenda">
    <div class="litdesk-card">
        <?php if (empty($litEvents)): ?>
            <div class="text-center py-5 px-3 text-muted small">
                Belum ada jadwal kelas literasi yang dibuka saat ini.
            </div>
        <?php else: ?>
            <?php foreach ($litEvents as $ev): ?>
                <?php
                $kegId = (string)$ev['id_kegiatan'];
                $isPdfFile = !empty($ev['file_bukti']) && strtolower(pathinfo((string)$ev['file_bukti'], PATHINFO_EXTENSION)) === 'pdf';
                $metaParts = [];
                if (!empty($ev['jam_pelaksanaan'])) $metaParts[] = $ev['jam_pelaksanaan'];
                if (!empty($ev['metode'])) $metaParts[] = $ev['metode'];
                if (!empty($ev['lokasi_atau_link'])) $metaParts[] = $ev['lokasi_atau_link'];
                if (!empty($ev['narasumber'])) $metaParts[] = $ev['narasumber'];

                $requiresReg = LiterasiPolicy::requiresRegistration($ev);
                $activeRegCount = (int)($litRegisteredCounts[$kegId] ?? 0);
                $quota = isset($ev['kuota_peserta']) && $ev['kuota_peserta'] !== null ? (int)$ev['kuota_peserta'] : 0;
                $regState = LiterasiPolicy::isRegistrationOpen($ev, $activeRegCount);
                $presWin = LiterasiPolicy::isPresensiWindowOpen($ev);
                $mState = $litMemberStatusMap[$kegId] ?? ['registered' => false, 'status_pendaftaran' => null, 'id_pendaftaran' => null, 'attended' => false, 'id_presensi' => null];
                $canCancel = $mState['registered'] ? LiterasiPolicy::canMemberCancel($ev, $mState['attended']) : ['ok' => false, 'reason' => ''];
                ?>
                <div class="litdesk-agenda-row" data-lit-event-row="<?= InputHelper::e($kegId) ?>">
                    <div class="litdesk-agenda-main">
                        <div class="mb-1 d-flex align-items-center flex-wrap litdesk-gap-sm">
                            <span class="litdesk-agenda-date"><?= InputHelper::e($ev['tanggal_pelaksanaan']) ?></span>
                            <?php
                            $pillStatus = (string)$ev['status_kegiatan'];
                            $pillExtraClass = '';
                            require dirname(__DIR__, 2) . '/partials/status-pill.php';
                            ?>
                            <?php if ((int)$ev['is_orientasi_maba'] === 1): ?>
                                <span class="litdesk-pill litdesk-pill--accent">Orientasi Mahasiswa Baru</span>
                            <?php endif; ?>
                            <?php if ($requiresReg): ?>
                                <?php if ($quota > 0): ?>
                                    <span class="litdesk-pill <?= $regState['is_full'] ? 'litdesk-pill--danger' : 'litdesk-pill--neutral' ?>">
                                        <?= $regState['is_full'] ? "Kuota Penuh ({$activeRegCount}/{$quota})" : "Kuota {$activeRegCount}/{$quota}" ?>
                                    </span>
                                <?php elseif ($activeRegCount > 0): ?>
                                    <span class="litdesk-pill litdesk-pill--neutral"><?= $activeRegCount ?> terdaftar</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <div class="litdesk-agenda-title"><?= InputHelper::e($ev['judul_kegiatan']) ?></div>
                        <div class="small text-muted mt-1"><?= InputHelper::e(implode(' · ', $metaParts)) ?></div>
                        <?php if ($requiresReg && !empty($ev['batas_pendaftaran'])): ?>
                            <div class="small text-muted mt-1">Batas pendaftaran: <?= InputHelper::e(litdesk_format_short_datetime((string)$ev['batas_pendaftaran'])) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex align-items-center flex-wrap litdesk-gap-sm">
                        <?php if ($isPdfFile): ?>
                            <a href="<?= InputHelper::e($swb . $ev['file_bukti']) ?>" target="_blank" rel="noopener noreferrer" class="litdesk-pdf-mini">
                                &#128196; Unduh PDF
                            </a>
                        <?php endif; ?>

                        <?php if ($mState['attended']): ?>
                            <span class="litdesk-pill litdesk-pill--success">&#10003; Sudah Hadir (<?= InputHelper::e((string)$mState['id_presensi']) ?>)</span>
                        <?php elseif (!$requiresReg): ?>
                            <?php if ($presWin['open']): ?>
                                <button type="button"
                                        class="btn btn-sm litdesk-btn-primary js-open-presensi-modal"
                                        data-keg="<?= InputHelper::e($kegId) ?>"
                                        data-judul="<?= InputHelper::e($ev['judul_kegiatan']) ?>"
                                        data-tanggal="<?= InputHelper::e($ev['tanggal_pelaksanaan']) ?>">
                                    Isi Presensi
                                </button>
                            <?php else: ?>
                                <span class="litdesk-pill litdesk-pill--neutral">Presensi Ditutup</span>
                            <?php endif; ?>
                        <?php elseif ($mState['registered']): ?>
                            <span class="litdesk-pill litdesk-pill--info">&#10003; Terdaftar (<?= InputHelper::e((string)$mState['id_pendaftaran']) ?>)</span>
                            <?php if ($presWin['open']): ?>
                                <button type="button"
                                        class="btn btn-sm litdesk-btn-primary js-open-presensi-modal"
                                        data-keg="<?= InputHelper::e($kegId) ?>"
                                        data-judul="<?= InputHelper::e($ev['judul_kegiatan']) ?>"
                                        data-tanggal="<?= InputHelper::e($ev['tanggal_pelaksanaan']) ?>">
                                    Isi Presensi
                                </button>
                            <?php else: ?>
                                <span class="small text-muted" title="<?= InputHelper::e($presWin['reason']) ?>">
                                    Presensi dibuka <?= InputHelper::e($ev['tanggal_pelaksanaan']) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($canCancel['ok']): ?>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger js-lit-cancel-btn"
                                        data-keg="<?= InputHelper::e($kegId) ?>"
                                        data-judul="<?= InputHelper::e($ev['judul_kegiatan']) ?>">
                                    Batalkan
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if (!$verifiedMember): ?>
                                <?php if ($regState['open']): ?>
                                    <button type="button"
                                            class="btn btn-sm litdesk-btn-primary js-open-presensi-modal"
                                            data-keg="<?= InputHelper::e($kegId) ?>"
                                            data-judul="<?= InputHelper::e($ev['judul_kegiatan']) ?>"
                                            data-tanggal="<?= InputHelper::e($ev['tanggal_pelaksanaan']) ?>">
                                        Daftar Kegiatan
                                    </button>
                                <?php else: ?>
                                    <span class="litdesk-pill litdesk-pill--neutral"><?= $regState['is_full'] ? 'Kuota Penuh' : 'Pendaftaran Ditutup' ?></span>
                                <?php endif; ?>
                            <?php elseif ($regState['open']): ?>
                                <button type="button"
                                        class="btn btn-sm litdesk-btn-primary js-lit-register-btn"
                                        data-keg="<?= InputHelper::e($kegId) ?>"
                                        data-judul="<?= InputHelper::e($ev['judul_kegiatan']) ?>">
                                    Daftar Kegiatan
                                </button>
                            <?php else: ?>
                                <span class="litdesk-pill <?= $regState['is_full'] ? 'litdesk-pill--danger' : 'litdesk-pill--neutral' ?>">
                                    <?= $regState['is_full'] ? 'Kuota Penuh' : 'Pendaftaran Ditutup' ?>
                                </span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php
            $pgTotal = $litPagination['total'];
            $pgPage = $litPagination['page'];
            $pgPerPage = $litPagination['per_page'];
            $pgTotalPages = $litPagination['total_pages'];
            $pgLabel = 'kegiatan';
            $pgUrlBuilder = static function (int $p) use ($selfUrl): string {
                return $selfUrl . '&tab=literasi&sub=agenda&page=' . $p;
            };
            require dirname(__DIR__, 2) . '/partials/pagination.php';
            ?>
        <?php endif; ?>
    </div>
</div>

<div id="lit-mode-materi" class="<?= $litSubtab === 'materi' ? '' : 'd-none' ?>" role="tabpanel" aria-labelledby="btnLitTabMateri">
    <div class="row">
        <?php foreach ($litPrograms as $lpCode => $lp): ?>
            <?php
            $tj = $lp['target_jurusan'] ?? 'SEMUA';
            $tjName = ($tj === 'SEMUA') ? ('Semua ' . $unitLabel) : ($departments[$tj]['nama'] ?? $tj);
            ?>
            <div class="col-md-4 mb-3">
                <div class="litdesk-er-card d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <code><?= InputHelper::e($lpCode) ?></code>
                            <span class="small text-muted"><?= InputHelper::e($tjName) ?></span>
                        </div>
                        <h6 class="litdesk-er-title mb-2"><?= InputHelper::e($lp['singkat'] ?? $lp['nama']) ?></h6>
                        <p class="small text-muted mb-3"><?= InputHelper::e($lp['deskripsi'] ?? '') ?></p>
                    </div>
                    <?php if (!empty($lp['pdf_bahan_ajar'])): ?>
                        <a href="<?= InputHelper::e($swb . $lp['pdf_bahan_ajar']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                            &#128196; <?= InputHelper::e($lp['pdf_label'] ?: 'Unduh Bahan Ajar (PDF)') ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require __DIR__ . '/modal-presensi.php'; ?>
