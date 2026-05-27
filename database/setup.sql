-- SQL setup script for Cybersecurity Awareness Simulation
-- Run this script manually if you want to initialize the database outside the web installer.

CREATE DATABASE IF NOT EXISTS `phish_awareness` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `phish_awareness`;

CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(64) NOT NULL DEFAULT 'administrator',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users_simulation` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL,
  `password_placeholder` VARCHAR(255) NOT NULL,
  `browser_info` VARCHAR(255) NOT NULL,
  `user_agent` TEXT NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `submission_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `awareness_score` TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `awareness_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NULL,
  `event` VARCHAR(128) NOT NULL,
  `detail` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default administrator account is generated automatically by the app on first load.
