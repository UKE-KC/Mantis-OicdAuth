document.addEventListener('DOMContentLoaded', function () {
  var status = document.getElementById('status');
  var url = status && status.getAttribute('data-url');
  if (!url) {
    return;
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
      })
      .then(function (response) {
        return response.text()
          .then(function (text) {
            var data;
            try {
              data = JSON.parse(text);
            }
            catch (err) {
              // display page if text is not json but a document
              if (/^\s*<!doctype\b/i.test(text)) {
                document.open();
                document.write(text);
                document.close();
                throw new Error('see error page');
              }
              throw new Error(text);
            }                                                                                                                                                                     if (!response.ok || data.error) {
              var e = new Error(data.error || 'Authentication failed.');
              e.file = data.file;
              e.line = data.line;
              throw e;
            }
            return data;
          });
      })
      .then(function (data) {
        if (data.status) {
          status.textContent = data.status;
        }
        if (data.next) {
          return step(data.next);
        }
        if (data.redirect) {
          window.location.replace(data.redirect);
          return;
        }
        throw new Error('Unexpected response from server.');
      });
  }

  step(url).catch(function (err) {
    status.textContent = 'Error: ' + err.message +
      (err.file ? ' (' + err.file + ': ' + err.line + ')' : '');
    document.getElementById('hint').style.display = 'inline';
  });
});