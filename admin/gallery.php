<?php
require_once 'auth_check.php';
require_once 'role_access.php';
require_once 'includes/csrf.php';
require_once 'includes/flash.php';
require_once 'includes/list_toolbar.php';
require_once 'includes/empty_state.php';
require_once 'includes/audit_log.php';

// Auth Guard: Only Super Admin / Hub Admin can manage drive event links
if (!isSuperAdmin()) {
    header("Location: dashboard.php");
    exit();
}

$prefix = resolveAdminPrefix($_GET['prefix'] ?? null);

if (!isValidPrefix($prefix)) {
    die('Invalid institute configuration. Please contact admin.');
}

ensureCsrfToken();

// ── Database ────────────────────────────────────────────────────────────────
require_once 'config/db.php';

$error   = '';
$reopenModal = false;
$formValues = [
    'edit_id' => '',
    'target_institute' => ($prefix !== 'all') ? $prefix : '',
    'event_name' => '',
    'coordinator_name' => '',
    'event_date' => '',
    'photos_drive_link' => '',
    'category' => '',
    'description' => '',
];

$targetPrefix = ($prefix === 'all') ? '' : $prefix;
$table = $targetPrefix !== '' ? "{$targetPrefix}_gallery_events" : "uoh_gallery_events";

// 1. HANDLE DELETE (POST ONLY with CSRF validation)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        requireCsrfPost();
        $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        $deletePrefix = trim($_POST['target_institute'] ?? '');
        if (!$deleteId || $deleteId <= 0) {
            $error = 'Invalid event record selected for deletion.';
        } elseif (!in_array($deletePrefix, $adminAllowedPrefixes, true) || !canEditInstitute($deletePrefix)) {
            $error = 'You are not allowed to delete records for this institute.';
        } else {
            $deleteTable = "{$deletePrefix}_gallery_events";
            $stmtName = $pdo->prepare("SELECT * FROM `$deleteTable` WHERE id = :id");
            $stmtName->execute([':id' => $deleteId]);
            $oldGalRow = $stmtName->fetch(PDO::FETCH_ASSOC);
            $evTitle = $oldGalRow['event_name'] ?? 'Event #' . $deleteId;

            $stmt = $pdo->prepare("DELETE FROM `$deleteTable` WHERE id = :id");
            $stmt->execute([':id' => $deleteId]);
            if ($oldGalRow) {
                logPagesAudit(
                    $pdo,
                    $deleteTable,
                    (int)$deleteId,
                    'DELETE',
                    json_encode($oldGalRow, JSON_UNESCAPED_UNICODE),
                    null
                );
            }
            setFlash('success', "Event photo link \"{$evTitle}\" deleted.");
            adminRedirect();
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'gallery_delete', 'Failed to delete the drive event link. Please try again.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// 2. HANDLE FORM SUBMISSIONS (ADD OR EDIT)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') !== 'delete') {
    $edit_id_raw = trim($_POST['edit_id'] ?? '');
    $edit_id = !empty($edit_id_raw) ? (int)$edit_id_raw : null;
    $formValues = [
        'edit_id' => $edit_id_raw,
        'target_institute' => trim($_POST['target_institute'] ?? ($edit_id ? '' : ($prefix !== 'all' ? $prefix : ''))),
        'event_name' => trim($_POST['event_name'] ?? ''),
        'coordinator_name' => trim($_POST['coordinator_name'] ?? ''),
        'event_date' => trim($_POST['event_date'] ?? ''),
        'photos_drive_link' => trim($_POST['photos_drive_link'] ?? ''),
        'category' => trim($_POST['category'] ?? 'General'),
        'description' => trim($_POST['description'] ?? ''),
    ];
    try {
        requireCsrfPost();
        $event_name        = $formValues['event_name'];
        $coordinator_name  = $formValues['coordinator_name'];
        $event_date        = $formValues['event_date'];
        $photos_drive_link = $formValues['photos_drive_link'];
        $category          = $formValues['category'] ?: 'General';
        $description       = $formValues['description'];

        $requestedInst = $formValues['target_institute'];
        if (!$edit_id && $requestedInst === '' && $prefix !== 'all') {
            $requestedInst = $prefix;
        }
        if ($edit_id && $requestedInst === '') {
            // If omitted on EDIT, find the record's existing institute table rather than using header prefix
            foreach ($adminAllowedPrefixes as $candPfx) {
                $candStmt = $pdo->prepare("SELECT id FROM `{$candPfx}_gallery_events` WHERE id = :id");
                $candStmt->execute([':id' => $edit_id]);
                if ($candStmt->fetchColumn()) {
                    $requestedInst = $candPfx;
                    $formValues['target_institute'] = $candPfx;
                    break;
                }
            }
        }

        if ($event_name === '') {
            $error = 'Event Name is required.';
            $reopenModal = true;
        } elseif ($photos_drive_link !== '' && !isSafeGoogleDriveUrl($photos_drive_link)) {
            $error = 'Photos Drive Link must be an https:// URL on drive.google.com or docs.google.com.';
            $reopenModal = true;
        } elseif (!in_array($requestedInst, $adminAllowedPrefixes, true)) {
            $error = 'Please select a valid target institute.';
            $reopenModal = true;
        } elseif (!canEditInstitute($requestedInst)) {
            $error = 'You are not allowed to update records for this institute.';
            $reopenModal = true;
        } else {
            $postTable = "{$requestedInst}_gallery_events";
            if ($edit_id) {
                $stmt = $pdo->prepare("
                    UPDATE `$postTable` SET
                        event_name        = :event_name,
                        coordinator_name  = :coordinator_name,
                        event_date        = :event_date,
                        photos_drive_link = :photos_drive_link,
                        category          = :category,
                        description       = :description
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':event_name'        => $event_name,
                    ':coordinator_name'  => $coordinator_name,
                    ':event_date'        => $event_date ?: null,
                    ':photos_drive_link' => $photos_drive_link,
                    ':category'          => $category,
                    ':description'       => $description,
                    ':id'                => $edit_id,
                ]);
                setFlash('success', "Event photo link \"{$event_name}\" updated.");
                adminRedirect();
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO `$postTable`
                        (event_name, coordinator_name, event_date, photos_drive_link, category, description, created_at)
                    VALUES
                        (:event_name, :coordinator_name, :event_date, :photos_drive_link, :category, :description, NOW())
                ");
                $stmt->execute([
                    ':event_name'        => $event_name,
                    ':coordinator_name'  => $coordinator_name,
                    ':event_date'        => $event_date ?: null,
                    ':photos_drive_link' => $photos_drive_link,
                    ':category'          => $category,
                    ':description'       => $description,
                ]);
                setFlash('success', "Event photo link \"{$event_name}\" added for " . getInstituteLabel($requestedInst) . ".");
                adminRedirect();
            }
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'gallery_save', 'Could not save the drive event link. Please try again.');
        $reopenModal = true;
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
        $reopenModal = true;
    }
}

