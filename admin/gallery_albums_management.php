<?php
require_once 'auth_check.php';
require_once 'role_access.php';
require_once 'includes/csrf.php';

// Auth Guard: Only Super Admin / Hub Admin can manage gallery albums
if (!isSuperAdmin()) {
    header("Location: " . buildNavUrl('dashboard.php'));
    exit();
}

$prefix = resolveAdminPrefix($_GET['prefix'] ?? null);

if (!isValidPrefix($prefix)) {
    die('Invalid institute configuration. Please contact admin.');
}

require_once 'config/db.php';
ensureCsrfToken();

$success = false;
$error   = '';

// Self-healing database tables
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `gallery_albums` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `album_name` VARCHAR(255) NOT NULL,
            `album_date` DATE DEFAULT NULL,
            `description` TEXT DEFAULT NULL,
            `institute_prefix` VARCHAR(50) NOT NULL DEFAULT 'all',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `gallery_photos` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `album_id` INT NOT NULL,
            `photo_path` VARCHAR(255) NOT NULL,
            `caption` VARCHAR(255) DEFAULT '',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT `fk_gallery_photos_album_custom` FOREIGN KEY (`album_id`) REFERENCES `gallery_albums` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ");
} catch (PDOException $e) {
    // Ignore error
}

$album_id = isset($_GET['album_id']) ? (int)$_GET['album_id'] : null;

