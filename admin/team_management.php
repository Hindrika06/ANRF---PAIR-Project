<?php
require_once 'auth_check.php';
require_once 'role_access.php';
require_once 'includes/csrf.php';
require_once 'includes/flash.php';
require_once 'includes/list_toolbar.php';
require_once 'includes/empty_state.php';

// Auth Guard: Only Super Admin can access team management
if (!isSuperAdmin()) {
    header("Location: dashboard.php");
    exit();
}

require_once 'config/db.php';
ensureCsrfToken();

$error   = '';
$reopenModal = false;
$formValues = [
    'edit_id' => '',
    'full_name' => '',
    'designation' => '',
    'department' => '',
    'university' => 'University of Hyderabad',
    'email' => '',
    'phone' => '',
    'biography' => '',
    'linkedin' => '',
    'google_scholar' => '',
    'orcid' => '',
    'research_area' => '',
    'display_order' => 10,
    'status' => 'Active',
];

// Helper to check optional approval_status column without altering schema at runtime
$hasTeamApprovalCol = false;
try {
    $colCheck = $pdo->query("SHOW COLUMNS FROM `team` LIKE 'approval_status'")->fetch();
    $hasTeamApprovalCol = (bool)$colCheck;
} catch (PDOException $e) {
    $hasTeamApprovalCol = false;
}

