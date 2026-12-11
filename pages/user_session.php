<?php
OidcAuthPlugin::step('user_session', function (): array {
  // read stashed parameters before logging in, as a successful login may start a new session
  $t_stash = $_SESSION[OidcAuthPlugin::SESSION_STASH] ?? [];

  // user_info: read and remove session variable
  $user_info = $_SESSION[OidcAuthPlugin::SESSION_USERINFO] ?? null;
  if (!$user_info) {
    throw new Exception('User info got lost.', 500);
  }
  unset($_SESSION[OidcAuthPlugin::SESSION_USERINFO]);

  // check user
  if (!($user_info->user ?? null)) {
    throw new Exception ('Lost user in user info.', 500);
  }
  $user_id = user_get_id_by_name($user_info->user);
  if (false === $user_id) {
    $message = sprintf(plugin_lang('no_such_user'), $user_info->user);
    throw new Exception($message, 403);
  }
  if (!user_is_enabled($user_id)) {
    throw new Exception('Mantis account is disabled.', 403);
  }
  if (!user_is_login_request_allowed($user_id)) {
    throw new Exception('User may not request login.', 403);
  }
  if (user_is_anonymous($user_id)) {
    throw new Exception ('User is anonymous.', 403);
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
  return ['redirect' => $t_redirect];
});
// .
