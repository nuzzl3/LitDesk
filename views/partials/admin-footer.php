<?php
/**
 * LitDesk — Partial Footer Halaman Admin (Versi & Pemuatan JS Admin)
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
$verStr = 'LitDesk v' . Standards::PLUGIN_VERSION . ' · SLiMS ' . (defined('SENAYAN_VERSION_TAG') ? SENAYAN_VERSION_TAG : '');
?>
        <div class="litdesk-admin-foot-ver"><?= InputHelper::e($verStr) ?></div>
    </div>
</div>
<script src="<?= InputHelper::e($assetBase . 'js/litdesk-admin.js?v=' . $assetVer) ?>"></script>
<script src="<?= InputHelper::e($assetBase . 'js/litdesk-admin-modals.js?v=' . $assetVer) ?>"></script>
