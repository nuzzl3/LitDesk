<?php
/**
 * LitDesk — Template Email HTML: Pengingat H-1 Kegiatan Literasi Informasi (S5-04 / UX-04)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;
?>
<div style="font-family:Arial,sans-serif;color:#1e293b;line-height:1.6;max-width:600px;">
    <h3 style="color:<?= InputHelper::e($accent) ?>;margin-bottom:8px;">Pengingat H-1: Kegiatan Literasi Informasi Besok</h3>
    <p>Halo <strong><?= InputHelper::e($memberName) ?></strong>,</p>
    <p>Kami mengingatkan bahwa Anda terdaftar pada kegiatan Literasi Informasi <?= InputHelper::e($inst) ?> yang akan dilaksanakan besok:</p>
    <div style="background:<?= InputHelper::e($accentSoft) ?>;border:1px solid <?= InputHelper::e($accentBorder) ?>;border-radius:8px;padding:12px 16px;margin:14px 0;">
        <div><strong>Kegiatan:</strong> <span style="color:<?= InputHelper::e($accent) ?>;font-weight:bold;"><?= InputHelper::e($judulKegiatan) ?></span></div>
        <div><strong>Kode Pendaftaran:</strong> <?= InputHelper::e($idPendaftaran) ?></div>
        <div><strong>Tanggal &amp; Jam:</strong> <?= InputHelper::e($tanggal) ?> &middot; <?= InputHelper::e($jam) ?></div>
        <div><strong>Metode:</strong> <?= InputHelper::e($metode) ?></div>
        <div><strong>Lokasi / Tautan:</strong>
            <?php if ($lokasiUrl !== ''): ?>
                <a href="<?= InputHelper::e($lokasiUrl) ?>" style="color:<?= InputHelper::e($accent) ?>;font-weight:bold;"><?= InputHelper::e($lokasiUrl) ?></a>
            <?php else: ?>
                <?= InputHelper::e($lokasi !== '' ? $lokasi : 'Ruang Kegiatan Perpustakaan') ?>
            <?php endif; ?>
        </div>
    </div>
    <p>Mohon hadir tepat waktu. Formulir presensi digital akan dibuka pada saat kegiatan berlangsung melalui portal Literasi Informasi (Area Anggota):</p>
    <p><a href="<?= InputHelper::e($portalUrl) ?>" style="color:<?= InputHelper::e($accent) ?>;font-weight:bold;"><?= InputHelper::e($portalUrl) ?></a></p>
    <hr style="border:none;border-top:1px solid #e2e8f0;margin:18px 0;">
    <p style="font-size:12px;color:#64748b;"><?= InputHelper::e($inst) ?><?php if ($addr !== ''): ?><br><?= InputHelper::e($addr) ?><?php endif; ?></p>
</div>
