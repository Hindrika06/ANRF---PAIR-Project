<?php
require_once 'auth_check.php';
require_once 'role_access.php';
require_once 'includes/csrf.php';
require_once 'includes/flash.php';
require_once 'includes/list_toolbar.php';
require_once 'includes/empty_state.php';
require_once 'includes/upload_helper.php';
require_once 'includes/audit_log.php';

// Auth Guard: Only Super Admin / Hub Admin can manage gallery albums
if (!isSuperAdmin()) {
    header("Location: " . buildNavUrl('dashboard.php'));
    exit();
}

$prefix = resolveAdminPrefix($_GET['prefix'] ?? null);
// Super Admin manages the complete public gallery; use the institute filter to narrow it.
if (isSuperAdmin()) { $prefix = 'all'; }
if (!isValidPrefix($prefix)) {
    die('Invalid institute configuration. Please contact admin.');
}

require_once 'config/db.php';
ensureCsrfToken();

$hasCoverCol = false;
try {
    $hasCoverCol = (bool)$pdo->query("SHOW COLUMNS FROM `gallery_albums` LIKE 'cover_photo_id'")->fetch();
} catch (Throwable $e) {
    $hasCoverCol = false;
}

$defaultInstitute = ($prefix !== 'all' && in_array($prefix, $adminAllowedPrefixes, true)) ? $prefix : 'uoh';
$error = '';
$reopenAlbumModal = false;
$formAlbumValues = [
    'edit_album_id' => '',
    'album_name' => '',
    'album_date' => '',
    'description' => '',
    'institute_prefix' => $defaultInstitute,
];

$album_id = isset($_GET['album_id']) ? (int)$_GET['album_id'] : null;
$isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');

// Enforce CSRF on all POST mutations
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        requireCsrfPost();
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
        if ($isAjax) {
            header('Content-Type: application/json', true, 403);
            echo json_encode(['ok' => false, 'error' => $error]);
            exit();
        }
    }
}

/**
 * Helper to process multi-file photo uploads for an album.
 * Returns [uploadedCount, skippedMessages[]].
 */
function processAlbumPhotoUploads(PDO $pdo, int $targetAlbumId, array $filesArray, string $caption = ''): array
{
    $uploadDir = '../uploads/gallery/';
    $uploadedCount = 0;
    $skippedReasons = [];

    if (empty($filesArray['name']) || !is_array($filesArray['name'])) {
        return [0, []];
    }

    $filesCount = count($filesArray['name']);
    for ($i = 0; $i < $filesCount; $i++) {
        $fName = (string)($filesArray['name'][$i] ?? '');
        if ($fName === '') {
            continue;
        }
        $singleFile = [
            'name'     => $fName,
            'type'     => $filesArray['type'][$i] ?? '',
            'tmp_name' => $filesArray['tmp_name'][$i] ?? '',
            'error'    => $filesArray['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $filesArray['size'][$i] ?? 0,
        ];

        $res = validateAndSaveImageUpload($singleFile, $uploadDir, 'uploads/gallery', 5 * 1024 * 1024, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
        if (!$res['ok']) {
            $skippedReasons[] = $fName . ' (' . $res['reason'] . ')';
            continue;
        }

        $stmt = $pdo->prepare("INSERT INTO `gallery_photos` (album_id, photo_path, caption) VALUES (?, ?, ?)");
        $stmt->execute([$targetAlbumId, $res['path'], $caption]);
        $uploadedCount++;
    }

    return [$uploadedCount, $skippedReasons];
}

/**
 * Only unlink uploaded gallery photos automatically; legacy /gallery/ files require explicit confirmation
 * and are never unlinked if another DB photo row still references them.
 */
function deleteGalleryPhotoFileIfConfirmed(PDO $pdo, string $rawPath, bool $confirmLegacyDelete): void
{
    $rel = ltrim(str_replace('\\', '/', trim($rawPath)), '/');
    if ($rel === '' || strpos($rel, '../') === 0 || !file_exists('../' . $rel)) {
        return;
    }
    $isUploadFile = (strpos($rel, 'uploads/gallery/') === 0);
    $isLegacyFile = (strpos($rel, 'gallery/') === 0);
    if (!$isUploadFile && !($isLegacyFile && $confirmLegacyDelete)) {
        return;
    }
    $chkStmt = $pdo->prepare("SELECT COUNT(*) FROM `gallery_photos` WHERE photo_path = ?");
    $chkStmt->execute([$rawPath]);
    if ((int)$chkStmt->fetchColumn() === 0) {
        @unlink('../' . $rel);
    }
}

// 1. HANDLE ALBUM DELETE ACTION (POST ONLY)
if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete_album') {
    try {
        $del_id = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        $confirmLegacyDelete = (($_POST['confirm_legacy_delete'] ?? '') === '1');
        if (!$del_id || $del_id <= 0) {
            $error = 'Invalid album selected for deletion.';
        } else {
            $stmtCheck = $pdo->prepare("SELECT album_name, institute_prefix FROM `gallery_albums` WHERE id = ?");
            $stmtCheck->execute([$del_id]);
            $albRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if (!$albRow) {
                $error = 'Album not found.';
            } elseif (!canEditInstitute($albRow['institute_prefix'])) {
                $error = 'Security Error: You are not authorized to delete albums belonging to ' . strtoupper($albRow['institute_prefix']);
            } else {
                $stmt = $pdo->prepare("SELECT photo_path FROM `gallery_photos` WHERE album_id = ?");
                $stmt->execute([$del_id]);
                $photosToRemove = $stmt->fetchAll();

                $stmt = $pdo->prepare("DELETE FROM `gallery_albums` WHERE id = ?");
                $stmt->execute([$del_id]);

                logPagesAudit(
                    $pdo,
                    'gallery_albums',
                    (int)$del_id,
                    'DELETE',
                    json_encode([
                        'album_name' => $albRow['album_name'] ?? '',
                        'institute_prefix' => $albRow['institute_prefix'] ?? '',
                        'deleted_photos' => count($photosToRemove),
                    ], JSON_UNESCAPED_UNICODE),
                    null
                );

                foreach ($photosToRemove as $ph) {
                    if (!empty($ph['photo_path'])) {
                        deleteGalleryPhotoFileIfConfirmed($pdo, (string)$ph['photo_path'], $confirmLegacyDelete);
                    }
                }
                $cnt = count($photosToRemove);
                $albTitle = $albRow['album_name'] ?? ('Album #' . $del_id);
                setFlash('success', "Album \"{$albTitle}\" and its {$cnt} photo(s) deleted.");
                adminRedirect(['album_id' => ($album_id === $del_id) ? null : $album_id]);
            }
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'album_delete', 'Failed to delete the album. Please try again.');
    }
}

// 2. HANDLE SINGLE PHOTO DELETE (POST ONLY)
if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete_photo') {
    try {
        $del_photo_id = filter_var($_POST['delete_id'] ?? $_POST['photo_id'] ?? null, FILTER_VALIDATE_INT);
        $confirmLegacyDelete = (($_POST['confirm_legacy_delete'] ?? '') === '1');
        if (!$del_photo_id || $del_photo_id <= 0) {
            $error = 'Invalid photo selected for deletion.';
        } else {
            $coverSel = $hasCoverCol ? ', a.cover_photo_id' : ', NULL AS cover_photo_id';
            $stmtCheck = $pdo->prepare("SELECT p.album_id, p.photo_path, a.institute_prefix{$coverSel} FROM `gallery_photos` p JOIN `gallery_albums` a ON p.album_id = a.id WHERE p.id = ?");
            $stmtCheck->execute([$del_photo_id]);
            $photoRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if (!$photoRow) {
                $error = 'Photo not found.';
            } elseif (!canEditInstitute($photoRow['institute_prefix'])) {
                $error = 'Security Error: You are not authorized to delete photos from this album.';
            } else {
                if ($hasCoverCol && (int)$photoRow['cover_photo_id'] === $del_photo_id) {
                    $pdo->prepare("UPDATE `gallery_albums` SET cover_photo_id = NULL WHERE id = ?")->execute([$photoRow['album_id']]);
                }
                $pdo->prepare("DELETE FROM `gallery_photos` WHERE id = ?")->execute([$del_photo_id]);
                logPagesAudit(
                    $pdo,
                    'gallery_photos',
                    (int)$del_photo_id,
                    'DELETE',
                    json_encode([
                        'album_id' => (int)$photoRow['album_id'],
                        'photo_path' => $photoRow['photo_path'] ?? '',
                    ], JSON_UNESCAPED_UNICODE),
                    null
                );
                if (!empty($photoRow['photo_path'])) {
                    deleteGalleryPhotoFileIfConfirmed($pdo, (string)$photoRow['photo_path'], $confirmLegacyDelete);
                }
                setFlash('success', 'Photo deleted from album.');
                adminRedirect(['album_id' => $photoRow['album_id']]);
            }
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'photo_delete', 'Failed to delete the photo. Please try again.');
    }
}

