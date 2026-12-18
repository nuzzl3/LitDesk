<?php
/**
 * LitDesk — Partial Paginasi Seragam Admin & OPAC (ARC-06 / S3-03)
 *
 * Variabel masuk:
 * - $pgTotal (int), $pgPage (int), $pgPerPage (int), $pgTotalPages (int)
 * - $pgUrlBuilder (callable(int $page): string)
 * - $pgLabel (string, opsional, default 'data')
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');

$pgTotal = (int)($pgTotal ?? 0);
$pgPage = max(1, (int)($pgPage ?? 1));
$pgPerPage = max(1, (int)($pgPerPage ?? 25));
$pgTotalPages = max(1, (int)($pgTotalPages ?? 1));
$pgLabel = (string)($pgLabel ?? 'data');

if ($pgTotal <= 0) {
    return;
}

$fromItem = (($pgPage - 1) * $pgPerPage) + 1;
$toItem = min($pgTotal, $pgPage * $pgPerPage);
$startPage = max(1, $pgPage - 2);
$endPage = min($pgTotalPages, $pgPage + 2);
?>
<div class="litdesk-pagination-bar">
    <div>
        Menampilkan <strong><?= number_format($fromItem, 0, ',', '.') ?>&ndash;<?= number_format($toItem, 0, ',', '.') ?></strong>
        dari <strong><?= number_format($pgTotal, 0, ',', '.') ?></strong> <?= InputHelper::e($pgLabel) ?>
    </div>
    <?php if ($pgTotalPages > 1): ?>
        <nav aria-label="Navigasi halaman <?= InputHelper::e($pgLabel) ?>">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $pgPage <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= InputHelper::e($pgPage > 1 ? $pgUrlBuilder($pgPage - 1) : '#') ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
                </li>
                <?php if ($startPage > 1): ?>
                    <li class="page-item"><a class="page-link" href="<?= InputHelper::e($pgUrlBuilder(1)) ?>">1</a></li>
                    <?php if ($startPage > 2): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
                <?php endif; ?>
                <?php for ($p = $startPage; $p <= $endPage; $p++): ?>
                    <li class="page-item <?= $p === $pgPage ? 'active' : '' ?>" <?= $p === $pgPage ? 'aria-current="page"' : '' ?>>
                        <a class="page-link" href="<?= InputHelper::e($pgUrlBuilder($p)) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <?php if ($endPage < $pgTotalPages): ?>
                    <?php if ($endPage < $pgTotalPages - 1): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
                    <li class="page-item"><a class="page-link" href="<?= InputHelper::e($pgUrlBuilder($pgTotalPages)) ?>"><?= $pgTotalPages ?></a></li>
                <?php endif; ?>
                <li class="page-item <?= $pgPage >= $pgTotalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= InputHelper::e($pgPage < $pgTotalPages ? $pgUrlBuilder($pgPage + 1) : '#') ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>
