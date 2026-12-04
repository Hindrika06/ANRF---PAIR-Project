<?php
// Multi-Tab Server-Side Session Isolation Logic
$requestedTabToken = $_REQUEST['tab_token'] ?? $_SERVER['HTTP_X_TAB_TOKEN'] ?? null;
if (!empty($requestedTabToken) && preg_match('/^[a-f0-9]{64}$/i', $requestedTabToken)) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    session_id($requestedTabToken);
    session_start();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'auth_check.php';
require_once 'role_access.php';
require_once 'config/db.php';
require_once 'includes/progress_reports_helper.php';

// Safe fallback stubs for TRL helper functions if not present in legacy helper
if (!function_exists('getStandardTrlLevels')) {
    function getStandardTrlLevels() { return []; }
}
if (!function_exists('getTrlInfo')) {
    function getTrlInfo($lvl) { return ['level' => (int)$lvl, 'title' => "TRL " . (int)$lvl, 'stage' => '']; }
}

global $pdo;

// 1. UNIVERSITY CONTEXT & AUTHENTICATION GUARD (STRICT SERVER-SIDE AUTHORIZATION)
$prefix = resolveAdminPrefix($_GET['prefix'] ?? null);
$allowedPrefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];

if ((!in_array($prefix, $allowedPrefixes, true) && !(isSuperAdmin() && $prefix === 'all')) || !canEditInstitute($prefix)) {
    header("Location: dashboard.php");
    exit();
}

// Ensure database schema is up-to-date
ensureProgressReportsSchema($pdo);

