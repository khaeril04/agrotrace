-- 2026-12-29: Tabel riwayat laporan SKP Fungsional (menu khusus Administrator).
CREATE TABLE IF NOT EXISTS `skp_laporan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `periode_bulan` tinyint unsigned NOT NULL,
  `periode_tahun` smallint unsigned NOT NULL,
  `tanggal_laporan` date NOT NULL,
  `jenis` varchar(20) NOT NULL DEFAULT 'bulanan',
  `periode_triwulan` tinyint unsigned NOT NULL DEFAULT '0',
  `layanan_it_json` longtext,
  `anggaran_json` longtext,
  `recap_json` longtext,
  `upload_nama` varchar(255) NOT NULL DEFAULT '',
  `upload_files_json` longtext,
  `upload_target` varchar(30) NOT NULL DEFAULT 'otomatis',
  `include_recap` tinyint(1) NOT NULL DEFAULT '1',
  `ai_mode` varchar(20) NOT NULL DEFAULT 'lokal',
  `ai_error` text,
  `hasil_layanan_it` longtext,
  `hasil_anggaran` longtext,
  `file_name` varchar(255) NOT NULL DEFAULT '',
  `docx_file` varchar(255) NOT NULL DEFAULT '',
  `html_file` varchar(255) NOT NULL DEFAULT '',
  `report_data_json` longtext,
  `format_id` int NOT NULL DEFAULT '0',
  `format_nama` varchar(150) NOT NULL DEFAULT '',
  `created_by` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_skp_periode` (`periode_tahun`,`periode_bulan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2026-12-29: Draft sementara form SKP Fungsional (autosave per periode & pengguna).
CREATE TABLE IF NOT EXISTS `skp_draft` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL DEFAULT '0',
  `jenis` varchar(20) NOT NULL DEFAULT 'bulanan',
  `periode_bulan` tinyint unsigned NOT NULL,
  `periode_triwulan` tinyint unsigned NOT NULL DEFAULT '0',
  `periode_tahun` smallint unsigned NOT NULL,
  `tanggal_laporan` date NOT NULL,
  `include_recap` tinyint(1) NOT NULL DEFAULT '1',
  `upload_target` varchar(30) NOT NULL DEFAULT 'otomatis',
  `layanan_it_json` longtext,
  `anggaran_json` longtext,
  `upload_nama` varchar(255) NOT NULL DEFAULT '',
  `upload_file` varchar(255) NOT NULL DEFAULT '',
  `upload_text` longtext,
  `upload_files_json` longtext,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_skp_draft_periode` (`user_id`,`jenis`,`periode_tahun`,`periode_bulan`,`periode_triwulan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2026-12-29: Format laporan kustom (Upload Format Laporan) — hasil analisis AI/lokal.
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
