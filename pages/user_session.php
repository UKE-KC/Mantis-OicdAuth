<?php
OidcAuthPlugin::step('user_session', function () {
  // read stashed parameters before logging in, as a successful login may start a new session
  $t_stash = $_SESSION[OidcAuthPlugin::SESSION_STASH] ?? array();

  // userInfo: read and remove session variable
  $userInfo = json_decode($_SESSION[OidcAuthPlugin::SESSION_USERINFO] ?? '');
  unset($_SESSION[OidcAuthPlugin::SESSION_USERINFO]);

  // check user
  if (false === $userInfo->sub) {
    throw new Exception ('Lost user info.');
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
  user_increment_login_count($t_user_id);
  user_reset_failed_login_count_to_zero($t_user_id);
  user_reset_lost_password_in_progress_count_to_zero($t_user_id);
  auth_set_cookies($t_user_id, false);
  auth_set_tokens($t_user_id);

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
