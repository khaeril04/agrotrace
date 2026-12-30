-- SIPAGU — migrasi multi-peran pengguna (user_roles)
-- Peran yang didukung: bendahara, pumk, kabalai, administrator.
-- Satu akun dapat memiliki lebih dari satu peran.
--
-- Jalankan sekali pada database MySQL/MariaDB yang sudah berjalan:
--   mysql -h 127.0.0.1 -P 3306 -u root sipagu < database/migration_user_roles.sql

CREATE TABLE IF NOT EXISTS `user_roles` (
  `user_id` BIGINT UNSIGNED NOT NULL,
  `role` VARCHAR(40) NOT NULL,
  PRIMARY KEY (`user_id`, `role`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Salin peran lama (role) ke tabel user_roles.
INSERT IGNORE INTO `user_roles` (`user_id`, `role`)
SELECT `id`,
       CASE
         WHEN LOWER(`role`) IN ('admin', 'administrator') THEN 'administrator'
         WHEN LOWER(`role`) IN ('bendahara', 'pumk', 'kabalai') THEN LOWER(`role`)
         ELSE 'bendahara'
       END
FROM `users`;

-- Normalisasi kolom role lama agar sesuai daftar peran resmi.
UPDATE `users`
SET `role` = CASE
  WHEN LOWER(`role`) IN ('admin', 'administrator') THEN 'administrator'
  WHEN LOWER(`role`) IN ('bendahara', 'pumk', 'kabalai') THEN LOWER(`role`)
  ELSE 'bendahara'
END;

-- Bootstrap: pengguna aktif paling awal mendapat peran administrator agar
-- menu Manajemen User dapat diakses pertama kali. Peran lamanya tidak dihapus.
INSERT IGNORE INTO `user_roles` (`user_id`, `role`)
SELECT `id`, 'administrator'
FROM `users`
WHERE `is_active` = 1
ORDER BY `id` ASC
LIMIT 1;
