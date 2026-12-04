/**
 * admin/js/pages.js
 * Shared UX behaviors for Hub Admin Pages modules:
 * - Bootstrap tooltips
 * - Shared POST Delete Confirmation Modal (names the item)
 * - Double-submit spinner protection
 * - Inline client-side validation
 * - Bootstrap Toast initialization
 * - Drag-to-reorder helper for tables
 */
(function (window, document) {
    'use strict';

    function initTooltips() {
        if (!window.bootstrap || !window.bootstrap.Tooltip) return;
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            if (!bootstrap.Tooltip.getInstance(el)) {
                new bootstrap.Tooltip(el);
            }
        });
    }

    function initToasts() {
        if (!window.bootstrap || !window.bootstrap.Toast) return;
        document.querySelectorAll('.pages-toast').forEach(function (toastEl) {
            var toast = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 5000 });
            toast.show();
        });
    }

    function clearFieldError(input) {
        input.classList.remove('is-invalid');
        var container = input.closest('.mb-3, .col-md-6, .col-md-4, .col-md-8, .col-md-12, .col-12') || input.parentElement;
        if (!container) return;
        var fb = container.querySelector('.pages-inline-error');
        if (fb) fb.remove();
    }

    function showFieldError(input, message) {
        clearFieldError(input);
        input.classList.add('is-invalid');
        var fb = document.createElement('div');
        fb.className = 'invalid-feedback d-block pages-inline-error';
        fb.textContent = message;
        var group = input.closest('.input-group');
        if (group && group.parentElement) {
            group.parentElement.appendChild(fb);
        } else if (input.parentElement) {
            input.parentElement.appendChild(fb);
        }
    }

    function validateForm(form) {
        var isValid = true;
        var firstInvalid = null;

        form.querySelectorAll('.pages-inline-error').forEach(function (el) { el.remove(); });
        form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });

        var fields = form.querySelectorAll('input, select, textarea');
        fields.forEach(function (field) {
            if (field.disabled || field.type === 'hidden') return;

            var val = (field.value || '').trim();
            var labelText = '';
            if (field.id) {
                var lbl = form.querySelector('label[for="' + CSS.escape(field.id) + '"]');
                if (lbl) labelText = lbl.textContent.replace(/\*/g, '').trim();
            }
            if (!labelText) labelText = field.getAttribute('data-label') || 'This field';

            if (field.required) {
                if (field.type === 'checkbox') {
                    if (!field.checked) {
                        isValid = false;
                        showFieldError(field, labelText + ' must be checked.');
                        if (!firstInvalid) firstInvalid = field;
                        return;
                    }
                } else if (field.type === 'file') {
                    if (!field.files || field.files.length === 0) {
                        isValid = false;
                        showFieldError(field, 'Please select a file for ' + labelText + '.');
                        if (!firstInvalid) firstInvalid = field;
                        return;
                    }
                } else if (val === '') {
                    isValid = false;
                    showFieldError(field, labelText + ' is required.');
                    if (!firstInvalid) firstInvalid = field;
                    return;
                }
            }

            if (val !== '' && field.type === 'email') {
                var emailOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
                if (!emailOk) {
                    isValid = false;
                    showFieldError(field, 'Please enter a valid email address.');
                    if (!firstInvalid) firstInvalid = field;
                    return;
                }
            }

            if (val !== '' && field.type === 'url') {
                try {
                    var parsed = new URL(val);
                    if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
                        throw new Error('bad protocol');
                    }
                } catch (e) {
                    isValid = false;
                    showFieldError(field, 'Please enter a valid URL starting with https:// or http://.');
                    if (!firstInvalid) firstInvalid = field;
                    return;
                }
            }
        });

        if (typeof form._customValidate === 'function') {
            var customOk = form._customValidate(showFieldError, clearFieldError);
            if (customOk === false) {
                isValid = false;
                if (!firstInvalid) firstInvalid = form.querySelector('.is-invalid');
            }
        }

        if (!isValid && firstInvalid) {
            var tabPane = firstInvalid.closest('.tab-pane');
            if (tabPane && tabPane.id) {
                var tabTrigger = document.querySelector('[data-bs-target="#' + tabPane.id + '"]');
                if (tabTrigger && window.bootstrap && bootstrap.Tab) {
                    bootstrap.Tab.getOrCreateInstance(tabTrigger).show();
                }
            }
            firstInvalid.focus();
        }
        return isValid;
    }

    function setButtonLoading(btn, loadingText) {
        if (!btn || btn.dataset.loadingActive === '1') return;
        btn.dataset.loadingActive = '1';
        btn.dataset.originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>' + (loadingText || 'Saving...');
    }

    function resetButtonLoading(btn) {
        if (!btn || btn.dataset.loadingActive !== '1') return;
        btn.disabled = false;
        if (btn.dataset.originalHtml) {
            btn.innerHTML = btn.dataset.originalHtml;
        }
        delete btn.dataset.loadingActive;
    }

    function initForms() {
        document.querySelectorAll('form[data-pages-validate="true"], form[data-pages-loading="true"]').forEach(function (form) {
            if (form.dataset.pagesWired === '1') return;
            form.dataset.pagesWired = '1';

            form.querySelectorAll('input, select, textarea').forEach(function (el) {
                el.addEventListener('input', function () { clearFieldError(el); });
                el.addEventListener('change', function () { clearFieldError(el); });
            });

            form.addEventListener('submit', function (e) {
                if (form.dataset.pagesSubmitting === '1') {
                    e.preventDefault();
                    return false;
                }
                if (form.getAttribute('data-pages-validate') === 'true') {
                    if (!validateForm(form)) {
                        e.preventDefault();
                        return false;
                    }
                }
                form.dataset.pagesSubmitting = '1';
                var submitBtn = form.querySelector('button[type="submit"]:not([data-no-spinner])');
                if (submitBtn) {
                    var msg = submitBtn.getAttribute('data-loading-text') || 'Saving...';
                    setButtonLoading(submitBtn, msg);
                }
            });
        });
    }

    function openSharedDeleteModal(options) {
        var modalEl = document.getElementById('sharedDeleteModal');
        if (!modalEl) return;

        var titleEl = document.getElementById('sharedDeleteTitle');
        var msgEl = document.getElementById('sharedDeleteMessage');
        var formEl = document.getElementById('sharedDeleteForm');
        var actionInput = document.getElementById('sharedDeleteAction');
        var idInput = document.getElementById('sharedDeleteId');
        var instInput = document.getElementById('sharedDeleteInstitute');
        var extraInput = document.getElementById('sharedDeleteExtra');
        var legacyWrap = document.getElementById('sharedDeleteLegacyWrap');
        var legacyCb = document.getElementById('sharedDeleteLegacyCheckbox');
        var confirmBtn = document.getElementById('sharedDeleteConfirmBtn');

        if (titleEl) titleEl.textContent = options.title || 'Confirm Delete';
        if (msgEl) msgEl.textContent = options.message || 'Are you sure you want to delete this item? This action cannot be undone.';
        if (formEl && options.formAction) formEl.action = options.formAction;
        if (actionInput) actionInput.value = options.actionName || 'delete';
        if (idInput) {
            idInput.name = options.idField || 'delete_id';
            idInput.value = options.id || '';
        }
        if (instInput) {
            instInput.value = options.institute || '';
            instInput.disabled = !options.institute;
        }
        if (extraInput) {
            if (options.extraName) {
                extraInput.name = options.extraName;
                extraInput.value = options.extraValue || '';
                extraInput.disabled = false;
            } else {
                extraInput.disabled = true;
            }
        }
        if (legacyWrap && legacyCb) {
            legacyCb.checked = false;
            if (options.hasLegacy) {
                legacyWrap.classList.remove('d-none');
                legacyCb.disabled = false;
            } else {
                legacyWrap.classList.add('d-none');
                legacyCb.disabled = true;
            }
        }
        if (confirmBtn) {
            resetButtonLoading(confirmBtn);
            confirmBtn.textContent = options.confirmText || 'Delete';
        }

        if (window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    function initSharedDeleteTriggers() {
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.js-pages-delete');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();

            var itemName = btn.getAttribute('data-item-name') || 'this item';
            var customMsg = btn.getAttribute('data-delete-message');
            var count = btn.getAttribute('data-child-count');
            var msg = customMsg || ('Delete "' + itemName + '"' + (count ? ' and its ' + count : '') + '? This action cannot be undone.');

            openSharedDeleteModal({
                title: btn.getAttribute('data-delete-title') || 'Confirm Deletion',
                message: msg,
                formAction: btn.getAttribute('data-form-action') || window.location.href,
                actionName: btn.getAttribute('data-action-name') || 'delete',
                idField: btn.getAttribute('data-id-field') || 'delete_id',
                id: btn.getAttribute('data-id') || '',
                institute: btn.getAttribute('data-institute') || '',
                extraName: btn.getAttribute('data-extra-name') || '',
                extraValue: btn.getAttribute('data-extra-value') || '',
                hasLegacy: btn.getAttribute('data-has-legacy') === '1',
                confirmText: btn.getAttribute('data-confirm-text') || 'Delete'
            });
        });

        var sharedDeleteForm = document.getElementById('sharedDeleteForm');
        if (sharedDeleteForm) {
            sharedDeleteForm.addEventListener('submit', function () {
                var btn = document.getElementById('sharedDeleteConfirmBtn');
                setButtonLoading(btn, 'Deleting...');
            });
        }
    }

    function initModalFocusRestore() {
        var lastFocused = null;
        document.addEventListener('show.bs.modal', function () {
            lastFocused = document.activeElement;
        });
        document.addEventListener('shown.bs.modal', function (e) {
            var modal = e.target;
            var autofocus = modal.querySelector('input:not([type="hidden"]):not([disabled]), textarea:not([disabled]), select:not([disabled])');
            if (autofocus) {
                setTimeout(function () { autofocus.focus(); }, 50);
            }
        });
        document.addEventListener('hidden.bs.modal', function () {
            if (lastFocused && typeof lastFocused.focus === 'function' && document.body.contains(lastFocused)) {
                lastFocused.focus();
            }
        });
    }

    function initDragReorder(tbodySelector, onOrderChanged) {
        var tbody = document.querySelector(tbodySelector);
        if (!tbody) return;
        var draggedRow = null;

        tbody.addEventListener('dragstart', function (e) {
            var row = e.target.closest('tr[data-row-id]');
            if (!row) return;
            draggedRow = row;
            row.classList.add('dragging-row');
            e.dataTransfer.effectAllowed = 'move';
        });

        tbody.addEventListener('dragend', function () {
            if (draggedRow) draggedRow.classList.remove('dragging-row');
            tbody.querySelectorAll('.drag-over-row').forEach(function (r) { r.classList.remove('drag-over-row'); });
            draggedRow = null;
        });

        tbody.addEventListener('dragover', function (e) {
            e.preventDefault();
            var targetRow = e.target.closest('tr[data-row-id]');
            if (!targetRow || targetRow === draggedRow) return;
            tbody.querySelectorAll('.drag-over-row').forEach(function (r) { r.classList.remove('drag-over-row'); });
            targetRow.classList.add('drag-over-row');
        });

        tbody.addEventListener('drop', function (e) {
            e.preventDefault();
            var targetRow = e.target.closest('tr[data-row-id]');
            if (!targetRow || !draggedRow || targetRow === draggedRow) return;
            targetRow.classList.remove('drag-over-row');

            var rows = Array.from(tbody.querySelectorAll('tr[data-row-id]'));
            var draggedIdx = rows.indexOf(draggedRow);
            var targetIdx = rows.indexOf(targetRow);
            if (draggedIdx < targetIdx) {
                targetRow.parentNode.insertBefore(draggedRow, targetRow.nextSibling);
            } else {
                targetRow.parentNode.insertBefore(draggedRow, targetRow);
            }

            if (typeof onOrderChanged === 'function') {
                var ids = Array.from(tbody.querySelectorAll('tr[data-row-id]')).map(function (r) {
                    return r.getAttribute('data-row-id');
                });
                onOrderChanged(ids);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initTooltips();
        initToasts();
        initForms();
        initSharedDeleteTriggers();
        initModalFocusRestore();
    });

    window.PagesUI = {
        validateForm: validateForm,
        showFieldError: showFieldError,
        clearFieldError: clearFieldError,
        openDeleteModal: openSharedDeleteModal,
        setButtonLoading: setButtonLoading,
        resetButtonLoading: resetButtonLoading,
        initDragReorder: initDragReorder,
        initTooltips: initTooltips
    };
})(window, document);
