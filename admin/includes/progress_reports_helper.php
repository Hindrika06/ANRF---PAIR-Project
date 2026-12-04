<?php
/**
 * ANRF-PAIR Progress Reports Helper Functions
 * 
 * Provides database schema auto-migration, independent KPI record discovery/search,
 * JSON reference retrieval (single source of truth), and report management.
 */

if (!function_exists('ensureProgressReportsSchema')) {
    /**
     * Ensures all 7 institute progress_reports tables have the required columns.
     */
    function ensureProgressReportsSchema($pdo) {
        static $executed = false;
        if ($executed) return;
        $executed = true;

        ensureProgressReportsAttachmentsTable($pdo);
        ensureProgressReportsMetadataTable($pdo);
        ensureProgressReportsHistoryTable($pdo);

        $prefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];
        $colsToAdd = [
            'work_package_no'          => "VARCHAR(100) DEFAULT NULL",
            'interns_trained_count'    => "INT UNSIGNED NOT NULL DEFAULT 0",
            'trl_level'                => "TINYINT UNSIGNED DEFAULT NULL",
            'trl_notes'                => "TEXT DEFAULT NULL",
            'include_publications'     => "TINYINT(1) NOT NULL DEFAULT 0",
            'include_conferences'      => "TINYINT(1) NOT NULL DEFAULT 0",
            'include_webinars'         => "TINYINT(1) NOT NULL DEFAULT 0",
            'include_internships'      => "TINYINT(1) NOT NULL DEFAULT 0",
            'include_patents'          => "TINYINT(1) NOT NULL DEFAULT 0",
            'include_capacity_building'=> "TINYINT(1) NOT NULL DEFAULT 0",
            'include_workshops'        => "TINYINT(1) NOT NULL DEFAULT 0",
            'include_training'         => "TINYINT(1) NOT NULL DEFAULT 0",
            'include_interns'          => "TINYINT(1) NOT NULL DEFAULT 0",
            'selected_publication_ids' => "TEXT DEFAULT NULL",
            'selected_conference_ids'  => "TEXT DEFAULT NULL",
            'selected_webinar_ids'     => "TEXT DEFAULT NULL",
            'selected_internship_ids'  => "TEXT DEFAULT NULL",
            'selected_patent_ids'      => "TEXT DEFAULT NULL",
            'selected_workshop_ids'    => "TEXT DEFAULT NULL",
            'selected_training_ids'    => "TEXT DEFAULT NULL",
            'workshops_narrative'      => "TEXT DEFAULT NULL",
            'training_narrative'       => "TEXT DEFAULT NULL",
            'correction_comments'      => "TEXT DEFAULT NULL",
            'rejection_reason'         => "TEXT DEFAULT NULL",
            'reviewed_by'              => "VARCHAR(255) DEFAULT NULL",
            'reviewed_at'              => "DATETIME DEFAULT NULL",
        ];

        foreach ($prefixes as $p) {
            $tbl = "{$p}_progress_reports";
            try {
                $chk = $pdo->query("SHOW TABLES LIKE '$tbl'");
                if (!$chk || !$chk->fetch()) continue;

                $colsStmt = $pdo->query("SHOW COLUMNS FROM `$tbl`");
                if (!$colsStmt) continue;
                $existingCols = $colsStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

                foreach ($colsToAdd as $col => $definition) {
                    if (!in_array($col, $existingCols, true)) {
                        $pdo->exec("ALTER TABLE `$tbl` ADD COLUMN `$col` $definition");
                    }
                }

                // Ensure approval_status is VARCHAR(50) to support Draft / Submitted workflow states
                try {
                    $statusCol = $pdo->query("SHOW COLUMNS FROM `$tbl` LIKE 'approval_status'")->fetch(PDO::FETCH_ASSOC);
                    if ($statusCol && stripos($statusCol['Type'], 'enum') !== false) {
                        $pdo->exec("ALTER TABLE `$tbl` MODIFY COLUMN `approval_status` VARCHAR(50) NOT NULL DEFAULT 'Pending'");
                    }
                } catch (Throwable $stEx) {
                    error_log("Notice modifying approval_status on $tbl: " . $stEx->getMessage());
                }
            } catch (Throwable $e) {
                error_log("Schema update notice for $tbl: " . $e->getMessage());
            }
        }
    }
}

