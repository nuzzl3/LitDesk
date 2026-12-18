<?php
/**
 * LitDesk — View OPAC: Reference Desk (Tabs & Sub-Panel)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-tabs litdesk-utabs" id="refUnderlineTabs" role="tablist" aria-label="Menu Reference Desk">
    <button type="button"
            class="litdesk-tabs__btn litdesk-utab-btn <?= $refSubView === 'chat' ? 'active is-active' : '' ?>"
            data-ref-mode="chat"
            id="btnSwitchChatMode"
            role="tab"
            aria-selected="<?= $refSubView === 'chat' ? 'true' : 'false' ?>"
            aria-controls="ref-mode-chat"
            tabindex="<?= $refSubView === 'chat' ? '0' : '-1' ?>">
        Asisten Chat
    </button>
    <button type="button"
            class="litdesk-tabs__btn litdesk-utab-btn <?= $refSubView === 'tanya' ? 'active is-active' : '' ?>"
            data-ref-mode="tanya"
            id="btnSwitchTicketMode"
            role="tab"
            aria-selected="<?= $refSubView === 'tanya' ? 'true' : 'false' ?>"
            aria-controls="ref-mode-tanya"
            tabindex="<?= $refSubView === 'tanya' ? '0' : '-1' ?>">
        Buat Tiket
    </button>
    <button type="button"
            class="litdesk-tabs__btn litdesk-utab-btn <?= $refSubView === 'lacak' ? 'active is-active' : '' ?>"
            data-ref-mode="lacak"
            id="btnSwitchTrackMode"
            role="tab"
            aria-selected="<?= $refSubView === 'lacak' ? 'true' : 'false' ?>"
            aria-controls="ref-mode-lacak"
            tabindex="<?= $refSubView === 'lacak' ? '0' : '-1' ?>">
        Cek Status Tiket
    </button>
</div>

<?php
require __DIR__ . '/chat.php';
require __DIR__ . '/tanya.php';
require __DIR__ . '/lacak.php';
