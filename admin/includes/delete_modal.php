<?php
/**
 * admin/includes/delete_modal.php
 * One shared Bootstrap 5 confirmation modal for all Pages destructive actions (POST + CSRF).
 */
require_once __DIR__ . '/csrf.php';
ensureCsrfToken();
?>
<div class="modal fade" id="sharedDeleteModal" tabindex="-1" aria-labelledby="sharedDeleteTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" id="sharedDeleteForm" action="">
                <?= csrfHiddenInput() ?>
                <input type="hidden" name="action" id="sharedDeleteAction" value="delete">
                <input type="hidden" name="delete_id" id="sharedDeleteId" value="">
                <input type="hidden" name="target_institute" id="sharedDeleteInstitute" value="">
                <input type="hidden" name="extra" id="sharedDeleteExtra" value="" disabled>
                <div class="modal-header border-0 pb-1">
                    <h5 class="modal-title fw-bold text-dark" id="sharedDeleteTitle">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body py-2 text-dark small" id="sharedDeleteMessageWrap">
                    <div id="sharedDeleteMessage">
                        Are you sure you want to delete this item? This action cannot be undone.
                    </div>
                    <div class="form-check mt-2 d-none" id="sharedDeleteLegacyWrap">
                        <input class="form-check-input" type="checkbox" name="confirm_legacy_delete" id="sharedDeleteLegacyCheckbox" value="1">
                        <label class="form-check-label small text-danger" for="sharedDeleteLegacyCheckbox">
                            Also delete original legacy file(s) from <code>/gallery/</code> on disk (leave unchecked to keep legacy files).
                        </label>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger text-white fw-semibold" id="sharedDeleteConfirmBtn">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>
