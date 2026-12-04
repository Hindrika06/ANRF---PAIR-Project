<?php
require_once 'auth_check.php';
require_once 'config/db.php';
require_once 'role_access.php';
require_once 'includes/csrf.php';
require_once 'includes/flash.php';
require_once 'includes/list_toolbar.php';
require_once 'includes/empty_state.php';

if (!isSuperAdmin()) {
    header("Location: dashboard.php");
    exit();
}

ensureCsrfToken();

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$isHubAdminRole = function ($role): bool {
    return in_array(strtolower(trim((string)$role)), ['super_admin', 'superadmin', 'hub_admin'], true);
};

$message = '';
$reopenModal = false;
$formValues = [
    'edit_id' => '',
    'username' => '',
    'institute_prefix' => 'cuk',
];

// 1. HANDLE DELETE ACTION (POST ONLY with CSRF validation)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        requireCsrfPost();
        $delId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$delId || $delId <= 0) {
            $message = 'Invalid admin account selected.';
        } elseif ($delId === $currentUserId) {
            $message = 'Error: You cannot delete your own active account.';
        } else {
            $stmt = $pdo->prepare('SELECT username, role FROM users WHERE id = ?');
            $stmt->execute([$delId]);
            $uRow = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$uRow) {
                $message = 'Admin account not found.';
            } elseif ($isHubAdminRole($uRow['role'])) {
                $message = 'Error: Hub Admin accounts are protected and cannot be deleted.';
            } else {
                $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
                $stmt->execute([$delId]);
                setFlash('success', "Spoke Admin \"{$uRow['username']}\" deleted.");
                adminRedirect();
            }
        }
    } catch (PDOException $e) {
        $message = logAndFriendlyDbError($e, 'manage_admins_delete', 'Could not delete the account. Please try again.');
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
}

// 1b. HANDLE SUSPEND / ACTIVATE ACTION (POST ONLY with CSRF validation)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'toggle_active') {
    try {
        requireCsrfPost();
        $targetId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $newState = isset($_POST['new_state']) ? (int)$_POST['new_state'] : null;
        if (!$targetId || $targetId <= 0 || !in_array($newState, [0, 1], true)) {
            $message = 'Invalid account status change request.';
        } elseif ($targetId === $currentUserId) {
            $message = 'Error: You cannot suspend your own active account.';
        } else {
            $stmt = $pdo->prepare('SELECT username, role FROM users WHERE id = ?');
            $stmt->execute([$targetId]);
            $uRow = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$uRow) {
                $message = 'Admin account not found.';
            } elseif ($isHubAdminRole($uRow['role'])) {
                $message = 'Error: Hub Admin accounts are protected and cannot be suspended.';
            } else {
                $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
                $stmt->execute([$newState, $targetId]);
                $verb = ($newState === 0) ? 'suspended' : 'activated';
                setFlash('success', "Spoke Admin \"{$uRow['username']}\" {$verb}.");
                adminRedirect();
            }
        }
    } catch (PDOException $e) {
        $message = logAndFriendlyDbError($e, 'manage_admins_toggle', 'Could not update account status. Please try again.');
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
}

