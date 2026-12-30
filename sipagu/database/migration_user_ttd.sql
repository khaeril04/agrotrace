-- 2026-12-28: Tanda tangan (scan) pengguna untuk ditampilkan pada PDF laporan.
-- Disimpan sebagai data URL gambar (data:image/png;base64,... atau data:image/jpeg;base64,...).
ALTER TABLE `user` ADD COLUMN `ttd_scan` MEDIUMTEXT NULL DEFAULT NULL AFTER `nama`;
