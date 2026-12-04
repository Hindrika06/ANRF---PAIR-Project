-- ============================================================================
-- Rollback Migration: Revert Progress Reports Workflow & History
-- ============================================================================

-- 1. Drop History Table
DROP TABLE IF EXISTS `progress_report_history`;

-- 2. Revert columns on each institute table
-- UOH
ALTER TABLE `uoh_progress_reports` MODIFY COLUMN `approval_status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved';
-- CUK
ALTER TABLE `cuk_progress_reports` MODIFY COLUMN `approval_status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved';
-- KANNUR
ALTER TABLE `kannur_progress_reports` MODIFY COLUMN `approval_status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved';
-- MGU
ALTER TABLE `mgu_progress_reports` MODIFY COLUMN `approval_status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved';
-- OU
ALTER TABLE `ou_progress_reports` MODIFY COLUMN `approval_status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved';
-- SVU
ALTER TABLE `svu_progress_reports` MODIFY COLUMN `approval_status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved';
-- YVU
ALTER TABLE `yvu_progress_reports` MODIFY COLUMN `approval_status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved';

-- 3. Revert approval_requests.status
ALTER TABLE `approval_requests` MODIFY COLUMN `status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending';

