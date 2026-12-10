<?php
OidcAuthPlugin::step('create_acct', function () {
  $userInfo = $_SESSION[OidcAuthPlugin::SESSION_USERINFO] ?? null;
  if (null === $userInfo) {
    throw new Exception('UserInfo got lost.');
  }
  if (false === user_get_id_by_name($userInfo->sub)) {
    if (empty($userInfo->sub ?? '')) {
      throw new Exception ('Lost sub in user info: ' . $userJson);
    }
    if (empty($userInfo->email ?? '')) {
      throw new Exception ('No email address in user info: ' . $userJson);
    }
    if (!user_is_name_valid($userInfo->sub)) {
      throw new Exception('Account creation failed: user name invalid.');
    }
    if (!user_is_name_unique($userInfo->sub)) {
      throw new Exception('Account creation failed: user name is not unique.');
    }
    if (!email_is_valid($userInfo->email)) {
      throw new Exception('Account creation failed: email invalid: ' . $userInfo->email);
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
