-- =====================================================================
-- SIPAGU — Migrasi tabel pengguna untuk sistem login (bcrypt)
-- Jalankan sekali pada database `sipagu` yang sudah ada:
--   mysql -h 127.0.0.1 -P 3306 -u root sipagu < database/migration_auth.sql
--
-- Akun bawaan:
--   username : admin
--   password : sipagu2026   (hash bcrypt cost 12 di bawah)
-- Segera ubah kata sandi melalui tombol kunci di sidebar setelah masuk.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(40) NOT NULL DEFAULT 'bendahara',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME(6) NOT NULL,
  `updated_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`nama`, `username`, `password_hash`, `role`, `is_active`, `created_at`, `updated_at`)
SELECT 'Bendahara Pengeluaran', 'admin', '$2y$12$0apwG6DiSGA778pDwWBBg.HuJ88T8BDeNHHwTqUiY8MFW3CJdT3qm', 'bendahara', 1, '2026-12-24 22:00:00.000000', '2026-12-24 22:00:00.000000'
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `username` = 'admin');
