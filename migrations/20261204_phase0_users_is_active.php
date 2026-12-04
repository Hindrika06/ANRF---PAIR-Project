<?php
require_once __DIR__ . '/../config.php';

try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'is_active'");
    $colInfo = $colStmt->fetch(PDO::FETCH_ASSOC);
    if (!$colInfo) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `role`");
        echo "Added users.is_active column.\n";
    } else {
        echo "users.is_active already exists.\n";
    }

    // Backfill any NULL values before enforcing NOT NULL DEFAULT 1
    $updated = $pdo->exec("UPDATE `users` SET `is_active` = 1 WHERE `is_active` IS NULL");
    echo "Backfilled NULL users.is_active rows: " . (int)$updated . "\n";

    // Enforce exact non-null schema even if column pre-existed as nullable
    $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1");
    echo "Verified users.is_active as TINYINT(1) NOT NULL DEFAULT 1.\n";
} catch (Throwable $e) {
    error_log('[ANRF-PAIR][Migration phase0] ' . $e->getMessage());
    echo "Migration error.\n";
    exit(1);
}
