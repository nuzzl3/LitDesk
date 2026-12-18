# Changelog — LitDesk

Format: [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/), versi: [SemVer](https://semver.org/lang/id/).

## [Belum Dirilis]

## [1.0.0] — 2026-12-18 — Rilis publik pertama

LitDesk menyatukan tiga layanan perpustakaan perguruan tinggi dalam satu plugin untuk **SLiMS v9.7.2 "Bulian"** (PHP 8.1+, MariaDB 10.11+ atau MySQL 8.0+).

### Reference Desk
- Asisten Chat di OPAC untuk pertanyaan umum; alur percakapan dan kategorinya dapat diubah pustakawan.
- Tiket pertanyaan dari anggota yang login ke Area Anggota. Mode tamu dapat diaktifkan bila diperlukan.
- Kode akses 6 karakter untuk mengecek status dan membalas tiket tanpa login.
- Pencatatan layanan tatap muka, rujukan ke Konsultasi Riset, dan pemberitahuan email.

### Konsultasi Riset
- Pendaftaran dengan kuota minimum–maksimum per program, dan pembagian gelombang otomatis.
- Penjadwalan sesi dengan email jadwal ke peserta, logbook, unggahan bukti, dan bahan ajar PDF.

### Literasi Informasi
- Kalender kegiatan dengan pendaftaran, kuota, batas waktu, dan pembatalan mandiri oleh anggota.
- Presensi digital dan evaluasi. Wajib daftar dapat diatur per kegiatan.
- Pengingat H-1 lewat email, dikirim dengan tombol di halaman admin atau cron.

### Laporan & Pengaturan
- *Rekap Laporan* bulanan dan tahunan lintas layanan, sebaran per unit akademik dan peran, tampilan cetak, serta 6 ekspor CSV.
- Pengaturan identitas perpustakaan, warna tema, kuota, Jurusan/Prodi (dapat diimpor dari Tipe Keanggotaan SLiMS), dan data contoh.
- Menu terbagi di modul Sirkulasi (3 layanan), Pelaporan (*Rekap Laporan*, hanya baca), dan Sistem (*Pengaturan LitDesk*, khusus administrator).

### Keamanan & Privasi
- Perlindungan CSRF, pembatasan percobaan akses tiket, pemeriksaan berkas unggahan, dan ekspor CSV yang aman dibuka di aplikasi spreadsheet.
- Tanpa CDN dan tanpa pengiriman data ke pengembang atau pihak ketiga. Lihat [SECURITY.md](SECURITY.md) dan [PRIVASI.md](PRIVASI.md).

### Yang Perlu Diketahui
- Saat plugin dinonaktifkan, SLiMS bertanya apakah migrasi ikut dijalankan. Menjawab **OK menghapus semua tabel dan data LitDesk**. Pilih **Cancel** untuk mempertahankan data.
- Menu untuk staf non-admin perlu dicentang di *Sistem → Grup Pengguna*, dan hanya didukung pada template admin `default`.
- Belum ada penghapusan data otomatis berdasarkan masa simpan.
