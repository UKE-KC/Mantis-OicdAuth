<?php
OidcAuthPlugin::step('create_acct', function () {
  $userInfo = json_decode($_SESSION[OidcAuthPlugin::SESSION_USERINFO] ?? '');

  if (false === user_get_id_by_name($userInfo->sub)) {
    if (!user_is_name_valid($userInfo->sub)) {
      throw new Exception('Account creation failed: user name invalid.');
    }
    if (!user_is_name_unique($userInfo->sub)) {
      throw new Exception('Account creation failed: user name is not unique.');
    }
    if (!email_is_valid($userInfo->email)) {
      throw new Exception('Account creation failed: email invalid.');
    }
    user_create(
      $userInfo->sub,  // username
      auth_generate_random_password(),  // password shall never be used
      $userInfo->email,
      null,  // default access level
      false,  // protected
      true,   // enabled
      $userInfo->name ?? '' // real name
    );
  }

  return array(
    'next' => plugin_page(OidcAuthPlugin::PAGE_USER_SESS)
  );
});
// .
