-- =====================================================================
-- Tambah peran Penanggung Jawab (PJ) pada tabel user_roles.
-- Pengguna lama ber-idRole 2 (PJ) yang sebelumnya dipetakan ke 'pumk'
-- diubah menjadi 'penanggung_jawab'. Pengguna idRole 3 (PUMK) tetap 'pumk'.
-- Jalankan sekali: mysql -h 127.0.0.1 -u root dbtrace < migration_role_pj.sql
-- =====================================================================

UPDATE user_roles ur
JOIN `user` u ON u.id = ur.user_id
SET ur.role = 'penanggung_jawab'
WHERE ur.role = 'pumk' AND u.idRole = 2;
