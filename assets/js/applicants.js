/*
 * Employer applicants page: change status without a reload.
 * apiFetch (app.js) sends the CSRF token; all text is written with textContent.
 */
(function () {
    var STATUS_CLASSES = {
        'Applied': 'status-applied',
        'Interview/Exam': 'status-interview',
        'Accepted': 'status-accepted',
        'Rejected': 'status-rejected',
        'Withdrawn': 'status-withdrawn'
    };

    var modalEl = document.getElementById('finalStatusModal');
    var modal = modalEl ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
    var finalMessage = document.getElementById('finalStatusMessage');
    var confirmButton = document.getElementById('confirmFinalStatus');
    var cancelButton = document.getElementById('cancelFinalStatus');
    var toastEl = document.getElementById('applicantsToast');
    var toast = toastEl ? bootstrap.Toast.getOrCreateInstance(toastEl) : null;
    var toastBody = document.getElementById('applicantsToastBody');
    var pending = null; // { select, status } while the final-status modal is open.

    function showToast(text) {
        if (!toast || !toastBody) return;
        toastBody.textContent = text;
        toast.show();
    }

    function rowFor(id) {
        return document.querySelector('[data-application-row="' + id + '"]');
    }

    function setBadge(id, status) {
        var row = rowFor(id);
        if (!row) return;
        var badge = row.querySelector('.status-badge');
        if (!badge) return;
        badge.textContent = status;
        badge.className = 'badge status-badge ' + (STATUS_CLASSES[status] || 'status-withdrawn');
    }

    /** Rebuild the dropdown using DOM nodes only — no innerHTML, ever. */
    function rebuildSelect(select, statuses) {
        while (select.firstChild) {
            select.removeChild(select.firstChild);
        }
        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Change status…';
        select.appendChild(placeholder);

        statuses.forEach(function (status) {
            var option = document.createElement('option');
            option.value = status;
            option.textContent = status; // Server text stays plain text.
            select.appendChild(option);
        });
        select.value = '';
    }

    async function updateStatus(select, newStatus) {
        var id = select.dataset.applicationId;
        var previousValue = select.value;
        select.disabled = true;

        try {
            var result = await apiFetch('api/update_status.php', {
                method: 'POST',
                body: JSON.stringify({ application_id: parseInt(id, 10), new_status: newStatus })
            });

            var applied = (result.data && result.data.current_status) || newStatus;
            var next = (result.data && result.data.next_statuses) || [];
            setBadge(id, applied);

            if (next.length === 0) {
                // Accepted / Rejected / Withdrawn are final: no dropdown remains.
                select.remove();
            } else {
                rebuildSelect(select, next);
                select.dataset.currentStatus = applied;
            }
            showToast(result.message || 'Status updated.');
        } catch (error) {
            // 409 means a stale page or another user changed it first.
            select.value = previousValue;
            showToast(error.message);
            // Reload shortly so this row's badge and options match the database.
            window.setTimeout(function () { window.location.reload(); }, 1500);
        } finally {
            if (select.isConnected) {
                select.disabled = false;
            }
        }
    }

    document.querySelectorAll('.status-select').forEach(function (select) {
        select.addEventListener('change', function () {
            var value = select.value;
            if (value === '') return;

            if (value === 'Accepted' || value === 'Rejected') {
                pending = { select: select, status: value };
                finalMessage.textContent = 'Change this application to ' + value + '?';
                modal.show();
            } else {
                updateStatus(select, value);
            }
        });
    });

    cancelButton.addEventListener('click', function () {
        if (pending) pending.select.value = '';
        pending = null;
        modal.hide();
    });

    confirmButton.addEventListener('click', function () {
        if (!pending) return;
        var request = pending;
        pending = null;
        modal.hide();
        updateStatus(request.select, request.status);
    });

    // Cancelling with the X or Esc must also restore the dropdown.
    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', function () {
            if (pending) {
                pending.select.value = '';
                pending = null;
            }
        });
    }
})();
