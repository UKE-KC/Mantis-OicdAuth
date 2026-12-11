<?php
OidcAuthPlugin::step('create_acct', function (): array {
  $userinfo = $_SESSION[OidcAuthPlugin::SESSION_USERINFO] ?? null;
  if (!$userinfo) {
    throw new Exception('User info got lost.', 500);
  }
  $username = $userinfo->preferred_username;

  // create user unless we're not allowed to
  if (!plugin_config_get(OidcAuthPlugin::CONF_AUTO_CREATE_USERS)) {
    $message = sprintf(plugin_lang('no_such_user'), $username);
    throw new Exception($message, 403);
  }
  try {
    user_create(
      $username,
      auth_generate_random_password(),  // password shall never be used
      $userinfo->email,
      null,  // default access level
      false,  // protected
      true,   // enabled
      $userinfo->name ?? '' // real name
    );
  } catch (Exception $exc) {
    throw new Exception($exc->getMessage(), 500);
  }

  return ['next' => plugin_page(OidcAuthPlugin::PAGE_USER_SESS)];
});
// .
