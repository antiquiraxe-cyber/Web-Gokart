-- ============================================
-- MIGRASI DATABASE: Fitur Open Match
-- Jalankan file ini di phpMyAdmin jika database
-- sudah ada dan menggunakan schema lama.
-- ============================================

USE `racinghub`;

-- 1. Tambah kolom Open Match di tabel booking
ALTER TABLE `booking`
  ADD COLUMN `is_open_match` tinyint(1) NOT NULL DEFAULT 0 AFTER `status`,
  ADD COLUMN `maks_slot_open` int(11) DEFAULT NULL AFTER `is_open_match`,
  ADD COLUMN `catatan_open_match` varchar(255) DEFAULT NULL AFTER `maks_slot_open`;

-- 2. Buat tabel peserta_open_match
CREATE TABLE IF NOT EXISTS `peserta_open_match` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `booking_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('bergabung','dibatalkan') DEFAULT 'bergabung',
  `waktu_bergabung` timestamp NOT NULL DEFAULT current_timestamp(),
  CONSTRAINT `fk_peserta_booking` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_peserta_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
