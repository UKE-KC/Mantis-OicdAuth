// jquery: set document-ready handler
document.addEventListener('DOMContentLoaded', function () {
  const next_url = $("meta[name='OidcAuth_next_url']").attr('content');
  const hide_login_form = $("meta[name='OidcAuth_hide_login_form']").attr('content');
  const separator_text = $("meta[name='OidcAuth_seperator_text']").attr('content');
  const login_button_text = $("meta[name='OidcAuth_login_button_text']").attr('content');

  // make to sure to pass through deep link GET params
  const stash = window.location.search.substring(1);

  let html = '';
  if ('true' === hide_login_form) {
    $("#login-form").hide();
  } else {
    html += '<div id="plugin_OidcAuth_separator">' + separator_text + '</div>';
  }
  html += '<a id="plugin_OidcAuth_login_button" href="' + next_url + "&" + stash + '">';
  html += login_button_text + '</a>';
  $(html).insertAfter('#login-form');
});
// .
