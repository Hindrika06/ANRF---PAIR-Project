<?php
$bodyClass = 'page-institute';
require_once 'config.php';
require_once __DIR__ . '/admin/config/approval_helper.php';


$logo_map = [
    'University of Hyderabad'         => '3.png',
    'Central University of Karnataka' => 'logos/cuk1.jpg',
    'Kannur University'               => 'logos/ku1.jpg',
    'Mahatma Gandhi University'       => 'logos/mg1.jpg',
    'Osmania University'              => 'logos/ou1.jpg',
    'Sri Venkateswara University'     => 'logos/gan1.jpg',
    'Yogi Vemana University'          => 'logos/yu.jpg',
];
$all_institutes  = array_keys($logo_map);

// Temporary feature toggle: set to false to hide the Progress tab on public Institute page
$enable_progress_tab = false;
$default_tab         = $enable_progress_tab ? 'progress' : 'publications';

// Gracefully handle direct access to ?tab=progress when hidden
if (!$enable_progress_tab && isset($_GET['tab']) && strtolower(trim($_GET['tab'])) === 'progress') {
    $redirectParams = $_GET;
    $redirectParams['tab'] = $default_tab;
    header("Location: institute.php?" . http_build_query($redirectParams), true, 302);
    exit();
}

// 1. Sanitize and fall back to the first university if none is specified or valid
$institute_name = isset($_GET['name']) && in_array(trim($_GET['name']), $all_institutes) ? trim($_GET['name']) : $all_institutes[0];
$active_tab     = isset($_GET['tab'])  ? $_GET['tab']  : $default_tab;
$institute_logo  = $logo_map[$institute_name] ?? 'logos/default.jpg';

// 2. Map the university name to its database table prefix
$prefix_map = [
    'University of Hyderabad'         => 'uoh_',
    'Central University of Karnataka' => 'cuk_',
    'Kannur University'               => 'kannur_',
    'Mahatma Gandhi University'       => 'mgu_',
    'Osmania University'              => 'ou_',
    'Sri Venkateswara University'     => 'svu_',
    'Yogi Vemana University'          => 'yvu_',
];
$prefix = $prefix_map[$institute_name] ?? 'uoh_';
$currPrefixClean = rtrim($prefix, '_');

// 3. Map university name to official verified website
$website_map = [
    'University of Hyderabad'         => 'https://uohyd.ac.in/',
    'Central University of Karnataka' => 'https://cuk.ac.in/',
    'Kannur University'               => 'https://kannuruniversity.ac.in/',
    'Mahatma Gandhi University'       => 'https://www.mgu.ac.in/research/anrf-pair-project/',
    'Osmania University'              => 'https://osmania.ac.in/',
    'Sri Venkateswara University'     => 'https://svuniversity.edu.in/',
    'Yogi Vemana University'          => 'https://yvu.edu.in/',
];
$institute_website = $website_map[$institute_name] ?? 'https://osmania.ac.in/';

// Derive prefix-to-logo and prefix-to-name lookup strictly from existing $prefix_map and $logo_map
$prefix_to_logo = [];
$prefix_to_name = [];
foreach ($prefix_map as $instFullName => $pfx) {
    $cleanKey = strtolower(rtrim($pfx, '_'));
    $prefix_to_logo[$cleanKey] = $logo_map[$instFullName] ?? 'logos/default.jpg';
    $prefix_to_name[$cleanKey] = $instFullName;
}

if (!function_exists('renderInstituteLogosHtml')) {
    function renderInstituteLogosHtml($instPrefixes, $prefixToLogo, $prefixToName) {
        if (empty($instPrefixes)) return '<span class="col-muted">—</span>';

        $instPrefixes = array_values(array_unique(array_filter($instPrefixes)));
        if (empty($instPrefixes)) return '<span class="col-muted">—</span>';

        $cellStyle = 'display:inline-flex;flex-direction:row;align-items:center;justify-content:center;vertical-align:middle;line-height:1;margin:0 auto;';
        $stackStyle = 'display:inline-flex;flex-direction:row;align-items:center;justify-content:center;position:relative;line-height:1;white-space:nowrap;';
        $baseItemStyle = 'display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;min-width:30px;min-height:30px;max-width:30px;max-height:30px;border-radius:50%;background:#ffffff;border:1.5px solid #cbd5e1;box-shadow:0 1px 3px rgba(0,0,0,0.12);overflow:hidden;position:relative;flex-shrink:0;box-sizing:border-box;';
        $imgStyle = 'width:100%;height:100%;max-width:30px;max-height:30px;object-fit:contain;padding:2px;display:block;border-radius:50%;box-sizing:border-box;';

        if (count($instPrefixes) <= 1) {
            // Individual publication: show single institute's existing logo (28-32px)
            $p = strtolower($instPrefixes[0]);
            $logo = htmlspecialchars($prefixToLogo[$p] ?? 'logos/default.jpg');
            $name = htmlspecialchars($prefixToName[$p] ?? strtoupper($p));
            return '<div class="pub-institutes-cell" style="' . $cellStyle . '" title="' . $name . '">'
                 . '<div class="pub-inst-logo-item" style="' . $baseItemStyle . '" title="' . $name . '">'
                 . '<img src="' . $logo . '" alt="' . $name . '" width="30" height="30" style="' . $imgStyle . '" loading="lazy">'
                 . '</div>'
                 . '</div>';
        }

        // Joint publication: 2+ accepted participating institutes (horizontal overlapping stack: 20-30% overlap)
        $html = '<div class="pub-institutes-cell" style="' . $cellStyle . '">';
        $html .= '<div class="pub-logo-stack" style="' . $stackStyle . '">';
        foreach ($instPrefixes as $idx => $p) {
            $p = strtolower($p);
            $logo = htmlspecialchars($prefixToLogo[$p] ?? 'logos/default.jpg');
            $name = htmlspecialchars($prefixToName[$p] ?? strtoupper($p));
            $zIndex = $idx + 1;
            $overlap = ($idx > 0) ? 'margin-left:-8px;border:2px solid #ffffff;' : '';
            $itemStyle = $baseItemStyle . 'z-index:' . $zIndex . ';' . $overlap;

            $html .= '<div class="pub-inst-logo-item" style="' . $itemStyle . '" title="' . $name . '">'
                  . '<img src="' . $logo . '" alt="' . $name . '" width="30" height="30" style="' . $imgStyle . '" loading="lazy">'
                  . '</div>';
        }
        $html .= '</div>'; // .pub-logo-stack
        $html .= '</div>'; // .pub-institutes-cell

        return $html;
    }
}

