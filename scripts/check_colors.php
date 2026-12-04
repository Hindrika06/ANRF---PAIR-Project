<?php
/**
 * Verifies that all changed Pages modules, sidebar/header/footer, CSS/JS, and shared includes
 * use ONLY the website's existing palette (no pink, magenta, purple, lavender, or new shades),
 * and that admin/css/pages.css uses CSS custom properties (var(--...)) outside :root.
 */

$allowedHex = array_flip([
    '#000', '#000000',
    '#002b56', '#00897b', '#00c853', '#011c38', '#012447', '#01244a', '#021a34',
    '#024283', '#0369a1', '#039', '#042d57', '#047857', '#059669', '#064380',
    '#064482', '#065f46', '#0856a4', '#09bd3c', '#0b2e5c', '#0d47a1', '#0e7490',
    '#0f3a72', '#0b4c8c', '#0f766e', '#10b981', '#1565c0', '#15803d', '#166534',
    '#16a34a', '#1b3a6b', '#1e3a8a', '#1e40af',
    '#1e88c7', '#22c55e', '#2563eb',
    '#38bdf8', '#3b82f6',
    '#7a0e0e', '#92400e',
    '#991b1b', '#9e1b1b', '#a16207', '#b71c1c', '#b91c1c', '#bbf7d0',
    '#bc2121', '#bfdbfe', '#c62828', '#d1fae5', '#d97706',
    '#dbeafe', '#dc2626', '#dcfce7', '#e3f2fd',
    '#ef4444', '#f0932b', '#f0fdf4', '#f59e0b', '#f5b8b8',
    '#fca5a5', '#fdf2f2', '#fee2e2', '#fef08a', '#fef3c7', '#fef9c3',
    '#ffb300', '#ffca28', '#fff', '#fff5f5', '#fff8f8', '#ffffff',
]);

$allowedRgba = array_flip([
    'rgba(0,0,0,0)', 'rgba(0,0,0,0.03)', 'rgba(0,0,0,0.04)', 'rgba(0,0,0,0.05)', 'rgba(0,0,0,0.06)',
    'rgba(0,0,0,0.08)', 'rgba(0,0,0,0.1)', 'rgba(0,0,0,0.12)', 'rgba(0,0,0,0.15)',
    'rgba(0,0,0,0.18)', 'rgba(0,0,0,0.2)', 'rgba(0,0,0,0.22)', 'rgba(0,0,0,0.25)',
    'rgba(0,0,0,0.6)', 'rgba(0,137,123,0.15)', 'rgba(0,137,123,0.22)',
    'rgba(14,116,144,0.15)', 'rgba(14,116,144,0.22)', 'rgba(14,116,144,0.25)',
    'rgba(14,116,144,0.35)', 'rgba(15,118,110,0.25)', 'rgba(15,118,110,0.35)',
    'rgba(183,28,28,0.25)', 'rgba(183,28,28,0.35)',
    'rgba(188,33,33,0.15)', 'rgba(188,33,33,0.25)', 'rgba(188,33,33,0.3)',
    'rgba(188,33,33,0.35)', 'rgba(188,33,33,0.4)', 'rgba(198,40,40,0.2)',
    'rgba(198,40,40,0.35)', 'rgba(2,66,131,0.04)', 'rgba(2,66,131,0.06)', 'rgba(2,66,131,0.12)',
    'rgba(2,66,131,0.2)', 'rgba(2,66,131,0.25)', 'rgba(2,66,131,0.35)',
    'rgba(2,66,131,0.4)', 'rgba(2,66,131,0.6)', 'rgba(21,128,61,0.25)', 'rgba(21,128,61,0.35)',
    'rgba(220,38,38,0.08)', 'rgba(239,68,68,0.15)', 'rgba(239,68,68,0.2)',
    'rgba(240,147,43,0.15)', 'rgba(240,147,43,0.22)', 'rgba(255,255,255,.7)',
    'rgba(255,255,255,.8)', 'rgba(255,255,255,0)', 'rgba(255,255,255,0.05)',
    'rgba(255,255,255,0.07)', 'rgba(255,255,255,0.08)', 'rgba(255,255,255,0.09)',
    'rgba(255,255,255,0.1)', 'rgba(255,255,255,0.10)', 'rgba(255,255,255,0.12)',
    'rgba(255,255,255,0.15)', 'rgba(255,255,255,0.16)', 'rgba(255,255,255,0.2)',
    'rgba(255,255,255,0.22)', 'rgba(255,255,255,0.25)', 'rgba(255,255,255,0.3)',
    'rgba(255,255,255,0.4)', 'rgba(255,255,255,0.5)', 'rgba(255,255,255,0.7)',
    'rgba(255,255,255,0.75)', 'rgba(255,255,255,0.8)', 'rgba(30,136,199,0.15)',
    'rgba(30,136,199,0.22)', 'rgba(56,189,248,0.35)', 'rgba(56,189,248,0.5)',
    'rgba(8,86,164,0.18)', 'rgba(8,86,164,0.25)', 'rgba(8,86,164,0.3)',
]);

