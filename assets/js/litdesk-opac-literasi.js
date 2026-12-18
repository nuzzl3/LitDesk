/**
 * LitDesk — JavaScript Pendaftaran & Pembatalan Mandiri Literasi Informasi OPAC (ES5 / jQuery 2.1.4)
 * (UB-15 / LAP-20261128-02 — 0 inline event, 0 window.alert, konfirmasi 2-klik inline)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

(function () {
    'use strict';

    var cfgEl = document.getElementById('litdeskPortalConfig');
    var cfg = {};
    if (cfgEl) {
        try { cfg = JSON.parse(cfgEl.textContent || '{}'); } catch (e) { cfg = {}; }
    }
    var endpoint = cfg.endpoint || 'index.php?p=litdesk_api';
    var csrfVal = cfg.csrfToken || '';

    function showPortalAlert(type, msg) {
        if (window.LitDeskPortal && typeof window.LitDeskPortal.showAlert === 'function') {
            window.LitDeskPortal.showAlert(type, msg);
        }
    }

    function setBusy(btn, isBusy, label) {
        if (window.LitDeskPortal && typeof window.LitDeskPortal.busy === 'function') {
            window.LitDeskPortal.busy(btn, isBusy, label);
        }
    }

    var bound = false;
    function bindLiterasiRegHandlers() {
        if (bound || typeof window.jQuery === 'undefined') {
            return false;
        }
        bound = true;
        var $ = window.jQuery;

        $(document).off('click.litdeskReg').on('click.litdeskReg', '.js-lit-register-btn', function () {
            var btn = this;
            var idKeg = $(btn).attr('data-keg') || '';
            if (!idKeg) return;
            setBusy(btn, true, 'Mendaftarkan…');
            $.ajax({
                url: endpoint,
                type: 'POST',
                dataType: 'json',
                data: {
                    litdesk_ajax: '1',
                    litdesk_action: 'register_literasi',
                    csrf_token: csrfVal,
                    id_kegiatan: idKeg
                },
                success: function (res) {
                    if (res && res.ok) {
                        showPortalAlert('success', res.message || 'Pendaftaran berhasil dicatat.');
                        setTimeout(function () { window.location.reload(); }, 900);
                    } else {
                        showPortalAlert('danger', (res && res.message) ? res.message : 'Gagal mendaftar kegiatan.');
                        setBusy(btn, false);
                    }
                },
                error: function (xhr) {
                    var msg = 'Gagal memproses pendaftaran. Silakan coba kembali.';
                    try { var p = JSON.parse(xhr.responseText); if (p && p.message) msg = p.message; } catch (err) {}
                    showPortalAlert('danger', msg);
                    setBusy(btn, false);
                }
            });
        });

        // Pembatalan mandiri 2-klik inline (tanpa window.confirm/alert — UX-02)
        $(document).off('click.litdeskCancel').on('click.litdeskCancel', '.js-lit-cancel-btn', function () {
            var btn = this;
            var $btn = $(btn);
            if ($btn.attr('data-confirm-armed') !== '1') {
                $btn.attr('data-confirm-armed', '1')
                    .removeClass('btn-outline-danger').addClass('btn-danger')
                    .text('Yakin Batalkan?');
                setTimeout(function () {
                    if ($btn.attr('data-confirm-armed') === '1') {
                        $btn.removeAttr('data-confirm-armed')
                            .removeClass('btn-danger').addClass('btn-outline-danger')
                            .text('Batalkan');
                    }
                }, 4500);
                return;
            }
            $btn.removeAttr('data-confirm-armed');
            var idKeg = $btn.attr('data-keg') || '';
            if (!idKeg) return;
            setBusy(btn, true, 'Membatalkan…');
            $.ajax({
                url: endpoint,
                type: 'POST',
                dataType: 'json',
                data: {
                    litdesk_ajax: '1',
                    litdesk_action: 'cancel_literasi',
                    csrf_token: csrfVal,
                    id_kegiatan: idKeg
                },
                success: function (res) {
                    if (res && res.ok) {
                        showPortalAlert('success', res.message || 'Pendaftaran berhasil dibatalkan.');
                        setTimeout(function () { window.location.reload(); }, 900);
                    } else {
                        showPortalAlert('danger', (res && res.message) ? res.message : 'Gagal membatalkan pendaftaran.');
                        setBusy(btn, false);
                    }
                },
                error: function (xhr) {
                    var msg = 'Gagal membatalkan pendaftaran. Silakan coba kembali.';
                    try { var p = JSON.parse(xhr.responseText); if (p && p.message) msg = p.message; } catch (err) {}
                    showPortalAlert('danger', msg);
                    setBusy(btn, false);
                }
            });
        });
        return true;
    }

    if (!bindLiterasiRegHandlers()) {
        document.addEventListener('DOMContentLoaded', bindLiterasiRegHandlers);
        window.addEventListener('load', bindLiterasiRegHandlers);
    }
})();