// 1. HANDLE DELETE ACTION (POST ONLY with CSRF validation)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        requireCsrfPost();
        $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$deleteId || $deleteId <= 0) {
            $error = 'Invalid team member selected for deletion.';
        } else {
            $stmt = $pdo->prepare("SELECT full_name, profile_image FROM `team` WHERE id = :id");
            $stmt->execute([':id' => $deleteId]);
            $row = $stmt->fetch();

            $stmt = $pdo->prepare("DELETE FROM `team` WHERE id = :id");
            $stmt->execute([':id' => $deleteId]);

            if ($row && !empty($row['profile_image']) && file_exists('../' . $row['profile_image'])) {
                @unlink('../' . $row['profile_image']);
            }
            $deletedName = $row['full_name'] ?? ('Member #' . $deleteId);
            setFlash('success', "Team member \"{$deletedName}\" deleted.");
            adminRedirect();
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'team_delete', 'Failed to delete the team member. Please try again.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// 3. HANDLE FORM SUBMISSIONS (ADD OR UPDATE)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') !== 'delete') {
    $newUploadedPath = null;
    $formValues = [
        'edit_id' => trim($_POST['edit_id'] ?? ''),
        'full_name' => trim($_POST['full_name'] ?? ''),
        'designation' => trim($_POST['designation'] ?? ''),
        'department' => trim($_POST['department'] ?? ''),
        'university' => trim($_POST['university'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'biography' => trim($_POST['biography'] ?? ''),
        'linkedin' => trim($_POST['linkedin'] ?? ''),
        'google_scholar' => trim($_POST['google_scholar'] ?? ''),
        'orcid' => trim($_POST['orcid'] ?? ''),
        'research_area' => trim($_POST['research_area'] ?? ''),
        'display_order' => isset($_POST['display_order']) ? max(1, (int)$_POST['display_order']) : 10,
        'status' => $_POST['status'] ?? 'Inactive',
    ];
    try {
        requireCsrfPost();
        $full_name      = $formValues['full_name'];
        $designation    = $formValues['designation'];
        $department     = $formValues['department'];
        $university     = $formValues['university'];
        $email          = $formValues['email'];
        $phone          = $formValues['phone'];
        $biography      = $formValues['biography'];
        $linkedin       = $formValues['linkedin'];
        $google_scholar = $formValues['google_scholar'];
        $orcid          = $formValues['orcid'];
        $research_area  = $formValues['research_area'];
        $display_order  = $formValues['display_order'];
        $rawStatus      = $formValues['status'];
        if (!in_array($rawStatus, ['Active', 'Inactive'], true)) {
            throw new RuntimeException('Invalid status value.');
        }
        $status         = $rawStatus;
        $edit_id        = !empty($formValues['edit_id']) ? (int)$formValues['edit_id'] : null;

        if ($full_name === '' || $designation === '') {
            $error = 'Full Name and Designation are required.';
            $reopenModal = true;
        } else {
            $uploadDir = '../uploads/team/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $profileImage = null;
            $oldImageToDelete = null;

            // Handle Profile Image Upload
            if (!empty($_FILES['profile_image']['name'])) {
                $f = $_FILES['profile_image'];

                if ($f['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException("File upload failed (error code " . (int)$f['error'] . ").");
                }
                if ($f['size'] > 5 * 1024 * 1024) {
                    throw new RuntimeException("Profile photo exceeds maximum allowed 5 MB limit.");
                }
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    throw new RuntimeException("Invalid file type. Only JPG, JPEG, PNG, and WEBP are allowed.");
                }
                if (!@getimagesize($f['tmp_name'])) {
                    throw new RuntimeException("Uploaded file is not a valid image.");
                }

                $destFileName = bin2hex(random_bytes(12)) . '.' . $ext;
                $destFullPath = $uploadDir . $destFileName;

                if (!move_uploaded_file($f['tmp_name'], $destFullPath)) {
                    throw new RuntimeException("Could not save the uploaded profile image.");
                }
                $profileImage = 'uploads/team/' . $destFileName;
                $newUploadedPath = $destFullPath;

                if ($edit_id) {
                    $stmt = $pdo->prepare("SELECT profile_image FROM `team` WHERE id = :id");
                    $stmt->execute([':id' => $edit_id]);
                    $oldRow = $stmt->fetch();
                    if ($oldRow && !empty($oldRow['profile_image'])) {
                        $oldImageToDelete = $oldRow['profile_image'];
                    }
                }
            }

            $is_super = isSuperAdmin();
            $approvalStatus = $is_super ? 'Approved' : 'Pending';

            if ($edit_id) {
                $setCols = "full_name = :full_name, designation = :designation, department = :department, university = :university, biography = :biography, email = :email, phone = :phone, linkedin = :linkedin, google_scholar = :google_scholar, orcid = :orcid, research_area = :research_area, display_order = :display_order, status = :status";
                $params = [
                    ':full_name'      => $full_name,
                    ':designation'    => $designation,
                    ':department'     => $department,
                    ':university'     => $university,
                    ':biography'      => $biography,
                    ':email'          => $email,
                    ':phone'          => $phone,
                    ':linkedin'       => $linkedin,
                    ':google_scholar' => $google_scholar,
                    ':orcid'          => $orcid,
                    ':research_area'  => $research_area,
                    ':display_order'  => $display_order,
                    ':status'         => $status,
                    ':id'             => $edit_id
                ];
                if ($profileImage) {
                    $setCols .= ", profile_image = :profile_image";
                    $params[':profile_image'] = $profileImage;
                }
                if ($hasTeamApprovalCol) {
                    $setCols .= ", approval_status = :approval_status";
                    $params[':approval_status'] = $approvalStatus;
                }
                $stmt = $pdo->prepare("UPDATE `team` SET $setCols WHERE id = :id");
                $stmt->execute($params);

                if ($oldImageToDelete && file_exists('../' . $oldImageToDelete)) {
                    @unlink('../' . $oldImageToDelete);
                }

                if (!$is_super) {
                    submitKpiApprovalRequest($pdo, 'Team Management', 'team', $prefix ?? 'uoh', $edit_id, 'UPDATE', $params);
                    setFlash('info', "Changes to \"{$full_name}\" submitted for Hub approval.");
                    adminRedirect();
                } else {
                    setFlash('success', "Team member \"{$full_name}\" updated.");
                    adminRedirect();
                }
            } else {
                $cols = "full_name, designation, department, university, profile_image, biography, email, phone, linkedin, google_scholar, orcid, research_area, display_order, status";
                $vals = ":full_name, :designation, :department, :university, :profile_image, :biography, :email, :phone, :linkedin, :google_scholar, :orcid, :research_area, :display_order, :status";
                $params = [
                    ':full_name'      => $full_name,
                    ':designation'    => $designation,
                    ':department'     => $department,
                    ':university'     => $university,
                    ':profile_image'  => $profileImage,
                    ':biography'      => $biography,
                    ':email'          => $email,
                    ':phone'          => $phone,
                    ':linkedin'       => $linkedin,
                    ':google_scholar' => $google_scholar,
                    ':orcid'          => $orcid,
                    ':research_area'  => $research_area,
                    ':display_order'  => $display_order,
                    ':status'         => $status,
                ];
                if ($hasTeamApprovalCol) {
                    $cols .= ", approval_status";
                    $vals .= ", :approval_status";
                    $params[':approval_status'] = $approvalStatus;
                }
                $stmt = $pdo->prepare("INSERT INTO `team` ($cols) VALUES ($vals)");
                $stmt->execute($params);
                $new_id = (int)$pdo->lastInsertId();

                if (!$is_super) {
                    submitKpiApprovalRequest($pdo, 'Team Management', 'team', $prefix ?? 'uoh', $new_id, 'CREATE', $params);
                    setFlash('info', "Team member \"{$full_name}\" submitted for Hub approval.");
                    adminRedirect();
                } else {
                    setFlash('success', "Team member \"{$full_name}\" added.");
                    adminRedirect();
                }
            }
        }
    } catch (PDOException $e) {
        if ($newUploadedPath && file_exists($newUploadedPath)) @unlink($newUploadedPath);
        $error = logAndFriendlyDbError($e, 'team_save', 'Could not save the team member. Please try again.');
        $reopenModal = true;
    } catch (RuntimeException $e) {
        if ($newUploadedPath && file_exists($newUploadedPath)) @unlink($newUploadedPath);
        $error = $e->getMessage();
        $reopenModal = true;
    }
}

// 4. PREPARE SELECT FILTERS AND SEARCH
$search = trim($_GET['search'] ?? '');
$filter_uni = trim($_GET['university'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$isFiltered = ($search !== '' || $filter_uni !== '' || $filter_status !== '');

$where_clauses = [];
$params = [];

if ($search !== '') {
    $where_clauses[] = "(full_name LIKE :search OR designation LIKE :search OR department LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if ($filter_uni !== '') {
    $where_clauses[] = "university = :filter_uni";
    $params[':filter_uni'] = $filter_uni;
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
    $count_sql = "SELECT COUNT(*) FROM `team` $where_sql";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_records = (int)$stmt->fetchColumn();
    $total_pages = max(1, (int)ceil($total_records / $limit));
    if ($page > $total_pages) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
    }

    // Main records query (sorted by display order ASC, then full name ASC)
    $select_sql = "SELECT * FROM `team` $where_sql ORDER BY display_order ASC, full_name ASC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($select_sql);
    
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->execute();
    $records = $stmt->fetchAll();

    // Fetch KPI stats
    $total_members = $pdo->query("SELECT COUNT(*) FROM `team`")->fetchColumn();
    $active_count = $pdo->query("SELECT COUNT(*) FROM `team` WHERE status = 'Active'")->fetchColumn();
    $inactive_count = $pdo->query("SELECT COUNT(*) FROM `team` WHERE status = 'Inactive'")->fetchColumn();

} catch (PDOException $e) {
    $error = logAndFriendlyDbError($e, 'team_fetch', 'Could not load team members. Please try again.');
    $records = [];
    $total_records = 0;
    $total_pages = 1;
    $total_members = 0;
    $active_count = 0;
    $inactive_count = 0;
}

include 'nav_header.php';
include 'header.php';
include 'sidebar.php';
include 'loader.php';
?>

<link rel="stylesheet" href="vendor/bootstrap-select/css/bootstrap-select.min.css">
<style>
    .pages-stat-card.purple { background: #6d28d9; }
    .pages-stat-card.green { background: #047857; }
    .pages-stat-card.slate { background: #475569; }
</style>

<div id="main-wrapper" class="view-team">
    <div class="content-body default-height">
        <div class="container-fluid">

            <?php include 'institute_banner.php'; ?>

            <?php
            renderPagesHeader(
                'Team Members',
                'Manage faculty investigators, coordinators, staff, and scholars displayed on the public Team page.'
            );
            renderFlashMessages($error);
            ?>

            <!-- KPI Row -->
            <div class="row mb-4">
                <div class="col-xl-4 col-sm-6 mb-3">
                    <div class="card pages-stat-card purple text-center">
                        <div class="small opacity-90 mb-1"><i class="fa-solid fa-users me-1"></i> Total Team Members</div>
                        <div class="fs-2 fw-bold"><?= (int)$total_members ?></div>
                    </div>
                </div>
                <div class="col-xl-4 col-sm-6 mb-3">
                    <div class="card pages-stat-card green text-center">
                        <div class="small opacity-90 mb-1"><i class="fa-solid fa-user-check me-1"></i> Active (Public)</div>
                        <div class="fs-2 fw-bold"><?= (int)$active_count ?></div>
                    </div>
                </div>
                <div class="col-xl-4 col-sm-6 mb-3">
                    <div class="card pages-stat-card slate text-center">
                        <div class="small opacity-90 mb-1"><i class="fa-solid fa-user-slash me-1"></i> Inactive (Hidden)</div>
                        <div class="fs-2 fw-bold"><?= (int)$inactive_count ?></div>
                    </div>
                </div>
            </div>

            <!-- List Grid Registry -->
            <div class="card pages-card">
                <?php
                $uniOptions = ['' => 'All Universities'];
                foreach ($adminPrefixFullNames as $pKey => $uName) {
                    if ($pKey === 'all') continue;
                    $uniOptions[$uName] = $uName;
                }
                $addTeamBtn = '<button type="button" class="btn btn-sm btn-pages-primary" data-bs-toggle="modal" data-bs-target="#memberModal" id="addNewBtn"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Team Member</button>';
                renderListToolbar([
                    'action' => 'team_management.php',
                    'search' => $search,
                    'search_placeholder' => 'Search name, designation, department...',
                    'filters' => [
                        [
                            'name' => 'university',
                            'label' => 'University',
                            'value' => $filter_uni,
                            'options' => $uniOptions,
                        ],
                        [
                            'name' => 'status',
                            'label' => 'Status',
                            'value' => $filter_status,
                            'options' => ['' => 'All Statuses', 'Active' => 'Active', 'Inactive' => 'Inactive'],
                        ],
                    ],
                    'per_page' => $limit,
                    'add_button_html' => $addTeamBtn,
                    'clear_url' => buildNavUrl('team_management.php'),
                ]);
                ?>

                <?php if (empty($records)): ?>
                    <?php renderEmptyState(
                        'fa-solid fa-users',
                        'No team members added yet',
                        'Add principal investigators, coordinators, and researchers to showcase the ANRF-PAIR team publicly.',
                        $addTeamBtn,
                        $isFiltered,
                        buildNavUrl('team_management.php')
                    ); ?>
                <?php else: ?>
                    <!-- Data Table -->
                    <div class="table-responsive">
                        <table class="table pages-table pages-table-mobile align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 55px;">S.No</th>
                                    <th>Photo</th>
                                    <th>Full Name</th>
                                    <th>Designation &amp; Org</th>
                                    <th>Department</th>
                                    <th>Order</th>
                                    <th>Status</th>
                                    <th style="width: 130px; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sno = $offset + 1;
                                foreach ($records as $row):
                                    $photo = !empty($row['profile_image']) && file_exists('../' . $row['profile_image']) ? '../' . $row['profile_image'] : 'images/profile/pic1.jpg';
                                    $isActiveRow = ($row['status'] ?? 'Active') === 'Active';
                                ?>
                                <tr>
                                    <td data-label="S.No"><span class="pages-index-badge"><?= $sno++ ?></span></td>
                                    <td data-label="Photo">
                                        <img src="<?= htmlspecialchars($photo) ?>" alt="<?= htmlspecialchars($row['full_name']) ?>" style="width:42px; height:42px; object-fit:cover; border-radius:50%; border:2px solid #e2e8f0;">
                                    </td>
                                    <td data-label="Full Name">
                                        <strong class="text-dark d-block"><?= htmlspecialchars($row['full_name']) ?></strong>
                                        <?php if (!empty($row['email'])): ?><small class="text-muted"><?= htmlspecialchars($row['email']) ?></small><?php endif; ?>
                                    </td>
                                    <td data-label="Designation">
                                        <span class="d-block fw-semibold text-dark"><?= htmlspecialchars($row['designation']) ?></span>
                                        <small class="text-muted"><?= htmlspecialchars($row['university']) ?></small>
                                    </td>
                                    <td data-label="Department"><?= htmlspecialchars($row['department'] ?: '—') ?></td>
                                    <td data-label="Order"><span class="badge bg-light text-dark border">Order: <?= (int)$row['display_order'] ?></span></td>
                                    <td data-label="Status">
                                        <span class="badge <?= $isActiveRow ? 'badge-aa-active' : 'badge-aa-inactive' ?>">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
                                    </td>
                                    <td data-label="Actions" class="text-end">
                                        <div class="pages-row-actions">
                                            <button type="button" class="btn btn-action-icon btn-action-view"
                                                    onclick='viewMember(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8") ?>)'
                                                    data-bs-toggle="tooltip" title="View member" aria-label="View <?= htmlspecialchars($row['full_name']) ?>">
                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-action-icon btn-action-edit"
                                                    data-bs-toggle="modal" data-bs-target="#memberModal"
                                                    onclick='editMember(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8") ?>)'
                                                    title="Edit member" aria-label="Edit <?= htmlspecialchars($row['full_name']) ?>">
                                                <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-action-icon btn-action-delete js-pages-delete"
                                                    data-id="<?= (int)$row['id'] ?>"
                                                    data-item-name="<?= htmlspecialchars($row['full_name'] ?: 'this member') ?>"
                                                    data-form-action="<?= htmlspecialchars(buildNavUrl('team_management.php')) ?>"
                                                    data-bs-toggle="tooltip" title="Delete member" aria-label="Delete <?= htmlspecialchars($row['full_name']) ?>">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php renderPaginationBar($page, $total_pages, $total_records, $limit, ['search' => $search, 'university' => $filter_uni, 'status' => $filter_status], 'team members'); ?>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<!-- ── ADD / EDIT MEMBER MODAL ── -->
<div class="modal fade" id="memberModal" tabindex="-1" aria-labelledby="memberModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="memberModalLabel">Member Registration Form</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="modalForm" action="<?= htmlspecialchars(buildNavUrl('team_management.php')) ?>" enctype="multipart/form-data" data-pages-validate="true" novalidate>
                <?= csrfHiddenInput() ?>
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="modal_edit_id" value="<?= htmlspecialchars($formValues['edit_id']) ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="modal_full_name" class="form-label text-dark fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" id="modal_full_name" class="form-control" required value="<?= htmlspecialchars($formValues['full_name']) ?>" placeholder="Enter full name">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="modal_designation" class="form-label text-dark fw-semibold">Designation <span class="text-danger">*</span></label>
                            <input type="text" name="designation" id="modal_designation" class="form-control" required value="<?= htmlspecialchars($formValues['designation']) ?>" placeholder="e.g. Principal Investigator, Assistant Professor">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="modal_department" class="form-label text-dark fw-semibold">Department / Center</label>
                            <input type="text" name="department" id="modal_department" class="form-control" value="<?= htmlspecialchars($formValues['department']) ?>" placeholder="e.g. School of Computer Sciences">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="modal_university" class="form-label text-dark fw-semibold">University / Organisation</label>
                            <select name="university" id="modal_university" class="form-select">
                                <?php foreach ($adminPrefixFullNames as $pKey => $name): if ($pKey === 'all') continue; ?>
                                    <option value="<?= htmlspecialchars($name) ?>" <?= ($formValues['university'] === $name) ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="modal_email" class="form-label text-dark fw-semibold">Email Address (Optional)</label>
                            <input type="email" name="email" id="modal_email" class="form-control" value="<?= htmlspecialchars($formValues['email']) ?>" placeholder="e.g. member@university.edu">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="modal_phone" class="form-label text-dark fw-semibold">Phone / Contact (Optional)</label>
                            <input type="text" name="phone" id="modal_phone" class="form-control" value="<?= htmlspecialchars($formValues['phone']) ?>" placeholder="e.g. +91 9876543210">
                        </div>

                        <div class="col-md-12 mb-3">
                            <label for="modal_biography" class="form-label text-dark fw-semibold">Biography / Research Summary (Optional)</label>
                            <textarea name="biography" id="modal_biography" class="form-control" rows="3" placeholder="Brief biography or details about project activities..."><?= htmlspecialchars($formValues['biography']) ?></textarea>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="modal_linkedin" class="form-label text-dark fw-semibold">LinkedIn Profile Link</label>
                            <input type="url" name="linkedin" id="modal_linkedin" class="form-control" value="<?= htmlspecialchars($formValues['linkedin']) ?>" placeholder="https://linkedin.com/in/...">
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="modal_google_scholar" class="form-label text-dark fw-semibold">Google Scholar Profile Link</label>
                            <input type="url" name="google_scholar" id="modal_google_scholar" class="form-control" value="<?= htmlspecialchars($formValues['google_scholar']) ?>" placeholder="https://scholar.google.com/...">
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="modal_orcid" class="form-label text-dark fw-semibold">ORCID ID Link / Code</label>
                            <input type="text" name="orcid" id="modal_orcid" class="form-control" value="<?= htmlspecialchars($formValues['orcid']) ?>" placeholder="e.g. 0000-0002-1825-0097">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="modal_research_area" class="form-label text-dark fw-semibold">Primary Research Area</label>
                            <input type="text" name="research_area" id="modal_research_area" class="form-control" value="<?= htmlspecialchars($formValues['research_area']) ?>" placeholder="e.g. Artificial Intelligence, Protein Crystallography">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="modal_display_order" class="form-label text-dark fw-semibold">Display Sorting Order <span class="text-danger">*</span></label>
                            <input type="number" name="display_order" id="modal_display_order" class="form-control" required value="<?= (int)$formValues['display_order'] ?>" min="1">
                            <div class="form-text">Lower numbers appear first on the page (e.g. 1=Director, 5=PI, 20=Student).</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="modal_profile_image" class="form-label text-dark fw-semibold">Profile Photo Upload</label>
                            <input type="file" name="profile_image" id="modal_profile_image" class="form-control" accept="image/*">
                            <div class="form-text">Optional. Max 5MB (JPG, PNG, WEBP). Overwrites previous image.</div>
                        </div>

                        <div class="col-md-6 mb-3 d-flex align-items-center">
                            <div class="form-check form-switch mt-4">
                                <input type="hidden" name="status" value="Inactive">
                                <input class="form-check-input" type="checkbox" name="status" value="Active" id="modal_status" <?= ($formValues['status'] === 'Active') ? 'checked' : '' ?>>
                                <label class="form-check-label text-dark fw-semibold" for="modal_status">Active Status (Visible to public)</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-pages-primary" id="modalSubmitBtn" data-loading-text="Saving...">Save Member</button>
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
    const modalTitle     = document.getElementById('memberModalLabel');
    const modalSubmitBtn = document.getElementById('modalSubmitBtn');
    const modalForm      = document.getElementById('modalForm');

    // Prepare clean form on Add click
    document.getElementById('addNewBtn').addEventListener('click', function() {
        modalForm.reset();
        document.getElementById('modal_edit_id').value = '';
        modalTitle.innerText = 'Add Team Member';
        modalSubmitBtn.innerText = 'Save Member';
        document.getElementById('modal_status').checked = true;
    });

    function editMember(row) {
        modalForm.reset();
        modalTitle.innerText = 'Edit Team Member';
        modalSubmitBtn.innerText = 'Update Member';

        document.getElementById('modal_edit_id').value = row.id;
        document.getElementById('modal_full_name').value = row.full_name;
        document.getElementById('modal_designation').value = row.designation;
        document.getElementById('modal_department').value = row.department;
        document.getElementById('modal_university').value = row.university;
        document.getElementById('modal_email').value = row.email;
        document.getElementById('modal_phone').value = row.phone;
        document.getElementById('modal_biography').value = row.biography;
        document.getElementById('modal_linkedin').value = row.linkedin;
        document.getElementById('modal_google_scholar').value = row.google_scholar;
        document.getElementById('modal_orcid').value = row.orcid;
        document.getElementById('modal_research_area').value = row.research_area;
        document.getElementById('modal_display_order').value = row.display_order;
        document.getElementById('modal_status').checked = (row.status === 'Active');
    }

    <?php if ($reopenModal): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var memberModalEl = document.getElementById('memberModal');
        if (memberModalEl && window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(memberModalEl).show();
        }
    });
    <?php endif; ?>

    function viewMember(row) {
        openKpiRecordViewModal({
            moduleTitle: 'Team Directory Member Details',
            recordTitle: row.full_name,
            instituteName: row.university,
            extraStatus: row.status ? row.status.toUpperCase() : 'ACTIVE',
            fields: [
                { label: 'Full Name', value: row.full_name, type: 'text', icon: 'fa-solid fa-user-gear' },
                { label: 'Designation', value: row.designation, icon: 'fa-solid fa-briefcase' },
                { label: 'Department', value: row.department || 'None', icon: 'fa-solid fa-building' },
                { label: 'University / Institution', value: row.university || 'None', icon: 'fa-solid fa-university' },
                { label: 'Email Address', value: row.email || 'None', type: row.email ? 'link' : 'text', linkText: row.email, icon: 'fa-solid fa-envelope' },
                { label: 'Phone Number', value: row.phone || 'None', icon: 'fa-solid fa-phone' },
                { label: 'Profile Photo', value: row.profile_image, type: 'image', icon: 'fa-solid fa-image' },
                { label: 'Research Area', value: row.research_area || 'None', icon: 'fa-solid fa-flask' },
                { label: 'Biography / Notes', value: row.biography || 'None', type: 'longtext', icon: 'fa-solid fa-quote-left' },
                { label: 'LinkedIn Profile', value: row.linkedin || 'None', type: row.linkedin ? 'link' : 'text', icon: 'fa-brands fa-linkedin' },
                { label: 'Google Scholar', value: row.google_scholar || 'None', type: row.google_scholar ? 'link' : 'text', icon: 'fa-solid fa-graduation-cap' },
                { label: 'ORCID iD', value: row.orcid || 'None', icon: 'fa-solid fa-id-badge' },
                { label: 'Display Order', value: row.display_order || 10, icon: 'fa-solid fa-arrow-down-short-wide' },
                { label: 'Status', value: row.status || 'Active', type: 'badge', icon: 'fa-solid fa-toggle-on' }
            ]
        });
    }
</script>

<?php include 'includes/view_modal.php'; ?>
<?php include 'footer.php'; ?>
