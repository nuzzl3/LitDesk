<?php
/**
 * LitDesk — View Admin Pengaturan: Data Contoh & Informasi Plugin
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Http;
use LitDesk\InputHelper;
use LitDesk\Standards;

defined('INDEX_AUTH') or exit('No direct access');
?>
<div class="litdesk-subpane <?= $defaultSubtab === 'demo' ? 'active is-active' : '' ?>" id="pane-set-demo" role="tabpanel" aria-labelledby="tabSetDemo" <?= $defaultSubtab === 'demo' ? '' : 'hidden' ?>>
    <div class="row">
        <div class="col-lg-7">
            <div class="litdesk-card">
                <div class="litdesk-card__head litdesk-card-header">
                    <h3 class="litdesk-card-title">Data Contoh untuk Uji Coba</h3>
                    <span class="litdesk-pill <?= $demoCount > 0 ? 'litdesk-pill--warn' : 'litdesk-pill--neutral' ?>"><?= (int)$demoCount ?> data contoh</span>
                </div>
                <div class="litdesk-card__body litdesk-card-body">
                    <p class="small text-muted mb-2">
                        Muat contoh tiket Reference Desk, antrean Konsultasi Riset, jadwal &amp; presensi Kelas Literasi, serta contoh berkas PDF bahan ajar untuk evaluasi tampilan.
                    </p>
                    <p class="small text-muted mb-3">
                        Seluruh data contoh memakai kode <code>*-DEMO-*</code> dan anggota <code>DEMO2026001..004</code> sehingga aman dihapus tanpa mengganggu data asli.
                    </p>
                    <?php if ($can_manage_settings): ?>
                        <div class="d-flex flex-wrap litdesk-gap-sm">
                            <form method="post" action="<?= InputHelper::e(Http::adminPluginUrl(['subtab' => 'demo'])) ?>">
                                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                                <input type="hidden" name="settings_action" value="seed_dummy">
                                <button type="submit" class="btn btn-sm btn-litdesk-primary">+ Muat Data Contoh</button>
                            </form>
                            <form method="post" action="<?= InputHelper::e(Http::adminPluginUrl(['subtab' => 'demo'])) ?>" data-confirm="Hapus seluruh data contoh ber-kode DEMO? Data asli tidak akan tersentuh.">
                                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                                <input type="hidden" name="settings_action" value="clear_dummy">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus Data Contoh</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="litdesk-card">
                <div class="litdesk-card__head litdesk-card-header">
                    <h3 class="litdesk-card-title">Informasi Plugin</h3>
                </div>
                <div class="litdesk-card__body litdesk-card-body small text-muted">
                    <div class="mb-2"><strong><?= InputHelper::e(Standards::PLUGIN_NAME) ?></strong></div>
                    <div class="mb-1">Versi Plugin: <code>v<?= InputHelper::e(Standards::PLUGIN_VERSION) ?></code></div>
                    <div class="mb-1">Versi SLiMS: <code><?= InputHelper::e(defined('SENAYAN_VERSION_TAG') ? SENAYAN_VERSION_TAG : '-') ?></code></div>
                    <div>Pengembang: <?= InputHelper::e(Standards::PLUGIN_AUTHOR) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
