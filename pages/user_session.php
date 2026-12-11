<?php
OidcAuthPlugin::step('user_session', function (): array {
  // read stashed parameters before logging in, as a successful login may start a new session
  $t_stash = $_SESSION[OidcAuthPlugin::SESSION_STASH] ?? [];

  // read userinfo session variable
  $userinfo = $_SESSION[OidcAuthPlugin::SESSION_USERINFO] ?? null;
  if (!$userinfo) {
    throw new Exception('User info got lost.', 500);
  }

  // check user
  $username = $userinfo->preferred_username;
  if (!($username ?? null)) {
    throw new Exception ('Lost username in user info.', 500);
  }
  $user_id = user_get_id_by_name($username);
  if (!$user_id) {
    // create account for missing user
    return [
      'status' => plugin_lang_get('create_acct'),
      'next' => plugin_page(OidcAuthPlugin::PAGE_CREATE_ACCT)
    ];
  }

  // check existing user
  if (!user_is_enabled($user_id)) {
    throw new Exception ('User has been disabled.', 403);
  }
  if (!user_is_login_request_allowed($user_id) || user_is_anonymous($user_id)){
    throw new Exception ('User may not log in.', 403);
  }

  // create session
  user_increment_login_count($user_id);
  user_reset_failed_login_count_to_zero($user_id);
  user_reset_lost_password_in_progress_count_to_zero($user_id);
  auth_set_cookies($user_id, false);
  auth_set_tokens($user_id);
  unset($_SESSION[OidcAuthPlugin::SESSION_USERINFO]);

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