$cssNamedBad = [
    'red', 'blue', 'green', 'yellow', 'orange', 'purple', 'pink', 'magenta', 'lavender',
    'cyan', 'teal', 'navy', 'maroon', 'lime', 'olive', 'aqua', 'fuchsia', 'silver',
    'gray', 'grey', 'darkgray', 'darkgrey', 'lightgray', 'lightgrey', 'slategray',
    'slategrey', 'dimgray', 'dimgrey', 'gainsboro', 'whitesmoke',
    'crimson', 'coral', 'gold', 'indigo', 'violet', 'brown', 'salmon', 'tomato',
];

$root = dirname(__DIR__);
$files = [
    'admin/css/pages.css',
    'admin/js/pages.js',
    'admin/includes/csrf.php',
    'admin/includes/flash.php',
    'admin/includes/list_toolbar.php',
    'admin/includes/empty_state.php',
    'admin/includes/delete_modal.php',
    'admin/includes/view_modal.php',
    'admin/includes/upload_helper.php',
    'admin/sidebar.php',
    'admin/header.php',
    'admin/footer.php',
    'admin/gallery.php',
    'admin/gallery_albums_management.php',
    'admin/event_calendar.php',
    'admin/banner_management.php',
    'admin/announcements_management.php',
    'admin/team_management.php',
    'admin/manage_admins.php',
];

$violations = [];

foreach ($files as $rel) {
    $abs = $root . '/' . $rel;
    if (!file_exists($abs)) {
        $violations[] = "$rel: file not found";
        continue;
    }
    $content = file_get_contents($abs);
    $lines = preg_split("/\r\n|\n|\r/", $content);
    $inRootBlock = false;

    foreach ($lines as $idx => $line) {
        $lineNo = $idx + 1;
        if ($rel === 'admin/css/pages.css') {
            if (strpos($line, ':root') !== false) $inRootBlock = true;
            if ($inRootBlock && strpos($line, '}') !== false) {
                $inRootBlock = false;
                continue;
            }
        }

        if (preg_match_all('/#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})\b/', $line, $m)) {
            foreach ($m[0] as $hex) {
                $lh = strtolower($hex);
                if (!isset($allowedHex[$lh])) {
                    $violations[] = "$rel:$lineNo disallowed hex colour $lh";
                }
                if ($rel === 'admin/css/pages.css' && !$inRootBlock) {
                    $violations[] = "$rel:$lineNo literal hex $lh outside :root (use var(--...))";
                }
            }
        }

        if (preg_match_all('/(?:rgba?|hsla?)\([^)]+\)/i', $line, $m)) {
            foreach ($m[0] as $fn) {
                $norm = preg_replace('/\s+/', '', strtolower($fn));
                if (preg_match('/^hsla?\(\s*(\d+)/', $norm, $hm)) {
                    $hue = (int)$hm[1];
                    if ($hue >= 260 && $hue <= 340) {
                        $violations[] = "$rel:$lineNo disallowed hsl pink/purple hue $norm";
                        continue;
                    }
                }
                if (!isset($allowedRgba[$norm])) {
                    $violations[] = "$rel:$lineNo disallowed rgb/hsl colour $norm";
                }
                if ($rel === 'admin/css/pages.css' && !$inRootBlock) {
                    $violations[] = "$rel:$lineNo literal function colour $norm outside :root (use var(--...))";
                }
            }
        }

        if (preg_match('/(?:background|background-color|color|border-color|outline-color)\s*:\s*([a-zA-Z]+)/i', $line, $nm)) {
            $word = strtolower($nm[1]);
            if (in_array($word, $cssNamedBad, true)) {
                $violations[] = "$rel:$lineNo disallowed named colour '$word'";
            }
        }

        if (preg_match_all('/(?<!\.)\b(text-muted|text-secondary|bg-light|bg-secondary|badge-secondary|border-light)\b/', $line, $bm)) {
            foreach ($bm[1] as $cls) {
                $violations[] = "$rel:$lineNo disallowed grey Bootstrap class '$cls'";
            }
        }
    }
}

if (empty($violations)) {
    echo "0 violations\n";
    exit(0);
}

foreach ($violations as $v) {
    echo "VIOLATION: $v\n";
}
echo count($violations) . " violation(s) found.\n";
exit(1);
