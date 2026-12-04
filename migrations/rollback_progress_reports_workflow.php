<?php
/**
 * Rollback Script: Revert Progress Reports Workflow & History Migration
 * 
 * Instructions:
 * To roll back this enhancement completely:
 * Run: php migrations/rollback_progress_reports_workflow.php
 */

require_once __DIR__ . '/../config.php';

try {
    echo "Starting Rollback for Progress Reports Workflow...\n";

    // 1. Drop progress_report_history table
    $pdo->exec("DROP TABLE IF EXISTS `progress_report_history`");
    echo "[✓] Dropped `progress_report_history` table.\n";

    // 2. Revert approval_status to ENUM on all 7 institute tables
    $prefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];
    foreach ($prefixes as $p) {
        $tbl = "{$p}_progress_reports";
        $chk = $pdo->query("SHOW TABLES LIKE '$tbl'");
        if (!$chk || !$chk->fetch()) continue;

        // Normalize non-standard statuses before re-applying ENUM
        $pdo->exec("UPDATE `$tbl` SET `approval_status` = 'Pending' WHERE `approval_status` NOT IN ('Pending', 'Approved', 'Rejected')");
        $pdo->exec("ALTER TABLE `$tbl` MODIFY COLUMN `approval_status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved'");
        echo "[✓] [$p] Reverted `approval_status` to ENUM('Pending','Approved','Rejected').\n";
    }

    // 3. Revert approval_requests.status
    $pdo->exec("UPDATE `approval_requests` SET `status` = 'Pending' WHERE `status` NOT IN ('Pending', 'Approved', 'Rejected')");
    $pdo->exec("ALTER TABLE `approval_requests` MODIFY COLUMN `status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending'");
    echo "[✓] Reverted `approval_requests.status` to ENUM('Pending','Approved','Rejected').\n";

    echo "Rollback completed successfully.\n";
} catch (PDOException $e) {
    echo "Rollback failed: " . $e->getMessage() . "\n";
    exit(1);
}

