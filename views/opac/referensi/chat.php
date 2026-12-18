<?php
/**
 * LitDesk — View OPAC: Reference Desk — Mode Asisten Chat
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div id="ref-mode-chat"
     class="litdesk-pane-chat <?= $refSubView === 'chat' ? '' : 'd-none' ?>"
     role="tabpanel"
     aria-labelledby="btnSwitchChatMode">
    <div class="litdesk-chat-shell">
        <div class="litdesk-chat-head">
            <div class="d-flex align-items-center litdesk-gap-sm">
                <span class="litdesk-chat-avatar" aria-hidden="true">AS</span>
                <div>
                    <div class="litdesk-chat-title"><?= InputHelper::e($chatbotFlow['bot_name'] ?? 'Asisten Chat LitDesk') ?></div>
                    <div class="litdesk-chat-sub"><?= InputHelper::e($chatbotFlow['bot_subtitle'] ?? 'Bantuan otomatis 24/7') ?></div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-light litdesk-chat-reset" id="btnResetChatbot">
                Ulangi Percakapan
            </button>
        </div>
        <div class="litdesk-chat-messages" id="litdeskChatMessages" aria-live="polite"></div>
    </div>
</div>
