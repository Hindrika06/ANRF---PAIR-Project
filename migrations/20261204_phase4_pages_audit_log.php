<?php
require_once __DIR__ . '/../config.php';

$tableSql = "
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
";

try {
    $tblStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $tblStmt->execute(['pages_audit_log']);
    $existed = ((int)$tblStmt->fetchColumn() > 0);
    $pdo->exec($tableSql);
    echo $existed ? "OK table pages_audit_log already exists.\n" : "CREATED table pages_audit_log.\n";
} catch (Throwable $e) {
    error_log('[ANRF-PAIR][Migration phase4] ' . $e->getMessage());
    fwrite(STDERR, "Migration phase4 failed: " . $e->getMessage() . "\n");
    exit(1);
}
