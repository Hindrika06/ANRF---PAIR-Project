<?php
require_once 'auth_check.php';
require_once 'role_access.php';
require_once 'includes/csrf.php';
require_once 'includes/flash.php';
require_once 'includes/list_toolbar.php';
require_once 'includes/empty_state.php';
require_once 'includes/audit_log.php';
requireHubAdmin();

date_default_timezone_set('Asia/Kolkata');
require_once 'config/db.php';

// Resolve current institute prefix according to role access rules
$prefix = resolveAdminPrefix();
$isSuper = isSuperAdmin();
// Homepage content is global: match the public homepage scope.
if ($isSuper) { $prefix = 'all'; }

// Generate CSRF Token for Form Security
ensureCsrfToken();

$error   = '';
$reopenModal = false;

// Database schema ensured via /migrations (zero runtime DDL)

// 1b. HANDLE REORDER ACTION (DRAG-TO-REORDER / UP-DOWN, POST + CSRF)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'reorder') {
    header('Content-Type: application/json; charset=UTF-8');
    try {
        requireCsrfPost();
        $orderedIds = $_POST['order'] ?? [];
        if (is_string($orderedIds)) {
            $decoded = json_decode($orderedIds, true);
            $orderedIds = is_array($decoded) ? $decoded : explode(',', $orderedIds);
        }
        if (!is_array($orderedIds) || empty($orderedIds)) {
            throw new RuntimeException("No banner order received.");
        }
        $baseOffset = max(0, (int)($_POST['offset'] ?? 0));
        $ids = array_values(array_unique(array_filter(array_map('intval', $orderedIds), function ($v) { return $v > 0; })));
        if (empty($ids)) {
            throw new RuntimeException("Invalid banner IDs.");
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $chk = $pdo->prepare("SELECT id, institute_prefix FROM `homepage_banners` WHERE id IN ($placeholders)");
        $chk->execute($ids);
        $allowedMap = [];
        foreach ($chk->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (canEditInstitute($r['institute_prefix'] ?? 'all')) {
                $allowedMap[(int)$r['id']] = true;
            }
        }
        $pdo->beginTransaction();
        $upd = $pdo->prepare("UPDATE `homepage_banners` SET display_order = :ord WHERE id = :id");
        $pos = 1;
        foreach ($ids as $bid) {
            if (!empty($allowedMap[$bid])) {
                $upd->execute([':ord' => $baseOffset + $pos, ':id' => $bid]);
                $pos++;
            }
        }
        $pdo->commit();
        echo json_encode(['ok' => true, 'message' => 'Banner order saved.']);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException) {
            error_log('banner_reorder: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'message' => 'Could not save banner order.']);
        } else {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}

// 1. HANDLE DELETE ACTION WITH SERVER-SIDE AUTHORIZATION & CSRF VALIDATION (POST ONLY)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        requireCsrfPost();

        $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$deleteId || $deleteId <= 0) {
            throw new RuntimeException("Invalid banner selected for deletion.");
        }
        $stmt = $pdo->prepare("SELECT * FROM `homepage_banners` WHERE id = :id");
        $stmt->execute([':id' => $deleteId]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new RuntimeException("Poster not found.");
        }

        // Server-side institute access authorization check
        if (!canEditInstitute($row['institute_prefix'])) {
            throw new RuntimeException("Security Error: You are not authorized to delete posters belonging to " . strtoupper($row['institute_prefix']));
        }

        $stmt = $pdo->prepare("DELETE FROM `homepage_banners` WHERE id = :id");
        $stmt->execute([':id' => $deleteId]);

        logPagesAudit(
            $pdo,
            'homepage_banners',
            (int)$deleteId,
            'DELETE',
            json_encode([
                'title' => $row['title'] ?? '',
                'institute_prefix' => $row['institute_prefix'] ?? '',
                'status' => $row['status'] ?? '',
                'image_path' => $row['image_path'] ?? '',
            ], JSON_UNESCAPED_UNICODE),
            null
        );

        if (!empty($row['image_path'])) {
            $relBanner = ltrim(str_replace('\\', '/', (string)$row['image_path']), '/');
            if (strpos($relBanner, 'uploads/') === 0 && file_exists('../' . $relBanner)) {
                $refStmt = $pdo->prepare("SELECT COUNT(*) FROM `homepage_banners` WHERE image_path = :p");
                $refStmt->execute([':p' => $row['image_path']]);
                if ((int)$refStmt->fetchColumn() === 0) {
                    @unlink('../' . $relBanner);
                }
            }
        }
        $bTitle = $row['title'] ?: ($row['caption'] ?: ('Banner #' . $deleteId));
        setFlash('success', "Homepage banner \"{$bTitle}\" deleted.");
        adminRedirect();
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'banner_delete', 'Failed to delete poster. Please try again.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

/**
 * Image Optimization Helper using GD
 */
function optimizeAndSavePoster($tmpPath, $destFullPath, $mimeType) {
    list($width, $height) = @getimagesize($tmpPath);
    if (!$width || !$height) {
        return move_uploaded_file($tmpPath, $destFullPath) || copy($tmpPath, $destFullPath);
    }

    $srcImg = null;
    if (($mimeType === 'image/jpeg' || $mimeType === 'image/jpg') && function_exists('imagecreatefromjpeg')) {
        $srcImg = @imagecreatefromjpeg($tmpPath);
    } elseif ($mimeType === 'image/png' && function_exists('imagecreatefrompng')) {
        $srcImg = @imagecreatefrompng($tmpPath);
    } elseif ($mimeType === 'image/webp' && function_exists('imagecreatefromwebp')) {
        $srcImg = @imagecreatefromwebp($tmpPath);
    }

    if (!$srcImg || !function_exists('imagecreatetruecolor')) {
        return move_uploaded_file($tmpPath, $destFullPath) || copy($tmpPath, $destFullPath);
    }

    $maxDim = 3840;
    $newW = $width;
    $newH = $height;

    if ($width > $maxDim || $height > $maxDim) {
        if ($width > $height) {
            $newW = $maxDim;
            $newH = (int)round(($height / $width) * $maxDim);
        } else {
            $newH = $maxDim;
            $newW = (int)round(($width / $height) * $maxDim);
        }
    }

    $dstImg = @imagecreatetruecolor($newW, $newH);
    if (!$dstImg) {
        imagedestroy($srcImg);
        return move_uploaded_file($tmpPath, $destFullPath) || copy($tmpPath, $destFullPath);
    }

    if ($mimeType === 'image/png' || $mimeType === 'image/webp') {
        @imagealphablending($dstImg, false);
        @imagesavealpha($dstImg, true);
    }

    @imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $width, $height);

    $ext = strtolower(pathinfo($destFullPath, PATHINFO_EXTENSION));
    $saved = false;

    if (($ext === 'jpg' || $ext === 'jpeg') && function_exists('imagejpeg')) {
        $saved = @imagejpeg($dstImg, $destFullPath, 88);
    } elseif ($ext === 'png' && function_exists('imagepng')) {
        $saved = @imagepng($dstImg, $destFullPath, 6);
    } elseif ($ext === 'webp' && function_exists('imagewebp')) {
        $saved = @imagewebp($dstImg, $destFullPath, 88);
    }

    if (!$saved) {
        $saved = move_uploaded_file($tmpPath, $destFullPath) || copy($tmpPath, $destFullPath);
    }

    if ($srcImg) @imagedestroy($srcImg);
    if ($dstImg) @imagedestroy($dstImg);

    return $saved;
}

