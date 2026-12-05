<?php
require_once 'auth_check.php';
require_once 'role_access.php';
require_once 'includes/csrf.php';
require_once 'includes/flash.php';
require_once 'includes/list_toolbar.php';
require_once 'includes/empty_state.php';
require_once 'includes/audit_log.php';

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

// Announcements table schema ensured via /migrations (zero runtime DDL)
$hasSortOrder = false;
try {
    $hasSortOrder = (bool)$pdo->query("SHOW COLUMNS FROM `announcements` LIKE 'sort_order'")->fetch();
} catch (Throwable $e) {
    $hasSortOrder = false;
}

// 1b. HANDLE REORDER ACTION (POST + CSRF)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'reorder') {
    header('Content-Type: application/json; charset=UTF-8');
    if (!$hasSortOrder) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Ticker ordering requires the sort_order database column migration.']);
        exit;
    }
    try {
        requireCsrfPost();
        $orderedIds = $_POST['order'] ?? [];
        if (is_string($orderedIds)) {
            $decoded = json_decode($orderedIds, true);
            $orderedIds = is_array($decoded) ? $decoded : explode(',', $orderedIds);
        }
        $ids = is_array($orderedIds) ? array_values(array_unique(array_filter(array_map('intval', $orderedIds), function ($v) { return $v > 0; }))) : [];
        if (empty($ids)) {
            throw new RuntimeException("No ticker items received.");
        }
        $baseOffset = max(0, (int)($_POST['offset'] ?? 0));
        $pdo->beginTransaction();
        $upd = $pdo->prepare("UPDATE `announcements` SET sort_order = :ord WHERE id = :id");
        $pos = 1;
        foreach ($ids as $aid) {
            $upd->execute([':ord' => $baseOffset + $pos, ':id' => $aid]);
            $pos++;
        }
        $pdo->commit();
        echo json_encode(['ok' => true, 'message' => 'Ticker order saved.']);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code($e instanceof PDOException ? 500 : 400);
        echo json_encode(['ok' => false, 'message' => $e instanceof PDOException ? 'Could not save ticker order.' : $e->getMessage()]);
        exit;
    }
}

