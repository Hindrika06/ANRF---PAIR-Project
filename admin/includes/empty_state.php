<?php
/**
 * admin/includes/empty_state.php
 * Friendly empty state component for Pages modules.
 */

if (!function_exists('renderEmptyState')) {
    function renderEmptyState(
        string $iconClass,
        string $title,
        string $description,
        string $ctaHtml = '',
        bool $isFiltered = false,
        string $clearUrl = ''
    ): void {
        ?>
        <div class="pages-empty-state">
            <div class="pages-empty-state-icon" aria-hidden="true">
                <i class="<?= htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8') ?>"></i>
            </div>
            <h5><?= htmlspecialchars($isFiltered ? 'No matching results found' : $title, ENT_QUOTES, 'UTF-8') ?></h5>
            <p><?= htmlspecialchars($isFiltered ? 'Try adjusting or clearing your search and filters to see more items.' : $description, ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($isFiltered && $clearUrl !== ''): ?>
                <a href="<?= htmlspecialchars($clearUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-rotate-left me-1" aria-hidden="true"></i> Clear Filters
                </a>
            <?php elseif ($ctaHtml !== ''): ?>
                <?= $ctaHtml ?>
            <?php endif; ?>
        </div>
        <?php
    }
}
