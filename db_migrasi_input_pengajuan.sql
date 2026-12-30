-- ============================================================
-- Migrasi: Input Pengajuan langsung (Admin & Bendahara) + upload surat pengajuan
-- Jalankan sekali pada database dbtrace (MySQL 8 / MariaDB).
-- ============================================================

-- Tabel surat (AgroTrace / Kelola Pengajuan):
--  - nominal        : nilai "Pengajuan ini" dari surat pengajuan
--  - rincian_json   : rincian item hasil ekstraksi PDF (JSON)
--  - file_pengajuan : nama berkas PDF surat pengajuan di uploads/pengajuan/
ALTER TABLE `surat`
  ADD COLUMN `nominal` bigint NOT NULL DEFAULT 0 AFTER `rinci`,
  ADD COLUMN `rincian_json` longtext NULL AFTER `nominal`,
  ADD COLUMN `file_pengajuan` varchar(255) NOT NULL DEFAULT '' AFTER `file_spj`;

-- Tabel pengajuan (SIPAGU): berkas PDF surat pengajuan (opsional)
ALTER TABLE `pengajuan`
  ADD COLUMN `file_pengajuan` varchar(255) NOT NULL DEFAULT '' AFTER `perihal`,
  ADD COLUMN `jenis` varchar(20) NOT NULL DEFAULT '' AFTER `file_pengajuan`;
