-- Skema Database MySQL untuk SIKEBAS (Sistem Kelayakan Beasiswa Fuzzy Sugeno)
-- Jalankan file ini di phpMyAdmin / MySQL CLI, atau biarkan aplikasi membuatnya otomatis.

CREATE DATABASE IF NOT EXISTS `sikebas_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sikebas_db`;

CREATE TABLE IF NOT EXISTS `evaluations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `applicant_name` VARCHAR(120) NOT NULL,
  `applicant_nim` VARCHAR(40) NOT NULL DEFAULT '',
  `ipk` DECIMAL(4,2) NOT NULL,
  `penghasilan` DECIMAL(5,2) NOT NULL,
  `prestasi` DECIMAL(5,2) NOT NULL,
  `final_score` DECIMAL(7,4) NOT NULL,
  `status_kelayakan` VARCHAR(30) NOT NULL,
  `fired_rules_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_score` (`final_score` DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