if (!function_exists('getAllInstituteProgressReports')) {
    /**
     * Fetches all existing progress reports for an institute or combined for all institutes.
     * Augments each record with draft status, last saved timestamp, completion indicator, and attachment flag.
     */
    function getAllInstituteProgressReports($pdo, $prefix) {
        ensureProgressReportsMetadataTable($pdo);
        $prefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];
        $rawReports = [];

        if ($prefix === 'all') {
            foreach ($prefixes as $p) {
                $tbl = "{$p}_progress_reports";
                try {
                    $chk = $pdo->query("SHOW TABLES LIKE '$tbl'");
                    if (!$chk || !$chk->fetch()) continue;

                    $stmt = $pdo->query("SELECT *, '$p' AS institute_prefix FROM `$tbl` ORDER BY id DESC");
                    if (!$stmt) continue;
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    if ($rows) {
                        $rawReports = array_merge($rawReports, $rows);
                    }
                } catch (Throwable $e) {}
            }
        } else {
            $tbl = "{$prefix}_progress_reports";
            try {
                $chk = $pdo->query("SHOW TABLES LIKE '$tbl'");
                if ($chk && $chk->fetch()) {
                    $stmt = $pdo->query("SELECT *, '$prefix' AS institute_prefix FROM `$tbl` ORDER BY id DESC");
                    if ($stmt) {
                        $rawReports = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    }
                }
            } catch (Throwable $e) {
                $rawReports = [];
            }
        }

        if (empty($rawReports)) {
            return [];
        }

        // Fetch metadata map
        $metaMap = getAllInstituteReportMetadata($pdo, $prefix);

        // Fetch active pending approval requests map
        $pendingMap = [];
        try {
            $penStmt = $pdo->query("SELECT `institute_prefix`, `table_name`, `record_id` FROM `approval_requests` WHERE `module_name` = 'Progress Reports' AND `status` = 'Pending'");
            if ($penStmt) {
                $penRows = $penStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($penRows as $pr) {
                    $instKey = !empty($pr['institute_prefix']) && $pr['institute_prefix'] !== 'all' ? $pr['institute_prefix'] : '';
                    if (!$instKey && !empty($pr['table_name']) && preg_match('/^([a-z0-9]+)_progress_reports$/i', $pr['table_name'], $pm)) {
                        $instKey = strtolower($pm[1]);
                    }
                    if ($instKey && !empty($pr['record_id'])) {
                        $pendingMap[$instKey . '_' . (int)$pr['record_id']] = true;
                    }
                }
            }
        } catch (Throwable $e) {}

        // Fetch active attachments map
        $attMap = [];
        try {
            $attStmt = $pdo->query("SELECT `institute_prefix`, `progress_report_id` FROM `progress_report_attachments`");
            if ($attStmt) {
                $attRows = $attStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($attRows as $ar) {
                    $attMap[$ar['institute_prefix'] . '_' . (int)$ar['progress_report_id']] = true;
                }
            }
        } catch (Throwable $e) {}

        // Augment each report
        $augmented = [];
        foreach ($rawReports as $rep) {
            $rowPrefix = $rep['institute_prefix'] ?? ($prefix !== 'all' ? $prefix : 'uoh');
            $rowId = (int)$rep['id'];
            $mapIdx = $rowPrefix . '_' . $rowId;

            $meta = $metaMap[$mapIdx] ?? null;
            $hasPending = isset($pendingMap[$mapIdx]);
            $hasAtt = isset($attMap[$mapIdx]);

            // Authoritative Status Derivation based on progress_report_metadata.is_draft
            $rawStatus = $rep['approval_status'] ?? 'Draft';
            $isCorrectionsRequired = ($rawStatus === 'Corrections Required');
            $isSubmittedState = in_array($rawStatus, ['Submitted', 'Resubmitted'], true);

            $hasMetaDraft     = ($meta && isset($meta['is_draft']) && (int)$meta['is_draft'] === 1);
            $hasMetaSubmitted = ($meta && isset($meta['is_draft']) && (int)$meta['is_draft'] === 0);

            if ($isCorrectionsRequired) {
                // 1. Corrections Required: open for Spoke Admin editing
                $isDraft = true;
                $hasPending = false;
                $rep['approval_status'] = 'Corrections Required';
            } elseif ($hasMetaDraft) {
                // 2. Authoritative Draft: metadata is_draft = 1 overrides underlying table status
                $isDraft = true;
                $hasPending = false;
                $rep['approval_status'] = 'Draft';
            } elseif ($rawStatus === 'Approved') {
                // 3. Approved: read-only
                $isDraft = false;
                $hasPending = false;
                $rep['approval_status'] = 'Approved';
            } elseif ($rawStatus === 'Rejected') {
                // 4. Rejected: read-only
                $isDraft = false;
                $hasPending = false;
                $rep['approval_status'] = 'Rejected';
            } elseif ($hasMetaSubmitted || $isSubmittedState || $rawStatus === 'Pending') {
                // 5. Genuine submitted report awaiting review: locked for Spoke Admin
                $isDraft = false;
                $hasPending = true;
                $rep['approval_status'] = ($rawStatus === 'Resubmitted') ? 'Resubmitted' : 'Submitted';
            } else {
                // Default fallback
                $isDraft = true;
                $hasPending = false;
                $rep['approval_status'] = 'Draft';
            }

            $rep['is_draft'] = $isDraft;
            $rep['is_corrections_required'] = $isCorrectionsRequired;
            $rep['has_pending_approval'] = $hasPending;
            $rep['has_attachment'] = $hasAtt;
            $rep['last_saved_at'] = $meta['last_saved_at'] ?? ($rep['updated_at'] ?? $rep['created_at']);
            $rep['completion_percent'] = isset($meta['completion_percent']) ? (int)$meta['completion_percent'] : calculateProgressReportCompletion($rep);

            $augmented[] = $rep;
        }

        // Sort by last_saved_at DESC, then id DESC
        usort($augmented, function($a, $b) {
            $tA = strtotime($a['last_saved_at'] ?? ($a['updated_at'] ?? $a['created_at'])) ?: (int)$a['id'];
            $tB = strtotime($b['last_saved_at'] ?? ($b['updated_at'] ?? $b['created_at'])) ?: (int)$b['id'];
            if ($tA === $tB) {
                return (int)$b['id'] <=> (int)$a['id'];
            }
            return $tB <=> $tA;
        });

        return $augmented;
    }
}

if (!function_exists('getKpiCategoryTableName')) {
    function getKpiCategoryTableName($prefix, $category) {
        $category = strtolower(trim($category));
        if ($category === 'workshops') $category = 'conferences';
        if ($category === 'trainings' || $category === 'training') $category = 'webinars';
        
        $validMap = [
            'publications' => "{$prefix}_publications",
            'conferences'  => "{$prefix}_conferences",
            'webinars'     => "{$prefix}_webinars",
            'internships'  => "{$prefix}_internships",
            'patents'      => "{$prefix}_patents",
        ];
        return $validMap[$category] ?? null;
    }
}

