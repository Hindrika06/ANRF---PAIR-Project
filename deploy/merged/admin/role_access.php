<?php
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("Location: dashboard.php");
    exit();
}
$adminAllowedPrefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];
$adminPrefixLabels = [
    'all' => 'All Institutes',
    'cuk' => 'CUK',
    'kannur' => 'Kannur',
    'mgu' => 'MGU',
    'ou' => 'OU',
    'svu' => 'SVU',
    'uoh' => 'UoH',
    'yvu' => 'YVU',
];
$adminPrefixFullNames = [
    'all' => 'All Institutes (Combined View)',
    'cuk' => 'Central University of Karnataka',
    'kannur' => 'Kannur University',
    'mgu' => 'Mahatma Gandhi University',
    'ou' => 'Osmania University',
    'svu' => 'Sri Venkateswara University',
    'uoh' => 'University of Hyderabad',
    'yvu' => 'Yogi Vemana University',
];
$adminPrefixLogos = [
    'cuk' => '../logos/cuk1.jpg',
    'kannur' => '../logos/ku1.jpg',
    'mgu' => '../logos/mg1.jpg',
    'ou' => '../logos/ou1.jpg',
    'svu' => '../logos/gan1.jpg',
    'uoh' => '../3.png',
    'yvu' => '../logos/yu.jpg',
];
$adminPrefixFavicons = [
    'cuk' => 'uploads/institutes/cuk_logo.png',
    'kannur' => 'uploads/institutes/kannur_logo.png',
    'mgu' => 'uploads/institutes/mgu_logo.png',
    'ou' => 'uploads/institutes/ou_logo.png',
    'svu' => 'uploads/institutes/svu_logo.png',
    'uoh' => 'uploads/institutes/uoh_logo.png',
    'yvu' => 'uploads/institutes/yvu_logo.png',
];

function isValidPrefix($prefix)
{
    global $adminAllowedPrefixes;
    if ($prefix === 'all' && isSuperAdmin()) {
        return true;
    }
    return in_array($prefix, $adminAllowedPrefixes, true);
}

/**
 * Architecture & Session Security Note:
 * Standard PHP session cookies (PHPSESSID) are scoped to the browser profile/domain.
 * When logging into a different account in Tab 2 of the same browser, PHP updates
 * the server session tied to PHPSESSID.
 *
 * To enforce strict role and institute boundary security:
 * 1. isSuperAdmin() checks the authenticated user's session role ('super_admin').
 * 2. Regular Institute Admins ('admin') are locked strictly to $_SESSION['institute_prefix'].
 *    Any URL parameter like ?prefix=uoh is explicitly ignored for Institute Admins.
 * 3. Super Admins ('super_admin') can switch active institute view using ?prefix= parameter.
 * 4. Super-admin-only modules enforce server-side auth guards (if (!isSuperAdmin()) header("Location: dashboard.php"); exit();).
 */
function resolveAdminPrefix($requestedPrefix = null)
{
    global $adminAllowedPrefixes;

    // 1. Super Admin: allow ?prefix= from URL or argument to change/view active institute
    if (isSuperAdmin()) {
        $req = $requestedPrefix ?? $_GET['prefix'] ?? null;
        if ($req && ($req === 'all' || in_array($req, $adminAllowedPrefixes, true))) {
            $_SESSION['active_prefix'] = $req;
            return $req;
        }
        if (!empty($_SESSION['active_prefix']) && ($_SESSION['active_prefix'] === 'all' || in_array($_SESSION['active_prefix'], $adminAllowedPrefixes, true))) {
            return $_SESSION['active_prefix'];
        }
        // Fallback default for Super Admin if active_prefix is not set yet
        $defaultPrefix = (!empty($_SESSION['institute_prefix']) && in_array($_SESSION['institute_prefix'], $adminAllowedPrefixes, true))
            ? $_SESSION['institute_prefix']
            : 'uoh';
        $_SESSION['active_prefix'] = $defaultPrefix;
        return $defaultPrefix;
    }

    // 2. Regular Institute Admin: ALWAYS locked to $_SESSION['institute_prefix'] assigned at login.
    // The ?prefix= URL parameter or requested argument is strictly ignored — institute is locked to the account.
    $instPrefix = $_SESSION['institute_prefix'] ?? $adminAllowedPrefixes[0];
    if (!in_array($instPrefix, $adminAllowedPrefixes, true)) {
        $instPrefix = $adminAllowedPrefixes[0];
    }
    $_SESSION['active_prefix'] = $instPrefix;
    return $instPrefix;
}

function isSuperAdmin()
{
    if (!isset($_SESSION['role'])) {
        return false;
    }
    $role = strtolower(trim($_SESSION['role']));
    return in_array($role, ['super_admin', 'superadmin', 'hub_admin'], true);
}