// 2. HANDLE FORM SUBMISSIONS (ADD OR UPDATE)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !in_array($_POST['action'] ?? '', ['delete', 'toggle_active'], true)) {
    $formValues = [
        'edit_id' => trim($_POST['edit_id'] ?? ''),
        'username' => trim($_POST['username'] ?? ''),
        'institute_prefix' => trim($_POST['institute_prefix'] ?? 'cuk'),
    ];
    try {
        requireCsrfPost();
        $username = $formValues['username'];
        $password = trim($_POST['password'] ?? '');
        $institute_prefix = $formValues['institute_prefix'];
        $edit_id = !empty($formValues['edit_id']) ? (int)$formValues['edit_id'] : null;

        if ($username === '' || !in_array($institute_prefix, $adminAllowedPrefixes, true)) {
            $message = 'Please enter a valid username and select an institute.';
            $reopenModal = true;
        } else {
            if ($edit_id) {
                if ($edit_id === $currentUserId) {
                    $message = 'Error: You cannot edit or demote your own Hub Admin account here.';
                    $reopenModal = true;
                } else {
                    $roleStmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
                    $roleStmt->execute([$edit_id]);
                    $targetRole = $roleStmt->fetchColumn();

                    if ($targetRole === false) {
                        $message = 'Admin account not found.';
                        $reopenModal = true;
                    } elseif ($isHubAdminRole($targetRole)) {
                        $message = 'Error: Hub Admin accounts are protected and cannot be modified here.';
                        $reopenModal = true;
                    } else {
                        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
                        $checkStmt->execute([$username, $edit_id]);
                        if ($checkStmt->fetch()) {
                            $message = 'This username is already taken by another user.';
                            $reopenModal = true;
                        } else {
                            if ($password !== '') {
                                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                                $stmt = $pdo->prepare('UPDATE users SET username = ?, password = ?, institute_prefix = ? WHERE id = ?');
                                $stmt->execute([$username, $hashedPassword, $institute_prefix, $edit_id]);
                            } else {
                                $stmt = $pdo->prepare('UPDATE users SET username = ?, institute_prefix = ? WHERE id = ?');
                                $stmt->execute([$username, $institute_prefix, $edit_id]);
                            }
                            setFlash('success', "Spoke Admin \"{$username}\" updated.");
                            adminRedirect();
                        }
                    }
                }
            } else {
                if ($password === '') {
                    $message = 'Password is required for new accounts.';
                    $reopenModal = true;
                } else {
                    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
                    $checkStmt->execute([$username]);
                    if ($checkStmt->fetch()) {
                        $message = 'This username is already registered.';
                        $reopenModal = true;
                    } else {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare('INSERT INTO users (username, password, institute_prefix, role, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())');
                        $stmt->execute([$username, $hashedPassword, $institute_prefix, 'admin']);
                        setFlash('success', "Spoke Admin \"{$username}\" created for " . getInstituteLabel($institute_prefix) . ".");
                        adminRedirect();
                    }
                }
            }
        }
    } catch (PDOException $e) {
        $message = logAndFriendlyDbError($e, 'manage_admins_save', 'Could not save the admin account. Please try again.');
        $reopenModal = true;
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
        $reopenModal = true;
    }
}

