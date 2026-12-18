<?php
/**
 * LitDesk — View Admin Pengaturan: Tabs & Identitas + Tema (Kontras WCAG S3-04)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\Http;
use LitDesk\InputHelper;

defined('INDEX_AUTH') or exit('No direct access');

$accentContrastWhite = ((float)($litdeskSettings['accent_contrast_white'] ?? 5.4) >= 4.5);
$accentContrastRatio = (float)($litdeskSettings['accent_contrast_ratio'] ?? 5.4);
?>
<div class="litdesk-tabs litdesk-subtabs" role="tablist" aria-label="Tab Pengaturan LitDesk">
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'identitas' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-set-identitas" id="tabSetIdentitas" role="tab"
            aria-selected="<?= $defaultSubtab === 'identitas' ? 'true' : 'false' ?>" aria-controls="pane-set-identitas"
            tabindex="<?= $defaultSubtab === 'identitas' ? '0' : '-1' ?>">
        Identitas &amp; Tema
    </button>
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'kebijakan' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-set-kebijakan" id="tabSetKebijakan" role="tab"
            aria-selected="<?= $defaultSubtab === 'kebijakan' ? 'true' : 'false' ?>" aria-controls="pane-set-kebijakan"
            tabindex="<?= $defaultSubtab === 'kebijakan' ? '0' : '-1' ?>">
        Layanan &amp; Kuota
    </button>
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'unit' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-set-unit" id="tabSetUnit" role="tab"
            aria-selected="<?= $defaultSubtab === 'unit' ? 'true' : 'false' ?>" aria-controls="pane-set-unit"
            tabindex="<?= $defaultSubtab === 'unit' ? '0' : '-1' ?>">
        <?= InputHelper::e($unitLbl) ?>
        <span class="litdesk-pill litdesk-pill--neutral"><?= count($departments) ?></span>
    </button>
    <button type="button" class="litdesk-tabs__btn litdesk-subtab-btn <?= $defaultSubtab === 'demo' ? 'active is-active' : '' ?>"
            data-litdesk-subtab="pane-set-demo" id="tabSetDemo" role="tab"
            aria-selected="<?= $defaultSubtab === 'demo' ? 'true' : 'false' ?>" aria-controls="pane-set-demo"
            tabindex="<?= $defaultSubtab === 'demo' ? '0' : '-1' ?>">
        Data Contoh
        <?php if ($demoCount > 0): ?><span class="litdesk-pill litdesk-pill--warn"><?= (int)$demoCount ?></span><?php endif; ?>
    </button>
</div>

<div class="litdesk-subpane <?= $defaultSubtab === 'identitas' ? 'active is-active' : '' ?>" id="pane-set-identitas" role="tabpanel" aria-labelledby="tabSetIdentitas" <?= $defaultSubtab === 'identitas' ? '' : 'hidden' ?>>
    <div class="litdesk-card">
        <div class="litdesk-card__head litdesk-card-header">
            <h3 class="litdesk-card-title">Profil Perpustakaan &amp; Warna Tema</h3>
        </div>
        <div class="litdesk-card__body litdesk-card-body">
            <form method="post" action="<?= InputHelper::e(Http::adminPluginUrl(['subtab' => 'identitas'])) ?>">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="settings_action" value="save_general">

                <div class="litdesk-form-section-title">Profil Perpustakaan</div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold" for="setLibName">Nama Perpustakaan</label>
                        <input type="text" name="library_name" id="setLibName" class="form-control" maxlength="160"
                               value="<?= InputHelper::e($litdeskSettings['library_name']) ?>"
                               placeholder="Bawaan SLiMS: <?= InputHelper::e($litdeskSettings['library_name_resolved']) ?>">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold" for="setLibContact">Kontak / Email</label>
                        <input type="text" name="library_contact" id="setLibContact" class="form-control" maxlength="160"
                               value="<?= InputHelper::e($litdeskSettings['library_contact']) ?>"
                               placeholder="perpustakaan@kampus.ac.id">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold" for="setLibAddress">Alamat Lokasi</label>
                        <input type="text" name="library_address" id="setLibAddress" class="form-control" maxlength="250"
                               value="<?= InputHelper::e($litdeskSettings['library_address']) ?>"
                               placeholder="Gedung Perpustakaan Utama Kampus">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold" for="setLibHours">Jam Layanan</label>
                        <input type="text" name="library_hours" id="setLibHours" class="form-control" maxlength="160"
                               value="<?= InputHelper::e($litdeskSettings['library_hours']) ?>"
                               placeholder="Senin – Jumat, 08.00 – 16.00 WIB">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold" for="setRepoUrl">URL Repositori <span class="text-muted font-weight-normal">(opsional)</span></label>
                        <input type="text" name="repository_url" id="setRepoUrl" class="form-control" maxlength="250"
                               value="<?= InputHelper::e($litdeskSettings['repository_url']) ?>"
                               placeholder="https://repository.kampus.ac.id/">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold" for="ldColorPicker">Warna Tema Utama</label>
                        <div class="d-flex align-items-center litdesk-gap-sm">
                            <input type="color" name="accent_color" id="ldColorPicker" class="litdesk-color-input"
                                   value="<?= InputHelper::e($litdeskSettings['accent_color']) ?>"
                                   aria-label="Pilih warna tema utama">
                            <select class="form-control" id="ldColorPreset" aria-label="Pilih warna tema preset">
                                <option value="">-- Pilih Preset Warna --</option>
                                <?php foreach ($themePresets as $hex => $lbl): ?>
                                    <option value="<?= InputHelper::e($hex) ?>" <?= strtolower($litdeskSettings['accent_color']) === strtolower($hex) ? 'selected' : '' ?>>
                                        <?= InputHelper::e($lbl) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mt-2 d-flex align-items-center flex-wrap litdesk-gap-sm">
                            <span id="ldContrastPreview" class="litdesk-contrast-preview">Pratinjau Tombol (<?= number_format($accentContrastRatio, 1) ?>:1)</span>
                        </div>
                        <div id="ldContrastWarning" class="small litdesk-contrast-warn mt-1 <?= $accentContrastWhite ? 'd-none' : '' ?>" role="status">
                            <?php if (!$accentContrastWhite): ?>
                                Warna tema cukup terang (kontras teks putih &lt; 4,5:1). LitDesk otomatis memakai teks gelap agar tombol tetap terbaca.
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <details class="litdesk-details mt-2 mb-3">
                    <summary>Kustomisasi Teks Portal &amp; Label (Opsional) &#9662;</summary>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="setUnitLabel">Label Jurusan / Prodi</label>
                            <input type="text" name="unit_label" id="setUnitLabel" class="form-control" maxlength="50"
                                   value="<?= InputHelper::e($litdeskSettings['unit_label']) ?>"
                                   placeholder="Jurusan / Prodi / Fakultas">
                        </div>
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold" for="setMemberIdLabel">Label Nomor Anggota</label>
                            <input type="text" name="member_id_label" id="setMemberIdLabel" class="form-control" maxlength="50"
                                   value="<?= InputHelper::e($litdeskSettings['member_id_label']) ?>"
                                   placeholder="NIM / NIP / NPM / NIDN">
                        </div>
                    </div>
                    <div class="form-row mb-0">
                        <div class="form-group col-md-6 mb-md-0">
                            <label class="small font-weight-bold" for="setPortalTitle">Judul Portal Publik</label>
                            <input type="text" name="portal_title" id="setPortalTitle" class="form-control" maxlength="160"
                                   value="<?= InputHelper::e($litdeskSettings['portal_title']) ?>">
                        </div>
                        <div class="form-group col-md-6 mb-0">
                            <label class="small font-weight-bold" for="setPortalSubtitle">Keterangan Singkat Portal</label>
                            <input type="text" name="portal_subtitle" id="setPortalSubtitle" class="form-control" maxlength="250"
                                   value="<?= InputHelper::e($litdeskSettings['portal_subtitle']) ?>">
                        </div>
                    </div>
                </details>

                <details class="litdesk-details-muted mb-3">
                    <summary>Variabel otomatis untuk pesan chat dan email</summary>
                    <div class="mt-2">
                        <span class="litdesk-pill litdesk-pill--neutral mr-1 mb-1">{{NAMA_PERPUSTAKAAN}}</span>
                        <span class="litdesk-pill litdesk-pill--neutral mr-1 mb-1">{{ALAMAT}}</span>
                        <span class="litdesk-pill litdesk-pill--neutral mr-1 mb-1">{{JAM_LAYANAN}}</span>
                        <span class="litdesk-pill litdesk-pill--neutral mr-1 mb-1">{{KONTAK}}</span>
                        <span class="litdesk-pill litdesk-pill--neutral mr-1 mb-1">{{URL_REPOSITORY}}</span>
                        <span class="litdesk-pill litdesk-pill--neutral mr-1 mb-1">{{LABEL_ID}}</span>
                        <span class="litdesk-pill litdesk-pill--neutral mr-1 mb-1">{{LABEL_UNIT}}</span>
                        <span class="litdesk-pill litdesk-pill--neutral mb-1">{{KUOTA_RISET}}</span>
                    </div>
                </details>

                <?php if ($can_manage_settings): ?>
                    <button type="submit" class="btn btn-sm btn-litdesk-primary">Simpan Perubahan</button>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
