/**
 * LitDesk — JavaScript Portal Publik OPAC (jQuery 2.1.4 / ES5, Aksesibilitas & State UI Seragam)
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
    var selfPortalUrl = cfg.selfPortalUrl || 'index.php?p=litdesk';
    var swbBase = cfg.swbBase || './';
    var csrfVal = cfg.csrfToken || '';
    var chatbotFlow = cfg.chatbotFlow || null;
    var statusMetaMap = cfg.statusMeta || {};

    function escText(s) {
        return String(s == null ? '' : s);
    }

    function showAlert(type, msg) {
        var box = document.getElementById('litdeskAjaxAlert');
        if (!box) return;
        box.innerHTML = '';
        var div = document.createElement('div');
        div.className = 'alert alert-' + (type === 'success' ? 'success' : 'danger');
        div.setAttribute('role', 'alert');
        div.textContent = escText(msg);
        box.appendChild(div);
        if (typeof box.scrollIntoView === 'function') {
            box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    function setBtnBusy(btn, isBusy, label) {
        if (!btn) return;
        if (isBusy) {
            if (btn.getAttribute('data-ld-orig') === null) {
                btn.setAttribute('data-ld-orig', btn.textContent || '');
            }
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>';
            btn.appendChild(document.createTextNode(label || 'Memproses…'));
        } else {
            var orig = btn.getAttribute('data-ld-orig');
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            if (orig !== null) {
                btn.textContent = orig;
                btn.removeAttribute('data-ld-orig');
            }
        }
    }

    window.LitDeskPortal = {
        showAlert: showAlert,
        busy: setBtnBusy
    };

    var stopPropLinks = document.querySelectorAll('.js-litdesk-stop-prop');
    for (var sp = 0; sp < stopPropLinks.length; sp++) {
        stopPropLinks[sp].addEventListener('click', function (ev) { ev.stopPropagation(); });
    }

    function bindAccessibleTabs(btnSelector, attrName, onSwitch) {
        var btns = document.querySelectorAll(btnSelector);
        function activate(mode, shouldFocus) {
            for (var i = 0; i < btns.length; i++) {
                var isCur = btns[i].getAttribute(attrName) === mode;
                btns[i].classList.toggle('active', isCur);
                btns[i].classList.toggle('is-active', isCur);
                btns[i].setAttribute('aria-selected', isCur ? 'true' : 'false');
                btns[i].setAttribute('tabindex', isCur ? '0' : '-1');
                if (isCur && shouldFocus) btns[i].focus();
            }
            onSwitch(mode);
        }
        for (var j = 0; j < btns.length; j++) {
            btns[j].addEventListener('click', function () {
                activate(this.getAttribute(attrName), false);
            });
            btns[j].addEventListener('keydown', function (ev) {
                var key = ev.key || ev.which;
                var idx = -1;
                for (var k = 0; k < btns.length; k++) {
                    if (btns[k] === this) { idx = k; break; }
                }
                if (idx < 0) return;
                var nextIdx = -1;
                if (key === 'ArrowRight' || key === 39) nextIdx = (idx + 1) % btns.length;
                else if (key === 'ArrowLeft' || key === 37) nextIdx = (idx - 1 + btns.length) % btns.length;
                else if (key === 'Home' || key === 36) nextIdx = 0;
                else if (key === 'End' || key === 35) nextIdx = btns.length - 1;
                if (nextIdx >= 0) {
                    ev.preventDefault();
                    activate(btns[nextIdx].getAttribute(attrName), true);
                }
            });
        }
        return activate;
    }

    // 1. Sub-tab Reference Desk & Literasi
    var switchRefMode = bindAccessibleTabs('[data-ref-mode]', 'data-ref-mode', function (mode) {
        var map = { chat: 'ref-mode-chat', tanya: 'ref-mode-tanya', lacak: 'ref-mode-lacak' };
        for (var k in map) {
            if (!map.hasOwnProperty(k)) continue;
            var el = document.getElementById(map[k]);
            if (el) el.classList.toggle('d-none', k !== mode);
        }
    });

    bindAccessibleTabs('[data-lit-mode]', 'data-lit-mode', function (mode) {
        var pAg = document.getElementById('lit-mode-agenda');
        var pMt = document.getElementById('lit-mode-materi');
        if (pAg) pAg.classList.toggle('d-none', mode !== 'agenda');
        if (pMt) pMt.classList.toggle('d-none', mode !== 'materi');
    });

    // 2. Asisten Chat Interaktif
    var chatContainer = document.getElementById('litdeskChatMessages');
    function appendUserMessage(text) {
        if (!chatContainer) return;
        var row = document.createElement('div');
        row.className = 'litdesk-msg-row is-user';
        var bubble = document.createElement('div');
        bubble.className = 'litdesk-msg-bubble';
        bubble.textContent = text;
        row.appendChild(bubble);
        chatContainer.appendChild(row);
        chatContainer.scrollTop = chatContainer.scrollHeight;
    }

    function appendBotNode(nodeId) {
        if (!chatContainer || !chatbotFlow || !chatbotFlow.nodes) return;
        var node = chatbotFlow.nodes[nodeId] || chatbotFlow.nodes[chatbotFlow.start_node_id || 'menu_utama'];
        if (!node) return;

        var row = document.createElement('div');
        row.className = 'litdesk-msg-row is-bot';
        var bubble = document.createElement('div');
        bubble.className = 'litdesk-msg-bubble';
        bubble.textContent = node.message || '';

        if (node.link_url) {
            var linkWrap = document.createElement('div');
            linkWrap.className = 'mt-2';
            var a = document.createElement('a');
            a.href = node.link_url;
            if (/^https?:\/\//i.test(node.link_url)) {
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
            }
            a.className = 'btn btn-sm btn-outline-primary';
            a.textContent = (node.link_label || 'Buka Tautan') + ' \u2197';
            linkWrap.appendChild(a);
            bubble.appendChild(linkWrap);
        }
        row.appendChild(bubble);

        var opts = node.options || [];
        if (opts.length > 0) {
            var optWrap = document.createElement('div');
            optWrap.className = 'litdesk-chat-options';
            for (var oi = 0; oi < opts.length; oi++) {
                (function (opt) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'litdesk-chat-opt-btn' + (opt.action_type === 'open_ticket' ? ' is-ticket-cta' : '');
                    btn.textContent = opt.label || 'Pilih';
                    btn.addEventListener('click', function () {
                        var siblings = optWrap.querySelectorAll('button');
                        for (var s = 0; s < siblings.length; s++) siblings[s].disabled = true;
                        appendUserMessage(opt.label || '');
                        if (opt.action_type === 'open_ticket') {
                            switchRefMode('tanya', false);
                        } else if (opt.action_type === 'switch_tab' && opt.target) {
                            window.location.href = selfPortalUrl + '&tab=' + encodeURIComponent(opt.target);
                        } else if (opt.action_type === 'url' && opt.target) {
                            if (/^https?:\/\//i.test(opt.target)) {
                                window.open(opt.target, '_blank', 'noopener');
                            } else {
                                window.location.href = opt.target;
                            }
                        } else {
                            appendBotNode(opt.target || chatbotFlow.start_node_id || 'menu_utama');
                        }
                    });
                    optWrap.appendChild(btn);
                })(opts[oi]);
            }
            row.appendChild(optWrap);
        }
        chatContainer.appendChild(row);
        chatContainer.scrollTop = chatContainer.scrollHeight;
    }

    function initChatbot() {
        if (!chatContainer) return;
        chatContainer.innerHTML = '';
        appendBotNode((chatbotFlow && chatbotFlow.start_node_id) ? chatbotFlow.start_node_id : 'menu_utama');
    }
    initChatbot();

    var btnResetBot = document.getElementById('btnResetChatbot');
    if (btnResetBot) btnResetBot.addEventListener('click', initChatbot);

    var btnGoTrackCreated = document.getElementById('btnGoTrackCreated');
    if (btnGoTrackCreated) {
        btnGoTrackCreated.addEventListener('click', function () { switchRefMode('lacak', false); });
    }

    var btnCopy = document.getElementById('btnCopyTicketCredentials');
    if (btnCopy) {
        btnCopy.addEventListener('click', function () {
            var codeText = (document.getElementById('createdTicketCode') || {}).textContent || '';
            var accessText = (document.getElementById('createdTicketAccessCode') || {}).textContent || '';
            var payload = 'Kode Tiket: ' + codeText.trim() + (accessText.trim() ? '\nKode Akses: ' + accessText.trim() : '');
            var btn = this;
            var origLbl = btn.textContent;
            function markCopied() {
                btn.textContent = 'Tersalin!';
                setTimeout(function () { btn.textContent = origLbl; }, 2000);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(payload).then(markCopied, function () {});
            } else {
                var ta = document.createElement('textarea');
                ta.value = payload;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); markCopied(); } catch (err) {}
                document.body.removeChild(ta);
            }
        });
    }

    // 3. Topik Konsultasi Riset (klik + keyboard Enter/Space)
    var topicCards = document.querySelectorAll('.litdesk-topic-card[data-quota-code]');
    var selectRiset = document.getElementById('selectJenisRiset');
    var risetSummaryEl = document.getElementById('risetSelectedTopicLabel');

    function selectTopicByCode(code) {
        for (var x = 0; x < topicCards.length; x++) {
            var isMatch = topicCards[x].getAttribute('data-quota-code') === code;
            topicCards[x].classList.toggle('is-selected', isMatch);
            topicCards[x].setAttribute('aria-pressed', isMatch ? 'true' : 'false');
            if (isMatch && risetSummaryEl) {
                risetSummaryEl.textContent = topicCards[x].getAttribute('data-topic-name') || code;
            }
        }
        if (selectRiset && selectRiset.value !== code) {
            selectRiset.value = code;
        }
    }
    for (var tc = 0; tc < topicCards.length; tc++) {
        topicCards[tc].addEventListener('click', function () {
            selectTopicByCode(this.getAttribute('data-quota-code'));
        });
        topicCards[tc].addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter' || ev.key === ' ' || ev.which === 13 || ev.which === 32) {
                ev.preventDefault();
                selectTopicByCode(this.getAttribute('data-quota-code'));
            }
        });
    }
    if (selectRiset) {
        selectRiset.addEventListener('change', function () { selectTopicByCode(this.value); });
    }

    // 4. Refresh progress kuota & render hasil lacak tiket
    function formatCompactQuotaJs(info) {
        var cnt = parseInt(info.count, 10) || 0;
        var min = parseInt(info.min_size, 10) || 3;
        var max = parseInt(info.max_size, 10) || 5;
        if (info.status === 'EMPTY') return '0/' + max;
        if (info.status === 'WAITING_FOR_QUOTA') return cnt + '/' + min + ' Menunggu';
        if (info.status === 'READY_TO_SCHEDULE') return cnt + '/' + max + ' Siap';
        return cnt + ' \u00b7 ' + (info.batches_ready || 1) + ' Gelombang';
    }

    function refreshQuotaBars() {
        if (typeof window.jQuery === 'undefined') return;
        window.jQuery.getJSON(endpoint + '&litdesk_ajax=1&action=quota_status', function (res) {
            if (!res || !res.ok || !res.data) return;
            for (var code in res.data) {
                if (!res.data.hasOwnProperty(code)) continue;
                var info = res.data[code];
                var box = document.querySelector('[data-quota-code="' + code + '"]');
                if (!box) continue;
                var badgeEl = box.querySelector('.quota-badge');
                var barEl = box.querySelector('.quota-bar');
                if (badgeEl) badgeEl.textContent = formatCompactQuotaJs(info);
                if (barEl) barEl.style.width = info.max_progress_pct + '%';
            }
        });
    }

    function renderTrackedTicketDom(ticket, verifierVal) {
        var box = document.getElementById('litdeskTrackResultBox');
        if (!box) return;
        box.innerHTML = '';

        var meta = statusMetaMap[ticket.status_layanan] || { label: ticket.status_layanan || '-', tone: 'neutral' };
        var card = document.createElement('div');
        card.className = 'mt-3 p-3 bg-light rounded border';

        var topRow = document.createElement('div');
        topRow.className = 'd-flex justify-content-between align-items-center flex-wrap mb-2';
        var leftInfo = document.createElement('div');
        var strongLbl = document.createElement('strong');
        strongLbl.appendChild(document.createTextNode('Tiket '));
        var codeEl = document.createElement('code');
        codeEl.textContent = ticket.id_tiket || '';
        strongLbl.appendChild(codeEl);
        leftInfo.appendChild(strongLbl);
        var dateSpan = document.createElement('span');
        dateSpan.className = 'text-muted small ml-2';
        dateSpan.textContent = String(ticket.created_at || '').substring(0, 16);
        leftInfo.appendChild(dateSpan);

        var pill = document.createElement('span');
        pill.className = 'litdesk-pill litdesk-pill--' + meta.tone;
        pill.textContent = meta.label;
        topRow.appendChild(leftInfo);
        topRow.appendChild(pill);
        card.appendChild(topRow);

        var qWrap = document.createElement('div');
        qWrap.className = 'mb-2';
        var qTitle = document.createElement('div');
        qTitle.className = 'small text-muted font-weight-bold';
        qTitle.textContent = 'Pertanyaan Anda:';
        var qBody = document.createElement('div');
        qBody.className = 'litdesk-preline';
        qBody.textContent = ticket.topik_pertanyaan || '';
        qWrap.appendChild(qTitle);
        qWrap.appendChild(qBody);
        card.appendChild(qWrap);

        var ansWrap = document.createElement('div');
        ansWrap.className = 'p-3 bg-white rounded border mb-3';
        var ansTitle = document.createElement('div');
        ansTitle.className = 'small text-muted font-weight-bold mb-1';
        ansTitle.textContent = 'Jawaban Pustakawan' + (ticket.nama_pustakawan ? ' (' + ticket.nama_pustakawan + ')' : '') + ':';
        ansWrap.appendChild(ansTitle);
        if (ticket.sumber_direkomendasikan) {
            var ansBody = document.createElement('div');
            ansBody.className = 'litdesk-preline';
            ansBody.textContent = ticket.sumber_direkomendasikan;
            ansWrap.appendChild(ansBody);
        } else {
            var ansEmpty = document.createElement('div');
            ansEmpty.className = 'text-muted small';
            var em = document.createElement('em');
            em.textContent = 'Pertanyaan Anda sedang dalam antrean pustakawan.';
            ansEmpty.appendChild(em);
            ansWrap.appendChild(ansEmpty);
        }
        if (ticket.biblio && ticket.biblio.biblio_id) {
            var bibDiv = document.createElement('div');
            bibDiv.className = 'mt-2 pt-2 border-top small';
            var bibStrong = document.createElement('strong');
            bibStrong.textContent = 'Koleksi Direkomendasikan:';
            bibDiv.appendChild(bibStrong);
            var bibLink = document.createElement('a');
            bibLink.href = swbBase + 'index.php?p=show_detail&id=' + parseInt(ticket.biblio.biblio_id, 10);
            bibLink.target = '_blank';
            bibLink.rel = 'noopener noreferrer';
            bibLink.className = 'font-weight-bold ml-1';
            bibLink.textContent = (ticket.biblio.title || ('Biblio #' + ticket.biblio.biblio_id)) + ' \u2197';
            bibDiv.appendChild(bibLink);
            if (ticket.biblio.call_number) {
                var callSpan = document.createElement('span');
                callSpan.className = 'text-muted ml-1';
                callSpan.textContent = '(No. Panggil: ' + ticket.biblio.call_number + ')';
                bibDiv.appendChild(callSpan);
            }
            ansWrap.appendChild(bibDiv);
        }
        card.appendChild(ansWrap);

        var fuWrap = document.createElement('div');
        fuWrap.className = 'mb-3 small js-track-followup-wrap' + (ticket.tindak_lanjut_pemustaka ? '' : ' d-none');
        var fuStrong = document.createElement('strong');
        fuStrong.textContent = 'Riwayat Tanggapan Anda:';
        var fuText = document.createElement('div');
        fuText.className = 'p-2 bg-white rounded border mt-1 js-track-followup-text litdesk-preline';
        fuText.textContent = ticket.tindak_lanjut_pemustaka || '';
        fuWrap.appendChild(fuStrong);
        fuWrap.appendChild(fuText);
        card.appendChild(fuWrap);

        var form = document.createElement('form');
        form.method = 'post';
        form.className = 'js-litdesk-reply-ticket-form';
        var hiddens = [
            ['csrf_token', csrfVal], ['litdesk_action', 'reply_ticket'],
            ['kode_tiket', ticket.id_tiket || ''], ['verifier', verifierVal || '']
        ];
        for (var hi = 0; hi < hiddens.length; hi++) {
            var inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = hiddens[hi][0];
            inp.value = hiddens[hi][1];
            form.appendChild(inp);
        }
        var fg = document.createElement('div');
        fg.className = 'form-group mb-2';
        var lbl = document.createElement('label');
        lbl.className = 'small font-weight-bold mb-1';
        lbl.setAttribute('for', 'replyFollowupText');
        lbl.textContent = 'Balas / Konfirmasi Jawaban:';
        var ta = document.createElement('textarea');
        ta.id = 'replyFollowupText';
        ta.name = 'tindak_lanjut_pemustaka';
        ta.className = 'form-control form-control-sm';
        ta.rows = 2;
        ta.required = true;
        ta.placeholder = 'Contoh: Terima kasih, bukunya sudah saya temukan di rak.';
        fg.appendChild(lbl);
        fg.appendChild(ta);
        form.appendChild(fg);
        var subBtn = document.createElement('button');
        subBtn.type = 'submit';
        subBtn.className = 'btn btn-sm btn-success';
        subBtn.textContent = 'Kirim Tanggapan';
        form.appendChild(subBtn);
        card.appendChild(form);
        box.appendChild(card);
    }

    var jqBound = false;
    function bindJqueryHandlers() {
        if (jqBound || typeof window.jQuery === 'undefined') {
            return false;
        }
        jqBound = true;
        var $ = window.jQuery;

        $(document).off('click.litdeskOpenPresensi').on('click.litdeskOpenPresensi', '.js-open-presensi-modal', function () {
            var $b = $(this);
            $('#selectIdKegiatan').val($b.attr('data-keg') || '');
            $('#modalLitJudul').text($b.attr('data-judul') || '');
            $('#modalLitTanggal').text($b.attr('data-tanggal') || '');
            if (typeof $.fn.modal === 'function') {
                $('#modalLitPresensi').modal('show');
            }
        });

        $(document).off('submit.litdeskTrack').on('submit.litdeskTrack', '#litdeskTrackTicketForm', function (e) {
            e.preventDefault();
            var $form = $(this);
            var btn = $form.find('button[type="submit"]')[0];
            var verVal = $form.find('input[name="verifier"]').val() || '';
            setBtnBusy(btn, true, 'Memeriksa…');
            $.ajax({
                url: endpoint, type: 'POST', data: $form.serialize() + '&litdesk_ajax=1', dataType: 'json',
                success: function (res) {
                    if (res && res.ok && res.ticket) {
                        var box = document.getElementById('litdeskAjaxAlert');
                        if (box) box.innerHTML = '';
                        renderTrackedTicketDom(res.ticket, verVal);
                    } else {
                        showAlert('danger', (res && res.message) ? res.message : 'Tiket tidak ditemukan atau verifikasi tidak cocok.');
                    }
                },
                error: function (xhr) {
                    var msg = 'Gagal memeriksa tiket. Periksa Kode Tiket dan Kode Akses Anda.';
                    try { var p = JSON.parse(xhr.responseText); if (p && p.message) msg = p.message; } catch (err) {}
                    showAlert('danger', msg);
                },
                complete: function () { setBtnBusy(btn, false); }
            });
        });

        $(document).on('submit.litdeskReply', '.js-litdesk-reply-ticket-form', function (e) {
            e.preventDefault();
            var $form = $(this);
            var btn = $form.find('button[type="submit"]')[0];
            setBtnBusy(btn, true, 'Mengirim…');
            $.ajax({
                url: endpoint, type: 'POST', data: $form.serialize() + '&litdesk_ajax=1', dataType: 'json',
                success: function (res) {
                    if (res && res.ok) {
                        showAlert('success', res.message || 'Tanggapan berhasil disimpan.');
                        var $card = $form.closest('.border');
                        $card.find('.js-track-followup-text').text(res.tindak_lanjut_pemustaka || '');
                        $card.find('.js-track-followup-wrap').removeClass('d-none');
                        $form.find('textarea').val('');
                    } else {
                        showAlert('danger', (res && res.message) ? res.message : 'Gagal mengirim tanggapan.');
                    }
                },
                error: function (xhr) {
                    var msg = 'Gagal mengirim tanggapan tiket. Silakan coba kembali.';
                    try { var p = JSON.parse(xhr.responseText); if (p && p.message) msg = p.message; } catch (err) {}
                    showAlert('danger', msg);
                },
                complete: function () { setBtnBusy(btn, false); }
            });
        });

        $(document).on('submit.litdeskPortalForm', '.litdesk-ajax-form', function (e) {
            e.preventDefault();
            var $form = $(this);
            var btn = $form.find('button[type="submit"]')[0];
            setBtnBusy(btn, true, 'Menyimpan…');
            $.ajax({
                url: endpoint, type: 'POST', data: $form.serialize() + '&litdesk_ajax=1', dataType: 'json',
                success: function (res) {
                    if (res && res.ok) {
                        var fType = $form.attr('data-form-type');
                        if (fType === 'presensi') {
                            var $modal = $('#modalLitPresensi');
                            if (typeof $.fn.modal === 'function') {
                                $modal.one('hidden.bs.modal', function () {
                                    showAlert('success', res.message || 'Presensi berhasil dicatat.');
                                }).modal('hide');
                            } else {
                                $modal.removeClass('show').hide();
                                $('.modal-backdrop').remove();
                                $('body').removeClass('modal-open');
                                showAlert('success', res.message || 'Presensi berhasil dicatat.');
                            }
                        } else {
                            showAlert('success', res.message || 'Permintaan berhasil disimpan.');
                        }
                        if (fType === 'riset') refreshQuotaBars();
                        if (fType === 'referensi' && res.id_tiket) {
                            var trackInput = document.getElementById('trackKodeTiket');
                            if (trackInput) trackInput.value = res.id_tiket;
                            var trackVer = document.getElementById('trackVerifier');
                            if (trackVer && res.access_code) trackVer.value = res.access_code;
                            var codeEl = document.getElementById('createdTicketCode');
                            var accessWrapEl = document.getElementById('createdTicketAccessWrap');
                            var accessEl = document.getElementById('createdTicketAccessCode');
                            var mailEl = document.getElementById('createdTicketMailNote');
                            var boxEl = document.getElementById('litdeskTicketCreatedBox');
                            if (codeEl) codeEl.textContent = res.id_tiket;
                            if (accessEl) accessEl.textContent = res.access_code || '';
                            if (accessWrapEl) accessWrapEl.classList.toggle('d-none', !res.access_code);
                            if (mailEl) mailEl.textContent = res.email_status || 'Simpan Kode Tiket dan Kode Akses untuk mengecek balasan pustakawan.';
                            if (boxEl) boxEl.classList.remove('d-none');
                        }
                        $form.find('textarea').val('');
                    } else {
                        showAlert('danger', (res && res.message) ? res.message : 'Gagal memproses permintaan.');
                    }
                },
                error: function (xhr) {
                    var msg = 'Mohon periksa kembali isian Anda lalu coba kembali.';
                    try { var p = JSON.parse(xhr.responseText); if (p && p.message) msg = p.message; } catch (err) {}
                    showAlert('danger', msg);
                },
                complete: function () { setBtnBusy(btn, false); }
            });
        });
        return true;
    }

    if (!bindJqueryHandlers()) {
        document.addEventListener('DOMContentLoaded', bindJqueryHandlers);
        window.addEventListener('load', bindJqueryHandlers);
    }
})();
