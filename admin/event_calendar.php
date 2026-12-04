<?php
require_once 'auth_check.php';
require_once 'role_access.php';
require_once 'includes/csrf.php';
require_once 'includes/flash.php';
require_once 'includes/list_toolbar.php';
require_once 'includes/empty_state.php';

// Auth Guard: Only Super Admin / Hub Admin can manage event calendar
if (!isSuperAdmin()) {
    header("Location: dashboard.php");
    exit();
}

$is_super = isSuperAdmin();
$user_prefix = $_SESSION['institute_prefix'];
$active_prefix = resolveAdminPrefix($_GET['prefix'] ?? null);

// Generate CSRF Token for Form Security
ensureCsrfToken();

// ── Database & logic ─────────────────────────────────────────────────────────
require_once 'config/db.php';
require_once '../events_helper.php';

$error   = '';
$reopenModal = false;
$formValues = [];

// Always sync event statuses based on current date/time (IST)
syncAllEventStatuses($pdo);

// 1. HANDLE DELETE ACTION (POST ONLY with CSRF validation)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        requireCsrfPost();
        if (!$is_super) {
            $error = 'Only Hub Admins are allowed to delete events.';
        } else {
            $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$deleteId || $deleteId <= 0) {
                $error = 'Invalid event selected for deletion.';
            } else {
                $stmt = $pdo->prepare("SELECT title, image, qr_code_image FROM `events` WHERE id = :id");
                $stmt->execute([':id' => $deleteId]);
                $row = $stmt->fetch();

                $stmt = $pdo->prepare("DELETE FROM `events` WHERE id = :id");
                $stmt->execute([':id' => $deleteId]);

                if ($row && !empty($row['image']) && file_exists('../' . $row['image'])) {
                    @unlink('../' . $row['image']);
                }
                if ($row && !empty($row['qr_code_image']) && file_exists('../' . $row['qr_code_image'])) {
                    @unlink('../' . $row['qr_code_image']);
                }
                $evTitle = $row['title'] ?? ('Event #' . $deleteId);
                setFlash('success', "Event \"{$evTitle}\" deleted.");
                adminRedirect();
            }
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'event_delete', 'Failed to delete the event. Please try again.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// 3. HANDLE FORM SUBMISSIONS (ADD OR UPDATE FROM MODALS)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') !== 'delete') {
    $newBannerPath = null;
    $newQrPath = null;
    $formValues = $_POST;
    try {
        requireCsrfPost();
        if (!$is_super) {
            throw new RuntimeException('Only Hub Admins are allowed to edit or add events.');
        }
        $title                   = trim($_POST['title'] ?? '');
        $description             = trim($_POST['description'] ?? '');
        $university_id           = trim($_POST['university_id'] ?? ($active_prefix ?: 'all'));
        $event_date              = trim($_POST['event_date'] ?? '');
        $end_date                = !empty($_POST['end_date']) ? trim($_POST['end_date']) : $event_date;
        $start_time              = trim($_POST['start_time'] ?? '');
        $end_time                = trim($_POST['end_time'] ?? '');
        $venue                   = trim($_POST['venue'] ?? '');
        $event_type              = trim($_POST['event_type'] ?? '');
        $visibility              = in_array($_POST['visibility'] ?? 'public', ['public', 'university_only'], true) ? $_POST['visibility'] : 'public';
        $status                  = getEventStatus([
            'event_date' => $event_date,
            'end_date'   => $end_date,
            'start_time' => $start_time,
            'end_time'   => $end_time
        ]);
        $publish_status          = isset($_POST['publish_status']) ? 1 : 0;
        $coordinator             = trim($_POST['coordinator'] ?? '');
        $resource_person         = trim($_POST['resource_person'] ?? '');
        $organizer               = trim($_POST['organizer'] ?? '');
        $chief_patron            = trim($_POST['chief_patron'] ?? '');
        $patrons                 = trim($_POST['patrons'] ?? '');
        $convener                = trim($_POST['convener'] ?? '');
        $organising_committee    = trim($_POST['organising_committee'] ?? '');
        $registration_guidelines = trim($_POST['registration_guidelines'] ?? '');
        $training_schedule       = trim($_POST['training_schedule'] ?? '');
        $edit_id                 = !empty($_POST['edit_id']) ? (int)$_POST['edit_id'] : null;

        if ($title === '' || $event_date === '' || $start_time === '' || $end_time === '' || $venue === '') {
            throw new RuntimeException('Please fill in all required fields (Title, Start Date, Start Time, End Time, Venue).');
        }

        $uploadDir = '../uploads/events/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $imageFile = null;
        $qrCodeFile = null;
        $oldImageToDelete = null;
        $oldQrToDelete = null;

        if ($edit_id) {
            $stmtOld = $pdo->prepare("SELECT image, qr_code_image FROM `events` WHERE id = :id");
            $stmtOld->execute([':id' => $edit_id]);
            $existingRow = $stmtOld->fetch();
        } else {
            $existingRow = null;
        }

        // Handle banner/image upload
        if (!empty($_FILES['image']['name'])) {
            $f = $_FILES['image'];
            if ($f['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException("Banner upload failed (error code " . (int)$f['error'] . ").");
            }
            if ($f['size'] > 10 * 1024 * 1024) {
                throw new RuntimeException("Banner image exceeds maximum allowed 10 MB limit.");
            }
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                throw new RuntimeException("Invalid banner file type. Only JPG, JPEG, PNG, and WEBP are allowed.");
            }
            if (!@getimagesize($f['tmp_name'])) {
                throw new RuntimeException("Uploaded banner file is not a valid image.");
            }
            $destFileName = bin2hex(random_bytes(12)) . '.' . $ext;
            $destFullPath = $uploadDir . $destFileName;
            if (!move_uploaded_file($f['tmp_name'], $destFullPath)) {
                throw new RuntimeException("Could not save the uploaded banner image.");
            }
            $imageFile = 'uploads/events/' . $destFileName;
            $newBannerPath = $destFullPath;
            if ($existingRow && !empty($existingRow['image'])) {
                $oldImageToDelete = $existingRow['image'];
            }
        }

        // Handle QR code upload (report errors instead of silently ignoring)
        if (!empty($_FILES['qr_code_image']['name'])) {
            $f = $_FILES['qr_code_image'];
            if ($f['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException("QR code upload failed (error code " . (int)$f['error'] . ").");
            }
            if ($f['size'] > 5 * 1024 * 1024) {
                throw new RuntimeException("QR code image exceeds maximum allowed 5 MB limit.");
            }
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                throw new RuntimeException("Invalid QR code file type. Only JPG, JPEG, PNG, and WEBP are allowed.");
            }
            if (!@getimagesize($f['tmp_name'])) {
                throw new RuntimeException("Uploaded QR code file is not a valid image.");
            }
            $destFileName = 'qr_' . bin2hex(random_bytes(12)) . '.' . $ext;
            $destFullPath = $uploadDir . $destFileName;
            if (!move_uploaded_file($f['tmp_name'], $destFullPath)) {
                throw new RuntimeException("Could not save the uploaded QR code image.");
            }
            $qrCodeFile = 'uploads/events/' . $destFileName;
            $newQrPath = $destFullPath;
            if ($existingRow && !empty($existingRow['qr_code_image'])) {
                $oldQrToDelete = $existingRow['qr_code_image'];
            }
        }

        if ($edit_id) {
            $sql = "UPDATE `events` SET 
                title = :title, description = :description, university_id = :university_id, 
                event_date = :event_date, end_date = :end_date, start_time = :start_time, end_time = :end_time, 
                venue = :venue, event_type = :event_type, visibility = :visibility, status = :status, 
                publish_status = :publish_status, coordinator = :coordinator, resource_person = :resource_person, 
                organizer = :organizer, chief_patron = :chief_patron, patrons = :patrons, convener = :convener, 
                organising_committee = :organising_committee, registration_guidelines = :registration_guidelines, 
                training_schedule = :training_schedule";

            $binds = [
                ':title'                   => $title,
                ':description'             => $description,
                ':university_id'           => $university_id,
                ':event_date'              => $event_date,
                ':end_date'                => $end_date,
                ':start_time'              => $start_time,
                ':end_time'                => $end_time,
                ':venue'                   => $venue,
                ':event_type'              => $event_type,
                ':visibility'              => $visibility,
                ':status'                  => $status,
                ':publish_status'          => $publish_status,
                ':coordinator'             => $coordinator,
                ':resource_person'         => $resource_person,
                ':organizer'               => $organizer,
                ':chief_patron'            => $chief_patron,
                ':patrons'                 => $patrons,
                ':convener'                => $convener,
                ':organising_committee'    => $organising_committee,
                ':registration_guidelines' => $registration_guidelines,
                ':training_schedule'       => $training_schedule,
                ':id'                      => $edit_id
            ];

            if ($imageFile) {
                $sql .= ", image = :image";
                $binds[':image'] = $imageFile;
            }
            if ($qrCodeFile) {
                $sql .= ", qr_code_image = :qr_code_image";
                $binds[':qr_code_image'] = $qrCodeFile;
            }

            $sql .= " WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($binds);

            if ($oldImageToDelete && file_exists('../' . $oldImageToDelete)) @unlink('../' . $oldImageToDelete);
            if ($oldQrToDelete && file_exists('../' . $oldQrToDelete)) @unlink('../' . $oldQrToDelete);

            setFlash('success', "Event \"{$title}\" updated.");
            adminRedirect();
        } else {
            $stmt = $pdo->prepare("INSERT INTO `events` (
                title, description, university_id, event_date, end_date, start_time, end_time, venue, 
                event_type, image, qr_code_image, visibility, status, publish_status, coordinator, 
                resource_person, organizer, chief_patron, patrons, convener, organising_committee, 
                registration_guidelines, training_schedule, created_by
            ) VALUES (
                :title, :description, :university_id, :event_date, :end_date, :start_time, :end_time, :venue, 
                :event_type, :image, :qr_code_image, :visibility, :status, :publish_status, :coordinator, 
                :resource_person, :organizer, :chief_patron, :patrons, :convener, :organising_committee, 
                :registration_guidelines, :training_schedule, :created_by
            )");
            $stmt->execute([
                ':title'                   => $title,
                ':description'             => $description,
                ':university_id'           => $university_id,
                ':event_date'              => $event_date,
                ':end_date'                => $end_date,
                ':start_time'              => $start_time,
                ':end_time'                => $end_time,
                ':venue'                   => $venue,
                ':event_type'              => $event_type,
                ':image'                   => $imageFile,
                ':qr_code_image'           => $qrCodeFile,
                ':visibility'              => $visibility,
                ':status'                  => $status,
                ':publish_status'          => $publish_status,
                ':coordinator'             => $coordinator,
                ':resource_person'         => $resource_person,
                ':organizer'               => $organizer,
                ':chief_patron'            => $chief_patron,
                ':patrons'                 => $patrons,
                ':convener'                => $convener,
                ':organising_committee'    => $organising_committee,
                ':registration_guidelines' => $registration_guidelines,
                ':training_schedule'       => $training_schedule,
                ':created_by'              => $_SESSION['username']
            ]);
            setFlash('success', "Event \"{$title}\" created.");
            adminRedirect();
        }
    } catch (PDOException $e) {
        if ($newBannerPath && file_exists($newBannerPath)) @unlink($newBannerPath);
        if ($newQrPath && file_exists($newQrPath)) @unlink($newQrPath);
        $error = logAndFriendlyDbError($e, 'event_save', 'Could not save the event. Please check your entries and try again.');
        $reopenModal = true;
    } catch (RuntimeException $e) {
        if ($newBannerPath && file_exists($newBannerPath)) @unlink($newBannerPath);
        if ($newQrPath && file_exists($newQrPath)) @unlink($newQrPath);
        $error = $e->getMessage();
        $reopenModal = true;
    }
}

