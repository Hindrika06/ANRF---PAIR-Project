<?php
require_once 'auth_check.php';
require_once 'config/db.php';
require_once 'role_access.php';
require_once 'includes/csrf.php';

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
$success = false;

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
            $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
            $stmt->execute([$delId]);
            $uRole = $stmt->fetchColumn();

            if ($uRole === false) {
                $message = 'Admin account not found.';
            } elseif ($isHubAdminRole($uRole)) {
                $message = 'Error: Hub Admin accounts are protected and cannot be deleted.';
            } else {
                $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
                $stmt->execute([$delId]);
                adminRedirect(['success_msg' => 'deleted']);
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
            $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
            $stmt->execute([$targetId]);
            $uRole = $stmt->fetchColumn();

            if ($uRole === false) {
                $message = 'Admin account not found.';
            } elseif ($isHubAdminRole($uRole)) {
                $message = 'Error: Hub Admin accounts are protected and cannot be suspended.';
            } else {
                $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
                $stmt->execute([$newState, $targetId]);
                adminRedirect(['success_msg' => $newState === 0 ? 'suspended' : 'activated']);
            }
        }
    } catch (PDOException $e) {
        $message = logAndFriendlyDbError($e, 'manage_admins_toggle', 'Could not update account status. Please try again.');
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
}

if (isset($_GET['success_msg'])) {
    $success = true;
}

// 2. HANDLE FORM SUBMISSIONS (ADD OR UPDATE)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !in_array($_POST['action'] ?? '', ['delete', 'toggle_active'], true)) {
    try {
        requireCsrfPost();
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $institute_prefix = trim($_POST['institute_prefix'] ?? '');
        $edit_id = !empty($_POST['edit_id']) ? (int)$_POST['edit_id'] : null;

        if ($username === '' || !in_array($institute_prefix, $adminAllowedPrefixes, true)) {
            $message = 'Please enter a valid username and select an institute.';
        } else {
            if ($edit_id) {
                if ($edit_id === $currentUserId) {
                    $message = 'Error: You cannot edit or demote your own Hub Admin account here.';
                } else {
                    $roleStmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
                    $roleStmt->execute([$edit_id]);
                    $targetRole = $roleStmt->fetchColumn();

                    if ($targetRole === false) {
                        $message = 'Admin account not found.';
                    } elseif ($isHubAdminRole($targetRole)) {
                        $message = 'Error: Hub Admin accounts are protected and cannot be modified here.';
                    } else {
                        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
                        $checkStmt->execute([$username, $edit_id]);
                        if ($checkStmt->fetch()) {
                            $message = 'This username is already taken by another user.';
                        } else {
                            if ($password !== '') {
                                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                                $stmt = $pdo->prepare('UPDATE users SET username = ?, password = ?, institute_prefix = ? WHERE id = ?');
                                $stmt->execute([$username, $hashedPassword, $institute_prefix, $edit_id]);
                            } else {
                                $stmt = $pdo->prepare('UPDATE users SET username = ?, institute_prefix = ? WHERE id = ?');
                                $stmt->execute([$username, $institute_prefix, $edit_id]);
                            }
                            adminRedirect(['success_msg' => 'updated']);
                        }
                    }
                }
            } else {
                // Create New Spoke Admin
                if ($password === '') {
                    $message = 'Password is required for new accounts.';
                } else {
                    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
                    $checkStmt->execute([$username]);
                    if ($checkStmt->fetch()) {
                        $message = 'This username is already registered.';
                    } else {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare('INSERT INTO users (username, password, institute_prefix, role, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())');
                        $stmt->execute([$username, $hashedPassword, $institute_prefix, 'admin']);
                        adminRedirect(['success_msg' => 'inserted']);
                    }
                }
            }
        }
    } catch (PDOException $e) {
        $message = logAndFriendlyDbError($e, 'manage_admins_save', 'Could not save the admin account. Please try again.');
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
}

