-- 2026-12-29: Migrasi SKP Fungsional → output HTML/PDF, format kustom & multi-foto.
-- Jalankan pada DB yang sudah memiliki tabel skp_laporan / skp_draft versi sebelumnya.
ALTER TABLE `skp_laporan`
  ADD COLUMN `docx_file` varchar(255) NOT NULL DEFAULT '' AFTER `file_name`,
  ADD COLUMN `html_file` varchar(255) NOT NULL DEFAULT '' AFTER `docx_file`,
  ADD COLUMN `report_data_json` longtext NULL AFTER `html_file`,
  ADD COLUMN `format_id` int NOT NULL DEFAULT '0' AFTER `report_data_json`,
  ADD COLUMN `format_nama` varchar(150) NOT NULL DEFAULT '' AFTER `format_id`;

CREATE TABLE IF NOT EXISTS `skp_format` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(150) NOT NULL DEFAULT '',
  `original_name` varchar(255) NOT NULL DEFAULT '',
  `file_name` varchar(255) NOT NULL DEFAULT '',
  `notes` text,
  `extracted_text` longtext,
  `profile_json` longtext,
  `summary` varchar(500) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_skp_format_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