// 3. HANDLE FORM SUBMISSIONS (ADD OR UPDATE)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !in_array($_POST['action'] ?? '', ['delete', 'reorder'], true)) {
    $newUploadedFilePath = null;
    try {
        // Validate CSRF Token
        requireCsrfPost();

        // Validate Explicit Form Mode: strictly 'create' or 'edit'
        $form_mode = trim($_POST['form_mode'] ?? '');
        if (!in_array($form_mode, ['create', 'edit'], true)) {
            throw new RuntimeException("Invalid form operation mode. Please re-open the form and try again.");
        }

        $title             = trim($_POST['title'] ?? '');
        $short_description = trim($_POST['short_description'] ?? '');
        $target_url        = trim($_POST['target_url'] ?? '');
        if (!isSafeTargetUrl($target_url)) {
            throw new RuntimeException("Invalid Target URL. Enter an https:// or http:// URL or a safe internal page path (javascript:, data:, and vbscript: links are not allowed).");
        }
        $display_order     = isset($_POST['display_order']) ? (int)$_POST['display_order'] : 10;

        // Edit ID validation: STRICTLY used and verified only when form_mode is 'edit'
        $edit_id = null;
        $existing = null;
        if ($form_mode === 'edit') {
            $rawEditId = filter_var($_POST['edit_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$rawEditId || $rawEditId <= 0) {
                throw new RuntimeException("Security Error: A valid Banner ID is required for editing.");
            }
            $edit_id = (int)$rawEditId;

            // Check Authorization and Record Existence for Existing Record BEFORE any file manipulation
            $stmt = $pdo->prepare("SELECT * FROM `homepage_banners` WHERE id = :id");
            $stmt->execute([':id' => $edit_id]);
            $existing = $stmt->fetch();
            if (!$existing) {
                throw new RuntimeException("Banner record not found.");
            }
            if (!canEditInstitute($existing['institute_prefix'])) {
                throw new RuntimeException("Security Error: You are not authorized to modify posters belonging to " . strtoupper($existing['institute_prefix']));
            }

            // On EDIT: institute_prefix and status come strictly from submitted form pre-filled from DB,
            // never from the active header prefix; if omitted from POST, keep existing DB value.
            $existingPrefix = strtolower(trim((string)($existing['institute_prefix'] ?? '')));
            if ($existingPrefix === '') {
                $existingPrefix = 'all';
            }
            if ($isSuper) {
                $targetPrefix = strtolower((string)resolveEditFieldFromPost($_POST, 'institute_prefix', $existingPrefix));
                if (!isValidPrefix($targetPrefix)) {
                    throw new RuntimeException("Please select a valid target institute.");
                }
            } else {
                $targetPrefix = $existingPrefix;
            }

            $existingStatus = in_array($existing['status'] ?? '', ['Active', 'Inactive'], true) ? $existing['status'] : 'Active';
            $status = (string)resolveEditFieldFromPost($_POST, 'status', $existingStatus);
            if (!in_array($status, ['Active', 'Inactive'], true)) {
                throw new RuntimeException("Please select a valid status.");
            }
        } else {
            // Mode = CREATE: active-institute default applies only to ADD
            $status = in_array($_POST['status'] ?? 'Active', ['Active', 'Inactive'], true) ? $_POST['status'] : 'Active';
            if ($isSuper) {
                $targetPrefix = strtolower(trim((string)($_POST['institute_prefix'] ?? $prefix)));
                if (!isValidPrefix($targetPrefix)) {
                    $targetPrefix = ($prefix === 'all') ? 'all' : $prefix;
                }
            } else {
                // Institute Admin CANNOT modify target institute prefix — locked to assigned session
                $targetPrefix = $_SESSION['institute_prefix'];
            }
        }

        $start_datetime = !empty($_POST['start_datetime']) ? date('Y-m-d H:i:s', strtotime($_POST['start_datetime'])) : null;
        $end_datetime   = !empty($_POST['end_datetime']) ? date('Y-m-d H:i:s', strtotime($_POST['end_datetime'])) : null;

        if (empty($title)) {
            throw new RuntimeException("Poster Title is required.");
        }

        if ($start_datetime && $end_datetime && strtotime($start_datetime) > strtotime($end_datetime)) {
            throw new RuntimeException("End Date & Time must be after Start Date & Time.");
        }

        $uploadDir = '../uploads/slider/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $imagePath = null;
        $oldImageToDelete = null;

        // File Upload Handling & Security Inspection
        if (!empty($_FILES['image']['name'])) {
            $f = $_FILES['image'];

            if ($f['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException("File upload failed with error code: " . $f['error']);
            }

            if ($f['size'] > 10 * 1024 * 1024) {
                throw new RuntimeException("File size exceeds 10 MB limit.");
            }

            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                throw new RuntimeException("Invalid file type. Only JPG, JPEG, PNG, and WEBP images are allowed.");
            }

            $mime = '';
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $f['tmp_name']);
                finfo_close($finfo);
            } elseif (function_exists('mime_content_type')) {
                $mime = mime_content_type($f['tmp_name']);
            }

            $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            if (!empty($mime) && !in_array($mime, $allowedMimes)) {
                throw new RuntimeException("Security Error: Uploaded file is not a valid image payload.");
            }

            if (!getimagesize($f['tmp_name'])) {
                throw new RuntimeException("Security Error: Uploaded file is corrupted or not a readable image.");
            }

            $destFileName = 'poster_' . bin2hex(random_bytes(16)) . '.' . $ext;
            $destFullPath = $uploadDir . $destFileName;

            if (!optimizeAndSavePoster($f['tmp_name'], $destFullPath, $mime)) {
                throw new RuntimeException("Could not save the uploaded poster image.");
            }
            $imagePath = 'uploads/slider/' . $destFileName;
            $newUploadedFilePath = $destFullPath;

            // Only queue old image for deletion when editing and a replacement was uploaded.
            // DO NOT delete here; wait until DB update succeeds.
            if ($form_mode === 'edit' && !empty($existing['image_path']) && $existing['image_path'] !== $imagePath) {
                $oldImageToDelete = $existing['image_path'];
            }
        }

        if ($form_mode === 'edit') {
            // Mode = EDIT: Update only the selected existing record
            if ($imagePath) {
                $stmt = $pdo->prepare("
                    UPDATE `homepage_banners`
                    SET `title` = :title,
                        `short_description` = :short_description,
                        `target_url` = :target_url,
                        `start_datetime` = :start_datetime,
                        `end_datetime` = :end_datetime,
                        `institute_prefix` = :institute_prefix,
                        `image_path` = :image_path,
                        `caption` = :caption,
                        `display_order` = :display_order,
                        `status` = :status
                    WHERE `id` = :id
                ");
                $stmt->execute([
                    ':title'             => $title,
                    ':short_description' => $short_description,
                    ':target_url'        => $target_url,
                    ':start_datetime'    => $start_datetime,
                    ':end_datetime'      => $end_datetime,
                    ':institute_prefix'  => $targetPrefix,
                    ':image_path'        => $imagePath,
                    ':caption'           => $title,
                    ':display_order'     => $display_order,
                    ':status'            => $status,
                    ':id'                => $edit_id
                ]);
            } else {
                // Preserve existing banner's image if no new image was uploaded
                $stmt = $pdo->prepare("
                    UPDATE `homepage_banners`
                    SET `title` = :title,
                        `short_description` = :short_description,
                        `target_url` = :target_url,
                        `start_datetime` = :start_datetime,
                        `end_datetime` = :end_datetime,
                        `institute_prefix` = :institute_prefix,
                        `caption` = :caption,
                        `display_order` = :display_order,
                        `status` = :status
                    WHERE `id` = :id
                ");
                $stmt->execute([
                    ':title'             => $title,
                    ':short_description' => $short_description,
                    ':target_url'        => $target_url,
                    ':start_datetime'    => $start_datetime,
                    ':end_datetime'      => $end_datetime,
                    ':institute_prefix'  => $targetPrefix,
                    ':caption'           => $title,
                    ':display_order'     => $display_order,
                    ':status'            => $status,
                    ':id'                => $edit_id
                ]);
            }

            // Safe image cleanup: Only delete old image AFTER database update has fully succeeded,
            // only within uploads/ (never static assets such as assets/img/anrf-group-banner.jpg), and only if unreferenced
            if (!empty($oldImageToDelete)) {
                $relOldBanner = ltrim(str_replace('\\', '/', (string)$oldImageToDelete), '/');
                if (strpos($relOldBanner, 'uploads/') === 0 && file_exists('../' . $relOldBanner)) {
                    $refStmt = $pdo->prepare("SELECT COUNT(*) FROM `homepage_banners` WHERE image_path = :p");
                    $refStmt->execute([':p' => $oldImageToDelete]);
                    if ((int)$refStmt->fetchColumn() === 0) {
                        @unlink('../' . $relOldBanner);
                    }
                }
            }

            logPagesFieldChanges(
                $pdo,
                'homepage_banners',
                (int)$edit_id,
                [
                    'institute_prefix' => $existingPrefix,
                    'status' => $existingStatus,
                ],
                [
                    'institute_prefix' => $targetPrefix,
                    'status' => $status,
                ],
                ['institute_prefix', 'status']
            );

            setFlash('success', "Homepage banner \"{$title}\" updated.");
            adminRedirect();
        } else {
            // Mode = CREATE: Always INSERT as a brand new separate record.
            if (!$imagePath) {
                throw new RuntimeException("Poster image file is required for new entries.");
            }
            $stmt = $pdo->prepare("
                INSERT INTO `homepage_banners`
                (`title`, `short_description`, `target_url`, `start_datetime`, `end_datetime`, `institute_prefix`, `image_path`, `caption`, `display_order`, `status`)
                VALUES (:title, :short_description, :target_url, :start_datetime, :end_datetime, :institute_prefix, :image_path, :caption, :display_order, :status)
            ");
            $stmt->execute([
                ':title'             => $title,
                ':short_description' => $short_description,
                ':target_url'        => $target_url,
                ':start_datetime'    => $start_datetime,
                ':end_datetime'      => $end_datetime,
                ':institute_prefix'  => $targetPrefix,
                ':image_path'        => $imagePath,
                ':caption'           => $title,
                ':display_order'     => $display_order,
                ':status'            => $status
            ]);
            setFlash('success', "Homepage banner \"{$title}\" created.");
            adminRedirect();
        }
    } catch (PDOException $e) {
        if (!empty($newUploadedFilePath) && file_exists($newUploadedFilePath)) {
            @unlink($newUploadedFilePath);
        }
        $error = logAndFriendlyDbError($e, 'banner_save', 'Could not save the homepage banner. Please try again.');
        $reopenModal = true;
    } catch (Exception $e) {
        $error = $e->getMessage();
        $reopenModal = true;
        if (!empty($newUploadedFilePath) && file_exists($newUploadedFilePath)) {
            @unlink($newUploadedFilePath);
        }
    }
}

// Filters & Server-side Pagination
$nowStr = date('Y-m-d H:i:s');
$search = trim($_GET['search'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');
$filterState = trim($_GET['state'] ?? '');
if (!in_array($filterState, ['', 'live', 'scheduled', 'expired', 'inactive'], true)) {
    $filterState = '';
}
$isFiltered = ($search !== '' || $filterStatus !== '' || $filterState !== '');
$pg = getPaginationState(10);

$whereBase = [];
$bindsBase = [];
if (!($isSuper && $prefix === 'all')) {
    $whereBase[] = "LOWER(TRIM(COALESCE(institute_prefix, ''))) IN (:prefix, 'all', '')";
    $bindsBase[':prefix'] = strtolower(trim($prefix));
}
$whereBaseSql = $whereBase ? ('WHERE ' . implode(' AND ', $whereBase)) : '';

$stateCounts = ['all' => 0, 'live' => 0, 'scheduled' => 0, 'expired' => 0, 'inactive' => 0];
try {
    $cntStatesSql = "
        SELECT
            COUNT(*) AS cnt_all,
            COALESCE(SUM(CASE WHEN status = 'Active'
                 AND (start_datetime IS NULL OR start_datetime = '0000-00-00 00:00:00' OR start_datetime <= :cn1)
                 AND (end_datetime IS NULL OR end_datetime = '0000-00-00 00:00:00' OR end_datetime >= :cn2) THEN 1 ELSE 0 END), 0) AS cnt_live,
            COALESCE(SUM(CASE WHEN status = 'Active'
                 AND start_datetime IS NOT NULL AND start_datetime != '0000-00-00 00:00:00' AND start_datetime > :cn3
                 AND (end_datetime IS NULL OR end_datetime = '0000-00-00 00:00:00' OR end_datetime >= :cn4) THEN 1 ELSE 0 END), 0) AS cnt_scheduled,
            COALESCE(SUM(CASE WHEN status != 'Inactive'
                 AND end_datetime IS NOT NULL AND end_datetime != '0000-00-00 00:00:00' AND end_datetime < :cn5 THEN 1 ELSE 0 END), 0) AS cnt_expired,
            COALESCE(SUM(CASE WHEN status = 'Inactive' THEN 1 ELSE 0 END), 0) AS cnt_inactive
        FROM `homepage_banners`
        $whereBaseSql
    ";
    $csStmt = $pdo->prepare($cntStatesSql);
    $csBinds = array_merge($bindsBase, [':cn1' => $nowStr, ':cn2' => $nowStr, ':cn3' => $nowStr, ':cn4' => $nowStr, ':cn5' => $nowStr]);
    $csStmt->execute($csBinds);
    if ($csRow = $csStmt->fetch(PDO::FETCH_ASSOC)) {
        $stateCounts['all']       = (int)$csRow['cnt_all'];
        $stateCounts['live']      = (int)$csRow['cnt_live'];
        $stateCounts['scheduled'] = (int)$csRow['cnt_scheduled'];
        $stateCounts['expired']   = (int)$csRow['cnt_expired'];
        $stateCounts['inactive']  = (int)$csRow['cnt_inactive'];
    }
} catch (PDOException $e) {
    error_log('banner_state_counts: ' . $e->getMessage());
}

$where = $whereBase;
$binds = $bindsBase;
if ($search !== '') {
    $where[] = "(title LIKE :search1 OR short_description LIKE :search2 OR caption LIKE :search3)";
    $binds[':search1'] = '%' . $search . '%';
    $binds[':search2'] = '%' . $search . '%';
    $binds[':search3'] = '%' . $search . '%';
}
if (in_array($filterStatus, ['Active', 'Inactive'], true)) {
    $where[] = "status = :status";
    $binds[':status'] = $filterStatus;
}
if ($filterState === 'live') {
    $where[] = "(status = 'Active' AND (start_datetime IS NULL OR start_datetime = '0000-00-00 00:00:00' OR start_datetime <= :fn1) AND (end_datetime IS NULL OR end_datetime = '0000-00-00 00:00:00' OR end_datetime >= :fn2))";
    $binds[':fn1'] = $nowStr;
    $binds[':fn2'] = $nowStr;
} elseif ($filterState === 'scheduled') {
    $where[] = "(status = 'Active' AND start_datetime IS NOT NULL AND start_datetime != '0000-00-00 00:00:00' AND start_datetime > :fn1 AND (end_datetime IS NULL OR end_datetime = '0000-00-00 00:00:00' OR end_datetime >= :fn2))";
    $binds[':fn1'] = $nowStr;
    $binds[':fn2'] = $nowStr;
} elseif ($filterState === 'expired') {
    $where[] = "(status != 'Inactive' AND end_datetime IS NOT NULL AND end_datetime != '0000-00-00 00:00:00' AND end_datetime < :fn1)";
    $binds[':fn1'] = $nowStr;
} elseif ($filterState === 'inactive') {
    $where[] = "status = 'Inactive'";
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$banners = [];
$total_records = 0;
$total_pages = 1;
$page = $pg['page'];
try {
    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM `homepage_banners` $whereSql");
    $cntStmt->execute($binds);
    $total_records = (int)$cntStmt->fetchColumn();
    $total_pages = max(1, (int)ceil($total_records / $pg['per_page']));
    $page = min($pg['page'], $total_pages);
    $offset = ($page - 1) * $pg['per_page'];

    $orderSql = "
        ORDER BY
            CASE
                WHEN status = 'Active'
                     AND (start_datetime IS NULL OR start_datetime = '0000-00-00 00:00:00' OR start_datetime <= :on1)
                     AND (end_datetime IS NULL OR end_datetime = '0000-00-00 00:00:00' OR end_datetime >= :on2) THEN 1
                WHEN status = 'Active'
                     AND start_datetime IS NOT NULL AND start_datetime != '0000-00-00 00:00:00' AND start_datetime > :on3
                     AND (end_datetime IS NULL OR end_datetime = '0000-00-00 00:00:00' OR end_datetime >= :on4) THEN 2
                WHEN status != 'Inactive'
                     AND end_datetime IS NOT NULL AND end_datetime != '0000-00-00 00:00:00' AND end_datetime < :on5 THEN 3
                ELSE 4
            END ASC,
            CASE
                WHEN status != 'Inactive'
                     AND end_datetime IS NOT NULL AND end_datetime != '0000-00-00 00:00:00' AND end_datetime < :on6 THEN end_datetime
                ELSE NULL
            END DESC,
            display_order ASC,
            start_datetime DESC,
            id DESC
    ";
    $stmt = $pdo->prepare("SELECT * FROM `homepage_banners` $whereSql $orderSql LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $pg['per_page'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    foreach ([':on1', ':on2', ':on3', ':on4', ':on5', ':on6'] as $ok) {
        $stmt->bindValue($ok, $nowStr);
    }
    foreach ($binds as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = $error !== '' ? $error : logAndFriendlyDbError($e, 'banner_fetch', 'Could not load homepage banners.');
}
?>
<?php include 'nav_header.php'; ?>
<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php include 'loader.php'; ?>

<style>
.status-badge-container {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.8rem;
}
.live-badge {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
}
.upcoming-badge {
    background: #fef9c3;
    color: #a16207;
    border: 1px solid #fef08a;
}
.expired-badge {
    background: #ffffff;
    color: #024283;
    border: 1px solid #024283;
}
.inactive-badge {
    background: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fca5a5;
}
.poster-preview-card {
    position: relative;
    width: 100%;
    height: 220px;
    border-radius: 10px;
    overflow: hidden;
    background: #011c38;
    box-shadow: inset 0 0 20px rgba(0,0,0,0.6);
}
.poster-preview-bg {
    position: absolute;
    top: -10%;
    left: -10%;
    width: 120%;
    height: 120%;
    object-fit: cover;
    filter: blur(18px) brightness(0.45);
    transform: scale(1.1);
}
.poster-preview-img {
    position: relative;
    z-index: 2;
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    margin: 0 auto;
    display: block;
}
.poster-preview-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 3;
    background: linear-gradient(rgba(255, 255, 255, 0), rgba(2, 66, 131, 0.6));
    padding: 12px;
    color: #ffffff;
}

/* Remove grey surfaces, borders, placeholders, and helper text on Homepage Banners & its modals */
body,
#main-wrapper,
.content-body,
.container-fluid,
.footer {
    background-color: #ffffff !important;
    color: #000000;
}
.footer .copyright,
.footer .copyright p {
    color: #000000 !important;
}
.page-titles,
.page-titles .breadcrumb {
    background-color: #ffffff !important;
}
.page-titles .breadcrumb .breadcrumb-item,
.page-titles .breadcrumb .breadcrumb-item.active,
.page-titles .breadcrumb .breadcrumb-item + .breadcrumb-item::before {
    color: #000000 !important;
}
.page-titles .breadcrumb .breadcrumb-item a {
    color: #024283 !important;
}
.pages-page-title,
.pages-page-help,
.pages-pagination-bar,
.pages-table tbody td,
.pages-empty-state h5,
.pages-empty-state p {
    color: #000000 !important;
}
.pages-card,
.pages-pagination-bar,
.pages-empty-state {
    background-color: #ffffff !important;
    border-color: #024283 !important;
}
.pages-empty-state-icon {
    background-color: #ffffff !important;
    color: #024283 !important;
    border: 1px solid #024283 !important;
}
.pages-card .border-bottom {
    border-bottom-color: #024283 !important;
}
.pages-toolbar .input-group-text,
.pages-toolbar .form-control,
.pages-toolbar .form-select,
.pages-pagination-bar .pagination .page-link {
    background-color: #ffffff !important;
    color: #000000 !important;
    border-color: #024283 !important;
}
.pages-pagination-bar .pagination .page-item.disabled .page-link {
    background-color: #ffffff !important;
    color: #024283 !important;
    border: 1px dashed #024283 !important;
    opacity: 1 !important;
}
.pages-toolbar .btn-cancel-blue {
    background-color: #ffffff !important;
    color: #024283 !important;
    border-color: #024283 !important;
}
.pages-toolbar .btn-cancel-blue:hover,
.pages-toolbar .btn-cancel-blue:focus {
    background-color: #024283 !important;
    color: #ffffff !important;
    border-color: #024283 !important;
}
.pages-table tbody td {
    border-bottom-color: #024283 !important;
    background-color: #ffffff !important;
}
.pages-table tbody tr:hover,
.pages-table tbody tr:hover td {
    background-color: #dbeafe !important;
}
.drag-handle {
    color: #000000 !important;
}
.banner-order-badge,
.js-move-banner {
    background-color: #ffffff !important;
    color: #024283 !important;
    border: 1px solid #024283 !important;
}
.banner-order-badge {
    color: #000000 !important;
}
.js-move-banner:hover,
.js-move-banner:focus {
    background-color: #024283 !important;
    color: #ffffff !important;
}
.btn-action-secondary {
    background-color: #024283 !important;
    color: #ffffff !important;
    border: 1px solid #024283 !important;
}
.btn-action-secondary:hover,
.btn-action-secondary:focus {
    background-color: #064380 !important;
    color: #ffffff !important;
}
[aria-label="Banner state counts"] a.badge {
    color: #000000 !important;
}
[aria-label="Banner state counts"] a.badge.badge-pastel-slate {
    background-color: #ffffff !important;
    color: #024283 !important;
    border: 1px solid #024283 !important;
}

/* Add / Edit Modal (#slideModal), View Modal (#kpiViewModal), Delete Modal (#sharedDeleteModal) */
#slideModal .modal-content,
#slideModal .modal-body,
#slideModal .modal-footer,
#kpiViewModal .modal-content,
#kpiViewModal .modal-header,
#kpiViewModal .modal-body,
#kpiViewModal .modal-footer,
#sharedDeleteModal .modal-content,
#sharedDeleteModal .modal-header,
#sharedDeleteModal .modal-body,
#sharedDeleteModal .modal-footer {
    background-color: #ffffff !important;
    color: #000000 !important;
}
#slideModal .modal-footer,
#kpiViewModal .modal-header,
#kpiViewModal .modal-footer {
    border-color: #024283 !important;
}
#slideModal .border-start {
    border-left-color: #024283 !important;
}
#slideModal #editModeHeader,
#slideModal #bannerAdvancedSection {
    background-color: #ffffff !important;
    border: 1px solid #024283 !important;
    color: #000000 !important;
}
#slideModal #bannerAdvancedSection summary,
#slideModal #bannerAdvancedSection summary i {
    color: #024283 !important;
}
#slideModal .form-label,
#slideModal small,
#slideModal #previewDimensionsBadge,
#kpiViewModal .kpi-view-header-title,
#kpiViewModal .kpi-view-header-sub,
#kpiViewModal .kpi-view-label,
#kpiViewModal .kpi-view-value,
#kpiViewModal .kpi-view-value-longtext,
#sharedDeleteModal .modal-title,
#sharedDeleteModal .modal-body,
#sharedDeleteModal .text-dark {
    color: #000000 !important;
}
#slideModal #previewDesc {
    color: #ffffff !important;
}
#slideModal .form-control:focus,
#slideModal .form-select:focus,
.pages-toolbar .form-control:focus,
.pages-toolbar .form-select:focus {
    border-color: #024283 !important;
    box-shadow: 0 0 0 3px rgba(2, 66, 131, 0.12) !important;
}
#slideModal .form-control,
#slideModal .form-select,
.pages-toolbar .form-control,
.pages-toolbar .form-select {
    background-color: #ffffff !important;
    color: #000000 !important;
    border: 1px solid #024283 !important;
}
#slideModal .form-control:disabled,
#slideModal .form-control[readonly],
#slideModal .form-select:disabled {
    background-color: #ffffff !important;
    color: #024283 !important;
    border: 1px dashed #024283 !important;
    opacity: 1 !important;
}
#slideModal .form-control::placeholder,
.pages-toolbar .form-control::placeholder {
    color: #000000 !important;
    opacity: 1 !important;
}
#slideModal input[type="file"] {
    background-color: #ffffff !important;
    color: #000000 !important;
    border: 1px solid #024283 !important;
}
#slideModal input[type="file"]::file-selector-button,
#slideModal input[type="file"]::-webkit-file-upload-button {
    background-color: #ffffff !important;
    color: #024283 !important;
    border: none !important;
    border-right: 1px solid #024283 !important;
    font-weight: 600;
}
#slideModal input[type="file"]::file-selector-button:hover,
#slideModal input[type="file"]::-webkit-file-upload-button:hover {
    background-color: #024283 !important;
    color: #ffffff !important;
}
#slideModal .modal-footer .btn-light,
#sharedDeleteModal .modal-footer .btn-light {
    background-color: #ffffff !important;
    color: #024283 !important;
    border: 1px solid #024283 !important;
    font-weight: 600;
}
#slideModal .modal-footer .btn-light:hover,
#sharedDeleteModal .modal-footer .btn-light:hover {
    background-color: #024283 !important;
    color: #ffffff !important;
    border-color: #024283 !important;
}
#kpiViewModal .kpi-view-field-item,
#kpiViewModal .kpi-view-value-longtext,
#kpiViewModal .kpi-view-img-preview {
    background-color: #ffffff !important;
    border-color: #024283 !important;
}
#kpiViewModal .kpi-view-value-longtext {
    border-left: 3px solid #bc2121 !important;
}
</style>

