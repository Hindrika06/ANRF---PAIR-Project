<?php
require_once 'auth_check.php';
require_once 'role_access.php';
require_once 'includes/csrf.php';
require_once 'includes/flash.php';
require_once 'includes/list_toolbar.php';
require_once 'includes/empty_state.php';
require_once 'includes/upload_helper.php';
require_once 'includes/audit_log.php';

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
                $stmt = $pdo->prepare("SELECT title, university_id, status, publish_status, image, qr_code_image FROM `events` WHERE id = :id");
                $stmt->execute([':id' => $deleteId]);
                $row = $stmt->fetch();

                $stmt = $pdo->prepare("DELETE FROM `events` WHERE id = :id");
                $stmt->execute([':id' => $deleteId]);
                if ($row) {
                    logPagesAudit(
                        $pdo,
                        'events',
                        (int)$deleteId,
                        'DELETE',
                        json_encode([
                            'title' => $row['title'] ?? '',
                            'university_id' => $row['university_id'] ?? '',
                            'status' => $row['status'] ?? '',
                            'publish_status' => $row['publish_status'] ?? '',
                        ], JSON_UNESCAPED_UNICODE),
                        null
                    );
                }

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

// 1b. HANDLE ONE-CLICK PUBLISH / DRAFT TOGGLE (POST ONLY with CSRF)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'toggle_publish') {
    try {
        requireCsrfPost();
        if (!$is_super) {
            throw new RuntimeException('Only Hub Admins can change publish status.');
        }
        $evId = filter_var($_POST['event_id'] ?? null, FILTER_VALIDATE_INT);
        $newPub = isset($_POST['new_publish']) ? (int)$_POST['new_publish'] : null;
        if (!$evId || !in_array($newPub, [0, 1], true)) {
            throw new RuntimeException('Invalid publish toggle request.');
        }
        $stmt = $pdo->prepare("SELECT title, publish_status FROM `events` WHERE id = ?");
        $stmt->execute([$evId]);
        $evRow = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$evRow) {
            throw new RuntimeException('Event not found.');
        }
        $evTitle = $evRow['title'];
        $oldPub = (int)$evRow['publish_status'];
        $pdo->prepare("UPDATE `events` SET publish_status = ? WHERE id = ?")->execute([$newPub, $evId]);
        logPagesFieldChanges(
            $pdo,
            'events',
            (int)$evId,
            ['publish_status' => $oldPub],
            ['publish_status' => $newPub],
            ['publish_status']
        );
        $lbl = ($newPub === 1) ? 'published' : 'moved to Draft';
        setFlash('success', "Event \"{$evTitle}\" {$lbl}.");
        adminRedirect();
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'event_toggle_pub', 'Could not update publish status.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// 3. HANDLE FORM SUBMISSIONS (ADD OR UPDATE FROM MODALS)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !in_array($_POST['action'] ?? '', ['delete', 'toggle_publish'], true)) {
    $newBannerPath = null;
    $newQrPath = null;
    $formValues = $_POST;
    try {
        requireCsrfPost();
        if (!$is_super) {
            throw new RuntimeException('Only Hub Admins are allowed to edit or add events.');
        }
        $edit_id                 = !empty($_POST['edit_id']) ? (int)$_POST['edit_id'] : null;
        $existingRow             = null;
        if ($edit_id) {
            $stmtOld = $pdo->prepare("SELECT * FROM `events` WHERE id = :id");
            $stmtOld->execute([':id' => $edit_id]);
            $existingRow = $stmtOld->fetch(PDO::FETCH_ASSOC);
            if (!$existingRow) {
                throw new RuntimeException('Event record not found.');
            }
        }

        $title                   = trim($_POST['title'] ?? '');
        $description             = trim($_POST['description'] ?? '');
        if ($edit_id) {
            // On EDIT: use submitted university_id & publish_status pre-filled from DB, never active header prefix
            $existingUni = strtolower(trim((string)($existingRow['university_id'] ?? '')));
            if ($existingUni === '') {
                $existingUni = 'all';
            }
            $university_id = strtolower((string)resolveEditFieldFromPost($_POST, 'university_id', $existingUni));
            $publish_status = array_key_exists('publish_status', $_POST)
                ? (((string)$_POST['publish_status'] === '1' || $_POST['publish_status'] === 'on') ? 1 : 0)
                : (int)$existingRow['publish_status'];
        } else {
            // On ADD: active-institute default applies
            $university_id  = strtolower(trim((string)($_POST['university_id'] ?? ($active_prefix ?: 'all'))));
            $publish_status = (!array_key_exists('publish_status', $_POST) || (string)$_POST['publish_status'] === '1' || $_POST['publish_status'] === 'on') ? 1 : 0;
        }
        if (!isValidPrefix($university_id)) {
            throw new RuntimeException('Please select a valid target university.');
        }
        $formValues['university_id'] = $university_id;
        $formValues['publish_status'] = $publish_status;

        $event_date              = trim($_POST['event_date'] ?? '');
        $end_date                = !empty($_POST['end_date']) ? trim($_POST['end_date']) : $event_date;
        $start_time              = trim($_POST['start_time'] ?? '');
        $end_time                = trim($_POST['end_time'] ?? '');
        $venue                   = trim($_POST['venue'] ?? '');
        $event_type              = trim($_POST['event_type'] ?? '');
        $visibility              = in_array($_POST['visibility'] ?? 'public', ['public', 'university_only'], true) ? $_POST['visibility'] : 'public';
        $coordinator             = trim($_POST['coordinator'] ?? '');
        $resource_person         = trim($_POST['resource_person'] ?? '');
        $organizer               = trim($_POST['organizer'] ?? '');
        $chief_patron            = trim($_POST['chief_patron'] ?? '');
        $patrons                 = trim($_POST['patrons'] ?? '');
        $convener                = trim($_POST['convener'] ?? '');
        $organising_committee    = trim($_POST['organising_committee'] ?? '');
        $registration_guidelines = trim($_POST['registration_guidelines'] ?? '');
        $training_schedule       = trim($_POST['training_schedule'] ?? '');
        $removeImage             = !empty($_POST['remove_image']);
        $removeQr                = !empty($_POST['remove_qr_code']);

        if ($title === '' || $event_date === '' || $start_time === '' || $end_time === '' || $venue === '') {
            throw new RuntimeException('Please fill in all required fields (Title, Start Date, Start Time, End Time, Venue).');
        }
        if (strtotime($end_date) < strtotime($event_date)) {
            throw new RuntimeException('End Date cannot be earlier than Start Date.');
        }
        if ($end_date === $event_date && strtotime($end_time) <= strtotime($start_time)) {
            throw new RuntimeException('End Time must be later than Start Time for single-day events.');
        }

        $status = getEventStatus([
            'event_date' => $event_date,
            'end_date'   => $end_date,
            'start_time' => $start_time,
            'end_time'   => $end_time
        ]);

        $uploadDir = '../uploads/events/';
        $imageFile = null;
        $qrCodeFile = null;
        $oldImageToDelete = null;
        $oldQrToDelete = null;

        // Handle banner/image upload
        if (!empty($_FILES['image']['name'])) {
            $res = validateAndSaveImageUpload($_FILES['image'], $uploadDir, 'uploads/events', 10 * 1024 * 1024, ['jpg', 'jpeg', 'png', 'webp']);
            if (!$res['ok']) {
                throw new RuntimeException("Banner image error: " . $res['reason'] . ".");
            }
            $imageFile = $res['path'];
            $newBannerPath = $res['full_path'];
            if ($existingRow && !empty($existingRow['image'])) {
                $oldImageToDelete = $existingRow['image'];
            }
        } elseif ($removeImage && $existingRow && !empty($existingRow['image'])) {
            $oldImageToDelete = $existingRow['image'];
        }

        // Handle QR code upload (report errors instead of ignoring)
        if (!empty($_FILES['qr_code_image']['name'])) {
            $resQr = validateAndSaveImageUpload($_FILES['qr_code_image'], $uploadDir, 'uploads/events', 5 * 1024 * 1024, ['jpg', 'jpeg', 'png', 'webp']);
            if (!$resQr['ok']) {
                throw new RuntimeException("Registration QR Code error: " . $resQr['reason'] . ".");
            }
            $qrCodeFile = $resQr['path'];
            $newQrPath = $resQr['full_path'];
            if ($existingRow && !empty($existingRow['qr_code_image'])) {
                $oldQrToDelete = $existingRow['qr_code_image'];
            }
        } elseif ($removeQr && $existingRow && !empty($existingRow['qr_code_image'])) {
            $oldQrToDelete = $existingRow['qr_code_image'];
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
            } elseif ($removeImage) {
                $sql .= ", image = NULL";
            }
            if ($qrCodeFile) {
                $sql .= ", qr_code_image = :qr_code_image";
                $binds[':qr_code_image'] = $qrCodeFile;
            } elseif ($removeQr) {
                $sql .= ", qr_code_image = NULL";
            }

            $sql .= " WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($binds);

            logPagesFieldChanges(
                $pdo,
                'events',
                (int)$edit_id,
                [
                    'university_id' => $existingRow['university_id'] ?? '',
                    'status' => $existingRow['status'] ?? '',
                    'publish_status' => (int)($existingRow['publish_status'] ?? 0),
                ],
                [
                    'university_id' => $university_id,
                    'status' => $status,
                    'publish_status' => $publish_status,
                ],
                ['university_id', 'status', 'publish_status']
            );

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
                    <div class="card stat-card stat-card-1 text-center">
                        <div class="small fw-semibold mb-1"><i class="fa-solid fa-calendar-days me-1"></i> Total Events</div>
                        <div class="fs-2 fw-bold"><?= (int)$total_events ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-3">
                    <div class="card stat-card stat-card-2 text-center">
                        <div class="small fw-semibold mb-1"><i class="fa-solid fa-hourglass-start me-1"></i> Upcoming</div>
                        <div class="fs-2 fw-bold"><?= (int)$upcoming_count ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-3">
                    <div class="card stat-card stat-card-3 text-center">
                        <div class="small fw-semibold mb-1"><i class="fa-solid fa-circle-play me-1"></i> Ongoing</div>
                        <div class="fs-2 fw-bold"><?= (int)$ongoing_count ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-3">
                    <div class="card stat-card stat-card-4 text-center">
                        <div class="small fw-semibold mb-1"><i class="fa-solid fa-calendar-check me-1"></i> Completed</div>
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
                        <table class="table pages-table pages-table-red pages-table-mobile align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 55px;">S.No</th>
                                    <th>Event Title</th>
                                    <th>Date &amp; Time</th>
                                    <th>Venue</th>
                                    <th>Status</th>
                                    <th>Published</th>
                                    <th style="width: 165px; text-align: right;">Actions</th>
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
                                    $stClassMap = [
                                        'ongoing' => 'badge-pastel-warning',
                                        'completed' => 'badge-pastel-mint',
                                    ];
                                    $stClass = $stClassMap[$st] ?? 'badge-pastel-info';
                                    $isPub = ((int)$row['publish_status'] === 1);
                                    $rowJson = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr>
                                    <td data-label="S.No"><span class="pages-index-badge"><?= $sno++ ?></span></td>
                                    <td data-label="Event">
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($row['image']) && file_exists('../' . $row['image'])): ?>
                                                <img src="../<?= htmlspecialchars($row['image']) ?>" alt="" style="width:42px; height:42px; object-fit:cover; border-radius:6px; flex-shrink:0;">
                                            <?php endif; ?>
                                            <div>
                                                <strong class="text-dark d-block"><?= htmlspecialchars($row['title']) ?></strong>
                                                <small style="color: #000000;">
                                                    <span class="badge me-1" style="background-color: #024283; color: #ffffff;"><?= htmlspecialchars($uni_label) ?></span>
                                                    <?= !empty($row['event_type']) ? htmlspecialchars($row['event_type']) : '' ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Date & Time">
                                        <div class="fw-semibold text-dark"><?= $date_label ?></div>
                                        <small style="color: #000000;"><?= $time_str ?></small>
                                    </td>
                                    <td data-label="Venue"><?= htmlspecialchars($row['venue']) ?></td>
                                    <td data-label="Status">
                                        <span class="badge <?= $stClass ?>"><?= ucfirst($st) ?></span>
                                    </td>
                                    <td data-label="Published">
                                        <?php if ($is_super): ?>
                                        <form method="POST" action="<?= htmlspecialchars(buildNavUrl('event_calendar.php')) ?>" class="m-0 d-inline">
                                            <?= csrfHiddenInput() ?>
                                            <input type="hidden" name="action" value="toggle_publish">
                                            <input type="hidden" name="event_id" value="<?= (int)$row['id'] ?>">
                                            <input type="hidden" name="new_publish" value="<?= $isPub ? 0 : 1 ?>">
                                            <button type="submit" class="btn btn-sm border-0 p-0 bg-transparent" data-bs-toggle="tooltip" title="Click to toggle Published / Draft">
                                                <span class="badge <?= $isPub ? 'badge-pastel-success' : 'badge-pastel-slate' ?>">
                                                    <?= $isPub ? 'Published' : 'Draft' ?> <i class="fa-solid fa-repeat ms-1" aria-hidden="true"></i>
                                                </span>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <span class="badge <?= $isPub ? 'badge-pastel-success' : 'badge-pastel-slate' ?>">
                                            <?= $isPub ? 'Published' : 'Draft' ?>
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Actions" class="text-end">
                                        <div class="pages-row-actions">
                                            <button type="button" class="btn btn-action-icon btn-action-view"
                                                    onclick='viewEvent(<?= $rowJson ?>)'
                                                    data-bs-toggle="tooltip" title="View event" aria-label="View <?= htmlspecialchars($row['title']) ?>">
                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            </button>
                                            <?php if ($is_super): ?>
                                            <button type="button" class="btn btn-action-icon btn-action-edit"
                                                    data-bs-toggle="modal" data-bs-target="#eventModal"
                                                    onclick='editEvent(<?= $rowJson ?>)'
                                                    title="Edit event" aria-label="Edit <?= htmlspecialchars($row['title']) ?>">
                                                <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-action-icon btn-action-secondary"
                                                    data-bs-toggle="modal" data-bs-target="#eventModal"
                                                    onclick='duplicateEvent(<?= $rowJson ?>)'
                                                    title="Duplicate event" aria-label="Duplicate <?= htmlspecialchars($row['title']) ?>">
                                                <i class="fa-solid fa-copy" aria-hidden="true"></i>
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
                    <input type="hidden" name="edit_id" id="modal_edit_id" value="<?= htmlspecialchars($formValues['edit_id'] ?? '') ?>">

                    <!-- 3-Step Navigation Tabs -->
                    <ul class="nav nav-pills nav-fill bg-white border p-1 rounded mb-3" style="border-color: #024283 !important;" id="eventStepTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-semibold small" id="evStep1Tab" data-bs-toggle="pill" data-bs-target="#evStep1Pane" type="button" role="tab">
                                1. Basics
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-semibold small" id="evStep2Tab" data-bs-toggle="pill" data-bs-target="#evStep2Pane" type="button" role="tab">
                                2. People
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-semibold small" id="evStep3Tab" data-bs-toggle="pill" data-bs-target="#evStep3Pane" type="button" role="tab" onclick="refreshEventSummary()">
                                3. Media &amp; Publishing
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="eventStepContent">
                        <!-- STEP 1: BASICS -->
                        <div class="tab-pane fade show active" id="evStep1Pane" role="tabpanel" aria-labelledby="evStep1Tab">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label for="modal_title" class="form-label text-dark fw-semibold">Event Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" id="modal_title" class="form-control" required value="<?= htmlspecialchars($formValues['title'] ?? '') ?>" placeholder="Enter event title">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_university_id" class="form-label text-dark fw-semibold">Target University <span class="text-danger">*</span></label>
                                    <select name="university_id" id="modal_university_id" class="form-select" required>
                                        <option value="all" <?= (($formValues['university_id'] ?? $active_prefix) === 'all') ? 'selected' : '' ?>>All Universities</option>
                                        <?php foreach ($adminPrefixFullNames as $key => $name): if ($key === 'all') continue; ?>
                                            <option value="<?= htmlspecialchars($key) ?>" <?= (($formValues['university_id'] ?? $active_prefix) === $key) ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div id="eventAllInstitutesNote" class="form-text fw-semibold <?= (($formValues['university_id'] ?? $active_prefix) === 'all') ? '' : 'd-none' ?>" style="color: #024283;">
                                        <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>Shown for all institutes
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_event_type" class="form-label text-dark fw-semibold">Event Type</label>
                                    <input type="text" name="event_type" id="modal_event_type" class="form-control" value="<?= htmlspecialchars($formValues['event_type'] ?? '') ?>" placeholder="e.g. Workshop, Seminar, Conference">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_event_date" class="form-label text-dark fw-semibold">Start Date <span class="text-danger">*</span></label>
                                    <input type="text" name="event_date" id="modal_event_date" class="form-control" required value="<?= htmlspecialchars($formValues['event_date'] ?? '') ?>" placeholder="YYYY-MM-DD">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_end_date" class="form-label text-dark fw-semibold">End Date</label>
                                    <input type="text" name="end_date" id="modal_end_date" class="form-control" value="<?= htmlspecialchars($formValues['end_date'] ?? '') ?>" placeholder="Same as Start Date if single-day">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_start_time" class="form-label text-dark fw-semibold">Start Time <span class="text-danger">*</span></label>
                                    <input type="time" name="start_time" id="modal_start_time" class="form-control" required value="<?= htmlspecialchars($formValues['start_time'] ?? '') ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_end_time" class="form-label text-dark fw-semibold">End Time <span class="text-danger">*</span></label>
                                    <input type="time" name="end_time" id="modal_end_time" class="form-control" required value="<?= htmlspecialchars($formValues['end_time'] ?? '') ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_venue" class="form-label text-dark fw-semibold">Venue <span class="text-danger">*</span></label>
                                    <input type="text" name="venue" id="modal_venue" class="form-control" required value="<?= htmlspecialchars($formValues['venue'] ?? '') ?>" placeholder="Enter venue location">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <span id="modal_status_lbl" class="form-label text-dark fw-semibold d-block">Status</span>
                                    <div class="form-control bg-white" style="color: #024283; border: 1px dashed #024283;" id="modal_status_readonly" role="status" aria-labelledby="modal_status_lbl">
                                        Auto: Upcoming / Ongoing / Completed
                                    </div>
                                </div>
                                <div class="col-md-12 mb-2">
                                    <label for="modal_description" class="form-label text-dark fw-semibold">Event Description</label>
                                    <textarea name="description" id="modal_description" class="form-control" rows="2" placeholder="Short summary of the event"><?= htmlspecialchars($formValues['description'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 2: PEOPLE -->
                        <div class="tab-pane fade" id="evStep2Pane" role="tabpanel" aria-labelledby="evStep2Tab">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="modal_coordinator" class="form-label text-dark fw-semibold">Coordinator / Host Name</label>
                                    <input type="text" name="coordinator" id="modal_coordinator" class="form-control" value="<?= htmlspecialchars($formValues['coordinator'] ?? '') ?>" placeholder="e.g. Dr. Anil Kumar">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_resource_person" class="form-label text-dark fw-semibold">Resource Person(s)</label>
                                    <input type="text" name="resource_person" id="modal_resource_person" class="form-control" value="<?= htmlspecialchars($formValues['resource_person'] ?? '') ?>" placeholder="Speakers / Resource persons">
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label for="modal_organizer" class="form-label text-dark fw-semibold">Organizer</label>
                                    <input type="text" name="organizer" id="modal_organizer" class="form-control" value="<?= htmlspecialchars($formValues['organizer'] ?? '') ?>" placeholder="Organizing department or school">
                                </div>
                            </div>

                            <details class="border rounded p-3 bg-white" style="border-color: #024283 !important;">
                                <summary class="fw-semibold text-dark" style="cursor: pointer;">Optional details (Patrons, Convener &amp; Committee)</summary>
                                <div class="row mt-3">
                                    <div class="col-md-6 mb-3">
                                        <label for="modal_chief_patron" class="form-label text-dark fw-semibold">Chief Patron</label>
                                        <input type="text" name="chief_patron" id="modal_chief_patron" class="form-control" value="<?= htmlspecialchars($formValues['chief_patron'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="modal_patrons" class="form-label text-dark fw-semibold">Patrons</label>
                                        <input type="text" name="patrons" id="modal_patrons" class="form-control" value="<?= htmlspecialchars($formValues['patrons'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="modal_convener" class="form-label text-dark fw-semibold">Convener</label>
                                        <input type="text" name="convener" id="modal_convener" class="form-control" value="<?= htmlspecialchars($formValues['convener'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="modal_organising_committee" class="form-label text-dark fw-semibold">Organising Committee</label>
                                        <input type="text" name="organising_committee" id="modal_organising_committee" class="form-control" value="<?= htmlspecialchars($formValues['organising_committee'] ?? '') ?>">
                                    </div>
                                </div>
                            </details>
                        </div>

                        <!-- STEP 3: MEDIA & PUBLISHING -->
                        <div class="tab-pane fade" id="evStep3Pane" role="tabpanel" aria-labelledby="evStep3Tab">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="modal_image" class="form-label text-dark fw-semibold">Banner / Image File</label>
                                    <div id="existingBannerPreview" class="d-none mb-2 p-2 border rounded bg-white">
                                        <img id="existingBannerImg" src="" alt="Current banner" style="max-height: 90px; max-width: 100%; border-radius: 6px; display: block;">
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove_image_cb">
                                            <label class="form-check-label small text-danger fw-semibold" for="remove_image_cb">Remove current banner</label>
                                        </div>
                                    </div>
                                    <input type="file" name="image" id="modal_image" class="form-control" accept="image/*">
                                    <div class="form-text">Optional. Max 10MB (JPG, PNG, WEBP). Upload replaces current image.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_qr_code_image" class="form-label text-dark fw-semibold">Registration QR Code Image</label>
                                    <div id="existingQrPreview" class="d-none mb-2 p-2 border rounded bg-white">
                                        <img id="existingQrImg" src="" alt="Current QR code" style="max-height: 90px; max-width: 100%; border-radius: 6px; display: block;">
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" name="remove_qr_code" value="1" id="remove_qr_cb">
                                            <label class="form-check-label small text-danger fw-semibold" for="remove_qr_cb">Remove current QR code</label>
                                        </div>
                                    </div>
                                    <input type="file" name="qr_code_image" id="modal_qr_code_image" class="form-control" accept="image/*">
                                    <div class="form-text">Optional. Max 5MB (JPG, PNG, WEBP).</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_training_schedule" class="form-label text-dark fw-semibold">Training Schedule</label>
                                    <textarea name="training_schedule" id="modal_training_schedule" class="form-control" rows="2" placeholder="Day 1 / Day 2 schedule"><?= htmlspecialchars($formValues['training_schedule'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_registration_guidelines" class="form-label text-dark fw-semibold">Registration Guidelines</label>
                                    <textarea name="registration_guidelines" id="modal_registration_guidelines" class="form-control" rows="2" placeholder="Registration rules / instructions"><?= htmlspecialchars($formValues['registration_guidelines'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="modal_visibility" class="form-label text-dark fw-semibold">Visibility</label>
                                    <select name="visibility" id="modal_visibility" class="form-select">
                                        <option value="public" <?= (($formValues['visibility'] ?? 'public') === 'public') ? 'selected' : '' ?>>Public</option>
                                        <option value="university_only" <?= (($formValues['visibility'] ?? '') === 'university_only') ? 'selected' : '' ?>>University Only</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3 d-flex align-items-center">
                                    <div class="form-check form-switch mt-4">
                                        <input type="hidden" name="publish_status" value="0">
                                        <input class="form-check-input" type="checkbox" name="publish_status" value="1" id="modal_publish_status" <?= (!isset($formValues['title']) || !empty($formValues['publish_status'])) ? 'checked' : '' ?>>
                                        <label class="form-check-label text-dark fw-semibold" for="modal_publish_status">Publish to public website</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Pre-save Summary Box -->
                            <div class="alert alert-light border small mb-0" id="eventReviewSummary">
                                <strong class="d-block mb-1 text-primary"><i class="fa-solid fa-clipboard-check me-1" aria-hidden="true"></i>Summary before saving</strong>
                                <div id="eventSummaryText" class="text-dark">Fill in Step 1 Basics to preview your event summary here.</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div>
                        <button type="button" class="btn btn-cancel-blue btn-sm d-none" id="evPrevStepBtn" onclick="goEventStep(-1)">&larr; Back</button>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-cancel-blue" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-outline-primary" id="evNextStepBtn" onclick="goEventStep(1)">Next &rarr;</button>
                        <button type="submit" class="btn btn-pages-primary" id="modalSubmitBtn" data-loading-text="Saving...">Save Event</button>
                    </div>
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
        const uniSelEl = document.getElementById('modal_university_id');
        if (uniSelEl) {
            uniSelEl.addEventListener('change', syncEventAllInstitutesNote);
        }
        syncEventAllInstitutesNote();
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
    const stepTabIds = ['evStep1Tab', 'evStep2Tab', 'evStep3Tab'];
    let currentEvStep = 0;

    function showEventStep(idx) {
        currentEvStep = Math.max(0, Math.min(2, idx));
        const tabBtn = document.getElementById(stepTabIds[currentEvStep]);
        if (tabBtn && window.bootstrap && bootstrap.Tab) {
            bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        }
        const prevBtn = document.getElementById('evPrevStepBtn');
        const nextBtn = document.getElementById('evNextStepBtn');
        if (prevBtn) prevBtn.classList.toggle('d-none', currentEvStep === 0);
        if (nextBtn) nextBtn.classList.toggle('d-none', currentEvStep === 2);
        if (currentEvStep === 2) refreshEventSummary();
    }

    function goEventStep(delta) {
        showEventStep(currentEvStep + delta);
    }

    stepTabIds.forEach((id, idx) => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('shown.bs.tab', () => {
                currentEvStep = idx;
                const prevBtn = document.getElementById('evPrevStepBtn');
                const nextBtn = document.getElementById('evNextStepBtn');
                if (prevBtn) prevBtn.classList.toggle('d-none', idx === 0);
                if (nextBtn) nextBtn.classList.toggle('d-none', idx === 2);
                if (idx === 2) refreshEventSummary();
            });
        }
    });

    function refreshEventSummary() {
        const box = document.getElementById('eventSummaryText');
        if (!box) return;
        const t = document.getElementById('modal_title').value.trim() || '(Untitled)';
        const sd = document.getElementById('modal_event_date').value.trim() || '—';
        const ed = document.getElementById('modal_end_date').value.trim() || sd;
        const st = document.getElementById('modal_start_time').value || '—';
        const et = document.getElementById('modal_end_time').value || '—';
        const vn = document.getElementById('modal_venue').value.trim() || '—';
        const uniSel = document.getElementById('modal_university_id');
        const uniTxt = uniSel ? uniSel.options[uniSel.selectedIndex]?.text : '';
        const pub = document.getElementById('modal_publish_status').checked ? 'Published' : 'Draft';
        box.textContent = `${t} | ${sd}${ed && ed !== sd ? ' to ' + ed : ''} (${st} – ${et}) | Venue: ${vn} | ${uniTxt} | ${pub}`;
    }

    if (modalForm) {
        modalForm._customValidate = function (showErr) {
            const sdEl = document.getElementById('modal_event_date');
            const edEl = document.getElementById('modal_end_date');
            const stEl = document.getElementById('modal_start_time');
            const etEl = document.getElementById('modal_end_time');
            const sd = (sdEl?.value || '').trim();
            const ed = (edEl?.value || '').trim() || sd;
            const st = (stEl?.value || '').trim();
            const et = (etEl?.value || '').trim();
            if (sd && ed && ed < sd) {
                showErr(edEl, 'End Date cannot be earlier than Start Date.');
                showEventStep(0);
                return false;
            }
            if (sd && ed === sd && st && et && et <= st) {
                showErr(etEl, 'End Time must be after Start Time.');
                showEventStep(0);
                return false;
            }
            return true;
        };
    }

    function setMediaPreview(wrapperId, imgId, cbId, relPath) {
        const wrap = document.getElementById(wrapperId);
        const img = document.getElementById(imgId);
        const cb = document.getElementById(cbId);
        if (!wrap || !img) return;
        if (cb) cb.checked = false;
        if (relPath) {
            img.src = '../' + relPath.replace(/^\/+/, '');
            wrap.classList.remove('d-none');
        } else {
            img.src = '';
            wrap.classList.add('d-none');
        }
    }

    function syncEventAllInstitutesNote() {
        const sel = document.getElementById('modal_university_id');
        const note = document.getElementById('eventAllInstitutesNote');
        if (sel && note) {
            note.classList.toggle('d-none', sel.value !== 'all');
        }
    }

    function populateEventFields(row, isDuplicate) {
        modalForm.reset();
        document.getElementById('modal_edit_id').value = isDuplicate ? '' : (row.id || '');
        document.getElementById('modal_title').value = isDuplicate ? ((row.title || 'Event') + ' (Copy)') : (row.title || '');
        document.getElementById('modal_description').value = row.description || '';
        const rowUni = (row.university_id && String(row.university_id).trim() !== '')
            ? String(row.university_id).trim().toLowerCase()
            : (isDuplicate ? defaultActiveInstitute : 'all');
        document.getElementById('modal_university_id').value = rowUni;
        syncEventAllInstitutesNote();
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
        document.getElementById('modal_publish_status').checked = isDuplicate ? false : (row.publish_status == 1);

        const roStatus = document.getElementById('modal_status_readonly');
        if (roStatus) {
            const st = row.status ? (row.status.charAt(0).toUpperCase() + row.status.slice(1)) : 'Upcoming';
            roStatus.textContent = isDuplicate ? 'Auto: Upcoming / Ongoing / Completed' : ('Auto: ' + st + ' (computed from dates & times)');
        }
        setMediaPreview('existingBannerPreview', 'existingBannerImg', 'remove_image_cb', isDuplicate ? null : row.image);
        setMediaPreview('existingQrPreview', 'existingQrImg', 'remove_qr_cb', isDuplicate ? null : row.qr_code_image);
        showEventStep(0);
    }

    // Prepare clean form on Add click
    document.getElementById('addNewBtn').addEventListener('click', function() {
        modalForm.reset();
        document.getElementById('modal_edit_id').value = '';
        document.getElementById('modal_university_id').value = defaultActiveInstitute;
        syncEventAllInstitutesNote();
        const roStatus = document.getElementById('modal_status_readonly');
        if (roStatus) roStatus.textContent = 'Auto: Upcoming / Ongoing / Completed';
        setMediaPreview('existingBannerPreview', 'existingBannerImg', 'remove_image_cb', null);
        setMediaPreview('existingQrPreview', 'existingQrImg', 'remove_qr_cb', null);
        modalTitle.innerText = 'Add Calendar Event';
        modalSubmitBtn.innerText = 'Save Event';
        document.getElementById('modal_publish_status').checked = true;
        showEventStep(0);
    });

    function editEvent(row) {
        modalTitle.innerText = 'Edit Calendar Event';
        modalSubmitBtn.innerText = 'Update Event';
        populateEventFields(row, false);
    }

    function duplicateEvent(row) {
        modalTitle.innerText = 'Duplicate Calendar Event';
        modalSubmitBtn.innerText = 'Save Copy';
        populateEventFields(row, true);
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
