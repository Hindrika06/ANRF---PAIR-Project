<?php
require_once __DIR__ . '/../config.php';

$tableDdls = [
    'homepage_banners' => "
        CREATE TABLE `homepage_banners` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL DEFAULT '',
            `short_description` TEXT DEFAULT NULL,
            `target_url` VARCHAR(1000) DEFAULT '',
            `start_datetime` DATETIME DEFAULT NULL,
            `end_datetime` DATETIME DEFAULT NULL,
            `institute_prefix` VARCHAR(50) NOT NULL DEFAULT 'all',
            `image_path` VARCHAR(255) NOT NULL,
            `caption` VARCHAR(500) DEFAULT '',
            `display_order` INT NOT NULL DEFAULT 10,
            `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY `idx_status_dates` (`status`, `start_datetime`, `end_datetime`),
            KEY `idx_display_order` (`display_order`),
            KEY `idx_inst_prefix` (`institute_prefix`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ",
    'announcements' => "
        CREATE TABLE `announcements` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(500) NOT NULL,
            `link` VARCHAR(500) DEFAULT '',
            `sort_order` INT NOT NULL DEFAULT 100,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ",
];

$columnChecks = [
    ['table' => 'homepage_banners', 'col' => 'title',             'sql' => "ALTER TABLE `homepage_banners` ADD COLUMN `title` VARCHAR(255) NOT NULL DEFAULT '' AFTER `id`"],
    ['table' => 'homepage_banners', 'col' => 'short_description', 'sql' => "ALTER TABLE `homepage_banners` ADD COLUMN `short_description` TEXT DEFAULT NULL AFTER `title`"],
    ['table' => 'homepage_banners', 'col' => 'target_url',        'sql' => "ALTER TABLE `homepage_banners` ADD COLUMN `target_url` VARCHAR(1000) DEFAULT '' AFTER `short_description`"],
    ['table' => 'homepage_banners', 'col' => 'start_datetime',    'sql' => "ALTER TABLE `homepage_banners` ADD COLUMN `start_datetime` DATETIME DEFAULT NULL AFTER `target_url`"],
    ['table' => 'homepage_banners', 'col' => 'end_datetime',      'sql' => "ALTER TABLE `homepage_banners` ADD COLUMN `end_datetime` DATETIME DEFAULT NULL AFTER `start_datetime`"],
    ['table' => 'homepage_banners', 'col' => 'institute_prefix',  'sql' => "ALTER TABLE `homepage_banners` ADD COLUMN `institute_prefix` VARCHAR(50) NOT NULL DEFAULT 'all' AFTER `end_datetime`"],
    ['table' => 'announcements',    'col' => 'sort_order',        'sql' => "ALTER TABLE `announcements` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 100 AFTER `link`"],
];

try {
    $tblStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $colStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");

    foreach ($tableDdls as $tbl => $createSql) {
        $tblStmt->execute([$tbl]);
        if ((int)$tblStmt->fetchColumn() === 0) {
            $pdo->exec($createSql);
            echo "CREATED table {$tbl}.\n";
        } else {
            echo "OK table {$tbl} already exists.\n";
        }
    }

    foreach ($columnChecks as $c) {
        $colStmt->execute([$c['table'], $c['col']]);
        if ((int)$colStmt->fetchColumn() === 0) {
            $pdo->exec($c['sql']);
            echo "ADDED {$c['table']}.{$c['col']}.\n";
        } else {
            echo "OK {$c['table']}.{$c['col']} already exists.\n";
        }
    }
} catch (Throwable $e) {
    error_log('[ANRF-PAIR][Migration phase3] ' . $e->getMessage());
    fwrite(STDERR, "Migration phase3 failed: " . $e->getMessage() . "\n");
    exit(1);
}
