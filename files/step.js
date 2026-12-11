document.addEventListener('DOMContentLoaded', function () {
  const status = document.getElementById('status');
  const url = status && status.getAttribute('data-url');
  if (!url) {
    return;
  }

  function parseResponse(response) {
    return response.text()
      .then(function (pText) {
        let text = String(pText);
        let data = {};
        try {
          data = JSON.parse(text);
        } catch (err) {
          // display page if text is not JSON but a document
          if (/^\s*<!doctype\b/i.test(text)) {
            data.errorHtml = text;
          } else {
            throw new Error(text);
          }
        }
        if (!response.ok || data.error) {
          let e = new Error(data.error || 'Authentication failed.');
          e.file = data.file;
          e.line = data.line;
          throw e;
        }
        return data;
      });
  }

  function handleData(data) {
    if (data.errorHtml) {
      const parser = new DOMParser();
      const newDoc = parser.parseFromString(data.errorHtml, 'text/html');
      document.replaceChild(
        document.importNode(newDoc.documentElement, true),
        document.documentElement
      );
      return;
    }
    if (data.status) {
      status.textContent = data.status;
    }
    if (data.next) {
      return step(data.next); // recurse to next
    }
    if (data.redirect) {
      window.location.replace(data.redirect);
      return;
    }
    throw new Error('Unknown response from server.');
  }

  function handleError(error) {
    status.textContent = 'Error: ' + error.message +
      (error.file ? ' (' + error.file + ': ' + error.line + ')' : '');
    document.getElementById('hint').style.display = 'inline';
  }

  // Run one background step; follow 'next' (another step) or 'redirect' (navigate away).
  function step(url) {
    return fetch(url, {
      method: 'GET',
      credentials: 'same-origin',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      }
    }).then(parseResponse)
      .then(handleData);
  }
  step(url).catch(handleError);
});