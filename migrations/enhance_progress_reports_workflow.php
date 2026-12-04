<?php
/**
 * Migration: Enhance Progress Reports Workflow and History
 * 
 * Safely:
 * 1. Creates `progress_report_history` table for immutable audit tracking.
 * 2. Modifies `approval_requests.status` from ENUM to VARCHAR(50).
 * 3. Modifies `approval_status` in all 7 institute progress report tables to VARCHAR(50) DEFAULT 'Draft'.
 * 4. Ensures `correction_comments`, `rejection_reason`, `reviewed_by`, and `reviewed_at` columns exist on progress reports tables.
 * 5. Migrates existing 'Pending' statuses to 'Draft' or 'Submitted' based on `is_draft` metadata.
 * 6. Seeds existing approval/rejection entries from `approval_requests` into `progress_report_history` if not already present.
 * 
 * Non-destructive, idempotent, and maintains complete PHP 7.3+ compatibility.
 */

require_once __DIR__ . '/../config.php';

try {
    echo "===============================================================\n";
    echo "Starting Progress Reports Workflow & History Migration...\n";
    echo "===============================================================\n";

    // 1. Create progress_report_history table
    $sqlHistory = "CREATE TABLE IF NOT EXISTS `progress_report_history` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sqlHistory);
    echo "[✓] Table `progress_report_history` ready.\n";

    // 2. Modify status column in approval_requests
    try {
        $pdo->exec("ALTER TABLE `approval_requests` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Pending'");
        echo "[✓] Column `approval_requests.status` modified to VARCHAR(50).\n";
    } catch (PDOException $e) {
        echo "[!] Notice on approval_requests.status: " . $e->getMessage() . "\n";
    }

    // 3. Process all 7 institute tables
    $prefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];
    $extraCols = [
        'correction_comments' => "TEXT DEFAULT NULL",
        'rejection_reason'    => "TEXT DEFAULT NULL",
        'reviewed_by'         => "VARCHAR(255) DEFAULT NULL",
        'reviewed_at'         => "DATETIME DEFAULT NULL"
    ];

    foreach ($prefixes as $p) {
        $tbl = "{$p}_progress_reports";
        $chk = $pdo->query("SHOW TABLES LIKE '$tbl'");
        if (!$chk || !$chk->fetch()) {
            echo "[-] Skipping $tbl (table not found)\n";
            continue;
        }

        // Alter approval_status to VARCHAR(50)
        try {
            $pdo->exec("ALTER TABLE `$tbl` MODIFY COLUMN `approval_status` VARCHAR(50) NOT NULL DEFAULT 'Draft'");
            echo "[✓] [$p] Modified `approval_status` to VARCHAR(50) DEFAULT 'Draft'.\n";
        } catch (PDOException $e) {
            echo "[!] [$p] Notice on approval_status: " . $e->getMessage() . "\n";
        }

        // Add additional columns if missing
        $colsStmt = $pdo->query("SHOW COLUMNS FROM `$tbl`");
        $existingCols = $colsStmt ? ($colsStmt->fetchAll(PDO::FETCH_COLUMN) ?: []) : [];

        foreach ($extraCols as $colName => $def) {
            if (!in_array($colName, $existingCols, true)) {
                $pdo->exec("ALTER TABLE `$tbl` ADD COLUMN `$colName` $def");
                echo "[✓] [$p] Added column `$colName` to `$tbl`.\n";
            }
        }

        // Safe status data alignment:
        // If approval_status is 'Pending', check progress_report_metadata.
        // If is_draft = 1, normalize to 'Draft'.
        // If is_draft = 0, normalize to 'Submitted'.
        $pendingRows = $pdo->query("SELECT id FROM `$tbl` WHERE `approval_status` = 'Pending'")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        if (!empty($pendingRows)) {
            $metaStmt = $pdo->prepare("SELECT is_draft FROM `progress_report_metadata` WHERE institute_prefix = ? AND progress_report_id = ?");
            $updStmt  = $pdo->prepare("UPDATE `$tbl` SET `approval_status` = ? WHERE id = ?");
            foreach ($pendingRows as $rId) {
                $metaStmt->execute([$p, $rId]);
                $isDraftVal = $metaStmt->fetchColumn();
                $newStatus = ($isDraftVal !== false && (int)$isDraftVal === 1) ? 'Draft' : 'Submitted';
                $updStmt->execute([$newStatus, $rId]);
                echo "    -> Aligned report #$rId status from 'Pending' to '$newStatus'.\n";
            }
        }
    }

    // 4. Backfill initial history entries from approval_requests if history table is empty
    $countHist = (int)$pdo->query("SELECT COUNT(*) FROM `progress_report_history`")->fetchColumn();
    if ($countHist === 0) {
        echo "Backfilling historical progress report entries from `approval_requests`...\n";
        $reqs = $pdo->query("
            SELECT id, institute_prefix, table_name, record_id, action_type, old_data, new_data,
                   requested_by, requested_at, status, approved_by, approved_at, rejection_reason
            FROM `approval_requests`
            WHERE module_name = 'Progress Reports'
            ORDER BY id ASC
        ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $insHist = $pdo->prepare("
            INSERT INTO `progress_report_history`
                (institute_prefix, report_id, previous_status, new_status, action_performed, user_id, user_role, username, comments, edit_summary, created_at)
            VALUES
                (:prefix, :report_id, :prev_status, :new_status, :action, :user_id, :user_role, :username, :comments, :edit_summary, :created_at)
        ");

        $insertedCount = 0;
        foreach ($reqs as $rq) {
            $prefix = $rq['institute_prefix'];
            if ((!$prefix || $prefix === 'all') && !empty($rq['table_name']) && preg_match('/^([a-z0-9]+)_progress_reports$/i', $rq['table_name'], $m)) {
                $prefix = strtolower($m[1]);
            }
            if (!$prefix || empty($rq['record_id'])) continue;

            $rId = (int)$rq['record_id'];

            // 1. Initial Submission History Row
            $insHist->execute([
                ':prefix'       => $prefix,
                ':report_id'    => $rId,
                ':prev_status'  => 'Draft',
                ':new_status'   => 'Submitted',
                ':action'       => ($rq['action_type'] === 'UPDATE' ? 'Resubmitted' : 'Submitted'),
                ':user_id'      => null,
                ':user_role'    => 'Spoke Admin',
                ':username'     => $rq['requested_by'] ?: 'Spoke Admin',
                ':comments'     => null,
                ':edit_summary' => 'Initial request logged via approval queue',
                ':created_at'   => $rq['requested_at'] ?: date('Y-m-d H:i:s')
            ]);
            $insertedCount++;

            // 2. Decision History Row if resolved
            if (!empty($rq['status']) && $rq['status'] !== 'Pending') {
                $isAppr = ($rq['status'] === 'Approved');
                $insHist->execute([
                    ':prefix'       => $prefix,
                    ':report_id'    => $rId,
                    ':prev_status'  => 'Submitted',
                    ':new_status'   => $rq['status'],
                    ':action'       => $rq['status'],
                    ':user_id'      => null,
                    ':user_role'    => 'Hub Admin',
                    ':username'     => $rq['approved_by'] ?: 'Hub Admin',
                    ':comments'     => $rq['rejection_reason'] ?: ($isAppr ? 'Approved by Hub Admin' : null),
                    ':edit_summary' => null,
                    ':created_at'   => $rq['approved_at'] ?: ($rq['requested_at'] ?: date('Y-m-d H:i:s'))
                ]);
                $insertedCount++;
            }
        }
        echo "[✓] Backfilled $insertedCount audit history entries.\n";
    }

    echo "===============================================================\n";
    echo "Progress Reports Workflow Migration completed successfully!\n";
    echo "===============================================================\n";

} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

