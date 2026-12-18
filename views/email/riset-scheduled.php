<?php
/**
 * LitDesk — Template Email HTML: Notifikasi Jadwal Sesi Konsultasi Riset (S5-02 / UX-04)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;
?>
<div style="font-family:Arial,sans-serif;color:#1e293b;line-height:1.6;max-width:600px;">
    <h3 style="color:<?= InputHelper::e($accent) ?>;margin-bottom:8px;">Jadwal Sesi Konsultasi Riset Anda Ditetapkan</h3>
    <p>Halo <strong><?= InputHelper::e($memberName) ?></strong>,</p>
    <p>Pendaftaran Konsultasi Riset Anda di <?= InputHelper::e($inst) ?> telah dijadwalkan dengan rincian berikut:</p>
    <div style="background:<?= InputHelper::e($accentSoft) ?>;border:1px solid <?= InputHelper::e($accentBorder) ?>;border-radius:8px;padding:12px 16px;margin:14px 0;">
        <div><strong>Kode Sesi:</strong> <span style="color:<?= InputHelper::e($accent) ?>;font-weight:bold;"><?= InputHelper::e($idSesi) ?></span></div>
        <div><strong>Program:</strong> <?= InputHelper::e($programCode) ?> &mdash; <?= InputHelper::e($programName) ?></div>
        <div><strong>Tanggal &amp; Jam:</strong> <?= InputHelper::e($tanggalSesi) ?> &middot; <?= InputHelper::e($jamSesi) ?></div>
        <div><strong>Metode:</strong> <?= InputHelper::e($metode) ?></div>
        <div><strong>Lokasi / Tautan:</strong>
            <?php if ($lokasiUrl !== ''): ?>
                <a href="<?= InputHelper::e($lokasiUrl) ?>" style="color:<?= InputHelper::e($accent) ?>;font-weight:bold;"><?= InputHelper::e($lokasiUrl) ?></a>
            <?php else: ?>
                <?= InputHelper::e($lokasi !== '' ? $lokasi : 'Ruang Konsultasi Riset Perpustakaan') ?>
            <?php endif; ?>
        </div>
        <div><strong>Pustakawan Pendamping:</strong> <?= InputHelper::e($pustakawan) ?></div>
    </div>
    <?php if ($topikRiset !== ''): ?>
        <p><strong>Topik Riset Anda:</strong><br><?= nl2br(InputHelper::e($topikRiset)) ?></p>
    <?php endif; ?>
    <p>Anda dapat memantau riwayat dan status jadwal konsultasi melalui portal layanan:<br>
        <a href="<?= InputHelper::e($portalUrl) ?>" style="color:<?= InputHelper::e($accent) ?>;font-weight:bold;"><?= InputHelper::e($portalUrl) ?></a>
    </p>
    <hr style="border:none;border-top:1px solid #e2e8f0;margin:18px 0;">
    <p style="font-size:12px;color:#64748b;"><?= InputHelper::e($inst) ?><?php if ($addr !== ''): ?><br><?= InputHelper::e($addr) ?><?php endif; ?></p>
</div>