if (!function_exists('searchKpiCategoryRecords')) {
    /**
     * Searches existing KPI records for selection modals WITHOUT Task-ID restriction.
     */
    function searchKpiCategoryRecords($pdo, $prefix, $category, $searchQuery = '') {
        $tbl = getKpiCategoryTableName($prefix, $category);
        if (!$tbl) return [];

        try {
            $chk = $pdo->query("SHOW TABLES LIKE '$tbl'");
            if (!$chk || !$chk->fetch()) return [];

            $colsStmt = $pdo->query("SHOW COLUMNS FROM `$tbl`");
            if (!$colsStmt) return [];
            $existingCols = $colsStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

            $sql = "SELECT * FROM `$tbl` WHERE 1=1";
            $params = [];

            $searchQuery = trim($searchQuery);
            if ($searchQuery !== '') {
                $term = "%{$searchQuery}%";
                $cat = strtolower(trim($category));

                $targetFields = [];
                if ($cat === 'publications') {
                    $targetFields = ['publication_title', 'author_name', 'publication_journal', 'doi_number', 'task_no'];
                } elseif ($cat === 'conferences' || $cat === 'workshops') {
                    $targetFields = ['title', 'organisers', 'institute', 'investigator', 'taskno', 'task_no'];
                } elseif ($cat === 'webinars' || $cat === 'trainings' || $cat === 'training') {
                    $targetFields = ['title', 'speaker_name', 'affiliation', 'organisers', 'institute', 'investigator', 'taskno', 'task_no'];
                } elseif ($cat === 'internships') {
                    $targetFields = ['title', 'project_investigator', 'students_names', 'task_no'];
                } elseif ($cat === 'patents') {
                    $targetFields = ['patent_title', 'inventor_name', 'patent_number', 'application_number', 'task_no'];
                }

                $validFields = array_values(array_intersect($targetFields, $existingCols));
                if (!empty($validFields)) {
                    $whereClauses = [];
                    foreach ($validFields as $f) {
                        $whereClauses[] = "`$f` LIKE ?";
                        $params[] = $term;
                    }
                    $sql .= " AND (" . implode(' OR ', $whereClauses) . ")";
                }
            }

            $sql .= " ORDER BY id DESC LIMIT 100";
            $stmt = $pdo->prepare($sql);
            if (!$stmt) return [];
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $formatted = [];
            $catKey = strtolower(trim($category));
            foreach ($rows as $r) {
                $item = [
                    'id' => (int)$r['id'],
                    'task_no' => $r['task_no'] ?? ($r['taskno'] ?? ''),
                ];

                if ($catKey === 'publications') {
                    $item['title'] = $r['publication_title'] ?? 'Untitled Publication';
                    $sub = [];
                    if (!empty($r['author_name'])) $sub[] = "Authors: " . $r['author_name'];
                    if (!empty($r['publication_journal'])) $sub[] = "Journal: " . $r['publication_journal'];
                    if (!empty($r['publication_date'])) $sub[] = "Date: " . date('d M Y', strtotime($r['publication_date']));
                    if (!empty($r['doi_number'])) $sub[] = "DOI: " . $r['doi_number'];
                    $item['subtitle'] = implode(' | ', $sub);
                } elseif ($catKey === 'conferences' || $catKey === 'workshops') {
                    $item['title'] = $r['title'] ?? 'Untitled Event';
                    $sub = [];
                    if (!empty($r['organisers'])) $sub[] = "Organizers: " . $r['organisers'];
                    if (!empty($r['conf_date'])) $sub[] = "Date: " . date('d M Y', strtotime($r['conf_date']));
                    if (!empty($r['institute'])) $sub[] = "Venue: " . $r['institute'];
                    $item['subtitle'] = implode(' | ', $sub);
                } elseif ($catKey === 'webinars' || $catKey === 'trainings' || $catKey === 'training') {
                    $item['title'] = $r['title'] ?? 'Untitled Webinar / Training';
                    $sub = [];
                    if (!empty($r['speaker_name'])) $sub[] = "Speaker: " . $r['speaker_name'];
                    if (!empty($r['webinar_date'])) $sub[] = "Date: " . date('d M Y', strtotime($r['webinar_date']));
                    if (!empty($r['organisers'])) $sub[] = "Organizers: " . $r['organisers'];
                    if (!empty($r['affiliation'])) $sub[] = "Affiliation: " . $r['affiliation'];
                    $item['subtitle'] = implode(' | ', $sub);
                } elseif ($catKey === 'internships') {
                    $item['title'] = $r['title'] ?? 'Untitled Internship Program';
                    $sub = [];
                    if (!empty($r['project_investigator'])) $sub[] = "PI: " . $r['project_investigator'];
                    if (!empty($r['no_students_trained'])) $sub[] = "Interns: " . $r['no_students_trained'];
                    if (!empty($r['students_names'])) $sub[] = "Students: " . $r['students_names'];
                    $item['subtitle'] = implode(' | ', $sub);
                } elseif ($catKey === 'patents') {
                    $item['title'] = $r['patent_title'] ?? 'Untitled Patent';
                    $sub = [];
                    if (!empty($r['inventor_name'])) $sub[] = "Inventor(s): " . $r['inventor_name'];
                    if (!empty($r['patent_number'])) $sub[] = "Patent No: " . $r['patent_number'];
                    if (!empty($r['application_number'])) $sub[] = "App No: " . $r['application_number'];
                    if (!empty($r['patent_status'])) $sub[] = "Status: " . $r['patent_status'];
                    $item['subtitle'] = implode(' | ', $sub);
                }

                $formatted[] = $item;
            }

            return $formatted;
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('getKpiCategoryRecordsByIds')) {
    /**
     * Retrieves full KPI record rows for a specific list of integer IDs (READ-ONLY).
     */
    function getKpiCategoryRecordsByIds($pdo, $prefix, $category, $ids) {
        if (empty($ids) || !is_array($ids)) return [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) return [];

        $tbl = getKpiCategoryTableName($prefix, $category);
        if (!$tbl) return [];

        try {
            $chk = $pdo->query("SHOW TABLES LIKE '$tbl'");
            if (!$chk || !$chk->fetch()) return [];

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT * FROM `$tbl` WHERE id IN ($placeholders)");
            if (!$stmt) return [];
            $stmt->execute($ids);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Sort rows in order of original IDs array
            $idMap = [];
            foreach ($rows as $r) {
                $idMap[(int)$r['id']] = $r;
            }

            $sorted = [];
            foreach ($ids as $id) {
                if (isset($idMap[$id])) {
                    $sorted[] = $idMap[$id];
                }
            }
            return $sorted;
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('getInstituteTaskIds')) {
    function getInstituteTaskIds($pdo, $prefix) {
        $taskMap = [];
        $tables = [
            "{$prefix}_publications" => ['task_no'],
            "{$prefix}_conferences"  => ['taskno', 'task_no'],
            "{$prefix}_webinars"     => ['taskno', 'task_no'],
            "{$prefix}_internships"  => ['task_no'],
            "{$prefix}_patents"      => ['task_no'],
            "{$prefix}_progress_reports" => ['task_no'],
        ];

        foreach ($tables as $tbl => $possibleCols) {
            try {
                $chk = $pdo->query("SHOW TABLES LIKE '$tbl'");
                if (!$chk || !$chk->fetch()) continue;

                $colsStmt = $pdo->query("SHOW COLUMNS FROM `$tbl`");
                if (!$colsStmt) continue;
                $cols = $colsStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

                foreach ($possibleCols as $c) {
                    if (in_array($c, $cols, true)) {
                        $rowStmt = $pdo->query("SELECT DISTINCT `$c` FROM `$tbl` WHERE `$c` IS NOT NULL AND TRIM(`$c`) != ''");
                        if ($rowStmt) {
                            $rows = $rowStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
                            foreach ($rows as $r) {
                                $t = trim($r);
                                if ($t !== '') $taskMap[$t] = true;
                            }
                        }
                        break;
                    }
                }
            } catch (Throwable $e) {}
        }

        $tasks = array_keys($taskMap);
        natsort($tasks);
        return array_values($tasks);
    }
}

if (!function_exists('getReportsForTask')) {
    function getReportsForTask($pdo, $prefix, $taskId) {
        $tbl = "{$prefix}_progress_reports";
        try {
            $chk = $pdo->query("SHOW TABLES LIKE '$tbl'");
            if (!$chk || !$chk->fetch()) return [];
            $stmt = $pdo->prepare("SELECT * FROM `$tbl` WHERE task_no = ? ORDER BY id DESC");
            if (!$stmt) return [];
            $stmt->execute([$taskId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('getStandardTrlLevels')) {
    /**
     * Standard 9-Level Technology Readiness Levels (TRLs) Structure
     * 
     * @return array<int, array{level: int, name: string, title: string, description: string, stage: string, badge_color: string}>
     */
    function getStandardTrlLevels() {
        return [
            1 => [
                'level'       => 1,
                'name'        => 'TRL 1',
                'title'       => 'Basic principles observed',
                'description' => 'Lowest level of technology readiness. Scientific research begins to be translated into applied research and development. Initial scientific observations are reported.',
                'stage'       => 'Basic Research',
            ],
            2 => [
                'level'       => 2,
                'name'        => 'TRL 2',
                'title'       => 'Technology concept formulated',
                'description' => 'Invention begins. Once basic principles are observed, practical applications can be invented. Applications are speculative, and there may be no proof or detailed analysis to support the assumptions.',
                'stage'       => 'Concept Formulation',
            ],
            3 => [
                'level'       => 3,
                'name'        => 'TRL 3',
                'title'       => 'Experimental proof of concept',
                'description' => 'Active research and development is initiated. This includes analytical studies and laboratory studies to physically validate the analytical predictions of separate elements of the technology.',
                'stage'       => 'Proof of Concept',
            ],
            4 => [
                'level'       => 4,
                'name'        => 'TRL 4',
                'title'       => 'Technology validated in the laboratory',
                'description' => 'Basic technological components are integrated to establish that they will work together in a laboratory environment. Relatively low fidelity compared with the eventual system.',
                'stage'       => 'Lab Validation',
            ],
            5 => [
                'level'       => 5,
                'name'        => 'TRL 5',
                'title'       => 'Technology validated in a relevant environment',
                'description' => 'Reliability of technology increases significantly. The basic technological components are integrated with reasonably realistic supporting elements so they can be tested in a simulated environment.',
                'stage'       => 'Relevant Validation',
            ],
            6 => [
                'level'       => 6,
                'name'        => 'TRL 6',
                'title'       => 'Technology demonstrated in a relevant environment',
                'description' => 'Representative model or prototype system is tested in a relevant environment. Represents a major step up in a technology\'s demonstrated readiness toward operational application.',
                'stage'       => 'Demonstration',
            ],
            7 => [
                'level'       => 7,
                'name'        => 'TRL 7',
                'title'       => 'System prototype demonstrated in an operational environment',
                'description' => 'Prototype near or at planned operational system. Represents a major step up from TRL 6 by requiring demonstration of an actual system prototype in an operational environment.',
                'stage'       => 'Prototype in Field',
            ],
            8 => [
                'level'       => 8,
                'name'        => 'TRL 8',
                'title'       => 'System complete and qualified',
                'description' => 'Technology has been proven to work in its final form and under expected conditions. In almost all cases, this TRL represents the end of true system development.',
                'stage'       => 'System Qualified',
            ],
            9 => [
                'level'       => 9,
                'name'        => 'TRL 9',
                'title'       => 'Actual system proven in an operational environment',
                'description' => 'Actual application of the technology in its final form and under mission conditions, such as those encountered in operational test and evaluation. Ready for full deployment.',
                'stage'       => 'Proven / Commercial',
            ],
        ];
    }
}

if (!function_exists('getTrlInfo')) {
    /**
     * Fetches metadata for a specific TRL level.
     * 
     * @param int|string|null $level
     * @return array|null
     */
    function getTrlInfo($level) {
        if ($level === null || $level === '') return null;
        $levels = getStandardTrlLevels();
        $lvl = (int)$level;
        return $levels[$lvl] ?? null;
    }
}

if (!function_exists('ensureProgressReportsMetadataTable')) {

    /**

     * Ensures the progress_report_metadata table exists.

     */

    function ensureProgressReportsMetadataTable($pdo) {

        static $executed = false;

        if ($executed) return;

        $executed = true;



        try {

            $sql = "CREATE TABLE IF NOT EXISTS `progress_report_metadata` (

                `id` INT AUTO_INCREMENT PRIMARY KEY,

                `institute_prefix` VARCHAR(20) NOT NULL,

                `progress_report_id` INT NOT NULL,

                `is_draft` TINYINT(1) NOT NULL DEFAULT 1,

                `completion_percent` INT NOT NULL DEFAULT 0,

                `last_saved_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

                UNIQUE KEY `uniq_inst_rep` (`institute_prefix`, `progress_report_id`),

                INDEX `idx_draft` (`institute_prefix`, `is_draft`)

            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

            $pdo->exec($sql);

        } catch (Throwable $e) {

            error_log("Failed to ensure progress_report_metadata table: " . $e->getMessage());

        }

    }

}



if (!function_exists('calculateProgressReportCompletion')) {

    /**

     * Calculates completion percentage (0 - 100%) for a progress report.

     * Evaluates Report Details, KPIs, Capacity Building, TRL description, and Attachments.

     */

    function calculateProgressReportCompletion($report) {

        if (!$report || !is_array($report)) return 0;

        $score = 0;



        // 1. Report Details (70% total)

        $title = trim($report['project_title'] ?? '');

        if ($title !== '' && $title !== 'Draft Progress Report') {

            $score += 15;

        }

        if (!empty(trim($report['pi_name'] ?? ''))) {

            $score += 10;

        }

        if (!empty(trim($report['task_no'] ?? ''))) {

            $score += 10;

        }

        if (!empty(trim($report['work_package_no'] ?? ''))) {

            $score += 5;

        }

        if (!empty(trim($report['approved_objects'] ?? ''))) {

            $score += 10;

        }

        if (!empty(trim($report['methodology'] ?? ''))) {

            $score += 10;

        }

        if (!empty(trim($report['summary_progress'] ?? ''))) {

            $score += 10;

        }



        // 2. Selected KPIs (10%)

        $hasKpis = false;

        $kpiCols = ['selected_publication_ids', 'selected_conference_ids', 'selected_webinar_ids', 'selected_internship_ids', 'selected_patent_ids', 'selected_workshop_ids', 'selected_training_ids'];

        foreach ($kpiCols as $kc) {

            $ids = json_decode($report[$kc] ?? '[]', true);

            if (!empty($ids) && is_array($ids)) {

                $hasKpis = true;

                break;

            }

        }

        if ($hasKpis) {

            $score += 10;

        }



        // 3. Capacity Building (10%)

        if (!empty($report['include_workshops']) || !empty($report['include_training']) || !empty($report['include_interns']) || !empty($report['interns_trained_count'])) {

            $score += 10;

        }



        // 4. Technology Readiness Levels (5%)

        $trlNotes = trim($report['trl_notes'] ?? ($report['training_narrative'] ?? ($report['workshops_narrative'] ?? '')));

        if ($trlNotes !== '' || !empty($report['trl_level'])) {

            $score += 5;

        }



        // 5. Attachment (5%)

        if (!empty($report['has_attachment'])) {

            $score += 5;

        }



        return min(100, $score);

    }

}



if (!function_exists('updateProgressReportMetadata')) {

    /**

     * Inserts or updates progress_report_metadata.

     */

    function updateProgressReportMetadata($pdo, $prefix, $reportId, $isDraft, $completionPercent) {

        ensureProgressReportsMetadataTable($pdo);

        try {

            $stmt = $pdo->prepare("

                INSERT INTO `progress_report_metadata`

                    (`institute_prefix`, `progress_report_id`, `is_draft`, `completion_percent`, `last_saved_at`, `created_at`)

                VALUES

                    (:prefix, :report_id, :is_draft, :completion, NOW(), NOW())

                ON DUPLICATE KEY UPDATE

                    `is_draft` = VALUES(`is_draft`),

                    `completion_percent` = VALUES(`completion_percent`),

                    `last_saved_at` = NOW()

            ");

            return $stmt->execute([

                ':prefix'     => $prefix,

                ':report_id'  => (int)$reportId,

                ':is_draft'   => $isDraft ? 1 : 0,

                ':completion' => max(0, min(100, (int)$completionPercent))

            ]);

        } catch (Throwable $e) {

            error_log("Failed to update progress report metadata: " . $e->getMessage());

            return false;

        }

    }

}



if (!function_exists('getProgressReportMetadata')) {

    /**

     * Retrieves metadata for a single progress report.

     */

    function getProgressReportMetadata($pdo, $prefix, $reportId) {

        ensureProgressReportsMetadataTable($pdo);

        try {

            $stmt = $pdo->prepare("

                SELECT * FROM `progress_report_metadata`

                WHERE `institute_prefix` = :prefix AND `progress_report_id` = :report_id

                LIMIT 1

            ");

            $stmt->execute([':prefix' => $prefix, ':report_id' => (int)$reportId]);

            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        } catch (Throwable $e) {

            return null;

        }

    }

}



if (!function_exists('getAllInstituteReportMetadata')) {

    /**

     * Retrieves all metadata rows for an institute (or all institutes).

     */

    function getAllInstituteReportMetadata($pdo, $prefix) {

        ensureProgressReportsMetadataTable($pdo);

        try {

            if ($prefix === 'all') {

                $stmt = $pdo->query("SELECT * FROM `progress_report_metadata`");

            } else {

                $stmt = $pdo->prepare("SELECT * FROM `progress_report_metadata` WHERE `institute_prefix` = ?");

                $stmt->execute([$prefix]);

            }

            $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            $map = [];

            foreach ($rows as $r) {

                $map[$r['institute_prefix'] . '_' . (int)$r['progress_report_id']] = $r;

            }

            return $map;

        } catch (Throwable $e) {

            return [];

        }

    }

}



if (!function_exists('hasPendingApprovalRequest')) {

    /**

     * Checks if an active Pending approval request exists for a report.

     */

    function hasPendingApprovalRequest($pdo, $prefix, $reportId) {

        try {

            $table = "{$prefix}_progress_reports";

            $stmt = $pdo->prepare("

                SELECT id FROM `approval_requests`

                WHERE `module_name` = 'Progress Reports'

                  AND `record_id` = :record_id

                  AND `status` = 'Pending'

                  AND (`institute_prefix` = :prefix OR `table_name` = :table_name)

                LIMIT 1

            ");

            $stmt->execute([

                ':record_id'  => (int)$reportId,

                ':prefix'     => $prefix,

                ':table_name' => $table

            ]);

            return (bool)$stmt->fetchColumn();

        } catch (Throwable $e) {

            return false;

        }

    }

}



if (!function_exists('ensureProgressReportsAttachmentsTable')) {
    /**
     * Ensures the progress_report_attachments table exists.
     */
    function ensureProgressReportsAttachmentsTable($pdo) {
        static $executed = false;
        if ($executed) return;
        $executed = true;

        try {
            $sql = "CREATE TABLE IF NOT EXISTS `progress_report_attachments` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `institute_prefix` VARCHAR(20) NOT NULL,
                `progress_report_id` INT NOT NULL,
                `original_filename` VARCHAR(255) NOT NULL,
                `stored_filename` VARCHAR(255) NOT NULL,
                `file_path` VARCHAR(500) NOT NULL,
                `mime_type` VARCHAR(100) NOT NULL,
                `file_size` INT UNSIGNED NOT NULL,
                `uploaded_by` VARCHAR(100) NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_report` (`institute_prefix`, `progress_report_id`),
                INDEX `idx_stored_name` (`stored_filename`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            $pdo->exec($sql);
        } catch (Throwable $e) {
            error_log("Failed to ensure progress_report_attachments table: " . $e->getMessage());
        }
    }
}

if (!function_exists('getProgressReportAttachment')) {
    /**
     * Fetches the active attachment record for a specific progress report.
     */
    function getProgressReportAttachment($pdo, $prefix, $reportId) {
        $reportId = (int)$reportId;
        if ($reportId <= 0) return null;
        try {
            ensureProgressReportsAttachmentsTable($pdo);
        ensureProgressReportsMetadataTable($pdo);
            $stmt = $pdo->prepare("
                SELECT * FROM `progress_report_attachments`
                WHERE `institute_prefix` = :prefix AND `progress_report_id` = :report_id
                ORDER BY `id` DESC LIMIT 1
            ");
            $stmt->execute([
                ':prefix'    => $prefix,
                ':report_id' => $reportId
            ]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('getProgressReportAttachmentById')) {
    /**
     * Fetches an attachment by its primary key ID.
     */
    function getProgressReportAttachmentById($pdo, $attachmentId) {
        $attachmentId = (int)$attachmentId;
        if ($attachmentId <= 0) return null;
        try {
            ensureProgressReportsAttachmentsTable($pdo);
        ensureProgressReportsMetadataTable($pdo);
            $stmt = $pdo->prepare("SELECT * FROM `progress_report_attachments` WHERE `id` = ? LIMIT 1");
            $stmt->execute([$attachmentId]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('validateAttachmentUpload')) {
    /**
     * Rigorously validates an uploaded progress report attachment.
     * Enforces file extension, MIME type, file size limit (10MB), and executable rejection.
     * 
     * @param array $file $_FILES item
     * @return array{valid: bool, mime?: string, ext?: string, error?: string, size?: int, original_name?: string}
     */
    function validateAttachmentUpload($file) {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['valid' => false, 'error' => 'Invalid file upload parameter.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    return ['valid' => false, 'error' => 'File size exceeds maximum allowed upload limit (10 MB).'];
                case UPLOAD_ERR_PARTIAL:
                    return ['valid' => false, 'error' => 'File was only partially uploaded. Please try again.'];
                case UPLOAD_ERR_NO_FILE:
                    return ['valid' => false, 'error' => 'No file was uploaded.'];
                default:
                    return ['valid' => false, 'error' => 'File upload error (Code: ' . (int)$file['error'] . ').'];
            }
        }

        $maxBytes = 10 * 1024 * 1024; // 10 MB
        if ((int)$file['size'] > $maxBytes || (isset($file['tmp_name']) && file_exists($file['tmp_name']) && filesize($file['tmp_name']) > $maxBytes)) {
            return ['valid' => false, 'error' => 'File size exceeds 10 MB limit. Please select a smaller file.'];
        }

        if ((int)$file['size'] <= 0) {
            return ['valid' => false, 'error' => 'Uploaded file is empty.'];
        }

        $origName = trim(basename($file['name']));
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        $allowedExtensions = ['doc', 'docx', 'jpg', 'jpeg'];
        if (!in_array($ext, $allowedExtensions, true)) {
            return ['valid' => false, 'error' => 'Unsupported file format (.' . htmlspecialchars($ext) . '). Only Word documents (.doc, .docx) and JPEG images (.jpg, .jpeg) are supported.'];
        }

        // Reject dangerous double extensions or script patterns
        if (preg_match('/\.(php[0-9]?|phtml|phar|exe|sh|pl|py|cgi|asp|aspx|jsp|bat|cmd|vbs|msi|dll|bin)(\.|$)/i', $origName)) {
            return ['valid' => false, 'error' => 'Executable and script file uploads are strictly prohibited.'];
        }

        // Server-side MIME verification using finfo
        if (!function_exists('finfo_open') || !is_readable($file['tmp_name'])) {
            return ['valid' => false, 'error' => 'Server could not inspect the uploaded file. Please contact administrator.'];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower(trim((string)finfo_file($finfo, $file['tmp_name'])));
        finfo_close($finfo);

        $allowedMimes = [
            'jpg'  => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'docx' => [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/x-zip'
            ],
            'doc'  => [
                'application/msword',
                'application/x-msword',
                'application/vnd.ms-word',
                'application/octet-stream',
                'application/cdfv2'
            ]
        ];

        $validMimesForExt = $allowedMimes[$ext] ?? [];
        if (!in_array($detectedMime, $validMimesForExt, true)) {
            return [
                'valid' => false,
                'error' => 'File content does not match the expected format for ".' . $ext . '" (Detected MIME: ' . htmlspecialchars($detectedMime) . ').'
            ];
        }

        return [
            'valid'         => true,
            'mime'          => $detectedMime,
            'ext'           => $ext,
            'size'          => (int)$file['size'],
            'original_name' => $origName
        ];
    }
}

if (!function_exists('storeProgressReportAttachment')) {
    /**
     * Securely stores an uploaded file and creates an attachment record.
     * Prevents overwrites, generates unique server-side filenames, and protects folder.
     */
    function storeProgressReportAttachment($pdo, $file, $prefix, $reportId, $uploadedBy) {
        $val = validateAttachmentUpload($file);
        if (!$val['valid']) {
            throw new InvalidArgumentException($val['error']);
        }

        $targetDir = dirname(__DIR__, 2) . '/uploads/progress_reports_attachments/';
        if (!is_dir($targetDir)) {
            if (!mkdir($targetDir, 0777, true) && !is_dir($targetDir)) {
                throw new RuntimeException("Could not create attachments storage directory.");
            }
            @chmod($targetDir, 0777);
        }

        // Guarantee .htaccess protection in the uploads directory
        $htaccessPath = $targetDir . '.htaccess';
        if (!file_exists($htaccessPath)) {
            $htaccessContent = "# Deny direct HTTP web access to progress reports attachments\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n";
            @file_put_contents($htaccessPath, $htaccessContent);
        }

        $ext = $val['ext'];
        // Generate a cryptographically secure, unique server-side filename
        $storedName = 'pra_' . $prefix . '_' . (int)$reportId . '_' . bin2hex(random_bytes(12)) . '_' . time() . '.' . $ext;
        $destFullPath = $targetDir . $storedName;

        // Ensure file does not overwrite any existing file
        while (file_exists($destFullPath)) {
            $storedName = 'pra_' . $prefix . '_' . (int)$reportId . '_' . bin2hex(random_bytes(12)) . '_' . time() . '.' . $ext;
            $destFullPath = $targetDir . $storedName;
        }

        $saved = is_uploaded_file($file['tmp_name']) ? move_uploaded_file($file['tmp_name'], $destFullPath) : copy($file['tmp_name'], $destFullPath);
        if (!$saved) {
            throw new RuntimeException("Could not save uploaded attachment file. Please verify folder permissions.");
        }

        $relPath = 'uploads/progress_reports_attachments/' . $storedName;

        ensureProgressReportsAttachmentsTable($pdo);
        ensureProgressReportsMetadataTable($pdo);

        // Delete any existing active attachment record for this report to maintain one active attachment
        $pdo->prepare("DELETE FROM `progress_report_attachments` WHERE `institute_prefix` = ? AND `progress_report_id` = ?")
            ->execute([$prefix, (int)$reportId]);

        $stmt = $pdo->prepare("
            INSERT INTO `progress_report_attachments`
                (`institute_prefix`, `progress_report_id`, `original_filename`, `stored_filename`, `file_path`, `mime_type`, `file_size`, `uploaded_by`, `created_at`)
            VALUES
                (:prefix, :report_id, :orig_name, :stored_name, :file_path, :mime, :file_size, :uploaded_by, NOW())
        ");

        $stmt->execute([
            ':prefix'      => $prefix,
            ':report_id'   => (int)$reportId,
            ':orig_name'   => $val['original_name'],
            ':stored_name' => $storedName,
            ':file_path'   => $relPath,
            ':mime'        => $val['mime'],
            ':file_size'   => $val['size'],
            ':uploaded_by' => $uploadedBy ?: 'admin'
        ]);

        return getProgressReportAttachment($pdo, $prefix, $reportId);
    }
}

if (!function_exists('removeProgressReportAttachment')) {
    /**
     * Removes an attachment associated with a progress report.
     */
    function removeProgressReportAttachment($pdo, $prefix, $reportId, $attachmentId = null) {
        ensureProgressReportsAttachmentsTable($pdo);
        ensureProgressReportsMetadataTable($pdo);
        if ($attachmentId && (int)$attachmentId > 0) {
            $stmt = $pdo->prepare("DELETE FROM `progress_report_attachments` WHERE `id` = ? AND `institute_prefix` = ? AND `progress_report_id` = ?");
            return $stmt->execute([(int)$attachmentId, $prefix, (int)$reportId]);
        } else {
            $stmt = $pdo->prepare("DELETE FROM `progress_report_attachments` WHERE `institute_prefix` = ? AND `progress_report_id` = ?");
            return $stmt->execute([$prefix, (int)$reportId]);
        }
    }
}

if (!function_exists('formatAttachmentFileSize')) {
    /**
     * Human-readable file size formatter.
     */
    function formatAttachmentFileSize($bytes) {
        $bytes = (float)$bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0) . ' KB';
        }
        return (int)$bytes . ' B';
    }
}

if (!function_exists('ensureProgressReportsHistoryTable')) {
    /**
     * Ensures the progress_report_history table exists for immutable audit logging.
     */
    function ensureProgressReportsHistoryTable($pdo) {
        static $historyChecked = false;
        if ($historyChecked) return;
        $historyChecked = true;

        $sql = "CREATE TABLE IF NOT EXISTS `progress_report_history` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `institute_prefix` VARCHAR(20) NOT NULL,
            `report_id` INT NOT NULL,
            `previous_status` VARCHAR(50) NOT NULL,
            `new_status` VARCHAR(50) NOT NULL,
            `action_performed` VARCHAR(50) NOT NULL,
            `user_id` INT DEFAULT NULL,
            `user_role` VARCHAR(50) NOT NULL,
            `username` VARCHAR(255) NOT NULL,
            `comments` TEXT DEFAULT NULL,
            `edit_summary` TEXT DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_report` (`institute_prefix`, `report_id`),
            INDEX `idx_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            error_log("Error ensuring progress_report_history table: " . $e->getMessage());
        }
    }
}

if (!function_exists('recordProgressReportHistory')) {
    /**
     * Records an immutable entry in the progress_report_history audit log.
     */
    function recordProgressReportHistory($pdo, $prefix, $reportId, $prevStatus, $newStatus, $action, $userId, $userRole, $username, $comments = null, $editSummary = null) {
        ensureProgressReportsHistoryTable($pdo);
        try {
            $stmt = $pdo->prepare("
                INSERT INTO `progress_report_history`
                    (`institute_prefix`, `report_id`, `previous_status`, `new_status`, `action_performed`, `user_id`, `user_role`, `username`, `comments`, `edit_summary`, `created_at`)
                VALUES
                    (:prefix, :report_id, :prev_status, :new_status, :action, :user_id, :user_role, :username, :comments, :edit_summary, NOW())
            ");
            return $stmt->execute([
                ':prefix'       => $prefix,
                ':report_id'    => (int)$reportId,
                ':prev_status'  => (string)$prevStatus,
                ':new_status'   => (string)$newStatus,
                ':action'       => (string)$action,
                ':user_id'      => $userId ? (int)$userId : null,
                ':user_role'    => (string)$userRole,
                ':username'     => (string)$username,
                ':comments'     => $comments ? trim($comments) : null,
                ':edit_summary' => $editSummary ? trim($editSummary) : null,
            ]);
        } catch (Throwable $e) {
            error_log("Failed to record progress report history: " . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('getProgressReportHistory')) {
    /**
     * Retrieves full immutable approval & edit audit history for a progress report.
     */
    function getProgressReportHistory($pdo, $prefix, $reportId) {
        ensureProgressReportsHistoryTable($pdo);
        try {
            if ($prefix === 'all') {
                $stmt = $pdo->prepare("
                    SELECT * FROM `progress_report_history`
                    WHERE `report_id` = :report_id
                    ORDER BY `created_at` ASC, `id` ASC
                ");
                $stmt->execute([':report_id' => (int)$reportId]);
            } else {
                $stmt = $pdo->prepare("
                    SELECT * FROM `progress_report_history`
                    WHERE `report_id` = :report_id AND `institute_prefix` = :prefix
                    ORDER BY `created_at` ASC, `id` ASC
                ");
                $stmt->execute([
                    ':report_id' => (int)$reportId,
                    ':prefix'    => $prefix
                ]);
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log("Failed to retrieve progress report history: " . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('isValidReportTransition')) {
    /**
     * Validates whether a state transition is permitted by role and lifecycle policy.
     */
    function isValidReportTransition($currentStatus, $newStatus, $isSuperAdmin) {
        $curr = trim((string)$currentStatus);
        $next = trim((string)$newStatus);

        if ($curr === '') {
            $curr = 'Draft';
        }

        // Self transitions (e.g. Save Draft, or Admin Edit Report without changing status)
        if ($curr === $next) {
            if ($isSuperAdmin) return true;
            return in_array($curr, ['Draft', 'Corrections Required'], true);
        }

        if (!$isSuperAdmin) {
            // Spoke Admin transitions:
            // Draft -> Submitted
            // Corrections Required -> Resubmitted
            if ($curr === 'Draft' && $next === 'Submitted') {
                return true;
            }
            if ($curr === 'Corrections Required' && $next === 'Resubmitted') {
                return true;
            }
            return false;
        } else {
            // Super Admin / Hub Admin transitions:
            // Submitted -> Approved | Rejected | Corrections Required
            // Resubmitted -> Approved | Rejected | Corrections Required
            // Draft -> Submitted | Approved
            if (in_array($curr, ['Submitted', 'Pending'], true)) {
                return in_array($next, ['Approved', 'Rejected', 'Corrections Required'], true);
            }
            if ($curr === 'Resubmitted') {
                return in_array($next, ['Approved', 'Rejected', 'Corrections Required'], true);
            }
            if ($curr === 'Draft') {
                return in_array($next, ['Submitted', 'Approved'], true);
            }
            if ($curr === 'Corrections Required') {
                return in_array($next, ['Approved', 'Rejected', 'Resubmitted'], true);
            }
            return false;
        }
    }
}

if (!function_exists('getReportStatusBadgeHtml')) {
    /**
     * Renders a badge HTML element conforming to existing styling and theme.
     */
    function getReportStatusBadgeHtml($status, $isSuper = false) {
        $st = trim((string)$status);
        if ($st === 'Approved') {
            return '<span class="badge-approved-tag"><i class="fa-solid fa-circle-check me-1"></i>Approved</span>';
        }
        if ($st === 'Rejected') {
            return '<span class="badge-rejected-tag"><i class="fa-solid fa-circle-xmark me-1"></i>Rejected</span>';
        }
        if ($st === 'Corrections Required') {
            return '<span class="badge-corrections-tag" style="background-color: #fef3c7 !important; color: #92400e !important; font-size: 10px; font-weight: 700; border: 1px solid #fde68a !important; border-radius: 6px; padding: 4px 8px; display: inline-flex; align-items: center; gap: 4px;"><i class="fa-solid fa-triangle-exclamation me-1" style="color: #d97706;"></i>Corrections Required</span>';
        }
        if ($st === 'Resubmitted') {
            return '<span class="badge-in-progress-tag" style="background-color: #f59e0b !important; color: #ffffff !important;"><i class="fa-solid fa-arrows-rotate me-1"></i>Resubmitted</span>';
        }
        if ($st === 'Submitted' || $st === 'Pending') {
            if ($isSuper) {
                return '<span class="badge-in-progress-tag" style="background-color: #f59e0b !important; color: #ffffff !important;"><i class="fa-solid fa-clock me-1"></i>In Progress</span>';
            }
            return '<span class="badge-pending-tag"><i class="fa-solid fa-clock me-1"></i>Pending Approval</span>';
        }
        // Default Draft
        return '<span class="badge-draft-tag" style="background-color: #f1f5f9; color: #475569; font-size: 10px; font-weight: 700; border: 1px solid #cbd5e1; border-radius: 6px; padding: 4px 8px; display: inline-flex; align-items: center; gap: 4px;"><i class="fa-solid fa-file-pen me-1"></i>Draft</span>';
    }
}

if (!function_exists('deleteDraftProgressReport')) {
    /**
     * Safely and permanently deletes an unsubmitted draft progress report, its metadata,
     * and its associated uploaded attachments from database and server filesystem.
     *
     * @param PDO $pdo
     * @param string $prefix Institute prefix (e.g., 'uoh')
     * @param int $reportId Progress report ID
     * @param array $outFilesystemWarnings Reference to array collecting any unlink warnings
     * @return array ['success' => bool, 'message' => string]
     */
    function deleteDraftProgressReport($pdo, $prefix, $reportId, array &$outFilesystemWarnings = []) {
        $outFilesystemWarnings = [];
        $prefix = strtolower(trim((string)$prefix));
        $reportId = (int)$reportId;

        $allowedPrefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];
        if (!in_array($prefix, $allowedPrefixes, true) || $reportId <= 0) {
            return ['success' => false, 'message' => 'Invalid institute prefix or report ID.'];
        }

        // Strict role check: Spoke Admin can only delete drafts for their own institute
        if (function_exists('canEditInstitute') && !canEditInstitute($prefix)) {
            return ['success' => false, 'message' => 'Access denied: You are not authorized to delete reports for this institute.'];
        }

        $table = "{$prefix}_progress_reports";

        // 1. Fetch underlying report record
        try {
            $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = ?");
            $stmt->execute([$reportId]);
            $reportData = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'Database error while checking report: ' . $e->getMessage()];
        }

        if (!$reportData) {
            return ['success' => false, 'message' => "Progress Report #{$reportId} does not exist or has already been removed."];
        }

        $rawStatus = $reportData['approval_status'] ?? 'Draft';

        // 2. Metadata check: require exactly one valid metadata record with is_draft = 1
        ensureProgressReportsMetadataTable($pdo);
        try {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `progress_report_metadata` WHERE `institute_prefix` = ? AND `progress_report_id` = ?");
            $countStmt->execute([$prefix, $reportId]);
            $metaCount = (int)$countStmt->fetchColumn();
        } catch (Throwable $e) {
            return ['success' => false, 'message' => "Database error while validating report metadata: " . $e->getMessage()];
        }

        if ($metaCount !== 1) {
            return ['success' => false, 'message' => "Cannot delete Progress Report #{$reportId}: Report metadata is missing or ambiguous."];
        }

        $metaRow = getProgressReportMetadata($pdo, $prefix, $reportId);
        if (!$metaRow || !isset($metaRow['is_draft'])) {
            return ['success' => false, 'message' => "Cannot delete Progress Report #{$reportId}: Report metadata is missing or ambiguous."];
        }

        if ((int)$metaRow['is_draft'] !== 1) {
            return ['success' => false, 'message' => "Cannot delete Progress Report #{$reportId}: Only draft reports can be deleted."];
        }

        // 3. Strict submission & lock guards
        // Never allow deletion of reports with active pending approval requests
        if (function_exists('hasPendingApprovalRequest') && hasPendingApprovalRequest($pdo, $prefix, $reportId)) {
            return ['success' => false, 'message' => "Cannot delete Progress Report #{$reportId}: Report has been submitted for approval and is locked."];
        }

        // Protect all genuinely submitted, resubmitted, approved, rejected and corrections-required reports
        $protectedStatuses = ['Approved', 'Rejected', 'Corrections Required', 'Submitted', 'Resubmitted'];
        if (in_array($rawStatus, $protectedStatuses, true)) {
            return ['success' => false, 'message' => "Cannot delete Progress Report #{$reportId}: Report status is '{$rawStatus}'. Only unsubmitted drafts can be deleted."];
        }

        // Genuine drafts in the resumable draft architecture may have approval_status = 'Draft' or 'Pending' (the database column default)
        if (!in_array($rawStatus, ['Draft', 'Pending'], true)) {
            return ['success' => false, 'message' => "Cannot delete Progress Report #{$reportId}: Report status is '{$rawStatus}'. Only unsubmitted drafts can be deleted."];
        }

        // 4. Gather associated attachment files for filesystem deletion
        $attachmentFilesToDelete = [];
        try {
            ensureProgressReportsAttachmentsTable($pdo);
            $attStmt = $pdo->prepare("SELECT id, stored_filename, file_path FROM `progress_report_attachments` WHERE `institute_prefix` = ? AND `progress_report_id` = ?");
            $attStmt->execute([$prefix, $reportId]);
            $attachments = $attStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $targetDir = realpath(dirname(__DIR__, 2) . '/uploads/progress_reports_attachments');
            foreach ($attachments as $att) {
                $storedName = basename($att['stored_filename']);
                if ($targetDir && $storedName !== '') {
                    $candidatePath = realpath($targetDir . DIRECTORY_SEPARATOR . $storedName);
                    if ($candidatePath && file_exists($candidatePath) && strpos($candidatePath, $targetDir) === 0) {
                        $attachmentFilesToDelete[] = $candidatePath;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log("Error scanning attachments for draft #{$reportId}: " . $e->getMessage());
        }

        // 5. Atomic Database Deletion Transaction
        try {
            $pdo->beginTransaction();

            $pdo->prepare("DELETE FROM `$table` WHERE id = ?")->execute([$reportId]);
            $pdo->prepare("DELETE FROM `progress_report_metadata` WHERE `institute_prefix` = ? AND `progress_report_id` = ?")->execute([$prefix, $reportId]);
            $pdo->prepare("DELETE FROM `progress_report_attachments` WHERE `institute_prefix` = ? AND `progress_report_id` = ?")->execute([$prefix, $reportId]);

            try {
                $pdo->prepare("DELETE FROM `progress_report_history` WHERE `institute_prefix` = ? AND `progress_report_id` = ?")->execute([$prefix, $reportId]);
            } catch (Throwable $th) {
                // Table might not exist or have records for drafts
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'message' => 'Database error during deletion: ' . $e->getMessage()];
        }

        // 6. Filesystem Cleanup
        foreach ($attachmentFilesToDelete as $fPath) {
            if (file_exists($fPath)) {
                if (!@unlink($fPath)) {
                    $outFilesystemWarnings[] = basename($fPath);
                }
            }
        }

        return ['success' => true, 'message' => "Draft Progress Report #{$reportId} and its associated attachments were permanently deleted."];
    }
}