<div id="main-wrapper">
    <div class="content-body default-height">
        <div class="container-fluid">

            <?php include 'institute_banner.php'; ?>

            <?php
            renderPagesHeader(
                'Homepage Banners',
                'Manage hero posters and scheduled banners displayed in the public homepage slider.'
            );
            renderFlashMessages($error);
            ?>

            <div class="card pages-card">
                <?php
                $addBannerBtn = '<button type="button" class="btn btn-sm btn-pages-primary" id="openAddModalBtn" onclick="openAddModal()"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Banner</button>';
                renderListToolbar([
                    'action' => 'banner_management.php',
                    'search' => $search,
                    'search_placeholder' => 'Search banner title or description...',
                    'filters' => [
                        [
                            'name' => 'status',
                            'label' => 'Status',
                            'value' => $filterStatus,
                            'options' => ['' => 'All Statuses', 'Active' => 'Active', 'Inactive' => 'Inactive'],
                        ],
                        [
                            'name' => 'state',
                            'label' => 'State',
                            'value' => $filterState,
                            'options' => [
                                ''          => 'All States',
                                'live'      => 'Live now',
                                'scheduled' => 'Scheduled',
                                'expired'   => 'Expired (History)',
                                'inactive'  => 'Inactive',
                            ],
                        ],
                    ],
                    'per_page' => $pg['per_page'],
                    'add_button_html' => $addBannerBtn,
                    'clear_url' => buildNavUrl('banner_management.php'),
                ]);
                ?>
                <div class="px-3 py-2 border-bottom bg-white d-flex flex-wrap align-items-center gap-2" aria-label="Banner state counts">
                    <?php
                    $chipItems = [
                        ''          => ['label' => 'All', 'count' => $stateCounts['all'], 'badge' => 'badge-pastel-info'],
                        'live'      => ['label' => 'Live now', 'count' => $stateCounts['live'], 'badge' => 'badge-pastel-success'],
                        'scheduled' => ['label' => 'Scheduled', 'count' => $stateCounts['scheduled'], 'badge' => 'badge-pastel-warning'],
                        'expired'   => ['label' => 'Expired (History)', 'count' => $stateCounts['expired'], 'badge' => 'badge-pastel-slate'],
                        'inactive'  => ['label' => 'Inactive', 'count' => $stateCounts['inactive'], 'badge' => 'badge-pastel-danger'],
                    ];
                    foreach ($chipItems as $sKey => $cMeta):
                        $chipHref = buildNavUrl('banner_management.php?' . http_build_query(array_filter([
                            'search' => $search !== '' ? $search : null,
                            'status' => $filterStatus !== '' ? $filterStatus : null,
                            'state'  => $sKey !== '' ? $sKey : null,
                            'per_page' => $pg['per_page'],
                        ], function ($v) { return $v !== null; })));
                        $isChipActive = ($filterState === $sKey);
                    ?>
                        <a href="<?= htmlspecialchars($chipHref) ?>" class="badge text-decoration-none px-2 py-1 <?= $cMeta['badge'] ?> <?= $isChipActive ? 'border border-dark' : '' ?>">
                            <?= htmlspecialchars($cMeta['label']) ?> (<?= (int)$cMeta['count'] ?>)
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php if (empty($banners)): ?>
                    <?php renderEmptyState(
                        'fa-solid fa-image',
                        'No homepage banners configured',
                        'Upload a poster or event banner to highlight announcements on the homepage carousel.',
                        $addBannerBtn,
                        $isFiltered,
                        buildNavUrl('banner_management.php')
                    ); ?>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table pages-table pages-table-red pages-table-mobile align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 90px;">Poster</th>
                                    <th>Title &amp; Details</th>
                                    <th style="width: 110px;">Institute</th>
                                    <th style="width: 210px;">Active Schedule (IST)</th>
                                    <th style="width: 130px;">State</th>
                                    <th style="width: 115px; text-align: center;">Order</th>
                                    <th style="width: 135px; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="bannersTableBody" data-offset="<?= (int)$offset ?>">
                                <?php foreach ($banners as $b):
                                    $titleText = !empty($b['title']) ? $b['title'] : ($b['caption'] ?: 'Untitled Poster');

                                    $stateLabel = '';
                                    $stateBadgeClass = '';
                                    $stateDisplay = '';
                                    if ($b['status'] === 'Inactive') {
                                        $stateLabel = 'Inactive';
                                        $stateDisplay = 'Inactive';
                                        $stateBadgeClass = 'inactive-badge';
                                    } else {
                                        $startTS = !empty($b['start_datetime']) ? strtotime($b['start_datetime']) : null;
                                        $endTS   = !empty($b['end_datetime']) ? strtotime($b['end_datetime']) : null;
                                        $nowTS   = strtotime($nowStr);

                                        if ($endTS && $endTS < $nowTS) {
                                            $stateLabel = 'Expired';
                                            $stateDisplay = 'Expired on ' . date('d M Y', $endTS);
                                            $stateBadgeClass = 'expired-badge';
                                        } elseif ($startTS && $startTS > $nowTS) {
                                            $stateLabel = 'Scheduled';
                                            $stateDisplay = 'Scheduled';
                                            $stateBadgeClass = 'upcoming-badge';
                                        } else {
                                            $stateLabel = 'Active';
                                            $stateDisplay = 'Live';
                                            $stateBadgeClass = 'live-badge';
                                        }
                                    }

                                    $isDefaultBanner = (ltrim(str_replace('\\', '/', (string)($b['image_path'] ?? '')), '/') === 'assets/img/anrf-group-banner.jpg');
                                    $canModify = canEditInstitute($b['institute_prefix'] ?? 'all');
                                    $bJson = htmlspecialchars(json_encode($b), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr <?= $canModify ? 'draggable="true" data-row-id="' . (int)$b['id'] . '"' : '' ?>>
                                    <td data-label="Poster">
                                        <a href="../<?= htmlspecialchars($b['image_path']) ?>" target="_blank" rel="noopener noreferrer">
                                            <img src="../<?= htmlspecialchars($b['image_path']) ?>" alt="<?= htmlspecialchars($titleText) ?>" style="width: 75px; height: 50px; object-fit: contain; background: #ffffff; border-radius: 6px; border: 1px solid #024283; padding: 2px;">
                                        </a>
                                    </td>
                                    <td data-label="Title">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <strong class="text-dark"><?= htmlspecialchars($titleText) ?></strong>
                                            <?php if ($isDefaultBanner): ?>
                                                <span class="badge" style="background-color: #ffffff; color: #024283; border: 1px solid #024283; font-size: 0.72rem;">Default</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($b['short_description'])): ?>
                                            <small class="d-block text-truncate" style="max-width: 280px; color: #000000;"><?= htmlspecialchars($b['short_description']) ?></small>
                                        <?php endif; ?>
                                        <?php if (!empty($b['target_url']) && isSafeTargetUrl($b['target_url'])):
                                            $safeBannerHref = preg_match('/^https?:\/\//i', $b['target_url']) ? $b['target_url'] : ('../' . ltrim($b['target_url'], '/'));
                                        ?>
                                            <a href="<?= htmlspecialchars($safeBannerHref) ?>" target="_blank" rel="noopener noreferrer" class="small text-primary text-decoration-none">
                                                <i class="fa-solid fa-arrow-up-right-from-square me-1" aria-hidden="true"></i> Target Link
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Institute">
                                        <span class="badge text-white" style="background-color: #024283;">
                                            <?= htmlspecialchars(getInstituteLabel($b['institute_prefix'] ?? 'all')) ?>
                                        </span>
                                    </td>
                                    <td data-label="Schedule">
                                        <small class="d-block text-dark">
                                            <strong>Start:</strong>
                                            <?= !empty($b['start_datetime']) ? date('d-M-Y h:i A', strtotime($b['start_datetime'])) : '<span style="color: #000000;">Immediate</span>' ?>
                                        </small>
                                        <small class="d-block text-dark mt-1">
                                            <strong>End:</strong>
                                            <?= !empty($b['end_datetime']) ? date('d-M-Y h:i A', strtotime($b['end_datetime'])) : '<span style="color: #000000;">No Expiration</span>' ?>
                                        </small>
                                    </td>
                                    <td data-label="State">
                                        <div class="status-badge-container <?= $stateBadgeClass ?>">
                                            <?= htmlspecialchars($stateDisplay) ?>
                                        </div>
                                    </td>
                                    <td data-label="Order" class="text-center">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <?php if ($canModify): ?>
                                                <span class="drag-handle px-1" title="Drag row to reorder" aria-label="Drag to reorder"><i class="fa-solid fa-grip-vertical" aria-hidden="true"></i></span>
                                            <?php endif; ?>
                                            <span class="badge bg-white text-dark border banner-order-badge"><?= (int)$b['display_order'] ?></span>
                                            <?php if ($canModify): ?>
                                                <button type="button" class="btn btn-sm btn-cancel-blue px-1 py-0 js-move-banner" data-dir="up" title="Move up" aria-label="Move <?= htmlspecialchars($titleText) ?> up"><i class="fa-solid fa-arrow-up" style="font-size: 0.7rem;" aria-hidden="true"></i></button>
                                                <button type="button" class="btn btn-sm btn-cancel-blue px-1 py-0 js-move-banner" data-dir="down" title="Move down" aria-label="Move <?= htmlspecialchars($titleText) ?> down"><i class="fa-solid fa-arrow-down" style="font-size: 0.7rem;" aria-hidden="true"></i></button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Actions" class="text-end">
                                        <div class="pages-row-actions">
                                            <button type="button" class="btn btn-action-icon btn-action-view" onclick='viewBanner(<?= $bJson ?>)' data-bs-toggle="tooltip" title="View banner" aria-label="View <?= htmlspecialchars($titleText) ?>">
                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            </button>
                                            <?php if ($canModify): ?>
                                                <?php if ($stateLabel === 'Expired'): ?>
                                                <button type="button" class="btn btn-action-icon btn-action-secondary" onclick='reuseBanner(<?= $bJson ?>)' data-bs-toggle="tooltip" title="Reuse banner (clear dates & set Active)" aria-label="Reuse <?= htmlspecialchars($titleText) ?>">
                                                    <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-action-icon btn-action-edit" onclick='openEditModal(<?= $bJson ?>)' data-bs-toggle="tooltip" title="Edit banner" aria-label="Edit <?= htmlspecialchars($titleText) ?>">
                                                    <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                                                </button>
                                                <button type="button" class="btn btn-action-icon btn-action-delete js-pages-delete"
                                                        data-id="<?= (int)$b['id'] ?>"
                                                        data-item-name="<?= htmlspecialchars($titleText) ?>"
                                                        <?php if ($isDefaultBanner): ?>
                                                        data-delete-message="This is the default homepage photo. If no other banner is live, the site shows it anyway."
                                                        <?php endif; ?>
                                                        data-form-action="<?= htmlspecialchars(buildNavUrl('banner_management.php')) ?>"
                                                        data-bs-toggle="tooltip" title="Delete banner" aria-label="Delete <?= htmlspecialchars($titleText) ?>">
                                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                </button>
                                            <?php else: ?>
                                                <span class="small" style="color: #000000;"><i class="fa-solid fa-lock me-1"></i> Read-Only</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php renderPaginationBar($page, $total_pages, $total_records, $pg['per_page'], ['search' => $search, 'status' => $filterStatus, 'state' => $filterState], 'banners'); ?>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<!-- Modal Form with Live Admin Preview -->