// 2.7. AJAX ENDPOINT FOR AUTO-SAVE & MANUAL DRAFT SAVING
if (isset($_REQUEST['action']) && in_array($_REQUEST['action'], ['ajax_save_draft', 'ajax_auto_save'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    verifyCsrfToken();

    $reportId = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;
    if ($reportId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid report ID.']);
        exit();
    }

    if (!canEditInstitute($prefix)) {
        echo json_encode(['status' => 'error', 'message' => 'Access denied: unauthorized institute context.']);
        exit();
    }

    $table = "{$prefix}_progress_reports";
    $chkStmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = ?");
    $chkStmt->execute([$reportId]);
    $oldData = $chkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$oldData) {
        echo json_encode(['status' => 'error', 'message' => 'Report not found.']);
        exit();
    }

    $mRow = getProgressReportMetadata($pdo, $prefix, $reportId);
    $isActualDraft = ($mRow && isset($mRow['is_draft']) && (int)$mRow['is_draft'] === 1);
    $rawStatus = $oldData['approval_status'] ?? 'Draft';

    if (!isSuperAdmin()) {
        if ($rawStatus === 'Approved') {
            echo json_encode(['status' => 'error', 'message' => 'Approved progress reports are read-only and cannot be modified.']);
            exit();
        }
        if ($rawStatus === 'Rejected') {
            echo json_encode(['status' => 'error', 'message' => 'Rejected progress reports cannot be modified.']);
            exit();
        }
        if (!$isActualDraft && $rawStatus !== 'Corrections Required') {
            echo json_encode(['status' => 'error', 'message' => 'This report has been submitted for approval and is locked.']);
            exit();
        }
    }

    // Read values, preserving omitted fields from $oldData
    $projTitle  = array_key_exists('project_title', $_POST) ? trim($_POST['project_title']) : ($oldData['project_title'] ?? '');
    $piName     = array_key_exists('pi_name', $_POST) ? trim($_POST['pi_name']) : ($oldData['pi_name'] ?? '');
    $coPiName   = array_key_exists('co_pi_name', $_POST) ? trim($_POST['co_pi_name']) : ($oldData['co_pi_name'] ?? '');
    $workPkg    = array_key_exists('work_package_no', $_POST) ? trim($_POST['work_package_no']) : ($oldData['work_package_no'] ?? '');
    $taskNo     = array_key_exists('task_no', $_POST) ? trim($_POST['task_no']) : ($oldData['task_no'] ?? '');
    $appObjects = array_key_exists('approved_objects', $_POST) ? trim($_POST['approved_objects']) : ($oldData['approved_objects'] ?? '');
    $method     = array_key_exists('methodology', $_POST) ? trim($_POST['methodology']) : ($oldData['methodology'] ?? '');
    $sumProg    = array_key_exists('summary_progress', $_POST) ? trim($_POST['summary_progress']) : ($oldData['summary_progress'] ?? '');
    $trlNotes   = array_key_exists('trl_notes', $_POST) ? trim($_POST['trl_notes']) : ($oldData['trl_notes'] ?? ($oldData['training_narrative'] ?? ($oldData['workshops_narrative'] ?? '')));

    // Selected KPI IDs (JSON format strings)
    $selPubs   = array_key_exists('selected_publication_ids', $_POST) ? (json_decode($_POST['selected_publication_ids'], true) ?: []) : (json_decode($oldData['selected_publication_ids'] ?? '[]', true) ?: []);
    $selConfs  = array_key_exists('selected_conference_ids', $_POST) ? (json_decode($_POST['selected_conference_ids'], true) ?: []) : (json_decode($oldData['selected_conference_ids'] ?? '[]', true) ?: []);
    $selWebs   = array_key_exists('selected_webinar_ids', $_POST) ? (json_decode($_POST['selected_webinar_ids'], true) ?: []) : (json_decode($oldData['selected_webinar_ids'] ?? '[]', true) ?: []);
    $selInts   = array_key_exists('selected_internship_ids', $_POST) ? (json_decode($_POST['selected_internship_ids'], true) ?: []) : (json_decode($oldData['selected_internship_ids'] ?? '[]', true) ?: []);
    $selPats   = array_key_exists('selected_patent_ids', $_POST) ? (json_decode($_POST['selected_patent_ids'], true) ?: []) : (json_decode($oldData['selected_patent_ids'] ?? '[]', true) ?: []);
    $selWshops = array_key_exists('selected_workshop_ids', $_POST) ? (json_decode($_POST['selected_workshop_ids'], true) ?: []) : (json_decode($oldData['selected_workshop_ids'] ?? '[]', true) ?: []);
    $selTrains = array_key_exists('selected_training_ids', $_POST) ? (json_decode($_POST['selected_training_ids'], true) ?: []) : (json_decode($oldData['selected_training_ids'] ?? '[]', true) ?: []);

    // Checkbox toggles
    $incPubs  = !empty($selPubs) ? 1 : 0;
    $incConfs = !empty($selConfs) ? 1 : 0;
    $incWebs  = !empty($selWebs) ? 1 : 0;
    $incInts  = !empty($selInts) ? 1 : 0;
    $incPats  = !empty($selPats) ? 1 : 0;

    if (array_key_exists('has_capacity_section', $_POST) || array_key_exists('form_submitted', $_POST)) {
        $incWshops   = isset($_POST['include_workshops']) ? 1 : 0;
        $incTrain    = isset($_POST['include_training']) ? 1 : 0;
        $incInterns  = isset($_POST['include_interns']) ? 1 : 0;
        $internsCount = isset($_POST['interns_trained_count']) ? max(0, (int)$_POST['interns_trained_count']) : 0;
    } else {
        $incWshops   = (int)($oldData['include_workshops'] ?? 0);
        $incTrain    = (int)($oldData['include_training'] ?? 0);
        $incInterns  = (int)($oldData['include_interns'] ?? 0);
        $internsCount = (int)($oldData['interns_trained_count'] ?? 0);
    }
    $incCapacity = ($incWshops || $incTrain || $incInterns) ? 1 : 0;

    $tableCols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
    $hasTrlNotesCol = in_array('trl_notes', $tableCols, true);
    $trlDescCol = $hasTrlNotesCol ? 'trl_notes' : (in_array('training_narrative', $tableCols, true) ? 'training_narrative' : (in_array('workshops_narrative', $tableCols, true) ? 'workshops_narrative' : null));

    $params = [
        ':project_title'            => $projTitle,
        ':pi_name'                  => $piName,
        ':co_pi_name'               => $coPiName,
        ':task_no'                  => $taskNo,
        ':work_package_no'          => $workPkg,
        ':approved_objects'         => $appObjects,
        ':methodology'              => $method,
        ':summary_progress'         => $sumProg,
        ':selected_publication_ids' => json_encode(array_values(array_map('intval', $selPubs))),
        ':selected_conference_ids'  => json_encode(array_values(array_map('intval', $selConfs))),
        ':selected_webinar_ids'     => json_encode(array_values(array_map('intval', $selWebs))),
        ':selected_internship_ids'  => json_encode(array_values(array_map('intval', $selInts))),
        ':selected_patent_ids'      => json_encode(array_values(array_map('intval', $selPats))),
        ':selected_workshop_ids'    => json_encode(array_values(array_map('intval', $selWshops))),
        ':selected_training_ids'    => json_encode(array_values(array_map('intval', $selTrains))),
        ':include_publications'     => $incPubs,
        ':include_conferences'      => $incConfs,
        ':include_webinars'         => $incWebs,
        ':include_internships'      => $incInts,
        ':include_patents'          => $incPats,
        ':include_capacity_building' => $incCapacity,
        ':include_workshops'        => $incWshops,
        ':include_training'         => $incTrain,
        ':include_interns'          => $incInterns,
        ':interns_trained_count'    => $internsCount,
        ':id'                       => $reportId
    ];

    $updateClauses = [
        "`project_title`            = :project_title",
        "`pi_name`                  = :pi_name",
        "`co_pi_name`               = :co_pi_name",
        "`task_no`                  = :task_no",
        "`work_package_no`          = :work_package_no",
        "`approved_objects`         = :approved_objects",
        "`methodology`              = :methodology",
        "`summary_progress`         = :summary_progress",
        "`selected_publication_ids` = :selected_publication_ids",
        "`selected_conference_ids`  = :selected_conference_ids",
        "`selected_webinar_ids`     = :selected_webinar_ids",
        "`selected_internship_ids`  = :selected_internship_ids",
        "`selected_patent_ids`      = :selected_patent_ids",
        "`selected_workshop_ids`    = :selected_workshop_ids",
        "`selected_training_ids`    = :selected_training_ids",
        "`include_publications`     = :include_publications",
        "`include_conferences`      = :include_conferences",
        "`include_webinars`         = :include_webinars",
        "`include_internships`      = :include_internships",
        "`include_patents`          = :include_patents",
        "`include_capacity_building` = :include_capacity_building",
        "`include_workshops`        = :include_workshops",
        "`include_training`         = :include_training",
        "`include_interns`          = :include_interns",
        "`interns_trained_count`    = :interns_trained_count"
    ];

    if ($trlDescCol !== null) {
        $params[":{$trlDescCol}"] = ($trlNotes !== '') ? $trlNotes : null;
        $updateClauses[] = "`{$trlDescCol}` = :{$trlDescCol}";
    }

    try {
        $pdo->beginTransaction();
        $updSql = "UPDATE `$table` SET " . implode(", ", $updateClauses) . " WHERE `id` = :id";
        $updStmt = $pdo->prepare($updSql);
        $updStmt->execute($params);

        // Calculate completion
        $compParams = $params;
        $compParams['has_attachment'] = (bool)getProgressReportAttachment($pdo, $prefix, $reportId);
        $completion = calculateProgressReportCompletion($compParams);

        updateProgressReportMetadata($pdo, $prefix, $reportId, 1, $completion);
        $pdo->commit();

        echo json_encode([
            'status'             => 'success',
            'report_id'          => $reportId,
            'updated_at'         => date('d M Y, h:i A'),
            'updated_at_time'    => date('h:i A'),
            'completion_percent' => $completion,
            'message'            => 'Draft saved successfully.'
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit();
}


// 2. AJAX SEARCH ENDPOINT FOR KPI SELECTION MODALS (CURRENT INSTITUTE ONLY)
if (isset($_GET['action']) && $_GET['action'] === 'ajax_search_kpi') {
    header('Content-Type: application/json');
    $category = $_GET['category'] ?? '';
    $q        = $_GET['q'] ?? '';
    $ajaxPrefix = resolveAdminPrefix($_GET['prefix'] ?? null);
    if ($ajaxPrefix === 'all') {
        $ajaxPrefix = 'uoh';
    }
    // Enforces candidate discovery strictly within current authorized institute ($ajaxPrefix) across ALL Task IDs
    $results  = searchKpiCategoryRecords($pdo, $ajaxPrefix, $category, $q);
    echo json_encode(['status' => 'success', 'data' => $results]);
    exit();
}

// 2.5. AJAX ENDPOINT FOR PER-REPORT APPROVAL HISTORY LOGS
if (isset($_GET['action']) && $_GET['action'] === 'ajax_get_approval_history') {
    header('Content-Type: application/json');
    $reportId = isset($_GET['report_id']) ? (int)$_GET['report_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

    if ($reportId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid report ID.']);
        exit();
    }

    try {
        $history = function_exists('getProgressReportHistory') ? getProgressReportHistory($pdo, $prefix, $reportId) : [];
        if (empty($history)) {
            if ($prefix === 'all') {
                $stmt = $pdo->prepare("
                    SELECT id, module_name, table_name, institute_prefix, record_id, action_type, 
                           old_data, new_data, requested_by, requested_at, status, approved_by, 
                           approved_at, rejection_reason
                    FROM `approval_requests`
                    WHERE module_name = 'Progress Reports' 
                      AND record_id = :record_id
                    ORDER BY id ASC
                ");
                $stmt->execute([':record_id' => $reportId]);
            } else {
                $table = "{$prefix}_progress_reports";
                $stmt = $pdo->prepare("
                    SELECT id, module_name, table_name, institute_prefix, record_id, action_type, 
                           old_data, new_data, requested_by, requested_at, status, approved_by, 
                           approved_at, rejection_reason
                    FROM `approval_requests`
                    WHERE module_name = 'Progress Reports' 
                      AND record_id = :record_id
                      AND (institute_prefix = :prefix OR table_name = :table_name)
                    ORDER BY id ASC
                ");
                $stmt->execute([
                    ':record_id'  => $reportId,
                    ':prefix'     => $prefix,
                    ':table_name' => $table
                ]);
            }
            $history = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        echo json_encode(['status' => 'success', 'data' => $history]);
    } catch (Throwable $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit();
}

// 2.6. SECURE ATTACHMENT DOWNLOAD / VIEW ENDPOINT
if (isset($_GET['action']) && in_array($_GET['action'], ['download_attachment', 'view_attachment'], true)) {
    $attachmentId = isset($_GET['attachment_id']) ? (int)$_GET['attachment_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
    $attachment = getProgressReportAttachmentById($pdo, $attachmentId);

    if (!$attachment) {
        $_SESSION['error_msg'] = "Attachment not found or has been removed.";
        adminRedirect(['prefix' => $prefix]);
    }

    $reportInstitute = $attachment['institute_prefix'];
    // STRICT AUTHORIZATION GUARD:
    // Spoke Admin can ONLY access attachments belonging strictly to their assigned institute.
    // Hub Admin / Super Admin has authorized review access across all institutes.
    if (!canEditInstitute($reportInstitute) && !isSuperAdmin()) {
        $_SESSION['error_msg'] = "Access denied: You are not authorized to access attachments from this institute.";
        adminRedirect(['prefix' => $prefix]);
    }

    // Path traversal defense: ensure file is inside designated uploads folder
    $storedFilename = basename($attachment['stored_filename']);
    $targetDir = realpath(dirname(__DIR__) . '/uploads/progress_reports_attachments');
    $filePath = $targetDir ? realpath($targetDir . DIRECTORY_SEPARATOR . $storedFilename) : false;

    if (!$filePath || !file_exists($filePath) || strpos($filePath, $targetDir) !== 0) {
        $_SESSION['error_msg'] = "Attachment file could not be located on the server.";
        adminRedirect(['prefix' => $prefix]);
    }

    while (ob_get_level()) {
        ob_end_clean();
    }

    $mimeType = $attachment['mime_type'] ?: 'application/octet-stream';
    $originalName = preg_replace('/[^\w\.\-\(\) ]/u', '_', $attachment['original_filename']);
    $isView = ($_GET['action'] === 'view_attachment') && in_array($mimeType, ['image/jpeg', 'image/pjpeg'], true);
    $disposition = $isView ? 'inline' : 'attachment';

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: ' . $disposition . '; filename="' . $originalName . '"');
    header('Expires: 0');
    header('Cache-Control: private, must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filePath));
    header('X-Content-Type-Options: nosniff');

    readfile($filePath);
    exit();
}

$success_msg = $_SESSION['success_msg'] ?? '';
$error_msg   = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);

// 3. FETCH ALL EXISTING REPORTS FOR THIS INSTITUTE
$allReports = getAllInstituteProgressReports($pdo, $prefix);

$getParamAction   = $_GET['action'] ?? '';
$getParamReportId = isset($_GET['report_id']) ? (int)$_GET['report_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

$activeAction     = 'registry';
$selectedReportId = 0;

if ($getParamAction === 'new') {
    if (!isSuperAdmin()) {
        $initialTask = trim($_GET['task_no'] ?? '');
        if ($initialTask === '') {
            $availTasks = getInstituteTaskIds($pdo, $prefix);
            if (!empty($availTasks)) {
                $initialTask = $availTasks[0];
            }
        }

        // Reuse recent blank draft if one exists to prevent duplicate blank rows on rapid refresh
        $stmtChkBlank = $pdo->prepare("
            SELECT p.id FROM `{$prefix}_progress_reports` p
            LEFT JOIN `progress_report_metadata` m ON m.progress_report_id = p.id AND m.institute_prefix = ?
            WHERE (p.project_title = '' OR p.project_title = 'Draft Progress Report')
              AND (p.pi_name = '' OR p.pi_name IS NULL)
              AND (m.is_draft = 1 OR m.is_draft IS NULL)
              AND (p.selected_publication_ids IS NULL OR p.selected_publication_ids = '[]')
            ORDER BY p.id DESC LIMIT 1
        ");
        $stmtChkBlank->execute([$prefix]);
        $existingBlankId = $stmtChkBlank->fetchColumn();

        if ($existingBlankId) {
            $newReportId = (int)$existingBlankId;
            updateProgressReportMetadata($pdo, $prefix, $newReportId, 1, 0);
        } else {
            $table = "{$prefix}_progress_reports";
            $stmt = $pdo->prepare("
                INSERT INTO `{$table}`
                    (`project_title`, `pi_name`, `task_no`, `approval_status`, `created_at`)
                VALUES
                    ('', '', :task_no, 'Pending', NOW())
            ");
            $stmt->execute([':task_no' => $initialTask]);
            $newReportId = (int)$pdo->lastInsertId();
            updateProgressReportMetadata($pdo, $prefix, $newReportId, 1, 0);
        }

        adminRedirect(['action' => 'manage', 'report_id' => $newReportId, 'prefix' => $prefix]);
    } else {
        $activeAction     = 'new';
        $selectedReportId = 0;
    }
} elseif ($getParamAction === 'approval_logs' || $getParamAction === 'approval_history') {
    if ($getParamReportId > 0) {
        $activeAction     = 'approval_logs';
        $selectedReportId = $getParamReportId;
    } else {
        $_SESSION['error_msg'] = "Please select a valid report to view approval logs.";
        adminRedirect([]);
    }
} elseif (in_array($getParamAction, ['manage', 'view'], true) || ($getParamAction === '' && $getParamReportId > 0)) {
    if ($getParamReportId > 0) {
        $activeAction     = 'manage';
        $selectedReportId = $getParamReportId;
    } else {
        $_SESSION['error_msg'] = "Please select a valid report to view.";
        adminRedirect([]);
    }
} else {
    $activeAction     = 'registry';
    $selectedReportId = 0;
}

// 4. POST FORM PROCESSING (SAVE, SUBMIT, APPROVE, REJECT, DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['save_report', 'submit_approval', 'resubmit_approval', 'approve_report', 'reject_report', 'request_corrections'], true)) {
        $reportId = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;
        $table    = "{$prefix}_progress_reports";

        // Fetch existing record before modifications to distinguish omitted fields from cleared fields
        $oldData = null;
        $existingStatus = 'Draft';
        if ($reportId > 0) {
            $chkStmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = ?");
            $chkStmt->execute([$reportId]);
            $oldData = $chkStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($oldData) {
                $mRow = getProgressReportMetadata($pdo, $prefix, $reportId);
                $isActualDraft = ($mRow && isset($mRow['is_draft']) && (int)$mRow['is_draft'] === 1);
                $rawStatus = $oldData['approval_status'] ?? 'Draft';

                if ($rawStatus === 'Corrections Required') {
                    $existingStatus = 'Corrections Required';
                } elseif ($isActualDraft) {
                    $existingStatus = 'Draft';
                } elseif ($rawStatus === 'Approved') {
                    $existingStatus = 'Approved';
                } elseif ($rawStatus === 'Rejected') {
                    $existingStatus = 'Rejected';
                } elseif (in_array($rawStatus, ['Pending', 'Submitted', 'Resubmitted'], true)) {
                    $existingStatus = ($rawStatus === 'Resubmitted') ? 'Resubmitted' : 'Submitted';
                } else {
                    $existingStatus = 'Draft';
                }
            }
        }

        // STRICT ROLE PERMISSION GUARD
        if (!isSuperAdmin()) {
            // Spoke Admin cannot execute approval or moderation actions
            if (in_array($action, ['approve_report', 'reject_report', 'request_corrections'], true)) {
                $_SESSION['error_msg'] = 'Unauthorized access: Spoke Admin cannot approve, reject, or request corrections.';
                adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
            }
            if ($existingStatus === 'Approved') {
                $_SESSION['error_msg'] = 'Approved progress reports are read-only and cannot be modified.';
                adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
            }
            if ($existingStatus === 'Rejected') {
                $_SESSION['error_msg'] = 'Rejected progress reports cannot be modified.';
                adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
            }
            if (in_array($existingStatus, ['Submitted', 'Resubmitted'], true)) {
                $_SESSION['error_msg'] = 'This report has already been submitted for approval and is locked.';
                adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
            }
            if ($action === 'resubmit_approval' && $existingStatus !== 'Corrections Required') {
                $_SESSION['error_msg'] = 'Only reports with Corrections Required status can be resubmitted for approval.';
                adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
            }
        } else {
            // Super Admin / Hub Admin moderation validations
            if ($action === 'save_report' && in_array($existingStatus, ['Approved', 'Rejected'], true)) {
                $_SESSION['error_msg'] = "{$existingStatus} progress reports are read-only and cannot be modified.";
                adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
            }
            if ($action === 'reject_report') {
                $mandReason = trim($_POST['rejection_reason'] ?? '');
                if ($mandReason === '') {
                    $_SESSION['error_msg'] = 'A rejection reason is mandatory when rejecting a progress report.';
                    adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
                }
            }
            if ($action === 'request_corrections') {
                $mandComment = trim($_POST['correction_comments'] ?? '');
                if ($mandComment === '') {
                    $_SESSION['error_msg'] = 'Correction comments are mandatory when sending a report back for corrections.';
                    adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
                }
            }
        }

        // Read fields, distinguishing omitted fields from intentionally cleared fields
        $projTitle  = array_key_exists('project_title', $_POST) ? trim($_POST['project_title']) : ($oldData['project_title'] ?? '');
        $piName     = array_key_exists('pi_name', $_POST) ? trim($_POST['pi_name']) : ($oldData['pi_name'] ?? '');
        $coPiName   = array_key_exists('co_pi_name', $_POST) ? trim($_POST['co_pi_name']) : ($oldData['co_pi_name'] ?? '');
        $workPkg    = array_key_exists('work_package_no', $_POST) ? trim($_POST['work_package_no']) : ($oldData['work_package_no'] ?? '');
        $taskNo     = array_key_exists('task_no', $_POST) ? trim($_POST['task_no']) : ($oldData['task_no'] ?? '');
        $appObjects = array_key_exists('approved_objects', $_POST) ? trim($_POST['approved_objects']) : ($oldData['approved_objects'] ?? '');
        $method     = array_key_exists('methodology', $_POST) ? trim($_POST['methodology']) : ($oldData['methodology'] ?? '');
        $sumProg    = array_key_exists('summary_progress', $_POST) ? trim($_POST['summary_progress']) : ($oldData['summary_progress'] ?? '');
        $trlNotes   = array_key_exists('trl_notes', $_POST) ? trim($_POST['trl_notes']) : ($oldData['trl_notes'] ?? ($oldData['training_narrative'] ?? ($oldData['workshops_narrative'] ?? '')));

        // Technology Readiness Levels (TRLs) word count
        $trlWordCount = ($trlNotes === '') ? 0 : count(preg_split('/\s+/u', $trlNotes, -1, PREG_SPLIT_NO_EMPTY));

        // Selected KPI IDs (JSON format strings)
        $selPubs   = array_key_exists('selected_publication_ids', $_POST) ? (json_decode($_POST['selected_publication_ids'], true) ?: []) : (json_decode($oldData['selected_publication_ids'] ?? '[]', true) ?: []);
        $selConfs  = array_key_exists('selected_conference_ids', $_POST) ? (json_decode($_POST['selected_conference_ids'], true) ?: []) : (json_decode($oldData['selected_conference_ids'] ?? '[]', true) ?: []);
        $selWebs   = array_key_exists('selected_webinar_ids', $_POST) ? (json_decode($_POST['selected_webinar_ids'], true) ?: []) : (json_decode($oldData['selected_webinar_ids'] ?? '[]', true) ?: []);
        $selInts   = array_key_exists('selected_internship_ids', $_POST) ? (json_decode($_POST['selected_internship_ids'], true) ?: []) : (json_decode($oldData['selected_internship_ids'] ?? '[]', true) ?: []);
        $selPats   = array_key_exists('selected_patent_ids', $_POST) ? (json_decode($_POST['selected_patent_ids'], true) ?: []) : (json_decode($oldData['selected_patent_ids'] ?? '[]', true) ?: []);
        $selWshops = array_key_exists('selected_workshop_ids', $_POST) ? (json_decode($_POST['selected_workshop_ids'], true) ?: []) : (json_decode($oldData['selected_workshop_ids'] ?? '[]', true) ?: []);
        $selTrains = array_key_exists('selected_training_ids', $_POST) ? (json_decode($_POST['selected_training_ids'], true) ?: []) : (json_decode($oldData['selected_training_ids'] ?? '[]', true) ?: []);

        // Checkbox toggles
        $incPubs  = !empty($selPubs) ? 1 : 0;
        $incConfs = !empty($selConfs) ? 1 : 0;
        $incWebs  = !empty($selWebs) ? 1 : 0;
        $incInts  = !empty($selInts) ? 1 : 0;
        $incPats  = !empty($selPats) ? 1 : 0;

        if (array_key_exists('include_workshops', $_POST) || array_key_exists('has_capacity_section', $_POST) || array_key_exists('form_submitted', $_POST)) {
            $incWshops   = isset($_POST['include_workshops']) ? 1 : 0;
            $incTrain    = isset($_POST['include_training']) ? 1 : 0;
            $incInterns  = isset($_POST['include_interns']) ? 1 : 0;
            $internsCount = isset($_POST['interns_trained_count']) ? max(0, (int)$_POST['interns_trained_count']) : 0;
        } else {
            $incWshops   = (int)($oldData['include_workshops'] ?? 0);
            $incTrain    = (int)($oldData['include_training'] ?? 0);
            $incInterns  = (int)($oldData['include_interns'] ?? 0);
            $internsCount = (int)($oldData['interns_trained_count'] ?? 0);
        }
        $incCapacity = ($incWshops || $incTrain || $incInterns) ? 1 : 0;

        // Attachment file upload inspection
        $attachmentFile = (isset($_FILES['report_attachment']) && !empty($_FILES['report_attachment']['name'])) ? $_FILES['report_attachment'] : null;
        $attValError = null;
        if ($attachmentFile) {
            $valAtt = validateAttachmentUpload($attachmentFile);
            if (!$valAtt['valid']) {
                $attValError = $valAtt['error'];
            }
        }

        // VALIDATION & SUBMISSION BOUNDARY
        $isSubmitting = ($action === 'submit_approval');
        $validationErrors = [];

        if ($attValError !== null) {
            $validationErrors[] = "Attachment Error: " . $attValError;
        }

        if ($trlWordCount > 300) {
            $validationErrors[] = "Technology Readiness Levels (TRLs) description cannot exceed 300 words (currently {$trlWordCount} words).";
        }

        if ($isSubmitting) {
            if ($projTitle === '') {
                $validationErrors[] = "Project Title is required.";
            }
            if ($piName === '') {
                $validationErrors[] = "Principal Investigator (PI) Name is required.";
            }
            if ($taskNo === '') {
                $validationErrors[] = "Task ID is required.";
            }
        }

        // Inspect table columns for dynamic schema adaptation
        $tableCols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $hasTrlNotesCol = in_array('trl_notes', $tableCols, true);
        $hasTrlLevelCol = in_array('trl_level', $tableCols, true);
        $trlDescCol = $hasTrlNotesCol ? 'trl_notes' : (in_array('training_narrative', $tableCols, true) ? 'training_narrative' : (in_array('workshops_narrative', $tableCols, true) ? 'workshops_narrative' : null));

        // Determine target approval status and draft flag
        $isSubmitting   = ($action === 'submit_approval');
        $isResubmitting = ($action === 'resubmit_approval');

        if (!isSuperAdmin()) {
            if (($isSubmitting || $isResubmitting) && empty($validationErrors)) {
                $approvalStatus = $isResubmitting ? 'Resubmitted' : 'Submitted';
                $isDraftState   = 0;
            } else {
                // Draft save: preserve Corrections Required or Draft
                $approvalStatus = ($existingStatus === 'Corrections Required') ? 'Corrections Required' : 'Draft';
                $isDraftState   = 1;
            }
        } else {
            if ($action === 'approve_report') {
                $approvalStatus = 'Approved';
                $isDraftState   = 0;
            } elseif ($action === 'reject_report') {
                $approvalStatus = 'Rejected';
                $isDraftState   = 0;
            } elseif ($action === 'request_corrections') {
                $approvalStatus = 'Corrections Required';
                $isDraftState   = 1;
            } else {
                // Save Changes (Administrative Edit) against existing report ID
                // Preserve existing status without automatically approving or bypassing approval lifecycle
                $approvalStatus = $existingStatus ?: 'Submitted';
                $isDraftState   = in_array($approvalStatus, ['Draft', 'Corrections Required'], true) ? 1 : 0;
            }
        }

        // Server-side state transition validation
        if (!isValidReportTransition($existingStatus, $approvalStatus, isSuperAdmin())) {
            $_SESSION['error_msg'] = "Invalid status transition from '{$existingStatus}' to '{$approvalStatus}'.";
            adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
        }

        $params = [
            ':project_title'            => $projTitle,
            ':pi_name'                  => $piName,
            ':co_pi_name'               => $coPiName,
            ':task_no'                  => $taskNo,
            ':work_package_no'          => $workPkg,
            ':approved_objects'         => $appObjects,
            ':methodology'              => $method,
            ':summary_progress'         => $sumProg,
            ':selected_publication_ids' => json_encode(array_values(array_map('intval', $selPubs))),
            ':selected_conference_ids'  => json_encode(array_values(array_map('intval', $selConfs))),
            ':selected_webinar_ids'     => json_encode(array_values(array_map('intval', $selWebs))),
            ':selected_internship_ids'  => json_encode(array_values(array_map('intval', $selInts))),
            ':selected_patent_ids'      => json_encode(array_values(array_map('intval', $selPats))),
            ':selected_workshop_ids'    => json_encode(array_values(array_map('intval', $selWshops))),
            ':selected_training_ids'    => json_encode(array_values(array_map('intval', $selTrains))),
            ':include_publications'     => $incPubs,
            ':include_conferences'      => $incConfs,
            ':include_webinars'         => $incWebs,
            ':include_internships'      => $incInts,
            ':include_patents'          => $incPats,
            ':include_capacity_building' => $incCapacity,
            ':include_workshops'        => $incWshops,
            ':include_training'         => $incTrain,
            ':include_interns'          => $incInterns,
            ':interns_trained_count'    => $internsCount,
            ':approval_status'          => (function() use ($pdo, $table, $approvalStatus) {
                try {
                    $stCol = $pdo->query("SHOW COLUMNS FROM `$table` LIKE 'approval_status'")->fetch(PDO::FETCH_ASSOC);
                    if ($stCol && stripos($stCol['Type'], 'enum') !== false) {
                        return in_array($approvalStatus, ['Approved', 'Rejected'], true) ? $approvalStatus : 'Pending';
                    }
                } catch (Throwable $e) {}
                return $approvalStatus;
            })()
        ];

        $updateColClauses = [
            "`project_title`            = :project_title",
            "`pi_name`                  = :pi_name",
            "`co_pi_name`               = :co_pi_name",
            "`task_no`                  = :task_no",
            "`work_package_no`          = :work_package_no",
            "`approved_objects`         = :approved_objects",
            "`methodology`              = :methodology",
            "`summary_progress`         = :summary_progress",
            "`selected_publication_ids` = :selected_publication_ids",
            "`selected_conference_ids`  = :selected_conference_ids",
            "`selected_webinar_ids`     = :selected_webinar_ids",
            "`selected_internship_ids`  = :selected_internship_ids",
            "`selected_patent_ids`      = :selected_patent_ids",
            "`selected_workshop_ids`    = :selected_workshop_ids",
            "`selected_training_ids`    = :selected_training_ids",
            "`include_publications`     = :include_publications",
            "`include_conferences`      = :include_conferences",
            "`include_webinars`         = :include_webinars",
            "`include_internships`      = :include_internships",
            "`include_patents`          = :include_patents",
            "`include_capacity_building` = :include_capacity_building",
            "`include_workshops`        = :include_workshops",
            "`include_training`         = :include_training",
            "`include_interns`          = :include_interns",
            "`interns_trained_count`    = :interns_trained_count",
            "`approval_status`          = :approval_status"
        ];

        if ($hasTrlLevelCol) {
            $params[':trl_level'] = null;
            $updateColClauses[] = "`trl_level` = :trl_level";
        }
        if ($trlDescCol !== null) {
            $params[":{$trlDescCol}"] = ($trlNotes !== '') ? $trlNotes : null;
            $updateColClauses[] = "`{$trlDescCol}` = :{$trlDescCol}";
        }

        try {
            $pdo->beginTransaction();

            if ($reportId > 0) {
                $sql = "UPDATE `$table` SET " . implode(", ", $updateColClauses) . " WHERE `id` = :id";
                $params[':id'] = $reportId;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            } else {
                $insertCols = [];
                $insertVals = [];
                foreach ($updateColClauses as $clause) {
                    $parts = explode('=', $clause);
                    $col = trim($parts[0]);
                    $val = trim($parts[1]);
                    $insertCols[] = $col;
                    $insertVals[] = $val;
                }
                $insertCols[] = "`created_at`";
                $insertVals[] = "NOW()";
                $sql = "INSERT INTO `$table` (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $insertVals) . ")";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $reportId = (int)$pdo->lastInsertId();
            }

            // Save attachment if valid file uploaded
            if ($attachmentFile && empty($attValError)) {
                storeProgressReportAttachment($pdo, $attachmentFile, $prefix, $reportId, $_SESSION['username'] ?? 'admin');
            }

            // Fetch new data for approval request and completion calculation
            $newDataStmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = ?");
            $newDataStmt->execute([$reportId]);
            $newData = $newDataStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $newData['has_attachment'] = (bool)getProgressReportAttachment($pdo, $prefix, $reportId);

            // Calculate completion percent
            $completion = calculateProgressReportCompletion($newData);
            updateProgressReportMetadata($pdo, $prefix, $reportId, $isDraftState, $completion);

            // Handle submission / moderation actions & immutable audit logging
            $userId   = $_SESSION['user_id'] ?? null;
            $username = $_SESSION['username'] ?? 'admin';
            $userRole = getRoleDisplayName($_SESSION['role'] ?? 'admin', false);

            if (!isSuperAdmin()) {
                if ($isSubmitting || $isResubmitting) {
                    if (!empty($validationErrors)) {
                        $pdo->commit();
                        $_SESSION['error_msg'] = "Cannot " . ($isResubmitting ? "resubmit" : "submit") . " for approval yet. Please complete the required field(s): " . implode('; ', $validationErrors) . ". Your entered progress has been preserved.";
                        adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
                    } else {
                        // Submit for approval in approval_requests queue
                        submitKpiApprovalRequest($pdo, 'Progress Reports', $table, $prefix, $reportId, ($isResubmitting ? 'UPDATE' : ($oldData ? 'UPDATE' : 'CREATE')), $newData, $oldData);
                        
                        $actionLabel = $isResubmitting ? 'Resubmitted' : 'Submitted';
                        $histNote    = $isResubmitting ? 'Corrected report resubmitted for approval' : 'Report submitted for review';
                        recordProgressReportHistory($pdo, $prefix, $reportId, $existingStatus, $approvalStatus, $actionLabel, $userId, $userRole, $username, null, $histNote);
                        
                        $pdo->commit();
                        $_SESSION['success_msg'] = "Progress Report #{$reportId} " . strtolower($actionLabel) . " for approval successfully.";
                        adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
                    }
                } else {
                    // Manual Save Draft
                    $draftNote = ($existingStatus === 'Corrections Required') ? 'Corrections draft saved' : 'Draft saved';
                    recordProgressReportHistory($pdo, $prefix, $reportId, $existingStatus, $approvalStatus, 'Draft Saved', $userId, $userRole, $username, null, $draftNote);
                    $pdo->commit();
                    if (!empty($validationErrors)) {
                        $_SESSION['error_msg'] = implode('; ', $validationErrors) . " (Other draft changes were saved).";
                    } else {
                        $_SESSION['success_msg'] = ($existingStatus === 'Corrections Required') 
                            ? "Corrections draft saved successfully (Report #{$reportId}). You can resume editing anytime before resubmitting."
                            : "Progress Report draft saved successfully (Report #{$reportId}).";
                    }
                    adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
                }
            } else {
                // Super Admin / Hub Admin moderation
                if ($action === 'approve_report') {
                    $setCols = [];
                    $setVals = [];
                    if (in_array('reviewed_by', $tableCols, true)) {
                        $setCols[] = "`reviewed_by` = ?";
                        $setVals[] = $username;
                    }
                    if (in_array('reviewed_at', $tableCols, true)) {
                        $setCols[] = "`reviewed_at` = NOW()";
                    }
                    if (!empty($setCols)) {
                        $setVals[] = $reportId;
                        $updReport = $pdo->prepare("UPDATE `$table` SET " . implode(", ", $setCols) . " WHERE id = ?");
                        $updReport->execute($setVals);
                    }

                    $updLog = $pdo->prepare("
                        UPDATE `approval_requests` 
                        SET status = 'Approved', approved_by = ?, approved_at = NOW() 
                        WHERE module_name = 'Progress Reports' AND record_id = ? AND status = 'Pending'
                    ");
                    $updLog->execute([$username, $reportId]);

                    recordProgressReportHistory($pdo, $prefix, $reportId, $existingStatus, 'Approved', 'Approved', $userId, $userRole, $username, 'Approved by Hub Admin', null);
                    $pdo->commit();
                    $_SESSION['success_msg'] = "Progress Report #{$reportId} approved successfully.";
                } elseif ($action === 'reject_report') {
                    $rejectionReason = trim($_POST['rejection_reason'] ?? '');
                    $setCols = [];
                    $setVals = [];
                    if (in_array('rejection_reason', $tableCols, true)) {
                        $setCols[] = "`rejection_reason` = ?";
                        $setVals[] = $rejectionReason;
                    }
                    if (in_array('reviewed_by', $tableCols, true)) {
                        $setCols[] = "`reviewed_by` = ?";
                        $setVals[] = $username;
                    }
                    if (in_array('reviewed_at', $tableCols, true)) {
                        $setCols[] = "`reviewed_at` = NOW()";
                    }
                    if (!empty($setCols)) {
                        $setVals[] = $reportId;
                        $updReport = $pdo->prepare("UPDATE `$table` SET " . implode(", ", $setCols) . " WHERE id = ?");
                        $updReport->execute($setVals);
                    }

                    $updLog = $pdo->prepare("
                        UPDATE `approval_requests` 
                        SET status = 'Rejected', approved_by = ?, approved_at = NOW(), rejection_reason = ? 
                        WHERE module_name = 'Progress Reports' AND record_id = ? AND status = 'Pending'
                    ");
                    $updLog->execute([$username, $rejectionReason, $reportId]);

                    recordProgressReportHistory($pdo, $prefix, $reportId, $existingStatus, 'Rejected', 'Rejected', $userId, $userRole, $username, $rejectionReason, null);
                    $pdo->commit();
                    $_SESSION['success_msg'] = "Progress Report #{$reportId} rejected.";
                } elseif ($action === 'request_corrections') {
                    $corrComments = trim($_POST['correction_comments'] ?? '');
                    $setCols = [];
                    $setVals = [];
                    if (in_array('correction_comments', $tableCols, true)) {
                        $setCols[] = "`correction_comments` = ?";
                        $setVals[] = $corrComments;
                    }
                    if (in_array('reviewed_by', $tableCols, true)) {
                        $setCols[] = "`reviewed_by` = ?";
                        $setVals[] = $username;
                    }
                    if (in_array('reviewed_at', $tableCols, true)) {
                        $setCols[] = "`reviewed_at` = NOW()";
                    }
                    if (!empty($setCols)) {
                        $setVals[] = $reportId;
                        $updReport = $pdo->prepare("UPDATE `$table` SET " . implode(", ", $setCols) . " WHERE id = ?");
                        $updReport->execute($setVals);
                    }

                    $updLog = $pdo->prepare("
                        UPDATE `approval_requests` 
                        SET status = 'Corrections Required', approved_by = ?, approved_at = NOW(), rejection_reason = ? 
                        WHERE module_name = 'Progress Reports' AND record_id = ? AND status = 'Pending'
                    ");
                    $updLog->execute([$username, $corrComments, $reportId]);

                    recordProgressReportHistory($pdo, $prefix, $reportId, $existingStatus, 'Corrections Required', 'Corrections Required', $userId, $userRole, $username, $corrComments, null);
                    $pdo->commit();
                    $_SESSION['success_msg'] = "Progress Report #{$reportId} sent back for corrections.";
                } else {
                    // Administrative Edit: calculate field diff
                    $diffCols = [];
                    $fieldLabels = [
                        'project_title'            => 'Project Title',
                        'pi_name'                  => 'PI Name',
                        'co_pi_name'               => 'Co-PI Name',
                        'task_no'                  => 'Task ID',
                        'work_package_no'          => 'Work Package',
                        'approved_objects'         => 'Approved Objectives',
                        'methodology'              => 'Methodology',
                        'summary_progress'         => 'Summary of Progress',
                        'trl_notes'                => 'Technology Readiness Levels (TRLs)',
                        'selected_publication_ids' => 'Publications',
                        'selected_conference_ids'  => 'Conferences',
                        'selected_webinar_ids'     => 'Webinars',
                        'selected_internship_ids'  => 'Internships',
                        'selected_patent_ids'      => 'Patents',
                        'selected_workshop_ids'    => 'Workshops',
                        'selected_training_ids'    => 'Trainings',
                        'interns_trained_count'    => 'Interns Trained Count'
                    ];
                    if ($oldData) {
                        foreach ($fieldLabels as $fKey => $fLabel) {
                            $oVal = trim((string)($oldData[$fKey] ?? ''));
                            $nVal = trim((string)($newData[$fKey] ?? ''));
                            if ($oVal !== $nVal) {
                                $diffCols[] = $fLabel;
                            }
                        }
                    }
                    if ($attachmentFile && empty($attValError)) {
                        $diffCols[] = 'Attachment';
                    }
                    $editSummary = !empty($diffCols) ? ('Modified: ' . implode(', ', $diffCols)) : 'Administrative Edit';

                    recordProgressReportHistory($pdo, $prefix, $reportId, $existingStatus, $approvalStatus, 'Administrative Edit', $userId, $userRole, $username, 'Administrative corrections saved against report', $editSummary);
                    $pdo->commit();
                    $_SESSION['success_msg'] = "Progress Report #{$reportId} administrative edits saved successfully.";
                }
                adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['error_msg'] = "Database error saving report: " . $e->getMessage();
            adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
        }
    } elseif ($action === 'remove_attachment') {
        $reportId = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;
        $attachmentId = isset($_POST['attachment_id']) ? (int)$_POST['attachment_id'] : 0;
        if ($reportId > 0) {
            $table = "{$prefix}_progress_reports";
            $chkStmt = $pdo->prepare("SELECT approval_status FROM `$table` WHERE id = ?");
            $chkStmt->execute([$reportId]);
            $existingStatus = $chkStmt->fetchColumn() ?: 'Pending';

            $mRow = getProgressReportMetadata($pdo, $prefix, $reportId);
            $isActualDraft = ($mRow && isset($mRow['is_draft']) && (int)$mRow['is_draft'] === 1);

            if (!isSuperAdmin()) {
                if ($existingStatus === 'Approved') {
                    $_SESSION['error_msg'] = 'Approved progress reports are read-only and attachments cannot be modified.';
                    adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
                }
                if ($existingStatus === 'Rejected') {
                    $_SESSION['error_msg'] = 'Rejected progress reports cannot be modified.';
                    adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
                }
                if (!$isActualDraft && $existingStatus !== 'Corrections Required') {
                    $_SESSION['error_msg'] = 'This report has been submitted for approval and attachments cannot be modified.';
                    adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
                }
            } else {
                removeProgressReportAttachment($pdo, $prefix, $reportId, $attachmentId);
                // Recalculate completion
                $chkStmt2 = $pdo->prepare("SELECT * FROM `$table` WHERE id = ?");
                $chkStmt2->execute([$reportId]);
                $rRow = $chkStmt2->fetch(PDO::FETCH_ASSOC);
                if ($rRow) {
                    $rRow['has_attachment'] = false;
                    $comp = calculateProgressReportCompletion($rRow);
                    $m = getProgressReportMetadata($pdo, $prefix, $reportId);
                    $isD = $m ? (int)$m['is_draft'] : 1;
                    updateProgressReportMetadata($pdo, $prefix, $reportId, $isD, $comp);
                }
                $_SESSION['success_msg'] = "Attachment removed successfully.";
            }
            adminRedirect(['action' => 'manage', 'report_id' => $reportId, 'prefix' => $prefix]);
        }
        adminRedirect([]);
    } elseif (in_array($action, ['delete_draft', 'delete_report'], true)) {
        $reportId = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;
        $targetPrefix = isset($_POST['prefix']) ? trim($_POST['prefix']) : $prefix;
        if ($targetPrefix === 'all' || !in_array($targetPrefix, $allowedPrefixes, true)) {
            $targetPrefix = ($prefix !== 'all') ? $prefix : 'uoh';
        }

        $fsWarnings = [];
        $delResult = deleteDraftProgressReport($pdo, $targetPrefix, $reportId, $fsWarnings);

        if ($delResult['success']) {
            if (!empty($fsWarnings)) {
                $_SESSION['warning_msg'] = "Draft Progress Report #{$reportId} record was deleted, but could not remove attachment file(s) from disk: " . implode(', ', $fsWarnings);
            } else {
                $_SESSION['success_msg'] = "Draft Progress Report #{$reportId} and its associated attachments have been permanently deleted.";
            }
        } else {
            $_SESSION['error_msg'] = $delResult['message'];
        }

        adminRedirect(['prefix' => $targetPrefix]);
    }
}


// 5. LOAD ACTIVE REPORT DATA FOR DISPLAY (STRICT REPORT ISOLATION, NO SILENT FALLBACK)
$activeReport = null;
if ($selectedReportId > 0) {
    foreach ($allReports as $r) {
        if ((int)$r['id'] === $selectedReportId) {
            $activeReport = $r;
            break;
        }
    }
    if (!$activeReport && $prefix !== 'all') {
        try {
            $stmt = $pdo->prepare("SELECT *, '{$prefix}' AS institute_prefix FROM `{$prefix}_progress_reports` WHERE id = ?");
            $stmt->execute([$selectedReportId]);
            $activeReport = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            $activeReport = null;
        }
    }

    // If Super Admin, attempt discovery across all institute tables
    if (!$activeReport && isSuperAdmin()) {
        $searchPrefixes = !empty($_GET['record_prefix']) ? [$_GET['record_prefix']] : $allowedPrefixes;
        foreach ($searchPrefixes as $sp) {
            if ($sp === $prefix) continue;
            try {
                $stmt = $pdo->prepare("SELECT *, '$sp' AS institute_prefix FROM `{$sp}_progress_reports` WHERE id = ?");
                $stmt->execute([$selectedReportId]);
                $found = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($found) {
                    $activeReport = $found;
                    break;
                }
            } catch (Throwable $e) {}
        }
    }

    if (!$activeReport && in_array($activeAction, ['manage', 'view', 'approval_logs'], true)) {
        $_SESSION['error_msg'] = "Progress Report #{$selectedReportId} not found or access denied.";
        adminRedirect([]);
    }
}

$reportPrefix = $activeReport['institute_prefix'] ?? ($prefix !== 'all' ? $prefix : 'uoh');

// Form Values
$valProjectTitle = $activeReport['project_title'] ?? '';
$valPiName       = $activeReport['pi_name'] ?? '';
$valCoPiName     = $activeReport['co_pi_name'] ?? '';
$valWorkPkg      = $activeReport['work_package_no'] ?? '';
$valTaskNo       = $activeReport['task_no'] ?? '';
$valTrlLevel     = (isset($activeReport['trl_level']) && $activeReport['trl_level'] !== null && $activeReport['trl_level'] !== '') ? (int)$activeReport['trl_level'] : null;
$valTrlNotes     = $activeReport['trl_notes'] ?? $activeReport['training_narrative'] ?? $activeReport['workshops_narrative'] ?? '';
$valAppObjects   = $activeReport['approved_objects'] ?? '';
$valMethodology  = $activeReport['methodology'] ?? '';
$valSumProgress  = $activeReport['summary_progress'] ?? '';
$reportMeta      = ($selectedReportId > 0) ? getProgressReportMetadata($pdo, $reportPrefix, $selectedReportId) : null;
$rawReportStatus = $activeReport['approval_status'] ?? 'Draft';
$hasPendingReq   = ($selectedReportId > 0) ? hasPendingApprovalRequest($pdo, $reportPrefix, $selectedReportId) : false;

// Authoritative Status Derivation based on progress_report_metadata.is_draft
$hasMetaDraft     = ($reportMeta && isset($reportMeta['is_draft']) && (int)$reportMeta['is_draft'] === 1);
$hasMetaSubmitted = ($reportMeta && isset($reportMeta['is_draft']) && (int)$reportMeta['is_draft'] === 0);

if ($rawReportStatus === 'Corrections Required') {
    // 1. Corrections Required: open for Spoke Admin editing with reviewer comments displayed
    $reportStatus = 'Corrections Required';
    $isDraft = true;
    $hasPendingApproval = false;
} elseif ($hasMetaDraft) {
    // 2. Authoritative Draft: metadata is_draft = 1 overrides any table status
    $reportStatus = 'Draft';
    $isDraft = true;
    $hasPendingApproval = false;
} elseif ($rawReportStatus === 'Approved') {
    // 3. Approved: read-only
    $reportStatus = 'Approved';
    $isDraft = false;
    $hasPendingApproval = false;
} elseif ($rawReportStatus === 'Rejected') {
    // 4. Rejected: read-only
    $reportStatus = 'Rejected';
    $isDraft = false;
    $hasPendingApproval = false;
} elseif ($hasMetaSubmitted || $hasPendingReq || in_array($rawReportStatus, ['Submitted', 'Resubmitted', 'Pending'], true)) {
    // 5. Genuine submitted report awaiting review: locked for Spoke Admin
    $reportStatus = ($rawReportStatus === 'Resubmitted') ? 'Resubmitted' : 'Submitted';
    $isDraft = false;
    $hasPendingApproval = true;
} else {
    // Default fallback
    $reportStatus = 'Draft';
    $isDraft = true;
    $hasPendingApproval = false;
}

if (!isSuperAdmin()) {
    // Spoke Admin:
    // Can edit ONLY if report is in Draft or Corrections Required.
    // Approved, Rejected, Submitted, Resubmitted are read-only.
    $isReadOnly = !in_array($reportStatus, ['Draft', 'Corrections Required'], true);
} else {
    // Super Admin / Hub Admin:
    // Approved and Rejected reports are read-only.
    // Pre-approval reports (Submitted, Resubmitted, Corrections Required, Draft) can be edited or reviewed.
    $isReadOnly = ($activeAction === 'view') || in_array($reportStatus, ['Approved', 'Rejected'], true);
}

$activeReport['approval_status']      = $reportStatus;
$activeReport['is_draft']             = $isDraft;
$activeReport['has_pending_approval'] = $hasPendingApproval;

$completionPercent = $reportMeta['completion_percent'] ?? calculateProgressReportCompletion($activeReport);
$lastSavedAt = $reportMeta['last_saved_at'] ?? ($activeReport['updated_at'] ?? ($activeReport['created_at'] ?? null));

// Selected ID arrays
$pubIds   = json_decode($activeReport['selected_publication_ids'] ?? '[]', true) ?: [];
$confIds  = json_decode($activeReport['selected_conference_ids'] ?? '[]', true) ?: [];
$webIds   = json_decode($activeReport['selected_webinar_ids'] ?? '[]', true) ?: [];
$intIds   = json_decode($activeReport['selected_internship_ids'] ?? '[]', true) ?: [];
$patIds   = json_decode($activeReport['selected_patent_ids'] ?? '[]', true) ?: [];
$wshopIds = json_decode($activeReport['selected_workshop_ids'] ?? '[]', true) ?: [];
$trainIds = json_decode($activeReport['selected_training_ids'] ?? '[]', true) ?: [];

// Checkboxes
$chkWshops   = isset($activeReport) ? !empty($activeReport['include_workshops']) : false;
$chkTraining = isset($activeReport) ? !empty($activeReport['include_training']) : false;
$chkInterns  = isset($activeReport) ? !empty($activeReport['include_interns']) : false;
$valInternsCount = (int)($activeReport['interns_trained_count'] ?? 0);

// Fetch ONLY explicitly selected full objects for rendering on main form
$selPubRows   = getKpiCategoryRecordsByIds($pdo, $reportPrefix, 'publications', $pubIds);
$selConfRows  = getKpiCategoryRecordsByIds($pdo, $reportPrefix, 'conferences', $confIds);
$selWebRows   = getKpiCategoryRecordsByIds($pdo, $reportPrefix, 'webinars', $webIds);
$selIntRows   = getKpiCategoryRecordsByIds($pdo, $reportPrefix, 'internships', $intIds);
$selPatRows   = getKpiCategoryRecordsByIds($pdo, $reportPrefix, 'patents', $patIds);
$selWshopRows = getKpiCategoryRecordsByIds($pdo, $reportPrefix, 'workshops', $wshopIds);
$selTrainRows = getKpiCategoryRecordsByIds($pdo, $reportPrefix, 'trainings', $trainIds);

// Fetch active attachment for this progress report
$activeAttachment = ($selectedReportId > 0) ? getProgressReportAttachment($pdo, $reportPrefix, $selectedReportId) : null;

$instituteFullName = getInstituteFullName($reportPrefix);

// ROLE-BASED STRICT THEME COLOR DEFINITION
$isSuper = isSuperAdmin();
$primaryThemeColor = $isSuper ? '#024283' : '#bc2121';
$btnThemeClass     = $isSuper ? 'btn-primary' : 'btn-theme-red';
?>
<?php include 'nav_header.php'; ?>
<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php include 'loader.php'; ?>

<style>
.btn-theme-red {
    background-color: #bc2121 !important;
    border-color: #bc2121 !important;
    color: #ffffff !important;
}
.btn-theme-red:hover, .btn-theme-red:focus {
    background-color: #a01b1b !important;
    border-color: #a01b1b !important;
    color: #ffffff !important;
}
.btn-outline-theme-red {
    border-color: #bc2121 !important;
    color: #bc2121 !important;
}
.btn-outline-theme-red:hover {
    background-color: #bc2121 !important;
    color: #ffffff !important;
}

/* ── SAVE DRAFT NOW (HEADER ALERT BUTTON) THEME STYLES ── */
#btnHeaderSaveDraft {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-weight: 600 !important;
    font-size: 0.825rem !important;
    padding: 0.45rem 1rem !important;
    border-radius: 6px !important;
    transition: all 0.2s ease !important;
    cursor: pointer !important;
    white-space: nowrap !important;
    text-decoration: none !important;
}

/* Spoke Admin theme (#bc2121 / btn-theme-red) */
#btnHeaderSaveDraft.btn-theme-red {
    background-color: #bc2121 !important;
    border: 1px solid #bc2121 !important;
    color: #ffffff !important;
    box-shadow: 0 2px 4px rgba(188, 33, 33, 0.2) !important;
}
#btnHeaderSaveDraft.btn-theme-red:hover,
#btnHeaderSaveDraft.btn-theme-red:focus {
    background-color: #a01b1b !important;
    border-color: #a01b1b !important;
    color: #ffffff !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 10px rgba(188, 33, 33, 0.35) !important;
}
#btnHeaderSaveDraft.btn-theme-red:active {
    background-color: #8c1414 !important;
    border-color: #8c1414 !important;
    color: #ffffff !important;
    transform: translateY(0) !important;
    box-shadow: 0 1px 3px rgba(188, 33, 33, 0.2) !important;
}
#btnHeaderSaveDraft.btn-theme-red:disabled,
#btnHeaderSaveDraft.btn-theme-red[disabled] {
    background-color: #bc2121 !important;
    border-color: #bc2121 !important;
    color: #ffffff !important;
    opacity: 0.65 !important;
    cursor: not-allowed !important;
    transform: none !important;
    box-shadow: none !important;
}

/* Hub Admin / Super Admin theme (#024283 / btn-primary) */
#btnHeaderSaveDraft.btn-primary {
    background-color: #024283 !important;
    border: 1px solid #024283 !important;
    color: #ffffff !important;
    box-shadow: 0 2px 4px rgba(2, 66, 131, 0.2) !important;
}
#btnHeaderSaveDraft.btn-primary:hover,
#btnHeaderSaveDraft.btn-primary:focus {
    background-color: #0856a4 !important;
    border-color: #0856a4 !important;
    color: #ffffff !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 10px rgba(2, 66, 131, 0.35) !important;
}
#btnHeaderSaveDraft.btn-primary:active {
    background-color: #012d5a !important;
    border-color: #012d5a !important;
    color: #ffffff !important;
    transform: translateY(0) !important;
    box-shadow: 0 1px 3px rgba(2, 66, 131, 0.2) !important;
}
#btnHeaderSaveDraft.btn-primary:disabled,
#btnHeaderSaveDraft.btn-primary[disabled] {
    background-color: #024283 !important;
    border-color: #024283 !important;
    color: #ffffff !important;
    opacity: 0.65 !important;
    cursor: not-allowed !important;
    transform: none !important;
    box-shadow: none !important;
}

#btnHeaderSaveDraft i {
    color: #ffffff !important;
    font-size: 0.85rem !important;
    margin-right: 0.35rem !important;
}
/* ── TECHNOLOGY READINESS LEVELS (TRL) COMPONENT STYLES ── */
.badge-trl-tag {
    font-size: 11px !important;
    font-weight: 700 !important;
    padding: 3px 8px !important;
    border-radius: 20px !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 4px !important;
}
body.theme-super-admin .badge-trl-tag {
    background-color: #e0f2fe !important;
    color: #024283 !important;
    border: 1px solid #bae6fd !important;
}
body.theme-admin .badge-trl-tag {
    background-color: #fee2e2 !important;
    color: #bc2121 !important;
    border: 1px solid #fecaca !important;
}

.progress-report-card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #ffffff;
    overflow: hidden;
}
.kpi-row-header {
    background-color: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
/* ── EQUAL SIZE MINIMAL KPI SELECTION BUTTONS ── */
.btn-kpi-select,
button.btn-kpi-select {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    min-width: 175px !important;
    width: 175px !important;
    height: 38px !important;
    padding: 0 14px !important;
    font-size: 0.825rem !important;
    font-weight: 600 !important;
    letter-spacing: 0.01em !important;
    border-radius: 8px !important;
    white-space: nowrap !important;
    text-align: center !important;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
    background-color: #0856a4 !important;
    border: 1px solid #0856a4 !important;
    color: #ffffff !important;
    box-shadow: 0 2px 4px rgba(8, 86, 164, 0.2) !important;
}
.btn-kpi-select:hover,
button.btn-kpi-select:hover {
    background-color: #064380 !important;
    border-color: #064380 !important;
    color: #ffffff !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 10px rgba(8, 86, 164, 0.35) !important;
}
.btn-kpi-select i {
    margin-right: 8px !important;
    font-size: 0.8rem !important;
    display: inline-block !important;
}

/* ── EXPERT UI DESIGN SYSTEM FOR KPI SELECTION MODAL ── */
#kpiSelectionModal .modal-content {
    border: none !important;
    border-radius: 16px !important;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25) !important;
    overflow: hidden !important;
    background-color: #FFFFFF !important;
}

#kpiSelectionModal .modal-header {
    background: #bc2121 !important;
    padding: 1.25rem 1.5rem !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
}

#kpiSelectionModal .modal-title {
    font-size: 1.15rem !important;
    font-weight: 700 !important;
    letter-spacing: -0.01em !important;
    color: #FFFFFF !important;
    display: flex !important;
    align-items: center !important;
    gap: 0.5rem !important;
}

