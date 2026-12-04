<?php
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("Location: dashboard.php");
    exit();
}
/**
 * admin/footer.php — ANRF–PAIR Admin Portal
 * Minimal footer include for admin pages.
 * Closes the HTML document opened by nav_header.php / header.php.
 *
 * Usage: <?php include 'footer.php'; ?>
 */
include_once __DIR__ . '/includes/confirm_modal.php';
$__pagesModuleFiles = [
    'gallery_albums_management.php',
    'gallery.php',
    'event_calendar.php',
    'banner_management.php',
    'announcements_management.php',
    'team_management.php',
    'manage_admins.php'
];
$__isPagesModule = in_array(basename($_SERVER['PHP_SELF']), $__pagesModuleFiles, true);
if ($__isPagesModule && file_exists(__DIR__ . '/includes/delete_modal.php')) {
    include_once __DIR__ . '/includes/delete_modal.php';
}
?>
<div class="footer">
    <div class="copyright">
        <p>&copy; <?php echo date('Y'); ?> ANRF&ndash;PAIR Project, University of Hyderabad. All rights reserved.</p>
    </div>
</div>
<script src="assets/js/confirm-modal.js?v=<?= filemtime(__DIR__ . '/assets/js/confirm-modal.js') ?>"></script>
<?php if ($__isPagesModule && file_exists(__DIR__ . '/js/pages.js')): ?>
<script src="js/pages.js?v=<?= filemtime(__DIR__ . '/js/pages.js') ?>"></script>
<?php endif; ?>
</body>
</html>
