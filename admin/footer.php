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

<style>
body .kpi-permission-disabled,body .kpi-permission-disabled:hover,body .kpi-permission-disabled:focus {
 background:#ffffff!important;background-image:none!important;color:#024283!important;border:1px dashed #024283!important;
 opacity:1!important;cursor:not-allowed!important;box-shadow:none!important;transform:none!important;
}
body .kpi-permission-disabled i{color:#024283!important}
</style>
<?php if (function_exists('isSuperAdmin') && !isSuperAdmin() && function_exists('spokeKpiPermissions') && in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['publications.php','patents.php','conferences.php','webinars.php','internships.php','progress_reports.php'], true)): ?>
<script>
(function(){
const rights=<?= json_encode(spokeKpiPermissions($_SESSION['user_id'])) ?>;
document.addEventListener('click',function(event){if(event.target.closest('.kpi-permission-disabled')){event.preventDefault();event.stopImmediatePropagation();}},true);
function updateControls(){
 document.querySelectorAll('button,a,input[type="submit"]').forEach(function(el){
 const label=((el.textContent||el.value||'')+' '+(el.title||'')+' '+(el.getAttribute('aria-label')||'')).trim();
 const href=el.getAttribute('href')||'';
 const onclick=el.getAttribute('onclick')||'';
 let operation=null;
 if(el.matches('.delete-confirm-trigger,.btn-action-delete-red') || /\b(delete|remove attachment)\b/i.test(label) || /openDelete/.test(onclick))operation='delete';
 else if(el.matches('.edit-btn') || /\b(edit|update|continue editing|withdraw|request correction|resubmit)\b/i.test(label))operation='edit';
 else if(/\b(add|new progress report|create)\b/i.test(label) || /[?&]action=new(?:&|$)/.test(href))operation='add';
 if(operation && !rights[operation]){
 el.classList.add('kpi-permission-disabled');
 el.setAttribute('aria-disabled','true');
 el.setAttribute('tabindex','-1');
 el.title='This action is disabled by Super Admin';
 if('disabled' in el)el.disabled=true;
}
 });
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',updateControls);else updateControls();
document.addEventListener('shown.bs.modal',updateControls);
})();
</script>
<?php endif; ?>
</body>
</html>