<div class="modal fade" id="slideModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form method="POST" action="<?= htmlspecialchars(buildNavUrl('banner_management.php')) ?>" enctype="multipart/form-data" id="posterForm" autocomplete="off" data-pages-validate="true" novalidate>
                <?= csrfHiddenInput() ?>
                <input type="hidden" name="form_mode" id="form_mode" value="create">
                <input type="hidden" name="edit_id" id="edit_id" value="">
                <?php if (!$isSuper): ?>
                <input type="hidden" name="institute_prefix" value="<?= htmlspecialchars($_SESSION['institute_prefix'] ?? $prefix) ?>">
                <?php endif; ?>

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title text-white fw-bold" id="modalTitle">Configure Event Poster / Slide</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div id="editModeHeader" class="alert alert-light border d-none align-items-center justify-content-between mb-3 py-2 px-3">
                        <div>
                            <i class="fa fa-edit text-danger me-1"></i> <strong style="color: #000000;">EDIT MODE:</strong> Editing Banner Record #<span id="editModeIdDisplay"></span>
                        </div>
                        <span class="badge text-white" style="background-color: #024283;">Existing Image Preserved If No File Uploaded</span>
                    </div>

                    <div class="row">
                        <!-- Left Column: Essential Fields First, Advanced Collapsed -->
                        <div class="col-lg-7">
                            <h6 class="fw-bold mb-3" style="color: #bc2121;"><i class="fa-solid fa-sliders me-1"></i> Essential Details</h6>

                            <div class="mb-3">
                                <label for="title" class="form-label fw-semibold">Poster Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="title" class="form-control" placeholder="e.g. ANRF-PAIR Research Workshop 2026" required oninput="updateLivePreview()">
                            </div>

                            <div class="mb-3">
                                <label for="image" class="form-label fw-semibold" id="imageLabel">Upload Poster Image <span class="text-danger">*</span></label>
                                <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/webp" onchange="previewSelectedImage(this)">
                                <small class="d-block mt-1" style="color: #000000;">
                                    Recommended: <strong>1600 x 600 px landscape</strong> (16:6 or 16:9). Portrait/A4 posters are also centered cleanly with a blur backdrop. JPG, PNG, WEBP up to 10 MB.
                                </small>
                            </div>

                            <div class="mb-3">
                                <label for="target_url" class="form-label fw-semibold">Target URL / Read More Link <small style="color: #000000;">(optional)</small></label>
                                <input type="text" name="target_url" id="target_url" class="form-control" placeholder="https://example.com/register or event-detail.php" oninput="updateLivePreview()">
                            </div>

                            <?php if ($isSuper): ?>
                            <div class="mb-3">
                                <label for="institute_prefix" class="form-label fw-semibold">Target Institute</label>
                                <select name="institute_prefix" id="institute_prefix" class="form-select">
                                    <option value="all" <?= $prefix === 'all' ? 'selected' : '' ?>>All Institutes (Combined View)</option>
                                    <?php foreach ($adminPrefixFullNames as $p => $lbl): if ($p === 'all') continue; ?>
                                        <option value="<?= $p ?>" <?= $p === $prefix ? 'selected' : '' ?>><?= htmlspecialchars($lbl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="bannerAllInstitutesNote" class="form-text fw-semibold <?= $prefix === 'all' ? '' : 'd-none' ?>" style="color: #024283;">
                                    <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>Shown for all institutes
                                </div>
                            </div>
                            <?php endif; ?>

                            <details id="bannerAdvancedSection" class="border rounded p-3 bg-white mb-3">
                                <summary class="fw-semibold text-dark" style="cursor: pointer;">
                                    <i class="fa-solid fa-gear me-1" style="color: #024283;"></i> Advanced Options <small class="fw-normal" style="color: #000000;">(Schedule, Priority &amp; Description)</small>
                                </summary>
                                <div class="mt-3">
                                    <div class="mb-3">
                                        <label for="short_description" class="form-label fw-semibold">Short Description <small style="color: #000000;">(optional)</small></label>
                                        <textarea name="short_description" id="short_description" class="form-control" rows="2" placeholder="Brief tagline or description overlay for the poster..." oninput="updateLivePreview()"></textarea>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="start_datetime" class="form-label fw-semibold"><i class="fa-solid fa-calendar-day text-success me-1"></i> Start Date &amp; Time (IST)</label>
                                            <input type="datetime-local" name="start_datetime" id="start_datetime" class="form-control" onchange="updateLivePreview()">
                                            <small style="color: #000000;">Leave blank to show immediately.</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="end_datetime" class="form-label fw-semibold"><i class="fa-solid fa-calendar-xmark text-danger me-1"></i> End Date &amp; Time (IST)</label>
                                            <input type="datetime-local" name="end_datetime" id="end_datetime" class="form-control" onchange="updateLivePreview()">
                                            <small style="color: #000000;">Leave blank for no expiration.</small>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <label for="display_order" class="form-label fw-semibold">Display Priority / Order</label>
                                            <input type="number" name="display_order" id="display_order" class="form-control" value="10" required>
                                            <small style="color: #000000;">Lower numbers appear first (or drag rows in the table).</small>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label for="status" class="form-label fw-semibold">Status</label>
                                            <select name="status" id="status" class="form-select" required onchange="updateLivePreview()">
                                                <option value="Active">Active</option>
                                                <option value="Inactive">Inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </details>
                        </div>

                        <!-- Right Column: Interactive Admin Live Preview -->
                        <div class="col-lg-5 border-start ps-lg-4 mt-3 mt-lg-0">
                            <h6 class="fw-bold mb-2 text-primary"><i class="fa-solid fa-eye me-1"></i> Preview on Homepage</h6>

                            <div class="mb-2 d-flex justify-content-between align-items-center flex-wrap gap-1">
                                <small style="color: #000000;" id="previewDimensionsBadge">Dimensions: 1600x600px landscape recommended</small>
                                <div id="previewStateBadge" class="status-badge-container live-badge">Active</div>
                            </div>

                            <!-- Dual-layer Container Preview matching Homepage -->
                            <div class="poster-preview-card d-flex align-items-center justify-content-center" id="previewContainer">
                                <img id="previewBg" src="../assets/img/anrf-group-banner.jpg" class="poster-preview-bg" alt="Backdrop">
                                <img id="previewImg" src="../assets/img/anrf-group-banner.jpg" class="poster-preview-img" alt="Artwork">
                                <div class="poster-preview-overlay">
                                    <h6 id="previewTitle" class="text-white fw-bold mb-1" style="font-size: 0.95rem;">Poster Title</h6>
                                    <small id="previewDesc" class="text-light d-block mb-1" style="font-size: 0.75rem;">Short description preview</small>
                                    <span id="previewBtn" class="badge bg-warning text-dark mt-1" style="font-size: 0.7rem;"><i class="fa fa-arrow-right me-1"></i> Read More</span>
                                </div>
                            </div>

                            <div class="alert alert-info mt-3 py-2 px-3 small">
                                <i class="fa fa-info-circle me-1"></i> <strong>Normalization Guarantee:</strong> Non-standard posters (Portrait/A4) are presented with centered full readability over a matching backdrop blur glow. Text is never cropped or distorted.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel-blue" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-pages-primary" id="submitBtn" data-loading-text="Saving..."><i class="fa-solid fa-floppy-disk me-1"></i> Save Banner</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Required Vendor Scripts for Bootstrap Modal & Admin UI -->
<script src="vendor/global/global.min.js"></script>
<script src="vendor/bootstrap-select/js/bootstrap-select.min.js"></script>
<script src="js/custom.min.js"></script>
<script src="js/dlabnav-init.js"></script>

<script>
    var slideModalInstance = null;

    function syncBannerAllInstitutesNote() {
        var sel = document.getElementById('institute_prefix');
        var note = document.getElementById('bannerAllInstitutesNote');
        if (sel && note) {
            note.classList.toggle('d-none', sel.value !== 'all');
        }
    }

    function getSlideModalInstance() {
        var modalEl = document.getElementById('slideModal');
        if (!modalEl) return null;
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            slideModalInstance = bootstrap.Modal.getInstance(modalEl);
            if (!slideModalInstance) {
                slideModalInstance = new bootstrap.Modal(modalEl);
            }
        }
        return slideModalInstance;
    }

    function resetSlideModalToCreate() {
        var form = document.getElementById('posterForm');
        if (form) {
            form.reset();
        }
        var modeInput = document.getElementById('form_mode');
        if (modeInput) modeInput.value = 'create';

        var editIdInput = document.getElementById('edit_id');
        if (editIdInput) editIdInput.value = '';

        var editHeader = document.getElementById('editModeHeader');
        if (editHeader) {
            editHeader.classList.remove('d-flex');
            editHeader.classList.add('d-none');
        }

        var editIdDisplay = document.getElementById('editModeIdDisplay');
        if (editIdDisplay) editIdDisplay.innerText = '';

        document.getElementById('title').value = '';
        document.getElementById('short_description').value = '';
        document.getElementById('target_url').value = '';
        document.getElementById('start_datetime').value = '';
        document.getElementById('end_datetime').value = '';
        document.getElementById('display_order').value = '10';
        document.getElementById('status').value = 'Active';

        var instSelect = document.getElementById('institute_prefix');
        if (instSelect) {
            instSelect.value = '<?= $prefix ?>';
        }
        syncBannerAllInstitutesNote();

        var imageInput = document.getElementById('image');
        if (imageInput) {
            imageInput.value = '';
            imageInput.required = true;
        }

        var imageLabel = document.getElementById('imageLabel');
        if (imageLabel) imageLabel.innerText = 'Upload Poster Image *';

        var modalTitle = document.getElementById('modalTitle');
        if (modalTitle) modalTitle.innerText = 'Add Homepage Banner / Poster';

        var submitBtn = document.getElementById('submitBtn');
        if (submitBtn) submitBtn.innerHTML = '<i class="fa fa-plus-circle me-1"></i> Save Banner';

        var adv = document.getElementById('bannerAdvancedSection');
        if (adv) adv.open = false;

        var previewImg = document.getElementById('previewImg');
        var previewBg = document.getElementById('previewBg');
        if (previewImg) previewImg.src = '../assets/img/anrf-group-banner.jpg';
        if (previewBg) previewBg.src = '../assets/img/anrf-group-banner.jpg';
        var dimBadge = document.getElementById('previewDimensionsBadge');
        if (dimBadge) dimBadge.textContent = 'Dimensions: 1600x600px landscape recommended';

        updateLivePreview();
    }

    function openAddModal() {
        resetSlideModalToCreate();

        var modal = getSlideModalInstance();
        if (modal) {
            modal.show();
        } else if (typeof jQuery !== 'undefined') {
            $('#slideModal').modal('show');
        }
    }

    function openEditModal(slide) {
        var modeInput = document.getElementById('form_mode');
        if (modeInput) modeInput.value = 'edit';

        var editIdInput = document.getElementById('edit_id');
        if (editIdInput) editIdInput.value = slide.id;

        var editHeader = document.getElementById('editModeHeader');
        if (editHeader) {
            editHeader.classList.remove('d-none');
            editHeader.classList.add('d-flex');
            var editIdDisplay = document.getElementById('editModeIdDisplay');
            if (editIdDisplay) editIdDisplay.innerText = slide.id;
        }

        document.getElementById('title').value = slide.title || slide.caption || '';
        document.getElementById('short_description').value = slide.short_description || '';
        document.getElementById('target_url').value = slide.target_url || '';

        var instSelect = document.getElementById('institute_prefix');
        if (instSelect) {
            var slideInst = (slide.institute_prefix && String(slide.institute_prefix).trim() !== '')
                ? String(slide.institute_prefix).trim().toLowerCase()
                : 'all';
            instSelect.value = slideInst;
        }
        syncBannerAllInstitutesNote();

        document.getElementById('start_datetime').value = slide.start_datetime ? slide.start_datetime.replace(' ', 'T').substring(0, 16) : '';
        document.getElementById('end_datetime').value = slide.end_datetime ? slide.end_datetime.replace(' ', 'T').substring(0, 16) : '';

        document.getElementById('display_order').value = slide.display_order;
        document.getElementById('status').value = (slide.status === 'Inactive' || slide.status === 'Active') ? slide.status : 'Active';

        var imageInput = document.getElementById('image');
        if (imageInput) {
            imageInput.value = '';
            imageInput.required = false;
        }

        var imageLabel = document.getElementById('imageLabel');
        if (imageLabel) imageLabel.innerText = 'Replace Poster Image (Optional)';

        var modalTitle = document.getElementById('modalTitle');
        if (modalTitle) modalTitle.innerText = 'Edit Homepage Banner / Poster (ID: #' + slide.id + ')';

        var submitBtn = document.getElementById('submitBtn');
        if (submitBtn) submitBtn.innerHTML = '<i class="fa fa-sync-alt me-1"></i> Update Banner';

        var previewImg = document.getElementById('previewImg');
        var previewBg = document.getElementById('previewBg');
        if (slide.image_path) {
            var fullImgSrc = '../' + slide.image_path;
            if (previewImg) previewImg.src = fullImgSrc;
            if (previewBg) previewBg.src = fullImgSrc;
        } else {
            if (previewImg) previewImg.src = '../assets/img/anrf-group-banner.jpg';
            if (previewBg) previewBg.src = '../assets/img/anrf-group-banner.jpg';
        }

        var adv = document.getElementById('bannerAdvancedSection');
        if (adv) {
            adv.open = Boolean(slide.short_description || slide.start_datetime || slide.end_datetime || (slide.status && slide.status !== 'Active'));
        }

        updateLivePreview();

        var modal = getSlideModalInstance();
        if (modal) {
            modal.show();
        } else if (typeof jQuery !== 'undefined') {
            $('#slideModal').modal('show');
        }
    }

    function reuseBanner(slide) {
        openEditModal(slide);
        var startEl = document.getElementById('start_datetime');
        var endEl = document.getElementById('end_datetime');
        var statusEl = document.getElementById('status');
        var modalTitle = document.getElementById('modalTitle');
        var adv = document.getElementById('bannerAdvancedSection');
        if (startEl) startEl.value = '';
        if (endEl) endEl.value = '';
        if (statusEl) statusEl.value = 'Active';
        if (modalTitle) modalTitle.innerText = 'Reuse Expired Banner (ID: #' + slide.id + ')';
        if (adv) adv.open = true;
        updateLivePreview();
    }

    var BANNER_CSRF = <?= json_encode(ensureCsrfToken()) ?>;

    function saveBannerOrder(orderedIds) {
        var tbody = document.getElementById('bannersTableBody');
        var offset = tbody ? parseInt(tbody.getAttribute('data-offset') || '0', 10) : 0;
        var rows = tbody ? Array.from(tbody.querySelectorAll('tr[data-row-id]')) : [];
        rows.forEach(function (r, idx) {
            var b = r.querySelector('.banner-order-badge');
            if (b) b.textContent = String(offset + idx + 1);
        });

        var fd = new FormData();
        fd.append('csrf_token', BANNER_CSRF);
        fd.append('action', 'reorder');
        fd.append('offset', String(offset));
        orderedIds.forEach(function (id) { fd.append('order[]', id); });

        fetch(<?= json_encode(buildNavUrl('banner_management.php')) ?>, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        }).then(function (res) { return res.json(); }).then(function (data) {
            if (!data || !data.ok) {
                alert((data && data.message) ? data.message : 'Could not save order.');
            }
        }).catch(function () {});
    }

    // Auto-reset modal state upon dismissal to avoid leaking edit state
    document.addEventListener('DOMContentLoaded', function () {
        if (window.PagesUI && typeof window.PagesUI.initDragReorder === 'function') {
            window.PagesUI.initDragReorder('#bannersTableBody', saveBannerOrder);
        }
        var instSelectEl = document.getElementById('institute_prefix');
        if (instSelectEl) {
            instSelectEl.addEventListener('change', syncBannerAllInstitutesNote);
        }
        syncBannerAllInstitutesNote();

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.js-move-banner');
            if (!btn) return;
            var row = btn.closest('tr[data-row-id]');
            var tbody = document.getElementById('bannersTableBody');
            if (!row || !tbody) return;
            var dir = btn.getAttribute('data-dir');
            if (dir === 'up' && row.previousElementSibling) {
                tbody.insertBefore(row, row.previousElementSibling);
            } else if (dir === 'down' && row.nextElementSibling) {
                tbody.insertBefore(row.nextElementSibling, row);
            } else {
                return;
            }
            var ids = Array.from(tbody.querySelectorAll('tr[data-row-id]')).map(function (r) {
                return r.getAttribute('data-row-id');
            });
            saveBannerOrder(ids);
        });

        var previewImgEl = document.getElementById('previewImg');
        if (previewImgEl) {
            previewImgEl.addEventListener('load', function () {
                var dimBadge = document.getElementById('previewDimensionsBadge');
                if (dimBadge && this.naturalWidth && this.naturalHeight) {
                    var orient = this.naturalWidth > this.naturalHeight ? 'Landscape' : (this.naturalWidth < this.naturalHeight ? 'Portrait' : 'Square');
                    dimBadge.textContent = 'Image: ' + this.naturalWidth + '×' + this.naturalHeight + 'px (' + orient + ')';
                }
            });
        }

        var modalEl = document.getElementById('slideModal');
        if (modalEl) {
            modalEl.addEventListener('hidden.bs.modal', function () {
                resetSlideModalToCreate();
            });
        }

        var form = document.getElementById('posterForm');
        if (form) {
            form._customValidate = function () {
                var ok = true;
                var mode = document.getElementById('form_mode').value;
                var editId = document.getElementById('edit_id').value;
                var imageInput = document.getElementById('image');
                var startEl = document.getElementById('start_datetime');
                var endEl = document.getElementById('end_datetime');

                if (mode === 'create') {
                    document.getElementById('edit_id').value = '';
                    if (!imageInput.files || imageInput.files.length === 0) {
                        if (window.PagesUI) window.PagesUI.showFieldError(imageInput, 'Please upload a poster image for the new banner.');
                        ok = false;
                    }
                } else if (mode === 'edit' && (!editId || parseInt(editId, 10) <= 0)) {
                    ok = false;
                }

                if (startEl && endEl && startEl.value && endEl.value && startEl.value > endEl.value) {
                    var adv = document.getElementById('bannerAdvancedSection');
                    if (adv) adv.open = true;
                    if (window.PagesUI) window.PagesUI.showFieldError(endEl, 'End Date & Time must be after Start Date & Time.');
                    ok = false;
                }
                return ok;
            };
        }
        <?php if ($reopenModal): ?>
        var modal = getSlideModalInstance();
        if (modal) modal.show();
        <?php endif; ?>
    });

    function previewSelectedImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('previewImg').src = e.target.result;
                document.getElementById('previewBg').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function updateLivePreview() {
        var title = document.getElementById('title').value || 'Poster Title Preview';
        var desc = document.getElementById('short_description').value || '';
        var link = document.getElementById('target_url').value || '';
        var status = document.getElementById('status').value;
        var startVal = document.getElementById('start_datetime').value;
        var endVal = document.getElementById('end_datetime').value;

        document.getElementById('previewTitle').innerText = title;
        document.getElementById('previewDesc').innerText = desc;
        document.getElementById('previewDesc').style.display = desc ? 'block' : 'none';
        document.getElementById('previewBtn').style.display = link ? 'inline-block' : 'none';

        var badgeEl = document.getElementById('previewStateBadge');
        var now = new Date();

        if (status === 'Inactive') {
            badgeEl.className = 'status-badge-container inactive-badge';
            badgeEl.innerHTML = '🔴 Inactive';
        } else {
            var start = startVal ? new Date(startVal) : null;
            var end = endVal ? new Date(endVal) : null;

            if (end && end < now) {
                badgeEl.className = 'status-badge-container expired-badge';
                badgeEl.innerHTML = '⚫ Expired';
            } else if (start && start > now) {
                badgeEl.className = 'status-badge-container upcoming-badge';
                badgeEl.innerHTML = '🟡 Scheduled';
            } else {
                badgeEl.className = 'status-badge-container live-badge';
                badgeEl.innerHTML = '🟢 Active';
            }
        }
    }

    function viewBanner(b) {
        var titleText = b.title || b.caption || 'Poster #' + b.id;
        var computedState = 'Active';
        if ((b.status || '') === 'Inactive') {
            computedState = 'Inactive';
        } else {
            var nowMs = Date.now();
            var startMs = b.start_datetime ? new Date(b.start_datetime.replace(' ', 'T')).getTime() : null;
            var endMs   = b.end_datetime ? new Date(b.end_datetime.replace(' ', 'T')).getTime() : null;
            if (endMs && !isNaN(endMs) && endMs < nowMs) {
                computedState = 'Expired';
            } else if (startMs && !isNaN(startMs) && startMs > nowMs) {
                computedState = 'Scheduled';
            }
        }
        openKpiRecordViewModal({
            moduleTitle: 'Homepage Banner / Poster Details',
            recordTitle: titleText,
            institutePrefix: b.institute_prefix || 'all',
            extraStatus: computedState,
            fields: [
                { label: 'Poster Title', value: titleText, type: 'text', icon: 'fa-solid fa-heading' },
                { label: 'Short Description', value: b.short_description || 'None', type: 'longtext', icon: 'fa-solid fa-align-left' },
                { label: 'Target URL', value: b.target_url || 'None', type: b.target_url ? 'link' : 'text', icon: 'fa-solid fa-link' },
                { label: 'Poster Image', value: b.image_path, type: 'image', icon: 'fa-solid fa-image' },
                { label: 'Institute Prefix', value: (b.institute_prefix || 'all').toUpperCase(), type: 'badge', icon: 'fa-solid fa-building-columns' },
                { label: 'Start Date & Time (IST)', value: b.start_datetime || 'Immediate', icon: 'fa-solid fa-play' },
                { label: 'End Date & Time (IST)', value: b.end_datetime || 'No Expiration', icon: 'fa-solid fa-stop' },
                { label: 'Display Order', value: b.display_order || 10, icon: 'fa-solid fa-arrow-down-short-wide' },
                { label: 'Database Status', value: b.status || 'Active', type: 'text', icon: 'fa-solid fa-toggle-on' },
                { label: 'Schedule State', value: computedState, type: 'badge', icon: 'fa-solid fa-circle-dot' },
                { label: 'Created At', value: b.created_at || 'N/A', icon: 'fa-solid fa-clock' }
            ]
        });
    }
</script>

<?php include 'includes/view_modal.php'; ?>
<?php include 'footer.php'; ?>
