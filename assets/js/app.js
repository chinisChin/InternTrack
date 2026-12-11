/*
 * InternTrack front-end helpers. Vanilla JS only — no framework, no CDN.
 * The server prints the session's CSRF token into <meta name="csrf-token">.
 */
const IT_CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const IT_BASE_URL = document.querySelector('meta[name="base-url"]')?.getAttribute('content') || '';

/**
 * Call a JSON API endpoint with the CSRF token attached.
 * Network failures and non-JSON replies become errors with a readable message.
 * Note: server text is only ever inserted with textContent, never innerHTML.
 */
async function apiFetch(url, options = {}) {
  const opts = Object.assign({}, options);
  opts.headers = Object.assign({}, options.headers || {});

  // Resolve app-relative URLs (e.g. "api/save_notes.php") from the app base, not the current folder.
  if (!/^https?:\/\//i.test(url)) {
    url = IT_BASE_URL.replace(/\/+$/, '') + '/' + url.replace(/^\/+/, '');
  }

  // Every state-changing Fetch must prove it came from one of our pages.
  opts.headers['X-CSRF-Token'] = IT_CSRF_TOKEN;
  opts.headers['Accept'] = 'application/json';

  // JSON bodies need the matching header; FormData must keep its multipart boundary.
  if (options.body && !(options.body instanceof FormData) && !opts.headers['Content-Type']) {
    opts.headers['Content-Type'] = 'application/json';
  }

  let response;
  try {
    response = await fetch(url, opts);
  } catch (error) {
    throw new Error('Network error. Check your connection and try again.');
  }

  let data;
  try {
    data = await response.json();
  } catch (error) {
    throw new Error('The server returned an unexpected response.');
  }

  if (!response.ok) {
    throw new Error(data.message || 'The request could not be completed.');
  }
  return data;
}

// Expose the helper so page-specific scripts can reuse it.
window.apiFetch = apiFetch;

/** Swap a password input between hidden and visible without ever using innerHTML. */
function bindPasswordToggles() {
  document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      const input = document.getElementById(button.dataset.passwordToggle);
      if (!input) return;

      const revealing = input.type === 'password';
      input.type = revealing ? 'text' : 'password';

      // Eye = hidden (click to reveal); slashed eye = currently visible.
      const icon = button.querySelector('i');
      if (icon) {
        icon.classList.toggle('bi-eye', !revealing);
        icon.classList.toggle('bi-eye-slash', revealing);
      }
      button.setAttribute('aria-pressed', revealing ? 'true' : 'false');
      button.setAttribute('aria-label', revealing ? 'Hide password' : 'Show password');
    });
  });
}

function initApp() {
  // Auto-dismiss flash alerts after 6 seconds; the close button still works immediately.
  document.querySelectorAll('.alert').forEach(function (alert) {
    window.setTimeout(function () {
      alert.classList.remove('show');
      window.setTimeout(function () {
        alert.remove();
      }, 300);
    }, 6000);
  });
  bindPasswordToggles();
}

// Also cover the case where this script is loaded after the DOM is already ready.
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initApp);
} else {
  initApp();
}
