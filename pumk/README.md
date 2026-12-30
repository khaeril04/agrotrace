# Sistem Jadwal Perjalanan Dinas ASN - BRMP Gorontalo (CI3)

Balai Besar Penerapan Modernisasi Pertanian Gorontalo.

## 1. Syarat
- XAMPP (PHP 7.4 - 8.1, MySQL, Apache)
- Folder: `D:\xampp\htdocs\pumk` (sudah berisi CI 3.1.13 + aplikasi ini)

## 2. Instalasi
1. Jalankan Apache + MySQL di XAMPP.
2. Buka `http://localhost/phpmyadmin`, buat database `db_perjadin_brmp`, lalu Import file `database.sql`.
   Atau via shell:
   ```
   mysql -u root < database.sql
   ```
3. Sesuaikan `application/config/database.php` (default user root, password kosong) dan `application/config/config.php` base_url `http://localhost/pumk/`.
4. Buka `http://localhost/pumk/`

## 3. Akun default
| Username | Password | Level | Hak |
|---|---|---|---|
| admin | admin123 | admin | Kelola semua data (pegawai, program, jadwal, pengguna) |
| kepala | kepala123 | kepala_balai | Menolak / mengubah / verifikasi jadwal (setujui, revisi, tolak) |
| pj1 | pj123 | pj | Input / ubah jadwal berdasarkan program & pegawai |
| pegawai1 | pegawai123 | pegawai | Monitoring + lihat jadwal yang memuat namanya |

## 4. Alur
PJ/Admin buat jadwal (pilih Program + Pegawai -> NIP & golongan terisi otomatis, jumlah = transport+akomodasi+harian*lama) status `diajukan`.
Kepala Balai buka Detail -> Setujui / Revisi / Tolak + catatan. PJ perbaiki jika revisi/ditolak (status kembali diajukan).
Pegawai login -> Dashboard "Jadwal Saya" + menu Jadwal (filter "Hanya jadwal saya").

## 5. Struktur
- `application/controllers/Auth, Dashboard, Pegawai, Program, Jadwal, Users`
- `application/models/User_model, Pegawai_model, Program_model, Jadwal_model`
- `application/views/auth, dashboard, pegawai, program, jadwal (index/form/detail/cetak), users, templates`
- Form jadwal memuat: no, nama, nip, pangkat/golongan, dari, tujuan, tgl perjalanan, lama, transport, akomodasi, harian, jumlah (otomatis), TTD.
