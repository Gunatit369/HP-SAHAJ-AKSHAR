-- ============================================================
-- HP SAHAJ AKSHAR - Complete SQL Schema (Single Data Entry)
-- Compatible with MySQL / MariaDB (XAMPP)
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+05:30";

CREATE DATABASE IF NOT EXISTS `hp_sahaj_akshar`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hp_sahaj_akshar`;

DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `yuvaks`;
DROP TABLE IF EXISTS `events`;
DROP TABLE IF EXISTS `group_messages`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `users`;

-- 1. Users / Accounts Table (OWNER, ADMIN, USER)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('OWNER', 'ADMIN', 'USER') NOT NULL DEFAULT 'USER',
  `status` ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Role Permissions Table (Controlled ONLY by OWNER)
CREATE TABLE `role_permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role` ENUM('ADMIN', 'USER') NOT NULL,
  `permission_key` VARCHAR(50) NOT NULL,
  `permission_label` VARCHAR(100) NOT NULL,
  `is_allowed` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_role_permission` (`role`, `permission_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `role_permissions` (`role`, `permission_key`, `permission_label`, `is_allowed`) VALUES
('ADMIN', 'admin_dashboard', 'Admin Dashboard', 1),
('ADMIN', 'manage_yuvak', 'Add / Edit Yuvak', 1),
('ADMIN', 'mark_attendance', 'Mark Attendance', 1),
('ADMIN', 'manage_events', 'Manage Event', 1),
('ADMIN', 'group_message', 'Group Message', 1),
('ADMIN', 'view_reports', 'View Reports', 1),
('USER', 'user_dashboard', 'User Dashboard', 1),
('USER', 'my_profile', 'My Profile', 1),
('USER', 'my_attendance', 'My Attendance', 1),
('USER', 'my_events', 'My Event', 1),
('USER', 'my_report', 'My Report', 1);

-- 3. Yuvaks Table (One Name + One Number, Single Data Entry)
CREATE TABLE `yuvaks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_yuvak_name_phone` (`full_name`, `phone`),
  KEY `fk_yuvaks_user` (`user_id`),
  KEY `fk_yuvaks_creator` (`created_by`),
  CONSTRAINT `fk_yuvaks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_yuvaks_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Events / Sabha Table
CREATE TABLE `events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `event_date` DATE NOT NULL,
  `location` VARCHAR(150) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_date` (`event_date`),
  KEY `fk_events_creator` (`created_by`),
  CONSTRAINT `fk_events_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Attendance Table (Single Entry Per Event & Yuvak)
CREATE TABLE `attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id` INT UNSIGNED NOT NULL,
  `yuvak_id` INT UNSIGNED NOT NULL,
  `status` ENUM('PRESENT', 'ABSENT', 'LATE') NOT NULL DEFAULT 'PRESENT',
  `marked_by` INT UNSIGNED DEFAULT NULL,
  `marked_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_single_event_yuvak` (`event_id`, `yuvak_id`),
  KEY `idx_attendance_yuvak` (`yuvak_id`),
  KEY `fk_attendance_marker` (`marked_by`),
  CONSTRAINT `fk_attendance_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attendance_yuvak` FOREIGN KEY (`yuvak_id`) REFERENCES `yuvaks` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attendance_marker` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Group Messages Table
CREATE TABLE `group_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `target_role` ENUM('ALL', 'ADMIN', 'USER') NOT NULL DEFAULT 'ALL',
  `sent_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_target` (`target_role`),
  KEY `fk_messages_sender` (`sent_by`),
  CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sent_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. System Settings Table
CREATE TABLE `settings` (
  `setting_key` VARCHAR(50) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_title', 'HP SAHAJ AKSHAR'),
('mandal_name', 'HP Sahaj Akshar Yuvak Mandal'),
('contact_email', 'admin@hpsahajakshar.org'),
('min_attendance_pct', '75');

COMMIT;
