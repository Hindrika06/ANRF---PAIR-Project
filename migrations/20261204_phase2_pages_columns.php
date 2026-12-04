<?php
require_once __DIR__ . '/../config.php';

$checks = [
    ['table' => 'announcements',  'col' => 'sort_order',      'sql' => "ALTER TABLE `announcements` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 100 AFTER `is_active`"],
    ['table' => 'gallery_albums', 'col' => 'cover_photo_id',  'sql' => "ALTER TABLE `gallery_albums` ADD COLUMN `cover_photo_id` INT NULL DEFAULT NULL AFTER `institute_prefix`"],
    ['table' => 'users',          'col' => 'last_login',      'sql' => "ALTER TABLE `users` ADD COLUMN `last_login` DATETIME NULL DEFAULT NULL AFTER `is_active`"],
    ['table' => 'team',           'col' => 'approval_status', 'sql' => "ALTER TABLE `team` ADD COLUMN `approval_status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Approved' AFTER `status`"],
];

try {
    $tblStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $colStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");

    foreach ($checks as $c) {
        $tblStmt->execute([$c['table']]);
        if ((int)$tblStmt->fetchColumn() === 0) {
            echo "SKIPPED {$c['table']}.{$c['col']}: table `{$c['table']}` does not exist.\n";
            continue;
        }

        $colStmt->execute([$c['table'], $c['col']]);
        if ((int)$colStmt->fetchColumn() === 0) {
            $pdo->exec($c['sql']);
            echo "ADDED {$c['table']}.{$c['col']}.\n";
        } else {
            echo "OK {$c['table']}.{$c['col']} already exists.\n";
        }
    }
} catch (Throwable $e) {
    error_log('[ANRF-PAIR][Migration phase2] ' . $e->getMessage());
    fwrite(STDERR, "Migration phase2 failed: " . $e->getMessage() . "\n");
    exit(1);
}
