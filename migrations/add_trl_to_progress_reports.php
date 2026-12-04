<?php
/**
 * Migration Script: Add Technology Readiness Levels (TRLs) to Progress Reports
 * 
 * Safely adds:
 *  - `trl_level` (TINYINT UNSIGNED NULL DEFAULT NULL)
 *  - `trl_notes` (TEXT NULL DEFAULT NULL)
 * across all 7 university progress report tables without dropping or altering existing data.
 */

require_once __DIR__ . '/../config.php';

try {
    echo "Starting TRL column migration across all institute progress report tables...\n";
    $prefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];

    foreach ($prefixes as $p) {
        $tbl = "{$p}_progress_reports";

        $chk = $pdo->query("SHOW TABLES LIKE '$tbl'");
        if (!$chk || !$chk->fetch()) {
            echo "Skipping $tbl (table does not exist yet)\n";
            continue;
        }

        $cols = $pdo->query("SHOW COLUMNS FROM `$tbl`")->fetchAll(PDO::FETCH_COLUMN) ?: [];

        if (!in_array('trl_level', $cols, true)) {
            $pdo->exec("ALTER TABLE `$tbl` ADD COLUMN `trl_level` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `work_package_no`");
            echo "  [$p] Added column 'trl_level' to $tbl\n";
        } else {
            echo "  [$p] Column 'trl_level' already exists in $tbl\n";
        }

        if (!in_array('trl_notes', $cols, true)) {
            $pdo->exec("ALTER TABLE `$tbl` ADD COLUMN `trl_notes` TEXT NULL DEFAULT NULL AFTER `trl_level`");
            echo "  [$p] Added column 'trl_notes' to $tbl\n";
        } else {
            echo "  [$p] Column 'trl_notes' already exists in $tbl\n";
        }
    }

    echo "TRL migration completed successfully!\n";
} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
