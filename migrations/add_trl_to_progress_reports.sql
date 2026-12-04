-- ============================================================================
-- ANRF-PAIR CMS: ADD TECHNOLOGY READINESS LEVELS (TRLs) TO PROGRESS REPORTS
-- Safe, Idempotent Column Additions across all 7 Institute Tables
-- ============================================================================

ALTER TABLE `cuk_progress_reports` 
    ADD COLUMN IF NOT EXISTS `trl_level` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `work_package_no`,
    ADD COLUMN IF NOT EXISTS `trl_notes` TEXT NULL DEFAULT NULL AFTER `trl_level`;

ALTER TABLE `kannur_progress_reports` 
    ADD COLUMN IF NOT EXISTS `trl_level` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `work_package_no`,
    ADD COLUMN IF NOT EXISTS `trl_notes` TEXT NULL DEFAULT NULL AFTER `trl_level`;

ALTER TABLE `mgu_progress_reports` 
    ADD COLUMN IF NOT EXISTS `trl_level` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `work_package_no`,
    ADD COLUMN IF NOT EXISTS `trl_notes` TEXT NULL DEFAULT NULL AFTER `trl_level`;

ALTER TABLE `ou_progress_reports` 
    ADD COLUMN IF NOT EXISTS `trl_level` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `work_package_no`,
    ADD COLUMN IF NOT EXISTS `trl_notes` TEXT NULL DEFAULT NULL AFTER `trl_level`;

ALTER TABLE `svu_progress_reports` 
    ADD COLUMN IF NOT EXISTS `trl_level` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `work_package_no`,
    ADD COLUMN IF NOT EXISTS `trl_notes` TEXT NULL DEFAULT NULL AFTER `trl_level`;

ALTER TABLE `uoh_progress_reports` 
    ADD COLUMN IF NOT EXISTS `trl_level` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `work_package_no`,
    ADD COLUMN IF NOT EXISTS `trl_notes` TEXT NULL DEFAULT NULL AFTER `trl_level`;

ALTER TABLE `yvu_progress_reports` 
    ADD COLUMN IF NOT EXISTS `trl_level` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `work_package_no`,
    ADD COLUMN IF NOT EXISTS `trl_notes` TEXT NULL DEFAULT NULL AFTER `trl_level`;
