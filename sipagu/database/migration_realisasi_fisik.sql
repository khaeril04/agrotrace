-- =====================================================================
-- SIPAGU — Migrasi tabel realisasi fisik (penggunaan anggaran fisik)
-- Jalankan sekali pada database `sipagu` yang sudah ada:
--   mysql -h 127.0.0.1 -P 3306 -u root sipagu < database/migration_realisasi_fisik.sql
--
-- pengajuan_id NULL  = opsi 2: langsung mengurangi total realisasi/dana dicairkan
-- pengajuan_id terisi = opsi 1: diambil dari amplop pengajuan tertentu
-- =====================================================================

CREATE TABLE IF NOT EXISTS `realisasi_fisik` (
  `id` VARCHAR(40) NOT NULL,
  `kegiatan_id` VARCHAR(40) NOT NULL,
  `pengajuan_id` VARCHAR(40) NULL,
  `tanggal` DATE NOT NULL,
  `uraian` VARCHAR(200) NOT NULL,
  `jumlah` BIGINT NOT NULL,
  `catatan` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME(6) NOT NULL,
  `updated_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rf_kegiatan` (`kegiatan_id`, `tanggal`),
  KEY `idx_rf_pengajuan` (`pengajuan_id`),
  CONSTRAINT `fk_rf_kegiatan` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_rf_pengajuan` FOREIGN KEY (`pengajuan_id`) REFERENCES `pengajuan` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
