<?php
require_once __DIR__ . '/../config.php';

try {
    $cols = $pdo->query("SHOW COLUMNS FROM `users`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('is_active', $cols, true)) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `role`");
        echo "Added users.is_active column.\n";
    } else {
        echo "users.is_active already exists.\n";
    }
} catch (Throwable $e) {
    error_log('[ANRF-PAIR][Migration phase0] ' . $e->getMessage());
    echo "Migration error.\n";
    exit(1);
}
