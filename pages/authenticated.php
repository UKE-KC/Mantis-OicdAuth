<?php
OidcAuthPlugin::step('authenticated', function (): array {
  $client = OidcAuthPlugin::newClient();
  $t_data = $client->introspectToken($client->getAccessToken());
  if (empty($t_data->active) || empty($t_data->username)) {
    $message = 'No user token: ' . json_encode($t_data);
    throw new Exception($message, 401);
  }

  if (false === user_get_id_by_name($t_data->username)) {
    if (!plugin_config_get(OidcAuthPlugin::CONF_AUTO_CREATE_USERS)) {
      $message = sprintf(plugin_lang('no_such_user'), $t_data->username);
      throw new Exception($message, 403);
    }
    $user_info = $client->requestUserInfo();
    $user_info->user = $user_info->preferred_username;
    $t_next = OidcAuthPlugin::PAGE_CREATE_ACCT;
  } else {
    $user_info = (object)[];
    $user_info->user = $t_data->username;
    $t_next = OidcAuthPlugin::PAGE_USER_SESS;
  }

  // get and keep user information for steps that follow
  $_SESSION[OidcAuthPlugin::SESSION_USERINFO] = $user_info;
  return ['next' => plugin_page($t_next)];
});
// .
