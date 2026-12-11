<?php
OidcAuthPlugin::step('create_acct', function (): array {
  $user_info = $_SESSION[OidcAuthPlugin::SESSION_USERINFO] ?? null;
  if (!$user_info) {
    throw new Exception('User info got lost.', 500);
  }
  if (false === user_get_id_by_name($user_info->user)) {
    if (!user_is_name_valid($user_info->user)) {
      throw new Exception('Account creation failed: user name invalid.', 403);
    }
    if (!user_is_name_unique($user_info->user)) {
      throw new Exception('Account creation failed: user name is not unique.', 403);
    }
    if (!$user_info->email_verified && !email_is_valid($user_info->email)) {
      $message = 'Account creation failed: email invalid: ' . $user_info->email;
      throw new Exception($message, 403);
    }
    user_create(
      $user_info->user,  // username
      auth_generate_random_password(),  // password shall never be used
      $user_info->email,
      null,  // default access level
      false,  // protected
      true,   // enabled
      $user_info->name ?? '' // real name
    );
  }

  return ['next' => plugin_page(OidcAuthPlugin::PAGE_USER_SESS)];
});
// .
