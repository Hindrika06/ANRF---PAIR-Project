<?php
/**
 * admin/includes/flash.php
 * Session flash messaging + Bootstrap 5 Toast & inline alert renderer.
 */

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

if (!function_exists('setFlash')) {
    /**
     * Queue a flash message for the next rendered page.
     * @param string $type    'success' | 'danger' | 'warning' | 'info'
     * @param string $message Specific human-readable message
     * @param string|null $title Optional short heading
     */
    function setFlash(string $type, string $message, ?string $title = null): void
    {
        if (!isset($_SESSION['pages_flashes']) || !is_array($_SESSION['pages_flashes'])) {
            $_SESSION['pages_flashes'] = [];
        }
        $allowed = ['success', 'danger', 'warning', 'info'];
        $safeType = in_array($type, $allowed, true) ? $type : 'info';
        $_SESSION['pages_flashes'][] = [
            'type' => $safeType,
            'message' => $message,
            'title' => $title ?? match ($safeType) {
                'success' => 'Saved',
                'danger'  => 'Error',
                'warning' => 'Notice',
                default   => 'Info',
            },
        ];
    }
}

if (!function_exists('consumeFlashes')) {
    function consumeFlashes(): array
    {
        $items = $_SESSION['pages_flashes'] ?? [];
        unset($_SESSION['pages_flashes']);
        return is_array($items) ? $items : [];
    }
}

if (!function_exists('renderFlashMessages')) {
    /**
     * Renders queued session flashes (as inline alert + Bootstrap toast) and optional current-request error.
     */
    function renderFlashMessages(string $inlineError = '', string $inlineSuccess = ''): void
    {
        $flashes = consumeFlashes();
        if ($inlineSuccess !== '') {
            $flashes[] = ['type' => 'success', 'title' => 'Saved', 'message' => $inlineSuccess];
        }
        if ($inlineError !== '') {
            $flashes[] = ['type' => 'danger', 'title' => 'Error', 'message' => $inlineError];
        }

        if (empty($flashes)) {
            return;
        }

        foreach ($flashes as $fl) {
            $type = $fl['type'] ?? 'info';
            $icon = match ($type) {
                'success' => 'fa-circle-check',
                'danger'  => 'fa-circle-exclamation',
                'warning' => 'fa-triangle-exclamation',
                default   => 'fa-circle-info',
            };
            ?>
            <div class="alert alert-<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
                <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i>
                <div>
                    <strong><?= htmlspecialchars($fl['title'] ?? 'Notice', ENT_QUOTES, 'UTF-8') ?>:</strong>
                    <?= htmlspecialchars($fl['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close notification"></button>
            </div>
            <?php
        }

        // Also show Bootstrap 5 Toast for instant feedback
        echo '<div class="toast-container pages-toast-container" aria-live="polite" aria-atomic="true">';
        foreach ($flashes as $fl) {
            $type = $fl['type'] ?? 'info';
            $hdrBg = match ($type) {
                'success' => '#166534',
                'danger'  => '#b91c1c',
                'warning' => '#92400e',
                default   => '#024283',
            };
            ?>
            <div class="toast pages-toast border-0 shadow-lg" role="status" aria-live="polite" aria-atomic="true">
                <div class="toast-header text-white" style="background-color: <?= $hdrBg ?>;">
                    <strong class="me-auto"><?= htmlspecialchars($fl['title'] ?? 'Notification', ENT_QUOTES, 'UTF-8') ?></strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body bg-white text-dark">
                    <?= htmlspecialchars($fl['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
            <?php
        }
        echo '</div>';
    }
}
