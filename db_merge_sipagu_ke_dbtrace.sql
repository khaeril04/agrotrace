-- ============================================================
-- Migrasi dari dua database (sipagu + dbtrace) ke SATU database (dbtrace)
-- Jalankan sekali pada MySQL: mysql -u root < db_merge_sipagu_ke_dbtrace.sql
-- Database sipagu (lama) harus masih ada saat migrasi ini dijalankan.
-- Data pj AgroTrace dipulihkan dari binlog/dump dan digabung ke tabel kegiatan.
-- ============================================================

USE dbtrace;
SET NAMES utf8mb4;

-- ============ 1. Peran SIPAGU untuk tabel user yang sudah ada ============
DROP TABLE IF EXISTS user_roles;
CREATE TABLE user_roles (
  user_id INT NOT NULL,
  role VARCHAR(40) NOT NULL,
  PRIMARY KEY (user_id, role),
  CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `user`
  ADD COLUMN `updated_at` DATETIME NULL DEFAULT NULL AFTER `last_login`;

-- Kembalikan data asli user id 1 (yang sempat tersinkron dari SIPAGU)
UPDATE `user` SET `nama` = 'Muh. Khardiman Khaerill' WHERE id = 1;

-- Akun SIPAGU Khaeril (khaeril04) dipindahkan ke tabel user yang sama sebagai id 31
INSERT INTO `user` (id, idRole, is_active, additional_roles, username, password, nama, created_at, updated_at, last_login)
SELECT 31, 1, 1, '0', username, password_hash, nama, created_at, updated_at, NULL
FROM sipagu.users WHERE id = 1;

INSERT IGNORE INTO user_roles (user_id, role)
SELECT 31, role FROM sipagu.user_roles WHERE user_id = 1;

-- Peran SIPAGU untuk pengguna lama AgroTrace (idRole: 1 Admin, 2 PJ, 3 PUMK, 4 Bendahara)
INSERT IGNORE INTO user_roles (user_id, role) SELECT id, 'administrator' FROM `user` WHERE idRole = 1;
INSERT IGNORE INTO user_roles (user_id, role) SELECT id, 'bendahara' FROM `user` WHERE idRole IN (1, 4);
INSERT IGNORE INTO user_roles (user_id, role) SELECT id, 'penanggung_jawab' FROM `user` WHERE idRole = 2;
INSERT IGNORE INTO user_roles (user_id, role) SELECT id, 'pumk' FROM `user` WHERE idRole = 3;

ALTER TABLE `user`
  DROP INDEX `uq_user_sipagu`,
  DROP COLUMN `sipagu_user_id`,
  ADD UNIQUE KEY `uq_user_username` (`username`);

-- ============ 2. Tabel kegiatan tunggal (SIPAGU + data pj AgroTrace) ============
DROP TABLE IF EXISTS kegiatan;
CREATE TABLE kegiatan (
  `id` VARCHAR(40) NOT NULL,
  `tahun` SMALLINT UNSIGNED NOT NULL DEFAULT 2026,
  `kode` VARCHAR(30) NOT NULL,
  `nama` VARCHAR(200) NOT NULL,
  `pjid` INT NOT NULL DEFAULT 0,
  `pumkid` INT NOT NULL DEFAULT 0,
  `penanggung_jawab` VARCHAR(150) NOT NULL DEFAULT '',
  `sumber_dana` VARCHAR(100) NOT NULL DEFAULT '',
  `pagu` BIGINT NOT NULL DEFAULT 0,
  `asal` VARCHAR(20) NOT NULL DEFAULT 'sipagu',
  `created_at` DATETIME(6) NOT NULL,
  `updated_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kegiatan_tahun_kode` (`tahun`, `kode`),
  KEY `idx_kegiatan_tahun` (`tahun`),
  KEY `idx_kegiatan_pjid` (`pjid`),
  KEY `idx_kegiatan_pumkid` (`pumkid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5 kegiatan SIPAGU (dengan RAB & pagu), tautkan PJ ke user bila namanya cocok
INSERT INTO kegiatan (id, tahun, kode, nama, pjid, pumkid, penanggung_jawab, sumber_dana, pagu, asal, created_at, updated_at)
SELECT k.id, k.tahun, k.kode, k.nama,
       COALESCE((SELECT u.id FROM `user` u WHERE LOWER(TRIM(u.nama)) = LOWER(TRIM(k.penanggung_jawab)) LIMIT 1), 0),
       0, k.penanggung_jawab, k.sumber_dana, k.pagu, 'sipagu', k.created_at, k.updated_at
FROM sipagu.kegiatan k;

-- Cocokkan nama PJ yang penulisannya sedikit berbeda (Muhammad Yusuf Antu = user id 8)
UPDATE kegiatan SET pjid = 8, penanggung_jawab = (SELECT nama FROM `user` WHERE id = 8)
WHERE id IN ('keg-52a066cb2a', 'keg-f7499b5020');

-- 52 kegiatan dari tabel pj AgroTrace (data asli dipulihkan dari binlog)
INSERT INTO kegiatan (id, tahun, kode, nama, pjid, pumkid, penanggung_jawab, sumber_dana, pagu, asal, created_at, updated_at) VALUES
('keg-at-2', 2026, 'PJ-2', 'Penyusunan Program dan Anggaran', 8, 1, 'Muhammad Yusuf Antu, STP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-3', 2026, 'PJ-3', 'Sosialisasi Diseminasi Hasil Standarisasi Instrumen Pertanian', 9, 4, 'Jaka Sumarno, STP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-4', 2026, 'PJ-4', 'Pengelolaan Barang Inventaris dan Perlengkapan', 10, 21, 'Rosdiana, SP.,M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-172', 2026, 'PJ-172', 'Layanan Kepegawaian', 16, 22, 'Elpi S Nai, A.Md', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-176', 2026, 'PJ-176', 'Pengujian Instrumen Pertanian', 11, 20, 'Dr. Patta Sija, S.Si, M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-177', 2026, 'PJ-177', 'Pengelolaan Laboratorium Terstandar', 8, 20, 'Muhammad Yusuf Antu, STP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-178', 2026, 'PJ-178', 'Monitoring, Evaluasi dan Unit Pengelola Gratifikasi', 10, 21, 'Rosdiana, SP.,M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-179', 2026, 'PJ-179', 'Sistem Pengendalian Intern dan Manajemen Resiko Indeks', 14, 20, 'Erny Rossanti Maruapey, STP., MP', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-180', 2026, 'PJ-180', 'Pengelolaan Informasi Publik', 15, 21, 'Nitam Kasim, S.P', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-181', 2026, 'PJ-181', 'Layanan Keuangan', 8, 23, 'Muhammad Yusuf Antu, STP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-182', 2026, 'PJ-182', 'Layanan Ketatausahaan, Rumah Tangga, Kearsipan dan Perlengkapan', 6, 24, 'Nova Maya Muhammad, SP', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-183', 2026, 'PJ-183', 'Sinkronisasi', 12, 19, 'Dr. Sumarni Panikkai, SP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-184', 2026, 'PJ-184', 'Pendampingan Program Strategis Kemeterian Pertanian Tahun Anggaran 2025', 12, 25, 'Dr. Sumarni Panikkai, SP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-185', 2026, 'PJ-185', 'Pembayaran Gaji dan Tunjangan', 8, 0, 'Muhammad Yusuf Antu, STP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-186', 2026, 'PJ-186', 'Keperluan Sehari Hari Perkantoran', 6, 24, 'Nova Maya Muhammad, SP', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-187', 2026, 'PJ-187', 'Langganan Daya dan Jasa', 8, 23, 'Muhammad Yusuf Antu, STP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-188', 2026, 'PJ-188', 'Pemeliharaan Kantor', 8, 24, 'Muhammad Yusuf Antu, STP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-189', 2026, 'PJ-189', 'Pembayaran Terkait Pelaksanaan Operasional Kantor', 8, 19, 'Muhammad Yusuf Antu, STP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-190', 2026, 'PJ-190', 'Pemeliharaan Sistem Mutu', 7, 20, 'Erna Retnawati, STP., M.Sc', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-191', 2026, 'PJ-191', 'Pemeliharaan IP2SIP', 11, 20, 'Dr. Patta Sija, S.Si, M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779));
INSERT INTO kegiatan (id, tahun, kode, nama, pjid, pumkid, penanggung_jawab, sumber_dana, pagu, asal, created_at, updated_at) VALUES
('keg-at-192', 2026, 'PJ-192', 'Pemeliharaan Tagrostandar', 17, 22, 'Dedy Hertanto, SP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-193', 2026, 'PJ-193', 'Pemeliharaan Perbibitan KUB', 18, 21, 'Serli Anas, S.Pt', '', 0, 'agrotrace', FROM_UNIXTIME(1737341779), FROM_UNIXTIME(1737341779)),
('keg-at-195', 2026, 'PJ-195', 'Standar Instrumen Pertanian yang Didiseminasikan', 0, 22, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769131239), FROM_UNIXTIME(1769131239)),
('keg-at-196', 2026, 'PJ-196', 'Sarana Laboratorium Pertanian Modern', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769131266), FROM_UNIXTIME(1769131266)),
('keg-at-197', 2026, 'PJ-197', 'Persiapan dan Pelaksanaan Produksi Benih Sumber Jagung Dalam Spesifikasi Lokasi (SS) 8 Ton', 0, 24, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769131336), FROM_UNIXTIME(1769131336)),
('keg-at-198', 2026, 'PJ-198', 'Persiapan dan Pelaksanaan Benih Sumber Jagung Spesifik Lokasi (SS) - 13 Ton', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769131672), FROM_UNIXTIME(1769131672)),
('keg-at-199', 2026, 'PJ-199', 'Persiapan dan Pelaksanaan Produksi Benih Sumber Kelapa Dalam Spesifik Lokasi - 20.000 Pohon', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769131763), FROM_UNIXTIME(1769131763)),
('keg-at-200', 2026, 'PJ-200', 'Persiapan Pelaksanaan Produksi Bibit Sumber Ayam Spesifik Lokasi (16.000 Ekor)', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769131829), FROM_UNIXTIME(1769131829)),
('keg-at-201', 2026, 'PJ-201', 'Persiapan dan Pelaksanaan Produksi Benih Pokok Padi Unggul Spesifik Lokasi - 15 Ton (SS)', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769132256), FROM_UNIXTIME(1769132256)),
('keg-at-202', 2026, 'PJ-202', 'Persiapan dan Pelaksanaan Produksi Benih Dasar Padi Unggul Spesifik Lokasi - 10 Ton (FS)', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769132339), FROM_UNIXTIME(1769132339)),
('keg-at-203', 2026, 'PJ-203', 'Produk Teknologi Terapan Pertanian Adaptif dan Modern (Identifikasi dan Inventarisasi, Perakitan/Perekayasaan, Uji Terap dan Adaptasi)', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769132446), FROM_UNIXTIME(1769132446)),
('keg-at-204', 2026, 'PJ-204', 'Fasilitasi Manajemen Penguatan Akuntabilitas Kinerja', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769132729), FROM_UNIXTIME(1769132729)),
('keg-at-205', 2026, 'PJ-205', 'Layanan Diseminasi dan Penerapan Modernisasi Pertanian', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769132764), FROM_UNIXTIME(1769132764)),
('keg-at-206', 2026, 'PJ-206', 'Layanan Kepegawaian', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769132837), FROM_UNIXTIME(1769132837)),
('keg-at-207', 2026, 'PJ-207', 'Layanan Keuangan', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769132943), FROM_UNIXTIME(1769132943)),
('keg-at-208', 2026, 'PJ-208', 'Layanan Ketatausahaan, Rumah Tangga, Kearsipan dan Perlengkapan', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133000), FROM_UNIXTIME(1769133000)),
('keg-at-209', 2026, 'PJ-209', 'Sinkronisasi', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133013), FROM_UNIXTIME(1769133013)),
('keg-at-210', 2026, 'PJ-210', 'Evaluasi ZI/WBK dan WBBM', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133041), FROM_UNIXTIME(1769133041)),
('keg-at-211', 2026, 'PJ-211', 'Peningkatan Kapasitas SDM', 0, 0, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133058), FROM_UNIXTIME(1769133058)),
('keg-at-212', 2026, 'PJ-212', 'Pembayaran Gaji dan Tunjangan', 8, 26, 'Muhammad Yusuf Antu, STP., M.Si', '', 0, 'agrotrace', FROM_UNIXTIME(1769133075), FROM_UNIXTIME(1769133075));
INSERT INTO kegiatan (id, tahun, kode, nama, pjid, pumkid, penanggung_jawab, sumber_dana, pagu, asal, created_at, updated_at) VALUES
('keg-at-213', 2026, 'PJ-213', 'Keperluan Sehari-hari Perkantoran', 0, 24, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133096), FROM_UNIXTIME(1769133096)),
('keg-at-214', 2026, 'PJ-214', 'Langganan Daya dan Jasa', 0, 23, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133116), FROM_UNIXTIME(1769133116)),
('keg-at-215', 2026, 'PJ-215', 'Pemeliharaan Perkantoran', 0, 22, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133176), FROM_UNIXTIME(1769133176)),
('keg-at-216', 2026, 'PJ-216', 'Pembayaran Terkait Pelaksanaan Operational Kantor', 0, 23, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133266), FROM_UNIXTIME(1769133266)),
('keg-at-217', 2026, 'PJ-217', 'Pemeliharaan Sistem Mutu', 0, 20, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133279), FROM_UNIXTIME(1769133279)),
('keg-at-218', 2026, 'PJ-218', 'Pemeliharaan IP2SIP', 0, 20, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133297), FROM_UNIXTIME(1769133297)),
('keg-at-219', 2026, 'PJ-219', 'Pemeliharaan Tagrostandar', 0, 29, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133314), FROM_UNIXTIME(1769133314)),
('keg-at-220', 2026, 'PJ-220', 'Laboratorium Pengujian', 0, 20, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133326), FROM_UNIXTIME(1769133326)),
('keg-at-221', 2026, 'PJ-221', 'Pengelolaan Perpustakaan', 14, 27, 'Erny Rossanti Maruapey, STP., MP', '', 0, 'agrotrace', FROM_UNIXTIME(1769133342), FROM_UNIXTIME(1769133342)),
('keg-at-222', 2026, 'PJ-222', 'Pengelolaan Kehumasan, Informasi Publik dan PPID', 30, 27, 'Fatmah Sari Indah Hiola, SP', '', 0, 'agrotrace', FROM_UNIXTIME(1769133367), FROM_UNIXTIME(1769133367)),
('keg-at-223', 2026, 'PJ-223', 'Pengelolaan Barang Inventaris dan Perlengkapan', 0, 20, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133385), FROM_UNIXTIME(1769133385)),
('keg-at-224', 2026, 'PJ-224', 'Pelaksanaan Monitoring dan Evaluasi', 0, 21, '', '', 0, 'agrotrace', FROM_UNIXTIME(1769133401), FROM_UNIXTIME(1769133401));

-- ============ 3. Tabel transaksi SIPAGU dipindahkan ke database yang sama ============
DROP TABLE IF EXISTS rab_item;
CREATE TABLE rab_item LIKE sipagu.rab_item;
INSERT INTO rab_item SELECT * FROM sipagu.rab_item;

DROP TABLE IF EXISTS pengajuan;
CREATE TABLE pengajuan LIKE sipagu.pengajuan;
INSERT INTO pengajuan SELECT * FROM sipagu.pengajuan;

DROP TABLE IF EXISTS pengajuan_item;
CREATE TABLE pengajuan_item LIKE sipagu.pengajuan_item;
INSERT INTO pengajuan_item SELECT * FROM sipagu.pengajuan_item;

DROP TABLE IF EXISTS pengajuan_riwayat;
CREATE TABLE pengajuan_riwayat LIKE sipagu.pengajuan_riwayat;
INSERT INTO pengajuan_riwayat SELECT * FROM sipagu.pengajuan_riwayat;

DROP TABLE IF EXISTS realisasi_fisik;
CREATE TABLE realisasi_fisik LIKE sipagu.realisasi_fisik;
INSERT INTO realisasi_fisik SELECT * FROM sipagu.realisasi_fisik;

-- ============ 4. Ringkasan verifikasi ============
SELECT 'user' AS tabel, COUNT(*) AS jumlah FROM `user`
UNION ALL SELECT 'user_roles', COUNT(*) FROM user_roles
UNION ALL SELECT 'kegiatan', COUNT(*) FROM kegiatan
UNION ALL SELECT 'kegiatan_sipagu', COUNT(*) FROM kegiatan WHERE asal='sipagu'
UNION ALL SELECT 'kegiatan_agrotrace', COUNT(*) FROM kegiatan WHERE asal='agrotrace'
UNION ALL SELECT 'rab_item', COUNT(*) FROM rab_item
UNION ALL SELECT 'pengajuan', COUNT(*) FROM pengajuan
UNION ALL SELECT 'pengajuan_item', COUNT(*) FROM pengajuan_item
UNION ALL SELECT 'pengajuan_riwayat', COUNT(*) FROM pengajuan_riwayat
UNION ALL SELECT 'realisasi_fisik', COUNT(*) FROM realisasi_fisik;

-- ============ 5. Foreign key & pembersihan ============
DELETE FROM pengajuan_item WHERE pengajuan_id NOT IN (SELECT id FROM pengajuan);
DELETE FROM pengajuan_riwayat WHERE pengajuan_id NOT IN (SELECT id FROM pengajuan);
ALTER TABLE rab_item ADD CONSTRAINT fk_rab_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE CASCADE;
ALTER TABLE pengajuan ADD CONSTRAINT fk_pengajuan_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE RESTRICT;
ALTER TABLE pengajuan_item ADD CONSTRAINT fk_pi_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_pi_rab FOREIGN KEY (rab_item_id) REFERENCES rab_item(id) ON DELETE SET NULL;
ALTER TABLE pengajuan_riwayat ADD CONSTRAINT fk_riwayat_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id) ON DELETE CASCADE;
ALTER TABLE realisasi_fisik ADD CONSTRAINT fk_rf_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE RESTRICT,
  ADD CONSTRAINT fk_rf_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id) ON DELETE RESTRICT;
