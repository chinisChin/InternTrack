/*
 * Registration page behaviour — vanilla DOM + Fetch only.
 * app.js has already loaded apiFetch(), so every request carries the CSRF token.
 */

/** Show one role's fields and disable the other's, so hidden inputs are not submitted. */
function applyRole() {
    const student = document.getElementById('roleStudent');
    const employer = document.getElementById('roleEmployer');
    const showStudent = !!(student && student.checked);

    const studentGroup = document.getElementById('studentFields');
    const employerGroup = document.getElementById('employerFields');

    if (studentGroup) {
        studentGroup.hidden = !showStudent;
        // A disabled fieldset makes its inputs neither submitted nor required.
        studentGroup.disabled = !showStudent;
    }
    if (employerGroup) {
        employerGroup.hidden = showStudent;
        employerGroup.disabled = showStudent;
    }
}

/** Uppercase Rule 11 fields as the user types; the server still does this authoritatively. */
function bindUppercase() {
    document.querySelectorAll('[data-uppercase]').forEach(function (input) {
        input.addEventListener('input', function () {
            const caret = input.selectionStart;
            input.value = input.value.toUpperCase();
            if (caret !== null) {
                input.setSelectionRange(caret, caret);
            }
        });
    });
}

/** Swap a password input between hidden and visible without ever using innerHTML. */
function bindPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;

            const revealing = input.type === 'password';
            input.type = revealing ? 'text' : 'password';

            const icon = button.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', revealing);
                icon.classList.toggle('bi-eye-slash', !revealing);
            }
            button.setAttribute('aria-pressed', revealing ? 'true' : 'false');
            button.setAttribute('aria-label', revealing ? 'Hide password' : 'Show password');
        });
    });
}

/** Advisory email check. The server re-checks everything, so this never blocks submit. */
function bindEmailCheck() {
    const email = document.getElementById('email');
    const status = document.getElementById('emailStatus');
    if (!email || !status) return;

    let timer = null;

    email.addEventListener('input', function () {
        window.clearTimeout(timer);
        status.textContent = '';
        status.className = 'form-text';

        const value = email.value.trim();
        if (!value.includes('@')) return;

        // 400 ms debounce: don't hit the API on every keystroke.
        timer = window.setTimeout(async function () {
            status.textContent = 'Checking…';
            try {
                const url = email.dataset.checkUrl + '?email=' + encodeURIComponent(value);
                const result = await apiFetch(url);
                const available = !!(result.data && result.data.available);

                // textContent keeps any server text as plain text, never as markup.
                status.textContent = available ? 'Email available' : 'Already registered';
                status.className = 'form-text ' + (available ? 'text-success' : 'text-danger');
            } catch (error) {
                // A failed advisory check is cleared; only the server decides validity.
                status.textContent = '';
                status.className = 'form-text';
            }
        }, 400);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[name="role"]').forEach(function (radio) {
        radio.addEventListener('change', applyRole);
    });
    applyRole();
    bindUppercase();
    bindPasswordToggles();
    bindEmailCheck();
});
