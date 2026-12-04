<?php
/**
 * Idempotent migration: import legacy production homepage poster(s) into homepage_banners.
 * Intentionally excludes QA dummy fixtures (test_qa_dummy_poster.jpg, test_qa_master_dummy.jpg).
 */
require_once __DIR__ . '/../config.php';

$rootDir = dirname(__DIR__);

$legacyBanners = [
    [
        'image_path'       => 'uploads/slider/poster_saral_ai_workshop.jpeg',
        'title'            => 'Saral AI Workshop',
        'institute_prefix' => 'all',
        'status'           => 'Active',
        'display_order'    => 10,
    ],
];

try {
    $findStmt = $pdo->prepare("SELECT id FROM `homepage_banners` WHERE image_path = ? LIMIT 1");
    $insStmt  = $pdo->prepare("
        INSERT INTO `homepage_banners`
            (`title`, `short_description`, `target_url`, `start_datetime`, `end_datetime`, `institute_prefix`, `image_path`, `caption`, `display_order`, `status`)
        VALUES
            (?, '', '', NULL, NULL, ?, ?, ?, ?, ?)
    ");

    foreach ($legacyBanners as $b) {
        $rel = ltrim($b['image_path'], '/');
        if (!is_file($rootDir . '/' . $rel)) {
            echo "SKIPPED \"{$b['title']}\": file '{$rel}' not found.\n";
            continue;
        }
        $findStmt->execute([$rel]);
        $existingId = $findStmt->fetchColumn();
        if ($existingId !== false) {
            echo "OK banner \"{$b['title']}\" ({$rel}) already exists as #{$existingId}.\n";
            continue;
        }
        $insStmt->execute([
            $b['title'],
            $b['institute_prefix'],
            $rel,
            $b['title'],
            $b['display_order'],
            $b['status'],
        ]);
        echo "CREATED banner \"{$b['title']}\" (#" . $pdo->lastInsertId() . ") from {$rel}.\n";
    }
} catch (Throwable $e) {
    error_log('[ANRF-PAIR][Migration legacy banners] ' . $e->getMessage());
    fwrite(STDERR, "Legacy banners migration failed: " . $e->getMessage() . "\n");
    exit(1);
}
