<?php
/**
 * LitDesk — Integrasi Menu Utama OPAC & Tab Area Anggota (Teroptimasi ARC-08 / S4-02)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use SLiMS\DB;
use PDO;

class OpacIntegration
{
    /**
     * Menyisipkan dropdown menu LitDesk di navbar OPAC dan tab "Layanan Saya" di Area Anggota.
     *
     * @param object $opac
     */
    public static function inject($opac): void
    {
        if (isset($_GET['litdesk_ajax']) || isset($_POST['litdesk_ajax'])) {
            return;
        }
        $currentP = isset($_GET['p']) ? trim((string)$_GET['p']) : '';
        $currentSec = isset($_GET['sec']) ? trim((string)$_GET['sec']) : '';
        if (
            ($currentP === 'member' && $currentSec === 'membercard')
            || $currentP === 'member_card'
            || stripos($currentP, 'api') !== false
        ) {
            return;
        }

        require_once dirname(__DIR__) . '/bootstrap.php';

        $swb = defined('SWB') ? SWB : './';
        $portalUrl = $swb . 'index.php?p=litdesk';
        $memberServiceUrl = $swb . 'index.php?p=member&sec=layanan';
        $isLayananPage = in_array($currentP, ['litdesk', 'litdesk_riset', 'litdesk_literasi'], true);
        $activeTabParam = isset($_GET['tab']) ? trim((string)$_GET['tab']) : '';
        if ($currentP === 'litdesk_riset') {
            $activeTabParam = 'riset';
        } elseif ($currentP === 'litdesk_literasi') {
            $activeTabParam = 'literasi';
        } elseif ($isLayananPage && $activeTabParam === '') {
            $activeTabParam = 'referensi';
        }
        $isMemberPage = ($currentP === 'member');
        $isMemberServiceSec = ($isMemberPage && $currentSec === 'layanan');

        $settings = Standards::getDefaultSettings();
        $settings['accent_color_dark'] = InputHelper::darkenHex($settings['accent_color'], 18);
        $settings['accent_color_soft'] = InputHelper::hexToSoftBg($settings['accent_color']);
        $settings['accent_on_color'] = InputHelper::getContrastTextColor($settings['accent_color']);
        $memberPanelHtml = '';
        $memberBadgeCount = 0;

        try {
            $db = DB::getInstance();
            // Settings di-cache per request melalui Config::get() (ARC-08)
            $settings = Standards::getSettings($db);

            if ($settings['show_member_area_tab'] && MemberLookup::isMemberLoggedIn()) {
                $mid = trim((string)($_SESSION['mid'] ?? ''));
                if ($mid !== '') {
                    // Gabungkan 2 query COUNT menjadi 1 prepared query (ARC-08 / S4-02)
                    $cntStmt = $db->prepare(
                        'SELECT
                            (SELECT COUNT(*) FROM `plg_litdesk_ref_logs` WHERE `member_id` = :m1) +
                            (SELECT COUNT(*) FROM `plg_litdesk_riset_requests` WHERE `member_id` = :m2) AS total_cnt'
                    );
                    $cntStmt->execute(['m1' => $mid, 'm2' => $mid]);
                    $memberBadgeCount = (int)$cntStmt->fetchColumn();

                    if ($isMemberPage && $isMemberServiceSec) {
                        $memberPanelHtml = self::buildMemberAreaPanel($db, $mid, $portalUrl, $settings);
                    }
                }
            }
        } catch (\Throwable $e) {
            $memberPanelHtml = '';
            $memberBadgeCount = 0;
        }

        $accent = InputHelper::e((string)$settings['accent_color']);
        $accentDark = InputHelper::e((string)$settings['accent_color_dark']);
        $accentSoft = InputHelper::e((string)($settings['accent_color_soft'] ?? InputHelper::hexToSoftBg((string)$settings['accent_color'])));
        $onAccent = InputHelper::e((string)($settings['accent_on_color'] ?? InputHelper::getContrastTextColor((string)$settings['accent_color'])));

        $configJson = json_encode([
            'portalUrl' => $portalUrl,
            'memberServiceUrl' => $memberServiceUrl,
            'isLayananPage' => $isLayananPage,
            'activeTab' => $activeTabParam,
            'isMemberPage' => $isMemberPage,
            'isMemberServiceSec' => $isMemberServiceSec,
            'memberBadgeCount' => $memberBadgeCount,
            'memberPanelHtml' => $memberPanelHtml,
            'showMemberTab' => !empty($settings['show_member_area_tab']),
            'enableRef' => !empty($settings['enable_referensi']),
            'enableRiset' => !empty($settings['enable_riset']),
            'enableLit' => !empty($settings['enable_literasi']),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $snippet = <<<HTML
<style>
.litdesk-nav-dropdown .dropdown-item { font-size: 0.92rem; padding: 0.5rem 1.1rem; }
.litdesk-nav-dropdown .dropdown-item:hover { background-color: {$accentSoft}; color: {$accent}; }
.litdesk-nav-dropdown .dropdown-item.active { background-color: {$accentSoft}; color: {$accent}; font-weight: 600; }
.litdesk-member-btn { background-color: {$accent} !important; border-color: {$accent} !important; color: {$onAccent} !important; }
.litdesk-member-btn:hover { background-color: {$accentDark} !important; border-color: {$accentDark} !important; color: {$onAccent} !important; }
.litdesk-member-pill { display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; }
.litdesk-member-pill--info { background: #e0f2fe; color: #0369a1; }
.litdesk-member-pill--warn { background: #fef3c7; color: #b45309; }
.litdesk-member-pill--success { background: #dcfce7; color: #15803d; }
.litdesk-member-pill--danger { background: #fee2e2; color: #b91c1c; }
.litdesk-member-pill--neutral { background: #f1f5f9; color: #475569; }
.litdesk-member-pill--accent { background: {$accentSoft}; color: {$accent}; }
.litdesk-member-actions { gap: 8px; }
#member_content ul.nav-tabs.nav-fill { flex-wrap: wrap; }
#member_content ul.nav-tabs.nav-fill .nav-item { flex: 1 1 auto; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var cfg = {$configJson};
    if (!cfg) return;

    var navList = document.querySelector('#navbarSupportedContent ul.navbar-nav');
    if (navList && !document.getElementById('litdeskMainNavItem')) {
        var menuItems = '';
        if (cfg.enableRef) menuItems += '<a class="dropdown-item' + (cfg.activeTab === 'referensi' ? ' active' : '') + '" href="' + cfg.portalUrl + '&tab=referensi">Reference Desk</a>';
        if (cfg.enableRiset) menuItems += '<a class="dropdown-item' + (cfg.activeTab === 'riset' ? ' active' : '') + '" href="' + cfg.portalUrl + '&tab=riset">Konsultasi Riset</a>';
        if (cfg.enableLit) menuItems += '<a class="dropdown-item' + (cfg.activeTab === 'literasi' ? ' active' : '') + '" href="' + cfg.portalUrl + '&tab=literasi">Literasi Informasi</a>';

        if (menuItems !== '') {
            var li = document.createElement('li');
            li.id = 'litdeskMainNavItem';
            li.className = 'nav-item dropdown litdesk-nav-dropdown' + (cfg.isLayananPage ? ' active' : '');
            li.innerHTML = '<a class="nav-link dropdown-toggle" href="' + cfg.portalUrl + '" id="litdeskNavbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">LitDesk</a>'
                + '<div class="dropdown-menu" aria-labelledby="litdeskNavbarDropdown">' + menuItems + '</div>';
            var infoLink = navList.querySelector('a[href*="p=libinfo"]');
            if (infoLink && infoLink.parentNode && infoLink.parentNode.parentNode === navList) {
                infoLink.parentNode.insertAdjacentElement('afterend', li);
            } else {
                navList.insertBefore(li, navList.firstChild);
            }
        }
    }

    var userDropdownMenu = document.querySelector('#navbarDropdown + .dropdown-menu');
    if (cfg.showMemberTab && userDropdownMenu && !document.getElementById('litdeskUserDropdownLink')) {
        var divider = document.createElement('div');
        divider.className = 'dropdown-divider';
        var aUser = document.createElement('a');
        aUser.id = 'litdeskUserDropdownLink';
        aUser.className = 'dropdown-item';
        aUser.href = cfg.memberServiceUrl;
        aUser.textContent = 'Layanan Saya (LitDesk)';
        var logoutLink = userDropdownMenu.querySelector('a[href*="logout=1"]');
        if (logoutLink) {
            userDropdownMenu.insertBefore(divider, logoutLink);
            userDropdownMenu.insertBefore(aUser, divider);
        } else {
            userDropdownMenu.appendChild(divider);
            userDropdownMenu.appendChild(aUser);
        }
    }

    if (cfg.showMemberTab && cfg.isMemberPage) {
        var sidebar = document.getElementById('member_sidebar');
        if (sidebar && !document.getElementById('litdeskMemberSidebarBtn')) {
            var btn = document.createElement('a');
            btn.id = 'litdeskMemberSidebarBtn';
            btn.href = cfg.portalUrl;
            btn.className = 'btn litdesk-member-btn btn-block mt-2 mb-2';
            btn.innerHTML = '<i class="fas fa-concierge-bell mr-2"></i>Ajukan Layanan';
            var logoutBtn = sidebar.querySelector('a[href*="logout=1"]');
            if (logoutBtn) sidebar.insertBefore(btn, logoutBtn);
            else sidebar.appendChild(btn);
        }

        var memberTabs = document.querySelector('#member_content ul.nav-tabs');
        if (memberTabs && !document.getElementById('litdeskMemberTabItem')) {
            var tabLi = document.createElement('li');
            tabLi.id = 'litdeskMemberTabItem';
            tabLi.className = 'nav-item';
            var badgeHtml = cfg.memberBadgeCount > 0 ? ' <span class="badge badge-pill badge-info ml-1">' + cfg.memberBadgeCount + '</span>' : '';
            tabLi.innerHTML = '<a class="nav-link' + (cfg.isMemberServiceSec ? ' active' : '') + '" href="' + cfg.memberServiceUrl + '">Layanan Saya' + badgeHtml + '</a>';
            memberTabs.appendChild(tabLi);

            if (cfg.isMemberServiceSec && cfg.memberPanelHtml) {
                var contentBox = memberTabs.nextElementSibling;
                if (contentBox) contentBox.innerHTML = cfg.memberPanelHtml;
            }
        }
    }
});
</script>
HTML;

        $existingJs = '';
        try {
            $existingJs = (string)($opac->js ?? '');
        } catch (\Throwable $e) {
            $existingJs = '';
        }
        $opac->js = $existingJs . "\n" . $snippet;
    }

    /**
     * @param array<string, mixed> $settings
     */
    private static function buildMemberAreaPanel(PDO $db, string $memberId, string $portalUrl, array $settings): string
    {
        $refs = RefLogRepository::listByMember($db, $memberId, 15);
        $risets = RisetRepository::listByMember($db, $memberId, 15);
        $atts = LiterasiRepository::listByMember($db, $memberId, 15);
        $litRegs = [];
        try {
            $litRegs = LiterasiRegistrationRepository::listByMember($db, $memberId, 15);
        } catch (\Throwable $e) {
            $litRegs = [];
        }
        $regKegIds = array_column($litRegs, 'id_kegiatan');
        $legacyAtts = array_values(array_filter($atts, static fn(array $a): bool => !in_array((string)$a['id_kegiatan'], $regKegIds, true)));
        $researchServices = Standards::getConfiguredResearchServices($db);

        ob_start();
        ?>
        <div class="tagline">
            <div class="memberInfoHead">LitDesk &mdash; Riwayat Layanan Perpustakaan Saya</div>
        </div>

        <div class="d-flex flex-wrap mb-4 litdesk-member-actions">
            <?php if (!empty($settings['enable_referensi'])): ?>
                <a href="<?= InputHelper::e($portalUrl . '&tab=referensi') ?>" class="btn btn-sm litdesk-member-btn">+ Reference Desk</a>
            <?php endif; ?>
            <?php if (!empty($settings['enable_riset'])): ?>
                <a href="<?= InputHelper::e($portalUrl . '&tab=riset') ?>" class="btn btn-sm btn-outline-primary">+ Daftar Konsultasi Riset</a>
            <?php endif; ?>
            <?php if (!empty($settings['enable_literasi'])): ?>
                <a href="<?= InputHelper::e($portalUrl . '&tab=literasi') ?>" class="btn btn-sm btn-outline-primary">+ Presensi Kelas Literasi</a>
            <?php endif; ?>
        </div>

        <h6 class="font-weight-bold mb-2">Tiket Reference Desk (<?= count($refs) ?>)</h6>
        <?php if (empty($refs)): ?>
            <p class="text-muted small mb-4">Belum ada riwayat pertanyaan ke pustakawan.</p>
        <?php else: ?>
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered">
                    <thead class="thead-light">
                        <tr><th>Kode Tiket</th><th>Pertanyaan &amp; Balasan Pustakawan</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($refs as $r): ?>
                            <?php $stMeta = Standards::statusMeta((string)$r['status_layanan']); ?>
                            <tr>
                                <td class="small">
                                    <code><?= InputHelper::e($r['id_tiket']) ?></code><br>
                                    <span class="text-muted"><?= InputHelper::e(substr((string)$r['created_at'], 0, 10)) ?></span>
                                </td>
                                <td class="small">
                                    <strong><?= InputHelper::e($r['topik_pertanyaan']) ?></strong>
                                    <?php if (!empty($r['sumber_direkomendasikan'])): ?>
                                        <div class="mt-1 p-2 bg-light rounded border">
                                            <span class="text-success font-weight-bold">Balasan:</span>
                                            <?= nl2br(InputHelper::e($r['sumber_direkomendasikan'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <span class="litdesk-member-pill litdesk-member-pill--<?= InputHelper::e($stMeta['tone']) ?>">
                                        <?= InputHelper::e($stMeta['label']) ?>
                                    </span>
                                </td>
                                <td class="small">
                                    <a href="<?= InputHelper::e($portalUrl . '&tab=referensi&view=lacak&tiket=' . urlencode((string)$r['id_tiket'])) ?>" class="btn btn-xs btn-outline-primary py-0 px-2">Buka</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h6 class="font-weight-bold mb-2">Konsultasi Riset (<?= count($risets) ?>)</h6>
        <?php if (empty($risets)): ?>
            <p class="text-muted small mb-4">Belum ada pendaftaran bimbingan riset.</p>
        <?php else: ?>
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered">
                    <thead class="thead-light"><tr><th>Topik Bimbingan</th><th>Status &amp; Jadwal Sesi</th></tr></thead>
                    <tbody>
                        <?php foreach ($risets as $rs): ?>
                            <?php $rsMeta = Standards::statusMeta((string)$rs['status_antrean']); ?>
                            <tr>
                                <td class="small">
                                    <strong><?= InputHelper::e($researchServices[$rs['jenis_konsultasi']]['nama'] ?? $rs['jenis_konsultasi']) ?></strong><br>
                                    <span class="text-muted"><?= InputHelper::e($rs['topik_riset']) ?></span>
                                </td>
                                <td class="small">
                                    <span class="litdesk-member-pill litdesk-member-pill--<?= InputHelper::e($rsMeta['tone']) ?>"><?= InputHelper::e($rsMeta['label']) ?></span>
                                    <?php if (!empty($rs['tanggal_sesi'])): ?>
                                        <div class="mt-1 text-muted">
                                            <?= InputHelper::e($rs['tanggal_sesi'] . ' · ' . $rs['jam_sesi'] . ' (' . $rs['metode'] . ')') ?><br>
                                            <?= InputHelper::e($rs['lokasi_atau_link'] ?? '') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h6 class="font-weight-bold mb-2">Kelas Literasi Informasi (<?= count($litRegs) + count($legacyAtts) ?>)</h6>
        <?php if (empty($litRegs) && empty($legacyAtts)): ?>
            <p class="text-muted small mb-0">Belum ada pendaftaran atau presensi kelas literasi.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead class="thead-light"><tr><th>Tanggal</th><th>Kegiatan</th><th>Status</th><th>Kode</th></tr></thead>
                    <tbody>
                        <?php foreach ($litRegs as $lr): ?>
                            <?php
                            $effSt = !empty($lr['id_presensi']) ? 'HADIR' : (string)($lr['status_pendaftaran'] ?? 'TERDAFTAR');
                            $lrMeta = Standards::statusMeta($effSt);
                            ?>
                            <tr>
                                <td class="small"><?= InputHelper::e($lr['tanggal_pelaksanaan'] ?? substr((string)$lr['registered_at'], 0, 10)) ?></td>
                                <td class="small"><?= InputHelper::e($lr['judul_kegiatan'] ?? $lr['id_kegiatan']) ?></td>
                                <td class="small">
                                    <span class="litdesk-member-pill litdesk-member-pill--<?= InputHelper::e($lrMeta['tone']) ?>"><?= InputHelper::e($lrMeta['label']) ?></span>
                                </td>
                                <td class="small">
                                    <code><?= InputHelper::e(!empty($lr['id_presensi']) ? (string)$lr['id_presensi'] : (string)$lr['id_pendaftaran']) ?></code>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach ($legacyAtts as $at): ?>
                            <?php $atMeta = Standards::statusMeta('HADIR'); ?>
                            <tr>
                                <td class="small"><?= InputHelper::e($at['tanggal_pelaksanaan'] ?? substr((string)$at['created_at'], 0, 10)) ?></td>
                                <td class="small"><?= InputHelper::e($at['judul_kegiatan'] ?? $at['id_kegiatan']) ?></td>
                                <td class="small">
                                    <span class="litdesk-member-pill litdesk-member-pill--<?= InputHelper::e($atMeta['tone']) ?>"><?= InputHelper::e($atMeta['label']) ?></span>
                                </td>
                                <td class="small"><code><?= InputHelper::e($at['id_presensi']) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php
        return (string)ob_get_clean();
    }
}