// Enforce CSRF on all POST mutations
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        requireCsrfPost();
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// 1. HANDLE ALBUM DELETE ACTION (POST ONLY with CSRF validation)
if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete_album') {
    try {
        requireCsrfPost();
        $del_id = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$del_id || $del_id <= 0) {
            $error = 'Invalid album selected for deletion.';
        } else {
            $stmtCheck = $pdo->prepare("SELECT institute_prefix FROM `gallery_albums` WHERE id = ?");
            $stmtCheck->execute([$del_id]);
            $albPfx = $stmtCheck->fetchColumn();

            if ($albPfx === false) {
                $error = 'Album not found.';
            } elseif (!canEditInstitute($albPfx)) {
                $error = 'Security Error: You are not authorized to delete albums belonging to ' . strtoupper($albPfx);
            } else {
                $stmt = $pdo->prepare("SELECT photo_path FROM `gallery_photos` WHERE album_id = ?");
                $stmt->execute([$del_id]);
                $photos = $stmt->fetchAll();

                $stmt = $pdo->prepare("DELETE FROM `gallery_albums` WHERE id = ?");
                $stmt->execute([$del_id]);

                foreach ($photos as $ph) {
                    if (!empty($ph['photo_path']) && file_exists('../' . $ph['photo_path'])) {
                        @unlink('../' . $ph['photo_path']);
                    }
                }
                adminRedirect([
                    'success_msg' => 'album_deleted',
                    'album_id' => ($album_id === $del_id) ? null : $album_id,
                ]);
            }
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'album_delete', 'Failed to delete the album. Please try again.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// 2. HANDLE PHOTO DELETE ACTION (POST ONLY with CSRF validation)
if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete_photo') {
    try {
        requireCsrfPost();
        $del_photo_id = filter_var($_POST['photo_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$del_photo_id || $del_photo_id <= 0) {
            $error = 'Invalid photo selected for deletion.';
        } else {
            $stmtCheck = $pdo->prepare("SELECT p.photo_path, a.institute_prefix FROM `gallery_photos` p JOIN `gallery_albums` a ON p.album_id = a.id WHERE p.id = ?");
            $stmtCheck->execute([$del_photo_id]);
            $photoRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if (!$photoRow) {
                $error = 'Photo not found.';
            } elseif (!canEditInstitute($photoRow['institute_prefix'])) {
                $error = 'Security Error: You are not authorized to delete photos from albums belonging to ' . strtoupper((string)$photoRow['institute_prefix']);
            } else {
                $stmt = $pdo->prepare("DELETE FROM `gallery_photos` WHERE id = ?");
                $stmt->execute([$del_photo_id]);

                if (!empty($photoRow['photo_path']) && file_exists('../' . $photoRow['photo_path'])) {
                    @unlink('../' . $photoRow['photo_path']);
                }
                adminRedirect(['success_msg' => 'photo_deleted']);
            }
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'photo_delete', 'Failed to delete the photo. Please try again.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// 3. SHOW SUCCESS MESSAGE
if (isset($_GET['success_msg'])) {
    $success = true;
}

// 4. HANDLE ALBUM SUBMISSIONS (ADD / UPDATE)
if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['form_type'] ?? '') === 'album') {
    try {
        requireCsrfPost();
        $album_name = trim($_POST['album_name'] ?? '');
        $album_date = trim($_POST['album_date'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $edit_album_id = !empty($_POST['edit_album_id']) ? (int)$_POST['edit_album_id'] : null;

        if ($album_name === '') {
            $error = 'Album Name is required.';
        } else {
            if ($edit_album_id) {
                $stmtCheck = $pdo->prepare("SELECT institute_prefix FROM `gallery_albums` WHERE id = ?");
                $stmtCheck->execute([$edit_album_id]);
                $albPfx = $stmtCheck->fetchColumn();

                if ($albPfx === false) {
                    $error = 'Album not found.';
                } elseif (!canEditInstitute($albPfx)) {
                    $error = 'Security Error: You are not authorized to edit albums belonging to ' . strtoupper($albPfx);
                } else {
                    $stmt = $pdo->prepare("UPDATE `gallery_albums` SET album_name = :name, album_date = :date, description = :desc WHERE id = :id");
                    $stmt->execute([':name' => $album_name, ':date' => $album_date ?: null, ':desc' => $description, ':id' => $edit_album_id]);
                    adminRedirect(['success_msg' => 'album_updated', 'album_id' => $edit_album_id]);
                }
            } else {
                if (!canEditInstitute($prefix)) {
                    $error = 'Security Error: You are not authorized to create albums for ' . strtoupper($prefix);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO `gallery_albums` (album_name, album_date, description, institute_prefix) VALUES (:name, :date, :desc, :prefix)");
                    $stmt->execute([':name' => $album_name, ':date' => $album_date ?: null, ':desc' => $description, ':prefix' => $prefix]);
                    $newAlbumId = (int)$pdo->lastInsertId();
                    adminRedirect(['success_msg' => 'album_created', 'album_id' => $newAlbumId]);
                }
            }
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'album_save', 'Could not save the album. Please try again.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// 5. HANDLE PHOTO UPLOAD SUBMISSIONS
if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['form_type'] ?? '') === 'photos') {
    try {
        requireCsrfPost();
        $caption = trim($_POST['caption'] ?? '');
        if (!$album_id) {
            $error = 'No active album selected.';
        } else {
            $stmtCheck = $pdo->prepare("SELECT institute_prefix FROM `gallery_albums` WHERE id = ?");
            $stmtCheck->execute([$album_id]);
            $albPfx = $stmtCheck->fetchColumn();

            if ($albPfx === false) {
                throw new RuntimeException('Selected album does not exist.');
            }
            if (!canEditInstitute($albPfx)) {
                throw new RuntimeException('Security Error: You are not authorized to upload photos to albums belonging to ' . strtoupper((string)$albPfx));
            }

            $uploadDir = '../uploads/gallery/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if (empty($_FILES['photos']['name'][0])) {
                throw new RuntimeException("Please select at least one photo to upload.");
            }

            $filesCount = count($_FILES['photos']['name']);
            $uploadedCount = 0;

            for ($i = 0; $i < $filesCount; $i++) {
                $fName = $_FILES['photos']['name'][$i];
                $fTmp  = $_FILES['photos']['tmp_name'][$i];
                $fError = $_FILES['photos']['error'][$i];
                $fSize = $_FILES['photos']['size'][$i];

                if ($fError === UPLOAD_ERR_OK) {
                    if ($fSize > 5 * 1024 * 1024) {
                        continue;
                    }
                    $ext = strtolower(pathinfo($fName, PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                        continue;
                    }
                    if (!@getimagesize($fTmp)) {
                        continue;
                    }
                    $destFileName = bin2hex(random_bytes(12)) . '.' . $ext;
                    if (move_uploaded_file($fTmp, $uploadDir . $destFileName)) {
                        $pPath = 'uploads/gallery/' . $destFileName;
                        $stmt = $pdo->prepare("INSERT INTO `gallery_photos` (album_id, photo_path, caption) VALUES (?, ?, ?)");
                        $stmt->execute([$album_id, $pPath, $caption]);
                        $uploadedCount++;
                    }
                }
            }

            if ($uploadedCount === 0) {
                throw new RuntimeException("No valid photos were uploaded. Allowed formats: JPG, JPEG, PNG, WEBP, GIF (max 5 MB each).");
            }

            adminRedirect(['album_id' => $album_id, 'success_msg' => 'uploaded_' . $uploadedCount]);
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'photo_upload', 'Could not save uploaded photos. Please try again.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// Fetch active albums list
$albums = [];
$normalizedPrefix = strtolower(trim($prefix));
try {
    if ($normalizedPrefix === 'all') {
        $stmt = $pdo->query("SELECT * FROM `gallery_albums` ORDER BY album_date DESC, id DESC");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM `gallery_albums` WHERE LOWER(TRIM(COALESCE(institute_prefix, ''))) IN (:prefix, 'all', '') ORDER BY album_date DESC, id DESC");
        $stmt->execute([':prefix' => $normalizedPrefix]);
    }
    $albums = $stmt->fetchAll();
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
        $candidateAlbum = $stmt->fetch();

        if ($candidateAlbum) {
            $candPrefix = strtolower(trim((string)($candidateAlbum['institute_prefix'] ?? '')));
            if ($normalizedPrefix === 'all' || in_array($candPrefix, [$normalizedPrefix, 'all', ''], true)) {
                $activeAlbum = $candidateAlbum;
                $stmt = $pdo->prepare("SELECT * FROM `gallery_photos` WHERE album_id = ? ORDER BY id DESC");
                $stmt->execute([$album_id]);
                $photos = $stmt->fetchAll();
            }
        }
    } catch (PDOException $e) {
        $error = $error !== '' ? $error : logAndFriendlyDbError($e, 'album_detail_fetch', 'Failed to load album details.');
    }
}

?>
<?php include 'nav_header.php'; ?>
<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php include 'loader.php'; ?>

<style>
    /* Ensure clean document-level vertical scrolling without altering theme colors or layout */
    html {
        height: auto !important;
        min-height: 100%;
        overflow-x: clip !important;
        overflow-y: auto !important;
    }
    body:not(.modal-open) {
        height: auto !important;
        min-height: 100vh !important;
        overflow-x: clip !important;
        overflow-y: visible !important;
    }
    #main-wrapper {
        opacity: 1 !important;
        overflow: visible !important;
        height: auto !important;
        min-height: calc(100vh - var(--dz-header-height, 4.5rem));
    }
    #main-wrapper .content-body {
        height: auto !important;
        min-height: calc(100vh - var(--dz-header-height, 4.5rem)) !important;
        overflow: visible !important;
    }
    .anrf-modal-backdrop:not(.anrf-modal-active) {
        pointer-events: none !important;
    }
    body.sidebar-collapsed .footer {
        padding-left: 0 !important;
    }
    @media (max-width: 767px) {
        .footer {
            padding-left: 0 !important;
        }
    }
    .album-list-item {
        cursor: pointer;
    }
    .album-select-link {
        flex: 1 1 auto;
        min-width: 0;
        text-decoration: none;
        color: inherit;
    }
    .album-item-actions {
        flex-shrink: 0;
    }
    @media (max-width: 575px) {
        .album-list-item {
            flex-wrap: wrap;
            gap: 10px;
        }
        .album-item-actions {
            margin-left: 0 !important;
        }
    }
</style>

<div id="main-wrapper">
    <div class="content-body default-height">
        <div class="container-fluid">
            
            <?php include 'institute_banner.php'; ?>

            <div class="page-titles">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active"><a href="javascript:void(0)">Gallery Albums</a></li>
                </ol>
            </div>

            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Success!</strong> Action processed successfully.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error:</strong> <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="row">
                <!-- LEFT COLUMN: ALBUMS LIST -->
                <div class="col-xl-5 col-lg-12 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title">Gallery Albums / Workshops</h4>
                            <button type="button" class="btn btn-success btn-sm text-white px-3" onclick="openAddAlbumModal()" style="background-color: var(--bs-btn-bg, #00c853) !important; border-color: var(--bs-btn-bg, #00c853) !important; color: #ffffff !important; border-radius: 4px; font-weight: 600;">
                                <i class="fa fa-plus me-1"></i> New Album
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="list-group">
                                <?php if (empty($albums)): ?>
                                    <div class="text-center text-muted p-4">No gallery albums created.</div>
                                <?php else: ?>
                                    <?php foreach ($albums as $al):
                                        $alId = (int)$al['id'];
                                        $alSelectUrl = buildNavUrl('gallery_albums_management.php?album_id=' . $alId);
                                        $alJson = htmlspecialchars(json_encode($al, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                    ?>
                                        <div class="list-group-item list-group-item-action album-list-item d-flex justify-content-between align-items-center mb-2 rounded border <?= $album_id === $alId ? 'bg-light border-primary' : '' ?>" style="padding: 15px;" data-album-id="<?= $alId ?>" data-album-url="<?= htmlspecialchars($alSelectUrl, ENT_QUOTES, 'UTF-8') ?>">
                                            <a href="<?= htmlspecialchars($alSelectUrl, ENT_QUOTES, 'UTF-8') ?>" class="album-select-link">
                                                <h5 class="mb-1" style="font-weight: 700; color: #1e3a8a; overflow-wrap: break-word;"><?= htmlspecialchars($al['album_name']) ?></h5>
                                                <small class="text-muted"><i class="fa fa-calendar me-1"></i> <?= ($al['album_date'] && strpos($al['album_date'], '0000-00-00') !== 0) ? date('M d, Y', strtotime($al['album_date'])) : 'No Date' ?></small>
                                            </a>
                                            <div class="ms-2 d-flex gap-1 album-item-actions" onclick="event.stopPropagation();">
                                                <button type="button" class="btn btn-info btn-xs" onclick="event.stopPropagation(); viewAlbum(<?= $alJson ?>)"><i class="fa fa-eye"></i> View</button>
                                                <button type="button" class="btn btn-warning btn-xs" onclick="event.stopPropagation(); openEditAlbumModal(<?= $alJson ?>)"><i class="fa fa-pencil"></i> Edit</button>
                                                <button type="button" class="btn btn-danger btn-xs" onclick="event.preventDefault(); event.stopPropagation(); confirmDeleteAlbum(<?= $alId ?>, <?= htmlspecialchars(json_encode($al['album_name']), ENT_QUOTES, 'UTF-8') ?>)"><i class="fa fa-trash"></i> Delete</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: PHOTOS MANAGER -->
                <div class="col-xl-7 col-lg-12 mb-4">
                    <?php if (!$album_id || !$activeAlbum): ?>
                        <div class="card bg-light border" style="border-style: dashed !important; border-width: 2px !important; min-height: 350px; display: flex; align-items: center; justify-content: center;">
                            <div class="text-center p-4">
                                <i class="fas fa-images text-muted mb-3" style="font-size: 3rem; opacity: 0.5;"></i>
                                <h4 class="text-muted">Select an Album</h4>
                                <p class="text-muted">Choose a gallery album from the left column to upload and manage photos.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Album Detail & Photo Upload Form -->
                        <div class="card">
                            <div class="card-header border-bottom">
                                <div>
                                    <h4 class="card-title mb-1" style="color: #bc2121; font-weight:700;"><?= htmlspecialchars($activeAlbum['album_name']) ?></h4>
                                    <p class="text-muted mb-0" style="font-size: 13px;"><?= htmlspecialchars($activeAlbum['description'] ?: 'No description provided.') ?></p>
                                </div>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php?album_id=' . $album_id), ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data" class="row align-items-end g-3 mb-4 bg-light p-3 rounded border">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="form_type" value="photos">
                                    <div class="col-md-5">
                                        <label class="form-label" style="font-weight:600;">Select Photos *</label>
                                        <input type="file" name="photos[]" class="form-control form-control-sm" multiple accept="image/*" required>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label" style="font-weight:600;">Caption (Optional)</label>
                                        <input type="text" name="caption" class="form-control form-control-sm" placeholder="Caption for these uploads">
                                    </div>
                                    <div class="col-md-2 d-grid">
                                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-upload"></i> Upload</button>
                                    </div>
                                </form>

                                <h5 class="mb-3" style="font-weight:700; color: #334155;">Uploaded Photos (<?= count($photos) ?>)</h5>
                                <div class="row g-3">
                                    <?php if (empty($photos)): ?>
                                        <div class="col-12 text-center text-muted p-4 border rounded" style="border-style: dashed !important;">No photos uploaded to this album yet.</div>
                                    <?php else: ?>
                                        <?php foreach ($photos as $p):
                                            $rawPhotoPath = str_replace('\\', '/', trim((string)($p['photo_path'] ?? '')));
                                            $relPhotoPath = ltrim($rawPhotoPath, '/');
                                            if (strpos($relPhotoPath, '../') === 0) {
                                                $relPhotoPath = substr($relPhotoPath, 3);
                                            }
                                            $encodedPhotoParts = array_map('rawurlencode', explode('/', $relPhotoPath));
                                            $photoSrc = '../' . implode('/', $encodedPhotoParts);
                                            $photoExists = ($relPhotoPath !== '' && file_exists(__DIR__ . '/../' . $relPhotoPath));
                                        ?>
                                            <div class="col-sm-4 col-xs-6">
                                                <div class="card h-100 border p-1 position-relative" style="box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
                                                    <?php if ($photoExists): ?>
                                                        <a href="<?= htmlspecialchars($photoSrc, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                                            <img src="<?= htmlspecialchars($photoSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($p['caption'] ?: 'Photo') ?>" style="width: 100%; height: 150px; object-fit: contain; border-radius: 4px;">
                                                        </a>
                                                    <?php else: ?>
                                                        <div class="d-flex flex-column align-items-center justify-content-center text-center text-muted p-2" style="height: 140px; border-radius: 4px; background: #f8fafc;">
                                                            <i class="fas fa-image mb-1" style="font-size: 1.5rem; opacity: 0.5;"></i>
                                                            <small style="font-size: 11px;">Image unavailable</small>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="p-2" style="font-size: 11px;">
                                                        <span class="text-truncate d-block text-muted"><?= htmlspecialchars($p['caption'] ?: '(No Caption)') ?></span>
                                                    </div>
                                                    <button type="button" class="btn btn-danger btn-xs position-absolute top-0 end-0 m-2" style="padding: 2px 6px; border-radius: 50%; opacity: 0.85;" onclick="confirmDeletePhoto(<?= (int)$p['id'] ?>)" title="Delete Photo" aria-label="Delete Photo">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Hidden POST Forms for CSRF-protected Deletes -->
<form id="deleteAlbumPostForm" method="POST" action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php' . ($album_id ? '?album_id=' . $album_id : '')), ENT_QUOTES, 'UTF-8') ?>" style="display:none;">
    <?= csrfHiddenInput() ?>
    <input type="hidden" name="action" value="delete_album">
    <input type="hidden" name="delete_id" id="delete_album_id_input" value="">
</form>
<form id="deletePhotoPostForm" method="POST" action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php' . ($album_id ? '?album_id=' . $album_id : '')), ENT_QUOTES, 'UTF-8') ?>" style="display:none;">
    <?= csrfHiddenInput() ?>
    <input type="hidden" name="action" value="delete_photo">
    <input type="hidden" name="photo_id" id="delete_photo_id_input" value="">
</form>

<!-- Modal Form for Albums -->
<div class="modal fade" id="albumModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php' . ($album_id ? '?album_id=' . $album_id : '')), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="form_type" value="album">
                <input type="hidden" name="edit_album_id" id="edit_album_id" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="albumModalTitle">Add Gallery Album</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Album / Workshop Title *</label>
                        <input type="text" name="album_name" id="album_name" class="form-control" required placeholder="e.g. Kick off Meeting and Workshop Photos">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Event Date</label>
                        <input type="date" name="album_date" id="album_date" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Album Description</label>
                        <textarea name="description" id="description" class="form-control" rows="3" placeholder="Brief outline/summary of the workshop or event."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Album</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden POST Forms for CSRF-protected Deletes -->
<form id="deleteAlbumPostForm" method="POST" action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php' . ($album_id ? '?album_id=' . $album_id : '')), ENT_QUOTES, 'UTF-8') ?>" style="display:none;">
    <?= csrfHiddenInput() ?>
    <input type="hidden" name="action" value="delete_album">
    <input type="hidden" name="delete_id" id="delete_album_id_input" value="">
</form>
<form id="deletePhotoPostForm" method="POST" action="<?= htmlspecialchars(buildNavUrl('gallery_albums_management.php' . ($album_id ? '?album_id=' . $album_id : '')), ENT_QUOTES, 'UTF-8') ?>" style="display:none;">
    <?= csrfHiddenInput() ?>
    <input type="hidden" name="action" value="delete_photo">
    <input type="hidden" name="photo_id" id="delete_photo_id_input" value="">
</form>

<!-- Required Vendor Scripts for Bootstrap Modal & Admin UI -->
<script src="vendor/global/global.min.js"></script>
<script src="vendor/bootstrap-select/js/bootstrap-select.min.js"></script>
<script src="js/custom.min.js"></script>
<script src="js/dlabnav-init.js"></script>

<script>
    var albumModal = null;

    function getAlbumModal() {
        var modalEl = document.getElementById('albumModal');
        if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
            return null;
        }
        albumModal = bootstrap.Modal.getOrCreateInstance(modalEl);
        return albumModal;
    }

    document.addEventListener("DOMContentLoaded", function() {
        getAlbumModal();

        document.querySelectorAll('.album-list-item[data-album-url]').forEach(function(item) {
            item.addEventListener('click', function(e) {
                if (e.target.closest('.album-item-actions') || e.target.closest('button') || e.target.closest('a.album-select-link')) {
                    return;
                }
                var url = item.getAttribute('data-album-url');
                if (url) {
                    window.location.href = url;
                }
            });
        });
    });

    function openAddAlbumModal() {
        document.getElementById('edit_album_id').value = '';
        document.getElementById('album_name').value = '';
        document.getElementById('album_date').value = '';
        document.getElementById('description').value = '';
        document.getElementById('albumModalTitle').innerText = 'Create Gallery Album';
        var modal = getAlbumModal();
        if (modal) modal.show();
    }

    function openEditAlbumModal(album) {
        document.getElementById('edit_album_id').value = album.id;
        document.getElementById('album_name').value = album.album_name;
        document.getElementById('album_date').value = album.album_date || '';
        document.getElementById('description').value = album.description || '';
        document.getElementById('albumModalTitle').innerText = 'Edit Gallery Album';
        var modal = getAlbumModal();
        if (modal) modal.show();
    }

    function confirmDeleteAlbum(id, name) {
        ANRFModal.confirm({
            title: 'Delete Album?',
            message: `Deleting album "${name || 'this album'}" will permanently delete all its photos! Continue?`,
            confirmText: 'Delete Album',
            onConfirm: function() {
                document.getElementById('delete_album_id_input').value = id;
                document.getElementById('deleteAlbumPostForm').submit();
            }
        });
    }

    function confirmDeletePhoto(photoId) {
        ANRFModal.confirm({
            title: 'Delete Photo?',
            message: 'Are you sure you want to delete this photo?',
            confirmText: 'Delete',
            onConfirm: function() {
                document.getElementById('delete_photo_id_input').value = photoId;
                document.getElementById('deletePhotoPostForm').submit();
            }
        });
    }

    function viewAlbum(album) {
        openKpiRecordViewModal({
            moduleTitle: 'Gallery Album Details',
            recordTitle: album.album_name,
            institutePrefix: album.institute_prefix || 'all',
            extraStatus: 'Album #' + album.id,
            fields: [
                { label: 'Album Name', value: album.album_name, type: 'text', icon: 'fa-solid fa-folder-open' },
                { label: 'Album Date', value: album.album_date || 'No Date Specified', icon: 'fa-solid fa-calendar' },
                { label: 'Description', value: album.description || 'None', type: 'longtext', icon: 'fa-solid fa-align-left' },
                { label: 'Institute Context', value: (album.institute_prefix || 'all').toUpperCase(), type: 'badge', icon: 'fa-solid fa-building-columns' },
                { label: 'Created At', value: album.created_at || 'N/A', icon: 'fa-solid fa-clock' }
            ]
        });
    }
</script>

<?php include 'includes/view_modal.php'; ?>
<?php include 'footer.php'; ?>
