-- ============================================================
-- SIPAGU — migrasi Periode Anggaran (kolom kegiatan.tahun)
-- Jalankan sekali pada database `sipagu` yang sudah berjalan.
-- Data lama otomatis masuk periode 2026.
-- ============================================================

ALTER TABLE `kegiatan`
  ADD COLUMN `tahun` SMALLINT UNSIGNED NOT NULL DEFAULT 2026 AFTER `id`,
  DROP INDEX `uq_kegiatan_kode`,
  ADD UNIQUE KEY `uq_kegiatan_tahun_kode` (`tahun`, `kode`);
