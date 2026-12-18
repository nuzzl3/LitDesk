# Catatan Privasi & Data Pribadi — LitDesk

Dokumen ini membantu perpustakaan yang memasang LitDesk memahami data pribadi apa yang diproses, sebagai bahan pemenuhan **UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)**.

> **Pengendali data adalah perpustakaan/institusi yang memasang LitDesk**, bukan pengembang plugin. LitDesk tidak mengirim data apa pun ke pengembang atau pihak ketiga.

## 1. Data yang Disimpan

| Tabel | Data pribadi | Tujuan |
| :--- | :--- | :--- |
| `plg_litdesk_ref_logs` | nomor anggota, nama, peran, jurusan/prodi, kontak (email/HP), isi pertanyaan | layanan Reference Desk & tiket |
| `plg_litdesk_riset_requests` | nomor anggota, nama, peran, jurusan/prodi, kontak, topik riset | antrean Konsultasi Riset |
| `plg_litdesk_riset_sessions` | catatan sesi, berkas/tautan bukti | logbook layanan |
| `plg_litdesk_lit_registrations` | nomor anggota, nama, peran, jurusan/prodi, status pendaftaran, stempel waktu pengingat H-1 *(tanpa menyimpan salinan email)* | pendaftaran wajib kegiatan Literasi & pencegahan pengiriman ulang pengingat H-1 |
| `plg_litdesk_lit_attendees` | nomor anggota, nama, peran, jurusan/prodi, nilai & umpan balik | presensi & evaluasi Literasi |
| `plg_litdesk_*` (kolom `pustakawan_uid`, `nama_pustakawan`) | identitas pustakawan yang menangani | jejak layanan |
| `files/litdesk_uploads/` | berkas bukti kegiatan & bahan ajar PDF | dokumentasi layanan |
| Berkas sementara sistem (`litdesk_rl_*.json`) | *hash* SHA-1 alamat IP + waktu permintaan (±10 menit) | pembatasan permintaan / anti-spam |

Data anggota (nama, email, HP, tipe keanggotaan) **dibaca** secara langsung dari tabel `member` SLiMS untuk verifikasi serta pengiriman pengingat H-1 kegiatan Literasi; LitDesk tidak mengubah tabel SLiMS dan **tidak menyalin alamat email anggota** ke tabel `plg_litdesk_lit_registrations` agar selalu menggunakan alamat email terbaru dari SLiMS.

## 2. Siapa yang Dapat Melihat

- **Pustakawan** dengan hak baca modul Sirkulasi/Pelaporan SLiMS: seluruh data layanan. Centang submenu di *Grup Pengguna* hanya menyembunyikan menu, tidak membatasi akses; untuk menutup akses data, cabut hak modul grup tersebut.
- **Pemustaka**: hanya tiket/riwayat miliknya (login Area Anggota atau verifikasi).
- **Publik**: tidak ada data pribadi; kontak ditampilkan tersamarkan.

## 3. Email

Notifikasi tiket Reference Desk, jadwal sesi Konsultasi Riset, dan pengingat H-1 kegiatan Literasi dikirim melalui konfigurasi SMTP SLiMS milik perpustakaan sendiri. Alamat email penerima diambil langsung dari kolom `member.member_email` SLiMS pada saat email dikirim (dengan fallback kolom `kontak` khusus tiket Referensi / antrean Riset apabila berisi alamat email valid), bukan dari salinan lokal terpisah.

## 4. Masa Simpan & Penghapusan

LitDesk **belum** memiliki fitur penghapusan otomatis. Perpustakaan disarankan:
- menetapkan masa simpan (mis. 3 tahun untuk keperluan laporan/akreditasi),
- menghapus data yang melewati masa simpan secara berkala melalui database,
- melayani permintaan akses/penghapusan data pemustaka secara manual oleh pustakawan berwenang.

## 5. Saran untuk Perpustakaan

- Cantumkan pemberitahuan singkat di OPAC bahwa data layanan disimpan untuk keperluan layanan & pelaporan perpustakaan.
- Gunakan HTTPS dan cadangan database terenkripsi.
- Batasi akun pustakawan yang memiliki hak akses LitDesk.