#kpiSelectionModal .btn-close {
    filter: brightness(0) invert(1) !important;
    opacity: 0.8 !important;
    transition: opacity 0.15s ease !important;
}

#kpiSelectionModal .btn-close:hover {
    opacity: 1 !important;
}

#kpiSelectionModal .kpi-search-group {
    border-radius: 10px !important;
    overflow: hidden !important;
    border: 1.5px solid #CBD5E1 !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04) !important;
    transition: all 0.2s ease-in-out !important;
    background-color: #FFFFFF !important;
}

#kpiSelectionModal .kpi-search-group:focus-within {
    border-color: #bc2121 !important;
    box-shadow: 0 0 0 3px rgba(188, 33, 33, 0.15) !important;
}

#kpiSelectionModal #kpiSearchInput {
    border: none !important;
    box-shadow: none !important;
    font-size: 0.925rem !important;
    color: #0F172A !important;
    background-color: #FFFFFF !important;
    padding: 0.65rem 1rem !important;
}

#kpiSelectionModal #kpiSearchInput::placeholder {
    color: #94A3B8 !important;
}

#kpiSelectionModal .kpi-search-btn {
    background-color: #bc2121 !important;
    border: none !important;
    color: #FFFFFF !important;
    font-weight: 600 !important;
    padding: 0.65rem 1.4rem !important;
    font-size: 0.875rem !important;
    transition: background-color 0.15s ease-in-out !important;
}

#kpiSelectionModal .kpi-search-btn:hover {
    background-color: #9f1a1a !important;
    color: #FFFFFF !important;
}

/* SEARCH ICON COLOR CONTROL */
#kpiSelectionModal i.fa-search,
#kpiSelectionModal .empty-search-icon {
    color: #bc2121 !important;
}

#kpiSelectionModal .kpi-candidate-item {
    border: 1px solid #E2E8F0 !important;
    border-radius: 10px !important;
    margin-bottom: 8px !important;
    padding: 0.9rem 1.1rem !important;
    background-color: #FFFFFF !important;
    transition: all 0.15s ease-in-out !important;
    cursor: pointer !important;
    user-select: none !important;
}

#kpiSelectionModal .kpi-candidate-item:hover {
    background-color: #F8FAFC !important;
    border-color: #CBD5E1 !important;
}

#kpiSelectionModal .kpi-candidate-item.is-selected {
    background-color: #FEF2F2 !important;
    border-color: #FCA5A5 !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05) !important;
}

#kpiSelectionModal .modal-kpi-checkbox {
    width: 1.15rem !important;
    height: 1.15rem !important;
    margin-top: 0.15rem !important;
    cursor: pointer !important;
    accent-color: #bc2121 !important;
}

#kpiSelectionModal .task-badge-pill {
    background-color: #F1F5F9 !important;
    color: #334155 !important;
    border: 1px solid #CBD5E1 !important;
    font-weight: 600 !important;
    font-size: 0.725rem !important;
    padding: 0.2rem 0.55rem !important;
    border-radius: 6px !important;
}

#kpiSelectionModal #kpiSelectedCountBadge {
    font-size: 0.825rem !important;
    font-weight: 600 !important;
    padding: 0.5rem 1rem !important;
    border-radius: 20px !important;
    letter-spacing: 0.01em !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 0.4rem !important;
    transition: all 0.2s ease-in-out !important;
}

#kpiSelectionModal #kpiSelectedCountBadge.badge-zero {
    background-color: #F1F5F9 !important;
    color: #64748B !important;
    border: 1px solid #E2E8F0 !important;
}

#kpiSelectionModal #kpiSelectedCountBadge.badge-active {
    background-color: #FEE2E2 !important;
    color: #bc2121 !important;
    border: 1px solid #FCA5A5 !important;
    font-weight: 700 !important;
}

#kpiSelectionModal .modal-footer {
    padding: 1rem 1.5rem !important;
    background-color: #F8FAFC !important;
    border-top: 1px solid #E2E8F0 !important;
}

#kpiSelectionModal .btn-kpi-cancel,
#kpiSelectionModal button.btn-kpi-cancel {
    background-color: #FFFFFF !important;
    color: #475569 !important;
    border: 1.5px solid #CBD5E1 !important;
    font-weight: 600 !important;
    padding: 0.55rem 1.35rem !important;
    border-radius: 8px !important;
    font-size: 0.875rem !important;
    transition: all 0.15s ease-in-out !important;
}

#kpiSelectionModal .btn-kpi-cancel:hover,
#kpiSelectionModal button.btn-kpi-cancel:hover {
    background-color: #F1F5F9 !important;
    color: #0F172A !important;
    border-color: #94A3B8 !important;
}

#kpiSelectionModal .btn-kpi-confirm,
#kpiSelectionModal button.btn-kpi-confirm {
    background-color: #bc2121 !important;
    color: #FFFFFF !important;
    border: none !important;
    font-weight: 600 !important;
    padding: 0.55rem 1.5rem !important;
    border-radius: 8px !important;
    font-size: 0.875rem !important;
    box-shadow: 0 2px 4px rgba(188, 33, 33, 0.25) !important;
    transition: all 0.15s ease-in-out !important;
}

#kpiSelectionModal .btn-kpi-confirm:hover,
#kpiSelectionModal button.btn-kpi-confirm:hover {
    background-color: #9f1a1a !important;
    color: #FFFFFF !important;
    box-shadow: 0 4px 10px rgba(188, 33, 33, 0.35) !important;
}

/* ── BOTTOM ACTION BUTTONS ── */
.btn-action-draft {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 42px !important;
    min-width: 150px !important;
    padding: 0 22px !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    background: #ffffff !important;
    color: #475569 !important;
    border: 1.5px solid #cbd5e1 !important;
    border-radius: 8px !important;
    transition: all 0.2s ease !important;
}
.btn-action-draft:hover {
    background: #f8fafc !important;
    color: #0f172a !important;
    border-color: #94a3b8 !important;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08) !important;
}
.btn-action-submit {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 42px !important;
    min-width: 190px !important;
    padding: 0 22px !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    background: #09BD3C !important;
    color: #ffffff !important;
    border: 1.5px solid #09BD3C !important;
    border-radius: 8px !important;
    box-shadow: 0 4px 12px rgba(9, 189, 60, 0.25) !important;
    transition: all 0.2s ease !important;
}
.btn-action-submit:hover {
    background: #07a033 !important;
    border-color: #07a033 !important;
    color: #ffffff !important;
    box-shadow: 0 6px 16px rgba(9, 189, 60, 0.35) !important;
    transform: translateY(-1px) !important;
}
.btn-action-save-super {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 42px !important;
    min-width: 155px !important;
    padding: 0 20px !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    background: #024283 !important;
    color: #ffffff !important;
    border: 1.5px solid #024283 !important;
    border-radius: 8px !important;
    box-shadow: 0 4px 12px rgba(2, 66, 131, 0.22) !important;
    transition: all 0.2s ease !important;
}
.btn-action-save-super:hover {
    background: #0856a4 !important;
    border-color: #0856a4 !important;
    color: #ffffff !important;
    box-shadow: 0 6px 16px rgba(8, 86, 164, 0.32) !important;
    transform: translateY(-1px) !important;
}
.btn-action-approve-super {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 42px !important;
    min-width: 140px !important;
    padding: 0 20px !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    background: #09BD3C !important;
    color: #ffffff !important;
    border: 1.5px solid #09BD3C !important;
    border-radius: 8px !important;
    box-shadow: 0 4px 12px rgba(9, 189, 60, 0.22) !important;
    transition: all 0.2s ease !important;
}
.btn-action-approve-super:hover {
    background: #07a033 !important;
    border-color: #07a033 !important;
    color: #ffffff !important;
    box-shadow: 0 6px 16px rgba(9, 189, 60, 0.32) !important;
    transform: translateY(-1px) !important;
}
.btn-action-reject-super {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 42px !important;
    min-width: 140px !important;
    padding: 0 20px !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    background: #bc2121 !important;
    color: #ffffff !important;
    border: 1.5px solid #bc2121 !important;
    border-radius: 8px !important;
    box-shadow: 0 4px 12px rgba(188, 33, 33, 0.22) !important;
    transition: all 0.2s ease !important;
}
.btn-action-reject-super:hover {
    background: #a01b1b !important;
    border-color: #a01b1b !important;
    color: #ffffff !important;
    box-shadow: 0 6px 16px rgba(160, 27, 27, 0.32) !important;
    transform: translateY(-1px) !important;
}
.btn-action-corrections-super {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 42px !important;
    min-width: 175px !important;
    padding: 0 18px !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    background: #d97706 !important;
    color: #ffffff !important;
    border: 1.5px solid #d97706 !important;
    border-radius: 8px !important;
    box-shadow: 0 4px 12px rgba(217, 119, 6, 0.22) !important;
    transition: all 0.2s ease !important;
}
.btn-action-corrections-super:hover {
    background: #b45309 !important;
    border-color: #b45309 !important;
    color: #ffffff !important;
    box-shadow: 0 6px 16px rgba(217, 119, 6, 0.32) !important;
    transform: translateY(-1px) !important;
}
.badge-corrections-tag {
    background-color: #fef3c7 !important;
    color: #92400e !important;
    font-size: 10px !important;
    font-weight: 700 !important;
    border: 1px solid #fde68a !important;
    border-radius: 6px !important;
    padding: 4px 8px !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 4px !important;
}
.btn-action-super {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 42px !important;
    min-width: 140px !important;
    padding: 0 20px !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    border-radius: 8px !important;
    transition: all 0.2s ease !important;
}

/* Approval Logs Action Button - Approved Green (#15803d) */
.btn-action-logs,
a.btn-action-logs {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 42px !important;
    min-width: 140px !important;
    padding: 0 20px !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    background-color: #15803d !important;
    color: #ffffff !important;
    border: 1.5px solid #15803d !important;
    border-radius: 8px !important;
    box-shadow: 0 4px 12px rgba(21, 128, 61, 0.22) !important;
    transition: all 0.2s ease !important;
    text-decoration: none !important;
}
.btn-action-logs:hover,
a.btn-action-logs:hover {
    background-color: #166534 !important;
    border-color: #166534 !important;
    color: #ffffff !important;
    box-shadow: 0 6px 16px rgba(21, 128, 61, 0.32) !important;
    transform: translateY(-1px) !important;
}

.btn-action-logs-header {
    background-color: #15803d !important;
    border: 1px solid #15803d !important;
    color: #ffffff !important;
}
.btn-action-logs-header:hover {
    background-color: #166534 !important;
    border-color: #166534 !important;
    color: #ffffff !important;
}

/* Remove Button - Reusing Rejection Button Tokens (#bc2121 / #a01b1b) */
.btn-remove-kpi,
button.btn-remove-kpi {
    background-color: #bc2121 !important;
    border: 1.5px solid #bc2121 !important;
    color: #ffffff !important;
    font-weight: 600 !important;
    font-size: 0.75rem !important;
    border-radius: 6px !important;
    padding: 0.25rem 0.65rem !important;
    box-shadow: 0 2px 4px rgba(188, 33, 33, 0.22) !important;
    transition: all 0.2s ease !important;
}
.btn-remove-kpi:hover,
button.btn-remove-kpi:hover {
    background-color: #a01b1b !important;
    border-color: #a01b1b !important;
    color: #ffffff !important;
    box-shadow: 0 4px 8px rgba(188, 33, 33, 0.32) !important;
    transform: translateY(-1px) !important;
}

