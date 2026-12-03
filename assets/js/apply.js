/*
 * Apply form: client-side resume checks before upload.
 * The server repeats every check authoritatively; these only save a round trip.
 */
(function () {
    var MAX_BYTES = 2 * 1024 * 1024; // Same limit as MAX_RESUME_BYTES in config.php.
    var form = document.getElementById('applyForm');
    if (!form) return;

    var fileInput = document.getElementById('resume');
    var errorBox = document.getElementById('resumeError');
    var submitButton = document.getElementById('applySubmit');
    var notes = document.getElementById('notes');
    var counter = document.getElementById('notesCount');

    function updateCounter() {
        // textContent keeps server text as plain text, never markup.
        counter.textContent = notes.value.length + ' / 2000';
    }
    if (notes && counter) {
        notes.addEventListener('input', updateCounter);
        updateCounter();
    }

    /** Return a friendly problem string, or '' when the chosen file looks valid. */
    function fileProblem() {
        var file = fileInput.files && fileInput.files[0];
        if (!file) return 'Choose a PDF resume.';
        if (file.name.toLowerCase().slice(-4) !== '.pdf') return 'Only .pdf files are accepted.';
        if (file.size <= 0) return 'The selected file is empty.';
        if (file.size > MAX_BYTES) return 'The resume must be 2 MB or smaller.';
        return '';
    }

    fileInput.addEventListener('change', function () {
        errorBox.textContent = fileInput.files.length ? fileProblem() : '';
    });

    form.addEventListener('submit', function (event) {
        var problem = fileProblem();
        if (problem !== '') {
            event.preventDefault();
            errorBox.textContent = problem;
            return; // Leave the button enabled so the user can pick another file.
        }

        errorBox.textContent = '';
        submitButton.disabled = true; // Stop a double click from sending two applications.
        submitButton.textContent = 'Submitting…';
    });
})();
