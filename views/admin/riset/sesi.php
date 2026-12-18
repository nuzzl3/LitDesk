<?php
/**
 * LitDesk — View Admin Konsultasi Riset: Daftar Jadwal & Logbook Sesi Terpaginasi
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Http;
use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-subpane <?= $defaultSubtab === 'sesi' ? 'active is-active' : '' ?>" id="pane-riset-sesi" role="tabpanel" aria-labelledby="tabRisetSesi" <?= $defaultSubtab === 'sesi' ? '' : 'hidden' ?>>
    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-header">
            <h3 class="litdesk-card-title">Daftar Sesi Konsultasi Riset &amp; Arsip Logbook</h3>
            <a href="<?= InputHelper::e(Http::adminPluginUrl(['export' => 'csv', 'scope' => 'sessions'])) ?>"
               class="btn btn-sm btn-outline-secondary notAJAX"
               title="Unduh daftar jadwal dan logbook sesi konsultasi riset (CSV)">
                Ekspor CSV Sesi
            </a>
        </div>
        <div class="p-0">
            <?php if (empty($sessions)): ?>
                <div class="litdesk-empty">
                    <div class="litdesk-empty-title">Belum ada sesi konsultasi riset terjadwal</div>
                    <div class="litdesk-empty-sub">Jadwalkan sesi dari tab Antrean Pendaftar setelah pendaftar terkumpul.</div>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="s-table table table-bordered table-striped litdesk-table">
                        <thead>
                            <tr>
                                <th>Kode &amp; Waktu Sesi</th>
                                <th>Topik &amp; Pelaksanaan</th>
                                <th>Peserta &amp; Fase</th>
                                <th>Bukti Fisik</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sessions as $ses): ?>
                                <?php
                                $parts = $participantsBySession[$ses['id_sesi']] ?? [];
                                $krMeta = $researchServices[$ses['jenis_konsultasi']] ?? null;
                                ?>
                                <tr>
                                    <td class="litdesk-nowrap">
                                        <div class="font-weight-bold"><code><?= InputHelper::e($ses['id_sesi']) ?></code></div>
                                        <div><?= InputHelper::e($ses['tanggal_sesi']) ?></div>
                                        <div class="small text-muted"><?= InputHelper::e($ses['jam_sesi']) ?></div>
                                    </td>
                                    <td>
                                        <div>
                                            <span class="litdesk-pill litdesk-pill--neutral"><?= InputHelper::e($ses['jenis_konsultasi']) ?></span>
                                            <strong><?= InputHelper::e($krMeta['singkat'] ?? $ses['jenis_konsultasi']) ?></strong>
                                        </div>
                                        <div class="small text-muted mt-1">
                                            <?= InputHelper::e($ses['tipe_kelompok'] . ' · ' . $ses['metode'] . ' · ' . ($ses['lokasi_atau_link'] ?: '-')) ?><br>
                                            Pendamping: <?= InputHelper::e($ses['nama_pustakawan']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div>Hadir: <strong><?= (int)$ses['jumlah_peserta_hadir'] ?></strong> / <?= (int)$ses['jumlah_peserta_terjadwal'] ?> peserta</div>
                                        <div class="small text-muted">Fase: <?= InputHelper::e($ses['fase_selesai'] ?: 'Belum diisi') ?></div>
                                        <?php $pillStatus = (string)$ses['status_sesi']; $pillExtraClass = 'mt-1'; require dirname(__DIR__, 2) . '/partials/status-pill.php'; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($ses['file_bukti'])): ?>
                                            <a href="<?= InputHelper::e($swb . $ses['file_bukti']) ?>" target="_blank" rel="noopener noreferrer" class="litdesk-pill litdesk-pill--success notAJAX d-inline-block mb-1">Berkas Lokal &nearr;</a><br>
                                        <?php endif; ?>
                                        <?php if (!empty($ses['link_bukti'])): ?>
                                            <a href="<?= InputHelper::e($ses['link_bukti']) ?>" target="_blank" rel="noopener noreferrer" class="litdesk-pill litdesk-pill--info notAJAX d-inline-block">Tautan Bukti &nearr;</a>
                                        <?php endif; ?>
                                        <?php if (empty($ses['file_bukti']) && empty($ses['link_bukti'])): ?>
                                            <span class="small text-muted">Belum diunggah</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right litdesk-nowrap">
                                        <?php if ($can_write && $ses['status_sesi'] === 'TERJADWAL'): ?>
                                            <form method="post" action="<?= InputHelper::e($selfUrl) ?>" class="d-inline-block mr-1" data-confirm="Kirim ulang email notifikasi jadwal sesi <?= InputHelper::e($ses['id_sesi']) ?> ke seluruh peserta?">
                                                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                                                <input type="hidden" name="riset_action" value="resend_session_email">
                                                <input type="hidden" name="id_sesi" value="<?= InputHelper::e($ses['id_sesi']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Kirim ulang email notifikasi jadwal ke peserta sesi ini">Kirim Ulang Email</button>
                                            </form>
                                        <?php endif; ?>
                                        <button type="button"
                                                class="btn btn-sm <?= ($can_write && $ses['status_sesi'] === 'TERJADWAL') ? 'btn-litdesk-primary' : 'btn-outline-primary' ?> js-btn-open-logbook"
                                                data-sesi="<?= InputHelper::e($ses['id_sesi']) ?>"
                                                data-title="<?= InputHelper::e(($krMeta['singkat'] ?? $ses['jenis_konsultasi']) . ' (' . $ses['tanggal_sesi'] . ')') ?>"
                                                data-fase="<?= InputHelper::e($ses['fase_selesai'] ?? '') ?>"
                                                data-ringkasan="<?= InputHelper::e($ses['ringkasan_masalah'] ?? '') ?>"
                                                data-saran="<?= InputHelper::e($ses['saran_kunci'] ?? '') ?>"
                                                data-tl="<?= InputHelper::e($ses['tindak_lanjut'] ?? 'SELESAI') ?>"
                                                data-status="<?= InputHelper::e($ses['status_sesi']) ?>"
                                                data-link="<?= InputHelper::e($ses['link_bukti'] ?? '') ?>"
                                                data-participants="<?= InputHelper::e((string)json_encode(array_map(static function (array $p) use ($ses): array {
                                                    return [
                                                        'id' => (int)$p['id'],
                                                        'nama' => $p['nama_pemustaka'],
                                                        'mid' => $p['member_id'],
                                                        'prodi' => $p['kode_prodi'],
                                                        'checked' => ((int)$p['is_present'] === 1 || $ses['status_sesi'] === 'TERJADWAL'),
                                                    ];
                                                }, $parts), JSON_UNESCAPED_UNICODE)) ?>">
                                            <?= $can_write ? ($ses['status_sesi'] === 'TERJADWAL' ? 'Isi Logbook & Presensi' : 'Ubah Logbook') : 'Lihat Logbook' ?>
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
                $pgLabel = 'sesi';
                $pgUrlBuilder = static function (int $p): string {
                    return Http::adminPluginUrl(['subtab' => 'sesi', 'page' => $p]);
                };
                require dirname(__DIR__, 2) . '/partials/pagination.php';
                ?>
            <?php endif; ?>
        </div>
    </div>
</div>