// 3. FILTERS & FETCH RECORDS
$search = trim($_GET['search'] ?? '');
$filterCategory = trim($_GET['category'] ?? '');
$filterInstitute = ($prefix === 'all') ? trim($_GET['inst'] ?? '') : '';
$pg = getPaginationState(10);

$allEvents = [];
try {
    if ($prefix === 'all') {
        $unionQueries = [];
        foreach ($adminAllowedPrefixes as $pfx) {
            if ($filterInstitute !== '' && $filterInstitute !== $pfx) continue;
            $unionQueries[] = "SELECT *, '$pfx' AS institute_prefix FROM `{$pfx}_gallery_events`";
        }
        if (!empty($unionQueries)) {
            $sql = implode(" UNION ALL ", $unionQueries) . " ORDER BY event_date DESC, id DESC";
            $stmt = $pdo->query($sql);
            $allEvents = $stmt->fetchAll();
        }
    } else {
        $stmt = $pdo->query("SELECT *, '$prefix' AS institute_prefix FROM `$table` ORDER BY event_date DESC, id DESC");
        $allEvents = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error = $error !== '' ? $error : logAndFriendlyDbError($e, 'gallery_fetch', 'Could not load gallery event links. Please refresh and try again.');
}

// Stats & distinct categories from unfiltered set
$total_events = count($allEvents);
$unique_coords = [];
$upcoming_count = 0;
$categories_list = [];
$current_time = time();

foreach ($allEvents as $ev) {
    if (!empty(trim((string)$ev['coordinator_name']))) {
        $unique_coords[trim((string)$ev['coordinator_name'])] = true;
    }
    if (!empty($ev['event_date']) && strtotime($ev['event_date']) > $current_time) {
        $upcoming_count++;
    }
    $cat = trim((string)($ev['category'] ?: 'General'));
    $categories_list[$cat] = $cat;
}
ksort($categories_list);
$total_coordinators = count($unique_coords);
$total_categories = count($categories_list);

// Apply search & category filter
$filteredEvents = array_values(array_filter($allEvents, function ($ev) use ($search, $filterCategory) {
    if ($filterCategory !== '' && strcasecmp(trim((string)($ev['category'] ?: 'General')), $filterCategory) !== 0) {
        return false;
    }
    if ($search !== '') {
        $haystack = strtolower(($ev['event_name'] ?? '') . ' ' . ($ev['coordinator_name'] ?? '') . ' ' . ($ev['description'] ?? ''));
        if (strpos($haystack, strtolower($search)) === false) {
            return false;
        }
    }
    return true;
}));

$total_records = count($filteredEvents);
$total_pages = max(1, (int)ceil($total_records / $pg['per_page']));
$currentPageNum = min($pg['page'], $total_pages);
$offset = ($currentPageNum - 1) * $pg['per_page'];
$events = array_slice($filteredEvents, $offset, $pg['per_page']);
$isFiltered = ($search !== '' || $filterCategory !== '' || $filterInstitute !== '');
?>
<?php include 'nav_header.php'; ?>
<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php include 'loader.php'; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
<style>
    .cat-pill { display: inline-block; font-size: 10px; font-weight: 700; color: #0d47a1; background-color: #e3f2fd; padding: 3px 9px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.04em; }
    .drive-link-btn { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 600; color: #166534; background: #dcfce7; padding: 4px 10px; border-radius: 6px; text-decoration: none !important; }
    .drive-link-btn:hover { background: #bbf7d0; color: #166534; }
</style>

<div id="main-wrapper">
    <div class="content-body default-height">
        <div class="container-fluid">

            <?php include 'institute_banner.php'; ?>

            <?php
            renderPagesHeader(
                'Drive Event Links',
                'Manage Google Drive photo folder links for past and upcoming events displayed in the public Gallery.'
            );
            renderFlashMessages($error);
            ?>

            <!-- ── KPI CARDS ── -->
            <div class="row mb-4">
                <div class="col-xl-3 col-sm-6 mb-3">
                    <div class="card stat-card stat-card-1 text-center">
                        <div class="small fw-semibold mb-1"><i class="fa-solid fa-camera me-1"></i> Total Events</div>
                        <div class="fs-2 fw-bold"><?= $total_events ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-3">
                    <div class="card stat-card stat-card-2 text-center">
                        <div class="small fw-semibold mb-1"><i class="fa-solid fa-user-tie me-1"></i> Coordinators</div>
                        <div class="fs-2 fw-bold"><?= $total_coordinators ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-3">
                    <div class="card stat-card stat-card-3 text-center">
                        <div class="small fw-semibold mb-1"><i class="fa-solid fa-calendar-check me-1"></i> Upcoming</div>
                        <div class="fs-2 fw-bold"><?= $upcoming_count ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-3">
                    <div class="card stat-card stat-card-4 text-center">
                        <div class="small fw-semibold mb-1"><i class="fa-solid fa-layer-group me-1"></i> Categories</div>
                        <div class="fs-2 fw-bold"><?= $total_categories ?></div>
                    </div>
                </div>
            </div>

            <!-- ── EVENTS TABLE ── -->
            <div class="card pages-card">
                <?php
                $addBtnHtml = canEditInstitute($prefix)
                    ? '<button type="button" class="btn btn-sm btn-pages-primary" data-bs-toggle="modal" data-bs-target="#galleryModal" id="addNewBtn"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Event Photo Link</button>'
                    : '';
                $toolbarFilters = [
                    [
                        'name' => 'category',
                        'label' => 'Category',
                        'value' => $filterCategory,
                        'options' => ['' => 'All Categories'] + $categories_list,
                    ],
                ];
                if ($prefix === 'all') {
                    $instOpts = ['' => 'All Institutes'];
                    foreach ($adminAllowedPrefixes as $ap) {
                        $instOpts[$ap] = getInstituteLabel($ap);
                    }
                    $toolbarFilters[] = [
                        'name' => 'inst',
                        'label' => 'Institute',
                        'value' => $filterInstitute,
                        'options' => $instOpts,
                    ];
                }
                renderListToolbar([
                    'action' => 'gallery.php',
                    'search' => $search,
                    'search_placeholder' => 'Search event name or coordinator...',
                    'filters' => $toolbarFilters,
                    'per_page' => $pg['per_page'],
                    'add_button_html' => $addBtnHtml,
                    'clear_url' => buildNavUrl('gallery.php'),
                ]);
                ?>

                <?php if (empty($events)): ?>
                    <?php renderEmptyState(
                        'fa-solid fa-link',
                        'No event photo links yet',
                        'Add Google Drive shared folder links so visitors can browse event photos on the public site.',
                        $addBtnHtml,
                        $isFiltered,
                        buildNavUrl('gallery.php')
                    ); ?>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table pages-table pages-table-mobile align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 55px; text-align: center;">S.No</th>
                                    <th>Event Name</th>
                                    <?php if ($prefix === 'all'): ?><th>Institute</th><?php endif; ?>
                                    <th>Coordinator</th>
                                    <th>Date</th>
                                    <th>Category</th>
                                    <th>Photos Drive Link</th>
                                    <th style="width: 130px; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $rowCounter = $offset + 1; foreach ($events as $ev): ?>
                                    <tr>
                                        <td data-label="S.No" style="text-align: center;">
                                            <span class="pages-index-badge"><?= $rowCounter++ ?></span>
                                        </td>
                                        <td data-label="Event Name">
                                            <strong class="text-dark d-block"><?= htmlspecialchars($ev['event_name'] ?: 'Unnamed Event') ?></strong>
                                            <?php if (!empty($ev['description'])): ?>
                                            <small style="color: #000000;"><?= htmlspecialchars(mb_substr($ev['description'], 0, 70)) ?><?= mb_strlen($ev['description']) > 70 ? '&hellip;' : '' ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <?php if ($prefix === 'all'): ?>
                                        <td data-label="Institute">
                                            <span class="badge bg-primary"><?= htmlspecialchars(getInstituteLabel($ev['institute_prefix'] ?? 'uoh')) ?></span>
                                        </td>
                                        <?php endif; ?>
                                        <td data-label="Coordinator">
                                            <?= htmlspecialchars($ev['coordinator_name'] ?: '—') ?>
                                        </td>
                                        <td data-label="Date">
                                            <span class="fw-semibold"><?= !empty($ev['event_date']) ? date('d M Y', strtotime($ev['event_date'])) : '—' ?></span>
                                        </td>
                                        <td data-label="Category">
                                            <span class="cat-pill"><?= htmlspecialchars($ev['category'] ?: 'General') ?></span>
                                        </td>
                                        <td data-label="Drive Link">
                                            <?php if (!empty($ev['photos_drive_link'])): ?>
                                            <a href="<?= htmlspecialchars($ev['photos_drive_link']) ?>" target="_blank" rel="noopener noreferrer" class="drive-link-btn">
                                                <i class="fa-brands fa-google-drive"></i> Open Folder
                                            </a>
                                            <?php else: ?>
                                            <span class="small fst-italic" style="color: #000000;">No link added</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Actions" class="text-end">
                                            <div class="pages-row-actions">
                                                <button type="button"
                                                        class="btn btn-action-icon btn-action-view view-kpi-btn"
                                                        data-record="<?= htmlspecialchars(json_encode($ev), ENT_QUOTES, 'UTF-8') ?>"
                                                        data-bs-toggle="tooltip" title="View details" aria-label="View details">
                                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                                </button>
                                                <?php if (canEditInstitute($prefix)): ?>
                                                <button type="button"
                                                        class="btn btn-action-icon btn-action-edit edit-btn"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#galleryModal"
                                                        data-id="<?= (int)$ev['id'] ?>"
                                                        data-institute="<?= htmlspecialchars($ev['institute_prefix'] ?? $prefix) ?>"
                                                        data-event="<?= htmlspecialchars($ev['event_name']) ?>"
                                                        data-coordinator="<?= htmlspecialchars($ev['coordinator_name'] ?? '') ?>"
                                                        data-date="<?= htmlspecialchars($ev['event_date'] ?? '') ?>"
                                                        data-drive="<?= htmlspecialchars($ev['photos_drive_link'] ?? '') ?>"
                                                        data-category="<?= htmlspecialchars($ev['category'] ?? 'General') ?>"
                                                        data-description="<?= htmlspecialchars($ev['description'] ?? '') ?>"
                                                        title="Edit event link" aria-label="Edit event link">
                                                    <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                                                </button>
                                                <button type="button"
                                                        class="btn btn-action-icon btn-action-delete js-pages-delete"
                                                        data-id="<?= (int)$ev['id'] ?>"
                                                        data-institute="<?= htmlspecialchars($ev['institute_prefix'] ?? $prefix) ?>"
                                                        data-item-name="<?= htmlspecialchars($ev['event_name'] ?: 'this event') ?>"
                                                        data-form-action="<?= htmlspecialchars(buildNavUrl('gallery.php')) ?>"
                                                        data-bs-toggle="tooltip" title="Delete event link" aria-label="Delete event link">
                                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php renderPaginationBar($currentPageNum, $total_pages, $total_records, $pg['per_page'], ['search' => $search, 'category' => $filterCategory, 'inst' => $filterInstitute], 'event photo links'); ?>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- ── ADD / EDIT MODAL ── -->
    <div class="modal fade" id="galleryModal" tabindex="-1" aria-labelledby="galleryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg,#024283,#1565c0); color:#fff; border:none;">
                    <h5 class="modal-title" id="galleryModalLabel" style="color:#fff;">
                        <i class="fa-solid fa-camera me-2"></i>Add Event Photo Link
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="modalForm" action="<?= htmlspecialchars(buildNavUrl('gallery.php')) ?>" data-pages-validate="true" novalidate>
                    <?= csrfHiddenInput() ?>
                    <div class="modal-body">
                        <input type="hidden" name="edit_id" id="modal_edit_id" value="<?= htmlspecialchars($formValues['edit_id']) ?>">
                        <input type="hidden" name="target_institute" id="modal_target_institute" value="<?= htmlspecialchars($formValues['target_institute']) ?>">

                        <?php if ($prefix === 'all'): ?>
                        <div class="row" id="modal_institute_row">
                            <div class="col-md-12 mb-3">
                                <label for="modal_institute_select" class="form-label fw-semibold">Institute <span class="text-danger">*</span></label>
                                <select id="modal_institute_select" class="form-select" required>
                                    <option value="">-- Select Institute --</option>
                                    <?php foreach ($adminAllowedPrefixes as $pfx): ?>
                                        <option value="<?= htmlspecialchars($pfx) ?>" <?= ($formValues['target_institute'] === $pfx) ? 'selected' : '' ?>><?= htmlspecialchars(getInstituteFullName($pfx)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="modal_event_name" class="form-label fw-semibold">Event Name <span class="text-danger">*</span></label>
                                <input type="text" name="event_name" id="modal_event_name" class="form-control" value="<?= htmlspecialchars($formValues['event_name']) ?>" placeholder="e.g. Annual Research Symposium 2025" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="modal_category" class="form-label fw-semibold">Category</label>
                                <input type="text" name="category" id="modal_category" class="form-control" list="category-list" value="<?= htmlspecialchars($formValues['category']) ?>" placeholder="e.g. Symposium, Workshop">
                                <datalist id="category-list">
                                    <option value="Symposium">
                                    <option value="Conference">
                                    <option value="Workshop">
                                    <option value="Ceremony">
                                    <option value="Field Visit">
                                    <option value="Meeting">
                                    <option value="Awards">
                                    <option value="General">
                                </datalist>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="modal_coordinator_name" class="form-label fw-semibold">Coordinator Name</label>
                                <input type="text" name="coordinator_name" id="modal_coordinator_name" class="form-control" value="<?= htmlspecialchars($formValues['coordinator_name']) ?>" placeholder="e.g. Dr. Meena Iyer">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="modal_event_date" class="form-label fw-semibold">Date of Event</label>
                                <input type="text" name="event_date" id="modal_event_date" class="form-control" value="<?= htmlspecialchars($formValues['event_date']) ?>" placeholder="Select date" autocomplete="off">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="modal_photos_drive_link" class="form-label fw-semibold">
                                    <i class="fa-brands fa-google-drive me-1 text-success"></i>
                                    Photos Drive Link
                                </label>
                                <div class="input-group">
                                    <input type="url" name="photos_drive_link" id="modal_photos_drive_link" class="form-control" value="<?= htmlspecialchars($formValues['photos_drive_link']) ?>" placeholder="https://drive.google.com/drive/folders/...">
                                    <button type="button" class="btn btn-cancel-blue" id="testDriveLinkBtn" title="Test link in a new tab">
                                        <i class="fa-solid fa-arrow-up-right-from-square me-1" aria-hidden="true"></i>Test link
                                    </button>
                                </div>
                                <small style="color: #000000;">Paste an https:// Google Drive or Docs URL (drive.google.com / docs.google.com).</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="modal_description" class="form-label fw-semibold">Event Description / Notes</label>
                                <textarea name="description" id="modal_description" rows="3" class="form-control" placeholder="Brief description of the event..."><?= htmlspecialchars($formValues['description']) ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-cancel-blue" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-pages-primary" id="modalSubmitBtn" data-loading-text="Saving...">Save Event</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="vendor/global/global.min.js"></script>
<script src="vendor/bootstrap-select/js/bootstrap-select.min.js"></script>
<script src="js/custom.min.js"></script>
<script src="js/dlabnav-init.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    // ── READ-ONLY VIEW MODAL TRIGGER
    const viewKpiBtns = document.querySelectorAll('.view-kpi-btn');
    viewKpiBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            if (!this.dataset.record) return;
            const rec = JSON.parse(this.dataset.record);
            const instPrefix = rec.institute_prefix || "<?= htmlspecialchars($prefix !== 'all' ? $prefix : 'uoh') ?>";
            const instName = (typeof getInstituteFullName === 'function') ? getInstituteFullName(instPrefix) : instPrefix.toUpperCase();

            openKpiRecordViewModal({
                moduleTitle: 'Gallery Event Details',
                recordTitle: rec.event_name || 'Untitled Event',
                institutePrefix: instPrefix,
                instituteName: instName,
                extraStatus: rec.category ? `Category: ${rec.category}` : null,
                fields: [
                    { label: 'Event Name', value: rec.event_name, fullWidth: true, icon: 'fa-solid fa-camera' },
                    { label: 'Coordinator Name', value: rec.coordinator_name, icon: 'fa-solid fa-user-tie' },
                    { label: 'Category', value: rec.category, icon: 'fa-solid fa-folder' },
                    { label: 'Event Date', value: rec.event_date ? formatDate(rec.event_date) : null, icon: 'fa-solid fa-calendar-days' },
                    { label: 'Google Drive Photos Folder', value: rec.photos_drive_link, type: 'link', linkText: 'Open Photos Drive Folder', icon: 'fa-brands fa-google-drive' },
                    { label: 'Description', value: rec.description, type: 'longtext', icon: 'fa-solid fa-align-left' }
                ]
            });
        });
    });

    const addNewBtn    = document.getElementById('addNewBtn');
    const editButtons  = document.querySelectorAll('.edit-btn');
    const modalTitle   = document.getElementById('galleryModalLabel');
    const modalSubmitBtn = document.getElementById('modalSubmitBtn');
    const modalForm    = document.getElementById('modalForm');
    const targetInstHidden = document.getElementById('modal_target_institute');
    const instSelect = document.getElementById('modal_institute_select');
    const activePagePrefix = "<?= htmlspecialchars($prefix, ENT_QUOTES, 'UTF-8') ?>";
    const driveInput = document.getElementById('modal_photos_drive_link');
    const testDriveBtn = document.getElementById('testDriveLinkBtn');

    function isValidDriveLink(val) {
        if (!val) return true;
        try {
            const u = new URL(val);
            return u.protocol === 'https:' && (u.hostname === 'drive.google.com' || u.hostname === 'docs.google.com');
        } catch (e) {
            return false;
        }
    }

    if (modalForm) {
        modalForm._customValidate = function (showErr) {
            if (driveInput && driveInput.value.trim() !== '' && !isValidDriveLink(driveInput.value.trim())) {
                showErr(driveInput, 'Enter an https:// URL on drive.google.com or docs.google.com.');
                return false;
            }
            return true;
        };
    }

    if (testDriveBtn && driveInput) {
        testDriveBtn.addEventListener('click', function () {
            const val = driveInput.value.trim();
            if (!val) {
                if (window.PagesUI) window.PagesUI.showFieldError(driveInput, 'Paste a Google Drive URL first to test it.');
                driveInput.focus();
                return;
            }
            if (!isValidDriveLink(val)) {
                if (window.PagesUI) window.PagesUI.showFieldError(driveInput, 'URL must start with https://drive.google.com or https://docs.google.com.');
                driveInput.focus();
                return;
            }
            window.open(val, '_blank', 'noopener,noreferrer');
        });
    }

    const datePicker = flatpickr("#modal_event_date", {
        enableTime: false,
        dateFormat: "Y-m-d",
        altInput:   true,
        altFormat:  "d M, Y"
    });

    if (instSelect) {
        instSelect.addEventListener('change', function () {
            if (targetInstHidden) {
                targetInstHidden.value = this.value;
            }
        });
    }

    function enableForm() {
        modalForm.querySelectorAll('input, textarea, select').forEach(el => {
            el.disabled = false;
            el.readOnly = false;
        });
    }
    function disableForm() {
        modalForm.querySelectorAll('input, textarea, select').forEach(el => {
            el.disabled = true;
            el.readOnly = true;
        });
    }

    if (addNewBtn) {
        addNewBtn.addEventListener('click', function () {
            modalForm.reset();
            datePicker.clear();
            document.getElementById('modal_edit_id').value = '';
            if (instSelect) {
                instSelect.disabled = false;
                instSelect.required = true;
                instSelect.value = '';
                if (targetInstHidden) targetInstHidden.value = '';
            } else if (targetInstHidden) {
                targetInstHidden.value = (activePagePrefix !== 'all') ? activePagePrefix : '';
            }
            modalTitle.innerHTML = '<i class="fa-solid fa-camera me-2"></i>Add Event Photo Link';
            modalSubmitBtn.innerText = 'Save Event';
            modalSubmitBtn.style.display = 'block';
            enableForm();
        });
    }

    editButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const isViewOnly = this.getAttribute('data-view-only') === 'true';
            const rowInst = this.getAttribute('data-institute') || (activePagePrefix !== 'all' ? activePagePrefix : '');

            document.getElementById('modal_edit_id').value           = this.getAttribute('data-id');
            document.getElementById('modal_event_name').value        = this.getAttribute('data-event');
            document.getElementById('modal_coordinator_name').value  = this.getAttribute('data-coordinator');
            document.getElementById('modal_photos_drive_link').value = this.getAttribute('data-drive');
            document.getElementById('modal_category').value          = this.getAttribute('data-category');
            document.getElementById('modal_description').value       = this.getAttribute('data-description');
            if (targetInstHidden) targetInstHidden.value = rowInst;

            const dateVal = this.getAttribute('data-date');
            if (dateVal) {
                datePicker.setDate(dateVal, true);
            } else {
                datePicker.clear();
            }

            if (isViewOnly) {
                modalTitle.innerHTML = '<i class="fa-solid fa-eye me-2"></i>View Event Photo Link';
                modalSubmitBtn.style.display = 'none';
                disableForm();
            } else {
                modalTitle.innerHTML = '<i class="fa-solid fa-pencil me-2"></i>Edit Event Photo Link';
                modalSubmitBtn.innerText = 'Save Changes';
                modalSubmitBtn.style.display = 'block';
                enableForm();
                if (instSelect) {
                    instSelect.value = rowInst;
                    instSelect.disabled = true;
                    instSelect.required = false;
                }
            }
        });
    });

    <?php if ($reopenModal): ?>
    const galleryModalEl = document.getElementById('galleryModal');
    if (galleryModalEl && window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(galleryModalEl).show();
    }
    <?php endif; ?>
});
</script>

<?php include 'includes/view_modal.php'; ?>
<?php include 'footer.php'; ?>
