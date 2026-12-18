# Kebijakan Keamanan — LitDesk

## Versi yang Didukung

| Versi | Didukung |
| :--- | :--- |
| 1.0.x (stabil terbaru) | ✅ |

LitDesk diuji pada **SLiMS v9.7.2 "Bulian"**, PHP 8.1, dan MariaDB 10.11 (`STRICT_TRANS_TABLES`).

## Melaporkan Celah Keamanan

**Jangan** melaporkan celah keamanan lewat *Issue* publik, diskusi, atau media sosial.

Laporkan secara privat melalui tab **Security → Report a vulnerability** di repositori GitHub LitDesk (*Private vulnerability reporting*).

Sertakan bila memungkinkan:
- versi LitDesk & SLiMS,
- langkah reproduksi (URL, parameter, data uji),
- dampak yang Anda perkirakan,
- usulan perbaikan (opsional).

Mohon **tidak** menguji pada server perpustakaan milik orang lain dan **tidak** mengakses data anggota yang bukan milik Anda. Gunakan instalasi SLiMS lokal + fitur *Data Contoh* LitDesk.

## Yang Akan Terjadi

1. Laporan dikonfirmasi diterima dalam ±7 hari.
2. Celah diverifikasi dan diperbaiki pada rilis *patch* berikutnya.
3. Pelapor dicantumkan di CHANGELOG (jika berkenan) setelah perbaikan dirilis.

LitDesk adalah proyek pribadi yang dikelola sukarela; tidak ada program *bug bounty*.

## Panduan Pengerasan Server Produksi (SEC-07)

### 1. Verifikasi Proteksi Direktori Unggahan (`files/litdesk_uploads/`)
LitDesk secara otomatis membuat berkas `.htaccess` di `files/litdesk_uploads/` untuk menonaktifkan eksekusi PHP (`php_flag engine off` / `RemoveHandler`) dan hanya mengizinkan unduhan berkas `pdf`, `jpg`, `jpeg`, `png`. Namun pada Apache 2.4 dengan **PHP-FPM** (`proxy_fcgi`) atau konfigurasi `AllowOverride None`, direktori tersebut tetap wajib diverifikasi oleh pengelola server setelah instalasi:

1. **Pastikan `AllowOverride All` (atau minimal `FileInfo Limit Options`) aktif** pada konfigurasi VirtualHost Apache untuk direktori SLiMS.
2. **Bila server menggunakan Apache + PHP-FPM** (di mana `php_flag engine off` tidak berlaku), tambahkan blok berikut di dalam `<VirtualHost>` Apache (sesuaikan path root SLiMS Anda):
   ```apache
   <Directory "/var/www/html/slims/files/litdesk_uploads">
       AllowOverride All
       Options -Indexes -ExecCGI
       <FilesMatch "\.(php|phtml|phar|php\d)$">
           Require all denied
       </FilesMatch>
   </Directory>
   ```
   *(Untuk Nginx, tambahkan `location ~* ^/files/litdesk_uploads/.*\.(php|phtml|phar)$ { deny all; }`.)*
3. **Verifikasi langsung dari terminal setelah deployment** (ganti `https://opac.kampus.ac.id` dengan domain Anda):
   ```bash
   # A. File .htaccess tidak boleh bisa dibaca publik -> WAJIB HTTP 403
   curl -I https://opac.kampus.ac.id/files/litdesk_uploads/.htaccess

   # B. File bukan PDF/JPG/PNG (uji sementara dengan berkas kosong .txt / .php lalu hapus) -> WAJIB HTTP 403
   curl -I https://opac.kampus.ac.id/files/litdesk_uploads/uji_blokir.php
   curl -I https://opac.kampus.ac.id/files/litdesk_uploads/uji_blokir.txt

   # C. File PDF bahan ajar yang sah -> WAJIB HTTP 200 (Content-Type: application/pdf)
   curl -I https://opac.kampus.ac.id/files/litdesk_uploads/<nama_file_pdf_sah>.pdf
   ```
   Jika uji (A) atau (B) tidak mengembalikan `HTTP 403 Forbidden`, hentikan fitur unggah dan perbaiki konfigurasi VirtualHost terlebih dahulu.

### 2. Verifikasi Akses Aset Plugin (`plugins/litdesk/assets/`)
Pastikan berkas CSS dan JS statis LitDesk dapat diakses browser dengan status `HTTP 200` (sementara eksekusi langsung berkas `.php` di `plugins/` tetap diblokir):
```bash
curl -I https://opac.kampus.ac.id/plugins/litdesk/assets/css/litdesk-opac.css
curl -I https://opac.kampus.ac.id/plugins/litdesk/assets/js/litdesk-opac.js
```

### 3. Tips Keamanan Tambahan bagi Pemasang
- Selalu gunakan versi terbaru dan cadangkan tabel `plg_litdesk_*` serta folder `files/litdesk_uploads/` sebelum memperbarui.
- Gunakan HTTPS pada OPAC dan panel Admin.
- Batasi hak akses modul **Sirkulasi** hanya untuk pustakawan operasional; gunakan modul **Pelaporan** untuk pihak yang hanya membutuhkan akses baca & ekspor CSV.
