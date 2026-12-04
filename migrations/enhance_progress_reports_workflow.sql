-- ============================================================================
-- Migration: Enhance Progress Reports Workflow & Immutable Audit History
-- ============================================================================

-- 1. Create Immutable Audit History Table
CREATE TABLE IF NOT EXISTS `progress_report_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `institute_prefix` VARCHAR(20) NOT NULL,
    `report_id` INT NOT NULL,
    `previous_status` VARCHAR(50) NOT NULL,
    `new_status` VARCHAR(50) NOT NULL,
    `action_performed` VARCHAR(50) NOT NULL,
    `user_id` INT DEFAULT NULL,
    `user_role` VARCHAR(50) NOT NULL,
    `username` VARCHAR(255) NOT NULL,
    `comments` TEXT DEFAULT NULL,
    `edit_summary` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_report` (`institute_prefix`, `report_id`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Modify status column in approval_requests to support extended workflow states
ALTER TABLE `approval_requests` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Pending';

-- 3. Modify approval_status in each institute's progress reports table
-- and add correction/rejection context columns if not already present.
-- (cuk, kannur, mgu, ou, svu, uoh, yvu)

-- UOH
ALTER TABLE `uoh_progress_reports` MODIFY COLUMN `approval_status` VARCHAR(50) NOT NULL DEFAULT 'Draft';
-- CUK
ALTER TABLE `cuk_progress_reports` MODIFY COLUMN `approval_status` VARCHAR(50) NOT NULL DEFAULT 'Draft';
-- KANNUR
ALTER TABLE `kannur_progress_reports` MODIFY COLUMN `approval_status` VARCHAR(50) NOT NULL DEFAULT 'Draft';
-- MGU
ALTER TABLE `mgu_progress_reports` MODIFY COLUMN `approval_status` VARCHAR(50) NOT NULL DEFAULT 'Draft';
-- OU
ALTER TABLE `ou_progress_reports` MODIFY COLUMN `approval_status` VARCHAR(50) NOT NULL DEFAULT 'Draft';
-- SVU
ALTER TABLE `svu_progress_reports` MODIFY COLUMN `approval_status` VARCHAR(50) NOT NULL DEFAULT 'Draft';
-- YVU
ALTER TABLE `yvu_progress_reports` MODIFY COLUMN `approval_status` VARCHAR(50) NOT NULL DEFAULT 'Draft';

