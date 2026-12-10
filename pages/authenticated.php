<?php
OidcAuthPlugin::step('authenticated', function () {
  $client = OidcAuthPlugin::newClient();
  $t_data = $client->introspectToken($client->getAccessToken());
  if (empty($t_data->active) || empty($t_data->username)) {
    throw new Exception('No user token: ' + json_encode($t_data));
  }
  throw new Exception('token: ' . json_encode($t_data) .
    " info: " . json_encode($client->requestUserInfo()));

 if (false === user_get_id_by_name($t_data->username)) {
    if (!plugin_config_get(OidcAuthPlugin::CONF_AUTO_CREATE_USERS)) {
      throw new Exception(sprintf(plugin_lang('no_such_user'), $t_data->username));
    }
    $userInfo = $client->requestUserInfo();
    $t_next = OidcAuthPlugin::PAGE_CREATE_ACCT;
  } else {
    $userInfo = array('sub' => $t_data->username);
    $t_next = OidcAuthPlugin::PAGE_USER_SESS;
  }

  // get and keep user information for steps that follow
  $_SESSION[OidcAuthPlugin::SESSION_USERINFO] = $userInfo;
  return array(
    'next' => plugin_page($t_next)
  );
});
// .