// 2b. HANDLE BULK PHOTO DELETE (POST ONLY)
if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete_photos_bulk') {
    try {
        $rawIds = $_POST['photo_ids'] ?? [];
        $confirmLegacyDelete = (($_POST['confirm_legacy_delete'] ?? '') === '1');
        if (is_string($rawIds)) {
            $rawIds = array_filter(explode(',', $rawIds));
        }
        $photoIds = array_values(array_unique(array_filter(array_map('intval', (array)$rawIds), function ($v) { return $v > 0; })));
        if (!$album_id || empty($photoIds)) {
            $error = 'Please select at least one photo to delete.';
        } else {
            $placeholders = implode(',', array_fill(0, count($photoIds), '?'));
            $coverSel = $hasCoverCol ? ', a.cover_photo_id' : ', NULL AS cover_photo_id';
            $stmtFetch = $pdo->prepare("SELECT p.id, p.photo_path, a.institute_prefix{$coverSel} FROM `gallery_photos` p JOIN `gallery_albums` a ON p.album_id = a.id WHERE p.album_id = ? AND p.id IN ($placeholders)");
            $stmtFetch->execute(array_merge([$album_id], $photoIds));
            $rows = $stmtFetch->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                $error = 'No matching photos found.';
            } elseif (!canEditInstitute($rows[0]['institute_prefix'])) {
                $error = 'Security Error: Not authorized for this institute.';
            } else {
                $coverCleared = false;
                $deletedIds = [];
                foreach ($rows as $r) {
                    if ($hasCoverCol && (int)$r['cover_photo_id'] === (int)$r['id']) {
                        $coverCleared = true;
                    }
                    $deletedIds[] = (int)$r['id'];
                }
                if ($hasCoverCol && $coverCleared) {
                    $pdo->prepare("UPDATE `gallery_albums` SET cover_photo_id = NULL WHERE id = ?")->execute([$album_id]);
                }
                $delPlaceholders = implode(',', array_fill(0, count($deletedIds), '?'));
                $pdo->prepare("DELETE FROM `gallery_photos` WHERE album_id = ? AND id IN ($delPlaceholders)")->execute(array_merge([$album_id], $deletedIds));
                foreach ($rows as $r) {
                    logPagesAudit(
                        $pdo,
                        'gallery_photos',
                        (int)$r['id'],
                        'DELETE',
                        json_encode([
                            'album_id' => (int)$album_id,
                            'photo_path' => $r['photo_path'] ?? '',
                        ], JSON_UNESCAPED_UNICODE),
                        null
                    );
                    if (!empty($r['photo_path'])) {
                        deleteGalleryPhotoFileIfConfirmed($pdo, (string)$r['photo_path'], $confirmLegacyDelete);
                    }
                }
                setFlash('success', count($deletedIds) . ' selected photo(s) deleted.');
                adminRedirect(['album_id' => $album_id]);
            }
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'photo_bulk_delete', 'Failed to delete selected photos.');
    }
}

// 2c. HANDLE SET AS COVER PHOTO (POST ONLY)
if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'set_cover') {
    try {
        if (!$hasCoverCol) {
            $error = 'Album cover selection requires the cover_photo_id column migration.';
        } else {
            $coverPhotoId = filter_var($_POST['photo_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$album_id || !$coverPhotoId) {
                $error = 'Invalid photo selected for cover.';
            } else {
                $stmtCheck = $pdo->prepare("SELECT p.id, a.institute_prefix FROM `gallery_photos` p JOIN `gallery_albums` a ON p.album_id = a.id WHERE p.id = ? AND p.album_id = ?");
                $stmtCheck->execute([$coverPhotoId, $album_id]);
                $row = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                if (!$row) {
                    $error = 'Photo does not belong to this album.';
                } elseif (!canEditInstitute($row['institute_prefix'])) {
                    $error = 'Not authorized to update this album.';
                } else {
                    $pdo->prepare("UPDATE `gallery_albums` SET cover_photo_id = ? WHERE id = ?")->execute([$coverPhotoId, $album_id]);
                    setFlash('success', 'Album cover photo updated.');
                    adminRedirect(['album_id' => $album_id]);
                }
            }
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'set_cover', 'Could not update cover photo.');
    }
}

// 2d. HANDLE PER-PHOTO CAPTION UPDATE (POST ONLY)
if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'update_caption') {
    try {
        $capPhotoId = filter_var($_POST['photo_id'] ?? null, FILTER_VALIDATE_INT);
        $newCaption = trim((string)($_POST['caption'] ?? ''));
        if (!$album_id || !$capPhotoId) {
            $error = 'Invalid photo selected.';
        } else {
            $stmtCheck = $pdo->prepare("SELECT p.id, a.institute_prefix FROM `gallery_photos` p JOIN `gallery_albums` a ON p.album_id = a.id WHERE p.id = ? AND p.album_id = ?");
            $stmtCheck->execute([$capPhotoId, $album_id]);
            $row = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $error = 'Photo not found in this album.';
            } elseif (!canEditInstitute($row['institute_prefix'])) {
                $error = 'Not authorized to update captions in this album.';
            } else {
                $pdo->prepare("UPDATE `gallery_photos` SET caption = ? WHERE id = ?")->execute([$newCaption, $capPhotoId]);
                setFlash('success', 'Photo caption saved.');
                adminRedirect(['album_id' => $album_id]);
            }
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'update_caption', 'Could not save caption.');
    }
}

