/**
 * LitDesk — Handler Modal & Interaksi Modul Admin (Referensi, Riset, Literasi, Pengaturan)
 * Rantai modal Detail -> Rujuk memakai event hidden.bs.modal (S3-01 / UX-01).
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

(function ($) {
    'use strict';
    if (!$ || !window.LitDeskUI) return;

    function buildChatOptRow(opt) {
        opt = opt || { label: '', action_type: 'node', target: 'menu_utama' };
        var types = [
            { v: 'node', t: 'Ke Topik Lain' },
            { v: 'open_ticket', t: 'Buka Form Tiket' },
            { v: 'switch_tab', t: 'Buka Halaman Layanan' },
            { v: 'url', t: 'Buka Tautan URL' }
        ];
        var selHtml = '<select name="opt_type[]" class="form-control form-control-sm" aria-label="Jenis aksi opsi">';
        for (var i = 0; i < types.length; i++) {
            selHtml += '<option value="' + types[i].v + '"' + (opt.action_type === types[i].v ? ' selected' : '') + '>' + types[i].t + '</option>';
        }
        selHtml += '</select>';
        var $row = $('<div class="form-row align-items-center mb-2 js-chat-opt-row">'
            + '<div class="col-md-5 mb-1 mb-md-0"><input type="text" name="opt_label[]" class="form-control form-control-sm" placeholder="Teks tombol opsi..." required aria-label="Teks tombol opsi"></div>'
            + '<div class="col-md-3 mb-1 mb-md-0">' + selHtml + '</div>'
            + '<div class="col-md-3 mb-1 mb-md-0"><input type="text" name="opt_target[]" class="form-control form-control-sm" placeholder="Kode Topik / Layanan / URL" aria-label="Target opsi"></div>'
            + '<div class="col-md-1 text-right"><button type="button" class="btn btn-sm btn-outline-danger js-del-opt-row" aria-label="Hapus baris opsi">&times;</button></div>'
            + '</div>');
        $row.find('input[name="opt_label[]"]').val(opt.label || '');
        $row.find('input[name="opt_target[]"]').val(opt.target || '');
        return $row;
    }

    function initPageLookups() {
        var $root = $('#litdeskAdminRoot');
        if (!$root.length) return;
        if ($('#refMemberId').length) {
            window.LitDeskUI.bindMemberLookup({
                input: '#refMemberId', button: '#btnRefLookupMember', menu: '#refMemberMenu',
                nameField: '#refNama', roleField: '#refPeran', prodiField: '#refProdi', kontakField: '#refKontak'
            });
            window.LitDeskUI.bindBiblioLookup({ searchInput: '#refBiblioSearch', idInput: '#refBiblioId', menu: '#refBiblioMenu' });
            window.LitDeskUI.bindBiblioLookup({ searchInput: '#respBiblioSearch', idInput: '#respBiblioId', menu: '#respBiblioMenu' });
        }
        if ($('#risMemberId').length) {
            window.LitDeskUI.bindMemberLookup({
                input: '#risMemberId', button: '#btnRisLookupMember', menu: '#risMemberMenu',
                nameField: '#risNama', roleField: '#risPeran', prodiField: '#risProdi', kontakField: '#risKontak'
            });
        }
        if ($('#litAttMemberId').length) {
            window.LitDeskUI.bindMemberLookup({
                input: '#litAttMemberId', button: '#btnLitAttLookup', menu: '#litAttMemberMenu',
                nameField: '#litAttNama', roleField: '#litAttPeran', prodiField: '#litAttProdi'
            });
        }
        if ($('#ldColorPicker').length) {
            window.LitDeskUI.updateContrastNotice($('#ldColorPicker').val());
        }
    }

    initPageLookups();

    // === Reference Desk ===
    var activeDetailTicket = null;

    $(document).off('change.litdeskRefSub').on('change.litdeskRefSub', '#refSub', function () {
        var dur = $(this).find('option:selected').data('durasi');
        if (dur) $('#refDurasi').val(dur);
    });
    $(document).off('click.litdeskAddOpt').on('click.litdeskAddOpt', '#btnAddChatOptRow', function () {
        $('#cnOptionsContainer').append(buildChatOptRow({ label: '', action_type: 'node', target: 'menu_utama' }));
    });
    $(document).off('click.litdeskDelOpt').on('click.litdeskDelOpt', '.js-del-opt-row', function () {
        $(this).closest('.js-chat-opt-row').remove();
    });
    $(document).off('click.litdeskNewNode').on('click.litdeskNewNode', '#btnAddChatNode', function () {
        $('#chatNodeModalTitle').text('Tambah Topik Asisten Chat');
        $('#cnId').val('').prop('readonly', false);
        $('#cnTitle, #cnMessage, #cnLinkLabel, #cnLinkUrl').val('');
        $('#cnOptionsContainer').empty()
            .append(buildChatOptRow({ label: 'Pertanyaan Belum Terjawab — Tanya Pustakawan', action_type: 'open_ticket', target: '' }))
            .append(buildChatOptRow({ label: 'Kembali ke Menu Utama', action_type: 'node', target: 'menu_utama' }));
        $('#modalChatNode').modal('show');
    });
    $(document).off('click.litdeskEditNode').on('click.litdeskEditNode', '.js-btn-edit-chatnode', function () {
        var data = {};
        try { data = JSON.parse($(this).attr('data-node')); } catch (e) {}
        $('#chatNodeModalTitle').text('Ubah Topik: ' + (data.title || data.id || ''));
        $('#cnId').val(data.id || '').prop('readonly', true);
        $('#cnTitle').val(data.title || '');
        $('#cnMessage').val(data.message || '');
        $('#cnLinkLabel').val(data.link_label || '');
        $('#cnLinkUrl').val(data.link_url || '');
        var $c = $('#cnOptionsContainer').empty();
        var opts = data.options || [];
        if (!opts.length) {
            $c.append(buildChatOptRow({ label: 'Kembali ke Menu Utama', action_type: 'node', target: 'menu_utama' }));
        } else {
            for (var i = 0; i < opts.length; i++) $c.append(buildChatOptRow(opts[i]));
        }
        $('#modalChatNode').modal('show');
    });
    $(document).off('click.litdeskAddRefCat').on('click.litdeskAddRefCat', '#btnAddRefCat', function () {
        $('#refCatModalTitle').text('Tambah Kategori Reference Desk');
        $('#rcKode').val('').prop('readonly', false);
        $('#rcSingkat, #rcNama, #rcDeskripsi').val('');
        $('#rcDurasi').val(10);
        $('#rcAktif').prop('checked', true);
        $('#modalRefCat').modal('show');
    });
    $(document).off('click.litdeskEditRefCat').on('click.litdeskEditRefCat', '.js-btn-edit-refcat', function () {
        var data = {};
        try { data = JSON.parse($(this).attr('data-cat')); } catch (e) {}
        $('#refCatModalTitle').text('Ubah Kategori: ' + (data.kode || ''));
        $('#rcKode').val(data.kode || '').prop('readonly', true);
        $('#rcSingkat').val(data.singkat || '');
        $('#rcNama').val(data.nama || '');
        $('#rcDeskripsi').val(data.deskripsi || '');
        $('#rcDurasi').val(data.durasi_menit || 10);
        $('#rcAktif').prop('checked', !!data.aktif);
        $('#modalRefCat').modal('show');
    });
    $(document).off('click.litdeskOpenResp').on('click.litdeskOpenResp', '.js-btn-respond-ref', function () {
        var $b = $(this);
        activeDetailTicket = { id: $b.data('id'), tiket: $b.data('tiket'), nama: $b.data('nama'), tanya: $b.data('tanya') };
        $('#respLogId').val($b.data('id'));
        $('#respTiketCode').text($b.data('tiket'));
        $('#respPemustaka').text($b.data('nama'));
        $('#respInfo').text($b.data('info'));
        $('#respPertanyaan').text($b.data('tanya'));
        $('#respJawaban').val($b.data('jawab'));
        $('#respDurasi').val($b.data('durasi') || 10);
        $('#respStatus').val($b.data('status') || 'DIJAWAB');
        var bib = parseInt($b.data('biblio'), 10) || 0;
        $('#respBiblioId').val(bib > 0 ? bib : '');
        $('#respBiblioSearch').val(bib > 0 ? ('#' + bib) : '');
        var konf = $.trim($b.data('konfirmasi') || '');
        $('#respKonfirmasiText').text(konf);
        $('#respKonfirmasiWrap').toggleClass('d-none', !konf);
        $('#btnEscalateFromDetail').toggleClass('d-none', String($b.attr('data-can-escalate')) !== '1');
        $('#modalRespondRef').modal('show');
    });

    // S3-01 / UX-01: Rantai modal aman menunggu hidden.bs.modal (tanpa setTimeout & tanpa backdrop ganda)
    $(document).off('click.litdeskEscFromDetail').on('click.litdeskEscFromDetail', '#btnEscalateFromDetail', function () {
        if (!activeDetailTicket) return;
        $('#escLogId').val(activeDetailTicket.id);
        $('#escTiket').text(activeDetailTicket.tiket);
        $('#escNama').text(activeDetailTicket.nama);
        $('#escTanya').text(String(activeDetailTicket.tanya || '').substring(0, 180));
        $('#modalRespondRef').one('hidden.bs.modal', function () {
            $('#modalEscalateRef').modal('show');
        }).modal('hide');
    });

    // === Konsultasi Riset ===
    $(document).off('click.litdeskAddKr').on('click.litdeskAddKr', '#btnAddKrProgram', function () {
        var $b = $(this);
        $('#krModalTitle').text('Tambah Kategori Program Konsultasi Riset');
        $('#krKode').val('').prop('readonly', false);
        $('#krNama, #krSingkat, #krDeskripsi, #krBatasan, #krPdfLabel').val('');
        $('#krTargetJurusan').val('SEMUA');
        $('#krMinPeserta').val($b.attr('data-default-min') || 3);
        $('#krMaxPeserta').val($b.attr('data-default-max') || 5);
        $('#krDurasi').val(90);
        $('#krAktif').prop('checked', true);
        $('#krRemovePdf').prop('checked', false);
        $('#krCurrentPdfWrap').addClass('d-none');
        $('#modalEditKrProg').modal('show');
    });
    $(document).off('click.litdeskEditKr').on('click.litdeskEditKr', '.js-btn-edit-kr', function () {
        var data = {};
        try { data = JSON.parse($(this).attr('data-prog')); } catch (e) {}
        $('#krModalTitle').text('Ubah Program: ' + (data.kode || ''));
        $('#krKode').val(data.kode || '').prop('readonly', true);
        $('#krNama').val(data.nama || '');
        $('#krSingkat').val(data.singkat || '');
        $('#krDeskripsi').val(data.deskripsi || '');
        $('#krBatasan').val(data.batasan || '');
        $('#krTargetJurusan').val(data.target_jurusan || 'SEMUA');
        $('#krMinPeserta').val(data.min_peserta || 3);
        $('#krMaxPeserta').val(data.max_peserta || 5);
        $('#krDurasi').val(data.durasi_menit || 90);
        $('#krAktif').prop('checked', !!data.aktif);
        $('#krPdfLabel').val(data.pdf_label || '');
        $('#krRemovePdf').prop('checked', false);
        $('#krCurrentPdfName').text(data.pdf_bahan_ajar || '');
        $('#krCurrentPdfWrap').toggleClass('d-none', !data.pdf_bahan_ajar);
        $('#modalEditKrProg').modal('show');
    });
    $(document).off('click.litdeskOpenSch').on('click.litdeskOpenSch', '.js-btn-open-schedule', function () {
        var $b = $(this);
        var reqs = $b.data('requests') || [];
        var ready = String($b.data('ready')) === '1';
        var minP = parseInt($b.data('min'), 10) || 3;
        var maxP = parseInt($b.data('max'), 10) || 5;
        $('#schJenis').val($b.data('code'));
        $('#schNamaLayanan').text($b.data('code') + ' — ' + $b.data('nama') + ' (Kuota: ' + minP + '–' + maxP + ' orang)');
        $('#schQuotaHint').text('Kuota Kelompok: ' + minP + '–' + maxP + ' Orang');
        $('#schOptKelompok').text('Kelompok (' + minP + '–' + maxP + ' Orang)');
        $('#schOptIndividual').text('Individual / Khusus (1–' + maxP + ' Orang)');
        $('#schTipe').val(ready ? 'KELOMPOK' : 'INDIVIDUAL');
        var html = '';
        $.each(reqs, function (idx, r) {
            html += '<label class="d-block py-1 border-bottom mb-0 small litdesk-cursor-pointer">'
                + '<input type="checkbox" name="request_ids[]" value="' + parseInt(r.id, 10) + '"' + (idx < maxP ? ' checked' : '') + '> '
                + '<strong>' + window.LitDeskUI.esc(r.nama) + '</strong> (' + window.LitDeskUI.esc(r.mid + ' · ' + r.prodi) + ')'
                + '<div class="text-muted pl-3">' + window.LitDeskUI.esc(r.topik) + '</div></label>';
        });
        $('#schParticipantsBox').html(html);
        $('#modalScheduleRiset').modal('show');
    });
    $(document).off('click.litdeskOpenLb').on('click.litdeskOpenLb', '.js-btn-open-logbook', function () {
        var $b = $(this);
        $('#lbIdSesi').val($b.data('sesi'));
        $('#lbSesiCode').text($b.data('sesi'));
        $('#lbSesiTitle').text($b.data('title'));
        $('#lbRingkasan').val($b.data('ringkasan') || '');
        $('#lbSaran').val($b.data('saran') || '');
        $('#lbTl').val($b.data('tl') || 'SELESAI');
        $('#lbStatus').val($b.data('status') === 'TERJADWAL' ? 'SELESAI' : ($b.data('status') || 'SELESAI'));
        $('#lbLink').val($b.data('link') || '');
        var faseStr = String($b.data('fase') || '');
        var fases = faseStr ? faseStr.split(',') : ['Fase I', 'Fase II', 'Fase III'];
        $('.js-lb-fase').each(function () { $(this).prop('checked', $.inArray($(this).val(), fases) !== -1); });
        var parts = $b.data('participants') || [];
        var pHtml = !parts.length
            ? '<div class="small text-muted">Tidak ada rincian peserta terdaftar.</div>'
            : $.map(parts, function (p) {
                return '<label class="d-block mb-1 small litdesk-cursor-pointer">'
                    + '<input type="checkbox" name="present_ids[]" value="' + parseInt(p.id, 10) + '"' + (p.checked ? ' checked' : '') + '> '
                    + '<strong>' + window.LitDeskUI.esc(p.nama) + '</strong> <span class="text-muted">(' + window.LitDeskUI.esc(p.mid + ' · ' + p.prodi) + ')</span></label>';
            }).join('');
        $('#lbParticipantsBox').html(pHtml);
        $('#modalLogbookRiset').modal('show');
    });

    // === Literasi Informasi & Pengaturan ===
    $(document).off('click.litdeskAddLitProg').on('click.litdeskAddLitProg', '#btnAddLitProg', function () {
        $('#lpModalTitle').text('Tambah Kategori Program Literasi');
        $('#lpKode').val('').prop('readonly', false);
        $('#lpNama, #lpSingkat, #lpDeskripsi, #lpPdfLabel').val('');
        $('#lpTargetJurusan').val('SEMUA');
        $('#lpRemovePdf').prop('checked', false);
        $('#lpCurrentPdfWrap').addClass('d-none');
        $('#modalEditLitProg').modal('show');
    });
    $(document).off('click.litdeskEditLitProg').on('click.litdeskEditLitProg', '.js-btn-edit-litprog', function () {
        var data = {};
        try { data = JSON.parse($(this).attr('data-prog')); } catch (e) {}
        $('#lpModalTitle').text('Ubah Program Literasi: ' + (data.kode || ''));
        $('#lpKode').val(data.kode || 'LIT-PROG-A').prop('readonly', true);
        $('#lpNama').val(data.nama || '');
        $('#lpSingkat').val(data.singkat || '');
        $('#lpDeskripsi').val(data.deskripsi || '');
        $('#lpTargetJurusan').val(data.target_jurusan || 'SEMUA');
        $('#lpPdfLabel').val(data.pdf_label || '');
        $('#lpRemovePdf').prop('checked', false);
        $('#lpCurrentPdfName').text(data.pdf_bahan_ajar || '');
        $('#lpCurrentPdfWrap').toggleClass('d-none', !data.pdf_bahan_ajar);
        $('#modalEditLitProg').modal('show');
    });
    $(document).off('click.litdeskEditLit').on('click.litdeskEditLit', '.js-btn-edit-lit', function () {
        var $b = $(this);
        $('#edLitId').val($b.data('id'));
        $('#edLitCode').text($b.data('id'));
        $('#edLitJudul').text($b.data('judul'));
        $('#edLitStatus').val($b.data('status') || 'TERLAKSANA');
        $('#edLitHadir').val($b.data('hadir') || 0);
        $('#edLitOri').prop('checked', parseInt($b.data('ori'), 10) === 1);
        $('#edLitWajib').prop('checked', parseInt($b.attr('data-wd'), 10) === 1);
        $('#edLitKuota').val(parseInt($b.attr('data-kuota'), 10) || 0);
        $('#edLitBatas').val($b.attr('data-batas') || '');
        $('#edLitJm').val($b.attr('data-jm') || '');
        $('#edLitMp').val($b.attr('data-mp') || 'OTOMATIS_HARI_H');
        $('#edLitEval').val($b.data('eval') || '');
        $('#edLitLh').val($b.data('lh') || '');
        $('#edLitLb').val($b.data('lb') || '');
        $('#modalEditLit').modal('show');
    });

    function loadLitParticipants(kegId, statusFilter, canWrite) {
        var baseUrl = $('#litdeskAdminRoot').attr('data-ajax-base') || '';
        var $body = $('#attLitBody');
        $body.html('<tr><td colspan="5" class="text-center text-muted small py-3">Memuat daftar pendaftar &amp; presensi…</td></tr>');
        $.ajax({
            url: baseUrl + '&lit_ajax=participants&id_kegiatan=' + encodeURIComponent(kegId) + '&status=' + encodeURIComponent(statusFilter || ''),
            dataType: 'json',
            success: function (res) {
                var items = (res && res.ok && res.items) ? res.items : [];
                if (!items.length) {
                    $body.html('<tr><td colspan="5" class="text-center text-muted small py-3">Belum ada pendaftar atau presensi pada filter ini.</td></tr>');
                    return;
                }
                var html = $.map(items, function (a) {
                    var st = String(a.status_efektif || 'TERDAFTAR');
                    var pillCls = st === 'HADIR' ? 'litdesk-pill--success' : (st === 'TERDAFTAR' ? 'litdesk-pill--info' : 'litdesk-pill--neutral');
                    var stLabel = st === 'HADIR' ? 'Hadir' : (st === 'TERDAFTAR' ? 'Terdaftar' : 'Batal');
                    var skorTxt = a.tingkat_kepuasan ? ('<span class="litdesk-pill litdesk-pill--success">' + parseInt(a.tingkat_kepuasan, 10) + '/4</span> ') : '';
                    var emailTxt = a.member_email ? (' &middot; ' + window.LitDeskUI.esc(a.member_email)) : '';
                    var actions = '<span class="text-muted small">-</span>';
                    if (canWrite) {
                        var btns = [];
                        if (st === 'TERDAFTAR') {
                            btns.push('<button type="button" class="btn btn-xs btn-outline-success py-0 px-2 mr-1 js-lit-mark-present" data-keg="' + window.LitDeskUI.esc(kegId) + '" data-mid="' + window.LitDeskUI.esc(a.member_id) + '">Hadir</button>');
                        }
                        if (st !== 'HADIR' && !a.is_legacy_attendee) {
                            btns.push('<button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 js-lit-del-reg" data-keg="' + window.LitDeskUI.esc(kegId) + '" data-mid="' + window.LitDeskUI.esc(a.member_id) + '">Hapus</button>');
                        }
                        if (btns.length) actions = btns.join('');
                    }
                    return '<tr>'
                        + '<td><strong>' + window.LitDeskUI.esc(a.nama_peserta) + '</strong><div class="small text-muted">' + window.LitDeskUI.esc(a.member_id) + emailTxt + '</div></td>'
                        + '<td class="small">' + window.LitDeskUI.esc((a.kode_prodi || '-') + ' · ' + (a.peran || '-')) + '</td>'
                        + '<td><span class="litdesk-pill ' + pillCls + '">' + stLabel + '</span></td>'
                        + '<td class="small">' + skorTxt + window.LitDeskUI.esc(a.umpan_balik || '-') + '</td>'
                        + '<td class="text-right litdesk-nowrap">' + actions + '</td>'
                        + '</tr>';
                }).join('');
                $body.html(html);
            },
            error: function () {
                $body.html('<tr><td colspan="5" class="text-center text-danger small py-3">Gagal memuat daftar peserta. Silakan coba kembali.</td></tr>');
            }
        });
    }

    function showLitAttModalAlert(type, msg) {
        var $box = $('#litAttModalAlert');
        var cls = type === 'success' ? 'alert-success' : 'alert-danger';
        $box.html('<div class="alert ' + cls + ' py-2 px-3 small mb-0" role="alert">' + window.LitDeskUI.esc(msg) + '</div>');
    }

    $(document).off('click.litdeskAttLit').on('click.litdeskAttLit', '.js-btn-attendees-lit', function () {
        var $b = $(this);
        var kegId = String($b.attr('data-id') || '');
        var canWrite = $b.attr('data-can-write') === '1';
        var csvUrl = String($b.attr('data-csv-url') || '#');
        $('#modalAttendeesLit').attr('data-active-keg', kegId).attr('data-can-write', canWrite ? '1' : '0').attr('data-active-status', '');
        $('#litAttKegId').val(kegId);
        $('#litAttMemberId, #litAttNama').val('');
        $('#litAttModalAlert').empty();
        $('#attLitJudul').text($b.attr('data-judul') || '');
        $('#btnLitAttCsv').attr('href', csvUrl);
        $('.js-lit-att-filter').removeClass('active').filter('[data-status=""]').addClass('active');
        $('#modalAttendeesLit').modal('show');
        loadLitParticipants(kegId, '', canWrite);
    });

    $(document).off('click.litdeskAttFilter').on('click.litdeskAttFilter', '.js-lit-att-filter', function () {
        var $m = $('#modalAttendeesLit');
        var st = String($(this).attr('data-status') || '');
        $('.js-lit-att-filter').removeClass('active');
        $(this).addClass('active');
        $m.attr('data-active-status', st);
        loadLitParticipants($m.attr('data-active-keg') || '', st, $m.attr('data-can-write') === '1');
    });

    $(document).off('click.litdeskMarkPresent').on('click.litdeskMarkPresent', '.js-lit-mark-present', function () {
        var $btn = $(this);
        var $m = $('#modalAttendeesLit');
        window.LitDeskUI.busy($btn, true, '…');
        $.ajax({
            url: $m.attr('data-post-url'),
            type: 'POST',
            dataType: 'json',
            data: {
                csrf_token: $m.attr('data-csrf'),
                lit_action: 'mark_registrant_present',
                lit_ajax: '1',
                id_kegiatan: $btn.attr('data-keg'),
                member_id: $btn.attr('data-mid')
            },
            success: function (res) {
                showLitAttModalAlert(res && res.ok ? 'success' : 'danger', (res && res.message) || 'Status kehadiran diperbarui.');
                loadLitParticipants($m.attr('data-active-keg') || '', $m.attr('data-active-status') || '', true);
            },
            error: function (xhr) {
                var msg = 'Gagal menandai hadir.';
                try { var p = JSON.parse(xhr.responseText); if (p && p.message) msg = p.message; } catch (e) {}
                showLitAttModalAlert('danger', msg);
                window.LitDeskUI.busy($btn, false);
            }
        });
    });

    $(document).off('click.litdeskDelReg').on('click.litdeskDelReg', '.js-lit-del-reg', function () {
        var $btn = $(this);
        if ($btn.attr('data-armed') !== '1') {
            $btn.attr('data-armed', '1').removeClass('btn-outline-danger').addClass('btn-danger').text('Yakin?');
            setTimeout(function () {
                if ($btn.attr('data-armed') === '1') {
                    $btn.removeAttr('data-armed').removeClass('btn-danger').addClass('btn-outline-danger').text('Hapus');
                }
            }, 4000);
            return;
        }
        $btn.removeAttr('data-armed');
        var $m = $('#modalAttendeesLit');
        window.LitDeskUI.busy($btn, true, '…');
        $.ajax({
            url: $m.attr('data-post-url'),
            type: 'POST',
            dataType: 'json',
            data: {
                csrf_token: $m.attr('data-csrf'),
                lit_action: 'remove_registrant',
                lit_ajax: '1',
                id_kegiatan: $btn.attr('data-keg'),
                member_id: $btn.attr('data-mid')
            },
            success: function (res) {
                showLitAttModalAlert(res && res.ok ? 'success' : 'danger', (res && res.message) || 'Pendaftar dihapus.');
                loadLitParticipants($m.attr('data-active-keg') || '', $m.attr('data-active-status') || '', true);
            },
            error: function (xhr) {
                var msg = 'Gagal menghapus pendaftar.';
                try { var p = JSON.parse(xhr.responseText); if (p && p.message) msg = p.message; } catch (e) {}
                showLitAttModalAlert('danger', msg);
                window.LitDeskUI.busy($btn, false);
            }
        });
    });
    $(document).off('click.litdeskSetDeptFill').on('click.litdeskSetDeptFill', '.js-set-dept-fill', function () {
        var $b = $(this);
        $('#setDeptCode').val($b.data('code'));
        $('#setDeptNama').val($b.data('nama'));
        $('#setDeptProdi').val($b.data('prodi'));
        $('#setDeptKw').val($b.data('kw'));
        $('#setDeptNama').focus();
    });
    $(document).off('click.litdeskDeptImportBtn').on('click.litdeskDeptImportBtn', '.js-dept-import-btn', function () {
        var act = $(this).attr('data-import-action');
        if (act) $('#deptImportActionInput').val(act);
    });
})(window.jQuery);
