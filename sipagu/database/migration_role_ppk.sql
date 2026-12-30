-- =====================================================================
-- Tambah peran PPK (Pejabat Pengambil Keputusan) — hanya baca data keuangan.
-- idRole 7 = PPK pada tabel role AgroTrace; peran ppk untuk pengguna
-- diberikan lewat menu Manajemen User (tabel user_roles).
-- Jalankan sekali: mysql -h 127.0.0.1 -u root dbtrace < migration_role_ppk.sql
-- =====================================================================
INSERT IGNORE INTO `role` (`idRole`, `namaRole`) VALUES (7, 'PPK');
