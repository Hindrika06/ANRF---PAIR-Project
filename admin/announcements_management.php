<?php
require_once 'auth_check.php';
require_once 'role_access.php';
require_once 'includes/csrf.php';
require_once 'includes/flash.php';
require_once 'includes/list_toolbar.php';
require_once 'includes/empty_state.php';

// Auth Guard: Only Super Admin can manage announcements ticker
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
    'title' => '',
    'link' => '',
    'is_active' => 1,
];

// Clean Action URL (prevents GET action/id parameters from leaking into POST forms)
$cleanActionUrl = 'announcements_management.php' . (!empty($_GET['prefix']) ? '?prefix=' . urlencode($_GET['prefix']) : '');

// Safe Announcement Link Resolver Helper
if (!function_exists('getSafeAnnouncementUrl')) {
    function getSafeAnnouncementUrl($link) {
        $link = trim((string)$link);
        if ($link === '') {
            return '';
        }
        // Block dangerous schemes
        if (preg_match('/^\s*(javascript|vbscript|data):/i', $link)) {
            return '';
        }
        // External absolute HTTP or HTTPS URL
        if (preg_match('/^https?:\/\//i', $link)) {
            return filter_var($link, FILTER_VALIDATE_URL) ? $link : '';
        }
        // Disallow protocol-relative URLs
        if (substr($link, 0, 2) === '//') {
            return '';
        }
        // Internal relative / application path
        if (substr($link, 0, 3) === '../') {
            return $link;
        }
        if (substr($link, 0, 1) === '/') {
            return '..' . $link;
        }
        return '../' . $link;
    }
}

// Self-healing: create table if not exists
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `announcements` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(500) NOT NULL,
            `link` VARCHAR(500) DEFAULT '',
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ");
} catch (PDOException $e) {
    // ignore database create errors
}

// 1. HANDLE DELETE ACTION (POST ONLY with CSRF validation)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        requireCsrfPost();
        $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$deleteId || $deleteId <= 0) {
            $error = 'Invalid announcement selected for deletion.';
        } else {
            $stmtName = $pdo->prepare("SELECT title FROM `announcements` WHERE id = :id");
            $stmtName->execute([':id' => $deleteId]);
            $annTitle = $stmtName->fetchColumn() ?: ('Ticker #' . $deleteId);

            $stmt = $pdo->prepare("DELETE FROM `announcements` WHERE id = :id");
            $stmt->execute([':id' => $deleteId]);
            setFlash('success', "News ticker item \"" . mb_substr($annTitle, 0, 60) . "\" deleted.");
            adminRedirect();
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'announcements_delete', 'Failed to delete announcement. Please try again.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// 3. HANDLE FORM SUBMISSIONS (ADD OR EDIT)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') !== 'delete') {
    $formValues = [
        'edit_id' => trim($_POST['edit_id'] ?? ''),
        'title' => trim($_POST['title'] ?? ''),
        'link' => trim($_POST['link'] ?? ''),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
    ];
    try {
        requireCsrfPost();
        $title     = $formValues['title'];
        $link      = $formValues['link'];
        $is_active = $formValues['is_active'];
        $edit_id   = !empty($formValues['edit_id']) ? (int)$formValues['edit_id'] : null;

        if ($title === '') {
            $error = 'Announcement text/title is required.';
            $reopenModal = true;
        } elseif (!isSafeTargetUrl($link)) {
            $error = 'Invalid URL format. Enter a valid https/http URL or safe internal page path.';
            $reopenModal = true;
        } else {
            if ($edit_id) {
                $stmt = $pdo->prepare("UPDATE `announcements` SET title = :title, link = :link, is_active = :is_active WHERE id = :id");
                $stmt->execute([
                    ':title'     => $title,
                    ':link'      => $link,
                    ':is_active' => $is_active,
                    ':id'        => $edit_id
                ]);
                setFlash('success', "News ticker item updated.");
                adminRedirect();
            } else {
                $stmt = $pdo->prepare("INSERT INTO `announcements` (title, link, is_active) VALUES (:title, :link, :is_active)");
                $stmt->execute([
                    ':title'     => $title,
                    ':link'      => $link,
                    ':is_active' => $is_active
                ]);
                setFlash('success', "News ticker item added.");
                adminRedirect();
            }
        }
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'announcements_save', 'Could not save the announcement. Please try again.');
        $reopenModal = true;
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
        $reopenModal = true;
    }
}