/* Progress Report Details Header Back Arrow Navigation */
.btn-header-back,
a.btn-header-back {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 32px !important;
    height: 32px !important;
    border-radius: 6px !important;
    color: #ffffff !important;
    background: rgba(255, 255, 255, 0.15) !important;
    border: 1px solid rgba(255, 255, 255, 0.3) !important;
    text-decoration: none !important;
    transition: all 0.2s ease !important;
    cursor: pointer !important;
    font-size: 0.95rem !important;
    line-height: 1 !important;
    flex-shrink: 0 !important;
}
.btn-header-back:hover,
a.btn-header-back:hover {
    background: rgba(255, 255, 255, 0.28) !important;
    border-color: rgba(255, 255, 255, 0.5) !important;
    color: #ffffff !important;
    transform: translateX(-2px) !important;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15) !important;
}
.btn-header-back:focus,
a.btn-header-back:focus {
    outline: none !important;
    box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.5) !important;
}

/* ── WEBINARS REFERENCE DESIGN SYSTEM FOR PROGRESS REPORTS ── */
.registry-card {
    border-radius: 6px !important;
    border: 1px solid #e2e8f0 !important;
    background: #ffffff !important;
    overflow: hidden !important;
}

.registry-card-header {
    background-color: #ffffff !important;
    border-bottom: 1px solid #f1f5f9 !important;
    padding: 14px 20px !important;
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    flex-wrap: wrap !important;
    gap: 8px !important;
}

.registry-card-title {
    color: #bc2121 !important;
    font-weight: 700 !important;
    font-size: 15px !important;
    margin-bottom: 0 !important;
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    text-transform: uppercase !important;
}

.btn-add-green {
    background-color: #00c853 !important;
    border-color: #00c853 !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    font-size: 12.5px !important;
    padding: 6px 16px !important;
    border-radius: 4px !important;
    box-shadow: 0 2px 4px rgba(0, 200, 83, 0.25) !important;
    transition: all 0.2s ease !important;
    text-decoration: none !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
}
.btn-add-green:hover {
    background-color: #00a843 !important;
    border-color: #00a843 !important;
    color: #ffffff !important;
}

/* ── Hub Admin & Spoke Admin Typography & Readability Enhancements ── */

/* 1. Progress Reports Registry View */
body.theme-super-admin .registry-card .report-main-title,
body.theme-admin .registry-card .report-main-title {
    font-size: 16.5px !important;
    font-weight: 700 !important;
    color: #212121 !important;
    line-height: 1.45 !important;
    margin-bottom: 6px !important;
}

body.theme-super-admin .registry-card .registry-meta-text,
body.theme-admin .registry-card .registry-meta-text {
    font-size: 16px !important;
    font-weight: 600 !important;
    color: #212121 !important;
}

body.theme-super-admin .registry-card .registry-sub-label,
body.theme-admin .registry-card .registry-sub-label {
    font-size: 14.5px !important;
    font-weight: 500 !important;
    color: #424242 !important;
    margin-top: 3px !important;
}

body.theme-super-admin .registry-card .sub-link-pill,
body.theme-admin .registry-card .sub-link-pill {
    font-size: 13.5px !important;
    font-weight: 600 !important;
    color: #034f75 !important;
    background-color: #e0f2fe !important;
    border-color: #bae6fd !important;
    padding: 3px 10px !important;
}

body.theme-super-admin .registry-card .badge-inst-tag,
body.theme-admin .registry-card .badge-inst-tag {
    font-size: 12px !important;
    font-weight: 700 !important;
    color: #0369a1 !important;
    background-color: #e0f2fe !important;
    border: 1px solid #bae6fd !important;
    padding: 4px 8px !important;
}

body.theme-super-admin .registry-card .table thead th,
body.theme-admin .registry-card .table thead th {
    font-size: 13px !important;
    letter-spacing: 0.5px !important;
}

body.theme-super-admin .registry-card .table tbody td,
body.theme-admin .registry-card .table tbody td {
    font-size: 15px !important;
    color: #212121 !important;
}

body.theme-super-admin .registry-card .text-muted,
body.theme-admin .registry-card .text-muted {
    font-size: 14.5px !important;
    color: #424242 !important;
}

/* 2. Manage / New Report Form View */
body.theme-super-admin .progress-report-card .form-label,
body.theme-super-admin .progress-report-card .form-check-label,
body.theme-admin .progress-report-card .form-label,
body.theme-admin .progress-report-card .form-check-label {
    font-size: 15px !important;
    font-weight: 600 !important;
    color: #212121 !important;
}

body.theme-super-admin .progress-report-card .form-control,
body.theme-admin .progress-report-card .form-control {
    font-size: 15px !important;
    color: #212121 !important;
}

body.theme-super-admin .progress-report-card textarea.form-control,
body.theme-admin .progress-report-card textarea.form-control {
    font-size: 15px !important;
    color: #212121 !important;
    line-height: 1.5 !important;
}

body.theme-super-admin .progress-report-card h5,
body.theme-admin .progress-report-card h5 {
    font-size: 15.5px !important;
    font-weight: 700 !important;
    color: #212121 !important;
}

body.theme-super-admin .progress-report-card small.text-muted,
body.theme-super-admin .progress-report-card .text-muted,
body.theme-admin .progress-report-card small.text-muted,
body.theme-admin .progress-report-card .text-muted {
    font-size: 13.5px !important;
    color: #424242 !important;
}

body.theme-super-admin .progress-report-card .list-group-item .font-weight-bold.text-dark,
body.theme-admin .progress-report-card .list-group-item .font-weight-bold.text-dark {
    font-size: 15px !important;
    color: #212121 !important;
}

body.theme-super-admin .progress-report-card .list-group-item .text-muted,
body.theme-admin .progress-report-card .list-group-item .text-muted {
    font-size: 13.5px !important;
    color: #424242 !important;
}

/* 3. Approval Logs View & Modals */
body.theme-super-admin .approval-logs-card strong.text-dark,
body.theme-super-admin .approval-logs-summary strong.text-dark,
body.theme-admin .approval-logs-card strong.text-dark,
body.theme-admin .approval-logs-summary strong.text-dark {
    font-size: 16.5px !important;
    color: #212121 !important;
}

body.theme-super-admin .approval-logs-summary small.text-muted,
body.theme-super-admin .approval-logs-card small.text-muted,
body.theme-admin .approval-logs-summary small.text-muted,
body.theme-admin .approval-logs-card small.text-muted {
    font-size: 13px !important;
    color: #424242 !important;
}

body.theme-super-admin .approval-logs-summary div,
body.theme-admin .approval-logs-summary div {
    font-size: 15px !important;
    color: #212121 !important;
}

body.theme-super-admin .approval-logs-card .table thead th,
body.theme-super-admin #reportApprovalHistoryModal .table thead th,
body.theme-admin .approval-logs-card .table thead th,
body.theme-admin #reportApprovalHistoryModal .table thead th {
    font-size: 13.5px !important;
    font-weight: 700 !important;
    color: #212121 !important;
}

body.theme-super-admin .approval-logs-card .table tbody td,
body.theme-super-admin #reportApprovalHistoryModal .table tbody td,
body.theme-admin .approval-logs-card .table tbody td,
body.theme-admin #reportApprovalHistoryModal .table tbody td {
    font-size: 14.5px !important;
    color: #212121 !important;
}

body.theme-super-admin .approval-logs-card .table tbody td small.text-muted,
body.theme-super-admin #reportApprovalHistoryModal .table tbody td small.text-muted,
body.theme-admin .approval-logs-card .table tbody td small.text-muted,
body.theme-admin #reportApprovalHistoryModal .table tbody td small.text-muted {
    font-size: 13px !important;
    color: #424242 !important;
}

body.theme-super-admin .approval-logs-card .table tbody td strong,
body.theme-super-admin #reportApprovalHistoryModal .table tbody td strong,
body.theme-admin .approval-logs-card .table tbody td strong,
body.theme-admin #reportApprovalHistoryModal .table tbody td strong {
    color: #212121 !important;
}

body.theme-super-admin #kpiSelectionModal .kpi-candidate-item .text-dark,
body.theme-admin #kpiSelectionModal .kpi-candidate-item .text-dark {
    font-size: 15px !important;
    color: #212121 !important;
}

body.theme-super-admin #kpiSelectionModal .kpi-candidate-item .text-muted,
body.theme-admin #kpiSelectionModal .kpi-candidate-item .text-muted {
    font-size: 13.5px !important;
    color: #424242 !important;
}

body.theme-super-admin #kpiSelectionModal .task-badge-pill,
body.theme-admin #kpiSelectionModal .task-badge-pill {
    font-size: 12.5px !important;
}

body.theme-super-admin #reportDiffModal table th,
body.theme-super-admin #reportDiffModal table td,
body.theme-admin #reportDiffModal table th,
body.theme-admin #reportDiffModal table td {
    font-size: 14px !important;
    color: #212121 !important;
}



/* Red Table Header */
.registry-card .table thead th {
    background-color: #bc2121 !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    font-size: 12px !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
    padding: 12px 16px !important;
    border: none !important;
    vertical-align: middle !important;
}

.registry-card .table tbody td {
    padding: 14px 16px !important;
    border-bottom: 1px solid #edf2f7 !important;
    vertical-align: middle !important;
    font-size: 13.5px !important;
}

/* Serial Number Red Circle Badge */
.index-badge-circle {
    width: 26px !important;
    height: 26px !important;
    border-radius: 50% !important;
    background-color: #bc2121 !important;
    color: #ffffff !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-weight: 700 !important;
    font-size: 11px !important;
    box-shadow: 0 2px 4px rgba(188, 33, 33, 0.25) !important;
}

/* Details Section Tags */
.badge-inst-tag {
    background-color: #e0f2fe !important;
    color: #0369a1 !important;
    font-size: 10px !important;
    font-weight: 700 !important;
    border: 1px solid #bae6fd !important;
    border-radius: 6px !important;
    padding: 4px 8px !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 4px !important;
}

.badge-approved-tag {
    background-color: #dcfce7 !important;
    color: #15803d !important;
    font-size: 10px !important;
    font-weight: 700 !important;
    border: 1px solid #bbf7d0 !important;
    border-radius: 6px !important;
    padding: 4px 8px !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 4px !important;
}

.badge-pending-tag {
    background-color: #fef3c7 !important;
    color: #b45309 !important;
    font-size: 10px !important;
    font-weight: 700 !important;
    border: 1px solid #fde68a !important;
    border-radius: 6px !important;
    padding: 4px 8px !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 4px !important;
}

.badge-in-progress-tag {
    background-color: #f59e0b !important;
    color: #ffffff !important;
    font-size: 10px !important;
    font-weight: 700 !important;
    border: 1px solid #d97706 !important;
    border-radius: 6px !important;
    padding: 4px 8px !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 4px !important;
}

/* Hub Admin & Spoke Admin In Progress Status Badge Text Color: Pure White (#ffffff) on Yellow/Orange Background */
body.theme-super-admin .badge-status-in-progress,
body.theme-super-admin .badge-in-progress,
body.theme-super-admin .badge-in-progress-tag,
body.theme-super-admin .badge.badge-in-progress,
body.theme-admin .badge-status-in-progress,
body.theme-admin .badge-in-progress,
body.theme-admin .badge-in-progress-tag,
body.theme-admin .badge.badge-in-progress,
.badge-status-in-progress,
.badge-in-progress,
.badge-in-progress-tag {
    color: #ffffff !important;
}

.badge-rejected-tag {
    background-color: #fee2e2 !important;
    color: #b91c1c !important;
    font-size: 10px !important;
    font-weight: 700 !important;
    border: 1px solid #fca5a5 !important;
    border-radius: 6px !important;
    padding: 4px 8px !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 4px !important;
}

.report-main-title {
    font-size: 14px !important;
    font-weight: 700 !important;
    color: #0f172a !important;
    line-height: 1.4 !important;
    margin-bottom: 6px !important;
}

.sub-link-pill {
    background-color: #e0f2fe !important;
    color: #0284c7 !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    padding: 3px 10px !important;
    border-radius: 6px !important;
    text-decoration: none !important;
    border: 1px solid #bae6fd !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 5px !important;
}

/* Secondary & Meta Info Text */
.registry-meta-text {
    font-size: 13.5px !important;
    font-weight: 600 !important;
    color: #111827 !important;
    display: block !important;
}

.registry-sub-label {
    font-size: 12px !important;
    color: #6b7280 !important;
    display: block !important;
    margin-top: 2px !important;
}

/* Status Solid Green Badge */
.badge-pub-solid {
    color: #ffffff !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    padding: 5px 12px !important;
    border-radius: 4px !important;
    display: inline-block !important;
}

/* Square Icon Action Buttons */
.btn-action-compact {
    width: 32px !important;
    height: 32px !important;
    padding: 0 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    border-radius: 6px !important;
    font-size: 13px !important;
    border: none !important;
    transition: transform 0.15s ease !important;
    text-decoration: none !important;
}
.btn-action-compact:hover {
    transform: translateY(-1px) !important;
}

.btn-action-blue {
    background-color: #0256af !important;
    color: #ffffff !important;
}
.btn-action-edit-yellow {
    background-color: #eab308 !important;
    color: #ffffff !important;
}
.btn-action-delete-red {
    background-color: #dc2626 !important;
    color: #ffffff !important;
}
.btn-action-delete-red:hover {
    background-color: #b91c1c !important;
    color: #ffffff !important;
}
.btn-action-logs-green {
    background-color: #15803d !important;
    color: #ffffff !important;
}
.btn-action-logs-green:hover {
    background-color: #166534 !important;
    color: #ffffff !important;
}
</style>

