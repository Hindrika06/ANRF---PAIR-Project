-- Phase 4: Idempotent audit log table for Pages admin modules
-- Records institute_prefix, status, and delete changes for traceability.

CREATE TABLE IF NOT EXISTS `pages_audit_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `table_name` VARCHAR(100) NOT NULL,
    `record_id` INT NOT NULL,
    `field_name` VARCHAR(100) NOT NULL,
    `old_value` TEXT DEFAULT NULL,
    `new_value` TEXT DEFAULT NULL,
    `changed_by` VARCHAR(255) NOT NULL DEFAULT '',
    `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_table_record` (`table_name`, `record_id`),
    KEY `idx_changed_at` (`changed_at`),
    KEY `idx_field_name` (`field_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