if (!function_exists('fetchRows')) {
    function fetchRows($pdo, $sql, $params = []) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}

if (!function_exists('renderProgressCellText')) {
    function renderProgressCellText($text) {
        if ($text === null) {
            return '<span class="col-muted">—</span>';
        }
        $trimmed = trim((string)$text);
        if ($trimmed === '' || $trimmed === '—' || $trimmed === '-') {
            return '<span class="col-muted">—</span>';
        }
        return nl2br(htmlspecialchars($trimmed, ENT_QUOTES, 'UTF-8'));
    }
}

// 3. Inject the safe prefix into your queries dynamically
$publications = [];
$patents      = [];
$internships  = [];
$progress     = [];

try {
    if ($prefix === 'uoh_') {
        $publications = fetchRows($pdo, "SELECT * FROM uoh_publications     ORDER BY id DESC");
    } else {
        $publications = fetchRows($pdo, "SELECT * FROM {$prefix}publications     ORDER BY created_at DESC");
    }
} catch (PDOException $e) {}

// Enrich publications with accepted participating institutes from publication_institutes table
// (1 participating institute = Individual; 2+ accepted participating institutes = Joint)
// Pending invitations ('Invited') are strictly excluded
$pubInstitutesLookup = [];
try {
    $hasPITable = (bool)$pdo->query("SHOW TABLES LIKE 'publication_institutes'")->fetchColumn();
    if ($hasPITable && !empty($publications)) {
        $pids = array_filter(array_map(function($pub) { return (int)($pub['id'] ?? 0); }, $publications));
        if (!empty($pids)) {
            $inList = implode(',', $pids);
            $piStmt = $pdo->prepare("
                SELECT publication_id, institute_prefix 
                FROM `publication_institutes` 
                WHERE owner_prefix = :op 
                  AND publication_id IN ($inList) 
                  AND (status = 'Accepted' OR relationship = 'OWNER')
                ORDER BY (relationship = 'OWNER') DESC, id ASC
            ");
            $piStmt->execute([':op' => $currPrefixClean]);
            foreach ($piStmt->fetchAll(PDO::FETCH_ASSOC) as $piRow) {
                $pid = (int)$piRow['publication_id'];
                $ip  = strtolower(trim($piRow['institute_prefix']));
                if ($ip !== '') {
                    $pubInstitutesLookup[$pid][] = $ip;
                }
            }
        }
    }
} catch (Exception $e) {}


try {
    if ($prefix === 'uoh_') {
        $patents      = fetchRows($pdo, "SELECT * FROM uoh_patent           ORDER BY id DESC");
    } else {
        $patents      = fetchRows($pdo, "SELECT * FROM {$prefix}patent           ORDER BY created_at DESC");
    }
} catch (PDOException $e) {}

try {
    if ($prefix === 'uoh_') {
        $internships  = fetchRows($pdo, "SELECT * FROM uoh_internships      ORDER BY created_at DESC");
    } else {
        $internships  = fetchRows($pdo, "SELECT * FROM {$prefix}internships      ORDER BY created_at DESC");
    }
} catch (PDOException $e) {}

try {
    $progTbl = "{$prefix}progress_reports";
    $checkTbl = $pdo->query("SHOW TABLES LIKE '$progTbl'");
    if ($checkTbl && $checkTbl->fetch()) {
        $pCols = $pdo->query("SHOW COLUMNS FROM `$progTbl`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $pWhere = [];
        if (in_array('approval_status', $pCols, true)) {
            $pWhere[] = "(approval_status = 'Approved' OR approval_status IS NULL)";
        }
        if (in_array('publish_status', $pCols, true)) {
            $pWhere[] = "(publish_status = 1 OR publish_status IS NULL)";
        }
        $pWhereSql = !empty($pWhere) ? "WHERE " . implode(' AND ', $pWhere) : "";
        $pOrderSql = in_array('created_at', $pCols, true) ? "ORDER BY created_at DESC" : "ORDER BY id DESC";
        $progress = fetchRows($pdo, "SELECT * FROM `$progTbl` $pWhereSql $pOrderSql");
    }
} catch (PDOException $e) {}

$webinars = [];
$conferences = [];
try {
    $webinars = fetchPublicCentralizedKpiDataset($pdo, 'webinars', $currPrefixClean);
    if (!empty($webinars)) {
        usort($webinars, function($a, $b) {
            $tA = !empty($a['webinar_date']) ? strtotime($a['webinar_date']) : 0;
            $tB = !empty($b['webinar_date']) ? strtotime($b['webinar_date']) : 0;
            return $tB <=> $tA;
        });
    }
} catch (Exception $e) {}

try {
    $conferences = fetchPublicCentralizedKpiDataset($pdo, 'conferences', $currPrefixClean);
    if (!empty($conferences)) {
        usort($conferences, function($a, $b) {
            $dateA = !empty($a['conf_date']) ? $a['conf_date'] : ($a['start_date'] ?? '');
            $dateB = !empty($b['conf_date']) ? $b['conf_date'] : ($b['start_date'] ?? '');
            $tA = !empty($dateA) ? strtotime($dateA) : 0;
            $tB = !empty($dateB) ? strtotime($dateB) : 0;
            return $tB <=> $tA;
        });
    }
} catch (Exception $e) {}

// Normalize database fields across all institutes for rendering compatibility
foreach ($webinars as &$web) {
    $web['speaker_name'] = !empty($web['speaker_name']) ? $web['speaker_name'] : ($web['investigator'] ?? '—');
    $web['affiliation']  = !empty($web['affiliation']) ? $web['affiliation'] : ($web['institute'] ?? '');
    $web['description']  = !empty($web['description']) ? $web['description'] : ($web['content'] ?? '');
    $web['taskno']       = $web['taskno'] ?? null;
    $web['link']         = $web['link'] ?? '';
}
unset($web);

foreach ($conferences as &$conf) {
    $conf['organizer']           = !empty($conf['organizer']) ? $conf['organizer'] : ($conf['organisers'] ?? ($conf['institute'] ?? '—'));
    $conf['start_date']          = !empty($conf['start_date']) ? $conf['start_date'] : ($conf['conf_date'] ?? null);
    $conf['end_date']            = !empty($conf['end_date']) ? $conf['end_date'] : ($conf['conf_date'] ?? null);
    $conf['location']            = !empty($conf['location']) ? $conf['location'] : ($conf['institute'] ?? '—');
    $conf['website_url']         = !empty($conf['website_url']) ? $conf['website_url'] : ($conf['link'] ?? '');
    $conf['taskno']              = $conf['taskno'] ?? null;
    $conf['submission_deadline'] = $conf['submission_deadline'] ?? null;
}
unset($conf);


$tabs = [
    'progress'     => ['label' => 'Progress', 'count' => count($progress),      'icon' => '📋'],
    'publications' => ['label' => 'Publications', 'count' => count($publications),   'icon' => '📄'],
    'patents'      => ['label' => 'Patents',     'count' => count($patents),        'icon' => '🔬'],
    'internships'  => ['label' => 'Internships', 'count' => count($internships),   'icon' => '🎓'],
    'webinars'     => ['label' => 'Webinars',    'count' => count($webinars),       'icon' => '📹'],
    'conferences'  => ['label' => 'Conferences', 'count' => count($conferences),    'icon' => '🏛️'],
];

if (!$enable_progress_tab) {
    unset($tabs['progress']);
}

$tab_labels = [
    'progress'     => ['title' => 'Progress Reports',  'sub' => 'Status updates on active research tasks, covering objectives, methodology, and outcomes to date.'],
    'publications' => ['title' => 'Publications',      'sub' => 'Peer-reviewed journal articles, conference papers, and other scholarly outputs.'],
    'patents'      => ['title' => 'Patents',            'sub' => 'Filed, published, and granted patents arising from the ANRF–PAIR research programme.'],
    'internships'  => ['title' => 'Internships',        'sub' => 'Student training programmes conducted under the supervision of project investigators.'],
    'webinars'     => ['title' => 'Webinars & Online Events', 'sub' => 'Webinars and resource person lectures hosted or conducted under the research project.'],
    'conferences'  => ['title' => 'Conferences & Seminars', 'sub' => 'National and international academic conferences hosted or attended by the research team.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($institute_name) ?> – ANRF-PAIR</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/institute.css?v=<?= filemtime(__DIR__ . '/assets/css/institute.css') ?>" type="text/css">
    <style>
        .pub-institutes-cell { display: inline-flex !important; flex-direction: row !important; align-items: center !important; justify-content: center !important; vertical-align: middle !important; line-height: 1 !important; margin: 0 auto !important; }
        .pub-logo-stack { display: inline-flex !important; flex-direction: row !important; align-items: center !important; justify-content: center !important; position: relative !important; white-space: nowrap !important; line-height: 1 !important; margin: 0 !important; }
        .pub-inst-logo-item { width: 30px !important; height: 30px !important; min-width: 30px !important; min-height: 30px !important; max-width: 30px !important; max-height: 30px !important; border-radius: 50% !important; overflow: hidden !important; background: #ffffff !important; border: 1.5px solid #cbd5e1 !important; box-shadow: 0 1px 3px rgba(0,0,0,0.12) !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; flex-shrink: 0 !important; box-sizing: border-box !important; }
        .pub-logo-stack .pub-inst-logo-item + .pub-inst-logo-item { margin-left: -8px !important; border: 2px solid #ffffff !important; }
        .pub-inst-logo-item img { width: 100% !important; height: 100% !important; max-width: 30px !important; max-height: 30px !important; object-fit: contain !important; padding: 2px !important; display: block !important; border-radius: 50% !important; box-sizing: border-box !important; }
        .inst-logo-link { display: inline-flex; align-items: center; justify-content: center; height: 100%; max-height: 100%; max-width: 100%; text-decoration: none; cursor: pointer; }
        .inst-logo-link:hover { cursor: pointer; }
        .inst-logo-link img { cursor: pointer; }
    </style>

</head>



<?php include 'header.php'; ?>

<div class="inst-wrap">

    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="index.php">Home</a>
        <span class="sep">/</span>
        <a href="index.php#partners">Inst</a>
        <span class="sep">/</span>
        <span class="current"><?= htmlspecialchars($institute_name) ?></span>
    </nav>

    <div class="inst-card" style="margin-top:12px;">
        <div class="inst-logo-wrap">
            <a href="<?= htmlspecialchars($institute_website, ENT_QUOTES, 'UTF-8') ?>" class="inst-logo-link" title="<?= htmlspecialchars($institute_name) ?> Logo">
                <img src="<?= htmlspecialchars($institute_logo) ?>" alt="<?= htmlspecialchars($institute_name) ?> Logo">
            </a>
        </div>
        <div class="inst-meta">
            <h2><?= htmlspecialchars($institute_name) ?></h2>
            <p>Research Portfolio &amp; Database Records — ANRF–PAIR</p>
        </div>
        <div class="inst-switch">
            <label for="instSwitch">Switch Institution</label>
            <select id="instSwitch" onchange="switchInstitute(this.value)">
                <?php foreach ($all_institutes as $inst): ?>
                <option value="<?= htmlspecialchars($inst) ?>" <?= $inst === $institute_name ? 'selected' : '' ?>>
                    <?= htmlspecialchars($inst) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="tab-bar" role="tablist">
        <?php foreach ($tabs as $key => $t): ?>
        <button
            class="tab-btn <?= $active_tab === $key ? 'active' : '' ?>"
            role="tab"
            aria-selected="<?= $active_tab === $key ? 'true' : 'false' ?>"
            aria-controls="panel-<?= $key ?>"
            data-tab="<?= $key ?>"
            onclick="switchTab('<?= $key ?>')"
        ><?= htmlspecialchars($t['label']) ?><span class="tc"><?= $t['count'] ?></span></button>
        <?php endforeach; ?>
    </div>

    <?php if ($enable_progress_tab): ?>
    <!-- PROGRESS TAB -->
    <div class="tab-panel <?= $active_tab === 'progress' ? 'active' : '' ?>" id="panel-progress" role="tabpanel">
        <div class="table-card">
            <div class="table-wrap">
            <?php if ($progress): ?>
            <table>
                <thead><tr>
                    <th style="width:36px;">S.NO</th>
                    <th>Project Title</th>
                    <th>PI / Co-PI</th>
                    <th>Objective</th>
                    <th>Methodology</th>
                    <th>Progress</th>
                </tr></thead>
                <tbody>
                <?php foreach ($progress as $i => $r): ?>
                <?php
                    $valObjective = $r['approved_objects'] 
                        ?? $r['approved_objectives'] 
                        ?? $r['objectives'] 
                        ?? $r['objective'] 
                        ?? '';
                    $valMethodology = $r['methodology'] 
                        ?? $r['methodologies'] 
                        ?? '';
                    $valProgress = $r['summary_progress'] 
                        ?? $r['progress_summary'] 
                        ?? $r['progress'] 
                        ?? $r['summary'] 
                        ?? '';
                ?>
                <tr>
                    <td><div class="row-num"><?= $i + 1 ?></div></td>
                    <td><div class="col-title"><?= htmlspecialchars($r['project_title'] ?? '') ?></div></td>
                    <td>
                        <div class="pi-block">
                            <div><span class="lbl">PI</span><span class="name"><?= htmlspecialchars($r['pi_name'] ?? '') ?></span></div>
                            <?php if (!empty($r['co_pi_name'])): ?>
                            <div><span class="lbl">Co‑PI</span><span class="name"><?= htmlspecialchars($r['co_pi_name']) ?></span></div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="col-muted"><?= renderProgressCellText($valObjective) ?></td>
                    <td class="col-muted"><?= renderProgressCellText($valMethodology) ?></td>
                    <td><?= renderProgressCellText($valProgress) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">No progress reports found.</div>
            <?php endif; ?>
            </div>

            <!-- MOBILE CARD LAYOUT -->
            <div class="card-layout" style="display:none;">
            <?php if ($progress): ?>
                <?php foreach ($progress as $i => $r): ?>
                <?php
                    $valObjective = $r['approved_objects'] 
                        ?? $r['approved_objectives'] 
                        ?? $r['objectives'] 
                        ?? $r['objective'] 
                        ?? '';
                    $valMethodology = $r['methodology'] 
                        ?? $r['methodologies'] 
                        ?? '';
                    $valProgress = $r['summary_progress'] 
                        ?? $r['progress_summary'] 
                        ?? $r['progress'] 
                        ?? $r['summary'] 
                        ?? '';
                ?>
                <div class="card-row <?= $i % 2 === 1 ? 'alt' : '' ?>">
                    <div class="card-header">
                        <div class="card-num"><?= $i + 1 ?></div>
                        <div class="card-title-main"><?= htmlspecialchars($r['project_title'] ?? '') ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Principal Investigator</span>
                        <div class="card-value"><?= htmlspecialchars($r['pi_name'] ?? '') ?></div>
                        <?php if (!empty($r['co_pi_name'])): ?>
                        <div class="card-value" style="margin-top:4px;"><strong>Co-PI:</strong> <?= htmlspecialchars($r['co_pi_name']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Objective</span>
                        <div class="card-value muted"><?= renderProgressCellText($valObjective) ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Methodology</span>
                        <div class="card-value muted"><?= renderProgressCellText($valMethodology) ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Progress</span>
                        <div class="card-value"><?= renderProgressCellText($valProgress) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <div class="empty-state">No progress reports found.</div>
            <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- PUBLICATIONS TAB -->
    <div class="tab-panel <?= $active_tab === 'publications' ? 'active' : '' ?>" id="panel-publications" role="tabpanel">
        <div class="table-card">
            <div class="table-wrap">
            <?php if ($publications): ?>
            <table>
                <thead><tr>
                    <th style="width:36px;">#</th>
                    <th>Task</th>
                    <th>Publication Title</th>
                    <th>Author</th>
                    <th>Journal / Venue</th>
                    <th>Date</th>
                    <th>Impact Factor</th>
                    <th>DOI</th>
                    <th style="width:110px; text-align:center; white-space:nowrap;">Institutes</th>
                </tr></thead>
                <tbody>
                <?php foreach ($publications as $i => $r): 
                    $rowId = (int)($r['id'] ?? 0);
                    $acceptedCollabs = $pubInstitutesLookup[$rowId] ?? [];
                    // Currently selected institute is the primary/owner; combine with accepted collaborator institutes
                    $instList = array_values(array_unique(array_merge([$currPrefixClean], $acceptedCollabs)));
                ?>
                <tr>
                    <td><div class="row-num"><?= $i + 1 ?></div></td>
                    <td><a class="task-link" href="#"><?= htmlspecialchars($r['task_no'] ?? '—') ?></a></td>
                    <td><div class="col-title"><?= htmlspecialchars($r['publication_title']) ?></div></td>
                    <td><?= htmlspecialchars($r['author_name']) ?></td>
                    <td class="col-muted"><?= htmlspecialchars($r['publication_journal']) ?></td>
                    <td class="col-muted" style="white-space:nowrap;"><?= $r['publication_date'] ? date('d M Y', strtotime($r['publication_date'])) : '—' ?></td>
                    <td>
                        <?= $r['impact_factor']
                            ? '<span class="if-pill">'.number_format($r['impact_factor'], 3).'</span>'
                            : '<span class="na-pill">N/A</span>' ?>
                    </td>
                    <td>
                        <?= $r['doi_number']
                            ? '<a class="doi-link" href="https://doi.org/'.htmlspecialchars($r['doi_number']).'" target="_blank">View ↗</a>'
                            : '<span class="col-muted">—</span>' ?>
                    </td>
                    <td style="text-align: center; vertical-align: middle; white-space: nowrap;">
                        <?= renderInstituteLogosHtml($instList, $prefix_to_logo, $prefix_to_name) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">No publications found.</div>
            <?php endif; ?>
            </div>

            <!-- MOBILE CARD LAYOUT -->
            <div class="card-layout" style="display:none;">
            <?php if ($publications): ?>
                <?php foreach ($publications as $i => $r): 
                    $rowId = (int)($r['id'] ?? 0);
                    $acceptedCollabs = $pubInstitutesLookup[$rowId] ?? [];
                    $instList = array_values(array_unique(array_merge([$currPrefixClean], $acceptedCollabs)));
                ?>
                <div class="card-row <?= $i % 2 === 1 ? 'alt' : '' ?>">
                    <div class="card-header">
                        <div class="card-num"><?= $i + 1 ?></div>
                        <div class="card-title-main"><?= htmlspecialchars($r['publication_title']) ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Task</span>
                        <div class="card-inline"><a class="task-link" href="#"><?= htmlspecialchars($r['task_no'] ?? '—') ?></a></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Author</span>
                        <div class="card-value"><?= htmlspecialchars($r['author_name']) ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Journal / Venue</span>
                        <div class="card-value muted"><?= htmlspecialchars($r['publication_journal']) ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Date</span>
                        <div class="card-value muted"><?= $r['publication_date'] ? date('d M Y', strtotime($r['publication_date'])) : '—' ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Impact Factor</span>
                        <div class="card-inline">
                            <?= $r['impact_factor']
                                ? '<span class="if-pill">'.number_format($r['impact_factor'], 3).'</span>'
                                : '<span class="na-pill">N/A</span>' ?>
                        </div>
                    </div>
                    <?php if ($r['doi_number']): ?>
                    <div class="card-section">
                        <span class="card-label">DOI</span>
                        <div class="card-inline">
                            <a class="doi-link" href="https://doi.org/<?= htmlspecialchars($r['doi_number']) ?>" target="_blank">View DOI ↗</a>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="card-section">
                        <span class="card-label">Institutes</span>
                        <div class="card-inline">
                            <?= renderInstituteLogosHtml($instList, $prefix_to_logo, $prefix_to_name) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <div class="empty-state">No publications found.</div>
            <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- PATENTS TAB -->
    <div class="tab-panel <?= $active_tab === 'patents' ? 'active' : '' ?>" id="panel-patents" role="tabpanel">
        <div class="table-card">
            <div class="table-wrap">
            <?php if ($patents): ?>
            <table>
                <thead><tr>
                    <th style="width:36px;">#</th>
                    <th>Patent</th>
                    <th>Inventor(s)</th>
                    <th>Identifiers</th>
                    <th>Country</th>
                    <th>Filed</th>
                    <th>Status</th>
                </tr></thead>
                <tbody>
                <?php foreach ($patents as $i => $r):
                    $status_class = 'b-' . strtolower($r['status']);
                ?>
                <tr>
                    <td><div class="row-num"><?= $i + 1 ?></div></td>
                    <td>
                        <a class="pat-id" href="#"><?= htmlspecialchars($r['patent_id']) ?></a>
                        <div class="col-title"><?= htmlspecialchars($r['patent_title']) ?></div>
                        <?php if (!empty($r['technology_area'])): ?>
                        <span class="tech-tag"><?= htmlspecialchars($r['technology_area']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="inv-main"><?= htmlspecialchars($r['inventor_name']) ?></div>
                        <?php if ($r['co_inventors']): ?>
                        <div class="inv-co">with <?= htmlspecialchars($r['co_inventors']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="id-row">
                            <div class="id-label">App</div>
                            <div class="id-val"><?= htmlspecialchars($r['application_no'] ?? '—') ?></div>
                        </div>
                        <div class="id-row">
                            <div class="id-label">Patent</div>
                            <div class="id-val"><?= $r['patent_no'] ? htmlspecialchars($r['patent_no']) : '<span style="color:#b0bcd4;">—</span>' ?></div>
                        </div>
                    </td>
                    <td style="font-weight:600; color:var(--text-mid); white-space:nowrap;"><?= htmlspecialchars($r['country'] ?? '—') ?></td>
                    <td class="col-muted" style="white-space:nowrap;"><?= $r['filing_date'] ? date('d M Y', strtotime($r['filing_date'])) : '—' ?></td>
                    <td><span class="badge <?= $status_class ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">No patents found.</div>
            <?php endif; ?>
            </div>

            <!-- MOBILE CARD LAYOUT -->
            <div class="card-layout" style="display:none;">
            <?php if ($patents): ?>
                <?php foreach ($patents as $i => $r): ?>
                <?php $status_class = 'b-' . strtolower($r['status']); ?>
                <div class="card-row <?= $i % 2 === 1 ? 'alt' : '' ?>">
                    <div class="card-header">
                        <div class="card-num"><?= $i + 1 ?></div>
                        <div>
                            <a class="pat-id" href="#"><?= htmlspecialchars($r['patent_id']) ?></a>
                            <div class="card-title-main" style="margin-top:2px;"><?= htmlspecialchars($r['patent_title']) ?></div>
                        </div>
                    </div>
                    <?php if (!empty($r['technology_area'])): ?>
                    <div class="card-section">
                        <span class="tech-tag"><?= htmlspecialchars($r['technology_area']) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="card-section">
                        <span class="card-label">Inventor</span>
                        <div class="card-value"><?= htmlspecialchars($r['inventor_name']) ?></div>
                        <?php if ($r['co_inventors']): ?>
                        <div class="card-value muted" style="margin-top:4px; font-size:12px;">Co-inventors: <?= htmlspecialchars($r['co_inventors']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Application No.</span>
                        <div class="card-value"><?= htmlspecialchars($r['application_no'] ?? '—') ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Patent No.</span>
                        <div class="card-value muted"><?= $r['patent_no'] ? htmlspecialchars($r['patent_no']) : '—' ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Country</span>
                        <div class="card-value"><?= htmlspecialchars($r['country'] ?? '—') ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Filed</span>
                        <div class="card-value muted"><?= $r['filing_date'] ? date('d M Y', strtotime($r['filing_date'])) : '—' ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Status</span>
                        <div class="card-inline"><span class="badge <?= $status_class ?>"><?= htmlspecialchars($r['status']) ?></span></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <div class="empty-state">No patents found.</div>
            <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- INTERNSHIPS TAB -->
    <div class="tab-panel <?= $active_tab === 'internships' ? 'active' : '' ?>" id="panel-internships" role="tabpanel">
        <div class="table-card">
            <div class="table-wrap">
            <?php if ($internships): ?>
            <table>
                <thead><tr>
                    <th style="width:36px;">#</th>
                    <th>Task</th>
                    <th>Programme Title</th>
                    <th>Project Investigator</th>
                    <th style="text-align:center;">Students Trained</th>
                    <th style="text-align:center;">Duration (Days)</th>
                    <th>Student Names</th>
                </tr></thead>
                <tbody>
                <?php foreach ($internships as $i => $r): ?>
                <tr>
                    <td><div class="row-num"><?= $i + 1 ?></div></td>
                    <td><a class="task-link" href="#"><?= htmlspecialchars($r['task_no'] ?? '—') ?></a></td>
                    <td><div class="col-title"><?= htmlspecialchars($r['title']) ?></div></td>
                    <td><?= htmlspecialchars($r['project_investigator']) ?></td>
                    <td style="text-align:center;"><span class="big-num"><?= (int)$r['no_students_trained'] ?></span></td>
                    <td style="text-align:center;" class="col-muted"><?= $r['no_days_trained'] ?? '—' ?></td>
                    <td class="col-muted" style="font-size:13px;"><?= htmlspecialchars($r['students_names'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">No internships found.</div>
            <?php endif; ?>
            </div>

            <!-- MOBILE CARD LAYOUT -->
            <div class="card-layout" style="display:none;">
            <?php if ($internships): ?>
                <?php foreach ($internships as $i => $r): ?>
                <div class="card-row <?= $i % 2 === 1 ? 'alt' : '' ?>">
                    <div class="card-header">
                        <div class="card-num"><?= $i + 1 ?></div>
                        <div class="card-title-main"><?= htmlspecialchars($r['title']) ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Task</span>
                        <div class="card-inline"><a class="task-link" href="#"><?= htmlspecialchars($r['task_no'] ?? '—') ?></a></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Project Investigator</span>
                        <div class="card-value"><?= htmlspecialchars($r['project_investigator']) ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Students Trained</span>
                        <div style="text-align:center;"><span class="big-num"><?= (int)$r['no_students_trained'] ?></span></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Duration</span>
                        <div class="card-value muted"><?= $r['no_days_trained'] ?? '—' ?> days</div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Student Names</span>
                        <div class="card-value muted"><?= htmlspecialchars($r['students_names'] ?? '—') ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <div class="empty-state">No internships found.</div>
            <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- WEBINARS TAB -->
    <div class="tab-panel <?= $active_tab === 'webinars' ? 'active' : '' ?>" id="panel-webinars" role="tabpanel">
        <div class="table-card">
            <div class="table-wrap">
            <?php if ($webinars): ?>
            <table>
                <thead><tr>
                    <th style="width:36px;">#</th>
                    <th>Task</th>
                    <th>Webinar Title</th>
                    <th>Speaker &amp; Affiliation</th>
                    <th>Date &amp; Time</th>
                    <th>Link / Description</th>
                </tr></thead>
                <tbody>
                <?php foreach ($webinars as $i => $r): ?>
                <tr>
                    <td><div class="row-num"><?= $i + 1 ?></div></td>
                    <td>
                        <?php if ($r['taskno']): ?>
                            <a class="task-link" href="#"><?= htmlspecialchars($r['taskno']) ?></a>
                        <?php else: ?>
                            <span class="col-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="col-title"><?= htmlspecialchars($r['title']) ?></div>
                        <?php if ($r['description']): ?>
                            <small class="col-muted d-block mt-1" style="font-size: 11px; line-height: 1.3; max-width: 400px;"><?= htmlspecialchars($r['description']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($r['speaker_name']) ?></strong>
                        <?php if ($r['affiliation']): ?>
                            <div class="col-muted" style="font-size: 11.5px;"><?= htmlspecialchars($r['affiliation']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="col-muted" style="white-space:nowrap;"><?= date('d M Y, h:i A', strtotime($r['webinar_date'])) ?></td>
                    <td>
                        <?php if ($r['link']): ?>
                            <a class="doi-link" href="<?= htmlspecialchars($r['link']) ?>" target="_blank" style="padding: 3px 10px; border-radius: 4px; border: 1px solid #bc2121; text-decoration:none; font-size:12px;">Link ↗</a>
                        <?php else: ?>
                            <span class="col-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">No webinars found.</div>
            <?php endif; ?>
            </div>

            <!-- MOBILE CARD LAYOUT FOR WEBINARS -->
            <div class="card-layout" style="display:none;">
            <?php if ($webinars): ?>
                <?php foreach ($webinars as $i => $r): ?>
                <div class="card-row <?= $i % 2 === 1 ? 'alt' : '' ?>">
                    <div class="card-header">
                        <div class="card-num"><?= $i + 1 ?></div>
                        <div class="card-title-main"><?= htmlspecialchars($r['title']) ?></div>
                    </div>
                    <?php if ($r['taskno']): ?>
                    <div class="card-section">
                        <span class="card-label">Task</span>
                        <div class="card-inline"><a class="task-link" href="#"><?= htmlspecialchars($r['taskno']) ?></a></div>
                    </div>
                    <?php endif; ?>
                    <div class="card-section">
                        <span class="card-label">Speaker</span>
                        <div class="card-value"><strong><?= htmlspecialchars($r['speaker_name']) ?></strong></div>
                        <?php if ($r['affiliation']): ?>
                            <div class="card-value muted" style="font-size:11px; margin-top:2px;"><?= htmlspecialchars($r['affiliation']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Date &amp; Time</span>
                        <div class="card-value muted"><?= date('d M Y, h:i A', strtotime($r['webinar_date'])) ?></div>
                    </div>
                    <?php if ($r['description']): ?>
                    <div class="card-section">
                        <span class="card-label">Description</span>
                        <div class="card-value muted" style="font-size:12px;"><?= htmlspecialchars($r['description']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($r['link']): ?>
                    <div class="card-section">
                        <span class="card-label">Registration / Recording</span>
                        <div class="card-inline"><a class="doi-link" href="<?= htmlspecialchars($r['link']) ?>" target="_blank">Access Link ↗</a></div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <div class="empty-state">No webinars found.</div>
            <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- CONFERENCES TAB -->
    <div class="tab-panel <?= $active_tab === 'conferences' ? 'active' : '' ?>" id="panel-conferences" role="tabpanel">
        <div class="table-card">
            <div class="table-wrap">
            <?php if ($conferences): ?>
            <table>
                <thead><tr>
                    <th style="width:36px;">#</th>
                    <th>Task</th>
                    <th>Conference Title</th>
                    <th>Hosting/Participating Org</th>
                    <th>Dates</th>
                    <th>Venue / Location</th>
                    <th>Submission Deadline</th>
                    <th>Action</th>
                </tr></thead>
                <tbody>
                <?php foreach ($conferences as $i => $r): ?>
                <tr>
                    <td><div class="row-num"><?= $i + 1 ?></div></td>
                    <td>
                        <?php if ($r['taskno']): ?>
                            <a class="task-link" href="#"><?= htmlspecialchars($r['taskno']) ?></a>
                        <?php else: ?>
                            <span class="col-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><div class="col-title"><?= htmlspecialchars($r['title']) ?></div></td>
                    <td><?= htmlspecialchars($r['organizer']) ?></td>
                    <td class="col-muted" style="white-space:nowrap;"><?= date('d M Y', strtotime($r['start_date'])) ?> - <?= date('d M Y', strtotime($r['end_date'])) ?></td>
                    <td><span style="font-size:13px;"><i class="fa fa-map-marker text-danger" style="margin-right:3px;"></i><?= htmlspecialchars($r['location']) ?></span></td>
                    <td>
                        <?= $r['submission_deadline'] ? '<span class="text-danger" style="font-weight:600;">'.date('d M Y', strtotime($r['submission_deadline'])).'</span>' : '<span class="col-muted">—</span>' ?>
                    </td>
                    <td>
                        <?php if ($r['website_url']): ?>
                            <a class="doi-link" href="<?= htmlspecialchars($r['website_url']) ?>" target="_blank">Website ↗</a>
                        <?php else: ?>
                            <span class="col-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">No conferences found.</div>
            <?php endif; ?>
            </div>

            <!-- MOBILE CARD LAYOUT FOR CONFERENCES -->
            <div class="card-layout" style="display:none;">
            <?php if ($conferences): ?>
                <?php foreach ($conferences as $i => $r): ?>
                <div class="card-row <?= $i % 2 === 1 ? 'alt' : '' ?>">
                    <div class="card-header">
                        <div class="card-num"><?= $i + 1 ?></div>
                        <div class="card-title-main"><?= htmlspecialchars($r['title']) ?></div>
                    </div>
                    <?php if ($r['taskno']): ?>
                    <div class="card-section">
                        <span class="card-label">Task</span>
                        <div class="card-inline"><a class="task-link" href="#"><?= htmlspecialchars($r['taskno']) ?></a></div>
                    </div>
                    <?php endif; ?>
                    <div class="card-section">
                        <span class="card-label">Hosting/Participating Org</span>
                        <div class="card-value"><?= htmlspecialchars($r['organizer']) ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Dates</span>
                        <div class="card-value muted"><?= date('d M Y', strtotime($r['start_date'])) ?> - <?= date('d M Y', strtotime($r['end_date'])) ?></div>
                    </div>
                    <div class="card-section">
                        <span class="card-label">Venue / Location</span>
                        <div class="card-value"><i class="fa fa-map-marker text-danger" style="margin-right:3px;"></i><?= htmlspecialchars($r['location']) ?></div>
                    </div>
                    <?php if ($r['submission_deadline']): ?>
                    <div class="card-section">
                        <span class="card-label">Submission Deadline</span>
                        <div class="card-value text-danger font-w600"><?= date('d M Y', strtotime($r['submission_deadline'])) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($r['website_url']): ?>
                    <div class="card-section">
                        <span class="card-label">Official Link</span>
                        <div class="card-inline"><a class="doi-link" href="<?= htmlspecialchars($r['website_url']) ?>" target="_blank">Website ↗</a></div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <div class="empty-state">No conferences found.</div>
            <?php endif; ?>
            </div>
        </div>
    </div>

</div><?php include 'footer.php'; ?>
</div>

<script>
const defaultTab = '<?= $default_tab ?>';

function switchTab(key) {
    <?php if (!$enable_progress_tab): ?>
    if (key === 'progress') {
        key = defaultTab;
    }
    <?php endif; ?>
    document.querySelectorAll('.tab-btn').forEach(b => {
        const on = b.dataset.tab === key;
        b.classList.toggle('active', on);
        b.setAttribute('aria-selected', String(on));
    });
    document.querySelectorAll('.tab-panel').forEach(p => {
        p.classList.toggle('active', p.id === 'panel-' + key);
    });
    
    // Toggle table/card layout based on screen size
    const isMobile = window.innerWidth <= 600;
    document.querySelectorAll('.tab-panel.active .table-wrap').forEach(w => {
        w.style.display = isMobile ? 'none' : 'block';
    });
    document.querySelectorAll('.tab-panel.active .card-layout').forEach(c => {
        c.style.display = isMobile ? 'block' : 'none';
    });
    
    const url = new URL(window.location);
    url.searchParams.set('tab', key);
    history.replaceState(null, '', url);
}

function switchInstitute(name) {
    const url = new URL(window.location);
    url.searchParams.set('name', name);
    url.searchParams.set('tab', new URLSearchParams(window.location.search).get('tab') || defaultTab);
    window.location.href = url.toString();
}

// Initial layout setup
function initLayout() {
    const isMobile = window.innerWidth <= 600;
    document.querySelectorAll('.table-wrap').forEach(w => {
        w.style.display = isMobile ? 'none' : 'block';
    });
    document.querySelectorAll('.card-layout').forEach(c => {
        c.style.display = isMobile ? 'block' : 'none';
    });
}

// Handle window resize
window.addEventListener('resize', () => {
    initLayout();
});

// Keyboard support
document.querySelectorAll('.stat-card').forEach(card => {
    card.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') card.click();
    });
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    initLayout();
    switchTab(new URLSearchParams(window.location.search).get('tab') || defaultTab);
});
</script>
</body>
</html>