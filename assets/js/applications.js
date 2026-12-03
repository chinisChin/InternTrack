/*
 * My Applications page: withdraw and save notes without a page reload.
 * apiFetch (app.js) supplies the CSRF token; all server text is set with textContent.
 */
(function () {
    var STATUS_CLASSES = {
        'Applied': 'status-applied',
        'Interview/Exam': 'status-interview',
        'Accepted': 'status-accepted',
        'Rejected': 'status-rejected',
        'Withdrawn': 'status-withdrawn'
    };

    var modalEl = document.getElementById('withdrawModal');
    var modal = modalEl ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
    var toastEl = document.getElementById('appsToast');
    var toast = toastEl ? bootstrap.Toast.getOrCreateInstance(toastEl) : null;
    var toastBody = document.getElementById('appsToastBody');
    var withdrawMessage = document.getElementById('withdrawMessage');
    var confirmButton = document.getElementById('confirmWithdraw');
    var selectedId = null;

    function showToast(text) {
        if (!toast || !toastBody) return;
        toastBody.textContent = text;
        toast.show();
    }

    function rowFor(id) {
        return document.querySelector('[data-application-row="' + id + '"]');
    }

    /** Change one row's badge and remove its Withdraw button, without rebuilding HTML. */
    function setRowStatus(id, status) {
        var row = rowFor(id);
        if (!row) return;
        var badge = row.querySelector('.status-badge');
        if (badge) {
            badge.textContent = status;
            badge.className = 'badge status-badge ' + (STATUS_CLASSES[status] || 'status-withdrawn');
        }
        var button = row.querySelector('.withdraw-btn');
        if (button) button.remove();
    }

    // Notes character counters.
    document.querySelectorAll('[data-notes-for]').forEach(function (area) {
        var counter = document.getElementById('notesCount' + area.dataset.notesFor);
        function update() {
            counter.textContent = area.value.length + ' / 2000';
        }
        area.addEventListener('input', update);
        update();
    });

    // Save notes: an unchanged value still returns success (MySQL affected_rows can be 0).
    document.querySelectorAll('.save-notes').forEach(function (button) {
        button.addEventListener('click', async function () {
            var id = button.dataset.applicationId;
            var area = document.querySelector('[data-notes-for="' + id + '"]');
            var saved = document.getElementById('notesSaved' + id);

            button.disabled = true;
            saved.textContent = '';
            saved.className = 'small text-success';
            try {
                await apiFetch('api/save_notes.php', {
                    method: 'POST',
                    body: JSON.stringify({ application_id: parseInt(id, 10), notes: area.value })
                });
                saved.textContent = 'Saved';
                window.setTimeout(function () { saved.textContent = ''; }, 2000);
            } catch (error) {
                saved.className = 'small text-danger';
                saved.textContent = error.message;
            } finally {
                button.disabled = false;
            }
        });
    });

    // Withdraw: confirm in a Bootstrap modal, then update just this row on success.
    document.querySelectorAll('.withdraw-btn').forEach(function (button) {
        button.addEventListener('click', function () {
            selectedId = button.dataset.applicationId;
            withdrawMessage.textContent = 'Withdraw your application to ' + button.dataset.positionTitle + '?';
            modal.show();
        });
    });

    confirmButton.addEventListener('click', async function () {
        if (!selectedId) return;
        var id = selectedId;
        confirmButton.disabled = true;

        try {
            var result = await apiFetch('api/withdraw_application.php', {
                method: 'POST',
                body: JSON.stringify({ application_id: parseInt(id, 10) })
            });
            setRowStatus(id, (result.data && result.data.current_status) || 'Withdrawn');
            modal.hide();
            showToast(result.message || 'Application withdrawn.');
        } catch (error) {
            // The server message (403/409) is advisory; a reload refreshes this row's
            // real status in case another tab or the employer changed it first.
            modal.hide();
            showToast(error.message);
            window.setTimeout(function () { window.location.reload(); }, 1500);
        } finally {
            confirmButton.disabled = false;
            selectedId = null;
        }
    });
})();
