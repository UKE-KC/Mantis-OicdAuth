$(document).ready(function () {

    var start = $("meta[name='start']").attr('content');
    var hide_credentials_login = $("meta[name='MantisOpenID_hide_credentials_login']").attr('content');
    var plugin_MantisOpenID_seperator_text = $("meta[name='MantisOpenID_seperator_text']").attr('content');

    // make to sure to pass through deep link GET params
    var get_stash = window.location.search.substr(1);

    var html = '';

    if('true' == hide_credentials_login) {

        $("#login-form").hide();

    } else {
        html += '<div id="plugin_mantisopenid_separator">' + plugin_MantisOpenID_seperator_text + '</div>';
    }

    html += '<a id="plugin_mantisopenid_login_button" href="' + start + "&" + get_stash + '"></a>';

    $(html).insertAfter('#login-form');



});