// 3. HANDLE ALBUM SUBMISSIONS (ONE-STEP CREATE WITH PHOTOS OR UPDATE)
if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['form_type'] ?? '') === 'album') {
    $edit_album_id_raw = trim($_POST['edit_album_id'] ?? '');
    $edit_album_id = !empty($edit_album_id_raw) ? (int)$edit_album_id_raw : null;
    $formAlbumValues = [
        'edit_album_id'    => $edit_album_id_raw,
        'album_name'       => trim($_POST['album_name'] ?? ''),
        'album_date'       => trim($_POST['album_date'] ?? ''),
        'description'      => trim($_POST['description'] ?? ''),
        'institute_prefix' => trim((string)($_POST['institute_prefix'] ?? ($edit_album_id ? '' : $defaultInstitute))),
    ];
    try {
        $album_name    = $formAlbumValues['album_name'];
        $album_date    = $formAlbumValues['album_date'];
        $description   = $formAlbumValues['description'];
        $validAlbumPrefixes = array_merge(['all'], $adminAllowedPrefixes);

        if ($album_name === '') {
            throw new RuntimeException('Album Name is required.');
        }

        if ($edit_album_id) {
            $stmtCheck = $pdo->prepare("SELECT id, album_name, institute_prefix FROM `gallery_albums` WHERE id = ?");
            $stmtCheck->execute([$edit_album_id]);
            $existingAlbum = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if (!$existingAlbum) {
                throw new RuntimeException('Album not found.');
            }
            $albPfx = strtolower(trim((string)($existingAlbum['institute_prefix'] ?? '')));
            if ($albPfx === '') {
                $albPfx = 'all';
            }
            if (!canEditInstitute($albPfx)) {
                throw new RuntimeException('Security Error: You are not authorized to edit albums belonging to ' . strtoupper($albPfx));
            }

            // On EDIT: use submitted institute_prefix pre-filled from record, or keep existing DB value if omitted
            $targetInst = strtolower((string)resolveEditFieldFromPost($_POST, 'institute_prefix', $albPfx));
            $formAlbumValues['institute_prefix'] = $targetInst;

            if (!in_array($targetInst, $validAlbumPrefixes, true)) {
                throw new RuntimeException('Please select a valid institute for this album.');
            }
            if (!canEditInstitute($targetInst)) {
                throw new RuntimeException('Security Error: You are not authorized to manage albums for ' . strtoupper($targetInst));
            }

            $stmt = $pdo->prepare("UPDATE `gallery_albums` SET album_name = :name, album_date = :date, description = :desc, institute_prefix = :inst WHERE id = :id");
            $stmt->execute([
                ':name' => $album_name,
                ':date' => $album_date ?: null,
                ':desc' => $description,
                ':inst' => $targetInst,
                ':id'   => $edit_album_id,
            ]);
            logPagesFieldChanges(
                $pdo,
                'gallery_albums',
                (int)$edit_album_id,
                ['institute_prefix' => $albPfx],
                ['institute_prefix' => $targetInst],
                ['institute_prefix']
            );
            setFlash('success', "Album \"{$album_name}\" updated.");
            $redir = buildNavUrl('gallery_albums_management.php?album_id=' . $edit_album_id);
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['ok' => true, 'redirectUrl' => $redir]);
                exit();
            }
            adminRedirect(['album_id' => $edit_album_id]);
        } else {
            $targetInst = strtolower($formAlbumValues['institute_prefix'] !== '' ? $formAlbumValues['institute_prefix'] : $defaultInstitute);
            $formAlbumValues['institute_prefix'] = $targetInst;
            if (!in_array($targetInst, $validAlbumPrefixes, true)) {
                throw new RuntimeException('Please select a valid institute for this album.');
            }
            if (!canEditInstitute($targetInst)) {
                throw new RuntimeException('Security Error: You are not authorized to manage albums for ' . strtoupper($targetInst));
            }

            $stmt = $pdo->prepare("INSERT INTO `gallery_albums` (album_name, album_date, description, institute_prefix) VALUES (:name, :date, :desc, :prefix)");
            $stmt->execute([
                ':name'   => $album_name,
                ':date'   => $album_date ?: null,
                ':desc'   => $description,
                ':prefix' => $targetInst,
            ]);
            $newAlbumId = (int)$pdo->lastInsertId();

            $uploadedCount = 0;
            $skippedReasons = [];
            if (!empty($_FILES['photos']['name'][0])) {
                [$uploadedCount, $skippedReasons] = processAlbumPhotoUploads($pdo, $newAlbumId, $_FILES['photos'], '');
                if ($hasCoverCol && $uploadedCount > 0) {
                    // Automatically set the first uploaded photo as initial cover
                    $firstPhotoId = (int)$pdo->query("SELECT id FROM `gallery_photos` WHERE album_id = " . $newAlbumId . " ORDER BY id ASC LIMIT 1")->fetchColumn();
                    if ($firstPhotoId > 0) {
                        $pdo->prepare("UPDATE `gallery_albums` SET cover_photo_id = ? WHERE id = ?")->execute([$firstPhotoId, $newAlbumId]);
                    }
                }
            }

            $msg = "Album \"{$album_name}\" created";
            if ($uploadedCount > 0 || !empty($skippedReasons)) {
                $msg .= " ({$uploadedCount} uploaded";
                if (!empty($skippedReasons)) {
                    $msg .= ", " . count($skippedReasons) . " skipped: " . implode('; ', $skippedReasons);
                }
                $msg .= ")";
            }
            setFlash(!empty($skippedReasons) ? 'warning' : 'success', $msg . '.');
            $redir = buildNavUrl('gallery_albums_management.php?album_id=' . $newAlbumId);
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['ok' => true, 'redirectUrl' => $redir]);
                exit();
            }
            adminRedirect(['album_id' => $newAlbumId]);
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'album_save', 'Could not save the album. Please try again.');
        $reopenAlbumModal = true;
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
        $reopenAlbumModal = true;
    }
    if ($isAjax && $error !== '') {
        header('Content-Type: application/json', true, 400);
        echo json_encode(['ok' => false, 'error' => $error]);
        exit();
    }
}

// 4. HANDLE STANDALONE PHOTO UPLOAD SUBMISSIONS INTO EXISTING ALBUM
if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['form_type'] ?? '') === 'photos') {
    try {
        $caption = trim($_POST['caption'] ?? '');
        if (!$album_id) {
            throw new RuntimeException('No active album selected.');
        }
        $coverSelSingle = $hasCoverCol ? ', cover_photo_id' : ', NULL AS cover_photo_id';
        $stmtCheck = $pdo->prepare("SELECT institute_prefix{$coverSelSingle} FROM `gallery_albums` WHERE id = ?");
        $stmtCheck->execute([$album_id]);
        $albRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$albRow) {
            throw new RuntimeException('Selected album does not exist.');
        }
        if (!canEditInstitute($albRow['institute_prefix'])) {
            throw new RuntimeException('Security Error: You are not authorized to upload photos to this album.');
        }
        if (empty($_FILES['photos']['name'][0])) {
            throw new RuntimeException("Please select at least one photo to upload.");
        }

        [$uploadedCount, $skippedReasons] = processAlbumPhotoUploads($pdo, $album_id, $_FILES['photos'], $caption);
        if ($uploadedCount === 0) {
            $detail = !empty($skippedReasons) ? implode('; ', $skippedReasons) : 'Allowed formats: JPG, JPEG, PNG, WEBP, GIF (max 5 MB each).';
            throw new RuntimeException("No valid photos were uploaded. Skipped: {$detail}");
        }

        if ($hasCoverCol && empty($albRow['cover_photo_id'])) {
            $firstPhotoId = (int)$pdo->query("SELECT id FROM `gallery_photos` WHERE album_id = " . (int)$album_id . " ORDER BY id ASC LIMIT 1")->fetchColumn();
            if ($firstPhotoId > 0) {
                $pdo->prepare("UPDATE `gallery_albums` SET cover_photo_id = ? WHERE id = ?")->execute([$firstPhotoId, $album_id]);
            }
        }

        $skipMsg = !empty($skippedReasons)
            ? ', ' . count($skippedReasons) . ' skipped (' . implode('; ', $skippedReasons) . ')'
            : '';
        setFlash(!empty($skippedReasons) ? 'warning' : 'success', "{$uploadedCount} uploaded{$skipMsg}.");
        $redir = buildNavUrl('gallery_albums_management.php?album_id=' . $album_id);
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'redirectUrl' => $redir]);
            exit();
        }
        adminRedirect(['album_id' => $album_id]);
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'photo_upload', 'Could not save uploaded photos. Please try again.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
    if ($isAjax && $error !== '') {
        header('Content-Type: application/json', true, 400);
        echo json_encode(['ok' => false, 'error' => $error]);
        exit();
    }
}

