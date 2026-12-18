<?php
/**
 * LitDesk — Template Email HTML: Balasan Pustakawan untuk Tiket Reference Desk (UX-04 / S2-15)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;
?>
<div style="font-family:Arial,sans-serif;color:#1e293b;line-height:1.6;max-width:600px;">
    <h3 style="color:<?= InputHelper::e($accent) ?>;margin-bottom:8px;">Balasan Pustakawan untuk Tiket <?= InputHelper::e($ticketCode) ?></h3>
    <p>Halo <strong><?= InputHelper::e($memberName) ?></strong>,</p>
    <p>Pustakawan (<strong><?= InputHelper::e($librarianName) ?></strong>) telah membalas pertanyaan Anda:</p>
    <div style="background:#f8fafc;border-left:4px solid #94a3b8;padding:10px 14px;margin:12px 0;">
        <div style="font-size:12px;color:#64748b;">Pertanyaan Anda:</div>
        <?= nl2br(InputHelper::e($question)) ?>
    </div>
    <div style="background:<?= InputHelper::e($accentSoft) ?>;border-left:4px solid <?= InputHelper::e($accent) ?>;padding:12px 14px;margin:12px 0;">
        <div style="font-size:12px;color:<?= InputHelper::e($accent) ?>;font-weight:bold;">Jawaban Pustakawan:</div>
        <?= nl2br(InputHelper::e($reply)) ?>
    </div>
    <?php if (!empty($biblio['title'])): ?>
        <p><strong>Rekomendasi Koleksi Katalog:</strong><br>
            <?= InputHelper::e((string)$biblio['title']) ?><?php if (!empty($biblio['call_number'])): ?> (No. Panggil: <?= InputHelper::e((string)$biblio['call_number']) ?>)<?php endif; ?>
        </p>
    <?php endif; ?>
    <p>Lihat detail lengkap atau kirim konfirmasi balasan melalui menu Cek Status &amp; Balasan Tiket menggunakan Kode Tiket beserta Kode Akses (atau masuk ke Area Anggota):<br>
        <a href="<?= InputHelper::e($trackUrl) ?>" style="color:<?= InputHelper::e($accent) ?>;font-weight:bold;"><?= InputHelper::e($trackUrl) ?></a>
    </p>
    <hr style="border:none;border-top:1px solid #e2e8f0;margin:18px 0;">
    <p style="font-size:12px;color:#64748b;"><?= InputHelper::e($inst) ?><?php if ($addr !== ''): ?><br><?= InputHelper::e($addr) ?><?php endif; ?></p>
</div>
