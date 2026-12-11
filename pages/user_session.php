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

  // check user
  $username = $userinfo->preferred_username;
  if (!($username ?? null)) {
    throw new Exception ('Lost username in user info.', 500);
  }
  $user_id = user_get_id_by_name($username);
  if ($user_id) {

    // check existing user
    if (!user_is_enabled($user_id)) {
      throw new Exception ('User has been disabled.', 403);
    }
    if (!user_is_login_request_allowed($user_id) || user_is_anonymous($user_id)){
      throw new Exception ('User may not log in.', 403);
    }
  } else {

    // create user unless we're not allowed to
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
    $user_create(
      $username,
      auth_generate_random_password(),  // password shall never be used
      $userinfo->email,
      null,  // default access level
      false,  // protected
      true,   // enabled
      $userinfo->name ?? '' // real name
    );
    $user_id = user_get_id_by_name($username);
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
