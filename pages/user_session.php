<?php
OidcAuthPlugin::step('user_session', function () {
  // read stashed parameters before logging in, as a successful login may start a new session
  $t_stash = $_SESSION[OidcAuthPlugin::SESSION_STASH] ?? array();

  // userInfo: read and remove session variable
  $userJson = $_SESSION[OidcAuthPlugin::SESSION_USERINFO] ?? '';
  if (empty($userJson)) {
    throw new Exception('UserInfo got lost.');
  }
  $userInfo = json_decode($userJson);
  unset($_SESSION[OidcAuthPlugin::SESSION_USERINFO]);

  // check user
  if (empty($userInfo->user ?? '')) {
    throw new Exception ('Lost sub in user info: ' . $userJson);
  }
  $userID = user_get_id_by_name($userInfo->sub);
  if (false === $userID) {
    throw new Exception(sprintf(plugin_lang('no_such_user'), $userInfo->sub));
  }
  if (!user_is_enabled($userID)) {
      throw new Exception('Mantis account is disabled.');
  }
  if (!user_is_login_request_allowed($userID)) {
      throw new Exception('User may not request login.');
  }
  if (user_is_anonymous($userID)) {
    throw new Exception ('User is anonymous.');
  }

  // create session
  user_increment_login_count($userID);
  user_reset_failed_login_count_to_zero($userID);
  user_reset_lost_password_in_progress_count_to_zero($userID);
  auth_set_cookies($userID, false);
  auth_set_tokens($userID);

  // where to now?
  if (!empty($t_stash) && isset($t_stash['return'])) {
    $t_redirect = string_sanitize_url(rtrim($t_stash['return'], '/'));
    if (substr($t_redirect, 0, 1) != '/') {
      $t_redirect = '/' . $t_redirect;
    }
  } else {
    $t_redirect = config_get('path');
  }
  return array(
    'redirect' => $t_redirect
  );
});
// .