// Filters & Server-side Pagination for Albums (shows ALL albums by default, including legacy/undated)
$search = trim($_GET['search'] ?? '');
$filterInst = ($prefix === 'all') ? trim($_GET['inst'] ?? '') : '';
$filterYear = trim($_GET['year'] ?? '');
$isFiltered = ($search !== '' || $filterInst !== '' || $filterYear !== '');
$pg = getPaginationState(10);

$availableYears = [];
try {
    $availableYears = $pdo->query("SELECT DISTINCT YEAR(album_date) AS yr FROM `gallery_albums` WHERE album_date IS NOT NULL AND album_date != '0000-00-00' ORDER BY yr DESC")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log('album_years_fetch: ' . $e->getMessage());
}

$albums = [];
$total_albums = 0;
$total_pages = 1;
$page = $pg['page'];
$normalizedPrefix = strtolower(trim($prefix));
try {
    $where = [];
    $binds = [];
    if ($normalizedPrefix === 'all') {
        if ($filterInst !== '') {
            $where[] = "LOWER(TRIM(COALESCE(a.institute_prefix, ''))) = :inst";
            $binds[':inst'] = strtolower($filterInst);
        }
    } else {
        $where[] = "LOWER(TRIM(COALESCE(a.institute_prefix, ''))) IN (:prefix, 'all', '')";
        $binds[':prefix'] = $normalizedPrefix;
    }
    if ($filterYear === 'none') {
        $where[] = "(a.album_date IS NULL OR a.album_date = '0000-00-00')";
    } elseif (preg_match('/^\d{4}$/', $filterYear)) {
        $where[] = "YEAR(a.album_date) = :album_year";
        $binds[':album_year'] = (int)$filterYear;
    }
    if ($search !== '') {
        $where[] = "(a.album_name LIKE :search1 OR a.description LIKE :search2)";
        $binds[':search1'] = '%' . $search . '%';
        $binds[':search2'] = '%' . $search . '%';
    }
    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM `gallery_albums` a $whereSql");
    $cntStmt->execute($binds);
    $total_albums = (int)$cntStmt->fetchColumn();
    $total_pages = max(1, (int)ceil($total_albums / $pg['per_page']));
    $page = min($pg['page'], $total_pages);
    $offset = ($page - 1) * $pg['per_page'];

    $coverSelectExpr = $hasCoverCol
        ? "COALESCE(
                   (SELECT cp.photo_path FROM `gallery_photos` cp WHERE cp.id = a.cover_photo_id LIMIT 1),
                   (SELECT fp.photo_path FROM `gallery_photos` fp WHERE fp.album_id = a.id ORDER BY fp.id DESC LIMIT 1)
               )"
        : "(SELECT fp.photo_path FROM `gallery_photos` fp WHERE fp.album_id = a.id ORDER BY fp.id DESC LIMIT 1)";

    $stmt = $pdo->prepare("
        SELECT a.*,
               (SELECT COUNT(*) FROM `gallery_photos` p WHERE p.album_id = a.id) AS photo_count,
               (SELECT COUNT(*) FROM `gallery_photos` lp WHERE lp.album_id = a.id AND lp.photo_path LIKE 'gallery/%') AS legacy_photo_count,
               {$coverSelectExpr} AS cover_photo_path
        FROM `gallery_albums` a
        $whereSql
        ORDER BY (a.album_date IS NULL OR a.album_date = '0000-00-00') ASC, a.album_date DESC, a.id DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', $pg['per_page'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    foreach ($binds as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $albums = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = $error !== '' ? $error : logAndFriendlyDbError($e, 'albums_fetch', 'Failed to load gallery albums.');
}

