# LitDesk — Literasi & Reference Desk untuk SLiMS

**LitDesk** (*Literasi & Reference Desk*) adalah plugin layanan akademik generik multi-kampus untuk **SLiMS v9.7.2 "Bulian"** yang menyatukan tiga layanan perpustakaan perguruan tinggi dalam satu plugin: **Reference Desk**, **Konsultasi Riset**, dan **Literasi Informasi** (+ modul **Pengaturan LitDesk**).

[![Tonton video perkenalan LitDesk (2 menit)](.github/media/video-thumbnail.png)](https://youtu.be/iGq1JBqI0lU)

*Klik gambar untuk menonton video perkenalan di YouTube.*

- **Versi:** `1.0.0` (Stabil)
- **Target:** SLiMS `v9.7.2` "Bulian" · PHP `8.1+` · MariaDB `10.11+` (`STRICT_TRANS_TABLES`) / MySQL `8.0+` · Bootstrap 4 + jQuery `2.1.4` bawaan SLiMS
- **Antarmuka & Arsitektur:** tampilan Admin selaras penuh dengan shell & tipografi bawaan SLiMS v9.7.2 (`.menuBox`, `.s-table`, `.nav-tabs`, font `'Quicksand'` `10pt`/`18pt` tanpa override), portal OPAC mewarisi font template aktif SLiMS, struktur modular (`bootstrap.php`, `lib/`, `views/`, `assets/css/`, `assets/js/`), paginasi 25/halaman (admin) & 10/halaman (OPAC), kontras warna tema otomatis WCAG 2.1, navigasi keyboard ARIA
- **Keamanan & CSP:** 0 CDN eksternal, 0 atribut event inline (`onclick`/`onchange`/`onsubmit`), seluruh JSON dalam `<script>` memakai flag `JSON_HEX_*`, prepared statement PDO, CSRF terpisah (`litdesk_csrf_token`), rate-limit per sesi+IP dan per kode tiket dengan pembersihan otomatis berkas kedaluwarsa
- **Penulis:** Kamal Abdul Halim ([https://github.com/nuzzl3](https://github.com/nuzzl3))
- **Lisensi:** GNU General Public License v3.0 or later (`GPL-3.0-or-later`) — lihat [LICENSE](LICENSE)

---

## Fitur Utama

Klik gambar untuk melihat ukuran penuh. Semua nama dan angka pada gambar adalah data contoh.

<table>
<tr>
<td width="50%" valign="top">
<strong>Reference Desk — OPAC</strong><br>
Pemustaka bertanya lewat Asisten Chat otomatis atau mengirim tiket ke pustakawan. Balasannya dapat dipantau di tab <em>Cek Status Tiket</em>.<br><br>
<a href=".github/media/01-reference-desk-opac.png"><img src=".github/media/01-reference-desk-opac.png" alt="Formulir Buat Tiket ke Pustakawan di portal OPAC, dengan tab Asisten Chat dan Cek Status Tiket" width="100%"></a>
</td>
<td width="50%" valign="top">
<strong>Reference Desk — Admin</strong><br>
Pustakawan membalas tiket, mencatat layanan tatap muka, dan merujuk pertanyaan ke Konsultasi Riset dari satu kotak masuk.<br><br>
<a href=".github/media/02-reference-desk-admin.png"><img src=".github/media/02-reference-desk-admin.png" alt="Halaman admin Reference Desk berisi ringkasan jumlah tiket dan tabel Kotak Masuk &amp; Buku Log" width="100%"></a>
</td>
</tr>
<tr>
<td width="50%" valign="top">
<strong>Konsultasi Riset</strong><br>
Pendaftar dikelompokkan per topik sesuai kuota, lalu dijadwalkan per gelombang. Logbook sesi dan bahan ajar PDF dikelola di halaman yang sama.<br><br>
<a href=".github/media/03-konsultasi-riset.png"><img src=".github/media/03-konsultasi-riset.png" alt="Halaman admin Konsultasi Riset berisi antrean pendaftar per topik dan tombol Jadwalkan Gelombang Sesi" width="100%"></a>
</td>
<td width="50%" valign="top">
<strong>Literasi Informasi</strong><br>
Anggota mendaftar kelas, mengisi presensi digital, dan mengunduh bahan ajar dari OPAC. Pustakawan dapat mengirim email pengingat H-1.<br><br>
<a href=".github/media/04-literasi-informasi.png"><img src=".github/media/04-literasi-informasi.png" alt="Agenda kelas Literasi Informasi di OPAC dengan kuota, tombol Daftar Kegiatan, dan tombol Isi Presensi" width="100%"></a>
</td>
</tr>
<tr>
<td width="50%" valign="top">
<strong>Area Anggota</strong><br>
Anggota melihat riwayat tiket, jadwal konsultasi, dan kelas literasinya dalam satu halaman, lengkap dengan statusnya.<br><br>
<a href=".github/media/05-area-anggota.png"><img src=".github/media/05-area-anggota.png" alt="Riwayat Layanan Perpustakaan Saya di Area Anggota berisi tiket, konsultasi riset, dan kelas literasi" width="100%"></a>
</td>
<td width="50%" valign="top">
<strong>Rekap Laporan</strong><br>
Ringkasan bulanan dan tahunan ketiga layanan, siap dicetak atau diekspor ke CSV.<br><br>
<a href=".github/media/06-rekap-laporan.png"><img src=".github/media/06-rekap-laporan.png" alt="Halaman Rekap Laporan LitDesk berisi ringkasan tiga layanan, tabel bulanan, dan tombol ekspor CSV" width="100%"></a>
</td>
</tr>
<tr>
<td width="50%" valign="top">
<strong>Pengaturan</strong><br>
Administrator mengatur profil perpustakaan, warna tema, kuota kelas, daftar Jurusan/Prodi, dan data contoh.<br><br>
<a href=".github/media/07-pengaturan.png"><img src=".github/media/07-pengaturan.png" alt="Halaman Pengaturan LitDesk berisi profil perpustakaan, jam layanan, dan pilihan warna tema" width="100%"></a>
</td>
<td width="50%"></td>
</tr>
</table>

---

## Rincian Fitur

1. **Reference Desk (Asisten Chat FAQ Bot + Tiket Anggota + Kode Akses 6 Karakter + Email)**
   - **Asisten Chat Interaktif (Umum):** menjawab pertanyaan berulang secara otomatis; alur percakapan & kategori dapat dikustomisasi pustakawan.
   - **Buat Tiket Terautentikasi:** secara bawaan mewajibkan login **Area Anggota SLiMS** (`require_member_referensi = true`) agar identitas terjamin sah. Bila mode tamu diaktifkan admin, pengunjung non-login dicatat terisolasi sebagai `UMUM-*` tanpa menautkan ke akun anggota asli.
   - **Cek Status & Balasan Tiket Aman:** setiap tiket menerbitkan **kode akses acak 6 karakter** (disimpan sebagai hash bcrypt di kolom `access_code_hash`). Anggota yang login membuka tiketnya secara otomatis; akses non-login memerlukan kode tiket + kode akses 6 karakter (atau email lengkap) dengan perlindungan anti-enumerasi (`HTTP 403`) dan rate-limit per kode tiket (`HTTP 429`). Notasi ilmiah (`p < 0,05`, `n > 30`) tetap terjaga utuh dan di-escape aman saat ditampilkan.
   - **Quick-Log Tatap Muka, Rujukan 1-Klik, Paginasi & Ekspor CSV:** pencatatan layanan tatap muka, rujukan 1-klik ke Konsultasi Riset, pencarian koleksi katalog SLiMS, template email dinamis sesuai tema, dan ekspor CSV aman dari formula injection.

2. **Konsultasi Riset (Kuota Kelas Custom + Logbook + Email Jadwal + Ekspor CSV + Bahan Ajar PDF)**
   - **Kuota Peserta Custom (Min–Max):** kebijakan kuota global maupun per program, pecah gelombang otomatis, daftar sesi terpaginasi, logbook sesi, unggahan berkas bukti tervalidasi (ekstensi + MIME + magic bytes), dan bahan ajar PDF.
   - **Notifikasi Email Jadwal & Ekspor CSV:** pengiriman email jadwal sesi otomatis (dengan kontrol centang di modal & tombol *Kirim Ulang Email* untuk sesi `TERJADWAL`, alamat email diambil live dari `member.member_email`) serta Ekspor CSV daftar antrean/pendaftar maupun jadwal/logbook sesi.

3. **Literasi Informasi (Pendaftaran Wajib + Kuota + Presensi Digital + Pengingat H-1 + Ekspor CSV)**
   - **Pendaftaran Wajib:** anggota mendaftar kegiatan terlebih dahulu (kuota, batas waktu, batal mandiri) sebelum mengisi presensi pada jendela waktu hari-H; wajib daftar dapat dimatikan per kegiatan (`wajib_daftar`).
   - **Manajemen Peserta, Pengingat H-1 & Ekspor CSV:** modal pendaftar & presensi AJAX (filter, walk-in, tandai hadir, hapus aman), pengingat H-1 idempoten via skrip cron CLI (`cron/send_literasi_h1.php`) maupun tombol manual Admin, serta Ekspor CSV kalender & peserta.

4. **Rekap Laporan Terpadu, Pengaturan LitDesk & Pemisahan 3 Modul Admin**
   - **Modul Sirkulasi (`circulation` — 3 menu operasional):** *Reference Desk*, *Konsultasi Riset*, dan *Literasi Informasi* (fokus penuh pada layanan harian pustakawan).
   - **Modul Pelaporan (`reporting` — 1 menu, Baca & Ekspor Saja):** *Rekap Laporan* lintas 3 layanan (ringkasan KPI, rekap Jan–Des + Total Tahunan, sebaran Unit Akademik & Peran Pemustaka, mode cetak `@media print`, serta **pusat 6 Ekspor CSV**: Rekap Bulanan, Rekap Unit, Detail Reference Desk, Pendaftar Riset, Sesi Riset, dan Kalender Literasi). Seluruh aksi tulis ditolak `HTTP 403`.
   - **Modul Sistem (`system` — 1 menu, khusus Administrator):** *Pengaturan LitDesk* hanya dapat diakses pada `?mod=system` oleh pemilik hak `system: r+w` / `uid = 1` (identitas dinamis, warna tema kustom dengan pratinjau kontras otomatis WCAG 2.1, impor Jurusan/Prodi dari Tipe Keanggotaan SLiMS, serta generator/pembersih data contoh; anggota contoh yang boleh dihapus hanya ber-ID `DEMO` + 7 digit, bernama `Demo …`, dan beremail `@contoh.invalid`).

---

## Struktur Direktori Plugin

```text
plugins/litdesk/
├── litdesk.plugin.php     # Pendaftaran menu Admin, rute OPAC & hook Area Anggota
├── bootstrap.php          # Hub pemuatan terpusat helper, repository & actions
├── admin/                 # Controller tipis halaman Admin (5 modul + _bootstrap.inc.php)
├── assets/
│   ├── css/               # litdesk-admin.css & litdesk-opac.css (design token terpadu + @media print)
│   └── js/                # litdesk-admin.js, litdesk-admin-modals.js, litdesk-opac.js, litdesk-opac-literasi.js
├── cron/                  # Skrip CLI cron harian pengingat H-1 Literasi (tolak HTTP 403)
├── lib/                   # Helper, Repository SQL, Actions, ReminderService, MailHelper, QuotaEngine, DummySeeder
├── migration/             # Migrasi database (1_CreateLitDeskTables .. 4_AddLiterasiRegistration)
├── pages/opac/            # Router portal publik OPAC & endpoint JSON (?p=litdesk_api)
└── views/                 # Template HTML terpisah (admin/, opac/, partials/, email/)
```

---

## Cara Instalasi

### Instalasi Baru
1. Unduh arsip rilis **`litdesk-v1.0.0.zip`** (atau salin folder `litdesk/`).
2. Ekstrak ke direktori `plugins/` pada instalasi SLiMS v9.7.2 sehingga terbentuk `plugins/litdesk/litdesk.plugin.php`.
3. Pastikan direktori `files/` pada root SLiMS dapat ditulisi web server (`www-data`) untuk menyimpan unggahan PDF/bukti di `files/litdesk_uploads/`.
4. Masuk ke Admin SLiMS → **Sistem → Plugin**, lalu klik **Aktifkan** pada **LitDesk — Literasi & Reference Desk**. SLiMS akan menjalankan migrasi `1_CreateLitDeskTables` hingga `4_AddLiterasiRegistration`.
5. Lakukan verifikasi keamanan direktori unggahan dan akses aset statis sesuai panduan di [SECURITY.md](SECURITY.md).
6. Logout lalu login kembali untuk memunculkan menu LitDesk di 3 modul sesuai perannya: **Sirkulasi** (3 menu layanan), **Pelaporan** (1 menu *Rekap Laporan*), dan **Sistem** (1 menu *Pengaturan LitDesk*). Untuk staf selain administrator utama, centang dulu submenunya — lihat [Menu untuk Staf Non-Admin](#menu-untuk-staf-non-admin).

### Sebelum Memperbarui atau Menonaktifkan
- **Backup dulu** tabel `plg_litdesk_*` (`mysqldump`) serta folder `plugins/litdesk/` dan `files/litdesk_uploads/`.
- Saat plugin dinonaktifkan, SLiMS menampilkan pertanyaan *"Run Migration too?"*. Menjawab **OK menghapus semua tabel dan data LitDesk**. Pilih **Cancel** agar data tetap ada.

---

## Menu untuk Staf Non-Admin

Administrator utama SLiMS (`uid = 1`) selalu melihat semua menu LitDesk. Staf lain melihat sebuah menu hanya jika **kedua** syarat ini terpenuhi di *Sistem → Grup Pengguna*:

| Modul | Hak modul grup | Submenu yang dicentang |
| :--- | :--- | :--- |
| **Sirkulasi** | Baca (tambah Tulis agar dapat mengelola layanan) | *Reference Desk*, *Konsultasi Riset*, *Literasi Informasi* |
| **Pelaporan** | Baca | *Rekap Laporan* |
| **Sistem** | Baca **dan** Tulis | *Pengaturan LitDesk* |

- **Staf harus logout lalu login kembali** setelah centang atau hak grup diubah, karena SLiMS membaca hak saat login.
- **Centang hanya mengatur tampilan menu, bukan pengaman.** Staf yang punya hak Baca modul tetap dapat membuka halaman LitDesk modul itu lewat URL langsung. Untuk menutup akses, cabut hak modulnya.
- Centang SLiMS terikat pada lokasi folder plugin. Jika folder SLiMS dipindah atau server diganti, centang ulang submenunya.
- Berlaku untuk template admin `default`. Template `akasia` dan `akasia-dz` memakai cara pemeriksaan menu sendiri dan tidak didukung.
- Plugin **lain** yang dicentang tetap tidak tampil bagi staf non-admin. Itu keterbatasan SLiMS v9.7.2 dan tidak diubah oleh LitDesk.

---

## Pengingat H-1 Kegiatan Literasi (Cron Opsional)
Selain tombol manual **Kirim Pengingat H-1** di halaman Admin *Literasi Informasi* (muncul otomatis bila ada pendaftar kegiatan besok), server Linux dapat menjalankan pengingat harian otomatis lewat crontab:

```cron
# Kirim pengingat H-1 setiap hari pukul 08:00 WIB
0 8 * * * /usr/bin/php /var/www/html/slims/plugins/litdesk/cron/send_literasi_h1.php >> /var/log/litdesk-h1.log 2>&1
```

Uji pratinjau tanpa mengirim email sungguhan:
```bash
php /var/www/html/slims/plugins/litdesk/cron/send_literasi_h1.php --dry-run
```
Skrip hanya dapat dijalankan dari CLI (akses langsung lewat browser ditolak `HTTP 403`) dan bersifat idempoten (setiap peserta hanya dikirimi satu kali per kegiatan).

---

## Kompatibilitas dengan Plugin Populer SLiMS
- **Digital Member Card (`member_area_card`)**: tidak menyentuh rute cetak kartu (`p=member_card`/`membercard`).
- **SLiMS CSP (`csp-manager`)**: 0 CDN eksternal, 0 inline event handler.
- **VisitorWebCounter (`visitorWebCounter`)**: endpoint AJAX publik diarahkan ke `index.php?p=litdesk_api`.

---

## Dokumentasi, Keamanan & Riwayat Rilis
- Riwayat perubahan lengkap: [CHANGELOG.md](CHANGELOG.md)
- Pelaporan celah keamanan & verifikasi server produksi (SEC-07): [SECURITY.md](SECURITY.md)
- Inventaris data pribadi & panduan UU PDP: [PRIVASI.md](PRIVASI.md)
- Lisensi GPL-3.0-or-later: [LICENSE](LICENSE)