<div id="main-wrapper">
    <div class="content-body default-height">
        <div class="container-fluid">
            <?php include 'institute_banner.php'; ?>

            <!-- Notifications -->
            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <strong>Success:</strong> <?= htmlspecialchars($success_msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i> <strong>Error:</strong> <?= htmlspecialchars($error_msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- MODE A — REGISTRY PAGE VIEW -->
            <?php if ($activeAction === 'registry'): ?>
            <div class="card registry-card shadow-sm mb-4">
                <div class="registry-card-header">
                    <h4 class="registry-card-title">
                        <i class="fa-solid fa-list-check"></i> PROGRESS REPORTS REGISTRY (<?= strtoupper($prefix) ?>)
                    </h4>
                    <a href="<?= buildNavUrl('progress_reports.php?action=new') ?>" class="btn-add-green">
                        <i class="fa fa-plus"></i> New Progress Report
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 50px; text-align: center;">S.NO</th>
                                    <th>PROGRESS REPORT DETAILS</th>
                                    <th>PI / CO-PI</th>
                                    <th>WORK PACKAGE</th>
                                    <th style="text-align: center; width: 140px;">TRL</th>
                                    <th style="text-align: center;">STATUS</th>
                                    <th style="text-align: center;">ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($allReports)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4" style="font-size: 13px;">No progress report records tracked yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($allReports as $idx => $rep): 
                                        $rowPrefix  = $rep['institute_prefix'] ?? ($prefix !== 'all' ? $prefix : 'uoh');
                                        $isDraftRow = !empty($rep['is_draft']) && $rep['approval_status'] !== 'Approved' && empty($rep['has_pending_approval']);
                                        $rowComp    = (int)($rep['completion_percent'] ?? 0);
                                        $rowSavedAt = !empty($rep['last_saved_at']) ? $rep['last_saved_at'] : (!empty($rep['updated_at']) ? $rep['updated_at'] : $rep['created_at']);
                                    ?>
                                        <tr>
                                            <td style="text-align: center; vertical-align: middle;">
                                                <span class="index-badge-circle"><?= $idx + 1 ?></span>
                                            </td>
                                            <td style="vertical-align: middle; padding: 12px 16px;">
                                                <!-- Header Badge Pill Row -->
                                                <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                                                    <span class="badge-inst-tag">
                                                        <i class="fa-solid fa-building me-1" style="font-size: 9px;"></i><?= strtoupper($rowPrefix) ?>
                                                    </span>
                                                    <?php if ($rep['approval_status'] === 'Approved'): ?>
                                                        <span class="badge-approved-tag"><i class="fa-solid fa-circle-check me-1"></i>Approved</span>
                                                    <?php elseif ($rep['approval_status'] === 'Rejected'): ?>
                                                        <span class="badge-rejected-tag"><i class="fa-solid fa-circle-xmark me-1"></i>Rejected</span>
                                                    <?php elseif ($rep['approval_status'] === 'Corrections Required'): ?>
                                                        <span class="badge-corrections-tag"><i class="fa-solid fa-triangle-exclamation me-1" style="color: #d97706;"></i>Corrections Required</span>
                                                    <?php elseif ($rep['approval_status'] === 'Resubmitted'): ?>
                                                        <span class="badge-in-progress-tag" style="background-color: #f59e0b !important; color: #ffffff !important;"><i class="fa-solid fa-arrows-rotate me-1"></i>Resubmitted</span>
                                                    <?php elseif ($isDraftRow || $rep['approval_status'] === 'Draft'): ?>
                                                        <span class="badge-draft-tag" style="background-color: #f1f5f9; color: #475569; font-size: 10px; font-weight: 700; border: 1px solid #cbd5e1; border-radius: 6px; padding: 4px 8px; display: inline-flex; align-items: center; gap: 4px;"><i class="fa-solid fa-file-pen me-1"></i>Draft (<?= $rowComp ?>%)</span>
                                                    <?php elseif ($isSuper): ?>
                                                        <span class="badge-in-progress-tag" style="background-color: #f59e0b !important; color: #ffffff !important;"><i class="fa-solid fa-clock me-1"></i>In Progress</span>
                                                    <?php else: ?>
                                                        <span class="badge-pending-tag"><i class="fa-solid fa-clock me-1"></i>Pending Approval</span>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Project Title -->
                                                <h6 class="report-main-title">
                                                    <?= htmlspecialchars($rep['project_title'] ?: ('Draft Progress Report #' . $rep['id'])) ?>
                                                </h6>

                                                <!-- Task Sub Link Pill -->
                                                <?php if (!empty($rep['task_no'])): ?>
                                                    <div class="mt-1">
                                                        <span class="sub-link-pill">
                                                            <i class="fa fa-tasks"></i> Task <?= htmlspecialchars($rep['task_no']) ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if ($isDraftRow): ?>
                                                    <div class="d-flex align-items-center flex-wrap gap-2 mt-2">
                                                        <div class="d-flex align-items-center gap-1.5" style="min-width: 130px;">
                                                            <div class="progress flex-grow-1" style="height: 5px; width: 75px; background-color: #e2e8f0; border-radius: 3px;">
                                                                <div class="progress-bar" style="width: <?= $rowComp ?>%; background-color: #64748b; border-radius: 3px;" role="progressbar"></div>
                                                            </div>
                                                            <span class="text-muted font-weight-bold" style="font-size: 11px;"><?= $rowComp ?>%</span>
                                                        </div>
                                                        <span class="text-muted" style="font-size: 11.5px;">
                                                            <i class="fas fa-clock me-1"></i> Saved <?= !empty($rowSavedAt) ? date('d M Y, h:i A', strtotime($rowSavedAt)) : 'Recently' ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="vertical-align: middle;">
                                                <span class="registry-meta-text">
                                                    <?= htmlspecialchars($rep['pi_name'] ?: 'N/A') ?>
                                                </span>
                                                <?php if (!empty($rep['co_pi_name'])): ?>
                                                    <span class="registry-sub-label">
                                                        Co-PI: <?= htmlspecialchars($rep['co_pi_name']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="vertical-align: middle;">
                                                <span class="registry-meta-text" style="font-size: 13px;">
                                                    <?= htmlspecialchars($rep['work_package_no'] ?: '—') ?>
                                                </span>
                                            </td>
                                            <td style="text-align: center; vertical-align: middle;">
                                                <?php
                                                $rowTrlLvl = (isset($rep['trl_level']) && $rep['trl_level'] !== null && $rep['trl_level'] !== '') ? (int)$rep['trl_level'] : null;
                                                $rowTrlNotes = $rep['trl_notes'] ?? $rep['training_narrative'] ?? $rep['workshops_narrative'] ?? '';
                                                $rowTrlInfo = $rowTrlLvl ? getTrlInfo($rowTrlLvl) : null;
                                                ?>
                                                <?php if (!empty($rowTrlNotes)): ?>
                                                    <span class="badge-trl-tag" title="<?= htmlspecialchars(mb_strimwidth($rowTrlNotes, 0, 150, '...')) ?>">
                                                        <i class="fas fa-layer-group"></i> TRL Described
                                                    </span>
                                                <?php elseif ($rowTrlInfo): ?>
                                                    <span class="badge-trl-tag" title="<?= htmlspecialchars($rowTrlInfo['title']) ?> (<?= htmlspecialchars($rowTrlInfo['stage']) ?>)">
                                                        <i class="fas fa-layer-group"></i> TRL <?= $rowTrlInfo['level'] ?>
                                                    </span>
                                                    <div class="text-muted text-truncate mx-auto mt-1" style="font-size: 10px; max-width: 135px;" title="<?= htmlspecialchars($rowTrlInfo['title']) ?>">
                                                        <?= htmlspecialchars($rowTrlInfo['title']) ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted" style="font-size: 12px;">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="text-align: center; vertical-align: middle;">
                                                <?php if ($rep['approval_status'] === 'Approved'): ?>
                                                    <span class="badge-pub-solid" style="background-color: #00c853 !important;">Approved</span>
                                                <?php elseif ($rep['approval_status'] === 'Rejected'): ?>
                                                    <span class="badge-pub-solid" style="background-color: #dc2626 !important;">Rejected</span>
                                                <?php elseif ($rep['approval_status'] === 'Corrections Required'): ?>
                                                    <span class="badge-pub-solid" style="background-color: #d97706 !important;">Corrections Required</span>
                                                <?php elseif ($rep['approval_status'] === 'Resubmitted'): ?>
                                                    <span class="badge-pub-solid badge-status-in-progress" style="background-color: #f59e0b !important; color: #ffffff !important;">Resubmitted</span>
                                                <?php elseif ($isDraftRow || $rep['approval_status'] === 'Draft'): ?>
                                                    <span class="badge-pub-solid" style="background-color: #64748b !important;">Draft (<?= $rowComp ?>%)</span>
                                                <?php elseif ($isSuper): ?>
                                                    <span class="badge-pub-solid badge-status-in-progress" style="background-color: #f59e0b !important; color: #ffffff !important;">In Progress</span>
                                                <?php else: ?>
                                                    <span class="badge-pub-solid" style="background-color: #f59e0b !important;">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="text-align: center; vertical-align: middle; white-space: nowrap;">
                                                <div class="d-flex justify-content-center align-items-center gap-1.5 flex-wrap">
                                                    <?php if (isSuperAdmin() && $rep['approval_status'] === 'Approved'): ?>
                                                        <a href="<?= buildNavUrl('export_progress_report_pdf.php?id=' . $rep['id'] . '&prefix=' . $rowPrefix) ?>" target="_blank" class="btn btn-action-compact btn-action-blue" title="Export PDF">
                                                            <i class="fa fa-file-pdf"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php
                                                    $isEligibleDraftRow = !empty($rep['is_draft']) 
                                                        && (int)$rep['is_draft'] === 1 
                                                        && $rep['approval_status'] === 'Draft' 
                                                        && empty($rep['has_pending_approval']);
                                                    $canDeleteThisDraft = $isEligibleDraftRow && canEditInstitute($rowPrefix);
                                                    ?>
                                                    <?php if (!isSuperAdmin()): ?>
                                                        <?php if ($rep['approval_status'] === 'Corrections Required'): ?>
                                                            <a href="<?= buildNavUrl('progress_reports.php?action=manage&report_id=' . $rep['id'] . '&prefix=' . $rowPrefix) ?>" class="btn btn-sm btn-theme-red font-weight-bold px-2.5 py-1 d-inline-flex align-items-center gap-1.5" style="font-size: 12px; border-radius: 6px;" title="Review Corrections & Edit">
                                                                <i class="fa fa-wrench"></i> Edit &amp; Resubmit
                                                            </a>
                                                        <?php elseif ($isDraftRow || $rep['approval_status'] === 'Draft'): ?>
                                                            <a href="<?= buildNavUrl('progress_reports.php?action=manage&report_id=' . $rep['id'] . '&prefix=' . $rowPrefix) ?>" class="btn btn-sm btn-theme-red font-weight-bold px-2.5 py-1 d-inline-flex align-items-center gap-1.5" style="font-size: 12px; border-radius: 6px;" title="Continue Editing Draft">
                                                                <i class="fa fa-pencil"></i> Continue Editing
                                                            </a>
                                                            <?php if ($canDeleteThisDraft): ?>
                                                                <button type="button" 
                                                                        class="btn btn-action-compact btn-action-delete-red" 
                                                                        title="Delete Draft Progress Report #<?= (int)$rep['id'] ?>" 
                                                                        aria-label="Delete Draft Progress Report #<?= (int)$rep['id'] ?>"
                                                                        onclick="openDeleteDraftModal(<?= (int)$rep['id'] ?>, <?= htmlspecialchars(json_encode($rep['project_title'] ?: ('Draft Progress Report #' . $rep['id'])), ENT_QUOTES, 'UTF-8') ?>, '<?= htmlspecialchars($rowPrefix, ENT_QUOTES, 'UTF-8') ?>');">
                                                                    <i class="fa fa-trash-alt"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <a href="<?= buildNavUrl('progress_reports.php?action=manage&report_id=' . $rep['id'] . '&prefix=' . $rowPrefix) ?>" class="btn btn-action-compact btn-action-edit-yellow" title="View Report">
                                                                <i class="fa fa-eye"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <a href="<?= buildNavUrl('progress_reports.php?action=manage&report_id=' . $rep['id'] . '&prefix=' . $rowPrefix) ?>" class="btn btn-action-compact btn-action-blue" title="Review &amp; Edit Report">
                                                            <i class="fa fa-eye"></i>
                                                        </a>
                                                        <?php if ($canDeleteThisDraft): ?>
                                                            <button type="button" 
                                                                    class="btn btn-action-compact btn-action-delete-red" 
                                                                    title="Delete Draft Progress Report #<?= (int)$rep['id'] ?>" 
                                                                    aria-label="Delete Draft Progress Report #<?= (int)$rep['id'] ?>"
                                                                    onclick="openDeleteDraftModal(<?= (int)$rep['id'] ?>, <?= htmlspecialchars(json_encode($rep['project_title'] ?: ('Draft Progress Report #' . $rep['id'])), ENT_QUOTES, 'UTF-8') ?>, '<?= htmlspecialchars($rowPrefix, ENT_QUOTES, 'UTF-8') ?>');">
                                                                <i class="fa fa-trash-alt"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                    <a href="<?= buildNavUrl('progress_reports.php?action=approval_logs&report_id=' . $rep['id'] . '&prefix=' . $rowPrefix) ?>" class="btn btn-action-compact btn-action-logs-green" title="Approval Logs">
                                                        <i class="fa fa-history"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- MODE B & C — NEW DRAFT / MANAGE REPORT FORM -->
            <?php if ($activeAction === 'new' || ($activeAction === 'manage' && $selectedReportId > 0 && $activeReport)): ?>
            <div class="card progress-report-card shadow-sm mb-5" style="border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;">
                <div class="card-header py-3" style="background: <?= $isSuper ? 'linear-gradient(135deg, #024283, #0856a4)' : '#bc2121' ?> !important; border-bottom: none;">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <a href="<?= buildNavUrl('progress_reports.php') ?>" class="btn-header-back" title="Back to Registry" aria-label="Back to Registry" data-bs-toggle="tooltip" data-bs-placement="top">
                                <i class="fas fa-arrow-left"></i>
                            </a>
                            <div>
                                <h4 class="card-title text-white mb-0 font-weight-bold" style="font-size: 1.05rem; color: #ffffff !important;">
                                    Progress Report Details <?= in_array($activeAction, ['manage', 'view'], true) ? "(Report #{$selectedReportId})" : "(New Report Draft)" ?>
                                </h4>
                                <?php if (!empty($lastSavedAt)): ?>
                                    <div class="small text-white-50 mt-0.5" style="font-size: 11px;">
                                        <i class="fas fa-clock me-1"></i> Last saved: <span id="headerLastSaved"><?= date('d M Y, h:i A', strtotime($lastSavedAt)) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <?php if (in_array($activeAction, ['manage', 'view'], true) && $selectedReportId > 0): ?>
                                <a href="<?= buildNavUrl('progress_reports.php?action=approval_logs&report_id=' . $selectedReportId . '&prefix=' . $reportPrefix) ?>" class="btn btn-sm btn-action-logs-header font-weight-bold" style="font-size: 0.8rem;">
                                    <i class="fas fa-history me-1"></i> Approval Logs
                                </a>
                            <?php endif; ?>

                            <!-- Status Badge -->
                            <?php if (in_array($activeAction, ['manage', 'view'], true) && $reportStatus === 'Approved'): ?>
                                <span class="badge rounded-pill px-3 py-2" style="background-color: #dcfce7 !important; color: #166534 !important; font-size: 12px; font-weight: 700; border: 1px solid #bbf7d0;"><i class="fas fa-check-circle me-1"></i> Approved</span>
                            <?php elseif (in_array($activeAction, ['manage', 'view'], true) && $reportStatus === 'Rejected'): ?>
                                <span class="badge rounded-pill px-3 py-2" style="background-color: #fee2e2 !important; color: #991b1b !important; font-size: 12px; font-weight: 700; border: 1px solid #fecaca;"><i class="fas fa-times-circle me-1"></i> Rejected</span>
                            <?php elseif (in_array($activeAction, ['manage', 'view'], true) && $reportStatus === 'Corrections Required'): ?>
                                <span class="badge rounded-pill px-3 py-2" style="background-color: #fef3c7 !important; color: #92400e !important; font-size: 12px; font-weight: 700; border: 1px solid #fde68a;"><i class="fas fa-triangle-exclamation me-1" style="color: #d97706;"></i> Corrections Required</span>
                            <?php elseif (in_array($activeAction, ['manage', 'view'], true) && $reportStatus === 'Resubmitted'): ?>
                                <span class="badge rounded-pill px-3 py-2" style="background-color: #fef3c7 !important; color: #b45309 !important; font-size: 12px; font-weight: 700; border: 1px solid #fde68a;"><i class="fas fa-arrows-rotate me-1" style="color: #d97706;"></i> Resubmitted</span>
                            <?php elseif (in_array($activeAction, ['manage', 'view'], true) && ($hasPendingApproval || in_array($reportStatus, ['Submitted', 'Pending'], true))): ?>
                                <span class="badge rounded-pill px-3 py-2 badge-pending-tag" style="background-color: #fef3c7 !important; color: #b45309 !important; font-size: 12px; font-weight: 700; border: 1px solid #fde68a;"><i class="fas fa-clock me-1"></i> Pending Approval</span>
                            <?php else: ?>
                                <span class="badge rounded-pill px-3 py-2" style="background-color: #f1f5f9 !important; color: #334155 !important; font-size: 12px; font-weight: 700; border: 1px solid #cbd5e1;"><i class="fas fa-file-pen me-1"></i> Draft</span>
                            <?php endif; ?>

                            <!-- Completion Progress Indicator -->
                            <div class="d-none d-md-flex align-items-center gap-2 px-2.5 py-1" style="background: rgba(255,255,255,0.15); border-radius: 20px; border: 1px solid rgba(255,255,255,0.25);">
                                <span class="small text-white font-weight-bold" id="formProgressLabel" style="font-size: 11px;">Completion: <?= (int)$completionPercent ?>%</span>
                                <div class="progress" style="width: 75px; height: 6px; background-color: rgba(255,255,255,0.3); border-radius: 3px; overflow: hidden;">
                                    <div id="formProgressBar" class="progress-bar" style="width: <?= (int)$completionPercent ?>%; background-color: #ffffff;" role="progressbar"></div>
                                </div>
                            </div>

                            <!-- Live Auto-Save Indicator -->
                            <?php if (!$isReadOnly && !isSuperAdmin()): ?>
                                <div id="autoSaveIndicator" class="small text-white d-flex align-items-center gap-1.5 px-2 py-1" style="font-size: 11.5px; background: rgba(0,0,0,0.2); border-radius: 6px;">
                                    <span id="autoSaveIcon"><i class="fas fa-check-circle" style="color: #86efac;"></i></span>
                                    <span id="autoSaveText">Saved</span>
                                    <span id="autoSaveTime" class="text-white-50" style="font-size: 10.5px;">(<?= !empty($lastSavedAt) ? date('h:i A', strtotime($lastSavedAt)) : date('h:i A') ?>)</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">
                    <form method="POST" action="<?= buildNavUrl('progress_reports.php') ?>" id="progressReportForm" enctype="multipart/form-data">
                        <?= getCsrfInputField() ?>
                        <input type="hidden" name="report_id" value="<?= $selectedReportId ?>">

                        <!-- REPORT DETAILS -->
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                            <i class="fas fa-info-circle me-2" style="color: <?= $primaryThemeColor ?>;"></i> Report Details
                        </h5>

                        <?php if ($reportStatus === 'Approved'): ?>
                            <div class="alert alert-success d-flex align-items-center mb-4" style="background-color: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; border-radius: 8px;">
                                <i class="fas fa-check-circle fa-lg me-3" style="color: #16a34a;"></i>
                                <div>
                                    <strong>Progress Report Approved</strong> — This report has been approved and is displayed in read-only mode.
                                </div>
                            </div>
                        <?php elseif ($reportStatus === 'Corrections Required'): ?>
                            <div class="alert alert-warning mb-4" style="background-color: #fffbeb; border: 1.5px solid #fde68a; border-radius: 10px; padding: 18px 20px;">
                                <div class="d-flex align-items-start gap-3">
                                    <div style="font-size: 24px; color: #d97706; line-height: 1;"><i class="fas fa-triangle-exclamation"></i></div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                                            <h5 class="mb-0 font-weight-bold" style="color: #92400e; font-size: 1rem;">Corrections Required</h5>
                                            <?php if (!empty($activeReport['reviewed_by'])): ?>
                                                <span class="badge" style="background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 11px;">
                                                    <i class="fas fa-user-shield me-1"></i> Reviewer: <?= htmlspecialchars($activeReport['reviewed_by']) ?>
                                                    <?php if (!empty($activeReport['reviewed_at'])): ?>
                                                        (<?= date('d M Y, h:i A', strtotime($activeReport['reviewed_at'])) ?>)
                                                    <?php endif; ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="mb-2" style="color: #78350f; font-size: 0.88rem;">
                                            This progress report was reviewed by the Hub Admin and returned for corrections. Please review the reviewer comments below, update your report, and resubmit for approval.
                                        </p>
                                        <div class="p-3 rounded mt-2" style="background-color: #ffffff; border: 1px solid #fed7aa; color: #1e293b; font-size: 0.92rem;">
                                            <strong class="text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.05em; color: #c2410c;"><i class="fas fa-comment-dots me-1.5"></i> Reviewer Mandatory Comments:</strong>
                                            <div class="mt-1" style="white-space: pre-wrap; color: #334155; font-weight: 500; font-size: 0.95rem; line-height: 1.5;"><?= htmlspecialchars($activeReport['correction_comments'] ?: 'Please review the entered sections, make the necessary corrections, and resubmit.') ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($isReadOnly && in_array($reportStatus, ['Submitted', 'Resubmitted', 'Pending'], true)): ?>
                            <div class="alert alert-warning d-flex align-items-center mb-4" style="background-color: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 8px;">
                                <i class="fas fa-clock fa-lg me-3" style="color: #d97706;"></i>
                                <div>
                                    <strong>Report Submitted for Approval</strong> — This report is currently under review by the Hub Admin and is locked for editing.
                                </div>
                            </div>
                        <?php elseif ($reportStatus === 'Rejected'): ?>
                            <div class="alert alert-danger mb-4" style="background-color: #fef2f2; border: 1.5px solid #fecaca; border-radius: 10px; padding: 18px 20px;">
                                <div class="d-flex align-items-start gap-3">
                                    <div style="font-size: 24px; color: #dc2626; line-height: 1;"><i class="fas fa-times-circle"></i></div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                                            <h5 class="mb-0 font-weight-bold" style="color: #991b1b; font-size: 1rem;">Report Rejected</h5>
                                            <?php if (!empty($activeReport['reviewed_by'])): ?>
                                                <span class="badge" style="background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; font-size: 11px;">
                                                    <i class="fas fa-user-shield me-1"></i> Reviewer: <?= htmlspecialchars($activeReport['reviewed_by']) ?>
                                                    <?php if (!empty($activeReport['reviewed_at'])): ?>
                                                        (<?= date('d M Y, h:i A', strtotime($activeReport['reviewed_at'])) ?>)
                                                    <?php endif; ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="p-3 rounded mt-2" style="background-color: #ffffff; border: 1px solid #fca5a5; color: #1e293b; font-size: 0.92rem;">
                                            <strong class="text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.05em; color: #991b1b;"><i class="fas fa-exclamation-triangle me-1.5"></i> Rejection Reason:</strong>
                                            <div class="mt-1" style="white-space: pre-wrap; color: #334155; font-weight: 500; font-size: 0.95rem; line-height: 1.5;"><?= htmlspecialchars($activeReport['rejection_reason'] ?: 'No specific reason entered.') ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($isDraft && !$isReadOnly): ?>
                            <div class="alert alert-light d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4" style="background-color: #f8fafc; border: 1px solid #e2e8f0; color: #334155; border-radius: 8px;">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-file-pen fa-lg me-3" style="color: #64748b;"></i>
                                    <div>
                                        <strong>Draft Mode:</strong> Your report is automatically saved as you type. You can leave at any time and resume later.
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm <?= $btnThemeClass ?> font-weight-bold" onclick="triggerManualDraftSave();" id="btnHeaderSaveDraft">
                                    <i class="fas fa-save me-1"></i> Save Draft Now
                                </button>
                            </div>
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label font-weight-bold text-dark mb-1">Project Title <span class="text-danger">*</span></label>
                                <input type="text" name="project_title" id="project_title" class="form-control" <?= $isReadOnly ? 'readonly style="background-color: #f8fafc; cursor: default;"' : '' ?> placeholder="Enter complete project title..." value="<?= htmlspecialchars($valProjectTitle) ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label font-weight-bold text-dark mb-1">Work Package</label>
                                <input type="text" name="work_package_no" class="form-control" <?= $isReadOnly ? 'readonly style="background-color: #f8fafc; cursor: default;"' : '' ?> placeholder="e.g. Work Package 1" value="<?= htmlspecialchars($valWorkPkg) ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label font-weight-bold text-dark mb-1">Principal Investigator (PI) <span class="text-danger">*</span></label>
                                <input type="text" name="pi_name" id="pi_name" class="form-control" <?= $isReadOnly ? 'readonly style="background-color: #f8fafc; cursor: default;"' : '' ?> placeholder="Enter PI Name..." value="<?= htmlspecialchars($valPiName) ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label font-weight-bold text-dark mb-1">Co-PI</label>
                                <input type="text" name="co_pi_name" class="form-control" <?= $isReadOnly ? 'readonly style="background-color: #f8fafc; cursor: default;"' : '' ?> placeholder="Enter Co-PI Name..." value="<?= htmlspecialchars($valCoPiName) ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label font-weight-bold text-dark mb-1">Task ID <small class="text-muted">(Text metadata)</small></label>
                                <input type="text" name="task_no" class="form-control" <?= $isReadOnly ? 'readonly style="background-color: #f8fafc; cursor: default;"' : '' ?> placeholder="e.g. Task 4.5" value="<?= htmlspecialchars($valTaskNo) ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label font-weight-bold text-dark mb-1">Approved Objectives</label>
                            <textarea name="approved_objects" class="form-control" rows="3" <?= $isReadOnly ? 'readonly style="background-color: #f8fafc; cursor: default;"' : '' ?> placeholder="Enter approved project objectives..."><?= htmlspecialchars($valAppObjects) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label font-weight-bold text-dark mb-1">Methodology</label>
                            <textarea name="methodology" class="form-control" rows="3" <?= $isReadOnly ? 'readonly style="background-color: #f8fafc; cursor: default;"' : '' ?> placeholder="Describe the research methodology adopted..."><?= htmlspecialchars($valMethodology) ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label font-weight-bold text-dark mb-1">Summary of Progress</label>
                            <textarea name="summary_progress" class="form-control" rows="4" <?= $isReadOnly ? 'readonly style="background-color: #f8fafc; cursor: default;"' : '' ?> placeholder="Provide a summary of progress achieved..."><?= htmlspecialchars($valSumProgress) ?></textarea>
                        </div>



                        <!-- KPI SELECTION -->
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                            <i class="fas fa-chart-line me-2" style="color: <?= $primaryThemeColor ?>;"></i> Key Performance Indicators
                        </h5>

                        <!-- Publications -->
                        <div class="mb-4 border rounded bg-white" style="border-radius: 10px !important; border-color: #e2e8f0 !important; overflow: hidden;">
                            <div class="d-flex justify-content-between align-items-center p-3 kpi-row-header" style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <label class="form-label font-weight-bold text-dark mb-0 fs-6">Publications</label>
                                <?php if (!$isReadOnly): ?>
                                    <button type="button" class="btn <?= $btnThemeClass ?> btn-kpi-select" onclick="openKpiModal('publications')">
                                        <i class="fas fa-plus me-2" style="font-size: 0.8rem; margin-right: 8px !important;"></i> Select Publications
                                    </button>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" name="selected_publication_ids" id="selected_publication_ids" value='<?= json_encode($pubIds) ?>'>
                            <div id="selected_publications_display" class="p-3"></div>
                        </div>

                        <!-- Conferences -->
                        <div class="mb-4 border rounded bg-white" style="border-radius: 10px !important; border-color: #e2e8f0 !important; overflow: hidden;">
                            <div class="d-flex justify-content-between align-items-center p-3 kpi-row-header" style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <label class="form-label font-weight-bold text-dark mb-0 fs-6">Conferences</label>
                                <?php if (!$isReadOnly): ?>
                                    <button type="button" class="btn <?= $btnThemeClass ?> btn-kpi-select" onclick="openKpiModal('conferences')">
                                        <i class="fas fa-plus me-2" style="font-size: 0.8rem; margin-right: 8px !important;"></i> Select Conferences
                                    </button>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" name="selected_conference_ids" id="selected_conference_ids" value='<?= json_encode($confIds) ?>'>
                            <div id="selected_conferences_display" class="p-3"></div>
                        </div>

                        <!-- Webinars -->
                        <div class="mb-4 border rounded bg-white" style="border-radius: 10px !important; border-color: #e2e8f0 !important; overflow: hidden;">
                            <div class="d-flex justify-content-between align-items-center p-3 kpi-row-header" style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <label class="form-label font-weight-bold text-dark mb-0 fs-6">Webinars</label>
                                <?php if (!$isReadOnly): ?>
                                    <button type="button" class="btn <?= $btnThemeClass ?> btn-kpi-select" onclick="openKpiModal('webinars')">
                                        <i class="fas fa-plus me-2" style="font-size: 0.8rem; margin-right: 8px !important;"></i> Select Webinars
                                    </button>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" name="selected_webinar_ids" id="selected_webinar_ids" value='<?= json_encode($webIds) ?>'>
                            <div id="selected_webinars_display" class="p-3"></div>
                        </div>

                        <!-- Internships -->
                        <div class="mb-4 border rounded bg-white" style="border-radius: 10px !important; border-color: #e2e8f0 !important; overflow: hidden;">
                            <div class="d-flex justify-content-between align-items-center p-3 kpi-row-header" style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <label class="form-label font-weight-bold text-dark mb-0 fs-6">Internships</label>
                                <?php if (!$isReadOnly): ?>
                                    <button type="button" class="btn <?= $btnThemeClass ?> btn-kpi-select" onclick="openKpiModal('internships')">
                                        <i class="fas fa-plus me-2" style="font-size: 0.8rem; margin-right: 8px !important;"></i> Select Internships
                                    </button>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" name="selected_internship_ids" id="selected_internship_ids" value='<?= json_encode($intIds) ?>'>
                            <div id="selected_internships_display" class="p-3"></div>
                        </div>

                        <!-- Patents -->
                        <div class="mb-4 border rounded bg-white" style="border-radius: 10px !important; border-color: #e2e8f0 !important; overflow: hidden;">
                            <div class="d-flex justify-content-between align-items-center p-3 kpi-row-header" style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <label class="form-label font-weight-bold text-dark mb-0 fs-6">Patents</label>
                                <?php if (!$isReadOnly): ?>
                                    <button type="button" class="btn <?= $btnThemeClass ?> btn-kpi-select" onclick="openKpiModal('patents')">
                                        <i class="fas fa-plus me-2" style="font-size: 0.8rem; margin-right: 8px !important;"></i> Select Patents
                                    </button>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" name="selected_patent_ids" id="selected_patent_ids" value='<?= json_encode($patIds) ?>'>
                            <div id="selected_patents_display" class="p-3"></div>
                        </div>

                        <hr class="my-4">

                        <!-- CAPACITY BUILDING -->
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                            <i class="fas fa-graduation-cap me-2" style="color: <?= $primaryThemeColor ?>;"></i> Capacity Building
                        </h5>

                        <div class="mb-3 border rounded p-3 bg-white" style="border-radius: 10px !important; border-color: #e2e8f0 !important; background: #ffffff !important; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="include_workshops" id="chkWorkshops" value="1" <?= $chkWshops ? 'checked' : '' ?> <?= $isReadOnly ? 'disabled' : '' ?> onchange="toggleCapacitySection('workshopsGroup', this.checked)">
                                <label class="form-check-label font-weight-bold text-dark me-2" for="chkWorkshops" style="cursor: pointer;">
                                    Workshops / Conferences Conducted
                                </label>
                            </div>
                            <div id="workshopsGroup" class="ms-4 mt-2" style="display: <?= $chkWshops ? 'block' : 'none' ?>;">
                                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                    <span class="text-muted small">Select workshop/conference records conducted under capacity building:</span>
                                    <?php if (!$isReadOnly): ?>
                                        <button type="button" class="btn <?= $btnThemeClass ?> btn-kpi-select" onclick="openKpiModal('workshops')">
                                            <i class="fas fa-plus me-2" style="font-size: 0.8rem; margin-right: 8px !important;"></i> Select Workshops
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <input type="hidden" name="selected_workshop_ids" id="selected_workshop_ids" value='<?= json_encode($wshopIds) ?>'>
                                <div id="selected_workshops_display" class="mt-2"></div>
                            </div>
                        </div>

                        <div class="mb-3 border rounded p-3 bg-white" style="border-radius: 10px !important; border-color: #e2e8f0 !important; background: #ffffff !important; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="include_training" id="chkTraining" value="1" <?= $chkTraining ? 'checked' : '' ?> <?= $isReadOnly ? 'disabled' : '' ?> onchange="toggleCapacitySection('trainingGroup', this.checked)">
                                <label class="form-check-label font-weight-bold text-dark me-2" for="chkTraining" style="cursor: pointer;">
                                    Training Programs Conducted
                                </label>
                            </div>
                            <div id="trainingGroup" class="ms-4 mt-2" style="display: <?= $chkTraining ? 'block' : 'none' ?>;">
                                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                    <span class="text-muted small">Select training program / webinar records conducted:</span>
                                    <?php if (!$isReadOnly): ?>
                                        <button type="button" class="btn <?= $btnThemeClass ?> btn-kpi-select" onclick="openKpiModal('trainings')">
                                            <i class="fas fa-plus me-2" style="font-size: 0.8rem; margin-right: 8px !important;"></i> Select Trainings
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <input type="hidden" name="selected_training_ids" id="selected_training_ids" value='<?= json_encode($trainIds) ?>'>
                                <div id="selected_trainings_display" class="mt-2"></div>
                            </div>
                        </div>

                        <div class="mb-4 border rounded p-3 bg-white" style="border-radius: 10px !important; border-color: #e2e8f0 !important; background: #ffffff !important; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="include_interns" id="chkInterns" value="1" <?= $chkInterns ? 'checked' : '' ?> <?= $isReadOnly ? 'disabled' : '' ?> onchange="toggleCapacitySection('internsGroup', this.checked)">
                                <label class="form-check-label font-weight-bold text-dark me-2" for="chkInterns" style="cursor: pointer;">
                                    Number of Interns Trained
                                </label>
                            </div>
                            <div id="internsGroup" class="ms-4 mt-2" style="display: <?= $chkInterns ? 'block' : 'none' ?>;">
                                <div class="row align-items-center">
                                    <div class="col-auto">
                                        <label class="form-label font-weight-bold text-dark mb-0">Number of Interns Trained:</label>
                                    </div>
                                    <div class="col-auto">
                                        <input type="number" min="0" name="interns_trained_count" class="form-control font-weight-bold" <?= $isReadOnly ? 'readonly style="width: 150px; border-radius: 6px; background-color: #f8fafc; cursor: default;"' : 'style="width: 150px; border-radius: 6px;"' ?> value="<?= $valInternsCount ?>">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <!-- TECHNOLOGY READINESS LEVELS (TRLs) SECTION (FINAL SECTION) -->
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                            <i class="fas fa-layer-group me-2" style="color: <?= $primaryThemeColor ?>;"></i> Technology Readiness Levels (TRLs)
                        </h5>

                        <div class="mb-4 border rounded bg-white p-3 p-md-4" style="border-radius: 10px !important; border-color: #e2e8f0 !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <div>
                                    <label class="form-label font-weight-bold text-dark mb-0" for="trl_notes_textarea" style="font-size: 0.95rem;">
                                        Technology Readiness Levels (TRLs)
                                    </label>
                                    <small class="text-muted d-block mt-0.5" style="font-size: 12px;">Recommended: 250–300 words</small>
                                </div>
                                <span id="trl_word_counter" class="badge rounded-pill px-3 py-1.5" style="font-size: 12px; font-weight: 600; background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">
                                    0 / 300 words
                                </span>
                            </div>

                            <textarea name="trl_notes" 
                                      id="trl_notes_textarea" 
                                      class="form-control" 
                                      rows="7" 
                                      placeholder="Describe the technology readiness level, current development stage, validation performed, and progress achieved..." 
                                      <?= $isReadOnly ? 'readonly style="border-radius: 8px; font-size: 13.5px; line-height: 1.6; resize: vertical; background-color: #f8fafc; cursor: default;"' : 'style="border-radius: 8px; font-size: 13.5px; line-height: 1.6; resize: vertical;"' ?>><?= htmlspecialchars($valTrlNotes) ?></textarea>

                            <div id="trl_word_error" class="text-danger small mt-2 font-weight-bold" style="display: none;">
                                <i class="fas fa-exclamation-circle me-1"></i> Technology Readiness Levels (TRLs) description cannot exceed 300 words. Please shorten your description before submitting.
                            </div>
                        </div>

                        <hr class="my-4">

                        <!-- ATTACHMENTS SECTION (AT THE BOTTOM OF THE FORM) -->
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                            <i class="fas fa-paperclip me-2" style="color: <?= $primaryThemeColor ?>;"></i> Attachments
                        </h5>

                        <div class="mb-4 border rounded bg-white p-3 p-md-4" style="border-radius: 10px !important; border-color: #e2e8f0 !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <div>
                                    <label class="form-label font-weight-bold text-dark mb-0" style="font-size: 0.95rem;">
                                        Supporting Document / Report Attachment
                                    </label>
                                    <small class="text-muted d-block mt-0.5" style="font-size: 12px;">Supported formats: Word documents (<code>.doc</code>, <code>.docx</code>) and JPEG images (<code>.jpg</code>, <code>.jpeg</code>) &bull; Maximum size: 10 MB</small>
                                </div>
                                <?php if ($activeAttachment): ?>
                                    <span class="badge rounded-pill px-3 py-1.5" style="font-size: 12px; font-weight: 600; background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">
                                        <?= formatAttachmentFileSize($activeAttachment['file_size']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($activeAttachment): ?>
                                <!-- EXISTING ATTACHMENT CARD -->
                                <div class="p-3 border rounded bg-light" style="border-radius: 8px !important; border-color: #cbd5e1 !important;">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div style="font-size: 2rem;">
                                                <?php if (in_array(strtolower(pathinfo($activeAttachment['original_filename'], PATHINFO_EXTENSION)), ['doc', 'docx'], true)): ?>
                                                    <i class="fas fa-file-word" style="color: <?= $primaryThemeColor ?>;"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-file-image" style="color: <?= $primaryThemeColor ?>;"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="font-weight-bold text-dark" style="font-size: 0.95rem; word-break: break-all;">
                                                    <?= htmlspecialchars($activeAttachment['original_filename']) ?>
                                                </div>
                                                <div class="text-muted small mt-0.5">
                                                    Uploaded by <span class="font-weight-bold"><?= htmlspecialchars($activeAttachment['uploaded_by'] ?: 'Admin') ?></span> on <?= date('d M Y, h:i A', strtotime($activeAttachment['created_at'])) ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <!-- Download Attachment Option -->
                                            <a href="<?= buildNavUrl('progress_reports.php?action=download_attachment&attachment_id=' . (int)$activeAttachment['id'] . '&prefix=' . $reportPrefix) ?>" class="btn btn-sm btn-outline-primary font-weight-bold" title="Download attachment">
                                                <i class="fas fa-download me-1"></i> Download
                                            </a>

                                            <!-- View Attachment Option (for JPEG images) -->
                                            <?php if (in_array(strtolower(pathinfo($activeAttachment['original_filename'], PATHINFO_EXTENSION)), ['jpg', 'jpeg'], true)): ?>
                                                <a href="<?= buildNavUrl('progress_reports.php?action=view_attachment&attachment_id=' . (int)$activeAttachment['id'] . '&prefix=' . $reportPrefix) ?>" target="_blank" class="btn btn-sm btn-outline-secondary font-weight-bold" title="View in new tab">
                                                    <i class="fas fa-eye me-1"></i> View
                                                </a>
                                            <?php endif; ?>

                                            <!-- Replace & Remove Options (Subject to Report Status and Permissions) -->
                                            <?php if (!$isReadOnly): ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold" id="btnToggleReplaceAttachment" onclick="toggleReplaceAttachmentSection();" title="Replace with a new file">
                                                    <i class="fas fa-sync-alt me-1"></i> Replace
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger font-weight-bold" onclick="confirmRemoveReportAttachment();" title="Remove current attachment">
                                                    <i class="fas fa-trash-alt me-1"></i> Remove
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <?php if (!$isReadOnly): ?>
                                        <!-- REPLACE ATTACHMENT CONTROL (TOGGLED) -->
                                        <div id="replaceAttachmentContainer" class="mt-3 pt-3 border-top" style="display: none;">
                                            <label class="form-label font-weight-bold text-dark small mb-1">Select Replacement Document / Image:</label>
                                            <input type="file" name="report_attachment" id="report_attachment_replace" class="form-control form-control-sm" accept=".doc,.docx,.jpg,.jpeg" onchange="validateAttachmentClientInput(this);">
                                            <small class="text-muted d-block mt-1" style="font-size: 11px;">Selecting a new file will replace the current attachment when saving or submitting this report.</small>
                                            <div class="attachment-client-msg text-danger small mt-1 font-weight-bold" style="display: none;"></div>
                                            <div class="attachment-client-success text-success small mt-1 font-weight-bold" style="display: none;"></div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <!-- FILE SELECTION AND UPLOAD CONTROL FOR NEW/NO ATTACHMENT -->
                                <?php if (!$isReadOnly): ?>
                                    <div>
                                        <input type="file" name="report_attachment" id="report_attachment" class="form-control" accept=".doc,.docx,.jpg,.jpeg" onchange="validateAttachmentClientInput(this);">
                                        <div class="attachment-client-msg text-danger small mt-1 font-weight-bold" style="display: none;"></div>
                                        <div class="attachment-client-success text-success small mt-1 font-weight-bold" style="display: none;"></div>
                                    </div>
                                <?php else: ?>
                                    <div class="text-muted small fst-italic py-2">
                                        <i class="fas fa-info-circle me-1"></i> No attachment was uploaded with this progress report.
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <hr class="my-4">

                        <!-- FORM ACTIONS AT BOTTOM OF THE ONE FORM CARD -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <?php
                                $isManageEligibleDraft = ($selectedReportId > 0)
                                    && !empty($activeReport['is_draft'])
                                    && (int)$activeReport['is_draft'] === 1
                                    && ($activeReport['approval_status'] ?? '') === 'Draft'
                                    && empty($activeReport['has_pending_approval'])
                                    && canEditInstitute($reportPrefix);
                                ?>
                                <?php if ($isManageEligibleDraft): ?>
                                    <button type="button" 
                                            class="btn btn-action-reject-super" 
                                            onclick="openDeleteDraftModal(<?= (int)$selectedReportId ?>, <?= htmlspecialchars(json_encode($valProjectTitle ?: ('Draft Progress Report #' . $selectedReportId)), ENT_QUOTES, 'UTF-8') ?>, '<?= htmlspecialchars($reportPrefix, ENT_QUOTES, 'UTF-8') ?>');">
                                        <i class="fas fa-trash-alt me-1.5"></i> Delete Draft
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex gap-3 flex-wrap align-items-center">
                                <?php if ($selectedReportId > 0): ?>
                                    <a href="<?= buildNavUrl('progress_reports.php?action=approval_logs&report_id=' . $selectedReportId . '&prefix=' . $reportPrefix) ?>" class="btn btn-action-logs btn-action-super">
                                        <i class="fas fa-history me-2"></i> Approval Logs
                                    </a>
                                <?php endif; ?>
                                <?php if (!isSuperAdmin()): ?>
                                    <!-- SPOKE ADMIN BUTTONS -->
                                    <?php if (!$isReadOnly): ?>
                                        <?php if ($reportStatus === 'Corrections Required'): ?>
                                            <button type="button" onclick="triggerManualDraftSave();" id="btnBottomSaveDraft" class="btn btn-action-draft">
                                                <i class="fas fa-save me-2"></i> Save Corrections Draft
                                            </button>
                                            <button type="button" id="btnBottomResubmit" onclick="confirmResubmitForApproval();" class="btn btn-action-submit">
                                                <i class="fas fa-paper-plane me-2"></i> Resubmit for Approval
                                            </button>
                                        <?php else: ?>
                                            <button type="button" onclick="triggerManualDraftSave();" id="btnBottomSaveDraft" class="btn btn-action-draft">
                                                <i class="fas fa-save me-2"></i> Save Draft
                                            </button>
                                            <button type="button" id="btnBottomSubmit" onclick="confirmSubmitForApproval();" class="btn btn-action-submit">
                                                <i class="fas fa-paper-plane me-2"></i> Submit for Approval
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <a href="<?= buildNavUrl('progress_reports.php?prefix=' . $reportPrefix) ?>" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left me-2"></i> Back to Registry
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <!-- SUPER ADMIN / HUB ADMIN BUTTONS -->
                                    <?php if (!$isReadOnly): ?>
                                        <button type="submit" name="action" value="save_report" class="btn btn-action-save-super" title="Save administrative edits against existing report ID without altering status">
                                            <i class="fas fa-save me-2"></i> Save Changes
                                        </button>
                                        <?php if (in_array($reportStatus, ['Submitted', 'Resubmitted', 'Pending', 'Corrections Required'], true)): ?>
                                            <button type="button" onclick="openApproveModal();" class="btn btn-action-approve-super">
                                                <i class="fas fa-check-circle me-2"></i> Approve
                                            </button>
                                            <button type="button" onclick="openSendCorrectionsModal();" class="btn btn-action-corrections-super">
                                                <i class="fas fa-undo-alt me-2"></i> Send for Corrections
                                            </button>
                                            <button type="button" onclick="openRejectModal();" class="btn btn-action-reject-super">
                                                <i class="fas fa-times-circle me-2"></i> Reject
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if ($reportStatus === 'Approved' && $selectedReportId > 0): ?>
                                        <a href="<?= buildNavUrl('export_progress_report_pdf.php?id=' . $selectedReportId . '&prefix=' . $reportPrefix) ?>" target="_blank" class="btn btn-primary btn-action-super">
                                            <i class="fas fa-file-pdf me-2"></i> Export PDF
                                        </a>
                                    <?php endif; ?>
                                    <?php if (in_array($reportStatus, ['Approved', 'Rejected'], true) && $selectedReportId > 0): ?>
                                        <a href="<?= buildNavUrl('progress_reports.php?prefix=' . $reportPrefix) ?>" class="btn btn-secondary btn-action-super" style="background-color: #64748b; border-color: #64748b; color: #ffffff;">
                                            <i class="fas fa-arrow-left me-2"></i> Back to Registry
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
            <?php endif; ?>




<!-- MODALS FOR HUB ADMIN: APPROVE, REJECT, SEND CORRECTIONS -->
<div class="modal fade" id="approveReportModal" tabindex="-1" aria-labelledby="approveReportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: 1px solid #bbf7d0;">
            <div class="modal-header py-3" style="background: linear-gradient(135deg, #059669, #10b981); color: #ffffff;">
                <h5 class="modal-title font-weight-bold text-white mb-0" id="approveReportModalLabel" style="font-size: 1.05rem;">
                    <i class="fas fa-check-circle me-2"></i> Approve Progress Report
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-3 text-dark">
                    Are you sure you want to approve <strong>Progress Report #<?= $selectedReportId ?></strong>?
                </p>
                <div class="p-3 rounded mb-2" style="background-color: #f0fdf4; border: 1px solid #bbf7d0; font-size: 0.88rem; color: #166534;">
                    <i class="fas fa-info-circle me-1"></i> Once approved, the report becomes read-only and available for official PDF export. Your reviewer details and timestamp will be permanently recorded in the audit trail.
                </div>
            </div>
            <div class="modal-footer py-2 px-3 bg-light d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary font-weight-bold px-3 py-1.5" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-action-approve-super px-4" onclick="submitApproveAction();">
                    <i class="fas fa-check-circle me-1.5"></i> Confirm Approval
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="rejectReportModal" tabindex="-1" aria-labelledby="rejectReportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: 1px solid #fecaca;">
            <div class="modal-header py-3" style="background: linear-gradient(135deg, #dc2626, #b91c1c); color: #ffffff;">
                <h5 class="modal-title font-weight-bold text-white mb-0" id="rejectReportModalLabel" style="font-size: 1.05rem;">
                    <i class="fas fa-times-circle me-2"></i> Reject Progress Report
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-3 text-dark">
                    You are rejecting <strong>Progress Report #<?= $selectedReportId ?></strong>. A rejection reason is mandatory.
                </p>
                <div class="mb-3">
                    <label for="modalRejectionReason" class="form-label font-weight-bold text-dark">
                        Rejection Reason <span class="text-danger">*</span>
                    </label>
                    <textarea class="form-control" id="modalRejectionReason" rows="4" placeholder="Enter detailed mandatory reason for rejection..." required></textarea>
                    <div class="text-danger small mt-1 d-none" id="modalRejectionReasonError">
                        <i class="fas fa-exclamation-circle me-1"></i> Rejection reason is mandatory.
                    </div>
                </div>
                <div class="p-2.5 rounded text-danger small" style="background-color: #fef2f2; border: 1px solid #fecaca;">
                    <i class="fas fa-exclamation-triangle me-1"></i> This decision will be permanently logged in the audit trail.
                </div>
            </div>
            <div class="modal-footer py-2 px-3 bg-light d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary font-weight-bold px-3 py-1.5" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-action-reject-super px-4" onclick="submitRejectAction();">
                    <i class="fas fa-times-circle me-1.5"></i> Confirm Rejection
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sendCorrectionsModal" tabindex="-1" aria-labelledby="sendCorrectionsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: 1px solid #fde68a;">
            <div class="modal-header py-3" style="background: linear-gradient(135deg, #d97706, #b45309); color: #ffffff;">
                <h5 class="modal-title font-weight-bold text-white mb-0" id="sendCorrectionsModalLabel" style="font-size: 1.05rem;">
                    <i class="fas fa-undo-alt me-2"></i> Send Back for Corrections
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-3 text-dark">
                    Send <strong>Progress Report #<?= $selectedReportId ?></strong> back to Spoke Admin for corrections. Mandatory correction comments are required.
                </p>
                <div class="mb-3">
                    <label for="modalCorrectionComments" class="form-label font-weight-bold text-dark">
                        Correction Comments <span class="text-danger">*</span>
                    </label>
                    <textarea class="form-control" id="modalCorrectionComments" rows="4" placeholder="Detail the revisions or missing details required from the Spoke Admin..." required></textarea>
                    <div class="text-danger small mt-1 d-none" id="modalCorrectionCommentsError">
                        <i class="fas fa-exclamation-circle me-1"></i> Correction comments are mandatory.
                    </div>
                </div>
                <div class="p-2.5 rounded text-muted small" style="background-color: #fffbeb; border: 1px solid #fde68a; color: #92400e !important;">
                    <i class="fas fa-info-circle me-1"></i> The Spoke Admin will be able to edit this existing report ID and resubmit it after addressing the comments.
                </div>
            </div>
            <div class="modal-footer py-2 px-3 bg-light d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary font-weight-bold px-3 py-1.5" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-action-corrections-super px-4" onclick="submitSendCorrectionsAction();">
                    <i class="fas fa-paper-plane me-1.5"></i> Send for Corrections
                </button>
            </div>
        </div>
    </div>
</div>

<!-- DRAFT DELETION CONFIRMATION MODAL -->
<div class="modal fade" id="deleteDraftModal" tabindex="-1" aria-labelledby="deleteDraftModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: 1px solid #fecaca;">
            <div class="modal-header py-3" style="background: linear-gradient(135deg, #dc2626, #b91c1c); color: #ffffff;">
                <h5 class="modal-title font-weight-bold text-white mb-0" id="deleteDraftModalLabel" style="font-size: 1.05rem;">
                    <i class="fas fa-trash-alt me-2"></i> Delete Draft Progress Report
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-2 text-dark font-weight-bold" style="font-size: 1rem;">
                    Are you sure you want to permanently delete Progress Report <span id="deleteModalReportIdText" class="text-danger"></span>?
                </p>
                <p id="deleteModalReportTitleText" class="text-muted small mb-3 fst-italic" style="word-break: break-word;"></p>
                <div class="p-3 rounded mb-3" style="background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 0.88rem;">
                    <div class="d-flex align-items-start gap-2">
                        <i class="fas fa-exclamation-triangle mt-0.5 text-danger"></i>
                        <div>
                            <strong>Permanent Deletion Warning:</strong>
                            <ul class="mb-0 ps-3 mt-1" style="font-size: 0.84rem;">
                                <li>The draft report data and all unsubmitted progress will be permanently removed.</li>
                                <li>All associated uploaded attachment files will be deleted from the server.</li>
                                <li>This action is irreversible and cannot be undone.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 bg-light d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary font-weight-bold px-3 py-1.5" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger font-weight-bold px-4 py-1.5" id="btnConfirmDeleteDraft" onclick="submitDeleteDraftAction();" style="background-color: #dc2626; border-color: #dc2626;">
                    <i class="fas fa-trash-alt me-1.5"></i> Confirm Delete
                </button>
            </div>
        </div>
    </div>
</div>

<form method="POST" action="<?= buildNavUrl('progress_reports.php') ?>" id="deleteDraftForm" style="display:none;">
    <?= getCsrfInputField() ?>
    <input type="hidden" name="action" value="delete_draft">
    <input type="hidden" name="report_id" id="deleteDraftReportId" value="">
    <input type="hidden" name="prefix" id="deleteDraftPrefix" value="">
</form>


            <!-- MODE D — DEDICATED APPROVAL LOGS PAGE VIEW -->
            <?php if ($activeAction === 'approval_logs' && $selectedReportId > 0 && $activeReport): ?>
            <div class="card approval-logs-card shadow-sm mb-5" style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; background: #ffffff;">
                <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: <?= $isSuper ? 'linear-gradient(135deg, #024283, #0856a4)' : '#bc2121' ?> !important;">
                    <h4 class="card-title text-white mb-0 font-weight-bold" style="font-size: 1.05rem; color: #ffffff !important;">
                        <i class="fas fa-history me-2"></i> Progress Report Approval Logs (Report #<?= $selectedReportId ?>)
                    </h4>
                    <div class="d-flex align-items-center gap-2">
                        <a href="<?= buildNavUrl('progress_reports.php?action=manage&report_id=' . $selectedReportId . '&prefix=' . $reportPrefix) ?>" class="btn btn-sm btn-outline-light font-weight-bold" style="font-size: 0.8rem;">
                            <i class="<?= isSuperAdmin() ? 'fas fa-eye' : 'fas fa-edit' ?> me-1"></i> <?= isSuperAdmin() ? 'View Report' : 'Manage Report' ?>
                        </a>
                        <a href="<?= buildNavUrl('progress_reports.php?prefix=' . $reportPrefix) ?>" class="btn btn-sm btn-light font-weight-bold" style="font-size: 0.8rem; color: <?= $isSuper ? '#024283' : '#bc2121' ?>;">
                            <i class="fas fa-arrow-left me-1"></i> Back to Registry
                        </a>
                    </div>
                </div>

                <div class="card-body p-4">
                    <!-- REPORT INFORMATION SUMMARY BOX -->
                    <div class="p-3 mb-4 rounded approval-logs-summary" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                        <div class="row align-items-center g-3">
                            <div class="col-md-4">
                                <small class="text-muted d-block text-uppercase font-weight-bold" style="font-size: 0.7rem; letter-spacing: 0.05em;">Project Title</small>
                                <strong class="text-dark fs-6 d-block"><?= htmlspecialchars($valProjectTitle ?: 'Untitled Project') ?></strong>
                                <?php if (!empty($valTaskNo)): ?>
                                    <small class="text-muted"><i class="fas fa-tasks me-1"></i> Task: <?= htmlspecialchars($valTaskNo) ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-3">
                                <small class="text-muted d-block text-uppercase font-weight-bold" style="font-size: 0.7rem; letter-spacing: 0.05em;">PI / Co-PI</small>
                                <div><strong>PI:</strong> <?= htmlspecialchars($valPiName ?: 'N/A') ?></div>
                                <?php if (!empty($valCoPiName)): ?>
                                    <small class="text-muted"><strong>Co-PI:</strong> <?= htmlspecialchars($valCoPiName) ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-2">
                                <small class="text-muted d-block text-uppercase font-weight-bold" style="font-size: 0.7rem; letter-spacing: 0.05em;">Work Package</small>
                                <div class="font-weight-bold text-dark"><?= htmlspecialchars($valWorkPkg ?: '—') ?></div>
                            </div>
                            <div class="col-md-2">
                                <small class="text-muted d-block text-uppercase font-weight-bold" style="font-size: 0.7rem; letter-spacing: 0.05em;">TRL Status</small>
                                <?php if (!empty($valTrlNotes)): ?>
                                    <span class="badge-trl-tag" title="<?= htmlspecialchars(mb_strimwidth($valTrlNotes, 0, 150, '...')) ?>">
                                        <i class="fas fa-layer-group"></i> Described
                                    </span>
                                <?php elseif (!empty($valTrlLevel)): ?>
                                    <span class="badge-trl-tag">
                                        <i class="fas fa-layer-group"></i> TRL <?= $valTrlLevel ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted font-weight-bold">—</span>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-2 text-md-end">
                                <small class="text-muted d-block text-uppercase font-weight-bold mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em;">Current Status</small>
                                <?php if ($reportStatus === 'Approved'): ?>
                                    <span class="badge bg-success text-white px-3 py-2" style="font-size: 0.8rem;"><i class="fas fa-check-circle me-1"></i> Approved</span>
                                <?php elseif ($reportStatus === 'Rejected'): ?>
                                    <span class="badge bg-danger text-white px-3 py-2" style="font-size: 0.8rem;"><i class="fas fa-times-circle me-1"></i> Rejected</span>
                                <?php elseif ($reportStatus === 'In Progress' || ($isSuper && $reportStatus === 'Pending')): ?>
                                    <span class="badge bg-warning px-3 py-2 badge-in-progress" style="font-size: 0.8rem; background-color: #f59e0b !important; color: #ffffff !important;"><i class="fas fa-clock me-1"></i> In Progress</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark px-3 py-2" style="font-size: 0.8rem;"><i class="fas fa-clock me-1"></i> Pending</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- APPROVAL HISTORY AUDIT TRAIL TABLE -->
                    <h5 class="font-weight-bold mb-3 border-bottom pb-2" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                        <i class="fas fa-list-ol me-2" style="color: <?= $primaryThemeColor ?>;"></i> Approval History Audit Trail
                    </h5>

                    <?php
                    // Fetch full immutable audit history for selected report
                    $approvalHistory = function_exists('getProgressReportHistory') 
                        ? getProgressReportHistory($pdo, $reportPrefix, $selectedReportId) 
                        : [];
                    if (empty($approvalHistory)) {
                        $histTable = "{$reportPrefix}_progress_reports";
                        try {
                            $stmtLogFetch = $pdo->prepare("
                                SELECT id, module_name, table_name, institute_prefix, record_id, action_type, 
                                       old_data, new_data, requested_by, requested_at, status, approved_by, 
                                       approved_at, rejection_reason
                                FROM `approval_requests`
                                WHERE module_name = 'Progress Reports' 
                                  AND record_id = :record_id
                                  AND (institute_prefix = :prefix OR table_name = :table_name)
                                ORDER BY id ASC
                            ");
                            $stmtLogFetch->execute([
                                ':record_id'  => $selectedReportId,
                                ':prefix'     => $reportPrefix,
                                ':table_name' => $histTable
                            ]);
                            $rawReqs = $stmtLogFetch->fetchAll(PDO::FETCH_ASSOC) ?: [];
                            foreach ($rawReqs as $rr) {
                                $approvalHistory[] = [
                                    'id'               => $rr['id'],
                                    'action_performed' => $rr['action_type'],
                                    'previous_status'  => 'Draft',
                                    'new_status'       => $rr['status'],
                                    'username'         => $rr['requested_by'],
                                    'user_role'        => 'Spoke Admin',
                                    'created_at'       => $rr['requested_at'],
                                    'comments'         => $rr['rejection_reason'],
                                    'edit_summary'     => null,
                                ];
                            }
                        } catch (Throwable $e) {
                            $approvalHistory = [];
                        }
                    }
                    ?>

                    <?php if (empty($approvalHistory)): ?>
                        <div class="text-center py-5 text-muted border rounded" style="background-color: #ffffff; border-style: dashed !important; border-color: #cbd5e1 !important;">
                            <i class="fas fa-info-circle fa-2x mb-3 text-secondary d-block"></i>
                            No approval history entries recorded yet for Progress Report #<?= $selectedReportId ?>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover align-middle mb-0" style="font-size: 0.875rem;">
                                <thead style="background-color: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                                    <tr>
                                        <th style="width: 50px; text-align: center;">#</th>
                                        <th style="width: 140px; text-align: center;">ACTION</th>
                                        <th style="width: 180px; text-align: center;">TRANSITION</th>
                                        <th>PERFORMED BY &amp; ROLE</th>
                                        <th style="width: 180px;">DATE &amp; TIME</th>
                                        <th>NOTES / COMMENTS / EDIT SUMMARY</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($approvalHistory as $index => $row): 
                                        $act = $row['action_performed'] ?? ($row['action_type'] ?? 'Action');
                                        $prevSt = $row['previous_status'] ?? '—';
                                        $newSt  = $row['new_status'] ?? ($row['status'] ?? '—');
                                    ?>
                                        <tr>
                                            <td style="text-align: center; font-weight: bold;"><?= $index + 1 ?></td>
                                            <td style="text-align: center;">
                                                <?php if ($act === 'Approved'): ?>
                                                    <span class="badge bg-success text-white"><i class="fas fa-check-circle me-1"></i>Approved</span>
                                                <?php elseif ($act === 'Rejected'): ?>
                                                    <span class="badge bg-danger text-white"><i class="fas fa-times-circle me-1"></i>Rejected</span>
                                                <?php elseif ($act === 'Corrections Required'): ?>
                                                    <span class="badge" style="background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a;"><i class="fas fa-triangle-exclamation me-1" style="color: #d97706;"></i>Corrections</span>
                                                <?php elseif ($act === 'Resubmitted'): ?>
                                                    <span class="badge" style="background-color: #f59e0b; color: #ffffff;"><i class="fas fa-arrows-rotate me-1"></i>Resubmitted</span>
                                                <?php elseif ($act === 'Submitted'): ?>
                                                    <span class="badge bg-primary text-white"><i class="fas fa-paper-plane me-1"></i>Submitted</span>
                                                <?php elseif ($act === 'Administrative Edit'): ?>
                                                    <span class="badge" style="background-color: #024283; color: #ffffff;"><i class="fas fa-pen-to-square me-1"></i>Admin Edit</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary text-white"><?= htmlspecialchars($act) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="text-align: center; font-size: 0.8rem;">
                                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($prevSt) ?></span>
                                                <i class="fas fa-arrow-right text-muted mx-1" style="font-size: 9px;"></i>
                                                <span class="badge bg-light text-dark border font-weight-bold"><?= htmlspecialchars($newSt) ?></span>
                                            </td>
                                            <td>
                                                <div><i class="fas fa-user me-1 text-muted"></i> <strong><?= htmlspecialchars($row['username'] ?: ($row['requested_by'] ?? 'User')) ?></strong></div>
                                                <small class="text-muted"><i class="fas fa-id-badge me-1"></i> <?= htmlspecialchars($row['user_role'] ?: 'Admin') ?></small>
                                            </td>
                                            <td>
                                                <div class="text-dark font-weight-bold" style="font-size: 0.82rem;"><?= !empty($row['created_at']) ? date('d M Y', strtotime($row['created_at'])) : '—' ?></div>
                                                <small class="text-muted"><i class="far fa-clock me-1"></i> <?= !empty($row['created_at']) ? date('h:i A', strtotime($row['created_at'])) : '—' ?></small>
                                            </td>
                                            <td>
                                                <?php if (!empty($row['comments'])): ?>
                                                    <div class="p-2 rounded mb-1 <?= ($act === 'Rejected') ? 'bg-danger-subtle text-danger border border-danger-subtle' : (($act === 'Corrections Required') ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-light text-dark border') ?>" style="font-size: 0.85rem;">
                                                        <strong><?= ($act === 'Rejected') ? 'Rejection Reason:' : (($act === 'Corrections Required') ? 'Correction Comments:' : 'Comment:') ?></strong> <?= htmlspecialchars($row['comments']) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($row['edit_summary'])): ?>
                                                    <div class="text-muted small">
                                                        <i class="fas fa-edit me-1 text-primary"></i> <?= htmlspecialchars($row['edit_summary']) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (empty($row['comments']) && empty($row['edit_summary'])): ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <script>
                var currentReportHistoryData = <?= json_encode($approvalHistory) ?>;
            </script>
            <?php endif; ?>



        </div>
    </div>
</div>



<!-- DATA COMPARISON MODAL FOR DETAILED DIFF -->
<div class="modal fade" id="reportDiffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header" style="background: #bc2121 !important; color: #ffffff;">
                <h5 class="modal-title text-white font-weight-bold" id="reportDiffModalTitle">
                    <i class="fas fa-exchange-alt me-2"></i> Record Details Comparison
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="reportDiffModalBody">
            </div>
            <div class="modal-footer" style="background-color: #f8fafc;">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- REUSABLE KPI SELECTION MODAL -->
<div class="modal fade" id="kpiSelectionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background: #bc2121 !important; color: #ffffff;">
                <h5 class="modal-title text-white font-weight-bold" id="kpiModalTitle">
                    <i class="fas fa-list me-2"></i> Select Records
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Search Box -->
                <div class="input-group kpi-search-group mb-4">
                    <input type="text" id="kpiSearchInput" class="form-control" placeholder="Search records by title, PI, or keywords..." onkeyup="if(event.key === 'Enter') performKpiSearch();">
                    <button class="btn kpi-search-btn" type="button" onclick="performKpiSearch()">
                        <i class="fas fa-search me-1.5"></i> Search
                    </button>
                </div>

                <!-- Record List Container -->
                <div id="kpiModalList" class="list-group" style="max-height: 380px; overflow-y: auto;">
                    <div class="text-center p-4 text-muted"><i class="fas fa-spinner fa-spin me-2"></i> Loading records...</div>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between align-items-center">
                <div>
                    <span id="kpiSelectedCountBadge" class="badge badge-zero">0 selected</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-kpi-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-kpi-confirm" onclick="confirmKpiSelection()">Add Selected</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// INITIAL DATA FROM SERVER (EXPLICITLY SELECTED ITEMS ONLY)
var isReportReadOnly = <?= $isReadOnly ? 'true' : 'false' ?>;
var currentPrefix = <?= json_encode($reportPrefix ?? $prefix) ?>;
var initialData = {
    publications: <?= json_encode($selPubRows) ?>,
    conferences: <?= json_encode($selConfRows) ?>,
    webinars: <?= json_encode($selWebRows) ?>,
    internships: <?= json_encode($selIntRows) ?>,
    patents: <?= json_encode($selPatRows) ?>,
    workshops: <?= json_encode($selWshopRows) ?>,
    trainings: <?= json_encode($selTrainRows) ?>
};

// GLOBAL SELECTION STATE (dictionary of item objects keyed by category)
var selectedItemsMap = {
    publications: {},
    conferences: {},
    webinars: {},
    internships: {},
    patents: {},
    workshops: {},
    trainings: {}
};

// Initialize selectedItemsMap strictly from explicitly saved server data
for (var cat in initialData) {
    if (initialData.hasOwnProperty(cat) && Array.isArray(initialData[cat])) {
        initialData[cat].forEach(function(row) {
            selectedItemsMap[cat][row.id] = formatRowObj(cat, row);
        });
    }
}

function formatRowObj(cat, r) {
    var title = '', subtitle = '', task_no = r.task_no || r.taskno || '';
    if (cat === 'publications') {
        title = r.publication_title || 'Untitled Publication';
        var parts = [];
        if (r.author_name) parts.push("Author: " + r.author_name);
        if (r.publication_journal) parts.push("Journal: " + r.publication_journal);
        if (r.publication_date) parts.push("Date: " + r.publication_date);
        subtitle = parts.join(" | ");
    } else if (cat === 'conferences' || cat === 'workshops') {
        title = r.title || 'Untitled Event';
        var parts = [];
        if (r.organisers || r.organizer) parts.push("Organizer: " + (r.organisers || r.organizer));
        if (r.conf_date || r.start_date) parts.push("Date: " + (r.conf_date || r.start_date));
        if (r.institute) parts.push("Venue: " + r.institute);
        subtitle = parts.join(" | ");
    } else if (cat === 'webinars' || cat === 'trainings') {
        title = r.title || 'Untitled Webinar / Training';
        var parts = [];
        if (r.speaker_name) parts.push("Speaker: " + r.speaker_name);
        if (r.webinar_date) parts.push("Date: " + r.webinar_date);
        subtitle = parts.join(" | ");
    } else if (cat === 'internships') {
        title = r.title || 'Untitled Internship';
        var parts = [];
        if (r.project_investigator) parts.push("PI: " + r.project_investigator);
        if (r.no_students_trained) parts.push("Interns: " + r.no_students_trained);
        subtitle = parts.join(" | ");
    } else if (cat === 'patents') {
        title = r.patent_title || 'Untitled Patent';
        var parts = [];
        if (r.inventor_name) parts.push("Inventor: " + r.inventor_name);
        if (r.patent_number) parts.push("Patent No: " + r.patent_number);
        subtitle = parts.join(" | ");
    }
    return { id: parseInt(r.id), title: title, subtitle: subtitle, task_no: task_no };
}

// RENDER DISPLAY ON LOAD (NO UNSELECTED OR AUTOMATIC DATA RENDERED)
document.addEventListener('DOMContentLoaded', function() {
    ['publications', 'conferences', 'webinars', 'internships', 'patents', 'workshops', 'trainings'].forEach(function(c) {
        renderCategoryDisplay(c);
    });
});

function renderCategoryDisplay(cat) {
    var container = document.getElementById('selected_' + cat + '_display');
    var hiddenInput = document.getElementById('selected_' + (cat === 'workshops' ? 'workshop' : (cat === 'trainings' ? 'training' : cat.replace(/s$/, ''))) + '_ids');
    
    if (!hiddenInput) {
        hiddenInput = document.getElementById('selected_' + cat + '_ids');
    }

    var items = Object.values(selectedItemsMap[cat]);
    var ids = items.map(function(it) { return it.id; });

    if (hiddenInput) {
        hiddenInput.value = JSON.stringify(ids);
    }

    if (!container) return;

    if (items.length === 0) {
        container.innerHTML = '<div class="text-muted small py-2"><i class="fas fa-info-circle me-1"></i> No records selected yet.</div>';
        return;
    }

    var html = '<div class="list-group gap-2">';
    items.forEach(function(it, idx) {
        html += '<div class="list-group-item d-flex justify-content-between align-items-center rounded-3 border p-2.5" style="background-color: #f8fafc; border-color: #e2e8f0 !important;">';
        html += '  <div>';
        html += '    <div class="font-weight-bold text-dark mb-0.5"><i class="fas fa-check-circle text-success me-1.5"></i> ' + escapeHtml(it.title) + (it.task_no ? ' <span class="badge modal-task-tag ms-1.5">Task: ' + escapeHtml(it.task_no) + '</span>' : '') + '</div>';
        if (it.subtitle) {
            html += '    <div class="small text-muted ms-4">' + escapeHtml(it.subtitle) + '</div>';
        }
        html += '  </div>';
        if (!isReportReadOnly) {
            html += '  <div>';
            html += '    <button type="button" class="btn btn-sm btn-remove-kpi font-weight-bold px-2.5 py-1" style="font-size: 0.75rem; border-radius: 6px;" onclick="removeItem(\'' + cat + '\', ' + it.id + ')">';
            html += '      <i class="fas fa-trash-alt me-1"></i> Remove';
            html += '    </button>';
            html += '  </div>';
        }
        html += '</div>';
    });
    html += '</div>';
    container.innerHTML = html;
}

function removeItem(cat, id) {
    if (isReportReadOnly) return;
    if (selectedItemsMap[cat] && selectedItemsMap[cat][id]) {
        delete selectedItemsMap[cat][id];
        renderCategoryDisplay(cat);
        triggerAutoSave(300);
    }
}

function toggleCapacitySection(groupId, isChecked) {
    var el = document.getElementById(groupId);
    if (el) {
        el.style.display = isChecked ? 'block' : 'none';
        triggerAutoSave(300);
    }
}

// MODAL VARIABLES & FUNCTIONS
var activeModalCategory = '';
var candidateItems = [];

var catIcons = {
    publications: 'fa-book-open',
    conferences: 'fa-users',
    webinars: 'fa-video',
    internships: 'fa-user-graduate',
    patents: 'fa-award',
    workshops: 'fa-chalkboard-teacher',
    trainings: 'fa-laptop-code'
};

function openKpiModal(category) {
    if (isReportReadOnly) return;
    activeModalCategory = category;
    var iconClass = catIcons[category] || 'fa-list';
    document.getElementById('kpiModalTitle').innerHTML = '<i class="fas ' + iconClass + ' me-2"></i> Select ' + capitalize(category);
    document.getElementById('kpiSearchInput').value = '';
    
    var modalEl = document.getElementById('kpiSelectionModal');
    var modal = new bootstrap.Modal(modalEl);
    modal.show();

    performKpiSearch();
}

function performKpiSearch() {
    var q = document.getElementById('kpiSearchInput').value.trim();
    var listEl = document.getElementById('kpiModalList');
    listEl.innerHTML = '<div class="text-center p-4 text-muted"><i class="fas fa-spinner fa-spin me-2"></i> Loading records for ' + escapeHtml(currentPrefix.toUpperCase()) + '...</div>';

    var url = 'progress_reports.php?action=ajax_search_kpi&prefix=' + encodeURIComponent(currentPrefix) + '&category=' + encodeURIComponent(activeModalCategory) + '&q=' + encodeURIComponent(q);

    fetch(url)
        .then(function(res) { return res.json(); })
        .then(function(json) {
            if (json.status === 'success') {
                candidateItems = json.data || [];
                renderModalCandidates();
            } else {
                listEl.innerHTML = '<div class="alert alert-danger m-3">Failed to load records.</div>';
            }
        })
        .catch(function(err) {
            listEl.innerHTML = '<div class="alert alert-danger m-3">Error fetching records.</div>';
        });
}

function renderModalCandidates() {
    var listEl = document.getElementById('kpiModalList');
    if (!candidateItems || candidateItems.length === 0) {
        listEl.innerHTML = '<div class="text-center p-5 text-muted"><i class="fas fa-search fa-2x mb-3 d-block empty-search-icon" style="color: #bc2121 !important;"></i> No matching records found for ' + escapeHtml(currentPrefix.toUpperCase()) + '.</div>';
        updateModalBadge();
        return;
    }

    var selectedMap = selectedItemsMap[activeModalCategory] || {};
    var html = '';

    candidateItems.forEach(function(item) {
        var isChecked = !!selectedMap[item.id];
        html += '<label class="list-group-item kpi-candidate-item d-flex align-items-start gap-3 style-pointer ' + (isChecked ? 'is-selected' : '') + '">';
        html += '  <input class="form-check-input flex-shrink-0 modal-kpi-checkbox" type="checkbox" data-id="' + item.id + '" ' + (isChecked ? 'checked' : '') + ' onchange="onModalCheckboxChange(this)">';
        html += '  <div class="flex-grow-1">';
        html += '    <div class="font-weight-bold text-dark fs-6 mb-1">' + escapeHtml(item.title) + (item.task_no ? ' <span class="badge task-badge-pill ms-2">Task: ' + escapeHtml(item.task_no) + '</span>' : '') + '</div>';
        if (item.subtitle) {
            html += '    <div class="small text-muted">' + escapeHtml(item.subtitle) + '</div>';
        }
        html += '  </div>';
        html += '</label>';
    });

    listEl.innerHTML = html;
    updateModalBadge();
}

function onModalCheckboxChange(cb) {
    var label = cb.closest('.kpi-candidate-item');
    if (label) {
        if (cb.checked) {
            label.classList.add('is-selected');
        } else {
            label.classList.remove('is-selected');
        }
    }
    updateModalBadge();
}

function updateModalBadge() {
    var checkboxes = document.querySelectorAll('.modal-kpi-checkbox:checked');
    var count = checkboxes.length;
    var badge = document.getElementById('kpiSelectedCountBadge');
    if (!badge) return;
    
    if (count > 0) {
        badge.className = 'badge badge-active';
        badge.innerHTML = '<i class="fas fa-check-circle me-1"></i> ' + count + ' selected';
    } else {
        badge.className = 'badge badge-zero';
        badge.innerHTML = '0 selected';
    }
}

function confirmKpiSelection() {
    var checkboxes = document.querySelectorAll('.modal-kpi-checkbox');
    var newMap = Object.assign({}, selectedItemsMap[activeModalCategory] || {});

    checkboxes.forEach(function(cb) {
        var id = parseInt(cb.getAttribute('data-id'));
        if (cb.checked) {
            var itemObj = candidateItems.find(function(it) { return it.id === id; });
            if (itemObj) {
                newMap[id] = itemObj;
            } else if (selectedItemsMap[activeModalCategory] && selectedItemsMap[activeModalCategory][id]) {
                newMap[id] = selectedItemsMap[activeModalCategory][id];
            }
        } else {
            delete newMap[id];
        }
    });

    selectedItemsMap[activeModalCategory] = newMap;
    renderCategoryDisplay(activeModalCategory);
    triggerAutoSave(300);

    var modalEl = document.getElementById('kpiSelectionModal');
    var modal = bootstrap.Modal.getInstance(modalEl);
    if (modal) {
        modal.hide();
    }
}

// DRAFT DELETION MODAL LOGIC
function openDeleteDraftModal(reportId, reportTitle, reportPrefix) {
    var idInput = document.getElementById('deleteDraftReportId');
    var prefixInput = document.getElementById('deleteDraftPrefix');
    var idText = document.getElementById('deleteModalReportIdText');
    var titleText = document.getElementById('deleteModalReportTitleText');
    var btn = document.getElementById('btnConfirmDeleteDraft');

    if (idInput) idInput.value = reportId;
    if (prefixInput) prefixInput.value = reportPrefix || '';
    if (idText) idText.innerText = '#' + reportId;
    if (titleText) {
        titleText.innerText = (reportTitle && reportTitle.trim() !== '') ? ('"' + reportTitle + '"') : '';
    }
    if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-trash-alt me-1.5"></i> Confirm Delete';
    }

    var modalEl = document.getElementById('deleteDraftModal');
    if (modalEl) {
        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
}

function submitDeleteDraftAction() {
    var btn = document.getElementById('btnConfirmDeleteDraft');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1.5"></i> Deleting...';
    }
    var form = document.getElementById('deleteDraftForm');
    if (form) {
        form.submit();
    }
}

function confirmDeleteReport() {
    openDeleteDraftModal(
        <?= (int)$selectedReportId ?>,
        <?= json_encode(
            $valProjectTitle ?: ('Draft Progress Report #' . $selectedReportId),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) ?>,
        <?= json_encode(
            $reportPrefix,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) ?>
    );
}

// APPROVAL HISTORY MODAL LOGIC
var currentReportHistoryData = [];

function openReportApprovalHistory(reportId, projectTitle) {
    if (!reportId || reportId <= 0) {
        alert("Please save or select a Progress Report first to view its approval logs.");
        return;
    }

    var titleEl = document.getElementById('reportHistoryModalTitle');
    if (titleEl) {
        titleEl.innerHTML = '<i class="fas fa-history me-2"></i> Approval History: ' + escapeHtml(projectTitle || ('Report #' + reportId));
    }

    var bodyEl = document.getElementById('reportHistoryModalBody');
    if (bodyEl) {
        bodyEl.innerHTML = '<div class="text-center py-5 text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-3 d-block" style="color:#024283;"></i> Loading history for Progress Report #' + reportId + '...</div>';
    }

    var modalEl = document.getElementById('reportApprovalHistoryModal');
    var bsModal = new bootstrap.Modal(modalEl);
    bsModal.show();

    var url = 'progress_reports.php?action=ajax_get_approval_history&prefix=' + encodeURIComponent(currentPrefix) + '&report_id=' + reportId;

    fetch(url)
        .then(function(res) { return res.json(); })
        .then(function(json) {
            if (json.status === 'success') {
                currentReportHistoryData = json.data || [];
                renderReportHistoryTable(reportId, currentReportHistoryData);
            } else {
                if (bodyEl) bodyEl.innerHTML = '<div class="alert alert-danger">Error: ' + escapeHtml(json.message || 'Failed to fetch history') + '</div>';
            }
        })
        .catch(function(err) {
            if (bodyEl) bodyEl.innerHTML = '<div class="alert alert-danger">Network error fetching history logs.</div>';
        });
}

function renderReportHistoryTable(reportId, logs) {
    var bodyEl = document.getElementById('reportHistoryModalBody');
    if (!bodyEl) return;

    if (!logs || logs.length === 0) {
        bodyEl.innerHTML = '<div class="text-center py-5 text-muted"><i class="fas fa-info-circle fa-2x mb-3 d-block" style="color:#64748b;"></i> No approval history entries recorded yet for Progress Report #' + reportId + '.</div>';
        return;
    }

    var html = '<div class="table-responsive">';
    html += '<table class="table table-bordered table-striped table-hover align-middle mb-0" style="font-size:0.875rem;">';
    html += '<thead style="background-color: #f1f5f9;"><tr>';
    html += '<th style="width:50px; text-align:center;">#</th>';
    html += '<th style="width:100px; text-align:center;">ACTION</th>';
    html += '<th style="width:100px; text-align:center;">STATUS</th>';
    html += '<th>REQUESTED BY</th>';
    html += '<th>REQUESTED AT</th>';
    html += '<th>REVIEWED BY</th>';
    html += '<th>REVIEWED AT</th>';
    html += '<th style="width:120px; text-align:center;">DETAILS</th>';
    html += '</tr></thead><tbody>';

    logs.forEach(function(row, index) {
        var actionBadge = row.action_type === 'CREATE' ? '<span class="badge bg-success text-white">CREATE</span>' :
                         (row.action_type === 'UPDATE' ? '<span class="badge bg-warning text-dark">UPDATE</span>' :
                         '<span class="badge bg-danger text-white">' + escapeHtml(row.action_type) + '</span>');

        var isSuperAdminUser = <?= $isSuper ? 'true' : 'false' ?>;
        var isRowInProgress = row.status === 'In Progress' || (isSuperAdminUser && row.status === 'Pending');
        var statusLabel = isRowInProgress ? 'In Progress' : escapeHtml(row.status || 'Pending');
        var statusBadge = row.status === 'Approved' ? '<span class="badge bg-success text-white"><i class="fas fa-check-circle me-1"></i> Approved</span>' :
                         (row.status === 'Rejected' ? '<span class="badge bg-danger text-white"><i class="fas fa-times-circle me-1"></i> Rejected</span>' :
                         '<span class="badge bg-warning badge-in-progress" style="background-color: ' + (isRowInProgress ? '#f59e0b' : '') + ' !important; color: ' + (isRowInProgress ? '#ffffff' : '') + ' !important;"><i class="fas fa-clock me-1"></i> ' + statusLabel + '</span>');

        html += '<tr>';
        html += '<td style="text-align:center; font-weight:bold;">' + (index + 1) + '</td>';
        html += '<td style="text-align:center;">' + actionBadge + '</td>';
        html += '<td style="text-align:center;">' + statusBadge + '</td>';
        html += '<td><i class="fas fa-user me-1 text-muted"></i> <strong>' + escapeHtml(row.requested_by || 'Spoke Admin') + '</strong></td>';
        html += '<td>' + escapeHtml(row.requested_at || '—') + '</td>';
        html += '<td>' + (row.approved_by ? ('<i class="fas fa-user-shield me-1 text-primary"></i> <strong>' + escapeHtml(row.approved_by) + '</strong>') : '<span class="text-muted">—</span>') + '</td>';
        html += '<td>' + escapeHtml(row.approved_at || '—') + '</td>';
        html += '<td style="text-align:center;">';
        html += '<button type="button" class="btn btn-xs btn-outline-secondary" onclick="viewHistoryDiff(' + index + ')" style="font-size:0.75rem; padding: 2px 8px;">';
        html += '<i class="fas fa-eye me-1"></i> View Changes';
        html += '</button>';
        html += '</td>';
        html += '</tr>';

        if (row.rejection_reason) {
            html += '<tr class="table-danger">';
            html += '<td></td>';
            html += '<td colspan="7" class="text-danger small py-1"><strong><i class="fas fa-exclamation-triangle me-1"></i> Rejection Reason:</strong> ' + escapeHtml(row.rejection_reason) + '</td>';
            html += '</tr>';
        }
    });

    html += '</tbody></table></div>';
    bodyEl.innerHTML = html;
}

function viewHistoryDiff(index) {
    var row = currentReportHistoryData[index];
    if (!row) return;

    var titleEl = document.getElementById('reportDiffModalTitle');
    if (titleEl) {
        titleEl.innerHTML = '<i class="fas fa-exchange-alt me-2"></i> Event Details: ' + escapeHtml(row.action_type) + ' #' + row.id;
    }

    var bodyEl = document.getElementById('reportDiffModalBody');
    if (!bodyEl) return;

    var oldData = row.old_data ? JSON.parse(row.old_data) : null;
    var newData = row.new_data ? JSON.parse(row.new_data) : null;

    var fieldLabels = {
        'project_title': 'Project Title',
        'pi_name': 'Principal Investigator (PI)',
        'co_pi_name': 'Co-PI',
        'task_no': 'Task No',
        'work_package_no': 'Work Package No',
        'trl_level': 'Technology Readiness Level (TRL)',
        'trl_notes': 'Technology Readiness Levels (TRLs)',
        'approved_objects': 'Approved Objectives',
        'methodology': 'Methodology',
        'summary_progress': 'Summary of Progress',
        'approval_status': 'Approval Status',
        'interns_trained_count': 'Interns Trained Count'
    };

    var html = '<table class="table table-bordered mb-3 small">';
    html += '<tr><th style="width:30%;">Log ID</th><td>#' + row.id + '</td></tr>';
    html += '<tr><th>Action</th><td>' + escapeHtml(row.action_type) + '</td></tr>';
    html += '<tr><th>Requested By & Date</th><td>' + escapeHtml(row.requested_by) + ' (' + escapeHtml(row.requested_at) + ')</td></tr>';
    html += '<tr><th>Reviewed By & Date</th><td>' + escapeHtml(row.approved_by || '—') + ' (' + escapeHtml(row.approved_at || '—') + ')</td></tr>';
    html += '<tr><th>Status</th><td>' + escapeHtml(row.status) + '</td></tr>';
    if (row.rejection_reason) {
        html += '<tr class="table-danger"><th>Rejection Reason</th><td class="text-danger font-weight-bold">' + escapeHtml(row.rejection_reason) + '</td></tr>';
    }
    html += '</table>';

    html += '<h6 class="font-weight-bold mt-4 mb-2"><i class="fas fa-list me-1 text-primary"></i> Data Field Changes:</h6>';
    html += '<div class="table-responsive"><table class="table table-bordered table-striped align-middle small">';
    html += '<thead class="table-light"><tr><th style="width:30%;">Field Name</th><th>Previous Value</th><th>Proposed / Updated Value</th></tr></thead><tbody>';

    if (row.action_type === 'CREATE') {
        if (newData) {
            for (var k in newData) {
                if (newData.hasOwnProperty(k)) {
                    if (k === 'id' || k === 'created_at' || k.startsWith('selected_')) continue;
                    var label = fieldLabels[k] || k;
                    var val = newData[k];
                    html += '<tr>';
                    html += '<td class="font-weight-bold">' + escapeHtml(label) + '</td>';
                    html += '<td class="text-muted">—</td>';
                    html += '<td class="text-success font-weight-bold">' + escapeHtml(val !== null ? val : 'NULL') + '</td>';
                    html += '</tr>';
                }
            }
        }
    } else {
        var keysSet = {};
        if (oldData) { for (var k in oldData) keysSet[k] = true; }
        if (newData) { for (var k in newData) keysSet[k] = true; }

        for (var k in keysSet) {
            if (k === 'id' || k === 'created_at' || k.startsWith('selected_')) continue;
            var label = fieldLabels[k] || k;
            var oldVal = oldData && oldData[k] !== undefined ? oldData[k] : null;
            var newVal = newData && newData[k] !== undefined ? newData[k] : null;

            var isChanged = String(oldVal) !== String(newVal);
            var bgStyle = isChanged ? 'style="background-color: #fffbeb;"' : '';

            html += '<tr ' + bgStyle + '>';
            html += '<td class="font-weight-bold">' + escapeHtml(label) + '</td>';
            html += '<td class="' + (isChanged ? 'text-danger font-weight-bold' : 'text-muted') + '">' + escapeHtml(oldVal !== null ? oldVal : 'NULL') + '</td>';
            html += '<td class="' + (isChanged ? 'text-success font-weight-bold' : '') + '">' + escapeHtml(newVal !== null ? newVal : 'NULL') + '</td>';
            html += '</tr>';
        }
    }

    html += '</tbody></table></div>';

    bodyEl.innerHTML = html;
    var diffModalEl = document.getElementById('reportDiffModal');
    var diffBsModal = new bootstrap.Modal(diffModalEl);
    diffBsModal.show();
}

function capitalize(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// ── TRL LIVE WORD COUNTER & VALIDATION ──
function updateTrlWordCount() {
    var textarea = document.getElementById('trl_notes_textarea');
    var counter = document.getElementById('trl_word_counter');
    var errorDiv = document.getElementById('trl_word_error');
    if (!textarea || !counter) return 0;

    var val = textarea.value.trim();
    var words = val === '' ? 0 : val.split(/\s+/).filter(function(w) { return w.length > 0; }).length;
    counter.textContent = words + ' / 300 words';

    if (words > 300) {
        counter.style.backgroundColor = '#fee2e2';
        counter.style.color = '#dc2626';
        counter.style.borderColor = '#fca5a5';
        if (errorDiv) errorDiv.style.display = 'block';
    } else if (words >= 250) {
        counter.style.backgroundColor = '#ecfdf5';
        counter.style.color = '#059669';
        counter.style.borderColor = '#6ee7b7';
        if (errorDiv) errorDiv.style.display = 'none';
    } else {
        counter.style.backgroundColor = '#f1f5f9';
        counter.style.color = '#334155';
        counter.style.borderColor = '#cbd5e1';
        if (errorDiv) errorDiv.style.display = 'none';
    }
    return words;
}

document.addEventListener('DOMContentLoaded', function() {
    var textarea = document.getElementById('trl_notes_textarea');
    if (textarea) {
        textarea.addEventListener('input', updateTrlWordCount);
        textarea.addEventListener('keyup', updateTrlWordCount);
        textarea.addEventListener('paste', function() {
            setTimeout(updateTrlWordCount, 50);
        });
        updateTrlWordCount();
    }

    var form = document.getElementById('progressReportForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            var words = updateTrlWordCount();
            if (words > 300) {
                e.preventDefault();
                alert('Technology Readiness Levels (TRLs) description cannot exceed 300 words (currently ' + words + ' words). Please shorten your description before submitting.');
                if (textarea) textarea.focus();
                return false;
            }
        });
    }
});

// ── ATTACHMENT CLIENT-SIDE VALIDATION & CONTROLS ──
function toggleReplaceAttachmentSection() {
    var c = document.getElementById('replaceAttachmentContainer');
    var btn = document.getElementById('btnToggleReplaceAttachment');
    if (!c) return;
    if (c.style.display === 'none' || c.style.display === '') {
        c.style.display = 'block';
        if (btn) btn.innerHTML = '<i class="fas fa-times me-1"></i> Cancel Replace';
    } else {
        c.style.display = 'none';
        var inp = document.getElementById('report_attachment_replace');
        if (inp) inp.value = '';
        if (btn) btn.innerHTML = '<i class="fas fa-sync-alt me-1"></i> Replace';
        var msg = c.querySelector('.attachment-client-msg');
        if (msg) msg.style.display = 'none';
        var successMsg = c.querySelector('.attachment-client-success');
        if (successMsg) successMsg.style.display = 'none';
    }
}

function confirmRemoveReportAttachment() {
    if (confirm('Are you sure you want to remove the current attachment from this progress report?')) {
        var removeForm = document.createElement('form');
        removeForm.method = 'POST';
        removeForm.action = window.location.href;

        var inputCsrf = document.createElement('input');
        inputCsrf.type = 'hidden';
        inputCsrf.name = 'csrf_token';
        inputCsrf.value = '<?= getCsrfToken() ?>';
        removeForm.appendChild(inputCsrf);

        var inputAction = document.createElement('input');
        inputAction.type = 'hidden';
        inputAction.name = 'action';
        inputAction.value = 'remove_attachment';
        removeForm.appendChild(inputAction);

        var inputReportId = document.createElement('input');
        inputReportId.type = 'hidden';
        inputReportId.name = 'report_id';
        inputReportId.value = '<?= (int)$selectedReportId ?>';
        removeForm.appendChild(inputReportId);

        var inputAttachId = document.createElement('input');
        inputAttachId.type = 'hidden';
        inputAttachId.name = 'attachment_id';
        inputAttachId.value = '<?= $activeAttachment ? (int)$activeAttachment['id'] : 0 ?>';
        removeForm.appendChild(inputAttachId);

        document.body.appendChild(removeForm);
        removeForm.submit();
    }
}

function validateAttachmentClientInput(input) {
    if (!input || !input.files || input.files.length === 0) return true;
    var file = input.files[0];
    var maxBytes = 10 * 1024 * 1024; // 10MB
    var allowedExts = ['doc', 'docx', 'jpg', 'jpeg'];

    var fileName = file.name;
    var ext = fileName.split('.').pop().toLowerCase();

    var parent = input.closest('div') || input.parentElement;
    var errorDiv = parent ? parent.querySelector('.attachment-client-msg') : null;
    var successDiv = parent ? parent.querySelector('.attachment-client-success') : null;

    if (allowedExts.indexOf(ext) === -1) {
        if (errorDiv) {
            errorDiv.textContent = 'Invalid file format (.' + ext + '). Only Word documents (.doc, .docx) and JPEG images (.jpg, .jpeg) are supported.';
            errorDiv.style.display = 'block';
        }
        if (successDiv) successDiv.style.display = 'none';
        input.value = '';
        return false;
    }

    if (file.size > maxBytes) {
        if (errorDiv) {
            errorDiv.textContent = 'File size (' + (file.size / (1024*1024)).toFixed(1) + ' MB) exceeds the 10 MB limit. Please select a smaller file.';
            errorDiv.style.display = 'block';
        }
        if (successDiv) successDiv.style.display = 'none';
        input.value = '';
        return false;
    }

    if (errorDiv) errorDiv.style.display = 'none';
    if (successDiv) {
        var sizeText = file.size >= 1048576 ? (file.size / 1048576).toFixed(1) + ' MB' : (file.size / 1024).toFixed(0) + ' KB';
        successDiv.textContent = 'Selected: ' + fileName + ' (' + sizeText + ')';
        successDiv.style.display = 'block';
    }
    return true;
}

// ── RESUMABLE PARTIAL DRAFT & AUTO-SAVE ENGINE ──
var autoSaveTimer = null;
var isSavingDraft = false;
var hasPendingSave = false;
var reportIdVal = <?= (int)$selectedReportId ?>;
var reportPrefixVal = <?= json_encode($reportPrefix ?? $prefix) ?>;
var csrfTokenVal = <?= json_encode(getCsrfToken()) ?>;
var isReportReadOnly = <?= $isReadOnly ? 'true' : 'false' ?>;

function updateAutoSaveIndicator(state, message, timeStr) {
    var indicator = document.getElementById('autoSaveIndicator');
    var iconEl = document.getElementById('autoSaveIcon');
    var textEl = document.getElementById('autoSaveText');
    var timeEl = document.getElementById('autoSaveTime');
    if (!indicator || !iconEl || !textEl) return;

    if (state === 'saving') {
        iconEl.innerHTML = '<i class="fas fa-spinner fa-spin" style="color: #fde047;"></i>';
        textEl.textContent = message || 'Saving draft...';
        if (timeEl) timeEl.textContent = '';
    } else if (state === 'saved') {
        iconEl.innerHTML = '<i class="fas fa-check-circle" style="color: #86efac;"></i>';
        textEl.textContent = message || 'Saved';
        if (timeEl && timeStr) timeEl.textContent = '(' + timeStr + ')';
    } else if (state === 'error') {
        iconEl.innerHTML = '<i class="fas fa-exclamation-triangle" style="color: #fca5a5;"></i>';
        textEl.textContent = message || 'Save failed';
        if (timeEl) timeEl.textContent = '';
    }
}

function updateProgressBar(percent) {
    var pBar = document.getElementById('formProgressBar');
    var pLabel = document.getElementById('formProgressLabel');
    if (pBar) pBar.style.width = percent + '%';
    if (pLabel) pLabel.textContent = 'Completion: ' + percent + '%';
}

function triggerAutoSave(delayMs) {
    if (isReportReadOnly || reportIdVal <= 0) return;
    if (delayMs === undefined) delayMs = 2000;

    if (autoSaveTimer) {
        clearTimeout(autoSaveTimer);
    }

    autoSaveTimer = setTimeout(function() {
        performDraftSave();
    }, delayMs);
}

function performDraftSave(onCompleteCallback) {
    if (isReportReadOnly || reportIdVal <= 0) {
        if (typeof onCompleteCallback === 'function') onCompleteCallback(false);
        return;
    }

    if (isSavingDraft) {
        hasPendingSave = true;
        return;
    }

    var form = document.getElementById('progressReportForm');
    if (!form) return;

    isSavingDraft = true;
    updateAutoSaveIndicator('saving', 'Saving draft...');

    var formData = new FormData(form);
    formData.set('action', 'ajax_save_draft');
    formData.set('report_id', reportIdVal);
    formData.set('csrf_token', csrfTokenVal);

    // Synchronize selected KPI IDs into payload
    ['publications', 'conferences', 'webinars', 'internships', 'patents', 'workshops', 'trainings'].forEach(function(cat) {
        var items = Object.values(selectedItemsMap[cat] || {});
        var ids = items.map(function(it) { return it.id; });
        var fieldName = 'selected_' + (cat === 'workshops' ? 'workshop' : (cat === 'trainings' ? 'training' : cat.replace(/s$/, ''))) + '_ids';
        formData.set(fieldName, JSON.stringify(ids));
    });

    var url = 'progress_reports.php?action=ajax_save_draft&prefix=' + encodeURIComponent(reportPrefixVal);

    fetch(url, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(function(res) { return res.json(); })
    .then(function(json) {
        isSavingDraft = false;
        if (json.status === 'success') {
            updateAutoSaveIndicator('saved', 'Saved', json.updated_at_time || '');
            if (json.completion_percent !== undefined) {
                updateProgressBar(json.completion_percent);
            }
            var headerLastSaved = document.getElementById('headerLastSaved');
            if (headerLastSaved && json.updated_at) {
                headerLastSaved.textContent = json.updated_at;
            }
            if (typeof onCompleteCallback === 'function') onCompleteCallback(true, json);
        } else {
            updateAutoSaveIndicator('error', json.message || 'Save failed');
            if (typeof onCompleteCallback === 'function') onCompleteCallback(false, json);
        }

        if (hasPendingSave) {
            hasPendingSave = false;
            performDraftSave();
        }
    })
    .catch(function(err) {
        isSavingDraft = false;
        updateAutoSaveIndicator('error', 'Network error (retrying)');
        if (typeof onCompleteCallback === 'function') onCompleteCallback(false, err);
        setTimeout(function() {
            if (!isSavingDraft) performDraftSave();
        }, 5000);
    });
}

function triggerManualDraftSave() {
    var btnBottom = document.getElementById('btnBottomSaveDraft');
    var btnHeader = document.getElementById('btnHeaderSaveDraft');
    var origBottom = btnBottom ? btnBottom.innerHTML : '';
    var origHeader = btnHeader ? btnHeader.innerHTML : '';

    if (btnBottom) btnBottom.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Saving...';
    if (btnHeader) btnHeader.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving...';

    performDraftSave(function(success, res) {
        if (btnBottom) {
            btnBottom.innerHTML = success ? '<i class="fas fa-check me-2"></i> Saved!' : origBottom;
            setTimeout(function() {
                if (btnBottom) btnBottom.innerHTML = origBottom || '<i class="fas fa-save me-2"></i> Save Draft';
            }, 2000);
        }
        if (btnHeader) {
            btnHeader.innerHTML = success ? '<i class="fas fa-check me-1"></i> Saved!' : origHeader;
            setTimeout(function() {
                if (btnHeader) btnHeader.innerHTML = origHeader || '<i class="fas fa-save me-1"></i> Save Draft Now';
            }, 2000);
        }
        if (!success && res && res.message) {
            alert('Draft Save: ' + res.message);
        }
    });
}

function confirmSubmitForApproval() {
    var form = document.getElementById('progressReportForm');
    if (!form) return;

    var projTitleInp = form.querySelector('[name="project_title"]');
    var piNameInp    = form.querySelector('[name="pi_name"]');
    var taskNoInp    = form.querySelector('[name="task_no"]');

    var projTitle = projTitleInp ? projTitleInp.value.trim() : '';
    var piName    = piNameInp ? piNameInp.value.trim() : '';
    var taskNo    = taskNoInp ? taskNoInp.value.trim() : '';
    var trlWords  = updateTrlWordCount();

    var missing = [];
    if (!projTitle) missing.push("Project Title");
    if (!piName) missing.push("Principal Investigator (PI) Name");
    if (!taskNo) missing.push("Task ID");

    if (missing.length > 0) {
        // Save current draft so user never loses any work
        performDraftSave();

        var alertMsg = "Cannot submit for approval yet.\n\nThe following mandatory field(s) are required:\n• " + missing.join("\n• ") + "\n\nYour entered work has been saved as a draft. Please complete these fields before final submission.";
        alert(alertMsg);

        if (!projTitle && projTitleInp) {
            projTitleInp.focus();
        } else if (!piName && piNameInp) {
            piNameInp.focus();
        } else if (!taskNo && taskNoInp) {
            taskNoInp.focus();
        }
        return false;
    }

    if (trlWords > 300) {
        alert("Technology Readiness Levels (TRLs) description cannot exceed 300 words (currently " + trlWords + " words). Please shorten your description before submitting.");
        var tArea = document.getElementById('trl_notes_textarea');
        if (tArea) tArea.focus();
        return false;
    }

    if (confirm("Are you sure you want to submit Progress Report #" + reportIdVal + " for approval?\n\nOnce submitted, the report will be locked for review by the Hub Admin.")) {
        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'submit_approval';
        form.appendChild(actionInput);
        form.submit();
    }
}

function confirmResubmitForApproval() {
    var form = document.getElementById('progressReportForm');
    if (!form) return;

    var projTitleInp = form.querySelector('input[name="project_title"]');
    var piNameInp    = form.querySelector('input[name="pi_name"]');
    var taskNoInp    = form.querySelector('input[name="task_no"]');

    var projTitle = projTitleInp ? projTitleInp.value.trim() : '';
    var piName    = piNameInp ? piNameInp.value.trim() : '';
    var taskNo    = taskNoInp ? taskNoInp.value.trim() : '';

    var trlNotesInp = form.querySelector('textarea[name="trl_notes"]');
    var trlVal = trlNotesInp ? trlNotesInp.value.trim() : '';
    var trlWords = trlVal === '' ? 0 : trlVal.split(/\s+/).filter(function(w) { return w.length > 0; }).length;

    var reportIdVal = form.querySelector('input[name="report_id"]') ? form.querySelector('input[name="report_id"]').value : '';

    var missing = [];
    if (!projTitle) missing.push("Project Title");
    if (!piName) missing.push("Principal Investigator (PI) Name");
    if (!taskNo) missing.push("Task ID");

    if (missing.length > 0) {
        performDraftSave();
        alert("Cannot resubmit for approval yet.\n\nThe following mandatory field(s) are required:\n• " + missing.join("\n• ") + "\n\nPlease complete these fields before resubmitting.");
        return false;
    }

    if (trlWords > 300) {
        alert("Technology Readiness Levels (TRLs) description cannot exceed 300 words (currently " + trlWords + " words). Please shorten your description before resubmitting.");
        return false;
    }

    if (confirm("Are you sure you want to resubmit Progress Report #" + reportIdVal + " for approval?\n\nOnce resubmitted, the report will be locked for review by the Hub Admin.")) {
        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'resubmit_approval';
        form.appendChild(actionInput);
        form.submit();
    }
}

function openApproveModal() {
    var m = new bootstrap.Modal(document.getElementById('approveReportModal'));
    m.show();
}

function submitApproveAction() {
    var form = document.getElementById('progressReportForm');
    if (!form) return;
    var actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'approve_report';
    form.appendChild(actionInput);
    form.submit();
}

function openRejectModal() {
    var err = document.getElementById('modalRejectionReasonError');
    if (err) err.classList.add('d-none');
    var txt = document.getElementById('modalRejectionReason');
    if (txt) txt.value = '';
    var m = new bootstrap.Modal(document.getElementById('rejectReportModal'));
    m.show();
}

function submitRejectAction() {
    var form = document.getElementById('progressReportForm');
    var txt = document.getElementById('modalRejectionReason');
    var err = document.getElementById('modalRejectionReasonError');
    var val = txt ? txt.value.trim() : '';

    if (!val) {
        if (err) err.classList.remove('d-none');
        if (txt) txt.focus();
        return false;
    }

    var actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'reject_report';
    form.appendChild(actionInput);

    var reasonInput = document.createElement('input');
    reasonInput.type = 'hidden';
    reasonInput.name = 'rejection_reason';
    reasonInput.value = val;
    form.appendChild(reasonInput);

    form.submit();
}

function openSendCorrectionsModal() {
    var err = document.getElementById('modalCorrectionCommentsError');
    if (err) err.classList.add('d-none');
    var txt = document.getElementById('modalCorrectionComments');
    if (txt) txt.value = '';
    var m = new bootstrap.Modal(document.getElementById('sendCorrectionsModal'));
    m.show();
}

function submitSendCorrectionsAction() {
    var form = document.getElementById('progressReportForm');
    var txt = document.getElementById('modalCorrectionComments');
    var err = document.getElementById('modalCorrectionCommentsError');
    var val = txt ? txt.value.trim() : '';

    if (!val) {
        if (err) err.classList.remove('d-none');
        if (txt) txt.focus();
        return false;
    }

    var actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'request_corrections';
    form.appendChild(actionInput);

    var commInput = document.createElement('input');
    commInput.type = 'hidden';
    commInput.name = 'correction_comments';
    commInput.value = val;
    form.appendChild(commInput);

    form.submit();
}

// Attach automatic input listeners for draft saving
document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('progressReportForm');
    if (form && !isReportReadOnly) {
        var textInputs = form.querySelectorAll('input[type="text"], input[type="number"], textarea');
        textInputs.forEach(function(inp) {
            inp.addEventListener('input', function() {
                triggerAutoSave(2000);
            });
        });
        var checkInputs = form.querySelectorAll('input[type="checkbox"]');
        checkInputs.forEach(function(cb) {
            cb.addEventListener('change', function() {
                triggerAutoSave(300);
            });
        });
    }
});

</script>

<script src="vendor/global/global.min.js"></script>
<script src="vendor/bootstrap-select/js/bootstrap-select.min.js"></script>
<script src="js/custom.min.js"></script>
<script src="js/dlabnav-init.js"></script>
<?php include 'footer.php'; ?>
