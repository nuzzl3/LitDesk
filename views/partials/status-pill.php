<?php
/**
 * LitDesk — Partial Badge/Pill Status Tunggal (Selaras Bootstrap 4 Dasar SLiMS — S2-06 / LAP-20261218-07)
 *
 * Variabel masuk: $pillStatus (string), opsional $pillExtraClass (string)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;
use LitDesk\Standards;

defined('INDEX_AUTH') or exit('No direct access');

$meta = Standards::statusMeta((string)($pillStatus ?? ''));
$toneMap = [
    'success' => 'badge-success',
    'warn' => 'badge-warning',
    'danger' => 'badge-danger',
    'info' => 'badge-info',
    'accent' => 'badge-primary',
    'neutral' => 'badge-secondary',
];
$bsBadge = $toneMap[$meta['tone']] ?? 'badge-secondary';
$extraCls = isset($pillExtraClass) && is_string($pillExtraClass) ? (' ' . trim($pillExtraClass)) : '';
?>
<span class="badge <?= InputHelper::e($bsBadge) ?> litdesk-pill litdesk-pill--<?= InputHelper::e($meta['tone']) . InputHelper::e($extraCls) ?>"><?= InputHelper::e($meta['label']) ?></span>
