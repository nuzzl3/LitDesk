/**
 * LitDesk — JavaScript Inti Admin (jQuery 2.1.4 / ES5, Interceptor AJAX, Aksesibilitas & State UI)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

(function ($) {
    'use strict';
    if (!$) return;

    function hexToLum(hex) {
        var clean = String(hex || '').replace(/^#/, '');
        if (!/^[0-9a-fA-F]{6}$/.test(clean)) return 0;
        var parts = [
            parseInt(clean.substr(0, 2), 16) / 255,
            parseInt(clean.substr(2, 2), 16) / 255,
            parseInt(clean.substr(4, 2), 16) / 255
        ];
        for (var i = 0; i < 3; i++) {
            parts[i] = parts[i] <= 0.03928 ? parts[i] / 12.92 : Math.pow((parts[i] + 0.055) / 1.055, 2.4);
        }
        return 0.2126 * parts[0] + 0.7152 * parts[1] + 0.0722 * parts[2];
    }

    function contrastRatio(h1, h2) {
        var l1 = hexToLum(h1);
        var l2 = hexToLum(h2);
        return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
    }

    function updateContrastNotice(hex) {
        var $warn = $('#ldContrastWarning');
        var $prev = $('#ldContrastPreview');
        if (!$prev.length && !$warn.length) return;
        var whiteRatio = contrastRatio(hex, '#ffffff');
        var darkRatio = contrastRatio(hex, '#0f172a');
        var onColor = (whiteRatio >= 4.5 || whiteRatio >= darkRatio) ? '#ffffff' : '#0f172a';
        var bestRatio = Math.max(whiteRatio, darkRatio);
        if ($prev.length) {
            $prev.css({ 'background-color': hex, color: onColor });
            $prev.text('Pratinjau Tombol (' + bestRatio.toFixed(1) + ':1)');
        }
        if ($warn.length) {
            if (whiteRatio < 4.5) {
                $warn.removeClass('d-none').text(
                    'Warna tema cukup terang (kontras teks putih ' + whiteRatio.toFixed(1)
                    + ':1 < 4,5:1). LitDesk otomatis memakai teks gelap agar tombol tetap terbaca.'
                );
            } else {
                $warn.addClass('d-none').text('');
            }
        }
    }

    function activateTab($btn, shouldFocus) {
        var target = $btn.attr('data-litdesk-subtab');
        if (!target) return;
        var $group = $btn.closest('.litdesk-tabs, .litdesk-subtabs');
        $group.find('[data-litdesk-subtab]').each(function () {
            var isCur = this === $btn[0];
            $(this)
                .toggleClass('active is-active', isCur)
                .attr('aria-selected', isCur ? 'true' : 'false')
                .attr('tabindex', isCur ? '0' : '-1');
        });
        $('.litdesk-subpane').removeClass('active is-active').attr('hidden', 'hidden');
        $('#' + target).addClass('active is-active').removeAttr('hidden');
        if (shouldFocus) $btn.focus();
    }

    // Bersihkan modal-backdrop usang saat halaman dimuat ulang ke #mainContent
    $('body').removeClass('modal-open').css('padding-right', '');
    $('.modal-backdrop').remove();

    window.LitDeskUI = {
        esc: function (s) {
            // .html() tidak meng-escape tanda kutip, padahal hasil esc() juga dipakai di dalam atribut.
            return $('<div>').text(s == null ? '' : String(s)).html()
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        },
        busy: function ($btn, isBusy, label) {
            if (!$btn || !$btn.length) return;
            if (isBusy) {
                if ($btn.attr('data-ld-orig') === undefined) {
                    $btn.attr('data-ld-orig', $btn.html());
                }
                var text = label || 'Memproses…';
                $btn.prop('disabled', true).attr('aria-busy', 'true').html(
                    '<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>'
                    + window.LitDeskUI.esc(text)
                );
            } else {
                var orig = $btn.attr('data-ld-orig');
                $btn.prop('disabled', false).removeAttr('aria-busy');
                if (orig !== undefined) {
                    $btn.html(orig).removeAttr('data-ld-orig');
                }
            }
        },
        alert: function (type, message) {
            var $box = $('#litdeskAdminAlert');
            if (!$box.length) return;
            var cls = type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-danger');
            var $el = $('<div class="alert ' + cls + ' alert-dismissible fade show" role="alert"></div>');
            $el.text(String(message || 'Terjadi kendala. Silakan muat ulang halaman dan coba kembali.'));
            var $close = $('<button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>');
            $el.append($close);
            $box.empty().append($el);
            if ($box[0] && typeof $box[0].scrollIntoView === 'function') {
                $box[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        },
        updateContrastNotice: updateContrastNotice,
        bindMemberLookup: function (opts) {
            var baseUrl = $('#litdeskAdminRoot').attr('data-ajax-base') || '';
            var timer = null;
            var $input = $(opts.input);
            var $menu = $(opts.menu);
            if (!$input.length || !$menu.length) return;

            function search(q) {
                if (!q || q.length < 2) { $menu.hide().empty(); return; }
                $.ajax({
                    url: baseUrl + '&litdesk_ajax=lookup_member&q=' + encodeURIComponent(q),
                    dataType: 'json',
                    success: function (res) {
                        if (!res || !res.ok || !res.items || !res.items.length) {
                            $menu.html('<div class="px-3 py-2 small text-muted">Anggota tidak ditemukan — silakan isi manual.</div>').show();
                            return;
                        }
                        var html = '';
                        $.each(res.items, function (i, m) {
                            html += '<a href="#" class="litdesk-ac-item notAJAX" '
                                + 'data-id="' + window.LitDeskUI.esc(m.member_id) + '" '
                                + 'data-name="' + window.LitDeskUI.esc(m.member_name) + '" '
                                + 'data-role="' + window.LitDeskUI.esc(m.peran) + '" '
                                + 'data-prodi="' + window.LitDeskUI.esc(m.kode_prodi) + '" '
                                + 'data-kontak="' + window.LitDeskUI.esc(m.kontak) + '">'
                                + '<strong>' + window.LitDeskUI.esc(m.member_id) + '</strong> &mdash; ' + window.LitDeskUI.esc(m.member_name)
                                + '<div class="small text-muted">' + window.LitDeskUI.esc(m.kode_prodi + ' · ' + m.peran + (m.kontak ? ' · ' + m.kontak : '')) + '</div>'
                                + '</a>';
                        });
                        $menu.html(html).show();
                    },
                    error: function () {
                        $menu.html('<div class="px-3 py-2 small text-danger">Gagal mencari data anggota. Coba kembali.</div>').show();
                    }
                });
            }

            $input.off('keyup.litdeskMem').on('keyup.litdeskMem', function () {
                var val = $.trim($(this).val());
                clearTimeout(timer);
                timer = setTimeout(function () { search(val); }, 240);
            });
            if (opts.button) {
                $(opts.button).off('click.litdeskMemBtn').on('click.litdeskMemBtn', function () {
                    search($.trim($input.val()) || $.trim($(opts.nameField).val()));
                });
            }
            $menu.off('click.litdeskPickMem').on('click.litdeskPickMem', '.litdesk-ac-item', function (e) {
                e.preventDefault();
                $input.val($(this).data('id'));
                if (opts.nameField) $(opts.nameField).val($(this).data('name'));
                if (opts.roleField) $(opts.roleField).val($(this).data('role'));
                if (opts.prodiField) $(opts.prodiField).val($(this).data('prodi'));
                if (opts.kontakField) $(opts.kontakField).val($(this).data('kontak'));
                $menu.hide().empty();
            });
        },
        bindBiblioLookup: function (opts) {
            var baseUrl = $('#litdeskAdminRoot').attr('data-ajax-base') || '';
            var timer = null;
            var $searchInput = $(opts.searchInput);
            var $idInput = $(opts.idInput);
            var $menu = $(opts.menu);
            if (!$searchInput.length || !$menu.length) return;

            $searchInput.off('keyup.litdeskBib').on('keyup.litdeskBib', function () {
                var val = $.trim($(this).val());
                if (!val) { $idInput.val(''); $menu.hide().empty(); return; }
                if (/^\d+$/.test(val)) $idInput.val(val);
                if (val.length < 2) return;
                clearTimeout(timer);
                timer = setTimeout(function () {
                    $.ajax({
                        url: baseUrl + '&litdesk_ajax=lookup_biblio&q=' + encodeURIComponent(val),
                        dataType: 'json',
                        success: function (res) {
                            if (!res || !res.ok || !res.items || !res.items.length) {
                                $menu.html('<div class="px-3 py-2 small text-muted">Koleksi tidak ditemukan di katalog.</div>').show();
                                return;
                            }
                            var html = '';
                            $.each(res.items, function (i, b) {
                                html += '<a href="#" class="litdesk-ac-item notAJAX" data-id="' + parseInt(b.biblio_id, 10) + '" data-title="' + window.LitDeskUI.esc(b.title) + '">'
                                    + '<strong>#' + parseInt(b.biblio_id, 10) + '</strong> &mdash; ' + window.LitDeskUI.esc(b.title)
                                    + (b.call_number ? ' <span class="text-muted small">(' + window.LitDeskUI.esc(b.call_number) + ')</span>' : '')
                                    + '</a>';
                            });
                            $menu.html(html).show();
                        },
                        error: function () {
                            $menu.html('<div class="px-3 py-2 small text-danger">Gagal mencari katalog. Coba kembali.</div>').show();
                        }
                    });
                }, 260);
            });
            $menu.off('click.litdeskPickBib').on('click.litdeskPickBib', '.litdesk-ac-item', function (e) {
                e.preventDefault();
                var bid = $(this).data('id');
                $idInput.val(bid);
                $searchInput.val('#' + bid + ' — ' + $(this).data('title'));
                $menu.hide().empty();
            });
        }
    };

    // Global AJAX Form Interceptor untuk #mainContent SLiMS (S3-02: busy + inline alert tanpa window.alert)
    $(document).off('submit.litdeskAdminForm').on('submit.litdeskAdminForm', '#litdeskAdminRoot form:not(.notAJAX), .litdesk-modal form:not(.notAJAX)', function (e) {
        var $main = $('#mainContent');
        if (!$main.length) return;
        var form = this;
        var confirmMsg = $(form).attr('data-confirm');
        if (confirmMsg && !window.confirm(confirmMsg)) {
            e.preventDefault();
            e.stopImmediatePropagation();
            return;
        }
        if (($(form).attr('target') || '').toLowerCase() === '_blank') return;
        e.preventDefault();
        e.stopImmediatePropagation();

        var method = (($(form).attr('method') || 'GET').toUpperCase() === 'POST') ? 'POST' : 'GET';
        var actionUrl = $(form).attr('action') || ($('#litdeskAdminRoot').attr('data-ajax-base') || window.location.href);
        var isMultipart = (($(form).attr('enctype') || '').toLowerCase().indexOf('multipart/form-data') !== -1);
        var $submitBtn = $(form).find('button[type="submit"], input[type="submit"]').first();
        window.LitDeskUI.busy($submitBtn, true, method === 'POST' ? 'Menyimpan…' : 'Memuat…');

        var ajaxOpts = {
            url: actionUrl,
            type: method,
            success: function (html) {
                $('.litdesk-modal.show').modal('hide');
                $('body').removeClass('modal-open').css('padding-right', '');
                $('.modal-backdrop').remove();
                $main.html(html);
            },
            error: function (xhr) {
                window.LitDeskUI.busy($submitBtn, false);
                var statusInfo = xhr && xhr.status ? (' (HTTP ' + xhr.status + ')') : '';
                window.LitDeskUI.alert('danger', 'Gagal memproses permintaan' + statusInfo + '. Silakan muat ulang halaman dan coba kembali.');
            }
        };

        if (method === 'POST' && isMultipart && typeof FormData !== 'undefined') {
            ajaxOpts.data = new FormData(form);
            ajaxOpts.processData = false;
            ajaxOpts.contentType = false;
        } else {
            ajaxOpts.data = $(form).serialize();
        }
        $.ajax(ajaxOpts);
    });

    $(document).off('click.litdeskAdminLink').on('click.litdeskAdminLink', '#litdeskAdminRoot a[href*="plugin_container.php"]:not(.notAJAX)', function (e) {
        var $main = $('#mainContent');
        if (!$main.length) return;
        if (($(this).attr('target') || '').toLowerCase() === '_blank') return;
        e.preventDefault();
        var href = $(this).attr('href');
        if (!href) return;
        $.ajax({
            url: href,
            type: 'GET',
            success: function (html) {
                $('body').removeClass('modal-open').css('padding-right', '');
                $('.modal-backdrop').remove();
                $main.html(html);
            },
            error: function () {
                window.LitDeskUI.alert('danger', 'Gagal memuat halaman. Silakan coba kembali.');
            }
        });
    });

    $(document).off('change.litdeskAutoSubmit').on('change.litdeskAutoSubmit', '#litdeskAdminRoot .js-litdesk-auto-submit', function () {
        $(this.form).trigger('submit');
    });

    $(document).off('change.litdeskColorPreset').on('change.litdeskColorPreset', '#ldColorPreset', function () {
        var val = $(this).val();
        if (val) {
            $('#ldColorPicker').val(val);
            updateContrastNotice(val);
        }
    });
    $(document).off('input.litdeskColorPicker change.litdeskColorPicker').on('input.litdeskColorPicker change.litdeskColorPicker', '#ldColorPicker', function () {
        updateContrastNotice($(this).val());
    });

    $(document).off('click.litdeskSubtab').on('click.litdeskSubtab', '[data-litdesk-subtab]', function (e) {
        e.preventDefault();
        activateTab($(this), false);
    });

    // Navigasi keyboard Tab ARIA (S3-05 / UX-06)
    $(document).off('keydown.litdeskSubtabKey').on('keydown.litdeskSubtabKey', '[role="tablist"] [data-litdesk-subtab]', function (e) {
        var key = e.key || e.which;
        var $tabs = $(this).closest('[role="tablist"]').find('[data-litdesk-subtab]');
        var idx = $tabs.index(this);
        if (idx === -1) return;
        var nextIdx = -1;
        if (key === 'ArrowRight' || key === 39) nextIdx = (idx + 1) % $tabs.length;
        else if (key === 'ArrowLeft' || key === 37) nextIdx = (idx - 1 + $tabs.length) % $tabs.length;
        else if (key === 'Home' || key === 36) nextIdx = 0;
        else if (key === 'End' || key === 35) nextIdx = $tabs.length - 1;
        if (nextIdx >= 0) {
            e.preventDefault();
            activateTab($tabs.eq(nextIdx), true);
        }
    });

    $(document).off('click.litdeskToggleExtra').on('click.litdeskToggleExtra', '.js-litdesk-toggle-extra', function (e) {
        e.preventDefault();
        var targetSel = $(this).attr('data-target');
        if (!targetSel) return;
        var $target = $(targetSel);
        if (!$target.length) return;
        var showNow = $target.hasClass('d-none') || $target.is(':hidden');
        $target.toggleClass('d-none', !showNow);
        if (showNow) $target.show();
        $(this).attr('aria-expanded', showNow ? 'true' : 'false');
        var openLbl = $(this).attr('data-label-open') || '- Sembunyikan opsi tambahan';
        var closedLbl = $(this).attr('data-label-closed') || '+ Opsi tambahan';
        $(this).text(showNow ? openLbl : closedLbl);
    });

    $(document).off('click.litdeskPrint').on('click.litdeskPrint', '[data-litdesk-print]', function (e) {
        e.preventDefault();
        if (typeof window.print === 'function') {
            window.print();
        }
    });

    $(document).off('click.litdeskAcOutside').on('click.litdeskAcOutside', function (e) {
        if (!$(e.target).closest('.litdesk-ac-wrap').length) {
            $('.litdesk-ac-menu').hide();
        }
    });
})(window.jQuery);
