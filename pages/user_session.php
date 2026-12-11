<?php
OidcAuthPlugin::step('user_session', function (): array {
  // read stashed parameters before logging in, as a successful login may start a new session
  $t_stash = $_SESSION[OidcAuthPlugin::SESSION_STASH] ?? [];

  // userinfo: read and remove session variable
  $userinfo = $_SESSION[OidcAuthPlugin::SESSION_USERINFO] ?? null;
  if (!$userinfo) {
    throw new Exception('User info got lost.', 500);
  }
  unset($_SESSION[OidcAuthPlugin::SESSION_USERINFO]);

  /*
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
    $userinfo = $client->requestUserInfo();
    $userinfo->user = $userinfo->preferred_username;
    $t_next = OidcAuthPlugin::PAGE_CREATE_ACCT;
  } else {
    $user_info = (object)[];
    $user_info->user = $t_data->username;
    $t_next = OidcAuthPlugin::PAGE_USER_SESS;
  }
*/

  // check user
  $username = $userinfo->preferred_username;
  if (!($username ?? null)) {
    throw new Exception ('Lost username in user info.', 500);
  }
  $user_id = user_get_id_by_name($username);
  if ($user_id) {

    // check existing user
    if (!user_is_name_valid($userinfo->user)) {
      throw new Exception('Account creation failed: user name invalid.', 403);
    }
    if (!user_is_name_unique($userinfo->user)) {
      throw new Exception('Account creation failed: user name is not unique.', 403);
    }
    if (!$userinfo->email_verified && !email_is_valid($userinfo->email)) {
      $message = 'Account creation failed: email invalid: ' . $userinfo->email;
      throw new Exception($message, 403);
    }

  } else {

    // create user in Mantis
    if (!plugin_config_get(OidcAuthPlugin::CONF_AUTO_CREATE_USERS)) {
      $message = sprintf(plugin_lang('no_such_user'), $username);
      throw new Exception($message, 403);
    }
    if (!user_is_name_valid($username)) {
      throw new Exception('Account creation failed: user name invalid.', 403);
    }
    if (!user_is_name_unique($username)) {
      throw new Exception('Account creation failed: user name is not unique.', 403);
    }
    if (!$userinfo->email_verified && !email_is_valid($userinfo->email)) {
      $message = 'Account creation failed: email invalid: ' . $userinfo->email;
      throw new Exception($message, 403);
    }
    user_create(
      $userinfo->user,  // username
      auth_generate_random_password(),  // password shall never be used
      $userinfo->email,
      null,  // default access level
      false,  // protected
      true,   // enabled
      $userinfo->name ?? '' // real name
    );
  }

  // create session
  user_increment_login_count($user_id);
  user_reset_failed_login_count_to_zero($user_id);
  user_reset_lost_password_in_progress_count_to_zero($user_id);
  auth_set_cookies($user_id, false);
  auth_set_tokens($user_id);

  // where to now?
  if (!empty($t_stash) && isset($t_stash['return'])) {
    $t_redirect = string_sanitize_url(rtrim($t_stash['return'], '/'));
    if (!str_starts_with($t_redirect, '/')) {
      $t_redirect = '/' . $t_redirect;
    }
  } else {
    $t_redirect = config_get('path');
  }
  return [
    'status' => plugin_lang_get('login_complete'),
    'redirect' => $t_redirect
  ];
});
// .
