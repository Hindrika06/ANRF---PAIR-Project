-- Phase 3: Consolidated additive DDL for Pages module tables (replaces per-request runtime DDL)

CREATE TABLE IF NOT EXISTS `homepage_banners` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `short_description` TEXT DEFAULT NULL,
    `target_url` VARCHAR(1000) DEFAULT '',
    `start_datetime` DATETIME DEFAULT NULL,
    `end_datetime` DATETIME DEFAULT NULL,
    `institute_prefix` VARCHAR(50) NOT NULL DEFAULT 'all',
    `image_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(500) DEFAULT '',
    `display_order` INT NOT NULL DEFAULT 10,
    `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_status_dates` (`status`, `start_datetime`, `end_datetime`),
    KEY `idx_display_order` (`display_order`),
    KEY `idx_inst_prefix` (`institute_prefix`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `announcements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(500) NOT NULL,
    `link` VARCHAR(500) DEFAULT '',
    `sort_order` INT NOT NULL DEFAULT 100,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