$admins = [];
try {
    $stmt = $pdo->query('SELECT id, username, institute_prefix, role, is_active, created_at FROM users ORDER BY id ASC');
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = logAndFriendlyDbError($e, 'manage_admins_fetch', 'Could not load admin accounts.');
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

            <div class="page-titles">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active"><a href="javascript:void(0)">Manage Spoke Admins</a></li>
                </ol>
            </div>

            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <strong>Success!</strong> Spoke Admin account updated successfully.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($message !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <strong>Error:</strong> <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Spoke University Admin Accounts</h4>
                    <button class="btn btn-success btn-sm text-white px-3" onclick="openAddAdminModal()" style="background-color: var(--bs-btn-bg, #00c853) !important; border-color: var(--bs-btn-bg, #00c853) !important; color: #ffffff !important; border-radius: 4px; font-weight: 600;">
                        <i class="fa fa-plus me-1"></i> Add Spoke Admin
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-theme-sapphire table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th style="background-color: #bc2121 !important; color: #ffffff !important; font-weight: 600; border: none; padding: 12px 15px;">ID</th>
                                    <th style="background-color: #bc2121 !important; color: #ffffff !important; font-weight: 600; border: none; padding: 12px 15px;">Username / Email</th>
                                    <th style="background-color: #bc2121 !important; color: #ffffff !important; font-weight: 600; border: none; padding: 12px 15px;">Assigned Institute</th>
                                    <th style="background-color: #bc2121 !important; color: #ffffff !important; font-weight: 600; border: none; padding: 12px 15px;">Role</th>
                                    <th style="background-color: #bc2121 !important; color: #ffffff !important; font-weight: 600; border: none; padding: 12px 15px;">Status</th>
                                    <th style="background-color: #bc2121 !important; color: #ffffff !important; font-weight: 600; border: none; padding: 12px 15px;">Created At</th>
                                    <th style="background-color: #bc2121 !important; color: #ffffff !important; font-weight: 600; border: none; padding: 12px 15px; min-width: 280px; text-align: center;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($admins as $admin):
                                    $adminId = (int)$admin['id'];
                                    $isProtectedHub = $isHubAdminRole($admin['role']);
                                    $isSelf = ($adminId === $currentUserId);
                                    $isAccActive = !isset($admin['is_active']) || (int)$admin['is_active'] === 1;
                                ?>
                                    <tr style="color: #212529; font-weight: 500;">
                                        <td style="font-weight: 900; font-size: 1.05rem; color: #0f172a; vertical-align: middle; padding-left: 1rem;">
                                            <?= $adminId ?>
                                        </td>
                                        <td class="text-dark align-middle"><strong><?= htmlspecialchars($admin['username']) ?></strong></td>
                                        <td class="align-middle">
                                            <span class="badge" style="background-color: #064482 !important; color: #fff; padding: 6px 10px; font-weight: 600; border-radius: 4px; min-width: 85px; display: inline-block; text-align: center;">
                                                <?= htmlspecialchars(getInstituteLabel($admin['institute_prefix'])) ?>
                                            </span>
                                        </td>
                                        <td class="align-middle">
                                            <span class="badge" style="background-color: #bc2121 !important; color: #fff; padding: 6px 10px; font-weight: 600; border-radius: 4px;">
                                                <?= htmlspecialchars(getRoleDisplayName($admin['role'])) ?>
                                            </span>
                                        </td>
                                        <td class="align-middle">
                                            <span class="badge <?= $isAccActive ? 'bg-success' : 'bg-secondary' ?>">
                                                <?= $isAccActive ? 'Active' : 'Suspended' ?>
                                            </span>
                                        </td>
                                        <td class="text-dark align-middle"><small><?= htmlspecialchars($admin['created_at']) ?></small></td>
                                        <td class="text-center align-middle">
                                            <div class="d-flex flex-row gap-2 align-items-center justify-content-center flex-wrap">
                                                <button type="button" class="btn btn-primary btn-xs" style="background-color: #1565c0 !important; border-color: #1565c0 !important;" onclick='viewAdmin(<?= htmlspecialchars(json_encode($admin), ENT_QUOTES, "UTF-8") ?>)'>
                                                    <i class="fa fa-eye"></i> View
                                                </button>
                                                <?php if ($isProtectedHub || $isSelf): ?>
                                                    <span class="badge bg-light text-dark border px-2 py-1" title="Hub Admin accounts are protected">
                                                        <i class="fa fa-lock me-1"></i> Hub Admin - protected
                                                    </span>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-warning btn-xs" style="background-color: #ffca28 !important; border-color: #ffca28 !important; color: #1a1a1a !important;" onclick='openEditAdminModal(<?= htmlspecialchars(json_encode($admin), ENT_QUOTES, "UTF-8") ?>)'>
                                                        <i class="fa fa-pencil"></i> Edit
                                                    </button>
                                                    <form method="POST" action="<?= htmlspecialchars(buildNavUrl('manage_admins.php')) ?>" style="margin:0;" id="toggleAdminForm_<?= $adminId ?>">
                                                        <?= csrfHiddenInput() ?>
                                                        <input type="hidden" name="action" value="toggle_active">
                                                        <input type="hidden" name="id" value="<?= $adminId ?>">
                                                        <input type="hidden" name="new_state" value="<?= $isAccActive ? 0 : 1 ?>">
                                                        <button type="button" class="btn <?= $isAccActive ? 'btn-secondary' : 'btn-success' ?> btn-xs text-white" onclick="ANRFModal.confirm({ title: '<?= $isAccActive ? 'Suspend' : 'Activate' ?> Account?', message: '<?= $isAccActive ? 'Suspend' : 'Activate' ?> account <?= htmlspecialchars($admin['username'], ENT_QUOTES, 'UTF-8') ?>?', confirmText: '<?= $isAccActive ? 'Suspend' : 'Activate' ?>', onConfirm: function() { document.getElementById('toggleAdminForm_<?= $adminId ?>').submit(); } });">
                                                            <i class="fa <?= $isAccActive ? 'fa-ban' : 'fa-check' ?>"></i> <?= $isAccActive ? 'Suspend' : 'Activate' ?>
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="<?= htmlspecialchars(buildNavUrl('manage_admins.php')) ?>" style="margin:0;" id="deleteAdminForm_<?= $adminId ?>">
                                                        <?= csrfHiddenInput() ?>
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= $adminId ?>">
                                                        <button type="button" class="btn btn-danger btn-xs" style="background-color: #c62828 !important; border-color: #c62828 !important;" onclick="ANRFModal.confirm({ title: 'Delete Admin Account?', message: 'Are you sure you want to delete account <?= htmlspecialchars($admin['username'], ENT_QUOTES, 'UTF-8') ?>?', confirmText: 'Delete Account', onConfirm: function() { document.getElementById('deleteAdminForm_<?= $adminId ?>').submit(); } });">
                                                            <i class="fa fa-trash"></i> Delete
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal Form for Create / Edit Admin -->
<div class="modal fade" id="adminModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="adminForm" action="<?= buildNavUrl('manage_admins.php') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="edit_id" id="edit_id" value="">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title text-white" id="adminModalTitle">Add Spoke Admin Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div id="adminEditHeader" class="alert alert-info py-2 px-3 mb-3" style="display:none;">
                        <i class="fa fa-edit me-1"></i> <strong>EDIT MODE:</strong> Updating Spoke Admin Account #<span id="adminEditIdDisplay"></span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Username / Email *</label>
                        <input type="text" name="username" id="admin_username" class="form-control" placeholder="e.g. admin@uoh.ac.in" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-weight-bold" id="passwordLabel">Password *</label>
                        <input type="password" name="password" id="admin_password" class="form-control" placeholder="Enter password...">
                        <small class="text-muted" id="passwordHelp">For new accounts, password is required.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Assigned Institute *</label>
                        <select name="institute_prefix" id="admin_institute_prefix" class="form-control" required>
                            <?php foreach ($adminAllowedPrefixes as $p): ?>
                                <option value="<?= htmlspecialchars($p) ?>"><?= htmlspecialchars(getInstituteFullName($p)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="adminSubmitBtn"><i class="fa fa-plus-circle me-1"></i> Create Account</button>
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
</script>
<?php include 'includes/view_modal.php'; ?>
<?php include 'footer.php'; ?>

