<?php
/**
 * LitDesk — Template Email HTML: Konfirmasi Pembuatan Tiket Reference Desk (UX-04 / S2-15)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;
?>
<div style="font-family:Arial,sans-serif;color:#1e293b;line-height:1.6;max-width:600px;">
    <h3 style="color:<?= InputHelper::e($accent) ?>;margin-bottom:8px;">Tiket Pertanyaan Anda Diterima</h3>
    <p>Halo <strong><?= InputHelper::e($memberName) ?></strong>,</p>
    <p>Pertanyaan Anda telah diterima oleh tim pustakawan <?= InputHelper::e($inst) ?>.</p>
    <div style="background:<?= InputHelper::e($accentSoft) ?>;border:1px solid <?= InputHelper::e($accentBorder) ?>;border-radius:8px;padding:12px 16px;margin:14px 0;">
        <div>Kode Tiket Anda: <strong style="font-size:16px;color:<?= InputHelper::e($accent) ?>;"><?= InputHelper::e($ticketCode) ?></strong></div>
        <?php if ($accessCode !== ''): ?>
            <div style="margin-top:8px;">Kode Akses Tiket:
                <strong style="font-size:18px;letter-spacing:2px;font-family:Consolas,monospace;color:<?= InputHelper::e($accent) ?>;background:#ffffff;border:1px dashed <?= InputHelper::e($accent) ?>;border-radius:4px;padding:2px 8px;"><?= InputHelper::e($accessCode) ?></strong>
            </div>
            <div style="margin-top:10px;font-size:12px;color:#7c2d12;background:#fff7ed;border:1px solid #fed7aa;border-radius:6px;padding:8px 10px;">
                <strong>Penting — Simpan Kode Akses Ini:</strong> Kode Akses hanya dikirim satu kali ini dan tidak dapat ditampilkan ulang oleh sistem.
                Gunakan Kode Tiket dan Kode Akses ini (atau masuk ke Area Anggota / gunakan alamat email lengkap Anda) untuk mengecek status dan membalas tiket.
            </div>
        <?php endif; ?>
    </div>
    <p><strong>Pertanyaan Anda:</strong><br><?= nl2br(InputHelper::e($question)) ?></p>
    <p>Anda dapat memantau status dan balasan pustakawan kapan saja melalui tautan berikut:<br>
        <a href="<?= InputHelper::e($trackUrl) ?>" style="color:<?= InputHelper::e($accent) ?>;font-weight:bold;"><?= InputHelper::e($trackUrl) ?></a>
    </p>
    <hr style="border:none;border-top:1px solid #e2e8f0;margin:18px 0;">
    <p style="font-size:12px;color:#64748b;"><?= InputHelper::e($inst) ?><?php if ($addr !== ''): ?><br><?= InputHelper::e($addr) ?><?php endif; ?></p>
</div>
