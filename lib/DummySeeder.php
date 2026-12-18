<?php
/**
 * LitDesk — Generator & Pembersih Data Contoh (Dummy Seeder)
 *
 * Memudahkan pustakawan mengevaluasi tampilan dan alur LitDesk pada instalasi baru.
 * Seluruh data contoh menggunakan prefix kode `%-DEMO-%` agar dapat dihapus 1-klik
 * tanpa menyentuh data operasional perpustakaan yang asli.
 *
 * Penulis : Kamal Abdul Halim (https://github.com/nuzzl3)
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

use PDO;

class DummySeeder
{
    /** Anggota contoh sesuai D-013: [member_id, nama, institusi, email, telepon]. */
    public const DEMO_MEMBERS = [
        ['DEMO2026001', 'Demo Aulia Rahmawati', 'Fakultas / Jurusan Ilmu Kesehatan', 'demo-aulia@contoh.invalid', '081234000001'],
        ['DEMO2026002', 'Demo Budi Santoso', 'Fakultas / Jurusan Teknik & Sains', 'demo-budi@contoh.invalid', '081234000002'],
        ['DEMO2026003', 'Demo Citra Lestari', 'Fakultas / Jurusan Ekonomi & Sosial', 'demo-citra@contoh.invalid', '081234000003'],
        ['DEMO2026004', 'Demo Dr. Dimas Pratama', 'Dosen / Peneliti Kampus', 'demo-dimas@contoh.invalid', '081234000004'],
    ];

    /** Ketiga syarat wajib cocok; selain itu baris `member` dianggap data asli (UB-20). */
    public static function isDemoMember(string $memberId, string $name, string $email): bool
    {
        return preg_match('/^DEMO[0-9]{7}\z/', $memberId) === 1
            && str_starts_with($name, 'Demo ')
            && str_ends_with(strtolower($email), '@contoh.invalid');
    }

    /**
     * Membuat file PDF contoh minimal yang valid di files/litdesk_uploads/
     */
    private static function ensureSamplePdf(string $filename, string $titleText): string
    {
        $dirRes = InputHelper::ensureUploadDir();
        if (!$dirRes['ok']) {
            return '';
        }
        $targetDir = $dirRes['dir'];
        $dest = $targetDir . DIRECTORY_SEPARATOR . $filename;
        if (!file_exists($dest)) {
            $safeTitle = preg_replace('/[^A-Za-z0-9 \-\(\)\.,]/', '', $titleText);
            $stream = "BT /F1 14 Tf 50 760 Td ({$safeTitle}) Tj 0 -24 Td /F1 10 Tf (Dokumen Contoh Bahan Ajar LitDesk - Literasi & Reference Desk) Tj 0 -16 Td (Ganti dokumen ini dengan modul PDF resmi perpustakaan Anda.) Tj ET";
            $len = strlen($stream);
            $pdf = "%PDF-1.4\n"
                . "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
                . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
                . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
                . "4 0 obj << /Length {$len} >> stream\n{$stream}\nendstream endobj\n"
                . "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
                . "xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n0000000460 00000 n \n"
                . "trailer << /Size 6 /Root 1 0 R >>\nstartxref\n530\n%%EOF\n";
            @file_put_contents($dest, $pdf);
            @chmod($dest, 0644);
        }
        return 'files/litdesk_uploads/' . $filename;
    }

    /** Menyisipkan anggota contoh tanpa kata sandi (D-013); mengembalikan jumlah yang tersedia. */
    private static function seedDemoMembers(PDO $db): int
    {
        $added = 0;
        try {
            $today = date('Y-m-d');
            $exp = date('Y-m-d', strtotime('+2 years'));
            $mStmt = $db->prepare(
                "INSERT IGNORE INTO `member`
                (`member_id`, `member_name`, `gender`, `member_type_id`, `member_email`, `member_phone`, `inst_name`,
                 `register_date`, `expire_date`, `member_since_date`, `is_pending`, `mpasswd`, `input_date`, `last_update`)
                VALUES (:id, :nama, 1, 1, :email, :hp, :inst, :reg, :exp, :reg2, 0, NULL, :reg3, :reg4)"
            );
            foreach (self::DEMO_MEMBERS as $dm) {
                if (!self::isDemoMember($dm[0], $dm[1], $dm[3])) {
                    continue;
                }
                $mStmt->execute([
                    'id' => $dm[0], 'nama' => $dm[1], 'email' => $dm[3], 'hp' => $dm[4], 'inst' => $dm[2],
                    'reg' => $today, 'exp' => $exp, 'reg2' => $today, 'reg3' => $today, 'reg4' => $today,
                ]);
                $added += $mStmt->rowCount() > 0 ? 1 : 0;
            }
        } catch (\Throwable $e) {
            // Fallback jika plugin eksternal (mis. Prodi Management) menambah kolom NOT NULL pada tabel member:
            // gunakan anggota yang sudah ada di database SLiMS jika tersedia
            try {
                $existing = $db->query('SELECT `member_id` FROM `member` LIMIT 4')->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($existing)) {
                    $added = count($existing);
                }
            } catch (\Throwable $inner) {
                error_log('[LitDesk][dummy.seed_member] ' . $inner->getMessage());
            }
        }
        return $added;
    }

    /** Menghapus hanya anggota yang lolos isDemoMember(); `LIKE 'DEMO%'` sekadar penyaring kandidat. */
    public static function clearDemoMembers(PDO $db): int
    {
        $rows = $db->query("SELECT `member_id`, `member_name`, `member_email` FROM `member` WHERE `member_id` LIKE 'DEMO%'")
            ->fetchAll(PDO::FETCH_ASSOC);
        $del = $db->prepare('DELETE FROM `member` WHERE `member_id` = ?');
        $deleted = 0;
        foreach ($rows as $r) {
            if (self::isDemoMember((string)$r['member_id'], (string)$r['member_name'], (string)$r['member_email'])) {
                $del->execute([$r['member_id']]);
                $deleted += $del->rowCount();
            }
        }
        return $deleted;
    }

    /**
     * Memuat data contoh realistis untuk seluruh 3 layanan LitDesk
     */
    public static function seed(PDO $db): array
    {
        $counts = ['members' => 0, 'ref' => 0, 'riset_req' => 0, 'riset_sesi' => 0, 'lit_ev' => 0, 'lit_att' => 0];

        $counts['members'] = self::seedDemoMembers($db);

        // 1. Buat contoh file PDF bahan ajar & tautkan ke 1 program riset dan 1 program literasi
        $pdfRiset = self::ensureSamplePdf('contoh_modul_konsultasi_riset.pdf', 'Modul Panduan Penelusuran Literatur & Proposal Riset');
        $pdfLit = self::ensureSamplePdf('contoh_modul_literasi_informasi.pdf', 'Modul Literasi Informasi Akademik & Manajemen Sitasi');

        $rProgs = Standards::getConfiguredResearchServices($db);
        if (isset($rProgs['KR-01']) && empty($rProgs['KR-01']['pdf_bahan_ajar'])) {
            $rProgs['KR-01']['pdf_bahan_ajar'] = $pdfRiset;
            $rProgs['KR-01']['pdf_label'] = 'Panduan Proposal & Riset (PDF)';
            InputHelper::setConfig($db, 'research_programs', $rProgs);
        }
        $lProgs = Standards::getConfiguredLiteracyPrograms($db);
        if (isset($lProgs['LIT-PROG-A']) && empty($lProgs['LIT-PROG-A']['pdf_bahan_ajar'])) {
            $lProgs['LIT-PROG-A']['pdf_bahan_ajar'] = $pdfLit;
            $lProgs['LIT-PROG-A']['pdf_label'] = 'Modul Akses E-Journal & OPAC (PDF)';
            InputHelper::setConfig($db, 'literacy_programs', $lProgs);
        }

        // 2. Data Dummy Reference Desk (3 tiket/log)
        $refStmt = $db->prepare(
            "INSERT IGNORE INTO `plg_litdesk_ref_logs`
            (`id_tiket`, `member_id`, `nama_pemustaka`, `peran`, `kode_prodi`, `kontak`, `kanal`, `jenis_sublayanan`,
             `topik_pertanyaan`, `sumber_direkomendasikan`, `tindak_lanjut_pemustaka`, `durasi_menit`, `status_layanan`,
             `nama_pustakawan`, `created_at`, `responded_at`)
            VALUES
            (:tiket, :mid, :nama, :peran, :prodi, :kontak, :kanal, :sub,
             :topik, :jawab, :tl, :dur, :status, :pust, :c_at, :r_at)"
        );
        $now = date('Y-m-d H:i:s');
        $yesterday = date('Y-m-d H:i:s', strtotime('-1 day'));
        $refRows = [
            [
                'tiket' => 'REF-DEMO-001', 'mid' => 'DEMO2026001', 'nama' => 'Demo Aulia Rahmawati', 'peran' => 'Mahasiswa',
                'prodi' => 'PRODI_A', 'kontak' => 'demo-aulia@contoh.invalid', 'kanal' => 'Daring', 'sub' => 'REF-03',
                'topik' => 'Bagaimana strategi kata kunci Boolean yang tepat untuk mencari jurnal terbaru tentang literasi kesehatan digital 5 tahun terakhir?',
                'jawab' => null, 'tl' => null, 'dur' => 35, 'status' => 'BARU', 'pust' => null, 'c_at' => $now, 'r_at' => null,
            ],
            [
                'tiket' => 'REF-DEMO-002', 'mid' => 'DEMO2026002', 'nama' => 'Demo Budi Santoso', 'peran' => 'Mahasiswa',
                'prodi' => 'PRODI_B', 'kontak' => 'demo-budi@contoh.invalid', 'kanal' => 'Daring', 'sub' => 'REF-02',
                'topik' => 'Mohon panduan mencari e-book metode penelitian teknik dan cara sitasi IEEE di Mendeley.',
                'jawab' => "Silakan telusuri kata kunci 'Research Methodology' pada OPAC dengan filter GMD E-Book, lalu ekspor sitasi RIS ke Mendeley Desktop/Reference Manager.",
                'tl' => '[' . date('Y-m-d H:i') . '] Terima kasih, panduan sangat membantu dan referensi sudah saya unduh.',
                'dur' => 30, 'status' => 'SELESAI', 'pust' => 'Pustakawan Referensi', 'c_at' => $yesterday, 'r_at' => $now,
            ],
            [
                'tiket' => 'REF-DEMO-003', 'mid' => 'DEMO2026003', 'nama' => 'Demo Citra Lestari', 'peran' => 'Mahasiswa',
                'prodi' => 'PRODI_C', 'kontak' => 'demo-citra@contoh.invalid', 'kanal' => 'Luring', 'sub' => 'REF-01',
                'topik' => 'Pengecekan lokasi rak buku teks Manajemen Strategis edisi terbaru di lantai 2.',
                'jawab' => 'Diarahkan ke rak klasifikasi 658.4 lantai 2 zona koleksi teks.',
                'tl' => null, 'dur' => 5, 'status' => 'SELESAI', 'pust' => 'Pustakawan Meja Layanan', 'c_at' => $yesterday, 'r_at' => $yesterday,
            ],
        ];
        foreach ($refRows as $r) {
            $refStmt->execute($r);
            if ($refStmt->rowCount() > 0) {
                $counts['ref']++;
            }
        }

        // 3. Data Dummy Konsultasi Riset (1 sesi terjadwal + 3 antrean siap dijadwalkan di KR-01 + 1 antrean di KR-05)
        $sesStmt = $db->prepare(
            "INSERT IGNORE INTO `plg_litdesk_riset_sessions`
            (`id_sesi`, `jenis_konsultasi`, `tipe_kelompok`, `tanggal_sesi`, `jam_sesi`, `metode`, `lokasi_atau_link`,
             `jumlah_peserta_terjadwal`, `jumlah_peserta_hadir`, `fase_selesai`, `ringkasan_masalah`, `saran_kunci`,
             `tindak_lanjut`, `status_sesi`, `nama_pustakawan`, `created_at`)
            VALUES
            (:id_sesi, :jenis, :tipe, :tgl, :jam, :metode, :lok, :jml, :hadir, :fase, :ringkasan, :saran, :tl, :st, :pust, NOW())"
        );
        $sesStmt->execute([
            'id_sesi' => 'SES-DEMO-001',
            'jenis' => 'KR-02',
            'tipe' => 'KELOMPOK',
            'tgl' => date('Y-m-d', strtotime('+3 days')),
            'jam' => '09:30 - 11:00 WIB',
            'metode' => 'Hybrid',
            'lok' => 'Ruang Diskusi Perpustakaan Lt. 2 / Zoom Meeting',
            'jml' => 3,
            'hadir' => 0,
            'fase' => '',
            'ringkasan' => null,
            'saran' => null,
            'tl' => 'MENUNGGU',
            'st' => 'TERJADWAL',
            'pust' => 'Pustakawan Konsultasi Riset',
        ]);
        if ($sesStmt->rowCount() > 0) {
            $counts['riset_sesi']++;
        }

        $reqStmt = $db->prepare(
            "INSERT IGNORE INTO `plg_litdesk_riset_requests`
            (`id_permintaan`, `member_id`, `nama_pemustaka`, `peran`, `kode_prodi`, `kontak`, `jenis_konsultasi`,
             `topik_riset`, `status_antrean`, `id_sesi`, `created_at`)
            VALUES
            (:id_req, :mid, :nama, :peran, :prodi, :kontak, :jenis, :topik, :status, :sesi, NOW())"
        );
        $reqRows = [
            ['REQ-DEMO-001', 'DEMO2026001', 'Demo Aulia Rahmawati', 'Mahasiswa', 'PRODI_A', 'demo-aulia@contoh.invalid', 'KR-01', 'Analisis determinan literasi informasi pada mahasiswa tingkat akhir.', 'MENUNGGU_KUOTA', null],
            ['REQ-DEMO-002', 'DEMO2026002', 'Demo Budi Santoso', 'Mahasiswa', 'PRODI_B', 'demo-budi@contoh.invalid', 'KR-01', 'Pemetaan celah penelitian sistem katalog digital berbasis AI untuk perpustakaan kampus.', 'MENUNGGU_KUOTA', null],
            ['REQ-DEMO-003', 'DEMO2026003', 'Demo Citra Lestari', 'Mahasiswa', 'PRODI_C', 'demo-citra@contoh.invalid', 'KR-01', 'Penyusunan kerangka proposal studi perilaku pencarian informasi generasi Z.', 'MENUNGGU_KUOTA', null],
            ['REQ-DEMO-004', 'DEMO2026004', 'Demo Dr. Dimas Pratama', 'Dosen', 'LINTAS_UNIT', 'demo-dimas@contoh.invalid', 'KR-05', 'Evaluasi laporan similaritas manuskrip artikel jurnal terakreditasi SINTA 2.', 'MENUNGGU_KUOTA', null],
            ['REQ-DEMO-005', 'DEMO2026001', 'Demo Aulia Rahmawati', 'Mahasiswa', 'PRODI_A', 'demo-aulia@contoh.invalid', 'KR-02', 'Strategi pencarian sistematis pada pangkalan data jurnal ilmiah internasional.', 'TERJADWAL', 'SES-DEMO-001'],
        ];
        foreach ($reqRows as $rq) {
            $reqStmt->execute([
                'id_req' => $rq[0], 'mid' => $rq[1], 'nama' => $rq[2], 'peran' => $rq[3], 'prodi' => $rq[4],
                'kontak' => $rq[5], 'jenis' => $rq[6], 'topik' => $rq[7], 'status' => $rq[8], 'sesi' => $rq[9],
            ]);
            if ($reqStmt->rowCount() > 0) {
                $counts['riset_req']++;
            }
        }

        // 4. Data Dummy Literasi Informasi (2 kelas: 1 wajib_daftar=1 + 2 pendaftar, 1 terlaksana lama wajib_daftar=0)
        $evStmt = $db->prepare(
            "INSERT IGNORE INTO `plg_litdesk_lit_events`
            (`id_kegiatan`, `tahun`, `judul_kegiatan`, `kategori_program`, `is_orientasi_maba`, `is_muatan_lokal`,
             `kode_prodi_target`, `tanggal_pelaksanaan`, `jam_pelaksanaan`, `jam_mulai`, `jam_selesai`, `metode`, `lokasi_atau_link`,
             `sasaran_peserta`, `kuota_peserta`, `narasumber`, `jumlah_peserta_hadir`, `skor_evaluasi_rata2`, `ringkasan_evaluasi`,
             `file_bukti`, `status_kegiatan`, `mode_presensi`, `wajib_daftar`, `created_at`)
            VALUES
            (:keg, :thn, :judul, :kat, :maba, :lokal, :target, :tgl, :jam, :jm, :js, :metode, :lok, :sasaran, :kuota, :nara, :hadir, :skor, :ringkasan, :bukti, :st, :mp, :wd, NOW())"
        );
        $evRows = [
            [
                'keg' => 'LIT-DEMO-001', 'thn' => (int)date('Y'),
                'judul' => 'Workshop Manajemen Sitasi Mendeley & Pencegahan Plagiarisme',
                'kat' => 'LIT-PROG-B', 'maba' => 0, 'lokal' => 1, 'target' => 'SEMUA',
                'tgl' => date('Y-m-d', strtotime('+5 days')), 'jam' => '09:00 - 11:30 WIB',
                'jm' => '09:00:00', 'js' => '11:30:00',
                'metode' => 'Hybrid', 'lok' => 'Aula Perpustakaan Utama / Zoom Meeting',
                'sasaran' => 'Mahasiswa Tugas Akhir & Dosen', 'kuota' => 30, 'nara' => 'Tim Pustakawan Literasi',
                'hadir' => 2, 'skor' => 4.00, 'ringkasan' => 'Pendaftaran dan presensi digital dibuka melalui portal LitDesk.',
                'bukti' => $pdfLit, 'st' => 'TERPUBLIKASI', 'mp' => 'OTOMATIS_HARI_H', 'wd' => 1,
            ],
            [
                'keg' => 'LIT-DEMO-002', 'thn' => (int)date('Y'),
                'judul' => 'Orientasi Perpustakaan & Strategi Penelusuran E-Journal Mahasiswa Baru',
                'kat' => 'LIT-PROG-A', 'maba' => 1, 'lokal' => 0, 'target' => 'PRODI_A',
                'tgl' => date('Y-m-d', strtotime('-7 days')), 'jam' => '13:00 - 15:00 WIB',
                'jm' => null, 'js' => null,
                'metode' => 'Luring', 'lok' => 'Ruang Audio Visual Perpustakaan',
                'sasaran' => 'Mahasiswa Baru', 'kuota' => null, 'nara' => 'Koordinator Layanan Pemustaka',
                'hadir' => 2, 'skor' => 3.75, 'ringkasan' => 'Peserta antusias mempraktikkan pencarian OPAC dan unduh modul PDF.',
                'bukti' => $pdfLit, 'st' => 'TERLAKSANA', 'mp' => 'OTOMATIS_HARI_H', 'wd' => 0,
            ],
        ];
        foreach ($evRows as $ev) {
            $evStmt->execute($ev);
            if ($evStmt->rowCount() > 0) {
                $counts['lit_ev']++;
            }
        }

        try {
            $regStmt = $db->prepare(
                "INSERT IGNORE INTO `plg_litdesk_lit_registrations`
                (`id_pendaftaran`, `id_kegiatan`, `member_id`, `nama_peserta`, `peran`, `kode_prodi`, `status_pendaftaran`, `sumber_daftar`, `registered_at`)
                VALUES (:reg, :keg, :mid, :nama, :peran, :prodi, 'TERDAFTAR', 'OPAC', NOW())"
            );
            foreach ([
                ['REG-DEMO-001', 'LIT-DEMO-001', 'DEMO2026001', 'Demo Aulia Rahmawati', 'Mahasiswa', 'PRODI_A'],
                ['REG-DEMO-002', 'LIT-DEMO-001', 'DEMO2026002', 'Demo Budi Santoso', 'Mahasiswa', 'PRODI_B'],
            ] as $rg) {
                $regStmt->execute(['reg' => $rg[0], 'keg' => $rg[1], 'mid' => $rg[2], 'nama' => $rg[3], 'peran' => $rg[4], 'prodi' => $rg[5]]);
            }
        } catch (\Throwable $e) {
            // Abaikan bila tabel registrasi belum termigrasi
        }

        $attStmt = $db->prepare(
            "INSERT IGNORE INTO `plg_litdesk_lit_attendees`
            (`id_presensi`, `id_kegiatan`, `member_id`, `nama_peserta`, `peran`, `kode_prodi`, `tingkat_kepuasan`, `umpan_balik`, `created_at`)
            VALUES (:att, :keg, :mid, :nama, :peran, :prodi, :kep, :ub, NOW())"
        );
        $attRows = [
            ['ATT-DEMO-001', 'LIT-DEMO-001', 'DEMO2026001', 'Demo Aulia Rahmawati', 'Mahasiswa', 'PRODI_A', 4, 'Materi sangat aplikatif untuk penyusunan skripsi.'],
            ['ATT-DEMO-002', 'LIT-DEMO-001', 'DEMO2026002', 'Demo Budi Santoso', 'Mahasiswa', 'PRODI_B', 4, 'Mohon adakan sesi lanjutan khusus Zotero & VOSviewer.'],
            ['ATT-DEMO-003', 'LIT-DEMO-002', 'DEMO2026003', 'Demo Citra Lestari', 'Mahasiswa', 'PRODI_C', 4, 'Penjelasan akses OPAC dan e-journal sangat jelas.'],
        ];
        foreach ($attRows as $at) {
            $attStmt->execute([
                'att' => $at[0], 'keg' => $at[1], 'mid' => $at[2], 'nama' => $at[3],
                'peran' => $at[4], 'prodi' => $at[5], 'kep' => $at[6], 'ub' => $at[7],
            ]);
            if ($attStmt->rowCount() > 0) {
                $counts['lit_att']++;
            }
        }

        return $counts;
    }

    /**
     * Menghapus data contoh (kode `%-DEMO-%` & anggota yang lolos isDemoMember()) tanpa menyentuh data asli
     */
    public static function clear(PDO $db): array
    {
        $deleted = [];
        $deleted['ref'] = (int)$db->exec("DELETE FROM `plg_litdesk_ref_logs` WHERE `id_tiket` LIKE 'REF-DEMO-%'");
        $deleted['riset_req'] = (int)$db->exec("DELETE FROM `plg_litdesk_riset_requests` WHERE `id_permintaan` LIKE 'REQ-DEMO-%'");
        $deleted['riset_sesi'] = (int)$db->exec("DELETE FROM `plg_litdesk_riset_sessions` WHERE `id_sesi` LIKE 'SES-DEMO-%'");
        $deleted['lit_att'] = (int)$db->exec("DELETE FROM `plg_litdesk_lit_attendees` WHERE `id_presensi` LIKE 'ATT-DEMO-%'");
        try {
            $deleted['lit_reg'] = (int)$db->exec("DELETE FROM `plg_litdesk_lit_registrations` WHERE `id_pendaftaran` LIKE 'REG-DEMO-%'");
        } catch (\Throwable $e) {
            $deleted['lit_reg'] = 0;
        }
        $deleted['lit_ev'] = (int)$db->exec("DELETE FROM `plg_litdesk_lit_events` WHERE `id_kegiatan` LIKE 'LIT-DEMO-%'");
        try {
            $deleted['members'] = self::clearDemoMembers($db);
        } catch (\Throwable $e) {
            error_log('[LitDesk][dummy.clear_member] ' . $e->getMessage());
            $deleted['members'] = 0;
        }

        // Hapus berkas PDF contoh & bersihkan referensinya jika masih menunjuk ke file contoh
        self::removeSamplePdf($db, 'research_programs', 'files/litdesk_uploads/contoh_modul_konsultasi_riset.pdf');
        self::removeSamplePdf($db, 'literacy_programs', 'files/litdesk_uploads/contoh_modul_literasi_informasi.pdf');

        return $deleted;
    }

    private static function removeSamplePdf(PDO $db, string $configKey, string $samplePdf): void
    {
        InputHelper::deleteUploadedFile($samplePdf);
        try {
            $progs = InputHelper::getConfig($db, $configKey, null);
            if (!is_array($progs)) {
                return;
            }
            $changed = false;
            foreach ($progs as $k => $p) {
                if (is_array($p) && (($p['pdf_bahan_ajar'] ?? '') === $samplePdf)) {
                    $progs[$k]['pdf_bahan_ajar'] = '';
                    $progs[$k]['pdf_label'] = '';
                    $changed = true;
                }
            }
            if ($changed) {
                InputHelper::setConfig($db, $configKey, $progs);
            }
        } catch (\Throwable $e) {
            error_log('[LitDesk][dummy.clear_pdf] ' . $e->getMessage());
        }
    }
}
