<?php
require_once __DIR__ . '/../config.php';

$checks = [
    ['table' => 'announcements',  'col' => 'sort_order',      'sql' => "ALTER TABLE `announcements` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 100 AFTER `is_active`"],
    ['table' => 'gallery_albums', 'col' => 'cover_photo_id',  'sql' => "ALTER TABLE `gallery_albums` ADD COLUMN `cover_photo_id` INT NULL DEFAULT NULL AFTER `institute_prefix`"],
    ['table' => 'users',          'col' => 'last_login',      'sql' => "ALTER TABLE `users` ADD COLUMN `last_login` DATETIME NULL DEFAULT NULL AFTER `is_active`"],
    ['table' => 'team',           'col' => 'approval_status', 'sql' => "ALTER TABLE `team` ADD COLUMN `approval_status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Approved' AFTER `status`"],
];

try {
    foreach ($checks as $c) {
        $tblStmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $tblStmt->execute([$c['table']]);
        if (!$tblStmt->fetch()) {
            echo "SKIPPED {$c['table']}.{$c['col']}: table `{$c['table']}` does not exist.\n";
            continue;
        }

        $colStmt = $pdo->prepare("SHOW COLUMNS FROM `{$c['table']}` LIKE ?");
        $colStmt->execute([$c['col']]);
        if (!$colStmt->fetch()) {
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
