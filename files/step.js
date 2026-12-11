document.addEventListener('DOMContentLoaded', async function () {
  const status = document.getElementById('status');
  const url = status && status.getAttribute('data-url');
  if (!url) {
    return;
  }

  async function parseResponse(response) {
    const text = String(await response.text());
    let data = {};
    try {
      data = JSON.parse(text);
    } catch (error) {
      if (/^\s*<!doctype\b/i.test(text)) {
        data.errorPage = text;
        return data;
      } else {
        throw new Error(text);
      }
    }
    if (!response.ok || data.error) {
      const error = new Error(data.error || 'Authentication failed.');
      error.file = data.file;
      error.line = data.line;
      throw error;
    }
    return data;
  }

  function renderErrorPage(html) {
    const parser = new DOMParser();
    const newDoc = parser.parseFromString(html, 'text/html');
    document.replaceChild(
      document.importNode(newDoc.documentElement, true),
      document.documentElement
    );
  }

  function handleError(error) {
    status.textContent = 'Error: ' + error.message +
      (error.file ? ' (' + error.file + ': ' + error.line + ')' : '');
    document.getElementById('hint').style.display = 'inline';
  }

  // Run background steps until an error page, redirect, or error occurs.
  async function runSteps(initialUrl) {
    let currentUrl = initialUrl;
    while (currentUrl) {
      const response = await fetch(currentUrl, {
        method: 'GET',
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        }
      });
      const data = await parseResponse(response);

      if (data.errorPage) {
        renderErrorPage(data.errorPage);
        return;
      }
      if (data.status) {
        // Browser will repaint while waiting for next fetch
        status.textContent = data.status;
      }
      if (data.next) {
        currentUrl = data.next;
        continue;
      }
      if (data.redirect) {
        window.location.replace(data.redirect);
        return;
      }
      throw new Error('Unknown response from server.');
    }
  }

  // Go through the chain of steps
  try {
    await runSteps(url);
  } catch (error) {
    handleError(error);
  }
});