// Filters & Server-side Pagination
$search = trim($_GET['search'] ?? '');
$filterInst = trim($_GET['inst'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');
$isFiltered = ($search !== '' || $filterInst !== '' || $filterStatus !== '');
$pg = getPaginationState(10);

$where = [];
$binds = [];
if ($search !== '') {
    $where[] = "username LIKE :search";
    $binds[':search'] = '%' . $search . '%';
}
if ($filterInst !== '') {
    $where[] = "institute_prefix = :inst";
    $binds[':inst'] = $filterInst;
}
if ($filterStatus === '1' || $filterStatus === '0') {
    $where[] = "is_active = :active";
    $binds[':active'] = (int)$filterStatus;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$admins = [];
$total_records = 0;
$total_pages = 1;
$page = $pg['page'];
try {
    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM users $whereSql");
    $cntStmt->execute($binds);
    $total_records = (int)$cntStmt->fetchColumn();
    $total_pages = max(1, (int)ceil($total_records / $pg['per_page']));
    $page = min($pg['page'], $total_pages);
    $offset = ($page - 1) * $pg['per_page'];

    $stmt = $pdo->prepare("SELECT id, username, institute_prefix, role, is_active, created_at FROM users $whereSql ORDER BY id ASC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $pg['per_page'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    foreach ($binds as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = $message !== '' ? $message : logAndFriendlyDbError($e, 'manage_admins_fetch', 'Could not load admin accounts.');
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
                'Spoke Admins',
                'Create, update, suspend, or remove university spoke administrator logins.'
            );
            renderFlashMessages($message);
            ?>

            <div class="card pages-card">
                <?php
                $instOpts = ['' => 'All Institutes'];
                foreach ($adminAllowedPrefixes as $ap) {
                    $instOpts[$ap] = getInstituteLabel($ap);
                }
                $addAdminBtn = '<button type="button" class="btn btn-sm btn-pages-primary" onclick="openAddAdminModal()"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Spoke Admin</button>';
                renderListToolbar([
                    'action' => 'manage_admins.php',
                    'search' => $search,
                    'search_placeholder' => 'Search username / email...',
                    'filters' => [
                        [
                            'name' => 'inst',
                            'label' => 'Institute',
                            'value' => $filterInst,
                            'options' => $instOpts,
                        ],
                        [
                            'name' => 'status',
                            'label' => 'Status',
                            'value' => $filterStatus,
                            'options' => ['' => 'All Statuses', '1' => 'Active', '0' => 'Suspended'],
                        ],
                    ],
                    'per_page' => $pg['per_page'],
                    'add_button_html' => $addAdminBtn,
                    'clear_url' => buildNavUrl('manage_admins.php'),
                ]);
                ?>

                <?php if (empty($admins)): ?>
                    <?php renderEmptyState(
                        'fa-solid fa-users-cog',
                        'No spoke admin accounts found',
                        'Create a spoke admin login so university coordinators can submit KPI records for review.',
                        $addAdminBtn,
                        $isFiltered,
                        buildNavUrl('manage_admins.php')
                    ); ?>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table pages-table pages-table-mobile align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 60px;">ID</th>
                                    <th>Username / Email</th>
                                    <th>Assigned Institute</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Created At</th>
                                    <th style="min-width: 220px; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($admins as $admin):
                                    $adminId = (int)$admin['id'];
                                    $isProtectedHub = $isHubAdminRole($admin['role']);
                                    $isSelf = ($adminId === $currentUserId);
                                    $isAccActive = !isset($admin['is_active']) || (int)$admin['is_active'] === 1;
                                    $adminJson = htmlspecialchars(json_encode($admin), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <tr>
                                        <td data-label="ID" class="fw-bold"><?= $adminId ?></td>
                                        <td data-label="Username"><strong class="text-dark"><?= htmlspecialchars($admin['username']) ?></strong></td>
                                        <td data-label="Institute">
                                            <span class="badge bg-primary"><?= htmlspecialchars(getInstituteLabel($admin['institute_prefix'])) ?></span>
                                        </td>
                                        <td data-label="Role">
                                            <span class="badge" style="background-color: #bc2121; color: #fff;">
                                                <?= htmlspecialchars(getRoleDisplayName($admin['role'])) ?>
                                            </span>
                                        </td>
                                        <td data-label="Status">
                                            <span class="badge <?= $isAccActive ? 'badge-aa-active' : 'badge-aa-inactive' ?>">
                                                <?= $isAccActive ? 'Active' : 'Suspended' ?>
                                            </span>
                                        </td>
                                        <td data-label="Created"><small class="text-muted"><?= htmlspecialchars($admin['created_at']) ?></small></td>
                                        <td data-label="Actions" class="text-end">
                                            <div class="pages-row-actions">
                                                <button type="button" class="btn btn-action-icon btn-action-view" onclick='viewAdmin(<?= $adminJson ?>)' data-bs-toggle="tooltip" title="View account" aria-label="View <?= htmlspecialchars($admin['username']) ?>">
                                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                                </button>
                                                <?php if ($isProtectedHub || $isSelf): ?>
                                                    <span class="badge bg-light text-dark border px-2 py-1" title="Hub Admin accounts are protected">
                                                        <i class="fa-solid fa-lock me-1" aria-hidden="true"></i> Hub Admin - protected
                                                    </span>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-action-icon btn-action-edit" onclick='openEditAdminModal(<?= $adminJson ?>)' data-bs-toggle="tooltip" title="Edit account" aria-label="Edit <?= htmlspecialchars($admin['username']) ?>">
                                                        <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-action-icon btn-action-secondary js-pages-delete"
                                                            data-id="<?= $adminId ?>"
                                                            data-id-field="id"
                                                            data-action-name="toggle_active"
                                                            data-extra-name="new_state"
                                                            data-extra-value="<?= $isAccActive ? '0' : '1' ?>"
                                                            data-delete-title="<?= $isAccActive ? 'Suspend Account?' : 'Activate Account?' ?>"
                                                            data-delete-message="<?= $isAccActive ? 'Suspend' : 'Activate' ?> spoke admin account &quot;<?= htmlspecialchars($admin['username']) ?>&quot;?"
                                                            data-confirm-text="<?= $isAccActive ? 'Suspend' : 'Activate' ?>"
                                                            data-form-action="<?= htmlspecialchars(buildNavUrl('manage_admins.php')) ?>"
                                                            data-bs-toggle="tooltip" title="<?= $isAccActive ? 'Suspend account' : 'Activate account' ?>" aria-label="<?= $isAccActive ? 'Suspend' : 'Activate' ?> <?= htmlspecialchars($admin['username']) ?>">
                                                        <i class="fa-solid <?= $isAccActive ? 'fa-ban' : 'fa-check' ?>" aria-hidden="true"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-action-icon btn-action-delete js-pages-delete"
                                                            data-id="<?= $adminId ?>"
                                                            data-id-field="id"
                                                            data-action-name="delete"
                                                            data-item-name="<?= htmlspecialchars($admin['username']) ?>"
                                                            data-delete-title="Delete Spoke Admin?"
                                                            data-delete-message="Delete spoke admin account &quot;<?= htmlspecialchars($admin['username']) ?>&quot;? This action cannot be undone."
                                                            data-form-action="<?= htmlspecialchars(buildNavUrl('manage_admins.php')) ?>"
                                                            data-bs-toggle="tooltip" title="Delete account" aria-label="Delete <?= htmlspecialchars($admin['username']) ?>">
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
                    <?php renderPaginationBar($page, $total_pages, $total_records, $pg['per_page'], ['search' => $search, 'inst' => $filterInst, 'status' => $filterStatus], 'admin accounts'); ?>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<!-- Modal Form for Create / Edit Admin -->
<div class="modal fade" id="adminModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="adminForm" action="<?= htmlspecialchars(buildNavUrl('manage_admins.php')) ?>" data-pages-validate="true" novalidate>
                <?= csrfHiddenInput() ?>
                <input type="hidden" name="edit_id" id="edit_id" value="<?= htmlspecialchars($formValues['edit_id']) ?>">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title text-white" id="adminModalTitle">Add Spoke Admin Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div id="adminEditHeader" class="alert alert-info py-2 px-3 mb-3" style="display:none;">
                        <i class="fa fa-edit me-1"></i> <strong>EDIT MODE:</strong> Updating Spoke Admin Account #<span id="adminEditIdDisplay"></span>
                    </div>

                    <div class="mb-3">
                        <label for="admin_username" class="form-label fw-semibold">Username / Email <span class="text-danger">*</span></label>
                        <input type="text" name="username" id="admin_username" class="form-control" value="<?= htmlspecialchars($formValues['username']) ?>" placeholder="e.g. admin@uoh.ac.in" required>
                    </div>

                    <div class="mb-3">
                        <label for="admin_password" class="form-label fw-semibold" id="passwordLabel">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" id="admin_password" class="form-control" placeholder="Enter password...">
                        <small class="text-muted" id="passwordHelp">For new accounts, password is required.</small>
                    </div>

                    <div class="mb-3">
                        <label for="admin_institute_prefix" class="form-label fw-semibold">Assigned Institute <span class="text-danger">*</span></label>
                        <select name="institute_prefix" id="admin_institute_prefix" class="form-select" required>
                            <?php foreach ($adminAllowedPrefixes as $p): ?>
                                <option value="<?= htmlspecialchars($p) ?>" <?= ($formValues['institute_prefix'] === $p) ? 'selected' : '' ?>><?= htmlspecialchars(getInstituteFullName($p)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-pages-primary" id="adminSubmitBtn" data-loading-text="Saving..."><i class="fa-solid fa-plus-circle me-1"></i> Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="vendor/global/global.min.js">    <?php if ($reopenModal): ?>
    document.addEventListener('DOMContentLoaded', function () {
        if (document.getElementById('edit_id').value) {
            document.getElementById('adminEditHeader').style.display = 'block';
            document.getElementById('adminEditIdDisplay').innerText = document.getElementById('edit_id').value;
            document.getElementById('admin_password').required = false;
            document.getElementById('passwordLabel').innerText = 'New Password (Optional)';
            document.getElementById('adminModalTitle').innerText = 'Edit Spoke Admin Account';
            document.getElementById('adminSubmitBtn').innerHTML = '<i class="fa-solid fa-sync-alt me-1"></i> Update Account';
        } else {
            document.getElementById('admin_password').required = true;
        }
        var modal = getAdminModalInstance();
        if (modal) modal.show();
    });
    <?php endif; ?>
</script>
<script src="vendor/bootstrap-select/js/bootstrap-select.min.js">    <?php if ($reopenModal): ?>
    document.addEventListener('DOMContentLoaded', function () {
        if (document.getElementById('edit_id').value) {
            document.getElementById('adminEditHeader').style.display = 'block';
            document.getElementById('adminEditIdDisplay').innerText = document.getElementById('edit_id').value;
            document.getElementById('admin_password').required = false;
            document.getElementById('passwordLabel').innerText = 'New Password (Optional)';
            document.getElementById('adminModalTitle').innerText = 'Edit Spoke Admin Account';
            document.getElementById('adminSubmitBtn').innerHTML = '<i class="fa-solid fa-sync-alt me-1"></i> Update Account';
        } else {
            document.getElementById('admin_password').required = true;
        }
        var modal = getAdminModalInstance();
        if (modal) modal.show();
    });
    <?php endif; ?>
</script>
<script src="js/custom.min.js">    <?php if ($reopenModal): ?>
    document.addEventListener('DOMContentLoaded', function () {
        if (document.getElementById('edit_id').value) {
            document.getElementById('adminEditHeader').style.display = 'block';
            document.getElementById('adminEditIdDisplay').innerText = document.getElementById('edit_id').value;
            document.getElementById('admin_password').required = false;
            document.getElementById('passwordLabel').innerText = 'New Password (Optional)';
            document.getElementById('adminModalTitle').innerText = 'Edit Spoke Admin Account';
            document.getElementById('adminSubmitBtn').innerHTML = '<i class="fa-solid fa-sync-alt me-1"></i> Update Account';
        } else {
            document.getElementById('admin_password').required = true;
        }
        var modal = getAdminModalInstance();
        if (modal) modal.show();
    });
    <?php endif; ?>
</script>
<script src="js/dlabnav-init.js">    <?php if ($reopenModal): ?>
    document.addEventListener('DOMContentLoaded', function () {
        if (document.getElementById('edit_id').value) {
            document.getElementById('adminEditHeader').style.display = 'block';
            document.getElementById('adminEditIdDisplay').innerText = document.getElementById('edit_id').value;
            document.getElementById('admin_password').required = false;
            document.getElementById('passwordLabel').innerText = 'New Password (Optional)';
            document.getElementById('adminModalTitle').innerText = 'Edit Spoke Admin Account';
            document.getElementById('adminSubmitBtn').innerHTML = '<i class="fa-solid fa-sync-alt me-1"></i> Update Account';
        } else {
            document.getElementById('admin_password').required = true;
        }
        var modal = getAdminModalInstance();
        if (modal) modal.show();
    });
    <?php endif; ?>
</script>

<script>
    var adminModalInstance = null;

    function getAdminModalInstance() {
        var modalEl = document.getElementById('adminModal');
        if (!modalEl) return null;
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            adminModalInstance = bootstrap.Modal.getInstance(modalEl);
            if (!adminModalInstance) {
                adminModalInstance = new bootstrap.Modal(modalEl);
            }
        }
        return adminModalInstance;
    }

    function openAddAdminModal() {
        document.getElementById('edit_id').value = '';
        document.getElementById('adminEditHeader').style.display = 'none';
        document.getElementById('admin_username').value = '';
        document.getElementById('admin_password').value = '';
        document.getElementById('admin_password').required = true;
        document.getElementById('passwordLabel').innerText = 'Password *';
        document.getElementById('passwordHelp').innerText = 'Password is required for new accounts.';
        document.getElementById('adminModalTitle').innerText = 'Add Spoke Admin Account';
        document.getElementById('adminSubmitBtn').innerHTML = '<i class="fa fa-plus-circle me-1"></i> Create Account';

        var modal = getAdminModalInstance();
        if (modal) modal.show();
        else if (typeof jQuery !== 'undefined') $('#adminModal').modal('show');
    }

    function openEditAdminModal(admin) {
        document.getElementById('edit_id').value = admin.id;
        document.getElementById('adminEditHeader').style.display = 'block';
        document.getElementById('adminEditIdDisplay').innerText = admin.id;

        document.getElementById('admin_username').value = admin.username || '';
        document.getElementById('admin_password').value = '';
        document.getElementById('admin_password').required = false;
        document.getElementById('passwordLabel').innerText = 'New Password (Optional)';
        document.getElementById('passwordHelp').innerText = 'Leave blank to keep existing password.';

        document.getElementById('admin_institute_prefix').value = admin.institute_prefix || 'cuk';
        document.getElementById('adminModalTitle').innerText = 'Edit Spoke Admin Account (ID: #' + admin.id + ')';
        document.getElementById('adminSubmitBtn').innerHTML = '<i class="fa fa-sync-alt me-1"></i> Update Account';

        var modal = getAdminModalInstance();
        if (modal) modal.show();
        else if (typeof jQuery !== 'undefined') $('#adminModal').modal('show');
    }

    function viewAdmin(admin) {
        openKpiRecordViewModal({
            moduleTitle: 'Spoke Admin Account Details',
            recordTitle: admin.username,
            institutePrefix: admin.institute_prefix || 'all',
            extraStatus: 'User #' + admin.id + ' (' + admin.role + ')',
            fields: [
                { label: 'Username / Email', value: admin.username, type: 'text', icon: 'fa-solid fa-user' },
                { label: 'Assigned Institute', value: (admin.institute_prefix || '').toUpperCase(), type: 'badge', icon: 'fa-solid fa-building-columns' },
                { label: 'Role Level', value: (admin.role === 'super_admin' || admin.role === 'superadmin') ? 'Hub Super Admin' : 'Spoke Institute Admin', type: 'text', icon: 'fa-solid fa-shield-alt' },
                { label: 'Account Created', value: admin.created_at || 'N/A', icon: 'fa-solid fa-clock' }
            ]
        });
    }
    <?php if ($reopenModal): ?>
    document.addEventListener('DOMContentLoaded', function () {
        if (document.getElementById('edit_id').value) {
            document.getElementById('adminEditHeader').style.display = 'block';
            document.getElementById('adminEditIdDisplay').innerText = document.getElementById('edit_id').value;
            document.getElementById('admin_password').required = false;
            document.getElementById('passwordLabel').innerText = 'New Password (Optional)';
            document.getElementById('adminModalTitle').innerText = 'Edit Spoke Admin Account';
            document.getElementById('adminSubmitBtn').innerHTML = '<i class="fa-solid fa-sync-alt me-1"></i> Update Account';
        } else {
            document.getElementById('admin_password').required = true;
        }
        var modal = getAdminModalInstance();
        if (modal) modal.show();
    });
    <?php endif; ?>
</script>
<?php include 'includes/view_modal.php'; ?>
<?php include 'footer.php'; ?>

