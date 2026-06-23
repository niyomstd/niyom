-- MMH Inventory Database Schema
-- โรงพยาบาลแม่เมาะ - Inventory Management System
-- MariaDB / MySQL 8+ Compatible

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Create Database
CREATE DATABASE IF NOT EXISTS `mmh_inventory` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `mmh_inventory`;

-- Drop tables if exist
DROP TABLE IF EXISTS `inventory`;
DROP TABLE IF EXISTS `audit_logs`;

-- Table structure for table `inventory`
CREATE TABLE `inventory` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_code` VARCHAR(50) NOT NULL,
  `item_name` VARCHAR(255) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `quantity` INT(11) NOT NULL DEFAULT 0,
  `unit` VARCHAR(50) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `remark` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_item_code` (`item_code`),
  KEY `idx_category` (`category`),
  KEY `idx_deleted_at` (`deleted_at`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `audit_logs`
CREATE TABLE `audit_logs` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `action` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_action` (`action`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample data for testing
INSERT INTO `inventory` (`item_code`, `item_name`, `category`, `quantity`, `unit`, `unit_price`, `remark`) VALUES
('MMH001', 'ยาพาราเซตามอล 500mg', 'ยา', 1000, 'เม็ด', 0.50, 'ยาแก้ปวดลดไข้'),
('MMH002', 'ผ้าก๊อซพันแผล', 'เวชภัณฑ์', 500, 'ม้วน', 25.00, 'ขนาด 4x4 นิ้ว'),
('MMH003', 'เครื่องวัดความดัน', 'อุปกรณ์การแพทย์', 50, 'เครื่อง', 1500.00, 'ดิจิตอล'),
('MMH004', 'แอลกอฮอล์ล้างมือ', 'เวชภัณฑ์', 200, 'ขวด', 45.00, 'ขนาด 500 ml'),
('MMH005', 'หน้ากากอนามัย', 'เวชภัณฑ์', 5000, 'ชิ้น', 3.00, '3 ชั้น');

COMMIT;