// Filters & Server-side Pagination
$search = trim($_GET['search'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');
$isFiltered = ($search !== '' || $filterStatus !== '');
$pg = getPaginationState(10);

$where = [];
$binds = [];
if ($search !== '') {
    $where[] = "(title LIKE :search OR link LIKE :search)";
    $binds[':search'] = '%' . $search . '%';
}
if ($filterStatus === '1' || $filterStatus === '0') {
    $where[] = "is_active = :active";
    $binds[':active'] = (int)$filterStatus;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$announcements = [];
$total_records = 0;
$total_pages = 1;
$page = $pg['page'];
try {
    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM `announcements` $whereSql");
    $cntStmt->execute($binds);
    $total_records = (int)$cntStmt->fetchColumn();
    $total_pages = max(1, (int)ceil($total_records / $pg['per_page']));
    $page = min($pg['page'], $total_pages);
    $offset = ($page - 1) * $pg['per_page'];

    $stmt = $pdo->prepare("SELECT * FROM `announcements` $whereSql ORDER BY id DESC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $pg['per_page'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    foreach ($binds as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = $error !== '' ? $error : logAndFriendlyDbError($e, 'announcements_fetch', 'Could not load announcements.');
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
                'News Ticker',
                'Manage scrolling headlines and links shown in the homepage What\'s New ticker.'
            );
            renderFlashMessages($error);
            ?>

            <div class="card pages-card">
                <?php
                $addAnnBtn = '<button type="button" class="btn btn-sm btn-pages-primary" onclick="openAddModal()"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Headline</button>';
                renderListToolbar([
                    'action' => 'announcements_management.php',
                    'search' => $search,
                    'search_placeholder' => 'Search headline or link...',
                    'filters' => [
                        [
                            'name' => 'status',
                            'label' => 'Status',
                            'value' => $filterStatus,
                            'options' => ['' => 'All Statuses', '1' => 'Active', '0' => 'Inactive'],
                        ],
                    ],
                    'per_page' => $pg['per_page'],
                    'add_button_html' => $addAnnBtn,
                    'clear_url' => buildNavUrl('announcements_management.php'),
                ]);
                ?>

                <?php if (empty($announcements)): ?>
                    <?php renderEmptyState(
                        'fa-solid fa-bullhorn',
                        'No news ticker headlines yet',
                        'Add headlines to scroll across the homepage What\'s New banner.',
                        $addAnnBtn,
                        $isFiltered,
                        buildNavUrl('announcements_management.php')
                    ); ?>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table pages-table pages-table-mobile align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 55px;">S.No</th>
                                    <th>Message / Headline</th>
                                    <th>Link Target</th>
                                    <th style="width: 110px;">Status</th>
                                    <th style="width: 130px; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $sno = $offset + 1; foreach ($announcements as $a):
                                    $jsonAnn = json_encode($a, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                                ?>
                                <tr>
                                    <td data-label="S.No"><span class="pages-index-badge"><?= $sno++ ?></span></td>
                                    <td data-label="Headline"><strong class="text-dark"><?= htmlspecialchars($a['title']) ?></strong></td>
                                    <td data-label="Link">
                                        <?php 
                                        $safeLink = getSafeAnnouncementUrl($a['link']);
                                        if (!empty($safeLink)): 
                                        ?>
                                            <a href="<?= htmlspecialchars($safeLink) ?>" target="_blank" rel="noopener noreferrer" class="text-primary fw-medium">
                                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i><?= htmlspecialchars($a['link']) ?>
                                            </a>
                                        <?php elseif (!empty($a['link'])): ?>
                                            <span class="text-danger small"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= htmlspecialchars($a['link']) ?> (Unsafe/Invalid)</span>
                                        <?php else: ?>
                                            <span class="text-muted small">(No link)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge <?= $a['is_active'] ? 'badge-aa-active' : 'badge-aa-inactive' ?>">
                                            <?= $a['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td data-label="Actions" class="text-end">
                                        <div class="pages-row-actions">
                                            <button type="button" class="btn btn-action-icon btn-action-view" onclick='viewAnnouncement(<?= $jsonAnn ?>)' data-bs-toggle="tooltip" title="View headline" aria-label="View headline">
                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-action-icon btn-action-edit" onclick='openEditModal(<?= $jsonAnn ?>)' data-bs-toggle="tooltip" title="Edit headline" aria-label="Edit headline">
                                                <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-action-icon btn-action-delete js-pages-delete"
                                                    data-id="<?= (int)$a['id'] ?>"
                                                    data-item-name="<?= htmlspecialchars(mb_substr($a['title'], 0, 50)) ?>"
                                                    data-form-action="<?= htmlspecialchars($cleanActionUrl) ?>"
                                                    data-bs-toggle="tooltip" title="Delete headline" aria-label="Delete headline">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php renderPaginationBar($page, $total_pages, $total_records, $pg['per_page'], ['search' => $search, 'status' => $filterStatus], 'headlines'); ?>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<!-- Modal Form (Uses Explicit Action URL) -->
<div class="modal fade" id="announcementModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="<?= htmlspecialchars($cleanActionUrl) ?>" data-pages-validate="true" novalidate>
                <?= csrfHiddenInput() ?>
                <input type="hidden" name="edit_id" id="edit_id" value="<?= htmlspecialchars($formValues['edit_id']) ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add News Ticker Headline</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold text-dark">Announcement Text <span class="text-danger">*</span></label>
                        <textarea name="title" id="title" class="form-control" rows="3" placeholder="Enter headline text to show on homepage" required><?= htmlspecialchars($formValues['title']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="link" class="form-label fw-semibold text-dark">Link Path / URL</label>
                        <input type="text" name="link" id="link" class="form-control" value="<?= htmlspecialchars($formValues['link']) ?>" placeholder="e.g. event-detail.php?id=5 or https://...">
                        <div class="form-text text-muted">Optional. Leave empty if the announcement shouldn't be clickable.</div>
                    </div>
                    <div class="mb-3 form-check form-switch" style="padding-left: 2.5em;">
                        <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1" <?= $formValues['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold text-dark" for="is_active">Publish immediately (Show in scrolling ticker)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-pages-primary" id="modalSubmitBtn" data-loading-text="Saving...">Save Headline</button>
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
    var announcementModal;
    document.addEventListener("DOMContentLoaded", function() {
        var modalElem = document.getElementById('announcementModal');
        if (modalElem) {
            announcementModal = new bootstrap.Modal(modalElem);
            <?php if ($reopenModal): ?>
            announcementModal.show();
            <?php endif; ?>
        }
    });

    function openAddModal() {
        document.getElementById('edit_id').value = '';
        document.getElementById('title').value = '';
        document.getElementById('link').value = '';
        document.getElementById('is_active').checked = true;
        document.getElementById('modalTitle').innerText = 'Add Announcement';
        document.getElementById('modalSubmitBtn').innerText = 'Save Announcement';
        if (announcementModal) announcementModal.show();
    }

    function openEditModal(ann) {
        if (!ann) return;
        document.getElementById('edit_id').value = ann.id || '';
        document.getElementById('title').value = ann.title || '';
        document.getElementById('link').value = ann.link || '';
        document.getElementById('is_active').checked = (ann.is_active == 1 || ann.is_active === '1');
        document.getElementById('modalTitle').innerText = 'Edit Announcement';
        document.getElementById('modalSubmitBtn').innerText = 'Update Announcement';
        if (announcementModal) announcementModal.show();
    }

    function viewAnnouncement(ann) {
        if (!ann) return;
        openKpiRecordViewModal({
            moduleTitle: 'Ticker Announcement Details',
            recordTitle: ann.title || 'Announcement #' + ann.id,
            extraStatus: (ann.is_active == 1 || ann.is_active === '1') ? 'Active' : 'Inactive',
            fields: [
                { label: 'Announcement Title / Message', value: ann.title, type: 'longtext', icon: 'fa-solid fa-bullhorn' },
                { label: 'Target Link / URL', value: ann.link || 'None', type: ann.link ? 'link' : 'text', icon: 'fa-solid fa-link' },
                { label: 'Publication Status', value: (ann.is_active == 1 || ann.is_active === '1') ? 'Active (Displayed on Ticker)' : 'Inactive (Hidden)', type: 'badge', icon: 'fa-solid fa-toggle-on' },
                { label: 'Created At', value: ann.created_at || 'N/A', icon: 'fa-solid fa-clock' },
                { label: 'Last Updated', value: ann.updated_at || 'N/A', icon: 'fa-solid fa-pen-to-square' }
            ]
        });
    }

</script>

<?php include 'includes/view_modal.php'; ?>
<?php include 'footer.php'; ?>
