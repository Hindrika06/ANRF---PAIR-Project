<?php
/**
 * Idempotent migration: import the default homepage group photo (assets/img/anrf-group-banner.jpg)
 * into homepage_banners so it can be managed, reordered, or toggled in Hub Admin.
 */
require_once __DIR__ . '/../config.php';

$rootDir = dirname(__DIR__);
$relPath = 'assets/img/anrf-group-banner.jpg';

try {
    $findStmt = $pdo->prepare("SELECT id FROM `homepage_banners` WHERE image_path = ? LIMIT 1");
    $findStmt->execute([$relPath]);
    $existingId = $findStmt->fetchColumn();

    if ($existingId !== false) {
        echo "OK-already-exists: default banner #{$existingId} ({$relPath}).\n";
        exit(0);
    }

    if (!is_file($rootDir . '/' . $relPath)) {
        fwrite(STDERR, "SKIPPED: default banner file '{$relPath}' not found.\n");
        exit(1);
    }

    $insStmt = $pdo->prepare("
        INSERT INTO `homepage_banners`
            (`title`, `short_description`, `target_url`, `start_datetime`, `end_datetime`, `institute_prefix`, `image_path`, `caption`, `display_order`, `status`)
        VALUES
            (?, '', '', NULL, NULL, 'all', ?, ?, 0, 'Active')
    ");
    $insStmt->execute([
        'Default Group Photo',
        $relPath,
        'Default Group Photo',
    ]);

    echo "CREATED: banner \"Default Group Photo\" (#" . $pdo->lastInsertId() . ") from {$relPath}.\n";
} catch (Throwable $e) {
    error_log('[ANRF-PAIR][Migration default banner] ' . $e->getMessage());
    fwrite(STDERR, "Default banner migration failed: " . $e->getMessage() . "\n");
    exit(1);
}
