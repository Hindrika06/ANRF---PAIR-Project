<?php
/**
 * Idempotent migration: import legacy /gallery/* folders into gallery_albums and gallery_photos.
 * Safe to run multiple times; skips existing albums by name and existing photos by photo_path.
 */
require_once __DIR__ . '/../config.php';

$rootDir = dirname(__DIR__);

$legacyAlbums = [
    [
        'name'        => 'Kick off Meeting and Workshop Photos',
        'folder'      => 'gallery/kickoff meeting',
        'cover_match' => null,
    ],
    [
        'name'        => 'PAIR Office Inauguration Photos',
        'folder'      => 'gallery/pair office Inaguration',
        'cover_match' => 'WhatsApp Image 2026-06-02 at 12.38.18',
    ],
    [
        'name'        => 'Osmania University Two Day National Workshop',
        'folder'      => 'gallery/osmania University two day national workshop',
        'cover_match' => null,
    ],
];

$allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

try {
    $findAlbum   = $pdo->prepare("SELECT id, cover_photo_id FROM `gallery_albums` WHERE album_name = ? LIMIT 1");
    $insertAlbum = $pdo->prepare("INSERT INTO `gallery_albums` (album_name, album_date, description, institute_prefix) VALUES (?, NULL, ?, 'all')");
    $findPhoto   = $pdo->prepare("SELECT id FROM `gallery_photos` WHERE photo_path = ? LIMIT 1");
    $insertPhoto = $pdo->prepare("INSERT INTO `gallery_photos` (album_id, photo_path, caption) VALUES (?, ?, '')");
    $setCover    = $pdo->prepare("UPDATE `gallery_albums` SET cover_photo_id = ? WHERE id = ?");

    foreach ($legacyAlbums as $entry) {
        $albumName = $entry['name'];
        $folderRel = trim($entry['folder'], '/');
        $folderAbs = $rootDir . '/' . $folderRel;

        if (!is_dir($folderAbs)) {
            echo "SKIPPED \"{$albumName}\": folder '{$folderRel}' not found.\n";
            continue;
        }

        $findAlbum->execute([$albumName]);
        $albRow = $findAlbum->fetch(PDO::FETCH_ASSOC);
        if (!$albRow) {
            $insertAlbum->execute([$albumName, 'Legacy gallery folder: ' . $folderRel]);
            $albumId = (int)$pdo->lastInsertId();
            $coverId = null;
            $albAction = 'CREATED';
        } else {
            $albumId = (int)$albRow['id'];
            $coverId = !empty($albRow['cover_photo_id']) ? (int)$albRow['cover_photo_id'] : null;
            $albAction = 'EXISTS';
        }

        $files = [];
        $entries = scandir($folderAbs) ?: [];
        foreach ($entries as $fn) {
            if ($fn === '.' || $fn === '..') continue;
            if (!is_file($folderAbs . '/' . $fn)) continue;
            $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExts, true)) {
                $files[] = $fn;
            }
        }
        natcasesort($files);
        $files = array_values($files);

        // Ensure cover_match file (e.g. PAIR Office 'WhatsApp Image 2026-06-02 at 12.38.18') is inserted first
        if (!empty($entry['cover_match'])) {
            $prioritized = [];
            $rest = [];
            foreach ($files as $fn) {
                if (strpos($fn, $entry['cover_match']) !== false) {
                    $prioritized[] = $fn;
                } else {
                    $rest[] = $fn;
                }
            }
            $files = array_merge($prioritized, $rest);
        }

        $insertedCount = 0;
        $skippedCount  = 0;
        $preferredCoverId = null;

        foreach ($files as $fn) {
            $relPath = $folderRel . '/' . $fn;
            $findPhoto->execute([$relPath]);
            $existingPhotoId = $findPhoto->fetchColumn();
            if ($existingPhotoId !== false) {
                $pid = (int)$existingPhotoId;
                $skippedCount++;
            } else {
                $insertPhoto->execute([$albumId, $relPath]);
                $pid = (int)$pdo->lastInsertId();
                $insertedCount++;
            }

            if ($preferredCoverId === null) {
                if (empty($entry['cover_match']) || strpos($fn, $entry['cover_match']) !== false) {
                    $preferredCoverId = $pid;
                }
            }
        }

        if ($preferredCoverId !== null && ($coverId === null || (!empty($entry['cover_match']) && $coverId !== $preferredCoverId))) {
            $setCover->execute([$preferredCoverId, $albumId]);
        }

        echo "{$albAction} \"{$albumName}\" (album #{$albumId}): {$insertedCount} photo(s) inserted, {$skippedCount} already existed.\n";
    }
} catch (Throwable $e) {
    error_log('[ANRF-PAIR][Migration legacy gallery] ' . $e->getMessage());
    fwrite(STDERR, "Legacy gallery migration failed: " . $e->getMessage() . "\n");
    exit(1);
}
