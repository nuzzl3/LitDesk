<?php
/**
 * LitDesk — Literasi & Reference Desk
 * Standar & Konfigurasi Bawaan Generik Multi-Kampus
 *
 * Penulis : Kamal Abdul Halim (https://github.com/nuzzl3)
 * Target  : PHP 8.1+, SLiMS v9.7.2+
 *
 * Copyright (C) 2026 Kamal Abdul Halim
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace LitDesk;

class Standards
{
    public const PLUGIN_NAME = 'LitDesk — Literasi & Reference Desk';
    public const PLUGIN_SHORT = 'LitDesk';
    public const PLUGIN_VERSION = '1.0.0';
    public const PLUGIN_AUTHOR = 'Kamal Abdul Halim';
    public const PLUGIN_REPO_URL = 'https://github.com/nuzzl3';

    /**
     * Pengaturan bawaan generik (otomatis adaptif ke nama perpustakaan SLiMS)
     */
    public static function getDefaultSettings(): array
    {
        return [
            'library_name' => '',
            'library_address' => 'Gedung Perpustakaan Utama Kampus',
            'library_hours' => 'Senin – Jumat, 08.00 – 16.00 WIB (Istirahat 12.00 – 13.00 WIB)',
            'library_contact' => 'perpustakaan@kampus.ac.id',
            'repository_url' => '',
            'portal_title' => 'LitDesk — Literasi & Reference Desk',
            'portal_subtitle' => 'Layanan bantuan referensi otomatis, tiket pustakawan, pendaftaran konsultasi riset, dan kelas literasi informasi.',
            'accent_color' => '#0f766e',
            'unit_label' => 'Jurusan / Prodi',
            'member_id_label' => 'NIM / NIP',
            'riset_min_quota' => 3,
            'riset_max_quota' => 5,
            'enable_referensi' => true,
            'enable_riset' => true,
            'enable_literasi' => true,
            'require_member_referensi' => true,
            'require_member_riset' => true,
            'require_member_literasi' => true,
            'show_member_area_tab' => true,
        ];
    }

    /**
     * Membaca pengaturan LitDesk dari DB + fallback otomatis ke $sysconf['library_name'] SLiMS
     */
    public static function getSettings(\PDO $db): array
    {
        $defaults = self::getDefaultSettings();
        $saved = InputHelper::getConfig($db, 'litdesk_settings', []);
        if (!is_array($saved)) {
            $saved = [];
        }
        $merged = array_merge($defaults, $saved);

        $libName = trim((string)($merged['library_name'] ?? ''));
        if ($libName === '') {
            $sysLib = '';
            if (isset($GLOBALS['sysconf']['library_name']) && is_string($GLOBALS['sysconf']['library_name'])) {
                $sysLib = trim($GLOBALS['sysconf']['library_name']);
            }
            $libName = $sysLib !== '' ? $sysLib : 'Perpustakaan Kampus';
        }
        $merged['library_name_resolved'] = $libName;

        $color = trim((string)($merged['accent_color'] ?? '#0f766e'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#0f766e';
        }
        $merged['accent_color'] = strtolower($color);
        $merged['accent_color_dark'] = InputHelper::darkenHex($merged['accent_color'], 18);
        $merged['accent_color_soft'] = InputHelper::hexToSoftBg($merged['accent_color']);
        $merged['accent_color_border'] = InputHelper::hexToSoftBorder($merged['accent_color']);
        $merged['accent_on_color'] = InputHelper::getContrastTextColor($merged['accent_color']);
        $merged['accent_contrast_white'] = round(InputHelper::contrastRatio($merged['accent_color'], '#ffffff'), 2);
        $merged['accent_contrast_ratio'] = round(InputHelper::contrastRatio($merged['accent_color'], $merged['accent_on_color']), 2);

        $minQ = max(1, min(50, (int)($merged['riset_min_quota'] ?? 3)));
        $maxQ = max($minQ, min(100, (int)($merged['riset_max_quota'] ?? 5)));
        $merged['riset_min_quota'] = $minQ;
        $merged['riset_max_quota'] = $maxQ;

        $merged['unit_label'] = trim((string)($merged['unit_label'] ?? '')) !== '' ? trim((string)$merged['unit_label']) : 'Jurusan / Prodi';
        $merged['member_id_label'] = trim((string)($merged['member_id_label'] ?? '')) !== '' ? trim((string)$merged['member_id_label']) : 'NIM / NIP';
        $merged['enable_referensi'] = !empty($merged['enable_referensi']);
        $merged['enable_riset'] = !empty($merged['enable_riset']);
        $merged['enable_literasi'] = !empty($merged['enable_literasi']);
        $merged['require_member_referensi'] = !empty($merged['require_member_referensi']);
        $merged['require_member_riset'] = !empty($merged['require_member_riset']);
        $merged['require_member_literasi'] = !empty($merged['require_member_literasi']);
        $merged['show_member_area_tab'] = !empty($merged['show_member_area_tab']);

        return $merged;
    }

    /**
     * Mengganti placeholder dinamis pada teks Chatbot / Email sesuai profil perpustakaan
     */
    public static function applyPlaceholders(string $text, array $settings): string
    {
        $repoUrl = trim((string)($settings['repository_url'] ?? ''));
        $map = [
            '{{NAMA_PERPUSTAKAAN}}' => (string)($settings['library_name_resolved'] ?? 'Perpustakaan Kampus'),
            '{{ALAMAT}}' => (string)($settings['library_address'] ?? 'Gedung Perpustakaan Utama Kampus'),
            '{{JAM_LAYANAN}}' => (string)($settings['library_hours'] ?? 'Senin – Jumat, 08.00 – 16.00 WIB'),
            '{{KONTAK}}' => (string)($settings['library_contact'] ?? ''),
            '{{URL_REPOSITORY}}' => $repoUrl !== '' ? $repoUrl : 'portal Repositori Institusi kampus',
            '{{LABEL_ID}}' => (string)($settings['member_id_label'] ?? 'NIM / NIP'),
            '{{LABEL_UNIT}}' => (string)($settings['unit_label'] ?? 'Jurusan / Prodi'),
            '{{KUOTA_RISET}}' => (string)($settings['riset_min_quota'] ?? 3) . '–' . (string)($settings['riset_max_quota'] ?? 5),
        ];
        return strtr($text, $map);
    }

    /**
     * Daftar preset warna tema untuk kampus/politeknik
     */
    public static function getThemePresets(): array
    {
        return [
            '#0f766e' => 'Teal Akademik (Default)',
            '#1d4ed8' => 'Biru Universitas',
            '#15803d' => 'Hijau Kesehatan / Politeknik',
            '#7c2d12' => 'Maroon Klasik',
            '#1e3a8a' => 'Navy Institusi',
            '#6d28d9' => 'Ungu Modern',
        ];
    }

    /**
     * Daftar unit akademik bawaan generik (dapat ditambah manual atau diimpor 1-klik dari tabel member SLiMS)
     */
    public static function getDefaultDepartments(): array
    {
        return [
            'PRODI_A' => [
                'kode' => 'PRODI_A',
                'nama' => 'Fakultas / Jurusan Ilmu Kesehatan',
                'prodi' => 'Program Diploma & Sarjana Terapan',
                'keywords' => ['kesehatan', 'keperawatan', 'gizi', 'farmasi', 'kebidanan'],
            ],
            'PRODI_B' => [
                'kode' => 'PRODI_B',
                'nama' => 'Fakultas / Jurusan Teknik & Sains',
                'prodi' => 'Program Rekayasa & Teknologi',
                'keywords' => ['teknik', 'informatika', 'komputer', 'sains', 'elektro', 'mesin'],
            ],
            'PRODI_C' => [
                'kode' => 'PRODI_C',
                'nama' => 'Fakultas / Jurusan Ekonomi & Sosial',
                'prodi' => 'Program Manajemen, Akuntansi & Sosial',
                'keywords' => ['ekonomi', 'manajemen', 'akuntansi', 'sosial', 'hukum', 'pendidikan'],
            ],
            'LINTAS_UNIT' => [
                'kode' => 'LINTAS_UNIT',
                'nama' => 'Lintas Unit / Direktorat / Tendik',
                'prodi' => 'Unit Penunjang, Dosen & Tenaga Kependidikan',
                'keywords' => ['direktorat', 'tendik', 'pegawai', 'unit', 'perpustakaan', 'administrasi', 'dosen'],
            ],
            'EKSTERNAL' => [
                'kode' => 'EKSTERNAL',
                'nama' => 'Pemustaka Eksternal / Umum',
                'prodi' => 'Luar Kampus / Masyarakat / Mitra',
                'keywords' => ['eksternal', 'umum', 'tamu', 'mitra', 'luar'],
            ],
        ];
    }

    /**
     * Kategori Bawaan Layanan Reference Desk
     */
    public static function getReferenceServices(): array
    {
        return [
            'REF-01' => [
                'kode' => 'REF-01',
                'nama' => 'Informasi Cepat & Ketersediaan / Lokasi Koleksi',
                'singkat' => 'Reference Desk',
                'durasi_menit' => 5,
                'rentang_durasi' => '3-7 menit',
                'deskripsi' => 'Bantuan cepat informasi faktual, cek ketersediaan koleksi, dan lokasi rak OPAC/Repository.',
                'aktif' => true,
            ],
            'REF-02' => [
                'kode' => 'REF-02',
                'nama' => 'Bimbingan Cara Pencarian Katalog & Repository',
                'singkat' => 'Bimbingan Pemustaka',
                'durasi_menit' => 30,
                'rentang_durasi' => '30 menit',
                'deskripsi' => 'Panduan strategi penelusuran dasar pada katalog OPAC, Repository, dan operator Boolean dasar.',
                'aktif' => true,
            ],
            'REF-03' => [
                'kode' => 'REF-03',
                'nama' => 'Konsultasi Kata Kunci & Database Jurnal Ilmiah',
                'singkat' => 'Konsultasi Lanjutan',
                'durasi_menit' => 35,
                'rentang_durasi' => '35 menit',
                'deskripsi' => 'Bimbingan pemetaan kata kunci, sinonim, dan strategi pencarian pangkalan data jurnal ilmiah.',
                'aktif' => true,
            ],
        ];
    }

    /**
     * Membaca kategori Reference Desk yang telah dikustomisasi pustakawan
     */
    public static function getConfiguredReferenceServices(\PDO $db): array
    {
        $defaults = self::getReferenceServices();
        $custom = InputHelper::getConfig($db, 'reference_services', null);
        $source = (is_array($custom) && !empty($custom)) ? $custom : $defaults;

        $normalized = [];
        foreach ($source as $code => $item) {
            if (!is_array($item)) {
                continue;
            }
            $k = (string)($item['kode'] ?? $code);
            $def = $defaults[$k] ?? [];
            $dur = (int)($item['durasi_menit'] ?? ($def['durasi_menit'] ?? 10));
            $aktif = true;
            if (array_key_exists('aktif', $item)) {
                $aktif = (bool)$item['aktif'];
            }
            $normalized[$k] = [
                'kode' => $k,
                'nama' => (string)($item['nama'] ?? ($def['nama'] ?? $k)),
                'singkat' => (string)($item['singkat'] ?? ($def['singkat'] ?? $k)),
                'durasi_menit' => $dur,
                'rentang_durasi' => (string)($item['rentang_durasi'] ?? ($def['rentang_durasi'] ?? ($dur . ' menit'))),
                'deskripsi' => (string)($item['deskripsi'] ?? ($def['deskripsi'] ?? '')),
                'aktif' => $aktif,
            ];
        }

        return $normalized;
    }

    /**
     * Program Bawaan Layanan Konsultasi Riset (dengan kuota min/max yang bisa dikustomisasi per program)
     */
    public static function getResearchServices(): array
    {
        return [
            'KR-01' => [
                'kode' => 'KR-01',
                'nama' => 'Konsultasi Perencanaan Riset / Proposal',
                'singkat' => 'Perencanaan Riset',
                'durasi_menit' => 90,
                'min_peserta' => 3,
                'max_peserta' => 5,
                'default_active' => true,
                'deskripsi' => 'Pendampingan pemetaan topik, analisis celah penelitian (research gap), dan kerangka proposal tugas akhir/skripsi.',
                'batasan' => 'Tidak mengoreksi tata bahasa atau mengambil alih metodologi ranah dosen pembimbing.',
            ],
            'KR-02' => [
                'kode' => 'KR-02',
                'nama' => 'Bantuan Penelusuran Literatur Tujuan Riset',
                'singkat' => 'Penelusuran Literatur',
                'durasi_menit' => 90,
                'min_peserta' => 3,
                'max_peserta' => 5,
                'default_active' => true,
                'deskripsi' => 'Strategi Boolean AND/OR/NOT, kata kunci ilmiah, praktik penelusuran database jurnal, serta akses full-text legal.',
                'batasan' => 'Membimbing cara mencari literatur secara mandiri, bukan mencarikan daftar referensi penuh.',
            ],
            'KR-03' => [
                'kode' => 'KR-03',
                'nama' => 'Layanan Reviu Literatur',
                'singkat' => 'Reviu Literatur',
                'durasi_menit' => 90,
                'min_peserta' => 3,
                'max_peserta' => 5,
                'default_active' => true,
                'deskripsi' => 'Penentuan kriteria inklusi/eksklusi, penilaian kredibilitas jurnal, dan matriks sintesis tinjauan pustaka.',
                'batasan' => 'Tidak menuliskan bab tinjauan pustaka atas nama peneliti.',
            ],
            'KR-04' => [
                'kode' => 'KR-04',
                'nama' => 'Layanan Bibliometrika & Pemetaan Tren Riset',
                'singkat' => 'Bibliometrika',
                'durasi_menit' => 90,
                'min_peserta' => 3,
                'max_peserta' => 10,
                'default_active' => true,
                'deskripsi' => 'Pengenalan metrik ilmiah (H-Index, SJR, SINTA), ekstraksi data Publish or Perish, dan visualisasi VOSviewer.',
                'batasan' => 'Berfokus pada metode pemetaan literatur dan interpretasi metrik bibliometrik.',
            ],
            'KR-05' => [
                'kode' => 'KR-05',
                'nama' => 'Layanan Cek Plagiarisme / Similaritas',
                'singkat' => 'Cek Plagiarisme',
                'durasi_menit' => 45,
                'min_peserta' => 1,
                'max_peserta' => 3,
                'default_active' => true,
                'deskripsi' => 'Pemahaman batas similaritas kampus, teknis unggah & filter pengecek kesamaan, evaluasi laporan, dan tips sitasi.',
                'batasan' => 'Tidak menyunting/memparafrasakan naskah atas nama penulis.',
            ],
            'KR-06' => [
                'kode' => 'KR-06',
                'nama' => 'Manajemen Sitasi (Mendeley / Zotero)',
                'singkat' => 'Manajemen Sitasi',
                'durasi_menit' => 90,
                'min_peserta' => 3,
                'max_peserta' => 10,
                'default_active' => false,
                'deskripsi' => 'Instalasi, impor metadata referensi, pengaturan gaya sitasi (APA, Vancouver, IEEE), dan integrasi MS Word.',
                'batasan' => 'Fokus pada pendampingan teknis perangkat manajemen sitasi.',
            ],
            'KR-07' => [
                'kode' => 'KR-07',
                'nama' => 'Bantuan Publikasi Hasil Riset',
                'singkat' => 'Publikasi Riset',
                'durasi_menit' => 90,
                'min_peserta' => 1,
                'max_peserta' => 5,
                'default_active' => false,
                'deskripsi' => 'Seleksi jurnal target SINTA/Scopus, cek jurnal predatori, dan panduan submission OJS.',
                'batasan' => 'Tidak menjamin penerimaan (acceptance) artikel oleh redaksi jurnal tujuan.',
            ],
        ];
    }

    /**
     * Mengambil daftar program Konsultasi Riset yang sudah dikustomisasi pustakawan (termasuk min/max peserta)
     */
    public static function getConfiguredResearchServices(\PDO $db): array
    {
        $defaults = self::getResearchServices();
        $settings = self::getSettings($db);
        $globalMin = (int)$settings['riset_min_quota'];
        $globalMax = (int)$settings['riset_max_quota'];

        $custom = InputHelper::getConfig($db, 'research_programs', null);
        $source = (is_array($custom) && !empty($custom)) ? $custom : $defaults;

        $normalized = [];
        foreach ($source as $code => $item) {
            if (!is_array($item)) {
                continue;
            }
            $k = (string)($item['kode'] ?? $code);
            $def = $defaults[$k] ?? [];
            $defaultActive = true;
            if (array_key_exists('default_active', $def)) {
                $defaultActive = (bool)$def['default_active'];
            }
            $aktif = $defaultActive;
            if (array_key_exists('aktif', $item)) {
                $aktif = (bool)$item['aktif'];
            }

            $minP = isset($item['min_peserta']) ? (int)$item['min_peserta'] : (int)($def['min_peserta'] ?? $globalMin);
            $maxP = isset($item['max_peserta']) ? (int)$item['max_peserta'] : (int)($def['max_peserta'] ?? $globalMax);
            $minP = max(1, min(50, $minP));
            $maxP = max($minP, min(100, $maxP));

            $normalized[$k] = [
                'kode' => $k,
                'nama' => (string)($item['nama'] ?? ($def['nama'] ?? $k)),
                'singkat' => (string)($item['singkat'] ?? ($def['singkat'] ?? $k)),
                'deskripsi' => (string)($item['deskripsi'] ?? ($def['deskripsi'] ?? '')),
                'batasan' => (string)($item['batasan'] ?? ($def['batasan'] ?? '')),
                'durasi_menit' => (int)($item['durasi_menit'] ?? ($def['durasi_menit'] ?? 90)),
                'min_peserta' => $minP,
                'max_peserta' => $maxP,
                'target_jurusan' => (string)($item['target_jurusan'] ?? 'SEMUA'),
                'pdf_bahan_ajar' => (string)($item['pdf_bahan_ajar'] ?? ''),
                'pdf_label' => (string)($item['pdf_label'] ?? ''),
                'aktif' => $aktif,
            ];
        }

        return $normalized;
    }

    /**
     * Kategori Bawaan Program Literasi Informasi
     */
    public static function getLiteracyPrograms(): array
    {
        return [
            'LIT-PROG-A' => [
                'kode' => 'LIT-PROG-A',
                'nama' => 'Program A: Pengajaran Akses Sumber-Sumber Informasi Akademik',
                'singkat' => 'Program A (Akses Sumber Informasi)',
                'deskripsi' => 'Pelatihan pemanfaatan OPAC, Repositori Institusi, e-journal, e-book, dan pangkalan data ilmiah.',
                'target_jurusan' => 'SEMUA',
                'aktif' => true,
            ],
            'LIT-PROG-B' => [
                'kode' => 'LIT-PROG-B',
                'nama' => 'Program B: Pengajaran Penggunaan Perangkat Akademik',
                'singkat' => 'Program B (Perangkat Akademik)',
                'deskripsi' => 'Pelatihan Plagiarism Checker, Manajemen Sitasi (Mendeley/Zotero), Pengolah Data, dan Pemetaan Tren Riset.',
                'target_jurusan' => 'SEMUA',
                'aktif' => true,
            ],
            'LIT-PROG-C' => [
                'kode' => 'LIT-PROG-C',
                'nama' => 'Program C: Pendayagunaan Informasi untuk Karya & Inovasi Akademik',
                'singkat' => 'Program C (Karya & Inovasi Akademik)',
                'deskripsi' => 'Pelatihan penulisan karya ilmiah/KTI/skripsi, artikel publikasi, kode etik akademik, dan kaidah penelitian.',
                'target_jurusan' => 'SEMUA',
                'aktif' => true,
            ],
        ];
    }

    /**
     * Mengambil daftar kategori program Literasi Informasi yang sudah dikustomisasi pustakawan
     */
    public static function getConfiguredLiteracyPrograms(\PDO $db): array
    {
        $defaults = self::getLiteracyPrograms();
        $custom = InputHelper::getConfig($db, 'literacy_programs', null);
        $source = (is_array($custom) && !empty($custom)) ? $custom : $defaults;

        $normalized = [];
        foreach ($source as $code => $item) {
            if (!is_array($item)) {
                continue;
            }
            $k = (string)($item['kode'] ?? $code);
            $def = $defaults[$k] ?? [];
            $aktif = true;
            if (array_key_exists('aktif', $item)) {
                $aktif = (bool)$item['aktif'];
            }
            $normalized[$k] = [
                'kode' => $k,
                'nama' => (string)($item['nama'] ?? ($def['nama'] ?? $k)),
                'singkat' => (string)($item['singkat'] ?? ($def['singkat'] ?? $k)),
                'deskripsi' => (string)($item['deskripsi'] ?? ($def['deskripsi'] ?? '')),
                'target_jurusan' => (string)($item['target_jurusan'] ?? 'SEMUA'),
                'pdf_bahan_ajar' => (string)($item['pdf_bahan_ajar'] ?? ''),
                'pdf_label' => (string)($item['pdf_label'] ?? ''),
                'aktif' => $aktif,
            ];
        }

        return $normalized;
    }

    /**
     * Daftar peran valid anggota
     */
    public static function getValidRoles(): array
    {
        return ['Mahasiswa', 'Dosen', 'Tendik', 'Umum'];
    }

    /**
     * Pemetaan tunggal status → label tampilan & tone pill (03_STANDAR_UI_UX.md §3 / S2-06).
     *
     * @return array{label: string, tone: string}
     */
    public static function statusMeta(string $status): array
    {
        $map = [
            'BARU' => ['label' => 'Baru', 'tone' => 'info'],
            'DIPROSES' => ['label' => 'Diproses', 'tone' => 'warn'],
            'DIJAWAB' => ['label' => 'Dijawab', 'tone' => 'success'],
            'SELESAI' => ['label' => 'Selesai', 'tone' => 'neutral'],
            'ESKALASI_RISET' => ['label' => 'Dirujuk ke Konsultasi Riset', 'tone' => 'accent'],
            'MENUNGGU_KUOTA' => ['label' => 'Menunggu Kuota', 'tone' => 'warn'],
            'TERJADWAL' => ['label' => 'Terjadwal', 'tone' => 'info'],
            'TERDAFTAR' => ['label' => 'Terdaftar', 'tone' => 'info'],
            'HADIR' => ['label' => 'Hadir', 'tone' => 'success'],
            'TIDAK_HADIR' => ['label' => 'Tidak Hadir', 'tone' => 'danger'],
            'BATAL' => ['label' => 'Batal', 'tone' => 'neutral'],
            'DIRENCANAKAN' => ['label' => 'Direncanakan', 'tone' => 'neutral'],
            'TERPUBLIKASI' => ['label' => 'Terpublikasi', 'tone' => 'info'],
            'TERLAKSANA' => ['label' => 'Terlaksana', 'tone' => 'success'],
        ];
        $key = strtoupper(trim($status));
        return $map[$key] ?? ['label' => $status !== '' ? $status : '-', 'tone' => 'neutral'];
    }

    /**
     * Alur Asisten Chat Bawaan Reference Desk (menggunakan placeholder dinamis lintas kampus).
     *
     * @return array<string, mixed>
     */
    public static function getDefaultChatbotFlow(): array
    {
        return require __DIR__ . '/defaults/chatbot_flow.php';
    }

    /**
     * Memproses seluruh teks dalam chatbot flow agar placeholder institusi terisi otomatis
     */
    public static function resolveChatbotFlow(array $flow, array $settings): array
    {
        $flow['bot_name'] = self::applyPlaceholders((string)($flow['bot_name'] ?? 'Asisten Virtual LitDesk'), $settings);
        $flow['bot_subtitle'] = self::applyPlaceholders((string)($flow['bot_subtitle'] ?? ''), $settings);
        if (!empty($flow['nodes']) && is_array($flow['nodes'])) {
            foreach ($flow['nodes'] as $nid => $node) {
                if (!is_array($node)) {
                    continue;
                }
                $flow['nodes'][$nid]['message'] = self::applyPlaceholders((string)($node['message'] ?? ''), $settings);
                $flow['nodes'][$nid]['link_label'] = self::applyPlaceholders((string)($node['link_label'] ?? ''), $settings);
                $flow['nodes'][$nid]['link_url'] = self::applyPlaceholders((string)($node['link_url'] ?? ''), $settings);
            }
        }
        return $flow;
    }
}