// Fetch photos if an album is selected
$activeAlbum = null;
$photos = [];
if ($album_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM `gallery_albums` WHERE id = ?");
        $stmt->execute([$album_id]);
        $candidateAlbum = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($candidateAlbum) {
            $candPrefix = strtolower(trim((string)($candidateAlbum['institute_prefix'] ?? '')));
            if ($normalizedPrefix === 'all' || in_array($candPrefix, [$normalizedPrefix, 'all', ''], true)) {
                $activeAlbum = $candidateAlbum;
                $stmt = $pdo->prepare("SELECT * FROM `gallery_photos` WHERE album_id = ? ORDER BY id DESC");
                $stmt->execute([$album_id]);
                $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    } catch (PDOException $e) {
        $error = $error !== '' ? $error : logAndFriendlyDbError($e, 'album_detail_fetch', 'Failed to load album details.');
    }
}

function buildSafePhotoSrc(?string $rawPath): array {
    $rawPhotoPath = str_replace('\\', '/', trim((string)$rawPath));
    $relPhotoPath = ltrim($rawPhotoPath, '/');
    if (strpos($relPhotoPath, '../') === 0) {
        $relPhotoPath = substr($relPhotoPath, 3);
    }
    $encodedPhotoParts = array_map('rawurlencode', explode('/', $relPhotoPath));
    $photoSrc = '../' . implode('/', $encodedPhotoParts);
    $photoExists = ($relPhotoPath !== '' && file_exists(__DIR__ . '/../' . $relPhotoPath));
    return [$photoSrc, $photoExists];
}
?>
<?php include 'nav_header.php'; ?>
<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php include 'loader.php'; ?>

<div id="main-wrapper">
    <div class="content-body default-height">
        <div class="container-fluid">

            <?php include 'institute_banner.php'; ?>

            <?php
            renderPagesHeader(
                'Gallery Albums',
                'Create photo albums for workshops and events, upload photos in one step, and choose album covers.'
            );
            renderFlashMessages($error);
            ?>

            <?php if ($album_id && $activeAlbum): ?>
                <!-- ── ACTIVE ALBUM PHOTO MANAGER ── -->
                <div class="card pages-card mb-4">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <a href="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-cancel-blue mb-2">
                                <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Back to All Albums
                            </a>
                            <h2 class="h5 fw-bold mb-1" style="color: #024283;">
                                <?= htmlspecialchars($activeAlbum['album_name']) ?>
                                <span class="badge ms-2" style="background-color: #024283; color: #ffffff;"><?= htmlspecialchars(getInstituteLabel($activeAlbum['institute_prefix'] ?? 'uoh')) ?></span>
                            </h2>
                            <p class="small mb-0" style="color: #000000;">
                                <?= !empty($activeAlbum['album_date']) ? date('M d, Y', strtotime($activeAlbum['album_date'])) . ' &middot; ' : '' ?>
                                <?= htmlspecialchars($activeAlbum['description'] ?: 'No description provided.') ?>
                            </p>
                        </div>
                        <div class="pages-row-actions">
                            <?php
                            $activeAlbJson = htmlspecialchars(json_encode($activeAlbum, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                            $activeLegacyCount = 0;
                            foreach ($photos as $pChk) {
                                if (strpos(ltrim(str_replace('\\', '/', (string)($pChk['photo_path'] ?? '')), '/'), 'gallery/') === 0) {
                                    $activeLegacyCount++;
                                }
                            }
                            $activeDeleteMsg = $activeLegacyCount > 0
                                ? "Delete album \"{$activeAlbum['album_name']}\" and its " . count($photos) . " photo(s) from the database? Check the box below only if you also want to delete original legacy files in /gallery/."
                                : "Delete album \"{$activeAlbum['album_name']}\" and its " . count($photos) . " photo(s)? This cannot be undone.";
                            ?>
                            <button type="button" class="btn btn-sm btn-warning" onclick="openEditAlbumModal(<?= $activeAlbJson ?>)">
                                <i class="fa-solid fa-pencil me-1" aria-hidden="true"></i> Edit Album
                            </button>
                            <button type="button" class="btn btn-sm btn-danger js-pages-delete"
                                    data-id="<?= (int)$activeAlbum['id'] ?>"
                                    data-action-name="delete_album"
                                    data-item-name="<?= htmlspecialchars($activeAlbum['album_name']) ?>"
                                    data-delete-message="<?= htmlspecialchars($activeDeleteMsg, ENT_QUOTES, 'UTF-8') ?>"
                                    data-has-legacy="<?= $activeLegacyCount > 0 ? '1' : '0' ?>"
                                    data-form-action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php')) ?>">
                                <i class="fa-solid fa-trash me-1" aria-hidden="true"></i> Delete Album
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        <!-- Drag & Drop Multi-file Photo Uploader -->
                        <form method="POST" id="albumPhotoUploadForm" action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php?album_id=' . $album_id), ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data" class="mb-4 bg-white p-3 rounded border" style="border-color: #024283 !important;" data-pages-validate="true" novalidate>
                            <?= csrfHiddenInput() ?>
                            <input type="hidden" name="form_type" value="photos">
                            <div class="pages-dropzone mb-3" id="albumDetailDropzone" tabindex="0" role="button" aria-label="Drop photos here or click to browse">
                                <i class="fa-solid fa-cloud-arrow-up fs-2 text-primary mb-2" aria-hidden="true"></i>
                                <div class="fw-semibold" style="color: #000000;">Drag &amp; drop photos here, or click to browse</div>
                                <small style="color: #000000;">Supports JPG, PNG, WEBP, GIF &middot; Max 5 MB per photo</small>
                                <input type="file" id="albumDetailPhotosInput" name="photos[]" class="d-none" multiple accept="image/*" required>
                            </div>
                            <div id="albumDetailPreviewGrid" class="pages-upload-preview-grid mb-3 d-none"></div>
                            <div class="row g-2 align-items-end">
                                <div class="col-md-8">
                                    <label for="albumPhotoCaption" class="form-label fw-semibold small mb-1">Default Caption for Uploaded Photos (Optional)</label>
                                    <input type="text" id="albumPhotoCaption" name="caption" class="form-control form-control-sm" placeholder="e.g. Inaugural session">
                                </div>
                                <div class="col-md-4 d-grid">
                                    <button type="submit" class="btn btn-pages-primary btn-sm" id="albumDetailUploadBtn" data-loading-text="Uploading...">
                                        <i class="fa-solid fa-upload me-1" aria-hidden="true"></i> Upload Selected Photos
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- Photo Grid Header + Multi-select Delete -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h3 class="h6 fw-bold mb-0 text-dark">Uploaded Photos (<?= count($photos) ?>)</h3>
                            <?php if (!empty($photos)): ?>
                            <div class="d-flex align-items-center gap-2">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="selectAllPhotosCb">
                                    <label class="form-check-label small fw-semibold" for="selectAllPhotosCb">Select all</label>
                                </div>
                                <button type="button" class="btn btn-sm btn-danger d-none" id="bulkDeletePhotosBtn">
                                    <i class="fa-solid fa-trash me-1" aria-hidden="true"></i> Delete Selected (<span id="bulkDeleteCount">0</span>)
                                </button>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if (empty($photos)): ?>
                            <?php renderEmptyState(
                                'fa-regular fa-images',
                                'No photos in this album yet',
                                'Drag and drop images above to populate this album.'
                            ); ?>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($photos as $p):
                                    $pId = (int)$p['id'];
                                    [$photoSrc, $photoExists] = buildSafePhotoSrc($p['photo_path'] ?? '');
                                    $isCover = ((int)($activeAlbum['cover_photo_id'] ?? 0) === $pId);
                                ?>
                                    <div class="col-sm-6 col-md-4 col-lg-3">
                                        <div class="card h-100 border p-2 position-relative <?= $isCover ? 'border-primary shadow-sm' : '' ?>">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input photo-select-cb" type="checkbox" value="<?= $pId ?>" id="photoCb_<?= $pId ?>" aria-label="Select photo">
                                                    <label class="form-check-label small" style="color: #000000;" for="photoCb_<?= $pId ?>">Select</label>
                                                </div>
                                                <?php if ($isCover): ?>
                                                    <span class="badge bg-primary"><i class="fa-solid fa-star me-1" aria-hidden="true"></i>Cover</span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($photoExists): ?>
                                                <a href="<?= htmlspecialchars($photoSrc, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                                    <img src="<?= htmlspecialchars($photoSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($p['caption'] ?: 'Album photo') ?>" style="width: 100%; height: 150px; object-fit: cover; border-radius: 6px;">
                                                </a>
                                            <?php else: ?>
                                                <div class="d-flex flex-column align-items-center justify-content-center bg-white rounded border" style="height: 150px; color: #000000; border-color: #024283 !important;">
                                                    <i class="fa-regular fa-image fs-3 mb-1" style="color: #024283;" aria-hidden="true"></i>
                                                    <small style="color: #000000;">Image unavailable</small>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Per-photo caption edit -->
                                            <form method="POST" action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php?album_id=' . $album_id), ENT_QUOTES, 'UTF-8') ?>" class="mt-2 d-flex gap-1">
                                                <?= csrfHiddenInput() ?>
                                                <input type="hidden" name="action" value="update_caption">
                                                <input type="hidden" name="photo_id" value="<?= $pId ?>">
                                                <input type="text" name="caption" class="form-control form-control-sm" value="<?= htmlspecialchars($p['caption'] ?? '') ?>" placeholder="Add caption..." aria-label="Photo caption">
                                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Save caption" aria-label="Save caption">
                                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                                </button>
                                            </form>

                                            <!-- Cover + Delete actions -->
                                            <div class="d-flex justify-content-between align-items-center gap-1 mt-2 pt-2 border-top">
                                                <?php if (!$isCover): ?>
                                                <form method="POST" action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php?album_id=' . $album_id), ENT_QUOTES, 'UTF-8') ?>" class="m-0">
                                                    <?= csrfHiddenInput() ?>
                                                    <input type="hidden" name="action" value="set_cover">
                                                    <input type="hidden" name="photo_id" value="<?= $pId ?>">
                                                    <button type="submit" class="btn btn-sm btn-cancel-blue py-0 px-2" style="font-size: 11px;">
                                                        <i class="fa-regular fa-star me-1" aria-hidden="true"></i>Set as cover
                                                    </button>
                                                </form>
                                                <?php else: ?>
                                                    <span class="small text-primary fw-semibold">Cover Photo</span>
                                                <?php endif; ?>

                                                <?php $isLegacyPhoto = (strpos(ltrim(str_replace('\\', '/', (string)($p['photo_path'] ?? '')), '/'), 'gallery/') === 0); ?>
                                                <button type="button" class="btn btn-action-icon btn-action-delete js-pages-delete"
                                                        data-id="<?= $pId ?>"
                                                        data-action-name="delete_photo"
                                                        data-item-name="<?= htmlspecialchars($p['caption'] ?: 'this photo') ?>"
                                                        data-has-legacy="<?= $isLegacyPhoto ? '1' : '0' ?>"
                                                        data-form-action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php?album_id=' . $album_id)) ?>"
                                                        data-bs-toggle="tooltip" title="Delete photo" aria-label="Delete photo">
                                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Hidden Bulk Delete Form -->
                            <form method="POST" id="bulkDeletePhotosForm" action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php?album_id=' . $album_id), ENT_QUOTES, 'UTF-8') ?>" class="d-none">
                                <?= csrfHiddenInput() ?>
                                <input type="hidden" name="action" value="delete_photos_bulk">
                                <input type="hidden" name="photo_ids" id="bulkDeletePhotoIdsInput" value="">
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ── ALBUMS CARD GRID ── -->
            <div class="card pages-card">
                <?php
                $addAlbumBtn = '<button type="button" class="btn btn-sm btn-pages-primary" onclick="openAddAlbumModal()"><i class="fa-solid fa-plus" aria-hidden="true"></i> New Album</button>';
                $albumFilters = [];
                if ($prefix === 'all') {
                    $instOpts = ['' => 'All Institutes'];
                    foreach ($adminAllowedPrefixes as $ap) {
                        $instOpts[$ap] = getInstituteLabel($ap);
                    }
                    $albumFilters[] = [
                        'name' => 'inst',
                        'label' => 'Institute',
                        'value' => $filterInst,
                        'options' => $instOpts,
                    ];
                }
                $yearOpts = ['' => 'All Years'];
                foreach ($availableYears as $yr) {
                    $yearOpts[(string)$yr] = (string)$yr;
                }
                $yearOpts['none'] = 'No Date (Legacy)';
                $albumFilters[] = [
                    'name' => 'year',
                    'label' => 'Year',
                    'value' => $filterYear,
                    'options' => $yearOpts,
                ];
                renderListToolbar([
                    'action' => 'gallery_albums_management.php',
                    'search' => $search,
                    'search_placeholder' => 'Search albums...',
                    'filters' => $albumFilters,
                    'per_page' => $pg['per_page'],
                    'add_button_html' => $addAlbumBtn,
                    'clear_url' => buildNavUrl('gallery_albums_management.php'),
                    'extra_hidden' => $album_id ? ['album_id' => $album_id] : [],
                ]);
                ?>
                <div class="card-body">
                    <?php if (empty($albums)): ?>
                        <?php renderEmptyState(
                            'fa-solid fa-images',
                            'No gallery albums yet',
                            'Create an album and upload photos in a single step.',
                            $addAlbumBtn,
                            $isFiltered,
                            buildNavUrl('gallery_albums_management.php')
                        ); ?>
                    <?php else: ?>
                        <div class="album-card-grid">
                            <?php foreach ($albums as $al):
                                $alId = (int)$al['id'];
                                $alCount = (int)($al['photo_count'] ?? 0);
                                $alLegacyCount = (int)($al['legacy_photo_count'] ?? 0);
                                $hasDate = ($al['album_date'] && strpos($al['album_date'], '0000-00-00') !== 0);
                                $isLegacyAlbum = (!$hasDate || $alLegacyCount > 0);
                                $alSelectUrl = buildNavUrl('gallery_albums_management.php?album_id=' . $alId);
                                $alJson = htmlspecialchars(json_encode($al, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                [$coverSrc, $coverExists] = buildSafePhotoSrc($al['cover_photo_path'] ?? '');
                                $deleteMsg = $alLegacyCount > 0
                                    ? "Delete album \"{$al['album_name']}\" and its {$alCount} photo(s) from the database? Check the box below only if you also want to delete original legacy files in /gallery/."
                                    : "Delete album \"{$al['album_name']}\" and its {$alCount} photo(s)? This cannot be undone.";
                            ?>
                                <div class="album-card-item <?= $album_id === $alId ? 'is-active' : '' ?>"
                                     data-album-url="<?= htmlspecialchars($alSelectUrl, ENT_QUOTES, 'UTF-8') ?>"
                                     tabindex="0" role="link" aria-label="Open album <?= htmlspecialchars($al['album_name']) ?>">
                                    <div class="album-card-cover">
                                        <?php if ($coverExists): ?>
                                            <img src="<?= htmlspecialchars($coverSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($al['album_name']) ?>">
                                        <?php else: ?>
                                            <div class="text-center" style="color: #000000;">
                                                <i class="fa-regular fa-images fs-1" style="color: #024283;" aria-hidden="true"></i>
                                                <div class="small mt-1" style="color: #000000;">No photos yet</div>
                                            </div>
                                        <?php endif; ?>
                                        <span class="album-card-count-badge">
                                            <i class="fa-regular fa-image me-1" aria-hidden="true"></i><?= $alCount ?> photo<?= $alCount === 1 ? '' : 's' ?>
                                        </span>
                                    </div>
                                    <div class="album-card-body">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <h3 class="h6 fw-bold mb-0" style="color: #024283;"><?= htmlspecialchars($al['album_name']) ?></h3>
                                            <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                                                <span class="badge" style="background-color: #024283; color: #ffffff;"><?= htmlspecialchars(getInstituteLabel($al['institute_prefix'] ?? 'uoh')) ?></span>
                                                <?php if ($isLegacyAlbum): ?>
                                                    <span class="badge badge-pastel-slate">Legacy</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <small class="d-block" style="color: #000000;">
                                            <i class="fa-regular fa-calendar me-1" style="color: #000000;" aria-hidden="true"></i>
                                            <?= $hasDate ? date('M d, Y', strtotime($al['album_date'])) : 'No Date' ?>
                                        </small>
                                    </div>
                                    <div class="album-card-footer" onclick="event.stopPropagation();">
                                        <a href="<?= htmlspecialchars($alSelectUrl, ENT_QUOTES, 'UTF-8') ?>" class="small fw-semibold text-primary text-decoration-none">
                                            Open Photos &rarr;
                                        </a>
                                        <div class="pages-row-actions">
                                            <button type="button" class="btn btn-action-icon btn-action-edit"
                                                    onclick="event.stopPropagation(); openEditAlbumModal(<?= $alJson ?>)"
                                                    data-bs-toggle="tooltip" title="Edit album" aria-label="Edit <?= htmlspecialchars($al['album_name']) ?>">
                                                <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-action-icon btn-action-delete js-pages-delete"
                                                    data-id="<?= $alId ?>"
                                                    data-action-name="delete_album"
                                                    data-item-name="<?= htmlspecialchars($al['album_name']) ?>"
                                                    data-delete-message="<?= htmlspecialchars($deleteMsg, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-has-legacy="<?= $alLegacyCount > 0 ? '1' : '0' ?>"
                                                    data-form-action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php' . ($album_id ? '?album_id=' . $album_id : ''))) ?>"
                                                    data-bs-toggle="tooltip" title="Delete album" aria-label="Delete <?= htmlspecialchars($al['album_name']) ?>">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($total_albums > 0) renderPaginationBar($page, $total_pages, $total_albums, $pg['per_page'], ['search' => $search, 'inst' => $filterInst, 'year' => $filterYear, 'album_id' => $album_id ?: ''], 'albums'); ?>
            </div>

        </div>
    </div>
</div>

<!-- One-Step Create / Edit Album Modal -->
<div class="modal fade" id="albumModal" tabindex="-1" aria-labelledby="albumModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="albumForm" action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php' . ($album_id ? '?album_id=' . $album_id : '')), ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data" data-pages-validate="true" novalidate>
                <?= csrfHiddenInput() ?>
                <input type="hidden" name="form_type" value="album">
                <input type="hidden" name="edit_album_id" id="edit_album_id" value="<?= htmlspecialchars($formAlbumValues['edit_album_id']) ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="albumModalTitle">Create Gallery Album</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="albumAjaxError" class="alert alert-danger d-none small mb-3"></div>
                    <div class="row">
                        <div class="col-md-7 mb-3">
                            <label for="album_name" class="form-label fw-semibold">Album / Workshop Title <span class="text-danger">*</span></label>
                            <input type="text" name="album_name" id="album_name" class="form-control" required value="<?= htmlspecialchars($formAlbumValues['album_name']) ?>" placeholder="e.g. Kick-off Meeting and Workshop">
                        </div>
                        <div class="col-md-5 mb-3">
                            <label for="album_date" class="form-label fw-semibold">Event Date</label>
                            <input type="date" name="album_date" id="album_date" class="form-control" value="<?= htmlspecialchars($formAlbumValues['album_date']) ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="album_institute_prefix" class="form-label fw-semibold">Institute <span class="text-danger">*</span></label>
                            <select name="institute_prefix" id="album_institute_prefix" class="form-select" required>
                                <option value="all" <?= ($formAlbumValues['institute_prefix'] === 'all') ? 'selected' : '' ?>>All Institutes (Shared)</option>
                                <?php foreach ($adminAllowedPrefixes as $ap): ?>
                                    <option value="<?= htmlspecialchars($ap) ?>" <?= ($formAlbumValues['institute_prefix'] === $ap) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(getInstituteFullName($ap)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="albumAllInstitutesNote" class="form-text fw-semibold <?= ($formAlbumValues['institute_prefix'] === 'all') ? '' : 'd-none' ?>" style="color: #024283;">
                                <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>Shown for all institutes
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="description" class="form-label fw-semibold">Album Description</label>
                            <textarea name="description" id="description" class="form-control" rows="2" placeholder="Brief summary of the workshop or event."><?= htmlspecialchars($formAlbumValues['description']) ?></textarea>
                        </div>
                    </div>

                    <!-- Drag & Drop Multi-File Photo Uploader (shown when creating album) -->
                    <div id="albumCreateUploadSection">
                        <label for="albumCreatePhotosInput" class="form-label fw-semibold">Add Photos Now (Optional)</label>
                        <div class="pages-dropzone" id="albumCreateDropzone" tabindex="0" role="button" aria-label="Drop album photos here or click to browse">
                            <i class="fa-solid fa-cloud-arrow-up fs-3 text-primary mb-1" aria-hidden="true"></i>
                            <div class="fw-semibold small" style="color: #000000;">Drag &amp; drop multiple photos here, or click to select</div>
                            <small style="color: #000000;">JPG, PNG, WEBP, GIF &middot; Max 5 MB each</small>
                            <input type="file" name="photos[]" id="albumCreatePhotosInput" class="d-none" multiple accept="image/*">
                        </div>
                        <div id="albumCreatePreviewGrid" class="pages-upload-preview-grid d-none"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel-blue" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-pages-primary" id="albumSubmitBtn" data-loading-text="Saving & Uploading...">Save Album</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="vendor/global/global.min.js"></script>
<script src="vendor/bootstrap-select/js/bootstrap-select.min.js"></script>
<script src="js/custom.min.js"></script>
<script src="js/dlabnav-init.js"></script>

<script>
    var defaultInstitute = <?= json_encode($defaultInstitute) ?>;
    var albumModal = null;

    function getAlbumModal() {
        var modalEl = document.getElementById('albumModal');
        if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) return null;
        albumModal = bootstrap.Modal.getOrCreateInstance(modalEl);
        return albumModal;
    }

    function wireDropzone(dropzoneId, inputId, gridId, formId, submitBtnId, errorBoxId) {
        var dz = document.getElementById(dropzoneId);
        var input = document.getElementById(inputId);
        var grid = document.getElementById(gridId);
        var form = document.getElementById(formId);
        if (!dz || !input || !grid) return null;

        var selectedFiles = [];

        function syncInputFiles() {
            var dt = new DataTransfer();
            selectedFiles.forEach(function (f) { dt.items.add(f); });
            input.files = dt.files;
        }

        function renderPreviews() {
            grid.innerHTML = '';
            if (selectedFiles.length === 0) {
                grid.classList.add('d-none');
                return;
            }
            grid.classList.remove('d-none');
            selectedFiles.forEach(function (file, idx) {
                var card = document.createElement('div');
                card.className = 'pages-upload-thumb';

                var rmBtn = document.createElement('button');
                rmBtn.type = 'button';
                rmBtn.className = 'thumb-remove';
                rmBtn.setAttribute('aria-label', 'Remove ' + file.name);
                rmBtn.innerHTML = '&times;';
                rmBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    selectedFiles.splice(idx, 1);
                    syncInputFiles();
                    renderPreviews();
                });
                card.appendChild(rmBtn);

                var img = document.createElement('img');
                img.alt = file.name;
                if (file.type && file.type.startsWith('image/')) {
                    var reader = new FileReader();
                    reader.onload = function (ev) { img.src = ev.target.result; };
                    reader.readAsDataURL(file);
                } else {
                    img.src = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="100" height="76"><rect width="100%" height="100%" fill="#fee2e2"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" font-size="11" fill="#991b1b">Non-image</text></svg>');
                }
                card.appendChild(img);

                var nameEl = document.createElement('div');
                nameEl.className = 'text-truncate mt-1';
                nameEl.title = file.name;
                nameEl.textContent = file.name;
                card.appendChild(nameEl);

                var progWrap = document.createElement('div');
                progWrap.className = 'progress mt-1';
                progWrap.style.height = '4px';
                var progBar = document.createElement('div');
                progBar.className = 'progress-bar bg-primary js-file-progress';
                progBar.style.width = '0%';
                progWrap.appendChild(progBar);
                card.appendChild(progWrap);

                grid.appendChild(card);
            });
        }

        function addFiles(fileList) {
            Array.from(fileList).forEach(function (f) { selectedFiles.push(f); });
            syncInputFiles();
            renderPreviews();
        }

        dz.addEventListener('click', function () { input.click(); });
        dz.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                input.click();
            }
        });
        dz.addEventListener('dragover', function (e) {
            e.preventDefault();
            dz.classList.add('is-dragover');
        });
        dz.addEventListener('dragleave', function () {
            dz.classList.remove('is-dragover');
        });
        dz.addEventListener('drop', function (e) {
            e.preventDefault();
            dz.classList.remove('is-dragover');
            if (e.dataTransfer && e.dataTransfer.files) {
                addFiles(e.dataTransfer.files);
            }
        });
        input.addEventListener('change', function () {
            if (input.files && input.files.length) {
                addFiles(input.files);
            }
        });

        if (form) {
            form.addEventListener('submit', function (e) {
                if (selectedFiles.length === 0) return; // normal form submit
                if (window.PagesUI && !window.PagesUI.validateForm(form)) {
                    e.preventDefault();
                    return;
                }
                e.preventDefault();
                var btn = document.getElementById(submitBtnId);
                if (btn && window.PagesUI) window.PagesUI.setButtonLoading(btn, 'Uploading...');
                var errBox = errorBoxId ? document.getElementById(errorBoxId) : null;
                if (errBox) errBox.classList.add('d-none');

                var xhr = new XMLHttpRequest();
                xhr.open('POST', form.action, true);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.upload.addEventListener('progress', function (ev) {
                    if (ev.lengthComputable) {
                        var pct = Math.round((ev.loaded / ev.total) * 100);
                        grid.querySelectorAll('.js-file-progress').forEach(function (b) {
                            b.style.width = pct + '%';
                        });
                    }
                });
                xhr.onload = function () {
                    try {
                        var resp = JSON.parse(xhr.responseText);
                        if (resp.ok && resp.redirectUrl) {
                            window.location.href = resp.redirectUrl;
                            return;
                        }
                        if (errBox && resp.error) {
                            errBox.textContent = resp.error;
                            errBox.classList.remove('d-none');
                        }
                    } catch (err) {
                        window.location.reload();
                    }
                    if (btn && window.PagesUI) window.PagesUI.resetButtonLoading(btn);
                    form.dataset.pagesSubmitting = '0';
                };
                xhr.onerror = function () {
                    if (btn && window.PagesUI) window.PagesUI.resetButtonLoading(btn);
                    form.dataset.pagesSubmitting = '0';
                    if (errBox) {
                        errBox.textContent = 'Upload failed due to a network error.';
                        errBox.classList.remove('d-none');
                    }
                };
                xhr.send(new FormData(form));
            });
        }

        return {
            reset: function () {
                selectedFiles = [];
                syncInputFiles();
                renderPreviews();
            }
        };
    }

    var createUploader = null;

    function syncAlbumAllInstitutesNote() {
        var sel = document.getElementById('album_institute_prefix');
        var note = document.getElementById('albumAllInstitutesNote');
        if (sel && note) {
            note.classList.toggle('d-none', sel.value !== 'all');
        }
    }

    document.addEventListener("DOMContentLoaded", function () {
        getAlbumModal();
        var albumInstSel = document.getElementById('album_institute_prefix');
        if (albumInstSel) {
            albumInstSel.addEventListener('change', syncAlbumAllInstitutesNote);
        }
        syncAlbumAllInstitutesNote();
        createUploader = wireDropzone('albumCreateDropzone', 'albumCreatePhotosInput', 'albumCreatePreviewGrid', 'albumForm', 'albumSubmitBtn', 'albumAjaxError');
        wireDropzone('albumDetailDropzone', 'albumDetailPhotosInput', 'albumDetailPreviewGrid', 'albumPhotoUploadForm', 'albumDetailUploadBtn', null);

        document.querySelectorAll('.album-card-item[data-album-url]').forEach(function (card) {
            card.addEventListener('click', function (e) {
                if (e.target.closest('button') || e.target.closest('a')) return;
                var url = card.getAttribute('data-album-url');
                if (url) window.location.href = url;
            });
            card.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && e.target === card) {
                    var url = card.getAttribute('data-album-url');
                    if (url) window.location.href = url;
                }
            });
        });

        // Multi-select photo delete wiring
        var selectAll = document.getElementById('selectAllPhotosCb');
        var bulkBtn = document.getElementById('bulkDeletePhotosBtn');
        var bulkCount = document.getElementById('bulkDeleteCount');
        var cbs = Array.from(document.querySelectorAll('.photo-select-cb'));

        function refreshBulkState() {
            var checked = cbs.filter(function (c) { return c.checked; });
            if (bulkBtn) {
                bulkBtn.classList.toggle('d-none', checked.length === 0);
            }
            if (bulkCount) bulkCount.textContent = checked.length;
            if (selectAll) {
                selectAll.checked = cbs.length > 0 && checked.length === cbs.length;
            }
        }
        if (selectAll) {
            selectAll.addEventListener('change', function () {
                cbs.forEach(function (c) { c.checked = selectAll.checked; });
                refreshBulkState();
            });
        }
        cbs.forEach(function (c) { c.addEventListener('change', refreshBulkState); });
        if (bulkBtn) {
            bulkBtn.addEventListener('click', function () {
                var ids = cbs.filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
                if (!ids.length || !window.PagesUI) return;
                window.PagesUI.openDeleteModal({
                    title: 'Delete Selected Photos?',
                    message: 'Delete ' + ids.length + ' selected photo(s) from this album? This cannot be undone.',
                    formAction: document.getElementById('bulkDeletePhotosForm').action,
                    actionName: 'delete_photos_bulk',
                    idField: 'photo_ids',
                    id: ids.join(','),
                    hasLegacy: <?= (!empty($activeLegacyCount) && $activeLegacyCount > 0) ? 'true' : 'false' ?>,
                    confirmText: 'Delete Photos'
                });
            });
        }

        <?php if ($reopenAlbumModal): ?>
        var modal = getAlbumModal();
        if (modal) modal.show();
        <?php endif; ?>
    });

    function openAddAlbumModal() {
        document.getElementById('edit_album_id').value = '';
        document.getElementById('album_name').value = '';
        document.getElementById('album_date').value = '';
        document.getElementById('description').value = '';
        document.getElementById('album_institute_prefix').value = defaultInstitute;
        syncAlbumAllInstitutesNote();
        document.getElementById('albumCreateUploadSection').classList.remove('d-none');
        document.getElementById('albumAjaxError').classList.add('d-none');
        if (createUploader) createUploader.reset();
        document.getElementById('albumModalTitle').innerText = 'Create Gallery Album';
        document.getElementById('albumSubmitBtn').innerText = 'Save Album';
        var modal = getAlbumModal();
        if (modal) modal.show();
    }

    function openEditAlbumModal(album) {
        document.getElementById('edit_album_id').value = album.id;
        document.getElementById('album_name').value = album.album_name || '';
        document.getElementById('album_date').value = album.album_date || '';
        document.getElementById('description').value = album.description || '';
        var inst = (album.institute_prefix && String(album.institute_prefix).trim() !== '') ? String(album.institute_prefix).trim().toLowerCase() : 'all';
        document.getElementById('album_institute_prefix').value = inst;
        syncAlbumAllInstitutesNote();
        document.getElementById('albumCreateUploadSection').classList.add('d-none');
        document.getElementById('albumAjaxError').classList.add('d-none');
        document.getElementById('albumModalTitle').innerText = 'Edit Gallery Album';
        document.getElementById('albumSubmitBtn').innerText = 'Update Album';
        var modal = getAlbumModal();
        if (modal) modal.show();
    }
</script>

<?php include 'includes/view_modal.php'; ?>
<?php include 'footer.php'; ?>
