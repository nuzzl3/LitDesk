<?php
/**
 * LitDesk — Modal Admin Konsultasi Riset: Jadwalkan Sesi Gelombang
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use LitDesk\InputHelper;
use LitDesk\MailHelper;

defined('INDEX_AUTH') or exit('No direct access');
$schSmtpReady = MailHelper::isSmtpConfigured();
?>
<div class="modal fade litdesk-modal" id="modalScheduleRiset" tabindex="-1" role="dialog" aria-labelledby="modalScheduleRisetTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="post" action="<?= InputHelper::e($selfUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= InputHelper::e($csrfToken) ?>">
                <input type="hidden" name="riset_action" value="schedule_session">
                <input type="hidden" name="jenis_konsultasi" id="schJenis" value="">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalScheduleRisetTitle">Jadwalkan Sesi: <span id="schNamaLayanan"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body">
                    <div class="litdesk-form-section-title">1. Pilih Peserta Gelombang Ini (<span id="schQuotaHint">Kuota: <?= (int)$litdeskSettings['riset_min_quota'] ?>&ndash;<?= (int)$litdeskSettings['riset_max_quota'] ?> Orang</span>)</div>
                    <div id="schParticipantsBox" class="border rounded p-2 mb-3 bg-light litdesk-scroll-sm"></div>

                    <div class="litdesk-form-section-title">2. Waktu &amp; Tempat Pelaksanaan</div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="schTanggal">Tanggal Sesi <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_sesi" id="schTanggal" class="form-control" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="schJam">Jam Sesi <span class="text-danger">*</span></label>
                            <input type="text" name="jam_sesi" id="schJam" class="form-control" value="09:00 - 10:30 WIB" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold" for="schTipe">Mode Sesi</label>
                            <select name="tipe_kelompok" id="schTipe" class="form-control">
                                <option value="KELOMPOK" id="schOptKelompok">Kelompok (<?= (int)$litdeskSettings['riset_min_quota'] ?>&ndash;<?= (int)$litdeskSettings['riset_max_quota'] ?> Orang)</option>
                                <option value="INDIVIDUAL" id="schOptIndividual">Individual / Khusus (1&ndash;<?= (int)$litdeskSettings['riset_max_quota'] ?> Orang)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4 mb-0">
                            <label class="small font-weight-bold" for="schMetode">Metode</label>
                            <select name="metode" id="schMetode" class="form-control">
                                <option value="Luring">Tatap Muka (Luring)</option>
                                <option value="Daring">Daring (Zoom/Meet)</option>
                                <option value="Hybrid">Hybrid</option>
                            </select>
                        </div>
                        <div class="form-group col-md-8 mb-0">
                            <label class="small font-weight-bold" for="schLokasi">Ruangan / Tautan Pertemuan</label>
                            <input type="text" name="lokasi_atau_link" id="schLokasi" class="form-control" value="Ruang Konsultasi Riset Perpustakaan" placeholder="Nama ruang atau tautan pertemuan">
                        </div>
                    </div>

                    <div class="mt-3 pt-2 border-top">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="schSendEmail" name="send_email_notify" value="1" <?= $schSmtpReady ? 'checked' : '' ?>>
                            <label class="custom-control-label small font-weight-bold" for="schSendEmail">
                                Kirim email notifikasi jadwal ke peserta terpilih
                            </label>
                        </div>
                        <small class="form-text text-muted">
                            <?= $schSmtpReady
                                ? 'Alamat email diambil otomatis dari data anggota SLiMS (atau kolom kontak jika valid). Jadwal tetap tersimpan meski pengiriman gagal.'
                                : 'SMTP SLiMS (config/mail.php) belum dikonfigurasi, sehingga email belum akan terkirim sampai SMTP diaktifkan.' ?>
                        </small>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-litdesk-primary">Simpan Jadwal Sesi</button>
                </div>
            </form>
        </div>
    </div>
</div>