function requireHubAdmin()
{
    if (!isSuperAdmin()) {
        header("Location: dashboard.php");
        exit();
    }
}

function requireSpokeAdmin()
{
    if (!isset($_SESSION['username'])) {
        header("Location: ../login.php");
        exit();
    }
}

/**
 * Returns the user-facing display label for a role.
 * Maps 'admin' -> 'SPOKE ADMIN' (or 'Spoke Admin')
 * Maps 'super_admin' -> 'HUB ADMIN' (or 'Hub Admin')
 */
function getRoleDisplayName($role, $uppercase = true)
{
    $roleLower = strtolower(trim((string)$role));
    if (in_array($roleLower, ['super_admin', 'superadmin', 'hub_admin'], true)) {
        return $uppercase ? 'HUB ADMIN' : 'Hub Admin';
    }
    if (in_array($roleLower, ['admin', 'spoke_admin', 'spokeadmin'], true)) {
        return $uppercase ? 'SPOKE ADMIN' : 'Spoke Admin';
    }
    return $uppercase ? strtoupper(str_replace('_', ' ', (string)$role)) : ucwords(str_replace('_', ' ', (string)$role));
}

function canEditInstitute($prefix)
{
    if (isSuperAdmin()) {
        return true;
    }
    return (!empty($_SESSION['institute_prefix']) && $_SESSION['institute_prefix'] === $prefix);
}

function getInstituteLabel($prefix)
{
    global $adminPrefixLabels;
    return $adminPrefixLabels[$prefix] ?? strtoupper($prefix);
}

function getInstituteFullName($prefix)
{
    global $adminPrefixFullNames;
    return $adminPrefixFullNames[$prefix] ?? getInstituteLabel($prefix);
}

function getInstituteLogo($prefix)
{
    global $adminPrefixLogos;
    return $adminPrefixLogos[$prefix] ?? '../3.png';
}

function getInstituteFavicon($prefix)
{
    global $adminPrefixFavicons;
    return $adminPrefixFavicons[$prefix] ?? 'uploads/institutes/uoh_logo.png';
}

function getActiveInstituteContext()
{
    $prefix = resolveAdminPrefix();
    $name = getInstituteFullName($prefix);
    $favicon = getInstituteFavicon($prefix);
    return [
        'prefix' => $prefix,
        'name' => $name,
        'favicon' => $favicon,
    ];
}

/**
 * Helper to build navigation URLs preserving active institute prefix and tab_token.
 */
function buildNavUrl($targetPage)
{
    $url = $targetPage;
    if (isSuperAdmin()) {
        $activePrefix = resolveAdminPrefix();
        if (!empty($activePrefix) && strpos($url, 'prefix=') === false) {
            $sep = (strpos($url, '?') !== false) ? '&' : '?';
            $url .= $sep . 'prefix=' . urlencode($activePrefix);
        }
    }
    $tabToken = $_SESSION['tab_token'] ?? $_REQUEST['tab_token'] ?? null;
    if (!empty($tabToken) && strpos($url, 'tab_token=') === false) {
        $sep = (strpos($url, '?') !== false) ? '&' : '?';
        $url .= $sep . 'tab_token=' . urlencode($tabToken);
    }
    return $url;
}

/**
 * Helper for safe admin header redirects preserving active prefix, tab_token, and additional query parameters.
 */
function adminRedirect($extraParams = [], $targetPage = null)
{
    $reqUri = $_SERVER["REQUEST_URI"] ?? 'progress_reports.php';
    $page = $targetPage ? strtok($targetPage, '?') : strtok($reqUri, '?');
    if (!$page) {
        $page = 'progress_reports.php';
    }

    $params = ($targetPage ? [] : ($_GET ?? []));
    if (!is_array($params)) {
        $params = [];
    }

    unset($params['action'], $params['id'], $params['report_id'], $params['record_prefix']);

    if (isSuperAdmin()) {
        $activePrefix = resolveAdminPrefix();
        if (!empty($activePrefix)) {
            $params['prefix'] = $activePrefix;
        }
    }

    $tabToken = $_SESSION['tab_token'] ?? $_REQUEST['tab_token'] ?? null;
    if (!empty($tabToken)) {
        $params['tab_token'] = $tabToken;
    }

    if (is_array($extraParams)) {
        foreach ($extraParams as $k => $v) {
            if ($v === null) {
                unset($params[$k]);
            } else {
                $params[$k] = $v;
            }
        }
    }

    $query = http_build_query($params);
    $redirectUrl = $page . ($query ? '?' . $query : '');
    header("Location: " . $redirectUrl);
    exit();
}

