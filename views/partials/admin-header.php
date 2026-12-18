<?php
/**
 * LitDesk — Partial Header Halaman Admin (Shell Dasar SLiMS .menuBox + Aset CSS/JS)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;
use LitDesk\Standards;

defined('INDEX_AUTH') or exit('No direct access');

$swbBase = defined('SWB') ? SWB : '../';
$assetBase = $swbBase . 'plugins/litdesk/assets/';
$assetVer = rawurlencode(Standards::PLUGIN_VERSION);

$publicUrl = $swbBase . 'index.php?p=litdesk';
if ($activeFile === 'konsultasi_riset.php') {
    $publicUrl .= '&tab=riset';
} elseif ($activeFile === 'literasi_informasi.php') {
    $publicUrl .= '&tab=literasi';
}

$menuIconClass = 'circulationIcon';
if ($activeFile === 'rekap_laporan.php') {
    $menuIconClass = 'reportIcon';
} elseif ($activeFile === 'pengaturan_litdesk.php') {
    $menuIconClass = 'systemIcon';
}

$selfAjaxBase = InputHelper::adminPluginUrl();
$accent = (string)($litdeskSettings['accent_color'] ?? '#0f766e');
$accentDark = (string)($litdeskSettings['accent_color_dark'] ?? '#115e59');
$accentSoft = (string)($litdeskSettings['accent_color_soft'] ?? InputHelper::hexToSoftBg($accent));
$accentBorder = (string)($litdeskSettings['accent_color_border'] ?? InputHelper::hexToSoftBorder($accent));
$onAccent = (string)($litdeskSettings['accent_on_color'] ?? InputHelper::getContrastTextColor($accent));
?>
<link rel="stylesheet" href="<?= InputHelper::e($assetBase . 'css/litdesk-admin.css?v=' . $assetVer) ?>">
<style>
:root {
    --ld-accent: <?= InputHelper::e($accent) ?>;
    --ld-accent-dark: <?= InputHelper::e($accentDark) ?>;
    --ld-accent-soft: <?= InputHelper::e($accentSoft) ?>;
    --ld-accent-border: <?= InputHelper::e($accentBorder) ?>;
    --ld-on-accent: <?= InputHelper::e($onAccent) ?>;
}
</style>

<div class="litdesk-admin-wrap" id="litdeskAdminRoot" data-ajax-base="<?= InputHelper::e($selfAjaxBase) ?>">
    <div class="menuBox litdesk-no-print">
        <div class="menuBoxInner <?= InputHelper::e($menuIconClass) ?>">
            <div class="per_title">
                <h2><?= InputHelper::e($pageTitle) ?></h2>
            </div>
            <div class="sub_section">
                <div class="btn-group litdesk-header-actions">
                    <?= $primaryActionsHtml ?>
                    <a href="<?= InputHelper::e($publicUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-default notAJAX" title="Buka portal LitDesk di tab baru">
                        Portal Publik &nearr;
                    </a>
                </div>
                <?php if ($pageDesc !== ''): ?>
                    <div class="mt-2 text-muted"><?= InputHelper::e($pageDesc) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="litdesk-admin-content">
        <div id="litdeskAdminAlert" aria-live="polite"></div>

        <?php if (!$litdeskTablesReady): ?>
            <div class="errorBox" role="alert">
                <strong>Database plugin LitDesk belum termigrasi.</strong>
                Silakan aktifkan plugin <code>litdesk</code> melalui menu <em>Sistem &rarr; Plugin</em>.
            </div>
        <?php endif; ?>

        <?php if (!empty($litdeskIsReportingMode)): ?>
            <div class="infoBox" id="litdeskReportingModeBanner" role="status">
                <strong>Mode Pelaporan (Baca &amp; Ekspor Saja):</strong>
                Halaman ini khusus pelaporan dan ekspor data. Untuk mencatat, membalas, atau mengelola layanan, buka menu LitDesk melalui modul <em>Sirkulasi</em>.
            </div>
        <?php endif; ?>
