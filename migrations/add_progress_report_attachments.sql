-- ============================================================================
-- ANRF-PAIR CMS: ADD ATTACHMENTS TABLE FOR PROGRESS REPORTS
-- Safe, Idempotent Table Creation
-- ============================================================================

CREATE TABLE IF NOT EXISTS `progress_report_attachments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `institute_prefix` VARCHAR(20) NOT NULL,
    `progress_report_id` INT NOT NULL,
    `original_filename` VARCHAR(255) NOT NULL,
    `stored_filename` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `mime_type` VARCHAR(100) NOT NULL,
    `file_size` INT UNSIGNED NOT NULL,
    `uploaded_by` VARCHAR(100) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_report` (`institute_prefix`, `progress_report_id`),
    INDEX `idx_stored_name` (`stored_filename`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
