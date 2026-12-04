<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

    /**
     * KPI Central Approval & Helper Functions
     */

    /**
     * Creates an entry in approval_requests table for Hub Admin review
     */
    function submitKpiApprovalRequest($pdo, $moduleName, $tableName, $institutePrefix, $recordId, $actionType, $newData, $oldData = null) {
        $requestedBy = $_SESSION['username'] ?? 'unknown_admin';

        $stmt = $pdo->prepare("
            INSERT INTO `approval_requests`
                (module_name, table_name, institute_prefix, record_id, action_type, old_data, new_data, requested_by, requested_at, status)
            VALUES
                (:module_name, :table_name, :institute_prefix, :record_id, :action_type, :old_data, :new_data, :requested_by, NOW(), 'Pending')
        ");

        return $stmt->execute([
            ':module_name'     => $moduleName,
            ':table_name'      => $tableName,
            ':institute_prefix'=> $institutePrefix,
            ':record_id'       => $recordId,
            ':action_type'     => $actionType,
            ':old_data'        => $oldData ? json_encode($oldData, JSON_UNESCAPED_UNICODE) : null,
            ':new_data'        => $newData ? json_encode($newData, JSON_UNESCAPED_UNICODE) : null,
            ':requested_by'    => $requestedBy
        ]);
    }

    /**
     * Approves a KPI request: updates approval_requests log and target table record
     */
    function approveKpiRequest($pdo, $requestId, $approvedBy) {
        // 1. Fetch request
        $stmt = $pdo->prepare("SELECT * FROM `approval_requests` WHERE id = ?");
        $stmt->execute([$requestId]);
        $req = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$req) return false;

        $tableName = $req['table_name'];
        $recordId  = $req['record_id'];

        // 2. Update target table approval_status to 'Approved'
        if ($tableName && $recordId) {
            if ($req['module_name'] === 'Progress Reports') {
                $upd = $pdo->prepare("UPDATE `$tableName` SET `approval_status` = 'Approved', `reviewed_by` = ?, `reviewed_at` = NOW() WHERE id = ?");
                $upd->execute([$approvedBy, $recordId]);

                // Ensure history helper is available and record history
                $helperFile = dirname(__DIR__) . '/includes/progress_reports_helper.php';
                if (file_exists($helperFile)) {
                    require_once $helperFile;
                    if (function_exists('recordProgressReportHistory')) {
                        recordProgressReportHistory($pdo, $req['institute_prefix'], $recordId, 'Submitted', 'Approved', 'Approved', null, 'Hub Admin', $approvedBy, 'Approved via Central Approvals Queue');
                    }
                }
            } else {
                $upd = $pdo->prepare("UPDATE `$tableName` SET `approval_status` = 'Approved' WHERE id = ?");
                $upd->execute([$recordId]);
            }
        }

        // 3. Update approval_requests log
        $updLog = $pdo->prepare("
            UPDATE `approval_requests`
            SET status = 'Approved', approved_by = ?, approved_at = NOW()
            WHERE id = ?
        ");
        return $updLog->execute([$approvedBy, $requestId]);
    }

    /**
     * Rejects a KPI request: updates approval_requests log and target table record
     */
    function rejectKpiRequest($pdo, $requestId, $rejectedBy, $reason) {
        // 1. Fetch request
        $stmt = $pdo->prepare("SELECT * FROM `approval_requests` WHERE id = ?");
        $stmt->execute([$requestId]);
        $req = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$req) return false;

        $tableName  = $req['table_name'];
        $recordId   = $req['record_id'];
        $actionType = $req['action_type'] ?? '';

        // 2. Update target table record (revert fields if UPDATE and old_data available)
        if ($tableName && $recordId) {
            if ($req['module_name'] === 'Progress Reports') {
                $upd = $pdo->prepare("UPDATE `$tableName` SET `approval_status` = 'Rejected', `rejection_reason` = ?, `reviewed_by` = ?, `reviewed_at` = NOW() WHERE id = ?");
                $upd->execute([$reason, $rejectedBy, $recordId]);

                $helperFile = dirname(__DIR__) . '/includes/progress_reports_helper.php';
                if (file_exists($helperFile)) {
                    require_once $helperFile;
                    if (function_exists('recordProgressReportHistory')) {
                        recordProgressReportHistory($pdo, $req['institute_prefix'], $recordId, 'Submitted', 'Rejected', 'Rejected', null, 'Hub Admin', $rejectedBy, $reason);
                    }
                }
            } else {
                $upd = $pdo->prepare("UPDATE `$tableName` SET `approval_status` = 'Rejected' WHERE id = ?");
                $upd->execute([$recordId]);
            }
        }

        // 3. Update approval_requests log
        $updLog = $pdo->prepare("
            UPDATE `approval_requests`
            SET status = 'Rejected', approved_by = ?, approved_at = NOW(), rejection_reason = ?
            WHERE id = ?
        ");
        return $updLog->execute([$rejectedBy, $reason, $requestId]);
    }

    /**
     * Fetches Centralized KPI Data:
     * - If $userPrefix === 'all' (Super Admin only): returns records across all 7 institute tables.
     * - Otherwise: returns ONLY records belonging strictly to the requested $userPrefix institute table.
     */
    function fetchCentralizedKpiDataset($pdo, $moduleSuffix, $userPrefix, $isSuper = false) {
        $prefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];

        // 1. Super Admin viewing All Institutes combined view
        if ($isSuper && $userPrefix === 'all') {
            $combined = [];
            foreach ($prefixes as $p) {
                $tbl = "{$p}_{$moduleSuffix}";
                try {
                    $tableCheck = $pdo->query("SHOW TABLES LIKE '$tbl'");
                    if (!$tableCheck || !$tableCheck->fetch()) continue;
                    $stmt = $pdo->query("SELECT *, '$p' AS institute_prefix FROM `$tbl`");
                    if (!$stmt) continue;
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    if ($rows) {
                        $combined = array_merge($combined, $rows);
                    }
                } catch (Throwable $e) {
                    // Ignore single table errors
                }
            }
            return $combined;
        }

        // 2. Single Institute View (For both Institute Admin and Super Admin viewing a specific institute)
        if (!in_array($userPrefix, $prefixes, true)) {
            return [];
        }

        $tbl = "{$userPrefix}_{$moduleSuffix}";
        try {
            $tableCheck = $pdo->query("SHOW TABLES LIKE '$tbl'");
            if (!$tableCheck || !$tableCheck->fetch()) return [];

            $stmt = $pdo->query("SELECT *, '$userPrefix' AS institute_prefix FROM `$tbl`");
            if (!$stmt) return [];
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Fetches Centralized KPI Data for single-table modules (e.g. collaborations, infrastructure_facilities)
     */
    function fetchSingleTableKpiDataset($pdo, $tableName, $userPrefix, $isSuper = false) {
        try {
            $tableCheck = $pdo->query("SHOW TABLES LIKE '$tableName'");
            if (!$tableCheck || !$tableCheck->fetch()) return [];

            $colsStmt = $pdo->query("SHOW COLUMNS FROM `$tableName`");
            if (!$colsStmt) return [];
            $cols = $colsStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            $hasApprovalStatus = in_array('approval_status', $cols, true);

            if ($isSuper) {
                $stmt = $pdo->query("SELECT * FROM `$tableName`");
                if (!$stmt) return [];
                return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } else {
                if ($hasApprovalStatus) {
                    $stmt = $pdo->prepare("
                        SELECT * FROM `$tableName`
                        WHERE approval_status = 'Approved'
                        OR institute_prefix = ?
                        OR institute_prefix = 'all'
                    ");
                    if (!$stmt) return [];
                    $stmt->execute([$userPrefix]);
                } else {
                    $stmt = $pdo->prepare("
                        SELECT * FROM `$tableName`
                        WHERE institute_prefix = ? OR institute_prefix = 'all'
                    ");
                    if (!$stmt) return [];
                    $stmt->execute([$userPrefix]);
                }
                return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Fetches Public Centralized KPI Data:
     * - Returns approved & published records across specified institute tables.
     * - If $targetPrefix is provided (e.g. 'cuk'), limits queries strictly to that university.
     * - If $targetPrefix is null or 'all', returns records across all 7 institute tables.
     * - Enforces approval_status = 'Approved' (or NULL) AND (publish_status = 1 OR publish_status IS NULL)
     */
    function fetchPublicCentralizedKpiDataset($pdo, $moduleSuffix, $targetPrefix = null) {
        $allPrefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];
        if ($targetPrefix !== null && $targetPrefix !== '' && $targetPrefix !== 'all') {
            $cleanTarget = strtolower(rtrim((string)$targetPrefix, '_'));
            if (in_array($cleanTarget, $allPrefixes, true)) {
                $prefixes = [$cleanTarget];
            } else {
                return [];
            }
        } else {
            $prefixes = $allPrefixes;
        }
        $combined = [];

        foreach ($prefixes as $p) {
            $tbl = "{$p}_{$moduleSuffix}";
            try {
                $check = $pdo->query("SHOW TABLES LIKE '$tbl'");
                if (!$check || !$check->fetch()) continue;

                $colsStmt = $pdo->query("SHOW COLUMNS FROM `$tbl`");
                if (!$colsStmt) continue;
                $cols = $colsStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
                $hasApproval = in_array('approval_status', $cols, true);
                $hasPublish  = in_array('publish_status', $cols, true);

                $whereConditions = [];
                if ($hasApproval) {
                    $whereConditions[] = "(approval_status = 'Approved' OR approval_status IS NULL)";
                }
                if ($hasPublish) {
                    $whereConditions[] = "(publish_status = 1 OR publish_status IS NULL)";
                }

                $whereClause = !empty($whereConditions) ? "WHERE " . implode(' AND ', $whereConditions) : "";
                $stmt = $pdo->query("SELECT *, '$p' AS institute_prefix FROM `$tbl` $whereClause");
                if (!$stmt) continue;
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($rows) {
                    $combined = array_merge($combined, $rows);
                }
            } catch (Throwable $e) {
                // Ignore single table errors
            }
        }

        return $combined;
    }

    /**
     * Fetches Real-time Approval Notifications for Super Admin & Spoke Admins
     */
    function getApprovalNotifications($pdo, $username, $isSuper = false) {
        $notifications = [];
        $pendingCount = 0;

        try {
            if ($isSuper) {
                // 1. Pending count for Super Admin
                $countStmt = $pdo->query("SELECT COUNT(*) FROM `approval_requests` WHERE status = 'Pending'");
                $pendingCount = (int)$countStmt->fetchColumn();

                // 2. Fetch top 15 recent approval requests for Super Admin
                $stmt = $pdo->query("
                    SELECT id, module_name, institute_prefix, action_type, requested_by, requested_at, status, approved_by, approved_at, rejection_reason
                    FROM `approval_requests`
                    ORDER BY COALESCE(approved_at, requested_at) DESC
                    LIMIT 15
                ");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($rows as $r) {
                    $time = $r['approved_at'] ?: $r['requested_at'];
                    if ($r['status'] === 'Pending') {
                        $title = "New Approval Request #" . $r['id'];
                        $message = "Submitted by " . htmlspecialchars($r['requested_by']) . " (" . strtoupper($r['institute_prefix']) . ") for " . htmlspecialchars($r['module_name']) . " [" . $r['action_type'] . "]";
                        $type = "warning";
                    } elseif ($r['status'] === 'Approved') {
                        $title = "Request #" . $r['id'] . " Approved";
                        $message = "Approved by " . htmlspecialchars($r['approved_by'] ?: 'Super Admin') . " (" . htmlspecialchars($r['module_name']) . ")";
                        $type = "success";
                    } else {
                        $title = "Request #" . $r['id'] . " Rejected";
                        $message = "Rejected by " . htmlspecialchars($r['approved_by'] ?: 'Super Admin') . ($r['rejection_reason'] ? ": " . htmlspecialchars($r['rejection_reason']) : "");
                        $type = "danger";
                    }

                    $notifications[] = [
                        'id'           => (int)$r['id'],
                        'title'        => $title,
                        'message'      => $message,
                        'status'       => $r['status'],
                        'action_type'  => $r['action_type'],
                        'module_name'  => $r['module_name'],
                        'institute'    => strtoupper($r['institute_prefix']),
                        'timestamp'    => $time,
                        'type'         => $type,
                        'link'         => 'approvals.php'
                    ];
                }
            } else {
                // 1. Pending count for Spoke Admin
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `approval_requests` WHERE requested_by = ? AND status = 'Pending'");
                $countStmt->execute([$username]);
                $pendingCount = (int)$countStmt->fetchColumn();

                // 2. Fetch top 15 recent approval requests for Spoke Admin
                $stmt = $pdo->prepare("
                    SELECT id, module_name, institute_prefix, action_type, requested_by, requested_at, status, approved_by, approved_at, rejection_reason
                    FROM `approval_requests`
                    WHERE requested_by = ?
                    ORDER BY COALESCE(approved_at, requested_at) DESC
                    LIMIT 15
                ");
                $stmt->execute([$username]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($rows as $r) {
                    $time = $r['approved_at'] ?: $r['requested_at'];
                    if ($r['status'] === 'Pending') {
                        $title = "Request #" . $r['id'] . " Awaiting Review";
                        $message = "Your " . htmlspecialchars($r['action_type']) . " request for " . htmlspecialchars($r['module_name']) . " is pending Hub Admin approval.";
                        $type = "warning";
                    } elseif ($r['status'] === 'Approved') {
                        $title = "Request #" . $r['id'] . " Approved!";
                        $message = "Your request for " . htmlspecialchars($r['module_name']) . " has been approved & published by Hub Admin.";
                        $type = "success";
                    } else {
                        $title = "Request #" . $r['id'] . " Rejected";
                        $message = "Your request for " . htmlspecialchars($r['module_name']) . " was rejected" . ($r['rejection_reason'] ? ": " . htmlspecialchars($r['rejection_reason']) : ".");
                        $type = "danger";
                    }

                    $notifications[] = [
                        'id'           => (int)$r['id'],
                        'title'        => $title,
                        'message'      => $message,
                        'status'       => $r['status'],
                        'action_type'  => $r['action_type'],
                        'module_name'  => $r['module_name'],
                        'institute'    => strtoupper($r['institute_prefix']),
                        'timestamp'    => $time,
                        'type'         => $type,
                        'link'         => 'approvals.php'
                    ];
                }
            }
        } catch (Exception $e) {
            // Silence exception and return empty array
        }

        return [
            'pending_count' => $pendingCount,
            'notifications' => $notifications
        ];
    }

