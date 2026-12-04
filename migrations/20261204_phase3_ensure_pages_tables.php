<?php
require_once __DIR__ . '/../admin/config/db.php';

try {
    $sql = file_get_contents(__DIR__ . '/20261204_phase3_ensure_pages_tables.sql');
    $pdo->exec($sql);

    $bannerCols = $pdo->query("SHOW COLUMNS FROM `homepage_banners`")->fetchAll(PDO::FETCH_COLUMN);
    $alterStmts = [
        'title'             => "ALTER TABLE `homepage_banners` ADD COLUMN `title` VARCHAR(255) NOT NULL DEFAULT '' AFTER `id`",
        'short_description' => "ALTER TABLE `homepage_banners` ADD COLUMN `short_description` TEXT DEFAULT NULL AFTER `title`",
        'target_url'        => "ALTER TABLE `homepage_banners` ADD COLUMN `target_url` VARCHAR(1000) DEFAULT '' AFTER `short_description`",
        'start_datetime'    => "ALTER TABLE `homepage_banners` ADD COLUMN `start_datetime` DATETIME DEFAULT NULL AFTER `target_url`",
        'end_datetime'      => "ALTER TABLE `homepage_banners` ADD COLUMN `end_datetime` DATETIME DEFAULT NULL AFTER `start_datetime`",
        'institute_prefix'  => "ALTER TABLE `homepage_banners` ADD COLUMN `institute_prefix` VARCHAR(50) NOT NULL DEFAULT 'all' AFTER `end_datetime`",
    ];
    foreach ($alterStmts as $col => $ddl) {
        if (!in_array($col, $bannerCols, true)) {
            $pdo->exec($ddl);
            echo "Added homepage_banners.$col\n";
        }
    }
    echo "Phase 3 migration complete.\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
    exit(1);
}
