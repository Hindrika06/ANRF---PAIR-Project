-- Additive backward-compatible migration for Phase 2 UX enhancements
-- Safe to run multiple times on MariaDB 10.4+ / MySQL 8+

ALTER TABLE `announcements`
    ADD COLUMN IF NOT EXISTS `sort_order` INT NOT NULL DEFAULT 10 AFTER `is_active`;

ALTER TABLE `gallery_albums`
    ADD COLUMN IF NOT EXISTS `cover_photo_id` INT NULL DEFAULT NULL AFTER `institute_prefix`;

ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `last_login` DATETIME NULL DEFAULT NULL AFTER `is_active`;

ALTER TABLE `team`
    ADD COLUMN IF NOT EXISTS `approval_status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Approved' AFTER `status`;
