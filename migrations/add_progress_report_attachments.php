<?php
/**
 * Migration Script: Add Attachments Table for Progress Reports
 * 
 * Safely creates `progress_report_attachments` table with all metadata fields:
 * - institute_prefix
 * - progress_report_id
 * - original_filename
 * - stored_filename
 * - file_path
 * - mime_type
 * - file_size
 * - uploaded_by
 * - created_at
 * - updated_at
 * 
 * Idempotent, non-destructive, and preserves all existing reports and data.
 */

require_once __DIR__ . '/../config.php';

try {
    echo "Starting progress_report_attachments table migration...\n";

    $sql = "CREATE TABLE IF NOT EXISTS `progress_report_attachments` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
    echo "Table 'progress_report_attachments' is ready.\n";

    $cols = $pdo->query("SHOW COLUMNS FROM `progress_report_attachments`")->fetchAll(PDO::FETCH_COLUMN);
    echo "Columns: " . implode(', ', $cols) . "\n";
    echo "Migration completed successfully!\n";
} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
