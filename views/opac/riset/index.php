<?php
/**
 * LitDesk — View OPAC: Konsultasi Riset (Daftar Topik + Panel Pendaftaran Sticky)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');

$firstSelectedTopicName = '';
foreach ($quotaSummary as $cKey => $qVal) {
    if (!empty($qVal['aktif'])) {
        $firstSelectedTopicName = (string)$qVal['nama'];
        break;
    }
}
?>
<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="litdesk-card">
            <div class="litdesk-card__head litdesk-card-head">Pilih Topik Bimbingan</div>
            <div class="litdesk-card__body litdesk-card-body">
                <?php $firstKr = true; ?>
                <?php foreach ($quotaSummary as $code => $qItem): ?>
                    <?php if (!$qItem['aktif']) continue; ?>
                    <?php
                    $ev = $qItem['eval'];
                    $barTone = 'neutral';
                    $pillTone = 'neutral';
                    if ($ev['status'] === 'WAITING_FOR_QUOTA') { $barTone = 'warn'; $pillTone = 'warn'; }
                    elseif ($ev['status'] === 'READY_TO_SCHEDULE') { $barTone = 'success'; $pillTone = 'success'; }
                    elseif ($ev['status'] === 'OVER_CAPACITY_SPLIT') { $barTone = 'info'; $pillTone = 'info'; }
                    $tj = $qItem['target_jurusan'] ?? 'SEMUA';
                    $tjName = ($tj === 'SEMUA') ? ('Semua ' . $unitLabel) : ($departments[$tj]['nama'] ?? $tj);
                    ?>
                    <div class="litdesk-topic-card <?= $firstKr ? 'is-selected' : '' ?>"
                         role="button"
                         tabindex="0"
                         aria-pressed="<?= $firstKr ? 'true' : 'false' ?>"
                         data-quota-code="<?= InputHelper::e($code) ?>"
                         data-topic-name="<?= InputHelper::e($qItem['nama']) ?>">
                        <div class="litdesk-topic-head">
                            <span class="litdesk-topic-name"><?= InputHelper::e($qItem['singkat'] ?: $qItem['nama']) ?></span>
                            <span class="litdesk-pill litdesk-pill--<?= $pillTone ?> quota-badge"><?= InputHelper::e($formatCompactQuota($ev)) ?></span>
                        </div>
                        <div class="litdesk-topic-bar-row">
                            <div class="litdesk-progress" aria-hidden="true">
                                <div class="litdesk-progress__bar litdesk-progress__bar--<?= $barTone ?> quota-bar" style="width: <?= (int)$ev['max_progress_pct'] ?>%;"></div>
                            </div>
                            <?php if (!empty($qItem['pdf_bahan_ajar'])): ?>
                                <a href="<?= InputHelper::e($swb . $qItem['pdf_bahan_ajar']) ?>" target="_blank" rel="noopener noreferrer"
                                   class="litdesk-pdf-mini js-litdesk-stop-prop">
                                    &#128196; Unduh Modul PDF
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="litdesk-topic-details">
                            <?php if (!empty($qItem['deskripsi'])): ?>
                                <div class="mb-1"><?= InputHelper::e($qItem['deskripsi']) ?></div>
                            <?php endif; ?>
                            <div class="small text-muted">
                                Kuota: <?= (int)($qItem['min_peserta'] ?? 3) ?>&ndash;<?= (int)($qItem['max_peserta'] ?? 5) ?> peserta
                                &middot; Durasi: <?= (int)($qItem['durasi_menit'] ?? 90) ?> menit
                                &middot; Target: <?= InputHelper::e($tjName) ?>
                            </div>
                            <?php if (!empty($qItem['batasan'])): ?>
                                <div class="small text-muted mt-1"><em>Catatan: <?= InputHelper::e($qItem['batasan']) ?></em></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php $firstKr = false; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="litdesk-sticky-panel">
            <div class="litdesk-card">
                <div class="litdesk-card__head litdesk-card-head">Pendaftaran Konsultasi Riset</div>
                <div class="litdesk-card__body litdesk-card-body">
                    <?php if ($firstSelectedTopicName !== ''): ?>
                        <div class="litdesk-selected-summary">
                            <div class="small text-muted">Topik dipilih:</div>
                            <strong id="risetSelectedTopicLabel"><?= InputHelper::e($firstSelectedTopicName) ?></strong>
                        </div>
                    <?php endif; ?>

                    <?php if ($reqMemRiset && !$verifiedMember): ?>
                        <div id="litdeskLoginRequiredRiset" class="p-3 bg-light border rounded">
                            <div class="font-weight-bold small mb-2">Masuk Area Anggota Diperlukan</div>
                            <p class="small text-muted mb-3">
                                Untuk mendaftar sesi Konsultasi Riset, silakan masuk terlebih dahulu menggunakan akun Area Anggota perpustakaan Anda.
                            </p>
                            <a href="<?= InputHelper::e($memberLoginUrl) ?>" class="btn btn-sm litdesk-btn-primary btn-block">
                                Masuk ke Area Anggota &rarr;
                            </a>
                            <p class="small text-muted mt-3 mb-0">
                                Belum punya kata sandi? Hubungi meja sirkulasi perpustakaan untuk aktivasi atau pengaturan kata sandi akun Area Anggota Anda.
                            </p>
                        </div>
                    <?php endif; ?>

                    <div class="js-member-form-wrap <?= (!$reqMemRiset || $verifiedMember) ? '' : 'd-none' ?>">
                        <?php if ($verifiedMember): ?>
                            <div class="litdesk-verified-box d-flex justify-content-between align-items-start flex-wrap litdesk-gap-sm">
                                <div class="small">
                                    <strong class="js-ver-name"><?= InputHelper::e($verifiedMember['member_name'] ?? '') ?></strong>
                                    (<code class="js-ver-mid"><?= InputHelper::e($verifiedMember['member_id'] ?? '') ?></code>)<br>
                                    <span class="text-muted js-ver-meta"><?= InputHelper::e(($verifiedMember['peran'] ?? '') . ' · ' . ($verifiedMember['nama_prodi'] ?? '')) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?= InputHelper::e($selfUrl . '&tab=riset') ?>" class="litdesk-ajax-form" data-form-type="riset">
                            <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                            <input type="hidden" name="litdesk_action" value="submit_riset">

                            <?php if (!$reqMemRiset && !$verifiedMember): ?>
                                <div class="alert alert-light border small py-2 px-3 mb-3" id="litdeskGuestNoticeRiset">
                                    <div>Anda mengisi sebagai pengunjung umum (riwayat tidak ditautkan ke Area Anggota).</div>
                                    <a href="<?= InputHelper::e($memberLoginUrl) ?>" class="font-weight-bold d-inline-block mt-1">Sudah punya akun? Masuk Area Anggota &rarr;</a>
                                </div>
                                <div class="form-group">
                                    <label class="small font-weight-bold" for="risGuestNama">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" id="risGuestNama" name="nama_pemustaka" class="form-control" required maxlength="120">
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-6">
                                        <label class="small font-weight-bold" for="risGuestPeran">Peran</label>
                                        <select id="risGuestPeran" name="peran" class="form-control">
                                            <?php foreach ($validRoles as $vr): ?>
                                                <option value="<?= InputHelper::e($vr) ?>" <?= $vr === 'Umum' ? 'selected' : '' ?>><?= InputHelper::e($vr) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group col-6">
                                        <label class="small font-weight-bold" for="risGuestProdi"><?= InputHelper::e($unitLabel) ?></label>
                                        <select id="risGuestProdi" name="kode_prodi" class="form-control">
                                            <?php foreach ($departments as $dCode => $dMeta): ?>
                                                <option value="<?= InputHelper::e($dCode) ?>" <?= $dCode === 'EKSTERNAL' ? 'selected' : '' ?>><?= InputHelper::e($dMeta['nama']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="small font-weight-bold" for="risGuestKontak">Email / No. HP <span class="text-danger">*</span></label>
                                    <input type="text" id="risGuestKontak" name="kontak" class="form-control" required maxlength="100">
                                </div>
                            <?php else: ?>
                                <input type="hidden" name="member_id" class="js-hidden-mid" value="<?= InputHelper::e($verifiedMember['member_id'] ?? '') ?>">
                            <?php endif; ?>

                            <div class="form-group">
                                <label class="small font-weight-bold" for="selectJenisRiset">Topik Bimbingan <span class="text-danger">*</span></label>
                                <select name="jenis_konsultasi" id="selectJenisRiset" class="form-control" required>
                                    <?php foreach ($researchServices as $krCode => $krMeta): ?>
                                        <?php if (!in_array($krCode, $activeKrCodes, true)) continue; ?>
                                        <option value="<?= InputHelper::e($krCode) ?>"><?= InputHelper::e($krMeta['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="small font-weight-bold" for="risTopikInput">Rencana Topik Riset &amp; Kendala <span class="text-danger">*</span></label>
                                <textarea id="risTopikInput" name="topik_riset" class="form-control" rows="4" required maxlength="2000"
                                          placeholder="Ceritakan singkat topik penelitian Anda dan bagian yang ingin dikonsultasikan..."></textarea>
                            </div>

                            <button type="submit" class="btn litdesk-btn-primary btn-block">Daftar Konsultasi Riset</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
