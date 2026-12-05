<?php
require_once 'auth_check.php';
require_once 'role_access.php';
require_once 'config/db.php';

$is_super = isSuperAdmin();
if (!$is_super) {
    header("Location: dashboard.php");
    exit();
}

$prefix = resolveAdminPrefix($_GET['prefix'] ?? null);

// ── AJAX Endpoint: On-Demand Request Details for Modal Comparison ──
if (isset($_GET['action']) && $_GET['action'] === 'get_request_details') {
    header('Content-Type: application/json; charset=utf-8');
    if (!$is_super) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Unauthorized access. Hub Admin permissions required.']);
        exit();
    }

    $reqId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($reqId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid request ID specified.']);
        exit();
    }

    try {
        $pdo->bypass_interceptor = true;
        $stmt = $pdo->prepare("
            SELECT id, module_name, table_name, institute_prefix, record_id, action_type,
                   old_data, new_data, requested_by, requested_at, status, approved_by,
                   approved_at, rejection_reason
            FROM `approval_requests`
            WHERE id = ?
        ");
        $stmt->execute([$reqId]);
        $requestRow = $stmt->fetch(PDO::FETCH_ASSOC);
        $pdo->bypass_interceptor = false;

        if (!$requestRow) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Approval request record not found.']);
            exit();
        }

        echo json_encode(['success' => true, 'request' => $requestRow]);
        exit();
    } catch (Exception $e) {
        $pdo->bypass_interceptor = false;
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'A server error occurred while retrieving request details.']);
        exit();
    }
}

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $action = $_POST['action'] ?? '';
    $request_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($action && $request_id > 0) {
        if (!$is_super) {
            $error_msg = 'Unauthorized. Only Super Admins can approve, reject, or delete requests.';
        } else {
            try {
                if ($action === 'delete_request') {
                    $pdo->bypass_interceptor = true;
                    $delStmt = $pdo->prepare("DELETE FROM `approval_requests` WHERE id = ?");
                    $delStmt->execute([$request_id]);
                    $pdo->bypass_interceptor = false;
                    $success_msg = 'Approval history deleted successfully.';
                } else {
                    // Fetch the approval request
                    $pdo->bypass_interceptor = true;
                    $stmt = $pdo->prepare("SELECT * FROM `approval_requests` WHERE id = ?");
                    $stmt->execute([$request_id]);
                    $request = $stmt->fetch();
                    $pdo->bypass_interceptor = false;

                    if (!$request) {
                        $error_msg = 'Request not found.';
                    } elseif ($request['status'] !== 'Pending') {
                        $error_msg = 'This request has already been processed.';
                    } else {
                        if ($action === 'approve') {
                            // 1. If deferred query exists, execute it
                            $deferredOk = true;
                            if (!empty($request['sql_query'])) {
                                try {
                                    $sql = $request['sql_query'];
                                    $params = $request['sql_params'] ? json_decode($request['sql_params'], true) : [];
                                    if (!is_array($params)) {
                                        $params = [];
                                    }
                                    $deferredStmt = $pdo->prepare($sql);
                                    $deferredStmt->execute($params);
                                } catch (Throwable $ex) {
                                    $deferredOk = false;
                                    error_log('[ANRF-PAIR][Approvals] Deferred SQL failed for request #' . $request_id . ': ' . $ex->getMessage());
                                    $error_msg = 'Failed to apply deferred changes for Request #' . $request_id . '. The request remains Pending.';
                                }
                            }

                            // 2. Mark KPI request and target table row as Approved ONLY if deferred SQL succeeded
                            if ($deferredOk) {
                                approveKpiRequest($pdo, $request_id, $_SESSION['username']);
                                $success_msg = 'Request #' . $request_id . ' approved and changes published successfully.';
                            }
                        } elseif ($action === 'reject') {
                            $reason = trim($_POST['rejection_reason'] ?? '');

                            if ($request['module_name'] === 'Progress Reports' && $reason === '') {
                                throw new RuntimeException('Enter a rejection comment for the spoke admin.');
                            } elseif ($reason === '') {
                                $error_msg = 'A rejection reason is mandatory when rejecting an approval request.';
                            } else {
                                // Mark KPI request and target table row as Rejected
                                rejectKpiRequest($pdo, $request_id, $_SESSION['username'], $reason);
                                $success_msg = 'Request #' . $request_id . ' has been rejected.';
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                $error_msg = 'Error processing request: ' . $e->getMessage();
            }
        }
    }
}

// ── Server-Side Independent Pagination Settings ──
$perPage = 50;
$approvalSearch = trim((string)($_GET['q'] ?? ''));
$searchSql = '';
$searchBindings = [];
if ($approvalSearch !== '') {
    $parts = [];
    foreach (['id','record_id','module_name','institute_prefix','requested_by','status','new_data'] as $i => $column) {
        $parts[] = "CAST(`$column` AS CHAR) LIKE :search$i";
        $searchBindings[':search'.$i] = '%'.$approvalSearch.'%';
    }
    $searchSql = ' AND (' . implode(' OR ', $parts) . ')';
}


$pendingPage       = isset($_GET['p_page']) ? max(1, (int)$_GET['p_page']) : 1;
$totalPending      = 0;
$totalPendingPages = 1;
$pendingRequests   = [];

$historyPage       = isset($_GET['h_page']) ? max(1, (int)$_GET['h_page']) : 1;
$totalHistory      = 0;
$totalHistoryPages = 1;
$historyRequests   = [];

try {
    $pdo->bypass_interceptor = true;
    if ($is_super) {
        // 1. Count & Paginate Pending Requests
        $stmtPendingCount = $pdo->prepare("SELECT COUNT(*) FROM `approval_requests` WHERE status = 'Pending'" . $searchSql);
        $stmtPendingCount->execute($searchBindings);
        $totalPending      = (int)($stmtPendingCount->fetchColumn() ?: 0);
        $totalPendingPages = max(1, (int)ceil($totalPending / $perPage));
        if ($pendingPage > $totalPendingPages) {
            $pendingPage = $totalPendingPages;
        }
        $pendingOffset = ($pendingPage - 1) * $perPage;

        $stmtPending = $pdo->prepare("
            SELECT id, requested_by, institute_prefix, module_name, action_type, requested_at, status
            FROM `approval_requests`
            WHERE status = 'Pending' {$searchSql}
            ORDER BY requested_at DESC, id DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($searchBindings as $key => $value) $stmtPending->bindValue($key, $value, PDO::PARAM_STR);
        $stmtPending->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmtPending->bindValue(':offset', $pendingOffset, PDO::PARAM_INT);
        $stmtPending->execute();
        $pendingRequests = $stmtPending->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 2. Count & Paginate History Requests
        $stmtHistoryCount = $pdo->prepare("SELECT COUNT(*) FROM `approval_requests` WHERE status != 'Pending'" . $searchSql);
        $stmtHistoryCount->execute($searchBindings);
        $totalHistory      = (int)($stmtHistoryCount->fetchColumn() ?: 0);
        $totalHistoryPages = max(1, (int)ceil($totalHistory / $perPage));
        if ($historyPage > $totalHistoryPages) {
            $historyPage = $totalHistoryPages;
        }
        $historyOffset = ($historyPage - 1) * $perPage;

        $stmtHistory = $pdo->prepare("
            SELECT id, requested_by, institute_prefix, module_name, action_type, status, approved_by, approved_at
            FROM `approval_requests`
            WHERE status != 'Pending' {$searchSql}
            ORDER BY approved_at DESC, id DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($searchBindings as $key => $value) $stmtHistory->bindValue($key, $value, PDO::PARAM_STR);
        $stmtHistory->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmtHistory->bindValue(':offset', $historyOffset, PDO::PARAM_INT);
        $stmtHistory->execute();
        $historyRequests = $stmtHistory->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
    $pdo->bypass_interceptor = false;
} catch (Exception $e) {
    $pdo->bypass_interceptor = false;
    $error_msg = 'Database error fetching requests: ' . $e->getMessage();
}

/**
 * Builds navigation URLs while preserving institute prefix, tab_token, and pagination coordinates.
 */
function buildApprovalsUrl($params = []) {
    $current = $_GET;
    foreach ($params as $k => $v) {
        $current[$k] = $v;
    }
    return 'approvals.php?' . http_build_query($current);
}

/**
 * Renders a standard Sapphire Blue pagination bar.
 */
function renderPaginationBar($currentPage, $totalPages, $totalItems, $perPage, $pageParam, $itemName = 'requests') {
    if ($totalItems <= 0) return '';
    $from = (($currentPage - 1) * $perPage) + 1;
    $to   = min($currentPage * $perPage, $totalItems);

    ob_start();
    ?>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-3 px-2 pt-2 border-top">
        <div class="text-muted small">
            Showing <strong><?= $from ?></strong> to <strong><?= $to ?></strong> of <strong><?= number_format($totalItems) ?></strong> <?= htmlspecialchars($itemName) ?>
        </div>
        <?php if ($totalPages > 1): ?>
        <nav aria-label="Page navigation">
            <ul class="pagination pagination-sm mb-0">
                <!-- Previous Page Button -->
                <li class="page-item <?= ($currentPage <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= ($currentPage <= 1) ? 'javascript:void(0)' : htmlspecialchars(buildApprovalsUrl([$pageParam => $currentPage - 1])) ?>" aria-label="Previous">
                        <i class="fas fa-chevron-left me-1"></i> Prev
                    </a>
                </li>

                <?php
                $startPage = max(1, $currentPage - 2);
                $endPage   = min($totalPages, $currentPage + 2);

                if ($startPage > 1) {
                    echo '<li class="page-item"><a class="page-link" href="' . htmlspecialchars(buildApprovalsUrl([$pageParam => 1])) . '">1</a></li>';
                    if ($startPage > 2) {
                        echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                    }
                }

                for ($p = $startPage; $p <= $endPage; $p++) {
                    $active = ($p === $currentPage) ? 'active' : '';
                    echo '<li class="page-item ' . $active . '">';
                    if ($p === $currentPage) {
                        echo '<span class="page-link">' . $p . '</span>';
                    } else {
                        echo '<a class="page-link" href="' . htmlspecialchars(buildApprovalsUrl([$pageParam => $p])) . '">' . $p . '</a>';
                    }
                    echo '</li>';
                }

                if ($endPage < $totalPages) {
                    if ($endPage < $totalPages - 1) {
                        echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                    }
                    echo '<li class="page-item"><a class="page-link" href="' . htmlspecialchars(buildApprovalsUrl([$pageParam => $totalPages])) . '">' . $totalPages . '</a></li>';
                }
                ?>

                <!-- Next Page Button -->
                <li class="page-item <?= ($currentPage >= $totalPages) ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= ($currentPage >= $totalPages) ? 'javascript:void(0)' : htmlspecialchars(buildApprovalsUrl([$pageParam => $currentPage + 1])) ?>" aria-label="Next">
                        Next <i class="fas fa-chevron-right ms-1"></i>
                    </a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
?>
<?php include 'nav_header.php'; ?>
<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php include 'loader.php'; ?>

<style>
/* ── HUB ADMIN APPROVAL BUTTON COLORS & SIZING ── */
.btn-appr-details,
.btn-appr-approve,
.btn-appr-reject {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 36px !important;
    padding: 0 14px !important;
    font-size: 0.8rem !important;
    font-weight: 600 !important;
    white-space: nowrap !important;
    border-radius: 6px !important;
    transition: all 0.2s ease !important;
}
.btn-appr-details i,
.btn-appr-approve i,
.btn-appr-reject i {
    margin-right: 6px !important;
    font-size: 0.78rem !important;
}
.btn-appr-details {
    background: #024283 !important;
    color: #ffffff !important;
    border: 1.5px solid #024283 !important;
    box-shadow: 0 2px 6px rgba(2, 66, 131, 0.2) !important;
}
.btn-appr-details:hover {
    background: #0856a4 !important;
    border-color: #0856a4 !important;
    color: #ffffff !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 10px rgba(2, 66, 131, 0.3) !important;
}
.btn-appr-approve {
    background: #09BD3C !important;
    color: #ffffff !important;
    border: 1.5px solid #09BD3C !important;
    box-shadow: 0 2px 6px rgba(9, 189, 60, 0.2) !important;
}
.btn-appr-approve:hover {
    background: #07a033 !important;
    border-color: #07a033 !important;
    color: #ffffff !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 10px rgba(9, 189, 60, 0.35) !important;
}
.btn-appr-reject {
    background: #bc2121 !important;
    color: #ffffff !important;
    border: 1.5px solid #bc2121 !important;
    box-shadow: 0 2px 6px rgba(188, 33, 33, 0.2) !important;
}
.btn-appr-reject:hover {
    background: #a01b1b !important;
    border-color: #a01b1b !important;
    color: #ffffff !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 10px rgba(188, 33, 33, 0.35) !important;
}

/* ── BADGES ── */
.badge-inst-hub {
    display: inline-block !important;
    background-color: #024283 !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    font-size: 0.75rem !important;
    border-radius: 6px !important;
    padding: 4px 10px !important;
    letter-spacing: 0.03em !important;
}
.badge-act-create {
    display: inline-block !important;
    background-color: #dcfce7 !important;
    color: #15803d !important;
    border: 1px solid #bbf7d0 !important;
    font-weight: 700 !important;
    font-size: 0.75rem !important;
    border-radius: 6px !important;
    padding: 4px 10px !important;
}
.badge-act-update {
    display: inline-block !important;
    background-color: #fef3c7 !important;
    color: #b45309 !important;
    border: 1px solid #fde68a !important;
    font-weight: 700 !important;
    font-size: 0.75rem !important;
    border-radius: 6px !important;
    padding: 4px 10px !important;
}
.badge-act-delete {
    display: inline-block !important;
    background-color: #fee2e2 !important;
    color: #b91c1c !important;
    border: 1px solid #fecaca !important;
    font-weight: 700 !important;
    font-size: 0.75rem !important;
    border-radius: 6px !important;
    padding: 4px 10px !important;
}

/* ── HIGH VISIBILITY TABLE TEXT & HEADER BACKGROUND ── */
.table-header-custom th {
    background-color: #e2e8f0 !important;
    color: #0f172a !important;
    font-weight: 700 !important;
    font-size: 0.78rem !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    border-bottom: 2px solid #cbd5e1 !important;
    padding: 12px 16px !important;
    vertical-align: middle !important;
}
.btn-view-log {
    background: #064380 !important;
    color: #ffffff !important;
    border: 1.5px solid #064380 !important;
    font-weight: 600 !important;
    box-shadow: 0 2px 6px rgba(6, 67, 128, 0.2) !important;
    transition: all 0.2s ease !important;
}
.btn-view-log:hover {
    background: #043260 !important;
    border-color: #043260 !important;
    color: #ffffff !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 10px rgba(6, 67, 128, 0.35) !important;
}

.btn-delete-log {
    background: #bc2121 !important;
    color: #ffffff !important;
    border: 1.5px solid #bc2121 !important;
    font-weight: 600 !important;
    box-shadow: 0 2px 6px rgba(188, 33, 33, 0.2) !important;
    transition: all 0.2s ease !important;
}
.btn-delete-log:hover {
    background: #a01b1b !important;
    border-color: #a01b1b !important;
    color: #ffffff !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 10px rgba(188, 33, 33, 0.35) !important;
}

.btn-close-custom {
    background: #064380 !important;
    color: #ffffff !important;
    border: 1.5px solid #064380 !important;
    font-weight: 600 !important;
    padding: 6px 20px !important;
    border-radius: 6px !important;
    box-shadow: 0 2px 6px rgba(6, 67, 128, 0.2) !important;
    transition: all 0.2s ease !important;
}
.btn-close-custom:hover {
    background: #043260 !important;
    border-color: #043260 !important;
    color: #ffffff !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 10px rgba(6, 67, 128, 0.35) !important;
}

.approvals-page-count {
    color: #fff;
    font-size: 0.8125rem;
    font-weight: 500;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

/* ── SAPPHIRE BLUE PAGINATION ── */
.pagination .page-item.active .page-link {
    background-color: #024283 !important;
    border-color: #024283 !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    box-shadow: 0 2px 6px rgba(2, 66, 131, 0.25) !important;
}
.pagination .page-link {
    color: #024283;
    font-size: 0.82rem;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 6px;
    margin: 0 2px;
    transition: all 0.2s ease;
}
.pagination .page-link:hover {
    background-color: #f1f5f9;
    color: #0856a4;
    border-color: #cbd5e1;
}
.pagination .page-item.disabled .page-link {
    color: #94a3b8 !important;
    background-color: #f8fafc !important;
    border-color: #e2e8f0 !important;
}
</style>

<div id="main-wrapper">
    <div class="content-body default-height">
        <div class="container-fluid">
            
            <?php include 'institute_banner.php'; ?>

            <div class="page-titles">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active"><a href="javascript:void(0)">Approvals</a></li>
                </ol>
            </div>

            <form method="get" action="approvals.php" class="card card-body mb-3" role="search">
                <?php foreach (['tab_token','prefix'] as $key): if (isset($_GET[$key])): ?>
                <input type="hidden" name="<?= $key ?>" value="<?= htmlspecialchars($_GET[$key], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; endforeach; ?>
                <label for="approval-search" class="form-label">Search approvals and history</label>
                <div class="d-flex flex-wrap gap-2">
                    <input id="approval-search" class="form-control" style="flex:1;min-width:220px" type="search" name="q" value="<?= htmlspecialchars($approvalSearch, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search institute (MGU), KPI, title, email or request ID">
                    <button class="btn btn-primary" type="submit">Search</button>
                    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(buildApprovalsUrl(['q'=>'','p_page'=>1,'h_page'=>1])) ?>">Clear</a>
                </div>
            </form>
            <!-- Messages -->
            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Success!</strong> <?= htmlspecialchars($success_msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        if (window.ANRFToast) {
                            ANRFToast.show({
                                title: 'Approval Updated',
                                message: <?= json_encode($success_msg) ?>,
                                type: 'success',
                                duration: 6000
                            });
                        }
                    });
                </script>
            <?php endif; ?>

            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error:</strong> <?= htmlspecialchars($error_msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        if (window.ANRFToast) {
                            ANRFToast.show({
                                title: 'Approval Error',
                                message: <?= json_encode($error_msg) ?>,
                                type: 'danger',
                                duration: 6000
                            });
                        }
                    });
                </script>
            <?php endif; ?>

            <!-- ============================================================
                 SUPER ADMIN / HUB ADMIN WORKSPACE
                 ============================================================ -->
            
            <!-- Pending Approvals Card -->
            <div class="card mb-4">
                <div class="card-header text-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: linear-gradient(135deg, #024283, #0856a4) !important;">
                    <h4 class="card-title mb-0 text-white font-weight-bold" style="color: #ffffff !important; font-size: 1.05rem;">
                        <i class="fas fa-clock me-2"></i> Pending Approvals (<?= number_format($totalPending) ?>)
                    </h4>
                    <?php if ($totalPendingPages > 1): ?>
                    <span class="approvals-page-count">
                        Page <?= $pendingPage ?> of <?= $totalPendingPages ?>
                    </span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0">
                            <thead class="table-header-custom">
                                <tr>
                                    <th>ID</th>
                                    <th>Requester</th>
                                    <th>Institute</th>
                                    <th>Module</th>
                                    <th>Action</th>
                                    <th>Date Submitted</th>
                                    <th style="width: 280px; text-align: center;">Review Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pendingRequests)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">All clear! No pending approval requests.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pendingRequests as $r): ?>
                                        <tr>
                                            <td><strong class="text-dark-visible">#<?= $r['id'] ?></strong></td>
                                            <td><span class="text-dark-visible"><?= htmlspecialchars($r['requested_by']) ?></span></td>
                                            <td><span class="badge-inst-hub"><?= htmlspecialchars(strtoupper((string)($r['institute_prefix'] ?? ''))) ?></span></td>
                                            <td><span class="text-dark-visible"><?= htmlspecialchars($r['module_name']) ?></span></td>
                                            <td>
                                                <?php if ($r['action_type'] === 'CREATE'): ?>
                                                    <span class="badge-act-create">CREATE</span>
                                                <?php elseif ($r['action_type'] === 'UPDATE'): ?>
                                                    <span class="badge-act-update">UPDATE</span>
                                                <?php else: ?>
                                                    <span class="badge-act-delete"><?= htmlspecialchars($r['action_type']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="text-muted-visible"><?= htmlspecialchars($r['requested_at']) ?></span></td>
                                            <td>
                                                <div class="d-flex gap-2 justify-content-center">
                                                    <button type="button" class="btn btn-appr-details" onclick="showDetails(<?= (int)$r['id'] ?>)">
                                                        <i class="fas fa-eye me-1.5" style="font-size: 0.75rem;"></i> View Details
                                                    </button>
                                                    <button type="button" class="btn btn-appr-approve" onclick="openApproveModal(<?= (int)$r['id'] ?>)">
                                                        <i class="fas fa-check me-1.5" style="font-size: 0.75rem;"></i> Approve
                                                    </button>
                                                    <button type="button" class="btn btn-appr-reject" onclick="openRejectModal(<?= (int)$r['id'] ?>)">
                                                        <i class="fas fa-times me-1.5" style="font-size: 0.75rem;"></i> Reject
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Server-Side Pagination for Pending Requests -->
                    <?= renderPaginationBar($pendingPage, $totalPendingPages, $totalPending, $perPage, 'p_page', 'pending requests') ?>
                </div>
            </div>

            <!-- History Audit Trail Card -->
            <div class="card">
                <div class="card-header text-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: linear-gradient(90deg, #0B4A8B, #1565C0) !important;">
                    <h4 class="card-title mb-0" style="color: #ffffff !important; font-weight: 700;">
                        <i class="fas fa-history me-2"></i> Approved Logs (<?= number_format($totalHistory) ?>)
                    </h4>
                    <?php if ($totalHistoryPages > 1): ?>
                    <span class="approvals-page-count">
                        Page <?= $historyPage ?> of <?= $totalHistoryPages ?>
                    </span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0">
                            <thead class="table-header-custom">
                                <tr>
                                    <th>ID</th>
                                    <th>Requester</th>
                                    <th>Institute</th>
                                    <th>Module</th>
                                    <th>Action</th>
                                    <th>Status</th>
                                    <th>Reviewed By</th>
                                    <th>Date Reviewed</th>
                                    <th style="text-align: center;">Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($historyRequests)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">No historical approval actions recorded.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($historyRequests as $r): ?>
                                        <tr>
                                            <td><strong>#<?= $r['id'] ?></strong></td>
                                            <td><?= htmlspecialchars($r['requested_by']) ?></td>
                                            <td><span class="badge-inst-hub"><?= htmlspecialchars(strtoupper((string)($r['institute_prefix'] ?? ''))) ?></span></td>
                                            <td><?= htmlspecialchars($r['module_name']) ?></td>
                                            <td>
                                                <span class="badge <?= $r['action_type'] === 'CREATE' ? 'bg-success text-white' : ($r['action_type'] === 'UPDATE' ? 'bg-warning text-dark' : 'bg-danger text-white') ?>">
                                                    <?= htmlspecialchars($r['action_type']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge <?= $r['status'] === 'Approved' ? 'bg-success text-white' : 'bg-danger text-white' ?>">
                                                    <?= htmlspecialchars($r['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($r['approved_by'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($r['approved_at'] ?? '-') ?></td>
                                            <td>
                                                <div class="d-flex gap-1 justify-content-center">
                                                    <button type="button" class="btn btn-xxs btn-view-log text-white" onclick="showDetails(<?= (int)$r['id'] ?>)">View Log</button>
                                                    <button type="button" class="btn btn-xxs btn-delete-log text-white" onclick="openDeleteModal(<?= (int)$r['id'] ?>)"><i class="fa fa-trash me-1"></i> Delete</button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Server-Side Pagination for History Requests -->
                    <?= renderPaginationBar($historyPage, $totalHistoryPages, $totalHistory, $perPage, 'h_page', 'history records') ?>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ============================================================
     MODALS
     ============================================================ -->

<!-- Request Details Comparison Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-weight: 700;">Request Details Comparison</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="background: none; border: 0; font-size: 20px;">&times;</button>
            </div>
            <div class="modal-body" id="detailsModalBody">
                <!-- Loaded dynamically by on-demand AJAX -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-close-custom text-white" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Hidden Form for ANRFModal Submissions -->
<form id="approvalActionForm" method="POST" action="<?= htmlspecialchars(buildApprovalsUrl([])) ?>" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
    <input type="hidden" name="action" id="approval_action">
    <input type="hidden" name="id" id="approval_id">
    <input type="hidden" name="rejection_reason" id="approval_rejection_reason">
</form>

<script src="vendor/global/global.min.js"></script>
<script src="vendor/bootstrap-select/js/bootstrap-select.min.js"></script>
<script src="js/custom.min.js"></script>
<script src="js/dlabnav-init.js"></script>

<script>
/**
 * Fetches full request details on-demand via authenticated AJAX and displays modal.
 */
function showDetails(requestId) {
    var modalEl = document.getElementById('detailsModal');
    var bodyEl = document.getElementById('detailsModalBody');

    bodyEl.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status" style="width: 2.5rem; height: 2.5rem;">
                <span class="visually-hidden">Loading...</span>
            </div>
            <div class="mt-3 text-muted font-weight-bold">Loading request details...</div>
        </div>
    `;

    var bsModal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
    bsModal.show();

    var tabToken = <?= json_encode($_SESSION['tab_token'] ?? $_REQUEST['tab_token'] ?? '') ?>;
    var url = 'approvals.php?action=get_request_details&id=' + encodeURIComponent(requestId) + (tabToken ? '&tab_token=' + encodeURIComponent(tabToken) : '');

    fetch(url, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(function(res) {
        if (!res.ok) {
            throw new Error('HTTP ' + res.status);
        }
        return res.json();
    })
    .then(function(resp) {
        if (!resp || !resp.success || !resp.request) {
            var errMsg = (resp && resp.error) ? resp.error : 'Failed to retrieve request details.';
            bodyEl.innerHTML = '<div class="alert alert-danger m-3"><i class="fas fa-exclamation-triangle me-2"></i>' + escapeHtml(errMsg) + '</div>';
            return;
        }
        renderDetailsModal(resp.request);
    })
    .catch(function(err) {
        bodyEl.innerHTML = '<div class="alert alert-danger m-3"><i class="fas fa-exclamation-triangle me-2"></i>Error loading request details. Please check your network and try again.</div>';
    });
}

function renderDetailsModal(req) {
    var html = `
        <table class="table table-bordered mb-4">
            <tr><th style="width: 30%;">Request ID</th><td>#${req.id}</td></tr>
            <tr><th>Requested By</th><td>${escapeHtml(req.requested_by)}</td></tr>
            <tr><th>Institute</th><td><span class="badge-inst-hub">${escapeHtml((req.institute_prefix || '').toUpperCase())}</span></td></tr>
            <tr><th>Module</th><td>${escapeHtml(req.module_name)}</td></tr>
            <tr><th>Action</th><td><span class="badge ${getActionBadgeClass(req.action_type)}">${escapeHtml(req.action_type)}</span></td></tr>
            <tr><th>Date & Time</th><td>${escapeHtml(req.requested_at)}</td></tr>
            <tr><th>Status</th><td><span class="badge ${req.status === 'Approved' ? 'bg-success text-white' : (req.status === 'Rejected' ? 'bg-danger text-white' : 'bg-warning text-dark')}">${escapeHtml(req.status)}</span></td></tr>
            ${req.rejection_reason ? `<tr><th>Rejection Reason</th><td class="text-danger font-weight-bold">${escapeHtml(req.rejection_reason)}</td></tr>` : ''}
        </table>
    `;
    
    var oldData = null;
    var newData = null;

    try {
        oldData = req.old_data ? JSON.parse(req.old_data) : null;
    } catch (e) {
        oldData = req.old_data;
    }

    try {
        newData = req.new_data ? JSON.parse(req.new_data) : null;
    } catch (e) {
        newData = req.new_data;
    }

    // Joint Publication banner (shown to Hub Admin for context)
    if (newData && typeof newData === 'object' && newData.publication_type === 'Joint') {
        var piList = Array.isArray(newData.participating_institutes)
                     ? newData.participating_institutes.map(function(p) { return p.toUpperCase(); }).join(', ')
                     : (newData.participating_institutes || '—');
        var owner  = (newData.owner_institute || req.institute_prefix || '').toUpperCase();
        html += `
            <div class="alert alert-primary d-flex align-items-start gap-2 mb-3" style="border-left:4px solid #7c3aed;background:#f5f3ff;">
                <i class="fa-solid fa-link mt-1" style="color:#7c3aed;"></i>
                <div>
                    <strong style="color:#7c3aed;">Joint Publication</strong>
                    <div style="font-size:13px;margin-top:4px;">
                        <span class="me-3"><strong>Owner Institute:</strong> ${escapeHtml(owner)}</span>
                        <span><strong>Participating Institutes:</strong> ${escapeHtml(piList)}</span>
                    </div>
                </div>
            </div>
        `;
    }

    html += `<h5 class="mt-4 mb-2" style="font-weight: 700;">Data Comparison</h5>`;
    html += `<div class="table-responsive"><table class="table table-bordered table-striped table-hover">`;
    html += `<thead><tr class="table-light"><th>Field</th><th>Original Value</th><th>Proposed Value</th></tr></thead><tbody>`;

    function fmtVal(v) {
        if (v === null || v === undefined) return 'NULL';
        if (Array.isArray(v)) return v.join(', ');
        if (typeof v === 'object') return JSON.stringify(v);
        return String(v);
    }

    var skipKeys = new Set(['created_at', 'updated_at', 'participating_institutes', 'owner_institute']);

    if (req.action_type === 'CREATE') {
        if (newData && typeof newData === 'object') {
            for (var key in newData) {
                if (!newData.hasOwnProperty(key) || skipKeys.has(key)) continue;
                html += `<tr>
                    <td class="font-weight-bold" style="width: 30%;">${escapeHtml(key)}</td>
                    <td class="text-muted">-</td>
                    <td class="text-success font-weight-bold">${escapeHtml(fmtVal(newData[key]))}</td>
                </tr>`;
            }
        }
    } else if (req.action_type === 'DELETE') {
        if (oldData && typeof oldData === 'object') {
            for (var key in oldData) {
                if (!oldData.hasOwnProperty(key) || skipKeys.has(key)) continue;
                html += `<tr>
                    <td class="font-weight-bold" style="width: 30%;">${escapeHtml(key)}</td>
                    <td class="text-danger" style="text-decoration: line-through;">${escapeHtml(fmtVal(oldData[key]))}</td>
                    <td class="text-muted">-</td>
                </tr>`;
            }
        }
    } else if (req.action_type === 'UPDATE') {
        var oldObj = (oldData && typeof oldData === 'object') ? oldData : {};
        var newObj = (newData && typeof newData === 'object') ? newData : {};
        var allKeys = new Set(Object.keys(oldObj).concat(Object.keys(newObj)));

        allKeys.forEach(function(key) {
            if (skipKeys.has(key)) return;
            var oldVal = (oldObj[key] !== undefined) ? oldObj[key] : null;
            var newVal = (newObj[key] !== undefined) ? newObj[key] : null;

            var isDifferent = fmtVal(oldVal) !== fmtVal(newVal);
            var rowStyle = isDifferent ? 'style="background-color: #fffbeb;"' : '';

            html += `<tr ${rowStyle}>
                <td class="font-weight-bold" style="width: 30%;">${escapeHtml(key)}</td>
                <td class="${isDifferent ? 'text-danger font-weight-bold' : 'text-muted'}">${escapeHtml(fmtVal(oldVal))}</td>
                <td class="${isDifferent ? 'text-success font-weight-bold' : ''}">${escapeHtml(fmtVal(newVal))}</td>
            </tr>`;
        });
    }

    html += `</tbody></table></div>`;
    document.getElementById('detailsModalBody').innerHTML = html;
}

function openApproveModal(id) {
    ANRFModal.showApprove({
        onConfirm: function () {
            document.getElementById('approval_action').value = 'approve';
            document.getElementById('approval_id').value = id;
            document.getElementById('approval_rejection_reason').value = '';
            document.getElementById('approvalActionForm').submit();
        }
    });
}

function openDeleteModal(id) {
    ANRFModal.confirm({
        type: 'reject',
        title: 'Delete Approval Record?',
        message: 'This will remove only the approval history entry.\nPublished KPI data will remain unchanged.',
        confirmText: 'Delete',
        cancelText: 'Cancel',
        showTextarea: false,
        onConfirm: function () {
            document.getElementById('approval_action').value = 'delete_request';
            document.getElementById('approval_id').value = id;
            document.getElementById('approval_rejection_reason').value = '';
            document.getElementById('approvalActionForm').submit();
        }
    });
}

function openRejectModal(id) {
    ANRFModal.showReject({
        onConfirm: function (reason) {
            document.getElementById('approval_action').value = 'reject';
            document.getElementById('approval_id').value = id;
            document.getElementById('approval_rejection_reason').value = reason;
            document.getElementById('approvalActionForm').submit();
        }
    });
}

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function getActionBadgeClass(action) {
    if (action === 'CREATE') return 'bg-success text-white';
    if (action === 'UPDATE') return 'bg-warning text-dark';
    if (action === 'DELETE') return 'bg-danger text-white';
    return 'bg-secondary text-white';
}
</script>

<?php include 'footer.php'; ?>
