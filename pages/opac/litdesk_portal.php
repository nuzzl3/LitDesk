<?php
/**
 * Portal Publik Pemustaka (SLiMS v9.7.2): Router Tipis LitDesk
 * URL: index.php?p=litdesk | litdesk_riset | litdesk_literasi | litdesk_api
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

defined('INDEX_AUTH') or die('Direct access is not allowed!');

use SLiMS\DB;
use LitDesk\Config;
use LitDesk\Http;
use LitDesk\InputHelper;
use LitDesk\LiterasiActions;
use LitDesk\LiterasiPolicy;
use LitDesk\LiterasiRegistrationRepository;
use LitDesk\LiterasiRepository;
use LitDesk\MemberLookup;
use LitDesk\QuotaEngine;
use LitDesk\RefLogRepository;
use LitDesk\ReferensiActions;
use LitDesk\RisetActions;
use LitDesk\Standards;

require_once dirname(__DIR__, 2) . '/bootstrap.php';

InputHelper::ensureSession();
$db = DB::getInstance();

$setPageTitle = function (string $title) use (&$page_title, &$opac): void {
    $page_title = $title;
    if (isset($this) && is_object($this)) {
        $this->page_title = $title;
    }
    if (isset($opac) && is_object($opac)) {
        $opac->page_title = $title;
    }
};
$setPageTitle('LitDesk — Literasi & Reference Desk');

$currentPParam = InputHelper::get('p', 'litdesk', 40);
$isApiRoute = ($currentPParam === 'litdesk_api');
$isAjax = $isApiRoute
    || (isset($_POST['litdesk_ajax']) && $_POST['litdesk_ajax'] === '1')
    || (isset($_GET['litdesk_ajax']) && $_GET['litdesk_ajax'] === '1');

try {
    $db->query('SELECT 1 FROM `plg_litdesk_config` LIMIT 1');
} catch (\Throwable $e) {
    if ($isAjax) {
        Http::sendJson(['ok' => false, 'message' => 'Layanan sedang disiapkan oleh perpustakaan.'], 503);
    }
    echo '<div class="container my-4"><div class="alert alert-warning"><strong>Layanan sedang disiapkan.</strong> Silakan hubungi pustakawan untuk mengaktifkan migrasi database plugin <code>litdesk</code>.</div></div>';
    return;
}

$settings = Standards::getSettings($db);
$accent = (string)$settings['accent_color'];
$accentDark = (string)$settings['accent_color_dark'];
$accentSoft = (string)$settings['accent_color_soft'];
$accentBorder = (string)($settings['accent_color_border'] ?? InputHelper::hexToSoftBorder($accent));
$onAccent = (string)($settings['accent_on_color'] ?? InputHelper::getContrastTextColor($accent));
$unitLabel = (string)$settings['unit_label'];
$memberIdLabel = (string)$settings['member_id_label'];
$portalHeading = trim((string)($settings['portal_title'] ?? '')) ?: 'LitDesk — Literasi & Reference Desk';
$setPageTitle($portalHeading);

$csrfToken = InputHelper::getCsrfToken();
$loggedMember = MemberLookup::getLoggedInMember($db);
$departments = Config::get($db, 'departments', Standards::getDefaultDepartments());
$chatbotFlow = Config::get($db, 'chatbot_flow', Standards::getDefaultChatbotFlow());
if (!is_array($chatbotFlow) || empty($chatbotFlow['nodes']) || !is_array($chatbotFlow['nodes'])) {
    $chatbotFlow = Standards::getDefaultChatbotFlow();
}
$chatbotFlow = Standards::resolveChatbotFlow($chatbotFlow, $settings);
$refServices = Standards::getConfiguredReferenceServices($db);
$researchServices = Standards::getConfiguredResearchServices($db);
$litPrograms = Standards::getConfiguredLiteracyPrograms($db);
$activeRefCodes = array_keys(array_filter($refServices, static fn(array $m): bool => !empty($m['aktif'])));
$activeKrCodes = array_keys(array_filter($researchServices, static fn(array $m): bool => !empty($m['aktif'])));
$validRoles = Standards::getValidRoles();
$validDeptCodes = array_keys($departments);

$reqMemRef = !empty($settings['require_member_referensi']);
$reqMemRiset = !empty($settings['require_member_riset']);
$reqMemLit = !empty($settings['require_member_literasi']);

// Identitas anggota terverifikasi hanya dari sesi login Area Anggota SLiMS (D-012 / SEC-03)
unset($_SESSION['litdesk_verified_member']);
$verifiedMember = null;
$loggedMemberExpiredMsg = '';
if ($loggedMember) {
    $recheck = MemberLookup::verifyMemberById($db, (string)$loggedMember['member_id']);
    if ($recheck && empty($recheck['is_pending']) && empty($recheck['is_expired'])) {
        $verifiedMember = $recheck;
    } elseif ($recheck && !empty($recheck['is_expired'])) {
        $loggedMemberExpiredMsg = "Masa aktif keanggotaan Anda ({$recheck['member_id']}) telah berakhir pada {$recheck['expire_date']}. Silakan perpanjang keanggotaan di meja sirkulasi perpustakaan.";
    }
}

$enabledTabs = [];
if (!empty($settings['enable_referensi'])) $enabledTabs[] = 'referensi';
if (!empty($settings['enable_riset'])) $enabledTabs[] = 'riset';
if (!empty($settings['enable_literasi'])) $enabledTabs[] = 'literasi';

if (empty($enabledTabs)) {
    if ($isAjax) {
        Http::sendJson(['ok' => false, 'message' => 'Seluruh layanan daring LitDesk sedang ditutup sementara oleh perpustakaan.'], 403);
    }
    echo '<div class="container my-4"><div class="alert alert-info"><strong>Layanan Daring Sedang Ditutup Sementara.</strong> Seluruh modul layanan daring LitDesk sedang dinonaktifkan oleh pustakawan. Silakan hubungi meja layanan perpustakaan.</div></div>';
    return;
}

// Endpoint GET AJAX kuota publik
if ($isAjax && $_SERVER['REQUEST_METHOD'] === 'GET' && InputHelper::get('action') === 'quota_status') {
    if (empty($settings['enable_riset'])) {
        Http::sendJson(['ok' => false, 'message' => 'Layanan Konsultasi Riset sedang ditutup sementara.'], 403);
    }
    Http::sendJson(['ok' => true, 'data' => RisetActions::buildPublicQuotaStatus($db, $activeKrCodes)]);
}

if ($isApiRoute && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    Http::sendJson(['ok' => false, 'message' => 'Aksi API tidak dikenal atau metode HTTP tidak didukung.'], 400);
}

$requestedTab = InputHelper::get('tab', '');
if ($requestedTab === '') {
    if ($currentPParam === 'litdesk_riset') $requestedTab = 'riset';
    elseif ($currentPParam === 'litdesk_literasi') $requestedTab = 'literasi';
}
$activeTab = $requestedTab !== '' ? $requestedTab : $enabledTabs[0];
$requestedServiceDisabled = ($requestedTab !== '' && in_array($requestedTab, ['referensi', 'riset', 'literasi'], true) && !in_array($requestedTab, $enabledTabs, true));
if (!$requestedServiceDisabled && !in_array($activeTab, $enabledTabs, true)) {
    $activeTab = $enabledTabs[0];
}

$refSubView = InputHelper::get('view', 'chat');
if (!in_array($refSubView, ['chat', 'tanya', 'lacak'], true)) {
    $refSubView = 'chat';
}

$serviceMetaMap = [
    'referensi' => ['title' => 'Reference Desk', 'subtitle' => 'Bantuan otomatis 24/7 dan layanan tiket pustakawan'],
    'riset' => ['title' => 'Konsultasi Riset', 'subtitle' => 'Pendampingan penelusuran literatur, proposal, bibliometrika, dan bahan ajar PDF'],
    'literasi' => ['title' => 'Literasi Informasi', 'subtitle' => 'Jadwal kelas pelatihan perpustakaan, presensi peserta, dan modul bahan ajar'],
];
$activeServiceTitle = $serviceMetaMap[$activeTab]['title'] ?? $portalHeading;
$activeServiceSubtitle = $serviceMetaMap[$activeTab]['subtitle'] ?? '';
$setPageTitle($activeServiceTitle);

$flashSuccess = '';
$flashError = '';
$trackedTicket = null;
$trackedBiblio = null;
$createdTicketInfo = null;

// Dispatch POST (API & Non-AJAX fallback)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($isApiRoute || isset($_POST['litdesk_action']))) {
    $action = InputHelper::post('litdesk_action', '', 40);
    $rateSpec = InputHelper::resolvePublicRateLimitSpec($action, $loggedMember);
    if (!InputHelper::verifyCsrfToken(InputHelper::post('csrf_token', '', 128))) {
        $msg = 'Sesi formulir telah berakhir. Silakan muat ulang halaman lalu coba kembali.';
        if ($isAjax) Http::sendJson(['ok' => false, 'message' => $msg], 403);
        $flashError = $msg;
    } elseif (!InputHelper::checkRateLimit($rateSpec['bucket'], $rateSpec['max'], $rateSpec['window'])) {
        $msg = in_array($action, ['track_ticket', 'reply_ticket'], true)
            ? MemberLookup::TICKET_LOCKED_MESSAGE
            : 'Terlalu banyak permintaan dalam waktu singkat. Mohon tunggu beberapa menit sebelum mencoba kembali.';
        if ($isAjax) Http::sendJson(['ok' => false, 'message' => $msg], 429);
        $flashError = $msg;
    } else {
        $ctx = [
            'settings' => $settings, 'logged_member' => $loggedMember,
            'ref_services' => $refServices, 'active_ref_codes' => $activeRefCodes,
            'research_services' => $researchServices, 'active_kr_codes' => $activeKrCodes,
            'valid_roles' => $validRoles, 'valid_dept_codes' => $validDeptCodes,
        ];
        if (in_array($action, ['submit_referensi', 'track_ticket', 'reply_ticket'], true)) {
            $activeTab = 'referensi';
            $refSubView = ($action === 'submit_referensi') ? 'tanya' : 'lacak';
            $res = ReferensiActions::handlePublic($action, $db, $ctx);
        } elseif ($action === 'submit_riset') {
            $activeTab = 'riset';
            $res = RisetActions::handlePublicSubmit($db, $ctx);
        } elseif ($action === 'submit_presensi') {
            $activeTab = 'literasi';
            $res = LiterasiActions::handlePublicPresensi($db, $ctx);
        } elseif ($action === 'register_literasi') {
            $activeTab = 'literasi';
            $res = LiterasiActions::handlePublicRegister($db, $ctx);
        } elseif ($action === 'cancel_literasi') {
            $activeTab = 'literasi';
            $res = LiterasiActions::handlePublicCancel($db, $ctx);
        } else {
            $res = ['ok' => false, 'code' => 400, 'message' => 'Aksi tidak dikenal.', 'data' => []];
        }

        if ($isAjax) {
            $payload = array_merge(['ok' => $res['ok'], 'message' => $res['message']], $res['data']);
            unset($payload['ticket_row'], $payload['biblio']);
            Http::sendJson($payload, (int)$res['code']);
        }
        if ($res['ok']) {
            $flashSuccess = $res['message'];
            if ($action === 'submit_referensi' && !empty($res['data']['id_tiket'])) {
                $createdTicketInfo = $res['data'];
            }
            if (!empty($res['data']['ticket_row'])) {
                $trackedTicket = $res['data']['ticket_row'];
                $trackedBiblio = $res['data']['biblio'] ?? null;
            }
        } else {
            $flashError = $res['message'];
        }
    }
}

// Muat tiket otomatis bila anggota login membuka tautan ?tiket=REF-... dari Area Anggota
$getTiketParam = strtoupper(InputHelper::get('tiket', '', 30));
if (!empty($settings['enable_referensi']) && $loggedMember && $getTiketParam !== '' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $tRow = RefLogRepository::findByTicketCode($db, $getTiketParam);
    if ($tRow && MemberLookup::verifyTicketOwnership($tRow, $loggedMember, '')) {
        $trackedTicket = $tRow;
        $activeTab = 'referensi';
        $refSubView = 'lacak';
        $trackedBiblio = !empty($tRow['biblio_id']) ? MemberLookup::getBiblioById($db, (int)$tRow['biblio_id']) : null;
    }
}

$quotaSummary = ($activeTab === 'riset') ? QuotaEngine::getQueueSummary($db, $activeKrCodes) : [];
$litPage = InputHelper::getInt('page', 1, 1, 500);
$litPagination = ($activeTab === 'literasi')
    ? LiterasiRepository::paginatePublicEvents($db, (int)date('Y') - 1, $litPage, 10)
    : ['rows' => [], 'registered_counts' => [], 'total' => 0, 'page' => 1, 'per_page' => 10, 'total_pages' => 1];
$litEvents = $litPagination['rows'];
$litRegisteredCounts = $litPagination['registered_counts'] ?? [];
$litMemberStatusMap = ($activeTab === 'literasi' && $verifiedMember && !empty($litEvents))
    ? LiterasiRegistrationRepository::getMemberStatusMapForEvents($db, (string)$verifiedMember['member_id'], array_column($litEvents, 'id_kegiatan'))
    : [];

$swb = defined('SWB') ? SWB : './';
$assetBase = $swb . 'plugins/litdesk/assets/';
$assetVer = rawurlencode(Standards::PLUGIN_VERSION);
$selfUrl = $swb . 'index.php?p=litdesk';
$memberLoginUrl = $swb . 'index.php?p=member&destination=' . urlencode('index.php?p=litdesk&tab=' . $activeTab);
$memberServicesUrl = $swb . 'index.php?p=member&sec=layanan';
$litSubtab = in_array(InputHelper::get('sub', 'agenda'), ['agenda', 'materi'], true) ? InputHelper::get('sub', 'agenda') : 'agenda';

$formatCompactQuota = static function (array $ev): string {
    $cnt = (int)($ev['count'] ?? 0);
    $min = (int)($ev['min_size'] ?? 3);
    $max = (int)($ev['max_size'] ?? 5);
    $st = (string)($ev['status'] ?? 'EMPTY');
    if ($st === 'EMPTY') return "0/{$max}";
    if ($st === 'WAITING_FOR_QUOTA') return "{$cnt}/{$min} Menunggu";
    if ($st === 'READY_TO_SCHEDULE') return "{$cnt}/{$max} Siap";
    return "{$cnt} · " . (int)($ev['batches_ready'] ?? 1) . ' Gelombang';
};

$statusMetaMap = [];
foreach (['BARU', 'DIPROSES', 'DIJAWAB', 'SELESAI', 'ESKALASI_RISET'] as $stKey) {
    $statusMetaMap[$stKey] = Standards::statusMeta($stKey);
}
$portalConfigJson = json_encode([
    'endpoint' => $swb . 'index.php?p=litdesk_api',
    'selfPortalUrl' => $selfUrl,
    'swbBase' => $swb,
    'csrfToken' => $csrfToken,
    'chatbotFlow' => $chatbotFlow,
    'statusMeta' => $statusMetaMap,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<link rel="stylesheet" href="<?= InputHelper::e($assetBase . 'css/litdesk-opac.css?v=' . $assetVer) ?>">
<style>
:root {
    --ld-accent: <?= InputHelper::e($accent) ?>;
    --ld-accent-dark: <?= InputHelper::e($accentDark) ?>;
    --ld-accent-soft: <?= InputHelper::e($accentSoft) ?>;
    --ld-accent-border: <?= InputHelper::e($accentBorder) ?>;
    --ld-on-accent: <?= InputHelper::e($onAccent) ?>;
}
</style>

<div class="litdesk-portal mb-4" id="litdeskPortalRoot">
    <div class="litdesk-portal-top">
        <p class="litdesk-lead-desc"><?= InputHelper::e($activeServiceSubtitle) ?></p>
        <?php if ($loggedMember): ?>
            <div class="litdesk-logged-pill">
                <span>Masuk sebagai <strong><?= InputHelper::e($loggedMember['member_name']) ?></strong></span>
                <span>&middot;</span>
                <a href="<?= InputHelper::e($memberServicesUrl) ?>">Riwayat Saya &rarr;</a>
            </div>
        <?php endif; ?>
    </div>

    <div id="litdeskAjaxAlert" aria-live="polite"></div>
    <?php if ($loggedMemberExpiredMsg !== ''): ?><div class="alert alert-warning" role="alert"><?= InputHelper::e($loggedMemberExpiredMsg) ?></div><?php endif; ?>
    <?php if ($flashSuccess !== ''): ?><div class="alert alert-success" role="status"><?= InputHelper::e($flashSuccess) ?></div><?php endif; ?>
    <?php if ($flashError !== ''): ?><div class="alert alert-danger" role="alert"><?= InputHelper::e($flashError) ?></div><?php endif; ?>

    <?php if ($requestedServiceDisabled): ?>
        <div class="alert alert-info" id="litdeskServiceClosedBox" role="status">
            <strong>Layanan <?= InputHelper::e($activeServiceTitle) ?> Sedang Ditutup Sementara.</strong>
            Silakan hubungi meja layanan <?= InputHelper::e($settings['library_name_resolved']) ?>
            <?php if (!empty($settings['library_contact'])): ?>(<?= InputHelper::e($settings['library_contact']) ?>)<?php endif; ?>
            atau pilih layanan lain yang tersedia di menu LitDesk.
        </div>
    <?php elseif ($activeTab === 'referensi'): ?>
        <?php require dirname(__DIR__, 2) . '/views/opac/referensi/index.php'; ?>
    <?php elseif ($activeTab === 'riset'): ?>
        <?php require dirname(__DIR__, 2) . '/views/opac/riset/index.php'; ?>
    <?php elseif ($activeTab === 'literasi'): ?>
        <?php require dirname(__DIR__, 2) . '/views/opac/literasi/index.php'; ?>
    <?php endif; ?>
</div>

<script type="application/json" id="litdeskPortalConfig"><?= $portalConfigJson ?></script>
<script src="<?= InputHelper::e($assetBase . 'js/litdesk-opac.js?v=' . $assetVer) ?>"></script>
<?php if ($activeTab === 'literasi'): ?>
<script src="<?= InputHelper::e($assetBase . 'js/litdesk-opac-literasi.js?v=' . $assetVer) ?>"></script>
<?php endif; ?>