// 4. PREPARE SELECT FILTERS AND SEARCH
$search = trim($_GET['search'] ?? '');
$filter_uni = isset($_GET['university_id']) ? trim($_GET['university_id']) : ($active_prefix !== 'all' ? $active_prefix : '');
$filter_date = trim($_GET['event_date'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$isFiltered = ($search !== '' || $filter_date !== '' || $filter_status !== '' || (isset($_GET['university_id']) && $_GET['university_id'] !== ''));

$where_clauses = [];
$params = [];

// Regular admin restriction: can only see events for 'all' or their own university prefix
if (!$is_super) {
    $where_clauses[] = "(university_id = 'all' OR university_id = :user_prefix)";
    $params[':user_prefix'] = $user_prefix;
}

if ($search !== '') {
    $where_clauses[] = "title LIKE :search";
    $params[':search'] = '%' . $search . '%';
}

if ($filter_uni !== '') {
    if (!$is_super && $filter_uni !== $user_prefix && $filter_uni !== 'all') {
        // regular admin trying to filter to other university -> lock to user prefix or all
        $where_clauses[] = "university_id = 'none'"; 
    } else {
        $where_clauses[] = "university_id = :filter_uni";
        $params[':filter_uni'] = $filter_uni;
    }
}

if ($filter_date !== '') {
    $where_clauses[] = "event_date = :filter_date";
    $params[':filter_date'] = $filter_date;
}

if ($filter_status !== '') {
    $where_clauses[] = "status = :filter_status";
    $params[':filter_status'] = $filter_status;
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
}

// Pagination setup
$pg = getPaginationState(10);
$limit = $pg['per_page'];
$page = $pg['page'];
$offset = $pg['offset'];

try {
    // Total count query
    $count_sql = "SELECT COUNT(*) FROM `events` $where_sql";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_records = (int)$stmt->fetchColumn();
    $total_pages = max(1, (int)ceil($total_records / $limit));
    if ($page > $total_pages) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
    }

    // Main records query
    $select_sql = "SELECT * FROM `events` $where_sql ORDER BY event_date DESC, start_time DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($select_sql);
    
    // Bind limit & offset as parameters because PDO mode requires it
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->execute();
    $records = $stmt->fetchAll();

    // Fetch counts for KPIs (scoped by admin permissions if regular admin)
    $kpi_where = $is_super ? "1=1" : "(university_id = 'all' OR university_id = " . $pdo->quote($user_prefix) . ")";
    $total_events = $pdo->query("SELECT COUNT(*) FROM `events` WHERE $kpi_where")->fetchColumn();
    $upcoming_count = $pdo->query("SELECT COUNT(*) FROM `events` WHERE status = 'upcoming' AND $kpi_where")->fetchColumn();
    $ongoing_count = $pdo->query("SELECT COUNT(*) FROM `events` WHERE status = 'ongoing' AND $kpi_where")->fetchColumn();
    $completed_count = $pdo->query("SELECT COUNT(*) FROM `events` WHERE status = 'completed' AND $kpi_where")->fetchColumn();

} catch (PDOException $e) {
    $error = logAndFriendlyDbError($e, 'event_fetch', 'Could not load events. Please try again.');
    $records = [];
    $total_records = 0;
    $total_pages = 1;
    $total_events = 0;
    $upcoming_count = 0;
    $ongoing_count = 0;
    $completed_count = 0;
}

include 'nav_header.php';
include 'header.php';
include 'sidebar.php';
include 'loader.php';
?>

<link rel="stylesheet" href="vendor/bootstrap-select/css/bootstrap-select.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    .pages-stat-card.purple { background: #6d28d9; }
    .pages-stat-card.blue { background: #1d4ed8; }
    .pages-stat-card.amber { background: #b45309; }
    .pages-stat-card.green { background: #047857; }
</style>

<div id="main-wrapper" class="view-calendar">
    <div class="content-body default-height">
        <div class="container-fluid">

            <?php include 'institute_banner.php'; ?>

            <?php
            renderPagesHeader(
                'Event Calendar',
                'Schedule workshops, seminars, and conferences shown on the public Event Calendar and What\'s New ticker.'
            );
            renderFlashMessages($error);
            ?>

            <!-- KPI Cards Row -->
            <div class="row mb-4">
                <div class="col-xl-3 col-sm-6 mb-3">
                    <div class="card pages-stat-card purple text-center">
                        <div class="small opacity-90 mb-1"><i class="fa-solid fa-calendar-days me-1"></i> Total Events</div>
                        <div class="fs-2 fw-bold"><?= (int)$total_events ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-3">
                    <div class="card pages-stat-card blue text-center">
                        <div class="small opacity-90 mb-1"><i class="fa-solid fa-hourglass-start me-1"></i> Upcoming</div>
                        <div class="fs-2 fw-bold"><?= (int)$upcoming_count ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-3">
                    <div class="card pages-stat-card amber text-center">
                        <div class="small opacity-90 mb-1"><i class="fa-solid fa-circle-play me-1"></i> Ongoing</div>
                        <div class="fs-2 fw-bold"><?= (int)$ongoing_count ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-3">
                    <div class="card pages-stat-card green text-center">
                        <div class="small opacity-90 mb-1"><i class="fa-solid fa-calendar-check me-1"></i> Completed</div>
                        <div class="fs-2 fw-bold"><?= (int)$completed_count ?></div>
                    </div>
                </div>
            </div>

            <!-- List Card -->
            <div class="card pages-card">
                <?php
                $uniFilterOpts = ['' => 'All Universities', 'all' => 'Shared (All)'];
                foreach ($adminPrefixFullNames as $key => $name) {
                    if ($key === 'all') continue;
                    if ($is_super || $key === $user_prefix) {
                        $uniFilterOpts[$key] = $name;
                    }
                }
                $addEventBtn = $is_super
                    ? '<button type="button" class="btn btn-sm btn-pages-primary" data-bs-toggle="modal" data-bs-target="#eventModal" id="addNewBtn"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Event</button>'
                    : '';
                renderListToolbar([
                    'action' => 'event_calendar.php',
                    'search' => $search,
                    'search_placeholder' => 'Search event title...',
                    'filters' => [
                        [
                            'name' => 'university_id',
                            'label' => 'University',
                            'value' => $filter_uni,
                            'options' => $uniFilterOpts,
                        ],
                        [
                            'name' => 'status',
                            'label' => 'Status',
                            'value' => $filter_status,
                            'options' => [
                                '' => 'All Statuses',
                                'upcoming' => 'Upcoming',
                                'ongoing' => 'Ongoing',
                                'completed' => 'Completed',
                            ],
                        ],
                    ],
                    'per_page' => $limit,
                    'add_button_html' => $addEventBtn,
                    'clear_url' => buildNavUrl('event_calendar.php') . '&university_id=',
                ]);
                ?>

                <?php if (empty($records)): ?>
                    <?php renderEmptyState(
                        'fa-solid fa-calendar-days',
                        'No calendar events yet',
                        'Add an upcoming workshop, seminar, or conference to publish it to the public Event Calendar.',
                        $addEventBtn,
                        $isFiltered,
                        buildNavUrl('event_calendar.php') . '&university_id='
                    ); ?>
                <?php else: ?>
                    <!-- Events Table -->
                    <div class="table-responsive">
                        <table class="table pages-table pages-table-mobile align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 55px;">S.No</th>
                                    <th>Event Title</th>
                                    <th>University</th>
                                    <th>Date &amp; Time</th>
                                    <th>Venue</th>
                                    <th>Status</th>
                                    <th>Published</th>
                                    <th style="width: 135px; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sno = $offset + 1;
                                foreach ($records as $row):
                                    $time_str = date("g:i A", strtotime($row['start_time'])) . ' - ' . date("g:i A", strtotime($row['end_time']));
                                    $uni_label = ($row['university_id'] === 'all') ? 'All Universities' : getInstituteLabel($row['university_id']);
                                    $date_label = date("d M Y", strtotime($row['event_date']));
                                    $st = strtolower((string)($row['status'] ?? 'upcoming'));
                                    $stClass = match ($st) {
                                        'ongoing' => 'badge-aa-ongoing',
                                        'completed' => 'badge-aa-completed',
                                        default => 'badge-aa-upcoming',
                                    };
                                ?>
                                <tr>
                                    <td data-label="S.No"><span class="pages-index-badge"><?= $sno++ ?></span></td>
                                    <td data-label="Event">
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($row['image']) && file_exists('../' . $row['image'])): ?>
                                                <img src="../<?= htmlspecialchars($row['image']) ?>" alt="" style="width:40px; height:40px; object-fit:cover; border-radius:6px; flex-shrink:0;">
                                            <?php endif; ?>
                                            <div>
                                                <strong class="text-dark d-block"><?= htmlspecialchars($row['title']) ?></strong>
                                                <?php if (!empty($row['description'])): ?>
                                                <small class="text-muted d-block text-truncate" style="max-width:260px;"><?= htmlspecialchars($row['description']) ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="University"><span class="badge bg-primary"><?= htmlspecialchars($uni_label) ?></span></td>
                                    <td data-label="Date & Time">
                                        <div class="fw-semibold text-dark"><?= $date_label ?></div>
                                        <small class="text-muted"><?= $time_str ?></small>
                                    </td>
                                    <td data-label="Venue"><?= htmlspecialchars($row['venue']) ?></td>
                                    <td data-label="Status">
                                        <span class="badge <?= $stClass ?>"><?= ucfirst($st) ?></span>
                                    </td>
                                    <td data-label="Published">
                                        <span class="badge <?= ($row['publish_status'] == 1) ? 'badge-aa-active' : 'badge-aa-draft' ?>">
                                            <?= ($row['publish_status'] == 1) ? 'Published' : 'Draft' ?>
                                        </span>
                                    </td>
                                    <td data-label="Actions" class="text-end">
                                        <div class="pages-row-actions">
                                            <button type="button" class="btn btn-action-icon btn-action-view"
                                                    onclick='viewEvent(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8") ?>)'
                                                    data-bs-toggle="tooltip" title="View event" aria-label="View <?= htmlspecialchars($row['title']) ?>">
                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            </button>
                                            <?php if ($is_super): ?>
                                            <button type="button" class="btn btn-action-icon btn-action-edit"
                                                    data-bs-toggle="modal" data-bs-target="#eventModal"
                                                    onclick='editEvent(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8") ?>)'
                                                    title="Edit event" aria-label="Edit <?= htmlspecialchars($row['title']) ?>">
                                                <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-action-icon btn-action-delete js-pages-delete"
                                                    data-id="<?= (int)$row['id'] ?>"
                                                    data-item-name="<?= htmlspecialchars($row['title'] ?: 'this event') ?>"
                                                    data-form-action="<?= htmlspecialchars(buildNavUrl('event_calendar.php')) ?>"
                                                    data-bs-toggle="tooltip" title="Delete event" aria-label="Delete <?= htmlspecialchars($row['title']) ?>">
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
                    <?php renderPaginationBar($page, $total_pages, $total_records, $limit, ['search' => $search, 'university_id' => $filter_uni, 'event_date' => $filter_date, 'status' => $filter_status], 'events'); ?>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php if ($is_super): ?>
<!-- ── ADD / EDIT EVENT MODAL ────────────────────────────────────────── -->
<div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="eventModalLabel">Event Registration Form</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="modalForm" action="<?= htmlspecialchars(buildNavUrl('event_calendar.php')) ?>" enctype="multipart/form-data" data-pages-validate="true" novalidate>
                <?= csrfHiddenInput() ?>
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="modal_edit_id">
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label text-dark font-w600">Event Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="modal_title" class="form-control" required placeholder="Enter event title">
                        </div>

                        <div class="col-md-12 mb-3">
                            <label class="form-label text-dark font-w600">Event Description</label>
                            <textarea name="description" id="modal_description" class="form-control" rows="3" placeholder="Enter event description"></textarea>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Target University <span class="text-danger">*</span></label>
                            <select name="university_id" id="modal_university_id" class="form-select" required>
                                <option value="all">All Universities</option>
                                <?php foreach ($adminPrefixFullNames as $key => $name): ?>
                                    <option value="<?= $key ?>"><?= htmlspecialchars($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Start Date <span class="text-danger">*</span></label>
                            <input type="text" name="event_date" id="modal_event_date" class="form-control" required placeholder="Select Start Date">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">End Date</label>
                            <input type="text" name="end_date" id="modal_end_date" class="form-control" placeholder="Select End Date (Optional for multi-day)">
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label text-dark font-w600">Start Time <span class="text-danger">*</span></label>
                            <input type="time" name="start_time" id="modal_start_time" class="form-control" required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label text-dark font-w600">End Time <span class="text-danger">*</span></label>
                            <input type="time" name="end_time" id="modal_end_time" class="form-control" required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label text-dark font-w600">Event Type</label>
                            <input type="text" name="event_type" id="modal_event_type" class="form-control" placeholder="e.g. Workshop, Seminar">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Venue <span class="text-danger">*</span></label>
                            <input type="text" name="venue" id="modal_venue" class="form-control" required placeholder="Enter venue location">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Coordinator / Host Name</label>
                            <input type="text" name="coordinator" id="modal_coordinator" class="form-control" placeholder="e.g. Dr. Anil Kumar">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Resource Person</label>
                            <input type="text" name="resource_person" id="modal_resource_person" class="form-control" placeholder="Resource Person details">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Organizer</label>
                            <input type="text" name="organizer" id="modal_organizer" class="form-control" placeholder="Organizer details">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Chief Patron</label>
                            <input type="text" name="chief_patron" id="modal_chief_patron" class="form-control" placeholder="Chief Patron details">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Patrons</label>
                            <input type="text" name="patrons" id="modal_patrons" class="form-control" placeholder="Patrons details">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Convener</label>
                            <input type="text" name="convener" id="modal_convener" class="form-control" placeholder="Convener details">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Organising Committee</label>
                            <input type="text" name="organising_committee" id="modal_organising_committee" class="form-control" placeholder="Organising Committee details">
                        </div>

                        <div class="col-md-12 mb-3">
                            <label class="form-label text-dark font-w600">Training Schedule</label>
                            <textarea name="training_schedule" id="modal_training_schedule" class="form-control" rows="3" placeholder="Day 1 / Day 2 schedule details"></textarea>
                        </div>

                        <div class="col-md-12 mb-3">
                            <label class="form-label text-dark font-w600">Registration Guidelines</label>
                            <textarea name="registration_guidelines" id="modal_registration_guidelines" class="form-control" rows="2" placeholder="Registration rules / guidelines"></textarea>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Visibility</label>
                            <select name="visibility" id="modal_visibility" class="form-select">
                                <option value="public">Public</option>
                                <option value="university_only">University Only</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Status</label>
                            <div class="form-control bg-light text-muted" id="modal_status_readonly" aria-readonly="true">
                                Auto: Upcoming / Ongoing / Completed (computed from dates &amp; times)
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Banner / Image File</label>
                            <input type="file" name="image" id="modal_image" class="form-control" accept="image/*">
                            <div class="form-text">Optional. Max 10MB (JPG, PNG, WEBP)</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label text-dark font-w600">Registration QR Code Image</label>
                            <input type="file" name="qr_code_image" id="modal_qr_code_image" class="form-control" accept="image/*">
                            <div class="form-text">Optional. Max 10MB (JPG, PNG, WEBP)</div>
                        </div>

                        <div class="col-md-6 mb-3 d-flex align-items-center">
                            <div class="form-check form-switch mt-4">
                                <input class="form-check-input" type="checkbox" name="publish_status" id="modal_publish_status" checked>
                                <label class="form-check-label text-dark font-w600" for="modal_publish_status">Publish Immediately</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-pages-primary" id="modalSubmitBtn" data-loading-text="Saving...">Save Event</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="vendor/global/global.min.js"></script>
<script src="vendor/bootstrap-select/js/bootstrap-select.min.js"></script>
<script src="js/custom.min.js"></script>
<script src="js/dlabnav-init.js"></script>

<!-- Flatpickr Script & Init -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        flatpickr("#filter_date", {
            dateFormat: "Y-m-d",
            allowInput: true
        });

        <?php if ($is_super): ?>
        flatpickr("#modal_event_date", {
            dateFormat: "Y-m-d",
            allowInput: true
        });
        flatpickr("#modal_end_date", {
            dateFormat: "Y-m-d",
            allowInput: true
        });
        <?php endif; ?>
    });

    <?php if ($is_super): ?>
    const modalTitle     = document.getElementById('eventModalLabel');
    const modalSubmitBtn = document.getElementById('modalSubmitBtn');
    const modalForm      = document.getElementById('modalForm');
    const defaultActiveInstitute = "<?= htmlspecialchars($active_prefix ?: 'all', ENT_QUOTES, 'UTF-8') ?>";

    // Prepare clean form on Add click
    document.getElementById('addNewBtn').addEventListener('click', function() {
        modalForm.reset();
        document.getElementById('modal_edit_id').value = '';
        document.getElementById('modal_university_id').value = defaultActiveInstitute;
        const roStatus = document.getElementById('modal_status_readonly');
        if (roStatus) roStatus.textContent = 'Auto: Upcoming / Ongoing / Completed (computed from dates & times)';
        modalTitle.innerText = 'Event Registration Form';
        modalSubmitBtn.innerText = 'Save Event';
        document.getElementById('modal_publish_status').checked = true;
    });

    function editEvent(row) {
        modalForm.reset();
        modalTitle.innerText = 'Edit Calendar Event';
        modalSubmitBtn.innerText = 'Update Event';

        document.getElementById('modal_edit_id').value = row.id;
        document.getElementById('modal_title').value = row.title || '';
        document.getElementById('modal_description').value = row.description || '';
        document.getElementById('modal_university_id').value = row.university_id || defaultActiveInstitute;
        document.getElementById('modal_event_date').value = row.event_date || '';
        document.getElementById('modal_end_date').value = row.end_date || row.event_date || '';
        document.getElementById('modal_start_time').value = row.start_time || '';
        document.getElementById('modal_end_time').value = row.end_time || '';
        document.getElementById('modal_event_type').value = row.event_type || '';
        document.getElementById('modal_venue').value = row.venue || '';
        document.getElementById('modal_coordinator').value = row.coordinator || '';
        document.getElementById('modal_resource_person').value = row.resource_person || '';
        document.getElementById('modal_organizer').value = row.organizer || '';
        document.getElementById('modal_chief_patron').value = row.chief_patron || '';
        document.getElementById('modal_patrons').value = row.patrons || '';
        document.getElementById('modal_convener').value = row.convener || '';
        document.getElementById('modal_organising_committee').value = row.organising_committee || '';
        document.getElementById('modal_registration_guidelines').value = row.registration_guidelines || '';
        document.getElementById('modal_training_schedule').value = row.training_schedule || '';
        document.getElementById('modal_visibility').value = row.visibility || 'public';
        const roStatus = document.getElementById('modal_status_readonly');
        if (roStatus) {
            const st = row.status ? (row.status.charAt(0).toUpperCase() + row.status.slice(1)) : 'Upcoming';
            roStatus.textContent = 'Auto: ' + st + ' (computed from dates & times)';
        }
        document.getElementById('modal_publish_status').checked = (row.publish_status == 1);
    }

    <?php if ($reopenModal): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var evModalEl = document.getElementById('eventModal');
        if (evModalEl && window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(evModalEl).show();
        }
    });
    <?php endif; ?>
    <?php endif; ?>

    function viewEvent(row) {
        const startTime = row.start_time || '';
        const endTime = row.end_time || '';
        const dateWindow = row.end_date && row.end_date !== row.event_date
            ? `${row.event_date || ''} to ${row.end_date}`
            : (row.event_date || 'N/A');
        openKpiRecordViewModal({
            moduleTitle: 'Event Calendar Details',
            recordTitle: row.title || 'Event #' + row.id,
            institutePrefix: row.university_id || 'all',
            publishStatus: row.publish_status,
            extraStatus: row.status ? ('Auto: ' + row.status.toUpperCase()) : 'Auto: UPCOMING',
            fields: [
                { label: 'Event Title', value: row.title, type: 'text', icon: 'fa-solid fa-calendar-day' },
                { label: 'Event Type', value: row.event_type || null, icon: 'fa-solid fa-tag' },
                { label: 'Description', value: row.description || null, type: 'longtext', icon: 'fa-solid fa-align-left' },
                { label: 'Event Date(s)', value: dateWindow, icon: 'fa-solid fa-calendar' },
                { label: 'Time Window', value: (startTime || endTime) ? `${startTime} - ${endTime}` : null, icon: 'fa-solid fa-clock' },
                { label: 'Venue / Location', value: row.venue || null, icon: 'fa-solid fa-location-dot' },
                { label: 'Coordinator', value: row.coordinator || null, icon: 'fa-solid fa-user-check' },
                { label: 'Resource Person', value: row.resource_person || null, icon: 'fa-solid fa-users' },
                { label: 'Organizer', value: row.organizer || null, icon: 'fa-solid fa-building' },
                { label: 'Chief Patron', value: row.chief_patron || null, icon: 'fa-solid fa-award' },
                { label: 'Patrons', value: row.patrons || null, icon: 'fa-solid fa-user-shield' },
                { label: 'Convener', value: row.convener || null, icon: 'fa-solid fa-user-tie' },
                { label: 'Organising Committee', value: row.organising_committee || null, type: 'longtext', icon: 'fa-solid fa-sitemap' },
                { label: 'Registration Guidelines', value: row.registration_guidelines || null, type: 'longtext', icon: 'fa-solid fa-list-check' },
                { label: 'Training Schedule', value: row.training_schedule || null, type: 'longtext', icon: 'fa-solid fa-clock-rotate-left' },
                { label: 'Event Image / Banner', value: row.image || null, type: 'image', icon: 'fa-solid fa-image' },
                { label: 'Registration QR Code', value: row.qr_code_image || null, type: 'image', icon: 'fa-solid fa-qrcode' },
                { label: 'Visibility', value: (row.visibility || 'public').replace('_', ' ').toUpperCase(), type: 'badge', icon: 'fa-solid fa-eye' },
                { label: 'Publish Status', value: (row.publish_status == 1) ? 'Published' : 'Draft', type: 'badge', icon: 'fa-solid fa-globe' },
                { label: 'Created By', value: (row.created_by || 'Admin') + (row.created_at ? ' on ' + row.created_at : ''), icon: 'fa-solid fa-user' }
            ]
        });
    }
</script>

<?php include 'includes/view_modal.php'; ?>
<?php include 'footer.php'; ?>
