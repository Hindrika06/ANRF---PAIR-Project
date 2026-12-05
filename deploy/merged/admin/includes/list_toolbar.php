<?php
/**
 * admin/includes/list_toolbar.php
 * Unified page header, search+filter toolbar, and server-side pagination footer for Pages modules.
 */

if (!function_exists('renderPagesHeader')) {
    /**
     * Renders unified Breadcrumb + H1 + one-line help text + optional right-side action button.
     */
    function renderPagesHeader(string $pageTitle, string $helpText, string $primaryCtaHtml = '', string $parentCrumb = 'Pages'): void
    {
        ?>
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= htmlspecialchars(buildNavUrl('dashboard.php'), ENT_QUOTES, 'UTF-8') ?>">Dashboard</a></li>
                <?php if ($parentCrumb !== ''): ?>
                    <li class="breadcrumb-item"><?= htmlspecialchars($parentCrumb, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endif; ?>
                <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></li>
            </ol>
        </div>

        <div class="pages-page-header">
            <div>
                <h1 class="pages-page-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="pages-page-help"><?= htmlspecialchars($helpText, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <?php if ($primaryCtaHtml !== ''): ?>
                <div class="d-flex align-items-center gap-2">
                    <?= $primaryCtaHtml ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
}

if (!function_exists('renderListToolbar')) {
    /**
     * Renders the consistent toolbar: Search box + up to 2 filters + Apply/Clear + Primary Add Button.
     *
     * @param array $cfg [
     *   'action' => 'team_management.php',
     *   'search' => '',
     *   'search_placeholder' => 'Search...',
     *   'filters' => [
     *       ['name' => 'status', 'label' => 'Status', 'value' => '', 'options' => ['' => 'All Statuses', ...]]
     *   ],
     *   'per_page' => 10,
     *   'add_button_html' => '<button ...>...</button>',
     *   'clear_url' => 'team_management.php?...'
     * ]
     */
    function renderListToolbar(array $cfg): void
    {
        $action = $cfg['action'] ?? basename($_SERVER['PHP_SELF']);
        $search = (string)($cfg['search'] ?? '');
        $searchPlaceholder = (string)($cfg['search_placeholder'] ?? 'Search...');
        $filters = $cfg['filters'] ?? [];
        $perPage = (int)($cfg['per_page'] ?? 10);
        $addButtonHtml = (string)($cfg['add_button_html'] ?? '');
        $clearUrl = (string)($cfg['clear_url'] ?? buildNavUrl($action));
        $extraHidden = $cfg['extra_hidden'] ?? [];

        $hasActiveFilters = ($search !== '');
        foreach ($filters as $f) {
            if (($f['value'] ?? '') !== '') {
                $hasActiveFilters = true;
            }
        }
        ?>
        <div class="pages-toolbar toolbar-box">
            <form method="GET" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" class="row g-2 align-items-center">
                <?php if (function_exists('isSuperAdmin') && isSuperAdmin() && function_exists('resolveAdminPrefix')): ?>
                    <input type="hidden" name="prefix" value="<?= htmlspecialchars(resolveAdminPrefix(), ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <?php $tabToken = $_SESSION['tab_token'] ?? $_REQUEST['tab_token'] ?? ''; ?>
                <?php if ($tabToken !== ''): ?>
                    <input type="hidden" name="tab_token" value="<?= htmlspecialchars($tabToken, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <?php foreach ($extraHidden as $hk => $hv): ?>
                    <input type="hidden" name="<?= htmlspecialchars((string)$hk, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string)$hv, ENT_QUOTES, 'UTF-8') ?>">
                <?php endforeach; ?>

                <div class="col-12 col-md-4">
                    <label for="toolbarSearchInput" class="visually-hidden">Search</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0" style="color: #000000; border-color: #024283;"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                        <input type="search" id="toolbarSearchInput" name="search" class="form-control border-start-0"
                               placeholder="<?= htmlspecialchars($searchPlaceholder, ENT_QUOTES, 'UTF-8') ?>"
                               value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <?php foreach ($filters as $idx => $f):
                    $fName = (string)$f['name'];
                    $fVal = (string)($f['value'] ?? '');
                    $fLabel = (string)($f['label'] ?? $fName);
                    $fType = $f['type'] ?? 'select';
                    $fId = 'toolbarFilter_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $fName);
                ?>
                    <div class="col-6 col-md-2">
                        <label for="<?= htmlspecialchars($fId, ENT_QUOTES, 'UTF-8') ?>" class="visually-hidden"><?= htmlspecialchars($fLabel, ENT_QUOTES, 'UTF-8') ?></label>
                        <?php if ($fType === 'date'): ?>
                            <input type="date" id="<?= htmlspecialchars($fId, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($fName, ENT_QUOTES, 'UTF-8') ?>"
                                   class="form-control form-control-sm" value="<?= htmlspecialchars($fVal, ENT_QUOTES, 'UTF-8') ?>"
                                   aria-label="<?= htmlspecialchars($fLabel, ENT_QUOTES, 'UTF-8') ?>">
                        <?php else: ?>
                            <select id="<?= htmlspecialchars($fId, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($fName, ENT_QUOTES, 'UTF-8') ?>" class="form-select form-select-sm">
                                <?php foreach (($f['options'] ?? []) as $optVal => $optLabel): ?>
                                    <option value="<?= htmlspecialchars((string)$optVal, ENT_QUOTES, 'UTF-8') ?>" <?= ($fVal === (string)$optVal) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string)$optLabel, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="col-6 col-md-auto">
                    <label for="toolbarPerPage" class="visually-hidden">Rows per page</label>
                    <select id="toolbarPerPage" name="per_page" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Items per page">
                        <?php foreach ([10, 25, 50] as $sz): ?>
                            <option value="<?= $sz ?>" <?= ($perPage === $sz) ? 'selected' : '' ?>><?= $sz ?> / page</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold">
                        <i class="fa-solid fa-filter me-1" aria-hidden="true"></i>Filter
                    </button>
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= htmlspecialchars($clearUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-cancel-blue">
                            Clear
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($addButtonHtml !== ''): ?>
                    <div class="col-12 col-md ms-md-auto d-flex justify-content-md-end">
                        <?= $addButtonHtml ?>
                    </div>
                <?php endif; ?>
            </form>
        </div>
        <?php
    }
}

if (!function_exists('getPaginationState')) {
    /**
     * Reads page & per_page (10/25/50) safely from $_GET.
     */
    function getPaginationState(int $defaultPerPage = 10): array
    {
        $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : $defaultPerPage;
        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = $defaultPerPage;
        }
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        return ['page' => $page, 'per_page' => $perPage, 'offset' => ($page - 1) * $perPage];
    }
}

if (!function_exists('renderPaginationBar')) {
    /**
     * Renders server-side pagination footer preserving all active query filters.
     */
    function renderPaginationBar(int $page, int $totalPages, int $totalRecords, int $perPage, array $queryParams = [], string $itemLabel = 'items'): void
    {
        $totalPages = max(1, $totalPages);
        $page = min(max(1, $page), $totalPages);
        $from = $totalRecords > 0 ? (($page - 1) * $perPage) + 1 : 0;
        $to = min($totalRecords, $page * $perPage);

        $buildPageUrl = function (int $targetPage) use ($queryParams, $perPage): string {
            $params = $_GET ?? [];
            unset($params['success_msg'], $params['action'], $params['id']);
            foreach ($queryParams as $k => $v) {
                if ($v === '' || $v === null) {
                    unset($params[$k]);
                } else {
                    $params[$k] = $v;
                }
            }
            if (function_exists('isSuperAdmin') && isSuperAdmin() && function_exists('resolveAdminPrefix')) {
                $params['prefix'] = resolveAdminPrefix();
            }
            $tabToken = $_SESSION['tab_token'] ?? $_REQUEST['tab_token'] ?? '';
            if ($tabToken !== '') {
                $params['tab_token'] = $tabToken;
            }
            $params['per_page'] = $perPage;
            $params['page'] = $targetPage;
            $base = basename($_SERVER['PHP_SELF']);
            return $base . '?' . http_build_query($params);
        };
        ?>
        <div class="pages-pagination-bar">
            <div class="small fw-medium" style="color: #000000;">
                Showing <strong><?= $from ?>&ndash;<?= $to ?></strong> of <strong><?= $totalRecords ?></strong> <?= htmlspecialchars($itemLabel, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <?php if ($totalPages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= ($page <= 1) ? '#' : htmlspecialchars($buildPageUrl($page - 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="Previous page">
                            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                        </a>
                    </li>
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    if ($start > 1): ?>
                        <li class="page-item"><a class="page-link" href="<?= htmlspecialchars($buildPageUrl(1), ENT_QUOTES, 'UTF-8') ?>">1</a></li>
                        <?php if ($start > 2): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
                    <?php endif;
                    for ($i = $start; $i <= $end; $i++): ?>
                        <li class="page-item <?= ($i === $page) ? 'active' : '' ?>" <?= ($i === $page) ? 'aria-current="page"' : '' ?>>
                            <a class="page-link" href="<?= htmlspecialchars($buildPageUrl($i), ENT_QUOTES, 'UTF-8') ?>"><?= $i ?></a>
                        </li>
                    <?php endfor;
                    if ($end < $totalPages): ?>
                        <?php if ($end < $totalPages - 1): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
                        <li class="page-item"><a class="page-link" href="<?= htmlspecialchars($buildPageUrl($totalPages), ENT_QUOTES, 'UTF-8') ?>"><?= $totalPages ?></a></li>
                    <?php endif; ?>
                    <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= ($page >= $totalPages) ? '#' : htmlspecialchars($buildPageUrl($page + 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="Next page">
                            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                        </a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
        <?php
    }
}