// 1c. HANDLE INLINE ACTIVE/INACTIVE TOGGLE (POST + CSRF)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'toggle_active') {
    try {
        requireCsrfPost();
        $toggleId = filter_var($_POST['toggle_id'] ?? null, FILTER_VALIDATE_INT);
        $newState = ((int)($_POST['new_state'] ?? 0)) === 1 ? 1 : 0;
        if (!$toggleId || $toggleId <= 0) {
            throw new RuntimeException('Invalid headline selected.');
        }
        $stmtOld = $pdo->prepare("SELECT is_active FROM `announcements` WHERE id = :id");
        $stmtOld->execute([':id' => $toggleId]);
        $oldActive = $stmtOld->fetchColumn();
        if ($oldActive === false) {
            throw new RuntimeException('Headline not found.');
        }
        $stmt = $pdo->prepare("UPDATE `announcements` SET is_active = :st WHERE id = :id");
        $stmt->execute([':st' => $newState, ':id' => $toggleId]);
        logPagesFieldChanges(
            $pdo,
            'announcements',
            (int)$toggleId,
            ['is_active' => (int)$oldActive],
            ['is_active' => $newState],
            ['is_active']
        );
        setFlash('success', $newState ? 'Headline set to Active (now shown in ticker).' : 'Headline set to Inactive (hidden from ticker).');
        adminRedirect();
    } catch (PDOException $e) {
        $error = logAndFriendlyDbError($e, 'announcements_toggle', 'Could not update headline status.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// 1. HANDLE DELETE ACTION (POST ONLY with CSRF validation)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        requireCsrfPost();
        $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$deleteId || $deleteId <= 0) {
            $error = 'Invalid announcement selected for deletion.';
        } else {
            $stmtName = $pdo->prepare("SELECT id, title, link, is_active FROM `announcements` WHERE id = :id");
            $stmtName->execute([':id' => $deleteId]);
            $oldAnnRow = $stmtName->fetch(PDO::FETCH_ASSOC);
            $annTitle = $oldAnnRow['title'] ?? ('Ticker #' . $deleteId);

            $stmt = $pdo->prepare("DELETE FROM `announcements` WHERE id = :id");
            $stmt->execute([':id' => $deleteId]);
            if ($oldAnnRow) {
                logPagesAudit(
                    $pdo,
                    'announcements',
                    (int)$deleteId,
                    'DELETE',
                    json_encode($oldAnnRow, JSON_UNESCAPED_UNICODE),
                    null
                );
            }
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
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !in_array($_POST['action'] ?? '', ['delete', 'reorder', 'toggle_active'], true)) {
    $edit_id_raw = trim($_POST['edit_id'] ?? '');
    $edit_id   = !empty($edit_id_raw) ? (int)$edit_id_raw : null;
    $hasPostedActive = array_key_exists('is_active', $_POST);
    $postedActiveVal = ($hasPostedActive && ((string)$_POST['is_active'] === '1' || $_POST['is_active'] === 'on')) ? 1 : 0;
    $formValues = [
        'edit_id' => $edit_id_raw,
        'title' => trim($_POST['title'] ?? ''),
        'link' => trim($_POST['link'] ?? ''),
        'is_active' => $hasPostedActive ? $postedActiveVal : 1,
    ];
    try {
        requireCsrfPost();
        $title     = $formValues['title'];
        $link      = $formValues['link'];

        if ($title === '') {
            $error = 'Announcement text/title is required.';
            $reopenModal = true;
        } elseif (!isSafeTargetUrl($link)) {
            $error = 'Invalid URL format. Enter a valid https/http URL or safe internal page path.';
            $reopenModal = true;
        } else {
            if ($edit_id) {
                $stmtOld = $pdo->prepare("SELECT id, title, link, is_active FROM `announcements` WHERE id = :id");
                $stmtOld->execute([':id' => $edit_id]);
                $existingAnn = $stmtOld->fetch(PDO::FETCH_ASSOC);
                if (!$existingAnn) {
                    throw new RuntimeException('Announcement record not found.');
                }
                // On EDIT: use submitted is_active from form, or keep existing DB value if omitted from POST
                $is_active = $hasPostedActive ? $postedActiveVal : (int)$existingAnn['is_active'];
                $formValues['is_active'] = $is_active;

                $stmt = $pdo->prepare("UPDATE `announcements` SET title = :title, link = :link, is_active = :is_active WHERE id = :id");
                $stmt->execute([
                    ':title'     => $title,
                    ':link'      => $link,
                    ':is_active' => $is_active,
                    ':id'        => $edit_id
                ]);
                logPagesFieldChanges(
                    $pdo,
                    'announcements',
                    (int)$edit_id,
                    ['is_active' => (int)$existingAnn['is_active']],
                    ['is_active' => $is_active],
                    ['is_active']
                );
                setFlash('success', "News ticker item updated.");
                adminRedirect();
            } else {
                $is_active = $hasPostedActive ? $postedActiveVal : 1;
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
    $where[] = "(title LIKE :search1 OR link LIKE :search2)";
    $binds[':search1'] = '%' . $search . '%';
    $binds[':search2'] = '%' . $search . '%';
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

    $orderExpr = $hasSortOrder ? 'ORDER BY (sort_order IS NULL) ASC, sort_order ASC, id DESC' : 'ORDER BY id DESC';
    $stmt = $pdo->prepare("SELECT * FROM `announcements` $whereSql $orderExpr LIMIT :limit OFFSET :offset");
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

// Fetch active ticker items for Live Preview + Events for Link Helper dropdown
$liveTickerItems = [];
$eventLinkOptions = [];
try {
    $previewOrder = $hasSortOrder ? 'ORDER BY (sort_order IS NULL) ASC, sort_order ASC, id DESC' : 'ORDER BY id DESC';
    $liveTickerItems = $pdo->query("SELECT title, link FROM `announcements` WHERE is_active = 1 $previewOrder LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('ticker_preview_fetch: ' . $e->getMessage());
}
try {
    $eventLinkOptions = $pdo->query("SELECT id, title, event_date FROM `events` ORDER BY event_date DESC, id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    try {
        $eventLinkOptions = $pdo->query("SELECT id, title, start_date AS event_date FROM `events` ORDER BY start_date DESC, id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $eFallback) {
        error_log('ticker_events_fetch: ' . $eFallback->getMessage());
    }
}

$publicPageOptions = [
    'events.php' => 'Events Calendar Page (events.php)',
    'conferences.php' => 'Conferences & Workshops (conferences.php)',
    'publications-reports.php' => 'Publications & Reports (publications-reports.php)',
    'patents-innovations.php' => 'Patents & Innovations (patents-innovations.php)',
    'webinars.php' => 'Webinars & Seminars (webinars.php)',
    'internships.php' => 'Internships & Fellowships (internships.php)',
    'research-infrastructure.php' => 'Research Infrastructure (research-infrastructure.php)',
    'collaborations.php' => 'Collaborations (collaborations.php)',
    'team.php' => 'Team Members (team.php)',
    'gallery-1.php' => 'Photo Gallery (gallery-1.php)',
    'index.php' => 'Homepage (index.php)'
];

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
                'Scrolling Ticker',
                'Manage scrolling headlines and links shown in the homepage What\'s New ticker.'
            );
            renderFlashMessages($error);
            ?>

            <style>
                .ticker-preview-bar { display: flex; align-items: center; background: #0b4c8c; color: #ffffff; height: 38px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-radius: 0; padding: 0; overflow: hidden; margin-bottom: 16px; width: 100%; max-width: 100%; }
                .ticker-preview-label { background: #bc2121; color: #ffffff; width: 190px; height: 38px; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; white-space: nowrap; flex-shrink: 0; border-radius: 0; }
                .ticker-preview-tag { font-size: 11px; font-weight: 600; margin-left: 6px; }
                .ticker-preview-viewport { flex: 1; min-width: 0; background: #0b4c8c; height: 38px; display: flex; align-items: center; padding: 0 15px; overflow: hidden; white-space: nowrap; position: relative; }
                .ticker-preview-track { display: inline-block; padding-left: 100%; animation: tickerScrollDemo 26s linear infinite; color: #ffffff; font-size: 14px; font-weight: 600; line-height: 38px; }
                .ticker-preview-bar:hover .ticker-preview-track { animation-play-state: paused; }
                @keyframes tickerScrollDemo { 0% { transform: translateX(0); } 100% { transform: translateX(-100%); } }
                @media (max-width: 768px) {
                    .ticker-preview-label { width: auto; padding: 0 14px; font-size: 13px; }
                    .ticker-preview-tag { display: none; }
                    .ticker-preview-viewport { padding: 0 10px; }
                    .ticker-preview-track { font-size: 12px; }
                }
            </style>

            <!-- Live Scrolling Ticker Preview -->
            <div class="ticker-preview-bar" aria-label="Live homepage ticker preview">
                <div class="ticker-preview-label">What's New <span class="ticker-preview-tag">(Preview)</span></div>
                <div class="ticker-preview-viewport">
                    <div class="ticker-preview-track" id="liveTickerTrack">
                        <?php if (!empty($liveTickerItems)): ?>
                            <?php foreach ($liveTickerItems as $idx => $lt): ?>
                                <?= $idx > 0 ? '&nbsp;&nbsp;&nbsp;|&nbsp;&nbsp;&nbsp;' : '' ?><span><?= htmlspecialchars($lt['title']) ?></span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="text-white">No active headlines right now. Activate or add a headline below to preview it here.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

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
                        <table class="table pages-table pages-table-red pages-table-mobile align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 90px;">Order</th>
                                    <th>Message / Headline</th>
                                    <th>Link Target</th>
                                    <th style="width: 125px;">Status (Click)</th>
                                    <th style="width: 130px; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="announcementsTableBody" data-offset="<?= (int)$offset ?>">
                                <?php $sno = $offset + 1; foreach ($announcements as $a):
                                    $jsonAnn = json_encode($a, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                                ?>
                                <tr draggable="true" data-row-id="<?= (int)$a['id'] ?>">
                                    <td data-label="Order">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <span class="drag-handle px-1" title="Drag row to reorder" aria-label="Drag to reorder"><i class="fa-solid fa-grip-vertical" aria-hidden="true"></i></span>
                                            <span class="pages-index-badge ticker-order-badge"><?= $sno++ ?></span>
                                        </div>
                                    </td>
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
                                            <span class="small" style="color: #000000;">(No link)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Status">
                                        <form method="POST" action="<?= htmlspecialchars($cleanActionUrl) ?>" class="d-inline">
                                            <?= csrfHiddenInput() ?>
                                            <input type="hidden" name="action" value="toggle_active">
                                            <input type="hidden" name="toggle_id" value="<?= (int)$a['id'] ?>">
                                            <input type="hidden" name="new_state" value="<?= $a['is_active'] ? '0' : '1' ?>">
                                            <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent" data-bs-toggle="tooltip" title="Click to toggle Active / Inactive" aria-label="Toggle status for <?= htmlspecialchars(mb_substr($a['title'], 0, 40)) ?>">
                                                <span class="badge <?= $a['is_active'] ? 'badge-pastel-success' : 'badge-pastel-danger' ?>">
                                                    <i class="fa-solid <?= $a['is_active'] ? 'fa-toggle-on' : 'fa-toggle-off' ?> me-1" aria-hidden="true"></i><?= $a['is_active'] ? 'Active' : 'Inactive' ?>
                                                </span>
                                            </button>
                                        </form>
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
                        <textarea name="title" id="title" class="form-control" rows="3" placeholder="Enter headline text to show on homepage" required oninput="updateModalTickerPreview()"><?= htmlspecialchars($formValues['title']) ?></textarea>
                        <div class="mt-2 p-2 rounded bg-dark text-white small d-flex align-items-center gap-2">
                            <span class="badge bg-danger">Preview</span>
                            <span id="modalTickerLivePreview" class="text-truncate">Your headline will appear here...</span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="link_type" class="form-label fw-semibold text-dark">Link to</label>
                        <select id="link_type" class="form-select mb-2" onchange="onLinkTypeChange()">
                            <option value="none">None (display text only)</option>
                            <option value="event">An event (from Event Calendar)</option>
                            <option value="page">A site page</option>
                            <option value="custom">Custom URL or relative path</option>
                        </select>

                        <div id="linkEventWrap" class="d-none">
                            <label for="link_event_id" class="form-label small mb-1" style="color: #000000;">Choose Event</label>
                            <select id="link_event_id" class="form-select" onchange="syncLinkValue()">
                                <option value="">-- Select an event --</option>
                                <?php foreach ($eventLinkOptions as $evOpt): ?>
                                    <option value="event-detail.php?id=<?= (int)$evOpt['id'] ?>">
                                        <?= htmlspecialchars($evOpt['title']) ?><?= !empty($evOpt['event_date']) ? ' (' . htmlspecialchars($evOpt['event_date']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="linkPageWrap" class="d-none">
                            <label for="link_page_path" class="form-label small mb-1" style="color: #000000;">Choose Public Page</label>
                            <select id="link_page_path" class="form-select" onchange="syncLinkValue()">
                                <option value="">-- Select a page --</option>
                                <?php foreach ($publicPageOptions as $pUrl => $pLabel): ?>
                                    <option value="<?= htmlspecialchars($pUrl) ?>"><?= htmlspecialchars($pLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="linkCustomWrap" class="d-none">
                            <label for="link_custom" class="form-label small mb-1" style="color: #000000;">Custom URL or Path</label>
                            <input type="text" id="link_custom" class="form-control" placeholder="e.g. https://anrf.gov.in/... or custom-page.php" oninput="syncLinkValue()">
                        </div>

                        <input type="hidden" name="link" id="link" value="<?= htmlspecialchars($formValues['link']) ?>">
                    </div>
                    <div class="mb-3 form-check form-switch" style="padding-left: 2.5em;">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1" <?= $formValues['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold text-dark" for="is_active">Publish immediately (Show in scrolling ticker)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel-blue" data-bs-dismiss="modal">Cancel</button>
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
    var TICKER_CSRF = <?= json_encode(ensureCsrfToken()) ?>;

    function updateModalTickerPreview() {
        var el = document.getElementById('modalTickerLivePreview');
        var val = (document.getElementById('title').value || '').trim();
        if (el) el.textContent = val || 'Your headline will appear here...';
    }

    function onLinkTypeChange() {
        var t = document.getElementById('link_type').value;
        document.getElementById('linkEventWrap').classList.toggle('d-none', t !== 'event');
        document.getElementById('linkPageWrap').classList.toggle('d-none', t !== 'page');
        document.getElementById('linkCustomWrap').classList.toggle('d-none', t !== 'custom');
        syncLinkValue();
    }

    function syncLinkValue() {
        var t = document.getElementById('link_type').value;
        var out = '';
        if (t === 'event') out = document.getElementById('link_event_id').value || '';
        else if (t === 'page') out = document.getElementById('link_page_path').value || '';
        else if (t === 'custom') out = (document.getElementById('link_custom').value || '').trim();
        document.getElementById('link').value = out;
    }

    function applyLinkToControls(linkVal) {
        var v = (linkVal || '').trim();
        document.getElementById('link_event_id').value = '';
        document.getElementById('link_page_path').value = '';
        document.getElementById('link_custom').value = '';
        if (!v) {
            document.getElementById('link_type').value = 'none';
        } else {
            var evSel = document.getElementById('link_event_id');
            var pgSel = document.getElementById('link_page_path');
            var matchedEvent = Array.from(evSel.options).some(function (o) { return o.value === v; });
            var matchedPage = Array.from(pgSel.options).some(function (o) { return o.value === v; });
            if (matchedEvent) {
                document.getElementById('link_type').value = 'event';
                evSel.value = v;
            } else if (matchedPage) {
                document.getElementById('link_type').value = 'page';
                pgSel.value = v;
            } else {
                document.getElementById('link_type').value = 'custom';
                document.getElementById('link_custom').value = v;
            }
        }
        onLinkTypeChange();
    }

    function saveTickerOrder(orderedIds) {
        var tbody = document.getElementById('announcementsTableBody');
        var offset = tbody ? parseInt(tbody.getAttribute('data-offset') || '0', 10) : 0;
        var rows = tbody ? Array.from(tbody.querySelectorAll('tr[data-row-id]')) : [];
        rows.forEach(function (r, idx) {
            var b = r.querySelector('.ticker-order-badge');
            if (b) b.textContent = String(offset + idx + 1);
        });

        var fd = new FormData();
        fd.append('csrf_token', TICKER_CSRF);
        fd.append('action', 'reorder');
        fd.append('offset', String(offset));
        orderedIds.forEach(function (id) { fd.append('order[]', id); });

        fetch(<?= json_encode($cleanActionUrl) ?>, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        }).catch(function () {});
    }

    document.addEventListener("DOMContentLoaded", function() {
        var modalElem = document.getElementById('announcementModal');
        if (modalElem) {
            announcementModal = new bootstrap.Modal(modalElem);
            applyLinkToControls(document.getElementById('link').value);
            updateModalTickerPreview();
            <?php if ($reopenModal): ?>
            announcementModal.show();
            <?php endif; ?>
        }
        if (window.PagesUI && typeof window.PagesUI.initDragReorder === 'function') {
            window.PagesUI.initDragReorder('#announcementsTableBody', saveTickerOrder);
        }
    });

    function openAddModal() {
        document.getElementById('edit_id').value = '';
        document.getElementById('title').value = '';
        document.getElementById('is_active').checked = true;
        applyLinkToControls('');
        updateModalTickerPreview();
        document.getElementById('modalTitle').innerText = 'Add News Ticker Headline';
        document.getElementById('modalSubmitBtn').innerText = 'Save Headline';
        if (announcementModal) announcementModal.show();
    }

    function openEditModal(ann) {
        if (!ann) return;
        document.getElementById('edit_id').value = ann.id || '';
        document.getElementById('title').value = ann.title || '';
        document.getElementById('is_active').checked = (ann.is_active == 1 || ann.is_active === '1');
        applyLinkToControls(ann.link || '');
        updateModalTickerPreview();
        document.getElementById('modalTitle').innerText = 'Edit News Ticker Headline';
        document.getElementById('modalSubmitBtn').innerText = 'Update Headline';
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
