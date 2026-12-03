/*
 * InternTrack front-end helpers. Vanilla JS only — no framework, no CDN.
 * The server prints the session's CSRF token into <meta name="csrf-token">.
 */
const IT_CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

/**
 * Call a JSON API endpoint with the CSRF token attached.
 * Network failures and non-JSON replies become errors with a readable message.
 * Note: server text is only ever inserted with textContent, never innerHTML.
 */
async function apiFetch(url, options = {}) {
  const opts = Object.assign({}, options);
  opts.headers = Object.assign({}, options.headers || {});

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

// Auto-dismiss flash alerts after 6 seconds; the close button still works immediately.
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.alert').forEach(function (alert) {
    window.setTimeout(function () {
      alert.classList.remove('show');
      window.setTimeout(function () {
        alert.remove();
      }, 300);
    }, 6000);
  });
});
